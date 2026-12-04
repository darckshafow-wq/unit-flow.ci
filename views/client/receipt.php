<?php
require_once __DIR__ . '/layout.php';
$statusLabel = clientTransactionStatusLabel($transaction);
$dateLabel = formatDate($transaction['executed_at'] ?: $transaction['created_at']);
$isDownload = !empty($_GET['download']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu <?= e($transaction['reference']) ?> - UnitFlow CI</title>
    <style>
        body { font-family: Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #F4F7FA; color: #0F172A; margin: 0; padding: 24px 16px; }
        .receipt-box { max-width: 520px; margin: 0 auto; background: #FFFFFF; border-radius: 16px; padding: 24px; box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08); border: 1px solid #E2E8F0; }
        .head { display: flex; align-items: center; justify-content: space-between; border-bottom: 1px dashed #CBD5E1; padding-bottom: 14px; margin-bottom: 16px; }
        .brand strong { font-size: 18px; color: #0B2239; display: block; }
        .brand small { color: #64748B; font-size: 12px; }
        .status { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 800; background: #DCFCE7; color: #166534; }
        .amount { text-align: center; padding: 14px 0; margin-bottom: 16px; background: #F8FAFC; border-radius: 12px; }
        .amount small { display: block; font-size: 12px; color: #64748B; font-weight: 700; text-transform: uppercase; }
        .amount strong { font-size: 28px; color: #0B2239; }
        .row { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid #F1F5F9; font-size: 13.5px; }
        .row span { color: #64748B; }
        .row strong { text-align: right; color: #0F172A; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
        .btn { flex: 1; min-width: 140px; text-align: center; padding: 11px 14px; border-radius: 10px; font-weight: 700; font-size: 13.5px; text-decoration: none; cursor: pointer; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0B2239; }
        .btn-primary { background: #16A34A; border-color: #16A34A; color: #FFFFFF; }
        @media print { .actions { display: none; } body { background: #FFFFFF; padding: 0; } .receipt-box { box-shadow: none; border: 0; } }
    </style>
</head>
<body>
<div class="receipt-box">
    <div class="head">
        <div class="brand">
            <strong>UnitFlow CI</strong>
            <small>Reçu officiel de souscription</small>
        </div>
        <span class="status"><?= e($statusLabel) ?></span>
    </div>

    <div class="amount">
        <small>Montant</small>
        <strong><?= formatMoney($transaction['amount']) ?></strong>
    </div>

    <div class="row"><span>Référence</span><strong><?= e($transaction['reference']) ?></strong></div>
    <div class="row"><span>Client</span><strong><?= e($client['name'] ?? '-') ?></strong></div>
    <div class="row"><span>Numéro rechargé</span><strong><?= e($transaction['client_phone']) ?></strong></div>
    <div class="row"><span>Opérateur</span><strong><?= e($transaction['operator'] ?? '-') ?></strong></div>
    <div class="row"><span>Offre</span><strong><?= e($transaction['offer_name'] ?? '-') ?></strong></div>
    <div class="row"><span>Agence</span><strong><?= e($agencyInfo['agency_name'] ?? 'Plateforme') ?></strong></div>
    <div class="row"><span>Moyen de paiement</span><strong><?= e($transaction['payment_method'] ?? '-') ?></strong></div>
    <?php if (!empty($transaction['payment_reference'])): ?>
        <div class="row"><span>Réf. paiement</span><strong><?= e($transaction['payment_reference']) ?></strong></div>
    <?php endif; ?>
    <?php if (!empty($transaction['refund_reference'])): ?>
        <div class="row"><span>Réf. remboursement</span><strong><?= e($transaction['refund_reference']) ?></strong></div>
    <?php endif; ?>
    <div class="row"><span>Date</span><strong><?= e($dateLabel) ?></strong></div>

    <?php if (!$isDownload): ?>
        <div class="actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimer / PDF</button>
            <a href="/client/recu.php?id=<?= (int)$transaction['id'] ?>&amp;download=1" class="btn">Télécharger (.html)</a>
            <a href="/client/recu.php?id=<?= (int)$transaction['id'] ?>&amp;format=txt" class="btn">Télécharger (.txt)</a>
            <a href="/client/transaction-detail.php?id=<?= (int)$transaction['id'] ?>" class="btn">Retour</a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
