import { usePage } from '@inertiajs/vue3';

// t('dashboard.title') reads the server-provided lang/en/admin.php; ':name' placeholders come from the second argument.
export function t(key, params = {}) {
    const found = key.split('.').reduce((o, k) => o?.[k], usePage().props.t);
    if (typeof found !== 'string') return key;
    // One pass by whole name, so ':to' never eats the start of ':total'.
    return found.replace(/:(\w+)/g, (m, k) => (k in params ? params[k] : m));
}
