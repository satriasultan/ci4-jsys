<!-- v_add_transfer_location -->
<?php
/* Cache-busting CSS halaman input Transfer Antar Lokasi */
$tlThemeRel = 'assets/pagejs/persediaan/persediaan_form_theme.css';
$tlThemeAbs = (defined('ROOTPATH') ? ROOTPATH : (defined('FCPATH') ? FCPATH : '')) . $tlThemeRel;
$tlThemeVer = is_file($tlThemeAbs) ? filemtime($tlThemeAbs) : date('YmdHis');
?>
<link rel="stylesheet" href="<?= base_url($tlThemeRel) ?>?v=<?= $tlThemeVer ?>">
<div class="corp-form-container">

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><?php echo ucwords(strtolower(trim($title)));?></h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <div class="float-right" style="margin-right: 10px;vertical-align:middle;padding-top: 0.7%;"><i style="color:transparent;"><?php echo $t; ?></i> Menu ID <?php echo $version; ?></div>
                        <input type="hidden" id="classmenu" value="<?= str_replace('.','_',$kodemenu) ?>" required>
                        <?php foreach ($y as $y1) { ?>
                            <?php if( trim($y1->kodemenu)!=trim($kodemenu)) { ?>
                                <li class="breadcrumb-item"><a href="<?php echo base_url( trim($y1->linkmenu)) ; ?>"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo  trim($y1->namamenu); ?></a></li>
                            <?php } else { ?>
                                <li class="breadcrumb-item active"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></li>
                            <?php } ?>
                        <?php } ?>
                    </ol>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>

    <?php echo $message;?>
    <?php if (session()->getFlashdata('success')) : ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle"></i>
            <?= esc(session()->getFlashdata('success')); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>

    <?php endif; ?>
    <?php if (session()->getFlashdata('error')) : ?>

        <div class="alert alert-danger">
            <?= session()->getFlashdata('error'); ?>
        </div>

    <?php endif; ?>

    <?php if (session()->getFlashdata('periode_error')) : ?>

        <div class="alert alert-warning">
            <i class="fa fa-lock"></i>
            <?= esc(session()->getFlashdata('periode_error')); ?>
        </div>

    <?php endif; ?>
    <?php
    $isIT = isset($userinfo['rolename']) && trim($userinfo['rolename']) === 'IT';
    $disabled = $isIT ? '' : 'disabled';

    /* =====================================================
     * AUTOFILL INPUT AWAL CABANG / JOB
     * Cabang mengikuti session user login.
     * Hanya PT JATIM TAMAN STEEL yang boleh memilih bebas.
     * ===================================================== */
    $sessionBranchId   = trim((string) session()->get('idbranchjob'));
    $sessionBranchName = strtoupper(trim((string) session()->get('nmbranchjob')));

    // Normalisasi agar variasi penulisan (PT / PT. / spasi ganda) tetap dikenali
    $sessionBranchKey = preg_replace('/[^A-Z0-9]/', '', $sessionBranchName);
    $canChooseBranch  = $sessionBranchKey !== ''
            && strpos($sessionBranchKey, 'PTJATIMTAMANSTEEL') === 0;
    ?>
    <div class="row">
        <!-- left column -->
        <form action="<?= base_url('persediaan/trans/finalTransferLocation') ?>" method="post" id="formTransferLocationMasters">
            <div class="col-md-12">
                <!-- jquery validation -->
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa fa-exchange"></i> <?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Transfer Antar Lokasi</h3>
                    </div>
                    <!-- /.card-header -->
                    <!-- form start -->
                    <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Transfer Antar Gudang
                            </div>
                            <div class="row">

                                <!-- KOLOM 1 : IDENTITAS DOKUMEN -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="cabang">Cabang / Job</label>
                                        <select name="cabang" id="cabang" class="form-control" required
                                                data-session-branch-id="<?= esc($sessionBranchId) ?>"
                                                data-session-branch-name="<?= esc($sessionBranchName) ?>"
                                                data-can-choose-branch="<?= $canChooseBranch ? '1' : '0' ?>"></select>
                                    </div>

                                    <div class="form-group">
                                        <label>No. Jurnal</label>

                                        <div class="d-flex align-items-center">
                                            <input type="text" name="prefix" id="prefix" class="form-control me-1" maxlength="3" style="text-transform: uppercase;" pattern="[A-Za-z0-9]{1,3}" title="Prefix hanya boleh huruf dan angka, maksimal 3 karakter">

                                            <span class="px-2 align-self-center">/</span>

                                            <input type="text"
                                                   name="infix"
                                                   id="infix"
                                                   class="form-control mx-1"
                                                   readonly>

                                            <span class="px-2 align-self-center">/</span>

                                            <input type="text" name="suffix" id="suffix" class="form-control ms-1" maxlength="6" pattern="^[A-Za-z0-9]{0,2}[0-9]{4}$" title="Maksimal 6 karakter. 4 karakter terakhir wajib angka." style="text-transform: uppercase;">

                                        </div>
                                    </div>

                                    <input type="hidden" name="docno" id="docno" maxlength="20" value="<?= isset($dtldata['docno']) ? esc(trim($dtldata['docno'])) : '' ?>" style="text-transform: uppercase;" readonly>
                                </div>

                                <!-- KOLOM 2 : TANGGAL & REFERENSI -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="docdate">Tanggal Transfer</label>
                                        <input type="text"
                                               name="docdate"
                                               id="docdate"
                                               class="form-control"
                                               placeholder="Tanggal">
                                    </div>

                                    <div class="form-group">
                                        <label for="docref">No. Referensi / SPKB</label>
                                        <input name="docref"
                                               id="docref"
                                               class="form-control"
                                               placeholder="No. Referensi / SPKB">
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="pemohon">Pemohon</label>
                                        <input type="text"
                                               name="pemohon"
                                               id="pemohon"
                                               class="form-control"
                                               maxlength="50"
                                               placeholder="Pemohon"
                                               readonly
                                               value="<?= esc(strtoupper($userlogin)) ?>">
                                    </div>
                                </div>

                                <!-- KOLOM 3 : GUDANG ASAL -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="idlocation_from">Dari Gudang</label>
                                        <select name="idlocation_from"
                                                id="idlocation_from"
                                                class="form-control"
                                                required></select>
                                    </div>

                                    <!-- Gudang Transit tidak digunakan, field disembunyikan -->
                                    <input type="hidden" name="idlocation_transit" id="idlocation_transit" value="">

                                    <div class="form-group mb-0">
                                        <label for="keterangan">Keterangan</label>
                                        <textarea name="keterangan"
                                                  id="keterangan"
                                                  class="form-control"
                                                  rows="2"
                                                  placeholder="Catatan / Informasi..."
                                                  style="text-transform:uppercase;"></textarea>
                                    </div>
                                </div>

                                <!-- KOLOM 4 : TUJUAN TRANSFER -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="cabang_sent">Cabang / Job (Sent)</label>
                                        <select name="cabang_sent"
                                                id="cabang_sent"
                                                class="form-control"
                                                required></select>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="idlocation_to">Gudang Kirim</label>
                                        <select name="idlocation_to"
                                                id="idlocation_to"
                                                class="form-control"
                                                required></select>
                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>
                </div>

                <div class="card mt-3 card-primary">
                    <div class="card-header clearfix">
                        <h3 class="card-title">
                            <i class="fa fa-list-alt"></i> Detail Barang
                        </h3>

                        <div class="header-actions">
                            <span class="tl-selected-info" id="tlSelectedInfo">0 dari 0 baris dipilih</span>

                            <button type="button"
                                    class="btn btn-success btn-lg action-btn"
                                    data-bs-toggle="tooltip"
                                    title="Tambah baris (Ctrl+Q / Alt+N)"
                                    id="btnAddDetail">
                                <i class="fa fa-plus"></i>
                            </button>

                            <button type="button"
                                    id="btnDeleteDetail"
                                    class="btn btn-danger btn-lg action-btn"
                                    data-bs-toggle="tooltip"
                                    title="Hapus baris terpilih (Ctrl+D)">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="tl-grid-toolbar">
                            <span class="tl-dt-move">
                                <button type="button"
                                        class="tl-dt-btn tl-dt-btn-up"
                                        id="btnTlMoveUp"
                                        title="Naikkan urutan baris terpilih (centang 1 baris)">
                                    <i class="fa fa-arrow-up"></i>
                                </button>
                                <button type="button"
                                        class="tl-dt-btn tl-dt-btn-down"
                                        id="btnTlMoveDown"
                                        title="Turunkan urutan baris terpilih (centang 1 baris)">
                                    <i class="fa fa-arrow-down"></i>
                                </button>
                            </span>
                            <label class="mr-2 mb-0">Search:</label>
                            <input type="text"
                                   id="tlGridSearch"
                                   class="form-control form-control-sm"
                                   style="width:260px;"
                                   placeholder="Cari ID / Nama / Batch / Satuan / Keterangan..."
                                   autocomplete="off">
                        </div>

                        <div class="tl-detail-scroll">
                            <table id="tmp_transferlocationdtl" class="table table-bordered table-striped">
                                <thead>
                                <tr>
                                    <th class="tl-col-no" style="width:46px;min-width:46px;">
                                        <input type="checkbox" id="checkAll" title="Pilih semua baris (hapus massal: Ctrl+D, ubah urutan: tombol ▲ / ▼)">
                                    </th>
                                    <th class="tl-sortable tl-col-idbarang" data-key="idbarang" style="min-width:200px;">ID Barang</th>
                                    <th class="tl-sortable tl-col-nmbarang" data-key="nmbarang" style="min-width:340px;">Nama Barang</th>
                                    <th class="tl-sortable tl-col-batch" data-key="batch" style="min-width:150px;">Batch / Spec</th>
                                    <th class="tl-sortable tl-col-unit" data-key="unit" style="min-width:150px;">Satuan</th>
                                    <?php /* Kolom Konversi disembunyikan (nilai tetap dipakai untuk hitung Qty Base) */ ?>
                                    <th class="tl-sortable text-end tl-col-stock" data-key="qtystock" style="min-width:150px;">Qty Stock</th>
                                    <th class="tl-sortable text-end tl-col-qty" data-key="qty" style="min-width:150px;">Qty Sent</th>
                                    <th class="tl-sortable tl-col-unitdef" data-key="unit_default" style="min-width:122px;">Unit Default</th>
                                    <?php /* Kolom Qty Base disembunyikan (nilai tetap dihitung & disimpan) */ ?>
                                    <th class="tl-sortable text-end tl-col-qtybase" data-key="qty_base" style="min-width:100px;">Qty Base</th>
                                    <th class="tl-sortable tl-col-ket" data-key="description">Keterangan</th>
                                    <th class="tl-col-aksi">Aksi</th>
                                </tr>
                                </thead>
                                <tbody id="tmpTransferLocationBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <a href="<?= base_url('persediaan/trans/transfer_lokasi') ?>"
                           class="btn btn-default float-left">
                            <i class="fa fa-arrow-left"></i>
                            Back
                        </a>
                        <?php if ($typeform != 'DETAIL' && $dtldata != null): ?>
                            <button type="submit"
                                    onclick="return confirm('Simpan Data?')"
                                    class="btn btn-success btn-lg float-right">
                                <i class="fa fa-save"></i> Simpan Final Data
                            </button>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </form>
        <!-- /.card -->
        <!--/.col (left) -->
        <!-- right column -->
        <div class="col-md-6">

        </div>
        <!--/.col (right) -->
    </div>




<!-- ================= MODAL DETAIL (DIHAPUS) =================
     Input detail kini dilakukan langsung di grid #tmp_transferlocationdtl
     (lihat assets/pagejs/persediaan/transferlocation/transferlocation_grid.js).
================================================================ -->
</div><!-- /.corp-form-container -->



<?php
/* Cache-busting JS grid inline (khusus halaman Transfer Antar Lokasi) */
$tlGridJsRel = 'assets/pagejs/persediaan/transferlocation/transferlocation_grid.js';
$tlGridJsAbs = (defined('ROOTPATH') ? ROOTPATH : (defined('FCPATH') ? FCPATH : '')) . $tlGridJsRel;
$tlGridJsVer = is_file($tlGridJsAbs) ? filemtime($tlGridJsAbs) : date('YmdHis');

$tlFormJsRel = 'assets/pagejs/persediaan/transferlocation/stock_transfers_location.js';
$tlFormJsAbs = (defined('ROOTPATH') ? ROOTPATH : (defined('FCPATH') ? FCPATH : '')) . $tlFormJsRel;
$tlFormJsVer = is_file($tlFormJsAbs) ? filemtime($tlFormJsAbs) : date('YmdHis');
?>
<script type="application/javascript" src="<?= base_url($tlGridJsRel) ?>?v=<?= $tlGridJsVer ?>"></script>
<script type="application/javascript" src="<?= base_url($tlFormJsRel) ?>?v=<?= $tlFormJsVer ?>"></script>
<script type="text/javascript">
    /* ==========================================================
     * AUTOFILL INPUT AWAL CABANG / JOB (SESSION USER LOGIN)
     * - Cabang otomatis mengikuti cabang user login
     * - Hanya user PT JATIM TAMAN STEEL yang boleh memilih bebas
     * - PLAN I / PLAN 1 / PLANT I dianggap cabang yang sama
     * ========================================================== */
    function normalizeBranchKey(name) {
        return (name || '').toString().toUpperCase().replace(/[^A-Z0-9]/g, '');
    }

    function canonicalBranchKey(name) {
        var key = normalizeBranchKey(name);

        var aliases = {
            'PLANI': 'PLANTI',
            'PLAN1': 'PLANTI',
            'PLANT1': 'PLANTI',
            'PLANII': 'PLANTII',
            'PLAN2': 'PLANTII',
            'PLANT2': 'PLANTII',
            'PTJATIMTAMANSTEEL': 'PTJATIMTAMANSTEELMFG'
        };

        return aliases[key] || key;
    }

    function findBranchByName(branchName, callback) {
        var keyword = (branchName || '').toString().trim();

        if (keyword === '') {
            callback(null);
            return;
        }

        function pick(items) {
            var expected = canonicalBranchKey(keyword);

            for (var i = 0; i < items.length; i++) {
                var itemName = items[i].nmbranch || items[i].text || '';

                if (canonicalBranchKey(itemName) === expected) {
                    return items[i];
                }
            }

            return null;
        }

        $.ajax({
            type: 'POST',
            url: HOST_URL + 'api/globalmodule/list_branchjob',
            data: {
                _search_: keyword,
                _page_: 1,
                _perpage_: 50,
                _draw_: true,
                _start_: 1
            },
            dataType: 'json'
        }).done(function (data) {
            var items = (data && data.items) ? data.items : [];
            var match = pick(items);

            if (match) {
                callback(match);
                return;
            }

            // Fallback: ambil seluruh cabang lalu cocokkan nama
            $.ajax({
                type: 'POST',
                url: HOST_URL + 'api/globalmodule/list_branchjob',
                data: {
                    _search_: '',
                    _page_: 1,
                    _perpage_: 100,
                    _draw_: true,
                    _start_: 1
                },
                dataType: 'json'
            }).done(function (allData) {
                var allItems = (allData && allData.items) ? allData.items : [];
                callback(pick(allItems));
            }).fail(function () {
                callback(null);
            });
        }).fail(function () {
            callback(null);
        });
    }

    function findBranchFromSession(branchId, branchName, callback) {
        if (branchId !== '') {
            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_branchjob',
                data: { var: branchId },
                dataType: 'json'
            }).done(function (data) {
                var items = (data && data.items) ? data.items : [];

                if (items.length > 0) {
                    callback(items[0]);
                    return;
                }

                findBranchByName(branchName, callback);
            }).fail(function () {
                findBranchByName(branchName, callback);
            });
            return;
        }

        findBranchByName(branchName, callback);
    }

    function applyInitialBranch(item, canChoose, fireChange) {
        var $cabang = $('#cabang');

        if (!$cabang.length || !item) {
            return;
        }

        var branchId = (item.id || item.idbranch || '').toString().trim();
        var branchName = (item.nmbranch || item.text || '').toString().trim();

        if (branchId === '') {
            return;
        }

        // Jangan biarkan option tanpa label bila nama cabang tidak ditemukan.
        if (branchName === '') {
            branchName = branchId;
        }

        var optionExists = $cabang.find('option').filter(function () {
            return ($(this).val() || '').toString() === branchId;
        }).length > 0;

        if (canChoose) {
            // PT JATIM TAMAN STEEL: tetap default ke cabang login,
            // tetapi user boleh mencari / memilih cabang lain.
            if (!optionExists) {
                $cabang.append(new Option(branchName, branchId, true, true));
            } else {
                $cabang.val(branchId);
            }

            $cabang.prop('disabled', false);
        } else {
            // User lain: kunci ke cabang login.
            $cabang.empty();
            $cabang.append(new Option(branchName, branchId, true, true));
            $cabang.prop('disabled', true);
        }

        if (fireChange === false) {
            // Update tampilan Select2 saja. Handler change modul tidak dipanggil
            // agar nomor dokumen draft tidak digenerate ulang.
            $cabang.trigger('change.select2');
        } else {
            // Catatan: Select2 4.0.13 tidak menyediakan method disable/enable,
            // cukup gunakan prop('disabled') agar container ikut ter-update.
            $cabang.trigger('change');
        }

        // Select2 tetap menampilkan tombol clear (allowClear: true) walau
        // elemen sedang disabled. Klik-nya sudah diabaikan plugin, tetapi
        // tombolnya membingungkan user, jadi sembunyikan saat dikunci.
        if ($cabang.prop('disabled')) {
            $cabang
                .next('.select2-container')
                .find('.select2-selection__clear')
                .remove();
        }
    }

    $(function() {
        $("#example1").dataTable();
        $("#example2").dataTable();
        $("#example4").dataTable();
        //datemask
        //$("#datemaskinput").inputmask("dd/mm/yyyy", {"placeholder": "dd/mm/yyyy"});
        //$("#datemaskinput").daterangepicker();
        //Date picker
        var dtldata = <?= json_encode($dtldata ?? null) ?>;

        if (dtldata && dtldata.docno && dtldata.docno.trim() !== '') {
            $('#docno').val(dtldata.docno.trim()).prop('readonly', true);
        }

        /* AUTOFILL INPUT AWAL CABANG / JOB (SESSION USER LOGIN) */
        var typeformPage = <?= json_encode($typeform ?? '') ?>;
        var hasDraftPage = dtldata && dtldata.docno && dtldata.docno.toString().trim() !== '';

        if (typeformPage === 'INPUT' && !hasDraftPage) {
            var $cabangInput = $('#cabang');
            var sessionBranchId = ($cabangInput.attr('data-session-branch-id') || '').toString().trim();
            var sessionBranchName = ($cabangInput.attr('data-session-branch-name') || '').toString().trim();
            var canChooseBranch = ($cabangInput.attr('data-can-choose-branch') || '0').toString() === '1';

            findBranchFromSession(sessionBranchId, sessionBranchName, function (item) {
                if (item) {
                    // true = trigger change agar prefix/infix/suffix & tanggal
                    // dokumen ikut ter-generate oleh handler modul.
                    applyInitialBranch(item, canChooseBranch, true);
                }
            });
        }


        /* ==========================================================
         * BATAS TANGGAL TRANSFER (I.Q.A.2)
         * - Posisi edit: tanggal TETAP boleh diubah
         * - Hanya di periode BULAN tanggal login (session logindate)
         * - Tidak boleh melebihi tanggal login
         * - Tidak boleh masuk periode yang sudah TUTUP (closing bulan)
         * ========================================================== */
        var tlLoginDateRaw  = <?= json_encode($tlLogindate ?? '') ?>;
        var tlClosingEndRaw = <?= json_encode($tlClosingEnd ?? '') ?>;
        var tlPeriodeTutup  = <?= !empty($tlPeriodeTutup) ? 'true' : 'false' ?>;

        function tlDateMoment(value) {
            value = $.trim((value || '').toString());

            if (value === '') { return null; }

            var formats = ['DD-MM-YYYY', 'YYYY-MM-DD', 'DD/MM/YYYY'];

            for (var i = 0; i < formats.length; i++) {
                var d = moment(value, formats[i], true);
                if (d.isValid()) { return d; }
            }

            return null;
        }

        window.tlDocdateBounds = function () {
            var login    = tlDateMoment(tlLoginDateRaw);         // tanggal login
            var maxDate  = login ? login.clone() : null;         // tidak boleh > tanggal login
            var minDate  = login ? login.clone().startOf('month') : null; // hanya bulan login
            var closeEnd = tlDateMoment(tlClosingEndRaw);        // akhir periode tutup

            if (closeEnd) {
                var afterClose = closeEnd.clone().add(1, 'day');

                if (!minDate || afterClose.isAfter(minDate, 'day')) {
                    minDate = afterClose;
                }
            }

            if (minDate && maxDate && minDate.isAfter(maxDate, 'day')) {
                minDate = maxDate.clone();
            }

            return { min: minDate, max: maxDate };
        };

        window.tlDocdateEditable = function () {
            return !tlPeriodeTutup && tlDateMoment(tlLoginDateRaw) !== null;
        };

        window.tlDocdateAllowed = function (value) {
            if (!window.tlDocdateEditable()) { return false; }

            var d = tlDateMoment(value);

            if (!d) { return false; }

            var b = window.tlDocdateBounds();

            if (b.max && d.isAfter(b.max, 'day')) { return false; }
            if (b.min && d.isBefore(b.min, 'day')) { return false; }

            return true;
        };

        window.tlDocdateRuleText = function () {
            var b = window.tlDocdateBounds();
            var info = [];

            if (b.max) {
                info.push('hanya bulan ' + b.max.format('MM-YYYY')
                    + ', maksimal ' + b.max.format('DD-MM-YYYY') + ' (tanggal login)');
            }
            if (b.min) { info.push('minimal ' + b.min.format('DD-MM-YYYY')); }

            return info.join(', ');
        };

        window.tlApplyDocdateBounds = function () {
            var $el = $('#docdate');

            if (!$el.length) { return; }

            if (!window.tlDocdateEditable()) {
                $el.prop('disabled', true);
                return;
            }

            if ($el.prop('disabled')) { return; }

            var drp = $el.data('daterangepicker');
            var b = window.tlDocdateBounds();

            if (!drp) { return; }

            drp.minDate = b.min ? b.min.clone() : false;
            drp.maxDate = b.max ? b.max.clone() : false;
        };

        $('#docdate').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'DD-MM-YYYY' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#docdate').on('apply.daterangepicker', function(ev, picker) {
            var picked = picker.startDate.format('DD-MM-YYYY');

            if (!window.tlDocdateAllowed(picked)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Tanggal tidak diizinkan',
                    text: 'Tanggal transfer hanya boleh di periode bulan tanggal login, tidak boleh melebihi tanggal login / masuk periode TUTUP'
                        + (window.tlDocdateRuleText() !== '' ? ' (' + window.tlDocdateRuleText() + ')' : '') + '.'
                });

                $(this).val($(this).data('tl-last-valid') || '');
                return;
            }

            $(this).data('tl-last-valid', picked);
            $(this).val(picked);
            // jika butuh validasi bootstrapValidator:
            // $('#formInputTransfers').bootstrapValidator('updateStatus', 'docdate', 'NOT_VALIDATED').bootstrapValidator('validateField', 'docdate');
        });
        $('#docdate').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });

        /* input manual: kembalikan ke tanggal valid terakhir bila di luar batas */
        $('#docdate').on('blur', function() {
            var val = $.trim($(this).val() || '');

            if (val === '') { return; }

            if (!tlDateMoment(val)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Format tanggal salah',
                    text: 'Gunakan format DD-MM-YYYY.'
                });

                $(this).val($(this).data('tl-last-valid') || '');
                return;
            }

            if (!window.tlDocdateAllowed(val)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Tanggal tidak diizinkan',
                    text: 'Tanggal transfer hanya boleh di periode bulan tanggal login, tidak boleh melebihi tanggal login / masuk periode TUTUP'
                        + (window.tlDocdateRuleText() !== '' ? ' (' + window.tlDocdateRuleText() + ')' : '') + '.'
                });

                $(this).val($(this).data('tl-last-valid') || '');
                return;
            }

            $(this).data('tl-last-valid', val);
        });

        window.tlApplyDocdateBounds();

        var tlInitialDocdate = $.trim($('#docdate').val() || '');

        if (tlInitialDocdate !== '' && window.tlDocdateAllowed(tlInitialDocdate)) {
            $('#docdate').data('tl-last-valid', tlInitialDocdate);
        }



        $('#estpakai').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'DD-MM-YYYY' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#estpakai').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY'));
            // jika butuh validasi bootstrapValidator:
            // $('#formInputTransfers').bootstrapValidator('updateStatus', 'estpakai', 'NOT_VALIDATED').bootstrapValidator('validateField', 'estpakai');
        });
        $('#estpakai').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });


        
        $('#periodemulai').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: {
                format: 'DD-MM-YYYY'
            },
            cancelLabel: 'Clear',
        });
        $('#periodemulai').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY'));
        });

        $('#periodemulai').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });

        
        $('#periodeakhir').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: {
                format: 'DD-MM-YYYY'
            },
            cancelLabel: 'Clear',
        });
        $('#periodeakhir').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY'));
        });

        $('#periodeakhir').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });

        

    });

</script>
