<style>
    /* Balance Order — gaya grid mengikuti monitoring Sales Order */
    #tablesalesorderBO {
        font-family: "Segoe UI", Arial, sans-serif !important;
    }

    #tablesalesorderBO thead th {
        font-weight: 700;
        font-size: 11.5px;
        vertical-align: middle;
        white-space: nowrap;
        padding: 9px 8px !important;
    }

    #tablesalesorderBO tbody td {
        font-size: 12px;
        vertical-align: middle;
        line-height: 1.35;
        padding: 7px 8px !important;
    }

    #tablesalesorderBO tbody td:nth-child(1),
    #tablesalesorderBO tbody td:nth-child(2),
    #tablesalesorderBO tbody td:nth-child(3),
    #tablesalesorderBO tbody td:nth-child(4),
    #tablesalesorderBO tbody td:nth-child(5),
    #tablesalesorderBO tbody td:nth-child(7),
    #tablesalesorderBO tbody td:nth-child(9),
    #tablesalesorderBO tbody td:nth-child(10),
    #tablesalesorderBO tbody td:nth-child(11) {
        white-space: nowrap;
    }

    #tablesalesorderBO tbody td:nth-child(1),
    #tablesalesorderBO thead th:nth-child(1) {
        text-align: center;
    }

    #tablesalesorderBO tbody td:nth-child(3) {
        font-weight: 700;
        color: #1e3a5f;
    }

    /* Kolom No. PO Customer */
    #tablesalesorderBO tbody td:nth-child(4) {
        color: #0f766e;
        font-weight: 600;
    }

    #tablesalesorderBO .so-bo-cust b {
        display: block;
    }

    #tablesalesorderBO .so-bo-sub {
        font-size: 10.5px;
        color: #64748b;
        white-space: nowrap;
    }

    /* Link nomor Delivery Order -> popup informasi pengiriman */
    #tablesalesorderBO .so-bo-do-link {
        color: #1d4ed8;
        font-weight: 600;
        text-decoration: none;
        border-bottom: 1px dashed #94a3b8;
        cursor: pointer;
    }

    #tablesalesorderBO .so-bo-do-link:hover {
        color: #b91c1c;
        border-bottom-color: #b91c1c;
    }

    /* Popup Informasi Delivery Order */
    #modalDeliveryOrderInfo .so-do-info {
        font-size: 12.5px;
        margin-bottom: 12px;
    }

    #modalDeliveryOrderInfo .so-do-info th {
        width: 135px;
        font-weight: 600;
        color: #475569;
        padding: 3px 8px 3px 0;
        vertical-align: top;
        white-space: nowrap;
    }

    #modalDeliveryOrderInfo .so-do-info td {
        padding: 3px 8px 3px 0;
        vertical-align: top;
    }

    #modalDeliveryOrderInfo .table-do-dtl th,
    #modalDeliveryOrderInfo .table-do-dtl td {
        font-size: 12px;
        vertical-align: middle;
        padding: 5px 6px !important;
    }

    #modalDeliveryOrderInfo .table-do-dtl tfoot th {
        background: #f1f5f9;
        font-size: 12px;
    }

    /* Tombol Justifikasi Tolerance — font hitam */
    #btnJustifikasiTolerance,
    #btnJustifikasiTolerance i {
        color: #000 !important;
    }

    #tablesalesorderBO .so-bo-balance {
        font-weight: 700;
        color: #b45309;
    }

    #tablesalesorderBO .so-bo-balance-done {
        font-weight: 700;
        color: #15803d;
    }

    #tablesalesorderBO_wrapper .dataTables_filter input,
    #tablesalesorderBO_wrapper .dataTables_length select {
        font-family: "Segoe UI", Arial, sans-serif;
        font-size: 12.5px;
    }

    .so-bo-toolbar .form-control-sm,
    .so-bo-toolbar .form-select-sm {
        font-size: 12.5px;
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
            <div class="card-header">
                <div class="btn-group">
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-icon" data-bs-toggle="dropdown"><?php echo 'Menu'; ?>
                    </button>
                    <div class="dropdown-menu">
                        <a class="dropdown-item" href="<?= base_url('sales/postsales/salesorder') ?>"><i class="fa fa-arrow-left"></i><?php echo '   Kembali ke Sales Order'; ?></a>
                        <a class="dropdown-item" href="#" onclick="reload_tableSalesOrderBO()"><i class="fa fa-refresh"></i><?php echo '   Reload'; ?> </a>
                    </div>
                </div>
                <button type="button" class="btn btn-warning btn-sm" id="btnJustifikasiTolerance" style="margin-left:6px;">
                    <i class="fa fa-balance-scale"></i> Justifikasi Tolerance
                </button>
                <span class="badge badge-info align-middle" id="so-bo-selected" style="margin-left:10px;font-size:11.5px;">0 baris dipilih</span>
            </div><!-- /.card-header -->
            <div class="card-body">
                <div class="row so-bo-toolbar" style="margin-bottom:12px;">
                    <div class="col-md-4">
                        <select class="form-select form-select-sm" id="f_status_dtl" title="Filter status justifikasi tolerance">
                            <option value="OUT" selected>Outstanding (belum justifikasi)</option>
                            <option value="C">Sudah Justifikasi Tolerance</option>
                            <option value="ALL">Semua Status</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fa fa-random"></i> Ubah Status Terpilih
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="#" onclick="applyStatusSalesOrderDtl('C');"><i class="fa fa-lock"></i> Tutup Baris (Justifikasi)</a>
                                <a class="dropdown-item" href="#" onclick="applyStatusSalesOrderDtl('F');"><i class="fa fa-unlock"></i> Aktifkan Kembali</a>
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm" style="margin-left:6px;" onclick="reload_tableSalesOrderBO()">
                            <i class="fa fa-search"></i> Tampilkan
                        </button>
                    </div>
                </div>
                <div class="table-responsive" style="overflow-x:auto;">
                    <table id="tablesalesorderBO" class="table table-bordered table-striped" style="width:100%;" cellspacing="0">
                        <thead class="text-center">
                            <tr>
                                <th style="min-width:35px; text-align:center; vertical-align:middle;"><input type="checkbox" id="so-bo-check-all"></th>
                                <th style="min-width:45px; text-align:center; vertical-align:middle;">No</th>
                                <th style="min-width:130px; text-align:center; vertical-align:middle;">No. SO</th>
                                <th style="min-width:135px; text-align:center; vertical-align:middle;">No. PO Cust</th>
                                <th style="min-width:95px; text-align:center; vertical-align:middle;">Tanggal</th>
                                <th style="min-width:190px; text-align:center; vertical-align:middle;">Customer</th>
                                <th style="min-width:140px; text-align:center; vertical-align:middle;">Kode Barang</th>
                                <th style="min-width:190px; text-align:center; vertical-align:middle;">Nama Barang</th>
                                <th style="min-width:70px; text-align:center; vertical-align:middle;">Grade</th>
                                <th style="min-width:80px; text-align:center; vertical-align:middle;">Size</th>
                                <th style="min-width:65px; text-align:center; vertical-align:middle;">Satuan</th>
                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Qty SO</th>
                                <th style="min-width:105px; text-align:center; vertical-align:middle;">Delivery 1</th>
                                <th style="min-width:105px; text-align:center; vertical-align:middle;">Delivery 2</th>
                                <th style="min-width:105px; text-align:center; vertical-align:middle;">Delivery 3</th>
                                <th style="min-width:105px; text-align:center; vertical-align:middle;">Delivery 4</th>
                                <th style="min-width:105px; text-align:center; vertical-align:middle;">Delivery 5</th>
                                <th style="min-width:110px; text-align:center; vertical-align:middle;">Total Kirim</th>
                                <th style="min-width:110px; text-align:center; vertical-align:middle;">Balance Order</th>
                                <th style="min-width:100px; text-align:center; vertical-align:middle;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div><!-- /.card-body -->
        </div><!-- /.card -->
    </div>
</div>

                </div>


<!--Modal Justifikasi Tolerance-->
<div class="modal fade" id="modalJustifikasiTolerance">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="form-justifikasi-tolerance">
                <div class="modal-header">
                    <h4 class="modal-title">Justifikasi Tolerance Balance Order</h4>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">Baris Detail Terpilih</label>
                                <div class="col-sm-12">
                                    <textarea class="form-control input-sm" id="jt_items_preview" rows="4" readonly style="font-size:12px;background:#f8fafc;"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">Status Setelah Justifikasi</label>
                                <div class="col-sm-12">
                                    <select class="form-control input-sm" id="jt_status">
                                        <option value="C" selected>TUTUP BARIS (JUSTIFIKASI TOLERANCE)</option>
                                        <option value="F">TETAP AKTIF (CATAT JUSTIFIKASI SAJA)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group input-sm">
                                <label class="label-form col-sm-12">Justifikasi / Alasan Tolerance <span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <textarea class="form-control input-sm" id="jt_justifikasi" name="justifikasi" rows="4" maxlength="500" placeholder="Contoh: sisa qty di bawah tolerance 2% disetujui oleh Manager Penjualan"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-warning" id="btn-save-justifikasi">
                        <i class="fa fa-save"></i> Simpan Justifikasi
                    </button>
                </div>
            </form>
        </div>
        <!-- /.modal-content -->
    </div>
    <!-- /.modal-dialog -->
</div>
<!-- /.modal -->

<!--Modal Informasi Delivery Order (klik nomor DO pada kolom Delivery)-->
<div class="modal fade" id="modalDeliveryOrderInfo">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title"><i class="fa fa-truck"></i> Informasi Delivery Order</h4>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modal-do-body">
                <div class="text-center text-muted" style="padding:20px 0;">
                    <i class="fa fa-spinner fa-spin"></i> Memuat data...
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <small class="text-muted" id="modal-do-footer-info"></small>
                <button type="button" class="btn btn-default" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
        <!-- /.modal-content -->
    </div>
    <!-- /.modal-dialog -->
</div>
<!-- /.modal -->

<?php
$boJsRel = 'assets/pagejs/sales/postsales/salesorder/balance_order.js';
$boJsAbs = (defined('FCPATH') ? FCPATH : '') . $boJsRel;
$boJsVer = is_file($boJsAbs) ? filemtime($boJsAbs) : time();
?>
<script type="application/javascript" src="<?= base_url($boJsRel) ?>?v=<?= $boJsVer ?>"></script>

