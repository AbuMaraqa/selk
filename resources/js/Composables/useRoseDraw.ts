import type { Ref } from 'vue';
import { useGsap } from '@/Composables/useMotion';

/**
 * The wire rose draws itself once (stroke-dashoffset), on About and the 404 page (spec 2.4). Through useGsap:
 * reverted on unmount and skipped entirely under prefers-reduced-motion (the rose is then simply shown).
 */
export function useRoseDraw(root: Ref<HTMLElement | null>, duration = 1.2): void {
    useGsap(root, ({ gsap, root: el }) => {
        const paths = [...el.querySelectorAll<SVGPathElement>('[data-rose-stroke]')];
        if (!paths.length) return;
        const lengths = paths.map((path) => path.getTotalLength());
        gsap.set(paths, { strokeDasharray: (i: number) => lengths[i], strokeDashoffset: (i: number) => lengths[i] });
        gsap.to(paths, { strokeDashoffset: 0, duration, ease: 'power2.inOut', stagger: duration * 0.6 });
    });
}
