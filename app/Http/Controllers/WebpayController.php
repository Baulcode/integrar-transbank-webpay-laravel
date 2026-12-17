<?php

namespace App\Http\Controllers;

use App\Exceptions\WebpayException;
use App\Models\Order;
use App\Services\WebpayPlusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class WebpayController extends Controller
{
    public function __construct(private readonly WebpayPlusService $webpay) {}

    /**
     * Crea la transacción en Transbank y redirige al formulario de Webpay
     * enviando token_ws por POST a la URL que devolvió create().
     */
    public function pay(Order $order): Response|RedirectResponse
    {
        Gate::authorize('pay-order', $order);

        try {
            $tx = $this->webpay->start($order, route('webpay.return'));
        } catch (WebpayException $e) {
            return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
        }

        return response()->view('webpay.redirect', ['order' => $order, 'tx' => $tx]);
    }

    /**
     * URL de retorno (return_url). Webpay vuelve aquí por GET o POST; la ruta no usa
     * sesión ni CSRF: la transacción se identifica por su token, no por el usuario.
     */
    public function return(Request $request): RedirectResponse|Response
    {
        try {
            $tx = $this->webpay->handleReturn($request);
        } catch (WebpayException $e) {
            return response()->view('webpay.invalid', ['message' => $e->getMessage()], 400);
        }

        // Sin flash (no hay sesión en esta ruta): el resultado se muestra con ?pago={id}.
        return redirect()->route('orders.show', ['order' => $tx->order_id, 'pago' => $tx->id]);
    }
}
