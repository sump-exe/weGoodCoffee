<?php

function sync_menu_item_availability(mysqli $conn): void
{
    $conn->query('UPDATE menu_items SET availability = manager_availability');
    $conn->query(
        'UPDATE menu_items
        INNER JOIN inv_items ON inv_items.menu_item_id = menu_items.id
        INNER JOIN inventory ON inventory.id = inv_items.inventory_id
        SET menu_items.availability = 0
        WHERE inventory.quantity = 0'
    );
}
