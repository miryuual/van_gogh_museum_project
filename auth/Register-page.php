
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $language = $_POST['language'] ?? '';
    $interests = $_POST['interest'] ?? [];
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm-password'] ?? '';

    // Validasi data wajib
    if ($fullname === '') {
        $errors[] = 'Full Name wajib diisi.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }

    if ($username === '') {
        $errors[] = 'Username wajib diisi.';
    }

    if ($birthdate === '') {
        $errors[] = 'Date of Birth wajib diisi.';
    }

    // Validasi password
    if ($password !== $confirmPassword) {
        $errors[] = 'Password dan Confirm Password tidak sama.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }

    // Validasi persetujuan
    if (!isset($_POST['terms'])) {
        $errors[] = 'Silakan setujui Terms and Conditions.';
    }

    if (!isset($_POST['privacy'])) {
        $errors[] = 'Silakan setujui Privacy Policy.';
    }

    // Validasi Collection Interests
    $allowedInterests = [
        'painting',
        'drawing',
        'letters',
        'prints',
        'others'
    ];

    if (!is_array($interests)) {
        $interests = [];
    }

    $interests = array_values(
        array_intersect($interests, $allowedInterests)
    );

    // Validasi gender dan bahasa
    if (!in_array($gender, ['male', 'female'], true)) {
        $errors[] = 'Pilihan gender tidak valid.';
    }

    if (!in_array($language, ['english', 'dutch', 'indonesian'], true)) {
        $errors[] = 'Pilihan bahasa tidak valid.';
    }

    // Memeriksa email dan username
    if (empty($errors)) {
        try {
            $queryCheck = "
                SELECT user_id
                FROM users
                WHERE email = ? OR username = ?
                LIMIT 1
            ";

            $check = mysqli_prepare($conn, $queryCheck);

            if (!$check) {
                throw new RuntimeException(mysqli_error($conn));
            }

            mysqli_stmt_bind_param($check, "ss", $email, $username);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);

            if (mysqli_stmt_num_rows($check) > 0) {
                $errors[] = 'Email atau username sudah digunakan.';
            }

            mysqli_stmt_close($check);
        } catch (Throwable $e) {
            error_log('Register check error: ' . $e->getMessage());
            $errors[] = 'Pemeriksaan akun gagal. Silakan coba kembali.';
        }
    }

    // Menyimpan data pengguna
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $collectionInterests = json_encode(
            $interests,
            JSON_UNESCAPED_UNICODE
        );

        try {
            $query = "
                INSERT INTO users (
                    full_name,
                    birthdate,
                    email,
                    gender,
                    preferred_language,
                    collection_interests,
                    username,
                    password
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = mysqli_prepare($conn, $query);

            if (!$stmt) {
                throw new RuntimeException(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "ssssssss",
                $fullname,
                $birthdate,
                $email,
                $gender,
                $language,
                $collectionInterests,
                $username,
                $hashedPassword
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);

            header('Location: login.php?registered=1');
            exit;
        } catch (Throwable $e) {
            error_log('Register insert error: ' . $e->getMessage());
            $errors[] = 'Registrasi gagal. Silakan coba kembali.';
        }
    }
}

// Mempertahankan pilihan Collection Interests
$selectedInterests = $_POST['interest'] ?? [];

if (!is_array($selectedInterests)) {
    $selectedInterests = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register - Van Gogh Museum</title>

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
            padding: 40px 20px;
            background-image: url("/van_gogh_museum/assets/images/background/Vangogh-Museum Entrance-D.jpg");
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            font-family: "Outfit", sans-serif;
            font-optical-sizing: auto;
            font-style: normal;
            font-weight: 600;
        }

        .main-form {
            width: 700px;
            max-width: 100%;
            margin: 20px auto;
            padding-bottom: 40px;
            color: white;
            font-weight: 300;
        }

        h2 {
            margin: 0 0 10px;
            text-align: center;
            font-size: 40px;
        }

        fieldset {
            padding: 25px;
            background-color: rgba(0, 0, 0, 0.7);
            color: white;
        }

        form input[type="text"],
        form input[type="email"],
        form input[type="password"],
        form input[type="date"],
        form select {
            width: 100%;
            height: 35px;
            padding: 5px 10px;
            font-family: inherit;
        }

        form input:focus,
        form select:focus {
            outline: 2px solid #F9D71C;
            border-color: #F9D71C;
        }

        form input[type="checkbox"],
        form input[type="radio"] {
            width: 17px;
            height: 17px;
            margin: 0 6px 0 5px;
            accent-color: #F9D71C;
            cursor: pointer;
            vertical-align: middle;
        }

        form input[type="checkbox"] + label,
        form input[type="radio"] + label {
            cursor: pointer;
            vertical-align: middle;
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
            color: #050000;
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

        .gender-options {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 8px;
        }

        .collection-options {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
            margin-top: 8px;
        }

        .collection-options .option {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .agreement-options {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 25px;
        }

        .agreement-options .option {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            line-height: 1.5;
        }

        .agreement-options input[type="checkbox"] {
            flex-shrink: 0;
            margin-top: 5px;
        }

        .error-message {
            margin-bottom: 15px;
            color: #ff7777;
        }

        .error-message p {
            margin: 5px 0;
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
        .back-link:hover,
        .privacy-inf:hover {
            text-decoration: underline;
        }

        .privacy-inf {
            color: white;
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 15px;
            }

            .main-form {
                width: 100%;
                margin: 10px auto;
            }

            fieldset {
                padding: 20px;
            }

            h2 {
                font-size: 30px;
            }
        }
    </style>
</head>

<body>
<form action="register-page.php" method="POST" class="main-form">
    <fieldset>
        <h2>Registration Form</h2>

        <?php if (!empty($errors)): ?>
            <div class="error-message" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p>
            <label for="fullname">Full Name</label><br>
            <input
                type="text"
                id="fullname"
                name="fullname"
                placeholder="Enter your full name"
                value="<?= htmlspecialchars($_POST['fullname'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                required
            >
        </p>

        <p>
            <label for="email">Email Address</label><br>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="example@email.com"
                value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                required
            >
        </p>

        <p>
            <label for="birthdate">Date of Birth</label><br>
            <input
                type="date"
                id="birthdate"
                name="birthdate"
                value="<?= htmlspecialchars($_POST['birthdate'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                required
            >
        </p>

        <p>
            <label>Gender</label><br>

            <input
                type="radio"
                id="male"
                name="gender"
                value="male"
                <?= (($_POST['gender'] ?? '') === 'male') ? 'checked' : '' ?>
                required
            >
            <label for="male">Male</label>

            <input
                type="radio"
                id="female"
                name="gender"
                value="female"
                <?= (($_POST['gender'] ?? '') === 'female') ? 'checked' : '' ?>
            >
            <label for="female">Female</label>
        </p>

        <p>
            <label for="language">Preferred Language</label><br>

            <select id="language" name="language" required>
                <option value="">-- Select Language --</option>
                <option value="english" <?= (($_POST['language'] ?? '') === 'english') ? 'selected' : '' ?>>
                    English
                </option>
                <option value="dutch" <?= (($_POST['language'] ?? '') === 'dutch') ? 'selected' : '' ?>>
                    Dutch
                </option>
                <option value="indonesian" <?= (($_POST['language'] ?? '') === 'indonesian') ? 'selected' : '' ?>>
                    Indonesian
                </option>
            </select>
        </p>

        <p>
            <label>Collection Interests</label><br>

            <?php
            $interestOptions = [
                'painting' => 'Paintings',
                'drawing' => 'Drawings',
                'letters' => 'Letters',
                'prints' => 'Prints',
                'others' => 'Others'
            ];
            ?>

            <?php foreach ($interestOptions as $value => $label): ?>
                <input
                    type="checkbox"
                    id="<?= $value ?>"
                    name="interest[]"
                    value="<?= $value ?>"
                    <?= in_array($value, $selectedInterests, true) ? 'checked' : '' ?>
                >
                <label for="<?= $value ?>"><?= $label ?></label>
                <br>
            <?php endforeach; ?>
        </p>

        <p>
            <label for="username">Username</label><br>
            <input
                type="text"
                id="username"
                name="username"
                placeholder="Create your username"
                value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                required
            >
        </p>

        <p>
            <label for="password">Password</label><br>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Minimum 8 characters"
                minlength="8"
                required
            >
        </p>

        <p>
            <label for="confirm-password">Confirm Password</label><br>
            <input
                type="password"
                id="confirm-password"
                name="confirm-password"
                placeholder="Re-enter your password"
                required
            >
        </p>

        <div class="agreement-options">
            <div class="option">
                <input
                    type="checkbox"
                    id="terms"
                    name="terms"
                    value="accepted"
                    <?= isset($_POST['terms']) ? 'checked' : '' ?>
                    required
                >
                <label for="terms">
                    I agree to the
                    <a class="privacy-inf" href="privacy-policy.php">
                        Terms and Conditions.
                    </a>
                </label>
            </div>

            <div class="option">
                <input
                    type="checkbox"
                    id="privacy"
                    name="privacy"
                    value="accepted"
                    <?= isset($_POST['privacy']) ? 'checked' : '' ?>
                    required
                >
                <label for="privacy">
                    I have read and understood the
                    <a class="privacy-inf" href="privacy-policy.php">
                        Privacy Policy.
                    </a>
                </label>
            </div>
        </div>

        <div class="btn">
            <button type="submit">Create Account</button>
        </div>

        <a href="login.php" class="register-link">
            Already have an account? Login here
        </a>

        <a href="../index.php" class="back-link">
            Back to Home
        </a>
    </fieldset>
</form>
</body>
</html>
