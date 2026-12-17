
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

// ======================================
// PROSES PENCARIAN WISHLIST
// ======================================

$tcari = trim($_POST['tcari'] ?? '');

if (empty($tcari)) {

    // Jika pencarian kosong, tampilkan semua Wishlist milik User
    $wishlist = $db->sql("
        SELECT * FROM wishlist
        WHERE id_user = $idUser
        ORDER BY id DESC
    ");

} else {

    // Jika pencarian diisi, cari berdasarkan nama barang
    $kataKunci = addslashes($tcari);

    $wishlist = $db->sql("
        SELECT * FROM wishlist
        WHERE id_user = $idUser
        AND nama_barang LIKE '%$kataKunci%'
        ORDER BY id DESC
    ");

}

// Menghitung jumlah data
$n = count($wishlist);


// ======================================
// MENGAMBIL KOMENTAR DARI PENGAWAS
// ======================================

$dataKomentar = $db->sql("
    SELECT
        k.id_wishlist,
        k.isi_komentar,
        k.waktu,
        p.user AS nama_pengawas
    FROM komentar k
    INNER JOIN users p ON k.id_pengawas = p.id
    INNER JOIN wishlist w ON k.id_wishlist = w.id
    WHERE w.id_user = $idUser
    AND k.id_pengawas = (
        SELECT id_pengawas
        FROM users
        WHERE id = $idUser
    )
    ORDER BY k.waktu DESC
");


// ======================================
// MENGELOMPOKKAN KOMENTAR BERDASARKAN WISHLIST
// ======================================

$komentarPerWishlist = [];

foreach ($dataKomentar as $komentar) {
    $idWishlist = (int) $komentar['id_wishlist'];

    $komentarPerWishlist[$idWishlist][] = $komentar;
}


// ======================================
// FUNGSI FORMAT RUPIAH
// ======================================

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Wishlist | WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../css/style.css?v=8">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

</head>


<body class="user-wishlist">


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

        <a href="route.php?page=wishlist" class="active">
            <i class="bi bi-list-ul"></i>
            Lihat Wishlist
        </a>

        <a href="route.php?page=form_wishlist">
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

        <h3>Lihat Wishlist</h3>

        <p>
            Berikut daftar barang yang ingin kamu beli.
        </p>

    </div>


    <?php if ($pesan != '') { ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan) ?>
        </div>

    <?php } ?>


    <!-- TABEL WISHLIST -->
    <div class="content-card">


        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

            <h5 class="mb-0">Daftar Wishlist Saya</h5>


            <!-- FORM PENCARIAN -->
<form method="post" action="route.php?page=wishlist">

    <div class="d-flex align-items-center gap-2">

        <input
            type="text"
            name="tcari"
            class="form-control"
            value="<?= htmlspecialchars($tcari) ?>"
            placeholder="Cari nama barang..."
        >

        <button
            type="submit"
            name="ccari"
            class="btn btn-primary"
        >
            <i class="bi bi-search"></i>
            Cari
        </button>

    </div>

</form>


            <a href="route.php?page=form_wishlist" class="btn btn-primary btn-sm">

                <i class="bi bi-plus-lg me-1"></i>
                Tambah Barang

            </a>

        </div>



        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">

                    <tr>

                        <th>No</th>
                        <th>Nama Barang</th>
                        <th>Target Harga</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Link Barang</th>
                        <th>Aksi</th>

                    </tr>

                </thead>


                <tbody>


                    <?php if ($n > 0) { ?>

                        <?php $no = 1; ?>


                        <?php foreach ($wishlist as $row) { ?>

                            <tr>

                                <td>
                                    <?= $no++ ?>
                                </td>


                                <td>

                                    <strong>
                                        <?= htmlspecialchars($row['nama_barang']) ?>
                                    </strong>

                                    <br>

                                    <small class="text-muted">
                                        <?= htmlspecialchars($row['deskripsi'] ?? '') ?>
                                    </small>


                                    <div class="mt-2">

                                        <small class="fw-bold text-primary">

                                            <i class="bi bi-chat-left-text"></i>
                                            Komentar Pengawas

                                        </small>


                                        <?php

                                        $idWishlist = (int) $row['id'];

                                        if (!empty($komentarPerWishlist[$idWishlist])) {

                                            foreach ($komentarPerWishlist[$idWishlist] as $komentar) {

                                        ?>

                                                <div
                                                    class="mt-2 p-2 rounded"
                                                    style="background: #f0f5ff;"
                                                >

                                                    <div class="fw-semibold small">

                                                        <?= htmlspecialchars($komentar['nama_pengawas']); ?>

                                                    </div>


                                                    <div class="small">

                                                        <?= nl2br(htmlspecialchars($komentar['isi_komentar'])); ?>

                                                    </div>


                                                    <small class="text-muted">

                                                        <?= date('d-m-Y H:i', strtotime($komentar['waktu'])); ?>

                                                    </small>

                                                </div>


                                        <?php

                                            }

                                        } else {

                                        ?>

                                            <div class="small text-muted mt-1">

                                                Belum ada komentar dari Pengawas.

                                            </div>

                                        <?php } ?>

                                    </div>

                                </td>



                                <td>
                                    <?= rupiah($row['target_harga']) ?>
                                </td>



                                <td>

                                    <?php if ($row['prioritas'] == 'tinggi') { ?>

                                        <span class="badge bg-danger">
                                            Tinggi
                                        </span>

                                    <?php } elseif ($row['prioritas'] == 'sedang') { ?>

                                        <span class="badge bg-warning text-dark">
                                            Sedang
                                        </span>

                                    <?php } else { ?>

                                        <span class="badge bg-success">
                                            Rendah
                                        </span>

                                    <?php } ?>

                                </td>



                                <td>

                                    <?= ucfirst(str_replace('_', ' ', $row['status'])) ?>

                                </td>



                                <td>

                                    <?php if (!empty($row['link_barang'])) { ?>

                                        <a
                                            href="<?= htmlspecialchars($row['link_barang']) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn btn-outline-primary btn-sm"
                                        >

                                            <i class="bi bi-box-arrow-up-right"></i>
                                            Lihat Barang

                                        </a>

                                    <?php } else { ?>

                                        <span class="text-muted">
                                            Belum ada link
                                        </span>

                                    <?php } ?>

                                </td>



                                <td>

                                    <!-- EDIT WISHLIST -->

                                    <a
                                        href="form-wishlist.php?id=<?= $row['id'] ?>"
                                        class="btn btn-warning btn-sm"
                                    >

                                        <i class="bi bi-pencil"></i>
                                        Edit

                                    </a>


                                    <!-- HAPUS WISHLIST -->

                                    <a
                                        href="del-wishlist.php?id=<?= $row['id'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Yakin ingin menghapus wishlist ini?')"
                                    >

                                        <i class="bi bi-trash"></i>
                                        Hapus

                                    </a>

                                </td>

                            </tr>

                        <?php } ?>


                    <?php } else { ?>


                        <tr>

                            <td colspan="7" class="text-center text-muted py-4">

                                <?php if (!empty($tcari)) { ?>

                                    Tidak ditemukan data berdasarkan kata kunci:

                                    <strong class="text-danger">
                                        <?= htmlspecialchars($tcari) ?>
                                    </strong>

                                <?php } else { ?>

                                    Belum ada wishlist.

                                    Silakan tambahkan barang terlebih dahulu.

                                <?php } ?>

                            </td>

                        </tr>


                    <?php } ?>


                    <!-- INFORMASI JUMLAH DATA -->

                    <?php if ($n > 0) { ?>

                        <tr>

                            <td colspan="7" class="text-center">

                                <?php if (!empty($tcari)) { ?>

                                    Ditemukan

                                    <strong class="text-success">
                                        <?= $n ?>
                                    </strong>

                                    data berdasarkan kata kunci

                                    <strong class="text-success">
                                        <?= htmlspecialchars($tcari) ?>
                                    </strong>

                                <?php } else { ?>

                                    Ditampilkan

                                    <strong class="text-success">
                                        <?= $n ?>
                                    </strong>

                                    data.

                                <?php } ?>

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
