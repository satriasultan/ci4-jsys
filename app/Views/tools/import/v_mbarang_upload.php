<?php
$flash    = session()->getFlashdata('message');
$rows     = $list_detail ?? [];
$validasi = $validasi ?? [];
$summary  = $summary ?? [];
$error    = $page_error ?? null;
?>
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><?php echo ucwords(strtolower(trim($title))); ?></h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <div class="float-right" style="margin-right: 10px;vertical-align:middle;padding-top: 0.7%;"><i style="color:transparent;"><?php echo $t; ?></i> Menu ID <?php echo $version; ?></div>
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

<?php if (! empty($flash)) { echo $flash; } ?>

<?php if (! empty($error)) { ?>
    <div class="row">
        <div class="col-12">
            <div class="alert alert-danger">
                Tabel staging <code>sc_im.mbarang_import</code> belum dapat dibaca: <b><?= esc($error) ?></b>
            </div>
        </div>
    </div>
<?php } ?>

<div class="row">
    <div class="col-xl-4 col-lg-5">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-upload"></i> Form Upload Master Barang</h3>
            </div>
            <form action="<?= esc($upload_url) ?>" method="post" enctype="multipart/form-data" role="form">
                <div class="card-body">
                    <div class="form-group">
                        <label for="import">File CSV Master Barang (.csv / .txt)</label>
                        <input type="file" id="import" name="import" accept=".csv,.txt" required>
                        <p class="help-block mb-0">
                            Format mengikuti <b>master_barang.csv</b>: baris 1 = header,
                            data mulai baris 2, delimiter <code>;</code> atau <code>,</code>,
                            encoding Windows-1252/UTF-8 (dideteksi otomatis).<br>
                            <b>Perhatian:</b> isi <code>sc_im.mbarang_import</code>
                            <b>dikosongkan lebih dulu</b> setiap kali upload
                            (<code>delete from sc_im.mbarang_import</code>), baru kemudian baris
                            hasil validasi disimpan &mdash; data file lama tidak pernah tertinggal.
                        </p>
                    </div>
                    <div class="form-group mb-2">
                        <label>Header template (<?= count($header_columns ?? []) ?> kolom)</label>
                        <div style="max-height:120px;overflow:auto;border:1px solid #dee2e6;border-radius:.25rem;padding:.35rem .5rem;">
                            <ol class="mb-0 small pl-3">
                                <?php foreach (($header_columns ?? []) as $column) { ?>
                                    <li><?= esc($column) ?></li>
                                <?php } ?>
                            </ol>
                        </div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="tanggungjawab" required>
                        <label class="form-check-label" for="tanggungjawab">Saya bertanggung jawab atas data yang saya upload.</label>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="<?= esc($template_url) ?>" class="btn btn-default">
                        <i class="fa fa-download"></i> Download Template
                    </a>
                    <button type="submit" class="btn btn-primary float-right">
                        <i class="fa fa-upload"></i> Upload &amp; Proses
                    </button>
                </div>
            </form>
        </div>
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title">Aturan Proses</h3>
            </div>
            <div class="card-body small">
                <p class="mb-2">
                    Upload hanya menyimpan baris yang <b>perlu diproses</b> ke staging
                    <code>sc_im.mbarang_import</code>:
                </p>
                <ol class="pl-3 mb-2">
                    <li><b>Barang baru</b> &mdash; kode belum ada di <code>sc_mst.mbarang</code>.</li>
                    <li><b>Nama berubah</b> &mdash; kode sudah ada tetapi <code>nmbarang</code>
                        berbeda dengan kolom <code>Nama</code>.</li>
                </ol>
                <p class="mb-2">
                    Barang yang sudah ada dan namanya <b>sama</b> tidak dimasukkan ke staging
                    dan tidak pernah diubah oleh simpan final.
                </p>
                <p class="mb-2"><b>Syarat validasi (ERROR &mdash; memblokir simpan final):</b></p>
                <ul class="pl-3 mb-2">
                    <li><code>Kode</code> wajib, maksimal 20 karakter (huruf/angka/._-/)</li>
                    <li><code>Nama</code> wajib diisi</li>
                    <li><code>Satuan</code> wajib untuk barang baru, maksimal 10 karakter</li>
                    <li>Kolom angka harus berupa angka: <code>Qty Minimum, Berat, Panjang,
                        Lebar, Tinggi, Volume, Gross Weight, Konversi Dinkes</code></li>
                    <li>Kode tidak boleh duplikat di dalam satu file</li>
                </ul>
                <p class="mb-2"><b>Peringatan (tidak memblokir):</b></p>
                <ul class="pl-3 mb-0">
                    <li>Tanggal tidak dikenali (bukan ISO <code>YYYY-MM-DD</code>) dikosongkan</li>
                    <li>Nilai lebih panjang dari kolom tujuan dipotong (LEFT)</li>
                    <li>Kode <code>Golongan / Kelompok Barang / Jenis Produk / Principal /
                        Kode Barang Tax / Satuan</code> yang tidak ada di master referensi tetap
                        disimpan apa adanya</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-xl-8 col-lg-7">
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-database"></i> Ringkasan Staging &amp; Master</h3>
            </div>
            <div class="card-body">
                <div class="row small">
                    <div class="col-sm-6">
                        <ul class="list-unstyled mb-2">
                            <li>Baris staging <code>sc_im.mbarang_import</code>: <b><?= number_format((int) ($summary['baris'] ?? 0), 0, ',', '.') ?></b></li>
                            <li>Barang baru (INSERT): <b><?= number_format((int) ($summary['baru'] ?? 0), 0, ',', '.') ?></b></li>
                            <li>Nama berubah (UPDATE): <b><?= number_format((int) ($summary['ubah'] ?? 0), 0, ',', '.') ?></b></li>
                            <li>Nama sama (diabaikan): <b><?= number_format((int) ($summary['sama'] ?? 0), 0, ',', '.') ?></b></li>
                        </ul>
                    </div>
                    <div class="col-sm-6">
                        <ul class="list-unstyled mb-2">
                            <li>Kode kosong: <b><?= number_format((int) ($summary['kode_kosong'] ?? 0), 0, ',', '.') ?></b>,
                                duplikat: <b><?= number_format((int) ($summary['duplikat'] ?? 0), 0, ',', '.') ?></b></li>
                            <li>Nama kosong: <b><?= number_format((int) ($summary['nama_kosong'] ?? 0), 0, ',', '.') ?></b></li>
                            <li>Kode &gt; 20 karakter: <b><?= number_format((int) ($summary['kode_panjang'] ?? 0), 0, ',', '.') ?></b></li>
                            <li>Total <code>sc_mst.mbarang</code>: <b><?= number_format((int) ($summary['master'] ?? 0), 0, ',', '.') ?></b></li>
                        </ul>
                    </div>
                </div>
                <p class="text-muted small mb-0">
                    Ringkasan di atas dihitung langsung di database untuk seluruh isi staging.
                    Tabel di bawah menampilkan maksimal <?= number_format((int) ($row_limit ?? 0), 0, ',', '.') ?>
                    baris pertama agar halaman tetap ringan.
                </p>
            </div>
        </div>

        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-check-square-o"></i> Tahap 1 &mdash; Validasi Staging</h3>
            </div>
            <div class="card-body">
                <p class="mb-2">
                    Validasi memeriksa baris staging terhadap <code>sc_mst.mbarang</code> dan master
                    referensi (golongan, kelompok barang, jenis produk, principal, tax, satuan)
                    tanpa mengubah data.
                </p>
                <div class="row small">
                    <div class="col-sm-6">
                        <ul class="list-unstyled mb-2">
                            <li>Barang baru: <b><?= number_format((int) ($validasi['baru'] ?? 0), 0, ',', '.') ?></b></li>
                            <li>Nama berubah: <b><?= number_format((int) ($validasi['ubah'] ?? 0), 0, ',', '.') ?></b></li>
                            <li>Nama sama (tidak diproses): <b><?= number_format((int) ($validasi['sama'] ?? 0), 0, ',', '.') ?></b></li>
                        </ul>
                    </div>
                    <div class="col-sm-6">
                        <ul class="list-unstyled mb-2">
                            <li>Tidak valid: <b><?= number_format((int) ($validasi['invalid'] ?? 0), 0, ',', '.') ?></b></li>
                            <li>Peringatan: <b><?= number_format((int) ($validasi['warning'] ?? 0), 0, ',', '.') ?></b></li>
                        </ul>
                    </div>
                </div>
                <form action="<?= esc($validasi_url) ?>" method="post"
                      onsubmit="return confirm('Hitung ulang validasi seluruh baris staging sekarang?');">
                    <button type="submit" class="btn btn-warning">
                        <i class="fa fa-check"></i> Jalankan Validasi Staging
                    </button>
                    <span class="text-muted small ml-2">Tidak mengubah isi staging.</span>
                </form>
            </div>
        </div>

        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-save"></i> Tahap 2 &mdash; Simpan Final</h3>
            </div>
            <div class="card-body">
                <p class="mb-2">Simpan final dijalankan <b>hanya bila tidak ada baris tidak valid</b>:</p>
                <ol class="pl-3 small mb-2">
                    <li><code>INSERT INTO sc_mst.mbarang</code> untuk barang baru
                        (kolom mengikuti referensi <code>master_barang_import_query.sql</code>).</li>
                    <li><code>UPDATE sc_mst.mbarang</code> hanya untuk barang yang <code>nmbarang</code>-nya
                        berbeda &mdash; barang dengan nama sama tidak disentuh.</li>
                    <li><code>INSERT INTO sc_mst.mbarang_unit</code> unit default
                        (<code>basic_value = 1</code>, <code>conv_value = 1</code>,
                        <code>cdefault = YES</code>) untuk barang baru / nama berubah.</li>
                </ol>
                <p class="text-muted small mb-2">
                    Seluruh langkah berjalan dalam satu transaksi; bila salah satu gagal, seluruh
                    perubahan dibatalkan (rollback).
                </p>
                <form action="<?= esc($simpan_url) ?>" method="post"
                      onsubmit="return confirm('Simpan final ke sc_mst.mbarang sekarang? Pastikan validasi sudah bersih.');">
                    <button type="submit" class="btn btn-success" <?= ((int) ($validasi['invalid'] ?? 0) > 0) ? 'disabled' : '' ?>>
                        <i class="fa fa-play"></i> Simpan Final ke sc_mst.mbarang
                    </button>
                    <span class="text-muted small ml-2">
                        <?= ((int) ($validasi['invalid'] ?? 0) > 0)
                            ? 'Dinonaktifkan: masih ada ' . number_format((int) $validasi['invalid'], 0, ',', '.') . ' baris tidak valid pada tampilan.'
                            : 'Barang baru: ' . number_format((int) ($validasi['baru'] ?? 0), 0, ',', '.')
                              . ', nama berubah: ' . number_format((int) ($validasi['ubah'] ?? 0), 0, ',', '.') ?>
                    </span>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Data Staging (<?= count($rows) ?> baris ditampilkan)</h3>
            </div>
            <div class="card-body table-responsive" style="overflow-x:auto;">
                <table id="example1" class="table table-bordered table-striped table-sm" style="white-space:nowrap;">
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Status</th>
                        <th>Nama Tersimpan (sc_mst.mbarang)</th>
                        <th>Nama dari File</th>
                        <th>Satuan</th>
                        <th>Golongan</th>
                        <th>Kelompok</th>
                        <th>Principal</th>
                        <th>Kode Tax</th>
                        <th>Validasi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row) {
                        $status = strtoupper(trim((string) ($row['status'] ?? '')));
                        $badge  = $status === 'BARU' ? 'badge-success'
                            : ($status === 'UBAH' ? 'badge-warning'
                            : 'badge-secondary');
                        $values = $row['values'] ?? [];
                        ?>
                        <tr>
                            <td><?= esc($row['kode'] ?? '') ?></td>
                            <td><span class="badge <?= $badge ?>"><?= esc($status) ?></span></td>
                            <td><?= esc($row['nama_db'] ?? '') ?></td>
                            <td><?= esc($row['nama'] ?? '') ?></td>
                            <td><?= esc($values['satuan'] ?? '') ?></td>
                            <td><?= esc($values['golongan'] ?? '') ?></td>
                            <td><?= esc($values['kelompok_barang'] ?? '') ?></td>
                            <td><?= esc($values['principal'] ?? '') ?></td>
                            <td><?= esc($values['kode_barang_tax'] ?? '') ?></td>
                            <td>
                                <?php if (! empty($row['errors'])) { ?>
                                    <span class="text-danger"><b>Tidak valid:</b> <?= esc(implode('; ', $row['errors'])) ?></span>
                                <?php } elseif (! empty($row['warnings'])) { ?>
                                    <span class="text-warning"><b>Peringatan:</b> <?= esc(implode('; ', $row['warnings'])) ?></span>
                                <?php } else { ?>
                                    <span class="text-success">OK</span>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script type="text/javascript">
    $(function () {
        $('#example1').DataTable({
            "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
            "pageLength": 10,
            "ordering": false,
            "scrollX": true,
            "deferRender": true
        });
    });
</script>

