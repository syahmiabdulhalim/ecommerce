<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { t } from '../../i18n';
import { askDelete } from '../../confirm';

const props = defineProps({ category: Object, parents: Array, urls: Object });
const c = props.category;
const canEdit = usePage().props.can['manage-catalog'];
const form = useForm({ name: c?.name ?? '', description: c?.description ?? '', parent_id: c?.parent_id ?? null, sort: c?.sort ?? 0, is_active: c?.is_active ?? true });
const submit = () => (c ? form.put(props.urls.save) : form.post(props.urls.save));
const destroy = () => askDelete(() => router.delete(props.urls.destroy));
</script>

<template>
    <h1 class="mb-8">{{ c ? t('categories.edit') : t('categories.new') }}</h1>
    <form class="adm-panel max-w-xl gap-5" @submit.prevent="submit">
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
        <label class="adm-check"><input class="check" v-model="form.is_active" type="checkbox" /> {{ t('categories.active') }}</label>
        <div class="adm-actions">
            <button v-if="canEdit" class="btn" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
            <Link :href="urls.index" class="link">{{ t('common.cancel') }}</Link>
            <button v-if="c && canEdit" type="button" class="link ml-auto text-error" @click="destroy">{{ t('common.delete') }}</button>
        </div>
    </form>
</template>
