<?php

if (! function_exists('clp')) {
    /** Formatea un monto en pesos chilenos: 12990 → $12.990 */
    function clp(int|float|null $monto): string
    {
        return '$'.number_format((float) $monto, 0, ',', '.');
    }
}
