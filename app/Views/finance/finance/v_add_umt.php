<!-- =========================================================
     v_add_umt.php - Corporate Style
     Referensi tampilan : finance/finance/v_add_penerimaankb.php
     Catatan : perubahan hanya pada font, warna, spacing, dan
               kerapian layout. Nama field, id, dan fungsi
               JavaScript tidak diubah.
     ========================================================= -->
<link rel="stylesheet" href="<?= base_url('assets/css/corp-form.css') ?>">
<style>
    /* Suplemen khusus Uang Muka Titipan: separator angka mengikuti tema corporate */
    .corp-form-container .form-control.jtsseparator,
    .corp-form-container .form-control.ratakanan {
        text-align: right;
    }

    /* Nomor jurnal: prefix / infix / sufix */
    .corp-form-container .docno-group input.form-control {
        flex: 1 1 0;
        min-width: 0;
        padding: 8px 6px;
        text-align: center;
    }

    .corp-form-container .docno-group input#sufix {
        flex: 1.4 1 0;
    }

    .corp-form-container .docno-group .docno-sep {
        padding: 0 8px;
        align-self: center;
        font-weight: 700;
        color: var(--corp-text-muted);
    }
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
    /* =====================================================
     * AUTOFILL INPUT AWAL CABANG / JOB (SESSION USER LOGIN)
     * Cabang default mengikuti session user yang sedang login,
     * tetap bisa dipilih cabang lain.
     * ===================================================== */
    $sessionBranchId   = trim((string) session()->get('idbranchjob'));
    $sessionBranchName = strtoupper(trim((string) session()->get('nmbranchjob')));
?>
<div class="corp-form-container">
<div class="row">
    <!-- left column -->
    <form action="<?= base_url('ka/finance/finalEntryUMT') ?>" method="post" id="formPO">
        <div class="col-md-12">
            <!-- jquery validation -->
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fa fa-file-text-o"></i> <?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Uang Muka Titipan</h3>
                </div>
                <!-- /.card-header -->
                <!-- form start -->
                <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Uang Muka Titipan
                            </div>
                            <div class="row">

                                <!-- COLUMN 1 : CABANG & NO. JURNAL -->
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="cabang">Cabang / Job</label>
                                        <select name="cabang" id="cabang" class="form-control" required
                                            data-session-branch-id="<?= esc($sessionBranchId) ?>"
                                            data-session-branch-name="<?= esc($sessionBranchName) ?>"></select>
                                    </div>

                                    <div class="form-group">
                                        <label>No. Jurnal Uang Muka Titipan</label>

                                        <div class="d-flex docno-group">
                                            <input type="text"
                                                name="prefix"
                                                id="prefix"
                                                class="form-control"
                                                maxlength="3"
                                                style="text-transform: uppercase;"
                                                pattern="[A-Z0-9]+">

                                            <span class="docno-sep">/</span>

                                            <input type="text"
                                                name="infix"
                                                id="infix"
                                                class="form-control"
                                                readonly>

                                            <span class="docno-sep">/</span>

                                            <input type="text"
                                                name="sufix"
                                                id="sufix"
                                                class="form-control"
                                                readonly>
                                        </div>
                                    </div>

                                    <input type="hidden" name="docno" id="docno" maxlength="20"
                                        value="<?= isset($dtldata['docno']) ? esc(trim($dtldata['docno'])) : '' ?>"
                                        style="text-transform: uppercase;" readonly>
                                </div>

                                <!-- COLUMN 2 : TANGGAL, JATUH TEMPO, TIPE UANG MUKA -->
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="docdate">Tanggal</label>
                                        <input type="text"
                                            name="docdate"
                                            id="docdate"
                                            class="form-control"
                                            placeholder="Tanggal">
                                    </div>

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

                                    <div class="form-group">
                                        <label for="tipe_um">Tipe Uang Muka <span style="color: red;">*</span></label>
                                        <select name="tipe_um" id="tipe_um" class="form-control" required>
                                            <option value="P">PEMBELIAN (Supplier)</option>
                                            <option value="J">PENJUALAN (Customer)</option>
                                        </select>
                                        <small class="d-block mt-1" id="dkInfo" style="font-size:11.5px; color:#475569;">
                                            Uang muka keluar &mdash; Debit Uang Muka
                                        </small>
                                    </div>
                                </div>

                                <!-- COLUMN 3 : PEMOHON & PERKIRAAN -->
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="pemohon">Pemohon</label>
                                        <input type="text"
                                            name="pemohon"
                                            id="pemohon"
                                            class="form-control"
                                            maxlength="100"
                                            placeholder="Nama pemohon"
                                            value="<?= isset($nama) ? esc(trim((string) $nama)) : '' ?>"
                                            style="text-transform:uppercase;">
                                    </div>

                                    <div class="form-group">
                                        <label for="prkum">Prk. Uang Muka <span style="color: red;">*</span></label>
                                        <select name="prkum" id="prkum" class="form-control select2" required></select>
                                        <small class="d-block mt-1" style="font-size:11.5px; color:#475569;">
                                            Akun uang muka (idcoa jurnal).
                                        </small>
                                    </div>

                                    <div class="form-group">
                                        <label for="prkkas">Prk. Kas/Bank <span style="color: red;">*</span></label>
                                        <select name="prkkas" id="prkkas" class="form-control select2" required></select>
                                        <small class="d-block mt-1" style="font-size:11.5px; color:#475569;">
                                            Akun lawan (counter idcoa jurnal).
                                        </small>
                                    </div>
                                </div>
                                <!-- COLUMN 4 : MATA UANG, PAJAK, INCLUSIVE -->
                                <div class="col-md-3">
                                    <div class="row align-items-end">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="currcode" class="form-label">Mata Uang</label>
                                                <select name="currcode"
                                                        id="currcode"
                                                        class="form-select select2"
                                                        required>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-8">
                                            <div class="form-group">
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

                                    <div class="form-group">
                                        <label for="idtax">Pajak</label>
                                        <select name="idtax" id="idtax" class="form-control select2" required></select>
                                    </div>

                                    <div class="form-check corporate-check">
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

                            </div><!-- /.row : identitas dokumen -->

                            <!-- ================= INPUT SUPPLIER / CUSTOMER ================= -->
                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <div class="section-header" style="margin-bottom: 8px;">
                                        <i class="fa fa-users"></i>
                                        <span id="partyTitle">Input Supplier (Uang Muka Pembelian)</span>
                                    </div>

                                    <p class="mb-3" id="partyHelp" style="font-size:12.5px; color:#475569;">
                                        Tipe <b>PEMBELIAN</b>: isi data <b>Supplier</b> &mdash; uang muka keluar (Debit Uang Muka).
                                        Tipe <b>PENJUALAN</b>: isi data <b>Customer</b> &mdash; uang muka masuk (Kredit Uang Muka).
                                    </p>
                                    <!-- SUPPLIER (tipe PEMBELIAN) -->
                                    <div id="blockSupplier">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="kdsupplier">Supplier <span style="color: red;">*</span></label>
                                                    <select name="kdsupplier" id="kdsupplier" class="form-control select2"></select>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="nmsupplier">Nama Supplier</label>
                                                    <input type="text"
                                                        name="nmsupplier"
                                                        id="nmsupplier"
                                                        class="form-control"
                                                        maxlength="250"
                                                        placeholder="Nama supplier terpilih"
                                                        readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="infoAlamatSupplier">Alamat Supplier (info)</label>
                                                    <textarea id="infoAlamatSupplier"
                                                        class="form-control"
                                                        rows="2"
                                                        placeholder="Alamat supplier"
                                                        readonly></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- CUSTOMER (tipe PENJUALAN) -->
                                    <div id="blockCustomer" style="display:none;">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="kdcustomer">Customer <span style="color: red;">*</span></label>
                                                    <select name="kdcustomer" id="kdcustomer" class="form-control select2"></select>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="nmcustomer">Nama Customer</label>
                                                    <input type="text"
                                                        name="nmcustomer"
                                                        id="nmcustomer"
                                                        class="form-control"
                                                        maxlength="250"
                                                        placeholder="Nama customer terpilih"
                                                        readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="infoAlamatCustomer">Alamat Customer (info)</label>
                                                    <textarea id="infoAlamatCustomer"
                                                        class="form-control"
                                                        rows="2"
                                                        placeholder="Alamat customer"
                                                        readonly></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div><!-- /.row : supplier / customer -->

                            <hr class="po-divider">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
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
                                    <div class="po-summary">
                                        <div class="po-summary-title">
                                            <i class="fa fa-calculator"></i> Ringkasan Nilai
                                        </div>

                                        <div class="po-summary-row">
                                            <label for="dpp">DPP</label>
                                            <input type="text"
                                                name="dpp"
                                                id="dpp"
                                                class="form-control jtsseparator ratakanan">
                                        </div>

                                        <div class="po-summary-row">
                                            <label for="jumlahpajak">Jumlah Pajak</label>
                                            <input type="text"
                                                name="jumlahpajak"
                                                id="jumlahpajak"
                                                class="form-control jtsseparator ratakanan"
                                                readonly>
                                        </div>

                                        <div class="po-summary-row po-summary-total">
                                            <label for="total">Total</label>
                                            <input type="text"
                                                name="total"
                                                id="total"
                                                class="form-control jtsseparator ratakanan"
                                                readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                </div>
                <div class="card-footer bg-light">
                    <div class="d-flex justify-content-between">
                        <a href="<?= base_url('ka/finance/umt') ?>"
                            class="btn btn-default">
                            <i class="fa fa-arrow-left"></i>
                            Kembali
                        </a>

                        <button type="submit"
                                onclick="return confirm('Finish Entry?')"
                                class="btn btn-success">
                            <i class="fa fa-save"></i> Simpan Final Data
                        </button>
                    </div>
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

<script type="application/javascript" src="<?= base_url('assets/pagejs/finance/umt.js') ?>?v=20261130c"></script>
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

<!-- Autofill cabang default sesuai session user login (dijalankan setelah script utama) -->
<script type="application/javascript" src="<?= base_url('assets/pagejs/finance/umt_branch_autofill.js') ?>?v=20261130a"></script>