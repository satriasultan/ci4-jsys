<!-- v_neracasaldo.php -->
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
    #tblPreviewNS { font-size: 12.5px; }
    #tblPreviewNS thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewNS tbody td { white-space: nowrap; }
    #tblPreviewNS td.text-right { text-align: right; font-variant-numeric: tabular-nums; }
    #tblPreviewNS tbody tr.ns-row-group { background: #f1f5f9; font-weight: 600; }
    #tblPreviewNS tbody tr.ns-row-laba-rugi { background: #fefce8; }
    #tblPreviewNS td.ns-wrap { white-space: normal; min-width: 240px; }

    /* ringkasan */
    .ns-summary { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .ns-summary-item {
        flex: 1 1 170px; border: 1px solid #e2e8f0; border-radius: 8px;
        padding: 8px 12px; background: #f8fafc;
    }
    .ns-summary-item span { display: block; font-size: 11px; color: #64748b; text-transform: uppercase; }
    .ns-summary-item b { display: block; font-size: 14px; font-variant-numeric: tabular-nums; }
    .ns-summary-item.blue   { border-color:#bfdbfe; background:#eff6ff; }
    .ns-summary-item.green  { border-color:#bbf7d0; background:#f0fdf4; }
    .ns-summary-item.orange { border-color:#fde68a; background:#fffbeb; }
    .ns-summary-item.slate  { border-color:#cbd5e1; background:#f1f5f9; }
    .ns-summary-item.red    { border-color:#fecaca; background:#fef2f2; }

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
                      action="<?= base_url('report/trans/downloadLaporanNeracaSaldo') ?>"
                      method="post" target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan" value="<?= esc($jenisLaporan) ?>">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Periode <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" placeholder="dd-mm-yyyy - dd-mm-yyyy"
                                       value="<?= esc($tglRangeDefault) ?>"
                                       data-default="<?= esc($tglRangeDefault) ?>" autocomplete="off">
                                <small class="text-muted">Saldo awal dihitung dari jurnal sebelum tanggal awal</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Cabang / Job</label>
                                <select name="cabang" id="lapCabang" class="form-control select2" style="width:100%"></select>
                                <small class="text-muted">Cabang induk mencakup seluruh sub-cabang</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Level COA</label>
                                <select name="levelNeraca" id="lapLevelNeraca" class="form-control">
                                    <?php for ($i = 1; $i <= 7; $i++) { ?>
                                        <option value="<?= $i ?>" <?= ((int) $levelDefault === $i ? 'selected' : '') ?>>
                                            Level <?= $i ?>
                                        </option>
                                    <?php } ?>
                                </select>
                                <small class="text-muted">Agregasi saldo sampai level COA terpilih</small>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 mb-0" style="font-size:12.5px;">
                        <i class="fa fa-info-circle"></i>
                        <b>Neraca Saldo / Trial Balance (menu I.H.G.3).</b>
                        Menampilkan <b>saldo awal</b>, <b>mutasi debet/kredit</b> dan
                        <b>saldo akhir</b> per akun COA untuk periode terpilih.
                        Saldo akhir disajikan net pada sisi <b>debet</b> atau <b>kredit</b>,
                        sehingga <b>total debet harus sama dengan total kredit</b> (balance).
                        Hanya jurnal <b>POSTED</b> yang dihitung (CANCELLED diabaikan) dan
                        setiap akun transaksi dipetakan ke satu akun level laporan agar
                        tidak terjadi perhitungan ganda.
                    </div>
                </form>
            </div>

            <div class="card-body pt-0" id="nsRingkasan" style="display:none;">
                <div class="ns-summary">
                    <div class="ns-summary-item slate">
                        <span>Saldo Awal (D / K)</span>
                        <b><span id="nsAwalDebet">0,00</span> / <span id="nsAwalKredit">0,00</span></b>
                    </div>
                    <div class="ns-summary-item green">
                        <span>Mutasi Debet</span><b id="nsMutasiDebet">0,00</b>
                    </div>
                    <div class="ns-summary-item orange">
                        <span>Mutasi Kredit</span><b id="nsMutasiKredit">0,00</b>
                    </div>
                    <div class="ns-summary-item blue">
                        <span>Saldo Akhir (D / K)</span>
                        <b><span id="nsAkhirDebet">0,00</span> / <span id="nsAkhirKredit">0,00</span></b>
                    </div>
                    <div class="ns-summary-item red">
                        <span>Selisih / Status</span>
                        <b><span id="nsSelisih">0,00</span> <span id="nsStatus" class="text-success">-</span></b>
                    </div>
                    <div class="ns-summary-item">
                        <span>Jumlah Akun</span><b id="nsJml">0</b>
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
                    <table id="tblPreviewNS" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Akun</th>
                            <th>Nama Akun</th>
                            <th>Level</th>
                            <th>Kelompok</th>
                            <th>Saldo Awal Debet</th>
                            <th>Saldo Awal Kredit</th>
                            <th>Mutasi Debet</th>
                            <th>Mutasi Kredit</th>
                            <th>Saldo Akhir Debet</th>
                            <th>Saldo Akhir Kredit</th>
                        </tr>
                        </thead>
                        <tbody id="tblPreviewNSBody">
                        <tr><td colspan="11" class="text-center text-muted">Belum ada data.</td></tr>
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

