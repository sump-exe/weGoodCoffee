<?php
require_once __DIR__ . '/../_session.php';
app_require_role('cashier');
require_once __DIR__ . '/../_conn.php';

$cashierId = (int) $_SESSION['user_id'];
$orders = [];
$loadError = '';
$actionError = '';
$actionNotice = ($_GET['status'] ?? '') === 'refunded' ? 'Order refunded successfully.' : '';

if (
    !isset($_SESSION['pos_recent_orders_csrf'])
    || !is_string($_SESSION['pos_recent_orders_csrf'])
) {
    $_SESSION['pos_recent_orders_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['pos_recent_orders_csrf'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'refund') {
    $submittedToken = $_POST['csrf_token'] ?? null;
    $refundOrderId = filter_var(
        $_POST['order_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(403);
        $actionError = 'This request could not be verified. Reload the page and try again.';
    } elseif ($refundOrderId === false || $refundOrderId === null) {
        $actionError = 'Choose a valid order to refund.';
    } else {
        try {
            $refundStatement = $conn->prepare(
                'UPDATE orders SET refunded = 1
                WHERE id = ? AND cashier_id = ? AND refunded = 0'
            );
            $refundStatement->bind_param('ii', $refundOrderId, $cashierId);
            $refundStatement->execute();
            $wasRefunded = $refundStatement->affected_rows === 1;
            $refundStatement->close();

            if ($wasRefunded) {
                header('Location: recentOrders.php?status=refunded');
                exit;
            }

            $checkStatement = $conn->prepare(
                'SELECT refunded FROM orders WHERE id = ? AND cashier_id = ?'
            );
            $checkStatement->bind_param('ii', $refundOrderId, $cashierId);
            $checkStatement->execute();
            $checkResult = $checkStatement->get_result();
            $existingOrder = $checkResult->fetch_assoc();
            $checkResult->free();
            $checkStatement->close();
            $actionError = $existingOrder === null
                ? 'The order could not be found in your orders.'
                : 'This order has already been refunded.';
        } catch (mysqli_sql_exception $exception) {
            error_log($exception->getMessage());
            $actionError = 'Unable to refund this order. Please try again.';
        }
    }
}

try {
    $statement = $conn->prepare(
        'SELECT
            recent_orders.id,
            recent_orders.order_date,
            recent_orders.delivery,
            recent_orders.total_price,
            recent_orders.refunded,
            oi.quantity,
            oi.unit_price,
            mi.name AS item_name
        FROM (
            SELECT id, order_date, delivery, total_price, refunded
            FROM orders
            WHERE cashier_id = ?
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
                <p class="text-muted mb-0">Your three most recent orders, including any refunds.</p>
            </div>
            <?php if ($actionNotice !== ''): ?>
                <div class="alert alert-success" role="status"><?= htmlspecialchars($actionNotice, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($actionError !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($actionError, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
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
                            <caption class="visually-hidden">Your three most recent orders and their items, including refund status</caption>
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
                                    <th scope="col">Action</th>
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
                                            <td>
                                                <?php if ($order['refunded']): ?>
                                                    <span class="badge text-bg-danger">Refunded</span>
                                                <?php else: ?>
                                                    <span class="badge text-bg-success">Not refunded</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($order['refunded']): ?>
                                                    <button class="btn btn-sm manager-order-refund-button" type="button" disabled>Already refunded</button>
                                                <?php else: ?>
                                                    <form method="post" action="recentOrders.php" data-refund-form>
                                                        <input type="hidden" name="action" value="refund">
                                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                        <button class="btn btn-sm manager-order-refund-button" type="submit" aria-label="Refund order #<?= $order['id'] ?>">Refund order</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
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
                                                    <td rowspan="<?= $itemRowCount ?>">
                                                        <?php if ($order['refunded']): ?>
                                                            <span class="badge text-bg-danger">Refunded</span>
                                                        <?php else: ?>
                                                            <span class="badge text-bg-success">Not refunded</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td rowspan="<?= $itemRowCount ?>">
                                                        <?php if ($order['refunded']): ?>
                                                            <button class="btn btn-sm manager-order-refund-button" type="button" disabled>Already refunded</button>
                                                        <?php else: ?>
                                                            <form method="post" action="recentOrders.php" data-refund-form>
                                                                <input type="hidden" name="action" value="refund">
                                                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                                <button class="btn btn-sm manager-order-refund-button" type="submit" aria-label="Refund order #<?= $order['id'] ?>">Refund order</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </td>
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
    <script>
        document.querySelectorAll('[data-refund-form]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const orderId = form.querySelector('[name="order_id"]').value;
                if (!window.confirm('Refund the entire order #' + orderId + '? This action cannot be undone.')) {
                    event.preventDefault();
                }
            });
        });
    </script>
    <script src="<?= htmlspecialchars(app_base_path() . '/logout-confirm.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>
