<?php
require_once 'config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Не авторизован']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id = (int)$data['id'];
$type = $data['type'];

if ($type === 'post') {
    $stmt = $pdo->prepare("UPDATE posts SET likes = likes + 1 WHERE id = ?");
    $stmt->execute([$id]);
    
    $stmt = $pdo->prepare("SELECT likes FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    $likes = $stmt->fetchColumn();
} else {
    $stmt = $pdo->prepare("UPDATE comments SET likes = likes + 1 WHERE id = ?");
    $stmt->execute([$id]);
    
    $stmt = $pdo->prepare("SELECT likes FROM comments WHERE id = ?");
    $stmt->execute([$id]);
    $likes = $stmt->fetchColumn();
}

echo json_encode(['likes' => $likes]);
?>