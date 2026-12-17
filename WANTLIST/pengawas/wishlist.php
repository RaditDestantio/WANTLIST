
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

// Mengambil kata kunci pencarian
$tcari = trim($_POST['tcari'] ?? '');

// Menyiapkan kata kunci untuk pencarian SQL
$kataKunci = addslashes($tcari);

// Mengambil Wishlist dari User yang terhubung dengan Pengawas
if (empty($tcari)) {

    $dataWishlist = $db->sql("
        SELECT
            wishlist.*,
            users.user AS nama_user
        FROM wishlist
        INNER JOIN users ON wishlist.id_user = users.id
        WHERE users.id_pengawas = $idPengawas
        ORDER BY wishlist.tanggal_dibuat DESC
    ");

} else {

    $dataWishlist = $db->sql("
        SELECT
            wishlist.*,
            users.user AS nama_user
        FROM wishlist
        INNER JOIN users ON wishlist.id_user = users.id
        WHERE users.id_pengawas = $idPengawas
        AND wishlist.nama_barang LIKE '%$kataKunci%'
        ORDER BY wishlist.tanggal_dibuat DESC
    ");

}

// Menghitung jumlah data
$n = count($dataWishlist);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Wishlist User - WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../css/style.css?v=6">
</head>

<body class="pengawas-wishlist">

<!-- Sidebar -->
<div class="sidebar">

    <h4>WANTLIST</h4>

    <a href="route.php?page=dashboard">
        <i class="bi bi-speedometer2 me-2"></i>
        Dashboard
    </a>

    <a href="route.php?page=wishlist" class="active">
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

<!-- Konten -->
<div class="content">

    <h3 class="mb-2">Wishlist User</h3>

    <p class="text-muted mb-4">
        Daftar barang yang direncanakan untuk dibeli oleh User.
    </p>

    <div class="table-container">

        <h5 class="mb-3">Daftar Wishlist</h5>

        <!-- FORM PENCARIAN -->
        <form method="post" action="route.php?page=wishlist" class="mb-3">

            <div class="d-flex align-items-center gap-2">

                <input
                    type="text"
                    name="tcari"
                    class="form-control"
                    value="<?= htmlspecialchars($tcari); ?>"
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

        <!-- TABEL WISHLIST -->
        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-light">

                    <tr>
                        <th>No</th>
                        <th>Nama User</th>
                        <th>Nama Barang</th>
                        <th>Target Harga</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Link Barang</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    <?php
                    $no = 1;

                    if (!empty($dataWishlist)) {

                        foreach ($dataWishlist as $row) {
                    ?>

                    <tr>

                        <td>
                            <?= $no++; ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['nama_user']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['nama_barang']); ?>
                        </td>

                        <td>
                            Rp <?= number_format($row['target_harga'], 0, ',', '.'); ?>
                        </td>

                        <td>
                            <?= ucfirst(htmlspecialchars($row['prioritas'])); ?>
                        </td>

                        <td>
                            <?= ucfirst(str_replace('_', ' ', htmlspecialchars($row['status']))); ?>
                        </td>

                        <td>

                            <?php if (!empty($row['link_barang'])) { ?>

                                <a
                                    href="<?= htmlspecialchars($row['link_barang']); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-primary"
                                >
                                    <i class="bi bi-link-45deg"></i>
                                    Lihat Barang
                                </a>

                            <?php } else { ?>

                                <span class="text-muted">
                                    Tidak ada link
                                </span>

                            <?php } ?>

                        </td>

                        <td>

                            <a
                                href="komentar.php?id=<?= $row['id']; ?>"
                                class="btn btn-sm btn-success"
                            >
                                <i class="bi bi-chat-dots"></i>
                                Komentar
                            </a>

                        </td>

                    </tr>

                    <?php
                        }

                    } else {
                    ?>

                    <tr>

                        <td colspan="8" class="text-center text-muted">

                            <?php if (!empty($tcari)) { ?>

                                Tidak ditemukan wishlist dengan kata kunci

                                <strong class="text-danger">
                                    <?= htmlspecialchars($tcari); ?>
                                </strong>

                            <?php } else { ?>

                                Belum ada Wishlist dari User.

                            <?php } ?>

                        </td>

                    </tr>

                    <?php
                    }
                    ?>

                    <!-- INFORMASI JUMLAH DATA -->
                    <?php if ($n > 0) { ?>

                    <tr>

                        <td colspan="8" class="text-center">

                            <?php if (!empty($tcari)) { ?>

                                Ditemukan

                                <strong class="text-success">
                                    <?= $n; ?>
                                </strong>

                                data berdasarkan kata kunci

                                <strong class="text-success">
                                    <?= htmlspecialchars($tcari); ?>
                                </strong>

                            <?php } else { ?>

                                Ditampilkan

                                <strong class="text-success">
                                    <?= $n; ?>
                                </strong>

                                data wishlist.

                            <?php } ?>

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
