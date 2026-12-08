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
  `image_path` VARCHAR(255) NOT NULL DEFAULT 'assets/images/meals/Clam Pasta.jpg',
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

-- Seed 25 menu items (10 original meals + 15 new ocean-themed items)
INSERT INTO `meals` (`slug`, `name`, `category`, `price`, `description`, `image_path`) VALUES
('squid-ink-pasta', 'Squid Ink Pasta', 'staples', 170, 'Rich authentic squid ink linguine tossed with calamari rings, garlic butter, sea salt, and extra virgin olive oil.', 'assets/images/meals/Squid Ink Pasta.jpg'),
('clam-pasta', 'Clam Pasta', 'staples', 150, 'Fresh ocean clams simmered in white wine garlic broth over al dente spaghetti, finished with garden parsley.', 'assets/images/meals/Clam Pasta.jpg'),
('shrimp-pasta', 'Shrimp Pasta', 'staples', 160, 'Tender ocean shrimp pan-seared with cherry tomatoes and tossed in a creamy sun-dried tomato pesto pasta.', 'assets/images/meals/Shrimp Pasta.jpg'),
('salmon-risotto', 'Salmon Risotto', 'staples', 180, 'Slow-cooked Italian arborio rice infused with savory herb broth and topped with a golden seared salmon fillet.', 'assets/images/meals/Salmon Risotto.jpg'),
('octopus-risotto', 'Octopus Risotto', 'staples', 180, 'Tender braised octopus tentacles folded into a creamy saffron risotto with parmesan and lemon zest.', 'assets/images/meals/Octopus Risotto.jpg'),
('clam-risotto', 'Clam Risotto', 'staples', 145, 'Velvety clam broth risotto cooked to perfection with sweet baby clams, melted butter, and fresh herbs.', 'assets/images/meals/Clam Risotto.jpg'),
('lobster-salad', 'Lobster Salad', 'drinks-snacks', 130, 'Chunky succulent lobster meat tossed with crisp garden greens, creamy avocado slices, and honey citrus vinaigrette.', 'assets/images/meals/Lobster Salad.jpg'),
('crab-stick-salad', 'Crab Stick Salad', 'drinks-snacks', 80, 'Shredded snow crab sticks paired with julienned cucumbers, sweet corn kernels, and fragrant roasted sesame dressing.', 'assets/images/meals/Crab Stick Salad.jpg'),
('seafood-chowder', 'Seafood Chowder', 'drinks-snacks', 75, 'Hearty traditional Atlantic chowder loaded with tender clams, white fish fillets, diced potatoes, and cream.', 'assets/images/meals/Seafood Chowder.jpg'),
('honey-lemon-water', 'Honey lemon water', 'drinks-snacks', 40, 'Cold freshly squeezed organic lemon juice lightly sweetened with wildflower honey and garnished with mint leaves.', 'assets/images/meals/Honey lemon water.jpg'),
('garlic-butter-scallop-pasta', 'Garlic Butter Scallop Pasta', 'staples', 195, 'Pan-seared sea scallops tossed with linguine in roasted garlic herb butter and toasted breadcrumbs.', 'assets/images/meals/Clam Pasta.jpg'),
('spicy-tuna-arrabbiata', 'Spicy Tuna Arrabbiata', 'staples', 155, 'Flaked ocean tuna simmered in fiery chili tomato sauce over rigatoni with fresh basil.', 'assets/images/meals/Clam Pasta.jpg'),
('mussel-white-wine-linguine', 'Mussel White Wine Linguine', 'staples', 165, 'Steamed blue mussels bathed in fragrant white wine, shallots, and lemon parsley sauce.', 'assets/images/meals/Clam Pasta.jpg'),
('crab-roe-cream-pasta', 'Crab Roe Cream Pasta', 'staples', 190, 'Silky parmesan cream spaghetti crowned with sweet crab meat and golden tobiko roe.', 'assets/images/meals/Clam Pasta.jpg'),
('teriyaki-salmon-rice-bowl', 'Teriyaki Salmon Rice Bowl', 'staples', 175, 'Glazed grilled Atlantic salmon served over warm steamed jasmine rice with edamame and sesame.', 'assets/images/meals/Clam Pasta.jpg'),
('crispy-cod-tartar-platter', 'Crispy Cod Tartar Platter', 'staples', 185, 'Golden beer-battered cod fillets paired with seasoned potato wedges and house caper tartar sauce.', 'assets/images/meals/Clam Pasta.jpg'),
('lemon-herb-mackerel-bento', 'Lemon Herb Mackerel Bento', 'staples', 150, 'Char-grilled Norwegian mackerel fillet drizzled with fresh lemon juice alongside herb rice and greens.', 'assets/images/meals/Clam Pasta.jpg'),
('truffle-seafood-penne', 'Truffle Seafood Penne', 'staples', 185, 'Penne pasta folded into black truffle cream sauce with baby shrimp, mushrooms, and aged parmesan.', 'assets/images/meals/Clam Pasta.jpg'),
('pesto-prawn-risotto', 'Pesto Prawn Risotto', 'staples', 175, 'Vibrant basil pesto arborio rice topped with grilled tiger prawns and toasted pine nuts.', 'assets/images/meals/Clam Pasta.jpg'),
('crispy-calamari-rings', 'Crispy Calamari Rings', 'drinks-snacks', 95, 'Lightly breaded squid rings fried crisp and served with zesty paprika aioli and lemon wedges.', 'assets/images/meals/Clam Pasta.jpg'),
('shrimp-garlic-toast', 'Shrimp Garlic Toast', 'drinks-snacks', 85, 'Toasted sourdough slices topped with minced shrimp paste, garlic butter, and melted mozzarella.', 'assets/images/meals/Clam Pasta.jpg'),
('sea-salt-kelp-fries', 'Sea Salt Kelp Fries', 'drinks-snacks', 65, 'Shoestring potato fries dusted with roasted nori seaweed flakes and flaky sea salt.', 'assets/images/meals/Clam Pasta.jpg'),
('crab-sweet-corn-soup', 'Crab Sweet Corn Soup', 'drinks-snacks', 70, 'Comforting velvety corn potage enriched with shredded crab meat and cracked black pepper.', 'assets/images/meals/Clam Pasta.jpg'),
('ocean-blue-citrus-soda', 'Ocean Blue Citrus Soda', 'drinks-snacks', 55, 'Sparkling soda layered with blue curacao syrup, yuzu juice, and crushed ice for late-night study fuel.', 'assets/images/meals/Clam Pasta.jpg'),
('iced-peach-oolong-tea', 'Iced Peach Oolong Tea', 'drinks-snacks', 50, 'Cold-brewed roasted oolong tea infused with sweet white peach puree and fresh mint.', 'assets/images/meals/Clam Pasta.jpg');
