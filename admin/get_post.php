<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Доступ запрещен']);
    exit;
}

$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($post_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();
    
    if ($post) {
        header('Content-Type: application/json');
        echo json_encode($post);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Пост не найден']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Не указан ID поста']);
}