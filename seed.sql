INSERT INTO clients (id, name) VALUES
(1, 'Иванов Иван'),
(2, 'Петров Петр'),
(3, 'Сидорова Анна'),
(4, 'Козлов Дмитрий'),
(5, 'Новикова Елена');

INSERT INTO merchandise (id, name, price) VALUES
(1, 'Ноутбук ASUS', 55000.00),
(2, 'Мышь Logitech', 2500.00),
(3, 'Клавиатура Microsoft', 3500.00),
(4, 'Монитор Samsung', 25000.00),
(5, 'Наушники Sony', 8000.00);

INSERT INTO orders (item_id, customer_id, comment, status, order_date) VALUES
(1, 1, 'Заказ до создания скрипта', 'complete', CURRENT_TIMESTAMP - INTERVAL '10 days'),
(2, 2, 'Старый заказ', 'complete', CURRENT_TIMESTAMP - INTERVAL '15 days'),
(3, 3, 'Еще старый заказ', 'new', CURRENT_TIMESTAMP - INTERVAL '20 days');
