/* ==========================================================================
   JSYS ERP
   REPLIKA IMPORT: HISTORY STANDARD COST
   Schema : sc_im
   Pola   : header-detail, import hanya detail, header otomatis
   ==========================================================================

   Sumber Excel: history_std_cost.xls
   Kolom Excel:
     Kode | No.Bukti | Tgl Berlaku | Nama Barang | No.batch Reff |
     Satuan | Actual Cost | Last Std Cost | Nilai Standar Cost | Mata Uang

   Mapping:
     Kode               -> dtl.idbarang
     No.Bukti           -> dtl.docno
     Tgl Berlaku        -> dtl.activedate
     Nama Barang        -> dtl.nmbarang
     No.batch Reff      -> dtl.batch_reff
     Satuan             -> dtl.unit
     Actual Cost        -> dtl.actualcost
     Last Std Cost      -> dtl.lastcost
     Nilai Standar Cost -> dtl.newcost
     Mata Uang          -> dtl.currcode

   Header otomatis dari detail:
     (docno, activedate, currcode) -> 1 baris header
     dibuat/di-refresh oleh trigger AFTER INSERT/UPDATE/DELETE pada detail.

   Sifat:
     - CREATE TABLE IF NOT EXISTS (tidak drop table)
     - Rerun-safe
     - Header di-refresh, bukan di-insert buta (idempoten)
   ========================================================================== */


/* ==========================================================================
   1. TABEL HEADER
   ==========================================================================
   Satu baris per (docno, activedate, currcode).
   Field header lain diisi default / dari detail (mis. pemohon, cabang).
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.history_std_cost_mst
(
    id              BIGSERIAL PRIMARY KEY,

    docno           VARCHAR(30)  NOT NULL,
    doctype         VARCHAR(20)  NOT NULL DEFAULT 'HSC',
    activedate      DATE         NOT NULL,
    currcode        CHAR(3)      NOT NULL DEFAULT 'IDR',

    cabang          VARCHAR(30)  DEFAULT '',
    pemohon         VARCHAR(100) DEFAULT '',
    docdate         DATE,
    docref          VARCHAR(30)  DEFAULT '',
    status          CHAR(6)      DEFAULT 'F',
    description     TEXT,

    total_item      INTEGER      NOT NULL DEFAULT 0,

    inputby         VARCHAR(50),
    inputdate       TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby        VARCHAR(50),
    updatedate      TIMESTAMP WITHOUT TIME ZONE,

    CONSTRAINT uq_history_std_cost_mst
        UNIQUE (docno, activedate, currcode)
);


/* ==========================================================================
   2. TABEL DETAIL
   ==========================================================================
   Satu baris per (docno, idbarang, activedate, currcode).
   uniqueid dipakai sebagai kunci natural baris.
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.history_std_cost_dtl
(
    id              BIGSERIAL PRIMARY KEY,

    docno           VARCHAR(30)  NOT NULL,
    doctype         VARCHAR(20)  NOT NULL DEFAULT 'HSC',
    activedate      DATE         NOT NULL,
    currcode        CHAR(3)      NOT NULL DEFAULT 'IDR',

    idbarang        VARCHAR(50)  NOT NULL,
    nmbarang        TEXT,
    batch_reff      VARCHAR(100) DEFAULT '',
    unit            CHAR(20),

    actualcost      NUMERIC(18,5) DEFAULT 0,
    lastcost        NUMERIC(18,5) DEFAULT 0,
    newcost         NUMERIC(18,5) DEFAULT 0,

    description     TEXT,
    status          CHAR(6)      DEFAULT 'F',

    inputby         VARCHAR(50),
    inputdate       TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby        VARCHAR(50),
    updatedate      TIMESTAMP WITHOUT TIME ZONE,

    uniqueid        TEXT,

    CONSTRAINT uq_history_std_cost_dtl
        UNIQUE (docno, idbarang, activedate, currcode, batch_reff)
);


/* ==========================================================================
   3. INDEX
   ========================================================================== */

CREATE INDEX IF NOT EXISTS idx_hsc_dtl_docno
    ON sc_im.history_std_cost_dtl(docno);

CREATE INDEX IF NOT EXISTS idx_hsc_dtl_barang
    ON sc_im.history_std_cost_dtl(idbarang);

CREATE INDEX IF NOT EXISTS idx_hsc_dtl_activedate
    ON sc_im.history_std_cost_dtl(activedate);

CREATE INDEX IF NOT EXISTS idx_hsc_mst_docno
    ON sc_im.history_std_cost_mst(docno);


/* ==========================================================================
   4. FUNCTION: REFRESH HEADER DARI DETAIL
   ==========================================================================
   Membuat/meng-update header untuk kombinasi (docno, activedate, currcode)
   berdasarkan isi detail saat ini. Idempoten.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_hsc_refresh_header(
    p_docno      VARCHAR,
    p_activedate DATE,
    p_currcode   CHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
DECLARE
    v_total INTEGER;
BEGIN
    SELECT COUNT(*)
    INTO v_total
    FROM sc_im.history_std_cost_dtl
    WHERE docno = p_docno
      AND activedate = p_activedate
      AND currcode = p_currcode;

    IF v_total = 0 THEN
        DELETE FROM sc_im.history_std_cost_mst
        WHERE docno = p_docno
          AND activedate = p_activedate
          AND currcode = p_currcode;
        RETURN;
    END IF;

    INSERT INTO sc_im.history_std_cost_mst
    (
        docno, doctype, activedate, currcode,
        docdate, status, total_item,
        inputby, inputdate
    )
    VALUES
    (
        p_docno, 'HSC', p_activedate, p_currcode,
        p_activedate, 'F', v_total,
        'IMPORT', CURRENT_TIMESTAMP
    )
    ON CONFLICT (docno, activedate, currcode)
    DO UPDATE SET
        total_item = EXCLUDED.total_item,
        updateby   = 'IMPORT',
        updatedate = CURRENT_TIMESTAMP;
END;
$$;


/* ==========================================================================
   5. TRIGGER: HEADER OTOMATIS DARI DETAIL
   ==========================================================================
   Setiap INSERT/UPDATE/DELETE di detail -> refresh header terkait.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_hsc_dtl_sync_header()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP IN ('INSERT','UPDATE') THEN
        PERFORM sc_im.fn_hsc_refresh_header(
            NEW.docno, NEW.activedate, NEW.currcode
        );
    END IF;

    IF TG_OP IN ('UPDATE','DELETE') THEN
        PERFORM sc_im.fn_hsc_refresh_header(
            OLD.docno, OLD.activedate, OLD.currcode
        );
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$;

DROP TRIGGER IF EXISTS trg_hsc_dtl_sync_header
    ON sc_im.history_std_cost_dtl;

CREATE TRIGGER trg_hsc_dtl_sync_header
AFTER INSERT OR UPDATE OR DELETE
ON sc_im.history_std_cost_dtl
FOR EACH ROW
EXECUTE FUNCTION sc_im.fn_hsc_dtl_sync_header();


/* ==========================================================================
   6. VIEW BANTU IMPORT
   ==========================================================================
   Menampilkan detail + status header, untuk verifikasi setelah import.
   ========================================================================== */

CREATE OR REPLACE VIEW sc_im.v_history_std_cost_import AS
SELECT
    d.id,
    d.docno,
    d.activedate,
    d.currcode,
    d.idbarang,
    d.nmbarang,
    d.batch_reff,
    d.unit,
    d.actualcost,
    d.lastcost,
    d.newcost,
    h.total_item,
    h.status        AS header_status,
    h.inputdate     AS header_inputdate
FROM sc_im.history_std_cost_dtl d
LEFT JOIN sc_im.history_std_cost_mst h
       ON h.docno = d.docno
      AND h.activedate = d.activedate
      AND h.currcode = d.currcode;


/* ==========================================================================
   7. CONTOH IMPORT DARI EXCEL
   ==========================================================================
   Anda import hanya ke detail. Header dibuat otomatis oleh trigger.
   Ganti nilai VALUES dengan data Excel Anda (atau gunakan COPY / tool ETL).
   ========================================================================== */

INSERT INTO sc_im.history_std_cost_dtl
(
    docno, doctype, activedate, currcode,
    idbarang, nmbarang, batch_reff, unit,
    actualcost, lastcost, newcost,
    status, inputby
)
VALUES
('HSC/2401/PT0004','HSC','2024-01-01','IDR',
 '0103020000000AF','WIP_FB - SUP9','','KG',
 0,0,13335.8984,'F','IMPORT'),

('HSC/2501/PT0005','HSC','2025-01-01','IDR',
 '0103020000000AF','WIP_FB - SUP9','','KG',
 0,13335.8984,13296.5078,'F','IMPORT'),

('HSC/2601/PT0003','HSC','2026-01-01','IDR',
 '0103020000000AF','WIP_FB - SUP9','','KG',
 0,13296.5078,12813.7043,'F','IMPORT')
ON CONFLICT (docno, idbarang, activedate, currcode, batch_reff)
DO UPDATE SET
    nmbarang   = EXCLUDED.nmbarang,
    unit       = EXCLUDED.unit,
    actualcost = EXCLUDED.actualcost,
    lastcost   = EXCLUDED.lastcost,
    newcost    = EXCLUDED.newcost,
    updateby   = 'IMPORT',
    updatedate = CURRENT_TIMESTAMP;


/* ==========================================================================
   8. VERIFIKASI
   ========================================================================== */

/* 8.1 Header otomatis terbentuk */
SELECT
    docno, activedate, currcode, total_item, status, inputby
FROM sc_im.history_std_cost_mst
ORDER BY activedate, docno;

/* 8.2 Detail + header */
SELECT *
FROM sc_im.v_history_std_cost_import
ORDER BY activedate, docno, idbarang
LIMIT 50;

/* 8.3 Cek konsistensi: total_item header = count detail */
SELECT
    h.docno, h.activedate, h.currcode, h.total_item,
    COUNT(d.id) AS detail_count,
    CASE WHEN h.total_item = COUNT(d.id) THEN 'OK' ELSE 'MISMATCH' END AS status
FROM sc_im.history_std_cost_mst h
LEFT JOIN sc_im.history_std_cost_dtl d
       ON d.docno = h.docno
      AND d.activedate = h.activedate
      AND d.currcode = h.currcode
GROUP BY h.docno, h.activedate, h.currcode, h.total_item
ORDER BY h.activedate, h.docno;


/* ==========================================================================
   SELESAI
   ==========================================================================
   Catatan:
   - Import hanya ke sc_im.history_std_cost_dtl.
   - Header sc_im.history_std_cost_mst dibuat/di-refresh otomatis oleh
     trigger trg_hsc_dtl_sync_header.
   - Jika ingin import massal dari Excel, gunakan COPY ke detail:
         COPY sc_im.history_std_cost_dtl
         (docno, doctype, activedate, currcode, idbarang, nmbarang,
          batch_reff, unit, actualcost, lastcost, newcost, status, inputby)
         FROM '/path/history_std_cost.csv'
         WITH (FORMAT csv, HEADER true, DELIMITER ',');
     Header akan otomatis terbentuk per (docno, activedate, currcode).
   - uniqueid bisa diisi dari Excel jika ada; jika tidak, dibiarkan NULL.
   ========================================================================== */