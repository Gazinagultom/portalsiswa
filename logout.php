<?php
require_once 'config.php';

// Clear all session data
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: index.php');
exit();