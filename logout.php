<?php
require __DIR__ . '/bootstrap.php';
requirePost();
$_SESSION = array();
session_destroy();
redirect('auth.php');
