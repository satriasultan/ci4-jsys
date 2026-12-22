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

function tableSalesOrderTrx(){
    // var lg = languageDatatable;
    var initTable = function () {
        var table = $('#tablesalesorderTrx');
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
                "url": HOST_URL + 'sales/postsales/list_salesorder',
                "type": "POST",
                "data": function(data) {
                    data.tglrange = $('#tglrange').val();
                    data.f_customer = $('#f_customer').val();
                    data.f_trader = $('#f_trader').val();
                    data.f_enduser = $('#f_enduser').val();
                    data.f_pono = $('#f_pono').val();
                    data.f_jtsno = $('#f_jtsno').val();
                    data.f_grade = $('#f_grade').val();
                    data.status_filter = $('#status_filter').val();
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
                    "targets": [0],
                    "orderable": false,
                    "searchable": false
                },
                {
                    "targets": [ -1 ], //last column
                    "orderable": false, //set not orderable
                },
            ],

        });

    };


    return initTable();
}

function reload_tableSalesOrderTrx()
{
    var table = $('#tablesalesorderTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    //console.log('HALO HALO BANDUNG');
}


$('#btn-filter').click(function(){ //button filter event click
    var onPending = $('#pending-tab').hasClass('active');

    if (onPending) {
        $('#tablesalesorderapprvTrx').DataTable().ajax.reload(null, true);
    } else {
        $('#tablesalesorderTrx').DataTable().ajax.reload(null, true);
    }

    $('#filter').modal('hide');
});

$('#btn-reset').click(function(){ //button reset event click
    $('#form-filter')[0].reset();

    var onPending = $('#pending-tab').hasClass('active');

    if (onPending) {
        $('#tablesalesorderapprvTrx').DataTable().ajax.reload(null, true);
    } else {
        $('#tablesalesorderTrx').DataTable().ajax.reload(null, true);
    }

    $('#filter').modal('hide');
});



function tableSalesOrderApprvTrx(){
    // var lg = languageDatatable;
    var initTable = function () {
        var table = $('#tablesalesorderapprvTrx');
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
                "url": HOST_URL + 'sales/postsales/list_salesorder_apprv',
                "type": "POST",
                "data": function(data) {
                    data.tglrange = $('#tglrange').val();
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
                    "targets": [0, 1],
                    "orderable": false,
                    "searchable": false
                },
                {
                    "targets": [ -1 ], //last column
                    "orderable": false, //set not orderable
                },
            ],

        });

    };


    return initTable();
}

function reload_tableSalesOrderApprvTrx()
{
    var table = $('#tablesalesorderapprvTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    //console.log('HALO HALO BANDUNG');
}

$('#btn-filter-tx').click(function(){ //button filter event click
    var table = $('#tablesalesorderTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});
$('#btn-reset-tx').click(function(){ //button reset event click
    $('#form-filter')[0].reset();
    var table = $('#tablesalesorderTrx');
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
        url: HOST_URL + 'sales/postsales/showing_salesordertemp',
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


            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_customer' + '?var=' + json.dataTables.items[0].kdcustomer,
                dataType: 'json',
                delay: 250,
            }).then(function (datax) {

            // Tambahkan data alamat dan phone ke object
                var customerData = datax.items[0];
                customerData.alamat = json.dataTables.items[0].alamatcustomer;
                // customerData.phone = data.phone;
                
                // create the option dan simpan data lengkap
                var option = new Option(customerData.nmcustomer, customerData.kdcustomer, true, true);
                $(option).data('customer-data', customerData); // Simpan data lengkap
                
                $('[name="kdcustomer"]').append(option).trigger('change').prop('disabled',true);
                
                // Set alamat dan phone langsung
                $("#alamatcustomer").val(json.dataTables.items[0].alamatcustomer).prop('readonly', true);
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
                url: HOST_URL + 'api/globalmodule/list_salesman' + '?var=' + json.dataTables.items[0].kdsalesman,
                dataType: 'json',
                delay: 250,
            }).then(function (datax) {
                // create the option and append to Select2
                var option = new Option(datax.items[0].nmsalesman, datax.items[0].kdsalesman, true, true);
                $('[name="kdsalesman"]').append(option).trigger('change');

                // manually trigger the `select2:select` event
                $('[name="kdsalesman"]').trigger({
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
                $('[name="kurs"]').prop('readonly', false);
                // $("#phone").val(data.phone).prop('readonly', true);
            });
            skipRoleChange = true;
            $('[name="docdate"]').val(moment(json.dataTables.items[0].docdate).format('DD-MM-YYYY')).prop('disabled',true);
            $('[name="delivdate"]').val(moment(json.dataTables.items[0].delivdate).format('DD-MM-YYYY'));
            $('[name="gradecustomer"]').val(json.dataTables.items[0].gradecustomer);
            setJtsValue('[name="jthtempo"]', convertToDbNumber(json.dataTables.items[0].jthtempo));
            // setJtsValue('[name="biayavol"]', convertToDbNumber(json.dataTables.items[0].biayavol));
            // setJtsValue('[name="biayavol2"]', convertToDbNumber(json.dataTables.items[0].biayavol2));
            setJtsValue('[name="kurs"]', convertToDbNumber(json.dataTables.items[0].kurs));
            $('[name="isinclusive"]').prop(
                'checked',
                $.trim((json.dataTables.items[0].isinclusive || '')).toUpperCase() === 'YES'
            );
            soSetOpenPriceFlag(json.dataTables.items[0].isopenprice);
            // $('[name="jthtempo"]').val(json.dataTables.items[0].jthtempo);
            $('[name="alamatcustomer"]').val(json.dataTables.items[0].alamatcustomer);
            $('[name="gradecustomer"]').val(json.dataTables.items[0].gradecustomer);
            // $('[name="isinclusive"]').val(json.dataTables.items[0].isinclusive);
            $('[name="keterangan"]').val(json.dataTables.items[0].keterangan);
            // No. DP (dropdown tags): pastikan nilai tersimpan tetap tampil sebagai pilihan
            var nodpValue = $.trim((json.dataTables.items[0].nodp || '').toString());
            if ($('#nodp').length) {
                if (nodpValue !== '' && $('#nodp option').filter(function () {
                    return ($(this).val() || '') === nodpValue;
                }).length === 0) {
                    $('#nodp').append(new Option(nodpValue, nodpValue, true, true));
                }
                $('#nodp').val(nodpValue !== '' ? nodpValue : null).trigger('change.select2');
            }
            $('[name="pocust"]').val(json.dataTables.items[0].pocust);
            $('[name="ordernumber"]').val($.trim(json.dataTables.items[0].ordernumber || ''));

            // Customer Destination / Trader / End User
            soCustomerPickValue('#customerdestination', json.dataTables.items[0].customerdestination);
            soCustomerPickValue('#trader', json.dataTables.items[0].trader);
            soCustomerPickValue('#enduser', json.dataTables.items[0].enduser);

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

var defaultInitialGroupBrng = '';
$("#idbarang").select2({
    placeholder: "Choose Your Item List",
    allowClear: true,
    minimumInputLength: 2,
    dropdownParent: $('#idbarang').parent(),
    width:'100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_item',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 25,
                _paramglobal_: defaultInitialGroupBrng,
                _parameterx_: defaultInitialGroupBrng,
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
    templateResult: formatItem, // omitted for brevity, see the source of this page
    templateSelection: formatItemSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    var data = e.params.data;
    $('[name="nmbarang"]').val(data.nmbarang.trim()).prop("readonly", true);
    $('[name="unit"]').val(data.unit.trim()).prop("readonly", true);
    $("#batch").val(null).trigger('change');
}).on('select2:open', function() {
    setTimeout(function() {
        // Naikkan z-index PARENT (select2-container), bukan dropdown-nya
        $('.select2-container--open').css('z-index', 999999);
    }, 0);
})
.on('select2:close', function() {
    $(this).parent().css({
        'z-index': '',
        'position': ''
    });
});

/* Format Group: dropdown menampilkan kode + nama barang (untuk pencarian),
   field terpilih hanya menampilkan kode (bisa diseleksi & dicopy Ctrl+C) */
function formatItem(repo) {
    if (repo.loading) return repo.text;

    var kode = $.trim(repo.idbarang || repo.id || '');
    var nama = $.trim(repo.nmbarang || repo.text || '');

    if (kode === '') {
        kode = nama;
        nama = '';
    }

    if (nama === kode) {
        nama = '';
    }

    var markup = "<div class='so-s2-main so-select2-copy'>" + soS2Main(kode, nama) + "</div>";

    return markup;
}
function formatItemSelection(repo) {
    // field terpilih: kode barang saja (id sudah ter-trim dari server)
    return $.trim(repo.id || repo.idbarang || repo.text || '');
}


function formatSalesman(repo) {
    if (repo.loading) return repo.text;

    var sub = [];

    if ($.trim(repo.alamat || '') !== '') sub.push($.trim(repo.alamat));
    if ($.trim(repo.namakotakab || '') !== '') sub.push($.trim(repo.namakotakab));

    return "<div class='so-s2-main'>" + soS2Main(repo.kdsalesman, repo.nmsalesman || repo.text) + "</div>" +
        (sub.length ? "<div class='so-s2-sub'>" + soS2Esc(sub.join(' • ')) + "</div>" : '');
}
function formatSalesmanSelection(repo) {
    return repo.nmsalesman || repo.text;
}
//var defaultInitialGol = $("#newdept").val();
$("#kdsalesman").select2({
    placeholder: "Ketik/Pilih Salesman",
    allowClear: true,
    width: '100%',
    dropdownParent: $(document.body),
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_salesman',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 25,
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
    templateResult: formatSalesman, // omitted for brevity, see the source of this page
    templateSelection: formatSalesmanSelection // omitted for brevity, see the source of this page
}).on("select2:selecting", function () {
    // $("#id_desaktp").val(null).trigger('change');
    // $("#id_kecktp").val(null).trigger('change');
});



function formatPrincipal(repo) {
    if (repo.loading) return repo.text;

    return "<div class='so-s2-main'>" + soS2Main(repo.idprincipal, repo.nmprincipal || repo.text) + "</div>";
}
function formatPrincipalSelection(repo) {
    return repo.nmprincipal || repo.text;
}

// ======================= PEMBELIAN ==================================

//var defaultInitialGol = $("#newdept").val();
$("#idprincipal").select2({
    placeholder: "Ketik/Pilih Principal",
    allowClear: true,
    // dropdownParent: $('#modalDetailSalesOrder .modal-body'),
    
    width: '100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_principal',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 25,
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
    templateResult: formatPrincipal, // omitted for brevity, see the source of this page
    templateSelection: formatPrincipalSelection // omitted for brevity, see the source of this page
}).on('select2:open', function() {
    $(this).parent().css('z-index', 9999);
}).on('select2:close', function() {
    $(this).parent().css('z-index', '');
}).on('select2:select', function (e) {
});



function setToCancel(docno) {
    if (!guardPeriodeTutup()) return;
    Swal.fire({
        title: 'Batalkan Sales Order?',
        text: "Status dokumen akan diubah menjadi CANCEL",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, ubah'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: HOST_URL + '/sales/postsales/updateStatusSalesOrder',
                type: 'POST',
                data: { docno: docno, status: 'C' },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Status berhasil diubah menjadi Cancel'
                        }).then(() => {
                            reload_tableSalesOrderTrx()
                            reload_tableSalesOrderApprvTrx()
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


function setToApproved(docno) {
    if (!guardPeriodeTutup()) return;
    Swal.fire({
        title: 'Set Sales Order menjadi Approve?',
        text: "Status dokumen akan diubah menjadi Approve",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, ubah'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: HOST_URL + '/sales/postsales/updateStatusSalesOrder',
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
                            reload_tableSalesOrderTrx()
                            reload_tableSalesOrderApprvTrx()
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
        title: 'Set Sales Order menjadi Disapprove?',
        text: "Status dokumen akan diubah menjadi Disapprove",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, ubah'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: HOST_URL + '/sales/postsales/updateStatusSalesOrder',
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
                            reload_tableSalesOrderTrx()
                            reload_tableSalesOrderApprvTrx()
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


/* =========================================================================
 * BULK APPROVE SALES ORDER (tab "Daftar SO Belum Approve")
 * Centang beberapa SO lalu approve sekaligus.
 * Otoritas dicek di server: sc_mst.role_permissions.a_approve1 (I.S.B.1)
 * ========================================================================= */
var SO_APPRV_SEL = '#tablesalesorderapprvTrx .row-approve-so';

function soApprvSelected() {
    var d = { docnos: [], statuses: [] };
    jQuery(SO_APPRV_SEL + ':checked').each(function () {
        d.docnos.push(jQuery(this).val());
        d.statuses.push(jQuery(this).data('status') || 'F');
    });
    return d;
}

function soApprvCounter() {
    var n = jQuery(SO_APPRV_SEL + ':checked').length;
    jQuery('#count-selected-so').text(n);
    jQuery('#btn-approve-selected-so').prop('disabled', n === 0);
}

/* Sinkronkan checkbox header dengan keadaan baris:
   semua tercentang -> header tercentang, sebagian -> indeterminate */
function soApprvSyncHeader() {
    var $rows   = jQuery(SO_APPRV_SEL);
    var total   = $rows.length;
    var checked = $rows.filter(':checked').length;

    jQuery('#check-all-so')
        .prop('checked', total > 0 && checked === total)
        .prop('indeterminate', checked > 0 && checked < total);
}

jQuery(document).on('change', SO_APPRV_SEL, function () {
    soApprvCounter();
    soApprvSyncHeader();
});

jQuery(document).on('change', '#check-all-so', function () {
    jQuery(SO_APPRV_SEL).prop('checked', jQuery(this).prop('checked'));
    soApprvCounter();
    soApprvSyncHeader();
});

jQuery(document).on('draw.dt', function (e, s) {
    if (s && s.nTable && s.nTable.id === 'tablesalesorderapprvTrx') {
        jQuery('#check-all-so').prop('checked', false).prop('indeterminate', false);
        soApprvCounter();
    }
});

jQuery(document).on('click', '#btn-approve-selected-so', function () {
    if (typeof guardPeriodeTutup === 'function' && !guardPeriodeTutup()) return;

    var p = soApprvSelected();
    if (!p.docnos.length) return;

    Swal.fire({
        title: 'Approve ' + p.docnos.length + ' Sales Order?',
        html: 'Status dokumen terpilih akan diubah menjadi <b>APPROVED</b>.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, approve',
        cancelButtonText: 'Batal'
    }).then(function (r) {
        if (!r.isConfirmed) return;

        var btn = jQuery('#btn-approve-selected-so');
        btn.prop('disabled', true);

        jQuery.ajax({
            url: HOST_URL + 'sales/postsales/approveMultiSalesOrder',
            type: 'POST',
            data: { docnos: p.docnos, statuses: p.statuses },
            dataType: 'json',
            success: function (res) {
                btn.prop('disabled', false);

                if (!res || !res.success) {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Terjadi kesalahan', 'error');
                    soApprvCounter();
                    return;
                }

                var lines = [res.count_approved + ' dokumen berhasil di-approve.'];
                (res.failed || []).forEach(function (f) { lines.push('GAGAL: ' + f.message); });

                Swal.fire({
                    icon: (res.count_failed === 0) ? 'success' : 'warning',
                    title: (res.count_failed === 0) ? 'Berhasil' : 'Sebagian berhasil',
                    html: lines.join('<br>')
                }).then(function () {
                    reload_tableSalesOrderTrx();
                    reload_tableSalesOrderApprvTrx();
                    jQuery('#check-all-so').prop('checked', false).prop('indeterminate', false);
                    soApprvCounter();
                });
            },
            error: function () {
                btn.prop('disabled', false);
                soApprvCounter();
                Swal.fire('Error', 'Tidak dapat terhubung ke server', 'error');
            }
        });
    });
});


var defaultInitialPO = '';
$("#docnopo").select2({
    placeholder: "Choose Your PO",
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
                _perpage_: 25,
                _paramglobal_: defaultInitialPO,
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
    var markup ="<div class='select2-result-repository__description'>" + repo.docno +"   <i class='fa fa-circle-o'></i>   "+ repo.keterangan +"</div>";
    return markup;
}
function formatPOSelection(repo) {
    return repo.keterangan || repo.text;
}



/* Escape teks untuk template hasil Select2 */
function soS2Esc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
}

/* Baris utama hasil Select2: KODE — NAMA */
function soS2Main(code, name) {
    code = $.trim(code || '');
    name = $.trim(name || '');

    if (code === '') return soS2Esc(name);
    if (name === '' || name === code) return soS2Esc(code);

    return "<b>" + soS2Esc(code) + "</b> <span class='so-s2-sep'>&mdash;</span> " + soS2Esc(name);
}

function formatCurrency(repo) {
    if (repo.loading) return repo.text;

    return "<div class='so-s2-main'>" + soS2Main(repo.currcode || repo.id, repo.currname || repo.text) + "</div>";
}
function formatCurrencySelection(repo) {
    // Tampilkan kode mata uang saja pada field terpilih
    // repo.id = currcode (nilai option), aman juga untuk option yang dibuat manual
    if (!repo.id) return repo.text;
    return repo.id;
}

// ======================= PEMBELIAN ==================================

//var defaultInitialGol = $("#newdept").val();
$("#currcode").select2({
    placeholder: "Ketik/Pilih Currency",
    allowClear: true,
    width: '100%',
    dropdownParent: $(document.body),
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_currency',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            var docdate = $('#docdate').val() || '';
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 25,
                _paramglobal_: '',
                docdate: docdate // Tambahkan docdate ke parameter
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

    return "<div class='so-s2-main'>" + soS2Main(repo.idtax, repo.nmtax || repo.text) + "</div>";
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
    dropdownParent: $(document.body),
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
                _perpage_: 25,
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

    hitungPajak();

}).on("select2:clear", function (e) {

    hitungPajak();

});




function hitungPajak() {

    let dpp = $('#dpp').val().replace(/,/g,'');
    let idtax = $('#idtax').val();

    if(!dpp) dpp = 0;

    if(!idtax){
        setJtsValue('#jumlahpajak', 0);
        setJtsValue('#total', dpp);
        updateDetailTax(idtax);
        return;
    }

    $.ajax({
        url: HOST_URL + 'api/globalmodule/get_tax_percent',
        type: 'POST',
        data: {idtax:idtax},
        dataType:'json',
        success:function(res){

            let percent = res.percent || 0;

            let jumlahPajak = dpp * percent / 100;
            let total = parseFloat(dpp) + jumlahPajak;

            setJtsValue('#jumlahpajak', jumlahPajak);
            setJtsValue('#total', total);
            updateDetailTax(idtax);

        }
    });

}



function updateDetailTax(idtax) {
    $.ajax({
        url: HOST_URL + 'sales/postsales/recalculate_tax_temp',
        type: 'POST',
        data: { idtax: idtax },
        dataType: 'json',
        success: function(res) {
            console.log('Update detail tax:', res);
            if (res.status) {
                // Reload tabel detail setelah update
                if (typeof reload_table_salesorder_dtl === 'function') {
                    reload_table_salesorder_dtl();
                }
            }
        },
        error: function(xhr) {
            console.error('Gagal update detail tax:', xhr.responseText);
        }
    });
}


/* =========================================================
 * FORMAT ANGKA PENJUALAN (NUMERIC 18,4)
 * Tampilan angka TIDAK memaksa 4 digit desimal:
 *   5.0000 -> 5      |  5.5000 -> 5.5  |  5.2500 -> 5.25
 * Desimal tetap dibatasi maksimal 4 angka di belakang koma
 * (pemisah desimal = titik, pemisah ribuan = koma).
 * PENGECUALIAN: Jatuh Tempo (jthtempo) = jumlah hari (bulat).
 * ========================================================= */
const SALES_DECIMAL_DIGITS = 4;
const SALES_INTEGER_FIELDS = ['jthtempo'];

function salesMaxDecimals(el) {
    if (!el) return SALES_DECIMAL_DIGITS;
    var key = String(el.id || $(el).attr('name') || '').trim().toLowerCase();
    return SALES_INTEGER_FIELDS.indexOf(key) !== -1 ? 0 : SALES_DECIMAL_DIGITS;
}

function salesSeparator(el) {
    if (!el) return;
    (typeof jaccseparator === 'function' ? jaccseparator : _jtsseparator)(el, {
        maxDecimals: salesMaxDecimals(el)
    });
}

function salesFormatNumber(value, maxDec) {
    var num = convertToDbNumber(value);
    if (!isFinite(num)) return '';
    if (maxDec <= 0) {
        return Math.round(num).toLocaleString('en-US');
    }
    // Nol di belakang koma tidak ditampilkan (5.0000 -> 5),
    // tetapi input tetap dibatasi maksimal maxDec angka desimal.
    return num.toLocaleString('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: maxDec
    });
}

function setJtsValue(selector, value) {
    var el = $(selector)[0];
    if (!el) return;
    el.value = salesFormatNumber(value, salesMaxDecimals(el));
}

$(document).on('input', '.jaccseparator', function () {
    salesSeparator(this);
});

$(document).on('blur change', '.jaccseparator', function () {
    var raw = $.trim(this.value || '');
    if (raw === '' || !/[0-9]/.test(raw)) return;
    this.value = salesFormatNumber(raw, salesMaxDecimals(this));
});





/* TABLE PO DETAIL */
function tableSalesOrderDetail(){
        /* Tabel PO Detail */
    var initTable = function () {
        var table = $('#tabsalesorderdtl');
        table.DataTable({
            "processing": true, //Feature control the processing indicator.
            "serverSide": true, //Feature control DataTables' server-side processing mode.
            // Empty state baris detail (menggantikan pesan bawaan
            // "Ooooops Sorry Data Not Available"): pola grid inline PNM / PMK.
            "language":  $.extend({}, languageDatatable(), {
                "emptyTable": '<i class="fa fa-inbox"></i> Belum ada data detail. ' +
                    'Klik tombol <b>+</b> (atau tekan <b>Alt+N</b>) untuk menambah barang.',
                "zeroRecords": '<i class="fa fa-filter"></i> Tidak ada baris yang cocok dengan pencarian.'
            }),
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
                "url": HOST_URL + 'sales/postsales/list_tmp_salesorder_dtl',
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

                    // Kolom Aksi (kolom terakhir) tidak dikirim server: rapikan
                    // panjang baris agar DataTables tidak memunculkan warning.
                    // Catatan: JANGAN memakai $.map untuk ini. $.map meratakan
                    // (flatten) array yang dikembalikan callback, sehingga baris
                    // (array of cells) berubah menjadi daftar cell dan setiap cell
                    // tampil sebagai satu baris karakter di grid.
                    if ($.isArray(json.data)) {
                        $.each(json.data, function (i, row) {
                            if (!$.isArray(row)) return;
                            while (row.length < 18) row.push('');
                        });
                    }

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
                    // Kolom Satuan: lebar minimum dijaga agar dropdown satuan
                    // (baris inline) tetap terlihat, tidak menyempit.
                    // Index 9 (kolom: cek, ID, Nama, Grade, Sizes, Cut L, Unit L,
                    // Nama Item (PO), Spec, Satuan, ...).
                    "targets": 9,
                    "className": "so-col-unit-cell"
                },
                {
                    // Kolom Aksi: tombol update / hapus baris (pola grid PNM / PMK).
                    // Tombol urutan ▲ / ▼ tidak lagi di baris, tetapi di kiri
                    // kotak pencarian DataTables (lihat initComplete di bawah).
                    "targets": -1,
                    "orderable": false,
                    "searchable": false,
                    "className": "text-center so-col-aksi-cell",
                    "render": function (data, type, row) {
                        if (type !== 'display') return '';

                        var id = (row && row[0] !== undefined && row[0] !== null) ? String(row[0]) : '';

                        if ($.trim(id) === '') return '';

                        return '<button type="button" class="so-row-btn so-row-btn-edit" data-id="' + id + '" title="Update baris">' +
                            '<i class="fa fa-pencil"></i></button> ' +
                            '<button type="button" class="so-row-btn so-row-btn-delete" data-id="' + id + '" title="Hapus baris">' +
                            '<i class="fa fa-trash"></i></button>';
                    }
                }
            ],
            "initComplete": function () {
                // Pindah urutan: tombol ▲ / ▼ diletakkan di kiri kotak pencarian
                // DataTables. Baris yang dipindah harus dicentang dulu karena
                // urutan memakai idurut_view baris terpilih.
                var $wrap   = $(this.api().table().container());
                var $filter = $wrap.find('.dataTables_filter');

                if (!$filter.length) return;

                $filter.addClass('so-dt-filter');

                if ($filter.find('.so-dt-move').length) return;

                $filter.prepend(
                    '<span class="so-dt-move">' +
                    '<button type="button" class="so-dt-btn so-dt-btn-up" title="Naikkan urutan baris terpilih (centang 1 baris)">' +
                    '<i class="fa fa-arrow-up"></i></button>' +
                    '<button type="button" class="so-dt-btn so-dt-btn-down" title="Turunkan urutan baris terpilih (centang 1 baris)">' +
                    '<i class="fa fa-arrow-down"></i></button>' +
                    '</span>'
                );
            }
        });

        $('#tabsalesorderdtl tbody').on('click', 'tr', function(e) {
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


function reload_table_salesorder_dtl()
{
    var table = $('#tabsalesorderdtl');
    table.DataTable().ajax.reload(); //reload datatable ajax
}


/* =========================================================
 * INLINE DETAIL ENTRY (pola grid PNM Barang)
 * ---------------------------------------------------------
 * Detail barang diinput langsung pada baris di dalam
 * tfoot #tabsalesorderdtl sehingga tidak perlu membuka modal.
 * Penyimpanan tetap memakai endpoint
 * sales/postsales/saveSalesOrderDetail (insert & update).
 * ========================================================= */

function soInlineFoot() {
    return $('#soInlineFoot');
}

function soInlineActiveRow() {
    return soInlineFoot().find('tr.so-inline-row').first();
}

function soInlineFormatNum(value) {
    var num = convertToDbNumber(value);

    // Nilai kosong / nol ditampilkan kosong (bukan "0.0000")
    if (num === 0) return '';

    return salesFormatNumber(num, SALES_DECIMAL_DIGITS);
}

function soInlineSetNum($input, value) {
    if (!$input.length) return;
    $input.val(soInlineFormatNum(value));
}

function soInlineDocno() {
    var prefix = $.trim($('#prefix').val() || '');
    var infix  = $.trim($('#infix').val() || '');
    var suffix = $.trim($('#suffix').val() || '');

    if (prefix === '' && infix === '' && suffix === '') return '';

    return prefix + '/' + infix + '/' + suffix;
}

function soInlineFocusItem($tr) {
    if (!$tr || !$tr.length) return;

    setTimeout(function () {
        var $item = $tr.find('select.so-inline-item');
        if (!$item.length || $item.prop('disabled')) return;

        if ($item.data('select2')) {
            $item.select2('open');

            // Fokuskan kotak pencarian milik dropdown item (siap diketik)
            setTimeout(function () {
                soSelect2FocusSearch($item);
            }, 20);
        } else {
            $item.focus();
        }
    }, 50);
}

/* Arahkan fokus ke dropdown gudang pada baris inline (validasi wajib isi) */
function soInlineFocusGudang($tr) {
    if (!$tr || !$tr.length) return;

    setTimeout(function () {
        var $gudang = $tr.find('select.so-inline-gudang');
        if (!$gudang.length) return;

        if ($gudang.data('select2')) {
            $gudang.select2('open');
        } else {
            $gudang.focus();
        }
    }, 50);
}

/* Notifikasi ringan untuk grid inline: tidak menahan fokus keyboard,
   sehingga auto-focus ke field berikutnya tetap berjalan. */
function soInlineNotify(icon, message) {
    Swal.fire({
        icon: icon || 'warning',
        title: message || '',
        toast: true,
        position: 'top-end',
        timer: 2200,
        timerProgressBar: true,
        showConfirmButton: false
    });
}

function soInlineDestroySelects($tr) {
    // lepas datepicker ETD / ETA sebelum baris dihapus
    $tr.find('input.so-inline-date').each(function () {
        var drp = $(this).data('daterangepicker');
        if (drp) {
            drp.remove();
        }
    });

    $tr.find('select').each(function () {
        if ($(this).hasClass('select2-hidden-accessible')) {
            $(this).select2('destroy');
        }
    });
}

function soInlineRemoveRow() {
    var $tr = soInlineActiveRow();
    if (!$tr.length) return;

    soInlineDestroySelects($tr);
    $tr.remove();

    // lepas sorotan baris yang sedang diedit
    $('#tabsalesorderdtl tbody tr.row-active').removeClass('row-active');

    soInlineSyncEmptyState();
}

/* Sembunyikan pesan empty state selama baris input inline terbuka
   (baris input berada di tfoot, sehingga tidak menghapus isi tbody). */
function soInlineSyncEmptyState() {
    var $table = $('#tabsalesorderdtl');
    if (!$table.length) return;

    $table.toggleClass('so-has-draft', soInlineActiveRow().length > 0);
}

/* Satuan baris inline: dropdown native diisi dari master satuan barang
   (endpoint list_unit_item — barang bisa punya beberapa satuan).
   Default satuan mengikuti field `unit` pada master barang. */
function soInlineResetUnits($tr) {
    var $unit = $tr.find('select[data-field="unit"]');
    if (!$unit.length) return;

    $unit.empty().append(new Option('-- Pilih --', ''));
}

function soInlineFillUnits($tr, units, selected) {
    var $unit = $tr.find('select[data-field="unit"]');
    if (!$unit.length) return;

    var def = $.trim(selected || '');
    var found = false;
    var list = units || [];

    $unit.empty().append(new Option('-- Pilih --', ''));

    $.each(list, function (i, it) {
        var unit = $.trim(it.idunit || it.unit || '');

        if (unit === '') return;

        $unit.append(new Option(unit, unit));

        if (unit === def) found = true;
    });

    if (def !== '' && !found) {
        $unit.append(new Option(def, def));
    }

    if (def === '' && list.length > 0) {
        def = $.trim(list[0].unit_default || list[0].idunit || list[0].unit || '');
    }

    $unit.val(def || '');
}

function soInlineLoadUnits($tr, idbarang, selected) {
    idbarang = $.trim(idbarang || '');
    var def = $.trim(selected || '');

    soInlineResetUnits($tr);

    if (idbarang === '') return;

    // Satuan default barang langsung terpasang (tanpa menunggu AJAX),
    // supaya Enter cepat setelah pilih barang tetap menyimpan satuan yang benar.
    if (def !== '') {
        $tr.find('select[data-field="unit"]').append(new Option(def, def)).val(def);
    }

    $.ajax({
        url: HOST_URL + 'api/globalmodule/list_unit_item',
        type: 'POST',
        dataType: 'json',
        data: { idbarang: idbarang },
        success: function (res) {
            var items = (res && res.items) ? res.items : [];
            var first = items.length
                ? $.trim(items[0].unit_default || items[0].idunit || '')
                : '';

            soInlineFillUnits($tr, items, def || first);
        },
        error: function () {
            // master satuan gagal dimuat: tetap sediakan satuan default barang
            soInlineFillUnits($tr, [], def);
        }
    });
}

/* Select2 untuk baris input: item, batch/spec, dan gudang */
function soInlineInitSelects($tr) {
    var $item      = $tr.find('select.so-inline-item');
    var $spec      = $tr.find('select.so-inline-spec');
    var $gudang    = $tr.find('select.so-inline-gudang');
    var dropdownParent = $(document.body);

    $item.select2({
        placeholder: "Cari / pilih barang",
        allowClear: true,
        minimumInputLength: 2,
        width: '100%',
        dropdownParent: dropdownParent,
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_item',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    _search_: params.term,
                    _page_: params.page,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 25,
                    _paramglobal_: '',
                    _parameterx_: '',
                    term: params.term
                };
            },
            processResults: function(data, params) {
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
        },
        templateResult: formatItem,
        templateSelection: formatItemSelection
    }).on("select2:select", function(e) {
        var data = e.params.data || {};

        $tr.find('[data-field="nmbarang"]').val($.trim(data.nmbarang || ''));

        // Grade / sizes mengikuti master barang (masih bisa diubah manual)
        $tr.find('[data-field="grade"]').val($.trim(data.grade || '').toUpperCase());
        $tr.find('[data-field="sizes"]').val($.trim(data.lsize || '').toUpperCase());

        // Satuan berupa dropdown, diisi dari master satuan barang
        // (default mengikuti satuan barang pada master barang)
        soInlineLoadUnits($tr, data.idbarang || data.id || '', data.unit || '');

        // spesifikasi mengikuti barang yang dipilih
        $tr.find('select.so-inline-spec').val(null).trigger('change');
    }).on("select2:clear", function() {
        $tr.find('[data-field="nmbarang"]').val('');
        $tr.find('[data-field="grade"]').val('');
        $tr.find('[data-field="sizes"]').val('');
        soInlineResetUnits($tr);
        $tr.find('select.so-inline-spec').val(null).trigger('change');
    });

    $spec.select2({
        placeholder: "Batch / Spec",
        allowClear: true,
        width: '100%',
        dropdownParent: dropdownParent,
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_batch_item',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    _search_: params.term,
                    _page_: params.page,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 30,
                    _paramglobal_: '',
                    // Item bisa berasal dari select (baris ADD) atau data baris (baris EDIT)
                    _parameterx_: $.trim($item.val() || $tr.data('idbarang') || ''),
                    term: params.term
                };
            },
            processResults: function(data, params) {
                params.page = params.page || 1;

                var results = $.map(data.items || [], function(item) {
                    return {
                        id: item.batch,
                        text: item.batch,
                        batch: item.batch
                    };
                });

                return {
                    results: results,
                    pagination: {
                        more: (params.page * 30) < (data.total_count || 0)
                    }
                };
            },
            cache: false
        },
        escapeMarkup: function(markup) {
            return markup;
        },
        templateResult: formatBatch,
        templateSelection: formatBatchSelection
    });

    /* Gudang asal (lokasi) */
    $gudang.select2({
        placeholder: "Gudang",
        allowClear: true,
        width: '100%',
        dropdownParent: dropdownParent,
        maximumSelectionLength: 1,
        multiple: false,
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_mlocation',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    _search_: params.term,
                    _page_: params.page,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 30,
                    _paramglobal_: '',
                    _parameterx_: '',
                    term: params.term
                };
            },
            processResults: function(data, params) {
                params.page = params.page || 1;

                return {
                    results: data.items,
                    pagination: {
                        more: (params.page * 30) < (data.total_count || 0)
                    }
                };
            },
            cache: false
        },
        escapeMarkup: function(markup) {
            return markup;
        },
        templateResult: formatLocation,
        templateSelection: formatLocationSelection
    });

    $tr.find('select').on('select2:open', function() {
        setTimeout(function() {
            $('.select2-container--open').css('z-index', 999999);
        }, 0);
    });
}

/* Datepicker ETD / ETA pada baris inline: format dd-mm-yyyy */
function soInlineInitDate($tr) {
    $tr.find('input.so-inline-date').each(function () {
        var $el = $(this);

        $el.daterangepicker({
            autoUpdateInput: false,
            singleDatePicker: true,
            showDropdowns: true,
            drops: 'auto',
            locale: {
                format: 'DD-MM-YYYY',
                applyLabel: 'Pilih',
                cancelLabel: 'Hapus'
            }
        });

        $el.on('apply.daterangepicker', function (ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY')).trigger('change');
        });

        $el.on('cancel.daterangepicker', function () {
            $(this).val('').trigger('change');
        });

        /* Enter pada ETD/ETA ditangani grid inline (memilih tanggal dari
           kalender lalu pindah field). Lepas handler bawaan daterangepicker
           yang hanya menutup kalender saat Enter ditekan. */
        $el.off('keydown.daterangepicker');
        $el.on('keydown.daterangepicker', function (ev) {
            var drp = $el.data('daterangepicker');

            if (!drp) return;

            if (ev.keyCode === 9) {          // Tab: tutup kalender
                drp.hide();
            } else if (ev.keyCode === 27) {  // Esc: tutup kalender saja
                ev.preventDefault();
                ev.stopPropagation();
                drp.hide();
            }
        });

        /* Enter saat fokus di kalender (setelah klik tanggal):
           terapkan tanggal yang dipilih lalu pindah ke field berikutnya. */
        var drpInstance = $el.data('daterangepicker');

        if (drpInstance && drpInstance.container && drpInstance.container.length) {
            drpInstance.container.on('keydown.so-inline-date', function (ev) {
                if (ev.keyCode !== 13) return;

                ev.preventDefault();

                if (drpInstance.startDate && typeof drpInstance.startDate.isValid === 'function' && drpInstance.startDate.isValid()) {
                    $el.val(drpInstance.startDate.format(drpInstance.locale.format)).trigger('change');
                }

                drpInstance.hide();

                var $row = $el.closest('tr');

                if ($el.is('[data-field="etd"]')) {
                    $row.find('[data-field="eta"]').focus();
                } else if ($el.is('[data-field="eta"]')) {
                    soInlineFocusGudang($row);
                }
            });
        }
    });
}

/* Satu field berlabel pada panel input inline (agar mudah dibaca admin) */
function soInlineField(label, content, extraClass) {
    var $wrap = $('<div class="so-if' + (extraClass ? ' ' + extraClass : '') + '"></div>');

    $wrap.append($('<label></label>').text(label));
    $wrap.append(content);

    return $wrap;
}

/* Header panel inline + tombol simpan / batal */
function soInlinePanelHead(title, icon, color) {
    var $head = $('<div class="so-inline-head"></div>');

    $head.append('<span><i class="fa ' + icon + '" style="color:' + color + '"></i> ' + title + '</span>');
    $head.append($('<span class="so-inline-actions"></span>')
        .append('<button type="button" class="so-inline-btn so-inline-save" title="Simpan baris (Enter)"><i class="fa fa-check"></i></button> ')
        .append('<button type="button" class="so-inline-btn so-inline-cancel" title="Batal (Esc)"><i class="fa fa-times"></i></button>'));

    return $head;
}

/* No. PO Customer (header) wajib diisi sebelum input detail */
function soRequirePocust() {
    var pocust = $.trim($('#pocust').val() || '');

    if (pocust !== '') {
        return true;
    }

    if (typeof soInlineNotify === 'function') {
        soInlineNotify('warning', 'No. PO Customer wajib diisi sebelum input detail');
    } else {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'No. PO Customer wajib diisi sebelum input detail'
        });
    }

    var $pocust = $('#pocust');

    if ($pocust.length) {
        $pocust.addClass('is-invalid').focus();
    }

    return false;
}

/* Hapus tanda invalid begitu No. PO Customer diisi */
$(document).on('input change', '#pocust', function () {
    if ($.trim($(this).val() || '') !== '') {
        $(this).removeClass('is-invalid');
    }
});

/* Bangun panel input inline (grid berlabel, otomatis turun ke bawah) */
function soInlineAddRow(focus) {
    // Detail hanya boleh diinput setelah No. PO Customer terisi
    if (!soRequirePocust()) {
        return $();
    }

    var $foot = soInlineFoot();
    if (!$foot.length) return $();

    var $open = soInlineActiveRow();
    if ($open.length) {
        if (focus) soInlineFocusItem($open);
        return $open;
    }

    // Hint format angka: desimal memakai titik, maksimal 4 digit di belakang koma
    var soNumHint = 'Gunakan titik (.) untuk desimal, maksimal 4 angka di belakang koma';

    var $grid = $('<div class="so-inline-grid"></div>')
        .append(soInlineField('Barang', '<select class="so-inline-item" style="width:100%"></select>', 'so-if-span2'))
        .append(soInlineField('Nama Barang', '<input type="text" class="form-control" data-field="nmbarang" readonly tabindex="-1" placeholder="Otomatis">', 'so-if-span2'))
        .append(soInlineField('Grade', '<input type="text" class="form-control" data-field="grade" maxlength="50" placeholder="Grade" style="text-transform:uppercase">'))
        .append(soInlineField('Sizes', '<input type="text" class="form-control" data-field="sizes" maxlength="50" placeholder="Sizes" style="text-transform:uppercase">'))
        .append(soInlineField('Cut L (mm)', '<input type="text" class="form-control jaccseparator text-end" data-field="cutlhmm" placeholder="0" inputmode="decimal" title="' + soNumHint + '">'))
        .append(soInlineField('Unit L', '<input type="text" class="form-control" data-field="unitlh" maxlength="20" value="MM" readonly tabindex="-1" title="Unit L otomatis MM">'))
        .append(soInlineField('Nama Item (PO)', '<input type="text" class="form-control" data-field="nameitemcust" maxlength="100" placeholder="Nama item (PO)" style="text-transform:uppercase">', 'so-if-span2'))
        .append(soInlineField('Spec / Batch', '<select class="so-inline-spec" style="width:100%"></select>'))
        .append(soInlineField('Satuan', '<select class="form-control so-inline-unit" data-field="unit" style="width:100%"><option value="">-- Pilih --</option></select>'))
        .append(soInlineField('Qty', '<input type="text" class="form-control jaccseparator text-end" data-field="qty" placeholder="0" inputmode="decimal" title="' + soNumHint + '">'))
        .append(soInlineField('Harga', '<input type="text" class="form-control jaccseparator text-end" data-field="harga" placeholder="0" inputmode="decimal" title="' + soNumHint + '">'))
        .append(soInlineField('Nilai', '<input type="text" class="form-control text-end" data-field="nilai" readonly tabindex="-1" placeholder="0" title="Nilai dihitung otomatis (Qty x Harga)">'))
        .append(soInlineField('ETD', '<input type="text" class="form-control so-inline-date" data-field="etd" placeholder="dd-mm-yyyy" maxlength="10" autocomplete="off">'))
        .append(soInlineField('ETA', '<input type="text" class="form-control so-inline-date" data-field="eta" placeholder="dd-mm-yyyy" maxlength="10" autocomplete="off">'))
        .append(soInlineField('Gudang', '<select class="so-inline-gudang" style="width:100%"></select>'))
        .append(soInlineField('BOM Description', '<input type="text" class="form-control" data-field="bomdesc" maxlength="200" placeholder="BOM Description" style="text-transform:uppercase">', 'so-if-span3'));

    var $panel = $('<div class="so-inline-panel"></div>')
        .append($grid)
        .append(soInlinePanelHead('Input Barang Baru', 'fa-plus-circle', '#16a34a'));

    var $tr = $('<tr class="so-inline-row table-warning"></tr>')
        .append($('<td colspan="18" class="so-inline-panel-cell"></td>').append($panel));

    $foot.append($tr);

    if ($tr[0] && typeof $tr[0].scrollIntoView === 'function') {
        $tr[0].scrollIntoView({ block: 'nearest' });
    }

    soInlineInitSelects($tr);
    soInlineInitDate($tr);
    soInlineRecalc($tr);
    soInlineSyncEmptyState();

    if (focus) soInlineFocusItem($tr);

    return $tr;
}

/* Hitung Nilai = Qty * Harga - Multi Disc% (multi disc hanya ada pada baris edit) */
function soInlineRecalc($tr) {
    if (!$tr || !$tr.length) return;

    var qty       = convertToDbNumber($tr.find('[data-field="qty"]').val() || '');
    var harga     = convertToDbNumber($tr.find('[data-field="harga"]').val() || '');
    var multidisc = convertToDbNumber($tr.find('[data-field="multidisc"]').val() || '');
    var nilai     = qty * harga * (1 - ((multidisc || 0) / 100));

    soInlineSetNum($tr.find('[data-field="nilai"]'), nilai);
}

function soInlineIsEmpty($tr) {
    if (!$tr || !$tr.length) return true;

    return $.trim($tr.find('select.so-inline-item').val() || '') === '' &&
        convertToDbNumber($tr.find('[data-field="qty"]').val()) === 0;
}

/* Ambil nilai seluruh field pada baris input (ADD maupun EDIT inline) */
function soInlinePayload($tr) {
    var idbarang = $.trim($tr.find('select.so-inline-item').val() || '');

    // Baris EDIT: barang tidak diubah, nilai diambil dari data baris
    if (idbarang === '') {
        idbarang = $.trim(String($tr.data('idbarang') || ''));
    }

    return {
        idurut:     $.trim(String($tr.data('idurut') || '')),
        uniqueid:   $.trim(String($tr.data('uniqueid') || '')),
        idbarang:   idbarang,
        nmbarang:   $.trim($tr.find('[data-field="nmbarang"]').val() || ''),
        grade:      $.trim($tr.find('[data-field="grade"]').val() || ''),
        sizes:      $.trim($tr.find('[data-field="sizes"]').val() || ''),
        cutlhmm:    convertToDbNumber($tr.find('[data-field="cutlhmm"]').val() || ''),
        unitlh:     $.trim($tr.find('[data-field="unitlh"]').val() || ''),
        nameitemcust: $.trim($tr.find('[data-field="nameitemcust"]').val() || ''),
        unit:       $.trim($tr.find('[data-field="unit"]').val() || ''),
        // Principal hanya diubah pada baris EDIT (baris ADD tidak punya principal)
        idprincipal: $.trim($tr.find('select.so-inline-principal').val() || ''),
        idgudang:   $.trim($tr.find('select.so-inline-gudang').val() || ''),
        idspec:     $.trim($tr.find('select.so-inline-spec').val() || ''),
        qty:        convertToDbNumber($tr.find('[data-field="qty"]').val() || ''),
        harga:      convertToDbNumber($tr.find('[data-field="harga"]').val() || ''),
        multidisc:  convertToDbNumber($tr.find('[data-field="multidisc"]').val() || ''),
        nilai:      convertToDbNumber($tr.find('[data-field="nilai"]').val() || ''),
        etd:        $.trim($tr.find('[data-field="etd"]').val() || ''),
        eta:        $.trim($tr.find('[data-field="eta"]').val() || ''),
        bomdesc:    $.trim($tr.find('[data-field="bomdesc"]').val() || '')
    };
}

/* Data header yang ikut dikirim saat menyimpan detail (dipakai modal & inline) */
function salesOrderHeaderFormData() {
    var fd = new FormData();

    var customerData = $('#kdcustomer').select2('data');
    var kdcustomer = '';
    var nmcustomer = '';

    if (customerData && customerData.length > 0) {
        kdcustomer = customerData[0].kdcustomer || customerData[0].id || '';
        nmcustomer = customerData[0].nmcustomer || customerData[0].text || '';
    }

    fd.set('docdate', $('#docdate').val() || '');
    fd.set('cabang', $('#cabang').val() || '');
    fd.set('delivdate', $('#delivdate').val() || '');
    fd.set('jthtempo', convertToDbNumber($('#jthtempo').val()));
    fd.set('kdcustomer', kdcustomer);
    fd.set('nmcustomer', nmcustomer);
    fd.set('kdsalesman', $('#kdsalesman').val() || '');
    fd.set('isinclusive', $('#isinclusive').is(':checked') ? 'YES' : 'NO');
    fd.set('isopenprice', $('#isopenprice').is(':checked') ? 'YES' : 'NO');
    fd.set('alamatcustomer', $('#alamatcustomer').val() || '');
    fd.set('gradecustomer', $('#gradecustomer').val() || '');
    fd.set('idtax', $('#idtax').val() || '');
    fd.set('currcode', $('#currcode').val() || '');
    fd.set('kurs', convertToDbNumber($('#kurs').val()));
    fd.set('keterangan', $('#keterangan').val() || '');
    fd.set('pocust', $('#pocust').val() || '');
    fd.set('ordernumber', $('#ordernumber').val() || '');
    fd.set('nodp', $('#nodp').val() || '');
    fd.set('customerdestination', $('#customerdestination').val() || '');
    fd.set('trader', $('#trader').val() || '');
    fd.set('enduser', $('#enduser').val() || '');
    fd.set('docno', soInlineDocno());

    return fd;
}

/* Simpan satu baris detail inline (insert / update) */
function soInlineSave($tr) {
    if (!$tr || !$tr.length) return;

    var p = soInlinePayload($tr);
    var isEdit = soInlineIsEdit($tr);

    // No. PO Customer wajib terisi sebelum menyimpan detail (mode ADD)
    if (!isEdit && !soRequirePocust()) {
        return;
    }

    // Baris EDIT wajib memiliki uniqueid (identitas baris di database)
    if (isEdit && p.uniqueid === '') {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Baris detail tidak valid (uniqueid kosong). Muat ulang halaman lalu coba lagi.'
        });
        return;
    }

    if (!p.idbarang) {
        soInlineNotify('warning', 'ID Barang wajib dipilih');
        soInlineFocusItem($tr);
        return;
    }

    if (p.qty <= 0) {
        soInlineNotify('warning', 'Qty wajib diisi dan harus lebih besar dari 0');
        $tr.find('[data-field="qty"]').focus();
        return;
    }

    // Gudang (lokasi asal) wajib dipilih
    if (!p.idgudang) {
        soInlineNotify('warning', 'Gudang wajib dipilih');
        soInlineFocusGudang($tr);
        return;
    }

    // ETD / ETA memakai format dd-mm-yyyy (opsional)
    if (p.etd !== '' && !moment(p.etd, 'DD-MM-YYYY', true).isValid()) {
        soInlineNotify('warning', 'Format ETD harus dd-mm-yyyy');
        $tr.find('[data-field="etd"]').focus();
        return;
    }

    if (p.eta !== '' && !moment(p.eta, 'DD-MM-YYYY', true).isValid()) {
        soInlineNotify('warning', 'Format ETA harus dd-mm-yyyy');
        $tr.find('[data-field="eta"]').focus();
        return;
    }

    var docno = soInlineDocno();
    if (docno === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'No. Jurnal belum terbentuk'
        });
        return;
    }

    var formData = new FormData();
    salesOrderHeaderFormData().forEach(function (value, key) {
        formData.set(key, value);
    });

    formData.set('docno', docno);
    formData.set('idurut', p.idurut);
    formData.set('uniqueid', p.uniqueid);
    formData.set('idbarang', p.idbarang);
    formData.set('nmbarang', p.nmbarang);
    formData.set('grade', p.grade);
    formData.set('sizes', p.sizes);
    formData.set('cutlhmm', p.cutlhmm);
    formData.set('unitlh', p.unitlh);
    formData.set('nameitemcust', p.nameitemcust);
    formData.set('unit', p.unit);
    formData.set('idprincipal', p.idprincipal);
    formData.set('idgudang', p.idgudang);
    formData.set('idspec', p.idspec);
    formData.set('qty', p.qty);
    formData.set('harga', p.harga);
    formData.set('multidisc', p.multidisc);
    formData.set('nilai', p.nilai);
    formData.set('etd', p.etd);
    formData.set('eta', p.eta);
    formData.set('bomdesc', p.bomdesc);

    var $saveBtn = $tr.find('.so-inline-save').prop('disabled', true);

    $.ajax({
        url: HOST_URL + 'sales/postsales/saveSalesOrderDetail',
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
                    text: res.message || 'Data gagal disimpan'
                });
                return;
            }

            if (res.reload === true) {
                window.location.reload();
                return;
            }

            Swal.fire({
                icon: 'success',
                title: res.message || 'Data berhasil disimpan',
                toast: true,
                position: 'top-end',
                timer: 1600,
                timerProgressBar: true,
                showConfirmButton: false
            });

            soInlineRemoveRow();
            reload_table_salesorder_dtl();
            documentReadable();

            // Siapkan baris kosong berikutnya untuk input cepat (khusus mode ADD).
            // Focus langsung ke kotak pencarian Item (Select2) agar input
            // berikutnya bisa diketik tanpa klik.
            if (!isEdit) {
                soInlineAddRow(true);
            }
        },

        error: function (xhr) {
            console.error(xhr.responseText);
            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Terjadi kesalahan pada server (500)'
            });
        },

        complete: function () {
            $saveBtn.prop('disabled', false);
        }
    });
}

/* ===== EVENT BARIS INLINE ===== */

// Tombol toolbar detail (sebelumnya belum memiliki handler klik)
$(document).on('click', '#btnAddDetail', function () {
    btnInputDetail();
});

// Update memakai modal detail (New Batch/Spec tetap tersedia)
$(document).on('click', '#btnUpdateDetail', function () {
    var $draft = soInlineActiveRow();

    if ($draft.length && !soInlineIsEmpty($draft)) {
        Swal.fire({
            icon: 'info',
            title: 'Perhatian',
            text: 'Selesaikan atau batalkan baris input yang sedang aktif terlebih dahulu'
        });
        return;
    }

    if ($draft.length) {
        soInlineRemoveRow();
    }

    btnUpdateDetail();
});

$(document).on('click', '#btnDeleteDetail', function () {
    btnDeleteDetail();
});

// Tombol aksi per baris pada kolom Aksi (update / hapus), letak disamakan
// dengan grid inline PNM / PMK Barang.
$('#tabsalesorderdtl tbody').on('click', '.so-row-btn', function (e) {
    e.preventDefault();
    e.stopPropagation();

    var $btn = $(this);
    var $cb  = $btn.closest('tr').find('.row-check');

    if (!$cb.length) return;

    // Fokuskan pilihan pada baris ini saja agar update / hapus tepat sasaran
    $('#tabsalesorderdtl tbody .row-check').not($cb).prop('checked', false);
    $cb.prop('checked', true).trigger('change');

    if ($btn.hasClass('so-row-btn-edit')) {
        btnUpdateDetail();
    } else {
        btnDeleteDetail();
    }
});

// Tombol urutan (▲ / ▼) di kiri kotak pencarian DataTables:
// baris harus dicentang dulu (tepat satu) karena urutan memakai idurut_view.
$(document).on('click', '.so-dt-btn-up, .so-dt-btn-down', function (e) {
    e.preventDefault();

    var ids = getSelectedSalesOrderDetail();

    if (ids.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Centang satu baris detail terlebih dahulu sebelum memindahkan urutan'
        });
        return;
    }

    if (ids.length > 1) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Pemindahan urutan hanya untuk satu baris'
        });
        return;
    }

    soMoveDetailOrder(
        $.trim(String(ids[0])),
        $(this).hasClass('so-dt-btn-up') ? 'up' : 'down'
    );
});

// Klik pada pesan empty state detail = buka baris input inline
// (pola grid PNM / PMK Barang: empty state dapat diklik / Enter)
$(document).on('click', '#tabsalesorderdtl td.dataTables_empty', function () {
    btnInputDetail();
});


// Nilai dihitung ulang saat qty / harga berubah
$(document).on('input change', '#soInlineFoot [data-field="qty"], #soInlineFoot [data-field="harga"]', function () {
    soInlineRecalc($(this).closest('tr'));
});

$(document).on('click', '.so-inline-save', function () {
    soInlineSave($(this).closest('tr'));
});

$(document).on('click', '.so-inline-cancel', function () {
    soInlineRemoveRow();
});

// Enter = simpan baris, Esc = batalkan baris
$(document).on('keydown', '#soInlineFoot input, #soInlineFoot select', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();

        // Dropdown satuan: Enter memindahkan fokus ke Qty (belum menyimpan),
        // karena pengguna masih memilih satuan (pola grid PMK Barang).
        if ($(this).is('select[data-field="unit"]')) {
            $(this).closest('tr').find('[data-field="qty"]').focus();
            return;
        }

        // ETD / ETA: Enter = pilih tanggal dari kalender (tanggal aktif
        // diterapkan ke field) lalu pindah ke field berikutnya. Baris belum
        // disimpan agar field lain masih bisa dilengkapi.
        if ($(this).is('input.so-inline-date')) {
            var $date = $(this);
            var drp   = $date.data('daterangepicker');
            var typed = $.trim($date.val() || '');
            var $row  = $date.closest('tr');

            if (drp && drp.isShowing) {
                var validTyped = typed !== '' && moment(typed, 'DD-MM-YYYY', true).isValid();

                if (!validTyped && drp.startDate && typeof drp.startDate.isValid === 'function' && drp.startDate.isValid()) {
                    $date.val(drp.startDate.format('DD-MM-YYYY'));
                }

                $date.trigger('change');
                drp.hide();
            }

            // Pindah fokus berurutan: ETD -> ETA -> Gudang
            if ($date.is('[data-field="etd"]')) {
                $row.find('[data-field="eta"]').focus();
            } else if ($date.is('[data-field="eta"]')) {
                soInlineFocusGudang($row);
            }

            return;
        }

        soInlineSave($(this).closest('tr'));
    } else if (e.key === 'Escape') {
        e.preventDefault();
        soInlineRemoveRow();
    }
});








// CHECK ALL
$('#tabsalesorderdtl thead').on('change', '#checkAll', function () {
    const checked = this.checked;

    $('#tabsalesorderdtl tbody .row-check').prop('checked', checked);
});

// JIKA SALAH SATU ROW UNCHECK → CHECKALL MATI
$('#tabsalesorderdtl tbody').on('change', '.row-check', function () {
    const total = $('#tabsalesorderdtl tbody .row-check').length;
    const checked = $('#tabsalesorderdtl tbody .row-check:checked').length;

    $('#checkAll').prop('checked', total === checked);
});

$('#tabsalesorderdtl').on('draw.dt', function () {
    $('#checkAll').prop('checked', false);
});
function getSelectedSalesOrderDetail(){
    return $('#tabsalesorderdtl tbody .row-check:checked')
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




function resetSelect2Fields() {
    // Reset idprincipal
    $('[name="idprincipal"]').val(null).trigger('change');
    $('[name="idprincipal"]').empty();
    
    // Reset idgudang
    $('[name="idgudang"]').val(null).trigger('change');
    $('[name="idgudang"]').empty();
}



function setSelect2Ajax(selector, value, text) {
    if (!value) return;

    let option = new Option(text || value, value, true, true);
    $(selector).append(option).trigger('change');
}

let currentEditId = null;
function btnUpdateDetail(){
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
    resetSelect2Fields();

    $.ajax({
        url: HOST_URL + 'sales/postsales/get_salesorder_detail',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res){
            if(res.status){

                $('#idurut').val(res.data.idurut);
                $('#uniqueid').val(res.data.uniqueid);
                $('#bomdesc').val(res.data.bomdesc);
                // $('#descriptionpo').val(res.data.descriptionpo);
                $('#docno').val(res.data.docno);
                // $('#docnopomodal').val(res.data.docnopo);
                $('#idbarang').val(res.data.idbarang).prop('disabled',true);
                
                $('#nmbarang').val(res.data.nmbarang);
                $('#unit').val(res.data.unit);
                setJtsValue('[name="qty"]', convertToDbNumber(res.data.qty));
                // setJtsValue('[name="qtybonus"]', convertToDbNumber(res.data.qtybonus));
                setJtsValue('[name="harga"]', convertToDbNumber(res.data.harga));
                // setJtsValue('[name="volitem"]', convertToDbNumber(res.data.volitem));
                // setJtsValue('[name="biaya"]', convertToDbNumber(res.data.biaya));
                // setJtsValue('[name="biaya2"]', convertToDbNumber(res.data.biaya2));
                setJtsValue('[name="multidisc"]', convertToDbNumber(res.data.multidisc));
                setJtsValue('[name="nilai"]', convertToDbNumber(res.data.nilai));


                currentEditId = res.data.idurut;
                // $('#qty').val(res.data.qty);
                // $('#qtybonus').val(res.data.qtybonus);
                // $('#harga').val(res.data.harga);
                // $('#multidisc').val(res.data.multidisc);
                setSelect2Ajax('#idprincipal', res.data.idprincipal, res.data.idprincipal);
                setSelect2Ajax('#idspec', res.data.idspec, res.data.idspec);
                setSelect2Ajax('#idgudang', res.data.idgudang, res.data.idgudang);
                setSelect2Ajax('#idbarang', res.data.idbarang, res.data.idbarang);

                $('#modalDetailSalesOrderLabel').text('Update Sales Order Detail');
                $('#modalDetailSalesOrder').modal('show');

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
$('#modalDetailSalesOrder').on('hidden.bs.modal', function () {
    currentEditId = null;
});

$(document).on('input', '.form-control', function () {
    // Jika sedang dalam mode edit, gunakan currentEditId
    // if (currentEditId) {
        // Baca nilai qty, harga, dan multidisc
        let qty = parseFloat($('#qty').val().replace(/,/g, '')) || 0;
        let harga = parseFloat($('#harga').val().replace(/,/g, '')) || 0;
        let multidisc = parseFloat($('#multidisc').val().replace(/,/g, '')) || 0;
        
        // Hitung nilai awal (qty * harga)
        let nilaiAwal = qty * harga;
        
        // Hitung diskon
        let diskon = (nilaiAwal * multidisc) / 100;
        
        // Hitung nilai akhir setelah diskon
        let nilaiAkhir = nilaiAwal - diskon;
        
        // Format tanpa memaksa 4 angka desimal (10.0000 -> 10, 10.5000 -> 10.5)
        $('#nilai').val(nilaiAkhir === 0 ? '' : salesFormatNumber(nilaiAkhir, SALES_DECIMAL_DIGITS));
    // }
});

function btnDeleteDetail(){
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
            url: HOST_URL + 'sales/postsales/delete_salesorder_detail',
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

                    $('#tabsalesorderdtl').DataTable().ajax.reload(null,false);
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
$('#formSalesOrderdetail').bootstrapValidator({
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


function saveSalesOrderDetail() {

    // Validasi: gudang wajib dipilih sebelum detail disimpan
    var idgudang = $.trim($('#idgudang').val() || '');

    if (idgudang === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Gudang wajib dipilih'
        });

        var $gd = $('#idgudang');
        if ($gd.data('select2')) {
            $gd.select2('open');
        } else {
            $gd.focus();
        }

        return;
    }

    Swal.fire({
        title: 'Konfirmasi',
        text: 'Simpan data Sales Order Detail?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Simpan',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {

        if (!result.isConfirmed) return;

        let formData = new FormData(document.getElementById('formSalesOrderDetail'));

        // Data header (dipakai bersama dengan penyimpanan detail inline)
        salesOrderHeaderFormData().forEach(function (value, key) {
            formData.set(key, value);
        });

        // convert qty ke numeric DB
        let qty = $('#qty').val();
        // let qtybonus = $('#qtybonus').val();
        let harga = $('#harga').val();
        let multidisc = $('#multidisc').val();
        let nilai = $('#nilai').val();
        // let volitem = $('#volitem').val();
        // let biaya = $('#biaya').val();
        // let biaya2 = $('#biaya2').val();
        formData.set('qty', convertToDbNumber(qty));
        // formData.set('qtybonus', convertToDbNumber(qtybonus));
        formData.set('harga', convertToDbNumber(harga));
        formData.set('multidisc', convertToDbNumber(multidisc));
        formData.set('nilai', convertToDbNumber(nilai));
        // formData.set('volitem', convertToDbNumber(volitem));
        // formData.set('biaya', convertToDbNumber(biaya));
        // formData.set('biaya2', convertToDbNumber(biaya2));
        formData.set('bomdesc', $('#bomdesc').val());
        formData.set('uniqueid', $('#uniqueid').val());
        formData.set('idprincipal', $('#idprincipal').val());
        formData.set('idgudang', $('#idgudang').val());
        formData.set('idspec', $('#idspec').val());
        // formData.set('docnopo', $('#docnopo').val());
        
        // formData.set('descriptionpo', convertToDbNumber(qty));

        $.ajax({
            url: HOST_URL + 'sales/postsales/saveSalesOrderDetail',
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
                $('#modalDetailSalesOrder').modal('hide');
                $('#modalDetailSalesOrder').modal('hide');
                $('#formSalesOrderDetail')[0].reset();
                reload_table_salesorder_dtl();
                documentReadable()
                $('#formSalesOrderDetail')[0].reset();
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




function save_new_spec() {

    // =============================================
    // AMBIL DATA
    // =============================================

    const newbatch =
        $.trim(
            $('#newbatch').val() || ''
        ).toUpperCase();


    const idbarang =
        $.trim(
            $('[name="idbarang"]').val() || ''
        );


    // =============================================
    // VALIDASI BATCH
    // =============================================

    if (newbatch === '') {
        $('#newbatch').focus();
        alert(
            'Batch / Specification harus diisi.'
        );
        return;

    }


    // =============================================
    // VALIDASI BARANG
    // =============================================

    if (idbarang === '') {
        alert(
            'Item Barang belum dipilih.'
        );
        return;
    }


    // =============================================
    // DISABLE BUTTON AGAR TIDAK DOUBLE CLICK
    // =============================================

    $.ajax({
        type: 'POST',
        url:
            HOST_URL +
            'api/globalmodule/add_newbatch',
        dataType: 'json',
        data: {
            idbarang: idbarang,
            batch: newbatch
        },


        success: function (datax) {

            if (datax.status) {

                // =========================================
                // MASUKKAN KE INPUT SPEC LPB
                // =========================================

                $('#idspec')
                    .prop('disabled', false)
                    .prop('readonly', false)
                    .val(newbatch)
                    .trigger('change');


                // =========================================
                // TUTUP MODAL NEW SPEC
                // =========================================

                const modalElement =
                    document.getElementById(
                        'modalNewSpec'
                    );


                const modalInstance =
                    bootstrap.Modal.getInstance(
                        modalElement
                    );


                if (modalInstance) {
                    modalInstance.hide();
                }


                // =========================================
                // FOCUS KEMBALI KE SPEC
                // =========================================

                setTimeout(function () {
                    $('#idspec').focus();
                }, 300);


                // =========================================
                // NOTIFIKASI
                // =========================================

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text:
                        datax.messages ||
                        'Batch / Specification berhasil disimpan.'
                });
            } else {
                alert(
                    datax.messages ||
                    'Gagal menyimpan Batch / Specification.'
                );
            }
        },


        error: function (xhr) {
            console.error(
                xhr.responseText
            );
            alert(
                'Unable To Response Data'
            );
        }
    });

}
$("#idspec").select2({
    placeholder: "Silahkan pilih spek, click x untuk reset pilihan",
    allowClear: true,
    dropdownParent: $('#idspec').parent(),
    width:'100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_batch_item',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term,
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 30,
                _paramglobal_: "",
                _parameterx_: $('[name="idbarang"]').val(),
                term: params.term

            };

        },


        processResults: function (data, params) {
            params.page = params.page || 1;

            // =============================================
            // PASTIKAN VALUE SELECT2 = BATCH
            // =============================================

            var results = $.map(
                data.items || [],
                function (item) {
                    return {
                        id: item.batch,      // VALUE YANG DISIMPAN
                        text: item.batch,    // TEXT SELECT
                        batch: item.batch
                    };
                }
            );
            return {
                results: results,
                pagination: {
                    more:
                        (params.page * 30) <
                        (data.total_count || 0)
                }
            };
        },
        cache: false
    },
    escapeMarkup: function (markup) {
        return markup;
    },
    templateResult: formatBatch,
    templateSelection: formatBatchSelection

}).on("select2:select", function (e) {
    var data = e.params.data;
    console.log(
        'Batch dipilih:',
        data.batch
    );

}).on('select2:open', function() {
    setTimeout(function() {
        // Naikkan z-index PARENT (select2-container), bukan dropdown-nya
        $('.select2-container--open').css('z-index', 999999);
    }, 0);
})
.on('select2:close', function() {
    $(this).parent().css({
        'z-index': '',
        'position': ''
    });
});

/* Format Group */
function formatBatch(repo) {
    if (repo.loading) return repo.text;

    return "<div class='so-s2-main'>" + soS2Esc(repo.batch || repo.text) + "</div>";
}
function formatBatchSelection(repo) {
    return repo.batch || repo.text;
}


function new_spec() {

    // =============================================
    // RESET INPUT
    // =============================================

    $('#newbatch')
        .val('')
        .prop('disabled', false)
        .prop('readonly', false);


    // =============================================
    // OPEN MODAL BOOTSTRAP 5
    // =============================================

    const modalElement =
        document.getElementById('modalNewSpec');


    const modalNewSpec =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );


    modalNewSpec.show();


    // =============================================
    // FOCUS INPUT
    // =============================================

    modalElement.addEventListener(
        'shown.bs.modal',
        function () {

            $('#newbatch').focus();

        },
        {
            once: true
        }
    );

}


var defaultInitialLocation = '';
$("#idgudang").select2({
    placeholder: " -- Pilih Gudang Asal -- ",
    allowClear: true,
    width: '100%',
    dropdownParent: $('#idgudang').parent(),
    
    // minimumInputLength: 2, // only start searching when the user has input 3 or more characters
    maximumSelectionLength: 1,
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_mlocation',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 25,
                _paramglobal_: defaultInitialLocation,
                _parameterx_: defaultInitialLocation,
                term: params.term,
            };
        },
        processResults: function(data, params) {

            // var searchTerm = $("#idgudang").data("select2").$dropdown.find("input").val();
            // if (data.items.length === 1 && data.items[0].text === searchTerm) {
            //     var option = new Option(data.items[0].nmlocation, data.items[0].idlocation, true, true);
            //     $('#idgudang').append(option).trigger('change').select2("close");
            //     // manually trigger the `select2:select` event
            //     $('#idgudang').trigger({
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
        cache: true
    },
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatLocation, // omitted for brevity, see the source of this page
    templateSelection: formatLocationSelection // omitted for brevity, see the source of this page
}).on("change", function () {
   /*Sementara TUtup Location */
}).on('select2:open', function() {
    $(this).parent().css('z-index', 9999);
}).on('select2:close', function() {
    $(this).parent().css('z-index', '');
});
/* Format Group: dropdown menampilkan kode + nama gudang (untuk pencarian),
   field terpilih hanya menampilkan kode gudang */
function formatLocation(repo) {
    if (repo.loading) return repo.text;

    var kode = $.trim(repo.idlocation || repo.id || '');
    var nama = $.trim(repo.nmlocation || repo.text || '');

    if (kode === '') {
        kode = nama;
        nama = '';
    }

    if (nama === kode) {
        nama = '';
    }

    var markup = "<div class='so-s2-main so-select2-copy'>" + soS2Main(kode, nama) + "</div>";

    return markup;
}

function formatLocationSelection(repo) {
    // field terpilih: kode gudang saja (id sudah ter-trim dari server)
    return $.trim(repo.id || repo.idlocation || repo.text || '');
}


function formatPrincipal(repo) {
    if (repo.loading) return repo.text;

    return "<div class='so-s2-main'>" + soS2Main(repo.idprincipal, repo.nmprincipal || repo.text) + "</div>";
}
function formatPrincipalSelection(repo) {
    return repo.nmprincipal || repo.text;
}

// ======================= PEMBELIAN ==================================

//var defaultInitialGol = $("#newdept").val();
$("#idprincipal").select2({
    placeholder: "Ketik/Pilih Principal",
    allowClear: true,
    dropdownParent: $('#idprincipal').parent(),
    
    width: '100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_principal',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 25,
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
    templateResult: formatPrincipal, // omitted for brevity, see the source of this page
    templateSelection: formatPrincipalSelection // omitted for brevity, see the source of this page
}).on('select2:select', function (e) {
}).on('select2:open', function() {
    $(this).parent().css('z-index', 9999);
}).on('select2:close', function() {
    $(this).parent().css('z-index', '');
});

function btnInputDetail() {
    // Input detail inline pada tabel Detail Barang (pola grid PNM Barang)
    if (soInlineActiveRow().length) {
        soInlineFocusItem(soInlineActiveRow());
        return;
    }

    soInlineAddRow(true);
}




/* =========================================================
 * OPEN PRICE MENGIKUTI GRADE CUSTOMER
 * ---------------------------------------------------------
 * Flag open price tidak diinput manual: nilainya diturunkan
 * dari grade customer (sc_mst.gradecust.isopenprice).
 * Perubahan grade (customer terpilih / Change Grade Temp.)
 * disimpan ke dokumen draft lewat endpoint changeGradeTemp.
 * ========================================================= */

/* Normalisasi nilai flag dari server (YES/NO, 1/0, true/false) */
function soIsFlagTrue(value) {
    if (value === true) return true;
    if (value === false) return false;

    var text = $.trim((value === undefined || value === null ? '' : value).toString()).toUpperCase();

    return (text === 'YES' || text === 'TRUE' || text === 'T' || text === 'Y' || text === '1');
}

function soSetOpenPriceFlag(value) {
    var open = soIsFlagTrue(value);

    $('#isopenprice').prop('checked', open);
    $('#isopenpriceState').text(open ? 'YES' : 'NO');

    return open;
}

/* Sinkronkan grade -> open price (dan simpan ke draft bila header sudah ada) */
function soSyncGradeOpenPrice(grade, options) {
    options = (options === true) ? { notify: true } : (options || {});

    var tempGrade = $.trim((grade === undefined || grade === null
        ? ($('#gradecustomer').val() || '')
        : grade).toString()).toUpperCase();

    if (tempGrade === '') {
        soSetOpenPriceFlag('NO');
        return;
    }

    $.ajax({
        url: HOST_URL + 'sales/postsales/changeGradeTemp',
        type: 'POST',
        dataType: 'json',
        data: {
            docno: soInlineDocno(),
            grade: tempGrade
        },
        success: function (res) {
            if (!res || !res.success) {
                if (options.notify) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Grade tidak dapat disimpan',
                        text: (res && res.message) ? res.message : 'Terjadi kesalahan pada server'
                    });
                }
                return;
            }

            soSetOpenPriceFlag(res.isopenprice);

            if (options.notify) {
                Swal.fire({
                    icon: 'success',
                    title: 'Grade temp. diset',
                    html: 'Grade dokumen: <b>' + tempGrade + '</b><br>Open Price: <b>' + (res.isopenprice || 'NO') + '</b>',
                    timer: 1800,
                    showConfirmButton: false
                });
            }
        }
    });
}

/* Pindahkan urutan baris detail memakai idurut_view (tombol ▲ / ▼) */
function soMoveDetailOrder(uniqueid, direction) {
    if (!uniqueid) return;

    $.ajax({
        url: HOST_URL + 'sales/postsales/moveDetailOrder',
        type: 'POST',
        dataType: 'json',
        data: {
            uniqueid: uniqueid,
            direction: direction
        },
        success: function (res) {
            if (!res || !res.status) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Urutan tidak dapat diubah',
                    text: (res && res.message) ? res.message : 'Terjadi kesalahan pada server'
                });
                return;
            }

            reload_table_salesorder_dtl();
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
}

function formatCustomer(repo) {
    if (repo.loading) return repo.text;

    return "<div class='so-s2-main'>" + soS2Main(repo.kdcustomer, repo.nmcustomer || repo.text) + "</div>";
}
function formatCustomerSelection(repo) {
    return repo.nmcustomer || repo.text;
}

// ======================= PEMBELIAN ==================================

//var defaultInitialGol = $("#newdept").val();
$("#kdcustomer").select2({
    placeholder: "Ketik/Pilih Customer",
    allowClear: true,
    width: '100%',
    dropdownParent: $(document.body),
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_customer',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function(params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 25,
                _paramglobal_: '',
                _paramtype_: 'CUSTOMER',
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
    templateResult: formatCustomer, // omitted for brevity, see the source of this page
    templateSelection: formatCustomerSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    if (e.params && e.params.data) {
        var selectedData = e.params.data;
        
        $("#alamatcustomer").val(selectedData.alamat_kantor || '').prop('disabled', true);
        $("#gradecustomer").val(selectedData.grade || '').prop('readonly', true);
        $("#jthtempo").val(selectedData.jthtempo || '')
        // $("#phone").val(selectedData.phone || '').prop('disabled', true);

        // Open price mengikuti grade customer terpilih
        soSyncGradeOpenPrice(selectedData.grade || '');
    }
});

/* ------------- Customer Destination / Trader / End User -------------
   Sumber daftar: sc_mst.customer melalui api/globalmodule/list_customer.
   Nilai boleh dipilih dari daftar atau diketik manual (tags), sama
   seperti input pada Proforma Invoice. */
function soCustomerPick(selector, placeholder, customertype) {
    if (!$(selector).length) return;

    $(selector).select2({
        placeholder: placeholder,
        allowClear: true,
        tags: true,
        multiple: false,
        width: '100%',
        dropdownParent: $(document.body),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_customer',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term || '',
                    _page_: params.page || 1,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 20,
                    _paramglobal_: '',
                    _paramtype_: customertype || '',
                    _parameterx_: '',
                    term: params.term || ''
                };
            },
            processResults: function (data) {
                var results = $.map((data && data.items) ? data.items : [], function (item) {
                    var nm = $.trim(item.nmcustomer || '');

                    return {
                        id: nm,
                        text: nm,
                        kdcustomer: $.trim(item.kdcustomer || '')
                    };
                });

                return { results: results };
            },
            cache: true
        },
        escapeMarkup: function (markup) {
            return markup;
        },
        templateResult: function (repo) {
            if (repo.loading) return repo.text;

            return "<div class='so-s2-main'>" + soS2Main(repo.kdcustomer, repo.text) + "</div>";
        },
        templateSelection: function (repo) {
            return repo.text;
        }
    });
}

/* Tampilkan nilai tersimpan pada select (mode edit / reload header) */
function soCustomerPickValue(selector, value) {
    if (!$(selector).length) return;

    var val = $.trim((value || '').toString());

    if (val === '') return;

    if ($(selector).find('option').filter(function () { return String($(this).val()) === val; }).length === 0) {
        $(selector).append(new Option(val, val, true, true));
    }

    $(selector).val(val).trigger('change.select2');
}

/* ------------- TAMBAH CUSTOMER CEPAT (CUSTOMERTYPE) -------------
   Tombol + di samping field Customer / Customer Destination / Trader /
   End User membuka modal input customer. Kode customer dibuat otomatis
   oleh server: prefix tipe + nomor urut 4 digit. */
var SO_CUSTOMER_TYPE_LABEL = {
    CUSTOMER: 'Customer',
    CUSTDEST: 'Customer Destination',
    TRADER: 'Trader',
    ENDUSER: 'End User'
};

function soCustomerTypeLabel(type) {
    type = $.trim(String(type || '')).toUpperCase();
    return SO_CUSTOMER_TYPE_LABEL[type] || 'Customer';
}

function soQuickCustomerShowModal() {
    var modalEl = document.getElementById('modalQuickCustomer');
    if (!modalEl) return;

    if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else {
        $('#modalQuickCustomer').modal('show');
    }
}

function soQuickCustomerHideModal() {
    var modalEl = document.getElementById('modalQuickCustomer');
    if (!modalEl) return;

    if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    } else {
        $('#modalQuickCustomer').modal('hide');
    }
}

function soQuickCustomerLoadCode() {
    var type = $.trim(String($('#qc_customertype').val() || 'CUSTOMER')).toUpperCase();

    $('#qc_kdcustomer').val('');
    soQuickCustomerSetCodeInfo(false, '');

    $.ajax({
        url: HOST_URL + 'master/data/nextCustomerCode',
        type: 'POST',
        dataType: 'json',
        data: { customertype: type },
        success: function (res) {
            // Jangan timpa jika user sudah mengetik kode manual
            if (res && res.status && $.trim(String($('#qc_kdcustomer').val() || '')) === '') {
                $('#qc_kdcustomer').val(res.kdcustomer || '');
                soQuickCustomerCheckCode();
            }
        },
        error: function (xhr) {
            console.error('nextCustomerCode', xhr.responseText);
        }
    });
}

var soQuickCustomerCodeTimer = null;
var soQuickCustomerCodeValid = true;

function soQuickCustomerSetCodeInfo(exists, message) {
    var $info = $('#qc_kdcustomer_info');
    var $btn = $('#btnSaveQuickCustomer');
    var hasMessage = $.trim(String(message || '')) !== '';

    $info.removeClass('text-success text-danger');

    if (!hasMessage) {
        $info.text('');
    } else {
        $info.text(message).addClass(exists ? 'text-danger' : 'text-success');
    }

    soQuickCustomerCodeValid = !exists;
    $btn.prop('disabled', !!exists);
}

function soQuickCustomerCheckCode() {
    var code = $.trim(String($('#qc_kdcustomer').val() || '')).toUpperCase();
    $('#qc_kdcustomer').val(code);

    if (code === '') {
        soQuickCustomerSetCodeInfo(false, '');
        return;
    }

    $.ajax({
        url: HOST_URL + 'master/data/checkCustomerCode',
        type: 'POST',
        dataType: 'json',
        data: {
            kdcustomer: code,
            customertype: $('#qc_customertype').val()
        },
        success: function (res) {
            if (!res || !res.status) return;

            // Abaikan hasil lama bila user sudah mengganti kode
            var current = $.trim(String($('#qc_kdcustomer').val() || '')).toUpperCase();
            if (current !== $.trim(String(res.kdcustomer || '')).toUpperCase()) return;

            if (res.exists) {
                soQuickCustomerSetCodeInfo(true, 'Kode customer ' + code + ' sudah ada / sudah digunakan');
            } else {
                soQuickCustomerSetCodeInfo(false, 'Kode customer ' + code + ' tersedia');
            }
        },
        error: function (xhr) {
            console.error('checkCustomerCode', xhr.responseText);
        }
    });
}

$(document).on('input', '#qc_kdcustomer', function () {
    var $el = $(this);
    var code = String($el.val() || '');

    if (code.length > 8) {
        $el.val(code.substring(0, 8));
    }

    soQuickCustomerSetCodeInfo(false, '');
    clearTimeout(soQuickCustomerCodeTimer);
    soQuickCustomerCodeTimer = setTimeout(soQuickCustomerCheckCode, 400);
});

$(document).on('blur', '#qc_kdcustomer', function () {
    clearTimeout(soQuickCustomerCodeTimer);
    soQuickCustomerCheckCode();
});

$(document).on('click', '.so-btn-add-customer', function () {
    var $btn = $(this);
    var type = $.trim(String($btn.data('customertype') || 'CUSTOMER')).toUpperCase();

    $('#qc_customertype').val(type);
    $('#qc_target').val($btn.data('target') || '');
    $('#qc_customertype_text').val(type + ' - ' + soCustomerTypeLabel(type));
    $('#modalQuickCustomerLabel').text('Tambah ' + soCustomerTypeLabel(type));

    $('#qc_nmcustomer').val('');
    $('#qc_alamat_kantor').val('');
    $('#qc_phone').val('');
    $('#qc_email').val('');
    $('#qc_npwp').val('');
    $('#qc_jthtempo').val('');

    soQuickCustomerLoadCode();
    soQuickCustomerShowModal();

    setTimeout(function () { $('#qc_nmcustomer').trigger('focus'); }, 300);
});

function soQuickCustomerSelect(target, item) {
    var $target = $(target);
    if (!$target.length) return;

    var type = $.trim(String(item.customertype || $('#qc_customertype').val() || 'CUSTOMER')).toUpperCase();
    var kdcustomer = $.trim(String(item.kdcustomer || ''));
    var nmcustomer = $.trim(String(item.nmcustomer || ''));

    if (type === 'CUSTOMER') {
        // nilai select kdcustomer = kode customer, label = nama customer
        var option = new Option(nmcustomer, kdcustomer, true, true);
        $(option).data('customer-data', item);
        $target.append(option).trigger('change');

        $('#alamatcustomer').val(item.alamat_kantor || '').prop('disabled', true);
        $('#gradecustomer').val(item.grade || '').prop('readonly', true);
        setJtsValue('[name="jthtempo"]', convertToDbNumber(item.jthtempo));

        if (typeof soSyncGradeOpenPrice === 'function') {
            soSyncGradeOpenPrice(item.grade || '');
        }
    } else {
        // nilai select destination / trader / end user = nama customer
        if ($target.find('option').filter(function () { return String($(this).val()) === nmcustomer; }).length === 0) {
            $target.append(new Option(nmcustomer, nmcustomer, true, true));
        }
        $target.val(nmcustomer).trigger('change');
    }

    $target.trigger({ type: 'select2:select', params: { data: item } });
}

$(document).on('click', '#btnSaveQuickCustomer', function () {
    var $btn = $(this);
    var type = $.trim(String($('#qc_customertype').val() || 'CUSTOMER')).toUpperCase();
    var target = $('#qc_target').val();
    var nmcustomer = $.trim(String($('#qc_nmcustomer').val() || ''));
    var kdcustomer = $.trim(String($('#qc_kdcustomer').val() || '')).toUpperCase();

    if (nmcustomer === '') {
        Swal.fire('Warning', 'Nama customer wajib diisi', 'warning');
        $('#qc_nmcustomer').trigger('focus');
        return;
    }

    // Kode customer opsional: kosong = otomatis, maksimal 8 karakter
    if (kdcustomer !== '' && kdcustomer.length > 8) {
        Swal.fire('Warning', 'Kode customer maksimal 8 karakter', 'warning');
        $('#qc_kdcustomer').trigger('focus');
        return;
    }

    if (!soQuickCustomerCodeValid) {
        Swal.fire('Warning', 'Kode customer sudah ada / sudah digunakan', 'warning');
        $('#qc_kdcustomer').trigger('focus');
        return;
    }

    $btn.prop('disabled', true);

    $.ajax({
        url: HOST_URL + 'master/data/quickAddCustomer',
        type: 'POST',
        dataType: 'json',
        data: {
            customertype: type,
            kdcustomer: kdcustomer,
            nmcustomer: nmcustomer,
            alamat_kantor: $('#qc_alamat_kantor').val(),
            phone: $('#qc_phone').val(),
            email: $('#qc_email').val(),
            npwp: $('#qc_npwp').val(),
            jthtempo: (typeof convertToDbNumber === 'function')
                ? convertToDbNumber($('#qc_jthtempo').val())
                : $('#qc_jthtempo').val()
        },
        success: function (res) {
            if (!res || !res.status) {
                var msg = (res && res.messages) ? res.messages : 'Data customer gagal disimpan';

                // Tandai kode tidak tersedia agar tombol simpan terkunci
                if (/sudah\s+(ada|digunakan)/i.test(msg)) {
                    soQuickCustomerSetCodeInfo(true, 'Kode customer ' + kdcustomer + ' sudah ada / sudah digunakan');
                }

                Swal.fire('Gagal', msg, 'error');
                return;
            }

            soQuickCustomerSelect(target, res.items || {});
            soQuickCustomerHideModal();

            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: res.messages || 'Customer berhasil ditambahkan',
                timer: 1600,
                showConfirmButton: false
            });
        },
        error: function (xhr) {
            console.error('quickAddCustomer', xhr.responseText);
            Swal.fire('Server Error', 'Terjadi kesalahan pada server (' + xhr.status + ')', 'error');
        },
        complete: function () {
            $btn.prop('disabled', !soQuickCustomerCodeValid);
        }
    });
});

$(function () {
    soCustomerPick('#customerdestination', 'Cari / ketik customer destination', 'CUSTDEST');
    soCustomerPick('#trader', 'Cari / ketik trader', 'TRADER');
    soCustomerPick('#enduser', 'Cari / ketik end user', 'ENDUSER');
});


let currentKodeSuffix = '';

$('#cabang').on('change', function () {
    if (skipRoleChange) return; // skip

    let idbranch = $(this).val();

    if(idbranch){
        $.ajax({
                url: HOST_URL + '/sales/postsales/getBranchInfoSalesOrder',
                method: 'GET',
                data: { idbranch: idbranch },
                dataType: 'json',
                success: function (res) {
                    if (!res.success) {
                        Swal.fire('Error', res.message, 'warning');
                        return;
                    }

                    currentKodeSuffix = res.kode_suffix; // PT / PA / PB
                    $('#infix').val(res.infix);          // YYMM
                    var prefix = res.prefix;
                    $('#prefix').val(prefix);
                    loadNextSuffixSO()

                    var infix = (res.infix || '').toString();
                    if (infix.length === 4) {
                        $('#docdate').prop('disabled', false);
                        var yy = infix.substring(0,2);
                        var mm = infix.substring(2,4);
                        var year = 2000 + parseInt(yy,10);
                        var month = parseInt(mm,10) - 1; // moment month index

                        // Gunakan logindate dari response sebagai default
                        var logindate = res.logindate ? moment(res.logindate, 'DD-MM-YYYY') : moment();
                        
                        // Pastikan logindate dalam range bulan infix
                        var startDate = moment([year, month, 1]);
                        var endDate = moment(startDate).endOf('month');
                        
                        // Jika logindate dalam range, gunakan logindate,否则 gunakan startDate
                        var selectedDate = logindate.isBetween(startDate, endDate, 'day', '[]') 
                            ? logindate 
                            : startDate;

                        var $el = $('#docdate');
                        var drp = $el.data('daterangepicker');

                        if (drp) {
                            // update limits & selected date
                            drp.minDate = startDate;
                            drp.maxDate = endDate;
                            drp.setStartDate(selectedDate);
                            drp.setEndDate(selectedDate);
                        } else {
                            // fallback: (re)initialize with limits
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
                            // rebind handlers
                            $el.on('apply.daterangepicker', function(ev, picker) {
                                $(this).val(picker.startDate.format('DD-MM-YYYY'));
                                // Trigger change untuk update kurs
                                $(this).trigger('change');
                            });
                            $el.on('cancel.daterangepicker', function(ev, picker) {
                                $(this).val('');
                                // Trigger change untuk reset kurs
                                $(this).trigger('change');
                            });
                        }

                        // isi input dengan selectedDate
                        $el.val(selectedDate.format('DD-MM-YYYY'));
                    }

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
                }
            });
    }
    
});


function loadNextSuffixSO() {
    
    let prefix = $.trim($('#prefix').val()).toUpperCase();
    let infix = $.trim($('#infix').val());

    if (!prefix || !infix || !currentKodeSuffix) return;

    $.ajax({
        url: HOST_URL + '/sales/postsales/getNextSuffixSalesOrder',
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
    loadNextSuffixSO();
});


function cleanSuffix(value) {
    return String(value || '')
        .trim()
        .toUpperCase()
        .replace(/[^A-Z0-9]/g, '')
        .substring(0, 6);
}



/* =========================================================
 * CABANG / JOB mengikuti session user login
 * - User cabang "01 JATIM TAMAN STEEL" => boleh memilih cabang lain
 * - User PLAN 1 / PLAN 2 (PLANT I / PLANT II) => terkunci ke cabang session
 *   (nilai & lock diisi oleh sales_branch_autofill.js)
 * ========================================================= */
var canChooseBranch = ($('#cabang').attr('data-can-choose-branch') || '0').toString() === '1';
var lockBranch      = !canChooseBranch;

var defaultInitialBranch = '';
$("#cabang").select2({
    placeholder: "Type/ Choose your Branch",
    allowClear: !lockBranch,
    disabled: lockBranch,
    width: '100%',
    dropdownParent: $(document.body),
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
                _perpage_: 25,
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

    return "<div class='so-s2-main'>" + soS2Main(repo.idbranch, repo.nmbranch || repo.text) + "</div>";
}
function formatBranchSelection(repo) {
    return repo.nmbranch || repo.text;
}

/* =========================================================
 * NO. DP (dropdown)
 * Belum ada master No. DP, sehingga dropdown bersifat
 * searchable + tetap bisa diketik nilai baru (tags).
 * Nilai dikirim ke server lewat fd.set('nodp', ...).
 * ========================================================= */
$("#nodp").select2({
    placeholder: "No. DP",
    allowClear: true,
    tags: true,
    width: '100%',
    dropdownParent: $(document.body),
    createTag: function (params) {
        var term = $.trim((params.term || '')).toUpperCase();

        if (term === '') {
            return null;
        }

        return {
            id: term,
            text: term,
            newTag: true
        };
    }
});


/* =========================================================
 * CHANGE GRADE TEMP.
 * Mengubah grade customer untuk dokumen ini (sementara).
 * Nilai disimpan ke field #gradecustomer yang sudah dipakai
 * saat simpan header (gradecustomer), tanpa mengubah master.
 * ========================================================= */
$(document).on('click', '#btnChangeGradeTemp', function () {
    var currentGrade = $.trim(($('#gradecustomer').val() || '').toString());

    Swal.fire({
        title: 'Change Grade Temp.',
        input: 'text',
        inputLabel: 'Temp. Grade',
        inputValue: currentGrade,
        inputPlaceholder: 'Temp. Grade',
        inputAttributes: {
            maxlength: 30,
            autocapitalize: 'characters',
            autocomplete: 'off'
        },
        showCancelButton: true,
        confirmButtonText: 'Simpan',
        cancelButtonText: 'Batal',
        inputValidator: function (value) {
            if (!$.trim(value || '')) {
                return 'Temp. Grade wajib diisi';
            }
        }
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        var newGrade = $.trim(result.value || '').toUpperCase();

        $('#gradecustomer').val(newGrade);

        // Simpan grade ke dokumen draft + sinkronkan flag open price
        soSyncGradeOpenPrice(newGrade, true);
    });
});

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
                _perpage_: 25,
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





    tableSalesOrderTrx();
    tableSalesOrderApprvTrx();
    // tablePOApprvTrx();
    tableSalesOrderDetail();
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

/* =====================================================================
 * Select2: saat dropdown dibuka (klik mouse maupun keyboard), fokus
 * langsung masuk ke kotak pencarian sehingga admin bisa langsung
 * mengetik tanpa perlu menggerakkan mouse.
 * ===================================================================== */

/* Ambil kotak pencarian milik instance Select2 dari elemen <select> aslinya */
function soSelect2SearchField($select) {
    if (!$select || !$select.length) return $();

    var s2 = $select.data('select2');
    var $search = $();

    if (s2 && s2.dropdown && s2.dropdown.$search && s2.dropdown.$search.length) {
        $search = s2.dropdown.$search;
    }

    if (!$search.length) {
        $search = $select.next('.select2-container').find('.select2-search__field');
    }

    return $search.filter(':visible').first();
}

function soSelect2FocusSearch($select) {
    if (!$select || !$select.length) return;

    var s2 = $select.data('select2');

    // Jangan fokus bila dropdown sudah tertutup / elemen sudah dihapus
    if (!s2 || (typeof s2.isOpen === 'function' && !s2.isOpen())) return;

    var $search = soSelect2SearchField($select);

    if (!$search.length) {
        $search = $('.select2-container--open .select2-search__field').filter(':visible').last();
    }

    if (!$search.length) return;

    var el = $search[0];

    // Sudah fokus (mis. user sudah mengklik kotak pencarian): jangan ganggu kursor
    if (document.activeElement === el) return;

    try {
        el.focus({ preventScroll: true });
    } catch (err) {
        $search.trigger('focus');
    }

    // Letakkan kursor di akhir teks pencarian (tidak menyeleksi isi lama)
    try {
        var len = String(el.value || '').length;

        if (typeof el.setSelectionRange === 'function') {
            el.setSelectionRange(len, len);
        }
    } catch (err) {
        // abaikan (browser lama)
    }
}

$(document).on('select2:open', function (e) {
    var $select = $(e.target);

    // Sebagian browser memindahkan fokus lagi ke elemen Select2 setelah
    // event click selesai, jadi fokus kotak pencarian dicoba beberapa kali.
    [0, 60, 150, 300, 500].forEach(function (ms) {
        setTimeout(function () {
            soSelect2FocusSearch($select);
        }, ms);
    });
});

/* =====================================================================
 * Select2: teks hasil pilihan bisa diseleksi & dicopy (Ctrl+C).
 * Dipakai untuk kode idbarang / idgudang yang hanya menampilkan kode.
 * ===================================================================== */
(function () {
    /* Saat user men-drag teks di dropdown, jangan langsung memilih option
       supaya teks tetap terseleksi dan bisa dicopy. */
    document.addEventListener('mouseup', function (e) {
        var opt = (e.target && e.target.closest) ? e.target.closest('.select2-results__option') : null;

        if (!opt || !window.getSelection) {
            return;
        }

        var sel = window.getSelection();

        if (!sel || sel.isCollapsed || $.trim(String(sel)) === '') {
            return;
        }

        var anchor = sel.anchorNode;

        if (!anchor || !opt.contains(anchor.nodeType === 1 ? anchor : anchor.parentNode)) {
            return;
        }

        e.stopPropagation();
    }, true);

    /* Ctrl+C / Cmd+C di area select2: salin teks yang sedang terseleksi. */
    $(document).on('keydown', function (e) {
        if (!(e.ctrlKey || e.metaKey) || String(e.key).toLowerCase() !== 'c') {
            return;
        }

        if (!$(e.target).closest('.select2-container, .select2-dropdown').length) {
            return;
        }

        if (!window.getSelection) {
            return;
        }

        var text = $.trim(String(window.getSelection()));

        if (text === '') {
            return;
        }

        e.preventDefault();

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text);
            return;
        }

        var $tmp = $('<textarea>')
            .val(text)
            .css({ position: 'fixed', top: '-1000px', left: '-1000px' })
            .appendTo('body');

        $tmp[0].select();
        document.execCommand('copy');
        $tmp.remove();
    });
})();

/* =========================================================================
 * EDIT INLINE (menggantikan modal "Update Sales Order Detail")
 * -------------------------------------------------------------------------
 * Baris yang dicentang (tombol Update / pensil / Ctrl+E) dibuka kembali
 * sebagai baris input di tfoot #tabsalesorderdtl — sama seperti input inline
 * ADD — lalu disimpan lewat sales/postsales/saveSalesOrderDetail (mode EDIT).
 * ========================================================================= */

function soInlineIsEdit($tr) {
    return !!($tr && $tr.length && String($tr.data('mode') || '') === 'EDIT');
}

/* Tanggal DB (Y-m-d) -> tampilan dd-mm-yyyy */
function soInlineDateDisplay(value) {
    var s = String(value || '').substring(0, 10);
    if (s === '') { return ''; }

    var p = s.split('-');
    return (p.length === 3) ? (p[2] + '-' + p[1] + '-' + p[0]) : s;
}

/* Isi select2 baris edit tanpa menunggu AJAX */
function soInlineSetRowSelect($sel, value, text) {
    if (!$sel || !$sel.length) return;

    value = $.trim(value === undefined || value === null ? '' : String(value));

    if (value === '' || value.toUpperCase() === 'NULL') {
        $sel.val(null).trigger('change');
        return;
    }

    if ($sel.find('option').filter(function () { return $(this).val() === value; }).length === 0) {
        $sel.append(new Option(text || value, value, true, true));
    }

    $sel.val(value).trigger('change');
}

/* Bangun panel EDIT inline (gaya sama dengan panel input ADD) */
function soInlineAddEditRow(data) {
    var $foot = soInlineFoot();
    if (!$foot.length || !data) return $();

    var idbarang  = $.trim(String(data.idbarang || ''));
    var nmbarang  = $.trim(String(data.nmbarang || ''));
    var unit      = $.trim(String(data.unit || ''));
    var soNumHint = 'Gunakan titik (.) untuk desimal, maksimal 4 angka di belakang koma';

    var $unitSelect = $('<select class="form-control so-inline-unit" data-field="unit" style="width:100%" disabled></select>');
    $unitSelect.append(new Option(unit, unit, true, true));

    var $grid = $('<div class="so-inline-grid"></div>')
        .append(soInlineField('ID Barang', $('<input type="text" class="form-control" readonly tabindex="-1" title="ID barang tidak dapat diubah">').val(idbarang)))
        .append(soInlineField('Nama Barang', $('<input type="text" class="form-control" data-field="nmbarang" readonly tabindex="-1" title="Nama barang mengikuti master">').val(nmbarang), 'so-if-span2'))
        .append(soInlineField('Grade', '<input type="text" class="form-control" data-field="grade" maxlength="50" placeholder="Grade" style="text-transform:uppercase">'))
        .append(soInlineField('Sizes', '<input type="text" class="form-control" data-field="sizes" maxlength="50" placeholder="Sizes" style="text-transform:uppercase">'))
        .append(soInlineField('Cut L (mm)', '<input type="text" class="form-control jaccseparator text-end" data-field="cutlhmm" placeholder="0" inputmode="decimal" title="' + soNumHint + '">'))
        .append(soInlineField('Unit L', '<input type="text" class="form-control" data-field="unitlh" maxlength="20" value="MM" readonly tabindex="-1" title="Unit L otomatis MM">'))
        .append(soInlineField('Nama Item (PO)', '<input type="text" class="form-control" data-field="nameitemcust" maxlength="100" placeholder="Nama item (PO)" style="text-transform:uppercase">', 'so-if-span2'))
        .append(soInlineField('Spec / Batch', '<select class="so-inline-spec" style="width:100%"></select>'))
        .append(soInlineField('Satuan', $unitSelect))
        .append(soInlineField('Qty', '<input type="text" class="form-control jaccseparator text-end" data-field="qty" placeholder="0" inputmode="decimal" title="' + soNumHint + '">'))
        .append(soInlineField('Harga', '<input type="text" class="form-control jaccseparator text-end" data-field="harga" placeholder="0" inputmode="decimal" title="' + soNumHint + '">'))
        .append(soInlineField('Nilai', '<input type="text" class="form-control text-end" data-field="nilai" readonly tabindex="-1" placeholder="0" title="Nilai dihitung otomatis (Qty x Harga - Multi Disc)">'))
        .append(soInlineField('ETD', '<input type="text" class="form-control so-inline-date" data-field="etd" placeholder="dd-mm-yyyy" maxlength="10" autocomplete="off">'))
        .append(soInlineField('ETA', '<input type="text" class="form-control so-inline-date" data-field="eta" placeholder="dd-mm-yyyy" maxlength="10" autocomplete="off">'))
        .append(soInlineField('Gudang', '<select class="so-inline-gudang" style="width:100%"></select>'))
        .append(soInlineField('BOM Description', '<input type="text" class="form-control" data-field="bomdesc" maxlength="200" placeholder="BOM Description" style="text-transform:uppercase">', 'so-if-span3'));

    var $panel = $('<div class="so-inline-panel"></div>')
        .append($grid)
        .append($('<input type="hidden" data-field="multidisc">').val(convertToDbNumber(data.multidisc || 0)))
        .append(soInlinePanelHead('Edit Barang', 'fa-pencil', '#d97706'));

    var $tr = $('<tr class="so-inline-row table-info"></tr>')
        .append($('<td colspan="18" class="so-inline-panel-cell"></td>').append($panel));

    $tr.attr('data-mode', 'EDIT');
    $tr.data('mode', 'EDIT');
    $tr.data('idurut', data.idurut || '');
    $tr.data('uniqueid', data.uniqueid || '');
    $tr.data('idbarang', idbarang);

    $foot.append($tr);

    soInlineApplyEditValues($tr, data);

    return $tr;
}

/* Inisialisasi select2/datepicker + isi nilai pada baris edit */
function soInlineApplyEditValues($tr, data) {
    if (!$tr || !$tr.length) return;

    var idgudang = $.trim(String(data.idgudang || ''));
    var idspec   = $.trim(String(data.idspec || ''));

    soInlineInitSelects($tr);   /* spec + gudang (select item tidak ada pada baris edit) */
    soInlineInitDate($tr);

    soInlineSetRowSelect($tr.find('select.so-inline-spec'), idspec, idspec);
    soInlineSetRowSelect($tr.find('select.so-inline-gudang'), idgudang, idgudang);

    $tr.find('[data-field="grade"]').val($.trim(String(data.grade || '')).toUpperCase());
    $tr.find('[data-field="sizes"]').val($.trim(String(data.sizes || '')).toUpperCase());
    soInlineSetNum($tr.find('[data-field="cutlhmm"]'), data.cutlhmm);
    $tr.find('[data-field="unitlh"]').val($.trim(String(data.unitlh || '')).toUpperCase() || 'MM');
    $tr.find('[data-field="nameitemcust"]').val($.trim(String(data.nameitemcust || '')).toUpperCase());

    soInlineSetNum($tr.find('[data-field="qty"]'), data.qty);
    soInlineSetNum($tr.find('[data-field="harga"]'), data.harga);
    soInlineSetNum($tr.find('[data-field="nilai"]'), data.nilai);
    $tr.find('[data-field="etd"]').val(soInlineDateDisplay(data.etd));
    $tr.find('[data-field="eta"]').val(soInlineDateDisplay(data.eta));
    $tr.find('[data-field="bomdesc"]').val($.trim(data.bomdesc || ''));

    soInlineRecalc($tr);
    soInlineSyncEmptyState();

    if ($tr[0] && typeof $tr[0].scrollIntoView === 'function') {
        $tr[0].scrollIntoView({ block: 'nearest' });
    }

    setTimeout(function () {
        $tr.find('[data-field="qty"]').focus().select();
    }, 60);
}


/* Ambil data baris lalu buka baris edit inline (tanpa modal) */
function soInlineOpenEdit(uniqueid) {
    uniqueid = $.trim(String(uniqueid || ''));
    if (uniqueid === '') return;

    var $open = soInlineActiveRow();

    if ($open.length) {
        if (!soInlineIsEmpty($open)) {
            Swal.fire({
                icon: 'info',
                title: 'Perhatian',
                text: 'Selesaikan atau batalkan baris input yang sedang aktif terlebih dahulu'
            });
            return;
        }

        soInlineRemoveRow();
    }

    $.ajax({
        url: HOST_URL + 'sales/postsales/get_salesorder_detail',
        type: 'GET',
        data: { id: uniqueid },
        dataType: 'json',
        success: function (res) {
            if (!res || !res.status) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: (res && res.message) ? res.message : 'Data tidak ditemukan'
                });
                return;
            }

            soInlineAddEditRow(res.data);

            // sorot baris asli yang sedang diedit
            var $grid = $('#tabsalesorderdtl tbody');
            $grid.find('tr').removeClass('row-active');
            $grid.find('.row-check').filter(function () {
                return String($(this).val()) === uniqueid;
            }).closest('tr').addClass('row-active');
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Data detail tidak dapat dimuat'
            });
        }
    });
}

/* Tombol + / Ctrl+Q / Alt+N: hanya membuka baris ADD (bukan saat baris edit aktif) */
function btnInputDetail() {
    var $open = soInlineActiveRow();

    if ($open.length) {
        if (soInlineIsEdit($open)) {
            Swal.fire({
                icon: 'info',
                title: 'Perhatian',
                text: 'Selesaikan atau batalkan baris edit terlebih dahulu'
            });
            return;
        }

        soInlineFocusItem($open);
        return;
    }

    soInlineAddRow(true);
}

/* Tombol Update / pensil / Ctrl+E: edit inline (menggantikan modal) */
function btnUpdateDetail() {
    var ids = (typeof getSelectedSalesOrderDetail === 'function')
        ? getSelectedSalesOrderDetail()
        : [];

    if (ids.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Pilih satu data yang akan diupdate'
        });
        return;
    }

    if (ids.length > 1) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Update hanya boleh satu data'
        });
        return;
    }

    soInlineOpenEdit(ids[0]);
}

