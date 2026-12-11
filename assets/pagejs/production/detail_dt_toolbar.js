/* DETAIL PAGE - SEARCH + SORT (parity dengan halaman ADD). Additive only. */ 
(function ($) { 
    'use strict'; 
 
    var TABLES = ['#tmp_stdcost', '#trx_materialreleasedtl', '#trx_penerimaanbpdtl', '#trx_bpnmdtl', '#trx_bommaterialdtl', '#trx_bomcostdtl', '#trx_bomwipdtl', '#trx_workingorderbommst', '#trx_workingordermaterialdtl', '#trx_workingordercostdtl', '#trx_workingorderwipdtl', '#trx_transferlocationdtl', '#tmptabspktransfersdtl']; 
    var IDS = ':is(#tmp_stdcost,#trx_materialreleasedtl,#trx_penerimaanbpdtl,#trx_bpnmdtl,#trx_bommaterialdtl,#trx_bomcostdtl,#trx_bomwipdtl,#trx_workingorderbommst,#trx_workingordermaterialdtl,#trx_workingordercostdtl,#trx_workingorderwipdtl,#trx_transferlocationdtl,#tmptabspktransfersdtl)'; 
    var MAX_TRY = 40; 
    var DELAY = 150; 
    var DEBOUNCE = 250; 
 
    function injectStyle() { 
        if (document.getElementById('dtx-toolbar-style')) { return; } 
 
        var css = ''; 
        css += '.dtx-grid-toolbar{display:flex;align-items:center;gap:10px;margin-bottom:10px;}'; 
        css += '.dtx-grid-toolbar label{font-size:12.5px;font-weight:600;color:#6b7280;margin:0;}';
        css += '.dtx-grid-toolbar input.form-control{width:220px !important;height:auto !important;font-size:12.5px !important;padding:5px 10px !important;border:1px solid #cfd8e3 !important;border-radius:4px !important;background:#fff !important;color:#1f2937 !important;}';
        css += '.dtx-grid-toolbar input.form-control:focus{border-color:#1e3a5f !important;box-shadow:0 0 0 3px rgba(30,58,95,.12) !important;outline:none !important;}';
        var DQ = String.fromCharCode(34);
        css += IDS + ' thead th{cursor:pointer;user-select:none;}';
        css += IDS + ' thead th.sorting,' + IDS + ' thead th.sorting_asc,' + IDS + ' thead th.sorting_desc{background-image:none !important;}';
        css += IDS + ' thead th.sorting::after,' + IDS + ' thead th.sorting_asc::after,' + IDS + ' thead th.sorting_desc::after{content:' + DQ + ' \\25B2\\25BC' + DQ + ';font-size:9px;opacity:.45;margin-left:3px;}';
        css += IDS + ' thead th.sorting_asc::after{content:' + DQ + ' \\25B2' + DQ + ';opacity:1;}';
        css += IDS + ' thead th.sorting_desc::after{content:' + DQ + ' \\25BC' + DQ + ';opacity:1;}';
 
        $('<style id="dtx-toolbar-style"></style>').text(css).appendTo(document.head ? document.head : document.body); 
    } 
 
    function hideDefaultSearch($t, sel) { 
        var id = sel.replace('#', ''); 
 
        $t.closest('.dt-container, .dataTables_wrapper').find('.dt-search, .dataTables_filter').hide(); 
        $('#' + id + '_filter').hide(); 
        $('#' + id + '_wrapper .dt-search, #' + id + '_wrapper .dataTables_filter').hide(); 
    } 

    function attach(sel, attempt) { 
        var $t = $(sel).first(); 
 
        if (!$t.length) { return; } 
        if ($t.data('dtxReady')) { return; } 
        if (!attempt) { attempt = 0; } 
 
        var api = null; 
 
        if ($.fn.DataTable) { if ($.fn.DataTable.isDataTable(sel)) { api = $t.DataTable(); } } 
 
        if (!api) { 
            if (attempt >= MAX_TRY) { return; } 
            window.setTimeout(function () { attach(sel, attempt + 1); }, DELAY); 
            return; 
        } 
 
        injectStyle(); 
        hideDefaultSearch($t, sel); 

        var $anchor = $t.closest('.table-responsive, .bom-detail-scroll'); 
        if (!$anchor.length) { $anchor = $t; } 
 
        var inputId = sel.replace('#', '') + '_dtxSearch'; 
        var $bar = $('<div class="dtx-grid-toolbar"><label for="' + inputId + '">Search:</label><input type="text" id="' + inputId + '" class="form-control form-control-sm" placeholder="Cari..." autocomplete="off"></div>'); 
        $bar.insertBefore($anchor); 
 
        var timer = null; 
 
        $bar.find('input').on('input', function () {
            var val = this.value; 
 
            window.clearTimeout(timer); 
            timer = window.setTimeout(function () { api.search(val).draw(); }, DEBOUNCE); 
        }); 
 
        $t.data('dtxReady', true); 
    } 
 
    $(function () { 
        if ($('[id$="GridBody"]').length !== 0) { return; } 
 
        $.each(TABLES, function (i, sel) { attach(sel, 0); }); 
    }); 
})(jQuery); 

