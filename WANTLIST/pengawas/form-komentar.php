
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Mencegah halaman tersimpan di cache browser
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../config.php';

$db = new Database();

// Cek login dan role
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'pengawas') {
    header("Location: ../index.php");
    exit;
}

$idPengawas = (int) $_SESSION['id'];

// ID Wishlist
$idWishlist = isset($_GET['id_wishlist']) ? (int) $_GET['id_wishlist'] : 0;

// ID komentar, jika sedang mengedit
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$pesanError = "";
$data = [];

// Memastikan Wishlist milik User yang diawasi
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

// Jika ID komentar tersedia, ambil data komentar
if (!empty($id)) {

    $data = $db->get('komentar', [
        'id' => $id,
        'id_wishlist' => $idWishlist,
        'id_pengawas' => $idPengawas
    ]);

    // Jika komentar tidak ditemukan atau bukan milik Pengawas
    if (!$data) {
        header("Location: komentar.php?id=$idWishlist");
        exit;
    }
}

// Proses simpan komentar
if (isset($_POST['csimpan'])) {

    $isiKomentar = trim($_POST['isi_komentar']);

    if ($isiKomentar == '') {

        $pesanError = "Komentar tidak boleh kosong.";

    } else {

        // Jika ID kosong, berarti tambah komentar
        if (empty($id)) {

            $db->insert('komentar', [
                'id_wishlist' => $idWishlist,
                'id_pengawas' => $idPengawas,
                'isi_komentar' => $isiKomentar
            ]);

        } else {

            // Jika ID tersedia, berarti edit komentar
            $db->save('komentar', [
                'isi_komentar' => $isiKomentar,
                'waktu' => date('Y-m-d H:i:s')
            ], [
                'id' => $id,
                'id_wishlist' => $idWishlist,
                'id_pengawas' => $idPengawas
            ]);

        }

        header("Location: komentar.php?id=$idWishlist");
        exit;
    }

    // Mempertahankan isi komentar jika validasi gagal
    $data['isi_komentar'] = $isiKomentar;
}

// Menentukan judul halaman
$judul = empty($id) ? 'Tambah Komentar' : 'Edit Komentar';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $judul ?> | WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=12">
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

    <h3 class="mb-2"><?= $judul ?></h3>

    <p class="text-muted mb-4">
        Berikan masukan terhadap rencana pembelian User.
    </p>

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

    <div class="content-card">

        <h5 class="mb-3">
            <?= $judul ?>
        </h5>

        <?php if ($pesanError != '') { ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($pesanError); ?>
            </div>

        <?php } ?>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label">Komentar</label>

                <textarea
                    name="isi_komentar"
                    class="form-control"
                    rows="4"
                    placeholder="Tuliskan masukan untuk User..."
                    required><?= htmlspecialchars($data['isi_komentar'] ?? '') ?></textarea>

            </div>

            <button type="submit" name="csimpan" class="btn btn-primary">

                <?php if (empty($id)) { ?>
                    <i class="bi bi-send me-1"></i>
                    Kirim Komentar
                <?php } else { ?>
                    <i class="bi bi-save me-1"></i>
                    Simpan Perubahan
                <?php } ?>

            </button>

            <a href="komentar.php?id=<?= $idWishlist ?>" class="btn btn-secondary">
                Batal
            </a>

        </form>

    </div>

</div>

</body>
</html>
