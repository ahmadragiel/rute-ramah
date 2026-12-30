const GEOLOCATION_MESSAGES = {
    1: 'Izin lokasi ditolak. Aktifkan izin lokasi di pengaturan browser bila ingin mencoba lagi.',
    2: 'Lokasi tidak tersedia. Perangkat atau jaringan tidak dapat menentukan posisi saat ini.',
    3: 'Permintaan lokasi melebihi batas waktu. Coba lagi di area dengan sinyal lebih baik.',
};

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const formatBytes = (bytes) => {
    if (!Number.isFinite(bytes) || bytes < 0) {
        return '0 KB';
    }

    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
    }

    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
};

const formatCoordinate = (value) => Number(value).toFixed(6);

export function initReportForm(root, mapApi) {
    const dialog = root.querySelector('[data-report-dialog]');
    const form = root.querySelector('[data-report-form]');

    if (!dialog || !form) {
        return null;
    }

    const configSource = document.getElementById('report-config');
    let config = null;

    try {
        config = configSource ? JSON.parse(configSource.textContent ?? '') : null;
    } catch {
        config = null;
    }

    if (!config || typeof config !== 'object') {
        return null;
    }

    const categories = Array.isArray(config.categories) ? config.categories : [];
    const categoryById = new Map(categories.filter((item) => item && typeof item.value === 'string').map((item) => [item.value, item]));
    const allowedMimeTypes = new Set(Array.isArray(config.allowed_mime_types) ? config.allowed_mime_types : ['image/jpeg', 'image/png', 'image/webp']);
    const maxPhotos = Number.isInteger(config.max_photos) && config.max_photos > 0 ? config.max_photos : 3;
    const maxPhotoBytes = Number.isFinite(config.max_photo_bytes) && config.max_photo_bytes > 0 ? config.max_photo_bytes : 5 * 1024 * 1024;
    const minDescription = Number.isInteger(config.min_description) && config.min_description > 0 ? config.min_description : 10;
    const maxDescription = Number.isInteger(config.max_description) && config.max_description >= minDescription ? config.max_description : 1500;
    const today = typeof config.today === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(config.today) ? config.today : new Date().toISOString().slice(0, 10);
    const endpoint = typeof config.endpoint === 'string' && config.endpoint.startsWith('/') && !config.endpoint.startsWith('//') ? config.endpoint : form.getAttribute('action');

    const openers = root.querySelectorAll('[data-report-open]');
    const title = root.querySelector('[data-report-title]');
    const closeButton = root.querySelector('[data-report-close]');
    const formView = root.querySelector('[data-report-form-view]');
    const successPanel = root.querySelector('[data-report-success]');
    const successTitle = root.querySelector('[data-report-success-title]');
    const successReference = root.querySelector('[data-report-success-reference]');
    const successStatus = root.querySelector('[data-report-success-status]');
    const successAttachments = root.querySelector('[data-report-success-attachments]');
    const successClose = root.querySelector('[data-report-success-close]');
    const successAnother = root.querySelector('[data-report-another]');
    const discardPanel = root.querySelector('[data-report-discard]');
    const discardCancel = root.querySelector('[data-report-discard-cancel]');
    const discardConfirm = root.querySelector('[data-report-discard-confirm]');
    const generalError = root.querySelector('[data-report-error]');

    const locationSummary = root.querySelector('[data-report-location-summary]');
    const locationEmpty = root.querySelector('[data-report-location-empty]');
    const locationSelected = root.querySelector('[data-report-location-selected]');
    const segmentSummary = root.querySelector('[data-report-segment-summary]');
    const coordinatesText = root.querySelector('[data-report-coordinates]');
    const locationStatus = root.querySelector('[data-report-location-status]');
    const latitudeInput = root.querySelector('[data-report-latitude]');
    const longitudeInput = root.querySelector('[data-report-longitude]');
    const segmentInput = root.querySelector('[data-report-segment-id]');
    const pickMapButton = root.querySelector('[data-report-pick-map]');
    const useLocationButtons = root.querySelectorAll('[data-report-use-location]');
    const clearLocationButton = root.querySelector('[data-report-clear-location]');

    const categorySelect = form.querySelector('[name="category"]');
    const categoryHelp = root.querySelector('[data-report-category-help]');
    const descriptionInput = form.querySelector('[name="description"]');
    const descriptionCount = root.querySelector('[data-report-description-count]');
    const observedInput = form.querySelector('[name="observed_at"]');
    const photoInput = form.querySelector('[name="photos[]"]');
    const photoList = root.querySelector('[data-report-photo-list]');
    const photoEmpty = root.querySelector('[data-report-photo-empty]');
    const photoCounter = root.querySelector('[data-report-photo-counter]');
    const consentInput = form.querySelector('[name="consent"]');
    const websiteInput = form.querySelector('[name="website"]');
    const submitButton = root.querySelector('[data-report-submit]');
    const submitLabel = root.querySelector('[data-report-submit-label]');
    const submitSpinner = root.querySelector('[data-report-submit-spinner]');

    const pickBar = root.querySelector('[data-report-pick-bar]');
    const pickTitle = root.querySelector('[data-report-pick-title]');
    const pickStatus = root.querySelector('[data-report-pick-status]');
    const pickCenterButton = root.querySelector('[data-report-pick-center]');
    const pickLocateButton = root.querySelector('[data-report-pick-locate]');
    const pickDoneButton = root.querySelector('[data-report-pick-done]');

    if (
        !categorySelect
        || !descriptionInput
        || !observedInput
        || !photoInput
        || !consentInput
        || !latitudeInput
        || !longitudeInput
        || !segmentInput
        || !submitButton
        || !generalError
    ) {
        return null;
    }

    const state = {
        opener: null,
        dirty: false,
        submitting: false,
        success: false,
        picking: false,
        discardOpen: false,
        lat: null,
        lng: null,
        segment: null,
        photos: [],
        previewSequence: 0,
    };

    const supportsGeolocation = 'geolocation' in navigator && typeof navigator.geolocation?.getCurrentPosition === 'function';

    const fieldErrorElements = new Map();
    root.querySelectorAll('[data-field-error]').forEach((element) => {
        fieldErrorElements.set(element.dataset.fieldError, element);
    });

    const fieldControls = {
        category: categorySelect,
        description: descriptionInput,
        observed_at: observedInput,
        photos: photoInput,
        consent: consentInput,
    };

    const fieldFocusTargets = {
        location: pickMapButton,
        category: categorySelect,
        description: descriptionInput,
        observed_at: observedInput,
        photos: photoInput,
        consent: consentInput,
    };

    const setText = (element, value) => {
        if (element) {
            element.textContent = value;
        }
    };

    const clearFieldError = (field) => {
        const errorElement = fieldErrorElements.get(field);

        if (errorElement) {
            errorElement.textContent = '';
            errorElement.hidden = true;
        }

        const control = fieldControls[field];

        if (control) {
            control.removeAttribute('aria-invalid');
        }
    };

    const setFieldError = (field, message) => {
        const errorElement = fieldErrorElements.get(field);

        if (!errorElement) {
            return false;
        }

        errorElement.textContent = message;
        errorElement.hidden = false;

        const control = fieldControls[field];

        if (control) {
            control.setAttribute('aria-invalid', 'true');
        }

        return true;
    };

    const clearAllErrors = () => {
        fieldErrorElements.forEach((element) => {
            element.textContent = '';
            element.hidden = true;
        });

        Object.values(fieldControls).forEach((control) => control.removeAttribute('aria-invalid'));
        generalError.textContent = '';
        generalError.hidden = true;
    };

    const showGeneralError = (message) => {
        if (!message) {
            generalError.textContent = '';
            generalError.hidden = true;
            return;
        }

        generalError.textContent = message;
        generalError.hidden = false;
    };

    const updateDescriptionCount = () => {
        setText(descriptionCount, `${descriptionInput.value.length}/${maxDescription}`);
    };

    const updateCategoryHelp = () => {
        const selected = categoryById.get(categorySelect.value);
        setText(categoryHelp, selected?.description ?? 'Pilih kategori yang paling sesuai dengan kondisi yang Anda lihat.');
    };

    const hasValidCoordinates = () => (
        Number.isFinite(state.lat)
        && Number.isFinite(state.lng)
        && state.lat >= -90
        && state.lat <= 90
        && state.lng >= -180
        && state.lng <= 180
    );

    const updatePickStatus = () => {
        if (!pickStatus) {
            return;
        }

        if (!hasValidCoordinates()) {
            pickStatus.textContent = 'Klik peta untuk menandai titik, pilih segmen OSM, atau tekan Pakai pusat peta.';
            return;
        }

        const coordinateLabel = `${formatCoordinate(state.lat)}, ${formatCoordinate(state.lng)}`;

        if (state.segment && Number.isInteger(state.segment.id)) {
            pickStatus.textContent = `Segmen OSM dipilih: ${state.segment.label}. Koordinat titik tengah: ${coordinateLabel}.`;
            return;
        }

        pickStatus.textContent = `Titik lokasi dipilih: ${coordinateLabel}. Geser marker di peta untuk menyesuaikan.`;
    };

    const updateLocationUI = () => {
        const valid = hasValidCoordinates();
        const hasSegment = valid && state.segment && Number.isInteger(state.segment.id);

        latitudeInput.value = valid ? String(state.lat) : '';
        longitudeInput.value = valid ? String(state.lng) : '';
        segmentInput.value = hasSegment ? String(state.segment.id) : '';

        if (locationEmpty) {
            locationEmpty.hidden = valid;
        }

        if (locationSelected) {
            locationSelected.hidden = !valid;
        }

        if (segmentSummary) {
            segmentSummary.hidden = !hasSegment;
            segmentSummary.textContent = hasSegment
                ? `Segmen OSM dipilih: ${state.segment.label}${state.segment.sourceId ? ` (way ${state.segment.sourceId})` : ''}.`
                : '';
        }

        setText(coordinatesText, valid ? `${formatCoordinate(state.lat)}, ${formatCoordinate(state.lng)}` : '');

        if (clearLocationButton) {
            clearLocationButton.hidden = !valid;
        }

        updatePickStatus();
    };

    const markDirty = () => {
        state.dirty = true;
    };

    const clearLocationState = () => {
        state.lat = null;
        state.lng = null;
        state.segment = null;
        updateLocationUI();
    };

    const setPointLocation = (lat, lng, { center = false, showMarker = false } = {}) => {
        const latitude = Number(lat);
        const longitude = Number(lng);

        if (!Number.isFinite(latitude) || latitude < -90 || latitude > 90 || !Number.isFinite(longitude) || longitude < -180 || longitude > 180) {
            return false;
        }

        state.lat = latitude;
        state.lng = longitude;
        state.segment = null;

        if (showMarker) {
            mapApi?.report?.showMarker(latitude, longitude, { center });
        }

        markDirty();
        clearFieldError('location');
        updateLocationUI();

        return true;
    };

    const setSegmentLocation = (payload) => {
        const latitude = Number(payload.lat);
        const longitude = Number(payload.lng);

        if (!Number.isFinite(latitude) || latitude < -90 || latitude > 90 || !Number.isFinite(longitude) || longitude < -180 || longitude > 180) {
            return;
        }

        state.lat = latitude;
        state.lng = longitude;

        const segmentId = Number(payload.segmentId);

        if (Number.isInteger(segmentId) && segmentId > 0) {
            const baseLabel = typeof payload.classificationLabel === 'string' && payload.classificationLabel.trim() !== ''
                ? payload.classificationLabel.trim()
                : 'Segmen OSM';
            const name = typeof payload.name === 'string' && payload.name.trim() !== '' ? payload.name.trim() : null;

            state.segment = {
                id: segmentId,
                label: name ? `${baseLabel}: ${name}` : baseLabel,
                sourceId: typeof payload.sourceId === 'string' && payload.sourceId !== '' ? payload.sourceId : null,
            };
        } else {
            state.segment = null;
        }

        markDirty();
        clearFieldError('location');
        updateLocationUI();
    };

    const revokePreviewUrls = () => {
        state.photos.forEach((photo) => {
            if (photo.url) {
                URL.revokeObjectURL(photo.url);
            }
        });
    };

    const renderPhotos = () => {
        if (photoList) {
            photoList.replaceChildren();

            state.photos.forEach((photo, index) => {
                const item = document.createElement('li');
                item.className = 'flex items-center gap-3 rounded-xl border border-line bg-paper p-2.5';

                const image = document.createElement('img');
                image.src = photo.url;
                image.alt = `Pratinjau foto ${index + 1}: ${photo.file.name}`;
                image.className = 'h-16 w-16 shrink-0 rounded-lg border border-line object-cover';

                const info = document.createElement('div');
                info.className = 'min-w-0 flex-1';

                const name = document.createElement('p');
                name.className = 'break-words text-sm font-bold text-forest';
                name.textContent = photo.file.name;

                const size = document.createElement('p');
                size.className = 'mt-0.5 text-xs text-muted';
                size.textContent = formatBytes(photo.file.size);

                info.append(name, size);

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg border border-forest bg-cream px-3 text-sm font-bold text-forest transition-colors hover:bg-moss active:bg-moss';
                remove.textContent = 'Hapus';
                remove.setAttribute('aria-label', `Hapus foto ${index + 1}: ${photo.file.name}`);
                remove.addEventListener('click', () => removePhoto(photo.id));

                item.append(image, info, remove);
                photoList.append(item);
            });
        }

        if (photoEmpty) {
            photoEmpty.hidden = state.photos.length > 0;
        }

        if (photoCounter) {
            photoCounter.textContent = `${state.photos.length} dari ${maxPhotos} foto dipilih.`;
        }
    };

    const removePhoto = (photoId) => {
        const index = state.photos.findIndex((photo) => photo.id === photoId);

        if (index === -1) {
            return;
        }

        const [removed] = state.photos.splice(index, 1);

        if (removed?.url) {
            URL.revokeObjectURL(removed.url);
        }

        clearFieldError('photos');
        renderPhotos();
        markDirty();

        const nextRemove = photoList?.querySelector('button');
        (nextRemove ?? photoInput).focus({ preventScroll: true });
    };

    const handlePhotoSelection = (files) => {
        const incoming = Array.from(files ?? []);

        if (incoming.length === 0) {
            return;
        }

        clearFieldError('photos');

        let errorMessage = null;

        for (const file of incoming) {
            if (state.photos.length >= maxPhotos) {
                errorMessage = `Maksimal ${maxPhotos} foto.`;
                break;
            }

            if (!allowedMimeTypes.has(file.type)) {
                errorMessage = 'Format foto harus JPEG, PNG, atau WebP.';
                continue;
            }

            if (file.size < 1) {
                errorMessage = 'Berkas foto kosong.';
                continue;
            }

            if (file.size > maxPhotoBytes) {
                errorMessage = `Ukuran tiap foto maksimal ${formatBytes(maxPhotoBytes)}.`;
                continue;
            }

            state.previewSequence += 1;
            state.photos.push({
                id: state.previewSequence,
                file,
                url: URL.createObjectURL(file),
            });
        }

        photoInput.value = '';

        if (state.photos.length > 0) {
            markDirty();
        }

        renderPhotos();

        if (errorMessage) {
            setFieldError('photos', errorMessage);
        }
    };

    const setSubmitting = (submitting) => {
        state.submitting = submitting;
        submitButton.disabled = submitting;
        submitButton.setAttribute('aria-busy', String(submitting));

        if (submitLabel) {
            submitLabel.textContent = submitting ? 'Mengirim laporan...' : 'Kirim laporan';
        }

        if (submitSpinner) {
            submitSpinner.hidden = !submitting;
        }
    };

    const resetSubmitButton = () => {
        submitButton.disabled = false;
        submitButton.setAttribute('aria-busy', 'false');

        if (submitLabel) {
            submitLabel.textContent = 'Kirim laporan';
        }

        if (submitSpinner) {
            submitSpinner.hidden = true;
        }
    };

    const showFormView = () => {
        if (formView) {
            formView.hidden = false;
        }

        if (successPanel) {
            successPanel.hidden = true;
        }
    };

    const resetFormState = () => {
        form.reset();
        state.dirty = false;
        state.success = false;
        state.discardOpen = false;
        revokePreviewUrls();
        state.photos = [];
        state.previewSequence = 0;
        clearLocationState();
        clearAllErrors();
        renderPhotos();
        updateCategoryHelp();
        updateDescriptionCount();
        resetSubmitButton();
        mapApi?.report?.clearMarker();

        if (discardPanel) {
            discardPanel.hidden = true;
        }

        showFormView();
    };

    const closeDialog = ({ reset = true } = {}) => {
        if (dialog.open) {
            dialog.close();
        }

        document.documentElement.classList.remove('rr-dialog-open');
        document.body.classList.remove('rr-picking');
        pickBar?.setAttribute('hidden', '');

        if (state.picking) {
            state.picking = false;
            mapApi?.report?.setPickMode(false);
        }

        if (reset) {
            resetFormState();
        }

        const opener = state.opener;
        state.opener = null;

        if (opener && typeof opener.focus === 'function') {
            opener.focus({ preventScroll: true });
        }
    };

    const hideDiscardConfirm = () => {
        state.discardOpen = false;

        if (discardPanel) {
            discardPanel.hidden = true;
        }

        closeButton?.focus({ preventScroll: true });
    };

    const showDiscardConfirm = () => {
        if (state.discardOpen || !discardPanel) {
            closeDialog({ reset: true });
            return;
        }

        state.discardOpen = true;
        discardPanel.hidden = false;
        discardCancel?.focus({ preventScroll: true });
    };

    const attemptClose = () => {
        if (state.submitting) {
            return;
        }

        if (state.discardOpen) {
            hideDiscardConfirm();
            return;
        }

        if (state.success || !state.dirty) {
            closeDialog({ reset: true });
            return;
        }

        showDiscardConfirm();
    };

    const openDialog = (opener) => {
        if (dialog.open || state.picking) {
            return;
        }

        state.opener = opener ?? document.activeElement;
        clearAllErrors();
        showFormView();
        dialog.showModal();
        document.documentElement.classList.add('rr-dialog-open');
        title?.focus({ preventScroll: true });
    };

    const enterPickMode = () => {
        if (state.submitting) {
            return;
        }

        if (!mapApi?.report || !mapApi.report.isReady()) {
            setFieldError('location', 'Peta belum siap. Tunggu peta selesai dimuat lalu coba lagi.');
            return;
        }

        clearFieldError('location');
        state.picking = true;

        if (dialog.open) {
            dialog.close();
        }

        document.documentElement.classList.remove('rr-dialog-open');
        document.body.classList.add('rr-picking');

        if (pickBar) {
            pickBar.hidden = false;
        }

        mapApi.report.setPickMode(true);
        updatePickStatus();

        root.querySelector('[data-map-root]')?.scrollIntoView({
            behavior: prefersReducedMotion() ? 'auto' : 'smooth',
            block: 'center',
        });

        pickTitle?.focus({ preventScroll: true });
    };

    const exitPickMode = () => {
        if (!state.picking) {
            return;
        }

        state.picking = false;
        document.body.classList.remove('rr-picking');

        if (pickBar) {
            pickBar.hidden = true;
        }

        mapApi?.report?.setPickMode(false);

        if (!dialog.open) {
            dialog.showModal();
            document.documentElement.classList.add('rr-dialog-open');
        }

        pickMapButton?.focus({ preventScroll: true });
    };

    const useMapCenter = () => {
        const center = mapApi?.report?.getCenter();

        if (!center || !Number.isFinite(center.lat) || !Number.isFinite(center.lng)) {
            setText(pickStatus, 'Peta belum siap. Tunggu peta selesai dimuat lalu coba lagi.');
            return;
        }

        setPointLocation(center.lat, center.lng, { showMarker: true, center: false });
    };

    let isLocating = false;

    const requestReportLocation = () => {
        if (isLocating) {
            return;
        }

        if (!supportsGeolocation) {
            const message = 'Browser ini tidak mendukung permintaan lokasi. Pilih titik langsung di peta.';

            if (state.picking) {
                setText(pickStatus, message);
            } else {
                setFieldError('location', message);
            }

            return;
        }

        isLocating = true;
        clearFieldError('location');

        if (state.picking) {
            setText(pickStatus, 'Meminta izin dan mencari lokasi Anda. Koordinat tidak dikirim sampai laporan dikirim.');
        } else {
            setText(locationStatus, 'Meminta izin dan mencari lokasi Anda. Koordinat tidak dikirim sampai laporan dikirim.');
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                isLocating = false;
                const latitude = Number(position.coords.latitude);
                const longitude = Number(position.coords.longitude);

                if (!Number.isFinite(latitude) || latitude < -90 || latitude > 90 || !Number.isFinite(longitude) || longitude < -180 || longitude > 180) {
                    const message = GEOLOCATION_MESSAGES[2];

                    if (state.picking) {
                        setText(pickStatus, message);
                    } else {
                        setFieldError('location', message);
                    }

                    return;
                }

                setPointLocation(latitude, longitude, { showMarker: true, center: true });
                const message = 'Lokasi Anda ditampilkan sebagai titik laporan. Geser marker bila perlu.';

                if (state.picking) {
                    setText(pickStatus, message);
                } else {
                    setText(locationStatus, message);
                }
            },
            (error) => {
                isLocating = false;
                const message = GEOLOCATION_MESSAGES[error?.code] ?? 'Lokasi tidak dapat ditentukan saat ini. Coba lagi beberapa saat lagi.';

                if (state.picking) {
                    setText(pickStatus, message);
                } else {
                    setFieldError('location', message);
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0,
            },
        );
    };

    const focusField = (field) => {
        const target = fieldFocusTargets[field];

        if (target && typeof target.focus === 'function') {
            target.focus({ preventScroll: true });
            target.scrollIntoView({
                behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                block: 'center',
            });
        }
    };

    const applyServerErrors = (errors) => {
        const fieldsInOrder = [];

        for (const [key, value] of Object.entries(errors ?? {})) {
            const message = Array.isArray(value)
                ? value.filter((item) => typeof item === 'string').join(' ')
                : typeof value === 'string' ? value : '';

            if (!message) {
                continue;
            }

            let field = key;

            if (key === 'latitude' || key === 'longitude' || key === 'pedestrian_segment_id') {
                field = 'location';
            } else if (key === 'photos' || key.startsWith('photos.')) {
                field = 'photos';
            } else if (key === 'website' || key === 'rate_limit') {
                field = 'general';
            }

            if (field === 'general') {
                showGeneralError(message);
                continue;
            }

            if (!setFieldError(field, message)) {
                showGeneralError(message);
                continue;
            }

            if (!fieldsInOrder.includes(field)) {
                fieldsInOrder.push(field);
            }
        }

        return fieldsInOrder[0] ?? null;
    };

    const validateForm = () => {
        clearAllErrors();
        let firstInvalidField = null;

        const noteInvalid = (field) => {
            if (!firstInvalidField) {
                firstInvalidField = field;
            }
        };

        const validCoordinates = hasValidCoordinates();

        if (!validCoordinates && !segmentInput.value) {
            setFieldError('location', 'Pilih lokasi di peta, pilih segmen OSM, atau gunakan lokasi Anda.');
            noteInvalid('location');
        }

        if (!categorySelect.value || !categoryById.has(categorySelect.value)) {
            setFieldError('category', 'Pilih kategori kondisi jalur.');
            noteInvalid('category');
        }

        const descriptionLength = descriptionInput.value.trim().length;

        if (descriptionLength === 0) {
            setFieldError('description', 'Tuliskan deskripsi kondisi jalur.');
            noteInvalid('description');
        } else if (descriptionLength < minDescription) {
            setFieldError('description', `Deskripsi minimal ${minDescription} karakter.`);
            noteInvalid('description');
        } else if (descriptionLength > maxDescription) {
            setFieldError('description', `Deskripsi maksimal ${maxDescription} karakter.`);
            noteInvalid('description');
        }

        const observedValue = observedInput.value;

        if (!observedValue || !/^\d{4}-\d{2}-\d{2}$/.test(observedValue)) {
            setFieldError('observed_at', 'Isi tanggal observasi.');
            noteInvalid('observed_at');
        } else if (observedValue > today) {
            setFieldError('observed_at', 'Tanggal observasi tidak boleh di masa depan.');
            noteInvalid('observed_at');
        }

        if (state.photos.length > maxPhotos) {
            setFieldError('photos', `Maksimal ${maxPhotos} foto.`);
            noteInvalid('photos');
        } else {
            for (const photo of state.photos) {
                if (!allowedMimeTypes.has(photo.file.type)) {
                    setFieldError('photos', 'Format foto harus JPEG, PNG, atau WebP.');
                    noteInvalid('photos');
                    break;
                }

                if (photo.file.size > maxPhotoBytes) {
                    setFieldError('photos', `Ukuran tiap foto maksimal ${formatBytes(maxPhotoBytes)}.`);
                    noteInvalid('photos');
                    break;
                }
            }
        }

        if (!consentInput.checked) {
            setFieldError('consent', 'Centang persetujuan sebelum mengirim laporan.');
            noteInvalid('consent');
        }

        if (firstInvalidField) {
            showGeneralError('Periksa kembali isian yang ditandai.');
            focusField(firstInvalidField);
            return false;
        }

        return true;
    };

    const showSuccess = (payload) => {
        state.success = true;
        state.dirty = false;
        state.discardOpen = false;

        if (discardPanel) {
            discardPanel.hidden = true;
        }

        setText(successReference, typeof payload?.public_reference === 'string' ? payload.public_reference : '');
        setText(successStatus, typeof payload?.status_label === 'string' ? payload.status_label : 'Menunggu peninjauan');

        const attachmentsCount = Number(payload?.attachments_count);
        setText(
            successAttachments,
            Number.isFinite(attachmentsCount) && attachmentsCount > 0
                ? `${attachmentsCount} foto telah diproses ulang untuk menghapus metadata dan disimpan secara privat.`
                : 'Laporan dikirim tanpa lampiran foto.',
        );

        revokePreviewUrls();

        if (formView) {
            formView.hidden = true;
        }

        if (successPanel) {
            successPanel.hidden = false;
        }

        successTitle?.focus({ preventScroll: true });
    };

    const submitForm = async () => {
        if (state.submitting) {
            return;
        }

        if (!validateForm()) {
            return;
        }

        setSubmitting(true);
        showGeneralError('');

        const formData = new FormData(form);
        formData.delete('photos[]');

        for (const photo of state.photos) {
            formData.append('photos[]', photo.file, photo.file.name);
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                body: formData,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            let payload = null;

            try {
                payload = await response.json();
            } catch {
                payload = null;
            }

            if (response.status === 201) {
                showSuccess(payload);
                return;
            }

            if (response.status === 422 && payload?.errors && typeof payload.errors === 'object') {
                const firstField = applyServerErrors(payload.errors);

                if (!generalError.textContent) {
                    showGeneralError(payload.message || 'Periksa kembali isian yang ditandai.');
                }

                if (firstField) {
                    focusField(firstField);
                } else {
                    generalError.focus?.({ preventScroll: true });
                }

                return;
            }

            if (response.status === 419) {
                showGeneralError('Sesi formulir sudah berakhir. Muat ulang halaman lalu coba lagi.');
                return;
            }

            if (response.status === 429) {
                showGeneralError(payload?.message || 'Terlalu banyak laporan yang dikirim dari jaringan ini. Coba lagi beberapa saat lagi.');
                return;
            }

            if (response.status === 413) {
                showGeneralError(payload?.message || 'Ukuran kiriman terlalu besar. Maksimal 3 foto dengan ukuran 5 MB per foto.');
                return;
            }

            showGeneralError(payload?.message || 'Laporan belum dapat dikirim saat ini. Coba lagi beberapa saat lagi.');
        } catch {
            showGeneralError('Koneksi bermasalah. Periksa internet Anda lalu coba lagi.');
        } finally {
            setSubmitting(false);
        }
    };

    openers.forEach((button) => {
        button.addEventListener('click', () => openDialog(button));
    });

    closeButton?.addEventListener('click', attemptClose);
    successClose?.addEventListener('click', () => closeDialog({ reset: true }));
    successAnother?.addEventListener('click', () => {
        resetFormState();
        title?.focus({ preventScroll: true });
    });
    discardCancel?.addEventListener('click', hideDiscardConfirm);
    discardConfirm?.addEventListener('click', () => closeDialog({ reset: true }));

    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();

        if (state.discardOpen) {
            hideDiscardConfirm();
            return;
        }

        attemptClose();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog && !state.discardOpen) {
            attemptClose();
        }
    });

    dialog.addEventListener('close', () => {
        if (!state.picking) {
            document.documentElement.classList.remove('rr-dialog-open');
        }
    });

    form.addEventListener('input', (event) => {
        if (event.target === websiteInput) {
            return;
        }

        markDirty();

        const name = event.target?.getAttribute?.('name');

        if (name === 'description') {
            updateDescriptionCount();
            clearFieldError('description');
        } else if (name === 'observed_at') {
            clearFieldError('observed_at');
        } else if (name === 'category') {
            clearFieldError('category');
        } else if (name === 'consent') {
            clearFieldError('consent');
        }
    });

    form.addEventListener('change', (event) => {
        if (event.target === websiteInput || event.target === photoInput) {
            return;
        }

        markDirty();

        if (event.target === categorySelect) {
            updateCategoryHelp();
            clearFieldError('category');
        }

        if (event.target === consentInput) {
            clearFieldError('consent');
        }
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        submitForm();
    });

    pickMapButton?.addEventListener('click', enterPickMode);
    clearLocationButton?.addEventListener('click', () => {
        clearLocationState();
        mapApi?.report?.clearMarker();
        clearFieldError('location');
        markDirty();
        pickMapButton?.focus({ preventScroll: true });
    });

    useLocationButtons.forEach((button) => {
        button.addEventListener('click', requestReportLocation);
    });

    pickLocateButton?.addEventListener('click', requestReportLocation);
    pickCenterButton?.addEventListener('click', useMapCenter);
    pickDoneButton?.addEventListener('click', exitPickMode);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && state.picking) {
            event.preventDefault();
            exitPickMode();
        }
    });

    photoInput.addEventListener('change', () => {
        handlePhotoSelection(photoInput.files);
    });

    mapApi?.report?.onPick((payload) => {
        if (!state.picking || !payload) {
            return;
        }

        if (payload.kind === 'segment') {
            setSegmentLocation(payload);
            return;
        }

        if (payload.kind === 'point') {
            setPointLocation(payload.lat, payload.lng);
        }
    });

    if (!supportsGeolocation) {
        useLocationButtons.forEach((button) => {
            button.disabled = true;
            button.title = 'Browser ini tidak mendukung permintaan lokasi.';
        });

        if (pickLocateButton) {
            pickLocateButton.disabled = true;
            pickLocateButton.title = 'Browser ini tidak mendukung permintaan lokasi.';
        }
    }

    if (observedInput) {
        observedInput.max = today;

        if (!observedInput.value) {
            observedInput.value = today;
        }
    }

    updateLocationUI();
    updateCategoryHelp();
    updateDescriptionCount();
    renderPhotos();

    return {
        open: () => openDialog(openers[0] ?? document.activeElement),
        close: () => closeDialog({ reset: true }),
    };
}
