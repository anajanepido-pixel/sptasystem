<?php
include '../model/db.php';
include '../model/auth.php';
if (isset($_SESSION['user_id'])) logAudit('LOGOUT', 'users', $_SESSION['user_id']);
session_destroy();
header('Location: ../page/index.php?subpage=login');
exit;
