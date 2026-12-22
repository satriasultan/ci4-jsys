<?php /* Tutup Buku Bulanan - tampilan ringkas */ ?>

<style>
    .ptb-wrap { --ptb-ink:#102a43; --ptb-muted:#6b7785; --ptb-line:#e3e8ee; --ptb-navy:#12314f; }
    .ptb-wrap .ptb-panel {
        background:#fff; border:1px solid var(--ptb-line); border-radius:6px;
        box-shadow:0 1px 2px rgba(16,24,40,.04); margin-bottom:18px;
    }
    .ptb-wrap .ptb-panel-head {
        padding:13px 18px; border-bottom:1px solid #eef1f5;
        display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;
    }
    .ptb-wrap .ptb-panel-title {
        margin:0; font-size:12.5px; font-weight:700; letter-spacing:.08em;
        text-transform:uppercase; color:#243b53;
    }
    .ptb-wrap .ptb-panel-body { padding:18px; }
    .ptb-wrap .ptb-field label {
        display:block; margin-bottom:4px; font-size:10.5px; font-weight:700;
        letter-spacing:.07em; text-transform:uppercase; color:var(--ptb-muted);
    }
    .ptb-wrap .ptb-kpi {
        border:1px solid var(--ptb-line); border-radius:6px; background:#fbfcfd;
        padding:11px 13px; height:100%;
    }
    .ptb-wrap .ptb-kpi-label {
        display:block; font-size:10px; font-weight:700; letter-spacing:.07em;
        text-transform:uppercase; color:var(--ptb-muted); margin-bottom:2px;
    }
    .ptb-wrap .ptb-kpi-value {
        display:block; font-size:15px; font-weight:700; color:var(--ptb-ink);
        font-variant-numeric:tabular-nums; word-break:break-word;
    }
    .ptb-wrap .ptb-kpi-value.is-money { text-align:right; }
    .ptb-wrap .ptb-kpi-note { display:block; margin-top:2px; font-size:10.5px; color:#8a97a6; }
    .ptb-wrap .ptb-status {
        display:inline-block; padding:4px 10px; border-radius:3px; font-size:11px;
        font-weight:700; letter-spacing:.06em; text-transform:uppercase;
        border:1px solid transparent;
    }
    .ptb-wrap .ptb-status.is-open     { background:#eef6ee; color:#1f6b3a; border-color:#d6e8d9; }
    .ptb-wrap .ptb-status.is-closed   { background:#fbecec; color:#9f1c1c; border-color:#f0d4d4; }
    .ptb-wrap .ptb-status.is-progress { background:#fff6e5; color:#8a5a00; border-color:#f0e0bf; }
    .ptb-wrap .ptb-period-range { font-size:12px; color:var(--ptb-muted); }

    .ptb-wrap .ptb-table { margin:0; }
    .ptb-wrap .ptb-table thead th {
        background:#f7f9fb; border-color:var(--ptb-line); color:#52606d;
        font-size:10.5px; font-weight:700; letter-spacing:.05em; text-transform:uppercase;
        padding:8px 10px; white-space:nowrap;
    }
    .ptb-wrap .ptb-table tbody td {
        border-color:#eef1f5; padding:7px 10px; font-size:12.5px;
        color:#243b53; vertical-align:middle;
    }
    .ptb-wrap .ptb-table tfoot th {
        border-color:#eef1f5; padding:8px 10px; font-size:12.5px; background:#fbfcfd;
    }
    .ptb-wrap .ptb-money { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .ptb-wrap .ptb-strong { font-weight:700; }
    .ptb-wrap .ptb-scroll { max-height:360px; overflow:auto; }

    .ptb-wrap .ptb-badge {
        display:inline-block; min-width:56px; text-align:center; padding:3px 8px;
        border-radius:3px; font-size:10.5px; font-weight:700; letter-spacing:.05em;
        text-transform:uppercase;
    }
    .ptb-wrap .ptb-badge.is-pass { background:#eef6ee; color:#1f6b3a; }
    .ptb-wrap .ptb-badge.is-fail { background:#fbecec; color:#9f1c1c; }
    .ptb-wrap .ptb-badge.is-warn { background:#fff6e5; color:#8a5a00; }
    .ptb-wrap .ptb-badge.is-idle { background:#eef1f5; color:#52606d; }

    .ptb-wrap .ptb-summary { border:1px solid var(--ptb-line); border-radius:6px; overflow:hidden; }
    .ptb-wrap .ptb-summary-row {
        display:flex; justify-content:space-between; gap:10px; padding:7px 12px;
        font-size:12.5px; border-bottom:1px solid #eef1f5;
    }
    .ptb-wrap .ptb-summary-row:last-child { border-bottom:0; }
    .ptb-wrap .ptb-summary-row.is-total { background:#f7f9fb; font-weight:700; color:var(--ptb-ink); }
    .ptb-wrap .ptb-summary-label { color:#52606d; }
    .ptb-wrap .ptb-summary-value { font-variant-numeric:tabular-nums; white-space:nowrap; }

    .ptb-wrap .btn-ptb {
        background:var(--ptb-navy); border-color:var(--ptb-navy); color:#fff;
        font-weight:600; letter-spacing:.03em; border-radius:4px;
    }
    .ptb-wrap .btn-ptb:hover, .ptb-wrap .btn-ptb:focus { background:#0c2439; border-color:#0c2439; color:#fff; }
    .ptb-wrap .btn-ptb:disabled { background:#9aa8b6; border-color:#9aa8b6; }
    .ptb-wrap .btn-ptb-ghost {
        background:#fff; border:1px solid #b9c4d0; color:#334e68;
        font-weight:600; letter-spacing:.03em; border-radius:4px;
    }
    .ptb-wrap .btn-ptb-ghost:hover { background:#f5f7fa; color:#102a43; }

    .ptb-wrap .ptb-result { border:1px solid var(--ptb-line); border-radius:6px; padding:14px 16px; background:#fbfcfd; }
    .ptb-wrap .ptb-result.is-success { border-color:#d6e8d9; background:#f5faf6; }
    .ptb-wrap .ptb-result.is-danger  { border-color:#f0d4d4; background:#fdf6f6; }
    .ptb-wrap .ptb-result-title { font-size:13px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; }
    .ptb-wrap .ptb-result-meta { margin-top:4px; font-size:12px; color:var(--ptb-muted); }
    .ptb-wrap .ptb-hint { font-size:11.5px; color:var(--ptb-muted); }
    .ptb-wrap .ptb-badge.is-clickable { cursor:pointer; text-decoration:underline dotted; text-underline-offset:2px; }
    .ptb-wrap .ptb-issue-head { font-size:11px; font-weight:700; letter-spacing:.07em; text-transform:uppercase; color:#52606d; margin:0 0 6px; }
    .ptb-wrap .ptb-issue-block { margin-bottom:18px; }
    .ptb-wrap .ptb-issue-block:last-child { margin-bottom:0; }
</style>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><?php echo ucwords(strtolower(trim($title))); ?></h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <div class="float-right" style="margin-right: 10px;vertical-align:middle;padding-top: 0.7%;"><i style="color:transparent;"><?php echo $t; ?></i> Menu ID <?php echo $version; ?></div>
                    <input type="hidden" id="classmenu" value="<?= str_replace('.', '_', $kodemenu) ?>">
                    <?php foreach ($y as $y1) { ?>
                        <?php if (trim($y1->kodemenu) != trim($kodemenu)) { ?>
                            <li class="breadcrumb-item"><a href="<?php echo base_url(trim($y1->linkmenu)); ?>"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></a></li>
                        <?php } else { ?>
                            <li class="breadcrumb-item active"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></li>
                        <?php } ?>
                    <?php } ?>
                </ol>
            </div>
        </div>
    </div>
</div>

<?php
$bulanList = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$statusClosing = isset($current['status_closing']) ? strtoupper(trim($current['status_closing'])) : 'OPEN';
$statusClass = 'is-open';
if ($statusClosing === 'CLOSED') { $statusClass = 'is-closed'; }
if ($statusClosing === 'CHECKING' || $statusClosing === 'REVIEW' || $statusClosing === 'REOPENED') { $statusClass = 'is-progress'; }
?>

<div class="ptb-wrap">
    <?= isset($message) ? $message : '' ?>

    <div class="ptb-panel">
        <div class="ptb-panel-head">
            <h3 class="ptb-panel-title">Periode Tutup Buku</h3>
            <span class="ptb-status <?= $statusClass ?>" id="ptbStatus"><?= $statusClosing ?></span>
        </div>
        <div class="ptb-panel-body">
            <div class="row align-items-end">
                <div class="col-md-3 mb-2 ptb-field">
                    <label>Bulan</label>
                    <select class="form-control form-control-sm" id="ptbBulan">
                        <?php foreach ($bulanList as $no => $nm) { ?>
                            <option value="<?= (int) $no ?>" <?= ((int) $no === (int) $defaultBulan) ? 'selected' : '' ?>><?= $nm ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2 ptb-field">
                    <label>Tahun</label>
                    <input type="number" class="form-control form-control-sm" id="ptbTahun" min="2000" max="2100" value="<?= (int) $defaultTahun ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <button type="button" class="btn btn-ptb btn-sm w-100" id="btnPilihPeriode">Tampilkan</button>
                </div>
                <div class="col-md-5 mb-2 text-right">
                    <div class="ptb-period-range" id="ptbRange">-</div>
                </div>
            </div>

            <input type="hidden" id="ptbPeriode" value="<?= htmlspecialchars($periode) ?>">
            <input type="hidden" id="ptbApprover" value="<?= htmlspecialchars($namalogin) ?>">

            <div class="row mt-2">
                <div class="col-lg-3 col-md-6 mb-2">
                    <div class="ptb-kpi">
                        <span class="ptb-kpi-label">Pendapatan</span>
                        <span class="ptb-kpi-value is-money" id="ptbKpiPendapatan">0,00</span>
                        <span class="ptb-kpi-note">Mutasi periode</span>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-2">
                    <div class="ptb-kpi">
                        <span class="ptb-kpi-label">HPP &amp; Biaya</span>
                        <span class="ptb-kpi-value is-money" id="ptbKpiBeban">0,00</span>
                        <span class="ptb-kpi-note">Mutasi periode</span>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-2">
                    <div class="ptb-kpi">
                        <span class="ptb-kpi-label">Laba / Rugi Periode</span>
                        <span class="ptb-kpi-value is-money" id="ptbKpiLaba">0,00</span>
                        <span class="ptb-kpi-note">Sebelum penutupan</span>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-2">
                    <div class="ptb-kpi">
                        <span class="ptb-kpi-label">Saldo Laba/Rugi Berjalan</span>
                        <span class="ptb-kpi-value is-money" id="ptbKpiSaldo">0,00</span>
                        <span class="ptb-kpi-note">Posisi sebelum closing</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="ptb-panel">
        <div class="ptb-panel-head">
            <h3 class="ptb-panel-title">Pratinjau Jurnal Penutup</h3>
            <span class="ptb-badge is-idle" id="ptbPreviewBadge">BELUM DIVALIDASI</span>
        </div>
        <div class="ptb-panel-body">
            <div id="ptbCheckWrap" class="d-none mb-3">
                <table class="table ptb-table">
                    <thead>
                        <tr>
                            <th>Pemeriksaan</th>
                            <th style="width:150px;">Nilai</th>
                            <th style="width:90px;" class="text-center">Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody id="ptbCheckBody"></tbody>
                </table>
            </div>

            <div class="row">
                <div class="col-lg-8 mb-3">
                    <div class="ptb-scroll">
                        <table class="table ptb-table">
                            <thead>
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th style="width:120px;">Akun</th>
                                    <th>Nama Perkiraan</th>
                                    <th style="width:150px;" class="ptb-money">Debit</th>
                                    <th style="width:150px;" class="ptb-money">Kredit</th>
                                </tr>
                            </thead>
                            <tbody id="ptbPreviewBody">
                                <tr><td colspan="5" class="text-center ptb-hint">Klik Validasi untuk menampilkan pratinjau jurnal.</td></tr>
                            </tbody>
                            <tfoot>
                                <tr class="ptb-strong">
                                    <th colspan="3" class="text-right">TOTAL</th>
                                    <th class="ptb-money" id="ptbPreviewDebet">0,00</th>
                                    <th class="ptb-money" id="ptbPreviewKredit">0,00</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="col-lg-4 mb-3">
                    <div class="ptb-summary mb-3" id="ptbSummary">
                        <div class="ptb-summary-row"><span class="ptb-summary-label">Pendapatan</span><span class="ptb-summary-value" id="ptbSumPendapatan">0,00</span></div>
                        <div class="ptb-summary-row"><span class="ptb-summary-label">HPP</span><span class="ptb-summary-value" id="ptbSumHpp">0,00</span></div>
                        <div class="ptb-summary-row"><span class="ptb-summary-label">Biaya</span><span class="ptb-summary-value" id="ptbSumBiaya">0,00</span></div>
                        <div class="ptb-summary-row"><span class="ptb-summary-label">Pendapatan Lainnya</span><span class="ptb-summary-value" id="ptbSumPendapatanLain">0,00</span></div>
                        <div class="ptb-summary-row"><span class="ptb-summary-label">Biaya Lainnya</span><span class="ptb-summary-value" id="ptbSumBiayaLain">0,00</span></div>
                        <div class="ptb-summary-row is-total"><span>Laba / Rugi</span><span class="ptb-summary-value" id="ptbSumLaba">0,00</span></div>
                        <div class="ptb-summary-row"><span class="ptb-summary-label">Saldo laba/rugi berjalan</span><span class="ptb-summary-value" id="ptbE331Before">0,00</span></div>
                        <div class="ptb-summary-row"><span class="ptb-summary-label">Setelah closing</span><span class="ptb-summary-value" id="ptbE331After">0,00</span></div>
                        <div class="ptb-summary-row"><span class="ptb-summary-label">Akun ditutup</span><span class="ptb-summary-value" id="ptbSumAkun">0</span></div>
                    </div>

                    <button type="button" class="btn btn-ptb-ghost btn-sm w-100 mb-2" id="btnValidasi">Validasi</button>
                    <button type="button" class="btn btn-ptb w-100" id="btnProses" disabled>Proses Tutup Buku</button>
                    <button type="button" class="btn btn-link btn-sm w-100 mt-1 text-muted" id="btnReopen" disabled>Buka kembali periode</button>
                </div>
            </div>

            <div id="ptbResultWrap" class="d-none">
                <div id="ptbResult" class="ptb-result mb-3"></div>
                <table class="table ptb-table">
                    <thead>
                        <tr>
                            <th>Keterangan</th>
                            <th style="width:220px;" class="ptb-money">Saldo Akhir Periode</th>
                            <th style="width:220px;" class="ptb-money">Saldo Awal Berikutnya</th>
                        </tr>
                    </thead>
                    <tbody id="ptbResultRekonBody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPtbIssue" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background:#12314f;">
                    <h5 class="modal-title" id="ptbIssueTitle" style="color:#fff;font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;">Jurnal Bermasalah</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="ptbIssueBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="application/javascript" src="<?= base_url('assets/pagejs/tools/ptb.js') ?>"></script>
<script type="text/javascript">
    $(function () { ptbInit(); });
</script>