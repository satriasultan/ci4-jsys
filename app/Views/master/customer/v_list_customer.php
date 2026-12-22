<style>
    .customer-type-tabs {
        border-bottom: 1px solid #dee2e6;
        padding: 0 10px;
        margin-bottom: 0;
    }

    .customer-type-tabs .nav-link {
        color: #495057;
        font-weight: 600;
        border: none;
        border-bottom: 3px solid transparent;
        padding: 10px 18px;
        transition: all 0.3s ease;
    }

    .customer-type-tabs .nav-link.active {
        color: #007bff;
        border-bottom: 3px solid #007bff;
        background-color: transparent;
    }

    .customer-type-tabs .nav-link:hover {
        color: #0056b3;
    }

    /* Tab selain CUSTOMER: pink grey semu */
    .customer-type-tabs .nav-link:not([data-customertype="CUSTOMER"]) {
        color: #a08d94;
        background-color: #f3eaed;
        border-radius: 6px 6px 0 0;
        margin-right: 2px;
    }

    .customer-type-tabs .nav-link:not([data-customertype="CUSTOMER"]):hover {
        color: #8c7780;
        background-color: #ece0e4;
    }

    .customer-type-tabs .nav-link.active:not([data-customertype="CUSTOMER"]) {
        color: #007bff;
        background-color: #f7f0f2;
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

<?php /*
<div class="row">
	<div class="col-sm-12">
		<a href="<?= base_url('master/item/input') ?>" class="btn btn-primary" style="margin:10px"><i class="fa fa-plus"></i>  Input Master Item  </a>
	</div>
</div> */ ?>
<div class="row">
	<div class="col-sm-12">
		<div class="card">
            <div class="card-header">
                <div class="btn-group">
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-icon" data-bs-toggle="dropdown"><?php echo 'Menu'; ?>
                    </button>
                    <div class="dropdown-menu">
                        <?php if (isset($dtl_akses['a_input']) && trim($dtl_akses['a_input']) === 't'): ?>
                            <a class="dropdown-item" id="btnInputCustomer" href="<?= base_url('master/data/input_customer?customertype=' . (isset($customertype) ? $customertype : 'CUSTOMER')) ?>">
                                <i class="fa fa-plus"></i><?php echo '   Input'; ?> 
                            </a>
                        <?php endif; ?>
                        <!-- <a class="dropdown-item disabled" data-bs-toggle="modal" data-bs-target="#filter"  href="#"><i class="fa fa-filter"></i><?php echo '   Filter'; ?></a> -->
                        <a class="dropdown-item" href="#"  onclick="reload_table()"><i class="fa fa-refresh"></i><?php echo '    Reload'; ?> </a>
                    </div>
                </div>
                <input type="hidden" id="customertype_filter" value="<?= isset($customertype) ? $customertype : 'CUSTOMER' ?>" required>
            </div><!-- /.card-header -->
            <ul class="nav nav-tabs customer-type-tabs" id="customerTypeTab" role="tablist">
                <li class="nav-item">
                    <a class="nav-link<?= (isset($customertype) ? $customertype : 'CUSTOMER') == 'CUSTOMER' ? ' active' : '' ?>" href="#" data-customertype="CUSTOMER" role="tab">
                        <i class="fa fa-users"></i> CUSTOMER
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= (isset($customertype) ? $customertype : 'CUSTOMER') == 'CUSTDEST' ? ' active' : '' ?>" href="#" data-customertype="CUSTDEST" role="tab">
                        <i class="fa fa-map-marker"></i> CUSTDEST
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= (isset($customertype) ? $customertype : 'CUSTOMER') == 'TRADER' ? ' active' : '' ?>" href="#" data-customertype="TRADER" role="tab">
                        <i class="fa fa-exchange"></i> TRADER
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= (isset($customertype) ? $customertype : 'CUSTOMER') == 'ENDUSER' ? ' active' : '' ?>" href="#" data-customertype="ENDUSER" role="tab">
                        <i class="fa fa-user"></i> ENDUSER
                    </a>
                </li>
            </ul>

			<div class="card-body table-responsive m-t-40" style='overflow-x:scroll;' cellspacing="0" width="100%">
				<table id="tcustomer" class="table table-bordered table-striped" >
					<thead class="text-center">
						<tr>
							<th style="min-width:30px; text-align:center; vertical-align:middle;">No.</th>
                            <th style="min-width:10px; text-align:center; vertical-align:middle;">Action</th>
                            <th style="min-width:100px; text-align:center; vertical-align:middle;">Kode Customer</th>
                            <th style="min-width:90px; text-align:center; vertical-align:middle;">Tipe</th>
                            <th style="min-width:200px; text-align:center; vertical-align:middle;">Nama Customer</th>
                            <th style="min-width:250px; text-align:center; vertical-align:middle;">Alamat Kantor</th>
                            <th style="min-width:100px; text-align:center; vertical-align:middle;">Kota Kantor</th>
                            <th style="min-width:100px; text-align:center; vertical-align:middle;">Provinsi Kantor</th>
                            <th style="min-width:80px; text-align:center; vertical-align:middle;">Market</th>
                            <th style="min-width:100px; text-align:center; vertical-align:middle;">NPWP</th>
                            <th style="min-width:100px; text-align:center; vertical-align:middle;">Plafon</th>
                            <th style="min-width:100px; text-align:center; vertical-align:middle;">Jatuh Tempo</th>
                            <th style="min-width:100px; text-align:center; vertical-align:middle;">Telepon</th>
                            <th style="min-width:150px; text-align:center; vertical-align:middle;">Contact Person</th>
                            <!-- <th style="min-width:80px; text-align:center; vertical-align:middle;">Dibuat oleh</th>
                            <th style="min-width:100px; text-align:center; vertical-align:middle;">Dibuat tanggal</th>
                            <th style="min-width:80px; text-align:center; vertical-align:middle;">Diubah oleh</th>
                            <th style="min-width:100px; text-align:center; vertical-align:middle;">Diubah tanggal</th> -->
						</tr>
					</thead>
					<tbody>
					</tbody>
				</table>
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
                                        <option value="I">DRAFT USER</option>
                                        <option value="C">CLOSE</option>
                                        <option value="O">OPEN</option>
                                        <option value="R">BATAL</option>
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


<script type="application/javascript" src="<?= base_url('assets/pagejs/master/customer/customer.js') ?>?v=<?= @filemtime(FCPATH . 'assets/pagejs/master/customer/customer.js') ?>"></script>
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

    function updateInputCustomerLink() {
        var customertype = $('#customertype_filter').val();
        $('#btnInputCustomer').attr('href', HOST_URL + 'master/data/input_customer?customertype=' + encodeURIComponent(customertype));
    }

    $(document).on('click', '#customerTypeTab .nav-link', function(e) {
        e.preventDefault();
        var customertype = $(this).data('customertype');
        if ($(this).hasClass('active') || !customertype) {
            return;
        }
        $('#customerTypeTab .nav-link').removeClass('active');
        $(this).addClass('active');
        $('#customertype_filter').val(customertype);
        updateInputCustomerLink();
        reload_table();
    });

    $(function() {
        updateInputCustomerLink();
    });

</script>