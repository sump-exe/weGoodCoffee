<?php
require_once __DIR__ . '/../_session.php';
app_require_role('manager');
require_once __DIR__ . '/../_conn.php';
require_once __DIR__ . '/../_menu_availability.php';

$subCategories = [
    'Drinks' => [
        'Coffee',
        'Milk-Based Beverages',
        'Matcha Series',
        'Ice-Blended / Frappe',
        'Hot Drinks',
        'Fruit Sodas',
        'Refreshers',
    ],
    'Food' => [
        'Add Ons',
        'Rice Bowl',
        'Pasta',
        'Sandwiches',
        'Dessert',
        'Snacks',
    ],
];
$categories = ['Drinks', 'Food'];
$itemsByCategory = ['Drinks' => [], 'Food' => []];
$error = '';
$activeModal = '';
$addName = '';
$addPrice = '';
$addCategory = 'Drinks';
$addSubCategory = $subCategories['Drinks'][0];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    $itemId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($action === 'add') {
        $activeModal = 'addMenuItemModal';
        $nameInput = $_POST['name'] ?? null;
        $addName = is_string($nameInput) ? trim($nameInput) : '';
        $priceInput = $_POST['price'] ?? null;
        $addPrice = is_scalar($priceInput) ? (string) $priceInput : '';
        $price = filter_var($priceInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $categoryInput = $_POST['category'] ?? null;
        $subCategoryInput = $_POST['sub_category'] ?? null;
        $addCategory = is_string($categoryInput) && isset($subCategories[$categoryInput])
            ? $categoryInput
            : 'Drinks';
        $addSubCategoryOptions = $subCategories[$addCategory];
        $addSubCategory = is_string($subCategoryInput) && in_array($subCategoryInput, $addSubCategoryOptions, true)
            ? $subCategoryInput
            : $addSubCategoryOptions[0];

        if (!is_string($nameInput) || $addName === '' || strlen($addName) > 100) {
            $error = 'Enter a name of up to 100 characters.';
        } elseif ($price === false || $price === null) {
            $error = 'Enter a valid price in PHP.';
        } elseif (
            !is_string($categoryInput)
            || !isset($subCategories[$categoryInput])
            || !is_string($subCategoryInput)
            || !in_array($subCategoryInput, $subCategories[$categoryInput], true)
        ) {
            $error = 'Choose a valid category and subcategory.';
        } else {
            try {
                $name = $addName;
                $category = $categoryInput;
                $subCategory = $subCategoryInput;
                $statement = $conn->prepare('INSERT INTO menu_items (name, price, category, sub_category) VALUES (?, ?, ?, ?)');
                $statement->bind_param('siss', $name, $price, $category, $subCategory);
                $statement->execute();
                $statement->close();
                header('Location: menuItems.php?status=added');
                exit;
            } catch (mysqli_sql_exception $exception) {
                error_log($exception->getMessage());
                $error = 'Unable to add this menu item. Please try again.';
            }
        }
    } elseif ($itemId === false || $itemId === null) {
        $error = 'A valid menu item ID is required.';
    } elseif ($action === 'edit') {
        $activeModal = 'editModal-' . $itemId;
        $nameInput = $_POST['name'] ?? null;
        $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $category = $_POST['category'] ?? '';
        $subCategory = $_POST['sub_category'] ?? '';
        $availabilityInput = $_POST['availability'] ?? '0';
        $managerAvailability = $availabilityInput === '1' ? 1 : 0;

        if (!is_string($nameInput) || trim($nameInput) === '' || strlen(trim($nameInput)) > 100) {
            $error = 'Enter a name of up to 100 characters.';
        } elseif ($price === false || $price === null) {
            $error = 'Enter a valid price in PHP.';
        } elseif (!is_string($category) || !is_string($subCategory) || !isset($subCategories[$category]) || !in_array($subCategory, $subCategories[$category], true)) {
            $error = 'Choose a valid category and subcategory.';
        } elseif (!is_string($availabilityInput) || !in_array($availabilityInput, ['0', '1'], true)) {
            $error = 'Choose whether this menu item is available.';
        } else {
            $transactionStarted = false;
            try {
                $conn->begin_transaction();
                $transactionStarted = true;
                $name = trim($nameInput);
                $statement = $conn->prepare('UPDATE menu_items SET name = ?, price = ?, category = ?, sub_category = ?, manager_availability = ? WHERE id = ?');
                $statement->bind_param('sissii', $name, $price, $category, $subCategory, $managerAvailability, $itemId);
                $statement->execute();
                $statement->close();
                sync_menu_item_availability($conn);
                $conn->commit();
                $transactionStarted = false;
                header('Location: menuItems.php?status=updated');
                exit;
            } catch (mysqli_sql_exception $exception) {
                if ($transactionStarted) {
                    $conn->rollback();
                }
                error_log($exception->getMessage());
                $error = 'Unable to update this menu item. Please try again.';
            }
        }
    } elseif ($action === 'delete') {
        $activeModal = 'deleteModal-' . $itemId;

        try {
            $statement = $conn->prepare('DELETE FROM menu_items WHERE id = ?');
            $statement->bind_param('i', $itemId);
            $statement->execute();
            $deleted = $statement->affected_rows;
            $statement->close();

            if ($deleted !== 1) {
                $error = 'This menu item could not be found.';
            } else {
                header('Location: menuItems.php?status=deleted');
                exit;
            }
        } catch (mysqli_sql_exception $exception) {
            error_log($exception->getMessage());
            $error = 'Unable to delete this menu item. Please try again.';
        }
    } else {
        $error = 'Choose a valid menu item action.';
    }
}

try {
    $result = $conn->query('SELECT id, name, price, category, sub_category, availability, manager_availability FROM menu_items ORDER BY category, sub_category, name, id');
    while ($item = $result->fetch_assoc()) {
        if (isset($itemsByCategory[$item['category']])) {
            $itemsByCategory[$item['category']][] = $item;
        }
    }
    $result->free();
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    $error = 'Unable to load menu items. Please try again.';
}

$unavailableMenuItems = [];
foreach ($itemsByCategory as $categoryItems) {
    foreach ($categoryItems as $item) {
        if ((int) $item['availability'] === 0) {
            $unavailableMenuItems[] = $item['name'];
        }
    }
}

$status = $_GET['status'] ?? '';
$statusMessage = $status === 'updated'
    ? 'Menu item updated successfully.'
    : ($status === 'deleted'
        ? 'Menu item deleted successfully.'
        : ($status === 'added' ? 'Menu item added successfully.' : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles.css?v=20">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Manager | Menu Items</title>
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
                <a class="nav-link active" href="menuItems.php" aria-current="page">Menu Items</a>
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

    <main class="admin-stage container-fluid">
        <div class="container">
            <div class="admin-heading d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h1>Menu Items</h1>
                    <p class="text-muted mb-0">Manage drinks and food on the menu.</p>
                </div>
            </div>

            <?php if ($statusMessage !== ''): ?>
                <div class="alert alert-success" role="status"><?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <div class="manager-menu-tools">
                <label class="visually-hidden" for="menuItemSearch">Search menu items</label>
                <input class="form-control manager-menu-search" id="menuItemSearch" type="search" placeholder="Search menu items" autocomplete="off">
                <button class="btn manager-menu-add-button" type="button" data-bs-toggle="modal" data-bs-target="#addMenuItemModal">Add Menu Item</button>
            </div>
            <?php if ($unavailableMenuItems !== []): ?>
                <div class="alert alert-warning py-2 mb-3" role="status">
                    <strong>Unavailable menu items:</strong>
                    <?php foreach ($unavailableMenuItems as $index => $itemName): ?><?= $index > 0 ? ', ' : '' ?><?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p class="text-muted" id="menuItemSearchEmpty" role="status" hidden>No menu items match your search.</p>

            <?php foreach ($categories as $category): ?>
                <section class="admin-content mb-4 manager-menu-category" aria-labelledby="<?= strtolower($category) ?>Heading">
                    <div class="admin-heading">
                        <h2 class="h3" id="<?= strtolower($category) ?>Heading"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <div class="admin-table-wrap">
                        <table class="table admin-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Name</th>
                                    <th scope="col">Price (PHP)</th>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <?php if ($itemsByCategory[$category] === []): ?>
                                <tbody>
                                    <tr>
                                        <td class="text-center text-muted py-4 manager-menu-empty" colspan="4">No <?= htmlspecialchars(strtolower($category), ENT_QUOTES, 'UTF-8') ?> found.</td>
                                    </tr>
                                </tbody>
                            <?php else: ?>
                                <?php
                                $groupedItems = [];
                                foreach ($itemsByCategory[$category] as $item) {
                                    $groupedItems[$item['sub_category']][] = $item;
                                }
                                ?>
                                <?php foreach ($groupedItems as $subCategory => $items): ?>
                                    <tbody class="manager-menu-subcategory">
                                        <tr class="table-light manager-menu-subcategory-heading">
                                            <th class="text-uppercase small" colspan="4" scope="rowgroup"><?= htmlspecialchars($subCategory, ENT_QUOTES, 'UTF-8') ?></th>
                                        </tr>
                                        <?php foreach ($items as $item): ?>
                                            <tr class="manager-menu-item-row" data-search-text="<?= htmlspecialchars($item['name'] . ' ' . $category . ' ' . $subCategory . ' ' . $item['price'] . ' ' . $item['id'], ENT_QUOTES, 'UTF-8') ?>">
                                                <td><?= htmlspecialchars((string) $item['id'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= htmlspecialchars(number_format((int) $item['price']), ENT_QUOTES, 'UTF-8') ?></td>
                                                <td>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <button class="btn btn-sm admin-edit-button" type="button" data-bs-toggle="modal" data-bs-target="#editModal-<?= (int) $item['id'] ?>">Edit</button>
                                                        <button class="btn btn-sm admin-delete-button" type="button" data-bs-toggle="modal" data-bs-target="#deleteModal-<?= (int) $item['id'] ?>">Delete</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </table>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </main>

    <div class="modal fade" id="addMenuItemModal" tabindex="-1" aria-labelledby="addMenuItemModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="addMenuItemModalTitle">Add Menu Item</h2>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <?php if ($error !== '' && $activeModal === 'addMenuItemModal'): ?>
                            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label" for="add-menu-item-name">Name</label>
                            <input class="form-control" id="add-menu-item-name" name="name" type="text" maxlength="100" value="<?= htmlspecialchars($addName, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="add-menu-item-price">Price (PHP)</label>
                            <input class="form-control" id="add-menu-item-price" name="price" type="number" min="0" step="1" value="<?= htmlspecialchars($addPrice, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="add-menu-item-category">Category</label>
                            <select class="form-select" id="add-menu-item-category" name="category" required>
                                <?php foreach ($categories as $availableCategory): ?>
                                    <option value="<?= htmlspecialchars($availableCategory, ENT_QUOTES, 'UTF-8') ?>" <?= $addCategory === $availableCategory ? 'selected' : '' ?>><?= htmlspecialchars($availableCategory, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="add-menu-item-subcategory">Subcategory</label>
                            <select class="form-select" id="add-menu-item-subcategory" name="sub_category" required>
                                <?php foreach ($subCategories as $parentCategory => $availableSubCategories): ?>
                                    <?php foreach ($availableSubCategories as $availableSubCategory): ?>
                                        <option value="<?= htmlspecialchars($availableSubCategory, ENT_QUOTES, 'UTF-8') ?>" data-category="<?= htmlspecialchars($parentCategory, ENT_QUOTES, 'UTF-8') ?>" <?= $addSubCategory === $availableSubCategory ? 'selected' : '' ?>><?= htmlspecialchars($availableSubCategory, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn manager-menu-add-button" type="submit">Add Menu Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php foreach ($itemsByCategory as $items): ?>
        <?php foreach ($items as $item): ?>
            <div class="modal fade" id="editModal-<?= (int) $item['id'] ?>" tabindex="-1" aria-labelledby="editModalLabel-<?= (int) $item['id'] ?>" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="post">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5" id="editModalLabel-<?= (int) $item['id'] ?>">Edit Menu Item</h2>
                                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <?php if ($error !== '' && $activeModal === 'editModal-' . $item['id']): ?>
                                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label class="form-label" for="name-<?= (int) $item['id'] ?>">Name</label>
                                    <input class="form-control" id="name-<?= (int) $item['id'] ?>" name="name" type="text" maxlength="100" value="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="price-<?= (int) $item['id'] ?>">Price (PHP)</label>
                                    <input class="form-control" id="price-<?= (int) $item['id'] ?>" name="price" type="number" min="0" step="1" value="<?= (int) $item['price'] ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="category-<?= (int) $item['id'] ?>">Category</label>
                                    <select class="form-select" id="category-<?= (int) $item['id'] ?>" name="category" required>
                                        <?php foreach ($categories as $availableCategory): ?>
                                            <option value="<?= htmlspecialchars($availableCategory, ENT_QUOTES, 'UTF-8') ?>" <?= $item['category'] === $availableCategory ? 'selected' : '' ?>><?= htmlspecialchars($availableCategory, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" for="sub-category-<?= (int) $item['id'] ?>">Subcategory</label>
                                    <select class="form-select" id="sub-category-<?= (int) $item['id'] ?>" name="sub_category" required>
                                        <?php foreach ($subCategories as $parentCategory => $availableSubCategories): ?>
                                            <?php foreach ($availableSubCategories as $availableSubCategory): ?>
                                                <option value="<?= htmlspecialchars($availableSubCategory, ENT_QUOTES, 'UTF-8') ?>" data-category="<?= htmlspecialchars($parentCategory, ENT_QUOTES, 'UTF-8') ?>" <?= $item['sub_category'] === $availableSubCategory ? 'selected' : '' ?>><?= htmlspecialchars($availableSubCategory, ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-check mt-3">
                                    <input type="hidden" name="availability" value="0">
                                    <input class="form-check-input" id="availability-<?= (int) $item['id'] ?>" name="availability" type="checkbox" value="1" <?= (int) $item['manager_availability'] === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="availability-<?= (int) $item['id'] ?>">Available</label>
                                    <div class="form-text">Zero stock in any linked ingredient will still make this item unavailable on POS.</div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn admin-edit-button" type="submit">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="deleteModal-<?= (int) $item['id'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel-<?= (int) $item['id'] ?>" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="post">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5" id="deleteModalLabel-<?= (int) $item['id'] ?>">Delete Menu Item</h2>
                                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <?php if ($error !== '' && $activeModal === 'deleteModal-' . $item['id']): ?>
                                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                                <p class="mb-0">Are you sure you want to delete <strong><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></strong>?</p>
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn btn-danger" type="submit">Delete Item</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function attachSubCategoryFilter(categorySelect, subCategorySelect) {
            function updateSubCategories() {
                var matchingOptions = [];
                Array.from(subCategorySelect.options).forEach(function (option) {
                    var isAvailable = option.dataset.category === categorySelect.value;
                    option.hidden = !isAvailable;
                    if (isAvailable) {
                        matchingOptions.push(option);
                    }
                });

                if (!matchingOptions.some(function (option) { return option.value === subCategorySelect.value; })) {
                    subCategorySelect.value = matchingOptions[0].value;
                }
            }

            categorySelect.addEventListener('change', updateSubCategories);
            updateSubCategories();
        }

        document.querySelectorAll('[id^="category-"]').forEach(function (categorySelect) {
            var itemId = categorySelect.id.replace('category-', '');
            var subCategorySelect = document.getElementById('sub-category-' + itemId);
            attachSubCategoryFilter(categorySelect, subCategorySelect);
        });

        attachSubCategoryFilter(
            document.getElementById('add-menu-item-category'),
            document.getElementById('add-menu-item-subcategory')
        );

        var menuItemSearch = document.getElementById('menuItemSearch');
        var menuItemSearchEmpty = document.getElementById('menuItemSearchEmpty');
        menuItemSearch.addEventListener('input', function () {
            var query = this.value.trim().toLocaleLowerCase();
            var matchingItems = 0;

            document.querySelectorAll('.manager-menu-category').forEach(function (section) {
                var sectionMatches = 0;
                section.querySelectorAll('.manager-menu-item-row').forEach(function (row) {
                    var matches = row.dataset.searchText.toLocaleLowerCase().includes(query);
                    row.hidden = !matches;
                    if (matches) {
                        sectionMatches++;
                    }
                });

                section.querySelectorAll('.manager-menu-subcategory').forEach(function (group) {
                    var groupMatches = group.querySelector('.manager-menu-item-row:not([hidden])') !== null;
                    group.querySelector('.manager-menu-subcategory-heading').hidden = !groupMatches;
                    group.hidden = !groupMatches;
                });

                var emptyRow = section.querySelector('.manager-menu-empty');
                if (emptyRow) {
                    emptyRow.hidden = query !== '';
                }

                section.hidden = query !== '' && sectionMatches === 0;
                matchingItems += sectionMatches;
            });

            menuItemSearchEmpty.hidden = query === '' || matchingItems > 0;
        });

        <?php if ($activeModal !== ''): ?>
            var activeModal = document.getElementById(<?= json_encode($activeModal) ?>);
            if (activeModal) {
                new bootstrap.Modal(activeModal).show();
            }
        <?php endif; ?>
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
