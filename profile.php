<!DOCTYPE html>
<html lang="en">

<head>
    <style>
        .container {
            display: grid;
            grid-template-columns: 20% 80%;
            padding: 10px;
            margin: 0;

        }

        .container-post {
            max-width: 600px;
            margin: 10px auto;
        }

        .post-card {
            background: #fff;
            border-radius: 8px;
            margin-bottom: 24px;
            border: 1px #585353ff;
        }

        /* Header bài viết */
        .post-header {
            padding: 14px;
            padding-bottom: 5px;
            display: flex;
            align-items: center;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            margin-left: 10px;
            border: 1px solid #eee;
        }

        .user-name {
            font-weight: 600;
            font-size: 18px;
            color: #262626;
            text-decoration: none;
        }

        .user-name:hover {
            text-decoration: underline;
        }

        /* Hình ảnh bài viết */
        .post-images img {
            width: 100%;
            display: block;
            border-top: 1px solid #efefef;
            border-bottom: 1px solid #efefef;
        }

        /* Footer tương tác */
        .post-footer {
            padding: 5px;
            margin: 5px;
            font-size: 18px;
        }

        .action-icons {
            font-size: 18px;
            margin-bottom: 8px;
            cursor: pointer;

        }

        .action-icons span {
            margin-right: 15px;
        }

        .action-icons span:hover {
            color: #8e8e8e;
        }

        .caption {
            margin: 10px;
        }

        /* Bình luận */
        .comment-list {
            color: #333;
        }

        .comment-item {
            margin-bottom: 4px;
        }

        .comment-item b {
            font-weight: 600;
            margin-right: 5px;
        }

        .time-ago {
            font-size: 12px;
            color: #8e8e8e;
            text-transform: uppercase;
            margin-top: 10px;
            display: block;
        }

        .btn-like {
            font-size: 13px;
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            background: transparent;
        }

        .profile-header-main {
            display: grid;
            grid-template-columns: 20% 80%;
        }

        .profile-cover {
            width: 100%;
            height: 250px;
            background-color: #f0f2f5;
            border-radius: 0 0 8px 8px;
            overflow: hidden;
            position: relative;
        }

        .profile-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Điều chỉnh lại header để ảnh đại diện nổi lên */
        .profile-header {
            display: flex;
            padding: 0 20px 20px 20px;
            /* Giảm padding top */
            gap: 40px;
            position: relative;
            margin-top: -50px;
            /* Đẩy ảnh đại diện lên trên ảnh bìa */
        }

        .avatar-section img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #fff;
            /* Thêm viền trắng cho avatar */
            background: #fff;
            margin-left: 100px;

        }

        .stats-row {
            display: flex;
            gap: 15px;
            list-style: none;
            padding: 0;
            margin: 10px 0;
            color: #65676b;
        }

        .user-detail {
            margin-right: 300px;
        }
    </style>
</head>

<body>
    <?php
    require_once 'check_login.php';
    require_once 'config.php';

    // Xác định user đang xem (xem mình hay xem người khác)
    $user_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)$_SESSION['user_id'];

    $current_user_id = (int)$_SESSION['user_id'];
    $profile_user_id = (int)$user_id; // user đang xem
    // 2. Query lấy thông tin User (bao gồm Avatar và Cover)
    $sql_user = "SELECT u.*, m1.url AS avatar_url, m2.url AS cover_url 
             FROM users u 
             LEFT JOIN media m1 ON u.avatar_media_id = m1.id 
             LEFT JOIN media m2 ON u.cover_media_id = m2.id 
             WHERE u.id = $user_id";
    $res_user = $conn->query($sql_user);
    $user_data = $res_user->fetch_assoc();

    if (!$user_data) die("Người dùng không tồn tại."); ?>

    <div class="container">
        <div>
            <?php require_once 'header.php'; ?>
        </div>
        <div class="profile-wrapper">
            <div class="profile-cover">
                <img src="<?= $user_data['cover_url'] ?: 'https://via.placeholder.com/800x250' ?>">
            </div>
            <div class="profile-header-main">
                <div class="avatar-section">
                    <img src="<?= $user_data['avatar_url'] ?: 'https://via.placeholder.com/160' ?>">
                </div>
                <div class="user-detail">
                    <div class="name-action-row">
                        <h1><?= $user_data['display_name']; ?></h1>
                        <span style="font-size: 18px, font-style: italic "><?= $user_data['bio']; ?></span>
                    </div>
                    <div class="action-btns">
                        <?php if ($user_id == $current_user_id): ?>
                            <button class="btn btn-gray btn-sm" onclick="location.href='settings.php'">
                                <i class="fa-solid fa-pen"></i> Chỉnh sửa
                            </button>
                        <?php else: ?>
                            <button class="btn btn-primary btn-sm" onclick="location.href='follow.php'">Theo dõi</button>
                        <?php endif; ?>
                    </div>

                    <p style="color: #65676b; margin: 5px 0;">@<?= htmlspecialchars($user_data['username']) ?></p>
                    <?php
                    // 3. Thống kê số lượng
                    $total_followers = $conn->query("SELECT COUNT(*) FROM followers WHERE following_id = $user_id")->fetch_row()[0];
                    $total_following = $conn->query("SELECT COUNT(*) FROM followers WHERE follower_id = $user_id")->fetch_row()[0];
                    $total_posts = $conn->query("SELECT COUNT(*) FROM posts WHERE author_user_id = $user_id AND is_deleted = 0")->fetch_row()[0];
                    ?>
                    <ul class="stats-row">
                        <li><b><?= $total_posts ?></b> bài viết</li>
                        <li><b><?= $total_followers ?></b> người theo dõi</li>
                        <li><b><?= $total_following ?></b> đang theo dõi</li>
                    </ul>
                </div>
            </div>



            <?php
            $sql_posts = "SELECT 
                p.id AS post_id,
                p.content,
                p.created_at,
                p.author_user_id,

                u.username,
                u.display_name,
                u.avatar_media_id,

                -- avatar
                m.url AS avatar_url,

                -- số like
                (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.id) AS like_count,

                -- số comment
                (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count,

                -- user hiện tại đã like chưa
                EXISTS (
                    SELECT 1 FROM post_likes pl2 
                    WHERE pl2.post_id = p.id 
                    AND pl2.user_id = $current_user_id
                ) AS is_liked

            FROM posts p
            JOIN users u ON p.author_user_id = u.id
            LEFT JOIN media m ON u.avatar_media_id = m.id
            WHERE p.author_user_id = $profile_user_id
            AND p.is_deleted = 0
            ORDER BY p.created_at DESC
            ";

            $result = $conn->query($sql_posts);
            $posts = [];
            if ($result) {
                $posts = $result->fetch_all(MYSQLI_ASSOC);
            }
            ?>

            <div class="container-post ">
                <?php
                // --- VÒNG LẶP HIỂN THỊ TỪNG BÀI VIẾT ---
                foreach ($posts as $post) {
                    if (!empty($post['post_id'])) {
                        // Xử lý avatar mặc định nếu user chưa có ảnh
                        $avatar = $post['avatar_url'] ? $post['avatar_url'] : 'https://i.pinimg.com/736x/c6/e5/65/c6e56503cfdd87da299f72dc416023d4.jpg'; // Ảnh mặc định
                        require 'post.php';
                    }
                } // Kết thúc vòng lặp
                ?>

            </div>
        </div>
    </div>

</body>

</html>