<?php

namespace Database\Seeders;

use App\Enums\CategoriaDocumento;
use App\Enums\EstadoExpediente;
use App\Enums\Jurisdiccion;
use App\Enums\TipoArchivo;
use App\Enums\TipoCliente;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Clientes, expedientes y archivos ficticios. Se puede repetir: los clientes que ya existen no se tocan.
 */
class ClientesDePruebaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->clientes() as $datos) {
            if (Cliente::where('nif', $datos['cliente']['nif'])->exists()) {
                continue;
            }

            DB::transaction(function () use ($datos) {
                $cliente = Cliente::create($datos['cliente']);

                foreach ($datos['expedientes'] as $ficha) {
                    $expediente = new Expediente($ficha['datos']);
                    $expediente->cliente()->associate($cliente);
                    $expediente->responsable()->associate(User::oldest('id')->first());
                    $expediente->abrir($ficha['anio'] ?? null);

                    foreach ($ficha['archivos'] as $archivo => [$nombre, $categoria]) {
                        $documento = new Documento(['nombre' => $nombre, 'categoria' => $categoria]);
                        $documento->tipo = TipoArchivo::Pdf;
                        $documento->cliente()->associate($cliente);
                        $documento->expediente()->associate($expediente);
                        $documento->guardarConContenido(file_get_contents(__DIR__."/documentos/{$archivo}.pdf"));
                    }
                }
            });
        }
    }

    /** @return list<array{cliente: array<string, mixed>, expedientes: list<array<string, mixed>>}> */
    private function clientes(): array
    {
        return [
            [
                'cliente' => [
                    'tipo' => TipoCliente::Persona, 'nombre' => 'Marta Rueda', 'nif' => '00000014Z',
                    'telefono' => '600 000 014', 'correo' => 'marta.rueda@ejemplo.test', 'direccion' => 'Calle Inventada, 14, Valdemar',
                    'notas' => 'Prefiere que la llamen por la tarde.',
                ],
                'expedientes' => [
                    [
                        'anio' => 2025,
                        'datos' => [
                            'titulo' => 'Devolución de la fianza', 'jurisdiccion' => Jurisdiccion::Civil, 'estado' => EstadoExpediente::Cerrado,
                            'contrario' => 'Inmuebles Tejo, S. L.',
                            'punto' => 'El asunto está cerrado. Le devolvieron los 850 euros de la fianza en marzo de 2025.',
                        ],
                        'archivos' => ['justificante-fianza' => ['Justificante de la fianza', CategoriaDocumento::Prueba]],
                    ],
                    [
                        'datos' => [
                            'titulo' => 'Despido', 'jurisdiccion' => Jurisdiccion::Laboral, 'estado' => EstadoExpediente::Presentado,
                            'contrario' => 'Talleres Lomar, S. L.', 'autos' => '412/2026',
                            'organo' => 'Tribunal de Instancia de Valdemar, Sección de lo Social',
                            'punto' => "La demanda está presentada desde el 18 de noviembre.\nFalta que el juzgado ponga fecha al juicio. En cuanto llegue, la llamamos.",
                            'notas_internas' => "El testigo, Julián Soto, aún no ha confirmado. No darlo por seguro.\n\nQueda por cobrar la segunda provisión de fondos.",
                        ],
                        'archivos' => [
                            'carta-despido' => ['Carta de despido', CategoriaDocumento::Prueba],
                            'acta-conciliacion' => ['Acta de conciliación', CategoriaDocumento::Resolucion],
                            'demanda-despido' => ['Demanda por despido', CategoriaDocumento::Escrito],
                        ],
                    ],
                ],
            ],
            [
                'cliente' => [
                    'tipo' => TipoCliente::Persona, 'nombre' => 'Martín Olmedo', 'nif' => '00000027S',
                    'telefono' => '600 000 027', 'correo' => 'martin.olmedo@ejemplo.test', 'direccion' => 'Avenida Ficticia, 27, Valdemar',
                ],
                'expedientes' => [
                    [
                        'datos' => [
                            'titulo' => 'Obras mal hechas', 'jurisdiccion' => Jurisdiccion::Civil, 'estado' => EstadoExpediente::Senalado,
                            'contrario' => 'Reformas Brisa, S. L.', 'autos' => '233/2026',
                            'organo' => 'Tribunal de Instancia de Valdemar, Sección Civil',
                            'punto' => 'La audiencia previa es el 12 de enero. No hace falta que venga.',
                            'notas_internas' => 'Faltan las fotos de las obras. Sin ellas, el informe del perito se queda corto.',
                        ],
                        'archivos' => ['presupuesto-obras' => ['Presupuesto de la reforma', CategoriaDocumento::Contrato]],
                    ],
                ],
            ],
            [
                'cliente' => [
                    'tipo' => TipoCliente::Empresa, 'nombre' => 'Rótulos Marea, S. L.', 'nif' => 'B00000033',
                    'telefono' => '600 000 033', 'correo' => 'administracion@rotulosmarea.test', 'direccion' => 'Polígono Imaginario, nave 3, Valdemar',
                ],
                'expedientes' => [
                    [
                        'datos' => [
                            'titulo' => 'Factura impagada', 'jurisdiccion' => Jurisdiccion::Mercantil, 'estado' => EstadoExpediente::Preparacion,
                            'contrario' => 'Cafeterías Alba, S. L.',
                            'punto' => 'Estamos preparando la reclamación. Se presentará en enero.',
                            'notas_internas' => 'Falta el albarán firmado. Pedirlo antes de presentar nada.',
                        ],
                        'archivos' => ['factura-impagada' => ['Factura 2026/087', CategoriaDocumento::Prueba]],
                    ],
                ],
            ],
        ];
    }
}
