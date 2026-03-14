<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /blog/login.php');
    exit;
}

if (isset($_GET['delete'])) {
    $comment_id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->execute([$comment_id]);
    header('Location: comments.php?msg=deleted');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    if (!empty($_POST['selected_comments'])) {
        $comments_to_delete = implode(',', array_map('intval', $_POST['selected_comments']));
        $pdo->exec("DELETE FROM comments WHERE id IN ($comments_to_delete)");
        header('Location: comments.php?msg=mass_deleted');
        exit;
    }
}

$stmt = $pdo->query("
    SELECT c.*, 
           u.username, u.email,
           p.title as post_title, p.id as post_id
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    JOIN posts p ON c.post_id = p.id 
    ORDER BY c.created_at DESC
");
$comments = $stmt->fetchAll();

$stats = [
    'total' => count($comments),
    'today' => $pdo->query("SELECT COUNT(*) FROM comments WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    'week' => $pdo->query("SELECT COUNT(*) FROM comments WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn()
];

include '../includes/header.php';
?>

<link rel="stylesheet" href="admin.css">

<h1>Управление комментариями</h1>

<div class="stats-grid">
    <div class="stat-card">
        <h3>Всего комментариев</h3>
        <p class="stat-number"><?php echo $stats['total']; ?></p>
    </div>
    <div class="stat-card">
        <h3>За сегодня</h3>
        <p class="stat-number"><?php echo $stats['today']; ?></p>
    </div>
    <div class="stat-card">
        <h3>За неделю</h3>
        <p class="stat-number"><?php echo $stats['week']; ?></p>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?php 
        if($_GET['msg'] == 'deleted') echo 'Комментарий успешно удален';
        if($_GET['msg'] == 'mass_deleted') echo 'Выбранные комментарии удалены';
        ?>
    </div>
<?php endif; ?>

<form method="POST" id="commentsForm">
    <div class="admin-actions">
        <button type="button" onclick="deselectAll()" class="btn btn-secondary">Снять выделение</button>
        <button type="submit" name="delete_selected" class="btn btn-danger" onclick="return confirm('Удалить выбранные комментарии?')">
            Удалить выбранные
        </button>
    </div>

    <div id="visibleCount" class="visible-count">Показано: <?php echo count($comments); ?></div>

    <div class="admin-table">
        <table>
            <thead>
                <tr>
                    <th width="30"><input type="checkbox" id="selectAll" onclick="toggleAll(this)"></th>
                    <th>ID</th>
                    <th>Комментарий</th>
                    <th>Автор</th>
                    <th>Пост</th>
                    <th>Дата</th>
                    <th>Лайки</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($comments as $comment): ?>
                <tr>
                    <td>
                        <input type="checkbox" name="selected_comments[]" value="<?php echo $comment['id']; ?>" class="comment-checkbox">
                    </td>
                    <td><?php echo $comment['id']; ?></td>
                    <td>
                        <div class="comment-preview">
                            <?php echo htmlspecialchars(substr($comment['content'], 0, 100)); ?>
                            <?php if(strlen($comment['content']) > 100): ?>...<?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                        <br>
                        <small><?php echo htmlspecialchars($comment['email']); ?></small>
                    </td>
                    <td>
                        <a href="../post.php?id=<?php echo $comment['post_id']; ?>" target="_blank">
                            <?php echo htmlspecialchars(substr($comment['post_title'], 0, 30)); ?>
                            <?php if(strlen($comment['post_title']) > 30): ?>...<?php endif; ?>
                        </a>
                    </td>
                    <td>
                        <?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?>
                        <br>
                        <small><?php echo time_ago($comment['created_at']); ?></small>
                    </td>
                    <td><?php echo $comment['likes']; ?></td>
                    <td>
                        <a href="?delete=<?php echo $comment['id']; ?>" 
                           class="btn-small btn-danger" 
                           onclick="return confirm('Удалить этот комментарий?')">
                            Удалить
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</form>

<div id="commentModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h2>Просмотр комментария</h2>
        
        <div id="commentDetails" class="comment-details">
        </div>
        
        <div class="modal-actions">
            <button onclick="deleteCurrentComment()" class="btn btn-danger">Удалить</button>
            <button onclick="closeModal()" class="btn btn-secondary">Закрыть</button>
        </div>
    </div>
</div>

<div class="filters">
    <h3>Быстрые фильтры:</h3>
    <div class="filter-buttons">
        <button onclick="filterComments('all')" class="btn-filter">Все</button>
        <button onclick="filterComments('today')" class="btn-filter">Сегодня</button>
        <button onclick="filterComments('week')" class="btn-filter">Последняя неделя</button>
        <button onclick="filterComments('month')" class="btn-filter">Последний месяц</button>
    </div>
</div>

<div class="search-box">
    <input type="text" id="searchInput" placeholder="Поиск по комментариям..." onkeyup="searchComments()">
</div>

<script src="admin.js"></script>

<?php
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'только что';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' ' . plural($mins, 'минута', 'минуты', 'минут') . ' назад';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' ' . plural($hours, 'час', 'часа', 'часов') . ' назад';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return $days . ' ' . plural($days, 'день', 'дня', 'дней') . ' назад';
    } else {
        return date('d.m.Y', $time);
    }
}

function plural($n, $form1, $form2, $form5) {
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) return $form5;
    if ($n1 > 1 && $n1 < 5) return $form2;
    if ($n1 == 1) return $form1;
    return $form5;
}

include '../includes/footer.php';
?>