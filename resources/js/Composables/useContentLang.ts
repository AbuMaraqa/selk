import { useLocale } from '@/Composables/useLocale';

/**
 * Catalogue text can be shown in a fallback language (on /he, a product without a Hebrew translation shows its
 * Arabic text). Resources send `content_locale`; this returns the value for a `lang` attribute only when it
 * differs from the page language, so screen readers and fonts treat that text as Arabic.
 */
export function useContentLang() {
    const { current } = useLocale();
    return (contentLocale?: string | null): string | undefined => (contentLocale && contentLocale !== current.value ? contentLocale : undefined);
}
