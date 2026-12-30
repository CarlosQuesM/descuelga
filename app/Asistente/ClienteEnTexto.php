<?php

namespace App\Asistente;

use App\Models\Cliente;
use App\Support\Texto;
use Illuminate\Support\Collection;

/**
 * Busca de qué cliente habla una pregunta y tapa los nombres antes de que salga hacia la IA.
 */
class ClienteEnTexto
{
    /** No dicen nada por sí solas: "los expedientes de Marta" es lo mismo que "Marta". */
    private const RELLENO = [
        'a', 'al', 'algo', 'asunto', 'asuntos', 'busca', 'buscar', 'buscame', 'buenas', 'buenos', 'caso', 'casos', 'cliente', 'clienta', 'con', 'cual', 'cuales',
        'da', 'dame', 'datos', 'de', 'del', 'dias', 'dime', 'el', 'en', 'ensename', 'es', 'expediente', 'expedientes', 'favor', 'gracias', 'ha', 'hay', 'hola', 'info', 'informacion',
        'la', 'las', 'lo', 'los', 'me', 'mira', 'mi', 'mis', 'nombre', 'o', 'para', 'por', 'que', 'quiero', 'se', 'senor', 'senora', 'sobre', 'son', 'su', 'sus',
        'tiene', 'un', 'una', 'ver', 'y',
    ];

    /** Están en el nombre de alguna empresa, pero solas no la señalan: "faltan tres días" no habla del Bar Tres Olmos. */
    private const CORRIENTES = [
        'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez', 'primera', 'primero', 'segunda', 'segundo',
        'abogado', 'administracion', 'bar', 'campo', 'casa', 'casas', 'centro', 'empresa', 'factura', 'familia', 'grupo', 'hermanos', 'hijos', 'juicio', 'local',
        'luz', 'mar', 'nuevo', 'nueva', 'obra', 'obras', 'plaza', 'reformas', 'rey', 'servicios', 'sociedad', 'sol', 'taller', 'talleres', 'terraza', 'tienda',
    ];

    /**
     * @param  Collection<int, Cliente>  $clientes  Ninguno, uno, o varios si el nombre no lo aclara
     * @param  bool  $soloNombre  No pregunta nada más
     * @param  list<string>  $resto  Las palabras que quedan sin el nombre y sin relleno
     * @param  string  $tapado  La pregunta sin nombres, lista para la IA
     * @param  array<string, string>  $ocultos  Cada marca con lo que esconde
     */
    private function __construct(
        public Collection $clientes,
        public bool $soloNombre,
        public array $resto,
        public string $tapado,
        private array $ocultos,
    ) {}

    public static function de(string $mensaje): self
    {
        $mensaje = Texto::juntarTelefonos(Texto::sinPrefijo($mensaje));
        $palabras = array_values(array_unique(self::palabras($mensaje)));
        $utiles = array_values(array_diff($palabras, self::RELLENO));
        $aciertos = [];

        foreach (self::candidatos($utiles) as $cliente) {
            $comunes = array_intersect($utiles, self::senas($cliente));

            if (self::loSenalan($comunes, $utiles)) {
                $aciertos[] = ['cliente' => $cliente, 'palabras' => $comunes];
            }
        }

        $mejor = max([0, ...array_map(fn (array $acierto) => count($acierto['palabras']), $aciertos)]);
        $clientes = array_filter($aciertos, fn (array $acierto) => count($acierto['palabras']) === $mejor);
        $delNombre = array_merge([], ...array_column($clientes, 'palabras'));

        $resto = array_values(array_diff($utiles, $delNombre));

        [$tapado, $ocultos] = self::tapar($mensaje, array_merge([], ...array_column($aciertos, 'palabras')));

        return new self(
            clientes: collect(array_column($clientes, 'cliente')),
            soloNombre: $resto === [],
            resto: $resto,
            tapado: $tapado,
            ocultos: $ocultos,
        );
    }

    /**
     * Devuelve su sitio a lo tapado: si se busca a [NOMBRE_1], hay que buscar a Soto.
     */
    public function restaurar(string $texto): string
    {
        return strtr($texto, $this->ocultos);
    }

    /** @return list<string> */
    public static function palabras(string $texto): array
    {
        return array_values(array_filter(explode(' ', Texto::normalizar($texto)), 'strlen'));
    }

    /** @return list<string> */
    public static function sinRelleno(string $texto): array
    {
        return array_values(array_diff(self::palabras($texto), self::RELLENO));
    }

    /**
     * @param  list<string>  $palabras
     * @return Collection<int, Cliente>
     */
    private static function candidatos(array $palabras): Collection
    {
        $palabras = array_filter($palabras, fn (string $palabra) => strlen($palabra) >= 3);

        if ($palabras === []) {
            return collect();
        }

        return Cliente::where(function ($consulta) use ($palabras) {
            foreach ($palabras as $palabra) {
                // Palabras enteras: "ana" no tiene que encontrar a Juana.
                $consulta->orWhereRaw("(' ' || busqueda || ' ') like ?", ["% {$palabra} %"]);
            }
        })->orderBy('busqueda')->limit(100)->get();
    }

    /**
     * Su nombre, su NIF y su teléfono. El correo no, porque lleva palabras que son de cualquiera.
     *
     * @return list<string>
     */
    private static function senas(Cliente $cliente): array
    {
        return array_filter([
            ...self::palabras($cliente->nombre), ...self::palabras((string) $cliente->telefono),
            Texto::compactar($cliente->nif), Texto::compactar(Texto::sinPrefijo((string) $cliente->telefono)),
        ], 'strlen');
    }

    private static function loSenalan(array $comunes, array $utiles): bool
    {
        $claras = array_filter($comunes, fn (string $palabra) => strlen($palabra) >= 3
            && ! in_array($palabra, self::CORRIENTES, true)
            && ! preg_match('/^\d{1,5}$/', $palabra));

        return $claras !== [] || count($comunes) >= 2 || ($comunes !== [] && array_diff($utiles, $comunes) === []);
    }

    /**
     * Tapa a los clientes, los demás nombres propios, los números largos y los correos.
     *
     * @param  list<string>  $delCliente
     * @return array{string, array<string, string>}
     */
    private static function tapar(string $mensaje, array $delCliente): array
    {
        $texto = preg_replace_callback('/[\p{L}\p{N}]+/u', fn (array $hallada) => in_array(Texto::normalizar($hallada[0]), $delCliente, true) ? '[CLIENTE_1]' : $hallada[0], $mensaje);
        $texto = preg_replace('/\[CLIENTE_1\](?:[\s,.]*\[CLIENTE_1\])+/', '[CLIENTE_1]', $texto);

        $ocultos = [];
        $marcar = function (string $marca, string $patron) use (&$texto, &$ocultos) {
            $texto = preg_replace_callback($patron, function (array $hallado) use ($marca, &$ocultos) {
                $clave = '['.$marca.'_'.(count($ocultos) + 1).']';
                $ocultos[$clave] = $hallado[0];

                return $clave;
            }, $texto);
        };

        $marcar('DATO', '/[^\s@]+@[^\s@]+|\d[\d .-]{5,}\d(?:[ -]?[A-Za-z])?/u');

        // Mayúscula en medio de la frase, o dos seguidas al principio: un nombre propio.
        $nombre = "\p{Lu}[\p{L}'’-]+";
        $marcar('NOMBRE', "/(?<![\p{L}\[_])(?:{$nombre}(?:\s+(?:de\s+|del\s+|la\s+)*{$nombre})+|(?<=[\p{L}\p{N},\]] ){$nombre})(?![\p{L}_])/u");

        return [$texto, $ocultos];
    }
}
