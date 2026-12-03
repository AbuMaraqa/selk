<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class StoreSettings extends Settings
{
    // Currencies (and the base currency) live in App\Models\Currency (admin → Currencies).

    public int $products_per_page;

    public bool $show_out_of_stock;

    /** Minimum order subtotal in minor units (0 = none). */
    public int $min_order_total;

    // Shipping costs live in App\Models\ShippingMethod (admin → Shipping methods).

    public bool $guest_checkout;

    /** Web order numbers start with this, e.g. "SLK" → SLK-261203-AB12C (POS orders use "POS"). */
    public string $order_prefix;

    public static function group(): string
    {
        return 'store';
    }
}
