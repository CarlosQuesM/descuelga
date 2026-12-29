<?php

namespace App\Asistente;

use App\Support\Texto;

/**
 * Una respuesta del asistente, lista para enseñarla.
 */
readonly class Contestacion
{
    public string $texto;

    /**
     * @param  list<array{titulo: string, detalle: ?string, url: ?string, etiqueta?: ?string, privado?: bool}>  $datos
     * @param  ?array{texto: string, url: string}  $ojo  Hay una notificación sin revisar: esto puede haber cambiado
     * @param  list<array{texto: string, cliente?: int}>  $opciones  Botones para seguir
     * @param  ?int  $cliente  El cliente del que se está hablando
     * @param  ?int  $expediente  El expediente del que se está hablando, si se ha nombrado uno
     * @param  bool  $presentar  Enseña los botones de descolgar y ver su ficha
     * @param  ?string  $espera  La pregunta que se contestará cuando se sepa el cliente
     * @param  ?array{tipo: string, clave: string, boton: ?string}  $propuesta  Un cambio preparado, a la espera de que alguien lo confirme
     * @param  ?array{estado: ?string, palabras: list<string>}  $duda  Qué expedientes se han pedido, por si después se aclara de quién: "¿y en total?"
     */
    public function __construct(
        string $texto,
        public array $datos = [],
        public ?array $ojo = null,
        public array $opciones = [],
        public ?int $cliente = null,
        public bool $presentar = false,
        public ?string $espera = null,
        public ?int $expediente = null,
        public ?array $propuesta = null,
        public ?array $duda = null,
    ) {
        $this->texto = Texto::sinPuntoDoble($texto);
    }
}
