<?php

namespace App\Enums;

/**
 * Estados de una orden y de cada intento de pago (transacción) en Webpay Plus.
 */
enum PaymentStatus: string
{
    case Pendiente = 'pendiente';   // creada, esperando el pago o la vuelta desde Webpay
    case Pagado = 'pagado';         // commit con response_code 0 y status AUTHORIZED
    case Rechazado = 'rechazado';   // commit correcto pero el pago no se autorizó
    case Anulado = 'anulado';       // el usuario abortó, se agotó el tiempo o se reemplazó el intento
    case Error = 'error';           // error de procesamiento (conexión, respuesta inválida…)

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Pagado => 'Pagado',
            self::Rechazado => 'Rechazado',
            self::Anulado => 'Anulado',
            self::Error => 'Error de procesamiento',
        };
    }

    /** Clase de Bootstrap para la etiqueta del estado. */
    public function badge(): string
    {
        return match ($this) {
            self::Pendiente => 'text-bg-warning',
            self::Pagado => 'text-bg-success',
            self::Rechazado => 'text-bg-danger',
            self::Anulado => 'text-bg-secondary',
            self::Error => 'text-bg-dark',
        };
    }

    /** Una orden en estos estados puede (volver a) pagarse. */
    public function isPayable(): bool
    {
        return $this !== self::Pagado;
    }
}
