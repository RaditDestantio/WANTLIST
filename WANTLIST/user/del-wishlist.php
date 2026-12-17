
<?php
session_start();

// Mencegah halaman tersimpan di cache browser
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../config.php';

$db = new Database();

// Cek login dan role
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'user') {
    header("Location: ../index.php");
    exit;
}

$idUser = (int) $_SESSION['id'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Pastikan Wishlist milik User yang sedang login
$dataWishlist = $db->get('wishlist', [
    'id' => $id,
    'id_user' => $idUser
]);

if (!$dataWishlist) {
    header("Location: route.php?page=wishlist");
    exit;
}

// Proses hapus Wishlist
$db->del('wishlist', [
    'id' => $id,
    'id_user' => $idUser
]);

header("Location: route.php?page=wishlist");
exit;
