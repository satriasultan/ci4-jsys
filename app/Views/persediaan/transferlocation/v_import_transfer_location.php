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
$importErrors  = isset($importErrors) && is_array($importErrors) ? $importErrors : array();
$docs          = isset($docs) && is_array($docs) ? $docs : array();
$canSave       = !empty($canSave);
$adaStaging    = !empty($docs);
$jumlahError   = count($importErrors);
$stagingReady  = !empty($stagingReady);
?>

<style>
    .tl-hero { background: linear-gradient(135deg,#0b5ed7 0%,#3d8bfd 60%,#7cb2ff 100%); color:#fff; border-radius:1rem; }
    .tl-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .tl-hero .btn-light { font-weight:600; }
    .tl-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; transition:box-shadow .15s ease,border-color .15s ease; }
    .tl-step .tl-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#e7f1ff; color:#0d6efd; flex:0 0 auto; }
    .tl-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .tl-step.is-done .tl-step-no { background:#198754; color:#fff; }
    .tl-step.is-active { border-color:#0d6efd; box-shadow:0 0 0 .2rem rgba(13,110,253,.12); }
    .tl-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.5rem 1rem; text-align:center; cursor:pointer; background:#fbfdff; transition:border-color .15s ease,background .15s ease; }
    .tl-dropzone:hover, .tl-dropzone.is-drag { border-color:#0d6efd; background:#f0f7ff; }
    .tl-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .tl-drop-ico { font-size:28px; color:#0d6efd; }
    .tl-dropzone.has-file .tl-drop-ico { color:#198754; }
    .tl-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .tl-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    #tableImportTransferLokasi thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    #tableImportTransferLokasi tbody td { vertical-align:middle; }
    .tl-doc-toggle { text-decoration:none; font-weight:600; }
    .tl-doc-toggle .fa { transition:transform .15s ease; }
    .tl-doc-toggle[aria-expanded="true"] .fa { transform:rotate(90deg); }
    .tl-detail-wrap { background:#f8fafc; }
    #tableImportTransferLokasi tr.collapsing { display:table-row; }
    #tableImportTransferLokasi tr.collapse:not(.show) { display:none; }
    .tl-kode { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.82rem; }
</style>

<div class="row">
    <div class="col-12">
        <div class="tl-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="tl-hero-ico"><i class="fa fa-file-excel-o"></i></div>
                <div>
                    <h4 class="mb-1 fw-bold">Import Transfer Antar Lokasi</h4>
                    <div class="small" style="opacity:.85;">Unggah Excel &rarr; staging &rarr; kroscek &rarr; simpan final ke transaksi transfer antar lokasi.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= base_url('persediaan/trans/templateImportTransferLokasi') ?>" class="btn btn-light btn-sm px-3">
                    <i class="fa fa-download me-1"></i> Unduh Template
                </a>
                <span class="badge bg-light text-dark border tl-mono d-none d-lg-inline">template_import_transfer_lokasi.xlsx</span>
                <a href="<?= base_url('persediaan/trans/transfer_lokasi') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fa fa-list me-1"></i> Daftar Transfer
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (!$stagingReady): ?>
<div class="alert alert-warning d-flex align-items-start gap-2">
    <i class="fa fa-database mt-1"></i>
    <div>
        <div class="fw-semibold">Tabel staging import belum tersedia pada database.</div>
        <div class="small">
            Jalankan script <code>sql/create_transfer_location_import_staging.sql</code> terlebih dahulu
            agar proses unggah, kroscek, dan simpan final dapat berjalan.
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col">
        <div class="tl-step is-done p-3">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="tl-step-no"><i class="fa fa-check"></i></span>
                <span class="fw-semibold">1. Siapkan file</span>
            </div>
            <div class="small text-muted">Unduh template, isi 12 kolom sesuai urutan, lalu simpan sebagai XLSX.</div>
        </div>
    </div>
    <div class="col">
        <div class="tl-step p-3 <?= $adaStaging ? 'is-done' : 'is-active' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="tl-step-no"><?= $adaStaging ? '<i class="fa fa-check"></i>' : '2' ?></span>
                <span class="fw-semibold">2. Unggah &amp; kroscek</span>
            </div>
            <div class="small text-muted">Validasi cabang, gudang asal/tujuan, barang, satuan, stok, duplikat NOBUKTI, dan periode closing.</div>
        </div>
    </div>
    <div class="col">
        <div class="tl-step p-3 <?= $canSave ? 'is-active' : '' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="tl-step-no">3</span>
                <span class="fw-semibold">3. Simpan final</span>
            </div>
            <div class="small text-muted">Posting ke transaksi transfer (status E &rarr; F), staging otomatis dibersihkan.</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0 fw-semibold"><i class="fa fa-cloud-upload text-primary me-2"></i>Unggah File Import</h5>
                    <span class="badge bg-light text-dark border">XLSX &middot; XLS &middot; CSV &middot; maks 10 MB</span>
                </div>
            </div>
            <div class="card-body">
                <form id="form-import-tl" action="<?= base_url('persediaan/trans/prosesImportTransferLokasi') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <label class="tl-dropzone" id="tl-dropzone" for="file_import">
                        <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv">
                        <div class="tl-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                        <div class="tl-file-name" id="tl-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                        <div class="small text-muted mt-1" id="tl-file-meta">Belum ada file dipilih</div>
                    </label>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="small text-muted">
                            <i class="fa fa-shield me-1"></i>Data hasil unggah hanya masuk staging, belum menjadi transaksi.
                        </div>
                        <button type="submit" class="btn btn-primary px-4" id="btn-upload" <?= $stagingReady ? '' : 'disabled' ?>>
                            <i class="fa fa-upload me-1"></i> Upload &amp; Kroscek
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="accordion accordion-flush" id="tl-petunjuk">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#tl-petunjuk-isi" aria-expanded="false"
                                    aria-controls="tl-petunjuk-isi">
                                <i class="fa fa-info-circle text-primary me-2"></i> Petunjuk pengisian
                            </button>
                        </h2>
                        <div id="tl-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#tl-petunjuk">
                            <div class="accordion-body px-0 pt-2">
                                <ol class="ps-3 mb-0 small text-muted">
                                    <li>Satu baris Excel = satu baris detail barang pada dokumen transfer.</li>
                                    <li>NOBUKTI maksimal 30 karakter dan harus baru (belum ada pada transaksi transfer maupun draft input).</li>
                                    <li>TANGGAL TRL berformat <b>DD-MM-YYYY</b>.</li>
                                    <li>CABANG diisi kode atau nama cabang (contoh <b>PLANT I</b> / <b>01.01</b>). Bila diisi cabang induk (PT JATIM TAMAN STEEL MFG), cabang dokumen otomatis mengikuti cabang gudang asal.</li>
                                    <li>GUDANG ASAL dan GUDANG TUJUAN diisi kode gudang (contoh <b>16401</b> &rarr; <b>16301</b>) dan tidak boleh sama.</li>
                                    <li>IDBARANG harus terdaftar pada master barang; BATCH/SPEC boleh dikosongkan.</li>
                                    <li>QTY SENT harus <b>lebih besar dari 0</b>; desimal memakai titik. SATUAN harus terdaftar pada satuan barang (kosong = satuan dasar).</li>
                                    <li>Nilai (harga rata-rata) dihitung otomatis dari gudang asal saat simpan final.</li>
                                    <li>Baris dengan NOBUKTI sama wajib memiliki CABANG, TANGGAL TRL, GUDANG, dan KETERANGAN HEADER yang sama.</li>
                                    <li>Transaksi pada periode yang sudah <b>tutup</b> tidak dapat diposting.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="border-top mt-2 pt-3">
                    <div class="small fw-semibold text-uppercase text-muted mb-2">Urutan kolom template</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach (array('CABANG', 'NOBUKTI', 'TANGGAL TRL', 'GUDANG ASAL', 'GUDANG TUJUAN', 'KETERANGAN HEADER', 'IDBARANG', 'NAMA BARANG', 'BATCH/SPEC', 'QTY SENT', 'SATUAN', 'KETERANGAN DETAIL') as $i => $kolom): ?>
                            <span class="badge bg-light text-dark border"><?= ($i + 1) . '. ' . esc($kolom) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($jumlahError > 0): ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold text-danger"><i class="fa fa-exclamation-triangle me-2"></i>Perlu Diperbaiki</h5>
            <span class="badge bg-danger rounded-pill"><?= $jumlahError ?> temuan</span>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="alert alert-danger py-2 px-3 small mb-3">
            <i class="fa fa-ban me-1"></i> Simpan final dinonaktifkan sampai seluruh temuan di bawah diselesaikan.
        </div>
        <div class="table-responsive" style="max-height:340px;overflow-y:auto;">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:78px;" class="text-center">Baris</th>
                        <th style="width:200px;">NOBUKTI</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importErrors as $err): ?>
                        <?php $errDocno = trim((string) ($err['docno'] ?? '')); ?>
                        <tr>
                            <td class="text-center text-muted"><?= (($err['row'] ?? '') === '' || ($err['row'] ?? '') === null) ? '-' : (int) $err['row'] ?></td>
                            <td class="tl-kode"><?= $errDocno === '' ? '<span class="text-muted">-</span>' : esc($errDocno) ?></td>
                            <td class="small"><?= esc((string) ($err['message'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!$adaStaging): ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-body text-center py-5">
        <div class="mb-3 text-muted" style="font-size:2.5rem;opacity:.45;"><i class="fa fa-inbox"></i></div>
        <h5 class="fw-semibold mb-1">Belum ada data staging</h5>
        <p class="small text-muted mb-0">
            Unggah file import untuk memulai kroscek. Tabel staging hanya menampilkan NOBUKTI hasil unggahan Anda.
        </p>
    </div>
</div>
<?php endif; ?>

<?php if ($adaStaging): ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold"><i class="fa fa-table text-primary me-2"></i>Hasil Kroscek Staging</h5>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-primary rounded-pill"><?= count($docs) ?> dokumen</span>
                <span class="badge bg-secondary rounded-pill"><?= (int) $totalDetail ?> baris</span>
                <?php if ($canSave): ?>
                    <span class="badge bg-success rounded-pill"><i class="fa fa-check me-1"></i>Valid &amp; siap final</span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark rounded-pill"><i class="fa fa-exclamation-triangle me-1"></i>Belum siap final</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="card-body pt-2">
        <div class="row g-2 mb-3">
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Dokumen</div>
                    <div class="fs-5 fw-bold"><?= count($docs) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Baris Detail</div>
                    <div class="fs-5 fw-bold"><?= (int) $totalDetail ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Total Qty</div>
                    <div class="fs-6 fw-bold tl-mono text-primary"><?= number_format((float) ($totalQty ?? 0), 2, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Total Nilai</div>
                    <div class="fs-6 fw-bold tl-mono text-primary"><?= number_format((float) ($totalNilai ?? 0), 2, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive border rounded-3">
            <table class="table table-hover align-middle mb-0" id="tableImportTransferLokasi" style="width:100%;">
                <thead class="table-light">
                    <tr>
                        <th style="width:48px;" class="text-center">No</th>
                        <th style="min-width:180px;">NOBUKTI</th>
                        <th style="min-width:104px;">TANGGAL</th>
                        <th style="min-width:170px;">CABANG</th>
                        <th style="min-width:130px;">GUDANG ASAL</th>
                        <th style="min-width:130px;">GUDANG TUJUAN</th>
                        <th style="min-width:200px;">KETERANGAN</th>
                        <th style="width:70px;" class="text-center">BARIS</th>
                        <th style="min-width:110px;" class="text-end">QTY</th>
                        <th style="min-width:140px;" class="text-end">NILAI</th>
                        <th style="min-width:150px;" class="text-center">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 0; foreach ($docs as $doc): $no++; ?>
                        <?php
                        $docDate       = (string) ($doc['docdate'] ?? '');
                        $jmlBaris      = (int) ($doc['detail_count'] ?? 0);
                        $adaStokKurang = empty($doc['stock_ok']);

                        if (!empty($doc['exists'])) {
                            $statusTxt = 'NOBUKTI SUDAH ADA';
                            $statusCls = 'bg-danger';
                            $statusIco = 'fa-copy';
                        } elseif (!empty($doc['draft'])) {
                            $statusTxt = 'MASIH DRAFT';
                            $statusCls = 'bg-warning text-dark';
                            $statusIco = 'fa-pencil';
                        } elseif (!empty($doc['closed'])) {
                            $statusTxt = 'PERIODE TUTUP';
                            $statusCls = 'bg-warning text-dark';
                            $statusIco = 'fa-lock';
                        } elseif ($adaStokKurang || $jmlBaris === 0) {
                            $statusTxt = $adaStokKurang ? 'STOK KURANG' : 'TANPA DETAIL';
                            $statusCls = 'bg-danger';
                            $statusIco = 'fa-exclamation-triangle';
                        } else {
                            $statusTxt = 'SIAP';
                            $statusCls = 'bg-success';
                            $statusIco = 'fa-check';
                        }
                        ?>
                        <tr>
                            <td class="text-center text-muted"><?= $no ?></td>
                            <td>
                                <a class="tl-doc-toggle" data-bs-toggle="collapse" href="#tl-detail-<?= $no ?>"
                                   role="button" aria-expanded="false" aria-controls="tl-detail-<?= $no ?>">
                                    <i class="fa fa-caret-right me-1 text-primary"></i><?= esc((string) $doc['docno']) ?>
                                </a>
                            </td>
                            <td class="text-center"><?= esc($docDate) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= esc(trim((string) ($doc['cabang'] ?? ''))) ?></span>
                                <?php if (!empty($doc['nmbranch'])): ?>
                                    <div class="small text-muted"><?= esc((string) $doc['nmbranch']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <span class="tl-kode"><?= esc(trim((string) ($doc['idlocation_from'] ?? ''))) ?></span>
                                <?php if (!empty($doc['nmlocation_from'])): ?>
                                    <div class="text-muted"><?= esc((string) $doc['nmlocation_from']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <span class="tl-kode"><?= esc(trim((string) ($doc['idlocation_to'] ?? ''))) ?></span>
                                <?php if (!empty($doc['nmlocation_to'])): ?>
                                    <div class="text-muted"><?= esc((string) $doc['nmlocation_to']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= esc((string) ($doc['keterangan'] ?? '')) ?></td>
                            <td class="text-center"><span class="badge bg-light text-dark border"><?= $jmlBaris ?></span></td>
                            <td class="text-end tl-mono"><?= number_format((float) ($doc['total_qty'] ?? 0), 2, ',', '.') ?></td>
                            <td class="text-end tl-mono"><?= number_format((float) ($doc['total_nilai'] ?? 0), 2, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge <?= $statusCls ?> rounded-pill"><i class="fa <?= $statusIco ?> me-1"></i><?= $statusTxt ?></span>
                            </td>
                        </tr>
                        <tr class="collapse" id="tl-detail-<?= $no ?>">
                            <td colspan="11" class="p-0 tl-detail-wrap">
                                <div class="p-3">
                                    <div class="table-responsive bg-white border rounded-3">
                                        <table class="table table-sm mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width:44px;" class="text-center">#</th>
                                                    <th style="min-width:140px;">ID BARANG</th>
                                                    <th style="min-width:210px;">NAMA BARANG</th>
                                                    <th style="min-width:120px;">BATCH/SPEC</th>
                                                    <th style="min-width:100px;" class="text-end">QTY</th>
                                                    <th style="width:70px;" class="text-center">SATUAN</th>
                                                    <th style="width:70px;" class="text-end">KONV</th>
                                                    <th style="min-width:100px;" class="text-end">QTY BASE</th>
                                                    <th style="min-width:110px;" class="text-end">STOK ASAL</th>
                                                    <th style="min-width:110px;" class="text-end">NILAI</th>
                                                    <th style="min-width:120px;" class="text-end">NILAI TOTAL</th>
                                                    <th style="min-width:180px;">KETERANGAN</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $ln = 0; $subQty = 0.0; $subNilai = 0.0; ?>
                                                <?php foreach (($doc['details'] ?? array()) as $dtl): $ln++; ?>
                                                    <?php
                                                    $qtyRow   = (float) ($dtl['qty'] ?? 0);
                                                    $qtyBase  = (float) ($dtl['qty_base'] ?? 0);
                                                    $nilaiRow = (float) ($dtl['valsum'] ?? 0);
                                                    $stokRow  = (float) ($dtl['qtystock'] ?? 0);
                                                    $subQty   += $qtyRow;
                                                    $subNilai += $nilaiRow;
                                                    ?>
                                                    <tr>
                                                        <td class="text-center text-muted"><?= $ln ?></td>
                                                        <td class="tl-kode"><?= esc(trim((string) ($dtl['idbarang'] ?? ''))) ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['nmbarang'] ?? ''))) ?></td>
                                                        <td class="small"><?= trim((string) ($dtl['batch'] ?? '')) !== '' ? esc(trim((string) $dtl['batch'])) : '<span class="text-muted">-</span>' ?></td>
                                                        <td class="text-end tl-mono"><?= number_format($qtyRow, 2, ',', '.') ?></td>
                                                        <td class="text-center"><?= esc(trim((string) ($dtl['unit'] ?? ''))) ?></td>
                                                        <td class="text-end tl-mono"><?= number_format((float) ($dtl['conversion_factor'] ?? 1), 2, ',', '.') ?></td>
                                                        <td class="text-end tl-mono"><?= number_format($qtyBase, 2, ',', '.') ?></td>
                                                        <td class="text-end tl-mono"><?= number_format($stokRow, 2, ',', '.') ?></td>
                                                        <td class="text-end tl-mono"><?= number_format((float) ($dtl['val'] ?? 0), 2, ',', '.') ?></td>
                                                        <td class="text-end tl-mono"><?= number_format($nilaiRow, 2, ',', '.') ?></td>
                                                        <td class="small text-muted"><?= esc((string) ($dtl['description'] ?? '')) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-light">
                                                    <th colspan="7" class="text-end small">Subtotal</th>
                                                    <th class="text-end tl-mono fw-semibold"><?= number_format($subQty, 2, ',', '.') ?></th>
                                                    <th class="text-end"></th>
                                                    <th class="text-end"></th>
                                                    <th class="text-end tl-mono fw-semibold"><?= number_format($subNilai, 2, ',', '.') ?></th>
                                                    <th class="text-end"></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white border-0 py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small text-muted">
                <?php if ($canSave): ?>
                    <i class="fa fa-check-circle text-success me-1"></i>
                    Semua baris valid. Simpan final akan memposting dokumen ke transaksi transfer lalu membersihkan staging.
                <?php else: ?>
                    <i class="fa fa-exclamation-circle text-warning me-1"></i>
                    Simpan final nonaktif selama masih ada temuan pada dokumen di atas.
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="<?= base_url('persediaan/trans/cancelImportTransferLokasi') ?>" method="post" id="form-cancel-import-tl" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger" id="btn-cancel-import-tl">
                        <i class="fa fa-trash me-1"></i> Batalkan Import
                    </button>
                </form>
                <form action="<?= base_url('persediaan/trans/simpanFinalImportTransferLokasi') ?>" method="post" id="form-simpan-final-tl" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success px-4" id="btn-simpan-final-tl" <?= $canSave ? '' : 'disabled' ?>>
                        <i class="fa fa-check-circle me-1"></i> Simpan Final
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var input      = document.getElementById('file_import');
    var dropzone   = document.getElementById('tl-dropzone');
    var fileName   = document.getElementById('tl-file-name');
    var fileMeta   = document.getElementById('tl-file-meta');
    var uploadForm = document.getElementById('form-import-tl');
    var btnUpload  = document.getElementById('btn-upload');

    function formatSize(bytes) {
        var kb = bytes / 1024;
        return kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : kb.toFixed(1) + ' KB';
    }

    function tampilkanFile() {
        if (!input || !input.files || !input.files.length) {
            if (fileName) fileName.textContent = 'Tarik & lepas file di sini, atau klik untuk memilih';
            if (fileMeta) fileMeta.textContent = 'Belum ada file dipilih';
            if (dropzone) dropzone.classList.remove('has-file');
            return;
        }

        var f = input.files[0];
        if (fileName) fileName.textContent = f.name;
        if (fileMeta) fileMeta.textContent = formatSize(f.size) + ' - siap diunggah';
        if (dropzone) dropzone.classList.add('has-file');
    }

    if (input) {
        input.addEventListener('change', tampilkanFile);

        if (dropzone) {
            ['dragenter', 'dragover'].forEach(function (evt) {
                dropzone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropzone.classList.add('is-drag');
                });
            });
            ['dragleave', 'drop'].forEach(function (evt) {
                dropzone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropzone.classList.remove('is-drag');
                });
            });
            dropzone.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    tampilkanFile();
                }
            });
        }
    }

    if (uploadForm) {
        uploadForm.addEventListener('submit', function (e) {
            if (!input || !input.files || !input.files.length) {
                e.preventDefault();
                if (window.Swal) {
                    Swal.fire({ icon: 'warning', title: 'File belum dipilih', text: 'Pilih file XLSX, XLS, atau CSV terlebih dahulu.' });
                } else {
                    alert('Pilih file terlebih dahulu.');
                }
                return;
            }

            var ext = (input.value.split('.').pop() || '').toLowerCase();
            if (['xlsx', 'xls', 'csv'].indexOf(ext) === -1) {
                e.preventDefault();
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Format tidak didukung', text: 'Gunakan file XLSX, XLS, atau CSV.' });
                } else {
                    alert('Format file harus XLSX, XLS, atau CSV.');
                }
                return;
            }

            if (btnUpload) {
                btnUpload.disabled = true;
                btnUpload.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
            }
        });
    }

    function bindConfirm(formId, buttonId, busyHtml, config) {
        var form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();

            var tanya = window.Swal
                ? Swal.fire({
                    icon: config.icon || 'question',
                    title: config.title,
                    text: config.text,
                    showCancelButton: true,
                    confirmButtonText: config.ok,
                    cancelButtonText: 'Batal',
                    confirmButtonColor: config.color || '#0d6efd',
                    reverseButtons: true
                }).then(function (r) { return r.isConfirmed; })
                : Promise.resolve(window.confirm(config.text));

            tanya.then(function (ok) {
                if (!ok) return;
                var btn = document.getElementById(buttonId);
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = busyHtml;
                }
                form.dataset.confirmed = '1';
                form.submit();
            });
        });
    }

    bindConfirm('form-simpan-final-tl', 'btn-simpan-final-tl', '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...', {
        title: 'Simpan Final?',
        text: 'Seluruh dokumen staging akan diposting menjadi transaksi transfer antar lokasi dan staging dibersihkan.',
        ok: 'Ya, Simpan Final',
        color: '#198754'
    });

    bindConfirm('form-cancel-import-tl', 'btn-cancel-import-tl', '<span class="spinner-border spinner-border-sm me-2"></span>Membersihkan...', {
        icon: 'warning',
        title: 'Batalkan Import?',
        text: 'Seluruh data staging hasil unggahan akan dihapus.',
        ok: 'Ya, Batalkan',
        color: '#dc3545'
    });
});
</script>





