<?php
require_once '../config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, full_name, email, password_hash, position_title, role, department FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['position_title'] = $user['position_title'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['department'] = $user['department'];
        header("Location: ../index.php");
        exit;
    } else {
        $error = "Invalid EVSU email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | EVSU-OC SPO ACR Monitoring</title>
    <link rel="icon" href="../assets/spo-logo.jpg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Grenze+Gotisch:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --maroon: #75151b;
            --maroon-dark: #501016;
            --gold: #e8b44b;
            --gold-soft: #ead9a9;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
            color: #252a34;
            background: radial-gradient(circle at 15% 15%, rgba(232, 180, 75, .18), transparent 30%), linear-gradient(135deg, #f3f4f6, #e9ebef);
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        @keyframes login-enter {
            from {
                opacity: 0;
                transform: translateY(14px) scale(.99);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes logo-enter {
            from {
                opacity: 0;
                transform: scale(.86);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .login-wrap {
            width: min(100%, 980px);
        }

        .login-shell {
            display: grid;
            grid-template-columns: .92fr 1.08fr;
            overflow: hidden;
            min-height: 530px;
            background: #fff;
            border: 1px solid var(--gold-soft);
            border-radius: 22px;
            box-shadow: 0 24px 70px rgba(37, 42, 52, .14);
            animation: login-enter .55s cubic-bezier(.2, .8, .2, 1) both;
        }

        .brand-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 52px;
            overflow: hidden;
            color: #fff;
            background: radial-gradient(circle at 85% 15%, rgba(255, 255, 255, .1), transparent 28%), linear-gradient(155deg, var(--maroon), var(--maroon-dark));
            text-align: center;
        }

        .brand-panel:after {
            position: absolute;
            right: -100px;
            bottom: -130px;
            width: 300px;
            height: 300px;
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 50%;
            content: "";
        }

        .brand-logo {
            width: 108px;
            height: 108px;
            object-fit: cover;
            border: 4px solid rgba(255, 255, 255, .9);
            border-radius: 50%;
            box-shadow: 0 10px 24px rgba(0, 0, 0, .2);
            animation: logo-enter .65s .08s cubic-bezier(.2, .8, .2, 1) both;
            transition: transform .25s ease, box-shadow .25s ease;
        }

        .brand-logo:hover {
            transform: scale(1.05) rotate(-3deg);
            box-shadow: 0 14px 28px rgba(0, 0, 0, .26);
        }

        .campus-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 6px;
            padding: 7px 11px;
            color: rgba(255, 255, 255, .88);
            border: 1px solid var(--gold-soft);
            border-radius: 999px;
            background: rgba(255, 255, 255, .07);
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .1em;
        }

        .campus-label i {
            color: var(--gold);
        }

        .brand-panel h1 {
            margin: 14px 0 0;
            font-family: 'Grenze Gotisch', 'Old English Text MT', serif;
            font-size: clamp(3rem, 4.2vw, 4rem);
            font-weight: 600;
            line-height: 1;
        }

        .brand-copy {
            margin-top: 12px;
            color: rgba(255, 255, 255, .8);
            font-size: .95rem;
        }

        .login-panel {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 58px clamp(28px, 6vw, 70px);
        }

        .login-kicker {
            color: var(--maroon);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .14em;
        }

        .login-panel h2 {
            margin: 8px 0;
            font-size: 1.7rem;
            font-weight: 700;
        }

        .login-intro {
            margin-bottom: 24px;
            color: #707987;
        }

        .form-label {
            color: #424a56;
            font-size: .88rem;
            font-weight: 650;
        }

        .form-control {
            min-height: 48px;
            border-color: var(--gold-soft);
            border-radius: 9px;
            transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
        }

        .form-control:focus {
            border-color: var(--gold-soft);
            box-shadow: 0 0 0 .22rem rgba(232, 180, 75, .14);
            transform: translateY(-1px);
        }

        .input-icon {
            position: relative;
        }

        .input-icon>i {
            position: absolute;
            top: 50%;
            left: 15px;
            color: #88919e;
            transform: translateY(-50%);
        }

        .input-icon .form-control {
            padding-left: 42px;
        }

        .password-field .form-control {
            padding-right: 48px;
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 7px;
            padding: 8px 10px;
            color: #6f7885;
            border: 0;
            background: transparent;
            transform: translateY(-50%);
        }

        .password-toggle:hover {
            color: var(--maroon);
        }

        .btn-evsu {
            min-height: 48px;
            color: #fff;
            border: 0;
            border-radius: 9px;
            background: var(--maroon);
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease;
        }

        .btn-evsu:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(80, 16, 22, .2);
        }

        .btn-evsu:active {
            transform: translateY(0);
        }

        .btn-evsu:hover,
        .btn-evsu:focus {
            color: #fff;
            background: var(--maroon-dark);
        }

        .login-help {
            margin-top: 20px;
            color: #77808c;
            font-size: .82rem;
            line-height: 1.55;
        }

        .login-footer {
            padding-top: 18px;
            color: #858d98;
            font-size: .78rem;
            text-align: center;
        }

        @media (max-width: 767.98px) {
            body {
                padding: 18px 12px;
            }

            .login-shell {
                grid-template-columns: 1fr;
                min-height: auto;
                border-radius: 18px;
            }

            .brand-panel {
                align-items: center;
                padding: 28px 24px;
                text-align: center;
            }

            .brand-logo {
                width: 88px;
                height: 88px;
            }

            .campus-label {
                margin-top: 6px;
            }

            .brand-panel h1 {
                margin-top: 12px;
                font-size: 3rem;
            }

            .brand-copy {
                margin-bottom: 0;
                font-size: .88rem;
            }

            .login-panel {
                padding: 34px 26px;
            }
        }

        body {
            font-family: 'DM Sans', 'Segoe UI', system-ui, sans-serif;
        }

        .brand-panel h1 {
            margin-top: 20px;
        }

        .brand-copy {
            margin: 8px 0 0;
            font-size: 1rem;
            font-weight: 500;
        }

        .login-panel h2 {
            margin: 0 0 24px;
            font-size: 2rem;
            letter-spacing: -0.02em;
        }

        /* Clearer fields */
        .form-control {
            border-color: #c9ced8;
        }

        .form-control:focus {
            border-color: var(--maroon);
            box-shadow: 0 0 0 3px rgba(117, 21, 27, .18);
            transform: none;
        }

        /* Easier to read */
        .login-help {
            color: #5f6876;
            font-size: .875rem;
        }

        /* Less decoration */
        body {
            background: #f5f6f8;
        }

        .login-shell {
            border: 0;
        }

        .brand-panel {
            background: linear-gradient(155deg, var(--maroon), var(--maroon-dark));
        }

        .brand-panel:after {
            display: none;
        }
    </style>
</head>

<body>
    <main class="login-wrap">
        <div class="login-shell">
            <section class="brand-panel">
                <img class="brand-logo" src="../assets/spo-logo.jpg" alt="EVSU-OC SPO logo">
                <h1>Observer</h1>
                <p class="brand-copy">ACR Monitoring System</p>
            </section>
            <section class="login-panel">
                <h2>Sign in</h2>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 small" role="alert"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label" for="email">Email address</label>
                        <div class="input-icon">
                            <i class="bi bi-envelope" aria-hidden="true"></i>
                            <input type="email" id="email" name="email" class="form-control" placeholder="name@evsu.edu.ph" autocomplete="username" value="<?= htmlspecialchars($email ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-icon password-field">
                            <i class="bi bi-lock" aria-hidden="true"></i>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" autocomplete="current-password" required>
                            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-evsu w-100 fw-semibold">Sign in <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></button>
                </form>
                <p class="login-help"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Need access? Contact your administrator.</p>
            </section>
        </div>
    </main>
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.querySelector('.password-toggle');
        passwordToggle.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            passwordToggle.setAttribute('aria-pressed', String(showPassword));
            passwordToggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            passwordToggle.innerHTML = `<i class="bi ${showPassword ? 'bi-eye-slash' : 'bi-eye'}" aria-hidden="true"></i>`;
        });
    </script>
</body>

</html>