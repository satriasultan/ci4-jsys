<!-- v_jurnaltransaksi.php -->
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
    #tblPreviewJT { font-size: 12.5px; }
    #tblPreviewJT thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewJT tbody td { white-space: nowrap; }
    #tblPreviewJT td.text-right { text-align: right; font-variant-numeric: tabular-nums; }
    #tblPreviewJT tbody tr.jt-row-cancelled { background: #fef2f2; color: #991b1b; }
    #tblPreviewJT tbody tr.jt-row-unbalance { background: #fff7ed; }
    #tblPreviewJT td.jt-wrap { white-space: normal; min-width: 240px; }

    /* ringkasan */
    .jt-summary { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .jt-summary-item {
        flex: 1 1 170px; border: 1px solid #e2e8f0; border-radius: 8px;
        padding: 8px 12px; background: #f8fafc;
    }
    .jt-summary-item span { display: block; font-size: 11px; color: #64748b; text-transform: uppercase; }
    .jt-summary-item b { display: block; font-size: 14px; font-variant-numeric: tabular-nums; }
    .jt-summary-item.blue   { border-color:#bfdbfe; background:#eff6ff; }
    .jt-summary-item.green  { border-color:#bbf7d0; background:#f0fdf4; }
    .jt-summary-item.orange { border-color:#fde68a; background:#fffbeb; }
    .jt-summary-item.slate  { border-color:#cbd5e1; background:#f1f5f9; }
    .jt-summary-item.red    { border-color:#fecaca; background:#fef2f2; }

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
                      action="<?= base_url('report/trans/downloadLaporanJurnalTransaksi') ?>"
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
                                <small class="text-muted">Berdasarkan tanggal transaksi jurnal</small>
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
                                <label>Status Jurnal</label>
                                <select name="statusJurnal" id="lapStatusJurnal" class="form-control">
                                    <option value="POSTED" <?= ($statusDefault === 'POSTED' ? 'selected' : '') ?>>POSTED (jurnal efektif)</option>
                                    <option value="CANCELLED" <?= ($statusDefault === 'CANCELLED' ? 'selected' : '') ?>>CANCELLED (jurnal batal)</option>
                                    <option value="ALL" <?= ($statusDefault === 'ALL' ? 'selected' : '') ?>>SEMUA STATUS</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tipe Jurnal</label>
                                <select name="journalType" id="lapJournalType" class="form-control">
                                    <option value="">Semua Tipe</option>
                                    <?php foreach ($journalTypes as $jt) { ?>
                                        <option value="<?= esc(trim($jt['jt'])) ?>"><?= esc(trim($jt['jt'])) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No. Bukti / Jurnal</label>
                                <input type="text" class="form-control" id="lapDocno" name="docno"
                                       placeholder="Cari no. bukti..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Akun (COA)</label>
                                <select name="kdprk" id="lapKdprk" class="form-control select2" style="width:100%"></select>
                                <small class="text-muted">Kosongkan untuk semua akun</small>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 mb-0" style="font-size:12.5px;">
                        <i class="fa fa-info-circle"></i>
                        <b>Jurnal Transaksi / General Journal (menu I.H.G.2).</b>
                        Menampilkan jurnal beserta baris detail akun (COA) dalam periode terpilih.
                        Setiap jurnal divalidasi <b>balance</b> (total debet = total kredit) dari
                        <b>seluruh baris jurnal</b>, bukan hanya baris hasil filter, sehingga
                        status <b>BALANCE / TIDAK BALANCE</b> tetap sahih. Default hanya jurnal
                        <b>POSTED</b>; jurnal <b>CANCELLED</b> dapat ditampilkan lewat filter status.
                    </div>
                </form>
            </div>

            <div class="card-body pt-0" id="jtRingkasan" style="display:none;">
                <div class="jt-summary">
                    <div class="jt-summary-item green">
                        <span>Total Debet</span><b id="jtTotalDebet">0,00</b>
                    </div>
                    <div class="jt-summary-item orange">
                        <span>Total Kredit</span><b id="jtTotalKredit">0,00</b>
                    </div>
                    <div class="jt-summary-item blue">
                        <span>Selisih / Status</span>
                        <b><span id="jtSelisih">0,00</span> <span id="jtStatus" class="text-success">-</span></b>
                    </div>
                    <div class="jt-summary-item slate">
                        <span>Jumlah Jurnal</span><b id="jtJurnal">0</b>
                    </div>
                    <div class="jt-summary-item">
                        <span>Jumlah Baris</span><b id="jtBaris">0</b>
                    </div>
                    <div class="jt-summary-item red">
                        <span>Jurnal Tidak Balance</span><b id="jtTidakBalance">0</b>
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
                    <table id="tblPreviewJT" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Jurnal</th>
                            <th>Tanggal</th>
                            <th>No. Bukti</th>
                            <th>Tipe Jurnal</th>
                            <th>Modul</th>
                            <th>No. Referensi</th>
                            <th>Kode Akun</th>
                            <th>Nama Akun</th>
                            <th>Keterangan</th>
                            <th>Debet</th>
                            <th>Kredit</th>
                            <th>Cabang</th>
                            <th>Mata Uang</th>
                            <th>Status</th>
                            <th>Cek Balance</th>
                        </tr>
                        </thead>
                        <tbody id="tblPreviewJTBody">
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
<script src="<?= base_url('assets/pagejs/' . $pagejs) ?>"></script>

