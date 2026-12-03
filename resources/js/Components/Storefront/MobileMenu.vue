<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, useId, watch } from 'vue';
import Icon from '@/Components/Storefront/Icon.vue';
import SocialIcon from '@/Components/Storefront/SocialIcon.vue';
import { useFocusTrap } from '@/Composables/useFocusTrap';
import { useLocale } from '@/Composables/useLocale';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';

/**
 * Phone menu (spec 3.2): a drawer from the inline-end edge with his five links (categories as a disclosure),
 * the account row, WhatsApp and the language switch. Focus is trapped; Esc, the overlay or a navigation closes it.
 */
const open = defineModel<boolean>('open', { required: true });

const { t } = useTrans();
const { current, available } = useLocale();
const page = usePage<SharedProps>();
const site = computed(() => page.props.site);
const user = computed(() => page.props.auth.user);
const categories = computed(() => page.props.nav_categories ?? []);
const categoriesId = useId();
const categoriesOpen = ref(false);
const panel = ref<HTMLElement | null>(null);
const closeButton = ref<HTMLButtonElement | null>(null);

const is = (...names: string[]) => names.some((name) => route().current(name));
const before = computed(() => [
    { label: t('common.home'), href: route('storefront.home'), active: is('storefront.home') },
    { label: t('storefront.shop'), href: route('storefront.shop'), active: is('storefront.shop', 'storefront.product') },
]);
const after = computed(() => [
    { label: t('storefront.about_us'), href: route('storefront.about'), active: is('storefront.about') },
    { label: t('storefront.contact_us'), href: route('storefront.contact'), active: is('storefront.contact') },
]);
const whatsappUrl = computed(() => (site.value.whatsapp ? `https://wa.me/${site.value.whatsapp}?text=${encodeURIComponent(t('storefront.whatsapp_message_general'))}` : null));

useFocusTrap(panel, () => open.value, { onEscape: () => (open.value = false), initial: () => closeButton.value });
watch(open, (value) => document.documentElement.classList.toggle('overflow-hidden', value));
const off = router.on('start', () => (open.value = false));
onBeforeUnmount(() => {
    off();
    document.documentElement.classList.remove('overflow-hidden');
});

const row = 'flex min-h-14 w-full items-center justify-between text-lg font-medium';
</script>

<template>
    <Teleport to="body">
        <Transition enter-active-class="transition-opacity duration-250" enter-from-class="opacity-0" leave-active-class="transition-opacity duration-200" leave-to-class="opacity-0">
            <div v-if="open" class="fixed inset-0 z-50 bg-ink/40 lg:hidden" aria-hidden="true" @click="open = false" />
        </Transition>
        <Transition
            enter-active-class="transition-transform duration-250 ease-selk"
            enter-from-class="translate-x-full rtl:-translate-x-full"
            leave-active-class="transition-transform duration-200 ease-selk"
            leave-to-class="translate-x-full rtl:-translate-x-full"
        >
            <aside
                v-if="open"
                ref="panel"
                class="fixed inset-y-0 end-0 z-50 flex w-[min(88vw,22.5rem)] flex-col border-s border-line bg-surface lg:hidden"
                role="dialog"
                aria-modal="true"
                :aria-label="t('common.menu')"
            >
                <div class="flex h-16 shrink-0 items-center justify-between border-b border-line px-5">
                    <Link :href="route('storefront.home')" :aria-label="site.name">
                        <img v-if="site.logo" :src="site.logo" alt="" width="480" height="194" class="h-auto w-[100px]" />
                        <span v-else class="text-lg font-bold">{{ site.name }}</span>
                    </Link>
                    <button ref="closeButton" type="button" class="-me-2 inline-flex size-11 items-center justify-center rounded-full hover:bg-ground" :aria-label="t('common.close')" @click="open = false">
                        <Icon name="close" class="size-6" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto px-5 pb-6">
                    <nav :aria-label="t('storefront.main_navigation')">
                        <ul class="divide-y divide-line">
                            <li v-for="link in before" :key="link.href">
                                <Link :href="link.href" :class="[row, link.active ? 'font-bold text-copper-deep' : 'text-ink']" :aria-current="link.active ? 'page' : undefined">{{ link.label }}</Link>
                            </li>
                            <li>
                                <button type="button" :class="[row, 'text-ink']" :aria-expanded="categoriesOpen" :aria-controls="categoriesId" @click="categoriesOpen = !categoriesOpen">
                                    {{ t('storefront.categories_nav') }}
                                    <Icon name="chevron" :class="['size-4 text-muted transition-transform duration-200', categoriesOpen ? '-rotate-90' : 'rotate-90']" />
                                </button>
                                <ul v-show="categoriesOpen" :id="categoriesId" class="ps-4 pb-2">
                                    <li><Link :href="route('storefront.shop')" class="flex min-h-12 items-center text-base text-ink">{{ t('storefront.all_products') }}</Link></li>
                                    <li v-for="category in categories" :key="category.id">
                                        <Link :href="category.url" class="flex min-h-12 items-center text-base text-ink">{{ category.name }}</Link>
                                    </li>
                                </ul>
                            </li>
                            <li v-for="link in after" :key="link.href">
                                <Link :href="link.href" :class="[row, link.active ? 'font-bold text-copper-deep' : 'text-ink']" :aria-current="link.active ? 'page' : undefined">{{ link.label }}</Link>
                            </li>
                        </ul>
                    </nav>

                    <Link :href="user ? route('account.dashboard') : route('login')" class="mt-4 flex min-h-12 items-center gap-3 border-t border-line pt-4 text-base text-ink">
                        <Icon name="user" class="size-5 text-muted" />
                        {{ user ? t('account.my_account') : t('common.login') }}
                    </Link>

                    <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="btn-whatsapp mt-5 h-12 w-full text-base">
                        <SocialIcon name="whatsapp" class="size-5" /> {{ t('storefront.whatsapp_us') }}
                    </a>
                    <a v-if="site.phone" :href="`tel:${site.phone}`" class="btn-secondary mt-2 h-12 w-full">
                        <SocialIcon name="phone" class="size-4" /> {{ t('storefront.call_us') }}
                    </a>
                </div>

                <div v-if="available.length > 1" class="shrink-0 border-t border-line px-5 py-4">
                    <div class="grid auto-cols-fr grid-flow-col gap-1 rounded-full bg-ground p-1" role="group" :aria-label="t('common.language')">
                        <a
                            v-for="locale in available"
                            :key="locale.code"
                            :href="locale.url"
                            :lang="locale.code"
                            :class="['flex h-10 items-center justify-center rounded-full text-sm font-medium', locale.code === current ? 'bg-surface text-ink shadow-card' : 'text-muted hover:text-ink']"
                            :aria-current="locale.code === current ? 'true' : undefined"
                        >
                            {{ locale.native }}
                        </a>
                    </div>
                </div>
            </aside>
        </Transition>
    </Teleport>
</template>
