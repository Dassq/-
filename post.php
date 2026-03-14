<?php
require_once 'config/db.php';

$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT p.*, u.username 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ?
");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    header('HTTP/1.0 404 Not Found');
    include 'includes/header.php';
    echo '<h1>Пост не найден</h1>';
    include 'includes/footer.php';
    exit;
}

$stmt = $pdo->prepare("
    SELECT c.*, u.username 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.post_id = ? 
    ORDER BY c.created_at DESC
");
$stmt->execute([$post_id]);
$comments = $stmt->fetchAll();

include 'includes/header.php';
?>

<article class="full-post">
    <h1><?php echo htmlspecialchars($post['title']); ?></h1>
    
    <div class="post-meta">
        <span>Автор: <?php echo htmlspecialchars($post['username']); ?></span>
        <span>Дата: <?php echo date('d.m.Y H:i', strtotime($post['created_at'])); ?></span>
    </div>
    
    <?php if($post['image']): ?>
        <img src="<?php echo htmlspecialchars($post['image']); ?>" alt="Post image" class="full-post-image">
    <?php endif; ?>
    
    <div class="post-content">
        <?php echo nl2br(htmlspecialchars($post['content'])); ?>
    </div>
    
    <div class="post-actions">
        <button class="like-btn" data-post-id="<?php echo $post['id']; ?>">
            ❤️ <span class="likes-count"><?php echo $post['likes'] ?? 0; ?></span>
        </button>
    </div>
</article>

<section class="comments-section">
    <h2>Комментарии (<?php echo count($comments); ?>)</h2>
    
    <div id="comments-container">
        <?php foreach($comments as $comment): ?>
            <div class="comment" data-comment-id="<?php echo $comment['id']; ?>">
                <div class="comment-meta">
                    <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                    <span><?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?></span>
                </div>
                <p><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                <div class="comment-actions">
                    <button class="comment-like-btn" data-comment-id="<?php echo $comment['id']; ?>">
                        ❤️ <span class="likes-count"><?php echo $comment['likes'] ?? 0; ?></span>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <?php if(isset($_SESSION['user_id'])): ?>
        <form id="comment-form" class="comment-form">
            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
            <div class="form-group">
                <label for="comment">Ваш комментарий:</label>
                <textarea id="comment" name="content" rows="4" required></textarea>
            </div>
            <button type="submit" class="btn">Отправить комментарий</button>
        </form>
    <?php else: ?>
        <p class="login-to-comment">
            <a href="login.php">Войдите</a>, чтобы оставить комментарий
        </p>
    <?php endif; ?>
</section>

<script>
document.getElementById('comment-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    
    try {
        const response = await fetch('add_comment.php', {
            method: 'POST',
            body: formData
        });
        
        if (response.ok) {
            const comment = await response.json();
            
            const commentHtml = `
                <div class="comment" data-comment-id="${comment.id}">
                    <div class="comment-meta">
                        <strong>${comment.username}</strong>
                        <span>${comment.created_at}</span>
                    </div>
                    <p>${comment.content}</p>
                    <div class="comment-actions">
                        <button class="comment-like-btn" data-comment-id="${comment.id}">
                            ❤️ <span class="likes-count">0</span>
                        </button>
                    </div>
                </div>
            `;
            
            document.getElementById('comments-container').insertAdjacentHTML('afterbegin', commentHtml);
            e.target.reset();
        }
    } catch (error) {
        console.error('Error:', error);
    }
});

document.querySelectorAll('.like-btn, .comment-like-btn').forEach(btn => {
    btn.addEventListener('click', async (e) => {
        e.preventDefault();
        
        const isPost = btn.classList.contains('like-btn');
        const id = isPost ? btn.dataset.postId : btn.dataset.commentId;
        const type = isPost ? 'post' : 'comment';
        
        try {
            const response = await fetch('like.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id, type })
            });
            
            if (response.ok) {
                const data = await response.json();
                const likesSpan = btn.querySelector('.likes-count');
                likesSpan.textContent = data.likes;
            }
        } catch (error) {
            console.error('Error:', error);
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>