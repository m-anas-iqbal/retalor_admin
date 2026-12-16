(() => {
    // 1. Mobile sidebar drawer
    const sidebar = document.querySelector('[data-sidebar]');
    const overlay = document.querySelector('[data-sidebar-overlay]');
    const toggleBtn = document.querySelector('[data-sidebar-toggle]');

    const setDrawer = (open) => {
        if (!sidebar || !overlay || !toggleBtn) return;
        sidebar.classList.toggle('is-open', open);
        overlay.classList.toggle('is-open', open);
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            setDrawer(!sidebar.classList.contains('is-open'));
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => setDrawer(false));
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            setDrawer(false);
            closeLightbox();
        }
    });

    // 2. Password visibility toggles
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const wrapper = btn.closest('.password-field');
            const input = wrapper ? wrapper.querySelector('input') : null;
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Hide' : 'Show';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    });

    // 3. Double-submit prevention on forms
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const submitButtons = form.querySelectorAll('button[type="submit"]');
            submitButtons.forEach((btn) => {
                if (btn.disabled) return;
                btn.disabled = true;
                const loadingText = btn.getAttribute('data-loading-text') || 'Please wait...';
                btn.textContent = loadingText;
            });
        });
    });

    // 4. Dismissible alerts
    document.querySelectorAll('[data-alert-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    });

    // 5. Inline IBFT screenshot lightbox
    const lightbox = document.querySelector('[data-lightbox]');
    const lightboxImg = lightbox ? lightbox.querySelector('img') : null;
    const lightboxClose = lightbox ? lightbox.querySelector('[data-lightbox-close]') : null;

    function closeLightbox() {
        if (lightbox) lightbox.hidden = true;
    }

    document.querySelectorAll('[data-lightbox-src]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            if (!lightbox || !lightboxImg) return;
            lightboxImg.src = trigger.getAttribute('data-lightbox-src');
            lightbox.hidden = false;
        });
    });

    if (lightboxClose) {
        lightboxClose.addEventListener('click', closeLightbox);
    }

    if (lightbox) {
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) closeLightbox();
        });
    }

    // 6. Plan duration quick-fill presets
    const presetButtons = document.querySelectorAll('[data-duration-preset]');
    if (presetButtons.length) {
        const daysInput = document.querySelector('input[name="duration_days"]');
        const labelInput = document.querySelector('input[name="duration_label"]');
        const priceInput = document.querySelector('input[name="price"]');
        const trialCheckbox = document.querySelector('input[name="is_trial"][type="checkbox"]');
        const oneTimeCheckbox = document.querySelector('input[name="is_one_time"][type="checkbox"]');

        presetButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                presetButtons.forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');

                const days = btn.getAttribute('data-days');
                const label = btn.getAttribute('data-label');
                const isTrial = btn.getAttribute('data-trial') === '1';

                if (daysInput && days) daysInput.value = days;
                if (labelInput && label) labelInput.value = label;

                if (isTrial) {
                    if (trialCheckbox) trialCheckbox.checked = true;
                    if (oneTimeCheckbox) oneTimeCheckbox.checked = true;
                    if (priceInput) priceInput.value = '0';
                }
            });
        });

        if (trialCheckbox && priceInput) {
            trialCheckbox.addEventListener('change', () => {
                if (trialCheckbox.checked && priceInput.value === '') {
                    priceInput.value = '0';
                }
            });
        }
    }

    // 7. Dynamic Global Category filtering by selected Shop Type
    const catalogShopTypeSelect = document.querySelector('[data-catalog-shop-type]');
    const catalogCategorySelect = document.querySelector('[data-catalog-category]');
    if (catalogShopTypeSelect && catalogCategorySelect) {
        const allOptions = Array.from(catalogCategorySelect.querySelectorAll('option[data-shop-type]'));

        const syncCategories = () => {
            const selectedType = catalogShopTypeSelect.value;
            let currentValid = catalogCategorySelect.value === '';

            allOptions.forEach((opt) => {
                const matches = !selectedType || opt.getAttribute('data-shop-type') === selectedType;
                opt.hidden = !matches;
                opt.disabled = !matches;
                if (matches && opt.value === catalogCategorySelect.value) {
                    currentValid = true;
                }
            });

            if (!currentValid) {
                catalogCategorySelect.value = '';
            }
        };

        catalogShopTypeSelect.addEventListener('change', syncCategories);
        syncCategories();
    }
})();
