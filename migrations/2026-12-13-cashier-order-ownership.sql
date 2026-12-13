ALTER TABLE `orders`
  ADD COLUMN `cashier_id` int(11) DEFAULT NULL AFTER `total_price`,
  ADD KEY `orders_cashier_recent` (`cashier_id`,`refunded`,`order_date`,`id`);
