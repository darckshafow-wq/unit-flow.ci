<?php partenaireLayoutStart('Ma Caisse', 'cash'); ?>

<section class="p-hero-card">
    <div class="p-hero-greeting" style="margin-bottom:10px">
        <div>
            <small>Montant collecté à reverser au Boss</small>
            <h1 style="font-size:30px;margin-top:4px"><?= formatMoney($amount) ?></h1>
        </div>
        <span class="p-kpi-icon" style="background:rgba(255,255,255,0.16);color:#fff;width:46px;height:46px;border-radius:14px">
            <span class="material-symbols-outlined" style="font-size:24px">account_balance_wallet</span>
        </span>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;font-size:13px;color:rgba(255,255,255,0.86);font-weight:600">
        <span><?= (int)$count ?> transaction(s) réussie(s) non reversée(s)</span>
        <span><?= $amount > 0 ? 'À reverser' : 'À jour' ?></span>
    </div>
</section>

<?php if (!empty($pendingClosure)): ?>
    <div class="p-alert p-alert-warning">
        <span class="material-symbols-outlined">hourglass_top</span>
        <div>
            Demande de clôture de <strong><?= formatMoney($pendingClosure['amount_collected']) ?></strong> envoyée le <?= formatDate($pendingClosure['created_at']) ?> — en attente de validation par votre Boss.
        </div>
    </div>
<?php elseif ($amount > 0): ?>
    <div class="p-card">
        <p style="margin:0 0 12px;font-size:13.5px;color:var(--p-text-secondary)">
            Reversez votre recette à votre Agence (en espèces ou par transfert), puis soumettez la clôture pour validation.
        </p>
        <form method="post" onsubmit="return confirm('Confirmer la demande de validation de <?= e(formatMoney($amount)) ?> auprès de votre Agence ?');">
            <?= csrf_field() ?>
            <?= idempotency_field() ?>
            <div class="p-field">
                <label for="cash-remit-method">Mode de reversement</label>
                <select id="cash-remit-method" name="remit_method" class="p-select" required>
                    <option value="Espèces">Espèces</option>
                    <option value="Wave">Transfert Wave</option>
                    <option value="Orange Money">Transfert Orange Money</option>
                    <option value="MTN MoMo">Transfert MTN MoMo</option>
                    <option value="Moov Money">Transfert Moov Money</option>
                    <option value="Virement">Virement bancaire</option>
                </select>
            </div>
            <button type="submit" class="p-btn p-btn-accent">
                <span class="material-symbols-outlined">task_alt</span>
                Demander la validation (<?= formatMoney($amount) ?>)
            </button>
        </form>
    </div>
<?php else: ?>
    <div class="p-alert p-alert-success">
        <span class="material-symbols-outlined">verified</span>
        <div>Votre caisse est à jour. Aucun montant en attente de reversement.</div>
    </div>
<?php endif; ?>

<div class="p-section-head">
    <h2>Historique des caisses</h2>
</div>

<?php if (!$history): ?>
    <div class="p-card p-empty">
        <span class="material-symbols-outlined">point_of_sale</span>
        <strong>Aucun reversement enregistré</strong>
        <span>Vos clôtures de caisse apparaîtront ici dès votre première demande de validation.</span>
    </div>
<?php else: ?>
    <div class="p-list">
        <?php foreach ($history as $row):
            $cStatus = (string)$row['status'];
            $isLate = stripos((string)($row['notes'] ?? ''), 'retard') !== false;
        ?>
            <div class="p-card" style="margin-bottom:0">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px">
                    <strong style="font-size:17px;color:var(--p-primary)"><?= formatMoney($row['amount_collected']) ?></strong>
                    <span class="p-badge p-badge-<?= e($isLate && $cStatus !== 'validated' ? 'failed' : $cStatus) ?>">
                        <?= e($isLate && $cStatus !== 'validated' ? 'En retard' : partnerStatusLabel($cStatus)) ?>
                    </span>
                </div>
                <div style="display:grid;gap:4px;font-size:12.5px;color:var(--p-text-secondary)">
                    <div><strong>Transactions :</strong> <?= (int)$row['total_transactions'] ?> vente(s)</div>
                    <div><strong>Période :</strong> <?= formatDate($row['period_start']) ?> → <?= formatDate($row['period_end']) ?></div>
                    <?php if (!empty($row['validated_at'])): ?>
                        <div style="color:var(--p-accent-dark)"><strong>Validée le :</strong> <?= formatDate($row['validated_at']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($row['notes'])): ?>
                        <div><strong>Note du Boss :</strong> <?= e($row['notes']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php partenaireLayoutEnd(); ?>
