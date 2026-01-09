<?php
require_once 'check_login.php'; 
require_once 'config.php';

$my_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] === 'admin');
$message = "";

// --- XỬ LÝ 1: CẬP NHẬT BIO & TÊN (Mục 17.b, c) ---
if (isset($_POST['update_profile'])) {
    $new_name = $_POST['display_name'];
    $new_bio = $_POST['bio'];
    
    $stmt = $conn->prepare("UPDATE users SET display_name = ?, bio = ? WHERE id = ?");
    $stmt->bind_param("ssi", $new_name, $new_bio, $my_id);
    if ($stmt->execute()) $message = "Cập nhật hồ sơ thành công!";
}

// --- XỬ LÝ 2: UPLOAD ẢNH ĐẠI DIỆN (Mục 17.a) ---
if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
    $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
    $new_filename = "avatar_" . $my_id . "_" . time() . "." . $ext;
    $upload_path = "uploads/" . $new_filename; 

    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
        $stmt_m = $conn->prepare("INSERT INTO media (owner_user_id, type, url, filename) VALUES (?, 'image', ?, ?)");
        $stmt_m->bind_param("iss", $my_id, $upload_path, $new_filename);
        $stmt_m->execute();
        $media_id = $stmt_m->insert_id;

        $conn->query("UPDATE users SET avatar_media_id = $media_id WHERE id = $my_id");
        $message = "Đã cập nhật ảnh đại diện mới!";
    }
}

$user = $conn->query("SELECT * FROM users WHERE id = $my_id")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head><title>Cài đặt tài khoản</title></head>
<body>
    <?php include 'header.php'; ?>
    <div style="max-width: 600px; margin: 20px auto; font-family: Arial; border: 1px solid #dbdbdb; padding: 20px; border-radius: 8px;">
        <h2>Chỉnh sửa hồ sơ</h2>
        <?php if($message) echo "<p style='color:green'>$message</p>"; ?>
        
        <form method="post" enctype="multipart/form-data">
            <p>Tên hiển thị: <input type="text" name="display_name" value="<?php echo $user['display_name']; ?>" style="width:100%"></p>
            <p>Tiểu sử: <textarea name="bio" style="width:100%"><?php echo $user['bio']; ?></textarea></p>
            <p>Đổi ảnh đại diện: <input type="file" name="avatar"></p>
            <button type="submit" name="update_profile" style="background:#0095f6; color:white; border:none; padding:10px 20px; cursor:pointer; border-radius:4px;">Lưu thay đổi</button>
        </form>

        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #dbdbdb;">
            <p><b>Bảo mật:</b></p>
            <a href="reset_pass.php?mode=change" style="text-decoration: none;">
                <button type="button" style="background: #fafafa; border: 1px solid #dbdbdb; padding: 10px 20px; cursor: pointer; border-radius: 4px; font-weight: bold;">
                    🔒 Đổi mật khẩu
                </button>
            </a>
        </div>
    </div>
</body>
</html>