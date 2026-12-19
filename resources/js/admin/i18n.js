import { usePage } from '@inertiajs/vue3';

// t('dashboard.title') reads the server-provided lang/en/admin.php; ':name' placeholders come from the second argument.
export function t(key, params = {}) {
    const found = key.split('.').reduce((o, k) => o?.[k], usePage().props.t);
    if (typeof found !== 'string') return key;
    return Object.entries(params).reduce((s, [k, v]) => s.replaceAll(`:${k}`, v), found);
}
