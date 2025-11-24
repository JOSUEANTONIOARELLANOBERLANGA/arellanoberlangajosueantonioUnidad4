<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'logout', 'Cierre de sesión');
}

session_destroy();
header('Location: login.php');
exit;
