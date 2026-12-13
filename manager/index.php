<?php
require_once __DIR__ . '/../_session.php';
app_require_role('manager');
require_once __DIR__ . '/../_conn.php';

function manager_report_top_items(mysqli $conn, string $start, string $end, ?string $category): array
{
    $sql = 'SELECT mi.name, SUM(oi.quantity) AS quantity_sold
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        INNER JOIN menu_items mi ON mi.id = oi.menu_item_id
        WHERE o.order_date >= ? AND o.order_date < ?';
    if ($category !== null) {
        $sql .= ' AND mi.category = ?';
    }
    $sql .= ' GROUP BY mi.id, mi.name ORDER BY quantity_sold DESC, mi.name ASC LIMIT 3';

    $statement = $conn->prepare($sql);
    if ($category === null) {
        $statement->bind_param('ss', $start, $end);
    } else {
        $statement->bind_param('sss', $start, $end, $category);
    }
    $statement->execute();
    $result = $statement->get_result();
    $items = [];
    while ($item = $result->fetch_assoc()) {
        $items[] = [
            'name' => $item['name'],
            'quantity_sold' => (int) $item['quantity_sold'],
        ];
    }
    $result->free();
    $statement->close();

    return $items;
}

$currentDate = new DateTimeImmutable('now');
$currentYear = (int) $currentDate->format('Y');
$availableYears = [$currentYear];
$period = $_GET['period'] ?? 'month';
$period = is_string($period) && in_array($period, ['month', 'year'], true) ? $period : 'month';
$yearInput = $_GET['year'] ?? $currentYear;
$monthInput = $_GET['month'] ?? (int) $currentDate->format('n');
$requestedYear = is_string($yearInput) || is_int($yearInput)
    ? filter_var($yearInput, FILTER_VALIDATE_INT)
    : false;
$requestedMonth = is_string($monthInput) || is_int($monthInput)
    ? filter_var($monthInput, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 12],
    ])
    : false;
$selectedYear = $currentYear;
$selectedMonth = $requestedMonth === false ? (int) $currentDate->format('n') : $requestedMonth;
$reportReady = false;
$loadError = '';
$report = ['transaction_count' => 0, 'sales_total' => 0, 'average_revenue' => 0];
$topItems = ['Overall' => [], 'Food' => [], 'Drinks' => []];
$periodLabel = '';

try {
    $yearResult = $conn->query(
        'SELECT DISTINCT YEAR(order_date) AS report_year FROM orders ORDER BY report_year DESC'
    );
    while ($row = $yearResult->fetch_assoc()) {
        $reportYear = (int) $row['report_year'];
        if ($reportYear >= 1000 && $reportYear <= 9999) {
            $availableYears[] = $reportYear;
        }
    }
    $yearResult->free();
    $availableYears = array_values(array_unique($availableYears));

    if ($requestedYear !== false && in_array($requestedYear, $availableYears, true)) {
        $selectedYear = $requestedYear;
    }

    if ($period === 'year') {
        $periodStart = new DateTimeImmutable(sprintf('%04d-01-01 00:00:00', $selectedYear));
        $periodEnd = $periodStart->modify('+1 year');
        $periodLabel = $periodStart->format('Y');
    } else {
        $periodStart = new DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $selectedYear, $selectedMonth));
        $periodEnd = $periodStart->modify('+1 month');
        $periodLabel = $periodStart->format('F Y');
    }

    $startValue = $periodStart->format('Y-m-d H:i:s');
    $endValue = $periodEnd->format('Y-m-d H:i:s');
    $summaryStatement = $conn->prepare(
        'SELECT
            COUNT(DISTINCT o.id) AS transaction_count,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS sales_total
         FROM orders o
         LEFT JOIN order_items oi ON oi.order_id = o.id
         WHERE o.order_date >= ? AND o.order_date < ?'
    );
    $summaryStatement->bind_param('ss', $startValue, $endValue);
    $summaryStatement->execute();
    $summaryResult = $summaryStatement->get_result();
    $summaryRow = $summaryResult->fetch_assoc();
    $summaryResult->free();
    $summaryStatement->close();

    $report['transaction_count'] = (int) $summaryRow['transaction_count'];
    $report['sales_total'] = (int) $summaryRow['sales_total'];
    $report['average_revenue'] = $report['transaction_count'] > 0
        ? $report['sales_total'] / $report['transaction_count']
        : 0;
    $topItems['Overall'] = manager_report_top_items($conn, $startValue, $endValue, null);
    $topItems['Food'] = manager_report_top_items($conn, $startValue, $endValue, 'Food');
    $topItems['Drinks'] = manager_report_top_items($conn, $startValue, $endValue, 'Drinks');
    $reportReady = true;
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    $loadError = 'Unable to load the sales report. Check the database connection and try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles.css?v=20">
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
                <a class="nav-link" href="orderHistory.php">Order History</a>
                <a class="nav-link" href="refunds.php">Refunds</a>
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
                <p class="manager-subtitle">Review sales performance and best-selling items by month or year.</p>

                <section class="manager-summary-panel manager-report-filters mb-4" aria-label="Report period">
                    <form class="row g-3 align-items-end" id="reportFilters" method="get" action="index.php">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold" for="reportPeriod">Report period</label>
                            <select class="form-select" id="reportPeriod" name="period">
                                <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Monthly</option>
                                <option value="year" <?= $period === 'year' ? 'selected' : '' ?>>Yearly</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold" for="reportMonth">Month</label>
                            <select class="form-select" id="reportMonth" name="month" <?= $period === 'year' ? 'disabled' : '' ?>>
                                <?php for ($month = 1; $month <= 12; $month++): ?>
                                    <?php $monthLabel = (new DateTimeImmutable(sprintf('2000-%02d-01', $month)))->format('F'); ?>
                                    <option value="<?= $month ?>" <?= $selectedMonth === $month ? 'selected' : '' ?>><?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold" for="reportYear">Year</label>
                            <select class="form-select" id="reportYear" name="year">
                                <?php foreach ($availableYears as $year): ?>
                                    <option value="<?= $year ?>" <?= $selectedYear === $year ? 'selected' : '' ?>><?= $year ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </section>

                <?php if ($loadError !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <?php if ($reportReady): ?>
                    <section class="manager-summary-section mb-4" aria-labelledby="report-metrics-title">
                        <div class="manager-summary-section-heading">
                            <h2 id="report-metrics-title">Performance for <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?></h2>
                        </div>
                        <div class="manager-report-metrics">
                            <article class="manager-report-metric">
                                <h3>Total sales</h3>
                                <p>₱<?= number_format($report['sales_total']) ?></p>
                            </article>
                            <article class="manager-report-metric">
                                <h3>Total transactions</h3>
                                <p><?= number_format($report['transaction_count']) ?></p>
                            </article>
                            <article class="manager-report-metric">
                                <h3>Average revenue</h3>
                                <p>₱<?= number_format($report['average_revenue'], 2) ?></p>
                            </article>
                        </div>
                    </section>

                    <section class="manager-summary-section" aria-labelledby="report-top-items-title">
                        <div class="manager-summary-section-heading">
                            <h2 id="report-top-items-title">Top-selling items</h2>
                            <p>Ranked by units sold during <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
                        </div>
                        <div class="manager-summary-rankings">
                            <?php foreach (['Overall', 'Food', 'Drinks'] as $ranking): ?>
                                <article class="manager-summary-ranking">
                                    <h3><?= htmlspecialchars($ranking, ENT_QUOTES, 'UTF-8') ?></h3>
                                    <?php if ($topItems[$ranking] === []): ?>
                                        <p class="manager-summary-empty">No sales recorded for this period.</p>
                                    <?php else: ?>
                                        <ol>
                                            <?php foreach ($topItems[$ranking] as $item): ?>
                                                <li>
                                                    <span><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <strong><?= number_format($item['quantity_sold']) ?> sold</strong>
                                                </li>
                                            <?php endforeach; ?>
                                        </ol>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </section>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const reportPeriod = document.getElementById('reportPeriod');
        const reportMonth = document.getElementById('reportMonth');
        const reportYear = document.getElementById('reportYear');
        const reportFilters = document.getElementById('reportFilters');

        reportPeriod.addEventListener('change', function () {
            reportMonth.disabled = this.value === 'year';
            reportFilters.requestSubmit();
        });
        reportMonth.addEventListener('change', function () {
            reportFilters.requestSubmit();
        });
        reportYear.addEventListener('change', function () {
            reportFilters.requestSubmit();
        });
    </script>
    <script src="<?= htmlspecialchars(app_base_path() . '/logout-confirm.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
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
