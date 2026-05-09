<?php
// =============================================
// StudySync - Logout
// =============================================
require_once 'config.php';

// Destroy session
$_SESSION = [];
session_destroy();

// Redirect to login with logout flag
header('Location: login.php?logout=1');
exit();
?>
