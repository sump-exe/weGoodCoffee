<?php
require_once __DIR__ . '/../_session.php';
app_require_role('cashier');
require_once __DIR__ . '/../_conn.php';

$cashierId = (int) $_SESSION['user_id'];
$orders = [];
$loadError = '';

try {
    $statement = $conn->prepare(
        'SELECT
            recent_orders.id,
            recent_orders.order_date,
            recent_orders.delivery,
            recent_orders.total_price,
            oi.quantity,
            oi.unit_price,
            mi.name AS item_name
        FROM (
            SELECT id, order_date, delivery, total_price
            FROM orders
            WHERE cashier_id = ? AND refunded = 0
            ORDER BY order_date DESC, id DESC
            LIMIT 3
        ) AS recent_orders
        LEFT JOIN order_items oi ON oi.order_id = recent_orders.id
        LEFT JOIN menu_items mi ON mi.id = oi.menu_item_id
        ORDER BY recent_orders.order_date DESC, recent_orders.id DESC, mi.name ASC'
    );
    $statement->bind_param('i', $cashierId);
    $statement->execute();
    $result = $statement->get_result();

    while ($row = $result->fetch_assoc()) {
        $orderId = (int) $row['id'];
        if (!isset($orders[$orderId])) {
            $orders[$orderId] = [
                'id' => $orderId,
                'order_date' => $row['order_date'],
                'delivery' => (int) $row['delivery'] === 1,
                'total_price' => (int) $row['total_price'],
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

    $result->free();
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    $loadError = 'Unable to load recent orders. Check the database connection and try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles.css?v=24">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Recent Orders | WeGoodCoffee</title>
</head>
<body class="pos-page-body">
    <header class="site-header navbar navbar-expand-lg navbar-dark">
        <a class="brand" href="../index.php" aria-label="WeGoodCoffee home"><img class="brand-logo" src="../img/logo.png" alt=""><span class="brand-name">WeGoodCoffee</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#cashierNavigation" aria-controls="cashierNavigation" aria-expanded="false" aria-label="Toggle cashier navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="cashierNavigation">
            <nav class="header-nav navbar-nav" aria-label="Cashier navigation">
                <a class="nav-link" href="index.php">POS</a>
                <a class="nav-link active" href="recentOrders.php" aria-current="page">Recent Orders</a>
            </nav>
            <div class="header-account d-flex align-items-center gap-3">
                <?php app_render_user_profile(); ?>
                <form action="../logout.php" method="post">
                    <button class="btn btn-sm btn-light" type="submit">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="pos-page container-fluid">
        <div class="container-fluid">
            <div class="pos-heading mb-4">
                <h1>Recent Orders</h1>
                <p class="text-muted mb-0">Your three most recent orders. Refunded orders are excluded.</p>
            </div>
            <?php if ($loadError !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></div>
            <?php elseif ($orders === []): ?>
                <section class="pos-panel manager-order-history-panel">
                    <p class="manager-order-history-empty mb-0">No recent orders found.</p>
                </section>
            <?php else: ?>
                <section class="pos-panel manager-order-history-panel" aria-label="Recent orders">
                    <div class="table-responsive">
                        <table class="table manager-order-history-table align-middle mb-0">
                            <caption class="visually-hidden">Your three most recent non-refunded orders and their items</caption>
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
                                </tr>
                            </thead>
                            <?php foreach ($orders as $order): ?>
                                <?php $itemRowCount = max(1, count($order['items'])); ?>
                                <tbody>
                                    <?php if ($order['items'] === []): ?>
                                        <tr>
                                            <th scope="row">#<?= $order['id'] ?></th>
                                            <td><?= htmlspecialchars($order['order_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td colspan="4" class="manager-order-history-no-items">No item details</td>
                                            <td>&#8369;<?= number_format($order['total_price']) ?></td>
                                            <td><?= $order['delivery'] ? 'Delivery' : 'Pickup' ?></td>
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
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= htmlspecialchars(app_base_path() . '/logout-confirm.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>
