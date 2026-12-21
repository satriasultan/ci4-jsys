-- Patch COA: journal_type WOISSU mempertahankan COA BDP dari trigger MR
-- Sumber: sc_trx.fn_resolve_transaction_coa (6 argumen)

CREATE OR REPLACE FUNCTION sc_trx.fn_resolve_transaction_coa(p_journal_type character, p_idbarang character, p_currcode character, p_idtax character, p_type_in_out character, p_current_idcoa character varying)
 RETURNS character varying
 LANGUAGE plpgsql
AS $function$
DECLARE

    /* --------------------------------------------------------
       JOURNAL TYPE
       -------------------------------------------------------- */
    v_module          TEXT;
    v_direction       TEXT;
    v_stock_effect    TEXT;
    v_accounting      TEXT;
    v_asset_effect    TEXT;


    /* --------------------------------------------------------
       MASTER BARANG
       -------------------------------------------------------- */
    v_idgroup        TEXT;
    v_ppersediaan    TEXT;
    v_psj            TEXT;
    v_pcogs           TEXT;
    v_phpproduksi    TEXT;
    v_pjasa          TEXT;
    v_pwaste         TEXT;
    v_item_idtax     TEXT;


    /* --------------------------------------------------------
       CURRENCY - PURCHASE
       -------------------------------------------------------- */
    v_phutang        TEXT;
    v_pum            TEXT;
    v_pbonus         TEXT;
    v_hutangac       TEXT;
    v_hutangbiaya1   TEXT;
    v_hutangbiaya2   TEXT;


    /* --------------------------------------------------------
       CURRENCY - SALES
       -------------------------------------------------------- */
    v_ppiutang       TEXT;
    v_pumjual        TEXT;
    v_ppendapatan    TEXT;
    v_pretur         TEXT;
    v_pdisc          TEXT;
    v_pbonusjual     TEXT;
    v_ptunai         TEXT;
    v_piutangac      TEXT;
    v_pendapatanac   TEXT;
    v_pps            TEXT;


    /* --------------------------------------------------------
       KONFIGURASI UMUM
       -------------------------------------------------------- */
    v_cfg JSONB;

    v_cfg_hpp           TEXT;
    v_cfg_labakurs      TEXT;
    v_cfg_rugikurs      TEXT;
    v_cfg_ldtb          TEXT;
    v_cfg_ldtl          TEXT;
    v_cfg_pproduksi     TEXT;
    v_cfg_ppersediaan   TEXT;
    v_cfg_psj           TEXT;
    v_cfg_pselisih      TEXT;
    v_cfg_pkas          TEXT;
    v_cfg_kaskecil      TEXT;
    v_cfg_idtax         TEXT;
    v_cfg_ispajak       TEXT;
    v_cfg_currcode      TEXT;
    v_cfg_gudang        TEXT;
    v_cfg_pjasa         TEXT;
    v_cfg_pwaste        TEXT;
    v_cfg_ppendapatan   TEXT;
    v_cfg_pretur        TEXT;


    /* --------------------------------------------------------
       HASIL
       -------------------------------------------------------- */
    v_result_coa TEXT;
    v_tax_coa    TEXT;


BEGIN

    /* WOISSU (material issue) sudah membawa COA BDP dari trigger MR.
       Jangan ditimpa menjadi akun persediaan. */
    IF UPPER(BTRIM(COALESCE(p_journal_type::TEXT, ''))) = 'WOISSU'
       AND NULLIF(BTRIM(COALESCE(p_current_idcoa::TEXT, '')), '') IS NOT NULL THEN
        RETURN BTRIM(p_current_idcoa::TEXT);
    END IF;
    /* --------------------------------------------------------
       1. LOAD JOURNAL TYPE
       -------------------------------------------------------- */

    SELECT
        TRIM(jt.module),
        TRIM(jt.direction),
        TRIM(jt.stock_effect),
        TRIM(jt.accounting_effect),
        TRIM(jt.asset_effect)
    INTO
        v_module,
        v_direction,
        v_stock_effect,
        v_accounting,
        v_asset_effect
    FROM sc_mst.journal_type jt
    WHERE jt.journal_type = p_journal_type
    LIMIT 1;


    IF NOT FOUND THEN
        RAISE EXCEPTION
            'Journal type % tidak ditemukan',
            TRIM(p_journal_type);
    END IF;


    /*
    -----------------------------------------------------------------------
    MANUAL ACCOUNTING
    -----------------------------------------------------------------------
    COA utama berasal dari input transaction_dt.idcoa.
    Resolver tidak menggantinya dengan COA operational master.
    -----------------------------------------------------------------------
    */
    IF TRIM(p_journal_type) IN
    (
        'JVGENL',
        'UMTITP',
        'NDKAPD',
        'NDKAPK',
        'NDKARD',
        'NDKARK',
        'GIROIN',
        'GIROUT',
        'FXREAL',
        'FXUNRL',
        'ARWOFF',
        'APWOFF',
        'BADPRV',
        'BADREV',
        'UNEARN',
        'UNEREL',
        'PAYROL',
		'OPENAP',
		'OPENAR'
    )
    THEN

        v_result_coa :=
            NULLIF(BTRIM(COALESCE(p_current_idcoa,'')), '');

        IF v_result_coa IS NOT NULL
           AND NOT EXISTS
           (
               SELECT 1
               FROM sc_mst.coa c
               WHERE BTRIM(c.idcoa::TEXT)
                     = BTRIM(v_result_coa)
           )
        THEN
            RAISE EXCEPTION
                'COA input % untuk journal_type % tidak ditemukan di sc_mst.coa',
                v_result_coa,
                TRIM(p_journal_type);
        END IF;

        RETURN v_result_coa;

    END IF;


    /* --------------------------------------------------------
       2. LOAD MASTER BARANG
       -------------------------------------------------------- */

    IF NULLIF(BTRIM(COALESCE(p_idbarang, '')), '') IS NOT NULL
    THEN

        SELECT
            NULLIF(BTRIM(to_jsonb(b)->>'idgroup'), ''),
            NULLIF(BTRIM(to_jsonb(b)->>'ppersediaan'), ''),
            NULLIF(BTRIM(to_jsonb(b)->>'psj'), ''),
            NULLIF(BTRIM(to_jsonb(b)->>'pcogs'), ''),
            NULLIF(BTRIM(to_jsonb(b)->>'phpproduksi'), ''),
            NULLIF(BTRIM(to_jsonb(b)->>'pjasa'), ''),
            NULLIF(BTRIM(to_jsonb(b)->>'pwaste'), ''),
            NULLIF(BTRIM(to_jsonb(b)->>'idtax'), '')
        INTO
            v_idgroup,
            v_ppersediaan,
            v_psj,
            v_pcogs,
            v_phpproduksi,
            v_pjasa,
            v_pwaste,
            v_item_idtax
        FROM sc_mst.mbarang b
        WHERE BTRIM(to_jsonb(b)->>'idbarang')
            = BTRIM(COALESCE(p_idbarang, '')::TEXT)
        LIMIT 1;

    END IF;


    /* --------------------------------------------------------
       3. LOAD CURRENCY
       -------------------------------------------------------- */

    SELECT
        NULLIF(BTRIM(c.phutang::TEXT), ''),
        NULLIF(BTRIM(c.pum::TEXT), ''),
        NULLIF(BTRIM(c.pbonus::TEXT), ''),
        NULLIF(BTRIM(c.hutangac::TEXT), ''),
        NULLIF(BTRIM(c.hutangbiaya1::TEXT), ''),
        NULLIF(BTRIM(c.hutangbiaya2::TEXT), ''),

        NULLIF(BTRIM(c.ppiutang::TEXT), ''),
        NULLIF(BTRIM(c.pumjual::TEXT), ''),
        NULLIF(BTRIM(c.ppendapatan::TEXT), ''),
        NULLIF(BTRIM(c.pretur::TEXT), ''),
        NULLIF(BTRIM(c.pdisc::TEXT), ''),
        NULLIF(BTRIM(c.pbonusjual::TEXT), ''),
        NULLIF(BTRIM(c.ptunai::TEXT), ''),
        NULLIF(BTRIM(c.piutangac::TEXT), ''),
        NULLIF(BTRIM(c.pendapatanac::TEXT), ''),
        NULLIF(BTRIM(c.pps::TEXT), '')
    INTO
        v_phutang,
        v_pum,
        v_pbonus,
        v_hutangac,
        v_hutangbiaya1,
        v_hutangbiaya2,

        v_ppiutang,
        v_pumjual,
        v_ppendapatan,
        v_pretur,
        v_pdisc,
        v_pbonusjual,
        v_ptunai,
        v_piutangac,
        v_pendapatanac,
        v_pps
    FROM sc_mst.currency c
    WHERE BTRIM(c.currcode::TEXT)
        = BTRIM(COALESCE(p_currcode, 'IDR')::TEXT)
    LIMIT 1;


    /* --------------------------------------------------------
       4. LOAD KONFIGURASI UMUM
       -------------------------------------------------------- */

    SELECT to_jsonb(k)
    INTO v_cfg
    FROM sc_mst.konfigurasi_umum k
    LIMIT 1;


    v_cfg_hpp :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'hpp', '')), '');

    v_cfg_labakurs :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'labakurs', '')), '');

    v_cfg_rugikurs :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'rugikurs', '')), '');

    v_cfg_ldtb :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'ldtb', '')), '');

    v_cfg_ldtl :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'ldtl', '')), '');

    v_cfg_pproduksi :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'pproduksi', '')), '');

    v_cfg_ppersediaan :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'ppersediaan', '')), '');

    v_cfg_psj :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'psj', '')), '');

    v_cfg_pselisih :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'pselisih', '')), '');

    v_cfg_pkas :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'pkas', '')), '');

    v_cfg_kaskecil :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'kaskecil', '')), '');

    v_cfg_idtax :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'idtax', '')), '');

    v_cfg_ispajak :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'ispajak', '')), '');

    v_cfg_currcode :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'currcode', '')), '');

    v_cfg_gudang :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'gudang', '')), '');

    v_cfg_pjasa :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'pjasa', '')), '');

    v_cfg_pwaste :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'pwaste', '')), '');

    v_cfg_ppendapatan :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'ppendapatan', '')), '');

    v_cfg_pretur :=
        NULLIF(BTRIM(COALESCE(v_cfg->>'pretur', '')), '');


    /* --------------------------------------------------------
       5. PRIMARY COA BERDASARKAN MODULE / JOURNAL TYPE
       -------------------------------------------------------- */

    v_result_coa := NULL;


    /* PURCHASE */

    IF UPPER(COALESCE(v_module,'')) = 'PURCHASE'
    THEN

        IF UPPER(COALESCE(v_idgroup,'')) = 'JSA'
        THEN

            v_result_coa :=
                COALESCE(
                    v_pjasa,
                    v_cfg_pjasa
                );

        ELSE

            v_result_coa :=
                COALESCE(
                    v_ppersediaan,
                    v_cfg_ppersediaan
                );

        END IF;


    /* SALES */

    ELSIF UPPER(COALESCE(v_module,'')) = 'SALES'
    THEN

        IF UPPER(TRIM(p_journal_type)) = 'SALESX'
        THEN

            v_result_coa :=
                COALESCE(
                    v_ppendapatan,
                    v_cfg_ppendapatan
                );

        ELSIF UPPER(TRIM(p_journal_type)) = 'SALRET'
        THEN

            v_result_coa :=
                COALESCE(
                    v_pretur,
                    v_cfg_pretur
                );

        ELSIF UPPER(TRIM(p_journal_type)) IN
              ('DELIVR','DELRET')
        THEN

            v_result_coa :=
                COALESCE(
                    v_psj,
                    v_cfg_psj
                );

        END IF;


    /* INVENTORY / OPENING */

    ELSIF UPPER(COALESCE(v_module,'')) IN
          ('INVENTORY','OPENING')
    THEN

        v_result_coa :=
            COALESCE(
                v_ppersediaan,
                v_cfg_ppersediaan
            );


    /* MANUFACTURING */

    ELSIF UPPER(COALESCE(v_module,'')) = 'MANUFACTURING'
    THEN

        /*
           SCRAP + PRODUCTION:
           Primary COA mengikuti COA persediaan dari mbarang.idbarang.

           Jadi untuk:
             - SCRAPP
             - SCRREV
             - WASTEX
             - WIPINX
             - WIPOUT
             - WIPMOV
             - transaksi production/manufacturing lainnya

           tidak memakai COA waste / pproduksi sebagai primary COA.
           Jika COA persediaan barang tidak ada, fallback ke
           konfigurasi umum.
        */
        v_result_coa :=
            COALESCE(
                v_ppersediaan,
                v_cfg_ppersediaan
            );


    /* TAX */

    ELSIF UPPER(COALESCE(v_module,'')) = 'TAX'
    THEN

        SELECT x.idcoa_tax::TEXT
        INTO v_tax_coa
        FROM sc_trx.fn_get_transaction_tax_accounts
        (
            COALESCE(NULLIF(BTRIM(p_idtax),''), 'NON'),
            p_journal_type
        ) x
        WHERE NULLIF(BTRIM(x.idcoa_tax::TEXT),'') IS NOT NULL
        ORDER BY x.idgrouptax
        LIMIT 1;

        v_result_coa := v_tax_coa;


    /* FINANCE */

    ELSIF UPPER(COALESCE(v_module,'')) = 'FINANCE'
    THEN

        IF UPPER(TRIM(p_journal_type)) IN
           ('CASHIN','CASHOT','CASHAD','PAYMNT','PAYREV','RECVPT','RECREV')
        THEN

            v_result_coa :=
                COALESCE(
                    v_ptunai,
                    v_cfg_pkas,
                    v_cfg_kaskecil
                );

        ELSE

            v_result_coa :=
                NULL;

        END IF;

    END IF;


    /* --------------------------------------------------------
       6. FALLBACK
       -------------------------------------------------------- */

    v_result_coa :=
        COALESCE
        (
            v_result_coa,
            NULLIF(BTRIM(COALESCE(p_current_idcoa,'')), '')
        );


    /* --------------------------------------------------------
       7. VALIDATE AGAINST MASTER COA
       -------------------------------------------------------- */

    IF NULLIF(BTRIM(COALESCE(v_result_coa,'')), '') IS NOT NULL
    THEN

        IF NOT EXISTS
        (
            SELECT 1
            FROM sc_mst.coa c
            WHERE BTRIM(c.idcoa::TEXT)
                  = BTRIM(v_result_coa)
        )
        THEN

            RAISE EXCEPTION
                'COA % tidak ditemukan pada sc_mst.coa. journal_type=%, idbarang=%, idtax=%, currcode=%',
                v_result_coa,
                TRIM(p_journal_type),
                COALESCE(TRIM(p_idbarang),''),
                COALESCE(TRIM(p_idtax),''),
                COALESCE(TRIM(p_currcode),'');
        END IF;

    END IF;


    RETURN NULLIF(BTRIM(v_result_coa), '');

END;
$function$

