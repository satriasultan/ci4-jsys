<?php
/* =====================================================================
   DETAIL PERMINTAAN PEMBELIAN (I.P.A.1) - READ ONLY
   Tampilan disamakan dengan halaman Input PP (pp_theme.css).
   Sumber: sc_trx.pp (header) + sc_trx.pp_dtl (detail)
   ===================================================================== */

$hdr  = (isset($dtldata) && is_array($dtldata)) ? $dtldata : [];
$rows = (isset($dtldetail) && is_array($dtldetail)) ? $dtldetail : [];

$v = function ($key, $default = '') use ($hdr) {
    return isset($hdr[$key]) ? trim((string) $hdr[$key]) : $default;
};

$docno    = $v('docno');
$docParts = explode('/', $docno);
$vPrefix  = trim($docParts[0] ?? '');
$vInfix   = trim($docParts[1] ?? '');
$vSuffix  = trim($docParts[2] ?? '');

$vCabang  = isset($nmbranch) ? trim((string) $nmbranch) : '';
if ($vCabang === '') {
    $vCabang = $v('cabang');
}

$fmtDate = function ($d) {
    $d = trim((string) $d);

    if ($d === '') {
        return '';
    }

    $t = strtotime($d);

    return $t ? date('d-m-Y', $t) : $d;
};

$vDate    = $fmtDate($v('docdate'));
$vEst     = $fmtDate($v('estpakai'));
$vPemohon = $v('pemohon');
$vKet     = $v('keterangan');

$statusCode = isset($statusCode) ? strtoupper(trim((string) $statusCode)) : strtoupper($v('status'));
$statusText = (isset($statusText) && trim((string) $statusText) !== '')
    ? trim((string) $statusText)
    : $statusCode;

$statusMap = [
    'DRAFT'       => 'badge-secondary',
    'E'           => 'badge-warning',
    'F'           => 'badge-info',
    'FINAL USER'  => 'badge-info',
    'O'           => 'badge-primary',
    'APPROVED'    => 'badge-primary',
    'CETAK/PRINT' => 'badge-success',
    'P'           => 'badge-success',
    'VOID PP'     => 'badge-danger',
    'VP'          => 'badge-danger',
];
$statusClass = $statusMap[$statusCode] ?? 'badge-secondary';
?>
<link rel="stylesheet" href="<?= base_url('assets/pagejs/purchase/pp/pp_theme.css') ?>">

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

    <?php echo $message; ?>

    <div class="row">
        <div class="col-md-12">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fa fa-address-card"></i> Detail Permintaan Pembelian
                    </h3>
                    <div class="float-right">
                        <span class="badge <?= $statusClass ?>" style="font-size:12px; padding:5px 8px;">
                            <?= esc($statusText) ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">

                    <div class="section-block">
                        <div class="section-header">
                            <i class="fa fa-address-card"></i> Permintaan Pembelian
                        </div>

                        <div class="row">

                            <!-- KOLOM 1 -->
                            <div class="col-lg-3 col-md-6">
                                <div class="form-group">
                                    <label for="cabang">Cabang / Job</label>
                                    <input type="text" name="cabang" id="cabang" class="form-control"
                                           value="<?= esc($vCabang) ?>" readonly>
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
                                           value="<?= esc($vDate) ?>" readonly>
                                </div>

                                <div class="form-group">
                                    <label for="estpakai">Estimasi Tanggal Pakai</label>
                                    <input type="text" name="estpakai" id="estpakai" class="form-control"
                                           value="<?= esc($vEst) ?>" readonly>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="pemohon">Pemohon</label>
                                    <input type="text" name="pemohon" id="pemohon" class="form-control"
                                           value="<?= esc($vPemohon) ?>" readonly>
                                </div>
                            </div>

                            <!-- KOLOM 3 -->
                            <div class="col-lg-6 col-md-12">
                                <div class="form-group mb-0">
                                    <label for="keterangan">Keterangan</label>
                                    <textarea name="keterangan" id="keterangan" class="form-control" rows="6" readonly
                                              style="text-transform:uppercase;"><?= esc($vKet) ?></textarea>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="card card-primary mt-3 mb-0">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fa fa-list-alt"></i> Detail Barang
                            </h3>
                            <div class="float-right">
                                <span class="badge badge-light" style="font-size:12px;">
                                    <?= count($rows) ?> baris
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="pp-grid-toolbar">
                                <label class="mr-2 mb-0">Search:</label>
                                <input type="text"
                                       id="ppGridSearch"
                                       class="form-control form-control-sm"
                                       style="width:280px;"
                                       placeholder="Cari barang / spesifikasi / capex / keterangan..."
                                       autocomplete="off">
                            </div>

                            <div class="pp-detail-scroll">
                                <table id="ppGrid" class="table table-bordered table-striped">
                                    <thead>
                                    <tr>
                                        <th class="pp-sortable" data-key="idbarang" style="min-width:220px;">ID Barang</th>
                                        <th class="pp-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                        <th class="pp-sortable" data-key="batch" style="min-width:190px;">Batch / Spec</th>
                                        <th class="pp-sortable" data-key="capexno" style="min-width:150px;">No. Capex</th>
                                        <th class="pp-sortable" data-key="unit" style="min-width:90px;">Satuan</th>
                                        <th class="pp-sortable text-end" data-key="qty" style="min-width:110px;">Qty</th>
                                        <th class="pp-sortable" data-key="description" style="min-width:200px;">Keterangan</th>
                                        <th style="min-width:110px;">Status</th>
                                    </tr>
                                    </thead>
                                    <tbody id="ppGridBody">
                                    </tbody>
                                    <tfoot>
                                    <tr>
                                        <td colspan="5" class="text-right">GRAND TOTAL :</td>
                                        <td class="text-end" id="totalQty">0.0000</td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-light">
                            <a href="<?= base_url('purchase/trans/pp') ?>"
                               class="btn btn-default float-left">
                                <i class="fa fa-arrow-left"></i> Back
                            </a>

                            <button type="button"
                                    id="btnDeletePP"
                                    class="btn btn-danger float-right"
                                    data-docno="<?= esc($docnoParam ?? '') ?>"
                                    <?= !empty($canDelete) ? '' : 'disabled title="Hanya dokumen status FINAL USER (F) milik Anda yang dapat dihapus"' ?>>
                                <i class="fa fa-trash"></i> Hapus PP
                            </button>
                        </div>
                    </div>

                </div>
                <!-- /.card-body -->
            </div>
            <!-- /.card -->
        </div>
        <!-- /.col -->
    </div>
    <!-- /.row -->
</div>
<!-- /.corp-form-container -->

<script type="text/javascript">
    window.PP_DTL_ROWS = <?= json_encode($rows) ?>;
</script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/pp/pp_detail_grid.js') ?>"></script>


