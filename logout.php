<?php
require_once __DIR__ . '/includes/functions.php';
unset($_SESSION['uid']);
session_regenerate_id(true);
flash('You have been logged out.');
redirect(BASE_URL . '/index.php');
