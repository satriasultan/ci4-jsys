/* ============================================================================
   PATCH: IMPORT SALDO AWAL HUTANG (arap/transaksi/import_hutang)
           COA LAWAN KOSONG DIPERBOLEHKAN - OPSI A
   ----------------------------------------------------------------------------
   Latar belakang
     Modul Import Saldo Awal Hutang adalah sistem saldo awal sehingga kolom
     KODE COA LAWAN pada file boleh dikosongkan.

   Perilaku setelah patch (OPSI A)
     1. Validasi : COA lawan kosong dianggap VALID. Bila diisi tetap divalidasi
                   (harus ada di sc_mst.coa dan tidak sama dengan COA hutang).
     2. Posting  : Setiap baris valid tetap membentuk dokumen hutang di
                   sc_trx.ap_hd (source_doctype = 'OPENING_AP', status 'A').
                   Baris yang COA lawannya TERISI juga membentuk jurnal OPENAP
                   di sc_trx.transaction_dt (idcoa = coa_hutang sisi K,
                   counter_idcoa = coa_lawan sisi D).
                   Baris TANPA COA lawan TIDAK membentuk baris
                   sc_trx.transaction_dt, sehingga trigger
                   sc_trx.fn_prepare_transaction_dt() (mewajibkan counter_idcoa
                   untuk journal type manual selain JVGENL) tidak dilanggar.
     3. Staging  : Baris tanpa COA lawan ditandai import_status = 'I',
                   journal_status = 'SKIPPED_NO_LAWAN', journal_docno = NULL.
                   Baris ber-COA lawan: journal_status =
                   'POSTED_TO_TRANSACTION', journal_docno = docno.

   Objek database yang diubah (hanya view + prosedur, TIDAK ada DDL tabel)
     1. VIEW      sc_im.v_ap_opening_hutang_validation
     2. PROCEDURE sc_im.sp_ap_opening_validate
     3. PROCEDURE sc_im.sp_ap_opening_to_ap

   Catatan penting
     - Patch ini sekaligus menyinkronkan prosedur dengan view revisi
       (hasil validasi view = 'VALIDASI OK'). Sebelum patch, prosedur terpasang
       masih membandingkan dengan
       'VALIDASI STRUKTUR OK - CEK MASTER SUPPLIER DAN COA' sehingga semua
       baris struktural OK ikut ditandai 'E'.
     - Prosedur posting versi lama (hanya sc_trx.ap_hd, tanpa transaction_dt)
       ikut diganti dengan versi yang memposting jurnal OPENAP.
     - Patch dijalankan dalam satu transaksi (BEGIN ... COMMIT).
     - Tidak mengubah data staging, sc_trx.ap_hd, maupun sc_trx.transaction_dt.

   Cara eksekusi (pilih salah satu, jalankan sebagai owner skema sc_im/sc_trx)
     psql -h localhost -U postgres -d DB_J2 -f assets/sql/patch_import_hutang_coa_lawan_kosong.sql
     atau buka file ini di pgAdmin lalu Execute.
   ============================================================================ */

BEGIN;

/* ---------------------------------------------------------------------------
   1. VIEW VALIDASI IMPORT SALDO AWAL HUTANG
      Perubahan: baris 'COA LAWAN SALDO AWAL KOSONG' dihapus. Pemeriksaan
      master COA untuk COA lawan hanya berlaku bila coa_lawan diisi.
--------------------------------------------------------------------------- */
CREATE OR REPLACE VIEW sc_im.v_ap_opening_hutang_validation AS
SELECT
    s.idurut,
    s.batch_id,
    s.row_no,
    s.source_ref,
    s.kdsupplier,
    s.nsupplier,
    s.docdate,
    s.duedate,
    s.currcode,
    s.kurs,
    s.nilai_hutang,
    s.coa_hutang,
    s.coa_lawan,
    s.import_status,
    CASE
        WHEN NULLIF(BTRIM(s.batch_id), '') IS NULL
            THEN 'BATCH_ID KOSONG'
        WHEN NULLIF(BTRIM(s.docno), '') IS NULL
            THEN 'DOCNO / NOMOR BUKTI WAJIB DIISI MANUAL'
        WHEN LENGTH(BTRIM(s.docno)) > 20
            THEN 'DOCNO MAKSIMUM 20 KARAKTER'
        WHEN NULLIF(BTRIM(s.source_ref), '') IS NULL
            THEN 'NOMOR REFERENSI HUTANG KOSONG'
        WHEN NULLIF(BTRIM(s.kdsupplier), '') IS NULL
            THEN 'KODE SUPPLIER KOSONG'
        WHEN s.docdate IS NULL OR s.duedate IS NULL
            THEN 'TANGGAL DOKUMEN / JATUH TEMPO KOSONG'
        WHEN s.duedate < s.docdate
            THEN 'JATUH TEMPO LEBIH KECIL DARI TANGGAL DOKUMEN'
        WHEN COALESCE(s.nilai_hutang, 0) <= 0
            THEN 'NILAI HUTANG HARUS LEBIH BESAR DARI NOL'
        WHEN COALESCE(s.kurs, 0) <= 0
            THEN 'KURS HARUS LEBIH BESAR DARI NOL'
        WHEN NULLIF(BTRIM(s.currcode), '') IS NULL
            THEN 'MATA UANG KOSONG'
        WHEN NULLIF(BTRIM(s.coa_hutang), '') IS NULL
            THEN 'COA HUTANG KOSONG'
        WHEN NOT EXISTS (
            SELECT 1 FROM sc_mst.coa c
            WHERE BTRIM(c.idcoa::TEXT) = BTRIM(s.coa_hutang)
        )
            THEN 'COA HUTANG TIDAK DITEMUKAN DI MASTER COA'
        /* COA lawan opsional (sistem saldo awal): hanya divalidasi bila diisi */
        WHEN NULLIF(BTRIM(s.coa_lawan), '') IS NOT NULL
             AND NOT EXISTS (
                 SELECT 1 FROM sc_mst.coa c
                 WHERE BTRIM(c.idcoa::TEXT) = BTRIM(s.coa_lawan)
             )
            THEN 'COA LAWAN TIDAK DITEMUKAN DI MASTER COA'
        WHEN NULLIF(BTRIM(s.coa_lawan), '') IS NOT NULL
             AND BTRIM(s.coa_hutang) = BTRIM(s.coa_lawan)
            THEN 'COA HUTANG DAN COA LAWAN TIDAK BOLEH SAMA'
        WHEN s.import_status = 'I'
            THEN 'SUDAH DIIMPORT'
        ELSE 'VALIDASI OK'
    END AS validation_result,
    s.docno,
    s.idbranch,
    s.cabang
FROM sc_im.ap_opening_hutang s;

/* ---------------------------------------------------------------------------
   2. PROSEDUR VALIDASI BATCH
      Perubahan: pembanding hasil view disamakan menjadi 'VALIDASI OK'
      (sebelumnya 'VALIDASI STRUKTUR OK - CEK MASTER SUPPLIER DAN COA').
--------------------------------------------------------------------------- */
CREATE OR REPLACE PROCEDURE sc_im.sp_ap_opening_validate(
    p_batch_id VARCHAR(40)
)
LANGUAGE plpgsql
AS $procedure$
DECLARE
    v_count_error INTEGER;
BEGIN
    UPDATE sc_im.ap_opening_hutang s
       SET import_status = CASE
               WHEN v.validation_result = 'VALIDASI OK' THEN 'V'
               ELSE 'E'
           END,
           validation_message = v.validation_result,
           updatedate = CURRENT_TIMESTAMP
      FROM sc_im.v_ap_opening_hutang_validation v
     WHERE v.idurut = s.idurut
       AND s.batch_id = p_batch_id
       AND s.import_status <> 'I';

    SELECT COUNT(*)
      INTO v_count_error
      FROM sc_im.ap_opening_hutang
     WHERE batch_id = p_batch_id
       AND import_status = 'E';

    RAISE NOTICE 'Validasi batch %. Baris error: %',
        p_batch_id, v_count_error;
END;
$procedure$;

/* ---------------------------------------------------------------------------
   3. PROSEDUR POSTING SALDO AWAL HUTANG (AP + JURNAL OPENAP)
      Perubahan (OPSI A):
        - INSERT sc_trx.transaction_dt hanya untuk baris dengan coa_lawan terisi
        - verifikasi jurnal: baris ber-COA lawan wajib punya jurnal yang cocok,
          baris tanpa COA lawan wajib TIDAK punya baris jurnal
        - staging baris tanpa COA lawan: journal_status = 'SKIPPED_NO_LAWAN',
          journal_docno = NULL
        - recalculate transaction_hd hanya bila ada jurnal yang terbentuk
--------------------------------------------------------------------------- */
CREATE OR REPLACE PROCEDURE sc_im.sp_ap_opening_to_ap(
    p_batch_id VARCHAR(40),
    p_user     VARCHAR(50) DEFAULT 'SYSTEM'
)
LANGUAGE plpgsql
AS $procedure$
DECLARE
    v_invalid INTEGER;
    v_count_valid INTEGER;
    v_doc_count INTEGER;
    v_docno VARCHAR(20);
    v_inserted_ap INTEGER := 0;
    v_inserted_journal INTEGER := 0;
    v_missing_journal INTEGER := 0;
    v_skipped_no_lawan INTEGER := 0;
    v_journal_type RECORD;
BEGIN
    PERFORM pg_advisory_xact_lock(
        hashtextextended('sc_im.sp_ap_opening_to_ap|' || p_batch_id, 0)
    );

    IF to_regclass('sc_trx.ap_hd') IS NULL THEN
        RAISE EXCEPTION 'Tabel sc_trx.ap_hd belum tersedia.';
    END IF;

    IF to_regclass('sc_trx.transaction_dt') IS NULL THEN
        RAISE EXCEPTION 'Tabel sc_trx.transaction_dt belum tersedia.';
    END IF;

    IF to_regclass('sc_mst.journal_type') IS NULL THEN
        RAISE EXCEPTION 'Master sc_mst.journal_type tidak ditemukan.';
    END IF;

    SELECT
        jt.journal_type,
        BTRIM(jt.module) AS module,
        BTRIM(jt.stock_effect) AS stock_effect,
        BTRIM(jt.accounting_effect) AS accounting_effect,
        BTRIM(jt.asset_effect) AS asset_effect
    INTO v_journal_type
    FROM sc_mst.journal_type jt
    WHERE BTRIM(jt.journal_type::TEXT) = 'OPENAP'
    LIMIT 1;

    IF NOT FOUND THEN
        RAISE EXCEPTION
            'Journal type OPENAP tidak ditemukan. Jalankan master journal_type JSYS terlebih dahulu.';
    END IF;

    IF v_journal_type.module <> 'OPENING'
       OR v_journal_type.stock_effect <> 'NONE'
       OR v_journal_type.accounting_effect <> 'YES'
       OR v_journal_type.asset_effect <> 'NONE'
    THEN
        RAISE EXCEPTION
            'Konfigurasi OPENAP tidak sesuai. Harus module=OPENING, stock_effect=NONE, accounting_effect=YES, asset_effect=NONE.';
    END IF;

    CALL sc_im.sp_ap_opening_validate(p_batch_id);

    SELECT COUNT(*),
           COUNT(DISTINCT BTRIM(docno)),
           MIN(BTRIM(docno))
      INTO v_count_valid, v_doc_count, v_docno
      FROM sc_im.ap_opening_hutang
     WHERE batch_id = p_batch_id
       AND import_status = 'V';

    SELECT COUNT(*)
      INTO v_invalid
      FROM sc_im.ap_opening_hutang
     WHERE batch_id = p_batch_id
       AND import_status NOT IN ('V', 'I');

    IF v_invalid > 0 THEN
        RAISE EXCEPTION
            'Posting dibatalkan. Batch % memiliki % baris tidak valid.',
            p_batch_id, v_invalid;
    END IF;

    IF v_count_valid = 0 THEN
        RAISE EXCEPTION
            'Tidak ada baris valid pada batch %. Pastikan batch belum pernah diposting.',
            p_batch_id;
    END IF;

    IF v_doc_count <> 1 THEN
        RAISE EXCEPTION
            'Satu batch harus menggunakan tepat satu DOCNO jurnal. Ditemukan % DOCNO.',
            v_doc_count;
    END IF;

    IF v_docno IS NULL OR LENGTH(v_docno) > 20 THEN
        RAISE EXCEPTION 'DOCNO jurnal kosong atau melebihi 20 karakter.';
    END IF;

    IF EXISTS (
        SELECT 1
          FROM sc_trx.transaction_dt t
         WHERE BTRIM(t.docno) = v_docno
           AND NOT (
               t.doctype = 'OPENAP'
               AND t.journal_type = 'OPENAP'
               AND t.source_table = 'sc_im.ap_opening_hutang'
           )
    ) THEN
        RAISE EXCEPTION
            'DOCNO % sudah digunakan transaksi lain. Gunakan nomor bukti saldo awal yang berbeda.',
            v_docno;
    END IF;

    -- Insert subledger AP: semua baris valid (termasuk tanpa COA lawan).
    INSERT INTO sc_trx.ap_hd (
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
        MD5('OPENING_AP|' || BTRIM(s.kdsupplier) || '|' || BTRIM(s.source_ref)),
        'OPENING_AP',
        LEFT('OPN-' || BTRIM(s.kdsupplier) || '-' || BTRIM(s.source_ref), 50),
        BTRIM(s.kdsupplier),
        NULLIF(BTRIM(s.nsupplier), ''),
        s.docdate,
        s.duedate,
        COALESCE(NULLIF(BTRIM(s.currcode), ''), 'IDR'),
        s.kurs,
        ROUND(s.nilai_hutang, 2),
        CONCAT_WS(' | ', 'SALDO AWAL HUTANG', NULLIF(BTRIM(s.remarks), ''),
                  'REF: ' || BTRIM(s.source_ref)),
        'A',
        COALESCE(NULLIF(BTRIM(p_user), ''), 'SYSTEM'),
        CURRENT_TIMESTAMP
    FROM sc_im.ap_opening_hutang s
    WHERE s.batch_id = p_batch_id
      AND s.import_status = 'V'
    ON CONFLICT (source_doctype, source_docno) DO NOTHING;

    GET DIAGNOSTICS v_inserted_ap = ROW_COUNT;

    -- Pastikan seluruh AP target sudah tersedia dan cocok dengan staging.
    IF EXISTS (
        SELECT 1
          FROM sc_im.ap_opening_hutang s
          LEFT JOIN sc_trx.ap_hd a
            ON a.source_doctype = 'OPENING_AP'
           AND a.source_docno = LEFT(
                'OPN-' || BTRIM(s.kdsupplier) || '-' || BTRIM(s.source_ref), 50
           )
         WHERE s.batch_id = p_batch_id
           AND s.import_status = 'V'
           AND (
                a.ap_uniqueid IS NULL
                OR a.kdsupplier <> BTRIM(s.kdsupplier)
                OR a.nilai_hutang <> ROUND(s.nilai_hutang, 2)
           )
    ) THEN
        RAISE EXCEPTION
            'Validasi target AP gagal. Periksa duplikasi referensi supplier / nilai saldo awal.';
    END IF;

    /*
      JURNAL OPENAP (OPSI A):
      Hanya baris yang COA lawannya terisi.
        idcoa          = coa_hutang (KREDIT)
        counter_idcoa  = coa_lawan  (DEBIT)
        debet_kredit   = K
      Baris tanpa COA lawan hanya dibukukan di sc_trx.ap_hd.
    */
    INSERT INTO sc_trx.transaction_dt (
        uniqueid,
        source_uniqueid,
        docno,
        doctype,
        journal_type,
        line_no,
        docdate,
        idbranch,
        cabang,
        type_in_out,
        ref_docno,
        ref_doctype,
        source_table,
        source_id,
        source_line_id,
        kdsupplier,
        nsupplier,
        qty,
        harga,
        bruto,
        discount,
        nilai,
        dpp,
        pajak,
        total,
        idtax,
        isinclusive,
        currcode,
        kurs,
        currcode_trans,
        kurs_trans,
        nilai_trans,
        idcoa,
        counter_idcoa,
        debet_kredit,
        debet,
        kredit,
        keterangan,
        createdby
    )
    SELECT
        MD5('OPENAP|' || BTRIM(s.docno) || '|' || s.idurut::TEXT),
        s.idurut::TEXT,
        BTRIM(s.docno),
        'OPENAP',
        'OPENAP',
        ROW_NUMBER() OVER (ORDER BY s.idurut)::INTEGER,
        s.docdate,
        COALESCE(NULLIF(BTRIM(s.idbranch), ''), ''),
        COALESCE(NULLIF(BTRIM(s.cabang), ''), ''),
        'OUT',
        BTRIM(s.source_ref),
        'OPENING_AP',
        'sc_im.ap_opening_hutang',
        s.idurut,
        COALESCE(s.row_no::BIGINT, s.idurut),
        BTRIM(s.kdsupplier),
        COALESCE(BTRIM(s.nsupplier), ''),
        0,
        0,
        ROUND(s.nilai_hutang * s.kurs, 2),
        0,
        ROUND(s.nilai_hutang * s.kurs, 2),
        ROUND(s.nilai_hutang * s.kurs, 2),
        0,
        ROUND(s.nilai_hutang * s.kurs, 2),
        'NON',
        'NO',
        'IDR',
        1,
        LEFT(COALESCE(NULLIF(BTRIM(s.currcode), ''), 'IDR'), 3),
        s.kurs,
        s.nilai_hutang,
        BTRIM(s.coa_hutang),
        BTRIM(s.coa_lawan),
        'K',
        0,
        ROUND(s.nilai_hutang * s.kurs, 2),
        CONCAT_WS(' | ', 'SALDO AWAL HUTANG',
                  'SUPPLIER: ' || BTRIM(s.kdsupplier),
                  'REF: ' || BTRIM(s.source_ref),
                  NULLIF(BTRIM(s.remarks), '')),
        COALESCE(NULLIF(BTRIM(p_user), ''), 'SYSTEM')
    FROM sc_im.ap_opening_hutang s
    WHERE s.batch_id = p_batch_id
      AND s.import_status = 'V'
      AND NULLIF(BTRIM(s.coa_lawan), '') IS NOT NULL
    ON CONFLICT (uniqueid) DO NOTHING;

    GET DIAGNOSTICS v_inserted_journal = ROW_COUNT;

    SELECT COUNT(*)
      INTO v_skipped_no_lawan
      FROM sc_im.ap_opening_hutang s
     WHERE s.batch_id = p_batch_id
       AND s.import_status = 'V'
       AND NULLIF(BTRIM(s.coa_lawan), '') IS NULL;

    /* Verifikasi jurnal:
       - baris ber-COA lawan wajib punya baris transaction_dt yang cocok;
       - baris tanpa COA lawan wajib TIDAK punya baris transaction_dt. */
    SELECT COUNT(*)
      INTO v_missing_journal
      FROM sc_im.ap_opening_hutang s
      LEFT JOIN sc_trx.transaction_dt t
        ON t.uniqueid = MD5('OPENAP|' || BTRIM(s.docno) || '|' || s.idurut::TEXT)
     WHERE s.batch_id = p_batch_id
       AND s.import_status = 'V'
       AND (
            (
                NULLIF(BTRIM(s.coa_lawan), '') IS NOT NULL
                AND (
                     t.uniqueid IS NULL
                     OR t.journal_type <> 'OPENAP'
                     OR t.doctype <> 'OPENAP'
                     OR t.idcoa <> BTRIM(s.coa_hutang)
                     OR t.counter_idcoa <> BTRIM(s.coa_lawan)
                     OR t.debet_kredit <> 'K'
                     OR t.accounting_effect <> 'YES'
                     OR t.stock_effect <> 'NONE'
                )
            )
            OR (
                NULLIF(BTRIM(s.coa_lawan), '') IS NULL
                AND t.uniqueid IS NOT NULL
            )
       );

    IF v_missing_journal > 0 THEN
        RAISE EXCEPTION
            'Posting jurnal OPENAP gagal diverifikasi. Baris tidak sesuai: %.',
            v_missing_journal;
    END IF;

    -- Rebuild summary transaction_hd hanya bila ada jurnal yang terbentuk.
    IF v_inserted_journal > 0 THEN
        IF to_regprocedure('sc_trx.fn_recalculate_transaction_hd(text)') IS NOT NULL THEN
            PERFORM sc_trx.fn_recalculate_transaction_hd(v_docno);
        ELSE
            RAISE NOTICE
                'Fungsi fn_recalculate_transaction_hd(TEXT) belum tersedia. transaction_dt sudah terisi; jalankan recalculate transaction_hd setelah TAHAP 17 dipasang.';
        END IF;
    END IF;

    UPDATE sc_im.ap_opening_hutang s
       SET import_status = 'I',
           ap_uniqueid = a.ap_uniqueid,
           target_docno = a.source_docno,
           journal_status = CASE
               WHEN NULLIF(BTRIM(s.coa_lawan), '') IS NULL
                   THEN 'SKIPPED_NO_LAWAN'
               ELSE 'POSTED_TO_TRANSACTION'
           END,
           journal_docno = CASE
               WHEN NULLIF(BTRIM(s.coa_lawan), '') IS NULL THEN NULL
               ELSE BTRIM(s.docno)
           END,
           updateby = COALESCE(NULLIF(BTRIM(p_user), ''), 'SYSTEM'),
           updatedate = CURRENT_TIMESTAMP
      FROM sc_trx.ap_hd a
     WHERE s.batch_id = p_batch_id
       AND s.import_status = 'V'
       AND a.source_doctype = 'OPENING_AP'
       AND a.source_docno = LEFT(
            'OPN-' || BTRIM(s.kdsupplier) || '-' || BTRIM(s.source_ref), 50
       );

    RAISE NOTICE
        'Posting saldo awal AP selesai. Batch %, DOCNO %, AP baru %, transaction_dt baru %, dilewati tanpa COA lawan %. Journal type OPENAP; stock NONE.',
        p_batch_id, v_docno, v_inserted_ap, v_inserted_journal, v_skipped_no_lawan;
END;
$procedure$;

COMMIT;

/* ============================================================================
   VERIFIKASI SETELAH PATCH (READ-ONLY, jalankan manual bila perlu)

   -- a. Definisi objek sudah terpasang
   SELECT p.proname, pg_get_function_identity_arguments(p.oid) AS argumen
     FROM pg_proc p JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_im'
      AND p.proname IN ('sp_ap_opening_validate', 'sp_ap_opening_to_ap');

   SELECT pg_get_viewdef('sc_im.v_ap_opening_hutang_validation'::regclass, true);

   -- b. Hasil validasi view untuk baris tanpa COA lawan (harus 'VALIDASI OK'
   --    bila field lain lengkap, TIDAK lagi 'COA LAWAN SALDO AWAL KOSONG')
   SELECT idurut, batch_id, row_no, kdsupplier, source_ref, coa_hutang,
          coa_lawan, import_status, validation_result
     FROM sc_im.v_ap_opening_hutang_validation
    WHERE NULLIF(BTRIM(coa_lawan), '') IS NULL
    ORDER BY idurut
    LIMIT 20;

   -- c. Setelah Simpan Final: status staging baris hasil posting
   SELECT batch_id, import_status, journal_status, COUNT(*) AS jumlah
     FROM sc_im.ap_opening_hutang
    GROUP BY batch_id, import_status, journal_status
    ORDER BY MAX(idurut) DESC
    LIMIT 20;

   -- d. Jurnal OPENAP yang terbentuk (hanya baris ber-COA lawan)
   SELECT docno, journal_type, line_no, kdsupplier, idcoa, counter_idcoa,
          debet_kredit, debet, kredit, stock_effect, accounting_effect
     FROM sc_trx.transaction_dt
    WHERE doctype = 'OPENAP'
      AND journal_type = 'OPENAP'
      AND source_table = 'sc_im.ap_opening_hutang'
    ORDER BY docno, line_no
    LIMIT 50;
   ============================================================================ */

