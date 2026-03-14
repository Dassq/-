<?php
require_once 'config/db.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 5;
$offset = ($page - 1) * $per_page;

$total_stmt = $pdo->query("SELECT COUNT(*) FROM posts");
$total_posts = $total_stmt->fetchColumn();
$total_pages = ceil($total_posts / $per_page);

$stmt = $pdo->prepare("
    SELECT p.*, u.username, 
           LEFT(p.content, 200) as preview 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $per_page, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

include 'includes/header.php';
?>

<h1>Последние статьи</h1>

<div class="posts">
    <?php foreach($posts as $post): ?>
        <article class="post-card">
            <h2>
                <a href="post.php?id=<?php echo $post['id']; ?>">
                    <?php echo htmlspecialchars($post['title']); ?>
                </a>
            </h2>
            
            <div class="post-meta">
                <span>Автор: <?php echo htmlspecialchars($post['username']); ?></span>
                <span>Дата: <?php echo date('d.m.Y', strtotime($post['created_at'])); ?></span>
            </div>
            
            <?php if($post['image']): ?>
                <img src="<?php echo htmlspecialchars($post['image']); ?>" alt="Post image" class="post-image">
            <?php endif; ?>
            
            <p class="post-preview">
                <?php echo htmlspecialchars($post['preview']); ?>...
            </p>
            
            <a href="post.php?id=<?php echo $post['id']; ?>" class="read-more">Читать далее</a>
        </article>
    <?php endforeach; ?>
</div>

<?php if($total_pages > 1): ?>
    <div class="pagination">
        <?php if($page > 1): ?>
            <a href="?page=<?php echo $page-1; ?>" class="page-link">Предыдущая</a>
        <?php endif; ?>
        
        <?php for($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
        
        <?php if($page < $total_pages): ?>
            <a href="?page=<?php echo $page+1; ?>" class="page-link">Следующая</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>