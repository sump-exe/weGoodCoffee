<?php
require_once __DIR__ . '/../_session.php';
app_require_role('manager');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles.css?v=9">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Sales Reports | WeGoodCoffee</title>
</head>
<body class="manager-page">
    <header class="site-header navbar navbar-expand-lg navbar-dark">
        <a class="brand" href="summary.php" aria-label="WeGoodCoffee manager home"><img class="brand-logo" src="../img/logo.png" alt=""><span class="brand-name">WeGoodCoffee</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#managerNavigation" aria-controls="managerNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="managerNavigation">
            <nav class="header-nav navbar-nav" aria-label="Manager navigation">
                <a class="nav-link" href="summary.php">Summary</a>
                <a class="nav-link active" href="index.php" aria-current="page">Sales Reports</a>
                <a class="nav-link" href="menuItems.php">Menu Items</a>
            </nav>
            <div class="header-account d-flex align-items-center gap-3">
                <?php app_render_user_profile(); ?>
                <form action="../logout.php" method="post">
                    <button class="btn btn-sm btn-light" type="submit">Log out</button>
                </form>
            </div>
        </div>
    </header>
    <main class="manager-stage">
        <div class="manager-content">
            <section aria-labelledby="reports-title">
                <h1 id="reports-title">Sales Reports</h1>
                <p class="manager-subtitle">View daily sales and best-selling items.</p>
                <div class="manager-cards">
                    <article class="manager-card manager-card-reports">
                        <h2>Coming soon</h2>
                        <p>Suggested next feature: daily sales and best-selling items.</p>
                    </article>
                </div>
            </section>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script
        src="<?= htmlspecialchars(app_base_path() . '/session.js', ENT_QUOTES, 'UTF-8') ?>"
        data-logout-url="<?= htmlspecialchars(app_base_path() . '/logout.php', ENT_QUOTES, 'UTF-8') ?>"
        data-ping-url="<?= htmlspecialchars(app_base_path() . '/session_ping.php', ENT_QUOTES, 'UTF-8') ?>"
        data-login-url="<?= htmlspecialchars(app_base_path() . '/index.php', ENT_QUOTES, 'UTF-8') ?>"
        data-timeout-ms="<?= APP_IDLE_TIMEOUT_SECONDS * 1000 ?>"
        defer
    ></script>
</body>
</html>
