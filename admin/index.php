<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /blog/login.php');
    exit;
}

include '../includes/header.php';
?>

<h1>Админ-панель</h1>

<div class="admin-menu">
    <ul>
        <li><a href="posts.php">Управление постами</a></li>
        <li><a href="comments.php">Управление комментариями</a></li>
    </ul>
</div>

<?php include '../includes/footer.php'; ?>