<?php

namespace App\Models;

use App\Enums\CategoriaDocumento;
use App\Enums\TipoArchivo;
use App\Models\Concerns\Buscable;
use App\Support\Texto;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

#[Fillable(['nombre', 'categoria'])]
class Documento extends Model
{
    use Buscable;

    protected $table = 'documentos';

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaDocumento::class,
            'tipo' => TipoArchivo::class,
        ];
    }

    /** @return BelongsTo<Cliente, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** @return BelongsTo<Expediente, $this> */
    public function expediente(): BelongsTo
    {
        return $this->belongsTo(Expediente::class);
    }

    /**
     * Guarda la ficha y el contenido juntos: o entran los dos o ninguno.
     */
    public function guardarConContenido(string $contenido): void
    {
        DB::transaction(function () use ($contenido) {
            $this->tamano = strlen($contenido);
            $this->save();

            // Como flujo, para que PostgreSQL lo reciba como datos binarios y no como texto.
            $flujo = fopen('php://temp', 'r+');
            fwrite($flujo, $contenido);
            rewind($flujo);

            DB::table('documento_contenidos')->insert(['documento_id' => $this->id, 'contenido' => $flujo]);
        });
    }

    public function contenido(): string
    {
        $contenido = DB::table('documento_contenidos')->where('documento_id', $this->id)->value('contenido');

        // PostgreSQL devuelve un flujo y SQLite, el texto directamente.
        return is_resource($contenido) ? stream_get_contents($contenido) : (string) $contenido;
    }

    /**
     * La IA solo lee los PDF que están en un expediente: lo que encuentra se apunta en él.
     */
    public function sePuedeLeer(): bool
    {
        return $this->tipo === TipoArchivo::Pdf && $this->expediente_id !== null;
    }

    public function nombreDeArchivo(): string
    {
        $extension = '.'.$this->tipo->value;

        return Str::endsWith(Str::lower($this->nombre), $extension) ? $this->nombre : $this->nombre.$extension;
    }

    public function tamanoLegible(): string
    {
        return $this->tamano < 1024 * 1024
            ? max(1, (int) round($this->tamano / 1024)).' KB'
            : Number::format($this->tamano / 1024 / 1024, 1, locale: 'es').' MB';
    }

    protected function textoBuscable(): string
    {
        return Texto::normalizar($this->nombre.' '.$this->categoria->etiqueta());
    }

    protected function relacionesBuscables(): array
    {
        return ['cliente', 'expediente'];
    }
}
