-- ============================================================================
-- Migration : 0004_create_orders_table
-- Table     : orders (termasuk snapshot subtotal, service_fee, dan tax / BR-11)
-- ============================================================================

CREATE TABLE orders (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_code     VARCHAR(20) NOT NULL,
  customer_name  VARCHAR(50) NOT NULL,
  order_type     ENUM('dine_in','takeaway') NOT NULL,
  table_number   TINYINT UNSIGNED NULL,
  notes          VARCHAR(255) NULL,
  source         ENUM('online','cashier') NOT NULL DEFAULT 'online',
  status         ENUM('pending','processing','ready','completed','cancelled') NOT NULL DEFAULT 'pending',
  payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  subtotal       INT UNSIGNED NOT NULL DEFAULT 0,
  service_fee    INT UNSIGNED NOT NULL DEFAULT 0,
  tax            INT UNSIGNED NOT NULL DEFAULT 0,
  total          INT UNSIGNED NOT NULL DEFAULT 0,
  cancel_reason  VARCHAR(255) NULL,
  cancelled_by   INT UNSIGNED NULL,
  created_by     INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_code (order_code),
  KEY idx_orders_status_created (status, created_at),
  KEY idx_orders_pay_status_created (payment_status, status, created_at),
  KEY idx_orders_created_at (created_at),
  KEY idx_orders_created_by (created_by),
  KEY idx_orders_cancelled_by (cancelled_by),
  CONSTRAINT fk_orders_cancelled_by FOREIGN KEY (cancelled_by)
    REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_orders_created_by FOREIGN KEY (created_by)
    REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT chk_orders_subtotal CHECK (subtotal >= 0),
  CONSTRAINT chk_orders_service_fee CHECK (service_fee >= 0),
  CONSTRAINT chk_orders_tax CHECK (tax >= 0),
  CONSTRAINT chk_orders_total CHECK (total >= 0),
  CONSTRAINT chk_orders_table_number CHECK (table_number IS NULL OR table_number >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
