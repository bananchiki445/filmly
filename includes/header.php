<?php
// Переменные страницы: $pageTitle, $bodyClass (необязательно), $active (nav)
$pageTitle = isset($pageTitle) ? $pageTitle : 'FILMLY';
$bodyClass = isset($bodyClass) ? $bodyClass : '';
$active    = isset($active) ? $active : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?> — FILMLY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?php echo e($bodyClass); ?>">
<div class="topline"></div>

<?php if (is_logged()): ?>
<header class="site-header">
    <div class="wrap header-row">
        <a class="logo" href="catalog.php">FILMLY</a>
        <nav class="nav">
            <a href="catalog.php" class="<?php echo $active === 'catalog' ? 'active' : ''; ?>">Каталог</a>
            <a href="favorites.php" class="<?php echo $active === 'favorites' ? 'active' : ''; ?>">Избранное</a>
            <a href="movie_form.php" class="<?php echo $active === 'add' ? 'active' : ''; ?>">Добавить</a>
        </nav>
        <div class="user-box">
            <span class="welcome">Добро пожаловать, <b><?php echo e(isset($_SESSION['username']) ? $_SESSION['username'] : ''); ?></b></span>
            <a class="btn btn-ghost btn-sm" href="logout.php">Выйти</a>
        </div>
    </div>
</header>
<?php endif; ?>

<main class="wrap main">
<?php $flash = get_flash(); if ($flash): ?>
    <div class="alert alert-<?php echo e($flash['type']); ?>"><?php echo e($flash['msg']); ?></div>
<?php endif; ?>
