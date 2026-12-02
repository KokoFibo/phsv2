<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const emit = defineEmits(['navigate']);
const { t } = useI18n();
const page = usePage();
const abilities = computed(() => page.props.abilities ?? {});

const groups = computed(() =>
    [
        { title: t('nav.overview'), items: [{ href: '/dashboard', icon: 'pi-home', label: t('nav.dashboard') }] },
        {
            title: t('nav.members'),
            items: [
                { href: '/members', icon: 'pi-users', label: t('nav.memberList'), exact: true },
                { href: '/members/create', icon: 'pi-user-plus', label: t('nav.memberAdd') },
                { href: '/members/archive', icon: 'pi-folder-open', label: t('nav.archive'), show: abilities.value.archive },
            ],
        },
        {
            title: t('nav.masterData'),
            show: abilities.value.master,
            items: [
                { href: '/master/kotas', icon: 'pi-map-marker', label: t('nav.cities') },
                { href: '/master/groups', icon: 'pi-sitemap', label: t('nav.groups') },
                { href: '/master/viharas', icon: 'pi-building-columns', label: t('nav.viharas') },
                { href: '/master/panditas', icon: 'pi-id-card', label: t('nav.panditas') },
            ],
        },
        {
            title: t('nav.administration'),
            show: abilities.value.users,
            items: [{ href: '/users', icon: 'pi-shield', label: t('nav.users') }],
        },
        { title: t('nav.help'), items: [{ href: '/guide', icon: 'pi-book', label: t('nav.guide') }] },
        {
            title: t('nav.developer'),
            show: abilities.value.import,
            items: [{ href: '/import', icon: 'pi-database', label: t('nav.import') }],
        },
    ]
        .filter((g) => g.show !== false)
        .map((g) => ({ ...g, items: g.items.filter((i) => i.show !== false) })),
);

const current = computed(() => page.url.split('?')[0]);
const isActive = (i) => (i.exact ? current.value === i.href : current.value === i.href || current.value.startsWith(i.href + '/'))
    && !(i.href === '/members' && current.value === '/members/create');
</script>

<template>
    <nav class="flex flex-col gap-6" :aria-label="t('nav.main')">
        <div v-for="g in groups" :key="g.title">
            <p class="mb-1.5 px-3 text-xs font-medium" style="color: var(--app-side-text); opacity: 0.6">{{ g.title }}</p>
            <ul class="flex flex-col gap-0.5">
                <li v-for="i in g.items" :key="i.href">
                    <Link :href="i.href" class="nav-link" :class="{ active: isActive(i) }" @click="emit('navigate')">
                        <i class="pi" :class="i.icon" />
                        <span>{{ i.label }}</span>
                    </Link>
                </li>
            </ul>
        </div>
    </nav>
</template>
