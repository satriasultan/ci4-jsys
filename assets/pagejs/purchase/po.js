var save_method; //for save method string
var table;
var initTable;
//"use strict";

function tablePOTrx(){
    var initTable = function () {
        var table = $('#tablepoTrx');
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
                "url": HOST_URL + 'purchase/trans/list_po',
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

function reload_tablePOTrx()
{
    var table = $('#tablepoTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
}


function tablePOApprvTrx(){
    var initTable = function () {
        var table = $('#tablepoapprvTrx');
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
                "url": HOST_URL + 'purchase/trans/list_po_apprv',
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
                    "targets": [ 0, -1 ], //last column
                    "orderable": false, //set not orderable
                },
            ],

            "drawCallback": function () {
                // Setelah tabel reload (mis. setelah approve/disapprove),
                // perbarui jumlah badge dari endpoint khusus.
                loadPendingCount();
            },

        });

    };


    return initTable();
}

function reload_tablePOApprvTrx()
{
    var table = $('#tablepoapprvTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
}

// Ambil jumlah "Belum Approve" (FINAL USER) langsung dari server agar badge
// #pending-count tidak bergantung pada recordsTotal DataTable (yang untuk PO
// mencakup status lain selain FINAL USER).
function loadPendingCount()
{
    $.ajax({
        url: HOST_URL + 'purchase/trans/count_po_apprv',
        type: 'POST',
        dataType: 'json',
        success: function (res) {
            var total = 0;

            if (res && res.count !== undefined) {
                total = res.count;
            }

            if ($('#pending-count').length) {
                $('#pending-count').text(total || 0);
            }
        },
        error: function () {
            // Jika request gagal, biarkan nilai badge yang sedang tampil.
        }
    });
}

$('#btn-filter-tx').click(function(){ //button filter event click
    var table = $('#tablepoTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});
$('#btn-reset-tx').click(function(){ //button reset event click
    $('#form-filter')[0].reset();
    var table = $('#tablepoTrx');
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
        url: HOST_URL + 'purchase/trans/showing_potemp',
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
            defaultInitialPP = prefixParts[2].substring(0, 2);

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

                $('[name="kdsupplier"]').append(option).trigger('change');
                $("#nmsupplier").val(supplierData.nmsupplier); //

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

                if (!poHeaderLocked) {
                    $('[name="kurs"]').prop('readonly', false);
                }
                // $("#phone").val(data.phone).prop('readonly', true);
            });
            skipRoleChange = true;
            $('[name="docdate"]').val(moment(json.dataTables.items[0].docdate).format('DD-MM-YYYY'));
            $('[name="senddate"]').val(moment(json.dataTables.items[0].senddate).format('DD-MM-YYYY'));

            if (prefixParts[0]) {
                // Ambil nilai senddate yang sudah di-set
                const senddateValue = $('[name="senddate"]').val();
                setupEstpakai(prefixParts[0], senddateValue);
            }


            // $('[name="senddate"]').val(json.dataTables.items[0].senddate);
            setJtsValue('[name="jthtempo"]', convertToDbNumber(json.dataTables.items[0].jthtempo));
            setJtsValue('[name="kurs"]', convertToDbNumber(json.dataTables.items[0].kurs));
            $('[name="isinclusive"]').prop(
                'checked',
                $.trim((json.dataTables.items[0].isinclusive || '')).toUpperCase() === 'YES'
            );
            // $('[name="jthtempo"]').val(json.dataTables.items[0].jthtempo);
            $('[name="alamatsupplier"]').val(json.dataTables.items[0].alamatsupplier);
            $('[name="alamatkirim"]').val(json.dataTables.items[0].alamatkirim);
            // $('[name="isinclusive"]').val(json.dataTables.items[0].isinclusive);
            $('[name="keterangan"]').val(json.dataTables.items[0].keterangan);
            $('[name="syarat"]').val(json.dataTables.items[0].syarat);

            var docnoUMB = (json.dataTables.items[0].docnoumb || '').trim();
            if(docnoUMB === ''){
                $('#btnDP').prop('disabled', false);
                $('#btnDPWrapper').attr('title','Create Down Payment');
            }else{
                $('#btnDP').prop('disabled', true);
                $('#btnDPWrapper').attr('title','PO sudah ada Down Payment');
            }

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
            // kunci header PO kalau detail sudah terisi
            applyPOHeaderLock();
        },
        error: function (jqXHR, textStatus, errorThrown)
        {
            console.log("Failed To Loading Data");
            $("#loadMe").modal("hide");
        }
    });

    $("#loadMe").modal("hide");
}
/* ============================================================
 * LOCK HEADER PO
 * ------------------------------------------------------------
 * Ketika detail PO sudah terisi, seluruh field pada card
 * "Input Purchase Order" tidak boleh diubah lagi.
 * Yang tetap bisa diubah hanya : Alamat Kirim & Keterangan.
 *
 * PENTING : field TIDAK di-disable supaya nilainya tetap ikut
 *           ter-POST saat final entry. Penguncian dilakukan
 *           dengan readonly (input/textarea) dan pemblokiran
 *           interaksi select2 (select tetap enabled).
 * ============================================================ */

// field header PO yang dikunci (input text / textarea)
var PO_LOCK_TEXT_FIELDS = [
    'prefix', 'infix', 'suffix',
    'docdate', 'senddate', 'jthtempo',
    'alamatsupplier', 'kurs'
];

// field header PO yang dikunci (select / select2)
var PO_LOCK_SELECT_FIELDS = [
    'cabang', 'kdsupplier', 'idtax', 'currcode', 'paymenttype', 'polokal'
];

// flag global : header PO sudah dikunci / belum
var poHeaderLocked = false;

// jumlah detail yang dikirim controller (di-set pada v_add_po.php)
function poDetailCountFromServer() {
    var total = window.PO_DETAIL_COUNT;

    if (typeof total === 'undefined') return 0;

    total = parseInt(total, 10);

    return isNaN(total) ? 0 : total;
}

// jumlah detail yang tampil pada tabel detail
function poDetailCountCurrent() {
    if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tabppdtl')) {
        return $('#tabppdtl').DataTable().rows().count();
    }

    return poDetailCountFromServer();
}

// blokir aksi select2 (buka dropdown / ganti pilihan / clear)
// tanpa men-disable select-nya
function poPreventLockedAction(e) {
    if (poHeaderLocked) {
        e.preventDefault();
    }
}

// kunci select2 : select tetap enabled → nilai tetap ikut ter-POST
function poLockSelect2(id) {
    var $el = $('#' + id);

    if ($el.length === 0) return;

    // container tidak bisa diklik / di-clear (mouse & keyboard)
    $el.next('.select2-container').addClass('po-locked');

    $el.off('.poLockHeader')
        .on('select2:opening.poLockHeader', poPreventLockedAction)
        .on('select2:selecting.poLockHeader', poPreventLockedAction)
        .on('select2:unselecting.poLockHeader', poPreventLockedAction)
        .on('select2:clearing.poLockHeader', poPreventLockedAction);
}

// kunci field header PO (dipanggil tiap kali detail ditambah / dihapus / di-load)
function applyPOHeaderLock() {
    // hanya berlaku pada halaman input PO
    if ($('#formPO').length === 0) return;

    // header hanya dikunci kalau detail sudah terisi
    if (poDetailCountCurrent() <= 0) return;

    if (poHeaderLocked) return;

    poHeaderLocked = true;

    // 1. input text / textarea → readonly
    //    (readonly tetap ikut ter-POST, beda dengan disabled)
    $.each(PO_LOCK_TEXT_FIELDS, function (i, id) {
        var $el = $('#' + id);

        if ($el.length === 0) return;

        $el.prop('readonly', true).addClass('po-locked');
    });

    // 2. select / select2 → tetap ENABLED, hanya interaksinya yang diblokir
    //    supaya nilainya tetap terkirim saat final entry
    $.each(PO_LOCK_SELECT_FIELDS, function (i, id) {
        poLockSelect2(id);
    });

    // 3. checkbox inclusive → tetap enabled, hanya tidak bisa diklik / di-tab
    $('#isinclusive')
        .attr('tabindex', -1)
        .closest('.form-check')
        .addClass('po-locked');

    // 4. penanda visual pada card header
    $('#poHeaderLockInfo').show();
}

// jaga-jaga : klik checkbox inclusive dibatalkan selama header terkunci
$(document).on('click', '#isinclusive', function (e) {
    if (poHeaderLocked) {
        e.preventDefault();
    }
});

/* FOR INPUT FUNCTION */


// ============================================================
// DOCUMENT STATUS
// ============================================================

function setToCancel(docno) {
    if (!guardPeriodeTutup()) return;
    Swal.fire({
        title: 'Batalkan pembuatan PO?',
        text: "Pengajuan dokumen akan dibatalkan",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Batalkan'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: HOST_URL + '/purchase/trans/updateStatusPO',
                type: 'POST',
                data: { docno: docno, status: 'C' },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: 'Pengajuan dokumen berhasil dibatalkan'
                        }).then(() => {
                            reload_tablePOTrx()
                            reload_tablePOApprvTrx()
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
        title: 'Set PO menjadi Approve?',
        text: "Status dokumen akan diubah menjadi Approve",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, ubah'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: HOST_URL + '/purchase/trans/updateStatusPO',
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
                            reload_tablePOTrx()
                            reload_tablePOApprvTrx()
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
        title: 'Set PO menjadi Disapprove?',
        text: "Status dokumen akan diubah menjadi Disapprove",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, ubah'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: HOST_URL + '/purchase/trans/updateStatusPO',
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
                            reload_tablePOTrx()
                            reload_tablePOApprvTrx()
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


var defaultInitialPP = '';
$("#docnopp").select2({
    placeholder: "Choose Your PP",
    allowClear: true,
    dropdownParent: $('#modalDetailPO .modal-body'),
    width:'100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_pp',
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
                _paramglobal_: defaultInitialPP,
                _parameterx_: defaultInitialPP,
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
    minimumInputLength: 2, // mulai pencarian setelah 2 karakter agar loading lebih cepat
    templateResult: formatPP, // omitted for brevity, see the source of this page
    templateSelection: formatPPSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    var data = e.params.data;
    // $('[name="nmbarang"]').val(data.nmbarang.trim()).prop("readonly", true);
    // $('[name="unit"]').val(data.unit.trim()).prop("readonly", true);
    // $("#batch").val(null).trigger('change');
});

/* Format Group */
function formatPP(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.docno +"   <i class='fa fa-circle-o'></i>   "+ repo.keterangan +"</div>";
    return markup;
}
function formatPPSelection(repo) {
    return repo.keterangan || repo.text;
}


function formatCurrency(repo) {
    if (repo.loading) return repo.text;
    var markup = "<div class='select2-result-repository__description'>" + repo.currcode + "</div>";
    return markup;
}

function formatCurrencySelection(repo) {
    return repo.currcode || repo.text;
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

    hitungPajak();

}).on("select2:clear", function (e) {

    hitungPajak();

});


// ======================= PAYMENT TYPE & PO LOKAL / IMPORT ==================================

$("#paymenttype").select2({
    placeholder: "Pilih Payment Type",
    allowClear: true,
    width: '100%'
});

$("#polokal").select2({
    placeholder: "Pilih Lokal / Import",
    allowClear: true,
    width: '100%'
});


function hitungPajak() {

    let dpp = convertToDbNumber($('#dpp').val());
    let idtax = $('#idtax').val();

    if(!dpp) dpp = 0;

    // idtax NON / kosong → tidak ada pajak (nilaipajak = 0)
    if(!idtax || $.trim(String(idtax)).toUpperCase() === 'NON'){
        setJtsValue('#jumlahpajak', 0);
        setJtsValue('#total', dpp);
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
            let total = dpp + jumlahPajak;

            setJtsValue('#jumlahpajak', jumlahPajak);
            setJtsValue('#total', total);

        }
    });

}

/* =========================================================
 * FORMAT ANGKA PO (separator)
 * Kolom numeric PO memakai NUMERIC(18,4) -> tampilan angka
 * selalu mengikuti 4 digit desimal.
 * PENGECUALIAN : Jatuh Tempo (jthtempo) = jumlah hari,
 * wajib bilangan bulat tanpa digit desimal.
 * ========================================================= */
const PO_DECIMAL_DIGITS = 4;
const PO_INTEGER_FIELDS = ['jthtempo'];

function poMaxDecimals(el) {
    if (!el) return PO_DECIMAL_DIGITS;

    let key = String(el.id || $(el).attr('name') || '').trim().toLowerCase();

    return PO_INTEGER_FIELDS.indexOf(key) !== -1 ? 0 : PO_DECIMAL_DIGITS;
}

/* Format saat mengetik : koma = pemisah ribuan, titik = desimal.
   Titik di akhir tetap ditampilkan agar user bisa lanjut mengetik desimal. */
function poFormatTypedNumber(raw, maxDec) {
    let str = (raw === null || raw === undefined) ? '' : String(raw);

    str = str.replace(/[^0-9.,]/g, '');   // hanya digit, titik, koma
    str = str.replace(/,/g, '');          // koma = pemisah ribuan -> dibuang

    if (str === '') return '';

    let endsWithDot = /\.$/.test(str);

    // hanya titik pertama yang dianggap desimal
    let parts = str.split('.');
    let intPart = parts.shift() || '';
    let decPart = parts.join('');

    intPart = intPart.replace(/^0+(?=\d)/, '');   // 007 -> 7

    if (maxDec >= 0) {
        decPart = decPart.substring(0, maxDec);
    }

    intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    if (decPart !== '') {
        return (intPart === '' ? '0' : intPart) + '.' + decPart;
    }

    if (endsWithDot && maxDec > 0) {
        return (intPart === '' ? '0' : intPart) + '.';
    }

    return intPart;
}

function poSetCaretByDigits(el, formatted, digitsBefore) {
    let target = 0;

    if (digitsBefore > 0) {
        let seen = 0;
        for (let i = 0; i < formatted.length; i++) {
            if (/[0-9]/.test(formatted.charAt(i))) {
                seen++;
                if (seen === digitsBefore) {
                    target = i + 1;
                    break;
                }
            }
        }
        if (target === 0) target = formatted.length;
    }

    try {
        el.setSelectionRange(target, target);
    } catch (err) {
        /* input type tertentu tidak mendukung setSelectionRange */
    }
}

function poApplySeparatorFormat(el, maxDec) {
    if (!el) return;

    let oldValue = el.value || '';
    let caretAtEnd = (el.selectionStart === null || el.selectionStart === oldValue.length);
    let caretPos = (el.selectionStart === null) ? oldValue.length : el.selectionStart;
    let digitsBefore = (oldValue.substring(0, caretPos).match(/[0-9]/g) || []).length;

    let formatted = poFormatTypedNumber(oldValue, maxDec);

    if (formatted === oldValue) return;

    el.value = formatted;

    if (document.activeElement !== el) return;

    if (caretAtEnd) {
        try {
            el.setSelectionRange(formatted.length, formatted.length);
        } catch (err) {
            // abaikan
        }
        return;
    }

    poSetCaretByDigits(el, formatted, digitsBefore);
}

/* Jumlah desimal minimal yang selalu ditampilkan.
   Diisi oleh halaman yang membutuhkan tampilan uang ".00"
   (mis. v_add_po.php -> window.PO_MIN_DECIMALS = 2).
   Halaman lain yang tidak mengisi tetap memakai perilaku lama. */
function poMinDecimals(el) {
    let minDec = parseInt(window.PO_MIN_DECIMALS, 10) || 0;

    if (minDec <= 0) return 0;

    let maxDec = poMaxDecimals(el);

    return Math.max(0, Math.min(minDec, maxDec));
}

/* Nilai siap pakai (dipakai setJtsValue & saat blur) :
   dibulatkan lalu dipadding tepat sesuai jumlah desimal kolom.
   - minDec = 0 : perilaku lama, bila seluruh digit desimalnya 0
     (mis. 33.333,0000) ditampilkan tanpa desimal (33.333).
   - minDec = 2 : minimal 2 digit desimal selalu tampil (33,333.00),
     sisa digit desimal selain 0 tetap diperlihatkan (33,333.50). */
function poFormatValue(value, maxDec, minDec) {
    let raw = (value === null || value === undefined) ? '' : String(value).trim();

    if (raw === '' || raw === '.') return '';

    let num = convertToDbNumber(raw);

    if (!isFinite(num)) return '';

    if (!num) num = 0;   // -0 / NaN kecil -> 0

    if (maxDec <= 0) {
        return Math.round(num).toLocaleString('en-US');
    }

    let min = (minDec === null || minDec === undefined) ? 0 : (parseInt(minDec, 10) || 0);
    min = Math.max(0, Math.min(min, maxDec));

    let text = num.toLocaleString('en-US', {
        minimumFractionDigits: maxDec,
        maximumFractionDigits: maxDec
    });

    let dotPos = text.lastIndexOf('.');

    if (dotPos === -1) return text;

    let intPart = text.substring(0, dotPos);
    let decPart = text.substring(dotPos + 1).replace(/0+$/, '');

    /* padding sampai jumlah desimal minimal */
    while (decPart.length < min) {
        decPart += '0';
    }

    if (decPart === '') return intPart;

    return intPart + '.' + decPart;
}

function setJtsValue(selector, value) {
    let el = $(selector)[0];

    if (!el) return;

    el.value = poFormatValue(value, poMaxDecimals(el), poMinDecimals(el));
}

/* Rapikan angka yang sudah terlanjur tampil, misalnya :
   - sisa format lama "33,333.000,000"
   - nilai 6 desimal dari master currency (kolom kurs NUMERIC(18,6))
   Dipanggil otomatis saat halaman siap. */
function poNormalizeSeparatorFields() {
    $('.jtsseparator').each(function () {
        if ($.trim(this.value) === '') return;
        if (!/[0-9]/.test(this.value)) return;

        let maxDec = poMaxDecimals(this);
        let formatted = poFormatValue(this.value, maxDec, poMinDecimals(this));

        if (formatted !== this.value) {
            this.value = formatted;
        }
    });
}

/* Buang handler lama bila masih terpasang (mis. sisa _jtsseparator /
   _fikyseparator dari module lain) supaya angka tidak diformat dua kali
   dan caret tidak meloncat saat user mengetik desimal. */
$(document).off('input', '.jtsseparator');
$(document).off('focusout', '.jtsseparator');
$(document).off('keyup', '.jtsseparator');
$(document).off('blur', '.jtsseparator');
$(document).off('change', '.jtsseparator');

/* Saat mengetik : koma = pemisah ribuan, titik = desimal,
   digit desimal dibatasi maxDec (4 untuk numeric, 0 untuk Jatuh Tempo). */
$(document).on('input', '.jtsseparator', function () {
    poApplySeparatorFormat(this, poMaxDecimals(this));
});

/* Saat keluar dari input : angka dirapikan tepat 4 digit desimal,
   Jatuh Tempo dirapikan menjadi bilangan bulat. */
$(document).on('focusout', '.jtsseparator', function () {
    if ($.trim(this.value) === '') return;

    this.value = poFormatValue(this.value, poMaxDecimals(this), poMinDecimals(this));
});

/* Saat halaman siap : rapikan semua angka yang sudah terisi. */
$(function () {
    poNormalizeSeparatorFields();
});


/* TABLE PO DETAIL */
function tablePODetail(){
    if ($('#poGrid').length) {
        return; /* grid inline po_add_grid.js */
    }

    /* Tabel PO Detail */
    var initTable = function () {
        var table = $('#tabppdtl');
        table.DataTable({
            "processing": true, //Feature control the processing indicator.
            "serverSide": true, //Feature control DataTables' server-side processing mode.
            "language":  languageDatatable(),
            "paging": false,
            "lengthChange": false,
            "searching": true,
            "ordering": true,
            "info": false,
            "autoWidth": false,
            "responsive": false,
            "bFilter":true,
            "iDisplayLength": -1,
            "ajax": {
                "url": HOST_URL + 'purchase/trans/list_tmp_po_dtl',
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
                        return '<input type="checkbox" class="row-check" value="' + row[0] + '">';
                    }
                },
                {
                    "targets": [ -1 ],
                    "orderable": false
                }
            ],
            // setiap tabel detail selesai di-load → cek apakah header harus dikunci
            "drawCallback": function (settings) {
                applyPOHeaderLock();
                updatePODetailFooter(settings);
            }
        });

        // info jumlah baris tercentang (kiri toolbar grid, tepat di atas header check-all)
        var $toolbarRow = $('#tabppdtl_wrapper').children('.row').first();
        if ($toolbarRow.length && !$toolbarRow.find('#poDetailCheckedCount').length) {
            $toolbarRow.prepend(
                '<div class="po-detail-checkinfo is-empty" id="poDetailCheckedCount">' +
                    '<i class="fa fa-check-square-o"></i>' +
                    '<span>Terpilih: <strong>0</strong> item</span>' +
                '</div>'
            );
        }
        updatePODetailCheckedCount();

        $('#tabppdtl tbody').on('click', 'tr', function(e) {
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


function reload_table_po_dtl()
{
    var table = $('#tabppdtl');
    table.DataTable().ajax.reload(); //reload datatable ajax
}


/* Footer grid detail PO :
   - total seluruh detail yang sudah terinput (tanpa filter search)
   - info jumlah baris hasil pencarian (muncul hanya saat search diisi) */
function updatePODetailFooter(settings) {
    var json  = (settings && settings.json) ? settings.json : {};
    var total = parseInt(json.recordsTotal, 10);
    var shown = parseInt(json.recordsFiltered, 10);

    if (isNaN(total)) { total = parseInt(settings && settings._iRecordsTotal, 10) || 0; }
    if (isNaN(shown)) { shown = parseInt(settings && settings._iRecordsDisplay, 10) || 0; }

    var term = '';
    if (settings && settings.oPreviousSearch) {
        term = $.trim(settings.oPreviousSearch.sSearch || '');
    }

    var $totalRow = $('#poDetailTotalRow');
    if ($totalRow.length) {
        $totalRow.text(total.toLocaleString('id-ID'));
    }

    var $filterInfo = $('#poDetailFilterInfo');
    if ($filterInfo.length) {
        if (term !== '') {
            $filterInfo
                .html('<i class="fa fa-filter"></i>Hasil pencarian &ldquo;' +
                      $('<div>').text(term).html() +
                      '&rdquo;: <strong>' + shown.toLocaleString('id-ID') + '</strong> baris')
                .show();
        } else {
            $filterInfo.text('').hide();
        }
    }
}


/* Info jumlah baris detail yang dicentang (badge di atas header grid) */
function updatePODetailCheckedCount() {
    var count = $('#tabppdtl tbody .row-check:checked').length;
    var $info = $('#poDetailCheckedCount');

    if (!$info.length) {
        return;
    }

    $info.find('strong').text(count.toLocaleString('id-ID'));
    $info.toggleClass('is-empty', count === 0);
    $info.toggleClass('has-selection', count > 0);
}

// CHECK ALL
$('#tabppdtl thead').on('change', '#checkAll', function () {
    const checked = this.checked;

    $('#tabppdtl tbody .row-check').prop('checked', checked);
    $('#tabppdtl tbody tr').toggleClass('po-row-checked', checked);
    $('#checkAll').prop('indeterminate', false);
    updatePODetailCheckedCount();
});

// JIKA SALAH SATU ROW UNCHECK → CHECKALL MATI
$('#tabppdtl tbody').on('change', '.row-check', function () {
    $(this).closest('tr').toggleClass('po-row-checked', this.checked);

    const total = $('#tabppdtl tbody .row-check').length;
    const checked = $('#tabppdtl tbody .row-check:checked').length;

    $('#checkAll')
        .prop('checked', total > 0 && total === checked)
        .prop('indeterminate', checked > 0 && checked < total);
    updatePODetailCheckedCount();
});

$('#tabppdtl').on('draw.dt', function () {
    $('#checkAll').prop('checked', false).prop('indeterminate', false);
    $('#tabppdtl tbody tr').removeClass('po-row-checked');
    updatePODetailCheckedCount();
});

function getCheckedDetailIds(){
    let ids = [];
    $('.row-check:checked').each(function(){
        ids.push($(this).val());
    });
    return ids;
}


/* =========================================================
   SHORTCUT KEYBOARD & TOOLTIP TOMBOL DETAIL PO
   Ctrl + Q = Input Data
   Ctrl + E = Update Data
   Ctrl + D = Hapus Data
   Ctrl + W = dinonaktifkan (tidak boleh menutup tab)
========================================================= */
function initPODetailShortcutTooltips() {
    var $buttons = $('.header-actions [data-bs-toggle="tooltip"], .header-actions [data-toggle="tooltip"]');

    if (!$buttons.length) {
        return;
    }

    if (window.bootstrap && window.bootstrap.Tooltip) {
        $buttons.each(function () {
            if (!window.bootstrap.Tooltip.getInstance(this)) {
                new window.bootstrap.Tooltip(this, {
                    placement: 'bottom',
                    container: 'body'
                });
            }
        });
    } else if ($.fn.tooltip) {
        $buttons.tooltip({
            placement: 'bottom',
            container: 'body'
        });
    }
}

function isPODetailShortcutBlocked(e) {
    // jangan ganggu saat modal / dialog sedang terbuka
    if ($('.modal.show').length || $('.swal2-container').length) {
        return true;
    }

    // jangan trigger saat user sedang mengetik / memilih di form
    var tagName = (e.target && e.target.tagName ? e.target.tagName : '').toLowerCase();

    if (tagName === 'textarea' || tagName === 'select') {
        return true;
    }

    if (tagName === 'input') {
        // checkbox / radio / tombol tidak menghalangi shortcut
        var inputType = (e.target.type || 'text').toLowerCase();
        var nonTypingTypes = ['checkbox', 'radio', 'button', 'submit', 'reset'];

        if (nonTypingTypes.indexOf(inputType) === -1) {
            return true;
        }
    }

    if (e.target && e.target.isContentEditable) {
        return true;
    }

    if ($(e.target).closest('.select2-container--open').length) {
        return true;
    }

    return false;
}

$(document).on('keydown.poDetailShortcut', function (e) {
    if (!(e.ctrlKey || e.metaKey) || e.altKey) {
        return;
    }

    var key = (e.key || '').toLowerCase();

    // Ctrl + W / Ctrl + Shift + W menutup tab / window browser → dicegah
    if (key === 'w') {
        e.preventDefault();
        e.stopPropagation();

        return false;
    }

    if (e.shiftKey) {
        return;
    }

    if (key !== 'q' && key !== 'e' && key !== 'd') {
        return;
    }

    if (isPODetailShortcutBlocked(e)) {
        return;
    }

    e.preventDefault();

    if (key === 'q') {
        btnInputDetail();
    } else if (key === 'e') {
        btnUpdateDetail();
    } else {
        btnDeleteDetail();
    }
});

/* =========================================================
   SHORTCUT SIMPAN DETAIL PO
   Ctrl + Alt + S = savePODetail() (aktif saat modal Detail /
   Update PO sedang terbuka)
========================================================= */
$(document).on('keydown.poSaveDetailShortcut', function (e) {
    if (!(e.ctrlKey || e.metaKey) || !e.altKey || e.shiftKey) {
        return;
    }

    if ((e.key || '').toLowerCase() !== 's') {
        return;
    }

    // hanya saat modal input / update detail PO terbuka
    if (!$('#modalDetailPO').hasClass('show') && !$('#modalUpdatePO').hasClass('show')) {
        return;
    }

    // jangan bentrok saat dialog konfirmasi sedang tampil
    if ($('.swal2-container').length) {
        return;
    }

    e.preventDefault();
    e.stopPropagation();

    savePODetail();
});

/* =========================================================
   GUARD TUTUP TAB / HALAMAN (Ctrl + W) — ENTRY PO
   Chrome/Edge mengabaikan preventDefault untuk Ctrl + W,
   sehingga tab tetap tertutup. Karena itu dipakai konfirmasi
   native beforeunload: tab hanya tertutup bila user memilih
   "Leave", sedangkan "Cancel"/"Stay" tetap di halaman ini.
   Guard aktif hanya di halaman Entry PO (ada #formPO).
========================================================= */
var poLeaveGuard = {
    allowed: false
};

function allowPOLeave() {
    poLeaveGuard.allowed = true;
}

// izinkan sementara (untuk klik link) — aktif kembali bila navigasi dibatalkan
function allowPOLeaveTemporary() {
    poLeaveGuard.allowed = true;

    setTimeout(function () {
        poLeaveGuard.allowed = false;
    }, 3000);
}

// simpan final / submit form → boleh meninggalkan halaman
$(document).on('submit', '#formPO', function () {
    allowPOLeave();
});

// navigasi normal via link (mis. tombol Back) → boleh meninggalkan halaman
$(document).on('click', 'a[href]', function () {
    var $link = $(this);
    var href = String($link.attr('href') || '').trim();
    var target = String($link.attr('target') || '').toLowerCase();

    if (href === '' || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) {
        return;
    }

    // tab / unduhan baru tidak meninggalkan halaman ini
    if (target === '_blank' || $link.is('[download]')) {
        return;
    }

    allowPOLeaveTemporary();
});

$(window).on('beforeunload', function (e) {
    if (poLeaveGuard.allowed || $('#formPO').length === 0) {
        return;
    }

    var message = 'Ctrl + W dinonaktifkan pada halaman Entry PO. Pilih Cancel / Stay agar tab tidak tertutup.';

    e.preventDefault();

    if (e.originalEvent) {
        e.originalEvent.returnValue = message;
    }

    e.returnValue = message;

    return message;
});

$(function () {
    initPODetailShortcutTooltips();
});


let currentEditId = null;
function btnUpdateDetail(){
    if ($('#poGrid').length) {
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
        url: HOST_URL + 'purchase/trans/get_po_detail',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res){
            if(res.status){

                $('#idurut').val(res.data.idurut);
                $('#uniqueid').val(res.data.uniqueid);
                $('#uniqueidpo').val(res.data.uniqueidpo);   // 🔹 TAMBAH INI
                $('#descriptionpp').val(res.data.descriptionpp);
                $('#descriptionpo').val(res.data.descriptionpo);
                $('#docno').val(res.data.docno);
                $('#docnoppmodal').val(res.data.docnopp);
                $('#idbarang').val(res.data.idbarang);
                $('#nmbarang').val(res.data.nmbarang);
                $('#capexno').val(res.data.capexno);
                // ==========================================
// 🔹 SET BATCH, ETD, ETD NOTES
// ==========================================
                $('#batch').val($.trim(res.data.batch || ''));

// ETD: format dari DB (Y-m-d) → daterangepicker (d-m-Y)
                if (res.data.etd && res.data.etd.trim() !== '') {
                    $('#etd').val(moment(res.data.etd).format('DD-MM-YYYY'));
                } else {
                    $('#etd').val('');
                }

                $('#etdnotes').val($.trim(res.data.etdnotes || ''));
                $('#multidisctype')
                    .val(
                        $.trim(res.data.multidisctype || 'NILAI')
                    )
                    .trigger('change');
                //$('#unit').val(res.data.unit);
                var idbarang = $.trim(res.data.idbarang);
                var idunit   = $.trim(res.data.unit);

                if (idbarang !== '' && idunit !== '') {

                    $.ajax({
                        type: 'GET',
                        url: HOST_URL + 'api/globalmodule/list_unit_item',
                        data: {
                            idbarang: idbarang,
                            idunit: idunit
                        },
                        dataType: 'json'
                    }).then(function (datax) {

                        if (datax.items && datax.items.length > 0) {

                            var unitData = datax.items[0];

                            var option = new Option(
                                unitData.idunit,
                                unitData.idunit,
                                true,
                                true
                            );

                            $('#unit')
                                .empty()
                                .append(option)
                                .trigger('change');

                            // Simpan data lengkap unit
                            $(option).data('unit-data', unitData);

                        }

                    });

                }
                setJtsValue('[name="qty"]', convertToDbNumber(res.data.qty));
                // setJtsValue('[name="qtybonus"]', convertToDbNumber(res.data.qtybonus));
                setJtsValue('[name="harga"]', convertToDbNumber(res.data.harga));
                // setJtsValue('[name="multidisc"]', convertToDbNumber(res.data.multidisc));
                setJtsValue('[name="nilai"]', convertToDbNumber(res.data.nilai));
                setJtsValue('[name="multidisc"]', convertToDbNumber(res.data.multidisc));


                currentEditId = res.data.idurut;
                // $('#qty').val(res.data.qty);
                // $('#qtybonus').val(res.data.qtybonus);
                // $('#harga').val(res.data.harga);
                // $('#multidisc').val(res.data.multidisc);
                // setSelect2Ajax('#idbarang', res.data.idbarang, res.data.idbarang);
                // setSelect2Ajax('#docnopp', res.data.docnopp, res.data.keterangan);

                $('#modalUpdatePOLabel').text('Update PO Detail');
                $('#modalUpdatePO').modal('show');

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
$('#modalUpdatePO').on('hidden.bs.modal', function () {
    currentEditId = null;
});

$(document).on('input', '.form-control', function () {
    // Jika sedang dalam mode edit, gunakan currentEditId
    if (currentEditId) {
        // Baca nilai qty, harga, dan multidisc
        let qty = convertToDbNumber($('#qty').val());
        let harga = convertToDbNumber($('#harga').val());
        // let multidisc = convertToDbNumber($('#multidisc').val());

        // Hitung nilai awal (qty * harga)
        let nilaiAwal = qty * harga;

        // Hitung diskon
        // let diskon = (nilaiAwal * multidisc) / 100;

        // Hitung nilai akhir setelah diskon
        let nilaiAkhir = nilaiAwal;

        // Format ke en-US: separator ribuan = koma, desimal = titik
        // (mengikuti 4 digit desimal kolom NUMERIC(18,4))
        setJtsValue('#nilai', nilaiAkhir);
    }
});

function btnDeleteDetail(){
    if ($('#poGrid').length) {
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
            url: HOST_URL + 'purchase/trans/delete_po_detail',
            type: 'POST',
            data: { ids: ids },
            dataType: 'json',
            success: function(res){
                if(res.status){
                    //
                    // Swal.fire({
                    //     icon: 'success',
                    //     title: 'Berhasil',
                    //     text: 'Data berhasil dihapus',
                    //     timer: 1500,
                    //     showConfirmButton: false
                    // });


                    $('#tabppdtl').DataTable().ajax.reload(null,false);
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
$('#formPOdetail').bootstrapValidator({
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


$('#btn-filter').click(function(){ //button filter event click
    var table = $('#tlistlbm_wacc');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});
$('#btn-reset').click(function(){ //button reset event click
    $('#form-filter')[0].reset();
    var table = $('#tlistlbm_wacc');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});


function savePODetail() {
    if ($('#poGrid').length) {
        return; /* grid inline */
    }



    // Swal.fire({
    //     title: 'Konfirmasi',
    //     text: 'Proses data PP ke Detail PO?',
    //     icon: 'question',
    //     showCancelButton: true,
    //     confirmButtonText: 'Ya, Proses',
    //     cancelButtonText: 'Batal',
    //     reverseButtons: true
    // }).then((result) => {
    //   if (!result.isConfirmed) return;
    // ==========================================
    // AMBIL DATA SUPPLIER DARI SELECT2
    // ==========================================
    let supplierData = $('#kdsupplier').select2('data');

    let kdsupplier = '';
    let nmsupplier = '';

    if (supplierData && supplierData.length > 0) {
        kdsupplier = supplierData[0].kdsupplier || supplierData[0].id || '';
        nmsupplier = supplierData[0].nmsupplier || supplierData[0].text || '';
    }

    let formData = new FormData(document.getElementById('formPODetail'));
    formData.append('docdate', $('#docdate').val());
    formData.append('cabang', $('#cabang').val());
    formData.append('senddate', $('#senddate').val());
    formData.append('jthtempo', convertToDbNumber($('#jthtempo').val()));
    // ==========================================
    // SUPPLIER
    // ==========================================
    formData.append('kdsupplier', kdsupplier);
    formData.append('nmsupplier', nmsupplier);

    formData.append(
        'isinclusive',
        $('#isinclusive').is(':checked') ? 'YES' : 'NO'
    );
    formData.append('alamatsupplier', $('#alamatsupplier').val());
    formData.append('idtax', $('#idtax').val());
    formData.append('currcode', $('#currcode').val());
    formData.append('kurs', convertToDbNumber($('#kurs').val()));
    formData.append('alamatkirim', $('#alamatkirim').val());
    formData.append('keterangan', $('#keterangan').val());
    formData.append('paymenttype', $('#paymenttype').val() || '');
    formData.append('polokal', $('#polokal').val() || '');
    formData.append('capexno', $('#capexno').val());
    // ==========================================
    // 🔹 BATCH, ETD, ETD NOTES
    // ==========================================
    formData.append('batch',    $('#batch').val() || '');
    formData.append('etd',      $('#etd').val() || '');
    formData.append('etdnotes', $('#etdnotes').val() || '');
    // formData.append('estpakai', $('#estpakai').val());

    // docno gabungan (lebih aman pakai hidden header)
    formData.set('docno', $('#prefix').val() + '/' + $('#infix').val() + '/' + $('#suffix').val());
    // convert qty ke numeric DB
    let qty = $('#qty').val();
    // let qtybonus = $('#qtybonus').val();
    let harga = $('#harga').val();


    let multidisc       = $('#multidisc').val();
    let multidisctype   = $('#multidisctype').val();
    let totaldiscount   = $('#totaldiscount').val();
    let nilai           = $('#nilai').val();
    let idhistory_price = $('#idhistory_price').val();


    formData.set('qty', convertToDbNumber(qty));
    // formData.set('qtybonus', convertToDbNumber(qtybonus));
    formData.set('harga', convertToDbNumber(harga));
    // formData.set('multidisc', convertToDbNumber(multidisc));
    formData.set('nilai', convertToDbNumber(nilai));
    // formData.set('nilai', convertToDbNumber(nilai));
    formData.set('descriptionpo', $('#descriptionpo').val());
    formData.set('uniqueid', $('#uniqueid').val());
    formData.set('uniqueidpo', $('#uniqueidpo').val());   // 🔹 TAMBAH INI
    formData.set('docnopp', $('#docnopp').val());
    formData.set(
        'multidisc',
        convertToDbNumber(multidisc)
    );

    formData.set(
        'multidisctype',
        multidisctype
    );

    formData.set(
        'totaldiscount',
        convertToDbNumber(totaldiscount)
    );

    formData.set(
        'idhistory_price',
        idhistory_price
    );

    formData.set(
        'nilai',
        convertToDbNumber(nilai)
    );
    // formData.set('descriptionpo', convertToDbNumber(qty));

    $.ajax({
        url: HOST_URL + 'purchase/trans/savePODetail',
        type: 'POST',
        data: formData,
        dataType: 'json',
        processData: false,
        contentType: false,

        success: function (res) {

            // ==============================
            // JIKA GAGAL → TAMPILKAN SWAL
            // ==============================

            if (!res.success) {

                Swal.fire({
                    icon: 'warning',
                    title: 'Gagal',
                    text: res.message
                });

                return;
            }


            // ==============================
            // BERHASIL
            // TANPA SWAL
            // ==============================


            // Jika header baru dibuat → reload
            if (res.reload === true) {

                allowPOLeave();

                window.location.reload();

                return;
            }


            // ==============================
            // TUTUP MODAL
            // ==============================

            $('#modalDetailPO').modal('hide');

            $('#modalUpdatePO').modal('hide');


            // ==============================
            // RESET FORM
            // ==============================

            $('#formPOUpdate')[0].reset();

            $('#formPODetail')[0].reset();


            // ==============================
            // RELOAD TABLE
            // ==============================

            reload_table_po_dtl();

            documentReadable();
        },


        // ==============================
        // SERVER ERROR
        // ==============================

        error: function (xhr) {

            console.error(xhr.responseText);

            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Terjadi kesalahan pada server (500)'
            });
        }
    });


    //});
}

function btnInputDetail() {
    if ($('#poGrid').length) {
        return; /* grid inline */
    }


    let cabang = $('#cabang').val();

    if (!cabang || cabang.trim() === '') {
        Swal.fire({
            title: 'Peringatan',
            text: 'Cabang harus dipilih terlebih dahulu.',
            icon: 'warning',
            confirmButtonText: 'OK'
        });

        $('#cabang').focus();
        return;
    }

    // PAYMENT TYPE WAJIB
    let paymenttype = ($('#paymenttype').val() || '').trim();

    if (paymenttype === '') {
        Swal.fire({
            title: 'Peringatan',
            text: 'Payment Type wajib dipilih sebelum input detail.',
            icon: 'warning',
            confirmButtonText: 'OK'
        });

        $('#paymenttype').select2('open');
        return;
    }

    // PO LOKAL / IMPORT WAJIB
    let polokal = ($('#polokal').val() || '').trim();

    if (polokal === '') {
        Swal.fire({
            title: 'Peringatan',
            text: 'PO Lokal / Import wajib dipilih sebelum input detail.',
            icon: 'warning',
            confirmButtonText: 'OK'
        });

        $('#polokal').select2('open');
        return;
    }

    $('#formPODetail')[0].reset();


    // 🔹 Clear select2
    $('#docnopp').val(null).trigger('change');

    // Jika ada select2 lain, lakukan hal sama
    // $('#selectlain').val(null).trigger('change');

    $('#idurut').val(''); // pastikan id kosong (mode insert)

    $('#modalDetailPOLabel').text('Tambah Item Detail');
    $('#modalDetailPO').modal('show');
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

        $("#alamatsupplier").val(selectedData.alamat || '').prop('readonly', true);
        $("#nmsupplier").val(selectedData.nmsupplier || '');
        setJtsValue('#jthtempo', selectedData.jthtempo);

        // Keterangan otomatis diisi nama supplier
        $("#keterangan").val($.trim(selectedData.nmsupplier || ''));

        // Pajak otomatis mengikuti status PKP supplier (pkp_non_pkp)
        applySupplierTax(selectedData);

        // $("#phone").val(selectedData.phone || '').prop('disabled', true);
    }
});


// =========================================================
// PAJAK OTOMATIS MENGIKUTI STATUS PKP SUPPLIER
// Sumber data : sc_mst.mstsupplier.pkp_non_pkp
//   - NULL / '' / 'NON PPN'  -> Pajak = NON
//   - 'PPN'                  -> Pajak = PPN11
// =========================================================
function taxCodeBySupplier(supplier) {

    var pkp = $.trim(
        (supplier && supplier.pkp_non_pkp !== null &&
         supplier.pkp_non_pkp !== undefined) ?
            String(supplier.pkp_non_pkp) : ''
    ).toUpperCase();

    // 'NON PPN' juga mengandung kata PPN, jadi harus dibandingkan persis
    if (pkp === 'PPN') {
        return 'PPN11';
    }

    return 'NON';
}

function applySupplierTax(supplier) {

    if (!supplier) {
        return;
    }

    // pastikan kolom pkp_non_pkp benar-benar ada pada response supplier
    if (!Object.prototype.hasOwnProperty.call(supplier, 'pkp_non_pkp')) {
        console.warn('Kolom pkp_non_pkp tidak ditemukan pada data supplier.');
        return;
    }

    var idtax = taxCodeBySupplier(supplier);
    var current = $.trim($('#idtax').val() || '').toUpperCase();

    // sudah sesuai -> tidak perlu request ulang
    if (current === idtax) {
        return;
    }

    loadDefaultTax(
        idtax,
        'Supplier terpilih berstatus ' +
            (idtax === 'PPN11' ? 'PKP (PPN)' : 'NON PKP') +
            ', tetapi kode pajak "' + idtax +
            '" tidak ditemukan di Master Tax.'
    );
}


// =====================================================
// AUTO LOAD CURRENCY DARI API
// =====================================================
function loadDefaultCurrency(currcode, kurs = null, docdate = null) {

    currcode = $.trim(currcode || '').toUpperCase();

    if (currcode === '') {
        return;
    }


    // =============================================
    // JIKA IDR MAKA KURS SELALU 1
    // =============================================

    if (currcode === 'IDR') {

        setJtsValue(
            '[name="kurs"]',
            convertToDbNumber(1)
        );

        $('[name="kurs"]')
            .prop('readonly', true)
            .trigger('change');

        return;
    }


    // =============================================
    // LOAD DATA CURRENCY
    // =============================================

    $.ajax({
        type: 'GET',

        url: HOST_URL +
            'api/globalmodule/list_currency?var=' +
            encodeURIComponent(currcode),

        dataType: 'json',

        success: function (datax) {

            if (
                !datax ||
                !datax.items ||
                datax.items.length === 0
            ) {

                console.warn(
                    'Currency tidak ditemukan:',
                    currcode
                );

                return;
            }


            // =============================================
            // DATA CURRENCY
            // =============================================

            var currencyData = datax.items[0];


            // =============================================
            // SET SELECT CURRENCY
            // =============================================

            $('[name="currcode"] option[value="' +
                currcode.replace(/"/g, '\\"') +
                '"]').remove();


            var option = new Option(
                currencyData.currname,
                currencyData.currcode,
                true,
                true
            );


            $(option).data(
                'currency-data',
                currencyData
            );


            $('[name="currcode"]')
                .append(option)
                .trigger('change');


            // =============================================
            // JIKA KURS DIKIRIM LANGSUNG
            // =============================================

            if (
                kurs !== null &&
                kurs !== undefined &&
                kurs !== ''
            ) {

                setJtsValue(
                    '[name="kurs"]',
                    convertToDbNumber(kurs)
                );

                $('[name="kurs"]')
                    .prop('readonly', false)
                    .trigger('change');

                return;
            }


            // =============================================
            // AMBIL DOCDATE JIKA BELUM DIKIRIM
            // =============================================

            if (
                !docdate ||
                $.trim(docdate) === ''
            ) {

                docdate = $('[name="docdate"]').val();

            }


            // =============================================
            // VALIDASI IDCURR
            // =============================================

            if (
                !currencyData.idcurr
            ) {

                console.warn(
                    'ID Currency tidak ditemukan'
                );

                return;
            }


            // =============================================
            // AMBIL EXCHANGE RATE BERDASARKAN TANGGAL
            // =============================================

            $.ajax({

                type: 'GET',

                url:
                    HOST_URL +
                    'api/globalmodule/get_exchange_rate',

                data: {
                    idcurr: currencyData.idcurr,
                    docdate: docdate
                },

                dataType: 'json',

                success: function (response) {

                    var nilaiKurs = 1;


                    if (
                        response &&
                        response.status === true &&
                        response.data
                    ) {

                        nilaiKurs =
                            response.data.nilai || 1;

                    }


                    // =============================================
                    // SIMPAN KURS KE CURRENCY DATA
                    // =============================================

                    currencyData.kurs =
                        nilaiKurs;


                    // =============================================
                    // SET KURS
                    // =============================================

                    setJtsValue(
                        '[name="kurs"]',
                        convertToDbNumber(nilaiKurs)
                    );


                    $('[name="kurs"]')
                        .prop('readonly', false)
                        .trigger('change');


                },

                error: function (xhr) {

                    console.error(
                        'Gagal mengambil exchange rate:',
                        xhr.responseText
                    );

                }

            });

        },

        error: function (xhr) {

            console.error(
                'Gagal load currency:',
                xhr.responseText
            );

        }

    });

}


// =====================================================
// AUTO LOAD TAX DARI API
// =====================================================
function loadDefaultTax(idtax, notFoundMessage) {

    idtax = $.trim(idtax || '');

    if (idtax === '') {
        return;
    }


    $.ajax({
        type: 'GET',

        url: HOST_URL +
            'api/globalmodule/list_tax?var=' +
            encodeURIComponent(idtax),

        dataType: 'json',

        delay: 250,

        success: function (datax) {

            if (
                !datax ||
                !datax.items ||
                datax.items.length === 0
            ) {

                console.warn(
                    'Tax tidak ditemukan:',
                    idtax
                );

                if (notFoundMessage) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pajak tidak ditemukan',
                        text: notFoundMessage
                    });
                }

                return;
            }


            // =============================================
            // DATA TAX
            // =============================================

            var taxData = datax.items[0];


            // =============================================
            // HAPUS OPTION LAMA JIKA ADA
            // =============================================

            $('[name="idtax"] option[value="' +
                idtax.replace(/"/g, '\\"') +
                '"]').remove();


            // =============================================
            // CREATE OPTION SELECT2
            // =============================================

            var option = new Option(

                taxData.nmtax,
                $.trim(taxData.idtax),

                true,
                true

            );


            // =============================================
            // APPEND OPTION
            // =============================================

            $('[name="idtax"]')
                .append(option)
                .trigger('change');


            // =============================================
            // TRIGGER SELECT2 SELECT
            // =============================================

            $('[name="idtax"]').trigger({

                type: 'select2:select',

                params: {

                    data: taxData

                }

            });

        },

        error: function (xhr) {

            console.error(
                'Gagal load tax:',
                xhr.responseText
            );

        }

    });

}

let currentKodeSuffix = '';

$('#cabang').on('change', function () {
    if (skipRoleChange) return;

    let idbranch = $(this).val();

    if (idbranch) {
        $.ajax({
            url: HOST_URL + '/purchase/trans/getBranchInfoPO',
            method: 'GET',
            data: { idbranch: idbranch },
            dataType: 'json',

            success: function (res) {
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
                loadNextSuffixPO()
                defaultInitialPP = currentKodeSuffix;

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
                // GENERATE DOCNO
                // =====================================================
                $('#docno').val(
                    prefix + '/' + res.infix + '/' + currentKodeSuffix + '0001'
                );
                // =====================================================
                // ALAMAT KIRIM
                // =====================================================
                if (idbranch === '01.02') {
                    $('#alamatkirim').val('JL. MAYJEND SUNGKONO NO. 90 KEL. PRAMBANGAN KEC.KEBOMAS GRESIK.');
                } else {
                    $('#alamatkirim').val('JL. RAYA TAMAN NO. 1 RT.014 RW.003 TAMAN, TAMAN SIDOARJO');
                }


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

            error: function (xhr) {
                console.error(xhr.responseText);
                Swal.fire('Error', 'Gagal mengambil informasi cabang', 'error');
            }
        });
    }
});


function loadNextSuffixPO() {
    
    let prefix = $.trim($('#prefix').val()).toUpperCase();
    let infix = $.trim($('#infix').val());


    if (!prefix || !infix || !currentKodeSuffix) return;

    $.ajax({
        url: HOST_URL + '/purchase/trans/getNextSuffixPO',
        method: 'GET',
        data: {
            prefix: prefix,
            infix: infix,
            kode_suffix: currentKodeSuffix
        },
        dataType: 'json',
        cache: false,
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
            setupEstpakai(prefix);
        }
    });
};

$('#prefix').on('blur', function () {
    loadNextSuffixPO();
});


function cleanSuffix(value) {
    return String(value || '')
        .trim()
        .toUpperCase()
        .replace(/[^A-Z0-9]/g, '')
        .substring(0, 6);
}



function setupEstpakai(prefix = '', existingValue = null) {
    const type = getPrefixType(prefix);
    const docDateValue = $('#docdate').val();
    const options = generateDateOptions(type, docDateValue);

    // Hapus daterangepicker lama
    if ($('#senddate').data('daterangepicker')) {
        $('#senddate').daterangepicker('destroy');
    }

    // Tentukan tanggal default
    let defaultDate;
    let selectedValue = existingValue;

    // Parse docDate
    const docDateMoment = moment(docDateValue, 'DD-MM-YYYY');
    const isDocDateValid = docDateMoment.isValid();

    if (existingValue) {
        // Coba parse existing value
        const parsed = moment(existingValue, 'DD-MM-YYYY');
        if (parsed.isValid()) {
            defaultDate = parsed;
            selectedValue = existingValue;
        } else {
            // Jika existingValue tidak valid, gunakan docDate
            if (isDocDateValid) {
                defaultDate = docDateMoment;
                selectedValue = defaultDate.format('DD-MM-YYYY');
            } else {
                defaultDate = options.length > 0 ? options[0].date : moment();
                selectedValue = defaultDate.format('DD-MM-YYYY');
            }
        }
    } else {
        // Gunakan docDate + 1 minggu/bulan sebagai default
        if (isDocDateValid) {
            // Default ke +1 minggu (atau +1 bulan untuk import)
            const defaultOption = options.length > 0 ? options[0] : null;
            if (defaultOption) {
                defaultDate = defaultOption.date;
                selectedValue = defaultOption.value;
            } else {
                defaultDate = docDateMoment;
                selectedValue = defaultDate.format('DD-MM-YYYY');
            }
        } else {
            defaultDate = options.length > 0 ? options[0].date : moment();
            selectedValue = defaultDate.format('DD-MM-YYYY');
        }
    }

    // Inisialisasi daterangepicker
    $('#senddate').daterangepicker({
        autoUpdateInput: false,
        singleDatePicker: true,
        showDropdowns: true,
        startDate: defaultDate,
        locale: { format: 'DD-MM-YYYY' },
        cancelLabel: 'Clear'
    });

    $('#senddate').val(selectedValue);

    // Hapus event lama
    $('#senddate').off('apply.daterangepicker cancel.daterangepicker');

    // Event apply
    $('#senddate').on('apply.daterangepicker', function(ev, picker) {
        const dateStr = picker.startDate.format('DD-MM-YYYY');
        $(this).val(dateStr);
        updateActiveButton(dateStr);
    });

    // Event cancel
    $('#senddate').on('cancel.daterangepicker', function(ev, picker) {
        $(this).val('');
        $('.senddate-btn').removeClass('active').css({
            'background-color': '#ffffff',
            'color': '#007bff'
        });
    });

    // Buat tombol pilihan cepat
    let buttonHtml = '<div style="display:flex; flex-wrap:wrap; gap:5px; margin-top:5px;">';

    options.forEach((opt) => {
        // Cek apakah nilai ini match dengan selectedValue
        const isActive = (selectedValue && opt.value === selectedValue);

        buttonHtml += `<button type="button"
                            class="senddate-btn ${isActive ? 'active' : ''}"
                            data-date="${opt.value}"
                            style="
                                padding: 6px 16px;
                                background-color: ${isActive ? '#007bff' : '#ffffff'};
                                color: ${isActive ? '#ffffff' : '#007bff'};
                                border: 1px solid #007bff;
                                border-radius: 4px;
                                cursor: pointer;
                                font-size: 13px;
                                transition: all 0.3s;
                            "
                            onmouseover="if(!this.classList.contains('active')){this.style.backgroundColor='#007bff'; this.style.color='#ffffff';}"
                            onmouseout="if(!this.classList.contains('active')){this.style.backgroundColor='#ffffff'; this.style.color='#007bff';}"
                            onclick="selectEstpakai('${opt.value}', this)">
                            ${opt.label}
                        </button>`;
    });

    buttonHtml += '</div>';

    // Tambahkan tombol setelah input
    if ($('#senddate_buttons').length === 0) {
        $('#senddate').after(`<div id="senddate_buttons">${buttonHtml}</div>`);
    } else {
        $('#senddate_buttons').html(buttonHtml);
    }
}

// Fungsi update active button
function updateActiveButton(date) {
    $('.senddate-btn').each(function() {
        const isActive = $(this).data('date') === date;
        $(this).toggleClass('active', isActive);

        if (isActive) {
            $(this).css({
                'background-color': '#007bff',
                'color': '#ffffff'
            });
        } else {
            $(this).css({
                'background-color': '#ffffff',
                'color': '#007bff'
            });
        }
    });
}

function selectEstpakai(date, element) {
    $('#senddate').val(date);

    const picker = $('#senddate').data('daterangepicker');
    if (picker) {
        picker.setStartDate(moment(date, 'DD-MM-YYYY'));
    }

    updateActiveButton(date);
}

function getPrefixType(prefix) {
    const cleanPrefix = prefix ? prefix.trim() : '';

    // Cek import: 3 char dan diakhiri 'I'
    if (cleanPrefix.length === 3 && cleanPrefix.endsWith('I')) {
        return 'import';
    }

    // Cek local: 'JI' atau lainnya
    if (cleanPrefix === 'JI') {
        return 'local';
    }

    return 'local'; // default
}

function generateDateOptions(type, docDate = null) {
    // Gunakan docDate jika ada, jika tidak gunakan hari ini
    let baseDate;
    if (docDate) {
        baseDate = moment(docDate, 'DD-MM-YYYY');
        // Jika docDate tidak valid, fallback ke hari ini
        if (!baseDate.isValid()) {
            baseDate = moment();
        }
    } else {
        baseDate = moment();
    }

    let options = [];

    if (type === 'import') {
        for (let i = 1; i <= 6; i++) {
            const date = baseDate.clone().add(i, 'months');
            options.push({
                value: date.format('DD-MM-YYYY'),
                label: `+${i} Bulan`,
                date: date
            });
        }
    } else {
        for (let i = 1; i <= 4; i++) {
            const date = baseDate.clone().add(i, 'weeks');
            options.push({
                value: date.format('DD-MM-YYYY'),
                label: `+${i} Minggu`,
                date: date
            });
        }
    }

    return options;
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

function showHistoryHarga()
{
    let idbarang = $.trim($('#idbarang').val() || '');
    let nmbarang = $.trim($('#nmbarang').val() || '');

    if(idbarang==''){
        Swal.fire('Warning','Pilih barang terlebih dahulu','warning');
        return;
    }

    $('#history_idbarang').val(idbarang);
    $('#history_nmbarang').val(nmbarang);

    $('#bodyHistoryHarga').html(
        '<tr><td colspan="7" class="text-center">'+
        '<i class="fa fa-spinner fa-spin"></i> Loading...'+
        '</td></tr>'
    );

    $('#modalHistoryHarga').modal('show');

    $.ajax({
        url : HOST_URL + '/purchase/trans/historyHargaPO',
        type: 'GET',
        data: {idbarang:idbarang},
        dataType:'json',

        success:function(res){

            let html='';

            if(res.data.length==0){

                html='<tr><td colspan="7" class="text-center">Tidak ada history harga</td></tr>';

            }else{

                $.each(res.data,function(i,row){

                    // Format harga mengikuti 4 digit desimal (NUMERIC 18,4)
                    let hargaFormatted = poFormatValue(row.harga, PO_DECIMAL_DIGITS);

                    html+=`
                    <tr>
                        <td class="text-center">${i+1}</td>
                        <td>${row.docdate}</td>
                        <td>${row.docno}</td>
                        <td>${row.supplier}</td>
                        <td class="text-end">${hargaFormatted}</td>
                        <td class="text-center">${row.currcode}</td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-success pilihHarga"
                                    data-harga="${row.harga}">
                                <i class="fa fa-check"></i>
                            </button>
                        </td>
                    </tr>
                    `;
                });

            }

            $('#bodyHistoryHarga').html(html);

        }
    });
}

$(document).on('click','.pilihHarga',function(){

    let harga = $(this).data('harga');

    let hargaFormatted = poFormatValue(harga, PO_DECIMAL_DIGITS);

    $('#harga').val(hargaFormatted);

    $('#harga').trigger('input');

    $('#harga').trigger('keyup');
    $('#modalHistoryHarga').modal('hide');

});


$('#unit').select2({
    dropdownParent: $('#modalUpdatePO'),

    ajax: {
        url: HOST_URL + 'api/globalmodule/list_unit_item',

        type: 'GET',
        dataType: 'json',
        delay: 250,

        data: function (params) {

            return {
                idbarang: $.trim($('#idbarang').val()),

                _search_: params.term || ''
            };

        },

        processResults: function (data) {

            return {
                results: $.map(data.items, function (item) {

                    return {
                        id: $.trim(item.idunit),
                        text: $.trim(item.idunit),

                        basic_value: item.basic_value,
                        conv_value: item.conv_value,
                        idunit_tax: item.idunit_tax,
                        cdefault: item.cdefault
                    };

                })
            };

        }

    },

    placeholder: 'Pilih Satuan',
    allowClear: true
});

// =====================================================
// FUNGSI AMBIL NILAI ANGKA
// =====================================================
function getNumericValue(selector) {

    let value = $(selector).val() || 0;

    // Gunakan fungsi convert jika sudah tersedia
    if (typeof convertToDbNumber === 'function') {
        return parseFloat(convertToDbNumber(value)) || 0;
    }

    // Fallback
    value = value.toString()
        .replace(/\./g, '')
        .replace(',', '.');

    return parseFloat(value) || 0;
}


// =====================================================
// FUNGSI SET NILAI
// =====================================================
function setNumericValue(selector, value) {

    value = parseFloat(value) || 0;

    // Jika menggunakan plugin jtsseparator
    if (typeof setJtsValue === 'function') {

        setJtsValue(selector, value);

    } else {

        $(selector).val(value);

    }
}


// =====================================================
// HITUNG TOTAL DISCOUNT DAN NILAI
// =====================================================
function calculatePODiscount() {

    // ==========================================
    // AMBIL DATA
    // ==========================================
    let qty = getNumericValue('#qty');
    let harga = getNumericValue('#harga');
    let multidisc = getNumericValue('#multidisc');

    let multidisctype = ($('#multidisctype').val() || 'NILAI')
        .toUpperCase();


    // ==========================================
    // NILAI KOTOR
    // ==========================================
    let subtotal = qty * harga;

    let totalDiscount = 0;


    // ==========================================
    // DISCOUNT NILAI
    //
    // Qty × Discount
    // ==========================================
    if (multidisctype === 'NILAI') {

        totalDiscount = qty * multidisc;

    }


        // ==========================================
        // DISCOUNT PERCENT
        //
        // Qty × Harga × % / 100
    // ==========================================
    else if (
        multidisctype === 'PERCENT' ||
        multidisctype === '%'
    ) {

        totalDiscount =
            subtotal * multidisc / 100;

    }


    // ==========================================
    // NILAI AKHIR
    //
    // Qty × Harga - Total Discount
    // ==========================================
    let nilai = subtotal - totalDiscount;


    // ==========================================
    // JANGAN MINUS
    // ==========================================
    if (nilai < 0) {
        nilai = 0;
    }


    // ==========================================
    // UPDATE FIELD
    // ==========================================
    setNumericValue('#totaldiscount', totalDiscount);

    setNumericValue('#nilai', nilai);


    // Debug
    console.log({
        qty: qty,
        harga: harga,
        multidisc: multidisc,
        multidisctype: multidisctype,
        subtotal: subtotal,
        totalDiscount: totalDiscount,
        nilai: nilai
    });
}
// =====================================================
// EVENT QUANTITY
// =====================================================
$(document).on(
    'input change keyup',
    '#qty',
    function () {

        calculatePODiscount();

    }
);


// =====================================================
// EVENT HARGA
// =====================================================
$(document).on(
    'input change keyup',
    '#harga',
    function () {

        calculatePODiscount();

    }
);


// =====================================================
// EVENT DISCOUNT DIKETIK
// =====================================================
$(document).on(
    'input change keyup',
    '#multidisc',
    function () {

        calculatePODiscount();

    }
);


// =====================================================
// EVENT JENIS DISCOUNT
// =====================================================
$(document).on(
    'change',
    '#multidisctype',
    function () {

        calculatePODiscount();

    }
);

/*ubah currency */
function updateExchangeRate() {

    var $currcode = $('[name="currcode"]');

    var currcode = $.trim(
        $currcode.val() || ''
    ).toUpperCase();

    // =============================================
    // TIDAK ADA CURRENCY
    // =============================================

    if (!currcode) {

        setJtsValue(
            '[name="kurs"]',
            0
        );

        return;
    }


    // =============================================
    // IDR SELALU 1
    // =============================================

    if (currcode === 'IDR') {

        setJtsValue(
            '[name="kurs"]',
            1
        );

        $('[name="kurs"]')
            .prop('readonly', true);

        return;
    }


    // =============================================
    // SELAIN IDR
    // =============================================

    if (!poHeaderLocked) {
        $('[name="kurs"]')
            .prop('readonly', false);
    }


    // =============================================
    // AMBIL DATA CURRENCY
    // =============================================

    var currencyData = $currcode
        .find('option:selected')
        .data('currency-data');


    // Fallback Select2
    if (!currencyData) {

        var select2Data = $currcode.select2('data');

        if (
            select2Data &&
            select2Data.length > 0
        ) {

            currencyData = select2Data[0];

        }

    }


    if (
        !currencyData ||
        !currencyData.idcurr
    ) {

        console.warn(
            'ID Currency tidak ditemukan'
        );

        return;
    }


    // =============================================
    // AMBIL DOCDATE
    // =============================================

    var docdate = $.trim(
        $('[name="docdate"]').val() || ''
    );


    if (!docdate) {

        console.warn(
            'Document Date belum diisi'
        );

        return;
    }


    // =============================================
    // LOADING
    // =============================================

    $.ajax({

        type: 'GET',

        url:
            HOST_URL +
            'api/globalmodule/get_exchange_rate',

        data: {
            idcurr: currencyData.idcurr,
            docdate: docdate
        },

        dataType: 'json',

        success: function (response) {

            if (
                response &&
                response.status === true &&
                response.data &&
                response.data.nilai !== null &&
                response.data.nilai !== undefined
            ) {

                var nilaiKurs = response.data.nilai;

                setJtsValue(
                    '[name="kurs"]',
                    nilaiKurs
                );

            } else {

                console.warn(
                    'Exchange rate tidak ditemukan'
                );

                // JANGAN OTOMATIS JADI 0
                // Biarkan nilai sebelumnya
            }

        },

        error: function (xhr) {

            console.error(
                'Gagal mengambil exchange rate:',
                xhr.responseText
            );

        }

    });

}

$(document).on(
    'change',
    '[name="currcode"]',
    function () {

        updateExchangeRate();

    }
);

$(document).on(
    'change',
    '[name="docdate"]',
    function () {

        updateExchangeRate();

    }
);

$(document).ready(function () {

    // Default currency
    // loadDefaultCurrency('IDR');

    // setJtsValue(
    //     '[name="kurs"]',
    //     convertToDbNumber(1)
    // );

    // $('[name="kurs"]').prop('readonly', true);

});
/*ubah currency end*/


$(document).ready(function() {
    // Handle form submission event
    // Handle form submission event


    tablePOTrx();
    tablePOApprvTrx();
    tablePODetail();
    //read_qrcode();

    // Isi badge jumlah "Daftar PO Belum Approve" saat halaman pertama dibuka,
    // independen dari proses draw DataTable yang ada di hidden tab.
    if ($('#pending-count').length) {
        loadPendingCount();

        // Saat tab "Daftar PO Belum Approve" dibuka, samakan ulang ukuran kolom
        // dan reload datanya supaya hitungan docno selalu ter-update.
        var $pendingTab = $('#pending-tab');
        if ($pendingTab.length) {
            $pendingTab.on('shown.bs.tab', function () {
                var $tbl = $('#tablepoapprvTrx');
                if ($tbl.length) {
                    $tbl.DataTable().columns.adjust();
                    $tbl.DataTable().ajax.reload(null, false);
                }
                loadPendingCount();
            });
        }
    }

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

    // kunci header PO kalau detail sudah terisi
    applyPOHeaderLock();

    $("#loadMe").modal("hide");


});
// ===== BULK APPROVE PO (daftar PO belum approve) =====
var PO_SEL = '#tablepoapprvTrx .row-approve';
function poApprvSelected() {
    var d = { docnos: [], statuses: [] };
    jQuery(PO_SEL + ':checked').each(function () {
        d.docnos.push(jQuery(this).val());
        d.statuses.push(jQuery(this).data('status') || 'F');
    });
    return d;
}
function poApprvCounter() {
    var n = jQuery(PO_SEL + ':checked').length;
    jQuery('#count-selected-po').text(n);
    jQuery('#btn-approve-selected-po').prop('disabled', n === 0);
}
jQuery(document).on('change', PO_SEL, function () { poApprvCounter(); poApprvSyncHeader(); });
jQuery(document).on('change', '#check-all-po', function () {
    jQuery(PO_SEL).prop('checked', jQuery(this).prop('checked'));
    poApprvCounter();
    poApprvSyncHeader();
});
jQuery(document).on('draw.dt', function (e, s) { if (s && s.nTable && s.nTable.id === 'tablepoapprvTrx') { jQuery('#check-all-po').prop('checked', false).prop('indeterminate', false); poApprvCounter(); } });

/* Sinkronkan checkbox header dengan keadaan baris:
   semua baris tercentang -> header tercentang
   sebagian tercentang     -> header tidak tercentang (tampil dash/indeterminate)
   tidak ada yang tercentang -> header kosong */
function poApprvSyncHeader() {
    var $rows   = jQuery(PO_SEL);
    var total   = $rows.length;
    var checked = $rows.filter(':checked').length;

    jQuery('#check-all-po')
        .prop('checked', total > 0 && checked === total)
        .prop('indeterminate', checked > 0 && checked < total);
}
jQuery(document).on('click', '#btn-approve-selected-po', function () {
    if (typeof guardPeriodeTutup === 'function' && !guardPeriodeTutup()) return;
    var p = poApprvSelected(); if (!p.docnos.length) return;
    var t = 'Approve ' + p.docnos.length + ' dokumen PO?';
    Swal.fire({ title: t, text: 'Status dokumen terpilih akan diubah menjadi APPROVED', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, approve', cancelButtonText: 'Batal' }).then(function (r) {
        if (!r.isConfirmed) return;
        var btn = jQuery('#btn-approve-selected-po'); btn.prop('disabled', true);
        jQuery.ajax({ url: HOST_URL + '/purchase/trans/approveMultiPO', type: 'POST', data: { docnos: p.docnos, statuses: p.statuses }, dataType: 'json',
            success: function (res) { btn.prop('disabled', false);
                if (!res || !res.success) { Swal.fire('Gagal', (res && res.message) ? res.message : 'Terjadi kesalahan', 'error'); poApprvCounter(); return; }
                var lines = [res.count_approved + ' dokumen berhasil di-approve.'];
                res.failed.forEach(function (f) { lines.push('GAGAL: ' + f.message); });
                Swal.fire({ icon: res.count_failed === 0 ? 'success' : 'warning', title: res.count_failed === 0 ? 'Berhasil' : 'Sebagian berhasil', text: lines.join(' ; ') })
                    .then(function () { reload_tablePOTrx(); reload_tablePOApprvTrx(); jQuery('#check-all-po').prop('checked', false); poApprvCounter(); });
            },
            error: function () { btn.prop('disabled', false); poApprvCounter(); Swal.fire('Error', 'Tidak dapat terhubung ke server', 'error'); }
        });
    });
});

// buka tab Belum Approve bila URL memakai ?tab=pending
jQuery(function () {
    try {
        var p = new URLSearchParams(window.location.search).get('tab');
        if (p === 'pending') {
            var el = document.getElementById('pending-tab');
            if (el) { el.click(); }
        }
    } catch (e) { }
});