<style>
    .badge-cetak{
        background-color: #b73fff;
    }

    /* Header tabel monitoring Sales Order (warna mengikuti menu Delivery Order) */
    #tablesalesorderTrx.so-monitor-table {
        font-family: "Segoe UI", Arial, sans-serif !important;
    }

    #tablesalesorderTrx.so-monitor-table thead th {
        font-weight: 700;
        font-size: 11.5px;
        vertical-align: middle;
        white-space: nowrap;
        padding: 9px 8px !important;
    }

    #tablesalesorderTrx.so-monitor-table tbody td {
        font-size: 12px;
        vertical-align: middle;
        line-height: 1.35;
        padding: 7px 8px !important;
        white-space: normal;
        word-break: break-word;
    }

    /* Kolom kode / angka / tanggal: tetap satu baris agar rapi */
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(1),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(2),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(6),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(7),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(8),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(9),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(10),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(11),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(12),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(13),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(14),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(15),
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(16) {
        white-space: nowrap;
    }

    /* Kolom Action di kiri */
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(1),
    #tablesalesorderTrx.so-monitor-table thead th:nth-child(1) {
        text-align: center;
    }

    /* No. SO ditebalkan agar mudah dibaca */
    #tablesalesorderTrx.so-monitor-table tbody td:nth-child(2) {
        font-weight: 700;
        color: #1e3a5f;
    }

    #tablesalesorderTrx.so-monitor-table .so-list-cust b {
        display: block;
    }

    #tablesalesorderTrx.so-monitor-table .so-list-sub {
        font-size: 11px;
        color: #64748b;
    }

    #tablesalesorderTrx.so-monitor-table .btn-sm {
        font-size: 11.5px;
        padding: 3px 6px;
    }

    #tablesalesorderTrx_wrapper .dataTables_filter input,
    #tablesalesorderTrx_wrapper .dataTables_length select {
        font-family: "Segoe UI", Arial, sans-serif;
        font-size: 12.5px;
    }

    /* Tombol Balance Order: menempel di samping menu, teks & ikon hitam */
    .card-header #btnBalanceOrderSO,
    .card-header #btnBalanceOrderSO i {
        color: #000 !important;
        font-weight: 600;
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
<?php if (session()->getFlashdata('periode_error')) : ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fa fa-exclamation-triangle"></i>
        <?= esc(session()->getFlashdata('periode_error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php echo $showUnfinish; ?>
<div class="row">
	<div class="col-sm-12">
		<div class="card">
            <div class="card-header">
                <div class="btn-group">
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-icon" data-bs-toggle="dropdown"><?php echo 'Menu'; ?>
                    </button>
                    <div class="dropdown-menu">
                        <?php if (isset($dtl_akses['a_input']) && trim($dtl_akses['a_input']) === 't'): ?>
                            <a class="dropdown-item" href="<?= base_url('sales/postsales/addSalesOrder') ?>"
                                onclick="return guardPeriodeTutup(event)">
                                <i class="fa fa-plus"></i><?php echo '   Input'; ?> 
                            </a>
                        <?php endif; ?>
                            <a class="dropdown-item" data-bs-toggle="modal" data-bs-target="#filter"  href="#"><i class="fa fa-filter"></i><?php echo '   Filter'; ?></a>
                        <a class="dropdown-item" href="#"  onclick="reload_tablePOTrx()"><i class="fa fa-refresh"></i><?php echo '    Reload'; ?> </a>
                    </div>
                </div>
                <a class="btn btn-warning btn-sm" id="btnBalanceOrderSO" style="margin-left:6px;" href="<?= base_url('sales/postsales/salesorder_balance_order') ?>" title="Monitoring sisa qty / balance order per detail Sales Order">
                    <i class="fa fa-balance-scale"></i><?php echo '   Balance Order'; ?>
                </a>
            </div><!-- /.card-header -->
            <ul class="nav nav-tabs" id="soTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" 
                            id="so-tab" 
                            data-bs-toggle="tab" 
                            data-bs-target="#so-content" 
                            type="button" 
                            role="tab">
                        Sales Order
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" 
                            id="pending-tab" 
                            data-bs-toggle="tab" 
                            data-bs-target="#pending-content" 
                            type="button" 
                            role="tab">
                        Daftar SO Belum Approve
                    </button>
                </li>
            </ul>

			<div class="card-body">
                <div class="tab-content" id="soTabContent">
                    <div class="tab-pane fade show active" id="so-content" role="tabpanel">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="table-responsive"  style='overflow-x:auto;'>
                                    <table id="tablesalesorderTrx" class="table table-bordered table-striped so-monitor-table"  style="width:100%;" cellspacing="0">
                                        <thead class="text-center">
                                            <tr>
                                                <th style="min-width:60px; text-align:center; vertical-align:middle;">Action</th>
                                                <th style="min-width:130px; text-align:center; vertical-align:middle;">No. SO</th>
                                                <th style="min-width:190px; text-align:center; vertical-align:middle;">Customer/Destination</th>
                                                <th style="min-width:110px; text-align:center; vertical-align:middle;">Trader</th>
                                                <th style="min-width:110px; text-align:center; vertical-align:middle;">End User</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal PO</th>
                                                <th style="min-width:110px; text-align:center; vertical-align:middle;">PO No.</th>
                                                <th style="min-width:130px; text-align:center; vertical-align:middle;">Order Number</th>
                                                <th style="min-width:70px; text-align:center; vertical-align:middle;">Grade</th>
                                                <th style="min-width:80px; text-align:center; vertical-align:middle;">Size</th>
                                                <th style="min-width:90px; text-align:center; vertical-align:middle;">Cut Length (MM)</th>
                                                <th style="min-width:90px; text-align:center; vertical-align:middle;">Qty (Kg)</th>
                                                <th style="min-width:110px; text-align:center; vertical-align:middle;">Harga (USD)/MT</th>
                                                <th style="min-width:90px; text-align:center; vertical-align:middle;">Exchange Rate</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Harga (Rp)/Kg</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Delivery Date</th>
                                                <th style="min-width:90px; text-align:center; vertical-align:middle;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="pending-content" role="tabpanel">
                        <?php if (isset($dtl_akses['a_approve1']) && trim($dtl_akses['a_approve1']) === 't'): ?>
                            <div class="d-flex justify-content-end mb-2">
                                <button type="button" id="btn-approve-selected-so" class="btn btn-success" disabled
                                        title="Centang dokumen lalu klik untuk approve sekaligus">
                                    <i class="fa fa-check-circle"></i> Approve Terpilih <span id="count-selected-so">0</span>
                                </button>
                            </div>
                        <?php endif; ?>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="table-responsive"  style='overflow-x:auto;'>
                                    <table id="tablesalesorderapprvTrx" class="table table-bordered table-striped"  style="width:100%;" cellspacing="0">
                                        <thead class="text-center">
                                            <tr>
                                                <?php if (isset($dtl_akses['a_approve1']) && trim($dtl_akses['a_approve1']) === 't'): ?>
                                                    <th style='min-width:20px; text-align:center; vertical-align:middle;'><input type='checkbox' id='check-all-so' title="Pilih semua"></th>
                                                <?php else: ?>
                                                    <th style='min-width:20px; text-align:center; vertical-align:middle;'>&nbsp;</th>
                                                <?php endif; ?>
                                                <th style="min-width:10px; text-align:center; vertical-align:middle;">Action</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Docno</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal</th>
                                                <th style="min-width:50px; text-align:center; vertical-align:middle;">Kode Customer</th>
                                                <th style="min-width:150px; text-align:center; vertical-align:middle;">Nama Customer</th>
                                                <th style="min-width:150px; text-align:center; vertical-align:middle;">Alamat Customer</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Kota Customer</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Currency</th>
                                                <!-- <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal Kirim</th> -->
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal Jatuh Tempo</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Salesman</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">No. PO Customer</th>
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
                    </div>
                </div>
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
                    <h4 class="modal-title">Filtering Sales Order</h4>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">Tanggal PO</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm tglrange" id="tglrange" name="tglrange" value="" placeholder="dd-mm-yyyy - dd-mm-yyyy" data-date-format="dd-mm-yyyy" autocomplete="off">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">Status</label>
                                <div class="col-sm-12">
                                    <select class="form-control input-sm" id="status_filter" name="status_filter">
                                        <option value="ALL">Semua Status</option>
                                        <option value="F">FINAL USER</option>
                                        <option value="A">APPROVED</option>
                                        <option value="P">CETAK/PRINT</option>
                                        <option value="PJO">DITARIK PENJUALAN</option>
                                        <option value="C">CANCELED</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">Customer / Destination</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm" id="f_customer" name="f_customer" placeholder="Nama customer / destination" style="text-transform:uppercase;" autocomplete="off">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">Trader</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm" id="f_trader" name="f_trader" placeholder="Trader" style="text-transform:uppercase;" autocomplete="off">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">End User</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm" id="f_enduser" name="f_enduser" placeholder="End user" style="text-transform:uppercase;" autocomplete="off">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">Grade</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm" id="f_grade" name="f_grade" placeholder="Grade" style="text-transform:uppercase;" autocomplete="off">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">PO No.</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm" id="f_pono" name="f_pono" placeholder="PO No." style="text-transform:uppercase;" autocomplete="off">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">Order Number</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm" id="f_jtsno" name="f_jtsno" placeholder="Order Number" style="text-transform:uppercase;" autocomplete="off">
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


<script type="application/javascript" src="<?= base_url('assets/pagejs/sales/postsales/salesorder/salesorder.js') ?>"></script>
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