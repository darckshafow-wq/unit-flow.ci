(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initIvorianPhoneInputs();
        initPasswordStrengthMeters();
        initPasswordToggles();
        initPasswordConfirmCheck();
        initWhatsAppButtons();
    });

    function normalizeCiLocalDigits(raw) {
        var digits = String(raw || '').replace(/\D/g, '');
        if (digits.indexOf('225') === 0 && digits.length > 10) {
            digits = digits.slice(3);
        }
        return digits.slice(0, 10);
    }

    function formatCiDisplay(digits) {
        return digits.replace(/(\d{2})(?=\d)/g, '$1 ').trim();
    }

    function initIvorianPhoneInputs() {
        document.querySelectorAll('[data-ci-phone]').forEach(function (input) {
            var hiddenName = input.getAttribute('data-ci-phone');
            var form = input.closest('form');
            var hidden = null;
            if (hiddenName && form) {
                hidden = form.querySelector('input[type="hidden"][name="' + hiddenName + '"]');
                if (!hidden) {
                    hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = hiddenName;
                    form.appendChild(hidden);
                }
            }

            function sync() {
                var digits = normalizeCiLocalDigits(input.value);
                input.value = formatCiDisplay(digits);
                if (hidden) {
                    hidden.value = digits.length > 0 ? ('+225' + digits) : '';
                }
            }

            sync();
            input.addEventListener('input', sync);
            if (form) {
                form.addEventListener('submit', sync);
            }
        });
    }

    function initPasswordStrengthMeters() {
        document.querySelectorAll('[data-password-strength]').forEach(function (input) {
            var targetId = input.getAttribute('data-password-strength');
            var meter = document.getElementById(targetId);
            if (!meter) return;
            var bar = meter.querySelector('.pw-strength-fill');
            var label = meter.querySelector('.pw-strength-label');

            function evaluate() {
                var val = input.value || '';
                if (!val.length) {
                    if (bar) { bar.style.width = '0%'; bar.className = 'pw-strength-fill'; }
                    if (label) { label.textContent = 'Minimum 8 caractères'; label.className = 'pw-strength-label'; }
                    return;
                }
                var score = 0;
                if (val.length >= 8) score++;
                if (val.length >= 10) score++;
                if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
                if (/\d/.test(val)) score++;
                if (/[^A-Za-z0-9]/.test(val)) score++;

                var tier = 'weak';
                var text = 'Faible — ajoutez des chiffres ou majuscules';
                var width = '33%';
                if (score >= 4) {
                    tier = 'strong';
                    text = 'Fort — mot de passe sécurisé';
                    width = '100%';
                } else if (score >= 2 && val.length >= 8) {
                    tier = 'medium';
                    text = 'Moyen — peut être renforcé';
                    width = '66%';
                }

                if (bar) {
                    bar.style.width = width;
                    bar.className = 'pw-strength-fill ' + tier;
                }
                if (label) {
                    label.textContent = text;
                    label.className = 'pw-strength-label ' + tier;
                }
            }

            evaluate();
            input.addEventListener('input', evaluate);
        });
    }

    function initPasswordToggles() {
        document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-toggle-pw');
                var input = document.getElementById(targetId);
                if (!input) return;
                var isPw = input.type === 'password';
                input.type = isPw ? 'text' : 'password';
                var icon = btn.querySelector('.material-symbols-outlined');
                if (icon) icon.textContent = isPw ? 'visibility_off' : 'visibility';
            });
        });
    }

    function initPasswordConfirmCheck() {
        document.querySelectorAll('form').forEach(function (form) {
            var pw = form.querySelector('input[name="password"]');
            var conf = form.querySelector('input[name="password_confirmation"]');
            if (!pw || !conf) return;
            form.addEventListener('submit', function (e) {
                if (pw.value !== conf.value) {
                    e.preventDefault();
                    conf.setCustomValidity('Les deux mots de passe ne correspondent pas.');
                    conf.reportValidity();
                } else {
                    conf.setCustomValidity('');
                }
            });
            conf.addEventListener('input', function () {
                conf.setCustomValidity(pw.value !== conf.value ? 'Les deux mots de passe ne correspondent pas.' : '');
            });
        });
    }

    function initWhatsAppButtons() {
        document.querySelectorAll('[data-whatsapp-coming]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var notice = document.getElementById('wa-coming-notice');
                if (notice) {
                    notice.hidden = false;
                }
            });
        });
    }
})();
