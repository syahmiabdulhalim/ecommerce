import { reactive } from 'vue';

// The admin's toasts (rendered once in Layout.vue): success leaves after 4s, errors stay until dismissed.
export const toasts = reactive([]);
let next = 0;
export const dismiss = (id) => { const i = toasts.findIndex((x) => x.id === id); if (i >= 0) toasts.splice(i, 1); };
export function toast(text, { type = 'success', action = null, actionLabel = '' } = {}) {
    const id = ++next;
    toasts.push({ id, text, type, action, actionLabel });
    if (type === 'success') setTimeout(() => dismiss(id), 4000);
}
