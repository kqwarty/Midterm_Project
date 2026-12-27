INSERT IGNORE INTO categories (category_id, category_name) VALUES
    (1, 'Milk Tea'),
    (2, 'Fruit Soda'),
    (5, 'Burgers and Combo');

INSERT IGNORE INTO products
    (category_id, product_name, price, status, sku, image_path, menu_group, offer_type, stock_quantity)
VALUES
    (1, 'Wintermelon Milk Tea', 45.00, 'Available', 'MILK-001', 'Wintermelon Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Chocolate Milk Tea', 45.00, 'Available', 'MILK-002', 'Chocolate Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Taro Milk Tea', 45.00, 'Available', 'MILK-003', 'Taro Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Cookies & Cream', 50.00, 'Available', 'MILK-004', 'Cookies & Cream.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Matcha Milk Tea', 50.00, 'Available', 'MILK-005', 'Matcha Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Strawberry Milk Tea', 50.00, 'Available', 'MILK-006', 'Strawberry Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (2, 'Lychee', 60.00, 'Available', 'SODA-001', 'Lychee.jpg', 'Fruit Soda', 'regular', 50),
    (2, 'Strawberry', 60.00, 'Available', 'SODA-002', 'Strawberry.jpg', 'Fruit Soda', 'regular', 50),
    (5, 'Plain Burger', 30.00, 'Available', 'BURG-001', 'Plain Burger.jpg', 'Burgers', 'regular', 50),
    (5, 'French Fries', 30.00, 'Available', 'COMBO-001', 'French Fries.jpg', 'Combo Snack Menu', 'regular', 50);
