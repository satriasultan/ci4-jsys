BEGIN;

-- =========================================================
-- HAPUS SEMUA MENU BRANCH JTS DENGAN PREFIX 'I.'
-- =========================================================
DELETE FROM sc_mst.menuprg
WHERE branch = 'JTS'
  AND kodemenu LIKE 'I.%';

-- =========================================================
-- ROOT MENU (child = 'U')
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
('JTS', 1, 'I.M', 'MASTER',                '0', '0', 'U', false, 'fa-gear',        '#', 'LEFT', 'NO'),
('JTS', 2, 'I.P', 'PEMBELIAN',             '0', '0', 'U', false, 'fa-cart-plus',   '#', 'LEFT', 'NO'),
('JTS', 3, 'I.Q', 'PERSEDIAAN',            '0', '0', 'U', false, 'fa-cubes',       '#', 'LEFT', 'NO'),
('JTS', 4, 'I.S', 'PENJUALAN',             '0', '0', 'U', false, 'fa-area-chart',  '#', 'LEFT', 'NO'),
('JTS', 5, 'I.T', 'TOOLS',                 '0', '0', 'U', false, 'fa-wrench',      '#', 'LEFT', 'NO'),
('JTS', 6, 'I.L', 'AR/AP',                 '0', '0', 'U', false, 'fa-book',        '#', 'LEFT', 'NO'),
('JTS', 7, 'I.J', 'PAJAK',                 '0', '0', 'U', false, 'fa-percent',     '#', 'LEFT', 'NO'),
('JTS', 8, 'I.K', 'KEUANGAN & ACCOUNTING', '0', '0', 'U', false, 'fa-dollar',      '#', 'LEFT', 'NO'),
('JTS', 9, 'I.R', 'PRODUCTION',            '0', '0', 'U', false, 'fa-industry',    '#', 'LEFT', 'NO'),
('JTS', 10,'I.H', 'LAPORAN',               '0', '0', 'U', false, 'fa-folder-open', '#', 'LEFT', 'NO');


-- =========================================================
-- MASTER (I.M) — Parent + Sub + Child
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
-- Sub parent (child = 'S')
('JTS', 1, 'I.M.A', 'ADMIN SYSTEM', 'I.M', '0',   'S', false, 'fa-gears',  '',        'LEFT', 'NO'),
('JTS', 2, 'I.M.B', 'MASTER DATA',  'I.M', '0',   'S', false, 'fa-gear',   '',        'LEFT', 'NO'),
('JTS', 3, 'I.M.C', 'SETTINGS',     'I.M', '0',   'S', false, 'fa-gear',   '',        'LEFT', 'NO'),

-- I.M.A children (dari data existing kamu)
('JTS', 2, 'I.M.A.4',  'PROGRAM', 'I.M', 'I.M.A', 'P', false, 'fa-bars', 'master/menu',              'LEFT', 'NO'),
('JTS', 1, 'I.M.A.5',  'USER',    'I.M', 'I.M.A', 'P', false, 'fa-user', 'master/user',              'LEFT', 'NO'),
('JTS', 3, 'I.M.A.13', 'ROLE',    'I.M', 'I.M.A', 'P', false, 'fa-user', 'master/role',              'LEFT', 'NO'),

-- I.M.B children
('JTS', 1,  'I.M.B.1',  'MASTER CUSTOMER',        'I.M', 'I.M.B', 'P', false, 'fa-lightbulb-o', 'master/data/customer',       'LEFT', 'NO'),
('JTS', 2,  'I.M.B.2',  'MASTER SUPPLIER',        'I.M', 'I.M.B', 'P', false, 'fa-list-alt',    'master/data/supplier',       'LEFT', 'NO'),
('JTS', 3,  'I.M.B.3',  'MASTER TAX',             'I.M', 'I.M.B', 'P', false, 'fa-calendar',    'master/data/tax',            'LEFT', 'NO'),
('JTS', 4,  'I.M.B.4',  'MASTER CURRENCY',        'I.M', 'I.M.B', 'P', false, 'fa-list-alt',    'master/data/currency',       'LEFT', 'NO'),
('JTS', 5,  'I.M.B.5',  'MASTER COA',             'I.M', 'I.M.B', 'P', false, 'fa-list-alt',    'master/data/coa',            'LEFT', 'NO'),
('JTS', 6,  'I.M.B.6',  'MASTER JOB',             'I.M', 'I.M.B', 'P', false, 'fa-folder',      'master/data/job',            'LEFT', 'NO'),
('JTS', 7,  'I.M.B.7',  'MASTER WAREHOUSE',       'I.M', 'I.M.B', 'P', false, 'fa-external-link','master/data/location',      'LEFT', 'NO'),
('JTS', 8,  'I.M.B.8',  'MASTER SUB LOCATION',    'I.M', 'I.M.B', 'P', false, 'fa-traceability','master/data/area',           'LEFT', 'NO'),
('JTS', 9,  'I.M.B.9',  'MASTER COST CENTER',     'I.M', 'I.M.B', 'P', false, 'fa-traceability','master/data/cc',             'LEFT', 'NO'),
('JTS', 10, 'I.M.B.10', 'MASTER BARANG',          'I.M', 'I.M.B', 'P', false, 'fa-traceability','master/data/barang',         'LEFT', 'NO'),
('JTS', 11, 'I.M.B.11', 'MASTER GOLONGAN BARANG', 'I.M', 'I.M.B', 'P', false, 'fa-traceability','master/data/golonganbarang', 'LEFT', 'NO'),
('JTS', 12, 'I.M.B.12', 'MASTER JENIS PRODUK',    'I.M', 'I.M.B', 'P', false, 'fa-traceability','master/data/jenisproduk',    'LEFT', 'NO'),
('JTS', 13, 'I.M.B.13', 'MASTER KELOMPOK BARANG', 'I.M', 'I.M.B', 'P', false, 'fa-traceability','master/data/kelompokbarang', 'LEFT', 'NO'),
('JTS', 14, 'I.M.B.14', 'MASTER PRINCIPAL',       'I.M', 'I.M.B', 'P', false, 'fa-traceability','master/data/principal',      'LEFT', 'NO'),

-- I.M.C children
('JTS', 1, 'I.M.C.1', 'GENERAL', 'I.M', 'I.M.C', 'P', false, 'fa-sign-in', 'master/settings/general', 'LEFT', 'NO');


-- =========================================================
-- PEMBELIAN (I.P)
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
('JTS', 1, 'I.P.A',   'TRANSAKSI',                  'I.P', '0',     'S', false, 'fa-right-left', '',                        'LEFT', 'NO'),
('JTS', 1, 'I.P.A.1', 'PERMINTAAN PEMBELIAN(PP)',   'I.P', 'I.P.A', 'P', false, 'fa-lightbulb-o','purchase/trans/pp',       'LEFT', 'NO'),
('JTS', 2, 'I.P.A.2', 'VOID PP',                    'I.P', 'I.P.A', 'P', false, 'fa-lightbulb-o','purchase/trans/voidpp',   'LEFT', 'NO'),
('JTS', 3, 'I.P.A.3', 'PURCHASE ORDER (PO)',        'I.P', 'I.P.A', 'P', false, 'fa-lightbulb-o','purchase/trans/po',       'LEFT', 'NO'),
('JTS', 4, 'I.P.A.4', 'VOID PO',                    'I.P', 'I.P.A', 'P', false, 'fa-lightbulb-o','purchase/trans/voidpo',   'LEFT', 'NO'),
('JTS', 5, 'I.P.A.5', 'UANG MUKA PEMBELIAN',        'I.P', 'I.P.A', 'P', false, 'fa-lightbulb-o','purchase/trans/umb',      'LEFT', 'NO'),
('JTS', 6, 'I.P.A.6', 'PENERIMAAN PEMBELIAN',       'I.P', 'I.P.A', 'P', false, 'fa-lightbulb-o','purchase/trans/lpb',      'LEFT', 'NO'),
('JTS', 7, 'I.P.A.7', 'RETUR PEMBELIAN',            'I.P', 'I.P.A', 'P', false, 'fa-lightbulb-o','purchase/trans/returbeli','LEFT', 'NO');


-- =========================================================
-- PERSEDIAAN (I.Q)
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
('JTS', 1, 'I.Q.A',   'TRANSAKSI',                     'I.Q', '0',     'S', false, 'fa-right-left', '',                                  'LEFT', 'NO'),
('JTS', 1, 'I.Q.A.1', 'PERINTAH TRANSFER LOKASI',      'I.Q', 'I.Q.A', 'P', false, 'fa-lightbulb-o','persediaan/trans/perintah_transfer','LEFT', 'NO'),
('JTS', 2, 'I.Q.A.2', 'TRANSFER ANTAR LOKASI',         'I.Q', 'I.Q.A', 'P', false, 'fa-lightbulb-o','persediaan/trans/transfer_lokasi', 'LEFT', 'NO'),
('JTS', 3, 'I.Q.A.3', 'AJUSTMENT STOCK',               'I.Q', 'I.Q.A', 'P', false, 'fa-lightbulb-o','persediaan/trans/ajustment_stock', 'LEFT', 'NO'),
('JTS', 4, 'I.Q.A.4', 'AJUSTMENT ITEM (VALUE)',        'I.Q', 'I.Q.A', 'P', false, 'fa-lightbulb-o','persediaan/trans/ajustment_item_value','LEFT','NO'),
('JTS', 5, 'I.Q.A.5', 'PEMAKAIAN BARANG',              'I.Q', 'I.Q.A', 'P', false, 'fa-lightbulb-o','persediaan/trans/pmk_brng',        'LEFT', 'NO'),
('JTS', 6, 'I.Q.A.6', 'PENERIMAAN BARANG',             'I.Q', 'I.Q.A', 'P', false, 'fa-lightbulb-o','persediaan/trans/pnm_barang',      'LEFT', 'NO');


-- =========================================================
-- PENJUALAN (I.S)
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
('JTS', 1, 'I.S.A',   'PRE PENJUALAN',          'I.S',  '0',     'S', false, 'fa-list-alt',   '#',                            'LEFT', 'NO'),
('JTS', 2, 'I.S.A.2', 'PRICE PROPOSAL',         'I.S',  'I.S.A', 'P', false, 'fa-handshake-o', 'sales/presales/priceproposal','LEFT', 'NO'),
('JTS', 3, 'I.S.A.3', 'PROFORMA INVOICE',       'I.S',  'I.S.A', 'P', false, 'fa-money',      'sales/presales/performainvoice','LEFT','NO'),
('JTS', 2, 'I.S.B',   'POST PENJUALAN',         'I.S',  '0',     'S', false, 'fa-handshake-o', '#',                            'LEFT', 'NO'),
('JTS', 1, 'I.S.B.1', 'SALES ORDER',            'I.S',  'I.S.B', 'P', false, 'fa-file-text',  'sales/postsales/salesorder',  'LEFT', 'NO'),
('JTS', 2, 'I.S.B.2', 'DELIVERY ORDER',         'I.S',  'I.S.B', 'P', false, 'fa-file-text',  'sales/postsales/deliveryorder','LEFT','NO'),
('JTS', 3, 'I.S.B.3', 'SURAT JALAN',            'I.S',  'I.S.B', 'P', false, 'fa-file-text',  'sales/postsales/suratjalan',  'LEFT', 'NO'),
('JTS', 4, 'I.S.B.4', 'PENJUALAN',              'I.S',  'I.S.B', 'P', false, 'fa-file-text',  'sales/postsales/penjualan',   'LEFT', 'NO'),
('JTS', 5, 'I.S.B.5', 'SOI',                    'I.S',  'I.S.B', 'P', false, 'fa-file-text-o','sales/postsales/soi',         'LEFT', 'NO'),
('JTS', 6, 'I.S.B.6', 'SALES ORDER EXTERNAL',   'I.S',  'I.S.B', 'P', false, 'fa-file-text',  'sales/postsales/salesorderexternal','LEFT','NO');



BEGIN;

DELETE FROM sc_mst.menuprg WHERE branch = 'JTS' AND (kodemenu LIKE 'I.T.%');

INSERT INTO sc_mst.menuprg (branch, urut, kodemenu, namamenu, parentmenu, parentsub, child, holdmenu, iconmenu, linkmenu, menuposition, chold) VALUES
('JTS',1,'I.T.A','SETTING AWAL','I.T','0','S',false,'fa-list-alt','#','LEFT','NO'),
('JTS',1,'I.T.A.1','SETTING TANGGAL AWAL','I.T','I.T.A','P',false,'fa-calendar','tools/settingawal','LEFT','NO'),
('JTS',2,'I.T.A.2','SALDO AWAL AR/AP','I.T','I.T.A','P',false,'fa-handshake-o','tools/settingawal/saldoawalhp','LEFT','NO'),
('JTS',3,'I.T.A.3','PROSES SALDO AWAL H/P','I.T','I.T.A','P',false,'fa-money','tools/settingawal/prosessaldoawalhp','LEFT','NO'),
('JTS',2,'I.T.B','KONFIGURASI','I.T','0','S',false,'fa-cogs','#','LEFT','NO'),
('JTS',1,'I.T.B.1','KONFIGURASI','I.T','I.T.B','P',false,'fa-file-text-o','tools/konfigurasi','LEFT','NO'),
('JTS',2,'I.T.B.2','SETTING','I.T','I.T.B','P',false,'fa-sliders','tools/konfigurasi/setting','LEFT','NO'),
('JTS',3,'I.T.B.3','BLOCK / UNBLOCK PERIOD','I.T','I.T.B','P',false,'fa-lock','tools/konfigurasi/blockunblockperiod','LEFT','NO'),
('JTS',3,'I.T.C','PROSES','I.T','0','S',false,'fa-refresh','#','LEFT','NO'),
('JTS',1,'I.T.C.1','PROSES TUTUP BULAN','I.T','I.T.C','P',false,'fa-calendar-check-o','tools/proses/tutupbulan','LEFT','NO'),
('JTS',4,'I.T.D','IMPORT / EXPORT','I.T','0','S',false,'fa-exchange','#','LEFT','NO'),
('JTS',1,'I.T.D.1','UPLOAD PP AWAL','I.T','I.T.D','P',false,'fa-file-excel-o','tools/proses/uploadpp','LEFT','NO'),
('JTS',2,'I.T.D.2','UPLOAD PO AWAL','I.T','I.T.D','P',false,'fa-file-excel-o','tools/proses/uploadpo','LEFT','NO'),
('JTS',3,'I.T.D.3','UPLOAD SALDO STOCK','I.T','I.T.D','P',false,'fa-cubes','tools/proses/uploadStockAwal','LEFT','NO'),
('JTS',4,'I.T.D.4','UPLOAD SALDO GLL','I.T','I.T.D','P',false,'fa-book','tools/proses/uploadSaldoAwalGL','LEFT','NO'),
('JTS',5,'I.T.D.5','UPLOAD SALDO AP','I.T','I.T.D','P',false,'fa-arrow-circle-up','tools/proses/uploadSaldoAwalAP','LEFT','NO'),
('JTS',6,'I.T.D.6','UPLOAD SALDO AR','I.T','I.T.D','P',false,'fa-arrow-circle-down','tools/proses/uploadSaldoAwalAR','LEFT','NO'),
('JTS',7,'I.T.D.7','UPLOAD SALDO AKTIVA','I.T','I.T.D','P',false,'fa-building','tools/proses/uploadSaldoAwalAsset','LEFT','NO'),
('JTS',8,'I.T.D.8','UPLOAD M.BARANG','I.T','I.T.D','P',false,'fa-building','tools/proses/upload_mbarang','LEFT','NO'),
('JTS',9,'I.T.D.9','UPLOAD M.SUPPLIER','I.T','I.T.D','P',false,'fa-building','tools/proses/upload_msupplier','LEFT','NO'),
('JTS',10,'I.T.D.10','UPLOAD M.CUSTOMER','I.T','I.T.D','P',false,'fa-building','tools/proses/upload_mcustomer','LEFT','NO'),
('JTS',99,'I.T.D.99','TOOLS','I.T','I.T.D','P',false,'fa-building','tools/rebalancetools','LEFT','NO');

COMMIT;

-- =========================================================
-- AR/AP (I.L)
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
('JTS', 1, 'I.L.A',   'TRANSAKSI',          'I.L',  '0',     'S', false, 'fa-list',    '#',                    'LEFT', 'NO'),
('JTS', 1, 'I.L.A.1', 'NOTA DEBIT / KREDIT','I.L',  'I.L.A', 'P', false, 'fa-tasks',   'arap/transaksi/ndk',   'LEFT', 'NO'),
('JTS', 2, 'I.L.A.2', 'TANDA TERIMA',       'I.L',  'I.L.A', 'P', false, 'fa-tasks',   'arap/transaksi/tterima','LEFT','NO'),
('JTS', 3, 'I.L.A.3', 'DAFTAR HUTANG',       'I.L',  'I.L.A', 'P', false, 'fa-tasks',   'arap/transaksi/daftar_hutang','LEFT','NO'),
('JTS', 4, 'I.L.A.4', 'DAFTAR PIUTANG',       'I.L',  'I.L.A', 'P', false, 'fa-tasks',   'arap/transaksi/daftar_piutang','LEFT','NO'),

('JTS', 2, 'I.L.B',   'LAPORAN',            'I.L',  '0',     'S', false, 'fa-file-text','#',                   'LEFT', 'NO'),
('JTS', 1, 'I.L.B.1', 'LAP. NOTA DEBIT & KREDIT','I.L','I.L.B','P', false,'fa-tasks', 'arap/report/lapndk',   'LEFT', 'NO');


-- =========================================================
-- PAJAK (I.J)
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
('JTS', 1, 'I.J.A',   'LAPORAN',       'I.J',  '0',     'S', false, 'fa-list',   '#',                    'LEFT', 'NO'),
('JTS', 1, 'I.J.A.1', 'LAPORAN PAJAK', 'I.J',  'I.J.A', 'P', false, 'fa-tasks',  'pajak/transaksi/laporan','LEFT','NO');


-- =========================================================
-- KEUANGAN & ACCOUNTING (I.K)
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
('JTS', 1, 'I.K.A',   'ACCOUNTING',           'I.K',  '0',     'S', false, 'fa-book',   '#',                          'LEFT', 'NO'),
('JTS', 1, 'I.K.A.1', 'JURNAL UMUM PERKIRAAN', 'I.K', 'I.K.A', 'P', false, 'fa-tasks',  'ka/accounting/jup',          'LEFT', 'NO'),
('JTS', 2, 'I.K.B',   'FINANCE',              'I.K',  '0',     'S', false, 'fa-money',  '#',                          'LEFT', 'NO'),
('JTS', 1, 'I.K.B.1', 'UANG MUKA TITIPAN',    'I.K',  'I.K.B', 'P', false, 'fa-tasks',  'ka/finance/umt',             'LEFT', 'NO'),
('JTS', 2, 'I.K.B.2', 'PENERIMAAN KAS/BANK',  'I.K',  'I.K.B', 'P', false, 'fa-tasks',  'ka/finance/penerimaankb',    'LEFT', 'NO'),
('JTS', 3, 'I.K.B.3', 'PENGELUARAN KAS/BANK', 'I.K',  'I.K.B', 'P', false, 'fa-tasks',  'ka/finance/pengeluarankb',   'LEFT', 'NO');


-- =========================================================
-- PRODUKSI (I.R)
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
('JTS', 1,  'I.R.A',    'TRANSAKSI',                   'I.R', '0',     'S', false, 'fa-right-left', '',                                      'LEFT', 'NO'),
('JTS', 1,  'I.R.A.1',  'STANDART COST',               'I.R', 'I.R.A', 'P', false, 'fa-lightbulb-o','production/trans/standart_cost',        'LEFT', 'NO'),
('JTS', 2,  'I.R.A.2',  'BIAYA STANDART COST',         'I.R', 'I.R.A', 'P', false, 'fa-lightbulb-o','production/trans/biaya_standart',       'LEFT', 'NO'),
('JTS', 3,  'I.R.A.3',  'BILL OF MATERIAL (BOM)',      'I.R', 'I.R.A', 'P', false, 'fa-lightbulb-o','production/trans/bom',                  'LEFT', 'NO'),
('JTS', 4,  'I.R.A.4',  'WORK ORDER',                  'I.R', 'I.R.A', 'P', false, 'fa-lightbulb-o','production/trans/workingorder',                   'LEFT', 'NO'),
('JTS', 5,  'I.R.A.5',  'WORK ORDER EXECUTION',        'I.R', 'I.R.A', 'P', false, 'fa-lightbulb-o','production/trans/woe',                  'LEFT', 'NO'),
('JTS', 8,  'I.R.A.8',  'MATERIAL RELEASE',            'I.R', 'I.R.A', 'P', false, 'fa-lightbulb-o','production/trans/materialrelease',      'LEFT', 'NO'),
('JTS', 9,  'I.R.A.9',  'PENERIMAAN BRG PRODUKSI',     'I.R', 'I.R.A', 'P', false, 'fa-lightbulb-o','production/trans/penerimaanbp',         'LEFT', 'NO'),
('JTS', 10, 'I.R.A.10', 'BIAYA PROD NON MATERIAL',     'I.R', 'I.R.A', 'P', false, 'fa-lightbulb-o','production/trans/biaya_produksi_non_material','LEFT','NO');


-- =========================================================
-- LAPORAN (I.H)
-- =========================================================
INSERT INTO sc_mst.menuprg (
    branch, urut, kodemenu, namamenu, parentmenu, parentsub,
    child, holdmenu, iconmenu, linkmenu, menuposition, chold
) VALUES
-- Sub (child='S')
('JTS', 1, 'I.H.A',   'MASTER',               'I.H', '0',     'S', false, 'fa-cog',         '',                       'LEFT', 'NO'),
('JTS', 2, 'I.H.B',   'PEMBELIAN',            'I.H', '0',     'S', false, 'fa-cart-plus',   '',                       'LEFT', 'NO'),
('JTS', 3, 'I.H.C',   'PENJUALAN',            'I.H', '0',     'S', false, 'fa-area-chart',  '',                       'LEFT', 'NO'),
('JTS', 4, 'I.H.D',   'PERSEDIAAN',           'I.H', '0',     'S', false, 'fa-cubes',       '',                       'LEFT', 'NO'),
('JTS', 5, 'I.H.E',   'HUTANG (AP)',          'I.H', '0',     'S', false, 'fa-file-text-o', '',                       'LEFT', 'NO'),
('JTS', 6, 'I.H.F',   'PIUTANG (AR)',         'I.H', '0',     'S', false, 'fa-file-text-o', '',                       'LEFT', 'NO'),
('JTS', 7, 'I.H.G',   'KEUANGAN & ACCOUNTING','I.H', '0',     'S', false, 'fa-calculator',  '',                       'LEFT', 'NO'),
('JTS', 8, 'I.H.H',   'PRODUKSI',             'I.H', '0',     'S', false, 'fa-industry',    '',                       'LEFT', 'NO'),

-- I.H.A children
('JTS', 1, 'I.H.A.1', 'MASTER BARANG',        'I.H', 'I.H.A', 'P', false, 'fa-lightbulb-o', 'report/trans/barang',    'LEFT', 'NO'),
('JTS', 2, 'I.H.A.2', 'MASTER CUSTOMER',      'I.H', 'I.H.A', 'P', false, 'fa-lightbulb-o', 'report/trans/customer',  'LEFT', 'NO'),
('JTS', 3, 'I.H.A.3', 'MASTER SUPPLIER',      'I.H', 'I.H.A', 'P', false, 'fa-lightbulb-o', 'report/trans/supplier',  'LEFT', 'NO'),

-- I.H.B children
('JTS', 1, 'I.H.B.1', 'LAPORAN OUTSTANDING PP','I.H','I.H.B', 'P', false, 'fa-lightbulb-o', 'report/trans/outspp',    'LEFT', 'NO'),
('JTS', 2, 'I.H.B.2', 'LAPORAN PP HISTORY',   'I.H', 'I.H.B', 'P', false, 'fa-lightbulb-o', 'report/trans/pphistory', 'LEFT', 'NO'),
('JTS', 3, 'I.H.B.3', 'LAPORAN OUSTANDING PO','I.H', 'I.H.B', 'P', false, 'fa-lightbulb-o', 'report/trans/outspo',    'LEFT', 'NO'),
('JTS', 4, 'I.H.B.4', 'LAPORAN VOID PO',      'I.H', 'I.H.B', 'P', false, 'fa-lightbulb-o', 'report/trans/voidpo',    'LEFT', 'NO'),
('JTS', 5, 'I.H.B.5', 'LAPORAN PO HISTORY',   'I.H', 'I.H.B', 'P', false, 'fa-lightbulb-o', 'report/trans/pohistory', 'LEFT', 'NO'),
('JTS', 6, 'I.H.B.6', 'LAPORAN PEMBELIAN',    'I.H', 'I.H.B', 'P', false, 'fa-lightbulb-o', 'report/trans/pembelian', 'LEFT', 'NO'),
('JTS', 7, 'I.H.B.7', 'LAPORAN PO HARIAN',    'I.H', 'I.H.B', 'P', false, 'fa-lightbulb-o', 'report/trans/poharian',  'LEFT', 'NO'),

-- I.H.C children
('JTS', 1, 'I.H.C.1', 'LAPORAN SALES ORDER',  'I.H', 'I.H.C', 'P', false, 'fa-lightbulb-o', 'report/trans/so',        'LEFT', 'NO'),
('JTS', 2, 'I.H.C.2', 'LAPORAN PENJUALAN',    'I.H', 'I.H.C', 'P', false, 'fa-lightbulb-o', 'report/trans/pjo',       'LEFT', 'NO'),

-- I.H.D children
('JTS', 1, 'I.H.D.1', 'ANALISA MUTASI STOCK', 'I.H', 'I.H.D', 'P', false, 'fa-lightbulb-o', 'report/trans/analisamutasi','LEFT','NO'),
('JTS', 2, 'I.H.D.2', 'KARTU STOCK PER GUDANG','I.H','I.H.D', 'P', false, 'fa-lightbulb-o', 'report/trans/kartustock', 'LEFT', 'NO'),
('JTS', 3, 'I.H.D.3', 'POSISI BRG PER GUDANG','I.H', 'I.H.D', 'P', false, 'fa-lightbulb-o', 'report/trans/posisibrg',  'LEFT', 'NO'),
('JTS', 4, 'I.H.D.4', 'PENERIMAAN BARANG','I.H', 'I.H.D', 'P', false, 'fa-lightbulb-o', 'report/trans/pnmbrng',  'LEFT', 'NO'),
('JTS', 5, 'I.H.D.5', 'PEMAKAIAN BARANG','I.H', 'I.H.D', 'P', false, 'fa-lightbulb-o', 'report/trans/pmkbrng',  'LEFT', 'NO'),

-- I.H.E children (HUTANG / AP)
--('JTS', 1, 'I.H.E.1', 'POSISI HUTANG',        'I.H', 'I.H.E', 'P', false, 'fa-lightbulb-o', 'report/trans/posisihutang',    'LEFT', 'NO'),
('JTS', 2, 'I.H.E.2', 'BUKU PEMBANTU HUTANG', 'I.H', 'I.H.E', 'P', false, 'fa-lightbulb-o', 'report/trans/bukuhutang',       'LEFT', 'NO'),
--('JTS', 3, 'I.H.E.3', 'PROYEKSI HUTANG',      'I.H', 'I.H.E', 'P', false, 'fa-lightbulb-o', 'report/trans/proyeksihutang',   'LEFT', 'NO'),
--('JTS', 4, 'I.H.E.4', 'UMUR HUTANG',          'I.H', 'I.H.E', 'P', false, 'fa-lightbulb-o', 'report/trans/umurhutang',       'LEFT', 'NO'),
('JTS', 5, 'I.H.E.5', 'HISTORY NOTA HUTANG',  'I.H', 'I.H.E', 'P', false, 'fa-lightbulb-o', 'report/trans/historynotahutang','LEFT', 'NO'),

-- I.H.F children (PIUTANG / AR)
--('JTS', 1, 'I.H.F.1', 'POSISI PIUTANG',           'I.H', 'I.H.F', 'P', false, 'fa-lightbulb-o', 'report/trans/posisipiutang',      'LEFT', 'NO'),
('JTS', 2, 'I.H.F.2', 'BUKU PEMBANTU PIUTANG',    'I.H', 'I.H.F', 'P', false, 'fa-lightbulb-o', 'report/trans/bukupiutang',        'LEFT', 'NO'),
--('JTS', 3, 'I.H.F.3', 'PROYEKSI PIUTANG',         'I.H', 'I.H.F', 'P', false, 'fa-lightbulb-o', 'report/trans/proyeksipiutang',    'LEFT', 'NO'),
--('JTS', 4, 'I.H.F.4', 'UMUR PIUTANG',             'I.H', 'I.H.F', 'P', false, 'fa-lightbulb-o', 'report/trans/umurpiutang',        'LEFT', 'NO'),
--('JTS', 5, 'I.H.F.5', 'UMUR PIUTANG GLOBAL',      'I.H', 'I.H.F', 'P', false, 'fa-lightbulb-o', 'report/trans/umurpiutangglobal',  'LEFT', 'NO'),
('JTS', 6, 'I.H.F.6', 'HISTORY NOTA PIUTANG',     'I.H', 'I.H.F', 'P', false, 'fa-lightbulb-o', 'report/trans/historynotapiutang', 'LEFT', 'NO'),
delete from sc_mst.menuprg where kodemenu in ('I.H.E.1','I.H.E.3','I.H.E.4');
delete from sc_mst.menuprg where kodemenu in ('I.H.F.1','I.H.F.3','I.H.F.4','I.H.F.5');
delete from sc_mst.role_permissions where kodemenu in ('I.H.E.1','I.H.E.3','I.H.E.4','I.H.F.1','I.H.F.3','I.H.F.4','I.H.F.5');
UPDATE sc_mst.menuprg SET namamenu='LAPORAN HUTANG' where kodemenu='I.H.E.2';
UPDATE sc_mst.menuprg SET namamenu='KARTU HUTANG' where kodemenu='I.H.E.5';
UPDATE sc_mst.menuprg SET namamenu='LAPORAN PIUTANG' where kodemenu='I.H.F.2';
UPDATE sc_mst.menuprg SET namamenu='KARTU PIUTANG' where kodemenu='I.H.F.6';

-- I.H.G children (KEUANGAN & ACCOUNTING)
('JTS', 1, 'I.H.G.1', 'BUKU BESAR DETAIL',        'I.H', 'I.H.G', 'P', false, 'fa-lightbulb-o', 'report/trans/bukubesar',       'LEFT', 'NO'),
('JTS', 2, 'I.H.G.2', 'JURNAL TRANSAKSI',         'I.H', 'I.H.G', 'P', false, 'fa-lightbulb-o', 'report/trans/jurnaltransaksi', 'LEFT', 'NO'),
('JTS', 3, 'I.H.G.3', 'NERACA SALDO - LEVEL',     'I.H', 'I.H.G', 'P', false, 'fa-lightbulb-o', 'report/trans/neracasaldo',     'LEFT', 'NO'),
('JTS', 4, 'I.H.G.4', 'LABA RUGI',                'I.H', 'I.H.G', 'P', false, 'fa-lightbulb-o', 'report/trans/labarugi',        'LEFT', 'NO'),
('JTS', 5, 'I.H.G.5', 'KAS BANK DETAIL',          'I.H', 'I.H.G', 'P', false, 'fa-lightbulb-o', 'report/trans/kasbankdetail',   'LEFT', 'NO'),

-- I.H.H children (PRODUKSI)
('JTS', 1, 'I.H.H.1', 'LAPORAN WO',               'I.H', 'I.H.H', 'P', false, 'fa-lightbulb-o', 'report/trans/wo',              'LEFT', 'NO');

('JTS', 9, 'I.H.I',   'LOG',             'I.H', '0',     'S', false, 'fa-industry',    '',                       'LEFT', 'NO'),
('JTS', 1, 'I.H.I.1', 'LAPORAN LOG',               'I.H', 'I.H.I', 'P', false, 'fa-lightbulb-o', 'report/logtrans/historylog',              'LEFT', 'NO');
COMMIT;