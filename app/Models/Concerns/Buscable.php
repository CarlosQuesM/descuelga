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
     * Tienen que aparecer todas las palabras, en cualquier orden. De una palabra vale cualquier trozo;
     * un número tiene que coincidir en orden y desde la primera cifra.
     */
    public function scopeBuscar(Builder $consulta, string $texto): void
    {
        foreach (Texto::terminos($texto) as $termino) {
            $inicio = ctype_digit(str_replace(' ', '', $termino)) ? '% ' : '%';

            $contiene = fn (Builder $donde, string $columna) => $donde->where(fn (Builder $grupo) => $grupo
                ->whereRaw("(' ' || {$columna}) like ?", ["{$inicio}{$termino}%"])
                ->orWhereRaw("(' ' || {$columna}) like ?", [$inicio.str_replace(' ', '', $termino).'%']));

            $consulta->where(function (Builder $grupo) use ($contiene) {
                $contiene($grupo, $this->qualifyColumn('busqueda'));

                foreach ($this->relacionesBuscables() as $relacion) {
                    $grupo->orWhereHas($relacion, fn (Builder $otra) => $contiene($otra, 'busqueda'));
                }
            });
        }
    }
}
