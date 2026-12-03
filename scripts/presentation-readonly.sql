-- Pilih koneksi MySQL Laragon dan database ps_seleraku di database client.
-- Seluruh query hanya membaca; tidak mengubah atau menghapus data.
SELECT DATABASE() AS database_aktif;
SHOW TABLES;
SELECT migration, batch FROM migrations ORDER BY migration;
DESCRIBE catalog_items;
DESCRIBE rental_reservations;
DESCRIBE play_sessions;
SELECT id, name, category, platform, price, daily_price, stock, is_visible
FROM catalog_items ORDER BY id DESC LIMIT 30;
SELECT r.id, r.user_id, r.catalog_item_id, c.name AS konsol, r.unit_number,
       r.play_session_id, r.status, r.duration_minutes, r.total_price
FROM rental_reservations r JOIN catalog_items c ON c.id = r.catalog_item_id
ORDER BY r.id DESC LIMIT 20;
SELECT id, catalog_item_id, unit_number, status, total_seconds, remaining_seconds, ends_at
FROM play_sessions ORDER BY id DESC LIMIT 20;
SELECT id, user_id, status, total_price FROM food_orders ORDER BY id DESC LIMIT 20;
SELECT id, food_order_id, catalog_item_id, name, quantity, unit_price
FROM food_order_items ORDER BY id DESC LIMIT 20;
SELECT id, rental_reservation_id, food_order_id, amount, method, status FROM test_payments ORDER BY id DESC LIMIT 20;
SELECT table_name, column_name, referenced_table_name, referenced_column_name
FROM information_schema.key_column_usage
WHERE table_schema = DATABASE() AND referenced_table_name IS NOT NULL
ORDER BY table_name, column_name;
