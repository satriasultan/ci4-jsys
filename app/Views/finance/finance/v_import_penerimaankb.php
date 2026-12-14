<?php
/**
 * Import Penerimaan Kas/Bank.
 * Alur data: unggah -> staging import -> kroscek -> simpan final ke transaksi.
 * Tampilan mengikuti pola modul Import Pengeluaran Kas/Bank / Import JUP.
 */
$h     = static fn($v) => esc((string) ($v ?? ''), 'html');
$money = static fn($v) => number_format((float) ($v ?? 0), 2, ',', '.');

$docs             = (isset($docs) && is_array($docs)) ? $docs : array();
$importErrors     = (isset($importErrors) && is_array($importErrors)) ? $importErrors : array();
$importWarnings   = (isset($importWarnings) && is_array($importWarnings)) ? $importWarnings : array();
$stagingInstalled = !empty($stagingInstalled);
$crosscheckPassed = !empty($crosscheckPassed);
$crosscheckOk     = !empty($crosscheckOk);
$canSave          = !empty($canSave);
$canInput         = isset($canInput) ? !empty($canInput) : true;
$adaStaging       = !empty($docs);

$totalDebit   = isset($totalDebit) ? (float) $totalDebit : 0.0;
$totalKredit  = isset($totalKredit) ? (float) $totalKredit : 0.0;
$totalNilai   = isset($totalNilai) ? (float) $totalNilai : 0.0;
$totalDetail  = isset($totalDetail) ? (int) $totalDetail : 0;
$templateFile = (string) ($templateFile ?? 'template_import_penerimaan_kasbank.xlsx');
$templateUrl  = base_url('ka/finance/templateImportPenerimaanKB');
?>
<!-- v_import_penerimaankb -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><?php echo ucwords(strtolower(trim((string) ($title ?? 'Import Penerimaan Kas/Bank')))); ?></h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <div class="float-right" style="margin-right: 10px;vertical-align:middle;padding-top: 0.7%;"><i style="color:transparent;"><?= $t ?? '' ?></i> Menu ID <?= $version ?? '' ?></div>
                    <input type="hidden" id="classmenu" value="<?= str_replace('.', '_', (string) ($kodemenu ?? '')) ?>" required>
                    <?php foreach (($y ?? array()) as $y1) { ?>
                        <?php if (trim((string) $y1->kodemenu) != trim((string) ($kodemenu ?? ''))) { ?>
                            <li class="breadcrumb-item"><a href="<?php echo base_url(trim((string) $y1->linkmenu)); ?>"><i class="fa <?php echo trim((string) $y1->iconmenu); ?>"></i> <?php echo trim((string) $y1->namamenu); ?></a></li>
                        <?php } else { ?>
                            <li class="breadcrumb-item active"><i class="fa <?php echo trim((string) $y1->iconmenu); ?>"></i> <?php echo trim((string) $y1->namamenu); ?></li>
                        <?php } ?>
                    <?php } ?>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>

<?php echo $message ?? ''; ?>

<?php foreach (array('success' => 'success', 'error' => 'danger', 'warning' => 'warning') as $flashKey => $flashType): ?>
    <?php $flashMsg = session()->getFlashdata($flashKey); ?>
    <?php if ($flashMsg): ?>
        <div class="alert alert-<?= $flashType ?> alert-dismissible fade show">
            <?= $flashMsg ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
<style>
    .pkb-import .kb-hero { background:linear-gradient(135deg,#0a2f5c 0%,#12568f 55%,#2b8bc8 100%); color:#fff; border-radius:1rem; }
    .pkb-import .kb-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .pkb-import .kb-hero .btn-light { font-weight:600; }
    .pkb-import .kb-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; }
    .pkb-import .kb-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#eaf2fa; color:#12568f; flex:0 0 auto; }
    .pkb-import .kb-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .pkb-import .kb-step.is-done .kb-step-no { background:#198754; color:#fff; }
    .pkb-import .kb-step.is-active { border-color:#12568f; box-shadow:0 0 0 .2rem rgba(18,86,143,.12); }
    .pkb-import .kb-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.5rem 1rem; text-align:center; cursor:pointer; background:#fbfcfe; transition:border-color .15s ease,background .15s ease; }
    .pkb-import .kb-dropzone:hover, .pkb-import .kb-dropzone.is-drag { border-color:#12568f; background:#eef5fc; }
    .pkb-import .kb-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .pkb-import .kb-drop-ico { font-size:28px; color:#12568f; }
    .pkb-import .kb-dropzone.has-file .kb-drop-ico { color:#198754; }
    .pkb-import .kb-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .pkb-import .kb-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    .pkb-import #tbl-preview-pkb thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    .pkb-import #tbl-preview-pkb tbody td { vertical-align:middle; }
    .pkb-import .kb-doc-toggle { text-decoration:none; font-weight:600; }
    .pkb-import .kb-doc-toggle .fa { transition:transform .15s ease; }
    .pkb-import .kb-doc-toggle[aria-expanded="true"] .fa { transform:rotate(90deg); }
    .pkb-import .kb-detail-wrap { background:#f8fafc; }
    .pkb-import #tbl-preview-pkb tr.collapsing { display:table-row; }
    .pkb-import #tbl-preview-pkb tr.collapse:not(.show) { display:none; }
    .pkb-import .kb-metric { border:1px solid #e9ecef; border-radius:.75rem; padding:.85rem 1rem; height:100%; background:#fbfbfb; }
    .pkb-import .kb-metric-label { text-transform:uppercase; font-size:.7rem; letter-spacing:.05em; color:#6c757d; }
    .pkb-import .kb-metric-value { font-size:1.15rem; font-weight:700; }
    .pkb-import .table-sm td, .pkb-import .table-sm th { font-size:.82rem; }
</style>

<div class="pkb-import">
    <div class="row">
        <div class="col-12">
            <div class="kb-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center gap-3">
                <div class="kb-hero-ico"><i class="fa fa-file-excel-o"></i></div>
                <div class="flex-grow-1">
                    <h4 class="mb-1 fw-semibold">Import Penerimaan Kas/Bank</h4>
                    <div class="small" style="opacity:.92;">
                        Unggah file Excel &rarr; data masuk staging import &rarr; kroscek &rarr; simpan final ke transaksi Penerimaan Kas/Bank.
                    </div>
                    <div class="small mt-1" style="opacity:.85;">
                        <i class="fa fa-file-text-o me-1"></i><?= $h($templateFile) ?>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-light btn-sm" href="<?= $h($templateUrl) ?>"><i class="fa fa-download me-1"></i> Unduh Template</a>
                    <a class="btn btn-outline-light btn-sm" href="<?= base_url('ka/finance/list_penerimaankb') ?>"><i class="fa fa-list me-1"></i> Daftar Penerimaan</a>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="kb-step p-3 <?= $adaStaging ? 'is-done' : 'is-active' ?>">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="kb-step-no"><?= $adaStaging ? '<i class="fa fa-check"></i>' : '1' ?></span>
                    <span class="fw-semibold">1. Unggah file</span>
                </div>
                <div class="small text-muted">File Excel Penerimaan Kas/Bank dibaca dan disimpan sebagai staging import milik pengguna.</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kb-step p-3 <?= $crosscheckPassed ? 'is-done' : ($adaStaging ? 'is-active' : '') ?>">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="kb-step-no"><?= $crosscheckPassed ? '<i class="fa fa-check"></i>' : '2' ?></span>
                    <span class="fw-semibold">2. Kroscek staging</span>
                </div>
                <div class="small text-muted">Validasi COA, customer, PRK kas/bank, kurs, keseimbangan debit-kredit, dan periode closing.</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kb-step p-3 <?= $canSave ? 'is-active' : '' ?>">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="kb-step-no">3</span>
                    <span class="fw-semibold">3. Simpan final</span>
                </div>
                <div class="small text-muted">Dokumen diposting ke transaksi Penerimaan Kas/Bank serta jurnal BANKIN, staging dibersihkan.</div>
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
                    <?php if (!$canInput): ?>
                        <div class="alert alert-danger small mb-0">
                            <i class="fa fa-lock me-1"></i>
                            Peran Anda tidak memiliki hak <b>input</b> pada menu Penerimaan Kas/Bank, sehingga unggah, kroscek, dan simpan final tidak dapat dilakukan.
                        </div>
                    <?php elseif (!$stagingInstalled): ?>
                        <div class="alert alert-warning small mb-0">
                            <i class="fa fa-exclamation-triangle me-1"></i>
                            Folder staging import belum dapat ditulisi pada server ini. Hubungi administrator sistem
                            untuk mengaktifkan hak tulis folder staging sebelum mengunggah file.
                        </div>
                    <?php else: ?>
                        <form id="form-import-pkb" action="<?= base_url('ka/finance/prosesImportPenerimaanKB') ?>" method="post" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <label class="kb-dropzone" id="pkb-dropzone" for="file_import">
                                <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv" required>
                                <div class="kb-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                                <div class="kb-file-name" id="pkb-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                                <div class="small text-muted mt-1" id="pkb-file-meta">Belum ada file dipilih</div>
                            </label>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                                <div class="small text-muted">
                                    <i class="fa fa-shield me-1"></i>Unggahan baru menggantikan staging pengguna; transaksi final belum berubah.
                                </div>
                                <button type="submit" class="btn btn-primary px-4" id="btnUploadPkb">
                                    <i class="fa fa-upload me-1"></i> Unggah ke Staging
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="accordion accordion-flush" id="pkb-petunjuk">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#pkb-petunjuk-isi" aria-expanded="false"
                                        aria-controls="pkb-petunjuk-isi">
                                    <i class="fa fa-info-circle text-primary me-2"></i> Kolom wajib template
                                </button>
                            </h2>
                            <div id="pkb-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#pkb-petunjuk">
                                <div class="accordion-body px-0 pt-2">
                                    <ol class="ps-3 mb-0 small text-muted">
                                        <li><b>CABANG</b>, <b>NOBUKTI</b>, <b>TGL</b> (dd-mm-yyyy).</li>
                                        <li><b>CODE CUSTOMER</b> harus terdaftar pada master customer.</li>
                                        <li><b>PRK KAS/BANK</b> harus terdaftar pada master perkiraan.</li>
                                        <li><b>KODE PERK.</b> tiap baris detail harus terdaftar pada master perkiraan.</li>
                                        <li><b>DK</b> diisi D atau K, <b>NILAI</b> detail tidak boleh 0.</li>
                                        <li>NILAI header harus sama dengan total KREDIT &minus; DEBIT (toleransi 0,05).</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#pkb-alur-isi" aria-expanded="false"
                                        aria-controls="pkb-alur-isi">
                                    <i class="fa fa-random text-primary me-2"></i> Alur proses
                                </button>
                            </h2>
                            <div id="pkb-alur-isi" class="accordion-collapse collapse" data-bs-parent="#pkb-petunjuk">
                                <div class="accordion-body px-0 pt-2">
                                    <ol class="ps-3 mb-0 small text-muted">
                                        <li>Unggah &rarr; baris Excel masuk staging import apa adanya.</li>
                                        <li>Kroscek &rarr; validasi dijalankan, hasil per dokumen tampil di bawah.</li>
                                        <li>Simpan final &rarr; dokumen diposting ke transaksi Penerimaan Kas/Bank dan jurnal BANKIN.</li>
                                        <li>Batal &rarr; staging pengguna dibersihkan tanpa menyentuh transaksi.</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#pkb-status-isi" aria-expanded="false"
                                        aria-controls="pkb-status-isi">
                                    <i class="fa fa-flag-checkered text-primary me-2"></i> Status staging saat ini
                                </button>
                            </h2>
                            <div id="pkb-status-isi" class="accordion-collapse collapse" data-bs-parent="#pkb-petunjuk">
                                <div class="accordion-body px-0 pt-2">
                                    <ul class="list-unstyled small mb-0">
                                        <li class="d-flex justify-content-between border-bottom py-1"><span>Staging import</span><span class="fw-semibold"><?= $stagingInstalled ? 'Tersedia' : 'Belum tersedia' ?></span></li>
                                        <li class="d-flex justify-content-between border-bottom py-1"><span>Dokumen staging</span><span class="fw-semibold"><?= count($docs) ?></span></li>
                                        <li class="d-flex justify-content-between border-bottom py-1"><span>Baris detail</span><span class="fw-semibold"><?= $totalDetail ?></span></li>
                                        <li class="d-flex justify-content-between py-1"><span>Kroscek</span><span class="fw-semibold <?= $crosscheckPassed ? 'text-success' : 'text-muted' ?>"><?= $crosscheckPassed ? 'LULUS' : 'BELUM' ?></span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php if (!$stagingInstalled): ?>
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-header bg-white border-0 pt-3 pb-2">
                <h5 class="mb-0 fw-semibold"><i class="fa fa-database text-secondary me-2"></i>Status Fasilitas Staging</h5>
            </div>
            <div class="card-body">
                <div class="small text-muted mb-0">
                    Folder staging import Penerimaan Kas/Bank belum dapat ditulisi pada server ini.
                    Hubungi administrator sistem untuk mengaktifkan hak tulis folder staging; setelah aktif,
                    halaman ini otomatis menampilkan form unggah file.
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($importErrors)): ?>
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0 fw-semibold text-danger"><i class="fa fa-exclamation-triangle me-2"></i>Masalah Kroscek (<?= count($importErrors) ?>)</h6>
                    <span class="badge bg-danger rounded-pill">Perbaiki file lalu unggah ulang</span>
                </div>
                <div class="table-responsive" style="max-height:260px;overflow:auto;">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:70px;" class="text-center">BARIS</th>
                                <th style="min-width:120px;">NOBUKTI</th>
                                <th>PESAN</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($importErrors as $err): ?>
                            <tr>
                                <td class="text-center text-muted kb-mono"><?= (int) ($err['row'] ?? 0) ?></td>
                                <td class="kb-mono"><?= $h($err['docno'] ?? '') ?></td>
                                <td class="small text-danger"><?= $h($err['message'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($importWarnings)): ?>
        <div class="alert alert-warning d-flex align-items-start gap-2 mt-3 mb-0">
            <i class="fa fa-exclamation-circle mt-1"></i>
            <div class="small">
                <div class="fw-semibold mb-1">Peringatan kroscek (<?= count($importWarnings) ?>)</div>
                <ul class="ps-3 mb-0">
                    <?php foreach ($importWarnings as $warn): ?>
                        <li><?= $h(is_array($warn) ? ($warn['message'] ?? '') : $warn) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!$adaStaging): ?>
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body text-center py-5">
                <div class="mb-3 text-muted" style="font-size:2.5rem;opacity:.45;"><i class="fa fa-inbox"></i></div>
                <h5 class="fw-semibold mb-1">Belum ada data staging</h5>
                <p class="small text-muted mb-0">Unggah file Excel Penerimaan Kas/Bank untuk memulai. Data hasil unggah hanya masuk staging dan belum menjadi transaksi.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-header bg-white border-0 pt-3 pb-2">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0 fw-semibold"><i class="fa fa-table text-primary me-2"></i>Hasil Staging &amp; Kroscek</h5>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge bg-light text-dark border"><?= count($docs) ?> dokumen &middot; <?= $totalDetail ?> baris</span>
                        <?php if ($crosscheckOk && $crosscheckPassed): ?>
                            <span class="badge bg-success rounded-pill"><i class="fa fa-check me-1"></i>KROSCEK LULUS</span>
                        <?php elseif ($crosscheckOk): ?>
                            <span class="badge bg-warning text-dark rounded-pill"><i class="fa fa-hourglass-half me-1"></i>Belum dikroscek</span>
                        <?php else: ?>
                            <span class="badge bg-danger rounded-pill"><i class="fa fa-exclamation-triangle me-1"></i>ADA MASALAH</span>
                        <?php endif; ?>
                        <?php if ($canSave): ?>
                            <span class="badge bg-success rounded-pill"><i class="fa fa-check me-1"></i>Siap simpan final</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark rounded-pill"><i class="fa fa-exclamation-triangle me-1"></i>Belum siap simpan final</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6 col-lg-3">
                        <div class="kb-metric">
                            <div class="kb-metric-label">Nilai Header</div>
                            <div class="kb-metric-value kb-mono"><?= $money($totalNilai) ?></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="kb-metric">
                            <div class="kb-metric-label">Total Debit</div>
                            <div class="kb-metric-value kb-mono"><?= $money($totalDebit) ?></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="kb-metric">
                            <div class="kb-metric-label">Total Kredit</div>
                            <div class="kb-metric-value kb-mono"><?= $money($totalKredit) ?></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="kb-metric">
                            <div class="kb-metric-label">Selisih</div>
                            <div class="kb-metric-value kb-mono <?= abs($totalKredit - $totalDebit - $totalNilai) > 0.05 ? 'text-danger' : 'text-success' ?>">
                                <?= $money($totalKredit - $totalDebit - $totalNilai) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="small text-muted mt-2">
                    <i class="fa fa-info-circle me-1"></i>Selisih dihitung dari total KREDIT &minus; total DEBIT &minus; nilai header seluruh dokumen.
                </div>
            </div>
        </div>
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-header bg-white border-0 pt-3 pb-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h5 class="mb-0 fw-semibold"><i class="fa fa-list-alt text-primary me-2"></i>Dokumen Staging</h5>
                <span class="small text-muted">Klik NOBUKTI untuk melihat baris detail.</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="tbl-preview-pkb" class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:48px;" class="text-center">#</th>
                                <th style="min-width:190px;">NOBUKTI</th>
                                <th style="min-width:100px;" class="text-center">TANGGAL</th>
                                <th style="min-width:90px;" class="text-center">CABANG</th>
                                <th style="min-width:220px;">CUSTOMER</th>
                                <th style="min-width:110px;" class="text-center">PRK KAS/BANK</th>
                                <th style="min-width:140px;" class="text-end">NILAI</th>
                                <th style="min-width:140px;" class="text-end">DEBIT / KREDIT</th>
                                <th style="width:80px;" class="text-center">DETAIL</th>
                                <th style="min-width:110px;" class="text-center">STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $no = 0; foreach ($docs as $doc): ?>
                            <?php
                            $no++;
                            $docNo     = (string) ($doc['docno'] ?? '');
                            $dtls      = is_array($doc['details'] ?? null) ? $doc['details'] : array();
                            $isDup     = !empty($doc['exists']);
                            $isClosed  = !empty($doc['closed']);
                            ?>
                            <tr>
                                <td class="text-center text-muted">
                                    <a class="kb-doc-toggle" data-bs-toggle="collapse" href="#pkb-doc-<?= $no ?>" role="button" aria-expanded="false" aria-controls="pkb-doc-<?= $no ?>" title="Lihat detail">
                                        <i class="fa fa-chevron-right me-1"></i><?= $no ?>
                                    </a>
                                </td>
                                <td class="kb-mono fw-semibold"><?= $h($docNo) ?></td>
                                <td class="text-center small"><?= $h($doc['docdate'] ?? '') ?></td>
                                <td class="text-center small"><?= $h($doc['cabang'] ?? '') ?></td>
                                <td class="small">
                                    <div class="kb-mono fw-semibold"><?= $h($doc['kdcustomer'] ?? '') ?></div>
                                    <div class="text-muted"><?= $h($doc['nmcustomer'] ?? '') ?: '-' ?></div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border kb-mono"><?= $h($doc['prkkas'] ?? '') ?></span>
                                    <?php if (trim((string) ($doc['nmprkkas'] ?? '')) !== ''): ?>
                                        <div class="small text-muted mt-1"><?= $h($doc['nmprkkas']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end kb-mono">
                                    <?= $money($doc['nilai_header'] ?? 0) ?>
                                    <div class="small text-muted"><?= $h($doc['currcode'] ?? 'IDR') ?><?= (float) ($doc['kurs'] ?? 0) > 0 && strtoupper((string) ($doc['currcode'] ?? 'IDR')) !== 'IDR' ? ' @ ' . $h(number_format((float) $doc['kurs'], 2, ',', '.')) : '' ?></div>
                                </td>
                                <td class="text-end kb-mono small">
                                    <div>D <?= $money($doc['total_debit'] ?? 0) ?></div>
                                    <div>K <?= $money($doc['total_kredit'] ?? 0) ?></div>
                                </td>
                                <td class="text-center"><span class="badge bg-light text-dark border"><?= (int) ($doc['detail_count'] ?? count($dtls)) ?></span></td>
                                <td class="text-center">
                                    <?php if ($isDup): ?>
                                        <span class="badge bg-danger rounded-pill"><i class="fa fa-copy me-1"></i>DUPLIKAT</span>
                                    <?php elseif ($isClosed): ?>
                                        <span class="badge bg-danger rounded-pill"><i class="fa fa-lock me-1"></i>PERIODE TUTUP</span>
                                    <?php else: ?>
                                        <span class="badge bg-success rounded-pill"><i class="fa fa-check me-1"></i>SIAP</span>
                                    <?php endif; ?>
                                    <?php if (abs((float) ($doc['selisih'] ?? 0)) > 0.05): ?>
                                        <div class="small text-danger mt-1">Selisih <?= $money($doc['selisih'] ?? 0) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr class="collapse" id="pkb-doc-<?= $no ?>">
                                <td colspan="10" class="kb-detail-wrap p-0">
                                    <div class="p-3">
                                        <?php if ($isDup): ?>
                                            <div class="alert alert-danger py-2 px-3 small mb-2"><b>Header:</b> NOBUKTI <?= $h($docNo) ?> sudah terdaftar pada transaksi Penerimaan Kas/Bank.</div>
                                        <?php endif; ?>
                                        <?php if ($isClosed): ?>
                                            <div class="alert alert-danger py-2 px-3 small mb-2"><b>Header:</b> NOBUKTI <?= $h($docNo) ?> berada pada periode yang sudah TUTUP (closing).</div>
                                        <?php endif; ?>
                                        <?php if (trim((string) ($doc['keterangan'] ?? '')) !== ''): ?>
                                            <div class="small text-muted mb-2"><b>Keterangan header:</b> <?= $h($doc['keterangan']) ?></div>
                                        <?php endif; ?>
                                        <?php if (empty($dtls)): ?>
                                            <div class="small text-muted">Tidak ada baris detail pada dokumen ini.</div>
                                        <?php else: ?>
                                            <?php
                                            $sumD = 0.0;
                                            $sumK = 0.0;
                                            foreach ($dtls as $dRow) {
                                                $dNilai = (float) ($dRow['nilai'] ?? 0);
                                                $dDk    = strtoupper(trim((string) ($dRow['dk'] ?? '')));
                                                if (in_array($dDk, array('D', 'DEBIT', 'DEBET', 'DR'), true)) {
                                                    $sumD += $dNilai;
                                                } else {
                                                    $sumK += $dNilai;
                                                }
                                            }
                                            ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm align-middle mb-0">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th style="width:56px;" class="text-center">BARIS</th>
                                                            <th style="min-width:110px;">KODE PERK.</th>
                                                            <th style="min-width:200px;">NAMA PERKIRAAN</th>
                                                            <th style="min-width:200px;">KETERANGAN</th>
                                                            <th style="width:70px;" class="text-center">DK</th>
                                                            <th style="min-width:90px;" class="text-center">COST CENTER</th>
                                                            <th style="width:110px;" class="text-center">JOB</th>
                                                            <th style="min-width:130px;" class="text-end">NILAI</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                    <?php foreach ($dtls as $dRow): ?>
                                                        <?php
                                                        $dDk     = strtoupper(trim((string) ($dRow['dk'] ?? '')));
                                                        $isDebit = in_array($dDk, array('D', 'DEBIT', 'DEBET', 'DR'), true);
                                                        $dNilai  = (float) ($dRow['nilai'] ?? 0);
                                                        ?>
                                                        <tr class="<?= abs($dNilai) < 0.005 ? 'table-danger' : '' ?>">
                                                            <td class="text-center text-muted"><?= (int) ($dRow['row_no'] ?? 0) ?></td>
                                                            <td class="kb-mono"><?= $h($dRow['idcoa'] ?? '') ?></td>
                                                            <td class="small"><?= $h($dRow['nmcoa'] ?? '') ?></td>
                                                            <td class="small"><?= $h($dRow['remarks'] ?? '') ?></td>
                                                            <td class="text-center">
                                                                <?php if ($isDebit): ?>
                                                                    <span class="badge bg-primary">D</span>
                                                                <?php elseif ($dDk === 'K'): ?>
                                                                    <span class="badge bg-secondary">K</span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-danger">?</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="text-center small"><?= $h($dRow['cabang'] ?? '') ?></td>
                                                            <td class="text-center small"><?= $h($dRow['job'] ?? '') ?></td>
                                                            <td class="text-end kb-mono"><?= $money($dNilai) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr class="table-light">
                                                            <th colspan="7" class="text-end small">Subtotal</th>
                                                            <th class="text-end kb-mono fw-semibold">D <?= $money($sumD) ?> &middot; K <?= $money($sumK) ?></th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        <?php endif; ?>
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
                            <i class="fa fa-check-circle text-success me-1"></i>Kroscek lulus. Simpan final memposting dokumen ke Penerimaan Kas/Bank dan jurnal BANKIN.
                        <?php elseif (!$crosscheckPassed): ?>
                            <i class="fa fa-exclamation-circle text-warning me-1"></i>Jalankan <b>Kroscek</b> terlebih dahulu sebelum simpan final.
                        <?php else: ?>
                            <i class="fa fa-exclamation-circle text-warning me-1"></i>Simpan final nonaktif selama masih ada masalah kroscek.
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <form action="<?= base_url('ka/finance/cancelImportPenerimaanKB') ?>" method="post" id="form-batal-pkb" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger" id="btnBatalPkb">
                                <i class="fa fa-times me-1"></i> Batalkan Import
                            </button>
                        </form>
                        <form action="<?= base_url('ka/finance/kroscekImportPenerimaanKB') ?>" method="post" id="form-kroscek-pkb" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-primary" id="btnKroscekPkb" <?= $canInput ? '' : 'disabled' ?>>
                                <i class="fa fa-search me-1"></i> Kroscek
                            </button>
                        </form>
                        <form action="<?= base_url('ka/finance/simpanFinalImportPenerimaanKB') ?>" method="post" id="form-simpan-pkb" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-success px-4" id="btnSimpanPkb" <?= $canSave ? '' : 'disabled' ?>>
                                <i class="fa fa-check-circle me-1"></i> Simpan Final
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div><!-- /.pkb-import -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    var input      = document.getElementById('file_import');
    var dropzone   = document.getElementById('pkb-dropzone');
    var fileName   = document.getElementById('pkb-file-name');
    var fileMeta   = document.getElementById('pkb-file-meta');
    var uploadForm = document.getElementById('form-import-pkb');
    var btnUpload  = document.getElementById('btnUploadPkb');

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
                btnUpload.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengunggah...';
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
                    confirmButtonColor: config.color || '#12568f',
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

    bindConfirm('form-kroscek-pkb', 'btnKroscekPkb', '<span class="spinner-border spinner-border-sm me-2"></span>Mengroscek...', {
        icon: 'question',
        title: 'Jalankan Kroscek?',
        text: 'Seluruh dokumen staging akan divalidasi COA, customer, kurs, keseimbangan debit-kredit, dan periode closing.',
        ok: 'Ya, Kroscek',
        color: '#12568f'
    });

    bindConfirm('form-simpan-pkb', 'btnSimpanPkb', '<span class="spinner-border spinner-border-sm me-2"></span>Memposting...', {
        icon: 'question',
        title: 'Simpan Final?',
        text: 'Dokumen staging akan diposting ke transaksi Penerimaan Kas/Bank dan jurnal BANKIN, lalu staging dibersihkan.',
        ok: 'Ya, Simpan Final',
        color: '#198754'
    });

    bindConfirm('form-batal-pkb', 'btnBatalPkb', '<span class="spinner-border spinner-border-sm me-2"></span>Membatalkan...', {
        icon: 'warning',
        title: 'Batalkan Import?',
        text: 'Seluruh data staging pengguna akan dihapus. Transaksi final tidak berubah.',
        ok: 'Ya, Batalkan',
        color: '#dc3545'
    });
});
</script>











