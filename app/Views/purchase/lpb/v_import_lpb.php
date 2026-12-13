<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><?php echo ucwords(strtolower(trim($title)));?></h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <div class="float-right" style="margin-right:10px;vertical-align:middle;padding-top:0.7%;"><i style="color:transparent;"><?php echo $t; ?></i> Menu ID <?php echo $version; ?></div>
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

<?php
$importErrors = isset($importErrors) && is_array($importErrors) ? $importErrors : array();
$docs         = isset($docs) && is_array($docs) ? $docs : array();
$canSave      = !empty($canSave);
$adaStaging   = !empty($docs);
$jumlahError  = count($importErrors);
?>

<style>
    .lpb-hero { background: linear-gradient(135deg,#0b5ed7 0%,#3d8bfd 60%,#7cb2ff 100%); color:#fff; border-radius:1rem; }
    .lpb-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .lpb-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; }
    .lpb-step .lpb-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#e7f1ff; color:#0d6efd; flex:0 0 auto; }
    .lpb-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .lpb-step.is-done .lpb-step-no { background:#198754; color:#fff; }
    .lpb-step.is-active { border-color:#0d6efd; box-shadow:0 0 0 .2rem rgba(13,110,253,.12); }
    .lpb-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.5rem 1rem; text-align:center; cursor:pointer; background:#fbfdff; }
    .lpb-dropzone:hover, .lpb-dropzone.is-drag { border-color:#0d6efd; background:#f0f7ff; }
    .lpb-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .lpb-drop-ico { font-size:28px; color:#0d6efd; }
    .lpb-dropzone.has-file .lpb-drop-ico { color:#198754; }
    .lpb-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .lpb-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    #tableImportLpb thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    #tableImportLpb tbody td { vertical-align:middle; }
    .lpb-kode { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.82rem; }
</style>

<div class="row">
    <div class="col-12">
        <div class="lpb-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="lpb-hero-ico"><i class="fa fa-file-excel-o"></i></div>
                <div>
                    <h4 class="mb-1 fw-bold">Import Penerimaan Pembelian (LPB)</h4>
                    <div class="small" style="opacity:.85;">Unggah Excel &rarr; staging &rarr; kroscek &rarr; simpan final ke transaksi LPB.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= base_url('purchase/trans/templateImportLPB') ?>" class="btn btn-light btn-sm px-3">
                    <i class="fa fa-download me-1"></i> Unduh Template
                </a>
                <span class="badge bg-light text-dark border lpb-mono d-none d-lg-inline">template_import_lpb.xlsx</span>
                <a href="<?= base_url('purchase/trans/lpb') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fa fa-list me-1"></i> Daftar LPB
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col">
        <div class="lpb-step is-done p-3">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="lpb-step-no"><i class="fa fa-check"></i></span>
                <span class="fw-semibold">1. Siapkan file</span>
            </div>
            <div class="small text-muted">Unduh template, isi kolom OBL, JURNAL, DATE_, BRG dan UNIQUEIDOBD, lalu simpan sebagai XLSX.</div>
        </div>
    </div>
    <div class="col">
        <div class="lpb-step p-3 <?= $adaStaging ? 'is-done' : 'is-active' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="lpb-step-no"><?= $adaStaging ? '<i class="fa fa-check"></i>' : '2' ?></span>
                <span class="fw-semibold">2. Unggah &amp; kroscek</span>
            </div>
            <div class="small text-muted">Validasi PO, sisa qty, UNIQUEIDOBD ganda, barang sudah diterima dan JURNAL yang sudah ada.</div>
        </div>
    </div>
    <div class="col">
        <div class="lpb-step p-3 <?= $canSave ? 'is-active' : '' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="lpb-step-no">3</span>
                <span class="fw-semibold">3. Simpan final</span>
            </div>
            <div class="small text-muted">Posting ke transaksi LPB (status E &rarr; F) dan qtylpb PO ikut bertambah. Staging dibersihkan.</div>
        </div>
    </div>
</div>


<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0 fw-semibold"><i class="fa fa-cloud-upload text-primary me-2"></i>Unggah File Import</h5>
                    <span class="badge bg-light text-dark border">XLSX &middot; XLS &middot; CSV &middot; maks 15 MB</span>
                </div>
            </div>
            <div class="card-body">
                <form id="form-import-lpb" action="<?= base_url('purchase/trans/prosesImportLPB') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <label class="lpb-dropzone" id="lpb-dropzone" for="file_import">
                        <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv">
                        <div class="lpb-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                        <div class="lpb-file-name" id="lpb-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                        <div class="small text-muted mt-1" id="lpb-file-meta">Belum ada file dipilih</div>
                    </label>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="small text-muted">
                            <i class="fa fa-shield me-1"></i>Data hasil unggah hanya masuk staging, belum menjadi transaksi.
                        </div>
                        <button type="submit" class="btn btn-primary px-4" id="btn-upload">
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
                <div class="accordion accordion-flush" id="lpb-petunjuk">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#lpb-petunjuk-isi" aria-expanded="false"
                                    aria-controls="lpb-petunjuk-isi">
                                <i class="fa fa-info-circle text-primary me-2"></i> Petunjuk pengisian
                            </button>
                        </h2>
                        <div id="lpb-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#lpb-petunjuk">
                            <div class="accordion-body px-0 pt-2">
                                <ol class="ps-3 mb-0 small text-muted">
                                    <li>Satu baris Excel = satu baris barang yang diterima.</li>
                                    <li><b>JURNAL</b> adalah nomor LPB, harus berawalan <b>LPB/</b> (bukan LPR/retur) dan belum ada pada transaksi.</li>
                                    <li><b>OBL</b> adalah nomor PO sumber dan <b>BRG</b> adalah kode barang pada PO tersebut.</li>
                                    <li><b>UNIQUEIDOBD</b> diambil dari kolom UNIQUEID pada dokumen penerimaan cabang; satu UNIQUEIDOBD hanya boleh diterima satu kali.</li>
                                    <li><b>DATE_</b> berformat <b>DD/MM/YYYY</b>; boleh dikosongkan untuk memakai tanggal hari ini.</li>
                                    <li>Qty yang diterima = sisa qty PO (qty &minus; sudah diterima &minus; void), sehingga template tidak memuat kolom qty.</li>
                                    <li>Hapus baris contoh pada template sebelum mengunggah file.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="border-top mt-2 pt-3">
                    <div class="small fw-semibold text-uppercase text-muted mb-2">Urutan kolom template</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach (array('OBL', 'JURNAL', 'DATE_', 'BRG', 'LNS', 'UNIQUEIDOBD', 'NAMA_SUPPLIER', 'NAMA_BARANG', 'REMPD', 'TGLKIRIM') as $i => $kolom): ?>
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
                        <th style="width:90px;">Baris</th>
                        <th style="min-width:170px;">JURNAL</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importErrors as $err): ?>
                        <tr>
                            <td class="text-center text-muted"><?= esc((string) ($err['row'] ?? '')) ?></td>
                            <td class="lpb-mono"><?= esc(trim((string) ($err['docno'] ?? ''))) ?></td>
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
        <div class="text-muted mb-2" style="font-size:40px;"><i class="fa fa-inbox"></i></div>
        <h5 class="fw-semibold mb-1">Belum ada data staging</h5>
        <div class="small text-muted">Unggah file import LPB untuk memulai kroscek. Data staging akan tampil di sini sebelum disimpan final.</div>
    </div>
</div>
<?php else: ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold"><i class="fa fa-table text-primary me-2"></i>Hasil Kroscek Staging</h5>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-primary rounded-pill"><?= count($docs) ?> dokumen</span>
                <span class="badge bg-secondary rounded-pill"><?= (int) ($totalDetail ?? 0) ?> baris</span>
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
                    <div class="fs-5 fw-bold"><?= (int) ($totalDetail ?? 0) ?></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Total Nilai Penerimaan</div>
                    <div class="fs-6 fw-bold lpb-mono text-primary"><?= number_format((float) ($totalNilai ?? 0), 2, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive border rounded-3">
            <table class="table table-hover align-middle mb-0" id="tableImportLpb" style="width:100%;">
                <thead class="table-light">
                    <tr>
                        <th style="width:48px;" class="text-center">No</th>
                        <th style="min-width:170px;">JURNAL (LPB)</th>
                        <th style="min-width:104px;">TANGGAL</th>
                        <th style="min-width:170px;">OBL (PO)</th>
                        <th style="min-width:200px;">SUPPLIER</th>
                        <th style="width:64px;" class="text-center">BARIS</th>
                        <th style="min-width:130px;" class="text-end">TOTAL</th>
                        <th style="min-width:140px;" class="text-center">STATUS</th>
                        <th style="width:64px;" class="text-center">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 0; foreach ($docs as $doc): $no++; ?>
                        <?php
                        $docStatus = (string) ($doc['status'] ?? 'ERROR');
                        $isValid   = ($docStatus === 'VALID');
                        $collapse  = 'lpbDtl' . $no;
                        $docErrors = isset($doc['errors']) && is_array($doc['errors']) ? $doc['errors'] : array();
                        ?>
                        <tr>
                            <td class="text-center text-muted"><?= $no ?></td>
                            <td class="lpb-mono fw-semibold"><?= esc((string) ($doc['docno'] ?? '')) ?></td>
                            <td class="small"><?= esc(!empty($doc['docdate']) ? date('d-m-Y', strtotime((string) $doc['docdate'])) : '') ?></td>
                            <td class="lpb-mono"><?= esc((string) ($doc['docnopo'] ?? '')) ?></td>
                            <td class="small">
                                <div><?= esc(trim((string) ($doc['nmsupplier'] ?? ''))) ?></div>
                                <div class="text-muted"><?= esc(trim((string) ($doc['kdsupplier'] ?? ''))) ?></div>
                            </td>
                            <td class="text-center"><?= count($doc['details'] ?? array()) ?></td>
                            <td class="text-end lpb-mono"><?= number_format((float) ($doc['total'] ?? 0), 2, ',', '.') ?></td>
                            <td class="text-center">
                                <?php if ($isValid): ?>
                                    <span class="badge bg-success rounded-pill">VALID</span>
                                <?php else: ?>
                                    <span class="badge bg-danger rounded-pill">PERLU PERBAIKAN</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#<?= $collapse ?>" aria-expanded="false">
                                    <i class="fa fa-search-plus"></i>
                                </button>
                            </td>
                        </tr>
                        <tr class="collapse" id="<?= $collapse ?>">
                            <td colspan="9" class="bg-light">
                                <?php if (!empty($docErrors)): ?>
                                    <div class="alert alert-danger py-2 px-3 small mb-2">
                                        <ul class="mb-0 ps-3">
                                            <?php foreach ($docErrors as $pesan): ?>
                                                <li><?= esc((string) $pesan) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width:44px;" class="text-center">No</th>
                                                <th style="min-width:140px;">BRG</th>
                                                <th style="min-width:220px;">NAMA BARANG</th>
                                                <th style="min-width:90px;" class="text-end">QTY</th>
                                                <th style="width:70px;">SAT</th>
                                                <th style="min-width:120px;" class="text-end">HARGA</th>
                                                <th style="min-width:130px;" class="text-end">NILAI</th>
                                                <th style="min-width:90px;" class="text-end">SISA PO</th>
                                                <th style="min-width:120px;">BATCH / ETD</th>
                                                <th style="min-width:120px;" class="text-center">STATUS</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $ln = 0; foreach (($doc['details'] ?? array()) as $dtl): $ln++; ?>
                                                <?php $rowOk = ((string) ($dtl['row_status'] ?? '') === 'OK'); ?>
                                                <tr class="<?= $rowOk ? '' : 'table-danger' ?>">
                                                    <td class="text-center text-muted"><?= $ln ?></td>
                                                    <td class="lpb-kode"><?= esc(trim((string) ($dtl['idbarang'] ?? ''))) ?></td>
                                                    <td class="small"><?= esc(trim((string) ($dtl['nmbarang'] ?? ''))) ?></td>
                                                    <td class="text-end lpb-mono"><?= number_format((float) ($dtl['qty'] ?? 0), 2, ',', '.') ?></td>
                                                    <td class="small"><?= esc(trim((string) ($dtl['unit'] ?? ''))) ?></td>
                                                    <td class="text-end lpb-mono"><?= number_format((float) ($dtl['harga'] ?? 0), 2, ',', '.') ?></td>
                                                    <td class="text-end lpb-mono"><?= number_format((float) ($dtl['nilai'] ?? 0), 2, ',', '.') ?></td>
                                                    <td class="text-end lpb-mono"><?= number_format((float) ($dtl['sisa_qty'] ?? 0), 2, ',', '.') ?></td>
                                                    <td class="small text-muted">
                                                        <?= esc(trim((string) ($dtl['batch'] ?? ''))) ?>
                                                        <?= !empty($dtl['etd']) ? '<br>' . esc(date('d-m-Y', strtotime((string) $dtl['etd']))) : '' ?>
                                                    </td>
                                                    <td class="text-center small">
                                                        <?php if ($rowOk): ?>
                                                            <span class="badge bg-success">OK</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">ERROR</span>
                                                            <div class="text-danger" style="font-size:.75rem;"><?= esc((string) ($dtl['row_error'] ?? '')) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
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
                    Semua dokumen valid. Simpan final akan memposting LPB ke transaksi lalu membersihkan staging.
                <?php else: ?>
                    <i class="fa fa-exclamation-circle text-warning me-1"></i>
                    Simpan final nonaktif selama masih ada temuan pada dokumen di atas.
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="<?= base_url('purchase/trans/cancelImportLPB') ?>" method="post" id="form-cancel-import" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger" id="btn-cancel-import">
                        <i class="fa fa-trash me-1"></i> Batalkan Import
                    </button>
                </form>
                <form action="<?= base_url('purchase/trans/simpanFinalImportLPB') ?>" method="post" id="form-simpan-final" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success px-4" id="btn-simpan-final" <?= $canSave ? '' : 'disabled' ?>>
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
    var dropzone   = document.getElementById('lpb-dropzone');
    var fileName   = document.getElementById('lpb-file-name');
    var fileMeta   = document.getElementById('lpb-file-meta');
    var uploadForm = document.getElementById('form-import-lpb');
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

    bindConfirm('form-simpan-final', 'btn-simpan-final', '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...', {
        title: 'Simpan Final?',
        text: 'Seluruh dokumen staging akan diposting menjadi transaksi LPB, qtylpb PO bertambah, dan staging dibersihkan.',
        ok: 'Ya, Simpan Final',
        color: '#198754'
    });

    bindConfirm('form-cancel-import', 'btn-cancel-import', '<span class="spinner-border spinner-border-sm me-2"></span>Membersihkan...', {
        icon: 'warning',
        title: 'Batalkan Import?',
        text: 'Seluruh data staging hasil unggahan akan dihapus.',
        ok: 'Ya, Batalkan',
        color: '#dc3545'
    });
});
</script>

