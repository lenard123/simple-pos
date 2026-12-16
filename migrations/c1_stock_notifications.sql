-- C1 - M2: Manage Stock Notifications + Send Low Stock Alert
-- Run this migration on an existing `simple-pos` database to apply C1 schema changes.

ALTER TABLE `products`
  ADD COLUMN `min_stock_level` int(11) NOT NULL DEFAULT 5 AFTER `quantity`;

CREATE TABLE IF NOT EXISTS `stock_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `current_quantity` int(11) NOT NULL,
  `min_stock_level` int(11) NOT NULL,
  `severity` varchar(20) NOT NULL DEFAULT 'LOW_STOCK',
  `status` varchar(20) NOT NULL DEFAULT 'UNREAD',
  `message` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `order_id` (`order_id`),
  KEY `status` (`status`),
  CONSTRAINT `stock_notifications_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `stock_notifications_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
