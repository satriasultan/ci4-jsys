<!-- =========================================================
     v_add_pengeluarankb.php - Corporate Style
     Referensi tampilan : purchase/po/v_add_po.php
     Catatan : perubahan hanya pada font, warna, spacing, dan
               kerapian layout. Nama field, id, dan fungsi
               JavaScript tidak diubah.
     ========================================================= -->
<link rel="stylesheet" href="<?= base_url('assets/css/corp-form.css') ?>">
<style>
    /* Suplemen khusus Pengeluaran Kas/Bank: tabel detail & separator angka
       mengikuti tema corporate yang sama. */
    .corp-form-container #tabpengeluarankbdtl thead th {
        background: var(--corp-primary) !important;
        color: #ffffff !important;
        font-size: 12.5px;
        font-weight: 700;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        border-color: var(--corp-border) !important;
        padding: 10px 12px !important;
        vertical-align: middle;
    }

    .corp-form-container #tabpengeluarankbdtl tbody td {
        padding: 9px 12px !important;
        border-color: var(--corp-border) !important;
        vertical-align: middle;
        color: var(--corp-text);
    }

    .corp-form-container #tabpengeluarankbdtl tbody tr:hover {
        background-color: var(--corp-primary-light) !important;
    }

    .corp-form-container .allocation-empty {
        color: var(--corp-text-muted);
        font-weight: 600;
        text-align: center;
    }

    .corp-form-container .form-control.jtsseparator,
    .corp-form-container .form-control.ratakanan {
        text-align: right;
    }

    /* ---------- MASTER INPUT ---------- */
    .corp-form-container .master-section {
        height: 100%;
        padding: 12px 14px;
        border: 1px solid var(--corp-border);
        border-radius: 8px;
        background: #ffffff;
    }

    .corp-form-container .master-section-title {
        margin-bottom: 12px;
        padding-bottom: 7px;
        border-bottom: 1px solid var(--corp-border);
        color: var(--corp-primary);
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
    }

    .corp-form-container .master-section .form-group {
        margin-bottom: 12px;
    }

    .corp-form-container .master-section .form-group:last-child {
        margin-bottom: 0;
    }

    .corp-form-container .master-section label {
        margin-bottom: 4px;
        color: var(--corp-text);
        font-size: 12.5px;
        font-weight: 600;
    }

    .corp-form-container .doc-number-group {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .corp-form-container .doc-number-group .form-control {
        text-align: center;
        padding-left: 6px;
        padding-right: 6px;
    }

    .corp-form-container .doc-number-sep {
        color: var(--corp-text-muted);
        font-weight: 700;
    }

    /* ---------- TOTAL ALOKASI & BALANCE ---------- */
    .corp-form-container .allocation-summary {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 10px 12px;
        border-top: 1px solid var(--corp-border);
        background: var(--corp-primary-light);
        border-radius: 0 0 6px 6px;
    }

    .corp-form-container .allocation-summary .form-control {
        max-width: 220px;
        text-align: right;
        font-size: 17px;
        font-weight: 700;
    }

    .corp-form-container #balance_status {
        font-size: 12px;
        letter-spacing: 0.2px;
    }

    /* ---------- MODAL DETAIL ---------- */
    .corp-form-container .detail-section-title {
        margin: 4px 0 10px;
        color: var(--corp-primary);
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
    }

    .corp-form-container #modalDetailPengeluaranKB .form-label {
        margin-bottom: 4px;
        font-size: 12.5px;
        font-weight: 600;
    }

    .corp-form-container #modalDetailPengeluaranKB .form-control,
    .corp-form-container #modalDetailPengeluaranKB .form-select {
        min-height: 34px;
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
    $isIT = isset($userinfo['rolename']) && trim($userinfo['rolename']) === 'IT';
    $disabled = $isIT ? '' : 'disabled';
?>
<div class="corp-form-container">
<div class="row">
    <!-- left column -->
    <form action="<?= base_url('ka/finance/finalEntryPengeluaranKB') ?>" method="post" id="formPO">
        <input type="hidden" name="idurut" id="idurut">
        <input type="hidden" name="status" id="status">
        <input type="hidden" name="inputby" id="inputby">
        <input type="hidden" name="nmsupplier" id="nmsupplier">
        <input type="hidden" name="dpp" id="dpp">
        <input type="hidden" name="balance" id="balance">
        <div class="col-md-12">
            <!-- jquery validation -->
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Header</h3>
                </div>
                <!-- /.card-header -->
                <!-- form start -->
                <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Pengeluaran Kas/Bank
                            </div>
                            <div class="row g-3">

                                <!-- DOKUMEN -->
                                <div class="col-xl-3 col-lg-6">
                                    <div class="master-section">
                                        <div class="master-section-title">
                                            <i class="fa fa-file-text-o me-1"></i> Dokumen
                                        </div>

                                        <div class="form-group">
                                            <label for="cabang">
                                                Cabang / Job <span class="text-danger">*</span>
                                            </label>
                                            <select name="cabang" id="cabang" class="form-control" required></select>
                                        </div>

                                        <div class="form-group">
                                            <label>No. Bukti <span class="text-danger">*</span></label>
                                            <div class="doc-number-group">
                                                <input type="text"
                                                       name="prefix"
                                                       id="prefix"
                                                       class="form-control"
                                                       maxlength="3"
                                                       style="text-transform: uppercase;"
                                                       pattern="[A-Z0-9]+">
                                                <span class="doc-number-sep">/</span>
                                                <input type="text"
                                                       name="infix"
                                                       id="infix"
                                                       class="form-control"
                                                       readonly>
                                                <span class="doc-number-sep">/</span>
                                                <input type="text"
                                                       name="suffix"
                                                       id="suffix"
                                                       class="form-control"
                                                       maxlength="6">
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="docdate">
                                                Tanggal <span class="text-danger">*</span>
                                            </label>
                                            <input type="text"
                                                   name="docdate"
                                                   id="docdate"
                                                   class="form-control"
                                                   placeholder="dd-mm-yyyy"
                                                   autocomplete="off">
                                        </div>

                                        <input type="hidden"
                                               name="docno"
                                               id="docno"
                                               maxlength="20"
                                               value="<?= isset($dtldata['docno']) ? esc(trim($dtldata['docno'])) : '' ?>"
                                               readonly>
                                        <input type="hidden" name="nmprkkas" id="nmprkkas">
                                    </div>
                                </div>

                                <!-- VALUTA & REFERENSI -->
                                <div class="col-xl-3 col-lg-6">
                                    <div class="master-section">
                                        <div class="master-section-title">
                                            <i class="fa fa-exchange me-1"></i> Valuta &amp; Referensi
                                        </div>

                                        <div class="form-group">
                                            <label for="currcode">
                                                Mata Uang <span class="text-danger">*</span>
                                            </label>
                                            <select name="currcode"
                                                    id="currcode"
                                                    class="form-select select2"
                                                    required>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label for="kurs">Nilai Tukar</label>
                                            <input type="text"
                                                   name="kurs"
                                                   id="kurs"
                                                   class="form-control ratakanan jtsseparator"
                                                   placeholder="Nilai tukar"
                                                   autocomplete="off">
                                        </div>

                                        <div class="form-group">
                                            <label for="pp">Referensi</label>
                                            <input type="text"
                                                   name="pp"
                                                   id="pp"
                                                   class="form-control"
                                                   placeholder="Referensi dokumen"
                                                   style="text-transform:uppercase;"
                                                   autocomplete="off">
                                        </div>
                                    </div>
                                </div>
                                <!-- SUPPLIER -->
                                <div class="col-xl-3 col-lg-6">
                                    <div class="master-section">
                                        <div class="master-section-title">
                                            <i class="fa fa-truck me-1"></i> Supplier
                                        </div>

                                        <div class="form-group">
                                            <label for="kdsupplier">
                                                Supplier <span class="text-danger">*</span>
                                            </label>
                                            <select name="kdsupplier"
                                                    id="kdsupplier"
                                                    class="form-control select2"
                                                    required></select>
                                        </div>

                                        <div class="form-group">
                                            <label for="alamatsupplier">Alamat Supplier</label>
                                            <textarea name="alamatsupplier"
                                                      id="alamatsupplier"
                                                      class="form-control"
                                                      rows="2"
                                                      maxlength="250"
                                                      placeholder="Alamat supplier"
                                                      style="text-transform:uppercase;"></textarea>
                                        </div>

                                        <div class="form-group">
                                            <label for="keterangan">
                                                Keterangan <span class="text-danger">*</span>
                                            </label>
                                            <textarea name="keterangan"
                                                      id="keterangan"
                                                      class="form-control"
                                                      rows="2"
                                                      maxlength="500"
                                                      placeholder="Keterangan dokumen"
                                                      style="text-transform:uppercase;"
                                                      required></textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- NILAI & KAS/BANK -->
                                <div class="col-xl-3 col-lg-6">
                                    <div class="master-section">
                                        <div class="master-section-title">
                                            <i class="fa fa-money me-1"></i> Nilai &amp; Kas/Bank
                                        </div>

                                        <div class="form-group">
                                            <label for="prkkas">
                                                Perkiraan Kas/Bank <span class="text-danger">*</span>
                                            </label>
                                            <select name="prkkas"
                                                    id="prkkas"
                                                    class="form-control"
                                                    required></select>
                                        </div>

                                        <div class="form-group">
                                            <label for="total">
                                                Nilai Pengeluaran <span class="text-danger">*</span>
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text currency-symbol">IDR</span>
                                                <input type="text"
                                                       name="total"
                                                       id="total"
                                                       class="form-control jtsseparator ratakanan"
                                                       placeholder="0"
                                                       inputmode="decimal"
                                                       autocomplete="off">
                                            </div>
                                            <div class="mt-2">
                                                <span id="header_balance_status"
                                                      class="badge bg-secondary js-balance-status">Nilai belum diisi</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                        </div>
                </div>
            </div>


                <!-- =====================================================
                     CARD 3 : ALOKASI / BUKTI PENERIMAAN BARANG
                ====================================================== -->
                <div class="card mt-3 card-primary">
                    <div class="card-header d-flex align-items-center flex-wrap gap-2">
                        <h3 class="card-title mb-0 me-3">Bukti Alokasi Nilai</h3>
                    </div>

                    <div class="card-body">
                        <!--                <hr class="my-4">-->

                        <div class="row g-3">


                            <!-- =========================================
                                 LEFT : ALOKASI
                            ========================================== -->

                            <div class="col-12">
                                <!-- TARIK PENERIMAAN - TETAP -->
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 w-100">

                                    <!-- KIRI : TARIK PENERIMAAN -->
                                    <button type="button" class="btn btn-primary" onclick="btnTarikPengeluaranKB()">
                                        <i class="fas fa-search"></i> Tarik Pengeluaran Kas Bank
                                    </button>


                                    <!-- KANAN : ACTION DETAIL -->
                                    <div class="d-flex align-items-center gap-1 detail-action-toolbar">

                                        <!-- TAMBAH -->
                                        <button type="button"
                                                class="btn btn-success btn-sm btn-detail-action"
                                                id="btnAddDetail"
                                                onclick="addDetailPengeluaranKB()"
                                                title="Tambah Detail"
                                                aria-label="Tambah Detail">
                                            <i class="fa fa-plus"></i>
                                        </button>

                                        <!-- EDIT -->
                                        <button type="button"
                                                class="btn btn-warning btn-sm btn-detail-action"
                                                id="btnEditDetail"
                                                onclick="editSelectedPengeluaranKBDetail()"
                                                title="Edit Detail"
                                                aria-label="Edit Detail"
                                                disabled>
                                            <i class="fa fa-edit"></i>
                                        </button>

                                        <!-- DELETE -->
                                        <button type="button"
                                                class="btn btn-danger btn-sm btn-detail-action"
                                                id="btnDeleteDetail"
                                                onclick="deleteSelectedTterimaDetail()"
                                                title="Hapus Detail"
                                                aria-label="Hapus Detail"
                                                disabled>
                                            <i class="fa fa-trash"></i>
                                        </button>

                                    </div>

                                </div>

                            </div>


                            <div class="allocation-box">

                                <div class="table-responsive">

                                    <table id="tabpengeluarankbdtl"
                                           class="table table-bordered table-hover table-sm align-middle mb-0"
                                           width="100%">

                                        <thead class="table-light">

                                        <tr>

                                            <th width="30">
                                                <input type="checkbox"
                                                       id="checkAll">
                                            </th>

                                            <th>No. Bukti</th>
                                            <th>Perkiraan</th>
                                            <th>
                                                Keterangan
                                            </th>
                                            <th class="text-center">
                                                DK
                                            </th>
                                            <th>
                                                Cost/Profit Center
                                            </th>
                                            <th class="text-end">
                                                Nilai
                                            </th>

                                        </tr>

                                        </thead>


                                        <tbody id="bodyTterimaDetail">

                                        <tr>

                                            <td colspan="7"
                                                class="allocation-empty">

                                                <i class="fa fa-box-open text-muted"></i>

                                                Belum ada detail alokasi.

                                            </td>

                                        </tr>

                                        </tbody>

                                    </table>

                                </div>

                                <!-- TOTAL ALOKASI NILAI -->
                                <div class="allocation-summary">
                                    <label for="totalalokasi"
                                           class="form-label mb-0 fw-semibold">
                                        Total Alokasi
                                    </label>

                                    <input type="text"
                                           name="totalalokasi"
                                           id="totalalokasi"
                                           class="form-control form-control-sm"
                                           value="0"
                                           readonly>

                                    <span id="balance_status"
                                          class="badge bg-secondary js-balance-status">
                                        Nilai belum diisi
                                    </span>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- FOOTER -->
                    <div class="card-footer bg-light">
                        <div class="d-flex justify-content-between">
                            <a href="<?= base_url('ka/finance/clearfinalPengeluaranKB'); ?>"
                               class="btn btn-secondary"
                               onclick="return confirm('Clear entry Tanda Terima?')">
                                <i class="fa fa-arrow-left me-1"></i>
                                Kembali
                            </a>

                            <?php if ($typeform != 'DETAIL') : ?>
                                <button type="button"
                                        id="btnSimpan"
                                        class="btn btn-success"
                                        onclick="finalPengeluaranKB()">

                                    <i class="fa fa-save me-1"></i>
                                    Simpan Final Entry Kas Bank

                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
    </form>
        </div>




    <!-- =========================================================
         MODAL ADD / EDIT DETAIL TANDA TERIMA
    ========================================================= -->
    <div class="modal fade"
         id="modalDetailPengeluaranKB"
         tabindex="-1"
         aria-labelledby="modalDetailPengeluaranKBLabel"
         aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered">

            <div class="modal-content border-0 shadow">

                <!-- =================================================
                     HEADER MODAL
                ================================================== -->
                <div class="modal-header bg-primary text-white">

                    <div>
                        <h5 class="modal-title mb-0"
                            id="modalDetailPengeluaranKBLabel">
                            Detail Pengeluaran Kas Bank
                        </h5>

                        <small class="opacity-75">
                            Input detail transaksi
                        </small>
                    </div>

                    <button type="button"
                            class="btn-close btn-close-white"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                    </button>

                </div>


                <!-- =================================================
                     FORM DETAIL
                ================================================== -->
                <form id="formPengeluaranKBDetail" autocomplete="off">

                    <div class="modal-body">

                        <!-- =================================================
                             HIDDEN DETAIL
                             JANGAN gunakan idurut/docno header
                        ================================================== -->

                        <input type="hidden"
                               name="idurut_detail"
                               id="detail_idurut">

                        <input type="hidden"
                               name="uniqueid"
                               id="detail_uniqueid">

                        <input type="hidden"
                               name="docno_detail"
                               id="detail_docno">

                        <!--inisialisasi pembatasan -->
                        <input type="hidden"
                               name="nilai_ref"
                               id="nilai_ref">

                        <input type="hidden"
                               name="jurnalref"
                               id="jurnalref">
                        <input type="hidden" name="nmperkiraan" class="form-control col-sm-12" id="nmperkiraan">
                        <!-- =================================================
                             HEADER REFERENCE
                        ================================================== -->
                        <div class="detail-section-title">Referensi Dokumen</div>
                        <div class="row g-3 mb-3">

                            <div class="col-md-4">

                                <label class="form-label fw-semibold">
                                    Supplier
                                </label>

                                <input type="text"
                                       id="detail_supplier"
                                       class="form-control bg-light"
                                       readonly
                                       placeholder="Supplier">

                            </div>

                            <div class="col-md-4">

                                <label class="form-label fw-semibold">
                                    No. Jurnal
                                </label>

                                <input type="text"
                                       id="detail_docno_display"
                                       class="form-control bg-light"
                                       readonly
                                       placeholder="No. Jurnal">

                            </div>

                            <div class="col-md-4">

                                <label class="form-label fw-semibold">
                                    ID Header
                                </label>

                                <input type="text"
                                       id="detail_idurut_display"
                                       class="form-control bg-light"
                                       readonly
                                       placeholder="ID Header">

                            </div>

                        </div>


                        <hr class="my-3">


                        <!-- =================================================
                             ROW 1
                        ================================================== -->
                        <div class="detail-section-title">Rincian Alokasi</div>
                        <div class="row g-3">

                            <!-- NO BUKTI -->
                            <div class="col-md-4">

                                <label for="nobukti"
                                       class="form-label fw-semibold">
                                    No. Bukti
                                </label>

                                <input type="text"
                                       name="nobukti"
                                       id="nobukti"
                                       class="form-control"
                                       maxlength="50"
                                       placeholder="Nomor Bukti"
                                       style="text-transform:uppercase;">

                            </div>


                            <!-- PERKIRAAN -->
                            <div class="col-md-8">

                                <label for="perkiraan"
                                       class="form-label fw-semibold">
                                    Perkiraan
                                </label>

                                <select name="perkiraan"
                                        id="perkiraan"
                                        class="form-select"
                                        style="width:100%;">

                                    <option value="">
                                        -- Pilih Perkiraan --
                                    </option>

                                </select>

                            </div>

                        </div>


                        <!-- =================================================
                             ROW 2
                        ================================================== -->
                        <div class="row g-3 mt-1">

                            <!-- DK -->
                            <div class="col-md-2">

                                <label for="dk"
                                       class="form-label fw-semibold">
                                    DK
                                </label>

                                <select name="dk"
                                        id="dk"
                                        class="form-select">

                                    <option value="D">
                                        D
                                    </option>

                                    <option value="K">
                                        K
                                    </option>

                                </select>

                            </div>


                            <!-- COST / PROFIT CENTER -->
                            <div class="col-md-4">

                                <label for="costcenter"
                                       class="form-label fw-semibold">
                                    Cost / Profit Center
                                </label>

                                <select name="costcenter"
                                        id="costcenter"
                                        class="form-select"
                                        style="width:100%;">

                                    <option value="">
                                        -- Pilih Cost / Profit Center --
                                    </option>

                                    <option value="01.01">
                                        01.01 - PLANT I
                                    </option>

                                    <option value="01.02">
                                        01.02 - PLANT II
                                    </option>

                                </select>

                            </div>


                            <!-- NILAI -->
                            <div class="col-md-6">

                                <label for="nilai"
                                       class="form-label fw-semibold">
                                    Nilai
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text" id="detail_currency_symbol">
                                        IDR
                                    </span>

                                    <input type="text"
                                           name="nilai"
                                           id="nilai"
                                           class="form-control text-end fw-bold jtsseparator ratakanan"
                                           value="0"
                                           placeholder="0"
                                           inputmode="decimal">

                                </div>

                            </div>

                        </div>


                        <!-- =================================================
                             ROW 3
                        ================================================== -->
                        <div class="row g-3 mt-1">

                            <!-- KETERANGAN -->
                            <div class="col-12">

                                <label for="keterangan_dtl"
                                       class="form-label fw-semibold">
                                    Keterangan
                                </label>

                                <textarea name="keterangan_dtl"
                                          id="keterangan_dtl"
                                          class="form-control"
                                          rows="2"
                                          maxlength="500"
                                          placeholder="Keterangan detail..."
                                          style="text-transform:uppercase;"></textarea>

                            </div>

                        </div>

                    </div>


                    <!-- =================================================
                         FOOTER
                    ================================================== -->
                    <div class="modal-footer bg-light">

                        <button type="button"
                                class="btn btn-primary"
                                id="btnSavePengeluaranKBDetail"
                                onclick="savePengeluaranKBDetail()">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                        <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal"
                                onclick="$('#modalDetailPengeluaranKB').modal('hide')">
                            <i class="fa fa-times"></i> Batal
                        </button>
                    </div>

                </form>

            </div>

        </div>

    </div>

</div><!-- /.corp-form-container -->

<script type="application/javascript" src="<?= base_url('assets/pagejs/finance/pengeluarankb.js') ?>?v=<?= is_file(FCPATH . 'assets/pagejs/finance/pengeluarankb.js') ? filemtime(FCPATH . 'assets/pagejs/finance/pengeluarankb.js') : time() ?>"></script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/finance/pengeluarankb_balance.js') ?>?v=<?= is_file(FCPATH . 'assets/pagejs/finance/pengeluarankb_balance.js') ? filemtime(FCPATH . 'assets/pagejs/finance/pengeluarankb_balance.js') : time() ?>"></script>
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
            const dateStr = picker.startDate.format('DD-MM-YYYY');
            $(this).val(dateStr);

            // Update estpakai berdasarkan docdate baru
            const prefix = $('#prefix').val() || 'JI';
            setupEstpakai(prefix);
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

        document.addEventListener('DOMContentLoaded', function() {

            document.addEventListener('keydown', function(e) {

                const activeTag = document.activeElement.tagName;

                if (
                    e.ctrlKey &&
                    e.shiftKey &&
                    e.code === 'KeyE' &&
                    !['INPUT','TEXTAREA','SELECT'].includes(activeTag)
                ) {
                    e.preventDefault();
                    console.log('Shortcut triggered');
                    btnUpdateDetail();
                }

            });

        });

    });

</script>