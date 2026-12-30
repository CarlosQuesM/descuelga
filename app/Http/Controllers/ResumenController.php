<?php

namespace App\Http\Controllers;

use App\Enums\TipoPendiente;
use App\Models\Enlace;
use App\Models\Expediente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * El resumen que ve el cliente. Solo lleva lo que el abogado ya le contaría por teléfono.
 */
class ResumenController extends Controller
{
    /**
     * La página del cliente, sin contraseña. Un enlace falso, caducado o anulado responde siempre lo mismo.
     */
    public function show(string $clave): Response
    {
        $enlace = Enlace::firstWhere('clave', $clave);

        return $enlace === null || $enlace->haCaducado()
            ? $this->pagina('asunto-no-disponible', [], 404)
            : $this->pagina('asunto', [...$this->datos($enlace->expediente), 'caduca' => $enlace->caduca_el]);
    }

    /**
     * Para que el abogado la revise antes de mandarla.
     */
    public function previa(Expediente $expediente): Response
    {
        return $this->pagina('asunto', [...$this->datos($expediente), 'caduca' => null]);
    }

    public function store(Expediente $expediente): RedirectResponse
    {
        Enlace::crearPara($expediente);

        return $this->volver($expediente, 'Enlace creado. Cópialo o envíalo por correo.');
    }

    public function destroy(Expediente $expediente): RedirectResponse
    {
        Enlace::whereBelongsTo($expediente)->delete();

        return $this->volver($expediente, 'Enlace anulado. Ya no se puede abrir.');
    }

    /**
     * Se elige lo que sale, no lo que se quita: un dato nuevo del expediente no llega aquí por descuido.
     */
    private function datos(Expediente $expediente): array
    {
        $pendientes = $expediente->pendientes()->whereNull('hecho_el')->get();

        return [
            'nombre' => $expediente->cliente->nombre,
            'titulo' => $expediente->titulo,
            'contrario' => $expediente->contrario,
            'estado' => $expediente->estado,
            'punto' => $expediente->punto,
            'organo' => $expediente->organo,
            // Solo el día y la hora. El texto lo escribe el abogado para él y podría llevar algo interno.
            'citas' => $pendientes->where('tipo', TipoPendiente::Vista)
                ->filter(fn ($cita) => $cita->fecha->gte(today()))
                ->map(fn ($cita) => ['fecha' => $cita->fecha, 'hora' => $cita->hora ? substr($cita->hora, 0, 5) : null])
                ->values(),
            'faltaElJuicio' => $expediente->faltaElJuicio(),
            'llevar' => $pendientes->where('tipo', TipoPendiente::Pedir)->pluck('texto'),
        ];
    }

    private function pagina(string $vista, array $datos, int $codigo = 200): Response
    {
        return response()->view($vista, $datos, $codigo, ['Cache-Control' => 'private, no-store']);
    }

    private function volver(Expediente $expediente, string $aviso): RedirectResponse
    {
        return redirect(route('expedientes.show', $expediente).'#resumen')->with('aviso', $aviso);
    }
}
