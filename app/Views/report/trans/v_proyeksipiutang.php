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
    #tblPreviewPRJ_wrapper { overflow-x: auto; }
    #tblPreviewPRJ { font-size: 12.5px; }
    #tblPreviewPRJ thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewPRJ tbody td { white-space: nowrap; }
    #tblPreviewPRJ td.text-right { text-align: right; font-variant-numeric: tabular-nums; }
    #tblPreviewPRJ td.text-center { text-align: center; }
    #tblPreviewPRJ tbody tr.prj-row-late { background: #fef2f2; }
    #tblPreviewPRJ tbody tr.prj-row-soon { background: #fffbeb; }
    #tblPreviewPRJ td.prj-wrap { white-space: normal; min-width: 180px; }

    /* kartu ringkasan */
    .prj-card {
        border-radius: 10px; padding: 12px 14px; color: #fff; margin-bottom: 12px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.12);
    }
    .prj-card-label { font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; opacity: .92; }
    .prj-card-value { font-size: 19px; font-weight: 700; line-height: 1.35; font-variant-numeric: tabular-nums; }
    .prj-card-sub { font-size: 11.5px; opacity: .92; }
    .prj-card-blue   { background: linear-gradient(135deg,#2563eb,#1e40af); }
    .prj-card-red    { background: linear-gradient(135deg,#ef4444,#b91c1c); }
    .prj-card-orange { background: linear-gradient(135deg,#f59e0b,#d97706); }
    .prj-card-slate  { background: linear-gradient(135deg,#475569,#1e293b); }

    /* pita periode */
    .prj-periode { display: flex; flex-wrap: wrap; gap: 8px; margin: 2px 0 14px 0; }
    .prj-periode-item {
        flex: 1 1 160px; border: 1px solid #e2e8f0; background: #f8fafc;
        border-radius: 8px; padding: 8px 10px;
    }
    .prj-periode-item span { display: block; font-size: 11px; color: #64748b; }
    .prj-periode-item small { display: block; font-size: 10.5px; color: #94a3b8; }
    .prj-periode-item b { display: block; font-size: 13px; font-variant-numeric: tabular-nums; }
    .prj-periode-item.late { border-color:#fca5a5; background:#fef2f2; }
    .prj-periode-item.warn { border-color:#fcd34d; background:#fffbeb; }
    .prj-periode-item.over { border-color:#cbd5e1; background:#f1f5f9; }

    /* badge prioritas */
    .prj-badge {
        display: inline-block; padding: 2px 8px; border-radius: 10px;
        font-size: 10.5px; font-weight: 600; white-space: nowrap;
    }
    .prj-badge-kritis  { background:#fee2e2; color:#991b1b; }
    .prj-badge-tinggi  { background:#ffedd5; color:#9a3412; }
    .prj-badge-segera  { background:#fef3c7; color:#92400e; }
    .prj-badge-rencana { background:#e2e8f0; color:#334155; }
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
                      action="<?= base_url('report/trans/downloadLaporanProyeksiPiutang') ?>"
                      method="post" target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan" value="<?= esc($jenisLaporan) ?>">

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal (Cut-off Proyeksi)</label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" placeholder="dd-mm-yyyy - dd-mm-yyyy" autocomplete="off">
                                <small class="text-muted">Kosongkan = s/d hari ini</small>
                            </div>
                        </div>
                        <div class="col-md-3">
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
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Customer</label>
                                <select name="kdcustomer" id="lapKdcustomer" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Interval (Hari)</label>
                                <select name="interval" id="lapInterval" class="form-control">
                                    <option value="7" selected>7 (Mingguan)</option>
                                    <option value="14">14 (2 Minggu)</option>
                                    <option value="15">15 (Setengah Bulan)</option>
                                    <option value="30">30 (Bulanan)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Horizon (Hari)</label>
                                <select name="horizon" id="lapHorizon" class="form-control">
                                    <option value="30" selected>30</option>
                                    <option value="60">60</option>
                                    <option value="90">90</option>
                                    <option value="180">180</option>
                                    <option value="365">365</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="alert alert-info py-2 mb-0" style="font-size:12.5px;">
                                <i class="fa fa-line-chart"></i>
                                <b>Proyeksi Piutang (menu I.H.F.3)</b> — rencana penerimaan kas dari piutang:
                                <span class="prj-badge prj-badge-kritis">TERLAMBAT</span> sudah lewat jatuh tempo (segera ditagih),
                                <span class="prj-badge prj-badge-segera">PERIODE n</span> jatuh tempo pada interval ke-n setelah cut-off,
                                <span class="prj-badge prj-badge-rencana">DI LUAR HORIZON</span> melewati horizon proyeksi.
                                Piutang diakui dari invoice final yang jurnal AR-nya <code>SALESX</code> POSTED;
                                sisa = nilai piutang &minus; penerimaan kas/bank (<code>penerimaankb_dtl</code>).
                            </div>
                        </div>
                    </div>
                </form>
            </div>


            <div class="card-body pt-0" id="prjRingkasan" style="display:none;">
                <div class="row">
                    <div class="col-md-3">
                        <div class="prj-card prj-card-blue">
                            <div class="prj-card-label"><i class="fa fa-money"></i> Total Sisa Piutang (IDR)</div>
                            <div class="prj-card-value" id="prjTotalSisa">0</div>
                            <div class="prj-card-sub" id="prjTotalSisaSub">0 invoice · 0 customer</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="prj-card prj-card-red">
                            <div class="prj-card-label"><i class="fa fa-exclamation-triangle"></i> Terlambat (Segera Tagih)</div>
                            <div class="prj-card-value" id="prjTerlambat">0</div>
                            <div class="prj-card-sub">sudah lewat jatuh tempo</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="prj-card prj-card-orange">
                            <div class="prj-card-label"><i class="fa fa-calendar-check-o"></i> Dalam Horizon</div>
                            <div class="prj-card-value" id="prjDalamHorizon">0</div>
                            <div class="prj-card-sub" id="prjDalamHorizonSub">jatuh tempo dalam horizon</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="prj-card prj-card-slate">
                            <div class="prj-card-label"><i class="fa fa-calendar-o"></i> Di Luar Horizon</div>
                            <div class="prj-card-value" id="prjLuarHorizon">0</div>
                            <div class="prj-card-sub" id="prjLuarHorizonSub">belum masuk rencana terima</div>
                        </div>
                    </div>
                </div>
                <div class="prj-periode" id="prjPeriode"></div>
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
                <div id="tblPreviewPRJ_wrapper">
                    <table id="tblPreviewPRJ" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Customer</th>
                            <th>Nama Customer</th>
                            <th>No. Bukti (Invoice)</th>
                            <th>No. PO / SO</th>
                            <th>Tgl Invoice</th>
                            <th>Tgl JT</th>
                            <th>Umur (Hari)</th>
                            <th>Nilai Piutang</th>
                            <th>Sudah Diterima</th>
                            <th>Sisa Piutang</th>
                            <th>Sisa (IDR)</th>
                            <th>Proyeksi Terima</th>
                            <th>Prioritas</th>
                            <th>Cabang</th>
                        </tr>
                        </thead>
                        <tbody id="tblPreviewPRJBody">
                        <tr><td colspan="15" class="text-center text-muted">Belum ada data.</td></tr>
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

