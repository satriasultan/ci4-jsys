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
    #tblPreviewPNM_wrapper { overflow-x: auto; }
    #tblPreviewPNM { font-size: 12.5px; }
    #tblPreviewPNM thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewPNM tbody td { white-space: nowrap; }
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
                      action="<?= base_url('report/trans/downloadLaporanPenerimaanBrg') ?>"
                      method="post" target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan" value="<?= esc($jenisLaporan) ?>">
                    <input type="hidden" id="bbColFilters" name="colfilters" value="">

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" placeholder="dd-mm-yyyy - dd-mm-yyyy" autocomplete="off">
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
                                <label>Gudang</label>
                                <select name="idlocation" id="lapIdlocation" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>ID Barang</label>
                                <select name="idbarang" id="lapIdbarang" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                    </div>
                </form>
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
                <div id="tblPreviewPNM_wrapper">
                    <table id="tblPreviewPNM" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th>No</th>
                                <th data-cf="docno" data-cf-label="No.Bukti">No.Bukti</th>
                                <th data-cf="tanggal" data-cf-label="Tanggal">Tanggal</th>
                                <th data-cf="keterangan" data-cf-label="Keterangan">Keterangan</th>
                                <th data-cf="job_kode" data-cf-label="Kode Job">Kode Job</th>
                                <th data-cf="idlocation" data-cf-label="Kode Gdg">Kode Gdg</th>
                                <th data-cf="idcostcenter" data-cf-label="Kode Bag">Kode Bag</th>
                                <th data-cf="nmlocation" data-cf-label="Gudang">Gudang</th>
                                <th data-cf="nmcostcenter" data-cf-label="Bagian">Bagian</th>
                                <th data-cf="idbarang" data-cf-label="Kode Bahan">Kode Bahan</th>
                                <th data-cf="nmbarang" data-cf-label="Nama Bahan">Nama Bahan</th>
                                <th data-cf="qty" data-cf-label="Qty Bahan" data-cf-num="1">Qty Bahan</th>
                                <th data-cf="dk" data-cf-label="DK">DK</th>
                                <th data-cf="unit" data-cf-label="Satuan">Satuan</th>
                                <th data-cf="batch" data-cf-label="No.Batch">No.Batch</th>
                                <th data-cf="expdate" data-cf-label="Expired Date">Expired Date</th>
                                <th data-cf="price" data-cf-label="Price" data-cf-num="1">Price</th>
                                <th data-cf="nilai" data-cf-label="Nilai" data-cf-num="1">Nilai</th>
                                <th data-cf="groupbrg" data-cf-label="Group Brg">Group Brg</th>
                            </tr>
                        </thead>
                        <tbody id="tblPreviewPNMBody">
                            <tr><td colspan="19" class="text-center text-muted">Belum ada data.</td></tr>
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
<script src="<?= base_url('assets/pagejs/report/reportcolfilter.js') ?>"></script>
<script>
    /* Filter header Excel-style (distinct + checkbox) — Penerimaan Barang */
    $(function () {
        window.pnmColFilter = new ReportColFilter({
            table:    '#tblPreviewPNM',
            hidden:   '#bbColFilters',
            endpoint: '<?= base_url('report/trans/filterOptionsLaporanPenerimaanBrg') ?>',
            extraData: function () {
                return {
                    tglrange:   $('#lapTglRange').val() || '',
                    cabang:     $('#lapCabang').val() || '',
                    idlocation: $('#lapIdlocation').val() || '',
                    idbarang:   $('#lapIdbarang').val() || ''
                };
            }
        });
    });
</script>
