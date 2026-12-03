<link rel="stylesheet" href="<?= base_url('assets/css/corp-form.css') ?>" />
<?php
    /* cache-buster : agar perubahan theme grid langsung terpakai (hindari CSS lama dari cache) */
    $lpb_theme_path = ROOTPATH . 'assets/pagejs/purchase/lpb/lpb_theme.css';
    $lpb_theme_ver  = is_file($lpb_theme_path) ? filemtime($lpb_theme_path) : date('Ymd');
?>
<link rel="stylesheet" href="<?= base_url('assets/pagejs/purchase/lpb/lpb_theme.css') ?>?v=<?= $lpb_theme_ver ?>">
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

/* ACCOUNTING TOOLBAR */
    .accounting-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;

        width: 100%;
        padding: 8px 15px;

        background: #f1f3f5;
        border-bottom: 1px solid #cfd4da;

        box-sizing: border-box;
    }

    .accounting-btn {
        min-width: 230px;
        height: 45px;

        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;

        border: none;
        border-radius: 6px;

        color: #ffffff;
        font-size: 14px;
        font-weight: bold;

        cursor: pointer;

        box-shadow: 0 2px 5px rgba(0,0,0,.20);

        transition: all .2s ease;
    }

    /* ================================
       LAPORAN JURNAL - BIRU
    ================================ */
    .btn-jurnal {
        background: linear-gradient(135deg, #1976d2, #0d47a1);
    }

    .btn-jurnal:hover {
        background: linear-gradient(135deg, #2196f3, #1565c0);
        transform: translateY(-2px);
    }

    /* ================================
       PEMBAYARAN - HIJAU
    ================================ */
    .btn-pembayaran {
        background: linear-gradient(135deg, #28a745, #146c2e);
    }

    .btn-pembayaran:hover {
        background: linear-gradient(135deg, #34c759, #198754);
        transform: translateY(-2px);
    }

    .accounting-btn:active {
        transform: translateY(1px);
        box-shadow: 0 1px 2px rgba(0,0,0,.20);
    }

    .accounting-btn i {
        font-size: 19px;
    }


    /*jurnal posting*/
    /* =========================================
   LAPORAN JURNAL - CORPORATE TABLE
========================================= */

    #modalLaporanJurnal .modal-content {
        border-radius: 4px;
        border: 1px solid #d6dce3;
    }

    #modalLaporanJurnal .modal-header {
        padding: 12px 20px;
    }

    #modalLaporanJurnal .modal-title {
        font-size: 16px;
        color: #343a40;
    }

    /* =========================================
       DATATABLE
    ========================================= */

    #tableLaporanJurnal {
        border-collapse: collapse !important;
        white-space: nowrap !important;
    }

    #tableLaporanJurnal thead th {
        background: #46533a;
        color: #ffffff;
        font-size: 12px;
        font-weight: 600;
        vertical-align: middle;
        white-space: nowrap !important;
        border-color: #59664c;
        padding: 9px 10px;
    }

    #tableLaporanJurnal tbody td {
        font-size: 12px;
        vertical-align: middle;
        white-space: nowrap !important;
        padding: 8px 10px;
    }

    /* Hover corporate */
    #tableLaporanJurnal tbody tr:hover {
        background-color: #f1f4f6 !important;
    }

    /* Nominal */
    #tableLaporanJurnal td.text-right {
        font-family: Consolas, "Courier New", monospace;
        font-weight: 500;
    }

    /* TOTAL ROW */
    #tableLaporanJurnal tbody tr.row-total td {
        background-color: #eef1e9 !important;
        font-weight: bold;
        border-top: 2px solid #46533a !important;
    }

    /* =========================================
       DATATABLE CONTROL
    ========================================= */

    #modalLaporanJurnal .dataTables_wrapper {
        font-size: 12px;
    }

    #modalLaporanJurnal .dataTables_filter input {
        border: 1px solid #ced4da;
        border-radius: 3px;
        height: 30px;
        padding: 5px 10px;
    }

    #modalLaporanJurnal .dataTables_length select {
        border: 1px solid #ced4da;
        border-radius: 3px;
        height: 30px;
    }

    /* Horizontal scroll */
    #modalLaporanJurnal .dataTables_scrollBody {
        border-bottom: 1px solid #dee2e6 !important;
    }
</style>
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
?>
<div class="row">
    <!-- left column -->
    <form action="<?= base_url('purchase/trans/finalEntryPO') ?>" method="post" id="formPO">
        <div class="col-md-12">
            <!-- jquery validation -->
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fa fa-file-text-o"></i> <?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Penerimaan Pembelian</h3>
                </div>
                <!-- /.card-header -->
                <!-- form start -->
                <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Penerimaan Pembelian
                            </div>
                            <div class="row">

                                <!-- LEFT COLUMN -->
                                <div class="col-md-3">

                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="form-group">
                                                <label for="cabang">Cabang / Job</label>
                                                <select name="cabang" id="cabang" class="form-control" required></select>
                                            </div>
                                        </div>

                                        
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label>No. Jurnal Penerimaan Pembelian</label>

                                                <div class="d-flex">
                                                    <input type="text"
                                                        name="prefix"
                                                        id="prefix"
                                                        class="form-control me-1"
                                                        maxlength="3"
                                                        style="text-transform: uppercase;"
                                                        pattern="[A-Z0-9]+">

                                                    <span class="px-2 align-self-center">/</span>

                                                    <input type="text"
                                                        name="infix"
                                                        id="infix"
                                                        class="form-control mx-1"
                                                        readonly>

                                                    <span class="px-2 align-self-center">/</span>

                                                    <input type="text"
                                                        name="sufix"
                                                        id="sufix"
                                                        class="form-control ms-1"
                                                        readonly>
                                                        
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
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="idtax">Pajak</label>
                                                <select name="idtax" id="idtax" class="form-control select2" required></select>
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
                                                        <?= isset($data['isinclusive']) && $data['isinclusive'] === 'YES' ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="isinclusive">
                                                        Inclusive
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6" >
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
                        Detail PO & Barang
                    </h3>

                    <div class="float-right d-flex align-items-center gap-2">
                        <!-- <button type="button"
                                class="btn btn-success btn-lg action-btn"
                                data-bs-toggle="tooltip"
                                title="Input Data"
                                onclick="btnInputDetail()">
                            <i class="fa fa-plus"></i>
                        </button>

                        <button type="button"
                                class="btn btn-warning btn-lg action-btn"
                                data-bs-toggle="tooltip"
                                title="Update Data"
                                onclick="btnUpdateDetail()">
                            <i class="fa fa-edit"></i>
                        </button>

                        <button type="button"
                                class="btn btn-danger btn-lg action-btn"
                                data-bs-toggle="tooltip"
                                title="Hapus Data"
                                onclick="btnDeleteDetail()">
                            <i class="fa fa-trash"></i>
                        </button> -->


                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="lpb-grid-toolbar">
                                <label class="mr-2 mb-0">Search:</label>
                                <input type="text" id="lpbDetailSearch" class="form-control form-control-sm" style="width:280px;" placeholder="Cari PO / barang / batch / gudang..." autocomplete="off">
                                <span class="ml-3"><i class="fa fa-list-ol"></i> Total: <strong id="lpbDetailRowCount">0</strong> baris</span>
                            </div>
                            <div class="lpb-detail-scroll">
                                <table id="lpbGrid" class="table table-bordered table-striped">
                                    <thead>
                                    <tr>
                                        <th class="lpb-sortable" data-key="docnopo" style="min-width:180px;">PO</th>
                                        <th class="lpb-sortable" data-key="idbarang" style="min-width:80px;">ID Barang</th>
                                        <th class="lpb-sortable" data-key="nmbarang" style="min-width:380px;">Nama Barang</th>
                                        <th class="lpb-sortable" data-key="capexno" style="min-width:130px;">No. Capex</th>
                                        <th class="lpb-sortable" data-key="idgudang" style="min-width:100px;">Gudang</th>
                                        <th class="lpb-sortable" data-key="batch" style="min-width:150px;">Batch</th>
                                        <th class="lpb-sortable text-center" data-key="etd" style="min-width:100px;">ETD</th>
                                        <th class="lpb-sortable" data-key="etdnotes" style="min-width:140px;">ETD Notes</th>
                                        <th class="lpb-sortable text-center" data-key="unit" style="min-width:80px;">Satuan</th>
                                        <th class="lpb-sortable text-end" data-key="qty" style="min-width:100px;">Qty</th>
                                        <th class="lpb-sortable text-end" data-key="harga" style="min-width:120px;">Harga</th>
                                        <th class="lpb-sortable text-end" data-key="nilai" style="min-width:120px;">Nilai</th>
                                        <th class="lpb-sortable text-end" data-key="nilaikonversi" style="min-width:130px;">Nilai (IDR)</th>
                                        <th class="lpb-sortable" data-key="descriptionpo" style="min-width:300px;">Keterangan PO</th>
                                        <th class="lpb-sortable" data-key="descriptionpp" style="min-width:300px;">Keterangan PP</th>
                                        <th style="min-width:110px;">Status</th>
                                    </tr>
                                    </thead>
                                    <tbody id="lpbGridBody">
                                    </tbody>
                                    <tfoot>
                                    <tr>
                                        <td colspan="9" class="text-right">GRAND TOTAL :</td>
                                        <td class="text-end" id="lpbDetailTotalQty">0.00</td>
                                        <td></td>
                                        <td class="text-end" id="lpbDetailTotalNilai">0.00</td>
                                        <td class="text-end" id="lpbDetailTotalNilaiIdr">0.00</td>
                                        <td colspan="3"></td>
                                    </tr>
                                    </tfoot>
                                </table>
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
                                                <div class="col-md-4 text-end">
                                                    <label for="dpp" class="mt-2">DPP</label>
                                                </div>
                                                <div class="col-md-8">
                                                    <input type="text"
                                                        name="dpp"
                                                        id="dpp"
                                                        class="form-control ratakanan lpb-view-money"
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
                                                <div class="col-md-4 text-end">
                                                    <label for="jumlahpajak" class="mt-2">Jumlah Pajak</label>
                                                </div>
                                                <div class="col-md-8">
                                                    <input type="text"
                                                        name="jumlahpajak"
                                                        id="jumlahpajak"
                                                        class="form-control ratakanan lpb-view-money"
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
                                                <div class="col-md-4 text-end">
                                                    <label for="total" class="mt-2">Total</label>
                                                </div>
                                                <div class="col-md-8">
                                                    <input type="text"
                                                        name="total"
                                                        id="total"
                                                        style="font-weight: bold;"
                                                        class="form-control ratakanan lpb-view-money"
                                                        readonly>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- <div class="col-md-12">
                                    <div class="form-group text-end">
                                        <button type="button" class="btn btn-primary text-white">
                                            <i class="fa fa-money"></i> Down Payment
                                        </button>
                                    </div>
                                </div> -->
                            </div>
                        </div>
                    </div>
                    <!-- <hr> -->

                </div>
                <div class="card-footer bg-light">
                    <a href="<?= base_url('purchase/trans/lpb') ?>"
                        class="btn btn-default btn-lg">
                        <i class="fa fa-arrow-left mr-2"></i>
                        Kembali
                    </a>

                    <button type="button"
                            id="btnLaporanJurnal"
                            class="btn btn-primary btn-lg ms-2">
                        <i class="fa fa-book"></i> Laporan Jurnal Transaksi
                    </button>
                </div>
                
            </div>
        </div>
    </form>
        <!-- /.card -->
    <!--/.col (left) -->
    <!-- right column -->
    <div class="accounting-toolbar">

        <button class="accounting-btn btn-pembayaran" id="btnPembayaran">
            <i class="fas fa-money-bill-wave"></i>
            <span>Pembayaran</span>
        </button>

    </div>
    <!--/.col (right) -->
</div>
</div><!-- /.corp-form-container -->




<!-- ================= MODAL TAX DETAIL ================= -->
<div class="modal fade" id="modalDetailLPB" tabindex="-1" role="dialog" aria-labelledby="modalDetailLPBLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="modalDetailLPBLabel">
                    </i> Input Item Detail
                </h5>
                <button type="button" class="close text-white" data-bs-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <!-- FORM -->
            <form id="formLPBDetail">
                <div class="modal-body">

                    <!-- hidden -->
                    <input type="hidden" name="idurut" id="idurut">
                    <input type="hidden" name="docno" id="docno">
                    <!-- <input type="hidden" name="status" id="status" value="P">
                    <input type="hidden" name="chold" id="chold" value="NO"> -->

                    <!-- ROW 1 -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>PP</label>
                                <select name="docnopp" id="docnopp"
                                        class="form-control select2"
                                        style="width:100%"></select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FOOTER -->
                <div class="modal-footer bg-light">
                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                            onclick="$('#modalDetailLPB').modal('hide')">
                        <i class="fa fa-times"></i> Batal
                    </button>

                    <button type="button"
                            class="btn btn-primary"
                            onclick="saveLPBDetail()">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade" id="modalUpdateLPB" tabindex="-1" role="dialog" aria-labelledby="modalUpdateLPBLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="modalUpdateLPBLabel">
                    </i> Edit Item Detail
                </h5>
                <button type="button" class="close text-white" data-bs-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <!-- FORM -->
            <form id="formLPBUpdate">
                <div class="modal-body">

                    <!-- hidden -->
                    <input type="hidden" name="idurut" id="idurut">
                    <input type="hidden" name="uniqueid" id="uniqueid">
                    <input type="hidden" name="docno" id="docno">
                    <!-- <input type="hidden" name="status" id="status" value="P">
                    <input type="hidden" name="chold" id="chold" value="NO"> -->

                    <!-- ROW 1 -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>PP</label>
                                <input name="docnoppmodal" id="docnoppmodal"
                                        class="form-control"
                                        style="width:100%" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>ID Barang</label>
                                <input name="idbarang" id="idbarang"
                                        class="form-control"
                                        style="width:100%" readonly>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Nama Barang</label>
                                <input type="text"
                                        name="nmbarang"
                                        id="nmbarang"
                                        class="form-control"
                                        placeholder="Nama Barang"
                                        style="text-transform:uppercase" readonly>
                            </div>
                        </div>
                    </div>

                    <!-- ROW 2 -->
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Satuan</label>
                                <input name="unit" id="unit"
                                        class="form-control select2"
                                        style="width:100%" readonly>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Quantity</label>
                                <input type="text"
                                        name="qty"
                                        id="qty"
                                        class="form-control jtsseparator ratakanan"
                                        placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Bonus Quantity</label>
                                <input type="text"
                                        name="qtybonus"
                                        id="qtybonus"
                                        class="form-control jtsseparator ratakanan"
                                        placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Harga</label>
                                <input type="text"
                                        name="harga"
                                        id="harga"
                                        class="form-control jtsseparator ratakanan"
                                        placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Multi Disc (%)</label>
                                <input type="text"
                                        name="multidisc"
                                        id="multidisc"
                                        class="form-control jtsseparator ratakanan"
                                        placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Nilai</label>
                                <input type="text"
                                        name="nilai"
                                        id="nilai"
                                        class="form-control jtsseparator ratakanan"
                                        readonly
                                        placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Keterangan LPB</label>
                                <textarea type="text"
                                        name="descriptionpo"
                                        rows="4"
                                        style="text-transform: uppercase;"
                                        id="descriptionpo"
                                        class="form-control"></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Keterangan PP</label>
                                <textarea type="text"
                                        name="descriptionpp"
                                        rows="4"
                                        style="text-transform: uppercase;"
                                        id="descriptionpp"
                                        class="form-control" readonly></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FOOTER -->
                <div class="modal-footer bg-light">
                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                            onclick="$('#modalUpdateLPB').modal('hide')">
                        <i class="fa fa-times"></i> Batal
                    </button>

                    <button type="button"
                            class="btn btn-primary"
                            onclick="saveLPBDetail()">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade"
     id="modalLaporanJurnal"
     tabindex="-1"
     aria-labelledby="modalLaporanJurnalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header">

                <h5 class="modal-title" id="modalLaporanJurnalLabel">
                    <i class="fa fa-book"></i>
                    Laporan Jurnal Transaksi LPB
                </h5>

                <!-- BOOTSTRAP 5 CLOSE -->
                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>

            </div>


            <!-- BODY -->
            <div class="modal-body">

                <div class="table-responsive">

                    <table id="tableLaporanJurnal"
                           class="table table-bordered table-striped table-hover w-100">

                        <thead>

                        <tr>

                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Doc No</th>
                            <th>Supplier</th>

                            <th>COA</th>
                            <th>Nama Perkiraan</th>

                            <th class="text-end">Debet</th>
                            <th class="text-end">Kredit</th>

                        </tr>

                        </thead>

                        <tbody></tbody>

                    </table>

                </div>

            </div>


            <!-- FOOTER -->
            <div class="modal-footer">

                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                    Close

                </button>

            </div>

        </div>

    </div>

</div>


<!-- Modal Laporan Jurnal Transaksi NDK -->
<div class="modal fade"
     id="modalLaporanJurnalNDK"
     tabindex="-1"
     aria-labelledby="modalLaporanJurnalNDKLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="modalLaporanJurnalNDKLabel">
                    <i class="fa fa-book"></i>
                    Laporan Jurnal Transaksi NDK
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>
            </div>

            <div class="modal-body">

                <div class="table-responsive">
                    <table id="tableLaporanJurnalNDK"
                           class="table table-bordered table-striped table-hover w-100">

                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Doc No</th>
                            <th>Supplier</th>
                            <th>COA</th>
                            <th>Nama Perkiraan</th>
                            <th class="text-end">Debet</th>
                            <th class="text-end">Kredit</th>
                        </tr>
                        </thead>

                        <tbody>
                        </tbody>

                    </table>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Close
                </button>
            </div>

        </div>
    </div>
</div>
<script type="text/javascript">window.LPB_DTL_ROWS = <?= json_encode($dtldetail ?? []) ?>;</script>
<?php
    /* cache-buster : memastikan browser memakai versi terbaru file JS detail LPB. */
    $lpb_dtl_grid_path = ROOTPATH . 'assets/pagejs/purchase/lpb/lpb_detail_grid.js';
    $lpb_dtl_grid_ver  = is_file($lpb_dtl_grid_path) ? filemtime($lpb_dtl_grid_path) : date('Ymd');

    $lpb_dtl_js_path = ROOTPATH . 'assets/pagejs/purchase/lpb_detail.js';
    $lpb_dtl_js_ver  = is_file($lpb_dtl_js_path) ? filemtime($lpb_dtl_js_path) : date('Ymd');
?>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/lpb/lpb_detail_grid.js') ?>?v=<?= $lpb_dtl_grid_ver ?>"></script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/lpb_detail.js') ?>?v=<?= $lpb_dtl_js_ver ?>"></script>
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