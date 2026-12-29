<?php

namespace Tests\Feature;

use App\Enums\TipoArchivo;
use App\Enums\TipoCliente;
use App\Lectura\LectorPdf;
use App\Lectura\LecturaImposible;
use App\Lectura\Paginas;
use App\Lectura\TextoOriginal;
use App\Lectura\TextoProtegido;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LecturaTest extends TestCase
{
    use RefreshDatabase;

    private function expediente(array $cliente = [], array $datos = []): Expediente
    {
        return Expediente::factory()
            ->for(Cliente::factory()->create([
                'tipo' => TipoCliente::Persona, 'nombre' => 'Marta Rueda', 'nif' => '00000014Z', 'telefono' => '600 000 014',
                'correo' => 'marta.rueda@ejemplo.test', 'direccion' => 'Calle Inventada, 14, Valdemar', ...$cliente,
            ]))
            ->create(['contrario' => 'Talleres Lomar, S. L.', ...$datos]);
    }

    private function citacion(): string
    {
        return file_get_contents(database_path('seeders/documentos/citacion-juicio.pdf'));
    }

    private function proteger(string $texto, ?Expediente $expediente = null): TextoProtegido
    {
        return TextoProtegido::de($texto, $expediente ?? $this->expediente());
    }

    public function test_saca_el_texto_de_un_pdf(): void
    {
        $texto = LectorPdf::texto($this->citacion());

        $this->assertStringContainsString('Citación a juicio', $texto);
        $this->assertStringContainsString('autos 412/2026', $texto);
    }

    public function test_el_pie_de_pagina_no_parte_una_frase_que_sigue_en_la_pagina_siguiente(): void
    {
        $texto = LectorPdf::texto(file_get_contents(database_path('seeders/documentos/contrato-reforma.pdf')));

        $this->assertStringContainsString("Antes tiene que hacer fotografías del defecto y\nguardar las facturas.", $texto);
        // El pie se queda una vez, por si lleva algún dato.
        $this->assertSame(1, substr_count($texto, 'Documento ficticio creado para una prueba técnica.'));
        $this->assertStringNotContainsString('Página 3', $texto);
    }

    #[TestWith(['El precio total es de 7.400,00 euros', 'El precio total es de 7.400,00 euros, IVA incluido.'])]
    #[TestWith(['No entran en el precio la pintura del pasillo', 'No entran en el precio la pintura del pasillo, el cambio de la puerta ni cualquier trabajo en la cocina.'])]
    public function test_a_una_frase_no_se_le_pega_el_titulo_del_apartado(string $trozo, string $frase): void
    {
        $original = new TextoOriginal(LectorPdf::texto(file_get_contents(database_path('seeders/documentos/contrato-reforma.pdf'))));

        $this->assertSame($frase, $original->fraseDe($original->buscar($trozo)));
    }

    public function test_dice_en_que_pagina_esta_cada_frase(): void
    {
        $paginas = new Paginas(LectorPdf::paginas(file_get_contents(database_path('seeders/documentos/contrato-reforma.pdf'))));

        $this->assertSame([
            'El precio total es de 7.400,00 euros, IVA incluido.' => 1,
            'Por cada día natural de retraso, la empresa descontará 45,00 euros del precio.' => 2,
            // Empieza en la 3 y termina en la 4.
            'Antes tiene que hacer fotografías del defecto y guardar las facturas.' => 3,
        ], $paginas->de([
            'El precio total es de 7.400,00 euros, IVA incluido.',
            'Por cada día natural de retraso, la empresa descontará 45,00 euros del precio.',
            'Antes tiene que hacer fotografías del defecto y guardar las facturas.',
            'Esta frase no está en ninguna parte.',
        ]));
    }

    public function test_si_solo_hay_una_pagina_no_se_dice(): void
    {
        $this->assertSame([], (new Paginas(LectorPdf::paginas($this->citacion())))->de(['autos 412/2026']));
    }

    public function test_un_pdf_sin_texto_o_estropeado_se_explica(): void
    {
        $vacio = "%PDF-1.4\n1 0 obj\n<</Type/Catalog/Pages 2 0 R>>\nendobj\n2 0 obj\n<</Type/Pages/Kids[3 0 R]/Count 1>>\nendobj\n3 0 obj\n<</Type/Page/Parent 2 0 R/MediaBox[0 0 9 9]>>\nendobj\ntrailer\n<</Root 1 0 R>>\n%%EOF";

        foreach ([$vacio, "%PDF-1.4\n".implode('', array_map('chr', range(0, 255)))."\n%%EOF"] as $pdf) {
            try {
                LectorPdf::texto($pdf);
                $this->fail('Tenía que avisar de que no se puede leer.');
            } catch (LecturaImposible $error) {
                $this->assertStringContainsString('texto', $error->getMessage());
            }
        }
    }

    public function test_solo_se_leen_los_pdf(): void
    {
        $documento = new Documento;
        $documento->tipo = TipoArchivo::Jpg;

        $this->expectException(LecturaImposible::class);
        LectorPdf::leer($documento);
    }

    public function test_de_la_citacion_no_sale_ningun_dato_personal(): void
    {
        $protegido = $this->proteger(LectorPdf::texto($this->citacion()));

        foreach (['Marta', 'Rueda', '00000014Z', '600 000 014', 'Lomar', 'Julián', 'Soto'] as $dato) {
            $this->assertStringNotContainsString($dato, $protegido->texto());
        }

        // Lo que la IA necesita sigue en su sitio.
        foreach (['18 de febrero de 2027', '10:15 horas', '5 de febrero', '412/2026', 'documento de identidad'] as $dato) {
            $this->assertStringContainsString($dato, preg_replace('/\s+/', ' ', $protegido->texto()));
        }
    }

    public function test_funciona_con_un_documento_sacado_de_una_lista(): void
    {
        $expediente = $this->expediente();

        foreach (['Primera', 'Segunda'] as $nombre) {
            $documento = new Documento(['nombre' => $nombre, 'categoria' => 'notificacion']);
            $documento->tipo = TipoArchivo::Pdf;
            $documento->cliente()->associate($expediente->cliente);
            $documento->expediente()->associate($expediente);
            $documento->guardarConContenido($this->citacion());
        }

        $this->assertStringContainsString('[CLIENTE_1]', TextoProtegido::deDocumento(Documento::all()->last())->texto());
    }

    public function test_se_tapa_aunque_este_escrito_de_otra_forma(): void
    {
        $expediente = $this->expediente();

        foreach ([
            'doña MARTA RUEDA', 'la Sra. Rueda acudió', "Marta\nRueda", 'RUEDA, MARTA', 'D.N.I. 00.000.014-Z', 'Teléfono+34 600-000-014',
            'NIE X1234567L', 'CIF B-00000033', 'tel. 91 000 00 00', 'otro@correo.test', 'ES91 0000 0000 0000 0000 0000',
            'TALLERES LOMAR', 'Calle Inventada, 14, Valdemar', 'D. Julián Soto', 'Dña. Ana de la Fuente',
        ] as $original) {
            $texto = $this->proteger("Consta {$original}.", $expediente)->texto();

            $this->assertMatchesRegularExpression('/\[[A-Z]+_\d+\]/', $texto, $original);
            $this->assertDoesNotMatchRegularExpression('/marta|rueda|lomar|000|1234567|@|inventada|soto|fuente/i', $texto, $original);
        }
    }

    public function test_las_fechas_horas_e_importes_no_se_tapan(): void
    {
        $texto = 'El 18/02/2027 a las 10:15, el 8.02.2027 10.15 y el 2027-02-18. Autos 412/2026. Son 1.250,50 euros. NIG 0000044420260000412.';

        $this->assertSame($texto, $this->proteger($texto)->texto());
    }

    public function test_un_nombre_no_se_tapa_dentro_de_otra_palabra(): void
    {
        $expediente = $this->expediente(['nombre' => 'Ana Sol']);

        $this->assertSame('Analizada la solicitud, el sol salió.', $this->proteger('Analizada la solicitud, el sol salió.', $expediente)->texto());
    }

    public function test_los_datos_vuelven_a_su_sitio(): void
    {
        $texto = "Doña Marta Rueda, DNI 00000014Z, contra TALLERES LOMAR, S. L.\nLa Sra. Rueda propone a D. Julián Soto.";
        $protegido = $this->proteger($texto);

        $this->assertNotSame($texto, $protegido->texto());
        $this->assertSame($texto, $protegido->restaurar($protegido->texto()));
    }

    public function test_una_empresa_no_pierde_su_ultimo_punto_si_la_ia_no_lo_pone(): void
    {
        $protegido = $this->proteger('Se requiere a Bar Tres Olmos, S. L. que presente el plano.', $this->expediente(['nombre' => 'Bar Tres Olmos, S. L.']));

        $this->assertSame('Piden a Bar Tres Olmos, S. L. que presente el plano.', $protegido->restaurar('Piden a [CLIENTE_1] que presente el plano.'));
        $this->assertSame('Lo presenta Bar Tres Olmos, S. L.', $protegido->restaurar('Lo presenta [CLIENTE_1].'));
        $this->assertSame('Se requiere a Bar Tres Olmos, S. L. que presente el plano.', $protegido->restaurar($protegido->texto()));
    }

    public function test_sin_datos_en_la_ficha_tambien_funciona(): void
    {
        $expediente = $this->expediente(['nif' => null, 'telefono' => null, 'correo' => null, 'direccion' => null], ['contrario' => null]);

        $this->assertStringNotContainsString('Rueda', $this->proteger('Comparece Marta Rueda.', $expediente)->texto());
    }
}
