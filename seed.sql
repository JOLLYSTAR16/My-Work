INSERT INTO cafes (name, locality, address, tags) VALUES
('Brew & Bean', 'Andheri', 'Opp Metro Gate 2', 'coffee,work,quiet'),
('Mocha Mood', 'Andheri', 'Street 8, Andheri West', 'dessert,mocha,cozy'),
('Chai Corner', 'Andheri', 'Near Bus Stop, Andheri', 'chai,budget,snacks'),
('Latte Lounge', 'Andheri', 'Mall Road, Andheri', 'latte,premium,work');

INSERT INTO menu_items (cafe_id, item_name, price, category) VALUES
(1,'Cappuccino',180,'Coffee'),
(1,'Cold Brew',220,'Coffee'),
(1,'Grilled Sandwich',160,'Food'),

(2,'Hot Chocolate',240,'Beverage'),
(2,'Brownie',170,'Dessert'),
(2,'Waffle',260,'Dessert'),

(3,'Masala Chai',60,'Tea'),
(3,'Samosa',40,'Snacks'),
(3,'Bun Maska',55,'Snacks'),

(4,'Cafe Latte',210,'Coffee'),
(4,'Americano',170,'Coffee'),
(4,'Pasta Alfredo',280,'Food');