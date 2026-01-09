<?php
require_once 'config.php';
require_once 'check_login.php';

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? 0;
$action  = $_POST['action'] ?? '';

if ($user_id <= 0) {
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

switch ($action) {
    case 'like_post':
    case 'unlike_post': // Gộp cả hai
        $post_id = (int) ($_POST['post_id'] ?? 0);
        
        if ($post_id <= 0) {
            echo json_encode(['error' => 'invalid_post']);
            exit;
        }

        // Kiểm tra đã like chưa
        $check_sql = "SELECT 1 FROM post_likes WHERE user_id = ? AND post_id = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("ii", $user_id, $post_id);
        $stmt->execute();
        $isLiked = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($isLiked) {
            // UNLIKE
            $delete_sql = "DELETE FROM post_likes WHERE user_id = ? AND post_id = ?";
            $stmt = $conn->prepare($delete_sql);
            $stmt->bind_param("ii", $user_id, $post_id);
            $stmt->execute();
            
            $update_sql = "UPDATE posts SET like_count = GREATEST(like_count - 1, 0) WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("i", $post_id);
            $stmt->execute();
            
            $status = 'unliked';
        } else {
            // LIKE
            $insert_sql = "INSERT INTO post_likes (user_id, post_id) VALUES (?, ?)";
            $stmt = $conn->prepare($insert_sql);
            $stmt->bind_param("ii", $user_id, $post_id);
            $stmt->execute();
            
            $update_sql = "UPDATE posts SET like_count = like_count + 1 WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("i", $post_id);
            $stmt->execute();
            
            $status = 'liked';
        }

        // Lấy số like mới
        $count_sql = "SELECT like_count FROM posts WHERE id = ?";
        $stmt = $conn->prepare($count_sql);
        $stmt->bind_param("i", $post_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $like_count = $row['like_count'] ?? 0;

        echo json_encode([
            'liked' => ($status === 'liked') ? 1 : 0,
            'like_count' => $like_count
        ]);
        break;

    default:
        echo json_encode(['error' => 'invalid_action']);
}
?>