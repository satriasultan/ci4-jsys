/* ==========================================================================
   JSYS ERP
   EXECUTE PATCH: RENEWAL AVERAGE COST & HPP DARI STK BLC
   ==========================================================================

   Jalankan file ini SEKALI dari atas ke bawah. Aman diulang (rerun-safe).

   Isi:
     Bagian A : Drop trigger avgcost lama (aman, dinamis)
     Bagian B : Drop fungsi avgcost lama (aman, lapor dependensi)
     Bagian C : Helper fn_norm_text (IMMUTABLE)
     Bagian D : fn_avgcost_stkblc (renewal, read-only)
     Bagian E : fn_hpp_transaction_line (renewal, read-only)
     Bagian F : Index pendukung
     Bagian G : View audit
     Bagian H : Verifikasi (hanya SELECT, aman dijalankan)

   Prinsip:
     - Key (idbarang, batch, idunit) dinormalisasi BTRIM(COALESCE(...,''))
     - Nilai IN  = totalcost, fallback qty_in * unitcost
     - Nilai OUT = qty_out * avg berjalan (dihitung)
     - Filter: type_in_out IN ('IN','OUT'),
               journal_type NOT IN ('TRFWHS','BINMOV','BRNTRF'),
               status = 'F'
     - is_posted tidak dipakai
     - Read-only terhadap stkblc
     - Tidak DROP TABLE, tidak sentuh stkblc_avgcost
     - sc_mst.tr_mst_standart_cost_mst tidak di-drop
   ========================================================================== */


/* ==========================================================================
   BAGIAN A. DROP TRIGGER AVGCOST LAMA (AMAN)
   ==========================================================================
   Loop pg_trigger, drop dinamis. Tidak error jika tabel/trigger
   tidak ada. Hanya menyasar fungsi avgcost lama.
   ========================================================================== */

DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT
            n.nspname  AS schema_name,
            c.relname  AS table_name,
            t.tgname   AS trigger_name,
            p.proname  AS function_name
        FROM pg_trigger t
        JOIN pg_class c      ON c.oid = t.tgrelid
        JOIN pg_namespace n  ON n.oid = c.relnamespace
        JOIN pg_proc p       ON p.oid = t.tgfoid
        WHERE NOT t.tgisinternal
          AND p.proname IN (
              'fn_stkblc_avgcost_trigger',
              'fn_update_avgcost',
              'tr_rebuild_avgcost'
          )
    LOOP
        EXECUTE format(
            'DROP TRIGGER IF EXISTS %I ON %I.%I',
            r.trigger_name, r.schema_name, r.table_name
        );
        RAISE NOTICE 'Dropped trigger %.% on %.% (fungsi %)',
            r.schema_name, r.trigger_name,
            r.schema_name, r.table_name,
            r.function_name;
    END LOOP;

    IF NOT FOUND THEN
        RAISE NOTICE 'Tidak ada trigger avgcost lama yang ditemukan.';
    END IF;
END;
$$;


/* ==========================================================================
   BAGIAN B. DROP FUNGSI AVGCOST LAMA (AMAN)
   ==========================================================================
   Tanpa CASCADE. Jika ada dependensi, fungsi TIDAK di-drop dan
   muncul NOTICE berisi objek yang bergantung. Perbaiki manual,
   lalu jalankan ulang file ini.
   ========================================================================== */

DO $$
DECLARE
    r RECORD;
    v_dep TEXT;
BEGIN
    FOR r IN
        SELECT unnest(ARRAY[
            'sc_trx.fn_recalculate_all_avgcost()',
            'sc_trx.fn_recalculate_avgcost(text)',
            'sc_trx.fn_recalculate_avgcost_group(text,text,text)',
            'sc_trx.fn_stkblc_avgcost_trigger()',
            'sc_trx.fn_update_avgcost()',
            'sc_trx.sp_rebuild_avgcost(character varying,character varying,character varying)',
            'sc_trx.sp_rebuild_avgcost_item_all(character varying)',
            'sc_trx.sp_rebuild_avgcost_snapshot(character varying,character varying,character varying,character)',
            'sc_trx.tr_rebuild_avgcost()'
        ]) AS fn_signature
    LOOP
        BEGIN
            EXECUTE format('DROP FUNCTION IF EXISTS %s', r.fn_signature);
            RAISE NOTICE 'Dropped function %', r.fn_signature;
        EXCEPTION
            WHEN dependent_objects_still_exist THEN
                SELECT string_agg(
                           d.classid::regclass::text || ':' || d.objid::text,
                           ', '
                       )
                INTO v_dep
                FROM pg_depend d
                WHERE d.refobjid = r.fn_signature::regprocedure
                  AND d.deptype = 'n';

                RAISE NOTICE
                    'SKIP drop % — masih ada dependensi: %. Perbaiki manual lalu jalankan ulang.',
                    r.fn_signature, COALESCE(v_dep, '(unknown)');
            WHEN undefined_function THEN
                RAISE NOTICE 'Skip (tidak ada): %', r.fn_signature;
        END;
    END LOOP;
END;
$$;


/* ==========================================================================
   BAGIAN C. HELPER NORMALISASI (IMMUTABLE)
   ==========================================================================
   Dipakai oleh index functional. IMMUTABLE agar PostgreSQL
   menerima ekspresi index.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_trx.fn_norm_text(p_value TEXT)
RETURNS TEXT
LANGUAGE SQL
IMMUTABLE
AS $$
    SELECT BTRIM(COALESCE(p_value, ''));
$$;


/* ==========================================================================
   BAGIAN D. FUNGSI RENEWAL: AVERAGE COST
   ==========================================================================
   fn_avgcost_stkblc(idbarang, batch, idunit, docdate, status)

   Moving average kumulatif s/d docdate.
   Nilai IN  : totalcost, fallback qty_in * unitcost
   Nilai OUT : qty_out * avg berjalan (dihitung)
   Read-only terhadap stkblc.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_trx.fn_avgcost_stkblc
(
    p_idbarang TEXT,
    p_batch    TEXT,
    p_idunit   TEXT,
    p_docdate  DATE,
    p_status   TEXT DEFAULT 'F'
)
RETURNS NUMERIC(18,6)
LANGUAGE SQL
STABLE
AS $$
    WITH rec AS
    (
        SELECT
            docdate,
            trxdate,
            id,
            type_in_out,
            qty_in,
            qty_out,

            CASE
                WHEN type_in_out = 'IN' THEN
                    COALESCE(
                        NULLIF(totalcost, 0),
                        qty_in * COALESCE(unitcost, 0),
                        0
                    )
                ELSE 0
            END AS nilai_in
        FROM sc_trx.stkblc
        WHERE sc_trx.fn_norm_text(idbarang::TEXT)
              = sc_trx.fn_norm_text(p_idbarang)
          AND sc_trx.fn_norm_text(batch::TEXT)
              = sc_trx.fn_norm_text(p_batch)
          AND sc_trx.fn_norm_text(idunit::TEXT)
              = sc_trx.fn_norm_text(p_idunit)
          AND sc_trx.fn_norm_text(type_in_out::TEXT) IN ('IN','OUT')
          AND sc_trx.fn_norm_text(journal_type::TEXT) NOT IN
              ('TRFWHS','BINMOV','BRNTRF')
          AND sc_trx.fn_norm_text(status::TEXT)
              = sc_trx.fn_norm_text(p_status)
          AND docdate <= p_docdate
    ),
    win AS
    (
        SELECT
            *,
            COALESCE(
                SUM(CASE WHEN type_in_out='IN' THEN qty_in ELSE -qty_out END)
                    OVER (ORDER BY docdate, trxdate, id
                          ROWS BETWEEN UNBOUNDED PRECEDING AND 1 PRECEDING),
                0
            ) AS qty_prev,
            COALESCE(
                SUM(nilai_in)
                    OVER (ORDER BY docdate, trxdate, id
                          ROWS BETWEEN UNBOUNDED PRECEDING AND 1 PRECEDING),
                0
            ) AS nilai_prev
        FROM rec
    ),
    calc AS
    (
        SELECT
            *,
            CASE WHEN qty_prev > 0 THEN nilai_prev / qty_prev ELSE 0 END
                AS avg_sebelum,
            CASE
                WHEN type_in_out = 'OUT' THEN
                    qty_out *
                    CASE WHEN qty_prev > 0 THEN nilai_prev / qty_prev ELSE 0 END
                ELSE 0
            END AS nilai_out_calc
        FROM win
    ),
    final AS
    (
        SELECT
            SUM(CASE WHEN type_in_out='IN' THEN qty_in ELSE -qty_out END)
                AS qty_saldo,
            SUM(nilai_in) - SUM(nilai_out_calc)
                AS nilai_saldo
        FROM calc
    )
    SELECT
        CASE WHEN qty_saldo > 0
             THEN ROUND(nilai_saldo / qty_saldo, 6)
             ELSE 0
        END
    FROM final;
$$;


/* ==========================================================================
   BAGIAN E. FUNGSI RENEWAL: HPP PER BARIS
   ==========================================================================
   HPP = qty * fn_avgcost_stkblc(...)
   Fallback ke harga transaksi jika avg = 0.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_trx.fn_hpp_transaction_line
(
    p_idbarang TEXT,
    p_batch    TEXT,
    p_idunit   TEXT,
    p_docdate  DATE,
    p_qty      NUMERIC,
    p_harga    NUMERIC,
    p_status   TEXT DEFAULT 'F'
)
RETURNS NUMERIC(18,6)
LANGUAGE plpgsql
STABLE
AS $$
DECLARE
    v_avg NUMERIC(18,6);
BEGIN
    v_avg := sc_trx.fn_avgcost_stkblc(
                 p_idbarang, p_batch, p_idunit, p_docdate, p_status);

    IF v_avg IS NULL OR v_avg = 0 THEN
        v_avg := COALESCE(p_harga, 0);
    END IF;

    RETURN ROUND(COALESCE(p_qty, 0) * v_avg, 6);
END;
$$;


/* ==========================================================================
   BAGIAN F. INDEX PENDUKUNG
   ==========================================================================
   Memakai fn_norm_text (IMMUTABLE) agar index diterima PostgreSQL.
   ========================================================================== */

CREATE INDEX IF NOT EXISTS idx_stkblc_avgcost
ON sc_trx.stkblc
(
    (sc_trx.fn_norm_text(idbarang::TEXT)),
    (sc_trx.fn_norm_text(batch::TEXT)),
    (sc_trx.fn_norm_text(idunit::TEXT)),
    (sc_trx.fn_norm_text(status::TEXT)),
    docdate,
    trxdate,
    id
);


/* ==========================================================================
   BAGIAN G. VIEW AUDIT
   ==========================================================================
   Transfer (TRFWHS/BINMOV/BRNTRF) tidak dimasukkan.
   ========================================================================== */

CREATE OR REPLACE VIEW sc_trx.v_avgcost_snapshot AS
SELECT
    t.id,
    t.uniqueid,
    t.docno,
    t.docdate,
    t.idbarang,
    t.batch,
    t.idunit,
    t.qty,
    t.harga,
    sc_trx.fn_avgcost_stkblc(
        t.idbarang, t.batch, t.idunit, t.docdate
    ) AS avg_cost,
    sc_trx.fn_hpp_transaction_line(
        t.idbarang, t.batch, t.idunit, t.docdate, t.qty, t.harga
    ) AS hpp
FROM sc_trx.transaction_dt t
WHERE t.journal_type IN (
    'SALESX','SALRET','DELIVR','DELRET',
    'WOISSU','WORETN','WORECV','WORETR',
    'SCRAPP','SCRREV','WASTEX','REWORK',
    'RWISSU','RWRECV','BYPROD','COPROD','BYRETN',
    'SBISSU','SBRETN','SBRECV','QREJCT'
);


/* ==========================================================================
   BAGIAN H. VERIFIKASI (SELECT, AMAN)
   ========================================================================== */

/* H.1 Trigger avgcost lama harus 0 baris */
SELECT
    'H.1 trigger avgcost tersisa' AS check_name,
    n.nspname, c.relname, t.tgname, p.proname
FROM pg_trigger t
JOIN pg_class c      ON c.oid = t.tgrelid
JOIN pg_namespace n  ON n.oid = c.relnamespace
JOIN pg_proc p       ON p.oid = t.tgfoid
WHERE NOT t.tgisinternal
  AND p.proname ILIKE '%avgcost%';

/* H.2 Fungsi avgcost: hanya fn_avgcost_stkblc & fn_hpp_transaction_line */
SELECT
    'H.2 fungsi avgcost/hpp' AS check_name,
    n.nspname, p.proname
FROM pg_proc p
JOIN pg_namespace n ON n.oid = p.pronamespace
WHERE n.nspname = 'sc_trx'
  AND (p.proname ILIKE '%avgcost%' OR p.proname ILIKE '%hpp%')
ORDER BY p.proname;

/* H.3 Konsistensi totalcost vs qty_in * unitcost */
SELECT
    'H.3 konsistensi totalcost' AS check_name,
    idbarang, batch, idunit, qty_in, unitcost, totalcost,
    ROUND(qty_in * unitcost, 2)             AS qty_x_unit,
    ROUND(totalcost - qty_in * unitcost, 2) AS selisih
FROM sc_trx.stkblc
WHERE sc_trx.fn_norm_text(type_in_out::TEXT) = 'IN'
  AND qty_in > 0
  AND sc_trx.fn_norm_text(status::TEXT) = 'F'
LIMIT 20;

/* H.4 Bandingkan avg cost fungsi vs agregasi manual (IN saja) */
SELECT
    'H.4 avg fn vs manual' AS check_name,
    sc_trx.fn_avgcost_stkblc(
        '01040401000066','','PCS','2026-12-31'
    ) AS avg_fn,
    (
        SELECT ROUND(SUM(totalcost) / NULLIF(SUM(qty_in), 0), 6)
        FROM sc_trx.stkblc
        WHERE sc_trx.fn_norm_text(idbarang::TEXT) = '01040401000066'
          AND sc_trx.fn_norm_text(batch::TEXT)    = ''
          AND sc_trx.fn_norm_text(idunit::TEXT)   = 'PCS'
          AND sc_trx.fn_norm_text(type_in_out::TEXT) = 'IN'
          AND sc_trx.fn_norm_text(journal_type::TEXT) NOT IN
              ('TRFWHS','BINMOV','BRNTRF')
          AND sc_trx.fn_norm_text(status::TEXT) = 'F'
          AND docdate <= '2026-12-31'
    ) AS avg_manual;

/* H.5 Transfer tidak mempengaruhi avg cost */
SELECT
    'H.5 transfer tidak menggeser avg' AS check_name,
    sc_trx.fn_avgcost_stkblc(
        '01040401000066','','PCS','2026-12-01'
    ) AS avg_sebelum,
    sc_trx.fn_avgcost_stkblc(
        '01040401000066','','PCS','2026-12-31'
    ) AS avg_sesudah;

/* H.6 Snapshot HPP per transaksi */
SELECT
    'H.6 snapshot hpp' AS check_name,
    *
FROM sc_trx.v_avgcost_snapshot
WHERE idbarang = '01040401000066'
  AND sc_trx.fn_norm_text(batch::TEXT)  = ''
  AND sc_trx.fn_norm_text(idunit::TEXT) = 'PCS'
ORDER BY docdate, id;


/* ==========================================================================
   SELESAI
   ==========================================================================
   Setelah file ini sukses:
   1. Pastikan H.1 = 0 baris, H.2 hanya fn_avgcost_stkblc &
      fn_hpp_transaction_line.
   2. Arahkan generator jurnal TAHAP 16 ke:
         fn_hpp_transaction_line(idbarang, batch, idunit,
                                 docdate, qty, harga [, status])
   3. stkblc_avgcost tidak dipakai lagi, tetapi tidak di-drop.
   4. sc_mst.tr_mst_standart_cost_mst tidak di-drop.
   ========================================================================== */