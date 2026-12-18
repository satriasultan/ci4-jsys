-- Patch trigger MR: standard cost -> avg cost persediaan
-- Sumber: sc_trx.fn_sync_materialrelease_dtl_to_transaction
-- Jalankan setelah backup. Tidak mengubah data.


/* ================================================================
 * Helper: average persediaan SEBELUM posisi transaksi.
 * Sumber: sc_trx.stkblc (ledger historis), bukan stkblc_avgcost.
 *
 * p_docdate  : tanggal dokumen MR
 * p_trxdate  : waktu posting; baris pada waktu yang sama tetap dihitung
 * p_exclude  : uniqueid detail MR (untuk mode UPDATE, agar baris sendiri
 *              tidak ikut dihitung dua kali)
 * ================================================================ */
CREATE OR REPLACE FUNCTION sc_trx.fn_inventory_avg_before(
    p_idbarang text,
    p_idlocation text,
    p_batch text,
    p_docdate date,
    p_trxdate timestamp,
    p_exclude_uniqueid text DEFAULT NULL
)
RETURNS numeric
LANGUAGE plpgsql
STABLE
AS $function$
DECLARE
    v_qty   numeric;
    v_value numeric;
BEGIN
    SELECT coalesce(sum(CASE
                   WHEN coalesce(qty_in, 0) <> 0 THEN coalesce(totalcost, 0)
                   WHEN coalesce(qty_out, 0) <> 0 THEN -coalesce(totalcost, 0)
                   ELSE 0 END), 0),
           coalesce(sum(coalesce(qty_in, 0) - coalesce(qty_out, 0)), 0)
      INTO v_value, v_qty
      FROM sc_trx.stkblc
     WHERE btrim(idbarang) = btrim(p_idbarang)
       AND btrim(idlocation) = btrim(p_idlocation)
       AND coalesce(btrim(batch), '') = coalesce(btrim(p_batch), '')
       AND coalesce(btrim(grouptype), 'STOCK') = 'STOCK'
       AND (
           docdate < coalesce(p_docdate, CURRENT_DATE)
           OR (
               docdate = coalesce(p_docdate, CURRENT_DATE)
               AND trxdate <= coalesce(p_trxdate, CURRENT_TIMESTAMP)
           )
       )
       AND (
           p_exclude_uniqueid IS NULL
           OR (
               btrim(coalesce(uniqueid, '')) <> btrim(p_exclude_uniqueid)
               AND btrim(coalesce(source_uniqueid, '')) <> btrim(p_exclude_uniqueid)
           )
       );

    IF coalesce(v_qty, 0) <= 0 THEN
        RETURN 0;
    END IF;

    RETURN round(coalesce(v_value, 0) / v_qty, 6);
END;
$function$;


CREATE OR REPLACE FUNCTION sc_trx.fn_sync_materialrelease_dtl_to_transaction(p_docno text, p_uniqueid text)
 RETURNS void
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_mst        sc_trx.materialrelease_mst%ROWTYPE;
    v_dtl        sc_trx.materialrelease_dtl%ROWTYPE;
    v_tx_uid     TEXT;
    v_idbranch   CHAR(20);
    v_coa_debet  VARCHAR(20);
    v_coa_kredit VARCHAR(20);
    v_harga      NUMERIC(18,6);
    v_nilai      NUMERIC(18,2);
    v_exists     BOOLEAN;
BEGIN
    SELECT * INTO v_mst FROM sc_trx.materialrelease_mst
     WHERE BTRIM(docno) = BTRIM(p_docno);
    IF NOT FOUND THEN RETURN; END IF;

    SELECT * INTO v_dtl FROM sc_trx.materialrelease_dtl
     WHERE BTRIM(docno) = BTRIM(p_docno) AND uniqueid = p_uniqueid;
    IF NOT FOUND THEN RETURN; END IF;

    -- ============================================================
    -- PENGAMAN (Sprint 2)
    -- Hanya baris MATERIAL yang diposting (konsisten dengan
    -- Penerimaan BP & BPNM). Baris COST / WIP bukan pergerakan stok,
    -- sehingga tidak boleh membuat baris transaction_dt.
    -- ============================================================
    IF UPPER(BTRIM(COALESCE(v_dtl.doctype_detail, 'MATERIAL'))) <> 'MATERIAL' THEN
        RETURN;
    END IF;

    IF UPPER(BTRIM(COALESCE(v_dtl.doctype_detail,'MATERIAL'))) <> 'MATERIAL' THEN
        RETURN;
    END IF;

    -- COA Debet: BDP dari konfigurasi_umum.pproduksi
    SELECT BTRIM(pproduksi) INTO v_coa_debet
      FROM sc_mst.konfigurasi_umum LIMIT 1;

    -- COA Kredit: ppersediaan dari mbarang per idbarang detail
    SELECT BTRIM(ppersediaan) INTO v_coa_kredit
      FROM sc_mst.mbarang WHERE BTRIM(idbarang) = BTRIM(v_dtl.idbarang);

    -- ============================================================
    -- PENGAMAN KONTRAK KE SIMULASI BALANCE
    -- journal_type WOISSU harus terdaftar & akun COA harus lengkap,
    -- supaya posting stok + jurnal tidak menghasilkan error tidak jelas.
    -- ============================================================
    IF NOT EXISTS (
        SELECT 1 FROM sc_mst.journal_type WHERE BTRIM(journal_type) = 'WOISSU'
    ) THEN
        RAISE EXCEPTION
            'JOURNAL TYPE WOISSU tidak ditemukan di sc_mst.journal_type. Jalankan script SIMULASI BALANCE terlebih dahulu.';
    END IF;

    IF COALESCE(BTRIM(v_coa_debet), '') = ''
       OR COALESCE(BTRIM(v_coa_kredit), '') = '' THEN
        RAISE EXCEPTION
            'MATERIAL RELEASE % : akun COA tidak lengkap (debet=%, kredit=%). Periksa konfigurasi_umum.pproduksi dan mbarang.ppersediaan untuk barang %.',
            BTRIM(p_docno), COALESCE(v_coa_debet, ''), COALESCE(v_coa_kredit, ''), BTRIM(v_dtl.idbarang);
    END IF;

    -- ============================================================
    -- HARGA: AVERAGE PERSEDIAAN DARI LEDGER stkblc
    -- Bukan stkblc_avgcost (tabel itu hanya cache/current snapshot).
    -- Dihitung tepat sebelum baris MR, sehingga aman untuk backdate.
    -- ============================================================
    -- Gunakan snapshot harga MR jika sudah diisi.
    -- Fallback ke average ledger jika kolom masih NULL/0.
    v_harga := COALESCE(
        NULLIF(v_dtl.harga, 0),
        sc_trx.fn_inventory_avg_before(
            v_dtl.idbarang,
            COALESCE(v_mst.idlocation, ''),
            COALESCE(v_dtl.spec, ''),
            COALESCE(v_mst.docdate, CURRENT_DATE),
            CURRENT_TIMESTAMP::timestamp,
            v_dtl.uniqueid
        )
    );

    v_harga := COALESCE(v_harga, 0);

    -- ============================================================
    -- PENGAMAN: average wajib ada dan > 0.
    -- Tidak ada fallback ke standard cost / nilai 0.
    -- ============================================================
    IF v_harga <= 0 THEN
        RAISE EXCEPTION
            'MATERIAL RELEASE % : nilai persediaan (average ledger) barang % lokasi % batch % tidak ditemukan/0. Periksa stok sebelum posting.',
            BTRIM(p_docno),
            BTRIM(v_dtl.idbarang),
            BTRIM(COALESCE(v_mst.idlocation, '')),
            BTRIM(COALESCE(v_dtl.spec, ''));
    END IF;

    v_nilai := ROUND(COALESCE(v_dtl.qty, 0) * v_harga, 2);

    v_idbranch := CASE BTRIM(COALESCE(v_mst.cabang,''))
        WHEN 'JTS1' THEN 'JTS'::CHAR(20)
        WHEN 'JTS2' THEN 'JTS'::CHAR(20)
        ELSE BTRIM(COALESCE(v_mst.cabang,''))::CHAR(20) END;

    v_tx_uid := MD5(BTRIM(p_docno)||'|'||COALESCE(v_dtl.uniqueid,'')||'|mr');

    -- ============================================================
    -- PENGAMAN (Sprint 2)
    -- sc_trx.transaction_dt TIDAK punya unique constraint pada
    -- (docno, uniqueid), sehingga ON CONFLICT gagal:
    --   "there is no unique or exclusion constraint matching the
    --    ON CONFLICT specification".
    -- Dipakai pola EXISTS + UPDATE/INSERT (sama seperti Penerimaan BP / BPNM).
    -- ============================================================
    SELECT EXISTS (
        SELECT 1 FROM sc_trx.transaction_dt
        WHERE BTRIM(docno) = BTRIM(p_docno)
          AND uniqueid = v_tx_uid
    ) INTO v_exists;

    IF v_exists THEN

        UPDATE sc_trx.transaction_dt SET
            journal_type  = 'WOISSU',
            docdate       = COALESCE(v_mst.docdate, CURRENT_DATE),
            idbranch      = v_idbranch,
            cabang        = BTRIM(COALESCE(v_mst.cabang,'')),
            type_in_out   = 'OUT',
            ref_docno     = BTRIM(COALESCE(v_mst.wono,'')),
            ref_doctype   = 'MR',
            idbarang      = BTRIM(COALESCE(v_dtl.idbarang,'')),
            namabarang    = BTRIM(COALESCE(v_dtl.nmbarang,'')),
            idunit        = BTRIM(COALESCE(v_dtl.unit,'')),
            idarea        = BTRIM(COALESCE(v_mst.idlocation,'')),
            warehouse     = BTRIM(COALESCE(v_mst.idlocation,'')),
            batch         = BTRIM(COALESCE(v_dtl.spec,'')),
            qty           = COALESCE(v_dtl.qty,0),
            harga         = v_harga,
            bruto         = v_nilai,
            nilai         = v_nilai,
            dpp           = v_nilai,
            total         = v_nilai,
            idcoa         = v_coa_debet,
            counter_idcoa = v_coa_kredit,
            debet_kredit  = 'D',
            keterangan    = COALESCE(v_mst.keterangan,''),
            updateddate   = CURRENT_TIMESTAMP
        WHERE BTRIM(docno) = BTRIM(p_docno)
          AND uniqueid = v_tx_uid;

    ELSE

            INSERT INTO sc_trx.transaction_dt (
                uniqueid, source_uniqueid, docno, doctype, journal_type,
                line_no, docdate, idbranch, cabang, type_in_out,
                ref_docno, ref_doctype, idbarang, namabarang, idunit,
                idarea, warehouse, bin, batch, lotno,
                qty, harga, bruto, discount, nilai, dpp, pajak, total,
                idtax, isinclusive, currcode, kurs,
                idcoa, counter_idcoa, debet_kredit,
                keterangan, createdby
            ) VALUES (
                v_tx_uid, COALESCE(v_dtl.uniqueid,''), BTRIM(p_docno),
                'MATERIALRELEASE', 'WOISSU', GREATEST(COALESCE(v_dtl.idurut,1),1),
                COALESCE(v_mst.docdate, CURRENT_DATE),
                v_idbranch, BTRIM(COALESCE(v_mst.cabang,'')), 'OUT',
                BTRIM(COALESCE(v_mst.wono,'')), 'MR',
                BTRIM(COALESCE(v_dtl.idbarang,'')),
                BTRIM(COALESCE(v_dtl.nmbarang,'')),
                BTRIM(COALESCE(v_dtl.unit,'')),
                BTRIM(COALESCE(v_mst.idlocation,'')),
                BTRIM(COALESCE(v_mst.idlocation,'')),
                '', BTRIM(COALESCE(v_dtl.spec,'')), '',
                COALESCE(v_dtl.qty,0), v_harga, v_nilai, 0, v_nilai,
                v_nilai, 0, v_nilai, 'NON','NO','IDR',1,
                v_coa_debet, v_coa_kredit, 'D',
                COALESCE(v_mst.keterangan,''),
                COALESCE(v_mst.inputby,'SYSTEM')
            );

    END IF;
END; $function$


/* ================================================================
 * Fill harga snapshot saat save draft MR.
 * Hanya mengisi jika belum ada / 0, atau qty/docdate/spec/idbarang berubah.
 * Snapshot yang sudah ada (mis. hasil reopen edit) tidak ditimpa.
 * ================================================================ */
CREATE OR REPLACE FUNCTION sc_trx.fn_tmp_materialrelease_dtl_fill_harga()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_loc      text;
    v_docdate  date;
BEGIN
    IF NEW.idbarang IS NULL OR btrim(NEW.idbarang) = '' THEN
        RETURN NEW;
    END IF;

    IF NEW.harga IS NOT NULL
       AND NEW.harga <> 0
       AND NOT (
           TG_OP = 'UPDATE'
           AND (
               OLD.qty      IS DISTINCT FROM NEW.qty
               OR OLD.docdate IS DISTINCT FROM NEW.docdate
               OR OLD.spec    IS DISTINCT FROM NEW.spec
               OR OLD.idbarang IS DISTINCT FROM NEW.idbarang
           )
       )
    THEN
        RETURN NEW;
    END IF;

    SELECT btrim(idlocation), docdate
      INTO v_loc, v_docdate
      FROM sc_tmp.materialrelease_mst
     WHERE btrim(docno) = btrim(NEW.docno)
       AND btrim(inputby) = btrim(NEW.inputby)
     LIMIT 1;

    NEW.harga := sc_trx.fn_inventory_avg_before(
        NEW.idbarang,
        COALESCE(v_loc, ''),
        COALESCE(NEW.spec, ''),
        COALESCE(NEW.docdate, v_docdate, CURRENT_DATE),
        CURRENT_TIMESTAMP::timestamp,
        NULL
    );

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS trg_fill_mr_harga ON sc_tmp.materialrelease_dtl;

CREATE TRIGGER trg_fill_mr_harga
BEFORE INSERT OR UPDATE OF idbarang, qty, docdate, spec
ON sc_tmp.materialrelease_dtl
FOR EACH ROW
EXECUTE FUNCTION sc_trx.fn_tmp_materialrelease_dtl_fill_harga();


/* ================================================================
 * Fill harga snapshot untuk jalur langsung ke sc_trx.materialrelease_dtl.
 * Biasanya sudah diisi dari tmp; ini pengaman jika NULL/0.
 * ================================================================ */
CREATE OR REPLACE FUNCTION sc_trx.fn_trx_materialrelease_dtl_fill_harga()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_loc     text;
    v_docdate date;
BEGIN
    IF current_setting('app.mr_rebalance', true) = 'on' THEN
        RETURN NEW;
    END IF;

    IF NEW.idbarang IS NULL OR btrim(NEW.idbarang) = '' THEN
        RETURN NEW;
    END IF;

    IF NEW.harga IS NOT NULL
       AND NEW.harga <> 0
       AND NOT (
           TG_OP = 'UPDATE'
           AND (
               OLD.qty      IS DISTINCT FROM NEW.qty
               OR OLD.docdate IS DISTINCT FROM NEW.docdate
               OR OLD.spec    IS DISTINCT FROM NEW.spec
               OR OLD.idbarang IS DISTINCT FROM NEW.idbarang
           )
       )
    THEN
        RETURN NEW;
    END IF;

    SELECT btrim(idlocation), docdate
      INTO v_loc, v_docdate
      FROM sc_trx.materialrelease_mst
     WHERE btrim(docno) = btrim(NEW.docno)
     LIMIT 1;

    NEW.harga := sc_trx.fn_inventory_avg_before(
        NEW.idbarang,
        COALESCE(v_loc, ''),
        COALESCE(NEW.spec, ''),
        COALESCE(NEW.docdate, v_docdate, CURRENT_DATE),
        CURRENT_TIMESTAMP::timestamp,
        NEW.uniqueid
    );

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS trg_fill_mr_harga_trx ON sc_trx.materialrelease_dtl;

CREATE TRIGGER trg_fill_mr_harga_trx
BEFORE INSERT OR UPDATE OF idbarang, qty, docdate, spec
ON sc_trx.materialrelease_dtl
FOR EACH ROW
EXECUTE FUNCTION sc_trx.fn_trx_materialrelease_dtl_fill_harga();

