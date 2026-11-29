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
    /* ===== Preview Table ===== */
    #previewWrapper .card-header { background: #f8fafc; }
    #tblPreviewLPB_wrapper {
        overflow-x: auto;
        overflow-y: auto;
        max-height: 68vh;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }
    #tblPreviewLPB { font-size: 12.5px; margin-bottom: 0; }
    #tblPreviewLPB thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        white-space: nowrap;
        vertical-align: middle;
        color: #fff !important;
        border-color: #374151 !important;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
    }
    #tblPreviewLPB tbody td { white-space: nowrap; vertical-align: middle; }
    #tblPreviewLPB tbody tr:hover { background: #eef6ff; }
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
                            <li class="breadcrumb-item">
                                <a href="<?= base_url(trim($y1->linkmenu)) ?>">
                                    <i class="fa <?= trim($y1->iconmenu) ?>"></i> <?= trim($y1->namamenu) ?>
                                </a>
                            </li>
                        <?php } else { ?>
                            <li class="breadcrumb-item active">
                                <i class="fa <?= trim($y1->iconmenu) ?>"></i> <?= trim($y1->namamenu) ?>
                            </li>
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
        <div class="card card-outline card-primary">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title mb-0" style="color:white;">
                    <i class="fa fa-filter"></i> Filter
                </h3>
                <div class="d-flex flex-wrap" style="gap:8px;">
                    <button type="button" class="btn btn-tarik-modern" id="btnTarikData" onclick="tarikData()">
                        <i class="fa fa-search"></i> Tarik Data
                    </button>
                    <button type="button" class="btn btn-excel-modern" id="btnCetakExcel"
                            onclick="submitLaporan()" disabled>
                        <i class="fa fa-file-excel-o"></i> Cetak Excel
                    </button>
                    <button type="button" class="btn btn-default" onclick="resetLaporanParam()">
                        <i class="fa fa-refresh"></i> Reset
                    </button>
                </div>
            </div>

            <div class="card-body">
                <form id="formLaporanParam"
                      action="<?= base_url('report/trans/downloadLaporanLPB') ?>"
                      method="post"
                      target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan"
                           value="<?= esc($jenisLaporan) ?>">

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal LPB (Kedatangan)</label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" placeholder="dd-mm-yyyy - dd-mm-yyyy"
                                       autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No. Dokumen (LPB / PO / PP)</label>
                                <input type="text" name="docno" id="lapDocno"
                                       class="form-control"
                                       placeholder="Ketik No. Dokumen (boleh sebagian)"
                                       style="text-transform:uppercase;" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Supplier</label>
                                <select name="kdsupplier" id="lapKdsupplier"
                                        class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Cabang / Job</label>
                                <select name="cabang" id="lapCabang"
                                        class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Status Jurnal Hutang</label>
                                <select name="statusJurnal" id="lapStatusJurnal" class="form-control">
                                    <option value="POSTED" selected>Sudah Terjurnal (POSTED)</option>
                                    <option value="BELUM">Belum Terjurnal</option>
                                    <option value="ALL">Semua</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="alert alert-info py-2 px-3 mb-0 mt-2" style="font-size:12.5px;">
                    <i class="fa fa-info-circle"></i>
                    Laporan pembelian bersumber dari <b>LPB</b> (penerimaan barang) yang sudah diposting ke
                    <b>jurnal hutang</b> (GRNREC / akun AP). Data PP, PO, No. Capex dan keterangan ditampilkan
                    sebagai <i>outer join</i> untuk kebutuhan tracking. Jatuh tempo = tanggal LPB + termin hari.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ===== PREVIEW TABLE ===== -->
<div class="row" id="previewWrapper" style="display:none;">
    <div class="col-md-12">
        <div class="card card-outline card-info">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="fa fa-table"></i> Preview Data
                </h3>
                <span class="preview-info" id="previewInfo">-</span>
            </div>
            <div class="card-body">
                <div id="tblPreviewLPB_wrapper">
                    <table id="tblPreviewLPB" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th>No</th>
                                <th>No. LPB</th>
                                <th>Tgl LPB</th>
                                <th>Jatuh Tempo</th>
                                <th>No. PO</th>
                                <th>Tgl PO</th>
                                <th>No. PP</th>
                                <th>Tgl PP</th>
                                <th>Supplier</th>
                                <th>Job</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Satuan</th>
                                <th>Qty LPB</th>
                                <th>Qty PO</th>
                                <th>Qty PP</th>
                                <th>Qty Diterima</th>
                                <th>Sisa PO</th>
                                <th>Harga</th>
                                <th>Curr</th>
                                <th>Kurs</th>
                                <th>Nilai Valas</th>
                                <th>Nilai IDR</th>
                                <th>No. Faktur</th>
                                <th>No. SJ</th>
                                <th>No. Capex (PP)</th>
                                <th>Ket. Header PP</th>
                                <th>Ket. Detail PP</th>
                                <th>Ket. Header PO</th>
                                <th>Ket. Detail PO</th>
                                <th>Ket. Header LPB</th>
                                <th>Ket. Detail LPB</th>
                                <th>Akun Hutang</th>
                                <th>Nama Akun Hutang</th>
                                <th>Tgl Jurnal</th>
                                <th>Nilai Hutang</th>
                                <th>Status Jurnal</th>
                            </tr>
                        </thead>
                        <tbody id="tblPreviewLPBBody">
                            <tr><td colspan="37" class="text-center text-muted">Belum ada data.</td></tr>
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
                    <nav>
                        <ul class="pagination pagination-sm mb-0" id="pagerPP"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<iframe name="downloadFrame" style="display:none;"></iframe>

<script src="<?= base_url('assets/pagejs/' . $pagejs) ?>"></script>