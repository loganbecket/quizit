import { router } from '@inertiajs/vue3';

const PREFIX = '--t-';

/**
 * Puts a color theme's custom properties on the root element, replacing the last theme.
 * The server sets them on the first page load; this keeps them current after that.
 */
export function applyTheme(
    variables: Record<string, string> | undefined,
): void {
    if (typeof document === 'undefined' || variables === undefined) {
        return;
    }

    const style = document.documentElement.style;

    Array.from(style)
        .filter((property) => property.startsWith(PREFIX))
        .forEach((property) => style.removeProperty(property));

    Object.entries(variables).forEach(([property, color]) =>
        style.setProperty(property, color),
    );
}

export function initializeColorTheme(): void {
    // A visit that stays on the same page, such as saving a new theme, fires only "success".
    router.on('navigate', (event) => applyTheme(event.detail.page.props.theme));
    router.on('success', (event) => applyTheme(event.detail.page.props.theme));
}
