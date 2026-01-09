
            
            <div class="post-card">

                <div class="post-header">
                    <img src="<?php echo $avatar; ?>" class="user-avatar">
                    <a href="profile.php?id=<?php echo $post['author_user_id']; // Hoặc user_id nếu có 
                                            ?>" class="user-name">
                        <?php echo $post['display_name']; ?>
                    </a>
                </div>

                <div class="post-images">
                    <?php
                    $post_id = $post['post_id'];
                    // Query lấy ảnh của bài này
                    $sql_img = "SELECT m.url FROM post_media pm 
                                JOIN media m ON pm.media_id = m.id 
                                WHERE pm.post_id = $post_id";
                    $result_img = $conn->query($sql_img);
                    // Lấy tất cả ảnh (nếu bài viết có nhiều ảnh)
                    $images = $result_img->fetch_all(MYSQLI_ASSOC);

                    foreach ($images as $img) {
                        echo "<img src='" . $img['url'] . "' loading='lazy'>";
                    }
                    ?>
                </div>

                <div class="post-footer">
                    <div class="action-icons">
                        <button
                            class="btn-like <?= $post['is_liked'] ? 'liked' : 'unliked' ?>"
                            data-post-id="<?= $post['post_id'] ?>"
                            data-liked="<?= $post['is_liked'] ?>"
                        >
                            <i class="<?= $post['is_liked'] ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                            <span class="like-count"><?= $post['like_count'] ?></span>
                        </button>
                        <span><i class="fa-regular fa-comment"></i> <?= $post['comment_count'] ?></span> 
                    </div>

                    <div class="caption">
                        <?php echo $post['content']; ?>
                    </div>

                    

                    <div class="comment-list">
                        <?php
                        $sql_cmt = "SELECT c.content, u.username 
                                    FROM comments c 
                                    JOIN users u ON c.author_user_id = u.id
                                    WHERE c.post_id = $post_id
                                    ORDER BY c.created_at ASC LIMIT 3";
                        $result_cmt = $conn->query($sql_cmt);
                        $comments = $result_cmt->fetch_all(MYSQLI_ASSOC);

                        foreach ($comments as $cmt) {
                            echo "<div class='comment-item'><b>" . $cmt['username'] . "</b> " . $cmt['content'] . "</div>";
                        }
                        ?>
                    </div>

                    <?php if ($post['comment_count'] > 3): ?>
                        <div style="color:#8e8e8e; font-size:13px; margin-top:5px; cursor:pointer">
                            <a href="comment.php?id=<?php $post['post_id']; ?>">Xem tất cả <?php echo $post['comment_count']; ?> bình luận</a>
                        </div>
                    <?php endif; ?>

                    <span class="time-ago"><?php echo $post['created_at']; ?></span>
                </div>
            </div>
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