<?php
session_start();

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $role = $_POST["role"] ?? "rw";
    $password = $_POST["password"] ?? "";

    if ($role === "kelurahan" || $role === "lpmk") {
        /* ===== LOGIN KELURAHAN / LPMK ===== */
        $username = $_POST["username"] ?? "";

        if ($username === "" || $password === "") {
            $error = "Username dan Password wajib diisi";
        } elseif ($username === "kelurahan" && $password === "478948") {
            $_SESSION["login"] = true;
            $_SESSION["role"] = "kelurahan";
            $_SESSION["user"] = "kelurahan";

            header("Location: kelurahan/index.php");
            exit;
        } elseif ($username === "LPMK" && $password === "lpmk3005") {
            $_SESSION["login"] = true;
            $_SESSION["role"] = "lpmk";
            $_SESSION["user"] = "LPMK";

            header("Location: kelurahan/index.php");
            exit;
        } else {
            $error = "Username atau Password salah";
        }
    } else {
        /* ===== LOGIN RW ===== */
        $rw = $_POST["rw"] ?? "";

        if ($rw === "" || $password === "") {
            $error = "RW dan Password wajib dipilih";
        } else {
            $suffix = ((int)$rw % 2 === 1) ? "a" : "b";
            $password_benar = "Pandanwangi" . $rw . $suffix;

            if ($password === $password_benar) {
                $_SESSION["login"] = true;
                $_SESSION["role"] = "rw";
                $_SESSION["rw"] = (int)$rw;

                header("Location: index.php");
                exit;
            } else {
                $error = "RW atau Password salah";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="icon" href="favicon.ico?v=2" type="image/x-icon">
<meta charset="UTF-8">
<title>Login | SIMPAN - Sistim Informasi Musrenbang Pandanwangi</title>

<style>
* { box-sizing: border-box; }

body {
    font-family: Arial, sans-serif;
    background: #f3f4f6;
    height: 100vh;
    margin: 0;

    display: flex;
    align-items: center;
    justify-content: center;
}

.login-box {
    width: 360px;
    background: #ffffff;
    padding: 24px;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
}

.login-brand {
    text-align: center;
    margin-bottom: 24px;
}

.login-logo {
    margin: 0 0 8px;
    color: #123caa;
    font-size: 44px;
    font-weight: 800;
    letter-spacing: 2px;
    line-height: 1.1;
}

.login-tagline {
    margin: 0;
    color: #475569;
    font-size: 14px;
    line-height: 1.5;
}

.form-group {
    margin-bottom: 14px;
}

label {
    font-weight: bold;
    display: block;
    margin-bottom: 6px;
}

select, input {
    width: 100%;
    padding: 10px;
    font-size: 14px;
    border-radius: 4px;
    border: 1px solid #ccc;
}

select:focus, input:focus {
    border-color: #2563eb;
    outline: none;
}

button {
    width: 100%;
    padding: 10px;
    background: #2563eb;
    color: #fff;
    font-size: 15px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

button:hover {
    background: #1e40af;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 12px;
    font-size: 14px;
    text-align: center;
}
</style>
</head>

<body>

<div class="login-box">
    <header class="login-brand">
        <h1 class="login-logo">SIMPAN</h1>
        <p class="login-tagline">Sistim Informasi Musrenbang<br>Pandanwangi</p>
    </header>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- ROLE SELECTOR -->
    <div class="form-group">
        <label>Login Sebagai</label>
        <select name="role" id="loginRole" onchange="toggleRole()" required>
            <option value="rw">RW</option>
            <option value="kelurahan">Kelurahan</option>
            <option value="lpmk">LPMK</option>
        </select>
    </div>

    <form method="post" id="loginForm">
        <input type="hidden" name="role" id="roleInput" value="rw">

        <!-- FIELD RW -->
        <div id="fieldRW">
            <div class="form-group">
                <label>Nomor RW</label>
                <select name="rw" required>
                    <option value="">-- Pilih RW --</option>
                    <?php for ($i = 1; $i <= 14; $i++): ?>
                        <option value="<?= $i ?>">RW <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <!-- FIELD KELURAHAN -->
        <div id="fieldKelurahan" style="display:none">
            <div class="form-group">
                <label>Username</label>
                <input type="text"
                       name="username"
                       placeholder="Masukkan username"
                       autocomplete="off">
            </div>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password"
                   name="password"
                   placeholder="Masukkan password"
                   required>
        </div>

        <button type="submit">Login</button>
    </form>
</div>

<script>
function toggleRole() {
    const role = document.getElementById('loginRole').value;
    document.getElementById('roleInput').value = role;
    document.getElementById('fieldRW').style.display = (role === 'rw') ? '' : 'none';
    document.getElementById('fieldKelurahan').style.display = (role === 'kelurahan' || role === 'lpmk') ? '' : 'none';

    /* toggle required */
    const rwSelect = document.querySelector('#fieldRW select');
    const kelInput = document.querySelector('#fieldKelurahan input');
    if (role === 'rw') {
        rwSelect.required = true;
        kelInput.required = false;
        kelInput.value = '';
    } else {
        rwSelect.required = false;
        rwSelect.value = '';
        kelInput.required = true;
    }
}
</script>

</body>
</html>
