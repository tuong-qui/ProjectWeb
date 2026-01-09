<?php
require_once 'config.php';
session_start();

$error = '';
$randstr = uniqid();
$username = "";
$password = "";

if (isset($_POST['submit'])) {
    $username = trim($_POST['user']);
    $password = $_POST['pass'];

    // Kiểm tra dữ liệu nhập
    if (empty($username) || empty($password)) {
        $error = '<div style="color:red;">Vui lòng nhập đầy đủ thông tin</div>';
    } else {
        // Kiểm tra thông tin đăng nhập
        $login_query = "SELECT id, username, password_hash FROM users WHERE username = ?";
        $stmt = $conn->prepare($login_query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            // Username tồn tại, kiểm tra mật khẩu
            $user = $result->fetch_assoc();

            // Sử dụng password_verify() để kiểm tra mật khẩu
            if (password_verify($password, $user['password_hash'])) {
                // Đăng nhập thành công - lưu thông tin vào session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Chuyển hướng đến trang feed
                header("Location: index.php");
                exit();
            } else {
                // Sai mật khẩu
                $error = '<div style="color:red;">Tên đăng nhập hoặc mật khẩu không đúng</div>';
            }
        } else {
            // Không tìm thấy username
            $error = '<div style="color:red;">Tên đăng nhập hoặc mật khẩu không đúng</div>';
            $username = "";
        }
        $stmt->close();
    }
}
?>

<html>

<head>
    <title>Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            display: grid;
            grid-template-columns: 60% 40%;
        }

        .login-form {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 300px;
        }

        img {
            border-radius: 20px;
            width: 300px;
            height: 300px;
            margin: auto;


        }

        .login-form h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        .login-form h1 {
            font-style: italic;
            text-decoration-style: dashed;
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
        }

        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .submit-btn {
            width: 100%;
            padding: 10px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }

        .submit-btn:hover {
            background-color: #45a049;
        }

        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }

        .signup-link {
            text-align: center;
            margin-top: 15px;
        }
    </style>
</head>

<body>
    <img src="https://i.pinimg.com/736x/be/d1/f7/bed1f7141adb15f6762dde2e33ea653c.jpg">
    <div class="login-form">
        <h1>Instagram</h1>
        <br>
        <h2>Đăng nhập</h2>

        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="post" action="login.php?r=<?php echo $randstr; ?>">
            <div class="form-group">
                <label>Tên đăng nhập</label>
                <input type="text"
                    maxlength="16"
                    name="user"
                    placeholder="Nhập tên đăng nhập"
                    value="<?php echo htmlspecialchars($username); ?>"
                    required>
            </div>

            <div class="form-group">
                <label>Mật khẩu</label>
                <input type="password"
                    maxlength="16"
                    name="pass"
                    placeholder="Nhập mật khẩu"
                    required>
            </div>

            <div class="form-group">
                <input type="submit"
                    name="submit"
                    value="Đăng nhập"
                    class="submit-btn">
            </div>

            <div class="signup-link">
                <a href="reset_pass.php">Quên mật khẩu?</a>
            </div>

            <div class="signup-link">
                Chưa có tài khoản? <a href="signup.php">Đăng ký ngay</a>
            </div>
        </form>
    </div>
</body>

</html>