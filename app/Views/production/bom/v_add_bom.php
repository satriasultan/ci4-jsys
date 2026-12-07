<style>

    .section-block {
        background-color: #e8e8e8;
        border-left: 4px solid #007bff;
        /* border-bottom: 4px solid #007bff;  */
        padding: 20px;
        border-radius: 6px;
        margin-bottom: 30px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.04);
        transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1),
        box-shadow 0.4s ease,
        border-color 0.4s ease;

        transform: scale(1);
        will-change: transform;
    }

    .section-header {
        font-weight: bold;
        color: #007bff;
        margin-bottom: 20px;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
    }

    .section-header i {
        margin-right: 8px;
    }

    .section-block:hover {
        /* transform: scale(1.02); */
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        border-left-color: #024086;
        border-bottom-color: #034081;
    }

    .is-invalid {
        border-color: #dc3545;
    }
    .invalid-feedback {
        display: block;
        color: #dc3545;
        font-size: 0.875em;
    }

    .form-control:disabled, .form-control[readonly] {
        background-color: #dfdfdf;
        opacity: 1;
    }

    .section-divider {
        height: 1px;
        background: linear-gradient(
                to right,
                #007bff 0%,
                #cfe2ff 30%,
                #e8e8e8 100%
        );
        margin: 24px 0;
        border: none;
    }
    /* ===== Custom Table Style ===== */

    .custom-table {
        border-collapse: separate;
        border-spacing: 0;
        font-size: 14px;
    }

    .custom-table thead {
        background: linear-gradient(135deg, #1e3a8a, #2563eb);
        color: #fff;
    }

    .custom-table thead th {
        border: none;
        padding: 12px 10px;
        font-weight: 500;
    }

    .custom-table tbody tr {
        background-color: #ffffff;
        transition: all 0.2s ease-in-out;
    }

    .custom-table tbody tr:hover {
        background-color: #f1f5f9;
    }

    .custom-table tbody td {
        padding: 10px;
        vertical-align: middle;
        border-top: 1px solid #e5e7eb;
    }

    .custom-table input[type="checkbox"] {
        transform: scale(1.1);
        cursor: pointer;
    }



    /* ===============================
   TABLE HEADER STYLE - CORPORATE
================================ */

    #tabspktransfersdtl {
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13px;
        width: 100%;
    }

    /* HEADER */
    #tabspktransfersdtl thead th {
        background: linear-gradient(135deg, #1f2937, #374151);
        color: #ffffff;
        font-weight: 600;
        text-align: center;
        padding: 10px 8px;
        border: 1px solid #dee2e6;
        vertical-align: middle;
        white-space: nowrap;
        position: sticky;
        top: 0;
        z-index: 2;
    }

    /* Rounded corner atas */
    #tabspktransfersdtl thead th:first-child {
        border-top-left-radius: 8px;
    }

    #tabspktransfersdtl thead th:last-child {
        border-top-right-radius: 8px;
    }

    /* BODY CELL */
    #tabspktransfersdtl tbody td {
        padding: 8px;
        border: 1px solid #dee2e6;
        vertical-align: middle;
    }

    /* Zebra row */
    #tabspktransfersdtl tbody tr:nth-child(even) {
        background-color: #f8f9fa;
    }

    /* Hover row */
    #tabspktransfersdtl tbody tr:hover {
        background-color: #e9f2ff;
        transition: all 0.2s ease-in-out;
    }

    /* Alignment sesuai 6 kolom */
    #tabspktransfersdtl tbody td:nth-child(1), /* checkbox */
    #tabspktransfersdtl tbody td:nth-child(4), /* satuan */
    #tabspktransfersdtl tbody td:nth-child(5)  /* quantity */
    {
        text-align: center;
    }


    /* Table Head Untuk Total Row */

    #totalQty, #totalNilai {
        border: 2px solid #6c757d !important; /* Border abu-abu tebal */
        background-color: #f8f9fa;            /* Warna latar sedikit kontras */
        border-radius: 4px;                   /* Membuat sudut sedikit melengkung */
    }







    /* =========================================================
   TAB DETAIL — ELEGAN MODERN
   ========================================================= */
    .detail-tab-wrapper {
        padding: 0;
    }

    .detail-tab-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 20px;
        background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        border-bottom: 1px solid #e2e8f0;
        border-radius: 8px 8px 0 0;
    }

    .detail-tab-header .tab-title {
        font-size: 1rem;
        font-weight: 600;
        color: #1e293b;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .detail-tab-header .tab-title i {
        color: #3b82f6;
        font-size: 1.1rem;
    }

    .detail-tab-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Tombol aksi — modern, proporsional */
    .btn-action {
        width: 38px;
        height: 38px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        border: none;
        font-size: 0.95rem;
        transition: all 0.2s ease;
        box-shadow: 0 2px 4px rgba(0,0,0,0.08);
    }

    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }

    .btn-action.btn-add {
        background: linear-gradient(135deg, #10b981, #059669);
        color: #fff;
    }
    .btn-action.btn-add:hover {
        background: linear-gradient(135deg, #34d399, #10b981);
        color: #fff;
    }

    .btn-action.btn-edit {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: #fff;
    }
    .btn-action.btn-edit:hover {
        background: linear-gradient(135deg, #fbbf24, #f59e0b);
        color: #fff;
    }

    .btn-action.btn-delete {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: #fff;
    }
    .btn-action.btn-delete:hover {
        background: linear-gradient(135deg, #f87171, #ef4444);
        color: #fff;
    }

    /* Body tabel */
    .detail-tab-body {
        padding: 0;
        background: #ffffff;
        border-radius: 0 0 8px 8px;
        margin-top:10px;
    }

    .detail-tab-body .table-responsive {
        border-radius: 0 0 8px 8px;
        overflow: hidden;
    }

    /* Table modern */
    .table-modern {
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13.5px;
    }

    .table-modern thead th {
        background: linear-gradient(135deg, #1e293b, #334155);
        color: #fff;
        font-weight: 600;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 14px;
        border: none;
        white-space: nowrap;
    }

    .table-modern thead th:first-child {
        border-top-left-radius: 0;
    }

    .table-modern tbody td {
        padding: 12px 14px;
        vertical-align: middle;
        border-top: 1px solid #f1f5f9;
        color: #334155;
    }

    .table-modern tbody tr {
        transition: background 0.15s ease;
    }

    .table-modern tbody tr:hover {
        background: #f8fafc;
    }

    .table-modern tbody tr:last-child td {
        border-bottom: none;
    }

    /* Checkbox */
    .table-modern input[type="checkbox"] {
        width: 16px;
        height: 16px;
        cursor: pointer;
        accent-color: #3b82f6;
    }

    /* Footer total */
    .table-modern tfoot th {
        background: #f1f5f9;
        color: #1e293b;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 14px;
        border-top: 2px solid #e2e8f0;
        letter-spacing: 0.3px;
    }

    .table-modern tfoot th.text-end {
        text-align: right;
    }

    .table-modern tfoot th.total-value {
        background: #dbeafe;
        color: #1e40af;
        font-size: 0.95rem;
        text-align: right;
    }

    /* Alert total BOM */
    .total-bom-box {
        margin-top: 20px;
        padding: 16px 24px;
        background: linear-gradient(135deg, #dbeafe, #bfdbfe);
        border-left: 4px solid #3b82f6;
        border-radius: 8px;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        box-shadow: 0 2px 8px rgba(59, 130, 246, 0.15);
    }

    .total-bom-box .label {
        font-size: 0.95rem;
        font-weight: 600;
        color: #1e40af;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .total-bom-box .value {
        font-size: 1.3rem;
        font-weight: 700;
        color: #1e3a8a;
    }

    /* Tab navigation modern */
    #detailBarangTab.nav-tabs {
        border-bottom: 1px solid #e2e8f0;
        padding: 0 20px;
        background: #f8fafc;
    }

    #detailBarangTab .nav-link {
        border: none;
        border-bottom: 3px solid transparent;
        color: #64748b;
        font-weight: 500;
        padding: 14px 20px;
        transition: all 0.2s ease;
    }

    #detailBarangTab .nav-link:hover {
        color: #3b82f6;
        border-bottom-color: #bfdbfe;
    }

    #detailBarangTab .nav-link.active {
        color: #1e40af;
        border-bottom-color: #3b82f6;
        background: transparent;
        font-weight: 600;
    }

</style>
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">

            <!-- LEFT -->
            <div class="col-sm-6">
                <h1 class="m-0">Bill Of Material</h1>
            </div>

            <!-- RIGHT -->
            <div class="col-sm-6 d-flex justify-content-end align-items-center">

                <!-- VERSION -->
                <div style="margin-right: 10px; font-size: 13px;">
                    Menu ID <?php echo $version; ?>
                </div>

                <!-- BREADCRUMB -->
                <ol class="breadcrumb mb-0">

                    <input type="hidden" id="classmenu" value="<?= str_replace('.','_',$kodemenu) ?>">

                    <?php foreach ($y as $y1) { ?>
                        <?php if (trim($y1->kodemenu) != trim($kodemenu)) { ?>
                            <li class="breadcrumb-item">
                                <a href="<?= base_url(trim($y1->linkmenu)) ?>">
                                    <i class="fa <?= trim($y1->iconmenu); ?>"></i>
                                    <?= trim($y1->namamenu); ?>
                                </a>
                            </li>
                        <?php } else { ?>
                            <li class="breadcrumb-item active">
                                <i class="fa <?= trim($y1->iconmenu); ?>"></i>
                                <?= trim($y1->namamenu); ?>
                            </li>
                        <?php } ?>
                    <?php } ?>

                </ol>
            </div>

        </div>
    </div>
</div>

<?php echo $message;?>
<?php
$isIT = isset($userinfo['rolename']) && trim($userinfo['rolename']) === 'IT';
$disabled = $isIT ? '' : 'disabled';

/* =====================================================
 * AUTOFILL INPUT AWAL CABANG / JOB
 * Cabang mengikuti session user login.
 * Hanya PT JATIM TAMAN STEEL yang boleh memilih bebas.
 * ===================================================== */
$sessionBranchId   = trim((string) session()->get('idbranchjob'));
$sessionBranchName = strtoupper(trim((string) session()->get('nmbranchjob')));

// Normalisasi agar variasi penulisan (PT / PT. / spasi ganda) tetap dikenali
$sessionBranchKey = preg_replace('/[^A-Z0-9]/', '', $sessionBranchName);
$canChooseBranch  = $sessionBranchKey !== ''
        && strpos($sessionBranchKey, 'PTJATIMTAMANSTEEL') === 0;
?>
<div class="row">
    <!-- left column -->
    <form action="<?= base_url('production/trans/final_input_bom') ?>" method="post" id="formStandarCostMst">
        <div class="col-md-12">
            <!-- jquery validation -->
            <style>
                /* =========================================================
                   CORPORATE THEME VARIABLES
                ========================================================= */
                .corp-form-container {
                    --corp-primary:       #1e3a5f;
                    --corp-primary-hover: #152a45;
                    --corp-primary-light: #e8eef5;
                    --corp-text:          #1a202c;
                    --corp-text-muted:    #64748b;
                    --corp-border:        #cbd5e1;
                    --corp-bg-light:      #f8fafc;
                    --corp-bg-section:    #ffffff;
                    --corp-bg-disabled:   #f1f5f9;
                    --corp-success:       #16a34a;
                    --corp-warning:       #ffc107;
                    --corp-danger:        #dc2626;
                    --corp-radius:        6px;
                    --corp-shadow:        0 1px 3px rgba(15, 23, 42, 0.06);

                    font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
                    color: var(--corp-text, #1f2937);
                    font-size: 13.5px;
                }

                /* =========================================================
                   CARD
                ========================================================= */
                .corp-form-container .card {
                    border: 1px solid var(--corp-border, #c3ccd8);
                    border-radius: var(--corp-radius, 6px);
                    box-shadow: var(--corp-shadow, 0 2px 6px rgba(15,23,42,.12));
                    overflow: hidden;
                    background: var(--corp-bg-section, #f9fafb);
                }

                /* warna background header mengikuti global corporate header (layout) */
                .corp-form-container .card-header {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    color: #ffffff;
                    border-bottom: none;
                }

                .corp-form-container .card-header h3 {
                    float: none;
                    margin: 0;
                    font-size: 15px;
                    font-weight: 600;
                    line-height: 1.4;
                    letter-spacing: 0.3px;
                    text-transform: uppercase;
                    color: #ffffff;
                }

                .corp-form-container .card-header h3 i {
                    margin-right: 8px;
                    font-size: 14px;
                }

                /* hilangkan clearfix bootstrap (::before/::after) agar tombol bisa mentok kanan */
                .corp-form-container .card-header::before,
                .corp-form-container .card-header::after {
                    display: none !important;
                }

                .corp-form-container .card-header .card-title {
                    flex: 0 1 auto;
                    margin: 0 auto 0 0;
                }

                .corp-form-container .card-header .header-actions {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    margin-left: auto;
                    float: none;
                    flex: 0 0 auto;
                }

                .corp-form-container .card-body {
                    padding: 22px;
                    background: var(--corp-bg-light, #f6f8fb);
                }

                .corp-form-container .card-footer {
                    background: var(--corp-bg-light, #f6f8fb) !important;
                    border-top: 1px solid var(--corp-border, #c3ccd8) !important;
                    padding: 14px 22px;
                }

                .corp-form-container .card-footer::after {
                    content: "";
                    display: block;
                    clear: both;
                }

                /* =========================================================
                   SECTION BLOCK
                ========================================================= */
                .corp-form-container .section-block {
                    background: var(--corp-bg-section, #f9fafb);
                    border: 1px solid var(--corp-border, #c3ccd8);
                    border-radius: var(--corp-radius, 6px);
                    padding: 20px 22px;
                    margin-bottom: 0;
                    box-shadow: var(--corp-shadow, 0 2px 6px rgba(15,23,42,.12));
                    transform: none;
                    will-change: auto;
                    transition: none;
                }

                .corp-form-container .section-block:hover {
                    box-shadow: var(--corp-shadow, 0 2px 6px rgba(15,23,42,.12));
                    border-color: var(--corp-border, #c3ccd8);
                }

                .corp-form-container .section-header {
                    display: flex;
                    align-items: center;
                    font-size: 13px;
                    font-weight: 700;
                    color: var(--corp-primary, #1e3a5f);
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    margin-bottom: 18px;
                    padding-bottom: 10px;
                    border-bottom: 1px solid var(--corp-border, #c3ccd8);
                }

                .corp-form-container .section-header i {
                    margin-right: 8px;
                    font-size: 14px;
                    color: var(--corp-primary, #1e3a5f);
                }

                /* =========================================================
                   FORM ELEMENTS
                ========================================================= */
                .corp-form-container .form-group {
                    margin-bottom: 16px;
                }

                .corp-form-container label {
                    display: block;
                    font-size: 12px;
                    font-weight: 600;
                    color: var(--corp-text, #1f2937);
                    text-transform: uppercase;
                    letter-spacing: 0.3px;
                    margin-bottom: 6px;
                }

                /* tanda wajib isi (*) */
                .corp-form-container label span[style*="color: red"] {
                    color: var(--corp-danger, #dc2626) !important;
                    font-weight: 700;
                }

                .corp-form-container .form-control,
                .corp-form-container .form-select,
                .corp-form-container select.form-control {
                    border: 1px solid var(--corp-border, #c3ccd8);
                    border-radius: 4px;
                    padding: 8px 12px;
                    font-size: 13px;
                    color: var(--corp-text, #1f2937);
                    background-color: #ffffff;
                    height: auto;
                    min-height: 36px;
                    transition: border-color 0.15s, box-shadow 0.15s;
                }

                .corp-form-container .form-control:focus,
                .corp-form-container .form-select:focus,
                .corp-form-container select.form-control:focus {
                    border-color: var(--corp-primary, #1e3a5f);
                    box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.12);
                    outline: none;
                }

                .corp-form-container textarea.form-control {
                    min-height: 76px;
                    resize: vertical;
                }

                /* Keterangan pada header dibuat lebih pendek agar tampilan ramping */
                .corp-form-container #keterangan {
                    min-height: 84px;
                    height: auto;
                }

                .corp-form-container .form-control:disabled,
                .corp-form-container .form-control[readonly] {
                    background-color: var(--corp-bg-disabled, #e5e7eb);
                    color: var(--corp-text-muted, #6b7280);
                    opacity: 1;
                    cursor: not-allowed;
                    border-color: var(--corp-border, #c3ccd8);
                }

                /* =========================================================
                   SELECT2 (corporate override)
                ========================================================= */
                .corp-form-container .select2-container .select2-selection--single {
                    height: 36px !important;
                    border: 1px solid var(--corp-border, #c3ccd8) !important;
                    border-radius: 4px !important;
                    background-color: #ffffff;
                }

                .corp-form-container .select2-container--focus .select2-selection--single,
                .corp-form-container .select2-container--open .select2-selection--single {
                    border-color: var(--corp-primary, #1e3a5f) !important;
                    box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.12);
                }

                .corp-form-container .select2-container .select2-selection--single .select2-selection__rendered {
                    line-height: 34px !important;
                    padding-left: 10px !important;
                    padding-right: 24px !important;
                    font-size: 13px;
                    color: var(--corp-text, #1f2937) !important;
                }

                .corp-form-container .select2-container .select2-selection--single .select2-selection__placeholder {
                    color: var(--corp-text-muted, #6b7280);
                }

                .corp-form-container .select2-container .select2-selection--single .select2-selection__clear {
                    font-size: 16px;
                    color: var(--corp-text-muted, #6b7280);
                }

                .corp-form-container .select2-container .select2-selection--single .select2-selection__arrow {
                    height: 34px !important;
                    right: 6px;
                }

                .corp-form-container .select2-dropdown {
                    border-color: var(--corp-border, #c3ccd8) !important;
                    border-radius: 4px;
                    font-size: 13px;
                }

                .corp-form-container .select2-results__option--highlighted {
                    background-color: var(--corp-primary, #1e3a5f) !important;
                    color: #ffffff !important;
                }

                /* =========================================================
                   CHECKBOX
                ========================================================= */
                .corp-form-container input[type="checkbox"] {
                    width: 15px;
                    height: 15px;
                    accent-color: var(--corp-primary, #1e3a5f);
                    cursor: pointer;
                    vertical-align: middle;
                }

                /* =========================================================
                   BUTTONS
                ========================================================= */
                .corp-form-container .btn {
                    font-size: 12.5px;
                    font-weight: 600;
                    letter-spacing: 0.4px;
                    text-transform: uppercase;
                    padding: 9px 20px;
                    border: 1px solid transparent;
                    border-radius: 4px;
                    box-shadow: none;
                    transition: all 0.15s ease;
                }

                .corp-form-container .btn i {
                    margin-right: 5px;
                }

                .corp-form-container .btn-lg {
                    font-size: 12.5px;
                    padding: 9px 20px;
                }

                .corp-form-container .btn-primary,
                .corp-form-container .btn-primary:focus {
                    background-color: var(--corp-primary, #1e3a5f);
                    border-color: var(--corp-primary, #1e3a5f);
                    color: #ffffff;
                }

                .corp-form-container .btn-primary:hover {
                    background-color: var(--corp-primary-hover, #16304f);
                    border-color: var(--corp-primary-hover, #16304f);
                    color: #ffffff;
                    box-shadow: 0 2px 6px rgba(30, 58, 95, 0.25);
                }

                .corp-form-container .btn-success {
                    background-color: var(--corp-success, #16a34a);
                    border-color: var(--corp-success, #16a34a);
                    color: #ffffff;
                }

                .corp-form-container .btn-success:hover,
                .corp-form-container .btn-success:focus {
                    background-color: #15803d;
                    border-color: #15803d;
                    color: #ffffff;
                    box-shadow: 0 2px 6px rgba(22, 163, 74, 0.25);
                }

                .corp-form-container .btn-warning {
                    background-color: var(--corp-warning, #d97706);
                    border-color: var(--corp-warning, #d97706);
                    color: #212529;
                }

                .corp-form-container .btn-warning:hover,
                .corp-form-container .btn-warning:focus {
                    background-color: #e0a800;
                    border-color: #d39e00;
                    color: #212529;
                    box-shadow: 0 2px 6px rgba(180, 140, 0, 0.25);
                }

                .corp-form-container .btn-danger {
                    background-color: var(--corp-danger, #dc2626);
                    border-color: var(--corp-danger, #dc2626);
                    color: #ffffff;
                }

                .corp-form-container .btn-danger:hover,
                .corp-form-container .btn-danger:focus {
                    background-color: #b91c1c;
                    border-color: #b91c1c;
                    color: #ffffff;
                    box-shadow: 0 2px 6px rgba(220, 38, 38, 0.25);
                }

                .corp-form-container .btn-default,
                .corp-form-container .btn-secondary {
                    background-color: #ffffff;
                    border-color: var(--corp-border, #c3ccd8);
                    color: var(--corp-text, #1f2937);
                }

                .corp-form-container .btn-default:hover,
                .corp-form-container .btn-secondary:hover,
                .corp-form-container .btn-secondary:focus {
                    background-color: var(--corp-bg-disabled, #e5e7eb);
                    border-color: var(--corp-text-muted, #6b7280);
                    color: var(--corp-text, #1f2937);
                }

                /* Tombol aksi pada header card */
                .corp-form-container .card-header .btn {
                    padding: 8px 12px;
                    font-size: 13px;
                    line-height: 1;
                    border-radius: 4px;
                }

                .corp-form-container .card-header .btn i {
                    margin-right: 0;
                }

                .corp-form-container .card-header .btn:hover {
                    transform: translateY(-1px);
                    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.25);
                }

                .corp-form-container .card-header .action-btn {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    min-width: 38px;
                    min-height: 32px;
                }

                /* =========================================================
                   TABLE DETAIL
                ========================================================= */
                .corp-form-container #tabppdtl {
                    background-color: #ffffff;
                    margin-bottom: 0 !important;
                    border: 1px solid var(--corp-border, #c3ccd8);
                    border-radius: 4px;
                    overflow: hidden;
                    font-size: 13px;
                }

                .corp-form-container #tabppdtl thead th {
                    background: var(--corp-primary, #1e3a5f) !important;
                    color: #ffffff !important;
                    padding: 11px 12px !important;
                    border: none !important;
                    font-size: 11.5px;
                    font-weight: 700;
                    letter-spacing: 0.4px;
                    text-align: left;
                    text-transform: uppercase;
                    vertical-align: middle;
                    white-space: nowrap;
                }

                .corp-form-container #tabppdtl thead th:first-child {
                    text-align: center;
                }

                .corp-form-container #tabppdtl thead th span.dt-column-order::before,
                .corp-form-container #tabppdtl thead th span.dt-column-order::after {
                    color: rgba(255, 255, 255, 0.55) !important;
                }

                .corp-form-container #tabppdtl tbody td {
                    padding: 10px 12px !important;
                    border-color: var(--corp-border, #c3ccd8) !important;
                    vertical-align: middle;
                    color: var(--corp-text, #1f2937);
                }

                .corp-form-container #tabppdtl tbody tr:hover {
                    background-color: var(--corp-primary-light, #e8eef7) !important;
                }

                /* DataTables control */
                .corp-form-container .dataTables_wrapper .dataTables_length,
                .corp-form-container .dataTables_wrapper .dataTables_filter,
                .corp-form-container .dataTables_wrapper .dataTables_info {
                    font-size: 12.5px;
                    color: var(--corp-text-muted, #6b7280);
                }

                .corp-form-container .dataTables_wrapper .dataTables_length select,
                .corp-form-container .dataTables_wrapper .dataTables_filter input {
                    border: 1px solid var(--corp-border, #c3ccd8);
                    border-radius: 4px;
                    padding: 5px 10px;
                    font-size: 12.5px;
                    color: var(--corp-text, #1f2937);
                    background-color: #ffffff;
                    outline: none;
                }

                .corp-form-container .dataTables_wrapper .dataTables_filter input:focus,
                .corp-form-container .dataTables_wrapper .dataTables_length select:focus {
                    border-color: var(--corp-primary, #1e3a5f);
                    box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.12);
                }

                /* =========================================================
                   MODAL
                ========================================================= */
                .corp-form-container .modal-content {
                    border: none;
                    border-radius: var(--corp-radius, 6px);
                    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.25);
                }

                .corp-form-container .modal-header {
                    color: #ffffff;
                    border-bottom: none;
                }

                .corp-form-container .modal-header .modal-title {
                    font-size: 14px;
                    font-weight: 600;
                    letter-spacing: 0.3px;
                    text-transform: uppercase;
                    color: #ffffff;
                }

                /* icon judul modal (dipertahankan walau judul diubah oleh JS) */
                .corp-form-container #modalDetailPPLabel::before {
                    content: "\f044"; /* fa-pencil-square-o */
                    font-family: FontAwesome, "Font Awesome 5 Free", sans-serif;
                    font-weight: normal;
                    margin-right: 8px;
                }

                .corp-form-container #modalNewSpecLabel::before {
                    content: "\f0fe"; /* fa-plus-square-o */
                    font-family: FontAwesome, "Font Awesome 5 Free", sans-serif;
                    font-weight: normal;
                    margin-right: 8px;
                }

                .corp-form-container .modal-body {
                    padding: 20px 22px;
                    background: var(--corp-bg-light, #f6f8fb);
                }

                /* =========================================================
                   MODAL FORM CONTROL - UKURAN SERAGAM
                   Samakan tinggi input, select, dan Select2 di semua modal.
                ========================================================= */
                .corp-form-container .modal .form-control,
                .corp-form-container .modal select.form-control,
                .corp-form-container .modal input.form-control {
                    box-sizing: border-box;
                    width: 100%;
                    height: 36px !important;
                    min-height: 36px !important;
                    padding: 7px 10px;
                    font-size: 13px;
                    line-height: 20px;
                    border: 1px solid var(--corp-border, #c3ccd8);
                    border-radius: 4px;
                }

                .corp-form-container .modal textarea.form-control {
                    height: auto !important;
                    min-height: 76px !important;
                    padding: 8px 10px;
                    line-height: 1.4;
                    resize: vertical;
                }

                .corp-form-container .modal .select2-container {
                    width: 100% !important;
                }

                .corp-form-container .modal .select2-container .select2-selection--single {
                    box-sizing: border-box;
                    height: 36px !important;
                    min-height: 36px !important;
                    border: 1px solid var(--corp-border, #c3ccd8) !important;
                    border-radius: 4px !important;
                }

                .corp-form-container .modal .select2-container .select2-selection--single .select2-selection__rendered {
                    height: 34px;
                    line-height: 34px !important;
                    padding-left: 10px !important;
                    padding-right: 28px !important;
                    font-size: 13px;
                }

                .corp-form-container .modal .select2-container .select2-selection--single .select2-selection__arrow {
                    height: 34px !important;
                    right: 6px;
                }

                .corp-form-container .modal .form-group {
                    margin-bottom: 16px;
                }

                .corp-form-container .modal-footer {
                    background: var(--corp-bg-light, #f6f8fb) !important;
                    border-top: 1px solid var(--corp-border, #c3ccd8);
                    padding: 12px 22px;
                }

                .corp-form-container #btnNew {
                    margin-left: 8px;
                    white-space: nowrap;
                }

                /* =========================================================
                   VALIDATION
                ========================================================= */
                .corp-form-container .is-invalid,
                .corp-form-container .form-control.is-invalid {
                    border-color: var(--corp-danger, #dc2626) !important;
                }

                .corp-form-container .invalid-feedback {
                    display: block;
                    color: var(--corp-danger, #dc2626);
                    font-size: 11.5px;
                    margin-top: 4px;
                }

                /* =========================================================
                   QUICK DATE (ESTIMASI PAKAI) BUTTONS
                ========================================================= */
                .corp-form-container #estpakai_buttons {
                    margin-top: 6px;
                }

                .corp-form-container .estpakai-btn {
                    padding: 5px 12px !important;
                    background-color: #ffffff !important;
                    color: var(--corp-primary, #1e3a5f) !important;
                    border: 1px solid var(--corp-border, #c3ccd8) !important;
                    border-radius: 4px !important;
                    font-size: 11.5px !important;
                    font-weight: 600;
                    text-transform: uppercase;
                    letter-spacing: 0.3px;
                    cursor: pointer;
                    transition: all 0.15s ease;
                }

                .corp-form-container .estpakai-btn:hover {
                    background-color: var(--corp-primary-light, #e8eef7) !important;
                    border-color: var(--corp-primary, #1e3a5f) !important;
                    color: var(--corp-primary, #1e3a5f) !important;
                }

                .corp-form-container .estpakai-btn.active {
                    background-color: var(--corp-primary, #1e3a5f) !important;
                    border-color: var(--corp-primary, #1e3a5f) !important;
                    color: #ffffff !important;
                }

                /* =========================================================
                   PAGE HEADER / BREADCRUMB
                ========================================================= */
                .corp-form-container .content-header {
                    padding: 4px 0 14px;
                }

                .corp-form-container .content-header h1 {
                    font-size: 18px;
                    font-weight: 700;
                    letter-spacing: 0.3px;
                    color: var(--corp-primary, #1e3a5f);
                    text-transform: uppercase;
                }

                .corp-form-container .content-header .breadcrumb {
                    background: transparent;
                    padding: 0;
                    margin: 0;
                    font-size: 12px;
                }

                .corp-form-container .content-header .breadcrumb-item,
                .corp-form-container .content-header .breadcrumb-item a {
                    color: var(--corp-text-muted, #6b7280);
                    font-size: 12px;
                }

                .corp-form-container .content-header .breadcrumb-item a:hover {
                    color: var(--corp-primary, #1e3a5f);
                    text-decoration: none;
                }

                .corp-form-container .content-header .breadcrumb-item.active {
                    color: var(--corp-primary, #1e3a5f);
                    font-weight: 600;
                }

                /* =========================================================
                   RESPONSIVE TWEAK
                ========================================================= */
                @media (max-width: 768px) {
                    .corp-form-container .card-body {
                        padding: 14px;
                    }

                    .corp-form-container .section-block {
                        padding: 16px 14px;
                    }

                    .corp-form-container .card-header {
                        flex-wrap: wrap;
                    }
                }



                /* =========================================================
                   ACCESSIBILITY: HIGH CONTRAST & READABLE FORM FIELDS
                   Prioritas: teks input hitam, ukuran lebih besar, mudah dibaca
                ========================================================= */
                .corp-form-container .form-control,
                .corp-form-container .custom-select,
                .corp-form-container select,
                .corp-form-container input,
                .corp-form-container textarea,
                .modal .form-control,
                .modal .custom-select,
                .modal select,
                .modal input,
                .modal textarea {
                    color: #111111 !important;
                    font-size: 15px !important;
                    font-weight: 600 !important;
                    line-height: 1.45 !important;
                    letter-spacing: 0.15px;
                    border-color: #9ca3af !important;
                }

                .corp-form-container .form-control,
                .corp-form-container .custom-select,
                .modal .form-control,
                .modal .custom-select {
                    min-height: 40px;
                    padding: 8px 11px !important;
                    background-color: #ffffff;
                }

                .corp-form-container textarea.form-control,
                .modal textarea.form-control {
                    min-height: 96px;
                    line-height: 1.5 !important;
                    resize: vertical;
                }

                /* Field readonly/disabled tetap terbaca jelas */
                .corp-form-container .form-control:disabled,
                .corp-form-container .form-control[readonly],
                .corp-form-container select:disabled,
                .modal .form-control:disabled,
                .modal .form-control[readonly],
                .modal select:disabled {
                    color: #202020 !important;
                    -webkit-text-fill-color: #202020 !important;
                    opacity: 1 !important;
                    background-color: #e9edf2 !important;
                }

                /* Placeholder jangan terlalu pucat */
                .corp-form-container .form-control::placeholder,
                .modal .form-control::placeholder {
                    color: #555555 !important;
                    opacity: 1 !important;
                    font-weight: 500 !important;
                }

                /* Label dibuat lebih besar dan tegas */
                .corp-form-container label,
                .modal label {
                    color: #111827 !important;
                    font-size: 13px !important;
                    font-weight: 700 !important;
                }

                /* Select2 single select */
                .corp-form-container .select2-container--default .select2-selection--single,
                .modal .select2-container--default .select2-selection--single {
                    min-height: 40px !important;
                    height: 40px !important;
                    border: 1px solid #9ca3af !important;
                    background-color: #ffffff !important;
                }

                .corp-form-container .select2-container--default .select2-selection--single .select2-selection__rendered,
                .modal .select2-container--default .select2-selection--single .select2-selection__rendered {
                    color: #111111 !important;
                    font-size: 15px !important;
                    font-weight: 600 !important;
                    line-height: 38px !important;
                    padding-left: 11px !important;
                }

                .corp-form-container .select2-container--default .select2-selection--multiple,
                .modal .select2-container--default .select2-selection--multiple {
                    min-height: 40px !important;
                    border-color: #9ca3af !important;
                    background-color: #ffffff !important;
                }

                .corp-form-container .select2-container--default .select2-selection--multiple .select2-selection__choice,
                .modal .select2-container--default .select2-selection--multiple .select2-selection__choice {
                    color: #111111 !important;
                    font-size: 14px !important;
                    font-weight: 600 !important;
                }

                /* Opsi dropdown Select2 */
                .select2-container--default .select2-results__option {
                    color: #111111 !important;
                    font-size: 14px !important;
                    font-weight: 500 !important;
                    padding: 8px 10px !important;
                }

                .select2-container--default .select2-results__option--highlighted[aria-selected] {
                    color: #ffffff !important;
                    background-color: #1e3a5f !important;
                }

                /* Tombol tetap jelas dan mudah dikenali */
                .corp-form-container .btn,
                .modal .btn {
                    font-size: 13px;
                    font-weight: 700;
                }

                /* Fokus keyboard/input lebih terlihat */
                .corp-form-container .form-control:focus,
                .corp-form-container select:focus,
                .corp-form-container textarea:focus,
                .modal .form-control:focus,
                .modal select:focus,
                .modal textarea:focus {
                    color: #111111 !important;
                    border-color: #1e3a5f !important;
                    box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.18) !important;
                    outline: none;
                }
                /* Select2 dalam modal Detail PP */
                #modalDetailPP .select2-container {
                    width: 100% !important;
                    max-width: 100% !important;
                }

                #modalDetailPP .select2-container--open {
                    z-index: 1065 !important;
                }

                #modalDetailPP .select2-dropdown {
                    box-sizing: border-box !important;
                    max-width: 100% !important;
                    z-index: 1065 !important;
                }

                #modalDetailPP .select2-selection {
                    width: 100% !important;
                    box-sizing: border-box !important;
                }



                /* ============================================
                   J-ACCOUNTING - DATATABLE HIGH CONTRAST
                   LARGE TEXT ACCESSIBILITY
                   ============================================ */

                /* FONT GLOBAL DATATABLE */
                #tableDetailPP,
                #tableDetailPP_wrapper {
                    font-family: Arial, "Segoe UI", sans-serif !important;
                    font-size: 15px !important;
                    -webkit-font-smoothing: auto !important;
                }

                /* ISI TABEL */
                #tableDetailPP tbody tr td {
                    color: #000000 !important;
                    background: #FFFFFF !important;
                    font-family: Arial, sans-serif !important;
                    font-size: 15px !important;
                    font-weight: 700 !important;
                    line-height: 1.5 !important;
                    padding: 13px 11px !important;
                    border: 1px solid #A0A0A0 !important;
                    vertical-align: middle !important;
                }

                /* HEADER TABEL */
                #tableDetailPP thead th {
                    background: #19385F !important;
                    color: #FFFFFF !important;
                    font-family: Arial, sans-serif !important;
                    font-size: 14px !important;
                    font-weight: 700 !important;
                    padding: 14px 11px !important;
                    border: 1px solid #19385F !important;
                }

                /* HOVER BARIS */
                #tableDetailPP tbody tr:hover td {
                    background: #FFF0B3 !important;
                    color: #000000 !important;
                }

                /* BARIS TERPILIH */
                #tableDetailPP tbody tr.selected td {
                    background: #DCEBFA !important;
                    color: #000000 !important;
                    font-weight: 700 !important;
                }

                /* CHECKBOX */
                #tableDetailPP input[type="checkbox"] {
                    width: 19px !important;
                    height: 19px !important;
                    accent-color: #19385F;
                    cursor: pointer;
                }

                /* SEARCH DATATABLE */
                #tableDetailPP_wrapper .dataTables_filter label {
                    color: #000000 !important;
                    font-size: 15px !important;
                    font-weight: 700 !important;
                }

                #tableDetailPP_wrapper .dataTables_filter input {
                    color: #000000 !important;
                    background: #FFFFFF !important;
                    border: 1px solid #666666 !important;
                    font-size: 15px !important;
                    font-weight: 600 !important;
                    min-height: 40px !important;
                }

                /* PAGINATION INFO */
                #tableDetailPP_wrapper .dataTables_info {
                    color: #222222 !important;
                    font-size: 14px !important;
                    font-weight: 600 !important;
                }

                /* EMPTY TABLE */
                #tableDetailPP tbody td.dataTables_empty {
                    color: #000000 !important;
                    font-size: 15px !important;
                    font-weight: 700 !important;
                    padding: 18px !important;
                }

                /* BORDER TABLE */
                #tableDetailPP {
                    border: 1px solid #777777 !important;
                    border-collapse: collapse !important;
                }

            </style>
            <style>
                /* ===== Production: corporate (master form only) ===== */
                .corp-form-container .card-header {
                    background: #1e3a5f !important;
                    color: #ffffff !important;
                }
            </style>

            <style id="bom-grid-theme">
                /* =========================================================================
                   Standart Cost — grid detail bergaya pmk_brng (inline input, sticky header)
                   Blok diletakkan paling akhir agar menimpa tema tabel sebelumnya.
                   ========================================================================= */

                .corp-form-container .bom-detail-scroll {
                    max-height: 560px;
                    max-height: min(620px, 68vh);
                    overflow: auto;
                    border: 1px solid var(--corp-primary, #1e3a5f);
                    border-radius: 6px;
                    background: #ffffff;
                    box-shadow: inset 0 1px 2px rgba(0, 0, 0, .06);
                }

                .corp-form-container .bom-detail-scroll::-webkit-scrollbar {
                    width: 12px;
                    height: 12px;
                }

                .corp-form-container .bom-detail-scroll::-webkit-scrollbar-track {
                    background: #eef2f7;
                }

                .corp-form-container .bom-detail-scroll::-webkit-scrollbar-thumb {
                    background: #19385f;
                    border: 2px solid #eef2f7;
                    border-radius: 6px;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) {
                    width: 100%;
                    min-width: 1100px;
                    margin-bottom: 0 !important;
                    border: none !important;
                    border-radius: 0 !important;
                    /* wajib visible: overflow hidden mematikan sticky header */
                    overflow: visible !important;
                    font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif !important;
                    font-size: 12.5px !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) thead th {
                    position: sticky !important;
                    top: 0 !important;
                    z-index: 3 !important;
                    padding: 9px 9px !important;
                    font-size: 12px !important;
                    font-weight: 700 !important;
                    line-height: 1.25 !important;
                    letter-spacing: .3px;
                    text-transform: uppercase;
                    white-space: nowrap !important;
                    vertical-align: middle !important;
                    color: #ffffff !important;
                    background: var(--corp-primary, #1e3a5f) !important;
                    border: 1px solid var(--corp-primary, #1e3a5f) !important;
                    border-bottom: 2px solid #102a45 !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr td {
                    padding: 4px 7px !important;
                    font-size: 12.5px !important;
                    font-weight: 600 !important;
                    line-height: 1.25 !important;
                    vertical-align: middle !important;
                    border: 1px solid #c3ccd8 !important;
                    white-space: nowrap;
                    background: #ffffff !important;
                    color: #1a202c !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr:nth-child(even):not(.bom-row-draft):not(.bom-row-checked) td {
                    background: #f6f8fb !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr:hover:not(.bom-row-draft) td {
                    background: #fff0b3 !important;
                    color: #000000 !important;
                }

                /* baris yang checkbox-nya dicentang */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-row-checked td {
                    background: #d6e8fb !important;
                    color: #000000 !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-row-checked:hover td {
                    background: #c6def8 !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-row-checked td:first-child {
                    box-shadow: inset 3px 0 0 0 var(--corp-primary, #1e3a5f);
                }

                /* empty state */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-empty-row td {
                    padding: 16px 10px !important;
                    font-size: 12.5px !important;
                    font-weight: 600 !important;
                    text-align: center;
                    color: var(--corp-text-muted, #6b7280) !important;
                    background: #ffffff !important;
                    cursor: pointer;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-empty-row:hover td {
                    background: #eef6ff !important;
                    color: var(--corp-primary, #1e3a5f) !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-empty-row td:focus {
                    outline: 2px solid var(--corp-primary, #1e3a5f);
                    outline-offset: -3px;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-empty-row td i {
                    margin-right: 6px;
                    font-size: 15px;
                    color: var(--corp-primary, #1e3a5f);
                }

                /* baris editor (draft / edit) */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-row-draft td {
                    background: #fffbea !important;
                    border-top: 2px solid var(--corp-primary, #1e3a5f) !important;
                    box-shadow: inset 0 0 0 1px #f2d98a;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-row-editing td {
                    background: #e8f1fb !important;
                }

                /* kolom no & aksi */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) .bom-col-no {
                    width: 46px !important;
                    min-width: 46px !important;
                    text-align: center;
                    padding-left: 2px !important;
                    padding-right: 2px !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) .bom-col-aksi {
                    width: 78px !important;
                    min-width: 78px !important;
                    text-align: center;
                    padding-left: 2px !important;
                    padding-right: 2px !important;
                    white-space: nowrap;
                }

                /* input & select di dalam sel */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .form-control,
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .form-select {
                    width: 100% !important;
                    height: 30px !important;
                    min-height: 30px !important;
                    padding: 3px 7px !important;
                    font-size: 12.5px !important;
                    font-weight: 600 !important;
                    line-height: 1.3 !important;
                    color: var(--corp-text, #1f2937) !important;
                    background: #ffffff !important;
                    border: 1px solid #9fb3c8 !important;
                    border-radius: 4px !important;
                    box-shadow: none !important;
                    box-sizing: border-box !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .form-control:focus,
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .form-select:focus {
                    border-color: var(--corp-primary, #1e3a5f) !important;
                    box-shadow: 0 0 0 2px rgba(30, 58, 95, .18) !important;
                    outline: none !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .form-control[readonly] {
                    background: var(--corp-bg-disabled, #e5e7eb) !important;
                    color: #24384f !important;
                    font-weight: 700 !important;
                    cursor: default;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .form-control.text-end {
                    text-align: right !important;
                }

                /* select2 di dalam sel */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .select2-container {
                    width: 100% !important;
                    min-width: 200px;
                    margin: 0 !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .select2-container .select2-selection--single {
                    height: 30px !important;
                    min-height: 30px !important;
                    display: flex !important;
                    align-items: center !important;
                    border: 1px solid #9fb3c8 !important;
                    border-radius: 4px !important;
                    background: #ffffff !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .select2-container .select2-selection--single .select2-selection__rendered {
                    flex: 1 1 auto;
                    padding-left: 7px !important;
                    padding-right: 20px !important;
                    margin: 0 !important;
                    font-size: 12.5px !important;
                    font-weight: 600 !important;
                    line-height: 28px !important;
                    color: var(--corp-text, #1f2937) !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .select2-container .select2-selection--single .select2-selection__arrow {
                    top: 2px !important;
                    height: 26px !important;
                    right: 2px !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .select2-container--focus .select2-selection--single,
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .select2-container--open .select2-selection--single {
                    border-color: var(--corp-primary, #1e3a5f) !important;
                    box-shadow: 0 0 0 2px rgba(30, 58, 95, .18) !important;
                }

                /* tombol aksi 26px */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .bom-btn {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    width: 26px;
                    height: 26px;
                    margin: 0 1px;
                    padding: 0;
                    font-size: 12px;
                    color: #ffffff;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    transition: background .12s ease, transform .12s ease;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .bom-btn:hover {
                    transform: translateY(-1px);
                    box-shadow: 0 2px 5px rgba(15, 23, 42, .22);
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .bom-btn-save {
                    background: var(--corp-success, #16a34a);
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .bom-btn-edit {
                    background: #d97706;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .bom-btn-delete {
                    background: var(--corp-danger, #dc2626);
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .bom-btn-cancel {
                    background: #64748b;
                }

                /* Saat ada baris yang sedang diedit/diinput: sembunyikan tombol edit baris lain
                   supaya tidak ada dua baris dalam mode edit sekaligus (pola pmk_brng). */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl).bom-editing tbody tr.bom-row-saved .bom-btn-edit {
                    display: none !important;
                }

                /* teks read-only baris tersimpan */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) .bom-readonly-text {
                    display: block;
                    max-width: 210px;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) .bom-readonly-number {
                    display: block;
                    text-align: right;
                    font-variant-numeric: tabular-nums;
                }

                /* checkbox */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) input[type="checkbox"] {
                    width: 16px !important;
                    height: 16px !important;
                    accent-color: var(--corp-primary, #1e3a5f) !important;
                    cursor: pointer;
                    vertical-align: middle;
                }

                /* ===== header sortable (pengganti ordering DataTables) ===== */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) thead th.bom-sortable {
                    cursor: pointer;
                    user-select: none;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) thead th.bom-sortable::after {
                    content: " \25B2\25BC";
                    font-size: 9px;
                    opacity: .45;
                    margin-left: 3px;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) thead th.bom-sort-asc::after {
                    content: " \25B2";
                    opacity: 1;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) thead th.bom-sort-desc::after {
                    content: " \25BC";
                    opacity: 1;
                }

                /* ===== field wajib belum terisi (pengganti Swal) ===== */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .bom-invalid {
                    border-color: var(--corp-danger, #dc2626) !important;
                    background: #fef2f2 !important;
                    box-shadow: 0 0 0 2px rgba(220, 38, 38, .15) !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody td .select2-container .select2-selection--single.bom-invalid {
                    border-color: var(--corp-danger, #dc2626) !important;
                    background: #fef2f2 !important;
                    box-shadow: 0 0 0 2px rgba(220, 38, 38, .15) !important;
                }

                /* chip "X dari Y baris dipilih" (ala pmk_brng) */
                .corp-form-container .bom-selected-info {
                    padding: 4px 10px;
                    font-size: 11.5px;
                    font-weight: 600;
                    letter-spacing: .2px;
                    color: #ffffff;
                    background: rgba(255, 255, 255, .16);
                    border: 1px solid rgba(255, 255, 255, .32);
                    border-radius: 20px;
                    white-space: nowrap;
                }

                /* toolbar search di atas grid (gaya DataTables) */
                .corp-form-container .bom-grid-toolbar {
                    display: flex;
                    align-items: center;
                    margin-bottom: 8px;
                }

                .corp-form-container .bom-grid-toolbar label {
                    font-size: 13px;
                    font-weight: 600;
                    color: #475569;
                }
            </style>

            <style id="bom-grid-tweaks">
                /* toolbar search — samakan ukuran dengan modul lain */
                .corp-form-container .bom-grid-toolbar {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    margin-bottom: 10px;
                }

                .corp-form-container .bom-grid-toolbar label {
                    font-size: 13px;
                    font-weight: 600;
                    color: #1f2937;
                    margin: 0;
                }

                .corp-form-container .bom-grid-toolbar input.form-control {
                    width: 260px !important;
                    height: 34px !important;
                    font-size: 13px !important;
                    padding: 4px 10px !important;
                    border: 1px solid #9fb3c8 !important;
                    border-radius: 5px !important;
                    background: #ffffff !important;
                    color: #1f2937 !important;
                }

                .corp-form-container .bom-grid-toolbar input.form-control:focus {
                    border-color: #1e3a5f !important;
                    box-shadow: 0 0 0 2px rgba(30, 58, 95, .18) !important;
                }

                /* chip "x dari y baris dipilih" di header tab */
                .corp-form-container .bom-selected-info {
                    font-size: 12px;
                    font-weight: 600;
                    color: #1e3a5f;
                    background: rgba(30, 58, 95, .10);
                    border: 1px solid rgba(30, 58, 95, .22);
                    border-radius: 999px;
                    padding: 3px 10px;
                    margin-right: 8px;
                    white-space: nowrap;
                }
            </style>

            <style id="bom-grid-std-parity">
                /* =========================================================================
                   GRID DETAIL BOM — DISELARASKAN DENGAN HALAMAN STANDART COST
                   (frame scroll, toolbar search, header tabel, tombol aksi, footer total)
                   ========================================================================= */

                /* header tab (nav-tabs) tetap block agar garis tab selebar card */
                .corp-form-container .card-header.p-0 {
                    display: block;
                }

                /* frame scroll: sama dengan .std-detail-scroll */
                .corp-form-container .bom-detail-scroll {
                    max-height: 560px;
                    max-height: min(620px, 68vh);
                    overflow: auto;
                    border: 1px solid var(--corp-primary, #1e3a5f);
                    border-radius: 6px;
                    background: #ffffff;
                    box-shadow: inset 0 1px 2px rgba(0, 0, 0, .06);
                }

                /* header tabel: sama dengan #tmp_stdcost thead th */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) thead th {
                    position: sticky !important;
                    top: 0 !important;
                    z-index: 3 !important;
                    padding: 9px 9px !important;
                    font-size: 12px !important;
                    font-weight: 700 !important;
                    line-height: 1.25 !important;
                    letter-spacing: .3px;
                    text-transform: uppercase;
                    white-space: nowrap !important;
                    vertical-align: middle !important;
                    color: #ffffff !important;
                    background: #1e3a5f !important;
                    border: 1px solid #1e3a5f !important;
                    border-bottom: 2px solid #102a45 !important;
                }

                /* footer total nilai material / cost / wip (tidak ada di standart cost,
                   dibuat sewarna header agar tetap kontras) */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tfoot th,
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tfoot td {
                    position: sticky !important;
                    bottom: 0 !important;
                    z-index: 2 !important;
                    padding: 9px 9px !important;
                    font-size: 12.5px !important;
                    font-weight: 700 !important;
                    line-height: 1.25 !important;
                    letter-spacing: .3px;
                    color: #ffffff !important;
                    background: #68778b !important;
                    border: 1px solid #68778b !important;
                    border-top: 2px solid #68778b !important;
                    white-space: nowrap;
                    vertical-align: middle !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tfoot th[colspan] {
                    text-align: right !important;
                    text-transform: uppercase;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tfoot th#ttlmaterial,
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tfoot th#ttlcost,
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tfoot th#ttlwip {
                    font-size: 13.5px !important;
                    text-align: right !important;
                    font-variant-numeric: tabular-nums;
                }

                /* toolbar search: sama dengan .std-grid-toolbar */
                .corp-form-container .bom-grid-toolbar {
                    display: flex;
                    align-items: center;
                    flex-wrap: wrap;
                    margin-bottom: 8px;
                }

                .corp-form-container .bom-grid-toolbar label {
                    font-size: 13px;
                    font-weight: 600;
                    color: #475569;
                    margin: 0 8px 0 0;
                    white-space: nowrap;
                }

                /* input search memakai ukuran form-control korporat (sama standart cost) */
                .corp-form-container .bom-grid-toolbar input.form-control {
                    width: 240px !important;
                    height: auto !important;
                    min-height: 36px !important;
                    padding: 8px 12px !important;
                    font-size: 13px !important;
                    font-weight: 500 !important;
                    line-height: 1.4 !important;
                    color: var(--corp-text, #1a202c) !important;
                    background: #ffffff !important;
                    border: 1px solid var(--corp-border, #cbd5e1) !important;
                    border-radius: 4px !important;
                    box-shadow: none !important;
                }

                .corp-form-container .bom-grid-toolbar input.form-control:focus {
                    border-color: var(--corp-primary, #1e3a5f) !important;
                    box-shadow: 0 0 0 3px rgba(30, 58, 95, .12) !important;
                    outline: none;
                }

                /* chip "x dari y baris dipilih" — ukuran sama dengan .std-selected-info */
                .corp-form-container .bom-selected-info {
                    padding: 4px 10px;
                    font-size: 11.5px;
                    font-weight: 600;
                    letter-spacing: .2px;
                    border-radius: 20px;
                    white-space: nowrap;
                }

                /* tombol aksi header tab: setara .btn-success / .btn-danger .btn-lg .action-btn */
                .corp-form-container .detail-tab-header .btn-action {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    width: auto;
                    min-width: 38px;
                    min-height: 32px;
                    height: auto;
                    padding: 8px 12px;
                    font-size: 13px;
                    line-height: 1;
                    border: 1px solid transparent;
                    border-radius: 4px;
                    box-shadow: none;
                }

                .corp-form-container .detail-tab-header .btn-action.btn-add {
                    background-color: var(--corp-success, #16a34a);
                    border-color: var(--corp-success, #16a34a);
                    color: #ffffff;
                }

                .corp-form-container .detail-tab-header .btn-action.btn-add:hover {
                    background-color: #15803d;
                    border-color: #15803d;
                    color: #ffffff;
                    transform: translateY(-1px);
                    box-shadow: 0 2px 6px rgba(22, 163, 74, .25);
                }

                .corp-form-container .detail-tab-header .btn-action.btn-delete {
                    background-color: var(--corp-danger, #dc2626);
                    border-color: var(--corp-danger, #dc2626);
                    color: #ffffff;
                }

                .corp-form-container .detail-tab-header .btn-action.btn-delete:hover {
                    background-color: #b91c1c;
                    border-color: #b91c1c;
                    color: #ffffff;
                    transform: translateY(-1px);
                    box-shadow: 0 2px 6px rgba(220, 38, 38, .25);
                }

                /* baris tercentang: sama dengan .std-row-checked */
                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-row-checked td {
                    background: #d6e8fb !important;
                    color: #000000 !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-row-checked:hover td {
                    background: #c6def8 !important;
                }

                .corp-form-container :is(#tmp_bommaterialdtl, #tmp_bomcostdtl, #tmp_bomwipdtl) tbody tr.bom-row-checked td:first-child {
                    box-shadow: inset 3px 0 0 0 var(--corp-primary, #1e3a5f);
                }
            </style>

            <div class="corp-form-container">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> BOM</h3>
                    </div>
                    <!-- /.card-header -->
                    <!-- form start -->
                    <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Master
                            </div>
                            <div class="row">

                                <!-- LEFT COLUMN -->
                                <div class="col-md-6" >
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="cabang">Cabang / Job</label>
                                                <select name="cabang" id="cabang" class="form-control" required
                                                        data-session-branch-id="<?= esc($sessionBranchId) ?>"
                                                        data-session-branch-name="<?= esc($sessionBranchName) ?>"
                                                        data-can-choose-branch="<?= $canChooseBranch ? '1' : '0' ?>"></select>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="pemohon">Pemohon</label>
                                                <input type="text" name="pemohon" id="pemohon" class="form-control" maxlength="50" placeholder="Pemohon" readonly value="<?= esc(strtoupper($userlogin)) ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="docdate">Tanggal</label>
                                                <input type="text"
                                                       name="docdate"
                                                       id="docdate"
                                                       class="form-control"
                                                       placeholder="Tanggal">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>No. BOM</label>
                                                <div class="d-flex">
                                                    <input type="text" name="prefix" id="prefix" class="form-control me-1" maxlength="3" style="text-transform: uppercase;" pattern="[A-Za-z0-9]{1,3}" title="Prefix hanya boleh huruf dan angka, maksimal 3 karakter">

                                                    <span class="px-2 align-self-center">/</span>

                                                    <input type="text"
                                                           name="infix"
                                                           id="infix"
                                                           class="form-control mx-1"
                                                           readonly>

                                                    <span class="px-2 align-self-center">/</span>

                                                    <input type="text" name="suffix" id="suffix" class="form-control ms-1" maxlength="6" pattern="^[A-Za-z0-9]{0,2}[0-9]{4}$" title="Maksimal 6 karakter. 4 karakter terakhir wajib angka." style="text-transform: uppercase;">

                                                </div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="docno" class="form-control col-sm-12" id="docno" maxlength="20"     value="<?= isset($dtldata['docno']) ? esc(trim($dtldata['docno'])) : '' ?>" style="text-transform: uppercase;" readonly>

                                        <div class="col-md-6">
                                            <label class="form-label">Barang Jadi</label>
                                            <select name="idbarang_jadi" id="idbarang_jadi" class="form-select select2 " style="width:100%">
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Build For</label>
                                            <div class="form-group">
                                                <input type="text" name="buildfor" id="buildfor" class="form-control ratakanan jaccseparator" placeholder="Build Qty For" required>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="from">Unit</label>
                                            <select name="buildunit" id="buildunit" class="form-control">
                                                <option value="">-- Pilih --</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Minimum QTY</label>
                                            <div class="form-group">
                                                <input type="text" name="minimumqty" id="minimumqty" class="form-control ratakanan jaccseparator" placeholder="Build Qty For" >
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6" >
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="keterangan">Keterangan</label>
                                                <textarea name="keterangan" id="keterangan" class="form-control" rows="5" placeholder="Catatan / Informasi..." style="text-transform:uppercase;"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div> <!-- END ROW 2-->
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /.corp-form-container -->

            <div class="corp-form-container"><!-- tema korporat untuk grid detail (material / cost / wip) -->
                <div class="card mt-3 card-primary">
                    <!-- ============================================================
                        NAVIGATION TAB
                        ============================================================ -->
                    <div class="card-header p-0">
                        <ul class="nav nav-tabs" id="detailBarangTab" role="tablist">

                            <li class="nav-item">
                                <a class="nav-link active"
                                   id="material-tab"
                                   data-bs-toggle="tab"
                                   href="#material"
                                   role="tab">
                                    <i class="fa fa-cubes mr-1"></i>
                                    Material
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link"
                                   id="cost-tab"
                                   data-bs-toggle="tab"
                                   href="#cost"
                                   role="tab">
                                    <i class="fa fa-money-bill mr-1"></i>
                                    Cost
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link"
                                   id="wip-tab"
                                   data-bs-toggle="tab"
                                   href="#wip"
                                   role="tab">
                                    <i class="fa fa-industry mr-1"></i>
                                    Barang WIP
                                </a>
                            </li>

                        </ul>
                    </div>

                    <!-- ============================================================
                        TAB CONTENT
                        ============================================================ -->
                    <div class="card-body">
                        <div class="tab-content">

                            <!-- ====================================================
                                TAB MATERIAL
                                ==================================================== -->
                            <div class="tab-pane fade show active"
                                 id="material"
                                 role="tabpanel">

                                <div class="detail-tab-wrapper">

                                    <!-- HEADER -->
                                    <div class="detail-tab-header">
                                        <h3 class="tab-title">
                                            <i class="fa fa-cubes"></i>
                                            Detail Barang - Material
                                        </h3>

                                        <div class="detail-tab-actions">
                                            <span class="bom-selected-info" id="bomMatSelectedInfo">0 dari 0 baris dipilih</span>

                                            <button type="button"
                                                    class="btn-action btn-add"
                                                    title="Tambah baris (Ctrl+Q / Alt+N)"
                                                    id="btnAddDetailMaterial">
                                                <i class="fa fa-plus"></i>
                                            </button>

                                            <button type="button"
                                                    class="btn-action btn-delete"
                                                    id="bomMatDeleteSelected"
                                                    title="Hapus baris terpilih (Ctrl+D)">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- BODY -->
                                    <div class="detail-tab-body">

                                        <div class="bom-grid-toolbar">
                                            <label class="mr-2 mb-0">Search:</label>
                                            <input type="text"
                                                   id="bomMatGridSearch"
                                                   class="form-control form-control-sm"
                                                   style="width:240px;"
                                                   placeholder="Cari ID / Nama / Keterangan..."
                                                   autocomplete="off">
                                        </div>

                                        <div class="bom-detail-scroll">

                                            <table id="tmp_bommaterialdtl"
                                                   class="table table-bordered table-striped bom-grid-table">

                                                <thead>
                                                <tr>
                                                    <th class="bom-col-no" style="width:46px;min-width:46px;">
                                                        <input type="checkbox" id="checkAll" title="Pilih semua baris (hapus massal: Ctrl+D)">
                                                    </th>
                                                    <th class="bom-sortable" data-key="idbarang" style="min-width:220px;">ID Barang</th>
                                                    <th class="bom-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                                    <th class="bom-sortable text-end" data-key="qty" style="min-width:110px;">Qty</th>
                                                    <th class="bom-sortable text-center" data-key="unit" style="min-width:85px;">Satuan</th>
                                                    <th class="bom-sortable text-end" data-key="standartcost" style="min-width:130px;">Standart Cost</th>
                                                    <th class="bom-sortable text-end" data-key="totalcost" style="min-width:130px;">Total Cost</th>
                                                    <th class="bom-sortable" data-key="description" style="min-width:200px;">Keterangan</th>
                                                    <th class="bom-col-aksi">Aksi</th>
                                                </tr>
                                                </thead>

                                                <tbody id="bomMatGridBody">
                                                </tbody>

                                                <tfoot>
                                                <tr>
                                                    <th colspan="6" class="text-end">
                                                        TOTAL NILAI MATERIAL
                                                    </th>
                                                    <th id="ttlmaterial" class="total-value">
                                                        0
                                                    </th>
                                                    <th></th>
                                                    <th></th>
                                                </tr>
                                                </tfoot>

                                            </table>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <!-- ====================================================
                                TAB COST
                                ==================================================== -->
                            <div class="tab-pane fade"
                                 id="cost"
                                 role="tabpanel">

                                <div class="detail-tab-wrapper">

                                    <!-- HEADER -->
                                    <div class="detail-tab-header">
                                        <h3 class="tab-title">
                                            <i class="fa fa-money-bill"></i>
                                            Detail - Cost
                                        </h3>

                                        <div class="detail-tab-actions">
                                            <span class="bom-selected-info" id="bomCostSelectedInfo">0 dari 0 baris dipilih</span>

                                            <button type="button"
                                                    class="btn-action btn-add"
                                                    title="Tambah baris (Ctrl+Q / Alt+N)"
                                                    id="btnAddDetailCost">
                                                <i class="fa fa-plus"></i>
                                            </button>

                                            <button type="button"
                                                    class="btn-action btn-delete"
                                                    id="bomCostDeleteSelected"
                                                    title="Hapus baris terpilih (Ctrl+D)">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- BODY -->
                                    <div class="detail-tab-body">

                                        <div class="bom-grid-toolbar">
                                            <label class="mr-2 mb-0">Search:</label>
                                            <input type="text"
                                                   id="bomCostGridSearch"
                                                   class="form-control form-control-sm"
                                                   style="width:240px;"
                                                   placeholder="Cari ID / Nama / Keterangan..."
                                                   autocomplete="off">
                                        </div>

                                        <div class="bom-detail-scroll">

                                            <table id="tmp_bomcostdtl"
                                                   class="table table-bordered table-striped bom-grid-table">

                                                <thead>
                                                <tr>
                                                    <th class="bom-col-no" style="width:46px;min-width:46px;">
                                                        <input type="checkbox" id="checkAllCost" title="Pilih semua baris (hapus massal: Ctrl+D)">
                                                    </th>
                                                    <th class="bom-sortable" data-key="idbarang" style="min-width:220px;">ID Barang</th>
                                                    <th class="bom-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                                    <th class="bom-sortable text-end" data-key="qty" style="min-width:110px;">Qty</th>
                                                    <th class="bom-sortable text-center" data-key="unit" style="min-width:85px;">Satuan</th>
                                                    <th class="bom-sortable text-end" data-key="standartcost" style="min-width:130px;">Standart Cost</th>
                                                    <th class="bom-sortable text-end" data-key="totalcost" style="min-width:130px;">Total Cost</th>
                                                    <th class="bom-sortable" data-key="description" style="min-width:200px;">Keterangan</th>
                                                    <th class="bom-col-aksi">Aksi</th>
                                                </tr>
                                                </thead>

                                                <tbody id="bomCostGridBody">
                                                </tbody>

                                                <tfoot>
                                                <tr>
                                                    <th colspan="6" class="text-end">
                                                        TOTAL NILAI COST
                                                    </th>
                                                    <th id="ttlcost" class="total-value">
                                                        0
                                                    </th>
                                                    <th></th>
                                                    <th></th>
                                                </tr>
                                                </tfoot>

                                            </table>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <!-- ====================================================
                                TAB WIP
                                ==================================================== -->
                            <div class="tab-pane fade"
                                 id="wip"
                                 role="tabpanel">

                                <div class="detail-tab-wrapper">

                                    <!-- HEADER -->
                                    <div class="detail-tab-header">
                                        <h3 class="tab-title">
                                            <i class="fa fa-industry"></i>
                                            Detail - Barang WIP
                                        </h3>

                                        <div class="detail-tab-actions">
                                            <span class="bom-selected-info" id="bomWipSelectedInfo">0 dari 0 baris dipilih</span>

                                            <button type="button"
                                                    class="btn-action btn-add"
                                                    title="Tambah baris (Ctrl+Q / Alt+N)"
                                                    id="btnAddDetailWip">
                                                <i class="fa fa-plus"></i>
                                            </button>

                                            <button type="button"
                                                    class="btn-action btn-delete"
                                                    id="bomWipDeleteSelected"
                                                    title="Hapus baris terpilih (Ctrl+D)">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- BODY -->
                                    <div class="detail-tab-body">

                                        <div class="bom-grid-toolbar">
                                            <label class="mr-2 mb-0">Search:</label>
                                            <input type="text"
                                                   id="bomWipGridSearch"
                                                   class="form-control form-control-sm"
                                                   style="width:240px;"
                                                   placeholder="Cari ID / Nama / Keterangan..."
                                                   autocomplete="off">
                                        </div>

                                        <div class="bom-detail-scroll">

                                            <table id="tmp_bomwipdtl"
                                                   class="table table-bordered table-striped bom-grid-table">

                                                <thead>
                                                <tr>
                                                    <th class="bom-col-no" style="width:46px;min-width:46px;">
                                                        <input type="checkbox" id="checkAllWip" title="Pilih semua baris (hapus massal: Ctrl+D)">
                                                    </th>
                                                    <th class="bom-sortable" data-key="idbarang" style="min-width:220px;">ID Barang</th>
                                                    <th class="bom-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                                    <th class="bom-sortable text-end" data-key="qty" style="min-width:110px;">Qty</th>
                                                    <th class="bom-sortable text-center" data-key="unit" style="min-width:85px;">Satuan</th>
                                                    <th class="bom-sortable text-end" data-key="standartcost" style="min-width:130px;">Standart Cost</th>
                                                    <th class="bom-sortable text-end" data-key="totalcost" style="min-width:130px;">Total Cost</th>
                                                    <th class="bom-sortable" data-key="description" style="min-width:200px;">Keterangan</th>
                                                    <th class="bom-col-aksi">Aksi</th>
                                                </tr>
                                                </thead>

                                                <tbody id="bomWipGridBody">
                                                </tbody>

                                                <tfoot>
                                                <tr>
                                                    <th colspan="6" class="text-end">
                                                        TOTAL NILAI WIP
                                                    </th>
                                                    <th id="ttlwip" class="total-value">
                                                        0
                                                    </th>
                                                    <th></th>
                                                    <th></th>
                                                </tr>
                                                </tfoot>

                                            </table>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <!-- ====================================================
                                TOTAL BOM
                                ==================================================== -->
                            <div class="total-bom-box">
                                <span class="label">Total BOM :</span>
                                <span class="value" id="ttlprice">0</span>
                            </div>

                        </div>
                    </div>

                    <!-- ============================================================
                        FOOTER
                        ============================================================ -->
                    <div class="card-footer bg-light">

                        <a href="<?= base_url('production/trans/clear_bom_Tmp') ?>"
                           class="btn btn-default btn-lg">
                            <i class="fa fa-arrow-left mr-2"></i>
                            Kembali
                        </a>

                        <?php if ($typeform != 'DETAIL' && $dtldata != null): ?>
                            <button type="submit"
                                    onclick="return confirm('Simpan Data?')"
                                    class="btn btn-success btn-lg float-right">
                                <i class="fa fa-save"></i>
                                Simpan Final Data
                            </button>
                        <?php endif; ?>

                    </div>

                </div>
            </div><!-- /.corp-form-container (grid detail) -->
        </div>
    </form>
    <!-- /.card -->
    <!--/.col (left) -->
    <!-- right column -->
    <div class="col-md-6">

    </div>
    <!--/.col (right) -->
</div>




<!-- =================MODAL BOM MATERIAL  ================= -->
<div class="modal fade" id="modalDtlBomMaterial" tabindex="-1" role="dialog" aria-labelledby="modalDtlBomMaterial" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="modalDtlBomMaterialTitle">
                    Input Bom Material
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <!-- FORM -->
            <form id="formBOMMaterialDtl">

                <div class="modal-body">

                    <input type="hidden" name="idurut" id="idurutMaterial">
                    <input type="hidden" name="uniqueidMaterial" id="uniqueidMaterial">

                    <!-- ROW 1 -->
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Item ID</label>
                            <select name="idbarangMaterial" id="idbarangMaterial"
                                    class="form-select select2 "
                                    style="width:100%"></select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Item Name</label>
                            <input type="text"
                                   name="nmbarangmaterial"
                                   id="nmbarangmaterial"
                                   class="form-control"
                                   placeholder="Nama Barang"
                                   style="text-transform:uppercase"
                                   readonly>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">QTY</label>
                            <input type="text"
                                   name="qtymaterial"
                                   id="qtymaterial"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Qty Barang"
                                   onchange="hitungTotalCostMaterial()"
                                   onkeyup="hitungTotalCostMaterial()"
                                   style="text-transform:uppercase">
                        </div>
                        <div class="col-md-1">
                            <label class="form-label">Unit</label>
                            <input name="unitMaterial"
                                   id="unitMaterial"
                                   class="form-control"
                                   readonly>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Standart Cost</label>
                            <input type="text"
                                   name="standartcostmaterial"
                                   id="standartcostmaterial"
                                   onchange="hitungTotalCostMaterial()"
                                   onkeyup="hitungTotalCostMaterial()"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Standart Cost"
                                   readonly
                                   style="text-transform:uppercase">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Total Cost</label>
                            <input type="text"
                                   name="totalcostmaterial"
                                   id="totalcostmaterial"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Total cost material"
                                   style="text-transform:uppercase" readonly>
                        </div>



                    </div>
                    <!-- ROW 2 -->
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label">Description Detail</label>
                            <textarea name="description_detail_material"
                                      id="description_detail_material"
                                      rows="3"
                                      class="form-control"
                                      style="text-transform:uppercase"></textarea>
                        </div>

                    </div>

                </div>


                <!-- FOOTER -->
                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-primary saveBomDetail"
                            onclick="saveBomDetail('formBOMMaterialDtl','MATERIAL')">
                        <i class="fa fa-save"></i> Simpan
                    </button>

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>

                </div>

            </form>
        </div>
    </div>
</div>





<!-- =================MODAL BOM COST  ================= -->
<div class="modal fade" id="modalDtlBomCost" tabindex="-1" role="dialog" aria-labelledby="modalDtlBomCost" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="modalDtlBomCostTitle">
                    Input Bom Cost
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <!-- FORM -->
            <form id="formBOMCostDtl">

                <div class="modal-body">

                    <input type="hidden" name="idurut" id="idurutCost">
                    <input type="hidden" name="uniqueidCost" id="uniqueidCost">

                    <!-- ROW 1 -->
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Item ID</label>
                            <select name="idbarangCost" id="idbarangCost"
                                    class="form-select select2 "
                                    style="width:100%"></select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Item Name</label>
                            <input type="text"
                                   name="nmbarangcost"
                                   id="nmbarangcost"
                                   class="form-control"
                                   placeholder="Nama Barang"
                                   style="text-transform:uppercase"
                                   readonly>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">QTY</label>
                            <input type="text"
                                   name="qtycost"
                                   id="qtycost"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Qty Barang"
                                   onchange="hitungTotalCostCost()"
                                   onkeyup="hitungTotalCostCost()"
                                   style="text-transform:uppercase">
                        </div>
                        <div class="col-md-1">
                            <label class="form-label">Unit</label>
                            <input name="unitCost"
                                   id="unitCost"
                                   class="form-control"
                                   readonly>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Standart Cost</label>
                            <input type="text"
                                   name="standartcostcost"
                                   id="standartcostcost"
                                   onchange="hitungTotalCostCost()"
                                   onkeyup="hitungTotalCostCost()"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Standart Cost"
                                   readonly
                                   style="text-transform:uppercase">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Total Cost</label>
                            <input type="text"
                                   name="totalcostcost"
                                   id="totalcostcost"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Total cost cost"
                                   style="text-transform:uppercase" readonly>
                        </div>



                    </div>
                    <!-- ROW 2 -->
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label">Description Detail</label>
                            <textarea name="description_detail_cost"
                                      id="description_detail_cost"
                                      rows="3"
                                      class="form-control"
                                      style="text-transform:uppercase"></textarea>
                        </div>

                    </div>

                </div>


                <!-- FOOTER -->
                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-primary saveBomDetail"
                            onclick="saveBomDetail('formBOMCostDtl','COST')">
                        <i class="fa fa-save"></i> Simpan
                    </button>

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>

                </div>

            </form>
        </div>
    </div>
</div>




<!-- =================MODAL BOM WIP  ================= -->
<div class="modal fade" id="modalDtlBomWip" tabindex="-1" role="dialog" aria-labelledby="modalDtlBomWip" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="modalDtlBomWipTitle">
                    Input Bom Wip
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <!-- FORM -->
            <form id="formBOMWipDtl">

                <div class="modal-body">

                    <input type="hidden" name="idurut" id="idurutWip">
                    <input type="hidden" name="uniqueidWip" id="uniqueidWip">

                    <!-- ROW 1 -->
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Item ID</label>
                            <select name="idbarangWip" id="idbarangWip"
                                    class="form-select select2 "
                                    style="width:100%"></select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Item Name</label>
                            <input type="text"
                                   name="nmbarangwip"
                                   id="nmbarangwip"
                                   class="form-control"
                                   placeholder="Nama Barang"
                                   style="text-transform:uppercase"
                                   readonly>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">QTY</label>
                            <input type="text"
                                   name="qtywip"
                                   id="qtywip"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Qty Barang"
                                   onchange="hitungTotalCostWip()"
                                   onkeyup="hitungTotalCostWip()"
                                   style="text-transform:uppercase">
                        </div>
                        <div class="col-md-1">
                            <label class="form-label">Unit</label>
                            <input name="unitWip"
                                   id="unitWip"
                                   class="form-control"
                                   readonly>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Standart Cost</label>
                            <input type="text"
                                   name="standartcostwip"
                                   id="standartcostwip"
                                   onchange="hitungTotalCostWip()"
                                   onkeyup="hitungTotalCostWip()"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Standart Cost"
                                   readonly
                                   style="text-transform:uppercase">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Total Cost</label>
                            <input type="text"
                                   name="totalcostwip"
                                   id="totalcostwip"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Total cost cost"
                                   style="text-transform:uppercase" readonly>
                        </div>



                    </div>
                    <!-- ROW 2 -->
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label">Description Detail</label>
                            <textarea name="description_detail_wip"
                                      id="description_detail_wip"
                                      rows="3"
                                      class="form-control"
                                      style="text-transform:uppercase"></textarea>
                        </div>

                    </div>

                </div>


                <!-- FOOTER -->
                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-primary saveBomDetail"
                            onclick="saveBomDetail('formBOMWipDtl','WIP')">
                        <i class="fa fa-save"></i> Simpan
                    </button>

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>

                </div>

            </form>
        </div>
    </div>
</div>



<script type="application/javascript" src="<?= base_url('assets/pagejs/production/bom/bom.js') ?>?v=20261204"></script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/production/bom/bom_grid.js') ?>?v=20261204"></script>
<script type="text/javascript">
    /* ==========================================================
     * AUTOFILL INPUT AWAL CABANG / JOB (SESSION USER LOGIN)
     * - Cabang otomatis mengikuti cabang user login
     * - Hanya user PT JATIM TAMAN STEEL yang boleh memilih bebas
     * - PLAN I / PLAN 1 / PLANT I dianggap cabang yang sama
     * ========================================================== */
    function normalizeBranchKey(name) {
        return (name || '').toString().toUpperCase().replace(/[^A-Z0-9]/g, '');
    }

    function canonicalBranchKey(name) {
        var key = normalizeBranchKey(name);

        var aliases = {
            'PLANI': 'PLANTI',
            'PLAN1': 'PLANTI',
            'PLANT1': 'PLANTI',
            'PLANII': 'PLANTII',
            'PLAN2': 'PLANTII',
            'PLANT2': 'PLANTII',
            'PTJATIMTAMANSTEEL': 'PTJATIMTAMANSTEELMFG'
        };

        return aliases[key] || key;
    }

    function findBranchByName(branchName, callback) {
        var keyword = (branchName || '').toString().trim();

        if (keyword === '') {
            callback(null);
            return;
        }

        function pick(items) {
            var expected = canonicalBranchKey(keyword);

            for (var i = 0; i < items.length; i++) {
                var itemName = items[i].nmbranch || items[i].text || '';

                if (canonicalBranchKey(itemName) === expected) {
                    return items[i];
                }
            }

            return null;
        }

        $.ajax({
            type: 'POST',
            url: HOST_URL + 'api/globalmodule/list_branchjob',
            data: {
                _search_: keyword,
                _page_: 1,
                _perpage_: 50,
                _draw_: true,
                _start_: 1
            },
            dataType: 'json'
        }).done(function (data) {
            var items = (data && data.items) ? data.items : [];
            var match = pick(items);

            if (match) {
                callback(match);
                return;
            }

            // Fallback: ambil seluruh cabang lalu cocokkan nama
            $.ajax({
                type: 'POST',
                url: HOST_URL + 'api/globalmodule/list_branchjob',
                data: {
                    _search_: '',
                    _page_: 1,
                    _perpage_: 100,
                    _draw_: true,
                    _start_: 1
                },
                dataType: 'json'
            }).done(function (allData) {
                var allItems = (allData && allData.items) ? allData.items : [];
                callback(pick(allItems));
            }).fail(function () {
                callback(null);
            });
        }).fail(function () {
            callback(null);
        });
    }

    function findBranchFromSession(branchId, branchName, callback) {
        if (branchId !== '') {
            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_branchjob',
                data: { var: branchId },
                dataType: 'json'
            }).done(function (data) {
                var items = (data && data.items) ? data.items : [];

                if (items.length > 0) {
                    callback(items[0]);
                    return;
                }

                findBranchByName(branchName, callback);
            }).fail(function () {
                findBranchByName(branchName, callback);
            });
            return;
        }

        findBranchByName(branchName, callback);
    }

    function applyInitialBranch(item, canChoose, fireChange) {
        var $cabang = $('#cabang');

        if (!$cabang.length || !item) {
            return;
        }

        var branchId = (item.id || item.idbranch || '').toString().trim();
        var branchName = (item.nmbranch || item.text || '').toString().trim();

        if (branchId === '') {
            return;
        }

        // Jangan biarkan option tanpa label bila nama cabang tidak ditemukan.
        if (branchName === '') {
            branchName = branchId;
        }

        var optionExists = $cabang.find('option').filter(function () {
            return ($(this).val() || '').toString() === branchId;
        }).length > 0;

        if (canChoose) {
            // PT JATIM TAMAN STEEL: tetap default ke cabang login,
            // tetapi user boleh mencari / memilih cabang lain.
            if (!optionExists) {
                $cabang.append(new Option(branchName, branchId, true, true));
            } else {
                $cabang.val(branchId);
            }

            $cabang.prop('disabled', false);
        } else {
            // User lain: kunci ke cabang login.
            $cabang.empty();
            $cabang.append(new Option(branchName, branchId, true, true));
            $cabang.prop('disabled', true);
        }

        if (fireChange === false) {
            // Update tampilan Select2 saja. Handler change modul tidak dipanggil
            // agar nomor dokumen draft tidak digenerate ulang.
            $cabang.trigger('change.select2');
        } else {
            // Catatan: Select2 4.0.13 tidak menyediakan method disable/enable,
            // cukup gunakan prop('disabled') agar container ikut ter-update.
            $cabang.trigger('change');
        }

        // Select2 tetap menampilkan tombol clear (allowClear: true) walau
        // elemen sedang disabled. Klik-nya sudah diabaikan plugin, tetapi
        // tombolnya membingungkan user, jadi sembunyikan saat dikunci.
        if ($cabang.prop('disabled')) {
            $cabang
                .next('.select2-container')
                .find('.select2-selection__clear')
                .remove();
        }
    }

    $(function() {
        $("#example1").dataTable();
        $("#example2").dataTable();
        $("#example4").dataTable();
        //datemask
        //$("#datemaskinput").inputmask("dd/mm/yyyy", {"placeholder": "dd/mm/yyyy"});
        //$("#datemaskinput").daterangepicker();
        //Date picker
        var dtldata = <?= json_encode($dtldata ?? null) ?>;

        if (dtldata && dtldata.docno && dtldata.docno.trim() !== '') {
            $('#docno').val(dtldata.docno.trim()).prop('readonly', true);
        }

        /* AUTOFILL INPUT AWAL CABANG / JOB */
        var hasDraftDoc = dtldata && dtldata.docno && dtldata.docno.toString().trim() !== '';
        var draftCabang = hasDraftDoc ? (dtldata.cabang || '').toString().trim() : '';

        var $cabangInput = $('#cabang');
        var sessionBranchId = ($cabangInput.attr('data-session-branch-id') || '').toString().trim();
        var sessionBranchName = ($cabangInput.attr('data-session-branch-name') || '').toString().trim();
        var canChooseBranch = ($cabangInput.attr('data-can-choose-branch') || '0').toString() === '1';

        // Dokumen draft: cabang header sudah tersimpan, jadi ikuti data header.
        var initialBranchId = draftCabang !== '' ? draftCabang : sessionBranchId;
        var initialBranchName = draftCabang !== '' ? '' : sessionBranchName;

        // Draft selalu dikunci agar cabang header tidak berubah diam-diam.
        var lockBranch = !canChooseBranch || hasDraftDoc;

        // Nomor draft sudah final: seed prefix / infix / suffix dari docno
        // agar save detail tetap memakai docno header draft (tidak tergenerate ulang).
        if (hasDraftDoc) {
            var draftDocnoParts = dtldata.docno.toString().trim().split('/');

            if (draftDocnoParts.length === 3) {
                $('#prefix').val(draftDocnoParts[0].trim());
                $('#infix').val(draftDocnoParts[1].trim());
                $('#suffix').val(draftDocnoParts[2].trim());
            }
        }

        findBranchFromSession(initialBranchId, initialBranchName, function (item) {
            if (!item) {
                if (!lockBranch) {
                    return;
                }

                if (initialBranchId !== '') {
                    // Fallback: tetap kunci memakai data yang tersedia
                    // agar user tidak terhambat bila lookup nama gagal.
                    item = {
                        id: initialBranchId,
                        nmbranch: initialBranchName || initialBranchId
                    };
                } else {
                    Swal.fire({
                        title: 'Peringatan',
                        text: 'Cabang / Job user login tidak ditemukan. Silakan hubungi IT.',
                        icon: 'warning',
                        confirmButtonText: 'OK'
                    });

                    return;
                }
            }

            applyInitialBranch(item, !lockBranch, !hasDraftDoc);
        });


        $('#docdate').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'YYYY-MM-DD' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#docdate').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('YYYY-MM-DD'));
            // jika butuh validasi bootstrapValidator:
            // $('#formInputTransfers').bootstrapValidator('updateStatus', 'docdate', 'NOT_VALIDATED').bootstrapValidator('validateField', 'docdate');
        });
        $('#docdate').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });
        // $('#activedate').daterangepicker({
        //     autoUpdateInput: false,
        //     singleDatePicker: true,
        //     showDropdowns: true,
        //     locale: { format: 'YYYY-MM-DD' },
        //     cancelLabel: 'Clear'
        // });
        //
        // // handler apply/cancel
        // $('#activedate').on('apply.daterangepicker', function(ev, picker) {
        //     $(this).val(picker.startDate.format('YYYY-MM-DD'));
        //     // jika butuh validasi bootstrapValidator:
        //     // $('#formInputTransfers').bootstrapValidator('updateStatus', 'activedate', 'NOT_VALIDATED').bootstrapValidator('validateField', 'activedate');
        // });
        // $('#activedate').on('cancel.daterangepicker', function(ev, picker) {
        //     $(this).val('');
        // });


        $('#estpakai').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'YYYY-MM-DD' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#estpakai').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('YYYY-MM-DD'));
            // jika butuh validasi bootstrapValidator:
            // $('#formInputTransfers').bootstrapValidator('updateStatus', 'estpakai', 'NOT_VALIDATED').bootstrapValidator('validateField', 'estpakai');
        });
        $('#estpakai').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });



        $('#periodemulai').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: {
                format: 'DD-MM-YYYY'
            },
            cancelLabel: 'Clear',
        });
        $('#periodemulai').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY'));
        });

        $('#periodemulai').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });


        $('#periodeakhir').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: {
                format: 'DD-MM-YYYY'
            },
            cancelLabel: 'Clear',
        });
        $('#periodeakhir').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY'));
        });

        $('#periodeakhir').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });



    });

</script>