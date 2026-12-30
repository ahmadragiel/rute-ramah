const header = document.querySelector('[data-site-header]');

if (header) {
    const toggle = header.querySelector('[data-nav-toggle]');
    const panel = header.querySelector('[data-nav-panel]');
    const openIcon = header.querySelector('[data-nav-icon-open]');
    const closeIcon = header.querySelector('[data-nav-icon-close]');
    const mobileLinks = panel ? panel.querySelectorAll('a') : [];
    const desktopQuery = window.matchMedia('(min-width: 1024px)');

    const setOpen = (isOpen) => {
        if (!toggle || !panel) {
            return;
        }

        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        panel.hidden = !isOpen;

        if (openIcon) {
            openIcon.classList.toggle('hidden', isOpen);
        }

        if (closeIcon) {
            closeIcon.classList.toggle('hidden', !isOpen);
        }
    };

    if (toggle && panel) {
        panel.hidden = true;

        toggle.addEventListener('click', () => {
            const isOpen = toggle.getAttribute('aria-expanded') === 'true';
            setOpen(!isOpen);
        });

        mobileLinks.forEach((link) => {
            link.addEventListener('click', () => setOpen(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                setOpen(false);
                toggle.focus();
            }
        });

        document.addEventListener('click', (event) => {
            if (toggle.getAttribute('aria-expanded') === 'true' && !header.contains(event.target)) {
                setOpen(false);
            }
        });

        desktopQuery.addEventListener('change', (event) => {
            if (event.matches) {
                setOpen(false);
            }
        });
    }
}

const mapRoot = document.querySelector('[data-map-root]');

if (mapRoot) {
    const showBootError = () => {
        if (mapRoot.dataset.mapInitialized === 'true') {
            return;
        }

        const feedback = mapRoot.querySelector('[data-map-feedback]');
        const loadingPanel = mapRoot.querySelector('[data-map-loading]');
        const errorPanel = mapRoot.querySelector('[data-map-error]');
        const errorMessage = mapRoot.querySelector('[data-map-error-message]');
        const retryButton = mapRoot.querySelector('[data-map-retry]');
        const canvas = mapRoot.querySelector('[data-map-canvas]');
        const layerPanel = mapRoot.querySelector('[data-layer-panel]');
        const layerLoading = mapRoot.querySelector('[data-layer-loading]');
        const layerReady = mapRoot.querySelector('[data-layer-ready]');
        const layerEmpty = mapRoot.querySelector('[data-layer-empty]');
        const layerError = mapRoot.querySelector('[data-layer-error]');
        const layerErrorMessage = mapRoot.querySelector('[data-layer-error-message]');
        const layerRetryButton = mapRoot.querySelector('[data-layer-retry]');

        mapRoot.dataset.mapState = 'error';
        mapRoot.setAttribute('aria-busy', 'false');
        mapRoot.querySelectorAll('[data-map-control]').forEach((control) => {
            control.disabled = true;
        });

        if (canvas) {
            canvas.inert = true;
            canvas.setAttribute('aria-hidden', 'true');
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
            errorMessage.textContent = 'Peta tidak dapat dimuat. Periksa koneksi internet Anda, lalu muat ulang halaman.';
        }

        if (retryButton) {
            retryButton.addEventListener('click', () => window.location.reload());
        }

        if (layerPanel) {
            layerPanel.dataset.layerState = 'error';
            layerPanel.setAttribute('aria-busy', 'false');
        }

        if (layerLoading) {
            layerLoading.hidden = true;
        }

        if (layerReady) {
            layerReady.hidden = true;
        }

        if (layerEmpty) {
            layerEmpty.hidden = true;
        }

        if (layerError) {
            layerError.hidden = false;
        }

        if (layerErrorMessage) {
            layerErrorMessage.textContent = 'Modul peta gagal dimuat. Muat ulang halaman untuk mencoba lagi.';
        }

        if (layerRetryButton) {
            layerRetryButton.hidden = true;
        }
    };

    const bootTimeout = window.setTimeout(showBootError, 15000);

    import('./map.js')
        .then(async ({ initMap }) => {
            window.clearTimeout(bootTimeout);
            const mapInstance = initMap(mapRoot);
            const reportRoot = document.querySelector('[data-report-root]');

            if (reportRoot) {
                const { initReportForm } = await import('./report-form.js');
                initReportForm(reportRoot, mapInstance);
            }
        })
        .catch(() => {
            window.clearTimeout(bootTimeout);
            showBootError();
        });
}
