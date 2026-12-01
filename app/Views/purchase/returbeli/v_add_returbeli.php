<?php
$returThemePath = FCPATH . 'assets/pagejs/purchase/lpb/lpb_theme.css';
$returThemeVer  = is_file($returThemePath) ? filemtime($returThemePath) : date('Ymd');
?>
<link rel="stylesheet" href="<?= base_url('assets/pagejs/purchase/lpb/lpb_theme.css') ?>?v=<?= $returThemeVer ?>">
<style>

    .section-block {
        background-color: #e8e8e8;
        border-left: 4px solid #007bff;
        /* border-bottom: 4px solid #007bff;  */
        padding: 20px;
        border-radius: 6px;
        margin-bottom: 30px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.04);
        transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1),
        box-shadow 0.4s ease,
        border-color 0.4s ease;

        transform: scale(1);
        will-change: transform;
    }

    .section-header {
        font-weight: bold;
        color: #007bff;
        margin-bottom: 20px;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
    }

    .section-header i {
        margin-right: 8px;
    }

    .section-block:hover {
        /* transform: scale(1.02); */
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        border-left-color: #0056b3;
        border-bottom-color: #0056b3;
    }

    .is-invalid {
        border-color: #dc3545;
    }
    .invalid-feedback {
        display: block;
        color: #dc3545;
        font-size: 0.875em;
    }

    .form-control:disabled, .form-control[readonly] {
        background-color: #dfdfdf;
        opacity: 1;
    }

    .section-divider {
        height: 1px;
        background: linear-gradient(
                to right,
                #007bff 0%,
                #cfe2ff 30%,
                #e8e8e8 100%
        );
        margin: 24px 0;
        border: none;
    }


    /* ===== Grid inline detail Retur Beli (tema & class sama dengan LPB) ===== */
    .corp-form-container .lpb-detail-footer {
        display: flex; justify-content: space-between; align-items: center;
        margin-top: 8px; font-size: 12.5px; color: #555;
    }
    .corp-form-container .lpb-detail-footer strong { color: #111; }
    .corp-form-container .lpb-detail-footer-right { color: #777; }
</style>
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
<?php
$isIT = isset($userinfo['rolename']) && trim($userinfo['rolename']) === 'IT';
$disabled = $isIT ? '' : 'disabled';

/* =====================================================
 * VALIDASI INPUT AWAL CABANG / JOB
 * Cabang mengikuti session user login (pola Add PO / Add LPB).
 * Hanya PT JATIM TAMAN STEEL yang boleh memilih bebas.
 * ===================================================== */
$sessionBranchId   = trim((string) session()->get('idbranchjob'));
$sessionBranchName = strtoupper(trim((string) session()->get('nmbranchjob')));

$sessionBranchKey = preg_replace('/[^A-Z0-9]/', '', $sessionBranchName);
$canChooseBranch  = $sessionBranchKey !== ''
        && strpos($sessionBranchKey, 'PTJATIMTAMANSTEEL') === 0;
?>
<div class="corp-form-container">
    <div class="row">
        <!-- left column -->
        <form action="<?= base_url('purchase/trans/finalEntryReturBeli') ?>" method="post" id="formPO">
            <div class="col-md-12">
                <!-- jquery validation -->
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Retur Pembelian</h3>
                    </div>
                    <!-- /.card-header -->
                    <!-- form start -->
                    <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Retur Pembelian
                            </div>
                            <div class="row">

                                <!-- LEFT COLUMN -->
                                <div class="col-md-3">

                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="form-group">
                                                <label for="cabang">Cabang / Job</label>
                                                <select name="cabang" id="cabang" class="form-control" required
                                                        data-session-branch-id="<?= esc($sessionBranchId) ?>"
                                                        data-session-branch-name="<?= esc($sessionBranchName) ?>"
                                                        data-can-choose-branch="<?= $canChooseBranch ? '1' : '0' ?>"
                                                        data-draft-cabang="<?= esc(trim((string) ($dtldata['cabang'] ?? ''))) ?>"></select>
                                            </div>
                                        </div>


                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label>No. Jurnal Penerimaan Pembelian</label>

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
                                        <input type="hidden" name="docno" class="form-control col-sm-12" id="docno" maxlength="20"     value="<?= isset($dtldata['docno']) ? esc(trim($dtldata['docno'])) : '' ?>" style="text-transform: uppercase;" readonly>

                                    </div>

                                </div>

                                <!-- RIGHT COLUMN -->
                                <div class="col-md-2">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="docdate">Tanggal</label>
                                                <input type="text"
                                                       name="docdate"
                                                       id="docdate"
                                                       class="form-control"
                                                       placeholder="Tanggal">
                                            </div>
                                        </div>
                                    </div>
                                    <!-- <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="senddate">Tanggal Pengiriman</label>
                                                <input type="text"
                                                    name="senddate"
                                                    id="senddate"
                                                    class="form-control"
                                                    placeholder="Tanggal Pengiriman">
                                            </div>
                                        </div>
                                    </div> -->
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="jthtempo">Jatuh Tempo</label>
                                                <div class="input-group">
                                                    <input type="text"
                                                           name="jthtempo"
                                                           id="jthtempo"
                                                           class="form-control ratakanan jtsseparator"
                                                           placeholder="0.00">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">hari</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="kdsupplier">Supplier</label>
                                                <select name="kdsupplier" id="kdsupplier" class="form-control select2" required></select>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="alamatsupplier">Alamat Supplier</label>
                                                <textarea name="alamatsupplier"
                                                          id="alamatsupplier"
                                                          class="form-control"
                                                          rows="2"
                                                          placeholder="Alamat Supplier"
                                                          style="text-transform:uppercase;"></textarea>
                                            </div>
                                        </div>
                                        <!-- <div class="col-md-6" style="margin-top: -20px;">
                                            <div class="form-group">
                                                <label for="biayavol">Biaya/Vol</label>
                                                <input name="biayavol"
                                                    id="biayavol"
                                                    class="form-control jtsseparator ratakanan"
                                                    type="text"
                                                    placeholder="Biaya/Vol"
                                                    style="text-transform:uppercase;">
                                            </div>
                                        </div>
                                        <div class="col-md-6" style="margin-top: -20px;">
                                            <div class="form-group">
                                                <label for="biayavol2">Biaya2/Vol</label>
                                                <input name="biayavol2"
                                                    id="biayavol2"
                                                    class="form-control jtsseparator ratakanan"
                                                    type="text"
                                                    placeholder="Biaya2/Vol"
                                                    style="text-transform:uppercase;">
                                            </div>
                                        </div> -->
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="row">
                                        <div class="row align-items-end">
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="currcode" class="form-label">Mata Uang</label>
                                                    <select name="currcode"
                                                            id="currcode"
                                                            class="form-select select2"
                                                            disabled
                                                            required>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-8">
                                                <div class="mb-3">
                                                    <label for="kurs" class="form-label">Nilai Tukar</label>
                                                    <input type="text"
                                                           name="kurs"
                                                           id="kurs"
                                                           readonly
                                                           class="form-control ratakanan jtsseparator"
                                                           placeholder="Nilai tukar akan muncul disini"
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                        <!-- <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="alamatkirim">Alamat Kirim</label>
                                                <textarea name="alamatkirim"
                                                    id="alamatkirim"
                                                    class="form-control"
                                                    rows="2"
                                                    placeholder="Alamat Kirim"
                                                    style="text-transform:uppercase;"></textarea>
                                            </div>
                                        </div> -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="idtax">Pajak</label>
                                                <select name="idtax" id="idtax" disabled class="form-control select2" required></select>
                                            </div>
                                        </div>
                                        <div class="col-md-3" style="margin-top: 30px;">
                                            <div class="form-group">
                                                <!-- Radio untuk Interngroup -->
                                                <div class="form-check">
                                                    <input class="form-check-input"
                                                           type="checkbox"
                                                           name="isinclusive"
                                                           id="isinclusive"
                                                           disabled
                                                            <?= isset($data['isinclusive']) && $data['isinclusive'] === 'YES' ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="isinclusive">
                                                        Inclusive
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- <div class="col-md-6" >
                                            <div class="form-group">
                                                <label for="nofaktur">No. Faktur</label>
                                                <input name="nofaktur"
                                                    id="nofaktur"
                                                    class="form-control"
                                                    type="text"
                                                    maxlength="30"
                                                    placeholder="No. Faktur"
                                                    style="text-transform:uppercase;">
                                            </div>
                                        </div>
                                        <div class="col-md-6" >
                                            <div class="form-group">
                                                <label for="nosj">No. SJ</label>
                                                <input name="nosj"
                                                    id="nosj"
                                                    class="form-control"
                                                    type="text"
                                                    maxlength="30"
                                                    placeholder="No. SJ"
                                                    style="text-transform:uppercase;">
                                            </div>
                                        </div> -->

                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>
                </div>

                <div class="card mt-3 card-primary">
                    <div class="card-header clearfix">
                        <h3 class="card-title">
                            Detail LPB & Barang
                        </h3>

                        <div class="float-right header-actions d-flex align-items-center gap-2">
                            <button type="button"
                                    class="btn btn-success btn-lg action-btn"
                                    id="btnReturDetailAdd"
                                    data-bs-toggle="tooltip"
                                    title="Input Data (Ctrl + Q)">
                                <i class="fa fa-plus"></i>
                            </button>

                            <button type="button"
                                    class="btn btn-danger btn-lg action-btn"
                                    id="btnReturDetailDelete"
                                    data-bs-toggle="tooltip"
                                    title="Hapus Data (Ctrl + D)">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="lpb-grid-toolbar">
                                    <label class="mr-2 mb-0">Search:</label>
                                    <input type="text" id="lpbGridSearch" class="form-control form-control-sm" style="width:280px;" placeholder="Cari LPB / barang / gudang..." autocomplete="off">
                                    <span class="ml-3"><i class="fa fa-list-ol"></i> Total: <strong id="lpbDetailTotalRow">0</strong> baris</span>
                                </div>
                                <div class="lpb-detail-scroll">
                                    <table id="lpbGrid" class="table table-bordered table-striped">
                                        <thead>
                                        <tr>
                                            <th style="width:34px;"><input type="checkbox" id="checkAll"></th>
                                            <th class="lpb-sortable" data-key="docnolpb" style="min-width:180px;">LPB</th>
                                            <th class="lpb-sortable" data-key="idbarang" style="min-width:190px;">ID Barang</th>
                                            <th class="lpb-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                            <th class="lpb-sortable" data-key="capexno" style="min-width:130px;">No. Capex</th>
                                            <th class="lpb-sortable" data-key="idgudang" style="min-width:120px;">Gudang</th>
                                            <th class="lpb-sortable" data-key="idspec" style="min-width:120px;">Spec</th>
                                            <th class="lpb-sortable text-center" data-key="unit" style="min-width:80px;">Satuan</th>
                                            <th class="lpb-sortable text-end" data-key="qty" style="min-width:100px;">Qty</th>
                                            <th class="lpb-sortable text-end" data-key="harga" style="min-width:120px;">Harga</th>
                                            <th class="lpb-sortable text-end" data-key="multidisc" style="min-width:100px;">Multi Disc</th>
                                            <th class="lpb-sortable text-end" data-key="nilai" style="min-width:120px;">Nilai</th>
                                            <th class="lpb-sortable" data-key="descriptionpo" style="min-width:170px;">Keterangan PO</th>
                                            <th style="width:90px;">Aksi</th>
                                        </tr>
                                        </thead>
                                        <tbody id="lpbGridBody">
                                        </tbody>
                                        <tfoot>
                                        <tr>
                                            <td colspan="8" class="text-end">GRAND TOTAL :</td>
                                            <td class="text-end" id="totalQty">0.0000</td>
                                            <td></td>
                                            <td></td>
                                            <td class="text-end" id="totalNilai">0.0000</td>
                                            <td colspan="2"></td>
                                        </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                <div class="lpb-detail-footer">
                                    <div class="lpb-detail-footer-left">
                                        <i class="fa fa-list-ol"></i>
                                        Total detail terinput:
                                        <strong id="lpbDetailTotalRowFooter">0</strong> baris
                                    </div>
                                    <div class="lpb-detail-footer-right" id="lpbDetailFilterInfo"></div>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="keterangan">Keterangan</label>
                                    <textarea name="keterangan"
                                              id="keterangan"
                                              class="form-control"
                                              rows="4"
                                              placeholder="Keterangan"
                                              style="text-transform:uppercase;"></textarea>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-12 ">
                                        <div class="col-md-4" style="float: right;">
                                            <div class="form-group mb-2">
                                                <div class="row">
                                                    <div class="col-md-6 text-end">
                                                        <label for="dpp" class="mt-2">DPP</label>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <input type="text"
                                                               name="dpp"
                                                               id="dpp"
                                                               class="form-control jtsseparator ratakanan"
                                                               readonly>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-12 ">
                                        <div class="col-md-4" style="float: right;">
                                            <div class="form-group mb-2">
                                                <div class="row">
                                                    <div class="col-md-6 text-end">
                                                        <label for="jumlahpajak" class="mt-2">Jumlah Pajak</label>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <input type="text"
                                                               name="jumlahpajak"
                                                               id="jumlahpajak"
                                                               class="form-control jtsseparator ratakanan"
                                                               readonly>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-12 ">
                                        <div class="col-md-4" style="float: right;">
                                            <div class="form-group mb-3">
                                                <div class="row">
                                                    <div class="col-md-6 text-end">
                                                        <label for="total" class="mt-2">Total</label>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <input type="text"
                                                               name="total"
                                                               id="total"
                                                               style="font-weight: bold;"
                                                               class="form-control jtsseparator ratakanan"
                                                               readonly>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- <div class="col-md-12">
                                        <div class="form-group text-end">
                                            <button type="button" class="btn btn-lg btn-primary text-white" title="Down Payment">
                                                <i class="fa fa-money"></i>
                                            </button>
                                        </div>
                                    </div> -->
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="complain">Complain</label>
                                    <input name="complain"
                                           id="complain"
                                           class="form-control"
                                           placeholder="Complain"
                                           style="text-transform:uppercase;">
                                </div>
                            </div>
                        </div>
                        <hr>

                    </div>
                    <div class="card-footer bg-light">
                        <!-- <a href="<?= base_url('purchase/trans/returbeli') ?>"
                        class="btn btn-default btn-lg">
                        <i class="fa fa-arrow-left mr-2"></i>
                        Kembali
                    </a> -->
                        <a href="<?= base_url('purchase/trans/clearEntryReturBeli') ?>"
                           onclick="return confirm('Are you sure clear this entry?')"
                           class="btn btn-default float-left">
                            <i class="fa fa-arrow-left"></i>
                            Back
                        </a>
                        <?php if ($typeform != 'DETAIL' && $dtldata != null): ?>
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
</div><!-- /.corp-form-container -->







<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/returbeli.js') ?>"></script>
<?php
$retur_grid_js_path = ROOTPATH . 'assets/pagejs/purchase/returbeli/returbeli_add_grid.js';
$retur_grid_js_ver  = is_file($retur_grid_js_path) ? filemtime($retur_grid_js_path) : date('Ymd');
?>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/returbeli/returbeli_add_grid.js') ?>?v=<?= $retur_grid_js_ver ?>"></script>
<?php
$retur_branch_js_path = FCPATH . 'assets/pagejs/purchase/purchase_branch_autofill.js';
$retur_branch_js_ver  = is_file($retur_branch_js_path) ? filemtime($retur_branch_js_path) : date('Ymd');
?>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/purchase_branch_autofill.js') ?>?v=<?= $retur_branch_js_ver ?>"></script>
<script type="text/javascript">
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



        $('#senddate').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'DD-MM-YYYY' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#senddate').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY'));
            // jika butuh validasi bootstrapValidator:
            // $('#formInputTransfers').bootstrapValidator('updateStatus', 'senddate', 'NOT_VALIDATED').bootstrapValidator('validateField', 'senddate');
        });
        $('#senddate').on('cancel.daterangepicker', function(ev, picker) {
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