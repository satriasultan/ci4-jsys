<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-6">
                <h1 class="m-0"><?php echo ucwords(strtolower(trim($title))); ?></h1>
            </div>
            <div class="col-sm-6 d-flex justify-content-end align-items-center">
                <div style="margin-right: 10px; font-size: 13px;">Menu ID <?= $version ?></div>
                <ol class="breadcrumb mb-0">
                    <input type="hidden" id="classmenu" value="<?= str_replace('.', '_', $kodemenu) ?>">
                    <?php foreach ($y as $y1) { ?>
                        <?php if (trim($y1->kodemenu) != trim($kodemenu)) { ?>
                            <li class="breadcrumb-item"><a href="<?= base_url(trim($y1->linkmenu)) ?>"><i class="fa <?= trim($y1->iconmenu); ?>"></i> <?= trim($y1->namamenu); ?></a></li>
                        <?php } else { ?>
                            <li class="breadcrumb-item active"><i class="fa <?= trim($y1->iconmenu); ?>"></i> <?= trim($y1->namamenu); ?></li>
                        <?php } ?>
                    <?php } ?>
                </ol>
            </div>
        </div>
    </div>
</div>

<?php echo $message; ?>

<?php
$importErrors  = isset($importErrors) && is_array($importErrors) ? $importErrors : array();
$docs          = isset($docs) && is_array($docs) ? $docs : array();
$summary       = isset($summary) && is_array($summary) ? $summary : array();
$canSave       = !empty($canSave);
$canInput      = !empty($canInput);
$jumlahDokumen = count($docs);
$totalDetail   = (int) ($summary['total_row'] ?? 0);
$adaStaging    = $jumlahDokumen > 0;
$jumlahError   = count($importErrors);
?>

<style>
    .stdc-hero { background: linear-gradient(135deg,#0b5ed7 0%,#3d8bfd 60%,#7cb2ff 100%); color:#fff; border-radius:1rem; }
    .stdc-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .stdc-hero .btn-light { font-weight:600; }
    .stdc-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; transition:box-shadow .15s ease,border-color .15s ease; }
    .stdc-step .stdc-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#e7f1ff; color:#0d6efd; flex:0 0 auto; }
    .stdc-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .stdc-step.is-done .stdc-step-no { background:#198754; color:#fff; }
    .stdc-step.is-active { border-color:#0d6efd; box-shadow:0 0 0 .2rem rgba(13,110,253,.12); }
    .stdc-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.3rem 1rem; text-align:center; cursor:pointer; background:#fbfdff; transition:border-color .15s ease,background .15s ease; }
    .stdc-dropzone:hover, .stdc-dropzone.is-drag { border-color:#0d6efd; background:#f0f7ff; }
    .stdc-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .stdc-drop-ico { font-size:28px; color:#0d6efd; }
    .stdc-dropzone.has-file .stdc-drop-ico { color:#198754; }
    .stdc-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .stdc-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    #tStdCostImport thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    #tStdCostImport tbody td { vertical-align:middle; font-size:.86rem; }
    .stdc-kode { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.82rem; }
    .stdc-doc-toggle { text-decoration:none; font-weight:600; }
    .stdc-doc-toggle .fa { transition:transform .15s ease; }
    .stdc-doc-toggle[aria-expanded="true"] .fa { transform:rotate(90deg); }
    .stdc-detail-wrap { background:#f8fafc; }
    #tStdCostImport tr.collapsing { display:table-row; }
    #tStdCostImport tr.collapse:not(.show) { display:none; }
    .stdc-dtl-table thead th { font-size:.66rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
</style>

<div class="row">
    <div class="col-12">
        <div class="stdc-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stdc-hero-ico"><i class="fa fa-file-excel-o"></i></div>
                <div>
                    <h4 class="mb-1 fw-bold">Import Standart Cost Production</h4>
                    <div class="small" style="opacity:.85;">Unggah Excel &rarr; staging per No.Bukti &rarr; kroscek &rarr; simpan final ke Standart Cost / Biaya Standart.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= base_url('production/trans/templateImportStandartCost') ?>" class="btn btn-light btn-sm px-3">
                    <i class="fa fa-download me-1"></i> Unduh Template
                </a>
                <a href="<?= base_url('production/trans/standart_cost') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fa fa-list me-1"></i> Daftar Standart Cost
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col">
        <div class="stdc-step is-done p-3">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="stdc-step-no"><i class="fa fa-check"></i></span>
                <span class="fw-semibold">1. Siapkan file</span>
            </div>
            <div class="small text-muted">Unduh template <b>history_std_cost.xls</b>, isi <b>No.Bukti</b>, <b>Tgl Berlaku</b>, Kode, dan Nilai Standard Cost, lalu simpan sebagai XLSX/XLS/CSV.</div>
        </div>
    </div>
    <div class="col">
        <div class="stdc-step p-3 <?= $adaStaging ? 'is-done' : 'is-active' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="stdc-step-no"><?= $adaStaging ? '<i class="fa fa-check"></i>' : '2' ?></span>
                <span class="fw-semibold">2. Unggah &amp; kroscek</span>
            </div>
            <div class="small text-muted">Validasi master barang, target posting (JSA / non JSA), dan periode closing.</div>
        </div>
    </div>
    <div class="col">
        <div class="stdc-step p-3 <?= $canSave ? 'is-active' : '' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="stdc-step-no">3</span>
                <span class="fw-semibold">3. Simpan final</span>
            </div>
            <div class="small text-muted">Posting ke Standart Cost / Biaya Standart (status E &rarr; F), staging otomatis dibersihkan.</div>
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
                <form id="form-import-stdcost" action="<?= base_url('production/trans/prosesImportStandartCost') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="alert alert-light border py-2 px-3 small mb-3">
                        <div class="fw-semibold mb-1"><i class="fa fa-magic text-primary me-1"></i> Otomatis dari file</div>
                        <ul class="mb-0 ps-3">
                            <li><b>No.Bukti</b> pada file dipakai langsung sebagai <b>nomor dokumen</b>. Satu No.Bukti menjadi satu dokumen header dengan detail sesuai barisnya (tidak digabung jadi satu nomor).</li>
                            <li><b>Tanggal berlaku</b> diambil dari kolom <b>Tgl Berlaku</b> pada baris dokumen tersebut.</li>
                            <li><b>Job</b> diambil dari kode pada kolom <b>No.Bukti</b>:
                                <span class="stdc-kode">PT000&hellip;</span> &rarr; PT JATIM TAMAN STEEL,
                                <span class="stdc-kode">PA0000&hellip;</span> &rarr; PLAN I,
                                <span class="stdc-kode">PB0000&hellip;</span> &rarr; PLAN II.</li>
                        </ul>
                    </div>

                    <label class="stdc-dropzone" id="stdc-dropzone" for="file_import">
                        <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv">
                        <div class="stdc-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                        <div class="stdc-file-name" id="stdc-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                        <div class="small text-muted mt-1" id="stdc-file-meta">Belum ada file dipilih</div>
                    </label>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="small text-muted">
                            <i class="fa fa-shield me-1"></i>Data hasil unggah masuk staging (sc_im.history_std_cost), belum menjadi transaksi.
                        </div>
                        <button type="submit" class="btn btn-primary px-4" id="btn-upload-stdcost" <?= $canInput ? '' : 'disabled' ?>>
                            <i class="fa fa-upload me-1"></i> Upload &amp; Kroscek
                        </button>
                    </div>
                    <?php if (!$canInput): ?>
                        <div class="alert alert-warning py-2 px-3 small mt-3 mb-0">
                            <i class="fa fa-lock me-1"></i> Role Anda tidak memiliki hak input pada menu Standart Cost.
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="accordion accordion-flush" id="stdc-petunjuk">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#stdc-petunjuk-isi" aria-expanded="false"
                                    aria-controls="stdc-petunjuk-isi">
                                <i class="fa fa-info-circle text-primary me-2"></i> Petunjuk pengisian
                            </button>
                        </h2>
                        <div id="stdc-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#stdc-petunjuk">
                            <div class="accordion-body px-0 pt-2">
                                <ol class="ps-3 mb-0 small text-muted">
                                    <li>Gunakan template standar <b>history_std_cost.xls</b> (tombol Unduh Template di atas).</li>
                                    <li>Satu baris Excel = satu item barang. Baris header boleh berada di baris mana pun pada 10 baris pertama.</li>
                                    <li><b>Kode</b> wajib diisi dan harus terdaftar pada master barang (sc_mst.mbarang).</li>
                                    <li><b>Nilai Standard Cost</b> wajib diisi, desimal memakai titik (contoh <span class="stdc-mono">13335.8984</span>).</li>
                                    <li><b>No.batch Reff</b> opsional untuk membedakan batch item yang sama.</li>
                                    <li><b>Nama Barang / Satuan / Actual Cost / Last Std Cost</b> opsional; bila kosong memakai master barang.</li>
                                    <li><b>Mata Uang</b> opsional, bila diisi harus sama dengan mata uang konfigurasi.</li>
                                    <li><b>No.Bukti</b> <b>wajib</b> diisi dan dipakai langsung sebagai <b>nomor dokumen</b> (contoh <span class="stdc-mono">HSC/2601/PT0004</span>). Satu No.Bukti = satu dokumen header; kode <span class="stdc-mono">PT</span> &rarr; PT JATIM TAMAN STEEL, <span class="stdc-mono">PA</span> &rarr; PLAN I, <span class="stdc-mono">PB</span> &rarr; PLAN II.</li>
                                    <li><b>Tgl Berlaku</b> <b>wajib</b> diisi dan menjadi tanggal aktivasi dokumen. Semua baris dengan No.Bukti yang sama harus memakai tanggal/perioda yang sama.</li>
                                    <li>Bila Kode + No.batch Reff muncul beberapa kali (data historis), sistem memakai baris dengan <b>Tgl Berlaku terbaru</b>.</li>
                                    <li>Item dengan <b>idgroup JSA</b> diposting ke <b>Biaya Standart</b>, lainnya ke <b>Standart Cost</b>.</li>
                                    <li>Transaksi pada periode yang sudah <b>tutup</b> tidak dapat diposting.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="border-top mt-2 pt-3">
                    <div class="small fw-semibold text-uppercase text-muted mb-2">Urutan kolom template</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach (array('Kode', 'No.Bukti', 'Tgl Berlaku', 'Nama Barang', 'No.batch Reff', 'Satuan', 'Actual Cost', 'Last Std Cost', 'Nilai Standard Cost', 'Mata Uang') as $i => $kolom): ?>
                            <span class="badge bg-light text-dark border"><?= ($i + 1) . '. ' . esc($kolom) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($adaStaging): ?>
                        <div class="alert alert-info py-2 px-3 small mt-3 mb-0">
                            <i class="fa fa-info-circle me-1"></i>
                            Staging aktif: <b><?= (int) $jumlahDokumen ?> dokumen</b>
                            &middot; <?= (int) $totalDetail ?> baris detail (satu dokumen per No.Bukti pada file).
                            Upload baru akan mengganti staging aktif ini.
                        </div>
                    <?php endif; ?>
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
        <div class="table-responsive" style="max-height:320px;overflow-y:auto;">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:78px;" class="text-center">Baris</th>
                        <th style="width:200px;">Kode</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importErrors as $err): ?>
                        <tr>
                            <td class="text-center text-muted"><?= ($err['row'] === '' || $err['row'] === null) ? '-' : (int) $err['row'] ?></td>
                            <td class="stdc-kode"><?= trim((string) ($err['idbarang'] ?? '')) === '' ? '<span class="text-muted">-</span>' : esc(trim((string) $err['idbarang'])) ?></td>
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
            Unggah file import untuk memulai kroscek. Tabel staging hanya menampilkan hasil unggahan pada session Anda.
        </p>
    </div>
</div>
<?php else: ?>
<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold"><i class="fa fa-table text-primary me-2"></i>Hasil Kroscek Staging</h5>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-primary rounded-pill"><?= (int) $jumlahDokumen ?> dokumen</span>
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
                    <div class="text-uppercase small text-muted">Dokumen / Baris Staging</div>
                    <div class="fs-5 fw-bold"><?= (int) $jumlahDokumen ?> <span class="text-muted" style="font-size:.8rem;">dok</span>
                        / <?= (int) ($summary['total_row'] ?? 0) ?> <span class="text-muted" style="font-size:.8rem;">baris</span></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Total Nilai Std Cost</div>
                    <div class="fs-6 fw-bold stdc-mono text-primary"><?= number_format((float) ($summary['total_newcost'] ?? 0), 4, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Target Biaya Standart (JSA)</div>
                    <div class="fs-5 fw-bold text-warning"><?= (int) ($summary['total_jsa'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Target Standart Cost</div>
                    <div class="fs-5 fw-bold text-success"><?= (int) ($summary['total_non_jsa'] ?? 0) ?></div>
                </div>
            </div>
        </div>

        <div class="mb-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small fw-semibold text-uppercase text-muted">
                <i class="fa fa-file-text-o me-1"></i>Dokumen Staging &mdash; klik No.Bukti untuk melihat detail
            </div>
            <div class="small text-muted"><?= (int) $jumlahDokumen ?> dokumen &middot; <?= (int) $totalDetail ?> baris</div>
        </div>
        <div class="table-responsive border rounded-3" style="max-height:560px;overflow-y:auto;">
            <table class="table table-sm table-hover align-middle mb-0" id="tStdCostImport" style="width:100%;">
                <thead class="table-light" style="position:sticky;top:0;z-index:2;">
                    <tr>
                        <th style="width:48px;" class="text-center">No</th>
                        <th style="min-width:200px;">No.Bukti (Docno)</th>
                        <th style="min-width:110px;">Tgl Berlaku</th>
                        <th style="min-width:170px;">Job</th>
                        <th style="width:96px;" class="text-center">Detail</th>
                        <th style="min-width:150px;" class="text-end">Total Nilai Std Cost</th>
                        <th style="min-width:170px;" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $dokNo = 0; foreach ($docs as $doc): $dokNo++; ?>
                        <?php
                        $docDocno   = trim((string) ($doc['docno'] ?? ''));
                        $docDate    = trim((string) ($doc['activedate'] ?? ''));
                        $docDateFmt = $docDate === '' ? '-' : date('d-m-Y', strtotime($docDate));
                        $docJob     = trim((string) ($doc['nmbranch'] ?? ''));
                        $docRows    = isset($doc['details']) && is_array($doc['details']) ? $doc['details'] : array();
                        $docDetail  = (int) ($doc['detail_count'] ?? count($docRows));
                        $docTotal   = (float) ($doc['total_newcost'] ?? 0);
                        $docJsa     = (int) ($doc['total_jsa'] ?? 0);

                        if (!empty($doc['sudah_ada'])) {
                            $stTxt = 'SUDAH ADA (DILEWATI)';
                            $stCls = 'bg-warning text-dark';
                            $stIco = 'fa-copy';
                        } elseif ($docDetail === 0) {
                            $stTxt = 'TANPA DETAIL';
                            $stCls = 'bg-danger';
                            $stIco = 'fa-exclamation-triangle';
                        } else {
                            $stTxt = 'SIAP';
                            $stCls = 'bg-success';
                            $stIco = 'fa-check';
                        }
                        ?>
                        <tr>
                            <td class="text-center text-muted"><?= $dokNo ?></td>
                            <td>
                                <a class="stdc-doc-toggle" data-bs-toggle="collapse" href="#stdc-detail-<?= $dokNo ?>"
                                   role="button" aria-expanded="false" aria-controls="stdc-detail-<?= $dokNo ?>">
                                    <i class="fa fa-caret-right me-1 text-primary"></i><?= esc($docDocno) ?>
                                </a>
                            </td>
                            <td class="small"><?= esc($docDateFmt) ?></td>
                            <td class="small"><?= esc($docJob !== '' ? $docJob : '-') ?></td>
                            <td class="text-center"><span class="badge bg-primary rounded-pill"><?= $docDetail ?></span></td>
                            <td class="text-end stdc-mono"><?= number_format($docTotal, 4, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge <?= $stCls ?> rounded-pill"><i class="fa <?= $stIco ?> me-1"></i><?= $stTxt ?></span>
                            </td>
                        </tr>

                        <tr class="collapse" id="stdc-detail-<?= $dokNo ?>">
                            <td colspan="7" class="p-0 stdc-detail-wrap">
                                <div class="p-3">
                                    <div class="table-responsive bg-white border rounded-3">
                                        <table class="table table-sm mb-0 stdc-dtl-table">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width:44px;" class="text-center">#</th>
                                                    <th style="min-width:150px;">Kode</th>
                                                    <th style="min-width:240px;">Nama Barang</th>
                                                    <th style="min-width:110px;">No. Batch</th>
                                                    <th style="width:74px;" class="text-center">Satuan</th>
                                                    <th style="min-width:120px;" class="text-end">Actual Cost</th>
                                                    <th style="min-width:120px;" class="text-end">Last Std Cost</th>
                                                    <th style="min-width:120px;" class="text-end">Nilai Std Cost</th>
                                                    <th style="min-width:160px;" class="text-center">Tujuan Posting</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $ln = 0; $sumDtl = 0.0; ?>
                                                <?php foreach ($docRows as $dtl): $ln++; ?>
                                                    <?php
                                                    $dtlTarget = (string) ($dtl['target'] ?? 'STANDART_COST');
                                                    $dtlJsa    = $dtlTarget === 'BIAYA_STANDART';
                                                    $dtlCost   = (float) ($dtl['newcost'] ?? 0);
                                                    $sumDtl   += $dtlCost;
                                                    ?>
                                                    <tr>
                                                        <td class="text-center text-muted"><?= $ln ?></td>
                                                        <td class="stdc-kode"><?= esc(trim((string) ($dtl['idbarang'] ?? ''))) ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['nmbarang'] ?? ''))) ?></td>
                                                        <td class="small"><?= trim((string) ($dtl['batch_reff'] ?? '')) === '' ? '<span class="text-muted">-</span>' : esc(trim((string) $dtl['batch_reff'])) ?></td>
                                                        <td class="small text-center"><?= esc(trim((string) ($dtl['unit'] ?? ''))) ?></td>
                                                        <td class="text-end stdc-mono"><?= number_format((float) ($dtl['actualcost'] ?? 0), 4, ',', '.') ?></td>
                                                        <td class="text-end stdc-mono"><?= number_format((float) ($dtl['lastcost'] ?? 0), 4, ',', '.') ?></td>
                                                        <td class="text-end stdc-mono fw-semibold"><?= number_format($dtlCost, 4, ',', '.') ?></td>
                                                        <td class="text-center">
                                                            <?php if ($dtlJsa): ?>
                                                                <span class="badge bg-warning text-dark rounded-pill"><i class="fa fa-briefcase me-1"></i>BIAYA STANDART</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-success rounded-pill"><i class="fa fa-cube me-1"></i>STANDART COST</span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <?php if (empty($docRows)): ?>
                                                    <tr>
                                                        <td colspan="9" class="text-center text-muted small py-3">Tidak ada baris detail pada dokumen ini.</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-light">
                                                    <th colspan="7" class="text-end small">
                                                        Subtotal <?= $docDetail ?> baris
                                                        (<?= $docJsa ?> JSA / <?= max(0, $docDetail - $docJsa) ?> non JSA) &middot;
                                                        <?= esc($docDocno) ?>
                                                    </th>
                                                    <th class="text-end stdc-mono fw-semibold"><?= number_format($sumDtl, 4, ',', '.') ?></th>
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
                        <th colspan="4" class="text-end">TOTAL <?= (int) $jumlahDokumen ?> DOKUMEN</th>
                        <th class="text-center"><?= (int) $totalDetail ?></th>
                        <th class="text-end stdc-mono"><?= number_format((float) ($summary['total_newcost'] ?? 0), 4, ',', '.') ?></th>
                        <th></th>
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
                    Semua baris valid. Simpan final memposting satu dokumen per No.Bukti ke Standart Cost / Biaya Standart;
                    dokumen yang nomornya sudah ada dilewati, lalu staging dibersihkan.
                <?php else: ?>
                    <i class="fa fa-exclamation-circle text-warning me-1"></i>
                    Simpan final nonaktif selama masih ada temuan pada staging di atas.
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="<?= base_url('production/trans/cancelImportStandartCost') ?>" method="post" id="form-cancel-import-stdcost" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger" id="btn-cancel-import-stdcost">
                        <i class="fa fa-trash me-1"></i> Batalkan Import
                    </button>
                </form>
                <form action="<?= base_url('production/trans/simpanFinalImportStandartCost') ?>" method="post" id="form-simpan-final-stdcost" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success px-4" id="btn-simpan-final-stdcost" <?= ($canSave && $canInput) ? '' : 'disabled' ?>>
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
    var dropzone   = document.getElementById('stdc-dropzone');
    var fileName   = document.getElementById('stdc-file-name');
    var fileMeta   = document.getElementById('stdc-file-meta');
    var uploadForm = document.getElementById('form-import-stdcost');
    var btnUpload  = document.getElementById('btn-upload-stdcost');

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
                btnUpload.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Memproses...';
            }
        });
    }

    var formFinal = document.getElementById('form-simpan-final-stdcost');
    if (formFinal) {
        formFinal.addEventListener('submit', function (e) {
            var msg = 'Simpan final akan memposting staging ke Standart Cost / Biaya Standart dan membersihkan staging import.';
            if (window.Swal) {
                e.preventDefault();
                Swal.fire({
                    icon: 'question',
                    title: 'Simpan Final?',
                    text: msg,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Simpan',
                    cancelButtonText: 'Batal'
                }).then(function (res) {
                    if (res.isConfirmed) {
                        var btn = document.getElementById('btn-simpan-final-stdcost');
                        if (btn) {
                            btn.disabled = true;
                            btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Memproses...';
                        }
                        formFinal.submit();
                    }
                });
            } else if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    }

    var formCancel = document.getElementById('form-cancel-import-stdcost');
    if (formCancel) {
        formCancel.addEventListener('submit', function (e) {
            var msg = 'Batalkan import akan menghapus seluruh staging hasil unggahan ini.';
            if (window.Swal) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Batalkan Import?',
                    text: msg,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus Staging',
                    cancelButtonText: 'Tidak'
                }).then(function (res) {
                    if (res.isConfirmed) {
                        formCancel.submit();
                    }
                });
            } else if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    }
});
</script>

