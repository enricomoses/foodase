-- ============================================================================
-- Migration : 0005_create_order_details_table
-- Table     : order_details (Snapshot nama & harga menu saat transaksi)
-- ============================================================================

CREATE TABLE order_details (
  id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id  BIGINT UNSIGNED NOT NULL,
  menu_id   INT UNSIGNED NOT NULL,
  menu_name VARCHAR(100) NOT NULL,
  price     INT UNSIGNED NOT NULL,
  qty       SMALLINT UNSIGNED NOT NULL,
  subtotal  INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_details_order (order_id),
  KEY idx_details_menu (menu_id),
  CONSTRAINT fk_details_order FOREIGN KEY (order_id)
    REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_details_menu FOREIGN KEY (menu_id)
    REFERENCES menus (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_details_price CHECK (price >= 0),
  CONSTRAINT chk_details_qty CHECK (qty >= 1),
  CONSTRAINT chk_details_subtotal CHECK (subtotal >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
