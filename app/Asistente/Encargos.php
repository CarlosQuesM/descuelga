<?php

namespace App\Asistente;

use App\Enums\EstadoExpediente;
use App\Enums\TipoAnotacion;
use App\Enums\TipoCliente;
use App\Enums\TipoPendiente;
use App\Http\Requests\ClienteRequest;
use App\Models\Anotacion;
use App\Models\Cliente;
use App\Models\Expediente;
use App\Models\User;
use App\Support\Texto;
use Illuminate\Contracts\Validation\Validator as Validador;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Lo único que el asistente puede cambiar: crear un cliente y pasar un expediente a otra fase.
 *
 * "preparar" no guarda nada: enseña lo que ha entendido. "cumplir" lo guarda cuando una persona lo confirma.
 * Aquí no hay IA: la orden se entiende con reglas fijas y los datos no salen de la aplicación.
 */
class Encargos
{
    /** Con qué empieza una orden para cambiar de fase. */
    private const PASAR = '/^(?:(?:hola|por favor|puedes|podrias|quiero|necesito) )*(?:pasa|pasar|cambia|cambiar|pon|poner|marca|marcar|mueve|mover|actualiza|actualizar|cierra|cerrar)(?:l[oa])?\b/';

    /** Otras cosas que se le podrían pedir y no hace. */
    private const OTRAS = '/^(?:(?:hola|por favor|puedes|podrias|quiero|necesito) )*(?:cambia|cambiar|modifica|modificar|corrige|corregir|actualiza|actualizar|crea|crear|anade|anadir|agrega|agregar|registra|registrar|apunta|apuntar|anota|anotar|borra|borrar|elimina|eliminar|quita|quitar|sube|subir|envia|enviar|manda|mandar)(?:me)?(?:l[oae]s?)?\b/';

    /** Cómo se puede nombrar cada fase. "Fecha de juicio" sola no vale: puede ser la fecha y no la fase. */
    private const FASES = [
        'preparacion' => 'en preparacion|preparacion',
        'presentado' => 'presentad[oa]',
        'senalado' => 'con fecha de juicio|a fecha de juicio|senalad[oa]',
        'resuelto' => 'resuelt[oa]',
        'cerrado' => 'cerrad[oa]',
    ];

    /**
     * @return ?Contestacion null si no se pide ningún cambio
     */
    public function preparar(string $mensaje, ?Cliente $actual, ?Expediente $anterior): ?Contestacion
    {
        if ($datos = ClienteDictado::de($mensaje)) {
            return $this->prepararCliente($datos);
        }

        $texto = Texto::normalizar($mensaje);

        if (preg_match(self::PASAR, $texto)) {
            $fase = $this->faseEn($texto);

            if ($fase !== null || preg_match('/\b(?:fase|estado)\b/', $texto)) {
                return $this->prepararFase($mensaje, $texto, $fase, $actual, $anterior);
            }
        }

        return preg_match(self::OTRAS, $texto) ? $this->noLoHago($mensaje, $actual) : null;
    }

    /**
     * Guarda lo que se había preparado. Se comprueba todo otra vez: puede haber cambiado mientras se decidía.
     */
    public function cumplir(array $propuesta, User $usuario): Contestacion
    {
        return $propuesta['tipo'] === 'cliente'
            ? $this->crearCliente($propuesta['datos'])
            : $this->cambiarFase($propuesta, $usuario);
    }

    private function prepararCliente(array $datos): Contestacion
    {
        if ($datos['nombre'] === null) {
            return new Contestacion('Me falta el nombre. Escríbelo todo junto, así: «Crea un cliente, Ana Ruiz, DNI 00000099X, correo ana@ejemplo.test».');
        }

        if ($repetido = $this->conEseNif($datos['nif'])) {
            return $this->yaExiste($repetido);
        }

        $errores = $this->validar($datos)->errors()->all();
        $lineas = [];

        foreach (['nombre' => 'Nombre', 'nif' => 'NIF', 'telefono' => 'Teléfono', 'correo' => 'Correo', 'direccion' => 'Dirección'] as $campo => $etiqueta) {
            if (filled($datos[$campo])) {
                $lineas[] = ['titulo' => $datos[$campo], 'detalle' => $etiqueta, 'url' => null];
            }
        }

        $lineas[] = ['titulo' => TipoCliente::from($datos['tipo'])->etiqueta(), 'detalle' => 'Tipo de cliente', 'url' => null];
        $tocayo = Cliente::get(['id', 'nombre'])->first(fn (Cliente $cliente) => Texto::normalizar($cliente->nombre) === Texto::normalizar($datos['nombre']));

        return new Contestacion(
            $errores === [] ? 'Voy a crear este cliente. ¿Está bien?' : 'Hay algo que corregir. '.implode(' ', $errores),
            $lineas,
            ojo: $tocayo ? ['texto' => Texto::sinPuntoDoble("Ya hay un cliente que se llama {$tocayo->nombre}. Mira si es el mismo."), 'url' => route('clientes.show', $tocayo)] : null,
            propuesta: ['tipo' => 'cliente', 'clave' => Str::random(20), 'boton' => $errores === [] ? 'Crear cliente' : null, 'datos' => $datos],
        );
    }

    private function crearCliente(array $datos): Contestacion
    {
        if ($repetido = $this->conEseNif($datos['nif'])) {
            return $this->yaExiste($repetido);
        }

        $cliente = Cliente::create($this->validar($datos)->validate());

        return new Contestacion(
            "Hecho. {$cliente->nombre} ya está en clientes.",
            [
                ['titulo' => 'Ver su ficha', 'detalle' => null, 'url' => route('clientes.show', $cliente)],
                ['titulo' => 'Abrirle un expediente', 'detalle' => null, 'url' => route('expedientes.create', $cliente)],
            ],
            cliente: $cliente->id,
        );
    }

    /**
     * Las mismas reglas que el formulario de clientes.
     */
    private function validar(array $datos): Validador
    {
        $formulario = new ClienteRequest;

        return Validator::make($datos, $formulario->rules(), $formulario->messages());
    }

    private function conEseNif(?string $nif): ?Cliente
    {
        return filled($nif) ? Cliente::firstWhere('nif', $nif) : null;
    }

    private function yaExiste(Cliente $cliente): Contestacion
    {
        return new Contestacion(
            "Ya hay un cliente con ese NIF: {$cliente->nombre}. No he creado nada.",
            [['titulo' => 'Ver su ficha', 'detalle' => null, 'url' => route('clientes.show', $cliente)]],
            cliente: $cliente->id,
        );
    }

    private function prepararFase(string $mensaje, string $texto, ?EstadoExpediente $fase, ?Cliente $actual, ?Expediente $anterior): Contestacion
    {
        // Sin la orden ni la fase, solo queda de quién y de qué se habla.
        $de = preg_replace([self::PASAR, '/\b(?:'.implode('|', self::FASES).')\b/', '/\b(?:fase|estado|como)\b/'], ' ', $texto);

        if (preg_match('/\b(\d{4}) (\d{4})\b/', $de, $numero) && $expediente = Expediente::with('cliente')->firstWhere('numero', "{$numero[1]}/{$numero[2]}")) {
            return $this->proponerFase($expediente, $fase);
        }

        $hallado = ClienteEnTexto::de($de);
        $clientes = $hallado->clientes;

        if ($actual !== null && ($clientes->isEmpty() || $clientes->contains(fn (Cliente $cliente) => $cliente->is($actual)))) {
            $clientes = collect([$actual]);
        }

        if ($clientes->isEmpty()) {
            return new Contestacion('¿De qué cliente? Escribe su nombre.', espera: $mensaje);
        }

        if ($clientes->count() > 1) {
            return new Contestacion('¿De quién?', opciones: $clientes->take(6)->map(fn (Cliente $cliente) => ['texto' => $cliente->nombre.($cliente->nif ? " ({$cliente->nif})" : ''), 'cliente' => $cliente->id])->values()->all(), espera: $mensaje);
        }

        $cliente = $clientes->first();
        $expedientes = $cliente->expedientes()->with('cliente')->latest('id')->get();

        if ($expedientes->isEmpty()) {
            return new Contestacion("{$cliente->nombre} no tiene ningún expediente.", cliente: $cliente->id);
        }

        if ($hallado->resto === []) {
            $abiertos = $expedientes->reject(fn (Expediente $expediente) => $expediente->estado === EstadoExpediente::Cerrado);
            $candidatos = $anterior?->cliente_id === $cliente->id ? $expedientes->where('id', $anterior->id) : ($abiertos->isEmpty() ? $expedientes : $abiertos);
        } else {
            $nombrado = ExpedienteEnTexto::de($expedientes, $hallado->resto);
            // Si queda una palabra que no se entiende, no se adivina: se enseñan todos.
            $candidatos = $nombrado->nadaMas ? $nombrado->expedientes : $expedientes;
            $seguro = $nombrado->nadaMas;
        }

        return $candidatos->count() === 1 && ($seguro ?? true)
            ? $this->proponerFase($candidatos->first(), $fase)
            : new Contestacion('¿Qué expediente?', opciones: $this->ordenes($candidatos->take(6), $fase === null ? [null] : [$fase]), cliente: $cliente->id);
    }

    private function proponerFase(Expediente $expediente, ?EstadoExpediente $fase): Contestacion
    {
        $ahora = $expediente->estado;

        if ($fase === null) {
            $otras = array_filter(EstadoExpediente::cases(), fn (EstadoExpediente $otra) => $otra !== $ahora);

            return new Contestacion("«{$expediente->titulo}» está en la fase «{$ahora->etiqueta()}». ¿A cuál lo paso?", opciones: $this->ordenes(collect([$expediente]), $otras), cliente: $expediente->cliente_id, expediente: $expediente->id);
        }

        if ($fase === $ahora) {
            return new Contestacion("«{$expediente->titulo}», de {$expediente->cliente->nombre}, ya está en la fase «{$fase->etiqueta()}».", cliente: $expediente->cliente_id, expediente: $expediente->id);
        }

        return new Contestacion(
            "Voy a cambiar la fase de «{$expediente->titulo}», de {$expediente->cliente->nombre}. ¿Está bien?",
            array_values(array_filter([
                ['titulo' => $ahora->etiqueta(), 'detalle' => 'Fase de ahora', 'url' => null],
                ['titulo' => $fase->etiqueta(), 'detalle' => 'Fase nueva', 'url' => null],
                $fase->posicion() < $ahora->posicion() ? ['titulo' => 'Es volver a una fase anterior.', 'detalle' => null, 'url' => null] : null,
            ])),
            propuesta: ['tipo' => 'fase', 'clave' => Str::random(20), 'boton' => 'Cambiar la fase', 'expediente' => $expediente->id, 'desde' => $ahora->value, 'hasta' => $fase->value],
            cliente: $expediente->cliente_id, expediente: $expediente->id,
        );
    }

    private function cambiarFase(array $propuesta, User $usuario): Contestacion
    {
        [$desde, $hasta] = [EstadoExpediente::from($propuesta['desde']), EstadoExpediente::from($propuesta['hasta'])];

        // El cambio y su apunte en el historial, juntos: o los dos o ninguno.
        $expediente = DB::transaction(function () use ($propuesta, $desde, $hasta, $usuario) {
            $expediente = Expediente::lockForUpdate()->find($propuesta['expediente']);

            if ($expediente === null || $expediente->estado !== $desde) {
                return null;
            }

            $expediente->update(['estado' => $hasta]);

            $apunte = new Anotacion(['tipo' => TipoAnotacion::Nota, 'texto' => "Cambio de fase: de «{$desde->etiqueta()}» a «{$hasta->etiqueta()}».", 'para_cliente' => false, 'fecha' => now()]);
            $apunte->expediente()->associate($expediente);
            $apunte->autor()->associate($usuario);
            $apunte->save();

            return $expediente;
        });

        if ($expediente === null) {
            return new Contestacion('No he cambiado nada: alguien ha tocado ese expediente mientras tanto. Pídemelo otra vez.');
        }

        $sinJuicio = $hasta === EstadoExpediente::Senalado && $expediente->pendientes()->whereNull('hecho_el')->where('tipo', TipoPendiente::Vista)->doesntExist();

        return new Contestacion(
            "Hecho. «{$expediente->titulo}» está ahora en la fase «{$hasta->etiqueta()}».",
            array_values(array_filter([
                $sinJuicio ? ['titulo' => 'Falta apuntar la fecha del juicio', 'detalle' => 'En «Apuntar pendiente», dentro del expediente', 'url' => route('expedientes.show', $expediente)] : null,
                ['titulo' => 'Abrir el expediente', 'detalle' => 'El cambio está en su historial', 'url' => route('expedientes.show', $expediente)],
            ])),
            // Lo que se le cuenta al cliente se escribió con la fase anterior.
            ojo: ['texto' => 'Revisa «Puedes contarle»: puede que ya no sea verdad.', 'url' => route('expedientes.edit', $expediente).'#punto'],
            cliente: $expediente->cliente_id,
            expediente: $expediente->id,
        );
    }

    /**
     * Cada botón es la orden completa, con el número del expediente: así no queda ninguna duda.
     *
     * @param  Collection<int, Expediente>  $expedientes
     * @param  array<?EstadoExpediente>  $fases
     * @return list<array{texto: string}>
     */
    private function ordenes(Collection $expedientes, array $fases): array
    {
        return $expedientes->flatMap(fn (Expediente $expediente) => array_map(fn (?EstadoExpediente $fase) => [
            'texto' => $fase === null
                ? "Cambiar la fase de {$expediente->titulo} {$expediente->numero}"
                : "Pasar {$expediente->titulo} {$expediente->numero} a {$fase->etiqueta()}",
        ], array_values($fases)))->values()->all();
    }

    /**
     * La última que se nombra: "de presentado a resuelto" es resuelto.
     */
    private function faseEn(string $texto): ?EstadoExpediente
    {
        $ultima = null;
        $lugar = -1;

        foreach (self::FASES as $fase => $formas) {
            if (preg_match_all("/\b(?:{$formas})\b/", $texto, $halladas, PREG_OFFSET_CAPTURE) && end($halladas[0])[1] > $lugar) {
                [$ultima, $lugar] = [EstadoExpediente::from($fase), end($halladas[0])[1]];
            }
        }

        return $ultima ?? (preg_match('/\b(?:cierra|cerrar)(?:l[oa])?\b/', $texto) ? EstadoExpediente::Cerrado : null);
    }

    private function noLoHago(string $mensaje, ?Cliente $actual): Contestacion
    {
        $nombrados = ClienteEnTexto::de($mensaje)->clientes;
        $cliente = $nombrados->count() === 1 ? $nombrados->first() : ($nombrados->isEmpty() ? $actual : null);

        return new Contestacion(
            'Eso no lo hago desde aquí. Puedo crear un cliente o cambiar la fase de un expediente, y siempre te lo enseño antes de guardar. Lo demás se cambia en su ficha.',
            $cliente ? [['titulo' => "Abrir la ficha de {$cliente->nombre}", 'detalle' => null, 'url' => route('clientes.show', $cliente)]] : [],
            cliente: $cliente?->id,
        );
    }
}
