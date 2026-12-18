-- Patch MR + PenerimaanBP:
--   1. MR dengan spec/batch kosong mengambil batch stok yang benar dari stkblc.
--   2. idarea pada insert/update transaction_dt menjadi string kosong ('').
--
-- Jalankan setelah 00_add_mr_harga.sql dan 01_patch_mr_trigger.sql.
-- Tidak mengubah UI/PHP.

CREATE OR REPLACE FUNCTION sc_trx.fn_sync_materialrelease_dtl_to_transaction(
    p_docno text,
    p_uniqueid text
)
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
    v_batch      TEXT;
    v_exists     BOOLEAN;
BEGIN
    SELECT * INTO v_mst
      FROM sc_trx.materialrelease_mst
     WHERE BTRIM(docno) = BTRIM(p_docno);
    IF NOT FOUND THEN RETURN; END IF;

    SELECT * INTO v_dtl
      FROM sc_trx.materialrelease_dtl
     WHERE BTRIM(docno) = BTRIM(p_docno)
       AND uniqueid = p_uniqueid;
    IF NOT FOUND THEN RETURN; END IF;

    IF UPPER(BTRIM(COALESCE(v_dtl.doctype_detail, 'MATERIAL'))) <> 'MATERIAL' THEN
        RETURN;
    END IF;

    SELECT BTRIM(pproduksi) INTO v_coa_debet
      FROM sc_mst.konfigurasi_umum
     LIMIT 1;

    SELECT BTRIM(ppersediaan) INTO v_coa_kredit
      FROM sc_mst.mbarang
     WHERE BTRIM(idbarang) = BTRIM(v_dtl.idbarang)
     LIMIT 1;

    IF NOT EXISTS (
        SELECT 1 FROM sc_mst.journal_type
         WHERE BTRIM(journal_type) = 'WOISSU'
    ) THEN
        RAISE EXCEPTION
            'JOURNAL TYPE WOISSU tidak ditemukan di sc_mst.journal_type.';
    END IF;

    IF COALESCE(BTRIM(v_coa_debet), '') = ''
       OR COALESCE(BTRIM(v_coa_kredit), '') = ''
    THEN
        RAISE EXCEPTION
            'MATERIAL RELEASE % : akun COA tidak lengkap (debet=%, kredit=%). Periksa konfigurasi_umum.pproduksi dan mbarang.ppersediaan untuk barang %.',
            BTRIM(p_docno), COALESCE(v_coa_debet, ''),
            COALESCE(v_coa_kredit, ''), BTRIM(v_dtl.idbarang);
    END IF;

    v_batch := BTRIM(COALESCE(v_dtl.spec, ''));

    -- 1) Harga snapshot/manual, lalu average batch yang tertulis di MR.
    v_harga := COALESCE(
        NULLIF(v_dtl.harga, 0),
        sc_trx.fn_inventory_avg_before(
            v_dtl.idbarang,
            COALESCE(v_mst.idlocation, ''),
            v_batch,
            COALESCE(v_mst.docdate, CURRENT_DATE),
            CURRENT_TIMESTAMP::timestamp,
            v_dtl.uniqueid
        )
    );

    -- 2) Jika batch kosong / batch tidak punya saldo, cari batch lain
    --    yang benar-benar punya saldo pada tanggal MR.
    IF COALESCE(v_harga, 0) <= 0 THEN
        SELECT BTRIM(s.batch),
               ROUND(
                   SUM(CASE
                           WHEN COALESCE(s.qty_in, 0) <> 0 THEN COALESCE(s.totalcost, 0)
                           WHEN COALESCE(s.qty_out, 0) <> 0 THEN -COALESCE(s.totalcost, 0)
                           ELSE 0
                       END)
                   / NULLIF(SUM(COALESCE(s.qty_in, 0) - COALESCE(s.qty_out, 0)), 0),
                   6
               )
          INTO v_batch, v_harga
          FROM sc_trx.stkblc s
         WHERE BTRIM(s.idbarang) = BTRIM(v_dtl.idbarang)
           AND BTRIM(s.idlocation) = BTRIM(COALESCE(v_mst.idlocation, ''))
           AND COALESCE(BTRIM(s.grouptype), 'STOCK') = 'STOCK'
           AND (
               s.docdate < COALESCE(v_mst.docdate, CURRENT_DATE)
               OR (
                   s.docdate = COALESCE(v_mst.docdate, CURRENT_DATE)
                   AND s.trxdate <= CURRENT_TIMESTAMP
               )
           )
           AND (
               BTRIM(COALESCE(s.uniqueid, '')) <> BTRIM(COALESCE(v_dtl.uniqueid, ''))
               AND BTRIM(COALESCE(s.source_uniqueid, '')) <> BTRIM(COALESCE(v_dtl.uniqueid, ''))
           )
         GROUP BY BTRIM(s.batch)
        HAVING SUM(COALESCE(s.qty_in, 0) - COALESCE(s.qty_out, 0)) > 0
         ORDER BY SUM(COALESCE(s.qty_in, 0) - COALESCE(s.qty_out, 0)) DESC,
                  BTRIM(s.batch)
         LIMIT 1;

        v_batch := COALESCE(v_batch, '');
    END IF;

    v_harga := COALESCE(v_harga, 0);
    v_batch := COALESCE(v_batch, '');

    -- Simpan batch/harga hasil fallback ke detail MR agar audit dan
    -- repost berikutnya memakai batch yang sama.
    IF v_batch <> ''
       AND BTRIM(COALESCE(v_dtl.spec, '')) <> v_batch
    THEN
        PERFORM set_config('app.mr_rebalance', 'on', true);

        UPDATE sc_trx.materialrelease_dtl d
           SET spec = v_batch,
               harga = v_harga,
               updateby = 'REBALANCE',
               updatedate = CURRENT_TIMESTAMP
         WHERE BTRIM(d.docno) = BTRIM(p_docno)
           AND d.uniqueid = p_uniqueid;

        PERFORM set_config('app.mr_rebalance', 'off', true);
    END IF;

    IF v_harga <= 0 THEN
        RAISE EXCEPTION
            'MATERIAL RELEASE % : nilai persediaan barang % lokasi % batch % tidak ditemukan/0. Periksa stok sebelum posting.',
            BTRIM(p_docno),
            BTRIM(v_dtl.idbarang),
            BTRIM(COALESCE(v_mst.idlocation, '')),
            BTRIM(COALESCE(v_batch, ''));
    END IF;

    v_nilai := ROUND(COALESCE(v_dtl.qty, 0) * v_harga, 2);

    v_idbranch := CASE BTRIM(COALESCE(v_mst.cabang, ''))
        WHEN 'JTS1' THEN 'JTS'::CHAR(20)
        WHEN 'JTS2' THEN 'JTS'::CHAR(20)
        ELSE BTRIM(COALESCE(v_mst.cabang, ''))::CHAR(20)
    END;

    v_tx_uid := MD5(BTRIM(p_docno) || '|' || COALESCE(v_dtl.uniqueid, '') || '|mr');

    SELECT EXISTS (
        SELECT 1
          FROM sc_trx.transaction_dt
         WHERE BTRIM(docno) = BTRIM(p_docno)
           AND uniqueid = v_tx_uid
    ) INTO v_exists;


    IF v_exists THEN
        UPDATE sc_trx.transaction_dt
           SET journal_type  = 'WOISSU',
               docdate       = COALESCE(v_mst.docdate, CURRENT_DATE),
               idbranch      = v_idbranch,
               cabang        = BTRIM(COALESCE(v_mst.cabang, '')),
               type_in_out   = 'OUT',
               ref_docno     = BTRIM(COALESCE(v_mst.wono, '')),
               ref_doctype   = 'MR',
               idbarang      = BTRIM(COALESCE(v_dtl.idbarang, '')),
               namabarang    = BTRIM(COALESCE(v_dtl.nmbarang, '')),
               idunit        = BTRIM(COALESCE(v_dtl.unit, '')),
               idarea        = '',
               warehouse     = BTRIM(COALESCE(v_mst.idlocation, '')),
               batch         = v_batch,
               qty           = COALESCE(v_dtl.qty, 0),
               harga         = v_harga,
               bruto         = v_nilai,
               nilai         = v_nilai,
               dpp           = v_nilai,
               total         = v_nilai,
               idcoa         = v_coa_debet,
               counter_idcoa = v_coa_kredit,
               debet_kredit  = 'D',
               keterangan    = COALESCE(v_mst.keterangan, ''),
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
            v_tx_uid, COALESCE(v_dtl.uniqueid, ''), BTRIM(p_docno),
            'MATERIALRELEASE', 'WOISSU',
            GREATEST(COALESCE(v_dtl.idurut, 1), 1),
            COALESCE(v_mst.docdate, CURRENT_DATE),
            v_idbranch, BTRIM(COALESCE(v_mst.cabang, '')), 'OUT',
            BTRIM(COALESCE(v_mst.wono, '')), 'MR',
            BTRIM(COALESCE(v_dtl.idbarang, '')),
            BTRIM(COALESCE(v_dtl.nmbarang, '')),
            BTRIM(COALESCE(v_dtl.unit, '')),
            '', BTRIM(COALESCE(v_mst.idlocation, '')),
            '', v_batch, '',
            COALESCE(v_dtl.qty, 0), v_harga, v_nilai, 0, v_nilai,
            v_nilai, 0, v_nilai, 'NON', 'NO', 'IDR', 1,
            v_coa_debet, v_coa_kredit, 'D',
            COALESCE(v_mst.keterangan, ''),
            COALESCE(v_mst.inputby, 'SYSTEM')
        );
    END IF;
END;
$function$;

