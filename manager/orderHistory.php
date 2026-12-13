<?php
require_once __DIR__ . '/../_session.php';
app_require_role('manager');
require_once __DIR__ . '/../_conn.php';

const MANAGER_ORDER_HISTORY_PAGE_SIZE = 50;

$searchInput = $_GET['q'] ?? '';
$searchTerm = is_string($searchInput) ? trim($searchInput) : '';
$searchTerm = substr($searchTerm, 0, 100);
$requestedPage = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$currentPage = $requestedPage === false ? 1 : $requestedPage;
$orderCount = 0;
$orders = [];
$loadError = '';
$totalPages = 1;
$offset = 0;
$limit = MANAGER_ORDER_HISTORY_PAGE_SIZE;
$searchLike = '%' . $searchTerm . '%';
$searchFilter = $searchTerm === ''
    ? ''
    : ' WHERE CAST(o.id AS CHAR) LIKE ?
        OR DATE_FORMAT(o.order_date, \'%Y-%m-%d %H:%i:%s\') LIKE ?
        OR EXISTS (
            SELECT 1
            FROM order_items search_items
            INNER JOIN menu_items search_menu ON search_menu.id = search_items.menu_item_id
            WHERE search_items.order_id = o.id AND search_menu.name LIKE ?
        )';

try {
    $countStatement = $conn->prepare('SELECT COUNT(*) AS order_count FROM orders o' . $searchFilter);
    if ($searchTerm !== '') {
        $countStatement->bind_param('sss', $searchLike, $searchLike, $searchLike);
    }
    $countStatement->execute();
    $countResult = $countStatement->get_result();
    $orderCount = (int) $countResult->fetch_assoc()['order_count'];
    $countResult->free();
    $countStatement->close();

    $totalPages = max(1, (int) ceil($orderCount / MANAGER_ORDER_HISTORY_PAGE_SIZE));
    $currentPage = min($currentPage, $totalPages);
    $offset = ($currentPage - 1) * MANAGER_ORDER_HISTORY_PAGE_SIZE;

    $ordersSql = 'SELECT
            order_page.id,
            order_page.order_date,
            order_page.delivery,
            order_page.total_price,
            order_page.refunded,
            oi.quantity,
            oi.unit_price,
            mi.name AS item_name
        FROM (
            SELECT o.id, o.order_date, o.delivery, o.total_price, o.refunded
            FROM orders o' . $searchFilter . '
            ORDER BY o.order_date DESC, o.id DESC
            LIMIT ? OFFSET ?
        ) AS order_page
        LEFT JOIN order_items oi ON oi.order_id = order_page.id
        LEFT JOIN menu_items mi ON mi.id = oi.menu_item_id
        ORDER BY order_page.order_date DESC, order_page.id DESC, mi.name ASC';
    $ordersStatement = $conn->prepare($ordersSql);
    if ($searchTerm !== '') {
        $ordersStatement->bind_param(
            'sssii',
            $searchLike,
            $searchLike,
            $searchLike,
            $limit,
            $offset
        );
    } else {
        $ordersStatement->bind_param('ii', $limit, $offset);
    }
    $ordersStatement->execute();
    $ordersResult = $ordersStatement->get_result();
    while ($row = $ordersResult->fetch_assoc()) {
        $orderId = (int) $row['id'];
        if (!isset($orders[$orderId])) {
            $orders[$orderId] = [
                'id' => $orderId,
                'order_date' => $row['order_date'],
                'delivery' => (int) $row['delivery'] === 1,
                'total_price' => (int) $row['total_price'],
                'refunded' => (int) $row['refunded'] === 1,
                'items' => [],
            ];
        }

        if ($row['item_name'] !== null) {
            $quantity = (int) $row['quantity'];
            $unitPrice = (int) $row['unit_price'];
            $orders[$orderId]['items'][] = [
                'name' => $row['item_name'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $quantity * $unitPrice,
            ];
        }
    }
    $ordersResult->free();
    $ordersStatement->close();
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    $loadError = 'Unable to load order history. Check the database connection and try again.';
}

$firstOrderNumber = $orderCount === 0 ? 0 : $offset + 1;
$lastOrderNumber = min($offset + MANAGER_ORDER_HISTORY_PAGE_SIZE, $orderCount);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles.css?v=20">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Order History | WeGoodCoffee</title>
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
                <a class="nav-link" href="index.php">Sales Reports</a>
                <a class="nav-link" href="menuItems.php">Menu Items</a>
                <a class="nav-link active" href="orderHistory.php" aria-current="page">Order History</a>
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
            <section aria-labelledby="order-history-title">
                <h1 id="order-history-title">Order History</h1>
                <p class="manager-subtitle">Browse all orders, 50 orders per page, newest first.</p>

                <section class="manager-summary-panel manager-order-history-panel" aria-label="Order history">
                    <form class="manager-order-history-search" method="get" action="orderHistory.php" role="search">
                        <label class="visually-hidden" for="orderSearch">Search by order ID, item, or date</label>
                        <input
                            class="form-control"
                            id="orderSearch"
                            name="q"
                            type="search"
                            value="<?= htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Search order ID, item, or date"
                        >
                        <button class="btn manager-report-button" type="submit">Search</button>
                    </form>

                    <?php if ($loadError !== ''): ?>
                        <div class="alert alert-danger mt-3 mb-0" role="alert"><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php else: ?>
                        <p class="manager-order-history-count" aria-live="polite">
                            Showing <?= number_format($firstOrderNumber) ?>&ndash;<?= number_format($lastOrderNumber) ?> of <?= number_format($orderCount) ?> orders
                        </p>

                        <?php if ($orders === []): ?>
                            <p class="manager-order-history-empty mb-0">No orders found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table manager-order-history-table align-middle mb-0">
                                    <caption class="visually-hidden">Orders sorted from newest to oldest with their items and totals</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">Order ID</th>
                                            <th scope="col">Date</th>
                                            <th scope="col">Item</th>
                                            <th scope="col">Quantity</th>
                                            <th scope="col">Unit price (PHP)</th>
                                            <th scope="col">Line total (PHP)</th>
                                            <th scope="col">Order total (PHP)</th>
                                            <th scope="col">Type</th>
                                            <th scope="col">Status</th>
                                        </tr>
                                    </thead>
                                    <?php foreach ($orders as $order): ?>
                                        <?php $itemRowCount = max(1, count($order['items'])); ?>
                                        <tbody>
                                            <?php if ($order['items'] === []): ?>
                                                <tr>
                                                    <th scope="row" rowspan="1">#<?= $order['id'] ?></th>
                                                    <td rowspan="1"><?= htmlspecialchars($order['order_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td colspan="4" class="manager-order-history-no-items">No item details</td>
                                                    <td rowspan="1">&#8369;<?= number_format($order['total_price']) ?></td>
                                                    <td rowspan="1"><?= $order['delivery'] ? 'Delivery' : 'Pickup' ?></td>
                                                    <td rowspan="1"><span class="manager-order-status <?= $order['refunded'] ? 'is-refunded' : '' ?>"><?= $order['refunded'] ? 'Refunded' : 'Completed' ?></span></td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($order['items'] as $itemIndex => $item): ?>
                                                    <tr>
                                                        <?php if ($itemIndex === 0): ?>
                                                            <th scope="rowgroup" rowspan="<?= $itemRowCount ?>">#<?= $order['id'] ?></th>
                                                            <td rowspan="<?= $itemRowCount ?>"><?= htmlspecialchars($order['order_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                                        <?php endif; ?>
                                                        <td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td><?= number_format($item['quantity']) ?></td>
                                                        <td>&#8369;<?= number_format($item['unit_price']) ?></td>
                                                        <td>&#8369;<?= number_format($item['line_total']) ?></td>
                                                        <?php if ($itemIndex === 0): ?>
                                                            <td rowspan="<?= $itemRowCount ?>">&#8369;<?= number_format($order['total_price']) ?></td>
                                                            <td rowspan="<?= $itemRowCount ?>"><?= $order['delivery'] ? 'Delivery' : 'Pickup' ?></td>
                                                            <td rowspan="<?= $itemRowCount ?>"><span class="manager-order-status <?= $order['refunded'] ? 'is-refunded' : '' ?>"><?= $order['refunded'] ? 'Refunded' : 'Completed' ?></span></td>
                                                        <?php endif; ?>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    <?php endforeach; ?>
                                </table>
                            </div>

                            <?php if ($totalPages > 1): ?>
                                <nav class="manager-order-history-pagination" aria-label="Order history pages">
                                    <?php if ($currentPage > 1): ?>
                                        <a class="btn manager-report-button" href="?<?= htmlspecialchars(http_build_query(['q' => $searchTerm, 'page' => $currentPage - 1]), ENT_QUOTES, 'UTF-8') ?>">Previous</a>
                                    <?php else: ?>
                                        <span></span>
                                    <?php endif; ?>
                                    <span>Page <?= number_format($currentPage) ?> of <?= number_format($totalPages) ?></span>
                                    <?php if ($currentPage < $totalPages): ?>
                                        <a class="btn manager-report-button" href="?<?= htmlspecialchars(http_build_query(['q' => $searchTerm, 'page' => $currentPage + 1]), ENT_QUOTES, 'UTF-8') ?>">Next</a>
                                    <?php else: ?>
                                        <span></span>
                                    <?php endif; ?>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </section>
        </div>
    </main>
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
