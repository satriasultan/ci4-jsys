<!-- =========================================================
     v_add_po.php - Corporate Style
     Referensi tampilan : purchase/pp/v_add_pp.php
     Catatan : perubahan hanya pada font, warna, spacing, dan
               kerapian layout. Nama field, id, dan fungsi
               JavaScript tidak diubah.
========================================================== -->
<link rel="stylesheet" href="<?= base_url('assets/pagejs/purchase/po/po_theme.css') ?>">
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
        border: 1px solid var(--corp-border) !important;
        border-radius: var(--corp-radius) !important;
        box-shadow: var(--corp-shadow) !important;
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

    /* hilangkan clearfix bootstrap agar tombol bisa mentok kanan */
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
        font-size: 13.5px;
        color: var(--corp-text);
        background-color: #ffffff;
        height: auto;
        min-height: 40px;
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
        line-height: 1.45;
    }

    .corp-form-container .form-control:disabled,
    .corp-form-container .form-control[readonly] {
        background-color: var(--corp-bg-disabled);
        color: #202020;
        opacity: 1;
        cursor: not-allowed;
        border-color: var(--corp-border);
    }

    /* angka rata kanan (dipakai class global .ratakanan) */
    .corp-form-container .ratakanan,
    .corp-form-container .text-end {
        text-align: right;
    }

    /* input group (Jatuh Tempo - hari) */
    .corp-form-container .input-group .form-control {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
    }

    .corp-form-container .input-group-text {
        background-color: var(--corp-bg-disabled);
        border: 1px solid var(--corp-border);
        border-left: none;
        border-radius: 0 4px 4px 0;
        color: var(--corp-text-muted);
        font-size: 12.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 8px 12px;
        min-height: 40px;
        display: flex;
        align-items: center;
    }

    .corp-form-container .input-group .btn {
        border-radius: 0 4px 4px 0;
        padding: 8px 12px;
        margin-left: -1px;
    }


    /* =========================================================
       SELECT2 (corporate override)
    ========================================================= */
    .corp-form-container .select2-container {
        width: 100% !important;
    }

    .corp-form-container .select2-container .select2-selection--single {
        height: 40px !important;
        min-height: 40px !important;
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
        line-height: 38px !important;
        padding-left: 11px !important;
        padding-right: 26px !important;
        font-size: 13.5px;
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
        height: 38px !important;
        right: 6px;
    }

    .corp-form-container .select2-dropdown {
        border-color: var(--corp-border) !important;
        border-radius: 4px;
        font-size: 13.5px;
    }

    .corp-form-container .select2-results__option--highlighted,
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: var(--corp-primary) !important;
        color: #ffffff !important;
    }

    /* =========================================================
       CHECKBOX & FORM CHECK
    ========================================================= */
    .corp-form-container input[type="checkbox"] {
        width: 15px;
        height: 15px;
        accent-color: var(--corp-primary);
        cursor: pointer;
        vertical-align: middle;
    }

    .corp-form-container .form-check.corporate-check {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 8px;
        min-height: 20px;
    }

    .corp-form-container .form-check.corporate-check .form-check-input {
        margin: 0;
        width: 16px;
        height: 16px;
        border: 1px solid #9ca3af;
        accent-color: var(--corp-primary);
    }

    .corp-form-container .form-check.corporate-check .form-check-label {
        margin: 0;
        font-size: 12.5px;
        font-weight: 600;
        text-transform: none;
        letter-spacing: 0.2px;
        color: #111827;
        cursor: pointer;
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

    .corp-form-container .btn-info {
        background-color: var(--corp-primary);
        border-color: var(--corp-primary);
        color: #ffffff;
    }

    .corp-form-container .btn-info:hover,
    .corp-form-container .btn-info:focus {
        background-color: var(--corp-primary-hover);
        border-color: var(--corp-primary-hover);
        color: #ffffff;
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
        border: 1px solid var(--corp-border) !important;
        border-radius: 4px;
        overflow: hidden;
        font-size: 13px;
        width: 100%;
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

    .corp-form-container #tabppdtl tbody tr:nth-child(even) {
        background-color: #fbfcfe;
    }

    .corp-form-container #tabppdtl tbody tr:hover {
        background-color: var(--corp-primary-light) !important;
    }

    .corp-form-container #tabppdtl tbody tr.selected {
        background-color: #dbeafe !important;
    }

    .corp-form-container #tabppdtl tbody td.dataTables_empty {
        color: var(--corp-text-muted);
        font-weight: 600;
        padding: 18px !important;
        text-align: center;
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

    .corp-form-container .dataTables_wrapper .pagination .page-item.active .page-link {
        background-color: var(--corp-primary);
        border-color: var(--corp-primary);
        color: #ffffff;
    }

    .corp-form-container .dataTables_wrapper .pagination .page-link {
        color: var(--corp-primary);
        border-color: var(--corp-border);
        font-size: 12.5px;
    }

    /* pembatas antar blok */
    .corp-form-container .po-divider {
        border: 0;
        height: 1px;
        background: var(--corp-border);
        margin: 20px 0;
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

    /* icon judul modal (judul diubah oleh JS, jadi icon dipasang via CSS) */
    .corp-form-container #modalDetailPOLabel::before {
        content: "\f0fe"; /* fa-plus-square-o */
        font-family: FontAwesome, "Font Awesome 5 Free", sans-serif;
        font-weight: normal;
        margin-right: 8px;
    }

    .corp-form-container #modalUpdatePOLabel::before {
        content: "\f044"; /* fa-pencil-square-o */
        font-family: FontAwesome, "Font Awesome 5 Free", sans-serif;
        font-weight: normal;
        margin-right: 8px;
    }

    /* header modal History Harga dibuat corporate (menggantikan bg-info) */
    .corp-form-container .modal-header.bg-info {
        background: var(--corp-primary) !important;
    }

    .corp-form-container .modal-body {
        padding: 20px 22px;
        background: var(--corp-bg-light);
    }

    .corp-form-container .modal-footer {
        background: var(--corp-bg-light) !important;
        border-top: 1px solid var(--corp-border);
        padding: 12px 22px;
    }

    /* ukuran seragam untuk input & select2 di dalam modal */
    .corp-form-container .modal .form-control,
    .corp-form-container .modal select.form-control,
    .corp-form-container .modal input.form-control {
        box-sizing: border-box;
        width: 100%;
        height: 40px !important;
        min-height: 40px !important;
        padding: 8px 11px;
        font-size: 13.5px;
        line-height: 20px;
        border: 1px solid var(--corp-border);
        border-radius: 4px;
    }

    .corp-form-container .modal textarea.form-control {
        height: auto !important;
        min-height: 76px !important;
        padding: 8px 11px;
        line-height: 1.45;
        resize: vertical;
    }

    /* textarea 1 baris (mis. ETD Notes) agar tingginya sejajar input lain */
    .corp-form-container .modal textarea.form-control.po-textarea-compact {
        height: 40px !important;
        min-height: 40px !important;
        max-height: 40px !important;
        padding: 8px 11px !important;
        line-height: 20px;
        resize: none;
        overflow-y: auto;
    }

    /* =========================================================
       MODAL UPDATE PO — FIELD COMPACT
       field entry disamakan dengan tinggi 1 row grid detail (± 28px)
    ========================================================= */
    .corp-form-container #modalUpdatePO .modal-header {
        padding: 10px 16px;
    }

    .corp-form-container #modalUpdatePO .modal-header .modal-title {
        font-size: 15px;
        font-weight: 700;
    }

    .corp-form-container #modalUpdatePO .modal-body {
        padding: 12px 16px 4px;
    }

    .corp-form-container #modalUpdatePO .form-group {
        margin-bottom: 8px;
    }

    .corp-form-container #modalUpdatePO .form-group > label {
        display: block;
        margin-bottom: 3px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.2;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        color: var(--corp-text-muted);
    }

    /* tinggi field = tinggi 1 row datatable detail */
    .corp-form-container #modalUpdatePO .form-control,
    .corp-form-container #modalUpdatePO select.form-control,
    .corp-form-container #modalUpdatePO input.form-control,
    .corp-form-container #modalUpdatePO textarea.form-control {
        height: 28px !important;
        min-height: 28px !important;
        max-height: 28px !important;
        padding: 3px 8px !important;
        font-size: 12.5px !important;
        line-height: 20px !important;
        border-radius: 3px !important;
    }

    .corp-form-container #modalUpdatePO textarea.form-control {
        resize: none;
        overflow-y: auto;
    }

    /* Keterangan PO & PP dibuat lebih tinggi (4 baris) */
    .corp-form-container #modalUpdatePO textarea#descriptionpo,
    .corp-form-container #modalUpdatePO textarea#descriptionpp {
        height: auto !important;
        min-height: 88px !important;
        max-height: none !important;
        resize: vertical;
    }

    .corp-form-container #modalUpdatePO .po-field-hint {
        margin-top: 2px;
        font-size: 10px;
        line-height: 1.2;
    }

    /* tombol history harga mengikuti tinggi field */
    .corp-form-container #modalUpdatePO .input-group .btn {
        height: 28px;
        padding: 0 9px;
        font-size: 12.5px;
    }

    /* select2 mengikuti tinggi field */
    .corp-form-container #modalUpdatePO .select2-container .select2-selection--single {
        height: 28px !important;
        min-height: 28px !important;
        border-radius: 3px !important;
    }

    .corp-form-container #modalUpdatePO .select2-container .select2-selection--single .select2-selection__rendered {
        padding: 0 24px 0 8px !important;
        line-height: 26px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
    }

    .corp-form-container #modalUpdatePO .select2-container .select2-selection--single .select2-selection__arrow {
        height: 26px !important;
        right: 4px !important;
    }

    .corp-form-container #modalUpdatePO .modal-footer {
        padding: 8px 16px;
    }

    .corp-form-container #modalUpdatePO .modal-footer .btn {
        padding: 5px 14px;
        font-size: 12.5px;
    }

    .corp-form-container .modal .select2-container {
        width: 100% !important;
    }

    .corp-form-container .modal .select2-container--open {
        z-index: 1065 !important;
    }

    .corp-form-container .modal .select2-dropdown {
        box-sizing: border-box !important;
        max-width: 100% !important;
        z-index: 1065 !important;
    }

    .corp-form-container .modal .form-group {
        margin-bottom: 16px;
    }

    /* tabel di dalam modal (History Harga) */
    .corp-form-container .modal table thead th {
        background: var(--corp-primary) !important;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        border-color: var(--corp-border) !important;
        padding: 10px 12px !important;
        vertical-align: middle;
    }

    .corp-form-container .modal table tbody td {
        font-size: 13px;
        color: var(--corp-text);
        border-color: var(--corp-border) !important;
        vertical-align: middle;
    }

    /* =========================================================
       RINGKASAN NILAI (DPP / PAJAK / TOTAL)
    ========================================================= */
    .corp-form-container .po-summary {
        background: var(--corp-bg-section);
        border: 1px solid var(--corp-border);
        border-radius: var(--corp-radius);
        padding: 14px 16px;
        box-shadow: var(--corp-shadow);
    }

    .corp-form-container .po-summary-title {
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        color: var(--corp-primary);
        padding-bottom: 9px;
        margin-bottom: 12px;
        border-bottom: 1px solid var(--corp-border);
    }

    .corp-form-container .po-summary-title i {
        margin-right: 6px;
    }

    .corp-form-container .po-summary-row {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 10px;
    }

    .corp-form-container .po-summary-row:last-child {
        margin-bottom: 0;
    }

    .corp-form-container .po-summary-row label {
        flex: 0 0 45%;
        margin-bottom: 0;
        font-size: 12px;
        font-weight: 600;
        color: var(--corp-text);
    }

    .corp-form-container .po-summary-row .form-control {
        flex: 1 1 auto;
        text-align: right;
        font-weight: 600;
    }

    .corp-form-container .po-summary-total label {
        color: var(--corp-primary);
        font-weight: 700;
    }

    .corp-form-container .po-summary-total .form-control {
        background: var(--corp-primary-light) !important;
        border-color: var(--corp-primary) !important;
        color: var(--corp-primary) !important;
        font-weight: 700;
        font-size: 15px;
    }

    /* =========================================================
       TOMBOL PILIHAN CEPAT TANGGAL PENGIRIMAN
       (class .senddate-btn dibuat oleh assets/pagejs/purchase/po.js)
    ========================================================= */
    .corp-form-container #senddate_buttons {
        margin-top: 8px;
    }

    .corp-form-container #senddate_buttons > div {
        display: flex;
        flex-wrap: wrap;
        gap: 6px !important;
    }

    .corp-form-container .senddate-btn {
        padding: 5px 12px !important;
        background-color: #ffffff !important;
        color: var(--corp-primary) !important;
        border: 1px solid var(--corp-border) !important;
        border-radius: 4px !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .corp-form-container .senddate-btn:hover {
        background-color: var(--corp-primary-light) !important;
        border-color: var(--corp-primary) !important;
        color: var(--corp-primary) !important;
    }

    .corp-form-container .senddate-btn.active {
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
       ALERT (pesan proses dari controller)
    ========================================================= */
    .corp-form-container .alert {
        border: 1px solid var(--corp-border);
        border-radius: var(--corp-radius);
        font-size: 13px;
        padding: 11px 16px;
    }

    .corp-form-container .alert-info {
        background-color: var(--corp-primary-light);
        border-color: #bcd0e6;
        color: var(--corp-primary);
    }

    /* =========================================================
       HEADER PO TERKUNCI (dipakai oleh po.js)
    ========================================================= */
    .corp-form-container .po-locked {
        pointer-events: none !important;
    }

    .corp-form-container .form-control.po-locked {
        background-color: var(--corp-bg-disabled) !important;
        opacity: 1;
    }

    .corp-form-container .select2-container.po-locked .select2-selection {
        background-color: var(--corp-bg-disabled) !important;
        opacity: 1;
    }

    .corp-form-container .select2-container.po-locked .select2-selection__clear {
        display: none !important;
    }

    .corp-form-container .form-check.po-locked {
        opacity: 0.85;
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

        .corp-form-container .po-summary-row {
            flex-wrap: wrap;
        }

        .corp-form-container .po-summary-row label {
            flex: 0 0 100%;
        }
    }


    /* =========================================================
       PO HIGH CONTRAST OVERRIDE
       Selaras dengan standar aksesibilitas v_add_pp.php.
       CSS ONLY: tidak mengubah field, ID, name, JS, atau proses.
    ========================================================= */
    .corp-form-container,
    .corp-form-container .form-control,
    .corp-form-container .form-select,
    .corp-form-container select,
    .corp-form-container textarea {
        color: #111111 !important;
        -webkit-font-smoothing: auto !important;
    }

    .corp-form-container .form-control,
    .corp-form-container .form-select,
    .corp-form-container select.form-control,
    .corp-form-container .modal .form-control,
    .corp-form-container .modal select.form-control,
    .corp-form-container .modal input.form-control {
        color: #111111 !important;
        background-color: #ffffff !important;
        font-family: Arial, "Segoe UI", sans-serif !important;
        font-size: 15px !important;
        font-weight: 600 !important;
        border: 1px solid #777777 !important;
    }

    .corp-form-container .form-control::placeholder,
    .corp-form-container textarea::placeholder {
        color: #555555 !important;
        opacity: 1 !important;
        font-weight: 500 !important;
    }

    .corp-form-container .form-control:disabled,
    .corp-form-container .form-control[readonly],
    .corp-form-container .select2-container--disabled .select2-selection {
        color: #111111 !important;
        background-color: #e9ecef !important;
        opacity: 1 !important;
    }

    .corp-form-container label,
    .corp-form-container .form-check-label,
    .corp-form-container .input-group-text {
        color: #111111 !important;
        font-size: 13px !important;
        font-weight: 700 !important;
    }

    /* Select2: teks pilihan dan dropdown lebih tegas */
    .corp-form-container .select2-container .select2-selection--single .select2-selection__rendered,
    .corp-form-container .select2-container .select2-selection--multiple,
    .corp-form-container .select2-results__option,
    .corp-form-container .select2-search__field {
        color: #111111 !important;
        font-family: Arial, "Segoe UI", sans-serif !important;
        font-size: 15px !important;
        font-weight: 600 !important;
    }

    .corp-form-container .select2-container .select2-selection--single {
        border-color: #777777 !important;
    }

    .corp-form-container .select2-results__option--highlighted,
    .corp-form-container .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: #1e3a5f !important;
        color: #ffffff !important;
    }

    /* DataTable detail PO: high contrast + large text */
    .corp-form-container #tabppdtl,
    .corp-form-container #tabppdtl_wrapper {
        font-family: Arial, "Segoe UI", sans-serif !important;
        font-size: 15px !important;
        -webkit-font-smoothing: auto !important;
    }

    .corp-form-container #tabppdtl thead th {
        background: #19385f !important;
        color: #ffffff !important;
        font-family: Arial, "Segoe UI", sans-serif !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        padding: 14px 11px !important;
        border: 1px solid #19385f !important;
    }

    .corp-form-container #tabppdtl tbody tr td {
        color: #000000 !important;
        background: #ffffff !important;
        font-family: Arial, "Segoe UI", sans-serif !important;
        font-size: 15px !important;
        font-weight: 700 !important;
        line-height: 1.5 !important;
        padding: 13px 11px !important;
        border: 1px solid #a0a0a0 !important;
        vertical-align: middle !important;
    }

    .corp-form-container #tabppdtl tbody tr:hover td {
        background: #fff0b3 !important;
        color: #000000 !important;
    }

    .corp-form-container #tabppdtl tbody tr.selected td {
        background: #dcebfa !important;
        color: #000000 !important;
        font-weight: 700 !important;
    }

    .corp-form-container #tabppdtl tbody td.dataTables_empty {
        color: #000000 !important;
        background: #ffffff !important;
        font-size: 15px !important;
        font-weight: 700 !important;
        padding: 18px !important;
        text-align: center;
    }

    .corp-form-container #tabppdtl input[type="checkbox"] {
        width: 19px !important;
        height: 19px !important;
        accent-color: #19385f !important;
        cursor: pointer;
    }

    /* Kontrol DataTable: search, length, info, pagination */
    .corp-form-container .dataTables_wrapper .dataTables_filter label,
    .corp-form-container .dataTables_wrapper .dataTables_length label,
    .corp-form-container .dataTables_wrapper .dataTables_info {
        color: #111111 !important;
        font-family: Arial, "Segoe UI", sans-serif !important;
        font-size: 14px !important;
        font-weight: 700 !important;
    }

    .corp-form-container .dataTables_wrapper .dataTables_filter input,
    .corp-form-container .dataTables_wrapper .dataTables_length select {
        color: #111111 !important;
        background: #ffffff !important;
        border: 1px solid #666666 !important;
        font-size: 15px !important;
        font-weight: 600 !important;
        min-height: 40px !important;
    }

    .corp-form-container .dataTables_wrapper .pagination .page-link {
        color: #19385f !important;
        border-color: #777777 !important;
        font-size: 14px !important;
        font-weight: 700 !important;
    }

    .corp-form-container .dataTables_wrapper .pagination .page-item.active .page-link {
        background: #19385f !important;
        border-color: #19385f !important;
        color: #ffffff !important;
    }

    /* Isi tabel pada modal, termasuk History Harga */
    .corp-form-container .modal table tbody td {
        color: #111111 !important;
        background: #ffffff;
        font-size: 14px !important;
        font-weight: 600 !important;
        border-color: #a0a0a0 !important;
    }

    .corp-form-container .modal table thead th {
        background: #19385f !important;
        color: #ffffff !important;
        font-size: 13px !important;
        font-weight: 700 !important;
    }

    .corp-form-container .modal .modal-title {
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    /* Fokus input terlihat jelas */
    .corp-form-container .form-control:focus,
    .corp-form-container .form-select:focus,
    .corp-form-container .select2-container--focus .select2-selection,
    .corp-form-container .modal .form-control:focus {
        border-color: #1e3a5f !important;
        color: #111111 !important;
        box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.20) !important;
        outline: none !important;
    }



    /* =========================================================
       SELECT2 - CORPORATE HIGH CONTRAST (FINAL OVERRIDE)
       Samakan ukuran, font, border, dan warna dengan form-control
    ========================================================= */
    .corp-form-container .select2-container,
    .corp-form-container .select2-container--default {
        width: 100% !important;
        font-family: Arial, "Segoe UI", sans-serif !important;
        font-size: 15px !important;
    }

    .corp-form-container .select2-container--default .select2-selection--single {
        height: 40px !important;
        min-height: 40px !important;
        display: flex !important;
        align-items: center !important;
        background: #ffffff !important;
        border: 1px solid #777777 !important;
        border-radius: 4px !important;
        box-sizing: border-box !important;
    }

    .corp-form-container .select2-container--default .select2-selection--single .select2-selection__rendered {
        width: 100% !important;
        padding: 0 32px 0 11px !important;
        line-height: 38px !important;
        color: #111111 !important;
        font-size: 15px !important;
        font-weight: 600 !important;
    }

    .corp-form-container .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #555555 !important;
        opacity: 1 !important;
        font-weight: 500 !important;
    }

    .corp-form-container .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px !important;
        top: 0 !important;
        right: 5px !important;
    }

    .corp-form-container .select2-container--default .select2-selection--multiple {
        min-height: 40px !important;
        background: #ffffff !important;
        border: 1px solid #777777 !important;
        border-radius: 4px !important;
        box-sizing: border-box !important;
        color: #111111 !important;
        font-size: 15px !important;
        font-weight: 600 !important;
    }

    .corp-form-container .select2-container--default.select2-container--focus .select2-selection,
    .corp-form-container .select2-container--default.select2-container--open .select2-selection {
        border-color: #1e3a5f !important;
        box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.20) !important;
        outline: none !important;
    }

    /* Dropdown list dan setiap pilihan */
    .corp-form-container .select2-dropdown {
        background: #ffffff !important;
        border: 1px solid #777777 !important;
        border-radius: 4px !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.16) !important;
        z-index: 1070 !important;
    }

    .corp-form-container .select2-results__option {
        padding: 9px 11px !important;
        background: #ffffff !important;
        color: #111111 !important;
        font-family: Arial, "Segoe UI", sans-serif !important;
        font-size: 15px !important;
        font-weight: 600 !important;
        line-height: 1.4 !important;
    }

    .corp-form-container .select2-container--default .select2-results__option--highlighted[aria-selected],
    .corp-form-container .select2-container--default .select2-results__option--highlighted[aria-selected="true"] {
        background: #1e3a5f !important;
        color: #ffffff !important;
    }

    .corp-form-container .select2-container--default .select2-results__option[aria-selected="true"] {
        background: #dce6f1 !important;
        color: #111111 !important;
        font-weight: 700 !important;
    }

    /* Kotak pencarian dropdown */
    .corp-form-container .select2-search--dropdown .select2-search__field {
        min-height: 38px !important;
        padding: 6px 9px !important;
        background: #ffffff !important;
        color: #111111 !important;
        border: 1px solid #777777 !important;
        border-radius: 3px !important;
        font-family: Arial, "Segoe UI", sans-serif !important;
        font-size: 15px !important;
        font-weight: 600 !important;
    }

    .corp-form-container .select2-search--dropdown .select2-search__field:focus {
        border-color: #1e3a5f !important;
        box-shadow: 0 0 0 2px rgba(30, 58, 95, 0.16) !important;
        outline: none !important;
    }

    /* Dropdown Select2 yang ditempatkan di dalam modal */
    .corp-form-container .modal .select2-container {
        width: 100% !important;
    }

    .corp-form-container .modal .select2-dropdown,
    .corp-form-container .modal .select2-container--open {
        z-index: 1075 !important;
    }

    /* Select2 disabled tetap terbaca */
    .corp-form-container .select2-container--default.select2-container--disabled .select2-selection {
        background: #eeeeee !important;
        border-color: #999999 !important;
        opacity: 1 !important;
    }

    .corp-form-container .select2-container--default.select2-container--disabled .select2-selection__rendered {
        color: #333333 !important;
    }



    /* =========================================================
       SELECT2 OPEN DROPDOWN - SAMAKAN DENGAN v_add_pp
       Fokus pada panel dropdown, search box, dan option aktif.
       Tidak mengubah konfigurasi AJAX / formatter / business logic.
       ========================================================= */
    .select2-container--open {
        z-index: 1075 !important;
    }

    .select2-container--open .select2-dropdown {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 0 0 4px 4px !important;
        box-shadow: 0 3px 8px rgba(0, 0, 0, .12) !important;
        overflow: hidden !important;
        box-sizing: border-box !important;
    }

    .select2-container--open .select2-search--dropdown {
        display: block !important;
        padding: 6px !important;
        background: #ffffff !important;
        border-bottom: 1px solid #d5dce5 !important;
    }

    .select2-container--open .select2-search--dropdown .select2-search__field {
        width: 100% !important;
        min-height: 38px !important;
        padding: 7px 10px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px !important;
        background: #ffffff !important;
        color: #111827 !important;
        font-family: Arial, 'Segoe UI', sans-serif !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        outline: none !important;
        box-sizing: border-box !important;
    }

    .select2-container--open .select2-search--dropdown .select2-search__field:focus {
        border-color: #1e3a5f !important;
        box-shadow: 0 0 0 2px rgba(30, 58, 95, .12) !important;
    }

    .select2-container--open .select2-results > .select2-results__options {
        max-height: 240px !important;
        overflow-y: auto !important;
        background: #ffffff !important;
    }

    .select2-container--open .select2-results__option {
        min-height: 40px !important;
        padding: 10px 12px !important;
        color: #111827 !important;
        background: #ffffff !important;
        font-family: Arial, 'Segoe UI', sans-serif !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        line-height: 20px !important;
        border: 0 !important;
    }

    .select2-container--open .select2-results__option--highlighted[aria-selected] {
        color: #ffffff !important;
        background: #1e3a5f !important;
    }

    .select2-container--open .select2-results__option[aria-selected="true"] {
        color: #111827 !important;
        background: #e8eef5 !important;
        font-weight: 700 !important;
    }

    .select2-container--open .select2-results__option--highlighted[aria-selected="true"] {
        color: #ffffff !important;
        background: #1e3a5f !important;
    }

    .select2-container--open .select2-results__option .select2-result-repository__description {
        color: inherit !important;
        font-size: 14px !important;
        font-weight: 600 !important;
    }

    .select2-container--open .select2-results__option .fa {
        color: inherit !important;
        margin: 0 4px !important;
    }

    .select2-container--open .select2-results__message {
        padding: 10px 12px !important;
        color: #374151 !important;
        font-size: 14px !important;
        font-weight: 600 !important;
    }



    /* =========================================================
       PENYESUAIAN POSISI CABANG / JOB
       Mengikuti ritme spacing form v_add_pp: label dan Select2
       diberi ruang atas agar tidak menempel ke garis section.
    ========================================================= */
    .corp-form-container .form-group:has(> label[for="cabang"]) {
        padding-top: 0px;
    }

    .corp-form-container .form-group:has(> label[for="cabang"]) > label {
        margin-bottom: 8px;
        line-height: 1.35;
    }

    .corp-form-container .form-group:has(> label[for="cabang"]) .select2-container {
        margin-top: 1px;
    }

    /* Select2 rendered text: center vertically tanpa margin negatif */
    .corp-form-container .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding-left: 0 !important;
        height: auto !important;
        margin-top: 0 !important;
        line-height: 38px !important;
        box-sizing: border-box !important;
    }


    /* Pajak: beri ruang antara Select2 dan checkbox Inclusive */
    .corp-form-container #idtax + .select2-container {
        display: block !important;
        width: 100% !important;
        margin-bottom: 10px !important;
        float: none !important;
        clear: both !important;
    }

    .corp-form-container #idtax + .select2-container + .form-check.corporate-check {
        display: flex !important;
        position: relative !important;
        clear: both !important;
        float: none !important;
        width: 100% !important;
        min-height: 22px !important;
        margin: 0 0 4px 0 !important;
        padding: 0 !important;
        align-items: center !important;
        gap: 8px !important;
        z-index: 1;
    }

    .corp-form-container #idtax + .select2-container + .form-check.corporate-check .form-check-input {
        position: static !important;
        flex: 0 0 16px !important;
        margin: 0 !important;
    }

    .corp-form-container #idtax + .select2-container + .form-check.corporate-check .form-check-label {
        display: inline-block !important;
        margin: 0 !important;
        line-height: 1.4 !important;
    }

    /* =========================================================
       HINT FIELD DESIMAL
    ========================================================= */
    .corp-form-container .po-field-hint {
        display: block;
        margin-top: 3px;
        font-size: 11px;
        line-height: 1.3;
        font-style: italic;
        color: var(--corp-text-muted);
    }

    /* =========================================================
       GRID DETAIL PO - KOMPAK, NO WRAP, SCROLL DI DALAM GRID
       - tinggi area ± 20 baris, sisanya di-scroll di dalam grid
       - header kolom & kotak search menempel saat grid di-scroll
       - teks panjang dipotong 1 baris + tooltip judul
    ========================================================= */
    /* footer grid : total baris detail & info hasil search */
    .corp-form-container .po-detail-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px 16px;
        margin-top: -1px;
        padding: 7px 10px;
        font-size: 12px;
        font-weight: 600;
        color: var(--corp-text-muted);
        background: #f4f7fb;
        border: 1px solid var(--corp-primary);
        border-top: 0;
        border-radius: 0 0 6px 6px;
    }

    .corp-form-container .po-detail-footer i {
        margin-right: 5px;
        color: var(--corp-primary);
    }

    .corp-form-container .po-detail-footer strong {
        color: var(--corp-primary);
        font-weight: 700;
    }

    .corp-form-container .po-detail-footer-right {
        display: none;
        color: var(--corp-primary);
    }

    .corp-form-container .po-detail-scroll {
        max-height: 720px;
        max-height: min(760px, 78vh);
        overflow: auto;
        border: 1px solid var(--corp-primary);
        border-radius: 6px 6px 0 0;
        background: #ffffff;
        box-shadow: inset 0 1px 2px rgba(0, 0, 0, .06);
    }

    .corp-form-container .po-detail-scroll::-webkit-scrollbar {
        width: 12px;
        height: 12px;
    }

    .corp-form-container .po-detail-scroll::-webkit-scrollbar-track {
        background: #eef2f7;
    }

    .corp-form-container .po-detail-scroll::-webkit-scrollbar-thumb {
        background: #19385f;
        border: 2px solid #eef2f7;
        border-radius: 6px;
    }

    .corp-form-container .po-detail-scroll::-webkit-scrollbar-thumb:hover {
        background: #152a45;
    }

    .corp-form-container .po-detail-scroll #tabppdtl {
        margin-bottom: 0 !important;
        border: none !important;
        border-radius: 0 !important;
        /* WAJIB visible: overflow:hidden pada tabel mematikan header sticky */
        overflow: visible !important;
    }

    /* Toolbar DataTables (kotak search) tetap terlihat di atas grid */
    .corp-form-container .po-detail-scroll .dataTables_wrapper > .row:first-child {
        position: sticky;
        top: 0;
        z-index: 6;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: nowrap;
        height: 48px;
        margin: 0 !important;
        padding: 0 8px !important;
        background: #ffffff !important;
        border-bottom: 1px solid #c3ccd8;
    }

    .corp-form-container .po-detail-scroll .dataTables_wrapper > .row:first-child > div {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex: 0 0 auto !important;
        width: auto !important;
        max-width: 100%;
        min-width: 0;
        padding: 0 !important;
    }

    /* dropdown "Show ... data per page" tidak dipakai (paging off) */
    .corp-form-container .po-detail-scroll .dataTables_length {
        display: none !important;
    }

    .corp-form-container .po-detail-scroll .dataTables_filter {
        text-align: right;
        justify-content: flex-end;
    }

    .corp-form-container .po-detail-scroll .dataTables_filter label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin: 0 !important;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .4px;
        text-transform: uppercase;
        color: var(--corp-primary);
        white-space: nowrap;
    }

    .corp-form-container .po-detail-scroll .dataTables_filter input {
        width: 220px !important;
        height: 32px !important;
        min-height: 32px !important;
        padding: 4px 10px !important;
        margin: 0 !important;
        font-size: 12.5px !important;
        font-weight: 600;
        line-height: 1.4 !important;
        color: var(--corp-text);
        background: #ffffff;
        border: 1px solid #c3ccd8 !important;
        border-radius: 6px !important;
        box-shadow: none;
        -webkit-appearance: none !important;
        appearance: none !important;
    }

    .corp-form-container .po-detail-scroll .dataTables_filter input:focus {
        border-color: var(--corp-primary) !important;
        box-shadow: 0 0 0 2px rgba(25, 56, 95, .12) !important;
        outline: none;
    }

    /* info jumlah baris tercentang (kiri toolbar grid, tepat di atas header check-all) */
    .corp-form-container .po-detail-scroll .po-detail-checkinfo {
        display: inline-flex !important;
        align-items: center;
        justify-content: flex-start !important;
        gap: 6px;
        margin: 0 auto 0 0 !important;   /* dorong ke kiri, kotak search tetap di kanan */
        padding: 4px 10px !important;
        font-size: 11.5px;
        font-weight: 700;
        line-height: 1.2;
        letter-spacing: .2px;
        color: #1f5f8b;
        background: #eef4fb;
        border: 1px solid #c3ccd8;
        border-radius: 999px;
        white-space: nowrap;
    }

    .corp-form-container .po-detail-scroll .po-detail-checkinfo strong {
        font-size: 12.5px;
        font-weight: 700;
    }

    .corp-form-container .po-detail-scroll .po-detail-checkinfo.is-empty {
        color: #7b8794;
        background: #f3f5f8;
        border-color: #d7dee7;
    }

    .corp-form-container .po-detail-scroll .po-detail-checkinfo.has-selection {
        color: #0f5132;
        background: #d1e7dd;
        border-color: #a3cfbb;
    }

    .corp-form-container .po-detail-scroll #tabppdtl thead th {
        position: sticky !important;
        top: 48px !important;              /* tepat di bawah toolbar grid */
        z-index: 3 !important;
        padding: 9px 9px !important;
        font-size: 12.5px !important;
        line-height: 1.25 !important;
        letter-spacing: .2px;
        white-space: nowrap !important;
        vertical-align: middle !important;
        border-bottom: 2px solid #102a45 !important;
    }

    .corp-form-container .po-detail-scroll #tabppdtl tbody td {
        padding: 4px 9px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        line-height: 1.25 !important;
        white-space: nowrap !important;
        vertical-align: middle !important;
        border: 1px solid #c3ccd8 !important;
    }

    .corp-form-container .po-detail-scroll #tabppdtl tbody tr:nth-child(even) td {
        background: #f6f8fb !important;
    }

    .corp-form-container .po-detail-scroll #tabppdtl tbody tr:hover td {
        background: #fff0b3 !important;
        color: #000000 !important;
    }

    .corp-form-container .po-detail-scroll #tabppdtl tbody tr.selected td {
        background: #dcebfa !important;
        color: #000000 !important;
        font-weight: 700 !important;
    }

    /* baris yang checkbox-nya tercentang → warna baris ikut berubah */
    .corp-form-container .po-detail-scroll #tabppdtl tbody tr.po-row-checked td {
        background: #d6e8fb !important;
        color: #000000 !important;
        border-color: #9dc4e8 !important;
    }

    .corp-form-container .po-detail-scroll #tabppdtl tbody tr.po-row-checked:hover td {
        background: #c6def8 !important;
    }

    /* aksen kiri pada kolom checkbox */
    .corp-form-container .po-detail-scroll #tabppdtl tbody tr.po-row-checked td:first-child {
        box-shadow: inset 3px 0 0 0 #19385f;
    }

    .corp-form-container .po-detail-scroll #tabppdtl .po-cell-ellipsis {
        display: block;
        max-width: 240px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Variasi lebih pendek (mis. Batch/Spec) */
    .corp-form-container .po-detail-scroll #tabppdtl .po-cell-ellipsis-sm {
        max-width: 150px;
    }

    /* Kolom checkbox tetap sempit agar kolom data lain lega */
    .corp-form-container .po-detail-scroll #tabppdtl thead th:first-child,
    .corp-form-container .po-detail-scroll #tabppdtl tbody td:first-child {
        width: 42px !important;
        min-width: 42px !important;
        max-width: 42px !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        text-align: center;
    }

</style>
<div class="corp-form-container">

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

    <?php echo $message;?>
    <?php if (session()->getFlashdata('error')) : ?>

        <div class="alert alert-danger">
            <?= session()->getFlashdata('error'); ?>
        </div>

    <?php endif; ?>
    <?php
    $isIT = isset($userinfo['rolename']) && trim($userinfo['rolename']) === 'IT';
    $disabled = $isIT ? '' : 'disabled';

    /* =====================================================
     * VALIDASI INPUT AWAL CABANG / JOB
     * Cabang mengikuti session user login (pola modul Production).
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
        <form action="<?= base_url('purchase/trans/finalEntryPO') ?>" method="post" id="formPO">
            <div class="col-md-12">
                <!-- jquery validation -->
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa fa-file-text-o"></i> <?=  $typeTitle = ($typeform == 'INPUT') ? 'Input' : ($typeform == 'UPDATE' ? 'Edit' : 'Detail'); ?> Purchase Order</h3>
                    </div>
                    <!-- /.card-header -->
                    <!-- form start -->
                    <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Purchase Order (PO)
                            </div>
                            <div class="row">

                                <!-- KOLOM 1 : IDENTITAS DOKUMEN -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="cabang">Cabang / Job</label>
                                        <select name="cabang" id="cabang" class="form-control" required
                                                data-session-branch-id="<?= esc($sessionBranchId) ?>"
                                                data-session-branch-name="<?= esc($sessionBranchName) ?>"
                                                data-can-choose-branch="<?= $canChooseBranch ? '1' : '0' ?>"
                                                data-draft-cabang="<?= esc(trim((string) ($dtldata['cabang'] ?? ''))) ?>"></select>
                                    </div>

                                    <div class="form-group">
                                        <label>No. Jurnal PO</label>

                                        <div class="d-flex align-items-center">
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

                                    <input type="hidden" name="docno" id="docno" maxlength="20" value="<?= isset($dtldata['docno']) ? esc(trim($dtldata['docno'])) : '' ?>" style="text-transform: uppercase;" readonly>

                                    <div class="form-group">
                                        <label for="paymenttype">Payment Type <span class="text-danger">*</span></label>
                                        <select name="paymenttype" id="paymenttype" class="form-control select2">
                                            <option value="">-- Pilih Payment Type --</option>
                                            <?php foreach (['LC', 'TT', 'CASH', 'GIRO'] as $pay): ?>
                                                <option value="<?= $pay ?>" <?= (isset($dtldata['paymenttype']) && trim($dtldata['paymenttype']) === $pay) ? 'selected' : '' ?>><?= $pay ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="polokal">PO Lokal / Import <span class="text-danger">*</span></label>
                                        <select name="polokal" id="polokal" class="form-control select2">
                                            <option value="">-- Pilih Lokal / Import --</option>
                                            <?php foreach (['LOKAL', 'IMPORT'] as $pol): ?>
                                                <option value="<?= $pol ?>" <?= (isset($dtldata['polokal']) && trim($dtldata['polokal']) === $pol) ? 'selected' : '' ?>><?= $pol ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- KOLOM 2 : TANGGAL -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="docdate">Tanggal</label>
                                        <input type="text"
                                               name="docdate"
                                               id="docdate"
                                               class="form-control"
                                               placeholder="Tanggal">
                                    </div>

                                    <div class="form-group">
                                        <label for="senddate">Tanggal Pengiriman</label>
                                        <input type="text"
                                               name="senddate"
                                               id="senddate"
                                               class="form-control"
                                               placeholder="Tanggal Pengiriman">
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="jthtempo">Jatuh Tempo</label>
                                        <div class="input-group">
                                            <input type="text"
                                                   name="jthtempo"
                                                   id="jthtempo"
                                                   class="form-control ratakanan jtsseparator"
                                                   inputmode="numeric"
                                                   placeholder="0">
                                            <div class="input-group-append">
                                                <span class="input-group-text">hari</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- KOLOM 3 : SUPPLIER & PAJAK -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="kdsupplier">Supplier</label>
                                        <select name="kdsupplier" id="kdsupplier" class="form-control select2" required></select>
                                        <input type="hidden" name="nmsupplier" id="nmsupplier">
                                    </div>

                                    <div class="form-group">
                                        <label for="alamatsupplier">Alamat Supplier</label>
                                        <textarea name="alamatsupplier"
                                                  id="alamatsupplier"
                                                  class="form-control"
                                                  rows="2"
                                                  placeholder="Alamat Supplier"
                                                  style="text-transform:uppercase;"></textarea>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="idtax">Pajak</label>
                                        <select name="idtax" id="idtax" class="form-control select2" required></select>

                                        <!-- Inclusive -->
                                        <div class="form-check corporate-check">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   name="isinclusive"
                                                   id="isinclusive"
                                                    <?= isset($data['isinclusive']) && $data['isinclusive'] === 'YES' ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="isinclusive">
                                                Inclusive
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- KOLOM 4 : MATA UANG & PENGIRIMAN -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="currcode">Mata Uang</label>
                                        <select name="currcode"
                                                id="currcode"
                                                class="form-select select2"
                                                required>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="kurs">Nilai Tukar</label>
                                        <input type="text"
                                               name="kurs"
                                               id="kurs"
                                               class="form-control ratakanan jtsseparator"
                                               placeholder="Nilai tukar akan muncul disini"
                                               readonly>
                                        <small class="po-field-hint">Gunakan titik (.) untuk desimal</small>
                                    </div>

                                    <div class="form-group">
                                        <label for="alamatkirim">Alamat Kirim</label>
                                        <textarea name="alamatkirim"
                                                  id="alamatkirim"
                                                  class="form-control"
                                                  rows="2"
                                                  placeholder="Alamat Kirim"
                                                  style="text-transform:uppercase;"></textarea>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="keterangan">Keterangan</label>
                                        <textarea name="keterangan"
                                                  id="keterangan"
                                                  class="form-control"
                                                  rows="2"
                                                  placeholder="Keterangan"
                                                  style="text-transform:uppercase;"></textarea>
                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>
                </div>


                <div class="card mt-3 card-primary">
                    <div class="card-header clearfix">
                        <h3 class="card-title">
                            <i class="fa fa-list-alt"></i> Detail PP & Barang
                        </h3>

                        <div class="header-actions">
                            <button type="button"
                                    class="btn btn-success btn-lg action-btn"
                                    id="btnPODetailInput"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    title="Input Data (Ctrl + Q)"
                                    onclick="btnInputDetail()">
                                <i class="fa fa-plus"></i>
                            </button>

                            <button type="button"
                                    class="btn btn-warning btn-lg action-btn"
                                    id="btnPODetailUpdate"
                                    style="display:none;"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    title="Update Data (Ctrl + E)"
                                    onclick="btnUpdateDetail()">
                                <i class="fa fa-edit"></i>
                            </button>

                            <button type="button"
                                    class="btn btn-danger btn-lg action-btn"
                                    id="btnPODetailDelete"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    title="Hapus Data (Ctrl + D)"
                                    onclick="btnDeleteDetail()">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="po-grid-toolbar">
                                    <span class="po-dt-move">
                                        <button type="button"
                                                class="po-dt-btn po-dt-btn-up"
                                                id="btnPOMoveUp"
                                                title="Naikkan urutan baris terpilih (centang 1 baris)">
                                            <i class="fa fa-arrow-up"></i>
                                        </button>
                                        <button type="button"
                                                class="po-dt-btn po-dt-btn-down"
                                                id="btnPOMoveDown"
                                                title="Turunkan urutan baris terpilih (centang 1 baris)">
                                            <i class="fa fa-arrow-down"></i>
                                        </button>
                                    </span>
                                    <label class="mr-2 mb-0">Search:</label>
                                    <input type="text" id="poGridSearch" class="form-control form-control-sm" style="width:280px;" placeholder="Cari PP / barang / batch / capex..." autocomplete="off">
                                    <span class="ml-3"><i class="fa fa-list-ol"></i> Total: <strong id="poDetailTotalRow">0</strong> baris</span>
                                </div>
                                <div class="po-detail-scroll">
                                    <table id="poGrid" class="table table-bordered table-striped">
                                        <thead>
                                        <tr>
                                            <th style="width:34px;"><input type="checkbox" id="checkAll"></th>
                                            <th class="po-sortable" data-key="docnopp" style="min-width:180px;">No. PP</th>
                                            <th class="po-sortable" data-key="idbarang" style="min-width:190px;">ID Barang</th>
                                            <th class="po-sortable" data-key="nmbarang" style="min-width:200px;">Nama Barang</th>
                                            <th class="po-sortable" data-key="batch" style="min-width:120px;">Batch/Spec</th>
                                            <th class="po-sortable" data-key="capexno" style="min-width:130px;">No. Capex</th>
                                            <th class="po-sortable text-center" data-key="etd" style="min-width:100px;">ETD</th>
                                            <th class="po-sortable" data-key="etdnotes" style="min-width:140px;">ETD Notes</th>
                                            <th class="po-sortable text-center" data-key="unit" style="min-width:80px;">Satuan</th>
                                            <th class="po-sortable text-end" data-key="qty" style="min-width:100px;">Qty</th>
                                            <th class="po-sortable text-end" data-key="harga" style="min-width:120px;">Harga</th>
                                            <th class="po-sortable text-end" data-key="nilai" style="min-width:120px;">Nilai</th>
                                            <th class="po-sortable text-end" data-key="nilaikonversi" style="min-width:130px;">Nilai (IDR)</th>
                                            <th class="po-sortable" data-key="descriptionpo" style="min-width:170px;">Keterangan PO</th>
                                            <th class="po-sortable" data-key="descriptionpp" style="min-width:170px;">Keterangan PP</th>
                                            <th style="width:90px;">Aksi</th>
                                        </tr>
                                        </thead>
                                        <tbody id="poGridBody">
                                        </tbody>
                                        <tfoot>
                                        <tr>
                                            <td colspan="9" class="text-right">GRAND TOTAL :</td>
                                            <td class="text-end" id="totalQty">0.00</td>
                                            <td></td>
                                            <td class="text-end" id="totalNilai">0.00</td>
                                            <td class="text-end" id="totalNilaiIdr">0.00</td>
                                            <td colspan="3"></td>
                                        </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                <div class="po-detail-footer">
                                    <div class="po-detail-footer-left">
                                        <i class="fa fa-list-ol"></i>
                                        Total detail terinput:
                                        <strong id="poDetailTotalRowFooter">0</strong> baris
                                    </div>
                                    <div class="po-detail-footer-right" id="poDetailFilterInfo"></div>
                                </div>
                            </div>
                        </div>
                        <hr class="po-divider">

                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-group mb-0">
                                    <label for="syarat">Syarat</label>
                                    <textarea name="syarat"
                                              id="syarat"
                                              class="form-control"
                                              rows="4"
                                              placeholder="Syarat"
                                              style="text-transform:uppercase;"></textarea>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="po-summary">
                                    <div class="po-summary-title">
                                        <i class="fa fa-calculator"></i> Ringkasan Nilai
                                    </div>

                                    <div class="po-summary-row">
                                        <label for="dpp">DPP</label>
                                        <input type="text"
                                               name="dpp"
                                               id="dpp"
                                               class="form-control jtsseparator ratakanan"
                                               readonly>
                                    </div>

                                    <div class="po-summary-row">
                                        <label for="jumlahpajak">Jumlah Pajak</label>
                                        <input type="text"
                                               name="jumlahpajak"
                                               id="jumlahpajak"
                                               class="form-control jtsseparator ratakanan"
                                               readonly>
                                    </div>

                                    <div class="po-summary-row po-summary-total">
                                        <label for="total">Total</label>
                                        <input type="text"
                                               name="total"
                                               id="total"
                                               class="form-control jtsseparator ratakanan"
                                               readonly>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer bg-light">
                        <!-- <a href="<?= base_url('purchase/trans/po') ?>"
                        class="btn btn-default btn-lg">
                        <i class="fa fa-arrow-left mr-2"></i>
                        Kembali
                    </a> -->
                        <a href="<?= base_url('purchase/trans/clearEntryPO') ?>"
                           onclick="return confirm('Are you sure clear this entry?')"
                           class="btn btn-default float-left">
                            <i class="fa fa-arrow-left"></i>
                            Back
                        </a>
                        <?php if ($typeform != 'DETAIL' && $dtldata != null): ?>
                            <button type="submit"
                                    onclick="return confirm('Finish Entry?')"
                                    class="btn btn-success btn-lg float-right">
                                <i class="fa fa-save"></i> Simpan Final Data
                            </button>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </form>
        <!-- /.card -->
        <!--/.col (left) -->
        <!-- right column -->
        <div class="col-md-6">

        </div>
        <!--/.col (right) -->
    </div>




    <!-- ================= MODAL TAX DETAIL ================= -->
    <div class="modal fade" id="modalDetailPO" tabindex="-1" role="dialog" aria-labelledby="modalDetailPOLabel" aria-hidden="true">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">

                <!-- HEADER -->
                <div class="modal-header bg-primary">
                    <h5 class="modal-title" id="modalDetailPOLabel">
                        Input Item Detail
                    </h5>
                    <button type="button" class="close text-white" data-bs-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <!-- FORM -->
                <form id="formPODetail">
                    <div class="modal-body">

                        <!-- hidden -->
                        <input type="hidden" name="idurut" id="idurut">
                        <input type="hidden" name="docno" id="docno">
                        <!-- <input type="hidden" name="status" id="status" value="P">
                        <input type="hidden" name="chold" id="chold" value="NO"> -->

                        <!-- ROW 1 -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>PP</label>
                                    <select name="docnopp" id="docnopp"
                                            class="form-control select2"
                                            style="width:100%"></select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- FOOTER -->
                    <div class="modal-footer bg-light">
                        <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal"
                                onclick="$('#modalDetailPO').modal('hide')">
                            <i class="fa fa-times"></i> Batal
                        </button>
                        <button type="button"
                                class="btn btn-primary"
                                title="Proses (Ctrl + Alt + S)"
                                onclick="savePODetail()">
                            <i class="fa fa-save"></i> Proses
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <div class="modal fade" id="modalUpdatePO" tabindex="-1" role="dialog"
         aria-labelledby="modalUpdatePOLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">

                <!-- HEADER -->
                <div class="modal-header bg-primary">
                    <h5 class="modal-title" id="modalUpdatePOLabel">
                        <i class="fa fa-edit"></i> Edit Item Detail
                    </h5>
                    <button type="button" class="close text-white" data-bs-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <!-- FORM -->
                <form id="formPOUpdate">
                    <div class="modal-body">

                        <!-- =========================================
                             HIDDEN FIELDS
                             ========================================= -->
                        <input type="hidden" name="idurut"     id="idurut">
                        <input type="hidden" name="uniqueid"   id="uniqueid">
                        <input type="hidden" name="uniqueidpo" id="uniqueidpo">
                        <input type="hidden" name="docno"      id="docno">

                        <!-- =========================================
                             ROW 1 — PP & ID Barang
                             ========================================= -->
                        <div class="row">

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>PP</label>
                                    <input name="docnoppmodal" id="docnoppmodal"
                                           class="form-control"
                                           style="width:100%"
                                           readonly>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>ID Barang</label>
                                    <input name="idbarang" id="idbarang"
                                           class="form-control"
                                           style="width:100%"
                                           readonly>
                                </div>
                            </div>

                            <div class="col-md-5">
                                <div class="form-group">
                                    <label>Nama Barang</label>
                                    <input type="text"
                                           name="nmbarang"
                                           id="nmbarang"
                                           class="form-control"
                                           placeholder="Nama Barang"
                                           style="text-transform:uppercase"
                                           readonly>
                                </div>
                            </div>

                        </div>

                        <!-- =========================================
                             ROW 2 — Satuan, Qty, Harga, Nilai
                             ========================================= -->
                        <div class="row">

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Satuan</label>
                                    <select name="unit"
                                            id="unit"
                                            class="form-control select2"
                                            style="width:100%">
                                        <option value="">-- Pilih Satuan --</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Quantity</label>
                                    <input type="text"
                                           name="qty"
                                           id="qty"
                                           class="form-control jtsseparator ratakanan"
                                           placeholder="0.00">
                                    <small class="po-field-hint">Gunakan titik (.) untuk desimal</small>
                                </div>
                            </div>

                            <div class="col-md-4 row">
                                <div class="form-group">
                                    <label class="form-label">Harga</label>
                                    <div class="input-group ">
                                        <input type="text"
                                               name="harga"
                                               id="harga"
                                               class="col-sm-10 form-control jtsseparator ratakanan"
                                               placeholder="0.00">
                                        <button type="button"
                                                class="col-sm-2 btn btn-info"
                                                id="btnHistoryHarga"
                                                onclick="showHistoryHarga()"
                                                title="History Harga">
                                            <i class="fa fa-history"></i>
                                        </button>
                                    </div>
                                    <small class="po-field-hint">Gunakan titik (.) untuk desimal</small>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Nilai</label>
                                    <input type="text"
                                           name="nilai"
                                           id="nilai"
                                           class="form-control jtsseparator ratakanan"
                                           readonly
                                           value="0.00">
                                </div>
                            </div>

                        </div>

                        <!-- =========================================
                             ROW 3 — Batch, ETD, ETD Notes, Capex
                             ========================================= -->
                        <div class="row">

                            <!-- BATCH / SPEC — hanya tampil, tidak bisa diubah -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Batch / Specification</label>
                                    <input type="text"
                                           name="batch"
                                           id="batch"
                                           class="form-control"
                                           placeholder="Batch / Specification"
                                           style="text-transform: uppercase;"
                                           readonly>
                                </div>
                            </div>

                            <!-- ETD — Tanggal Estimasi -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>ETD (Estimasi Tanggal)</label>
                                    <input type="text"
                                           name="etd"
                                           id="etd"
                                           class="form-control"
                                           placeholder="DD-MM-YYYY">
                                </div>
                            </div>
                            <!-- ETD NOTES -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>ETD Notes</label>
                                    <textarea name="etdnotes"
                                              id="etdnotes"
                                              rows="1"
                                              class="form-control po-textarea-compact"
                                              style="text-transform: uppercase;"
                                              placeholder="Keterangan ETD"></textarea>
                                </div>
                            </div>
                            <!-- CAPEX -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Capex No</label>
                                    <input type="text"
                                           name="capexno"
                                           id="capexno"
                                           class="form-control"
                                           style="text-transform: uppercase;"
                                           placeholder="No. Capex">
                                </div>
                            </div>



                        </div>

                        <!-- =========================================
                             ROW 4 — Keterangan PO & PP
                             ========================================= -->
                        <div class="row">

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Keterangan PO</label>
                                    <textarea name="descriptionpo"
                                              id="descriptionpo"
                                              rows="4"
                                              class="form-control"
                                              style="text-transform: uppercase;"
                                              placeholder="Keterangan PO"></textarea>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Keterangan PP</label>
                                    <textarea name="descriptionpp"
                                              id="descriptionpp"
                                              rows="4"
                                              class="form-control"
                                              style="text-transform: uppercase;"
                                              readonly></textarea>
                                </div>
                            </div>

                        </div>

                        <!-- =========================================
                             MULTI DISCOUNT — DISEMBUNYIKAN
                             (tetap di DOM untuk logika JS)
                             ========================================= -->
                        <div style="display:none;">
                            <select name="multidisctype" id="multidisctype" class="form-control">
                                <option value="PERCENT">%</option>
                                <option value="NILAI">Nilai</option>
                            </select>
                            <input type="text" name="multidisc" id="multidisc"
                                   class="form-control" value="0">
                            <input type="text" name="totaldiscount" id="totaldiscount"
                                   class="form-control" readonly value="0">
                        </div>

                    </div>

                    <!-- FOOTER -->
                    <div class="modal-footer bg-light">
                        <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal"
                                onclick="$('#modalUpdatePO').modal('hide')">
                            <i class="fa fa-times"></i> Batal
                        </button>

                        <button type="button"
                                class="btn btn-primary"
                                title="Simpan (Ctrl + Alt + S)"
                                onclick="savePODetail()">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <!-- =========================================================
         MODAL HISTORY HARGA
    ========================================================= -->
    <div class="modal fade" id="modalHistoryHarga" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">

                <div class="modal-header bg-info">
                    <h5 class="modal-title text-white">
                        <i class="fa fa-history"></i> History Harga
                    </h5>

                    <button type="button"
                            class="close text-white"
                            data-bs-dismiss="modal">

                        <span>&times;</span>

                    </button>
                </div>

                <div class="modal-body">

                    <div class="row mb-3">

                        <div class="col-md-4">
                            <label>ID Barang</label>
                            <input type="text"
                                   id="history_idbarang"
                                   class="form-control"
                                   readonly>
                        </div>

                        <div class="col-md-8">
                            <label>Nama Barang</label>
                            <input type="text"
                                   id="history_nmbarang"
                                   class="form-control"
                                   readonly>
                        </div>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover">

                            <thead class="bg-primary text-white">

                            <tr>

                                <th width="5%">No</th>
                                <th width="12%">Tanggal</th>
                                <th>No PO</th>
                                <th>Supplier</th>
                                <th width="18%" class="text-end">Harga</th>
                                <th width="8%">Curr</th>
                                <th width="8%">Pilih</th>

                            </tr>

                            </thead>

                            <tbody id="bodyHistoryHarga">

                            <tr>

                                <td colspan="7"
                                    class="text-center">

                                    Belum ada data

                                </td>

                            </tr>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>
        </div>
    </div>
</div><!-- /.corp-form-container -->

<?php
    /* cache-buster : memastikan browser selalu memakai po.js versi terbaru.
       Tanpa ini file lama masih terpakai sehingga angka bisa tampil
       seperti 33,333.000,000 dan desimal tidak bisa diketik. */
    $po_js_path = ROOTPATH . 'assets/pagejs/purchase/po.js';
    $po_js_ver  = is_file($po_js_path) ? filemtime($po_js_path) : date('Ymd');
?>
<script type="application/javascript">
    /* Tampilan angka di addPO : minimal 2 digit desimal (".00").
       Dibaca oleh poMinDecimals() di po.js. */
    window.PO_MIN_DECIMALS = 2;
</script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/po.js') ?>?v=<?= $po_js_ver ?>"></script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/purchase_branch_autofill.js') ?>"></script>
<?php
    $po_grid_js_path = ROOTPATH . 'assets/pagejs/purchase/po/po_add_grid.js';
    $po_grid_js_ver  = is_file($po_grid_js_path) ? filemtime($po_grid_js_path) : date('Ymd');
?>
<script type="application/javascript" src="<?= base_url('assets/pagejs/purchase/po/po_add_grid.js') ?>?v=<?= $po_grid_js_ver ?>"></script>
<script type="text/javascript">
    /* ====== HYDRATE HEADER DRAFT PO ====== */
    $(function () {
        var hdr = <?= json_encode($dtldata ?? null) ?>;

        if (!hdr || !hdr.docno || $.trim(String(hdr.docno)) === '') {
            return;
        }

        var parts = String(hdr.docno).split('/');

        $('#prefix').val($.trim(parts[0] || ''));
        $('#infix').val($.trim(parts[1] || ''));
        $('#suffix').val($.trim(parts[2] || ''));
        $('#docno').val($.trim(String(hdr.docno))).prop('readonly', true);

        if ($.trim(String($('#docdate').val() || '')) === '' && hdr.docdate) {
            $('#docdate').val(String(hdr.docdate).substring(0, 10));
        }

        if ($.trim(String($('#senddate').val() || '')) === '' && hdr.senddate) {
            $('#senddate').val(String(hdr.senddate).substring(0, 10));
        }

        if ($.trim(String($('#jthtempo').val() || '')) === '' && hdr.jthtempo != null) {
            $('#jthtempo').val(hdr.jthtempo);
        }

        if ($.trim(String($('#alamatsupplier').val() || '')) === '' && hdr.alamatsupplier) {
            $('#alamatsupplier').val(String(hdr.alamatsupplier));
        }

        if ($.trim(String($('#alamatkirim').val() || '')) === '' && hdr.alamatkirim) {
            $('#alamatkirim').val(String(hdr.alamatkirim));
        }

        if ($.trim(String($('#keterangan').val() || '')) === '' && hdr.keterangan) {
            $('#keterangan').val(String(hdr.keterangan));
        }

        var sup = $.trim(String(hdr.kdsupplier || ''));

        if (sup !== '' && $('#kdsupplier').find('option[value="' + sup + '"]').length === 0) {
            $('#kdsupplier').append(new Option(sup, sup, true, true)).trigger('change');
        }

        var tax = $.trim(String(hdr.idtax || ''));

        if (tax !== '' && $('#idtax').find('option[value="' + tax + '"]').length === 0) {
            $('#idtax').append(new Option(tax, tax, true, true)).trigger('change');
        }
    });
</script>
<script type="text/javascript">
    // jumlah detail temp milik user (dikirim dari controller) → dipakai untuk mengunci header PO
    var PO_DETAIL_COUNT = <?= (int) ($detailcount ?? 0) ?>;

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

        $(document).ready(function() {
            // Misal dapat prefix dari input lain
            const prefix = $('#prefix').val() || 'JI'; // contoh

            // Setup berdasarkan prefix
            setupEstpakai(prefix);

            // Event listener untuk perubahan prefix
            $('#prefix').on('change', function() {
                const newPrefix = $(this).val();
                setupEstpakai(newPrefix);
            });

            // Tambahan: tombol untuk menampilkan opsi pilihan
            $('#btnShowOptions').on('click', function() {
                const prefix = $('#prefix').val() || 'JI';
                showDateOptions(prefix);
            });
        });

        $('#docdate').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'DD-MM-YYYY' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#docdate').on('apply.daterangepicker', function(ev, picker) {
            const dateStr = picker.startDate.format('DD-MM-YYYY');
            $(this).val(dateStr);

            // Update estpakai berdasarkan docdate baru
            const prefix = $('#prefix').val() || 'JI';
            setupEstpakai(prefix);
        });
        $('#docdate').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });


        $('#etd').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'DD-MM-YYYY' },
            cancelLabel: 'Clear',
            parentEl: '#modalUpdatePO'      // 🔹 penting: supaya kalender tidak "ketutup" modal
        });

// handler apply
        $('#etd').on('apply.daterangepicker', function(ev, picker) {

            const dateStr = picker.startDate.format('DD-MM-YYYY');

            // 🔹 SET VALUE (ini yang HILANG sebelumnya)
            $(this).val(dateStr);

        });

        $('#etd').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });;


        $('#senddate').daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            locale: { format: 'DD-MM-YYYY' },
            cancelLabel: 'Clear'
        });

        // handler apply/cancel
        $('#senddate').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY'));
            // jika butuh validasi bootstrapValidator:
            // $('#formInputTransfers').bootstrapValidator('updateStatus', 'senddate', 'NOT_VALIDATED').bootstrapValidator('validateField', 'senddate');
        });
        $('#senddate').on('cancel.daterangepicker', function(ev, picker) {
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

        document.addEventListener('DOMContentLoaded', function() {

            document.addEventListener('keydown', function(e) {

                const activeTag = document.activeElement.tagName;

                if (
                    e.ctrlKey &&
                    e.shiftKey &&
                    e.code === 'KeyE' &&
                    !['INPUT','TEXTAREA','SELECT'].includes(activeTag)
                ) {
                    e.preventDefault();
                    console.log('Shortcut triggered');
                    btnUpdateDetail();
                }

            });

        });

        // kunci header PO kalau detail sudah terisi
        applyPOHeaderLock();

    });

</script>
