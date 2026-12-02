<?php
require_once 'includes/auth.php';
check_csrf();
$_SESSION = array();
session_destroy();
session_start();
flash('You have been logged out.');
redirect('index.php');
