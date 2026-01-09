
<?php
require_once 'check_login.php';
require_once 'config.php';

$current_user_id = $_SESSION['user_id'];

$sql_users = "SELECT 
                u.id,
                u.display_name,
                u.username,
                m.url AS avatar_url,
                (SELECT COUNT(*) 
                 FROM followers 
                 WHERE follower_id = $current_user_id 
                 AND following_id = u.id) AS trang_thai_follow
              FROM users u
              LEFT JOIN media m ON u.avatar_media_id = m.id
              WHERE u.id != $current_user_id
              LIMIT 5";

$result = $conn->query($sql_users);
$list_users = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>

    <style>
        .container-follow { 
            max-width: 400px; 
            margin: 20px auto; 
            background: #fff; 
            padding: 20px; 
            border: none; 
            right: 0;
        }
        
        .user-item { 
            display: flex; 
            align-items: center; 
            justify-content: space-between; 
            padding: 15px 0; 
            border-bottom: 1px solid #eee; 
        }
        
        .user-info { display: flex; align-items: center; }
        
        .avatar { 
            width: 45px; height: 45px; 
            border-radius: 50%; 
            object-fit: cover; 
            margin-right: 15px; 
            border: 1px solid #ddd; 
        }
        
        .name { 
            font-weight: bold; 
            font-size: 14px; 
            display: block; 
            color: #262626; 
            text-decoration: none; 
        }
        
        .username { color: #8e8e8e; font-size: 13px; }
        
        .btn-action { font-size: 13px; font-weight: bold; padding: 5px 20px; border-radius: 4px; cursor: pointer; border:none;}
        
        .btn-primary-custom { background-color: #0095f6; color: white; } 
        .btn-secondary-custom { background-color: #efefef; color: black; border: 1px solid #dbdbdb; } 
    </style>


<div class="container-follow">
    <h5>Gợi ý cho bạn</h5>

    <?php foreach ($list_users as $user): ?>
        <?php
        $avatar = $user['avatar_url'] ?: 'https://i.pinimg.com/736x/c6/e5/65/c6e56503cfdd87da299f72dc416023d4.jpg';
        ?>

        <div class="user-item">
            <div class="user-info">
                <img src="<?= $avatar ?>" class="avatar">
                <div>
                    <a href="profile.php?id=<?= $user['id'] ?>" class="name">
                        <?= $user['display_name'] ?>
                    </a>
                    <span class="username">@<?= $user['username'] ?></span>
                </div>
            </div>

            <button
                class="btn-action <?= $user['trang_thai_follow'] ? 'btn-secondary-custom' : 'btn-primary-custom' ?>"
                data-user-id="<?= $user['id'] ?>"
                data-action="<?= $user['trang_thai_follow'] ? 'unfollow' : 'follow' ?>"
            >
                <?= $user['trang_thai_follow'] ? 'Đang theo dõi' : 'Theo dõi' ?>
            </button>
        </div>
    <?php endforeach; ?>
</div>


<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
$(document).ready(function () {

    $('.btn-action').on('click', function () {

        let btn = $(this);

        $.ajax({
            url: 'follow_ajax.php',
            type: 'POST',
            dataType: 'json',
            data: {
                target_id: btn.data('user-id'),
                action: btn.data('action')
            },
            success: function (res) {

                if (res.status === 'followed') {
                    btn.text('Đang theo dõi')
                       .data('action', 'unfollow')
                       .removeClass('btn-primary-custom')
                       .addClass('btn-secondary-custom');
                }

                if (res.status === 'unfollowed') {
                    btn.text('Theo dõi')
                       .data('action', 'follow')
                       .removeClass('btn-secondary-custom')
                       .addClass('btn-primary-custom');
                }
            },
            error: function () {
                alert('Lỗi kết nối server');
            }
        });
    });

});
</script>
