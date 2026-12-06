<style>
    .badge-cetak{
        background-color: #b73fff;
    }

    /* Layout header: menu kiri, tombol manual kanan */
    .card-header.pp-card-header{
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    /* Netralkan clearfix ::after bawaan AdminLTE agar tidak jadi flex item ketiga
       (penyebab tombol terdorong ke tengah) */
    .card-header.pp-card-header::before,
    .card-header.pp-card-header::after{
        content: none;
        display: none;
    }
    .card-header.pp-card-header .pp-manual-wrap{
        margin-left: auto;
        display: flex;
        align-items: center;
    }

    /* Tombol User Manual (fresh look) */
    .btn-user-manual{
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px 10px 20px;
        border: 0;
        border-radius: 999px;
        font-size: 14.5px;
        font-weight: 600;
        line-height: 1.5;
        letter-spacing: .2px;
        color: #ffffff;
        background-image: linear-gradient(120deg, #4f46e5 0%, #7c3aed 45%, #db2777 100%);
        background-size: 190% 190%;
        background-position: 0% 50%;
        box-shadow: 0 4px 12px rgba(99, 102, 241, .35);
        text-decoration: none;
        transition: background-position .45s ease, box-shadow .25s ease, transform .2s ease;
    }
    .btn-user-manual:hover,
    .btn-user-manual:focus{
        color: #ffffff;
        background-position: 100% 50%;
        box-shadow: 0 6px 18px rgba(124, 58, 237, .45);
        transform: translateY(-1px);
        text-decoration: none;
    }
    .btn-user-manual:active{
        transform: translateY(0);
        box-shadow: 0 3px 8px rgba(99, 102, 241, .35);
    }
    .btn-user-manual .manual-icon{
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .25);
        font-size: 12px;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .18);
    }
    .btn-user-manual .manual-tag{
        padding: 1px 7px;
        border-radius: 999px;
        background: rgba(255, 255, 255, .25);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .6px;
        text-transform: uppercase;
    }
    @media (max-width: 575.98px){
        .btn-user-manual .manual-tag{ display: none; }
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
<div class="row">
	<div class="col-sm-12">
		<div class="card">
            <div class="card-header pp-card-header">
                <div class="btn-group">
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-icon" data-bs-toggle="dropdown"><?php echo 'Menu'; ?>
                    </button>
                    <div class="dropdown-menu">
                        <?php if (isset($dtl_akses['a_input']) && trim($dtl_akses['a_input']) === 't'): ?>
                            <a class="dropdown-item" 
                            href="<?= base_url('purchase/trans/addPP') ?>"
                            onclick="return guardPeriodeTutup(event)">
                                <i class="fa fa-plus"></i> Input
                            </a>
                        <?php endif; ?>
                            <a class="dropdown-item" data-bs-toggle="modal" data-bs-target="#filter"  href="#"><i class="fa fa-filter"></i><?php echo '   Filter'; ?></a>
                        <a class="dropdown-item" href="#"  onclick="reload_tablePPTrx()"><i class="fa fa-refresh"></i><?php echo '    Reload'; ?> </a>
                    </div>
                </div>
                <div class="pp-manual-wrap">
                    <a href="<?= base_url('assets/attachment/User_Manual_Permintan_Pembelian.pdf') ?>"
                       class="btn-user-manual"
                       target="_blank"
                       rel="noopener noreferrer"
                       title="Buka User Manual Permintaan Pembelian (PDF)">
                        <span class="manual-icon"><i class="fa fa-book"></i></span>
                        <span>User Manual</span>
                        <span class="manual-tag">PDF</span>
                    </a>
                </div>
            </div><!-- /.card-header -->
            <ul class="nav nav-tabs" id="ppTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" 
                            id="pp-tab" 
                            data-bs-toggle="tab" 
                            data-bs-target="#pp-content" 
                            type="button" 
                            role="tab">
                        Permintaan Pembelian
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" 
                            id="pending-tab" 
                            data-bs-toggle="tab" 
                            data-bs-target="#pending-content" 
                            type="button" 
                            role="tab">
                        Daftar PP Belum Approve
                        <?php $pendingCountInit = (int) ($pendingCount ?? 0); ?>
                        <span class="badge <?= $pendingCountInit > 0 ? 'bg-danger' : '' ?> ms-1"
                              id="pending-count"
                              <?= $pendingCountInit > 0 ? '' : 'style="display:none;"' ?>><?= $pendingCountInit ?></span>
                    </button>
                </li>
            </ul>
			<div class="card-body">
                <div class="tab-content" id="ppTabContent">
                    <div class="tab-pane fade show active" id="pp-content" role="tabpanel">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="body table-responsive" style='overflow-x:scroll;' cellspacing="0" width="100%">
                                    <table id="tableppTrx" class="table table-bordered table-striped" >
                                        <thead class="text-center">
                                            <tr>
                                                <th style="min-width:10px; text-align:center; vertical-align:middle;">No.</th>
                                                <th style="min-width:10px; text-align:center; vertical-align:middle;">Action</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">No. Doc</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal</th>
                                                <th style="min-width:50px; text-align:center; vertical-align:middle;">Pemohon</th>
                                                <th style="min-width:400px; text-align:center; vertical-align:middle;">Remark</th>
                                                <th style="min-width:150px; text-align:center; vertical-align:middle;">Cabang/Job</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Input By</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Input Date</th>
                                        <th style="min-width:100px; text-align:center; vertical-align:middle;">Update Date</th><th style="min-width:80px; text-align:center; vertical-align:middle;">Status</th>
                                        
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
                                                <div class='d-flex justify-content-end mb-2'>
                            <?php if (isset($dtl_akses['a_approve1']) && trim($dtl_akses['a_approve1']) === 't'): ?>
                            <button type='button' id='btn-approve-selected-pp' class='btn btn-success' disabled>
                                <i class='fa fa-check-circle'></i> Approve Terpilih <span id='count-selected-pp'>0</span>
                            </button>
                            <?php endif; ?>
                        </div>
<div class="row">
                            <div class="col-md-12">
                                <div class="body table-responsive" style='overflow-x:scroll;' cellspacing="0" width="100%">
                                    <table id="tableppapprvTrx" class="table table-bordered table-striped" >
                                        <thead class="text-center">
                                            <tr>
                                                <th style='min-width:20px; text-align:center; vertical-align:middle;'><input type='checkbox' id='check-all-pp'></th>
                                                <th style="min-width:10px; text-align:center; vertical-align:middle;">No.</th>
                                                <th style="min-width:10px; text-align:center; vertical-align:middle;">Action</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">No. Doc</th>
                                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Tanggal</th>
                                                <th style="min-width:50px; text-align:center; vertical-align:middle;">Pemohon</th>
                                                <th style="min-width:400px; text-align:center; vertical-align:middle;">Remark</th>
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
                                        <option value="PO">DITARIK PO</option>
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


<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/pp.js') ?>?v=20260112"></script>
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