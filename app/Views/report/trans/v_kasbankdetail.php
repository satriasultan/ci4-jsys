<!-- v_kasbankdetail.php -->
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
    #tblPreviewKB { font-size: 12.5px; }
    #tblPreviewKB thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewKB tbody td { white-space: nowrap; }
    #tblPreviewKB td.text-right { text-align: right; font-variant-numeric: tabular-nums; }
    #tblPreviewKB td.text-center { text-align: center; }
    #tblPreviewKB tbody tr.kb-row-awal { background: #f1f5f9; font-weight: 600; }
    #tblPreviewKB tbody tr.kb-row-masuk { background: #f0fdf4; }
    #tblPreviewKB td.kb-wrap { white-space: normal; min-width: 200px; }

    /* ringkasan */
    .kb-summary { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .kb-summary-item {
        flex: 1 1 170px; border: 1px solid #e2e8f0; border-radius: 8px;
        padding: 8px 12px; background: #f8fafc;
    }
    .kb-summary-item span { display: block; font-size: 11px; color: #64748b; text-transform: uppercase; }
    .kb-summary-item b { display: block; font-size: 14px; font-variant-numeric: tabular-nums; }
    .kb-summary-item.blue   { border-color:#bfdbfe; background:#eff6ff; }
    .kb-summary-item.green  { border-color:#bbf7d0; background:#f0fdf4; }
    .kb-summary-item.orange { border-color:#fde68a; background:#fffbeb; }
    .kb-summary-item.slate  { border-color:#cbd5e1; background:#f1f5f9; }

    .preview-info {
        font-size: 12px; color: #64748b;
        padding: 6px 10px; background: #f8fafc;
        border-radius: 6px; display: inline-block;
    }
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
                      action="<?= base_url('report/trans/downloadLaporanKasBankDetail') ?>"
                      method="post" target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan" value="<?= esc($jenisLaporan) ?>">

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" placeholder="dd-mm-yyyy - dd-mm-yyyy"
                                       value="<?= esc($tglRangeDefault) ?>"
                                       data-default="<?= esc($tglRangeDefault) ?>" autocomplete="off">
                                <small class="text-muted">Saldo awal dihitung dari tanggal awal</small>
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
                                <label>Perkiraan Kas / Bank (COA)</label>
                                <select name="kdprk" id="lapKdprk" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Jenis</label>
                                <select name="jenisKasBank" id="lapJenisKasBank" class="form-control">
                                    <option value="">Semua Kas &amp; Bank</option>
                                    <option value="KAS">Kas</option>
                                    <option value="BANK">Bank</option>
                                    <option value="DEPOSITO">Deposito</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 mb-0" style="font-size:12.5px;">
                        <i class="fa fa-info-circle"></i>
                        <b>Kas &amp; Bank Detail (Cash &amp; Bank Book — menu I.H.G.5).</b>
                        Menampilkan <b>saldo awal</b>, mutasi <b>penerimaan (debet)</b> dan
                        <b>pengeluaran (kredit)</b> per akun kas/bank beserta <b>saldo berjalan</b>
                        dan <b>saldo akhir</b> per periode. Akun yang tercakup: kas (1111xx),
                        bank (1112xx) dan deposito (1113xx).
                    </div>
                </form>
            </div>


            <div class="card-body pt-0" id="kbRingkasan" style="display:none;">
                <div class="kb-summary">
                    <div class="kb-summary-item slate">
                        <span>Saldo Awal</span><b id="kbSaldoAwal">0,00</b>
                    </div>
                    <div class="kb-summary-item green">
                        <span>Total Penerimaan (Debet)</span><b id="kbTotalDebet">0,00</b>
                    </div>
                    <div class="kb-summary-item orange">
                        <span>Total Pengeluaran (Kredit)</span><b id="kbTotalKredit">0,00</b>
                    </div>
                    <div class="kb-summary-item blue">
                        <span>Saldo Akhir</span><b id="kbSaldoAkhir">0,00</b>
                    </div>
                    <div class="kb-summary-item">
                        <span>Akun / Baris Mutasi</span><b id="kbJml">0 / 0</b>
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
                <div class="mb-2">
                    <span class="preview-info" id="previewInfo">-</span>
                </div>
                <div style="overflow-x:auto;">
                    <table id="tblPreviewKB" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Akun</th>
                            <th>Nama Akun</th>
                            <th>Mata Uang</th>
                            <th>Tanggal</th>
                            <th>No. Bukti</th>
                            <th>Tipe Jurnal</th>
                            <th>No. Referensi</th>
                            <th>Keterangan</th>
                            <th>Penerimaan (Debet)</th>
                            <th>Pengeluaran (Kredit)</th>
                            <th>Saldo</th>
                            <th>Cabang</th>
                        </tr>
                        </thead>
                        <tbody id="tblPreviewKBBody">
                        <tr><td colspan="13" class="text-center text-muted">Belum ada data.</td></tr>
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

