USE eshop;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
	id 				INT AUTO_INCREMENT PRIMARY KEY, 
    name 			VARCHAR(100) NOT NULL,
    email			VARCHAR(100) NOT NULL UNIQUE,
    password		VARCHAR(225) NOT NULL,
    role			ENUM('USER', 'ADMIN') DEFAULT 'USER',
    created_at 		DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
	id 				INT AUTO_INCREMENT PRIMARY KEY, 
    name 			VARCHAR(100) NOT NULL,
    description		TEXT,
    created_at 		DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
	id 				INT AUTO_INCREMENT PRIMARY KEY, 
    name 			VARCHAR(150) NOT NULL,
    description		TEXT,
    price			DECIMAL(10, 2) NOT NULL,
    image			VARCHAR(255),
    category_id		INT,
    created_at 		DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE orders (
	id 				INT AUTO_INCREMENT PRIMARY KEY, 
    user_id			INT NOT NULL,
    total			DECIMAL(10, 2) NOT NULL,
    status			ENUM ('AWAITING_PAYMENT', 'PAID', 'PROCESSING', 'SHIPPED', 'COMPLETED', 'CANCELLED') DEFAULT 'AWAITING_PAYMENT',
    created_at 		DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE order_items (
	id 				INT AUTO_INCREMENT PRIMARY KEY, 
    order_id		INT,
    product_id		INT,
    price			DECIMAL(10, 2) NOT NULL,
    quantity		INT,
    
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

INSERT INTO categories (id, name)
VALUES (1, 'Teas');

-- INSERT INTO products (name, description, price, image, category_id)
-- VALUES ('Green Tea', 'Fresh and calming green tea.', 6.99, 'winter_sun.jpg', 1),
-- 	   ('Green Tea_1', 'Fresh and calming green tea.', 6.99, 'winter_sun.jpg', 1),
--        ('Green Tea_2', 'Fresh and calming green tea.', 6.99, 'winter_sun.jpg', 1);

-- SELECT * FROM users;

ALTER TABLE products
	ADD COLUMN origin_country VARCHAR(50) NOT NULL DEFAULT 'Unknown',
    ADD COLUMN caffeine ENUM('caffeinated', 'caffeine_free') NOT NULL DEFAULT 'caffeinated';
    
-- UPDATE products SET origin_country='China', caffeine='caffeinated' WHERE id=1;
-- UPDATE products SET origin_country='Japan', caffeine='caffeinated' WHERE id=2;
-- UPDATE products SET origin_country='Bulgaria', caffeine='caffeine_free' WHERE id=3;

-- China 
INSERT INTO products (name, description, price, image, category_id, origin_country, caffeine) VALUES
('Pai Mu Tan', 'Delicate white tea with soft floral and honey notes.', 8.99, 'Pai_Mu_Tan.jpg', 1, 'China', 'caffeinated'),
('Souchong', 'Smoky black tea traditionally dried over pinewood fire.', 7.99, 'Lapsang_Souchong.jpg', 1, 'China', 'caffeinated'),
('Ming Feng', 'Aromatic raw leaf tea with a clean, lasting finish.', 10.99, 'Ming_Feng_Gushu_Maocha.jpg', 1, 'China', 'caffeinated'),
('Milky Oolong', 'Creamy oolong with buttery texture and sweetness.', 9.99, 'Milky_Oolong.jpg', 1, 'China', 'caffeinated'),
('Anxi Tie', 'Classic oolong with orchid aroma and bright, silky body.', 9.49, 'Anxi_Tie_Guan_Yin.jpeg', 1, 'China', 'caffeine_free'),
('Mao Jian', 'Fresh green tea with grassy notes and a crisp finish.', 8.49, 'Mao_Jian.jpg', 1, 'China', 'caffeine_free'),
('Ming Feng', 'Rich, earthy tea with deep body and warm sweetness.', 11.49, 'Ming_Feng_Gushu_Gong_Ting.jpeg', 1, 'China', 'caffeinated'),
('Gunpowder', 'Rolled green tea with bold character and a smoky edge.', 7.49, 'Gunpowder.jpg', 1, 'China', 'caffeine_free');

-- Japan
INSERT INTO products (name, description, price, image, category_id, origin_country, caffeine) VALUES
('Hojicha', 'Roasted green tea with nutty aroma and low bitterness.', 7.49, 'Hojicha.jpeg', 1, 'Japan', 'caffeinated'),
('Genmaicha', 'Green tea blended with roasted rice for a toasty flavor.', 7.99, 'Genmaicha.jpg', 1, 'Japan', 'caffeinated'),
('Kukicha', 'Stem tea with mild sweetness and vegetal notes.', 7.29, 'Kukicha.jpg', 1, 'Japan', 'caffeinated'),
('Sayamakaori', 'Japanese green tea cultivar with rich umami aroma.', 8.99, 'Japan_Sayamakaori.jpeg', 1, 'Japan', 'caffeinated'),
('Bancha', 'Everyday green tea with light body and grassy notes.', 6.99, 'Bancha.jpg', 1, 'Japan', 'caffeinated'),
('S Fukamushi', 'Deep-steamed sencha with umami and green liquor.', 9.49, 'Sencha_Fukamushi.jpeg', 1, 'Japan', 'caffeine_free'),
('S Yabukita', 'Classic Japanese sencha with balanced sweetness.', 8.99, 'Sencha_Yabukita.jpeg', 1, 'Japan', 'caffeine_free'),
('S Asamushi', 'Light-steamed sencha with clear taste and infusion.', 8.79, 'Sencha_Asamushi.jpeg', 1, 'Japan', 'caffeinated'),
('G Asahina', 'Premium green tea with intense umami texture.', 14.99, 'Gyokuro_Asahina.jpeg', 1, 'Japan', 'caffeinated');

-- India
INSERT INTO products (name, description, price, image, category_id, origin_country, caffeine) VALUES
('Darjeeling FF', 'Floral black tea with muscatel notes from spring harvest.', 9.99, 'Darjeeling_First_Flush.jpg', 1, 'India', 'caffeinated'),
('Darjeeling SF', 'Darjeeling with muscatel character and strong aroma.', 10.49, 'Darjeeling_Second_Flush.jpg', 1, 'India', 'caffeine_free'),
('Assam Forest', 'Bold, malty tea harvested of wild-growing tea.', 8.99, 'Assam_Wild_Forest.jpeg', 1, 'India', 'caffeinated'),
('Earl Grey', 'Classic black tea infused with natural bergamot oil.', 7.99, 'Earl_Grey.jpg', 1, 'India', 'caffeine_free'),
('Tonganagaon', 'Strong Assam tea with deep malty notes and finish.', 8.49, 'Assam_Tonganagaon.jpeg', 1, 'India', 'caffeinated'),
('Wild Oolong', 'Oolong-style tea with complex and gentle oxidation.', 9.49, 'Assam_Wild_Oolong.jpeg', 1, 'India', 'caffeine_free');

-- Nepal
INSERT INTO products (name, description, price, image, category_id, origin_country, caffeine) VALUES
('Sakhejung', 'Hand-rolled tea with sweetness and spice.', 10.99, 'Nepal_Sakhejung_Golden_Tea.jpeg', 1, 'Nepal', 'caffeinated');

-- Taiwan
INSERT INTO products (name, description, price, image, category_id, origin_country, caffeine) VALUES
('Yuchi Red Jade', 'Ruby black tea with minty spice and natural sweetness.', 11.99, 'Yuchi_Red_Jade.jpeg', 1, 'Taiwan', 'caffeine_free'),
('Jin Xuan Milky', 'Naturally creamy oolong with soft dairy notes.', 10.49, 'Taiwan_Jin_Xuan_Milky_Oolong.jpeg', 1, 'Taiwan', 'caffeinated'),
('Oolong Qing ', 'Fragrant high-altitude oolong with floral complexity.', 13.99, 'Taiwan_High_Mountain_Oolоng_Qing_Xin.jpeg', 1, 'Taiwan', 'caffeine_free'),
('Gui Fei Oolong', 'Honeyed oolong naturally bitten by leafhoppers.', 12.99, 'Gui_Fei_Oolong.jpeg', 1, 'Taiwan', 'caffeinated');

-- Bulgaria
INSERT INTO products
(name, description, price, image, category_id, origin_country, caffeine) VALUES
('Oregano', 'Wild oregano with antibacterial properties.', 4.99, 'Oregano.jpeg', 1, 'Bulgaria', 'caffeine_free'),
('La Vie En Rose', 'Delicate rose flowers with calming effect.', 6.49, 'La_Vie_En_Rose.jpeg', 1, 'Bulgaria', 'caffeine_free'),
('Mursal Tea', 'Rare mountain herb used for immunity and vitality.', 7.99, 'Mural.jpg', 1, 'Bulgaria', 'caffeine_free'),
('Linden Blossom', 'Soft, honey-like herbal tea made from linden.', 5.49, 'Linden.jpeg', 1, 'Bulgaria', 'caffeine_free'),
('Chamomile', 'Classic chamomile with soothing properties.', 4.49, 'Matricaria_Chamomilla.jpeg', 1, 'Bulgaria', 'caffeine_free');

ALTER TABLE orders
ADD COLUMN status_updated_at DATETIME NOT NULL
DEFAULT CURRENT_TIMESTAMP
ON UPDATE CURRENT_TIMESTAMP;










