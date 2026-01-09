<?php
require_once 'check_login.php';
require_once 'config.php';

header('Content-Type: application/json');

$current_user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'invalid_request']);
    exit;
}

$target_id = (int) ($_POST['target_id'] ?? 0);
$action    = $_POST['action'] ?? '';

if ($target_id <= 0) {
    echo json_encode(['status' => 'invalid_user']);
    exit;
}

/* ===== FOLLOW ===== */
if ($action === 'follow') {

    $conn->query("INSERT IGNORE INTO followers (follower_id, following_id)
                  VALUES ($current_user_id, $target_id)");

    $conn->query("UPDATE users 
                  SET following_count = following_count + 1
                  WHERE id = $current_user_id");

    $conn->query("UPDATE users 
                  SET follower_count = follower_count + 1
                  WHERE id = $target_id");

    echo json_encode(['status' => 'followed']);
    exit;
        }

/* ===== UNFOLLOW ===== */
if ($action === 'unfollow') {

    $conn->query("DELETE FROM followers
                  WHERE follower_id = $current_user_id
                  AND following_id = $target_id");

    $conn->query("UPDATE users 
                  SET following_count = following_count - 1
                  WHERE id = $current_user_id");

    $conn->query("UPDATE users 
                  SET follower_count = follower_count - 1
                  WHERE id = $target_id");

    echo json_encode(['status' => 'unfollowed']);
    exit;
}

echo json_encode(['status' => 'error']);
exit;
