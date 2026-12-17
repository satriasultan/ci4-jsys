<!-- =========================================================
     v_add_pmk_brg.php - Corporate Style
     Referensi tampilan : purchase/po/v_add_po.php
     Catatan : perubahan hanya pada font, warna, spacing, dan
               kerapian layout. Nama field, id, dan fungsi
               JavaScript tidak diubah.
========================================================== -->
<?php
$pmkThemeRel = 'assets/pagejs/persediaan/pmk_brng/pmk_brng_theme.css';
$pmkThemeAbs = (defined('FCPATH') ? FCPATH : '') . $pmkThemeRel;
$pmkThemeVer = is_file($pmkThemeAbs) ? filemtime($pmkThemeAbs) : date('YmdHis');
?>
<link rel="stylesheet" href="<?= base_url($pmkThemeRel) ?>?v=<?= $pmkThemeVer ?>">

<style>
    /* Kolom Harga & Nilai TIDAK ditampilkan pada input Pemakaian Barang.
       Harga diambil otomatis dari average cost per item (barang + batch +
       satuan s.d. tanggal dokumen) di server. Elemen input tetap berada di
       DOM (display:none) agar perhitungan Qty x Harga, total, dan payload
       simpan baris tetap berjalan seperti biasa. */
    #pmkGrid .pmk-col-money {
        display: none !important;
    }
</style>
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

    <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa fa-exclamation-triangle"></i>
        <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php echo $message;?>
    <?php
    $isIT = isset($userinfo['rolename']) && trim($userinfo['rolename']) === 'IT';
    $disabled = $isIT ? '' : 'disabled';

    /* Sesi edit/koreksi dokumen: draft sudah punya nomor jurnal sehingga
       header hanya boleh diubah pada Keterangan dan Bagian / Cost Center. */
    $hasDraftHeader = isset($dtldata['docno']) && trim((string) $dtldata['docno']) !== '';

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
        <form action="<?= base_url('persediaan/trans/final_pmk_barang') ?>" method="post" id="formPemakaianBarang">
            <div class="col-md-12">
                <!-- jquery validation -->
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa fa-shopping-basket"></i> <?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Pemakaian Barang</h3>
                    </div>
                    <!-- /.card-header -->
                    <!-- form start -->
                    <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Pemakaian Barang
                            </div>
                            <?php if ($hasDraftHeader): ?>
                                <div style="margin-top:-10px;margin-bottom:14px;">
                                    <small class="text-muted">
                                        <i class="fa fa-info-circle"></i>
                                        Koreksi dokumen: hanya <b>Keterangan</b> dan
                                        <b>Bagian / Cost Center</b> yang dapat diubah.
                                    </small>
                                </div>
                            <?php endif; ?>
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


                                <!-- KOLOM 2 : TANGGAL & BAGIAN -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="docdate">Tanggal</label>
                                        <input type="text"
                                               name="docdate"
                                               id="docdate"
                                               class="form-control"
                                               placeholder="Tanggal">
                                    </div>

                                    <div class="form-group">
                                        <label for="idcostcenter">Bagian Costcenter</label>
                                        <select name="idcostcenter" id="idcostcenter" class="form-control" required></select>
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

                                <!-- KOLOM 3 : KETERANGAN -->
                                <div class="col-lg-6 col-md-12">
                                    <div class="form-group mb-0">
                                        <label for="keterangan">Keterangan</label>
                                        <textarea name="keterangan"
                                                  id="keterangan"
                                                  class="form-control"
                                                  rows="6"
                                                  placeholder="Catatan / Informasi..."
                                                  style="text-transform:uppercase;"></textarea>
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
                            <span class="pmk-selected-info" id="pmkSelectedInfo">0 dari 0 baris dipilih</span>

                            <button type="button"
                                    class="btn btn-success btn-lg action-btn"
                                    data-bs-toggle="tooltip"
                                    title="Input Data"
                                    id="btnAddDetail">
                                <i class="fa fa-plus"></i>
                            </button>


                            <button type="button"
                                    id="btnDeleteDetail"
                                    class="btn btn-danger btn-lg action-btn"
                                    data-bs-toggle="tooltip"
                                    title="Hapus Data">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="pmk-grid-toolbar">
                                    <span class="pmk-dt-move">
                                        <button type="button"
                                                class="pmk-dt-btn pmk-dt-btn-up"
                                                id="btnPmkMoveUp"
                                                title="Naikkan urutan baris terpilih (centang 1 baris)">
                                            <i class="fa fa-arrow-up"></i>
                                        </button>
                                        <button type="button"
                                                class="pmk-dt-btn pmk-dt-btn-down"
                                                id="btnPmkMoveDown"
                                                title="Turunkan urutan baris terpilih (centang 1 baris)">
                                            <i class="fa fa-arrow-down"></i>
                                        </button>
                                    </span>
                                    <label class="mr-2 mb-0">Search:</label>
                                    <input type="text"
                                           id="pmkGridSearch"
                                           class="form-control form-control-sm"
                                           style="width:260px;"
                                           placeholder="Cari gudang / barang / spec / keterangan..."
                                           autocomplete="off">
                                </div>
                                <div class="pmk-detail-scroll">
                                    <table id="pmkGrid" class="table table-bordered table-striped">
                                        <thead>
                                        <tr>
                                            <th class="pmk-col-no">
                                                <input type="checkbox" id="checkAll">
                                            </th>
                                            <th class="pmk-sortable" data-key="idlocation" style="min-width:110px;">Gudang</th>
                                            <th class="pmk-sortable" data-key="idbarang" style="min-width:150px;">ID Barang</th>
                                            <th class="pmk-sortable" data-key="nmbarang" style="min-width:180px;">Nama Barang</th>
                                            <th class="pmk-sortable" data-key="batch" style="min-width:150px;">Batch / Spec</th>
                                            <th class="pmk-sortable" data-key="unit" style="min-width:90px;">Satuan</th>
                                            <th class="pmk-sortable text-end" data-key="qty" style="min-width:100px;">Qty</th>
                                            <th class="pmk-sortable text-end pmk-col-money" data-key="val" style="min-width:120px;">Harga</th>
                                            <th class="pmk-sortable text-end pmk-col-money" data-key="valsum" style="min-width:140px;">Nilai</th>
                                            <th class="pmk-sortable text-end" data-key="stok" style="min-width:120px;">Stok Tersedia</th>
                                            <th class="pmk-sortable" data-key="description" style="min-width:220px;">Keterangan</th>
                                            <th class="pmk-col-aksi">Aksi</th>
                                        </tr>
                                        </thead>
                                        <tbody id="pmkGridBody">
                                        </tbody>
                                        <tfoot>
                                        <tr>
                                            <td colspan="6" class="text-right">GRAND TOTAL :</td>
                                            <td class="text-end" id="totalQty">0</td>
                                            <td class="pmk-col-money"></td>
                                            <td class="text-end pmk-col-money" id="totalNilai">0</td>
                                            <td colspan="3"></td>
                                        </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <a href="<?= base_url('persediaan/trans/pmk_brng') ?>"
                           class="btn btn-default float-left">
                            <i class="fa fa-arrow-left"></i> Back
                        </a>

                        <!-- Baris terpilih (checkbox) - hanya untuk hapus massal -->
                        <input type="hidden" name="pmkSelectedRows" id="pmkSelectedRows" value="">
                        <!-- Payload baris valid, dipakai untuk validasi stok di server -->
                        <input type="hidden" name="pmkFinalRows" id="pmkFinalRows" value="">

                        <?php if ($typeform != 'DETAIL'): ?>
                            <button type="button"
                                    id="btnFinalSimpanPmk"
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
</div>

<?php
/* Cache-busting JS grid inline (khusus halaman input PMK) */
$pmkBaseJsRel = 'assets/pagejs/persediaan/pmk_brng/pmk_brng.js';
$pmkBaseJsAbs = (defined('FCPATH') ? FCPATH : '') . $pmkBaseJsRel;
$pmkBaseJsVer = is_file($pmkBaseJsAbs) ? filemtime($pmkBaseJsAbs) : date('YmdHis');

$pmkAddJsRel = 'assets/pagejs/persediaan/pmk_brng/pmk_brng_add.js';
$pmkAddJsAbs = (defined('FCPATH') ? FCPATH : '') . $pmkAddJsRel;
$pmkAddJsVer = is_file($pmkAddJsAbs) ? filemtime($pmkAddJsAbs) : date('YmdHis');
?>
<script type="application/javascript" src="<?= base_url($pmkBaseJsRel) ?>?v=<?= $pmkBaseJsVer ?>"></script>
<script type="application/javascript" src="<?= base_url($pmkAddJsRel) ?>?v=<?= $pmkAddJsVer ?>"></script>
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


        $('#docdate').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'DD-MM-YYYY' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#docdate').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY'));
            // jika butuh validasi bootstrapValidator:
            // $('#formInputTransfers').bootstrapValidator('updateStatus', 'docdate', 'NOT_VALIDATED').bootstrapValidator('validateField', 'docdate');
        });
        $('#docdate').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });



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
