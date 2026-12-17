<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un intento de pago de una orden en Webpay Plus (una orden puede tener varios
 * si el primero se rechaza o se anula).
 */
class PaymentTransaction extends Model
{
    /** Tipos de pago (payment_type_code) que devuelve Webpay Plus. */
    public const PAYMENT_TYPES = [
        'VD' => 'Venta Débito',
        'VN' => 'Venta Normal (crédito)',
        'VC' => 'Venta en cuotas',
        'SI' => '3 cuotas sin interés',
        'S2' => '2 cuotas sin interés',
        'NC' => 'N cuotas sin interés',
        'VP' => 'Venta Prepago',
    ];

    protected $fillable = [
        'order_id', 'buy_order', 'session_id', 'amount', 'token', 'payment_url', 'status', 'commit_started_at',
        'tbk_status', 'response_code', 'authorization_code', 'payment_type_code', 'installments_number',
        'card_last_digits', 'vci', 'accounting_date', 'transaction_date', 'error_message', 'is_demo', 'confirmed_at',
    ];

    // El token es la referencia de Transbank: no se expone al serializar el modelo.
    protected $hidden = ['token', 'session_id'];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'response_code' => 'integer',
            'installments_number' => 'integer',
            'is_demo' => 'boolean',
            'commit_started_at' => 'datetime',
            'transaction_date' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Token abreviado para mostrar en pantalla o en los logs: 01ab23cd…9f8e */
    public function maskedToken(): string
    {
        return $this->token ? substr($this->token, 0, 8).'…'.substr($this->token, -4) : '—';
    }

    public function paymentTypeLabel(): string
    {
        return self::PAYMENT_TYPES[$this->payment_type_code] ?? ($this->payment_type_code ?: '—');
    }
}
