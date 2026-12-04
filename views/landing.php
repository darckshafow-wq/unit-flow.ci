<?php
/** @var array $plans */
/** @var bool $isLoggedIn */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0B2239">
    <title>UnitFlow CI — Digitalisez vos transferts d’unités et souscriptions</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Caveat:wght@700&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
    <link rel="stylesheet" href="/assets/css/landing.css">
</head>
<body>

<header class="uf-hero-wrap" id="accueil">
    <svg class="uf-hero-skyline" viewBox="0 0 600 420" preserveAspectRatio="xMaxYMax slice" aria-hidden="true">
        <path d="M120 420V250h46v170zM180 420V190h52v230zM248 420V220h44v200zM310 420V140h34l32 280zM410 420c18-120 55-230 95-295 40 65 72 175 88 295zM395 420L505 90l95 330z" fill="#93C5FD"/>
    </svg>

    <div class="uf-container">
        <nav class="uf-nav" aria-label="Navigation principale">
            <a href="/" class="uf-logo">
                <span class="uf-logo-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <path d="M6 5v8a6 6 0 0 0 12 0V5" stroke="#fff" stroke-width="3.2" stroke-linecap="round"/>
                        <circle cx="18" cy="5" r="2.2" fill="#0B2239"/>
                    </svg>
                </span>
                <span class="uf-logo-text">
                    <strong>UnitFlow <span>CI</span></strong>
                    <small>Transferts • Abonnements • Croissance</small>
                </span>
            </a>

            <div class="uf-nav-links">
                <a href="#accueil" class="active">Accueil</a>
                <a href="#fonctionnalites">Fonctionnalités</a>
                <a href="#tarifs">Tarifs</a>
                <a href="#partenaires">Partenaires</a>
                <a href="#faq">FAQ</a>
                <a href="#contact">Contact</a>
            </div>

            <div class="uf-nav-actions">
                <?php if (!empty($isLoggedIn)): ?>
                    <a href="/auth/login.php" class="uf-btn-pill uf-btn-green">
                        <span class="material-symbols-outlined" style="font-size:18px">dashboard</span>
                        Mon espace →
                    </a>
                <?php else: ?>
                    <a href="/auth/login.php" class="uf-btn-pill uf-btn-ghost">
                        <span class="material-symbols-outlined" style="font-size:18px">person</span>
                        Se connecter
                    </a>
                    <a href="/auth/register.php" class="uf-btn-pill uf-btn-green">
                        Commencer gratuitement →
                    </a>
                <?php endif; ?>
            </div>

            <button type="button" class="uf-hamburger" id="uf-menu-btn" aria-label="Ouvrir le menu" aria-expanded="false">
                <span class="material-symbols-outlined">menu</span>
            </button>
        </nav>

        <div class="uf-mobile-menu" id="uf-mobile-menu" hidden>
            <a href="#accueil">Accueil</a>
            <a href="#fonctionnalites">Fonctionnalités</a>
            <a href="#tarifs">Tarifs</a>
            <a href="#partenaires">Partenaires</a>
            <a href="#faq">FAQ</a>
            <a href="#contact">Contact</a>
            <a href="/auth/login.php">Se connecter</a>
            <a href="/client/login.php">Espace Client</a>
            <a href="/auth/register.php" class="uf-btn-pill uf-btn-green">Commencer gratuitement →</a>
        </div>

        <div class="uf-hero-grid">
            <div class="uf-hero-copy">
                <div class="uf-ci-pill">
                    <span class="uf-ci-flag" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span>Côte d’Ivoire • Solution 100% locale</span>
                </div>

                <h1>
                    Digitalisez vos
                    <span>transferts d’unités</span>
                    et souscriptions
                </h1>

                <p>Gérez facilement vos partenaires sans codes USSD.</p>

                <div class="uf-hero-ctas">
                    <a href="/auth/register.php" class="uf-btn-pill uf-btn-green">
                        <span class="material-symbols-outlined" style="font-size:20px">rocket_launch</span>
                        Commencer gratuitement →
                    </a>
                    <a href="#tarifs" class="uf-btn-pill uf-btn-ghost">
                        <span class="material-symbols-outlined" style="font-size:20px">bar_chart</span>
                        Voir les tarifs
                    </a>
                </div>

                <div class="uf-hero-trust-inline">
                    <span class="uf-op-chip mtn">MTN</span>
                    <span class="uf-op-chip orange">orange</span>
                    <span class="uf-op-chip moov">Moov Africa</span>
                    <span style="display:inline-flex;align-items:center;gap:6px">
                        <span class="material-symbols-outlined" style="color:#22C55E;font-size:19px">verified_user</span>
                        Paiements sécurisés
                    </span>
                </div>
            </div>

            <div class="uf-mockups" aria-label="Aperçu de l'application mobile et web">
                <!-- Phone Mockup -->
                <div class="uf-phone-frame">
                    <div class="uf-phone-screen">
                        <div class="uf-phone-notch"></div>
                        <div class="uf-phone-head">
                            <span>UnitFlow <strong style="color:var(--uf-green)">CI</strong></span>
                            <span class="material-symbols-outlined" style="font-size:16px">notifications</span>
                        </div>
                        <div class="uf-phone-wallet">
                            <div>
                                <small>Solde disponible</small>
                                <strong>245 000 FCFA</strong>
                            </div>
                            <span class="uf-phone-plus">+</span>
                        </div>
                        <div class="uf-phone-actions">
                            <div class="uf-phone-act">
                                <span class="material-symbols-outlined">send</span>
                                Transférer des unités
                            </div>
                            <div class="uf-phone-act">
                                <span class="material-symbols-outlined">smartphone</span>
                                Souscrire un forfait
                            </div>
                            <div class="uf-phone-act">
                                <span class="material-symbols-outlined">groups</span>
                                Gérer partenaires
                            </div>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:10px;font-weight:800;margin-bottom:6px;color:var(--uf-navy)">
                            <span>Activités récentes</span>
                            <span style="color:var(--uf-green)">Voir tout →</span>
                        </div>
                        <div class="uf-phone-list">
                            <div class="uf-phone-tx">
                                <div>
                                    <strong>Transfert MTN</strong>
                                    <small>Aujourd’hui • 14:32</small>
                                </div>
                                <span style="color:var(--uf-green)">+5 000 FCFA</span>
                            </div>
                            <div class="uf-phone-tx">
                                <div>
                                    <strong>Souscription forfait</strong>
                                    <small>Aujourd’hui • 14:20</small>
                                </div>
                                <span style="color:#EA580C">-2 000 FCFA</span>
                            </div>
                            <div class="uf-phone-tx">
                                <div>
                                    <strong>Transfert Orange</strong>
                                    <small>Aujourd’hui • 13:50</small>
                                </div>
                                <span style="color:var(--uf-green)">+10 000 FCFA</span>
                            </div>
                        </div>
                        <div class="uf-phone-bottom">
                            <div class="on"><span class="material-symbols-outlined">home</span>Accueil</div>
                            <div><span class="material-symbols-outlined">receipt_long</span>Activités</div>
                            <div><span class="material-symbols-outlined">groups</span>Partenaires</div>
                            <div><span class="material-symbols-outlined">person</span>Profil</div>
                        </div>
                    </div>
                </div>

                <!-- Desktop Dashboard Mockup -->
                <div class="uf-laptop-frame">
                    <div class="uf-laptop-screen">
                        <div class="uf-laptop-side">
                            <div class="brand">UnitFlow <span style="color:var(--uf-green-bright)">CI</span></div>
                            <div class="item active">Tableau de bord</div>
                            <div class="item">Transferts</div>
                            <div class="item">Souscriptions</div>
                            <div class="item">Partenaires</div>
                            <div class="item">Rapports</div>
                            <div class="item">Paramètres</div>
                            <div style="margin-top:auto;font-size:8.5px;color:rgba(255,255,255,0.65)">
                                Support 24/7<br>+225 27 20 00 00
                            </div>
                        </div>
                        <div class="uf-laptop-body">
                            <div style="display:flex;justify-content:space-between;align-items:center">
                                <strong style="font-size:13px;color:var(--uf-navy)">Tableau de bord</strong>
                                <span style="font-size:9px;background:#fff;padding:3px 8px;border-radius:6px;border:1px solid #E2E8F0">7 derniers jours</span>
                            </div>
                            <div class="uf-laptop-kpis">
                                <div class="uf-laptop-kpi">
                                    <strong>12 580</strong>
                                    <small>Transferts</small>
                                </div>
                                <div class="uf-laptop-kpi">
                                    <strong>8 450</strong>
                                    <small>Souscriptions</small>
                                </div>
                                <div class="uf-laptop-kpi">
                                    <strong>4 320</strong>
                                    <small>Partenaires</small>
                                </div>
                                <div class="uf-laptop-kpi">
                                    <strong>1 250 000</strong>
                                    <small>FCFA volume</small>
                                </div>
                            </div>
                            <div class="uf-laptop-charts">
                                <div class="uf-laptop-panel">
                                    <h4>Évolution des transactions</h4>
                                    <svg viewBox="0 0 180 78" width="100%" height="78" aria-hidden="true">
                                        <path d="M5 64 L32 54 L58 58 L86 42 L114 38 L142 22 L172 16" fill="none" stroke="#16A34A" stroke-width="3" stroke-linecap="round"/>
                                        <path d="M5 64 L32 54 L58 58 L86 42 L114 38 L142 22 L172 16 L172 74 L5 74 Z" fill="rgba(22,163,74,0.14)"/>
                                    </svg>
                                </div>
                                <div class="uf-laptop-panel">
                                    <h4>Répartition</h4>
                                    <svg viewBox="0 0 90 78" width="100%" height="78" aria-hidden="true">
                                        <circle cx="34" cy="39" r="22" fill="none" stroke="#FFCC00" stroke-width="10" stroke-dasharray="62 140"/>
                                        <circle cx="34" cy="39" r="22" fill="none" stroke="#FF7900" stroke-width="10" stroke-dasharray="48 140" stroke-dashoffset="-62"/>
                                        <circle cx="34" cy="39" r="22" fill="none" stroke="#0066CC" stroke-width="10" stroke-dasharray="30 140" stroke-dashoffset="-110"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <svg class="uf-hero-curve" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,12 Q720,66 1440,12 L1440,60 L0,60 Z" fill="#F4F7FA"/>
    </svg>
</header>

<section class="uf-highlights-wrap">
    <div class="uf-container">
        <div class="uf-highlights-row">
            <div class="uf-highlights-grid">
                <article class="uf-highlight-card">
                    <span class="uf-highlight-icon"><span class="material-symbols-outlined">bolt</span></span>
                    <div>
                        <strong>Rapidité</strong>
                        <span>Vos opérations en quelques secondes</span>
                    </div>
                </article>
                <article class="uf-highlight-card">
                    <span class="uf-highlight-icon"><span class="material-symbols-outlined">verified_user</span></span>
                    <div>
                        <strong>Sécurité renforcée</strong>
                        <span>Des transactions 100% sécurisées</span>
                    </div>
                </article>
                <article class="uf-highlight-card">
                    <span class="uf-highlight-icon"><span class="material-symbols-outlined">trending_up</span></span>
                    <div>
                        <strong>Gestion simplifiée</strong>
                        <span>Une interface intuitive et performante</span>
                    </div>
                </article>
                <article class="uf-highlight-card">
                    <span class="uf-highlight-icon"><span class="material-symbols-outlined">support_agent</span></span>
                    <div>
                        <strong>Support local</strong>
                        <span>Une équipe à votre écoute en Côte d’Ivoire</span>
                    </div>
                </article>
            </div>

            <div class="uf-script-tagline">
                Ensemble, digitalisons<br>la <span>Côte d’Ivoire</span>
            </div>
        </div>
    </div>
</section>

<div class="uf-container">
    <section class="uf-operators-card" aria-label="Nos opérateurs partenaires">
        <h2>Nos opérateurs partenaires</h2>
        <div class="uf-operators-list">
            <span class="uf-op-badge-lg uf-op-pill-mtn">MTN</span>
            <span class="uf-op-badge-lg uf-op-pill-orange">orange™</span>
            <span class="uf-op-badge-lg uf-op-pill-moov">Moov Africa</span>
            <span class="uf-op-pill-sec">
                <span class="material-symbols-outlined" style="color:var(--uf-green)">verified_user</span>
                Paiements sécurisés
            </span>
        </div>
    </section>
</div>

<section class="uf-section" id="fonctionnalites">
    <div class="uf-container">
        <div class="uf-section-head">
            <span class="uf-eyebrow">Une solution tout-en-un</span>
            <h2>Une solution tout-en-un pour votre activité</h2>
            <p>Transférez des unités, gérez vos abonnements, vos partenaires terrain et vos clients en toute simplicité.</p>
        </div>

        <div class="uf-roles-grid">
            <article class="uf-role-card">
                <span class="uf-highlight-icon"><span class="material-symbols-outlined">account_balance</span></span>
                <h3>Espace Boss / Agence</h3>
                <p style="margin:0;color:var(--uf-muted);font-size:14px">Pilotez votre Compte Général et votre réseau en temps réel.</p>
                <ul>
                    <li>Gestion du Compte Général & recharges</li>
                    <li>Plafonds journaliers et mensuels par partenaire</li>
                    <li>Validation des caisses et suivi des commissions</li>
                </ul>
            </article>

            <article class="uf-role-card" id="partenaires">
                <span class="uf-highlight-icon"><span class="material-symbols-outlined">handshake</span></span>
                <h3>Application Partenaire</h3>
                <p style="margin:0;color:var(--uf-muted);font-size:14px">Pensée pour les agents terrain, rapide même en plein soleil.</p>
                <ul>
                    <li>Vente guidée en 4 étapes (MTN, Orange, Moov)</li>
                    <li>Suivi du plafond, caisse « À reverser » & commissions</li>
                    <li>Code promo unique et QR code de parrainage</li>
                </ul>
            </article>

            <article class="uf-role-card">
                <span class="uf-highlight-icon"><span class="material-symbols-outlined">smartphone</span></span>
                <h3>Portail Client Self-Service</h3>
                <p style="margin:0;color:var(--uf-muted);font-size:14px">Permettez à vos clients d’acheter directement en ligne.</p>
                <ul>
                    <li>Catalogue par opérateur (Data, Voix, Unités)</li>
                    <li>Paiement Wave, Orange Money, MTN & Moov</li>
                    <li>Rattachement automatique via code promo / QR</li>
                </ul>
            </article>
        </div>
    </div>
</section>

<section class="uf-section" id="tarifs">
    <div class="uf-container">
        <div class="uf-section-head">
            <span class="uf-eyebrow">Tarifs transparents</span>
            <h2>Choisissez le plan adapté à votre réseau</h2>
            <p>Démarrez gratuitement puis évoluez à votre rythme selon le nombre de partenaires et votre volume mensuel.</p>
        </div>

        <div class="uf-plans-grid">
            <?php foreach ($plans as $plan):
                $isPro = ($plan['code'] ?? '') === 'pro';
                $priceMonthly = (int)($plan['price_monthly'] ?? 0);
                $maxPartners = (int)($plan['max_partners'] ?? 0);
                $maxTx = (int)($plan['max_transactions_month'] ?? 0);
                $hasClient = !empty($plan['has_client_platform']);
            ?>
                <article class="uf-plan-card<?= $isPro ? ' popular' : '' ?>">
                    <div>
                        <?php if ($isPro): ?><span class="uf-plan-badge">Recommandé</span><?php endif; ?>
                        <h3><?= e($plan['name']) ?></h3>
                        <div class="uf-plan-price">
                            <?= number_format($priceMonthly, 0, ',', ' ') ?> <small>FCFA / mois</small>
                        </div>
                        <ul class="uf-plan-features">
                            <li>
                                <span class="material-symbols-outlined">check_circle</span>
                                <?= $maxPartners === 0 ? 'Partenaires illimités' : $maxPartners . ' partenaire(s) max' ?>
                            </li>
                            <li>
                                <span class="material-symbols-outlined">check_circle</span>
                                <?= $maxTx === 0 ? 'Transactions illimitées' : number_format($maxTx, 0, ',', ' ') . ' ventes / mois' ?>
                            </li>
                            <li>
                                <span class="material-symbols-outlined">check_circle</span>
                                Plafonds, caisse & commissions
                            </li>
                            <li>
                                <span class="material-symbols-outlined"><?= $hasClient ? 'check_circle' : 'remove_circle_outline' ?></span>
                                <?= $hasClient ? 'Plateforme Client incluse' : 'Ventes via Partenaires' ?>
                            </li>
                        </ul>
                    </div>
                    <a href="/auth/register.php" class="uf-btn-pill <?= $isPro ? 'uf-btn-green' : 'uf-btn-ghost' ?>" style="<?= $isPro ? '' : 'color:var(--uf-navy);border-color:var(--uf-border);background:#F8FAFC' ?>">
                        Commencer gratuitement
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="uf-section" id="faq">
    <div class="uf-container">
        <div class="uf-section-head">
            <span class="uf-eyebrow">Questions fréquentes</span>
            <h2>Tout savoir sur UnitFlow CI</h2>
        </div>

        <div class="uf-faq-list">
            <details class="uf-faq-item" open>
                <summary>Comment fonctionne UnitFlow CI sans codes USSD ?<span class="material-symbols-outlined">expand_more</span></summary>
                <p>Le Boss approvisionne son Compte Général et fixe les plafonds de ses partenaires. Les partenaires vendent depuis l’application mobile en quelques clics et la plateforme exécute automatiquement l’envoi.</p>
            </details>
            <details class="uf-faq-item">
                <summary>Quels opérateurs sont supportés en Côte d’Ivoire ?<span class="material-symbols-outlined">expand_more</span></summary>
                <p>MTN Côte d’Ivoire, Orange Côte d’Ivoire et Moov Africa CI sont pris en charge pour les pass internet, forfaits voix, mixtes et unités.</p>
            </details>
            <details class="uf-faq-item">
                <summary>Comment mes partenaires attirent-ils des clients ?<span class="material-symbols-outlined">expand_more</span></summary>
                <p>Chaque partenaire dispose d’un code promo unique et d’un QR code personnel. Les clients inscrits via ce code génèrent des commissions automatiques.</p>
            </details>
        </div>
    </div>
</section>

<footer class="uf-footer" id="contact">
    <div class="uf-container">
        <div class="uf-footer-grid">
            <div>
                <a href="/" class="uf-logo" style="margin-bottom:12px">
                    <span class="uf-logo-mark" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                            <path d="M6 5v8a6 6 0 0 0 12 0V5" stroke="#fff" stroke-width="3.2" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <span class="uf-logo-text">
                        <strong>UnitFlow <span>CI</span></strong>
                        <small>Ensemble, digitalisons la Côte d’Ivoire</small>
                    </span>
                </a>
                <p style="margin:0;font-size:13.5px;max-width:340px">
                    Plateforme SaaS de gestion de transferts d’unités, pass internet et réseaux de partenaires en Côte d’Ivoire.
                </p>
            </div>
            <div>
                <h4>Accès rapides</h4>
                <ul>
                    <li><a href="/auth/login.php">Connexion (Boss / Partenaire / Admin)</a></li>
                    <li><a href="/auth/register.php">Créer un compte Boss gratuit</a></li>
                    <li><a href="/client/login.php">Connexion Client</a></li>
                    <li><a href="/client/register.php">Inscription Client</a></li>
                </ul>
            </div>
            <div>
                <h4>Support Côte d’Ivoire</h4>
                <ul>
                    <li>Abidjan, Plateau — Côte d’Ivoire</li>
                    <li>Tél : +225 27 20 00 00 00</li>
                    <li>E-mail : support@unitflow.ci</li>
                </ul>
            </div>
        </div>
        <div class="uf-footer-bottom">
            <span>© <?= date('Y') ?> UnitFlow CI. Tous droits réservés.</span>
            <span>MTN • Orange • Moov Africa</span>
        </div>
    </div>
</footer>

<script>
(function () {
    var btn = document.getElementById('uf-menu-btn');
    var menu = document.getElementById('uf-mobile-menu');
    if (!btn || !menu) return;
    btn.addEventListener('click', function () {
        var isHidden = menu.hasAttribute('hidden');
        if (isHidden) {
            menu.removeAttribute('hidden');
            btn.setAttribute('aria-expanded', 'true');
        } else {
            menu.setAttribute('hidden', '');
            btn.setAttribute('aria-expanded', 'false');
        }
    });
    menu.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            menu.setAttribute('hidden', '');
            btn.setAttribute('aria-expanded', 'false');
        });
    });
})();
</script>
</body>
</html>
