<?php

if (! function_exists('rupiah')) {
    /** Format Rupiah tanpa desimal: 1250000 → "Rp 1.250.000". */
    function rupiah(float|int|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}
