
<?php
session_start();
require_once '../config.php';

// Memastikan hanya Pengawas yang bisa mengakses halaman ini
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pengawas') {
    header("Location: ../index.php");
    exit;
}

$db = new Database();

$idPengawas = (int) $_SESSION['id'];

// Mengambil data tabungan User yang terhubung dengan Pengawas
$dataTabungan = $db->sql("
    SELECT
        users.user AS nama_user,
        wishlist.id AS id_wishlist,
        wishlist.nama_barang,
        wishlist.target_harga,
        wishlist.status,
        COALESCE(SUM(tabungan.jumlah), 0) AS total_tabungan
    FROM wishlist
    INNER JOIN users ON wishlist.id_user = users.id
    LEFT JOIN tabungan ON wishlist.id = tabungan.id_wishlist
    WHERE users.id_pengawas = $idPengawas
    GROUP BY
        users.user,
        wishlist.id,
        wishlist.nama_barang,
        wishlist.target_harga,
        wishlist.status
    ORDER BY users.user, wishlist.tanggal_dibuat DESC
");

// Menghitung total tabungan seluruh User
$totalSeluruhTabungan = 0;
$ringkasanUser = [];

if (!empty($dataTabungan)) {
    foreach ($dataTabungan as $row) {

        $total = (float) $row['total_tabungan'];

        $totalSeluruhTabungan += $total;

        $namaUser = $row['nama_user'];

        if (!isset($ringkasanUser[$namaUser])) {
            $ringkasanUser[$namaUser] = 0;
        }

        $ringkasanUser[$namaUser] += $total;
    }
}

// Format Rupiah
function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Tabungan - WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=7">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

</head>

<body class="pengawas-tabungan">

<!-- Sidebar -->
<div class="sidebar">
    <h4>WANTLIST</h4>

    <a href="route.php?page=dashboard">
        <i class="bi bi-speedometer2 me-2"></i>
        Dashboard
    </a>

    <a href="route.php?page=wishlist">
        <i class="bi bi-card-list me-2"></i>
        Lihat Wishlist User
    </a>

    <a href="route.php?page=tabungan" class="active">
        <i class="bi bi-wallet2 me-2"></i>
        Monitoring Tabungan
    </a>

    <a href="../logout.php" class="logout-link">
        <i class="bi bi-box-arrow-left"></i>
        Logout
    </a>
</div>

<!-- Konten -->
<div class="content">

    <h3 class="mb-2">Monitoring Tabungan</h3>

    <p class="text-muted mb-4">
        Pantau perkembangan tabungan User untuk setiap barang yang ingin dibeli.
    </p>

    <!-- Ringkasan Total Tabungan -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Tabungan Seluruh User</p>
                    <h4 class="fw-bold text-primary">
                        <?= rupiah($totalSeluruhTabungan); ?>
                    </h4>
                </div>
            </div>
        </div>
    </div>
    <!-- Ringkasan Tabungan per User -->
<div class="row mb-4">

    <?php if (!empty($ringkasanUser)) { ?>

        <?php foreach ($ringkasanUser as $namaUser => $totalUser) { ?>

            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">

                        <p class="text-muted mb-1">
                            Tabungan User
                        </p>

                        <h5 class="fw-bold">
                            <?= htmlspecialchars($namaUser); ?>
                        </h5>

                        <h4 class="text-success fw-bold">
                            <?= rupiah($totalUser); ?>
                        </h4>

                    </div>
                </div>
            </div>

        <?php } ?>

    <?php } ?>

</div>

    <!-- Tabel Tabungan -->
    <div class="table-container">

        <h5 class="mb-3">Perkembangan Tabungan User</h5>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Nama User</th>
                        <th>Nama Barang</th>
                        <th>Target Harga</th>
                        <th>Tabungan Terkumpul</th>
                        <th>Progres</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    $no = 1;

                    if (!empty($dataTabungan)) {
                        foreach ($dataTabungan as $row) {

                            $target = (float) $row['target_harga'];
                            $terkumpul = (float) $row['total_tabungan'];

                            $persentase = $target > 0
                                ? min(100, ($terkumpul / $target) * 100)
                                : 0;
                    ?>

                    <tr>
                        <td><?= $no++; ?></td>

                        <td>
                            <?= htmlspecialchars($row['nama_user']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['nama_barang']); ?>
                        </td>

                        <td>
                            <?= rupiah($target); ?>
                        </td>

                        <td>
                            <?= rupiah($terkumpul); ?>
                        </td>

                        <td>
                            <div class="progress mb-1">
                                <div
                                    class="progress-bar bg-success"
                                    role="progressbar"
                                    style="width: <?= $persentase; ?>%"
                                    aria-valuenow="<?= $persentase; ?>"
                                    aria-valuemin="0"
                                    aria-valuemax="100">
                                </div>
                            </div>

                            <small>
                                <?= number_format($persentase, 1, ',', '.'); ?>%
                            </small>
                        </td>

                        <td>
                            <?= ucfirst(str_replace('_', ' ', htmlspecialchars($row['status']))); ?>
                        </td>
                    </tr>

                    <?php
                        }
                    } else {
                    ?>

                    <tr>
                        <td colspan="7" class="text-center text-muted">
                            Belum ada data tabungan dari User.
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
