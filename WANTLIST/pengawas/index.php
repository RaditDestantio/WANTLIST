<?php
session_start();

// Mencegah halaman tersimpan di cache browser
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../config.php';

// Memastikan hanya Pengawas yang bisa mengakses halaman ini
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pengawas') {
    header("Location: ../index.php");
    exit;
}

$db = new Database();

$idPengawas = (int) $_SESSION['id'];

// Menghitung jumlah User yang diawasi
$dataUser = $db->sql("
    SELECT COUNT(*) AS total
    FROM users
    WHERE id_pengawas = $idPengawas
    AND role = 'user'
");

$totalUser = $dataUser[0]['total'] ?? 0;

// Menghitung jumlah Wishlist
$dataWishlist = $db->sql("
    SELECT COUNT(*) AS total
    FROM wishlist w
    INNER JOIN users u ON w.id_user = u.id
    WHERE u.id_pengawas = $idPengawas
");

$totalWishlist = $dataWishlist[0]['total'] ?? 0;

// Menghitung seluruh tabungan User
$dataTabungan = $db->sql("
    SELECT COALESCE(SUM(t.jumlah), 0) AS total
    FROM tabungan t
    INNER JOIN wishlist w ON t.id_wishlist = w.id
    INNER JOIN users u ON w.id_user = u.id
    WHERE u.id_pengawas = $idPengawas
");

$totalTabungan = $dataTabungan[0]['total'] ?? 0;

// Mengambil Wishlist terbaru
$daftarWishlist = $db->sql("
    SELECT w.*, u.user AS nama_user
    FROM wishlist w
    INNER JOIN users u ON w.id_user = u.id
    WHERE u.id_pengawas = $idPengawas
    ORDER BY w.tanggal_dibuat DESC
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
    <title>Dashboard Pengawas | WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=5">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

</head>

<body class="pengawas-dashboard">
<!-- Sidebar -->
<div class="sidebar">
    <h4>WANTLIST</h4>

    <a href="route.php?page=dashboard" class="active">
        <i class="bi bi-speedometer2 me-2"></i>
        Dashboard
    </a>

    <a href="route.php?page=wishlist">
        <i class="bi bi-card-list me-2"></i>
        Lihat Wishlist User
    </a>

    <a href="route.php?page=tabungan">
        <i class="bi bi-wallet2 me-2"></i>
        Monitoring Tabungan
    </a>

    <a href="../logout.php" class="logout-link">
        <i class="bi bi-box-arrow-left"></i>
        Logout
    </a>
</div>


<!-- Konten Dashboard -->
<div class="content">

    <div class="dashboard-heading">
        <h3>Dashboard Pengawas</h3>
        <p class="text-muted">
            Selamat datang, <?= htmlspecialchars($_SESSION['user']); ?>.
            Pantau Wishlist dan perkembangan tabungan User yang kamu awasi.
        </p>
    </div>

    <!-- Ringkasan Data -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="dashboard-card">
                <p>Total User</p>
                <h3><?= $totalUser; ?></h3>
                <span>User yang diawasi</span>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dashboard-card">
                <p>Total Wishlist</p>
                <h3><?= $totalWishlist; ?></h3>
                <span>Seluruh barang yang direncanakan</span>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dashboard-card">
                <p>Total Tabungan</p>
                <h3><?= rupiah($totalTabungan); ?></h3>
                <span>Akumulasi tabungan seluruh User</span>
            </div>
        </div>

    </div>

    <!-- Wishlist Terbaru -->
    <div class="content-card">

        <div class="mb-3">
            <h5>Wishlist Terbaru</h5>
            <p class="text-muted mb-0">
                Rencana pembelian dari User yang diawasi.
            </p>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>Nama User</th>
                        <th>Nama Barang</th>
                        <th>Target Harga</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($daftarWishlist)) { ?>

                        <?php foreach ($daftarWishlist as $barang) { ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($barang['nama_user']); ?>
                                </td>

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
                            <td colspan="5" class="text-center text-muted py-4">
                                Belum ada Wishlist dari User yang diawasi.
                            </td>
                        </tr>

                    <?php } ?>
                </tbody>

            </table>
        </div>

    </div>

</div>

</body>
</html>
