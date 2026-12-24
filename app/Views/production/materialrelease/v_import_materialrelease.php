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

<?php echo isset($message) ? $message : '';?>

<?php
$importErrors  = isset($importErrors) && is_array($importErrors) ? $importErrors : array();
$importSkipped = isset($importSkipped) && is_array($importSkipped) ? $importSkipped : array();
$docs          = isset($docs) && is_array($docs) ? $docs : array();
$canSave       = !empty($canSave);
$adaStaging    = !empty($docs);
$jumlahError   = count($importErrors);
$stagingReady  = isset($stagingReady) ? (bool) $stagingReady : false;
$templateFile  = isset($templateFile) ? (string) $templateFile : 'template_import_materialrelease.xlsx';
?>

<style>
    .mrlimp-hero { background: linear-gradient(135deg,#0b5ed7 0%,#3d8bfd 60%,#7cb2ff 100%); color:#fff; border-radius:1rem; }
    .mrlimp-hero-ico { width:56px; height:56px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:24px; flex:0 0 auto; }
    .mrlimp-hero .btn-light { font-weight:600; }
    .mrlimp-step { border:1px solid #e9ecef; border-radius:.9rem; background:#fff; height:100%; transition:box-shadow .15s ease,border-color .15s ease; }
    .mrlimp-step .mrlimp-step-no { width:32px; height:32px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; background:#e7f1ff; color:#0d6efd; flex:0 0 auto; }
    .mrlimp-step.is-done { border-color:#cfe9d8; background:#f7fcf9; }
    .mrlimp-step.is-done .mrlimp-step-no { background:#198754; color:#fff; }
    .mrlimp-step.is-active { border-color:#0d6efd; box-shadow:0 0 0 .2rem rgba(13,110,253,.12); }
    .mrlimp-dropzone { display:block; margin-bottom:0; border:2px dashed #cbd5e1; border-radius:1rem; padding:1.5rem 1rem; text-align:center; cursor:pointer; background:#fbfdff; transition:border-color .15s ease,background .15s ease; }
    .mrlimp-dropzone:hover, .mrlimp-dropzone.is-drag { border-color:#0d6efd; background:#f0f7ff; }
    .mrlimp-dropzone.has-file { border-color:#198754; background:#f2fbf5; border-style:solid; }
    .mrlimp-drop-ico { font-size:28px; color:#0d6efd; }
    .mrlimp-dropzone.has-file .mrlimp-drop-ico { color:#198754; }
    .mrlimp-file-name { font-weight:600; color:#0f172a; word-break:break-all; }
    .mrlimp-mono { font-variant-numeric:tabular-nums; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    #tableImportMrl thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
    #tableImportMrl tbody td { vertical-align:middle; }
    .mrlimp-doc-toggle { text-decoration:none; font-weight:600; }
    .mrlimp-doc-toggle .fa { transition:transform .15s ease; }
    .mrlimp-doc-toggle[aria-expanded="true"] .fa { transform:rotate(90deg); }
    .mrlimp-detail-wrap { background:#f8fafc; }
    #tableImportMrl tr.collapsing { display:table-row; }
    #tableImportMrl tr.collapse:not(.show) { display:none; }
    .mrlimp-kode { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.82rem; }
</style>

<div class="row">
    <div class="col-12">
        <div class="mrlimp-hero p-4 mb-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="mrlimp-hero-ico"><i class="fa fa-file-excel-o"></i></div>
                <div>
                    <h4 class="mb-1 fw-bold">Import Material Release</h4>
                    <div class="small" style="opacity:.85;">Unggah Excel &rarr; staging &rarr; kroscek &rarr; simpan final ke transaksi Material Release.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?= base_url('production/trans/templateImportMaterialRelease') ?>" class="btn btn-light btn-sm px-3">
                    <i class="fa fa-download me-1"></i> Unduh Template
                </a>
                <span class="badge bg-light text-dark border mrlimp-mono d-none d-lg-inline"><?= esc($templateFile) ?></span>
                <a href="<?= base_url('production/trans/materialrelease') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fa fa-list me-1"></i> Daftar Material Release
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (!$stagingReady): ?>
<div class="alert alert-warning d-flex align-items-start gap-2">
    <i class="fa fa-exclamation-triangle mt-1"></i>
    <div>
        <div class="fw-semibold">Tabel staging import belum tersedia.</div>
        <div class="small">
            Jalankan script <code>DatabaseChanges/PRODUCTION/materialrelease_patch_import01.sql</code>
            terlebih dahulu. Setelah tabel staging tersedia, unggah file import dapat dilakukan.
        </div>
    </div>
</div>
<?php endif; ?>

$stagingReady  = isset($stagingReady) ? (bool) $stagingReady : false;
$templateFile  = isset($templateFile) ? (string) $templateFile : 'template_import_materialrelease.xlsx';
?>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col">
        <div class="mrlimp-step is-done p-3">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="mrlimp-step-no"><i class="fa fa-check"></i></span>
                <span class="fw-semibold">1. Siapkan file</span>
            </div>
            <div class='small text-muted'>Unduh template XLSX. Header merah wajib diisi; header hijau boleh dikosongkan. Simpan kembali sebagai XLSX/XLS/CSV.</div>
        </div>
    </div>
    <div class="col">
        <div class="mrlimp-step p-3 <?= $adaStaging ? 'is-done' : 'is-active' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="mrlimp-step-no"><?= $adaStaging ? '<i class="fa fa-check"></i>' : '2' ?></span>
                <span class="fw-semibold">2. Unggah &amp; kroscek</span>
            </div>
            <div class="small text-muted">Validasi WO / BOM / barang jadi / build for, master barang &amp; satuan, stok gudang + batch + tanggal, HPP, dan periode tutup.</div>
        </div>
    </div>
    <div class="col">
        <div class="mrlimp-step p-3 <?= $canSave ? 'is-active' : '' ?>">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="mrlimp-step-no">3</span>
                <span class="fw-semibold">3. Simpan final</span>
            </div>
            <div class="small text-muted">Draft Material Release dibentuk lalu diposting (WOISSU) beserta transaksi persediaan &amp; jurnal, staging dibersihkan.</div>
        </div>
    </div>
</div>


<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0 fw-semibold"><i class="fa fa-cloud-upload text-primary me-2"></i>Unggah File Import</h5>
                    <span class='badge bg-light text-dark border'>XLSX (disarankan) &middot; XLS &middot; CSV &middot; maks 10 MB</span>
                </div>
            </div>
            <div class="card-body">
                <form id="form-import-mrl" action="<?= base_url('production/trans/prosesImportMaterialRelease') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <label class="mrlimp-dropzone" id="mrlimp-dropzone" for="file_import">
                        <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls,.csv" <?= $stagingReady ? '' : 'disabled' ?>>
                        <div class="mrlimp-drop-ico mb-2"><i class="fa fa-cloud-upload"></i></div>
                        <div class="mrlimp-file-name" id="mrlimp-file-name">Tarik &amp; lepas file di sini, atau klik untuk memilih</div>
                        <div class="small text-muted mt-1" id="mrlimp-file-meta">Belum ada file dipilih</div>
                    </label>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="small text-muted">
                            <i class="fa fa-shield me-1"></i>Data hasil unggah hanya masuk staging, belum menjadi transaksi.
                        </div>
                        <button type="submit" class="btn btn-primary px-4" id="btn-upload-mrl" <?= $stagingReady ? '' : 'disabled' ?>>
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
                <div class="accordion accordion-flush" id="mrlimp-petunjuk">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed px-0 fw-semibold bg-white" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#mrlimp-petunjuk-isi" aria-expanded="false"
                                    aria-controls="mrlimp-petunjuk-isi">
                                <i class="fa fa-info-circle text-primary me-2"></i> Petunjuk pengisian
                            </button>
                        </h2>
                        <div id="mrlimp-petunjuk-isi" class="accordion-collapse collapse" data-bs-parent="#mrlimp-petunjuk">
                            <div class="accordion-body px-0 pt-2">
                                <ol class="ps-3 mb-0 small text-muted">
                                    <li>Satu baris Excel = satu baris bahan pada dokumen Material Release.</li>
                                    <li><b>Header merah</b> pada template wajib diisi; <b>header hijau</b> boleh dikosongkan. Jangan mengubah nama header.</li>
                                    <li>NO.BUKTI boleh dikosongkan &rarr; nomor dibuat otomatis (PMR/tahun-bulan/suffix+urut). Bila satu WO / tanggal / gudang dipecah menjadi beberapa dokumen, isi NO.BUKTI manual. Nomor manual wajib diakhiri angka dan belum ada pada transaksi Material Release.</li>
                                    <li>TANGGAL berformat <b>DD/MM/YYYY</b>; boleh dikosongkan untuk memakai tanggal login.</li>
                                    <li><b>NO.WO</b>, <b>NO.BOM</b>, <b>BARANG JADI</b>, dan <b>BUILD FOR</b> wajib sama dengan WO/BOM yang sah (status FINAL). NO.WOE bila diisi juga harus sesuai.</li>
                                    <li>KODE GDG harus terdaftar dan cabangnya sama dengan cabang WO/WOE.</li>
                                    <li>KODE BAHAN harus terdaftar; NAMA BAHAN dan SATUAN bila diisi wajib cocok dengan master barang.</li>
                                    <li>Baris <b>MATERIAL</b> divalidasi terhadap stok gudang + tanggal dokumen. Bila <b>NO. BATCH</b> diisi, batch tersebut wajib memiliki saldo pada gudang dan tanggal tersebut; bila kosong dipakai total stok barang.</li>
                                    <li>QTY harus lebih besar dari 0. Baris JENIS COST / WIP tidak memakai stok dan boleh tanpa KODE BAHAN (cukup NAMA BAHAN).</li>
                                    <li>Periode yang sudah TUTUP tidak dapat diimport.</li>
                                    <li>Baris rekap/total (tanpa NO.BUKTI dan KODE BAHAN) otomatis diabaikan.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class='border-top mt-2 pt-3'>
                    <div class='small fw-semibold text-uppercase text-muted mb-2'>Urutan kolom template</div>
                    <div class='d-flex flex-wrap align-items-center gap-2 mb-2'>
                        <span class='badge bg-danger'>Merah = wajib</span>
                        <span class='badge bg-success'>Hijau = opsional</span>
                        <span class='small text-muted'>Warna header pada file Excel mengikuti aturan ini.</span>
                    </div>
                    <div class='d-flex flex-wrap gap-1'>
                        <?php
                        $wajibTemplate = array('NO.WO', 'NO.BOM', 'BARANG JADI', 'BUILD FOR', 'KODE GDG', 'BAGIAN', 'KODE BAHAN', 'QTY');
                        $kolomTemplate = isset($templateColumns) && is_array($templateColumns) && !empty($templateColumns)
                            ? $templateColumns
                            : array('NO.BUKTI', 'TANGGAL', 'NO.WOE', 'NO.WO', 'NO.BOM', 'BARANG JADI', 'NAMA BARANG JADI', 'BUILD FOR', 'KODE GDG', 'BAGIAN', 'NO. BATCH HEADER', 'KETERANGAN HEADER', 'KODE BAHAN', 'NAMA BAHAN', 'JENIS', 'QTY', 'SATUAN', 'NO. BATCH', 'KETERANGAN');
                        foreach ($kolomTemplate as $i => $kolom):
                            $label = is_array($kolom) ? trim((string) ($kolom['label'] ?? '')) : trim((string) $kolom);
                            if ($label === '') {
                                continue;
                            }
                            $wajib = is_array($kolom) ? !empty($kolom['wajib']) : in_array($label, $wajibTemplate, true);
                        ?>
                            <span class='badge <?= $wajib ? 'bg-danger' : 'bg-success' ?>'><?= ($i + 1) . '. ' . esc($label) ?></span>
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
                        <th style="width:210px;">NO.BUKTI</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importErrors as $err): ?>
                        <?php $errDocno = trim((string) ($err['docno'] ?? '')); ?>
                        <tr>
                            <td class="text-center text-muted"><?= ($err['row'] === '' || $err['row'] === null) ? '-' : (int) $err['row'] ?></td>
                            <td class="mrlimp-kode"><?= $errDocno === '' ? '<span class="text-muted">-</span>' : esc($errDocno) ?></td>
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
                        data-bs-target="#mrlimp-skipped-isi" aria-expanded="true" aria-controls="mrlimp-skipped-isi">
                    <i class="fa fa-eye me-1"></i> Lihat detail
                </button>
            </div>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="small text-muted mb-2">
            Dokumen berikut tidak dimasukkan ke staging karena masih ada baris yang tidak lolos validasi
            (isian header tidak konsisten, QTY tidak valid, atau KODE BAHAN kosong). Perbaiki lalu unggah ulang.
            Dokumen lain yang valid tetap diproses.
        </div>
        <div id="mrlimp-skipped-isi" class="collapse show">
            <div class="table-responsive" style="max-height:300px;overflow-y:auto;">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:78px;" class="text-center">Baris</th>
                            <th style="width:210px;">NO.BUKTI</th>
                            <th style="width:70px;" class="text-center">Baris Error</th>
                            <th>Alasan Dilewati</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($importSkipped as $skip): ?>
                            <?php $skipDocno = trim((string) ($skip['docno'] ?? '')); ?>
                            <tr>
                                <td class="text-center text-muted"><?= ($skip['row'] === '' || $skip['row'] === null) ? '-' : (int) $skip['row'] ?></td>
                                <td class="mrlimp-kode"><?= $skipDocno === '' ? '<span class="text-muted">-</span>' : esc($skipDocno) ?></td>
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
                    <div class="text-uppercase small text-muted">Total Nilai (HPP)</div>
                    <div class="fs-6 fw-bold mrlimp-mono text-primary"><?= number_format((float) ($totalNilai ?? 0), 4, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive border rounded-3">
            <table class="table table-hover align-middle mb-0" id="tableImportMrl" style="width:100%;">
                <thead class="table-light">
                    <tr>
                        <th style="width:48px;" class="text-center">No</th>
                        <th style="min-width:180px;">NO.BUKTI</th>
                        <th style="min-width:100px;">TANGGAL</th>
                        <th style="min-width:190px;">NO.WO / WOE</th>
                        <th style="min-width:150px;">NO.BOM</th>
                        <th style="min-width:190px;">BARANG JADI</th>
                        <th style="min-width:110px;" class="text-end">BUILD FOR</th>
                        <th style="min-width:150px;">GUDANG</th>
                        <th style="min-width:110px;">BAGIAN</th>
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
                        } elseif (empty($doc['hpp_ok'])) {
                            $statusTxt = 'HPP KOSONG';
                            $statusCls = 'bg-danger';
                            $statusIco = 'fa-money';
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
                                <a class="mrlimp-doc-toggle" data-bs-toggle="collapse" href="#mrlimp-detail-<?= $no ?>"
                                   role="button" aria-expanded="false" aria-controls="mrlimp-detail-<?= $no ?>">
                                    <i class="fa fa-caret-right me-1 text-primary"></i><?= esc((string) $doc['docno']) ?>
                                </a>
                            </td>
                            <td class="text-center"><?= esc($docDateFmt) ?></td>
                            <td class="small">
                                <div class="mrlimp-kode"><?= esc(trim((string) ($doc['wono'] ?? ''))) ?></div>
                                <?php if (trim((string) ($doc['woeno'] ?? '')) !== ''): ?>
                                    <div class="text-muted mrlimp-kode"><?= esc(trim((string) $doc['woeno'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="mrlimp-kode small"><?= esc(trim((string) ($doc['bomno'] ?? ''))) ?></td>
                            <td class="small">
                                <div class="mrlimp-kode"><?= esc(trim((string) ($doc['idbarang_jadi'] ?? ''))) ?></div>
                                <div class="text-muted"><?= esc(trim((string) ($doc['nmbarang_jadi'] ?? ''))) ?></div>
                            </td>
                            <td class="text-end mrlimp-mono">
                                <?= number_format((float) ($doc['buildfor'] ?? 0), 2, ',', '.') ?>
                                <div class="small text-muted"><?= esc(trim((string) ($doc['buildunit'] ?? ''))) ?></div>
                            </td>
                            <td class="small">
                                <span class="badge bg-light text-dark border mrlimp-kode"><?= esc(trim((string) ($doc['idlocation'] ?? ''))) ?></span>
                                <?php if (trim((string) ($doc['nmlocation'] ?? '')) !== ''): ?>
                                    <div class="text-muted mrlimp-kode"><?= esc(trim((string) $doc['nmlocation'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small mrlimp-kode"><?= esc(trim((string) ($doc['bagian'] ?? ''))) ?></td>
                            <td class="text-center"><span class="badge bg-light text-dark border"><?= $jmlBaris ?></span></td>
                            <td class="text-end mrlimp-mono"><?= number_format((float) ($doc['total_qty'] ?? 0), 2, ',', '.') ?></td>
                            <td class="text-end mrlimp-mono"><?= number_format((float) ($doc['total_nilai'] ?? 0), 4, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge <?= $statusCls ?> rounded-pill"><i class="fa <?= $statusIco ?> me-1"></i><?= $statusTxt ?></span>
                            </td>
                        </tr>


                        <tr class="collapse" id="mrlimp-detail-<?= $no ?>">
                            <td colspan="13" class="p-0 mrlimp-detail-wrap">
                                <div class="p-3">
                                    <div class="row g-2 mb-3">
                                        <div class="col-6 col-md-3 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">Tanggal</div>
                                            <div class="small fw-semibold"><?= $docDateFmt === '' ? '-' : esc($docDateFmt) ?></div>
                                        </div>
                                        <div class="col-6 col-md-3 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">No. WOE</div>
                                            <div class="small fw-semibold mrlimp-kode"><?= esc(trim((string) ($doc['woeno'] ?? ''))) === '' ? '-' : esc(trim((string) $doc['woeno'])) ?></div>
                                        </div>
                                        <div class="col-6 col-md-3 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">No. WO</div>
                                            <div class="small fw-semibold mrlimp-kode"><?= esc(trim((string) ($doc['wono'] ?? ''))) ?></div>
                                        </div>
                                        <div class="col-6 col-md-3 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">No. BOM</div>
                                            <div class="small fw-semibold mrlimp-kode"><?= esc(trim((string) ($doc['bomno'] ?? ''))) ?></div>
                                        </div>
                                        <div class="col-6 col-md-3 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">Build For / Unit</div>
                                            <div class="small fw-semibold mrlimp-mono"><?= number_format((float) ($doc['buildfor'] ?? 0), 2, ',', '.') ?> <?= esc(trim((string) ($doc['buildunit'] ?? ''))) ?></div>
                                        </div>
                                        <div class="col-6 col-md-3 col-xl">
                                            <div class="text-uppercase text-muted" style="font-size:.66rem;">Batch Reff Header</div>
                                            <div class="small fw-semibold mrlimp-kode"><?= esc(trim((string) ($doc['batchno'] ?? ''))) === '' ? '-' : esc(trim((string) $doc['batchno'])) ?></div>
                                        </div>
                                        <div class="col-6 col-md-3 col-xl">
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
                                                    <th style="min-width:210px;">NAMA BAHAN</th>
                                                    <th style="min-width:90px;">JENIS</th>
                                                    <th style="min-width:120px;">BATCH</th>
                                                    <th style="width:64px;" class="text-center">SATUAN</th>
                                                    <th style="min-width:100px;" class="text-end">QTY</th>
                                                    <th style="min-width:110px;" class="text-end">STOK</th>
                                                    <th style="min-width:120px;" class="text-end">HPP</th>
                                                    <th style="min-width:140px;" class="text-end">NILAI</th>
                                                    <th style="min-width:170px;">KETERANGAN</th>
                                                </tr>
                                            </thead>
                                            <tbody>

                                                <?php $ln = 0; $subQty = 0.0; $subNilai = 0.0; ?>
                                                <?php foreach (($doc['details'] ?? array()) as $dtl): $ln++; ?>
                                                    <?php
                                                    $qtyRow   = (float) ($dtl['qty'] ?? 0);
                                                    $nilaiRow = (float) ($dtl['nilai'] ?? 0);
                                                    $subQty   += $qtyRow;
                                                    $subNilai += $nilaiRow;
                                                    $stokRow  = $dtl['stock'] ?? null;
                                                    ?>
                                                    <tr>
                                                        <td class="text-center text-muted"><?= $ln ?></td>
                                                        <td class="mrlimp-kode"><?= esc(trim((string) ($dtl['idbarang'] ?? ''))) === '' ? '<span class="text-muted">-</span>' : esc(trim((string) $dtl['idbarang'])) ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['nmbarang'] ?? ''))) ?></td>
                                                        <td class="small"><span class="badge bg-light text-dark border"><?= esc(trim((string) ($dtl['doctype_detail'] ?? 'MATERIAL'))) ?></span></td>
                                                        <td class="small mrlimp-kode"><?= esc(trim((string) ($dtl['batch'] ?? ''))) === '' ? '-' : esc(trim((string) $dtl['batch'])) ?></td>
                                                        <td class="text-center small"><?= esc(trim((string) ($dtl['unit'] ?? ''))) ?></td>
                                                        <td class="text-end mrlimp-mono"><?= number_format($qtyRow, 2, ',', '.') ?></td>
                                                        <td class="text-end mrlimp-mono <?= ($stokRow !== null && $qtyRow > (float) $stokRow) ? 'text-danger fw-semibold' : '' ?>">
                                                            <?= $stokRow === null ? '-' : number_format((float) $stokRow, 4, ',', '.') ?>
                                                        </td>
                                                        <td class="text-end mrlimp-mono"><?= number_format((float) ($dtl['harga'] ?? 0), 4, ',', '.') ?></td>
                                                        <td class="text-end mrlimp-mono"><?= number_format($nilaiRow, 4, ',', '.') ?></td>
                                                        <td class="small"><?= esc(trim((string) ($dtl['description'] ?? ''))) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-light">
                                                    <th colspan="6" class="text-end small">Subtotal</th>
                                                    <th class="text-end mrlimp-mono fw-semibold"><?= number_format($subQty, 2, ',', '.') ?></th>
                                                    <th></th>
                                                    <th></th>
                                                    <th class="text-end mrlimp-mono fw-semibold"><?= number_format($subNilai, 4, ',', '.') ?></th>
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
                        <th colspan="10" class="text-end">TOTAL</th>
                        <th class="text-end mrlimp-mono"><?= number_format((float) ($totalQty ?? 0), 2, ',', '.') ?></th>
                        <th class="text-end mrlimp-mono"><?= number_format((float) ($totalNilai ?? 0), 4, ',', '.') ?></th>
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
                    Semua baris valid. Simpan final akan memposting dokumen ke transaksi Material Release lalu membersihkan staging.
                <?php else: ?>
                    <i class="fa fa-exclamation-circle text-warning me-1"></i>
                    Simpan final nonaktif selama masih ada temuan pada dokumen di atas.
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form action="<?= base_url('production/trans/cancelImportMaterialRelease') ?>" method="post" id="form-cancel-import-mrl" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger" id="btn-cancel-import-mrl">
                        <i class="fa fa-trash me-1"></i> Batalkan Import
                    </button>
                </form>
                <form action="<?= base_url('production/trans/simpanFinalImportMaterialRelease') ?>" method="post" id="form-simpan-final-mrl" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success px-4" id="btn-simpan-final-mrl" <?= $canSave ? '' : 'disabled' ?>>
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
    var dropzone   = document.getElementById('mrlimp-dropzone');
    var fileName   = document.getElementById('mrlimp-file-name');
    var fileMeta   = document.getElementById('mrlimp-file-meta');
    var uploadForm = document.getElementById('form-import-mrl');
    var btnUpload  = document.getElementById('btn-upload-mrl');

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

    bindConfirm('form-simpan-final-mrl', 'btn-simpan-final-mrl', '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...', {
        title: 'Simpan Final?',
        text: 'Seluruh dokumen staging akan diposting menjadi transaksi Material Release dan staging dibersihkan.',
        ok: 'Ya, Simpan Final',
        color: '#198754'
    });

    bindConfirm('form-cancel-import-mrl', 'btn-cancel-import-mrl', '<span class="spinner-border spinner-border-sm me-2"></span>Membersihkan...', {
        icon: 'warning',
        title: 'Batalkan Import?',
        text: 'Seluruh data staging hasil unggahan akan dihapus.',
        ok: 'Ya, Batalkan',
        color: '#dc3545'
    });
});
</script>

