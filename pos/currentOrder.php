<?php
if (!defined('POS_PAGE')) {
    http_response_code(404);
    exit;
}

const POS_DELIVERY_FEE = 10;

function pos_process_order(mysqli $conn): array
{
    $error = '';
    $submittedCart = [];
    $deliveryFee = POS_DELIVERY_FEE;

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $cartInput = $_POST['cart'] ?? '';
        $decodedCart = is_string($cartInput) ? json_decode($cartInput, true) : null;
        $delivery = ($_POST['delivery'] ?? '0') === '1' ? 1 : 0;

        if (!is_array($decodedCart) || $decodedCart === []) {
            $error = 'Add at least one menu item to the order.';
        } else {
            $submittedCart = $decodedCart;
            $validatedCart = [];

            foreach ($decodedCart as $cartEntry) {
                if (
                    !is_array($cartEntry)
                    || !isset($cartEntry['id'], $cartEntry['quantity'])
                    || filter_var($cartEntry['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
                    || filter_var($cartEntry['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]) === false
                ) {
                    $error = 'The order contains an invalid item or quantity.';
                    break;
                }

                $itemId = (int) $cartEntry['id'];
                $quantity = (int) $cartEntry['quantity'];
                $validatedCart[$itemId] = ($validatedCart[$itemId] ?? 0) + $quantity;

                if ($validatedCart[$itemId] > 99) {
                    $error = 'An item quantity cannot exceed 99.';
                    break;
                }
            }

            if ($error === '' && $validatedCart === []) {
                $error = 'Add at least one menu item to the order.';
            }

            if ($error === '') {
                $transactionStarted = false;
                try {
                    $conn->begin_transaction();
                    $transactionStarted = true;

                    $menuStatement = $conn->prepare('SELECT price FROM menu_items WHERE id = ? AND availability = 1');
                    $pricedCart = [];
                    $subtotal = 0;

                    foreach ($validatedCart as $itemId => $quantity) {
                        $menuStatement->bind_param('i', $itemId);
                        $menuStatement->execute();
                        $menuResult = $menuStatement->get_result();
                        $menuItem = $menuResult->fetch_assoc();
                        $menuResult->free();

                        if ($menuItem === null) {
                            $error = 'One or more selected items are no longer available. Please review the order.';
                            break;
                        }

                        $unitPrice = (int) $menuItem['price'];
                        $pricedCart[] = [
                            'id' => $itemId,
                            'quantity' => $quantity,
                            'unit_price' => $unitPrice,
                        ];
                        $subtotal += $unitPrice * $quantity;
                    }
                    $menuStatement->close();

                    if ($error !== '') {
                        $conn->rollback();
                        $transactionStarted = false;
                    } else {
                        $totalPrice = $subtotal + ($delivery === 1 ? $deliveryFee : 0);
                        $cashierId = (int) $_SESSION['user_id'];
                        $orderStatement = $conn->prepare(
                            'INSERT INTO orders (cashier_id, delivery, total_price) VALUES (?, ?, ?)'
                        );
                        $orderStatement->bind_param('iii', $cashierId, $delivery, $totalPrice);
                        $orderStatement->execute();
                        $orderId = $conn->insert_id;
                        $orderStatement->close();

                        $itemStatement = $conn->prepare('INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
                        $inventoryStatement = $conn->prepare(
                            'UPDATE inventory
                            INNER JOIN inv_items ON inv_items.inventory_id = inventory.id
                            SET inventory.quantity = inventory.quantity - (inv_items.ratio * ?)
                            WHERE inv_items.menu_item_id = ?'
                        );
                        foreach ($pricedCart as $cartItem) {
                            $itemStatement->bind_param(
                                'iiii',
                                $orderId,
                                $cartItem['id'],
                                $cartItem['quantity'],
                                $cartItem['unit_price']
                            );
                            $itemStatement->execute();

                            $inventoryQuantity = $cartItem['quantity'];
                            $inventoryMenuItemId = $cartItem['id'];
                            $inventoryStatement->bind_param('ii', $inventoryQuantity, $inventoryMenuItemId);
                            $inventoryStatement->execute();
                        }
                        $itemStatement->close();
                        $inventoryStatement->close();

                        $conn->commit();
                        if (($_POST['open_receipt_tab'] ?? '') === '1') {
                            if (!isset($_SESSION['pos_receipt_notifications']) || !is_array($_SESSION['pos_receipt_notifications'])) {
                                $_SESSION['pos_receipt_notifications'] = [];
                            }
                            $_SESSION['pos_receipt_notifications'][(string) $orderId] = true;
                            header('Location: receipt.php?order=' . (int) $orderId);
                            exit;
                        }

                        header('Location: index.php?order=' . (int) $orderId);
                        exit;
                    }
                } catch (mysqli_sql_exception $exception) {
                    if ($transactionStarted) {
                        $conn->rollback();
                    }
                    error_log($exception->getMessage());
                    $error = 'Unable to save the order. Please review the cart and try again.';
                }
            }
        }
    }

    $initialCart = [];
    foreach ($submittedCart as $cartEntry) {
        if (is_array($cartEntry) && isset($cartEntry['id'], $cartEntry['quantity'])) {
            $itemId = filter_var($cartEntry['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($cartEntry['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
            if ($itemId !== false && $quantity !== false) {
                $initialCart[] = ['id' => $itemId, 'quantity' => $quantity];
            }
        }
    }

    return [
        'error' => $error,
        'initialCart' => $initialCart,
        'orderId' => filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
    ];
}

function pos_load_receipt(mysqli $conn, int $orderId): ?array
{
    $statement = $conn->prepare(
        'SELECT o.id, o.order_date, o.delivery, o.total_price, oi.quantity, oi.unit_price, mi.name
        FROM orders o
        INNER JOIN order_items oi ON oi.order_id = o.id
        INNER JOIN menu_items mi ON mi.id = oi.menu_item_id
        WHERE o.id = ?
        ORDER BY mi.name'
    );
    $statement->bind_param('i', $orderId);
    $statement->execute();
    $result = $statement->get_result();
    $receipt = null;

    while ($row = $result->fetch_assoc()) {
        if ($receipt === null) {
            $receipt = [
                'id' => (int) $row['id'],
                'order_date' => $row['order_date'],
                'delivery' => (int) $row['delivery'] === 1,
                'delivery_fee' => (int) $row['delivery'] === 1 ? POS_DELIVERY_FEE : 0,
                'total_price' => (int) $row['total_price'],
                'subtotal' => 0,
                'items' => [],
            ];
        }

        $quantity = (int) $row['quantity'];
        $unitPrice = (int) $row['unit_price'];
        $lineTotal = $quantity * $unitPrice;
        $receipt['subtotal'] += $lineTotal;
        $receipt['items'][] = [
            'name' => $row['name'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal,
        ];
    }

    $statement->close();

    return $receipt;
}

function pos_render_current_order(): void
{
?>
<aside class="col-12 col-xl-3 pos-order-drawer mobile-bottom-drawer" aria-labelledby="cartHeading">
    <section class="pos-panel pos-cart mobile-bottom-panel" id="cartPanel">
        <h2 class="h4 mb-3" id="cartHeading">Current Order</h2>
        <div class="pos-cart-list" id="cartItems" aria-live="polite">
            <p class="text-muted mb-0" id="emptyCart">No items added yet.</p>
        </div>
        <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" id="deliveryCheckbox">
            <label class="form-check-label" for="deliveryCheckbox">Delivery (+₱10)</label>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
            <strong>Total</strong>
            <strong id="cartTotal">₱0</strong>
        </div>
        <form method="post" id="checkoutForm" class="mt-3">
            <input type="hidden" name="cart" id="cartInput" value="">
            <input type="hidden" name="delivery" id="deliveryInput" value="0">
            <input type="hidden" name="open_receipt_tab" id="openReceiptTabInput" value="0">
            <button class="btn admin-add-button w-100" type="submit" id="checkoutButton" disabled>Place Order</button>
        </form>
        <button class="btn btn-outline-secondary w-100 mt-2" type="button" id="clearCartButton" disabled>Clear Order</button>
    </section>
    <button class="pos-order-toggle mobile-bottom-toggle" type="button" id="orderToggle" aria-expanded="false" aria-controls="cartPanel">
        <strong>Current Order</strong>
        <span class="pos-order-summary">
            <span id="cartItemCount" aria-live="polite" aria-atomic="true">0 items</span>
            <span aria-hidden="true"> · </span>
            <span id="cartTotalPreview">₱0</span>
        </span>
    </button>
</aside>
<?php
}
?>
