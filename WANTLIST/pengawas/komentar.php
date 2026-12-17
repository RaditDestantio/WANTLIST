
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
$idWishlist = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Memastikan Wishlist dimiliki oleh User yang diawasi
$dataWishlist = $db->sql("
    SELECT w.*, u.user AS nama_user
    FROM wishlist w
    INNER JOIN users u ON w.id_user = u.id
    WHERE w.id = $idWishlist
    AND u.id_pengawas = $idPengawas
");

if (empty($dataWishlist)) {
    header("Location: wishlist.php");
    exit;
}

$wishlist = $dataWishlist[0];

// Menyimpan komentar
if (isset($_POST['csimpan'])) {

    $isiKomentar = trim($_POST['isi_komentar']);

    if ($isiKomentar != '') {

        $db->insert('komentar', [
            'id_wishlist' => $idWishlist,
            'id_pengawas' => $idPengawas,
            'isi_komentar' => $isiKomentar
        ]);

        header("Location: komentar.php?id=$idWishlist&status=berhasil");
        exit;
    } else {
        $pesanError = "Komentar tidak boleh kosong.";
    }
}

// Mengambil daftar komentar
$dataKomentar = $db->sql("
    SELECT k.*, u.user AS nama_pengawas
    FROM komentar k
    INNER JOIN users u ON k.id_pengawas = u.id
    WHERE k.id_wishlist = $idWishlist
    ORDER BY k.waktu DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Komentar Wishlist | WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/style.css?v=11">
</head>

<body class="pengawas-komentar">
<!-- Sidebar -->
<div class="sidebar">
    <h4>WANTLIST</h4>

    <a href="index.php">
        <i class="bi bi-speedometer2 me-2"></i> Dashboard
    </a>

    <a href="wishlist.php" class="active">
        <i class="bi bi-card-list me-2"></i> Lihat Wishlist User
    </a>

    <a href="../logout.php">
        <i class="bi bi-box-arrow-left me-2"></i> Logout
    </a>
</div>

<!-- Konten -->
<div class="content">

    <h3 class="mb-2">Komentar Wishlist</h3>
    <p class="text-muted mb-4">
        Berikan masukan terhadap rencana pembelian User.
    </p>

    <!-- Informasi Wishlist -->
    <div class="content-card">

        <h5>Informasi Barang</h5>

        <table class="table table-borderless mb-0">
            <tr>
                <td width="150">Nama User</td>
                <td>: <?= htmlspecialchars($wishlist['nama_user']); ?></td>
            </tr>

            <tr>
                <td>Nama Barang</td>
                <td>: <?= htmlspecialchars($wishlist['nama_barang']); ?></td>
            </tr>

            <tr>
                <td>Target Harga</td>
                <td>: Rp <?= number_format($wishlist['target_harga'], 0, ',', '.'); ?></td>
            </tr>

            <tr>
                <td>Prioritas</td>
                <td>: <?= htmlspecialchars(ucfirst($wishlist['prioritas'])); ?></td>
            </tr>
        </table>

    </div>

<!-- Tombol Tambah Komentar -->
<div class="content-card">

    <a href="form-komentar.php?id_wishlist=<?= $idWishlist ?>"
        class="btn btn-primary">

        <i class="bi bi-plus-lg me-1"></i>
        Tambah Komentar

    </a>

</div>

    <!-- Riwayat Komentar -->
    <div class="content-card">

        <h5 class="mb-3">Riwayat Komentar</h5>

        <?php if (!empty($dataKomentar)) { ?>

            <?php foreach ($dataKomentar as $komentar) { ?>

                <div class="comment-item">

                    <strong>
                        <?= htmlspecialchars($komentar['nama_pengawas']); ?>
                    </strong>

                    <p class="mb-1 mt-2">
                        <?= nl2br(htmlspecialchars($komentar['isi_komentar'])); ?>
                    </p>

                    <small class="text-muted">
                        <?= date('d-m-Y H:i', strtotime($komentar['waktu'])); ?>
                    </small>
                    <div class="mt-2">

                    <a href="form-komentar.php?id_wishlist=<?= $idWishlist ?>&id=<?= $komentar['id'] ?>"
                    class="btn btn-warning btn-sm">

                    <i class="bi bi-pencil"></i>
                    Edit

                    </a>

                    <a href="del-komentar.php?id_wishlist=<?= $idWishlist ?>&id=<?= $komentar['id'] ?>"
                    class="btn btn-danger btn-sm"
                    onclick="return confirm('Yakin ingin menghapus komentar ini?')">

                    <i class="bi bi-trash"></i>
                    Hapus

                    </a>

                </div>
                </div>

            <?php } ?>

        <?php } else { ?>

            <p class="text-muted mb-0">
                Belum ada komentar untuk Wishlist ini.
            </p>

        <?php } ?>

    </div>

</div>

</body>
</html>
