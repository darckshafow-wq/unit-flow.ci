(function () {
    'use strict';

    window.showBossToast = function (message, type) {
        var toast = document.getElementById('boss-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'boss-toast';
            toast.className = 'boss-toast';
            document.body.appendChild(toast);
        }
        toast.className = 'boss-toast';
        if (type === 'error' || type === 'success' || type === 'warning') {
            toast.classList.add('toast-' + type);
        }
        toast.textContent = message;
        toast.classList.add('show');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(function () {
            toast.classList.remove('show');
        }, 3200);
    };

    document.addEventListener('DOMContentLoaded', function () {
        initMobileSidebar();
        initDismissibleAlerts();
        initFormValidationAndLoading();
        initConfirmModal();
        initCeilingDistributionPreview();
        initOfferMarginChecker();
    });

    function initMobileSidebar() {
        var toggle = document.getElementById('boss-menu-toggle');
        var sidebar = document.querySelector('.sidebar');
        var backdrop = document.getElementById('boss-sidebar-backdrop');
        if (!toggle || !sidebar || !backdrop) return;

        function closeMenu() {
            sidebar.classList.remove('open');
            backdrop.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', function () {
            var isOpen = sidebar.classList.toggle('open');
            backdrop.classList.toggle('open', isOpen);
            toggle.setAttribute('aria-expanded', String(isOpen));
        });

        backdrop.addEventListener('click', closeMenu);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeMenu();
        });
    }

    function initDismissibleAlerts() {
        document.querySelectorAll('.alert[data-dismissible]').forEach(function (alertEl) {
            var btn = alertEl.querySelector('.alert-close');
            if (btn) {
                btn.addEventListener('click', function () {
                    alertEl.style.opacity = '0';
                    setTimeout(function () { alertEl.remove(); }, 180);
                });
            }
        });
    }

    function setFieldError(input, msg) {
        clearFieldError(input);
        input.classList.add('is-invalid');
        var err = document.createElement('span');
        err.className = 'boss-field-error';
        err.textContent = msg;
        input.insertAdjacentElement('afterend', err);
    }

    function clearFieldError(input) {
        input.classList.remove('is-invalid');
        var next = input.nextElementSibling;
        if (next && next.classList.contains('boss-field-error')) {
            next.remove();
        }
    }

    function initFormValidationAndLoading() {
        document.querySelectorAll('form').forEach(function (form) {
            if ((form.method || '').toLowerCase() !== 'post') return;

            form.addEventListener('submit', function (e) {
                var valid = true;
                form.querySelectorAll('.boss-field-error').forEach(function (el) { el.remove(); });
                form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });

                // Password match validation
                var pass = form.querySelector('input[name="password"]');
                var passConf = form.querySelector('input[name="password_confirmation"]');
                if (pass && passConf && pass.value !== '' && pass.value !== passConf.value) {
                    setFieldError(passConf, 'Les deux mots de passe ne correspondent pas.');
                    valid = false;
                }

                // Daily limit vs available allocation validation on Partner Add
                var addDaily = form.querySelector('input[name="daily_limit"][data-max-alloc]');
                if (addDaily) {
                    var maxAlloc = parseInt(addDaily.getAttribute('data-max-alloc') || '0', 10);
                    var val = parseInt(addDaily.value || '0', 10);
                    if (val > maxAlloc) {
                        setFieldError(addDaily, 'Dépasse le disponible à allouer (' + new Intl.NumberFormat('fr-FR').format(maxAlloc) + ' FCFA).');
                        valid = false;
                    }
                }

                if (!valid) {
                    e.preventDefault();
                    window.showBossToast('Veuillez corriger les erreurs dans le formulaire.');
                    return;
                }

                var submitter = e.submitter || form.querySelector('button[type="submit"]:not([disabled])');
                if (submitter && !form.hasAttribute('data-confirm-pending')) {
                    setTimeout(function () {
                        submitter.classList.add('is-loading');
                    }, 10);
                }
            });

            form.querySelectorAll('input, select').forEach(function (inp) {
                inp.addEventListener('input', function () {
                    clearFieldError(inp);
                });
            });
        });
    }

    function initConfirmModal() {
        var modal = document.getElementById('boss-confirm-modal');
        if (!modal) return;
        var msgEl = document.getElementById('boss-confirm-message');
        var okBtn = document.getElementById('boss-confirm-ok');
        var cancelBtns = modal.querySelectorAll('[data-boss-modal-close]');
        var pendingForm = null;
        var pendingSubmitter = null;

        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (form.getAttribute('data-confirmed') === '1') return;
                e.preventDefault();
                pendingForm = form;
                pendingSubmitter = e.submitter || null;
                if (msgEl) msgEl.textContent = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
                modal.hidden = false;
            });
        });

        if (okBtn) {
            okBtn.addEventListener('click', function () {
                if (!pendingForm) return;
                pendingForm.setAttribute('data-confirmed', '1');
                modal.hidden = true;
                if (pendingSubmitter && pendingSubmitter.name) {
                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = pendingSubmitter.name;
                    hidden.value = pendingSubmitter.value;
                    pendingForm.appendChild(hidden);
                }
                pendingForm.submit();
            });
        }

        cancelBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                modal.hidden = true;
                pendingForm = null;
                pendingSubmitter = null;
            });
        });
    }

    function initCeilingDistributionPreview() {
        var form = document.getElementById('ceiling-distribute-form');
        if (!form) return;
        var budgetInput = form.querySelector('input[name="budget"]');
        var modeSelect = form.querySelector('select[name="mode"]');
        var multInput = form.querySelector('input[name="monthly_multiplier"]');
        var previewBox = document.getElementById('ceiling-preview-list');
        var dataAttr = form.getAttribute('data-partners');
        if (!budgetInput || !modeSelect || !previewBox || !dataAttr) return;

        var partners = [];
        try {
            partners = JSON.parse(dataAttr);
        } catch (err) {
            return;
        }

        function updatePreview() {
            var budget = Math.max(0, parseInt(budgetInput.value || '0', 10));
            var mode = modeSelect.value;
            var mult = Math.max(1, parseInt((multInput && multInput.value) || '10', 10));
            if (!partners.length || budget <= 0) {
                previewBox.innerHTML = '<span style="color:#64748b">Saisissez un budget pour prévisualiser la répartition.</span>';
                return;
            }

            var weights = partners.map(function (p) {
                return mode === 'clients_weighted' ? (1 + parseInt(p.clients_count || 0, 10)) : 1;
            });
            var totalWeight = weights.reduce(function (a, b) { return a + b; }, 0) || 1;
            var allocated = 0;

            var html = partners.map(function (p, idx) {
                var share = idx === partners.length - 1
                    ? Math.max(0, budget - allocated)
                    : Math.floor((budget * weights[idx]) / totalWeight);
                allocated += share;
                var monthly = share * mult;
                return '<span class="ceiling-preview-pill"><strong>' + escapeHtml(p.name) + '</strong> : ' +
                    new Intl.NumberFormat('fr-FR').format(share) + ' / jour · ' +
                    new Intl.NumberFormat('fr-FR').format(monthly) + ' / mois</span>';
            }).join('');

            previewBox.innerHTML = html;
        }

        budgetInput.addEventListener('input', updatePreview);
        modeSelect.addEventListener('change', updatePreview);
        if (multInput) multInput.addEventListener('input', updatePreview);
        updatePreview();
    }

    function initOfferMarginChecker() {
        document.querySelectorAll('.catalog-edit-form').forEach(function (form) {
            var opInput = form.querySelector('input[disabled]');
            var saleInput = form.querySelector('input[name="sale_price"]');
            if (!opInput || !saleInput) return;
            var opPrice = parseInt(opInput.value || '0', 10);

            saleInput.addEventListener('input', function () {
                clearFieldError(saleInput);
                var sale = parseInt(saleInput.value || '0', 10);
                if (sale < opPrice) {
                    setFieldError(saleInput, 'Attention : prix inférieur au coût opérateur (' + opPrice + ' FCFA).');
                }
            });
        });
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
})();

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initSubscriptionModal();
    });

    function initSubscriptionModal() {
        var modal = document.getElementById('boss-plan-modal');
        if (!modal) return;

        var cards = Array.from(modal.querySelectorAll('[data-plan-card]'));
        var periodBtns = Array.from(modal.querySelectorAll('[data-sub-period]'));
        var planInput = document.getElementById('sub-modal-plan-id');
        var periodInput = document.getElementById('sub-modal-period');
        var nameEl = document.getElementById('sub-selected-name');
        var priceEl = document.getElementById('sub-selected-price');
        var featuresEl = document.getElementById('sub-selected-features');
        var submitBtn = document.getElementById('sub-modal-submit');
        var reasonBox = document.getElementById('sub-modal-reason');
        var reasonText = document.getElementById('sub-modal-reason-text');

        var isWritable = modal.getAttribute('data-is-writable') === '1';
        var currentPlanId = parseInt(modal.getAttribute('data-current-plan-id') || '0', 10);
        var state = {
            period: 'monthly',
            planId: parseInt((planInput && planInput.value) || '0', 10)
        };

        var plansMap = {};
        cards.forEach(function (card) {
            try {
                var data = JSON.parse(card.getAttribute('data-plan-json') || '{}');
                plansMap[data.id] = data;
            } catch (e) {}
        });

        function formatFcfa(n) {
            return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA';
        }

        function periodSuffix(p) {
            if (p === 'quarterly') return '/ 3 mois';
            if (p === 'yearly') return '/ an';
            return '/ mois';
        }

        function renderState() {
            periodBtns.forEach(function (btn) {
                btn.classList.toggle('active', btn.getAttribute('data-sub-period') === state.period);
            });
            if (periodInput) periodInput.value = state.period;
            if (planInput) planInput.value = String(state.planId);

            cards.forEach(function (card) {
                var id = parseInt(card.getAttribute('data-plan-card') || '0', 10);
                card.classList.toggle('selected', id === state.planId);
                var pData = plansMap[id];
                var priceBox = card.querySelector('[data-plan-price]');
                if (pData && priceBox) {
                    var val = pData[state.period] || 0;
                    priceBox.innerHTML = formatFcfa(val) + '<small>' + periodSuffix(state.period) + '</small>';
                }
            });

            var selected = plansMap[state.planId];
            if (!selected) return;

            if (nameEl) nameEl.textContent = 'Plan ' + selected.name;
            if (priceEl) priceEl.textContent = formatFcfa(selected[state.period] || 0) + ' ' + periodSuffix(state.period);

            if (featuresEl && Array.isArray(selected.features)) {
                featuresEl.innerHTML = selected.features.map(function (f) {
                    var disabled = f.indexOf('non incluse') !== -1 || f.indexOf('Sans ') !== -1;
                    var icon = disabled ? 'remove_circle_outline' : 'check_circle';
                    var color = disabled ? '#94A3B8' : '#16A34A';
                    return '<li><span class="material-symbols-outlined" style="color:' + color + '">' + icon + '</span><span>' + escapeHtml(f) + '</span></li>';
                }).join('');
            }

            if (submitBtn) {
                if (!isWritable) {
                    submitBtn.textContent = 'Activer ' + selected.name;
                } else if (selected.id === currentPlanId) {
                    submitBtn.textContent = 'Renouveler ' + selected.name;
                } else if (selected.id > currentPlanId) {
                    submitBtn.textContent = 'Upgrader maintenant';
                } else {
                    submitBtn.textContent = 'Choisir ' + selected.name;
                }
            }
        }

        function openModal(reason, preselectPlanId) {
            if (reason && reasonBox && reasonText) {
                reasonText.textContent = reason;
                reasonBox.hidden = false;
            }
            if (preselectPlanId && plansMap[preselectPlanId]) {
                state.planId = preselectPlanId;
            }
            renderState();
            modal.hidden = false;
        }

        function closeModal() {
            modal.hidden = true;
        }

        cards.forEach(function (card) {
            card.addEventListener('click', function () {
                state.planId = parseInt(card.getAttribute('data-plan-card') || '0', 10);
                renderState();
            });
        });

        periodBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                state.period = btn.getAttribute('data-sub-period') || 'monthly';
                renderState();
            });
        });

        document.querySelectorAll('[data-open-plan-modal]').forEach(function (trigger) {
            trigger.addEventListener('click', function (e) {
                e.preventDefault();
                var reason = trigger.getAttribute('data-modal-reason') || '';
                var targetPlan = parseInt(trigger.getAttribute('data-plan-select') || '0', 10);
                openModal(reason, targetPlan || null);
            });
        });

        modal.querySelectorAll('[data-close-plan-modal]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.hidden) closeModal();
        });

        renderState();

        if (modal.getAttribute('data-auto-open') === '1') {
            openModal();
        }
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
})();
