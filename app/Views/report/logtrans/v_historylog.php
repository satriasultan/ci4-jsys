<!-- v_historylog.php -->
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

    #tblPreviewLOG_wrapper { overflow-x: auto; }
    #tblPreviewLOG { font-size: 12.5px; }
    #tblPreviewLOG thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
        vertical-align: middle;
    }
    #tblPreviewLOG tbody td { vertical-align: middle; }
    .preview-info {
        font-size: 12px; color: #64748b;
        padding: 6px 10px; background: #f8fafc;
        border-radius: 6px; display: inline-block;
    }

    /* ===== isi tabel ===== */
    .lg-muted { color: #94a3b8; }
    .lg-nowrap { white-space: nowrap; }
    .lg-date { font-weight: 600; color: #1e293b; }
    .lg-time { font-size: 11px; color: #64748b; }
    .lg-docno { font-family: Consolas, monospace; font-size: 12px; white-space: nowrap; }
    .lg-menu {
        max-width: 260px; overflow: hidden;
        text-overflow: ellipsis; white-space: nowrap;
    }
    .lg-chip {
        display: inline-block; padding: 1px 8px; border-radius: 20px;
        background: #eef2ff; color: #3730a3; font-size: 11px;
        font-weight: 600; white-space: nowrap;
    }
    .lg-user { font-weight: 600; color: #0f172a; }
    .lg-userid { font-size: 11px; color: #64748b; }
    .lg-device {
        max-width: 210px; overflow: hidden;
        text-overflow: ellipsis; white-space: nowrap; font-size: 11.5px;
    }
    .lg-media { max-width: 260px; font-size: 11.5px; }
    .lg-media-device {
        display: inline-block; max-width: 240px; overflow: hidden;
        text-overflow: ellipsis; white-space: nowrap;
        vertical-align: bottom; color: #334155;
    }

    /* ===== penanda IP: akses dari luar jaringan ===== */
    .lg-ip { font-family: Consolas, monospace; font-size: 11.5px; }
    .lg-ip--local { color: #475569; }
    .lg-ip--external {
        display: inline-block; padding: 1px 8px; border-radius: 20px;
        background: #fee2e2; color: #b91c1c; font-weight: 700;
        border: 1px solid #fca5a5; white-space: nowrap;
    }
    .lg-ip--whitelisted {
        display: inline-block; padding: 1px 8px; border-radius: 20px;
        background: #ecfdf5; color: #047857; font-weight: 700;
        border: 1px solid #6ee7b7; white-space: nowrap;
    }
    #tblPreviewLOG tbody tr.lg-row-external > td { background: #fff1f2 !important; }
    #tblPreviewLOG tbody tr.lg-row-external > td:nth-child(8) { box-shadow: inset 3px 0 0 #ef4444; }
    #tblPreviewLOG tbody tr.lg-row-external:hover > td { background: #ffe4e6 !important; }

    /* ===== badge aksi ===== */
    .lg-badge {
        display: inline-block; padding: 2px 9px; border-radius: 20px;
        font-size: 10.5px; font-weight: 700; letter-spacing: .3px;
        text-transform: uppercase; white-space: nowrap;
    }
    .lg-badge--login   { background: #dbeafe; color: #1d4ed8; }
    .lg-badge--logout  { background: #ede9fe; color: #6d28d9; }
    .lg-badge--success { background: #dcfce7; color: #15803d; }
    .lg-badge--warn    { background: #fef3c7; color: #b45309; }
    .lg-badge--danger  { background: #fee2e2; color: #b91c1c; }
    .lg-badge--info    { background: #cffafe; color: #0e7490; }
    .lg-badge--neutral { background: #e2e8f0; color: #334155; }

    .lg-detail-btn {
        border: 1px solid #93c5fd; background: #eff6ff; color: #1d4ed8;
        border-radius: 6px; font-size: 11px; font-weight: 600;
        padding: 3px 9px; cursor: pointer; white-space: nowrap;
    }
    .lg-detail-btn:hover { background: #dbeafe; color: #1e40af; }

    /* ===== modal detail log ===== */
    .lg-detail-loading { color: #64748b; font-size: 12px; padding: 8px 0; }
    .lg-field-grid {
        display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px 14px;
    }
    .lg-field { border-bottom: 1px dashed #e2e8f0; padding: 4px 0; min-width: 0; }
    .lg-field-label {
        font-size: 10.5px; text-transform: uppercase; letter-spacing: .4px;
        color: #64748b; font-weight: 600;
    }
    .lg-field-value {
        font-size: 12px; color: #1e293b; word-break: break-word;
        white-space: pre-wrap;
    }
    .lg-sec { margin-bottom: 14px; }
    .lg-sec:last-child { margin-bottom: 0; }
    .lg-sec-title {
        font-size: 11px; font-weight: 700; color: #334155;
        text-transform: uppercase; letter-spacing: .4px;
        margin-bottom: 6px; padding-bottom: 4px;
        border-bottom: 1px solid #e2e8f0;
    }
    .lg-sec-title i { color: #2563eb; margin-right: 4px; }
    @media (max-width: 767.98px) {
        .lg-field-grid { grid-template-columns: minmax(0, 1fr); }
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
                      action="<?= base_url('report/logtrans/downloadLaporanHistoryLog') ?>"
                      method="post" target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan" value="<?= esc($jenisLaporan) ?>">
                    <input type="hidden" id="bbColFilters" name="colfilters" value="">

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" data-default="<?= esc($tglRangeDefault) ?>"
                                       value="<?= esc($tglRangeDefault) ?>"
                                       placeholder="dd-mm-yyyy - dd-mm-yyyy" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Modul</label>
                                <select name="modul" id="lapModul" class="form-control select2" style="width:100%">
                                    <option value=""></option>
                                    <?php foreach ($listModul as $m) { ?>
                                        <option value="<?= esc($m['val']) ?>"><?= esc($m['val']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Aksi</label>
                                <select name="aksi" id="lapAksi" class="form-control select2" style="width:100%">
                                    <option value=""></option>
                                    <?php foreach ($listAksi as $a) { ?>
                                        <option value="<?= esc($a['val']) ?>"><?= esc($a['val']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>User</label>
                                <select name="user" id="lapUser" class="form-control select2" style="width:100%">
                                    <option value=""></option>
                                    <?php foreach ($listUser as $u) { ?>
                                        <option value="<?= esc($u['val']) ?>"><?= esc($u['val']) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Keyword</label>
                                <input type="text" class="form-control" id="lapKeyword" name="keyword"
                                       placeholder="docno / menu / user / ip" autocomplete="off">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="card-footer d-flex flex-wrap" style="gap:8px;">
                <button type="button" class="btn btn-tarik-modern" id="btnTarikData">
                    <i class="fa fa-search"></i> Tarik Data
                </button>
                <button type="button" class="btn btn-excel-modern" id="btnCetakExcel" disabled>
                    <i class="fa fa-file-excel"></i> Cetak Excel
                </button>
                <button type="button" class="btn btn-default" onclick="resetLaporanParam()">
                    <i class="fa fa-refresh"></i> Reset
                </button>
                <button type="button" class="btn btn-default" id="btnWhitelistIp"
                        title="Whitelist IP" aria-label="Whitelist IP">
                    <i class="fa fa-shield"></i>
                </button>
            </div>


            <div class="card-body" id="previewWrapper" style="display:none;">
                <div class="mb-2 d-flex align-items-center flex-wrap">
                    <span class="preview-info" id="previewInfo">-</span>
                </div>

                <div style="overflow-x:auto;">
                    <table id="tblPreviewLOG" class="table table-bordered table-striped table-hover" style="width:100%;font-size:12.5px;">
                        <thead class="bg-primary text-white">
                        <tr>
                            <th>No</th>
                            <th data-cf="tanggal" data-cf-label="Tanggal">Tanggal / Jam</th>
                            <th data-cf="docno" data-cf-label="Docno">Docno</th>
                            <th data-cf="modul" data-cf-label="Modul">Modul</th>
                            <th data-cf="menu" data-cf-label="Menu">Menu</th>
                            <th data-cf="action" data-cf-label="Aksi">Aksi</th>
                            <th data-cf="inputby" data-cf-label="User">User</th>
                            <th data-cf="ip" data-cf-label="IP">IP</th>
                            <th>Device</th>
                            <th title="Informasi perangkat &amp; sistem operasi">Media</th>
                            <th>Aplikasi</th>
                            <th title="Atribut klien &amp; data aktivitas">Detail</th>
                        </tr>
                        </thead>
                        <tbody id="tblPreviewLOGBody">
                        <tr><td colspan="12" class="text-center text-muted">Belum ada data.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap">
                    <div>
                        <label class="mr-2 mb-0">Baris per halaman:</label>
                        <select id="perpageSelect" class="form-control form-control-sm d-inline-block" style="width:80px;">
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="200">200</option>
                            <option value="500">500</option>
                        </select>
                    </div>
                    <nav><ul class="pagination pagination-sm mb-0" id="pagerPP"></ul></nav>
                </div>
            </div>
        </div>
    </div>
</div>

<iframe name="downloadFrame" style="display:none;"></iframe>

<!-- ================= MODAL DETAIL LOG ================= -->
<div class="modal fade" id="logDetailModal" tabindex="-1" role="dialog" aria-labelledby="logDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h5 class="modal-title mb-0" id="logDetailTitle">Detail Log</h5>
                    <small id="logDetailSub" class="text-white-50"></small>
                </div>
                <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <h6 class="text-uppercase text-muted mb-2" style="font-size:11px;letter-spacing:.5px;">
                    <i class="fa fa-id-card"></i> Identitas Log
                </h6>
                <div id="logDetailMeta" class="lg-field-grid mb-3"></div>

                <h6 class="text-uppercase text-muted mb-2" style="font-size:11px;letter-spacing:.5px;">
                    <i class="fa fa-laptop"></i> Informasi Klien (Akses, Perangkat &amp; IP)
                </h6>
                <div id="logDetailClient" class="mb-3"></div>

                <h6 class="text-uppercase text-muted mb-2" style="font-size:11px;letter-spacing:.5px;">
                    <i class="fa fa-database"></i> Data Aktivitas (CRUD)
                </h6>
                <div id="logDetailData" class="mb-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal">
                    <i class="fa fa-times"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL WHITELIST IP ================= -->
<div class="modal fade" id="whitelistIpModal" tabindex="-1" role="dialog" aria-labelledby="whitelistIpTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h5 class="modal-title mb-0" id="whitelistIpTitle">
                        <i class="fa fa-shield"></i> Whitelist IP
                    </h5>
                    <small class="text-white-50">IP pada daftar ini tidak ditandai merah pada laporan.</small>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="wlIpAlert"></div>

                <form id="formWhitelistIp" autocomplete="off">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>IP <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="wlIp" name="ip"
                                       maxlength="50" placeholder="contoh: 203.0.113.10" required>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <input type="text" class="form-control" id="wlDescription" name="description"
                                       maxlength="500" placeholder="opsional">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block" id="btnSaveWhitelistIp">
                                    <i class="fa fa-save"></i> Simpan
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="d-flex justify-content-between align-items-center mb-1">
                    <small class="text-muted">Daftar IP</small>
                    <small class="text-muted" id="wlIpCount">0 IP</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-striped mb-0" style="font-size:12px;">
                        <thead>
                        <tr>
                            <th style="width:45%;">IP</th>
                            <th>Keterangan</th>
                            <th style="width:60px;" class="text-center">Aksi</th>
                        </tr>
                        </thead>
                        <tbody id="wlIpBody">
                        <tr><td colspan="3" class="text-center text-muted">Belum ada data.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal" data-bs-dismiss="modal">
                    <i class="fa fa-times"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ================= SCRIPT ================= -->
<script>
window.LOG_WHITELIST_IPS = <?= json_encode(
    array_column($whitelistIpRows ?? [], 'ip'),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) ?>;
</script>
<script src="<?= base_url('assets/pagejs/report/reportcolfilter.js') ?>"></script>
<script src="<?= base_url('assets/pagejs/report/logtrans.js') ?>?v=<?= is_file(FCPATH . 'assets/pagejs/report/logtrans.js') ? filemtime(FCPATH . 'assets/pagejs/report/logtrans.js') : time() ?>"></script>
