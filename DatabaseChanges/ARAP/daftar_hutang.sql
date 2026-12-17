/*
===============================================================================
JSYS ERP - ACCOUNT PAYABLE / HUTANG SUPPLIER
PostgreSQL 18 | Schema: sc_trx

KOMPONEN:
  1. sc_trx.ap_hd          : hutang per LPB / GRNREC
  2. sc_trx.ap_allocation  : alokasi pembayaran dari satu baris detail PKB ke LPB
  3. sc_trx.v_ap_outstanding : saldo dan aging hutang
  4. sc_trx.sp_ap_sync_lpb() : sinkronisasi seluruh histori GRNREC

PEMAKAIAN SAAT HALAMAN HUTANG DIBUKA:
  CALL sc_trx.sp_ap_sync_lpb();
  SELECT * FROM sc_trx.v_ap_outstanding ORDER BY docdate, source_docno;

CATATAN:
- AP tidak membuat jurnal dan tidak membuat transaksi kas/bank.
- PKB tetap menjadi sumber transaksi pembayaran/jurnal.
- Satu baris detail PKB dialokasikan ke maksimal satu LPB.
  Jika satu PKB membayar beberapa LPB, buat beberapa baris detail PKB.
- pkb_detail_id mengacu secara logis ke sc_trx.pengeluarankb_dtl.idurut.
  FK fisik sengaja tidak dipasang agar instalasi AP tidak gagal bila
  modul/tabel PKB belum tersedia saat script dijalankan.
- Status alokasi A=aktif, V=void. Saat PKB dibatalkan, alokasi terkait
  wajib diubah menjadi V melalui proses pembatalan PKB.
- Prosedur menarik seluruh histori GRNREC, bukan hanya bulan berjalan.
- Asumsi nilai sumber: SUM(transaction_dt.total) per docno merupakan nilai
  hutang LPB. WAJIB validasi apakah total adalah nilai per baris atau
  nilai header yang berulang sebelum digunakan di production.
- Jatuh tempo awal default 30 hari setelah tanggal LPB; dapat diedit modul.
===============================================================================
*/

BEGIN;

CREATE SCHEMA IF NOT EXISTS sc_trx;

/* ---------------------------------------------------------------------------
   1. HEADER HUTANG PER LPB
--------------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS sc_trx.ap_hd
(
    ap_uniqueid       VARCHAR(32) PRIMARY KEY
                      DEFAULT MD5(GEN_RANDOM_UUID()::TEXT),

    source_doctype    VARCHAR(20) NOT NULL DEFAULT 'GRNREC',
    source_docno      VARCHAR(50) NOT NULL,

    kdsupplier        VARCHAR(30) NOT NULL,
    nsupplier         VARCHAR(250),

    docdate           DATE NOT NULL,
    duedate           DATE NOT NULL,

    currcode          VARCHAR(10) NOT NULL DEFAULT 'IDR',
    kurs              NUMERIC(18,6) NOT NULL DEFAULT 1,

    nilai_hutang      NUMERIC(18,2) NOT NULL DEFAULT 0,

    remarks           TEXT,

    -- A = Active, V = Void
    status            CHAR(1) NOT NULL DEFAULT 'A',

    inputby           VARCHAR(50),
    inputdate         TIMESTAMP WITHOUT TIME ZONE NOT NULL
                      DEFAULT CURRENT_TIMESTAMP,
    updateby          VARCHAR(50),
    updatedate        TIMESTAMP WITHOUT TIME ZONE,

    CONSTRAINT ck_ap_hd_nilai CHECK (nilai_hutang >= 0),
    CONSTRAINT ck_ap_hd_kurs CHECK (kurs > 0),
    CONSTRAINT ck_ap_hd_status CHECK (status IN ('A','V')),
    CONSTRAINT ck_ap_hd_duedate CHECK (duedate >= docdate),
    CONSTRAINT uq_ap_hd_source UNIQUE (source_doctype, source_docno)
);

COMMENT ON TABLE sc_trx.ap_hd IS
'Hutang supplier per LPB/GRNREC. Tidak membentuk jurnal atau transaksi kas/bank.';

CREATE INDEX IF NOT EXISTS idx_ap_hd_supplier
    ON sc_trx.ap_hd (kdsupplier);

CREATE INDEX IF NOT EXISTS idx_ap_hd_docdate
    ON sc_trx.ap_hd (docdate);

CREATE INDEX IF NOT EXISTS idx_ap_hd_duedate
    ON sc_trx.ap_hd (duedate);

CREATE INDEX IF NOT EXISTS idx_ap_hd_status
    ON sc_trx.ap_hd (status);

CREATE INDEX IF NOT EXISTS idx_ap_hd_supplier_due
    ON sc_trx.ap_hd (kdsupplier, duedate);


/* ---------------------------------------------------------------------------
   2. ALOKASI PEMBAYARAN PKB KE LPB
   pkb_detail_id = sc_trx.pengeluarankb_dtl.idurut
   Satu detail PKB hanya boleh menunjuk ke satu LPB.
--------------------------------------------------------------------------- */
CREATE TABLE IF NOT EXISTS sc_trx.ap_allocation
(
    allocation_uniqueid VARCHAR(32) PRIMARY KEY
                         DEFAULT MD5(GEN_RANDOM_UUID()::TEXT),

    ap_uniqueid         VARCHAR(32) NOT NULL,

    pkb_docno           VARCHAR(30) NOT NULL,
    pkb_detail_id       INTEGER NOT NULL,

    payment_date        DATE NOT NULL,
    nilai_alokasi       NUMERIC(18,2) NOT NULL,

    remarks             TEXT,

    -- A = Active, V = Void
    status              CHAR(1) NOT NULL DEFAULT 'A',

    inputby             VARCHAR(50),
    inputdate           TIMESTAMP WITHOUT TIME ZONE NOT NULL
                        DEFAULT CURRENT_TIMESTAMP,
    updateby            VARCHAR(50),
    updatedate          TIMESTAMP WITHOUT TIME ZONE,

    CONSTRAINT fk_ap_allocation_hd
        FOREIGN KEY (ap_uniqueid)
        REFERENCES sc_trx.ap_hd (ap_uniqueid),

    CONSTRAINT ck_ap_allocation_nilai CHECK (nilai_alokasi > 0),
    CONSTRAINT ck_ap_allocation_status CHECK (status IN ('A','V')),

    CONSTRAINT uq_ap_allocation_pkb_detail UNIQUE (pkb_detail_id)
);

COMMENT ON TABLE sc_trx.ap_allocation IS
'Alokasi nilai pembayaran dari satu baris detail PKB ke satu LPB. Tidak membuat jurnal.';

CREATE INDEX IF NOT EXISTS idx_ap_allocation_ap
    ON sc_trx.ap_allocation (ap_uniqueid);

CREATE INDEX IF NOT EXISTS idx_ap_allocation_pkb_docno
    ON sc_trx.ap_allocation (pkb_docno);

CREATE INDEX IF NOT EXISTS idx_ap_allocation_payment_date
    ON sc_trx.ap_allocation (payment_date);

CREATE INDEX IF NOT EXISTS idx_ap_allocation_status
    ON sc_trx.ap_allocation (status);


/* ---------------------------------------------------------------------------
   3. VALIDASI ALOKASI
   Mencegah total alokasi aktif melebihi nilai hutang LPB.
   Lock baris AP untuk mencegah dua user mengalokasikan bersamaan.
--------------------------------------------------------------------------- */
CREATE OR REPLACE FUNCTION sc_trx.fn_ap_validate_allocation()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $function$
DECLARE
    v_nilai_hutang NUMERIC(18,2);
    v_total_lain   NUMERIC(18,2);
BEGIN
    IF NEW.status <> 'A' THEN
        RETURN NEW;
    END IF;

    SELECT h.nilai_hutang
      INTO v_nilai_hutang
      FROM sc_trx.ap_hd h
     WHERE h.ap_uniqueid = NEW.ap_uniqueid
       AND h.status = 'A'
     FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION
            'Hutang LPB tidak ditemukan atau sudah VOID. AP ID: %',
            NEW.ap_uniqueid;
    END IF;

    SELECT COALESCE(SUM(a.nilai_alokasi), 0)
      INTO v_total_lain
      FROM sc_trx.ap_allocation a
     WHERE a.ap_uniqueid = NEW.ap_uniqueid
       AND a.status = 'A'
       AND a.allocation_uniqueid <> COALESCE(NEW.allocation_uniqueid, '');

    IF v_total_lain + NEW.nilai_alokasi > v_nilai_hutang THEN
        RAISE EXCEPTION
            'Alokasi melebihi hutang LPB. Hutang: %, Alokasi sebelumnya: %, Alokasi baru: %',
            v_nilai_hutang, v_total_lain, NEW.nilai_alokasi;
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tr_ap_validate_allocation
    ON sc_trx.ap_allocation;

CREATE TRIGGER tr_ap_validate_allocation
BEFORE INSERT OR UPDATE OF ap_uniqueid, nilai_alokasi, status
ON sc_trx.ap_allocation
FOR EACH ROW
EXECUTE FUNCTION sc_trx.fn_ap_validate_allocation();


/* ---------------------------------------------------------------------------
   4. VIEW OUTSTANDING HUTANG
--------------------------------------------------------------------------- */
CREATE OR REPLACE VIEW sc_trx.v_ap_outstanding AS
SELECT
    h.ap_uniqueid,
    h.source_doctype,
    h.source_docno,
    h.kdsupplier,
    h.nsupplier,
    h.docdate,
    h.duedate,
    h.currcode,
    h.kurs,
    h.nilai_hutang,

    COALESCE(p.total_bayar, 0)::NUMERIC(18,2) AS total_bayar,

    (h.nilai_hutang - COALESCE(p.total_bayar, 0))
        ::NUMERIC(18,2) AS outstanding,

    GREATEST(CURRENT_DATE - h.duedate, 0) AS aging_days,

    CASE
        WHEN h.status = 'V' THEN 'VOID'
        WHEN h.nilai_hutang - COALESCE(p.total_bayar, 0) <= 0 THEN 'PAID'
        WHEN CURRENT_DATE > h.duedate THEN 'OVERDUE'
        WHEN COALESCE(p.total_bayar, 0) > 0 THEN 'PARTIAL'
        ELSE 'OPEN'
    END AS payment_status

FROM sc_trx.ap_hd h
LEFT JOIN
(
    SELECT
        ap_uniqueid,
        SUM(nilai_alokasi) AS total_bayar
    FROM sc_trx.ap_allocation
    WHERE status = 'A'
    GROUP BY ap_uniqueid
) p ON p.ap_uniqueid = h.ap_uniqueid
WHERE h.status = 'A';


/* ---------------------------------------------------------------------------
   5. PROCEDURE SINKRONISASI SELURUH HISTORI LPB / GRNREC

   Perilaku:
   - LPB belum ada: INSERT ke ap_hd.
   - LPB sudah ada: update data sumber dan nilai_hutang.
   - duedate tidak ditimpa saat update agar perubahan manual tetap tersimpan.
   - Jika nilai sumber lebih kecil dari total alokasi aktif, update nilai
     hutang untuk LPB tersebut ditolak dan diberi WARNING.
   - Tidak membuat jurnal / transaksi kas-bank.
--------------------------------------------------------------------------- */
CREATE OR REPLACE PROCEDURE sc_trx.sp_ap_sync_lpb()
LANGUAGE plpgsql
AS $procedure$
DECLARE
    v_tgl_awal DATE;
    v_tgl_akhir DATE;
    v_affected INTEGER := 0;
    v_blocked INTEGER := 0;
BEGIN
    -- Mencegah dua proses sinkronisasi berjalan bersamaan.
    PERFORM pg_advisory_xact_lock(
        HASHtext('sc_trx.sp_ap_sync_lpb')::BIGINT
    );

    INSERT INTO sc_trx.ap_hd AS target
    (
        ap_uniqueid,
        source_doctype,
        source_docno,
        kdsupplier,
        nsupplier,
        docdate,
        duedate,
        currcode,
        kurs,
        nilai_hutang,
        remarks,
        status,
        inputby,
        inputdate
    )
    SELECT
        MD5('GRNREC|' || BTRIM(t.docno)),
        'GRNREC',
        BTRIM(t.docno),
        MAX(BTRIM(t.kdsupplier)),
        MAX(NULLIF(BTRIM(t.nsupplier), '')),
        MIN(t.docdate)::DATE,
        MIN(t.docdate)::DATE + 30,
        COALESCE(MAX(NULLIF(BTRIM(t.currcode), '')), 'IDR'),
        COALESCE(MAX(t.kurs), 1),
        SUM(COALESCE(t.total, 0))::NUMERIC(18,2),
        'AUTO SYNC FROM GRNREC',
        'A',
        'SYSTEM',
        CURRENT_TIMESTAMP
    FROM sc_trx.transaction_dt t
    WHERE t.journal_type = 'GRNREC'
      AND t.accounting_effect = 'YES'
      AND NULLIF(BTRIM(t.docno), '') IS NOT NULL
      AND NULLIF(BTRIM(t.kdsupplier), '') IS NOT NULL
    GROUP BY BTRIM(t.docno)
    HAVING SUM(COALESCE(t.total, 0)) > 0

    ON CONFLICT (source_doctype, source_docno)
    DO UPDATE
       SET kdsupplier   = EXCLUDED.kdsupplier,
           nsupplier    = EXCLUDED.nsupplier,
           docdate      = EXCLUDED.docdate,
           currcode     = EXCLUDED.currcode,
           kurs         = EXCLUDED.kurs,
           nilai_hutang = EXCLUDED.nilai_hutang,
           updatedate   = CURRENT_TIMESTAMP,
           updateby     = 'SYSTEM'
     WHERE target.status = 'A'
       AND target.nilai_hutang IS DISTINCT FROM EXCLUDED.nilai_hutang
       AND EXCLUDED.nilai_hutang >= COALESCE(
            (
                SELECT SUM(a.nilai_alokasi)
                FROM sc_trx.ap_allocation a
                WHERE a.ap_uniqueid = target.ap_uniqueid
                  AND a.status = 'A'
            ),
            0
       );

    GET DIAGNOSTICS v_affected = ROW_COUNT;

    SELECT COUNT(*)
      INTO v_blocked
      FROM
      (
          SELECT
              BTRIM(t.docno) AS docno,
              SUM(COALESCE(t.total, 0))::NUMERIC(18,2) AS nilai_baru
          FROM sc_trx.transaction_dt t
          WHERE t.journal_type = 'GRNREC'
            AND t.accounting_effect = 'YES'
            AND NULLIF(BTRIM(t.docno), '') IS NOT NULL
            AND NULLIF(BTRIM(t.kdsupplier), '') IS NOT NULL
          GROUP BY BTRIM(t.docno)
      ) s
      JOIN sc_trx.ap_hd h
        ON h.source_doctype = 'GRNREC'
       AND h.source_docno = s.docno
      WHERE h.status = 'A'
        AND s.nilai_baru < COALESCE(
            (
                SELECT SUM(a.nilai_alokasi)
                FROM sc_trx.ap_allocation a
                WHERE a.ap_uniqueid = h.ap_uniqueid
                  AND a.status = 'A'
            ),
            0
        );

    RAISE NOTICE
        'Sinkronisasi AP selesai. Periode sumber: seluruh histori. Insert/update: %. LPB tertahan karena nilai sumber lebih kecil dari alokasi: %.',
        v_affected, v_blocked;

    IF v_blocked > 0 THEN
        RAISE WARNING
            'Ada % LPB yang tidak dapat diperbarui karena nilai hutang sumber lebih kecil dari total alokasi aktif.',
            v_blocked;
    END IF;
END;
$procedure$;


/* ---------------------------------------------------------------------------
   6. QUERY YANG DIPAKAI SAAT HALAMAN HUTANG DIBUKA

   Jalankan CALL dan SELECT dalam koneksi/transaksi yang sama.
--------------------------------------------------------------------------- */
-- CALL sc_trx.sp_ap_sync_lpb();
--
-- SELECT *
-- FROM sc_trx.v_ap_outstanding
-- ORDER BY kdsupplier, docdate, source_docno;


/* ---------------------------------------------------------------------------
   7. DIAGNOSTIK SUMBER - JALANKAN SEBELUM PRODUCTION
   Pastikan transaction_dt.total adalah nilai per baris, bukan total header
   yang berulang pada setiap detail.
--------------------------------------------------------------------------- */
-- SELECT
--     docno,
--     COUNT(*) AS jumlah_baris,
--     COUNT(DISTINCT kdsupplier) AS jumlah_supplier,
--     COUNT(DISTINCT currcode) AS jumlah_mata_uang,
--     SUM(COALESCE(total, 0)) AS sum_total,
--     MAX(COALESCE(total, 0)) AS max_total
-- FROM sc_trx.transaction_dt
-- WHERE journal_type = 'GRNREC'
--   AND accounting_effect = 'YES'
-- GROUP BY docno
-- ORDER BY docno;


/* ---------------------------------------------------------------------------
   8. CONTOH PEMBATALAN ALOKASI SAAT PKB DIBATALKAN

   Panggil dari proses pembatalan PKB setelah memastikan PKB benar-benar
   berstatus batal. Sesuaikan parameter dengan controller/function PKB.
--------------------------------------------------------------------------- */
-- UPDATE sc_trx.ap_allocation
--    SET status = 'V',
--        updateby = 'SYSTEM',
--        updatedate = CURRENT_TIMESTAMP
--  WHERE pkb_docno = 'NOMOR_PKB'
--    AND status = 'A';

COMMIT;
