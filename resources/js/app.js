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
