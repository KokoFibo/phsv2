<script setup>
import 'leaflet/dist/leaflet.css';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

/** Small read-only map with one pin (interactions disabled; wrap it in a link to open the full map). */
const props = defineProps({ lat: Number, lng: Number, zoom: { type: Number, default: 16 } });
const el = ref(null);
let map = null;
let marker = null;
let L = null;

function render() {
    if (!map) return;
    const ll = [props.lat, props.lng];
    map.setView(ll, props.zoom, { animate: false });
    marker ? marker.setLatLng(ll) : (marker = L.marker(ll, { interactive: false, icon: L.divIcon({ className: 'phs-pin', html: '<span></span>', iconSize: [28, 36], iconAnchor: [14, 36] }) }).addTo(map));
}

onMounted(async () => {
    L = (await import('leaflet')).default;
    map = L.map(el.value, { zoomControl: false, attributionControl: false, dragging: false, scrollWheelZoom: false, doubleClickZoom: false, boxZoom: false, keyboard: false, touchZoom: false, tap: false });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
    render();
    setTimeout(() => {
        map?.invalidateSize();
        render();
    }, 350); // dialog / drawer animation
});
onBeforeUnmount(() => {
    map?.remove();
    map = null;
});
watch(() => [props.lat, props.lng], render);
</script>

<template>
    <div class="relative h-full w-full">
        <div ref="el" class="h-full w-full" />
        <span class="pointer-events-none absolute bottom-0 left-0 z-[400] rounded-tr bg-white/80 px-1 text-[9px] text-slate-600">© OpenStreetMap</span>
    </div>
</template>
