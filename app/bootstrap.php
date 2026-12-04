<?php
date_default_timezone_set('Africa/Abidjan');
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/core/Session.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Validator.php';
require_once __DIR__ . '/helpers/functions.php';
require_once __DIR__ . '/helpers/boss.php';

Session::start();
