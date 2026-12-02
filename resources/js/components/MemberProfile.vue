<script setup>
import { Link } from '@inertiajs/vue3';
import Button from 'primevue/button';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { fmtDate, waLink } from '../lib';
import LotusIcon from './LotusIcon.vue';
import LotusScene from './LotusScene.vue';
import MapPreview from './MapPreview.vue';

/** Member profile card used on every screen size (dialog on desktop, side sheet on tablet/phone). */
const props = defineProps({ m: Object, canEdit: Boolean });
const emit = defineEmits(['close', 'delete']);
const { t, locale } = useI18n();

const d = (s) => (s ? fmtDate(s, locale.value, { day: 'numeric', month: 'long', year: 'numeric' }) : '');
const tone = {
    active: { bg: 'rgb(34 197 94 / 0.14)', fg: '#16a34a' },
    inactive: { bg: 'rgb(100 116 139 / 0.16)', fg: '#64748b' },
    moved: { bg: 'rgb(14 165 233 / 0.14)', fg: '#0284c7' },
    deceased: { bg: 'rgb(71 85 105 / 0.2)', fg: '#475569' },
};

// ---- contact actions (only when the data exists) ----
const dial = (v) => String(v ?? '').replace(/[^\d+]/g, '');
const wa = computed(() => waLink(props.m.hp));
const callNumber = computed(() => dial(props.m.hp) || dial(props.m.telp) || null);
const mail = computed(() => (props.m.email ? `mailto:${props.m.email}` : null));
const hasCoords = computed(() => props.m.latitude !== null && props.m.latitude !== undefined && props.m.longitude !== null && props.m.longitude !== undefined);
const pin = computed(() => `${props.m.latitude},${props.m.longitude}`);
const directions = computed(() => `https://www.google.com/maps/dir/?api=1&destination=${pin.value}`);
const maps = computed(() => (hasCoords.value ? `https://www.google.com/maps/search/?api=1&query=${pin.value}` : props.m.alamat
    ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent([String(props.m.alamat).replace(/\s+/g, ' '), props.m.kota].filter(Boolean).join(', '))}`
    : null));
const quick = computed(() => [
    callNumber.value && { href: `tel:${callNumber.value}`, icon: 'pi-phone', label: t('member.call'), style: 'background:var(--t1);color:#fff' },
    mail.value && { href: mail.value, icon: 'pi-envelope', label: t('member.sendEmail'), style: 'background:var(--app-card);color:var(--t1);border:1px solid var(--app-line)' },
].filter(Boolean));

const facts = computed(() => [
    { icon: 'pi-calendar', tone: 'teal', label: t('fields.tglLahir'), value: d(props.m.tgl_lahir) || '—', sub: props.m.umur !== null ? t('member.years', { n: props.m.umur }) : '' },
    { icon: 'pi-user', tone: 'teal', label: t('fields.gender'), value: props.m.gender ? t(`gender.${props.m.gender}`) : '—', sub: props.m.chienkhun ? `${t('member.chienkhun').replace(/\s*\(.*\)/, '')} · ${props.m.chienkhun}` : '' },
    { icon: 'pi-home', tone: 'orange', label: t('fields.vihara'), value: props.m.vihara || '—', sub: [props.m.kota, props.m.group].filter(Boolean).join(' · ') },
    { icon: 'pi-id-card', tone: 'orange', label: t('fields.pandita'), value: props.m.pandita || '—', sub: '' },
]);

const full = computed(() => [
    { icon: 'pi-user', label: t('fields.namaUmat'), value: props.m.nama_umat },
    { icon: 'pi-language', label: t('fields.mandarin'), value: props.m.mandarin },
    { icon: 'pi-tag', label: t('fields.namaAlias'), value: props.m.nama_alias },
    { icon: 'pi-hashtag', label: 'ID', value: props.m.id },
    { icon: 'pi-map-marker', label: t('fields.kota'), value: props.m.kota },
    { icon: 'pi-sitemap', label: t('fields.group'), value: props.m.group },
    { icon: 'pi-building-columns', label: t('fields.vihara'), value: props.m.vihara },
    { icon: 'pi-id-card', label: t('fields.pandita'), value: props.m.pandita },
]);
</script>

<template>
    <div class="profile relative overflow-hidden">
        <!-- soft leaves, top right -->
        <svg class="pointer-events-none absolute -right-6 -top-4 hidden w-56 opacity-60 sm:block" viewBox="0 0 200 140" fill="none" aria-hidden="true">
            <path d="M200 10C150 10 110 40 100 90C150 90 190 60 200 10Z" fill="#cfe9dc" /><path d="M200 60C165 55 130 80 125 125C165 125 195 100 200 60Z" fill="#b9dfca" opacity=".8" />
        </svg>

        <div class="relative px-4 pb-6 pt-5 sm:px-8 sm:pt-7">
            <!-- header -->
            <header class="flex flex-wrap items-start gap-x-5 gap-y-3">
                <div class="flex shrink-0 items-center gap-2.5">
                    <a v-if="wa" :href="wa" target="_blank" rel="noopener" class="wabtn" :title="$t('member.whatsapp')" :aria-label="$t('member.whatsapp')"><i class="pi pi-whatsapp" /></a>
                    <span class="avatar">{{ m.chienkhun || m.nama_umat.charAt(0) }}</span>
                </div>
                <div class="min-w-0 flex-1 basis-52">
                    <h2 class="name">{{ m.nama_umat }}</h2>
                    <p v-if="m.mandarin || m.nama_alias" class="muted mt-0.5 text-sm"><span lang="zh-TW">{{ m.mandarin }}</span><span v-if="m.nama_alias"> {{ m.mandarin ? '·' : '' }} “{{ m.nama_alias }}”</span></p>
                    <div class="mt-2.5 flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold" :style="`background:${(tone[m.status] ?? tone.inactive).bg};color:${(tone[m.status] ?? tone.inactive).fg}`">
                            <span class="h-2 w-2 rounded-full" style="background: currentColor" />{{ $t(`status.${m.status}`) }}
                        </span>
                        <span class="muted border-l pl-3 text-sm hairline">ID {{ m.id }}</span>
                    </div>
                </div>
                <div class="ml-auto flex items-center gap-2">
                    <Link v-if="canEdit" :href="`/members/${m.id}/edit`">
                        <Button icon="pi pi-pencil" rounded :title="$t('common.edit')" :aria-label="$t('common.edit')" style="background: var(--t1); border-color: var(--t1)" />
                    </Link>
                    <Button v-if="canEdit" icon="pi pi-trash" rounded severity="danger" outlined class="!bg-[var(--app-card)]" :aria-label="$t('common.delete')" @click="emit('delete', m)" />
                    <Button icon="pi pi-times" rounded severity="secondary" outlined class="!bg-[var(--app-card)]" :aria-label="$t('common.close')" @click="emit('close')" />
                </div>
            </header>

            <!-- quick actions: phones & tablets -->
            <div v-if="quick.length" class="mt-4 flex flex-wrap gap-2 lg:hidden">
                <a v-for="q in quick" :key="q.label" :href="q.href" :target="q.blank ? '_blank' : undefined" rel="noopener" class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold shadow-sm" :style="q.style">
                    <i class="pi" :class="q.icon" />{{ q.label }}
                </a>
            </div>

            <!-- quick facts -->
            <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div v-for="f in facts" :key="f.label" class="pcard flex items-center gap-3 p-3.5">
                    <span class="tile" :class="{ orange: f.tone === 'orange' }"><i class="pi" :class="f.icon" /></span>
                    <div class="min-w-0">
                        <p class="muted text-xs">{{ f.label }}</p>
                        <p class="text-sm font-bold leading-snug sm:text-[0.95rem]">{{ f.value }}</p>
                        <p v-if="f.sub" class="muted text-xs">{{ f.sub }}</p>
                    </div>
                </div>
            </div>

            <!-- history + contact -->
            <div class="mt-5 grid gap-5 lg:grid-cols-[1.45fr_1fr]">
                <section class="pcard relative overflow-hidden">
                    <header class="band">
                        <LotusIcon class="shrink-0 text-[2rem]" style="color: #f6c453" />
                        <div class="min-w-0"><h3 class="band-title">{{ $t('member.history') }}</h3><p class="band-sub">{{ $t('member.historySub') }}</p></div>
                    </header>
                    <LotusScene class="pointer-events-none absolute bottom-0 right-0 hidden w-[19rem] md:block" />
                    <ol class="relative p-5 sm:p-6">
                        <li class="relative flex gap-4 pb-7">
                            <span class="absolute left-[19px] top-11 bottom-0 w-0.5" style="background: linear-gradient(var(--orange), var(--app-line))" />
                            <span class="step done"><i class="pi pi-star-fill" /></span>
                            <div class="min-w-0 pt-0.5">
                                <p class="muted text-sm">{{ $t('fields.tglMohonTao') }}</p>
                                <p v-if="m.tgl_mohonTao" class="text-xl font-bold">{{ d(m.tgl_mohonTao) }}</p>
                                <p v-else class="muted text-sm italic">{{ $t('member.notYet') }}</p>
                                <p v-if="m.tgl_mohonTao && m.lunar_tao" lang="zh-TW" class="mt-2 inline-flex items-center gap-2 rounded-xl px-3 py-1.5 text-sm" style="background: var(--osoft); color: #b45309"><i class="pi pi-calendar text-xs" />{{ m.lunar_tao }}</p>
                            </div>
                        </li>
                        <li class="relative flex gap-4 pb-7">
                            <span class="absolute left-[19px] top-11 bottom-0 w-0.5" style="background: var(--app-line)" />
                            <span class="step" :class="{ done2: m.tgl_sd3h }"><i class="pi pi-book" /></span>
                            <div class="min-w-0 pt-0.5">
                                <p class="text-sm font-medium">{{ $t('member.sd3h') }}</p>
                                <p v-if="m.tgl_sd3h" class="text-base font-bold">{{ d(m.tgl_sd3h) }}</p>
                                <p v-else class="muted text-sm italic">{{ $t('member.notYet') }}</p>
                            </div>
                        </li>
                        <li class="relative flex gap-4">
                            <span class="step" :class="{ done3: m.tgl_vtotal }"><i class="pi pi-leaf" /></span>
                            <div class="min-w-0 pt-0.5">
                                <p class="text-sm font-medium">{{ $t('member.vegetarian') }}</p>
                                <p v-if="m.tgl_vtotal" class="text-base font-bold">{{ d(m.tgl_vtotal) }}</p>
                                <p v-else class="muted text-sm italic">{{ $t('member.notYet') }}</p>
                            </div>
                        </li>
                        <li v-if="m.keterangan" class="relative mt-6 max-w-md rounded-xl p-3 text-sm" style="background: var(--tsoft)">
                            <p class="muted mb-0.5 text-xs">{{ $t('fields.keterangan') }}</p><p class="whitespace-pre-line leading-relaxed">{{ m.keterangan }}</p>
                        </li>
                    </ol>
                </section>

                <section class="pcard overflow-hidden">
                    <header class="band">
                        <span class="band-ico"><i class="pi pi-phone" /></span>
                        <h3 class="band-title flex-1">{{ $t('member.contactAddress') }}</h3>
                        <Link v-if="canEdit" :href="`/members/${m.id}/edit`" :title="$t('common.edit')" :aria-label="$t('common.edit')"><span class="band-btn icon"><i class="pi pi-pencil text-xs" /></span></Link>
                    </header>
                    <div class="flex flex-col p-5">
                        <div class="crow">
                            <span class="tile"><i class="pi pi-mobile" /></span>
                            <div class="min-w-0 flex-1"><p class="muted text-sm">{{ $t('fields.hp') }}</p><p class="text-lg font-bold">{{ m.hp || '—' }}</p></div>
                            <div v-if="m.hp" class="flex shrink-0 gap-1">
                                <a v-if="wa" :href="wa" target="_blank" rel="noopener" class="act" style="color:#16a34a" :title="$t('member.whatsapp')" :aria-label="$t('member.whatsapp')"><i class="pi pi-whatsapp text-lg" /></a>
                                <a :href="`tel:${dial(m.hp)}`" class="act" :title="$t('member.call')" :aria-label="$t('member.call')"><i class="pi pi-phone text-lg" /></a>
                            </div>
                        </div>
                        <div class="crow">
                            <span class="tile"><i class="pi pi-phone" /></span>
                            <div class="min-w-0 flex-1"><p class="muted text-sm">{{ $t('fields.telp') }}</p><p class="font-semibold">{{ m.telp || '—' }}</p></div>
                            <a v-if="m.telp" :href="`tel:${dial(m.telp)}`" class="act" :title="$t('member.call')" :aria-label="$t('member.call')"><i class="pi pi-phone text-lg" /></a>
                        </div>
                        <div class="crow">
                            <span class="tile"><i class="pi pi-envelope" /></span>
                            <div class="min-w-0 flex-1"><p class="muted text-sm">{{ $t('fields.email') }}</p><p class="break-all font-semibold">{{ m.email || '—' }}</p></div>
                            <a v-if="mail" :href="mail" class="act" :title="$t('member.sendEmail')" :aria-label="$t('member.sendEmail')"><i class="pi pi-send text-lg" /></a>
                        </div>
                        <div class="crow last">
                            <span class="tile"><i class="pi pi-map-marker" /></span>
                            <div class="min-w-0 flex-1"><p class="muted text-sm">{{ $t('fields.alamat') }}</p><p class="whitespace-pre-line font-semibold leading-snug">{{ m.alamat || '—' }}</p></div>
                        </div>
                        <div v-if="hasCoords" class="mapcard live">
                            <MapPreview :lat="m.latitude" :lng="m.longitude" />
                            <a :href="maps" target="_blank" rel="noopener" class="absolute inset-0 z-[500]" :aria-label="$t('member.viewMap')" />
                            <span class="mapbtn"><i class="pi pi-map-marker text-xs" />{{ $t('member.viewMap') }}</span>
                            <a :href="directions" target="_blank" rel="noopener" class="mapbtn left z-[600]"><i class="pi pi-directions text-xs" />{{ $t('member.directions') }}</a>
                        </div>
                        <a v-else-if="maps" :href="maps" target="_blank" rel="noopener" class="mapcard" :aria-label="$t('member.viewMap')">
                            <svg viewBox="0 0 300 80" preserveAspectRatio="xMidYMid slice" class="absolute inset-0 h-full w-full" aria-hidden="true">
                                <rect width="300" height="80" fill="#eef1ec" /><path d="M0 50L120 10L300 62" stroke="#f6e7a6" stroke-width="9" fill="none" /><path d="M40 0L90 80M170 0L215 80M250 0L300 40" stroke="#fff" stroke-width="6" fill="none" /><path d="M0 28H300M0 66H300" stroke="#fff" stroke-width="4" fill="none" /><rect x="205" y="8" width="52" height="30" fill="#d6ecd0" rx="4" />
                            </svg>
                            <i class="pi pi-map-marker absolute left-[46%] top-3 text-2xl" style="color:#ef4444" />
                            <span class="mapbtn"><i class="pi pi-map-marker text-xs" />{{ $t('member.viewMap') }}</span>
                        </a>
                    </div>
                </section>
            </div>

            <!-- full info + guides -->
            <div class="mt-5 grid gap-5 lg:grid-cols-[1.45fr_1fr]">
                <section class="pcard overflow-hidden">
                    <header class="band"><span class="band-ico"><i class="pi pi-clone" /></span><h3 class="band-title">{{ $t('member.fullInfo') }}</h3></header>
                    <div class="grid gap-x-6 gap-y-4 p-5 sm:grid-cols-2 xl:grid-cols-3">
                        <div v-for="f in full" :key="f.label" class="flex items-start gap-3">
                            <span class="tile sm"><i class="pi" :class="f.icon" /></span>
                            <div class="min-w-0"><p class="muted text-xs">{{ f.label }}</p><p class="break-words text-sm font-semibold leading-snug" :lang="f.label === $t('fields.mandarin') ? 'zh-TW' : undefined">{{ f.value || '—' }}</p></div>
                        </div>
                    </div>
                </section>

                <section class="pcard overflow-hidden">
                    <header class="band"><span class="band-ico"><i class="pi pi-users" /></span><h3 class="band-title">{{ $t('member.guides') }}</h3></header>
                    <dl class="flex flex-col p-5 text-sm">
                        <div class="crow"><span class="tile sm"><i class="pi pi-user" /></span><dt class="muted flex-1">{{ $t('fields.pengajak') }}</dt><dd class="text-right font-semibold">{{ m.pengajak || '—' }}</dd></div>
                        <div class="crow"><span class="tile sm"><i class="pi pi-user" /></span><dt class="muted flex-1">{{ $t('fields.penjamin') }}</dt><dd class="text-right font-semibold">{{ m.penjamin || '—' }}</dd></div>
                        <div class="crow last"><span class="tile sm"><i class="pi pi-building-columns" /></span><dt class="muted flex-1">{{ $t('fields.viharaAsal') }}</dt><dd class="text-right font-semibold">{{ m.vihara_asal || '—' }}</dd></div>
                    </dl>
                </section>
            </div>

            <!-- footer -->
            <footer class="mt-6 flex flex-wrap items-center justify-between gap-x-6 gap-y-2 text-sm">
                <p class="muted flex items-center gap-2"><LotusIcon class="text-2xl" style="color: var(--t1)" />
                    <span>{{ $t('member.createdBy', { name: m.created_by || '—', date: d(m.created_at) || '—' }) }}<template v-if="m.updated_by"> · {{ $t('member.updatedBy', { name: m.updated_by, date: d(m.updated_at) }) }}</template></span></p>
                <p class="hidden items-center gap-3 italic md:flex" style="color: var(--t1)"><span class="h-px w-8" style="background: var(--t1); opacity: 0.4" />{{ $t('member.motto') }}<span class="h-px w-8" style="background: var(--t1); opacity: 0.4" /></p>
            </footer>
        </div>
    </div>
</template>

<style scoped>
.profile {
    --t1: #0f5f66;
    --t2: #1d8087;
    --band1: #0f5f66;
    --band2: #1b7c83;
    --tsoft: rgb(15 95 102 / 0.09);
    --osoft: rgb(245 158 11 / 0.15);
    --orange: #f08a24;
    --name: #0f5f66;
    --shadow: 0 8px 26px rgb(15 95 102 / 0.09);
    background: linear-gradient(135deg, #fff8ee 0%, #f5faf6 55%, #eaf5ef 100%);
}
:global(.app-dark) .profile {
    --t1: #5cc8ce;
    --t2: #2a8f96;
    --band1: #0d4a50;
    --band2: #14646b;
    --tsoft: rgb(92 200 206 / 0.13);
    --osoft: rgb(245 158 11 / 0.16);
    --name: #e8f6f6;
    --shadow: none;
    background: linear-gradient(135deg, #10191b 0%, #0f1517 60%, #0f1a18 100%);
}
.avatar {
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    width: 4.5rem; height: 4.5rem; border-radius: 1.25rem;
    background: var(--app-card); color: var(--orange); font-size: 2.4rem; font-weight: 500; line-height: 1;
    box-shadow: var(--shadow); border: 1px solid var(--app-line);
}
@media (max-width: 639px) {
    .avatar { width: 3.5rem; height: 3.5rem; font-size: 1.9rem; border-radius: 1rem; }
    .wabtn { width: 2.5rem; height: 2.5rem; font-size: 1.2rem; }
}
.name { font-size: clamp(1.4rem, 2.4vw, 2rem); font-weight: 800; line-height: 1.15; letter-spacing: -0.02em; color: var(--name); }
.pcard { background: var(--app-card); border: 1px solid color-mix(in srgb, var(--app-line) 70%, transparent); border-radius: 1.25rem; box-shadow: var(--shadow); }
.band { display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem 1.25rem; color: #fff; background: linear-gradient(90deg, var(--band1), var(--band2)); }
.band-ico { display: flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: 999px; background: rgb(255 255 255 / 0.16); }
.band-title { font-size: 1.05rem; font-weight: 700; line-height: 1.2; }
.band-sub { font-size: 0.78rem; opacity: 0.8; margin-top: 0.1rem; }
.wabtn { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 2.75rem; height: 2.75rem; border-radius: 999px; background: #22c55e; color: #fff; font-size: 1.35rem; box-shadow: 0 6px 16px rgb(34 197 94 / 0.35); transition: transform 0.15s, background 0.15s; }
.wabtn:hover { background: #16a34a; transform: scale(1.06); }
.band-btn.icon { width: 2rem; height: 2rem; padding: 0; justify-content: center; }
.band-btn { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.35rem 0.85rem; border-radius: 999px; font-size: 0.8rem; border: 1px solid rgb(255 255 255 / 0.45); color: #fff; }
.tile { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 2.5rem; height: 2.5rem; border-radius: 0.85rem; background: var(--tsoft); color: var(--t1); font-size: 1.05rem; }
.tile.orange { background: var(--osoft); color: #d97706; }
.tile.sm { width: 2rem; height: 2rem; border-radius: 0.7rem; font-size: 0.85rem; }
.step { position: relative; z-index: 1; display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 2.4rem; height: 2.4rem; border-radius: 999px; border: 1px dashed var(--app-line); background: var(--app-bg); color: var(--app-muted); }
.step.done { border: 0; background: var(--osoft); color: var(--orange); }
.step.done2 { border: 0; background: rgb(14 165 233 / 0.15); color: #0284c7; }
.step.done3 { border: 0; background: rgb(16 185 129 / 0.15); color: #059669; }
.crow { display: flex; align-items: center; gap: 0.85rem; padding: 0.7rem 0; border-bottom: 1px solid var(--app-line); }
.crow.last { border-bottom: 0; }
.act { display: flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: 999px; color: var(--app-muted); transition: background 0.15s; }
.act:hover { background: var(--tsoft); }
.mapcard.live { height: 9rem; }
.mapbtn.left { right: auto; left: 0.6rem; }
.mapbtn { z-index: 600; }
.mapcard { position: relative; display: block; height: 5rem; margin-top: 0.75rem; overflow: hidden; border-radius: 0.9rem; border: 1px solid var(--app-line); }
.mapbtn { position: absolute; right: 0.6rem; bottom: 0.6rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.75rem; border-radius: 999px; font-size: 0.78rem; font-weight: 600; background: #fff; color: #1d2230; box-shadow: 0 2px 8px rgb(0 0 0 / 0.12); }
:global(.app-dark) .mapcard svg { filter: brightness(0.55) saturate(0.7); }
</style>
