<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // Datos que enviamos a Transbank al crear la transacción
            $table->string('buy_order', 26)->unique();      // máx. 26 caracteres (Webpay Plus)
            $table->string('session_id', 61);               // máx. 61 caracteres
            $table->unsignedInteger('amount');              // copia del total de la orden
            $table->string('token', 64)->nullable()->unique(); // token_ws que devuelve create()
            $table->string('payment_url')->nullable();      // URL del formulario de Webpay que devuelve create()

            // Estado interno: pendiente, pagado, rechazado, anulado, error
            $table->string('status', 20)->default('pendiente')->index();
            $table->timestamp('commit_started_at')->nullable(); // bloqueo contra confirmaciones dobles

            // Respuesta de commit()/status() de Transbank
            $table->string('tbk_status', 30)->nullable();   // AUTHORIZED, FAILED, NULLIFIED…
            $table->smallInteger('response_code')->nullable();
            $table->string('authorization_code', 20)->nullable();
            $table->string('payment_type_code', 5)->nullable(); // VD, VN, VC, SI, S2, NC, VP
            $table->unsignedTinyInteger('installments_number')->nullable();
            $table->string('card_last_digits', 4)->nullable();
            $table->string('vci', 10)->nullable();
            $table->string('accounting_date', 4)->nullable();  // MMDD
            $table->timestamp('transaction_date')->nullable();
            $table->string('error_message')->nullable();

            $table->boolean('is_demo')->default(false);     // datos de ejemplo del seeder, no son pagos
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
