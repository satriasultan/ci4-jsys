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
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.45);
    }
    .btn-excel-modern:disabled {
        background: #cbd5e1; box-shadow: none;
        transform: none; cursor: not-allowed;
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
    .btn-tarik-modern:disabled {
        background: #cbd5e1; box-shadow: none;
        transform: none; cursor: not-allowed;
    }
    #tblPreviewUP_wrapper { overflow-x: auto; }
    #tblPreviewUP { font-size: 12.5px; }
    #tblPreviewUP thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewUP tbody td { white-space: nowrap; }
    #tblPreviewUP tbody tr.up-row-late { background: #fef2f2; }

    /* ringkasan bucket aging */
    .up-summary { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .up-summary-item {
        flex: 1 1 150px; border: 1px solid #e2e8f0; border-radius: 8px;
        padding: 8px 12px; background: #f8fafc;
    }
    .up-summary-item span { display: block; font-size: 11px; color: #64748b; text-transform: uppercase; }
    .up-summary-item b { display: block; font-size: 14px; font-variant-numeric: tabular-nums; }
    .up-summary-item.blue   { border-color:#bfdbfe; background:#eff6ff; }
    .up-summary-item.green  { border-color:#bbf7d0; background:#f0fdf4; }
    .up-summary-item.orange { border-color:#fde68a; background:#fffbeb; }
    .up-summary-item.red    { border-color:#fca5a5; background:#fef2f2; }
    .up-summary-item.slate  { border-color:#cbd5e1; background:#f1f5f9; }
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
                      action="<?= base_url('report/trans/downloadLaporanUmurPiutang') ?>"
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
                                <label>Cabang / Job</label>
                                <select name="cabang" id="lapCabang" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Customer</label>
                                <select name="kdcustomer" id="lapKdcustomer" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Perkiraan Piutang (COA)</label>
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
                        <i class="fa fa-info-circle"></i>
                        <b>Umur Piutang (AR Aging, menu I.H.F.4).</b>
                        Sisa piutang per invoice: <b>nilai invoice final</b> yang jurnal AR-nya
                        <code>SALESX</code> POSTED, dikurangi <b>penerimaan kas/bank</b>
                        (<code>penerimaankb_dtl</code> status F, dk KREDIT) s.d. tanggal cut-off.
                        Bucket aging dihitung dari <b>Tgl JT</b> = tanggal invoice + tempo
                        (saldo awal <code>OPENAR</code> memakai jatuh tempo pada keterangan).
                        Kosongkan filter = seluruh piutang outstanding s/d hari ini.
                    </div>
                </form>
            </div>

            <div class="card-body pt-0" id="upRingkasan" style="display:none;">
                <div class="up-summary">
                    <div class="up-summary-item blue">
                        <span>Total Sisa Piutang</span><b id="upTotalSisa">0,00</b>
                    </div>
                    <div class="up-summary-item green">
                        <span>Belum Jatuh Tempo</span><b id="upBelumJt">0,00</b>
                    </div>
                    <div class="up-summary-item orange">
                        <span>JT 1 (1 s/d interval)</span><b id="upJt1">0,00</b>
                    </div>
                    <div class="up-summary-item orange">
                        <span>JT 2</span><b id="upJt2">0,00</b>
                    </div>
                    <div class="up-summary-item red">
                        <span>JT 3</span><b id="upJt3">0,00</b>
                    </div>
                    <div class="up-summary-item red">
                        <span>JT 4 (&gt; 3 x interval)</span><b id="upJt4">0,00</b>
                    </div>
                    <div class="up-summary-item slate">
                        <span>Invoice / Customer / Maks Umur</span><b id="upJml">0 / 0 / 0</b>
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
                <div id="tblPreviewUP_wrapper">
                    <table id="tblPreviewUP" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No.Jurnal</th>
                                <th>Kode Customer</th>
                                <th>Nama Customer</th>
                                <th>Kode Prk</th>
                                <th>Nama Prk</th>
                                <th>Tanggal</th>
                                <th>Tgl JT</th>
                                <th>DK</th>
                                <th>Keterangan</th>
                                <th>Mata Uang</th>
                                <th>Kurs</th>
                                <th>Nilai</th>
                                <th>Nilai Belum JT</th>
                                <th>Nilai JT 1</th>
                                <th>Nilai JT 2</th>
                                <th>Nilai JT 3</th>
                                <th>Nilai JT 4</th>
                                <th>Umur</th>
                                <th>Kode Job</th>
                                <th>Nama Job</th>
                                <th>Alamat Customer</th>
                                <th>Kota Customer</th>
                                <th>Kode Salesman</th>
                                <th>Nama Salesman</th>
                            </tr>
                        </thead>
                        <tbody id="tblPreviewUPBody">
                            <tr><td colspan="25" class="text-center text-muted">Belum ada data.</td></tr>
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