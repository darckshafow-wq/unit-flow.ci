<?php partenaireLayoutStart('Créer un Client', 'clients', '/partenaire/mes-clients.php'); ?>

<div class="p-card">
    <h2 style="margin:0 0 6px;font-size:18px;font-weight:800;color:var(--p-primary)">Inscrire un nouveau client</h2>
    <p style="margin:0 0 18px;font-size:13.5px;color:var(--p-text-secondary)">
        Ce client sera automatiquement rattaché à votre code promo partenaire.
    </p>

    <form method="post" action="/partenaire/creer-client.php">
        <?= csrf_field() ?>
        <div class="p-field">
            <label for="client-name">Nom complet</label>
            <input type="text"
                   id="client-name"
                   name="name"
                   class="p-input"
                   required
                   maxlength="100"
                   placeholder="Ex : Kouadio Jean"
                   value="<?= e($name ?? '') ?>">
        </div>

        <div class="p-field">
            <label for="client-phone">Numéro de téléphone</label>
            <input type="tel"
                   id="client-phone"
                   name="phone"
                   class="p-input"
                   inputmode="tel"
                   required
                   placeholder="Ex : 0701020304"
                   value="<?= e($phone ?? '') ?>">
        </div>

        <div class="p-field">
            <label for="client-email">Adresse e-mail (facultatif)</label>
            <input type="email"
                   id="client-email"
                   name="email"
                   class="p-input"
                   maxlength="150"
                   placeholder="client@exemple.ci"
                   value="<?= e(isset($email) && !str_ends_with((string)$email, '@client.local') ? $email : '') ?>">
        </div>

        <div style="display:grid;gap:10px;margin-top:18px">
            <button type="submit" class="p-btn p-btn-accent">
                <span class="material-symbols-outlined">person_add</span>
                Enregistrer le client
            </button>
            <a href="/partenaire/mes-clients.php" class="p-btn p-btn-secondary">
                Annuler
            </a>
        </div>
    </form>
</div>

<?php partenaireLayoutEnd(); ?>
