<script setup>
import Select from 'primevue/select';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import Field from '../../components/Field.vue';
import MasterCrud from '../../components/MasterCrud.vue';

const props = defineProps({ items: Object, filters: Object, kotas: Array, groups: Array });
const { t } = useI18n();
const fields = computed(() => [
    { key: 'kota_id', label: t('fields.kota'), type: 'select', options: props.kotas, virtual: true },
    { key: 'group_id', label: t('fields.group'), type: 'select', options: props.groups, parent: 'kota_id', parentKey: 'kota_id' },
    { key: 'name', label: t('fields.vihara'), type: 'text' },
]);
const groupsOf = (state) => (state.kota ? props.groups.filter((g) => g.kota_id === Number(state.kota)) : props.groups);
</script>

<template>
    <MasterCrud
        url="/master/viharas" :title="t('nav.viharas')" :subtitle="t('master.viharaSubtitle')" :entity="t('master.vihara')" :items="items" :filters="filters" :fields="fields"
        :columns="[{ field: 'name', header: t('fields.vihara'), strong: true }, { field: 'group', header: t('fields.group'), sub: 'kota' }, { field: 'members_count', header: t('nav.members'), kind: 'count' }]"
    >
        <!-- cascading filter: Kota → Group -->
        <template #filters="{ state, go }">
            <Field :label="t('fields.kota')" class="w-full sm:w-52">
                <Select v-model="state.kota" :options="kotas" option-label="name" option-value="id" filter show-clear :placeholder="t('filters.allKotas')"
                    @change="state.group = null; go({ page: null })" />
            </Field>
            <Field :label="t('fields.group')" class="w-full sm:w-60">
                <Select v-model="state.group" :options="groupsOf(state)" option-label="name" option-value="id" filter show-clear :placeholder="t('filters.allGroups')" @change="go({ page: null })" />
            </Field>
        </template>
    </MasterCrud>
</template>
