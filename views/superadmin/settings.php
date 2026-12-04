<?php superAdminLayoutStart('Paramètres plateforme','settings'); ?>
<section class="platform-page">
    <header class="platform-heading"><div><div class="platform-eyebrow">Configuration</div><h1>Paramètres plateforme</h1><p>État de la configuration active. Les secrets ne sont jamais affichés sur cette page.</p></div></header>
    <div class="platform-kpis">
        <article><span>Base de données</span><strong><?=e($databaseStatus)?></strong><small><?=$databaseTables?> tables détectées</small></article>
        <article><span>Environnement</span><strong><?=e($config['env'])?></strong><small>PHP <?=e(PHP_VERSION)?></small></article>
        <article><span>Mode debug</span><strong><?=$config['debug']?'Activé':'Désactivé'?></strong><small>Défini par APP_DEBUG</small></article>
        <article><span>Fuseau horaire</span><strong><?=e($config['timezone'])?></strong><small><?=e($config['locale'])?> · <?=e($config['currency'])?></small></article>
    </div>
    <div class="platform-panel">
        <header class="platform-panel-heading"><div><h2>Configuration publique active</h2><p>Valeurs non sensibles chargées par l’application.</p></div></header>
        <div class="platform-settings-list">
            <div><span>Nom de la plateforme</span><strong><?=e($config['name'])?></strong></div>
            <div><span>URL publique</span><strong><?=e($config['url'])?></strong></div>
            <div><span>Fuseau horaire</span><strong><?=e($config['timezone'])?></strong></div>
            <div><span>Langue / devise</span><strong><?=e($config['locale'])?> / <?=e($config['currency'])?></strong></div>
            <div><span>Configuration des secrets</span><strong>Masquée — fichier .env</strong></div>
        </div>
        <p class="platform-settings-note">Pour modifier le nom, l’URL ou le mode debug, modifiez les variables APP_NAME, APP_URL et APP_DEBUG dans le fichier .env puis rechargez l’application. Les paramètres sensibles ne sont pas modifiables depuis l’interface Web.</p>
    </div>
</section>
<?php superAdminLayoutEnd(); ?>
