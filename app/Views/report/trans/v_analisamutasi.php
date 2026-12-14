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
    #tblPreviewAM_wrapper { overflow-x: auto; }
    #tblPreviewAM { font-size: 12.5px; }
    #tblPreviewAM thead th { white-space: nowrap; background: linear-gradient(
                    135deg,
                    #1f2937,
                    #374151
            ) !important; }
    #tblPreviewAM tbody td { white-space: nowrap; }
    .preview-info {
        font-size: 12px; color: #64748b;
        padding: 6px 10px; background: #f8fafc;
        border-radius: 6px; display: inline-block;
    }

    /* ===== Excel-style header filter ===== */
    #tblPreviewAM thead th { position: relative; padding-right: 26px; }
    .bb-filter-btn {
        position: absolute; right: 4px; top: 50%; transform: translateY(-50%);
        background: rgba(255,255,255,0.18); border: none; color: #fff;
        border-radius: 4px; padding: 2px 4px; font-size: 11px; line-height: 1;
        cursor: pointer; display: inline-flex; align-items: center; gap: 2px;
    }
    .bb-filter-btn:hover { background: rgba(255,255,255,0.35); }
    .bb-filter-btn.active { background: #f59e0b; color: #fff; box-shadow: 0 0 0 1px #b45309 inset; }
    .bb-filter-count { font-size: 10px; font-weight: 700; }
    .bb-filter-pop {
        position: absolute; z-index: 20000; width: 285px;
        background: #fff; border: 1px solid #cbd5e1; border-radius: 8px;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.25);
        font-size: 12px; overflow: hidden; text-align: left;
    }
    .bb-filter-head {
        display: flex; justify-content: space-between; align-items: center;
        padding: 8px 10px; background: #1f2937; color: #fff; font-weight: 600;
    }
    .bb-filter-x { background: none; border: none; color: #fff; font-size: 16px; line-height: 1; cursor: pointer; }
    .bb-filter-search-wrap { padding: 8px 10px 4px; }
    .bb-filter-search { width: 100%; padding: 4px 6px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 12px; }
    .bb-filter-tools { display: flex; gap: 8px; align-items: center; padding: 2px 10px 6px; flex-wrap: wrap; }
    .bb-filter-tools a { color: #2563eb; cursor: pointer; font-size: 11px; text-decoration: none; }
    .bb-filter-tools a:hover { text-decoration: underline; }
    .bb-filter-selected { margin-left: auto; color: #64748b; font-size: 11px; }
    .bb-filter-list {
        max-height: 230px; overflow-y: auto;
        border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;
        padding: 4px 0;
    }
    .bb-filter-item { display: flex; align-items: center; gap: 6px; padding: 3px 10px; margin: 0; cursor: pointer; font-weight: normal; }
    .bb-filter-item:hover { background: #f1f5f9; }
    .bb-filter-item input { margin: 0; }
    .bb-filter-item span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .bb-filter-note { padding: 4px 10px; color: #b45309; font-size: 11px; }
    .bb-filter-empty { padding: 10px; text-align: center; color: #94a3b8; }
    .bb-filter-foot { display: flex; gap: 6px; padding: 8px 10px; align-items: center; }
    .bb-filter-foot .btn { padding: 3px 8px; font-size: 11px; }
    .bb-filter-foot .bb-reset { margin-right: auto; color: #dc2626; background: none; border: none; padding: 0; font-size: 11px; cursor: pointer; }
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
                      action="<?= base_url('report/trans/downloadLaporanAnalisaMutasi') ?>"
                      method="post" target="downloadFrame">

                    <input type="hidden" id="jenisLaporan" name="jenisLaporan" value="<?= esc($jenisLaporan) ?>">
                    <input type="hidden" id="bbColFilters" name="colfilters" value="">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" placeholder="dd-mm-yyyy - dd-mm-yyyy" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6">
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
                <div class="mb-2">
                    <span class="preview-info" id="previewInfo">-</span>
                </div>
                <div style="overflow-x:auto;">
                    <table id="tblPreviewAM" class="table table-bordered table-striped table-hover" style="width:100%;font-size:12.5px;">
                        <thead class="bg-primary text-white">
                            <tr style="background:#f1f5f9;">
                                <th>No</th>
                                <th data-am-col="idbarang" data-am-label="Kode Barang">Kode Barang</th>
                                <th data-am-col="nmbarang" data-am-label="Nama Barang">Nama Barang</th>
                                <th data-am-col="batch" data-am-label="Batch">Batch</th>
                                <th data-am-col="unit" data-am-label="Satuan">Satuan</th>
                                <th data-am-col="trxdate" data-am-label="Tanggal">Tanggal</th>
                                <th data-am-col="docno" data-am-label="No. Jurnal">No. Jurnal</th>
                                <th data-am-col="keterangan" data-am-label="Keterangan">Keterangan</th>
                                <th data-am-col="qty_debet" data-am-label="Qty Debet">Qty Debet</th>
                                <th data-am-col="nilai_debet" data-am-label="Nilai Debet">Nilai Debet</th>
                                <th data-am-col="qty_kredit" data-am-label="Qty Kredit">Qty Kredit</th>
                                <th data-am-col="nilai_kredit" data-am-label="Nilai Kredit">Nilai Kredit</th>
                                <th data-am-col="saldo_qty_akhir" data-am-label="Saldo Qty">Saldo Qty</th>
                                <th data-am-col="saldo_cost_akhir" data-am-label="Nilai Saldo">Nilai Saldo</th>
                                <th data-am-col="nilai_per_item" data-am-label="Nilai Per Item">Nilai Per Item</th>
                                <th data-am-col="hpp" data-am-label="HPP">HPP</th>
                                <th data-am-col="principal" data-am-label="Principal">Principal</th>
                                <th data-am-col="perkiraan" data-am-label="ID Perkiraan">ID Perkiraan</th>
                                <th data-am-col="nama_perkiraan" data-am-label="Nama Perkiraan">Nama Perkiraan</th>
                            </tr>
                        </thead>
                        <tbody id="tblPreviewAMBody">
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

<!-- ====== FILTER HEADER EXCEL-STYLE (DISTINCT + CHECKBOX) — ANALISA MUTASI ====== -->
<script>
    var amColFilters = {};
    var amColFilterCache = {};

    function amColFilterSave() {
        $('#bbColFilters').val($.isEmptyObject(amColFilters) ? '' : JSON.stringify(amColFilters));
    }

    /* dipanggil oleh resetLaporanParam() di report.js */
    function bbColFilterResetAll() {
        amColFilters = {};
        amColFilterCache = {};
        $('#bbColFilters').val('');
        amColFilterClose();
        amColFilterRefreshButtons();
    }

    function amColFilterSyncFromInput() {
        amColFilters = {};
        try {
            var raw = $('#bbColFilters').val();
            var obj = raw ? JSON.parse(raw) : {};
            if (obj && typeof obj === 'object' && !Array.isArray(obj)) amColFilters = obj;
        } catch (e) { amColFilters = {}; }
    }

    function amColFilterRefreshButtons() {
        $('#tblPreviewAM thead th[data-am-col]').each(function () {
            var $th  = $(this);
            var vals = amColFilters[$th.data('am-col')] || [];
            var $btn = $th.find('.bb-filter-btn');
            if (vals.length > 0) {
                $btn.addClass('active').find('.bb-filter-count').text(vals.length);
            } else {
                $btn.removeClass('active').find('.bb-filter-count').text('');
            }
        });
    }

    function amColFilterClose() {
        $('#amColFilterPop').remove();
        $(document).off('mousedown.amfilter keydown.amfilter');
    }

    function amColFilterDisplayValue(col, val) {
        var v = (val === null || val === undefined) ? '' : String(val);
        var numCols = ['qty_debet','nilai_debet','qty_kredit','nilai_kredit',
                       'saldo_qty_akhir','saldo_cost_akhir','nilai_per_item','hpp'];
        if (numCols.indexOf(col) !== -1) {
            var n = parseFloat(v);
            if (!isNaN(n)) return fmtNum(n);
        }
        if (col === 'trxdate' && /^\d{4}-\d{2}-\d{2}$/.test(v)) {
            var p = v.split('-');
            return p[2] + '-' + p[1] + '-' + p[0];
        }
        return v === '' ? '(kosong)' : v;
    }

    function amColFilterOpen($th) {
        var col     = $th.data('am-col');
        var label   = $th.data('am-label') || $th.text();
        var current = (amColFilters[col] || []).slice();

        amColFilterClose();

        var $pop  = $('<div class="bb-filter-pop" id="amColFilterPop"></div>');
        var $head = $('<div class="bb-filter-head"></div>');
        $head.append($('<span></span>').text('Filter: ' + label));
        var $x = $('<button type="button" class="bb-filter-x">&times;</button>');
        $head.append($x);
        $pop.append($head);

        var $search = $('<input type="text" class="bb-filter-search" placeholder="Cari isi kolom...">');
        $pop.append($('<div class="bb-filter-search-wrap"></div>').append($search));

        var $tools = $('<div class="bb-filter-tools"></div>');
        var $all   = $('<a href="javascript:void(0)">Pilih semua</a>');
        var $none  = $('<a href="javascript:void(0)">Kosongkan</a>');
        var $sel   = $('<span class="bb-filter-selected">0 dipilih</span>');
        $tools.append($all).append($none).append($sel);
        $pop.append($tools);

        var $list = $('<div class="bb-filter-list"><div class="bb-filter-empty">Memuat pilihan...</div></div>');
        $pop.append($list);

        var $foot   = $('<div class="bb-filter-foot"></div>');
        var $reset  = $('<button type="button" class="bb-reset">Hapus filter</button>');
        var $cancel = $('<button type="button" class="btn btn-default">Batal</button>');
        var $apply  = $('<button type="button" class="btn btn-primary">Terapkan</button>');
        $foot.append($reset).append($cancel).append($apply);
        $pop.append($foot);

        $('body').append($pop);

        var rect    = $th[0].getBoundingClientRect();
        var left    = rect.left + window.pageXOffset;
        var maxLeft = window.pageXOffset + window.innerWidth - 295;
        if (left > maxLeft) left = Math.max(window.pageXOffset + 8, maxLeft);
        $pop.css({ left: left + 'px', top: (rect.bottom + window.pageYOffset + 4) + 'px' });

        function updateCount() {
            $sel.text($list.find('input[type=checkbox]:checked').length + ' dipilih');
        }

        function renderOptions(options, truncated) {
            $list.empty();
            if (!options || options.length === 0) {
                $list.html('<div class="bb-filter-empty">Tidak ada pilihan.</div>');
                return;
            }
            $.each(options, function (i, val) {
                var raw = (val === null || val === undefined) ? '' : String(val);
                var txt = amColFilterDisplayValue(col, raw);
                var $item = $('<label class="bb-filter-item"></label>');
                var $cb = $('<input type="checkbox">').val(raw)
                    .prop('checked', current.indexOf(raw) !== -1);
                $item.append($cb).append($('<span></span>').text(txt).attr('title', txt));
                $list.append($item);
            });
            if (truncated) {
                $list.append($('<div class="bb-filter-note"></div>')
                    .text('Ditampilkan maksimal 500 nilai. Gunakan pencarian untuk mempersempit.'));
            }
            updateCount();
        }

        function applyFilter(values) {
            if (values && values.length) amColFilters[col] = values;
            else delete amColFilters[col];
            amColFilterCache = {};
            amColFilterSave();
            amColFilterRefreshButtons();
            amColFilterClose();
            if ($('#lapTglRange').val()) tarikData(1);
        }

        $search.on('input', function () {
            var q = String($(this).val() || '').toLowerCase();
            $list.find('.bb-filter-item').each(function () {
                $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
            });
        });
        $list.on('change', 'input[type=checkbox]', updateCount);
        $all.on('click', function () {
            $list.find('.bb-filter-item:visible input[type=checkbox]').prop('checked', true);
            updateCount();
        });
        $none.on('click', function () {
            $list.find('.bb-filter-item:visible input[type=checkbox]').prop('checked', false);
            updateCount();
        });
        $apply.on('click', function () {
            var vals = [];
            $list.find('input[type=checkbox]:checked').each(function () { vals.push($(this).val()); });
            applyFilter(vals);
        });
        $reset.on('click', function () { applyFilter([]); });
        $cancel.on('click', amColFilterClose);
        $x.on('click', amColFilterClose);

        $(document).on('mousedown.amfilter', function (e) {
            if ($(e.target).closest('#amColFilterPop, .bb-filter-btn').length === 0) amColFilterClose();
        });
        $(document).on('keydown.amfilter', function (e) {
            if (e.key === 'Escape') amColFilterClose();
        });

        var cacheKey = JSON.stringify({
            col:      col,
            tglrange: $('#lapTglRange').val() || '',
            idbarang: $('#lapIdbarang').val() || '',
            filters:  amColFilters
        });

        if (amColFilterCache[cacheKey]) {
            renderOptions(amColFilterCache[cacheKey].options, !!amColFilterCache[cacheKey].truncated);
            return;
        }

        $.ajax({
            url: HOST_URL + 'report/trans/filterOptionsLaporanAnalisaMutasi',
            type: 'POST',
            dataType: 'json',
            data: {
                tglrange:   $('#lapTglRange').val() || '',
                idbarang:   $('#lapIdbarang').val() || '',
                column:     col,
                colfilters: $('#bbColFilters').val() || ''
            },
            success: function (res) {
                if (!res || res.status !== 'ok') {
                    $list.html('<div class="bb-filter-empty">Gagal memuat pilihan.</div>');
                    return;
                }
                var options = res.options || [];
                var trunc   = !!res.truncated;
                amColFilterCache[cacheKey] = { options: options, truncated: trunc };
                renderOptions(options, trunc);
            },
            error: function () {
                $list.html('<div class="bb-filter-empty">Gagal memuat pilihan.</div>');
            }
        });
    }

    /* Pasang tombol filter pada setiap header kolom tabel preview */
    function amColFilterInit() {
        amColFilterSyncFromInput();
        $('#tblPreviewAM thead th[data-am-col]').each(function () {
            var $th = $(this);
            if ($th.find('.bb-filter-btn').length) return;
            var $btn = $('<button type="button" class="bb-filter-btn"></button>')
                .attr('title', 'Filter ' + ($th.data('am-label') || ''))
                .html('<i class="fa fa-filter"></i><span class="bb-filter-count"></span>');
            $th.append($btn);
            $btn.on('click', function (e) {
                e.stopPropagation();
                amColFilterOpen($th);
            });
        });
        amColFilterRefreshButtons();
    }

    $(document).ready(function () {
        amColFilterInit();
    });
</script>