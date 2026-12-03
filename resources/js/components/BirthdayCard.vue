<script setup>
/* Dashboard card "Hari ulang tahun umat 5 hari ke depan": one day at a time, paginated, loaded on its own.
 *
 * - The first payload (today, page 1, plus the counts of every selectable day for the strip) arrives with the dashboard.
 * - Everything after that is fetched from /dashboard/birthdays, so the rest of the dashboard is never reloaded.
 * - The card keeps a fixed height (strip, header, 5 rows, footer): switching day/page, loading, empty and error
 *   states all happen inside the same box, so nothing below it jumps. */
import { router } from '@inertiajs/vue3';
import Avatar from 'primevue/avatar';
import Button from 'primevue/button';
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { fmtDate, fromYmd, intlLocale, waLink } from '../lib';

const props = defineProps({ initial: { type: Object, required: true } });
const { t, locale } = useI18n();

const CACHE_MS = 60_000; // revisiting a day/page within a minute is instant
const days = ref([]); // [{ date, count }]: today + the next 4 days = the 5 tabs
const view = ref({ date: '', in_days: 0, page: 1, per_page: 5, total: 0, last_page: 1, items: [] }); // what the list shows
const target = reactive({ date: '', page: 1 }); // what was asked for (the chip highlights this immediately)
const loading = ref(false);
const failed = ref(false);
const chipEls = new Map();
const cache = new Map();
let controller = null;
let seq = 0;

function reset(initial) {
    controller?.abort();
    seq++;
    cache.clear();
    const { days: dayList, ...first } = initial;
    days.value = dayList;
    view.value = first;
    target.date = first.date;
    target.page = first.page;
    loading.value = false;
    failed.value = false;
    cache.set(`${first.date}|${first.page}`, { at: Date.now(), data: first });
}
reset(props.initial);
watch(() => props.initial, reset); // the dashboard itself was visited/reloaded

async function load(date, page = 1) {
    target.date = date;
    target.page = page;
    failed.value = false;

    const hit = cache.get(`${date}|${page}`);
    if (hit && Date.now() - hit.at < CACHE_MS) {
        controller?.abort();
        seq++;
        loading.value = false;
        view.value = hit.data;
        return;
    }

    controller?.abort(); // only the latest request may update the card
    controller = new AbortController();
    const mine = ++seq;
    loading.value = true;
    try {
        const res = await fetch(`/dashboard/birthdays?${new URLSearchParams({ date, page })}`, {
            signal: controller.signal,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (res.redirected || res.status === 401 || res.status === 419) {
            window.location.reload(); // session expired: let the server send us to the login page
            return;
        }
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        if (mine !== seq) return;
        cache.set(`${data.date}|${data.page}`, { at: Date.now(), data });
        view.value = data;
        target.date = data.date;
        target.page = data.page;
    } catch (e) {
        if (e.name === 'AbortError') return;
        if (mine === seq) failed.value = true;
    } finally {
        if (mine === seq) loading.value = false;
    }
}

onBeforeUnmount(() => controller?.abort());

// ---------- days ----------
const idx = computed(() => days.value.findIndex((d) => d.date === target.date));
const current = computed(() => days.value[idx.value] ?? null);
const loc = computed(() => intlLocale(locale.value));
const fWeekShort = computed(() => new Intl.DateTimeFormat(loc.value, { weekday: 'short' }));
const fWeekLong = computed(() => new Intl.DateTimeFormat(loc.value, { weekday: 'long' }));
const fFull = computed(() => new Intl.DateTimeFormat(loc.value, { day: 'numeric', month: 'long', year: 'numeric' }));

const chips = computed(() =>
    days.value.map((d, i) => ({
        ...d,
        today: i === 0,
        num: Number(d.date.slice(8, 10)),
        dow: fWeekShort.value.format(fromYmd(d.date)),
        label: t('dashboard.bdayDayLabel', {
            date: fmtDate(d.date, locale.value, { weekday: 'long', day: 'numeric', month: 'long' }),
            n: d.count,
        }),
    })),
);
const upperFirst = (s) => s.charAt(0).toLocaleUpperCase(loc.value) + s.slice(1); // "jumat" -> "Jumat" (not "Hari Ini")
const title = computed(() =>
    idx.value === 0 ? t('dashboard.today') : idx.value === 1 ? t('dashboard.tomorrow') : upperFirst(fWeekLong.value.format(fromYmd(target.date))),
);
const subtitle = computed(() => `${fFull.value.format(fromYmd(target.date))} · ${t('dashboard.bdayCount', { n: current.value?.count ?? 0 })}`);

function pick(date) {
    if (date !== target.date) load(date, 1);
}
function step(delta, focus = false) {
    const next = days.value[idx.value + delta];
    if (!next) return;
    pick(next.date);
    if (focus) nextTick(() => chipEls.get(next.date)?.focus({ preventScroll: true }));
}

// ---------- pages ----------
const canPrev = computed(() => !loading.value && view.value.page > 1);
const canNext = computed(() => !loading.value && view.value.page < view.value.last_page);
const turn = (delta) => load(view.value.date, view.value.page + delta);
const range = computed(() => {
    const v = view.value;
    if (!v.total) return '';
    const from = (v.page - 1) * v.per_page + 1;
    return t('dashboard.bdayRange', { from, to: from + v.items.length - 1, total: v.total });
});

const open = (id) => router.visit(`/members?view=${id}`);
const chipStyle = (c) =>
    c.date === target.date ? { background: 'var(--p-primary-color)', color: 'var(--p-primary-contrast-color, #fff)', borderColor: 'transparent' } : null;
</script>

<template>
    <section class="surface flex min-w-0 flex-col p-4 sm:p-5">
        <!-- text-balance: on a phone a long title breaks into two even lines instead of leaving one orphan word -->
        <h2 class="mb-3 text-balance font-semibold leading-snug">{{ $t('dashboard.birthdays') }}</h2>

        <!-- the 5 day tabs (today + the next 4); the small number is how many birthdays that day -->
        <div
            role="tablist"
            :aria-label="$t('dashboard.birthdays')"
            class="grid gap-1.5 sm:gap-2"
            :style="{ gridTemplateColumns: `repeat(${chips.length}, minmax(0, 1fr))` }"
            @keydown.left.prevent="step(-1, true)"
            @keydown.right.prevent="step(1, true)"
        >
            <button
                v-for="c in chips"
                :key="c.date"
                :ref="(el) => (el ? chipEls.set(c.date, el) : chipEls.delete(c.date))"
                type="button"
                role="tab"
                :id="`bday-tab-${c.date}`"
                aria-controls="bday-panel"
                :tabindex="c.date === target.date ? 0 : -1"
                :aria-selected="c.date === target.date"
                :aria-label="c.label"
                class="flex h-[4.5rem] min-w-0 flex-col items-center justify-center gap-1 rounded-xl border transition-colors"
                :class="c.date === target.date ? '' : c.today ? 'hairline border-[var(--p-primary-color)] hover:bg-black/5 dark:hover:bg-white/5' : 'hairline hover:bg-black/5 dark:hover:bg-white/5'"
                :style="chipStyle(c)"
                @click="pick(c.date)"
            >
                <span class="max-w-full truncate text-[10px] font-medium uppercase leading-none tracking-wide opacity-75">{{ c.dow }}</span>
                <span class="text-base font-semibold leading-none">{{ c.num }}</span>
                <span
                    class="flex h-4 min-w-[1rem] items-center justify-center rounded-full px-1 text-[10px] font-semibold leading-none"
                    :style="c.count ? (c.date === target.date ? { background: 'rgb(255 255 255 / 0.28)' } : { background: 'color-mix(in srgb, var(--p-primary-color) 18%, transparent)', color: 'var(--p-primary-color)' }) : null"
                >{{ c.count > 9 ? '9+' : c.count || '' }}</span>
            </button>
        </div>

        <!-- the selected day -->
        <div class="mt-3 flex h-11 flex-col justify-center" aria-live="polite">
            <div class="truncate text-sm font-semibold leading-tight">{{ title }}</div>
            <div class="muted truncate text-xs leading-tight">{{ subtitle }}</div>
        </div>

        <!-- list: fixed height = 5 rows, so every state fits the same box -->
        <div id="bday-panel" role="tabpanel" :aria-labelledby="`bday-tab-${target.date}`" class="relative mt-1 h-[19.5rem]" :aria-busy="loading">
            <ul v-if="view.items.length && !failed" class="divide-y hairline transition-opacity" :class="loading ? 'opacity-50' : ''">
                <li v-for="b in view.items" :key="b.id" class="flex h-[3.75rem] items-center gap-2">
                    <!-- the whole left part of the row is the tap target (not just the two text lines) -->
                    <button type="button" class="flex h-full min-w-0 flex-1 items-center gap-3 rounded-lg text-left transition-colors active:bg-black/5 dark:active:bg-white/5" @click="open(b.id)">
                        <Avatar :label="b.nama_umat.charAt(0)" shape="circle" class="shrink-0 !h-10 !w-10" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium">{{ b.nama_umat }} <span v-if="b.mandarin" class="muted">{{ b.mandarin }}</span></span>
                            <span class="muted block truncate text-xs">{{ $t('dashboard.turns', { n: b.turns }) }}</span>
                        </span>
                    </button>
                    <!-- fixed slot: rows without a phone number keep the same layout -->
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center">
                        <a
                            v-if="waLink(b.hp)"
                            :href="waLink(b.hp, $t('dashboard.waGreeting', { name: b.nama_umat }))"
                            target="_blank"
                            rel="noopener"
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-600 transition hover:bg-emerald-500/25 dark:text-emerald-400"
                            :title="$t('dashboard.sendWa')"
                            :aria-label="`${$t('dashboard.sendWa')}: ${b.nama_umat}`"
                        ><i class="pi pi-whatsapp" /></a>
                    </span>
                </li>
            </ul>
            <div v-else-if="failed" class="absolute inset-0 flex flex-col items-center justify-center gap-3 px-4 text-center">
                <i class="pi pi-exclamation-circle muted text-2xl" />
                <p class="muted text-sm">{{ $t('dashboard.bdayError') }}</p>
                <Button :label="$t('dashboard.bdayRetry')" icon="pi pi-refresh" size="small" severity="secondary" outlined @click="load(target.date, target.page)" />
            </div>
            <div v-else class="absolute inset-0 flex flex-col items-center justify-center gap-2 px-4 text-center transition-opacity" :class="loading ? 'opacity-50' : ''">
                <i class="pi pi-gift muted text-2xl" />
                <p class="muted text-sm">{{ $t('dashboard.bdayEmpty') }}</p>
            </div>
        </div>

        <!-- pager: always rendered, so the card never changes height -->
        <div class="mt-auto flex h-11 items-center justify-between gap-2 border-t pt-1 hairline">
            <span class="muted truncate text-xs">{{ range }}</span>
            <div class="flex shrink-0 gap-1">
                <Button icon="pi pi-angle-left" text rounded severity="secondary" class="!h-10 !w-10" :disabled="!canPrev" :aria-label="$t('dashboard.bdayPrevPage')" @click="turn(-1)" />
                <Button icon="pi pi-angle-right" text rounded severity="secondary" class="!h-10 !w-10" :disabled="!canNext" :aria-label="$t('dashboard.bdayNextPage')" @click="turn(1)" />
            </div>
        </div>
    </section>
</template>
