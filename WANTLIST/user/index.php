<?php
session_start();
// Mencegah halaman tersimpan di cache browser
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../config.php';

// Memastikan hanya User yang bisa mengakses halaman ini
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'user') {
    header("Location: ../index.php");
    exit;
}

$db = new Database();

$idUser = (int) $_SESSION['id'];

// Mengambil jumlah wishlist
$dataWishlist = $db->sql("
    SELECT COUNT(*) AS total
    FROM wishlist
    WHERE id_user = $idUser
");

$totalWishlist = $dataWishlist[0]['total'] ?? 0;

// Mengambil jumlah tabungan
$dataTabungan = $db->sql("
    SELECT COALESCE(SUM(t.jumlah), 0) AS total
    FROM tabungan t
    INNER JOIN wishlist w ON t.id_wishlist = w.id
    WHERE w.id_user = $idUser
");

$totalTabungan = $dataTabungan[0]['total'] ?? 0;

// Mengambil daftar wishlist terbaru
$daftarWishlist = $db->sql("
    SELECT *
    FROM wishlist
    WHERE id_user = $idUser
    ORDER BY tanggal_dibuat DESC
    LIMIT 5
");

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard User | WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../css/style.css?v=2">
</head>

<body class="user-dashboard">

<!-- SIDEBAR -->
<aside class="sidebar">

    <a href="route.php?page=dashboard" class="sidebar-brand">
        WANT<span>LIST.</span>
    </a>

    <p class="sidebar-label">MENU UTAMA</p>

    <div class="sidebar-menu">

        <a href="route.php?page=dashboard" class="active">
            <i class="bi bi-grid"></i>
            Dashboard
        </a>

        <a href="route.php?page=wishlist">
            <i class="bi bi-heart"></i>
            Wishlist
        </a>

        <a href="route.php?page=tabungan">
            <i class="bi bi-wallet2"></i>
            Tabungan
        </a>

    </div>

    <div class="sidebar-bottom">

        <div class="user-info">

            <div class="user-avatar">
                <i class="bi bi-person"></i>
            </div>

            <div>
                <div class="user-name">
                    <?= htmlspecialchars($_SESSION['user']); ?>
                </div>

                <div class="user-role">
                    Pengguna WANTLIST
                </div>
            </div>

        </div>

        <div class="sidebar-menu">

            <a href="../logout.php" class="logout-link">
                <i class="bi bi-box-arrow-left"></i>
                Logout
            </a>

        </div>

    </div>

</aside>

<!-- KONTEN UTAMA -->
<main class="main-content">

    <div class="dashboard-heading">

        <h3>Dashboard</h3>

        <p>
            Selamat datang di WANTLIST.
            Kelola rencana pembelianmu di sini.
        </p>

    </div>

    <!-- RINGKASAN -->
    <div class="row g-3 mb-4">

        <div class="col-md-6">

            <div class="dashboard-card">

                <div class="card-icon icon-blue">
                    <i class="bi bi-heart"></i>
                </div>

                <p>Total Wishlist</p>

                <h3><?= $totalWishlist; ?></h3>

                <span>Barang yang direncanakan</span>

            </div>

        </div>

        <div class="col-md-6">

            <div class="dashboard-card">

                <div class="card-icon icon-green">
                    <i class="bi bi-wallet2"></i>
                </div>

                <p>Total Tabungan</p>

                <h3><?= rupiah($totalTabungan); ?></h3>

                <span>Akumulasi seluruh tabungan</span>

            </div>

        </div>

    </div>

    <!-- WISHLIST TERBARU -->
    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

            <div>
                <h5>Wishlist Terbaru</h5>

                <p class="text-muted mb-0">
                    Daftar barang yang ingin kamu beli.
                </p>
            </div>
        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Nama Barang</th>
                        <th>Target Harga</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($daftarWishlist) > 0) { ?>

                        <?php foreach ($daftarWishlist as $barang) { ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($barang['nama_barang']); ?>
                                </td>

                                <td>
                                    <?= rupiah($barang['target_harga']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(ucfirst($barang['prioritas'])); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $barang['status']))); ?>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Belum ada barang di wishlist.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
