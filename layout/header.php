
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isAdmin = !empty($_SESSION['admin_id']) && ($_SESSION['role'] ?? '') === 'admin';
$isUser = !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'pengunjung';
$isLoggedIn = $isAdmin || $isUser;

if ($isAdmin) {
    $profileName = $_SESSION['admin_name'] ?? 'Administrator';
} elseif ($isUser) {
    $profileName = $_SESSION['username'] ?? 'Pengguna';
} else {
    $profileName = 'Anonymous';
}

$profileInitial = $isLoggedIn
    ? strtoupper(mb_substr(trim($profileName), 0, 1, 'UTF-8'))
    : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Van Gogh Museum</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/van_gogh_museum/css/General_CSS.css">

    <style>
        .topbar-avatar {
            width: 36px;
            height: 36px;
            min-width: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #000;
            color: #fff;
            font-family: 'Outfit', sans-serif;
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .user-dropdown-summary {
            display: flex;
            align-items: center;
            gap: 9px;
        }
    </style>
</head>
<body>
<header>
    <section class="identity">
        <a href="/van_gogh_museum/index.php">
            <h1>Van Gogh Museum</h1>
        </a>
    </section>

    <form action="/van_gogh_museum/search.php" method="GET" class="search">
        <input
            type="text"
            name="search"
            placeholder="Search Van Gogh Museum"
            value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
            required
        >
        <button type="submit">Search</button>
    </form>

    <div class="user-dropdown">
        <details>
            <summary class="user-dropdown-summary">
                <?php if ($isLoggedIn): ?>
                    <span class="topbar-avatar">
                        <?= htmlspecialchars($profileInitial, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                <?php endif; ?>

                <?= htmlspecialchars($profileName, ENT_QUOTES, 'UTF-8'); ?>
                <span class="dropdown-arrow">▼</span>
            </summary>

            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="/van_gogh_museum/admin/index.php">Dashboard Admin</a>
                    <a href="/van_gogh_museum/auth/log-out.php">Log out</a>
                <?php elseif ($isUser): ?>
                    <a href="/van_gogh_museum/user/dashboard-user.php?tab=account">Profil Saya</a>
                    <a href="/van_gogh_museum/auth/log-out.php">Log out</a>
                <?php else: ?>
                    <a href="/van_gogh_museum/auth/register-page.php">Register</a>
                    <hr>
                    <a href="/van_gogh_museum/auth/login.php">Log in</a>
                <?php endif; ?>
            </div>
        </details>
    </div>
</header>
