<script setup>
import Select from 'primevue/select';
import { useI18n } from 'vue-i18n';
import Field from '../../components/Field.vue';
import MasterCrud from '../../components/MasterCrud.vue';

defineProps({ items: Object, filters: Object, kotas: Array });
const { t } = useI18n();
</script>

<template>
    <MasterCrud
        url="/master/groups" :title="t('nav.groups')" :subtitle="t('master.groupSubtitle')" :entity="t('master.group')" :items="items" :filters="filters"
        :columns="[{ field: 'name', header: t('fields.group'), strong: true }, { field: 'kota', header: t('fields.kota') }, { field: 'viharas_count', header: t('nav.viharas'), kind: 'count' }, { field: 'members_count', header: t('nav.members'), kind: 'count' }]"
        :fields="[{ key: 'kota_id', label: t('fields.kota'), type: 'select', options: kotas }, { key: 'name', label: t('fields.group'), type: 'text' }]"
    >
        <template #filters="{ state, go }">
            <Field :label="t('fields.kota')" class="w-full sm:w-64">
                <Select v-model="state.kota" :options="kotas" option-label="name" option-value="id" filter show-clear :placeholder="t('filters.allKotas')" @change="go({ page: null })" />
            </Field>
        </template>
    </MasterCrud>
</template>
