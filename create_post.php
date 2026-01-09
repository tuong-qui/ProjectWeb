<?php
require_once 'config.php';
require_once 'check_login.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['username'];
$message = "";


// ĐĂNG BÀI
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $visibility = isset($_POST['visibility']) ? $_POST['visibility'] : 'public';
    
    // Kiểm tra người dùng có up ảnh, content không
    $has_file = (isset($_FILES["file_upload"]) && $_FILES["file_upload"]["error"] == 0);
    $has_content = !empty($content);

    if ($has_file || $has_content) {
        
        mysqli_report(MYSQLI_REPORT_OFF);
        $conn->begin_transaction();
        $error = false; 
        $error_msg = "";

        // INSERT post
        $sql_post = "INSERT INTO posts (author_user_id, content, visibility, created_at) 
                    VALUES (?, ?, ?, NOW())";
        $stmt_post = $conn->prepare($sql_post);
        
        if ($stmt_post) {
            $stmt_post->bind_param("iss", $user_id, $content, $visibility);
            if ($stmt_post->execute()) {
                $post_id = $conn->insert_id; 
            } else {
                $error = true;
                $error_msg = "Lỗi tạo bài viết.";
            }
            $stmt_post->close();
        } else { $error = true; }

        // XỬ LÝ ẢNH
        if (!$error && $has_file) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $filename = time() . "_" . basename($_FILES["file_upload"]["name"]);
            $target_file = $target_dir . $filename;

            if (move_uploaded_file($_FILES["file_upload"]["tmp_name"], $target_file)) {
                $url = $target_file;
                $mime = $_FILES["file_upload"]["type"];
                
                 $sql_media = "INSERT INTO media (owner_user_id, type, url, filename, mime, created_at, is_deleted) 
                                VALUES (?, 'image', ?, ?, ?, NOW(), FALSE)";
                $stmt_media = $conn->prepare($sql_media);
                if ($stmt_media) {
                    $stmt_media->bind_param("isss", $user_id, $url, $filename, $mime);
                    if ($stmt_media->execute()) {
                        $media_id = $conn->insert_id;
                        $conn->query("INSERT INTO post_media (post_id, media_id, media_type) 
                                            VALUES ($post_id, $media_id, 'image')");
                    }
                    $stmt_media->close();
                }
            } else {
                $error = true; 
                $error_msg = "Lỗi upload ảnh.";
            }
        }

        // CẬP NHẬT POST
        if (!$error) {
            $conn->query("UPDATE users SET post_count = post_count + 1 WHERE id = $user_id");
        }

        if ($error) {
            $conn->rollback();
            $message = "<div class='alert error'>$error_msg</div>";
        } else {
            $conn->commit();
            header("Location: index.php");
            exit();
        }

    } else {
        $message = "<div class='alert error'>Bạn cần viết nội dung hoặc chọn ảnh!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tạo bài viết</title>
    <link rel="stylesheet" href="https://unpkg.com/tributejs@5.1.3/dist/tribute.css">
    <style>
        body { 
            background: #fafafa; 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; 
            display: flex; 
            justify-content: center; 
            padding-top: 40px; 
        }

        .content-container { 
            background: #fff; 
            width: 500px; 
            border: 1px solid #dbdbdb; 
            border-radius: 8px; 
            padding: 20px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
        }

        .header { 
            text-align: center; 
            font-weight: bold; 
            margin-bottom: 20px; 
            padding-bottom: 10px; 
            border-bottom: 1px solid #eee; 
        }
        
        textarea {
             width: 100%; 
             border: none; 
             outline: none; 
             resize: none; 
             font-size: 15px; 
             min-height: 80px; 
             font-family: inherit; 
        }
        
        .form-control { 
            width: 100%; 
            margin-top: 10px; 
            padding: 8px; 
            border: 1px solid #dbdbdb; 
            border-radius: 4px; 
            box-sizing: border-box; 
        }

        .btn-submit { 
            width: 100%; 
            background: #0095f6; 
            color: white; border: none; 
            padding: 10px; 
            margin-top: 15px; 
            border-radius: 4px; 
            font-weight: bold; 
            cursor: pointer; 
        }

        .alert { 
            padding: 10px; 
            text-align: center; 
            margin-bottom: 10px; 
            border-radius: 4px; 
        }

        .success { 
            background: #e6fffa; 
            color: green; 
        } 

        .error { 
            background: #fff5f5; 
            color: red; 
        }

        .tag-container { 
            box-shadow: 0 4px 12px rgba(0,0,0,0.15); 
            border-radius: 4px; 
            border: none; 
        }

        .tag-container ul { 
            background: white; 
            border-radius: 4px; 
        }

        .tag-container li { 
            padding: 8px 12px; 
            border-bottom: 1px solid #f0f0f0; 
            display: flex; align-items: center; 
            font-size: 14px; 
        }

        .tag-container li span { 
            font-weight: 600; 
            color: #262626; 
            margin-right: 5px; 
        }

        .tag-container li small { 
            color: #8e8e8e; 
        }

        .tag-container .highlight { 
            background: #fafafa; 
        }

        /* Thêm style cho preview ảnh */
        .image-preview-container {
            margin-top: 15px;
            display: none; /* Ẩn mặc định */
        }

        .image-preview {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid #dbdbdb;
        }

        .remove-preview-btn {
            margin-top: 8px;
            background: #ff4d4d;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .remove-preview-btn:hover {
            background: #ff3333;
        }

        .file-input-wrapper {
            position: relative;
            margin-top: 10px;
        }

        .custom-file-upload {
            display: inline-block;
            padding: 8px 16px;
            background: #f0f0f0;
            border: 1px solid #dbdbdb;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            color: #262626;
            transition: background 0.2s;
        }

        .custom-file-upload:hover {
            background: #e0e0e0;
        }

        #file-upload {
            display: none; /* Ẩn input file mặc định */
        }
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            padding: auto;
            border: 1px solid #eee;
        }
        textarea{
            padding: 10px;
            font-size: 18px;;
        }
        .displayname{
            padding: 0 0 20px 0;
            font-size: 20px;

        }
    </style>
</head>
<body>
<div class="content-container">
    <h3 style="text-align:center">Bài viết mới</h3>
    <?php echo $message; ?>
    <form action="" method="POST" enctype="multipart/form-data">
        <?php 
            $user_id = $_SESSION['user_id'];
            $sql = "SELECT u.display_name,m.url as avatar_url 
                    FROM users u
                    JOIN media m ON u.avatar_media_id = m.id
                    WHERE u.id = $user_id ";

            $result = $conn->query($sql);
            if ($result) {
                $info = $result->fetch_assoc();
            }
            ?>
        <img src="<?= $info['avatar_url'] ?>" class="user-avatar">
        <span class="displayname"><?= $info['display_name']; ?></span>

        <textarea id="postContent" name="content" placeholder="<?= $user_name; ?> đang nghĩ gì?"></textarea>
        <input type="hidden" name="tagged_friend_ids" id="taggedIds">
        
        <!-- Ẩn select visibility vì đã comment
        <select name="visibility" class="form-control">
            <option value="public">Công khai</option>
            <option value="follower">Bạn bè</option>
            <option value="private">Riêng tư</option>
        </select> -->

        <label style="display:block; margin-top:10px; font-size:14px; color:#555">Thêm ảnh (Tùy chọn):</label>
        
        <!-- Custom file upload button -->
        <div class="file-input-wrapper">
            <label for="file-upload" class="custom-file-upload">
                 Chọn ảnh
            </label>
            <input id="file-upload" type="file" name="file_upload" accept="image/*" class="form-control">
        </div>

        <!-- Container preview ảnh -->
        <div id="imagePreviewContainer" class="image-preview-container">
            <img id="imagePreview" class="image-preview" src="#" alt="Preview" /> <br>
            <button type="button" id="removePreview" class="remove-preview-btn">Xóa ảnh</button>
        </div>

        <button type="submit" class="btn-submit">Đăng bài</button>
    </form>
</div>

<script src="https://unpkg.com/tributejs@5.1.3/dist/tribute.min.js"></script>
<script>
    // Xử lý preview ảnh
    document.getElementById('file-upload').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewImage = document.getElementById('imagePreview');
        
        if (file) {
            // Kiểm tra định dạng ảnh
            if (!file.type.match('image.*')) {
                alert('Vui lòng chọn file ảnh!');
                e.target.value = ''; // Reset input
                previewContainer.style.display = 'none';
                return;
            }
            
            // Kiểm tra kích thước file (tối đa 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Kích thước ảnh không được vượt quá 5MB!');
                e.target.value = '';
                previewContainer.style.display = 'none';
                return;
            }
            
            const reader = new FileReader();
            
            reader.onload = function(event) {
                previewImage.src = event.target.result;
                previewContainer.style.display = 'block';
            }
            
            reader.readAsDataURL(file);
        } else {
            previewContainer.style.display = 'none';
        }
    });

    // Xử lý nút xóa ảnh preview
    document.getElementById('removePreview').addEventListener('click', function() {
        const fileInput = document.getElementById('file-upload');
        const previewContainer = document.getElementById('imagePreviewContainer');
        
        fileInput.value = ''; // Xóa file đã chọn
        previewContainer.style.display = 'none'; // Ẩn preview
    });

    // Xử lý khi form submit, kiểm tra ảnh quá lớn trước khi gửi
    document.querySelector('form').addEventListener('submit', function(e) {
        const fileInput = document.getElementById('file-upload');
        const file = fileInput.files[0];
        
        if (file && file.size > 5 * 1024 * 1024) {
            e.preventDefault();
            alert('Kích thước ảnh không được vượt quá 5MB! Vui lòng chọn ảnh khác.');
            return false;
        }
    });
</script>
</body>
</html>
