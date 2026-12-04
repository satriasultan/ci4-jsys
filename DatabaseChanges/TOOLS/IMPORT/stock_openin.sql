-- Table: sc_im.stock_persediaan_opening

-- DROP TABLE IF EXISTS sc_im.stock_persediaan_opening;

CREATE TABLE IF NOT EXISTS sc_im.stock_persediaan_opening
(
    id bigint NOT NULL DEFAULT nextval('sc_im.stock_persediaan_opening_id_seq'::regclass),
    tanggal_saldo date NOT NULL DEFAULT '2026-10-31'::date,
    idbranch character varying(20) COLLATE pg_catalog."default" NOT NULL,
    cabang character varying(50) COLLATE pg_catalog."default",
    kode_gudang character varying(20) COLLATE pg_catalog."default" NOT NULL,
    nama_gudang character varying(150) COLLATE pg_catalog."default",
    kode_barang character varying(50) COLLATE pg_catalog."default" NOT NULL,
    nama_barang character varying(250) COLLATE pg_catalog."default",
    satuan character varying(20) COLLATE pg_catalog."default",
    batch_spec character varying(150) COLLATE pg_catalog."default",
    qty_saldo numeric(20,4) NOT NULL DEFAULT 0,
    nilai_saldo numeric(20,2) NOT NULL DEFAULT 0,
    harga_rata_rata numeric(20,6),
    keterangan text COLLATE pg_catalog."default",
    status_validasi character varying(30) COLLATE pg_catalog."default" NOT NULL DEFAULT 'DRAFT'::character varying,
    validasi_catatan text COLLATE pg_catalog."default",
    uniqueidopening character varying(40) COLLATE pg_catalog."default",
    inputdate timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
    inputby character varying(50) COLLATE pg_catalog."default",
    updatedate timestamp without time zone,
    updateby character varying(50) COLLATE pg_catalog."default",
    CONSTRAINT stock_persediaan_opening_pkey PRIMARY KEY (id),
    CONSTRAINT ck_stock_persediaan_opening_qty_nonzero CHECK (qty_saldo <> 0::numeric),
    CONSTRAINT ck_stock_persediaan_opening_status CHECK (status_validasi::text = ANY (ARRAY['DRAFT'::character varying::text, 'VALID'::character varying::text, 'POSTED'::character varying::text, 'CANCELLED'::character varying::text]))
)

TABLESPACE pg_default;

ALTER TABLE IF EXISTS sc_im.stock_persediaan_opening
    OWNER to postgres;
-- Index: ix_stock_persediaan_opening_barang

-- DROP INDEX IF EXISTS sc_im.ix_stock_persediaan_opening_barang;

CREATE INDEX IF NOT EXISTS ix_stock_persediaan_opening_barang
    ON sc_im.stock_persediaan_opening USING btree
    (kode_barang COLLATE pg_catalog."default" ASC NULLS LAST)
    TABLESPACE pg_default;
-- Index: ix_stock_persediaan_opening_item

-- DROP INDEX IF EXISTS sc_im.ix_stock_persediaan_opening_item;

CREATE INDEX IF NOT EXISTS ix_stock_persediaan_opening_item
    ON sc_im.stock_persediaan_opening USING btree
    (kode_barang COLLATE pg_catalog."default" ASC NULLS LAST, satuan COLLATE pg_catalog."default" ASC NULLS LAST, batch_spec COLLATE pg_catalog."default" ASC NULLS LAST)
    TABLESPACE pg_default;
-- Index: ix_stock_persediaan_opening_period

-- DROP INDEX IF EXISTS sc_im.ix_stock_persediaan_opening_period;

CREATE INDEX IF NOT EXISTS ix_stock_persediaan_opening_period
    ON sc_im.stock_persediaan_opening USING btree
    (tanggal_saldo ASC NULLS LAST, idbranch COLLATE pg_catalog."default" ASC NULLS LAST, kode_gudang COLLATE pg_catalog."default" ASC NULLS LAST)
    TABLESPACE pg_default;
-- Index: ix_stock_persediaan_opening_period_location

-- DROP INDEX IF EXISTS sc_im.ix_stock_persediaan_opening_period_location;

CREATE INDEX IF NOT EXISTS ix_stock_persediaan_opening_period_location
    ON sc_im.stock_persediaan_opening USING btree
    (tanggal_saldo ASC NULLS LAST, idbranch COLLATE pg_catalog."default" ASC NULLS LAST, kode_gudang COLLATE pg_catalog."default" ASC NULLS LAST)
    TABLESPACE pg_default;
-- Index: ix_stock_persediaan_opening_status

-- DROP INDEX IF EXISTS sc_im.ix_stock_persediaan_opening_status;

CREATE INDEX IF NOT EXISTS ix_stock_persediaan_opening_status
    ON sc_im.stock_persediaan_opening USING btree
    (status_validasi COLLATE pg_catalog."default" ASC NULLS LAST)
    TABLESPACE pg_default;
-- Index: ux_stock_persediaan_opening_uniqueid

-- DROP INDEX IF EXISTS sc_im.ux_stock_persediaan_opening_uniqueid;

CREATE UNIQUE INDEX IF NOT EXISTS ux_stock_persediaan_opening_uniqueid
    ON sc_im.stock_persediaan_opening USING btree
    (uniqueidopening COLLATE pg_catalog."default" ASC NULLS LAST)
    TABLESPACE pg_default;
	
	
	
	
	-- FUNCTION: sc_im.fn_posting_stock_persediaan_opening(character varying)

-- DROP FUNCTION IF EXISTS sc_im.fn_posting_stock_persediaan_opening(character varying);

CREATE OR REPLACE FUNCTION sc_im.fn_posting_stock_persediaan_opening(
	p_inputby character varying DEFAULT 'SYSTEM'::character varying)
    RETURNS TABLE(r_calon bigint, r_inserted bigint, r_skipped bigint, r_posted bigint, r_pending bigint) 
    LANGUAGE 'plpgsql'
    COST 100
    VOLATILE PARALLEL UNSAFE
    ROWS 1000

AS $BODY$

DECLARE
    v_inputby  VARCHAR(20);
    v_calon    BIGINT := 0;
    v_inserted BIGINT := 0;
BEGIN
    v_inputby := left(coalesce(nullif(btrim(p_inputby), ''), 'SYSTEM'), 20);

    SELECT count(*)::bigint INTO v_calon
      FROM sc_im.stock_persediaan_opening o
     WHERE upper(btrim(o.status_validasi)) = 'VALID';

    /* 1. Posting baris VALID yang dokumennya belum ada di buku besar.
          Satu baris staging = satu dokumen 'SA' || YYMMDD || id (6 digit). */
    WITH src AS (
        SELECT o.id,
               left(btrim(o.kode_gudang), 12)                            AS idlocation,
               left(btrim(coalesce(m.idarea_default::text, '')), 30)     AS idarea,
               left(coalesce(o.batch_spec, ''), 100)                     AS batch,
               left(btrim(o.kode_barang), 20)                            AS idbarang,
               o.tanggal_saldo                                           AS tanggal,
               left('SA' || to_char(o.tanggal_saldo, 'YYMMDD')
                    || lpad(o.id::text, 6, '0'), 20)                     AS docno,
               greatest(coalesce(o.qty_saldo, 0), 0)                     AS qty_in,
               greatest(-coalesce(o.qty_saldo, 0), 0)                    AS qty_out,
               CASE WHEN coalesce(o.qty_saldo, 0) <> 0
                    THEN abs(o.nilai_saldo / o.qty_saldo)
                    ELSE 0 END                                           AS harga,
               abs(coalesce(o.nilai_saldo, 0))                           AS nilai,
               left(btrim(coalesce(o.idbranch, '')), 20)                 AS idbranch,
               left(btrim(coalesce(o.cabang, '')), 30)                   AS cabang,
               left(btrim(o.kode_gudang), 50)                            AS warehouse,
               left(coalesce(o.satuan, ''), 10)                          AS idunit,
               left(coalesce(o.satuan, ''), 12)                          AS unit,
               coalesce(nullif(btrim(o.keterangan), ''), o.nama_barang)  AS description,
               coalesce(o.keterangan, '')                                AS keterangan,
               coalesce(nullif(btrim(o.uniqueidopening), ''),
                        md5(o.id::text))                                 AS kunci
          FROM sc_im.stock_persediaan_opening o
          LEFT JOIN sc_mst.mlocation m
                 ON btrim(m.idlocation::text) = btrim(o.kode_gudang)
         WHERE upper(btrim(o.status_validasi)) = 'VALID'
           AND coalesce(o.qty_saldo, 0) <> 0
           /* Qty harus terwakili pada NUMERIC(18,2); bila dibulatkan menjadi 0,00
              baris tidak diposting (lihat blok penanganan setelah INSERT). */
           AND round(abs(coalesce(o.qty_saldo, 0)), 2) > 0
           AND NOT EXISTS (
                 SELECT 1
                   FROM sc_trx.stkblc b
                  WHERE btrim(b.docno) = left('SA' || to_char(o.tanggal_saldo, 'YYMMDD')
                                              || lpad(o.id::text, 6, '0'), 20)
                    AND btrim(b.idbarang::text) = left(btrim(o.kode_barang), 20))
    )
    INSERT INTO sc_trx.stkblc (
        idlocation, idarea, batch, idbarang, trxdate, docdate, doctype, docno, docref,
        hist, ctype, qty_in, qty_out, qty_sld,
        pricelst_in, pricelst_out, pricelst_sld,
        unitcost, totalcost,
        type_in_out, journal_type,
        idbranch, cabang, warehouse, idunit, unit, subunit,
        picby, created_by, createdby, is_posted,
        description, keterangan,
        uniqueid, stock_uniqueid, source_uniqueid,
        source_table, source_id, source_line_id)
    SELECT s.idlocation,
           s.idarea,
           s.batch,
           s.idbarang,
           s.tanggal::timestamp,
           s.tanggal,
           'IN',
           s.docno,
           '',
           'SALDO AWAL',
           'SLD',
           s.qty_in,
           s.qty_out,
           coalesce((SELECT sum(coalesce(p.qty_in, 0) - coalesce(p.qty_out, 0))
                       FROM sc_trx.stkblc p
                      WHERE p.idlocation = s.idlocation
                        AND p.idarea     = s.idarea
                        AND p.batch      = s.batch
                        AND p.idbarang   = s.idbarang
                        AND (p.trxdate, p.doctype, p.docno, p.docref)
                            < (s.tanggal::timestamp, 'IN', s.docno, '')), 0)
             + s.qty_in - s.qty_out,
           CASE WHEN s.qty_in > 0 THEN s.harga ELSE 0 END,
           CASE WHEN s.qty_out > 0 THEN s.harga ELSE 0 END,
           0,
           s.harga,
           s.nilai,
           CASE WHEN s.qty_in > 0 THEN 'IN' ELSE 'OUT' END,
           'OPENST',
           s.idbranch,
           s.cabang,
           s.warehouse,
           s.idunit,
           s.unit,
           '',
           v_inputby,
           v_inputby,
           v_inputby,
           false,
           s.description,
           s.keterangan,
           'OPN' || s.kunci,
           'OPN' || s.kunci,
           s.kunci,
           'sc_im.stock_persediaan_opening',
           s.id,
           s.id
      FROM src s;

    GET DIAGNOSTICS v_inserted = ROW_COUNT;

    /* Baris VALID yang qty-nya tidak terwakili pada presisi sc_trx.stkblc
       (NUMERIC 18,2) tidak ikut diposting. Kembalikan ke DRAFT + catatan agar
       baris tersebut terlihat pada layar validasi dan tidak terus dihitung
       sebagai "masih VALID (belum terposting)". */
    UPDATE sc_im.stock_persediaan_opening o
       SET status_validasi  = 'DRAFT',
           validasi_catatan = concat_ws('; ', o.validasi_catatan,
                                        'qty_saldo di bawah 0,005 (dibulatkan 0,00 pada sc_trx.stkblc.qty_in/qty_out)'),
           updatedate       = CURRENT_TIMESTAMP,
           updateby         = v_inputby
     WHERE upper(btrim(o.status_validasi)) = 'VALID'
       AND coalesce(o.qty_saldo, 0) <> 0
       AND round(abs(o.qty_saldo), 2) = 0;

    /* Baris VALID yang dokumennya sudah ada di stkblc tetap ditandai POSTED,
       supaya staging tidak terus menampilkan baris "siap posting" yang sebenarnya
       sudah masuk buku besar (mis. upload ulang setelah staging dikosongkan). */
    UPDATE sc_im.stock_persediaan_opening o
       SET status_validasi = 'POSTED',
           updatedate      = CURRENT_TIMESTAMP,
           updateby        = v_inputby
     WHERE upper(btrim(o.status_validasi)) = 'VALID'
       AND EXISTS (
             SELECT 1
               FROM sc_trx.stkblc b
              WHERE btrim(b.docno) = 'SA' || to_char(o.tanggal_saldo, 'YYMMDD')
                                     || lpad(o.id::text, 6, '0')
                AND btrim(b.idbarang::text) = left(btrim(o.kode_barang), 20));

    RETURN QUERY
    SELECT v_calon,
           v_inserted,
           greatest(v_calon - v_inserted, 0)::bigint,
           (SELECT count(*)::bigint FROM sc_im.stock_persediaan_opening x
             WHERE upper(btrim(x.status_validasi)) = 'POSTED'),
           (SELECT count(*)::bigint FROM sc_im.stock_persediaan_opening x
             WHERE upper(btrim(x.status_validasi)) = 'VALID');
END;
$BODY$;

ALTER FUNCTION sc_im.fn_posting_stock_persediaan_opening(character varying)
    OWNER TO postgres;

-- FUNCTION: sc_im.fn_validasi_stock_persediaan_opening()

-- DROP FUNCTION IF EXISTS sc_im.fn_validasi_stock_persediaan_opening();

CREATE OR REPLACE FUNCTION sc_im.fn_validasi_stock_persediaan_opening(
	)
    RETURNS integer
    LANGUAGE 'plpgsql'
    COST 100
    VOLATILE PARALLEL UNSAFE
AS $BODY$
DECLARE
    v_valid_count INTEGER := 0;
BEGIN
    IF to_regclass('sc_im.stock_persediaan_opening') IS NULL THEN
        RAISE EXCEPTION 'Tabel sc_im.stock_persediaan_opening tidak ditemukan.';
    END IF;

    /* Pastikan setiap baris mempunyai unique ID untuk proses import/posting. */
    UPDATE sc_im.stock_persediaan_opening
       SET uniqueidopening = md5(
               concat_ws('|',
                   COALESCE(tanggal_saldo::TEXT, ''),
                   COALESCE(idbranch, ''),
                   COALESCE(kode_gudang, ''),
                   COALESCE(kode_barang, ''),
                   COALESCE(satuan, ''),
                   COALESCE(batch_spec, ''),
                   COALESCE(id::TEXT, '')
               )
           )
     WHERE NULLIF(BTRIM(uniqueidopening), '') IS NULL
       AND status_validasi NOT IN ('POSTED', 'CANCELLED');

    /* Hitung validasi tiap baris. Duplikasi didefinisikan berdasarkan
       tanggal + cabang + gudang + barang + satuan + batch. */
    WITH duplicate_rows AS
    (
        SELECT id
          FROM
          (
              SELECT id,
                     COUNT(*) OVER (
                         PARTITION BY tanggal_saldo,
                                      BTRIM(COALESCE(idbranch, '')),
                                      BTRIM(COALESCE(kode_gudang, '')),
                                      BTRIM(COALESCE(kode_barang, '')),
                                      BTRIM(COALESCE(satuan, '')),
                                      BTRIM(COALESCE(batch_spec, ''))
                     ) AS duplicate_count
                FROM sc_im.stock_persediaan_opening
               WHERE status_validasi NOT IN ('POSTED', 'CANCELLED')
          ) d
         WHERE d.duplicate_count > 1
    ),
    validation AS
    (
        SELECT s.id,
               NULLIF(CONCAT_WS('; ',
                   CASE WHEN s.tanggal_saldo IS NULL
                        THEN 'Tanggal saldo wajib diisi' END,
                   CASE WHEN NULLIF(BTRIM(COALESCE(s.idbranch, '')), '') IS NULL
                        THEN 'Cabang/idbranch wajib diisi' END,
                   CASE WHEN NULLIF(BTRIM(COALESCE(s.kode_gudang, '')), '') IS NULL
                        THEN 'Kode gudang wajib diisi' END,
                   CASE WHEN NULLIF(BTRIM(COALESCE(s.kode_barang, '')), '') IS NULL
                        THEN 'Kode barang wajib diisi' END,
                   CASE WHEN NULLIF(BTRIM(COALESCE(s.satuan, '')), '') IS NULL
                        THEN 'Satuan wajib diisi' END,
                   CASE WHEN COALESCE(s.qty_saldo, 0) <= 0
                        THEN 'Qty saldo harus lebih besar dari 0' END,
                   CASE WHEN COALESCE(s.nilai_saldo, 0) <= 0
                        THEN 'Nilai saldo harus lebih besar dari 0' END,
                   CASE WHEN dr.id IS NOT NULL
                        THEN 'Duplikasi kombinasi tanggal, cabang, gudang, barang, satuan, dan batch' END
               ), '') AS catatan
          FROM sc_im.stock_persediaan_opening s
          LEFT JOIN duplicate_rows dr ON dr.id = s.id
         WHERE s.status_validasi NOT IN ('POSTED', 'CANCELLED')
    )
    UPDATE sc_im.stock_persediaan_opening s
       SET status_validasi = CASE
                                 WHEN v.catatan IS NULL THEN 'VALID'
                                 ELSE 'DRAFT'
                             END,
           validasi_catatan = v.catatan,
           harga_rata_rata = CASE
                                 WHEN COALESCE(s.qty_saldo, 0) > 0
                                  AND COALESCE(s.nilai_saldo, 0) > 0
                                  AND COALESCE(s.harga_rata_rata, 0) <= 0
                                 THEN ROUND(s.nilai_saldo / s.qty_saldo, 6)
                                 ELSE s.harga_rata_rata
                             END,
           updatedate = CURRENT_TIMESTAMP
      FROM validation v
     WHERE s.id = v.id;

    SELECT COUNT(*)::INTEGER
      INTO v_valid_count
      FROM sc_im.stock_persediaan_opening
     WHERE status_validasi = 'VALID';

    RETURN v_valid_count;
END;
$BODY$;

ALTER FUNCTION sc_im.fn_validasi_stock_persediaan_opening()
    OWNER TO postgres;

COMMENT ON FUNCTION sc_im.fn_validasi_stock_persediaan_opening()
    IS 'Validasi staging saldo awal persediaan; mengembalikan jumlah baris VALID dan tidak melakukan posting transaksi.';



/* PATCH 2 ZERO PROYEKSI OPENING STOCK */


BEGIN;

-- 1. Hapus constraint yang melarang qty_saldo = 0
ALTER TABLE sc_im.stock_persediaan_opening
DROP CONSTRAINT IF EXISTS ck_stock_persediaan_opening_qty_nonzero;

-- 2. Revisi validasi Qty dan Nilai
CREATE OR REPLACE FUNCTION sc_im.fn_validasi_stock_persediaan_opening()
RETURNS integer
LANGUAGE plpgsql
AS $BODY$
DECLARE
    v_valid_count INTEGER := 0;
BEGIN
    IF to_regclass('sc_im.stock_persediaan_opening') IS NULL THEN
        RAISE EXCEPTION 'Tabel stock_persediaan_opening tidak ditemukan.';
    END IF;

    -- Generate unique ID
    UPDATE sc_im.stock_persediaan_opening
       SET uniqueidopening = md5(
           concat_ws('|',
               COALESCE(tanggal_saldo::TEXT, ''),
               COALESCE(idbranch, ''),
               COALESCE(kode_gudang, ''),
               COALESCE(kode_barang, ''),
               COALESCE(satuan, ''),
               COALESCE(batch_spec, ''),
               COALESCE(id::TEXT, '')
           )
       )
     WHERE NULLIF(BTRIM(uniqueidopening), '') IS NULL
       AND status_validasi NOT IN ('POSTED', 'CANCELLED');

    -- Deteksi duplikasi
    WITH duplicate_rows AS (
        SELECT id
        FROM (
            SELECT id,
                   COUNT(*) OVER (
                       PARTITION BY tanggal_saldo,
                                    BTRIM(COALESCE(idbranch, '')),
                                    BTRIM(COALESCE(kode_gudang, '')),
                                    BTRIM(COALESCE(kode_barang, '')),
                                    BTRIM(COALESCE(satuan, '')),
                                    BTRIM(COALESCE(batch_spec, ''))
                   ) AS duplicate_count
            FROM sc_im.stock_persediaan_opening
            WHERE status_validasi NOT IN ('POSTED', 'CANCELLED')
        ) d
        WHERE duplicate_count > 1
    ),
    validation AS (
        SELECT s.id,
               NULLIF(CONCAT_WS('; ',
                   CASE WHEN s.tanggal_saldo IS NULL
                        THEN 'Tanggal saldo wajib diisi' END,
                   CASE WHEN NULLIF(BTRIM(COALESCE(s.idbranch, '')), '') IS NULL
                        THEN 'Cabang/idbranch wajib diisi' END,
                   CASE WHEN NULLIF(BTRIM(COALESCE(s.kode_gudang, '')), '') IS NULL
                        THEN 'Kode gudang wajib diisi' END,
                   CASE WHEN NULLIF(BTRIM(COALESCE(s.kode_barang, '')), '') IS NULL
                        THEN 'Kode barang wajib diisi' END,
                   CASE WHEN NULLIF(BTRIM(COALESCE(s.satuan, '')), '') IS NULL
                        THEN 'Satuan wajib diisi' END,

                   -- Qty 0 DIPERBOLEHKAN
                   CASE WHEN COALESCE(s.qty_saldo, 0) < 0
                        THEN 'Qty saldo tidak boleh negatif' END,

                   -- Nilai 0 DIPERBOLEHKAN
                   CASE WHEN COALESCE(s.nilai_saldo, 0) < 0
                        THEN 'Nilai saldo tidak boleh negatif' END,

                   CASE WHEN dr.id IS NOT NULL
                        THEN 'Duplikasi kombinasi tanggal, cabang, gudang, barang, satuan, dan batch'
                   END
               ), '') AS catatan
        FROM sc_im.stock_persediaan_opening s
        LEFT JOIN duplicate_rows dr ON dr.id = s.id
        WHERE s.status_validasi NOT IN ('POSTED', 'CANCELLED')
    )
    UPDATE sc_im.stock_persediaan_opening s
       SET status_validasi = CASE
                                WHEN v.catatan IS NULL THEN 'VALID'
                                ELSE 'DRAFT'
                             END,
           validasi_catatan = v.catatan,

           harga_rata_rata = CASE
               WHEN COALESCE(s.qty_saldo, 0) = 0 THEN 0
               WHEN COALESCE(s.nilai_saldo, 0) > 0
                AND COALESCE(s.harga_rata_rata, 0) <= 0
               THEN ROUND(s.nilai_saldo / s.qty_saldo, 6)
               ELSE s.harga_rata_rata
           END,

           updatedate = CURRENT_TIMESTAMP
      FROM validation v
     WHERE s.id = v.id;

    SELECT COUNT(*)::INTEGER
      INTO v_valid_count
      FROM sc_im.stock_persediaan_opening
     WHERE status_validasi = 'VALID';

    RETURN v_valid_count;
END;
$BODY$;

COMMIT;
