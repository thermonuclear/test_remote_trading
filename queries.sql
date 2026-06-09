-- 2a. Имена клиентов, которые не делали заказы в последние 7 дней
SELECT c.name
FROM clients c
WHERE NOT EXISTS (
    SELECT 1
    FROM orders o
    WHERE o.customer_id = c.id
      AND o.order_date >= CURRENT_DATE - INTERVAL '7 days'
);

-- 2b. Имена 5 клиентов с наибольшим числом заказов
SELECT c.name
FROM clients c
JOIN orders o ON o.customer_id = c.id
GROUP BY c.id, c.name
ORDER BY COUNT(*) DESC
LIMIT 5;

-- 2c. Имена 10 клиентов с наибольшей суммой заказов
SELECT c.name
FROM clients c
JOIN orders o ON o.customer_id = c.id
JOIN merchandise m ON m.id = o.item_id
GROUP BY c.id, c.name
ORDER BY SUM(m.price) DESC
LIMIT 10;

-- 2d. Имена товаров, по которым не было доставленных заказов (status = 'complete')
SELECT m.name
FROM merchandise m
WHERE NOT EXISTS (
    SELECT 1
    FROM orders o
    WHERE o.item_id = m.id
      AND o.status = 'complete'
);

-- Индексы для оптимизации:
--
-- 1. idx_orders_customer_date (customer_id, order_date)
--    Покрывает запросы 2a (customer_id + order_date), 2b (JOIN/GROUP BY по customer_id)
--    и 2c (JOIN по customer_id). Поскольку customer_id — первый столбец, составной индекс
--    работает как индекс на customer_id для запросов без условия по order_date.
--
-- 2. idx_orders_item_status (item_id, status)
--    Покрывает запрос 2c (JOIN по item_id) и запрос 2d (item_id + status = 'complete').
