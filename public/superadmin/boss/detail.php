<?php
require_once __DIR__.'/../../../app/bootstrap.php';
require_once __DIR__.'/../../../app/controllers/SuperAdminController.php';
Auth::requireRole(ROLE_SUPER_ADMIN);
(new SuperAdminController())->bossDetail();
