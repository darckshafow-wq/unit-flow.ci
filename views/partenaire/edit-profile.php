<?php partenaireLayoutStart('Modifier Profil', 'profile', '/partenaire/profil.php'); ?>

<div class="p-card">
    <h2 style="margin:0 0 14px;font-size:17px;font-weight:800;color:var(--p-primary)">Informations personnelles</h2>
    <form method="post" action="/partenaire/modifier-profil.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="info">

        <div class="p-field">
            <label for="prof-name">Nom complet</label>
            <input type="text" id="prof-name" name="name" class="p-input" required maxlength="100" value="<?= e($partner['name'] ?? '') ?>">
        </div>

        <div class="p-field">
            <label for="prof-phone">Téléphone</label>
            <input type="tel" id="prof-phone" name="phone" class="p-input" inputmode="tel" maxlength="20" placeholder="0700000000" value="<?= e($partner['phone'] ?? '') ?>">
        </div>

        <div class="p-field">
            <label for="prof-email">E-mail (géré par le Boss)</label>
            <input type="email" id="prof-email" class="p-input" value="<?= e($partner['email'] ?? '') ?>" disabled style="background:var(--p-surface-muted);color:var(--p-text-muted)">
        </div>

        <button type="submit" class="p-btn p-btn-accent">
            <span class="material-symbols-outlined">save</span>
            Enregistrer les modifications
        </button>
    </form>
</div>

<div class="p-card">
    <h2 style="margin:0 0 14px;font-size:17px;font-weight:800;color:var(--p-primary)">Changer le mot de passe</h2>
    <form method="post" action="/partenaire/modifier-profil.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">

        <div class="p-field">
            <label for="cur-pass">Mot de passe actuel</label>
            <input type="password" id="cur-pass" name="current_password" class="p-input" required autocomplete="current-password">
        </div>

        <div class="p-field">
            <label for="new-pass">Nouveau mot de passe (min. 8 caractères)</label>
            <input type="password" id="new-pass" name="new_password" class="p-input" minlength="8" required autocomplete="new-password">
        </div>

        <div class="p-field">
            <label for="conf-pass">Confirmer le nouveau mot de passe</label>
            <input type="password" id="conf-pass" name="confirm_password" class="p-input" minlength="8" required autocomplete="new-password">
        </div>

        <button type="submit" class="p-btn p-btn-primary">
            <span class="material-symbols-outlined">lock_reset</span>
            Mettre à jour le mot de passe
        </button>
    </form>
</div>

<?php partenaireLayoutEnd(); ?>
