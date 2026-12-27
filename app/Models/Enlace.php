<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Deja ver el resumen de un expediente a quien tenga la dirección, sin contraseña. Caduca y se puede anular.
 */
class Enlace extends Model
{
    private const MESES = 3;

    protected $table = 'enlaces';

    protected function casts(): array
    {
        return ['caduca_el' => 'datetime'];
    }

    public function expediente(): BelongsTo
    {
        return $this->belongsTo(Expediente::class);
    }

    /**
     * Crea el enlace, o cambia la clave si ya había uno: el anterior deja de funcionar.
     */
    public static function crearPara(Expediente $expediente): self
    {
        $enlace = self::whereBelongsTo($expediente)->first() ?? new self;
        $enlace->expediente()->associate($expediente);
        $enlace->clave = Str::random(40); // Al azar: no se puede adivinar, como pasaría con "expediente 1".
        $enlace->caduca_el = now()->addMonths(self::MESES);
        $enlace->save();

        return $enlace;
    }

    public function haCaducado(): bool
    {
        return $this->caduca_el->isPast();
    }

    public function direccion(): string
    {
        return route('asunto', $this->clave);
    }
}
