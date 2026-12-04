<?php
require_once __DIR__ . '/../../../app/bootstrap.php';
require_once __DIR__ . '/../../../app/controllers/BossController.php';
Auth::requireRole(ROLE_BOSS);
(new BossController())->partnerDetail();
