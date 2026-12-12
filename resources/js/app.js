import './bootstrap';

/**
 * Responsive Navbar measurement without hardcoded breakpoints (modern-web-guidance: navbar).
 */
function initResponsiveNavbar() {
    const header = document.querySelector('.site-header');
    if (!header) {
        return;
    }

    const inner = header.querySelector('.header-inner');
    const menu = header.querySelector('#site-menu');
    if (!inner || !menu) {
        return;
    }

    let lastCollapsedWidth = 0;

    const measure = () => {
        const isCurrentlyWide = header.classList.contains('is-wide');
        const currentWidth = header.getBoundingClientRect().width;

        if (!isCurrentlyWide && currentWidth <= lastCollapsedWidth && lastCollapsedWidth > 0) {
            return;
        }

        const wasOpen = !isCurrentlyWide && menu.matches(':popover-open');

        header.classList.add('is-measuring');
        header.classList.add('is-wide');
        menu.removeAttribute('popover');

        const fitsInline = inner.scrollWidth <= inner.clientWidth;

        if (!fitsInline) {
            header.classList.remove('is-wide');
            menu.setAttribute('popover', 'auto');
            lastCollapsedWidth = currentWidth;
            if (wasOpen && typeof menu.showPopover === 'function') {
                menu.showPopover();
            }
        } else {
            lastCollapsedWidth = 0;
        }

        requestAnimationFrame(() => {
            header.classList.remove('is-measuring');
        });
    };

    const observer = new ResizeObserver(() => measure());
    observer.observe(header);
    observer.observe(menu);
    measure();
}

/**
 * Progressive form validation UX: validate on blur, clear on input, focus first error on submit.
 */
function initAccessibleForms() {
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        const fields = form.querySelectorAll('input, select, textarea');

        fields.forEach((field) => {
            field.addEventListener('input', () => {
                field.setCustomValidity('');
                if (field.getAttribute('aria-invalid') === 'true' && field.checkValidity()) {
                    field.removeAttribute('aria-invalid');
                }
            });

            field.addEventListener('blur', () => {
                if (field.value !== '' && !field.checkValidity()) {
                    field.setAttribute('aria-invalid', 'true');
                }
            });
        });

        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                const firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) {
                    firstInvalid.setAttribute('aria-invalid', 'true');
                    firstInvalid.focus();
                }
            } else {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
            }
        });
    });
}

/**
 * Native dialog reset & close cleanup.
 */
function initDialogs() {
    document.querySelectorAll('dialog.ui-modal').forEach((dialog) => {
        dialog.addEventListener('close', () => {
            dialog.returnValue = '';
        });
    });

    if (!('commandForElement' in HTMLButtonElement.prototype)) {
        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('button[command="show-modal"][commandfor]');
            if (!trigger) {
                return;
            }
            const parentDialog = trigger.closest('dialog[open]');
            if (parentDialog) {
                parentDialog.close();
            }
            const target = document.getElementById(trigger.getAttribute('commandfor'));
            if (target && typeof target.showModal === 'function') {
                target.showModal();
            }
        });
    } else {
        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('button[data-close-parent-dialog][commandfor]');
            if (!trigger) {
                return;
            }
            trigger.closest('dialog[open]')?.close();
        });
    }

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const isOutside = (event, dialog) => {
            const rect = dialog.getBoundingClientRect();
            return event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom;
        };

        document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (event) => {
                pressedOutside = isOutside(event, dialog);
            });
            dialog.addEventListener('pointerup', (event) => {
                if (pressedOutside && isOutside(event, dialog)) {
                    dialog.close();
                }
            });
        });
    }
}

/**
 * Persistent manual popover toasts with screen-reader announcement fallback.
 */
function initToasts() {
    const liveRegion = document.getElementById('sr-notifications');
    document.querySelectorAll('.toast-item[popover="manual"]').forEach((toast) => {
        if (typeof toast.showPopover === 'function') {
            toast.showPopover();
        }

        const text = toast.dataset.toastMessage || '';
        if (text !== '') {
            if (typeof document.ariaNotify === 'function') {
                document.ariaNotify(text);
            } else if (liveRegion) {
                liveRegion.textContent = text;
            }
        }

        const type = toast.dataset.toastType || 'info';
        if (type === 'success' || type === 'info') {
            let dismissTimer = window.setTimeout(() => {
                if (typeof toast.hidePopover === 'function' && toast.matches(':popover-open')) {
                    toast.hidePopover();
                }
            }, 5200);

            toast.addEventListener('pointerenter', () => {
                window.clearTimeout(dismissTimer);
            });
            toast.addEventListener('pointerleave', () => {
                dismissTimer = window.setTimeout(() => {
                    if (typeof toast.hidePopover === 'function' && toast.matches(':popover-open')) {
                        toast.hidePopover();
                    }
                }, 3000);
            });
        }
    });
}

/**
 * Accessible password visibility toggle (modern-web-guidance: forms).
 */
function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        const targetId = button.dataset.togglePassword;
        const input = targetId ? document.getElementById(targetId) : null;
        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const isMasked = input.type === 'password';
            input.type = isMasked ? 'text' : 'password';
            button.setAttribute('aria-pressed', isMasked ? 'true' : 'false');
            button.textContent = isMasked ? 'Hide' : 'Show';
        });
    });
}

/**
 * Mobile navigation drawer using scroll-snap & IntersectionObserver (modern-web-guidance: navigation-drawer).
 */
function initNavigationDrawer() {
    const drawer = document.getElementById('admin-drawer');
    const openBtn = document.getElementById('admin-drawer-open');
    const closeBtn = document.getElementById('admin-drawer-close');
    if (!drawer || !openBtn || !closeBtn) {
        return;
    }

    const scroller = drawer.querySelector('.Drawer-scroller');
    const sheet = drawer.querySelector('.Drawer-sheet');
    if (!scroller || !sheet) {
        return;
    }

    const openDrawer = async () => {
        drawer.showModal();
        if (!CSS.supports('scroll-initial-target', 'nearest')) {
            scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'instant' });
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        }
        scroller.scrollTo({ left: 0, behavior: 'auto' });
    };

    const closeDrawer = () => {
        scroller.scrollTo({ left: scroller.offsetWidth, behavior: 'auto' });
    };

    if (!CSS.supports('animation-timeline: scroll()')) {
        scroller.addEventListener('scroll', () => {
            const width = sheet.offsetWidth || 1;
            drawer.style.setProperty('--drawer-backdrop', String(Math.max(0, Math.min(1, 1 - scroller.scrollLeft / width))));
        });
    }

    const visibleThreshold = 1 / Math.max(window.innerWidth, 320);
    const observer = new IntersectionObserver(
        (entries) => {
            const entry = entries.at(-1);
            if (!entry) {
                return;
            }
            if (entry.intersectionRatio < visibleThreshold && drawer.open) {
                drawer.close();
                openBtn.setAttribute('aria-expanded', 'false');
            }
            if (entry.intersectionRatio >= 0.99) {
                openBtn.setAttribute('aria-expanded', 'true');
            }
        },
        { root: drawer, threshold: [visibleThreshold, 0.99] },
    );
    observer.observe(sheet);

    openBtn.addEventListener('click', openDrawer);
    closeBtn.addEventListener('click', closeDrawer);
    drawer.addEventListener('click', (event) => {
        if (!sheet.contains(event.target)) {
            closeDrawer();
        }
    });
    drawer.addEventListener('cancel', (event) => {
        if (event.cancelable) {
            event.preventDefault();
            closeDrawer();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initResponsiveNavbar();
    initAccessibleForms();
    initDialogs();
    initToasts();
    initPasswordToggles();
    initNavigationDrawer();
    initDesktopSidebarToggle();
    initGalleryLightbox();
    initPlotFinder();
    initLandSubdivisionTools();
    initGenealogyCanvases();
    initSmartTables();
    initSearchableSelects();
    initPermissionGuards();
});

/**
 * Collapsible desktop admin sidebar with localStorage persistence + collapsed icon-rail hover/focus tooltips.
 */
function initDesktopSidebarToggle() {
    const shell = document.getElementById('admin-shell');
    const toggleBtn = document.getElementById('desktop-sidebar-toggle');
    const tooltip = document.getElementById('sidebar-floating-tooltip');
    if (!shell || !toggleBtn) {
        return;
    }

    const storageKey = 're_admin_sidebar_collapsed';
    const hideTooltip = () => {
        if (!tooltip) {
            return;
        }
        if (tooltip.hasAttribute('popover') && typeof tooltip.hidePopover === 'function' && tooltip.matches(':popover-open')) {
            tooltip.hidePopover();
        }
        tooltip.hidden = true;
    };

    const applyState = (collapsed) => {
        shell.dataset.sidebarCollapsed = collapsed ? 'true' : 'false';
        toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        if (!collapsed) {
            hideTooltip();
        }
    };

    try {
        applyState(localStorage.getItem(storageKey) === 'true');
    } catch {
        applyState(false);
    }

    toggleBtn.addEventListener('click', () => {
        const nextCollapsed = shell.dataset.sidebarCollapsed !== 'true';
        applyState(nextCollapsed);
        try {
            localStorage.setItem(storageKey, String(nextCollapsed));
        } catch {
            // Ignore storage restrictions
        }
    });

    if (tooltip) {
        const showForLink = (link) => {
            if (shell.dataset.sidebarCollapsed !== 'true' || window.innerWidth < 1024) {
                return;
            }
            const label = link.dataset.tooltip;
            if (!label) {
                return;
            }
            const rect = link.getBoundingClientRect();
            tooltip.textContent = label;
            tooltip.hidden = false;
            tooltip.style.top = `${Math.round(rect.top + rect.height / 2 - 16)}px`;
            tooltip.style.left = `${Math.round(rect.right + 12)}px`;
            if (tooltip.hasAttribute('popover') && typeof tooltip.showPopover === 'function' && !tooltip.matches(':popover-open')) {
                tooltip.showPopover();
            }
        };

        shell.querySelectorAll('.admin-desktop-sidebar [data-tooltip]').forEach((link) => {
            link.addEventListener('pointerenter', () => showForLink(link));
            link.addEventListener('focusin', () => showForLink(link));
            link.addEventListener('pointerleave', hideTooltip);
            link.addEventListener('focusout', hideTooltip);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                hideTooltip();
            }
        });

        shell.querySelectorAll('.admin-desktop-sidebar .sidebar-group > summary').forEach((summary) => {
            summary.addEventListener('click', () => {
                if (shell.dataset.sidebarCollapsed === 'true') {
                    applyState(false);
                }
                const currentDetails = summary.closest('details.sidebar-group');
                if (currentDetails && !currentDetails.hasAttribute('open')) {
                    shell.querySelectorAll('.admin-desktop-sidebar details.sidebar-group[open]').forEach((other) => {
                        if (other !== currentDetails) {
                            other.removeAttribute('open');
                        }
                    });
                }
            });
        });

        const sidebarScrollNav = shell.querySelector('.admin-desktop-sidebar .sidebar-scroll');
        if (sidebarScrollNav) {
            const scrollStorageKey = 're_admin_sidebar_scroll_top';
            try {
                const savedScrollTop = sessionStorage.getItem(scrollStorageKey);
                if (savedScrollTop !== null) {
                    const parsed = Number.parseInt(savedScrollTop, 10);
                    if (!Number.isNaN(parsed)) {
                        requestAnimationFrame(() => {
                            sidebarScrollNav.scrollTop = parsed;
                        });
                    }
                }
            } catch {
                // Ignore storage errors
            }

            const saveScroll = () => {
                try {
                    sessionStorage.setItem(scrollStorageKey, String(sidebarScrollNav.scrollTop));
                } catch {
                    // Ignore storage errors
                }
            };

            sidebarScrollNav.addEventListener('scroll', saveScroll, { passive: true });
            sidebarScrollNav.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', saveScroll);
            });
        }
    }
}

/**
 * Lightbox preview for landing page architectural gallery using native <dialog>.
 */
function initGalleryLightbox() {
    const dialog = document.getElementById('gallery-lightbox');
    const img = document.getElementById('gallery-lightbox-img');
    const caption = document.getElementById('gallery-lightbox-title');
    if (!dialog || !img || !caption) {
        return;
    }

    document.querySelectorAll('[data-gallery-src]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            img.src = trigger.dataset.gallerySrc || '';
            img.alt = trigger.dataset.galleryTitle || 'Project view';
            caption.textContent = trigger.dataset.galleryTitle || 'Project Gallery';
            dialog.showModal();
        });
    });
}

/**
 * Plot finder pre-fills the callback inquiry section smoothly.
 */
function initPlotFinder() {
    const form = document.getElementById('plot-finder-form');
    const targetArea = document.getElementById('field-preferred_area');
    const targetSize = document.getElementById('field-plot_dimension');
    const inquirySection = document.getElementById('callback-inquiry');
    if (!form || !targetArea || !inquirySection) {
        return;
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const selectedArea = form.querySelector('[name="finder_area"]')?.value;
        const selectedSize = form.querySelector('[name="finder_size"]')?.value;
        if (selectedArea) {
            targetArea.value = selectedArea;
        }
        if (targetSize && selectedSize) {
            targetSize.value = selectedSize;
        }
        inquirySection.scrollIntoView({ behavior: 'smooth' });
        targetArea.focus();
    });
}

/**
 * Interactive Visual Plot Map filters, Mother Land subdivision blueprint previewer, and Plot Splitter.
 */
function initLandSubdivisionTools() {
    // 1. Visual Map Status + Compass Facing Filter Pills
    const filterBar = document.querySelector('[data-map-filters]');
    const compassBar = document.querySelector('[data-compass-controls]');
    if (filterBar || compassBar) {
        const tiles = document.querySelectorAll('[data-plot-tile]');
        let activeBucket = 'all';
        let activeCompass = 'all';

        const applyMapFilters = () => {
            tiles.forEach((tile) => {
                const tileBucket = tile.dataset.plotBucket || 'available';
                const tileFacing = tile.dataset.plotFacing || 'other';
                const bucketOk = activeBucket === 'all'
                    ? tileBucket !== 'subdivided'
                    : tileBucket === activeBucket;
                const compassOk = activeCompass === 'all' || tileFacing === activeCompass;
                tile.classList.toggle('hidden', !(bucketOk && compassOk));
            });
        };

        filterBar?.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-map-filter]');
            if (!btn) {
                return;
            }
            activeBucket = btn.dataset.mapFilter || 'all';
            filterBar.querySelectorAll('[data-map-filter]').forEach((item) => {
                item.classList.toggle('bg-emerald-700', item === btn);
                item.classList.toggle('text-white', item === btn);
                item.classList.toggle('bg-white', item !== btn);
                item.classList.toggle('text-slate-700', item !== btn);
            });
            applyMapFilters();
        });

        compassBar?.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-compass-filter]');
            if (!btn) {
                return;
            }
            activeCompass = btn.dataset.compassFilter || 'all';
            compassBar.querySelectorAll('[data-compass-filter]').forEach((item) => {
                item.setAttribute('aria-pressed', item === btn ? 'true' : 'false');
            });
            applyMapFilters();
        });

        applyMapFilters();
    }

    // 2. Master Land Parcel Subdivision Live Preview & Custom Mode
    document.querySelectorAll('[data-subdivide-form]').forEach((form) => {
        const capacity = Number.parseFloat(form.dataset.remainingArea || '0');
        const unit = form.dataset.unit || 'sq.ft';
        const defaultRate = Number.parseFloat(form.dataset.defaultRate || '1500');
        const modeInput = form.querySelector('[data-subdivide-mode]');
        const uniformPanel = form.querySelector('[data-mode-panel="UNIFORM"]');
        const customPanel = form.querySelector('[data-mode-panel="CUSTOM"]');
        const customRows = form.querySelector('[data-custom-pieces-list]');
        const addRowBtn = form.querySelector('[data-add-custom-piece]');
        const previewBox = form.querySelector('[data-subdivide-preview]');
        const summaryLabel = form.querySelector('[data-subdivide-summary]');

        const syncDimensions = () => {
            const w = Number.parseFloat(form.querySelector('[name="width_ft"]')?.value || '0');
            const l = Number.parseFloat(form.querySelector('[name="length_ft"]')?.value || '0');
            const areaInput = form.querySelector('[name="area"]');
            if (w > 0 && l > 0 && areaInput) {
                areaInput.value = String(Math.round(w * l * 100) / 100);
            }
        };

        const renderPreview = () => {
            if (!previewBox || !summaryLabel) {
                return;
            }

            const mode = modeInput?.value || 'UNIFORM';
            const boxes = [];
            let totalUsed = 0;

            if (mode === 'UNIFORM') {
                const prefix = (form.querySelector('[name="prefix"]')?.value || 'P-').toUpperCase();
                const startNum = Math.max(1, Number.parseInt(form.querySelector('[name="start_number"]')?.value || '101', 10));
                const count = Math.min(48, Math.max(0, Number.parseInt(form.querySelector('[name="count"]')?.value || '0', 10)));
                const w = Number.parseFloat(form.querySelector('[name="width_ft"]')?.value || '0');
                const l = Number.parseFloat(form.querySelector('[name="length_ft"]')?.value || '0');
                const area = Number.parseFloat(form.querySelector('[name="area"]')?.value || '0') || (w > 0 && l > 0 ? w * l : 0);
                const rate = Number.parseFloat(form.querySelector('[name="rate_per_unit"]')?.value || String(defaultRate));
                const directPrice = Number.parseFloat(form.querySelector('[name="base_price"]')?.value || '0');
                const piecePrice = directPrice > 0 ? directPrice : Math.round(area * rate);

                for (let i = 0; i < count; i += 1) {
                    totalUsed += area;
                    boxes.push({
                        label: `${prefix}${startNum + i}`,
                        area,
                        dim: w > 0 && l > 0 ? `${w}×${l}` : '',
                        price: piecePrice,
                    });
                }
            } else if (customRows) {
                customRows.querySelectorAll('[data-piece-row]').forEach((row) => {
                    const label = (row.querySelector('[data-piece-number]')?.value || '?').toUpperCase();
                    const area = Number.parseFloat(row.querySelector('[data-piece-area]')?.value || '0');
                    const price = Number.parseFloat(row.querySelector('[data-piece-price]')?.value || '0');
                    if (area > 0) {
                        totalUsed += area;
                        boxes.push({ label, area, dim: '', price });
                    }
                });
            }

            const leftover = Math.round((capacity - totalUsed) * 100) / 100;
            const overCapacity = leftover < -0.01;

            summaryLabel.innerHTML = '';
            const span = document.createElement('span');
            span.className = overCapacity ? 'font-bold text-rose-700' : 'font-semibold text-emerald-800';
            span.textContent = overCapacity
                ? `Exceeds remaining capacity by ${Math.abs(leftover).toLocaleString()} ${unit}!`
                : `Carving ${boxes.length} plot(s) • Using ${totalUsed.toLocaleString()} ${unit} • Leftover Mother Land: ${leftover.toLocaleString()} ${unit}`;
            summaryLabel.appendChild(span);

            previewBox.innerHTML = '';
            boxes.slice(0, 16).forEach((box) => {
                const el = document.createElement('div');
                el.className = `rounded-lg border px-2.5 py-2 text-[11px] leading-tight ${overCapacity ? 'border-rose-300 bg-rose-50 text-rose-900' : 'border-emerald-300 bg-emerald-50 text-emerald-950'}`;
                const title = document.createElement('div');
                title.className = 'font-bold';
                title.textContent = box.label;
                const meta = document.createElement('div');
                meta.className = 'text-[10px] opacity-80';
                meta.textContent = `${box.area.toLocaleString()} ${unit}${box.dim ? ` (${box.dim})` : ''}`;
                el.append(title, meta);
                previewBox.appendChild(el);
            });

            if (boxes.length > 16) {
                const more = document.createElement('div');
                more.className = 'rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-[11px] font-semibold text-slate-600 flex items-center justify-center';
                more.textContent = `+${boxes.length - 16} more plots`;
                previewBox.appendChild(more);
            }

            if (leftover > 0) {
                const remEl = document.createElement('div');
                remEl.className = 'rounded-lg border-2 border-dashed border-amber-300 bg-amber-50/70 px-2.5 py-2 text-[11px] text-amber-900';
                remEl.textContent = `Remaining: ${leftover.toLocaleString()} ${unit}`;
                previewBox.appendChild(remEl);
            }
        };

        form.querySelectorAll('[data-mode-btn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetMode = btn.dataset.modeBtn;
                if (modeInput) {
                    modeInput.value = targetMode;
                }
                form.querySelectorAll('[data-mode-btn]').forEach((b) => {
                    b.classList.toggle('bg-emerald-700', b === btn);
                    b.classList.toggle('text-white', b === btn);
                    b.classList.toggle('bg-white', b !== btn);
                    b.classList.toggle('text-slate-700', b !== btn);
                });
                if (uniformPanel && customPanel) {
                    uniformPanel.classList.toggle('hidden', targetMode !== 'UNIFORM');
                    customPanel.classList.toggle('hidden', targetMode !== 'CUSTOM');
                    uniformPanel.querySelectorAll('input').forEach((inp) => {
                        inp.disabled = targetMode !== 'UNIFORM';
                    });
                    customPanel.querySelectorAll('input').forEach((inp) => {
                        inp.disabled = targetMode !== 'CUSTOM';
                    });
                }
                renderPreview();
            });
        });

        // Disable custom inputs initially while UNIFORM mode is active
        if (customPanel) {
            customPanel.querySelectorAll('input').forEach((inp) => {
                inp.disabled = true;
            });
        }

        if (addRowBtn && customRows) {
            addRowBtn.addEventListener('click', () => {
                const idx = customRows.querySelectorAll('[data-piece-row]').length;
                const parcelCode = form.dataset.parcelCode || 'P';
                const row = document.createElement('div');
                row.dataset.pieceRow = '1';
                row.className = 'grid gap-2 sm:grid-cols-5 items-end bg-slate-50 p-2.5 rounded-lg border border-slate-200';
                row.innerHTML = `
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Plot No. *</label><input type="text" name="pieces[${idx}][plot_number]" data-piece-number value="${parcelCode}-${101 + idx}" required class="form-control"></div>
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Area (${unit}) *</label><input type="number" step="0.01" name="pieces[${idx}][area]" data-piece-area value="1200" required class="form-control"></div>
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Facing</label><input type="text" name="pieces[${idx}][facing]" value="East" class="form-control"></div>
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Base Price (₹) *</label><input type="number" step="0.01" name="pieces[${idx}][base_price]" data-piece-price value="${Math.round(1200 * defaultRate)}" required class="form-control"></div>
                    <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 pb-2"><input type="checkbox" name="pieces[${idx}][is_corner]" value="1" class="h-4 w-4 accent-emerald-800"> Corner</label>
                `;
                customRows.appendChild(row);
                renderPreview();
            });
        }

        form.addEventListener('input', (event) => {
            if (event.target.matches('[name="width_ft"], [name="length_ft"]')) {
                syncDimensions();
            }
            renderPreview();
        });

        renderPreview();
    });

    // 3. Individual Existing Plot Splitter (Split into 2/3/4 equal or custom pieces)
    document.querySelectorAll('[data-split-form]').forEach((form) => {
        const parentArea = Number.parseFloat(form.dataset.parentArea || '0');
        const parentPrice = Number.parseFloat(form.dataset.parentPrice || '0');
        const parentNum = form.dataset.parentNumber || 'P';
        const unit = form.dataset.unit || 'sq.ft';
        const list = form.querySelector('[data-split-pieces-list]');
        const bar = form.querySelector('[data-split-blueprint-bar]');
        const statusEl = form.querySelector('[data-split-status]');

        const buildRow = (idx, num, area, price) => {
            const row = document.createElement('div');
            row.dataset.splitRow = '1';
            row.className = 'grid gap-2 sm:grid-cols-5 items-end rounded-xl border border-slate-200 bg-slate-50 p-3';
            row.innerHTML = `
                <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Child Plot No. *</label><input type="text" name="pieces[${idx}][plot_number]" data-split-num value="${num}" required class="form-control"></div>
                <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Area (${unit}) *</label><input type="number" step="0.01" name="pieces[${idx}][area]" data-split-area value="${area}" required class="form-control"></div>
                <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Facing</label><input type="text" name="pieces[${idx}][facing]" value="${form.dataset.facing || 'East'}" class="form-control"></div>
                <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Base Price (₹) *</label><input type="number" step="0.01" name="pieces[${idx}][base_price]" data-split-price value="${price}" required class="form-control"></div>
                <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 pb-2"><input type="checkbox" name="pieces[${idx}][is_corner]" value="1" class="h-4 w-4 accent-emerald-800"> Corner</label>
            `;
            return row;
        };

        const renderSplitPreview = () => {
            if (!list || !bar || !statusEl) {
                return;
            }
            const pieces = [];
            let sumArea = 0;
            list.querySelectorAll('[data-split-row]').forEach((row) => {
                const label = (row.querySelector('[data-split-num]')?.value || '?').toUpperCase();
                const area = Number.parseFloat(row.querySelector('[data-split-area]')?.value || '0');
                if (area > 0) {
                    sumArea += area;
                    pieces.push({ label, area });
                }
            });
            const rem = Math.round((parentArea - sumArea) * 100) / 100;
            const valid = rem >= -0.01 && pieces.length >= 2;
            statusEl.textContent = rem < -0.01
                ? `Over parent area by ${Math.abs(rem).toLocaleString()} ${unit}!`
                : `Total Allocated: ${sumArea.toLocaleString()} / ${parentArea.toLocaleString()} ${unit} (Unallocated: ${Math.max(0, rem).toLocaleString()} ${unit})`;
            statusEl.className = `text-xs font-semibold ${rem < -0.01 ? 'text-rose-700' : 'text-emerald-800'}`;

            bar.innerHTML = '';
            pieces.forEach((p, idx) => {
                const pct = Math.max(8, Math.min(100, (p.area / Math.max(parentArea, 1)) * 100));
                const seg = document.createElement('div');
                seg.style.width = `${pct}%`;
                seg.className = `px-2 py-2 text-[11px] font-bold text-center border-r border-white last:border-r-0 ${idx % 2 === 0 ? 'bg-emerald-600 text-white' : 'bg-teal-600 text-white'}`;
                seg.textContent = `${p.label} (${p.area})`;
                bar.appendChild(seg);
            });
            if (rem > 0) {
                const remPct = Math.max(8, (rem / Math.max(parentArea, 1)) * 100);
                const remSeg = document.createElement('div');
                remSeg.style.width = `${remPct}%`;
                remSeg.className = 'px-2 py-2 text-[11px] font-semibold text-center bg-amber-100 text-amber-900';
                remSeg.textContent = `${rem} left`;
                bar.appendChild(remSeg);
            }
            bar.dataset.valid = String(valid);
        };

        const populateEqualSplit = (parts) => {
            if (!list) {
                return;
            }
            list.innerHTML = '';
            const suffix = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            const eachArea = Math.floor((parentArea / parts) * 100) / 100;
            const eachPrice = Math.round((parentPrice / parts) * 100) / 100;
            for (let i = 0; i < parts; i += 1) {
                const area = i === parts - 1 ? Math.round((parentArea - eachArea * (parts - 1)) * 100) / 100 : eachArea;
                const price = i === parts - 1 ? Math.round((parentPrice - eachPrice * (parts - 1)) * 100) / 100 : eachPrice;
                list.appendChild(buildRow(i, `${parentNum}${suffix[i] || `-${i + 1}`}`, area, price));
            }
            renderSplitPreview();
        };

        form.querySelectorAll('[data-split-preset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                populateEqualSplit(Number.parseInt(btn.dataset.splitPreset || '2', 10));
            });
        });

        form.querySelector('[data-add-split-piece]')?.addEventListener('click', () => {
            if (!list) {
                return;
            }
            const idx = list.querySelectorAll('[data-split-row]').length;
            if (idx >= 12) {
                return;
            }
            list.appendChild(buildRow(idx, `${parentNum}-${idx + 1}`, Math.round((parentArea / (idx + 1)) * 100) / 100, Math.round(parentPrice / (idx + 1))));
            renderSplitPreview();
        });

        form.addEventListener('input', renderSplitPreview);
        populateEqualSplit(2);
    });

    // 4. Inline 2D Visual CAD Plot Cutter Workbench (Right inside Visual Map)
    initCadCutterWorkbench();
}

/**
 * Interactive 2D CAD SVG Plot Cutter inside Visual Site Map.
 */
function initCadCutterWorkbench() {
    const workbench = document.getElementById('inline-cad-cutter');
    const form = workbench?.querySelector('[data-cad-cutter-form]');
    const svg = document.getElementById('cad-cutter-svg');
    if (!workbench || !form || !svg) {
        return;
    }

    const headingEl = workbench.querySelector('[data-cutter-heading]');
    const statusEl = workbench.querySelector('[data-cutter-status]');
    const axisInput = workbench.querySelector('[data-cutter-axis]');
    const partsInput = workbench.querySelector('[data-cutter-parts]');
    const widthInput = workbench.querySelector('[data-cutter-width]');
    const lengthInput = workbench.querySelector('[data-cutter-length]');
    const internalRoadInput = workbench.querySelector('[data-cutter-internal-road]');
    const ratioInput = workbench.querySelector('[data-cutter-ratio]');
    const ratioLabel = workbench.querySelector('[data-cutter-ratio-label]');
    const facingInput = workbench.querySelector('[data-cutter-facing]');
    const frontRoadInput = workbench.querySelector('[data-cutter-front-road]');
    const rateInput = workbench.querySelector('[data-cutter-rate]');
    const roadAreaHidden = workbench.querySelector('[data-cutter-road-area]');
    const piecesList = workbench.querySelector('[data-cutter-pieces-list]');

    let currentPlot = {
        number: 'P',
        area: 1200,
        unit: 'sq.ft',
        price: 1800000,
    };

    const svgNs = 'http://www.w3.org/2000/svg';
    const addSvgEl = (tag, attrs = {}, text = null) => {
        const el = document.createElementNS(svgNs, tag);
        Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, String(v)));
        if (text !== null) {
            el.textContent = text;
        }
        return el;
    };

    const computeAndRender = () => {
        const axis = axisInput?.value || 'VERTICAL';
        let count = Math.max(2, Math.min(6, Number.parseInt(partsInput?.value || '2', 10)));
        if (axis === 'GRID') {
            count = 4;
            if (partsInput) {
                partsInput.value = '4';
            }
        }

        const totalW = Math.max(10, Number.parseFloat(widthInput?.value || '40'));
        const totalL = Math.max(10, Number.parseFloat(lengthInput?.value || '30'));
        const ratio = Number.parseInt(ratioInput?.value || '50', 10);
        const roadStripW = Number.parseFloat(internalRoadInput?.value || '0');
        const frontRoadW = Number.parseFloat(frontRoadInput?.value || '30');
        const facing = facingInput?.value || 'East';
        const rate = Math.max(1, Number.parseFloat(rateInput?.value || '1500'));

        if (ratioLabel) {
            ratioLabel.textContent = count === 2 && axis !== 'GRID' ? `${ratio}% / ${100 - ratio}%` : 'Equal Cut';
        }

        // Compute internal road area deduction (if road strip > 0)
        let roadArea = 0;
        let usableW = totalW;
        let usableL = totalL;
        if (roadStripW > 0) {
            if (axis === 'VERTICAL') {
                roadArea = Math.round(roadStripW * totalL * 100) / 100;
                usableW = Math.max(4, totalW - roadStripW);
            } else {
                roadArea = Math.round(totalW * roadStripW * 100) / 100;
                usableL = Math.max(4, totalL - roadStripW);
            }
        }

        if (roadAreaHidden) {
            roadAreaHidden.value = String(roadArea);
        }

        const totalUsableArea = Math.min(currentPlot.area - roadArea, Math.round(usableW * usableL * 100) / 100);
        const suffix = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        const rects = [];

        if (axis === 'GRID') {
            const halfW = Math.round((usableW / 2) * 100) / 100;
            const halfL = Math.round((usableL / 2) * 100) / 100;
            for (let row = 0; row < 2; row += 1) {
                for (let col = 0; col < 2; col += 1) {
                    const idx = row * 2 + col;
                    const a = Math.round((halfW * halfL) * 100) / 100;
                    rects.push({
                        idx,
                        num: `${currentPlot.number}${suffix[idx]}`,
                        w: halfW,
                        l: halfL,
                        area: a,
                        price: Math.round(a * rate),
                        corner: true,
                        sideRoad: roadStripW > 0 ? roadStripW : frontRoadW,
                    });
                }
            }
        } else {
            const weights = [];
            if (count === 2) {
                weights.push(ratio / 100, (100 - ratio) / 100);
            } else {
                for (let i = 0; i < count; i += 1) {
                    weights.push(1 / count);
                }
            }

            weights.forEach((wt, idx) => {
                const w = axis === 'VERTICAL' ? Math.round(usableW * wt * 100) / 100 : usableW;
                const l = axis === 'HORIZONTAL' ? Math.round(usableL * wt * 100) / 100 : usableL;
                const a = Math.round(w * l * 100) / 100;
                rects.push({
                    idx,
                    num: `${currentPlot.number}${suffix[idx] || `-${idx + 1}`}`,
                    w,
                    l,
                    area: a,
                    price: Math.round(a * rate),
                    corner: idx === 0 || idx === count - 1,
                    sideRoad: idx === 0 && roadStripW > 0 ? roadStripW : null,
                });
            });
        }

        const sumChildArea = Math.round(rects.reduce((acc, r) => acc + r.area, 0) * 100) / 100;
        const exceedsParent = sumChildArea + roadArea > currentPlot.area + 0.05;

        if (statusEl) {
            statusEl.textContent = exceedsParent
                ? `Warning: ${sumChildArea.toLocaleString()} + ${roadArea.toLocaleString()} road exceeds parent (${currentPlot.area.toLocaleString()} ${currentPlot.unit}) — adjust dimensions.`
                : `${rects.length} Sub-Plots (${sumChildArea.toLocaleString()} ${currentPlot.unit}) + ${roadArea.toLocaleString()} ${currentPlot.unit} Road = ${(sumChildArea + roadArea).toLocaleString()} / ${currentPlot.area.toLocaleString()} ${currentPlot.unit}`;
            statusEl.className = `text-xs font-bold ${exceedsParent ? 'text-rose-700' : 'text-emerald-800'}`;
        }

        // Draw CAD Blueprint SVG (viewBox 720 x 270)
        svg.innerHTML = '';
        const boxX = 78;
        const boxY = 58;
        const boxW = 540;
        const boxH = 176;

        // Top Approach Road
        svg.appendChild(addSvgEl('rect', { x: boxX, y: 24, width: boxW, height: 24, rx: 4, fill: '#334155' }));
        svg.appendChild(addSvgEl('text', { x: boxX + boxW / 2, y: 40, 'text-anchor': 'middle', 'font-size': 10, 'font-weight': 700, fill: '#f8fafc' }, `${frontRoadW} FT APPROACH ROAD (${facing.toUpperCase()} FACING)`));

        // Mini SVG Compass in top-left corner
        svg.appendChild(addSvgEl('circle', { cx: 36, cy: 36, r: 22, fill: '#ffffff', stroke: '#cbd5e1', 'stroke-width': 1.5 }));
        svg.appendChild(addSvgEl('polygon', { points: '36,17 40,35 36,31 32,35', fill: '#dc2626' }));
        svg.appendChild(addSvgEl('text', { x: 36, y: 29, 'text-anchor': 'middle', 'font-size': 8, 'font-weight': 800, fill: '#991b1b' }, 'N'));

        // Outer Dimension Labels (Width ft top & Length ft left)
        svg.appendChild(addSvgEl('text', { x: boxX + boxW / 2, y: boxY - 3, 'text-anchor': 'middle', 'font-size': 10, 'font-weight': 700, fill: '#065f46' }, `◄── Total Width: ${totalW} ft ──►`));
        svg.appendChild(addSvgEl('text', { x: 42, y: boxY + boxH / 2, 'text-anchor': 'middle', 'font-size': 10, 'font-weight': 700, fill: '#065f46', transform: `rotate(-90 42 ${boxY + boxH / 2})` }, `↕ Depth: ${totalL} ft`));

        // Outer border
        svg.appendChild(addSvgEl('rect', { x: boxX, y: boxY, width: boxW, height: boxH, fill: '#f8fafc', stroke: exceedsParent ? '#e11d48' : '#059669', 'stroke-width': 2 }));

        if (axis === 'VERTICAL') {
            const roadVisualW = roadStripW > 0 ? Math.max(26, (roadStripW / totalW) * boxW) : 0;
            const availVisualW = boxW - roadVisualW;
            let cursorX = boxX;

            rects.forEach((r, idx) => {
                if (roadStripW > 0 && idx === Math.floor(rects.length / 2)) {
                    svg.appendChild(addSvgEl('rect', { x: cursorX, y: boxY, width: roadVisualW, height: boxH, fill: '#475569' }));
                    svg.appendChild(addSvgEl('text', { x: cursorX + roadVisualW / 2, y: boxY + boxH / 2, 'text-anchor': 'middle', 'font-size': 9, 'font-weight': 700, fill: '#f8fafc', transform: `rotate(-90 ${cursorX + roadVisualW / 2} ${boxY + boxH / 2})` }, `${roadStripW}ft ROAD`));
                    cursorX += roadVisualW;
                }

                const rw = (r.w / Math.max(usableW, 1)) * availVisualW;
                svg.appendChild(addSvgEl('rect', { x: cursorX + 1, y: boxY + 1, width: Math.max(8, rw - 2), height: boxH - 2, fill: idx % 2 === 0 ? '#ecfdf5' : '#f0fdfa', stroke: '#10b981', 'stroke-width': 1.5 }));
                svg.appendChild(addSvgEl('text', { x: cursorX + rw / 2, y: boxY + 54, 'text-anchor': 'middle', 'font-size': 12, 'font-weight': 800, fill: '#064e3b' }, r.num));
                svg.appendChild(addSvgEl('text', { x: cursorX + rw / 2, y: boxY + 76, 'text-anchor': 'middle', 'font-size': 10, 'font-weight': 700, fill: '#047857' }, `${r.w}×${r.l} ft`));
                svg.appendChild(addSvgEl('text', { x: cursorX + rw / 2, y: boxY + 96, 'text-anchor': 'middle', 'font-size': 10, 'font-weight': 600, fill: '#334155' }, `${r.area} ${currentPlot.unit}`));
                svg.appendChild(addSvgEl('text', { x: cursorX + rw / 2, y: boxY + 116, 'text-anchor': 'middle', 'font-size': 9, 'font-weight': 700, fill: '#0f766e' }, `₹${(r.price / 100000).toFixed(2)}L`));
                cursorX += rw;
            });
        } else if (axis === 'HORIZONTAL') {
            const roadVisualH = roadStripW > 0 ? Math.max(24, (roadStripW / totalL) * boxH) : 0;
            const availVisualH = boxH - roadVisualH;
            let cursorY = boxY;

            rects.forEach((r, idx) => {
                if (roadStripW > 0 && idx === Math.floor(rects.length / 2)) {
                    svg.appendChild(addSvgEl('rect', { x: boxX, y: cursorY, width: boxW, height: roadVisualH, fill: '#475569' }));
                    svg.appendChild(addSvgEl('text', { x: boxX + boxW / 2, y: cursorY + roadVisualH / 2 + 3, 'text-anchor': 'middle', 'font-size': 9, 'font-weight': 700, fill: '#f8fafc' }, `${roadStripW} FT INTERNAL ROAD`));
                    cursorY += roadVisualH;
                }

                const rh = (r.l / Math.max(usableL, 1)) * availVisualH;
                svg.appendChild(addSvgEl('rect', { x: boxX + 1, y: cursorY + 1, width: boxW - 2, height: Math.max(12, rh - 2), fill: idx % 2 === 0 ? '#ecfdf5' : '#f0fdfa', stroke: '#10b981', 'stroke-width': 1.5 }));
                svg.appendChild(addSvgEl('text', { x: boxX + 18, y: cursorY + rh / 2 + 4, 'font-size': 11, 'font-weight': 800, fill: '#064e3b' }, `${r.num} • ${r.w}×${r.l} ft (${r.area} ${currentPlot.unit}) • ₹${r.price.toLocaleString()}`));
                cursorY += rh;
            });
        } else {
            const roadVisualH = roadStripW > 0 ? 22 : 0;
            const halfW = boxW / 2;
            const halfH = (boxH - roadVisualH) / 2;

            rects.forEach((r, idx) => {
                const row = Math.floor(idx / 2);
                const col = idx % 2;
                const rx = boxX + col * halfW;
                const ry = boxY + row * halfH + (row === 1 ? roadVisualH : 0);
                svg.appendChild(addSvgEl('rect', { x: rx + 1, y: ry + 1, width: halfW - 2, height: halfH - 2, fill: idx % 2 === 0 ? '#ecfdf5' : '#f0fdfa', stroke: '#10b981', 'stroke-width': 1.5 }));
                svg.appendChild(addSvgEl('text', { x: rx + halfW / 2, y: ry + halfH / 2 - 4, 'text-anchor': 'middle', 'font-size': 11, 'font-weight': 800, fill: '#064e3b' }, `${r.num} (${r.w}×${r.l} ft)`));
                svg.appendChild(addSvgEl('text', { x: rx + halfW / 2, y: ry + halfH / 2 + 12, 'text-anchor': 'middle', 'font-size': 10, 'font-weight': 600, fill: '#047857' }, `${r.area} ${currentPlot.unit} • ₹${r.price.toLocaleString()}`));
            });

            if (roadVisualH > 0) {
                svg.appendChild(addSvgEl('rect', { x: boxX, y: boxY + halfH, width: boxW, height: roadVisualH, fill: '#475569' }));
                svg.appendChild(addSvgEl('text', { x: boxX + boxW / 2, y: boxY + halfH + 14, 'text-anchor': 'middle', 'font-size': 9, 'font-weight': 700, fill: '#f8fafc' }, `${roadStripW} FT INTERNAL SECTOR ROAD`));
            }
        }

        // Render editable piece rows
        if (piecesList) {
            piecesList.innerHTML = '';
            rects.forEach((r) => {
                const row = document.createElement('div');
                row.className = 'grid gap-2 sm:grid-cols-7 items-end rounded-xl border border-slate-200 bg-white p-2.5';
                row.innerHTML = `
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Plot No. *</label><input type="text" name="pieces[${r.idx}][plot_number]" value="${r.num}" required class="form-control"></div>
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Width (ft)</label><input type="number" step="0.1" name="pieces[${r.idx}][width_ft]" value="${r.w}" class="form-control"></div>
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Length (ft)</label><input type="number" step="0.1" name="pieces[${r.idx}][length_ft]" value="${r.l}" class="form-control"></div>
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Area *</label><input type="number" step="0.01" name="pieces[${r.idx}][area]" value="${r.area}" required class="form-control"></div>
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Facing</label><input type="text" name="pieces[${r.idx}][facing]" value="${facing}" class="form-control"></div>
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Front Road (ft)</label><input type="number" step="1" name="pieces[${r.idx}][front_road_width_ft]" value="${frontRoadW}" class="form-control"></div>
                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Price (₹) *</label><input type="number" step="1" name="pieces[${r.idx}][base_price]" value="${r.price}" required class="form-control"></div>
                `;
                piecesList.appendChild(row);
            });
        }

        // Expose totalUsableArea check via dataset
        svg.dataset.totalUsable = String(totalUsableArea);
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-open-cad-cutter]');
        if (!trigger) {
            return;
        }
        const area = Number.parseFloat(trigger.dataset.area || '1000');
        const price = Number.parseFloat(trigger.dataset.basePrice || '1500000');
        let w = Number.parseFloat(trigger.dataset.widthFt || '0');
        let l = Number.parseFloat(trigger.dataset.lengthFt || '0');
        if (w <= 0 || l <= 0) {
            // Reasonable architectural frontage/depth factorization fallback
            l = area >= 1200 ? 40 : (area >= 600 ? 25 : 20);
            w = Math.round((area / l) * 100) / 100;
        }

        currentPlot = {
            number: trigger.dataset.plotNumber || 'P',
            area,
            unit: trigger.dataset.unit || 'sq.ft',
            price,
        };

        form.action = trigger.dataset.splitAction || '#';
        if (headingEl) {
            headingEl.textContent = `Visual Cut: Plot ${currentPlot.number} (${area.toLocaleString()} ${currentPlot.unit} • ${w}×${l} ft)`;
        }
        if (widthInput) {
            widthInput.value = String(w);
        }
        if (lengthInput) {
            lengthInput.value = String(l);
        }
        if (facingInput) {
            facingInput.value = trigger.dataset.facing || 'East';
        }
        if (frontRoadInput) {
            frontRoadInput.value = trigger.dataset.frontRoad || '30';
        }
        if (rateInput) {
            rateInput.value = String(Math.round(price / Math.max(area, 1)));
        }

        workbench.classList.remove('hidden');
        computeAndRender();
        workbench.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    workbench.querySelector('[data-close-cad-cutter]')?.addEventListener('click', () => {
        workbench.classList.add('hidden');
    });

    [axisInput, partsInput, widthInput, lengthInput, internalRoadInput, ratioInput, facingInput, frontRoadInput, rateInput].forEach((ctrl) => {
        ctrl?.addEventListener('input', computeAndRender);
        ctrl?.addEventListener('change', computeAndRender);
    });
}

document.addEventListener('click', async (event) => {
    if (event.target.closest('[data-print-statement]')) {
        window.print();
        return;
    }

    const copyBtn = event.target.closest('[data-copy-text]');
    if (copyBtn) {
        const text = copyBtn.getAttribute('data-copy-text') || '';
        const originalLabel = copyBtn.textContent;
        try {
            await navigator.clipboard.writeText(text);
            copyBtn.textContent = 'Copied ✓';
            setTimeout(() => {
                copyBtn.textContent = originalLabel;
            }, 2000);
        } catch {
            window.prompt('Copy link:', text);
        }
        return;
    }

    const shareBtn = event.target.closest('[data-share-url]');
    if (shareBtn) {
        const url = shareBtn.getAttribute('data-share-url') || window.location.href;
        const title = shareBtn.getAttribute('data-share-title') || document.title;
        if (navigator.share) {
            try {
                await navigator.share({ title, url });
            } catch {
                // User cancelled share sheet
            }
        } else if (navigator.clipboard) {
            await navigator.clipboard.writeText(url);
            const orig = shareBtn.textContent;
            shareBtn.textContent = 'Link Copied ✓';
            setTimeout(() => {
                shareBtn.textContent = orig;
            }, 2000);
        }
    }
});

/**
 * Interactive HiDPI HTML5 Canvas Genealogy Tree renderer with pan, zoom, expand/collapse,
 * search highlight, and member inspector.
 */
function initGenealogyCanvases() {
    const containers = document.querySelectorAll('[data-genealogy-canvas]');
    if (!containers.length) {
        return;
    }

    const CARD_W = 204;
    const CARD_H = 88;
    const H_GAP = 26;
    const V_GAP = 62;
    const ROOT_GAP = 48;

    const roundRectPath = (ctx, x, y, w, h, r) => {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.lineTo(x + w - r, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + r);
        ctx.lineTo(x + w, y + h - r);
        ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
        ctx.lineTo(x + r, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - r);
        ctx.lineTo(x, y + r);
        ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.closePath();
    };

    const truncateText = (ctx, text, maxWidth) => {
        const str = String(text ?? '');
        if (ctx.measureText(str).width <= maxWidth) {
            return str;
        }
        let clipped = str;
        while (clipped.length > 1 && ctx.measureText(`${clipped}…`).width > maxWidth) {
            clipped = clipped.slice(0, -1);
        }
        return `${clipped}…`;
    };

    containers.forEach((rootEl) => {
        const jsonEl = rootEl.querySelector('[data-tree-json]');
        const canvas = rootEl.querySelector('[data-tree-stage]');
        if (!jsonEl || !canvas) {
            return;
        }

        let roots = [];
        try {
            const parsed = JSON.parse(jsonEl.textContent || '[]');
            roots = Array.isArray(parsed) ? parsed : (parsed ? [parsed] : []);
        } catch {
            roots = [];
        }

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return;
        }

        const zoomLabel = rootEl.querySelector('[data-tree-zoom-label]');
        const searchInput = rootEl.querySelector('[data-tree-search]');
        const inspector = rootEl.querySelector('[data-tree-inspector]');
        const insClose = rootEl.querySelector('[data-ins-close]');

        const collapsedIds = new Set();
        let selectedId = null;
        let searchQuery = '';
        let zoom = 1;
        let panX = 40;
        let panY = 36;
        let laidOutNodes = [];
        let edges = [];
        let bounds = { minX: 0, minY: 0, maxX: 300, maxY: 200 };

        // Auto-collapse deeper than depth 3 only on huge trees (> 35 nodes) initially
        const countNodes = (list) => list.reduce((acc, n) => acc + 1 + countNodes(n.children || []), 0);
        if (countNodes(roots) > 35) {
            const collapseDeep = (node, lvl) => {
                if (lvl >= 2 && node.children?.length) {
                    collapsedIds.add(node.id);
                }
                (node.children || []).forEach((c) => collapseDeep(c, lvl + 1));
            };
            roots.forEach((r) => collapseDeep(r, 0));
        }

        const computeSubtreeWidth = (node) => {
            const children = collapsedIds.has(node.id) ? [] : (node.children || []);
            if (children.length === 0) {
                return CARD_W + H_GAP;
            }
            return Math.max(
                CARD_W + H_GAP,
                children.reduce((sum, c) => sum + computeSubtreeWidth(c), 0),
            );
        };

        const rebuildLayout = () => {
            laidOutNodes = [];
            edges = [];

            if (roots.length === 0) {
                bounds = { minX: 0, minY: 0, maxX: 400, maxY: 200 };
                return;
            }

            let cursorX = 0;

            const placeNode = (node, centerX, y, depth) => {
                const x = centerX - CARD_W / 2;
                const item = { node, x, y, cx: centerX, cy: y + CARD_H / 2, depth };
                laidOutNodes.push(item);

                const children = collapsedIds.has(node.id) ? [] : (node.children || []);
                if (children.length === 0) {
                    return;
                }

                const totalChildrenW = children.reduce((sum, c) => sum + computeSubtreeWidth(c), 0);
                let childStartX = centerX - totalChildrenW / 2;

                children.forEach((child) => {
                    const cw = computeSubtreeWidth(child);
                    const childCx = childStartX + cw / 2;
                    const childY = y + CARD_H + V_GAP;

                    edges.push({
                        fromId: node.id,
                        toId: child.id,
                        x1: centerX,
                        y1: y + CARD_H,
                        x2: childCx,
                        y2: childY,
                    });

                    placeNode(child, childCx, childY, depth + 1);
                    childStartX += cw;
                });
            };

            roots.forEach((rootNode) => {
                const rw = computeSubtreeWidth(rootNode);
                placeNode(rootNode, cursorX + rw / 2, 0, 0);
                cursorX += rw + ROOT_GAP;
            });

            let minX = Infinity;
            let minY = Infinity;
            let maxX = -Infinity;
            let maxY = -Infinity;

            laidOutNodes.forEach(({ x, y }) => {
                minX = Math.min(minX, x);
                minY = Math.min(minY, y);
                maxX = Math.max(maxX, x + CARD_W);
                maxY = Math.max(maxY, y + CARD_H + 18);
            });

            bounds = { minX, minY, maxX, maxY };
        };

        const updateZoomLabel = () => {
            if (zoomLabel) {
                zoomLabel.textContent = `${Math.round(zoom * 100)}%`;
            }
        };

        const fitToView = () => {
            const rect = canvas.getBoundingClientRect();
            const vw = Math.max(rect.width, 300);
            const vh = Math.max(rect.height, 260);
            const treeW = Math.max(bounds.maxX - bounds.minX, CARD_W);
            const treeH = Math.max(bounds.maxY - bounds.minY, CARD_H);
            const pad = 36;

            const scaleX = (vw - pad * 2) / treeW;
            const scaleY = (vh - pad * 2) / treeH;
            zoom = Math.max(0.32, Math.min(1.05, Math.min(scaleX, scaleY)));

            const drawnW = treeW * zoom;
            const drawnH = treeH * zoom;
            panX = (vw - drawnW) / 2 - bounds.minX * zoom;
            panY = Math.max(24, (vh - drawnH) / 2 - bounds.minY * zoom);

            updateZoomLabel();
            draw();
        };

        const openInspector = (node) => {
            if (!inspector) {
                return;
            }
            inspector.querySelector('[data-ins-code]').textContent = `${node.associate_code} • ${node.depth === 0 ? 'Root' : `Level ${node.depth}`}`;
            inspector.querySelector('[data-ins-name]').textContent = node.name || 'Associate';
            inspector.querySelector('[data-ins-direct]').textContent = String(node.direct_count ?? 0);
            inspector.querySelector('[data-ins-total]').textContent = String(node.total_team_count ?? 0);
            inspector.querySelector('[data-ins-kyc]').textContent = node.kyc_status || '—';
            inspector.querySelector('[data-ins-joined]').textContent = node.joined_at || '—';

            const volWrap = inspector.querySelector('[data-ins-volume-wrap]');
            if (volWrap) {
                if (node.self_business !== undefined || node.group_business !== undefined) {
                    const selfV = Number(node.self_business || 0).toLocaleString('en-IN');
                    const grpV = Number(node.group_business || 0).toLocaleString('en-IN');
                    volWrap.textContent = `Self: ₹${selfV} • Group: ₹${grpV}`;
                    volWrap.classList.remove('hidden');
                } else {
                    volWrap.classList.add('hidden');
                }
            }

            const profileLink = inspector.querySelector('[data-ins-profile]');
            if (profileLink) {
                if (node.profile_url) {
                    profileLink.href = node.profile_url;
                    profileLink.classList.remove('hidden');
                } else {
                    profileLink.classList.add('hidden');
                }
            }

            inspector.classList.remove('hidden');
        };

        const matchesSearch = (node) => {
            if (!searchQuery) {
                return false;
            }
            return String(node.associate_code || '').toLowerCase().includes(searchQuery)
                || String(node.name || '').toLowerCase().includes(searchQuery);
        };

        const draw = () => {
            const rect = canvas.getBoundingClientRect();
            const dpr = Math.max(1, window.devicePixelRatio || 1);
            const cssW = Math.max(1, Math.floor(rect.width));
            const cssH = Math.max(1, Math.floor(rect.height));

            if (canvas.width !== Math.floor(cssW * dpr) || canvas.height !== Math.floor(cssH * dpr)) {
                canvas.width = Math.floor(cssW * dpr);
                canvas.height = Math.floor(cssH * dpr);
            }

            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, cssW, cssH);

            // Subtle architectural dot grid
            const gridStep = Math.max(16, 28 * zoom);
            const offsetX = ((panX % gridStep) + gridStep) % gridStep;
            const offsetY = ((panY % gridStep) + gridStep) % gridStep;
            ctx.fillStyle = '#dbe4ee';
            for (let gx = offsetX; gx < cssW; gx += gridStep) {
                for (let gy = offsetY; gy < cssH; gy += gridStep) {
                    ctx.fillRect(gx, gy, 1.2, 1.2);
                }
            }

            if (laidOutNodes.length === 0) {
                ctx.fillStyle = '#64748b';
                ctx.font = '600 13px Montserrat, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('No associates match the selected criteria.', cssW / 2, cssH / 2);
                return;
            }

            ctx.save();
            ctx.translate(panX, panY);
            ctx.scale(zoom, zoom);

            // 1. Draw Bezier Tree Connectors
            edges.forEach((edge) => {
                const isSelectedBranch = selectedId !== null && (edge.fromId === selectedId || edge.toId === selectedId);
                const midY = edge.y1 + (edge.y2 - edge.y1) * 0.52;

                ctx.beginPath();
                ctx.moveTo(edge.x1, edge.y1);
                ctx.bezierCurveTo(edge.x1, midY, edge.x2, midY, edge.x2, edge.y2);
                ctx.strokeStyle = isSelectedBranch ? '#059669' : '#94a3b8';
                ctx.lineWidth = isSelectedBranch ? 2.4 : 1.6;
                ctx.stroke();

                // Small arrow/dot at child entry
                ctx.beginPath();
                ctx.arc(edge.x2, edge.y2 - 1, 3, 0, Math.PI * 2);
                ctx.fillStyle = isSelectedBranch ? '#059669' : '#64748b';
                ctx.fill();
            });

            // 2. Draw Member Cards
            laidOutNodes.forEach(({ node, x, y, depth }) => {
                const isSelected = selectedId === node.id;
                const isMatch = matchesSearch(node);
                const hasChildren = (node.children || []).length > 0;
                const isCollapsed = collapsedIds.has(node.id);
                const isRed = Boolean(node.is_inactive_red);
                const kycOk = String(node.kyc_status || '').toLowerCase() === 'verified';

                // Card Drop Shadow
                ctx.save();
                ctx.shadowColor = isRed ? 'rgba(220, 38, 38, 0.25)' : (isMatch ? 'rgba(245, 158, 11, 0.35)' : 'rgba(15, 23, 42, 0.08)');
                ctx.shadowBlur = isSelected || isMatch || isRed ? 16 : 10;
                ctx.shadowOffsetY = 4;
                roundRectPath(ctx, x, y, CARD_W, CARD_H, 12);
                ctx.fillStyle = isRed ? '#fef2f2' : '#ffffff';
                ctx.fill();
                ctx.restore();

                // Outer Border
                roundRectPath(ctx, x, y, CARD_W, CARD_H, 12);
                ctx.lineWidth = isMatch || isRed ? 2.4 : (isSelected ? 2.4 : 1.2);
                ctx.strokeStyle = isRed ? '#dc2626' : (isMatch ? '#d97706' : (isSelected ? '#059669' : '#cbd5e1'));
                ctx.stroke();

                // Header Band
                const headerColor = isRed ? '#b91c1c' : (depth === 0 ? '#064e3b' : (depth === 1 ? '#0f766e' : '#0369a1'));
                ctx.save();
                roundRectPath(ctx, x, y, CARD_W, 28, 12);
                ctx.clip();
                ctx.fillStyle = headerColor;
                ctx.fillRect(x, y, CARD_W, 28);
                ctx.restore();
                ctx.fillStyle = headerColor;
                ctx.fillRect(x, y + 18, CARD_W, 10);

                // Code in Header
                ctx.fillStyle = '#ffffff';
                ctx.font = '700 11px ui-monospace, SFMono-Regular, monospace';
                ctx.textAlign = 'left';
                ctx.fillText(String(node.associate_code || ''), x + 11, y + 18);

                // Depth Pill in Header Right
                ctx.fillStyle = 'rgba(255,255,255,0.88)';
                ctx.font = '600 10px Poppins, sans-serif';
                ctx.textAlign = 'right';
                ctx.fillText(depth === 0 ? 'ROOT' : `L${depth}`, x + CARD_W - 11, y + 18);

                // Member Name
                ctx.fillStyle = '#0f172a';
                ctx.font = '700 12.5px Montserrat, sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText(truncateText(ctx, node.name || 'Associate', CARD_W - 22), x + 11, y + 48);

                // Bottom Meta: Team counts + KYC Status Dot
                ctx.fillStyle = '#475569';
                ctx.font = '500 10.5px Poppins, sans-serif';
                ctx.fillText(`${node.direct_count ?? 0} Direct • ${node.total_team_count ?? 0} Team`, x + 11, y + 68);

                // KYC Status Dot + Short Text
                ctx.beginPath();
                ctx.arc(x + CARD_W - 56, y + 65, 3.5, 0, Math.PI * 2);
                ctx.fillStyle = kycOk ? '#10b981' : '#f59e0b';
                ctx.fill();

                ctx.fillStyle = kycOk ? '#065f46' : '#92400e';
                ctx.font = '600 10px Poppins, sans-serif';
                ctx.textAlign = 'right';
                ctx.fillText(kycOk ? 'Verified' : 'Pending', x + CARD_W - 11, y + 68);

                // Collapse/Expand Badge on bottom center
                if (hasChildren) {
                    const bx = x + CARD_W / 2;
                    const by = y + CARD_H;
                    const badgeW = isCollapsed ? 38 : 22;
                    const badgeH = 18;
                    roundRectPath(ctx, bx - badgeW / 2, by - badgeH / 2, badgeW, badgeH, 9);
                    ctx.fillStyle = isCollapsed ? '#064e3b' : '#ffffff';
                    ctx.fill();
                    ctx.lineWidth = 1.4;
                    ctx.strokeStyle = isCollapsed ? '#064e3b' : '#64748b';
                    ctx.stroke();

                    ctx.fillStyle = isCollapsed ? '#ffffff' : '#0f172a';
                    ctx.font = '700 10.5px ui-monospace, monospace';
                    ctx.textAlign = 'center';
                    ctx.fillText(isCollapsed ? `+${node.total_team_count || node.children.length}` : '−', bx, by + 3.5);
                }
            });

            ctx.restore();
        };

        const toWorld = (clientX, clientY) => {
            const rect = canvas.getBoundingClientRect();
            return {
                wx: (clientX - rect.left - panX) / zoom,
                wy: (clientY - rect.top - panY) / zoom,
            };
        };

        // Drag / Click Interaction
        let dragging = false;
        let moved = false;
        let lastX = 0;
        let lastY = 0;

        canvas.addEventListener('pointerdown', (e) => {
            dragging = true;
            moved = false;
            lastX = e.clientX;
            lastY = e.clientY;
            canvas.setPointerCapture(e.pointerId);
        });

        canvas.addEventListener('pointermove', (e) => {
            if (!dragging) {
                return;
            }
            const dx = e.clientX - lastX;
            const dy = e.clientY - lastY;
            if (Math.abs(dx) > 3 || Math.abs(dy) > 3) {
                moved = true;
            }
            panX += dx;
            panY += dy;
            lastX = e.clientX;
            lastY = e.clientY;
            draw();
        });

        canvas.addEventListener('pointerup', (e) => {
            if (!dragging) {
                return;
            }
            dragging = false;
            try {
                canvas.releasePointerCapture(e.pointerId);
            } catch {
                // ignore
            }

            if (moved) {
                return;
            }

            const { wx, wy } = toWorld(e.clientX, e.clientY);

            // Check collapse/expand toggle pill first
            for (const item of laidOutNodes) {
                const { node, x, y } = item;
                if ((node.children || []).length > 0) {
                    const bx = x + CARD_W / 2;
                    const by = y + CARD_H;
                    if (Math.abs(wx - bx) <= 22 && Math.abs(wy - by) <= 13) {
                        if (collapsedIds.has(node.id)) {
                            collapsedIds.delete(node.id);
                        } else {
                            collapsedIds.add(node.id);
                        }
                        rebuildLayout();
                        draw();
                        return;
                    }
                }
            }

            // Check node card click
            for (const item of laidOutNodes) {
                const { node, x, y } = item;
                if (wx >= x && wx <= x + CARD_W && wy >= y && wy <= y + CARD_H) {
                    selectedId = node.id;
                    openInspector(node);
                    draw();
                    return;
                }
            }

            selectedId = null;
            inspector?.classList.add('hidden');
            draw();
        });

        canvas.addEventListener('wheel', (e) => {
            e.preventDefault();
            const rect = canvas.getBoundingClientRect();
            const mouseX = e.clientX - rect.left;
            const mouseY = e.clientY - rect.top;
            const factor = e.deltaY < 0 ? 1.12 : 0.89;
            const nextZoom = Math.max(0.28, Math.min(2.2, zoom * factor));
            const ratio = nextZoom / zoom;

            panX = mouseX - (mouseX - panX) * ratio;
            panY = mouseY - (mouseY - panY) * ratio;
            zoom = nextZoom;
            updateZoomLabel();
            draw();
        }, { passive: false });

        // Toolbar Actions
        rootEl.querySelector('[data-tree-zoom-in]')?.addEventListener('click', () => {
            const rect = canvas.getBoundingClientRect();
            const cx = rect.width / 2;
            const cy = rect.height / 2;
            const nextZoom = Math.min(2.2, zoom * 1.18);
            const ratio = nextZoom / zoom;
            panX = cx - (cx - panX) * ratio;
            panY = cy - (cy - panY) * ratio;
            zoom = nextZoom;
            updateZoomLabel();
            draw();
        });

        rootEl.querySelector('[data-tree-zoom-out]')?.addEventListener('click', () => {
            const rect = canvas.getBoundingClientRect();
            const cx = rect.width / 2;
            const cy = rect.height / 2;
            const nextZoom = Math.max(0.28, zoom * 0.84);
            const ratio = nextZoom / zoom;
            panX = cx - (cx - panX) * ratio;
            panY = cy - (cy - panY) * ratio;
            zoom = nextZoom;
            updateZoomLabel();
            draw();
        });

        rootEl.querySelector('[data-tree-fit]')?.addEventListener('click', fitToView);

        rootEl.querySelector('[data-tree-expand-all]')?.addEventListener('click', () => {
            collapsedIds.clear();
            rebuildLayout();
            fitToView();
        });

        rootEl.querySelector('[data-tree-collapse-all]')?.addEventListener('click', () => {
            collapsedIds.clear();
            const collapseLevelOne = (node, depth) => {
                if (depth >= 1 && (node.children || []).length > 0) {
                    collapsedIds.add(node.id);
                }
                (node.children || []).forEach((c) => collapseLevelOne(c, depth + 1));
            };
            roots.forEach((r) => collapseLevelOne(r, 0));
            rebuildLayout();
            fitToView();
        });

        searchInput?.addEventListener('input', () => {
            searchQuery = searchInput.value.trim().toLowerCase();
            if (searchQuery) {
                // Expand ancestors of any matching node so the user sees it immediately
                const expandPathToMatches = (node, ancestors) => {
                    const hit = matchesSearch(node);
                    let descendantHit = false;
                    (node.children || []).forEach((c) => {
                        if (expandPathToMatches(c, [...ancestors, node.id])) {
                            descendantHit = true;
                        }
                    });
                    if (hit || descendantHit) {
                        ancestors.forEach((aid) => collapsedIds.delete(aid));
                    }
                    return hit || descendantHit;
                };
                roots.forEach((r) => expandPathToMatches(r, []));
                rebuildLayout();

                const firstMatch = laidOutNodes.find((item) => matchesSearch(item.node));
                if (firstMatch) {
                    const rect = canvas.getBoundingClientRect();
                    zoom = Math.max(zoom, 0.9);
                    panX = rect.width / 2 - firstMatch.cx * zoom;
                    panY = rect.height / 2 - firstMatch.cy * zoom;
                    selectedId = firstMatch.node.id;
                    openInspector(firstMatch.node);
                    updateZoomLabel();
                }
            }
            draw();
        });

        insClose?.addEventListener('click', () => {
            selectedId = null;
            inspector?.classList.add('hidden');
            draw();
        });

        window.addEventListener('resize', draw);

        rebuildLayout();
        requestAnimationFrame(fitToView);
    });
}

/**
 * Global table enhancement: clickable column sorting (text, currency, dates)
 * and automatic client-side pagination on tables without server-side pagination links.
 */
function initSmartTables() {
    const tables = document.querySelectorAll('main table:not([data-no-smart])');

    tables.forEach((table) => {
        const thead = table.querySelector('thead');
        const tbody = table.querySelector('tbody');
        if (!thead || !tbody) {
            return;
        }

        const headerRow = thead.querySelector('tr');
        if (!headerRow) {
            return;
        }

        const dataRows = Array.from(tbody.querySelectorAll('tr')).filter(
            (row) => !row.querySelector('td[colspan], th[colspan]'),
        );
        if (dataRows.length === 0) {
            return;
        }

        const skipLabels = ['actions', 'action', 'details', 'slip', 'document', 'documents', 'edit', 'delete'];
        const headers = Array.from(headerRow.querySelectorAll('th'));
        let sortState = { col: -1, dir: 'asc' };

        const parseCellValue = (raw) => {
            const text = (raw || '').replace(/\s+/g, ' ').trim();
            if (!text || text === '—' || text === '-') {
                return { type: 'text', val: '' };
            }

            // DD-MM-YYYY or YYYY-MM-DD
            const dmy = text.match(/^(\d{2})-(\d{2})-(\d{4})(?:\s+(\d{2}):(\d{2}))?/);
            if (dmy) {
                const ts = new Date(`${dmy[3]}-${dmy[2]}-${dmy[1]}T${dmy[4] || '00'}:${dmy[5] || '00'}:00`).getTime();
                if (!Number.isNaN(ts)) {
                    return { type: 'num', val: ts };
                }
            }
            const ymd = text.match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (ymd) {
                const ts = new Date(text).getTime();
                if (!Number.isNaN(ts)) {
                    return { type: 'num', val: ts };
                }
            }

            // Currency / Numeric (e.g. ₹1,800,000.00 or 12.5% or #3)
            const cleaned = text.replace(/[₹,%#\s]/g, '').replace(/,/g, '');
            if (/^-?\d+(\.\d+)?$/.test(cleaned)) {
                return { type: 'num', val: parseFloat(cleaned) };
            }

            return { type: 'text', val: text.toLowerCase() };
        };

        // Check if server-side pagination already exists nearby
        const container = table.closest('.table-wrapper, .overflow-x-auto') || table.parentElement;
        const parentScope = container?.parentElement || table.parentElement;
        const hasServerPagination = Boolean(
            parentScope?.querySelector('nav[role="navigation"], nav[aria-label*="Pagination"], .pagination'),
        );

        let pageSize = 10;
        let currentPage = 1;
        let pagerBar = null;

        const renderPage = () => {
            const currentRows = Array.from(tbody.querySelectorAll('tr')).filter(
                (row) => !row.querySelector('td[colspan], th[colspan]'),
            );

            if (!pagerBar) {
                currentRows.forEach((r) => {
                    r.style.display = '';
                });
                return;
            }

            const total = currentRows.length;
            const totalPages = Math.max(1, Math.ceil(total / pageSize));
            if (currentPage > totalPages) {
                currentPage = totalPages;
            }
            const startIdx = (currentPage - 1) * pageSize;
            const endIdx = startIdx + pageSize;

            currentRows.forEach((row, idx) => {
                row.style.display = idx >= startIdx && idx < endIdx ? '' : 'none';
            });

            const infoEl = pagerBar.querySelector('[data-pager-info]');
            const btnsEl = pagerBar.querySelector('[data-pager-buttons]');
            if (infoEl) {
                const from = total === 0 ? 0 : startIdx + 1;
                const to = Math.min(endIdx, total);
                infoEl.textContent = `Showing ${from}–${to} of ${total}`;
            }

            if (btnsEl) {
                btnsEl.innerHTML = '';
                const mkBtn = (label, page, disabled, active) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = label;
                    b.disabled = disabled;
                    b.className = active
                        ? 'px-2.5 py-1 rounded-md text-xs font-bold bg-[#034F2F] text-white'
                        : 'px-2.5 py-1 rounded-md text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-100 disabled:opacity-40 cursor-pointer';
                    b.addEventListener('click', () => {
                        currentPage = page;
                        renderPage();
                    });
                    return b;
                };

                btnsEl.appendChild(mkBtn('Prev', Math.max(1, currentPage - 1), currentPage <= 1, false));
                const maxButtons = 5;
                let pStart = Math.max(1, currentPage - 2);
                const pEnd = Math.min(totalPages, pStart + maxButtons - 1);
                pStart = Math.max(1, pEnd - maxButtons + 1);
                for (let p = pStart; p <= pEnd; p++) {
                    btnsEl.appendChild(mkBtn(String(p), p, false, p === currentPage));
                }
                btnsEl.appendChild(mkBtn('Next', Math.min(totalPages, currentPage + 1), currentPage >= totalPages, false));
            }
        };

        if (!hasServerPagination && dataRows.length > 10 && container && container.parentElement) {
            pagerBar = document.createElement('div');
            pagerBar.className = 'mt-3 flex flex-wrap items-center justify-between gap-3 px-1 text-xs text-slate-600 print:hidden';
            pagerBar.innerHTML = `
                <div class="flex items-center gap-2">
                    <span data-pager-info class="font-medium"></span>
                    <select data-pager-size class="rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-700">
                        <option value="10" selected>10 / page</option>
                        <option value="25">25 / page</option>
                        <option value="50">50 / page</option>
                        <option value="9999">All</option>
                    </select>
                </div>
                <div data-pager-buttons class="flex flex-wrap items-center gap-1"></div>
            `;
            container.insertAdjacentElement('afterend', pagerBar);
            pagerBar.querySelector('[data-pager-size]')?.addEventListener('change', (e) => {
                pageSize = parseInt(e.target.value, 10) || 10;
                currentPage = 1;
                renderPage();
            });
            renderPage();
        }

        headers.forEach((th, colIdx) => {
            const label = th.textContent.trim().toLowerCase();
            if (!label || skipLabels.some((s) => label.includes(s))) {
                return;
            }

            th.style.cursor = 'pointer';
            th.title = 'Click to sort';
            const indicator = document.createElement('span');
            indicator.className = 'ml-1 inline-block text-[10px] text-slate-400 select-none';
            indicator.textContent = '⇅';
            th.appendChild(indicator);

            th.addEventListener('click', () => {
                const dir = sortState.col === colIdx && sortState.dir === 'asc' ? 'desc' : 'asc';
                sortState = { col: colIdx, dir };

                headers.forEach((h) => {
                    const ind = h.querySelector('span.select-none');
                    if (ind) {
                        ind.textContent = '⇅';
                        ind.className = 'ml-1 inline-block text-[10px] text-slate-400 select-none';
                    }
                });
                indicator.textContent = dir === 'asc' ? '▲' : '▼';
                indicator.className = 'ml-1 inline-block text-[10px] text-[#034F2F] font-bold select-none';

                const rowsToSort = Array.from(tbody.querySelectorAll('tr')).filter(
                    (row) => !row.querySelector('td[colspan], th[colspan]'),
                );

                rowsToSort.sort((a, b) => {
                    const cellA = a.children[colIdx]?.textContent ?? '';
                    const cellB = b.children[colIdx]?.textContent ?? '';
                    const parsedA = parseCellValue(cellA);
                    const parsedB = parseCellValue(cellB);

                    let cmp = 0;
                    if (parsedA.type === 'num' && parsedB.type === 'num') {
                        cmp = parsedA.val - parsedB.val;
                    } else {
                        cmp = String(parsedA.val).localeCompare(String(parsedB.val), undefined, { numeric: true });
                    }
                    return dir === 'asc' ? cmp : -cmp;
                });

                rowsToSort.forEach((row) => tbody.appendChild(row));
                currentPage = 1;
                renderPage();
            });
        });
    });
}

/**
 * Enhances entity & large <select> dropdowns with live search filtering while keeping native form/validation/change events intact.
 */
function initSearchableSelects() {
    const entityPattern = /associate|sponsor|customer|lead|project|block|plot|closing|expense_head|rank|user_id|category|source|parent_plot|seller|buyer/i;

    const closeAllDropdowns = (exceptWrapper = null) => {
        document.querySelectorAll('.ss-wrapper.is-open').forEach((wrap) => {
            if (wrap !== exceptWrapper) {
                wrap.classList.remove('is-open');
            }
        });
        document.querySelectorAll('.ss-dropdown').forEach((dd) => {
            if (!exceptWrapper || dd !== exceptWrapper._ssDropdown) {
                dd.classList.add('hidden');
            }
        });
    };

    document.addEventListener('click', (e) => {
        const target = e.target;
        if (!(target instanceof Element) || (!target.closest('.ss-wrapper') && !target.closest('.ss-dropdown'))) {
            closeAllDropdowns();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllDropdowns();
        }
    });

    document.querySelectorAll('select').forEach((select) => {
        if (
            select.dataset.ssInit === '1' ||
            select.dataset.searchable === 'false' ||
            select.hasAttribute('multiple') ||
            select.hasAttribute('data-pager-size')
        ) {
            return;
        }

        const nameAttr = select.getAttribute('name') || select.id || '';
        const shouldEnhance =
            select.dataset.searchable === 'true' ||
            select.options.length >= 6 ||
            entityPattern.test(nameAttr);

        if (!shouldEnhance) {
            return;
        }

        select.dataset.ssInit = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'ss-wrapper relative w-full';
        select.parentNode?.insertBefore(wrapper, select);
        wrapper.appendChild(select);

        select.style.position = 'absolute';
        select.style.inset = '0';
        select.style.opacity = '0';
        select.style.pointerEvents = 'none';
        select.style.width = '100%';
        select.style.height = '100%';
        select.tabIndex = -1;

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'ss-trigger form-control w-full flex items-center justify-between gap-2 text-left bg-white';
        if (select.disabled) {
            trigger.disabled = true;
            trigger.classList.add('opacity-60', 'cursor-not-allowed');
        }

        const labelSpan = document.createElement('span');
        labelSpan.className = 'truncate';

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('width', '14');
        chevron.setAttribute('height', '14');
        chevron.setAttribute('viewBox', '0 0 24 24');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2');
        chevron.setAttribute('class', 'shrink-0 text-slate-400');
        chevron.innerHTML = '<polyline points="6 9 12 15 18 9" />';

        trigger.appendChild(labelSpan);
        trigger.appendChild(chevron);

        const dropdown = document.createElement('div');
        dropdown.className = 'ss-dropdown hidden fixed z-[9999] rounded-xl border border-slate-200 bg-white shadow-xl overflow-hidden';

        const searchWrap = document.createElement('div');
        searchWrap.className = 'p-2 border-b border-slate-100 bg-slate-50';

        const searchInput = document.createElement('input');
        searchInput.type = 'search';
        searchInput.placeholder = 'Search...';
        searchInput.className = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:outline-none focus:border-emerald-700';
        searchWrap.appendChild(searchInput);

        const listEl = document.createElement('ul');
        listEl.className = 'max-h-60 overflow-y-auto py-1 text-xs divide-y divide-slate-50';
        listEl.setAttribute('role', 'listbox');

        dropdown.appendChild(searchWrap);
        dropdown.appendChild(listEl);
        wrapper.appendChild(trigger);
        const portalHost = select.closest('dialog') || document.body;
        portalHost.appendChild(dropdown);
        wrapper._ssDropdown = dropdown;

        const positionDropdown = () => {
            const rect = trigger.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            dropdown.style.left = `${rect.left}px`;
            dropdown.style.width = `${rect.width}px`;
            if (spaceBelow >= 220 || spaceBelow >= rect.top) {
                dropdown.style.top = `${rect.bottom + 4}px`;
                dropdown.style.bottom = 'auto';
            } else {
                dropdown.style.top = 'auto';
                dropdown.style.bottom = `${window.innerHeight - rect.top + 4}px`;
            }
        };

        const syncLabel = () => {
            const selectedOption = select.options[select.selectedIndex];
            labelSpan.textContent = selectedOption ? selectedOption.textContent.trim() : 'Select...';
        };

        const renderOptions = (filterText = '') => {
            const query = filterText.trim().toLowerCase();
            listEl.innerHTML = '';
            let matchCount = 0;

            Array.from(select.options).forEach((opt, idx) => {
                const text = opt.textContent.trim();
                if (query !== '' && !text.toLowerCase().includes(query)) {
                    return;
                }
                matchCount++;

                const li = document.createElement('li');
                const btn = document.createElement('button');
                btn.type = 'button';
                const isSelected = idx === select.selectedIndex;
                btn.className = `w-full px-3 py-2 text-left transition flex items-center justify-between gap-2 ${
                    opt.disabled
                        ? 'text-slate-400 cursor-not-allowed bg-slate-50'
                        : isSelected
                            ? 'bg-emerald-50 text-emerald-900 font-semibold'
                            : 'text-slate-700 hover:bg-slate-100'
                }`;
                btn.textContent = text;
                btn.disabled = opt.disabled;

                btn.addEventListener('click', () => {
                    if (opt.disabled) {
                        return;
                    }
                    select.selectedIndex = idx;
                    syncLabel();
                    closeAllDropdowns();
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                });

                li.appendChild(btn);
                listEl.appendChild(li);
            });

            if (matchCount === 0) {
                const emptyLi = document.createElement('li');
                emptyLi.className = 'px-3 py-3 text-center text-slate-400';
                emptyLi.textContent = 'No matching options';
                listEl.appendChild(emptyLi);
            }
        };

        trigger.addEventListener('click', () => {
            if (select.disabled) {
                return;
            }
            const willOpen = dropdown.classList.contains('hidden');
            closeAllDropdowns(wrapper);
            if (willOpen) {
                searchInput.value = '';
                renderOptions('');
                positionDropdown();
                dropdown.classList.remove('hidden');
                wrapper.classList.add('is-open');
                setTimeout(() => searchInput.focus(), 10);
            } else {
                dropdown.classList.add('hidden');
                wrapper.classList.remove('is-open');
            }
        });

        window.addEventListener('scroll', () => {
            if (wrapper.classList.contains('is-open')) {
                positionDropdown();
            }
        }, { passive: true });
        window.addEventListener('resize', () => {
            if (wrapper.classList.contains('is-open')) {
                positionDropdown();
            }
        }, { passive: true });

        searchInput.addEventListener('input', () => {
            renderOptions(searchInput.value);
        });

        select.addEventListener('change', syncLabel);

        const form = select.closest('form');
        if (form) {
            form.addEventListener('reset', () => {
                setTimeout(syncLabel, 10);
            });
        }

        const observer = new MutationObserver(() => {
            trigger.disabled = select.disabled;
            trigger.classList.toggle('opacity-60', select.disabled);
            trigger.classList.toggle('cursor-not-allowed', select.disabled);
            syncLabel();
            if (wrapper.classList.contains('is-open')) {
                renderOptions(searchInput.value);
            }
        });
        observer.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

        syncLabel();
    });
}

/**
 * Hides action buttons/controls disabled for the current user's role/overrides by SuperAdmin.
 */
function initPermissionGuards() {
    const raw = document.body.dataset.disabledPermissions || '';
    const disabled = new Set(
        raw
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean),
    );
    if (disabled.size === 0) {
        return;
    }

    const rules = [
        {
            key: 'btn.export',
            test: (el) => {
                const text = (el.textContent || '').trim().toLowerCase();
                const href = (el.getAttribute('href') || '').toLowerCase();
                return (
                    href.includes('export=csv') ||
                    href.includes('reports/export') ||
                    href.includes('/export') ||
                    text === 'print' ||
                    text.includes('excel') ||
                    text.includes('export csv') ||
                    text.includes('download csv') ||
                    text.includes('print ')
                );
            },
        },
        {
            key: 'btn.delete',
            test: (el) => {
                const text = (el.textContent || '').trim().toLowerCase();
                const form = el.closest('form');
                const method = (form?.querySelector('input[name="_method"]')?.value || '').toUpperCase();
                const href = (el.getAttribute('href') || '').toLowerCase();
                return (
                    method === 'DELETE' ||
                    text === 'delete' ||
                    text.startsWith('delete ') ||
                    text === 'remove' ||
                    text.startsWith('remove ') ||
                    text === 'cancel booking' ||
                    text === 'reverse booking' ||
                    href.includes('/bookings/reverse') ||
                    (el.tagName === 'BUTTON' && el.type === 'submit' && el.classList.contains('btn-danger'))
                );
            },
        },
        {
            key: 'btn.reverse',
            test: (el) => {
                const text = (el.textContent || '').trim().toLowerCase();
                const action = (el.closest('form')?.getAttribute('action') || '').toLowerCase();
                return text === 'reverse' || text.includes('reverse closing') || action.includes('reverse');
            },
        },
        {
            key: 'btn.payout_authorize',
            test: (el) => {
                const text = (el.textContent || '').trim().toLowerCase();
                const action = (el.closest('form')?.getAttribute('action') || '').toLowerCase();
                return text.includes('authorize batch') || action.includes('closing-generate') || action.includes('/authorize');
            },
        },
        {
            key: 'btn.impersonate',
            test: (el) => {
                const text = (el.textContent || '').trim().toLowerCase();
                const action = (el.closest('form')?.getAttribute('action') || '').toLowerCase();
                return text.includes('impersonate') || action.includes('impersonate');
            },
        },
        {
            key: 'btn.approve',
            test: (el) => {
                const text = (el.textContent || '').trim().toLowerCase();
                const action = (el.closest('form')?.getAttribute('action') || '').toLowerCase();
                return (
                    text === 'approve' ||
                    text.startsWith('approve ') ||
                    text === 'verify' ||
                    text.startsWith('verify ') ||
                    text === 'reject' ||
                    text.startsWith('reject ') ||
                    text.includes('lock profile') ||
                    text.includes('unlock profile') ||
                    action.includes('/kyc') ||
                    action.includes('/approve') ||
                    action.includes('/verify')
                );
            },
        },
        {
            key: 'btn.edit',
            test: (el) => {
                const text = (el.textContent || '').trim().toLowerCase();
                const cmdFor = (el.getAttribute('commandfor') || '').toLowerCase();
                const href = (el.getAttribute('href') || '').toLowerCase();
                const form = el.closest('form');
                const method = (form?.querySelector('input[name="_method"]')?.value || '').toUpperCase();
                const action = (form?.getAttribute('action') || '').toLowerCase();
                const isPutOrPatch = (method === 'PUT' || method === 'PATCH') && !action.includes('/kyc') && !action.includes('/approve') && !action.includes('/verify');
                return (
                    text === 'edit' ||
                    text.startsWith('edit ') ||
                    text === 'update' ||
                    text.startsWith('update ') ||
                    text === 'save' ||
                    text.startsWith('save ') ||
                    text === 'password' ||
                    text.includes('change password') ||
                    cmdFor.startsWith('edit-') ||
                    cmdFor.startsWith('password-') ||
                    href.includes('/edit-rank') ||
                    (el.tagName === 'BUTTON' && el.type === 'submit' && isPutOrPatch)
                );
            },
        },
        {
            key: 'btn.create',
            test: (el) => {
                const form = el.closest('form');
                const formMethod = (form?.getAttribute('method') || 'GET').toUpperCase();
                const action = (form?.getAttribute('action') || '').toLowerCase();
                if (
                    action.includes('logout') ||
                    action.includes('impersonate') ||
                    action.includes('reverse') ||
                    action.includes('closing-generate') ||
                    action.includes('/authorize') ||
                    action.includes('/cancel') ||
                    action.includes('/kyc') ||
                    action.includes('/verify') ||
                    action.includes('/approve')
                ) {
                    return false;
                }
                const text = (el.textContent || '').trim().toLowerCase();
                const href = (el.getAttribute('href') || '').toLowerCase();
                const cmdFor = (el.getAttribute('commandfor') || '').toLowerCase();
                const isAddTrigger =
                    text.startsWith('+ add') ||
                    text.startsWith('add ') ||
                    text.startsWith('+ onboard') ||
                    text.startsWith('onboard ') ||
                    text.startsWith('+ new') ||
                    text.startsWith('+ create') ||
                    text.startsWith('create ') ||
                    text.startsWith('+ schedule') ||
                    text.startsWith('+ mother') ||
                    text.startsWith('+ single') ||
                    text.startsWith('+ upload') ||
                    text === 'new booking' ||
                    href.endsWith('/create') ||
                    href.endsWith('/bookings/new') ||
                    cmdFor.startsWith('create-') ||
                    cmdFor.startsWith('add-') ||
                    cmdFor.startsWith('onboard-');
                const isPostSubmit = el.tagName === 'BUTTON' && el.type === 'submit' && formMethod === 'POST' && !form?.querySelector('input[name="_method"]');
                return isAddTrigger || isPostSubmit;
            },
        },
    ];

    document.querySelectorAll('main a, main button, [role="dialog"] button').forEach((el) => {
        const explicit = el.getAttribute('data-permission');
        if (explicit) {
            if (disabled.has(explicit)) {
                el.style.display = 'none';
            }
            return;
        }

        for (const rule of rules) {
            if (disabled.has(rule.key) && rule.test(el)) {
                el.style.display = 'none';
                break;
            }
        }
    });
}
