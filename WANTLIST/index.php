<?php
session_start();
require_once 'config.php';

$db = new Database();
$pesan = "";

// Jika sudah login, langsung arahkan sesuai role
if (isset($_SESSION['user']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'user') {
        header("Location: user/route.php?page=dashboard");
        exit;
    } elseif ($_SESSION['role'] == 'pengawas') {
        header("Location: pengawas/route.php?page=dashboard");
        exit;
    }
}

// Proses login
if (isset($_POST['clogin'])) {
    $username = trim($_POST['tuser']);
    $password = $_POST['tpass'];

    $akun = $db->get('users', [
        'user' => $username
    ]);

    if ($akun && md5($password) == $akun['pass']) {
        session_regenerate_id(true);

        $_SESSION['id'] = $akun['id'];
        $_SESSION['user'] = $akun['user'];
        $_SESSION['role'] = $akun['role'];

        if ($akun['role'] == 'user') {
            header("Location: user/route.php?page=dashboard");
            exit;
        } elseif ($akun['role'] == 'pengawas') {
            header("Location: pengawas/index.php");
            exit;
        }

    } else {
        $pesan = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | WANTLIST</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="login-container">
    <div class="login-card">

        <div class="login-brand">
            <h2>WANT<span>LIST.</span></h2>
            <p>Aplikasi Perencanaan Pembelian Pribadi</p>
        </div>

        <div class="login-heading">
            <h4>Selamat Datang!</h4>
            <p>Silakan masuk ke akun WANTLIST Anda.</p>
        </div>

        <?php if ($pesan != "") { ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <form method="POST" action="">

            <div class="mb-3">
                <label class="form-label">Username</label>
                <input
                    type="text"
                    name="tuser"
                    class="form-control"
                    placeholder="Masukkan username"
                    required
                >
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <input
                    type="password"
                    name="tpass"
                    class="form-control"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <button type="submit" name="clogin" class="btn btn-login w-100">
                Masuk
            </button>

        </form>

        <div class="login-footer">
            <small>WANTLIST &copy; 2026</small>
        </div>

    </div>
</div>

</body>
</html>
