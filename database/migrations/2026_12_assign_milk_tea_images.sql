UPDATE products
SET image_path = CASE product_name
    WHEN 'Wintermelon Milk Tea' THEN 'Wintermelon Milk Tea.jpg'
    WHEN 'Chocolate Milk Tea' THEN 'Chocolate Milk Tea.jpg'
    WHEN 'Taro Milk Tea' THEN 'Taro Milk Tea.jpg'
    WHEN 'Cookies & Cream' THEN 'Cookies & Cream.jpg'
    WHEN 'Matcha Milk Tea' THEN 'Matcha Milk Tea.jpg'
    WHEN 'Strawberry Milk Tea' THEN 'Strawberry Milk Tea.jpg'
END
WHERE menu_group = 'Milk Tea'
  AND image_path = 'MILKTEA.jpg'
  AND product_name IN (
      'Wintermelon Milk Tea',
      'Chocolate Milk Tea',
      'Taro Milk Tea',
      'Cookies & Cream',
      'Matcha Milk Tea',
      'Strawberry Milk Tea'
  );
