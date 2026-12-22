<!-- v_import_hutang -->
<style>
    #tblImportHutang {
        width: 100% !important;
    }

    #tblImportHutang th,
    #tblImportHutang td {
        vertical-align: middle;
        white-space: nowrap;
    }

    #tblImportHutang td.ih-ket {
        white-space: normal;
        min-width: 220px;
        font-size: 12px;
    }

    #tblImportHutang_wrapper {
        width: 100%;
    }

    #tblImportHutang_wrapper .dataTables_scrollBody,
    div.dataTables_scrollBody {
        overflow-x: auto !important;
    }

    .ih-summary .ih-box {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 10px 12px;
        background: #f9fafb;
    }

    .ih-summary .ih-box .ih-label {
        font-size: 11px;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #6b7280;
        font-weight: 600;
    }

    .ih-summary .ih-box .ih-value {
        font-size: 18px;
        font-weight: 700;
        color: #111827;
    }

    #tblImportHutangDetail td {
        vertical-align: middle;
        font-size: 12px;
    }

    #tblImportHutang a.ih-docno-link {
        text-decoration: none;
        color: #1d4ed8;
    }

    #tblImportHutang a.ih-docno-link:hover {
        text-decoration: underline;
        color: #1e40af;
    }
</style>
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

<?php echo $message; ?>

<?php if (!empty($importErrors)) { ?>
    <div class="row">
        <div class="col-sm-12">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="fw-semibold mb-1"><i class="fa fa-exclamation-triangle"></i> Rincian baris bermasalah (<?= count($importErrors); ?>):</div>
                <ul class="mb-0 small" style="max-height:240px;overflow:auto;">
                    <?php foreach ($importErrors as $err) { ?>
                        <li><?= esc($err); ?></li>
                    <?php } ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    </div>
<?php } ?>


<div class="row">
    <div class="col-md-5">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-upload me-1"></i>Unggah File Import</h3>
            </div>
            <div class="card-body">
                <form method="post" action="<?= base_url('arap/transaksi/prosesImportHutang'); ?>" enctype="multipart/form-data" id="formImportHutang">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">File Excel / CSV</label>
                        <input type="file" name="file_import" id="file_import" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                        <div class="form-text">Format XLSX, XLS, atau CSV. Maksimal 10 MB. Gunakan file template agar judul kolom terbaca.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="docno_jurnal">No Bukti Jurnal Saldo Awal</label>
                        <input type="text" name="docno_jurnal" id="docno_jurnal" class="form-control form-control-sm text-uppercase"
                            maxlength="20" placeholder="contoh: SA-AP-2025-01" required
                            value="<?= esc($batchInfo['docno'] ?? '', 'attr'); ?>"
                            <?= $canInput ? '' : 'disabled'; ?>>
                        <div class="form-text">
                            Diisi manual (tidak dibuat otomatis), maksimal 20 karakter. Satu unggahan memakai satu nomor
                            bukti jurnal <span class="fw-semibold">OPENAP</span> dan nomor ini tidak boleh sama dengan nomor
                            bukti transaksi lain.
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm" <?= $canInput ? '' : 'disabled'; ?>>
                        <i class="fa fa-upload me-1"></i>Unggah &amp; Kroscek
                    </button>
                    <a class="btn btn-outline-success btn-sm ms-2" href="<?= base_url('arap/transaksi/templateImportHutang'); ?>">
                        <i class="fa fa-download me-1"></i>Unduh Template
                    </a>
                    <a class="btn btn-outline-secondary btn-sm ms-2" href="<?= base_url('arap/transaksi/daftar_hutang'); ?>">
                        <i class="fa fa-arrow-left me-1"></i>Kembali
                    </a>
                    <?php if (!$canInput) { ?>
                        <div class="text-danger small mt-2">Anda tidak memiliki hak input pada menu Daftar Hutang.</div>
                    <?php } ?>
                </form>
                <hr>
                <div class="small text-muted">
                    <div class="fw-semibold text-dark mb-1">Alur import:</div>
                    <ol class="ps-3 mb-0">
                        <li>Unduh template, isi satu baris per dokumen hutang.</li>
                        <li>Unggah file &rarr; sistem memvalidasi supplier, COA, tanggal, dan duplikasi.</li>
                        <li>Periksa kroscek staging pada tabel di bawah.</li>
                        <li>Isi <span class="fw-semibold">No. Bukti Jurnal</span> lalu klik <span class="fw-semibold">Simpan Final</span> untuk membukukan ke Daftar Hutang sekaligus memposting jurnal saldo awal (OPENAP).</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-info-circle me-1"></i>Batch Staging Aktif</h3>
            </div>
            <div class="card-body">
                <?php if (empty($batchInfo['batch_id'])) { ?>
                    <div class="text-muted small">Belum ada batch import aktif pada sesi ini. Unggah file untuk memulai.</div>
                <?php } else { ?>
                    <table class="table table-sm table-borderless mb-0 small">
                        <tr><td style="width:130px;" class="text-muted">Batch ID</td><td class="fw-semibold"><?= esc($batchInfo['batch_id']); ?></td></tr>
                        <tr><td class="text-muted">Nama File</td><td><?= esc($batchInfo['file'] ?? '-'); ?></td></tr>
                        <tr><td class="text-muted">Jumlah Baris</td><td><?= (int) ($batchInfo['baris'] ?? 0); ?></td></tr>
                        <tr><td class="text-muted">No Bukti Jurnal</td><td class="fw-semibold"><?= esc($batchInfo['docno'] ?? '') !== '' ? esc($batchInfo['docno']) : '<span class="text-muted">(diisi saat unggah / simpan final)</span>'; ?></td></tr>
                        <tr><td class="text-muted">Diunggah</td><td><?= esc($batchInfo['uploaded'] ?? '-'); ?></td></tr>
                        <tr><td class="text-muted">Oleh</td><td><?= esc($batchInfo['user'] ?? '-'); ?></td></tr>
                    </table>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<?php
$docs = isset($docs) && is_array($docs) ? $docs : array();
$summary = isset($summary) && is_array($summary) ? $summary : array('total' => 0, 'valid' => 0, 'error' => 0, 'nilai' => 0);
$statusLabel = array('V' => 'SIAP', 'E' => 'ERROR', 'I' => 'TERBUKU', 'P' => 'PROSES');
$statusClass = array('V' => 'success', 'E' => 'danger', 'I' => 'primary', 'P' => 'secondary');
$perCurr = array();
foreach ($docs as $d) {
    if ($d['status'] === 'E') {
        continue;
    }
    $ccy = $d['currcode'] !== '' ? $d['currcode'] : 'IDR';
    $perCurr[$ccy] = ($perCurr[$ccy] ?? 0) + (float) $d['nilai_hutang'];
}
?>
<div class="row ih-summary">
    <div class="col-6 col-md-3 mb-2">
        <div class="ih-box">
            <div class="ih-label">Total Baris</div>
            <div class="ih-value"><?= (int) $summary['total']; ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="ih-box">
            <div class="ih-label">Baris Valid</div>
            <div class="ih-value text-success"><?= (int) $summary['valid']; ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="ih-box">
            <div class="ih-label">Baris Error</div>
            <div class="ih-value text-danger"><?= (int) $summary['error']; ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="ih-box">
            <div class="ih-label">Nilai Hutang</div>
            <div class="ih-value" style="font-size:14px;">
                <?php if (empty($perCurr)) { ?>
                    <span class="text-muted">-</span>
                <?php } else { ?>
                    <?php foreach ($perCurr as $ccy => $nilai) { ?>
                        <div><?= esc($ccy); ?> <?= number_format($nilai, 2, ',', '.'); ?></div>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-sm-12">
        <div class="card card-outline card-info">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title"><i class="fa fa-table me-1"></i>Kroscek Staging</h3>
                <?php if (!empty($docs)) { ?>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <form method="post" action="<?= base_url('arap/transaksi/simpanImportHutang'); ?>" class="d-inline-flex align-items-center gap-2" id="formSimpanImportHutang">
                            <?= csrf_field() ?>
                            <div class="input-group input-group-sm" style="width:260px;">
                                <span class="input-group-text">No. Bukti Jurnal</span>
                                <input type="text" name="docno_jurnal" id="docno_jurnal_simpan" class="form-control text-uppercase"
                                    maxlength="20" placeholder="maks. 20 karakter" required
                                    value="<?= esc($batchInfo['docno'] ?? '', 'attr'); ?>">
                            </div>
                            <button type="submit" class="btn btn-success btn-sm" <?= (!empty($canSave) && (int) $summary['error'] === 0) ? '' : 'disabled'; ?>>
                                <i class="fa fa-check me-1"></i>Simpan Final
                            </button>
                        </form>
                        <form method="post" action="<?= base_url('arap/transaksi/bersihkanImportHutang'); ?>" class="d-inline ms-1" id="formBatalImportHutang">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="fa fa-trash me-1"></i>Batal / Bersihkan
                            </button>
                        </form>
                    </div>
                <?php } ?>
            </div>
            <div class="card-body">
                <?php if (empty($docs)) { ?>
                    <div class="text-muted small">Belum ada data staging. Unggah file import terlebih dahulu.</div>
                <?php } else { ?>
                    <?php if ((int) $summary['error'] > 0) { ?>
                        <div class="alert alert-warning py-2 small">
                            <i class="fa fa-exclamation-triangle"></i>
                            Masih ada <?= (int) $summary['error']; ?> baris error. Simpan final dinonaktifkan sampai seluruh baris valid.
                        </div>
                    <?php } ?>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover" id="tblImportHutang">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>No Dokumen</th>
                                    <th>No Bukti (file)</th>
                                    <th>Tanggal</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Supplier</th>
                                    <th>Valas</th>
                                    <th class="text-end">Kurs</th>
                                    <th class="text-end">Nilai Hutang</th>
                                    <th class="text-end">Nilai Rp</th>
                                    <th>COA Hutang</th>
                                    <th>COA Lawan <span class="fw-normal">(opsional)</span></th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docs as $d) {
                                    $st = $d['status'];
                                    $badge = $statusClass[$st] ?? 'secondary';
                                    $label = $statusLabel[$st] ?? $st;
                                    $detailJson = json_encode($d['details'], JSON_UNESCAPED_UNICODE);
                                ?>
                                    <tr>
                                        <td><?= (int) $d['row_no']; ?></td>
                                        <td>
                                            <?php if ($d['docno'] === '') { ?>
                                                <span class="text-danger fw-semibold">(no bukti kosong)</span>
                                            <?php } else { ?>
                                                <a href="#" class="fw-semibold ih-docno-link btn-detail-doc"
                                                    title="Klik untuk melihat detail jurnal"
                                                    data-docno="<?= esc($d['docno'], 'attr'); ?>"
                                                    data-detail="<?= esc($detailJson, 'attr'); ?>"><?= esc($d['docno']); ?></a>
                                            <?php } ?>
                                        </td>
                                        <td><?= esc($d['source_ref']); ?></td>
                                        <td><?= esc($d['docdate']); ?></td>
                                        <td><?= esc($d['duedate']); ?></td>
                                        <td><?= esc($d['kdsupplier']); ?> - <?= esc($d['nsupplier']); ?></td>
                                        <td><?= esc($d['currcode']); ?></td>
                                        <td class="text-end"><?= number_format((float) $d['kurs'], 2, ',', '.'); ?></td>
                                        <td class="text-end"><?= number_format((float) $d['nilai_hutang'], 2, ',', '.'); ?></td>
                                        <td class="text-end"><?= number_format((float) $d['nilai_rupiah'], 2, ',', '.'); ?></td>
                                        <td><?= esc($d['coa_hutang'] ?? ''); ?></td>
                                        <td><?= ($d['coa_lawan'] ?? '') !== '' ? esc($d['coa_lawan']) : '<span class="text-muted">-</span>'; ?></td>
                                        <td><span class="badge bg-<?= $badge; ?>"><?= esc($label); ?></span></td>
                                        <td class="ih-ket"><?= esc($d['validation_message'] !== '' ? $d['validation_message'] : $d['remarks']); ?></td>
                                        <td>
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-detail-doc"
                                                data-docno="<?= esc($d['docno'], 'attr'); ?>"
                                                data-detail="<?= esc($detailJson, 'attr'); ?>">
                                                <i class="fa fa-bars"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="modalDetailImportHutang" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa fa-bars me-1"></i>Detail Jurnal - <span id="ih-detail-docno"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered" id="tblImportHutangDetail">
                        <thead class="table-light">
                            <tr>
                                <th style="width:60px;">D/K</th>
                                <th>Kode COA</th>
                                <th>Nama COA</th>
                                <th class="text-end">Nilai Rp</th>
                            </tr>
                        </thead>
                        <tbody id="ih-detail-body">
                            <tr><td colspan="4" class="text-center text-muted">-</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="small text-muted">Pratinjau jurnal saldo awal (D = COA lawan, K = COA hutang). COA lawan boleh kosong karena modul ini adalah sistem saldo awal: baris tanpa COA lawan hanya dibukukan sebagai dokumen hutang (<i>sc_trx.ap_hd</i>) tanpa jurnal <span class="fw-semibold">OPENAP</span>. Saat <span class="fw-semibold">Simpan Final</span>, prosedur <i>sc_im.sp_ap_opening_to_ap</i> membuat header hutang di <i>sc_trx.ap_hd</i> dan memposting jurnal <span class="fw-semibold">OPENAP</span> ke <i>sc_trx.transaction_dt</i> untuk baris yang COA lawannya terisi, dengan nomor bukti jurnal yang diisi pada form.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var fmt = function (v) {
        var n = Number(v) || 0;
        return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    var escHtml = function (v) {
        return String(v === null || v === undefined ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    };

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-detail-doc');
        if (!btn) {
            return;
        }
        e.preventDefault();

        var docno = btn.getAttribute('data-docno') || '';
        var detail = [];
        try {
            detail = JSON.parse(btn.getAttribute('data-detail') || '[]');
        } catch (err) {
            detail = [];
        }

        document.getElementById('ih-detail-docno').textContent = docno;

        var html = '';
        if (!detail.length) {
            html = '<tr><td colspan="4" class="text-center text-muted">Detail tidak tersedia.</td></tr>';
        } else {
            detail.forEach(function (row) {
                html += '<tr>'
                    + '<td class="fw-semibold">' + escHtml(row.dk) + '</td>'
                    + '<td>' + escHtml(row.coa) + '</td>'
                    + '<td>' + escHtml(row.nmcoa) + '</td>'
                    + '<td class="text-end">' + fmt(row.nilai) + '</td>'
                    + '</tr>';
            });
        }

        document.getElementById('ih-detail-body').innerHTML = html;

        var modalEl = document.getElementById('modalDetailImportHutang');
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });

    ['docno_jurnal', 'docno_jurnal_simpan'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) {
            return;
        }
        el.addEventListener('input', function () {
            var pos = this.selectionStart;
            this.value = this.value.toUpperCase();
            try {
                this.setSelectionRange(pos, pos);
            } catch (err) {
                /* abaikan browser tanpa dukungan selection */
            }
        });
    });

    var formSimpan = document.getElementById('formSimpanImportHutang');
    if (formSimpan) {
        formSimpan.addEventListener('submit', function (e) {
            var input = document.getElementById('docno_jurnal_simpan');
            var docno = input ? String(input.value || '').trim() : '';
            if (!docno) {
                e.preventDefault();
                window.alert('Nomor bukti jurnal saldo awal wajib diisi.');
                if (input) {
                    input.focus();
                }
                return;
            }
            if (!window.confirm('Simpan final seluruh baris staging, bukukan ke Daftar Hutang, dan posting jurnal saldo awal OPENAP No. ' + docno + '?')) {
                e.preventDefault();
            }
        });
    }

    var formBatal = document.getElementById('formBatalImportHutang');
    if (formBatal) {
        formBatal.addEventListener('submit', function (e) {
            if (!window.confirm('Batalkan batch import ini dan hapus seluruh baris staging?')) {
                e.preventDefault();
            }
        });
    }
})();
</script>

