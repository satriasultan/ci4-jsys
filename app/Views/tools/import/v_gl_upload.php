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

<?php
$gl          = isset($gl) && is_array($gl) ? $gl : array();
$form        = isset($form) && is_array($form) ? $form : array();
$branches    = isset($branches) && is_array($branches) ? $branches : array();
$urls        = isset($gl_urls) && is_array($gl_urls) ? $gl_urls : array();
$header      = isset($gl['header']) && is_array($gl['header']) ? $gl['header'] : array();
$errors      = isset($gl['errors']) && is_array($gl['errors']) ? $gl['errors'] : array();
$skipped     = isset($gl['skipped']) && is_array($gl['skipped']) ? $gl['skipped'] : array();
$lines       = isset($gl['lines']) && is_array($gl['lines']) ? $gl['lines'] : array();
$staged      = !empty($gl['staged']);
$canSave     = !empty($gl['canSave']);
$totalDebit  = (float) ($gl['totalDebit'] ?? 0);
$totalKredit = (float) ($gl['totalKredit'] ?? 0);
$selisih     = (float) ($gl['selisih'] ?? ($totalDebit - $totalKredit));
$jmlLine     = (int) ($gl['total_lines'] ?? count($lines));
$jmlError    = count($errors);
$jmlSkip     = count($skipped);
$maxLines    = (int) ($max_lines ?? 1000);
$maxErrors   = (int) ($max_errors ?? 200);

$docno      = trim((string) ($header['docno'] ?? ($form['docno'] ?? '')));
$docDate    = trim((string) ($header['docdate'] ?? ($form['docdate'] ?? '')));
$cabang     = trim((string) ($header['cabang'] ?? ($form['cabang'] ?? '')));
$keterangan = trim((string) ($header['keterangan'] ?? ($form['keterangan'] ?? '')));
$counter    = trim((string) ($header['counter_idcoa'] ?? ($form['counter_idcoa'] ?? '')));
$counterNm  = trim((string) ($gl['counter_nmcoa'] ?? ''));
$fileName   = trim((string) ($gl['filename'] ?? ''));
$sheetName  = trim((string) ($gl['sheet'] ?? ''));
$inputDate  = trim((string) ($gl['inputdate'] ?? ''));

$docDateFmt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $docDate) ? date('d-m-Y', strtotime($docDate)) : $docDate;
$inputFmt   = preg_match('/^\d{4}-\d{2}-\d{2}/', $inputDate) ? date('d-m-Y H:i', strtotime($inputDate)) : $inputDate;

// Tanggal jurnal = tanggal saldo awal pada pukul 00:00:00.
$docdateTime = trim((string) ($gl['docdate_time'] ?? ''));
if ($docdateTime === '') {
    $docdateTime = $docDate !== '' ? $docDate . ' 00:00:00' : '';
}
$docdateDisplay = $docdateTime === '' ? '' : date('d-m-Y', strtotime($docdateTime)) . ' 00:00:00';

$cabangNm = '';
foreach ($branches as $branch) {
    if ((string) $branch['idbranch'] === $cabang) {
        $cabangNm = (string) $branch['nmbranch'];
        break;
    }
}

$balanceOk = abs($selisih) <= 0.005;
?>

<style>
    .gl-hero { background: linear-gradient(135deg,#0b5ed7 0%,#3d8bfd 60%,#7cb2ff 100%); color:#fff; border-radius:1rem; }
    .gl-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .gl-hero .btn-light { font-weight:600; }
    .gl-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; transition:box-shadow .15s ease,border-color .15s ease; }
    .gl-step .gl-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#e7f1ff; color:#0d6efd; flex:0 0 auto; }
    .gl-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .gl-step.is-done .gl-step-no { background:#198754; color:#fff; }
    .gl-step.is-active { border-color:#0d6efd; box-shadow:0 0 0 .2rem rgba(13,110,253,.12); }
    .gl-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.5rem 1rem; text-align:center; cursor:pointer; background:#fbfdff; transition:border-color .15s ease,background .15s ease; }
    .gl-dropzone:hover, .gl-dropzone.is-drag { border-color:#0d6efd; background:#f0f7ff; }
    .gl-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .gl-drop-ico { font-size:28px; color:#0d6efd; }
    .gl-dropzone.has-file .gl-drop-ico { color:#198754; }
    .gl-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .gl-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    #tableImportGl thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    #tableImportGl tbody td { vertical-align:middle; }
    .gl-kode { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.82rem; }
    .gl-tile { border:1px solid #e9ecef; border-radius:.75rem; background:#f8fafc; padding:.75rem 1rem; height:100%; }
    .gl-tile .gl-tile-label { font-size:.7rem; text-transform:uppercase; letter-spacing:.04em; color:#64748b; }
</style>

<div class="row">
    <div class="col-12">
        <div class="gl-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="gl-hero-ico"><i class="fa fa-balance-scale"></i></div>
                <div>
                    <h4 class="mb-1 fw-bold">Import Saldo Awal Perkiraan (GL)</h4>
                    <div class="small" style="opacity:.85;">Unggah <b>import_gl_template.xlsx</b> &rarr; staging &rarr; kroscek &rarr; simpan final sebagai jurnal JUP.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= esc($urls['template'] ?? '#') ?>" class="btn btn-light btn-sm px-3">
                    <i class="fa fa-download me-1"></i> Unduh Template
                </a>
                <span class="badge bg-light text-dark border gl-mono d-none d-lg-inline">import_gl_template.xlsx</span>
                <a href="<?= base_url('ka/accounting/list_jup') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fa fa-list me-1"></i> Daftar JUP
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col">
        <div class="gl-step is-done p-3">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="gl-step-no"><i class="fa fa-check"></i></span>
                <span class="fw-semibold">1. Siapkan file</span>
            </div>
            <div class="small text-muted">Unduh template resmi, isi kolom Perkiraan &amp; Saldo Awal, lalu simpan sebagai XLS/XLSX.</div>
        </div>
    </div>
    <div class="col">
        <div class="gl-step p-3 <?= $staged ? 'is-done' : 'is-active' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="gl-step-no"><?= $staged ? '<i class="fa fa-check"></i>' : '2' ?></span>
                <span class="fw-semibold">2. Unggah &amp; kroscek</span>
            </div>
            <div class="small text-muted">Validasi perkiraan, saldo, keseimbangan debit/kredit, duplikat dan periode closing.</div>
        </div>
    </div>
    <div class="col">
        <div class="gl-step p-3 <?= $canSave ? 'is-active' : '' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="gl-step-no">3</span>
                <span class="fw-semibold">3. Simpan final</span>
            </div>
            <div class="small text-muted">Posting dokumen ke transaksi JUP (status E &rarr; F), staging otomatis dibersihkan.</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0 fw-semibold"><i class="fa fa-cloud-upload text-primary me-2"></i>Unggah File Saldo Awal</h5>
                    <span class="badge bg-light text-dark border">XLS &middot; XLSX &middot; maks 10 MB</span>
                </div>
            </div>
            <div class="card-body">
                <form id="form-import-gl" action="<?= esc($urls['upload'] ?? '#') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="gl_docdate">Tanggal Saldo Awal <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="gl_docdate" name="docdate"
                                   value="<?= esc($docDate !== '' ? $docDate : date('Y-m-d')) ?>" required>
                            <div class="form-text small">Jurnal diposting tepat pukul <b>00:00:00</b> tanggal ini.</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="gl_docno">No. Bukti (JUP) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm gl-mono" id="gl_docno" name="docno"
                                   maxlength="20" value="<?= esc($docno) ?>" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="gl_cabang">Cabang <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="gl_cabang" name="cabang" required>
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?= esc((string) $branch['idbranch']) ?>"
                                        <?= (string) $branch['idbranch'] === $cabang ? 'selected' : '' ?>>
                                        <?= esc((string) $branch['idbranch'] . ' - ' . $branch['nmbranch']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="gl_counter">Perkiraan Lawan (penyeimbang)</label>
                            <input type="text" class="form-control form-control-sm gl-mono" id="gl_counter" name="counter_idcoa"
                                   maxlength="20" placeholder="mis. 311101" value="<?= esc($counter) ?>">
                            <div class="form-text small">Wajib bila total debit &ne; kredit.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1" for="gl_keterangan">Keterangan Dokumen</label>
                            <input type="text" class="form-control form-control-sm" id="gl_keterangan" name="keterangan"
                                   maxlength="150" value="<?= esc($keterangan) ?>">
                        </div>
                    </div>

                    <label class="gl-dropzone" id="gl-dropzone" for="file_import">
                        <input type="file" name="file_import" id="file_import" class="d-none" accept=".xls,.xlsx">
                        <div class="gl-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                        <div class="gl-file-name" id="gl-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                        <div class="small text-muted mt-1" id="gl-file-meta">Belum ada file dipilih</div>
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
                <div class="accordion accordion-flush" id="gl-petunjuk">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#gl-petunjuk-isi" aria-expanded="false"
                                    aria-controls="gl-petunjuk-isi">
                                <i class="fa fa-info-circle text-primary me-2"></i> Petunjuk pengisian
                            </button>
                        </h2>
                        <div id="gl-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#gl-petunjuk">
                            <div class="accordion-body px-0 pt-2">
                                <ol class="ps-3 mb-0 small text-muted">
                                    <li>Satu baris Excel = satu perkiraan (kode pada master perkiraan <code>sc_mst.coa</code>).</li>
                                    <li>Header template: <b>Perkiraan | Nama Perkiraan | Lvl | Saldo Awal</b>. Kolom LVL tidak dipakai saat import.</li>
                                    <li>Saldo ditulis neto: <b>debit positif</b>, <b>kredit negatif</b> atau di dalam tanda kurung.</li>
                                    <li>Baris bersaldo 0 dilewati otomatis dan dilaporkan terpisah.</li>
                                    <li>Total debit dan kredit wajib balance; bila selisih, isi <b>Perkiraan Lawan</b> sebagai baris penyeimbang.</li>
                                    <li>Tanggal saldo awal tidak boleh berada pada periode yang sudah <b>tutup</b>.</li>
                                    <li>Tanggal jurnal mengikuti tanggal saldo awal pada pukul <b>00:00:00</b> (komponen jam pada input diabaikan).</li>
                                    <li>Simpan final memposting dokumen sebagai jurnal JUP (JVGENL).</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="border-top mt-2 pt-3">
                    <div class="small fw-semibold text-uppercase text-muted mb-2">Urutan kolom template</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach (array('Perkiraan', 'Nama Perkiraan', 'Lvl', 'Saldo Awal') as $i => $kolom): ?>
                            <span class="badge bg-light text-dark border"><?= ($i + 1) . '. ' . esc($kolom) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="border-top mt-3 pt-3 small text-muted">
                    <i class="fa fa-clock-o me-1"></i>Staging terakhir:
                    <span class="fw-semibold"><?= esc($inputFmt === '' ? '-' : $inputFmt) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($jmlError > 0): ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold text-danger"><i class="fa fa-exclamation-triangle me-2"></i>Perlu Diperbaiki</h5>
            <span class="badge bg-danger rounded-pill"><?= $jmlError ?> temuan</span>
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
                        <th style="width:180px;">KODE PERK</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($errors, 0, $maxErrors) as $err): ?>
                        <?php $errCode = trim((string) ($err['code'] ?? '')); ?>
                        <tr>
                            <td class="text-center text-muted"><?= (($err['row'] ?? '') === '' || ($err['row'] ?? null) === null) ? '-' : (int) $err['row'] ?></td>
                            <td class="gl-kode"><?= $errCode === '' ? '<span class="text-muted">-</span>' : esc($errCode) ?></td>
                            <td class="small"><?= esc((string) ($err['message'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($jmlError > $maxErrors): ?>
            <div class="small text-muted mt-2">
                Menampilkan <?= $maxErrors ?> dari <?= $jmlError ?> temuan. Perbaiki file lalu unggah ulang.
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($jmlSkip > 0): ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold"><i class="fa fa-filter text-warning me-2"></i>Baris Dilewati (Saldo 0)</h5>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark rounded-pill"><?= $jmlSkip ?> baris</span>
                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse"
                        data-bs-target="#gl-skipped-isi" aria-expanded="false" aria-controls="gl-skipped-isi">
                    <i class="fa fa-eye me-1"></i> Lihat detail
                </button>
            </div>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="small text-muted mb-2">
            Perkiraan dengan saldo awal 0,00 tidak dapat diposting sehingga otomatis dilewati.
            Periksa kembali bila baris tersebut seharusnya bernilai.
        </div>
        <div id="gl-skipped-isi" class="collapse">
            <div class="table-responsive" style="max-height:280px;overflow-y:auto;">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:78px;" class="text-center">Baris</th>
                            <th style="width:180px;">KODE PERK</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($skipped, 0, $maxErrors) as $skip): ?>
                            <tr>
                                <td class="text-center text-muted"><?= (($skip['row'] ?? '') === '' || ($skip['row'] ?? null) === null) ? '-' : (int) $skip['row'] ?></td>
                                <td class="gl-kode"><?= esc((string) ($skip['code'] ?? '')) ?></td>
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

<?php if (!$staged): ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-body text-center py-5">
        <div class="mb-3 text-muted" style="font-size:2.5rem;opacity:.45;"><i class="fa fa-inbox"></i></div>
        <h5 class="fw-semibold mb-1">Belum ada data staging</h5>
        <p class="small text-muted mb-0">
            Unggah file saldo awal perkiraan untuk memulai kroscek. Data staging hanya milik akun Anda.
        </p>
    </div>
</div>
<?php else: ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold"><i class="fa fa-table text-primary me-2"></i>Hasil Kroscek Saldo Awal</h5>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-secondary rounded-pill"><?= $jmlLine ?> baris</span>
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
                <div class="gl-tile">
                    <div class="gl-tile-label">No. Bukti</div>
                    <div class="fw-bold gl-kode"><?= esc($docno === '' ? '-' : $docno) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gl-tile">
                    <div class="gl-tile-label">Tanggal Saldo Awal / Jurnal</div>
                    <div class="fw-bold"><?= esc($docdateDisplay === '' ? '-' : $docdateDisplay) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gl-tile">
                    <div class="gl-tile-label">Cabang</div>
                    <div class="fw-bold small"><?= esc($cabang === '' ? '-' : $cabang) ?></div>
                    <div class="small text-muted"><?= esc($cabangNm) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gl-tile">
                    <div class="gl-tile-label">Sumber File</div>
                    <div class="fw-bold small"><?= esc($fileName === '' ? '-' : $fileName) ?></div>
                    <div class="small text-muted">sheet: <?= esc($sheetName === '' ? '-' : $sheetName) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gl-tile">
                    <div class="gl-tile-label">Total Debit</div>
                    <div class="fw-bold gl-mono text-primary"><?= number_format($totalDebit, 2, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gl-tile">
                    <div class="gl-tile-label">Total Kredit</div>
                    <div class="fw-bold gl-mono text-primary"><?= number_format($totalKredit, 2, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gl-tile">
                    <div class="gl-tile-label">Selisih</div>
                    <div class="fw-bold gl-mono <?= $balanceOk ? 'text-success' : 'text-danger' ?>">
                        <?= number_format($selisih, 2, ',', '.') ?>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gl-tile">
                    <div class="gl-tile-label">Perkiraan Lawan</div>
                    <div class="fw-bold small">
                        <?= $counter === '' ? '<span class="text-muted">-</span>' : esc($counter . ($counterNm !== '' ? ' - ' . $counterNm : '')) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="border rounded-3 p-3 mb-3 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="fw-semibold"><i class="fa fa-sliders text-primary me-2"></i>Pengaturan Dokumen Staging</div>
                <div class="small text-muted">Ubah pengaturan lalu klik <b>Perbarui</b> untuk kroscek ulang.</div>
            </div>
            <form id="form-update-gl" action="<?= esc($urls['update'] ?? '#') ?>" method="post">
                <?= csrf_field() ?>
                <div class="row g-2">
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold mb-1" for="gl_upd_docno">No. Bukti</label>
                        <input type="text" class="form-control form-control-sm gl-mono" id="gl_upd_docno" name="docno"
                               maxlength="20" value="<?= esc($docno) ?>" required>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold mb-1" for="gl_upd_docdate">Tanggal</label>
                        <input type="date" class="form-control form-control-sm" id="gl_upd_docdate" name="docdate"
                               value="<?= esc($docDate) ?>" required>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold mb-1" for="gl_upd_cabang">Cabang</label>
                        <select class="form-select form-select-sm" id="gl_upd_cabang" name="cabang" required>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= esc((string) $branch['idbranch']) ?>"
                                    <?= (string) $branch['idbranch'] === $cabang ? 'selected' : '' ?>>
                                    <?= esc((string) $branch['idbranch']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold mb-1" for="gl_upd_counter">Perkiraan Lawan</label>
                        <input type="text" class="form-control form-control-sm gl-mono" id="gl_upd_counter" name="counter_idcoa"
                               maxlength="20" value="<?= esc($counter) ?>" placeholder="mis. 311101">
                    </div>
                    <div class="col-sm-12 col-lg-2">
                        <label class="form-label small fw-semibold mb-1" for="gl_upd_keterangan">Keterangan</label>
                        <input type="text" class="form-control form-control-sm" id="gl_upd_keterangan" name="keterangan"
                               maxlength="150" value="<?= esc($keterangan) ?>">
                    </div>
                    <div class="col-sm-12 col-lg-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-outline-primary btn-sm w-100" id="btn-update-gl">
                            <i class="fa fa-refresh me-1"></i> Perbarui
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-responsive border rounded-3">
            <table class="table table-hover align-middle mb-0" id="tableImportGl" style="width:100%;">
                <thead class="table-light">
                    <tr>
                        <th style="width:56px;" class="text-center">No</th>
                        <th style="min-width:130px;">KODE PERK</th>
                        <th style="min-width:260px;">NAMA PERKIRAAN</th>
                        <th style="min-width:220px;">KETERANGAN</th>
                        <th style="width:70px;" class="text-center">DK</th>
                        <th style="min-width:160px;" class="text-end">NILAI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 0; foreach (array_slice($lines, 0, $maxLines) as $dtl): $no++; ?>
                        <?php
                        $dkRow      = strtoupper(trim((string) ($dtl['dk'] ?? '')));
                        $nilRow     = (float) ($dtl['nilai'] ?? 0);
                        $isCounter  = !empty($dtl['auto']);
                        ?>
                        <tr class="<?= $isCounter ? 'table-warning' : '' ?>">
                            <td class="text-center text-muted"><?= $no ?></td>
                            <td class="gl-kode"><?= esc(trim((string) ($dtl['idcoa'] ?? ''))) ?></td>
                            <td class="small"><?= esc(trim((string) ($dtl['nmcoa'] ?? ''))) ?></td>
                            <td class="small text-muted">
                                <?= esc((string) ($dtl['remarks'] ?? '')) ?>
                                <?php if ($isCounter): ?>
                                    <span class="badge bg-warning text-dark ms-1">PENYEIMBANG</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $dkRow === 'D' ? 'bg-primary' : 'bg-secondary' ?>"><?= esc($dkRow) ?></span>
                            </td>
                            <td class="text-end gl-mono"><?= number_format($nilRow, 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light fw-semibold">
                        <th colspan="5" class="text-end">TOTAL</th>
                        <th class="text-end gl-mono">
                            <div>D <?= number_format($totalDebit, 2, ',', '.') ?></div>
                            <div>K <?= number_format($totalKredit, 2, ',', '.') ?></div>
                            <div class="<?= $balanceOk ? 'text-success' : 'text-danger' ?>">SELISIH <?= number_format($selisih, 2, ',', '.') ?></div>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php if ($jmlLine > $maxLines): ?>
            <div class="small text-muted mt-2">Menampilkan <?= $maxLines ?> dari <?= $jmlLine ?> baris staging.</div>
        <?php endif; ?>
    </div>
    <div class="card-footer bg-white border-0 py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small text-muted">
                <?php if ($canSave): ?>
                    <i class="fa fa-check-circle text-success me-1"></i>
                    Semua baris valid. Simpan final akan memposting dokumen ke transaksi JUP lalu membersihkan staging.
                <?php else: ?>
                    <i class="fa fa-exclamation-circle text-warning me-1"></i>
                    Simpan final nonaktif selama masih ada temuan pada hasil kroscek.
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="<?= esc($urls['batal'] ?? '#') ?>" method="post" id="form-cancel-gl" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger" id="btn-cancel-gl">
                        <i class="fa fa-trash me-1"></i> Batalkan Import
                    </button>
                </form>
                <form action="<?= esc($urls['simpan'] ?? '#') ?>" method="post" id="form-simpan-gl" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success px-4" id="btn-simpan-gl" <?= $canSave ? '' : 'disabled' ?>>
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
    var dropzone   = document.getElementById('gl-dropzone');
    var fileName   = document.getElementById('gl-file-name');
    var fileMeta   = document.getElementById('gl-file-meta');
    var uploadForm = document.getElementById('form-import-gl');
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
                    Swal.fire({ icon: 'warning', title: 'File belum dipilih', text: 'Pilih file XLS atau XLSX terlebih dahulu.' });
                } else {
                    alert('Pilih file terlebih dahulu.');
                }
                return;
            }

            var ext = (input.value.split('.').pop() || '').toLowerCase();
            if (['xls', 'xlsx'].indexOf(ext) === -1) {
                e.preventDefault();
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Format tidak didukung', text: 'Gunakan file XLS atau XLSX (import_gl_template.xlsx).' });
                } else {
                    alert('Format file harus XLS atau XLSX.');
                }
                return;
            }

            if (input.files[0] && input.files[0].size > 10 * 1024 * 1024) {
                e.preventDefault();
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'File terlalu besar', text: 'Ukuran file maksimal 10 MB.' });
                } else {
                    alert('Ukuran file maksimal 10 MB.');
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

    bindConfirm('form-simpan-gl', 'btn-simpan-gl', '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...', {
        title: 'Simpan Final?',
        text: 'Saldo awal pada staging akan diposting menjadi transaksi JUP dan staging dibersihkan.',
        ok: 'Ya, Simpan Final',
        color: '#198754'
    });

    bindConfirm('form-cancel-gl', 'btn-cancel-gl', '<span class="spinner-border spinner-border-sm me-2"></span>Membersihkan...', {
        icon: 'warning',
        title: 'Batalkan Import?',
        text: 'Seluruh data staging hasil unggahan akan dihapus.',
        ok: 'Ya, Batalkan',
        color: '#dc3545'
    });
});
</script>
