<?php

namespace App\Models\Concerns;

use App\Support\Texto;
use Illuminate\Database\Eloquent\Builder;

/**
 * Búsqueda sin importar tildes ni mayúsculas. Cada modelo dice qué datos se buscan
 * y se guardan ya normalizados en la columna "busqueda". Funciona igual en cualquier base de datos.
 */
trait Buscable
{
    abstract protected function textoBuscable(): string;

    /**
     * Relaciones en las que también se busca. Por ejemplo, el cliente de un expediente.
     *
     * @return list<string>
     */
    protected function relacionesBuscables(): array
    {
        return [];
    }

    protected static function bootBuscable(): void
    {
        static::saving(function (self $modelo) {
            $modelo->busqueda = $modelo->textoBuscable();
        });
    }

    /**
     * Tienen que aparecer todas las palabras, en cualquier orden.
     */
    public function scopeBuscar(Builder $consulta, string $texto): void
    {
        foreach (array_filter(explode(' ', Texto::normalizar(Texto::sinPrefijo($texto))), 'strlen') as $palabra) {
            $consulta->where(function (Builder $grupo) use ($palabra) {
                $grupo->where($this->qualifyColumn('busqueda'), 'like', "%{$palabra}%");

                foreach ($this->relacionesBuscables() as $relacion) {
                    $grupo->orWhereHas($relacion, fn (Builder $otra) => $otra->where('busqueda', 'like', "%{$palabra}%"));
                }
            });
        }
    }
}
