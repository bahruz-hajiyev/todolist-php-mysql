<?php
declare(strict_types=1);
$pageTitle  = $pageTitle ?? 'Task Manager';
$activePage = $activePage ?? 'dashboard';
$flash      = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — To-Do List Manager</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <div class="brand">
        <h1>To-Do List Manager</h1>
        <p>PHP 8 + MySQL Relational Task Management System</p>
      </div>
      <nav class="main-nav" aria-label="Main Navigation">
        <a href="index.php" class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="analytics.php" class="nav-link <?= $activePage === 'analytics' ? 'active' : '' ?>">Analytics &amp; Charts</a>
        <a href="print_summary.php" class="nav-link <?= $activePage === 'print' ? 'active' : '' ?>">Printable Summary</a>
        <a href="task_form.php" class="nav-link nav-cta <?= $activePage === 'form' ? 'active' : '' ?>">+ New Task</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <?php if ($flash !== null): ?>
      <div class="alert alert-<?= e($flash['type']) ?>" role="status">
        <span><?= e($flash['message']) ?></span>
      </div>
    <?php endif; ?>
