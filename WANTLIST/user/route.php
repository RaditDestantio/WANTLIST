<?php

// Mengambil halaman yang diminta
$page = $_GET['page'] ?? 'dashboard';

// Mengatur halaman yang boleh diakses
switch ($page) {

    case 'dashboard':
        require_once 'index.php';
        break;

    case 'wishlist':
        require_once 'wishlist.php';
        break;

    case 'tabungan':
        require_once 'tabungan.php';
        break;

    case 'form_wishlist':
        require_once 'form-wishlist.php';
        break;

    default:
        require_once 'index.php';
        break;
}

?>
