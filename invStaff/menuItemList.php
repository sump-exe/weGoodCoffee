<?php
require_once __DIR__ . '/../_conn.php';

$menuInventoryId = $inventoryEditError !== '' && $inventoryEditId !== null
    ? $inventoryEditId
    : filter_var($_GET['inventory_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$menuInventoryName = '';
$menuItems = [];
$allMenuItems = [];
$menuError = '';

if ($menuInventoryId !== false && $menuInventoryId !== null) {
    try {
        $inventoryStatement = $conn->prepare('SELECT name, quantity, unit_of_measurement, low_stock FROM inventory WHERE id = ?');
        $inventoryStatement->bind_param('i', $menuInventoryId);
        $inventoryStatement->execute();
        $inventoryResult = $inventoryStatement->get_result();
        $selectedInventory = $inventoryResult->fetch_assoc();
        $inventoryStatement->close();

        if ($selectedInventory !== null) {
            $menuInventoryName = $selectedInventory['name'];
            $allMenuItemStatement = $conn->prepare(
                'SELECT menu_items.id, menu_items.name, menu_items.category, menu_items.sub_category, inv_items.ratio
                FROM menu_items
                LEFT JOIN inv_items
                    ON inv_items.menu_item_id = menu_items.id
                    AND inv_items.inventory_id = ?
                ORDER BY menu_items.category, menu_items.sub_category, menu_items.name, menu_items.id'
            );
            $allMenuItemStatement->bind_param('i', $menuInventoryId);
            $allMenuItemStatement->execute();
            $allMenuItemResult = $allMenuItemStatement->get_result();
            while ($menuItem = $allMenuItemResult->fetch_assoc()) {
                $allMenuItems[] = $menuItem;
                if ($menuItem['ratio'] !== null) {
                    $menuItems[] = $menuItem;
                }
            }
            $allMenuItemStatement->close();
        } else {
            $menuInventoryId = null;
        }
    } catch (mysqli_sql_exception $exception) {
        error_log($exception->getMessage());
        $menuError = 'Unable to load ingredient information. Please try again.';
    }
}
?>
<section class="admin-content mobile-bottom-panel" id="aboutIngredientPanel" aria-labelledby="menu-item-list-title">
    <div class="menu-items-heading">
        <h2 class="h3" id="menu-item-list-title">About Ingredient</h2>
        <?php if ($menuInventoryName !== ''): ?>
            <button class="inventory-select-button" type="button" data-bs-toggle="modal" data-bs-target="#editStockModal">Edit</button>
        <?php endif; ?>
    </div>
    <?php if ($menuError !== ''): ?>
        <div class="alert alert-danger mb-0" role="alert"><?= htmlspecialchars($menuError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php elseif ($menuInventoryName === ''): ?>
        <p class="text-muted mb-0">Select a stock item.</p>
    <?php else: ?>
        <?php if (($_GET['status'] ?? '') === 'updated'): ?>
            <div class="alert alert-success" role="status">Stock item updated successfully.</div>
        <?php endif; ?>
        <p class="mb-3">For <strong><?= htmlspecialchars($menuInventoryName, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p class="inventory-mobile-quantity mb-3"><strong>Stock quantity:</strong> <?= htmlspecialchars($selectedInventory['quantity'] . ' ' . $selectedInventory['unit_of_measurement'], ENT_QUOTES, 'UTF-8') ?></p>
        <div class="admin-table-wrap">
            <table class="table admin-table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">About Ingredient</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($menuItems === []): ?>
                        <tr>
                            <td class="text-center text-muted py-4">No ingredients linked to this stock item.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($menuItems as $menuItem): ?>
                            <tr>
                                <td>
                                    <span><?= htmlspecialchars($menuItem['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <small class="inventory-menu-item-category"><?= htmlspecialchars($menuItem['category'] . ' - ' . $menuItem['sub_category'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<button class="mobile-bottom-toggle inventory-about-toggle" type="button" id="aboutIngredientToggle" aria-expanded="false" aria-controls="aboutIngredientPanel">
    <strong>About Ingredient</strong>
    <span class="inventory-about-summary"><?= $menuInventoryName !== '' ? htmlspecialchars($menuInventoryName, ENT_QUOTES, 'UTF-8') : 'Select a stock item' ?></span>
</button>

<?php if ($menuInventoryName !== ''): ?>
    <?php
    $linkedMenuItemIds = array_map(static function (array $menuItem): int {
        return (int) $menuItem['id'];
    }, $menuItems);
    $selectedMenuItemIds = $inventoryEditError !== '' && $inventoryEditId === $menuInventoryId
        ? $submittedMenuItemIds
        : $linkedMenuItemIds;
    $selectedMenuItems = [];
    $unselectedMenuItems = [];
    foreach ($allMenuItems as $menuItem) {
        if (in_array((int) $menuItem['id'], $selectedMenuItemIds, true)) {
            $selectedMenuItems[] = $menuItem;
        } else {
            $unselectedMenuItems[] = $menuItem;
        }
    }
    $allMenuItems = array_merge($selectedMenuItems, $unselectedMenuItems);
    $editName = $inventoryEditError !== '' && $inventoryEditId === $menuInventoryId
        ? $inventoryEditName
        : $menuInventoryName;
    $editQuantity = $inventoryEditError !== '' && $inventoryEditId === $menuInventoryId
        ? $inventoryEditQuantity
        : (string) $selectedInventory['quantity'];
    $editUnitOfMeasurement = $inventoryEditError !== '' && $inventoryEditId === $menuInventoryId
        ? $inventoryEditUnitOfMeasurement
        : $selectedInventory['unit_of_measurement'];
    $editLowStock = $inventoryEditError !== '' && $inventoryEditId === $menuInventoryId
        ? $inventoryEditLowStock
        : (int) $selectedInventory['low_stock'] === 1;
    ?>
    <div class="modal fade" id="editStockModal" tabindex="-1" aria-labelledby="editStockModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content inventory-modal" method="post" action="index.php?inventory_id=<?= (int) $menuInventoryId ?>">
                <input type="hidden" name="action" value="edit_inventory">
                <input type="hidden" name="inventory_id" value="<?= (int) $menuInventoryId ?>">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="editStockModalTitle">Edit stock item</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($inventoryEditError !== '' && $inventoryEditId === $menuInventoryId): ?>
                        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($inventoryEditError, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label" for="editStockName">Name</label>
                        <input class="form-control" id="editStockName" name="name" type="text" maxlength="100" value="<?= htmlspecialchars($editName, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="editStockQuantity">Quantity</label>
                        <div class="input-group">
                            <input class="form-control" id="editStockQuantity" name="quantity" type="number" min="0" max="2147483647" step="1" value="<?= htmlspecialchars($editQuantity, ENT_QUOTES, 'UTF-8') ?>" required>
                            <select class="form-select" id="editStockUnitOfMeasurement" name="unit_of_measurement" aria-label="Unit of measurement" required>
                                <?php foreach ($allowedUnitOfMeasurements as $unitOfMeasurement): ?>
                                    <option value="<?= htmlspecialchars($unitOfMeasurement, ENT_QUOTES, 'UTF-8') ?>"<?= $editUnitOfMeasurement === $unitOfMeasurement ? ' selected' : '' ?>><?= htmlspecialchars($unitOfMeasurement, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input type="hidden" name="low_stock" value="0">
                        <input class="form-check-input" id="editStockLowStock" name="low_stock" type="checkbox" value="1"<?= $editLowStock ? ' checked' : '' ?>>
                        <label class="form-check-label" for="editStockLowStock">Mark as low stock</label>
                    </div>
                    <fieldset>
                        <legend class="form-label">Associated ingredients</legend>
                        <label class="visually-hidden" for="menuItemSearch">Search ingredients</label>
                        <input class="form-control mb-2" id="menuItemSearch" type="search" placeholder="Search ingredients" autocomplete="off" aria-controls="menuItemOptions">
                        <p class="small text-muted mb-2" id="menuItemSearchEmpty" role="status" hidden>No ingredients match your search.</p>
                        <div class="inventory-menu-options" id="menuItemOptions">
                            <?php foreach ($allMenuItems as $menuItem): ?>
                                <?php $menuItemId = (int) $menuItem['id']; ?>
                                <?php
                                $menuItemSelected = in_array($menuItemId, $selectedMenuItemIds, true);
                                $editRatio = $inventoryEditError !== '' && $inventoryEditId === $menuInventoryId && $menuItemSelected
                                    ? (string) ($submittedRatios[$menuItemId] ?? '')
                                    : (string) ($menuItem['ratio'] ?? 1);
                                ?>
                                <div class="inventory-menu-option" data-menu-item-option>
                                    <input id="stockMenuItem<?= $menuItemId ?>" name="menu_item_ids[]" type="checkbox" value="<?= $menuItemId ?>"<?= $menuItemSelected ? ' checked' : '' ?>>
                                    <div class="inventory-menu-option-details">
                                        <label for="stockMenuItem<?= $menuItemId ?>"><?= htmlspecialchars($menuItem['name'], ENT_QUOTES, 'UTF-8') ?></label>
                                        <small><?= htmlspecialchars($menuItem['category'] . ' · ' . $menuItem['sub_category'], ENT_QUOTES, 'UTF-8') ?></small>
                                    </div>
                                    <div class="inventory-menu-ratio"<?= $menuItemSelected ? '' : ' hidden' ?>>
                                        <label for="stockMenuItemRatio<?= $menuItemId ?>">Qty</label>
                                        <input class="form-control form-control-sm" id="stockMenuItemRatio<?= $menuItemId ?>" name="ratios[<?= $menuItemId ?>]" type="number" min="1" max="2147483647" step="1" value="<?= htmlspecialchars($editRatio, ENT_QUOTES, 'UTF-8') ?>"<?= $menuItemSelected ? ' required' : ' disabled' ?>>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="inventory-add-button">Save changes</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        const menuItemSearch = document.getElementById('menuItemSearch');
        const menuItemOptions = document.getElementById('menuItemOptions');
        const menuItemSearchEmpty = document.getElementById('menuItemSearchEmpty');

        menuItemOptions.querySelectorAll('[data-menu-item-option]').forEach(function (option) {
            const checkbox = option.querySelector('input[type="checkbox"]');
            const ratioGroup = option.querySelector('.inventory-menu-ratio');
            const ratioInput = ratioGroup.querySelector('input[type="number"]');

            checkbox.addEventListener('change', function () {
                ratioGroup.hidden = !checkbox.checked;
                ratioInput.disabled = !checkbox.checked;
                ratioInput.required = checkbox.checked;
            });
        });

        menuItemSearch.addEventListener('input', function () {
            const query = this.value.trim().toLocaleLowerCase();
            let visibleOptions = 0;

            menuItemOptions.querySelectorAll('.inventory-menu-option').forEach(function (option) {
                const matches = option.querySelector('.inventory-menu-option-details').textContent.toLocaleLowerCase().includes(query);
                option.hidden = !matches;
                if (matches) {
                    visibleOptions++;
                }
            });

            menuItemSearchEmpty.hidden = query === '' || visibleOptions > 0;
        });
    </script>
<?php endif; ?>
