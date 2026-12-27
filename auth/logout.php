<?php
require_once __DIR__ . '/../api/session.php';
$_SESSION = [];
session_destroy();
header('Location: ../auth/login.php', true, 303);
exit;
