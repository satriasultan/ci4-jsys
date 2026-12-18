-- Ubah inisialisasi idarea pada transaksi PenerimaanBP menjadi string kosong.
-- Jalankan setelah function/trigger PenerimaanBP yang berlaku.

CREATE OR REPLACE FUNCTION sc_trx.fn_sync_penerimaanbp_dtl_to_transaction(
    p_docno    TEXT,
    p_uniqueid TEXT
)
RETURNS VOID
LANGUAGE plpgsql
AS $function$
DECLARE
    v_mst        sc_trx.penerimaanbp_mst%ROWTYPE;
    v_dtl        sc_trx.penerimaanbp_dtl%ROWTYPE;
    v_tx_uid     TEXT;
    v_idbranch   CHAR(20);
    v_coa_debet  VARCHAR(20);
    v_coa_kredit VARCHAR(20);
    v_harga      NUMERIC(18,6);
    v_nilai      NUMERIC(18,2);
    v_exists     BOOLEAN;
BEGIN
    SELECT * INTO v_mst
      FROM sc_trx.penerimaanbp_mst
     WHERE BTRIM(docno) = BTRIM(p_docno);
    IF NOT FOUND THEN RETURN; END IF;

    SELECT * INTO v_dtl
      FROM sc_trx.penerimaanbp_dtl
     WHERE BTRIM(docno) = BTRIM(p_docno)
       AND uniqueid = p_uniqueid;
    IF NOT FOUND THEN RETURN; END IF;

    IF UPPER(BTRIM(COALESCE(v_dtl.doctype_detail, 'MATERIAL'))) <> 'MATERIAL' THEN
        RETURN;
    END IF;

    SELECT BTRIM(pproduksi) INTO v_coa_kredit
      FROM sc_mst.konfigurasi_umum
     LIMIT 1;

    SELECT BTRIM(ppersediaan) INTO v_coa_debet
      FROM sc_mst.mbarang
     WHERE BTRIM(idbarang) = BTRIM(v_dtl.idbarang)
     LIMIT 1;

    v_harga := COALESCE(NULLIF(v_dtl.harga, 0), NULL);
    IF v_harga IS NULL THEN
        IF COALESCE(UPPER(BTRIM(v_dtl.issub)), 'F') = 'F' THEN
            SELECT standartcost INTO v_harga
              FROM sc_trx.workingorder_bom_dtl
             WHERE BTRIM(docref) = BTRIM(v_mst.wono)
               AND BTRIM(idbarang) = BTRIM(v_dtl.idbarang)
               AND UPPER(BTRIM(doctype_detail)) = 'MATERIAL'
             LIMIT 1;
        ELSE
            SELECT newcost INTO v_harga
              FROM sc_mst.standart_cost_dtl
             WHERE BTRIM(idbarang) = BTRIM(v_dtl.idbarang)
               AND status = 'F'
             ORDER BY activedate DESC
             LIMIT 1;
        END IF;
    END IF;

    v_harga := COALESCE(v_harga, 0);
    v_nilai := COALESCE(NULLIF(v_dtl.nilai, 0), v_harga * COALESCE(v_dtl.qty, 0), 0);

    v_idbranch := CASE BTRIM(COALESCE(v_mst.cabang, ''))
        WHEN 'JTS1' THEN 'JTS'::CHAR(20)
        WHEN 'JTS2' THEN 'JTS'::CHAR(20)
        ELSE BTRIM(COALESCE(v_mst.cabang, ''))::CHAR(20)
    END;

    v_tx_uid := MD5(BTRIM(p_docno) || '|' || COALESCE(v_dtl.uniqueid, '') || '|pr');

    SELECT EXISTS (
        SELECT 1
          FROM sc_trx.transaction_dt
         WHERE BTRIM(docno) = BTRIM(p_docno)
           AND uniqueid = v_tx_uid
    ) INTO v_exists;

    IF v_exists THEN
        UPDATE sc_trx.transaction_dt
           SET journal_type  = 'WORECV',
               type_in_out   = 'IN',
               docdate       = COALESCE(v_mst.docdate, CURRENT_DATE),
               idbranch      = v_idbranch,
               cabang        = BTRIM(COALESCE(v_mst.cabang, '')),
               idbarang      = BTRIM(COALESCE(v_dtl.idbarang, '')),
               namabarang    = BTRIM(COALESCE(v_dtl.nmbarang, '')),
               idunit        = BTRIM(COALESCE(v_dtl.unit, '')),
               idarea        = '',
               warehouse     = BTRIM(COALESCE(v_mst.idlocation, '')),
               bin           = '',
               batch         = BTRIM(COALESCE(v_mst.batchno, '')),
               lotno         = '',
               qty           = COALESCE(v_dtl.qty, 0),
               harga         = v_harga,
               bruto         = v_nilai,
               discount      = 0,
               nilai         = v_nilai,
               dpp           = v_nilai,
               pajak         = 0,
               total         = v_nilai,
               idtax         = 'NON',
               isinclusive   = 'NO',
               currcode      = 'IDR',
               kurs          = 1,
               idcoa         = v_coa_debet,
               counter_idcoa = v_coa_kredit,
               debet_kredit  = 'D',
               keterangan    = COALESCE(v_mst.keterangan, ''),
               updatedby     = v_mst.updateby,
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
            'PENERIMAANBP', 'WORECV',
            GREATEST(COALESCE(v_dtl.idurut, 1), 1),
            COALESCE(v_mst.docdate, CURRENT_DATE),
            v_idbranch, BTRIM(COALESCE(v_mst.cabang, '')), 'IN',
            BTRIM(COALESCE(v_mst.wono, '')), 'PR',
            BTRIM(COALESCE(v_dtl.idbarang, '')),
            BTRIM(COALESCE(v_dtl.nmbarang, '')),
            BTRIM(COALESCE(v_dtl.unit, '')),
            '', BTRIM(COALESCE(v_mst.idlocation, '')),
            '', BTRIM(COALESCE(v_mst.batchno, '')), '',
            COALESCE(v_dtl.qty, 0), v_harga, v_nilai, 0, v_nilai,
            v_nilai, 0, v_nilai, 'NON', 'NO', 'IDR', 1,
            v_coa_debet, v_coa_kredit, 'D',
            COALESCE(v_mst.keterangan, ''),
            COALESCE(v_mst.inputby, 'SYSTEM')
        );
    END IF;
END;
$function$;

