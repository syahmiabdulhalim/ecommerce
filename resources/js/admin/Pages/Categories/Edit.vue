<script setup>
import Icon from '../../../Icon.vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import { t } from '../../i18n';
import { askDelete } from '../../confirm';

const props = defineProps({ category: Object, parents: Array, urls: Object, readonly: Boolean });
const c = props.category;
const canEdit = usePage().props.can['manage-catalog'];
const form = useForm({ name: c?.name ?? '', description: c?.description ?? '', parent_id: c?.parent_id ?? null, sort: c?.sort ?? 0, is_active: c?.is_active ?? true, image: null });
const submit = () => (c ? form.put(props.urls.save, { forceFormData: true }) : form.post(props.urls.save, { forceFormData: true }));
const destroy = () => askDelete(() => router.delete(props.urls.destroy));
</script>

<template>
    <div class="adm-head max-w-xl">
        <h1>{{ readonly ? t('categories.view') : c ? t('categories.edit') : t('categories.new') }}</h1>
        <div class="adm-actions">
            <a v-if="urls.shop" :href="urls.shop" target="_blank" rel="noopener" class="link"><Icon name="external" />{{ t('common.view_store') }}</a>
            <template v-if="readonly">
                <Link :href="urls.index" class="link icon-btn" :title="t('common.back')"><Icon name="chevron-left" /><span class="max-md:sr-only">{{ t('common.back') }}</span></Link>
                <Link v-if="canEdit" :href="urls.edit" class="btn">{{ t('common.edit') }}</Link>
            </template>
        </div>
    </div>
    <form class="adm-panel max-w-xl gap-5" @submit.prevent="submit">
        <ErrorSummary :errors="form.errors" />
    <fieldset :disabled="readonly" class="contents">
        <label class="adm-field">{{ t('common.name') }}
            <input v-model="form.name" required class="input" />
            <span v-if="form.errors.name" class="error">{{ form.errors.name }}</span>
        </label>
        <label class="adm-field">{{ t('common.description') }}
            <textarea v-model="form.description" rows="3" class="input" />
            <span v-if="form.errors.description" class="error">{{ form.errors.description }}</span>
        </label>
        <label class="adm-field">{{ t('categories.parent') }}
            <select v-model="form.parent_id" class="input">
                <option :value="null">{{ t('categories.no_parent') }}</option>
                <option v-for="p in parents" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
            <span v-if="form.errors.parent_id" class="error">{{ form.errors.parent_id }}</span>
        </label>
        <label class="adm-field">{{ t('common.sort') }}
            <input v-model="form.sort" type="number" required class="input" />
            <span v-if="form.errors.sort" class="error">{{ form.errors.sort }}</span>
        </label>
        <div class="adm-field">{{ t('categories.image') }}
            <img v-if="c?.image" :src="c.image" alt="" width="96" height="96" class="h-24 w-24 rounded-[var(--radius-control)] object-cover" />
            <input v-if="!readonly" type="file" class="max-w-full text-sm" accept="image/jpeg,image/png,image/webp" :aria-label="t('categories.image')" @change="form.image = $event.target.files[0] ?? null" />
            <span class="hint">{{ t('categories.image_hint') }}</span>
            <span v-if="form.errors.image" class="error">{{ form.errors.image }}</span>
        </div>
        <label class="adm-check"><input class="check" v-model="form.is_active" type="checkbox" /> {{ t('categories.active') }}</label>
    </fieldset>
        <div v-if="!readonly" class="adm-actions">
            <SubmitButton v-if="canEdit" :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!!c && !form.isDirty" />
            <Link :href="urls.index" class="link">{{ t('common.cancel') }}</Link>
            <button v-if="c && canEdit" type="button" class="link ml-auto text-error" @click="destroy">{{ t('common.delete') }}</button>
        </div>
    </form>
</template>
