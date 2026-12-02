<script setup>
import { useI18n } from 'vue-i18n';
import MasterCrud from '../../components/MasterCrud.vue';

defineProps({ items: Object, filters: Object });
const { t } = useI18n();
</script>

<template>
    <MasterCrud
        url="/master/kotas" :title="t('nav.cities')" :subtitle="t('master.kotaSubtitle')" :entity="t('master.kota')" :items="items" :filters="filters"
        :columns="[{ field: 'name', header: t('fields.kota'), strong: true }, { field: 'groups_count', header: t('nav.groups'), kind: 'count' }, { field: 'members_count', header: t('nav.members'), kind: 'count' }]"
        :fields="[{ key: 'name', label: t('fields.kota'), type: 'text' }]"
    />
</template>
