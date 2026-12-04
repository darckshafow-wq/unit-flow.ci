<?php
clientLayoutStart('Aide & Support', 'support', '/client/profil.php');
?>

<div class="p-hero-card">
    <small>Assistance Client</small>
    <h1 style="margin:4px 0 8px;font-size:21px;color:#fff">Comment pouvons-nous vous aider ?</h1>
    <p style="margin:0;font-size:13.5px;color:rgba(255,255,255,0.86)">
        Suivi de souscription, remboursement ou contact rapide avec notre équipe et votre agence.
    </p>
</div>

<div class="p-card">
    <h2 style="margin:0 0 12px;font-size:16px;font-weight:800;color:var(--p-primary)">Contacter le support</h2>
    <div style="display:grid;gap:10px">
        <a href="https://wa.me/2250700000000?text=<?= rawurlencode('Bonjour Support UnitFlow CI, j’ai besoin d’aide sur mon compte client (' . ($client['phone'] ?? '') . ').') ?>"
           target="_blank" rel="noopener" class="p-btn p-btn-whatsapp">
            <span class="material-symbols-outlined">chat</span>
            Discuter sur WhatsApp
        </a>
        <a href="mailto:support@unitflow.ci" class="p-btn p-btn-secondary">
            <span class="material-symbols-outlined">mail</span>
            support@unitflow.ci
        </a>
        <?php if (!empty($client['partner_phone']) || !empty($client['agency_phone'])): ?>
            <a href="tel:<?= e($client['partner_phone'] ?: $client['agency_phone']) ?>" class="p-btn p-btn-secondary">
                <span class="material-symbols-outlined">call</span>
                Appeler mon parrain / agence (<?= e($client['partner_phone'] ?: $client['agency_phone']) ?>)
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="p-card">
    <h2 style="margin:0 0 12px;font-size:16px;font-weight:800;color:var(--p-primary)">Signaler un problème sur un achat</h2>
    <?php if (empty($recentTransactions)): ?>
        <p style="margin:0;font-size:13px;color:var(--p-text-secondary)">
            Vous n’avez pas encore de transaction récente à signaler. Utilisez WhatsApp ou l’e-mail ci-dessus pour toute question.
        </p>
    <?php else: ?>
        <form method="post" action="/client/aide.php">
            <?= csrf_field() ?>
            <div class="p-field">
                <label for="sup-tx">Transaction concernée</label>
                <select id="sup-tx" name="transaction_id" class="p-select" required>
                    <option value="">Sélectionner une transaction...</option>
                    <?php foreach ($recentTransactions as $rtx): ?>
                        <option value="<?= (int)$rtx['id'] ?>">
                            <?= e($rtx['reference'] . ' — ' . ($rtx['offer_name'] ?? 'Forfait') . ' (' . formatMoney($rtx['amount']) . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="p-field">
                <label for="sup-cat">Motif</label>
                <select id="sup-cat" name="category" class="p-select" required>
                    <option value="">Choisir un motif...</option>
                    <option value="not_received">Forfait non reçu après paiement</option>
                    <option value="payment_problem">Problème de paiement / remboursement</option>
                    <option value="wrong_number">Erreur de numéro</option>
                    <option value="other">Autre demande</option>
                </select>
            </div>
            <div class="p-field">
                <label for="sup-msg">Votre message</label>
                <textarea id="sup-msg" name="message" class="p-input" rows="3" maxlength="1000" required placeholder="Décrivez brièvement le souci rencontré..."></textarea>
            </div>
            <button type="submit" class="p-btn p-btn-primary">
                <span class="material-symbols-outlined">send</span>
                Envoyer ma demande
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (!empty($reports)): ?>
    <div class="p-card">
        <h2 style="margin:0 0 12px;font-size:16px;font-weight:800;color:var(--p-primary)">Mes demandes récentes</h2>
        <div class="p-list">
            <?php
            $rStatus = ['open' => 'Reçu', 'in_review' => 'En cours', 'resolved' => 'Résolu', 'rejected' => 'Clôturé'];
            foreach ($reports as $rep):
            ?>
                <a href="/client/transaction-detail.php?id=<?= (int)$rep['transaction_id'] ?>" class="p-tx-card">
                    <div class="p-tx-info">
                        <strong><?= e($rep['reference']) ?> · <?= e($rep['offer_name'] ?? 'Forfait') ?></strong>
                        <span><?= e(mb_strimwidth((string)$rep['message'], 0, 70, '…')) ?></span>
                        <small><?= formatDate($rep['updated_at']) ?></small>
                    </div>
                    <span class="p-badge p-badge-<?= $rep['status'] === 'resolved' ? 'success' : 'pending' ?>">
                        <?= e($rStatus[$rep['status']] ?? $rep['status']) ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="p-card">
    <h2 style="margin:0 0 12px;font-size:16px;font-weight:800;color:var(--p-primary)">Questions fréquentes</h2>
    <div style="display:grid;gap:10px">
        <details class="c-faq-item">
            <summary>Que faire si mon numéro est refusé pour l’opérateur choisi ? <span class="material-symbols-outlined">expand_more</span></summary>
            <p>Vérifiez le préfixe (MTN : 05, 04, 45… ; Orange : 07, 08, 47… ; Moov : 01, 02, 03…) ou sélectionnez l’opérateur qui correspond réellement au numéro.</p>
        </details>
        <details class="c-faq-item">
            <summary>Mon agence habituelle est en rupture de solde après paiement, vais-je repayer ? <span class="material-symbols-outlined">expand_more</span></summary>
            <p>Non ! Votre paiement reste acquis. Le système vous propose immédiatement les autres agences disponibles pour activer votre forfait sans repayer, ou vous permet de demander un remboursement.</p>
        </details>
        <details class="c-faq-item">
            <summary>Que se passe-t-il si la souscription échoue après mon paiement Mobile Money ? <span class="material-symbols-outlined">expand_more</span></summary>
            <p>La transaction passe en « Échoué après paiement », le remboursement est lancé automatiquement et vous recevez une notification dès que le statut final passe à « Remboursé ».</p>
        </details>
    </div>
</div>

<?php clientLayoutEnd(); ?>
