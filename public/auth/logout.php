<?php
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/helpers/functions.php';
Session::start();
Auth::logout();
redirect('/auth/login.php');
