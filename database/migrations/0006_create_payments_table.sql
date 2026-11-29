-- ============================================================================
-- Migration : 0006_create_payments_table
-- Table     : payments (Maksimal 1 record pembayaran per order)
-- ============================================================================

CREATE TABLE payments (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  payment_code  VARCHAR(20) NOT NULL,
  order_id      BIGINT UNSIGNED NOT NULL,
  method        ENUM('cash','qris') NOT NULL,
  total         INT UNSIGNED NOT NULL,
  amount_paid   INT UNSIGNED NOT NULL,
  change_amount INT UNSIGNED NOT NULL DEFAULT 0,
  status        ENUM('paid','void') NOT NULL DEFAULT 'paid',
  cashier_id    INT UNSIGNED NOT NULL,
  paid_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  voided_at     DATETIME NULL,
  voided_by     INT UNSIGNED NULL,
  void_reason   VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_code (payment_code),
  UNIQUE KEY uq_payments_order (order_id),
  KEY idx_payments_status_paid_at (status, paid_at),
  KEY idx_payments_cashier_status_paid (cashier_id, status, paid_at),
  KEY idx_payments_paid_at (paid_at),
  KEY idx_payments_voided_by (voided_by),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id)
    REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_payments_cashier FOREIGN KEY (cashier_id)
    REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_payments_voided_by FOREIGN KEY (voided_by)
    REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT chk_payments_total CHECK (total >= 0),
  CONSTRAINT chk_payments_amount_paid CHECK (amount_paid >= 0),
  CONSTRAINT chk_payments_change_amount CHECK (change_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
