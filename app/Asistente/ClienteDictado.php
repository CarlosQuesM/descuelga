<?php

namespace App\Asistente;

use App\Enums\TipoCliente;
use App\Support\Texto;
use Illuminate\Support\Str;

/**
 * Saca los datos de un cliente de una frase: "crea un cliente, Ana Ruiz, DNI 00000099F, correo ana@ejemplo.test".
 *
 * Con reglas fijas y no con IA: son justo los datos personales que no tienen que salir de la aplicación.
 */
class ClienteDictado
{
    private const ORDEN = '/^[\s¡¿]*(?:(?:hola|por favor|puedes|podr[ií]as|quiero|necesito)[\s,]+)*(?:cr[eé]a(?:r|me)?|a[ñn]ad(?:e|ir)|agregar?|registrar?|(?<alta>dar? de alta)|nuev[oa])\b\s*(?:a\s+)?(?:(?:un|una|el|la|al)\s+)?(?:nuev[oa]\s+)?(?<que>(?:clientes?|clientas?|usuari[oa]|persona|empresa)\b)?(?:\s+nuev[oa]\b)?[\s,:]*/iu';

    private const PALABRAS_DE_NIF = '(?:dni|nif|nie|cif)';

    private const PALABRAS_DE_CORREO = '(?:correo electr[oó]nico|correo|e-?mail)';

    private const PALABRAS_DE_TELEFONO = '(?:tel[eé]fono|tel|tfno|m[oó]vil)';

    /**
     * @return ?array{tipo: string, nombre: ?string, nif: ?string, telefono: ?string, correo: ?string, direccion: ?string} null si no se pide crear un cliente
     */
    public static function de(string $mensaje): ?array
    {
        // "Crea a Ana Ruiz como cliente" es lo mismo que "Crea un cliente, Ana Ruiz".
        $mensaje = preg_replace('/^(.*?\bcr[eé]a\w*|.*?\ba[ñn]ad\w*)\s+a\s+(.+?)\s+como\s+client[ea]\b/iu', '$1 cliente $2', $mensaje) ?? '';

        if (! preg_match(self::ORDEN, $mensaje, $orden) || (blank($orden['que'] ?? '') && blank($orden['alta'] ?? ''))) {
            return null;
        }

        $resto = rtrim(mb_substr($mensaje, mb_strlen($orden[0])), ' ?!');

        $correo = self::sacar($resto, self::PALABRAS_DE_CORREO, '[^\s,;]+@[^\s,;]+');
        // Con la palabra delante se acepta cualquier cosa, para enseñarla y que se corrija. Sin ella, solo si tiene forma de NIF.
        $nif = self::sacar($resto, self::PALABRAS_DE_NIF, '[a-z]?[\s-]?\d[\d.-]*\d(?:[\s-]?(?!y\s)[a-z\d])?(?!\w)', obligatoria: true)
            ?? self::sacar($resto, self::PALABRAS_DE_NIF, '(?<!\w)(?:\d{1,2}\.?\d{3}\.?\d{3}[\s-]?(?!y\s)[a-z]|[a-hj-np-suvwxyz][\s-]?\d{7}[\s-]?[a-z\d])(?!\w)');
        $telefono = self::sacar($resto, self::PALABRAS_DE_TELEFONO, '(?<!\w)(?:(?:\+|00)34[\s.-]?)?[6-9]\d{2}(?:[\s.-]?\d{3}[\s.-]?\d{3}|(?:[\s.-]?\d{2}){3})(?!\w)');

        $direccion = null;

        if (preg_match('/[\s,;]*(?:y\s+|con\s+|que\s+|su\s+)*(?:direcci[oó]n|domicilio|vive)\s*(?:es|en|:)?\s*(.+)$/iu', $resto, $hallada)) {
            $direccion = trim($hallada[1], " ,;.\n");
            $resto = mb_substr($resto, 0, mb_strlen($resto) - mb_strlen($hallada[0]));
        }

        $nombre = self::nombre($resto);

        return [
            'tipo' => self::tipo($nombre, $nif, $orden['que'] ?? '')->value,
            'nombre' => $nombre,
            'nif' => $nif === null ? null : Str::upper(Texto::compactar($nif)),
            'telefono' => $telefono,
            'correo' => $correo === null ? null : Str::lower(rtrim($correo, '.')),
            'direccion' => $direccion ?: null,
        ];
    }

    /**
     * Devuelve el dato y lo quita de la frase, con la palabra que lo anuncia: "y con correo ana@ejemplo.test".
     */
    private static function sacar(string &$frase, string $palabras, string $forma, bool $obligatoria = false): ?string
    {
        $anuncio = "(?:(?:y|con|su|de|el)\s+)*\b{$palabras}\b\.?\s*(?:es|:|n[uú]mero)?\s*";
        $patron = "/[\s,;]*(?:{$anuncio})".($obligatoria ? '' : '?')."(?<dato>{$forma})/iu";

        if (! preg_match($patron, $frase, $hallado)) {
            return null;
        }

        $frase = preg_replace($patron, ' ', $frase, 1);

        return trim($hallado['dato']);
    }

    /**
     * Lo que queda, sin las palabras que lo rodean.
     */
    private static function nombre(string $resto): ?string
    {
        $sobra = '(?:'.self::PALABRAS_DE_NIF.'|'.self::PALABRAS_DE_CORREO.'|'.self::PALABRAS_DE_TELEFONO.')';
        $nombre = preg_replace("/[\s,;]*(?:(?:y|con|su|de|el)\s+)*\b{$sobra}\b/iu", ' ', $resto);
        $nombre = preg_replace('/^[\s,;:.]*(?:(?:con|de|que|se|su|y|el|la|es|a|nombre|llamad[oa]|llam[ae])\b[\s,;:]*)+/iu', '', $nombre);
        $nombre = trim(preg_replace(['/\s+/u', '/(?:[\s,;:]|\b(?:y|con)\b)+$/iu'], [' ', ''], $nombre), ' ,;:');

        if (! preg_match('/\p{L}{2}/u', $nombre)) {
            return null;
        }

        if (preg_match('/^(.+?)[\s,]+s\.?\s?([la])\.?$/iu', $nombre, $empresa)) {
            return self::conMayusculas($empresa[1]).', S. '.Str::upper($empresa[2]).'.';
        }

        return self::conMayusculas(rtrim($nombre, '. '));
    }

    /**
     * "ana ruiz de la torre" se guarda como "Ana Ruiz de la Torre". Si ya lleva mayúsculas, no se toca.
     */
    private static function conMayusculas(string $nombre): string
    {
        return $nombre !== Str::lower($nombre) ? $nombre
            : preg_replace_callback('/(?<= )(?:De|Del|La|Las|Los|Y)(?= )/u', fn (array $palabra) => Str::lower($palabra[0]), Str::title($nombre));
    }

    private static function tipo(?string $nombre, ?string $nif, string $que): TipoCliente
    {
        return Str::lower($que) === 'empresa' || str_ends_with((string) $nombre, ', S. L.') || str_ends_with((string) $nombre, ', S. A.')
            || preg_match('/^[a-hjnp-suvw]/i', (string) $nif) ? TipoCliente::Empresa : TipoCliente::Persona;
    }
}
