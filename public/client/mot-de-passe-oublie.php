<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/controllers/ClientController.php';
(new ClientController())->forgotPassword();
