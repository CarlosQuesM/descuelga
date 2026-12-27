<?php

namespace App\Asistente;

use App\Models\Cliente;
use App\Models\Expediente;
use Illuminate\Support\Str;

/**
 * Lleva la conversación: averigua de qué cliente se habla, qué se pregunta y pide los datos.
 *
 * Con un nombre o con un botón contesta sin IA. La IA solo interviene en las preguntas escritas a mano.
 */
class Asistente
{
    private const MAXIMO_DE_OPCIONES = 6;

    public function __construct(private Interprete $interprete, private Fichas $fichas) {}

    /**
     * @param  ?Cliente  $actual  El cliente del que se venía hablando
     * @param  ?string  $espera  Una pregunta anterior a la que le faltaba el cliente
     */
    public function contestar(string $mensaje, ?Cliente $actual = null, ?string $espera = null): Contestacion
    {
        if ($consulta = Consulta::dePregunta($mensaje)) {
            return $this->responder(new Interpretacion($consulta), $actual, $mensaje);
        }

        if ($expediente = $this->expedienteEn($mensaje)) {
            $resto = ClienteEnTexto::de(str_replace($expediente->numero, '', $mensaje));

            return $resto->soloNombre
                ? $this->fichas->responder(new Interpretacion(Consulta::Contar), $expediente->cliente, $expediente)
                : $this->preguntar($resto, $expediente->cliente, $mensaje, $expediente);
        }

        $hallado = ClienteEnTexto::de($mensaje);
        $clientes = $hallado->clientes;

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

        return $this->preguntar($hallado, $cliente ?? $actual, $mensaje);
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
            'Escribe el nombre de un cliente y te digo sus expedientes. Después, pregúntame lo que necesites.',
            opciones: [['texto' => Consulta::VencePronto->pregunta()], ['texto' => Consulta::SinRevisar->pregunta()]],
            cliente: $actual?->id,
        );
    }

    private function preguntar(ClienteEnTexto $hallado, ?Cliente $cliente, string $mensaje, ?Expediente $solo = null): Contestacion
    {
        $entendido = $this->interprete->entender($hallado->tapado);
        $palabras = array_map($hallado->restaurar(...), $entendido->palabras);

        return $this->responder(new Interpretacion($entendido->consulta, $entendido->estado, $palabras), $cliente, $mensaje, $solo);
    }

    private function responder(Interpretacion $entendido, ?Cliente $cliente, string $mensaje, ?Expediente $solo = null): Contestacion
    {
        return match (true) {
            $entendido->consulta === Consulta::Ninguna => new Contestacion('Eso no te lo puedo decir. Solo sé lo que está apuntado en las fichas.', cliente: $cliente?->id),
            $entendido->consulta->esDeTodoElDespacho() => $this->fichas->delDespacho($entendido->consulta, $cliente),
            $cliente !== null => $this->fichas->responder($entendido, $cliente, $solo),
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
