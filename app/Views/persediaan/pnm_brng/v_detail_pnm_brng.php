<?php
/* =====================================================================
 * DETAIL PENERIMAAN BARANG (I.Q.A.6) - READ ONLY
 * Sumber : sc_trx.pnm_brng_mst (header) + sc_trx.pnm_brng_dtl (detail)
 * Layout & jurnal mengikuti modul LPB (purchase/trans/detailLPB)
 * ===================================================================== */

$hdr  = (isset($dtldata) && is_array($dtldata)) ? $dtldata : [];
$rows = (isset($dtldetail) && is_array($dtldetail)) ? $dtldetail : [];

$val = function ($key, $default = '') use ($hdr) {
    return isset($hdr[$key]) ? trim((string) $hdr[$key]) : $default;
};

$num = function ($v, $dec = 2) {
    return number_format((float) $v, $dec, '.', ',');
};

$grandTotal = 0.0;
$totalQty   = 0.0;

foreach ($rows as $r) {
    $grandTotal += (float) ($r['valsum'] ?? 0);
    $totalQty   += (float) ($r['qty'] ?? 0);
}

$statusMap = [
    'F' => 'badge-info',       // FINAL USER
    'O' => 'badge-primary',    // FINAL TRANSACTION
    'P' => 'badge-success',    // CETAK/PRINT
    'A' => 'badge-primary',    // APPROVED
    'D' => 'badge-danger',     // DISAPPROVED
    'E' => 'badge-warning',    // REVISION/EDITING
    'I' => 'badge-secondary',  // DRAFT
];

$statusCode  = strtoupper($val('status'));
$statusClass = $statusMap[$statusCode] ?? 'badge-secondary';
$statusText  = $val('nmstatus') !== '' ? $val('nmstatus') : $statusCode;

$docno        = $val('docno');
$docParts     = explode('/', $docno);
$vPrefix      = trim($docParts[0] ?? '');
$vInfix       = trim($docParts[1] ?? '');
$vSuffix      = trim($docParts[2] ?? '');
$cabangText   = $val('nmbranch') !== '' ? $val('nmbranch') : $val('cabang');
/* Bagian Costcenter ditampilkan sebagai KODE (idcostcenter) agar sama
   dengan halaman input Penerimaan Barang; nmcostcenter hanya dipakai
   bila kode kosong. */
$bagianText   = $val('idcostcenter') !== '' ? $val('idcostcenter') : $val('nmcostcenter');
$pemohonText  = $val('nmpemohon') !== '' ? $val('nmpemohon') : $val('pemohon');
?>
<link rel="stylesheet" href="<?= base_url('assets/pagejs/persediaan/pnm_brng/pnm_brng_theme.css') ?>">
<style>
    /* ===== Tabel laporan jurnal (modal) ===== */
    #tableLaporanJurnal thead th {
        background: #1e3a5f;
        color: #ffffff;
        font-size: 12px;
        font-weight: 600;
        text-align: center;
        padding: 9px 8px;
        border: 1px solid #1e3a5f;
        white-space: nowrap;
    }
    #tableLaporanJurnal tbody td {
        font-size: 12px;
        vertical-align: middle;
        padding: 8px 10px;
    }
    #tableLaporanJurnal tbody tr:hover {
        background-color: #f1f4f6 !important;
    }
    #tableLaporanJurnal td.text-right,
    #tableLaporanJurnal td.text-end {
        font-family: Consolas, "Courier New", monospace;
        font-weight: 500;
    }
    #tableLaporanJurnal tbody tr.row-total td {
        background-color: #eef1e9 !important;
        font-weight: bold;
        border-top: 2px solid #1e3a5f !important;
    }
    #modalLaporanJurnal .dataTables_filter input,
    #modalLaporanJurnal .dataTables_length select {
        border: 1px solid #ced4da;
        border-radius: 3px;
        height: 30px;
    }
</style>

<div class="corp-form-container">

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><?php echo ucwords(strtolower(trim($title))); ?></h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <div class="float-right" style="margin-right: 10px;vertical-align:middle;padding-top: 0.7%;"><i style="color:transparent;"><?php echo $t; ?></i> Menu ID <?php echo $version; ?></div>
                        <input type="hidden" id="classmenu" value="<?= str_replace('.', '_', $kodemenu) ?>" required>
                        <?php foreach ($y as $y1) { ?>
                            <?php if (trim($y1->kodemenu) != trim($kodemenu)) { ?>
                                <li class="breadcrumb-item"><a href="<?php echo base_url(trim($y1->linkmenu)); ?>"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></a></li>
                            <?php } else { ?>
                                <li class="breadcrumb-item active"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></li>
                            <?php } ?>
                        <?php } ?>
                    </ol>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>

    <?php echo $message; ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fa fa-file-text-o"></i> Detail Penerimaan Barang</h3>
                </div>
                <!-- /.card-header -->

                <div class="card-body" id="pnmDetailForm">

                    <!-- ============ HEADER DOKUMEN ============ -->
                    <div class="section-block">
                        <div class="section-header">
                            <i class="fa fa-address-card"></i> Penerimaan Barang
                        </div>

                        <div class="row">

                            <!-- KOLOM 1 -->
                            <div class="col-lg-3 col-md-6">
                                <div class="form-group">
                                    <label for="cabang">Cabang / Job</label>
                                    <input type="text" name="cabang" id="cabang" class="form-control"
                                           value="<?= esc($cabangText) ?>" readonly>
                                </div>

                                <div class="form-group mb-0">
                                    <label>No. Jurnal</label>
                                    <div class="d-flex align-items-center">
                                        <input type="text" name="prefix" id="prefix" class="form-control me-1" readonly value="<?= esc($vPrefix) ?>">
                                        <span class="px-2 align-self-center">/</span>
                                        <input type="text" name="infix" id="infix" class="form-control mx-1" readonly value="<?= esc($vInfix) ?>">
                                        <span class="px-2 align-self-center">/</span>
                                        <input type="text" name="suffix" id="suffix" class="form-control ms-1" readonly value="<?= esc($vSuffix) ?>">
                                    </div>
                                </div>

                                <input type="hidden" name="docno" id="docno" value="<?= esc($docno) ?>">
                            </div>

                            <!-- KOLOM 2 -->
                            <div class="col-lg-3 col-md-6">
                                <div class="form-group">
                                    <label for="docdate">Tanggal</label>
                                    <input type="text" name="docdate" id="docdate" class="form-control"
                                           value="<?= esc($val('docdate')) ?>" readonly>
                                </div>

                                <div class="form-group">
                                    <label for="idcostcenter">Bagian Costcenter</label>
                                    <input type="text" name="idcostcenter" id="idcostcenter" class="form-control"
                                           value="<?= esc($bagianText) ?>" readonly>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="pemohon">Pemohon</label>
                                    <input type="text" name="pemohon" id="pemohon" class="form-control"
                                           value="<?= esc($pemohonText) ?>" readonly>
                                </div>
                            </div>

                            <!-- KOLOM 3 -->
                            <div class="col-lg-6 col-md-12">
                                <div class="form-group">
                                    <label for="docref">No. Referensi</label>
                                    <input type="text" name="docref" id="docref" class="form-control"
                                           value="<?= esc($val('docref')) ?>" readonly>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="description">Keterangan</label>
                                    <textarea name="description" id="description" class="form-control"
                                              rows="4" readonly><?= esc($val('description')) ?></textarea>
                                </div>
                            </div>

                        </div>
                    </div>
                    <!-- ============ END HEADER DOKUMEN ============ -->


                    <!-- ============ DETAIL BARANG ============ -->
                    <div class="card card-primary mt-3 mb-0">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fa fa-cubes"></i> Detail Barang
                            </h3>
                            <div class="float-right">
                                <span class="badge <?= $statusClass ?>" style="font-size:12px; padding:5px 8px;">
                                    <?= esc($statusText) ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="pnm-grid-toolbar">
                                <label class="mr-2 mb-0">Search:</label>
                                <input type="text"
                                       id="pnmGridSearch"
                                       class="form-control form-control-sm"
                                       style="width:260px;"
                                       placeholder="Cari gudang / barang / spec / keterangan..."
                                       autocomplete="off">
                            </div>

                            <div class="pnm-detail-scroll">
                                <table id="pnmGrid" class="table table-bordered table-striped">
                                    <thead>
                                    <tr>
                                        <th class="pnm-sortable" data-key="idlocation" style="min-width:170px;">Gudang</th>
                                        <th class="pnm-sortable" data-key="idbarang" style="min-width:220px;">ID Barang</th>
                                        <th class="pnm-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                        <th class="pnm-sortable" data-key="batch" style="min-width:140px;">Batch / Spec</th>
                                        <th class="pnm-sortable" data-key="unit" style="min-width:90px;">Satuan</th>
                                        <th class="pnm-sortable text-end" data-key="qty" style="min-width:110px;">Qty</th>
                                        <th class="pnm-sortable text-end" data-key="val" style="min-width:120px;">Harga</th>
                                        <th class="pnm-sortable text-end" data-key="valsum" style="min-width:130px;">Nilai</th>
                                        <th class="pnm-sortable" data-key="description" style="min-width:180px;">Keterangan</th>
                                    </tr>
                                    </thead>
                                    <tbody id="pnmGridBody">
                                    </tbody>
                                    <tfoot>
                                    <tr>
                                        <td colspan="5" class="text-right">GRAND TOTAL :</td>
                                        <td class="text-end" id="totalQty">0</td>
                                        <td></td>
                                        <td class="text-end" id="totalNilai">0</td>
                                        <td></td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- ============ END DETAIL BARANG ============ -->

                </div>
                <!-- /.card-body -->

                <div class="card-footer bg-light">
                    <a href="<?= base_url('persediaan/trans/pnm_barang') ?>"
                       class="btn btn-default float-left">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>

                    <?php
                    /* =========================================================
                     * HAPUS TRANSAKSI PENERIMAAN BARANG
                     * Endpoint : persediaan/trans/delete_pnm_brng (mode transaksi)
                     * Syarat   : status FINAL (F) dan periode BELUM ditutup
                     *            (data-locked dikirim dari controller).
                     * ========================================================= */
                    $vLockedFlag = !empty($isTransLocked);
                    $vClosingTxt = trim((string) ($closingLabel ?? ''));

                    $vLockMsg = $vClosingTxt !== ''
                        ? 'Transaksi Penerimaan Barang ini tidak dapat dihapus, karena periode '
                            . $vClosingTxt . ' sudah ditutup.'
                        : 'Transaksi Penerimaan Barang ini tidak dapat dihapus, karena periodenya sudah ditutup.';

                    $vCanDelete = ($statusCode === 'F' && !$vLockedFlag);

                    $vHapusTitle = $vLockedFlag
                        ? $vLockMsg
                        : ($statusCode === 'F'
                            ? 'Hapus transaksi beserta seluruh detailnya'
                            : 'Hapus hanya tersedia untuk transaksi berstatus FINAL (F)');
                    ?>

                    <button type="button"
                            id="btnHapusTrxPnm"
                            class="btn btn-danger float-left ml-2"
                            data-docno="<?= esc($docno) ?>"
                            data-status="<?= esc($statusCode) ?>"
                            data-locked="<?= $vLockedFlag ? 1 : 0 ?>"
                            <?= $vCanDelete ? '' : 'disabled' ?>
                            title="<?= esc($vHapusTitle) ?>">
                        <i class="fa fa-trash"></i> Hapus Transaksi
                    </button>

                    <button type="button"
                            id="btnLaporanJurnal"
                            class="btn btn-primary float-right">
                        <i class="fa fa-book"></i> Laporan Jurnal Transaksi
                    </button>
                </div>
                <!-- /.card-footer -->

            </div>
            <!-- /.card -->
        </div>
        <!-- /.col -->
    </div>
    <!-- /.row -->
</div>
<!-- /.corp-form-container -->



<!-- =========================================================
     MODAL LAPORAN JURNAL TRANSAKSI (STRUKTUR & STYLE SAMA LPB)
========================================================== -->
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
                    Laporan Jurnal Transaksi Penerimaan Barang
                </h5>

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
                            <th>Cost Center</th>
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

<?php
/* cache-busting JS detail (modal laporan jurnal) */
$pnmDetailJsRel = 'assets/pagejs/persediaan/pnm_brng/pnm_brng_detail.js';
$pnmDetailJsAbs = (defined('FCPATH') ? FCPATH : '') . $pnmDetailJsRel;
$pnmDetailJsVer = is_file($pnmDetailJsAbs) ? filemtime($pnmDetailJsAbs) : date('YmdHis');

/* cache-busting JS grid detail (tampilan angka qty/harga/nilai) */
$pnmDtlGridJsRel = 'assets/pagejs/persediaan/pnm_brng/pnm_brng_detail_grid.js';
$pnmDtlGridJsAbs = (defined('FCPATH') ? FCPATH : '') . $pnmDtlGridJsRel;
$pnmDtlGridJsVer = is_file($pnmDtlGridJsAbs) ? filemtime($pnmDtlGridJsAbs) : date('YmdHis');
?>
<script type="application/javascript" src="<?= base_url($pnmDetailJsRel) ?>?v=<?= $pnmDetailJsVer ?>"></script>

<script type="text/javascript">
    window.PNM_DTL_ROWS = <?= json_encode($rows ?? []) ?>;
</script>
<script type="application/javascript" src="<?= base_url($pnmDtlGridJsRel) ?>?v=<?= $pnmDtlGridJsVer ?>"></script>

<script type="text/javascript">
/* =========================================================================
 * HAPUS TRANSAKSI PENERIMAAN BARANG (halaman detail)
 * Endpoint : POST persediaan/trans/delete_pnm_brng (mode transaksi)
 * Stok & jurnal dibalik otomatis oleh trigger
 * sc_trx.fn_pnm_brng_dtl_to_transaction -> sc_trx.transaction_dt
 * ========================================================================= */
(function ($) {
    'use strict';

    var DELETE_URL = <?= json_encode(base_url('persediaan/trans/delete_pnm_brng')) ?>;
    var LIST_URL   = <?= json_encode(base_url('persediaan/trans/pnm_barang')) ?>;

    $(document).on('click', '#btnHapusTrxPnm', function () {

        var btn    = $(this);
        var docno  = $.trim(String(btn.data('docno') || $('#docno').val() || ''));
        var status = $.trim(String(btn.data('status') || ''));

        /* ---- GUARD PERIODE TUTUP (data dari server) ---- */
        if (String(btn.data('locked')) === '1') {
            Swal.fire({
                icon: 'error',
                title: 'PERIODE TUTUP',
                text: <?= json_encode($vLockMsg) ?>,
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#d33'
            });
            return;
        }

        if (docno === '') {
            Swal.fire({
                icon: 'warning',
                title: 'Dokumen belum dipilih',
                text: 'Silahkan buka transaksi Penerimaan Barang terlebih dahulu'
            });
            return;
        }

        if (status !== 'F') {
            Swal.fire({
                icon: 'info',
                title: 'Tidak dapat dihapus',
                text: 'Hanya transaksi berstatus FINAL (F) yang dapat dihapus.'
            });
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: 'Hapus Transaksi?',
            html: 'Transaksi <b>' + docno + '</b> beserta <b>seluruh detailnya</b> akan dihapus.<br>'
                + 'Stok dan jurnal terkait akan dibalik secara otomatis.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d'
        }).then(function (result) {

            if (!result.isConfirmed) {
                return;
            }

            btn.prop('disabled', true);

            $.ajax({
                url: DELETE_URL,
                type: 'POST',
                dataType: 'JSON',
                data: {
                    docno: docno,
                    mode: 'trx'
                }
            }).done(function (resp) {

                var ok = resp && (resp.status === true || resp.success === true);

                if (!ok) {
                    btn.prop('disabled', false);

                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal menghapus',
                        text: (resp && (resp.messages || resp.message)) || 'Transaksi gagal dihapus.'
                    });
                    return;
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: (resp.messages || resp.message) || 'Transaksi berhasil dihapus.',
                    confirmButtonText: 'OK'
                }).then(function () {
                    window.location.href = LIST_URL;
                });

            }).fail(function (xhr) {

                btn.prop('disabled', false);

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal menghubungi server (HTTP ' + xhr.status + ').'
                });
            });
        });
    });

})(jQuery);
</script>
