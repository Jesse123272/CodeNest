<?php
// logout.php
session_start();
// Destroy all session data
session_unset();
session_destroy();
// Redirect to landing page (index.php)
header('Location: index.php');
exit;
