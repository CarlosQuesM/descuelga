<?php

namespace App\Models;

use App\Enums\TipoCliente;
use App\Models\Concerns\Buscable;
use App\Support\Texto;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tipo', 'nombre', 'nif', 'telefono', 'correo', 'direccion', 'notas'])]
class Cliente extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use Buscable, HasFactory;

    protected $table = 'clientes';

    protected function casts(): array
    {
        return ['tipo' => TipoCliente::class];
    }

    /** @return HasMany<Expediente, $this> */
    public function expedientes(): HasMany
    {
        return $this->hasMany(Expediente::class);
    }

    /** @return HasMany<Documento, $this> */
    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }

    protected function textoBuscable(): string
    {
        // El nombre va primero porque esta columna también sirve para ordenar la lista sin que estorben las tildes.
        return implode(' ', array_filter([
            Texto::normalizar($this->nombre),
            Texto::normalizar($this->correo),
            Texto::compactar($this->nif),
            Texto::normalizar($this->telefono),
            Texto::compactar($this->telefono),
        ]));
    }
}
