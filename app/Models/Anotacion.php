<?php

namespace App\Models;

use App\Enums\TipoAnotacion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tipo', 'texto', 'para_cliente', 'fecha', 'duracion'])]
class Anotacion extends Model
{
    protected $table = 'anotaciones';

    protected function casts(): array
    {
        return [
            'tipo' => TipoAnotacion::class,
            'para_cliente' => 'boolean',
            'fecha' => 'datetime',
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
