<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import Accordion from 'primevue/accordion';
import AccordionContent from 'primevue/accordioncontent';
import AccordionHeader from 'primevue/accordionheader';
import AccordionPanel from 'primevue/accordionpanel';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import PageHeader from '../../components/PageHeader.vue';
import { usePwa } from '../../composables/usePwa';

const props = defineProps({ roles: Array, creates: Array, isDeveloper: Boolean });
const { t } = useI18n();
const user = computed(() => usePage().props.auth.user);
const { canInstall, install } = usePwa();

// id, icon, number of steps, has tip, minimum role level that uses the feature
const sections = [
    { id: 'start', icon: 'pi-compass', n: 4, tip: true },
    { id: 'roles', icon: 'pi-id-card', custom: true },
    { id: 'dashboard', icon: 'pi-home', n: 3, tip: true },
    { id: 'members', icon: 'pi-users', n: 8, tip: true },
    { id: 'filter', icon: 'pi-sliders-h', n: 5 },
    { id: 'export', icon: 'pi-download', n: 4, tip: true },
    { id: 'archive', icon: 'pi-folder-open', n: 4, tip: true, role: 2 },
    { id: 'master', icon: 'pi-sitemap', n: 4, role: 2 },
    { id: 'users', icon: 'pi-shield', n: 4, tip: true, role: 2 },
    { id: 'settings', icon: 'pi-cog', n: 4 },
    { id: 'pwa', icon: 'pi-mobile', n: 3, tip: true },
    { id: 'faq', icon: 'pi-question-circle', faq: 6 },
];

const roleLabel = (v) => props.roles.find((r) => r.value === v)?.label ?? '';
const sev = { 0: 'secondary', 1: 'info', 2: 'warn', 3: 'danger' };
const roleIcon = { 0: 'pi-ban', 1: 'pi-pencil', 2: 'pi-shield', 3: 'pi-code' };
const roleKey = { 0: 'inactive', 1: 'admin', 2: 'super', 3: 'developer' };

// **bold** markers inside messages
const fmt = (s) => String(s).split('**').map((text, i) => ({ text, bold: i % 2 === 1 }));

// feature → minimum role level (kept in sync with the route middleware)
const access = computed(() => [
    { key: 'view', min: 1 }, { key: 'edit', min: 1 }, { key: 'export', min: 1 },
    { key: 'archive', min: 2 }, { key: 'master', min: 2 }, { key: 'users', min: 2 }, { key: 'createAdmin', min: 2 },
    ...(props.isDeveloper ? [{ key: 'createDev', min: 3 }] : []), // Developer-level information is only shown to Developers
]);
const hierarchy = computed(() => [...props.roles].sort((a, b) => b.value - a.value)); // highest first
const rules = computed(() => (props.isDeveloper ? [1, 2, 3, 4, 5] : [2, 3, 4, 5]));
const accessRoles = computed(() => props.roles.filter((r) => r.value >= 1));

// ---- scroll-spy ----
const active = ref('start');
let io;
onMounted(() => {
    io = new IntersectionObserver(
        (entries) => entries.forEach((e) => e.isIntersecting && (active.value = e.target.id.replace('g-', ''))),
        { rootMargin: '-25% 0px -65% 0px' },
    );
    sections.forEach((s) => document.getElementById(`g-${s.id}`) && io.observe(document.getElementById(`g-${s.id}`)));
});
onBeforeUnmount(() => io?.disconnect());
const go = async (id) => {
    active.value = id;
    await nextTick();
    document.getElementById(`g-${id}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};
</script>

<template>
    <Head :title="$t('guide.title')" />
    <PageHeader :title="$t('guide.title')" :subtitle="$t('guide.subtitle')">
        <template #actions>
            <Tag icon="pi pi-id-card" severity="warn" :value="`${$t('guide.yourRole')}: ${user.role_label}`" />
        </template>
    </PageHeader>

    <!-- mobile / tablet: chip bar -->
    <div class="sticky top-14 z-10 -mx-3 mb-4 overflow-x-auto px-3 py-2 backdrop-blur sm:-mx-6 sm:px-6 lg:hidden" style="background: color-mix(in srgb, var(--app-bg), transparent 10%)">
        <div class="flex w-max gap-2">
            <button
                v-for="s in sections" :key="s.id" type="button"
                class="flex items-center gap-1.5 whitespace-nowrap rounded-full border px-3 py-1.5 text-sm hairline"
                :style="active === s.id ? 'background: var(--p-primary-color); color: var(--p-primary-contrast-color); border-color: transparent' : 'background: var(--app-card)'"
                @click="go(s.id)"
            ><i class="pi text-xs" :class="s.icon" />{{ $t(`guide.${s.id}.title`) }}</button>
        </div>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        <!-- desktop: table of contents -->
        <aside class="sticky top-20 hidden lg:block">
            <nav class="surface p-2" :aria-label="$t('guide.onThisPage')">
                <p class="muted px-3 pb-1 pt-2 text-xs font-medium">{{ $t('guide.onThisPage') }}</p>
                <button
                    v-for="s in sections" :key="s.id" type="button"
                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm transition"
                    :class="active === s.id ? 'font-semibold' : 'muted hover:bg-black/5 dark:hover:bg-white/5'"
                    :style="active === s.id ? 'background: var(--p-highlight-background); color: var(--p-primary-color)' : ''"
                    @click="go(s.id)"
                ><i class="pi text-sm" :class="s.icon" />{{ $t(`guide.${s.id}.title`) }}</button>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-col gap-5">
            <section v-for="(s, idx) in sections" :id="`g-${s.id}`" :key="s.id" class="surface scroll-mt-32 p-4 sm:p-6 lg:scroll-mt-20">
                <header class="mb-1 flex flex-wrap items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" style="background: var(--p-highlight-background); color: var(--p-primary-color)"><i class="pi text-lg" :class="s.icon" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="muted text-xs font-medium">{{ String(idx + 1).padStart(2, '0') }}</p>
                        <h2 class="text-lg font-semibold tracking-tight">{{ $t(`guide.${s.id}.title`) }}</h2>
                    </div>
                    <Tag v-if="s.role" icon="pi pi-lock" severity="warn" :value="$t('guide.forRole', { role: roleLabel(s.role) })" />
                </header>
                <p v-if="!s.faq" class="muted mb-4 mt-2 text-sm">{{ $t(`guide.${s.id}.intro`) }}</p>

                <!-- numbered steps -->
                <ol v-if="s.n" class="flex flex-col gap-3">
                    <li v-for="i in s.n" :key="i" class="flex gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold" style="background: var(--p-primary-color); color: var(--p-primary-contrast-color)">{{ i }}</span>
                        <p class="min-w-0 text-sm leading-relaxed">
                            <template v-for="(p, k) in fmt($t(`guide.${s.id}.s${i}`))" :key="k"><b v-if="p.bold" class="font-semibold">{{ p.text }}</b><template v-else>{{ p.text }}</template></template>
                        </p>
                    </li>
                </ol>

                <div v-if="s.id === 'pwa' && canInstall" class="mt-4"><Button icon="pi pi-download" :label="$t('guide.pwa.installNow')" @click="install" /></div>

                <!-- roles & permissions -->
                <template v-if="s.id === 'roles'">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <article v-for="r in hierarchy" :key="r.value" class="rounded-xl border p-4 hairline" :style="user.role === r.value ? 'border-color: var(--p-primary-color); background: var(--p-highlight-background)' : 'background: var(--app-bg)'">
                            <div class="mb-1.5 flex items-center gap-2">
                                <i class="pi" :class="roleIcon[r.value]" />
                                <span class="font-semibold">{{ r.label }}</span>
                                <Tag v-if="user.role === r.value" :value="$t('guide.you')" :severity="sev[r.value]" class="ml-auto" />
                            </div>
                            <p class="muted text-sm leading-relaxed">{{ $t(`guide.roles.card.${roleKey[r.value]}`) }}</p>
                        </article>
                    </div>

                    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ $t('guide.roles.hierarchyTitle') }}</h3>
                    <ol class="flex flex-wrap items-center gap-2 text-sm">
                        <template v-for="(r, i) in hierarchy" :key="r.value">
                            <li class="flex items-center gap-2 rounded-full border px-3.5 py-1.5 hairline" :style="user.role === r.value ? 'border-color: var(--p-primary-color); background: var(--p-highlight-background)' : 'background: var(--app-card)'">
                                <i class="pi text-xs" :class="roleIcon[r.value]" /><span class="font-medium">{{ r.label }}</span>
                            </li>
                            <i v-if="i < hierarchy.length - 1" class="pi pi-angle-right muted text-xs" />
                        </template>
                    </ol>
                    <p class="muted mt-2 text-xs">{{ $t('guide.roles.hierarchyHint') }}<template v-if="isDeveloper"> {{ $t('guide.roles.hierarchyHintDev') }}</template></p>

                    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ $t('guide.roles.accessTitle') }}</h3>
                    <div class="overflow-x-auto rounded-xl border hairline">
                        <table class="w-full min-w-[34rem] text-sm">
                            <thead><tr class="muted text-left text-xs"><th class="p-3 font-medium" />
                                <th v-for="r in accessRoles" :key="r.value" class="p-3 text-center font-medium">{{ r.label }}</th></tr></thead>
                            <tbody>
                                <tr v-for="a in access" :key="a.key" class="border-t hairline">
                                    <td class="p-3">{{ $t(`guide.roles.row.${a.key}`) }}</td>
                                    <td v-for="r in accessRoles" :key="r.value" class="p-3 text-center">
                                        <i v-if="r.value >= a.min" class="pi pi-check-circle text-emerald-600" :aria-label="$t('common.yes')" />
                                        <i v-else class="pi pi-minus muted opacity-50" :aria-label="$t('common.no')" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h3 class="mb-1 mt-6 text-sm font-semibold">{{ $t('guide.roles.createTitle') }}</h3>
                    <p class="muted mb-2 text-xs">{{ $t('guide.roles.createHint') }}</p>
                    <div class="overflow-x-auto rounded-xl border hairline">
                        <table class="w-full min-w-[34rem] text-sm">
                            <thead><tr class="muted text-xs"><th class="p-3 text-left font-medium">{{ $t('guide.roles.creator') }}</th>
                                <th v-for="r in roles" :key="r.value" class="p-3 text-center font-medium">{{ r.label }}</th></tr></thead>
                            <tbody>
                                <tr v-for="c in creates" :key="c.role" class="border-t hairline">
                                    <td class="p-3 font-medium">{{ roleLabel(c.role) }}</td>
                                    <template v-if="c.creates.length">
                                        <td v-for="r in roles" :key="r.value" class="p-3 text-center">
                                            <i v-if="c.creates.includes(r.value)" class="pi pi-check-circle text-emerald-600" />
                                            <i v-else class="pi pi-times-circle text-red-500/70" />
                                        </td>
                                    </template>
                                    <td v-else :colspan="roles.length" class="muted p-3 text-center text-xs">{{ $t('guide.roles.none') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <ul class="mt-4 flex flex-col gap-2 text-sm">
                        <li v-for="i in rules" :key="i" class="flex gap-2.5"><i class="pi pi-info-circle mt-0.5" style="color: var(--p-primary-color)" />
                            <span><template v-for="(p, k) in fmt($t(`guide.roles.r${i}`))" :key="k"><b v-if="p.bold" class="font-semibold">{{ p.text }}</b><template v-else>{{ p.text }}</template></template></span></li>
                    </ul>
                </template>

                <!-- FAQ -->
                <Accordion v-if="s.faq" class="mt-3">
                    <AccordionPanel v-for="i in s.faq" :key="i" :value="String(i)">
                        <AccordionHeader>{{ $t(`guide.faq.q${i}`) }}</AccordionHeader>
                        <AccordionContent><p class="text-sm leading-relaxed">{{ $t(`guide.faq.a${i}`) }}</p></AccordionContent>
                    </AccordionPanel>
                </Accordion>

                <!-- tip -->
                <div v-if="s.tip" class="mt-5 flex gap-3 rounded-xl p-3.5 text-sm" style="background: var(--p-highlight-background)">
                    <i class="pi pi-lightbulb mt-0.5" style="color: var(--p-primary-color)" />
                    <p class="leading-relaxed"><b class="font-semibold">{{ $t('guide.tip') }}:</b>
                        <template v-for="(p, k) in fmt($t(`guide.${s.id}.tip`))" :key="k"> <b v-if="p.bold" class="font-semibold">{{ p.text }}</b><template v-else>{{ p.text }}</template></template></p>
                </div>
            </section>
        </div>
    </div>
</template>
