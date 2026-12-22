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

    /* =====================================================
     * AUTOFILL INPUT AWAL CABANG / JOB
     * Cabang mengikuti session user login.
     * Hanya PT JATIM TAMAN STEEL yang boleh memilih bebas.
     * ===================================================== */
    $sessionBranchId   = trim((string) session()->get('idbranchjob'));
    $sessionBranchName = strtoupper(trim((string) session()->get('nmbranchjob')));
    $sessionBranchKey  = preg_replace('/[^A-Z0-9]/', '', $sessionBranchName);

    /* Cabang yang TIDAK boleh memilih cabang lain (terkunci ke cabang session):
       PLANT I / PLANT II (PLAN 1 / PLAN 2). */
    $isPlantBranch      = strpos($sessionBranchKey, 'PLANT') !== false
                        || strpos($sessionBranchKey, 'PLAN1') !== false
                        || strpos($sessionBranchKey, 'PLAN2') !== false;

    /* Hanya kantor pusat "01 JATIM TAMAN STEEL" yang boleh memilih cabang bebas. */
    $isHeadOfficeBranch = ($sessionBranchId === '01')
                        || strpos($sessionBranchKey, 'JATIMTAMANSTEEL') !== false;

    $canChooseBranch    = $isHeadOfficeBranch && !$isPlantBranch;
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
                        <div class="section-block pj-master-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Master
                            </div>
                            <div class="row pj-hdr-row">

                                <!-- BARIS 1 : cabang / job, customer & tanggal -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="cabang">Cabang / Job</label>
                                        <select name="cabang" id="cabang" class="form-control" required
                                            data-session-branch-id="<?= esc($sessionBranchId) ?>"
                                            data-session-branch-name="<?= esc($sessionBranchName) ?>"
                                            data-can-choose-branch="<?= $canChooseBranch ? '1' : '0' ?>"></select>
                                    </div>
                                </div>

                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="kdcustomer">Customer</label>
                                        <select name="kdcustomer" id="kdcustomer" class="form-control select2" required></select>
                                    </div>
                                </div>

                                <!-- Nomor dokumen tersimpan + grade customer (tidak diinput manual) -->
                                <input type="hidden" name="docno" class="form-control col-sm-12" id="docno" maxlength="20"     value="<?= isset($dtldata['docno']) ? esc(trim($dtldata['docno'])) : '' ?>" style="text-transform: uppercase;" readonly>
                                <input type="hidden" name="gradecustomer" id="gradecustomer" value="<?= isset($dtldata['gradecustomer']) ? esc(trim((string) $dtldata['gradecustomer'])) : '' ?>">

                                <div class="col-lg-2 col-md-6">
                                    <div class="form-group">
                                        <label for="docdate">Tanggal</label>
                                        <input type="text"
                                        name="docdate"
                                        id="docdate"
                                        class="form-control"
                                        placeholder="Tanggal">
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-6">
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


                                <div class="col-lg-2 col-md-6">
                                    <div class="form-group">
                                        <label for="currcode">Mata Uang</label>
                                        <select name="currcode"
                                                id="currcode"
                                                class="form-select select2"
                                                required>
                                        </select>
                                    </div>
                                </div>
                            </div><!-- /baris 1 : cabang / job, customer & tanggal -->

                            <!-- BARIS 2 : no. jurnal, deliver to & nilai transaksi -->
                            <div class="row pj-hdr-row">
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="prefix">No. Jurnal Penjualan</label>
                                        <div class="d-flex align-items-center pj-docno-group">
                                            <input type="text" name="prefix" id="prefix" class="form-control" maxlength="3" style="text-transform: uppercase;" pattern="[A-Za-z0-9]{1,3}" title="Prefix hanya boleh huruf dan angka, maksimal 3 karakter">
                                            <span class="pj-sep">/</span>
                                            <input type="text" name="infix" id="infix" class="form-control" readonly>
                                            <span class="pj-sep">/</span>
                                            <input type="text" name="suffix" id="suffix" class="form-control" maxlength="6" pattern="^[A-Za-z0-9]{0,2}[0-9]{4}$" title="Maksimal 6 karakter. 4 karakter terakhir wajib angka." style="text-transform: uppercase;">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="kdcustomerdeliv">Deliver To</label>
                                        <select name="kdcustomerdeliv" id="kdcustomerdeliv" class="form-control select2" required></select>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <div class="form-group">
                                        <label for="kurs">Nilai Tukar</label>
                                        <input type="text"
                                            name="kurs"
                                            id="kurs"
                                            class="form-control ratakanan jaccseparator"
                                            placeholder="Nilai tukar akan muncul disini">
                                    </div>
                                </div>


                                <div class="col-lg-2 col-md-6">
                                    <div class="form-group">
                                        <label for="idtax">Pajak</label>
                                        <select name="idtax" id="idtax" class="form-control select2" required></select>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <div class="form-group">
                                        <label for="kdsalesman">Salesman</label>
                                        <select name="kdsalesman" id="kdsalesman" class="form-control" required>
                                        </select>
                                    </div>
                                </div>
                            </div><!-- /baris 2 : customer & nilai transaksi -->

                            <!-- BARIS 3 : alamat customer & alamat kirim -->
                            <div class="row pj-hdr-row pj-hdr-row-last">
                                <div class="col-lg-4 col-md-6">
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
                                <div class="col-lg-4 col-md-6">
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
                                <div class="col-lg-4 col-md-12">
                                    <label class="pj-opt-spacer" aria-hidden="true">Opsi</label>
                                    <div class="pj-opt-group">
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                type="checkbox"
                                                name="isinclusive"
                                                id="isinclusive"
                                                <?= (isset($dtldata['isinclusive']) && strtoupper(trim((string) $dtldata['isinclusive'])) === 'YES') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="isinclusive">Inclusive</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                type="checkbox"
                                                name="isopenprice"
                                                id="isopenprice"
                                                <?= (isset($dtldata['isopenprice']) && strtoupper(trim((string) $dtldata['isopenprice'])) === 'YES') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="isopenprice">Open Price</label>
                                        </div>
                                    </div>
                                </div>
                            </div><!-- /baris 3 : alamat customer & alamat kirim -->

                        </div>
                        <!-- =========================================================
                             REFERENSI SALES ORDER (read-only)
                             Nilai dibaca dari sc_trx.salesorder milik SO yang
                             detailnya sudah ditarik ke dokumen Penjualan ini
                             (melalui Tarik SO maupun Tarik DO). sc_tmp.penjualan
                             / sc_trx.penjualan tidak memiliki kolom referensi ini.
                             ========================================================= -->
                        <?php
                        $soRefs    = isset($soref) && is_array($soref) ? $soref : [];
                        $soRefMain = $soRefs ? $soRefs[0] : [];
                        ?>
                        <div class="section-block pj-so-ref-block">
                            <div class="section-header">
                                <i class="fa fa-file-text-o"></i> Referensi Sales Order
                                <small>(otomatis dari SO &mdash; read only)</small>
                            </div>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="soRefPick">No. Sales Order</label>
                                        <select id="soRefPick" class="form-control">
                                            <?php if (empty($soRefs)) { ?>
                                                <option value="">- belum ada SO yang ditarik -</option>
                                            <?php } else { ?>
                                                <?php foreach ($soRefs as $i => $sr) { ?>
                                                    <option value="<?= esc($sr['docno']) ?>"<?= $i === 0 ? ' selected' : '' ?>><?= esc($sr['docno']) ?></option>
                                                <?php } ?>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="soRefPocust">No. PO Customer</label>
                                        <input type="text" id="soRefPocust" class="form-control pj-so-ref" readonly
                                            placeholder="-" value="<?= esc((string) ($soRefMain['pocust'] ?? '')) ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="soRefOrdernumber">Order Number</label>
                                        <input type="text" id="soRefOrdernumber" class="form-control pj-so-ref" readonly
                                            placeholder="-" value="<?= esc((string) ($soRefMain['ordernumber'] ?? '')) ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="soRefNodp">No. DP</label>
                                        <input type="text" id="soRefNodp" class="form-control pj-so-ref" readonly
                                            placeholder="-" value="<?= esc((string) ($soRefMain['nodp'] ?? '')) ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="soRefDelivdate">Tgl. Pengiriman</label>
                                        <input type="text" id="soRefDelivdate" class="form-control pj-so-ref" readonly
                                            placeholder="-" value="<?= esc((string) ($soRefMain['delivdate'] ?? '')) ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="soRefCustomerdestination">Customer Destination</label>
                                        <input type="text" id="soRefCustomerdestination" class="form-control pj-so-ref" readonly
                                            placeholder="-" value="<?= esc((string) ($soRefMain['customerdestination'] ?? '')) ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="soRefTrader">Trader</label>
                                        <input type="text" id="soRefTrader" class="form-control pj-so-ref" readonly
                                            placeholder="-" value="<?= esc((string) ($soRefMain['trader'] ?? '')) ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="soRefEnduser">End User</label>
                                        <input type="text" id="soRefEnduser" class="form-control pj-so-ref" readonly
                                            placeholder="-" value="<?= esc((string) ($soRefMain['enduser'] ?? '')) ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="pj-so-ref-note">
                                <i class="fa fa-info-circle"></i>
                                Nilai referensi terisi otomatis setelah detail SO / DO ditarik
                                (mis. <b>Trader</b>, <b>Customer Destination</b>, <b>End User</b> ikut terisi dari SO).
                                Bila dokumen menarik lebih dari satu SO, pilih nomor SO pada dropdown untuk melihat referensinya.
                            </div>
                        </div>


                </div>
            </div>


            <div class="card mt-3 card-primary">
                <div class="card-header clearfix">
                    <h3 class="card-title">
                        <i class="fa fa-list-alt"></i> Detail Barang
                        <button type="button"
                                class="btn btn-info pj-tarik-do"
                                data-bs-toggle="tooltip"
                                title="Tarik sebagian/seluruh detail dari Sales Order atau Delivery Order"
                                id="btnTarikDO">
                            <i class="fa fa-download"></i> Tarik SO / DO
                        </button>
                    </h3>

                    <div class="header-actions">
                        <button type="button"
                                class="btn btn-success btn-lg action-btn"
                                data-bs-toggle="tooltip"
                                title="Input Data (Ctrl + Q / Alt+N)"
                                id="btnAddDetail">
                            <i class="fa fa-plus"></i>
                        </button>

                        <button type="button"
                                class="btn btn-warning btn-lg action-btn"
                                data-bs-toggle="tooltip"
                                title="Update Data (Ctrl + E)"
                                id="btnUpdateDetail">
                            <i class="fa fa-edit"></i>
                        </button>

                        <button type="button"
                                class="btn btn-danger btn-lg action-btn"
                                data-bs-toggle="tooltip"
                                title="Hapus Data (Ctrl + D)"
                                id="btnDeleteDetail">
                            <i class="fa fa-trash"></i>
                        </button>


                    </div>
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
                                            <th class="pj-col-aksi">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                    <tfoot id="pjInlineFoot">
                                    </tfoot>
                                </table>
                            </div>

                            <!-- Hint format angka detail: desimal pakai titik, maksimal 4 digit -->
                            <div class="pj-num-hint">
                                <i class="fa fa-info-circle"></i>
                                Desimal gunakan titik (<b>.</b>), maksimal <b>4</b> angka di belakang koma
                                &mdash; contoh: <code>1.5</code> atau <code>0.0001</code>.
                                Angka bulat cukup ditulis tanpa koma, mis. <code>5</code>.
                                <br>
                                Baris detail dapat diambil dari <b>No. SO</b> / <b>No. SJ</b> (pilih salah satu pada baris input),
                                atau klik tombol <b>Tarik SO / DO</b> di atas tabel untuk menarik sebagian / seluruh detail
                                Sales Order (sisa outstanding) maupun Delivery Order.
                                Qty / Harga / Multi Disc dapat diubah langsung pada baris.
                            </div>

                            <!-- Hint shortcut keyboard: tambah item (Alt+N) -->
                            <div class="pj-num-hint pj-key-hint">
                                <i class="fa fa-bolt"></i>
                                Tambah item: tekan <kbd>Alt</kbd> + <kbd>N</kbd> (atau <kbd>Ctrl</kbd> + <kbd>Q</kbd>),
                                atau klik tombol <b>+</b> di atas tabel &mdash;
                                <kbd>Enter</kbd> menyimpan baris, <kbd>Esc</kbd> membatalkan baris.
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
                            </div>
                        </div>
                    </div>
                    <hr>

                </div>

                <div class="card-footer bg-light">
                    <a href="<?= base_url('sales/postsales/clearEntryPenjualan') ?>"
                        onclick="return confirm('Are you sure clear this entry?')"
                        class="btn btn-default float-left">
                        <i class="fa fa-arrow-left"></i>
                        Kembali
                    </a>
                    <?php if ($typeform != 'DETAIL' && $dtldata != null): ?>
                        <button type="submit"
                                onclick="return confirm('Finish Entry?')"
                                class="btn btn-success btn-lg float-right">
                            <i class="fa fa-save"></i> Simpan Final Data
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

<!-- ================= MODAL TARIK DELIVERY ORDER ================= -->
<div class="modal fade" id="modalTarikDO" tabindex="-1" role="dialog" aria-labelledby="modalTarikDOLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="modalTarikDOLabel">
                    <i class="fa fa-download"></i> <span id="doPickTitle">Tarik SO / DO</span>
                </h5>
                <button type="button" class="close text-white" data-bs-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <!-- BODY -->
            <div class="modal-body">
                <div class="row g-1 mb-1 align-items-center">
                    <div class="col-auto">
                        <div class="do-pick-src">
                            <span class="do-pick-src-lbl">Sumber:</span>
                            <label class="do-pick-src-opt">
                                <input type="radio" name="doPickSrc" id="doPickSrcDO" value="DO" checked>
                                <span>Delivery Order</span>
                            </label>
                            <label class="do-pick-src-opt">
                                <input type="radio" name="doPickSrc" id="doPickSrcSO" value="SO">
                                <span>Sales Order</span>
                            </label>
                        </div>
                    </div>
                    <div class="col">
                        <input type="text" id="doSearch" class="form-control form-control-sm" placeholder="Cari No. DO / Customer...">
                    </div>
                    <div class="col-auto text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnSearchDO">
                            <i class="fa fa-search"></i> Cari
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCollapseDO">
                            <i class="fa fa-compress"></i> Tutup
                        </button>
                    </div>
                </div>

                <div class="do-pick-wrap">
                    <table class="table table-sm table-bordered do-pick-table mb-0" id="tblDOList" cellspacing="0">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th width="22"></th>
                                <th width="24"><input type="checkbox" id="doChkAll" title="Centang semua detail dokumen yang sudah dibuka"></th>
                                <th><span id="doPickNoLabel">No. DO</span></th>
                                <th width="82">Tanggal</th>
                                <th>Customer</th>
                                <th width="108" class="text-end"><span id="doPickSumLabel">Total</span></th>
                                <th width="92">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="7" class="text-center text-muted py-2">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="do-pick-note">
                    <span id="doPickNote">Klik baris DO untuk membuka detailnya, lalu centang detail yang mau ditarik (boleh sebagian).
                    <b>Sisa qty</b> = Qty DO dikurangi qty yang sudah masuk SJ,
                    dokumen penjualan ini, dan dokumen penjualan final.</span>
                </div>
            </div>

            <!-- FOOTER -->
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal">
                    <i class="fa fa-times"></i> Batal
                </button>
                <button type="button" class="btn btn-success btn-lg" id="btnPullDO">
                    <i class="fa fa-download"></i> Tarik ke Penjualan (<span id="doPickCount">0</span>)
                </button>
            </div>
        </div>
    </div>
</div>

<style type="text/css">
    /* Baris input detail inline pada tabel Detail Barang (pola grid Sales Order) */
    #tabpenjualandtl tr.pj-inline-row td {
        padding: 4px 3px;
        vertical-align: middle;
        background-color: #fff8e1;
    }

    #tabpenjualandtl tr.pj-inline-row .form-control-sm {
        font-size: 11px;
        padding: 2px 4px;
        min-width: 62px;
        height: 28px !important;
        min-height: 28px !important;
    }

    /* Sel readonly pada baris edit (No. SJ / SO / barang / satuan) */
    #tabpenjualandtl tr.pj-inline-row td.pj-inline-ro {
        font-size: 11px;
        font-weight: 600;
        color: #334155;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 140px;
    }

    /* Kolom Satuan diberi lebar minimum agar isi kolom tetap terlihat */
    #tabpenjualandtl thead th.pj-col-unit,
    #tabpenjualandtl tbody td.pj-col-unit-cell {
        width: 72px !important;
        min-width: 72px !important;
    }

    /* Kolom Item SJ / DO (4) dan Item (5): kode barang tebal + nama barang
       di bawahnya agar kode dan nama barang sama-sama terlihat
       (pola kolom Item SO / Item DO pada grid Delivery Order) */
    #tabpenjualandtl thead th.pj-col-item {
        min-width: 130px !important;
    }

    #tabpenjualandtl tbody td:nth-child(4),
    #tabpenjualandtl tbody td:nth-child(5) {
        min-width: 130px !important;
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

    /* Sel item pada baris input inline: kode barang tebal + nama barang */
    #tabpenjualandtl tr.pj-inline-row td.pj-col-item-cell {
        min-width: 130px !important;
        max-width: 190px;
        white-space: normal !important;
        line-height: 1.2 !important;
        font-size: 11px;
        vertical-align: middle;
    }

    #tabpenjualandtl tr.pj-inline-row td.pj-col-item-cell strong {
        display: block;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    #tabpenjualandtl tr.pj-inline-row td.pj-col-item-cell small {
        display: block;
        font-size: 10px;
        line-height: 1.15;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Dropdown Item pada baris edit */
    #tabpenjualandtl tr.pj-inline-row td.pj-col-item-cell .select2-container {
        min-width: 118px;
        width: 100% !important;
    }

    #tabpenjualandtl tr.pj-inline-row .select2-container {
        min-width: 96px;
    }

    /* Select2 dalam baris input dibuat ringkas (pola grid inline SO) */
    #tabpenjualandtl tr.pj-inline-row .select2-container .select2-selection--single {
        height: 28px !important;
        min-height: 28px !important;
    }

    #tabpenjualandtl tr.pj-inline-row .select2-container .select2-selection--single .select2-selection__rendered {
        padding-left: 5px !important;
        padding-right: 18px !important;
        line-height: 26px !important;
        font-size: 11px !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    #tabpenjualandtl tr.pj-inline-row .select2-container .select2-selection--single .select2-selection__arrow {
        top: 1px !important;
        height: 26px !important;
        right: 1px !important;
        width: 16px !important;
    }

    /* Empty state detail barang (pola grid inline Sales Order) */
    #tabpenjualandtl tbody td.dataTables_empty {
        padding: 16px 10px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        color: #64748b !important;
        background: #ffffff !important;
        text-align: center;
        cursor: pointer;
    }

    #tabpenjualandtl tbody td.dataTables_empty:hover {
        background: #eef6ff !important;
        color: #1e3a5f !important;
    }

    #tabpenjualandtl tbody td.dataTables_empty i {
        margin-right: 6px;
        font-size: 15px;
        color: #1e3a5f;
    }

    /* Pesan empty state disembunyikan selama baris input inline terbuka */
    #tabpenjualandtl.pj-has-draft tbody td.dataTables_empty {
        display: none !important;
    }

    #tabpenjualandtl tr.pj-inline-row.table-info td {
        background-color: #d1ecf1;
    }


    /* Kolom Aksi: letak tombol disamakan dengan grid inline Sales Order */
    #tabpenjualandtl thead th.pj-col-aksi,
    #tabpenjualandtl tbody td.pj-col-aksi-cell,
    #tabpenjualandtl td.pj-col-aksi {
        width: 76px !important;
        min-width: 76px !important;
        text-align: center !important;
        white-space: nowrap !important;
        padding-left: 4px !important;
        padding-right: 4px !important;
    }

    #tabpenjualandtl td.pj-col-no {
        width: 30px !important;
        min-width: 30px !important;
        text-align: center !important;
        padding-left: 2px !important;
        padding-right: 2px !important;
    }

    /* Tombol aksi kecil di dalam baris (draft inline & baris tersimpan) */
    #tabpenjualandtl tr.pj-inline-row .pj-inline-btn,
    #tabpenjualandtl tbody .pj-row-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        margin: 0 1px;
        padding: 0;
        font-size: 12px;
        line-height: 1;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        transition: background .12s ease, transform .12s ease;
    }

    #tabpenjualandtl tr.pj-inline-row .pj-inline-btn:hover,
    #tabpenjualandtl tbody .pj-row-btn:hover {
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 2px 5px rgba(15, 23, 42, .22);
    }

    #tabpenjualandtl tr.pj-inline-row .pj-inline-save {
        background: #16a34a;
    }

    #tabpenjualandtl tr.pj-inline-row .pj-inline-cancel {
        background: #64748b;
    }

    #tabpenjualandtl tbody .pj-row-btn-edit {
        background: #d97706;
    }

    #tabpenjualandtl tbody .pj-row-btn-delete {
        background: #dc2626;
    }

    /* Hint format angka pada grid detail (desimal titik, maksimal 4 digit) */
    .pj-num-hint {
        margin-top: 6px;
        font-size: 11.5px;
        line-height: 1.5;
        color: #64748b;
    }

    .pj-num-hint i {
        margin-right: 4px;
        color: #1e3a5f;
    }

    .pj-num-hint b {
        color: #1e3a5f;
    }

    .pj-num-hint code {
        padding: 0 3px;
        font-size: 11px;
        color: #1e3a5f;
        background: #eef6ff;
        border-radius: 3px;
    }

    /* Hint shortcut keyboard di bawah grid detail (Alt+N untuk tambah item) */
    .pj-key-hint {
        margin-top: 4px;
        padding: 5px 8px;
        font-size: 11.5px;
        line-height: 1.6;
        color: #475569;
        background: #f1f5f9;
        border-left: 3px solid #0284c7;
        border-radius: 4px;
    }

    .pj-key-hint i {
        margin-right: 5px;
        color: #0284c7;
    }

    .pj-key-hint kbd {
        display: inline-block;
        min-width: 16px;
        padding: 1px 5px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.4;
        color: #1e3a5f;
        text-align: center;
        white-space: nowrap;
        background: #ffffff;
        border: 1px solid #bfdbfe;
        border-bottom-width: 2px;
        border-radius: 4px;
    }
    /* ===== Tombol Tarik DO: menempel di kanan judul card "Detail Barang" ===== */
    .corp-form-container .card-header h3.card-title .pj-tarik-do {
        margin-left: 12px;
        padding: 6px 16px;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.35;
        border-radius: 4px;
    }

    /* ===== Modal Tarik DO: parent-child DO header/detail, compact ===== */
    #modalTarikDO .modal-body { padding: 8px 10px 4px 10px; }
    #modalTarikDO .modal-footer { padding: 6px 10px; }

    #modalTarikDO .do-pick-wrap {
        max-height: 56vh;
        overflow: auto;
        border: 1px solid #dee2e6;
        border-radius: 4px;
    }

    #modalTarikDO .do-pick-table { font-size: 11.5px; margin-bottom: 0; }
    #modalTarikDO .do-pick-table > thead > tr > th {
        padding: 3px 6px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
        background-color: #0d6efd;
        color: #fff;
        position: sticky;
        top: 0;
        z-index: 2;
    }
    #modalTarikDO .do-pick-table > tbody > tr > td {
        padding: 2px 6px;
        vertical-align: middle;
    }

    #modalTarikDO tr.do-pick-parent { cursor: pointer; }
    #modalTarikDO tr.do-pick-parent:hover > td { background-color: #eef5ff; }
    #modalTarikDO tr.do-pick-parent.do-open > td { background-color: #dbe9fb; font-weight: 600; }
    #modalTarikDO .do-pick-toggle { color: #0d6efd; text-align: center; }
    #modalTarikDO .do-pick-col-no { font-family: Consolas, monospace; }
    #modalTarikDO .do-pick-col-cust { text-transform: uppercase; }

    #modalTarikDO tr.do-pick-child > td.do-pick-child-cell {
        padding: 0 0 2px 20px;
        background-color: #fbfcfe;
        border-top: 0;
    }

    #modalTarikDO .do-pick-dtl { font-size: 11px; background-color: #fff; margin-bottom: 2px; }
    #modalTarikDO .do-pick-dtl > thead > tr > th {
        padding: 2px 5px;
        font-size: 10.5px;
        font-weight: 600;
        background-color: #eef2f8;
        color: #33475b;
        white-space: nowrap;
        border-bottom: 1px solid #dee2e6;
    }
    #modalTarikDO .do-pick-dtl > tbody > tr > td { padding: 1px 5px; vertical-align: middle; }
    #modalTarikDO .do-pick-dtl > tbody > tr:hover > td { background-color: #fffbe6; }
    #modalTarikDO .do-pick-dtl tr.do-pick-dtl-done > td { color: #a3aab5; background-color: #f7f7f7; }
    #modalTarikDO .do-pick-item { font-family: Consolas, monospace; color: #0b5ed7; }

    #modalTarikDO .do-pick-note {
        margin-top: 4px;
        font-size: 11px;
        line-height: 1.35;
        color: #6c757d;
    }

    #modalTarikDO .do-pick-loading { padding: 2px 4px; font-size: 11px; }

    #modalTarikDO input[type="checkbox"] { margin: 0; vertical-align: middle; cursor: pointer; }

    /* ===== Pilihan sumber tarikan: Delivery Order / Sales Order ===== */
    #modalTarikDO .do-pick-src {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: nowrap;
        font-size: 11.5px;
        white-space: nowrap;
    }
    #modalTarikDO .do-pick-src-lbl { font-weight: 600; color: #33475b; }
    #modalTarikDO .do-pick-src-opt {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin: 0;
        padding: 2px 8px;
        border: 1px solid #c8d3e0;
        border-radius: 12px;
        background-color: #f7f9fc;
        cursor: pointer;
        font-weight: 500;
        color: #33475b;
    }
    #modalTarikDO .do-pick-src-opt:hover { background-color: #eef5ff; }
    #modalTarikDO .do-pick-src-opt input[type="radio"] {
        margin: 0;
        cursor: pointer;
        accent-color: #0d6efd;
    }
    #modalTarikDO .do-pick-src-opt input[type="radio"]:checked + span { font-weight: 700; color: #0b5ed7; }
    /* =========================================================
       HEADER DOKUMEN PENJUALAN
       - Panel "Master" & "Referensi SO" diratakan menjadi bagian
         dari card (tidak lagi berupa kartu bersarang).
       - Field disusun grid 3 baris agar label & input sejajar.
       ========================================================= */
    .corp-form-container .section-block.pj-master-block,
    .corp-form-container .section-block.pj-so-ref-block {
        background: transparent;
        border: none;
        border-radius: 0;
        box-shadow: none;
        padding: 0;
    }

    .corp-form-container .section-block.pj-master-block {
        margin: 0 0 16px;
    }

    .corp-form-container .section-block.pj-so-ref-block {
        margin: 0;
        padding-top: 6px;
    }

    /* Grid header: jarak antar baris & antar kolom konsisten */
    .corp-form-container .pj-hdr-row .form-group {
        margin-bottom: 14px;
    }

    .corp-form-container .pj-hdr-row-last .form-group {
        margin-bottom: 0;
    }

    /* No. Jurnal: prefix / infix / suffix sejajar & tidak meluber */
    .corp-form-container .pj-docno-group {
        gap: 6px;
        flex-wrap: nowrap;
    }

    .corp-form-container .pj-docno-group .form-control {
        min-width: 0;
        text-align: center;
    }

    .corp-form-container .pj-docno-group #prefix { flex: 0 0 66px; }
    .corp-form-container .pj-docno-group #infix  { flex: 1 1 auto; }
    .corp-form-container .pj-docno-group #suffix { flex: 0 0 96px; }

    .corp-form-container .pj-docno-group .pj-sep {
        color: var(--corp-text-muted);
        font-weight: 700;
        line-height: 1;
    }

    /* Opsi (Inclusive / Open Price) sejajar dengan field lain */
    .corp-form-container .pj-opt-spacer {
        visibility: hidden;
    }

    .corp-form-container .pj-opt-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px 26px;
        min-height: 40px;
    }

    .corp-form-container .pj-opt-group .form-check {
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 0;
        padding-left: 0;
    }

    .corp-form-container .pj-opt-group .form-check .form-check-input {
        position: static;
        float: none;
        margin: 0;
        flex: 0 0 auto;
    }

    .corp-form-container .pj-opt-group .form-check .form-check-label {
        margin: 0;
        cursor: pointer;
    }

    /* ===== Panel Referensi Sales Order (read-only) pada header ===== */
    .pj-so-ref-block .section-header small {
        font-size: 11px;
        font-weight: 400;
    }

    .pj-so-ref-block .form-group {
        margin-bottom: 8px;
    }

    .pj-so-ref-block .pj-so-ref {
        height: 30px;
        padding: 2px 6px;
        font-size: 12px;
        color: #1e3a5f;
        background-color: #f1f5f9;
        border-color: #cbd5e1;
        font-weight: 600;
    }

    .pj-so-ref-block select#soRefPick {
        height: 30px;
        padding: 2px 6px;
        font-size: 12px;
        font-weight: 600;
        color: #1e3a5f;
    }

    .pj-so-ref-note {
        margin-top: 2px;
        padding: 5px 8px;
        font-size: 11.5px;
        line-height: 1.5;
        color: #475569;
        background: #f1f5f9;
        border-left: 3px solid #0284c7;
        border-radius: 4px;
    }

    .pj-so-ref-note i {
        margin-right: 5px;
        color: #0284c7;
    }

    /* =========================================================
       PANEL INPUT INLINE DETAIL — menyesuaikan panel berlabel
       pada addSalesOrder (setiap field punya label, grid otomatis
       turun ke bawah, font seragam 12px)
       ========================================================= */
    #tabpenjualandtl tr.pj-inline-row td.pj-inline-panel-cell {
        padding: 10px 12px !important;
        background-color: #fff8e1 !important;
        border-top: 2px solid #f59e0b !important;
        border-bottom: 1px solid #f1d089 !important;
        vertical-align: top !important;
    }

    #tabpenjualandtl tr.pj-inline-row.table-info td.pj-inline-panel-cell {
        background-color: #e0f2fe !important;
        border-top-color: #0284c7 !important;
        border-bottom-color: #bae6fd !important;
    }

    #tabpenjualandtl .pj-inline-panel {
        display: flex;
        flex-direction: column;
    }

    #tabpenjualandtl .pj-inline-panel .pj-inline-head {
        order: -1;                 /* tampil di atas, walau tombol ada di akhir DOM */
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
        font-size: 12px;
        font-weight: 700;
        color: #92400e;
    }

    #tabpenjualandtl tr.pj-inline-row.table-info .pj-inline-panel .pj-inline-head {
        color: #075985;
    }

    #tabpenjualandtl .pj-inline-panel .pj-inline-actions {
        display: flex;
        gap: 4px;
    }

    #tabpenjualandtl .pj-inline-panel .pj-inline-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 8px 10px;
    }

    #tabpenjualandtl .pj-inline-panel .pj-inline-grid .pj-if {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    #tabpenjualandtl .pj-inline-panel .pj-inline-grid .pj-if label {
        margin-bottom: 2px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .3px;
        text-transform: uppercase;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    tr.pj-inline-row .pj-inline-grid .pj-if-span2 { grid-column: span 2; }
    tr.pj-inline-row .pj-inline-grid .pj-if-span3 { grid-column: span 3; }

    /* Font & tinggi field seragam (input teks, select native, select2) */
    #tabpenjualandtl tr.pj-inline-row .pj-inline-panel .form-control,
    #tabpenjualandtl tr.pj-inline-row .pj-inline-panel select.form-control {
        height: 30px !important;
        min-height: 30px !important;
        padding: 2px 6px !important;
        font-size: 12px !important;
        line-height: 1.25 !important;
    }

    #tabpenjualandtl tr.pj-inline-row .pj-inline-panel .select2-container {
        width: 100% !important;
        min-width: 0 !important;
    }

    #tabpenjualandtl tr.pj-inline-row .pj-inline-panel .select2-container .select2-selection--single {
        height: 30px !important;
        min-height: 30px !important;
    }

    #tabpenjualandtl tr.pj-inline-row .pj-inline-panel .select2-container .select2-selection--single .select2-selection__rendered {
        padding-left: 6px !important;
        padding-right: 20px !important;
        line-height: 28px !important;
        font-size: 12px !important;
    }

    #tabpenjualandtl tr.pj-inline-row .pj-inline-panel .select2-container .select2-selection--single .select2-selection__arrow {
        top: 2px !important;
        height: 26px !important;
    }

    /* Nilai readonly pada panel (barang sumber, satuan, stok) */
    #tabpenjualandtl tr.pj-inline-row .pj-inline-panel .pj-if-ro {
        min-height: 30px;
        padding: 4px 6px;
        font-size: 12px;
        line-height: 1.2;
        color: #334155;
        background-color: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        overflow: hidden;
    }

    #tabpenjualandtl tr.pj-inline-row .pj-inline-panel .pj-if-ro strong {
        display: block;
        font-weight: 600;
    }

    #tabpenjualandtl tr.pj-inline-row .pj-inline-panel .pj-if-ro small {
        display: block;
        font-size: 10px;
        line-height: 1.15;
    }

    /* =========================================================
       EDIT INLINE PADA BARIS TERPILIH (tbody)
       Baris edit ditempatkan tepat di bawah baris yang dicentang,
       sehingga konteks baris yang diedit tetap terlihat.
       ========================================================= */
    #tabpenjualandtl tbody tr.pj-row-editing > td {
        background-color: #fef3c7 !important;
        box-shadow: inset 3px 0 0 #f59e0b;
    }

    #tabpenjualandtl tbody tr.pj-inline-row-edit > td.pj-inline-panel-cell {
        border-left: 3px solid #0284c7 !important;
    }

</style>

<?php
/* Cache-busting JS detail Penjualan (agar perubahan grid inline langsung terpakai) */
$pjJsRel = 'assets/pagejs/sales/postsales/penjualan/penjualan.js';
$pjJsAbs = (defined('FCPATH') ? FCPATH : '') . $pjJsRel;
$pjJsVer = is_file($pjJsAbs) ? filemtime($pjJsAbs) : date('YmdHis');

/* Cache-busting JS grid inline Penjualan */
$pjInlineJsRel = 'assets/pagejs/sales/postsales/penjualan/penjualan_inline.js';
$pjInlineJsAbs = (defined('FCPATH') ? FCPATH : '') . $pjInlineJsRel;
$pjInlineJsVer = is_file($pjInlineJsAbs) ? filemtime($pjInlineJsAbs) : date('YmdHis');

/* Cache-busting autofill cabang / job (mengikuti session user) */
$pjBranchJsRel = 'assets/pagejs/sales/postsales/sales_branch_autofill.js';
$pjBranchJsAbs = (defined('FCPATH') ? FCPATH : '') . $pjBranchJsRel;
$pjBranchJsVer = is_file($pjBranchJsAbs) ? filemtime($pjBranchJsAbs) : date('YmdHis');
?>
<script type="application/javascript" src="<?= base_url($pjJsRel) ?>?v=<?= $pjJsVer ?>"></script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/sales/postsales/sales_shortcut.js') ?>"></script>
<script type="application/javascript" src="<?= base_url($pjBranchJsRel) ?>?v=<?= $pjBranchJsVer ?>"></script>
<script type="application/javascript" src="<?= base_url($pjInlineJsRel) ?>?v=<?= $pjInlineJsVer ?>"></script>
<script type="text/javascript">
    /* Referensi SO awal (read-only) — dirender server, disegarkan via pjSoRef */
    window.PJ_SO_REF_ROWS = <?= json_encode(array_values($soref ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    $(function() {
        $("#example1").dataTable();
        $("#example2").dataTable();
        $("#example4").dataTable();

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

            var docdate = picker.startDate.format('DD-MM-YYYY');
            var currcode = $('[name="currcode"]').val();
            if (currcode && docdate) {
                $.ajax({
                    type: 'GET',
                    url: HOST_URL + 'api/globalmodule/list_currency' + '?var=' + currcode + '&docdate=' + encodeURIComponent(docdate),
                    dataType: 'json',
                    delay: 250,
                }).then(function (datax) {
                    if (datax.items && datax.items.length > 0) {
                        setJtsValue('[name="kurs"]', convertToDbNumber(datax.items[0].kurs || 1));
                    }
                });
            }
        });
        $('#docdate').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });

        // Event change untuk input manual + validasi
        $('#docdate').on('change', function() {
            var docdate = $(this).val();
            var currcode = $('[name="currcode"]').val();

            if (docdate && !validateDocdate(docdate)) {
                var drp = $(this).data('daterangepicker');
                var defaultDate = drp ? drp.startDate.format('DD-MM-YYYY') : moment().format('DD-MM-YYYY');
                $(this).val(defaultDate);
                return;
            }

            if (currcode && docdate) {
                $.ajax({
                    type: 'GET',
                    url: HOST_URL + 'api/globalmodule/list_currency' + '?var=' + currcode + '&docdate=' + encodeURIComponent(docdate),
                    dataType: 'json',
                    delay: 250,
                }).then(function (datax) {
                    if (datax.items && datax.items.length > 0) {
                        setJtsValue('[name="kurs"]', convertToDbNumber(datax.items[0].kurs || 1));
                    }
                });
            } else if (!docdate) {
                setJtsValue('[name="kurs"]', 1);
            }
        });

        // Fungsi validasi docdate (harus di dalam bulan infix)
        function validateDocdate(docdate) {
            if (!docdate) return false;

            var docMoment = moment(docdate, 'DD-MM-YYYY', true);
            if (!docMoment.isValid()) {
                Swal.fire('Error', 'Format docdate tidak valid (DD-MM-YYYY)', 'warning');
                return false;
            }

            var infix = $('#infix').val() || '';
            if (infix.length === 4) {
                var yy = infix.substring(0, 2);
                var mm = infix.substring(2, 4);
                var year = 2000 + parseInt(yy, 10);
                var month = parseInt(mm, 10) - 1;
                var startDate = moment([year, month, 1]);
                var endDate = moment(startDate).endOf('month');

                if (!docMoment.isBetween(startDate, endDate, 'day', '[]')) {
                    Swal.fire('Error', 'Docdate harus di bulan ' + startDate.format('MMMM YYYY'), 'warning');
                    return false;
                }
            }

            return true;
        }
    });
</script>

</div>

