<?php
require_once 'config.php';
session_start();

// 1. Cập nhật trạng thái Session trong Database là FALSE (Mục 1.e trong bảng SQL)
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    // Đánh dấu session này đã hết hạn trong DB
    $sql = "UPDATE user_sessions SET is_active = FALSE WHERE user_id = ? AND is_active = TRUE";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

// 2. Xóa sạch mọi dữ liệu Session trong bộ nhớ PHP
$_SESSION = array();

// 3. Xóa Cookie của Session (Sử dụng hàm của Lead trong config.php)
destroySession(); 

// 4. Đẩy người dùng về trang đăng nhập
header("Location: login.php");
exit();
?>