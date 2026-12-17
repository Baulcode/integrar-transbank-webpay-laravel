# Integrar Transbank WebPay en Laravel: guía completa

Proyecto de ejemplo en Laravel que integra **Transbank Webpay Plus** con el
[SDK oficial de Transbank para PHP](https://github.com/TransbankDevelopers/transbank-sdk-php)
(`transbank/transbank-sdk` 5.1). Incluye una pequeña tienda con productos en pesos chilenos (CLP),
creación de órdenes, el flujo de pago completo (crear la transacción, redirigir a Webpay, recibir el
retorno y confirmarla con `commit()`), un panel de administración de órdenes y transacciones, y
pruebas automatizadas que simulan las respuestas de Transbank.

Viene configurado para el **ambiente de integración** de Transbank: los pagos son de prueba y no
se realiza ningún cargo real.

![Transbank Webpay + Laravel](docs/img/portada-transbank-webpay-laravel.png)

## Características

- Login sencillo con tres usuarios de prueba: un administrador y dos clientes.
- Catálogo de productos de demostración con detalle y precio en CLP.
- La orden se crea **antes** de ir a Webpay y su total se calcula en el servidor (el monto enviado por el navegador se ignora).
- Flujo completo de Webpay Plus: `create()`, redirección con `token_ws`, retorno, `commit()` y validación del resultado.
- Orden de compra (`buy_order`) única por intento de pago y `session_id` aleatorio.
- Estados de la orden y de cada transacción: Pendiente, Pagado, Rechazado, Anulado y Error de procesamiento.
- Gestiona todos los retornos de Webpay: pago normal, pago abortado por el usuario (`TBK_TOKEN`), tiempo agotado (`TBK_ORDEN_COMPRA` + `TBK_ID_SESION`) y error en el formulario.
- Protección frente a duplicados: bloqueo por orden al iniciar el pago, reutilización del intento ante un doble clic y confirmación atómica (un token se confirma una sola vez).
- Valida el formato del token y que la respuesta de Transbank coincida con la orden (buy_order, session_id y monto).
- Errores de conexión y tiempos de espera: si `commit()` no responde se consulta `status()` antes de marcar la orden con error.
- Panel de administración: resumen por estado, órdenes y transacciones con filtros, detalle de cada operación y botón para consultar el estado en Transbank.
- Registro de auditoría en `storage/logs/transbank-*.log` sin credenciales ni tokens completos.
- Credenciales solo en `.env`; cambio a producción con una variable.
- 45 pruebas Feature con PHPUnit y mocks del SDK: no necesitan credenciales ni conexión.
- Interfaz en español con Blade y Bootstrap 5 por CDN (no hay que compilar nada).

## Requisitos

- PHP 8.3 o superior (lo exige Laravel 13; el SDK de Transbank pide PHP 8.2+) con las extensiones `curl`, `json`, `mbstring` y `pdo_sqlite`
- Composer
- Extensión SQLite (o MySQL/MariaDB si prefieres, ver «Usar MySQL o MariaDB» en Uso)

## Instalación

1. Clona el repositorio:
   ```bash
   git clone https://github.com/Baulcode/integrar-transbank-webpay-laravel.git
   ```
2. Entra en la carpeta:
   ```bash
   cd integrar-transbank-webpay-laravel
   ```
3. Instala las dependencias (incluye el SDK oficial `transbank/transbank-sdk`):
   ```bash
   composer install
   ```
4. Crea el archivo de entorno. Ya trae las credenciales públicas del ambiente de integración de Webpay Plus:
   ```bash
   cp .env.example .env
   ```
5. Genera la clave de la aplicación:
   ```bash
   php artisan key:generate
   ```
6. Crea la base de datos SQLite (si no existe):
   ```bash
   touch database/database.sqlite
   ```
7. Ejecuta las migraciones y carga los datos de prueba:
   ```bash
   php artisan migrate --seed
   ```
8. Arranca el servidor:
   ```bash
   php artisan serve
   ```
9. Abre http://127.0.0.1:8000 en el navegador.

Usuarios de prueba (contraseña `password` en los tres):

| Usuario | Rol |
|---|---|
| `admin@ejemplo.cl` | Administrador (panel de órdenes y transacciones) |
| `camila@ejemplo.cl` | Cliente |
| `diego@ejemplo.cl` | Cliente |

Para ejecutar las pruebas: `php artisan test`

## Uso

### Pantallas

- **Productos** (`/`): catálogo con precios en CLP. Cada producto tiene su página de detalle.
- **Detalle de producto** (`/productos/{slug}`): elige la cantidad y pulsa **Crear orden de compra**.
- **Orden** (`/ordenes/{id}`): resumen de la orden, botón **Pagar con Webpay** e historial de intentos de pago.
  Al volver de Webpay muestra el resultado: código de autorización, tipo de pago, últimos 4 dígitos de la tarjeta, monto y fecha.
- **Mis órdenes** (`/ordenes`): órdenes del cliente con su estado.
- **Panel** (`/admin`, solo administrador): totales por estado, últimas transacciones, órdenes (`/admin/ordenes`) y
  transacciones (`/admin/transacciones`) con filtros por estado y fechas, y el detalle de cada operación.

![Arquitectura del proceso de pago entre Laravel y Transbank Webpay Plus](docs/img/arquitectura-pago-transbank-webpay-laravel.png)

### Cómo funciona la integración

| Paso | Dónde está en el código |
|---|---|
| Credenciales y cliente del SDK (`Options` + `Transaction`) | `config/transbank.php`, `app/Providers/AppServiceProvider.php` |
| Crear la orden con el precio de la BD | `app/Http/Controllers/OrderController.php` |
| `create()`, buy_order único, token y URL | `app/Services/WebpayPlusService.php` → `start()` |
| Redirección a Webpay (POST con `token_ws`) | `resources/views/webpay/redirect.blade.php` |
| Retorno (`token_ws`, `TBK_TOKEN`, tiempo agotado) | `WebpayPlusService::handleReturn()` |
| `commit()`, validación y estados | `WebpayPlusService::commit()` y `applyResponse()` |
| Consultar estado (`status()`) | `WebpayPlusService::refreshStatus()` y el panel |

La ruta de retorno `/webpay/retorno` acepta GET y POST, no usa sesión ni token CSRF (Webpay vuelve
desde otro dominio) y localiza la transacción por su token. Después redirige a la orden, donde el
cliente ya autenticado ve el resultado.

### Configuración de Transbank (.env)

```dotenv
TRANSBANK_ENVIRONMENT=integration      # integration o production
TRANSBANK_COMMERCE_CODE=597055555532   # código de comercio de integración de Webpay Plus
TRANSBANK_API_KEY=579B532A7440BB0C9079DED94D31EA1615BACEB56610332264630D42D0A36B1C
TRANSBANK_TIMEOUT=30                   # segundos por llamada a la API
```

El código de comercio y la API Key de integración son públicos: Transbank los publica en su
documentación y vienen como constantes en el SDK (`WebpayPlus::INTEGRATION_COMMERCE_CODE` y
`Options::INTEGRATION_API_KEY`). Si cambias el `.env` con la aplicación en caché, ejecuta
`php artisan config:clear`.

Para usar el SDK en tu propio proyecto Laravel: `composer require transbank/transbank-sdk`.

### Usar MySQL o MariaDB

Crea la base de datos y cambia estas líneas en `.env`:

```dotenv
DB_CONNECTION=mysql        # o mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=webpay_laravel
DB_USERNAME=root
DB_PASSWORD=
```

Después ejecuta `php artisan migrate --seed`.

### Hacer un pago de prueba

1. Entra como `camila@ejemplo.cl` / `password`.
2. Abre un producto, pulsa **Crear orden de compra** y después **Pagar con Webpay**.
3. La aplicación crea la transacción en Transbank y te envía al formulario de Webpay de integración.
4. Paga con una tarjeta de prueba. La VISA `4051 8856 0044 6623` con CVV `123` y cualquier fecha de
   vencimiento futura es una tarjeta aprobada del ambiente de integración. La lista completa de tarjetas
   de prueba (aprobadas y rechazadas) y los datos de la pantalla de autenticación del banco simulado
   están en la [documentación de Transbank](https://www.transbankdevelopers.cl/documentacion/como_empezar#ambientes).
5. Al volver verás el resultado en la orden. Si en Webpay pulsas **Anular compra y volver**, la orden queda **Anulada**.

### Comprobar una transacción

- Como administrador, entra en **Transacciones**, filtra por estado y abre el **Detalle**: verás el token
  abreviado, el estado de Transbank, el código de respuesta, el código de autorización, el tipo de pago y las fechas.
- El botón **Consultar estado** llama a `status()` del SDK. Si un pago quedó en «Error de procesamiento» porque
  Transbank no respondió al confirmar, se concilia con la respuesta real.
- El registro `storage/logs/transbank-AAAA-MM-DD.log` guarda cada paso (orden, buy_order, monto, estado y código de respuesta).

Las transacciones que crea el seeder están marcadas como **demo**: sirven para ver el panel con datos,
no son pagos reales y no existen en Transbank.

### Cambiar a producción

1. Completa el proceso de validación de tu comercio con Transbank para obtener tu **código de comercio** y tu **API Key secreta** de producción.
2. En el `.env` del servidor:
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://tu-dominio.cl
   TRANSBANK_ENVIRONMENT=production
   TRANSBANK_COMMERCE_CODE=tu_codigo_de_comercio
   TRANSBANK_API_KEY=tu_api_key_secreta
   ```
3. Ejecuta `php artisan config:cache`. El SDK apunta automáticamente a `https://webpay3g.transbank.cl/`.
4. No subas el `.env` al repositorio ni escribas las credenciales en el código.

### Errores frecuentes

| Error | Solución |
|---|---|
| `Faltan TRANSBANK_COMMERCE_CODE o TRANSBANK_API_KEY` | Copia las variables `TRANSBANK_*` de `.env.example` a tu `.env` y ejecuta `php artisan config:clear`. |
| `API Response: "Not Authorized" [401]` al pagar | Credenciales que no corresponden al ambiente: las de integración solo sirven con `TRANSBANK_ENVIRONMENT=integration`. |
| `cURL error 28` / tiempo de espera | Sin conexión con Transbank. Revisa la salida a internet del servidor o sube `TRANSBANK_TIMEOUT`. La orden queda en «Error de procesamiento» y puedes usar **Consultar estado**. |
| `HTTP code 422` al confirmar | El token ya se confirmó o expiró. La aplicación no vuelve a llamar a `commit()` y marca el intento con error. |
| 419 Page Expired o sesión perdida al volver de Webpay | La ruta de retorno debe quedar fuera de la sesión y del CSRF, como en `routes/web.php`. |
| `could not find driver` | Falta la extensión `pdo_sqlite` (o `pdo_mysql` si usas MySQL). |
| `Database file at path ... does not exist` | Ejecuta `touch database/database.sqlite`. |

### Pruebas automatizadas

`php artisan test` ejecuta 45 pruebas Feature (`tests/Feature`) que sustituyen el cliente
`Transaction` del SDK por un mock: acceso y login, productos, creación de órdenes, inicio de la
transacción y redirección, retorno desde Webpay, pagos aprobados y rechazados, tokens inválidos,
retornos duplicados, anulaciones, tiempos de espera, errores de conexión, usuarios sin autorización
y el panel de administración.

## Artículos relacionados

| Artículos relacionados | |
|---|---|
| [Cómo consumir APIs externas en Laravel con HTTP Client](https://www.baulphp.com/blog/consumir-apis-externas-laravel-http-client/) | [Cómo proteger una API REST en Laravel: seguridad, permisos y validaciones](https://www.baulphp.com/blog/proteger-api-rest-laravel/) |
| [PHP carrito de compras con integración de PayPal](https://www.baulphp.com/blog/php-carrito-de-compras-con-integracion-de-paypal/) | [Paypal PHP integración con ejemplo completo](https://www.baulphp.com/blog/paypal-php-integracion-con-ejemplo-completo/) |
| [PHP Shopping Cart con pasarela de pago Paypal](https://www.baulphp.com/download/php-shopping-cart-con-pasarela-de-pago-paypal/) | [Carrito de compras con PHP y MySQL](https://www.baulphp.com/blog/carrito-de-compras-con-php-y-mysql/) |

## Licencia

Proyecto de código abierto bajo licencia [MIT](https://opensource.org/licenses/MIT).
