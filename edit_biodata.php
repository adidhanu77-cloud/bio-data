<?php
require_once __DIR__ . '/config/auth.php';
require_login();
header('Location: create_biodata.php?id=' . (int)($_GET['id'] ?? 0));
exit;
