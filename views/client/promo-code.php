<?php
clientLayoutStart('Code Promo', 'promo', '/client/profil.php');
$hasPartner = !empty($client['referred_by_partner_id']);
?>

<?php if ($hasPartner): ?>
    <div class="p-hero-card">
        <div style="display:flex;align-items:center;gap:12px">
            <span class="p-kpi-icon green" style="width:48px;height:48px;border-radius:14px;background:rgba(255,255,255,0.16);color:#fff">
                <span class="material-symbols-outlined" style="font-size:26px">verified_user</span>
            </span>
            <div>
                <small style="color:rgba(255,255,255,0.8);font-size:12px">Partenaire actuellement rattaché</small>
                <strong style="display:block;font-size:19px;color:#fff"><?= e($client['partner_name'] ?: 'Partenaire') ?></strong>
                <span style="font-size:13px;color:#BBF7D0;font-weight:700">Code : <?= e($client['partner_promo_code'] ?: '-') ?></span>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="p-alert p-alert-info">
        <span class="material-symbols-outlined">info</span>
        <div>Vous n’êtes rattaché à aucun partenaire pour le moment. Saisissez un code promo ci-dessous si un agent vous l’a partagé.</div>
    </div>
<?php endif; ?>

<div class="p-card">
    <h2 style="margin:0 0 6px;font-size:18px;font-weight:800;color:var(--p-primary)">
        <?= $hasPartner ? 'Changer de code promo' : 'Entrer un code promo' ?>
    </h2>
    <p style="margin:0 0 16px;font-size:13.5px;color:var(--p-text-secondary)">
        En entrant le code promo d’un partenaire, vous accédez aux offres configurées par son agence et il reçoit sa commission sur vos achats.
    </p>

    <form method="post" action="/client/code-promo.php">
        <?= csrf_field() ?>
        <div class="p-field">
            <label for="promo-input">Code promo partenaire</label>
            <input type="text"
                   id="promo-input"
                   name="promo_code"
                   class="p-input p-phone-big"
                   style="text-transform:uppercase;letter-spacing:.1em"
                   required
                   maxlength="30"
                   placeholder="Ex : AWA2026"
                   value="<?= e($prefill !== '' ? $prefill : ($client['partner_promo_code'] ?? '')) ?>">
        </div>
        <button type="submit" class="p-btn p-btn-accent">
            <span class="material-symbols-outlined">check_circle</span>
            Valider le code promo
        </button>
    </form>
</div>

<?php clientLayoutEnd(); ?>
