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
$importErrors = isset($importErrors) && is_array($importErrors) ? $importErrors : array();
$docs         = isset($docs) && is_array($docs) ? $docs : array();
$canSave      = !empty($canSave);
$adaStaging   = !empty($docs);
$jumlahError  = count($importErrors);
$jumlahInsert = (int) ($jumlahInsert ?? 0);
$jumlahUpdate = (int) ($jumlahUpdate ?? 0);
$templateFile = isset($templateFile) ? $templateFile : 'template_import_exchangerate.xlsx';
?>

<style>
    .er-hero { background: linear-gradient(135deg,#0b5ed7 0%,#3d8bfd 60%,#7cb2ff 100%); color:#fff; border-radius:1rem; }
    .er-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .er-hero .btn-light { font-weight:600; }
    .er-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; transition:box-shadow .15s ease,border-color .15s ease; }
    .er-step .er-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#e7f1ff; color:#0d6efd; flex:0 0 auto; }
    .er-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .er-step.is-done .er-step-no { background:#198754; color:#fff; }
    .er-step.is-active { border-color:#0d6efd; box-shadow:0 0 0 .2rem rgba(13,110,253,.12); }
</style>

<div class="row">
    <div class="col-12">
        <div class="er-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="er-hero-ico"><i class="fa fa-file-excel-o"></i></div>
                <div>
                    <h4 class="mb-1 fw-bold">Import Exchange Rate</h4>
                    <div class="small" style="opacity:.85;">Unggah Excel &rarr; staging &rarr; kroscek &rarr; simpan final ke Master Exchange Rate.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= base_url('master/data/templateImportExchangeRate') ?>" class="btn btn-light btn-sm px-3">
                    <i class="fa fa-download me-1"></i> Unduh Template
                </a>
                <span class="badge bg-light text-dark border er-mono d-none d-lg-inline"><?= esc($templateFile) ?></span>
                <a href="<?= base_url('master/data/currency') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fa fa-list me-1"></i> Daftar Currency
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col">
        <div class="er-step is-done p-3">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="er-step-no"><i class="fa fa-check"></i></span>
                <span class="fw-semibold">1. Siapkan file</span>
            </div>
            <div class="small text-muted">Unduh template, isi kolom currcode, tanggal, dan nilai_kurs, lalu simpan sebagai XLSX.</div>
        </div>
    </div>
    <div class="col">
        <div class="er-step p-3 <?= $adaStaging ? 'is-done' : 'is-active' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="er-step-no"><?= $adaStaging ? '<i class="fa fa-check"></i>' : '2' ?></span>
                <span class="fw-semibold">2. Unggah &amp; kroscek</span>
            </div>
            <div class="small text-muted">Validasi kode currency, tanggal, nilai kurs, dan duplikat dalam file.</div>
        </div>
    </div>
    <div class="col">
        <div class="er-step p-3 <?= $canSave ? 'is-active' : '' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="er-step-no">3</span>
                <span class="fw-semibold">3. Simpan final</span>
            </div>
            <div class="small text-muted">Kurs baru ditambahkan, kurs pada tanggal yang sama diperbarui.</div>
        </div>
    </div>
</div>

<style>
    .er-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.5rem 1rem; text-align:center; cursor:pointer; background:#fbfdff; transition:border-color .15s ease,background .15s ease; }
    .er-dropzone:hover, .er-dropzone.is-drag { border-color:#0d6efd; background:#f0f7ff; }
    .er-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .er-drop-ico { font-size:28px; color:#0d6efd; }
    .er-dropzone.has-file .er-drop-ico { color:#198754; }
    .er-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .er-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    #tableImportExchangeRate thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    #tableImportExchangeRate tbody td { vertical-align:middle; }
</style>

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
                <form id="form-import-exchangerate" action="<?= base_url('master/data/prosesImportExchangeRate') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <label class="er-dropzone" id="er-dropzone" for="file_import">
                        <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv">
                        <div class="er-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                        <div class="er-file-name" id="er-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                        <div class="small text-muted mt-1" id="er-file-meta">Belum ada file dipilih</div>
                    </label>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="small text-muted">
                            <i class="fa fa-shield me-1"></i>Data hasil unggah hanya masuk staging, belum mengubah master kurs.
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
                <div class="accordion accordion-flush" id="er-petunjuk">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#er-petunjuk-isi" aria-expanded="false"
                                    aria-controls="er-petunjuk-isi">
                                <i class="fa fa-info-circle text-primary me-2"></i> Petunjuk pengisian
                            </button>
                        </h2>
                        <div id="er-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#er-petunjuk">
                            <div class="accordion-body px-0 pt-2">
                                <ol class="ps-3 mb-0 small text-muted">
                                    <li>Satu baris Excel = satu kurs (currency + tanggal).</li>
                                    <li>CURRCODE harus terdaftar pada Master Currency (contoh: USD, SGD, YEN).</li>
                                    <li>TANGGAL berformat <b>MM/DD/YYYY</b> sesuai template; format <b>YYYY-MM-DD</b> juga diterima.</li>
                                    <li>NILAI_KURS boleh memakai pemisah ribuan (contoh: 15,416.00) dan desimal memakai titik.</li>
                                    <li>Kurs untuk currency + tanggal yang sudah ada akan <b>diperbarui</b>, bukan diduplikasi.</li>
                                    <li>Baris duplikat di dalam file akan ditandai dan harus dibatalkan sebelum simpan final.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="border-top mt-2 pt-3">
                    <div class="small fw-semibold text-uppercase text-muted mb-2">Urutan kolom template</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach (array('currcode', 'tanggal', 'nilai_kurs') as $i => $kolom): ?>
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
                        <th style="width:78px;" class="text-center">No</th>
                        <th style="width:110px;">Currency</th>
                        <th style="width:120px;">Tanggal</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importErrors as $err): ?>
                        <?php
                        $errRow = $err['row'] ?? '';
                        $errCode = trim((string) ($err['currcode'] ?? ''));
                        $errDate = trim((string) ($err['tanggal'] ?? ''));
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $errDate)) {
                            $errDate = date('d-m-Y', strtotime($errDate));
                        }
                        ?>
                        <tr>
                            <td class="text-center text-muted"><?= ($errRow === '' || $errRow === null || (int) $errRow === 0) ? '-' : (int) $errRow ?></td>
                            <td class="er-mono"><?= $errCode === '' ? '<span class="text-muted">-</span>' : esc($errCode) ?></td>
                            <td class="text-center"><?= $errDate === '' ? '<span class="text-muted">-</span>' : esc($errDate) ?></td>
                            <td class="small"><?= esc((string) ($err['message'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>


<?php if ($adaStaging): ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold"><i class="fa fa-table text-primary me-2"></i>Hasil Kroscek Staging</h5>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-success rounded-pill"><?= $jumlahInsert ?> baru</span>
                <span class="badge bg-warning text-dark rounded-pill"><?= $jumlahUpdate ?> diperbarui</span>
                <span class="badge bg-light text-dark border rounded-pill"><?= count($docs) ?> baris</span>
            </div>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive border rounded-3" style="max-height:520px;overflow-y:auto;">
            <table class="table table-hover align-middle mb-0" id="tableImportExchangeRate" style="width:100%;">
                <thead class="table-light">
                    <tr>
                        <th style="width:52px;" class="text-center">No</th>
                        <th style="min-width:110px;">Currency</th>
                        <th style="min-width:120px;">Tanggal</th>
                        <th style="min-width:140px;" class="text-end">Nilai Kurs</th>
                        <th style="min-width:300px;">Keterangan</th>
                        <th style="min-width:130px;" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($docs as $doc): ?>
                        <?php
                        $docCode   = trim((string) ($doc['currcode'] ?? ''));
                        $docDate   = (string) ($doc['exchangedate'] ?? '');
                        $docDateFm = preg_match('/^\d{4}-\d{2}-\d{2}$/', $docDate) ? date('d-m-Y', strtotime($docDate)) : $docDate;
                        $docNilai  = (float) ($doc['nilai'] ?? 0);
                        $docStatus = (string) ($doc['status'] ?? 'ERROR');
                        $docMsg    = trim((string) ($doc['message'] ?? ''));

                        if ($docStatus === 'INSERT') {
                            $statusTxt = 'BARU';
                            $statusCls = 'bg-success';
                            $statusIco = 'fa-plus';
                        } elseif ($docStatus === 'UPDATE') {
                            $statusTxt = 'DIPERBARUI';
                            $statusCls = 'bg-warning text-dark';
                            $statusIco = 'fa-refresh';
                        } else {
                            $statusTxt = 'PERLU PERBAIKAN';
                            $statusCls = 'bg-danger';
                            $statusIco = 'fa-exclamation-triangle';
                        }

                        if ($docStatus === 'UPDATE' && isset($doc['existing_nilai'])) {
                            $docMsg = trim('Nilai lama ' . number_format((float) $doc['existing_nilai'], 4, ',', '.') . ' menjadi ' . number_format($docNilai, 4, ',', '.') . '. ' . $docMsg);
                        }
                        ?>
                        <tr>
                            <td class="text-center text-muted"><?= (int) ($doc['row'] ?? 0) ?></td>
                            <td><span class="badge bg-light text-dark border er-mono"><?= esc($docCode) ?></span></td>
                            <td class="text-center"><?= esc($docDateFm) ?></td>
                            <td class="text-end er-mono"><?= number_format($docNilai, 4, ',', '.') ?></td>
                            <td class="small <?= $docMsg === '' ? 'text-muted' : '' ?>"><?= $docMsg === '' ? '-' : esc($docMsg) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $statusCls ?> rounded-pill"><i class="fa <?= $statusIco ?> me-1"></i><?= $statusTxt ?></span>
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
                    Semua baris valid. Simpan final akan menulis kurs ke Master Exchange Rate.
                <?php else: ?>
                    <i class="fa fa-exclamation-circle text-warning me-1"></i>
                    Simpan final nonaktif selama masih ada baris yang perlu diperbaiki.
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="<?= base_url('master/data/cancelImportExchangeRate') ?>" method="post" id="form-cancel-import" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger" id="btn-cancel-import">
                        <i class="fa fa-trash me-1"></i> Batalkan Import
                    </button>
                </form>
                <form action="<?= base_url('master/data/simpanFinalImportExchangeRate') ?>" method="post" id="form-simpan-final" class="d-inline">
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
    var dropzone   = document.getElementById('er-dropzone');
    var fileName   = document.getElementById('er-file-name');
    var fileMeta   = document.getElementById('er-file-meta');
    var uploadForm = document.getElementById('form-import-exchangerate');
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
        text: 'Seluruh kurs pada staging akan disimpan ke Master Exchange Rate.',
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

