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
    #tblPreviewUH_wrapper { overflow-x: auto; }
    #tblPreviewUH { font-size: 12.5px; }
    #tblPreviewUH thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewUH tbody td { white-space: nowrap; }
    #tblPreviewUH td.text-end { text-align: right; font-variant-numeric: tabular-nums; }
    #tblPreviewUH td.text-center { text-align: center; }

    /* ===== KARTU RINGKASAN / REMINDER ===== */
    .uh-card {
        border-radius: 10px; padding: 12px 14px; color: #fff; margin-bottom: 12px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.12);
    }
    .uh-card-label { font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; opacity: .92; }
    .uh-card-value { font-size: 19px; font-weight: 700; line-height: 1.35; font-variant-numeric: tabular-nums; }
    .uh-card-sub { font-size: 11.5px; opacity: .92; }
    .uh-card-blue   { background: linear-gradient(135deg,#2563eb,#1e40af); }
    .uh-card-green  { background: linear-gradient(135deg,#10b981,#059669); }
    .uh-card-orange { background: linear-gradient(135deg,#f59e0b,#d97706); }
    .uh-card-red    { background: linear-gradient(135deg,#ef4444,#b91c1c); }
    .uh-aging { display: flex; flex-wrap: wrap; gap: 8px; margin: 2px 0 14px 0; font-size: 12px; }
    .uh-aging-item {
        flex: 1 1 150px; background: #f8fafc; border: 1px solid #e2e8f0;
        border-radius: 8px; padding: 8px 10px;
    }
    .uh-aging-item span { display: block; font-size: 11px; color: #64748b; }
    .uh-aging-item b { display: block; font-size: 13px; font-variant-numeric: tabular-nums; }
    .uh-aging-item.warn { border-color:#fcd34d; background:#fffbeb; }
    .uh-aging-item.danger { border-color:#fca5a5; background:#fef2f2; }

    /* progress pembayaran */
    .uh-progress {
        height: 8px; width: 90px; background: #e5e7eb; border-radius: 5px;
        overflow: hidden; display: inline-block; vertical-align: middle;
    }
    .uh-progress-bar { height: 100%; background: #3b82f6; transition: width .3s ease; }
    .uh-progress-green { background: #10b981; }
    .uh-progress-red { background: #ef4444; }
    .uh-progress-text { display: block; font-size: 10.5px; color: #475569; margin-top: 2px; }

    /* badge status */
    .uh-badge {
        display: inline-block; padding: 2px 8px; border-radius: 10px;
        font-size: 10.5px; font-weight: 600; letter-spacing: .02em; white-space: nowrap;
    }
    .uh-badge-success   { background:#dcfce7; color:#166534; }
    .uh-badge-info      { background:#dbeafe; color:#1e40af; }
    .uh-badge-warning   { background:#fef3c7; color:#92400e; }
    .uh-badge-danger    { background:#fee2e2; color:#991b1b; }
    .uh-badge-secondary { background:#e2e8f0; color:#334155; }

    /* warna baris sesuai kondisi hutang */
    #tblPreviewUH tbody tr.uh-row-overdue { background: #fef2f2; }
    #tblPreviewUH tbody tr.uh-row-soon    { background: #fffbeb; }
    #tblPreviewUH tbody tr.uh-row-lunas   { background: #f0fdf4; }
    #tblPreviewUH td.uh-wrap { white-space: normal; min-width: 160px; }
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
                      action="<?= base_url('report/trans/downloadLaporanUmurHutang') ?>"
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
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Cabang / Job</label>
                                <select name="cabang" id="lapCabang" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Supplier</label>
                                <select name="kdsupplier" id="lapKdsupplier" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Perkiraan (COA)</label>
                                <select name="kdprk" id="lapKdprk" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Interval (Hari)</label>
                                <input type="number" class="form-control" id="lapInterval"
                                       name="interval" value="30" min="1" max="365">
                                <small class="text-muted">Default: 30 hari</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status Hutang</label>
                                <select name="status_hutang" id="lapStatusHutang" class="form-control">
                                    <option value="OUTSTANDING" selected>Belum Lunas (Outstanding)</option>
                                    <option value="LUNAS">Sudah Lunas</option>
                                    <option value="SEMUA">Semua</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="alert alert-info py-2 mb-0" style="font-size:12.5px;">
                                <i class="fa fa-bell"></i>
                                <b>Reminder:</b> hutang diakui saat <b>LPB diterima</b> (jurnal AP <code>GRNREC</code>),
                                pelunasan dari pemakaian hutang per buku (tanda terima / BKK / BKT).
                                Aging dihitung terhadap <b>tanggal akhir filter</b> (cut-off), bukan tanggal hari ini.
                                Baris <span class="uh-badge uh-badge-danger">merah</span> = sudah lewat jatuh tempo,
                                <span class="uh-badge uh-badge-warning">kuning</span> = jatuh tempo &le; 7 hari,
                                <span class="uh-badge uh-badge-success">hijau</span> = lunas.
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card-body pt-0" id="uhRingkasan" style="display:none;">
                <div class="row">
                    <div class="col-md-3">
                        <div class="uh-card uh-card-blue">
                            <div class="uh-card-label"><i class="fa fa-file-text-o"></i> Total Hutang</div>
                            <div class="uh-card-value" id="uhTotalHutang">0</div>
                            <div class="uh-card-sub" id="uhTotalHutangSub">0 buku</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="uh-card uh-card-green">
                            <div class="uh-card-label"><i class="fa fa-check-circle-o"></i> Sudah Dibayar</div>
                            <div class="uh-card-value" id="uhTotalBayar">0</div>
                            <div class="uh-progress" style="width:100%;max-width:220px;">
                                <div class="uh-progress-bar" id="uhBarBayar" style="width:0%"></div>
                            </div>
                            <div class="uh-card-sub" id="uhTotalBayarSub">0,00% dari total hutang</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="uh-card uh-card-orange">
                            <div class="uh-card-label"><i class="fa fa-money"></i> Sisa Hutang (IDR)</div>
                            <div class="uh-card-value" id="uhTotalSisa">0</div>
                            <div class="uh-card-sub" id="uhTotalSisaSub">0 buku outstanding</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="uh-card uh-card-red">
                            <div class="uh-card-label"><i class="fa fa-exclamation-triangle"></i> Terlambat (Lewat JT)</div>
                            <div class="uh-card-value" id="uhTerlambat">0</div>
                            <div class="uh-card-sub" id="uhTerlambatSub">0 buku · maks 0 hari</div>
                        </div>
                    </div>
                </div>
                <div class="uh-aging">
                    <div class="uh-aging-item">
                        <span>Belum Jatuh Tempo</span><b id="uhBucket0">0,00</b>
                    </div>
                    <div class="uh-aging-item warn">
                        <span>JT 1 (1 s/d interval)</span><b id="uhBucket1">0,00</b>
                    </div>
                    <div class="uh-aging-item warn">
                        <span>JT 2</span><b id="uhBucket2">0,00</b>
                    </div>
                    <div class="uh-aging-item danger">
                        <span>JT 3</span><b id="uhBucket3">0,00</b>
                    </div>
                    <div class="uh-aging-item danger">
                        <span>JT 4 (&gt; 3 x interval)</span><b id="uhBucket4">0,00</b>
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
                <div id="tblPreviewUH_wrapper">
                    <table id="tblPreviewUH" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>No. Buku (LPB)</th>
                            <th>Tgl LPB</th>
                            <th>No. Faktur</th>
                            <th>Kode Supplier</th>
                            <th>Nama Supplier</th>
                            <th>Alamat Supplier</th>
                            <th>Kode Prk</th>
                            <th>Nama Prk</th>
                            <th>Mata Uang</th>
                            <th>Kurs</th>
                            <th>Nilai Hutang</th>
                            <th>Sudah Dibayar</th>
                            <th>Sisa Hutang</th>
                            <th>Progress</th>
                            <th>Tgl JT Supplier</th>
                            <th>Tgl JT</th>
                            <th>Status Bayar</th>
                            <th>Status Jatuh Tempo</th>
                            <th>Umur (Hari)</th>
                            <th>Belum JT</th>
                            <th>Nilai JT 1</th>
                            <th>Nilai JT 2</th>
                            <th>Nilai JT 3</th>
                            <th>Nilai JT 4</th>
                            <th>No. TT / Bukti Bayar</th>
                            <th>Tgl TT / Bayar</th>
                            <th>Keterangan</th>
                        </tr>
                        </thead>
                        <tbody id="tblPreviewUHBody">
                        <tr><td colspan="28" class="text-center text-muted">Belum ada data.</td></tr>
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
<script src="<?= base_url('assets/pagejs/' . $pagejs) ?>"></script>