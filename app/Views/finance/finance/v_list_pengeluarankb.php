<!-- v_list_pengeluarankb-->
<style>
    #tablepengeluarankbTrx {
        width: 100% !important;
    }

    #tablepengeluarankbTrx th,
    #tablepengeluarankbTrx td {
        white-space: nowrap !important;
        vertical-align: middle;
    }

    #tablepengeluarankbTrx_wrapper {
        width: 100%;
    }

    .dataTables_scrollBody {
        overflow-x: auto !important;
    }

    div.dataTables_scrollHead table,
    div.dataTables_scrollBody table {
        margin-bottom: 0 !important;
    }

    /* Kolom angka: rata kanan + tabular supaya digit sejajar */
    #tablepengeluarankbTrx_wrapper th.text-end,
    #tablepengeluarankbTrx_wrapper td.text-end,
    #tablepengeluarankbTrx_wrapper .ratakanan {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        white-space: nowrap !important;
    }

    /* Kolom teks panjang: boleh turun baris agar tidak melebar berlebihan */
    #tablepengeluarankbTrx_wrapper td.col-keterangan {
        white-space: normal !important;
        word-break: break-word;
        min-width: 260px;
        max-width: 420px;
    }

    #tablepengeluarankbTrx_wrapper td.col-alamat {
        white-space: normal !important;
        word-break: break-word;
        min-width: 180px;
        max-width: 280px;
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
<?php echo $showUnfinish; ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<div class="row">
	<div class="col-sm-12">
		<div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="btn-group">
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-icon" data-bs-toggle="dropdown">
                        <?php echo 'Menu'; ?>
                    </button>
                    <div class="dropdown-menu">

                        <?php if (isset($dtl_akses['a_input']) && trim($dtl_akses['a_input']) === 't'): ?>
                            <a class="dropdown-item" href="<?= base_url('ka/finance/addPengeluaranKB') ?>">
                                <i class="fa fa-plus"></i><?php echo '   Input'; ?>
                            </a>
                            <a class="dropdown-item" href="<?= base_url('ka/finance/importPengeluaranKB') ?>">
                                <i class="fa fa-upload"></i><?php echo '   Import Data'; ?>
                            </a>
                        <?php endif; ?>

                        <!-- FILTER -->
                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#filter">
                            <i class="fa fa-filter"></i><?php echo '   Filter'; ?>
                        </a>

                        <!-- RELOAD -->
                        <a class="dropdown-item" href="#" onclick="reload_tablePengeluaranKBTrx()">
                            <i class="fa fa-refresh"></i><?php echo '   Reload'; ?>
                        </a>

                    </div>
                </div>
            </div><!-- /.card-header -->
			<div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="table-responsive"  style='overflow-x:auto;'>
                                <table id="tablepengeluarankbTrx" class="table table-bordered table-striped table-hover align-middle"  style="width:100%;" cellspacing="0">
                                    <thead class="text-center">
                                    <tr>
                                        <th style="min-width:45px; text-align:center; vertical-align:middle;">No.</th>
                                        <th style="min-width:60px; text-align:center; vertical-align:middle;">Action</th>
                                        <th style="min-width:140px; text-align:center; vertical-align:middle;">Docno</th>
                                        <th style="min-width:90px; text-align:center; vertical-align:middle;">Tanggal</th>
                                        <th style="min-width:90px; text-align:center; vertical-align:middle;">Supplier</th>
                                        <th style="min-width:150px; text-align:center; vertical-align:middle;">Nama Supplier</th>
                                        <th style="min-width:200px; text-align:center; vertical-align:middle;">Alamat Supplier</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Kota Supplier</th>
                                        <th style="min-width:80px; text-align:center; vertical-align:middle;">Mata Uang</th>
                                        <th class="text-end" style="min-width:100px; text-align:right; vertical-align:middle;">Kurs</th>
                                        <th style="min-width:90px; text-align:center; vertical-align:middle;">Kode PRK</th>
                                        <th style="min-width:160px; text-align:center; vertical-align:middle;">Nama PRK</th>
                                        <th class="text-end" style="min-width:140px; text-align:right; vertical-align:middle;">Nilai</th>
                                        <th style="min-width:280px; text-align:center; vertical-align:middle;">Keterangan</th>
                                        <th style="min-width:120px; text-align:center; vertical-align:middle;">Cost Center</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Status</th>
                                    </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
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


<script type="application/javascript" src="<?= base_url('assets/pagejs/finance/pengeluarankb.js') ?>?v=<?= is_file(FCPATH . 'assets/pagejs/finance/pengeluarankb.js') ? filemtime(FCPATH . 'assets/pagejs/finance/pengeluarankb.js') : time() ?>"></script>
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