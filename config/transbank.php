<?php

/*
|--------------------------------------------------------------------------
| Transbank Webpay Plus
|--------------------------------------------------------------------------
|
| Las credenciales se leen SIEMPRE del archivo .env: nunca se escriben en el
| código. En .env.example están las credenciales públicas del ambiente de
| integración que publica Transbank para hacer pruebas sin cargos reales.
|
| Para pasar a producción cambia TRANSBANK_ENVIRONMENT=production y usa el
| código de comercio y la API Key secreta que Transbank te entrega cuando
| tu comercio supera el proceso de validación.
|
*/

return [

    // integration | production
    'environment' => env('TRANSBANK_ENVIRONMENT', 'integration'),

    'commerce_code' => env('TRANSBANK_COMMERCE_CODE'),

    'api_key' => env('TRANSBANK_API_KEY'),

    // Segundos máximos de espera por cada llamada a la API (el SDK usa 600 por defecto).
    'timeout' => (int) env('TRANSBANK_TIMEOUT', 30),

    // Segundos en los que un segundo clic en «Pagar» reutiliza la transacción recién creada.
    'reuse_window' => (int) env('TRANSBANK_REUSE_WINDOW', 60),

];
