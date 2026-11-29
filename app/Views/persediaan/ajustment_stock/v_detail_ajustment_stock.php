<!-- v_detail_ajustment_stock — VIEW ONLY (tampilan disamakan dengan Transfer Lokasi) -->

<link rel="stylesheet" href="<?= base_url('assets/pagejs/persediaan/persediaan_form_theme.css') ?>">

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
    $hdr    = isset($hdr) && is_array($hdr) ? $hdr : [];
    $trxDtl = isset($dtldata) && is_array($dtldata) ? $dtldata : [];

    $pickVal = function ($key, $fallback = '') use ($hdr, $trxDtl) {
        $value = $hdr[$key] ?? $trxDtl[$key] ?? $fallback;
        return trim((string) $value);
    };

    $viewDocno = $pickVal('docno');
    $docParts  = explode('/', $viewDocno);

    $viewPrefix = trim($docParts[0] ?? '');
    $viewInfix  = trim($docParts[1] ?? '');
    $viewSuffix = trim($docParts[2] ?? '');

    $viewStatus = strtoupper(trim((string) ($trxDtl['status'] ?? '')));
    $statusMap  = [
        'E' => 'ENTRY / EDIT',
        'F' => 'FINAL',
        'P' => 'CETAK / PRINT',
        'C' => 'CANCEL',
        'X' => 'CANCEL',
    ];
    $viewStatusText = $statusMap[$viewStatus] ?? $viewStatus;
    ?>

    <div class="row">
        <form action="#" method="post" id="formAjustmentStockView">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa fa-adjust"></i> Detail Ajustment Stock</h3>
                    </div>
                    <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Master
                            </div>
                            <div class="row">

                                <!-- KOLOM 1 -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="cabang">Cabang / Job</label>
                                        <input type="text" name="cabang" id="cabang" class="form-control" readonly
                                               value="<?= esc($pickVal('nmcabang')) ?>">
                                    </div>

                                    <div class="form-group mb-0">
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

                                <!-- KOLOM 2 -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="docdate">Tanggal</label>
                                        <input type="text" name="docdate" id="docdate" class="form-control" readonly
                                               value="<?= esc($pickVal('docdate')) ?>">
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="docref">No. Referensi</label>
                                        <input name="docref" id="docref" class="form-control" readonly
                                               value="<?= esc($pickVal('docref')) ?>">
                                    </div>
                                </div>

                                <!-- KOLOM 3 -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="pemohon">Pemohon</label>
                                        <input type="text" name="pemohon" id="pemohon" class="form-control" readonly
                                               value="<?= esc($pickVal('pemohon')) ?>">
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="status">Status</label>
                                        <input type="text" name="status" id="status" class="form-control" readonly
                                               value="<?= esc($viewStatusText) ?>">
                                    </div>
                                </div>

                                <!-- KOLOM 4 -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group mb-0">
                                        <label for="keterangan">Keterangan</label>
                                        <textarea name="keterangan" id="keterangan" class="form-control" rows="4" readonly
                                                  style="text-transform:uppercase;"><?= esc($pickVal('description')) ?></textarea>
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
                                   placeholder="Cari ID / Nama / Gudang / Spec / Keterangan..."
                                   autocomplete="off">
                        </div>

                        <div class="tl-detail-scroll">
                            <table id="tmp_ajustmentdtl" class="table table-bordered table-striped">
                                <thead>
                                <tr>
                                    <th class="tl-sortable" data-key="idbarang" style="min-width:220px;">ID Barang</th>
                                    <th class="tl-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                    <th class="tl-sortable" data-key="idlocation" style="min-width:140px;">Gudang</th>
                                    <th class="tl-sortable text-center" data-key="dk" style="min-width:70px;">DK</th>
                                    <th class="tl-sortable" data-key="batch" style="min-width:140px;">Spec</th>
                                    <th class="tl-sortable" data-key="unit" style="min-width:90px;">Satuan</th>
                                    <th class="tl-sortable text-end" data-key="qty" style="min-width:110px;">Qty</th>
                                    <th class="tl-sortable text-end" data-key="valqty" style="min-width:120px;">Harga</th>
                                    <th class="tl-sortable text-end" data-key="val" style="min-width:130px;">Nilai</th>
                                    <th class="tl-sortable" data-key="description" style="min-width:190px;">Keterangan</th>
                                </tr>
                                </thead>
                                <tbody id="tmpAjustmentBody">
                                </tbody>
                                <tfoot>
                                <tr class="text-bold">
                                    <td colspan="6" class="text-right">GRAND TOTAL :</td>
                                    <td class="text-end" id="astTotalQty">0</td>
                                    <td></td>
                                    <td class="text-end" id="astTotalVal">0</td>
                                    <td></td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <a href="<?= base_url('persediaan/trans/ajustment_stock') ?>"
                           class="btn btn-default float-left">
                            <i class="fa fa-arrow-left"></i>
                            Back
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>

</div><!-- /.corp-form-container -->

<script type="application/javascript" src="<?= base_url('assets/pagejs/persediaan/ajustment_stock/ajustment_stock_detail_grid.js') ?>"></script>

