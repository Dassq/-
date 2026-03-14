<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /blog/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
    
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $file_extension;
        $image_path = 'uploads/' . $filename;
        
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
            $error = 'Ошибка при загрузке файла';
        }
    }
    
    try {
        if ($post_id > 0) {
            if ($image_path) {
                $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ?, image = ? WHERE id = ?");
                $stmt->execute([$title, $content, $image_path, $post_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ?");
                $stmt->execute([$title, $content, $post_id]);
            }
            $message = 'Пост успешно обновлен';
        } else {
            $stmt = $pdo->prepare("INSERT INTO posts (title, content, image, user_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $content, $image_path, $_SESSION['user_id']]);
            $message = 'Пост успешно создан';
        }
    } catch (PDOException $e) {
        $error = 'Ошибка базы данных: ' . $e->getMessage();
    }
    
    header('Location: posts.php?msg=' . urlencode($message ?? $error ?? ''));
    exit;
}

$stmt = $pdo->query("
    SELECT p.*, u.username, 
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC
");
$posts = $stmt->fetchAll();

include '../includes/header.php';
?>

<link rel="stylesheet" href="admin.css">

<h1>Управление постами</h1>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-info"><?php echo htmlspecialchars($_GET['msg']); ?></div>
<?php endif; ?>

<div class="admin-actions">
    <button onclick="showPostForm()" class="btn">Добавить новый пост</button>
</div>

<div class="admin-table">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Заголовок</th>
                <th>Автор</th>
                <th>Дата</th>
                <th>Комментарии</th>
                <th>Изображение</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($posts as $post): ?>
            <tr>
                <td><?php echo $post['id']; ?></td>
                <td><?php echo htmlspecialchars($post['title']); ?></td>
                <td><?php echo htmlspecialchars($post['username']); ?></td>
                <td><?php echo date('d.m.Y H:i', strtotime($post['created_at'])); ?></td>
                <td><?php echo $post['comments_count']; ?></td>
                <td>
                    <?php if($post['image']): ?>
                        <img src="../<?php echo htmlspecialchars($post['image']); ?>" alt="Preview" style="max-width: 50px; max-height: 50px;">
                    <?php else: ?>
                        Нет
                    <?php endif; ?>
                </td>
                <td>
                    <button onclick="editPost(<?php echo $post['id']; ?>)" class="btn-small btn-secondary">Редактировать</button>
                    <button onclick="deletePost(<?php echo $post['id']; ?>)" class="btn-small btn-danger">Удалить</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div id="postModal" class="modal" style="display:none;">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h2 id="modalTitle">Добавить новый пост</h2>
        
        <form method="POST" enctype="multipart/form-data" id="postForm">
            <input type="hidden" name="post_id" id="post_id" value="0">
            
            <div class="form-group">
                <label for="title">Заголовок:</label>
                <input type="text" id="title" name="title" required class="form-control">
            </div>
            
            <div class="form-group">
                <label for="content">Текст:</label>
                <textarea id="content" name="content" rows="10" required class="form-control"></textarea>
            </div>
            
            <div class="form-group">
                <label for="image">Изображение:</label>
                <input type="file" id="image" name="image" accept="image/*" class="form-control">
                <small class="text-muted">Оставьте пустым, чтобы не менять изображение</small>
            </div>
            
            <div id="currentImage" style="margin: 10px 0; display: none;">
                <p>Текущее изображение:</p>
                <img src="" alt="Current" style="max-width: 200px; max-height: 200px;">
            </div>
            
            <button type="submit" class="btn">Сохранить</button>
            <button type="button" onclick="closeModal()" class="btn btn-secondary">Отмена</button>
        </form>
    </div>
</div>

<script>
function showPostForm() {
    document.getElementById('modalTitle').textContent = 'Добавить новый пост';
    document.getElementById('post_id').value = '0';
    document.getElementById('title').value = '';
    document.getElementById('content').value = '';
    document.getElementById('image').value = '';
    document.getElementById('currentImage').style.display = 'none';
    document.getElementById('postModal').style.display = 'block';
}

function editPost(id) {
    fetch(`get_post.php?id=${id}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Пост не найден');
            }
            return response.json();
        })
        .then(post => {
            document.getElementById('modalTitle').textContent = 'Редактировать пост';
            document.getElementById('post_id').value = post.id;
            document.getElementById('title').value = post.title;
            document.getElementById('content').value = post.content;
            
            if (post.image) {
                const currentImageDiv = document.getElementById('currentImage');
                currentImageDiv.style.display = 'block';
                currentImageDiv.querySelector('img').src = '../' + post.image;
            } else {
                document.getElementById('currentImage').style.display = 'none';
            }
            
            document.getElementById('postModal').style.display = 'block';
        })
        .catch(error => {
            alert('Ошибка при загрузке поста: ' + error.message);
        });
}

function deletePost(id) {
    if (confirm('Вы уверены, что хотите удалить этот пост? Все комментарии к нему также будут удалены.')) {
        window.location.href = `delete_post.php?id=${id}`;
    }
}

function closeModal() {
    document.getElementById('postModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('postModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

<?php include '../includes/footer.php'; ?>