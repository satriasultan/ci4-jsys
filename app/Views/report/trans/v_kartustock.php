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
    #tblPreviewKS_wrapper { overflow-x: auto; }
    #tblPreviewKS { font-size: 12.5px; }
    #tblPreviewKS thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewKS tbody td { white-space: nowrap; }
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
                      action="<?= base_url('report/trans/downloadLaporanKartuStock') ?>"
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
                <div id="tblPreviewKS_wrapper">
                    <table id="tblPreviewKS" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th>No</th>
                                <th data-cf="idlocation" data-cf-label="Kode Gudang">Kode Gudang</th>
                                <th data-cf="nmgudang" data-cf-label="Gudang">Gudang</th>
                                <th data-cf="idbarang" data-cf-label="Kode Barang">Kode Barang</th>
                                <th data-cf="nmbarang" data-cf-label="Nama Barang">Nama Barang</th>
                                <th data-cf="unit" data-cf-label="Satuan">Satuan</th>
                                <th data-cf="trxdate" data-cf-label="Tanggal">Tanggal</th>
                                <th data-cf="docno" data-cf-label="No. Jurnal">No. Jurnal</th>
                                <th data-cf="keterangan" data-cf-label="Keterangan">Keterangan</th>
                                <th data-cf="qty_debet" data-cf-label="Qty Debet" data-cf-num="1">Qty Debet</th>
                                <th data-cf="qty_kredit" data-cf-label="Qty Kredit" data-cf-num="1">Qty Kredit</th>
                                <th data-cf="qty_saldo" data-cf-label="Qty Saldo" data-cf-num="1">Qty Saldo</th>
                                <th data-cf="job" data-cf-label="Job">Job</th>
                                <th data-cf="principal" data-cf-label="Principal">Principal</th>
                                <th data-cf="batch" data-cf-label="No.Batch/Spec">No.Batch/Spec</th>
                                <th data-cf="expdate" data-cf-label="Expired Date">Expired Date</th>
                            </tr>
                        </thead>
                        <tbody id="tblPreviewKSBody">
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
<script src="<?= base_url('assets/pagejs/report/reportcolfilter.js') ?>"></script>
<script>
    /* Filter header Excel-style (distinct + checkbox) — Kartu Stock */
    $(function () {
        window.ksColFilter = new ReportColFilter({
            table:    '#tblPreviewKS',
            hidden:   '#bbColFilters',
            endpoint: '<?= base_url('report/trans/filterOptionsLaporanKartuStock') ?>',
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
<script>
    /* =========================================================
       DEEP-LINK dari Laporan Posisi Barang per Gudang.
       Contoh: kartustock?tglrange=01-12-2026 - 31-12-2026
               &cabang=...&idlocation=...&idbarang=...&batch=...&auto=1
       Tanpa auto=1, halaman berjalan normal (tidak ada perubahan).
       ========================================================= */
    $(function () {
        var params = new URLSearchParams(window.location.search);

        if (params.get('auto') !== '1') {
            return;
        }

        var tglrange   = params.get('tglrange') || '';
        var cabang     = (params.get('cabang') || '').trim();
        var idlocation = (params.get('idlocation') || '').trim();
        var idbarang   = (params.get('idbarang') || '').trim();
        var batch      = params.get('batch');           // null = tanpa filter batch
        var nmbarang   = params.get('nmbarang') || idbarang;
        var nmlocation = params.get('nmlocation') || idlocation;

        if (tglrange === '') {
            return;
        }

        $('#lapTglRange').val(tglrange);

        /* Sinkronkan date picker agar tampilan range-nya sama dengan nilai di atas */
        var drp = $('#lapTglRange').data('daterangepicker');
        if (drp && window.moment && tglrange.indexOf(' - ') !== -1) {
            var pr = tglrange.split(' - ');
            if (pr.length === 2) {
                drp.setStartDate(moment(pr[0], 'DD-MM-YYYY'));
                drp.setEndDate(moment(pr[1], 'DD-MM-YYYY'));
            }
        }

        function presetSelect(selector, value, label) {
            var $el = $(selector);

            if (!$el.length || value === '') {
                return;
            }

            $el.append(new Option(label || value, value, true, true));
            $el.val(value).trigger('change');
        }

        presetSelect('#lapCabang', cabang, cabang);
        presetSelect('#lapIdlocation', idlocation, nmlocation);
        presetSelect('#lapIdbarang', idbarang, nmbarang);

        /* Batch memakai filter kolom yang sudah didukung backend
           (kartuStockFilterColumns: batch). Dikirim termasuk batch kosong. */
        if (batch !== null) {
            var cfBatch = { batch: [batch] };

            $('#bbColFilters').val(JSON.stringify(cfBatch));

            /* Sinkronkan ke state filter kolom supaya tidak hilang
               saat user memakai filter header yang lain. */
            if (window.ksColFilter) {
                window.ksColFilter.filters = $.extend({}, window.ksColFilter.filters, cfBatch);
                window.ksColFilter.refreshButtons();
            }
        }

        setTimeout(function () {
            tarikData();
        }, 100);
    });
</script>