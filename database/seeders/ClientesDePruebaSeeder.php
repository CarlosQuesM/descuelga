<?php

namespace Database\Seeders;

use App\Enums\CategoriaDocumento;
use App\Enums\EstadoExpediente;
use App\Enums\Jurisdiccion;
use App\Enums\TipoAnotacion;
use App\Enums\TipoArchivo;
use App\Enums\TipoCliente;
use App\Enums\TipoPendiente;
use App\Models\Anotacion;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\Pendiente;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Clientes, expedientes, archivos, pendientes e historial ficticios. Se puede repetir: los clientes que ya existen no se tocan.
 *
 * Los pendientes se cuentan en días laborables desde el día en que se cargan, y están repartidos en unas seis semanas:
 * así «Vence pronto» tiene contenido aunque alguien entre semanas después.
 */
class ClientesDePruebaSeeder extends Seeder
{
    public function run(): void
    {
        $abogado = User::oldest('id')->first();
        // Solo pone nombre a quien sube las notificaciones: nadie sabe su contraseña, así que no puede entrar.
        $administracion = User::firstOrCreate(['email' => 'sara.molina@ejemplo.test'], ['name' => 'Sara Molina (administración)', 'password' => Str::random(40)]);

        // Al revés, para que Marta quede la última en entrar y salga la primera en el inicio.
        foreach (array_reverse($this->clientes()) as $datos) {
            if (Cliente::where('nif', $datos['cliente']['nif'])->exists()) {
                continue;
            }

            DB::transaction(function () use ($datos, $abogado, $administracion) {
                $cliente = new Cliente($datos['cliente']);
                $cliente->created_at = $datos['desde'];
                $cliente->save();

                foreach ($datos['expedientes'] as $ficha) {
                    $expediente = new Expediente($ficha['datos']);
                    $expediente->cliente()->associate($cliente);
                    $expediente->responsable()->associate($abogado);
                    $expediente->abrir($ficha['anio'] ?? null);

                    foreach ($ficha['archivos'] ?? [] as $archivo => [$nombre, $categoria, $subido]) {
                        $documento = new Documento(['nombre' => $nombre, 'categoria' => $categoria]);
                        $documento->tipo = TipoArchivo::Pdf;
                        $documento->created_at = $subido;
                        $documento->cliente()->associate($cliente);
                        $documento->expediente()->associate($expediente);
                        $documento->subidoPor()->associate($categoria === CategoriaDocumento::Notificacion ? $administracion : $abogado);
                        $documento->guardarConContenido(file_get_contents(__DIR__."/documentos/{$archivo}.pdf"));
                    }

                    foreach ($ficha['pendientes'] ?? [] as [$tipo, $texto, $fecha, $hora]) {
                        $pendiente = new Pendiente(['tipo' => $tipo, 'texto' => $texto, 'fecha' => $fecha, 'hora' => $hora]);
                        $pendiente->expediente()->associate($expediente);
                        $pendiente->autor()->associate($abogado);
                        $pendiente->save();
                    }

                    foreach ($ficha['historial'] ?? [] as [$tipo, $texto, $paraCliente, $fecha, $segundos]) {
                        $anotacion = new Anotacion(['tipo' => $tipo, 'texto' => $texto, 'para_cliente' => $paraCliente, 'fecha' => $fecha, 'duracion' => $segundos]);
                        $anotacion->expediente()->associate($expediente);
                        $anotacion->autor()->associate($abogado);
                        $anotacion->save();
                    }
                }
            });
        }
    }

    /**
     * Algo que vence dentro de unos días laborables. Sin días, no tiene fecha.
     */
    private function pendiente(TipoPendiente $tipo, string $texto, ?int $dias = null, ?string $hora = null): array
    {
        return [$tipo, $texto, $dias === null ? null : $this->dentroDe($dias), $hora];
    }

    private function avance(string $texto, string $fecha): array
    {
        return [TipoAnotacion::Avance, $texto, true, Carbon::parse($fecha), null];
    }

    private function llamada(string $texto, string $fecha, int $minutos): array
    {
        return [TipoAnotacion::Llamada, $texto, false, Carbon::parse($fecha), $minutos * 60];
    }

    private function nota(string $texto, string $fecha): array
    {
        return [TipoAnotacion::Nota, $texto, false, Carbon::parse($fecha), null];
    }

    private function dentroDe(int $dias): Carbon
    {
        $fecha = today()->addWeekdays($dias);

        while ($this->esFestivo($fecha)) {
            $fecha->addDay();
        }

        return $fecha;
    }

    private function hace(int $dias): Carbon
    {
        $fecha = today()->subWeekdays($dias);

        while ($this->esFestivo($fecha)) {
            $fecha->subDay();
        }

        return $fecha;
    }

    /**
     * Fines de semana, Navidad, Año Nuevo y Reyes: nadie presenta ni sube nada esos días.
     */
    private function esFestivo(Carbon $fecha): bool
    {
        return $fecha->isWeekend() || in_array($fecha->format('m-d'), ['12-25', '01-01', '01-06'], true);
    }

    /** @return list<array{cliente: array<string, mixed>, desde: string, expedientes: list<array<string, mixed>>}> */
    private function clientes(): array
    {
        $audiencia = $this->dentroDe(11)->locale('es')->translatedFormat('j \d\e F');

        return [
            [
                'cliente' => [
                    'tipo' => TipoCliente::Persona, 'nombre' => 'Marta Rueda', 'nif' => '00000014Z',
                    'telefono' => '600 000 014', 'correo' => 'marta.rueda@ejemplo.test', 'direccion' => 'Calle Inventada, 14, Valdemar',
                    'notas' => 'Prefiere que la llamen por la tarde.',
                ],
                'desde' => '2025-01-20',
                'expedientes' => [
                    [
                        'anio' => 2025,
                        'datos' => [
                            'titulo' => 'Devolución de la fianza', 'jurisdiccion' => Jurisdiccion::Civil, 'estado' => EstadoExpediente::Cerrado,
                            'contrario' => 'Inmuebles Tejo, S. L.',
                            'punto' => 'El asunto está cerrado. Le devolvieron los 850 euros de la fianza en marzo de 2025.',
                        ],
                        'archivos' => ['justificante-fianza' => ['Justificante de la fianza', CategoriaDocumento::Prueba, '2025-03-14 12:00']],
                        'historial' => [$this->avance('La inmobiliaria devuelve la fianza. Asunto cerrado.', '2025-03-14 12:10')],
                    ],
                    [
                        'datos' => [
                            'titulo' => 'Despido', 'jurisdiccion' => Jurisdiccion::Laboral, 'estado' => EstadoExpediente::Presentado,
                            'contrario' => 'Talleres Lomar, S. L.', 'autos' => '412/2026',
                            'organo' => 'Tribunal de Instancia de Valdemar, Sección de lo Social',
                            'punto' => "La demanda está presentada desde el 18 de noviembre.\nFalta que el juzgado ponga fecha al juicio. En cuanto llegue, la llamamos.",
                            'notas_internas' => "El testigo, Julián Soto, aún no ha confirmado. No darlo por seguro.\n\nQueda por cobrar la segunda provisión de fondos.",
                        ],
                        // La citación llega la última y nadie la ha leído todavía: es la que se prueba con la IA.
                        'archivos' => [
                            'carta-despido' => ['Carta de despido', CategoriaDocumento::Prueba, '2026-10-20 10:00'],
                            'acta-conciliacion' => ['Acta de conciliación', CategoriaDocumento::Resolucion, '2026-11-10 13:30'],
                            'demanda-despido' => ['Demanda por despido', CategoriaDocumento::Escrito, '2026-11-18 11:30'],
                            'citacion-juicio' => ['Citación a juicio', CategoriaDocumento::Notificacion, $this->hace(2)->setTime(9, 40)],
                        ],
                        'pendientes' => [
                            $this->pendiente(TipoPendiente::Promesa, 'Llamarla en cuanto haya fecha de juicio', 1),
                            $this->pendiente(TipoPendiente::Tarea, 'Confirmar si declara el testigo', 8),
                        ],
                        'historial' => [
                            $this->avance('Conciliación sin acuerdo. La empresa no reconoce la improcedencia.', '2026-11-10 13:00'),
                            $this->avance('Demanda presentada.', '2026-11-18 11:30'),
                            $this->llamada('Pregunta si ya hay fecha. Le digo que todavía no y que la llamaremos.', '2026-12-10 17:20', 4),
                        ],
                    ],
                ],
            ],
            [
                'cliente' => [
                    'tipo' => TipoCliente::Persona, 'nombre' => 'Martín Olmedo', 'nif' => '00000027S',
                    'telefono' => '600 000 027', 'correo' => 'martin.olmedo@ejemplo.test', 'direccion' => 'Avenida Ficticia, 27, Valdemar',
                ],
                'desde' => '2026-04-08',
                'expedientes' => [
                    [
                        'datos' => [
                            'titulo' => 'Obras mal hechas', 'jurisdiccion' => Jurisdiccion::Civil, 'estado' => EstadoExpediente::Senalado,
                            'contrario' => 'Reformas Brisa, S. L.', 'autos' => '233/2026',
                            'organo' => 'Tribunal de Instancia de Valdemar, Sección Civil',
                            'punto' => "La audiencia previa es el {$audiencia}. No hace falta que venga.",
                            'notas_internas' => 'Faltan las fotos de las obras. Sin ellas, el informe del perito se queda corto.',
                        ],
                        // Cuatro páginas: es el que sirve para preguntar a la IA.
                        'archivos' => [
                            'presupuesto-obras' => ['Presupuesto de la reforma', CategoriaDocumento::Contrato, '2026-04-08 17:15'],
                            'contrato-reforma' => ['Contrato de reforma', CategoriaDocumento::Contrato, '2026-04-08 17:20'],
                        ],
                        'pendientes' => [
                            $this->pendiente(TipoPendiente::Pedir, 'Fotos de las obras'),
                            $this->pendiente(TipoPendiente::Tarea, 'Revisar el informe del perito', 5),
                            $this->pendiente(TipoPendiente::Vista, 'Audiencia previa', 11, '09:30'),
                        ],
                        'historial' => [
                            $this->avance('El tribunal admite la demanda.', '2026-09-22 10:15'),
                            $this->llamada('Buscará las fotos en el móvil antiguo. Está molesto por lo que tarda todo.', '2026-12-03 12:05', 9),
                        ],
                    ],
                ],
            ],
            [
                'cliente' => [
                    'tipo' => TipoCliente::Empresa, 'nombre' => 'Rótulos Marea, S. L.', 'nif' => 'B00000033',
                    'telefono' => '600 000 033', 'correo' => 'administracion@rotulosmarea.test', 'direccion' => 'Polígono Imaginario, nave 3, Valdemar',
                ],
                'desde' => '2026-07-01',
                'expedientes' => [
                    [
                        'datos' => [
                            'titulo' => 'Factura impagada', 'jurisdiccion' => Jurisdiccion::Mercantil, 'estado' => EstadoExpediente::Preparacion,
                            'contrario' => 'Cafeterías Alba, S. L.',
                            'punto' => 'Estamos preparando la reclamación. Para presentarla solo falta el albarán firmado.',
                            'notas_internas' => 'Falta el albarán firmado. Pedirlo antes de presentar nada.',
                        ],
                        'archivos' => ['factura-impagada' => ['Factura 2026/087', CategoriaDocumento::Prueba, '2026-07-01 09:30']],
                        'pendientes' => [
                            $this->pendiente(TipoPendiente::Pedir, 'Albarán firmado'),
                            $this->pendiente(TipoPendiente::Tarea, 'Presentar la reclamación', 14),
                        ],
                        'historial' => [$this->nota('El deudor ofrece pagar la mitad. El cliente no lo acepta.', '2026-12-15 09:40')],
                    ],
                ],
            ],
            [
                'cliente' => [
                    'tipo' => TipoCliente::Persona, 'nombre' => 'Elena Quiroga', 'nif' => '00000041H',
                    'telefono' => '600 000 041', 'correo' => 'elena.quiroga@ejemplo.test', 'direccion' => 'Plaza Imaginada, 5, Valdemar',
                    'notas' => 'No llamar en horario de colegio, de 9 a 14.',
                ],
                'desde' => '2026-10-05',
                'expedientes' => [
                    [
                        'datos' => [
                            'titulo' => 'Divorcio de mutuo acuerdo', 'jurisdiccion' => Jurisdiccion::Familia, 'estado' => EstadoExpediente::Preparacion,
                            'punto' => 'El convenio está casi cerrado. Falta acordar el reparto de las vacaciones.',
                            'notas_internas' => 'La otra parte puede cambiar de idea con la vivienda. No darla por acordada.',
                        ],
                        'pendientes' => [
                            $this->pendiente(TipoPendiente::Promesa, 'Mandarle el borrador del convenio', 3),
                            $this->pendiente(TipoPendiente::Pedir, 'Libro de familia'),
                            $this->pendiente(TipoPendiente::Tarea, 'Cerrar el calendario de vacaciones', 18),
                        ],
                        'historial' => [$this->llamada('Quiere que los niños pasen con ella la primera mitad de agosto.', '2026-12-17 16:45', 12)],
                    ],
                ],
            ],
            [
                'cliente' => [
                    'tipo' => TipoCliente::Empresa, 'nombre' => 'Bar Tres Olmos, S. L.', 'nif' => 'B00000074',
                    'telefono' => '600 000 074', 'correo' => 'hola@tresolmos.test', 'direccion' => 'Calle del Ejemplo, 2, Valdemar',
                ],
                'desde' => '2026-09-14',
                'expedientes' => [
                    [
                        'datos' => [
                            'titulo' => 'Licencia de la terraza', 'jurisdiccion' => Jurisdiccion::Administrativo, 'estado' => EstadoExpediente::Presentado,
                            'contrario' => 'Ayuntamiento de Valdemar', 'autos' => 'LT-88/2026',
                            'punto' => 'La solicitud está presentada. Estamos pendientes de lo que diga el Ayuntamiento.',
                        ],
                        // Este documento da el plazo en días, sin fecha: la IA lo cuenta, pero no lo calcula.
                        'archivos' => ['requerimiento-terraza' => ['Requerimiento del Ayuntamiento', CategoriaDocumento::Notificacion, $this->hace(1)->setTime(12, 5)]],
                        'pendientes' => [$this->pendiente(TipoPendiente::Tarea, 'Visitar el local y medir la terraza', 22)],
                        'historial' => [$this->avance('Solicitud de licencia presentada.', '2026-10-02 09:20')],
                    ],
                ],
            ],
            [
                'cliente' => [
                    'tipo' => TipoCliente::Persona, 'nombre' => 'Andrés Palomo', 'nif' => '00000058N',
                    'telefono' => '600 000 058', 'correo' => 'andres.palomo@ejemplo.test', 'direccion' => 'Camino Supuesto, 8, Valdemar',
                ],
                'desde' => '2025-11-11',
                'expedientes' => [
                    [
                        'anio' => 2025,
                        'datos' => [
                            'titulo' => 'Herencia de su padre', 'jurisdiccion' => Jurisdiccion::Civil, 'estado' => EstadoExpediente::Resuelto,
                            'punto' => 'La herencia ya está firmada ante notario. Solo falta inscribir la casa a su nombre.',
                        ],
                        'pendientes' => [$this->pendiente(TipoPendiente::Tarea, 'Recoger la escritura del Registro', 26)],
                        'historial' => [$this->avance('Firma de la herencia ante notario.', '2026-12-11 10:00')],
                    ],
                ],
            ],
            [
                'cliente' => [
                    'tipo' => TipoCliente::Persona, 'nombre' => 'Teresa Lozano', 'nif' => '00000066C',
                    'telefono' => '600 000 066', 'correo' => 'teresa.lozano@ejemplo.test', 'direccion' => 'Paseo Supuesto, 21, Valdemar',
                ],
                'desde' => '2026-11-24',
                'expedientes' => [
                    [
                        'datos' => [
                            'titulo' => 'Estafa en un alquiler', 'jurisdiccion' => Jurisdiccion::Penal, 'estado' => EstadoExpediente::Presentado,
                            'autos' => '318/2026', 'organo' => 'Tribunal de Instancia de Valdemar, Sección de Instrucción',
                            'punto' => "La denuncia está admitida. El juzgado ha pedido al banco los datos de la cuenta a la que hizo el pago.\nCuando el banco conteste, la llamamos.",
                            'notas_internas' => 'No decirle que va a recuperar el dinero: todavía no se sabe de quién es la cuenta.',
                        ],
                        'pendientes' => [
                            $this->pendiente(TipoPendiente::Pedir, 'Justificante de la transferencia'),
                            $this->pendiente(TipoPendiente::Tarea, 'Preguntar al juzgado si ha contestado el banco', 16),
                        ],
                        'historial' => [
                            $this->avance('El juzgado admite la denuncia.', '2026-12-04 11:20'),
                            $this->llamada('Pregunta si va a recuperar el dinero. Le digo que todavía no se puede saber.', '2026-12-16 18:05', 6),
                        ],
                    ],
                ],
            ],
        ];
    }
}
