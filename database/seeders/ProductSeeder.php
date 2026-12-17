<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /** Productos de demostración con precios en pesos chilenos (CLP). */
    public function run(): void
    {
        $productos = [
            ['Curso Laravel desde cero', 'bi-mortarboard', 'Curso en video con 40 lecciones y proyecto final.', 24990],
            ['Plantilla de tienda Blade', 'bi-shop-window', 'Plantilla Bootstrap 5 lista para integrar con Laravel.', 12990],
            ['Licencia anual de soporte', 'bi-life-preserver', 'Un año de soporte técnico por email para tu proyecto.', 59990],
            ['E-book APIs REST con PHP', 'bi-journal-code', 'Guía práctica en PDF para diseñar y consumir APIs REST.', 7990],
            ['Hosting de pruebas 3 meses', 'bi-hdd-network', 'Servidor compartido con PHP 8.3 y SSL para tus demos.', 18500],
            ['Revisión de código (1 hora)', 'bi-search', 'Sesión online para revisar seguridad y buenas prácticas.', 35000],
        ];

        foreach ($productos as [$nombre, $icono, $resumen, $precio]) {
            Product::updateOrCreate(['slug' => Str::slug($nombre)], [
                'name' => $nombre,
                'icon' => $icono,
                'summary' => $resumen,
                'description' => $resumen.' Producto de demostración para probar el flujo de pago con Transbank Webpay Plus en el ambiente de integración: no se realiza ningún cargo real.',
                'price' => $precio,
                'active' => true,
            ]);
        }
    }
}
