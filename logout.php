<?php
// File: logout.php

require_once 'config/database.php';

// Log activity before destroying session
if (isset($_SESSION['user_id'])) {
    log_activity('User logout', 'users', $_SESSION['user_id'], 'User logged out');
}

// Destroy all session data
session_destroy();

// Redirect to login page
header('Location: index.php');
exit;
?>