<?php
session_start();
if (!isset($_SESSION['flash_message'])) $_SESSION['flash_message'] = '';
if (!isset($_SESSION['flash_type'])) $_SESSION['flash_type'] = '';

if ($_SESSION['flash_message'] != '') {
    $type = $_SESSION['flash_type'];
    $message = $_SESSION['flash_message'];
    
    echo "<div class='alert alert-$type alert-dismissible fade show position-fixed' style='top: 20px; right: 20px; z-index: 9999; min-width: 300px;' role='alert'>
            <i class='fas " . ($type == 'success' ? 'fa-check-circle text-success' : 'fa-exclamation-triangle text-danger') . " me-2'></i>
            $message
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
    
    // Clear flash setelah ditampilkan
    $_SESSION['flash_message'] = '';
    $_SESSION['flash_type'] = '';
}

$conn = mysqli_connect("localhost", "root", "", "peminjaman_alat");
if (!$conn) {
    die("<div class='alert alert-danger'>Koneksi gagal! Buatlah Database 'peminjaman_alat' Ya.</div>");
}

if (isset($_POST['login'])) {
    $u = mysqli_real_escape_string($conn, $_POST['username']);
    $P = md5($_POST['password']); 
    $q = mysqli_query($conn, "SELECT * FROM users WHERE username='$u' AND password='$P'");
    if (mysqli_num_rows($q) > 0) {
        $_SESSION['user'] = mysqli_fetch_assoc($q);
        header("Location:index.php"); exit;
    } else {
        $error = "Username atau Password salah Gagal Login!";
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location:index.php");
    exit;
}

$error_user = "";
$error_hapus = "";
$error_kembali = "";

$admin_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role='admin'"));

if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    $menu = isset($_GET['menu']) ? $_GET['menu'] : 'dashboard';

    // **CRUD USER - HANYA ADMIN**
    if (isset($_POST['simpan_user'])) {
        $user = mysqli_real_escape_string($conn, $_POST['username']);
        $nama = mysqli_real_escape_string($conn, $_POST['nama']); 
        $r = $_POST['role'];
        $id = $_POST['id'];

        if (empty($_POST['password']) && empty($id)) {
            $error_user = "❌ Password wajib diisi untuk user baru!";
        } else {
            $cek_user = mysqli_query($conn, "SELECT id_user, role FROM users WHERE username='$user'");
            if (mysqli_num_rows($cek_user) > 0) {
                $user_data = mysqli_fetch_assoc($cek_user);
                if ($id == '' || $user_data['id_user'] != $id) {
                    $error_user = "❌ Username '$user' sudah digunakan!";
                } else {
                    if ($user_data['role'] == 'admin') {
                        $error_user = "❌ Admin tidak bisa diedit!";
                    } else {
                        if (!empty($_POST['password'])) {
                            $pass = md5($_POST['password']);
                            mysqli_query($conn, "UPDATE users SET username='$user', nama='$nama', password='$pass', role='$r' WHERE id_user='$id'");
                        } else {
                            mysqli_query($conn, "UPDATE users SET username='$user', nama='$nama', role='$r' WHERE id_user='$id'"); 
                        }
                        header("Location:?menu=user"); exit;
                    }
                }
            } else {
                if ($r == 'admin') {
                    $error_user = "❌ Admin tidak bisa menambah Admin baru! Hanya bisa tambah Petugas & Peminjam.";
                } elseif ($r == 'petugas' || $r == 'peminjam') {
                    $pass = md5($_POST['password']);
                    $result = mysqli_query($conn, "INSERT INTO users (username, nama, password, role) VALUES ('$user', '$nama', '$pass', '$r')");
                    if ($result) {
                        header("Location:?menu=user"); exit;
                    } else {
                        $error_user = "❌ Gagal menambah user! Coba lagi.";
                    }
                } else {
                    $error_user = "❌ Role tidak valid!";
                }
            }
        }
    }

    if (isset($_GET['hapus_user'])) {
        $id_u = $_GET['hapus_user'];
        $user_check = mysqli_query($conn, "SELECT role FROM users WHERE id_user='$id_u'");
        $user_role = mysqli_fetch_assoc($user_check)['role'];
        
        if ($user_role == 'admin') {
            $error_hapus = "❌ Admin dilindungi dan tidak bisa dihapus!";
        } else {
            mysqli_query($conn, "DELETE FROM users WHERE id_user='$id_u'");
        }
        header("Location:?menu=user"); exit;
    }

    // **KATEGORI**
    if (!isset($_SESSION['flash_message'])) {
    $_SESSION['flash_message'] = '';
}
if (!isset($_SESSION['flash_type'])) {
    $_SESSION['flash_type'] = '';
}

if (isset($_POST['simpan_kategori'])) {
    $n = mysqli_real_escape_string($conn, $_POST['nama']);
    
    // CEK DUPLIKAT KATEGORI
    $cek_duplikat = mysqli_query($conn, "SELECT id_kategori FROM kategori WHERE nama_kategori='$n'");
    
    if($_POST['id'] == '') { 
        // TAMBAH BARU
        if(mysqli_num_rows($cek_duplikat) > 0) {
            $_SESSION['flash_message'] = "Kategori '$n' sudah ada!";
            $_SESSION['flash_type'] = 'danger';
            header("Location:?menu=kategori"); exit;
        }
        mysqli_query($conn, "INSERT INTO kategori (nama_kategori) VALUES ('$n')"); 
        $_SESSION['flash_message'] = "Kategori '$n' berhasil ditambahkan!";
        $_SESSION['flash_type'] = 'success';
    } else { 
        $id_edit = $_POST['id'];
        // EDIT - cek duplikat kecuali data yang sedang diedit
        $cek_duplikat_edit = mysqli_query($conn, "SELECT id_kategori FROM kategori WHERE nama_kategori='$n' AND id_kategori != '$id_edit'");
        if(mysqli_num_rows($cek_duplikat_edit) > 0) {
            $_SESSION['flash_message'] = "Kategori '$n' sudah ada!";
            $_SESSION['flash_type'] = 'danger';
            header("Location:?menu=kategori"); exit;
        }
        mysqli_query($conn, "UPDATE kategori SET nama_kategori='$n' WHERE id_kategori='$id_edit'");
        $_SESSION['flash_message'] = "Kategori '$n' berhasil diupdate!";
        $_SESSION['flash_type'] = 'success';
    }
    header("Location:?menu=kategori"); exit;
}

if (isset($_GET['hapus_kategori'])) {
    $id_kat = mysqli_real_escape_string($conn, $_GET['hapus_kategori']);
    $cek_alat = mysqli_query($conn, "SELECT COUNT(*) as jml FROM alat WHERE id_kategori='$id_kat'");
    $jumlah_alat = mysqli_fetch_assoc($cek_alat)['jml'];
    
    if ($jumlah_alat > 0) {
        $_SESSION['flash_message'] = "Gagal hapus! Kategori ini masih digunakan oleh $jumlah_alat alat.";
        $_SESSION['flash_type'] = 'danger';
        header("Location:?menu=kategori"); exit;
    } else {
        mysqli_query($conn, "DELETE FROM kategori WHERE id_kategori='$id_kat'");
        $_SESSION['flash_message'] = "Kategori berhasil dihapus!";
        $_SESSION['flash_type'] = 'success';
    }
    header("Location:?menu=kategori"); exit;
}

// **CRUD ALAT**
if (isset($_POST['simpan_alat'])) {
    $n = mysqli_real_escape_string($conn, $_POST['nama']);
    $k = $_POST['kategori'];
    $s = $_POST['stok'];
    $id_alat = $_POST['id'];

    if($id_alat == '') {
        // CEK DUPLIKAT NAMA ALAT
        $cek_duplikat = mysqli_query($conn, "SELECT id_alat FROM alat WHERE LOWER(nama_alat) = LOWER('$n')");
        if(mysqli_num_rows($cek_duplikat) > 0) {
            $_SESSION['flash_message'] = "Alat '$n' sudah ada!";
            $_SESSION['flash_type'] = 'danger';
            header("Location:?menu=alat"); exit;
        }
        mysqli_query($conn, "INSERT INTO alat (nama_alat, id_kategori, stok) VALUES ('$n', '$k', '$s')"); 
        $_SESSION['flash_message'] = "Alat '$n' berhasil ditambahkan!";
        $_SESSION['flash_type'] = 'success';
    } else {
        // CEK DUPLIKAT saat EDIT
        $cek_duplikat_edit = mysqli_query($conn, "SELECT id_alat FROM alat WHERE LOWER(nama_alat) = LOWER('$n') AND id_alat != '$id_alat'");
        if(mysqli_num_rows($cek_duplikat_edit) > 0) {
            $_SESSION['flash_message'] = "Alat '$n' sudah ada!";
            $_SESSION['flash_type'] = 'danger';
            header("Location:?menu=alat"); exit;
        }
        mysqli_query($conn, "UPDATE alat SET nama_alat='$n', id_kategori='$k', stok='$s' WHERE id_alat='$id_alat'");
        $_SESSION['flash_message'] = "Alat '$n' berhasil diupdate!";
        $_SESSION['flash_type'] = 'success';
    }
    header("Location:?menu=alat"); exit;
}

if (isset($_GET['hapus_alat'])) {
    $id_alat = mysqli_real_escape_string($conn, $_GET['hapus_alat']);
    $cek_nama = mysqli_query($conn, "SELECT nama_alat FROM alat WHERE id_alat='$id_alat'");
    $nama_alat = mysqli_fetch_assoc($cek_nama)['nama_alat'] ?? '';
    
    mysqli_query($conn, "DELETE FROM alat WHERE id_alat='$id_alat'");
    $_SESSION['flash_message'] = "Alat '$nama_alat' berhasil dihapus!";
    $_SESSION['flash_type'] = 'success';
    header("Location:?menu=alat"); exit;
}

    // **PINJAM ALAT**
    if (isset($_POST['pinjam'])) {
        mysqli_query($conn, "INSERT INTO peminjaman (id_user, id_alat, tgl_pinjam, status, denda) VALUES (
        '".$_SESSION['user']['id_user']."', '".$_POST['id_alat']."', CURDATE(), 'pending', 0)");
        header("Location:?menu=lihat&status=pending"); exit;
    }

    // **VERIFIKASI PETUGAS**
    if (isset($_GET['setujui'])) {
        $id_p = $_GET['setujui'];
        $res = mysqli_query($conn, "SELECT id_alat FROM peminjaman WHERE id_pinjam='$id_p'");
        $data = mysqli_fetch_assoc($res);
        $id_alat = $data['id_alat'];
        mysqli_query($conn, "UPDATE peminjaman SET status='disetujui',
        tgl_kembali=DATE_ADD(tgl_pinjam, INTERVAL 3 DAY) WHERE id_pinjam='$id_p'");
        mysqli_query($conn, "UPDATE alat SET stok = stok - 1 WHERE id_alat='$id_alat'"); 
        header("Location:?menu=verifikasi"); exit;
    }

    // **PENGEMBALIAN PETUGAS**
    if (isset($_GET['kembali'])) {
        $id_p = $_GET['kembali'];
        $q = mysqli_query($conn, "SELECT id_alat, DATEDIFF(CURDATE(), tgl_kembali) AS t FROM peminjaman WHERE id_pinjam='$id_p'");
        $d = mysqli_fetch_assoc($q);
        $id_alat = $d['id_alat'];
        $denda = ($d['t'] > 0) ? $d['t'] * 2000 : 0;
        mysqli_query($conn, "UPDATE peminjaman SET
        status='dikembalikan', denda='$denda' WHERE id_pinjam='$id_p'");
        mysqli_query($conn, "UPDATE alat SET stok = stok + 1 WHERE id_alat='$id_alat'");
        header("Location:?menu=kembali"); exit;
    }

    // **PENGEMBALIAN PEMINJAM SENDIRI**
    if (isset($_GET['kembali_peminjam'])) {
        $id_p = $_GET['kembali_peminjam'];
        $q = mysqli_query($conn, "SELECT id_alat, DATEDIFF(CURDATE(), tgl_kembali) AS t, id_user FROM peminjaman WHERE id_pinjam='$id_p'");
        $d = mysqli_fetch_assoc($q);
        
        if ($d['id_user'] == $_SESSION['user']['id_user']) {
            $id_alat = $d['id_alat'];
            $denda = ($d['t'] > 0) ? $d['t'] * 2000 : 0;
            mysqli_query($conn, "UPDATE peminjaman SET
            status='dikembalikan', denda='$denda' WHERE id_pinjam='$id_p'");
            mysqli_query($conn, "UPDATE alat SET stok = stok + 1 WHERE id_alat='$id_alat'");
            header("Location:?menu=pengembalian"); exit;
        } else {
            $error_kembali = "❌ Anda tidak bisa mengembalikan pinjaman orang lain!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Peminjaman Alat</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    body { background-color: #ffffff; }
    .top-menu-container { background: #36739b; padding: 10px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .menu-link {
        color: #bdc3c7;
        text-decoration: none;
        padding: 8px 15px; transition: 0.3s; font-weight: 500; border-radius: 5px; margin: 0 2px;}
    .menu-link:hover { color: #fff; background: rgba(255,255,255,0.1);}
    .menu-link.active { color: #fff; background: #45a3f1; }
    .user-info-bar { background: #549fee; border-bottom: 1px solid #dee2e6; padding: 10px 0; margin-bottom: 30px; }
    .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(255, 0, 0, 0.67); }
    .btn-logout { background: #e74c3c; color: white !important; }
    .btn-logout:hover {background: #c0392b; }
    .btn-login {color: black; background: yellow}
    .btn-login:hover {background: #ffd700}
    .btn-simpan { background: blue; color: white;}
    .btn-simpan:hover { background: navy; color: white;}
    :root { --bs-primary: #1e40af; --bs-primary-rgb: 30,64,175; }
    h1,h2,h3,h4,h5,h6 { font-weight: 700 !important; font-family: 'Times New Roman', sans-serif !important; }
    .admin-protected { background: linear-gradient(45deg, #dc3545, #ff6b6b); border: 2px solid #4edc35 !important; }
    .success-message { background: linear-gradient(45deg, #28a745, #20c997); border: 2px solid #28a745 !important; }
    .alat-telat { border-left: 5px solid #dc3545 !important; background: rgba(220,53,69,0.1) !important; }
    .login-title {
    font-size: 28px;
    font-weight: 800;
    text-transform: uppercase;
    background: linear-gradient(90deg, #c4f63b, #60A5FA, #1E40AF);
    background-size: 300% 300%;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    animation: gradientMove 3s ease infinite;
    letter-spacing: 3px;
}

@keyframes gradientMove {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}
</style>
</head>
<body>
<?php if (!isset($_SESSION['user'])): ?>
<div class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
    <div class="card p-4 shadow-lg" style="width: 100%; max-width: 400px; border-top: 5px solid #2e96f8;">
        <div class="text-center mb-4">
            <h3 class="login-title">LOGIN</h3>
        </div>
        <?php if (isset($error)) echo "<div class='alert alert-danger text-center'>$error</div>"; ?>
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input name="username" class="form-control" required placeholder="Username">
            </div>
            <div class="mb-3">
            <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required placeholder="Password">
            </div>
            <button name="login" class="btn btn-login w-100 fw-bold py-2">MASUK</button>
        </form>
    </div>
</div>

<?php else: ?>
<div class="top-menu-container text-center">
    <div class="container d-flex justify-content-center flex-wrap">
        <a href="index.php" class="menu-link <?= $menu=='dashboard'?'active':'' ?>">Dashboard</a>
        <?php if($role=='admin'): ?>
            <a href="?menu=user" class="menu-link <?= $menu=='user'?'active':'' ?>">User</a>
            <a href="?menu=kategori" class="menu-link <?= $menu=='kategori'?'active':'' ?>">Kategori</a>
            <a href="?menu=alat" class="menu-link <?= $menu=='alat'?'active':'' ?>">Data Alat</a>
        <?php elseif ($role=='petugas'): ?>
            <a href="?menu=verifikasi" class="menu-link <?= $menu=='verifikasi'?'active':'' ?>"><i class="fas fa-check"></i> Verifikasi</a>
            <a href="?menu=kembali" class="menu-link <?= $menu=='kembali'?'active':'' ?>">Pengembalian</a>
        <?php elseif ($role=='peminjam'): ?>
            <a href="?menu=lihat" class="menu-link <?= $menu=='lihat'?'active':'' ?>">Daftar Alat</a>
            <a href="?menu=pinjam" class="menu-link <?= $menu=='pinjam'?'active':'' ?>">Pinjam Alat</a>
            <!-- **MENU BARU UNTUK PEMINJAM** -->
            <a href="?menu=pengembalian" class="menu-link <?= $menu=='pengembalian'?'active':'' ?>">
                <i class="fas fa-undo"></i> Pengembalian Saya
            </a>
        <?php endif; ?>
        <a href="?logout" class="menu-link btn-logout ms-md-4">Logout</a>
    </div>
</div>

<div class="user-info-bar shadow-sm text-center">
    <div class="container">
        <span class="text-muted">Selamat Datang</span>
        <h4 class="fw-bold text-primary mb-0 d-block"><?= $_SESSION['user']['nama'] ?></h4>
        <small class="text-white-50">(@<?= $_SESSION['user']['username'] ?>)</small>
        <span class="badge bg-<?= $role=='admin'?'danger':($role=='petugas'?'warning':'success') ?> ms-2"><?= ucfirst($role) ?></span>
    </div>
</div>

<div class="container pb-5">
    <div class="mb-4 text-center">
        <h2 class="fw-bold text-dark text-uppercase"><?= ucfirst($menu) ?></h2>
        <div class="ms-auto bg-primary" style="width: 50px; height: 3px;"></div>
    </div>

    <?php if($menu=='user' && $role=='admin'): 
        $eu = array();
        if(isset($_GET['edit_user'])) {
            $r = mysqli_query($conn,"SELECT * FROM users WHERE id_user='".$_GET['edit_user']."'");
            $eu = mysqli_fetch_assoc($r);
        }
    ?>
        <?php if ($error_user): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <?= $error_user ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card p-4 mb-4 <?= strpos($error_user, 'berhasil') !== false ? 'success-message' : '' ?>">
            <h5 class="mb-3"><i class="fas fa-user-plus text-primary me-2"></i><?= isset($eu['id_user']) ? 'Edit User' : 'Tambah User Baru' ?></h5>
                        <form method="post" class="row g-3">
                <input type="hidden" name="id" value="<?= @$eu['id_user'] ?>">
                <div class="col-md-3">
                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                    <input name="nama" class="form-control <?= $error_user && strpos($error_user, 'Username') === false ?'is-invalid':'' ?>" value="<?= @$eu['nama'] ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input name="username" class="form-control <?= strpos($error_user, 'Username') !== false ?'is-invalid':'' ?>" value="<?= @$eu['username'] ?>" required>
                    <div class="invalid-feedback"><?= $error_user ?></div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Password <?= empty($eu['id_user']) ? '<span class="text-danger">*</span>' : '' ?></label>
                    <input type="password" name="password" class="form-control <?= empty($eu['id_user']) && strpos($error_user, 'Password') !== false ?'is-invalid':'' ?>" 
                           placeholder="<?= empty($eu['id_user']) ? 'Wajib diisi' : 'Isi jika ganti' ?>" 
                           <?= empty($eu['id_user']) ? 'required' : '' ?>>
                    <div class="form-text"><?= empty($eu['id_user']) ? 'Password wajib untuk user baru' : 'Kosongkan jika tidak ganti' ?></div>
                </div>
                <div class="col-md-2">
    <label class="form-label">Role <span class="text-danger">*</span></label>
    <select name="role" class="form-select" id="roleSelect">
        <!-- **HILANGKAN OPTION ADMIN** -->
        <option value="petugas" <?= (@$eu['role']=='petugas')?'selected':'' ?>>
            Petugas
        </option>
        <option value="peminjam" <?= (@$eu['role']=='peminjam')?'selected':'' ?>>
            Peminjam
        </option>
    </select>
    <small class="text-danger d-block mt-1">
        <i class="fas fa-info-circle"></i> Hanya 1 Admin yang diizinkan.
    </small>
</div>
<?php if($admin_count >= 1): ?>
    
<?php endif; ?>
<!-- **TOMBOl DIPINDAH KE SEBELAH ROLE** -->
<div class="col-md-3 d-flex align-items-end">
    <button name="simpan_user" class="btn btn-primary w-100 <?= $error_user && strpos($error_user, 'Username') !== false ?'disabled':'' ?>">
        <i class="fas fa-save me-1"></i><?= isset($eu['id_user']) ? 'UPDATE' : 'TAMBAH USER' ?>
    </button>
</div>
            </form>
        </div>
        
        <div class="card p-4">
            <div class="row mb-3">
                <div class="col-md-3">
                    <!-- Menambahkan kalimat -->
                </div>
            </div>
            <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead class="table-dark">
            <tr>
                <th>Nama</th>
                <th>Username</th>
                <th>Role</th>
                <th class="text-center">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $q = mysqli_query($conn,"SELECT * FROM users ORDER BY id_user DESC");
            while($u = mysqli_fetch_array($q)) { 
                $is_protected = ($u['role'] == 'admin');
            ?>
            <tr class="<?= $is_protected ? 'table-danger admin' : '' ?>">
                <td><strong><?= $u['nama'] ?></strong></td>
                <td><small class="text-muted">(@<?= $u['username'] ?>)</small></td>
                <td>
                    <span class="badge bg-<?= $u['role']=='admin' ? 'danger' : ($u['role']=='petugas' ? 'warning' : 'success') ?>">
                        <?= ucfirst($u['role']) ?>
                        <?php if($u['role']=='admin'): ?>
                            <i class="fas fa-shield-alt ms-1" title="Admin 100% Dilindungi"></i>
                            <i class="fas fa-lock ms-1" title="Tidak bisa Edit/Hapus"></i>
                        <?php endif; ?>
                    </span>
                </td>
                <td class="text-center">
                    <?php if(!$is_protected): ?>
                        <!-- **HANYA PETUGAS & PEMINJAM YANG BISA DIEDIT/HAPUS** -->
                        <a href='?menu=user&edit_user=<?= $u['id_user'] ?>' class="btn btn-warning btn-sm" title="Edit User">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href='?menu=user&hapus_user=<?= $u['id_user'] ?>' 
                           class="btn btn-danger btn-sm" 
                           onclick="return confirm('Hapus user <?= $u['nama'] ?>?\nPetugas & Peminjam bisa dihapus!')"
                           title="Hapus User">
                            <i class="fas fa-trash"></i>
                        </a>
                    <?php else: ?>
                        <!-- **ADMIN FULLY PROTECTED** -->
                        <button class="btn btn-outline-warning btn-sm disabled" title="Admin tidak bisa diedit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-outline-danger btn-sm disabled" title="Admin tidak bisa dihapus">
                            <i class="fas fa-ban"></i>
                        </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>

    <?php elseif($menu=='kategori'): 
        $ek = array();
        if(isset($_GET['edit_kategori'])){
            $r = mysqli_query($conn,"SELECT * FROM kategori WHERE id_kategori='".$_GET['edit_kategori']."'");
            $ek = mysqli_fetch_assoc($r);
        }
    ?>
        <div class="card p-4 mb-4" style="max-width: 600px; margin: 0 auto;"> 
            <form method="post" class="row g-3">
                <input type="hidden" name="id" value="<?= @$ek['id_kategori'] ?>">
                <div class="col-md-8">
                    <input name="nama" class="form-control" placeholder="Nama Kategori" value="<?= @$ek['nama_kategori'] ?>" required>
                </div>
                <div class="col-md-4">
                    <button name="simpan_kategori" class="btn btn-simpan w-100">SIMPAN</button>
                </div>
            </form>
        </div>
        <div class="card p-4 mx-auto" style="max-width: 800px;">
            <table class="table table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Nama Kategori</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $q = mysqli_query($conn,"SELECT * FROM kategori");
                while($k = mysqli_fetch_array($q)) {
                ?>
                    <tr>
                        <td><?= $k['nama_kategori'] ?></td>
                        <td class="text-end">
                            <a href='?menu=kategori&edit_kategori=<?= $k['id_kategori'] ?>' class="btn btn-sm btn-warning">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href='?menu=kategori&hapus_kategori=<?= $k['id_kategori'] ?>' class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>

    <?php elseif($menu=='alat'): 
        $ea = array();
        if(isset($_GET['edit_alat'])) {
            $r = mysqli_query($conn,"SELECT * FROM alat a JOIN kategori k ON a.id_kategori=k.id_kategori WHERE id_alat='".$_GET['edit_alat']."'"); 
            $ea = mysqli_fetch_assoc($r);
        }
    ?>
        <div class="card p-4 mb-4">
            <form method="post" class="row g-3">
                <input type="hidden" name="id" value="<?= @$ea['id_alat'] ?>">
                <div class="col-md-4">
                    <label class="form-label">Nama Alat</label>
                    <input name="nama" class="form-control" value="<?= @$ea['nama_alat'] ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-select" required>
                        <?php
                        $qk = mysqli_query($conn,"SELECT * FROM kategori"); 
                        while($k = mysqli_fetch_array($qk)) {
                            $sel = (@$ea['id_kategori']==$k['id_kategori']) ? 'selected' : '';
                            echo "<option value='{$k['id_kategori']}' $sel>{$k['nama_kategori']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Stok</label>
                    <input name="stok" class="form-control" value="<?= @$ea['stok'] ?>" type="number" min="0" required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button name="simpan_alat" class="btn btn-primary w-100">SIMPAN ALAT</button>
                </div>
            </form>
        </div>
        <div class="card p-4">
            <table class="table table-bordered table-hover align-middle text-center">
                <thead class="table-light">
                    <tr><th>Nama Alat</th><th>Kategori</th><th>Stok</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php
                $q = mysqli_query($conn,"SELECT a.*, k.nama_kategori FROM alat a JOIN kategori k ON a.id_kategori=k.id_kategori");
                while($a = mysqli_fetch_array($q)) { 
                ?>
                <tr>
                    <td><?= $a['nama_alat'] ?></td>
                    <td><?= $a['nama_kategori'] ?></td>
                    <td><span class="fw-bold <?= $a['stok']==0 ? 'text-danger' : 'text-success' ?>"><?= $a['stok'] ?></span></td>
                    <td>
                        <a href='?menu=alat&edit_alat=<?= $a['id_alat'] ?>' class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href='?menu=alat&hapus_alat=<?= $a['id_alat'] ?>' class="btn btn-danger btn-sm" onclick="return confirm('Hapus alat?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>

    <?php elseif($menu=='lihat'): ?>
        <div class="row">
            <?php
            $q = mysqli_query($conn,"SELECT a.*, k.nama_kategori FROM alat a JOIN kategori k ON a.id_kategori=k.id_kategori ORDER BY a.nama_alat");
            while($a = mysqli_fetch_array($q)) {
            ?>
            <div class="col-md-4 mb-4">
                <div class="card p-3 h-100 border-top border-primary border-4 shadow-sm">
                    <span class="text-uppercase text-muted small fw-bold"><?= $a['nama_kategori'] ?></span>
                    <h5 class="fw-bold my-2 text-dark"><?= $a['nama_alat'] ?></h5>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span>Tersedia: <span class="badge <?= $a['stok']>0 ? 'bg-success' : 'bg-danger' ?>"><?= $a['stok'] ?> Unit</span></span>
                        <?php if($a['stok'] > 0): ?>
                        <a href="?menu=pinjam&id_alat=<?= $a['id_alat'] ?>" class="btn btn-primary btn-sm">Pinjam</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>

    <?php elseif($menu=='pinjam'): 
        $id_alat = $_GET['id_alat'] ?? '';
    ?>
        <div class="card p-5 mx-auto shadow" style="max-width: 500px;">
            <div class="text-center mb-4">
                <i class="fas fa-hand-holding-box fa-3x text-success"></i>
                <h3 class="mt-2">Pinjam Alat</h3>
                <p class="text-muted">Peminjam: <strong><?= $_SESSION['user']['nama'] ?></strong></p>
            </div>
            <form method="post">
                <input type="hidden" name="id_alat" value="<?= $id_alat ?>">
                <div class="mb-4">
                    <label class="form-label fw-bold">Pilih alat yang dibutuhkan</label>
                    <select name="id_alat" class="form-select form-select-lg" required>
                        <option value="">-- Pilih Alat --</option>
                        <?php 
                        $q = mysqli_query($conn,"SELECT * FROM alat WHERE stok > 0");
                        while($a = mysqli_fetch_array($q))
                            echo "<option value='{$a['id_alat']}' ".($id_alat==$a['id_alat']?'selected':'').">{$a['nama_alat']} (Tersedia: {$a['stok']})</option>";
                        ?>
                    </select>
                </div>
                <button name="pinjam" class="btn btn-success btn-lg w-100 fw-bold shadow-sm">AJUKAN SEKARANG</button>
            </form>
        </div>

    <!-- **MENU BARU: PENGEMBALIAN UNTUK PEMINJAM** -->
    <?php elseif($menu=='pengembalian' && $role=='peminjam'): ?>
        <?php if (!empty($error_kembali) && $_SESSION['user']['role'] != 'peminjam'): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= $error_kembali ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

        <div class="card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 text-primary">
                    <i class="fas fa-undo-alt me-2"></i>Alat yang Sedang Anda Pinjam
                </h4>
                <span class="badge bg-info">
                    <?php 
                    $jml_pinjam_aktif = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM peminjaman WHERE id_user='".$_SESSION['user']['id_user']."' AND status='disetujui'"));
                    echo $jml_pinjam_aktif;
                    ?> Aktif
                </span>
            </div>
            
            <?php
            $q = mysqli_query($conn,"SELECT p.*, a.nama_alat, k.nama_kategori, DATEDIFF(CURDATE(), p.tgl_kembali) as telat 
                    FROM peminjaman p 
                    JOIN alat a ON p.id_alat=a.id_alat
                    JOIN kategori k ON a.id_kategori=k.id_kategori
                    WHERE p.id_user='".$_SESSION['user']['id_user']."' AND p.status='disetujui'
                    ORDER BY p.tgl_pinjam DESC");
            
            if(mysqli_num_rows($q) == 0) {
                echo "<div class='text-center py-5'>
                        <i class='fas fa-check-circle fa-3x text-success mb-3'></i>
                        <h5 class='text-muted'>Tidak ada alat yang sedang dipinjam</h5>
                        <p class='text-muted'>Silakan pinjam alat terlebih dahulu</p>
                        <a href='?menu=lihat' class='btn btn-primary'>
                            <i class='fas fa-list me-2'></i>Lihat Daftar Alat
                        </a>
                      </div>";
            } else {
            ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>Alat</th>
                            <th>Kategori</th>
                            <th>Tgl Pinjam</th>
                            <th>Batas Kembali</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while($p = mysqli_fetch_array($q)) { 
                        $status_telat = ($p['telat'] > 0) ? "<span class='badge bg-danger'>Telat {$p['telat']} Hari</span>" : 
                            "<span class='badge bg-success'>Aman</span>";
                        $row_class = ($p['telat'] > 0) ? 'table-danger alat-telat' : '';
                    ?>
                    <tr class="<?= $row_class ?>">
                        <td>
                            <strong><?= $p['nama_alat'] ?></strong>
                        </td>
                        <td><span class="badge bg-light text-dark"><?= $p['nama_kategori'] ?></span></td>
                        <td><?= date('d/m/Y', strtotime($p['tgl_pinjam'])) ?></td>
                        <td>
                            <span class="fw-bold <?= $p['telat'] > 0 ? 'text-danger' : 'text-success' ?>">
                                                                <?= date('d/m/Y', strtotime($p['tgl_kembali'])) ?>
                            </span>
                        </td>
                        <td><?= $status_telat ?></td>
                        <td class="text-center">
                            <?php if($p['telat'] >= 0): ?>
                                <a href='?menu=pengembalian&kembali_peminjam=<?= $p['id_pinjam'] ?>' 
                                    class="btn btn-primary btn-sm" 
                                    onclick="return confirm('Kembalikan alat <?= $p['nama_alat'] ?> sekarang?\n<?php if($p['telat']>0) echo 'Denda: Rp '.($p['telat']*2000); ?>')">
                                    <i class="fas fa-undo me-1"></i>
                                    Kembalikan
                                </a>
                            <?php else: ?>
    <button class="btn btn-success btn-sm disabled">
        <i class="fas fa-handshake me-1"></i>Sedang Dipinjam
    </button>
<?php endif; ?>
                        </td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php } ?>
        </div>

        <!-- Riwayat Pengembalian Peminjam -->
        <div class="card p-4">
            <h5 class="mb-3 text-success">
                <i class="fas fa-history me-2"></i>Riwayat Pengembalian Anda
            </h5>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead class="table-success">
                        <tr>
                            <th>Alat</th>
                            <th>Tgl Kembali</th>
                            <th>Denda</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $q2 = mysqli_query($conn,"SELECT p.*, a.nama_alat 
                            FROM peminjaman p 
                            JOIN alat a ON p.id_alat=a.id_alat 
                            WHERE p.id_user='".$_SESSION['user']['id_user']."' AND p.status='dikembalikan' 
                            ORDER BY p.id_pinjam DESC LIMIT 5");
                    if(mysqli_num_rows($q2) == 0) {
                        echo "<tr><td colspan='4' class='text-center text-muted py-3'>Belum ada riwayat pengembalian</td></tr>";
                    }
                    while($r = mysqli_fetch_array($q2)) {
                    ?>
                    <tr>
                        <td><?= $r['nama_alat'] ?></td>
                        <td><?= date('d/m/Y', strtotime($r['tgl_kembali'])) ?></td>
                        <td>
                            <?php if($r['denda'] > 0): ?>
                                <span class="text-danger fw-bold">Rp <?= number_format($r['denda'], 0, ',', '.') ?></span>
                            <?php else: ?>
                                <span class="text-success">Gratis</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-success">Selesai</span></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif($menu=='verifikasi'): ?>
        
        <div class="card p-4"=
            <h4 class="mb-3"><i class="fas fa-check-circle text-success me-2"></i>Verifikasi Peminjaman</h4>
            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-primary">
                        <tr><th>Nama Peminjam</th><th>Username</th><th>Alat</th><th>Tgl Pinjam</th><th class="text-center">Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php
                    $q = mysqli_query($conn,"SELECT p.*, u.username, u.nama, a.nama_alat 
                            FROM peminjaman p 
                            JOIN users u ON p.id_user=u.id_user 
                            JOIN alat a ON p.id_alat=a.id_alat 
                            WHERE p.status='pending'");
                    while($p = mysqli_fetch_array($q)) {
                    ?>
                    <tr>
                        <td><strong><?= $p['nama'] ?></strong></td>
                        <td><small>(@<?= $p['username'] ?>)</small></td>
                        <td><?= $p['nama_alat'] ?></td>
                        <td><?= date('d/m/Y', strtotime($p['tgl_pinjam'])) ?></td>
                        <td class="text-center">
                            <a href='?menu=verifikasi&setujui=<?= $p['id_pinjam'] ?>' class="btn btn-success btn-sm">
                                <i class="fas fa-check-circle me-1"></i>Setujui
                            </a>
                        </td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif($menu=='kembali'): ?>

        <div class="card p-4 mb-4">
            <h4 class="mb-3 text-primary"><i class="fas fa-clock me-2"></i>Alat Sedang Dipinjam</h4>
            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-info">
                        <tr><th>Nama Peminjam</th><th>Username</th><th>Alat</th><th>Batas Kembali</th><th>Status Telat</th><th class="text-center">Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php
                    $q = mysqli_query($conn,"SELECT p.*, u.username, u.nama, a.nama_alat, DATEDIFF(CURDATE(), p.tgl_kembali) as telat 
                            FROM peminjaman p 
                            JOIN users u ON p.id_user=u.id_user 
                            JOIN alat a ON p.id_alat=a.id_alat 
                            WHERE p.status='disetujui'");
                    
                    if(mysqli_num_rows($q) == 0) {
                        echo "<tr><td colspan='6' class='text-center text-muted py-4'>Tidak ada peminjam aktif</td></tr>";
                    }
                    
                    while($p = mysqli_fetch_array($q)) {
                        $status_telat = ($p['telat'] > 0) ? "<span class='badge bg-danger'>Telat {$p['telat']} Hari</span>" : 
                            "<span class='badge bg-success'>Aman</span>";
                    ?>
                    <tr>
                        <td><strong><?= $p['nama'] ?></strong></td>
                        <td><small>(@<?= $p['username'] ?>)</small></td>
                        <td><?= $p['nama_alat'] ?></td>
                        <td><span class="fw-bold"><?= date('d/m/Y', strtotime($p['tgl_kembali'])) ?></span></td>
                        <td><?= $status_telat ?></td>
                        <td class="text-center">
                            <a href='?menu=kembali&kembali=<?= $p['id_pinjam'] ?>' class="btn btn-primary btn-sm" onclick="return confirm('Proses pengembalian alat ini?')">
                                <i class="fas fa-undo me-1"></i>Proses Kembali
                            </a>
                        </td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-4">
            <h4 class="mb-3 text-success"><i class="fas fa-check-double me-2"></i>Riwayat Pengembalian & Denda</h4>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead class="table-dark">
                        <tr><th>Nama Peminjam</th><th>Username</th><th>Alat</th><th>Tgl Kembali</th><th>Denda</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php
                    $q2 = mysqli_query($conn,"SELECT p.*, u.username, u.nama, a.nama_alat 
                            FROM peminjaman p 
                            JOIN users u ON p.id_user=u.id_user 
                            JOIN alat a ON p.id_alat=a.id_alat 
                            WHERE p.status='dikembalikan' 
                            ORDER BY p.id_pinjam DESC 
                            LIMIT 10");
                    while($r = mysqli_fetch_array($q2)) {
                    ?>
                    <tr>
                        <td><strong><?= $r['nama'] ?></strong></td>
                        <td><small>(@<?= $r['username'] ?>)</small></td>
                        <td><?= $r['nama_alat'] ?></td>
                        <td><?= date('d/m/Y', strtotime($r['tgl_kembali'])) ?></td>
                        <td>
                            <?php if($r['denda'] > 0): ?>
                                <span class="text-danger fw-bold">Rp <?= number_format($r['denda'], 0, ',', '.') ?></span>
                            <?php else: ?>
                                <span class="text-success">Tidak Ada</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-success">Selesai</span></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: // Dashboard
        $jml_user = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
        $jml_alat = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM alat"));
        $jml_pinjam = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM peminjaman"));
        $pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM peminjaman WHERE status='pending'"));
    ?>
        <div class="row text-center mb-5">
            <div class="col-md-3 mb-3">
                <div class="card p-4 bg-white shadow-sm border-bottom border-primary border-4">
                    <i class="fas fa-users fa-2x text-primary mb-3"></i>
                    <h5 class="text-muted">Total User</h5>
                    <h1 class="fw-bold text-primary"><?= $jml_user ?></h1>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card p-4 bg-white shadow-sm border-bottom border-success border-4">
                    <i class="fas fa-box fa-2x text-success mb-3"></i>
                    <h5 class="text-muted">Total Alat</h5>
                    <h1 class="fw-bold text-success"><?= $jml_alat ?></h1>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card p-4 bg-white shadow-sm border-bottom border-warning border-4">
                    <i class="fas fa-handshake fa-2x text-warning mb-3"></i>
                    <h5 class="text-muted">Total Pinjam</h5>
                    <h1 class="fw-bold text-warning"><?= $jml_pinjam ?></h1>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card p-4 bg-white shadow-sm border-bottom border-danger border-4">
                    <i class="fas fa-clock fa-2x text-danger mb-3"></i>
                    <h5 class="text-muted">Pending</h5>
                    <h1 class="fw-bold text-danger"><?= $pending ?></h1>
                </div>
            </div>
        </div>

        <div class="card p-5 text-center shadow">
            <i class="fas fa-laptop-house fa-5x text-primary mb-4"></i>
            <h1 class="fw-bold">Selamat Datang di Peminjaman Alat</h1>
            <h4 class="text-primary mb-2"><?= $_SESSION['user']['nama'] ?></h4>
            <p class="text-muted lead">(@<?= $_SESSION['user']['username'] ?>) | &copy; 2026 Renaldi.</p>
            <?php if($role == 'admin'): ?>
            <div class="mt-4 p-3 bg-light rounded">
                <h6 class="text-primary"><i class="fas fa-crown me-2"></i>Admin</h6>

            </div>
            <?php endif; ?>
        </div>
    <?php endif; // PENUTUP DASHBOARD ?>
</div> <!-- PENUTUP CONTAINER -->

<?php endif; // PENUTUP SESSION USER ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Pesan konfirmasi untuk proteksi admin
    const adminRows = document.querySelectorAll('.admin-protected');
    adminRows.forEach(row => {
        row.title = 'Admin 100% Dilindungi - Tidak bisa Edit/Hapus';
    });
});
</script>
</body>
</html>