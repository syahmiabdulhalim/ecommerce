import { ref } from 'vue';

// One online flag for the admin and the shop islands: navigator.onLine plus its events.
export const online = ref(navigator.onLine);
addEventListener('online', () => (online.value = true));
addEventListener('offline', () => (online.value = false));
