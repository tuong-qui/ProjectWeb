
    <!-- Font Awesome icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 300px;
            height: 100vh;
            background: #fff;
            border-right: 1px solid #dbdbdb;
            padding: 20px 12px;
            box-sizing: border-box;
        }

        .menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .menu li {
            margin-bottom: 12px;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 12px;
            text-decoration: none;
            color: #000;
            border-radius: 8px;
            font-size: 20px;
            height: 30px;
        }

        .menu a:hover {
            background-color: #f2f2f2;
            text-decoration: dashed;
        }

        .menu i {
            font-size: 20px;
            width: 24px;
            text-align: center;
        }

        .profile-img {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            object-fit: cover;
        }

        /* ===== CONTENT OFFSET ===== */
        .main-content {
            margin-left: 240px;
            padding: 20px;
        }
        .logo {
            font-family: 'Trebuchet MS', 'Lucida Sans Unicode', 'Lucida Grande', 'Lucida Sans', Arial, sans-serif;
            font-size: 45px;
            margin-bottom: 30px;
            text-decoration: none;
            color: #000;
        }
    </style>


    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar">
        <a href="index.php" class="logo">Instagram</a>

        <ul class="menu">
            <li>
                <a href="index.php">
                    <i class="fa-solid fa-house"></i>
                    Home
                </a>
            </li>

            <li>
                <!-- <a href="search.php">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Search
                </a> -->
                <a href="#" id="btn-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Search
                </a>


            </li>

            <li>
                <a href="notifications.php">
                    <i class="fa-regular fa-heart"></i>
                    Notifications
                </a>
            </li>

            <li>
                <a href="create_post.php">
                    <i class="fa-solid fa-plus"></i>
                    Create
                </a>
            </li>

            <li>
                <a href="profile.php" target = "_self">
                    <!-- <img src="<?php echo $avatar; ?>" class="user-avatar"> -->
                    <?php 
                        $user_id = $_SESSION['user_id'];
                        $sql = "SELECT m.url as avatar_url 
                        FROM users u
                        JOIN media m ON u.avatar_media_id = m.id
                        WHERE u.id = $user_id ";

                        $result = $conn->query($sql);
                        if ($result) {
                            $ava = $result->fetch_assoc();
                        }
                    ?>
                    <img src="<?= $ava['avatar_url'] ?>" class="user-avatar">

                    Profile
                </a>
            </li>

            <li class="nav-item">
                <?php
                $role = $_SESSION['role'] ?? 'user';

                if ($role === 'admin') {
                    echo "<a href='admin.php'>Trang quản trị</a>";
                }
                ?>

            </li>
            
            <li>
                <a href="reset_pass.php?id=<?=  $_SESSION['user_id']; ?>">
                    <i class="fa-solid fa-key"></i>
                    Thay đổi mật khẩu

                </a>
            </li>
            
            <li>
                <a href="reset_pass.php">
                    <i class="fa-solid fa-pen"></i>
                    Thay đổi thông tin cá nhân

                </a>
            </li>

            <li>
                <a href="logout.php">
                    <i class="fa-solid fa-bars"></i>
                    Đăng xuất
                </a>
            </li>
        </ul>
    </div>