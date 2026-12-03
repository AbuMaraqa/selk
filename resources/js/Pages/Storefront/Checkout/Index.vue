<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick } from 'vue';
import OrderSummary from '@/Components/Storefront/OrderSummary.vue';
import PageHeader from '@/Components/Storefront/PageHeader.vue';
import StoreField from '@/Components/Storefront/StoreField.vue';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';
import type { CartPayload } from '@/types/cart';

type ShippingOption = { id: number; name: string; description: string | null; requires_address: boolean; cost: string | null; total: string; free_over: string | null };

const props = defineProps<{
    cart: CartPayload;
    shipping_options: ShippingOption[];
    prefill: { customer_name: string; customer_email: string | null; customer_phone: string | null; shipping_city: string | null; shipping_address: string | null } | null;
    currency_note: string | null;
}>();

const { t } = useTrans();
const page = usePage<SharedProps>();
const honeypot = page.props.honeypot as { nameFieldName: string; validFromFieldName: string; encryptedValidFrom: string; enabled: boolean } | undefined;

const form = useForm({
    customer_name: props.prefill?.customer_name ?? '',
    customer_phone: props.prefill?.customer_phone ?? '',
    customer_email: props.prefill?.customer_email ?? '',
    // The customer picks their region (and sees its price); preselected only when there is a single option.
    shipping_method_id: props.shipping_options.length === 1 ? props.shipping_options[0].id : (null as number | null),
    // Signed-in customers: their last delivery address, editable.
    shipping_city: props.prefill?.shipping_city ?? '',
    shipping_address: props.prefill?.shipping_address ?? '',
    customer_note: '',
    currency: page.props.site.currency, // refused server-side if it changed since this page was shown
    ...(honeypot?.enabled ? { [honeypot.nameFieldName]: '', [honeypot.validFromFieldName]: honeypot.encryptedValidFrom } : {}),
});

const selected = computed(() => props.shipping_options.find((o) => o.id === form.shipping_method_id) ?? null);
const needsAddress = computed(() => selected.value?.requires_address ?? true);
// Summary reflects the chosen method (costs are computed server-side per option).
const summary = computed<CartPayload>(() =>
    selected.value ? { ...props.cart, shipping_selected: true, shipping_total: selected.value.cost, total: selected.value.total } : props.cart,
);

const cartError = computed(() => (form.errors as Record<string, string>).cart);

function submit(): void {
    form.post(route('storefront.checkout.store'), {
        preserveScroll: true,
        // On a phone the button is far below the fields: bring the first problem into view and focus it.
        onError: () =>
            nextTick(() => {
                const first = document.querySelector<HTMLElement>('[aria-invalid="true"], [role="alert"]');
                first?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (first?.matches('input, select, textarea')) first.focus({ preventScroll: true });
            }),
    });
}
</script>

<template>
    <div>
        <PageHeader :title="t('cart.checkout_title')" :crumbs="[{ name: t('cart.title'), url: route('storefront.cart') }, { name: t('cart.checkout_title') }]" />

        <form class="container-store mt-7 grid items-start gap-8 lg:grid-cols-12" novalidate @submit.prevent="submit">
            <div class="space-y-6 lg:col-span-7">
                <p v-if="cartError" class="rounded-control border border-danger/20 bg-danger/8 p-4 text-sm text-danger" role="alert">{{ cartError }}</p>

                <fieldset class="rounded-card border border-line bg-surface p-6 sm:p-8">
                    <legend class="sr-only">{{ t('cart.contact_details') }}</legend>
                    <h2 class="text-xl font-bold text-ink">{{ t('cart.contact_details') }}</h2>
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <StoreField id="customer_name" v-model="form.customer_name" :label="t('cart.name')" :error="form.errors.customer_name" autocomplete="name" required class="sm:col-span-2" />
                        <StoreField id="customer_phone" v-model="form.customer_phone" :label="t('cart.phone')" :error="form.errors.customer_phone" type="tel" autocomplete="tel" inputmode="tel" dir="ltr" required />
                        <StoreField id="customer_email" v-model="form.customer_email" :label="t('cart.email_optional')" :error="form.errors.customer_email" type="email" autocomplete="email" dir="ltr" />
                    </div>
                </fieldset>

                <!-- Delivery, right after the contact details: region (with its price) → address → note. -->
                <fieldset class="rounded-card border border-line bg-surface p-6 sm:p-8">
                    <legend class="sr-only">{{ t('cart.delivery_details') }}</legend>
                    <h2 class="text-xl font-bold text-ink">{{ t('cart.delivery_details') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ t('cart.choose_region_hint') }}</p>
                    <div class="mt-5 grid gap-3" role="radiogroup" :aria-label="t('cart.shipping_method')">
                        <label
                            v-for="option in shipping_options"
                            :key="option.id"
                            :class="[
                                'flex cursor-pointer items-start gap-4 rounded-media p-4 transition-colors',
                                form.shipping_method_id === option.id ? 'border-2 border-copper bg-brand-50' : 'border border-line hover:border-line-strong',
                            ]"
                        >
                            <input v-model="form.shipping_method_id" type="radio" name="shipping_method_id" :value="option.id" class="mt-1 size-4 accent-copper-strong" />
                            <span class="min-w-0 flex-1">
                                <span class="block font-bold text-ink">{{ option.name }}</span>
                                <span v-if="option.description" class="mt-0.5 block text-sm text-muted">{{ option.description }}</span>
                                <span v-if="option.free_over" class="mt-1 block text-caption font-medium text-copper-deep">{{ t('cart.free_over_hint', { amount: option.free_over }) }}</span>
                            </span>
                            <span class="shrink-0 text-end">
                                <span class="block text-caption text-muted">{{ t('cart.delivery_price') }}</span>
                                <span :class="['block text-base font-bold tabular-nums', option.cost ? 'text-ink' : 'text-success']" dir="ltr">{{ option.cost ?? t('cart.free') }}</span>
                            </span>
                        </label>
                    </div>
                    <p v-if="form.errors.shipping_method_id" class="mt-3 text-sm text-danger" role="alert">{{ form.errors.shipping_method_id }}</p>

                    <div v-if="selected" class="mt-6 grid gap-5 border-t border-line pt-6">
                        <div v-if="needsAddress" class="grid gap-5 sm:grid-cols-2">
                            <StoreField id="shipping_city" v-model="form.shipping_city" :label="t('cart.city')" :error="form.errors.shipping_city" autocomplete="address-level2" required />
                            <StoreField id="shipping_address" v-model="form.shipping_address" :label="t('cart.address')" :error="form.errors.shipping_address" autocomplete="street-address" required />
                        </div>
                        <p v-else class="rounded-control bg-ground px-4 py-3 text-sm text-ink">{{ t('cart.pickup_note') }}</p>
                    </div>
                    <StoreField id="customer_note" v-model="form.customer_note" class="mt-5" :label="t('cart.note')" :error="form.errors.customer_note" textarea />
                </fieldset>

                <!-- Honeypot (spatie/laravel-honeypot): hidden from humans, filled by bots. -->
                <div v-if="honeypot?.enabled" class="hidden" aria-hidden="true">
                    <input v-model="(form as Record<string, any>)[honeypot.nameFieldName]" type="text" tabindex="-1" autocomplete="off" />
                </div>
            </div>

            <aside class="lg:sticky lg:top-28 lg:col-span-5">
                <OrderSummary :cart="summary">
                    <ul class="mt-5 space-y-2 border-t border-line pt-4 text-sm">
                        <li v-for="item in cart.items" :key="item.id" class="flex justify-between gap-3">
                            <span class="line-clamp-1 text-muted"><bdi class="tabular-nums">{{ item.quantity }}</bdi> × {{ item.name }}</span>
                            <span class="shrink-0 text-ink tabular-nums" dir="ltr">{{ item.line_total }}</span>
                        </li>
                    </ul>
                    <p v-if="currency_note" class="mt-5 rounded-control bg-ground px-3 py-2 text-sm text-ink">{{ currency_note }}</p>
                    <button type="submit" class="btn-primary mt-6 h-13 w-full text-base" :disabled="form.processing" :aria-busy="form.processing">
                        {{ form.processing ? t('storefront.placing_order') : t('cart.place_order') }}
                    </button>
                    <p class="mt-3 text-center text-sm text-muted">{{ t('cart.payment_note') }}</p>
                </OrderSummary>
            </aside>
        </form>
    </div>
</template>
