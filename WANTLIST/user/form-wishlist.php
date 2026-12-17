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
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'user') {
    header("Location: ../index.php");
    exit;
}

$idUser = (int) $_SESSION['id'];

// Mengambil ID Wishlist dari URL
$id = $_GET['id'] ?? '';

$pesan = "";
$data = [];

// Jika ID tersedia, ambil data Wishlist untuk diedit
if (!empty($id)) {

    $id = (int) $id;

    $data = $db->get('wishlist', [
        'id' => $id,
        'id_user' => $idUser
    ]);

    // Jika data tidak ditemukan
    if (!$data) {
        header("Location: route.php?page=wishlist");
        exit;
    }
}

// Proses simpan Wishlist
if (isset($_POST['csimpan'])) {

    $dataForm = [
        'nama_barang' => trim($_POST['nama_barang']),
        'link_barang' => trim($_POST['link_barang']),
        'deskripsi' => trim($_POST['deskripsi']),
        'target_harga' => $_POST['target_harga'],
        'prioritas' => $_POST['prioritas']
    ];

    // Validasi data
    if (
        $dataForm['nama_barang'] == '' ||
        $dataForm['target_harga'] == '' ||
        !is_numeric($dataForm['target_harga']) ||
        $dataForm['target_harga'] <= 0
    ) {

        $pesan = "Nama barang dan target harga wajib diisi dengan benar!";

    } elseif (
        $dataForm['link_barang'] != '' &&
        !filter_var($dataForm['link_barang'], FILTER_VALIDATE_URL)
    ) {

        $pesan = "Format link barang tidak valid!";

    } else {

        // Jika ID kosong, berarti tambah data
        if (empty($id)) {

            $dataTambah = [
                'id_user' => $idUser,
                'nama_barang' => $dataForm['nama_barang'],
                'link_barang' => $dataForm['link_barang'],
                'deskripsi' => $dataForm['deskripsi'],
                'target_harga' => $dataForm['target_harga'],
                'prioritas' => $dataForm['prioritas'],
                'status' => 'wishlist'
            ];

            $db->insert('wishlist', $dataTambah);

        } else {

            // Jika ID tersedia, berarti update data
            $db->save('wishlist', $dataForm, [
                'id' => $id,
                'id_user' => $idUser
            ]);

        }

        header("Location: route.php?page=wishlist");
        exit;
    }

    // Mempertahankan data jika validasi gagal
    $data = array_merge($data, $dataForm);
}

// Menentukan judul berdasarkan proses
$judul = empty($id) ? 'Tambah Wishlist' : 'Edit Wishlist';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $judul ?> | WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=13">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>

<body class="user-tambah-wishlist">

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

        <a href="route.php?page=form_wishlist" class="active">
            <i class="bi bi-plus-circle"></i>
            Tambah Wishlist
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

    <div class="dashboard-heading mb-4">

        <h3><?= $judul ?></h3>

        <p>
            <?php if (empty($id)) { ?>
                Tambahkan barang yang ingin kamu beli ke daftar wishlist.
            <?php } else { ?>
                Ubah informasi barang yang ingin kamu beli.
            <?php } ?>
        </p>

    </div>

    <?php if ($pesan != '') { ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan) ?>
        </div>

    <?php } ?>

    <div class="content-card">

        <h5 class="mb-4">

            <?php if (empty($id)) { ?>
                <i class="bi bi-plus-circle me-2"></i>
                Form Tambah Barang
            <?php } else { ?>
                <i class="bi bi-pencil-square me-2"></i>
                Form Edit Barang
            <?php } ?>

        </h5>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label">Nama Barang</label>

                <input type="text"
                    name="nama_barang"
                    class="form-control"
                    required
                    value="<?= htmlspecialchars($data['nama_barang'] ?? '') ?>"
                    placeholder="Contoh: Laptop">

            </div>

            <div class="mb-3">

                <label class="form-label">Link Barang</label>

                <input type="url"
                    name="link_barang"
                    class="form-control"
                    value="<?= htmlspecialchars($data['link_barang'] ?? '') ?>"
                    placeholder="https://contoh.com/produk">

                <small class="text-muted">
                    Masukkan link produk dari toko online (opsional).
                </small>

            </div>

            <div class="mb-3">

                <label class="form-label">Deskripsi</label>

                <textarea name="deskripsi"
                    class="form-control"
                    rows="3"
                    placeholder="Keterangan barang..."><?= htmlspecialchars($data['deskripsi'] ?? '') ?></textarea>

            </div>

            <div class="mb-3">

                <label class="form-label">Target Harga</label>

                <input type="number"
                    name="target_harga"
                    class="form-control"
                    min="1000"
                    step="1000"
                    required
                    value="<?= htmlspecialchars($data['target_harga'] ?? '') ?>"
                    placeholder="Contoh: 5000000">

            </div>

            <div class="mb-4">

                <label class="form-label">Prioritas</label>

                <select name="prioritas" class="form-select" required>

                    <option value="rendah"
                        <?= ($data['prioritas'] ?? '') == 'rendah' ? 'selected' : '' ?>>
                        Rendah
                    </option>

                    <option value="sedang"
                        <?= ($data['prioritas'] ?? 'sedang') == 'sedang' ? 'selected' : '' ?>>
                        Sedang
                    </option>

                    <option value="tinggi"
                        <?= ($data['prioritas'] ?? '') == 'tinggi' ? 'selected' : '' ?>>
                        Tinggi
                    </option>

                </select>

            </div>

            <button type="submit" name="csimpan" class="btn btn-primary">

                <?php if (empty($id)) { ?>
                    <i class="bi bi-plus-lg me-1"></i>
                    Tambah Wishlist
                <?php } else { ?>
                    <i class="bi bi-save me-1"></i>
                    Simpan Perubahan
                <?php } ?>

            </button>

            <a href="route.php?page=wishlist" class="btn btn-outline-secondary">
                Batal
            </a>

        </form>

    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
