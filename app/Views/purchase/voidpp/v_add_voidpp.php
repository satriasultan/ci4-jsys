<link rel="stylesheet" href="<?= base_url('assets/pagejs/purchase/voidpp/voidpp_theme.css') ?>">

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
<?php
    $isIT = isset($userinfo['rolename']) && trim($userinfo['rolename']) === 'IT';
    $disabled = $isIT ? '' : 'disabled';

    /* =====================================================
     * AUTOFILL INPUT AWAL CABANG / JOB (sama dengan PP Add)
     * Cabang mengikuti session user login.
     * Hanya PT JATIM TAMAN STEEL yang boleh memilih bebas.
     * ===================================================== */
    $sessionBranchId   = trim((string) session()->get('idbranchjob'));
    $sessionBranchName = strtoupper(trim((string) session()->get('nmbranchjob')));

    $sessionBranchKey = preg_replace('/[^A-Z0-9]/', '', $sessionBranchName);
    $canChooseBranch  = $sessionBranchKey !== ''
            && strpos($sessionBranchKey, 'PTJATIMTAMANSTEEL') === 0;

    $draftCabang = isset($dtldata['cabang']) ? trim((string) $dtldata['cabang']) : '';
?>
<div class="row">
    <!-- left column -->
    <form action="<?= base_url('purchase/trans/finalEntryVoidPP') ?>" method="post" id="formVoidPP">
        <div class="col-md-12">
            <!-- jquery validation -->
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fa fa-address-card"></i> <?= $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Void PP</h3>
                </div>
                <!-- /.card-header -->
                <!-- form start -->
                <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Void Permintaan Pembelian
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
                                                    data-can-choose-branch="<?= $canChooseBranch ? '1' : '0' ?>"
                                                    data-draft-cabang="<?= esc($draftCabang) ?>"></select>
                                        </div>
                                    </div>

                                    <!-- PEMOHON -->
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

                                    <!-- NO JURNAL -->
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

                                    <input type="hidden" name="docno" class="form-control col-sm-12" id="docno" maxlength="20" value="<?= isset($dtldata['docno']) ? esc(trim($dtldata['docno'])) : '' ?>" style="text-transform: uppercase;" readonly>
                                </div>
                            </div>

                        </div>
                </div>
            </div>

            <div class="card mt-3 card-primary">
                <div class="card-header clearfix">
                    <h3 class="card-title">
                        <i class="fa fa-list-alt"></i> Detail PP &amp; Barang
                    </h3>

                    <div class="header-actions">
                        <button type="button"
                                class="btn btn-success btn-lg action-btn"
                                id="btnVppDetailInput"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                title="Input Data (Ctrl + Q)">
                            <i class="fa fa-plus"></i>
                        </button>

                        <button type="button"
                                class="btn btn-danger btn-lg action-btn"
                                id="btnVppDetailDelete"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                title="Hapus Data (Ctrl + D)">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="vpp-grid-toolbar">
                        <label class="mr-2 mb-0">Search:</label>
                        <input type="text"
                               id="vppGridSearch"
                               class="form-control form-control-sm"
                               style="width:280px;"
                               placeholder="Cari PP / barang / capex / keterangan..."
                               autocomplete="off">

                        <span class="ml-3">
                            <i class="fa fa-list-ol"></i> Total:
                            <strong id="vppDetailTotalRow">0</strong> baris
                        </span>
                    </div>

                    <div class="vpp-detail-scroll">
                        <table id="vppGrid" class="table table-bordered table-striped">
                            <thead>
                            <tr>
                                <th style="width:34px;"><input type="checkbox" id="checkAll"></th>
                                <th class="vpp-sortable" data-key="docnopp" style="min-width:190px;">PP</th>
                                <th class="vpp-sortable" data-key="idbarang" style="min-width:200px;">ID Barang</th>
                                <th class="vpp-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                <th class="vpp-sortable" data-key="capexno" style="min-width:150px;">No. Capex</th>
                                <th class="vpp-sortable" data-key="unit" style="min-width:90px;">Satuan</th>
                                <th class="vpp-sortable text-end" data-key="qty" style="min-width:120px;">Qty</th>
                                <th class="vpp-sortable" data-key="description" style="min-width:200px;">Keterangan</th>
                                <th style="width:90px;">Aksi</th>
                            </tr>
                            </thead>
                            <tbody id="vppGridBody">
                            </tbody>
                            <tfoot>
                            <tr>
                                <td colspan="6" class="text-right">GRAND TOTAL :</td>
                                <td class="text-end" id="totalQty">0.0000</td>
                                <td></td>
                                <td></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-light">
                    <a href="<?= base_url('purchase/trans/clearEntryVoidPP') ?>"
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
</div><!-- /.corp-form-container -->




<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/voidpp.js') ?>"></script>
<?php
    $vpp_grid_js_rel = 'assets/pagejs/purchase/voidpp/voidpp_add_grid.js';
    $vpp_grid_js_abs = ROOTPATH . $vpp_grid_js_rel;
    $vpp_grid_js_ver = is_file($vpp_grid_js_abs) ? filemtime($vpp_grid_js_abs) : date('Ymd');
?>
<script type="application/javascript" src="<?= base_url($vpp_grid_js_rel) ?>?v=<?= $vpp_grid_js_ver ?>"></script>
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