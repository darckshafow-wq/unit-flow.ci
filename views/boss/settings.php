<?php bossLayoutStart('Paramètres', 'settings'); ?>
<section class="settings-page">
    <header class="settings-heading">
        <div>
            <div class="settings-eyebrow">Administration du compte <span>• Espace Boss</span></div>
            <h1>Paramètres &amp; Configuration</h1>
            <p>Gérez votre profil, votre accès et consultez la configuration disponible pour votre espace.</p>
        </div>
        <button class="settings-save-top" type="submit" form="boss-settings-form">
            <span class="material-symbols-outlined">save</span>Enregistrer les modifications
        </button>
    </header>

    <nav class="settings-tabs" aria-label="Sections des paramètres">
        <a href="#general"><span class="material-symbols-outlined">tune</span>Général</a>
        <a href="#security"><span class="material-symbols-outlined">security</span>Sécurité</a>
        <a href="#access"><span class="material-symbols-outlined">admin_panel_settings</span>Accès</a>
        <a href="#gateways"><span class="material-symbols-outlined">account_balance</span>Passerelles</a>
        <a href="#alerts"><span class="material-symbols-outlined">notifications_active</span>Alertes</a>
    </nav>

    <div class="settings-layout">
        <div class="settings-main">
            <form method="post" id="boss-settings-form" class="settings-panel" autocomplete="on">
                <?=csrf_field()?>
                <input type="hidden" name="settings_section" value="profile">
                <div class="settings-panel-heading" id="general">
                    <span class="settings-icon"><span class="material-symbols-outlined">manage_accounts</span></span>
                    <div><h2>Profil du compte</h2><p>Informations personnelles utilisées pour votre connexion Boss.</p></div>
                </div>
                <div class="settings-fields">
                    <div class="field"><label for="settings-name">Nom complet</label><input id="settings-name" name="name" maxlength="100" value="<?=e($profile['name']??Session::get('user_name'))?>" required autocomplete="name"></div>
                    <div class="field"><label for="settings-email">E-mail / identifiant de connexion</label><input id="settings-email" type="text" name="email" maxlength="150" value="<?=e($profile['email']??'')?>" required autocomplete="username"></div>
                    <div class="field"><label for="settings-phone">Téléphone</label><input id="settings-phone" name="phone" value="<?=e($profile['phone']??'')?>" autocomplete="tel"></div>
                </div>
                <div class="settings-divider"></div>
                <div class="settings-panel-heading" id="security">
                    <span class="settings-icon"><span class="material-symbols-outlined">lock</span></span>
                    <div><h2>Mot de passe</h2><p>Laissez les champs vides pour conserver le mot de passe actuel.</p></div>
                </div>
                <div class="settings-fields">
                    <div class="field"><label for="settings-password">Nouveau mot de passe</label><input id="settings-password" type="password" name="password" minlength="8" autocomplete="new-password" placeholder="8 caractères minimum"></div>
                    <div class="field"><label for="settings-password-confirmation">Confirmer le mot de passe</label><input id="settings-password-confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" placeholder="Saisissez-le à nouveau"></div>
                </div>
                <p class="settings-help">Votre mot de passe est stocké sous forme de hash sécurisé. La double authentification n’est pas encore disponible.</p>
                <div class="settings-form-actions"><button class="settings-save" type="submit"><span class="material-symbols-outlined">save</span>Enregistrer le profil</button></div>
            </form>

            <section class="settings-panel" id="access">
                <div class="settings-panel-heading">
                    <span class="settings-icon"><span class="material-symbols-outlined">groups</span></span>
                    <div><h2>Rôles &amp; accès</h2><p>Les rôles de l’application sont définis par le système.</p></div>
                </div>
                <div class="settings-notice">
                    <span class="material-symbols-outlined">info</span>
                    <div><strong>Gestion personnalisée des rôles indisponible</strong><p>Les rôles actuels sont Boss, Partenaire et Client. La configuration de rôles personnalisés et des permissions détaillées n’est pas encore implémentée.</p></div>
                </div>
            </section>

            <section class="settings-panel" id="gateways">
                <div class="settings-panel-heading">
                    <span class="settings-icon"><span class="material-symbols-outlined">hub</span></span>
                    <div><h2>Passerelles &amp; paiements</h2><p>État des intégrations disponibles dans ce projet.</p></div>
                </div>
                <div class="settings-empty">
                    <span class="material-symbols-outlined">cloud_off</span>
                    <div><strong>Aucune passerelle connectée</strong><p>Les moyens de paiement enregistrés sur les transactions sont informatifs. Les API Orange Money, Wave et opérateurs ne sont pas encore configurées.</p></div>
                </div>
            </section>
        </div>

        <aside class="settings-side">
            <section class="settings-panel subscription-panel">
                <div class="settings-panel-heading">
                    <span class="settings-icon"><span class="material-symbols-outlined">workspace_premium</span></span>
                    <div><h2>Abonnement SaaS</h2><p>État actuel de votre formule.</p></div>
                </div>
                <?php if (!$subscription): ?>
                    <div class="settings-subscription-empty"><span class="material-symbols-outlined">event_busy</span><strong>Aucun abonnement actif</strong><p>Aucun abonnement actif n’est configuré pour ce compte.</p></div>
                <?php else: ?>
                    <div class="subscription-plan"><span>FORMULE ACTUELLE</span><strong><?=e($subscription['name'])?></strong><small class="subscription-status"><?=e($subscription['status'])?></small></div>
                    <dl class="subscription-details">
                        <div><dt>Début</dt><dd><?=e(formatDate($subscription['starts_at']))?></dd></div>
                        <div><dt>Expiration</dt><dd><?=e(formatDate($subscription['ends_at']))?></dd></div>
                    </dl>
                <?php endif; ?>
                <p class="settings-muted-note">La gestion et le renouvellement des abonnements ne sont pas disponibles depuis cette page.</p>
            </section>

            <section class="settings-panel" id="alerts">
                <div class="settings-panel-heading">
                    <span class="settings-icon"><span class="material-symbols-outlined">notifications_active</span></span>
                    <div><h2>Notifications &amp; alertes</h2><p>Canaux de notification du compte.</p></div>
                </div>
                <div class="settings-notice">
                    <span class="material-symbols-outlined">notifications_paused</span>
                    <div><strong>Canaux non configurés</strong><p>Les notifications par SMS, e-mail, push et webhook ne sont pas activées. Les alertes visibles dans le dashboard restent accessibles dans l’application.</p></div>
                </div>
            </section>

            <section class="settings-environment">
                <span class="material-symbols-outlined">info</span>
                <div><strong>Configuration de la plateforme</strong><p>Devise, fuseau horaire et clés d’intégration sont gérés par la configuration serveur. Ils ne sont pas modifiables depuis l’interface Boss.</p></div>
            </section>
        </aside>
    </div>
</section>
<?php bossLayoutEnd(); ?>
