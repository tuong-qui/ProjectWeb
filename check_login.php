<?php
// session_start();

// // if (!isset($_SESSION['user_id'])) {
// //     $current_url = $_SERVER['REQUEST_URI'];
// //     header("Location: login.php?redirect=" . urlencode($current_url));
// //     exit();
// // }

session_start();

if (!isset($_SESSION['user_id'])) {

    // ⚠️ DEV MODE - TỰ ĐỘNG LOGIN
    $_SESSION['user_id'] = 2; // user Tuấn
    $_SESSION['username'] = 'tuannguyen';
    $_SESSION['role'] = 'user';

    // Nếu là production thì redirect
    // header('Location: login.php');
    // exit;
}

?>