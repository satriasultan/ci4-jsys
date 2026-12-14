<?php
/**
 * Import Pengeluaran Kas/Bank.
 * Alur data: unggah -> staging import -> kroscek -> simpan final ke transaksi.
 * Tampilan mengikuti pola modul Import JUP / Import Penerimaan Kas/Bank.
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
$templateFile = (string) ($templateFile ?? 'template_import_pengeluaran_kasbank.xlsx');
$templateUrl  = base_url('ka/finance/downloadTemplatePengeluaranKB');
?>
<!-- v_import_pengeluarankb -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><?php echo ucwords(strtolower(trim((string) ($title ?? 'Import Pengeluaran Kas/Bank')))); ?></h1>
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
    .pkg-import .kb-hero { background:linear-gradient(135deg,#4a1d1d 0%,#8f2d2d 55%,#c85a5a 100%); color:#fff; border-radius:1rem; }
    .pkg-import .kb-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .pkg-import .kb-hero .btn-light { font-weight:600; }
    .pkg-import .kb-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; }
    .pkg-import .kb-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#f8eaea; color:#8f2d2d; flex:0 0 auto; }
    .pkg-import .kb-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .pkg-import .kb-step.is-done .kb-step-no { background:#198754; color:#fff; }
    .pkg-import .kb-step.is-active { border-color:#8f2d2d; box-shadow:0 0 0 .2rem rgba(143,45,45,.12); }
    .pkg-import .kb-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.5rem 1rem; text-align:center; cursor:pointer; background:#fffbfb; transition:border-color .15s ease,background .15s ease; }
    .pkg-import .kb-dropzone:hover, .pkg-import .kb-dropzone.is-drag { border-color:#8f2d2d; background:#fdf1f1; }
    .pkg-import .kb-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .pkg-import .kb-drop-ico { font-size:28px; color:#8f2d2d; }
    .pkg-import .kb-dropzone.has-file .kb-drop-ico { color:#198754; }
    .pkg-import .kb-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .pkg-import .kb-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    .pkg-import #tbl-preview-pkg thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    .pkg-import #tbl-preview-pkg tbody td { vertical-align:middle; }
    .pkg-import .kb-doc-toggle { text-decoration:none; font-weight:600; }
    .pkg-import .kb-doc-toggle .fa { transition:transform .15s ease; }
    .pkg-import .kb-doc-toggle[aria-expanded="true"] .fa { transform:rotate(90deg); }
    .pkg-import .kb-detail-wrap { background:#f8fafc; }
    .pkg-import #tbl-preview-pkg tr.collapsing { display:table-row; }
    .pkg-import #tbl-preview-pkg tr.collapse:not(.show) { display:none; }
    .pkg-import .kb-metric { border:1px solid #e9ecef; border-radius:.75rem; padding:.85rem 1rem; height:100%; background:#fbfbfb; }
    .pkg-import .kb-metric-label { text-transform:uppercase; font-size:.7rem; letter-spacing:.05em; color:#6c757d; }
    .pkg-import .kb-metric-value { font-size:1.15rem; font-weight:700; }
    .pkg-import .table-sm td, .pkg-import .table-sm th { font-size:.82rem; }
</style>
<div class="pkg-import">
    <div class="row">
        <div class="col-12">
            <div class="kb-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center gap-3">
                <div class="kb-hero-ico"><i class="fa fa-file-excel-o"></i></div>
                <div class="flex-grow-1">
                    <h4 class="mb-1 fw-semibold">Import Pengeluaran Kas/Bank</h4>
                    <div class="small" style="opacity:.92;">
                        Unggah file Excel &rarr; data masuk staging import &rarr; kroscek &rarr; simpan final ke transaksi Pengeluaran Kas/Bank.
                    </div>
                    <div class="small mt-1" style="opacity:.85;">
                        <i class="fa fa-file-text-o me-1"></i><?= $h($templateFile) ?>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-light btn-sm" href="<?= $h($templateUrl) ?>"><i class="fa fa-download me-1"></i> Unduh Template</a>
                    <a class="btn btn-outline-light btn-sm" href="<?= base_url('ka/finance/pengeluarankb') ?>"><i class="fa fa-list me-1"></i> Daftar Pengeluaran</a>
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
                <div class="small text-muted">File Excel Pengeluaran Kas/Bank dibaca dan disimpan sebagai staging import milik pengguna.</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kb-step p-3 <?= $crosscheckPassed ? 'is-done' : ($adaStaging ? 'is-active' : '') ?>">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="kb-step-no"><?= $crosscheckPassed ? '<i class="fa fa-check"></i>' : '2' ?></span>
                    <span class="fw-semibold">2. Kroscek staging</span>
                </div>
                <div class="small text-muted">Validasi supplier, PRK kas/bank, COA, keseimbangan debit-kredit, dan periode closing. No.Bukti NDK/LPB hanya peringatan bila tidak ditemukan.</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kb-step p-3 <?= $canSave ? 'is-active' : '' ?>">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="kb-step-no">3</span>
                    <span class="fw-semibold">3. Simpan final</span>
                </div>
                <div class="small text-muted">Dokumen diposting ke transaksi Pengeluaran Kas/Bank beserta jurnal BANKOT; jumlah detail dan jurnal diverifikasi otomatis, lalu staging dibersihkan.</div>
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
                            Peran Anda tidak memiliki hak <b>input</b> pada menu Pengeluaran Kas/Bank, sehingga unggah, kroscek, dan simpan final tidak dapat dilakukan.
                        </div>
                    <?php elseif (!$stagingInstalled): ?>
                        <div class="alert alert-warning small mb-0">
                            <i class="fa fa-exclamation-triangle me-1"></i>
                            Fasilitas staging import belum tersedia. Hubungi administrator sistem untuk mengaktifkannya sebelum mengunggah file.
                        </div>
                    <?php else: ?>
                        <form id="form-import-pkg" action="<?= base_url('ka/finance/prosesImportPengeluaranKB') ?>" method="post" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <label class="kb-dropzone" id="pkg-dropzone" for="file_import">
                                <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv" required>
                                <div class="kb-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                                <div class="kb-file-name" id="pkg-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                                <div class="small text-muted mt-1" id="pkg-file-meta">Belum ada file dipilih</div>
                            </label>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                                <div class="small text-muted">
                                    <i class="fa fa-shield me-1"></i>Unggahan baru menggantikan staging pengguna; transaksi final belum berubah.
                                </div>
                                <button type="submit" class="btn btn-primary px-4" id="btnUploadPkg">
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
                    <div class="accordion accordion-flush" id="pkg-petunjuk">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#pkg-petunjuk-isi" aria-expanded="false"
                                        aria-controls="pkg-petunjuk-isi">
                                    <i class="fa fa-info-circle text-primary me-2"></i> Kolom wajib template
                                </button>
                            </h2>
                            <div id="pkg-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#pkg-petunjuk">
                                <div class="accordion-body px-0 pt-2">
                                    <ol class="ps-3 mb-0 small text-muted">
                                        <li><b>CABANG</b>, <b>NOBUKTI</b> (harus diakhiri angka), <b>TGL</b> (dd-mm-yyyy).</li>
                                        <li><b>SUPP ID</b> harus terdaftar pada master supplier.</li>
                                        <li><b>PRK KAS/BANK</b> harus terdaftar pada master perkiraan.</li>
                                        <li><b>Kode Perk.</b> tiap baris detail harus terdaftar pada master perkiraan.</li>
                                        <li><b>No.Bukti</b> detail boleh kosong; bila diisi harus ada pada dokumen NDK atau LPB yang masih aktif.</li>
                                        <li><b>DK</b> diisi D atau K, <b>Nilai</b> detail tidak boleh 0.</li>
                                        <li>NILAI header harus sama dengan total DEBIT &minus; KREDIT (toleransi 0,05).</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#pkg-alur-isi" aria-expanded="false"
                                        aria-controls="pkg-alur-isi">
                                    <i class="fa fa-random text-primary me-2"></i> Alur proses
                                </button>
                            </h2>
                            <div id="pkg-alur-isi" class="accordion-collapse collapse" data-bs-parent="#pkg-petunjuk">
                                <div class="accordion-body px-0 pt-2">
                                    <ol class="ps-3 mb-0 small text-muted">
                                        <li>Unggah &rarr; baris Excel divalidasi lalu masuk staging import.</li>
                                        <li>Kroscek &rarr; validasi dijalankan, hasil per dokumen tampil di bawah.</li>
                                        <li>Simpan final &rarr; dokumen diposting ke transaksi Pengeluaran Kas/Bank dan jurnal BANKOT, lalu jumlah detail &amp; jurnal diverifikasi sebelum staging dibersihkan.</li>
                                        <li>Batal &rarr; staging pengguna dibersihkan tanpa menyentuh transaksi.</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#pkg-status-isi" aria-expanded="false"
                                        aria-controls="pkg-status-isi">
                                    <i class="fa fa-flag-checkered text-primary me-2"></i> Status staging saat ini
                                </button>
                            </h2>
                            <div id="pkg-status-isi" class="accordion-collapse collapse" data-bs-parent="#pkg-petunjuk">
                                <div class="accordion-body px-0 pt-2">
                                    <ul class="list-unstyled small mb-0">
                                        <li class="d-flex justify-content-between border-bottom py-1"><span>Fasilitas staging</span><span class="fw-semibold"><?= $stagingInstalled ? 'Tersedia' : 'Belum tersedia' ?></span></li>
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
                    Fasilitas staging import Pengeluaran Kas/Bank belum aktif pada server ini.
                    Hubungi administrator sistem untuk mengaktifkannya; setelah aktif, halaman ini
                    otomatis menampilkan form unggah file.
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
                <div class="fw-semibold mb-1">Peringatan kroscek (<?= count($importWarnings) ?>) — tidak menghalangi simpan final</div>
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
                <p class="small text-muted mb-0">Unggah file Excel Pengeluaran Kas/Bank untuk memulai. Data hasil unggah hanya masuk staging dan belum menjadi transaksi.</p>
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
                            <div class="kb-metric-value kb-mono <?= abs($totalDebit - $totalKredit - $totalNilai) > 0.05 ? 'text-danger' : 'text-success' ?>">
                                <?= $money($totalDebit - $totalKredit - $totalNilai) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="small text-muted mt-2">
                    <i class="fa fa-info-circle me-1"></i>Selisih dihitung dari total DEBIT &minus; total KREDIT &minus; nilai header seluruh dokumen.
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
                    <table id="tbl-preview-pkg" class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:48px;" class="text-center">#</th>
                                <th style="min-width:200px;">NOBUKTI</th>
                                <th style="min-width:100px;" class="text-center">TANGGAL</th>
                                <th style="min-width:90px;" class="text-center">CABANG</th>
                                <th style="min-width:220px;">SUPPLIER</th>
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
                            $docNo    = (string) ($doc['docno'] ?? '');
                            $dtls     = is_array($doc['details'] ?? null) ? $doc['details'] : array();
                            $isDup    = !empty($doc['exists']);
                            $isClosed = !empty($doc['closed']);
                            ?>
                            <tr>
                                <td class="text-center text-muted"><?= $no ?></td>
                                <td class="kb-mono fw-semibold">
                                    <a class="kb-doc-toggle" data-bs-toggle="collapse" href="#pkg-doc-<?= $no ?>" role="button"
                                       aria-expanded="false" aria-controls="pkg-doc-<?= $no ?>" title="Lihat detail">
                                        <i class="fa fa-chevron-right me-1"></i><?= $h($docNo) ?>
                                    </a>
                                </td>
                                <td class="text-center small"><?= $h($doc['docdate'] ?? '') ?></td>
                                <td class="text-center small"><?= $h($doc['cabang'] ?? '') ?></td>
                                <td class="small">
                                    <div class="kb-mono fw-semibold"><?= $h($doc['kdsupplier'] ?? '') ?></div>
                                    <div class="text-muted"><?= $h($doc['nmsupplier'] ?? '') ?: '-' ?></div>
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
                            <tr class="collapse" id="pkg-doc-<?= $no ?>">
                                <td colspan="10" class="kb-detail-wrap p-0">
                                    <div class="p-3">
                                        <?php if ($isDup): ?>
                                            <div class="alert alert-danger py-2 px-3 small mb-2"><b>Header:</b> NOBUKTI <?= $h($docNo) ?> sudah terdaftar pada transaksi Pengeluaran Kas/Bank.</div>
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
                                                            <th style="min-width:190px;">NO. BUKTI</th>
                                                            <th style="min-width:110px;">KODE PERK.</th>
                                                            <th style="min-width:180px;">NAMA PERKIRAAN</th>
                                                            <th style="min-width:200px;">KETERANGAN</th>
                                                            <th style="width:70px;" class="text-center">DK</th>
                                                            <th style="min-width:90px;" class="text-center">COST CENTER</th>
                                                            <th style="min-width:130px;" class="text-end">NILAI</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                    <?php $line = 0; foreach ($dtls as $dRow): ?>
                                                        <?php
                                                        $line++;
                                                        $dDk      = strtoupper(trim((string) ($dRow['dk'] ?? '')));
                                                        $isDebit  = in_array($dDk, array('D', 'DEBIT', 'DEBET', 'DR'), true);
                                                        $dNilai   = (float) ($dRow['nilai'] ?? 0);
                                                        $nobukti  = trim((string) ($dRow['nobukti'] ?? ''));
                                                        $nbKosong = $nobukti === '';
                                                        $nbValid  = !empty($dRow['nobukti_valid']);
                                                        $nbOk     = $nbKosong || $nbValid;
                                                        ?>
                                                        <tr class="<?= ($nbOk ? '' : 'table-warning') . (abs($dNilai) < 0.005 ? ' table-danger' : '') ?>">
                                                            <td class="text-center text-muted"><?= $line ?></td>
                                                            <td class="kb-mono">
                                                                <?php if ($nbKosong): ?>
                                                                    <span class="text-muted small">(boleh kosong)</span>
                                                                <?php else: ?>
                                                                    <?= $h($nobukti) ?>
                                                                    <?php if (!$nbValid): ?>
                                                                        <div><span class="badge bg-warning text-dark mt-1"><i class="fa fa-exclamation-triangle me-1"></i>Peringatan: tidak ada di NDK/LPB</span></div>
                                                                    <?php endif; ?>
                                                                <?php endif; ?>
                                                            </td>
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
                            <i class="fa fa-check-circle text-success me-1"></i>Kroscek lulus. Simpan final memposting dokumen ke Pengeluaran Kas/Bank, jurnal penggunaan, dan jurnal BANKOT.
                        <?php elseif (!$crosscheckPassed): ?>
                            <i class="fa fa-exclamation-circle text-warning me-1"></i>Jalankan <b>Kroscek</b> terlebih dahulu sebelum simpan final.
                        <?php else: ?>
                            <i class="fa fa-exclamation-circle text-warning me-1"></i>Simpan final nonaktif selama masih ada masalah kroscek. No.Bukti yang belum ada di NDK/LPB hanya peringatan, bukan penghalang.
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <form action="<?= base_url('ka/finance/cancelImportPengeluaranKB') ?>" method="post" id="form-batal-pkg" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger" id="btnBatalPkg">
                                <i class="fa fa-times me-1"></i> Batalkan Import
                            </button>
                        </form>
                        <form action="<?= base_url('ka/finance/kroscekImportPengeluaranKB') ?>" method="post" id="form-kroscek-pkg" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-primary" id="btnKroscekPkg" <?= $canInput ? '' : 'disabled' ?>>
                                <i class="fa fa-search me-1"></i> Kroscek
                            </button>
                        </form>
                        <form action="<?= base_url('ka/finance/simpanFinalImportPengeluaranKB') ?>" method="post" id="form-simpan-pkg" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-success px-4" id="btnSimpanPkg" <?= $canSave ? '' : 'disabled' ?>>
                                <i class="fa fa-check-circle me-1"></i> Simpan Final
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div><!-- /.pkg-import -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    var input      = document.getElementById('file_import');
    var dropzone   = document.getElementById('pkg-dropzone');
    var fileName   = document.getElementById('pkg-file-name');
    var fileMeta   = document.getElementById('pkg-file-meta');
    var uploadForm = document.getElementById('form-import-pkg');
    var btnUpload  = document.getElementById('btnUploadPkg');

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
                    confirmButtonColor: config.color || '#8f2d2d',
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

    bindConfirm('form-kroscek-pkg', 'btnKroscekPkg', '<span class="spinner-border spinner-border-sm me-2"></span>Mengroscek...', {
        icon: 'question',
        title: 'Jalankan Kroscek?',
        text: 'Seluruh dokumen staging akan divalidasi supplier, COA, kurs, keseimbangan debit-kredit, dan periode closing. No.Bukti NDK/LPB (bila diisi) hanya peringatan bila tidak ditemukan.',
        ok: 'Ya, Kroscek',
        color: '#8f2d2d'
    });

    bindConfirm('form-simpan-pkg', 'btnSimpanPkg', '<span class="spinner-border spinner-border-sm me-2"></span>Memposting...', {
        icon: 'question',
        title: 'Simpan Final?',
        text: 'Dokumen staging akan diposting ke transaksi Pengeluaran Kas/Bank beserta jurnal BANKOT. Jumlah detail dan jurnal diverifikasi otomatis sebelum staging dibersihkan.',
        ok: 'Ya, Simpan Final',
        color: '#198754'
    });

    bindConfirm('form-batal-pkg', 'btnBatalPkg', '<span class="spinner-border spinner-border-sm me-2"></span>Membatalkan...', {
        icon: 'warning',
        title: 'Batalkan Import?',
        text: 'Seluruh data staging pengguna akan dihapus. Transaksi final tidak berubah.',
        ok: 'Ya, Batalkan',
        color: '#dc3545'
    });
});
</script>
