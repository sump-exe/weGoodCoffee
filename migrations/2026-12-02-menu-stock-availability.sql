ALTER TABLE `menu_items`
  ADD COLUMN `manager_availability` tinyint(1) NOT NULL DEFAULT 1 AFTER `sub_category`;

UPDATE `menu_items`
SET `manager_availability` = `availability`;

UPDATE `menu_items`
SET `availability` = `manager_availability`;

UPDATE `menu_items`
INNER JOIN `inv_items` ON `inv_items`.`menu_item_id` = `menu_items`.`id`
INNER JOIN `inventory` ON `inventory`.`id` = `inv_items`.`inventory_id`
SET `menu_items`.`availability` = 0
WHERE `inventory`.`quantity` = 0;
