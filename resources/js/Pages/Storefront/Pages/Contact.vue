<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icon from '@/Components/Storefront/Icon.vue';
import PageHeader from '@/Components/Storefront/PageHeader.vue';
import SocialIcon from '@/Components/Storefront/SocialIcon.vue';
import StoreLocations from '@/Components/Storefront/StoreLocations.vue';
import { useTrans } from '@/Composables/useTrans';
import type { PhoneLine, StoreLocation } from '@/types';

/**
 * "تواصل معنا", his layout (spec 3.11): ground header band, three service blocks, then the channels. WhatsApp is
 * the primary channel; phone, e-mail, socials and branches appear only when configured. The "اكتب لنا" form is
 * deferred (no contact-message endpoint in phase 1).
 */
const props = defineProps<{
    contact: { phone_lines: PhoneLine[]; whatsapp: string | null; email: string | null; locations: StoreLocation[]; social: Record<string, string> };
}>();
const { t } = useTrans();
const display = (number: string) => number.replace(/^\+97[02]/, '0');
const whatsappUrl = computed(() => (props.contact.whatsapp ? `https://wa.me/${props.contact.whatsapp}?text=${encodeURIComponent(t('storefront.whatsapp_message_general'))}` : null));
const blocks = ['custom', 'status', 'returns'] as const;
/** Phone lines that are not just the WhatsApp number again. */
const phones = computed(() => props.contact.phone_lines.filter((line) => line.number.replace(/\D/g, '') !== (props.contact.whatsapp ?? '').replace(/\D/g, '')));
</script>

<template>
    <div>
        <PageHeader :title="t('storefront.contact_us')" tone="ground">
            <p class="mt-4 max-w-[60ch] text-lg leading-[1.85] text-muted">{{ t('storefront.contact_intro') }}</p>
        </PageHeader>

        <div class="container-store grid gap-9 py-11 lg:grid-cols-3">
            <section v-for="block in blocks" :key="block" class="border-t border-line pt-6">
                <h2 class="text-lg font-bold text-ink">{{ t(`storefront.contact_${block}_title`) }}</h2>
                <p class="mt-2 text-base leading-[1.8] text-muted">
                    {{ t(`storefront.contact_${block}_text`) }}
                    <Link v-if="block === 'returns' && route().has('storefront.returns')" :href="route('storefront.returns')" class="text-copper-deep underline underline-offset-2">
                        {{ t('storefront.returns_title') }}
                    </Link>
                </p>
            </section>
        </div>

        <div class="container-store">
            <div v-if="whatsappUrl" class="flex flex-col items-start gap-2">
                <a :href="whatsappUrl" target="_blank" rel="noopener" class="btn-whatsapp h-13 px-8 text-base">
                    <SocialIcon name="whatsapp" class="size-5" />
                    {{ t('storefront.whatsapp_us') }}
                </a>
                <bdi dir="ltr" class="text-caption text-muted tabular-nums">+{{ contact.whatsapp }}</bdi>
            </div>

            <ul v-if="phones.length || contact.email" class="mt-8 grid gap-3">
                <li v-for="line in phones" :key="line.number">
                    <a :href="`tel:${line.number}`" class="inline-flex items-center gap-2.5 text-base text-ink hover:text-copper-deep">
                        <SocialIcon name="phone" class="size-5 text-copper-deep" />
                        <span v-if="line.label">{{ line.label }}:</span>
                        <bdi dir="ltr" class="font-bold tabular-nums">{{ display(line.number) }}</bdi>
                    </a>
                </li>
                <li v-if="contact.email">
                    <a :href="`mailto:${contact.email}`" class="inline-flex items-center gap-2.5 text-base text-ink hover:text-copper-deep">
                        <Icon name="chat" class="size-5 text-copper-deep" />
                        <bdi dir="ltr">{{ contact.email }}</bdi>
                    </a>
                </li>
            </ul>

            <div v-if="Object.keys(contact.social).length" class="mt-6 flex gap-2">
                <a
                    v-for="(url, network) in contact.social"
                    :key="network"
                    :href="url"
                    target="_blank"
                    rel="noopener"
                    :aria-label="String(network)"
                    class="inline-flex size-11 items-center justify-center rounded-full border border-line text-ink hover:border-copper hover:text-copper-deep"
                >
                    <SocialIcon :name="String(network)" class="size-5" />
                </a>
            </div>

            <section v-if="contact.locations.length" class="mt-14">
                <h2 class="rule-copper text-section text-ink">{{ t('storefront.our_branches') }}</h2>
                <StoreLocations :locations="contact.locations" class="mt-6" />
            </section>
        </div>
    </div>
</template>
