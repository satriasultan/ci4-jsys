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
$importSkipped = isset($importSkipped) && is_array($importSkipped) ? $importSkipped : array();
$docs          = isset($docs) && is_array($docs) ? $docs : array();
$canSave       = !empty($canSave);
$adaStaging    = !empty($docs);
$jumlahError   = count($importErrors);
?>

<style>
    .pnmimp-hero { background: linear-gradient(135deg,#0b5ed7 0%,#3d8bfd 60%,#7cb2ff 100%); color:#fff; border-radius:1rem; }
    .pnmimp-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .pnmimp-hero .btn-light { font-weight:600; }
    .pnmimp-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; transition:box-shadow .15s ease,border-color .15s ease; }
    .pnmimp-step .pnmimp-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#e7f1ff; color:#0d6efd; flex:0 0 auto; }
    .pnmimp-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .pnmimp-step.is-done .pnmimp-step-no { background:#198754; color:#fff; }
    .pnmimp-step.is-active { border-color:#0d6efd; box-shadow:0 0 0 .2rem rgba(13,110,253,.12); }
    .pnmimp-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.5rem 1rem; text-align:center; cursor:pointer; background:#fbfdff; transition:border-color .15s ease,background .15s ease; }
    .pnmimp-dropzone:hover, .pnmimp-dropzone.is-drag { border-color:#0d6efd; background:#f0f7ff; }
    .pnmimp-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .pnmimp-drop-ico { font-size:28px; color:#0d6efd; }
    .pnmimp-dropzone.has-file .pnmimp-drop-ico { color:#198754; }
    .pnmimp-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .pnmimp-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    #tableImportPnm thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    #tableImportPnm tbody td { vertical-align:middle; }
    .pnmimp-doc-toggle { text-decoration:none; font-weight:600; }
    .pnmimp-doc-toggle .fa { transition:transform .15s ease; }
    .pnmimp-doc-toggle[aria-expanded="true"] .fa { transform:rotate(90deg); }
    .pnmimp-detail-wrap { background:#f8fafc; }
    #tableImportPnm tr.collapsing { display:table-row; }
    #tableImportPnm tr.collapse:not(.show) { display:none; }
    .pnmimp-kode { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.82rem; }
</style>

<div class="row">
    <div class="col-12">
        <div class="pnmimp-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="pnmimp-hero-ico"><i class="fa fa-file-excel-o"></i></div>
                <div>
                    <h4 class="mb-1 fw-bold">Import Penerimaan Barang</h4>
                    <div class="small" style="opacity:.85;">Unggah Excel &rarr; staging &rarr; kroscek &rarr; simpan final ke transaksi penerimaan barang.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= base_url('persediaan/trans/templateImportPenerimaanBrg') ?>" class="btn btn-light btn-sm px-3">
                    <i class="fa fa-download me-1"></i> Unduh Template
                </a>
                <span class="badge bg-light text-dark border pnmimp-mono d-none d-lg-inline">inq_penerimaan_brg_lengkap_ok.xlsx</span>
                <a href="<?= base_url('persediaan/trans/pnm_barang') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fa fa-list me-1"></i> Daftar Penerimaan
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col">
        <div class="pnmimp-step is-done p-3">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="pnmimp-step-no"><i class="fa fa-check"></i></span>
                <span class="fw-semibold">1. Siapkan file</span>
            </div>
            <div class="small text-muted">Unduh template, isi kolom sesuai urutan, lalu simpan sebagai XLSX/XLS/CSV.</div>
        </div>
    </div>
    <div class="col">
        <div class="pnmimp-step p-3 <?= $adaStaging ? 'is-done' : 'is-active' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="pnmimp-step-no"><?= $adaStaging ? '<i class="fa fa-check"></i>' : '2' ?></span>
                <span class="fw-semibold">2. Unggah &amp; kroscek</span>
            </div>
            <div class="small text-muted">Validasi header (tanggal, kode job, gudang), detail, duplikat nomor bukti, dan COA.</div>
        </div>
    </div>
    <div class="col">
        <div class="pnmimp-step p-3 <?= $canSave ? 'is-active' : '' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="pnmimp-step-no">3</span>
                <span class="fw-semibold">3. Simpan final</span>
            </div>
            <div class="small text-muted">Posting ke transaksi penerimaan barang beserta transaksi persediaan, staging dibersihkan.</div>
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
                <form id="form-import-pnm" action="<?= base_url('persediaan/trans/prosesImportPenerimaanBrg') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <label class="pnmimp-dropzone" id="pnmimp-dropzone" for="file_import">
                        <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv">
                        <div class="pnmimp-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                        <div class="pnmimp-file-name" id="pnmimp-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                        <div class="small text-muted mt-1" id="pnmimp-file-meta">Belum ada file dipilih</div>
                    </label>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="small text-muted">
                            <i class="fa fa-shield me-1"></i>Data hasil unggah hanya masuk staging, belum menjadi transaksi.
                        </div>
                        <button type="submit" class="btn btn-primary px-4" id="btn-upload-pnm">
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
                <div class="accordion accordion-flush" id="pnmimp-petunjuk">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#pnmimp-petunjuk-isi" aria-expanded="false"
                                    aria-controls="pnmimp-petunjuk-isi">
                                <i class="fa fa-info-circle text-primary me-2"></i> Petunjuk pengisian
                            </button>
                        </h2>
                        <div id="pnmimp-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#pnmimp-petunjuk">
                            <div class="accordion-body px-0 pt-2">
                                <ol class="ps-3 mb-0 small text-muted">
                                    <li>Satu baris Excel = satu baris barang pada dokumen penerimaan.</li>
                                    <li>NO.BUKTI maksimal 30 karakter dan harus baru (belum ada pada transaksi penerimaan barang).</li>
                                    <li>TANGGAL berformat <b>DD/MM/YYYY</b>; boleh dikosongkan untuk memakai tanggal hari ini.</li>
                                    <li>KODE JOB wajib sama dengan cabang dari gudang yang dipilih.</li>
                                    <li>Satu NO.BUKTI hanya boleh memakai satu <b>KODE GDG</b> (gudang penerimaan).</li>
                                    <li>KODE GDG, KODE BAG, dan KODE BAHAN harus terdaftar pada master. Dokumen yang barisnya tidak valid akan dilewati (lihat panel "Dokumen Dilewati"), dokumen lain tetap diimpor.</li>
                                    <li>QTY BAHAN harus lebih besar dari 0.</li>
                                    <li>DK diisi <b>D</b> karena penerimaan barang menambah persediaan.</li>
                                    <li>PRICE dan NILAI tanpa pemisah ribuan, desimal memakai titik (maksimal 4 angka desimal, contoh 0.0001).</li>
                                    <li>Baris rekap/total di bagian bawah file (tanpa NO.BUKTI dan KODE BAHAN) otomatis diabaikan.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="border-top mt-2 pt-3">
                    <div class="small fw-semibold text-uppercase text-muted mb-2">Urutan kolom template</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php // Urutan mengikuti header file template Excel (17 kolom, kiri ke kanan). ?>
                        <?php foreach (array('NO.BUKTI', 'TANGGAL', 'KETERANGAN HEADER', 'KODE JOB', 'KODE GDG', 'KODE BAG', 'GUDANG', 'BAGIAN', 'KODE BAHAN', 'NAMA BAHAN', 'QTY BAHAN', 'DK', 'SATUAN', 'NO.BATCH', 'EXPIRED DATE', 'PRICE', 'NILAI') as $i => $kolom): ?>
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
                        <th style="width:200px;">NO.BUKTI</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importErrors as $err): ?>
                        <?php $errDocno = trim((string) ($err['docno'] ?? '')); ?>
                        <tr>
                            <td class="text-center text-muted"><?= ($err['row'] === '' || $err['row'] === null) ? '-' : (int) $err['row'] ?></td>
                            <td class="pnmimp-kode"><?= $errDocno === '' ? '<span class="text-muted">-</span>' : esc($errDocno) ?></td>
                            <td class="small"><?= esc((string) ($err['message'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($importSkipped)): ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold"><i class="fa fa-filter text-warning me-2"></i>Dokumen Dilewati</h5>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark rounded-pill"><?= count($importSkipped) ?> dokumen</span>
                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse"
                        data-bs-target="#pnmimp-skipped-isi" aria-expanded="true" aria-controls="pnmimp-skipped-isi">
                    <i class="fa fa-eye me-1"></i> Lihat detail
                </button>
            </div>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="small text-muted mb-2">
            Dokumen berikut tidak dimasukkan ke staging karena masih ada baris yang tidak lolos validasi
            (master gudang/bagian/barang, tanggal, qty, atau nilai). Perbaiki baris tersebut lalu unggah ulang.
            Dokumen lain yang valid tetap diproses.
        </div>
        <!-- Alasan dokumen dilewati langsung ditampilkan supaya penyebabnya
             tidak perlu diklik terlebih dahulu. -->
        <div id="pnmimp-skipped-isi" class="collapse show">
            <div class="table-responsive" style="max-height:300px;overflow-y:auto;">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:78px;" class="text-center">Baris</th>
                            <th style="width:200px;">NO.BUKTI</th>
                            <th style="width:70px;" class="text-center">Baris Error</th>
                            <th>Alasan Dilewati</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($importSkipped as $skip): ?>
                            <?php $skipDocno = trim((string) ($skip['docno'] ?? '')); ?>
                            <tr>
                                <td class="text-center text-muted"><?= ($skip['row'] === '' || $skip['row'] === null) ? '-' : (int) $skip['row'] ?></td>
                                <td class="pnmimp-kode"><?= $skipDocno === '' ? '<span class="text-muted">-</span>' : esc($skipDocno) ?></td>
                                <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) ($skip['rows'] ?? 0) ?></span></td>
                                <td class="small"><?= esc((string) ($skip['message'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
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
            Unggah file import untuk memulai kroscek. Daftar staging hanya menampilkan nomor bukti hasil unggahan Anda.
        </p>
    </div>
</div>
<?php else: ?>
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
            <div class="col-6 col-md-4">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Dokumen</div>
                    <div class="fs-5 fw-bold"><?= count($docs) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Baris Detail</div>
                    <div class="fs-5 fw-bold"><?= (int) $totalDetail ?></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Total Nilai</div>
                    <div class="fs-6 fw-bold pnmimp-mono text-primary"><?= number_format((float) ($totalNilai ?? 0), 4, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive border rounded-3">
            <table class="table table-hover align-middle mb-0" id="tableImportPnm" style="width:100%;">
                <thead class="table-light">
                    <tr>
                        <th style="width:48px;" class="text-center">No</th>
                        <th style="min-width:180px;">NO.BUKTI</th>
                        <th style="min-width:104px;">TANGGAL</th>
                        <th style="min-width:90px;">KODE JOB</th>
                        <th style="min-width:170px;">GUDANG PENERIMAAN</th>
                        <th style="min-width:150px;">BAGIAN / COST CENTER</th>
                        <th style="min-width:200px;">KETERANGAN</th>
                        <th style="width:70px;" class="text-center">BARIS</th>
                        <th style="min-width:110px;" class="text-end">TOTAL QTY</th>
                        <th style="min-width:140px;" class="text-end">TOTAL NILAI</th>
                        <th style="min-width:150px;" class="text-center">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 0; foreach ($docs as $doc): $no++; ?>
                        <?php
                        $docDateFmt = (string) ($doc['docdate'] ?? '');
                        $jmlBaris   = (int) ($doc['detail_count'] ?? 0);

                        if (!empty($doc['exists'])) {
                            $statusTxt = 'SUDAH ADA';
                            $statusCls = 'bg-danger';
                            $statusIco = 'fa-copy';
                        } elseif (!empty($doc['closed'])) {
                            $statusTxt = 'PERIODE TUTUP';
                            $statusCls = 'bg-warning text-dark';
                            $statusIco = 'fa-lock';
                        } elseif (empty($doc['stock_ok'])) {
                            $statusTxt = 'STOK KURANG';
                            $statusCls = 'bg-danger';
                            $statusIco = 'fa-cubes';
                        } elseif ($jmlBaris === 0) {
                            $statusTxt = 'TANPA DETAIL';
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
                                <a class="pnmimp-doc-toggle" data-bs-toggle="collapse" href="#pnmimp-detail-<?= $no ?>"
                                   role="button" aria-expanded="false" aria-controls="pnmimp-detail-<?= $no ?>">
                                    <i class="fa fa-caret-right me-1 text-primary"></i><?= esc((string) $doc['docno']) ?>
                                </a>
                            </td>
                            <td class="text-center"><?= esc($docDateFmt) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= esc(trim((string) ($doc['cabang'] ?? ''))) ?></span>
                                <?php if (trim((string) ($doc['nmbranch'] ?? '')) !== ''): ?>
                                    <div class="small text-muted"><?= esc(trim((string) $doc['nmbranch'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <span class="badge bg-light text-dark border pnmimp-kode"><?= esc(trim((string) ($doc['idlocation_from'] ?? ''))) ?></span>
                                <?php if (trim((string) ($doc['nmlocation_from'] ?? '')) !== ''): ?>
                                    <div class="text-muted pnmimp-kode"><?= esc(trim((string) $doc['nmlocation_from'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?= esc(trim((string) ($doc['nmcostcenter'] ?? ''))) ?>
                                <div class="text-muted pnmimp-kode"><?= esc(trim((string) ($doc['idcostcenter'] ?? ''))) ?></div>
                            </td>
                            <td class="small"><?= esc((string) ($doc['keterangan'] ?? '')) ?></td>
                            <td class="text-center"><span class="badge bg-light text-dark border"><?= $jmlBaris ?></span></td>
                            <td class="text-end pnmimp-mono"><?= number_format((float) ($doc['total_qty'] ?? 0), 2, ',', '.') ?></td>
                            <td class="text-end pnmimp-mono"><?= number_format((float) ($doc['total_nilai'] ?? 0), 4, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge <?= $statusCls ?> rounded-pill"><i class="fa <?= $statusIco ?> me-1"></i><?= $statusTxt ?></span>
                            </td>
                        </tr>

                        <tr class="collapse" id="pnmimp-detail-<?= $no ?>">
                            <td colspan="11" class="p-0 pnmimp-detail-wrap">
                                <div class="p-3">
                                    <div class="row g-2 mb-3">
                                        <div class="col-6 col-md-4 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">Tanggal</div>
                                            <div class="small fw-semibold"><?= $docDateFmt === '' ? '-' : esc($docDateFmt) ?></div>
                                        </div>
                                        <div class="col-6 col-md-4 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">Kode Job / Cabang</div>
                                            <div class="small fw-semibold"><span class="pnmimp-kode"><?= esc(trim((string) ($doc['cabang'] ?? ''))) ?></span> <?= esc(trim((string) ($doc['nmbranch'] ?? ''))) ?></div>
                                        </div>
                                        <div class="col-6 col-md-4 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">Gudang Penerimaan</div>
                                            <div class="small fw-semibold"><span class="pnmimp-kode"><?= esc(trim((string) ($doc['idlocation_from'] ?? ''))) ?></span> <?= esc(trim((string) ($doc['nmlocation_from'] ?? ''))) ?></div>
                                        </div>
                                        <div class="col-6 col-md-4 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">Bagian / Cost Center</div>
                                            <div class="small fw-semibold"><?= esc(trim((string) ($doc['nmcostcenter'] ?? ''))) ?> <span class="pnmimp-kode text-muted"><?= esc(trim((string) ($doc['idcostcenter'] ?? ''))) ?></span></div>
                                        </div>
                                        <div class="col-6 col-md-4 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">Keterangan</div>
                                            <div class="small fw-semibold"><?= esc((string) ($doc['keterangan'] ?? '')) === '' ? '-' : esc((string) $doc['keterangan']) ?></div>
                                        </div>
                                    </div>
                                    <div class="table-responsive bg-white border rounded-3">
                                        <table class="table table-sm mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width:44px;" class="text-center">#</th>
                                                    <th style="min-width:140px;">KODE BAHAN</th>
                                                    <th style="min-width:220px;">NAMA BAHAN</th>
                                                    <th style="min-width:110px;">GUDANG</th>
                                                    <th style="min-width:110px;">BATCH</th>
                                                    <th style="width:64px;" class="text-center">SATUAN</th>
                                                    <th style="min-width:100px;" class="text-end">QTY</th>
                                                    <th style="min-width:120px;" class="text-end">HARGA</th>
                                                    <th style="min-width:140px;" class="text-end">NILAI</th>
                                                    <th style="min-width:170px;">BAGIAN / COST CENTER</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $ln = 0; $subQty = 0.0; $subNilai = 0.0; ?>
                                                <?php foreach (($doc['details'] ?? array()) as $dtl): $ln++; ?>
                                                    <?php
                                                    $qtyRow   = (float) ($dtl['qty'] ?? 0);
                                                    $nilaiRow = (float) ($dtl['valsum'] ?? 0);
                                                    $subQty   += $qtyRow;
                                                    $subNilai += $nilaiRow;
                                                    ?>
                                                    <tr>
                                                        <td class="text-center text-muted"><?= $ln ?></td>
                                                        <td class="pnmimp-kode"><?= esc(trim((string) ($dtl['idbarang'] ?? ''))) ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['nmbarang'] ?? ''))) ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['idlocation'] ?? ''))) ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['batch'] ?? ''))) ?></td>
                                                        <td class="text-center small"><?= esc(trim((string) ($dtl['unit'] ?? ''))) ?></td>
                                                        <td class="text-end pnmimp-mono"><?= number_format($qtyRow, 2, ',', '.') ?></td>
                                                        <td class="text-end pnmimp-mono"><?= number_format((float) ($dtl['val'] ?? 0), 4, ',', '.') ?></td>
                                                        <td class="text-end pnmimp-mono"><?= number_format($nilaiRow, 4, ',', '.') ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['nmcostcenter'] ?? ''))) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-light">
                                                    <th colspan="6" class="text-end small">Subtotal</th>
                                                    <th class="text-end pnmimp-mono fw-semibold"><?= number_format($subQty, 2, ',', '.') ?></th>
                                                    <th></th>
                                                    <th class="text-end pnmimp-mono fw-semibold"><?= number_format($subNilai, 4, ',', '.') ?></th>
                                                    <th></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light fw-semibold">
                        <th colspan="8" class="text-end">TOTAL</th>
                        <th class="text-end pnmimp-mono"><?= number_format((float) ($totalQty ?? 0), 2, ',', '.') ?></th>
                        <th class="text-end pnmimp-mono"><?= number_format((float) ($totalNilai ?? 0), 4, ',', '.') ?></th>
                        <th class="text-center">
                            <?php if ($canSave): ?>
                                <span class="badge bg-success rounded-pill">SIAP FINAL</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark rounded-pill">PERLU DIPERBAIKI</span>
                            <?php endif; ?>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="card-footer bg-white border-0 py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small text-muted">
                <?php if ($canSave): ?>
                    <i class="fa fa-check-circle text-success me-1"></i>
                    Semua baris valid. Simpan final akan memposting dokumen ke transaksi penerimaan barang lalu membersihkan staging.
                <?php else: ?>
                    <i class="fa fa-exclamation-circle text-warning me-1"></i>
                    Simpan final nonaktif selama masih ada temuan pada dokumen di atas.
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="<?= base_url('persediaan/trans/cancelImportPenerimaanBrg') ?>" method="post" id="form-cancel-import-pnm" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger" id="btn-cancel-import-pnm">
                        <i class="fa fa-trash me-1"></i> Batalkan Import
                    </button>
                </form>
                <form action="<?= base_url('persediaan/trans/simpanFinalImportPenerimaanBrg') ?>" method="post" id="form-simpan-final-pnm" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success px-4" id="btn-simpan-final-pnm" <?= $canSave ? '' : 'disabled' ?>>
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
    var dropzone   = document.getElementById('pnmimp-dropzone');
    var fileName   = document.getElementById('pnmimp-file-name');
    var fileMeta   = document.getElementById('pnmimp-file-meta');
    var uploadForm = document.getElementById('form-import-pnm');
    var btnUpload  = document.getElementById('btn-upload-pnm');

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

    bindConfirm('form-simpan-final-pnm', 'btn-simpan-final-pnm', '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...', {
        title: 'Simpan Final?',
        text: 'Seluruh dokumen staging akan diposting menjadi transaksi penerimaan barang dan staging dibersihkan.',
        ok: 'Ya, Simpan Final',
        color: '#198754'
    });

    bindConfirm('form-cancel-import-pnm', 'btn-cancel-import-pnm', '<span class="spinner-border spinner-border-sm me-2"></span>Membersihkan...', {
        icon: 'warning',
        title: 'Batalkan Import?',
        text: 'Seluruh data staging hasil unggahan akan dihapus.',
        ok: 'Ya, Batalkan',
        color: '#dc3545'
    });
});
</script>

