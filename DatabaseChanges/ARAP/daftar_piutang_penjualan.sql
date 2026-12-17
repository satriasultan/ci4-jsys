/*
JSYS ERP - TABEL PIUTANG PENJUALAN (AR)
PostgreSQL 18 | Schema sc_trx

Satu baris ar_hd = satu invoice penjualan.
Pembayaran masuk melalui modul Penerimaan Kas/Bank.
AP/AR tidak membuat transaksi kas/bank atau jurnal.
FK ke tabel sumber penerimaan sengaja belum dipasang karena struktur
modul Penerimaan Kas/Bank belum diberikan.
*/

BEGIN;
CREATE SCHEMA IF NOT EXISTS sc_trx;

/* 1. HEADER PIUTANG PER INVOICE */
CREATE TABLE IF NOT EXISTS sc_trx.ar_hd
(
    ar_uniqueid       VARCHAR(32) PRIMARY KEY
                      DEFAULT MD5(GEN_RANDOM_UUID()::TEXT),
    source_doctype    VARCHAR(30) NOT NULL,
    source_docno      VARCHAR(50) NOT NULL,
    cabang            VARCHAR(20),
    kdcustomer        VARCHAR(30) NOT NULL,
    ncustomer         VARCHAR(250),
    alamatcustomer    TEXT,
    docdate           DATE NOT NULL,
    duedate           DATE NOT NULL,
    currcode          VARCHAR(10) NOT NULL DEFAULT 'IDR',
    kurs              NUMERIC(18,6) NOT NULL DEFAULT 1,
    nilai_piutang     NUMERIC(18,2) NOT NULL DEFAULT 0,
    remarks           TEXT,
    status            CHAR(1) NOT NULL DEFAULT 'A', -- A=Active, V=Void
    inputby           VARCHAR(50),
    inputdate         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updateby          VARCHAR(50),
    updatedate        TIMESTAMP WITHOUT TIME ZONE,

    CONSTRAINT ck_ar_hd_nilai CHECK (nilai_piutang >= 0),
    CONSTRAINT ck_ar_hd_kurs CHECK (kurs > 0),
    CONSTRAINT ck_ar_hd_status CHECK (status IN ('A','V')),
    CONSTRAINT ck_ar_hd_duedate CHECK (duedate >= docdate),
    CONSTRAINT uq_ar_hd_source UNIQUE (source_doctype, source_docno)
);

COMMENT ON TABLE sc_trx.ar_hd IS
'Piutang customer per invoice penjualan. Tidak membentuk jurnal atau transaksi penerimaan.';

CREATE INDEX IF NOT EXISTS idx_ar_hd_customer ON sc_trx.ar_hd (kdcustomer);
CREATE INDEX IF NOT EXISTS idx_ar_hd_docdate ON sc_trx.ar_hd (docdate);
CREATE INDEX IF NOT EXISTS idx_ar_hd_duedate ON sc_trx.ar_hd (duedate);
CREATE INDEX IF NOT EXISTS idx_ar_hd_status ON sc_trx.ar_hd (status);
CREATE INDEX IF NOT EXISTS idx_ar_hd_customer_due ON sc_trx.ar_hd (kdcustomer, duedate);


/* 2. ALOKASI PENERIMAAN KAS/BANK KE INVOICE
   Satu detail penerimaan dialokasikan ke satu invoice.
   Satu dokumen penerimaan dapat memiliki banyak detail untuk invoice berbeda.
*/
CREATE TABLE IF NOT EXISTS sc_trx.ar_allocation
(
    allocation_uniqueid VARCHAR(32) PRIMARY KEY
                         DEFAULT MD5(GEN_RANDOM_UUID()::TEXT),
    ar_uniqueid         VARCHAR(32) NOT NULL,
    receipt_docno       VARCHAR(30) NOT NULL,
    receipt_detail_id   INTEGER NOT NULL,
    payment_date        DATE NOT NULL,
    nilai_alokasi       NUMERIC(18,2) NOT NULL,
    remarks             TEXT,
    status              CHAR(1) NOT NULL DEFAULT 'A', -- A=Active, V=Void
    inputby             VARCHAR(50),
    inputdate           TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updateby            VARCHAR(50),
    updatedate          TIMESTAMP WITHOUT TIME ZONE,

    CONSTRAINT fk_ar_allocation_hd FOREIGN KEY (ar_uniqueid)
        REFERENCES sc_trx.ar_hd (ar_uniqueid),
    CONSTRAINT ck_ar_allocation_nilai CHECK (nilai_alokasi > 0),
    CONSTRAINT ck_ar_allocation_status CHECK (status IN ('A','V')),
    CONSTRAINT uq_ar_allocation_receipt_detail UNIQUE (receipt_detail_id)
);

COMMENT ON TABLE sc_trx.ar_allocation IS
'Alokasi penerimaan kas/bank ke invoice penjualan. Tidak membuat jurnal atau transaksi penerimaan.';

CREATE INDEX IF NOT EXISTS idx_ar_allocation_ar ON sc_trx.ar_allocation (ar_uniqueid);
CREATE INDEX IF NOT EXISTS idx_ar_allocation_receipt ON sc_trx.ar_allocation (receipt_docno);
CREATE INDEX IF NOT EXISTS idx_ar_allocation_payment_date ON sc_trx.ar_allocation (payment_date);
CREATE INDEX IF NOT EXISTS idx_ar_allocation_status ON sc_trx.ar_allocation (status);


/* 3. VALIDASI AGAR ALOKASI TIDAK MELEBIHI PIUTANG */
CREATE OR REPLACE FUNCTION sc_trx.fn_ar_validate_allocation()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $function$
DECLARE
    v_nilai_piutang NUMERIC(18,2);
    v_total_lain NUMERIC(18,2);
BEGIN
    IF NEW.status <> 'A' THEN
        RETURN NEW;
    END IF;

    SELECT h.nilai_piutang
      INTO v_nilai_piutang
      FROM sc_trx.ar_hd h
     WHERE h.ar_uniqueid = NEW.ar_uniqueid
       AND h.status = 'A'
     FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Invoice tidak ditemukan atau sudah VOID. AR ID: %',
            NEW.ar_uniqueid;
    END IF;

    SELECT COALESCE(SUM(a.nilai_alokasi), 0)
      INTO v_total_lain
      FROM sc_trx.ar_allocation a
     WHERE a.ar_uniqueid = NEW.ar_uniqueid
       AND a.status = 'A'
       AND a.allocation_uniqueid <>
           COALESCE(NEW.allocation_uniqueid, '');

    IF v_total_lain + NEW.nilai_alokasi > v_nilai_piutang THEN
        RAISE EXCEPTION
            'Alokasi melebihi piutang. Piutang: %, Alokasi sebelumnya: %, Alokasi baru: %',
            v_nilai_piutang, v_total_lain, NEW.nilai_alokasi;
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tr_ar_validate_allocation ON sc_trx.ar_allocation;
CREATE TRIGGER tr_ar_validate_allocation
BEFORE INSERT OR UPDATE OF ar_uniqueid, nilai_alokasi, status
ON sc_trx.ar_allocation
FOR EACH ROW EXECUTE FUNCTION sc_trx.fn_ar_validate_allocation();


/* 4. VIEW OUTSTANDING DAN AGING PER INVOICE */
CREATE OR REPLACE VIEW sc_trx.v_ar_outstanding AS
SELECT
    h.ar_uniqueid,
    h.source_doctype,
    h.source_docno,
    h.cabang,
    h.kdcustomer,
    h.ncustomer,
    h.alamatcustomer,
    h.docdate,
    h.duedate,
    h.currcode,
    h.kurs,
    h.nilai_piutang,
    COALESCE(p.total_bayar, 0)::NUMERIC(18,2) AS total_bayar,
    (h.nilai_piutang - COALESCE(p.total_bayar, 0))::NUMERIC(18,2) AS outstanding,
    GREATEST(CURRENT_DATE - h.duedate, 0) AS aging_days,
    CASE
        WHEN h.nilai_piutang - COALESCE(p.total_bayar, 0) <= 0 THEN 'PAID'
        WHEN CURRENT_DATE > h.duedate THEN 'OVERDUE'
        WHEN COALESCE(p.total_bayar, 0) > 0 THEN 'PARTIAL'
        ELSE 'OPEN'
    END AS payment_status
FROM sc_trx.ar_hd h
LEFT JOIN (
    SELECT ar_uniqueid, SUM(nilai_alokasi) AS total_bayar
    FROM sc_trx.ar_allocation
    WHERE status = 'A'
    GROUP BY ar_uniqueid
) p ON p.ar_uniqueid = h.ar_uniqueid
WHERE h.status = 'A';


/* 5. VIEW REKAP PIUTANG PER CUSTOMER DAN MATA UANG */
CREATE OR REPLACE VIEW sc_trx.v_ar_customer_outstanding AS
SELECT
    kdcustomer,
    MAX(ncustomer) AS ncustomer,
    currcode,
    COUNT(*) AS jumlah_invoice,
    SUM(nilai_piutang)::NUMERIC(18,2) AS total_piutang,
    SUM(total_bayar)::NUMERIC(18,2) AS total_bayar,
    SUM(outstanding)::NUMERIC(18,2) AS outstanding,
    SUM(CASE WHEN payment_status = 'OVERDUE'
             THEN outstanding ELSE 0 END)::NUMERIC(18,2) AS overdue
FROM sc_trx.v_ar_outstanding
GROUP BY kdcustomer, currcode;


/* 6. CONTOH QUERY MODUL */
-- Detail invoice:
-- SELECT * FROM sc_trx.v_ar_outstanding
-- ORDER BY kdcustomer, docdate, source_docno;

-- Rekap customer:
-- SELECT * FROM sc_trx.v_ar_customer_outstanding
-- ORDER BY kdcustomer, currcode;

-- Riwayat alokasi:
-- SELECT a.receipt_docno, a.payment_date, a.nilai_alokasi, a.status,
--        h.source_docno AS invoice_no, h.kdcustomer, h.ncustomer
-- FROM sc_trx.ar_allocation a
-- JOIN sc_trx.ar_hd h ON h.ar_uniqueid = a.ar_uniqueid
-- ORDER BY a.payment_date DESC;

-- Pembatalan dokumen penerimaan setelah dokumen sumber benar-benar batal:
-- UPDATE sc_trx.ar_allocation
-- SET status='V', updateby='SYSTEM', updatedate=CURRENT_TIMESTAMP
-- WHERE receipt_docno='NOMOR_PENERIMAAN' AND status='A';

COMMIT;



/*
===============================================================================
JSYS ERP - SYNC PIUTANG CUSTOMER DARI PENJUALAN
PostgreSQL 18 | Source: sc_trx.penjualan | Target: sc_trx.ar_hd

Sumber yang digunakan berdasarkan struktur PJO:
- Header       : sc_trx.penjualan
- Nomor        : docno
- Tanggal      : docdate
- Customer     : kdcustomer, nmcustomer, alamatcustomer
- Cabang       : cabang
- Tempo        : jthtempo (diasumsikan jumlah hari)
- Currency     : currcode, kurs
- Nilai AR     : total (nilai total invoice termasuk pajak)
- Status aktif : F / P
- Status batal : C

Catatan:
1. Satu invoice penjualan = satu baris sc_trx.ar_hd.
2. source_doctype di AR menggunakan 'PENJUALAN'.
3. Script ini hanya sync subledger AR. Tidak membuat jurnal,
   transaction_dt, transaction_hd, penerimaan kas/bank, atau dokumen penjualan.
4. Invoice status E (sedang diedit) tidak di-sync dan tidak otomatis di-void.
5. Invoice status C akan di-void jika belum memiliki alokasi penerimaan aktif.
6. Jika nilai invoice turun di bawah total alokasi aktif, proses dihentikan.
7. Jalankan fungsi dari menu/tombol Sync Piutang atau scheduler.
===============================================================================
*/

BEGIN;

CREATE OR REPLACE FUNCTION sc_trx.fn_ar_sync_penjualan(
    p_docno TEXT DEFAULT NULL
)
RETURNS TABLE (
    jumlah_sync INTEGER,
    jumlah_void INTEGER
)
LANGUAGE plpgsql
AS $function$
DECLARE
    v_sync INTEGER := 0;
    v_void INTEGER := 0;
    v_bad TEXT;
BEGIN
    -- Hindari dua proses sync berjalan bersamaan.
    PERFORM pg_advisory_xact_lock(
        hashtextextended('sc_trx.fn_ar_sync_penjualan', 0)
    );

    IF to_regclass('sc_trx.penjualan') IS NULL THEN
        RAISE EXCEPTION 'Tabel sc_trx.penjualan tidak ditemukan';
    END IF;

    IF to_regclass('sc_trx.ar_hd') IS NULL THEN
        RAISE EXCEPTION 'Tabel sc_trx.ar_hd tidak ditemukan. Install tabel AR terlebih dahulu.';
    END IF;

    /*
      VALIDASI SUMBER INVOICE FINAL:
      - docno/customer/tanggal harus ada
      - kurs harus positif
      - total tidak boleh negatif
      - jatuh tempo tidak boleh sebelum tanggal invoice
    */
    SELECT BTRIM(p.docno)
      INTO v_bad
      FROM sc_trx.penjualan p
     WHERE (p_docno IS NULL OR BTRIM(p.docno) = BTRIM(p_docno))
       AND UPPER(BTRIM(COALESCE(p.doctype, 'SALES'))) = 'SALES'
       AND UPPER(BTRIM(COALESCE(p.status, ''))) IN ('F', 'P')
       AND (
            NULLIF(BTRIM(p.docno), '') IS NULL
            OR NULLIF(BTRIM(p.kdcustomer), '') IS NULL
            OR p.docdate IS NULL
            OR COALESCE(p.kurs, 0) <= 0
            OR COALESCE(p.total, 0) < 0
            OR p.docdate + CEIL(GREATEST(COALESCE(p.jthtempo, 0), 0))::INTEGER
               < p.docdate
       )
     LIMIT 1;

    IF v_bad IS NOT NULL THEN
        RAISE EXCEPTION
            'Data invoice penjualan tidak valid. Periksa docno: %', v_bad;
    END IF;

    /*
      PROTEKSI NILAI:
      Nilai piutang tidak boleh diubah menjadi lebih kecil daripada
      akumulasi alokasi penerimaan aktif.
    */
    SELECT BTRIM(p.docno)
      INTO v_bad
      FROM sc_trx.penjualan p
      JOIN sc_trx.ar_hd a
        ON a.source_doctype = 'PENJUALAN'
       AND BTRIM(a.source_docno) = BTRIM(p.docno)
     WHERE (p_docno IS NULL OR BTRIM(p.docno) = BTRIM(p_docno))
       AND UPPER(BTRIM(COALESCE(p.doctype, 'SALES'))) = 'SALES'
       AND UPPER(BTRIM(COALESCE(p.status, ''))) IN ('F', 'P')
       AND a.status = 'A'
       AND COALESCE((
            SELECT SUM(x.nilai_alokasi)
              FROM sc_trx.ar_allocation x
             WHERE x.ar_uniqueid = a.ar_uniqueid
               AND x.status = 'A'
       ), 0) > ROUND(COALESCE(p.total, 0), 2)
     LIMIT 1;

    IF v_bad IS NOT NULL THEN
        RAISE EXCEPTION
            'Sync dibatalkan. Nilai invoice % lebih kecil daripada alokasi penerimaan aktif.',
            v_bad;
    END IF;

    /*
      UPSERT PIUTANG DARI INVOICE FINAL / PRINTED.
      total digunakan sebagai nilai piutang (DPP + pajak).
      jthtempo diperlakukan sebagai jumlah hari.
    */
    INSERT INTO sc_trx.ar_hd (
        source_doctype,
        source_docno,
        cabang,
        kdcustomer,
        ncustomer,
        alamatcustomer,
        docdate,
        duedate,
        currcode,
        kurs,
        nilai_piutang,
        remarks,
        status,
        inputby,
        inputdate
    )
    SELECT
        'PENJUALAN',
        BTRIM(p.docno),
        NULLIF(BTRIM(p.cabang), ''),
        BTRIM(p.kdcustomer),
        NULLIF(BTRIM(p.nmcustomer), ''),
        p.alamatcustomer,
        p.docdate,
        p.docdate + CEIL(GREATEST(COALESCE(p.jthtempo, 0), 0))::INTEGER,
        COALESCE(NULLIF(BTRIM(p.currcode), ''), 'IDR'),
        COALESCE(NULLIF(p.kurs, 0), 1),
        ROUND(COALESCE(p.total, 0), 2),
        NULLIF(BTRIM(p.keterangan), ''),
        'A',
        COALESCE(NULLIF(BTRIM(p.updateby), ''), NULLIF(BTRIM(p.inputby), ''), CURRENT_USER),
        CURRENT_TIMESTAMP
    FROM sc_trx.penjualan p
    WHERE (p_docno IS NULL OR BTRIM(p.docno) = BTRIM(p_docno))
      AND UPPER(BTRIM(COALESCE(p.doctype, 'SALES'))) = 'SALES'
      AND UPPER(BTRIM(COALESCE(p.status, ''))) IN ('F', 'P')
    ON CONFLICT (source_doctype, source_docno)
    DO UPDATE SET
        cabang         = EXCLUDED.cabang,
        kdcustomer     = EXCLUDED.kdcustomer,
        ncustomer      = EXCLUDED.ncustomer,
        alamatcustomer = EXCLUDED.alamatcustomer,
        docdate        = EXCLUDED.docdate,
        duedate        = EXCLUDED.duedate,
        currcode       = EXCLUDED.currcode,
        kurs           = EXCLUDED.kurs,
        nilai_piutang  = EXCLUDED.nilai_piutang,
        remarks        = EXCLUDED.remarks,
        status         = 'A',
        updateby       = EXCLUDED.inputby,
        updatedate     = CURRENT_TIMESTAMP
    WHERE
        sc_trx.ar_hd.cabang         IS DISTINCT FROM EXCLUDED.cabang
        OR sc_trx.ar_hd.kdcustomer     IS DISTINCT FROM EXCLUDED.kdcustomer
        OR sc_trx.ar_hd.ncustomer      IS DISTINCT FROM EXCLUDED.ncustomer
        OR sc_trx.ar_hd.alamatcustomer IS DISTINCT FROM EXCLUDED.alamatcustomer
        OR sc_trx.ar_hd.docdate        IS DISTINCT FROM EXCLUDED.docdate
        OR sc_trx.ar_hd.duedate        IS DISTINCT FROM EXCLUDED.duedate
        OR sc_trx.ar_hd.currcode       IS DISTINCT FROM EXCLUDED.currcode
        OR sc_trx.ar_hd.kurs           IS DISTINCT FROM EXCLUDED.kurs
        OR sc_trx.ar_hd.nilai_piutang  IS DISTINCT FROM EXCLUDED.nilai_piutang
        OR sc_trx.ar_hd.remarks        IS DISTINCT FROM EXCLUDED.remarks
        OR sc_trx.ar_hd.status         IS DISTINCT FROM 'A';

    GET DIAGNOSTICS v_sync = ROW_COUNT;

    /*
      VOID hanya untuk invoice yang benar-benar berstatus C.
      Status E tidak disentuh karena merupakan proses edit/revisi.
      Jika sudah ada pembayaran aktif, batalkan sync agar tidak menghilangkan
      invoice yang masih memiliki histori alokasi.
    */
    SELECT BTRIM(p.docno)
      INTO v_bad
      FROM sc_trx.penjualan p
      JOIN sc_trx.ar_hd a
        ON a.source_doctype = 'PENJUALAN'
       AND BTRIM(a.source_docno) = BTRIM(p.docno)
     WHERE (p_docno IS NULL OR BTRIM(p.docno) = BTRIM(p_docno))
       AND UPPER(BTRIM(COALESCE(p.doctype, 'SALES'))) = 'SALES'
       AND UPPER(BTRIM(COALESCE(p.status, ''))) = 'C'
       AND a.status = 'A'
       AND EXISTS (
            SELECT 1
              FROM sc_trx.ar_allocation x
             WHERE x.ar_uniqueid = a.ar_uniqueid
               AND x.status = 'A'
       )
     LIMIT 1;

    IF v_bad IS NOT NULL THEN
        RAISE EXCEPTION
            'Invoice % sudah memiliki alokasi penerimaan aktif. Void/reversal alokasi terlebih dahulu.',
            v_bad;
    END IF;

    UPDATE sc_trx.ar_hd a
       SET status = 'V',
           updateby = CURRENT_USER,
           updatedate = CURRENT_TIMESTAMP
      FROM sc_trx.penjualan p
     WHERE a.source_doctype = 'PENJUALAN'
       AND BTRIM(a.source_docno) = BTRIM(p.docno)
       AND (p_docno IS NULL OR BTRIM(p.docno) = BTRIM(p_docno))
       AND UPPER(BTRIM(COALESCE(p.doctype, 'SALES'))) = 'SALES'
       AND UPPER(BTRIM(COALESCE(p.status, ''))) = 'C'
       AND a.status = 'A';

    GET DIAGNOSTICS v_void = ROW_COUNT;

    jumlah_sync := v_sync;
    jumlah_void := v_void;
    RETURN NEXT;
END;
$function$;

COMMENT ON FUNCTION sc_trx.fn_ar_sync_penjualan(TEXT) IS
'Sync subledger piutang dari sc_trx.penjualan status F/P ke sc_trx.ar_hd. Tidak membuat jurnal atau transaksi kas/bank.';

COMMIT;

/*
===============================================================================
CARA PAKAI
===============================================================================

1. Sync seluruh invoice penjualan final/printed:
   SELECT * FROM sc_trx.fn_ar_sync_penjualan();

2. Sync satu invoice:
   SELECT * FROM sc_trx.fn_ar_sync_penjualan('PJO/2601/PA0001');

3. Lihat hasil piutang:
   SELECT *
   FROM sc_trx.v_ar_outstanding
   WHERE source_doctype = 'PENJUALAN'
   ORDER BY kdcustomer, docdate, source_docno;

4. Rekap per customer:
   SELECT *
   FROM sc_trx.v_ar_customer_outstanding
   ORDER BY kdcustomer, currcode;

5. Audit invoice sumber yang belum masuk AR:
   SELECT p.docno, p.docdate, p.kdcustomer, p.nmcustomer,
          p.total, p.status
   FROM sc_trx.penjualan p
   LEFT JOIN sc_trx.ar_hd a
     ON a.source_doctype = 'PENJUALAN'
    AND BTRIM(a.source_docno) = BTRIM(p.docno)
   WHERE UPPER(BTRIM(COALESCE(p.doctype, 'SALES'))) = 'SALES'
     AND UPPER(BTRIM(COALESCE(p.status, ''))) IN ('F', 'P')
     AND a.ar_uniqueid IS NULL
   ORDER BY p.docdate, p.docno;

===============================================================================
