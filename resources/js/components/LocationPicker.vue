<script setup>
import 'leaflet/dist/leaflet.css';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import Field from './Field.vue';

/**
 * Pick a point on an OpenStreetMap map: click the map, drag the pin, search an address (Nominatim),
 * use the device location, or paste "lat, lng" (e.g. copied from Google Maps).
 */
const props = defineProps({ lat: { type: Number, default: null }, lng: { type: Number, default: null }, query: { type: String, default: '' }, error: String });
const emit = defineEmits(['update:lat', 'update:lng']);
const { t, locale } = useI18n();

const el = ref(null);
let map = null;
let marker = null;
let L = null;

const q = ref(props.query ?? '');
const results = ref([]);
const searching = ref(false);
const note = ref('');
const coordText = ref('');

const has = () => props.lat !== null && props.lng !== null && props.lat !== undefined && props.lng !== undefined;
const round = (n) => Math.round(n * 1e6) / 1e6;
const syncText = () => (coordText.value = has() ? `${props.lat}, ${props.lng}` : '');

function drawMarker(fly) {
    if (!map || !L) return;
    if (!has()) {
        marker?.remove();
        marker = null;
        return;
    }
    const ll = [props.lat, props.lng];
    if (!marker) {
        marker = L.marker(ll, { draggable: true, icon: L.divIcon({ className: 'phs-pin', html: '<span></span>', iconSize: [28, 36], iconAnchor: [14, 36] }) }).addTo(map);
        marker.on('dragend', () => {
            const p = marker.getLatLng();
            set(p.lat, p.lng);
        });
    } else {
        marker.setLatLng(ll);
    }
    if (fly) map.setView(ll, Math.max(map.getZoom(), 17));
}

/** Write the point back to the form; the watcher below moves the pin. */
function set(lat, lng, fly = false) {
    note.value = '';
    emit('update:lat', round(lat));
    emit('update:lng', round(lng));
    if (fly && map) map.setView([lat, lng], Math.max(map.getZoom(), 17));
}

onMounted(async () => {
    L = (await import('leaflet')).default;
    const start = has() ? [props.lat, props.lng] : [-6.2, 106.816]; // Jakarta when nothing is set yet
    map = L.map(el.value, { scrollWheelZoom: true }).setView(start, has() ? 17 : 11);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>' }).addTo(map);
    map.on('click', (e) => set(e.latlng.lat, e.latlng.lng));
    drawMarker(false);
    syncText();
    setTimeout(() => map?.invalidateSize(), 300); // dialogs / tabs animate in
});
onBeforeUnmount(() => {
    map?.remove();
    map = null;
});

watch(() => [props.lat, props.lng], () => {
    drawMarker(false);
    syncText();
});

// ---- address search (OpenStreetMap Nominatim) ----
async function search() {
    const text = q.value.trim();
    if (!text) return;
    searching.value = true;
    note.value = '';
    results.value = [];
    try {
        const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&accept-language=${locale.value === 'zh_TW' ? 'zh-TW' : 'id'}&q=${encodeURIComponent(text)}`;
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        results.value = data.map((r) => ({ name: r.display_name, lat: parseFloat(r.lat), lng: parseFloat(r.lon) }));
        if (!results.value.length) note.value = t('map.noResults');
        else if (results.value.length === 1) choose(results.value[0]);
    } catch {
        note.value = t('map.searchFailed');
    } finally {
        searching.value = false;
    }
}
function choose(r) {
    results.value = [];
    set(r.lat, r.lng, true);
}
function useAddress() {
    q.value = props.query ?? '';
    search();
}

// ---- device location ----
function locate() {
    note.value = '';
    if (!navigator.geolocation) return (note.value = t('map.geoDenied'));
    navigator.geolocation.getCurrentPosition(
        (p) => set(p.coords.latitude, p.coords.longitude, true),
        () => (note.value = t('map.geoDenied')),
        { enableHighAccuracy: true, timeout: 10000 },
    );
}

// ---- paste "lat, lng" ----
function applyCoords() {
    const m = coordText.value.match(/(-?\d{1,3}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)/);
    const lat = m ? parseFloat(m[1]) : NaN;
    const lng = m ? parseFloat(m[2]) : NaN;
    if (!m || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
        note.value = t('map.badCoords');
        return;
    }
    set(lat, lng, true);
}
const clear = () => {
    results.value = [];
    note.value = '';
    emit('update:lat', null);
    emit('update:lng', null);
};
</script>

<template>
    <div class="flex flex-col gap-3">
        <!-- search -->
        <div class="flex flex-wrap gap-2">
            <form class="flex min-w-0 flex-1 basis-64 gap-2" @submit.prevent="search">
                <InputText v-model="q" class="min-w-0 flex-1" :placeholder="$t('map.search')" :aria-label="$t('map.search')" />
                <Button type="submit" icon="pi pi-search" :label="$t('map.searchBtn')" severity="secondary" :loading="searching" />
            </form>
            <Button v-if="query" type="button" icon="pi pi-home" :label="$t('map.useAddress')" severity="secondary" outlined @click="useAddress" />
            <Button type="button" icon="pi pi-compass" :label="$t('map.myLocation')" severity="secondary" outlined @click="locate" />
        </div>

        <ul v-if="results.length" class="surface divide-y overflow-hidden text-sm hairline">
            <li v-for="r in results" :key="`${r.lat}${r.lng}`">
                <button type="button" class="flex w-full items-start gap-2 px-3 py-2.5 text-left transition hover:bg-black/5 dark:hover:bg-white/5" @click="choose(r)"><i class="pi pi-map-marker mt-0.5 text-xs" style="color: var(--p-primary-color)" /><span>{{ r.name }}</span></button>
            </li>
        </ul>
        <p v-if="note" class="text-sm text-amber-600" role="status">{{ note }}</p>

        <!-- map -->
        <div class="overflow-hidden rounded-xl border hairline">
            <div ref="el" class="h-72 w-full sm:h-80" role="application" :aria-label="$t('member.location')" />
        </div>

        <!-- coordinates -->
        <div class="flex flex-wrap items-end gap-3">
            <Field :label="$t('map.coords')" :hint="$t('map.coordsHint')" :error="error" class="min-w-0 flex-1 basis-64">
                <InputText v-model="coordText" placeholder="-6.2088, 106.8456" @keydown.enter.prevent="applyCoords" @blur="coordText && coordText !== `${lat}, ${lng}` && applyCoords()" />
            </Field>
            <Button v-if="lat !== null && lat !== undefined" type="button" icon="pi pi-trash" :label="$t('map.clear')" severity="danger" text @click="clear" />
        </div>
    </div>
</template>
