/* =====================================================================================
   FILE   : assets/sql/procedure_rebalance_persediaan.sql
   DB     : PostgreSQL - schema sc_trx
   TOPIK  : KOREKSI / HITUNG ULANG NILAI PERSEDIAAN (HPP) PER PERIODE
            DENGAN PILIHAN JENIS TRANSAKSI (MENU I.T.D.99 - REBALANCE TOOLS)

   OBJEK  : PROCEDURE sc_trx.procedure_rebalance_persediaan(
                p_periode VARCHAR,          -- 'YYYYMM' atau 'YYMM'
                p_scope   VARCHAR DEFAULT 'ALL',
                p_mode    VARCHAR DEFAULT 'PREVIEW')

   -------------------------------------------------------------------------------------
   SCOPE (p_scope, boleh gabungan dipisah koma)
   -------------------------------------------------------------------------------------
   'PENERIMAAN'  : baris IN non-transfer. Nilai stok diselaraskan dengan dokumen asal
                   sc_trx.transaction_dt (harga/nilai). Nilai penerimaan adalah SUMBER
                   nilai persediaan, jadi yang dikoreksi adalah salinan di sc_trx.stkblc
                   (bisa melenceng karena trigger posting memakai stkblc_avgcost).
   'PENGELUARAN' : baris OUT non-transfer, bukan pemakaian & bukan produksi.
   'PEMAKAIAN'   : baris OUT pemakaian barang (journal_type STKOUT / doctype PMKBRG dll).
   'PRODUKSI'    : baris OUT penggunaan barang produksi
                   (journal_type WOISSU / doctype MATERIALRELEASE dll).
   'ALL'         : seluruh OUT non-transfer (PENGELUARAN + PEMAKAIAN + PRODUKSI).
                   Penerimaan TIDAK ikut pada mode ALL (sama dengan prosedur HPP lama);
                   tambahkan 'PENERIMAAN' bila ingin ikut, mis. 'ALL,PENERIMAAN'.

   -------------------------------------------------------------------------------------
   DASAR PERHITUNGAN (RATA-RATA BERGERAK)
   -------------------------------------------------------------------------------------
   Kunci stok   : idbarang + idlocation + batch  (BTRIM + UPPER, batch NULL = '')
   Urutan baris : docdate, trxdate, idsort, id
   Saldo awal   : snapshot periode sebelumnya (stkblc_snapshot) bila ada, jika tidak
                  diagregasi dari sc_trx.stkblc sebelum tanggal awal periode.
   Masuk (IN)   : nilai = COALESCE(totalcost, qty_in * unitcost, 0)
                  (masuk TRANSFER dinilai pada rata-rata berjalan gudang tujuan)
   Keluar (OUT) : HPP = saldo_nilai / saldo_qty (sebelum baris dihitung)
                  harga_baru = ROUND(HPP, 4)
                  nilai_baru = ROUND(harga_baru * qty_out, 2)
   Stok minus   : dipakai rata-rata terakhir yang sah (avg_ref) agar nilai tidak 0.

   -------------------------------------------------------------------------------------
   BARIS YANG TIDAK DIUBAH (dilaporkan lewat NOTICE)
   -------------------------------------------------------------------------------------
   - TRANSFER (TRFWHS / BINMOV / BRNTRF): qty ikut dihitung, nilai TIDAK diubah.
     Perbaikan nilai transfer berpasangan memakai sc_trx.fn_fix_transfer_location(docno).
   - Valas (currcode <> 'IDR' atau kurs <> 1).
   - qty keluar <= 0, tanpa transaction_dt, atau stok minus tanpa rata-rata.
   - Kategori yang TIDAK dipilih pada p_scope (saldo memakai nilai tersimpan).

   -------------------------------------------------------------------------------------
   DML SAAT p_mode = 'APPLY'
   -------------------------------------------------------------------------------------
   PENERIMAAN : sc_trx.stkblc.unitcost, totalcost  <- transaction_dt.harga, nilai
   PENGELUARAN/PEMAKAIAN/PRODUKSI :
     1. sc_trx.transaction_dt.harga, nilai (bruto/dpp/total/nilai_trans bila sama)
     2. sc_trx.stkblc.unitcost, pricelst_out, totalcost
     3. dokumen asal (source_table) bila punya uniqueid+harga+nilai
     4. sc_trx.stkblc_avgcost di-refresh untuk kunci yang berubah
     5. jurnal dibatalkan (fn_reverse_accounting_transaction) lalu diposting ulang
        (fn_post_accounting_transaction) untuk transaksi keluar yang dikoreksi
   Semua scope : sc_trx.stkblc_snapshot periode di-upsert (saldo awal bulan berikutnya).
   Prosedur TIDAK melakukan COMMIT -> satu transaksi atomik dari pemanggil.

   -------------------------------------------------------------------------------------
   CATATAN PENTING
   -------------------------------------------------------------------------------------
   - Jalankan PREVIEW lebih dahulu dan BACKUP (bagian 5) sebelum APPLY.
   - Mulai dari periode paling awal yang salah (saldo awal berantai ke bulan berikut).
   - Periode tertutup (closeperiod flagproses='TUTUP' / status CLOSED) DITOLAK.
   - Update sc_trx.stkblc menjalankan trigger trg_update_stkgdw (rekap sc_mst.stkgdw).
   - Setelah APPLY pemakaian/produksi, harga MR tidak lagi sama dengan standart cost WO
     (memang tujuan koreksi: memakai nilai persediaan / HPP rata-rata).
   - File ini hanya skrip; TIDAK dijalankan otomatis oleh aplikasi.

   -------------------------------------------------------------------------------------
   CARA PAKAI
   -------------------------------------------------------------------------------------
   -- 1) PREVIEW (tidak mengubah data)
   CALL sc_trx.procedure_rebalance_persediaan('202612', 'PEMAKAIAN,PRODUKSI');
   -- 2) BACKUP (bagian 5)
   -- 3) APPLY
   CALL sc_trx.procedure_rebalance_persediaan('202612', 'PEMAKAIAN,PRODUKSI', 'APPLY');
   -- 4) VERIFIKASI (bagian 3) -> sisa beda harus 0
   ===================================================================================== */


/* =====================================================================================
   1. PROCEDURE UTAMA
   ===================================================================================== */

CREATE OR REPLACE PROCEDURE sc_trx.procedure_rebalance_persediaan(
    p_periode VARCHAR,
    p_scope   VARCHAR DEFAULT 'ALL',
    p_mode    VARCHAR DEFAULT 'PREVIEW'
)
LANGUAGE plpgsql
AS $procedure$
DECLARE
    /* ---------------------------------------------------------------
       KONSTANTA
       --------------------------------------------------------------- */
    c_tol       CONSTANT NUMERIC(18,4) := 0.01;
    c_transfer  CONSTANT TEXT[] := ARRAY['TRFWHS','BINMOV','BRNTRF'];
    c_produksi  CONSTANT TEXT[] := ARRAY['MATERIALRELEASE','WORKORDERISSUE','WORKORDER',
                                         'PRODUKSI','MR','WIPISSUE'];
    c_pemakaian CONSTANT TEXT[] := ARRAY['PMKBRG','PEMAKAIAN','PEMAKAIANBRG',
                                         'BKUAR','BONKELUAR'];

    /* ---------------------------------------------------------------
       PERIODE, MODE, SCOPE
       --------------------------------------------------------------- */
    v_periode      TEXT;
    v_mode         TEXT;
    v_scope_raw    TEXT;
    v_scopes       TEXT[];
    v_scope_bad    TEXT;
    v_tgl_awal     DATE;
    v_tgl_akhir    DATE;
    v_periode_prev TEXT;
    v_n_data       BIGINT;
    v_flagproses   TEXT;
    v_statusclose  TEXT;

    /* ---------------------------------------------------------------
       SALDO BERJALAN PER KUNCI STOK
       --------------------------------------------------------------- */
    v_key          TEXT;
    v_key_prev     TEXT := '~';
    v_qty          NUMERIC(18,4) := 0;
    v_nilai        NUMERIC(18,2) := 0;
    v_qty_awal     NUMERIC(18,4);
    v_nilai_awal   NUMERIC(18,2);
    v_n_awl_snap   INTEGER := 0;
    v_n_awl_ledger INTEGER := 0;

    /* ---------------------------------------------------------------
       PERHITUNGAN PER BARIS
       --------------------------------------------------------------- */
    v_avg          NUMERIC(18,6);
    v_avg_ref      NUMERIC(18,6) := 0;
    v_harga_baru   NUMERIC(18,4);
    v_nilai_baru   NUMERIC(18,4);
    v_nilai_masuk  NUMERIC(18,4);
    v_nilai_keluar NUMERIC(18,4);
    v_harga_dt     NUMERIC(18,4);
    v_nilai_dt     NUMERIC(18,4);
    v_in_scope     BOOLEAN;

    /* ---------------------------------------------------------------
       KUMPULAN KOREKSI (jsonb, tanpa tabel bantu)
       --------------------------------------------------------------- */
    v_fix          JSONB   := '[]'::JSONB;   -- OUT : pengeluaran/pemakaian/produksi
    v_fix_in       JSONB   := '[]'::JSONB;   -- IN  : penerimaan
    v_n_fix_out    INTEGER := 0;
    v_n_fix_in     INTEGER := 0;

    /* saldo akhir per kunci (snapshot & refresh avgcost) */
    v_saldo        JSONB   := '[]'::JSONB;
    v_ada_saldo    BOOLEAN := FALSE;
    v_k_b          VARCHAR;
    v_k_l          VARCHAR;
    v_k_c          VARCHAR;

    /* ---------------------------------------------------------------
       STATISTIK
       --------------------------------------------------------------- */
    v_n_baris      INTEGER := 0;
    v_n_masuk      INTEGER := 0;
    v_n_keluar     INTEGER := 0;
    v_n_sesuai     INTEGER := 0;
    v_n_in_sesuai  INTEGER := 0;
    v_n_fix_peng   INTEGER := 0;
    v_n_fix_pakai  INTEGER := 0;
    v_n_fix_prod   INTEGER := 0;
    v_n_fix_terima INTEGER := 0;
    v_n_transfer   INTEGER := 0;
    v_n_minus      INTEGER := 0;
    v_n_valas      INTEGER := 0;
    v_n_tanpa_dt   INTEGER := 0;
    v_n_qty_nol    INTEGER := 0;
    v_n_out_luar   INTEGER := 0;
    v_nilai_lama   NUMERIC(18,2) := 0;
    v_nilai_lama_b NUMERIC(18,2) := 0;
    v_nilai_baru_t NUMERIC(18,2) := 0;
    v_nilai_in_lama NUMERIC(18,2) := 0;
    v_nilai_in_baru NUMERIC(18,2) := 0;
    v_n_row        INTEGER;

    /* ---------------------------------------------------------------
       LAIN-LAIN
       --------------------------------------------------------------- */
    v_tbl          TEXT;
    v_n_col        INTEGER;
    v_dummy        INTEGER := 0;
    r              RECORD;
BEGIN

    /* ===============================================================
       0. VALIDASI MODE + SCOPE
       =============================================================== */
    v_mode := UPPER(BTRIM(COALESCE(p_mode, 'PREVIEW')));
    IF v_mode NOT IN ('PREVIEW','APPLY') THEN
        RAISE EXCEPTION 'p_mode harus PREVIEW atau APPLY (dikirim: %)', p_mode;
    END IF;

    v_scope_raw := UPPER(BTRIM(COALESCE(p_scope, 'ALL')));
    IF v_scope_raw = '' THEN
        v_scope_raw := 'ALL';
    END IF;

    SELECT ARRAY(
               SELECT DISTINCT BTRIM(x)
                 FROM unnest(string_to_array(v_scope_raw, ',')) AS x
                WHERE BTRIM(x) <> ''
           )
      INTO v_scopes;

    IF COALESCE(cardinality(v_scopes), 0) = 0 THEN
        v_scopes := ARRAY['ALL'];
    END IF;

    SELECT x
      INTO v_scope_bad
      FROM unnest(v_scopes) AS x
     WHERE x NOT IN ('ALL','PENERIMAAN','PENGELUARAN','PEMAKAIAN','PRODUKSI')
     LIMIT 1;

    IF v_scope_bad IS NOT NULL THEN
        RAISE EXCEPTION
            'p_scope tidak dikenal: %. Pilihan: ALL, PENERIMAAN, PENGELUARAN, PEMAKAIAN, PRODUKSI (boleh gabungan dipisah koma).',
            v_scope_bad;
    END IF;

    /* ===============================================================
       1. VALIDASI PERIODE
       =============================================================== */
    v_periode := BTRIM(COALESCE(p_periode, ''));

    IF v_periode ~ '^[0-9]{6}$' THEN
        v_tgl_awal := to_date(v_periode || '01', 'YYYYMMDD');
    ELSIF v_periode ~ '^[0-9]{4}$' THEN
        v_periode  := '20' || v_periode;
        v_tgl_awal := to_date(v_periode || '01', 'YYYYMMDD');
    ELSE
        RAISE EXCEPTION 'Format periode harus YYYYMM (contoh 202612) atau YYMM (contoh 2612). Dikirim: %', p_periode;
    END IF;

    IF to_char(v_tgl_awal, 'YYYYMM') <> v_periode THEN
        RAISE EXCEPTION 'Periode tidak valid: % (bulan harus 01-12)', p_periode;
    END IF;

    v_tgl_akhir    := (v_tgl_awal + INTERVAL '1 month')::DATE;
    v_periode_prev := to_char((v_tgl_awal - INTERVAL '1 month')::DATE, 'YYYYMM');

    /* ===============================================================
       2. PENGAMAN : PERIODE SUDAH DITUTUP
       =============================================================== */
    SELECT BTRIM(cp.flagproses),
           BTRIM(COALESCE(cp.status_closing, ''))
      INTO v_flagproses, v_statusclose
      FROM sc_trx.closeperiod cp
     WHERE BTRIM(cp.periode) IN (v_periode, RIGHT(v_periode, 4))
     ORDER BY cp.idurut DESC
     LIMIT 1;

    IF COALESCE(v_flagproses, '') = 'TUTUP'
       OR COALESCE(v_statusclose, '') = 'CLOSED' THEN
        RAISE EXCEPTION
            'Periode % sudah ditutup (flagproses=%, status=%). Buka kembali periode sebelum menghitung ulang persediaan.',
            v_periode, v_flagproses, v_statusclose;
    END IF;

    /* ===============================================================
       3. PENGAMAN : HARUS ADA DATA STOK PADA PERIODE
       =============================================================== */
    SELECT count(*)
      INTO v_n_data
      FROM sc_trx.stkblc s
     WHERE s.docdate >= v_tgl_awal
       AND s.docdate <  v_tgl_akhir
       AND UPPER(BTRIM(COALESCE(s.grouptype, 'STOCK'))) = 'STOCK';

    IF COALESCE(v_n_data, 0) = 0 THEN
        RAISE EXCEPTION 'Tidak ada baris sc_trx.stkblc pada periode % (% s/d %).',
            v_periode, v_tgl_awal, (v_tgl_akhir - 1);
    END IF;

    RAISE NOTICE '=== REBALANCE PERSEDIAAN periode % (% s/d %) scope % mode % ===',
        v_periode, v_tgl_awal, (v_tgl_akhir - 1), v_scope_raw, v_mode;

    /* ===============================================================
       4. HITUNG ULANG BERURUTAN PER KUNCI STOK
       ---------------------------------------------------------------
       Saldo berjalan memakai SELURUH baris periode (urutan tanggal),
       karena HPP baris keluar bergantung pada semua mutasi sebelumnya.
       p_scope hanya menentukan baris mana yang DITULIS ke database.
       =============================================================== */
    FOR r IN
        SELECT s.id,
               s.uniqueid,
               s.docno,
               s.source_table,
               s.source_id,
               s.source_line_id,
               UPPER(BTRIM(COALESCE(s.doctype::TEXT, '')))      AS doctype,
               UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) AS jtype,
               s.source_uniqueid,
               UPPER(BTRIM(s.type_in_out))                      AS tio,
               COALESCE(s.qty_in, 0)                            AS qty_in,
               COALESCE(s.qty_out, 0)                           AS qty_out,
               COALESCE(s.unitcost, 0)                          AS unitcost,
               COALESCE(s.totalcost, 0)                         AS totalcost,
               BTRIM(COALESCE(s.currcode, 'IDR'))               AS currcode,
               COALESCE(s.kurs, 1)                              AS kurs,
               s.idbarang,
               s.idlocation,
               COALESCE(s.batch, '')                            AS batch,
               UPPER(BTRIM(s.idbarang))                         AS k1,
               UPPER(BTRIM(s.idlocation))                       AS k2,
               UPPER(BTRIM(COALESCE(s.batch, '')))              AS k3,
               CASE
                   WHEN UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) = ANY (c_transfer)
                       THEN 'TRANSFER'
                   WHEN UPPER(BTRIM(s.type_in_out)) = 'IN'
                       THEN 'PENERIMAAN'
                   WHEN UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) = 'WOISSU'
                     OR UPPER(BTRIM(COALESCE(s.doctype::TEXT, ''))) = ANY (c_produksi)
                       THEN 'PRODUKSI'
                   WHEN UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) = 'STKOUT'
                     OR UPPER(BTRIM(COALESCE(s.doctype::TEXT, ''))) = ANY (c_pemakaian)
                       THEN 'PEMAKAIAN'
                   ELSE 'PENGELUARAN'
               END                                              AS kategori
          FROM sc_trx.stkblc s
         WHERE s.docdate >= v_tgl_awal
           AND s.docdate <  v_tgl_akhir
           AND UPPER(BTRIM(COALESCE(s.status, 'F'))) = 'F'
           AND UPPER(BTRIM(COALESCE(s.grouptype, 'STOCK'))) = 'STOCK'
         ORDER BY k1, k2, k3, s.docdate, s.trxdate, s.idsort, s.id
    LOOP

        /* ---------- ganti kunci stok -> ambil saldo awal ---------- */
        v_key := r.k1 || '|' || r.k2 || '|' || r.k3;

        IF v_key IS DISTINCT FROM v_key_prev THEN

            /* simpan saldo akhir kunci sebelumnya */
            IF v_ada_saldo THEN
                v_saldo := v_saldo || jsonb_build_object(
                    'idbarang',   v_k_b,
                    'idlocation', v_k_l,
                    'batch',      v_k_c,
                    'qty',        v_qty,
                    'nilai',      v_nilai
                );
            END IF;

            v_k_b       := r.idbarang;
            v_k_l       := r.idlocation;
            v_k_c       := r.batch;
            v_ada_saldo := TRUE;
            v_key_prev  := v_key;

            SELECT sn.qty, sn.total_value
              INTO v_qty_awal, v_nilai_awal
              FROM sc_trx.stkblc_snapshot sn
             WHERE BTRIM(sn.periode) = v_periode_prev
               AND UPPER(BTRIM(sn.idbarang))   = r.k1
               AND UPPER(BTRIM(sn.idlocation)) = r.k2
               AND UPPER(BTRIM(COALESCE(sn.batch, ''))) = r.k3
             LIMIT 1;

            IF FOUND THEN
                v_n_awl_snap := v_n_awl_snap + 1;
            ELSE
                SELECT COALESCE(SUM(x.qty_in - x.qty_out), 0),
                       COALESCE(SUM(x.nilai_in - x.nilai_out), 0)
                  INTO v_qty_awal, v_nilai_awal
                  FROM (
                        SELECT COALESCE(h.qty_in, 0)  AS qty_in,
                               COALESCE(h.qty_out, 0) AS qty_out,
                               CASE WHEN UPPER(BTRIM(h.type_in_out)) = 'IN'
                                    THEN COALESCE(NULLIF(h.totalcost, 0),
                                                  COALESCE(h.qty_in, 0) * COALESCE(h.unitcost, 0), 0)
                                    ELSE 0 END AS nilai_in,
                               CASE WHEN UPPER(BTRIM(h.type_in_out)) = 'OUT'
                                    THEN COALESCE(NULLIF(h.totalcost, 0),
                                                  COALESCE(h.qty_out, 0) * COALESCE(h.unitcost, 0), 0)
                                    ELSE 0 END AS nilai_out
                          FROM sc_trx.stkblc h
                         WHERE h.docdate < v_tgl_awal
                           AND UPPER(BTRIM(COALESCE(h.status, 'F'))) = 'F'
                           AND UPPER(BTRIM(COALESCE(h.grouptype, 'STOCK'))) = 'STOCK'
                           AND UPPER(BTRIM(h.idbarang))   = r.k1
                           AND UPPER(BTRIM(h.idlocation)) = r.k2
                           AND UPPER(BTRIM(COALESCE(h.batch, ''))) = r.k3
                       ) x;

                v_n_awl_ledger := v_n_awl_ledger + 1;
            END IF;

            v_qty   := COALESCE(v_qty_awal, 0);
            v_nilai := COALESCE(v_nilai_awal, 0);

            v_avg_ref := CASE WHEN v_qty > 0 AND v_nilai > 0
                              THEN ROUND(v_nilai / v_qty, 6)
                              ELSE 0 END;
        END IF;

        /* ---------- rata-rata berjalan ----------
           bila saldo qty sudah minus, dipakai rata-rata terakhir yang sah
           supaya baris keluar tetap bisa dinilai (bukan 0).              */
        IF v_qty > 0 THEN
            v_avg := ROUND(v_nilai / v_qty, 6);
        ELSIF v_avg_ref > 0 THEN
            v_avg := v_avg_ref;
        ELSE
            v_avg := NULL;
        END IF;

        v_in_scope := ('ALL' = ANY (v_scopes) AND r.tio = 'OUT')
                      OR (r.kategori = ANY (v_scopes));
        v_n_baris  := v_n_baris + 1;

        /* ---------- proses baris ---------- */
        v_nilai_keluar := 0;

        IF r.tio = 'IN' THEN

            /* ===== BARANG MASUK ===== */
            v_n_masuk := v_n_masuk + 1;

            IF r.jtype = ANY (c_transfer) THEN
                /* masuk TRANSFER : dinilai rata-rata berjalan (tidak diubah) */
                IF v_avg IS NOT NULL THEN
                    v_nilai_masuk := ROUND(ROUND(v_avg, 4) * r.qty_in, 2);
                ELSE
                    v_nilai_masuk := COALESCE(NULLIF(r.totalcost, 0), r.qty_in * r.unitcost, 0);
                END IF;
            ELSE
                /* masuk non-transfer : nilai tersimpan = nilai dokumen asal */
                v_nilai_masuk := COALESCE(NULLIF(r.totalcost, 0), r.qty_in * r.unitcost, 0);

                /* SCOPE PENERIMAAN : selaraskan salinan stkblc dengan dokumen asal */
                IF v_in_scope THEN
                    v_harga_dt := NULL;
                    v_nilai_dt := NULL;

                    SELECT dt.harga, dt.nilai
                      INTO v_harga_dt, v_nilai_dt
                      FROM sc_trx.transaction_dt dt
                     WHERE dt.uniqueid = r.uniqueid
                     LIMIT 1;

                    IF NOT FOUND OR COALESCE(v_nilai_dt, 0) <= 0 THEN
                        v_n_tanpa_dt := v_n_tanpa_dt + 1;
                    ELSE
                        v_harga_baru := COALESCE(NULLIF(v_harga_dt, 0),
                                                 ROUND(v_nilai_dt / NULLIF(r.qty_in, 0), 4));
                        v_nilai_baru := ROUND(v_nilai_dt, 2);

                        IF ABS(v_nilai_baru - r.totalcost) <= c_tol
                           AND ABS(COALESCE(v_harga_baru, 0) - r.unitcost) <= c_tol THEN
                            v_n_in_sesuai := v_n_in_sesuai + 1;
                        ELSE
                            v_n_fix_in     := v_n_fix_in + 1;
                            v_n_fix_terima := v_n_fix_terima + 1;
                            v_nilai_in_lama := v_nilai_in_lama + r.totalcost;
                            v_nilai_in_baru := v_nilai_in_baru + v_nilai_baru;

                            v_fix_in := v_fix_in || jsonb_build_object(
                                'uniqueid',    r.uniqueid,
                                'stkblc_id',   r.id,
                                'docno',       r.docno,
                                'doctype',     r.doctype,
                                'idbarang',    r.idbarang,
                                'idlocation',  r.idlocation,
                                'batch',       r.batch,
                                'kategori',    r.kategori,
                                'harga',       v_harga_baru,
                                'nilai',       v_nilai_baru
                            );
                        END IF;

                        /* saldo memakai nilai yang akan tersimpan */
                        v_nilai_masuk := v_nilai_baru;
                    END IF;
                END IF;
            END IF;

            v_qty   := v_qty + r.qty_in;
            v_nilai := v_nilai + v_nilai_masuk;

        ELSIF r.tio = 'OUT' THEN

            v_n_keluar     := v_n_keluar + 1;
            v_nilai_keluar := COALESCE(NULLIF(r.totalcost, 0), r.qty_out * r.unitcost, 0);

            IF v_qty <= 0 THEN
                v_n_minus := v_n_minus + 1;      /* stok minus (informasi) */
            END IF;

            IF r.qty_out <= 0 THEN
                v_n_qty_nol := v_n_qty_nol + 1;

            ELSIF r.jtype = ANY (c_transfer) THEN
                /* transfer keluar : dinilai pada rata-rata, TIDAK diubah */
                v_n_transfer := v_n_transfer + 1;
                IF v_avg IS NOT NULL THEN
                    v_nilai_keluar := ROUND(ROUND(v_avg, 4) * r.qty_out, 2);
                END IF;

            ELSIF r.currcode <> 'IDR' OR r.kurs <> 1 THEN
                v_n_valas := v_n_valas + 1;

            ELSIF NOT v_in_scope THEN
                /* kategori tidak dipilih : saldo memakai nilai tersimpan */
                v_n_out_luar := v_n_out_luar + 1;

            ELSIF v_avg IS NULL THEN
                /* tidak ada rata-rata & tidak ada rata-rata terakhir -> lewati */
                NULL;

            ELSE
                /* ---- HPP rata-rata berjalan sebelum baris ini ---- */
                v_harga_baru := ROUND(v_avg, 4);
                v_nilai_baru := ROUND(v_harga_baru * r.qty_out, 2);

                v_harga_dt := NULL;
                v_nilai_dt := NULL;

                SELECT dt.harga, dt.nilai
                  INTO v_harga_dt, v_nilai_dt
                  FROM sc_trx.transaction_dt dt
                 WHERE dt.uniqueid = r.uniqueid
                 LIMIT 1;

                IF NOT FOUND THEN
                    v_n_tanpa_dt := v_n_tanpa_dt + 1;

                ELSIF ABS(v_nilai_baru - COALESCE(v_nilai_dt, 0)) <= c_tol
                  AND ABS(v_harga_baru - COALESCE(v_harga_dt, 0)) <= c_tol
                  AND ABS(v_nilai_baru - r.totalcost) <= c_tol THEN
                    v_n_sesuai     := v_n_sesuai + 1;
                    v_nilai_keluar := v_nilai_baru;

                ELSE
                    v_n_fix_out    := v_n_fix_out + 1;
                    v_nilai_keluar := v_nilai_baru;
                    v_nilai_lama   := v_nilai_lama + COALESCE(v_nilai_dt, r.totalcost);
                    v_nilai_lama_b := v_nilai_lama_b + r.totalcost;
                    v_nilai_baru_t := v_nilai_baru_t + v_nilai_baru;

                    IF r.kategori = 'PEMAKAIAN' THEN
                        v_n_fix_pakai := v_n_fix_pakai + 1;
                    ELSIF r.kategori = 'PRODUKSI' THEN
                        v_n_fix_prod := v_n_fix_prod + 1;
                    ELSE
                        v_n_fix_peng := v_n_fix_peng + 1;
                    END IF;

                    v_fix := v_fix || jsonb_build_object(
                        'uniqueid',       r.uniqueid,
                        'stkblc_id',      r.id,
                        'docno',          r.docno,
                        'doctype',        r.doctype,
                        'kategori',       r.kategori,
                        'idbarang',       r.idbarang,
                        'idlocation',     r.idlocation,
                        'batch',          r.batch,
                        'source_table',   COALESCE(r.source_table, ''),
                        'source_uniqueid', COALESCE(r.source_uniqueid, ''),
                        'source_id',      r.source_id,
                        'source_line_id', r.source_line_id,
                        'harga',          v_harga_baru,
                        'nilai',          v_nilai_baru
                    );
                END IF;
            END IF;

            v_qty   := v_qty - r.qty_out;
            v_nilai := v_nilai - v_nilai_keluar;

        END IF;

        /* simpan rata-rata terakhir yang sah (dipakai bila stok minus) */
        IF v_qty > 0 AND v_nilai > 0 THEN
            v_avg_ref := ROUND(v_nilai / v_qty, 6);
        END IF;

    END LOOP;

    /* saldo akhir kunci terakhir */
    IF v_ada_saldo THEN
        v_saldo := v_saldo || jsonb_build_object(
            'idbarang',   v_k_b,
            'idlocation', v_k_l,
            'batch',      v_k_c,
            'qty',        v_qty,
            'nilai',      v_nilai
        );
    END IF;

    /* ===============================================================
       5. RINGKASAN
       =============================================================== */
    RAISE NOTICE 'baris=% masuk=% keluar=% | out sesuai=% beda=% | in sesuai=% beda=%',
        v_n_baris, v_n_masuk, v_n_keluar, v_n_sesuai, v_n_fix_out, v_n_in_sesuai, v_n_fix_in;
    RAISE NOTICE 'baris beda per kategori : penerimaan=% pengeluaran=% pemakaian=% produksi=%',
        v_n_fix_terima, v_n_fix_peng, v_n_fix_pakai, v_n_fix_prod;
    RAISE NOTICE 'dilewati : transfer=% stok_minus=% valas=% qty_nol=% tanpa_dt=% di_luar_scope=%',
        v_n_transfer, v_n_minus, v_n_valas, v_n_qty_nol, v_n_tanpa_dt, v_n_out_luar;
    RAISE NOTICE 'saldo awal : dari snapshot=% kunci, dari ledger=% kunci',
        v_n_awl_snap, v_n_awl_ledger;
    RAISE NOTICE 'keluar beda : nilai transaction_dt=% | nilai stkblc=% -> hasil hitung=%',
        v_nilai_lama, v_nilai_lama_b, v_nilai_baru_t;
    RAISE NOTICE 'penerimaan beda : nilai stkblc=% -> nilai dokumen=%',
        v_nilai_in_lama, v_nilai_in_baru;

    /* ===============================================================
       6. MODE PREVIEW BERHENTI DI SINI
       =============================================================== */
    IF v_mode <> 'APPLY' THEN
        RAISE NOTICE 'MODE PREVIEW : tidak ada data yang diubah.';
        RAISE NOTICE 'Jalankan ulang dengan mode APPLY untuk menyimpan koreksi.';
        RETURN;
    END IF;

    /* ===============================================================
       7. APPLY : PERUBAHAN DATA
       ---------------------------------------------------------------
       7.0. PENERIMAAN : samakan salinan stkblc dengan dokumen asal
            (tidak mengubah transaction_dt -> jurnal masuk tidak berubah).
       =============================================================== */
    IF v_n_fix_in > 0 THEN
        UPDATE sc_trx.stkblc s
           SET unitcost  = f.harga,
               totalcost = f.nilai
          FROM jsonb_to_recordset(v_fix_in) AS f(uniqueid TEXT, harga NUMERIC, nilai NUMERIC)
         WHERE s.uniqueid = f.uniqueid
           AND UPPER(BTRIM(COALESCE(s.type_in_out::TEXT, ''))) = 'IN';
        GET DIAGNOSTICS v_n_row = ROW_COUNT;
        RAISE NOTICE '7.0 stkblc penerimaan diselaraskan : % baris', v_n_row;
    END IF;

    IF v_n_fix_out = 0 THEN
        RAISE NOTICE 'Tidak ada baris keluar yang perlu diubah.';
    END IF;

    IF v_n_fix_out > 0 THEN

        /* -----------------------------------------------------------
           7.1. Pastikan stkblc_avgcost tersedia untuk kunci yang diubah
                (fn_post_stkblc_from_transaction melakukan RAISE EXCEPTION
                 bila avgcost tidak ada). Nilai akan di-refresh di 7.5.
           ----------------------------------------------------------- */
        INSERT INTO sc_trx.stkblc_avgcost
            (idbarang, idlocation, batch, qty, total_value, avg_cost, unit, updated_at)
        SELECT DISTINCT ON (
                   UPPER(BTRIM(f ->> 'idbarang')),
                   UPPER(BTRIM(f ->> 'idlocation')),
                   UPPER(BTRIM(COALESCE(f ->> 'batch', ''))))
               f ->> 'idbarang',
               f ->> 'idlocation',
               COALESCE(f ->> 'batch', ''),
               0, 0,
               (f ->> 'harga')::NUMERIC,
               '',
               CURRENT_TIMESTAMP
          FROM jsonb_array_elements(v_fix) f
         ORDER BY UPPER(BTRIM(f ->> 'idbarang')),
                  UPPER(BTRIM(f ->> 'idlocation')),
                  UPPER(BTRIM(COALESCE(f ->> 'batch', '')))
        ON CONFLICT (idbarang, idlocation, batch) DO NOTHING;
        GET DIAGNOSTICS v_dummy = ROW_COUNT;
        RAISE NOTICE '7.1 avgcost dipastikan ada : % kunci baru', v_dummy;

        /* -----------------------------------------------------------
           7.2. TRANSAKSI ASLI : sc_trx.transaction_dt
                (trigger trg_transaction_stock akan membangun ulang
                 stkblc, trg_zz_transaction_accounting membangun ulang
                 jurnal, tr_transaction_dt_sync_hd menyelaraskan hd)
           ----------------------------------------------------------- */
        UPDATE sc_trx.transaction_dt dt
           SET harga   = f.harga,
               nilai   = f.nilai,
               bruto   = CASE WHEN COALESCE(dt.bruto, 0) = COALESCE(dt.nilai, 0)
                              THEN f.nilai ELSE dt.bruto END,
               dpp     = CASE WHEN COALESCE(dt.dpp, 0) = COALESCE(dt.nilai, 0)
                              THEN f.nilai ELSE dt.dpp END,
               total   = CASE WHEN COALESCE(dt.total, 0) = COALESCE(dt.nilai, 0)
                              THEN f.nilai ELSE dt.total END,
               nilai_trans = CASE WHEN COALESCE(dt.nilai_trans, 0) = COALESCE(dt.nilai, 0)
                                  THEN f.nilai ELSE dt.nilai_trans END,
               updatedby   = 'SYS-REBALANCE',
               updateddate = CURRENT_TIMESTAMP
          FROM jsonb_to_recordset(v_fix) AS f(uniqueid TEXT, harga NUMERIC, nilai NUMERIC)
         WHERE dt.uniqueid = f.uniqueid
           AND UPPER(BTRIM(COALESCE(dt.type_in_out::TEXT, ''))) = 'OUT';
        GET DIAGNOSTICS v_n_row = ROW_COUNT;
        RAISE NOTICE '7.2 transaction_dt diperbarui : % baris', v_n_row;

        /* -----------------------------------------------------------
           7.3. KARTU STOK : sc_trx.stkblc (disamakan dengan hasil hitung;
                trigger 7.2 memakai stkblc_avgcost, bisa beda tipis)
           ----------------------------------------------------------- */
        UPDATE sc_trx.stkblc s
           SET unitcost     = f.harga,
               pricelst_out = f.harga,
               totalcost    = f.nilai
          FROM jsonb_to_recordset(v_fix) AS f(uniqueid TEXT, harga NUMERIC, nilai NUMERIC)
         WHERE s.uniqueid = f.uniqueid
           AND UPPER(BTRIM(COALESCE(s.type_in_out::TEXT, ''))) = 'OUT';
        GET DIAGNOSTICS v_n_row = ROW_COUNT;
        RAISE NOTICE '7.3 stkblc nilai keluar disamakan : % baris', v_n_row;

        /* -----------------------------------------------------------
           7.4. DOKUMEN ASAL (source_table) BILA MENYIMPAN HARGA
                Material Release tidak punya kolom harga/nilai, sehingga
                untuk MR cukup transaction_dt + stkblc di atas.
           ----------------------------------------------------------- */
        FOR r IN
            SELECT f.uniqueid,
                   f.source_table,
                   f.source_uniqueid,
                   f.harga,
                   f.nilai
              FROM jsonb_to_recordset(v_fix) AS f(
                       uniqueid        TEXT,
                       source_table    TEXT,
                       source_uniqueid TEXT,
                       harga           NUMERIC,
                       nilai           NUMERIC)
             WHERE NULLIF(BTRIM(COALESCE(f.source_table, '')), '') IS NOT NULL
               AND NULLIF(BTRIM(COALESCE(f.source_uniqueid, '')), '') IS NOT NULL
        LOOP
            v_tbl := LOWER(BTRIM(r.source_table));

            IF v_tbl IN ('sc_trx.pengeluarankb_dtl','sc_trx.penjualan_dtl',
                         'sc_trx.suratjalan_dtl','sc_trx.deliveryorder_dtl',
                         'sc_trx.bpnm_dtl','sc_trx.penerimaanbp_dtl',
                         'sc_trx.lpb_dtl','sc_trx.returbeli_dtl') THEN

                SELECT count(*)
                  INTO v_n_col
                  FROM information_schema.columns c
                 WHERE c.table_schema = 'sc_trx'
                   AND c.table_name   = split_part(v_tbl, '.', 2)
                   AND c.column_name IN ('uniqueid', 'harga', 'nilai');

                IF v_n_col = 3 THEN
                    EXECUTE format('UPDATE %s SET harga = $1, nilai = $2 WHERE uniqueid = $3', v_tbl)
                       USING r.harga, r.nilai, r.source_uniqueid;

                    RAISE NOTICE '7.4 dokumen % uniqueid=% harga=% nilai=%',
                        v_tbl, r.source_uniqueid, r.harga, r.nilai;
                ELSE
                    RAISE NOTICE '7.4 dokumen % tidak punya kolom uniqueid+harga+nilai, dilewati (uniqueid %)',
                        v_tbl, r.uniqueid;
                END IF;
            ELSE
                RAISE NOTICE '7.4 source_table % belum didukung, dilewati (uniqueid %)',
                    r.source_table, r.uniqueid;
            END IF;
        END LOOP;

    END IF;

    /* ===============================================================
       7.5. REFRESH RATA-RATA : sc_trx.stkblc_avgcost
            (dipakai v_kartu_stock dan fn_post_stkblc_from_transaction)
            Kunci yang di-refresh = kunci yang berubah (OUT maupun IN).
       =============================================================== */
    IF (v_n_fix_out + v_n_fix_in) > 0 THEN
        WITH fixkey AS (
            SELECT DISTINCT
                   UPPER(BTRIM(f ->> 'idbarang'))            AS k1,
                   UPPER(BTRIM(f ->> 'idlocation'))          AS k2,
                   UPPER(BTRIM(COALESCE(f ->> 'batch', ''))) AS k3
              FROM jsonb_array_elements(v_fix || v_fix_in) f
        ), unit AS (
            SELECT UPPER(BTRIM(s.idbarang))                  AS k1,
                   UPPER(BTRIM(s.idlocation))                AS k2,
                   UPPER(BTRIM(COALESCE(s.batch, '')))       AS k3,
                   MAX(s.idunit)                             AS unit
              FROM sc_trx.stkblc s
              JOIN fixkey k
                ON k.k1 = UPPER(BTRIM(s.idbarang))
               AND k.k2 = UPPER(BTRIM(s.idlocation))
               AND k.k3 = UPPER(BTRIM(COALESCE(s.batch, '')))
             GROUP BY 1, 2, 3
        ), saldo AS (
            SELECT sa.idbarang, sa.idlocation, sa.batch, sa.qty, sa.nilai
              FROM jsonb_to_recordset(v_saldo) AS sa(
                       idbarang   VARCHAR,
                       idlocation VARCHAR,
                       batch      VARCHAR,
                       qty        NUMERIC,
                       nilai      NUMERIC)
        )
        INSERT INTO sc_trx.stkblc_avgcost
            (idbarang, idlocation, batch, qty, total_value, avg_cost, unit, updated_at)
        SELECT sa.idbarang,
               sa.idlocation,
               COALESCE(sa.batch, ''),
               sa.qty,
               sa.nilai,
               CASE WHEN sa.qty > 0 THEN ROUND(sa.nilai / sa.qty, 4) ELSE 0 END,
               COALESCE(u.unit, ''),
               CURRENT_TIMESTAMP
          FROM saldo sa
          JOIN fixkey k
            ON k.k1 = UPPER(BTRIM(sa.idbarang))
           AND k.k2 = UPPER(BTRIM(sa.idlocation))
           AND k.k3 = UPPER(BTRIM(COALESCE(sa.batch, '')))
          LEFT JOIN unit u
            ON u.k1 = k.k1 AND u.k2 = k.k2 AND u.k3 = k.k3
        ON CONFLICT (idbarang, idlocation, batch) DO UPDATE
           SET qty         = EXCLUDED.qty,
               total_value = EXCLUDED.total_value,
               avg_cost    = EXCLUDED.avg_cost,
               unit        = COALESCE(NULLIF(EXCLUDED.unit, ''), stkblc_avgcost.unit),
               updated_at  = EXCLUDED.updated_at;
        GET DIAGNOSTICS v_n_row = ROW_COUNT;
        RAISE NOTICE '7.5 stkblc_avgcost di-refresh : % kunci', v_n_row;
    END IF;

    /* ===============================================================
       7.6. JURNAL : BATALKAN LALU POSTING ULANG
            fn_post_accounting_transaction mengembalikan jurnal yang
            sudah POSTED tanpa menghitung ulang, sehingga jurnal hasil
            trigger 7.2 (masih memakai stkblc lama) harus dibatalkan
            lebih dahulu. Setelah CANCELLED, posting baru membaca
            stkblc hasil 7.3 :
              WOISSU (value_source = COST)  -> SUM(stkblc.totalcost)
              STKOUT (value_source = NILAI) -> transaction_dt.nilai
       =============================================================== */
    IF v_n_fix_out > 0 THEN
        FOR r IN
            SELECT DISTINCT f ->> 'uniqueid' AS uniqueid
              FROM jsonb_array_elements(v_fix) f
        LOOP
            PERFORM sc_trx.fn_reverse_accounting_transaction(r.uniqueid);
            PERFORM sc_trx.fn_post_accounting_transaction(r.uniqueid);
        END LOOP;

        SELECT count(DISTINCT f ->> 'uniqueid')
          INTO v_n_row
          FROM jsonb_array_elements(v_fix) f;
        RAISE NOTICE '7.6 jurnal dibatalkan & diposting ulang : % transaksi', v_n_row;

        /* -----------------------------------------------------------
           7.7. VERIFIKASI : baris INVENTORY jurnal POSTED vs hasil hitung
                0 = semua jurnal sudah sinkron dengan nilai stok.
           ----------------------------------------------------------- */
        SELECT count(*)
          INTO v_n_row
          FROM (
                SELECT DISTINCT f ->> 'uniqueid' AS uniqueid,
                                (f ->> 'nilai')::NUMERIC AS nilai
                  FROM jsonb_array_elements(v_fix) f
               ) f
          LEFT JOIN LATERAL (
                SELECT SUM(GREATEST(COALESCE(jd.debet, 0), COALESCE(jd.kredit, 0))) AS amt,
                       count(*) AS n_line
                  FROM sc_trx.jurnal_hd jh
                  JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
                 WHERE jh.source_uniqueid = f.uniqueid
                   AND jh.status = 'POSTED'
                   AND jh.uniqueid NOT LIKE 'JRNL-REV-%'
                   AND UPPER(BTRIM(COALESCE(jd.account_role::text, ''))) = 'INVENTORY'
               ) j ON TRUE
         WHERE COALESCE(j.n_line, 0) = 0
            OR ABS(COALESCE(j.amt, 0) - f.nilai) > c_tol;
        RAISE NOTICE '7.7 verifikasi jurnal INVENTORY : % transaksi masih beda / tanpa jurnal', v_n_row;

        IF COALESCE(v_n_row, 0) > 0 THEN
            RAISE WARNING
                '7.7 : % transaksi hasil 7.6 belum sinkron. Periksa jurnal_hd/jurnal_dt untuk uniqueid terkait (COA mapping, status jurnal).',
                v_n_row;
        END IF;
    END IF;

    /* ===============================================================
       8. SNAPSHOT AKHIR PERIODE (SALDO AWAL BULAN BERIKUTNYA)
       =============================================================== */
    WITH saldo AS (
        SELECT sa.idbarang, sa.idlocation, sa.batch, sa.qty, sa.nilai
          FROM jsonb_to_recordset(v_saldo) AS sa(
                   idbarang   VARCHAR,
                   idlocation VARCHAR,
                   batch      VARCHAR,
                   qty        NUMERIC,
                   nilai      NUMERIC)
    )
    INSERT INTO sc_trx.stkblc_snapshot
        (periode, idbarang, idlocation, batch, qty, total_value, avg_cost, created_at)
    SELECT v_periode,
           sa.idbarang,
           sa.idlocation,
           COALESCE(sa.batch, ''),
           sa.qty,
           sa.nilai,
           CASE WHEN sa.qty > 0 THEN ROUND(sa.nilai / sa.qty, 4) ELSE 0 END,
           CURRENT_TIMESTAMP
      FROM saldo sa
    ON CONFLICT (periode, idbarang, idlocation, batch) DO UPDATE
       SET qty         = EXCLUDED.qty,
           total_value = EXCLUDED.total_value,
           avg_cost    = EXCLUDED.avg_cost,
           created_at  = EXCLUDED.created_at;
    GET DIAGNOSTICS v_n_row = ROW_COUNT;
    RAISE NOTICE '8  stkblc_snapshot % : % kunci aktif', v_periode, v_n_row;

    /* kunci tanpa pergerakan periode ini -> salin saldo akhir bulan lalu */
    INSERT INTO sc_trx.stkblc_snapshot
        (periode, idbarang, idlocation, batch, qty, total_value, avg_cost, created_at)
    SELECT v_periode,
           sn.idbarang,
           sn.idlocation,
           COALESCE(sn.batch, ''),
           sn.qty,
           sn.total_value,
           sn.avg_cost,
           CURRENT_TIMESTAMP
      FROM sc_trx.stkblc_snapshot sn
     WHERE BTRIM(sn.periode) = v_periode_prev
       AND NOT EXISTS (
             SELECT 1
               FROM jsonb_to_recordset(v_saldo) AS sa(
                        idbarang   VARCHAR,
                        idlocation VARCHAR,
                        batch      VARCHAR,
                        qty        NUMERIC,
                        nilai      NUMERIC)
              WHERE UPPER(BTRIM(sa.idbarang))   = UPPER(BTRIM(sn.idbarang))
                AND UPPER(BTRIM(sa.idlocation)) = UPPER(BTRIM(sn.idlocation))
                AND UPPER(BTRIM(COALESCE(sa.batch, ''))) = UPPER(BTRIM(COALESCE(sn.batch, '')))
           )
    ON CONFLICT (periode, idbarang, idlocation, batch) DO NOTHING;
    GET DIAGNOSTICS v_n_row = ROW_COUNT;
    RAISE NOTICE '8  stkblc_snapshot % : % kunci tanpa pergerakan (disalin)', v_periode, v_n_row;

    RAISE NOTICE '=== SELESAI periode % scope % ===', v_periode, v_scope_raw;

END;
$procedure$;


/* =====================================================================================
   2. PREVIEW RINGKAS (READ ONLY) - ganti tanggal periode di blok par (2 tempat)
   -------------------------------------------------------------------------------------
   Menampilkan selisih nilai tersimpan (stkblc) vs dokumen asal per kategori.
   Rincian baris yang akan berubah bisa dilihat langsung di halaman
   tools/rebalancetools (tombol Preview).
   ===================================================================================== */
WITH par AS (
    SELECT DATE '2026-12-01' AS tgl_awal,
           DATE '2027-01-01' AS tgl_akhir
), x AS (
    SELECT CASE
               WHEN UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) IN ('TRFWHS','BINMOV','BRNTRF')
                   THEN 'TRANSFER'
               WHEN UPPER(BTRIM(s.type_in_out)) = 'IN'
                   THEN 'PENERIMAAN'
               WHEN UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) = 'WOISSU'
                 OR UPPER(BTRIM(COALESCE(s.doctype::TEXT, ''))) IN
                    ('MATERIALRELEASE','WORKORDERISSUE','WORKORDER','PRODUKSI','MR','WIPISSUE')
                   THEN 'PRODUKSI'
               WHEN UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) = 'STKOUT'
                 OR UPPER(BTRIM(COALESCE(s.doctype::TEXT, ''))) IN
                    ('PMKBRG','PEMAKAIAN','PEMAKAIANBRG','BKUAR','BONKELUAR')
                   THEN 'PEMAKAIAN'
               ELSE 'PENGELUARAN'
           END                            AS kategori,
           UPPER(BTRIM(s.type_in_out))    AS tio,
           COALESCE(s.qty_in, 0)          AS qty_in,
           COALESCE(s.qty_out, 0)         AS qty_out,
           COALESCE(s.totalcost, 0)       AS nilai_stkblc,
           COALESCE(dt.nilai, 0)          AS nilai_dt
      FROM sc_trx.stkblc s
      LEFT JOIN sc_trx.transaction_dt dt ON dt.uniqueid = s.uniqueid
      CROSS JOIN par p
     WHERE s.docdate >= p.tgl_awal
       AND s.docdate <  p.tgl_akhir
       AND UPPER(BTRIM(COALESCE(s.status, 'F'))) = 'F'
       AND UPPER(BTRIM(COALESCE(s.grouptype, 'STOCK'))) = 'STOCK'
)
SELECT kategori,
       count(*)                                           AS baris,
       count(*) FILTER (WHERE tio = 'IN')                 AS baris_in,
       count(*) FILTER (WHERE tio = 'OUT')                AS baris_out,
       ROUND(SUM(qty_in), 4)                              AS qty_in,
       ROUND(SUM(qty_out), 4)                             AS qty_out,
       ROUND(SUM(nilai_stkblc), 2)                        AS nilai_stkblc,
       ROUND(SUM(nilai_dt), 2)                            AS nilai_dokumen,
       ROUND(SUM(nilai_dt - nilai_stkblc), 2)             AS selisih
  FROM x
 GROUP BY kategori
 ORDER BY kategori;


/* =====================================================================================
   3. VERIFIKASI SETELAH APPLY (ganti tanggal; 2 tempat per query)
   ===================================================================================== */

/* 3.1 Sisa beda nilai keluar (non-transfer). Harus 0 baris beda. */
SELECT count(*)                                                           AS n_keluar,
       count(*) FILTER (WHERE ABS(COALESCE(dt.nilai,0) - s.totalcost) > 0.01) AS n_beda_nilai,
       count(*) FILTER (WHERE ABS(COALESCE(dt.harga,0) - s.unitcost) > 0.01)  AS n_beda_harga,
       ROUND(SUM(COALESCE(dt.nilai,0) - s.totalcost), 2)                  AS selisih_total
  FROM sc_trx.stkblc s
  JOIN sc_trx.transaction_dt dt ON dt.uniqueid = s.uniqueid
 WHERE s.docdate >= DATE '2026-12-01'
   AND s.docdate <  DATE '2027-01-01'
   AND UPPER(BTRIM(COALESCE(s.type_in_out,''))) = 'OUT'
   AND UPPER(BTRIM(COALESCE(s.journal_type::TEXT,''))) NOT IN ('TRFWHS','BINMOV','BRNTRF');

/* 3.2 Sisa beda nilai penerimaan. Harus 0 baris beda. */
SELECT count(*)                                                           AS n_masuk,
       count(*) FILTER (WHERE ABS(COALESCE(dt.nilai,0) - s.totalcost) > 0.01) AS n_beda_nilai,
       count(*) FILTER (WHERE ABS(COALESCE(dt.harga,0) - s.unitcost) > 0.01)  AS n_beda_harga,
       ROUND(SUM(COALESCE(dt.nilai,0) - s.totalcost), 2)                  AS selisih_total
  FROM sc_trx.stkblc s
  JOIN sc_trx.transaction_dt dt ON dt.uniqueid = s.uniqueid
 WHERE s.docdate >= DATE '2026-12-01'
   AND s.docdate <  DATE '2027-01-01'
   AND UPPER(BTRIM(COALESCE(s.type_in_out,''))) = 'IN'
   AND UPPER(BTRIM(COALESCE(s.journal_type::TEXT,''))) NOT IN ('TRFWHS','BINMOV','BRNTRF');

/* 3.3 Jurnal INVENTORY vs stkblc untuk transaksi keluar.
       Harus n_tanpa_jurnal = 0 & n_beda = 0. */
WITH inv AS (
    SELECT jh.source_uniqueid,
           SUM(GREATEST(COALESCE(jd.debet, 0), COALESCE(jd.kredit, 0))) AS amt,
           count(*)                                                     AS n_line
      FROM sc_trx.jurnal_hd jh
      JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
     WHERE jh.status = 'POSTED'
       AND jh.uniqueid NOT LIKE 'JRNL-REV-%'
       AND UPPER(BTRIM(COALESCE(jd.account_role::TEXT, ''))) = 'INVENTORY'
     GROUP BY jh.source_uniqueid
)
SELECT count(*)                                                    AS n_keluar,
       count(*) FILTER (WHERE inv.source_uniqueid IS NULL)         AS n_tanpa_jurnal,
       count(*) FILTER (WHERE inv.n_line > 0
                          AND ABS(inv.amt - s.totalcost) > 0.01)   AS n_beda,
       ROUND(SUM(COALESCE(inv.amt, 0) - s.totalcost), 2)           AS selisih_total
  FROM sc_trx.stkblc s
  LEFT JOIN inv ON inv.source_uniqueid = s.uniqueid
 WHERE s.docdate >= DATE '2026-12-01'
   AND s.docdate <  DATE '2027-01-01'
   AND UPPER(BTRIM(COALESCE(s.type_in_out,''))) = 'OUT'
   AND UPPER(BTRIM(COALESCE(s.journal_type::TEXT,''))) NOT IN ('TRFWHS','BINMOV','BRNTRF');


/* =====================================================================================
   4. DIAGNOSA NILAI TRANSFER (sumber nilai persediaan rusak)
   -------------------------------------------------------------------------------------
   Baris transfer TIDAK diubah prosedur. Bila rasio harga transfer terhadap rata-rata
   masuk non-transfer > 2 atau < 0.5, perbaiki dengan:
        SELECT sc_trx.fn_fix_transfer_location('<docno>');
   lalu jalankan ulang prosedur untuk periode tersebut.
   ===================================================================================== */
WITH non_transfer AS (
    SELECT UPPER(BTRIM(s.idbarang))                  AS k1,
           UPPER(BTRIM(COALESCE(s.batch, '')))       AS k2,
           SUM(CASE WHEN UPPER(BTRIM(s.type_in_out)) = 'IN' THEN COALESCE(s.qty_in, 0) ELSE 0 END) AS qty_in,
           SUM(CASE WHEN UPPER(BTRIM(s.type_in_out)) = 'IN'
                    THEN COALESCE(NULLIF(s.totalcost, 0), COALESCE(s.qty_in,0) * COALESCE(s.unitcost,0), 0)
                    ELSE 0 END)                      AS nilai_in
      FROM sc_trx.stkblc s
     WHERE s.docdate < DATE '2027-01-01'
       AND UPPER(BTRIM(COALESCE(s.status, 'F'))) = 'F'
       AND UPPER(BTRIM(COALESCE(s.grouptype, 'STOCK'))) = 'STOCK'
       AND UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) NOT IN ('TRFWHS','BINMOV','BRNTRF')
     GROUP BY 1, 2
)
SELECT s.docno,
       s.type_in_out,
       s.idbarang,
       s.idlocation,
       s.batch,
       s.qty_in,
       s.qty_out,
       s.unitcost,
       ROUND(nt.nilai_in / NULLIF(nt.qty_in, 0), 4)                          AS hpp_non_transfer,
       ROUND(s.unitcost / NULLIF(nt.nilai_in / NULLIF(nt.qty_in, 0), 0), 2)  AS rasio,
       ROUND(COALESCE(s.totalcost, 0), 2)                                    AS nilai_tersimpan
  FROM sc_trx.stkblc s
  JOIN non_transfer nt
    ON nt.k1 = UPPER(BTRIM(s.idbarang))
   AND nt.k2 = UPPER(BTRIM(COALESCE(s.batch, '')))
 WHERE s.docdate >= DATE '2026-12-01'
   AND s.docdate <  DATE '2027-01-01'
   AND UPPER(BTRIM(COALESCE(s.status, 'F'))) = 'F'
   AND UPPER(BTRIM(COALESCE(s.grouptype, 'STOCK'))) = 'STOCK'
   AND UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) IN ('TRFWHS','BINMOV','BRNTRF')
   AND nt.qty_in > 0
   AND (s.unitcost > 2 * (nt.nilai_in / NULLIF(nt.qty_in, 0))
     OR s.unitcost < 0.5 * (nt.nilai_in / NULLIF(nt.qty_in, 0)))
 ORDER BY ABS(s.qty_in * s.unitcost) DESC
 LIMIT 50;


/* =====================================================================================
   5. BACKUP & ROLLBACK (jalankan MANUAL di luar prosedur, bukan bagian APPLY)
   -------------------------------------------------------------------------------------
   -- BACKUP (WAJIB sebelum APPLY)
   CREATE TABLE sc_trx.bak_stkblc_rebalance AS
   SELECT s.* FROM sc_trx.stkblc s WHERE s.docdate < DATE '2027-01-01';

   CREATE TABLE sc_trx.bak_trxdt_rebalance AS
   SELECT s.* FROM sc_trx.transaction_dt s WHERE s.docdate < DATE '2027-01-01';

   CREATE TABLE sc_trx.bak_avgcost_rebalance AS
   SELECT * FROM sc_trx.stkblc_avgcost;

   CREATE TABLE sc_trx.bak_snapshot_rebalance AS
   SELECT * FROM sc_trx.stkblc_snapshot;

   -- ROLLBACK (trigger stok/jurnal aktif saat UPDATE; posting ulang jurnal bila perlu)
   UPDATE sc_trx.transaction_dt t
      SET harga = b.harga, nilai = b.nilai, bruto = b.bruto, dpp = b.dpp,
          total = b.total, nilai_trans = b.nilai_trans
     FROM sc_trx.bak_trxdt_rebalance b
    WHERE t.id = b.id;

   UPDATE sc_trx.stkblc s
      SET unitcost = b.unitcost, pricelst_out = b.pricelst_out, totalcost = b.totalcost
     FROM sc_trx.bak_stkblc_rebalance b
    WHERE s.id = b.id;

   -- setelah rollback, posting ulang jurnal per transaksi yang berubah:
   --   SELECT sc_trx.fn_post_accounting_transaction('<uniqueid>');
   ===================================================================================== */

