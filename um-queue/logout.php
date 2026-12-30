<?php
require 'includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf(); $_SESSION = [];
    setcookie(session_name(), '', time() - 3600, '/'); session_destroy();
}
go('index.php');
