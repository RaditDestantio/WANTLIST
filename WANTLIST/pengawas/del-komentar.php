
<?php
session_start();

// Mencegah halaman tersimpan di cache browser
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../config.php';

$db = new Database();

// Memastikan hanya Pengawas yang bisa mengakses
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pengawas') {
    header("Location: ../index.php");
    exit;
}

$idPengawas = (int) $_SESSION['id'];
$idWishlist = isset($_GET['id_wishlist']) ? (int) $_GET['id_wishlist'] : 0;
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Memastikan Wishlist milik User yang diawasi
$dataWishlist = $db->sql("
    SELECT w.id
    FROM wishlist w
    INNER JOIN users u ON w.id_user = u.id
    WHERE w.id = $idWishlist
    AND u.id_pengawas = $idPengawas
");

if (empty($dataWishlist)) {
    header("Location: wishlist.php");
    exit;
}

// Memastikan komentar milik Pengawas yang sedang login
$dataKomentar = $db->get('komentar', [
    'id' => $id,
    'id_wishlist' => $idWishlist,
    'id_pengawas' => $idPengawas
]);

if (!$dataKomentar) {
    header("Location: komentar.php?id=$idWishlist");
    exit;
}

// Proses hapus komentar
$db->del('komentar', [
    'id' => $id,
    'id_wishlist' => $idWishlist,
    'id_pengawas' => $idPengawas
]);

header("Location: komentar.php?id=$idWishlist");
exit;
