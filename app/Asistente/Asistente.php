<?php

namespace App\Asistente;

use App\Models\Cliente;
use App\Models\Expediente;
use App\Support\Texto;
use Illuminate\Support\Str;

/**
 * Lleva la conversación: averigua de qué cliente se habla, qué se pregunta y pide los datos.
 *
 * Con un nombre o con un botón contesta sin IA. La IA solo interviene en las preguntas escritas a mano,
 * y nunca en los cambios.
 */
class Asistente
{
    private const MAXIMO_DE_OPCIONES = 6;

    private const EN_TOTAL = 'En total';

    public function __construct(private Interprete $interprete, private Fichas $fichas, private Encargos $encargos) {}

    /**
     * @param  ?Cliente  $actual  El cliente del que se venía hablando
     * @param  ?string  $espera  Una pregunta anterior a la que le faltaba el cliente
     * @param  ?Expediente  $anterior  El expediente del que se venía hablando
     * @param  ?array{estado: ?string, palabras: list<string>}  $duda  Lo que se había preguntado, si no se sabía si era de un cliente o de todos
     */
    public function contestar(string $mensaje, ?Cliente $actual = null, ?string $espera = null, ?Expediente $anterior = null, ?array $duda = null): Contestacion
    {
        if ($duda !== null && $actual !== null && $respuesta = $this->aclarar($mensaje, $actual, $duda)) {
            return $respuesta;
        }

        if ($consulta = Consulta::dePregunta($mensaje)) {
            return $this->responder(new Interpretacion($consulta), $actual, $mensaje, anterior: $anterior);
        }

        // Antes que nada más: una orden lleva datos personales y no tiene que llegar a la IA.
        if ($encargo = $this->encargos->preparar($mensaje, $actual, $anterior)) {
            return $encargo;
        }

        if ($expediente = $this->expedienteEn($mensaje)) {
            $resto = ClienteEnTexto::de(str_replace($expediente->numero, '', $mensaje));

            return ExpedienteEnTexto::soloLoNombra($expediente, $resto->resto)
                ? $this->fichas->resumen($expediente->cliente, $expediente)
                : $this->preguntar($resto, $expediente->cliente, $mensaje, $expediente);
        }

        $hallado = ClienteEnTexto::de($mensaje);
        $clientes = $hallado->clientes;

        // Primero, los expedientes de quien se está hablando: "obras" es su asunto antes que el nombre de otro cliente.
        if ($clientes->isEmpty() && $actual !== null && ! $this->cuentaDeVarios($mensaje) && $respuesta = $this->sobreUnExpediente($hallado, $actual, $mensaje)) {
            return $respuesta;
        }

        if ($clientes->isEmpty() && $this->pareceUnNombre($mensaje)) {
            // Aún no lo ha escrito entero: "mart" son Marta y Martín.
            $clientes = Cliente::buscar($mensaje)->orderBy('busqueda')->limit(self::MAXIMO_DE_OPCIONES)->get();

            if ($clientes->isNotEmpty()) {
                return $clientes->count() === 1 ? $this->elegir($clientes->first(), $espera) : $this->preguntarCual($clientes, $espera);
            }

            if ($actual === null) {
                return new Contestacion('No encuentro a ningún cliente con ese nombre. Prueba con el apellido, el teléfono o el NIF.', espera: $espera);
            }
        }

        if ($actual !== null && $clientes->contains(fn (Cliente $cliente) => $cliente->is($actual))) {
            $clientes = collect([$actual]);
        }

        if ($clientes->count() > 1) {
            return $this->preguntarCual($clientes->take(self::MAXIMO_DE_OPCIONES), $hallado->soloNombre ? $espera : $mensaje);
        }

        $cliente = $clientes->first();

        if ($hallado->soloNombre) {
            return $cliente === null ? $this->saludar($actual) : $this->elegir($cliente, $espera);
        }

        if ($cliente !== null && $respuesta = $this->sobreUnExpediente($hallado, $cliente, $mensaje)) {
            return $respuesta;
        }

        // "¿Qué hay pendiente de Marta?" pregunta por todo lo suyo, aunque se viniera hablando de un expediente.
        return $this->preguntar($hallado, $cliente ?? $actual, $mensaje, anterior: $cliente === null ? $anterior : null);
    }

    /**
     * Si se nombra un expediente del cliente, se habla de ese. Si pueden ser varios, se pregunta cuál.
     */
    private function sobreUnExpediente(ClienteEnTexto $hallado, Cliente $cliente, string $mensaje): ?Contestacion
    {
        $nombrado = ExpedienteEnTexto::de($cliente->expedientes()->latest('id')->get(), $hallado->resto);

        return match ($nombrado->expedientes->count()) {
            0 => null,
            1 => $nombrado->nadaMas
                ? $this->fichas->resumen($cliente, $nombrado->expedientes->first())
                : $this->preguntar($hallado, $cliente, $mensaje, $nombrado->expedientes->first()),
            // El número va en el botón: con él ya no hay duda.
            default => $nombrado->nadaMas
                ? new Contestacion('¿Cuál de ellos?', opciones: $nombrado->expedientes->take(self::MAXIMO_DE_OPCIONES)
                    ->map(fn (Expediente $expediente) => ['texto' => "{$expediente->titulo} {$expediente->numero}"])->all(), cliente: $cliente->id)
                : null,
        };
    }

    /**
     * Ya se sabe el cliente: se contesta lo que estaba esperando o se enseñan sus expedientes.
     */
    public function elegir(Cliente $cliente, ?string $espera = null): Contestacion
    {
        return $espera === null
            ? $this->fichas->responder(new Interpretacion(Consulta::Expedientes), $cliente)
            : $this->contestar($espera, $cliente);
    }

    public function saludar(?Cliente $actual = null): Contestacion
    {
        return new Contestacion(
            'Escribe el nombre de un cliente y te digo sus expedientes. Después, pregúntame lo que necesites. También puedo preparar un cliente nuevo o un cambio de fase.',
            opciones: [['texto' => Consulta::VencePronto->pregunta()], ['texto' => Consulta::SinRevisar->pregunta()]],
            cliente: $actual?->id,
        );
    }

    private function preguntar(ClienteEnTexto $hallado, ?Cliente $cliente, string $mensaje, ?Expediente $solo = null, ?Expediente $anterior = null): Contestacion
    {
        $entendido = $this->interprete->entender($hallado->tapado);
        $palabras = array_map($hallado->restaurar(...), $entendido->palabras);
        $entendido = new Interpretacion($entendido->consulta, $entendido->estado, $palabras);

        if ($entendido->consulta === Consulta::Expedientes && $hallado->clientes->isEmpty() && $solo === null && $cliente !== null) {
            if ($this->esDeTodos($mensaje)) {
                return $this->fichas->expedientes($entendido);
            }

            if ($this->esDudoso($mensaje)) {
                return $this->preguntarDeQuien($entendido, $cliente, $anterior);
            }
        }

        return $this->responder($entendido, $cliente, $mensaje, $solo, $anterior);
    }

    /**
     * Hablando de Marta, "¿cuántos expedientes abiertos tenemos?" puede ser de ella o de todo el despacho. No se adivina: se pregunta.
     *
     * Se guarda lo que ya se ha entendido, para no volver a preguntar a la IA al pulsar un botón.
     */
    private function preguntarDeQuien(Interpretacion $entendido, Cliente $cliente, ?Expediente $anterior): Contestacion
    {
        return new Contestacion(
            "¿Solo de {$cliente->nombre} o en total?",
            opciones: [['texto' => $this->soloDe($cliente)], ['texto' => self::EN_TOTAL]],
            cliente: $cliente->id,
            expediente: $anterior?->id,
            duda: ['estado' => $entendido->estado, 'palabras' => $entendido->palabras],
        );
    }

    /**
     * Si contesta a esa duda, se responde. Si escribe otra cosa, la duda se olvida.
     */
    private function aclarar(string $mensaje, Cliente $actual, array $duda): ?Contestacion
    {
        $entendido = new Interpretacion(Consulta::Expedientes, $duda['estado'], $duda['palabras']);

        return match (Texto::normalizar($mensaje)) {
            Texto::normalizar(self::EN_TOTAL) => $this->fichas->expedientes($entendido),
            Texto::normalizar($this->soloDe($actual)) => $this->fichas->responder($entendido, $actual),
            default => null,
        };
    }

    private function soloDe(Cliente $cliente): string
    {
        return "De {$cliente->nombre}";
    }

    private function esDeTodos(string $mensaje): bool
    {
        return preg_match('/\b(?:despacho|todos los clientes)\b/', Texto::normalizar($mensaje)) === 1;
    }

    private function esDudoso(string $mensaje): bool
    {
        $texto = Texto::normalizar($mensaje);

        // "¿Cuántos tiene en total?" es del cliente.
        return preg_match('/\b(?:tenemos|llevamos|hay|en total)\b/', $texto) === 1 && preg_match('/\btiene\b/', $texto) === 0;
    }

    /**
     * "¿Cuántos despidos llevamos?" no pregunta por el expediente «Despido».
     */
    private function cuentaDeVarios(string $mensaje): bool
    {
        return preg_match('/\bcuant[oa]s\b/', Texto::normalizar($mensaje)) === 1 && ($this->esDeTodos($mensaje) || $this->esDudoso($mensaje));
    }

    /**
     * @param  ?Expediente  $solo  El expediente que se acaba de nombrar
     * @param  ?Expediente  $anterior  El expediente del que se venía hablando
     */
    private function responder(Interpretacion $entendido, ?Cliente $cliente, string $mensaje, ?Expediente $solo = null, ?Expediente $anterior = null): Contestacion
    {
        return match (true) {
            $entendido->consulta === Consulta::Ninguna => new Contestacion('Eso no te lo puedo decir. Solo sé lo que está apuntado en las fichas.', cliente: $cliente?->id, expediente: ($solo ?? $anterior)?->id),
            $entendido->consulta->esDeTodoElDespacho() => $this->fichas->delDespacho($entendido->consulta, $cliente, $solo ?? $anterior),
            $cliente !== null => $this->fichas->responder($entendido, $cliente, $solo, $anterior),
            $entendido->consulta === Consulta::Expedientes => $this->fichas->expedientes($entendido),
            default => new Contestacion('¿De qué cliente? Escribe su nombre.', espera: $mensaje),
        };
    }

    private function preguntarCual(iterable $clientes, ?string $espera): Contestacion
    {
        return new Contestacion('¿Cuál de ellos?', opciones: collect($clientes)
            ->map(fn (Cliente $cliente) => ['texto' => $cliente->nombre.($cliente->nif ? " ({$cliente->nif})" : ''), 'cliente' => $cliente->id])->all(), espera: $espera);
    }

    private function expedienteEn(string $mensaje): ?Expediente
    {
        return preg_match('~\b\d{4}/\d{4}\b~', $mensaje, $hallado)
            ? Expediente::with('cliente')->firstWhere('numero', $hallado[0])
            : null;
    }

    /**
     * Una, dos o tres palabras que no preguntan nada.
     */
    private function pareceUnNombre(string $mensaje): bool
    {
        $palabras = ClienteEnTexto::sinRelleno($mensaje);

        return $palabras !== [] && count($palabras) <= 3 && ! Str::contains($mensaje, ['?', '¿'])
            && $this->interprete->porPalabras($mensaje) === null;
    }
}
