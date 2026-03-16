-- Create quick_products table for Quick Add shortcuts
CREATE TABLE IF NOT EXISTS `quick_products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category` VARCHAR(100) NOT NULL,
    `type` VARCHAR(100) NOT NULL,
    `subtype` VARCHAR(100) DEFAULT '',
    `quantity` INT NOT NULL DEFAULT 1,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `label` VARCHAR(150) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed with the 3 existing popular products
INSERT INTO `quick_products` (`category`, `type`, `subtype`, `quantity`, `price`, `label`) VALUES
('Photo', 'Passport', 'CD', 4, 15.00, 'Passport CD — RM15'),
('Photo', 'Passport', 'No CD', 4, 13.00, 'Passport No CD — RM13'),
('Photo', 'Passport', 'Print with CD/Softcopy', 4, 8.00, 'Passport Print+CD — RM8');
