<?php
partenaireLayoutStart('Mon Code Promo & QR', 'promo', '/partenaire/index.php');
$promoCode = (string)($partner['promo_code'] ?? '');
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$shareUrl = $scheme . '://' . $host . '/?promo=' . urlencode($promoCode);
$waText = "Rejoins TransfertPro CI avec mon code promo *" . $promoCode . "* pour tes pass Internet et unités ! " . $shareUrl;
?>

<div class="p-card" style="text-align:center">
    <span style="font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--p-text-muted)">Votre code promo personnel</span>

    <div class="p-promo-box">
        <span class="p-promo-code"><?= e($promoCode !== '' ? $promoCode : '-') ?></span>
        <button type="button"
                class="p-btn p-btn-primary p-btn-sm"
                onclick="copyPartnerText('<?= e($promoCode) ?>', 'Code promo copié !')">
            <span class="material-symbols-outlined" style="font-size:18px">content_copy</span>
            Copier
        </button>
    </div>

    <div class="p-qr-frame" data-qr-text="<?= e($shareUrl) ?>">
        <span style="color:var(--p-text-muted);font-size:13px">Génération du QR Code...</span>
    </div>

    <p style="margin:6px 0 16px;font-size:13px;color:var(--p-text-secondary)">
        Faites scanner ce QR code à vos clients pour les rattacher automatiquement à votre compte.
    </p>

    <div style="display:grid;gap:10px">
        <a class="p-btn p-btn-whatsapp"
           target="_blank"
           rel="noopener"
           href="https://wa.me/?text=<?= rawurlencode($waText) ?>">
            <span class="material-symbols-outlined">share</span>
            Partager sur WhatsApp
        </a>
        <button type="button"
                class="p-btn p-btn-secondary"
                onclick="copyPartnerText('<?= e($shareUrl) ?>', 'Lien de parrainage copié !')">
            <span class="material-symbols-outlined">link</span>
            Copier le lien d’inscription
        </button>
    </div>
</div>

<a href="<?= !empty($clientPlatformEnabled) ? '/partenaire/mes-clients.php' : '#' ?>" class="p-card" style="display:flex;align-items:center;justify-content:space-between;gap:12px">
    <div style="display:flex;align-items:center;gap:12px">
        <span class="p-kpi-icon green" style="width:46px;height:46px;border-radius:12px">
            <span class="material-symbols-outlined" style="font-size:24px">groups</span>
        </span>
        <div>
            <span style="display:block;font-size:12.5px;color:var(--p-text-muted);font-weight:600">Clients parrainés</span>
            <strong style="font-size:22px;font-weight:900;color:var(--p-primary)"><?= (int)$count ?> client(s)</strong>
        </div>
    </div>
    <?php if (!empty($clientPlatformEnabled)): ?>
        <span class="material-symbols-outlined" style="color:var(--p-text-muted)">chevron_right</span>
    <?php endif; ?>
</a>

<?php partenaireLayoutEnd(); ?>
