<?php
require_once 'includes/Auth.php';

$auth = Auth::getInstance();
$auth->logout();

header('Location: /views/login.php');
exit();