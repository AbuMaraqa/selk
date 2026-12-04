import type { Image } from '@/types';

/** Product page payload (App\Http\Resources\Storefront\ProductDetailResource). */
export interface ProductVariantDetail {
    id: number;
    term_ids: number[];
    sku: string | null;
    price: string;
    regular_price: string | null;
    on_sale: boolean;
    trade_price?: boolean;
    discount_percent: number | null;
    saving: string | null;
    sale_ends_at: string | null;
    purchasable: boolean;
    max_quantity: number | null;
    stock_status: 'in_stock' | 'out_of_stock' | 'on_backorder';
    is_default: boolean;
    image: Image | null;
}

export interface ProductAttributeDetail {
    id: number;
    name: string;
    display_type: 'button' | 'select' | 'color';
    used_for_variations: boolean;
    terms: { id: number; name: string; color: string | null }[];
}

export interface ProductDetail {
    id: number;
    name: string;
    /** Language of the name/descriptions actually shown ("ar" on /he when Hebrew is missing). */
    content_locale?: string;
    short_description: string | null;
    description: string | null;
    is_variable: boolean;
    brand: { name: string } | null;
    category: { name: string; url: string; content_locale?: string } | null;
    images: Image[];
    attributes: ProductAttributeDetail[];
    variants: ProductVariantDetail[];
}
