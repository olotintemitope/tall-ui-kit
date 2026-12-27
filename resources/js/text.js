/*
 * The kit's own words in the reader's language. x-ui.head prints the translations of the sentences below that scripts show
 * (window.uiKitText); without them, or in English, the English sentence itself is used.
 * A value goes in as :name: t(':count selected', { count: 3 }).
 */
export function t(text, values = {}) {
    const words = (typeof window !== 'undefined' && window.uiKitText) || {};

    return (words[text] ?? text).replace(/:([a-z]+)/g, (slot, name) => (name in values ? String(values[name]) : slot));
}
