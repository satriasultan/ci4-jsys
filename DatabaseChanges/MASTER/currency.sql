AUD	AUSTRALIA DOLLAR (LUAR NEGRI)
EUR	EURO (LUAR NEGERI)
IDR	RUPIAH
RMB	CHINESE YUAN (LUAR NEGERI)
SGD	SINGAPORE DOLLAR ( LUAR NEGERI )
USD	UNITED STATES DOLLAR ( LUAR NEGERI )
YEN	YEN JEPANG ( LUAR NEGERI )

CREATE TABLE IF NOT EXISTS sc_mst.currency
(
    id SERIAL NOT NULL,
    currcode character(3) COLLATE pg_catalog."default" NOT NULL,
    currname character(50) COLLATE pg_catalog."default" NOT NULL,
    createdby CHARACTER(20),
    createddate TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby CHARACTER(20),
    updatedate TIMESTAMP WITHOUT TIME ZONE,
    --pembelian
    phutang character(20),
    pum character(20),
    pbonus character(20),
    hutangac character(20),
    hutangbiaya1 character(20),
    hutangbiaya2 character(20),
    --penjualan
    ppiutang character(20),
    pumjual character(20),
    ppendapatan character(20),
    pretur character(20),
    pdisc character(20),
    pbonusjual character(20),
    ptunai character(20),
    piutangac character(20),
    pendapatanac character(20),
    pps character(20),
    CONSTRAINT currency_pkey PRIMARY KEY (id)
)

TABLESPACE pg_default;

ALTER TABLE IF EXISTS sc_mst.currency
    OWNER to postgres;
	
delete from sc_mst.exchangerate ;
delete from sc_mst.currency ;
INSERT INTO sc_mst.currency 
(currcode, currname, createdby,
phutang, pum, pbonus, hutangac, hutangbiaya1, hutangbiaya2,
ppiutang, pumjual, ppendapatan, pretur, pdisc, pbonusjual, ptunai, piutangac, pendapatanac, pps)
VALUES

-- IDR
('IDR','RUPIAH','SYSTEM',
NULL,NULL,NULL,NULL,NULL,NULL,
NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),

-- USD
('USD','UNITED STATES DOLLAR (LUAR NEGERI)','SYSTEM',
NULL,NULL,NULL,NULL,NULL,NULL,
NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),

-- EUR
('EUR','EURO (LUAR NEGERI)','SYSTEM',
NULL,NULL,NULL,NULL,NULL,NULL,
NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),

-- AUD
('AUD','AUSTRALIA DOLLAR (LUAR NEGERI)','SYSTEM',
NULL,NULL,NULL,NULL,NULL,NULL,
NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),

-- SGD
('SGD','SINGAPORE DOLLAR (LUAR NEGERI)','SYSTEM',
NULL,NULL,NULL,NULL,NULL,NULL,
NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),

-- RMB
('RMB','CHINESE YUAN (LUAR NEGERI)','SYSTEM',
NULL,NULL,NULL,NULL,NULL,NULL,
NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),

-- YEN
('YEN','YEN JEPANG (LUAR NEGERI)','SYSTEM',
NULL,NULL,NULL,NULL,NULL,NULL,
NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);

	
	
-- Table: sc_mst.exchangerate

-- DROP TABLE IF EXISTS sc_mst.exchangerate;

CREATE TABLE IF NOT EXISTS sc_mst.exchangerate
(
    id SERIAL NOT NULL,
    exchangedate timestamp without time zone,
    nilai numeric(18,2),
    idcurr integer NOT NULL,
    CONSTRAINT exchangerate_pkey PRIMARY KEY (id),
    CONSTRAINT fk_currcode FOREIGN KEY (idcurr)
        REFERENCES sc_mst.currency (id) MATCH SIMPLE
        ON UPDATE CASCADE
        ON DELETE RESTRICT
)

TABLESPACE pg_default;

ALTER TABLE IF EXISTS sc_mst.exchangerate
    OWNER to postgres;




ALTER TABLE sc_mst.exchangerate
add column createdby CHARACTER(20),
add column createddate TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
add column updateby CHARACTER(20),
add column updatedate TIMESTAMP WITHOUT TIME ZONE

ALTER TABLE sc_mst.currency
ADD CONSTRAINT currency_currcode_unique
UNIQUE (currcode);

ALTER TABLE sc_mst.exchangerate
ALTER COLUMN nilai TYPE NUMERIC(18,4)
USING nilai::NUMERIC(18,4);
/* nilai coa persediaan*/
BEGIN;

-- =========================================================
-- CLEAN EXISTING MASTER
-- =========================================================

DELETE FROM sc_mst.exchangerate;
DELETE FROM sc_mst.currency;


-- =========================================================
-- INSERT MASTER CURRENCY + COA
-- =========================================================

INSERT INTO sc_mst.currency
(
    currcode,
    currname,
    createdby,

    -- PEMBELIAN
    phutang,
    pum,
    pbonus,
    hutangac,
    hutangbiaya1,
    hutangbiaya2,

    -- PENJUALAN
    ppiutang,
    pumjual,
    ppendapatan,
    pretur,
    pdisc,
    pbonusjual,
    ptunai,
    piutangac,
    pendapatanac,
    pps,

    createddate,
    updateby,
    updatedate
)
VALUES

-- =========================================================
-- IDR
-- =========================================================
(
    'IDR',
    'RUPIAH',
    'SYSTEM',

    -- PEMBELIAN
    '213102',
    '117101',
    '5116',
    '213101',
    '216101',
    '216101',

    -- PENJUALAN
    '113101',
    '218101',
    '411101',
    '431101',
    '421101',
    '421101',
    '111103',
    '113101',
    '411101',
    '441101',

    NOW(),
    'SYSTEM',
    NOW()
),

-- =========================================================
-- USD
-- =========================================================
(
    'USD',
    'UNITED STATES DOLLAR (LUAR NEGERI)',
    'SYSTEM',

    -- PEMBELIAN
    '213201',
    '117102',
    '5116',
    '213201',
    '213201',
    '213201',

    -- PENJUALAN
    '113201',
    '218102',
    '411201',
    '431201',
    '421201',
    '421201',
    '111103',
    '113201',
    '441101',
    '441101',

    NOW(),
    'SYSTEM',
    NOW()
),

-- =========================================================
-- EUR
-- =========================================================
(
    'EUR',
    'EURO (LUAR NEGERI)',
    'SYSTEM',

    -- PEMBELIAN
    '213201',
    '117202',
    '5116',
    '213201',
    '213201',
    '213201',

    -- PENJUALAN
    '113201',
    '218102',
    '411201',
    '431201',
    '421201',
    '441101',
    '111103',
    '113201',
    '441101',
    '441101',

    NOW(),
    'SYSTEM',
    NOW()
),

-- =========================================================
-- AUD
-- =========================================================
(
    'AUD',
    'AUSTRALIA DOLLAR (LUAR NEGERI)',
    'SYSTEM',

    -- PEMBELIAN
    '213102',
    '117102',
    '5116',
    '213102',
    '213102',
    '213102',

    -- PENJUALAN
    '113102',
    '218102',
    '411101',
    '431102',
    '421102',
    '441101',
    '111103',
    '113102',
    '441101',
    '441101',

    NOW(),
    'SYSTEM',
    NOW()
),

-- =========================================================
-- SGD
-- =========================================================
(
    'SGD',
    'SINGAPORE DOLLAR (LUAR NEGERI)',
    'SYSTEM',

    -- PEMBELIAN
    '213201',
    '117202',
    '5116',
    '213201',
    '213201',
    '213201',

    -- PENJUALAN
    '113201',
    '218102',
    '411201',
    '431201',
    '421201',
    '421201',
    '111103',
    '113201',
    '441101',
    '441101',

    NOW(),
    'SYSTEM',
    NOW()
),

-- =========================================================
-- RMB
-- =========================================================
(
    'RMB',
    'CHINESE YUAN (LUAR NEGERI)',
    'SYSTEM',

    -- PEMBELIAN
    '213201',
    '117202',
    '5116',
    '213201',
    '213201',
    '213201',

    -- PENJUALAN
    '113201',
    '218102',
    '411201',
    '431201',
    '421201',
    '421201',
    '111103',
    '113201',
    '411101',
    '441101',

    NOW(),
    'SYSTEM',
    NOW()
),

-- =========================================================
-- YEN
-- =========================================================
(
    'YEN',
    'YEN JEPANG (LUAR NEGERI)',
    'SYSTEM',

    -- PEMBELIAN
    '213201',
    '117102',
    '5116',
    '213201',
    '213201',
    '213201',

    -- PENJUALAN
    '113201',
    '218102',
    '411201',
    '431201',
    '421201',
    '421201',
    '111103',
    '113201',
    '441101',
    '441101',

    NOW(),
    'SYSTEM',
    NOW()
);

/* TAMBAHAN CURRENCY EXCHANGE RATE IMPORT */


alter table sc_mst.exchangerate add column currcode character(3);


-- ============================================================
-- ONE SHOT EXECUTE
-- IMPORT EXCHANGE RATE
-- PostgreSQL 18
--
-- SOURCE : sc_im.exchangerate_import
-- TARGET : sc_mst.exchangerate
--
-- RULE:
-- 1. MATCH BY exchangedate + idcurr
-- 2. EXISTING DATA = UPDATE
-- 3. NEW DATA      = INSERT
-- 4. INVALID DATA  = SKIP
-- 5. PROCESSED DATA WILL NOT BE IMPORTED AGAIN
-- ============================================================

BEGIN;

-- ============================================================
-- 1. CREATE STAGING TABLE
-- ============================================================

CREATE SCHEMA IF NOT EXISTS sc_im;

CREATE TABLE IF NOT EXISTS sc_im.exchangerate_import
(
    id              BIGSERIAL PRIMARY KEY,
    batchid         VARCHAR(50),
    exchangedate    TIMESTAMP WITHOUT TIME ZONE NOT NULL,
    currcode        VARCHAR(3) NOT NULL,
    nilai           NUMERIC(18,4) NOT NULL,
    isvalid         BOOLEAN DEFAULT FALSE,
    errormessage    TEXT,
    isprocessed     BOOLEAN DEFAULT FALSE,
    processdate     TIMESTAMP WITHOUT TIME ZONE,
    createdby       CHARACTER(20),
    createddate     TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_exchangerate_import_batch
ON sc_im.exchangerate_import(batchid);

-- ============================================================
-- 2. MASTER UNIQUE CONSTRAINT
-- ============================================================

CREATE UNIQUE INDEX IF NOT EXISTS uq_exchangerate_date_curr
ON sc_mst.exchangerate(exchangedate, idcurr);

-- ============================================================
-- 3. VALIDATION
-- ============================================================

UPDATE sc_im.exchangerate_import i
SET
    isvalid = (
        c.id IS NOT NULL
        AND i.nilai > 0
    ),
    errormessage = CASE
        WHEN c.id IS NULL
            THEN 'Currency tidak ditemukan'
        WHEN i.nilai <= 0
            THEN 'Nilai exchange rate harus lebih besar dari 0'
        ELSE NULL
    END
FROM (
    SELECT id, currcode
    FROM sc_mst.currency
) c
WHERE c.currcode = i.currcode
  AND i.isprocessed = FALSE;

UPDATE sc_im.exchangerate_import i
SET
    isvalid = FALSE,
    errormessage = 'Currency tidak ditemukan'
WHERE i.isprocessed = FALSE
  AND NOT EXISTS (
      SELECT 1
      FROM sc_mst.currency c
      WHERE c.currcode = i.currcode
  );

-- ============================================================
-- 4. PREVENT DUPLICATE ROWS IN SAME BATCH
-- ============================================================

WITH duplicates AS
(
    SELECT
        id,
        ROW_NUMBER() OVER (
            PARTITION BY batchid, exchangedate, currcode
            ORDER BY id DESC
        ) AS rn
    FROM sc_im.exchangerate_import
    WHERE isprocessed = FALSE
      AND isvalid = TRUE
)
UPDATE sc_im.exchangerate_import i
SET
    isvalid = FALSE,
    errormessage = 'Duplikasi tanggal dan currency dalam batch'
FROM duplicates d
WHERE i.id = d.id
  AND d.rn > 1;

-- ============================================================
-- 5. UPSERT TO MASTER
-- ============================================================

INSERT INTO sc_mst.exchangerate
(
    exchangedate,
    nilai,
    idcurr,
    createdby,
    createddate
)
SELECT
    i.exchangedate,
    i.nilai,
    c.id,
    i.createdby,
    CURRENT_TIMESTAMP
FROM sc_im.exchangerate_import i
JOIN sc_mst.currency c
    ON c.currcode = i.currcode
WHERE i.isprocessed = FALSE
  AND i.isvalid = TRUE

ON CONFLICT (exchangedate, idcurr)
DO UPDATE SET
    nilai = EXCLUDED.nilai,
    updateby = EXCLUDED.createdby,
    updatedate = CURRENT_TIMESTAMP;

-- ============================================================
-- 6. MARK PROCESSED
-- ============================================================

UPDATE sc_im.exchangerate_import
SET
    isprocessed = TRUE,
    processdate = CURRENT_TIMESTAMP
WHERE isprocessed = FALSE
  AND isvalid = TRUE;

COMMIT;

-- ============================================================
-- 7. IMPORT RESULT
-- ============================================================

SELECT
    COUNT(*) AS total_import,
    COUNT(*) FILTER (WHERE isvalid) AS valid,
    COUNT(*) FILTER (WHERE NOT isvalid) AS invalid,
    COUNT(*) FILTER (WHERE isprocessed) AS processed,
    COUNT(*) FILTER (
        WHERE NOT isvalid AND NOT isprocessed
    ) AS failed
FROM sc_im.exchangerate_import;






COMMIT;




