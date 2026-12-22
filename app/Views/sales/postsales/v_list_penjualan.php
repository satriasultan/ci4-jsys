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
<?php echo $showUnfinish; ?>
<?php if (isset($sync_state) && $sync_state === 'error') { ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fa fa-exclamation-triangle"></i>
        Sinkronisasi piutang penjualan (<i>sc_trx.fn_ar_sync_penjualan</i>) gagal dijalankan.
        Data piutang mungkin belum terbaru.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php } elseif (isset($sync_state) && $sync_state === 'pending') { ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fa fa-exclamation-triangle"></i>
        Masih ada invoice penjualan final/approved yang belum menjadi piutang.
        Jalankan patch <i>assets/sql/daftar_piutang_patch01.sql</i> pada database
        agar status invoice <b>APPROVED (A)</b> ikut ditarik ke Daftar Piutang.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php } ?>
<div class="row">
	<div class="col-sm-12">
		<div class="card">
            <div class="card-header">
                <div class="btn-group">
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-icon" data-bs-toggle="dropdown"><?php echo 'Menu'; ?>
                    </button>
                    <div class="dropdown-menu">
                        <?php if (isset($dtl_akses['a_input']) && trim($dtl_akses['a_input']) === 't'): ?>
                            <a class="dropdown-item" href="<?= base_url('sales/postsales/addPenjualan') ?>"
                                onclick="return guardPeriodeTutup(event)"
                                ><i class="fa fa-plus"></i><?php echo '   Input'; ?> 
                            </a>
                        <?php endif; ?>
                            <!-- <a class="dropdown-item disabled" data-bs-toggle="modal" data-bs-target="#filter"  href="#"><i class="fa fa-filter"></i><?php echo '   Filter'; ?></a> -->
                        <a class="dropdown-item" href="#"  onclick="reload_tablePenjualanTrx(); reload_tablePenjualanApprvTrx(); return false;"><i class="fa fa-refresh"></i><?php echo '    Reload'; ?> </a>
                    </div>
                </div>
            </div><!-- /.card-header -->
            <ul class="nav nav-tabs" id="pjTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active"
                            id="pj-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#pj-content"
                            type="button"
                            role="tab">
                        Penjualan
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link"
                            id="pending-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#pending-content"
                            type="button"
                            role="tab">
                        Daftar Penjualan Belum Approve
                    </button>
                </li>
            </ul>

			<div class="card-body">
                <div class="tab-content" id="pjTabContent">
                    <div class="tab-pane fade show active" id="pj-content" role="tabpanel">
                <div class="row">
                    <div class="col-md-12">
                        <div class="table-responsive"  style='overflow-x:auto;'>
                            <table id="tablepenjualanTrx" class="table table-bordered table-striped"  style="width:100%;" cellspacing="0">
                                <thead class="text-center">
                                    <tr>
                                        <th style="min-width:10px; text-align:center; vertical-align:middle;">No.</th>
                                        <th style="min-width:10px; text-align:center; vertical-align:middle;">Action</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Docno</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal</th>
                                        <th style="min-width:50px; text-align:center; vertical-align:middle;">Kode Customer</th>
                                        <th style="min-width:150px; text-align:center; vertical-align:middle;">Nama Customer</th>
                                        <th style="min-width:150px; text-align:center; vertical-align:middle;">Alamat Customer</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Kota Customer</th>
                                        <th style="min-width:150px; text-align:center; vertical-align:middle;">Deliver To</th>
                                        <th style="min-width:150px; text-align:center; vertical-align:middle;">Alamat Kirim</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Kota Kirim</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Currency</th>
                                        <!-- <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal Kirim</th> -->
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal Jatuh Tempo</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Salesman</th>
                                        <!-- <th style="min-width:100px; text-align:center; vertical-align:middle;">No. PO Customer</th> -->
                                        <th style="min-width:200px; text-align:center; vertical-align:middle;">Keterangan</th>
                                        <th style="min-width:150px; text-align:center; vertical-align:middle;">Cost Center</th>
                                        <th style="min-width:80px; text-align:center; vertical-align:middle;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                    </div><!-- /pj-content -->

                    <div class="tab-pane fade" id="pending-content" role="tabpanel">
                        <?php if (isset($dtl_akses['a_approve1']) && trim($dtl_akses['a_approve1']) === 't'): ?>
                            <div class="d-flex justify-content-end mb-2">
                                <button type="button" id="btn-approve-selected-pj" class="btn btn-success" disabled
                                        title="Centang dokumen lalu klik untuk approve sekaligus">
                                    <i class="fa fa-check-circle"></i> Approve Terpilih <span id="count-selected-pj">0</span>
                                </button>
                            </div>
                        <?php endif; ?>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="table-responsive"  style='overflow-x:auto;'>
                                    <table id="tablepenjualanapprvTrx" class="table table-bordered table-striped"  style="width:100%;" cellspacing="0">
                                        <thead class="text-center">
                                            <tr>
                                                <?php if (isset($dtl_akses['a_approve1']) && trim($dtl_akses['a_approve1']) === 't'): ?>
                                                    <th style="min-width:20px; text-align:center; vertical-align:middle;"><input type="checkbox" id="check-all-pj" title="Pilih semua"></th>
                                                <?php else: ?>
                                                    <th style="min-width:20px; text-align:center; vertical-align:middle;">&nbsp;</th>
                                                <?php endif; ?>
                                                <th style="min-width:10px; text-align:center; vertical-align:middle;">No.</th>
                                                <th style="min-width:10px; text-align:center; vertical-align:middle;">Action</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Docno</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal</th>
                                                <th style="min-width:50px; text-align:center; vertical-align:middle;">Kode Customer</th>
                                                <th style="min-width:150px; text-align:center; vertical-align:middle;">Nama Customer</th>
                                                <th style="min-width:150px; text-align:center; vertical-align:middle;">Alamat Customer</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Kota Customer</th>
                                                <th style="min-width:150px; text-align:center; vertical-align:middle;">Deliver To</th>
                                                <th style="min-width:150px; text-align:center; vertical-align:middle;">Alamat Kirim</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Kota Kirim</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Currency</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal Jatuh Tempo</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Salesman</th>
                                                <th style="min-width:200px; text-align:center; vertical-align:middle;">Keterangan</th>
                                                <th style="min-width:150px; text-align:center; vertical-align:middle;">Cost Center</th>
                                                <th style="min-width:80px; text-align:center; vertical-align:middle;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div><!-- /pending-content -->
                </div><!-- /tab-content -->

			</div><!-- /.card-body -->
		</div><!-- /.card -->
	</div>
</div>


<!--Modal untuk Filter-->
<div class="modal fade" id="filter">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="form-filter">
                <div class="modal-header">
                    <h4 class="modal-title">Filtering Item</h4>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6" style="margin-bottom: 25px;">
                            <div class="form-group input-sm ">
                                <label class="label-form col-sm-12">Tanggal Dokumen</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm tglrange" id="tglrange" name="tglrange" value="" data-date-format="dd-mm-yyyy" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group input-sm ">
                                <label class="label-form col-sm-12">Status</label>
                                <div class="col-sm-12">
                                    <select class="form-control input-sm" id="status_filter" name="status_filter">
                                        <option value="ALL">Semua Status</option>
                                        <option value="F">FINAL USER</option>
                                        <option value="A">APPROVED</option>
                                        <option value="P">CETAK/PRINT</option>
                                        <!-- <option value="PO">DITARIK PO</option> -->
                                        <option value="C">CANCELED</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" id="btn-reset" class="btn btn-default">Reset</button>
                    <button type="button" id="btn-filter" class="btn btn-primary">Filter</button>

                </div>
            </form>
        </div>
        <!-- /.modal-content -->
    </div>
    <!-- /.modal-dialog -->
</div>
<!-- /.modal -->


<script type="application/javascript" src="<?= base_url('assets/pagejs/sales/postsales/penjualan/penjualan.js') ?>"></script>
<script type="text/javascript">
    $(function() {
        $("#example1").dataTable();
        $("#example2").dataTable();
        $("#example4").dataTable();
        //datemask
        //$("#datemaskinput").inputmask("dd/mm/yyyy", {"placeholder": "dd/mm/yyyy"});
        //$("#datemaskinput").daterangepicker();
        //Date picker
        $(".tglrange").daterangepicker({
            autoUpdateInput: false,
            locale: {
                cancelLabel: 'Clear'
            }
        });

        $(".tglrange").on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY') + ' - ' + picker.endDate.format('DD-MM-YYYY'));
        });

        $(".tglrange").on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });

        $('#dateinputx').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: {
                format: 'DD-M-YYYY'
            },
            cancelLabel: 'Clear',
        });
        $('#dateinputx').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-M-YYYY'));
        });

        $('#dateinputx').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });
    });

</script>