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
    .bomimp-hero { background: linear-gradient(135deg,#0f5132 0%,#198754 55%,#48c78e 100%); color:#fff; border-radius:1rem; }
    .bomimp-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .bomimp-hero .btn-light { font-weight:600; }
    .bomimp-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; transition:box-shadow .15s ease,border-color .15s ease; }
    .bomimp-step .bomimp-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#e7f1ff; color:#0d6efd; flex:0 0 auto; }
    .bomimp-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .bomimp-step.is-done .bomimp-step-no { background:#198754; color:#fff; }
    .bomimp-step.is-active { border-color:#198754; box-shadow:0 0 0 .2rem rgba(25,135,84,.12); }
    .bomimp-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.3rem 1rem; text-align:center; cursor:pointer; background:#fbfdff; transition:border-color .15s ease,background .15s ease; }
    .bomimp-dropzone:hover, .bomimp-dropzone.is-drag { border-color:#198754; background:#f2fbf5; }
    .bomimp-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .bomimp-drop-ico { font-size:28px; color:#198754; }
    .bomimp-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .bomimp-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    .bomimp-kode { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.82rem; }
    #tBomImport thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    #tBomImport tbody td { vertical-align:middle; font-size:.86rem; }
    .bomimp-doc-toggle { text-decoration:none; font-weight:600; }
    .bomimp-doc-toggle .fa { transition:transform .15s ease; }
    .bomimp-doc-toggle[aria-expanded="true"] .fa { transform:rotate(90deg); }
    .bomimp-detail-wrap { background:#f8fafc; }
    #tBomImport tr.collapse:not(.show) { display:none; }
    .bomimp-dtl-table thead th { font-size:.66rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
</style>


<div class="row">
    <div class="col-12">
        <div class="bomimp-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bomimp-hero-ico"><i class="fa fa-sitemap"></i></div>
                <div>
                    <h4 class="mb-1 fw-bold">Import BOM Production</h4>
                    <div class="small" style="opacity:.85;">Unggah Excel &rarr; staging per No.Bukti &rarr; kroscek material / cost / wip &rarr; simpan final ke BOM.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= base_url('production/trans/templateImportBom') ?>" class="btn btn-light btn-sm px-3">
                    <i class="fa fa-download me-1"></i> Unduh Template
                </a>
                <a href="<?= base_url('production/trans/bom') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fa fa-list me-1"></i> Daftar BOM
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col">
        <div class="bomimp-step is-done p-3">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="bomimp-step-no"><i class="fa fa-check"></i></span>
                <span class="fw-semibold">1. Siapkan file</span>
            </div>
            <div class="small text-muted">Unduh template <b>template_import_bom_prd.xlsx</b>, isi <b>No.Bukti</b>, <b>Tanggal</b>, barang jadi, dan baris material / cost / wip, lalu simpan sebagai XLSX/XLS/CSV.</div>
        </div>
    </div>
    <div class="col">
        <div class="bomimp-step p-3 <?= $adaStaging ? 'is-done' : 'is-active' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="bomimp-step-no"><?= $adaStaging ? '<i class="fa fa-check"></i>' : '2' ?></span>
                <span class="fw-semibold">2. Unggah &amp; kroscek</span>
            </div>
            <div class="small text-muted">Validasi cabang, barang jadi, master barang, satuan, dan nilai standart cost tiap baris.</div>
        </div>
    </div>
    <div class="col">
        <div class="bomimp-step p-3 <?= $canSave ? 'is-active' : '' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="bomimp-step-no">3</span>
                <span class="fw-semibold">3. Simpan final</span>
            </div>
            <div class="small text-muted">Posting draft BOM (status E &rarr; F) ke transaksi BOM, staging otomatis dibersihkan.</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0 fw-semibold"><i class="fa fa-cloud-upload text-success me-2"></i>Unggah File Import</h5>
                    <span class="badge bg-light text-dark border">XLSX &middot; XLS &middot; CSV &middot; maks 10 MB</span>
                </div>
            </div>
            <div class="card-body">
                <form id="form-import-bom" action="<?= base_url('production/trans/prosesImportBom') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="alert alert-light border py-2 px-3 small mb-3">
                        <div class="fw-semibold mb-1"><i class="fa fa-magic text-success me-1"></i> Otomatis dari file</div>
                        <ul class="mb-0 ps-3">
                            <li><b>No.Bukti</b> pada file dipakai sebagai <b>nomor dokumen</b>. Satu No.Bukti menjadi satu dokumen header dengan detail sesuai barisnya.</li>
                            <li><b>Cabang</b> diambil dari kolom Cabang (boleh kode <span class="bomimp-kode">PT</span> / <span class="bomimp-kode">PA</span> / <span class="bomimp-kode">PB</span> atau nama cabang).</li>
                            <li><b>Jenis baris</b> menentukan target: <span class="badge bg-success">MATERIAL</span>, <span class="badge bg-primary">COST</span>, <span class="badge bg-warning text-dark">WIP</span>.</li>
                            <li>Baris <b>COST / WIP</b> boleh tanpa kode barang (cukup nama barang); nilai diambil dari kolom Standart Cost.</li>
                        </ul>
                    </div>

                    <label class="bomimp-dropzone" id="bomimp-dropzone" for="file_import">
                        <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv">
                        <div class="bomimp-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                        <div class="bomimp-file-name" id="bomimp-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                        <div class="small text-muted mt-1" id="bomimp-file-meta">Belum ada file dipilih</div>
                    </label>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="small text-muted">
                            <i class="fa fa-shield me-1"></i>Data hasil unggah masuk penampungan sementara (staging), belum menjadi transaksi.
                        </div>
                        <button type="submit" class="btn btn-success px-4" id="btn-upload-bom" <?= $canInput ? '' : 'disabled' ?>>
                            <i class="fa fa-upload me-1"></i> Upload &amp; Kroscek
                        </button>
                    </div>
                    <?php if (!$canInput): ?>
                        <div class="alert alert-warning py-2 px-3 small mt-3 mb-0">
                            <i class="fa fa-lock me-1"></i> Role Anda tidak memiliki hak input pada menu BOM.
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h6 class="fw-semibold mb-2"><i class="fa fa-info-circle text-success me-2"></i>Petunjuk pengisian</h6>
                <ol class="ps-3 mb-0 small text-muted">
                    <li>Gunakan template standar <b>template_import_bom_prd.xlsx</b> (tombol Unduh Template di atas).</li>
                    <li>Satu baris Excel = satu baris detail. Baris header boleh berada di baris mana pun pada 10 baris pertama.</li>
                    <li><b>No.Bukti</b> wajib; semua baris dengan No.Bukti sama digabung menjadi satu dokumen BOM.</li>
                    <li><b>No.Bukti</b> yang sudah terdaftar pada transaksi BOM tetap boleh diimport &mdash; sistem otomatis memberi nomor baru saat simpan final (mis. <span class="bomimp-kode">BOM/2612/PT0001</span> &rarr; <span class="bomimp-kode">BOM/2612/PT0002</span>).</li>
                    <li><b>Tanggal</b> wajib dan harus konsisten pada satu No.Bukti.</li>
                    <li><b>IDBARANG jadi</b> wajib terdaftar pada master barang.</li>
                    <li><b>Jenis</b> baris: <span class="bomimp-kode">MATERIAL</span> (bahan), <span class="bomimp-kode">COST</span> (biaya), <span class="bomimp-kode">WIP</span> (proses).</li>
                    <li>Baris MATERIAL wajib memiliki <b>IDBARANG</b>; COST / WIP cukup <b>Nama Barang</b>.</li>
                    <li><b>QTY</b> dan <b>Satuan</b> diambil dari file; bila satuan kosong memakai satuan master barang.</li>
                    <li><b>STANDART COST</b> boleh muncul pada lebih dari satu kolom (kolom berikutnya dipakai bila yang sebelumnya kosong).</li>
                </ol>
                <div class="border-top mt-3 pt-3">
                    <div class="small fw-semibold text-uppercase text-muted mb-2">Urutan kolom template</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach (array('Cabang', 'No.Bukti', 'Tanggal', 'IDBarang Jadi', 'Keterangan', 'Build For', 'Minimum Qty', 'Satuan', 'IDBarang', 'Nama Barang', 'Jenis', 'Qty', 'Satuan Detail', 'Standart Cost', 'Standart Cost') as $i => $kolom): ?>
                            <span class="badge bg-light text-dark border"><?= ($i + 1) . '. ' . esc($kolom) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($adaStaging): ?>
                        <div class="alert alert-info py-2 px-3 small mt-3 mb-0">
                            <i class="fa fa-info-circle me-1"></i>
                            Staging aktif: <b><?= (int) $jumlahDokumen ?> dokumen</b>
                            &middot; <?= (int) $totalDetail ?> baris detail.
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
                        <th style="width:210px;">Dokumen</th>
                        <th style="width:180px;">Kode</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importErrors as $err): ?>
                        <tr>
                            <td class="text-center text-muted"><?= ($err['row'] === '' || $err['row'] === null) ? '-' : (int) $err['row'] ?></td>
                            <td class="small"><?= trim((string) ($err['docno'] ?? '')) === '' ? '<span class="text-muted">-</span>' : esc(trim((string) $err['docno'])) ?></td>
                            <td class="bomimp-kode"><?= trim((string) ($err['idbarang'] ?? '')) === '' ? '<span class="text-muted">-</span>' : esc(trim((string) $err['idbarang'])) ?></td>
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
            Unggah file import untuk memulai kroscek. Tabel staging menampilkan hasil unggahan sebelum diposting menjadi transaksi BOM.
        </p>
    </div>
</div>
<?php else: ?>

<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white border-0 pt-3 pb-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0 fw-semibold"><i class="fa fa-table text-success me-2"></i>Hasil Kroscek Staging</h5>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-success rounded-pill"><?= (int) $jumlahDokumen ?> dokumen</span>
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
                    <div class="text-uppercase small text-muted">Total Material</div>
                    <div class="fs-6 fw-bold bomimp-mono text-success"><?= number_format((float) ($summary['total_material'] ?? 0), 2, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Total Cost / WIP</div>
                    <div class="fs-6 fw-bold bomimp-mono">
                        <?= number_format((float) ($summary['total_cost'] ?? 0), 2, ',', '.') ?>
                        <span class="text-muted" style="font-size:.8rem;">/ <?= number_format((float) ($summary['total_wip'] ?? 0), 2, ',', '.') ?></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="text-uppercase small text-muted">Total Harga BOM</div>
                    <div class="fs-6 fw-bold bomimp-mono text-primary"><?= number_format((float) ($summary['total_price'] ?? 0), 2, ',', '.') ?></div>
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
            <table class="table table-sm table-hover align-middle mb-0" id="tBomImport" style="width:100%;">
                <thead class="table-light" style="position:sticky;top:0;z-index:2;">
                    <tr>
                        <th style="width:48px;" class="text-center">No</th>
                        <th style="min-width:190px;">No.Bukti (Docno)</th>
                        <th style="min-width:104px;">Tanggal</th>
                        <th style="min-width:210px;">Barang Jadi</th>
                        <th style="width:86px;" class="text-center">Detail</th>
                        <th style="min-width:130px;" class="text-end">Ttl Material</th>
                        <th style="min-width:120px;" class="text-end">Ttl Cost</th>
                        <th style="min-width:120px;" class="text-end">Ttl WIP</th>
                        <th style="min-width:130px;" class="text-end">Ttl Harga</th>
                        <th style="min-width:130px;" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $dokNo = 0; foreach ($docs as $doc): $dokNo++; ?>
                        <?php
                        $docDocno    = trim((string) ($doc['docno'] ?? ''));
                        $docRows     = isset($doc['details']) && is_array($doc['details']) ? $doc['details'] : array();
                        $docDetail   = count($docRows);
                        $docDateRaw  = trim((string) ($doc['docdate'] ?? ''));
                        $docDateTs   = $docDateRaw === '' ? false : strtotime($docDateRaw);
                        $docDateFmt  = $docDateTs === false ? '-' : date('d-m-Y', $docDateTs);
                        $docJadi     = trim((string) ($doc['idbarang_jadi'] ?? ''));
                        $docJadiNama = trim((string) ($doc['nmbarang_jadi'] ?? ''));
                        $docMaterial = (float) ($doc['ttlmaterial'] ?? 0);
                        $docCost     = (float) ($doc['ttlcost'] ?? 0);
                        $docWip      = (float) ($doc['ttlwip'] ?? 0);
                        $docPrice    = (float) ($doc['ttlprice'] ?? 0);
                        $docStatus   = strtoupper(trim((string) ($doc['status'] ?? 'E')));
                        $docRenumber = !empty($doc['renumber']);
                        $stCls       = $docDetail > 0 && $docJadi !== '' ? 'bg-success' : 'bg-warning text-dark';
                        $stIco       = $docDetail > 0 && $docJadi !== '' ? 'fa-check-circle' : 'fa-exclamation-triangle';
                        $stTxt       = $docDetail > 0 && $docJadi !== '' ? 'SIAP' : 'CEK DATA';
                        ?>
                        <tr>
                            <td class="text-center text-muted"><?= $dokNo ?></td>
                            <td>
                                <a class="bomimp-doc-toggle" data-bs-toggle="collapse" href="#bomimp-detail-<?= $dokNo ?>"
                                   role="button" aria-expanded="false" aria-controls="bomimp-detail-<?= $dokNo ?>">
                                    <i class="fa fa-caret-right me-1 text-success"></i><?= esc($docDocno) ?>
                                </a>
                                <?php if ($docStatus !== '' && $docStatus !== 'E'): ?>
                                    <span class="badge bg-secondary ms-1"><?= esc($docStatus) ?></span>
                                <?php endif; ?>
                                <?php if ($docRenumber): ?>
                                    <span class="badge bg-info text-dark ms-1"
                                          title="No.Bukti sudah ada pada transaksi BOM; sistem akan memberi nomor baru saat simpan final.">
                                        <i class="fa fa-refresh me-1"></i>Nomor Baru
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= esc($docDateFmt) ?></td>
                            <td class="small">
                                <?php if ($docJadi === ''): ?>
                                    <span class="text-danger"><i class="fa fa-exclamation-triangle me-1"></i>belum diisi</span>
                                <?php else: ?>
                                    <span class="bomimp-kode"><?= esc($docJadi) ?></span>
                                    <div class="text-muted"><?= esc($docJadiNama !== '' ? $docJadiNama : '-') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><span class="badge bg-primary rounded-pill"><?= (int) $docDetail ?></span></td>
                            <td class="text-end bomimp-mono"><?= number_format($docMaterial, 2, ',', '.') ?></td>
                            <td class="text-end bomimp-mono"><?= number_format($docCost, 2, ',', '.') ?></td>
                            <td class="text-end bomimp-mono"><?= number_format($docWip, 2, ',', '.') ?></td>
                            <td class="text-end bomimp-mono fw-semibold"><?= number_format($docPrice, 2, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge <?= $stCls ?> rounded-pill"><i class="fa <?= $stIco ?> me-1"></i><?= $stTxt ?></span>
                            </td>
                        </tr>


                        <tr class="collapse" id="bomimp-detail-<?= $dokNo ?>">
                            <td colspan="10" class="p-0 bomimp-detail-wrap">
                                <div class="p-3">
                                    <div class="table-responsive bg-white border rounded-3">
                                        <table class="table table-sm mb-0 bomimp-dtl-table">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width:44px;" class="text-center">#</th>
                                                    <th style="width:104px;">Jenis</th>
                                                    <th style="min-width:150px;">Kode</th>
                                                    <th style="min-width:230px;">Nama Barang</th>
                                                    <th style="min-width:180px;">Keterangan</th>
                                                    <th style="width:90px;" class="text-end">Qty</th>
                                                    <th style="width:74px;" class="text-center">Satuan</th>
                                                    <th style="min-width:120px;" class="text-end">Std Cost</th>
                                                    <th style="min-width:130px;" class="text-end">Total Cost</th>
                                                    <th style="min-width:130px;" class="text-end">Nilai BOM</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $ln = 0; $sumDtl = 0.0; ?>
                                                <?php foreach ($docRows as $dtl): $ln++; ?>
                                                    <?php
                                                    $dtlJenis = strtoupper(trim((string) ($dtl['doctype_detail'] ?? '')));
                                                    $dtlCost  = (float) ($dtl['newcost'] ?? 0);
                                                    $sumDtl  += $dtlCost;

                                                    if ($dtlJenis === 'MATERIAL') {
                                                        $jenisCls = 'bg-success';
                                                    } elseif ($dtlJenis === 'WIP') {
                                                        $jenisCls = 'bg-warning text-dark';
                                                    } else {
                                                        $jenisCls = 'bg-primary';
                                                    }
                                                    ?>
                                                    <tr>
                                                        <td class="text-center text-muted"><?= $ln ?></td>
                                                        <td class="text-center"><span class="badge <?= $jenisCls ?>"><?= esc($dtlJenis !== '' ? $dtlJenis : '-') ?></span></td>
                                                        <td class="bomimp-kode"><?= trim((string) ($dtl['idbarang'] ?? '')) === '' ? '<span class="text-muted">-</span>' : esc(trim((string) $dtl['idbarang'])) ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['nmbarang'] ?? ''))) ?></td>
                                                        <td class="small"><?= trim((string) ($dtl['description'] ?? '')) === '' ? '<span class="text-muted">-</span>' : esc(trim((string) $dtl['description'])) ?></td>
                                                        <td class="text-end bomimp-mono"><?= number_format((float) ($dtl['qty'] ?? 0), 4, ',', '.') ?></td>
                                                        <td class="small text-center"><?= esc(trim((string) ($dtl['unit'] ?? ''))) ?></td>
                                                        <td class="text-end bomimp-mono"><?= number_format((float) ($dtl['standartcost'] ?? 0), 4, ',', '.') ?></td>
                                                        <td class="text-end bomimp-mono"><?= number_format((float) ($dtl['totalcost'] ?? 0), 2, ',', '.') ?></td>
                                                        <td class="text-end bomimp-mono fw-semibold"><?= number_format($dtlCost, 2, ',', '.') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <?php if (empty($docRows)): ?>
                                                    <tr>
                                                        <td colspan="10" class="text-center text-muted small py-3">Tidak ada baris detail pada dokumen ini.</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>

                                            <tfoot>
                                                <tr class="table-light">
                                                    <th colspan="9" class="text-end small">
                                                        Subtotal <?= (int) $docDetail ?> baris &middot; <?= esc($docDocno) ?>
                                                    </th>
                                                    <th class="text-end bomimp-mono fw-semibold"><?= number_format($sumDtl, 2, ',', '.') ?></th>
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
                        <th class="text-end bomimp-mono"><?= number_format((float) ($summary['total_material'] ?? 0), 2, ',', '.') ?></th>
                        <th class="text-end bomimp-mono"><?= number_format((float) ($summary['total_cost'] ?? 0), 2, ',', '.') ?></th>
                        <th class="text-end bomimp-mono"><?= number_format((float) ($summary['total_wip'] ?? 0), 2, ',', '.') ?></th>
                        <th class="text-end bomimp-mono"><?= number_format((float) ($summary['total_price'] ?? 0), 2, ',', '.') ?></th>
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
                    Semua baris valid. Simpan final memposting satu dokumen BOM per No.Bukti (status E &rarr; F),
                    lalu staging dibersihkan. No.Bukti yang sudah terdaftar pada transaksi BOM otomatis
                    mendapat nomor baru dari sistem (badge <span class="badge bg-info text-dark">Nomor Baru</span>).
                <?php else: ?>
                    <i class="fa fa-exclamation-circle text-warning me-1"></i>
                    Simpan final nonaktif selama masih ada temuan pada staging di atas.
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="<?= base_url('production/trans/cancelImportBom') ?>" method="post" id="form-cancel-import-bom" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger" id="btn-cancel-import-bom">
                        <i class="fa fa-trash me-1"></i> Batalkan Import
                    </button>
                </form>
                <form action="<?= base_url('production/trans/simpanFinalImportBom') ?>" method="post" id="form-simpan-final-bom" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success px-4" id="btn-simpan-final-bom" <?= ($canSave && $canInput) ? '' : 'disabled' ?>>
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
    var dropzone   = document.getElementById('bomimp-dropzone');
    var fileName   = document.getElementById('bomimp-file-name');
    var fileMeta   = document.getElementById('bomimp-file-meta');
    var uploadForm = document.getElementById('form-import-bom');
    var btnUpload  = document.getElementById('btn-upload-bom');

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

    var formFinal = document.getElementById('form-simpan-final-bom');
    if (formFinal) {
        formFinal.addEventListener('submit', function (e) {
            var msg = 'Simpan final akan memposting staging menjadi dokumen BOM (status E ke F) dan membersihkan staging import.';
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
                        var btn = document.getElementById('btn-simpan-final-bom');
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

    var formCancel = document.getElementById('form-cancel-import-bom');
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
