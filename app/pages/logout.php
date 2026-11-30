<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('home');
csrf_check();
$_SESSION = [];
session_destroy();
redirect('login');
