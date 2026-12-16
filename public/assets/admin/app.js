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

    // 2. Inline image lightbox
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

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            setDrawer(false);
            closeLightbox();
        }
    });

    // 3. Password visibility toggles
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

    // 4. Dismissible alerts
    document.querySelectorAll('[data-alert-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    });

    // 5. SweetAlert2 Toasts (auto-fired from hidden data-toast-* elements)
    if (window.Swal) {
        const toastMixin = window.Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
        });

        document.querySelectorAll('[data-toast-message]').forEach((el) => {
            const message = el.getAttribute('data-toast-message');
            const type = el.getAttribute('data-toast-type') || 'success';
            if (message) {
                toastMixin.fire({
                    icon: type === 'error' ? 'error' : 'success',
                    title: message,
                });
            }
        });
    }

    // 6. SweetAlert2 Confirmations + Double-submit prevention
    const disableSubmitButtons = (form) => {
        form.querySelectorAll('button[type="submit"]').forEach((btn) => {
            if (btn.disabled) return;
            btn.disabled = true;
            const loadingText = btn.getAttribute('data-loading-text') || 'Please wait...';
            btn.textContent = loadingText;
        });
    };

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;

            const submitter = e.submitter || form.querySelector('button[type="submit"]');
            const confirmMsg =
                (submitter && submitter.getAttribute('data-confirm')) ||
                form.getAttribute('data-confirm');

            if (confirmMsg && form.dataset.swalConfirmed !== '1') {
                e.preventDefault();

                const title =
                    (submitter && submitter.getAttribute('data-confirm-title')) ||
                    form.getAttribute('data-confirm-title') ||
                    'Are you sure?';
                const confirmBtnText =
                    (submitter && submitter.getAttribute('data-confirm-btn')) ||
                    form.getAttribute('data-confirm-btn') ||
                    'Confirm';
                const isDanger =
                    (submitter && (submitter.getAttribute('data-confirm-danger') === 'true' || submitter.classList.contains('danger'))) ||
                    form.getAttribute('data-confirm-danger') === 'true';

                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'warning',
                        title,
                        text: confirmMsg,
                        showCancelButton: true,
                        confirmButtonText: confirmBtnText,
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: isDanger ? '#dc2626' : '#0b6e4f',
                        cancelButtonColor: '#64748b',
                        reverseButtons: true,
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.dataset.swalConfirmed = '1';
                            disableSubmitButtons(form);
                            form.submit();
                        }
                    });
                } else if (window.confirm(confirmMsg)) {
                    form.dataset.swalConfirmed = '1';
                    disableSubmitButtons(form);
                    form.submit();
                }
                return;
            }

            disableSubmitButtons(form);
        });
    });

    // 7. Plan duration quick-fill presets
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

    // 8. Select2 initialization (all <select> except [data-no-select2])
    const hasSelect2 = Boolean(window.jQuery && window.jQuery.fn && window.jQuery.fn.select2);
    if (hasSelect2) {
        window.jQuery('select:not([data-no-select2])').each(function () {
            window.jQuery(this).select2({
                width: '100%',
            });
        });
    }

    // 9. Dynamic Global Category filtering by selected Shop Type (Select2-aware)
    const catalogShopTypeSelect = document.querySelector('[data-catalog-shop-type]');
    const catalogCategorySelect = document.querySelector('[data-catalog-category]');
    if (catalogShopTypeSelect && catalogCategorySelect) {
        const allOptions = Array.from(catalogCategorySelect.querySelectorAll('option[data-shop-type]')).map((opt) => ({
            value: opt.value,
            text: opt.textContent,
            shopType: opt.getAttribute('data-shop-type'),
            selected: opt.selected,
        }));

        const syncCategories = () => {
            const selectedType = catalogShopTypeSelect.value;
            const previousVal = catalogCategorySelect.value;

            // Rebuild options so Select2 dropdown never shows hidden items
            catalogCategorySelect.innerHTML = '';
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = 'No category';
            catalogCategorySelect.appendChild(emptyOpt);

            let hasPrev = previousVal === '';
            allOptions.forEach((item) => {
                if (!selectedType || item.shopType === selectedType) {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    opt.setAttribute('data-shop-type', item.shopType);
                    if (item.value === previousVal) {
                        opt.selected = true;
                        hasPrev = true;
                    }
                    catalogCategorySelect.appendChild(opt);
                }
            });

            if (!hasPrev) {
                catalogCategorySelect.value = '';
            }

            if (hasSelect2) {
                window.jQuery(catalogCategorySelect).trigger('change.select2');
            }
        };

        if (hasSelect2) {
            window.jQuery(catalogShopTypeSelect).on('change', syncCategories);
        } else {
            catalogShopTypeSelect.addEventListener('change', syncCategories);
        }
        syncCategories();
    }

    // 10. Local DataTables initialization (skip empty colspan rows)
    const hasDataTables = Boolean(window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable);
    if (hasDataTables) {
        window.jQuery('table.data-table[data-datatable="true"]').each(function () {
            const $table = window.jQuery(this);
            const $rows = $table.find('tbody tr');
            if ($rows.length === 0) return;
            if ($rows.length === 1 && $rows.first().find('td[colspan]').length > 0) return;

            const isServerPaged = $table.attr('data-server-paged') === 'true';

            $table.DataTable(
                isServerPaged
                    ? {
                          paging: false,
                          info: false,
                          searching: true,
                          ordering: true,
                          order: [],
                          language: {
                              search: '',
                              searchPlaceholder: 'Quick filter rows...',
                          },
                      }
                    : {
                          paging: true,
                          pageLength: 10,
                          lengthMenu: [10, 25, 50, 100],
                          searching: true,
                          ordering: true,
                          order: [],
                          language: {
                              search: '',
                              searchPlaceholder: 'Search table...',
                          },
                      }
            );
        });
    }
})();
