<?php

namespace App\Models;

use App\Enums\TipoPendiente;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tipo', 'texto', 'fecha', 'hora'])]
class Pendiente extends Model
{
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

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
