<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { t } from '../../i18n';

const props = defineProps({ category: Object, parents: Array, urls: Object });
const c = props.category;
const canEdit = usePage().props.can['manage-catalog'];
const form = useForm({ name: c?.name ?? '', description: c?.description ?? '', parent_id: c?.parent_id ?? null, sort: c?.sort ?? 0, is_active: c?.is_active ?? true });
const submit = () => (c ? form.put(props.urls.save) : form.post(props.urls.save));
const destroy = () => confirm(t('common.confirm_delete')) && router.delete(props.urls.destroy);
</script>

<template>
    <h1 class="mb-4 text-xl font-semibold">{{ c ? t('categories.edit') : t('categories.new') }}</h1>
    <form class="max-w-xl space-y-4 rounded bg-white p-4 shadow" @submit.prevent="submit">
        <label class="block text-sm">{{ t('common.name') }}
            <input v-model="form.name" required class="mt-1 w-full rounded border px-3 py-2" />
            <span v-if="form.errors.name" class="text-red-700">{{ form.errors.name }}</span>
        </label>
        <label class="block text-sm">{{ t('common.description') }}
            <textarea v-model="form.description" rows="3" class="mt-1 w-full rounded border px-3 py-2" />
            <span v-if="form.errors.description" class="text-red-700">{{ form.errors.description }}</span>
        </label>
        <label class="block text-sm">{{ t('categories.parent') }}
            <select v-model="form.parent_id" class="mt-1 w-full rounded border px-3 py-2">
                <option :value="null">{{ t('categories.no_parent') }}</option>
                <option v-for="p in parents" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
            <span v-if="form.errors.parent_id" class="text-red-700">{{ form.errors.parent_id }}</span>
        </label>
        <label class="block text-sm">{{ t('common.sort') }}
            <input v-model="form.sort" type="number" required class="mt-1 w-full rounded border px-3 py-2" />
            <span v-if="form.errors.sort" class="text-red-700">{{ form.errors.sort }}</span>
        </label>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.is_active" type="checkbox" /> {{ t('categories.active') }}</label>
        <div class="flex items-center gap-3">
            <button v-if="canEdit" class="rounded bg-neutral-900 px-4 py-2 text-sm text-white disabled:opacity-50" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
            <Link :href="urls.index" class="text-sm underline">{{ t('common.cancel') }}</Link>
            <button v-if="c && canEdit" type="button" class="ml-auto text-sm text-red-700 underline" @click="destroy">{{ t('common.delete') }}</button>
        </div>
    </form>
</template>
