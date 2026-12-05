<?php
define('POS_PAGE', true);
require_once __DIR__ . '/../_session.php';
app_require_role('cashier');
require_once __DIR__ . '/../_conn.php';
require_once __DIR__ . '/currentOrder.php';

$orderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$receipt = null;
$error = '';
$notifyOpener = false;

if ($orderId === false || $orderId === null) {
    http_response_code(404);
    $error = 'Receipt not found.';
} else {
    try {
        $receipt = pos_load_receipt($conn, $orderId);
        if ($receipt === null) {
            http_response_code(404);
            $error = 'Receipt not found.';
        } else {
            $notifications = $_SESSION['pos_receipt_notifications'] ?? [];
            $notifyOpener = is_array($notifications) && !empty($notifications[(string) $orderId]);
            if ($notifyOpener) {
                unset($_SESSION['pos_receipt_notifications'][(string) $orderId]);
                if ($_SESSION['pos_receipt_notifications'] === []) {
                    unset($_SESSION['pos_receipt_notifications']);
                }
            }
        }
    } catch (mysqli_sql_exception $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $error = 'Unable to load this receipt right now.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ff9800">
    <link rel="stylesheet" href="../styles.css?v=22">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Order Receipt | WeGoodCoffee</title>
</head>
<body class="receipt-page">
    <main class="receipt-shell">
        <?php if ($error !== ''): ?>
            <section class="alert alert-danger" role="alert">
                <p class="mb-3"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <a class="btn btn-outline-secondary" href="index.php">Return to POS</a>
            </section>
        <?php else: ?>
            <section class="receipt-card" id="receipt" aria-labelledby="receiptHeading">
                <header class="receipt-header">
                    <img class="receipt-logo" src="../img/logo.png" alt="WeGoodCoffee">
                    <h1 id="receiptHeading">Order Receipt</h1>
                    <p>Order #<?= (int) $receipt['id'] ?></p>
                    <time datetime="<?= htmlspecialchars($receipt['order_date'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars(date('M j, Y g:i A', strtotime($receipt['order_date'])), ENT_QUOTES, 'UTF-8') ?>
                    </time>
                </header>
                <table class="receipt-items">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Qty</th>
                            <th scope="col">Price</th>
                            <th scope="col">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($receipt['items'] as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $item['quantity'] ?></td>
                                <td>₱<?= number_format((int) $item['unit_price']) ?></td>
                                <td>₱<?= number_format((int) $item['line_total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <dl class="receipt-totals">
                    <div>
                        <dt>Subtotal</dt>
                        <dd>₱<?= number_format((int) $receipt['subtotal']) ?></dd>
                    </div>
                    <?php if ($receipt['delivery']): ?>
                        <div>
                            <dt>Delivery</dt>
                            <dd>₱<?= number_format((int) $receipt['delivery_fee']) ?></dd>
                        </div>
                    <?php endif; ?>
                    <div class="receipt-grand-total">
                        <dt>Total</dt>
                        <dd>₱<?= number_format((int) $receipt['total_price']) ?></dd>
                    </div>
                </dl>
                <p class="receipt-thanks">Thank you for your order!</p>
            </section>
            <div class="receipt-actions">
                <button class="btn admin-add-button" type="button" id="printReceiptButton">Print Receipt</button>
                <a class="btn btn-outline-secondary" href="index.php">Return to POS</a>
            </div>
        <?php endif; ?>
    </main>
    <script>
        var printReceiptButton = document.getElementById('printReceiptButton');
        if (printReceiptButton) {
            printReceiptButton.addEventListener('click', function () {
                window.print();
            });
        }
        <?php if ($notifyOpener): ?>
        if (window.opener && !window.opener.closed) {
            window.opener.postMessage(
                { type: 'pos-order-saved', orderId: <?= (int) $receipt['id'] ?> },
                window.location.origin
            );
        }
        <?php endif; ?>
    </script>
</body>
</html>
