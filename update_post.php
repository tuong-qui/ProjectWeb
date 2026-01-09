<?php
require_once 'config.php';
require_once 'check_login.php';

$user_id = $_SESSION['user_id'];
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = "";

// LẤY DỮ LIỆU CŨ CỦA BÀI VIẾT HIỆN CÓ
$sql_get = "SELECT p.*, m.url AS image_url, m.id AS media_id
            FROM posts p 
            LEFT JOIN post_media pm ON p.id = pm.post_id 
            LEFT JOIN media m ON pm.media_id = m.id 
            WHERE p.id = $post_id AND p.author_user_id = $user_id";

$result = $conn->query($sql_get);

if ($result->num_rows == 0) {
    die("Bài viết không tồn tại hoặc bạn không có quyền sửa.");
}

$post = $result->fetch_assoc();

// XỬ LÝ CẬP NHẬT BÀI VIẾT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $content = trim($_POST['content']);
    $visibility = $_POST['visibility'];
    
    // Kiểm tra xem người dùng có tích vào ô xóa ảnh không
    $delete_image = isset($_POST['delete_image']) ? true : false;

    mysqli_report(MYSQLI_REPORT_OFF);

    $conn->begin_transaction();
    $error = false;
    $error_msg = "";

    // CẬP NHẬT NỘI DUNG 
    if (!$error) {
        $sql_update = "UPDATE posts SET content = ?, visibility = ?, updated_at = NOW()
                     WHERE id = ? AND author_user_id = ?";
        $stmt = $conn->prepare($sql_update);
        if ($stmt) {
            $stmt->bind_param("ssii", $content, $visibility, $post_id, $user_id);
            if (!$stmt->execute()) {
                $error = true;
                $error_msg = "Lỗi cập nhật nội dung.";
            }
            $stmt->close();
        } else { $error = true; }
    }

    // XỬ LÝ XÓA ẢNH CŨ 
    if (!$error && $delete_image) {
        if (!$conn->query("DELETE FROM post_media WHERE post_id = $post_id")) {
            $error = true;
            $error_msg = "Lỗi khi xóa ảnh.";
        }
    }

    // XỬ LÝ UPLOAD ẢNH MỚI 
    if (!$error && isset($_FILES["file_upload"]) && $_FILES["file_upload"]["error"] == 0) {
        $target_dir = "uploads/";
        $filename = time() . "_" . basename($_FILES["file_upload"]["name"]);
        $target_file = $target_dir . $filename;

        if (move_uploaded_file($_FILES["file_upload"]["tmp_name"], $target_file)) {
            $url = "/" . $target_file;
            $mime = $_FILES["file_upload"]["type"];

            $sql_media = "INSERT INTO media (owner_user_id, type, url, filename, mime) 
                        VALUES (?, 'image', ?, ?, ?)";
            $stmt_media = $conn->prepare($sql_media);
            if ($stmt_media) {
                $stmt_media->bind_param("isss", $user_id, $url, $filename, $mime);
                if ($stmt_media->execute()) {
                    $new_media_id = $conn->insert_id;
                    // XÓA ẢNH CŨ ĐỂ ĐẢM BẢO LƯU  TRỮ 1 ẢNH
                    $conn->query("DELETE FROM post_media WHERE post_id = $post_id");
                    // THÊM ẢNH MỚI
                    $conn->query("INSERT INTO post_media (post_id, media_id, media_type) 
                                        VALUES ($post_id, $new_media_id, 'image')");
                } else { 
                    $error = true; $error_msg = "Lỗi lưu ảnh mới."; 
                }
                $stmt_media->close();
            }
        } else {
            $error = true; $error_msg = "Không upload được ảnh.";
        }
    }

    // KẾT THÚC
    if ($error) {
        $conn->rollback();
        $message = "<div class='alert error'>$error_msg</div>";
    } else {
        $conn->commit();
        header("Location: index.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chỉnh sửa bài viết</title>
    <style>
        body{
            font-family:-apple-system, sans-serif; 
            background:#fafafa; 
            display:flex; 
            justify-content:center; 
            padding-top:40px
        }

        .container{
            background:#fff; 
            width:500px; 
            border:1px solid #dbdbdb; 
            border-radius:8px; 
            padding:20px
        }

        .form-control{
            width:100%; 
            margin-top:10px; 
            padding:8px; 
            box-sizing:border-box; 
            border:1px solid #ddd; 
            border-radius:4px;
        }
        
        textarea{
            width:100%; 
            border:1px solid #ddd; 
            border-radius:4px; 
            min-height:80px; 
            padding:10px; 
            box-sizing:border-box;
        }

        .btn-submit{
            width:100%; 
            background:#0095f6; 
            color:white; 
            border:none; 
            padding:10px; 
            margin-top:15px; 
            border-radius:4px; 
            font-weight:bold; 
            cursor:pointer
        }

        .btn-cancel{
            background:none; 
            border:none; 
            color:#262626; 
            cursor:pointer; 
            margin-bottom:15px;
        }
        
        .current-img{
            width:100%; 
            margin-top:10px; 
            border-radius:4px; 
            border: 1px solid #eee;
        }

        .alert{
            padding:10px; 
            text-align:center; 
            color:red; 
            background:#fff5f5;
            margin-bottom:10px;
        }
        
        /* NẾU XÓA ẢNH */
        .img-wrapper { 
            position: relative; 
            display: inline-block; 
            width: 100%; 
        }

        .delete-option {
            margin-top: 5px;
            display: flex;
            align-items: center;
            color: #ed4956;
            font-size: 14px;
            cursor: pointer;
        }

        .delete-option input {
            margin-right: 8px; 
            transform: scale(1.2); 
        }
    </style>
</head>
<body>
    <div class="container">
        <button class="btn-cancel" type="button" onclick="window.location.href='index.php'">✕ Hủy</button>
        <h3 style="text-align:center; margin-top:0">Chỉnh sửa bài viết</h3>
        
        <?php echo $message; ?>

        <form action="" method="POST" enctype="multipart/form-data">
            <label>Nội dung:</label>
            <textarea name="content"><?php echo htmlspecialchars($post['content']); ?></textarea>

            <label style="display:block; margin-top:10px">Chế độ:</label>
            <select name="visibility" class="form-control">
                <option value="public" <?php echo ($post['visibility'] == 'public') ? 'selected' : ''; ?>>Công khai</option>
                <option value="follower" <?php echo ($post['visibility'] == 'follower') ? 'selected' : ''; ?>>Bạn bè</option>
                <option value="private" <?php echo ($post['visibility'] == 'private') ? 'selected' : ''; ?>>Riêng tư</option>
            </select>

            <?php if (!empty($post['image_url'])): ?>
                <div style="margin-top:15px;">
                    <label>Ảnh hiện tại:</label>
                    <div class="img-wrapper">
                        <img src="<?php echo $post['image_url']; ?>" class="current-img">
                        
                        <label class="delete-option">
                            <input type="checkbox" name="delete_image" value="1"> 
                            Xóa ảnh này
                        </label>
                    </div>
                </div>
            <?php endif; ?>

            <label style="display:block; margin-top:15px; color:#0095f6">Tải ảnh mới:</label>
            <input type="file" name="file_upload" accept="image/*" class="form-control">

            <button type="submit" class="btn-submit">Lưu thay đổi</button>
        </form>
    </div>
</body>
</html>