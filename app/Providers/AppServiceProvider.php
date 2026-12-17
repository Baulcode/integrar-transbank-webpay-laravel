<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use RuntimeException;
use Transbank\Webpay\Options;
use Transbank\Webpay\WebpayPlus\Transaction;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Paso 1: el cliente del SDK oficial se construye con las credenciales del .env.
        // En las pruebas se sustituye por un mock: no se llama nunca a Transbank.
        $this->app->bind(Transaction::class, function () {
            $config = config('transbank');

            if (empty($config['commerce_code']) || empty($config['api_key'])) {
                throw new RuntimeException('Faltan TRANSBANK_COMMERCE_CODE o TRANSBANK_API_KEY en el archivo .env.');
            }

            $ambiente = $config['environment'] === 'production'
                ? Options::ENVIRONMENT_PRODUCTION
                : Options::ENVIRONMENT_INTEGRATION;

            return new Transaction(new Options(
                $config['api_key'],
                $config['commerce_code'],
                $ambiente,
                $config['timeout'],
            ));
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::define('admin', fn (User $user) => $user->is_admin);

        // Solo el dueño de la orden (o un administrador) puede verla o pagarla.
        Gate::define('view-order', fn (User $user, Order $order) => $user->is_admin || $order->user_id === $user->id);
        Gate::define('pay-order', fn (User $user, Order $order) => $order->user_id === $user->id);
    }
}
