<?php

namespace App\Asistente;

use App\Enums\EstadoExpediente;
use App\Enums\TipoPendiente;
use App\Models\Anotacion;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\Pendiente;
use App\Support\Texto;
use Illuminate\Support\Collection;

/**
 * Saca las respuestas de la base de datos. Aquí no hay IA: todo lo que se enseña está escrito en una ficha.
 */
class Fichas
{
    private const MAXIMO = 8;

    /**
     * @param  ?Expediente  $solo  Si se ha preguntado por un expediente concreto
     * @param  ?Expediente  $anterior  El expediente del que se venía hablando, aunque no se haya nombrado ahora
     */
    public function responder(Interpretacion $entendido, Cliente $cliente, ?Expediente $solo = null, ?Expediente $anterior = null): Contestacion
    {
        // Al buscar algo suelto o pedir la lista se mira todo lo del cliente, para no decir que no hay nada si está en otro asunto.
        $solo ??= in_array($entendido->consulta, [Consulta::Buscar, Consulta::Expedientes], true) ? null : $anterior;

        if ($solo !== null && in_array($entendido->consulta, [Consulta::Contar, Consulta::Expedientes], true)) {
            return $this->resumen($cliente, $solo);
        }

        $donde = $solo ? "«{$solo->titulo}»" : "las fichas de {$cliente->nombre}";
        $expedientes = $solo ? collect([$solo]) : $this->losDe($cliente, $entendido);

        [$texto, $datos] = match ($entendido->consulta) {
            Consulta::Contar => $this->contar($expedientes),
            Consulta::Fechas => $this->pendientes($expedientes, [TipoPendiente::Vista], 'Esto es lo que hay con fecha:', "No hay ningún juicio ni vista con fecha en {$donde}."),
            Consulta::Pendientes => $this->pendientes($expedientes, [TipoPendiente::Plazo, TipoPendiente::Vista, TipoPendiente::Tarea, TipoPendiente::Promesa], 'Queda por hacer:', $solo ? "No queda nada pendiente en {$donde}." : "No queda nada pendiente con {$cliente->nombre}."),
            Consulta::Pedir => $this->pendientes($expedientes, [TipoPendiente::Pedir], 'Tiene que traer:', "No hay nada apuntado que {$cliente->nombre} tenga que traer".($solo ? " para {$donde}." : '.')),
            Consulta::Historial => $this->historial($expedientes, $cliente, $solo),
            Consulta::Archivos => $this->archivos($expedientes, $cliente, $solo),
            Consulta::Contacto => $this->contacto($cliente),
            Consulta::Buscar => $this->buscar($expedientes, $donde, $entendido->palabras),
            default => [$this->cuantos($expedientes, "{$cliente->nombre} tiene", "{$cliente->nombre} no tiene ningún expediente", $entendido->estado), $this->fichas($expedientes)],
        };

        return new Contestacion(
            texto: $texto,
            datos: $datos,
            ojo: in_array($entendido->consulta, [Consulta::Contacto, Consulta::Archivos], true) ? null : $this->sinRevisar($cliente, $solo),
            opciones: $this->paraSeguir($entendido->consulta, $solo),
            cliente: $cliente->id,
            presentar: $entendido->consulta === Consulta::Expedientes,
            expediente: $entendido->consulta === Consulta::Expedientes ? null : ($solo ?? $anterior)?->id,
        );
    }

    /**
     * Un expediente en pocas líneas: en qué fase está, qué se le puede contar al cliente, lo próximo con fecha y lo que falta por pedir.
     */
    public function resumen(Cliente $cliente, Expediente $expediente): Contestacion
    {
        $sinHacer = $expediente->pendientes()->whereNull('hecho_el')->get();
        $proximo = $sinHacer->first(fn (Pendiente $pendiente) => $pendiente->fecha !== null && $pendiente->tipo !== TipoPendiente::Pedir);
        $porPedir = $sinHacer->where('tipo', TipoPendiente::Pedir);
        $fases = EstadoExpediente::cases();
        $lineas = [
            filled($expediente->punto)
                ? ['titulo' => "Puedes contarle:\n{$expediente->punto}", 'detalle' => null, 'url' => null]
                : ['titulo' => 'Falta escribir qué puedes contarle', 'detalle' => null, 'url' => route('expedientes.edit', $expediente)],
        ];

        if ($proximo) {
            $ficha = $this->ficha($proximo, $expediente, '');
            $lineas[] = [...$ficha, 'titulo' => "Lo próximo: {$proximo->texto}", 'detalle' => rtrim($ficha['detalle'], '. '), 'url' => null];
        }

        if ($porPedir->isNotEmpty()) {
            $lineas[] = ['titulo' => "Falta por pedirle:\n".$porPedir->pluck('texto')->implode("\n"), 'detalle' => null, 'url' => null];
        }

        $lineas[] = [
            'titulo' => 'Abrir el expediente',
            'detalle' => $expediente->jurisdiccion->etiqueta().' '.$expediente->numero.($expediente->contrario ? ', contra '.$expediente->contrario : ''),
            'url' => route('expedientes.show', $expediente),
        ];

        return new Contestacion(
            texto: "«{$expediente->titulo}» está en la fase «{$expediente->estado->etiqueta()}», la ".($expediente->estado->posicion() + 1).' de '.count($fases).'.',
            datos: $lineas,
            ojo: $this->sinRevisar($cliente, $expediente),
            opciones: $this->paraSeguir(Consulta::Contar, $expediente),
            cliente: $cliente->id,
            expediente: $expediente->id,
        );
    }

    /**
     * Los expedientes de todo el despacho: "¿cuántos hay abiertos?", "¿qué despidos llevamos?".
     */
    public function expedientes(Interpretacion $entendido): Contestacion
    {
        $expedientes = $this->filtrar(Expediente::with('cliente')->latest('id')->get(), $entendido);

        return new Contestacion(
            $this->cuantos($expedientes, 'Hay', 'No hay ningún expediente', $entendido->estado).($expedientes->count() > self::MAXIMO ? ' Estos son los últimos:' : ''),
            $this->fichas($expedientes->take(self::MAXIMO), conCliente: true),
        );
    }

    public function delDespacho(Consulta $consulta, ?Cliente $cliente, ?Expediente $anterior = null): Contestacion
    {
        if ($consulta === Consulta::SinRevisar) {
            $documentos = Documento::sinRevisar()->with('cliente')->oldest()->oldest('id')->get();

            return new Contestacion(
                $documentos->isEmpty() ? 'Todas las notificaciones están revisadas.' : 'Nadie ha revisado todavía:',
                $documentos->map(fn (Documento $documento) => [
                    'titulo' => $documento->nombre, 'detalle' => $documento->cliente->nombre.', '.$documento->created_at->translatedFormat('j M Y'), 'url' => route('expedientes.show', $documento->expediente_id),
                ])->all(),
                cliente: $cliente?->id, expediente: $anterior?->id,
            );
        }

        $pendientes = Pendiente::vencePronto()->with('expediente.cliente')->get();

        return new Contestacion(
            $pendientes->isEmpty() ? 'No vence nada en los próximos 7 días.' : 'Lo atrasado y lo de los próximos 7 días:',
            $pendientes->map(fn (Pendiente $pendiente) => $this->ficha($pendiente, $pendiente->expediente, $pendiente->expediente->cliente->nombre))->all(),
            cliente: $cliente?->id, expediente: $anterior?->id,
        );
    }

    /**
     * Los abiertos primero. Si se nombra un asunto ("el despido"), solo ese.
     *
     * @return Collection<int, Expediente>
     */
    private function losDe(Cliente $cliente, Interpretacion $entendido): Collection
    {
        $expedientes = $cliente->expedientes()->latest('id')->get();

        // En una búsqueda, las palabras son lo que se busca y no el asunto.
        return $entendido->consulta === Consulta::Buscar ? $expedientes : $this->filtrar($expedientes, $entendido);
    }

    private function filtrar(Collection $expedientes, Interpretacion $entendido): Collection
    {
        $nombrados = $entendido->palabras === [] ? collect() : $expedientes->filter(fn (Expediente $expediente) => $this->aciertos($expediente->busqueda, $entendido->palabras) > 0);

        return ($nombrados->isEmpty() ? $expedientes : $nombrados)
            ->filter(fn (Expediente $expediente) => $entendido->estado === null || $this->estaCerrado($expediente) === ($entendido->estado === 'cerrados'))
            ->sortBy($this->estaCerrado(...))
            ->values();
    }

    private function estaCerrado(Expediente $expediente): bool
    {
        return $expediente->estado === EstadoExpediente::Cerrado;
    }

    private function cuantos(Collection $expedientes, string $hay, string $ninguno, ?string $estado): string
    {
        $cerrados = $expedientes->filter($this->estaCerrado(...))->count();
        $abiertos = $expedientes->count() - $cerrados;
        $total = $expedientes->count();

        return match (true) {
            $total === 0 => $ninguno.match ($estado) {
                'abiertos' => ' abierto.', 'cerrados' => ' cerrado.', default => '.'
            },
            $abiertos > 0 && $cerrados > 0 => "{$hay} {$total} expedientes: {$abiertos} ".($abiertos === 1 ? 'abierto' : 'abiertos')." y {$cerrados} ".($cerrados === 1 ? 'cerrado' : 'cerrados').'.',
            $total === 1 => "{$hay} un expediente ".($cerrados ? 'cerrado' : 'abierto').'.',
            default => "{$hay} {$total} expedientes ".($cerrados ? 'cerrados' : 'abiertos').'.',
        };
    }

    private function fichas(Collection $expedientes, bool $conCliente = false): array
    {
        return $expedientes->map(fn (Expediente $expediente) => [
            'titulo' => ($conCliente ? $expediente->cliente->nombre.': ' : '').$expediente->titulo,
            'detalle' => $expediente->jurisdiccion->etiqueta().' '.$expediente->numero.($this->estaCerrado($expediente) ? '' : '. '.$expediente->estado->etiqueta()),
            'url' => route('expedientes.show', $expediente),
            'etiqueta' => $this->estaCerrado($expediente) ? 'Cerrado' : 'Abierto',
        ])->all();
    }

    private function contar(Collection $expedientes): array
    {
        // De lo cerrado solo se habla si no hay otra cosa o se ha preguntado por ello.
        $abiertos = $expedientes->reject($this->estaCerrado(...));
        $datos = ($abiertos->isEmpty() ? $expedientes : $abiertos)->filter(fn (Expediente $expediente) => filled($expediente->punto))->map(fn (Expediente $expediente) => [
            'titulo' => $expediente->titulo, 'detalle' => $expediente->punto, 'url' => route('expedientes.show', $expediente),
        ])->values()->all();

        return [$datos === [] ? 'Todavía no hay nada escrito en «Puedes contarle».' : 'Puedes contarle:', $datos];
    }

    /** @param  list<TipoPendiente>  $tipos */
    private function pendientes(Collection $expedientes, array $tipos, string $hay, string $nada): array
    {
        $pendientes = Pendiente::whereIn('expediente_id', $expedientes->pluck('id'))->whereNull('hecho_el')->whereIn('tipo', $tipos)
            // Sin fecha, al final: cada base de datos ordena los vacíos a su manera.
            ->orderByRaw('case when fecha is null then 1 else 0 end')->orderBy('fecha')->orderBy('hora')->orderBy('id')->get();
        $porId = $expedientes->keyBy('id');

        return [$pendientes->isEmpty() ? $nada : $hay, $pendientes->map(
            fn (Pendiente $pendiente) => $this->ficha($pendiente, $porId[$pendiente->expediente_id], $porId[$pendiente->expediente_id]->titulo)
        )->all()];
    }

    private function ficha(Pendiente $pendiente, Expediente $expediente, string $de): array
    {
        $cuando = $pendiente->fecha === null ? '' : ', '.$pendiente->fecha->translatedFormat('l j M Y').($pendiente->hora ? ' a las '.substr($pendiente->hora, 0, 5) : '');

        return [
            'titulo' => $pendiente->texto,
            'detalle' => $pendiente->tipo->etiqueta().$cuando.'. '.$de,
            'url' => route('expedientes.show', $expediente),
            'etiqueta' => match (true) {
                $pendiente->fecha === null => null,
                $pendiente->fecha->isBefore(today()) => 'Se ha pasado',
                $pendiente->fecha->isToday() => 'Es hoy',
                default => null,
            },
        ];
    }

    private function historial(Collection $expedientes, Cliente $cliente, ?Expediente $solo): array
    {
        $anotaciones = Anotacion::whereIn('expediente_id', $expedientes->pluck('id'))->latest('fecha')->latest('id')->limit(3)->get();

        return [
            $anotaciones->isEmpty() ? 'El historial de '.($solo ? "«{$solo->titulo}»" : $cliente->nombre).' está vacío.' : ($solo ? "Lo último de «{$solo->titulo}»:" : 'Lo último:'),
            $anotaciones->map($this->nota(...))->all(),
        ];
    }

    private function nota(Anotacion $anotacion): array
    {
        return [
            'titulo' => $anotacion->texto,
            'detalle' => $anotacion->tipo->etiqueta().' del '.$anotacion->fecha->translatedFormat('j M Y'),
            'url' => route('expedientes.show', ['expediente' => $anotacion->expediente_id, 'ver' => 'historial']),
            'privado' => ! $anotacion->para_cliente,
        ];
    }

    private function archivos(Collection $expedientes, Cliente $cliente, ?Expediente $solo): array
    {
        $documentos = Documento::whereIn('expediente_id', $expedientes->pluck('id'))->latest()->latest('id')->limit(self::MAXIMO)->get();

        return [
            $documentos->isEmpty() ? 'No hay archivos en '.($solo ? "«{$solo->titulo}»" : "los expedientes de {$cliente->nombre}").'.' : ($solo ? "Los últimos archivos de «{$solo->titulo}»:" : 'Los últimos archivos:'),
            $documentos->map(fn (Documento $documento) => [
                'titulo' => $documento->nombre, 'detalle' => $documento->categoria->etiqueta().', '.$documento->created_at->translatedFormat('j M Y'), 'url' => route('documentos.show', $documento),
            ])->all(),
        ];
    }

    private function contacto(Cliente $cliente): array
    {
        $datos = array_filter(['Teléfono' => $cliente->telefono, 'Correo' => $cliente->correo, 'Dirección' => $cliente->direccion, 'NIF' => $cliente->nif, 'Notas' => $cliente->notas], 'filled');

        return ["Los datos de {$cliente->nombre}:", array_map(fn (string $nombre, string $dato) => ['titulo' => $dato, 'detalle' => $nombre, 'url' => null], array_keys($datos), $datos)];
    }

    /**
     * Busca en todo lo escrito. Lo que solo es para el abogado sale marcado.
     *
     * @param  list<string>  $palabras
     */
    private function buscar(Collection $expedientes, string $donde, array $palabras): array
    {
        $ids = $expedientes->pluck('id');
        $escrito = collect();

        foreach ($expedientes as $expediente) {
            $url = route('expedientes.show', $expediente);

            if (filled($expediente->punto)) {
                $escrito->push(['titulo' => $expediente->punto, 'detalle' => 'Puedes contarle. '.$expediente->titulo, 'url' => $url]);
            }

            foreach (preg_split('/\n\s*\n/', trim((string) $expediente->notas_internas), flags: PREG_SPLIT_NO_EMPTY) as $nota) {
                $escrito->push(['titulo' => $nota, 'detalle' => $expediente->titulo, 'url' => $url, 'privado' => true]);
            }
        }

        $porId = $expedientes->keyBy('id');
        $escrito = $escrito
            ->concat(Pendiente::whereIn('expediente_id', $ids)->whereNull('hecho_el')->get()->map(fn (Pendiente $pendiente) => $this->ficha($pendiente, $porId[$pendiente->expediente_id], $porId[$pendiente->expediente_id]->titulo)))
            ->concat(Anotacion::whereIn('expediente_id', $ids)->latest('fecha')->get()->map($this->nota(...)))
            ->map(fn (array $dato) => [...$dato, 'aciertos' => $this->aciertos($dato['titulo'], $palabras)])
            ->where('aciertos', '>', 0)->sortByDesc('aciertos')->take(4)
            ->map(fn (array $dato) => collect($dato)->except('aciertos')->all())->values();

        return [$escrito->isEmpty() ? "No hay nada escrito sobre eso en {$donde}." : 'Esto es lo que hay escrito:', $escrito->all()];
    }

    /**
     * Cuántas de esas palabras aparecen, sin importar el final: "testigos" encuentra "testigo".
     *
     * @param  list<string>  $palabras
     */
    private function aciertos(string $texto, array $palabras): int
    {
        $texto = ' '.Texto::normalizar($texto);
        $buscadas = array_unique(array_filter(array_merge([], ...array_map(ClienteEnTexto::sinRelleno(...), $palabras)), fn (string $palabra) => strlen($palabra) >= 3));

        return count(array_filter($buscadas, fn (string $palabra) => str_contains($texto, ' '.substr($palabra, 0, max(4, strlen($palabra) - 2)))));
    }

    /** @return ?array{texto: string, url: string} */
    private function sinRevisar(Cliente $cliente, ?Expediente $solo): ?array
    {
        $documento = Documento::sinRevisar()->whereBelongsTo($solo ?? $cliente)->oldest()->first();

        return $documento === null ? null : [
            'texto' => "{$documento->nombre} está sin revisar. Puede que esto haya cambiado.",
            'url' => route('expedientes.show', $documento->expediente_id),
        ];
    }

    /** @return list<array{texto: string}> */
    private function paraSeguir(Consulta $ahora, ?Expediente $solo): array
    {
        // Hablando de un expediente, hace falta poder volver a la lista si el cliente tiene más.
        $hayMas = $solo !== null && Expediente::where('cliente_id', $solo->cliente_id)->count() > 1;

        // Tres bastan para seguir. Lo demás se puede escribir.
        return collect([Consulta::Contar, Consulta::Fechas, Consulta::Pendientes, Consulta::Pedir, Consulta::Historial])
            ->reject(fn (Consulta $consulta) => $consulta === $ahora)->take(3)
            ->concat($hayMas ? [Consulta::Expedientes] : [])
            ->map(fn (Consulta $consulta) => ['texto' => $consulta->pregunta()])->values()->all();
    }
}
