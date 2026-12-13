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
$selisihTotal  = (float) ($totalDebit ?? 0) - (float) ($totalKredit ?? 0);
?>

<style>
    .jup-hero { background: linear-gradient(135deg,#0b5ed7 0%,#3d8bfd 60%,#7cb2ff 100%); color:#fff; border-radius:1rem; }
    .jup-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .jup-hero .btn-light { font-weight:600; }
    .jup-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; transition:box-shadow .15s ease,border-color .15s ease; }
    .jup-step .jup-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#e7f1ff; color:#0d6efd; flex:0 0 auto; }
    .jup-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .jup-step.is-done .jup-step-no { background:#198754; color:#fff; }
    .jup-step.is-active { border-color:#0d6efd; box-shadow:0 0 0 .2rem rgba(13,110,253,.12); }
    .jup-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.5rem 1rem; text-align:center; cursor:pointer; background:#fbfdff; transition:border-color .15s ease,background .15s ease; }
    .jup-dropzone:hover, .jup-dropzone.is-drag { border-color:#0d6efd; background:#f0f7ff; }
    .jup-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .jup-drop-ico { font-size:28px; color:#0d6efd; }
    .jup-dropzone.has-file .jup-drop-ico { color:#198754; }
    .jup-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .jup-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    #tableImportJup thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    #tableImportJup tbody td { vertical-align:middle; }
    .jup-doc-toggle { text-decoration:none; font-weight:600; }
    .jup-doc-toggle .fa { transition:transform .15s ease; }
    .jup-doc-toggle[aria-expanded="true"] .fa { transform:rotate(90deg); }
    .jup-detail-wrap { background:#f8fafc; }
    #tableImportJup tr.collapsing { display:table-row; }
    #tableImportJup tr.collapse:not(.show) { display:none; }
    .jup-kode { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.82rem; }
</style>

<div class="row">
    <div class="col-12">
        <div class="jup-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="jup-hero-ico"><i class="fa fa-file-excel-o"></i></div>
                <div>
                    <h4 class="mb-1 fw-bold">Import Jurnal Umum Perkiraan</h4>
                    <div class="small" style="opacity:.85;">Unggah Excel &rarr; staging &rarr; kroscek &rarr; simpan final ke transaksi JUP.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= base_url('ka/accounting/templateImportJup') ?>" class="btn btn-light btn-sm px-3">
                    <i class="fa fa-download me-1"></i> Unduh Template
                </a>
                <span class="badge bg-light text-dark border jup-mono d-none d-lg-inline">template_import_juk.xlsx</span>
                <a href="<?= base_url('ka/accounting/list_jup') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fa fa-list me-1"></i> Daftar JUP
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col">
        <div class="jup-step is-done p-3">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="jup-step-no"><i class="fa fa-check"></i></span>
                <span class="fw-semibold">1. Siapkan file</span>
            </div>
            <div class="small text-muted">Unduh template, isi 9 kolom sesuai urutan, lalu simpan sebagai XLSX.</div>
        </div>
    </div>
    <div class="col">
        <div class="jup-step p-3 <?= $adaStaging ? 'is-done' : 'is-active' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="jup-step-no"><?= $adaStaging ? '<i class="fa fa-check"></i>' : '2' ?></span>
                <span class="fw-semibold">2. Unggah &amp; kroscek</span>
            </div>
            <div class="small text-muted">Validasi cabang, perkiraan, saldo, duplikat NOBUKTI, dan periode closing.</div>
        </div>
    </div>
    <div class="col">
        <div class="jup-step p-3 <?= $canSave ? 'is-active' : '' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="jup-step-no">3</span>
                <span class="fw-semibold">3. Simpan final</span>
            </div>
            <div class="small text-muted">Posting ke transaksi JUP (status E &rarr; F), staging otomatis dibersihkan.</div>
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
                <form id="form-import-jup" action="<?= base_url('ka/accounting/prosesImportJup') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <label class="jup-dropzone" id="jup-dropzone" for="file_import">
                        <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv">
                        <div class="jup-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                        <div class="jup-file-name" id="jup-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                        <div class="small text-muted mt-1" id="jup-file-meta">Belum ada file dipilih</div>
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
                <div class="accordion accordion-flush" id="jup-petunjuk">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#jup-petunjuk-isi" aria-expanded="false"
                                    aria-controls="jup-petunjuk-isi">
                                <i class="fa fa-info-circle text-primary me-2"></i> Petunjuk pengisian
                            </button>
                        </h2>
                        <div id="jup-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#jup-petunjuk">
                            <div class="accordion-body px-0 pt-2">
                                <ol class="ps-3 mb-0 small text-muted">
                                    <li>Satu baris Excel = satu baris detail perkiraan.</li>
                                    <li>NOBUKTI maksimal 20 karakter dan harus baru (belum ada pada transaksi JUP).</li>
                                    <li>TANGGAL berformat <b>DD-MM-YYYY</b>; boleh dikosongkan untuk memakai tanggal hari ini.</li>
                                    <li>DK berisi <b>D</b> (debit) atau <b>K</b> (kredit).</li>
                                    <li>NILAI tanpa pemisah ribuan, desimal memakai titik, dan harus <b>lebih besar dari 0</b>.</li>
                                    <li>Total debit dan kredit per NOBUKTI wajib balance.</li>
                                    <li>Transaksi pada periode yang sudah <b>tutup</b> tidak dapat diposting.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="border-top mt-2 pt-3">
                    <div class="small fw-semibold text-uppercase text-muted mb-2">Urutan kolom template</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach (array('CABANG', 'NOBUKTI', 'TANGGAL', 'KETERANGAN HEADER', 'KODE PERK', 'NAMA PERKIRAAN', 'KETERANGAN DETAIL', 'DK', 'NILAI') as $i => $kolom): ?>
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
                            <td class="text-center text-muted"><?= ($err['row'] === '' || $err['row'] === null) ? '-' : (int) $err['row'] ?></td>
                            <td class="jup-kode"><?= $errDocno === '' ? '<span class="text-muted">-</span>' : esc($errDocno) ?></td>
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
            <h5 class="mb-0 fw-semibold"><i class="fa fa-filter text-warning me-2"></i>Baris Dilewati (NILAI 0)</h5>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark rounded-pill"><?= count($importSkipped) ?> baris</span>
                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse"
                        data-bs-target="#jup-skipped-isi" aria-expanded="false" aria-controls="jup-skipped-isi">
                    <i class="fa fa-eye me-1"></i> Lihat detail
                </button>
            </div>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="small text-muted mb-2">
            Baris dengan NILAI 0,00 tidak dapat diposting oleh jurnal JVGENL sehingga otomatis dilewati.
            Saldo dokumen tidak terpengaruh, namun periksa kembali bila baris tersebut seharusnya bernilai.
        </div>
        <div id="jup-skipped-isi" class="collapse">
            <div class="table-responsive" style="max-height:280px;overflow-y:auto;">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:78px;" class="text-center">Baris</th>
                            <th style="width:200px;">NOBUKTI</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($importSkipped as $skip): ?>
                            <?php $skipDocno = trim((string) ($skip['docno'] ?? '')); ?>
                            <tr>
                                <td class="text-center text-muted"><?= ($skip['row'] === '' || $skip['row'] === null) ? '-' : (int) $skip['row'] ?></td>
                                <td class="jup-kode"><?= $skipDocno === '' ? '<span class="text-muted">-</span>' : esc($skipDocno) ?></td>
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
            Unggah file import untuk memulai kroscek. Tabel staging hanya menampilkan NOBUKTI hasil unggahan Anda.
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
                    <div class="text-uppercase small text-muted">Total Debit</div>
                    <div class="fs-6 fw-bold jup-mono text-primary"><?= number_format((float) ($totalDebit ?? 0), 2, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Total Kredit</div>
                    <div class="fs-6 fw-bold jup-mono text-primary"><?= number_format((float) ($totalKredit ?? 0), 2, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive border rounded-3">
            <table class="table table-hover align-middle mb-0" id="tableImportJup" style="width:100%;">
                <thead class="table-light">
                    <tr>
                        <th style="width:48px;" class="text-center">No</th>
                        <th style="min-width:180px;">NOBUKTI</th>
                        <th style="min-width:104px;">TANGGAL</th>
                        <th style="min-width:110px;">CABANG</th>
                        <th style="min-width:220px;">KETERANGAN</th>
                        <th style="width:70px;" class="text-center">BARIS</th>
                        <th style="min-width:130px;" class="text-end">DEBIT</th>
                        <th style="min-width:130px;" class="text-end">KREDIT</th>
                        <th style="min-width:120px;" class="text-end">SELISIH</th>
                        <th style="min-width:150px;" class="text-center">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 0; foreach ($docs as $doc): $no++; ?>
                        <?php
                        $docDate    = (string) ($doc['docdate'] ?? '');
                        $docDateFmt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $docDate) ? date('d-m-Y', strtotime($docDate)) : $docDate;
                        $selisih    = (float) ($doc['selisih'] ?? 0);
                        $selisihNol = abs($selisih) <= 0.00001;
                        $jmlBaris   = (int) ($doc['detail_count'] ?? 0);

                        if (!empty($doc['exists'])) {
                            $statusTxt = 'NOBUKTI SUDAH ADA';
                            $statusCls = 'bg-danger';
                            $statusIco = 'fa-copy';
                        } elseif (!empty($doc['closed'])) {
                            $statusTxt = 'PERIODE TUTUP';
                            $statusCls = 'bg-warning text-dark';
                            $statusIco = 'fa-lock';
                        } elseif (!$selisihNol || $jmlBaris === 0) {
                            $statusTxt = 'TIDAK BALANCE';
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
                                <a class="jup-doc-toggle" data-bs-toggle="collapse" href="#jup-detail-<?= $no ?>"
                                   role="button" aria-expanded="false" aria-controls="jup-detail-<?= $no ?>">
                                    <i class="fa fa-caret-right me-1 text-primary"></i><?= esc((string) $doc['docno']) ?>
                                </a>
                            </td>
                            <td class="text-center"><?= esc($docDateFmt) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc(trim((string) ($doc['cabang'] ?? ''))) ?></span></td>
                            <td class="small"><?= esc((string) ($doc['keterangan'] ?? '')) ?></td>
                            <td class="text-center"><span class="badge bg-light text-dark border"><?= $jmlBaris ?></span></td>
                            <td class="text-end jup-mono"><?= number_format((float) ($doc['total_debit'] ?? 0), 2, ',', '.') ?></td>
                            <td class="text-end jup-mono"><?= number_format((float) ($doc['total_kredit'] ?? 0), 2, ',', '.') ?></td>
                            <td class="text-end jup-mono <?= $selisihNol ? 'text-success' : 'text-danger fw-semibold' ?>"><?= number_format($selisih, 2, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge <?= $statusCls ?> rounded-pill"><i class="fa <?= $statusIco ?> me-1"></i><?= $statusTxt ?></span>
                            </td>
                        </tr>
                        <tr class="collapse" id="jup-detail-<?= $no ?>">
                            <td colspan="10" class="p-0 jup-detail-wrap">
                                <div class="p-3">
                                    <div class="table-responsive bg-white border rounded-3">
                                        <table class="table table-sm mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width:44px;" class="text-center">#</th>
                                                    <th style="min-width:140px;">KODE PERK</th>
                                                    <th style="min-width:220px;">NAMA PERKIRAAN</th>
                                                    <th style="min-width:240px;">KETERANGAN DETAIL</th>
                                                    <th style="width:64px;" class="text-center">DK</th>
                                                    <th style="min-width:140px;" class="text-end">NILAI</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $ln = 0; $subD = 0.0; $subK = 0.0; ?>
                                                <?php foreach (($doc['details'] ?? array()) as $dtl): $ln++; ?>
                                                    <?php
                                                    $dkRow  = trim((string) ($dtl['dk'] ?? ''));
                                                    $nilRow = (float) ($dtl['nilai'] ?? 0);
                                                    if ($dkRow === 'D') { $subD += $nilRow; } else { $subK += $nilRow; }
                                                    ?>
                                                    <tr>
                                                        <td class="text-center text-muted"><?= $ln ?></td>
                                                        <td class="jup-kode"><?= esc(trim((string) ($dtl['idcoa'] ?? ''))) ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['nmcoa'] ?? ''))) ?></td>
                                                        <td class="small text-muted"><?= esc((string) ($dtl['remarks'] ?? '')) ?></td>
                                                        <td class="text-center">
                                                            <span class="badge <?= $dkRow === 'D' ? 'bg-primary' : 'bg-secondary' ?>"><?= esc($dkRow) ?></span>
                                                        </td>
                                                        <td class="text-end jup-mono <?= abs($nilRow) < 0.005 ? 'text-danger fw-semibold' : '' ?>"><?= number_format($nilRow, 2, ',', '.') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-light">
                                                    <th colspan="5" class="text-end small">Subtotal</th>
                                                    <th class="text-end jup-mono fw-semibold">
                                                        D <?= number_format($subD, 2, ',', '.') ?> &middot; K <?= number_format($subK, 2, ',', '.') ?>
                                                    </th>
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
                        <th colspan="6" class="text-end">TOTAL</th>
                        <th class="text-end jup-mono"><?= number_format((float) ($totalDebit ?? 0), 2, ',', '.') ?></th>
                        <th class="text-end jup-mono"><?= number_format((float) ($totalKredit ?? 0), 2, ',', '.') ?></th>
                        <th class="text-end jup-mono <?= abs($selisihTotal) <= 0.00001 ? 'text-success' : 'text-danger' ?>"><?= number_format($selisihTotal, 2, ',', '.') ?></th>
                        <th class="text-center">
                            <?php if (abs($selisihTotal) <= 0.00001): ?>
                                <span class="badge bg-success rounded-pill">BALANCE</span>
                            <?php else: ?>
                                <span class="badge bg-danger rounded-pill">TIDAK BALANCE</span>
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
                    Semua baris valid. Simpan final akan memposting dokumen ke transaksi JUP lalu membersihkan staging.
                <?php else: ?>
                    <i class="fa fa-exclamation-circle text-warning me-1"></i>
                    Simpan final nonaktif selama masih ada temuan pada dokumen di atas.
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="<?= base_url('ka/accounting/cancelImportJup') ?>" method="post" id="form-cancel-import" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger" id="btn-cancel-import">
                        <i class="fa fa-trash me-1"></i> Batalkan Import
                    </button>
                </form>
                <form action="<?= base_url('ka/accounting/simpanFinalImportJup') ?>" method="post" id="form-simpan-final" class="d-inline">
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
    var dropzone   = document.getElementById('jup-dropzone');
    var fileName   = document.getElementById('jup-file-name');
    var fileMeta   = document.getElementById('jup-file-meta');
    var uploadForm = document.getElementById('form-import-jup');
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
        text: 'Seluruh dokumen staging akan diposting menjadi transaksi JUP dan staging dibersihkan.',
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
