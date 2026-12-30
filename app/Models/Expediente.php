<?php

namespace App\Models;

use App\Enums\EstadoExpediente;
use App\Enums\Jurisdiccion;
use App\Enums\TipoAnotacion;
use App\Enums\TipoPendiente;
use App\Models\Concerns\Buscable;
use App\Support\Texto;
use Database\Factories\ExpedienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

#[Fillable(['titulo', 'jurisdiccion', 'estado', 'punto', 'organo', 'autos', 'contrario', 'notas_internas'])]
class Expediente extends Model
{
    /** @use HasFactory<ExpedienteFactory> */
    use Buscable, HasFactory;

    protected $table = 'expedientes';

    protected function casts(): array
    {
        return [
            'jurisdiccion' => Jurisdiccion::class,
            'estado' => EstadoExpediente::class,
        ];
    }

    /** @return BelongsTo<Cliente, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** @return BelongsTo<User, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Documento, $this> */
    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }

    public function anotaciones(): HasMany
    {
        return $this->hasMany(Anotacion::class)->latest('fecha')->latest('id');
    }

    public function enlace(): HasOne
    {
        return $this->hasOne(Enlace::class);
    }

    public function pendientes(): HasMany
    {
        return $this->hasMany(Pendiente::class)->orderBy('fecha')->orderBy('hora')->orderBy('id');
    }

    /**
     * Guarda un expediente nuevo con el siguiente número del año: 2026/0001, 2026/0002...
     *
     * Si dos personas abren uno a la vez, la base de datos rechaza el número repetido
     * y se prueba con el siguiente tras una espera mínima.
     */
    public function abrir(?int $anio = null): void
    {
        retry(10, fn () => DB::transaction(function () use ($anio) {
            $this->numero = self::siguienteNumero($anio ?? now()->year);
            $this->save();
        }), fn () => random_int(10, 60), fn ($error) => $error instanceof UniqueConstraintViolationException);
    }

    /**
     * Guarda los cambios y, si cambia la fase, lo apunta en el historial con quién y cuándo. O las dos cosas o ninguna.
     */
    public function actualizarPor(User $usuario, array $datos): void
    {
        DB::transaction(function () use ($usuario, $datos) {
            $desde = $this->estado;
            $this->update($datos);

            if ($this->estado === $desde) {
                return;
            }

            $this->apuntarNota($usuario, "Cambio de fase: de «{$desde->etiqueta()}» a «{$this->estado->etiqueta()}».");
        });
    }

    /**
     * Una nota que pone la aplicación. Solo la ve el despacho.
     */
    public function apuntarNota(User $usuario, string $texto): void
    {
        $nota = new Anotacion(['tipo' => TipoAnotacion::Nota, 'texto' => $texto, 'para_cliente' => false, 'fecha' => now()]);
        $nota->expediente()->associate($this);
        $nota->autor()->associate($usuario);
        $nota->save();
    }

    /**
     * Está «Con fecha de juicio», pero nadie ha apuntado cuándo es.
     */
    public function faltaElJuicio(): bool
    {
        return $this->estado === EstadoExpediente::Senalado && $this->pendientes()->where('tipo', TipoPendiente::Vista)->doesntExist();
    }

    private static function siguienteNumero(int $anio): string
    {
        $ultimo = self::where('numero', 'like', "{$anio}/%")->max('numero');
        $orden = $ultimo === null ? 1 : (int) substr($ultimo, 5) + 1;

        return sprintf('%d/%04d', $anio, $orden);
    }

    protected function textoBuscable(): string
    {
        return Texto::normalizar(implode(' ', [
            $this->numero, $this->titulo, $this->contrario, $this->autos, $this->organo, $this->jurisdiccion->etiqueta(),
        ]));
    }

    protected function relacionesBuscables(): array
    {
        return ['cliente'];
    }
}
