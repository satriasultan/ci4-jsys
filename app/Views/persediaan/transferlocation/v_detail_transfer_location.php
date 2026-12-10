<!-- v_detail_transfer_location — VIEW ONLY (tampilan disamakan dengan halaman input) -->
<?php
/* Cache-busting CSS + JS (samakan versi dengan halaman input) */
$tlViewThemeRel = 'assets/pagejs/persediaan/persediaan_form_theme.css';
$tlViewThemeAbs = (defined('ROOTPATH') ? ROOTPATH : (defined('FCPATH') ? FCPATH : '')) . $tlViewThemeRel;
$tlViewThemeVer = is_file($tlViewThemeAbs) ? filemtime($tlViewThemeAbs) : date('YmdHis');

$tlViewGridJsRel = 'assets/pagejs/persediaan/transferlocation/transferlocation_detail_grid.js';
$tlViewGridJsAbs = (defined('ROOTPATH') ? ROOTPATH : (defined('FCPATH') ? FCPATH : '')) . $tlViewGridJsRel;
$tlViewGridJsVer = is_file($tlViewGridJsAbs) ? filemtime($tlViewGridJsAbs) : date('YmdHis');
?>

<link rel="stylesheet" href="<?= base_url($tlViewThemeRel) ?>?v=<?= $tlViewThemeVer ?>">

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
    $hdr      = isset($hdr) && is_array($hdr) ? $hdr : [];
    $trxDtl   = isset($dtldata) && is_array($dtldata) ? $dtldata : [];

    $pickVal = function ($key, $fallback = '') use ($hdr, $trxDtl) {
        $value = $hdr[$key] ?? $trxDtl[$key] ?? $fallback;
        return trim((string) $value);
    };

    $viewDocno = $pickVal('docno');
    $docParts  = explode('/', $viewDocno);

    $viewPrefix = trim($docParts[0] ?? '');
    $viewInfix  = trim($docParts[1] ?? '');
    $viewSuffix = trim($docParts[2] ?? '');

    /* ====== STATUS & PERIODE TUTUP (sc_trx.closeperiod) : HAPUS DILARANG ====== */
    $vStatus  = trim((string) ($trxDtl['status'] ?? ''));
    $vLocked  = !empty($isTransLocked);
    $vClosing = trim((string) ($closingLabel ?? ''));
    $vLockMsg = $vClosing !== ''
        ? 'Transaksi Transfer Antar Lokasi ini tidak dapat dihapus, karena periode ' . $vClosing . ' sudah ditutup.'
        : 'Transaksi Transfer Antar Lokasi ini tidak dapat dihapus, karena periodenya sudah ditutup.';

    $vCanDelete  = ($vStatus === 'F' && !$vLocked);
    $vHapusTitle = $vLocked
        ? $vLockMsg
        : ($vStatus === 'F'
            ? 'Hapus transaksi beserta seluruh detailnya'
            : 'Hapus hanya tersedia untuk transaksi berstatus FINAL (F)');
    ?>

    <?php if ($vLocked): ?>
        <div class="alert alert-warning" role="alert">
            <i class="fa fa-lock"></i>
            <b> Periode sudah ditutup<?= $vClosing !== '' ? ' (' . esc($vClosing) . ')' : '' ?>.</b>
            Transaksi Transfer Antar Lokasi ini bersifat <b>read only</b> &mdash;
            <b>Hapus Transaksi</b> tidak diperbolehkan.
        </div>
    <?php endif; ?>

    <div class="row">
        <form action="#" method="post" id="formTransferLocationView">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa fa-exchange"></i> Detail Transfer Antar Lokasi</h3>
                    </div>
                    <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Transfer Antar Gudang
                            </div>
                            <div class="row">

                                <!-- KOLOM 1 : IDENTITAS DOKUMEN -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="cabang">Cabang / Job</label>
                                        <input type="text" name="cabang" id="cabang" class="form-control" readonly
                                               value="<?= esc($pickVal('nmcabang')) ?>">
                                    </div>

                                    <div class="form-group">
                                        <label>No. Jurnal</label>
                                        <div class="d-flex align-items-center">
                                            <input type="text" name="prefix" id="prefix" class="form-control me-1" readonly value="<?= esc($viewPrefix) ?>">
                                            <span class="px-2 align-self-center">/</span>
                                            <input type="text" name="infix" id="infix" class="form-control mx-1" readonly value="<?= esc($viewInfix) ?>">
                                            <span class="px-2 align-self-center">/</span>
                                            <input type="text" name="suffix" id="suffix" class="form-control ms-1" readonly value="<?= esc($viewSuffix) ?>">
                                        </div>
                                    </div>

                                    <input type="hidden" name="docno" id="docno" value="<?= esc($viewDocno) ?>">
                                </div>

                                <!-- KOLOM 2 : TANGGAL & REFERENSI -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="docdate">Tanggal Transfer</label>
                                        <input type="text" name="docdate" id="docdate" class="form-control" readonly
                                               value="<?= esc($pickVal('docdate')) ?>">
                                    </div>

                                    <div class="form-group">
                                        <label for="docref">No. Referensi / SPKB</label>
                                        <input name="docref" id="docref" class="form-control" readonly
                                               value="<?= esc($pickVal('docref')) ?>">
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="pemohon">Pemohon</label>
                                        <input type="text" name="pemohon" id="pemohon" class="form-control" readonly
                                               value="<?= esc($pickVal('pemohon', strtoupper((string) ($userlogin ?? '')))) ?>">
                                    </div>
                                </div>

                                <!-- KOLOM 3 : GUDANG ASAL -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="idlocation_from">Dari Gudang</label>
                                        <input type="text" name="idlocation_from" id="idlocation_from" class="form-control" readonly
                                               value="<?= esc($pickVal('nmloc_from', $pickVal('idlocation_from'))) ?>">
                                    </div>

                                    <input type="hidden" name="idlocation_transit" id="idlocation_transit" value="">

                                    <div class="form-group mb-0">
                                        <label for="keterangan">Keterangan</label>
                                        <textarea name="keterangan" id="keterangan" class="form-control" rows="2" readonly
                                                  style="text-transform:uppercase;"><?= esc($pickVal('description')) ?></textarea>
                                    </div>
                                </div>

                                <!-- KOLOM 4 : TUJUAN TRANSFER -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="cabang_sent">Cabang / Job (Sent)</label>
                                        <input type="text" name="cabang_sent" id="cabang_sent" class="form-control" readonly
                                               value="<?= esc($pickVal('nmcabang_sent')) ?>">
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="idlocation_to">Gudang Kirim</label>
                                        <input type="text" name="idlocation_to" id="idlocation_to" class="form-control" readonly
                                               value="<?= esc($pickVal('nmloc_to', $pickVal('idlocation_to'))) ?>">
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3 card-primary">
                    <div class="card-header clearfix">
                        <h3 class="card-title">
                            <i class="fa fa-list-alt"></i> Detail Barang
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="tl-grid-toolbar">
                            <label class="mr-2 mb-0">Search:</label>
                            <input type="text"
                                   id="tlGridSearch"
                                   class="form-control form-control-sm"
                                   style="width:260px;"
                                   placeholder="Cari ID / Nama / Batch / Satuan / Keterangan..."
                                   autocomplete="off">
                        </div>

                        <div class="tl-detail-scroll">
                            <table id="tmp_transferlocationdtl" class="table table-bordered table-striped">
                                <thead>
                                <tr>
                                    <th class="tl-sortable tl-col-idbarang" data-key="idbarang">ID Barang</th>
                                    <th class="tl-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                    <th class="tl-sortable" data-key="batch" style="min-width:150px;">Batch / Spec</th>
                                    <th class="tl-sortable" data-key="unit" style="min-width:95px;">Satuan</th>
                                    <?php /* Kolom Konversi disembunyikan — disamakan dengan halaman input (nilai tetap tampil pada Qty Base) */ ?>
                                    <th class="tl-sortable text-end tl-col-conv" data-key="conversion_factor">Konversi</th>
                                    <th class="tl-sortable text-end" data-key="qtystock" style="min-width:120px;">Qty Stock</th>
                                    <th class="tl-sortable text-end" data-key="qty" style="min-width:120px;">Qty Sent</th>
                                    <th class="tl-sortable" data-key="unit_default" style="min-width:110px;">Unit Default</th>
                                    <th class="tl-sortable text-end" data-key="qty_base" style="min-width:120px;">Qty Base</th>
                                    <th class="tl-sortable tl-col-ket" data-key="description">Keterangan</th>
                                </tr>
                                </thead>
                                <tbody id="tmpTransferLocationBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <a href="<?= base_url('persediaan/trans/transfer_lokasi') ?>"
                           class="btn btn-default float-left">
                            <i class="fa fa-arrow-left"></i>
                            Back
                        </a>
                        <button type="button"
                                id="btnHapusTrxTransferLocation"
                                class="btn btn-danger float-left ml-2"
                                data-docno="<?= esc($viewDocno) ?>"
                                data-status="<?= esc($vStatus) ?>"
                                data-locked="<?= $vLocked ? 1 : 0 ?>"
                                <?= $vCanDelete ? '' : 'disabled' ?>
                                title="<?= esc($vHapusTitle) ?>">
                            <i class="fa fa-trash"></i> Hapus Transaksi
                        </button>
                        <?php if ($vLocked): ?>
                            <span class="badge badge-warning ml-2 align-self-center p-2">
                                <i class="fa fa-lock"></i> Periode tutup &mdash; tidak dapat dihapus
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </div>

</div><!-- /.corp-form-container -->

<script type="application/javascript" src="<?= base_url($tlViewGridJsRel) ?>?v=<?= $tlViewGridJsVer ?>"></script>

<script type="text/javascript">
/* ============================================================
   HAPUS TRANSAKSI TRANSFER ANTAR LOKASI
   Header : sc_trx.transfer_location_mst
   Detail : sc_trx.transfer_location_dtl
   Stok & jurnal dibalik otomatis oleh trigger PostgreSQL
   (sc_trx.tr_transfer_location_dtl_to_transaction -> sc_trx.transaction_dt).
   ============================================================ */
$(function () {

    $('#btnHapusTrxTransferLocation').on('click', function () {

        let btn    = $(this);
        let docno  = $.trim(String(btn.data('docno') || $('#docno').val() || ''));
        let status = $.trim(String(btn.data('status') || ''));

        /* GUARD PERIODE TUTUP : hapus tidak diperbolehkan
           (flag data-locked dikirim dari server / sc_trx.closeperiod) */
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
                text: 'Silahkan buka transaksi Transfer Antar Lokasi terlebih dahulu'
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
            title: 'Hapus transaksi?',
            html: 'Transaksi <b>' + docno + '</b> beserta seluruh detailnya akan dihapus.<br>' +
                  'Stok dan jurnal yang sudah ter-posting akan dibalik otomatis.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545',
            reverseButtons: true,
            focusCancel: true
        }).then(function (result) {

            if (!result.isConfirmed) {
                return;
            }

            btn.prop('disabled', true);

            $.ajax({
                url: '<?= base_url('persediaan/trans/delete_trx_transfer_location') ?>',
                type: 'POST',
                dataType: 'json',
                data: { docno: docno },
                success: function (res) {

                    if (res && (res.status === true || res.success === true)) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: res.messages || 'Transaksi berhasil dihapus.',
                            allowOutsideClick: false
                        }).then(function () {
                            window.location.href = '<?= base_url('persediaan/trans/transfer_lokasi') ?>';
                        });
                        return;
                    }

                    btn.prop('disabled', false);

                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: (res && res.messages) ? res.messages : 'Transaksi gagal dihapus.'
                    });
                },
                error: function (xhr) {
                    btn.prop('disabled', false);
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: 'Respon server tidak valid (' + xhr.status + ').'
                    });
                }
            });
        });
    });

});
</script>


