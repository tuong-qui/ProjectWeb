<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Instagram</title>
  <!-- Link đến Bootstrap CSS -->
  <!-- <link rel="stylesheet" href="bootstrap.min.css"> -->
  <style>
    body {
    margin: 0;
    padding: 0;
    background-color: #fafafa;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    min-height: 100vh;
  }
    .container {
      display: grid;
      grid-template-columns: 20% 50% 30%;
      padding: 10px;
      margin: 0;
      
    }
    .container-post {
            max-width: 600px;
            margin: 10px auto;
        }

        .post-card {
            background: #fff;
            border: none;
            border-radius: 8px;
            margin-bottom: 24px;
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
            margin-right: 10px;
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

        .btn-like.liked {
            color: #e0245e;
        }

        .btn-like.unliked {
            color: #000000ff;
        }

        .btn-like i {
            margin-right: 5px;
        }
        
  </style>
</head>

<body>
    

  <?php
// 1. Khởi động session và kiểm tra đăng nhập
// (File check_login.php đã có session_start, nên không cần gọi lại nếu include nó)

require_once 'check_login.php';

// 2. Kết nối CSDL
require_once 'config.php';

// 3. Lấy ID người dùng hiện tại từ Session (Do file login.php đã lưu)
$current_user_id = $_SESSION['user_id'];

// --- XỬ LÝ LOGIC LẤY DỮ LIỆU NEWS FEED ---

// Bước 1: Viết câu SQL lấy bài viết.
// Logic: Lấy bài từ những người mà $current_user_id đang theo dõi (bảng followers)
// JOIN với users để lấy tên, JOIN với media để lấy Avatar.
$sql_posts = "SELECT 
                p.id as post_id,
                p.author_user_id,
                p.content,
                p.created_at,
                p.like_count,
                p.comment_count,
                u.display_name,
                u.username,
                m.url as avatar_url,
                (
                    SELECT COUNT(*) 
                    FROM post_likes pl
                    WHERE pl.post_id = p.id
                    AND pl.user_id = $current_user_id
                ) AS is_liked
              FROM posts p
              JOIN followers f ON p.author_user_id = f.following_id
              JOIN users u ON p.author_user_id = u.id
              LEFT JOIN media m ON u.avatar_media_id = m.id
              WHERE f.follower_id = $current_user_id 
              AND p.is_deleted = 0
              ORDER BY p.created_at DESC";

// Bước 2: Thực thi lấy danh sách bài viết (Dùng phong cách của thầy: fetch_all)
$result = $conn->query($sql_posts);
$posts = [];
if ($result) {
    $posts = $result->fetch_all(MYSQLI_ASSOC);
}
?>

  <div class="container" >
    <div >
      <?php require_once 'header.php'; ?>
    </div>

    <div class="container-post ">
        <div class="search-main-container" id="search-panel" style="display:none;">
            <!-- <input type="text" id="search-input" placeholder="Tìm kiếm tài khoản...">
            <div id="search-results"></div> -->
            <?php require_once 'search.php'; ?>
        </div>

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

        <?php if (empty($posts)) { ?>
            <div style="text-align:center; margin-top:50px; color:gray;">
                <h3>📭 Bảng tin trống</h3>
                <p>Hãy theo dõi thêm bạn bè để thấy bài viết của họ!</p>
                <a href="search.php" class="btn btn-primary">Tìm bạn bè</a>
            </div>
        <?php } ?>

    </div>

    <div>
      <?php require_once 'follow.php'; ?>
    </div>

  </div>

  <!-- Link đến Bootstrap JS và Popper.js (cần thiết cho các chức năng của Bootstrap) -->
  <script src="jquery-3.2.1.slim.min.js"></script>
  <script src="popper.min.js"></script>
  <script src="bootstrap.min.js"></script>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
$('.btn-like').click(function () {
    let btn = $(this);
    let postId = btn.data('post-id');
    let liked = btn.data('liked'); // 1 hoặc 0

    $.ajax({
        url: 'like_ajax.php',
        type: 'POST',
        dataType: 'json',
        data: {
            post_id: postId,
            action: 'like_post'
        },
        success: function (res) {
            if (res.liked !== undefined) {
                // Cập nhật trạng thái nút
                btn.data('liked', res.liked);
                if (res.liked == 1) {
                    btn.removeClass('unliked').addClass('liked');
                    btn.find('i').removeClass('fa-regular').addClass('fa-solid');
                } else {
                    btn.removeClass('liked').addClass('unliked');
                    btn.find('i').removeClass('fa-solid').addClass('fa-regular');
                }
                btn.find('.like-count').text(res.like_count);
            }
        },
        error: function() {
            alert('Có lỗi xảy ra');
        }
    });
});
</script>
<script>
$('#btn-search').click(function (e) {
    e.preventDefault();
    $('#search-panel').toggle();
});
</script>


</body>

</html>
