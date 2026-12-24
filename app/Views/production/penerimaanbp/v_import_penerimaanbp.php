<div class='content-header'>
    <div class='container-fluid'>
        <div class='row mb-2'>
            <div class='col-sm-6'><h1 class='m-0'><?= esc($title) ?></h1></div>
            <div class='col-sm-6'>
                <ol class='breadcrumb float-sm-right'>
                    <input type='hidden' id='classmenu' value='<?= str_replace('.','_',$kodemenu) ?>'>
                    <?php foreach ($y as $y1): ?>
                        <?php if (trim($y1->kodemenu) != trim($kodemenu)): ?>
                            <li class='breadcrumb-item'><a href='<?= base_url(trim($y1->linkmenu)) ?>'><i class='fa <?= trim($y1->iconmenu) ?>'></i> <?= trim($y1->namamenu) ?></a></li>
                        <?php else: ?>
                            <li class='breadcrumb-item active'><i class='fa <?= trim($y1->iconmenu) ?>'></i> <?= trim($y1->namamenu) ?></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </div>
</div>

<?= $message ?>

<div class='row g-3 mb-3'>
    <div class='col-12'>
        <div class='p-4 rounded-3 text-white' style='background:linear-gradient(135deg,#0b5ed7,#3d8bfd);'>
            <div class='d-flex flex-wrap justify-content-between align-items-center gap-3'>
                <div>
                    <h4 class='mb-1'><i class='fa fa-file-excel-o me-2'></i>Import Penerimaan Barang Produksi</h4>
                    <div>Upload Excel -> staging -> kroscek -> simpan final (WORECV).</div>
                </div>
                <div class='d-flex gap-2'>
                    <a class='btn btn-light' href='<?= base_url('production/trans/templateImportPenerimaanBp') ?>'><i class='fa fa-download'></i> Unduh Template</a>
                    <a class='btn btn-outline-light' href='<?= base_url('production/trans/penerimaanbp') ?>'><i class='fa fa-list'></i> Daftar Penerimaan</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!$stagingReady): ?>
<div class='alert alert-warning'><b>Tabel staging belum tersedia.</b> Jalankan <code>DatabaseChanges/PRODUCTION/penerimaanbp_patch_import01.sql</code> terlebih dahulu.</div>
<?php endif; ?>
<?php if ($periodeTutup): ?>
<div class='alert alert-danger'>Periode login sudah TUTUP. Import dan simpan final tidak dapat dilakukan.</div>
<?php endif; ?>

<div class='row g-3'>
    <div class='col-lg-5'>
        <div class='card border-0 shadow-sm'>
            <div class='card-header bg-white fw-semibold'>Unggah File</div>
            <div class='card-body'>
                <form method='post' action='<?= base_url('production/trans/prosesImportPenerimaanBp') ?>' enctype='multipart/form-data'>
                    <?= csrf_field() ?>
                    <input type='file' name='file_import' class='form-control' accept='.xlsx,.xls,.csv' <?= ($stagingReady && !$periodeTutup) ? '' : 'disabled' ?>>
                    <div class='small text-muted mt-2'>File XLSX/XLS/CSV, maksimal 10 MB. Template: <?= esc($templateFile) ?></div>
                    <button type='submit' class='btn btn-primary mt-3' <?= ($stagingReady && !$periodeTutup) ? '' : 'disabled' ?>><i class='fa fa-upload'></i> Upload & Kroscek</button>
                </form>
            </div>
        </div>
    </div>
    <div class='col-lg-7'>
        <div class='card border-0 shadow-sm'>
            <div class='card-header bg-white fw-semibold'>Aturan Wajib</div>
            <div class='card-body small text-muted'>
                <ul class='mb-0 ps-3'>
                    <li>Satu baris Excel = satu detail. Header yang sama diulang untuk setiap baris.</li>
                    <li><b>SUB</b>: <code>T</code> untuk substitute, <code>F</code> untuk BOM item (default F).</li>
                    <li>NO.WO/NO.BOM/BARANG JADI/KODE GDG/BAGIAN/KODE ITEM/QTY wajib valid.</li>
                    <li>WO/BOM harus FINAL; gudang harus terdaftar.</li>
                    <li>HARGA boleh kosong/0; sistem memakai standart cost BOM bila tersedia.</li>
                    <li>NO.BUKTI boleh kosong; nomor dibuat otomatis.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($importErrors)): ?>
<div class='card border-0 shadow-sm mt-3'><div class='card-header bg-white text-danger fw-semibold'>Perlu Diperbaiki (<?= count($importErrors) ?>)</div><div class='card-body'>
    <?php foreach ($importErrors as $err): ?><div class='small text-danger'>Baris <?= esc((string)($err['row'] ?? '-')) ?>: <?= esc((string)($err['message'] ?? '')) ?></div><?php endforeach; ?>
</div></div>
<?php endif; ?>

<?php if (!empty($importSkipped)): ?>
<div class='card border-0 shadow-sm mt-3'><div class='card-header bg-white text-warning fw-semibold'>Dokumen Dilewati (<?= count($importSkipped) ?>)</div><div class='card-body'>
    <?php foreach ($importSkipped as $sk): ?><div class='small text-muted'><b><?= esc((string)($sk['docno'] ?? '-')) ?></b>: <?= esc((string)($sk['message'] ?? '')) ?></div><?php endforeach; ?>
</div></div>
<?php endif; ?>


<?php
$byDoc = array();
foreach (($details ?? array()) as $d) { $byDoc[trim((string) ($d['docno'] ?? ''))][] = $d; }
?>

<?php if (!empty($headers)): ?>
<div class='card border-0 shadow-sm mt-3'>
    <div class='card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2'>
        <span class='fw-semibold'><i class='fa fa-check-circle text-success me-1'></i>Hasil Kroscek: <?= count($headers) ?> dokumen</span>
        <div class='d-flex gap-2'>
            <form method='post' action='<?= base_url('production/trans/cancelImportPenerimaanBp') ?>'>
                <?= csrf_field() ?><button type='submit' class='btn btn-outline-danger btn-sm'><i class='fa fa-times'></i> Batalkan</button>
            </form>
            <?php if ($canFinal): ?>
            <form method='post' action='<?= base_url('production/trans/simpanFinalImportPenerimaanBp') ?>'>
                <?= csrf_field() ?><button type='submit' class='btn btn-success btn-sm'><i class='fa fa-check'></i> Simpan Final Import</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <div class='card-body table-responsive'>
        <table class='table table-sm table-bordered align-middle'>
            <thead class='table-light'><tr><th>Dokumen</th><th>Tanggal</th><th>WO / BOM</th><th>Barang Jadi</th><th>Gudang</th><th class='text-end'>Total</th></tr></thead>
            <tbody>
            <?php foreach ($headers as $h): $dn = trim((string) ($h['docno'] ?? '')); $rows = $byDoc[$dn] ?? array(); ?>
                <tr class='table-secondary'><td><b><?= esc($dn) ?></b></td><td><?= esc((string) ($h['docdate'] ?? '')) ?></td><td><?= esc((string) ($h['wono'] ?? '')) ?> / <?= esc((string) ($h['bomno'] ?? '')) ?></td><td><?= esc((string) ($h['idbarang_jadi'] ?? '')) ?></td><td><?= esc((string) ($h['idlocation'] ?? '')) ?></td><td class='text-end'><?= number_format((float) ($h['ttlprice'] ?? 0), 2, '.', ',') ?></td></tr>
                <tr><td colspan='6' class='p-0'><table class='table table-sm mb-0'><thead><tr><th>Sub</th><th>Kode Item</th><th>Nama Item</th><th>Qty</th><th>Satuan</th><th>Harga</th><th>Nilai</th><th>Keterangan</th></tr></thead><tbody>
                <?php foreach ($rows as $d): ?>
                    <tr><td><?= esc((string) ($d['issub'] ?? '')) ?></td><td><?= esc((string) ($d['idbarang'] ?? '')) ?></td><td><?= esc((string) ($d['nmbarang'] ?? '')) ?></td><td class='text-end'><?= number_format((float) ($d['qty'] ?? 0), 4, '.', ',') ?></td><td><?= esc((string) ($d['unit'] ?? '')) ?></td><td class='text-end'><?= number_format((float) ($d['harga'] ?? 0), 4, '.', ',') ?></td><td class='text-end'><?= number_format((float) ($d['nilai'] ?? 0), 2, '.', ',') ?></td><td><?= esc((string) ($d['description'] ?? '')) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

