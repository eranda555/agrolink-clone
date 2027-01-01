USE agrolink;

-- Store review context separately from the product's publication state.
CREATE TABLE IF NOT EXISTS listing_reports (
    report_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    reason VARCHAR(500) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL,
    resolved_by INT UNSIGNED NULL,
    INDEX (product_id,resolved_at),
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    FOREIGN KEY (resolved_by) REFERENCES users(user_id)
) ENGINE=InnoDB;
