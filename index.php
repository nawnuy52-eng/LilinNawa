<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        redirect_to('/Admin/MAIN_A/Home.php');
    }
    redirect_to('/User/Main_U/Home.php');
}

redirect_to('/Login/Login.php');
