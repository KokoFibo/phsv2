<script setup>
import { useI18n } from 'vue-i18n';
import MasterCrud from '../../components/MasterCrud.vue';

defineProps({ items: Object, filters: Object });
const { t } = useI18n();
</script>

<template>
    <MasterCrud
        url="/master/panditas" :title="t('nav.panditas')" :subtitle="t('master.panditaSubtitle')" :entity="t('master.pandita')" :items="items" :filters="filters"
        :columns="[{ field: 'name', header: t('fields.pandita'), strong: true }, { field: 'members_count', header: t('nav.members'), kind: 'count' }]"
        :fields="[{ key: 'name', label: t('fields.pandita'), type: 'text' }]"
    />
</template>
