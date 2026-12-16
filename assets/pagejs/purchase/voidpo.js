/*
 * Created by PhpStorm.
 *  * User: FIKY-PC
 *  * Date: 12/2/20, 2:32 PM
 *  * Last Modified: 12/2/20, 2:32 PM.
 *  Developed By: Fiky Ashariza Powered By PhpStorm
 *  Copyright© 2020 .All rights reserved.
 *
 */


var save_method; //for save method string
var table;
var initTable;
//"use strict";

function tableVoidPOTrx(){
    // var lg = languageDatatable;
    var initTable = function () {
        var table = $('#tablevoidpoTrx');
        table.DataTable({
            "processing": true, //Feature control the processing indicator.
            "serverSide": true, //Feature control DataTables' server-side processing mode.
            "order": [], //Initial no order.
            "language":  languageDatatable(),
            "paging": true,
            "lengthChange": false,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": false,
            "bFilter":true,
            "lengthMenu": [
                [ 10, 25, 50, -1 ],
                [ '10 rows', '25 rows', '50 rows', 'Show all' ]
            ],
            "dom": 'Bfrtip',
            "buttons": [
                'pageLength','excel'
            ],
            "ajax": {
                "url": HOST_URL + 'purchase/trans/list_voidpo',
                "type": "POST",
                "data": function(data) {
                    data.tglrange = $('#tglrange').val();
                    data.idbarang = $('#idbarang_filter').val();
                    data.namasupplier = $('#namasupplier').val();
                    data.status = $('#status_filter').val(); //A,P,S,ALL
                },
                "dataFilter": function(data) {
                    var json = jQuery.parseJSON(data);
                    json.draw = json.dataTables.draw;
                    json.recordsTotal = json.dataTables.recordsTotal;
                    json.recordsFiltered = json.dataTables.recordsFiltered;
                    json.data = json.dataTables.data;
                    return JSON.stringify(json); // return JSON string
                }
            },

            //Set column definition initialisation properties.
            "columnDefs": [
                {
                    "targets": [ -1 ], //last column
                    "orderable": false, //set not orderable
                },
            ],

        });

    };


    return initTable();
}

function reload_tableVoidPOTrx()
{
    var table = $('#tablevoidpoTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    reload_tableVoidPOApprvTrx();
    loadPendingCountVoidPO();
    //console.log('HALO HALO BANDUNG');
}

/* ============================================================
 * TAB "Daftar Void PO Belum Approve" (satu halaman dengan list)
 * ============================================================ */
function tableVoidPOApprvTrx(){
    if ($('#tablevoidpoapprvTrx').length === 0) {
        return;
    }

    $('#tablevoidpoapprvTrx').DataTable({
        "processing": true,
        "serverSide": true,
        "order": [],
        "language":  languageDatatable(),
        "paging": true,
        "lengthChange": false,
        "searching": true,
        "ordering": false,
        "info": true,
        "autoWidth": false,
        "responsive": false,
        "bFilter":true,
        "lengthMenu": [
            [ 10, 25, 50, -1 ],
            [ '10 rows', '25 rows', '50 rows', 'Show all' ]
        ],
        "dom": 'Bfrtip',
        "buttons": [
            'pageLength','excel'
        ],
        "ajax": {
            "url": HOST_URL + 'purchase/trans/list_voidpo_apprv',
            "type": "POST",
            "data": function(data) {
                data.tglrange = $('#tglrange').val();
                data.idbarang = $('#idbarang_filter').val();
                data.namasupplier = $('#namasupplier').val();
                data.status = $('#status_filter').val();
            },
            "dataFilter": function(data) {
                var json = jQuery.parseJSON(data);
                json.draw = json.dataTables.draw;
                json.recordsTotal = json.dataTables.recordsTotal;
                json.recordsFiltered = json.dataTables.recordsFiltered;
                json.data = json.dataTables.data;
                return JSON.stringify(json); // return JSON string
            }
        },
        "columnDefs": [
            {
                "targets": [ 0, 1, 2, -1 ],
                "orderable": false,
            },
        ],
    });
}

function reload_tableVoidPOApprvTrx()
{
    if ($('#tablevoidpoapprvTrx').length === 0) {
        return;
    }

    if ($.fn.DataTable.isDataTable('#tablevoidpoapprvTrx')) {
        $('#tablevoidpoapprvTrx').DataTable().ajax.reload(null, false);
    }
}

/* ===== BADGE + BULK APPROVE (pola sama dengan PO) ===== */
function loadPendingCountVoidPO()
{
    if ($('#pending-count').length === 0) { return; }

    $.ajax({
        url: HOST_URL + 'purchase/trans/count_voidpo_apprv',
        type: 'POST',
        dataType: 'json',
        success: function (res) {
            var total = (res && res.count !== undefined) ? res.count : 0;
            $('#pending-count').text(total || 0);
        }
    });
}

var VOIDPO_SEL = '#tablevoidpoapprvTrx .row-approve';

function voidpoApprvSelected() {
    var docnos = [];

    jQuery(VOIDPO_SEL + ':checked').each(function () {
        docnos.push(jQuery(this).val());
    });

    return docnos;
}

function voidpoApprvCounter() {
    var n = jQuery(VOIDPO_SEL + ':checked').length;
    jQuery('#count-selected-voidpo').text(n);
    jQuery('#btn-approve-selected-voidpo').prop('disabled', n === 0);
}

function voidpoApprvSyncHeader() {
    var $rows   = jQuery(VOIDPO_SEL);
    var total   = $rows.length;
    var checked = $rows.filter(':checked').length;

    jQuery('#check-all-voidpo')
        .prop('checked', total > 0 && checked === total)
        .prop('indeterminate', checked > 0 && checked < total);
}

jQuery(document).on('change', VOIDPO_SEL, function () { voidpoApprvCounter(); voidpoApprvSyncHeader(); });
jQuery(document).on('change', '#check-all-voidpo', function () {
    jQuery(VOIDPO_SEL).prop('checked', jQuery(this).prop('checked'));
    voidpoApprvCounter();
    voidpoApprvSyncHeader();
});
jQuery(document).on('draw.dt', function (e, s) {
    if (s && s.nTable && s.nTable.id === 'tablevoidpoapprvTrx') {
        jQuery('#check-all-voidpo').prop('checked', false).prop('indeterminate', false);
        voidpoApprvCounter();
    }
});

jQuery(document).on('click', '#btn-approve-selected-voidpo', function () {
    if (typeof guardPeriodeTutup === 'function' && !guardPeriodeTutup()) { return; }

    var docnos = voidpoApprvSelected();
    if (!docnos.length) { return; }

    Swal.fire({
        title: 'Approve ' + docnos.length + ' dokumen Void PO?',
        text: 'Status dokumen terpilih akan diubah menjadi APPROVED dan komitmen PP dirilis.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, approve',
        cancelButtonText: 'Batal'
    }).then(function (r) {
        if (!r.isConfirmed) { return; }

        var btn = jQuery('#btn-approve-selected-voidpo');
        btn.prop('disabled', true);

        jQuery.ajax({
            url: HOST_URL + '/purchase/trans/approveMultiVoidPO',
            type: 'POST',
            data: { docnos: docnos },
            dataType: 'json',
            success: function (res) {
                btn.prop('disabled', false);

                if (!res || !res.success) {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Terjadi kesalahan', 'error');
                    voidpoApprvCounter();
                    return;
                }

                var lines = [res.count_approved + ' dokumen berhasil di-approve.'];

                (res.failed || []).forEach(function (f) {
                    lines.push('GAGAL: ' + f.message);
                });

                Swal.fire({
                    icon: res.count_failed === 0 ? 'success' : 'warning',
                    title: res.count_failed === 0 ? 'Berhasil' : 'Sebagian berhasil',
                    text: lines.join(' ; ')
                }).then(function () {
                    reload_tableVoidPOTrx();
                    jQuery('#check-all-voidpo').prop('checked', false);
                    voidpoApprvCounter();
                    loadPendingCountVoidPO();
                });
            },
            error: function () {
                btn.prop('disabled', false);
                voidpoApprvCounter();
                Swal.fire('Error', 'Tidak dapat terhubung ke server', 'error');
            }
        });
    });
});

/* rapikan lebar kolom + reload saat tab "Belum Approve" dibuka */
$(function () {
    var $pendingTab = $('#voidpo-pending-tab');

    if (!$pendingTab.length) { return; }

    $pendingTab.on('shown.bs.tab', function () {
        if ($.fn.DataTable.isDataTable('#tablevoidpoapprvTrx')) {
            $('#tablevoidpoapprvTrx').DataTable().columns.adjust();
            $('#tablevoidpoapprvTrx').DataTable().ajax.reload(null, false);
        }

        loadPendingCountVoidPO();
    });
});

/* buka tab Belum Approve bila URL memakai ?tab=pending (dari lonceng notifikasi) */
jQuery(function () {
    try {
        var p = new URLSearchParams(window.location.search).get('tab');

        if (p === 'pending') {
            var el = document.getElementById('voidpo-pending-tab');

            if (el) { el.click(); }
        }
    } catch (e) { }
});

$('#btn-filter-tx').click(function(){ //button filter event click
    var table = $('#tablevoidpoTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});
$('#btn-reset-tx').click(function(){ //button reset event click
    $('#form-filter')[0].reset();
    var table = $('#tablevoidpoTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});

let skipRoleChange = false;



//EDIT ITEM
function documentReadable(){
    // $("#loadMe").modal({
    //     backdrop: "static", //remove ability to close modal with click
    //     keyboard: false, //remove option to close with keyboard
    //     show: false //Display loader!
    // });
    var docno = $('[name="docno"]').val()

    $.ajax({
        type: 'GET',
        url: HOST_URL + 'purchase/trans/showing_voidpotemp',
        data: { docno: docno },
        dataType: 'json',
        dataFilter: function(data) {
            var json = jQuery.parseJSON(data);
            json.status = json.dataTables.status;
            json.total_count = json.dataTables.total_count;
            json.items = json.dataTables.items;
            json.incomplete_results = json.dataTables.incomplete_results;

            $('[name="docno"]').val(json.dataTables.items[0].docno).prop('readonly', true);
            var docnoData = json.dataTables.items[0].docno.trim();
            let prefixParts = docnoData.split('/'); // ["JTS", "PH", "25", "08"]
            $('[name="prefix"]').val(prefixParts[0]).prop('readonly', true);
            $('[name="infix"]').val(prefixParts[1]).prop('readonly', true);
            $('[name="suffix"]').val(prefixParts[2]).prop('readonly', true);
            defaultInitialPO = prefixParts[2].substring(0, 2);


            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_supplier_new' + '?var=' + json.dataTables.items[0].kdsupplier,
                dataType: 'json',
                delay: 250,
            }).then(function (datax) {

            // Tambahkan data alamat dan phone ke object
                var supplierData = datax.items[0];
                supplierData.alamat = json.dataTables.items[0].alamatsupplier;
                // supplierData.phone = data.phone;
                
                // create the option dan simpan data lengkap
                var option = new Option(supplierData.nmsupplier, supplierData.kdsupplier, true, true);
                $(option).data('supplier-data', supplierData); // Simpan data lengkap
                defaultInitialSupPO = supplierData.kdsupplier
                $('[name="kdsupplier"]').append(option).trigger('change');
                
                // Set alamat dan phone langsung
                $("#alamatsupplier").val(json.dataTables.items[0].alamatsupplier).prop('readonly', true);
                // $("#phone").val(data.phone).prop('readonly', true);
            });

            //$('[name="idgroup"]').val(json.dataTables.items[0].idgroup);
            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_branchjob' + '?var=' + json.dataTables.items[0].cabang,
                dataType: 'json',
                delay: 250,
            }).then(function (datax) {
                // create the option and append to Select2
                var option = new Option(datax.items[0].nmbranch, datax.items[0].idbranch, true, true);
                $('[name="cabang"]').append(option).trigger('change').prop('disabled',true);

                // manually trigger the `select2:select` event
                $('[name="cabang"]').trigger({
                    type: 'select2:select',
                    params: {
                        data: datax
                    }
                });
            });

            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_tax' + '?var=' + json.dataTables.items[0].idtax,
                dataType: 'json',
                delay: 250,
            }).then(function (datax) {
                // create the option and append to Select2
                var option = new Option(datax.items[0].nmtax, datax.items[0].idtax, true, true);
                $('[name="idtax"]').append(option).trigger('change');

                // manually trigger the `select2:select` event
                $('[name="idtax"]').trigger({
                    type: 'select2:select',
                    params: {
                        data: datax
                    }
                });
            });

            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_currency' + '?var=' + json.dataTables.items[0].currcode,
                dataType: 'json',
                delay: 250,
            }).then(function (datax) {
                // create the option and append to Select2
                var currencyData = datax.items[0];
                currencyData.kurs = json.dataTables.items[0].kurs;
                // currencyData.phone = data.phone;
                
                // create the option dan simpan data lengkap
                var option = new Option(currencyData.currname, currencyData.currcode, true, true);
                $(option).data('currency-data', currencyData); // Simpan data lengkap
                
                $('[name="currcode"]').append(option).trigger('change');
                
                // Set alamat dan phone langsung
                setJtsValue('[name="kurs"]', convertToDbNumber(json.dataTables.items[0].kurs));
                $('[name="kurs"]').prop('readonly', true);
                // $("#phone").val(data.phone).prop('readonly', true);
            });
            skipRoleChange = true;
            $('[name="docdate"]').val(moment(json.dataTables.items[0].docdate).format('DD-MM-YYYY'));
            // $('[name="senddate"]').val(json.dataTables.items[0].senddate);
            setJtsValue('[name="jthtempo"]', convertToDbNumber(json.dataTables.items[0].jthtempo));
            setJtsValue('[name="kurs"]', convertToDbNumber(json.dataTables.items[0].kurs));
            $('[name="isinclusive"]').prop(
                'checked',
                $.trim((json.dataTables.items[0].isinclusive || '')).toUpperCase() === 'YES'
            );
            // $('[name="jthtempo"]').val(json.dataTables.items[0].jthtempo);
            $('[name="alamatsupplier"]').val(json.dataTables.items[0].alamatsupplier);
            // $('[name="alamatkirim"]').val(json.dataTables.items[0].alamatkirim);
            // $('[name="isinclusive"]').val(json.dataTables.items[0].isinclusive);
            $('[name="keterangan"]').val(json.dataTables.items[0].keterangan);
            $('[name="syarat"]').val(json.dataTables.items[0].syarat);

            setJtsValue('[name="dpp"]', convertToDbNumber(json.dataTables.items[0].dpp));
            setJtsValue('[name="jumlahpajak"]', convertToDbNumber(json.dataTables.items[0].jumlahpajak));
            setJtsValue('[name="total"]', convertToDbNumber(json.dataTables.items[0].total));
            // $('[name="estpakai"]').val(json.dataTables.items[0].estpakai);
            

            // $('[name="keterangan"]').val(json.dataTables.items[0].keterangan);
            //$('[name="chold"]').val(json.dataTables.items[0].chold.trim()).trigger('change');

            //$('[name="idbarang"]').prop('readonly', true);
            $("#loadMe").modal("hide");

        },
        complete: function(){
            $("#loadMe").modal("hide");
        },
        error: function (jqXHR, textStatus, errorThrown)
        {
            console.log("Failed To Loading Data");
            $("#loadMe").modal("hide");
        }
    });

    $("#loadMe").modal("hide");
}
/* FOR INPUT FUNCTION */



function setToApproved(docno) {
    if (!guardPeriodeTutup()) return;
    Swal.fire({
        title: 'Set Void PO menjadi Approve?',
        text: "Status dokumen akan diubah menjadi Approve",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, ubah'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: HOST_URL + '/purchase/trans/updateStatusVoidPO',
                type: 'POST',
                data: { docno: docno, status: 'A' },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Status berhasil diubah menjadi Approve'
                        }).then(() => {
                            reload_tableVoidPOTrx()
                        });
                    } else {
                        Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Tidak dapat terhubung ke server', 'error');
                }
            });
        }
    });
}

function setToDisapproved(docno) {
    if (!guardPeriodeTutup()) return;
    Swal.fire({
        title: 'Set Void PO menjadi Disapprove?',
        text: "Status dokumen akan diubah menjadi Disapprove",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, ubah'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: HOST_URL + '/purchase/trans/updateStatusVoidPO',
                type: 'POST',
                data: { docno: docno, status: 'F' },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Status berhasil diubah menjadi Disapprove'
                        }).then(() => {
                            reload_tableVoidPOTrx()
                        });
                    } else {
                        Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Tidak dapat terhubung ke server', 'error');
                }
            });
        }
    });
}


var defaultInitialPO = '';
var defaultInitialSupPO = '';
$("#docnopo").select2({
    placeholder: "Choose Your PO",
    dropdownParent: $('#modalDetailVoidPO .modal-body'),
    allowClear: true,
    width:'100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_po',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialPO,
                _paramglobalsup_: defaultInitialSupPO,
                _parameterx_: defaultInitialPO,
                term: params.term,
            };
        },
        processResults: function (data, params) {
            // var searchTerm = $("#idbarang").data("select2").$dropdown.find("input").val();
            // if (data.items.length === 1 && data.items[0].text === searchTerm) {
            //     var option = new Option(data.items[0].nmbarang, data.items[0].idbarang, true, true);
            //     $('#idbarang').append(option).trigger('change').select2("close");
            //     // manually trigger the `select2:select` event
            //     $('#idbarang').trigger({
            //         type: 'select2:select',
            //         params: {
            //             data: data
            //         }
            //     });
            // }
            params.page = params.page || 1;
            return {
                results: data.items,
                pagination: {
                    more: (params.page * 30) < data.total_count
                }
            };
        },

        cache: false
    },
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatPO, // omitted for brevity, see the source of this page
    templateSelection: formatPOSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    var data = e.params.data;
    // $('[name="nmbarang"]').val(data.nmbarang.trim()).prop("readonly", true);
    // $('[name="unit"]').val(data.unit.trim()).prop("readonly", true);
    // $("#batch").val(null).trigger('change');
});

/* Format Group */
function formatPO(repo) {

    if (repo.loading) return repo.text;

    var markup =
        "<div class='select2-result-repository__description'>" +
        repo.docno +
        " <i class='fa fa-circle-o'></i> " +
        repo.keterangan +
        "</div>";

    return markup;
}
function formatPOSelection(repo) {

    if (!repo.id) {
        return repo.text || '';
    }

    return (
        repo.docno +
        ' - ' +
        (repo.keterangan || '')
    );
}


function formatCurrency(repo) {
if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.currcode +"   <i class='fa fa-circle'></i>   "+ repo.currname +"   <i class='fa fa-circle'></i>   "+  repo.kurs +"  </div>";
    return markup;
}
function formatCurrencySelection(repo) {
    return repo.currname || repo.text;
}

// ======================= PEMBELIAN ==================================

//var defaultInitialGol = $("#newdept").val();
$("#currcode").select2({
    placeholder: "Ketik/Pilih Currency",
    allowClear: true,
    width: '100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_currency',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: '',
            };
        },
        processResults: function(data, params) {
            // parse the results into the format expected by Select2
            // since we are using custom formatting functions we do not need to
            // alter the remote JSON data, except to indicate that infinite
            // scrolling can be used
            params.page = params.page || 1;

            return {
                results: data.items,
                pagination: {
                    more: (params.page * 30) < data.total_count
                }
            };
        },
        cache: true
    },
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatCurrency, // omitted for brevity, see the source of this page
    templateSelection: formatCurrencySelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    var data = e.params.data;
    setJtsValue('[name="kurs"]', convertToDbNumber(data.kurs));

});




function formatTax(repo) {
if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.idtax +"   <i class='fa fa-circle'></i>   "+ repo.nmtax +"  </div>";
    return markup;
}
function formatTaxSelection(repo) {
    return repo.nmtax || repo.text;
}

// ======================= PEMBELIAN ==================================

//var defaultInitialGol = $("#newdept").val();
$("#idtax").select2({
    placeholder: "Ketik/Pilih Pajak",
    allowClear: true,
    width: '100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_tax',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: '',
            };
        },
        processResults: function(data, params) {
            // parse the results into the format expected by Select2
            // since we are using custom formatting functions we do not need to
            // alter the remote JSON data, except to indicate that infinite
            // scrolling can be used
            params.page = params.page || 1;

            return {
                results: data.items,
                pagination: {
                    more: (params.page * 30) < data.total_count
                }
            };
        },
        cache: true
    },
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatTax, // omitted for brevity, see the source of this page
    templateSelection: formatTaxSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    // var data = e.params.data;

});



function setJtsValue(selector, value) {
    $(selector).val(value);
    _jtsseparator($(selector)[0]);
}




$(document).on('input', '.jtsseparator', function () {
    _jtsseparator(this);
});





/* TABLE PO DETAIL */
function tableVoidPODetail(){
    if ($('#vpoGrid').length) {
        return; /* grid inline voidpo_add_grid.js */
    }

        /* Tabel PO Detail */
    var initTable = function () {
        var table = $('#tabvoidpodtl');
        table.DataTable({
            "processing": true, //Feature control the processing indicator.
            "serverSide": true, //Feature control DataTables' server-side processing mode.
            "language":  languageDatatable(),
            "paging": false,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": false,
            "bFilter":true,
            "iDisplayLength": -1,
            "ajax": {
                "url": HOST_URL + 'purchase/trans/list_tmp_voidpo_dtl',
                "type": "POST",
                "data": function(data) {
                    //data.searchfilter = $('#searchitem').val()+'';
                    //data.idbarang = $('#idbarang').val()+'';
                    //data.idposition = $('#idposition').val()+'';
                },
                "dataFilter": function(data) {
                    var json = jQuery.parseJSON(data);
                    json.draw = json.dataTables.draw;
                    json.recordsTotal = json.dataTables.recordsTotal;
                    json.recordsFiltered = json.dataTables.recordsFiltered;
                    json.data = json.dataTables.data;
                    return JSON.stringify(json); // return JSON string
                }
            },
            //Set column definition initialisation properties.
            "columnDefs": [
                {
                    "targets": 0,
                    "orderable": false,
                    "searchable": false,
                    "className": "text-center",
                    "render": function (data, type, row) {
                        // row[1] = kolom ID (ID Tax)
                        return '<input type="checkbox" class="row-check" value="' + row[0] + '">';
                    }
                },
                {
                    "targets": [ -1 ],
                    "orderable": false
                }
            ]
        });

        $('#tabvoidpodtl tbody').on('click', 'tr', function(e) {
            // Cegah jika yang diklik adalah checkbox itu sendiri (untuk menghindari double trigger)
            if ($(e.target).is('input[type="checkbox"]')) {
                return;
            }
            
            // Cari checkbox di dalam baris ini
            var checkbox = $(this).find('input[type="checkbox"].row-check');
            
            // Toggle status checkbox
            checkbox.prop('checked', !checkbox.prop('checked'));
            
            // Trigger event change jika diperlukan
            checkbox.trigger('change');
        });
    }

    return initTable();

}


function reload_table_voidpo_dtl()
{
    var table = $('#tabvoidpodtl');
    table.DataTable().ajax.reload(); //reload datatable ajax
}



// CHECK ALL
$('#tabvoidpodtl thead').on('change', '#checkAll', function () {
    const checked = this.checked;

    $('#tabvoidpodtl tbody .row-check').prop('checked', checked);
});

// JIKA SALAH SATU ROW UNCHECK → CHECKALL MATI
$('#tabvoidpodtl tbody').on('change', '.row-check', function () {
    const total = $('#tabvoidpodtl tbody .row-check').length;
    const checked = $('#tabvoidpodtl tbody .row-check:checked').length;

    $('#checkAll').prop('checked', total === checked);
});

$('#tabvoidpodtl').on('draw.dt', function () {
    $('#checkAll').prop('checked', false);
});
function getSelectedVoidPODetail(){
    return $('#tabvoidpodtl tbody .row-check:checked')
        .map(function () {
            return $(this).val();
        }).get();
}

function getCheckedDetailIds(){
    let ids = [];
    $('.row-check:checked').each(function(){
        ids.push($(this).val());
    });
    return ids;
}



function setSelect2Ajax(selector, value, text) {
    if (!value) return;

    let option = new Option(text || value, value, true, true);
    $(selector).append(option).trigger('change');
}

let currentEditId = null;
function btnUpdateDetail(){
    if ($('#vpoGrid').length) {
        return; /* grid inline */
    }

    const ids = getCheckedDetailIds();
    console.log('IDS:', ids);

    if(ids.length === 0){
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Pilih satu data yang akan diupdate'
        });
        return;
    }

    if(ids.length > 1){
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Update hanya boleh satu data'
        });
        return;
    }

    const id = ids[0];

    $.ajax({
        url: HOST_URL + 'purchase/trans/get_voidpo_detail',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res){
            if(res.status){

                $('#idurut').val(res.data.idurut);
                $('#uniqueid').val(res.data.uniqueid);
                // $('#descriptionpp').val(res.data.descriptionpp);
                // $('#descriptionpo').val(res.data.descriptionpo);
                $('#docno').val(res.data.docno);
                $('#docnopomodal').val(res.data.docnopo);
                $('#idbarang').val(res.data.idbarang);
                $('#nmbarang').val(res.data.nmbarang);
                $('#unit').val(res.data.unit);
                setJtsValue('[name="qty"]', convertToDbNumber(res.data.qty));
                // setJtsValue('[name="qtybonus"]', convertToDbNumber(res.data.qtybonus));
                setJtsValue('[name="harga"]', convertToDbNumber(res.data.harga));
                // setJtsValue('[name="multidisc"]', convertToDbNumber(res.data.multidisc));
                setJtsValue('[name="nilai"]', convertToDbNumber(res.data.nilai));


                currentEditId = res.data.idurut;
                // $('#qty').val(res.data.qty);
                // $('#qtybonus').val(res.data.qtybonus);
                // $('#harga').val(res.data.harga);
                // $('#multidisc').val(res.data.multidisc);
                // setSelect2Ajax('#idbarang', res.data.idbarang, res.data.idbarang);
                // setSelect2Ajax('#docnopp', res.data.docnopp, res.data.keterangan);

                $('#modalUpdateVoidPOLabel').text('Update Void PO Detail');
                $('#modalUpdateVoidPO').modal('show');

            }else{
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: res.message || 'Data tidak ditemukan'
                });
            }
        }
    });
}

// Reset currentEditId ketika modal ditutup
$('#modalUpdateVoidPO').on('hidden.bs.modal', function () {
    currentEditId = null;
});

$(document).on('input', '.form-control', function () {
    // Jika sedang dalam mode edit, gunakan currentEditId
    if (currentEditId) {
        // Baca nilai qty, harga, dan multidisc
        let qty = parseFloat($('#qty').val().replace(/,/g, '')) || 0;
        let harga = parseFloat($('#harga').val().replace(/,/g, '')) || 0;
        // let multidisc = parseFloat($('#multidisc').val().replace(/,/g, '')) || 0;
        
        // Hitung nilai awal (qty * harga)
        let nilaiAwal = qty * harga;
        
        // Hitung diskon
        // let diskon = (nilaiAwal * multidisc) / 100;
        
        // Hitung nilai akhir setelah diskon
        let nilaiAkhir = nilaiAwal;
        
        // Format ke en-US: separator ribuan = koma, desimal = titik
        $('#nilai').val(nilaiAkhir.toLocaleString('en-US', {
            minimumFractionDigits: 2, 
            maximumFractionDigits: 2
        }));
    }
});

function btnDeleteDetail(){
    if ($('#vpoGrid').length) {
        return; /* grid inline */
    }

    const ids = getCheckedDetailIds();

    if(ids.length === 0){
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Pilih data yang akan dihapus'
        });
        return;
    }

    Swal.fire({
        title: 'Konfirmasi',
        text: 'Yakin hapus ' + ids.length + ' data terpilih?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {

        if(!result.isConfirmed) return;

        $.ajax({
            url: HOST_URL + 'purchase/trans/delete_voidpo_detail',
            type: 'POST',
            data: { ids: ids },
            dataType: 'json',
            success: function(res){
                if(res.status){

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: 'Data berhasil dihapus',
                        timer: 1500,
                        showConfirmButton: false
                    });

                    $('#tabvoidpodtl').DataTable().ajax.reload(null,false);
                    documentReadable()

                }else{
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: res.message || 'Gagal hapus data'
                    });
                }
            }
        });

    });
}


$('#checkAllDetail').on('change', function(){
    $('.row-check').prop('checked', this.checked);
});

// auto uncheck checkAll jika salah satu dilepas
$(document).on('change','.row-check', function(){
    if(!this.checked){
        $('#checkAllDetail').prop('checked', false);
    }
});

$('#formPOMasters').bootstrapValidator({
    message: 'This value is not valid',
    feedbackIcons: {
        valid: 'fa fa-check',
        invalid: 'fa fa-close',
        validating: 'fa fa-repeat'
    },
    fields: {
        iddept: {
            validators: {
                notEmpty: {
                    message: 'The field can not be empty'
                },
            }
        },
        docdate: {
            validators: {
                notEmpty: {
                    message: 'The field can not be empty'
                },
            }
        },
        estdate: {
            validators: {
                notEmpty: {
                    message: 'The field can not be empty'
                },
            }
        },
        // njurnal: {
        //     validators: {
        //         notEmpty: {
        //             message: 'The field can not be empty'
        //         },
        //     }
        // },
        fjurnal: {
            validators: {
                notEmpty: {
                    message: 'The field can not be empty'
                },
            }
        },

    },
    excluded: [':disabled']
});
$('#formVoidPOdetail').bootstrapValidator({
    message: 'This value is not valid',
    feedbackIcons: {
        valid: 'fa fa-check',
        invalid: 'fa fa-close',
        validating: 'fa fa-repeat'
    },
    fields: {
        onhand: {
            validators: {
                notEmpty: {
                    message: 'The field can not be empty'
                },
            }
        },
        descriptionm: {
            validators: {
                notEmpty: {
                    message: 'The field can not be empty'
                },
            }
        },

    },
    excluded: [':disabled']
});


function saveVoidPODetail() {
    if ($('#vpoGrid').length) {
        return; /* grid inline */
    }


    Swal.fire({
        title: 'Konfirmasi',
        text: 'Simpan data Void PO Detail?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Simpan',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {

        if (!result.isConfirmed) return;

        let formData = new FormData(document.getElementById('formVoidPODetail'));
        formData.append('docdate', $('#docdate').val());
        formData.append('cabang', $('#cabang').val());
        // formData.append('senddate', $('#senddate').val());
        formData.append('jthtempo', convertToDbNumber($('#jthtempo').val()));
        formData.append('kdsupplier', $('#kdsupplier').val());
        formData.append('isinclusive', $('#isinclusive').is(':checked') ? 'YES' : 'NO');
        formData.append('alamatsupplier', $('#alamatsupplier').val());
        formData.append('idtax', $('#idtax').val());
        formData.append('currcode', $('#currcode').val());
        formData.append('kurs', convertToDbNumber($('#kurs').val()));
        // formData.append('alamatkirim', $('#alamatkirim').val());
        formData.append('keterangan', $('#keterangan').val());
        // formData.append('estpakai', $('#estpakai').val());

        // docno gabungan (lebih aman pakai hidden header)
        formData.set('docno', $('#prefix').val() + '/' + $('#infix').val() + '/' + $('#suffix').val());
        // convert qty ke numeric DB
        let qty = $('#qty').val();
        // let qtybonus = $('#qtybonus').val();
        let harga = $('#harga').val();
        // let multidisc = $('#multidisc').val();
        let nilai = $('#nilai').val();
        formData.set('qty', convertToDbNumber(qty));
        // formData.set('qtybonus', convertToDbNumber(qtybonus));
        formData.set('harga', convertToDbNumber(harga));
        // formData.set('multidisc', convertToDbNumber(multidisc));
        formData.set('nilai', convertToDbNumber(nilai));
        // formData.set('nilai', convertToDbNumber(nilai));
        // formData.set('descriptionpo', $('#descriptionpo').val());
        formData.set('uniqueid', $('#uniqueid').val());
        formData.set('docnopo', $('#docnopo').val());

        let docnopo = $('#docnopo').val();

        // fallback kalau di modal update
        if (!docnopo) {
            docnopo = $('#docnopomodal').val();
        }

        formData.set('docnopo', docnopo);

        
        // formData.set('descriptionpo', convertToDbNumber(qty));

        $.ajax({
            url: HOST_URL + 'purchase/trans/saveVoidPODetail',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,

            success: function (res) {

                if (!res.success) {

                    Swal.fire({
                        icon: 'warning',
                        title: 'Gagal',
                        text: res.message
                    });

                    return;
                }

                // ==============================
                // SUCCESS
                // ==============================

                // Jika tidak ada item baru (semua sudah ada)
                let iconType = 'success';
                let titleText = 'Berhasil';

                if (res.message && res.message.toLowerCase().includes('sudah ada')) {
                    iconType = 'info';
                    titleText = 'Tidak Ada Perubahan';
                }

                Swal.fire({
                    icon: iconType,
                    title: titleText,
                    text: res.message,
                    timer: 2000,
                    showConfirmButton: false
                });

                // Jika header baru dibuat → reload
                if (res.reload === true) {
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                    return;
                }

                // Jika hanya tambah detail
                $('#modalDetailVoidPO').modal('hide');
                $('#modalUpdateVoidPO').modal('hide');
                $('#formVoidPOUpdate')[0].reset();
                reload_table_voidpo_dtl();
                documentReadable()
                $('#formVoidPODetail')[0].reset();
            },

            error: function (xhr) {

                console.error(xhr.responseText);

                Swal.fire({
                    icon: 'error',
                    title: 'Server Error',
                    text: 'Terjadi kesalahan pada server (500)'
                });
            }
        });


    });
}

function btnInputDetail() {
    if ($('#vpoGrid').length) {
        return; /* grid inline */
    }


    let cabang = $('#cabang').val();
    let kdsupplier = $('#kdsupplier').val();


    if (!cabang || cabang.trim() === '') {
        alert('Cabang harus dipilih terlebih dahulu');
        $('#cabang').focus();
        return; // stop proses
    }

    
     if (!kdsupplier || kdsupplier.trim() === '') {
        alert('Supplier harus dipilih terlebih dahulu');
        $('#kdsupplier').focus();
        return; // stop proses
    }

    $('#formVoidPODetail')[0].reset();

    
    // 🔹 Clear select2
    $('#docnopo').val(null).trigger('change');

    // Jika ada select2 lain, lakukan hal sama
    // $('#selectlain').val(null).trigger('change');

    $('#idurut').val(''); // pastikan id kosong (mode insert)

    $('#modalDetailVoidPOLabel').text('Tambah Item Detail');
    $('#modalDetailVoidPO').modal('show');
}




function formatSupplier(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.kdsupplier +"   <i class='fa fa-circle'></i>   "+ repo.nmsupplier + " </div>";
    return markup;
}
function formatSupplierSelection(repo) {
    return repo.nmsupplier || repo.text;
}

// ======================= PEMBELIAN ==================================

//var defaultInitialGol = $("#newdept").val();
$("#kdsupplier").select2({
    placeholder: "Ketik/Pilih Supplier",
    allowClear: true,
    width: '100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_supplier_new',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: '',
            };
        },
        processResults: function(data, params) {
            // parse the results into the format expected by Select2
            // since we are using custom formatting functions we do not need to
            // alter the remote JSON data, except to indicate that infinite
            // scrolling can be used
            params.page = params.page || 1;

            return {
                results: data.items,
                pagination: {
                    more: (params.page * 30) < data.total_count
                }
            };
        },
        cache: true
    },
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatSupplier, // omitted for brevity, see the source of this page
    templateSelection: formatSupplierSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    if (e.params && e.params.data) {
        var selectedData = e.params.data;
        
        $("#alamatsupplier").val(selectedData.alamat || '').prop('disabled', true);
        $("#jthtempo").val(selectedData.jthtempo || '')
        defaultInitialSupPO = selectedData.kdsupplier
        // $("#phone").val(selectedData.phone || '').prop('disabled', true);
    }
});


let currentKodeSuffix = '';

$('#cabang').on('change', function () {
    if (skipRoleChange) return;

    let idbranch = $(this).val();
    if (!idbranch) return;

    $.ajax({
        url: HOST_URL + '/purchase/trans/getBranchInfoVoidPO',
        method: 'GET',
        data: { idbranch: idbranch },
        dataType: 'json',

        success: function (res) {
            // =====================================================
            // VALIDASI RESPONSE
            // =====================================================
            if (!res.success) {
                Swal.fire('Error', res.message, 'warning');
                return;
            }

            // =====================================================
            // DATA BRANCH
            // =====================================================
            currentKodeSuffix = res.kode_suffix;
            $('#infix').val(res.infix);
            var prefix = res.prefix;
            $('#prefix').val(prefix);
            loadNextSuffixVoidPO()
            defaultInitialPO = currentKodeSuffix;

            // =====================================================
            // DATE RANGE BERDASARKAN INFIX
            // =====================================================
            var infix = (res.infix || '').toString();

            if (infix.length === 4) {
                $('#docdate').prop('disabled', false);
                var yy = infix.substring(0, 2);
                var mm = infix.substring(2, 4);
                var year = 2000 + parseInt(yy, 10);
                var month = parseInt(mm, 10) - 1;

                // Default: logindate dari server, fallback ke hari ini
                var logindate = res.logindate ? moment(res.logindate, 'DD-MM-YYYY') : moment();

                var startDate = moment([year, month, 1]);
                var endDate = moment(startDate).endOf('month');

                // Kalau logindate di luar range, pakai startDate
                var selectedDate = logindate.isBetween(startDate, endDate, 'day', '[]')
                    ? logindate
                    : startDate;

                var $el = $('#docdate');
                var drp = $el.data('daterangepicker');

                if (drp) {
                    drp.minDate = startDate;
                    drp.maxDate = endDate;
                    drp.setStartDate(selectedDate);
                    drp.setEndDate(selectedDate);
                } else {
                    $el.daterangepicker({
                        autoUpdateInput: false,
                        singleDatePicker: true,
                        showDropdowns: true,
                        startDate: selectedDate,
                        minDate: startDate,
                        maxDate: endDate,
                        locale: { format: 'DD-MM-YYYY' },
                        cancelLabel: 'Clear'
                    });
                    $el.on('apply.daterangepicker', function (ev, picker) {
                        $(this).val(picker.startDate.format('DD-MM-YYYY'));
                        $(this).trigger('change');
                    });
                    $el.on('cancel.daterangepicker', function (ev, picker) {
                        $(this).val('');
                        $(this).trigger('change');
                    });
                }

                $el.val(selectedDate.format('DD-MM-YYYY'));
            }

            // =====================================================
            // GENERATE DOCNO VOID PO
            // =====================================================
            $('#docno').val(
                    prefix + '/' + res.infix + '/' + currentKodeSuffix + '0001'
                );

            // Ambil docdate dari field
            var docdate = $('#docdate').val() || '';
            
            // Load Currency dengan docdate
            if (res.currcode) {
                // Kosongkan Select2 terlebih dahulu
                $('[name="currcode"]').empty().trigger('change');
                
                // Panggil API dengan docdate
                var url = HOST_URL + 'api/globalmodule/list_currency' + '?var=' + res.currcode;
                if (docdate) {
                    url += '&docdate=' + encodeURIComponent(docdate);
                }
                
                $.ajax({
                    type: 'GET',
                    url: url,
                    dataType: 'json',
                    delay: 250,
                }).then(function (datax) {
                    if (datax.items && datax.items.length > 0) {
                        // create the option and append to Select2
                        var currencyData = datax.items[0];
                        
                        
                        // create the option dan simpan data lengkap
                        var option = new Option(currencyData.currname, currencyData.currcode, true, true);
                        $(option).data('currency-data', currencyData); // Simpan data lengkap
                        
                        $('[name="currcode"]').append(option).trigger('change');
                        
                        // Set kurs
                        setJtsValue('[name="kurs"]', convertToDbNumber(currencyData.kurs || 1));
                        $('[name="kurs"]').prop('readonly', false);
                    }
                }).fail(function() {
                    console.error('Failed to load currency data');
                });
            }

            // Load Tax
            if (res.idtax) {
                // Kosongkan Select2 terlebih dahulu
                $('[name="idtax"]').empty().trigger('change');
                
                $.ajax({
                    type: 'GET',
                    url: HOST_URL + 'api/globalmodule/list_tax' + '?var=' + res.idtax,
                    dataType: 'json',
                    delay: 250,
                }).then(function (datax) {
                    if (datax.items && datax.items.length > 0) {
                        // create the option and append to Select2
                        var option = new Option(datax.items[0].nmtax, datax.items[0].idtax, true, true);
                        $('[name="idtax"]').append(option).trigger('change');

                        // manually trigger the `select2:select` event
                        $('[name="idtax"]').trigger({
                            type: 'select2:select',
                            params: {
                                data: datax
                            }
                        });
                    }
                }).fail(function() {
                    console.error('Failed to load tax data');
                });
            }
        },

        // =====================================================
        // AJAX ERROR
        // =====================================================
        error: function (xhr) {
            console.error(xhr.responseText);
            Swal.fire('Error', 'Gagal mengambil informasi cabang', 'error');
        }
    });
});


function loadNextSuffixVoidPO() {
    
    let prefix = $.trim($('#prefix').val()).toUpperCase();
    let infix = $.trim($('#infix').val());

    if (!prefix || !infix || !currentKodeSuffix) return;

    $.ajax({
        url: HOST_URL + '/purchase/trans/getNextSuffixVoidPO',
        method: 'GET',
        data: {
            prefix: prefix,
            infix: infix,
            kode_suffix: currentKodeSuffix
        },
        dataType: 'json',
        success: function (res) {
            if (!res.success) {
                Swal.fire('Error', res.message, 'warning');
                return;
            }

            let suffix = $.trim(
                res.suffix || ''
            );

            $('#suffix')
                .val(suffix)
                .trigger('change');
            $('#docno').val(
                prefix + '/' + infix + '/' + res.suffix
            );
        }
    });
};


$('#prefix').on('blur', function () {
    loadNextSuffixVoidPO();
});


function cleanSuffix(value) {
    return String(value || '')
        .trim()
        .toUpperCase()
        .replace(/[^A-Z0-9]/g, '')
        .substring(0, 6);
}


var defaultInitialBranch = '';
$("#cabang").select2({
    placeholder: "Type/ Choose your Branch",
    allowClear: true,
    width: '100%',
    //minimumInputLength: 2, // only start searching when the user has input 3 or more characters
    maximumSelectionLength: 1,
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_branchjob',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialBranch,
                _parameterx_: defaultInitialBranch,
                term: params.term,
            };
        },
        processResults: function (data, params) {
            var searchTerm = $("#cabang").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmbranch, data.items[0].idbranch, true, true);
                $('#cabang').append(option).trigger('change').select2("close");
                // manually trigger the `select2:select` event
                $('#cabang').trigger({
                    type: 'select2:select',
                    params: {
                        data: data
                    }
                });
            }
            params.page = params.page || 1;
            return {
                results: data.items,
                pagination: {
                    more: (params.page * 30) < data.total_count
                }
            };
        },

        cache: false
    },
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatBranch, // omitted for brevity, see the source of this page
    templateSelection: formatBranchSelection // omitted for brevity, see the source of this page
}).on("change", function () {
    console.log('Selecting =>' + $(this).val());
    //var table = $('#tsearchitem');
    //table.DataTable().ajax.reload(); //reload datatable ajax
    ///table.append().search( $(this).val() ).draw();
    //$('#filter').modal('hide');
});
/* Format Group */
function formatBranch(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.idbranch +"   <i class='fa fa-circle-o'></i>   "+ repo.nmbranch +"</div>";
    return markup;
}
function formatBranchSelection(repo) {
    return repo.nmbranch || repo.text;
}

var audio = document.getElementById('chatAudio');
function play(){
    audio.play()
}

function formatNewdept(repo) {
    if (repo.loading) return repo.text;
    var markup = "<div class='select2-result-repository__description'>" + repo.kddept +"   <i class='fa fa-circle-o'></i>   "+ repo.nmdept +"  </div>";
    return markup;
}

function formatNewdeptSelection(repo) {
    return repo.nmdept || repo.text;
}
var defaultInitialNewDept = '';
$("#iddept").select2({
    placeholder: "Pilih Bagian",
    allowClear: true,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_departmen',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialNewDept,
            };
        },
        processResults: function(data, params) {
            // parse the results into the format expected by Select2
            // since we are using custom formatting functions we do not need to
            // alter the remote JSON data, except to indicate that infinite
            // scrolling can be used
            params.page = params.page || 1;

            return {
                results: data.items,
                pagination: {
                    more: (params.page * 30) < data.total_count
                }
            };
        },
        cache: false
    },
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatNewdept, // omitted for brevity, see the source of this page
    templateSelection: formatNewdeptSelection // omitted for brevity, see the source of this page
}).on("select2:selecting", function () {
});

$("#fjurnal").on("change", function () {
    //$("#njurnal").val('00011');
    //Ajax Load data from ajax
    $.ajax({
        url: HOST_URL + 'purchase/purchaseorder/njurnal' + '/?var=' + $("#fjurnal").val(),
        type: "GET",
        dataType: "JSON",
        success: function(data)
        {
            $("#njurnal").val(data.njurnal);
        },
        error: function (jqXHR, textStatus, errorThrown)
        {
            alert('Error get data from ajax');
        }
    });
});



$(document).ready(function() {
    // Handle form submission event
    // Handle form submission event





    tableVoidPOTrx();
    // tablePOApprvTrx();
    tableVoidPOApprvTrx();
    loadPendingCountVoidPO();
    tableVoidPODetail();
    //read_qrcode();
    $('#checkboxnik').change(function() {
        // this will contain a reference to the checkbox
        if (this.checked) {
            var valnik = $('#nik').val();
            // the checkbox is now checked
            //alert('Checked');
            $('#username').prop('readonly', true);
            $('#username').val(valnik);
        } else {
            // the checkbox is now no longer checked
            //alert('Un Checked');
            $('#username').prop('readonly', false);
            $('#username').val('');
        }
    });
    $('#nik').change(function() {
        if ($('#checkboxnik').is(':checked')){
            var valnik = $(this).val();
            $('#username').val(valnik);
        }
    });
    //* input form */
    // var valueToScroll = 80;
    // $(".card").scrollTop(valueToScroll);
    // if ($('[name="type"]').val() === 'EDIT') {
    //     documentReadable();
    // }
    //console.log($('[name="type"]').val());
    // if ($('[name="typeform"]').val() === 'INPUT' || $('[name="typeform"]').val() === 'UPDATE' || $('[name="typeform"]').val() === 'DELETE' ) {
        documentReadable();
    // }
    $("#loadMe").modal("hide");




});