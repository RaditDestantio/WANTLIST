
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config.php';

$db = new Database();

// Cek login dan role
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'user') {
    header("Location: ../index.php");
    exit;
}

$idUser = (int) $_SESSION['id'];
$pesan = "";

// AMBIL WISHLIST MILIK USER
$wishlist = $db->getWhere('wishlist', [
    'id_user' => $idUser
]);

// PROSES TAMBAH TABUNGAN
if (isset($_POST['ctambah'])) {

    $idWishlist = (int) $_POST['id_wishlist'];
    $jumlah = $_POST['jumlah'];
    $tanggal = $_POST['tanggal'];
    $keterangan = trim($_POST['keterangan']);

    // Pastikan barang benar-benar milik user
    $barang = $db->get('wishlist', [
        'id' => $idWishlist,
        'id_user' => $idUser
    ]);

    if (!$barang) {
        $pesan = "Barang wishlist tidak ditemukan!";
    } elseif ($jumlah == '' || !is_numeric($jumlah) || $jumlah <= 0) {
        $pesan = "Jumlah tabungan harus lebih dari 0!";
    } elseif ($tanggal == '') {
        $pesan = "Tanggal tabungan wajib diisi!";
    } else {

        $data = [
            'id_wishlist' => $idWishlist,
            'jumlah' => $jumlah,
            'tanggal' => $tanggal,
            'keterangan' => $keterangan
        ];

        $db->insert('tabungan', $data);

        header("Location: route.php?page=tabungan");
        exit;
    }
}

// PROSES HAPUS TABUNGAN
if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    $dataTabungan = $db->get('tabungan', [
        'id' => $id
    ]);

    if ($dataTabungan) {

        $barang = $db->get('wishlist', [
            'id' => $dataTabungan['id_wishlist'],
            'id_user' => $idUser
        ]);

        if ($barang) {
            $db->del('tabungan', [
                'id' => $id
            ]);
        }
    }

    header("Location: route.php?page=tabungan");
    exit;
}

// HITUNG TOTAL TABUNGAN DAN PROGRES
$daftarProgres = [];
$totalSemuaTabungan = 0;

foreach ($wishlist as $item) {

    $catatan = $db->getWhere('tabungan', [
        'id_wishlist' => $item['id']
    ]);

    $totalTabungan = 0;

    foreach ($catatan as $catat) {
        $totalTabungan += (float) $catat['jumlah'];
    }

    $target = (float) $item['target_harga'];

    $persen = 0;

    if ($target > 0) {
        $persen = ($totalTabungan / $target) * 100;
    }

    $daftarProgres[] = [
        'id' => $item['id'],
        'nama_barang' => $item['nama_barang'],
        'target' => $target,
        'terkumpul' => $totalTabungan,
        'persen' => $persen,
        'catatan' => $catatan
    ];

    $totalSemuaTabungan += $totalTabungan;
}

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tabungan | WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=9">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>

<body class="user-tabungan">

<!-- SIDEBAR -->
<aside class="sidebar">

    <a href="route.php?page=dashboard" class="sidebar-brand">
        WANT<span>LIST.</span>
    </a>

    <p class="sidebar-label">MENU UTAMA</p>

    <div class="sidebar-menu">

        <a href="route.php?page=dashboard">
            <i class="bi bi-grid"></i>
            Dashboard
        </a>

        <a href="route.php?page=wishlist">
            <i class="bi bi-list-ul"></i>
            Lihat Wishlist
        </a>

        <a href="route.php?page=form-wishlist.php">
            <i class="bi bi-plus-circle"></i>
            Tambah Wishlist
        </a>

        <a href="route.php?page=tabungan" class="active">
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

    <div class="dashboard-heading mb-4">

        <h3>Tabungan Saya</h3>

        <p>
            Catat tabungan dan pantau progres pembelian barang impianmu.
        </p>

    </div>

    <?php if ($pesan != '') { ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan) ?>
        </div>

    <?php } ?>

    <!-- RINGKASAN TABUNGAN -->
    <div class="content-card mb-4">

        <h5>Total Seluruh Tabungan</h5>

        <h3 class="text-primary fw-bold">
            <?= rupiah($totalSemuaTabungan) ?>
        </h3>

        <small class="text-muted">
            Akumulasi tabungan dari seluruh wishlist.
        </small>

    </div>

    <!-- FORM TAMBAH TABUNGAN -->
    <div class="content-card mb-4">

        <h5 class="mb-3">
            <i class="bi bi-plus-circle me-2"></i>
            Tambah Catatan Tabungan
        </h5>

        <?php if (!empty($wishlist)) { ?>

            <form method="POST">

                <div class="mb-3">

                    <label class="form-label">Pilih Barang Wishlist</label>

                    <select name="id_wishlist" class="form-select" required>

                        <option value="">-- Pilih Barang --</option>

                        <?php foreach ($wishlist as $item) { ?>

                            <option value="<?= $item['id'] ?>">
                                <?= htmlspecialchars($item['nama_barang']) ?>
                            </option>

                        <?php } ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label class="form-label">Jumlah Tabungan</label>

                    <input type="number"
                        name="jumlah"
                        class="form-control"
                        min="1000"
                        step="1000"
                        required
                        placeholder="Contoh: 50000">

                </div>

                <div class="mb-3">

                    <label class="form-label">Tanggal Tabungan</label>

                    <input type="date"
                        name="tanggal"
                        class="form-control"
                        value="<?= date('Y-m-d') ?>"
                        required>

                </div>

                <div class="mb-3">

                    <label class="form-label">Keterangan</label>

                    <textarea name="keterangan"
                        class="form-control"
                        rows="2"
                        placeholder="Contoh: Tabungan minggu pertama"></textarea>

                </div>

                <button type="submit"
                    name="ctambah"
                    class="btn btn-primary">

                    <i class="bi bi-plus-lg me-1"></i>
                    Tambah Tabungan

                </button>

            </form>

        <?php } else { ?>

            <div class="alert alert-warning mb-0">

                Kamu belum memiliki wishlist.
                Tambahkan barang terlebih dahulu melalui menu Wishlist.

                <br><br>

                <a href="tambah_wishlist.php" class="btn btn-primary btn-sm">
                    Tambah Wishlist
                </a>

            </div>

        <?php } ?>

    </div>

    <!-- PROGRES TABUNGAN -->
    <div class="content-card mb-4">

        <h5 class="mb-3">
            <i class="bi bi-bar-chart-line me-2"></i>
            Progres Tabungan
        </h5>

        <?php if (!empty($daftarProgres)) { ?>

            <?php foreach ($daftarProgres as $item) { ?>

                <?php
                    $persenTampil = min(100, $item['persen']);
                    $sisa = max(0, $item['target'] - $item['terkumpul']);
                ?>

                <div class="mb-4">

                    <div class="d-flex justify-content-between flex-wrap mb-2">

                        <strong>
                            <?= htmlspecialchars($item['nama_barang']) ?>
                        </strong>

                        <span class="text-primary fw-bold">
                            <?= number_format($item['persen'], 1) ?>%
                        </span>

                    </div>

                    <div class="progress mb-2" style="height: 12px;">

                        <div class="progress-bar"
                            role="progressbar"
                            style="width: <?= $persenTampil ?>%"
                            aria-valuenow="<?= $persenTampil ?>"
                            aria-valuemin="0"
                            aria-valuemax="100">
                        </div>

                    </div>

                    <div class="d-flex justify-content-between flex-wrap">

                        <small class="text-success">
                            Terkumpul: <?= rupiah($item['terkumpul']) ?>
                        </small>

                        <small class="text-muted">
                            Target: <?= rupiah($item['target']) ?>
                        </small>

                    </div>

                    <small class="text-muted">
                        <?= $sisa > 0
                            ? 'Kekurangan: ' . rupiah($sisa)
                            : 'Target tabungan telah tercapai!' ?>
                    </small>

                </div>

                <hr>

            <?php } ?>

        <?php } else { ?>

            <p class="text-muted mb-0">
                Belum ada data progres tabungan.
            </p>

        <?php } ?>

    </div>

    <!-- RIWAYAT TABUNGAN -->
    <div class="content-card">

        <h5 class="mb-3">
            <i class="bi bi-clock-history me-2"></i>
            Riwayat Tabungan
        </h5>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">

                    <tr>
                        <th>No</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    <?php
                        $no = 1;
                        $adaData = false;
                    ?>

                    <?php foreach ($daftarProgres as $item) { ?>

                        <?php foreach ($item['catatan'] as $catat) { ?>

                            <?php $adaData = true; ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($item['nama_barang']) ?>
                                </td>

                                <td>
                                    <?= rupiah($catat['jumlah']) ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y', strtotime($catat['tanggal'])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($catat['keterangan'] ?? '') ?>
                                </td>

                                <td>

                                    <a href="route.php?page=tabungan&hapus=<?= $catat['id'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Yakin ingin menghapus catatan tabungan ini?')">

                                        <i class="bi bi-trash"></i>
                                        Hapus

                                    </a>

                                </td>

                            </tr>

                        <?php } ?>

                    <?php } ?>

                    <?php if (!$adaData) { ?>

                        <tr>

                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada catatan tabungan.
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
