USE handmade_haven;

INSERT INTO categories (name, slug, description) VALUES
('Home Decor', 'home-decor', 'Warm handmade decor for living spaces.'),
('Ceramics', 'ceramics', 'Hand-thrown pottery and tableware.'),
('Textiles', 'textiles', 'Soft woven pieces and cozy accents.');

INSERT INTO products (category_id, name, slug, description, price, stock, featured, status, created_at) VALUES
(1, 'Woven Wall Hanging', 'woven-wall-hanging', 'A handmade textile piece that adds warmth to any room.', 49.99, 15, 1, 1, NOW()),
(2, 'Stoneware Vase', 'stoneware-vase', 'A sculptural ceramic vase with artisan glazing.', 39.00, 10, 1, 1, NOW()),
(3, 'Cotton Throw Blanket', 'cotton-throw-blanket', 'Soft cotton weave made for cozy evenings.', 29.50, 20, 1, 1, NOW());

INSERT INTO product_images (product_id, image_path, is_main) VALUES
(1, 'sample-1.jpg', 1),
(2, 'sample-2.jpg', 1),
(3, 'sample-3.jpg', 1);
