<?php
define('POS_PAGE', true);
require_once __DIR__ . '/../_session.php';
app_require_role('cashier');
require_once __DIR__ . '/../_conn.php';
require_once __DIR__ . '/menu.php';
require_once __DIR__ . '/currentOrder.php';

$orderState = pos_process_order($conn);
$menuState = pos_load_menu($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles.css?v=24">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Point of Sale | WeGoodCoffee</title>
</head>
<body class="pos-page-body">
    <header class="site-header navbar navbar-expand-lg navbar-dark">
        <a class="brand" href="../index.php" aria-label="WeGoodCoffee home"><img class="brand-logo" src="../img/logo.png" alt=""><span class="brand-name">WeGoodCoffee</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#cashierNavigation" aria-controls="cashierNavigation" aria-expanded="false" aria-label="Toggle cashier navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="cashierNavigation">
            <nav class="header-nav navbar-nav" aria-label="Cashier navigation">
                <a class="nav-link active" href="index.php" aria-current="page">POS</a>
                <a class="nav-link" href="recentOrders.php">Recent Orders</a>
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
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div class="pos-heading">
                    <h1>Point of Sale</h1>
                    <p class="text-muted mb-0">Choose items to add them to the order.</p>
                </div>
            </div>
            <?php if ($orderState['orderId'] !== false && $orderState['orderId'] !== null): ?>
                <div class="alert alert-success" role="status" data-auto-dismiss>
                    Order #<?= (int) $orderState['orderId'] ?> saved successfully.
                    <a href="receipt.php?order=<?= (int) $orderState['orderId'] ?>" target="_blank" rel="noopener">Open receipt</a>
                </div>
            <?php endif; ?>
            <div class="alert alert-success" id="orderStatus" role="status" hidden></div>
            <?php foreach ([$orderState['error'], $menuState['error']] as $error): ?>
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            <?php endforeach; ?>

            <div class="row g-4 align-items-start">
                <?php pos_render_menu($menuState['categories']); ?>
                <?php pos_render_current_order(); ?>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('[data-auto-dismiss]').forEach(function (alert) {
            window.setTimeout(function () {
                alert.remove();
            }, 3000);
        });

        var menuItems = {};
        document.querySelectorAll('.pos-item').forEach(function (button) {
            menuItems[button.dataset.itemId] = {
                id: Number(button.dataset.itemId),
                name: button.dataset.itemName,
                price: Number(button.dataset.itemPrice)
            };
        });

        var cart = new Map();
        var initialCart = <?= json_encode($orderState['initialCart'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        initialCart.forEach(function (entry) {
            if (menuItems[entry.id]) {
                cart.set(entry.id, entry.quantity);
            }
        });

        var cartItems = document.getElementById('cartItems');
        var cartTotal = document.getElementById('cartTotal');
        var cartInput = document.getElementById('cartInput');
        var deliveryCheckbox = document.getElementById('deliveryCheckbox');
        var deliveryInput = document.getElementById('deliveryInput');
        var checkoutForm = document.getElementById('checkoutForm');
        var openReceiptTabInput = document.getElementById('openReceiptTabInput');
        var checkoutButton = document.getElementById('checkoutButton');
        var clearCartButton = document.getElementById('clearCartButton');
        var orderDrawer = document.querySelector('.pos-order-drawer');
        var orderToggle = document.getElementById('orderToggle');
        var cartItemCount = document.getElementById('cartItemCount');
        var cartTotalPreview = document.getElementById('cartTotalPreview');
        var receiptWindow = null;
        var receiptWindowName = '';

        orderToggle.addEventListener('click', function () {
            var isExpanded = orderDrawer.classList.toggle('is-expanded');
            orderToggle.setAttribute('aria-expanded', String(isExpanded));
        });

        function formatPrice(price) {
            return '₱' + new Intl.NumberFormat('en-PH', { maximumFractionDigits: 0 }).format(price);
        }

        document.getElementById('menuSearch').addEventListener('input', function (event) {
            var query = event.target.value.trim().toLocaleLowerCase();
            var matchingItems = 0;

            document.querySelectorAll('.pos-category-column').forEach(function (column) {
                var columnMatches = 0;

                column.querySelectorAll('.pos-subcategory').forEach(function (subcategory) {
                    var subcategoryMatches = 0;
                    subcategory.querySelectorAll('.pos-item').forEach(function (button) {
                        var matches = button.dataset.searchText.toLocaleLowerCase().includes(query);
                        button.hidden = !matches;
                        if (matches) {
                            subcategoryMatches++;
                            columnMatches++;
                        }
                    });
                    subcategory.hidden = query !== '' && subcategoryMatches === 0;
                });

                column.hidden = query !== '' && columnMatches === 0;
                matchingItems += columnMatches;
            });

            document.getElementById('menuSearchEmpty').hidden = query === '' || matchingItems > 0;
        });

        function renderCart() {
            cartItems.replaceChildren();
            var total = 0;
            var itemCount = 0;

            cart.forEach(function (quantity, itemId) {
                var item = menuItems[itemId];
                if (!item) {
                    return;
                }

                itemCount += quantity;
                total += item.price * quantity;
                var row = document.createElement('div');
                row.className = 'pos-cart-item';

                var name = document.createElement('strong');
                name.textContent = item.name;
                var lineTotal = document.createElement('span');
                lineTotal.className = 'text-end';
                lineTotal.textContent = formatPrice(item.price * quantity);
                var controls = document.createElement('div');
                controls.className = 'pos-cart-controls';

                var decrease = document.createElement('button');
                decrease.className = 'btn btn-sm btn-outline-secondary';
                decrease.type = 'button';
                decrease.textContent = '−';
                decrease.setAttribute('aria-label', 'Decrease ' + item.name);
                decrease.addEventListener('click', function () {
                    if (quantity <= 1) {
                        cart.delete(itemId);
                    } else {
                        cart.set(itemId, quantity - 1);
                    }
                    renderCart();
                });

                var quantityLabel = document.createElement('span');
                quantityLabel.textContent = String(quantity);

                var increase = document.createElement('button');
                increase.className = 'btn btn-sm btn-outline-secondary';
                increase.type = 'button';
                increase.textContent = '+';
                increase.setAttribute('aria-label', 'Increase ' + item.name);
                increase.disabled = quantity >= 99;
                increase.addEventListener('click', function () {
                    if (quantity < 99) {
                        cart.set(itemId, quantity + 1);
                        renderCart();
                    }
                });

                controls.append(decrease, quantityLabel, increase);
                row.append(name, lineTotal, controls);
                cartItems.append(row);
            });

            if (cart.size === 0) {
                var emptyMessage = document.createElement('p');
                emptyMessage.className = 'text-muted mb-0';
                emptyMessage.textContent = 'No items added yet.';
                cartItems.append(emptyMessage);
            }

            var deliveryFee = cart.size > 0 && deliveryCheckbox.checked ? 10 : 0;
            cartTotal.textContent = formatPrice(total + deliveryFee);
            cartTotalPreview.textContent = formatPrice(total + deliveryFee);
            cartItemCount.textContent = itemCount + (itemCount === 1 ? ' item' : ' items');
            deliveryInput.value = deliveryFee > 0 ? '1' : '0';
            checkoutButton.disabled = cart.size === 0;
            clearCartButton.disabled = cart.size === 0;
            cartInput.value = JSON.stringify(Array.from(cart, function (entry) {
                return { id: entry[0], quantity: entry[1] };
            }));
        }

        deliveryCheckbox.addEventListener('change', renderCart);

        document.querySelectorAll('.pos-item').forEach(function (button) {
            button.addEventListener('click', function () {
                var itemId = Number(button.dataset.itemId);
                var quantity = cart.get(itemId) || 0;
                if (quantity < 99) {
                    cart.set(itemId, quantity + 1);
                    renderCart();
                }
            });
        });

        clearCartButton.addEventListener('click', function () {
            cart.clear();
            renderCart();
        });

        window.addEventListener('message', function (event) {
            if (
                event.origin !== window.location.origin
                || event.source !== receiptWindow
                || !event.data
                || event.data.type !== 'pos-order-saved'
                || !Number.isSafeInteger(event.data.orderId)
                || event.data.orderId < 1
            ) {
                return;
            }

            receiptWindow = null;
            cart.clear();
            deliveryCheckbox.checked = false;
            renderCart();

            var orderStatus = document.getElementById('orderStatus');
            orderStatus.textContent = 'Order #' + event.data.orderId + ' saved successfully.';
            orderStatus.hidden = false;
            window.setTimeout(function () {
                orderStatus.hidden = true;
            }, 5000);
        });

        checkoutForm.addEventListener('submit', function (event) {
            if (cart.size === 0) {
                event.preventDefault();
                return;
            }
            cartInput.value = JSON.stringify(Array.from(cart, function (entry) {
                return { id: entry[0], quantity: entry[1] };
            }));

            receiptWindowName = 'weGoodCoffeeReceipt' + Date.now();
            receiptWindow = window.open('about:blank', receiptWindowName);
            if (receiptWindow) {
                checkoutForm.target = receiptWindowName;
                openReceiptTabInput.value = '1';
            } else {
                checkoutForm.removeAttribute('target');
                openReceiptTabInput.value = '0';
            }
        });

        renderCart();
    </script>
    <script src="<?= htmlspecialchars(app_base_path() . '/logout-confirm.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>
