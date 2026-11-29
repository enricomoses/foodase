-- ============================================================================
-- Migration : 0003_create_menus_table
-- Table     : menus
-- ============================================================================

CREATE TABLE menus (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(100) NOT NULL,
  slug             VARCHAR(140) NOT NULL,
  description      TEXT NULL,
  price            INT UNSIGNED NOT NULL,
  image            VARCHAR(255) NULL,
  badge            VARCHAR(50) NULL COMMENT 'Contoh: Best Seller, Recommended, Signature',
  serving_tag      VARCHAR(30) NOT NULL DEFAULT 'Iced' COMMENT 'Contoh: Iced, Hot, Dish, Snack',
  svg_illustration TEXT NULL,
  is_available     TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at       DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_menus_slug (slug),
  KEY idx_menus_category (category_id),
  KEY idx_menus_cat_active (category_id, deleted_at, is_available),
  KEY idx_menus_active_name (deleted_at, is_available, name),
  CONSTRAINT fk_menus_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_menus_price CHECK (price > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
