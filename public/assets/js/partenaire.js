(function () {
    'use strict';

    window.showPartnerToast = function (message, type) {
        var toast = document.getElementById('p-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'p-toast';
            toast.className = 'p-toast';
            document.body.appendChild(toast);
        }
        toast.className = 'p-toast';
        if (type === 'error' || type === 'success' || type === 'warning') {
            toast.classList.add('toast-' + type);
        }
        toast.textContent = message;
        toast.classList.add('show');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(function () {
            toast.classList.remove('show');
        }, 2800);
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-p-dismissible]').forEach(function (alertEl) {
            var closeBtn = alertEl.querySelector('.p-alert-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    alertEl.style.opacity = '0';
                    setTimeout(function () { alertEl.remove(); }, 180);
                });
            }
        });

        var pModal = document.getElementById('p-confirm-modal');
        if (pModal) {
            var pMsg = document.getElementById('p-confirm-message');
            var pOk = document.getElementById('p-confirm-ok');
            var pendingForm = null;
            var pendingSubmitter = null;

            document.querySelectorAll('form[data-confirm]').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    if (form.getAttribute('data-confirmed') === '1') return;
                    e.preventDefault();
                    pendingForm = form;
                    pendingSubmitter = e.submitter || null;
                    if (pMsg) pMsg.textContent = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
                    pModal.hidden = false;
                });
            });

            if (pOk) {
                pOk.addEventListener('click', function () {
                    if (!pendingForm) return;
                    pendingForm.setAttribute('data-confirmed', '1');
                    pModal.hidden = true;
                    if (pendingSubmitter && pendingSubmitter.name) {
                        var h = document.createElement('input');
                        h.type = 'hidden';
                        h.name = pendingSubmitter.name;
                        h.value = pendingSubmitter.value;
                        pendingForm.appendChild(h);
                    }
                    pendingForm.submit();
                });
            }

            pModal.querySelectorAll('[data-p-modal-close]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    pModal.hidden = true;
                    pendingForm = null;
                    pendingSubmitter = null;
                });
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !pModal.hidden) {
                    pModal.hidden = true;
                }
            });
        }
    });

    window.copyPartnerText = function (text, message) {
        if (!text) return;
        var okMsg = message || 'Copié dans le presse-papiers';
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                window.showPartnerToast(okMsg);
            }).catch(function () {
                fallbackCopy(text, okMsg);
            });
        } else {
            fallbackCopy(text, okMsg);
        }
    };

    function fallbackCopy(text, okMsg) {
        var area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.left = '-9999px';
        document.body.appendChild(area);
        area.select();
        try {
            document.execCommand('copy');
            window.showPartnerToast(okMsg);
        } catch (e) {
            window.showPartnerToast('Copie impossible sur ce navigateur');
        }
        document.body.removeChild(area);
    }

    // Minimal Standard QR Code Generator (Versions 1..6, ECC Level M, Byte mode)
    var QR_VERSIONS = [
        null,
        { size: 21, totalCodewords: 26, ecCodewords: 10, dataCodewords: 16 },
        { size: 25, totalCodewords: 44, ecCodewords: 16, dataCodewords: 28 },
        { size: 29, totalCodewords: 70, ecCodewords: 26, dataCodewords: 44 },
        { size: 33, totalCodewords: 100, ecCodewords: 36, dataCodewords: 64 },
        { size: 37, totalCodewords: 134, ecCodewords: 48, dataCodewords: 86 },
        { size: 41, totalCodewords: 172, ecCodewords: 64, dataCodewords: 108 }
    ];
    // For versions 5 and 6 at ECC M, 2 blocks are used:
    // V5-M: 2 blocks of 43 data + 24 EC; V6-M: 2 blocks of 27? Actually standard V5-M is 2 blocks (43 data, 24 EC), V6-M is 4 blocks (27 data, 16 EC).
    // Let's include exact RS block specs for V1..V6 Level M:
    var QR_SPECS = [
        null,
        { size: 21, blocks: [[16, 10]] },
        { size: 25, blocks: [[28, 16]] },
        { size: 29, blocks: [[44, 26]] },
        { size: 33, blocks: [[32, 18], [32, 18]] },
        { size: 37, blocks: [[43, 24], [43, 24]] },
        { size: 41, blocks: [[27, 16], [27, 16], [27, 16], [27, 16]] }
    ];
    var ALIGN_POS = [null, [], [18], [22], [26], [30], [34]];

    var GF_EXP = new Array(512);
    var GF_LOG = new Array(256);
    (function initGF() {
        var x = 1;
        for (var i = 0; i < 255; i++) {
            GF_EXP[i] = x;
            GF_LOG[x] = i;
            x <<= 1;
            if (x & 0x100) x ^= 0x11d;
        }
        for (var j = 255; j < 512; j++) {
            GF_EXP[j] = GF_EXP[j - 255];
        }
    })();

    function gfMul(a, b) {
        if (a === 0 || b === 0) return 0;
        return GF_EXP[GF_LOG[a] + GF_LOG[b]];
    }

    function rsGenPoly(degree) {
        var poly = [1];
        for (var i = 0; i < degree; i++) {
            var next = new Array(poly.length + 1).fill(0);
            var factor = GF_EXP[i];
            for (var j = 0; j < poly.length; j++) {
                next[j] ^= poly[j];
                next[j + 1] ^= gfMul(poly[j], factor);
            }
            poly = next;
        }
        return poly;
    }

    function rsRemainder(data, ecLen) {
        var gen = rsGenPoly(ecLen);
        var res = data.slice().concat(new Array(ecLen).fill(0));
        for (var i = 0; i < data.length; i++) {
            var coef = res[i];
            if (coef !== 0) {
                for (var j = 0; j < gen.length; j++) {
                    res[i + j] ^= gfMul(gen[j], coef);
                }
            }
        }
        return res.slice(data.length);
    }

    function utf8Bytes(str) {
        if (window.TextEncoder) {
            return Array.from(new TextEncoder().encode(str));
        }
        var out = [];
        for (var i = 0; i < str.length; i++) {
            var c = str.charCodeAt(i);
            if (c < 128) out.push(c);
            else out.push(63);
        }
        return out;
    }

    function buildQrMatrix(text) {
        var bytes = utf8Bytes(text);
        var ver = 1;
        while (ver <= 6) {
            var cap = QR_SPECS[ver].blocks.reduce(function (sum, b) { return sum + b[0]; }, 0);
            if (bytes.length + 2 <= cap) break;
            ver++;
        }
        if (ver > 6) {
            bytes = bytes.slice(0, 106);
            ver = 6;
        }
        var spec = QR_SPECS[ver];
        var totalData = spec.blocks.reduce(function (sum, b) { return sum + b[0]; }, 0);

        var bits = [];
        function pushBits(val, len) {
            for (var i = len - 1; i >= 0; i--) bits.push((val >>> i) & 1);
        }
        pushBits(0x4, 4); // Byte mode
        pushBits(bytes.length, 8);
        for (var i = 0; i < bytes.length; i++) pushBits(bytes[i], 8);
        var maxBits = totalData * 8;
        for (var t = 0; t < 4 && bits.length < maxBits; t++) bits.push(0);
        while (bits.length % 8 !== 0) bits.push(0);

        var dataBytes = [];
        for (var b = 0; b < bits.length; b += 8) {
            var val = 0;
            for (var k = 0; k < 8; k++) val = (val << 1) | bits[b + k];
            dataBytes.push(val);
        }
        var pad = [0xEC, 0x11];
        var pi = 0;
        while (dataBytes.length < totalData) {
            dataBytes.push(pad[pi % 2]);
            pi++;
        }

        var dataBlocks = [];
        var ecBlocks = [];
        var offset = 0;
        for (var bi = 0; bi < spec.blocks.length; bi++) {
            var dLen = spec.blocks[bi][0];
            var eLen = spec.blocks[bi][1];
            var chunk = dataBytes.slice(offset, offset + dLen);
            offset += dLen;
            dataBlocks.push(chunk);
            ecBlocks.push(rsRemainder(chunk, eLen));
        }

        var finalBytes = [];
        var maxD = Math.max.apply(null, dataBlocks.map(function (x) { return x.length; }));
        for (var di = 0; di < maxD; di++) {
            for (var bk = 0; bk < dataBlocks.length; bk++) {
                if (di < dataBlocks[bk].length) finalBytes.push(dataBlocks[bk][di]);
            }
        }
        var maxE = Math.max.apply(null, ecBlocks.map(function (x) { return x.length; }));
        for (var ei = 0; ei < maxE; ei++) {
            for (var ek = 0; ek < ecBlocks.length; ek++) {
                if (ei < ecBlocks[ek].length) finalBytes.push(ecBlocks[ek][ei]);
            }
        }

        var size = spec.size;
        var grid = Array.from({ length: size }, function () { return new Array(size).fill(-1); });
        var reserved = Array.from({ length: size }, function () { return new Array(size).fill(false); });

        function setMod(r, c, val, isRes) {
            if (r < 0 || c < 0 || r >= size || c >= size) return;
            grid[r][c] = val ? 1 : 0;
            if (isRes) reserved[r][c] = true;
        }

        function drawFinder(top, left) {
            for (var r = -1; r <= 7; r++) {
                for (var c = -1; c <= 7; c++) {
                    var rr = top + r, cc = left + c;
                    if (rr < 0 || cc < 0 || rr >= size || cc >= size) continue;
                    var on = (r >= 0 && r <= 6 && c >= 0 && c <= 6) &&
                        (r === 0 || r === 6 || c === 0 || c === 6 || (r >= 2 && r <= 4 && c >= 2 && c <= 4));
                    setMod(rr, cc, on, true);
                }
            }
        }

        drawFinder(0, 0);
        drawFinder(0, size - 7);
        drawFinder(size - 7, 0);

        for (var i2 = 8; i2 < size - 8; i2++) {
            setMod(6, i2, i2 % 2 === 0, true);
            setMod(i2, 6, i2 % 2 === 0, true);
        }

        var aligns = ALIGN_POS[ver];
        for (var a = 0; a < aligns.length; a++) {
            var pos = aligns[a];
            for (var ar = -2; ar <= 2; ar++) {
                for (var ac = -2; ac <= 2; ac++) {
                    var onA = Math.abs(ar) === 2 || Math.abs(ac) === 2 || (ar === 0 && ac === 0);
                    setMod(pos + ar, pos + ac, onA, true);
                }
            }
        }

        // Reserve format areas + dark module
        for (var f = 0; f < 9; f++) {
            if (f !== 6) {
                reserved[8][f] = true;
                reserved[f][8] = true;
            }
        }
        for (var f2 = 0; f2 < 8; f2++) {
            reserved[8][size - 1 - f2] = true;
            reserved[size - 1 - f2][8] = true;
        }
        setMod(size - 8, 8, true, true);

        // Place data bits
        var bitIdx = 0;
        var totalBits = finalBytes.length * 8;
        var upward = true;
        for (var col = size - 1; col > 0; col -= 2) {
            if (col === 6) col--;
            for (var rowStep = 0; rowStep < size; rowStep++) {
                var row = upward ? (size - 1 - rowStep) : rowStep;
                for (var dx = 0; dx < 2; dx++) {
                    var cc2 = col - dx;
                    if (!reserved[row][cc2]) {
                        var bit = 0;
                        if (bitIdx < totalBits) {
                            bit = (finalBytes[bitIdx >> 3] >>> (7 - (bitIdx & 7))) & 1;
                            bitIdx++;
                        }
                        grid[row][cc2] = bit;
                    }
                }
            }
            upward = !upward;
        }

        // Apply Mask 0 ((r + c) % 2 === 0) and write ECC M format info (ECC M = 00, Mask 0 -> 101010000010010)
        // Choosing best mask across 0..7
        var FORMAT_STRINGS_M = [
            0x5412, 0x5125, 0x5E7C, 0x5B4B, 0x45F9, 0x40CE, 0x4F97, 0x4AA0
        ];
        var bestMask = 0;
        var bestScore = Infinity;
        var bestGrid = null;

        for (var mask = 0; mask < 8; mask++) {
            var cand = grid.map(function (r) { return r.slice(); });
            for (var r2 = 0; r2 < size; r2++) {
                for (var c2 = 0; c2 < size; c2++) {
                    if (!reserved[r2][c2]) {
                        var inv = false;
                        if (mask === 0) inv = (r2 + c2) % 2 === 0;
                        else if (mask === 1) inv = r2 % 2 === 0;
                        else if (mask === 2) inv = c2 % 3 === 0;
                        else if (mask === 3) inv = (r2 + c2) % 3 === 0;
                        else if (mask === 4) inv = (Math.floor(r2 / 2) + Math.floor(c2 / 3)) % 2 === 0;
                        else if (mask === 5) inv = ((r2 * c2) % 2 + (r2 * c2) % 3) === 0;
                        else if (mask === 6) inv = (((r2 * c2) % 2 + (r2 * c2) % 3) % 2) === 0;
                        else if (mask === 7) inv = (((r2 + c2) % 2 + (r2 * c2) % 3) % 2) === 0;
                        if (inv) cand[r2][c2] ^= 1;
                    }
                }
            }
            writeFormatBits(cand, size, FORMAT_STRINGS_M[mask]);
            var score = scoreMatrix(cand, size);
            if (score < bestScore) {
                bestScore = score;
                bestMask = mask;
                bestGrid = cand;
            }
        }
        return bestGrid;
    }

    function writeFormatBits(grid, size, fmt) {
        var bits = [];
        for (var i = 14; i >= 0; i--) bits.push((fmt >>> i) & 1);
        var coords1 = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8]
        ];
        var coords2 = [
            [size - 1, 8], [size - 2, 8], [size - 3, 8], [size - 4, 8], [size - 5, 8], [size - 6, 8], [size - 7, 8],
            [8, size - 8], [8, size - 7], [8, size - 6], [8, size - 5], [8, size - 4], [8, size - 3], [8, size - 2], [8, size - 1]
        ];
        for (var k = 0; k < 15; k++) {
            grid[coords1[k][0]][coords1[k][1]] = bits[k];
            grid[coords2[k][0]][coords2[k][1]] = bits[k];
        }
    }

    function scoreMatrix(grid, size) {
        var penalty = 0;
        for (var r = 0; r < size; r++) {
            var runC = 1;
            for (var c = 1; c < size; c++) {
                if (grid[r][c] === grid[r][c - 1]) runC++;
                else { if (runC >= 5) penalty += 3 + (runC - 5); runC = 1; }
            }
            if (runC >= 5) penalty += 3 + (runC - 5);
        }
        for (var c2 = 0; c2 < size; c2++) {
            var runR = 1;
            for (var r2 = 1; r2 < size; r2++) {
                if (grid[r2][c2] === grid[r2 - 1][c2]) runR++;
                else { if (runR >= 5) penalty += 3 + (runR - 5); runR = 1; }
            }
            if (runR >= 5) penalty += 3 + (runR - 5);
        }
        for (var r3 = 0; r3 < size - 1; r3++) {
            for (var c3 = 0; c3 < size - 1; c3++) {
                var s = grid[r3][c3] + grid[r3 + 1][c3] + grid[r3][c3 + 1] + grid[r3 + 1][c3 + 1];
                if (s === 0 || s === 4) penalty += 3;
            }
        }
        return penalty;
    }

    function renderQrSvg(container) {
        var text = container.getAttribute('data-qr-text');
        if (!text) return;
        var matrix = buildQrMatrix(text);
        var size = matrix.length;
        var quiet = 2;
        var total = size + quiet * 2;
        var paths = [];
        for (var r = 0; r < size; r++) {
            for (var c = 0; c < size; c++) {
                if (matrix[r][c] === 1) {
                    paths.push('M' + (c + quiet) + ',' + (r + quiet) + 'h1v1h-1z');
                }
            }
        }
        container.innerHTML =
            '<svg viewBox="0 0 ' + total + ' ' + total + '" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="QR Code">' +
            '<rect width="' + total + '" height="' + total + '" fill="#FFFFFF"/>' +
            '<path d="' + paths.join('') + '" fill="#1E3A5F"/>' +
            '</svg>';
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-qr-text]').forEach(renderQrSvg);

        // New Transaction Wizard
        var wizard = document.getElementById('tx-wizard');
        if (wizard) {
            initTxWizard(wizard);
        }

        // Client Self-Service Payment Validation
        var clientPayForm = document.getElementById('client-pay-form');
        if (clientPayForm) {
            initClientPayValidation(clientPayForm);
        }

        // Client Guided Subscription Wizard
        var clientSubWizard = document.getElementById('client-sub-wizard');
        if (clientSubWizard) {
            initClientSubWizard(clientSubWizard);
        }
    });

    function parseOperatorConfig(el) {
        if (!el) return {};
        try {
            var parsed = JSON.parse(el.getAttribute('data-operator-config') || '{}');
            return parsed && typeof parsed === 'object' ? parsed : {};
        } catch (e) {
            return {};
        }
    }

    function extractCiLocalDigits(raw) {
        var digits = String(raw || '').replace(/\D+/g, '');
        if (digits.indexOf('00225') === 0 && digits.length >= 13) {
            return digits.slice(5);
        }
        if (digits.indexOf('225') === 0 && digits.length >= 11) {
            return digits.slice(3);
        }
        return digits;
    }

    function normalizeOperatorKey(operatorName, opConfig) {
        var raw = String(operatorName || '').trim().toLowerCase();
        if (!raw) return null;
        var keys = Object.keys(opConfig || {});
        for (var i = 0; i < keys.length; i++) {
            var k = keys[i];
            if (raw === k.toLowerCase() || raw.indexOf(k.toLowerCase()) !== -1) {
                return k;
            }
        }
        return null;
    }

    function detectOperatorFromPhone(rawPhone, opConfig) {
        var local = extractCiLocalDigits(rawPhone);
        if (local.length < 2) return null;
        var prefix = local.slice(0, 2);
        var keys = Object.keys(opConfig || {});
        for (var i = 0; i < keys.length; i++) {
            var k = keys[i];
            var prefixes = (opConfig[k] && opConfig[k].prefixes) || [];
            if (prefixes.indexOf(prefix) !== -1) {
                return k;
            }
        }
        return null;
    }

    function isValidCiPhoneFormat(rawPhone) {
        var clean = String(rawPhone || '').trim().replace(/[\s-]+/g, '');
        return /^(?:(?:\+225|00225|225))?[0-9]{10}$/.test(clean);
    }

    function renderDetectedOperatorBadge(container, detectedKey, opConfig) {
        if (!container) return;
        container.innerHTML = '';
        if (!detectedKey || !opConfig[detectedKey]) {
            container.hidden = true;
            return;
        }
        var info = opConfig[detectedKey];
        var labelSpan = document.createElement('span');
        labelSpan.textContent = 'Opérateur détecté : ';
        var pill = document.createElement('span');
        pill.className = 'p-op-detected-pill ' + (info.class || 'other');
        pill.textContent = info.label || detectedKey;
        container.appendChild(labelSpan);
        container.appendChild(pill);
        container.hidden = false;
    }

    function updatePhoneOperatorFeedback(opts) {
        var raw = (opts.phoneInput ? opts.phoneInput.value : '').replace(/\s+/g, '');
        var local = extractCiLocalDigits(raw);
        var detected = detectOperatorFromPhone(raw, opts.opConfig);
        var canonicalOp = normalizeOperatorKey(opts.offerOperator, opts.opConfig);

        renderDetectedOperatorBadge(opts.detectedEl, detected, opts.opConfig);

        var hasEnoughDigits = local.length >= 2;
        var validFormat = opts.strictCiFormat
            ? isValidCiPhoneFormat(raw)
            : /^\+?[0-9]{8,15}$/.test(raw);
        var mismatch = Boolean(validFormat && canonicalOp && hasEnoughDigits && detected !== canonicalOp);

        if (opts.errorBoxEl && opts.errorTextEl) {
            if (mismatch) {
                var opLabel = (opts.opConfig[canonicalOp] && opts.opConfig[canonicalOp].label) || canonicalOp;
                opts.errorTextEl.innerHTML = '';
                opts.errorTextEl.appendChild(document.createTextNode('Ce numéro ne correspond pas à l’opérateur '));
                var strong = document.createElement('strong');
                strong.textContent = opLabel;
                opts.errorTextEl.appendChild(strong);
                opts.errorTextEl.appendChild(document.createTextNode('.'));
                opts.errorTextEl.appendChild(document.createElement('br'));
                opts.errorTextEl.appendChild(document.createTextNode('Veuillez vérifier le numéro ou changer d’opérateur.'));
                opts.errorBoxEl.hidden = false;
                if (opts.phoneInput) opts.phoneInput.classList.add('is-invalid');
            } else {
                opts.errorBoxEl.hidden = true;
                if (opts.phoneInput) opts.phoneInput.classList.remove('is-invalid');
            }
        }

        return {
            raw: raw,
            validFormat: validFormat,
            canonicalOp: canonicalOp,
            detected: detected,
            mismatch: mismatch
        };
    }

    function initClientPayValidation(form) {
        var opConfig = parseOperatorConfig(form);
        var select = document.getElementById('pay-offer-select');
        var phoneInput = document.getElementById('client-recipient-phone');
        var detectedEl = document.getElementById('client-phone-detected');
        var feedback = document.getElementById('client-phone-check-feedback');
        var btn = document.getElementById('client-pay-btn');
        var btnLabel = document.getElementById('client-pay-btn-text');

        function currentOfferOperator() {
            if (select && select.selectedIndex >= 0) {
                var opt = select.options[select.selectedIndex];
                if (opt && opt.getAttribute('data-operator')) {
                    return opt.getAttribute('data-operator') || '';
                }
            }
            return form.getAttribute('data-offer-operator') || '';
        }

        function updatePriceButton() {
            if (!select || !btnLabel || select.selectedIndex < 0) return;
            var opt = select.options[select.selectedIndex];
            var price = parseInt((opt && opt.getAttribute('data-price')) || '0', 10);
            if (price > 0) {
                btnLabel.textContent = 'Payer ' + new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
            }
        }

        function refresh() {
            var result = updatePhoneOperatorFeedback({
                phoneInput: phoneInput,
                offerOperator: currentOfferOperator(),
                opConfig: opConfig,
                detectedEl: detectedEl,
                strictCiFormat: true
            });
            if (feedback) {
                if (!result.raw) {
                    feedback.textContent = 'Saisissez le numéro à vérifier.';
                } else if (!result.validFormat) {
                    feedback.textContent = 'Format invalide : saisissez 10 chiffres, avec ou sans indicatif +225.';
                } else if (!result.canonicalOp) {
                    feedback.textContent = 'Le réseau de cette offre n’est pas reconnu.';
                } else if (result.mismatch) {
                    var label = (opConfig[result.canonicalOp] && opConfig[result.canonicalOp].label) || result.canonicalOp;
                    feedback.textContent = result.detected
                        ? 'Ce numéro appartient à ' + (opConfig[result.detected].label || result.detected) + ', pas à ' + label + '. Veuillez vérifier le numéro ou changer d’opérateur.'
                        : 'Ce numéro ne correspond pas à l’opérateur ' + label + '. Veuillez vérifier le numéro ou changer d’opérateur.';
                } else {
                    var operatorLabel = (opConfig[result.canonicalOp] && opConfig[result.canonicalOp].label) || result.canonicalOp;
                    feedback.textContent = 'Numéro compatible avec l’opérateur ' + operatorLabel + '.';
                }
                feedback.classList.toggle('p-alert-error', Boolean(result.raw && (!result.validFormat || result.mismatch || !result.canonicalOp)));
                feedback.classList.toggle('p-alert-info', !result.raw || (result.validFormat && !result.mismatch && Boolean(result.canonicalOp)));
            }
            return result;
        }

        if (phoneInput) {
            phoneInput.addEventListener('input', refresh);
            phoneInput.addEventListener('change', refresh);
        }
        if (select) {
            select.addEventListener('change', function () {
                updatePriceButton();
                refresh();
            });
        }

        updatePriceButton();
        refresh();

        form.addEventListener('submit', function (e) {
            var res = refresh();
            if (!res.validFormat) {
                e.preventDefault();
                window.showPartnerToast('Saisissez un numéro ivoirien valide de 10 chiffres.');
                if (phoneInput) phoneInput.focus();
                return;
            }
            if (res.mismatch || !res.canonicalOp) {
                e.preventDefault();
                var opLabel = (opConfig[res.canonicalOp] && opConfig[res.canonicalOp].label) || res.canonicalOp;
                window.showPartnerToast(res.canonicalOp
                    ? 'Ce numéro ne correspond pas à l’opérateur ' + opLabel + '.'
                    : 'Le réseau de cette offre ne peut pas être vérifié.');
                if (phoneInput) phoneInput.focus();
                return;
            }
            if (btn) btn.disabled = true;
            if (btnLabel) btnLabel.textContent = 'Paiement en cours...';
        });
    }

    function initClientSubWizard(wizard) {
        var opConfig = parseOperatorConfig(wizard);
        var offers = [];
        try {
            offers = JSON.parse(wizard.getAttribute('data-offers') || '[]');
        } catch (e) {
            offers = [];
        }
        var isSponsored = wizard.getAttribute('data-is-sponsored') === '1';
        var sponsorAgency = wizard.getAttribute('data-sponsor-agency') || 'Votre agence';
        var preselectOp = wizard.getAttribute('data-preselect-op') || '';
        var preselectOfferId = parseInt(wizard.getAttribute('data-preselect-offer') || '0', 10);

        var steps = Array.from(wizard.querySelectorAll('[data-cs-step]'));
        var pills = Array.from(wizard.querySelectorAll('.p-step-pill'));
        var phoneInput = document.getElementById('cs-phone-input');
        var detectedEl = document.getElementById('cs-phone-detected');
        var errorBoxEl = document.getElementById('cs-phone-error');
        var errorTextEl = document.getElementById('cs-phone-error-text');
        var step2NextBtn = document.getElementById('cs-step2-next');
        var offerListEl = document.getElementById('cs-offer-list');
        var agencyListEl = document.getElementById('cs-agency-list');
        var noAgencyEl = document.getElementById('cs-no-agency');
        var agencyNoticeEl = document.getElementById('cs-agency-notice-text');
        var offerInput = document.getElementById('cs-offer-input');
        var bossInput = document.getElementById('cs-boss-input');
        var step5BackBtn = document.getElementById('cs-step5-back');
        var form = document.getElementById('client-sub-form');
        var submitBtn = document.getElementById('cs-pay-submit');
        var submitLbl = document.getElementById('cs-pay-submit-label');

        var state = {
            step: 1,
            operator: '',
            phone: '',
            offer: null,
            agencyId: 0,
            agencyName: '',
            price: 0,
            usedAgencyStep: false
        };

        function formatFcfa(n) {
            return new Intl.NumberFormat('fr-FR').format(n || 0) + ' FCFA';
        }

        function goToStep(n) {
            state.step = n;
            steps.forEach(function (el) {
                el.classList.toggle('active', parseInt(el.getAttribute('data-cs-step'), 10) === n);
            });
            pills.forEach(function (pill, idx) {
                pill.classList.remove('active', 'done');
                if (idx + 1 < n) pill.classList.add('done');
                if (idx + 1 === n) pill.classList.add('active');
            });
            if (n === 2) refreshPhoneCheck();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function refreshPhoneCheck() {
            return updatePhoneOperatorFeedback({
                phoneInput: phoneInput,
                offerOperator: state.operator,
                opConfig: opConfig,
                detectedEl: detectedEl,
                errorBoxEl: errorBoxEl,
                errorTextEl: errorTextEl,
                strictCiFormat: true
            });
        }

        function renderOffersForOperator() {
            if (!offerListEl) return;
            offerListEl.innerHTML = '';
            var pill = document.getElementById('cs-step3-summary-pill');
            if (pill) pill.textContent = state.operator + ' • ' + state.phone;

            var filtered = offers.filter(function (o) {
                return o.operator === state.operator;
            });
            if (!filtered.length) {
                var empty = document.createElement('div');
                empty.className = 'p-card p-empty';
                empty.innerHTML = '<span class="material-symbols-outlined">inventory_2</span><strong>Aucune offre active pour ce réseau</strong>';
                offerListEl.appendChild(empty);
                return;
            }

            filtered.forEach(function (o) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'p-offer-card';
                if (state.offer && state.offer.id === o.id) btn.classList.add('selected');

                var info = document.createElement('div');
                info.className = 'p-offer-info';
                var tp = document.createElement('span');
                tp.className = 'p-offer-type';
                tp.textContent = o.type || 'pass';
                var title = document.createElement('strong');
                title.textContent = o.name;
                info.appendChild(tp);
                info.appendChild(title);
                if (o.description) {
                    var desc = document.createElement('small');
                    desc.textContent = o.description;
                    info.appendChild(desc);
                }

                var price = document.createElement('span');
                price.className = 'p-offer-price';
                price.textContent = formatFcfa(o.price);

                btn.appendChild(info);
                btn.appendChild(price);
                btn.addEventListener('click', function () {
                    selectOffer(o);
                });
                offerListEl.appendChild(btn);
            });
        }

        function fillSummaryAndGoStep5() {
            if (offerInput) offerInput.value = String(state.offer.id);
            if (bossInput) bossInput.value = String(state.agencyId);
            document.getElementById('cs-sum-op').textContent = state.operator;
            document.getElementById('cs-sum-phone').textContent = state.phone;
            document.getElementById('cs-sum-offer').textContent = state.offer.name;
            document.getElementById('cs-sum-agency').textContent = state.agencyName;
            document.getElementById('cs-sum-price').textContent = formatFcfa(state.price);
            if (submitLbl) submitLbl.textContent = 'Payer ' + formatFcfa(state.price);
            goToStep(5);
        }

        function selectOffer(offer) {
            state.offer = offer;
            if (isSponsored && offer.sponsor_capable) {
                // Éventualité A : Agence du parrain capable -> sauter l'étape Agence
                state.usedAgencyStep = false;
                state.agencyId = parseInt(bossInput.getAttribute('value') || '0', 10) || parseInt(bossInput.value || '0', 10);
                state.agencyName = offer.sponsor_agency_name || sponsorAgency;
                state.price = offer.price;
                fillSummaryAndGoStep5();
                return;
            }

            // Éventualité B (agence parrain incapable) ou C (client non parrainé)
            state.usedAgencyStep = true;
            if (agencyNoticeEl) {
                agencyNoticeEl.textContent = isSponsored
                    ? 'Votre agence habituelle (' + (offer.sponsor_agency_name || sponsorAgency) + ') est momentanément indisponible (' + (offer.sponsor_reason || 'rupture de solde') + '). Choisissez une agence disponible :'
                    : 'Choisissez une agence disponible pour traiter votre souscription :';
            }
            if (agencyListEl) {
                agencyListEl.innerHTML = '';
                var agencies = offer.capable_agencies || [];
                if (noAgencyEl) noAgencyEl.hidden = agencies.length > 0;
                agencies.forEach(function (ag) {
                    var card = document.createElement('button');
                    card.type = 'button';
                    card.className = 'c-agency-card';

                    var meta = document.createElement('div');
                    meta.className = 'c-agency-meta';
                    var st = document.createElement('strong');
                    st.textContent = ag.agency_name;
                    var sm = document.createElement('small');
                    sm.textContent = (ag.city ? ag.city + ' · ' : '') + 'Disponible immédiatement';
                    meta.appendChild(st);
                    meta.appendChild(sm);

                    var pr = document.createElement('strong');
                    pr.style.color = 'var(--p-accent-dark)';
                    pr.textContent = formatFcfa(ag.sale_price) + ' →';

                    card.appendChild(meta);
                    card.appendChild(pr);
                    card.addEventListener('click', function () {
                        state.agencyId = ag.boss_id;
                        state.agencyName = ag.agency_name;
                        state.price = ag.sale_price;
                        fillSummaryAndGoStep5();
                    });
                    agencyListEl.appendChild(card);
                });
            }
            goToStep(4);
        }

        wizard.querySelectorAll('[data-cs-op]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.disabled) return;
                state.operator = btn.getAttribute('data-cs-op') || '';
                wizard.querySelectorAll('[data-cs-op]').forEach(function (b) {
                    b.classList.toggle('selected', b === btn);
                });
                var badge = document.getElementById('cs-op-badge');
                if (badge) badge.textContent = state.operator;
                goToStep(2);
                if (phoneInput) setTimeout(function () { phoneInput.focus(); }, 150);
            });
        });

        wizard.querySelectorAll('[data-cs-back]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                goToStep(parseInt(btn.getAttribute('data-cs-back'), 10));
            });
        });

        if (step5BackBtn) {
            step5BackBtn.addEventListener('click', function () {
                goToStep(state.usedAgencyStep ? 4 : 3);
            });
        }

        if (phoneInput) {
            phoneInput.addEventListener('input', refreshPhoneCheck);
            phoneInput.addEventListener('change', refreshPhoneCheck);
        }

        if (step2NextBtn) {
            step2NextBtn.addEventListener('click', function () {
                var res = refreshPhoneCheck();
                if (!res.validFormat) {
                    window.showPartnerToast('Saisissez un numéro ivoirien valide (10 chiffres).');
                    if (phoneInput) phoneInput.focus();
                    return;
                }
                if (res.mismatch) {
                    var opLabel = (opConfig[res.canonicalOp] && opConfig[res.canonicalOp].label) || res.canonicalOp;
                    window.showPartnerToast('Ce numéro ne correspond pas à l’opérateur ' + opLabel + '.');
                    if (phoneInput) phoneInput.focus();
                    return;
                }
                state.phone = '+225' + extractCiLocalDigits(res.raw);
                if (preselectOfferId > 0) {
                    var pre = offers.find(function (o) { return o.id === preselectOfferId && o.operator === state.operator; });
                    if (pre) {
                        preselectOfferId = 0;
                        selectOffer(pre);
                        return;
                    }
                }
                renderOffersForOperator();
                goToStep(3);
            });
        }

        if (form && submitBtn) {
            form.addEventListener('submit', function () {
                submitBtn.disabled = true;
                if (submitLbl) submitLbl.textContent = 'Paiement en cours...';
            });
        }

        // Preselect operator if passed via URL (?operator=MTN or ?offer_id=...)
        if (preselectOp) {
            var opBtn = wizard.querySelector('[data-cs-op="' + preselectOp + '"]');
            if (opBtn && !opBtn.disabled) {
                opBtn.click();
            }
        }
    }

    function initTxWizard(wizard) {
        var opConfig = parseOperatorConfig(wizard);
        var steps = Array.from(wizard.querySelectorAll('.p-wizard-step'));
        var pills = Array.from(wizard.querySelectorAll('.p-step-pill'));
        var opInput = document.getElementById('tx-operator-input');
        var offerInput = document.getElementById('tx-offer-input');
        var phoneInput = document.getElementById('tx-phone-input');
        var detectedEl = document.getElementById('tx-phone-detected');
        var errorBoxEl = document.getElementById('tx-phone-op-error');
        var errorTextEl = document.getElementById('tx-phone-op-error-text');
        var nextPhoneBtn = document.getElementById('tx-step2-next');
        var form = document.getElementById('tx-wizard-form');
        var submitBtn = document.getElementById('tx-submit-btn');

        var state = {
            step: 1,
            operator: '',
            phone: '',
            offerId: '',
            offerName: '',
            offerPrice: 0
        };

        var rate = parseFloat(wizard.getAttribute('data-comm-rate') || '0');
        var fixed = parseInt(wizard.getAttribute('data-comm-fixed') || '0', 10);

        function formatFcfa(num) {
            return new Intl.NumberFormat('fr-FR').format(num) + ' FCFA';
        }

        function refreshPhoneValidation() {
            return updatePhoneOperatorFeedback({
                phoneInput: phoneInput,
                offerOperator: state.operator,
                opConfig: opConfig,
                detectedEl: detectedEl,
                errorBoxEl: errorBoxEl,
                errorTextEl: errorTextEl
            });
        }

        function goToStep(n) {
            state.step = n;
            steps.forEach(function (el, idx) {
                el.classList.toggle('active', idx + 1 === n);
            });
            pills.forEach(function (el, idx) {
                el.classList.remove('active', 'done');
                if (idx + 1 < n) el.classList.add('done');
                if (idx + 1 === n) el.classList.add('active');
            });
            if (n === 2) {
                refreshPhoneValidation();
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        wizard.querySelectorAll('[data-operator-btn]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.disabled) return;
                state.operator = btn.getAttribute('data-operator-btn');
                if (opInput) opInput.value = state.operator;

                wizard.querySelectorAll('[data-operator-btn]').forEach(function (b) {
                    b.classList.toggle('selected', b === btn);
                });

                var badge = document.getElementById('tx-selected-op-label');
                if (badge) badge.textContent = state.operator;

                var offerCount = 0;
                wizard.querySelectorAll('[data-offer-card]').forEach(function (card) {
                    var matches = card.getAttribute('data-operator') === state.operator;
                    card.style.display = matches ? 'flex' : 'none';
                    card.classList.remove('selected');
                    if (matches) offerCount++;
                });

                var emptyOffers = document.getElementById('tx-no-offers');
                if (emptyOffers) emptyOffers.hidden = offerCount > 0;
                goToStep(2);
                if (phoneInput) {
                    setTimeout(function () { phoneInput.focus(); }, 180);
                }
            });
        });

        wizard.querySelectorAll('[data-offer-card]').forEach(function (card) {
            card.addEventListener('click', function () {
                state.offerId = card.getAttribute('data-offer-id');
                state.offerName = card.getAttribute('data-offer-name');
                state.offerPrice = parseInt(card.getAttribute('data-offer-price') || '0', 10);
                if (offerInput) offerInput.value = state.offerId;

                wizard.querySelectorAll('[data-offer-card]').forEach(function (c) {
                    c.classList.toggle('selected', c === card);
                });

                document.getElementById('sum-operator').textContent = state.operator;
                document.getElementById('sum-offer').textContent = state.offerName;
                document.getElementById('sum-phone').textContent = state.phone;
                document.getElementById('sum-amount').textContent = formatFcfa(state.offerPrice);
                var estComm = fixed + Math.round((state.offerPrice * rate) / 100);
                var commEl = document.getElementById('sum-commission');
                if (commEl) commEl.textContent = formatFcfa(estComm);

                goToStep(4);
            });
        });

        wizard.querySelectorAll('[data-prev-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = parseInt(btn.getAttribute('data-prev-step'), 10);
                goToStep(target);
            });
        });

        if (phoneInput) {
            phoneInput.addEventListener('input', refreshPhoneValidation);
            phoneInput.addEventListener('change', refreshPhoneValidation);
        }

        wizard.querySelectorAll('[data-quick-phone]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                if (phoneInput) {
                    phoneInput.value = chip.getAttribute('data-quick-phone');
                    phoneInput.dispatchEvent(new Event('input'));
                }
            });
        });

        var contactsBtn = document.getElementById('tx-contacts-btn');
        var sheet = document.getElementById('tx-contacts-sheet');
        if (contactsBtn) {
            contactsBtn.addEventListener('click', async function () {
                if ('contacts' in navigator && 'ContactsManager' in window) {
                    try {
                        var selected = await navigator.contacts.select(['name', 'tel'], { multiple: false });
                        if (selected && selected.length && selected[0].tel && selected[0].tel.length) {
                            var num = String(selected[0].tel[0]).replace(/[^\d+]/g, '');
                            if (phoneInput) {
                                phoneInput.value = num;
                                refreshPhoneValidation();
                            }
                            return;
                        }
                    } catch (err) {
                        // Fallback to in-app client sheet
                    }
                }
                if (sheet) sheet.hidden = false;
            });
        }

        if (sheet) {
            sheet.querySelectorAll('[data-close-sheet]').forEach(function (el) {
                el.addEventListener('click', function () { sheet.hidden = true; });
            });
            sheet.querySelectorAll('[data-pick-contact]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (phoneInput) {
                        phoneInput.value = btn.getAttribute('data-pick-contact');
                        refreshPhoneValidation();
                    }
                    sheet.hidden = true;
                });
            });
        }

        function validateStep2AndAlert() {
            var res = refreshPhoneValidation();
            if (!res.validFormat) {
                window.showPartnerToast('Entrez un numéro valide (8 à 15 chiffres)');
                if (phoneInput) phoneInput.focus();
                return null;
            }
            if (res.mismatch) {
                var opLabel = (opConfig[res.canonicalOp] && opConfig[res.canonicalOp].label) || res.canonicalOp;
                window.showPartnerToast('Ce numéro ne correspond pas à l’opérateur ' + opLabel + '.');
                if (phoneInput) phoneInput.focus();
                return null;
            }
            return res;
        }

        if (nextPhoneBtn) {
            nextPhoneBtn.addEventListener('click', function () {
                var res = validateStep2AndAlert();
                if (!res) return;
                state.phone = res.raw;
                if (phoneInput) phoneInput.value = res.raw;

                var phoneBanner = document.getElementById('tx-step3-phone-pill');
                if (phoneBanner) {
                    phoneBanner.textContent = state.operator + ' • Numéro vérifié : ' + state.phone;
                }
                goToStep(3);
            });
        }

        if (form && submitBtn) {
            form.addEventListener('submit', function (e) {
                var res = validateStep2AndAlert();
                if (!res) {
                    e.preventDefault();
                    goToStep(2);
                    return;
                }
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="material-symbols-outlined">hourglass_top</span> Validation en cours...';
            });
        }
    }
})();
