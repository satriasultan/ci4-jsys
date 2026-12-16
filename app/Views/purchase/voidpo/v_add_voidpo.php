<link rel="stylesheet" href="<?= base_url('assets/pagejs/purchase/voidpo/voidpo_theme.css') ?>">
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

    $sessionBranchId   = trim((string) session()->get('idbranchjob'));
    $sessionBranchName = strtoupper(trim((string) session()->get('nmbranchjob')));
    $sessionBranchKey  = preg_replace('/[^A-Z0-9]/', '', $sessionBranchName);
    $canChooseBranch   = $sessionBranchKey !== '' && strpos($sessionBranchKey, 'PTJATIMTAMANSTEEL') === 0;
    $draftCabang       = isset($dtldata['cabang']) ? trim((string) $dtldata['cabang']) : '';
?>
<div class="row">
    <!-- left column -->
    <form action="<?= base_url('purchase/trans/finalEntryVoidPO') ?>" method="post" id="formPO">
        <div class="col-md-12">
            <!-- jquery validation -->
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Void Purchase Order</h3>
                </div>
                <!-- /.card-header -->
                <!-- form start -->
                <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Void PO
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
                                                    data-draft-cabang="<?= esc($draftCabang) ?>"></select>
                                            </div>
                                        </div>

                                        
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label>No. Jurnal Void PO</label>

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
                                        <div class="col-md-6" style="margin-top: -20px;">
                                            <div class="form-group">
                                                <label for="idtax">Pajak</label>
                                                <select name="idtax" id="idtax" class="form-control select2" required></select>
                                            </div>
                                        </div>
                                        <div class="col-md-3" style="margin-top: 10px;">
                                            <div class="form-group">
                                            <!-- Radio untuk Interngroup -->
                                            <div class="form-check">
                                                <input class="form-check-input" 
                                                    type="checkbox" 
                                                    name="isinclusive" 
                                                    id="isinclusive"
                                                    <?= isset($data['isinclusive']) && $data['isinclusive'] === 'YES' ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="isinclusive">
                                                    Inclusive
                                                </label>
                                            </div>
                                        </div>
                                        </div>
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
                                        <div class="col-md-12" >
                                            <div class="form-group">
                                                <label for="keterangan">Keterangan</label>
                                                <textarea name="keterangan"
                                                    id="keterangan"
                                                    class="form-control"
                                                    rows="2"
                                                    placeholder="Keterangan"
                                                    style="text-transform:uppercase;"></textarea>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                            </div>

                        </div>
                </div>
            </div>

            <div class="card mt-3 card-primary">
                <div class="card-header clearfix">
                    <h3 class="card-title">
                        <i class="fa fa-list-alt"></i> Detail PO &amp; Barang
                    </h3>

                    <div class="header-actions">
                        <button type="button"
                                class="btn btn-success btn-lg action-btn"
                                id="btnVpoDetailInput"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                title="Input Data (Ctrl + Q)">
                            <i class="fa fa-plus"></i>
                        </button>

                        <button type="button"
                                class="btn btn-danger btn-lg action-btn"
                                id="btnVpoDetailDelete"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                title="Hapus Data (Ctrl + D)">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="vpo-grid-toolbar">
                        <label class="mr-2 mb-0">Search:</label>
                        <input type="text"
                               id="vpoGridSearch"
                               class="form-control form-control-sm"
                               style="width:280px;"
                               placeholder="Cari PO / barang / capex..."
                               autocomplete="off">

                        <span class="ml-3">
                            <i class="fa fa-list-ol"></i> Total:
                            <strong id="vpoDetailTotalRow">0</strong> baris
                        </span>
                    </div>

                    <div class="vpo-detail-scroll">
                        <table id="vpoGrid" class="table table-bordered table-striped">
                            <thead>
                            <tr>
                                <th style="width:34px;"><input type="checkbox" id="checkAll"></th>
                                <th class="vpo-sortable" data-key="docnopo" style="min-width:190px;">PO</th>
                                <th class="vpo-sortable" data-key="idbarang" style="min-width:200px;">ID Barang</th>
                                <th class="vpo-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                <th class="vpo-sortable" data-key="capexno" style="min-width:150px;">No. Capex</th>
                                <th class="vpo-sortable" data-key="unit" style="min-width:90px;">Satuan</th>
                                <th class="vpo-sortable text-end" data-key="qty" style="min-width:110px;">Qty</th>
                                <th class="vpo-sortable text-end" data-key="harga" style="min-width:120px;">Harga</th>
                                <th class="vpo-sortable text-end" data-key="nilai" style="min-width:130px;">Nilai</th>
                                <th style="width:90px;">Aksi</th>
                            </tr>
                            </thead>
                            <tbody id="vpoGridBody">
                            </tbody>
                            <tfoot>
                            <tr>
                                <td colspan="6" class="text-right">GRAND TOTAL :</td>
                                <td class="text-end" id="totalQty">0.0000</td>
                                <td></td>
                                <td class="text-end" id="totalNilai">0.0000</td>
                                <td></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                    <hr>
                    <div class="row" style="margin-top: 10px;">
                        <!-- <div class="col-md-6">
                            <div class="form-group">
                                <label for="syarat">Syarat</label>
                                <textarea name="syarat"
                                    id="syarat"
                                    class="form-control"
                                    rows="4"
                                    placeholder="Syarat"
                                    style="text-transform:uppercase;"></textarea>
                            </div>
                        </div> -->

                        <div class="col-md-12">
                            <div class="row">
                                <div class="col-md-12 ">
                                    <div class="col-md-3" style="float: right;">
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
                                    <div class="col-md-3" style="float: right;">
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
                                    <div class="col-md-3" style="float: right;">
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
                    </div>
                    <hr>

                </div>
                <div class="card-footer bg-light">
                    <!-- <a href="<?= base_url('purchase/trans/voidpo') ?>"
                        class="btn btn-default btn-lg">
                        <i class="fa fa-arrow-left mr-2"></i>
                        Kembali
                    </a> -->
                    <a href="<?= base_url('purchase/trans/clearEntryVoidPO') ?>" 
                        onclick="return confirm('Are you sure clear this entry?')" 
                        class="btn btn-default float-left">
                        <i class="fa fa-arrow-left"></i>
                        Back
                    </a>
                    <?php if ($typeform != 'DETAIL'): ?>
                        <input type="hidden" name="voidmode" id="voidmode" value="N">
                        <button type="submit"
                                onclick="return setVoidMode('N')"
                                class="btn btn-danger btn-lg float-right" style="margin-left:8px;">
                            <i class="fa fa-ban"></i> Simpan Final (Void Permanen)
                        </button>
                        <button type="submit"
                                onclick="return setVoidMode('O')"
                                class="btn btn-success btn-lg float-right">
                            <i class="fa fa-save"></i> Simpan Final (Ajukan PP Outstanding)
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




<script type="text/javascript">
    /* ====== MODE VOID PO ======
       N = Void Permanen (PP tidak dilanjutkan)
       O = Ajukan PP Outstanding (menunggu approval) */
    function setVoidMode(mode) {
        var el = document.getElementById('voidmode');
        if (el) { el.value = mode; }

        if (mode === 'O') {
            return confirm('Simpan Final dan AJUKAN PP OUTSTANDING?\n\nDokumen Void PO akan menunggu APPROVE. PP tetap terpakai sampai disetujui.');
        }

        return confirm('Simpan Final sebagai VOID PERMANEN?\n\nPP TIDAK akan digunakan kembali dan tidak memerlukan approval.');
    }
</script>


<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/voidpo.js') ?>"></script>
<?php
    $vpo_grid_js_rel = 'assets/pagejs/purchase/voidpo/voidpo_add_grid.js';
    $vpo_grid_js_abs = ROOTPATH . $vpo_grid_js_rel;
    $vpo_grid_js_ver = is_file($vpo_grid_js_abs) ? filemtime($vpo_grid_js_abs) : date('Ymd');
?>
<script type="application/javascript" src="<?= base_url($vpo_grid_js_rel) ?>?v=<?= $vpo_grid_js_ver ?>"></script>
<script type="text/javascript">
    /* ====== HYDRATE HEADER DRAFT (setelah reload) ====== */
    $(function () {
        var hdr = <?= json_encode($dtldata ?? null) ?>;

        if (!hdr || !hdr.docno || $.trim(String(hdr.docno)) === '') {
            return;
        }

        var parts = String(hdr.docno).split('/');

        $('#prefix').val($.trim(parts[0] || ''));
        $('#infix').val($.trim(parts[1] || ''));
        $('#suffix').val($.trim(parts[2] || ''));
        $('#docno').val($.trim(String(hdr.docno))).prop('readonly', true);

        if ($.trim(String($('#docdate').val() || '')) === '' && hdr.docdate) {
            $('#docdate').val(String(hdr.docdate).substring(0, 10));
        }

        if ($.trim(String($('#jthtempo').val() || '')) === '' && hdr.jthtempo != null) {
            $('#jthtempo').val(hdr.jthtempo);
        }

        if ($.trim(String($('#alamatsupplier').val() || '')) === '' && hdr.alamatsupplier) {
            $('#alamatsupplier').val(String(hdr.alamatsupplier));
        }

        var sup = $.trim(String(hdr.kdsupplier || ''));

        if (sup !== '' && $('#kdsupplier').find('option[value="' + sup + '"]').length === 0) {
            $('#kdsupplier').append(new Option(sup, sup, true, true)).trigger('change');
        }

        var tax = $.trim(String(hdr.idtax || ''));

        if (tax !== '' && $('#idtax').find('option[value="' + tax + '"]').length === 0) {
            $('#idtax').append(new Option(tax, tax, true, true)).trigger('change');
        }
    });
</script>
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
            locale: { format: 'YYYY-MM-DD' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#docdate').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('YYYY-MM-DD'));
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
            locale: { format: 'YYYY-MM-DD' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#senddate').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('YYYY-MM-DD'));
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