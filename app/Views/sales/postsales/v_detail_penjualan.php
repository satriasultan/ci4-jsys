<?= $this->include('sales/postsales/_corp_theme') ?>
<div class="corp-form-container">

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-6">
                <h1 class="m-0"><?php echo ucwords(strtolower(trim($title)));?></h1>
            </div>
            <div class="col-sm-6 d-flex justify-content-end align-items-center">
                <div style="margin-right: 10px; font-size: 13px;">Menu ID <?php echo $version; ?></div>
                <ol class="breadcrumb mb-0">
                    <input type="hidden" id="classmenu" value="<?= str_replace('.','_',$kodemenu) ?>">
                    <?php foreach ($y as $y1) { ?>
                        <?php if( trim($y1->kodemenu)!=trim($kodemenu)) { ?>
                            <li class="breadcrumb-item"><a href="<?php echo base_url( trim($y1->linkmenu)) ; ?>"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></a></li>
                        <?php } else { ?>
                            <li class="breadcrumb-item active"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></li>
                        <?php } ?>
                    <?php } ?>
                </ol>
            </div>
        </div>
    </div>
</div>
<?php echo $message;?>
<?php
    $isIT = isset($userinfo['rolename']) && trim($userinfo['rolename']) === 'IT';
    $disabled = $isIT ? '' : 'disabled';
?>
<div class="row">
    <!-- left column -->
    <form action="<?= base_url('sales/postsales/finalEntryPenjualan') ?>" method="post" id="formPO">
        <div class="col-md-12">
            <!-- jquery validation -->
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Penjualan</h3>
                </div>
                <!-- /.card-header -->
                <!-- form start -->
                <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Master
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
                                                <label>No. Jurnal Penjualan</label>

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
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="jthtempo">Jatuh Tempo</label>
                                                <div class="input-group">
                                                    <input type="text"
                                                        name="jthtempo"
                                                        id="jthtempo"
                                                        class="form-control ratakanan jaccseparator"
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
                                                <label for="kdcustomer">Customer</label>
                                                <select name="kdcustomer" id="kdcustomer" class="form-control select2" required></select>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="alamatcustomer">Alamat Customer</label>
                                                <textarea name="alamatcustomer"
                                                    id="alamatcustomer"
                                                    class="form-control"
                                                    rows="2"
                                                    placeholder="Alamat Customer"
                                                    style="text-transform:uppercase;"></textarea>
                                            </div>
                                        </div>
                                        <div class="col-md-12" style="margin-top: -27px;">
                                            <div class="form-group">
                                                <label for="kdcustomerdeliv">Deliver To</label>
                                                <select name="kdcustomerdeliv" id="kdcustomerdeliv" class="form-control select2" required></select>
                                            </div>
                                        </div>
                                        <div class="col-md-12" style="margin-top: -17px;">
                                            <div class="form-group">
                                                <label for="alamatcustomerdeliv">Alamat Kirim Ke</label>
                                                <textarea name="alamatcustomerdeliv"
                                                    id="alamatcustomerdeliv"
                                                    class="form-control"
                                                    rows="2"
                                                    placeholder="Alamat Kirim Ke"
                                                    style="text-transform:uppercase;"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="row">
                                        <!-- <div class="col-md-6" >
                                            <div class="form-group">
                                                <label for="gradecustomer">Grade Actual</label>
                                                <input name="gradecustomer"
                                                    id="gradecustomer"
                                                    class="form-control"
                                                    type="text"
                                                    placeholder="Grade Actual" disabled
                                                    style="text-transform:uppercase;">
                                            </div>
                                        </div> -->
                                        <!-- <div class="col-md-6" style="margin-top: 27px;">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-warning" title="Change Grade Temp.">
                                                    <i class="fa fa-edit"></i> Change Grade Temp.
                                                </button>
                                            </div>
                                        </div> -->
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
                                                        class="form-control ratakanan jaccseparator"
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
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="kdsalesman">Salesman</label>
                                                <select name="kdsalesman" id="kdsalesman" class="form-control" required>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-3" style="margin-top: 30px;">
                                            <div class="form-group">
                                                <!-- Radio untuk Interngroup -->
                                                <div class="form-check">
                                                    <input class="form-check-input" 
                                                        type="checkbox" 
                                                        name="isopenprice" 
                                                        id="isopenprice"
                                                        <?= isset($data['isopenprice']) && $data['isopenprice'] === 'YES' ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="isopenprice">
                                                        Open Price
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                            </div>

                        </div>
                </div>
            </div>

<style type="text/css">
    /* Grid detail Penjualan — kolom disamakan dengan grid input (addPenjualan) */
    #tabpenjualandtl {
        min-width: 1500px !important;
    }

    #tabpenjualandtl thead th.pj-col-item {
        min-width: 140px !important;
    }

    #tabpenjualandtl thead th.pj-col-unit {
        width: 72px !important;
        min-width: 72px !important;
    }

    /* Kolom Item SJ / DO (4) dan Item (5): kode barang tebal + nama barang */
    #tabpenjualandtl tbody td:nth-child(4),
    #tabpenjualandtl tbody td:nth-child(5) {
        min-width: 140px !important;
        white-space: normal !important;
        line-height: 1.2 !important;
    }

    #tabpenjualandtl tbody td:nth-child(4) strong,
    #tabpenjualandtl tbody td:nth-child(5) strong {
        display: block;
    }

    #tabpenjualandtl tbody td:nth-child(4) small,
    #tabpenjualandtl tbody td:nth-child(5) small {
        display: block;
        font-size: 11px;
        line-height: 1.15;
    }

    /* Kolom Satuan */
    #tabpenjualandtl tbody td.pj-col-unit-cell {
        width: 72px !important;
        min-width: 72px !important;
        white-space: nowrap;
    }

    /* Kolom Stok: angka rata kanan */
    #tabpenjualandtl tbody td:nth-child(15) {
        white-space: nowrap;
    }
</style>

            <div class="card mt-3 card-primary">
                <div class="card-header clearfix">
                    <h3 class="card-title">
                        Detail Barang
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="table-responsive" style="overflow-x: auto;">
                                <table id="tabpenjualandtl" class="table table-bordered table-striped sales-dtl-table" style="width:100%;" cellspacing="0">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th width="30">
                                                <input type="checkbox" id="checkAll">
                                            </th>
                                            <th>No. SJ / DO</th>
                                            <th>SO</th>
                                            <th class="pj-col-item">Item SJ / DO</th>
                                            <th class="pj-col-item">Item</th>
                                            <th>Principal</th>
                                            <th>Gudang</th>
                                            <th>Spec</th>
                                            <th class="pj-col-unit">Satuan</th>
                                            <th>Qty</th>
                                            <th>Harga</th>
                                            <th>Multi Disc</th>
                                            <th>Nilai</th>
                                            <th>Keterangan</th>
                                            <th>Stok</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="row" style="margin-top: 10px;">
                        <div class="col-md-6">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="keterangan">Keterangan</label>
                                        <textarea name="keterangan"
                                            id="keterangan"
                                            class="form-control"
                                            rows="3"
                                            placeholder="Keterangan"
                                            style="text-transform:uppercase;"></textarea>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="carabayar">Cara Bayar</label>
                                        <input name="carabayar"
                                            id="carabayar"
                                            class="form-control"
                                            type="text"
                                            maxlength="30"
                                            placeholder="Cara Bayar"
                                            style="text-transform:uppercase;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="row">
                                <div class="col-md-12 ">
                                    <div class="col-md-4" style="float: right;">
                                        <div class="form-group mb-2">
                                            <div class="row">
                                                <div class="col-md-6 text-end">
                                                    <label for="dpp" class="mt-2">DPP</label>
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="text"
                                                        name="dpp"
                                                        id="dpp"
                                                        class="form-control jaccseparator ratakanan"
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
                                                <div class="col-md-6 text-end">
                                                    <label for="jumlahpajak" class="mt-2">Jumlah Pajak</label>
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="text"
                                                        name="jumlahpajak"
                                                        id="jumlahpajak"
                                                        class="form-control jaccseparator ratakanan"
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
                                                <div class="col-md-6 text-end">
                                                    <label for="total" class="mt-2">Total</label>
                                                </div>
                                                <div class="col-md-6">
                                                    <input type="text"
                                                        name="total"
                                                        id="total"
                                                        style="font-weight: bold;"
                                                        class="form-control jaccseparator ratakanan"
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
                <div class="card-footer bg-light clearfix">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="<?= base_url('sales/postsales/penjualan') ?>"
                            class="btn btn-default btn-lg">
                            <i class="fa fa-arrow-left mr-2"></i>
                            Kembali
                        </a>

                        <?php
                        $pjStatus = strtoupper(trim((string) ($dtldata['status'] ?? '')));
                        $pjDocno  = trim((string) ($dtldata['docno'] ?? ''));
                        ?>
                        <!-- Hapus dokumen Penjualan: detail + referensi jurnal + pengaruh stok -->
                        <button type="button"
                                id="btnDeletePenjualan"
                                class="btn btn-danger btn-lg"
                                data-docno="<?= esc($pjDocno) ?>"
                                <?= $pjStatus === 'E' ? 'disabled title="Dokumen dalam proses revisi (E) - tidak dapat dihapus"' : 'title="Hapus dokumen Penjualan beserta jurnal transaksinya"' ?>>
                            <i class="fa fa-trash"></i> Hapus Penjualan
                        </button>

                        <button type="button"
                                id="btnLaporanJurnal"
                                class="btn btn-primary btn-lg">
                            <i class="fa fa-book"></i> Laporan Jurnal Transaksi
                        </button>
                    </div>
                </div>
                
            </div>
        </div>
    </form>
        <!-- /.card -->
    <!--/.col (left) -->
    <!-- right column -->
    <!-- Tombol Laporan Jurnal Transaksi dipindah ke card-footer (di samping tombol Kembali) -->
    <!--/.col (right) -->
</div>


<div class="modal fade" id="modalDetailPenjualan" tabindex="-1" role="dialog" aria-labelledby="modalDetailPenjualanLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="modalDetailPenjualanLabel">
                    </i> Input Item Detail
                </h5>
                <button type="button" class="close text-white" data-bs-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <!-- FORM -->
            <form id="formPenjualanDetail">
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
                                <label>No. Surat Jalan</label>
                                <select name="docnosj" id="docnosj"
                                        class="form-control select2"
                                        style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>No. Sales Order</label>
                                <select name="docnoso" id="docnoso"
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
                            onclick="$('#modalDetailPenjualan').modal('hide')">
                        <i class="fa fa-times"></i> Batal
                    </button>

                    <button type="button"
                            class="btn btn-primary"
                            onclick="savePenjualanDetail()">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- ================= MODAL TAX DETAIL ================= -->
<div class="modal fade" id="modalUpdatePenjualan" tabindex="-1" role="dialog" aria-labelledby="modalUpdatePenjualanLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="modalUpdatePenjualanLabel">
                    </i> Edit Item Detail
                </h5>
                <button type="button" class="close text-white" data-bs-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <!-- FORM -->
            <form id="formPenjualanUpdate">
                <div class="modal-body">

                    <!-- hidden -->
                    <input type="hidden" name="idurut" id="idurut">
                    <input type="hidden" name="uniqueid" id="uniqueid">
                    <input type="hidden" name="docno" id="docno">
                    <!-- <input type="hidden" name="status" id="status" value="P">-->

                    <!-- ROW 1 -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No. Surat Jalan</label>
                                <input name="docnosjmodal" id="docnosjmodal"
                                        class="form-control"
                                        style="width:100%" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>No. Sales Order</label>
                                <input name="docnosomodal" id="docnosomodal"
                                        class="form-control"
                                        style="width:100%" readonly>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>ID Barang</label>
                                <input name="idbarang" 
                                        id="idbarang"
                                        class="form-control"
                                        type="text"
                                        style="text-transform:uppercase" readonly>
                            </div>
                        </div>

                        <div class="col-md-4">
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
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Principal</label>
                                <select name="idprincipal" id="idprincipal"
                                        class="form-control select2"
                                        style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Gudang</label>
                                <select name="idgudang" id="idgudang"
                                        class="form-control select2"
                                        style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Spec</label>
                                <input name="idspec" id="idspec"
                                        class="form-control"
                                        style="width:100%">
                            </div>
                        </div>
                        <div class="col-md-1">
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
                                        class="form-control jaccseparator ratakanan"
                                        placeholder="0.00">
                            </div>
                        </div>
                    </div>
                    <!-- ROW 2 -->
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Harga</label>
                                <input type="text"
                                        name="harga"
                                        id="harga"
                                        class="form-control jaccseparator ratakanan"
                                        placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Multi Disc (%)</label>
                                <input type="text"
                                        name="multidisc"
                                        id="multidisc"
                                        class="form-control jaccseparator ratakanan"
                                        placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Nilai</label>
                                <input type="text"
                                        name="nilai"
                                        id="nilai"
                                        class="form-control jaccseparator ratakanan"
                                        readonly
                                        placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Description</label>
                                <textarea type="text"
                                        name="description"
                                        rows="2"
                                        style="text-transform: uppercase;"
                                        id="description"
                                        class="form-control"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FOOTER -->
                <div class="modal-footer bg-light">
                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                            onclick="$('#modalUpdatePenjualan').modal('hide')">
                        <i class="fa fa-times"></i> Batal
                    </button>

                    <button type="button"
                            class="btn btn-primary"
                            onclick="savePenjualanDetail()">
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
                    Laporan Jurnal Transaksi Penjualan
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
                            <th>Customer</th>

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
                            <th>Customer</th>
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

</div>

<?php
/* Cache-busting JS detail Penjualan (agar perubahan grid/aksi langsung terpakai) */
$pjDetailJsRel = 'assets/pagejs/sales/postsales/penjualan/penjualan_detail.js';
$pjDetailJsAbs = (defined('FCPATH') ? FCPATH : '') . $pjDetailJsRel;
$pjDetailJsVer = is_file($pjDetailJsAbs) ? filemtime($pjDetailJsAbs) : date('YmdHis');
?>
<script type="application/javascript" src="<?= base_url($pjDetailJsRel) ?>?v=<?= $pjDetailJsVer ?>"></script>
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



        $('#delivdate').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'DD-MM-YYYY' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#delivdate').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY'));
            // jika butuh validasi bootstrapValidator:
            // $('#formInputTransfers').bootstrapValidator('updateStatus', 'delivdate', 'NOT_VALIDATED').bootstrapValidator('validateField', 'delivdate');
        });
        $('#delivdate').on('cancel.daterangepicker', function(ev, picker) {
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