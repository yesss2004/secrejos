import './bootstrap';

const ready = (callback) => {
    if (document.readyState !== 'loading') {
        callback();
    } else {
        document.addEventListener('DOMContentLoaded', callback);
    }
};

ready(() => {
    const parseIdMoney = (value) => {
        const text = String(value ?? '').trim();
        if (!text) return null;
        if (/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/.test(text)) {
            return Number(text.replace(/\./g, '').replace(',', '.'));
        }
        if (/^\d+(?:,\d{1,2})$/.test(text)) return Number(text.replace(',', '.'));
        if (/^\d+(?:\.\d{1,2})?$/.test(text)) return Number(text);
        return Number.NaN;
    };
    const idMoneyFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const formatIdMoney = (value) => idMoneyFormatter.format(value);

    window.parseIdMoney = parseIdMoney;
    window.initializeMoneyInputs = (root = document) => {
        const inputs = root.matches?.('[data-money-input]')
            ? [root]
            : root.querySelectorAll('[data-money-input]');

        inputs.forEach((input) => {
            if (input.dataset.moneyInitialized) return;
            input.dataset.moneyInitialized = 'true';

            input.addEventListener('focus', () => {
                const value = parseIdMoney(input.value);
                if (value !== null && Number.isFinite(value)) input.value = String(value);
            });
            input.addEventListener('blur', () => {
                const value = parseIdMoney(input.value);
                if (value === null) input.value = '';
                else if (Number.isFinite(value)) input.value = formatIdMoney(value);
            });

            const value = parseIdMoney(input.value);
            if (value !== null && Number.isFinite(value)) input.value = formatIdMoney(value);
        });
    };

    window.initializeMoneyInputs();
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('[data-money-input]').forEach((input) => {
                const value = parseIdMoney(input.value);
                if (value === null) input.value = '';
                else if (Number.isFinite(value)) input.value = String(value);
            });
        });
    });

    const fuelRows = document.getElementById('bbm-transaction-rows');
    const addFuelRowButton = document.getElementById('add-bbm-row');
    if (fuelRows && addFuelRowButton) {
        const formatCurrency = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
        const getRows = () => Array.from(fuelRows.querySelectorAll('[data-bbm-row]'));
        const savedVehicleOptions = Array.from(document.querySelectorAll('#bbm-vehicle-plate-options option'));

        const updateFuelTotal = (row) => {
            const liters = Number(row.querySelector('[data-fuel-liters]').value);
            const unitPrice = parseIdMoney(row.querySelector('[data-fuel-unit-price]').value);
            const total = Number.isFinite(liters) && Number.isFinite(unitPrice)
                ? Math.round(liters * unitPrice)
                : 0;

            row.querySelector('[data-fuel-total-preview]').textContent = `Rp${formatCurrency.format(total)}`;
        };

        const renumberRows = () => {
            const rows = getRows();
            rows.forEach((row, index) => {
                row.querySelector('[data-row-number]').textContent = index + 1;
                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replace(/transactions\[\d+\]/, `transactions[${index}]`);
                });
                row.querySelectorAll('[id]').forEach((input) => {
                    input.id = input.id.replace(/-\d+$/, `-${index}`);
                });
                row.querySelectorAll('label[for]').forEach((label) => {
                    label.htmlFor = label.htmlFor.replace(/-\d+$/, `-${index}`);
                });
                const plateSuggestions = row.querySelector('[data-bbm-plate-suggestions]');
                plateSuggestions.id = `bbm-vehicle-plates-${index}`;
                row.querySelector('[data-fuel-plate]').setAttribute('list', plateSuggestions.id);
                row.querySelector('[data-remove-bbm-row]').disabled = rows.length === 1;
                updateFuelTotal(row);
            });
            addFuelRowButton.disabled = rows.length >= 50;
        };

        const attachFuelRow = (row) => {
            row.querySelector('[data-fuel-liters]').addEventListener('input', () => updateFuelTotal(row));
            row.querySelector('[data-fuel-unit-price]').addEventListener('input', () => updateFuelTotal(row));
            const typeSelect = row.querySelector('[name$="[vehicle_type]"]');
            const brandInput = row.querySelector('[data-fuel-brand]');
            const plateInput = row.querySelector('[data-fuel-plate]');
            const plateSuggestions = row.querySelector('[data-bbm-plate-suggestions]');

            const updateVehicleSuggestions = (clearMismatchedValues = false) => {
                const type = typeSelect.value;
                const supportedTypes = ['R2', 'R3', 'R4', 'R6'];
                if (!supportedTypes.includes(type)) {
                    brandInput.removeAttribute('list');
                    plateInput.removeAttribute('list');
                    plateSuggestions.replaceChildren();
                    if (clearMismatchedValues) {
                        brandInput.value = '';
                        plateInput.value = '';
                    }
                    return;
                }

                const brandOptions = document.getElementById(`bbm-vehicle-brands-${type}`);
                const brands = Array.from(brandOptions.options, ({ value }) => value);
                brandInput.setAttribute('list', brandOptions.id);
                plateInput.setAttribute('list', plateSuggestions.id);

                if (clearMismatchedValues && brandInput.value && !brands.includes(brandInput.value)) {
                    brandInput.value = '';
                }

                const selectedBrand = brandInput.value.trim();
                const matchingVehicles = savedVehicleOptions.filter(({ dataset }) =>
                    dataset.vehicleType === type
                    && (!selectedBrand || dataset.vehicleBrand === selectedBrand)
                );
                if (clearMismatchedValues && plateInput.value && !matchingVehicles.some(({ value }) => value === plateInput.value)) {
                    plateInput.value = '';
                }

                plateSuggestions.replaceChildren(...matchingVehicles.map((option) => option.cloneNode(true)));
            };
            const clearMismatchedPlate = () => {
                const matches = savedVehicleOptions.some(({ value, dataset }) =>
                    value === plateInput.value
                    && dataset.vehicleType === typeSelect.value
                    && dataset.vehicleBrand === brandInput.value.trim()
                );
                if (plateInput.value && !matches) plateInput.value = '';
                updateVehicleSuggestions();
            };

            plateInput.addEventListener('input', () => {
                const vehicle = Array.from(plateSuggestions.options).find((option) => option.value === plateInput.value);
                if (!vehicle) return;

                typeSelect.value = vehicle.dataset.vehicleType;
                brandInput.value = vehicle.dataset.vehicleBrand;
                updateVehicleSuggestions();
            });
            typeSelect.addEventListener('change', () => updateVehicleSuggestions(true));
            brandInput.addEventListener('input', () => updateVehicleSuggestions());
            brandInput.addEventListener('change', clearMismatchedPlate);
            updateVehicleSuggestions();
            row.querySelector('[data-remove-bbm-row]').addEventListener('click', () => {
                row.remove();
                renumberRows();
            });
        };

        getRows().forEach(attachFuelRow);
        renumberRows();

        addFuelRowButton.addEventListener('click', () => {
            const rows = getRows();
            if (rows.length >= 50) return;

            const row = rows[rows.length - 1].cloneNode(true);
            row.querySelectorAll('.field-error').forEach((error) => error.remove());
            row.querySelectorAll('input, textarea').forEach((input) => {
                if (input.matches('[data-fuel-liters], [data-fuel-unit-price], [type="number"], textarea')) {
                    input.value = '';
                }
                input.classList.remove('!border-rose-400');
            });
            row.querySelector('[data-fuel-total-preview]').textContent = 'Rp0';
            fuelRows.append(row);
            renumberRows();
            window.initializeMoneyInputs(row);
            attachFuelRow(row);
        });

        const monthInput = document.getElementById('fuel-month');
        const yearInput = document.getElementById('fuel-year');
        const updateDayLimits = () => {
            const maxDay = new Date(Number(yearInput.value), Number(monthInput.value), 0).getDate();
            getRows().forEach((row) => {
                const dayInput = row.querySelector('[name$="[day]"]');
                dayInput.max = maxDay;
            });
        };
        monthInput.addEventListener('change', updateDayLimits);
        yearInput.addEventListener('change', updateDayLimits);
        updateDayLimits();
    }

    /* ------------------------------------------------------------------
     * Sidebar (mobile)
     * ------------------------------------------------------------------ */
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    const setSidebar = (open) => {
        if (!sidebar) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        overlay?.classList.toggle('hidden', !open);
        document.body.classList.toggle('overflow-hidden', open);
    };

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            setSidebar(sidebar?.classList.contains('-translate-x-full'));
        });
    });

    overlay?.addEventListener('click', () => setSidebar(false));

    document.querySelectorAll('#sidebar a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 1024) setSidebar(false);
        });
    });

    /* ------------------------------------------------------------------
     * Dropdowns
     * ------------------------------------------------------------------ */
    const closeDropdowns = (except = null) => {
        document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
            if (dropdown !== except) dropdown.classList.add('hidden');
        });
    };

    document.querySelectorAll('[data-dropdown-toggle]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.stopPropagation();
            const target = document.getElementById(button.dataset.dropdownToggle);
            if (!target) return;
            const willOpen = target.classList.contains('hidden');
            closeDropdowns(target);
            target.classList.toggle('hidden', !willOpen);
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-dropdown]')) closeDropdowns();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeDropdowns();
            setSidebar(false);
        }
    });

    /* ------------------------------------------------------------------
     * Confirm destructive actions
     * ------------------------------------------------------------------ */
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    /* ------------------------------------------------------------------
     * Auto dismiss toasts
     * ------------------------------------------------------------------ */
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        window.setTimeout(() => {
            toast.style.transition = 'opacity .35s ease, transform .35s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(20px)';
            window.setTimeout(() => toast.remove(), 400);
        }, 6000);
    });

    /* ------------------------------------------------------------------
     * Report type -> month field
     * ------------------------------------------------------------------ */
    const typeInputs = document.querySelectorAll('[data-report-type]');
    const monthField = document.querySelector('[data-month-field]');

    if (typeInputs.length && monthField) {
        const monthSelect = monthField.querySelector('select');
        const syncMonth = () => {
            const selected = Array.from(typeInputs).find((input) => input.checked)?.value;
            const isMonthly = selected === 'bulanan';
            monthField.classList.toggle('hidden', !isMonthly);
            if (monthSelect) {
                monthSelect.required = isMonthly;
                monthSelect.disabled = !isMonthly;
            }
        };
        typeInputs.forEach((input) => input.addEventListener('change', syncMonth));
        syncMonth();
    }

    /* ------------------------------------------------------------------
     * File upload preview
     * ------------------------------------------------------------------ */
    document.querySelectorAll('[data-upload]').forEach((wrapper) => {
        const input = wrapper.querySelector('input[type="file"]');
        const zone = wrapper.querySelector('[data-dropzone]');
        const list = wrapper.querySelector('[data-file-list]');
        const maxFiles = Number(input?.dataset.maxFiles || 5);
        const maxSize = Number(input?.dataset.maxSize || 10 * 1024 * 1024);
        let files = [];

        if (!input || !zone || !list) return;

        const renderFiles = () => {
            list.innerHTML = '';
            files.forEach((file, index) => {
                const row = document.createElement('div');
                row.className = 'file-row';

                const icon = document.createElement('span');
                icon.className = 'icon-tile tone-emerald h-9 w-9 rounded-lg text-[10px] font-extrabold';
                icon.textContent = (file.name.split('.').pop() || 'FILE').slice(0, 4).toUpperCase();

                const meta = document.createElement('div');
                meta.className = 'min-w-0 flex-1';
                const name = document.createElement('p');
                name.className = 'truncate text-xs font-semibold text-slate-700';
                name.textContent = file.name;
                const size = document.createElement('p');
                size.className = 'text-[11px] text-slate-400';
                size.textContent = `${(file.size / 1024).toFixed(0)} KB`;
                meta.append(name, size);

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600';
                remove.innerHTML = '<svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>';
                remove.addEventListener('click', () => {
                    files.splice(index, 1);
                    syncInput();
                    renderFiles();
                });

                row.append(icon, meta, remove);
                list.append(row);
            });
        };

        const syncInput = () => {
            const dataTransfer = new DataTransfer();
            files.forEach((file) => dataTransfer.items.add(file));
            input.files = dataTransfer.files;
            zone.classList.toggle('hidden', files.length >= maxFiles);
        };

        const addFiles = (incoming) => {
            files = Array.from(incoming)
                .slice(0, maxFiles)
                .filter((file) => file.size <= maxSize);
            syncInput();
            renderFiles();
        };

        input.addEventListener('change', () => addFiles(input.files));

        ['dragenter', 'dragover'].forEach((eventName) => {
            zone.addEventListener(eventName, (event) => {
                event.preventDefault();
                zone.classList.add('is-dragging');
            });
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            zone.addEventListener(eventName, (event) => {
                event.preventDefault();
                zone.classList.remove('is-dragging');
            });
        });

        zone.addEventListener('drop', (event) => {
            if (event.dataTransfer?.files?.length) addFiles(event.dataTransfer.files);
        });
    });

    /* ------------------------------------------------------------------
     * Single file label
     * ------------------------------------------------------------------ */
    document.querySelectorAll('input[type="file"][data-file-label]').forEach((input) => {
        input.addEventListener('change', () => {
            const label = document.querySelector(`[data-file-name="${input.id}"]`);
            if (label) label.textContent = input.files?.[0]?.name || 'Belum ada berkas dipilih';
        });
    });

    /* ------------------------------------------------------------------
     * Password visibility
     * ------------------------------------------------------------------ */
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    /* ------------------------------------------------------------------
     * Copy to clipboard
     * ------------------------------------------------------------------ */
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const value = button.dataset.copy;
            try {
                await navigator.clipboard.writeText(value);
                const original = button.innerHTML;
                button.innerHTML = '<span class="text-emerald-600">Tersalin!</span>';
                window.setTimeout(() => (button.innerHTML = original), 1500);
            } catch (error) {
                // Clipboard API can be unavailable on insecure origins.
            }
        });
    });

    /* ------------------------------------------------------------------
     * Keyboard shortcut: "/" focuses global search
     * ------------------------------------------------------------------ */
    const globalSearch = document.getElementById('global-search');
    document.addEventListener('keydown', (event) => {
        if (event.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
            event.preventDefault();
            globalSearch?.focus();
        }
    });

    /* ------------------------------------------------------------------
     * Character counter
     * ------------------------------------------------------------------ */
    const description = document.getElementById('description');
    const charCount = document.querySelector('[data-char-count]');
    if (description && charCount) {
        const updateCount = () => {
            charCount.textContent = `${description.value.length} karakter`;
        };
        description.addEventListener('input', updateCount);
        updateCount();
    }

    /* ------------------------------------------------------------------
     * Print
     * ------------------------------------------------------------------ */
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });
});
