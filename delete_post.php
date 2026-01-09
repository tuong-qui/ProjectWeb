<?php
require_once 'config.php';
require_once 'check_login.php';

if (isset($_GET['id'])) {
    $post_id = (int)$_GET['id'];
    $user_id = $_SESSION['user_id'];

    $check_post = $conn->query("SELECT id FROM posts 
                                        WHERE id = $post_id AND author_user_id = $user_id");

    if ($check_post->num_rows > 0) {
        // Xóa liên kết ảnh 
        $conn->query("DELETE FROM post_media WHERE post_id = $post_id");
        // Xóa bài viết 
        $conn->query("DELETE FROM posts WHERE id = $post_id AND author_user_id = $user_id");
    }
}

header("Location: index.php");
exit();
?>