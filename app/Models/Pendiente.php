<?php

namespace App\Models;

use App\Enums\TipoPendiente;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tipo', 'texto', 'fecha', 'hora'])]
class Pendiente extends Model
{
    private const DIAS_DE_AVISO = 7;

    protected $table = 'pendientes';

    protected function casts(): array
    {
        return [
            'tipo' => TipoPendiente::class,
            'fecha' => 'date',
            'hecho_el' => 'datetime',
        ];
    }

    public function expediente(): BelongsTo
    {
        return $this->belongsTo(Expediente::class);
    }

    /**
     * Lo atrasado y lo de los próximos días.
     */
    #[Scope]
    protected function vencePronto(Builder $consulta): void
    {
        $consulta->whereNull('hecho_el')
            ->whereDate('fecha', '<=', today()->addDays(self::DIAS_DE_AVISO))
            ->orderBy('fecha')->orderBy('hora')->orderBy('id');
    }

    /**
     * El documento de donde salió, si lo encontró la lectura con IA.
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
