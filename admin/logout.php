<?php
require_once __DIR__ . '/../includes/functions.php';
unset($_SESSION['aid']);
session_regenerate_id(true);
redirect(BASE_URL . '/admin/login.php');
