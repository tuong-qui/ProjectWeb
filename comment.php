<?php
// FILE: comment.php
// Full tính năng: Xem bài viết + Bình luận + Tag @Tên + Chỉnh sửa

require_once 'config.php';
require_once 'check_login.php'; 

// Lấy ID bài viết
$post_id = isset($_REQUEST['post_id']) ? intval($_REQUEST['post_id']) : 0;
$current_user_id = $_SESSION['user_id'];
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'DESC'; 

if ($post_id == 0) {
    die("Không tìm thấy bài viết.");
}

$current_url = "comment.php?post_id=$post_id&sort=$sort";

// =========================================================================
// PHẦN 1: XỬ LÝ LOGIC (POST) - GIỮ NGUYÊN
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. THÊM
    if ($action == 'add_comment') {
        $content = trim($_POST['content']);
        $parent_id = !empty($_POST['parent_comment_id']) ? intval($_POST['parent_comment_id']) : NULL;

        if (!empty($content)) {
            $stmt = $conn->prepare("INSERT INTO comments (post_id, author_user_id, parent_comment_id, content) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiis", $post_id, $current_user_id, $parent_id, $content);
            
            if ($stmt->execute()) {
                $new_comment_id = $stmt->insert_id;
                $conn->query("UPDATE posts SET comment_count = comment_count + 1 WHERE id = $post_id");

                // Notify
                $res_author = $conn->query("SELECT author_user_id FROM posts WHERE id = $post_id");
                if ($res_author && $row = $res_author->fetch_assoc()) {
                    if ($row['author_user_id'] != $current_user_id) {
                        $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, actor_user_id, type, post_id, comment_id) VALUES (?, ?, 'comment', ?, ?)");
                        $stmt_notif->bind_param("iiii", $row['author_user_id'], $current_user_id, $post_id, $new_comment_id);
                        $stmt_notif->execute();
                    }
                }
            }
        }
    }
    // 2. XÓA
    elseif ($action == 'delete_comment') {
        $comment_id = intval($_POST['comment_id']);
        $check = $conn->query("SELECT author_user_id FROM comments WHERE id = $comment_id");
        $cmt = $check->fetch_assoc();
        if ($cmt && $cmt['author_user_id'] == $current_user_id) {
            $conn->query("UPDATE comments SET is_deleted = 1 WHERE id = $comment_id");
            $conn->query("UPDATE posts SET comment_count = comment_count - 1 WHERE id = $post_id");
        }
    }
    // 3. SỬA
    elseif ($action == 'edit_comment') {
        $comment_id = intval($_POST['comment_id']);
        $new_content = trim($_POST['content']);
        $stmt = $conn->prepare("UPDATE comments SET content = ?, updated_at = NOW() WHERE id = ? AND author_user_id = ?");
        $stmt->bind_param("sii", $new_content, $comment_id, $current_user_id);
        $stmt->execute();
    }
    // 4. LIKE
    elseif ($action == 'toggle_like') {
        $comment_id = intval($_POST['comment_id']);
        $check_like = $conn->query("SELECT * FROM comment_likes WHERE user_id = $current_user_id AND comment_id = $comment_id");
        if ($check_like->num_rows > 0) {
            $conn->query("DELETE FROM comment_likes WHERE user_id = $current_user_id AND comment_id = $comment_id");
        } else {
            $conn->query("INSERT INTO comment_likes (user_id, comment_id, created_at) VALUES ($current_user_id, $comment_id, NOW())");
        }
    }
    header("Location: " . $current_url);
    exit();
}

// =========================================================================
// PHẦN 2: LẤY DỮ LIỆU HIỂN THỊ (GET)
// =========================================================================

// A. LẤY THÔNG TIN BÀI VIẾT (MỚI THÊM)
$sql_post = "SELECT p.*, u.username, u.display_name, m.url as avatar_url 
             FROM posts p 
             JOIN users u ON p.author_user_id = u.id 
             LEFT JOIN media m ON u.avatar_media_id = m.id 
             WHERE p.id = $post_id";
$post_query = $conn->query($sql_post);
if ($post_query->num_rows == 0) { die("Bài viết không tồn tại."); }
$post_info = $post_query->fetch_assoc();

// Lấy ảnh bài viết
$sql_images = "SELECT m.url FROM post_media pm JOIN media m ON pm.media_id = m.id WHERE pm.post_id = $post_id";
$res_images = $conn->query($sql_images);
$post_images = $res_images->fetch_all(MYSQLI_ASSOC);

// B. LẤY COMMENT
function parseMentions($content) {
    return preg_replace('/@([a-zA-Z0-9_]+)/', '<a href="profile.php?username=$1" style="font-weight:bold; color:#00376b;">@$1</a>', htmlspecialchars($content));
}

$sql = "SELECT c.*, u.username, u.display_name, m.url as avatar_url,
        (SELECT COUNT(*) FROM comment_likes WHERE comment_id = c.id) as like_count,
        (SELECT COUNT(*) FROM comment_likes WHERE comment_id = c.id AND user_id = $current_user_id) as liked_by_me
        FROM comments c
        JOIN users u ON c.author_user_id = u.id
        LEFT JOIN media m ON u.avatar_media_id = m.id
        WHERE c.post_id = $post_id AND c.is_deleted = 0
        ORDER BY c.created_at $sort";

$result = $conn->query($sql);
$comments = ($result) ? $result->fetch_all(MYSQLI_ASSOC) : [];

$parents = []; $children = [];
foreach ($comments as $cmt) {
    if (empty($cmt['parent_comment_id'])) $parents[] = $cmt;
    else $children[$cmt['parent_comment_id']][] = $cmt;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết bài viết</title>
    <link rel="stylesheet" href="bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tributejs/5.1.3/tribute.css" />
    <style>
        body { background-color: #fafafa; }
        .main-container { max-width: 700px; margin: 20px auto; }
        
        /* Style cho Bài viết (Post) */
        .post-card { background: #fff; border: 1px solid #dbdbdb; border-radius: 3px; margin-bottom: 20px; }
        .post-header { padding: 15px; display: flex; align-items: center; border-bottom: 1px solid #efefef; }
        .post-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; margin-right: 10px; border:1px solid #eee; }
        .post-user { font-weight: bold; color: #262626; text-decoration: none; }
        .post-content { padding: 15px; font-size: 15px; color: #262626; }
        .post-img { width: 100%; display: block; border-top: 1px solid #efefef; border-bottom: 1px solid #efefef; }
        .post-stats { padding: 10px 15px; border-top: 1px solid #efefef; color: #8e8e8e; font-size: 14px; }

        /* Style cho Comment */
        .comment-container { background: #fff; border: 1px solid #dbdbdb; border-radius: 3px; }
        .comment-header { padding: 15px; border-bottom: 1px solid #efefef; display: flex; justify-content: space-between; align-items: center; }
        .comment-list { padding: 10px 15px; min-height: 100px; }
        
        .cmt-item { margin-bottom: 15px; display: flex; }
        .cmt-avatar { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 10px; border:1px solid #eee; }
        .cmt-content-box { flex: 1; }
        .cmt-user { font-weight: bold; font-size: 14px; text-decoration: none; color: #262626; margin-right: 5px; }
        .cmt-text { font-size: 14px; color: #262626; }
        .cmt-meta { font-size: 12px; color: #8e8e8e; margin-top: 5px; }
        .cmt-meta span, .cmt-meta button { margin-right: 12px; cursor: pointer; border: none; background: none; padding: 0; color: #8e8e8e; font-size: 12px; }
        .cmt-meta .like-btn.liked { color: #ed4956; font-weight: bold; }
        .reply-list { margin-left: 42px; margin-top: 10px; border-left: 2px solid #f0f0f0; padding-left: 10px; }
        
        /* Form & Autocomplete */
        .comment-input-area { border-top: 1px solid #efefef; padding: 15px; display: flex; }
        .comment-input { flex: 1; border: none; outline: none; }
        .btn-post { color: #0095f6; font-weight: bold; border: none; background: none; cursor: pointer; }
        .edit-form { display: none; margin-top: 5px; }
        
        /* Tribute Menu */
        .tribute-container { box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-radius: 4px; border: 1px solid #dbdbdb; z-index: 9999; }
        .tribute-container ul { background: white; list-style: none; padding: 0; margin: 0; }
        .tribute-container li { padding: 8px 12px; border-bottom: 1px solid #fafafa; display: flex; align-items: center; cursor: pointer; }
        .tribute-container li img { width: 24px; height: 24px; border-radius: 50%; margin-right: 10px; }
        .tribute-container li span { font-weight: bold; font-size: 13px; }
        .tribute-container li.highlight { background: #f0f0f0; }
    </style>
</head>
<body>

<?php require_once 'header.php'; ?>

<div class="container main-container">

    <div class="post-card">
        <div class="post-header">
            <img src="<?php echo $post_info['avatar_url'] ?: 'https://i.pinimg.com/736x/c6/e5/65/c6e56503cfdd87da299f72dc416023d4.jpg'; ?>" class="post-avatar">
            <div>
                <a href="profile.php?id=<?php echo $post_info['author_user_id']; ?>" class="post-user">
                    <?php echo $post_info['username']; ?>
                </a>
                <div style="font-size: 12px; color: #8e8e8e;">
                    <?php echo date('d/m/Y H:i', strtotime($post_info['created_at'])); ?>
                </div>
            </div>
        </div>

        <div class="post-content">
            <?php echo nl2br(htmlspecialchars($post_info['content'])); ?>
        </div>

        <?php foreach ($post_images as $img): ?>
            <img src="<?php echo $img['url']; ?>" class="post-img">
        <?php endforeach; ?>

        <div class="post-stats">
            <span>❤️ <?php echo $post_info['like_count']; ?> lượt thích</span>
            <span style="margin-left: 15px;">💬 <?php echo $post_info['comment_count']; ?> bình luận</span>
        </div>
    </div>

    <div class="comment-container">
        <div class="comment-header">
            <strong>Bình luận</strong>
            <div>
                <a href="?post_id=<?php echo $post_id; ?>&sort=DESC" class="<?php echo $sort=='DESC'?'text-primary':'text-muted'; ?>">Mới nhất</a> | 
                <a href="?post_id=<?php echo $post_id; ?>&sort=ASC" class="<?php echo $sort=='ASC'?'text-primary':'text-muted'; ?>">Cũ nhất</a>
            </div>
        </div>

        <div class="comment-list">
            <?php if (empty($parents)) echo "<p class='text-center text-muted mt-3'>Chưa có bình luận nào.</p>"; ?>
            <?php foreach ($parents as $parent): ?>
                <?php renderComment($parent, $children, $current_user_id, $post_id); ?>
            <?php endforeach; ?>
        </div>

        <form action="" method="POST" class="comment-input-area">
            <input type="hidden" name="action" value="add_comment">
            <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
            <input type="text" name="content" class="comment-input" placeholder="Thêm bình luận... (@tag)" required autocomplete="off">
            <button type="submit" class="btn-post">Đăng</button>
        </form>
    </div>

</div>

<?php 
// HÀM RENDER COMMENT (KHÔNG ĐỔI)
function renderComment($cmt, $children_list, $current_user_id, $post_id) {
    $avatar = $cmt['avatar_url'] ? $cmt['avatar_url'] : 'https://i.pinimg.com/736x/c6/e5/65/c6e56503cfdd87da299f72dc416023d4.jpg';
    ?>
    <div class="cmt-item" id="cmt-<?php echo $cmt['id']; ?>">
        <img src="<?php echo $avatar; ?>" class="cmt-avatar">
        <div class="cmt-content-box">
            <div id="view-<?php echo $cmt['id']; ?>">
                <a href="profile.php?id=<?php echo $cmt['author_user_id']; ?>" class="cmt-user"><?php echo $cmt['username']; ?></a>
                <span class="cmt-text"><?php echo parseMentions($cmt['content']); ?></span>
            </div>

            <?php if ($cmt['author_user_id'] == $current_user_id): ?>
            <form action="" method="POST" class="edit-form" id="edit-<?php echo $cmt['id']; ?>">
                <input type="hidden" name="action" value="edit_comment">
                <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                <input type="hidden" name="comment_id" value="<?php echo $cmt['id']; ?>">
                <div class="input-group input-group-sm">
                    <input type="text" name="content" class="form-control" value="<?php echo htmlspecialchars($cmt['content']); ?>">
                    <div class="input-group-append">
                        <button class="btn btn-primary" type="submit">Lưu</button>
                        <button class="btn btn-secondary" type="button" onclick="toggleEdit(<?php echo $cmt['id']; ?>)">Hủy</button>
                    </div>
                </div>
            </form>
            <?php endif; ?>

            <div class="cmt-meta">
                <span><?php echo date('d/m H:i', strtotime($cmt['created_at'])); ?></span>
                <form action="" method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle_like">
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    <input type="hidden" name="comment_id" value="<?php echo $cmt['id']; ?>">
                    <button type="submit" class="like-btn <?php echo ($cmt['liked_by_me'] > 0) ? 'liked' : ''; ?>">
                        <?php echo ($cmt['liked_by_me'] > 0) ? 'Đã thích' : 'Thích'; ?>
                    </button>
                </form>
                <?php if($cmt['like_count'] > 0) echo "<span>(".$cmt['like_count'].")</span>"; ?>

                <button onclick="toggleReply(<?php echo $cmt['id']; ?>)">Trả lời</button>

                <?php if ($cmt['author_user_id'] == $current_user_id): ?>
                    <button onclick="toggleEdit(<?php echo $cmt['id']; ?>)">Sửa</button>
                    <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Xóa bình luận này?');">
                        <input type="hidden" name="action" value="delete_comment">
                        <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                        <input type="hidden" name="comment_id" value="<?php echo $cmt['id']; ?>">
                        <button type="submit" style="color:#ed4956;">Xóa</button>
                    </form>
                <?php endif; ?>
            </div>

            <div id="reply-form-<?php echo $cmt['id']; ?>" style="display:none; margin-top:8px;">
                <form action="" method="POST">
                    <input type="hidden" name="action" value="add_comment">
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    <input type="hidden" name="parent_comment_id" value="<?php echo $cmt['id']; ?>">
                    <div class="input-group input-group-sm">
                        <input type="text" name="content" class="form-control" placeholder="Trả lời @<?php echo $cmt['username']; ?>..." required>
                        <div class="input-group-append"><button class="btn btn-info" type="submit">Gửi</button></div>
                    </div>
                </form>
            </div>

            <?php if (isset($children_list[$cmt['id']])): ?>
                <div class="reply-list">
                    <?php foreach ($children_list[$cmt['id']] as $child): renderComment($child, $children_list, $current_user_id, $post_id); endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php } ?>

<script src="jquery-3.2.1.slim.min.js"></script>
<script src="popper.min.js"></script>
<script src="bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/tributejs/5.1.3/tribute.min.js"></script>

<script>
    function toggleReply(id) { var el = document.getElementById('reply-form-' + id); el.style.display = (el.style.display === 'none') ? 'block' : 'none'; }
    function toggleEdit(id) {
        var view = document.getElementById('view-' + id); var edit = document.getElementById('edit-' + id);
        if (edit.style.display === 'none') { edit.style.display = 'block'; view.style.display = 'none'; } 
        else { edit.style.display = 'none'; view.style.display = 'block'; }
    }

    var tribute = new Tribute({
        trigger: '@', 
        values: function (text, cb) {
            var xhr = new XMLHttpRequest();
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) { try { cb(JSON.parse(xhr.responseText)); } catch (e) { cb([]); } } 
                    else if (xhr.status === 0) { cb([]); }
                }
            };
            xhr.open("GET", "get_users.php", true); xhr.send();
        },
        menuItemTemplate: function (item) { return '<img src="' + item.original.avatar + '"> <span>' + item.original.key + '</span> <small style="color:#888">(' + item.original.value + ')</small>'; },
        selectTemplate: function (item) { return '@' + item.original.key; },
        lookup: 'key', fillAttr: 'key'
    });
    tribute.attach(document.querySelectorAll('.comment-input'));
    tribute.attach(document.querySelectorAll('.input-group input[name="content"]'));
</script>
</body>
</html>