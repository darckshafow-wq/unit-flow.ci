<?php
bossLayoutStart('Ajouter un partenaire', 'partners');
$availAlloc = max(0, (int)($accountSummary['available_to_allocate'] ?? 0));
$fd = $formData ?? [
    'name' => '', 'email' => '', 'phone' => '', 'promo_code' => '',
    'daily_limit' => '50000', 'monthly_limit' => '500000',
    'commission_rate' => '2', 'commission_fixed_amount' => '0',
];
?>

<div class="partner-page-header">
    <div>
        <div class="partner-breadcrumb" style="margin-bottom:6px"><a href="/boss/partenaires/liste.php">Partenaires</a> <span>›</span> <span>Nouveau partenaire</span></div>
        <h1>Ajouter un partenaire</h1>
        <p>Créez un agent terrain avec son code promo unique, ses commissions et ses plafonds de vente</p>
    </div>
    <a class="btn btn-secondary" href="/boss/partenaires/liste.php">← Retour à la liste</a>
</div>

<section class="float-allocation-summary">
    <div><span>Solde Compte Général</span><strong><?= formatMoney($accountSummary['balance'] ?? 0) ?></strong></div>
    <div><span>Plafonds déjà alloués</span><strong><?= formatMoney($accountSummary['daily_allocated'] ?? 0) ?></strong></div>
    <div class="<?= ((int)($accountSummary['available_to_allocate'] ?? 0) < 0) ? 'is-overallocated' : '' ?>"><span>Disponible à allouer</span><strong><?= formatMoney($accountSummary['available_to_allocate'] ?? 0) ?></strong></div>
    <a href="/boss/compte-general.php">Recharger le compte <span class="material-symbols-outlined">arrow_forward</span></a>
</section>

<form method="post" class="boss-form-card" autocomplete="off">
    <?= csrf_field() ?>

    <div class="boss-form-section-title">
        <span class="material-symbols-outlined">badge</span>
        <span>Identité &amp; accès</span>
    </div>
    <div class="form-grid">
        <div class="field">
            <label for="add-name">Nom complet *</label>
            <input id="add-name" name="name" maxlength="100" required placeholder="Ex : Awa Koné" value="<?= e($fd['name']) ?>">
        </div>
        <div class="field">
            <label for="add-email">Adresse e-mail *</label>
            <input id="add-email" type="email" name="email" maxlength="150" required placeholder="awa@partenaire.ci" value="<?= e($fd['email']) ?>">
        </div>
        <div class="field">
            <label for="add-phone">Téléphone *</label>
            <input id="add-phone" type="tel" name="phone" maxlength="20" required placeholder="0700001001" value="<?= e($fd['phone']) ?>">
        </div>
        <div class="field">
            <label for="add-password">Mot de passe initial (min. 8 car.) *</label>
            <input id="add-password" type="password" name="password" minlength="8" required value="Partenaire@2026">
            <span class="boss-field-hint">Par défaut : Partenaire@2026</span>
        </div>
    </div>

    <div class="boss-form-section-title">
        <span class="material-symbols-outlined">percent</span>
        <span>Parrainage &amp; commissions</span>
    </div>
    <div class="form-grid">
        <div class="field">
            <label for="add-promo">Code promo personnalisé</label>
            <input id="add-promo" name="promo_code" maxlength="30" style="text-transform:uppercase" placeholder="Généré automatiquement si vide" value="<?= e($fd['promo_code']) ?>">
        </div>
        <div class="field">
            <label for="add-rate">Taux de commission (%)</label>
            <input id="add-rate" type="number" name="commission_rate" value="<?= e($fd['commission_rate']) ?>" min="0" max="100" step="0.01" required>
        </div>
        <div class="field">
            <label for="add-fixed">Commission fixe (FCFA)</label>
            <input id="add-fixed" type="number" name="commission_fixed_amount" value="<?= e($fd['commission_fixed_amount']) ?>" min="0" step="1" required>
        </div>
    </div>

    <div class="boss-form-section-title">
        <span class="material-symbols-outlined">speed</span>
        <span>Plafonds de vente initiaux</span>
    </div>
    <div class="form-grid">
        <div class="field">
            <label for="add-daily">Plafond journalier (FCFA) *</label>
            <input id="add-daily" type="number" name="daily_limit" value="<?= e($fd['daily_limit']) ?>" min="0" step="1" data-max-alloc="<?= $availAlloc ?>" required>
            <span class="boss-field-hint">Maximum disponible à allouer : <?= formatMoney($availAlloc) ?></span>
        </div>
        <div class="field">
            <label for="add-monthly">Plafond mensuel (FCFA) *</label>
            <input id="add-monthly" type="number" name="monthly_limit" value="<?= e($fd['monthly_limit']) ?>" min="0" step="1" required>
        </div>
    </div>

    <div class="actions" style="margin-top:24px">
        <button class="btn btn-primary" type="submit">Créer le partenaire</button>
        <a class="btn btn-secondary" href="/boss/partenaires/liste.php">Annuler</a>
    </div>
</form>

<?php bossLayoutEnd(); ?>
