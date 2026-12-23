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

/* VIUW UTAMA*/
function table_trx_pnm_brng_mst() {
    // var lg = languageDatatable;
    var initTable = function () {
        var table = $('#tpnmBrg');
        table.DataTable({
            "processing": true, //Feature control the processing indicator.
            "serverSide": true, //Feature control DataTables' server-side processing mode.
            "order": [], //Initial no order.
            "language": languageDatatable(),
            "paging": true,
            "lengthChange": false,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": false,
            "bFilter": true,
            "lengthMenu": [
                [10, 25, 50, -1],
                ['10 rows', '25 rows', '50 rows', 'Show all']
            ],
            "dom": 'Bfrtip',
            "buttons": [
                'pageLength', 'excel'
            ],
            "ajax": {
                "url": HOST_URL + 'persediaan/trans/list_trx_pnm_brng_mst',
                "type": "POST",
                "data": function (data) {
                    data.tglrange = $('#tglrange').val();
                    data.idbarang = $('#idbarang_filter').val();
                    data.namasupplier = $('#namasupplier').val();
                    data.status = $('#status_filter').val(); //A,P,S,ALL
                },
                "dataFilter": function (data) {
                    var json = jQuery.parseJSON(data);
                    json.draw = json.dataTables.draw;
                    json.recordsTotal = json.dataTables.recordsTotal;
                    json.recordsFiltered = json.dataTables.recordsFiltered;
                    json.data = json.dataTables.data;
                    return JSON.stringify(json); // return JSON string
                }
            },

            //Set column definition initialisation properties.
            //Urutan kolom: No | Action | Docno | Tanggal | Cabang | Bagian | Referensi | Total | Input By | Input Date | Update Date | Status
            "columnDefs": [
                {
                    "targets": [0],          // No.
                    "orderable": false,
                    "className": "text-center"
                },
                {
                    "targets": [1],          // Action
                    "orderable": false,
                    "className": "text-center"
                },
                {
                    "targets": [3],          // Tanggal
                    "className": "text-center"
                },
                {
                    "targets": [7],          // Total (disembunyikan, sama seperti pmk_brng)
                    "visible": false,
                    "orderable": false,
                    "className": "text-end"
                },
                {
                    "targets": [11],         // Status
                    "orderable": false,
                    "className": "text-center"
                }
            ],
            // Di dalam konfigurasi DataTable Anda:
            "drawCallback": function(settings) {
                // Panggil fungsi manual tadi
                updateGrandTotal();
            }

        });

    };


    return initTable();
}

// Fungsi pembantu untuk format ribuan (agar kembali ke format 1.000)
function formatNumber(n) {
    return n.toLocaleString('id-ID');
}

function reloadpnmBrg() {
    var table = $('#tpnmBrg');
    table.DataTable().ajax.reload(); //reload datatable ajax
    //console.log('HALO HALO BANDUNG');
    // Panggil fungsi manual tadi
    updateGrandTotal();
}

    /* Bootstrap 5 tidak punya jQuery plugin .modal() -> pakai API native */
    function pnmHideModal(selector) {
        var node = document.querySelector(selector);

        if (!node) {
            return;
        }

        if (window.bootstrap && window.bootstrap.Modal) {
            var inst = window.bootstrap.Modal.getInstance(node);

            if (inst) {
                inst.hide();
            }

            return;
        }

        if ($.fn.modal) {
            $(selector).modal('hide');
        }
    }

$('#btn-filter-tx').click(function () { //button filter event click
    var table = $('#tpnmBrg');
    table.DataTable().ajax.reload(); //reload datatable ajax
    pnmHideModal('#filter');
    // Panggil fungsi manual tadi
    updateGrandTotal();
});
$('#btn-reset-tx').click(function () { //button reset event click
    $('#form-filter')[0].reset();
    var table = $('#tpnmBrg');
    table.DataTable().ajax.reload(); //reload datatable ajax
    pnmHideModal('#filter');
    // Panggil fungsi manual tadi
    updateGrandTotal();
});

function updateGrandTotal() {
    var docno = $('#docno').val(); // pastikan ada input/hidden field id docno

    /* halaman list tidak memiliki #docno -> tidak perlu request summary */
    if (!docno) {
        return;
    }

    $.ajax({
        url: HOST_URL + 'persediaan/trans/get_summary_pnm',
        type: 'POST',
        data: { docno: docno },
        dataType: 'JSON',
        success: function(response) {
            // Update teks di header tabel
            $('#totalQty').text(response.total_qty);
            $('#totalNilai').text(response.total_nilai);
        },
        error: function() {
            console.log("Gagal mengambil summary");
        }
    });
}




let skipRoleChange = false;


//EDIT ITEM
function documentReadable() {

    //showLoader();

    var docno = $('[name="docno"]').val();

    $.getJSON(HOST_URL + 'persediaan/trans/showing_pnm_brng_mst_tmp', {docno: docno})
        .done(function (response) {

            if (!response.dataTables || !response.dataTables.items.length) {
                hideLoader();
                console.log("Data kosong");
                return;
            }

            const item = response.dataTables.items[0];

            // ===============================
            // SET BASIC FIELD (langsung saja)
            // ===============================
            $('[name="docno"]').val(item.docno).prop('readonly', true);

            let prefixParts = item.docno.trim().split('/');
            $('[name="prefix"]').val(prefixParts[0]).prop('readonly', true);
            $('[name="infix"]').val(prefixParts[1]).prop('readonly', true);
            $('[name="suffix"]').val(prefixParts[2]).prop('readonly', true);

            $('[name="docdate"]').val(item.docdate).prop('disabled', true);
            $('[name="docref"]').val(item.docref).prop('disabled', false);
            $('[name="keterangan"]').val(item.description);

            skipRoleChange = true;

            // ===============================
            // LOAD SEMUA MASTER DATA PARALEL
            // ===============================

            const branch1 = $.getJSON(HOST_URL + 'api/globalmodule/list_branchjob', {var: item.cabang});
            const branch2 = $.getJSON(HOST_URL + 'api/globalmodule/list_branchjob', {var: item.cabang_sent});
            // const locFrom = $.getJSON(HOST_URL + 'api/globalmodule/list_mlocation', {var: item.idlocation_dtl});
            // const locTo = $.getJSON(HOST_URL + 'api/globalmodule/list_mlocation', {var: item.idlocation_to});
            // const locTransit = $.getJSON(HOST_URL + 'api/globalmodule/list_mlocation', {var: item.idlocation_transit});
            const locCostCenter = $.getJSON(HOST_URL + 'api/globalmodule/list_costcenter', {var: item.idcostcenter});

            $.when(branch1, branch2, locCostCenter)
                .done(function (b1, b2, l1) {

                    setSelect2('[name="cabang"]', b1[0].items[0], 'nmbranch', 'idbranch');
                    setSelect2('[name="idcostcenter"]', l1[0].items[0], 'nmcostcenter', 'idcostcenter');
                    // setSelect2('[name="idlocation_dtl"]', l1[0].items[0], 'nmlocation', 'idlocation');
                    // setSelect2('[name="idlocation_to"]', l2[0].items[0], 'nmlocation', 'idlocation');
                    // setSelect2('[name="idlocation_transit"]', l3[0].items[0], 'nmlocation', 'idlocation');


                    hideLoader();

                });
            hideLoader();
        })
        .fail(function () {
            console.log("Failed To Loading Data");
            hideLoader();
        })
        .always(function () {
            hideLoader();
        });

    hideLoader();
}


// ===============================
// Helper Function (Lebih Bersih)
// ===============================
function setSelect2(selector, data, textField, valueField) {
    if (!data) return;

    var option = new Option(data[textField], data[valueField], true, true);
    $(selector)
        .append(option)
        .trigger('change')
        .prop('disabled', true);
}

/* FOR INPUT FUNCTION */


// +++++++++++++++++++++++++++++++++++++++++++++++++++++ RANAH GROUP ++++++++++++++++++++++++++++++++++++++++//

var defaultInitialGroupBrng = '';
$("#idbarang").select2({
    placeholder: "Choose Your Item List",
    allowClear: true,
    width: '100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_item',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialGroupBrng,
                _parameterx_: defaultInitialGroupBrng,
                loccode: $('[name="idlocation_dtl"]').val(),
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
    escapeMarkup: function (markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatItem, // omitted for brevity, see the source of this page
    templateSelection: formatItemSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    var idlocation = $('[name="idlocation_dtl"]').val();

    if (!idlocation || idlocation.trim() === '') {

        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Silakan pilih gudang terlebih dahulu.'
        });

        $('#saveAjusment').prop('disabled', true);

        return; // hentikan proses

    } else {
        $('#saveAjusment').prop('disabled', false);
    }


    var data = e.params.data;

    $('[name="nmbarang"]').val(data.nmbarang.trim()).prop("readonly", true);

    // Satuan default dari item, tetap bisa diganti (selectable)
    setUnitDtl(data.unit);

    //$('[name="batch"]').val(data.batch.trim()).prop("readonly", true);

    let qty = (data.sisaonhand && data.sisaonhand !== '') ? data.sisaonhand : 0;
    $('[name="qtystock"]').val(qty).prop("readonly", true);
});



let isLoadingUpdate = false;
$(document).on('change blur', '.getsisastock', function () {
    if (isLoadingUpdate) return;
  getSisaStock();
});

//class getLastStock setiap ada pergerakan dari getLastStock class , input on blur on select selalu menjalankan fungsi getSisaStock(), dan fix ajax saya
function getSisaStock() {
    let row = $(this).closest('tr'); // kalau di table

    let idlocation = $('#idlocation').val(); // gudang
    let idbarang       = $('[name="idbarang"]').val();
    let batch          = $('[name="batch"]').val();
    let idlocation_dtl = $('[name="idlocation_dtl"]').val();

    if (!idbarang || !idlocation_dtl) {
        return;
    }

    $.ajax({
        url: HOST_URL + 'api/globalmodule/list_avg_stock',
        type: 'POST',
        dataType: 'json',

        data: {
            _parameterx_: idbarang,
            _var_: batch,
            loccode: idlocation_dtl
        },

        success: function (response) {

            if (!response || !response.items || response.items.length === 0) {

               // $('[name="qtystock"]').val(0).prop("readonly", true);
                return;
            }

            let data = response.items[0];

            $('[name="nmbarang"]').val((data.nmbarang || '').trim()).prop("readonly", true);

            $('[name="qtystock"]').val((data.qty || '').trim()).prop("readonly", false);

            // Harga (avg cost) bisa mengandung 4 desimal -> tampilkan dengan separator
            setJtsValue('#val', (data.avg_cost || '').trim());
            $('[name="val"]').prop("readonly", false);

            // Satuan tidak ditimpa jika user sudah memilih (tetap selectable)
            if ($.trim($('#unit').val() || '') === '') {
                setUnitDtl(data.unit);
            }
            $('[name="currency"]').val((data.defaultcurrency || '').trim()).prop("readonly", true);

            // Nilai selalu = qty x harga (bukan disamakan dengan avg cost)
            $('[name="valsum"]').prop("readonly", true);
            hitungValsumDtl();

     /*       if (data.batch) {
                $('#batch').val(data.batch).trigger('change');
            }*/

            let qty = (data.qty && data.qty !== '') ? data.qty : 0;

            $('[name="qtystock"]').val(qty).prop("readonly", true);

        },

        error: function () {

            console.log("Failed get stock data");

            $('[name="qtystock"]').val(0).prop("readonly", true);

        }

    });

}


/* Format Group */
function formatItem(repo) {
    if (repo.loading) return repo.text;
    var markup = "<div class='select2-result-repository__description'>" + repo.idbarang + "   <i class='fa fa-circle-o'></i>   " + repo.nmbarang + "</div>";
    return markup;
}

function formatItemSelection(repo) {
    return repo.nmbarang || repo.text;
}



$("#batch").select2({
    placeholder: "Choose Your Specification / Batch",
    allowClear: true,
    width: "100%",

    ajax: {
        url: HOST_URL + 'api/globalmodule/list_batch_item',
        type: 'POST',
        dataType: 'json',
        delay: 250,

        data: function (params) {
            var idbarang = $("#idbarang").val();
            var loccode = $("#idlocation_dtl").val();
            return {
                term: params.term,
                _parameterx_: (idbarang && idbarang.trim() !== '') ? idbarang : '-',
                loccode: loccode,
            };
        },

        processResults: function (data) {

            var results = $.map(data.items, function (item) {
                return {
                    id: item.batch,
                    text: item.batch
                };
            });

            return {
                results: results
            };
        },

        cache: true
    },

    templateResult: formatBatch,
    templateSelection: formatBatchSelection,

    escapeMarkup: function (markup) {
        return markup;
    }

});


// ===============================
// SATUAN (UNIT) — pilih dari master mbarang_unit
// ===============================
$("#unit").select2({
    placeholder: "Pilih Satuan",
    allowClear: true,
    width: "100%",
    dropdownParent: $("#modalDetailpnm"),

    ajax: {
        url: HOST_URL + 'api/globalmodule/list_unit_item',
        type: 'POST',
        dataType: 'json',
        delay: 250,

        data: function (params) {
            return {
                idbarang: $.trim($('#idbarang').val() || ''),
                _search_: params.term || ''
            };
        },

        processResults: function (data) {

            return {
                results: $.map((data && data.items) || [], function (item) {

                    return {
                        id: $.trim(item.idunit),
                        text: $.trim(item.idunit),
                        conv_value: item.conv_value,
                        cdefault: $.trim(item.cdefault || '')
                    };

                })
            };
        },

        cache: false
    }
});


// Set satuan terpilih (default dari item) — tetap bisa diubah user
function setUnitDtl(unit) {

    unit = $.trim(unit || '');

    let $unit = $('#unit');

    if (unit === '') {
        $unit.empty().val(null).trigger('change');
        return;
    }

    $unit.empty()
        .append(new Option(unit, unit, true, true))
        .val(unit)
        .trigger('change');
}


function formatBatch(repo) {

    if (repo.loading) return repo.text;

    return '<div class="select2-result-repository__description">' +
        repo.text +
        '</div>';
}


function formatBatchSelection(repo) {

    return repo.text || repo.id || '';

}


/* =========================================================
 * FORMAT ANGKA DETAIL (Qty / Harga / Nilai)
 * Menggantikan _jtsseparator khusus field detail, karena
 * _jtsseparator global bermasalah untuk input desimal:
 *   - "3000."  -> "3,000" (titik desimal hilang, tidak bisa lanjut ketik)
 *   - lebih dari satu titik -> fungsi berhenti (return) sehingga
 *     tampilan bisa campur koma & titik, mis. "3,000.1,100"
 * Aturan formatter ini:
 *   - koma SELALU pemisah ribuan (dibuang saat hitung)
 *   - hanya satu titik desimal; titik berikutnya diabaikan
 *   - jumlah desimal dibatasi sesuai kolom numeric database:
 *       qty / qtystock  numeric(18,2) -> 2 desimal
 *       val / valsum    numeric(18,4) -> 4 desimal
 *   - titik desimal di akhir tetap ditampilkan agar user bisa lanjut
 *     mengetik angka desimal
 *   - posisi kursor dipertahankan saat mengetik di tengah angka
 * ========================================================= */
const JTS_DECIMAL_LIMIT = {
    qty: 2,
    val: 4,
    valsum: 4   // tampilan & simpan 4 desimal (kolom valsum numeric(18,4))
};

function jtsFormatNumber(raw, maxDec) {
    let str = (raw === null || raw === undefined) ? '' : String(raw);

    // hanya izinkan digit, titik, dan koma
    str = str.replace(/[^0-9.,]/g, '');

    // koma = pemisah ribuan -> dibuang
    str = str.replace(/,/g, '');

    if (str === '') return '';

    let endsWithDot = /\.$/.test(str);

    // hanya titik pertama yang dianggap desimal, sisanya digabung
    let parts = str.split('.');
    let intPart = parts.shift() || '';
    let decPart = parts.join('');

    // buang nol di depan (007 -> 7)
    intPart = intPart.replace(/^0+(?=\d)/, '');

    if (maxDec !== null && maxDec !== undefined && maxDec >= 0) {
        decPart = decPart.substring(0, maxDec);
    }

    intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    if (decPart !== '') {
        return (intPart === '' ? '0' : intPart) + '.' + decPart;
    }

    if (endsWithDot) {
        return (intPart === '' ? '0' : intPart) + '.';
    }

    return intPart;
}

function jtsSetCaretByDigits(el, formatted, digitsBefore) {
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
    } catch (e) {
        // input type tertentu tidak mendukung setSelectionRange
    }
}

function jtsApplyNumberFormat(el, maxDec) {
    let oldValue = el.value || '';
    let caretAtEnd = (el.selectionStart === null || el.selectionStart === oldValue.length);
    let caretPos = (el.selectionStart === null) ? oldValue.length : el.selectionStart;
    let digitsBefore = (oldValue.substring(0, caretPos).match(/[0-9]/g) || []).length;

    let formatted = jtsFormatNumber(oldValue, maxDec);

    if (formatted === oldValue) return;

    el.value = formatted;

    if (document.activeElement !== el) return;

    if (caretAtEnd) {
        try {
            el.setSelectionRange(formatted.length, formatted.length);
        } catch (e) {
            // abaikan
        }
        return;
    }

    jtsSetCaretByDigits(el, formatted, digitsBefore);
}

function setJtsValue(selector, value) {
    let el = $(selector)[0];
    if (!el) return;

    let raw = (value === null || value === undefined) ? '' : String(value).trim();

    if (raw === '') {
        el.value = '';
        return;
    }

    let maxDec = JTS_DECIMAL_LIMIT.hasOwnProperty(el.id) ? JTS_DECIMAL_LIMIT[el.id] : 4;
    el.value = jtsFormatNumber(raw, maxDec);
}

// Format saat mengetik (qty, harga, nilai)
$(document).on('input', '#qty, #val, #valsum', function () {
    let maxDec = JTS_DECIMAL_LIMIT.hasOwnProperty(this.id) ? JTS_DECIMAL_LIMIT[this.id] : 4;
    jtsApplyNumberFormat(this, maxDec);
});

// Field .jtsseparator lain (jika ada) tetap memakai helper global
$(document).on('input', '.jtsseparator', function () {
    if (JTS_DECIMAL_LIMIT.hasOwnProperty(this.id)) return; // sudah ditangani formatter detail
    _jtsseparator(this);
});

function new_spec() {

    let idlocation_dtl = $('[name="idlocation_dtl"]').val();
    let idbarang = $('[name="idbarang"]').val();

    if (!idbarang || !idlocation_dtl) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Pilih Gudang dan ID Barang terlebih dahulu'
        });
        return;
    }

    Swal.fire({
        title: 'New Batch/Specification',
        html: '<input type="text" id="newbatch" class="swal2-input" style="text-transform: uppercase;" placeholder="New Batch/Spec">',
        confirmButtonText: 'Process',
        focusConfirm: false,
        preConfirm: () => {
            const newbatch = $.trim(Swal.getPopup().querySelector('#newbatch').value).toUpperCase()
            //const password = Swal.getPopup().querySelector('#password').value
            if (!newbatch) {
                Swal.showValidationMessage(`Fill The New Batch`)
                return false
            }
            return {newbatch: newbatch}
        }
    }).then((result) => {

        if (!result.isConfirmed || !result.value) return;

        let newBatchValue = result.value.newbatch;

        $.ajax({
            type: "POST",
            url: HOST_URL + 'api/globalmodule/add_newbatch' + '',
            dataType: 'json',
            data: {
                'loccode': idlocation_dtl,
                'idbarang': idbarang,
                'batch': newBatchValue,
            },
            success: function (datax) {
                if (datax.status) {

                    // tampilkan batch baru pada dropdown lalu pilih otomatis
                    let $batch = $('#batch');
                    let exists = $batch.find('option').filter(function () {
                        return $(this).val() === newBatchValue;
                    }).length > 0;

                    if (!exists) {
                        $batch.append(new Option(newBatchValue, newBatchValue, true, true));
                    }

                    $batch.val(newBatchValue).trigger('change');

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: datax.messages,
                        backdrop: true,
                        allowOutsideClick: false,
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: datax.messages,
                        backdrop: true,
                        allowOutsideClick: false,
                    })
                }

            },
            error: function (jqXHR, textStatus, errorThrown) {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Unable To Response Data',
                    backdrop: true,
                    allowOutsideClick: false,
                })

            }
        });

    })
}


function editsearchitem(e) {
    Swal.fire({
        title: 'Peringatan..!!!',
        text: 'Would be change? ' + e,
        backdrop: true,
        allowOutsideClick: false,
        showConfirmButton: true,
        showDenyButton: true,
        showCancelButton: false,
        confirmButtonText: `Ok`,
        icon: 'question',
        //denyButtonText: `Don't save`,
    }).then((result) => {
        /* Read more about isConfirmed, isDenied below */
        if (result.isConfirmed) {
            window.location.replace(HOST_URL + 'master/item/edit' + '/?var=' + e)
        } else if (result.isDenied) {
            return false;
        }
    })
}


/* TABLE PP DETAIL */
function tabletmpSPKDetail() {
    /* Tabel PP Detail */
    var initTable = function () {
        var table = $('#tmptabpnmsdtl');
        table.DataTable({
            "processing": true, //Feature control the processing indicator.
            "serverSide": true, //Feature control DataTables' server-side processing mode.
            "language": languageDatatable(),
            "paging": false,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": false,
            "bFilter": true,
            "iDisplayLength": -1,
            "ajax": {
                "url": HOST_URL + 'persediaan/trans/list_tmp_pnm_brng_dtl',
                "type": "POST",
                "data": function (data) {
                    //data.searchfilter = $('#searchitem').val()+'';
                    //data.idbarang = $('#idbarang').val()+'';
                    //data.idposition = $('#idposition').val()+'';
                },
                "dataFilter": function (data) {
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
                    "targets": [-1],
                    "orderable": false
                }
            ],
            // Di dalam konfigurasi DataTable Anda:
            "drawCallback": function(settings) {
                // Panggil fungsi manual tadi
                updateGrandTotal();
            }
        });
    }

    return initTable();

}


function reload_pemakaian_dtl() {
    var table = $('#tmptabpnmsdtl');
    table.DataTable().ajax.reload(); //reload datatable ajax
}


// CHECK ALL
$('#tmptabpnmsdtl thead').on('change', '#checkAll', function () {
    const checked = this.checked;

    $('#tmptabpnmsdtl tbody .row-check').prop('checked', checked);
});

// JIKA SALAH SATU ROW UNCHECK → CHECKALL MATI
$('#tmptabpnmsdtl tbody').on('change', '.row-check', function () {
    const total = $('#tmptabpnmsdtl tbody .row-check').length;
    const checked = $('#tmptabpnmsdtl tbody .row-check:checked').length;

    $('#checkAll').prop('checked', total === checked);
});

$('#tmptabpnmsdtl').on('draw.dt', function () {
    $('#checkAll').prop('checked', false);
});

function getSelectedPPDetail() {
    return $('#tmptabpnmsdtl tbody .row-check:checked')
        .map(function () {
            return $(this).val();
        }).get();
}

function getCheckedDetailIds() {
    let ids = [];
    $('.row-check:checked').each(function () {
        ids.push($(this).val());
    });
    return ids;
}


function setSelect2Ajax(selector, value, text) {
    if (!value) return;

    let option = new Option(text || value, value, true, true);
    $(selector).append(option).trigger('change');
}


function updatepnmBrgDtl() {
    isLoadingUpdate = true;
    const ids = getCheckedDetailIds();

    if (!ids || ids.length === 0) {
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

    $.ajax({
        url: HOST_URL + 'persediaan/trans/get_tmp_pnm_brng_dtl',
        type: 'GET',
        data: { id: ids[0] },
        dataType: 'json',
        success: function (json) {

            $('[name="idlocation_dtl"]').empty().trigger('change');
            $('#idbarang').empty().trigger('change');
            $('#batch').empty().trigger('change');
            $('#unit').empty().trigger('change');
            $('#iduniq').val(res.data.iduniq);
            if (!json.dataTables.status) return;

            let data = json.dataTables.items[0];

            /*
            =========================
            TRIM DATA (CHAR FIX)
            =========================
            */

            data.idbarang   = (data.idbarang || '').trim();
            data.idlocation = (data.idlocation || '').trim();
            data.batch      = (data.batch || '').trim();
            data.dk         = (data.dk || '').trim();
            data.docno      = (data.docno || '').trim();
            data.nmbarang   = (data.nmbarang || '').trim();
            data.unit       = (data.unit || '').trim();
            data.val       = (data.val || '').trim();
            data.valsum       = (data.valsum || '').trim();

            /*
            =========================
            SET FORM
            =========================
            */

            $('#idurut').val(data.idurut);
            $('#description').val(data.description);
            $('#docno').val(data.docno);
            $('#dk').val(data.dk).trigger('change');

            $('#valqty').val(data.valqty);
            $('#qtystock').val(data.qtystock);

            $('#nmbarang').val(data.nmbarang);
            setUnitDtl(data.unit); // satuan tersimpan, tetap bisa diubah
// Contoh implementasi saat data diterima dari AJAX

            // $('#qty').val(data.qty);
            // $('#val').val(data.val);
            // $('#valsum').val(data.valsum);

            // Mengisi field secara otomatis dengan separator dari separator
            setJtsValue('#qty', data.qty);
            setJtsValue('#val', data.val);
            setJtsValue('#valsum', data.valsum);

            // Jika nilai tersimpan kosong / 0 padahal qty & harga ada, hitung ulang (qty x harga)
            if (convertToDbNumber(data.valsum) === 0) {
                hitungValsumDtl();
            }


//             $('#qty').val(_jtsseparator(data.qty));
//             $('#val').val(_jtsseparator(data.val));
//             $('#valsum').val(_jtsseparator(data.valsum));
            $('#currency').val(data.currency);

            /*
            =========================
            RESET SELECT2
            =========================
            */


            /*
            =========================
            1. LOAD LOCATION
            =========================
            */

            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_mlocation',
                data: { var: data.idlocation },
                dataType: 'json'
            }).then(function (resLocation) {

                if (!resLocation.items || resLocation.items.length === 0) return;

                let loc = resLocation.items[0];

                loc.idlocation = (loc.idlocation || '').trim();

                let optionLoc = new Option(loc.nmlocation, loc.idlocation, true, true);

                $('[name="idlocation_dtl"]')
                    .append(optionLoc)
                    .trigger('change');

                /*
                =========================
                2. LOAD ITEM
                =========================
                */

                return $.ajax({
                    type: 'POST',
                    url: HOST_URL + 'api/globalmodule/list_item',
                    data: {
                        var: data.idbarang,
                        //loccode: loc.idlocation
                    },
                    dataType: 'json'
                });

            }).then(function (resItem) {

                if (!resItem || !resItem.items || resItem.items.length === 0) return;

                let item = resItem.items[0];

                item.idbarang = (item.idbarang || '').trim();

                let optionItem = new Option(item.nmbarang, item.idbarang, true, true);

                $('#idbarang')
                    .append(optionItem)
                    .trigger('change');

                $('#idbarang').trigger({
                    type: 'select2:select',
                    params: { data: item }
                });

                // Kembalikan satuan yang tersimpan (handler di atas mengisi satuan default item)
                setUnitDtl(data.unit);

                /*
                =========================
                3. LOAD BATCH
                =========================
                */

                // 🔥 VALIDASI AWAL (INI KUNCI)
                let batchParam = (data.batch || '').trim();

                if (!batchParam) {
                    // batch kosong → stop di sini, tidak lanjut ke AJAX batch
                    $('#batch').val(null);
                    return;
                }

                return $.ajax({
                    type: 'POST',
                    url: HOST_URL + 'api/globalmodule/list_batch_item',
                    data: {
                        _parameterx_: data.idbarang,
                        _var_: batchParam,
                        loccode: $('[name="idlocation_dtl"]').val()
                    },
                    dataType: 'json'
                });

            }).then(function (resBatch) {

                let $batch = $('#batch');
                $batch.empty();

                if (!resBatch || !resBatch.items || resBatch.items.length === 0) {
                    $batch.val(null);
                    return;
                }

                let batch = resBatch.items[0];
                let batchVal = (batch.batch || '').trim();

                // 🔥 double safety (opsional tapi bagus)
                if (!batchVal) {
                    $batch.val(null);
                    return;
                }

                let optionBatch = new Option(batchVal, batchVal, true, true);

                $batch.append(optionBatch);
                $batch.val(batchVal).trigger('change');

            });

            /*
            =========================
            SHOW MODAL
            =========================
            */
            isLoadingUpdate = false;
            $('#modalDetailPemakaianBarang').text('Update Detail');
            $('#modalDetailpnm').modal('show');



        }
    });

}


$('#checkAllDetail').on('change', function () {
    $('.row-check').prop('checked', this.checked);
});

// auto uncheck checkAll jika salah satu dilepas
$(document).on('change', '.row-check', function () {
    if (!this.checked) {
        $('#checkAllDetail').prop('checked', false);
    }
});


$('#btn-filter').click(function () { //button filter event click
    var table = $('#tlistlbm_wacc');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});
$('#btn-reset').click(function () { //button reset event click
    $('#form-filter')[0].reset();
    var table = $('#tlistlbm_wacc');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});


var defaultInitialItem = '';
$("#idbarang_filter").select2({
    placeholder: "Type/ Choose your item",
    allowClear: true,
    dropdownParent: $("#filter"),
    //minimumInputLength: 2, // only start searching when the user has input 3 or more characters
    //maximumSelectionLength: 1,
    multiple: false,
    ajax: {
        url: HOST_URL + 'stock/balance/list_item',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialItem,
                _parameterx_: defaultInitialItem,
                term: params.term,
            };
        },
        processResults: function (data, params) {
            var searchTerm = $("#idbarang_filter").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmbarang, data.items[0].idbarang, true, true);
                $('#idbarang_filter').append(option).trigger('change').select2("close");
                // manually trigger the `select2:select` event
                $('#idbarang_filter').trigger({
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
    escapeMarkup: function (markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatItemFilter, // omitted for brevity, see the source of this page
    templateSelection: formatItemSelectionFilter // omitted for brevity, see the source of this page
}).on("change", function () {
    console.log('Selecting =>' + $(this).val());
    //var table = $('#tsearchitem');
    //table.DataTable().ajax.reload(); //reload datatable ajax
    ///table.append().search( $(this).val() ).draw();
    //$('#filter').modal('hide');
});

/* Format Group */
function formatItemFilter(repo) {
    if (repo.loading) return repo.text;
    var markup = "<div class='select2-result-repository__description'>" + repo.idbarang + "   <i class='fa fa-circle-o'></i>   " + repo.nmbarang + "</div>";
    return markup;
}

function formatItemSelectionFilter(repo) {
    return repo.nmbarang || repo.text;
}


function savePnmBrg() {

    Swal.fire({
        title: 'Konfirmasi',
        text: 'Simpan data Detail?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Simpan',
        cancelButtonText: 'Batal'
    }).then((result) => {

        if (!result.isConfirmed) return;

        // ===============================
        // Ambil dan validasi qty
        // ===============================

        let qtyInput = $('#qty').val();
        let stockInput = $('#qtystock').val();
        let valueQty = $('#valqty').val();
        let vardk = $('#dk').val();
        let varval = $('#val').val();
        let varvalsum = $('#valsum').val();

        let qty = parseFloat(convertToDbNumber(qtyInput)) || 0;
        let qtystock = parseFloat(convertToDbNumber(stockInput)) || 0;
        let valQty = parseFloat(convertToDbNumber(valueQty)) || 0;
        let valVal = parseFloat(convertToDbNumber(varval)) || 0;
        let valValsum = parseFloat(convertToDbNumber(varvalsum)) || 0;

        // Nilai selalu = Qty x Harga.
        // Tampilan #valsum 2 desimal, tetapi yang dikirim/disimpan tetap 4 desimal
        // (kolom valsum numeric(18,4)) supaya tidak kehilangan presisi.
        if (qty > 0 && valVal > 0) {
            valValsum = Number((qty * valVal).toFixed(4));
        }


        // ===============================
        // Siapkan FormData
        // ===============================

        let formData = new FormData(document.getElementById('formPenerimaanStockDtl'));

        formData.append('cabang', $('#cabang').val());
        formData.append('pemohon', $('#pemohon').val());
        //formData.append('idlocation_dtl', $('#idlocation_dtl').val());
        // formData.append('cabang_sent', $('#cabang_sent').val());
        // formData.append('idlocation_to', $('#idlocation_to').val());
        // formData.append('idlocation_transit', $('#idlocation_transit').val());
        formData.append('description', $('#description').val());
        formData.append('docdate', $('#docdate').val());
        formData.append('docref', $('#docref').val());
        formData.append('idcostcenter', $('#idcostcenter').val());

        // Gabungkan docno
        formData.set(
            'docno',
            $('#prefix').val() + '/' +
            $('#infix').val() + '/' +
            $('#suffix').val()
        );

        // Set numeric value yang sudah divalidasi
        formData.set('qty', qty);
        formData.set('qtystock', qtystock);
        formData.set('valqty', valQty);
        formData.set('val', valVal);
        formData.set('valsum', valValsum);
        formData.set('iduniq', iduniq);

        // ===============================
        // AJAX SAVE
        // ===============================

        $.ajax({
            url: HOST_URL + 'persediaan/trans/save_pnm_brng_detail',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,

            success: function (res) {

                if (res.success) {

                    // Swal.fire({
                    //     icon: 'success',
                    //     title: 'Berhasil',
                    //     text: res.message || 'Data Detail berhasil disimpan',
                    //     timer: 2000,
                    //     showConfirmButton: false
                    // });

                    if (res.reload === true) {
                        window.location.reload();
                        return;
                    }

                    $('#modalDetailpnm').modal('hide');
                    reload_pemakaian_dtl();
                    $('#formPenerimaanStockDtl')[0].reset();

                } else {

                    Swal.fire({
                        icon: 'warning',
                        title: (res.code === 'COA') ? 'COA Belum Lengkap' : 'Gagal',
                        text: res.message || 'Gagal menyimpan data'
                    });
                }
            },

            error: function (xhr) {
                console.error(xhr.responseText);

                Swal.fire({
                    icon: 'error',
                    title: 'Server Error',
                    text: 'Terjadi kesalahan server'
                });
            }
        });

    });
}

// ===============================
// VALIDASI BUTTON SAVE
// ===============================
$('#btnAddDetail').on('click', function (e) {
    btnInputDetail();
    // var idlocation_dtl = $('[name="idlocation_dtl"]').val();
    // console.log(idlocation_dtl + "STRING")
    // if (!idlocation_dtl) {
    //     e.preventDefault();
    //
    //     Swal.fire({
    //         icon: 'warning',
    //         title: 'Oops...',
    //         text: 'Semua Inputan Master Tidak Boleh Kosong!',
    //         confirmButtonColor: '#3085d6'
    //     });
    //     return false; // berhenti di sini
    //
    //
    // } else {
    //     // ✅ kalau valid jalankan function
    //
    //
    //
    //
    //
    //
    // }

});


// ===============================
// FUNCTION BUKA MODAL
// ===============================
function btnInputDetail() {
    console.log(" INI KENAPA DI SISI ");


    $('#formPenerimaanStockDtl')[0].reset();
    // Clear select2
    $('#idlocation_dtl').val(null).trigger('change');
    $('#batch').val(null).trigger('change');
    $('#idbarang').val(null).trigger('change');
    $('#unit').empty().val(null).trigger('change');
    $('#idurut').val('');
    $('#modalDetailPemakaianBarang').text('Tambah Item Detail');
    $('#modalDetailpnm').modal('show');
}


let currentKodeSuffix = '';

function generateDocNumber(prefix, infix, suffix) {
    if (!prefix || !infix || !suffix) return;
    $('#docno').val(prefix + '/' + infix + '/' + suffix);
}

$('#cabang').on('change', function () {

    if (skipRoleChange) return;

    let idbranch = $(this).val();

    if (!idbranch) return;

    $.ajax({
        url: HOST_URL + '/persediaan/trans/getBranch_pnm_brng',
        method: 'GET',
        data: {idbranch: idbranch},
        dataType: 'json',
        success: function (res) {

            if (!res.success) {
                Swal.fire('Error', res.message, 'warning');
                return;
            }

            currentKodeSuffix = res.kode_suffix;

            $('#infix').val(res.infix);
            var prefix = res.prefix;
            $('#prefix').val(prefix);
            loadNextSuffixPNM();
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

        }
    });

});

function loadNextSuffixPNM() {
    
    let prefix = $.trim($('#prefix').val()).toUpperCase();
    let infix = $.trim($('#infix').val());


    if (!prefix || !infix || !currentKodeSuffix) return;

    $.ajax({
        url: HOST_URL + '/persediaan/trans/getNextSuffix_ajustment_stock',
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
    loadNextSuffixPNM();
});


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
        data: function (params) {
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
    escapeMarkup: function (markup) {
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
    var markup = "<div class='select2-result-repository__description'>" + repo.idbranch + "   <i class='fa fa-circle-o'></i>   " + repo.nmbranch + "</div>";
    return markup;
}

function formatBranchSelection(repo) {
    return repo.nmbranch || repo.text;
}


var defaultInitialCabangSent = '';
$("#cabang_sent").select2({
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
        data: function (params) {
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
            var searchTerm = $("#cabang_sent").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmbranch, data.items[0].idbranch, true, true);
                $('#cabang_sent').append(option).trigger('change').select2("close");
                // manually trigger the `select2:select` event
                $('#cabang_sent').trigger({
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
    escapeMarkup: function (markup) {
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


/* TABEL LIST PO FINAL */


//OPEN SCANNER
function open_scan() {
    //$('[name="dob"]').datepicker('update',data.dob);
    read_qrcode();
    $('#open_scan').modal('show'); // show bootstrap modal when complete loaded
    $('.modal-title').text('Open Scanner'); // Set title to Bootstrap modal title
}

function read_qrcode() {
    function onScanSuccess(decodedText, decodedResult) {
        play();
        //alert(`Code scanned = ${decodedText}`, decodedResult);
        //alert('Code scanned Kintil= ' + decodedText + '');
        //$('#searchitem').val(decodedText).trigger('keyup');

        $('#searchitem').val(decodedText);
        $('#open_scan').modal('hide');
        var table = $('#tsearchitem');
        table.DataTable().ajax.reload();

        //
        // var _this = $(decodedText); // copy of this object for further usage
        // clearTimeout(timer);
        // timer = setTimeout(function() {
        //     //$('#searchitem').val('');
        //     $('#searchitem').val(decodedText);
        //     $('#open_scan').modal('hide');
        //     var table = $('#tsearchitem');
        //     table.DataTable().ajax.reload();
        // }, 1000);
        html5QrcodeScanner.clear();
    }

    var html5QrcodeScanner = new Html5QrcodeScanner(
        "qr-reader", {fps: 10, qrbox: 250});
    html5QrcodeScanner.render(onScanSuccess);

}

var audio = document.getElementById('chatAudio');

function play() {
    audio.play()
}

function formatNewdept(repo) {
    if (repo.loading) return repo.text;
    var markup = "<div class='select2-result-repository__description'>" + repo.kddept + "   <i class='fa fa-circle-o'></i>   " + repo.nmdept + "  </div>";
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
        data: function (params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialNewDept,
            };
        },
        processResults: function (data, params) {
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
    escapeMarkup: function (markup) {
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
        success: function (data) {
            $("#njurnal").val(data.njurnal);
        },
        error: function (jqXHR, textStatus, errorThrown) {
            alert('Error get data from ajax');
        }
    });
});


$("#docjns").on("change", function () {
    console.log($(this).val() + 'H');
    if ($(this).val() === 'PO') {

        $('.sref').remove();
        $('.sreference').append('<div class="sref"> <label for="description">Reference ID/PO Number</label><select name="docref" id="docref2" class="form-control" required></select></div>');

        //LOAD PO
        var defaultInitialPO = $("#docref2").val();
        $("#docref2").select2({
            placeholder: "Ketik PO Outstanding",
            allowClear: true,
            //minimumInputLength: 2, // only start searching when the user has input 3 or more characters
            maximumSelectionLength: 1,
            multiple: false,
            ajax: {
                url: HOST_URL + 'api/globalmodule/list_outstanding_po',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _search_: params.term, // search term
                        _page_: params.page,
                        _draw_: true,
                        _start_: 1,
                        _perpage_: 2,
                        _paramglobal_: defaultInitialPO,
                        _parameterx_: defaultInitialPO,
                        term: params.term,
                    };
                },
                processResults: function (data, params) {

                    var searchTerm = $("#docref2").data("select2").$dropdown.find("input").val();
                    if (data.items.length === 1 && data.items[0].text === searchTerm) {
                        var option = new Option(data.items[0].docno, data.items[0].docno, true, true);
                        $('#docref2').append(option).trigger('change').select2("close");
                        // manually trigger the `select2:select` event
                        $('#docref2').trigger({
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
                cache: true
            },
            escapeMarkup: function (markup) {
                return markup;
            }, // let our custom formatter work
            // minimumInputLength: 1,
            templateResult: formatOutstandingPO, // omitted for brevity, see the source of this page
            templateSelection: formatOutstandingPOSelection // omitted for brevity, see the source of this page
        }).on("change", function () {

        });


        /* Format Group */
        function formatOutstandingPO(repo) {
            if (repo.loading) return repo.text;
            var markup = "<div class='select2-result-repository__description'>" + repo.docno + "</div>";
            return markup;
        }

        function formatOutstandingPOSelection(repo) {
            return repo.docno || repo.text;
        }
    } else {
        $('.sref').remove();
        $('.sreference').append('<div class="sref"> <label for="description">Reference ID/PO Number</label> <input type="text" name="docref" class="form-control" id="docref1"  style="text-transform: uppercase" placeholder="Reference ID" required></div>');
    }


});

// COST CENTER
function formatCostcenter(repo) {
    if (repo.loading) return repo.text;
    var markup = "<div class='select2-result-repository__description'>" + repo.idcostcenter + "   <i class='fa fa-circle-o'></i>   " + repo.nmcostcenter + "</div>";
    return markup;
}

function formatCostcenterSelection(repo) {
    /* Label pilihan memakai KODE cost center (idcostcenter) agar sama dengan
       halaman Pemakaian Barang. Nama bagian tetap tampil pada daftar dropdown
       (lihat formatCostcenter). */
    var kode = (repo && repo.idcostcenter !== undefined && repo.idcostcenter !== null)
        ? $.trim(String(repo.idcostcenter))
        : '';

    if (kode === '') {
        /* opsi native hasil setSelect2()/incremental: select2 mengirim data
           {id, text} sehingga kode ada pada properti id */
        kode = (repo && repo.id !== undefined && repo.id !== null)
            ? $.trim(String(repo.id))
            : '';
    }

    if (kode !== '') {
        return kode;
    }

    return (repo && repo.text) ? repo.text : '';
}

//var defaultInitialDivision = $("#newdept").val();
$("#idcostcenter").select2({
    placeholder: "Ketik/Pilih Cost Center",
    allowClear: true,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_costcenter',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: '',
            };
        },
        processResults: function (data, params) {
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
    escapeMarkup: function (markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatCostcenter, // omitted for brevity, see the source of this page
    templateSelection: formatCostcenterSelection // omitted for brevity, see the source of this page
});


//ID LOCATION PEMILIHAN GUDANG ASAL
var defaultInitialLocationFrom = '';
// =========================
// GLOBAL FLAG (WAJIB ADA)
// =========================
let isAutoSet = false;


// =========================
// SELECT2 LOCATION
// =========================
var defaultInitialLocationFrom = '';

$("#idlocation_dtl").select2({
    placeholder: " -- Pilih Gudang Asal -- ",
    allowClear: true,
    maximumSelectionLength: 1,
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_mlocation',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term,
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialLocationFrom,
                _parameterx_: defaultInitialLocationFrom,
                term: params.term,
            };
        },
        processResults: function (data, params) {

            let searchTerm = $("#idlocation_dtl")
                .data("select2").$dropdown.find("input").val();

            if (data.items.length === 1 && data.items[0].text === searchTerm) {

                let item = data.items[0];
                let option = new Option(item.nmlocation, item.idlocation, true, true);

                // ⛔ tandai auto
                isAutoSet = true;

                $('#idlocation_dtl')
                    .append(option)
                    .val(item.idlocation)
                    .trigger('change')
                    .select2("close");

                isAutoSet = false;
            }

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
    escapeMarkup: function (markup) {
        return markup;
    },
    templateResult: formatLocation,
    templateSelection: formatLocationSelection
})

    .on("change", function () {

        // 🔥 STOP kalau dari auto load
        if (isAutoSet) return;

        let val = $(this).val();

        $('#savepnmBrng').prop('disabled', !val);

        // =========================
        // RESET TANPA TRIGGER (ANTI DOMINO)
        // =========================
        $('#idbarang').val(null);
        $('#batch').val(null);

        $('[name="nmbarang"]').val('');
        $('#unit').empty().val(null).trigger('change');
        $('[name="qtystock"]').val(0);

    });

/* Format Group */
function formatLocation(repo) {
    if (repo.loading) return repo.text;
    var markup = "<div class='select2-result-repository__description'>" + repo.idlocation + "   <i class='fa fa-circle-o'></i>   " + repo.nmlocation + "</div>";
    return markup;
}

function formatLocationSelection(repo) {
    return repo.nmlocation || repo.text;
}

//ID LOCATION PEMILIHAN GUDANG TUJUAN
var defaultInitialLocationTo = '';
$("#idlocation_to").select2({
    placeholder: " -- Pilih Gudang Tujuan -- ",
    allowClear: true,
    // minimumInputLength: 2, // only start searching when the user has input 3 or more characters
    maximumSelectionLength: 1,
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_mlocation',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialLocationTo,
                _parameterx_: defaultInitialLocationTo,
                term: params.term,
            };
        },
        processResults: function (data, params) {

            var searchTerm = $("#idlocation_to").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmlocation, data.items[0].idlocation, true, true);
                $('#idlocation_to').append(option).trigger('change').select2("close");
                // manually trigger the `select2:select` event
                $('#idlocation_to').trigger({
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
        cache: true
    },
    escapeMarkup: function (markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatLocation, // omitted for brevity, see the source of this page
    templateSelection: formatLocationSelection // omitted for brevity, see the source of this page
}).on("change", function () {
    /*Sementara TUtup Location */
});


//ID LOCATION PEMILIHAN GUDANG TUJUAN
var defaultInitialLocationTransit = '';
$("#idlocation_transit").select2({
    placeholder: " -- Pilih Gudang Tujuan -- ",
    allowClear: true,
    // minimumInputLength: 2, // only start searching when the user has input 3 or more characters
    maximumSelectionLength: 1,
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_mlocation',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialLocationTransit,
                _parameterx_: defaultInitialLocationTransit,
                term: params.term,
            };
        },
        processResults: function (data, params) {

            var searchTerm = $("#idlocation_transit").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmlocation, data.items[0].idlocation, true, true);
                $('#idlocation_transit').append(option).trigger('change').select2("close");
                // manually trigger the `select2:select` event
                $('#idlocation_transit').trigger({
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
        cache: true
    },
    escapeMarkup: function (markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatLocation, // omitted for brevity, see the source of this page
    templateSelection: formatLocationSelection // omitted for brevity, see the source of this page
}).on("change", function () {
    /*Sementara TUtup Location */
});


function btnDeleteDetail() {

    const ids = getCheckedDetailIds();

    // ===============================
    // Validasi pilihan
    // ===============================
    if (!ids || ids.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Pilih minimal satu data yang akan dihapus'
        });
        return;
    }

    // ===============================
    // Konfirmasi Hapus
    // ===============================
    Swal.fire({
        title: 'Konfirmasi Hapus',
        text: 'Data yang dihapus. Lanjutkan?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545'
    }).then((result) => {

        if (!result.isConfirmed) return;

        // ===============================
        // AJAX DELETE
        // ===============================
        $.ajax({
            url: HOST_URL + 'persediaan/trans/delete_pnm_brng',
            type: 'POST',
            data: {
                ids: ids   // kirim array id
            },
            dataType: 'json',

            success: function (res) {

                if (res.success) {

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message || 'Data berhasil dihapus',
                        timer: 2000,
                        showConfirmButton: false
                    });

                    reload_pemakaian_dtl();

                } else {

                    Swal.fire({
                        icon: 'warning',
                        title: 'Gagal',
                        text: res.message || 'Gagal menghapus data'
                    });
                }
            },

            error: function (xhr) {
                console.error(xhr.responseText);

                Swal.fire({
                    icon: 'error',
                    title: 'Server Error',
                    text: 'Terjadi kesalahan server'
                });
            }
        });

    });
}

/*        ---------------------              ID COSTCENTER ----------------------------------------------*/

//ID LOCATION PEMILIHAN GUDANG TUJUAN
var defaultInitialCostcenter = '';
$("#idcostcenter").select2({
    placeholder: " -- Pilih Bagian/Costcenter -- ",
    allowClear: true,
    // minimumInputLength: 2, // only start searching when the user has input 3 or more characters
    maximumSelectionLength: 1,
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_costcenter',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term, // search term
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialCostcenter,
                _parameterx_: defaultInitialCostcenter,
                term: params.term,
            };
        },
        processResults: function (data, params) {

            var searchTerm = $("#idcostcenter").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmcostcenter, data.items[0].idcostcenter, true, true);
                $('#idcostcenter').append(option).trigger('change').select2("close");
                // manually trigger the `select2:select` event
                $('#idcostcenter').trigger({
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
        cache: true
    },
    escapeMarkup: function (markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatCostcenter, // omitted for brevity, see the source of this page
    templateSelection: formatCostcenterSelection // omitted for brevity, see the source of this page
}).on("change", function () {
    /*Sementara TUtup Location */
});

console.log('PNM_BRNG.JS berhasil dimuat');

$(document).on('input change', '#qty, #val', function () {
    hitungValsumDtl();
});

/**
 * Hitung Nilai (valsum) = Qty x Harga.
 * - Qty & Harga dibaca dengan convertToDbNumber() => separator ribuan ',' dan desimal '.'
 * - Nilai dihitung & dibulatkan 4 desimal (kolom valsum = numeric(18,4))
 * - TAMPILAN di input #valsum mengikuti pecahan asli (maks 4 desimal)
 * - Nilai yang dikirim ke server tetap 4 desimal (lihat savePnmBrg)
 */
function hitungValsumDtl() {

    let qty = convertToDbNumber($('#qty').val());
    let val = convertToDbNumber($('#val').val());

    // bulatkan 4 desimal untuk menghindari noise floating point
    let total = Number((qty * val).toFixed(4));

    // tampilkan pecahan asli: 0,0057 tetap 0,0057; nilai bulat tetap 2 desimal
    var rapi2 = Math.abs(total - Math.round(total * 100) / 100) < 0.0000001;
    var decTampil = rapi2 ? 2 : 4;

    $('#valsum').val(total.toLocaleString('en-US', {
        minimumFractionDigits: decTampil,
        maximumFractionDigits: decTampil
    }));

    return total;
}


/**
 * Guard sebelum Simpan Final Data.
 * Cegah submit bila master barang belum punya COA persediaan (ppersediaan)
 * atau master cost center belum punya COA biaya (pbiaya).
 * Tanpa guard ini trigger DB melempar error:
 * "COA persediaan belum diisi pada master barang: ..."
 */
$(document).on('submit', '#formPenerimaanBarang', function (e) {
    var form = this;
    e.preventDefault();

    $.ajax({
        url: HOST_URL + 'persediaan/trans/check_coa_pnm_brng',
        type: 'POST',
        dataType: 'json',
        success: function (res) {
            if (res && res.status === true) {
                form.submit(); // lanjutkan submit normal
                return;
            }

            var escHtml = function (t) {
                return $('<div>').text(t == null ? '' : String(t)).html();
            };
            var html = '';

            if (res && res.barang && res.barang.length > 0) {
                html += '<div style="text-align:left;margin-bottom:8px;">' +
                    '<b>COA Persediaan belum diisi pada master barang:</b><ul style="margin-bottom:0;">';
                $.each(res.barang, function (i, b) {
                    html += '<li>' + escHtml(b.kode) + (b.nama ? ' - ' + escHtml(b.nama) : '') + '</li>';
                });
                html += '</ul></div>';
            }

            if (res && res.costcenter && res.costcenter.length > 0) {
                html += '<div style="text-align:left;">' +
                    '<b>COA Biaya belum diisi pada master cost center:</b><ul style="margin-bottom:0;">';
                $.each(res.costcenter, function (i, c) {
                    html += '<li>' + escHtml(c.kode) + '</li>';
                });
                html += '</ul></div>';
            }

            if (html === '') {
                html = 'Data master COA belum lengkap.';
            }

            Swal.fire({
                icon: 'warning',
                title: 'Tidak Dapat Disimpan',
                html: html + '<div style="margin-top:8px;"><small>Lengkapi COA pada master barang / cost center terlebih dahulu.</small></div>'
            });
        },
        error: function () {
            Swal.fire('Error', 'Gagal memeriksa kelengkapan COA master barang.', 'error');
        }
    });

    return false;
});


$(document).ready(function () {
    // Handle form submission event
    // Fix SweetAlert input tidak bisa diketik di atas Bootstrap modal
    if ($.fn.modal) {
        $.fn.modal.Constructor.prototype._enforceFocus = function () {
        };
    }


    // Fix SweetAlert input tidak bisa diketik di atas Bootstrap modal


    table_trx_pnm_brng_mst();
    tabletmpSPKDetail();
    // tableItem();
    //read_qrcode();
    $('#checkboxnik').change(function () {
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
    $('#nik').change(function () {
        if ($('#checkboxnik').is(':checked')) {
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
