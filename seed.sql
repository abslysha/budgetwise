USE budgetwise;

INSERT INTO categories (categoryID, category_name, description) VALUES
('C001', 'Food',      'Daily meals, groceries, snacks, and drinks'),
('C002', 'Transport', 'Bus fares, Grab rides, petrol, and train tickets'),
('C003', 'Housing',  'Hostel fees, room rental, and utilities'),
('C004', 'Academic', 'Textbooks, stationery, printing, and course materials'),
('C005', 'Health',   'Medicine, clinic visits, and toiletries'),
('C006', 'Leisure',  'Movies, outings, gaming, and hobbies'),
('C007', 'Shopping', 'Clothes, gadgets, and personal items'),
('C008', 'Others',   'Miscellaneous or unexpected expenses')
ON DUPLICATE KEY UPDATE
    category_name = VALUES(category_name),
    description   = VALUES(description);
