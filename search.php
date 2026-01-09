<?php
require_once "config.php";
require_once "check_login.php";

$keyword = isset($_GET['query']) ? trim($_GET['query']) : '';

$results = [];
if ($keyword !== '') {
    $stmt = $conn->prepare("SELECT u.id, u.username, u.display_name, u.email, m.url as avatar 
                            FROM users u 
                            LEFT JOIN media m ON u.avatar_media_id = m.id 
                            WHERE (u.display_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?) 
                            AND u.is_deleted = 0 
                            LIMIT 15");
    $search_term = "%$keyword%";
    $stmt->bind_param("sss", $search_term, $search_term, $search_term);
    $stmt->execute();
    $results = $stmt->get_result();
}
?>

<style>
    /* Container chính sát lên trên */
    .search-main-container {
        max-width: 600px;
        margin: 10px auto;
        /* Giảm margin top từ 40px xuống 10px */
        padding: 0 15px;
    }

    /* Form tìm kiếm nằm ngang và gọn gàng */
    .search-form-wrapper {
        display: flex;
        gap: 8px;
        margin-bottom: 20px;
        background: #fff;
        padding: 10px 0;
        position: sticky;
        /* Giữ thanh tìm kiếm khi cuộn nếu cần */
        top: 0;
        z-index: 10;
    }

    .search-input-group {
        flex-grow: 1;
    }

    .search-input-group input {
        width: 100%;
        padding: 10px 15px;
        border: 1px solid #dbdbdb;
        border-radius: 8px;
        background-color: #efefef;
        /* Màu nền nhạt giống Instagram */
        font-size: 14px;
        outline: none;
    }

    .btn-search-submit {
        background-color: #0095f6;
        color: white;
        border: none;
        padding: 0 15px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
    }

    .btn-search-submit:hover {
        background-color: #1877f2;
    }

    /* Kết quả tìm kiếm */
    .search-results-box {
        margin-top: 10px;
    }

    .search-user-item {
        display: flex;
        align-items: center;
        padding: 12px 8px;
        text-decoration: none;
        color: #262626;
        border-radius: 8px;
        transition: background 0.1s;
    }

    .search-user-item:hover {
        background-color: #fafafa;
    }

    .search-user-item img {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        margin-right: 12px;
    }

    .u-name {
        font-weight: 600;
        display: block;
        font-size: 14px;
    }

    .d-name {
        color: #8e8e8e;
        font-size: 14px;
    }

    .go-icon {
        margin-left: auto;
        color: #8e8e8e;
        font-size: 12px;
    }
</style>

<div class="search-main-container">
    <form action="search.php" method="GET" class="search-form-wrapper">
        <div class="search-input-group">
            <input type="text" name="query" id="search-input" placeholder="Tìm kiếm tài khoản..." value="<?php echo htmlspecialchars($keyword); ?>" autofocus>
            <div id="search-results"></div>
        </div>
        <button type="submit" class="btn-search-submit">Tìm kiếm</button>
    </form>

    <div class="search-results-box">
        <?php if ($keyword !== ''): ?>
            <?php if ($results && $results->num_rows > 0): ?>
                <?php while ($row = $results->fetch_assoc()): ?>
                    <a href="profile.php?id=<?php echo $row['id']; ?>" class="search-user-item">
                        <img src="<?php echo $row['avatar'] ?: 'https://via.placeholder.com/150'; ?>" alt="Avatar">
                        <div class="user-text-info">
                            <span class="u-name"><?php echo htmlspecialchars($row['username']); ?></span>
                            <span class="d-name"><?php echo htmlspecialchars($row['display_name']); ?></span>
                        </div>
                        <div class="go-icon">Xem hồ sơ ></div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #8e8e8e; font-size: 14px;">Không tìm thấy kết quả.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>