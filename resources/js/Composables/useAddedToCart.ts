import { reactive, readonly } from 'vue';
import type { Image } from '@/types';

/**
 * "Added to cart" panel state (design spec 3.9, phase 1 of the cart drawer). Filled from data the page
 * already has (no new shared props): the card or product page calls `show()` in its add-to-cart onSuccess.
 * Auto-dismisses after 6 s; the timer pauses while the panel is hovered or focused.
 */
export interface AddedItem {
    name: string;
    variant: string | null;
    image: Image | null;
    quantity: number;
    price: string;
}

const DISMISS_MS = 6000;
const state = reactive<{ item: AddedItem | null; open: boolean }>({ item: null, open: false });
let timer: ReturnType<typeof setTimeout> | undefined;
/** Set while our own add-to-cart request is in flight: its server "added" flash is replaced by the panel. */
let expectingAdd = false;

function close(): void {
    clearTimeout(timer);
    state.open = false;
}

function resume(): void {
    clearTimeout(timer);
    if (state.open) timer = setTimeout(close, DISMISS_MS);
}

function pause(): void {
    clearTimeout(timer);
}

function show(item: AddedItem): void {
    state.item = item;
    state.open = true;
    resume();
}

/** Call in the add request's onStart; FlashToast then skips the matching success flash. */
function expect(): void {
    expectingAdd = true;
}

/** FlashToast asks once per flash: true = the panel covers this success message. */
function consumeExpected(): boolean {
    const was = expectingAdd;
    expectingAdd = false;
    return was;
}

export function useAddedToCart() {
    return { state: readonly(state), show, close, pause, resume, expect, consumeExpected };
}
