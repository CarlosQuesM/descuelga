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

    /**
     * Solo se puede eliminar un cliente vacío, creado por error. Con algo dentro se perderían plazos, papeles e historial.
     *
     * @return ?string Por qué no se puede, o null si está vacío
     */
    public function motivoParaNoEliminar(): ?string
    {
        $tiene = array_filter([
            trans_choice('{0}|{1} 1 expediente|[2,*] :count expedientes', $this->expedientes()->count()),
            trans_choice('{0}|{1} 1 archivo|[2,*] :count archivos', $this->documentos()->count()),
        ]);

        return $tiene === [] ? null : 'Tiene '.implode(' y ', $tiene).'. No se puede eliminar, para no perder su historial.';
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
