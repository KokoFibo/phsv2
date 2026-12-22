<script setup>
import { Link } from '@inertiajs/vue3';
import Menu from 'primevue/menu';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { fmtDate, waLink } from '../lib';
import MapPreview from './MapPreview.vue';

/** Member profile content used inside the desktop/tablet dialog and the mobile sheet. */
const props = defineProps({ m: Object, canEdit: Boolean });
const emit = defineEmits(['close', 'delete']);
const { t, locale } = useI18n();
const moreMenu = ref();

const d = (s) => (s ? fmtDate(s, locale.value, { day: 'numeric', month: 'long', year: 'numeric' }) : '');
const dial = (v) => String(v ?? '').replace(/[^\d+]/g, '');

const wa = computed(() => waLink(props.m.hp));
const mail = computed(() => (props.m.email ? `mailto:${props.m.email}` : null));
const callNumber = computed(() => dial(props.m.hp) || dial(props.m.telp) || null);
const hasCoords = computed(() => props.m.latitude !== null && props.m.latitude !== undefined && props.m.longitude !== null && props.m.longitude !== undefined);
const pin = computed(() => `${props.m.latitude},${props.m.longitude}`);
const directions = computed(() => `https://www.google.com/maps/dir/?api=1&destination=${pin.value}`);
const maps = computed(() => (hasCoords.value
    ? `https://www.google.com/maps/search/?api=1&query=${pin.value}`
    : props.m.alamat
        ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent([String(props.m.alamat).replace(/\s+/g, ' '), props.m.kota].filter(Boolean).join(', '))}`
        : null));

const quickLinks = computed(() => [
    wa.value && { href: wa.value, label: t('member.whatsapp'), icon: 'pi pi-whatsapp', tone: 'wa', external: true },
    callNumber.value && { href: `tel:${callNumber.value}`, label: t('member.call'), icon: 'pi pi-phone', tone: 'quiet' },
    mail.value && { href: mail.value, label: t('member.sendEmail'), icon: 'pi pi-envelope', tone: 'quiet' },
].filter(Boolean));

const primaryAction = computed(() => {
    if (wa.value) return { href: wa.value, label: t('member.whatsapp'), icon: 'pi pi-whatsapp', tone: 'wa', external: true };
    if (callNumber.value) return { href: `tel:${callNumber.value}`, label: t('member.call'), icon: 'pi pi-phone', tone: 'quiet' };
    if (mail.value) return { href: mail.value, label: t('member.sendEmail'), icon: 'pi pi-envelope', tone: 'quiet' };
    return null;
});

const menuItems = computed(() => (props.canEdit
    ? [{ label: t('common.delete'), icon: 'pi pi-trash', command: () => emit('delete', props.m) }]
    : []));

const facts = computed(() => [
    {
        icon: 'pi-calendar',
        label: t('fields.tglLahir'),
        value: d(props.m.tgl_lahir) || '—',
        sub: props.m.umur !== null && props.m.umur !== undefined ? t('member.years', { n: props.m.umur }) : '',
    },
    {
        icon: 'pi-user',
        label: t('fields.gender'),
        value: props.m.gender ? t(`gender.${props.m.gender}`) : '—',
        sub: '',
    },
    {
        icon: 'pi-id-card',
        label: t('fields.pandita'),
        value: props.m.pandita || '—',
        sub: '',
    },
]);

const history = computed(() => [
    { icon: 'pi-star-fill', label: t('fields.tglMohonTao'), date: d(props.m.tgl_mohonTao), lunar: props.m.tgl_mohonTao ? props.m.lunar_tao : '', done: !!props.m.tgl_mohonTao },
    { icon: 'pi-book', label: t('member.sd3h'), date: d(props.m.tgl_sd3h), lunar: '', done: !!props.m.tgl_sd3h },
    { icon: 'pi-leaf', label: t('member.vegetarian'), date: d(props.m.tgl_vtotal), lunar: '', done: !!props.m.tgl_vtotal },
]);

const guides = computed(() => [
    { label: t('fields.pengajak'), value: props.m.pengajak },
    { label: t('fields.penjamin'), value: props.m.penjamin },
    { label: t('fields.viharaAsal'), value: props.m.vihara_asal },
]);

const contactRows = computed(() => {
    const m = props.m;
    return [
        m.hp && { label: t('fields.hp'), value: m.hp, href: `tel:${dial(m.hp)}`, nowrap: true },
        m.telp && { label: t('fields.telp'), value: m.telp, href: `tel:${dial(m.telp)}`, nowrap: true },
        m.email && { label: t('fields.email'), value: m.email, href: `mailto:${m.email}` },
        m.alamat && { label: t('fields.alamat'), value: m.alamat, multiline: true },
    ].filter(Boolean);
});
</script>

<template>
    <div class="profile">
        <!-- mobile app bar -->
        <div class="profile-mobilebar">
            <button type="button" class="icon-btn" :aria-label="$t('common.back')" @click="emit('close')">
                <i class="pi pi-arrow-left" aria-hidden="true" />
            </button>
            <span class="mobilebar-title">{{ $t('member.detail') }}</span>
            <button v-if="canEdit" type="button" class="icon-btn" :aria-label="$t('common.moreActions')" aria-haspopup="true" @click="moreMenu.toggle($event)">
                <i class="pi pi-ellipsis-h" aria-hidden="true" />
            </button>
        </div>

        <header class="profile-head">
            <div class="profile-identity">
                <span class="avatar" aria-hidden="true">{{ m.nama_umat.charAt(0) }}</span>
                <div class="min-w-0 flex-1">
                    <h2 id="member-profile-title" class="profile-name">{{ m.nama_umat }}</h2>
                    <p v-if="m.mandarin || m.nama_alias" class="alias-line">
                        <span v-if="m.mandarin" class="mandarin-name" lang="zh-TW">{{ m.mandarin }}</span>
                        <span v-if="m.mandarin && m.nama_alias" aria-hidden="true"> · </span>
                        <span v-if="m.nama_alias">“{{ m.nama_alias }}”</span>
                    </p>
                    <p class="vihara-line">
                        <i class="pi pi-building-columns" aria-hidden="true" />
                        <span class="sr-only">{{ $t('fields.vihara') }}: </span>
                        <span class="vihara-name">{{ m.vihara || '—' }}</span>
                        <template v-if="m.kota || m.group">
                            <span aria-hidden="true"> · </span>
                            <span class="vihara-place">{{ [m.kota, m.group].filter(Boolean).join(' · ') }}</span>
                        </template>
                    </p>
                    <div class="identity-badges">
                        <span class="status-pill" :class="`status-${m.status}`">
                            <span class="status-dot" aria-hidden="true" />{{ $t(`status.${m.status}`) }}
                        </span>
                        <span class="id-text">ID {{ m.id }}</span>
                    </div>
                </div>
            </div>
            <div class="head-actions">
                <Link v-if="canEdit" :href="`/members/${m.id}/edit`" class="btn btn-primary head-edit">
                    <i class="pi pi-pencil" aria-hidden="true" /><span>{{ $t('common.edit') }}</span>
                </Link>
                <button v-if="canEdit" type="button" class="icon-btn icon-btn-border" :aria-label="$t('common.moreActions')" aria-haspopup="true" @click="moreMenu.toggle($event)">
                    <i class="pi pi-ellipsis-h" aria-hidden="true" />
                </button>
                <button type="button" class="icon-btn icon-btn-border" :aria-label="$t('common.close')" @click="emit('close')">
                    <i class="pi pi-times" aria-hidden="true" />
                </button>
            </div>
        </header>

        <div class="profile-body">
            <dl class="facts">
                <div v-for="f in facts" :key="f.label" class="fact">
                    <span class="fact-icon" aria-hidden="true"><i class="pi" :class="f.icon" /></span>
                    <dt class="fact-label">{{ f.label }}</dt>
                    <dd class="fact-value">
                        <span class="fact-main">{{ f.value }}</span>
                        <span v-if="f.sub" class="fact-sub">{{ f.sub }}</span>
                    </dd>
                </div>
            </dl>

            <div class="profile-grid">
                <section class="card contact-card">
                    <h3 class="card-title"><i class="pi pi-phone" aria-hidden="true" />{{ $t('member.contactAddress') }}</h3>
                    <div v-if="quickLinks.length" class="quick-links">
                        <a
                            v-for="q in quickLinks" :key="q.label" :href="q.href"
                            :target="q.external ? '_blank' : undefined" :rel="q.external ? 'noopener' : undefined"
                            class="qlink" :class="`qlink-${q.tone}`"
                        >
                            <i class="pi" :class="q.icon" aria-hidden="true" /><span>{{ q.label }}</span>
                        </a>
                    </div>
                    <dl v-if="contactRows.length" class="kv-list">
                        <div v-for="row in contactRows" :key="row.label" class="kv-row">
                            <dt class="kv-label">{{ row.label }}</dt>
                            <dd class="kv-value">
                                <a v-if="row.href" :href="row.href" :class="{ 'kv-nowrap': row.nowrap }">{{ row.value }}</a>
                                <span v-else :class="{ 'kv-preline': row.multiline }">{{ row.value }}</span>
                            </dd>
                        </div>
                    </dl>
                    <p v-else class="empty-note">{{ $t('common.noData') }}</p>

                    <div v-if="hasCoords" class="map-wrap">
                        <MapPreview :lat="m.latitude" :lng="m.longitude" />
                    </div>
                    <div v-if="maps" class="map-actions">
                        <a :href="maps" target="_blank" rel="noopener" class="btn btn-map">
                            <i class="pi pi-map-marker" aria-hidden="true" /><span>{{ $t('member.viewMap') }}</span>
                        </a>
                        <a v-if="hasCoords" :href="directions" target="_blank" rel="noopener" class="btn btn-quiet">
                            <i class="pi pi-directions" aria-hidden="true" /><span>{{ $t('member.directions') }}</span>
                        </a>
                    </div>
                </section>

                <section class="card history-card">
                    <h3 class="card-title"><i class="pi pi-star" aria-hidden="true" />{{ $t('member.history') }}</h3>
                    <ol class="timeline">
                        <li v-for="(s, i) in history" :key="s.label" class="timeline-item" :class="{ 'is-done': s.done, 'is-last': i === history.length - 1 }">
                            <span class="timeline-dot" aria-hidden="true"><i class="pi" :class="s.icon" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="timeline-label">{{ s.label }}</p>
                                <p v-if="s.date" class="timeline-date">{{ s.date }}</p>
                                <p v-else class="timeline-empty">{{ $t('member.notYet') }}</p>
                                <p v-if="s.lunar" lang="zh-TW" class="timeline-lunar">
                                    <i class="pi pi-calendar" aria-hidden="true" />{{ s.lunar }}
                                </p>
                            </div>
                        </li>
                    </ol>
                    <div v-if="m.keterangan" class="notes">
                        <p class="notes-label">{{ $t('fields.keterangan') }}</p>
                        <p class="notes-text">{{ m.keterangan }}</p>
                    </div>
                </section>

                <section class="card guides-card">
                    <h3 class="card-title"><i class="pi pi-users" aria-hidden="true" />{{ $t('member.guides') }}</h3>
                    <dl class="kv-list">
                        <div v-for="g in guides" :key="g.label" class="kv-row">
                            <dt class="kv-label">{{ g.label }}</dt>
                            <dd class="kv-value">{{ g.value || '—' }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            <footer class="profile-meta">
                <p>
                    {{ $t('member.createdBy', { name: m.created_by || '—', date: d(m.created_at) || '—' }) }}
                    <template v-if="m.updated_by"> · {{ $t('member.updatedBy', { name: m.updated_by, date: d(m.updated_at) || '—' }) }}</template>
                </p>
            </footer>
        </div>

        <footer v-if="primaryAction || canEdit" class="profile-footer">
            <a
                v-if="primaryAction" :href="primaryAction.href"
                :target="primaryAction.external ? '_blank' : undefined" :rel="primaryAction.external ? 'noopener' : undefined"
                class="btn" :class="primaryAction.tone === 'wa' ? 'btn-wa' : 'btn-primary'"
            >
                <i class="pi" :class="primaryAction.icon" aria-hidden="true" /><span>{{ primaryAction.label }}</span>
            </a>
            <Link v-if="canEdit" :href="`/members/${m.id}/edit`" class="btn btn-secondary">
                <i class="pi pi-pencil" aria-hidden="true" /><span>{{ $t('common.edit') }}</span>
            </Link>
        </footer>

        <Menu ref="moreMenu" :model="menuItems" popup append-to="body" />
    </div>
</template>

<style scoped>
.profile {
    --mp-bg: #ffffff;
    --mp-bg-soft: #f7f6f2;
    --mp-line: #e7e4dd;
    --mp-line-strong: #d2cec4;
    --mp-ink: #1d2230;
    --mp-muted: #667085;
    --mp-teal: #0f5f66;
    --mp-teal-soft: rgb(15 95 102 / 0.09);
    --mp-saffron: #c27a12;
    --mp-saffron-soft: rgb(245 158 11 / 0.14);
    --mp-saffron-ink: #8a5a0a;
    --mp-wa: #25d366;
    --mp-wa-hover: #20bd5a;
    --mp-brown: #7b4a1e;
    --mp-brown-soft: rgb(123 74 30 / 0.08);
    --mp-shadow: 0 1px 2px rgb(16 24 40 / 0.04), 0 8px 24px rgb(16 24 40 / 0.05);
    --mp-active-fg: #157a44;
    --mp-active-bg: rgb(34 197 94 / 0.13);
    --mp-inactive-fg: #596579;
    --mp-inactive-bg: rgb(100 116 139 / 0.14);
    --mp-moved-fg: #1d6f99;
    --mp-moved-bg: rgb(14 165 233 / 0.13);
    --mp-deceased-fg: #475569;
    --mp-deceased-bg: rgb(100 116 139 / 0.16);
    position: relative;
    display: flex;
    flex-direction: column;
    min-height: 100%;
    background: var(--mp-bg);
    color: var(--mp-ink);
}
:global(.app-dark) .profile {
    --mp-bg: #171c26;
    --mp-bg-soft: #111620;
    --mp-line: #2a3042;
    --mp-line-strong: #3a4258;
    --mp-ink: #eceef4;
    --mp-muted: #9aa3b5;
    --mp-teal: #7ad7dc;
    --mp-teal-soft: rgb(122 215 220 / 0.12);
    --mp-saffron: #f2b455;
    --mp-saffron-soft: rgb(242 180 85 / 0.14);
    --mp-saffron-ink: #f2c475;
    --mp-wa: #25d366;
    --mp-wa-hover: #20bd5a;
    --mp-brown: #d6ab7f;
    --mp-brown-soft: rgb(214 171 127 / 0.12);
    --mp-shadow: none;
    --mp-active-fg: #6ee7a8;
    --mp-active-bg: rgb(34 197 94 / 0.15);
    --mp-inactive-fg: #b1bbcf;
    --mp-inactive-bg: rgb(148 163 184 / 0.16);
    --mp-moved-fg: #7dd3fc;
    --mp-moved-bg: rgb(56 189 248 / 0.14);
    --mp-deceased-fg: #cbd5e1;
    --mp-deceased-bg: rgb(148 163 184 / 0.18);
}

.profile-mobilebar {
    position: sticky;
    top: 0;
    z-index: 30;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.35rem 0.6rem;
    background: var(--mp-bg);
    border-bottom: 1px solid var(--mp-line);
}
.mobilebar-title { flex: 1; font-size: 0.95rem; font-weight: 600; line-height: 1.3; }

.profile-head {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1rem;
    background: var(--mp-bg);
}
.profile-identity { display: flex; align-items: flex-start; gap: 0.8rem; min-width: 0; flex: 1; }
.avatar {
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    width: 3.5rem; height: 3.5rem; border-radius: 1rem;
    background: var(--mp-teal-soft); color: var(--mp-teal);
    font-size: 1.9rem; font-weight: 500; line-height: 1;
    border: 1px solid color-mix(in srgb, var(--mp-teal) 20%, transparent);
}
.profile-name {
    margin: 0; color: var(--mp-ink);
    font-size: clamp(1.35rem, 2.2vw, 1.8rem); font-weight: 700; line-height: 1.2; letter-spacing: -0.015em;
    overflow-wrap: anywhere;
}
.alias-line { margin: 0.25rem 0 0; color: var(--mp-muted); font-size: 0.9rem; line-height: 1.4; overflow-wrap: anywhere; }
.mandarin-name { color: var(--mp-ink); font-size: 1.2rem; font-weight: 600; line-height: 1.35; letter-spacing: 0.01em; }
.vihara-line {
    display: flex; flex-wrap: wrap; align-items: baseline; column-gap: 0.35rem; row-gap: 0.1rem;
    margin: 0.45rem 0 0; color: var(--mp-ink); font-size: 0.9rem; line-height: 1.45;
}
.vihara-line > i { color: var(--mp-saffron); font-size: 0.8rem; margin-right: 0.1rem; }
.vihara-name { font-weight: 600; min-width: 0; overflow-wrap: anywhere; }
.vihara-place { color: var(--mp-muted); min-width: 0; overflow-wrap: anywhere; }
.identity-badges { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 0.55rem; }
.status-pill {
    display: inline-flex; align-items: center; gap: 0.4rem;
    padding: 0.2rem 0.65rem; border-radius: 999px; font-size: 0.8rem; font-weight: 600; line-height: 1.4; white-space: nowrap;
}
.status-dot { width: 0.45rem; height: 0.45rem; border-radius: 999px; background: currentColor; }
.status-active { color: var(--mp-active-fg); background: var(--mp-active-bg); }
.status-inactive { color: var(--mp-inactive-fg); background: var(--mp-inactive-bg); }
.status-moved { color: var(--mp-moved-fg); background: var(--mp-moved-bg); }
.status-deceased { color: var(--mp-deceased-fg); background: var(--mp-deceased-bg); }
.id-text { padding-left: 0.65rem; border-left: 1px solid var(--mp-line); color: var(--mp-muted); font-size: 0.8rem; line-height: 1.2; }

.head-actions { display: none; align-items: center; gap: 0.5rem; margin-left: auto; flex-shrink: 0; }
.head-edit { display: none; }

.btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem;
    min-height: 36px; padding: 0 0.7rem; border-radius: 8px; border: 1px solid transparent;
    font-size: 0.82rem; font-weight: 600; line-height: 1.2; text-decoration: none; white-space: nowrap;
    cursor: pointer; transition: background 0.15s, border-color 0.15s, color 0.15s;
}
.btn i { font-size: 0.82rem; }
.btn-primary, .btn-secondary, .btn-quiet {
    background: var(--p-primary-color);
    border-color: var(--p-primary-color);
    color: #fff;
    font-weight: 600;
}
.btn-primary:hover, .btn-secondary:hover, .btn-quiet:hover {
    background: var(--p-primary-hover-color, var(--p-primary-color));
    border-color: var(--p-primary-hover-color, var(--p-primary-color));
}
.btn-wa { background: var(--mp-wa); color: #fff; font-weight: 700; }
.btn-wa:hover { background: var(--mp-wa-hover); }
.btn-map { background: transparent; border-color: transparent; color: var(--mp-brown); font-weight: 600; }
.btn-map:hover { background: var(--mp-brown-soft); border-color: transparent; color: var(--mp-brown); }

.icon-btn {
    display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
    width: 36px; height: 36px; padding: 0; border: 0; border-radius: 10px;
    background: transparent; color: var(--mp-ink); font-size: 0.9rem; cursor: pointer;
    transition: background 0.15s;
}
.icon-btn:hover { background: var(--mp-bg-soft); }
.icon-btn-border { border: 1px solid var(--mp-line); }
.icon-btn-border:hover { border-color: var(--mp-line-strong); }

.profile-body { display: flex; flex-direction: column; gap: 1rem; padding: 0 1rem 1.25rem; }

.facts { margin: 0; display: grid; grid-template-columns: minmax(0, 1fr); overflow: hidden; background: var(--mp-bg); border: 1px solid var(--mp-line); border-radius: 14px; }
.fact { display: grid; grid-template-columns: 6.5rem minmax(0, 1fr); column-gap: 0.75rem; align-items: start; padding: 0.65rem 0.9rem; border-bottom: 1px solid var(--mp-line); }
.fact:last-child { border-bottom: 0; }
.fact-icon { display: none; }
.fact-label { grid-column: 1; grid-row: 1; margin: 0; padding-top: 2px; color: var(--mp-muted); font-size: 0.8rem; line-height: 1.45; }
.fact-value { grid-column: 2; grid-row: 1; display: flex; flex-direction: column; gap: 2px; margin: 0; min-width: 0; }
.fact-main { font-size: 0.9rem; font-weight: 600; line-height: 1.45; overflow-wrap: anywhere; }
.fact-sub { color: var(--mp-muted); font-size: 0.8rem; line-height: 1.35; overflow-wrap: anywhere; }

.profile-grid { display: flex; flex-direction: column; gap: 1rem; min-width: 0; }
.contact-card { order: 1; }
.history-card { order: 2; }
.guides-card { order: 3; }

.card { min-width: 0; padding: 1rem; background: var(--mp-bg); border: 1px solid var(--mp-line); border-radius: 14px; box-shadow: var(--mp-shadow); }
.card-title { display: flex; align-items: center; gap: 0.5rem; margin: 0 0 0.75rem; color: var(--mp-ink); font-size: 0.95rem; font-weight: 600; line-height: 1.3; }
.card-title i { color: var(--mp-teal); font-size: 0.85rem; }

.quick-links { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.85rem; }
.qlink {
    display: inline-flex; align-items: center; gap: 0.35rem; min-height: 36px; padding: 0 0.7rem;
    border: 1px solid var(--mp-line); border-radius: 8px; background: var(--mp-bg-soft); color: var(--mp-ink);
    font-size: 0.8rem; font-weight: 600; line-height: 1.2; text-decoration: none; white-space: nowrap;
}
.qlink i { font-size: 0.82rem; }
.qlink-wa { background: var(--mp-wa); border-color: var(--mp-wa); color: #fff; font-weight: 700; }
.qlink-wa:hover { background: var(--mp-wa-hover); border-color: var(--mp-wa-hover); }
.qlink-quiet { background: var(--p-primary-color); border-color: var(--p-primary-color); color: #fff; }
.qlink-quiet:hover { background: var(--p-primary-hover-color, var(--p-primary-color)); border-color: var(--p-primary-hover-color, var(--p-primary-color)); }

.kv-list { display: flex; flex-direction: column; margin: 0; }
.kv-row { display: grid; grid-template-columns: 6.5rem minmax(0, 1fr); column-gap: 0.75rem; align-items: start; padding: 0.55rem 0; border-top: 1px solid var(--mp-line); }
.kv-row:first-child { border-top: 0; padding-top: 0; }
.kv-row:last-child { padding-bottom: 0; }
.kv-label { margin: 0; color: var(--mp-muted); font-size: 0.8rem; line-height: 1.45; }
.kv-value { margin: 0; min-width: 0; color: var(--mp-ink); font-size: 0.9rem; font-weight: 500; line-height: 1.45; overflow-wrap: anywhere; word-break: break-word; }
.kv-value a { text-decoration: none; border-bottom: 1px solid transparent; }
.kv-value a:hover { color: var(--mp-teal); border-bottom-color: var(--mp-teal); }
.kv-nowrap { white-space: nowrap; }
.kv-preline { white-space: pre-line; }
.empty-note { margin: 0; color: var(--mp-muted); font-size: 0.85rem; line-height: 1.45; }

.map-wrap { height: 10rem; margin-top: 0.9rem; overflow: hidden; border: 1px solid var(--mp-line); border-radius: 12px; }
.map-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.75rem; }

.timeline { display: flex; flex-direction: column; margin: 0; padding: 0; list-style: none; }
.timeline-item { position: relative; display: flex; gap: 0.75rem; padding-bottom: 1rem; }
.timeline-item:last-child { padding-bottom: 0; }
.timeline-item:not(:last-child)::before { content: ''; position: absolute; left: 13px; top: 28px; bottom: 0; width: 1px; background: var(--mp-line); }
.timeline-dot {
    position: relative; z-index: 1; display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    width: 28px; height: 28px; border: 1px dashed var(--mp-line-strong); border-radius: 999px;
    background: var(--mp-bg); color: var(--mp-muted); font-size: 0.72rem;
}
.timeline-item.is-done .timeline-dot { border: 0; background: var(--mp-teal-soft); color: var(--mp-teal); }
.timeline-label { margin: 0; color: var(--mp-muted); font-size: 0.8rem; line-height: 1.45; overflow-wrap: anywhere; }
.timeline-item.is-done .timeline-label { color: var(--mp-ink); font-weight: 500; }
.timeline-date { margin: 2px 0 0; font-size: 0.95rem; font-weight: 600; line-height: 1.35; overflow-wrap: anywhere; }
.timeline-empty { margin: 2px 0 0; color: var(--mp-muted); font-size: 0.85rem; font-style: italic; line-height: 1.4; }
.timeline-lunar {
    display: inline-flex; align-items: center; gap: 0.35rem; width: fit-content; max-width: 100%;
    margin: 0.5rem 0 0; padding: 0.2rem 0.6rem; border-radius: 8px;
    background: var(--mp-saffron-soft); color: var(--mp-saffron-ink); font-size: 0.8rem; line-height: 1.4; overflow-wrap: anywhere;
}
.timeline-lunar i { font-size: 0.7rem; }

.notes { margin-top: 1rem; padding-top: 0.85rem; border-top: 1px solid var(--mp-line); }
.notes-label { margin: 0 0 4px; color: var(--mp-muted); font-size: 0.78rem; line-height: 1.4; }
.notes-text { margin: 0; font-size: 0.9rem; line-height: 1.55; white-space: pre-line; overflow-wrap: anywhere; }

.profile-meta { color: var(--mp-muted); font-size: 0.75rem; line-height: 1.5; overflow-wrap: anywhere; }
.profile-meta p { margin: 0; }

.profile-footer {
    position: sticky; bottom: 0; z-index: 25;
    display: flex; gap: 0.5rem; padding: 0.65rem 1rem calc(0.65rem + env(safe-area-inset-bottom));
    background: var(--mp-bg); border-top: 1px solid var(--mp-line);
}
.profile-footer .btn { flex: 1; }

.profile :where(button, a):focus-visible { outline: 2px solid var(--p-primary-color); outline-offset: 2px; }

@media (min-width: 768px) {
    .profile-mobilebar { display: none; }
    .profile-head { position: sticky; top: 0; z-index: 25; padding: 1.1rem 1.5rem; border-bottom: 1px solid var(--mp-line); }
    .head-actions { display: flex; }
    .avatar { width: 4rem; height: 4rem; border-radius: 1.15rem; font-size: 2.2rem; }
    .profile-body { gap: 1.25rem; padding: 1.25rem 1.5rem 1.5rem; }
    .facts { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .fact { grid-template-columns: auto minmax(0, 1fr); column-gap: 0.65rem; row-gap: 2px; padding: 0.9rem; border-bottom: 0; border-right: 1px solid var(--mp-line); }
    .fact:last-child { border-right: 0; }
    .fact-icon { display: flex; align-items: center; justify-content: center; grid-row: 1 / span 2; width: 2rem; height: 2rem; margin-top: 2px; border-radius: 10px; background: var(--mp-teal-soft); color: var(--mp-teal); font-size: 0.82rem; }
    .fact-label { grid-column: 2; grid-row: 1; padding-top: 0; font-size: 0.75rem; }
    .fact-value { grid-column: 2; grid-row: 2; }
    .fact-main { font-size: 0.95rem; line-height: 1.35; }
    .profile-grid { gap: 1.25rem; }
    .card { padding: 1.2rem; }
    .map-wrap { height: 11rem; }
}
@media (min-width: 1024px) {
    .head-edit { display: inline-flex; }
    .profile-head { padding: 1.2rem 2rem; }
    .profile-body { padding: 1.4rem 2rem 1.75rem; }
    .profile-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
        grid-template-areas: 'history contact' 'history guides';
        align-items: start;
        gap: 1.25rem;
    }
    .contact-card { grid-area: contact; order: initial; }
    .history-card { grid-area: history; order: initial; }
    .guides-card { grid-area: guides; order: initial; }
    .profile-footer { display: none; }
}
</style>
