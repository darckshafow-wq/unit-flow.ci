<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/controllers/ClientController.php';
Auth::requireRole(ROLE_CLIENT);
(new ClientController())->transactionStatusApi();
