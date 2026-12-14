<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useToastStore } from '@/stores/toast';

const props = defineProps({
    wilayahStats: {
        type: Object,
        default: () => ({}),
    },
    kwarcabStats: {
        type: Object,
        default: () => ({}),
    },
    initialLayer: {
        type: String,
        default: 'kwarda',
    },
    hideLayerToggle: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['layer-change']);
const toast = useToastStore();

const mapContainer = ref(null);
const features = ref([]);
const loadingMap = ref(true);

const activeLayer = ref(props.initialLayer);
const mapMode = ref('perencanaan');
const focusRegion = ref('all');
const categoryFilter = ref('all');
const zoomedRegionName = ref(null);
const selectedPin = ref(null);
const fullscreen = ref(false);

let map = null;
let kabupatenGeoLayer = null;
let kotaGeoLayer = null;
let markersLayer = null;
let pinsLayer = null;
let provinceBounds = null;

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

function formatNumber(num) {
    return new Intl.NumberFormat('id-ID').format(num || 0);
}

const currentStatsMap = computed(() => {
    return activeLayer.value === 'kwarda' ? props.wilayahStats : props.kwarcabStats;
});

const allRegionNames = computed(() => {
    return features.value
        .map((f) => ({
            id: f.properties?.id || f.properties?.nama,
            nama: f.properties?.nama || 'Wilayah',
        }))
        .sort((a, b) => a.nama.localeCompare(b.nama, 'id'));
});

const zoomedFeature = computed(() => {
    if (!zoomedRegionName.value) return null;
    return features.value.find((f) => f.properties?.nama === zoomedRegionName.value) || null;
});

function computeGeometryBounds(geometry) {
    let minLng = Infinity;
    let maxLng = -Infinity;
    let minLat = Infinity;
    let maxLat = -Infinity;

    const visit = (coords) => {
        if (typeof coords[0] === 'number') {
            minLng = Math.min(minLng, coords[0]);
            maxLng = Math.max(maxLng, coords[0]);
            minLat = Math.min(minLat, coords[1]);
            maxLat = Math.max(maxLat, coords[1]);
            return;
        }
        coords.forEach(visit);
    };

    if (geometry?.coordinates) {
        visit(geometry.coordinates);
    }
    return { minLng, maxLng, minLat, maxLat };
}

function pointInRing(pt, ring) {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
        const xi = ring[i][0];
        const yi = ring[i][1];
        const xj = ring[j][0];
        const yj = ring[j][1];

        const intersect =
            yi > pt[1] !== yj > pt[1] &&
            pt[0] < ((xj - xi) * (pt[1] - yi)) / (yj - yi || 1e-12) + xi;
        if (intersect) inside = !inside;
    }
    return inside;
}

function pointInGeometry(pt, geometry) {
    if (!geometry) return false;
    if (geometry.type === 'Polygon') {
        return pointInRing(pt, geometry.coordinates[0]);
    }
    if (geometry.type === 'MultiPolygon') {
        return geometry.coordinates.some((poly) => pointInRing(pt, poly[0]));
    }
    return false;
}

function featureCentroidLatLng(geometry) {
    const ring =
        geometry?.type === 'Polygon'
            ? geometry.coordinates[0]
            : geometry?.type === 'MultiPolygon'
              ? geometry.coordinates[0]?.[0]
              : null;
    if (!ring?.length) return [-6.9, 107.6];

    let sumLng = 0;
    let sumLat = 0;
    ring.forEach(([lng, lat]) => {
        sumLng += lng;
        sumLat += lat;
    });
    return [sumLat / ring.length, sumLng / ring.length];
}

const districtPins = computed(() => {
    if (!zoomedFeature.value) return [];

    const nama = zoomedFeature.value.properties?.nama || 'Wilayah';
    const stat = currentStatsMap.value?.[nama] || null;
    const kegiatanList = stat?.kegiatan_list || [];
    if (!kegiatanList.length) return [];

    const b = computeGeometryBounds(zoomedFeature.value.geometry);
    const spanLng = b.maxLng - b.minLng;
    const spanLat = b.maxLat - b.minLat;

    const candidates = [];
    const steps = 10;
    for (let gy = steps - 1; gy >= 1; gy--) {
        for (let gx = 1; gx < steps; gx++) {
            const lng = b.minLng + (spanLng * gx) / steps;
            const lat = b.minLat + (spanLat * gy) / steps;
            if (pointInGeometry([lng, lat], zoomedFeature.value.geometry)) {
                candidates.push([lng, lat]);
            }
        }
    }

    const chosen = [];
    if (candidates.length >= kegiatanList.length) {
        const step = candidates.length / kegiatanList.length;
        for (let i = 0; i < kegiatanList.length; i++) {
            chosen.push(candidates[Math.min(candidates.length - 1, Math.floor(i * step))]);
        }
    } else {
        // Jajarkan dalam grid rapi di sekitar pusat wilayah agar semua kegiatan tergambar jelas
        const [cLat, cLng] = featureCentroidLatLng(zoomedFeature.value.geometry);
        const cols = Math.ceil(Math.sqrt(kegiatanList.length));
        const rows = Math.ceil(kegiatanList.length / cols);
        const dx = Math.max(0.008, (spanLng * 0.55) / Math.max(1, cols));
        const dy = Math.max(0.006, (spanLat * 0.55) / Math.max(1, rows));

        for (let i = 0; i < kegiatanList.length; i++) {
            const col = i % cols;
            const row = Math.floor(i / cols);
            const lng = cLng + (col - (cols - 1) / 2) * dx;
            const lat = cLat - (row - (rows - 1) / 2) * dy;
            chosen.push([lng, lat]);
        }
    }

    return kegiatanList.map((keg, idx) => {
        const [lng, lat] = chosen[idx];
        const progres = Number(keg.progres ?? 0);
        const kategori = progres >= 80 ? 'lumpat' : progres >= 50 ? 'lempang' : 'ngorondang';

        return {
            id: `${nama}-pin-${idx + 1}`,
            nomor: idx + 1,
            nama_titik: keg.nama,
            kegiatan_nama: `${keg.program} · ${keg.bidang}`,
            lokasi: keg.lokasi || nama,
            waktu: keg.waktu || '-',
            peserta: keg.peserta_label || `${formatNumber(keg.target_peserta || 0)} orang`,
            anggaran_nphd: keg.bantuan_nphd || 0,
            realisasi_serap: keg.realisasi_serap || 0,
            progres,
            kategori,
            lat,
            lng,
        };
    });
});

function getFillColor(nama) {
    const stat = currentStatsMap.value?.[nama] || null;

    if (zoomedRegionName.value) {
        if (zoomedRegionName.value !== nama) return '#cbd5e1';
        return activeLayer.value === 'kwarda' ? '#2563eb' : '#0d9488';
    }

    if (focusRegion.value !== 'all' && focusRegion.value !== nama) {
        return '#cbd5e1';
    }
    if (categoryFilter.value !== 'all' && stat?.kategori !== categoryFilter.value) {
        return '#cbd5e1';
    }
    if (!stat) {
        return '#94a3b8';
    }

    if (mapMode.value === 'ketercapaian' || activeLayer.value === 'kwarcab') {
        if (stat.kategori === 'lumpat') return '#10b981';
        if (stat.kategori === 'lempang') return '#f59e0b';
        return '#ef4444';
    }

    if (mapMode.value === 'realisasi') {
        const pagu = stat.anggaran_pagu || 0;
        const serapan = stat.anggaran_serapan || 0;
        if (pagu <= 0) return '#64748b';
        const pct = (serapan / pagu) * 100;
        if (pct >= 80) return '#059669';
        if (pct >= 50) return '#0d9488';
        if (pct > 0) return '#f59e0b';
        return '#cbd5e1';
    }

    const pagu = stat.anggaran_pagu || 0;
    if (pagu >= 500_000_000) return '#1e3a8a';
    if (pagu >= 200_000_000) return '#2563eb';
    if (pagu >= 50_000_000) return '#38bdf8';
    return '#7dd3fc';
}

function buildGeoJsonGroup(featureList, paneName) {
    return L.geoJSON(
        { type: 'FeatureCollection', features: featureList },
        {
            pane: paneName,
            style: (feature) => {
                const nama = feature.properties?.nama || '';
                const isZoomed = zoomedRegionName.value === nama;
                const isOtherZoomed = Boolean(zoomedRegionName.value) && !isZoomed;

                return {
                    fillColor: getFillColor(nama),
                    fillOpacity: isOtherZoomed ? 0.15 : isZoomed ? 0.28 : 0.65,
                    color: isZoomed ? '#0f172a' : '#ffffff',
                    weight: isZoomed ? 2.5 : 1.5,
                };
            },
            onEachFeature: (feature, layer) => {
                const nama = feature.properties?.nama || 'Wilayah';
                const stat = currentStatsMap.value?.[nama] || null;
                let tooltipText = `<strong>${nama}</strong><br/>Belum ada kegiatan`;
                if (stat) {
                    if (activeLayer.value === 'kwarda' && mapMode.value === 'perencanaan') {
                        tooltipText = `<strong>${nama}</strong><br/>${stat.kegiatan} kegiatan · Pagu: ${formatRupiah(stat.anggaran_pagu)}`;
                    } else if (activeLayer.value === 'kwarda' && mapMode.value === 'realisasi') {
                        const pct = stat.anggaran_pagu > 0 ? Math.round(((stat.anggaran_serapan || 0) / stat.anggaran_pagu) * 100) : 0;
                        tooltipText = `<strong>${nama}</strong><br/>Serapan: ${formatRupiah(stat.anggaran_serapan)} (${pct}%)`;
                    } else {
                        tooltipText = `<strong>${nama}</strong><br/>${stat.kegiatan} kegiatan · ${stat.kategori_label} (${stat.progres}%)`;
                    }
                }

                layer.bindTooltip(tooltipText, {
                    sticky: true,
                    direction: 'top',
                    opacity: 0.95,
                });

                layer.on({
                    mouseover: (e) => {
                        if (zoomedRegionName.value) return;
                        e.target.setStyle({ weight: 2.5, color: '#0f172a', fillOpacity: 0.85 });
                    },
                    mouseout: (e) => {
                        if (zoomedRegionName.value) return;
                        const group = paneName === 'kotaPane' ? kotaGeoLayer : kabupatenGeoLayer;
                        group?.resetStyle(e.target);
                    },
                    click: () => {
                        enterKabupaten(nama, layer.getBounds());
                    },
                });
            },
        },
    ).addTo(map);
}

function findRegionLayer(nama) {
    const inKota = kotaGeoLayer?.getLayers().find((l) => l.feature?.properties?.nama === nama);
    if (inKota) return inKota;
    return kabupatenGeoLayer?.getLayers().find((l) => l.feature?.properties?.nama === nama) || null;
}

function renderMapLayers() {
    if (!map || !features.value.length) return;

    if (kabupatenGeoLayer) {
        map.removeLayer(kabupatenGeoLayer);
        kabupatenGeoLayer = null;
    }
    if (kotaGeoLayer) {
        map.removeLayer(kotaGeoLayer);
        kotaGeoLayer = null;
    }
    if (markersLayer) {
        markersLayer.clearLayers();
    }
    if (pinsLayer) {
        pinsLayer.clearLayers();
    }

    const kabupatenFeatures = features.value.filter((f) => !(f.properties?.nama || '').startsWith('Kota '));
    const kotaFeatures = features.value.filter((f) => (f.properties?.nama || '').startsWith('Kota '));

    kabupatenGeoLayer = buildGeoJsonGroup(kabupatenFeatures, 'kabupatenPane');
    kotaGeoLayer = buildGeoJsonGroup(kotaFeatures, 'kotaPane');
    kotaGeoLayer.bringToFront();

    if (!provinceBounds && kabupatenGeoLayer.getBounds().isValid()) {
        provinceBounds = kabupatenGeoLayer.getBounds();
    }

    // Overview markers at province level
    if (!zoomedRegionName.value && markersLayer) {
        features.value.forEach((feature) => {
            const nama = feature.properties?.nama || '';
            const stat = currentStatsMap.value?.[nama] || null;
            if (!stat) return;
            if (categoryFilter.value !== 'all' && stat.kategori !== categoryFilter.value) return;

            const [lat, lng] = featureCentroidLatLng(feature.geometry);
            const bg = activeLayer.value === 'kwarda' ? '#0f172a' : '#0f766e';

            const icon = L.divIcon({
                className: 'custom-map-badge',
                html: `<div style="width:24px;height:24px;border-radius:9999px;background:${bg};color:#fff;border:2px solid #fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;box-shadow:0 2px 6px rgba(0,0,0,.3);cursor:pointer;">${stat.kegiatan}</div>`,
                iconSize: [24, 24],
                iconAnchor: [12, 12],
            });

            const marker = L.marker([lat, lng], { icon, zIndexOffset: 500 });
            marker.on('click', () => {
                const targetLayer = findRegionLayer(nama);
                enterKabupaten(nama, targetLayer?.getBounds());
            });
            marker.addTo(markersLayer);
        });
    }

    // District-level pins ("titik-titik") when zoomed into a Kabupaten/Kota
    if (zoomedRegionName.value && pinsLayer) {
        districtPins.value.forEach((pin) => {
            const color =
                pin.kategori === 'lumpat'
                    ? '#10b981'
                    : pin.kategori === 'lempang'
                      ? '#f59e0b'
                      : '#ef4444';
            const isSelected = selectedPin.value?.id === pin.id;
            const ringStyle = isSelected ? 'box-shadow:0 0 0 4px rgba(15,23,42,0.35),0 3px 8px rgba(0,0,0,.35);' : 'box-shadow:0 2px 6px rgba(0,0,0,.3);';

            const icon = L.divIcon({
                className: 'custom-pin-marker',
                html: `<div style="width:26px;height:26px;border-radius:9999px;background:${color};color:#fff;border:2.5px solid #fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;${ringStyle}cursor:pointer;">${pin.nomor}</div>`,
                iconSize: [26, 26],
                iconAnchor: [13, 13],
            });

            const marker = L.marker([pin.lat, pin.lng], { icon, zIndexOffset: 700 });
            marker.bindTooltip(`<strong>${pin.nama_titik}</strong><br/>Progres: ${pin.progres}%`, {
                direction: 'top',
                offset: [0, -10],
            });
            marker.on('click', () => selectPin(pin));
            marker.addTo(pinsLayer);
        });
    }
}

function enterKabupaten(nama, boundsOverride = null) {
    zoomedRegionName.value = nama;
    focusRegion.value = nama;
    selectedPin.value = null;

    let targetBounds = boundsOverride;
    if (!targetBounds) {
        const found = findRegionLayer(nama);
        if (found) targetBounds = found.getBounds();
    }

    renderMapLayers();
    if (map && targetBounds?.isValid()) {
        map.fitBounds(targetBounds, { padding: [40, 40], animate: true });
    }

    toast.info(`Masuk ke peta ${nama}`, 'Menampilkan titik-titik lokasi kegiatan di wilayah ini.');
}

function handleDropdownChange() {
    if (focusRegion.value === 'all') {
        exitKabupaten();
    } else {
        enterKabupaten(focusRegion.value);
    }
}

function selectPin(pin) {
    selectedPin.value = pin;
    renderMapLayers();
    toast.info(pin.nama_titik, `Progres ${pin.progres}% · ${pin.peserta} · ${formatRupiah(pin.anggaran_nphd)}`);
}

function exitKabupaten() {
    zoomedRegionName.value = null;
    focusRegion.value = 'all';
    selectedPin.value = null;
    renderMapLayers();
    if (map && provinceBounds?.isValid()) {
        map.fitBounds(provinceBounds, { padding: [24, 24], animate: true });
    }
}

function resetFilters() {
    categoryFilter.value = 'all';
    exitKabupaten();
    toast.info('Peta direset', 'Menampilkan seluruh 27 Kabupaten/Kota Jawa Barat.');
}

function switchLayer(layer) {
    emit('layer-change', layer);
    if (activeLayer.value === layer) return;
    activeLayer.value = layer;
    selectedPin.value = null;
    renderMapLayers();
    if (layer === 'kwarda') {
        toast.info('Layer Kwarda aktif', 'Menampilkan sebaran program & pagu tingkat Kwarda Jawa Barat.');
    } else {
        toast.info('Membuka Slide Monitoring Kwarcab', 'Menampilkan peta, rincian jawaban formulir, dan pelaporan realisasi 27 Kwarcab.');
    }
}

async function toggleFullscreen() {
    fullscreen.value = !fullscreen.value;
    await nextTick();
    setTimeout(() => map?.invalidateSize(), 150);
}

const activeDetail = computed(() => {
    if (!zoomedRegionName.value) return null;
    return {
        nama: zoomedRegionName.value,
        stat: currentStatsMap.value?.[zoomedRegionName.value] || null,
    };
});

const summaryPill = computed(() => {
    if (zoomedRegionName.value) {
        return `${zoomedRegionName.value} · ${districtPins.value.length} Titik Lokasi Aktif`;
    }
    const entries = Object.values(currentStatsMap.value || {});
    if (activeLayer.value === 'kwarda') {
        const totalPagu = entries.reduce((sum, e) => sum + (e.anggaran_pagu || 0), 0);
        const totalSerap = entries.reduce((sum, e) => sum + (e.anggaran_serapan || 0), 0);
        const totalKegiatan = entries.reduce((sum, e) => sum + (e.kegiatan || 0), 0);
        if (mapMode.value === 'realisasi') {
            const pct = totalPagu > 0 ? ((totalSerap / totalPagu) * 100).toFixed(1) : '0';
            return `27 Kab / Kota Jabar · Serapan: ${formatRupiah(totalSerap)} (${pct}%)`;
        }
        return `27 Kab / Kota Jabar · Usulan: ${formatRupiah(totalPagu)} · ${totalKegiatan} Kegiatan`;
    }
    const totalGudep = entries.reduce((sum, e) => sum + (e.gudep || 0), 0);
    const totalKegiatan = entries.reduce((sum, e) => sum + (e.kegiatan || 0), 0);
    return `27 Kwarcab Jabar · ${formatNumber(totalGudep)} Gudep · ${totalKegiatan} Kegiatan Cabang`;
});

watch([() => props.wilayahStats, () => props.kwarcabStats, mapMode, categoryFilter], () => {
    renderMapLayers();
});

onMounted(async () => {
    try {
        const res = await fetch('/geojson/jawa-barat.geojson');
        if (!res.ok) throw new Error('Gagal memuat peta');
        const json = await res.json();
        features.value = json.features || [];
    } catch {
        toast.error('Gagal memuat peta Jawa Barat', 'Berkas GeoJSON tidak dapat dimuat.');
    } finally {
        loadingMap.value = false;
    }

    await nextTick();
    if (!mapContainer.value) return;

    map = L.map(mapContainer.value, {
        zoomControl: false,
        attributionControl: true,
    }).setView([-6.9175, 107.6191], 8);

    // Separate panes so Kota (Cimahi, Bandung, Bogor, etc.) always sit above Kabupaten
    map.createPane('kabupatenPane');
    map.getPane('kabupatenPane').style.zIndex = 410;
    map.createPane('kotaPane');
    map.getPane('kotaPane').style.zIndex = 420;

    L.control.zoom({ position: 'bottomright' }).addTo(map);

    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community',
    }).addTo(map);

    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        opacity: 0.85,
    }).addTo(map);

    markersLayer = L.layerGroup().addTo(map);
    pinsLayer = L.layerGroup().addTo(map);

    renderMapLayers();
    if (provinceBounds?.isValid()) {
        map.fitBounds(provinceBounds, { padding: [24, 24] });
    }
});

onBeforeUnmount(() => {
    if (map) {
        map.remove();
        map = null;
    }
});
</script>

<template>
    <div
        :class="[
            'bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden transition-all',
            fullscreen ? 'fixed inset-4 z-50 flex flex-col shadow-2xl' : '',
        ]"
    >
        <!-- Header -->
        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider">
                    <span class="rounded-md bg-sky-50 text-sky-700 border border-sky-200 px-2 py-0.5">
                        {{ zoomedRegionName ? 'Peta Detail Kabupaten/Kota' : 'Geospasial 27 Kab / Kota' }}
                    </span>
                    <span class="text-slate-400">
                        · {{ zoomedRegionName ? zoomedRegionName : 'Provinsi Jawa Barat' }}
                    </span>
                </div>
                <h2 class="text-lg font-bold text-slate-900 mt-1.5">
                    {{ zoomedRegionName ? `Peta Wilayah ${zoomedRegionName}` : 'Peta Persebaran Kegiatan & Kinerja Wilayah' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    <template v-if="zoomedRegionName">
                        Klik titik-titik pin lokasi di dalam peta {{ zoomedRegionName }} untuk melihat detail kegiatan.
                    </template>
                    <template v-else>
                        Klik batas wilayah kabupaten/kota (termasuk Kota Cimahi, Bandung, Bogor, dll.) untuk masuk ke peta detail &amp; titik lokasinya.
                    </template>
                </p>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto shrink-0">
                <button
                    v-if="zoomedRegionName"
                    type="button"
                    @click="exitKabupaten"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Kembali ke Peta Jabar</span>
                </button>

                <button
                    type="button"
                    @click="toggleFullscreen"
                    class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            :d="fullscreen ? 'M6 18L18 6M6 6l12 12' : 'M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4'"
                        />
                    </svg>
                    <span>{{ fullscreen ? 'Tutup Layar Penuh' : 'Layar Penuh Peta' }}</span>
                </button>
            </div>
        </div>

        <!-- Layer Switcher + Toolbar -->
        <div class="px-5 sm:px-6 py-3 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center gap-3 justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <div v-if="!hideLayerToggle" class="flex items-center gap-1 bg-white border border-slate-200 rounded-xl p-1 text-[11px] font-bold shadow-2xs">
                    <button
                        type="button"
                        @click="switchLayer('kwarda')"
                        :class="activeLayer === 'kwarda' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 transition"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" />
                        </svg>
                        <span>LAYER KWARDA</span>
                    </button>
                    <button
                        type="button"
                        @click="switchLayer('kwarcab')"
                        :class="activeLayer === 'kwarcab' ? 'bg-purple-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 transition"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>LAYER KWARCAB</span>
                    </button>
                </div>

                <div class="flex items-center gap-1 bg-slate-900 rounded-xl p-1 text-[11px] font-semibold">
                    <button
                        type="button"
                        @click="mapMode = 'perencanaan'"
                        :class="mapMode === 'perencanaan' ? 'bg-purple-700 text-white' : 'text-slate-300 hover:text-white'"
                        class="rounded-lg px-3 py-1.5 transition"
                    >
                        PERENCANAAN
                    </button>
                    <button
                        type="button"
                        @click="mapMode = 'realisasi'"
                        :class="mapMode === 'realisasi' ? 'bg-purple-600 text-white' : 'text-slate-300 hover:text-white'"
                        class="rounded-lg px-3 py-1.5 transition"
                    >
                        REALISASI
                    </button>
                    <button
                        type="button"
                        @click="mapMode = 'ketercapaian'"
                        :class="mapMode === 'ketercapaian' ? 'bg-amber-600 text-white' : 'text-slate-300 hover:text-white'"
                        class="rounded-lg px-3 py-1.5 transition"
                    >
                        KETERCAPAIAN
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select
                    v-model="focusRegion"
                    @change="handleDropdownChange"
                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 focus:border-purple-600 focus:outline-none"
                >
                    <option value="all">-- Fokus Kab/Kota --</option>
                    <option v-for="r in allRegionNames" :key="r.id" :value="r.nama">
                        {{ r.nama }}
                    </option>
                </select>

                <div class="flex items-center gap-1 bg-white border border-slate-200 rounded-lg p-0.5 text-[11px] font-semibold">
                    <button
                        type="button"
                        @click="categoryFilter = 'all'"
                        :class="categoryFilter === 'all' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                        class="rounded-md px-2 py-1 transition"
                    >
                        Semua
                    </button>
                    <button
                        type="button"
                        @click="categoryFilter = 'lumpat'"
                        :class="categoryFilter === 'lumpat' ? 'bg-emerald-600 text-white' : 'text-emerald-700 hover:bg-emerald-50'"
                        class="rounded-md px-2 py-1 transition"
                    >
                        Lumpat
                    </button>
                    <button
                        type="button"
                        @click="categoryFilter = 'lempang'"
                        :class="categoryFilter === 'lempang' ? 'bg-amber-500 text-white' : 'text-amber-700 hover:bg-amber-50'"
                        class="rounded-md px-2 py-1 transition"
                    >
                        Lempang
                    </button>
                    <button
                        type="button"
                        @click="categoryFilter = 'ngorondang'"
                        :class="categoryFilter === 'ngorondang' ? 'bg-red-600 text-white' : 'text-red-700 hover:bg-red-50'"
                        class="rounded-md px-2 py-1 transition"
                    >
                        Ngorondang
                    </button>
                </div>

                <button
                    type="button"
                    @click="resetFilters"
                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 transition"
                >
                    Reset
                </button>
            </div>
        </div>

        <!-- Real Leaflet + Satellite Map Canvas -->
        <div class="relative flex-1 min-h-[320px] sm:min-h-[440px] bg-slate-100">
            <div ref="mapContainer" class="w-full h-[320px] sm:h-[440px] z-0" :class="fullscreen ? '!h-full' : ''" />

            <!-- Floating Legend Bottom-Left -->
            <div class="hidden sm:block absolute bottom-6 left-4 z-[450] rounded-xl bg-white/95 backdrop-blur-xs border border-slate-200/90 p-3 shadow-md text-[11px] space-y-1.5">
                <p class="font-bold uppercase tracking-wider text-slate-500 text-[10px]">
                    <template v-if="!zoomedRegionName && activeLayer === 'kwarda' && mapMode === 'perencanaan'">
                        Legenda: Pagu Usulan
                    </template>
                    <template v-else-if="!zoomedRegionName && activeLayer === 'kwarda' && mapMode === 'realisasi'">
                        Legenda: Serapan Anggaran
                    </template>
                    <template v-else>
                        Legenda: Kategori Kinerja
                    </template>
                </p>
                <template v-if="!zoomedRegionName && activeLayer === 'kwarda' && mapMode === 'perencanaan'">
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-[#1e3a8a]" /> ≥ Rp 500 Juta</div>
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-[#2563eb]" /> Rp 200 - 500 Jt</div>
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-[#38bdf8]" /> Rp 50 - 200 Jt</div>
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-[#7dd3fc]" /> &lt; Rp 50 Juta</div>
                    <div class="flex items-center gap-2 text-slate-500"><span class="w-2.5 h-2.5 rounded-full bg-[#94a3b8]" /> Nol / Belum Ada</div>
                </template>
                <template v-else-if="!zoomedRegionName && activeLayer === 'kwarda' && mapMode === 'realisasi'">
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-[#059669]" /> ≥ 80% (Tinggi)</div>
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-[#0d9488]" /> 50% - 79% (Sedang)</div>
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-[#f59e0b]" /> 1% - 49% (Awal)</div>
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-[#cbd5e1]" /> 0% (Belum Terserap)</div>
                    <div class="flex items-center gap-2 text-slate-500"><span class="w-2.5 h-2.5 rounded-full bg-[#64748b]" /> Tidak Ada Pagu</div>
                </template>
                <template v-else>
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500" /> Lumpat (≥ 80%)</div>
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-amber-500" /> Lempang (50–79%)</div>
                    <div class="flex items-center gap-2 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-red-500" /> Ngorondang (&lt; 50%)</div>
                </template>
            </div>

            <!-- Floating Summary Pill Bottom-Right (above zoom controls) -->
            <div class="hidden sm:flex items-center gap-2 absolute bottom-6 right-14 z-[450] rounded-full bg-slate-900/95 text-white px-4 py-2 text-xs font-medium shadow-md">
                <span class="w-2 h-2 rounded-full bg-emerald-400" />
                <span>{{ summaryPill }}</span>
            </div>
        </div>

        <!-- Selected Region / Pin Detail Bar -->
        <div class="px-5 sm:px-6 py-4 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-4">
            <template v-if="selectedPin">
                <div class="min-w-0 max-w-xl">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-600">
                        Kegiatan #{{ selectedPin.nomor }} · {{ zoomedRegionName }}
                    </p>
                    <p class="text-sm font-bold text-slate-900 mt-0.5">{{ selectedPin.nama_titik }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ selectedPin.kegiatan_nama }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ selectedPin.lokasi }} · {{ selectedPin.waktu }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-6 text-xs">
                    <div>
                        <span class="text-slate-400 block">Alokasi NPHD</span>
                        <span class="font-semibold text-slate-900">{{ formatRupiah(selectedPin.anggaran_nphd) }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Target Peserta</span>
                        <span class="font-semibold text-slate-900">{{ selectedPin.peserta }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Progres</span>
                        <span class="font-semibold text-purple-700">{{ selectedPin.progres }}%</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Kategori</span>
                        <span class="font-bold uppercase text-slate-900">{{ selectedPin.kategori }}</span>
                    </div>
                </div>
            </template>

            <template v-else-if="activeDetail">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        {{ activeLayer === 'kwarda' ? 'Detail Wilayah · Layer Kwarda' : 'Detail Kwartir Cabang · Layer Kwarcab' }}
                    </p>
                    <p class="text-sm font-bold text-slate-900 mt-0.5">
                        {{ activeLayer === 'kwarcab' && activeDetail.stat?.kwarcab ? activeDetail.stat.kwarcab : activeDetail.nama }}
                    </p>
                </div>

                <div v-if="activeDetail.stat" class="flex flex-wrap items-center gap-6 text-xs">
                    <div v-if="activeLayer === 'kwarcab'">
                        <span class="text-slate-400 block">Gugus Depan</span>
                        <span class="font-semibold text-slate-900">{{ formatNumber(activeDetail.stat.gudep) }} Gudep</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Kegiatan</span>
                        <span class="font-semibold text-slate-900">{{ activeDetail.stat.kegiatan }} kegiatan</span>
                    </div>
                    <div v-if="activeLayer === 'kwarda'">
                        <span class="text-slate-400 block">Anggaran Pagu</span>
                        <span class="font-semibold text-slate-900">{{ formatRupiah(activeDetail.stat.anggaran_pagu) }}</span>
                    </div>
                    <div v-if="activeLayer === 'kwarda'">
                        <span class="text-slate-400 block">Realisasi</span>
                        <span class="font-semibold text-purple-700">{{ formatRupiah(activeDetail.stat.anggaran_serapan) }}</span>
                    </div>
                    <div v-else>
                        <span class="text-slate-400 block">Anggaran Cabang</span>
                        <span class="font-semibold text-purple-700">{{ formatRupiah(activeDetail.stat.anggaran_cabang) }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Kategori</span>
                        <span class="font-bold text-slate-900">{{ activeDetail.stat.kategori_label }} ({{ activeDetail.stat.progres }}%)</span>
                    </div>
                </div>
                <p v-else class="text-xs text-slate-500">
                    <template v-if="districtPins.length">
                        Menampilkan {{ districtPins.length }} titik kegiatan di {{ activeDetail.nama }}. Klik salah satu titik pada peta untuk melihat detail.
                    </template>
                    <template v-else>
                        Belum ada kegiatan terdaftar di {{ activeDetail.nama }} pada periode terpilih.
                    </template>
                </p>
            </template>

            <p v-else class="text-xs text-slate-500">
                Total <span class="font-semibold text-slate-800">{{ allRegionNames.length }} Kabupaten/Kota</span> Jawa Barat dimuat di OpenStreetMap. Klik wilayah (termasuk Kota Cimahi, Bandung, dll.) untuk melihat titik lokasinya.
            </p>
        </div>
    </div>
</template>
