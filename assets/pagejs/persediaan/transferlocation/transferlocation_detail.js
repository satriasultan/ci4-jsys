/* DETAIL TRANSFER LOKASI - tabel detail read-only, search + sort server-side */ 
$(function () { 
    var SEL = '#trx_transferlocationdtl'; 
    var $t = $(SEL); 
    if (!$t.length) { return; } 
    if (!$.fn.DataTable) { return; } 
    if ($.fn.DataTable.isDataTable(SEL)) { return; } 
 
    $t.DataTable({ 
        'processing': true, 
        'serverSide': true, 
        'language': languageDatatable(), 
        'paging': false, 
        'lengthChange': true, 
        'searching': true, 
        'ordering': true,
        'info': true, 
        'autoWidth': false, 
        'responsive': false, 
        'bFilter': true, 
        'iDisplayLength': -1, 
        'ajax': { 
            'url': HOST_URL + 'persediaan/trans/list_trx_transfer_location_dtl', 
            'type': 'POST', 
            'data': function (data) { data.docno = $('#docno').val(); }, 
            'dataFilter': function (data) { 
                var json = jQuery.parseJSON(data); 
                json.draw = json.dataTables.draw; 
                json.recordsTotal = json.dataTables.recordsTotal; 
                json.recordsFiltered = json.dataTables.recordsFiltered; 
                json.data = json.dataTables.data; 
                return JSON.stringify(json); 
            }
        }, 
        'columnDefs': [ 
            { 
                'targets': 0, 
                'orderable': false, 
                'searchable': false, 
                'className': 'text-center', 
                'render': function (data, type, row) { return '<input type=checkbox class=row-check value=' + row[0] + '>'; } 
            }, 
            { 'targets': [-1], 'orderable': false } 
        ] 
    }); 

    $t.find('thead').on('change', '#checkAll', function () { 
        $t.find('tbody .row-check').prop('checked', this.checked); 
    }); 
 
    $t.find('tbody').on('change', '.row-check', function () { 
        var total = $('#trx_transferlocationdtl tbody .row-check').length; 
        var checked = $('#trx_transferlocationdtl tbody .row-check:checked').length; 
        $('#checkAll').prop('checked', total === checked); 
    }); 
}); 
