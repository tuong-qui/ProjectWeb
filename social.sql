-- social_schema.sql
-- Schema for a mini social network
-- MySQL / MariaDB (InnoDB, utf8mb4)
-- Run this file in a MySQL client (e.g., mysql CLI, MySQL Workbench)
-- NOTE: Adjust user privileges and environment as needed.

-- Create database
--DROP DATABASE IF EXISTS social_app;
CREATE DATABASE social_app CHARACTER SET = 'utf8mb4' COLLATE = 'utf8mb4_unicode_ci';
USE social_app;

-- 1. media: lưu thông tin ảnh/video nằm trong thư viện
CREATE TABLE IF NOT EXISTS media (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_user_id BIGINT UNSIGNED NULL,
  type ENUM('image','video','other') NOT NULL,
  url VARCHAR(1000) NOT NULL,
  filename VARCHAR(255),
  mime VARCHAR(100),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
  INDEX idx_media_owner (owner_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. users: tài khoản người dùng
CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  display_name VARCHAR(100) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  bio TEXT DEFAULT NULL,
  date_of_birth DATE,
  gender ENUM('male', 'female', 'other') DEFAULT 'other',
  phone VARCHAR(20),
  avatar_media_id BIGINT UNSIGNED DEFAULT NULL,
  cover_media_id BIGINT UNSIGNED DEFAULT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  -- Thống kê
  post_count INT DEFAULT 0,
  follower_count INT DEFAULT 0,
  following_count INT DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  INDEX idx_users_email (email),
  INDEX idx_display_name (display_name),
  INDEX idx_users_username (username),
  INDEX idx_is_active (is_active),

  CONSTRAINT fk_users_avatar
    FOREIGN KEY (avatar_media_id) REFERENCES media(id)
    ON DELETE SET NULL,

  CONSTRAINT fk_users_cover
    FOREIGN KEY (cover_media_id) REFERENCES media(id)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =========================================
-- USER PRIVACY (1-1)
-- =========================================
DROP TABLE IF EXISTS user_privacy;
CREATE TABLE user_privacy (
    user_id BIGINT UNSIGNED PRIMARY KEY,

    profile_visibility ENUM('public','follower','private') DEFAULT 'public',
    post_visibility ENUM('public','follower','private') DEFAULT 'public',
    comment_permission ENUM('everyone','follower','no_one') DEFAULT 'everyone',
    follow_permission ENUM('everyone','follower','no_one') DEFAULT 'everyone',
    tag_permission ENUM('everyone','follower','no_one') DEFAULT 'follower',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_privacy_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- USER SESSIONS
-- =========================================
DROP TABLE IF EXISTS user_sessions;
CREATE TABLE user_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    session_token CHAR(64) NOT NULL UNIQUE,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity_at TIMESTAMP NULL,
    expired_at TIMESTAMP NULL,

    CONSTRAINT fk_sessions_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. followers: theo dõi người dùng
CREATE TABLE IF NOT EXISTS followers (
  follower_id BIGINT UNSIGNED NOT NULL,
  following_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (follower_id, following_id),
  CONSTRAINT fk_followers_follower FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_followers_following FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. posts: bài viết
CREATE TABLE IF NOT EXISTS posts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  author_user_id BIGINT UNSIGNED DEFAULT NULL,
  content TEXT,
  like_count INT DEFAULT 0,
  comment_count INT DEFAULT 0,
  share_count INT DEFAULT 0,
  visibility ENUM('public','follower','private') NOT NULL DEFAULT 'public',
  is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_posts_author (author_user_id),
  INDEX idx_posts_created (created_at),
  INDEX idx_posts_visibility (visibility),
  CONSTRAINT fk_posts_author FOREIGN KEY (author_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. post_media: liên kết post với nhiều media
CREATE TABLE IF NOT EXISTS post_media (
  post_id BIGINT UNSIGNED NOT NULL,
  media_id BIGINT UNSIGNED NOT NULL,
  media_type ENUM('image', 'video', 'gif') DEFAULT 'image',
  caption VARCHAR(500),
  alt_text VARCHAR(200),
  PRIMARY KEY (post_id, media_id),
  CONSTRAINT fk_pm_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_pm_media FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. post_likes
CREATE TABLE IF NOT EXISTS post_likes (
  user_id BIGINT UNSIGNED NOT NULL,
  post_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, post_id),
  CONSTRAINT fk_pl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pl_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  INDEX idx_pl_post (post_id),
  INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. post_shares
CREATE TABLE IF NOT EXISTS post_shares (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  post_id BIGINT UNSIGNED NOT NULL,
  comment TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ps_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  INDEX idx_ps_post (post_id),
  INDEX idx_ps_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. comments: hỗ trợ reply bằng parent_comment_id
CREATE TABLE IF NOT EXISTS comments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id BIGINT UNSIGNED NOT NULL,
  author_user_id BIGINT UNSIGNED NOT NULL,
  parent_comment_id BIGINT UNSIGNED DEFAULT NULL,
  content TEXT NOT NULL,
  is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_author FOREIGN KEY (author_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_parent FOREIGN KEY (parent_comment_id) REFERENCES comments(id) ON DELETE SET NULL,
  INDEX idx_comments_post (post_id),
  INDEX idx_comments_author (author_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. comment_likes
CREATE TABLE IF NOT EXISTS comment_likes (
  user_id BIGINT UNSIGNED NOT NULL,
  comment_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, comment_id),
  CONSTRAINT fk_cl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cl_comment FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
  INDEX idx_cl_comment (comment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. post_tags
CREATE TABLE IF NOT EXISTS post_tags (
  post_id BIGINT UNSIGNED NOT NULL,
  tagged_user_id BIGINT UNSIGNED NOT NULL,
  tagged_by_user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (post_id, tagged_user_id),
  CONSTRAINT fk_pt_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_tagged FOREIGN KEY (tagged_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_by FOREIGN KEY (tagged_by_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. comment_tags
CREATE TABLE IF NOT EXISTS comment_tags (
  comment_id BIGINT UNSIGNED NOT NULL,
  tagged_user_id BIGINT UNSIGNED NOT NULL,
  tagged_by_user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (comment_id, tagged_user_id),
  CONSTRAINT fk_ct_comment FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
  CONSTRAINT fk_ct_tagged FOREIGN KEY (tagged_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ct_by FOREIGN KEY (tagged_by_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. password_resets: token reset mật khẩu
CREATE TABLE IF NOT EXISTS password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  token VARCHAR(255) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_pr_user (user_id),
  INDEX idx_token (token),
  INDEX idx_pr_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 15. notifications
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    actor_user_id BIGINT UNSIGNED NULL,
    type ENUM('like_post','like_comment','comment','follow','tag','system') NOT NULL,
    
    post_id BIGINT UNSIGNED NULL,
    comment_id BIGINT UNSIGNED NULL,
    
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_notif_user 
        FOREIGN KEY (user_id) REFERENCES users(id) 
        ON DELETE CASCADE,
        
    CONSTRAINT fk_notif_actor 
        FOREIGN KEY (actor_user_id) REFERENCES users(id) 
        ON DELETE SET NULL,
    
    CONSTRAINT fk_notif_post 
        FOREIGN KEY (post_id) REFERENCES posts(id) 
        ON DELETE CASCADE,
        
    CONSTRAINT fk_notif_comment 
        FOREIGN KEY (comment_id) REFERENCES comments(id) 
        ON DELETE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 16. admin_actions (audit)
DROP TABLE IF EXISTS admin_actions;
CREATE TABLE admin_actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_user_id BIGINT UNSIGNED NULL,
  action_type VARCHAR(100) NOT NULL,
  target_type VARCHAR(50),
  target_id BIGINT UNSIGNED,
  note TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_admin_action_user 
    FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- DỮ LIỆU MẪU (SEED DATA) CHO MẠNG XÃ HỘI MINI
-- =============================================

-- Tắt kiểm tra khóa ngoại tạm thời để làm sạch dữ liệu cũ (nếu có)
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE notifications;
TRUNCATE TABLE comment_likes;
TRUNCATE TABLE comments;
TRUNCATE TABLE post_shares;
TRUNCATE TABLE post_likes;
TRUNCATE TABLE post_media;
TRUNCATE TABLE posts;
TRUNCATE TABLE followers;
TRUNCATE TABLE user_sessions;
TRUNCATE TABLE user_privacy;
TRUNCATE TABLE users;
TRUNCATE TABLE media;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. TẠO MEDIA (Ảnh avatar, ảnh bìa, ảnh bài viết)
INSERT INTO media (id, type, url, filename, mime) VALUES
(1, 'image', 'https://i.pravatar.cc/150?img=1', 'avatar_admin.jpg', 'image/jpeg'),
(2, 'image', 'https://i.pravatar.cc/150?img=5', 'avatar_tuan.jpg', 'image/jpeg'),
(3, 'image', 'https://i.pravatar.cc/150?img=9', 'avatar_lan.jpg', 'image/jpeg'),
(4, 'image', 'https://picsum.photos/id/101/800/400', 'cover_default.jpg', 'image/jpeg'),
(5, 'image', 'https://picsum.photos/id/237/600/400', 'dog_post.jpg', 'image/jpeg'),
(6, 'image', 'https://picsum.photos/id/10/600/400', 'landscape_post.jpg', 'image/jpeg');

-- 2. TẠO USER
INSERT INTO users (id, username, display_name, email, password_hash, bio, gender, avatar_media_id, cover_media_id, role) VALUES
(1, 'admin', 'Quản Trị Viên', 'admin@social.com', '$2y$10$demoHashStringForAdmin', 'Tài khoản quản trị hệ thống', 'other', 1, 4, 'admin'),
(2, 'tuannguyen', 'Nguyễn Văn Tuấn', 'tuan@gmail.com', '$2y$10$demoHashStringForUser', 'Yêu công nghệ, thích lập trình 💻', 'male', 2, 4, 'user'),
(3, 'lanpham', 'Phạm Thị Lan', 'lan@gmail.com', '$2y$10$demoHashStringForUser', 'Sống xanh 🌱 | Yêu mèo 🐱', 'female', 3, 4, 'user'),
(4, 'hungtran', 'Trần Hùng', 'hung@gmail.com', '$2y$10$demoHashStringForUser', 'Freelancer Photographer 📸', 'male', NULL, NULL, 'user');

-- 3. TẠO SETTING RIÊNG TƯ
INSERT INTO user_privacy (user_id) VALUES (1), (2), (3), (4);

-- 4. TẠO FOLLOW
INSERT INTO followers (follower_id, following_id) VALUES
(2, 3), -- Tuấn -> Lan
(3, 2), -- Lan -> Tuấn
(4, 2); -- Hùng -> Tuấn

-- 5. TẠO BÀI VIẾT (POSTS)
INSERT INTO posts (id, author_user_id, content, visibility) VALUES
(1, 1, 'Chào mừng các bạn đến với mạng xã hội Mini Social! Mong mọi người tuân thủ quy tắc cộng đồng.', 'public'),
(2, 2, 'Hôm nay trời đẹp quá, xách laptop ra quán cafe làm việc thôi! ☕️', 'public'),
(3, 3, 'Mới nhận nuôi một bé cún siêu đáng yêu nè mọi người ơi ❤️', 'follower'),
(4, 2, 'Cần tìm người code chung dự án ReactJS, ai hứng thú inbox nhé!', 'public');

-- 6. GẮN ẢNH VÀO BÀI VIẾT
INSERT INTO post_media (post_id, media_id, media_type, caption) VALUES
(3, 5, 'image', 'Bé Lu lúc mới về nhà'),
(2, 6, 'image', 'View làm việc xịn xò');

-- 7. TẠO LIKE (Thả tim)
INSERT INTO post_likes (user_id, post_id) VALUES
(3, 2), -- Lan like bài Tuấn
(4, 2), -- Hùng like bài Tuấn
(2, 3), -- Tuấn like bài Lan
(1, 3); -- Admin like bài Lan

-- 8. TẠO COMMENT
INSERT INTO comments (id, post_id, author_user_id, content) VALUES
(1, 2, 3, 'Quán nào view đẹp thế Tuấn ơi?'),
(2, 2, 4, 'Cho xin địa chỉ với bro'),
(3, 3, 2, 'Cưng xỉu lun 😍');

-- Tạo Reply
INSERT INTO comments (post_id, author_user_id, parent_comment_id, content) VALUES
(2, 2, 1, 'Quán The Coffee House ở ngã tư nhé Lan!');

-- 9. TẠO THÔNG BÁO
INSERT INTO notifications (user_id, actor_user_id, type, post_id, comment_id) VALUES
(2, 3, 'comment', 2, 1);

INSERT INTO notifications (user_id, actor_user_id, type, post_id) VALUES
(3, 2, 'like_post', 3);

INSERT INTO notifications (user_id, actor_user_id, type) VALUES
(2, 4, 'follow');

-- =============================================
-- CẬP NHẬT COUNT THỦ CÔNG
-- =============================================

-- Cập nhật post_count cho users
UPDATE users SET post_count = 1 WHERE id = 1;  -- admin: 1 bài
UPDATE users SET post_count = 2 WHERE id = 2;  -- tuấn: 2 bài
UPDATE users SET post_count = 1 WHERE id = 3;  -- lan: 1 bài
UPDATE users SET post_count = 0 WHERE id = 4;  -- hùng: 0 bài

-- Cập nhật follower_count
UPDATE users SET follower_count = 0 WHERE id = 1;  -- admin: 0 follower
UPDATE users SET follower_count = 2 WHERE id = 2;  -- tuấn: 2 follower (lan, hùng)
UPDATE users SET follower_count = 1 WHERE id = 3;  -- lan: 1 follower (tuấn)
UPDATE users SET follower_count = 0 WHERE id = 4;  -- hùng: 0 follower

-- Cập nhật following_count
UPDATE users SET following_count = 0 WHERE id = 1;  -- admin: 0 following
UPDATE users SET following_count = 1 WHERE id = 2;  -- tuấn: 1 following (lan)
UPDATE users SET following_count = 1 WHERE id = 3;  -- lan: 1 following (tuấn)
UPDATE users SET following_count = 1 WHERE id = 4;  -- hùng: 1 following (tuấn)

-- Cập nhật like_count cho posts
UPDATE posts SET like_count = 0 WHERE id = 1;  -- bài 1: 0 like
UPDATE posts SET like_count = 2 WHERE id = 2;  -- bài 2: 2 like
UPDATE posts SET like_count = 2 WHERE id = 3;  -- bài 3: 2 like
UPDATE posts SET like_count = 0 WHERE id = 4;  -- bài 4: 0 like

-- Cập nhật comment_count cho posts
UPDATE posts SET comment_count = 0 WHERE id = 1;  -- bài 1: 0 comment
UPDATE posts SET comment_count = 3 WHERE id = 2;  -- bài 2: 3 comments
UPDATE posts SET comment_count = 1 WHERE id = 3;  -- bài 3: 1 comment
UPDATE posts SET comment_count = 0 WHERE id = 4;  -- bài 4: 0 comment