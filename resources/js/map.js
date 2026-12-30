import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const TILE_TIMEOUT_MS = 12000;
const LAYER_TIMEOUT_MS = 10000;
const LOCATION_ZOOM = 16;

const GEOLOCATION_MESSAGES = {
    1: 'Izin lokasi ditolak. Aktifkan izin lokasi di pengaturan browser bila ingin mencoba lagi.',
    2: 'Lokasi tidak tersedia. Perangkat atau jaringan tidak dapat menentukan posisi saat ini.',
    3: 'Permintaan lokasi melebihi batas waktu. Coba lagi di area dengan sinyal lebih baik.',
};

const KNOWN_FIELDS = [
    { key: 'surface', label: 'Jenis permukaan' },
    { key: 'smoothness', label: 'Kerataan permukaan' },
    { key: 'width', label: 'Lebar jalur' },
    { key: 'est_width', label: 'Perkiraan lebar jalur' },
    { key: 'incline', label: 'Kemiringan' },
    { key: 'kerb', label: 'Kerb' },
    { key: 'wheelchair', label: 'Akses kursi roda menurut tag OSM' },
    { key: 'tactile_paving', label: 'Ubin pemandu' },
    { key: 'lit', label: 'Penerangan' },
    { key: 'access', label: 'Akses umum' },
    { key: 'foot', label: 'Izin pejalan kaki' },
    { key: 'crossing', label: 'Jenis penyeberangan' },
    { key: 'step_count', label: 'Jumlah anak tangga' },
    { key: 'handrail', label: 'Pegangan' },
    { key: 'ramp', label: 'Ramp' },
];

const TAG_LABELS = {
    name: 'Nama',
    highway: 'Jenis highway',
    footway: 'Subtipe footway',
    surface: 'Permukaan',
    smoothness: 'Kerataan permukaan',
    width: 'Lebar',
    est_width: 'Perkiraan lebar',
    incline: 'Kemiringan',
    kerb: 'Kerb',
    wheelchair: 'Akses kursi roda menurut OSM',
    tactile_paving: 'Ubin pemandu',
    access: 'Akses umum',
    foot: 'Izin pejalan kaki',
    sidewalk: 'Metadata trotoar jalan',
    'sidewalk:left': 'Metadata trotoar kiri jalan',
    'sidewalk:right': 'Metadata trotoar kanan jalan',
    'sidewalk:both': 'Metadata trotoar kedua sisi jalan',
    crossing: 'Jenis penyeberangan',
    lit: 'Penerangan',
    segregated: 'Pemisahan jalur',
    step_count: 'Jumlah anak tangga',
    handrail: 'Pegangan',
    ramp: 'Ramp',
    opening: 'Bukaan',
    check_date: 'Tanggal pemeriksaan OSM',
    'survey:date': 'Tanggal survei OSM',
};

const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function parseConfig(root) {
    const source = document.getElementById('map-config');

    if (!source) {
        throw new Error('Map configuration is missing.');
    }

    const config = JSON.parse(source.textContent);
    const latitude = Number(config?.center?.lat);
    const longitude = Number(config?.center?.lng);
    const minZoom = Number(config?.min_zoom);
    const maxZoom = Number(config?.tile?.max_zoom);
    const zoom = Number(config?.zoom);
    const tileUrl = config?.tile?.url;
    const dataUrl = config?.data?.url;

    if (
        !Number.isFinite(latitude)
        || latitude < -90
        || latitude > 90
        || !Number.isFinite(longitude)
        || longitude < -180
        || longitude > 180
    ) {
        throw new Error('Map center is invalid.');
    }

    if (!Number.isFinite(minZoom) || !Number.isFinite(maxZoom) || minZoom > maxZoom) {
        throw new Error('Map zoom range is invalid.');
    }

    if (typeof tileUrl !== 'string' || !tileUrl.startsWith('https://') || !tileUrl.includes('{z}') || !tileUrl.includes('{x}') || !tileUrl.includes('{y}')) {
        throw new Error('Tile URL is invalid.');
    }

    if (typeof dataUrl !== 'string' || !dataUrl.startsWith('/') || dataUrl.startsWith('//')) {
        throw new Error('Data endpoint is invalid.');
    }

    const classifications = {};

    if (config?.data?.classifications && typeof config.data.classifications === 'object') {
        for (const [key, style] of Object.entries(config.data.classifications)) {
            const weight = Number(style?.weight);

            if (typeof style?.label !== 'string' || typeof style?.color !== 'string' || !Number.isFinite(weight) || weight <= 0) {
                continue;
            }

            classifications[key] = {
                label: style.label,
                description: typeof style.description === 'string' ? style.description : '',
                color: style.color,
                weight,
                dashArray: typeof style.dash_array === 'string' && style.dash_array.trim() !== '' ? style.dash_array : null,
            };
        }
    }

    const requestedLimit = Number(config?.data?.default_limit);
    const limit = Number.isFinite(requestedLimit) && requestedLimit > 0 ? Math.floor(requestedLimit) : 500;

    return {
        center: L.latLng(latitude, longitude),
        zoom: clamp(Number.isFinite(zoom) ? zoom : minZoom, minZoom, maxZoom),
        minZoom,
        maxZoom,
        tile: {
            url: tileUrl,
            attribution: typeof config?.tile?.attribution === 'string' ? config.tile.attribution : '',
        },
        data: {
            url: dataUrl,
            limit,
            classifications,
        },
    };
}

export function initMap(root) {
    if (!root || root.dataset.mapInitialized === 'true') {
        return null;
    }

    root.dataset.mapInitialized = 'true';

    const container = root.querySelector('[data-map-canvas]');
    const feedback = root.querySelector('[data-map-feedback]');
    const loadingPanel = root.querySelector('[data-map-loading]');
    const errorPanel = root.querySelector('[data-map-error]');
    const errorMessage = root.querySelector('[data-map-error-message]');
    const retryButton = root.querySelector('[data-map-retry]');
    const messageRegion = root.querySelector('[data-map-message]');
    const zoomInButton = root.querySelector('[data-map-control="zoom-in"]');
    const zoomOutButton = root.querySelector('[data-map-control="zoom-out"]');
    const resetButton = root.querySelector('[data-map-control="reset"]');
    const locationButton = root.querySelector('[data-map-control="location"]');
    const locationLabel = root.querySelector('[data-location-label]');
    const controls = root.querySelectorAll('[data-map-control]');
    const layerPanel = root.querySelector('[data-layer-panel]');
    const layerLoading = root.querySelector('[data-layer-loading]');
    const layerReady = root.querySelector('[data-layer-ready]');
    const layerCount = root.querySelector('[data-layer-count]');
    const layerEmpty = root.querySelector('[data-layer-empty]');
    const layerError = root.querySelector('[data-layer-error]');
    const layerErrorMessage = root.querySelector('[data-layer-error-message]');
    const layerRetryButton = root.querySelector('[data-layer-retry]');
    const detailPanel = document.querySelector('[data-feature-detail]');
    const detailName = document.querySelector('[data-feature-name]');
    const detailClassification = document.querySelector('[data-feature-classification]');
    const detailDescription = document.querySelector('[data-feature-description]');
    const detailHighway = document.querySelector('[data-feature-highway]');
    const detailSource = document.querySelector('[data-feature-source]');
    const detailUpdated = document.querySelector('[data-feature-updated]');
    const detailSynced = document.querySelector('[data-feature-synced]');
    const detailTags = document.querySelector('[data-feature-tags]');
    const detailTagsEmpty = document.querySelector('[data-feature-tags-empty]');
    const detailUnknown = document.querySelector('[data-feature-unknown]');
    const detailClose = document.querySelector('[data-feature-close]');

    let map = null;
    let tileLayer = null;
    let userLocationLayer = null;
    let dataLayer = null;
    let dataGeoJsonLayer = null;
    let selectedLayer = null;
    let selectedFeature = null;
    let reportLayer = null;
    let reportMarker = null;
    let reportPickMode = false;
    let reportPickCallback = null;
    let reportSelectedLayer = null;
    let reportSelectedFeature = null;
    let layerAbortController = null;
    let layerTimeoutId = null;
    let layerRequestId = 0;
    let tileTimeoutId = null;
    let resizeFrameId = 0;
    let resizeObserver = null;
    let state = 'loading';
    let cycleLoaded = 0;
    let cycleFailed = 0;
    let isLocating = false;
    let focusMapOnReady = false;
    let disposed = false;
    const supportsGeolocation = 'geolocation' in navigator && typeof navigator.geolocation?.getCurrentPosition === 'function';

    const setMessage = (message) => {
        if (messageRegion) {
            messageRegion.textContent = message;
        }
    };

    const setText = (element, value) => {
        if (element) {
            element.textContent = value;
        }
    };

    const setControlsAvailable = (available) => {
        controls.forEach((control) => {
            control.disabled = !available;
        });

        if (available && map) {
            if (zoomOutButton) {
                zoomOutButton.disabled = map.getZoom() <= map.getMinZoom();
            }

            if (zoomInButton) {
                zoomInButton.disabled = map.getZoom() >= map.getMaxZoom();
            }

            if (locationButton) {
                locationButton.disabled = !supportsGeolocation;
            }
        }
    };

    const setCanvasInteractive = (interactive) => {
        if (!container) {
            return;
        }

        container.inert = !interactive;

        if (interactive) {
            container.removeAttribute('aria-hidden');
        } else {
            container.setAttribute('aria-hidden', 'true');
        }
    };

    const clearTileTimeout = () => {
        if (tileTimeoutId !== null) {
            window.clearTimeout(tileTimeoutId);
            tileTimeoutId = null;
        }
    };

    const armTileTimeout = () => {
        clearTileTimeout();

        tileTimeoutId = window.setTimeout(() => {
            if (state === 'loading' && cycleLoaded === 0) {
                showError('Peta dasar belum selesai dimuat. Periksa koneksi internet Anda, lalu coba lagi.');
            }
        }, TILE_TIMEOUT_MS);
    };

    const showLoading = () => {
        state = 'loading';
        root.dataset.mapState = 'loading';
        root.setAttribute('aria-busy', 'true');
        setControlsAvailable(false);
        setCanvasInteractive(false);

        if (feedback) {
            feedback.hidden = false;
        }

        if (loadingPanel) {
            loadingPanel.hidden = false;
        }

        if (errorPanel) {
            errorPanel.hidden = true;
        }
    };

    const showReady = () => {
        const shouldFocusMap = focusMapOnReady;

        state = 'ready';
        focusMapOnReady = false;
        clearTileTimeout();
        root.dataset.mapState = 'ready';
        root.setAttribute('aria-busy', 'false');
        setControlsAvailable(true);
        setCanvasInteractive(true);

        if (feedback) {
            feedback.hidden = true;
        }

        if (shouldFocusMap && container) {
            container.focus({ preventScroll: true });
        }
    };

    const showError = (message) => {
        state = 'error';
        clearTileTimeout();
        root.dataset.mapState = 'error';
        root.setAttribute('aria-busy', 'false');
        setControlsAvailable(false);
        setCanvasInteractive(false);

        if (container && container.contains(document.activeElement) && retryButton) {
            retryButton.focus({ preventScroll: true });
        }

        if (feedback) {
            feedback.hidden = false;
        }

        if (loadingPanel) {
            loadingPanel.hidden = true;
        }

        if (errorPanel) {
            errorPanel.hidden = false;
        }

        if (errorMessage) {
            errorMessage.textContent = message;
        }
    };

    const setLayerState = (nextState) => {
        if (layerPanel) {
            layerPanel.dataset.layerState = nextState;
            layerPanel.setAttribute('aria-busy', String(nextState === 'loading'));
        }

        if (layerLoading) {
            layerLoading.hidden = nextState !== 'loading';
        }

        if (layerReady) {
            layerReady.hidden = nextState !== 'ready';
        }

        if (layerEmpty) {
            layerEmpty.hidden = nextState !== 'empty';
        }

        if (layerError) {
            layerError.hidden = nextState !== 'error';
        }
    };

    const clearLayerTimeout = () => {
        if (layerTimeoutId !== null) {
            window.clearTimeout(layerTimeoutId);
            layerTimeoutId = null;
        }
    };

    const showLayerConfigError = (message) => {
        setText(layerErrorMessage, message);
        setLayerState('error');

        if (layerRetryButton) {
            layerRetryButton.hidden = true;
        }
    };

    let config;

    try {
        config = parseConfig(root);
    } catch {
        showError('Konfigurasi peta tidak dapat dibaca. Muat ulang halaman atau hubungi pengelola aplikasi.');
        showLayerConfigError('Konfigurasi peta tidak dapat dibaca.');
        return null;
    }

    if (!container) {
        showError('Peta tidak dapat dimuat karena elemen peta tidak lengkap. Muat ulang halaman untuk mencoba lagi.');
        showLayerConfigError('Elemen peta tidak lengkap.');
        return null;
    }

    const styleForFeature = (feature) => {
        const classificationKey = feature?.properties?.classification;
        const style = config.data.classifications[classificationKey];

        if (!style) {
            return { color: '#4f625c', weight: 4, dashArray: null, opacity: 0.95, lineCap: 'round', lineJoin: 'round' };
        }

        return {
            color: style.color,
            weight: style.weight,
            dashArray: style.dashArray,
            opacity: 0.95,
            lineCap: 'round',
            lineJoin: 'round',
            bubblingMouseEvents: false,
        };
    };

    const featureLabel = (feature) => {
        const props = feature?.properties ?? {};
        const style = config.data.classifications[props.classification];
        const label = style?.label ?? props.classification_label ?? 'Jalur OSM';
        const name = typeof props.name === 'string' && props.name.trim() !== '' ? props.name.trim() : null;

        return name ? `${label}: ${name}` : label;
    };

    const formatDateTime = (value) => {
        if (typeof value !== 'string' || value.trim() === '') {
            return 'Tidak diketahui';
        }

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) {
            return 'Tidak diketahui';
        }

        try {
            const formatted = new Intl.DateTimeFormat('id-ID', {
                dateStyle: 'medium',
                timeStyle: 'short',
                timeZone: 'UTC',
            }).format(date);

            return `${formatted} UTC`;
        } catch {
            return date.toISOString();
        }
    };

    const populateDetail = (feature) => {
        if (!detailPanel) {
            return;
        }

        const props = feature?.properties ?? {};
        const style = config.data.classifications[props.classification];
        const name = typeof props.name === 'string' && props.name.trim() !== '' ? props.name.trim() : 'Tanpa nama di OSM';

        setText(detailName, name);
        setText(detailClassification, style?.label ?? props.classification_label ?? 'Klasifikasi tidak diketahui');
        setText(detailDescription, style?.description ?? 'Klasifikasi objek OSM belum tersedia.');
        setText(detailHighway, typeof props.highway_type === 'string' && props.highway_type.trim() !== '' ? props.highway_type : 'Tidak diketahui');
        setText(detailUpdated, formatDateTime(props.source_updated_at));
        setText(detailSynced, formatDateTime(props.last_synced_at));

        if (detailSource) {
            const sourceType = ['node', 'way', 'relation'].includes(props.source_type) ? props.source_type : null;
            const sourceId = typeof props.source_id === 'string' && /^\d+$/.test(props.source_id) ? props.source_id : null;

            if (sourceType && sourceId) {
                detailSource.href = `https://www.openstreetmap.org/${sourceType}/${sourceId}`;
                detailSource.textContent = `OpenStreetMap (${sourceType} ${sourceId})`;
            } else {
                detailSource.href = 'https://www.openstreetmap.org/copyright';
                detailSource.textContent = 'OpenStreetMap';
            }
        }

        const tags = props.tags && typeof props.tags === 'object' && !Array.isArray(props.tags) ? props.tags : {};
        const tagEntries = Object.entries(tags).filter(([, value]) => typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean');

        if (detailTags) {
            detailTags.replaceChildren();

            for (const [key, value] of tagEntries) {
                const row = document.createElement('div');
                row.className = 'py-2';
                const term = document.createElement('dt');
                term.className = 'font-bold text-forest';
                term.textContent = TAG_LABELS[key] ? `${TAG_LABELS[key]} (${key})` : key;
                const description = document.createElement('dd');
                description.className = 'mt-0.5 break-words text-muted';
                description.textContent = String(value);
                row.append(term, description);
                detailTags.append(row);
            }
        }

        if (detailTagsEmpty) {
            detailTagsEmpty.hidden = tagEntries.length > 0;
        }

        if (detailUnknown) {
            const tagKeys = new Set(tagEntries.map(([key]) => key));
            const missingFields = KNOWN_FIELDS.filter((field) => !tagKeys.has(field.key));
            detailUnknown.replaceChildren();

            if (missingFields.length === 0) {
                const item = document.createElement('li');
                item.textContent = 'Semua atribut relevan yang dipantau tercatat di OSM.';
                detailUnknown.append(item);
            } else {
                for (const field of missingFields) {
                    const item = document.createElement('li');
                    item.textContent = field.label;
                    detailUnknown.append(item);
                }
            }
        }

        detailPanel.hidden = false;

        if (window.matchMedia('(max-width: 1023px)').matches) {
            detailPanel.scrollIntoView({
                behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                block: 'nearest',
            });
        }
    };

    const closeDetail = (restoreFocus = false) => {
        const previousLayer = selectedLayer;

        if (selectedLayer && selectedFeature) {
            selectedLayer.setStyle(styleForFeature(selectedFeature));
            selectedLayer.getElement()?.classList.remove('rr-map-segment--selected');
        }

        selectedLayer = null;
        selectedFeature = null;

        if (detailPanel) {
            detailPanel.hidden = true;
        }

        if (restoreFocus) {
            const target = previousLayer?.getElement?.() ?? container;

            if (target && typeof target.focus === 'function') {
                target.focus({ preventScroll: true });
            }
        }
    };

    const selectFeature = (feature, layer, focusLayer = false) => {
        if (selectedLayer && selectedLayer !== layer) {
            selectedLayer.setStyle(styleForFeature(selectedFeature));
            selectedLayer.getElement()?.classList.remove('rr-map-segment--selected');
        }

        selectedLayer = layer;
        selectedFeature = feature;

        const element = layer.getElement();
        const shouldFocus = focusLayer || element === document.activeElement;
        const baseStyle = styleForFeature(feature);
        layer.setStyle({ ...baseStyle, weight: baseStyle.weight + 2 });
        element?.classList.add('rr-map-segment--selected');
        layer.bringToFront();

        if (shouldFocus && element) {
            element.focus({ preventScroll: true });
        }

        populateDetail(feature);
    };

    const syncSegmentLabel = (element) => {
        if (!element) {
            return;
        }

        if (!element.dataset.rrBaseLabel) {
            element.dataset.rrBaseLabel = element.getAttribute('aria-label') ?? '';
        }

        const baseLabel = element.dataset.rrBaseLabel;

        if (reportPickMode) {
            const cleanLabel = baseLabel.replace(/\s*Tekan Enter untuk melihat detail\.?\s*$/u, '').trim();
            element.setAttribute('aria-label', `${cleanLabel}. Tekan Enter untuk memilih segmen ini untuk laporan.`);
        } else {
            element.setAttribute('aria-label', baseLabel);
        }
    };

    const syncAllSegmentLabels = () => {
        root.querySelectorAll('.rr-map-segment').forEach((element) => syncSegmentLabel(element));
    };

    const reportMarkerIcon = L.divIcon({
        className: 'rr-report-marker-wrap',
        html: '<span class="rr-report-marker-pin" aria-hidden="true"></span>',
        iconSize: [30, 38],
        iconAnchor: [15, 36],
        tooltipAnchor: [0, -32],
    });

    const notifyReportPick = (payload) => {
        if (typeof reportPickCallback === 'function') {
            reportPickCallback(payload);
        }
    };

    const clearReportSegmentSelection = () => {
        if (reportSelectedLayer && reportSelectedFeature) {
            reportSelectedLayer.setStyle(styleForFeature(reportSelectedFeature));
            reportSelectedLayer.getElement()?.classList.remove('rr-map-segment--report-selected');
        }

        reportSelectedLayer = null;
        reportSelectedFeature = null;
    };

    const highlightReportSegment = (feature, layer) => {
        clearReportSegmentSelection();
        const baseStyle = styleForFeature(feature);
        reportSelectedLayer = layer;
        reportSelectedFeature = feature;
        layer.setStyle({ ...baseStyle, weight: baseStyle.weight + 3 });
        layer.getElement()?.classList.add('rr-map-segment--report-selected');
        layer.bringToFront();
    };

    const setReportMarker = (latlng, { center = false } = {}) => {
        if (!map || !reportLayer) {
            return;
        }

        const latitude = Number(latlng?.lat);
        const longitude = Number(latlng?.lng);

        if (!Number.isFinite(latitude) || latitude < -90 || latitude > 90 || !Number.isFinite(longitude) || longitude < -180 || longitude > 180) {
            return;
        }

        const point = L.latLng(latitude, longitude);

        if (!reportMarker) {
            reportMarker = L.marker(point, {
                draggable: true,
                icon: reportMarkerIcon,
                keyboard: false,
                bubblingMouseEvents: false,
                title: 'Lokasi laporan',
                alt: 'Lokasi laporan',
            }).addTo(reportLayer);

            reportMarker.bindTooltip('Lokasi laporan', {
                direction: 'top',
                offset: L.point(0, -30),
                className: 'rr-map-label',
            });

            reportMarker.on('dragend', () => {
                if (!reportMarker) {
                    return;
                }

                const next = reportMarker.getLatLng();
                clearReportSegmentSelection();
                notifyReportPick({ kind: 'point', lat: next.lat, lng: next.lng });
                setMessage('Lokasi laporan dipindahkan. Koordinat diperbarui di formulir.');
            });
        } else {
            reportMarker.setLatLng(point);
        }

        if (center) {
            map.setView(point, clamp(Math.max(map.getZoom(), LOCATION_ZOOM), config.minZoom, config.maxZoom), {
                animate: !prefersReducedMotion(),
            });
        }
    };

    const clearReportMarker = () => {
        if (reportMarker && reportLayer) {
            reportLayer.removeLayer(reportMarker);
        }

        reportMarker = null;
        clearReportSegmentSelection();
    };

    const lineMidpoint = (geometry) => {
        const coordinates = geometry?.coordinates;

        if (!Array.isArray(coordinates) || coordinates.length === 0) {
            return null;
        }

        const points = [];

        for (const position of coordinates) {
            if (!Array.isArray(position) || position.length < 2) {
                continue;
            }

            const lng = Number(position[0]);
            const lat = Number(position[1]);

            if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                points.push(L.latLng(lat, lng));
            }
        }

        if (points.length === 0) {
            return null;
        }

        if (points.length === 1) {
            return points[0];
        }

        const distances = [];
        let total = 0;

        for (let index = 1; index < points.length; index += 1) {
            const distance = points[index - 1].distanceTo(points[index]);
            distances.push(distance);
            total += distance;
        }

        if (total <= 0) {
            return points[0];
        }

        let target = total / 2;

        for (let index = 1; index < points.length; index += 1) {
            const distance = distances[index - 1];

            if (target <= distance) {
                const ratio = distance === 0 ? 0 : target / distance;
                return L.latLng(
                    points[index - 1].lat + ((points[index].lat - points[index - 1].lat) * ratio),
                    points[index - 1].lng + ((points[index].lng - points[index - 1].lng) * ratio),
                );
            }

            target -= distance;
        }

        return points[points.length - 1];
    };

    const selectReportSegment = (feature, layer) => {
        const midpoint = lineMidpoint(feature?.geometry);

        if (!midpoint) {
            setMessage('Segmen ini tidak memiliki geometri yang dapat dipakai sebagai lokasi laporan.');
            return;
        }

        const props = feature?.properties ?? {};
        const style = config.data.classifications[props.classification];
        const name = typeof props.name === 'string' && props.name.trim() !== '' ? props.name.trim() : null;
        const classificationLabel = style?.label ?? props.classification_label ?? 'Segmen OSM';
        const segmentId = Number(feature?.id);
        const sourceId = typeof props.source_id === 'string' && props.source_id !== '' ? props.source_id : null;

        setReportMarker(midpoint, { center: false });
        highlightReportSegment(feature, layer);
        notifyReportPick({
            kind: 'segment',
            segmentId: Number.isInteger(segmentId) && segmentId > 0 ? segmentId : null,
            lat: midpoint.lat,
            lng: midpoint.lng,
            name,
            classificationLabel,
            sourceId,
        });
        setMessage('Segmen OSM dipilih sebagai lokasi laporan.');
    };

    const setReportPickMode = (active) => {
        reportPickMode = Boolean(active);
        root.dataset.reportPickMode = String(reportPickMode);

        if (container) {
            container.classList.toggle('rr-map--picking', reportPickMode);
        }

        if (reportPickMode && selectedFeature) {
            closeDetail();
        }

        syncAllSegmentLabels();

        if (reportPickMode) {
            setMessage('Mode pilih lokasi laporan aktif. Klik peta untuk menandai titik atau pilih segmen OSM.');
        } else {
            setMessage('Mode pilih lokasi laporan selesai.');
        }
    };

    const decorateSegmentLayer = (layer, feature) => {
        const element = layer.getElement?.();

        if (!element || element.dataset.rrSegmentReady === 'true') {
            return;
        }

        element.dataset.rrSegmentReady = 'true';
        element.classList.add('rr-map-segment');
        element.setAttribute('tabindex', '0');
        element.setAttribute('role', 'button');

        const props = feature?.properties ?? {};
        const style = config.data.classifications[props.classification];
        const label = style?.label ?? props.classification_label ?? 'Jalur OSM';
        const name = typeof props.name === 'string' && props.name.trim() !== '' ? props.name.trim() : 'tanpa nama';
        const sourceId = typeof props.source_id === 'string' && props.source_id !== '' ? props.source_id : 'tidak diketahui';
        element.dataset.rrBaseLabel = `${label}, ${name}, way OSM ${sourceId}. Tekan Enter untuk melihat detail.`;
        syncSegmentLabel(element);

        element.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();

                if (reportPickMode) {
                    selectReportSegment(feature, layer);
                    return;
                }

                selectFeature(feature, layer, true);
            }
        });
    };

    const clearFeatureLayers = () => {
        closeDetail();

        if (dataGeoJsonLayer && dataLayer) {
            dataLayer.removeLayer(dataGeoJsonLayer);
        }

        dataGeoJsonLayer = null;
    };

    const parseFeatureCollection = (payload) => {
        if (!payload || payload.type !== 'FeatureCollection' || !Array.isArray(payload.features)) {
            throw new Error('Invalid FeatureCollection.');
        }

        const features = [];

        for (const feature of payload.features) {
            if (!feature || feature.type !== 'Feature' || !feature.geometry || feature.geometry.type !== 'LineString') {
                continue;
            }

            if (!Array.isArray(feature.geometry.coordinates) || feature.geometry.coordinates.length < 2) {
                continue;
            }

            const coordinatesValid = feature.geometry.coordinates.every((position) => (
                Array.isArray(position)
                && position.length >= 2
                && typeof position[0] === 'number'
                && typeof position[1] === 'number'
                && Number.isFinite(position[0])
                && Number.isFinite(position[1])
                && position[0] >= -180
                && position[0] <= 180
                && position[1] >= -90
                && position[1] <= 90
            ));

            if (!coordinatesValid) {
                continue;
            }

            const props = feature.properties && typeof feature.properties === 'object' ? feature.properties : {};
            const classification = typeof props.classification === 'string' ? props.classification : '';

            if (!config.data.classifications[classification]) {
                continue;
            }

            features.push(feature);
        }

        if (payload.features.length > 0 && features.length === 0) {
            throw new Error('No valid features.');
        }

        return features;
    };

    const renderFeatures = (features) => {
        clearFeatureLayers();

        if (!dataLayer) {
            return;
        }

        dataGeoJsonLayer = L.geoJSON({ type: 'FeatureCollection', features }, {
            style: (feature) => styleForFeature(feature),
            onEachFeature: (feature, layer) => {
                const baseStyle = styleForFeature(feature);
                const tooltip = document.createElement('span');
                tooltip.textContent = featureLabel(feature);

                layer.bindTooltip(tooltip, {
                    sticky: true,
                    className: 'rr-map-tooltip',
                });

                layer.on('click', () => {
                    if (reportPickMode) {
                        selectReportSegment(feature, layer);
                        return;
                    }

                    selectFeature(feature, layer);
                });
                layer.on('mouseover', () => {
                    if (layer !== selectedLayer) {
                        layer.setStyle({ weight: baseStyle.weight + 1 });
                    }
                });
                layer.on('mouseout', () => {
                    if (layer !== selectedLayer) {
                        layer.setStyle(baseStyle);
                    }
                });
                layer.on('add', () => decorateSegmentLayer(layer, feature));
            },
        }).addTo(dataLayer);
    };

    const showLayerError = (message) => {
        setText(layerErrorMessage, message);
        setLayerState('error');
    };

    const buildDataUrl = () => {
        const url = new URL(config.data.url, window.location.origin);
        url.searchParams.set('limit', String(config.data.limit));

        return url.toString();
    };

    const loadDataLayer = async () => {
        if (!dataLayer || disposed) {
            return;
        }

        layerRequestId += 1;
        const requestId = layerRequestId;

        if (layerAbortController) {
            layerAbortController.abort();
        }

        layerAbortController = new AbortController();
        clearLayerTimeout();
        clearFeatureLayers();
        setLayerState('loading');

        layerTimeoutId = window.setTimeout(() => {
            if (requestId !== layerRequestId || disposed) {
                return;
            }

            layerTimeoutId = null;
            layerAbortController?.abort();
            showLayerError('Periksa koneksi internet Anda, lalu coba lagi. Peta dasar tetap dapat digunakan.');
        }, LAYER_TIMEOUT_MS);

        try {
            const response = await fetch(buildDataUrl(), {
                headers: {
                    Accept: 'application/geo+json, application/json',
                },
                credentials: 'same-origin',
                signal: layerAbortController.signal,
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();

            if (requestId !== layerRequestId || disposed) {
                return;
            }

            clearLayerTimeout();
            const features = parseFeatureCollection(payload);
            renderFeatures(features);

            if (features.length === 0) {
                setLayerState('empty');
                return;
            }

            setText(layerCount, String(features.length));
            setLayerState('ready');
        } catch (error) {
            if (requestId !== layerRequestId || disposed || error?.name === 'AbortError') {
                return;
            }

            clearLayerTimeout();
            showLayerError('Periksa koneksi internet Anda, lalu coba lagi. Peta dasar tetap dapat digunakan.');
        }
    };

    const restoreDefaultView = () => {
        if (!map) {
            return;
        }

        map.setView(config.center, config.zoom, {
            animate: !prefersReducedMotion(),
        });
        setMessage('Tampilan dikembalikan ke area awal Kota Depok.');
    };

    const updateLocationButton = () => {
        if (!locationButton) {
            return;
        }

        locationButton.setAttribute('aria-busy', String(isLocating));
        locationButton.disabled = !supportsGeolocation;

        if (locationLabel) {
            locationLabel.textContent = isLocating ? 'Mencari lokasi...' : 'Lokasi saya';
        }
    };

    const handleLocationSuccess = (position) => {
        if (disposed || !map) {
            return;
        }

        isLocating = false;
        updateLocationButton();

        const latitude = Number(position.coords.latitude);
        const longitude = Number(position.coords.longitude);
        const accuracy = Number(position.coords.accuracy);

        if (!Number.isFinite(latitude) || !Number.isFinite(longitude) || latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
            setMessage(GEOLOCATION_MESSAGES[2]);
            return;
        }

        const point = L.latLng(latitude, longitude);
        userLocationLayer.clearLayers();

        if (Number.isFinite(accuracy) && accuracy > 0) {
            L.circle(point, {
                radius: accuracy,
                color: '#123c35',
                weight: 1.5,
                opacity: 0.8,
                fillColor: '#123c35',
                fillOpacity: 0.08,
                interactive: false,
            }).addTo(userLocationLayer);
        }

        L.circleMarker(point, {
            radius: 9,
            color: '#fffcf5',
            weight: 3,
            fillColor: '#a63a20',
            fillOpacity: 1,
            bubblingMouseEvents: false,
        })
            .bindTooltip('Lokasi Anda', {
                permanent: true,
                direction: 'top',
                offset: L.point(0, -10),
                className: 'rr-map-label',
            })
            .addTo(userLocationLayer);

        map.setView(point, clamp(Math.max(map.getZoom(), LOCATION_ZOOM), config.minZoom, config.maxZoom), {
            animate: !prefersReducedMotion(),
        });

        const accuracyText = Number.isFinite(accuracy) && accuracy > 0
            ? ` Perkiraan akurasi sekitar ${Math.round(accuracy)} meter.`
            : '';

        setMessage(`Lokasi Anda ditampilkan di peta.${accuracyText} Koordinat tetap di perangkat ini dan tidak dikirim ke server.`);
    };

    const handleLocationError = (error) => {
        if (disposed) {
            return;
        }

        isLocating = false;
        updateLocationButton();
        setMessage(GEOLOCATION_MESSAGES[error?.code] ?? 'Lokasi tidak dapat ditentukan saat ini. Coba lagi beberapa saat lagi.');
    };

    const requestLocation = () => {
        if (isLocating || state !== 'ready' || !supportsGeolocation) {
            return;
        }

        isLocating = true;
        updateLocationButton();
        setMessage('Meminta izin dan mencari lokasi Anda. Koordinat tidak dikirim ke server.');

        navigator.geolocation.getCurrentPosition(
            handleLocationSuccess,
            handleLocationError,
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0,
            },
        );
    };

    const updateZoomControls = () => {
        if (!map || state !== 'ready') {
            return;
        }

        if (zoomOutButton) {
            zoomOutButton.disabled = map.getZoom() <= map.getMinZoom();
        }

        if (zoomInButton) {
            zoomInButton.disabled = map.getZoom() >= map.getMaxZoom();
        }
    };

    const cleanup = () => {
        disposed = true;
        layerRequestId += 1;
        clearTileTimeout();
        clearLayerTimeout();

        if (layerAbortController) {
            layerAbortController.abort();
            layerAbortController = null;
        }

        if (resizeFrameId) {
            window.cancelAnimationFrame(resizeFrameId);
            resizeFrameId = 0;
        }

        if (resizeObserver) {
            resizeObserver.disconnect();
        }

        if (map) {
            map.remove();
            map = null;
        }
    };

    showLoading();
    setMessage('Peta dasar dimuat dari OpenStreetMap. Layer jalur OSM dimuat dari database RuteRamah. Tekan Lokasi saya untuk menampilkan posisi Anda; izin lokasi baru diminta setelah tombol ditekan dan koordinat tidak dikirim ke server.');

    map = L.map(container, {
        center: config.center,
        zoom: config.zoom,
        minZoom: config.minZoom,
        maxZoom: config.maxZoom,
        zoomControl: false,
        attributionControl: false,
        keyboard: true,
    });

    userLocationLayer = L.layerGroup().addTo(map);
    dataLayer = L.layerGroup().addTo(map);
    reportLayer = L.layerGroup().addTo(map);

    tileLayer = L.tileLayer(config.tile.url, {
        minZoom: config.minZoom,
        maxZoom: config.maxZoom,
        attribution: config.tile.attribution,
    });

    tileLayer.on('loading', () => {
        cycleLoaded = 0;
        cycleFailed = 0;

        if (state === 'loading') {
            armTileTimeout();
        }
    });

    tileLayer.on('tileload', () => {
        cycleLoaded += 1;

        if (state !== 'ready') {
            showReady();
        }
    });

    tileLayer.on('tileerror', () => {
        cycleFailed += 1;
    });

    tileLayer.on('load', () => {
        clearTileTimeout();

        if (cycleFailed > 0 && cycleLoaded === 0) {
            showError('Peta dasar gagal dimuat. Periksa koneksi internet Anda, lalu coba lagi.');
            return;
        }

        if (cycleLoaded > 0 && state !== 'ready') {
            showReady();
        }
    });

    map.on('zoomend', updateZoomControls);

    map.on('click', (event) => {
        if (!reportPickMode || state !== 'ready') {
            return;
        }

        const point = event.latlng;

        if (!Number.isFinite(point?.lat) || point.lat < -90 || point.lat > 90 || !Number.isFinite(point?.lng) || point.lng < -180 || point.lng > 180) {
            return;
        }

        clearReportSegmentSelection();
        setReportMarker(point, { center: false });
        notifyReportPick({ kind: 'point', lat: point.lat, lng: point.lng });
        setMessage('Titik lokasi laporan dipilih. Geser marker untuk menyesuaikan posisi.');
    });

    tileLayer.addTo(map);
    armTileTimeout();

    if (zoomInButton) {
        zoomInButton.addEventListener('click', () => map.zoomIn());
    }

    if (zoomOutButton) {
        zoomOutButton.addEventListener('click', () => map.zoomOut());
    }

    if (resetButton) {
        resetButton.addEventListener('click', restoreDefaultView);
    }

    if (locationButton) {
        locationButton.addEventListener('click', requestLocation);
    }

    if (retryButton) {
        retryButton.addEventListener('click', () => {
            if (state !== 'error' || !map || !tileLayer) {
                return;
            }

            focusMapOnReady = true;
            cycleLoaded = 0;
            cycleFailed = 0;
            showLoading();
            map.invalidateSize({ pan: false });
            tileLayer.redraw();
            armTileTimeout();
        });
    }

    if (layerRetryButton) {
        layerRetryButton.addEventListener('click', loadDataLayer);
    }

    if (detailClose) {
        detailClose.addEventListener('click', () => closeDetail(true));
    }

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !selectedFeature || !detailPanel || detailPanel.hidden) {
            return;
        }

        closeDetail(detailPanel.contains(document.activeElement));
    });

    if (!supportsGeolocation) {
        if (locationButton) {
            locationButton.disabled = true;
            locationButton.title = 'Browser ini tidak mendukung permintaan lokasi.';
        }

        setMessage('Browser ini tidak mendukung permintaan lokasi. Peta tetap dapat dijelajahi secara manual.');
    }

    if ('ResizeObserver' in window) {
        resizeObserver = new ResizeObserver(() => {
            if (!map) {
                return;
            }

            window.cancelAnimationFrame(resizeFrameId);
            resizeFrameId = window.requestAnimationFrame(() => {
                if (map) {
                    map.invalidateSize({ pan: false });
                }
            });
        });

        resizeObserver.observe(container);
    }

    window.addEventListener('pagehide', (event) => {
        if (!event.persisted) {
            cleanup();
        }
    });

    loadDataLayer();

    const reportApi = {
        setPickMode: setReportPickMode,
        onPick: (callback) => {
            reportPickCallback = typeof callback === 'function' ? callback : null;
        },
        showMarker: (lat, lng, options = {}) => {
            setReportMarker({ lat, lng }, options);
        },
        clearMarker: clearReportMarker,
        getCenter: () => (map ? { lat: map.getCenter().lat, lng: map.getCenter().lng } : null),
        isReady: () => state === 'ready',
    };

    return {
        map,
        tileLayer,
        dataLayer,
        cleanup,
        report: reportApi,
    };
}
