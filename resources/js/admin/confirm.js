import { reactive } from 'vue';
import { t } from './i18n';

// One confirmation dialog for the whole admin (rendered in Layout.vue), in place of window.confirm.
export const asking = reactive({ open: false, title: '', message: '', yes: '', no: '', run: null });
export const ask = ({ title, message, yes, no = '' }, run) => Object.assign(asking, { title, message, yes, no, run, open: true });
export const askDelete = (run) => ask({ title: t('common.delete'), message: t('common.confirm_delete'), yes: t('common.delete') }, run);
