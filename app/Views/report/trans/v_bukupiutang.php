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
    #tblPreviewBP_wrapper { overflow-x: auto; }
    #tblPreviewBP { font-size: 12.5px; }
    #tblPreviewBP thead th {
        white-space: nowrap;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff;
    }
    #tblPreviewBP tbody td { white-space: nowrap; }
    #tblPreviewBP td.text-right { text-align: right; font-variant-numeric: tabular-nums; }
    #tblPreviewBP td.text-center { text-align: center; }
    #tblPreviewBP tbody tr.bp-row-awal {
        background: #f1f5f9; font-weight: 600;
    }
    #tblPreviewBP tbody tr.bp-row-bayar { background: #f0fdf4; }
    #tblPreviewBP td.bp-wrap { white-space: normal; min-width: 200px; }

    /* periode picker (format YYYYMM) */
    #lapPeriode {
        max-width: 200px; font-weight: 600; text-align: center;
        letter-spacing: .8px; background: #fff; cursor: pointer;
    }
    #bpPeriodeBtn { cursor: pointer; }
</style>
<link rel="stylesheet"
      href="<?= base_url('assets/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css') ?>">

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Laporan Piutang</h1>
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
                      action="<?= base_url('report/trans/downloadLaporanBukuPiutang') ?>"
                      method="post" target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan" value="<?= esc($jenisLaporan) ?>">

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Periode <span class="text-muted">(YYYYMM)</span></label>
                                <div class="input-group" id="bpPeriodeGroup">
                                    <input type="text" class="form-control" id="lapPeriode"
                                           name="periode" value="<?= date('Ym') ?>"
                                           data-default="<?= date('Ym') ?>"
                                           placeholder="YYYYMM" maxlength="6"
                                           autocomplete="off" inputmode="numeric">
                                    <div class="input-group-append" id="bpPeriodeBtn" title="Pilih periode">
                                        <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                    </div>
                                </div>
                                <small class="text-muted">Klik field untuk memilih bulan. Default: bulan berjalan (data s/d tanggal login)</small>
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
                <div id="tblPreviewBP_wrapper">
                    <table id="tblPreviewBP" class="table table-bordered table-striped table-hover" style="width:100%">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Kode Customer</th>
                            <th>Nama Customer</th>
                            <th>Kode Prk</th>
                            <th>Nama Prk</th>
                            <th>Jenis</th>
                            <th>No. Bukti</th>
                            <th>No. Faktur</th>
                            <th>Keterangan</th>
                            <th>Mata Uang</th>
                            <th>Kurs</th>
                            <th>Tgl JT</th>
                            <th>Debet</th>
                            <th>Kredit</th>
                            <th>Saldo</th>
                            <th>Cabang</th>
                        </tr>
                        </thead>
                        <tbody id="tblPreviewBPBody">
                        <tr><td colspan="17" class="text-center text-muted">Belum ada data.</td></tr>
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
<script>
    /* ---------------------------------------------------------------
       Periode (format YYYYMM) — sama dengan laporan hutang
       (report/trans/bukuhutang). Input bulan bawaan browser (type=month)
       tidak bisa diklik pada sebagian browser, jadi dipakai date picker
       bulan (Tempusdominus Bootstrap 4). Picker hanya alat bantu:
       field tetap bisa diketik manual (202612).
       --------------------------------------------------------------- */
    $(function () {
        var $periode = $('#lapPeriode');

        if ($periode.length && window.moment && typeof $periode.datetimepicker === 'function') {
            $periode.datetimepicker({
                format: 'YYYYMM',
                viewMode: 'months',
                allowInputToggle: true,
                keepInvalid: true,
                icons: {
                    previous: 'fas fa-chevron-left',
                    next: 'fas fa-chevron-right',
                    up: 'fas fa-chevron-up',
                    down: 'fas fa-chevron-down'
                }
            });

            /* Klik/fokus pada field atau tombol kalender membuka picker,
               dan picker dibuka pada bulan yang sedang tertulis. */
            var syncPickerDate = function () {
                var v = ($periode.val() || '').trim();
                if (/^\d{6}$/.test(v)) {
                    $periode.datetimepicker('date', moment(v, 'YYYYMM'));
                }
            };

            $periode.add('#bpPeriodeBtn').on('focus click', function () {
                syncPickerDate();
                $periode.datetimepicker('show');
            });

            /* klik di luar picker menutup widget */
            $(document).on('click', function (e) {
                if (!$(e.target).closest('#lapPeriode, #bpPeriodeBtn, .bootstrap-datetimepicker-widget').length) {
                    $periode.datetimepicker('hide');
                }
            });

            /* input hanya boleh berisi 6 digit (YYYYMM) */
            $periode.on('input', function () {
                var v = (this.value || '').replace(/\D/g, '').substring(0, 6);
                if (v !== this.value) {
                    this.value = v;
                }
            });
        }

        /* Auto-load: filter utama laporan piutang adalah periode,
           jadi data langsung ditarik saat halaman dibuka. */
        if ($periode.val()) {
            tarikData(1);
        }
    });
</script>
