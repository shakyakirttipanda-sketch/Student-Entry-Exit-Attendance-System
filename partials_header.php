<?php
require_once __DIR__ . '/config.php';
require_login();
$pageTitle = $pageTitle ?? 'Dashboard';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=h($pageTitle)?> | Student Attendance</title><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="app-shell">
<aside class="sidebar"><a class="logo" href="dashboard.php"><span class="brand-mark small-mark">QR</span><span>Campus<span class="logo-sub">Attendance</span></span></a>
<nav>
<a class="<?= $currentPage==='dashboard.php'?'active':''?>" href="dashboard.php">▦ &nbsp; Dashboard</a>
<a class="<?= $currentPage==='students.php'?'active':''?>" href="students.php">♙ &nbsp; Students</a>
<a class="<?= $currentPage==='scanner.php'?'active':''?>" href="scanner.php">▣ &nbsp; QR Scanner</a>
<a class="<?= $currentPage==='attendance.php'?'active':''?>" href="attendance.php">☷ &nbsp; Attendance Logs</a>
</nav><div class="sidebar-bottom"><a href="logout.php">↪ &nbsp; Sign out</a></div></aside>
<main class="main-content"><header class="topbar"><div><div class="eyebrow">STUDENT ENTRY &amp; EXIT</div><h1><?=h($pageTitle)?></h1></div><div class="user-pill">● &nbsp; <?=h($_SESSION['admin_username'] ?? 'Admin')?></div></header>
<?php show_flash(); ?>
