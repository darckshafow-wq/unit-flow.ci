<?php
partenaireLayoutStart('Détail Client', 'clients', '/partenaire/mes-clients.php');
$initials = strtoupper(mb_substr(trim((string)$client['name']), 0, 2));
$phoneRaw = (string)($client['phone'] ?? '');
?>

<div class="p-hero-card">
    <div style="display:flex;align-items:center;gap:14px;margin-bottom:14px">
        <span class="p-avatar-lg"><?= e($initials ?: 'CL') ?></span>
        <div style="min-width:0">
            <h1 style="margin:0;font-size:20px;color:#fff"><?= e($client['name']) ?></h1>
            <p style="margin:3px 0 0;color:rgba(255,255,255,0.84);font-size:14px;font-weight:600"><?= e($phoneRaw ?: '-') ?></p>
            <small style="color:rgba(255,255,255,0.7);font-size:12px">Client parrainé depuis le <?= formatDate($client['created_at']) ?></small>
        </div>
    </div>
    <?php if ($phoneRaw !== ''): ?>
        <div class="p-btn-row">
            <a href="tel:<?= e($phoneRaw) ?>" class="p-btn p-btn-secondary p-btn-sm" style="width:100%;background:rgba(255,255,255,0.16);border-color:rgba(255,255,255,0.28);color:#fff">
                <span class="material-symbols-outlined" style="font-size:18px">call</span>
                Appeler
            </a>
            <a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $phoneRaw)) ?>" target="_blank" rel="noopener" class="p-btn p-btn-whatsapp p-btn-sm" style="width:100%">
                <span class="material-symbols-outlined" style="font-size:18px">chat</span>
                WhatsApp
            </a>
        </div>
    <?php endif; ?>
</div>

<section class="p-kpi-grid">
    <div class="p-kpi-card">
        <div class="p-kpi-head">
            <span class="p-kpi-label">Transactions</span>
            <span class="p-kpi-icon"><span class="material-symbols-outlined">receipt_long</span></span>
        </div>
        <div class="p-kpi-value"><?= (int)$stats['count'] ?></div>
        <div class="p-kpi-sub"><?= (int)$stats['success_count'] ?> réussie(s)</div>
    </div>

    <div class="p-kpi-card">
        <div class="p-kpi-head">
            <span class="p-kpi-label">Volume total</span>
            <span class="p-kpi-icon green"><span class="material-symbols-outlined">payments</span></span>
        </div>
        <div class="p-kpi-value"><?= formatMoney($stats['volume']) ?></div>
        <div class="p-kpi-sub">Total encaissé</div>
    </div>
</section>

<?php if ($phoneRaw !== ''): ?>
    <a href="/partenaire/nouvelle-transaction.php?phone=<?= rawurlencode($phoneRaw) ?>" class="p-btn p-btn-accent" style="margin-bottom:14px">
        <span class="material-symbols-outlined">add_circle</span>
        Vendre à <?= e($client['name']) ?>
    </a>
<?php endif; ?>

<div class="p-section-head">
    <h2>Historique du client</h2>
</div>

<?php if (!$transactions): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">receipt_long</span>
        <strong>Aucune transaction pour ce client</strong>
        <span>Réalisez une première vente pour voir son historique ici.</span>
    </div>
<?php else: ?>
    <div class="p-list">
        <?php foreach ($transactions as $tx): ?>
            <?php $opClass = partnerOperatorClass($tx['operator'] ?? ''); ?>
            <a href="/partenaire/transaction-detail.php?id=<?= (int)$tx['id'] ?>" class="p-tx-card">
                <div class="p-tx-left">
                    <span class="p-op-badge <?= e($opClass) ?>"><?= e(substr((string)($tx['operator'] ?? 'OP'), 0, 6)) ?></span>
                    <div class="p-tx-info">
                        <strong><?= e($tx['offer_name'] ?? 'Offre') ?></strong>
                        <span><?= e($tx['reference']) ?></span>
                        <small><?= formatDate($tx['created_at']) ?></small>
                    </div>
                </div>
                <div class="p-tx-right">
                    <span class="p-tx-amount"><?= formatMoney($tx['amount']) ?></span>
                    <span class="p-badge p-badge-<?= e($tx['status']) ?>"><?= e(partnerStatusLabel($tx['status'])) ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php partenaireLayoutEnd(); ?>
