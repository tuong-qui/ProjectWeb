<?php
require_once 'config.php';
session_start();

$error = '';
$success = '';
$randstr = uniqid();
$display_name = "";
$email = "";
$gender = "";
$username = "";
$password = "";
$bio = "";

if (isset($_POST['submit'])) {
    $display_name = trim($_POST['display_name']);
    $email = trim($_POST['email']);
    $gender = isset($_POST['gender']) ? $_POST['gender'] : "";
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $bio = isset($_POST['bio']) ? trim($_POST['bio']) : "";

    // Kiểm tra dữ liệu nhập
    if (empty($display_name) || empty($email) || empty($gender) || empty($username) || empty($password)) {
        $error = '<div class="error-message">Vui lòng nhập đầy đủ thông tin bắt buộc</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '<div class="error-message">Email không hợp lệ</div>';
    } elseif (strlen($password) < 6) {
        $error = '<div class="error-message">Mật khẩu phải có ít nhất 6 ký tự</div>';
    } else {
        // Kiểm tra username đã tồn tại chưa
        $check_username_query = "SELECT id FROM users WHERE username = ?";
        $stmt = $conn->prepare($check_username_query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $username_result = $stmt->get_result();
        $stmt->close();

        // Kiểm tra email đã tồn tại chưa
        $check_email_query = "SELECT id FROM users WHERE email = ?";
        $stmt = $conn->prepare($check_email_query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $email_result = $stmt->get_result();
        $stmt->close();

        if ($username_result->num_rows > 0) {
            $error = '<div class="error-message">Tên đăng nhập đã tồn tại</div>';
        } elseif ($email_result->num_rows > 0) {
            $error = '<div class="error-message">Email đã tồn tại</div>';
        } else {
            // Hash mật khẩu
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Chuẩn bị câu lệnh INSERT
            $insert_query = "INSERT INTO users (username, display_name, email, password_hash, bio, gender, role, created_at) 
                             VALUES (?, ?, ?, ?, ?, ?, 'user', NOW())";

            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("ssssss", $username, $display_name, $email, $password_hash, $bio, $gender);

            if ($stmt->execute()) {
                // Đăng ký thành công
                $user_id = $stmt->insert_id;

                // Tự động đăng nhập sau khi đăng ký
                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = $username;
                $_SESSION['display_name'] = $display_name;
                $_SESSION['role'] = 'user';

                $success = '<div class="success-message">Đăng ký thành công! Đang chuyển hướng...</div>';

                // Thêm JavaScript để chuyển hướng sau 2 giây
                echo '<script>
                        setTimeout(function() {
                            window.location.href = "index.php";
                        }, 2000);
                      </script>';
            } else {
                $error = '<div class="error-message">Có lỗi xảy ra, vui lòng thử lại</div>';
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Đăng ký Instagram</title>
    <style>
        .container {
            display: grid;
            grid-template-columns: 60% 40%;
            width: 100%;
            height: 100%;
            background-color: #f4f4f4;
            border: none;
            overflow: hidden;
        }

        img {
            border-radius: 20px;
            width: 300px;
            height: 300px;
            margin: auto;
        }

        .form-section {
            background-color: white;
            padding: 30px;
            margin: 10px 10px 10px 10px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 300px;
        }

        .logo {
            text-align: center;
            font-family: 'Brush Script MT', cursive;
            font-size: 40px;
            color: #262626;
            margin-bottom: 20px;
        }

        .subtitle {
            text-align: center;
            color: #8e8e8e;
            font-size: 16px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #262626;
            font-size: 14px;
            font-weight: 600;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #dbdbdb;
            border-radius: 3px;
            background-color: #fafafa;
            font-size: 14px;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #a8a8a8;
        }

        .submit-btn {
            width: 100%;
            padding: 10px;
            background-color: #0095f6;
            color: black;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            transition: background-color 0.3s;
        }

        .submit-btn:hover {
            background-color: #0081d6;
        }

        .error-message {
            background-color: #fee;
            color: #ed4956;
            padding: 12px;
            border-radius: 3px;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: center;
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 3px;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: center;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #dbdbdbff;
            color: #262626;
            font-size: 14px;
        }

        .login-link a {
            color: #0095f6;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .password-requirements {
            font-size: 12px;
            color: #8e8e8e;
            margin-top: 5px;
        }

        .gender-options {
            display: flex;
            gap: 10px;
        }

        .gender-option {
            flex: 1;
            text-align: center;
        }

        .gender-option input[type="radio"] {
            display: none;
        }

        .gender-option label {
            display: block;
            padding: 10px;
            border: 1px solid #dbdbdb;
            border-radius: 3px;
            cursor: pointer;
            background-color: #fafafa;
            transition: all 0.2s;
        }

        .gender-option input[type="radio"]:checked+label {
            background-color: #0095f6;
            color: white;
            border-color: #0095f6;
        }

        .bio-section {
            margin-top: 10px;
        }

        .bio-section textarea {
            resize: vertical;
            min-height: 80px;
            font-family: inherit;
        }
    </style>
</head>

<body>
    <div class="container">
        <img src="https://i.pinimg.com/736x/be/d1/f7/bed1f7141adb15f6762dde2e33ea653c.jpg" alt="Instagram">

        <div class="form-section">
            <div class="logo">Instagram</div>
            <div class="subtitle">Đăng ký để xem ảnh và video từ bạn bè.</div>

            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="post" action="signup.php">
                <div class="form-group">
                    <label>Tên hiển thị *</label>
                    <input type="text"
                        maxlength="50"
                        name="display_name"
                        placeholder="Nhập tên hiển thị"
                        value="<?php echo htmlspecialchars($display_name); ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input type="email"
                        maxlength="100"
                        name="email"
                        placeholder="Nhập email"
                        value="<?php echo htmlspecialchars($email); ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Tên đăng nhập *</label>
                    <input type="text"
                        maxlength="30"
                        name="username"
                        placeholder="Nhập tên đăng nhập"
                        value="<?php echo htmlspecialchars($username); ?>"
                        required>
                    <div class="password-requirements">Chỉ sử dụng chữ cái, số, dấu chấm và dấu gạch dưới.</div>
                </div>

                <div class="form-group">
                    <label>Giới tính *</label>
                    <div class="gender-options">
                        <div class="gender-option">
                            <input type="radio" id="male" name="gender" value="male" <?php echo ($gender == 'male') ? 'checked' : ''; ?> required>
                            <label for="male">Nam</label>
                        </div>
                        <div class="gender-option">
                            <input type="radio" id="female" name="gender" value="female" <?php echo ($gender == 'female') ? 'checked' : ''; ?>>
                            <label for="female">Nữ</label>
                        </div>
                        <div class="gender-option">
                            <input type="radio" id="other" name="gender" value="other" <?php echo ($gender == 'other') ? 'checked' : ''; ?>>
                            <label for="other">Khác</label>
                        </div>
                    </div>
                </div>

                <!-- <div class="form-group bio-section">
                    <label>Tiểu sử (không bắt buộc)</label>
                    <textarea name="bio"
                        placeholder="Giới thiệu về bản thân..."
                        maxlength="150"
                        rows="3"><?php echo htmlspecialchars($bio); ?></textarea>
                </div> -->

                <div class="form-group">
                    <label>Mật khẩu *</label>
                    <input type="password"
                        name="password"
                        placeholder="Nhập mật khẩu"
                        required>
                    <div class="password-requirements">Mật khẩu phải có ít nhất 6 ký tự bao gồm chữ, số, ký tự đặc biệt.</div>
                </div>

                <div class="form-group">
                    <input type="submit"
                        name="submit"
                        value="Đăng ký"
                        class="submit-btn">
                </div>
            </form>

            <div class="login-link">
                Bạn đã có tài khoản? <a href="login.php">Đăng nhập</a>
            </div>
        </div>
    </div>

    <script>
        // Xử lý reset form khi có lỗi
        document.addEventListener('DOMContentLoaded', function() {
            const errorElement = document.querySelector('.error-message');
            if (errorElement && errorElement.textContent.trim() !== '') {
                // Chỉ reset mật khẩu, giữ lại các trường khác để người dùng dễ sửa
                const passwordInput = document.querySelector('input[name="password"]');
                if (passwordInput) {
                    passwordInput.value = '';
                }

                // Focus vào trường đầu tiên có lỗi
                const firstInput = document.querySelector('input[required]');
                if (firstInput) {
                    firstInput.focus();
                }
            }

            // Validate password length khi nhập
            const passwordInput = document.querySelector('input[name="password"]');
            if (passwordInput) {
                passwordInput.addEventListener('input', function() {
                    if (this.value.length > 0 && this.value.length < 6) {
                        this.style.borderColor = '#ed4956';
                    } else {
                        this.style.borderColor = '#dbdbdb';
                    }
                });
            }

            // Validate username format
            const usernameInput = document.querySelector('input[name="username"]');
            if (usernameInput) {
                usernameInput.addEventListener('input', function() {
                    const usernamePattern = /^[a-zA-Z0-9._]+$/;
                    if (this.value.length > 0 && !usernamePattern.test(this.value)) {
                        this.style.borderColor = '#ed4956';
                        this.title = 'Chỉ được dùng chữ cái, số, dấu chấm và gạch dưới';
                    } else {
                        this.style.borderColor = '#dbdbdb';
                        this.title = '';
                    }
                });
            }

            // Validate email format
            const emailInput = document.querySelector('input[name="email"]');
            if (emailInput) {
                emailInput.addEventListener('blur', function() {
                    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (this.value.length > 0 && !emailPattern.test(this.value)) {
                        this.style.borderColor = '#ed4956';
                        this.title = 'Email không hợp lệ';
                    } else {
                        this.style.borderColor = '#dbdbdb';
                        this.title = '';
                    }
                });
            }

            // Kiểm tra giới tính đã chọn chưa
            const genderInputs = document.querySelectorAll('input[name="gender"]');
            const form = document.querySelector('form');

            form.addEventListener('submit', function(e) {
                let genderSelected = false;
                genderInputs.forEach(input => {
                    if (input.checked) genderSelected = true;
                });

                if (!genderSelected) {
                    e.preventDefault();
                    alert('Vui lòng chọn giới tính');
                }
            });
        });
    </script>
</body>

</html>