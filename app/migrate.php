<?php
// Safe to run repeatedly. Existing accounts, orders, stock and feedback are retained.
require_once __DIR__ . '/db.php';
try {
    $pdo = db();
    $stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='stock'");
    if (!(int)$stmt->fetchColumn()) {
        $pdo->exec('ALTER TABLE products ADD COLUMN stock INT UNSIGNED NOT NULL DEFAULT 5 AFTER available');
    }
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS product_reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_review_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
  INDEX idx_review_product (product_id, created_at),
  INDEX idx_review_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SQL);
    echo "Database schema ready.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Database migration failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
