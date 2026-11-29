-- ============================================================================
-- Migration: 0002_add_order_pricing_columns
-- Purpose  : Menyimpan snapshot subtotal, service_fee, dan tax (PPN 10%) pada
--            tabel orders sesuai standar industri F&B Indonesia (Tax on Service)
--            dan BR-11 agar data historis tidak berubah bila tarif diubah.
-- ============================================================================

ALTER TABLE orders
  ADD COLUMN subtotal    INT UNSIGNED NOT NULL DEFAULT 0 AFTER payment_status,
  ADD COLUMN service_fee INT UNSIGNED NOT NULL DEFAULT 0 AFTER subtotal,
  ADD COLUMN tax         INT UNSIGNED NOT NULL DEFAULT 0 AFTER service_fee,
  ADD CONSTRAINT chk_orders_subtotal    CHECK (subtotal >= 0),
  ADD CONSTRAINT chk_orders_service_fee CHECK (service_fee >= 0),
  ADD CONSTRAINT chk_orders_tax         CHECK (tax >= 0);

-- Backfill pesanan lama agar subtotal selaras dengan total historis
UPDATE orders
SET subtotal = total
WHERE subtotal = 0 AND total > 0;
