-- OceanBite Virtual Kitchen Database Schema & Seed Data
-- Target: MySQL 8.x (utf8mb4)
-- Optional (uncomment if creating the database from CLI):
-- CREATE DATABASE IF NOT EXISTS `oceanbite` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `oceanbite`;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `meals`;
CREATE TABLE `meals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(120) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `category` ENUM('staples', 'drinks-snacks') NOT NULL DEFAULT 'staples',
  `price` INT UNSIGNED NOT NULL,
  `description` TEXT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL DEFAULT 'assets/images/meals/1.jpg',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_meals_slug` (`slug`),
  KEY `idx_meals_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(64) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default administrator account (username: admin / password: admin)
INSERT INTO `admins` (`username`, `password`) VALUES
('admin', 'admin');

-- Seed 25 menu items (14 staples + 11 drinks & snacks, mapped 1-to-1 with 1.jpg .. 25.jpg)
INSERT INTO `meals` (`slug`, `name`, `category`, `price`, `description`, `image_path`) VALUES
('langoustine-consomme-ajitsuke-tamago', 'Langoustine Consommé & Ajitsuke Tamago', 'staples', 220, 'A crystal-clear shellfish broth infused with the delicate sweetness of steamed langoustine and tender pork slices. Finished with a jammy marinated egg and crisp mizuna for a clean, umami-rich finish.', 'assets/images/meals/1.jpg'),
('crispy-calamari-bites', 'Crispy Calamari Bites', 'staples', 110, 'Golden-fried squid morsels seasoned with aromatic spiced salt for a crisp exterior and tender bite. Served alongside thinly sliced pickled daikon to refresh the palate.', 'assets/images/meals/2.jpg'),
('artisanal-brioche-burger', 'Artisanal Brioche Burger', 'staples', 195, 'A toasted butter brioche bun layered with a juicy beef patty, smoked bacon, caramelized onions, and crisp frisée. Accompanied by golden, sea-salt-dusted shoestring fries.', 'assets/images/meals/3.jpg'),
('blue-curacao', 'Blue Curaçao', 'drinks-snacks', 75, 'A vibrant citrus cooler crowned with a delicate flaky sea salt rim and fresh lime wheel. Crisp, effervescent, and balanced between bright acidity and subtle salinity.', 'assets/images/meals/4.jpg'),
('crispy-shrimp-tempura-rice-bowl', 'Crispy Shrimp Tempura Rice Bowl', 'staples', 210, 'Lightly battered tiger prawns and seasonal vegetables fried to an airy crisp, glazed with sweet-savory tare over steamed rice. Served with braised kabocha squash, house pickles, and warm miso broth.', 'assets/images/meals/5.jpg'),
('cold-brewed-golden-oolong', 'Cold-Brewed Golden Oolong', 'drinks-snacks', 60, 'Slow-steeped high-mountain oolong leaves yielding a luminous, pale-gold infusion. Offers delicate floral aromatics and a smooth, lingering honeyed finish.', 'assets/images/meals/6.jpg'),
('classic-mille-crepes', 'Classic Mille Crêpes', 'drinks-snacks', 125, 'Paper-thin, golden-seared crêpes meticulously layered with light pastry cream. Delivers a melt-in-your-mouth texture with subtle caramelized vanilla notes.', 'assets/images/meals/7.jpg'),
('hojicha-kakigori-roasted-nuts', 'Hojicha Kakigōri & Roasted Nuts', 'drinks-snacks', 130, 'Finely shaved ice infused with smoky roasted green tea, dusted with powdered sugar and crushed nuts. A refreshing, textural dessert balancing earthy bitterness and gentle sweetness.', 'assets/images/meals/8.jpg'),
('smoked-cheese-steak-sub', 'Smoked Cheese Steak Sub', 'staples', 185, 'Slow-braised, tender pulled pork smothered in melted aged cheese inside a soft artisan roll. Paired with golden, beer-battered onion rings for a rich, savory indulgence.', 'assets/images/meals/9.jpg'),
('roasted-spiny-lobster', 'Roasted Spiny Lobster', 'staples', 380, 'Sweet, flame-roasted spiny lobster halves generously glazed with a velvety, saffron-hued shellfish emulsion. Rich, briny, and decadent with every tender bite.', 'assets/images/meals/10.jpg'),
('smoked-charcoal-skewer-platter', 'Smoked Charcoal Skewer Platter', 'staples', 150, 'An assortment of market vegetables, savory meats, and golden-seared mantou brushed with a smoky, sweet-savory glaze. Finished over high heat for a fragrant char and satisfying textural contrast.', 'assets/images/meals/11.jpg'),
('amber-prawns-with-seasonal-fruits', 'Amber Prawns with Seasonal Fruits', 'staples', 140, 'Sweet poached tiger prawns paired with crisp slices of tart apple, cucumber, and a burst of cherry tomato. Anchored by a velvety, aromatic yellow emulsion for a bright, refreshing appetizer.', 'assets/images/meals/12.jpg'),
('creamy-smoked-ham-spaghetti', 'Creamy Smoked Ham Spaghetti', 'staples', 165, 'Al dente spaghetti tossed in a velvety cream reduction with thick-cut smoked ham, sautéed button mushrooms, and seasonal vegetables. Finished with grated aged cheese and dried herbs.', 'assets/images/meals/13.jpg'),
('caramelized-brioche-pain-perdu', 'Caramelized Brioche Pain Perdu', 'drinks-snacks', 120, 'Thick-cut brioche soaked in vanilla custard and pan-seared to a golden, crisp crust with a soft, pudding-like center. Dusted with confectioners'' sugar and served with whipped cream and warm amber syrup.', 'assets/images/meals/14.jpg'),
('rose-espresso', 'Rose Espresso', 'drinks-snacks', 95, 'A layered iced espresso and velvety milk infusion crowned with airy micro-foam and fragrant dried rose petals. Offers subtle floral aromatics balanced by rich roasted coffee notes.', 'assets/images/meals/15.jpg'),
('almond-tofu-brown-sugar-shaved-ice', 'Almond Tofu & Brown Sugar Shaved Ice', 'drinks-snacks', 90, 'Silky, cubed almond jelly resting atop a bed of finely shaved ice drizzled with dark, caramelized brown sugar syrup. A classic, refreshing dessert with delicate nutty sweetness.', 'assets/images/meals/16.jpg'),
('prawn-tori-paitan-ramen', 'Prawn Tori Paitan Ramen', 'staples', 240, 'A rich, golden chicken broth topped with a seared Hokkaido scallop, sweet prawn, and tender chicken slices. Garnished with crisp scallions, finely diced red onion, and a touch of caviar for bright contrast.', 'assets/images/meals/17.jpg'),
('baked-seafood-gratin', 'Baked Seafood Gratin', 'staples', 215, 'Tender pasta and fresh seafood simmered in a rich, herbaceous tomato ragù, crowned with a whole roasted prawn. Bubbling under a golden, melted mozzarella crust for a comforting, savory finish.', 'assets/images/meals/18.jpg'),
('dark-chocolate-burnt-basque-cheesecake', 'Dark Chocolate Burnt Basque Cheesecake', 'drinks-snacks', 135, 'A deeply caramelized, dark cocoa cheesecake baked at high heat to achieve a rustic, smoky exterior and a rich, molten-soft center. Balances bittersweet chocolate intensity with creamy indulgence.', 'assets/images/meals/19.jpg'),
('squid-ink-risotto', 'Squid Ink Risotto', 'staples', 230, 'Creamy Arborio rice infused with briny cuttlefish ink, crowned with a tender, whole pan-seared squid. Accented with charred broccoli florets, sweet cherry tomatoes, and a dusting of aged Parmigiano.', 'assets/images/meals/20.jpg'),
('prawn-bisque-spaghettini', 'Prawn Bisque Spaghettini', 'staples', 245, 'Al dente spaghettini coated in a rich, velvety shellfish reduction, encircled by five sweet, head-on prawns. Tossed with crisp sugar snap peas for a bright, oceanic finish.', 'assets/images/meals/21.jpg'),
('baked-creamy-chicken-risotto', 'Baked Creamy Chicken Risotto', 'staples', 190, 'Tender pasta and savory chunks of chicken folded into a rich béchamel sauce with sautéed mushrooms. Baked beneath a bubbling, golden-brown crust of melted mozzarella and herbs.', 'assets/images/meals/22.jpg'),
('chargrilled-bistecca-alla-fiorentina', 'Chargrilled Bistecca alla Fiorentina', 'staples', 420, 'Thick-cut, bone-in T-bone steak seared over high heat to a smoky crust with a juicy, tender medium-rare center. Accompanied by golden herb-roasted potatoes and flaky sea salt.', 'assets/images/meals/23.jpg'),
('traditional-andean-roasted-cuy', 'Traditional Andean Roasted Cuy', 'staples', 360, 'Whole heritage guinea pig slow-roasted to a crisp, crackling skin with tender, savory meat. Presented in authentic Peruvian style atop a bed of fresh herbs, heirloom potatoes, and rocoto peppers.', 'assets/images/meals/24.jpg'),
('pan-seared-steak-avocado-salad', 'Pan-Seared Steak & Avocado Salad', 'staples', 250, 'Tender beef steak glazed with a glossy, savory pan reduction and snipped chives. Served alongside golden herb-seasoned fries and a crisp garden salad with ripe avocado and heirloom tomato.', 'assets/images/meals/25.jpg');
