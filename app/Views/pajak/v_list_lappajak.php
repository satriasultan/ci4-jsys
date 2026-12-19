<?php
/**
 * Laporan Pajak Transaksi - tampilan corporate style.
 * Referensi tema: master/tax/v_list_tax.php (corporate panel, KPI, tabel).
 * Catatan: id/class yang dipakai JavaScript tetap dipertahankan.
 */
$branch        = isset($branch) && is_array($branch) ? $branch : array();
$companyName   = trim((string) ($branch['branchname'] ?? 'PT. JATIM TAMAN STEEL MFG'));
$companyAddr   = trim((string) ($branch['address'] ?? ''));
$printedBy     = trim((string) ($printed_by ?? ''));
?>
<style>
    .lappajak-page {
        --lp-navy:       #1e3a5f;
        --lp-navy-dark:  #152a45;
        --lp-navy-light: #e8eef5;
        --lp-border:     #cbd5e1;
        --lp-border-soft:#e2e8f0;
        --lp-text:       #1e293b;
        --lp-muted:      #64748b;
        --lp-bg:         #f8fafc;
        --lp-amber:      #b45309;
        --lp-teal:       #0f766e;
        --lp-indigo:     #4338ca;
        --lp-slate:      #475569;

        font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
        font-size: 12.5px;
        color: var(--lp-text);
    }
    .lappajak-page .card { margin-bottom: 14px; }
    .lappajak-page .card-header .card-title {
        margin: 0;
        font-size: 12.5px;
        font-weight: 700;
        letter-spacing: .6px;
        text-transform: uppercase;
        color: #ffffff !important;
    }
    .lappajak-page .card-header .card-title > i { margin-right: 7px; opacity: .9; }
    .lappajak-page .card-header .card-tools .badge {
        font-size: 10.5px;
        font-weight: 600;
        letter-spacing: .3px;
        color: #ffffff;
        background: rgba(255, 255, 255, .15);
        border: 1px solid rgba(255, 255, 255, .35);
        padding: .32rem .55rem;
    }
    .lappajak-hidden { display: none !important; }

    /* ---------- MASTHEAD LAPORAN ---------- */
    .lappajak-masthead {
        border: 1px solid var(--lp-border-soft) !important;
        box-shadow: inset 4px 0 0 var(--lp-navy), 0 10px 25px rgba(15, 23, 42, .05) !important;
    }
    .lappajak-masthead > .card-body { padding: 18px 20px; background: #ffffff; }
    .lappajak-masthead-inner {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 18px;
        flex-wrap: wrap;
    }
    .lappajak-identity { display: flex; align-items: flex-start; gap: 14px; }
    .lappajak-logo {
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 20px;
        background: linear-gradient(135deg, var(--lp-navy) 0%, var(--lp-navy-dark) 100%);
        box-shadow: 0 4px 10px rgba(30, 58, 95, .25);
    }
    .lappajak-company {
        font-size: 15px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: var(--lp-text);
    }
    .lappajak-address {
        font-size: 11px;
        color: var(--lp-muted);
        margin-top: 2px;
        max-width: 560px;
        line-height: 1.4;
    }
    .lappajak-doc-title {
        font-size: 17px;
        font-weight: 700;
        letter-spacing: .6px;
        text-transform: uppercase;
        color: var(--lp-navy);
        margin-top: 10px;
    }
    .lappajak-doc-sub { font-size: 11.5px; color: var(--lp-muted); margin-top: 2px; }
    .lappajak-meta {
        min-width: 265px;
        max-width: 340px;
        background: var(--lp-bg);
        border: 1px solid var(--lp-border-soft);
        border-radius: 6px;
        padding: 10px 12px;
    }
    .lappajak-meta-row {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 12px;
        padding: 3px 0;
    }
    .lappajak-meta-label {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: var(--lp-muted);
        white-space: nowrap;
    }
    .lappajak-meta-value {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--lp-text);
        text-align: right;
        line-height: 1.35;
    }
    .lappajak-chip {
        display: inline-block;
        font-size: 9.5px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: #166534;
        background: #dcfce7;
        border: 1px solid #bbf7d0;
        border-radius: 999px;
        padding: 2px 8px;
    }

    /* ---------- FILTER ---------- */
    .lappajak-toolbar > .card-body { padding: 16px 20px; background: #ffffff; }
    .lappajak-page .lappajak-label {
        display: block;
        margin-bottom: 5px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: #475569;
    }
    .lappajak-page .form-control {
        height: 36px;
        font-size: 12.5px;
        color: var(--lp-text);
        border: 1px solid var(--lp-border);
        border-radius: 4px;
    }
    .lappajak-page .form-control:focus {
        border-color: var(--lp-navy);
        box-shadow: 0 0 0 3px rgba(30, 58, 95, .12);
    }
    .lappajak-page .lappajak-help { font-size: 10.5px; color: var(--lp-muted); margin: 4px 0 0; }
    .lappajak-page .btn {
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: .4px;
        text-transform: uppercase;
        border-radius: 4px;
        padding: 8px 16px;
        box-shadow: none;
    }
    .lappajak-page .btn i { margin-right: 5px; }
    .lappajak-page .btn-primary {
        background: var(--lp-navy);
        border-color: var(--lp-navy);
        color: #ffffff;
    }
    .lappajak-page .btn-primary:hover,
    .lappajak-page .btn-primary:focus {
        background: var(--lp-navy-dark);
        border-color: var(--lp-navy-dark);
        color: #ffffff;
    }
    .lappajak-page .btn-default {
        background: #ffffff;
        border: 1px solid var(--lp-border);
        color: #334155;
    }
    .lappajak-page .btn-default:hover { background: #f1f5f9; border-color: #94a3b8; color: #0f172a; }
    .lappajak-hint {
        border: 1px dashed var(--lp-border);
        border-radius: 6px;
        background: #ffffff;
        color: var(--lp-muted);
        font-size: 12px;
        text-align: center;
        padding: 16px;
        margin-bottom: 14px;
    }

    /* ---------- KPI ---------- */
    .lappajak-kpi {
        height: 100%;
        background: #ffffff;
        border: 1px solid var(--lp-border-soft);
        border-top: 3px solid var(--lp-navy);
        border-radius: 8px;
        padding: 12px 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
    }
    .lappajak-kpi.kpi-amber { border-top-color: var(--lp-amber); }
    .lappajak-kpi.kpi-teal  { border-top-color: var(--lp-teal); }
    .lappajak-kpi.kpi-indigo{ border-top-color: var(--lp-indigo); }
    .lappajak-kpi.kpi-slate { border-top-color: var(--lp-slate); }
    .lappajak-kpi-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
    }
    .lappajak-kpi-label {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .6px;
        text-transform: uppercase;
        color: var(--lp-muted);
        line-height: 1.3;
    }
    .lappajak-kpi-icon {
        flex: 0 0 26px;
        width: 26px;
        height: 26px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        color: var(--lp-navy);
        background: var(--lp-navy-light);
    }
    .kpi-amber  .lappajak-kpi-icon { color: var(--lp-amber);  background: #fef3c7; }
    .kpi-teal   .lappajak-kpi-icon { color: var(--lp-teal);   background: #ccfbf1; }
    .kpi-indigo .lappajak-kpi-icon { color: var(--lp-indigo); background: #e0e7ff; }
    .kpi-slate  .lappajak-kpi-icon { color: var(--lp-slate);  background: #e2e8f0; }
    .lappajak-kpi-value {
        margin-top: 6px;
        font-size: 19px;
        font-weight: 700;
        line-height: 1.25;
        color: var(--lp-navy);
        text-align: right;
        font-variant-numeric: tabular-nums;
        word-break: break-word;
    }
    .kpi-amber  .lappajak-kpi-value { color: var(--lp-amber); }
    .kpi-teal   .lappajak-kpi-value { color: var(--lp-teal); }
    .kpi-indigo .lappajak-kpi-value { color: var(--lp-indigo); }
    .kpi-slate  .lappajak-kpi-value { color: var(--lp-slate); }
    .lappajak-kpi-note {
        margin-top: 2px;
        font-size: 10.5px;
        color: var(--lp-muted);
        text-align: right;
    }

    /* ---------- TABEL STATIS ---------- */
    .lappajak-page .lappajak-table {
        width: 100%;
        margin-bottom: 0;
        font-size: 12px;
        border-collapse: collapse;
    }
    .lappajak-page .lappajak-table thead th {
        background: var(--lp-navy) !important;
        color: #ffffff !important;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .4px;
        text-transform: uppercase;
        text-align: center;
        vertical-align: middle;
        padding: 9px 10px;
        border: 1px solid var(--lp-navy) !important;
        white-space: nowrap;
    }
    .lappajak-page .lappajak-table tbody td {
        padding: 7px 10px;
        vertical-align: middle;
        border: 1px solid var(--lp-border-soft);
    }
    .lappajak-page .lappajak-table tbody tr:nth-child(even) td { background: var(--lp-bg); }
    .lappajak-page .lappajak-table tbody tr:hover td { background: #eef4fb; }
    .lappajak-page .lappajak-table tfoot th,
    .lappajak-page .lappajak-table tfoot td {
        padding: 8px 10px;
        background: var(--lp-navy-light) !important;
        color: var(--lp-navy);
        font-size: 12px;
        font-weight: 700;
        border: 1px solid var(--lp-border);
    }
    .lappajak-page .lappajak-table .num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .lappajak-page .lappajak-table .ctr { text-align: center; }
    .lappajak-subtitle {
        margin: 0 0 8px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: var(--lp-navy);
    }
    .lappajak-subtitle i { margin-right: 5px; }
    .lappajak-note {
        padding: 10px 14px;
        border-top: 1px solid var(--lp-border-soft);
        background: #ffffff;
        color: var(--lp-muted);
        font-size: 10.5px;
        line-height: 1.55;
    }
    .lappajak-ppn-status {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 10px;
        padding: 9px 12px;
        border: 1px solid var(--lp-border-soft);
        border-radius: 6px;
        background: var(--lp-bg);
    }
    .lappajak-ppn-status .lappajak-status-label {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: var(--lp-muted);
    }
    .lappajak-status-badge {
        display: inline-block;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .4px;
        text-transform: uppercase;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid transparent;
        white-space: nowrap;
    }
    .lappajak-status-badge.is-kurang { color: #b91c1c; background: #fef2f2; border-color: #fecaca; }
    .lappajak-status-badge.is-lebih  { color: #15803d; background: #f0fdf4; border-color: #bbf7d0; }
    .lappajak-status-badge.is-nihil  { color: #475569; background: #f1f5f9; border-color: #cbd5e1; }

    /* ---------- TABEL DETAIL DATATABLES ---------- */
    .lappajak-page #tablelappajakTrx {
        width: 100% !important;
        margin-bottom: 0;
        font-size: 11.5px;
    }
    .lappajak-page #tablelappajakTrx tbody td { vertical-align: top; }
    .lappajak-page #tablelappajakTrx tfoot th,
    .lappajak-page #tablelappajakTrx tfoot td {
        background: var(--lp-navy-light) !important;
        color: var(--lp-navy) !important;
        font-weight: 700;
        font-size: 11.5px;
        border-top: 2px solid var(--lp-navy) !important;
    }
    .lappajak-page .dataTables_wrapper .dt-buttons { margin-bottom: 8px; }
    .lappajak-page .dataTables_wrapper .dt-buttons .btn { margin-right: 5px; margin-bottom: 5px; }
    .lappajak-page .dataTables_wrapper .dataTables_filter input {
        height: 32px;
        padding: 4px 10px;
        font-size: 12px;
        border: 1px solid var(--lp-border);
        border-radius: 4px;
    }
    .lappajak-page .dataTables_wrapper .dataTables_filter input:focus {
        border-color: var(--lp-navy);
        box-shadow: 0 0 0 3px rgba(30, 58, 95, .12);
        outline: none;
    }
    .lappajak-page .dataTables_wrapper .dataTables_info {
        padding-top: 10px;
        font-size: 11.5px;
        color: var(--lp-muted);
    }
    .lappajak-page .dataTables_wrapper .dataTables_processing {
        top: 0;
        background: #ffffff;
        border: 1px solid var(--lp-border);
        border-radius: 4px;
        color: var(--lp-muted);
        font-size: 12px;
    }
    .lappajak-page .ratakanan { text-align: right; }

    /* ---------- PRINT ---------- */
    @media print {
        @page { size: A4 landscape; margin: 8mm; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        #app-zoom { zoom: 1 !important; }
        .left-sidebar, .topbar, .navbar, .footer, .content-header,
        .lappajak-no-print, .dt-buttons, .dataTables_filter,
        .dataTables_info, .dataTables_paginate, .dataTables_length,
        .dataTables_processing, .lappajak-hint { display: none !important; }
        .page-wrapper, .container-fluid { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        .lappajak-page .card { break-inside: avoid; box-shadow: none !important; border: 1px solid #94a3b8 !important; }
        .lappajak-page .lappajak-masthead { box-shadow: inset 4px 0 0 #1e3a5f !important; }
        .lappajak-page #tablelappajakTrx { font-size: 8.5px; }
        .lappajak-page #tablelappajakTrx thead th { position: static !important; padding: 6px 4px !important; }
        .lappajak-page .lappajak-table { font-size: 9.5px; }
        .lappajak-page .lappajak-kpi-value { font-size: 14px; }
    }
</style>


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
<?php echo isset($message) ? $message : ''; ?>

<div class="lappajak-page" id="lappajakPage">

    <!-- KEPALA LAPORAN -->
    <div class="card lappajak-masthead">
        <div class="card-body">
            <div class="lappajak-masthead-inner">
                <div class="lappajak-identity">
                    <div class="lappajak-logo"><i class="fa fa-file-text-o"></i></div>
                    <div>
                        <div class="lappajak-company"><?= esc($companyName) ?></div>
                        <?php if ($companyAddr !== ''): ?>
                            <div class="lappajak-address"><?= esc($companyAddr) ?></div>
                        <?php endif; ?>
                        <div class="lappajak-doc-title">Laporan Pajak Transaksi</div>
                        <div class="lappajak-doc-sub">Pajak Masukan (Pembelian) &amp; Pajak Keluaran (Penjualan)</div>
                    </div>
                </div>
                <div class="lappajak-meta">
                    <div class="lappajak-meta-row">
                        <span class="lappajak-meta-label">Periode</span>
                        <span class="lappajak-meta-value" id="report-period">Semua Periode</span>
                    </div>
                    <div class="lappajak-meta-row">
                        <span class="lappajak-meta-label">Jenis Laporan</span>
                        <span class="lappajak-meta-value" id="report-type">Pajak Masukan (Pembelian)</span>
                    </div>
                    <div class="lappajak-meta-row">
                        <span class="lappajak-meta-label">Status Dokumen</span>
                        <span class="lappajak-meta-value"><span class="lappajak-chip">POSTED / FINAL (A,F,P)</span></span>
                    </div>
                    <div class="lappajak-meta-row">
                        <span class="lappajak-meta-label">Dicetak</span>
                        <span class="lappajak-meta-value" id="report-printed"><?= esc(date('d-m-Y H:i')) ?><?= $printedBy !== '' ? ' &middot; ' . esc($printedBy) : '' ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER -->
    <div class="card lappajak-toolbar lappajak-no-print">
        <div class="card-header">
            <h3 class="card-title"><i class="fa fa-filter"></i> Filter Laporan Pajak</h3>
            <div class="card-tools">
                <span class="badge badge-light"><i class="fa fa-check-circle"></i> Hanya transaksi POSTED / FINAL (A,F,P) &amp; baris berpajak</span>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                    <label class="lappajak-label" for="typefilter">Tipe Transaksi</label>
                    <select class="form-control input-sm" name="typefilter" id="typefilter">
                        <option value="PEMBELIAN">Pembelian (Pajak Masukan)</option>
                        <option value="PENJUALAN">Penjualan (Pajak Keluaran)</option>
                    </select>
                    <p class="lappajak-help">Pajak masukan dari LPB, pajak keluaran dari invoice penjualan.</p>
                </div>
                <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                    <label class="lappajak-label" for="tglrange">Tanggal Dokumen</label>
                    <input type="text" class="form-control input-sm tglrange" id="tglrange" name="tglrange" value=""
                           data-date-format="dd-mm-yyyy" placeholder="dd-mm-yyyy - dd-mm-yyyy" required>
                    <p class="lappajak-help">Kosongkan untuk menampilkan seluruh periode.</p>
                </div>
                <div class="col-lg-4 col-md-12 d-flex align-items-lg-end align-items-stretch">
                    <div class="w-100 text-lg-right">
                        <button type="button" id="btn-reset" class="btn btn-default btn-sm mr-1">
                            <i class="fa fa-undo"></i> Reset
                        </button>
                        <button type="button" id="btn-filter" class="btn btn-primary btn-sm">
                            <i class="fa fa-search"></i> Tampilkan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="lappajak-hint" id="lappajakHint">
        <i class="fa fa-info-circle"></i>
        Tentukan tipe transaksi dan periode, lalu klik <strong>Tampilkan</strong> untuk memuat laporan.
    </div>

    <!-- RINGKASAN -->
    <div id="wrapperSummary" class="lappajak-hidden">
        <div class="row">
            <div class="col-6 col-md-4 col-xl mb-3">
                <div class="lappajak-kpi">
                    <div class="lappajak-kpi-head">
                        <span class="lappajak-kpi-label">Total DPP</span>
                        <span class="lappajak-kpi-icon"><i class="fa fa-database"></i></span>
                    </div>
                    <div class="lappajak-kpi-value" id="sum-dpp">0,00</div>
                    <div class="lappajak-kpi-note">Dalam IDR</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl mb-3">
                <div class="lappajak-kpi kpi-amber">
                    <div class="lappajak-kpi-head">
                        <span class="lappajak-kpi-label">Total Pajak</span>
                        <span class="lappajak-kpi-icon"><i class="fa fa-percent"></i></span>
                    </div>
                    <div class="lappajak-kpi-value" id="sum-pajak">0,00</div>
                    <div class="lappajak-kpi-note">Dalam IDR</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl mb-3">
                <div class="lappajak-kpi kpi-teal">
                    <div class="lappajak-kpi-head">
                        <span class="lappajak-kpi-label">Total DPP + Pajak</span>
                        <span class="lappajak-kpi-icon"><i class="fa fa-calculator"></i></span>
                    </div>
                    <div class="lappajak-kpi-value" id="sum-total">0,00</div>
                    <div class="lappajak-kpi-note">Dalam IDR</div>
                </div>
            </div>
            <div class="col-6 col-md-6 col-xl mb-3">
                <div class="lappajak-kpi kpi-indigo">
                    <div class="lappajak-kpi-head">
                        <span class="lappajak-kpi-label">Jumlah Dokumen</span>
                        <span class="lappajak-kpi-icon"><i class="fa fa-files-o"></i></span>
                    </div>
                    <div class="lappajak-kpi-value" id="sum-dokumen">0</div>
                    <div class="lappajak-kpi-note">Dokumen unik</div>
                </div>
            </div>
            <div class="col-6 col-md-6 col-xl mb-3">
                <div class="lappajak-kpi kpi-slate">
                    <div class="lappajak-kpi-head">
                        <span class="lappajak-kpi-label">Jumlah Baris Pajak</span>
                        <span class="lappajak-kpi-icon"><i class="fa fa-list-ol"></i></span>
                    </div>
                    <div class="lappajak-kpi-value" id="sum-baris">0</div>
                    <div class="lappajak-kpi-note">Baris detail berpajak</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- REKAP PER KELOMPOK PAJAK -->
            <div class="col-lg-7 mb-3">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa fa-th-list"></i> Rekap per Kelompok Pajak</h3>
                        <div class="card-tools">
                            <span class="badge badge-light">DPP &amp; pajak dalam IDR</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table lappajak-table" id="tableRekapPajak">
                                <thead>
                                    <tr>
                                        <th>Kelompok Pajak</th>
                                        <th class="ctr">Baris</th>
                                        <th class="num">DPP (IDR)</th>
                                        <th class="num">Pajak (IDR)</th>
                                        <th class="num">Total (IDR)</th>
                                    </tr>
                                </thead>
                                <tbody id="rekapBody">
                                    <tr><td colspan="5" class="ctr text-muted">-</td></tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="2">TOTAL</th>
                                        <th class="num" id="rekap-foot-dpp">0,00</th>
                                        <th class="num" id="rekap-foot-pajak">0,00</th>
                                        <th class="num" id="rekap-foot-total">0,00</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="lappajak-note">
                            Baris dengan kode pajak gabungan (mis. PPH22 + PPN) dipecah proporsional sesuai tarif
                            masing-masing kelompok. Total DPP pada kartu ringkasan tidak dijumlahkan dari kolom DPP
                            rekap agar tidak terjadi penghitungan ganda.
                        </div>
                    </div>
                </div>
            </div>

            <!-- POSISI PPN -->
            <div class="col-lg-5 mb-3">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa fa-balance-scale"></i> Posisi PPN Periode</h3>
                        <div class="card-tools">
                            <span class="badge badge-light">SPT Masa PPN</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table lappajak-table" id="tablePosisiPpn">
                                <thead>
                                    <tr>
                                        <th>Uraian</th>
                                        <th class="num">DPP (IDR)</th>
                                        <th class="num">PPN (IDR)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>PPN Keluaran (Penjualan)</td>
                                        <td class="num" id="ppn-kel-dpp">0,00</td>
                                        <td class="num" id="ppn-kel-pajak">0,00</td>
                                    </tr>
                                    <tr>
                                        <td>PPN Masukan (Pembelian)</td>
                                        <td class="num" id="ppn-mas-dpp">0,00</td>
                                        <td class="num" id="ppn-mas-pajak">0,00</td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold">PPN Kurang / (Lebih) Bayar</td>
                                        <td class="num">-</td>
                                        <td class="num font-weight-bold" id="ppn-selisih">0,00</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="lappajak-ppn-status">
                            <span class="lappajak-status-label">Status PPN Masa</span>
                            <span class="lappajak-status-badge is-nihil" id="ppn-status">Nihil</span>
                        </div>
                        <p class="lappajak-help" style="margin-top:8px;">
                            Posisi PPN dihitung dari seluruh transaksi POSTED pada periode terpilih, tidak mengikuti
                            filter kata kunci detail.
                        </p>

                        <div id="wrapperPajakLain" class="lappajak-hidden" style="margin-top:12px;">
                            <div class="lappajak-subtitle"><i class="fa fa-tags"></i> Pajak Selain PPN</div>
                            <div class="table-responsive">
                                <table class="table lappajak-table" id="tablePajakLain">
                                    <thead>
                                        <tr>
                                            <th>Jenis</th>
                                            <th>Kelompok</th>
                                            <th class="num">DPP (IDR)</th>
                                            <th class="num">Pajak (IDR)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="ppnLainBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DETAIL -->
    <div class="row lappajak-hidden" id="wrapperTable">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fa fa-table"></i> Detail Pajak per Transaksi</h3>
                    <div class="card-tools">
                        <span class="badge badge-light">Nilai DPP &amp; pajak dalam IDR</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="tablelappajakTrx" class="table table-bordered table-striped table-sm" style="width:100%;" cellspacing="0">
                            <thead class="text-center">
                                <tr>
                                    <th style="min-width:130px;">No. Dokumen</th>
                                    <th style="min-width:80px;">Tanggal</th>
                                    <th style="min-width:90px;">Jatuh Tempo</th>
                                    <th style="min-width:90px;">Kode Perusahaan</th>
                                    <th style="min-width:180px;">Nama Perusahaan</th>
                                    <th style="min-width:120px;">NPWP</th>
                                    <th style="min-width:180px;">Alamat</th>
                                    <th style="min-width:110px;">ID Barang</th>
                                    <th style="min-width:160px;">Nama Barang</th>
                                    <th style="min-width:70px;">Qty</th>
                                    <th style="min-width:50px;">Unit</th>
                                    <th style="min-width:75px;">Kode Pajak</th>
                                    <th style="min-width:90px;">Kelompok Pajak</th>
                                    <th style="min-width:60px;">Tarif (%)</th>
                                    <th style="min-width:60px;">Currency</th>
                                    <th style="min-width:70px;">Kurs</th>
                                    <th style="min-width:110px;">Harga Satuan (Valas)</th>
                                    <th style="min-width:120px;">DPP (IDR)</th>
                                    <th style="min-width:120px;">Pajak (IDR)</th>
                                    <th style="min-width:130px;">DPP + Pajak (IDR)</th>
                                    <th style="min-width:130px;">No. Faktur Pajak</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                            <tfoot>
                                <tr class="font-weight-bold">
                                    <th colspan="17" class="text-right">TOTAL</th>
                                    <th class="text-right" id="foot-dpp">0,00</th>
                                    <th class="text-right" id="foot-pajak">0,00</th>
                                    <th class="text-right" id="foot-total">0,00</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="lappajak-note">
                        DPP = nilai konversi IDR setelah diskon sebelum pajak. Pajak = nilai pajak baris sesuai kode
                        pajak. Harga satuan ditampilkan dalam mata uang dokumen. No. faktur pajak diambil dari dokumen
                        LPB (pembelian).
                    </div>
                </div>
            </div>
        </div>
    </div>

</div><!-- /lappajak-page -->

<script type="application/javascript" src="<?= base_url('assets/pagejs/pajak/lappajak.js') ?>"></script>
<script type="text/javascript">
    $(function() {
        if ($.fn.daterangepicker) {
            $(".tglrange").daterangepicker({
                autoUpdateInput: false,
                locale: {
                    cancelLabel: 'Clear'
                }
            });

            $(".tglrange").on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('DD-MM-YYYY') + ' - ' + picker.endDate.format('DD-MM-YYYY'));
                if (typeof lappajakHeaderSync === 'function') {
                    lappajakHeaderSync();
                }
                if (typeof lappajakReloadIfReady === 'function') {
                    lappajakReloadIfReady();
                }
            });

            $(".tglrange").on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
                if (typeof lappajakHeaderSync === 'function') {
                    lappajakHeaderSync();
                }
                if (typeof lappajakReloadIfReady === 'function') {
                    lappajakReloadIfReady();
                }
            });
        }

        $('#typefilter').on('change', function () {
            if (typeof lappajakHeaderSync === 'function') {
                lappajakHeaderSync();
            }
            if (typeof lappajakReloadIfReady === 'function') {
                lappajakReloadIfReady();
            }
        });

        if (typeof lappajakHeaderSync === 'function') {
            lappajakHeaderSync();
        }
    });
</script>








