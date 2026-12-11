(() => {
    'use strict';

    const MOTION_KEY = 'sk_minimal_motion';
    const MOTION_ENDPOINT = '/preferences/reduced-motion';
    const SUPPORTS_INTERNALS =
        'ElementInternals' in window &&
        'setFormValue' in ElementInternals.prototype;

    const reducedMedia = window.matchMedia('(prefers-reduced-motion: reduce)');
    const finePointerMedia = window.matchMedia('(hover: hover) and (pointer: fine)');

    function isMinimalMotion() {
        return (
            document.documentElement.classList.contains('minimal-motion') ||
            reducedMedia.matches
        );
    }

    // -------------------------------------------------------------------------
    // 1. Mode Minimal Gerak (never pauses SakugaFX clock)
    // -------------------------------------------------------------------------
    function readInitialMinimalMotion() {
        try {
            const stored = window.localStorage.getItem(MOTION_KEY);
            if (stored === '1' || stored === 'true') return true;
            if (stored === '0' || stored === 'false') return false;
        } catch (_) {
            // ignore storage errors
        }
        const ds = document.documentElement.dataset;
        const serverAttr = ds.minimalMotion ?? ds.minimalMotionSession;
        return serverAttr === '1' || serverAttr === 'true' ||
            document.documentElement.classList.contains('minimal-motion');
    }

    function applyMinimalMotionState(enabled, persist = false) {
        const active = Boolean(enabled);
        document.documentElement.classList.toggle('minimal-motion', active);

        document.querySelectorAll('[data-minimal-motion-toggle]').forEach((btn) => {
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            const dot = btn.querySelector('[data-minimal-motion-dot]');
            if (dot) {
                dot.classList.toggle('bg-[#FF5FA8]', active);
                dot.classList.toggle('bg-[#DCDAF0]', !active);
            }
            const labelEl = btn.querySelector('[data-minimal-motion-label]');
            if (labelEl) {
                labelEl.textContent = active
                    ? (btn.dataset.labelOn || 'Minimal Gerak: Aktif')
                    : (btn.dataset.labelOff || 'Mode Minimal Gerak');
            }
        });

        if (active) {
            document.querySelectorAll('[data-3d-tilt]').forEach((card) => {
                card.style.transform = '';
                card.style.removeProperty('--card-rx');
                card.style.removeProperty('--card-ry');
            });
        }

        if (persist) {
            try {
                window.localStorage.setItem(MOTION_KEY, active ? '1' : '0');
            } catch (_) {
                // ignore storage errors
            }

            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            const endpoint =
                document.querySelector('[data-minimal-motion-toggle]')?.dataset.endpoint ||
                MOTION_ENDPOINT;

            if (csrf && endpoint) {
                fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    keepalive: true,
                    body: JSON.stringify({ minimal_motion: active }),
                }).catch(() => {});
            }
        }

        document.dispatchEvent(
            new CustomEvent('sakuga:minimal-motion', { detail: { active } })
        );
    }

    function initMinimalMotionToggles() {
        applyMinimalMotionState(readInitialMinimalMotion(), false);

        document.querySelectorAll('[data-minimal-motion-toggle]').forEach((btn) => {
            if (btn.dataset.skBound === '1') return;
            btn.dataset.skBound = '1';
            btn.addEventListener('click', () => {
                const next = !document.documentElement.classList.contains('minimal-motion');
                applyMinimalMotionState(next, true);
            });
        });
    }

    // -------------------------------------------------------------------------
    // 2. Form Controls, Constraint Validation & Legacy Fallback Sync
    // -------------------------------------------------------------------------
    function syncLegacyHiddenInput(el, value, enabled = true) {
        const name = el.getAttribute('name');
        const form = el.closest('form');
        if (!name || !form) return;

        let hidden = el._skFallbackInput;
        if (!hidden) {
            hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.dataset.sakugaFallback = '1';
            el.insertAdjacentElement('afterend', hidden);
            el._skFallbackInput = hidden;
        }
        hidden.name = name;
        hidden.disabled = !enabled || el.hasAttribute('disabled') || value === null;
        hidden.value = value ?? '';
    }

    function validateControl(el) {
        const tag = el.tagName.toLowerCase();
        const internals = el.internals;

        if (tag === 'sakuga-input') {
            const inner = el.shadowRoot?.querySelector('input');
            if (inner) {
                for (const attr of ['required', 'minlength', 'maxlength', 'pattern', 'readonly']) {
                    if (el.hasAttribute(attr)) {
                        const v = el.getAttribute(attr);
                        if (attr === 'required' || attr === 'readonly') {
                            inner.setAttribute(attr, '');
                        } else if (v !== null) {
                            inner.setAttribute(attr, v);
                        }
                    } else {
                        inner.removeAttribute(attr);
                    }
                }
                if (internals && typeof internals.setValidity === 'function') {
                    if (el.hasAttribute('disabled')) {
                        internals.setValidity({});
                    } else {
                        internals.setValidity(inner.validity, inner.validationMessage, inner);
                    }
                }
            }
            if (!SUPPORTS_INTERNALS) syncLegacyHiddenInput(el, el.value ?? '', true);
            return;
        }

        if (tag === 'sakuga-radio') {
            const val = el.value || '';
            if (internals && typeof internals.setValidity === 'function') {
                if (!el.hasAttribute('disabled') && el.hasAttribute('required') && !val) {
                    const msg = el.getAttribute('data-required-message') || 'Silakan pilih salah satu opsi.';
                    internals.setValidity(
                        { valueMissing: true },
                        msg,
                        el.shadowRoot?.querySelector('input') || el
                    );
                } else {
                    internals.setValidity({});
                }
            }
            if (!SUPPORTS_INTERNALS) syncLegacyHiddenInput(el, val || null, Boolean(val));
            return;
        }

        if (tag === 'sakuga-checkbox') {
            const checked = Boolean(el.checked);
            const val = el.getAttribute('value') || 'on';
            if (internals && typeof internals.setValidity === 'function') {
                if (!el.hasAttribute('disabled') && el.hasAttribute('required') && !checked) {
                    const msg = el.getAttribute('data-required-message') || 'Centang kotak ini untuk melanjutkan.';
                    internals.setValidity(
                        { valueMissing: true },
                        msg,
                        el.shadowRoot?.querySelector('input') || el
                    );
                } else {
                    internals.setValidity({});
                }
            }
            if (!SUPPORTS_INTERNALS) syncLegacyHiddenInput(el, checked ? val : null, checked);
            return;
        }

        if (tag === 'sakuga-rating') {
            const num = Number(el.value || 0);
            if (internals && typeof internals.setValidity === 'function') {
                if (!el.hasAttribute('disabled') && el.hasAttribute('required') && num < 1) {
                    const msg = el.getAttribute('data-required-message') || 'Silakan pilih nilai rating.';
                    internals.setValidity(
                        { valueMissing: true },
                        msg,
                        el.shadowRoot?.querySelector('button') || el
                    );
                } else {
                    internals.setValidity({});
                }
            }
            if (!SUPPORTS_INTERNALS) syncLegacyHiddenInput(el, num > 0 ? String(num) : null, num > 0);
            return;
        }

        if (tag === 'sakuga-slider') {
            if (!SUPPORTS_INTERNALS) syncLegacyHiddenInput(el, String(el.value ?? '0'), true);
            return;
        }

        if (tag === 'sakuga-toggle') {
            const checked = Boolean(el.checked);
            const val = el.getAttribute('value') || 'on';
            if (!SUPPORTS_INTERNALS) syncLegacyHiddenInput(el, checked ? val : null, checked);
        }
    }

    function syncAllFormControls(form) {
        if (!form) return;
        form.querySelectorAll('sakuga-input, sakuga-radio, sakuga-checkbox, sakuga-rating, sakuga-slider, sakuga-toggle')
            .forEach(validateControl);
        form.querySelectorAll('sakuga-tabs[name]').forEach((tabs) => {
            syncLegacyHiddenInput(tabs, tabs.value || '', Boolean(tabs.value));
        });
    }

    function initFormControls() {
        const controls = document.querySelectorAll(
            'sakuga-input, sakuga-radio, sakuga-checkbox, sakuga-rating, sakuga-slider, sakuga-toggle'
        );

        controls.forEach((el) => {
            if (el.dataset.skFormBound === '1') return;
            el.dataset.skFormBound = '1';

            // Snapshot defaults for form.reset()
            const tag = el.tagName.toLowerCase();
            if (tag === 'sakuga-checkbox' || tag === 'sakuga-toggle') {
                el._skDefaultChecked = el.hasAttribute('checked');
            } else if (tag === 'sakuga-radio') {
                el._skDefaultValue = el.getAttribute('value') ??
                    el.querySelector('option[selected]')?.getAttribute('value') ?? '';
            } else if (tag === 'sakuga-input' || tag === 'sakuga-slider') {
                el._skDefaultValue = el.getAttribute('value') ?? '';
            } else if (tag === 'sakuga-rating') {
                el._skDefaultValue = Number(el.getAttribute('value') || 0);
            }

            validateControl(el);

            el.addEventListener('input', () => validateControl(el));
            el.addEventListener('change', () => validateControl(el));

            // Implicit Enter submission inside shadow <input>
            if (tag === 'sakuga-input') {
                el.addEventListener('keydown', (e) => {
                    if (e.key !== 'Enter' || e.defaultPrevented || e.shiftKey) return;
                    const form = el.closest('form');
                    if (!form) return;
                    e.preventDefault();
                    syncAllFormControls(form);
                    form.requestSubmit();
                });
            }
        });

        // Capture-phase hook before button.js target listener calls form.requestSubmit()
        if (!document._skButtonSubmitHooked) {
            document._skButtonSubmitHooked = true;

            document.addEventListener('click', (e) => {
                const btn = e.target?.closest?.('sakuga-button');
                if (!btn || btn.hasAttribute('disabled')) return;
                if (btn.getAttribute('type') !== 'submit') return;

                if (btn.dataset.skSubmitting === '1') {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }

                const formId = btn.getAttribute('form');
                const form = formId ? document.getElementById(formId) : btn.closest('form');
                if (!form) return;

                syncAllFormControls(form);

                // Preserve submitter name/value since button.js calls requestSubmit() with no args
                form.querySelectorAll('input[data-sakuga-submitter="1"]').forEach((n) => n.remove());
                const btnName = btn.getAttribute('name');
                if (btnName) {
                    const submitterInput = document.createElement('input');
                    submitterInput.type = 'hidden';
                    submitterInput.dataset.sakugaSubmitter = '1';
                    submitterInput.name = btnName;
                    submitterInput.value = btn.getAttribute('value') ?? '';
                    form.appendChild(submitterInput);
                }

                if (btn.hasAttribute('formnovalidate')) {
                    const prevNoValidate = form.noValidate;
                    form.noValidate = true;
                    queueMicrotask(() => {
                        form.noValidate = prevNoValidate;
                    });
                }

                // If button lives outside form via [form="id"], button.js closest('form') is null
                if (formId && !btn.closest('form')) {
                    queueMicrotask(() => form.requestSubmit());
                }
            }, { capture: true });

            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (!(form instanceof HTMLFormElement)) return;
                syncAllFormControls(form);
                if (e.defaultPrevented) return;

                // Guard rapid double-click on standard full-page POST (does not touch disabled opacity)
                if (!form.hasAttribute('data-sakuga-ajax')) {
                    form.querySelectorAll('sakuga-button[type="submit"]').forEach((btn) => {
                        btn.dataset.skSubmitting = '1';
                        window.setTimeout(() => {
                            delete btn.dataset.skSubmitting;
                        }, 2000);
                    });
                }
            });

            document.addEventListener('reset', (e) => {
                const form = e.target;
                if (!(form instanceof HTMLFormElement)) return;
                form.querySelectorAll('input[data-sakuga-submitter="1"]').forEach((n) => n.remove());
                queueMicrotask(() => {
                    form.querySelectorAll('sakuga-input, sakuga-radio, sakuga-checkbox, sakuga-rating')
                        .forEach((el) => {
                            const tag = el.tagName.toLowerCase();
                            if (tag === 'sakuga-checkbox') el.checked = Boolean(el._skDefaultChecked);
                            else el.value = el._skDefaultValue ?? '';
                            validateControl(el);
                        });
                });
            });

            window.addEventListener('pageshow', () => {
                document.querySelectorAll('sakuga-button[data-sk-submitting="1"]').forEach((btn) => {
                    delete btn.dataset.skSubmitting;
                });
            });
        }
    }

    // -------------------------------------------------------------------------
    // 3. Declarative <sakuga-tabs> Panel Switcher
    // -------------------------------------------------------------------------
    function activateTabPanel(tabs, value) {
        const containerSelector = tabs.dataset.tabsTarget;
        const scope = containerSelector ? document.querySelector(containerSelector) : tabs.parentElement;
        if (!scope) return;

        scope.querySelectorAll('[data-sakuga-panel]').forEach((panel) => {
            const match = panel.dataset.sakugaPanel === String(value);
            panel.hidden = !match;
            panel.classList.toggle('hidden', !match);
            panel.setAttribute('aria-hidden', match ? 'false' : 'true');
        });
    }

    function initTabs() {
        document.querySelectorAll('sakuga-tabs').forEach((tabs) => {
            if (tabs.dataset.skTabsBound === '1') return;
            tabs.dataset.skTabsBound = '1';

            const queryKey = tabs.dataset.syncQuery;
            if (queryKey) {
                const param = new URLSearchParams(window.location.search).get(queryKey);
                if (param) {
                    const opts = [...tabs.querySelectorAll('option')];
                    const idx = opts.findIndex((o, i) => (o.value || String(i)) === param);
                    if (idx >= 0) tabs.selected = idx;
                }
            }

            if (tabs.value) activateTabPanel(tabs, tabs.value);
            if (tabs.hasAttribute('name')) syncLegacyHiddenInput(tabs, tabs.value || '', Boolean(tabs.value));

            tabs.addEventListener('change', (e) => {
                const val = e.detail?.value ?? tabs.value;
                activateTabPanel(tabs, val);
                if (tabs.hasAttribute('name')) syncLegacyHiddenInput(tabs, val || '', Boolean(val));
                if (queryKey && val) {
                    const url = new URL(window.location.href);
                    url.searchParams.set(queryKey, val);
                    window.history.replaceState({}, '', url);
                }
            });
        });
    }

    // -------------------------------------------------------------------------
    // 4. Toast & Button .done() Helpers (Server Flash + Client Imperative)
    // -------------------------------------------------------------------------
    async function triggerDone(target, hold = 1.8) {
        await customElements.whenDefined('sakuga-button');
        let el = null;
        if (target instanceof Element) {
            el = target;
        } else {
            const key = String(target);
            el = document.querySelector(`sakuga-button[data-sakuga-key="${CSS.escape(key)}"]`);
            if (!el) {
                try {
                    el = document.querySelector(key);
                } catch (_) {
                    el = null;
                }
            }
        }

        if (!el || typeof el.done !== 'function') return false;
        requestAnimationFrame(() => el.done(hold));
        return true;
    }

    async function showToast(message) {
        if (!message) return false;
        await customElements.whenDefined('sakuga-toast');
        const toast =
            document.getElementById('global-toast') ||
            document.querySelector('sakuga-toast');
        if (!toast || typeof toast.show !== 'function') return false;
        requestAnimationFrame(() => toast.show(String(message)));
        return true;
    }

    function initFlashTriggers() {
        // Toast from <sakuga-toast data-sakuga-toast="..."> or any [data-sakuga-toast]
        const toastSource = document.querySelector('[data-sakuga-toast]');
        const toastMsg = toastSource?.dataset.sakugaToast?.trim();
        if (toastMsg) {
            showToast(toastMsg);
        }

        // Done from <sakuga-button data-sakuga-done> or <body data-sakuga-done="key">
        document.querySelectorAll('sakuga-button[data-sakuga-done]').forEach((btn) => {
            const flag = btn.getAttribute('data-sakuga-done');
            if (flag !== 'false' && flag !== '0') {
                triggerDone(btn);
            }
        });

        const flashHolder = document.querySelector('[data-sakuga-done]:not(sakuga-button)');
        const doneTarget = flashHolder?.dataset.sakugaDone?.trim();
        if (doneTarget && doneTarget !== 'false' && doneTarget !== '0') {
            triggerDone(doneTarget);
        }
    }

    // -------------------------------------------------------------------------
    // 5. Lightweight 3D Pointer Tilt Enhancer ([data-3d-tilt])
    // -------------------------------------------------------------------------
    function initPointerTilt() {
        document.querySelectorAll('[data-3d-tilt]').forEach((card) => {
            if (card.dataset.skTiltBound === '1') return;
            card.dataset.skTiltBound = '1';
            card.style.overflow = 'visible';

            let rafId = 0;
            let lastEvent = null;
            const maxDeg = Number(card.getAttribute('data-3d-tilt-max') || card.dataset.tiltMax || 5);

            const resetTilt = () => {
                if (rafId) {
                    cancelAnimationFrame(rafId);
                    rafId = 0;
                }
                card.style.transform = '';
                card.style.removeProperty('--card-rx');
                card.style.removeProperty('--card-ry');
            };

            card.addEventListener('pointermove', (e) => {
                if (e.pointerType !== 'mouse' || !finePointerMedia.matches || isMinimalMotion()) {
                    resetTilt();
                    return;
                }
                lastEvent = e;
                if (rafId) return;
                rafId = requestAnimationFrame(() => {
                    rafId = 0;
                    if (!lastEvent || isMinimalMotion()) return;
                    const rect = card.getBoundingClientRect();
                    if (!rect.width || !rect.height) return;
                    const nx = (lastEvent.clientX - rect.left) / rect.width - 0.5;
                    const ny = (lastEvent.clientY - rect.top) / rect.height - 0.5;
                    const rx = (-ny * maxDeg * 2).toFixed(2);
                    const ry = (nx * maxDeg * 2).toFixed(2);
                    card.style.setProperty('--card-rx', `${rx}deg`);
                    card.style.setProperty('--card-ry', `${ry}deg`);
                    card.style.transform =
                        `perspective(1200px) rotateX(${rx}deg) rotateY(${ry}deg) translateZ(4px)`;
                });
            });

            card.addEventListener('pointerleave', resetTilt);
            card.addEventListener('pointercancel', resetTilt);
        });
    }

    // -------------------------------------------------------------------------
    // Bootstrap
    // -------------------------------------------------------------------------
    function init() {
        initMinimalMotionToggles();
        initFormControls();
        initTabs();
        initPointerTilt();
        initFlashTriggers();
    }

    reducedMedia.addEventListener?.('change', () => {
        if (isMinimalMotion()) {
            document.querySelectorAll('[data-3d-tilt]').forEach((card) => {
                card.style.transform = '';
                card.style.removeProperty('--card-rx');
                card.style.removeProperty('--card-ry');
            });
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }

    window.SakugaBridge = {
        init,
        isMinimalMotion,
        setMinimalMotion: (enabled, persist = true) => applyMinimalMotionState(enabled, persist),
        toast: showToast,
        done: triggerDone,
        syncForm: syncAllFormControls,
    };
})();
