-- ============================================================================
-- alter_voidpo_voidmode.sql
-- Menambah penanda mode Void PO:
--   N = Void Permanen (PP tidak dilanjutkan)
--   O = Diajukan "PP Outstanding" (menunggu approval)
--   A = Disetujui (qtypo PP sudah dirilis)
--   R = Ditolak (PP tidak outstanding, PO tetap void)
-- Jalankan sekali sebelum fitur dipakai.
-- ============================================================================

ALTER TABLE sc_trx.voidpo
    ADD COLUMN IF NOT EXISTS voidmode char(1) DEFAULT 'N';

-- pastikan hanya nilai yang dikenal
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
         WHERE conname = 'voidpo_voidmode_chk'
    ) THEN
        ALTER TABLE sc_trx.voidpo
            ADD CONSTRAINT voidpo_voidmode_chk
            CHECK (voidmode IN ('N','O','A','R'));
    END IF;
END $$;

-- data lama otomatis 'N'
UPDATE sc_trx.voidpo SET voidmode = 'N' WHERE voidmode IS NULL;
