import { onMounted, watch } from 'vue';

/**
 * `?color=<term id>` on the product page (spec 3.6.1): preselects a colour on load (when available) and keeps the
 * address in step with the chosen colour via history.replaceState (no Inertia visit), so a colour can be shared.
 * Uses the term id: the storefront payload carries no term code.
 */
export function useColorQuery(
    attribute: { id: number; display_type: string; terms: { id: number }[] } | undefined,
    selected: Record<number, number | null>,
    select: (attributeId: number, termId: number) => void,
    isAvailable: (attributeId: number, termId: number) => boolean,
): void {
    if (!attribute || attribute.display_type !== 'color') return;

    onMounted(() => {
        const wanted = Number(new URLSearchParams(window.location.search).get('color'));
        if (wanted && wanted !== selected[attribute.id] && attribute.terms.some((term) => term.id === wanted) && isAvailable(attribute.id, wanted)) {
            select(attribute.id, wanted);
        }
    });

    watch(
        () => selected[attribute.id],
        (termId) => {
            const url = new URL(window.location.href);
            if (termId) url.searchParams.set('color', String(termId));
            else url.searchParams.delete('color');
            window.history.replaceState(window.history.state, '', url);
        },
    );
}
