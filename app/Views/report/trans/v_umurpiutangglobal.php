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
    #tblPreviewUPG_wrapper { overflow-x: auto; }
    #tblPreviewUPG { font-size: 12.5px; }
    #tblPreviewUPG thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewUPG tbody td { white-space: nowrap; }
    #tblPreviewUPG tbody tr.upg-row-late { background: #fef2f2; }

    .upg-summary { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .upg-summary-item {
        flex: 1 1 150px; border: 1px solid #e2e8f0; border-radius: 8px;
        padding: 8px 12px; background: #f8fafc;
    }
    .upg-summary-item span { display: block; font-size: 11px; color: #64748b; text-transform: uppercase; }
    .upg-summary-item b { display: block; font-size: 14px; font-variant-numeric: tabular-nums; }
    .upg-summary-item.blue   { border-color:#bfdbfe; background:#eff6ff; }
    .upg-summary-item.green  { border-color:#bbf7d0; background:#f0fdf4; }
    .upg-summary-item.orange { border-color:#fde68a; background:#fffbeb; }
    .upg-summary-item.red    { border-color:#fca5a5; background:#fef2f2; }
    .upg-summary-item.slate  { border-color:#cbd5e1; background:#f1f5f9; }
</style>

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
                      action="<?= base_url('report/trans/downloadLaporanUmurPiutangGlobal') ?>"
                      method="post" target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan" value="<?= esc($jenisLaporan) ?>">

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal (Cut-off Aging)</label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" placeholder="dd-mm-yyyy - dd-mm-yyyy" autocomplete="off">
                                <small class="text-muted">Kosongkan = s/d hari ini</small>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Cabang (Opsional)</label>
                                <select name="cabang" id="lapCabang" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Customer</label>
                                <select name="kdcustomer" id="lapKdcustomer" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Perkiraan (COA)</label>
                                <select name="kdprk" id="lapKdprk" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Interval (Hari)</label>
                                <input type="number" class="form-control" id="lapInterval"
                                       name="interval" value="30" min="1" max="365">
                                <small class="text-muted">Default: 30 hari</small>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 mb-0" style="font-size:12.5px;">
                        <i class="fa fa-globe"></i>
                        <b>Umur Piutang Global (menu I.H.F.5).</b>
                        Konsolidasi <b>seluruh cabang &amp; mata uang ke IDR</b> per customer.
                        Sumber: sisa nota penjualan final dengan jurnal AR <code>SALESX</code> POSTED
                        dikurangi penerimaan (<code>penerimaankb_dtl</code> status F, dk KREDIT),
                        ditambah saldo awal <code>OPENAR</code>.
                        Bucket aging dihitung dari Tgl JT (invoice date + tempo). Interval menentukan lebar bucket.
                    </div>
                </form>
            </div>

            <div class="card-body pt-0" id="upgRingkasan" style="display:none;">
                <div class="upg-summary">
                    <div class="upg-summary-item blue">
                        <span>Total Sisa (IDR)</span><b id="upgTotalSisa">0,00</b>
                    </div>
                    <div class="upg-summary-item green">
                        <span>Belum Jatuh Tempo</span><b id="upgBelumJt">0,00</b>
                    </div>
                    <div class="upg-summary-item orange">
                        <span>JT 1</span><b id="upgJt1">0,00</b>
                    </div>
                    <div class="upg-summary-item orange">
                        <span>JT 2</span><b id="upgJt2">0,00</b>
                    </div>
                    <div class="upg-summary-item red">
                        <span>JT 3</span><b id="upgJt3">0,00</b>
                    </div>
                    <div class="upg-summary-item red">
                        <span>JT 4 (&gt; 3 x interval)</span><b id="upgJt4">0,00</b>
                    </div>
                    <div class="upg-summary-item slate">
                        <span>Terlambat</span><b id="upgTerlambat">0,00</b>
                    </div>
                    <div class="upg-summary-item">
                        <span>Customer / Nota</span><b id="upgJml">0 / 0</b>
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
                <div id="tblPreviewUPG_wrapper">
                    <table id="tblPreviewUPG" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Customer</th>
                            <th>Nama Customer</th>
                            <th>Alamat</th>
                            <th>Kota</th>
                            <th>Salesman</th>
                            <th>Jumlah Nota</th>
                            <th>Belum JT</th>
                            <th>JT 1</th>
                            <th>JT 2</th>
                            <th>JT 3</th>
                            <th>JT 4</th>
                            <th>Total Sisa (IDR)</th>
                            <th>Terlambat</th>
                            <th>Umur Maks</th>
                            <th>% Total</th>
                        </tr>
                        </thead>
                        <tbody id="tblPreviewUPGBody">
                        <tr><td colspan="16" class="text-center text-muted">Belum ada data.</td></tr>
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

