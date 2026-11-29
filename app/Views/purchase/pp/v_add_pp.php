<!-- =========================================================
     v_add_pp.php - Corporate Style
     Referensi tampilan : Master Item (master/item/v_input.php)
     Catatan : perubahan hanya pada font, warna, dan spacing.
========================================================== -->
<?php
    /* cache-buster : agar perubahan theme (tombol urutan ▲ / ▼) langsung terpakai */
    $pp_theme_path = ROOTPATH . 'assets/pagejs/purchase/pp/pp_theme.css';
    $pp_theme_ver  = is_file($pp_theme_path) ? filemtime($pp_theme_path) : date('Ymd');
?>
<link rel="stylesheet" href="<?= base_url('assets/pagejs/purchase/pp/pp_theme.css') ?>?v=<?= $pp_theme_ver ?>">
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
    <?php if (session()->getFlashdata('error')) : ?>

        <div class="alert alert-danger">

            <?= session()->getFlashdata('error') ?>

        </div>

    <?php endif; ?>
    <?php
    $isIT = isset($userinfo['rolename']) && trim($userinfo['rolename']) === 'IT';
    $disabled = $isIT ? '' : 'disabled';

    /* =====================================================
     * VALIDASI INPUT AWAL CABANG / JOB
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
        <form action="<?= base_url('purchase/trans/finalEntryPP') ?>" method="post" id="formPP">
            <div class="col-md-12">
                <!-- jquery validation -->
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa fa-address-card"></i> <?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Permintaan Pembelian</h3>
                    </div>
                    <!-- /.card-header -->
                    <!-- form start -->
                    <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Permintaan Pembelian
                            </div>
                            <div class="row">
                                <div class="row col-md-6">
                                    <!-- CABANG / JOB -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="cabang">Cabang / Job <span style="color: red;">*</span></label>
                                            <select name="cabang" id="cabang" class="form-control" required
                                                    data-session-branch-id="<?= esc($sessionBranchId) ?>"
                                                    data-session-branch-name="<?= esc($sessionBranchName) ?>"
                                                    data-can-choose-branch="<?= $canChooseBranch ? '1' : '0' ?>"></select>
                                        </div>
                                    </div>

                                    <!-- PEMOHON (dipindah ke atas) -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="pemohon">Pemohon <span style="color: red;">*</span></label>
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
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>No. Jurnal <span style="color: red;">*</span></label>

                                            <div class="d-flex">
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
                                    </div>


                                </div>
                                <div class="row col-md-6">
                                    <!-- TANGGAL -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="docdate">Tanggal <span style="color: red;">*</span></label>
                                            <input type="text"
                                                   name="docdate"
                                                   id="docdate"
                                                   class="form-control"
                                                   placeholder="Tanggal">
                                        </div>
                                    </div>

                                    <!-- ESTIMASI PAKAI -->
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="estpakai">Estimasi Tanggal Pakai <span style="color: red;">*</span></label>
                                            <input type="text"
                                                   name="estpakai"
                                                   id="estpakai"
                                                   class="form-control"
                                                   placeholder="Estimasi Tanggal Pakai">
                                        </div>
                                    </div>

                                    <!-- KETERANGAN (lebih pendek & full width) -->
                                    <div class="col-md-12">
                                        <div class="form-group mb-0">
                                            <label for="keterangan">Keterangan PP <span style="color: red;">*</span></label>
                                            <textarea name="keterangan"
                                                      id="keterangan"
                                                      class="form-control"
                                                      rows="3"
                                                      placeholder="Catatan / Informasi..."
                                                      style="text-transform:uppercase;"></textarea>
                                        </div>
                                    </div>
                                    <input type="hidden" name="docno" class="form-control col-sm-12" id="docno" maxlength="20" value="<?= isset($dtldata['docno']) ? esc(trim($dtldata['docno'])) : '' ?>" style="text-transform: uppercase;" readonly>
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
                            <button type="button"
                                    class="btn btn-success btn-lg action-btn"
                                    id="btnPPDetailInput"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    title="Input Data (Ctrl + Q)">
                                <i class="fa fa-plus"></i>
                            </button>

                            <button type="button"
                                    class="btn btn-danger btn-lg action-btn"
                                    id="btnPPDetailDelete"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    title="Hapus Data (Ctrl + D)">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="pp-grid-toolbar">
                            <span class="pp-dt-move">
                                <button type="button"
                                        class="pp-dt-btn pp-dt-btn-up"
                                        id="btnPPMoveUp"
                                        title="Naikkan urutan baris terpilih (centang 1 baris)">
                                    <i class="fa fa-arrow-up"></i>
                                </button>
                                <button type="button"
                                        class="pp-dt-btn pp-dt-btn-down"
                                        id="btnPPMoveDown"
                                        title="Turunkan urutan baris terpilih (centang 1 baris)">
                                    <i class="fa fa-arrow-down"></i>
                                </button>
                            </span>
                            <label class="mr-2 mb-0">Search:</label>
                            <input type="text"
                                   id="ppGridSearch"
                                   class="form-control form-control-sm"
                                   style="width:280px;"
                                   placeholder="Cari barang / spesifikasi / capex / keterangan..."
                                   autocomplete="off">

                            <span class="ml-3">
                                <i class="fa fa-list-ol"></i> Total:
                                <strong id="ppDetailTotalRow">0</strong> baris
                            </span>
                        </div>

                        <div class="pp-detail-scroll">
                            <table id="ppGrid" class="table table-bordered table-striped">
                                <thead>
                                <tr>
                                    <th style="width:34px;"><input type="checkbox" id="checkAll"></th>
                                    <th class="pp-sortable" data-key="idbarang" style="min-width:220px;">ID Barang</th>
                                    <th class="pp-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                    <th class="pp-sortable" data-key="batch" style="min-width:190px;">Batch / Spec</th>
                                    <th class="pp-sortable" data-key="capexno" style="min-width:150px;">No. Capex</th>
                                    <th class="pp-sortable" data-key="unit" style="min-width:90px;">Satuan</th>
                                    <th class="pp-sortable text-end" data-key="qty" style="min-width:110px;">Qty</th>
                                    <th class="text-end" style="min-width:110px;">Stok</th>
                                    <th class="pp-sortable" data-key="description" style="min-width:200px;">Keterangan</th>
                                    <th style="width:90px;">Aksi</th>
                                </tr>
                                </thead>
                                <tbody id="ppGridBody">
                                </tbody>
                                <tfoot>
                                <tr>
                                    <td colspan="6" class="text-right">GRAND TOTAL :</td>
                                    <td class="text-end" id="totalQty">0.0000</td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <!-- <a href="<?= base_url('purchase/trans/pp') ?>"
                        class="btn btn-default btn-lg">
                        <i class="fa fa-arrow-left mr-2"></i>
                        Kembali
                    </a> -->
                        <a href="<?= base_url('purchase/trans/clearEntryPP') ?>"
                           onclick="return confirm('Are you sure clear this entry?')"
                           class="btn btn-default float-left">
                            <i class="fa fa-arrow-left"></i>
                            Back
                        </a>
                        <?php if ($typeform != 'DETAIL'): ?>
                            <button type="submit"
                                    onclick="return confirm('Finish Entry?')"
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




        <!-- ============================================= -->
<!-- MODAL NEW BATCH / SPEC -->
    <!-- ============================================= -->

    <div
            class="modal fade"
            id="modalNewSpec"
            tabindex="-1"
            aria-labelledby="modalNewSpecLabel"
            aria-hidden="true"
    >

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <!-- HEADER -->
                <div class="modal-header bg-primary text-white">

                    <h5
                            class="modal-title"
                            id="modalNewSpecLabel"
                    >
                        New Batch / Specification
                    </h5>

                    <button
                            type="button"
                            class="btn-close btn-close-white"
                            data-bs-dismiss="modal"
                            aria-label="Close"
                    ></button>

                </div>


                <!-- BODY -->
                <div class="modal-body">

                    <div class="mb-3">

                        <label
                                for="newbatch"
                                class="form-label"
                        >
                            Batch / Specification
                        </label>

                        <input
                                type="text"
                                class="form-control"
                                id="newbatch"
                                name="newbatch"
                                autocomplete="off"
                                style="text-transform: uppercase;"
                        >

                    </div>

                </div>


                <!-- FOOTER -->
                <div class="modal-footer">

                    <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>


                    <button
                            type="button"
                            class="btn btn-primary"
                            onclick="ppGridSaveNewSpec()"
                    >
                        <i class="fa fa-save"></i>
                        Process
                    </button>

                </div>

            </div>

        </div>

    </div>


</div>
<!-- /.corp-form-container -->

<?php
    /* cache-buster : memastikan browser selalu memakai pp.js versi terbaru
       (shortcut Ctrl+Q / Ctrl+E / Ctrl+D / Ctrl+Alt+S, guard Ctrl+W,
       dan info grid detail). */
    $pp_js_path = ROOTPATH . 'assets/pagejs/purchase/pp.js';
    $pp_js_ver  = is_file($pp_js_path) ? filemtime($pp_js_path) : date('Ymd');
?>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/pp.js') ?>?v=<?= $pp_js_ver ?>"></script>
<?php
    $pp_grid_js_rel = 'assets/pagejs/purchase/pp/pp_add_grid.js';
    $pp_grid_js_abs = ROOTPATH . $pp_grid_js_rel;
    $pp_grid_js_ver = is_file($pp_grid_js_abs) ? filemtime($pp_grid_js_abs) : date('Ymd');
?>
<script type="application/javascript" src="<?= base_url($pp_grid_js_rel) ?>?v=<?= $pp_grid_js_ver ?>"></script>
<script type="text/javascript">
    /* ==========================================================
     * VALIDASI INPUT AWAL CABANG / JOB (KHUSUS ADDPP)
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

    function applyInitialBranch(item, canChoose) {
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

        // Catatan: Select2 4.0.13 tidak menyediakan method disable/enable,
        // cukup gunakan prop('disabled') agar container ikut ter-update.
        $cabang.trigger('change');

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
            var draftDocno = dtldata.docno.toString().trim();

            $('#docno').val(draftDocno).prop('readonly', true);

            // Nomor PP draft sudah final. Seeder prefix / infix / suffix diambil
            // dari docno header karena savePPDetail() menyusun docno dari ketiga
            // field tersebut (bukan dari #docno). Tanpa seed, nomor PP bisa kosong
            // atau berubah sehingga detail tidak masuk ke header PP yang sudah ada.
            var draftDocnoParts = draftDocno.split('/');

            if (draftDocnoParts.length === 3) {
                $('#prefix').val(draftDocnoParts[0].trim());
                $('#infix').val(draftDocnoParts[1].trim());
                $('#suffix').val(draftDocnoParts[2].trim());
            }

            // Penanda untuk pp.js: nomor PP jangan digenerate ulang.
            window.ppDraftDocno = draftDocno;

            // Nomor PP draft sudah final, jadi ketiga bagian nomor dikunci
            // agar docno yang dikirim savePPDetail() tetap sama dengan header.
            $('#prefix').prop('readonly', true);
            $('#infix').prop('readonly', true);
            $('#suffix').prop('readonly', true);
        }

        /* VALIDASI INPUT AWAL CABANG / JOB */
        var hasDraftPP = dtldata && dtldata.docno && dtldata.docno.toString().trim() !== '';
        var draftCabang = hasDraftPP ? (dtldata.cabang || '').toString().trim() : '';

        var $cabangInput = $('#cabang');
        var sessionBranchId = ($cabangInput.attr('data-session-branch-id') || '').toString().trim();
        var sessionBranchName = ($cabangInput.attr('data-session-branch-name') || '').toString().trim();
        var canChooseBranch = ($cabangInput.attr('data-can-choose-branch') || '0').toString() === '1';

        // Dokumen draft: cabang header sudah tersimpan, jadi ikuti data header.
        var initialBranchId = draftCabang !== '' ? draftCabang : sessionBranchId;
        var initialBranchName = draftCabang !== '' ? '' : sessionBranchName;

        // Draft selalu dikunci agar cabang header tidak berubah diam-diam.
        var lockBranch = !canChooseBranch || hasDraftPP;

        findBranchFromSession(initialBranchId, initialBranchName, function (item) {
            if (!item) {
                if (!lockBranch) {
                    return;
                }

                if (initialBranchId !== '') {
                    // Fallback: tetap kunci memakai data yang tersedia
                    // agar user tidak terhambat bila lookup nama gagal.
                    item = {
                        id: initialBranchId,
                        nmbranch: initialBranchName || initialBranchId
                    };
                } else {
                    Swal.fire({
                        title: 'Peringatan',
                        text: 'Cabang / Job user login tidak ditemukan. Silakan hubungi IT.',
                        icon: 'warning',
                        confirmButtonText: 'OK'
                    });

                    return;
                }
            }

            applyInitialBranch(item, !lockBranch);
        });


        // DOC DATE = hari ini
        let today = moment();

        // EST PAKAI = +7 hari
        let nextWeek = moment().add(7, 'days');

        $('#docdate').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            startDate: today,
            locale: { format: 'DD-MM-YYYY' },
            cancelLabel: 'Clear'
        });

        // set default value ke input
        $('#docdate').val(today.format('DD-MM-YYYY'));

        $('#docdate').on('apply.daterangepicker', function(ev, picker) {
            const dateStr = picker.startDate.format('DD-MM-YYYY');
            $(this).val(dateStr);

            // Update estpakai berdasarkan docdate baru
            const prefix = $('#prefix').val() || 'JI';
            setupEstpakai(prefix);
        });

        $('#docdate').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });



        // $('#estpakai').daterangepicker({
        //     autoUpdateInput: false,
        //     singleDatePicker: true,
        //     showDropdowns: true,
        //     startDate: nextWeek,
        //     locale: { format: 'DD-MM-YYYY' },
        //     cancelLabel: 'Clear'
        // });

        // // set default value ke input
        // $('#estpakai').val(nextWeek.format('DD-MM-YYYY'));

        // $('#estpakai').on('apply.daterangepicker', function(ev, picker) {
        //     $(this).val(picker.startDate.format('DD-MM-YYYY'));
        // });

        // $('#estpakai').on('cancel.daterangepicker', function(ev, picker) {
        //     $(this).val('');
        // });

        // Contoh penggunaan dengan prefix
        // Panggil ketika prefix berubah atau saat load
        $(document).ready(function() {
            // Misal dapat prefix dari input lain
            const prefix = $('#prefix').val() || 'JI'; // contoh

            // Setup berdasarkan prefix
            setupEstpakai(prefix);

            // Event listener untuk perubahan prefix
            $('#prefix').on('change', function() {
                const newPrefix = $(this).val();
                setupEstpakai(newPrefix);
            });

            // Tambahan: tombol untuk menampilkan opsi pilihan
            $('#btnShowOptions').on('click', function() {
                const prefix = $('#prefix').val() || 'JI';
                showDateOptions(prefix);
            });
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