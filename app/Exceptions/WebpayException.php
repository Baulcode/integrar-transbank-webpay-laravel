<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error del flujo de pago con un mensaje que se puede mostrar al usuario
 * (nunca contiene credenciales ni respuestas internas de Transbank).
 */
class WebpayException extends RuntimeException {}
