<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref, useId } from 'vue';
import UserAvatar from '@/Components/Common/UserAvatar.vue';
import { onClickOutside } from '@/Composables/onClickOutside';
import { useTrans } from '@/Composables/useTrans';
import type { AuthUser } from '@/types';

/** Signed-in account button + menu (moved out of SiteHeader). Esc / outside click / navigation closes it. */
defineProps<{ user: AuthUser }>();
const { t } = useTrans();
const panelId = useId();
const open = ref(false);
const root = ref<HTMLElement | null>(null);
const button = ref<HTMLButtonElement | null>(null);

onClickOutside(root, () => (open.value = false));
const off = router.on('start', () => (open.value = false));
onBeforeUnmount(off);
function onFocusOut(event: FocusEvent): void {
    const next = event.relatedTarget as Node | null;
    if (next && !root.value?.contains(next)) open.value = false;
}

function escape(): void {
    open.value = false;
    button.value?.focus();
}
const logout = () => router.post(route('logout'));
const item = 'block rounded-control px-3.5 py-2.5 text-sm text-ink hover:bg-ground hover:text-copper-deep';
</script>

<template>
    <div ref="root" class="relative" @keydown.esc="escape" @focusout="onFocusOut">
        <button
            ref="button"
            type="button"
            class="block rounded-full"
            :aria-expanded="open"
            :aria-controls="panelId"
            :aria-label="user.name"
            @click="open = !open"
        >
            <UserAvatar :avatar="user.avatar" :name="user.name" size="size-11" :ring="false" />
        </button>
        <Transition enter-active-class="transition duration-200 ease-selk" enter-from-class="opacity-0 -translate-y-1" leave-active-class="transition duration-150" leave-to-class="opacity-0">
            <div v-show="open" :id="panelId" class="absolute end-0 top-full z-50 mt-2 w-60 rounded-media border border-line bg-surface p-2 shadow-lift">
                <p class="truncate px-3.5 pt-1 pb-2 text-sm font-bold text-ink">{{ user.name }}</p>
                <Link :href="route('account.dashboard')" :class="item">{{ t('account.my_account') }}</Link>
                <Link :href="route('account.orders')" :class="item">{{ t('account.my_orders') }}</Link>
                <Link v-if="user.pos_url" :href="user.pos_url" :class="[item, 'font-bold']">{{ t('pos.title') }}</Link>
                <a v-if="user.admin_url" :href="user.admin_url" :class="[item, 'font-bold']">{{ t('account.control_panel') }}</a>
                <button type="button" class="mt-1 block w-full rounded-control px-3.5 py-2.5 text-start text-sm text-ink hover:bg-ground hover:text-danger" @click="logout">{{ t('common.logout') }}</button>
            </div>
        </Transition>
    </div>
</template>
