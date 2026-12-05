<?php
require_once __DIR__ . '/_session.php';
app_session_start();

$error = '';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$roleHome = isset($_SESSION['role']) && is_string($_SESSION['role'])
    ? app_role_home($_SESSION['role'])
    : null;

if (isset($_SESSION['user_id']) && $roleHome !== null) {
    header('Location: ' . $roleHome);
    exit;
}

$loggedOut = ($_SESSION['logged_out'] ?? false) === true;
unset($_SESSION['logged_out']);

if ($requestMethod === 'POST') {
    $username = $_POST['username'] ?? null;
    $password = $_POST['password'] ?? null;

    if (!is_string($username) || !is_string($password) || trim($username) === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        try {
            require_once __DIR__ . '/_conn.php';

            $statement = $conn->prepare('SELECT id, username, password, role FROM users WHERE username = ?');
            $username = trim($username);
            $statement->bind_param('s', $username);
            $statement->execute();
            $result = $statement->get_result();
            $user = $result->fetch_assoc();
            $statement->close();

            $roleHome = $user !== null ? app_role_home($user['role']) : null;
            if ($user === null || !password_verify($password, $user['password']) || $roleHome === null) {
                $error = 'Invalid username or password.';
            } else {
                session_regenerate_id(true);
                $_SESSION = [];
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['last_activity'] = time();

                try {
                    $sessionStatement = $conn->prepare('INSERT INTO sessions (username, role) VALUES (?, ?)');
                    $sessionStatement->bind_param('ss', $user['username'], $user['role']);
                    $sessionStatement->execute();
                    $_SESSION['session_log_id'] = (int) $conn->insert_id;
                    $sessionStatement->close();
                } catch (mysqli_sql_exception $exception) {
                    error_log($exception->getMessage());
                }

                header('Location: ' . $roleHome);
                exit;
            }
        } catch (mysqli_sql_exception $exception) {
            error_log($exception->getMessage());
            $error = 'Unable to log in right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ff9800">
    <title>Login</title>
    <link rel="stylesheet" href="styles.css?v=18">
</head>
<body>
    <header class="site-header">
        <a class="brand" aria-label="WeGoodCoffee home"><img class="brand-logo" src="img/logo.png" alt=""><span class="brand-name">WeGoodCoffee</span></a>
    </header>

    <main class="login-stage">
        <section class="login-hero" aria-label="WeGoodCoffee">
            <h1>WE GOOD<br>COFFEE</h1>
            <p>Orders, inventory and staff in one calm place.<br>We good always.</p>
        </section>
        <section class="login-card" aria-labelledby="login-title">
            <h1 id="login-title"><img class="login-logo" src="img/logo.png" alt="WeGoodCoffee"></h1>
            <h2 class="login-card-title">Welcome back</h2>
            <p class="login-card-subtitle">Log in to continue to your dashboard.</p>

            <?php if (($_GET['expired'] ?? '') === '1'): ?>
                <div class="alert alert-warning alert-dismissible" role="status">
                    <span>Your session ended after 5 minutes of inactivity. Please log in again.</span>
                    <button type="button" class="btn-close" data-dismiss-alert aria-label="Dismiss message"></button>
                </div>
            <?php elseif ($loggedOut): ?>
                <div class="alert alert-success alert-dismissible" role="status">
                    <span>You have been logged out.</span>
                    <button type="button" class="btn-close" data-dismiss-alert aria-label="Dismiss message"></button>
                </div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger<?= $error === 'Invalid username or password.' ? ' alert-dismissible' : '' ?>" role="alert">
                    <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if ($error === 'Invalid username or password.'): ?>
                        <button type="button" class="btn-close" data-dismiss-alert aria-label="Dismiss message"></button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form class="login-form" action="" method="post">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" placeholder="Enter your username" autocomplete="username" required>

                <div class="password-label">
                    <label for="password">Password</label>
                </div>
                <div class="password-input-wrap">
                    <input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
                    <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                            <path class="password-eye-slash" d="M4 4l16 16"></path>
                        </svg>
                    </button>
                </div>

                <button type="submit">Log in</button>
            </form>
        </section>
    </main>
    <script>
        document.addEventListener('click', function (event) {
            var target = event.target;
            if (!(target instanceof Element)) {
                return;
            }

            var dismissButton = target.closest('[data-dismiss-alert]');
            if (dismissButton) {
                dismissButton.closest('.alert').remove();
                return;
            }

            var passwordToggle = target.closest('.password-toggle');
            if (passwordToggle) {
                var passwordInput = document.getElementById('password');
                var showPassword = passwordInput.type === 'password';
                passwordInput.type = showPassword ? 'text' : 'password';
                passwordToggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
                passwordToggle.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
                passwordToggle.classList.toggle('is-visible', showPassword);
            }
        });
    </script>
</body>
</html>