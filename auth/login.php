
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';

$pesan = '';
$loginIdentifier = '';

$registrasiBerhasil = isset($_GET['registered']) && $_GET['registered'] == 1;

// PROSES LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginIdentifier = trim($_POST['login_identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($loginIdentifier === '' || $password === '') {
        $pesan = 'Please enter your email/username and password.';
    } else {

        // 1. MEMERIKSA AKUN PENGUNJUNG
        $queryUser = "
            SELECT *
            FROM users
            WHERE email = ? OR username = ?
            LIMIT 1
        ";

        $stmtUser = mysqli_prepare($conn, $queryUser);

        if ($stmtUser) {
            mysqli_stmt_bind_param(
                $stmtUser,
                "ss",
                $loginIdentifier,
                $loginIdentifier
            );

            mysqli_stmt_execute($stmtUser);
            $resultUser = mysqli_stmt_get_result($stmtUser);
            $user = mysqli_fetch_assoc($resultUser);

            mysqli_stmt_close($stmtUser);
        } else {
            $user = null;
        }

        // LOGIN PENGUNJUNG
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            unset(
                $_SESSION['admin_id'],
                $_SESSION['admin_name'],
                $_SESSION['user_id'],
                $_SESSION['kode_user'],
                $_SESSION['username'],
                $_SESSION['full_name'],
                $_SESSION['role'],
                $_SESSION['profile_picture']
            );

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['kode_user'] = $user['kode_user'];
            $_SESSION['role'] = 'pengunjung';
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];

            if (!empty($user['profile_picture'])) {
                $_SESSION['profile_picture'] = $user['profile_picture'];
            }

            header("Location: /van_gogh_museum/index.php");
            exit;
        }

        // 2. MEMERIKSA AKUN ADMINISTRATOR
        $queryAdmin = "
            SELECT *
            FROM admin
            WHERE (email = ? OR username = ?)
              AND status_admin = 'Aktif'
            LIMIT 1
        ";

        $stmtAdmin = mysqli_prepare($conn, $queryAdmin);

        if ($stmtAdmin) {
            mysqli_stmt_bind_param(
                $stmtAdmin,
                "ss",
                $loginIdentifier,
                $loginIdentifier
            );

            mysqli_stmt_execute($stmtAdmin);
            $resultAdmin = mysqli_stmt_get_result($stmtAdmin);
            $admin = mysqli_fetch_assoc($resultAdmin);

            mysqli_stmt_close($stmtAdmin);
        } else {
            $admin = null;
        }

        // LOGIN ADMINISTRATOR
        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);

            unset(
                $_SESSION['user_id'],
                $_SESSION['kode_user'],
                $_SESSION['full_name'],
                $_SESSION['profile_picture'],
                $_SESSION['admin_id'],
                $_SESSION['admin_name'],
                $_SESSION['username'],
                $_SESSION['role']
            );

            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_name'] = $admin['nama_admin'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['role'] = 'admin';

            header("Location: /van_gogh_museum/admin/index.php");
            exit;
        }

        // 3. LOGIN GAGAL
        $pesan = 'Email, username, or password is incorrect.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Van Gogh Museum</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap"
        rel="stylesheet"
    >

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;

            background-image: url("/van_gogh_museum/assets/images/background/Vangogh-Museum Entrance-D.jpg");
            background-size: cover;
            background-position: center;
            background-attachment: fixed;

            font-family: "Outfit", sans-serif;
            font-optical-sizing: auto;
            font-style: normal;
            font-weight: 400;
        }

        .main-form {
            width: 500px;
            max-width: 100%;
            color: white;
        }

        h2 {
            margin: 0 0 10px;
            text-align: center;
            font-size: 40px;
            font-weight: 600;
        }

        .description {
            margin-bottom: 25px;
            text-align: center;
            color: white;
            font-size: 15px;
            line-height: 1.6;
            font-weight: 300;
        }

        fieldset {
            padding: 25px;
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 5px;
            background-color: rgba(0, 0, 0, 0.7);
            color: white;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: inline-block;
            margin-bottom: 8px;
            font-size: 15px;
            font-weight: 400;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            height: 40px;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 3px;
            background-color: white;
            color: #222;
            font-family: inherit;
            font-size: 14px;
        }

        input:focus {
            outline: 2px solid #F9D71C;
            border-color: #F9D71C;
        }

        .error {
            margin-bottom: 20px;
            padding: 12px;
            border: 1px solid #ff0000;
            border-radius: 3px;
            background-color: rgba(255, 0, 0, 1);
            color: white;
            font-size: 14px;
        }

        .success {
            margin-bottom: 20px;
            padding: 12px;
            border: 1px solid #4caf50;
            border-radius: 3px;
            background-color: rgba(46, 125, 50, 0.9);
            color: white;
            font-size: 14px;
        }

        .btn {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        button {
            padding: 10px 20px;
            border: none;
            border-radius: 3px;
            background-color: #F9D71C;
            color: rgb(5, 0, 0);
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        button[type="submit"] {
            flex: 1;
        }

        button:hover {
            background-color: #e5c20f;
        }

        .register-link,
        .back-link {
            display: block;
            margin-top: 18px;
            color: #F9D71C;
            text-align: center;
            font-size: 14px;
            text-decoration: none;
        }

        .register-link:hover,
        .back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            body {
                padding: 25px 15px;
            }

            h2 {
                font-size: 32px;
            }

            fieldset {
                padding: 20px;
            }
        }
    </style>
</head>

<body>
<main class="main-form">
    <form action="" method="POST">
        <fieldset>
            <h2>Login</h2>

            <p class="description">
                Welcome to Van Gogh Museum.<br>
                Login to continue planning your museum visit.
            </p>

            <?php if ($registrasiBerhasil): ?>
                <div class="success" role="status">
                    Registration successful! Please login with your account.
                </div>
            <?php endif; ?>

            <?php if ($pesan !== ''): ?>
                <div class="error" role="alert">
                    <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="login_identifier">
                    Email Address or Username
                </label>

                <input
                    type="text"
                    id="login_identifier"
                    name="login_identifier"
                    placeholder="Enter your email or username"
                    autocomplete="username"
                    value="<?= htmlspecialchars($loginIdentifier, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="btn">
                <button type="submit">Login</button>
            </div>

            <a href="register-page.php" class="register-link">
                Don't have an account? Register here
            </a>

            <a href="../index.php" class="back-link">
                Back to Home
            </a>
        </fieldset>
    </form>
</main>
</body>
</html>
