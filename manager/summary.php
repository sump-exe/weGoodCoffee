<?php
require_once __DIR__ . '/../_session.php';
app_require_role('manager');
require_once __DIR__ . '/../_conn.php';

function manager_summary_period(mysqli $conn, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $startValue = $start->format('Y-m-d H:i:s');
    $endValue = $end->format('Y-m-d H:i:s');
    $statement = $conn->prepare(
        'SELECT
            COUNT(DISTINCT o.id) AS transaction_count,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS sales_total
         FROM orders o
         LEFT JOIN order_items oi ON oi.order_id = o.id
         WHERE o.order_date >= ? AND o.order_date < ?'
    );
    $statement->bind_param('ss', $startValue, $endValue);
    $statement->execute();
    $result = $statement->get_result();
    $row = $result->fetch_assoc();
    $result->free();
    $statement->close();

    $transactionCount = (int) $row['transaction_count'];
    $salesTotal = (int) $row['sales_total'];

    return [
        'transaction_count' => $transactionCount,
        'sales_total' => $salesTotal,
        'average_revenue' => $transactionCount > 0 ? $salesTotal / $transactionCount : 0,
    ];
}

function manager_summary_selling_items(
    mysqli $conn,
    ?string $category,
    ?string $subCategory,
    bool $topThreeOnly
): array {
    $conditions = [];
    if ($category !== null) {
        $conditions[] = 'mi.category = ?';
    }
    if ($subCategory !== null) {
        $conditions[] = 'mi.sub_category = ?';
    }

    $sql = 'SELECT mi.name, SUM(oi.quantity) AS quantity_sold
        FROM order_items oi
        INNER JOIN menu_items mi ON mi.id = oi.menu_item_id';
    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' GROUP BY mi.id, mi.name ORDER BY quantity_sold DESC, mi.name ASC';
    if ($topThreeOnly) {
        $sql .= ' LIMIT 3';
    }

    $statement = $conn->prepare($sql);
    if ($category !== null && $subCategory !== null) {
        $categoryValue = $category;
        $subCategoryValue = $subCategory;
        $statement->bind_param('ss', $categoryValue, $subCategoryValue);
    } elseif ($category !== null) {
        $categoryValue = $category;
        $statement->bind_param('s', $categoryValue);
    } elseif ($subCategory !== null) {
        $subCategoryValue = $subCategory;
        $statement->bind_param('s', $subCategoryValue);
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

if (array_key_exists('sub_category', $_GET)) {
    header('Content-Type: application/json; charset=utf-8');

    $category = $_GET['category'] ?? null;
    $subCategory = $_GET['sub_category'];
    if (
        !is_string($category)
        || !in_array($category, ['Drinks', 'Food'], true)
        || !is_string($subCategory)
        || trim($subCategory) === ''
    ) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a valid sub-category.']);
        exit;
    }

    try {
        $validationStatement = $conn->prepare(
            'SELECT 1 FROM menu_items WHERE category = ? AND sub_category = ? LIMIT 1'
        );
        $validationStatement->bind_param('ss', $category, $subCategory);
        $validationStatement->execute();
        $validationResult = $validationStatement->get_result();
        $validSubCategory = $validationResult->num_rows > 0;
        $validationResult->free();
        $validationStatement->close();

        if (!$validSubCategory) {
            http_response_code(400);
            echo json_encode(['error' => 'Choose a valid sub-category.']);
            exit;
        }

        echo json_encode([
            'items' => manager_summary_selling_items($conn, $category, $subCategory, false),
        ], JSON_UNESCAPED_UNICODE);
    } catch (mysqli_sql_exception $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Unable to load items for this sub-category. Please try again.']);
    }
    exit;
}

$currentMonthStart = (new DateTimeImmutable('now'))->modify('first day of this month')->setTime(0, 0);
$lastMonthStart = $currentMonthStart->modify('-1 month');
$nextMonthStart = $currentMonthStart->modify('+1 month');
$loadError = '';
$summaryReady = false;
$subCategoriesByCategory = ['Drinks' => [], 'Food' => []];
$lastMonth = [];
$thisMonth = [];
$topItems = ['Drinks' => [], 'Overall' => [], 'Food' => []];

try {
    $result = $conn->query(
        'SELECT DISTINCT category, sub_category FROM menu_items ORDER BY category, sub_category'
    );
    while ($item = $result->fetch_assoc()) {
        if (isset($subCategoriesByCategory[$item['category']])) {
            $subCategoriesByCategory[$item['category']][] = $item['sub_category'];
        }
    }
    $result->free();

    $lastMonth = manager_summary_period($conn, $lastMonthStart, $currentMonthStart);
    $thisMonth = manager_summary_period($conn, $currentMonthStart, $nextMonthStart);
    $topItems['Drinks'] = manager_summary_selling_items($conn, 'Drinks', null, true);
    $topItems['Overall'] = manager_summary_selling_items($conn, null, null, true);
    $topItems['Food'] = manager_summary_selling_items($conn, 'Food', null, true);
    $summaryReady = true;
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    $loadError = 'Unable to load the summary. Check the database connection and try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles.css?v=20">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Summary | WeGoodCoffee</title>
</head>
<body class="manager-page">
    <header class="site-header navbar navbar-expand-lg navbar-dark">
        <a class="brand" href="summary.php" aria-label="WeGoodCoffee manager home"><img class="brand-logo" src="../img/logo.png" alt=""><span class="brand-name">WeGoodCoffee</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#managerNavigation" aria-controls="managerNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="managerNavigation">
            <nav class="header-nav navbar-nav" aria-label="Manager navigation">
                <a class="nav-link active" href="summary.php" aria-current="page">Summary</a>
                <a class="nav-link" href="index.php">Sales Reports</a>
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
            <section aria-labelledby="summary-title">
                <h1 id="summary-title">Summary</h1>
                <p class="manager-subtitle">Sales performance for the last and current calendar month.</p>

                <?php if ($loadError !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <?php if ($summaryReady): ?>
                    <section class="manager-summary-panel mb-4" aria-labelledby="monthly-summary-title">
                        <h2 id="monthly-summary-title">Monthly performance</h2>
                        <div class="table-responsive">
                            <table class="table manager-summary-table align-middle mb-0">
                                <caption class="visually-hidden">Monthly sales, transaction counts, and average revenue</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Metric</th>
                                        <th scope="col"><?= htmlspecialchars($lastMonthStart->format('F Y'), ENT_QUOTES, 'UTF-8') ?></th>
                                        <th scope="col"><?= htmlspecialchars($currentMonthStart->format('F Y'), ENT_QUOTES, 'UTF-8') ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th scope="row">Total sales</th>
                                        <td>₱<?= number_format($lastMonth['sales_total']) ?></td>
                                        <td>₱<?= number_format($thisMonth['sales_total']) ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Total transactions</th>
                                        <td><?= number_format($lastMonth['transaction_count']) ?></td>
                                        <td><?= number_format($thisMonth['transaction_count']) ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Average revenue</th>
                                        <td>₱<?= number_format($lastMonth['average_revenue'], 2) ?></td>
                                        <td>₱<?= number_format($thisMonth['average_revenue'], 2) ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="manager-summary-section mb-4" aria-labelledby="top-items-title">
                        <div class="manager-summary-section-heading">
                            <div>
                                <h2 id="top-items-title">Top-selling items</h2>
                                <p>Ranked by all-time units sold.</p>
                            </div>
                        </div>
                        <div class="manager-summary-rankings">
                            <?php foreach (['Drinks', 'Overall', 'Food'] as $ranking): ?>
                                <article class="manager-summary-ranking">
                                    <h3><?= htmlspecialchars($ranking, ENT_QUOTES, 'UTF-8') ?></h3>
                                    <?php if ($topItems[$ranking] === []): ?>
                                        <p class="manager-summary-empty">No sales recorded yet.</p>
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

                    <section class="manager-summary-panel manager-summary-subcategory" aria-labelledby="subcategory-title">
                        <h2 id="subcategory-title">Sales by sub-category</h2>
                        <p class="manager-summary-help">Choose a sub-category to see its sold items, ranked by units sold.</p>
                        <label class="form-label fw-semibold" for="subCategorySelect">Sub-category</label>
                        <select class="form-select manager-summary-select" id="subCategorySelect">
                            <option value="">Select a sub-category</option>
                            <?php foreach ($subCategoriesByCategory as $category => $subCategories): ?>
                                <?php if ($subCategories !== []): ?>
                                    <optgroup label="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php foreach ($subCategories as $subCategory): ?>
                                            <option value="<?= htmlspecialchars($category . '|' . $subCategory, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($subCategory, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <p class="manager-summary-status" id="subcategoryStatus" role="status" aria-live="polite">Select a sub-category to load its sold items.</p>
                        <div id="subcategoryItems" aria-live="polite"></div>
                    </section>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php if ($summaryReady): ?>
        <script>
            const subCategorySelect = document.getElementById('subCategorySelect');
            const subCategoryStatus = document.getElementById('subcategoryStatus');
            const subCategoryItems = document.getElementById('subcategoryItems');
            let latestSubCategoryRequest = 0;

            subCategorySelect.addEventListener('change', async function () {
                const requestId = ++latestSubCategoryRequest;
                subCategoryItems.replaceChildren();
                subCategoryStatus.removeAttribute('aria-busy');

                if (this.value === '') {
                    subCategoryStatus.textContent = 'Select a sub-category to load its sold items.';
                    return;
                }

                const separatorIndex = this.value.indexOf('|');
                const category = this.value.slice(0, separatorIndex);
                const subCategory = this.value.slice(separatorIndex + 1);
                const query = new URLSearchParams({
                    category: category,
                    sub_category: subCategory
                });
                subCategoryStatus.textContent = 'Loading items...';
                subCategoryStatus.setAttribute('aria-busy', 'true');

                try {
                    const response = await fetch('summary.php?' + query.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await response.json();
                    if (requestId !== latestSubCategoryRequest) {
                        return;
                    }
                    if (!response.ok) {
                        throw new Error(data.error || 'Unable to load items for this sub-category.');
                    }

                    if (data.items.length === 0) {
                        subCategoryStatus.textContent = 'No sales recorded for this sub-category yet.';
                        return;
                    }

                    const list = document.createElement('ol');
                    list.className = 'manager-summary-subcategory-list';
                    data.items.forEach(function (item) {
                        const row = document.createElement('li');
                        const name = document.createElement('span');
                        const quantity = document.createElement('strong');
                        name.textContent = item.name;
                        quantity.textContent = Number(item.quantity_sold).toLocaleString() + ' sold';
                        row.append(name, quantity);
                        list.append(row);
                    });
                    subCategoryItems.append(list);
                    subCategoryStatus.textContent = 'Items ranked by all-time units sold.';
                } catch (error) {
                    if (requestId === latestSubCategoryRequest) {
                        subCategoryStatus.textContent = error.message;
                    }
                } finally {
                    if (requestId === latestSubCategoryRequest) {
                        subCategoryStatus.removeAttribute('aria-busy');
                    }
                }
            });
        </script>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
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
