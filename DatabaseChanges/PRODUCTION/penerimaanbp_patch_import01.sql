-- =====================================================================
-- IMPORT PENERIMAAN BARANG PRODUKSI (I.R.A.9)
-- Staging tables untuk upload -> kroscek -> simpan final.
-- Tidak mengubah tabel/trigger transaksi yang sudah ada.
-- Jalankan SEKALI oleh DBA (psql/pgAdmin). Rerun-safe.
-- =====================================================================

CREATE TABLE IF NOT EXISTS sc_im.penerimaanbp_mst_imp
(
    id              bigserial PRIMARY KEY,
    batch_import    varchar(40) NOT NULL,
    docno           character(30),
    docdate         date,
    cabang          character(30),
    pemohon         varchar(100),
    idlocation      character(12),
    nmlocation      varchar(50),
    tabno           character(50),
    woeno           character(30),
    wono            character(30),
    bomno           character(30),
    desc_bom        text,
    idbarang_jadi   character(50),
    nmbarang_jadi   text,
    buildfor        numeric(18,2) DEFAULT 0,
    ttlprice        numeric(18,2) DEFAULT 0,
    buildunit       character(30),
    batchno         character(50),
    bagian          character(30),
    docref          character(30),
    status          character(6) DEFAULT 'E',
    keterangan      text,
    source_row      integer DEFAULT 0,
    inputby         varchar(50),
    inputdate       timestamp without time zone
);

CREATE INDEX IF NOT EXISTS idx_pbp_imp_mst_batch ON sc_im.penerimaanbp_mst_imp (batch_import);
CREATE INDEX IF NOT EXISTS idx_pbp_imp_mst_docno ON sc_im.penerimaanbp_mst_imp (docno);
CREATE INDEX IF NOT EXISTS idx_pbp_imp_mst_user ON sc_im.penerimaanbp_mst_imp (inputby);

CREATE TABLE IF NOT EXISTS sc_im.penerimaanbp_dtl_imp
(
    id              bigserial PRIMARY KEY,
    batch_import    varchar(40) NOT NULL,
    docno           character(30),
    idurut_view     integer DEFAULT 0,
    source_row      integer DEFAULT 0,
    doctype_detail  character(20) DEFAULT 'MATERIAL',
    idbarang        character(50),
    nmbarang        text,
    unit            character(20),
    qty             numeric(18,2) DEFAULT 0,
    harga           numeric(18,2) DEFAULT 0,
    nilai           numeric(18,2) DEFAULT 0,
    spec            character(100),
    issub           character(6) DEFAULT 'F',
    description     text,
    status          character(6) DEFAULT 'E',
    inputby         varchar(50),
    inputdate       timestamp without time zone
);

CREATE INDEX IF NOT EXISTS idx_pbp_imp_dtl_batch ON sc_im.penerimaanbp_dtl_imp (batch_import);
CREATE INDEX IF NOT EXISTS idx_pbp_imp_dtl_docno ON sc_im.penerimaanbp_dtl_imp (docno);
CREATE INDEX IF NOT EXISTS idx_pbp_imp_dtl_user ON sc_im.penerimaanbp_dtl_imp (inputby);

