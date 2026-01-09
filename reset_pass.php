<?php
require_once 'config.php';
session_start();
$message = "";

// 1. KIỂM TRA TRẠNG THÁI: Linh đang đăng nhập (Đổi pass) hay Chưa đăng nhập (Quên pass)?
$is_logged_in = isset($_SESSION['user_id']); 
$user_id = $_SESSION['user_id'];


// --- LUỒNG 1: ĐỔI MẬT KHẨU (Sử dụng cho Mục 1.f - Khi nhấn từ trang Setting) ---
if (isset($_POST['do_change_password'])) {
    $old_pass = $_POST['old_pass'];
    $new_pass = $_POST['new_pass'];
    $my_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->bind_param("i", $my_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (password_verify($old_pass, $user['password_hash'])) {
        $hash = password_hash($new_pass, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password_hash = '$hash' WHERE id = $my_id");
        $message = "<p style='color:green;'>✅ Đổi mật khẩu thành công!</p>";
    } else {
        $message = "<p style='color:red;'>❌ Mật khẩu hiện tại không chính xác!</p>";
    }
}

// --- LUỒNG 2: QUÊN MẬT KHẨU (Sử dụng cho Mục 1.g - Khi nhấn từ trang Login) ---

// Bước 2.1: Nhấn nút lấy Token
if (isset($_POST['get_token'])) {
    $username = trim($_POST['username']);
    $token = strtoupper(bin2hex(random_bytes(4))); // Tạo mã 8 ký tự ngẫu nhiên
    
    $update = $conn->prepare("UPDATE users SET password_reset_token = ? WHERE username = ?");
    $update->bind_param("ss", $token, $username);
    
    if ($update->execute() && $conn->affected_rows > 0) {
        $message = "<div style='background:#e3f2fd; padding:15px; border: 1px solid #2196F3; border-radius:5px; margin-top:10px;'>
                        Mã xác nhận của bạn là: <b style='color:blue; font-size:18px;'>$token</b><br>
                        <small>Hãy copy mã này và nhập vào ô bên dưới để đặt pass mới.</small>
                    </div>";
    } else {
        $message = "<p style='color:red;'>❌ Tên đăng nhập không tồn tại trong hệ thống!</p>";
    }
}

// Bước 2.2: Nhấn nút Xác nhận khôi phục bằng Token
if (isset($_POST['reset_password'])) {
    $username = trim($_POST['username']);
    $token_input = trim($_POST['token']);
    $new_pass_plain = $_POST['new_pass'];

    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND password_reset_token = ?");
    $stmt->bind_param("ss", $username, $token_input);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        $new_hash = password_hash($new_pass_plain, PASSWORD_DEFAULT);
        // Cập nhật pass mới và xóa token để bảo mật
        $conn->query("UPDATE users SET password_hash = '$new_hash', password_reset_token = NULL WHERE username = '$username'");
        $message = "<p style='color:green;'>✅ Khôi phục mật khẩu thành công! Giờ bạn có thể quay lại đăng nhập.</p>";
    } else {
        $message = "<p style='color:red;'>❌ Mã Token hoặc Tên đăng nhập không chính xác!</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Bảo mật tài khoản</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; padding-top: 50px; background: #fafafa; }
        .container { background: white; padding: 30px; border: 1px solid #dbdbdb; width: 350px; text-align: center; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        h2 { color: #262626; margin-bottom: 20px; }
        input { width: 100%; padding: 12px; margin-bottom: 10px; border: 1px solid #dbdbdb; border-radius: 4px; box-sizing: border-box; background: #fafafa; }
        button { width: 100%; padding: 10px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-primary { background: #0095f6; color: white; }
        .btn-success { background: #4CAF50; color: white; }
        .link-back { display: block; margin-top: 20px; color: #00376b; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        
        <?php if ($is_logged_in): 
            echo $user_id;?>
            <h2>Đổi mật khẩu</h2>
            <form method="post">
                <input type="password" name="old_pass" placeholder="Mật khẩu hiện tại" required>
                <input type="password" name="new_pass" placeholder="Mật khẩu mới" required>
                <button type="submit" name="do_change_password" class="btn-success">Cập nhật mật khẩu</button>
            </form>
            <a href="setting.php" class="link-back">← Quay lại Cài đặt</a>

        <?php else: ?>
            <h2>Khôi phục mật khẩu</h2>
            <p style="font-size: 14px; color: #666; margin-bottom: 20px;">Nhập tên đăng nhập để lấy mã xác nhận</p>
            
            <form method="post">
                <input type="text" name="username" placeholder="Tên đăng nhập" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                <button type="submit" name="get_token" class="btn-primary">1. Lấy mã xác nhận</button>
                
                <div style="margin: 20px 0; border-top: 1px solid #eee; padding-top: 20px;">
                    <p style="font-size: 13px; color: #8e8e8e;">Sau khi có mã, nhập thông tin bên dưới:</p>
                    <input type="text" name="token" placeholder="Nhập mã xác nhận">
                    <input type="password" name="new_pass" placeholder="Mật khẩu mới">
                    <button type="submit" name="reset_password" class="btn-success">2. Xác nhận đổi mật khẩu</button>
                </div>
            </form>
            <a href="login.php" class="link-back">← Quay lại Đăng nhập</a>
        <?php endif; ?>

        <div style="margin-top: 20px;"><?php echo $message; ?></div>
    </div>
</body>
</html>