<?php
/* =====================================================================
   DETAIL VOID PO (I.P.A.4) - READ ONLY
   Tampilan disamakan dengan halaman Input Void PP (voidpo_theme.css).
   Sumber: sc_trx.voidpo (header) + sc_trx.voidpo_dtl (detail)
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
    'VOID PO'     => 'badge-danger',
    'VP'          => 'badge-danger',
];
$statusClass = $statusMap[$statusCode] ?? 'badge-secondary';
?>
<link rel="stylesheet" href="<?= base_url('assets/pagejs/purchase/voidpo/voidpo_theme.css') ?>">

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
                        <i class="fa fa-address-card"></i> Detail Void Purchase Order
                    </h3>
                    <div class="float-right">
                        <span class="badge <?= $statusClass ?>" style="font-size:12px; padding:5px 8px;">
                            <?= esc($statusText) ?>
                        </span>
                        <?php
                        $vmode = strtoupper(trim((string) ($dtldata['voidmode'] ?? '')));
                        $modeMap = [
                            'N' => ['VOID PERMANEN', 'badge-dark'],
                            'O' => ['AJUKAN PP OUTSTANDING', 'badge-warning'],
                            'A' => ['PP OUTSTANDING (APPROVED)', 'badge-success'],
                            'R' => ['PP OUTSTANDING (DITOLAK)', 'badge-secondary'],
                        ];
                        $modeInfo = $modeMap[$vmode] ?? null;
                        ?>
                        <?php if ($modeInfo): ?>
                            <span class="badge <?= $modeInfo[1] ?>" style="font-size:12px; padding:5px 8px;">
                                <?= esc($modeInfo[0]) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">

                    <div class="section-block">
                        <div class="section-header">
                            <i class="fa fa-address-card"></i> Void Purchase Order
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

                                <div class="form-group mb-0">
                                    <label for="kdsupplier">Supplier</label>
                                    <input type="text" name="kdsupplier" id="kdsupplier" class="form-control"
                                           value="<?= esc($v('kdsupplier')) ?>" readonly>
                                </div>
                            </div>

                            <!-- KOLOM 3 -->
                            <div class="col-lg-6 col-md-12">
                                <div class="form-group mb-0">
                                    <label for="statusText">Status</label>
                                    <input type="text" name="statusText" id="statusText" class="form-control"
                                           value="<?= esc($statusText) ?>" readonly>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="card card-primary mt-3 mb-0">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fa fa-list-alt"></i> Detail PO &amp; Barang
                            </h3>
                            <div class="float-right">
                                <span class="badge badge-light" style="font-size:12px;">
                                    <?= count($rows) ?> baris
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="vpo-grid-toolbar">
                                <label class="mr-2 mb-0">Search:</label>
                                <input type="text"
                                       id="vpoGridSearch"
                                       class="form-control form-control-sm"
                                       style="width:280px;"
                                       placeholder="Cari PO / barang / capex..."
                                       autocomplete="off">

                                <span class="ml-3">
                                    <i class="fa fa-list-ol"></i> Total:
                                    <strong id="vpoDetailTotalRow">0</strong> baris
                                </span>
                            </div>

                            <div class="vpo-detail-scroll">
                                <table id="vpoGrid" class="table table-bordered table-striped">
                                    <thead>
                                    <tr>
                                        <th class="vpo-sortable" data-key="docnopo" style="min-width:190px;">PO</th>
                                        <th class="vpo-sortable" data-key="idbarang" style="min-width:200px;">ID Barang</th>
                                        <th class="vpo-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                        <th class="vpo-sortable" data-key="capexno" style="min-width:150px;">No. Capex</th>
                                        <th class="vpo-sortable" data-key="unit" style="min-width:90px;">Satuan</th>
                                        <th class="vpo-sortable text-end" data-key="qty" style="min-width:120px;">Qty</th>
                                        <th class="vpo-sortable text-end" data-key="harga" style="min-width:130px;">Harga</th>
                                        <th class="vpo-sortable text-end" data-key="nilai" style="min-width:140px;">Nilai</th>
                                        <th style="min-width:110px;">Status</th>
                                    </tr>
                                    </thead>
                                    <tbody id="vpoGridBody">
                                    </tbody>
                                    <tfoot>
                                    <tr>
                                        <td colspan="6" class="text-right">GRAND TOTAL :</td>
                                        <td class="text-end" id="totalQty">0.0000</td>
                                        <td></td>
                                        <td class="text-end" id="totalNilai">0.0000</td>
                                        <td></td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-light">
                            <a href="<?= base_url('purchase/trans/voidpo') ?>"
                               class="btn btn-default float-left">
                                <i class="fa fa-arrow-left"></i> Back
                            </a>

                            <button type="button"
                                    id="btnDeleteVoidPO"
                                    class="btn btn-danger float-right"
                                    data-docno="<?= esc($docnoParam ?? '') ?>"
                                    <?= !empty($canDelete) ? '' : 'disabled title="Hanya dokumen status FINAL USER (F) milik Anda yang dapat dihapus"' ?>>
                                <i class="fa fa-trash"></i> Hapus Void PO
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
    window.VPO_DTL_ROWS = <?= json_encode($rows) ?>;
</script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/voidpo/voidpo_detail_grid.js') ?>"></script>


