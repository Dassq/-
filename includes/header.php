<?php
require_once __DIR__ . '/../config/db.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Многопользовательский блог</title>
    <link rel="stylesheet" href="/blog/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="/blog/index.php" class="logo">Блог</a>
                <ul class="nav-menu">
                    <li><a href="/blog/index.php">Главная</a></li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li><a href="/blog/logout.php">Выйти (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                        <?php if($_SESSION['role'] === 'admin'): ?>
                            <li><a href="/blog/admin/">Админ-панель</a></li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li><a href="/blog/register.php">Регистрация</a></li>
                        <li><a href="/blog/login.php">Вход</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>
    <main class="container">