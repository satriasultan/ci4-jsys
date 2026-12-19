<?php
/**
 * Rebalance Tools (menu I.T.D.99)
 * Koreksi nilai persediaan: penerimaan, pengeluaran, pemakaian, produksi.
 */
$flash       = session()->getFlashdata('message');
$procReady   = (bool) ($procedure['ready'] ?? false);
$scopes      = $scopes ?? ['ALL'];
$scopeOpts   = $scope_options ?? [];
$allScope    = in_array('ALL', $scopes, true);
$periode     = $periode ?? '';
$bounds      = $periode_bounds ?? null;
$wantPreview = ! empty($want_preview);
$postCheck   = $post_check ?? null;

$kursProcReady = (bool) ($kurs_procedure['ready'] ?? false);
$kursRows      = $kurs_rows ?? [];
$kursSummary   = $kurs_summary ?? [];
$wantKursPre   = ! empty($kurs_preview);
$kursError     = $kurs_error ?? '';
$kursRunUrl    = $kurs_run_url ?? base_url('tools/rebalancetools/run-kurs');
$fmtKurs       = static fn ($v) => number_format((float) $v, 6, ',', '.');

$jurnalProcReady = (bool) ($jurnal_procedure['ready'] ?? false);
$jurnalRows      = $jurnal_rows ?? [];
$jurnalSummary   = $jurnal_summary ?? [];
$wantJurnalPre   = ! empty($jurnal_preview);
$jurnalError     = $jurnal_error ?? '';
$jurnalRunUrl    = $jurnal_run_url ?? base_url('tools/rebalancetools/run-jurnal');
$fmtQty      = static fn ($v) => number_format((float) $v, 4, ',', '.');
$fmtMoney    = static fn ($v) => number_format((float) $v, 2, ',', '.');
$fmtPrice    = static fn ($v) => number_format((float) $v, 4, ',', '.');

$badgeStatus = static function (string $status): string {
    if ($status === 'SESUAI') {
        return 'rt-badge-ok';
    }
    if ($status === 'BEDA_HPP' || $status === 'BEDA_PENERIMAAN') {
        return 'rt-badge-danger';
    }
    if (str_starts_with($status, 'LEWATI_TRANSFER')) {
        return 'rt-badge-muted';
    }
    if (str_starts_with($status, 'LEWATI_') || str_starts_with($status, 'TANPA_')) {
        return 'rt-badge-warn';
    }

    return 'rt-badge-muted';
};
?>
<style>
/* =====================================================================
   REBALANCE TOOLS - CORPORATE THEME (BOOTSTRAP 5)
   Semua aturan di-scope ke .rt-page agar tidak mengubah halaman lain.
   ===================================================================== */
.rt-page {
    --rt-navy: #0f2747;
    --rt-navy-2: #17457a;
    --rt-blue: #0042c3;
    --rt-blue-soft: #e8f0ff;
    --rt-border: #dbe3ef;
    --rt-border-soft: #eef2f8;
    --rt-text: #0f172a;
    --rt-slate: #334155;
    --rt-muted: #64748b;
    --rt-bg: #f6f8fc;
    --rt-ok: #0f7b4f;
    --rt-ok-soft: #e8f7ef;
    --rt-danger: #b42318;
    --rt-danger-soft: #fdecea;
    --rt-warn: #9a6700;
    --rt-warn-soft: #fff7e6;
    color: var(--rt-text);
    padding-bottom: 1.25rem;
    font-size: 13.5px;
}
.rt-page .row { --bs-gutter-x: 1rem; --bs-gutter-y: 1rem; }

/* ---------------- HERO / PAGE HEAD ---------------- */
.rt-hero {
    position: relative;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, .08);
    border-radius: 16px;
    padding: 18px 22px;
    margin-bottom: 1rem;
    color: #fff;
    background:
        radial-gradient(900px 220px at 100% 0%, rgba(67, 128, 255, .35), transparent 60%),
        linear-gradient(135deg, #0b1f3a 0%, #10365f 55%, #17457a 100%);
    box-shadow: 0 14px 30px rgba(15, 39, 71, .18);
}
.rt-hero::after {
    content: "";
    position: absolute;
    inset: 0;
    background-image: linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px);
    background-size: 28px 28px;
    pointer-events: none;
    opacity: .5;
}
.rt-hero > * { position: relative; z-index: 1; }
.rt-hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .14em;
    text-transform: uppercase;
    color: #b9d3ff;
    margin-bottom: .35rem;
}
.rt-hero-title {
    margin: 0;
    font-size: 1.5rem;
    font-weight: 700;
    letter-spacing: -.01em;
    color: #fff;
}
.rt-hero-sub { color: #cfe0ff; font-size: 12.5px; margin-top: .25rem; }
.rt-version {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: 4px 10px;
    border: 1px solid rgba(255,255,255,.22);
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
    color: #eaf2ff;
    background: rgba(255,255,255,.08);
    white-space: nowrap;
}
.rt-page .rt-qtools-btn {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: 6px 12px;
    border: 1px solid rgba(255,255,255,.4);
    border-radius: 9px;
    background: rgba(255,255,255,.13);
    color: #fff;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.2;
    text-decoration: none;
    white-space: nowrap;
    box-shadow: 0 5px 14px rgba(0, 0, 0, .12);
    transition: background .15s ease, border-color .15s ease, transform .15s ease;
}
.rt-page .rt-qtools-btn:hover,
.rt-page .rt-qtools-btn:focus {
    background: rgba(255,255,255,.22);
    border-color: rgba(255,255,255,.7);
    color: #fff;
    text-decoration: none;
    transform: translateY(-1px);
}
.rt-page .rt-qtools-btn i { color: #b9d3ff; }
.rt-page .rt-breadcrumb {
    background: transparent;
    padding: 0;
    margin: .45rem 0 0;
    font-size: 12px;
    --bs-breadcrumb-divider-color: rgba(255,255,255,.55);
}
.rt-page .rt-breadcrumb .breadcrumb-item a { color: #cfe0ff; text-decoration: none; }
.rt-page .rt-breadcrumb .breadcrumb-item a:hover { color: #fff; text-decoration: underline; }
.rt-page .rt-breadcrumb .breadcrumb-item.active { color: #fff; font-weight: 600; }
.rt-page .rt-breadcrumb .breadcrumb-item + .breadcrumb-item::before { color: rgba(255,255,255,.5); }

/* ---------------- SECTION RIBBON ---------------- */
.rt-section {
    display: flex;
    align-items: center;
    gap: .75rem;
    margin: 1.35rem 0 .65rem;
}
.rt-section-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--rt-navy), var(--rt-blue));
    color: #fff;
    font-size: 15px;
    box-shadow: 0 6px 14px rgba(0, 66, 195, .22);
    flex: 0 0 auto;
}
.rt-section-title { margin: 0; font-size: 1rem; font-weight: 700; color: var(--rt-navy); }
.rt-section-desc { margin: 0; font-size: 12px; color: var(--rt-muted); }
.rt-step {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: 3px 9px;
    border-radius: 999px;
    background: var(--rt-blue-soft);
    border: 1px solid #c9d9ff;
    color: var(--rt-blue);
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: .05em;
    text-transform: uppercase;
    white-space: nowrap;
}

/* ---------------- CARDS ---------------- */
.rt-page .card {
    border: 1px solid var(--rt-border);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 8px 22px rgba(15, 39, 71, .06);
    overflow: hidden;
}
.rt-page .card-header {
    background: linear-gradient(135deg, #0f2747, #17457a) !important;
    border-bottom: 1px solid rgba(255, 255, 255, .06) !important;
    padding: 11px 16px !important;
    min-height: 46px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    flex-wrap: wrap;
}
.rt-page .card-header .card-title,
.rt-page .card-header h3 {
    color: #fff !important;
    font-size: 13.5px !important;
    font-weight: 600;
    letter-spacing: .01em;
    margin: 0;
}
.rt-page .card-header .card-title i,
.rt-page .card-header h3 i { color: #9ec5ff; margin-right: .35rem; }
.rt-page .card-body { padding: 16px; }
.rt-page .card-footer {
    background: #f8fafc;
    border-top: 1px solid var(--rt-border-soft);
    padding: 11px 16px;
}
.rt-page .rt-accent-danger.card { border-top: 3px solid var(--rt-danger); }
.rt-page .rt-accent-info.card { border-top: 3px solid #0b6bcb; }
.rt-page .rt-accent-primary.card { border-top: 3px solid var(--rt-blue); }
.rt-page .rt-accent-secondary.card { border-top: 3px solid var(--rt-slate); }

/* ---------------- FORMS (BS5) ---------------- */
.rt-page .form-label { font-size: 12px; font-weight: 700; color: var(--rt-slate); margin-bottom: .3rem; }
.rt-page .form-control,
.rt-page .form-select {
    border-radius: 9px;
    border: 1px solid #cfd9e8;
    font-size: 13px;
    padding: .5rem .7rem;
    color: var(--rt-text);
    box-shadow: none;
}
.rt-page .form-control:focus,
.rt-page .form-select:focus {
    border-color: var(--rt-blue);
    box-shadow: 0 0 0 .2rem rgba(0, 66, 195, .12);
}
.rt-page .form-check-input:checked { background-color: var(--rt-blue); border-color: var(--rt-blue); }
.rt-page .form-check-label { font-size: 12.5px; color: var(--rt-slate); }
.rt-page .form-text { font-size: 11.5px; color: var(--rt-muted); }
.rt-page .scope-box {
    border: 1px solid var(--rt-border);
    border-radius: 11px;
    padding: 11px 13px;
    background: #fbfcfe;
}
.rt-page .scope-box .form-check { margin-bottom: .35rem; }
.rt-page .scope-box .form-check:last-child { margin-bottom: 0; }

/* ---------------- KPI / STAT CHIPS ---------------- */
.rt-page .stat-chip {
    display: block;
    height: 100%;
    border: 1px solid var(--rt-border);
    border-left: 3px solid #94a3b8;
    border-radius: 11px;
    padding: 10px 13px;
    background: #fff;
    min-height: 78px;
    box-shadow: 0 2px 6px rgba(15, 39, 71, .04);
}
.rt-page .stat-chip .lbl {
    display: block;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: .07em;
    text-transform: uppercase;
    color: var(--rt-muted);
    margin-bottom: 3px;
}
.rt-page .stat-chip .val {
    display: block;
    font-size: 17px;
    font-weight: 700;
    color: var(--rt-navy);
    line-height: 1.3;
    font-variant-numeric: tabular-nums;
}
.rt-page .stat-chip .sub { display: block; font-size: 11px; color: var(--rt-muted); margin-top: 2px; }
.rt-page .stat-chip.is-info { border-left-color: #0b6bcb; background: #f7fbff; }
.rt-page .stat-chip.is-success { border-left-color: var(--rt-ok); background: #f6fcf9; }
.rt-page .stat-chip.is-danger { border-left-color: var(--rt-danger); background: #fffafa; }
.rt-page .stat-chip.is-warning { border-left-color: #b7791f; background: #fffcf5; }

/* ---------------- BADGES ---------------- */
.rt-page .rt-badge {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: .03em;
    border: 1px solid transparent;
    line-height: 1.5;
    white-space: nowrap;
}
.rt-page .rt-badge-ok { color: var(--rt-ok); background: var(--rt-ok-soft); border-color: #c4e8d5; }
.rt-page .rt-badge-danger { color: var(--rt-danger); background: var(--rt-danger-soft); border-color: #f5c9c4; }
.rt-page .rt-badge-warn { color: var(--rt-warn); background: var(--rt-warn-soft); border-color: #f0dfb2; }
.rt-page .rt-badge-info { color: #0b5cad; background: #eaf3ff; border-color: #c7dcf8; }
.rt-page .rt-badge-primary { color: #fff; background: var(--rt-blue); border-color: var(--rt-blue); }
.rt-page .rt-badge-muted { color: var(--rt-slate); background: #eef2f7; border-color: #d8e0ea; }

/* ---------------- BUTTONS ---------------- */
.rt-page .btn {
    border-radius: 9px;
    font-weight: 600;
    font-size: 12.5px;
    padding: .45rem .9rem;
    box-shadow: none;
}
.rt-page .btn-sm { font-size: 11.5px; padding: .3rem .6rem; }
.rt-page .rt-btn-primary { background: var(--rt-blue); border-color: var(--rt-blue); color: #fff; }
.rt-page .rt-btn-primary:hover,
.rt-page .rt-btn-primary:focus { background: #00359d; border-color: #00359d; color: #fff; }
.rt-page .rt-btn-info { background: #0b6bcb; border-color: #0b6bcb; color: #fff; }
.rt-page .rt-btn-info:hover,
.rt-page .rt-btn-info:focus { background: #0958a8; border-color: #0958a8; color: #fff; }
.rt-page .rt-btn-danger { background: var(--rt-danger); border-color: var(--rt-danger); color: #fff; }
.rt-page .rt-btn-danger:hover,
.rt-page .rt-btn-danger:focus { background: #8f1b12; border-color: #8f1b12; color: #fff; }
.rt-page .btn-outline-secondary { border-color: #cbd5e1; color: var(--rt-slate); }
.rt-page .btn-outline-secondary:hover { background: #eef2f7; color: var(--rt-navy); }
.rt-page .btn:disabled { opacity: .55; }

/* ---------------- TABLES + DATATABLES ---------------- */
.rt-page .rt-table-wrap {
    border: 1px solid var(--rt-border);
    border-radius: 12px;
    background: #fff;
    max-height: 540px;
    overflow: auto;
}
.rt-page .rt-table-wrap table { margin-bottom: 0; }
.rt-page table.dataTable {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0;
    font-size: 12px;
    margin: 0 !important;
}
.rt-page table.dataTable thead th {
    background: linear-gradient(135deg, #0f2747, #17457a) !important;
    color: #fff !important;
    font-size: 10.5px !important;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    text-align: center;
    padding: 9px 8px !important;
    border-color: rgba(255,255,255,.14) !important;
    vertical-align: middle;
    white-space: nowrap;
    position: sticky;
    top: 0;
    z-index: 2;
}
.rt-page table.dataTable tbody td {
    font-size: 12px;
    vertical-align: middle;
    border-color: var(--rt-border-soft) !important;
    padding: 6px 8px !important;
    white-space: nowrap;
}
.rt-page table.dataTable tbody td.text-end,
.rt-page table.dataTable tbody td.text-end { font-variant-numeric: tabular-nums; }
.rt-page table.dataTable tbody tr:nth-child(even) { background: #f9fbfe; }
.rt-page table.dataTable tbody tr:hover { background: #eff6ff !important; }
.rt-page table.dataTable tfoot td,
.rt-page table.dataTable tfoot th {
    background: #eef4fc !important;
    color: var(--rt-navy);
    font-weight: 700;
    border-color: var(--rt-border) !important;
    font-size: 12px;
}
.rt-page .table > :not(caption) > * > * { padding: .45rem .5rem; }
.rt-page .dataTables_wrapper { font-size: 12px; }
.rt-page .dataTables_wrapper .dataTables_length select,
.rt-page .dataTables_wrapper .dataTables_filter input {
    border: 1px solid #cfd9e8;
    border-radius: 8px;
    padding: .3rem .5rem;
    font-size: 12px;
    color: var(--rt-text);
    box-shadow: none;
}
.rt-page .dataTables_wrapper .dataTables_filter input { min-width: 220px; }
.rt-page .dataTables_wrapper .dataTables_info,
.rt-page .dataTables_wrapper .dataTables_length,
.rt-page .dataTables_wrapper .dataTables_filter { font-size: 11.5px; color: var(--rt-muted); }
.rt-page .dataTables_wrapper .pagination { margin: 0; --bs-pagination-font-size: 11.5px; }
.rt-page .dataTables_wrapper .pagination .page-link {
    color: var(--rt-blue);
    border-color: var(--rt-border);
    padding: .25rem .55rem;
}
.rt-page .dataTables_wrapper .pagination .active .page-link {
    background: var(--rt-blue);
    border-color: var(--rt-blue);
    color: #fff;
}
.rt-page .rt-dt-top,
.rt-page .rt-dt-bottom { gap: .5rem; padding: .55rem .7rem; }
.rt-page .rt-dt-top { border-bottom: 1px solid var(--rt-border-soft); }
.rt-page .rt-dt-bottom { border-top: 1px solid var(--rt-border-soft); }

/* ---------------- ALERTS / NOTES ---------------- */
.rt-page .alert { border: 1px solid; border-radius: 11px; font-size: 12.5px; box-shadow: none; }
.rt-page .alert h5 { font-size: 14px; font-weight: 700; }
.rt-page .alert-warning { background: #fffbf0; border-color: #f0dfb2; color: #7a5a00; }
.rt-page .alert-danger { background: #fff5f4; border-color: #f3cbc6; color: #842029; }
.rt-page .alert-info { background: #f2f8ff; border-color: #cfe2f8; color: #0b4a8a; }
.rt-page .preview-note { font-size: 11.5px; color: var(--rt-muted); line-height: 1.55; }
.rt-page code {
    color: #0b3d91;
    background: #eef4ff;
    padding: 1px 5px;
    border-radius: 5px;
    font-size: 11.5px;
}
.rt-page pre code { background: transparent; padding: 0; }
.rt-page .hr,
.rt-page hr { border-color: var(--rt-border); opacity: 1; }

/* ---------------- RESPONSIVE ---------------- */
@media (max-width: 767.98px) {
    .rt-hero { padding: 15px; }
    .rt-hero-title { font-size: 1.2rem; }
    .rt-page .card-body { padding: 13px; }
    .rt-page .rt-table-wrap { max-height: 420px; }
    .rt-page table.dataTable tbody td,
    .rt-page table.dataTable thead th { font-size: 11px !important; }
    .rt-page .dataTables_wrapper .dataTables_filter input { min-width: 150px; }
}
/* tabel statis (tanpa DataTables) */
.rt-page .rt-table:not(.dataTable) thead th {
    background: linear-gradient(135deg, #0f2747, #17457a);
    color: #fff;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    border-color: var(--rt-border) !important;
    vertical-align: middle;
}
.rt-page .rt-table:not(.dataTable) tbody td {
    font-size: 12px;
    vertical-align: middle;
    border-color: var(--rt-border-soft) !important;
    padding: 6px 8px;
}
/* label form */
.rt-page form label { font-size: 12px; font-weight: 700; color: var(--rt-slate); }
.rt-page .rt-table-wrap .dataTables_wrapper { padding: 0; }
/* breadcrumb rata kanan pada layar besar */
.rt-page .rt-breadcrumb { justify-content: flex-start; }
.rt-hero .rt-version { margin-bottom: .35rem; }
@media (min-width: 992px) {
    .rt-page .rt-breadcrumb { justify-content: flex-end; }
}
/* DataTables sudah berpaginasi: hindari scroll vertikal bertumpuk */
.rt-page .rt-table-wrap {
    max-height: none !important;
    overflow: visible !important;
}
/* card dalam satu baris memiliki tinggi sama */
.rt-page .row > [class*="col-"] > .card.rt-card { height: 100%; }
</style>

<div class="rt-page">

<div class="rt-hero">
    <input type="hidden" id="classmenu" value="<?= str_replace('.','_',$kodemenu) ?>" required>
    <span class="d-none"><?php echo $t; ?></span>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <div class="rt-hero-eyebrow"><i class="fa fa-cubes"></i> Inventory Control &middot; Tools</div>
            <h1 class="rt-hero-title"><?php echo ucwords(strtolower(trim($title)));?></h1>
            <div class="rt-hero-sub">
                Koreksi nilai persediaan, penyesuaian kurs penerimaan, dan hitung ulang jurnal buku besar per periode.
            </div>
        </div>
        <div class="text-lg-end">
            <div class="d-flex justify-content-end mb-2">
                <a href="<?= base_url('tools/qtools') ?>"
                   class="btn rt-qtools-btn"
                   title="QTools - PostgreSQL Query Tools (mini pgAdmin)">
                    <i class="fa fa-database"></i> Query Tools
                </a>
            </div>
            <span class="rt-version"><i class="fa fa-code-fork"></i> Menu ID <?php echo esc($version); ?></span>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb rt-breadcrumb">
                    <?php foreach ($y as $y1) { ?>
                        <?php if( trim($y1->kodemenu)!=trim($kodemenu)) { ?>
                            <li class="breadcrumb-item"><a href="<?php echo base_url( trim($y1->linkmenu)) ; ?>"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo  trim($y1->namamenu); ?></a></li>
                        <?php } else { ?>
                            <li class="breadcrumb-item active" aria-current="page"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></li>
                        <?php } ?>
                    <?php } ?>
                </ol>
            </nav>
        </div>
    </div>
</div>

<?php if (! empty($flash)) { echo $flash; } ?>

<?php if (! $procReady) { ?>
    <div class="alert alert-warning">
        <h5 class="mb-1"><i class="fa fa-exclamation-triangle"></i> Prosedur database belum terpasang</h5>
        <p class="mb-1">
            Procedure <code><?= esc($procedure['name'] ?? 'sc_trx.procedure_rebalance_persediaan') ?></code> belum ada.
            Jalankan sekali skrip berikut di PostgreSQL (lewat pgAdmin/psql), lalu muat ulang halaman ini:
        </p>
        <p class="mb-0"><code>assets/sql/procedure_rebalance_persediaan.sql</code></p>
        <p class="mb-0 preview-note mt-1">
            Tanpa prosedur, tombol <b>Jalankan Koreksi</b> dinonaktifkan. Preview tetap dapat dipakai
            karena dihitung langsung dari <code>sc_trx.stkblc</code> (read only).
        </p>
    </div>
<?php } ?>

<div class="rt-section">
    <span class="rt-section-icon"><i class="fa fa-cubes"></i></span>
    <div>
        <h4 class="rt-section-title">Koreksi Nilai Persediaan (HPP)</h4>
        <p class="rt-section-desc">Hitung ulang nilai penerimaan, pengeluaran, pemakaian barang, dan penggunaan barang produksi
            dengan rata-rata bergerak per periode.</p>
    </div>
</div>
<div class="row">
    <div class="col-12 col-lg-5">
        <div class="card rt-card rt-accent-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-filter"></i> Langkah 1 &mdash; Periode &amp; Jenis Koreksi</h3>
            </div>
            <form action="<?= esc($page_url) ?>" method="get" role="form">
                <div class="card-body">
                    <div class="mb-3">
                        <label for="periode">Periode Persediaan</label>
                        <select name="periode" id="periode" class="form-select" required>
                            <?php if ($periode === '') { ?>
                                <option value="">-- pilih periode --</option>
                            <?php } ?>
                            <?php foreach ($periodes as $p) {
                                $kode = (string) $p['periode'];
                                ?>
                                <option value="<?= esc($kode) ?>" <?= $kode === $periode ? 'selected' : '' ?>>
                                    <?= esc($kode) ?> (<?= number_format((int) $p['baris'], 0, ',', '.') ?> baris stok)
                                </option>
                            <?php } ?>
                        </select>
                        <p class="form-text mb-0 preview-note">
                            Periode mengikuti <code>docdate</code> pada <code>sc_trx.stkblc</code>.
                            Mulai dari bulan paling awal yang salah karena saldo awal berantai.
                        </p>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="mb-1">Jenis Koreksi (scope)</label>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnScopeAll">Pilih semua</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnScopeNone">Kosongkan</button>
                            </div>
                        </div>
                        <div class="scope-box">
                            <?php foreach ($scopeOpts as $key => $label) {
                                $checked = $allScope || in_array($key, $scopes, true);
                                ?>
                                <div class="form-check">
                                    <input class="form-check-input chk-scope" type="checkbox" name="scope[]"
                                           id="scope_<?= esc($key) ?>" value="<?= esc($key) ?>"
                                           <?= $checked ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="scope_<?= esc($key) ?>">
                                        <b><?= esc($key) ?></b> &mdash; <?= esc($label) ?>
                                    </label>
                                </div>
                            <?php } ?>
                        </div>
                        <p class="form-text mb-0 mt-1 preview-note">
                            Jika semua dikosongkan sistem memakai <code>ALL</code> (semua pengeluaran non-transfer;
                            penerimaan tidak ikut kecuali dicentang).
                        </p>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" name="preview" value="1" class="btn rt-btn-info">
                        <i class="fa fa-search"></i> Tampilkan Preview
                    </button>
                    <a href="<?= esc($page_url) ?>" class="btn btn-outline-secondary float-end">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card rt-card rt-accent-danger">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-calculator"></i> Langkah 2 &mdash; Jalankan Koreksi (APPLY)</h3>
            </div>
            <form action="<?= esc($run_url) ?>" method="post"
                  onsubmit="return confirm('Jalankan koreksi nilai persediaan sekarang?\n\nPerubahan menyentuh sc_trx.stkblc, transaction_dt, avgcost, snapshot dan jurnal.\nPastikan BACKUP sudah dibuat.');">
                <div class="card-body">
                    <input type="hidden" name="periode" value="<?= esc($periode) ?>">
                    <?php foreach ($scopes as $s) { ?>
                        <input type="hidden" name="scope[]" value="<?= esc($s) ?>">
                    <?php } ?>

                    <p class="mb-2">
                        Periode: <b><?= esc($periode !== '' ? $periode : '-') ?></b>
                        <?php if ($bounds !== null) { ?>
                            <span class="text-muted">(<?= esc($bounds[0]) ?> s/d <?= esc(date('Y-m-d', strtotime($bounds[1] . ' -1 day'))) ?>)</span>
                        <?php } ?>
                        <br>
                        Scope:
                        <?php foreach ($scopes as $s) { ?>
                            <span class="rt-badge rt-badge-info"><?= esc($s) ?></span>
                        <?php } ?>
                    </p>

                    <p class="mb-2 preview-note">
                        Prosedur: <code><?= esc($procedure['name'] ?? 'sc_trx.procedure_rebalance_persediaan') ?></code>
                        &rarr; <code>CALL ...('<?= esc($periode) ?>', '<?= esc(implode(',', $scopes)) ?>', 'APPLY')</code>
                        <br>
                        Perhitungan memakai <b>rata-rata bergerak</b> (nilai persediaan). Baris transfer tidak diubah.
                        Jurnal transaksi keluar yang dikoreksi dibatalkan lalu diposting ulang.
                    </p>

                    <div class="alert alert-warning mb-2 py-2">
                        <b>Backup wajib.</b> Jalankan bagian 5 pada
                        <code>assets/sql/procedure_rebalance_persediaan.sql</code> sebelum APPLY.
                        Bila prosedur gagal, seluruh perubahan otomatis di-rollback.
                    </div>

                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="tanggungjawab" name="tanggungjawab"
                               value="1" required>
                        <label class="form-check-label" for="tanggungjawab">
                            Saya bertanggung jawab atas koreksi nilai persediaan periode ini.
                        </label>
                    </div>
                </div>
                <div class="card-footer">
                    <?php if ($procReady && $periode_valid) { ?>
                        <button type="submit" class="btn rt-btn-danger">
                            <i class="fa fa-play"></i> Jalankan Koreksi (APPLY)
                        </button>
                    <?php } else { ?>
                        <button type="button" class="btn rt-btn-danger" disabled>
                            <i class="fa fa-play"></i> Jalankan Koreksi (APPLY)
                        </button>
                        <span class="text-muted small ms-2">
                            <?= $procReady ? 'Pilih periode yang valid.' : 'Prosedur database belum terpasang.' ?>
                        </span>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="rt-section">
    <span class="rt-section-icon"><i class="fa fa-money"></i></span>
    <div>
        <h4 class="rt-section-title">Penyesuaian Kurs Penerimaan Barang (LPB)</h4>
        <p class="rt-section-desc">Kurs penerimaan disamakan dengan rate terakhir <code>sc_mst.exchangerate</code>
            (exchangedate &le; tanggal LPB) untuk currency selain IDR.</p>
    </div>
</div>

<?php if (! $kursProcReady) { ?>
    <div class="alert alert-warning">
        Prosedur <code><?= esc($kurs_procedure['name'] ?? 'sc_trx.procedure_rebalance_kurs_penerimaan') ?></code>
        belum terpasang. Jalankan <code>assets/sql/procedure_rebalance_kurs_penerimaan.sql</code> terlebih dahulu.
        Preview kurs tetap dapat dipakai (read only).
    </div>
<?php } ?>

<?php if ($kursError !== '') { ?>
    <div class="alert alert-danger"><i class="fa fa-times-circle"></i> <?= esc($kursError) ?></div>
<?php } ?>

<div class="row">
    <div class="col-12 col-lg-5">
        <div class="card rt-card rt-accent-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-filter"></i> Kurs Langkah 1 &mdash; Pilih Periode</h3>
            </div>
            <form action="<?= esc($page_url) ?>" method="get" role="form">
                <input type="hidden" name="kurs_preview" value="1">
                <div class="card-body">
                    <div class="mb-3">
                        <label for="periode_kurs">Periode Penerimaan</label>
                        <select name="periode" id="periode_kurs" class="form-select" required>
                            <?php foreach ($periodes as $p) {
                                $kode = (string) $p['periode'];
                                ?>
                                <option value="<?= esc($kode) ?>" <?= $kode === $periode ? 'selected' : '' ?>>
                                    <?= esc($kode) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <p class="preview-note mb-0">
                        Yang diperiksa: <code>sc_trx.lpb</code> status <b>F</b> dengan
                        <code>currcode &lt;&gt; IDR</code> pada periode ini.
                        Rate diambil dari <code>sc_mst.exchangerate</code> (join <code>sc_mst.currency</code>)
                        dengan <code>exchangedate &le; lpb.docdate</code> terbaru.
                    </p>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn rt-btn-info">
                        <i class="fa fa-search"></i> Tampilkan Preview Kurs
                    </button>
                    <a href="<?= esc($page_url) ?>?periode=<?= esc($periode) ?>" class="btn btn-outline-secondary float-end">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card rt-card rt-accent-danger">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-calculator"></i> Kurs Langkah 2 &mdash; Jalankan Penyesuaian</h3>
            </div>
            <form action="<?= esc($kursRunUrl) ?>" method="post"
                  onsubmit="return confirm('Sesuaikan kurs penerimaan barang sekarang?\n\nPerubahan menyentuh sc_trx.lpb, lpb_dtl, transaction_dt (GRNREC), stkblc, avgcost, snapshot, jurnal dan ap_hd.\nPastikan BACKUP sudah dibuat.');">
                <div class="card-body">
                    <input type="hidden" name="periode" value="<?= esc($periode) ?>">

                    <p class="mb-2">
                        Periode: <b><?= esc($periode !== '' ? $periode : '-') ?></b><br>
                        Prosedur:
                        <code><?= esc($kurs_procedure['name'] ?? 'sc_trx.procedure_rebalance_kurs_penerimaan') ?></code>
                        &rarr; <code>CALL ...('<?= esc($periode) ?>', 'APPLY')</code>
                    </p>

                    <p class="preview-note mb-2">
                        Kurs baru = rate terakhir pada/sebelum tanggal LPB. Nilai IDR dihitung
                        <code>ROUND(lpb_dtl.nilai * kurs_baru, 4)</code> (+ pajak valas bila ada).
                        Jurnal GRNREC otomatis dibatalkan lalu diposting ulang oleh trigger
                        (<code>INVENTORY = DPP</code>, <code>TAX = PAJAK</code>, <code>AP = TOTAL</code>),
                        lalu <code>sp_ap_sync_lpb()</code> me-refresh hutang supplier.
                    </p>

                    <div class="alert alert-warning mb-2 py-2">
                        <b>Backup wajib.</b> Jalankan bagian 4 pada
                        <code>assets/sql/procedure_rebalance_kurs_penerimaan.sql</code>.
                        Bila prosedur gagal seluruh perubahan di-rollback.
                        <br>
                        <b>Setelah APPLY:</b> jalankan juga <b>Koreksi Nilai Persediaan (HPP)</b>
                        periode yang sama agar HPP pemakaian/produksi dan snapshot final menyesuaikan.
                    </div>

                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="tanggungjawab_kurs" name="tanggungjawab"
                               value="1" required>
                        <label class="form-check-label" for="tanggungjawab_kurs">
                            Saya bertanggung jawab atas penyesuaian kurs penerimaan periode ini.
                        </label>
                    </div>
                </div>
                <div class="card-footer">
                    <?php if ($kursProcReady && $periode_valid) { ?>
                        <button type="submit" class="btn rt-btn-danger">
                            <i class="fa fa-play"></i> Jalankan Penyesuaian Kurs
                        </button>
                    <?php } else { ?>
                        <button type="button" class="btn rt-btn-danger" disabled>
                            <i class="fa fa-play"></i> Jalankan Penyesuaian Kurs
                        </button>
                        <span class="text-muted small ms-2">
                            <?= $kursProcReady ? 'Pilih periode yang valid.' : 'Prosedur kurs belum terpasang.' ?>
                        </span>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($wantKursPre) {
    $ks = $kursSummary ?: [
        'dokumen' => 0, 'beda' => 0, 'sesuai' => 0, 'tanpa_kurs' => 0, 'tanpa_dt' => 0,
        'nilai_lama' => 0.0, 'nilai_baru' => 0.0, 'selisih' => 0.0,
    ];
    ?>
    <div class="card rt-card rt-accent-info">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title mb-0">
                <i class="fa fa-search"></i> Hasil Preview Kurs Penerimaan Periode <?= esc($periode) ?>
            </h3>
            <span class="preview-note">
                Kurs baru = rate terakhir <code>sc_mst.exchangerate</code> pada/sebelum tanggal LPB.
            </span>
        </div>
        <div class="card-body">
            <?php if (! $periode_valid) { ?>
                <div class="alert alert-warning mb-0">Pilih periode terlebih dahulu.</div>
            <?php } else { ?>
                <div class="row mb-3">
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-info">
                            <span class="lbl">Dokumen LPB valas</span>
                            <span class="val"><?= number_format((int) $ks['dokumen'], 0, ',', '.') ?></span>
                            <span class="sub">status F, currcode &lt;&gt; IDR</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-danger">
                            <span class="lbl">Perlu dikoreksi</span>
                            <span class="val"><?= number_format((int) $ks['beda'], 0, ',', '.') ?></span>
                            <span class="sub">BEDA_KURS</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-success">
                            <span class="lbl">Sudah sesuai</span>
                            <span class="val"><?= number_format((int) $ks['sesuai'], 0, ',', '.') ?></span>
                            <span class="sub">tidak akan diubah</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-warning">
                            <span class="lbl">Dilewati</span>
                            <span class="val"><?= number_format((int) $ks['tanpa_kurs'] + (int) $ks['tanpa_dt'], 0, ',', '.') ?></span>
                            <span class="sub">tanpa kurs: <?= (int) $ks['tanpa_kurs'] ?>, tanpa transaksi: <?= (int) $ks['tanpa_dt'] ?></span>
                        </span>
                    </div>
                </div>

                <ul class="list-unstyled mb-2 preview-note">
                    <li>Nilai IDR dokumen yang dikoreksi: <b><?= $fmtMoney($ks['nilai_lama']) ?></b>
                        &rarr; <b><?= $fmtMoney($ks['nilai_baru']) ?></b>
                        (selisih <b><?= $fmtMoney($ks['selisih']) ?></b>)</li>
                </ul>

                <div class="rt-table-wrap">
                    <table id="tblKurs" class="table table-sm table-hover align-middle rt-table">
                        <thead>
                        <tr>
                            <th>Dokumen</th>
                            <th>Tanggal</th>
                            <th>Valas</th>
                            <th class="text-end">Kurs Lama</th>
                            <th class="text-end">Kurs Baru</th>
                            <th class="text-end">Selisih Kurs</th>
                            <th class="text-end">Baris DT</th>
                            <th class="text-end">Nilai IDR Lama</th>
                            <th class="text-end">Nilai IDR Baru</th>
                            <th class="text-end">Selisih IDR</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($kursRows)) { ?>
                            <tr><td colspan="11" class="text-center text-muted">Tidak ada dokumen LPB valas pada periode ini.</td></tr>
                        <?php } ?>
                        <?php foreach ($kursRows as $row) {
                            $statusK = (string) $row['status_aksi'];
                            $badgeK  = $statusK === 'BEDA_KURS' ? 'rt-badge-danger'
                                : ($statusK === 'SESUAI' ? 'rt-badge-ok' : 'rt-badge-warn');
                            ?>
                            <tr>
                                <td><?= esc((string) $row['docno']) ?></td>
                                <td><?= esc((string) $row['docdate']) ?></td>
                                <td><?= esc((string) $row['currcode']) ?></td>
                                <td class="text-end"><?= $fmtKurs($row['kurs_lama']) ?></td>
                                <td class="text-end"><?= $row['kurs_baru'] === null ? '' : $fmtKurs($row['kurs_baru']) ?></td>
                                <td class="text-end"><?= $row['selisih_kurs'] === null ? '' : $fmtKurs($row['selisih_kurs']) ?></td>
                                <td class="text-end"><?= number_format((int) $row['n_dt'], 0, ',', '.') ?></td>
                                <td class="text-end"><?= $fmtMoney($row['total_dt_lama']) ?></td>
                                <td class="text-end"><?= $fmtMoney($row['total_baru']) ?></td>
                                <td class="text-end"><?= $fmtMoney($row['selisih_nilai']) ?></td>
                                <td><span class="rt-badge <?= $badgeK ?>"><?= esc($statusK) ?></span></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
                <p class="preview-note mb-0 mt-1">
                    <b>Nilai IDR Lama</b> = SUM(<code>transaction_dt.total</code>) dokumen,
                    <b>Nilai IDR Baru</b> = SUM(<code>ROUND(lpb_dtl.nilai &times; kurs_baru, 4)</code> + pajak valas).
                    Status <code>TANPA_KURS</code> berarti belum ada rate pada/sebelum tanggal dokumen.
                </p>
            <?php } ?>
        </div>
    </div>
<?php } ?>

<div class="rt-section">
    <span class="rt-section-icon"><i class="fa fa-book"></i></span>
    <div>
        <h4 class="rt-section-title">Hitung Ulang Jurnal Buku Besar Detail (Periode)</h4>
        <p class="rt-section-desc">Posting ulang seluruh jurnal periode dari <code>sc_trx.transaction_dt</code>
            (awal bulan s/d akhir bulan) + pengecekan keseimbangan &amp; kelengkapan.</p>
    </div>
</div>

<?php if (! $jurnalProcReady) { ?>
    <div class="alert alert-warning">
        Prosedur <code><?= esc($jurnal_procedure['name'] ?? 'sc_trx.procedure_rebalance_jurnal_periode') ?></code>
        belum terpasang. Jalankan <code>assets/sql/procedure_rebalance_jurnal_periode.sql</code> terlebih dahulu.
        Preview/pengecekan tetap dapat dipakai (read only).
    </div>
<?php } ?>

<?php if ($jurnalError !== '') { ?>
    <div class="alert alert-danger"><i class="fa fa-times-circle"></i> <?= esc($jurnalError) ?></div>
<?php } ?>

<div class="row">
    <div class="col-12 col-lg-5">
        <div class="card rt-card rt-accent-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-filter"></i> Jurnal Langkah 1 &mdash; Pilih Periode</h3>
            </div>
            <form action="<?= esc($page_url) ?>" method="get" role="form">
                <input type="hidden" name="jurnal_preview" value="1">
                <div class="card-body">
                    <div class="mb-3">
                        <label for="periode_jurnal">Periode Jurnal</label>
                        <select name="periode" id="periode_jurnal" class="form-select" required>
                            <?php foreach ($periodes as $p) {
                                $kode = (string) $p['periode'];
                                ?>
                                <option value="<?= esc($kode) ?>" <?= $kode === $periode ? 'selected' : '' ?>>
                                    <?= esc($kode) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <p class="preview-note mb-0">
                        Periode dibaca dari <code>jurnal_hd.trxdate</code> (awal bulan s/d akhir bulan).
                        Sumber hitung ulang: <code>transaction_dt</code> per <code>uniqueid</code>
                        (<code>fn_post_accounting_transaction</code>), jurnal manual <code>JVGENL</code>
                        per dokumen JUP (<code>fn_reverse_jvgenl_document</code> +
                        <code>fn_post_jvgenl_document</code>).
                    </p>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn rt-btn-info">
                        <i class="fa fa-search"></i> Tampilkan Preview Jurnal
                    </button>
                    <a href="<?= esc($page_url) ?>?periode=<?= esc($periode) ?>" class="btn btn-outline-secondary float-end">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card rt-card rt-accent-danger">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-refresh"></i> Jurnal Langkah 2 &mdash; Hitung Ulang</h3>
            </div>
            <form action="<?= esc($jurnalRunUrl) ?>" method="post"
                  onsubmit="return confirm('Hitung ulang seluruh jurnal buku besar periode ini?\n\nSemua jurnal POSTED/DRAFT periode akan dibatalkan lalu diposting ulang dari transaction_dt.\nPastikan BACKUP sudah dibuat.');">
                <div class="card-body">
                    <input type="hidden" name="periode" value="<?= esc($periode) ?>">

                    <p class="mb-2">
                        Periode: <b><?= esc($periode !== '' ? $periode : '-') ?></b><br>
                        Prosedur:
                        <code><?= esc($jurnal_procedure['name'] ?? 'sc_trx.procedure_rebalance_jurnal_periode') ?></code>
                        &rarr; <code>CALL ...('<?= esc($periode) ?>', 'APPLY')</code>
                    </p>

                    <p class="preview-note mb-2">
                        Jurnal lama dibatalkan (status <code>CANCELLED</code>) lalu diposting ulang sesuai mapping
                        <code>sc_mst.journal_type_coa</code> saat ini. Jurnal <b>orphan</b> (POSTED tanpa
                        <code>transaction_dt</code>, selain JVGENL) dibatalkan. Total periode wajib
                        <b>debet = kredit</b> dan setiap header wajib seimbang.
                    </p>

                    <div class="alert alert-warning mb-2 py-2">
                        <b>Backup wajib.</b> Jalankan bagian 4 pada
                        <code>assets/sql/procedure_rebalance_jurnal_periode.sql</code>
                        (backup <code>jurnal_hd</code> &amp; <code>jurnal_dt</code> periode).
                        Bila prosedur gagal seluruh perubahan di-rollback.
                    </div>

                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="tanggungjawab_jurnal" name="tanggungjawab"
                               value="1" required>
                        <label class="form-check-label" for="tanggungjawab_jurnal">
                            Saya bertanggung jawab atas hitung ulang jurnal periode ini.
                        </label>
                    </div>
                </div>
                <div class="card-footer">
                    <?php if ($jurnalProcReady && $periode_valid) { ?>
                        <button type="submit" class="btn rt-btn-danger">
                            <i class="fa fa-refresh"></i> Jalankan Hitung Ulang Jurnal
                        </button>
                    <?php } else { ?>
                        <button type="button" class="btn rt-btn-danger" disabled>
                            <i class="fa fa-refresh"></i> Jalankan Hitung Ulang Jurnal
                        </button>
                        <span class="text-muted small ms-2">
                            <?= $jurnalProcReady ? 'Pilih periode yang valid.' : 'Prosedur jurnal belum terpasang.' ?>
                        </span>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($wantJurnalPre) {
    $js = $jurnalSummary ?: [
        'hd_posted' => 0, 'dt_posted' => 0, 'debet' => 0.0, 'kredit' => 0.0, 'selisih' => 0.0,
        'tidak_seimbang' => 0, 'hd_beda' => 0, 'status_beda' => 0, 'duplikat' => 0,
        'orphan' => 0, 'belum' => 0, 'jv_belum' => 0, 'target_dt' => 0, 'target_jv' => 0, 'masalah' => 0,
    ];
    $badgeJurnal = static function (string $status): string {
        if ($status === 'OK') {
            return 'rt-badge-ok';
        }
        if ($status === 'BANYAK_POSTED' || $status === 'TIDAK_SEIMBANG' || $status === 'SELISIH_NILAI') {
            return 'rt-badge-danger';
        }
        if ($status === 'ORPHAN' || $status === 'BELUM_POSTING') {
            return 'rt-badge-warn';
        }

        return 'rt-badge-muted';
    };
    ?>
    <div class="card rt-card rt-accent-info">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title mb-0">
                <i class="fa fa-book"></i> Pengecekan Jurnal Buku Besar Periode <?= esc($periode) ?>
            </h3>
            <span class="preview-note">
                Sumber: <code>sc_trx.jurnal_hd</code> + <code>sc_trx.jurnal_dt</code>
                (status POSTED), periode <code>trxdate</code>.
            </span>
        </div>
        <div class="card-body">
            <?php if (! $periode_valid) { ?>
                <div class="alert alert-warning mb-0">Pilih periode terlebih dahulu.</div>
            <?php } else { ?>
                <div class="row mb-2">
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-info">
                            <span class="lbl">Jurnal POSTED</span>
                            <span class="val"><?= number_format((int) $js['hd_posted'], 0, ',', '.') ?></span>
                            <span class="sub"><?= number_format((int) $js['dt_posted'], 0, ',', '.') ?> baris detail</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-info">
                            <span class="lbl">Total Debet</span>
                            <span class="val" style="font-size:14px;"><?= $fmtMoney($js['debet']) ?></span>
                            <span class="sub">jurnal POSTED periode</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-info">
                            <span class="lbl">Total Kredit</span>
                            <span class="val" style="font-size:14px;"><?= $fmtMoney($js['kredit']) ?></span>
                            <span class="sub">jurnal POSTED periode</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip <?= abs((float) $js['selisih']) > 0.01 ? 'is-danger' : 'is-success' ?>">
                            <span class="lbl">Selisih Debet - Kredit</span>
                            <span class="val" style="font-size:14px;"><?= $fmtMoney($js['selisih']) ?></span>
                            <span class="sub">harus 0,00</span>
                        </span>
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip">
                            <span class="lbl">Akan dihitung ulang</span>
                            <span class="val"><?= number_format((int) $js['target_dt'], 0, ',', '.') ?></span>
                            <span class="sub">baris dt + <?= number_format((int) $js['target_jv'], 0, ',', '.') ?> dok JVGENL</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip <?= ((int) $js['belum'] + (int) $js['jv_belum']) > 0 ? 'is-warning' : 'is-success' ?>">
                            <span class="lbl">Belum posting</span>
                            <span class="val"><?= number_format((int) $js['belum'] + (int) $js['jv_belum'], 0, ',', '.') ?></span>
                            <span class="sub">dt: <?= (int) $js['belum'] ?>, JVGENL: <?= (int) $js['jv_belum'] ?></span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip <?= ((int) $js['tidak_seimbang'] + (int) $js['hd_beda'] + (int) $js['status_beda']) > 0 ? 'is-danger' : 'is-success' ?>">
                            <span class="lbl">Tidak seimbang / beda</span>
                            <span class="val"><?= number_format((int) $js['tidak_seimbang'] + (int) $js['hd_beda'] + (int) $js['status_beda'], 0, ',', '.') ?></span>
                            <span class="sub">tidak seimbang: <?= (int) $js['tidak_seimbang'] ?>, hd: <?= (int) $js['hd_beda'] ?>, status: <?= (int) $js['status_beda'] ?></span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip <?= ((int) $js['duplikat'] + (int) $js['orphan']) > 0 ? 'is-danger' : 'is-success' ?>">
                            <span class="lbl">Duplikat / Orphan</span>
                            <span class="val"><?= number_format((int) $js['duplikat'] + (int) $js['orphan'], 0, ',', '.') ?></span>
                            <span class="sub">duplikat: <?= (int) $js['duplikat'] ?>, orphan: <?= (int) $js['orphan'] ?></span>
                        </span>
                    </div>
                </div>

                <div class="rt-table-wrap">
                    <table id="tblJurnal" class="table table-sm table-hover align-middle rt-table">
                        <thead>
                        <tr>
                            <th>Dokumen</th>
                            <th>Doctype</th>
                            <th>Jurnal</th>
                            <th>Tanggal</th>
                            <th class="text-end">Baris DT</th>
                            <th class="text-end">Posted</th>
                            <th class="text-end">Cancelled</th>
                            <th class="text-end">Debet</th>
                            <th class="text-end">Kredit</th>
                            <th class="text-end">Balance</th>
                            <th class="text-end">Expected</th>
                            <th class="text-end">Selisih</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($jurnalRows)) { ?>
                            <tr><td colspan="13" class="text-center text-muted">Tidak ada transaksi/jurnal pada periode ini.</td></tr>
                        <?php } ?>
                        <?php foreach ($jurnalRows as $row) {
                            $statusJ = (string) $row['status_aksi'];
                            ?>
                            <tr>
                                <td><?= esc((string) $row['docno']) ?></td>
                                <td><?= esc((string) $row['doctype']) ?></td>
                                <td><?= esc((string) $row['jt']) ?></td>
                                <td><?= esc((string) ($row['trxdate'] ?? '')) ?></td>
                                <td class="text-end"><?= number_format((int) $row['n_dt'], 0, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((int) $row['n_posted'], 0, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((int) $row['n_cancelled'], 0, ',', '.') ?></td>
                                <td class="text-end"><?= $fmtMoney($row['debet']) ?></td>
                                <td class="text-end"><?= $fmtMoney($row['kredit']) ?></td>
                                <td class="text-end"><?= $fmtMoney($row['balance']) ?></td>
                                <td class="text-end"><?= $fmtMoney($row['expected']) ?></td>
                                <td class="text-end"><?= $fmtMoney($row['selisih']) ?></td>
                                <td><span class="rt-badge <?= $badgeJurnal($statusJ) ?>"><?= esc($statusJ) ?></span></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
                <p class="preview-note mb-0 mt-1">
                    <b>OK</b>: POSTED tunggal, debet = kredit, nilai = transaksi.
                    <b>BELUM_POSTING</b>: transaksi bernilai belum punya jurnal POSTED.
                    <b>BANYAK_POSTED</b>: lebih dari satu POSTED untuk sumber yang sama.
                    <b>TIDAK_SEIMBANG</b>/<b>SELISIH_NILAI</b>: perlu hitung ulang.
                    <b>ORPHAN</b>: jurnal tanpa transaksi. <b>DIBATALKAN</b>/<b>TANPA_NILAI</b>: informasi.
                    Untuk tipe jurnal ber-<code>value_source = COST</code> (mis. WOISSU), nilai jurnal
                    diambil dari stok/HPP sehingga tidak dibandingkan dengan nilai transaksi.
                </p>
            <?php } ?>
        </div>
    </div>
<?php } ?>

<?php if (! empty($preview_error)) { ?>
    <div class="alert alert-danger"><i class="fa fa-times-circle"></i> <?= esc($preview_error) ?></div>
<?php } ?>

<div class="row">
    <div class="col-12 col-lg-8">
        <div class="card rt-card rt-accent-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-list-alt"></i> Ringkasan Persediaan Periode <?= esc($periode) ?></h3>
            </div>
            <div class="card-body p-0">
                <table id="tblRingkasan" class="table table-sm table-hover align-middle rt-table">
                    <thead>
                    <tr>
                        <th>Kategori</th>
                        <th class="text-end">Baris</th>
                        <th class="text-end">IN</th>
                        <th class="text-end">OUT</th>
                        <th class="text-end">Dokumen</th>
                        <th class="text-end">Qty IN</th>
                        <th class="text-end">Qty OUT</th>
                        <th class="text-end">Nilai Stok</th>
                        <th class="text-end">Nilai Dokumen</th>
                        <th class="text-end">Selisih</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($summary)) { ?>
                        <tr><td colspan="10" class="text-center text-muted">Tidak ada data stok pada periode ini.</td></tr>
                    <?php } ?>
                    <?php
                    $badgeKat = ['PENERIMAAN' => 'rt-badge-info', 'PENGELUARAN' => 'rt-badge-primary',
                        'PEMAKAIAN' => 'rt-badge-warn', 'PRODUKSI' => 'rt-badge-ok', 'TRANSFER' => 'rt-badge-muted'];
                    $tot = ['baris' => 0, 'qty_in' => 0.0, 'qty_out' => 0.0, 'nilai_stok' => 0.0, 'nilai_dok' => 0.0];
                    foreach ($summary as $row) {
                        $kat = (string) $row['kategori'];
                        $tot['baris']      += (int) $row['baris'];
                        $tot['qty_in']     += (float) $row['qty_in'];
                        $tot['qty_out']    += (float) $row['qty_out'];
                        $tot['nilai_stok'] += (float) $row['nilai_stok'];
                        $tot['nilai_dok']  += (float) $row['nilai_dok'];
                        ?>
                        <tr>
                            <td><span class="rt-badge <?= $badgeKat[$kat] ?? 'rt-badge-muted' ?>"><?= esc($kat) ?></span></td>
                            <td class="text-end"><?= number_format((int) $row['baris'], 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format((int) $row['baris_in'], 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format((int) $row['baris_out'], 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format((int) $row['dokumen'], 0, ',', '.') ?></td>
                            <td class="text-end"><?= $fmtQty($row['qty_in']) ?></td>
                            <td class="text-end"><?= $fmtQty($row['qty_out']) ?></td>
                            <td class="text-end"><?= $fmtMoney($row['nilai_stok']) ?></td>
                            <td class="text-end"><?= $fmtMoney($row['nilai_dok']) ?></td>
                            <td class="text-end"><?= $fmtMoney((float) $row['nilai_dok'] - (float) $row['nilai_stok']) ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                    <?php if (! empty($summary)) { ?>
                        <tfoot>
                        <tr class="fw-semibold">
                            <td>TOTAL</td>
                            <td class="text-end"><?= number_format($tot['baris'], 0, ',', '.') ?></td>
                            <td colspan="3"></td>
                            <td class="text-end"><?= $fmtQty($tot['qty_in']) ?></td>
                            <td class="text-end"><?= $fmtQty($tot['qty_out']) ?></td>
                            <td class="text-end"><?= $fmtMoney($tot['nilai_stok']) ?></td>
                            <td class="text-end"><?= $fmtMoney($tot['nilai_dok']) ?></td>
                            <td class="text-end"><?= $fmtMoney($tot['nilai_dok'] - $tot['nilai_stok']) ?></td>
                        </tr>
                        </tfoot>
                    <?php } ?>
                </table>
                <p class="preview-note mb-0">
                    <b>Nilai Stok</b> = <code>stkblc.totalcost</code>,
                    <b>Nilai Dokumen</b> = <code>transaction_dt.nilai</code>.
                    Untuk PENERIMAAN selisih = nilai stok yang akan diselaraskan;
                    untuk PEMAKAIAN / PRODUKSI / PENGELUARAN selisih = objek koreksi HPP.
                </p>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card rt-card rt-accent-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-check-circle"></i> Verifikasi Nilai (saat ini)</h3>
            </div>
            <div class="card-body">
                <?php if ($postCheck === null) { ?>
                    <p class="text-muted mb-0">Pilih periode untuk melihat verifikasi.</p>
                <?php } else { ?>
                    <table id="tblVerifikasi" class="table table-sm table-hover align-middle rt-table mb-0">
                        <thead>
                        <tr><th>Jenis</th><th class="text-end">Baris</th><th class="text-end">Beda Nilai</th><th class="text-end">Beda Harga</th></tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>Keluar (non-transfer)</td>
                            <td class="text-end"><?= number_format($postCheck['out']['n_baris'], 0, ',', '.') ?></td>
                            <td class="text-end <?= $postCheck['out']['n_beda_nilai'] > 0 ? 'text-danger fw-semibold' : 'text-success' ?>">
                                <?= number_format($postCheck['out']['n_beda_nilai'], 0, ',', '.') ?>
                            </td>
                            <td class="text-end"><?= number_format($postCheck['out']['n_beda_harga'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Penerimaan</td>
                            <td class="text-end"><?= number_format($postCheck['in']['n_baris'], 0, ',', '.') ?></td>
                            <td class="text-end <?= $postCheck['in']['n_beda_nilai'] > 0 ? 'text-danger fw-semibold' : 'text-success' ?>">
                                <?= number_format($postCheck['in']['n_beda_nilai'], 0, ',', '.') ?>
                            </td>
                            <td class="text-end"><?= number_format($postCheck['in']['n_beda_harga'], 0, ',', '.') ?></td>
                        </tr>
                        </tbody>
                    </table>
                    <ul class="list-unstyled mb-0 preview-note">
                        <li>Selisih nilai keluar: <b><?= $fmtMoney($postCheck['out']['selisih']) ?></b></li>
                        <li>Selisih nilai penerimaan: <b><?= $fmtMoney($postCheck['in']['selisih']) ?></b></li>
                    </ul>
                    <p class="preview-note mb-0 mt-1">
                        Angka di atas adalah kondisi data saat halaman dibuka. Setelah APPLY,
                        nilai ini menjadi 0 bila seluruh baris dapat dinilai.
                    </p>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<?php if ($wantPreview) {
    $ps = $preview_summary ?: [
        'total_baris' => 0, 'baris_scope' => 0, 'beda' => 0, 'sesuai' => 0, 'dilewati' => 0,
        'nilai_lama' => 0.0, 'nilai_baru' => 0.0, 'selisih' => 0.0, 'per_kategori' => [],
    ];
    ?>
    <div class="card rt-card rt-accent-info">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title mb-0">
                <i class="fa fa-search"></i> Hasil Preview Koreksi Periode <?= esc($periode) ?>
            </h3>
            <span class="preview-note">
                Ditampilkan maksimal <?= number_format((int) $preview_limit, 0, ',', '.') ?> baris
                (diurutkan dari selisih terbesar). Ringkasan dihitung dari simulasi baris dalam scope.
            </span>
        </div>
        <div class="card-body">
            <?php if (! $periode_valid) { ?>
                <div class="alert alert-warning mb-0">Pilih periode terlebih dahulu.</div>
            <?php } else { ?>
                <div class="row mb-3">
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-info">
                            <span class="lbl">Baris dalam scope</span>
                            <span class="val"><?= number_format((int) $ps['baris_scope'], 0, ',', '.') ?></span>
                            <span class="sub">sesuai jenis koreksi terpilih</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-danger">
                            <span class="lbl">Perlu dikoreksi</span>
                            <span class="val"><?= number_format((int) $ps['beda'], 0, ',', '.') ?></span>
                            <span class="sub">BEDA_HPP / BEDA_PENERIMAAN</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-success">
                            <span class="lbl">Sudah sesuai</span>
                            <span class="val"><?= number_format((int) $ps['sesuai'], 0, ',', '.') ?></span>
                            <span class="sub">tidak akan diubah</span>
                        </span>
                    </div>
                    <div class="col-12 col-md-3 col-sm-6 mb-2">
                        <span class="stat-chip is-warning">
                            <span class="lbl">Dilewati</span>
                            <span class="val"><?= number_format((int) $ps['dilewati'], 0, ',', '.') ?></span>
                            <span class="sub">valas / stok minus / tanpa dokumen</span>
                        </span>
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-12 col-md-5 col-sm-12">
                        <p class="mb-1 preview-note"><b>Nilai baris yang akan dikoreksi</b></p>
                        <ul class="list-unstyled mb-2">
                            <li>Nilai tersimpan: <b><?= $fmtMoney($ps['nilai_lama']) ?></b></li>
                            <li>Nilai hasil hitung: <b><?= $fmtMoney($ps['nilai_baru']) ?></b></li>
                            <li>Selisih: <b><?= $fmtMoney($ps['selisih']) ?></b></li>
                        </ul>
                    </div>
                    <div class="col-12 col-md-7 col-sm-12 rt-table-wrap">
                        <table id="tblPreviewKat" class="table table-sm table-hover align-middle rt-table mb-0">
                            <thead>
                            <tr>
                                <th>Kategori</th>
                                <th class="text-end">Baris</th>
                                <th class="text-end">Beda</th>
                                <th class="text-end">Sesuai</th>
                                <th class="text-end">Dilewati</th>
                                <th class="text-end">Selisih Nilai</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($ps['per_kategori'])) { ?>
                                <tr><td colspan="6" class="text-center text-muted">Tidak ada baris dalam scope.</td></tr>
                            <?php } ?>
                            <?php foreach ($ps['per_kategori'] as $kat => $agg) { ?>
                                <tr>
                                    <td><?= esc($kat) ?></td>
                                    <td class="text-end"><?= number_format((int) $agg['baris'], 0, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((int) $agg['beda'], 0, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((int) $agg['sesuai'], 0, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((int) $agg['dilewati'], 0, ',', '.') ?></td>
                                    <td class="text-end"><?= $fmtMoney($agg['selisih']) ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rt-table-wrap">
                    <table id="tblPreview" class="table table-sm table-hover align-middle rt-table">
                        <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Dokumen</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th>Barang</th>
                            <th>Gudang</th>
                            <th>Batch</th>
                            <th class="text-end">Qty IN</th>
                            <th class="text-end">Qty OUT</th>
                            <th class="text-end">HPP Lama</th>
                            <th class="text-end">Nilai Lama</th>
                            <th class="text-end">HPP Baru</th>
                            <th class="text-end">Nilai Baru</th>
                            <th class="text-end">Selisih</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($preview)) { ?>
                            <tr><td colspan="15" class="text-center text-muted">Tidak ada baris pada periode ini.</td></tr>
                        <?php } ?>
                        <?php foreach ($preview as $row) {
                            $status = (string) $row['status_aksi'];
                            ?>
                            <tr>
                                <td><?= esc((string) $row['docdate']) ?></td>
                                <td><?= esc((string) $row['docno']) ?></td>
                                <td><?= esc((string) $row['doctype']) ?><?= $row['doctype'] !== '' && $row['jtype'] !== '' ? ' / ' : '' ?><?= esc((string) $row['jtype']) ?></td>
                                <td><?= esc((string) $row['kategori']) ?></td>
                                <td><?= esc((string) $row['idbarang']) ?></td>
                                <td><?= esc((string) $row['idlocation']) ?></td>
                                <td><?= esc((string) $row['batch']) ?></td>
                                <td class="text-end"><?= ((float) $row['qty_in'] !== 0.0) ? $fmtQty($row['qty_in']) : '' ?></td>
                                <td class="text-end"><?= ((float) $row['qty_out'] !== 0.0) ? $fmtQty($row['qty_out']) : '' ?></td>
                                <td class="text-end"><?= $row['harga_lama'] === null ? '' : $fmtPrice($row['harga_lama']) ?></td>
                                <td class="text-end"><?= $row['nilai_lama'] === null ? '' : $fmtMoney($row['nilai_lama']) ?></td>
                                <td class="text-end"><?= $row['harga_baru'] === null ? '' : $fmtPrice($row['harga_baru']) ?></td>
                                <td class="text-end"><?= $row['nilai_baru'] === null ? '' : $fmtMoney($row['nilai_baru']) ?></td>
                                <td class="text-end"><?= $row['selisih'] === null ? '' : $fmtMoney($row['selisih']) ?></td>
                                <td><span class="rt-badge <?= $badgeStatus($status) ?>"><?= esc($status) ?></span></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </div>
<?php } ?>

<div class="card rt-card">
    <div class="card-header">
        <h3 class="card-title"><i class="fa fa-info-circle"></i> Metode &amp; Catatan</h3>
    </div>
    <div class="card-body">
        <ol class="mb-0 ps-3 preview-note">
            <li>Perhitungan memakai <b>rata-rata bergerak</b> per kunci stok
                (<code>idbarang + idlocation + batch</code>), urut <code>docdate, trxdate, idsort, id</code>.
                HPP keluar = <code>saldo_nilai / saldo_qty</code> sebelum baris dihitung.</li>
            <li><b>Penerimaan</b> (LPB/GR/saldo awal) adalah sumber nilai persediaan. Koreksi penerimaan
                hanya menyelaraskan salinan <code>sc_trx.stkblc</code> dengan <code>transaction_dt</code>;
                transaksi dan jurnal masuk tidak diubah.</li>
            <li><b>Pemakaian barang</b> (STKOUT / PMKBRG) dan <b>penggunaan barang produksi</b>
                (WOISSU / MATERIALRELEASE) dihitung ulang dengan HPP rata-rata, lalu
                <code>transaction_dt</code>, <code>stkblc</code>, <code>stkblc_avgcost</code>, snapshot
                dan jurnalnya disesuaikan.</li>
            <li>Baris <b>transfer</b> (TRFWHS / BINMOV / BRNTRF) tidak diubah. Bila nilainya rusak,
                perbaiki dengan <code>sc_trx.fn_fix_transfer_location(docno)</code> lalu jalankan ulang.</li>
            <li>Valas (<code>currcode &lt;&gt; IDR</code>), stok minus tanpa riwayat nilai, dan baris tanpa
                <code>transaction_dt</code> dilewati (status <code>LEWATI_*</code> / <code>TANPA_*</code>).</li>
            <li>Periode yang sudah ditutup (<code>closeperiod</code>) ditolak. Mulai koreksi dari bulan
                paling awal yang salah karena saldo awal berantai ke bulan berikutnya.</li>
            <li>File prosedur: <code>assets/sql/procedure_rebalance_persediaan.sql</code>
                (bagian 1 prosedur, 2 preview, 3 verifikasi, 4 diagnosa transfer, 5 backup/rollback).</li>
        </ol>
    </div>
</div>

</div><!-- /.rebalance-page -->

<script type="text/javascript">
$(function () {
    'use strict';

    var dtLang = (typeof languageDatatable === 'function') ? languageDatatable() : {};

    var dtBase = {
        autoWidth: false,
        scrollX: true,
        deferRender: true,
        language: $.extend({}, dtLang, {
            search: '',
            searchPlaceholder: 'Cari data...',
            lengthMenu: 'Tampilkan _MENU_ baris',
            info: 'Menampilkan _START_-_END_ dari _TOTAL_ baris',
            infoEmpty: 'Tidak ada data',
            zeroRecords: 'Data tidak ditemukan',
            paginate: { previous: '&lsaquo;', next: '&rsaquo;' }
        }),
        dom: '<"rt-dt-top d-flex flex-wrap justify-content-between align-items-center gap-2"lf>t'
           + '<"rt-dt-bottom d-flex flex-wrap justify-content-between align-items-center gap-2"ip>'
    };

    var lengthMenu = [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']];

    $('#btnScopeAll').on('click', function () {
        $('.chk-scope').prop('checked', true);
    });
    $('#btnScopeNone').on('click', function () {
        $('.chk-scope').prop('checked', false);
    });

    if ($.fn.DataTable) {
        $('#tblRingkasan').DataTable($.extend({}, dtBase, {
            pageLength: 10,
            lengthMenu: lengthMenu,
            ordering: false
        }));

        $('#tblPreview').DataTable($.extend({}, dtBase, {
            pageLength: 25,
            lengthMenu: lengthMenu,
            order: [[13, 'desc']]
        }));

        $('#tblKurs').DataTable($.extend({}, dtBase, {
            pageLength: 25,
            lengthMenu: lengthMenu,
            ordering: false
        }));

        $('#tblJurnal').DataTable($.extend({}, dtBase, {
            pageLength: 25,
            lengthMenu: lengthMenu,
            ordering: false
        }));

        $('#tblPreviewKat').DataTable({
            paging: false,
            ordering: false,
            searching: false,
            info: false,
            lengthChange: false,
            dom: 't',
            autoWidth: false,
            scrollX: true,
            language: dtLang
        });
    }
});
</script>
