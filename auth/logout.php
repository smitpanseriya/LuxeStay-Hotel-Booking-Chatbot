<?php
require_once '../includes/config.php';
startSecureSession();
session_unset();
session_destroy();
header('Location: ../auth/login.php');
exit;
