<style>
    .btn-excel-modern {
        background: linear-gradient(135deg, #10b981, #059669);
        border: none; color: #fff; font-weight: 600;
        border-radius: 8px; padding: 10px 20px;
        box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);
        transition: all 0.25s ease;
    }
    .btn-excel-modern:hover {
        background: linear-gradient(135deg, #34d399, #10b981);
        color: #fff; transform: translateY(-2px);
    }
    .btn-tarik-modern {
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        border: none; color: #fff; font-weight: 600;
        border-radius: 8px; padding: 10px 20px;
        box-shadow: 0 4px 10px rgba(59, 130, 246, 0.3);
        transition: all 0.25s ease;
    }
    .btn-tarik-modern:hover {
        background: linear-gradient(135deg, #60a5fa, #3b82f6);
        color: #fff; transform: translateY(-2px);
    }
    #tblPreviewHN_wrapper { overflow-x: auto; }
    #tblPreviewHN { font-size: 12.5px; }
    #tblPreviewHN thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewHN tbody td { white-space: nowrap; }
    #tblPreviewHN tbody tr.hn-row-nota td { background: #f8fafc; font-weight: 600; }
    #tblPreviewHN tbody tr.hn-row-nota.hn-row-lunas td { background: #f0fdf4; }
    #tblPreviewHN tbody tr.hn-row-nota.hn-row-belum td { background: #fef2f2; }
    #tblPreviewHN tbody tr.hn-row-bayar td { font-size: 12px; color: #334155; background: #ffffff; }
    #tblPreviewHN tbody tr.hn-row-bayar td.hn-no-nota { padding-left: 22px; color: #94a3b8; }
    #tblPreviewHN tbody tr.hn-row-total td {
        background: #fffbeb !important; font-weight: 700;
        border-top: 2px solid #fbbf24;
    }
    #tblPreviewHN tbody td.hn-saldo { font-variant-numeric: tabular-nums; }

    .hn-summary { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .hn-summary-item {
        flex: 1 1 170px; border: 1px solid #e2e8f0; border-radius: 8px;
        padding: 10px 14px; background: #f8fafc;
    }
    .hn-summary-item span {
        display: block; font-size: 12.5px; font-weight: 700; color: #475569;
        text-transform: uppercase; letter-spacing: .3px;
    }
    .hn-summary-item b {
        display: block; font-size: 20px; font-weight: 800; line-height: 1.25;
        font-variant-numeric: tabular-nums;
    }
    .hn-summary-item.blue   { border-color:#bfdbfe; background:#eff6ff; }
    .hn-summary-item.green  { border-color:#bbf7d0; background:#f0fdf4; }
    .hn-summary-item.orange { border-color:#fde68a; background:#fffbeb; }
    .hn-summary-item.red    { border-color:#fca5a5; background:#fef2f2; }
    .hn-summary-item.slate  { border-color:#cbd5e1; background:#f1f5f9; }
</style>


<?php $isP = ($jenisLaporan === 'historynotapiutang'); ?>
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><?= ucwords(strtolower(trim($title))) ?></h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <div class="float-right" style="margin-right:10px; vertical-align:middle; padding-top:0.7%;">
                        <i style="color:transparent;"><?= $t ?></i> Menu ID <?= $version ?>
                    </div>
                    <?php foreach ($y as $y1) { ?>
                        <?php if (trim($y1->kodemenu) != trim($kodemenu)) { ?>
                            <li class="breadcrumb-item"><a href="<?= base_url(trim($y1->linkmenu)) ?>"><i class="fa <?= trim($y1->iconmenu) ?>"></i> <?= trim($y1->namamenu) ?></a></li>
                        <?php } else { ?>
                            <li class="breadcrumb-item active"><i class="fa <?= trim($y1->iconmenu) ?>"></i> <?= trim($y1->namamenu) ?></li>
                        <?php } ?>
                    <?php } ?>
                </ol>
            </div>
        </div>
    </div>
</div>

<?= $message ?>

<div class="row">
    <div class="col-md-12">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title mb-0" style="color:white;"><i class="fa fa-filter"></i> Filter</h3>
            </div>
            <div class="card-body">
                <form id="formLaporanParam"
                      action="<?= base_url($isP ? 'report/trans/downloadLaporanHistoryNotaPiutang' : 'report/trans/downloadLaporanHistoryNotaHutang') ?>"
                      method="post" target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan" value="<?= esc($jenisLaporan) ?>">

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal Nota</label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" placeholder="dd-mm-yyyy - dd-mm-yyyy" autocomplete="off">
                                <small class="text-muted">Kosongkan = awal tahun s/d hari ini</small>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Cabang / Job</label>
                                <select name="cabang" id="lapCabang" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Perkiraan (COA)</label>
                                <select name="kdprk" id="lapKdprk" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label><?= $isP ? 'Customer' : 'Supplier' ?></label>
                                <?php if ($isP) { ?>
                                    <select name="kdcustomer" id="lapKdcustomer" class="form-control select2" style="width:100%"></select>
                                <?php } else { ?>
                                    <select name="kdsupplier" id="lapKdsupplier" class="form-control select2" style="width:100%"></select>
                                <?php } ?>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Status Nota</label>
                                <select name="status_nota" id="lapStatusNota" class="form-control">
                                    <option value="SEMUA" selected>SEMUA</option>
                                    <option value="LUNAS">LUNAS</option>
                                    <option value="SEBAGIAN">SEBAGIAN</option>
                                    <option value="BELUM">BELUM DIBAYAR</option>
                                </select>
                            </div>
                        </div>

                </form>
            </div>

            <div class="card-body pt-0" id="hnRingkasan" style="display:none;">
                <div class="hn-summary">
                    <div class="hn-summary-item blue">
                        <span>Nilai Nota</span><b id="hnTotalNilai">0,00</b>
                    </div>
                    <div class="hn-summary-item green">
                        <span>Sudah <?= $isP ? 'Diterima' : 'Dibayar' ?></span><b id="hnTotalBayar">0,00</b>
                    </div>
                    <div class="hn-summary-item orange">
                        <span>Sisa</span><b id="hnTotalSisa">0,00</b>
                    </div>
                    <div class="hn-summary-item red">
                        <span>Status Nota</span><b id="hnStatus">Lunas 0 / Sebagian 0 / Belum 0</b>
                    </div>
                    <div class="hn-summary-item slate">
                        <span>Jumlah Nota</span><b id="hnJml">0</b>
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex flex-wrap" style="gap:8px;">
                <button type="button" class="btn btn-tarik-modern" id="btnTarikData" onclick="tarikData()">
                    <i class="fa fa-search"></i> Tarik Data
                </button>
                <button type="button" class="btn btn-excel-modern" id="btnCetakExcel" onclick="submitLaporan()" disabled>
                    <i class="fa fa-file-excel-o"></i> Cetak Excel
                </button>
                <button type="button" class="btn btn-default" onclick="resetLaporanParam()">
                    <i class="fa fa-refresh"></i> Reset
                </button>
            </div>

            <div class="card-body" id="previewWrapper" style="display:none;">
                <div id="tblPreviewHN_wrapper">
                    <table id="tblPreviewHN" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                        <tr>
                            <th>No</th>
<?php if ($isP) { ?>
                            <th>Tanggal</th>
                            <th>No. Nota / No. Bukti</th>
                            <th>No. Bukti Bank</th>
                            <th>Kode Customer</th>
                            <th>Nama Customer</th>
<?php } else { ?>
                            <th title="Grouping laporan per supplier">Kode Supplier</th>
                            <th title="Grouping laporan per supplier">Nama Supplier</th>
                            <th>Tanggal</th>
                            <th>No. Nota / No. Bukti</th>
                            <th>No. Bukti Keluar Bank</th>
<?php } ?>
                            <th>Kode Prk</th>
                            <th>Nama Prk</th>
                            <th>Mata Uang</th>
                            <th>Kurs</th>
                            <th title="<?= $isP ? 'Nilai nota / invoice (debet)' : 'Pelunasan hutang (debet)' ?>"><?= $isP ? 'Debet' : 'Pembayaran' ?></th>
                            <th title="<?= $isP ? 'Penerimaan pembayaran (kredit)' : 'Nota / penambahan hutang (kredit)' ?>"><?= $isP ? 'Kredit' : 'Penambahan' ?></th>
                            <th>Saldo</th>
                            <th>Tgl JT</th>
                            <th>Umur (Hari)</th>
                            <th>Status</th>
                            <th>Cabang</th>
                            <th>Nama Job</th>
                        </tr>
                        </thead>
                        <tbody id="tblPreviewHNBody">
                        <tr><td colspan="18" class="text-center text-muted">Belum ada data.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap">
                    <div>
                        <label class="mr-2 mb-0">Baris per halaman:</label>
                        <select id="perpageSelect" class="form-control form-control-sm d-inline-block"
                                style="width:80px;" onchange="changePerpage()">
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="200">200</option>
                        </select>
                    </div>
                    <nav><ul class="pagination pagination-sm mb-0" id="pagerPP"></ul></nav>
                </div>
            </div>
        </div>
    </div>
</div>

<iframe name="downloadFrame" style="display:none;"></iframe>
<?php $jsPath = FCPATH . 'assets/pagejs/report/report.js'; ?>
<script src="<?= base_url('assets/pagejs/report/report.js') ?>?v=<?= is_file($jsPath) ? filemtime($jsPath) : time() ?>"></script>

                    </div>
