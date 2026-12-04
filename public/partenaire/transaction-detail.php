<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/controllers/PartnerController.php';
Auth::requireRole(ROLE_PARTENAIRE);
(new PartnerController())->transactionDetail();
