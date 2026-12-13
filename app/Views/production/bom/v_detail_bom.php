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
                    color: var(--corp-text);
                    font-size: 13.5px;
                }

                /* =========================================================
                   CARD
                ========================================================= */
                .corp-form-container .card {
                    border: 1px solid var(--corp-border);
                    border-radius: var(--corp-radius);
                    box-shadow: var(--corp-shadow);
                    overflow: hidden;
                    background: var(--corp-bg-section);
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
                    background: var(--corp-bg-light);
                }

                .corp-form-container .card-footer {
                    background: var(--corp-bg-light) !important;
                    border-top: 1px solid var(--corp-border) !important;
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
                    background: var(--corp-bg-section);
                    border: 1px solid var(--corp-border);
                    border-radius: var(--corp-radius);
                    padding: 20px 22px;
                    margin-bottom: 0;
                    box-shadow: var(--corp-shadow);
                    transform: none;
                    will-change: auto;
                    transition: none;
                }

                .corp-form-container .section-block:hover {
                    box-shadow: var(--corp-shadow);
                    border-color: var(--corp-border);
                }

                .corp-form-container .section-header {
                    display: flex;
                    align-items: center;
                    font-size: 13px;
                    font-weight: 700;
                    color: var(--corp-primary);
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    margin-bottom: 18px;
                    padding-bottom: 10px;
                    border-bottom: 1px solid var(--corp-border);
                }

                .corp-form-container .section-header i {
                    margin-right: 8px;
                    font-size: 14px;
                    color: var(--corp-primary);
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
                    color: var(--corp-text);
                    text-transform: uppercase;
                    letter-spacing: 0.3px;
                    margin-bottom: 6px;
                }

                /* tanda wajib isi (*) */
                .corp-form-container label span[style*="color: red"] {
                    color: var(--corp-danger) !important;
                    font-weight: 700;
                }

                .corp-form-container .form-control,
                .corp-form-container .form-select,
                .corp-form-container select.form-control {
                    border: 1px solid var(--corp-border);
                    border-radius: 4px;
                    padding: 8px 12px;
                    font-size: 13px;
                    color: var(--corp-text);
                    background-color: #ffffff;
                    height: auto;
                    min-height: 36px;
                    transition: border-color 0.15s, box-shadow 0.15s;
                }

                .corp-form-container .form-control:focus,
                .corp-form-container .form-select:focus,
                .corp-form-container select.form-control:focus {
                    border-color: var(--corp-primary);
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
                    background-color: var(--corp-bg-disabled);
                    color: var(--corp-text-muted);
                    opacity: 1;
                    cursor: not-allowed;
                    border-color: var(--corp-border);
                }

                /* =========================================================
                   SELECT2 (corporate override)
                ========================================================= */
                .corp-form-container .select2-container .select2-selection--single {
                    height: 36px !important;
                    border: 1px solid var(--corp-border) !important;
                    border-radius: 4px !important;
                    background-color: #ffffff;
                }

                .corp-form-container .select2-container--focus .select2-selection--single,
                .corp-form-container .select2-container--open .select2-selection--single {
                    border-color: var(--corp-primary) !important;
                    box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.12);
                }

                .corp-form-container .select2-container .select2-selection--single .select2-selection__rendered {
                    line-height: 34px !important;
                    padding-left: 10px !important;
                    padding-right: 24px !important;
                    font-size: 13px;
                    color: var(--corp-text) !important;
                }

                .corp-form-container .select2-container .select2-selection--single .select2-selection__placeholder {
                    color: var(--corp-text-muted);
                }

                .corp-form-container .select2-container .select2-selection--single .select2-selection__clear {
                    font-size: 16px;
                    color: var(--corp-text-muted);
                }

                .corp-form-container .select2-container .select2-selection--single .select2-selection__arrow {
                    height: 34px !important;
                    right: 6px;
                }

                .corp-form-container .select2-dropdown {
                    border-color: var(--corp-border) !important;
                    border-radius: 4px;
                    font-size: 13px;
                }

                .corp-form-container .select2-results__option--highlighted {
                    background-color: var(--corp-primary) !important;
                    color: #ffffff !important;
                }

                /* =========================================================
                   CHECKBOX
                ========================================================= */
                .corp-form-container input[type="checkbox"] {
                    width: 15px;
                    height: 15px;
                    accent-color: var(--corp-primary);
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
                    background-color: var(--corp-primary);
                    border-color: var(--corp-primary);
                    color: #ffffff;
                }

                .corp-form-container .btn-primary:hover {
                    background-color: var(--corp-primary-hover);
                    border-color: var(--corp-primary-hover);
                    color: #ffffff;
                    box-shadow: 0 2px 6px rgba(30, 58, 95, 0.25);
                }

                .corp-form-container .btn-success {
                    background-color: var(--corp-success);
                    border-color: var(--corp-success);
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
                    background-color: var(--corp-warning);
                    border-color: var(--corp-warning);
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
                    background-color: var(--corp-danger);
                    border-color: var(--corp-danger);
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
                    border-color: var(--corp-border);
                    color: var(--corp-text);
                }

                .corp-form-container .btn-default:hover,
                .corp-form-container .btn-secondary:hover,
                .corp-form-container .btn-secondary:focus {
                    background-color: var(--corp-bg-disabled);
                    border-color: var(--corp-text-muted);
                    color: var(--corp-text);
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
                    border: 1px solid var(--corp-border);
                    border-radius: 4px;
                    overflow: hidden;
                    font-size: 13px;
                }

                .corp-form-container #tabppdtl thead th {
                    background: var(--corp-primary) !important;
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
                    border-color: var(--corp-border) !important;
                    vertical-align: middle;
                    color: var(--corp-text);
                }

                .corp-form-container #tabppdtl tbody tr:hover {
                    background-color: var(--corp-primary-light) !important;
                }

                /* DataTables control */
                .corp-form-container .dataTables_wrapper .dataTables_length,
                .corp-form-container .dataTables_wrapper .dataTables_filter,
                .corp-form-container .dataTables_wrapper .dataTables_info {
                    font-size: 12.5px;
                    color: var(--corp-text-muted);
                }

                .corp-form-container .dataTables_wrapper .dataTables_length select,
                .corp-form-container .dataTables_wrapper .dataTables_filter input {
                    border: 1px solid var(--corp-border);
                    border-radius: 4px;
                    padding: 5px 10px;
                    font-size: 12.5px;
                    color: var(--corp-text);
                    background-color: #ffffff;
                    outline: none;
                }

                .corp-form-container .dataTables_wrapper .dataTables_filter input:focus,
                .corp-form-container .dataTables_wrapper .dataTables_length select:focus {
                    border-color: var(--corp-primary);
                    box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.12);
                }

                /* =========================================================
                   MODAL
                ========================================================= */
                .corp-form-container .modal-content {
                    border: none;
                    border-radius: var(--corp-radius);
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
                    background: var(--corp-bg-light);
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
                    border: 1px solid var(--corp-border);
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
                    border: 1px solid var(--corp-border) !important;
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
                    background: var(--corp-bg-light) !important;
                    border-top: 1px solid var(--corp-border);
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
                    border-color: var(--corp-danger) !important;
                }

                .corp-form-container .invalid-feedback {
                    display: block;
                    color: var(--corp-danger);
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
                    color: var(--corp-primary) !important;
                    border: 1px solid var(--corp-border) !important;
                    border-radius: 4px !important;
                    font-size: 11.5px !important;
                    font-weight: 600;
                    text-transform: uppercase;
                    letter-spacing: 0.3px;
                    cursor: pointer;
                    transition: all 0.15s ease;
                }

                .corp-form-container .estpakai-btn:hover {
                    background-color: var(--corp-primary-light) !important;
                    border-color: var(--corp-primary) !important;
                    color: var(--corp-primary) !important;
                }

                .corp-form-container .estpakai-btn.active {
                    background-color: var(--corp-primary) !important;
                    border-color: var(--corp-primary) !important;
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
                    color: var(--corp-primary);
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
                    color: var(--corp-text-muted);
                    font-size: 12px;
                }

                .corp-form-container .content-header .breadcrumb-item a:hover {
                    color: var(--corp-primary);
                    text-decoration: none;
                }

                .corp-form-container .content-header .breadcrumb-item.active {
                    color: var(--corp-primary);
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
            <style id="bom-grid-parity">
                /* PARITY TAMPILAN: grid detail BOM (Material/Cost/WIP) disamakan dengan
                   grid pada halaman ADD BOM. Tombol aksi tidak ada (halaman view-only). */

                /* header tab (nav-tabs) tetap block agar garis tab selebar card (sama seperti add) */
                .corp-form-container .card-header.p-0 {
                    display: block;
                }

                /* frame scroll */
                .corp-form-container .bom-detail-scroll {
                    max-height: 560px;
                    max-height: min(620px, 68vh);
                    overflow: auto;
                    border: 1px solid var(--corp-primary, #1e3a5f);
                    border-radius: 6px;
                    background: #ffffff;
                    box-shadow: inset 0 1px 2px rgba(0, 0, 0, .06);
                    margin-bottom: 12px;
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

                /* toolbar search: memakai toolbar yang disuntik detail_dt_toolbar.js,
                   disamakan tampilannya dengan .bom-grid-toolbar halaman add */
                .corp-form-container .dtx-grid-toolbar {
                    display: flex;
                    align-items: center;
                    flex-wrap: wrap;
                    margin-bottom: 8px;
                }

                .corp-form-container .dtx-grid-toolbar label {
                    font-size: 13px;
                    font-weight: 600;
                    color: #475569;
                    margin: 0 8px 0 0;
                    white-space: nowrap;
                }

                .corp-form-container .dtx-grid-toolbar input.form-control {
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

                .corp-form-container .dtx-grid-toolbar input.form-control:focus {
                    border-color: var(--corp-primary, #1e3a5f) !important;
                    box-shadow: 0 0 0 3px rgba(30, 58, 95, .12) !important;
                    outline: none;
                }

                /* tabel */
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) {
                    width: 100%;
                    min-width: 1100px;
                    margin-bottom: 0 !important;
                    border: none !important;
                    border-radius: 0 !important;
                    /* wajib visible: overflow hidden mematikan sticky header */
                    overflow: visible !important;
                    font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif !important;
                    font-size: 12.5px !important;
                    background: #ffffff;
                }

                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) thead th {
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

                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) tbody tr td {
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

                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) tbody tr:nth-child(even) td {
                    background: #f6f8fb !important;
                }

                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) tbody tr:hover td {
                    background: #fff0b3 !important;
                    color: #000000 !important;
                }

                /* kolom pilih */
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) .bom-col-no {
                    width: 46px !important;
                    min-width: 46px !important;
                    text-align: center;
                    padding-left: 2px !important;
                    padding-right: 2px !important;
                }

                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) input[type="checkbox"] {
                    width: 16px !important;
                    height: 16px !important;
                    accent-color: var(--corp-primary, #1e3a5f) !important;
                    cursor: pointer;
                    vertical-align: middle;
                }

                /* angka rata kanan + tabular (sama dengan .bom-readonly-number di add) */
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) td .ratakanan,
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) td .bom-readonly-number {
                    display: block;
                    text-align: right;
                    font-variant-numeric: tabular-nums;
                }

                /* footer total (sticky bawah, sewarna header) */
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) tfoot th,
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) tfoot td {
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

                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) tfoot th[colspan] {
                    text-align: right !important;
                    text-transform: uppercase;
                }

                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) tfoot th#ttlmaterial,
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) tfoot th#ttlcost,
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) tfoot th#ttlwip {
                    font-size: 13.5px !important;
                    text-align: right !important;
                    font-variant-numeric: tabular-nums;
                }

                /* Indikator sort ▲▼ ditangani detail_dt_toolbar.js (th.sorting*),
                   cukup hilangkan ikon bawaan DataTables */
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) thead th.sorting,
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) thead th.sorting_asc,
                .corp-form-container :is(#trx_bommaterialdtl, #trx_bomcostdtl, #trx_bomwipdtl) thead th.sorting_desc {
                    background-image: none !important;
                }
            </style>
            <style>
                /* ===== Production: corporate (master form only) ===== */
                .corp-form-container .card-header {
                    background: #1e3a5f !important;
                    color: #ffffff !important;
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
                                                <select name="cabang" id="cabang" class="form-control" required></select>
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
                                                    <input type="text"
                                                           name="prefix"
                                                           id="prefix"
                                                           class="form-control me-1"
                                                           maxlength="3"
                                                           style="text-transform: uppercase;"
                                                           pattern="[A-Z0-9]+">

                                                    <span class="px-2 align-self-center">/</span>

                                                    <input type="text"
                                                           name="infix"
                                                           id="infix"
                                                           class="form-control mx-1"
                                                           readonly>

                                                    <span class="px-2 align-self-center">/</span>

                                                    <input type="text"
                                                           name="sufix"
                                                           id="sufix"
                                                           class="form-control ms-1"
                                                           readonly>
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

                    <!-- NAVIGATION TAB -->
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

                    <div class="card-body">
                        <!-- TAB CONTENT -->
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

                                    </div>

                                    <!-- BODY -->
                                    <div class="detail-tab-body">

                                        <div class="bom-detail-scroll">
                                            <table id="trx_bommaterialdtl"
                                                   class="table table-bordered table-striped bom-grid-table">

                                                <thead>
                                                <tr>
                                                    <th class="bom-col-no" style="width:46px;min-width:46px;">
                                                        <input type="checkbox" id="checkAll" title="Pilih semua baris">
                                                    </th>
                                                    <th style="min-width:220px;">ID Barang</th>
                                                    <th style="min-width:200px;">Nama Barang</th>
                                                    <th class="text-end" style="min-width:110px;">Qty</th>
                                                    <th class="text-center" style="min-width:85px;">Satuan</th>
                                                    <th class="text-end" style="min-width:130px;">Standart Cost</th>
                                                    <th class="text-end" style="min-width:130px;">Total Cost</th>
                                                    <th style="min-width:200px;">Keterangan</th>
                                                </tr>
                                                </thead>

                                                <tbody>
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


                                    </div>

                                    <!-- BODY -->
                                    <div class="detail-tab-body">

                                        <div class="bom-detail-scroll">
                                            <table id="trx_bomcostdtl"
                                                   class="table table-bordered table-striped bom-grid-table">

                                                <thead>
                                                <tr>
                                                    <th class="bom-col-no" style="width:46px;min-width:46px;">
                                                        <input type="checkbox" id="checkAllCost" title="Pilih semua baris">
                                                    </th>
                                                    <th style="min-width:220px;">ID Barang</th>
                                                    <th style="min-width:200px;">Nama Barang</th>
                                                    <th class="text-end" style="min-width:110px;">Qty</th>
                                                    <th class="text-center" style="min-width:85px;">Satuan</th>
                                                    <th class="text-end" style="min-width:130px;">Standart Cost</th>
                                                    <th class="text-end" style="min-width:130px;">Total Cost</th>
                                                    <th style="min-width:200px;">Keterangan</th>
                                                </tr>
                                                </thead>

                                                <tbody>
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

                                    </div>

                                    <!-- BODY -->
                                    <div class="detail-tab-body">

                                        <div class="bom-detail-scroll">
                                            <table id="trx_bomwipdtl"
                                                   class="table table-bordered table-striped bom-grid-table">

                                                <thead>
                                                <tr>
                                                    <th class="bom-col-no" style="width:46px;min-width:46px;">
                                                        <input type="checkbox" id="checkAllWip" title="Pilih semua baris">
                                                    </th>
                                                    <th style="min-width:220px;">ID Barang</th>
                                                    <th style="min-width:200px;">Nama Barang</th>
                                                    <th class="text-end" style="min-width:110px;">Qty</th>
                                                    <th class="text-center" style="min-width:85px;">Satuan</th>
                                                    <th class="text-end" style="min-width:130px;">Standart Cost</th>
                                                    <th class="text-end" style="min-width:130px;">Total Cost</th>
                                                    <th style="min-width:200px;">Keterangan</th>
                                                </tr>
                                                </thead>

                                                <tbody>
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

                    <!-- FOOTER -->
                    <div class="card-footer bg-light">

                        <a href="<?= base_url('production/trans/bom') ?>"
                           class="btn btn-default btn-lg">

                            <i class="fa fa-arrow-left mr-2"></i>
                            Kembali

                        </a>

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
            <form id="formStandartCostDtl">

                <div class="modal-body">

                    <input type="hidden" name="idurut" id="idurut">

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
                            class="btn btn-primary saveBomMaterial"
                            onclick="saveBomMaterial()">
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
            <form id="formStandartCostDtl">

                <div class="modal-body">

                    <input type="hidden" name="idurut" id="idurut">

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
                                   name="nmbarangmaterial"
                                   id="nmbarang"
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
                                   name="standartcostmaterial"
                                   id="standartcostmaterial"
                                   class="form-control jaccseparator ratakanan"
                                   placeholder="Standart Cost"
                                   style="text-transform:uppercase" readonly>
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
                            class="btn btn-primary saveBomMaterial"
                            onclick="saveBomMaterial()">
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



<script type="application/javascript" src="<?= base_url('assets/pagejs/production/bom/bom_trx.js') ?>"></script>
<script type="text/javascript">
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

</script><script type="application/javascript" src="<?= base_url('assets/pagejs/production/detail_dt_toolbar.js') ?>"></script> 
