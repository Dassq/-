<?php
require_once 'config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Не авторизован']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = (int)$_POST['post_id'];
    $content = trim($_POST['content']);
    $user_id = $_SESSION['user_id'];
    
    if (empty($content)) {
        http_response_code(400);
        echo json_encode(['error' => 'Комментарий не может быть пустым']);
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO comments (content, user_id, post_id) VALUES (?, ?, ?)");
    
    if ($stmt->execute([$content, $user_id, $post_id])) {
        $comment_id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("
            SELECT c.*, u.username 
            FROM comments c 
            JOIN users u ON c.user_id = u.id 
            WHERE c.id = ?
        ");
        $stmt->execute([$comment_id]);
        $comment = $stmt->fetch();
        
        echo json_encode([
            'id' => $comment['id'],
            'username' => $comment['username'],
            'content' => nl2br(htmlspecialchars($comment['content'])),
            'created_at' => date('d.m.Y H:i', strtotime($comment['created_at']))
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Ошибка при сохранении комментария']);
    }
}
?>