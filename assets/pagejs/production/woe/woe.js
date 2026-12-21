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

function tableWOETrx(){
    // var lg = languageDatatable;
    var initTable = function () {
        var table = $('#tablewoeTrx');
        table.DataTable({
            "processing": true, //Feature control the processing indicator.
            "serverSide": true, //Feature control DataTables' server-side processing mode.
            "order": [[2, 'asc']], //Initial no order.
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
                "url": HOST_URL + 'production/trans/list_woe',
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
                    "targets": [9, 10, 11], // Input By / Input Date / Update Date
                    "orderable": false,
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

function reload_tableWOETrx()
{
    var table = $('#tablewoeTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    //console.log('HALO HALO BANDUNG');
}

$('#btn-filter-tx').click(function(){ //button filter event click
    var table = $('#tablewoeTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});
$('#btn-reset-tx').click(function(){ //button reset event click
    $('#form-filter')[0].reset();
    var table = $('#tablewoeTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});

let skipRoleChange = false;

/* true bila user sudah menentukan nomor dokumen sendiri (jangan ditimpa MAX+1) */
let woeSuffixTouched = false;

/* penanda respons penomoran agar respons lama tidak menimpa input terbaru */
let woeSuffixRequestSeq = 0;

/* prefix|infix|kodeSuffix terakhir yang nomornya sudah diambil dari server.
   Dipakai agar perubahan prefix/infix memicu penomoran ulang. */
let woeLastAutoKey = '';



//EDIT ITEM
function documentReadable(){
    // $("#loadMe").modal({
    //     backdrop: "static", //remove ability to close modal with click
    //     keyboard: false, //remove option to close with keyboard
    //     show: false //Display loader!
    // });
    var docno = $.trim($('[name="docno"]').val() || '')

    /*
     * Halaman input baru (belum ada nomor/draft): jangan hydrate draft.
     * Dulu hydrate memanggil loadNextSuffixWOE() sehingga nomor yang
     * dipilih user tertimpa tawaran MAX+1.
     */
    if (docno === '') {
        $("#loadMe").modal("hide");
        return;
    }

    /*
     * Auto-fill WO hanya berjalan di entry baru.
     * Halaman update memakai data existing dan TIDAK boleh membuka
     * kembali auto-fill setelah timeout, karena respons AJAX BOM/WO
     * bisa datang terlambat dan menimpa buildfor yang sudah terisi.
     */
    window.woeSuppressAutoFill =
        window.woeEditMode === true ||
        /updateWOE/i.test(window.location.href);

    $.ajax({
        type: 'GET',
        url: HOST_URL + 'production/trans/showing_woetemp',
        data: { docno: docno },
        dataType: 'json',
        dataFilter: function(data) {
            var json = jQuery.parseJSON(data);
            json.status = json.dataTables.status;
            json.total_count = json.dataTables.total_count;
            json.items = json.dataTables.items;
            json.incomplete_results = json.dataTables.incomplete_results;

            if (!json.dataTables.items || json.dataTables.items.length === 0) {
                // tidak ada draft untuk docno ini -> jangan hydrate apa pun
                return data;
            }

            var woeDraft = json.dataTables.items[0];

            $('[name="docno"]').val(woeDraft.docno).prop('readonly', true);
            var docnoData = (woeDraft.docno || '').trim();
            let prefixParts = docnoData.split('/'); // ["WE3", "2612", "PB0077"]
            $('[name="prefix"]').val(prefixParts[0]).prop('readonly', true);
            $('[name="infix"]').val(prefixParts[1]).prop('readonly', true);
            $('[name="suffix"]').val(prefixParts[2]).prop('readonly', true);

            /* Nomor draft dipertahankan apa adanya.
               loadNextSuffixWOE() TIDAK dipanggil di sini karena akan
               menimpa nomor draft dengan tawaran MAX+1. */
            woeSuffixTouched = true;

            /* Tandai kunci prefix/infix draft supaya blur prefix tidak
               memicu penomoran ulang nomor draft. */
            woeLastAutoKey = (prefixParts[0] || '') + '|' + (prefixParts[1] || '')
                           + '|' + (prefixParts[2] || '').substring(0, 2);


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

            setTimeout(function () {
                $.ajax({
                    type: 'GET',
                    url: HOST_URL + 'api/globalmodule/list_costcenter?var=' + json.dataTables.items[0].bagian,
                    dataType: 'json',
                }).then(function (datax) {
                    var option = new Option(datax.items[0].nmcostcenter, datax.items[0].idcostcenter, true, true);
                    $('[name="bagian"]').append(option).trigger('change');
                    $('[name="bagian"]').trigger({ type: 'select2:select', params: { data: datax } });
                });
            }, 50);

            setTimeout(function () {
                $.ajax({
                    type: 'GET',
                    url: HOST_URL + 'api/globalmodule/list_wo?var=' + json.dataTables.items[0].wono,
                    dataType: 'json',
                }).then(function (datax) {
                    var option = new Option(datax.items[0].docno, datax.items[0].docno, true, true);
                    $('[name="wono"]').append(option).trigger('change');
                    $('[name="wono"]').trigger({ type: 'select2:select', params: { data: datax } });
                });
            }, 100);

            setTimeout(function () {
                $.ajax({
                    type: 'GET',
                    url: HOST_URL + 'api/globalmodule/list_bom?var=' + json.dataTables.items[0].bomno,
                    dataType: 'json',
                }).then(function (datax) {
                    var option = new Option(datax.items[0].docno, datax.items[0].docno, true, true);
                    $('[name="bomno"]').append(option).trigger('change');
                    $('[name="bomno"]').trigger({ type: 'select2:select', params: { data: datax } });
                });
            }, 300);

            setTimeout(function () {
                $.ajax({
                    type: 'GET',
                    url: HOST_URL + 'api/globalmodule/list_item?var=' + json.dataTables.items[0].idbarang_jadi,
                    dataType: 'json',
                }).then(function (datax) {
                    var option = new Option(datax.items[0].idbarang, datax.items[0].idbarang, true, true);
                    $('[name="idbarang_jadi"]').append(option).trigger('change');
                    $('[name="idbarang_jadi"]').trigger({ type: 'select2:select', params: { data: datax } });
                });
            }, 500);

            // =============================================
            // ISI SETELAH SEMUA SELECT SELESAI
            // =============================================
            setTimeout(function () {
                $('[name="desc_bom"]').val(json.dataTables.items[0].desc_bom);
                $('[name="buildfor"]').val(json.dataTables.items[0].buildfor);
                $('[name="nmbarang_jadi"]').val(json.dataTables.items[0].nmbarang_jadi);
            }, 1500);


            skipRoleChange = true;
            $('[name="docdate"]')
                .val(moment(json.dataTables.items[0].docdate).format('DD-MM-YYYY'))
                .prop('readonly', true);

            $('[name="keterangan"]').val(json.dataTables.items[0].keterangan)
            $('[name="wono"]').val(json.dataTables.items[0].wono)
            $('[name="bomno"]').val(json.dataTables.items[0].bomno)
            $('[name="desc_bom"]').val(json.dataTables.items[0].desc_bom)
            $('[name="idbarang_jadi"]').val(json.dataTables.items[0].idbarang_jadi)
            $('[name="nmbarang_jadi"]').val(json.dataTables.items[0].nmbarang_jadi)
            // $('[name="biayavol"]').val(json.dataTables.items[0].biayavol)
            // $('[name="biayavol2"]').val(json.dataTables.items[0].biayavol2)
            $('[name="batchno"]').val(json.dataTables.items[0].batchno)
            $('[name="buildfor"]').val(json.dataTables.items[0].buildfor)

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




function setJtsValue(selector, value) {
    $(selector).val(value);
    (typeof jaccseparator === "function" ? jaccseparator : _jtsseparator)($(selector)[0]);
}




$(document).on('input', '.jaccseparator', function () {
    (typeof jaccseparator === "function" ? jaccseparator : _jtsseparator)(this);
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


function saveWOEDetail() {

    Swal.fire({
        title: 'Konfirmasi',
        text: 'Simpan data Retur Beli Detail?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Simpan',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {

        if (!result.isConfirmed) return;

        let formData = new FormData(document.getElementById('formWOEDetail'));
        formData.append('docdate', $('#docdate').val());
        formData.append('cabang', $('#cabang').val());
        // formData.append('senddate', $('#senddate').val());
        formData.append('jthtempo', convertToDbNumber($('#jthtempo').val()));
        formData.append('kdsupplier', $('#kdsupplier').val());
        formData.append('isinclusive', $('#isinclusive').is(':checked') ? 'YES' : 'NO');
        formData.append('alamatsupplier', $('#alamatsupplier').val());
        formData.append('nosj', $('#nosj').val());
        formData.append('nofaktur', $('#nofaktur').val());
        formData.append('idtax', $('#idtax').val());
        formData.append('currcode', $('#currcode').val());
        formData.append('kurs', convertToDbNumber($('#kurs').val()));
        formData.append('biayavol', convertToDbNumber($('#biayavol').val()));
        formData.append('biayavol2', convertToDbNumber($('#biayavol').val()));
        // formData.append('alamatkirim', $('#alamatkirim').val());
        formData.append('keterangan', $('#keterangan').val());
        // formData.append('estpakai', $('#estpakai').val());

        // docno gabungan (lebih aman pakai hidden header)
        formData.set('docno', $('#prefix').val() + '/' + $('#infix').val() + '/' + $('#suffix').val());
        // convert qty ke numeric DB
        let qty = $('#qty').val();
        let qtybonus = $('#qtybonus').val();
        let harga = $('#harga').val();
        let multidisc = $('#multidisc').val();
        let nilai = $('#nilai').val();
        let volitem = $('#volitem').val();
        let biaya = $('#biaya').val();
        let biaya2 = $('#biaya2').val();
        formData.set('qty', convertToDbNumber(qty));
        formData.set('qtybonus', convertToDbNumber(qtybonus));
        formData.set('harga', convertToDbNumber(harga));
        formData.set('multidisc', convertToDbNumber(multidisc));
        formData.set('nilai', convertToDbNumber(nilai));
        formData.set('volitem', convertToDbNumber(volitem));
        formData.set('biaya', convertToDbNumber(biaya));
        formData.set('biaya2', convertToDbNumber(biaya2));
        formData.set('descriptionpo', $('#descriptionpo').val());
        formData.set('uniqueid', $('#uniqueid').val());
        formData.set('docnopo', $('#docnopo').val());

        // formData.set('descriptionpo', convertToDbNumber(qty));

        $.ajax({
            url: HOST_URL + 'production/trans/saveWOEDetail',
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
                $('#modalDetailWOE').modal('hide');
                $('#modalUpdateWOE').modal('hide');
                $('#formWOEUpdate')[0].reset();
                reload_table_woe_dtl();
                documentReadable()
                $('#formWOEDetail')[0].reset();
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
function resetBOM() {

    $('#bomno')
        .val(null)
        .trigger('change')
        .prop('disabled', true);

    $('[name="desc_bom"]').val('');
    $('[name="buildfor"]').val('');

    resetItem();
}

function enableBOM() {
    $('#bomno').prop('disabled', false);
}

function resetItem() {

    $('#idbarang_jadi')
        .val(null)
        .trigger('change')
        .prop('disabled', true);

    $('[name="nmbarang_jadi"]').val('');
}

function enableItem() {
    $('#idbarang_jadi').prop('disabled', false);
}

/* Auto-fill BOM No. & Barang Jadi mengikuti No. WO yang dipilih */
function woeAutoFillFromWO(wono) {
    wono = $.trim(String(wono || ''));

    if (wono === '' || window.woeSuppressAutoFill === true) {
        return;
    }

    $.ajax({
        url: HOST_URL + 'api/globalmodule/list_workingorder_bom',
        type: 'POST',
        dataType: 'json',
        data: {
            _search_: '',
            _page_: 1,
            _draw_: true,
            _start_: 1,
            _perpage_: 50,
            docref: wono
        }
    }).done(function (res) {
        var bom = (res && res.items && res.items.length) ? res.items[0] : null;

        if (!bom) {
            return;
        }

        $('#bomno')
            .empty()
            .append(new Option(bom.docno, bom.docno, true, true))
            .trigger('change')
            .trigger({
                type: 'select2:select',
                params: {
                    data: $.extend({}, bom, {
                        desc_bom: bom.desc_bom || '',
                        buildfor: bom.buildfor || ''
                    })
                }
            });

        $('#idbarang_jadi')
            .empty()
            .append(new Option(bom.idbarang_jadi, bom.idbarang_jadi, true, true))
            .trigger('change')
            .trigger({
                type: 'select2:select',
                params: {
                    data: {
                        idbarang: bom.idbarang_jadi,
                        nmbarang: bom.nmbarang_jadi || ''
                    }
                }
            });
    });
}

var defaultInitialWO = '';
$("#wono").select2({
    placeholder: "Choose Your WO",
    // dropdownParent: $('#modalDetailWO'),
    allowClear: true,
    width:'100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_wo',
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
                _paramglobal_: defaultInitialWO,
                _parameterx_: defaultInitialWO,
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
    templateResult: formatWO, // omitted for brevity, see the source of this page
    templateSelection: formatWOSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    /*
     * Mode update: jangan reset BOM/buildfor dan jangan auto-fill dari WO.
     * Data edit sudah dimuat dari header existing.
     */
    if (window.woeSuppressAutoFill) {
        return;
    }

    resetBOM();
    enableBOM();
    var data = e.params.data;
    woeAutoFillFromWO(data.docno);
    // $('[name="nmbarang"]').val(data.nmbarang.trim()).prop("readonly", true);
    // $('[name="unit"]').val(data.unit.trim()).prop("readonly", true);
    // $("#batch").val(null).trigger('change');
});

$('#wono').on('select2:clear', function () {
    if (window.woeSuppressAutoFill) {
        return;
    }

    resetBOM();
});

$('#bomno').on('select2:clear', function () {
    if (window.woeSuppressAutoFill) {
        return;
    }

    $('[name="desc_bom"]').val('');
    $('[name="buildfor"]').val('');

    resetItem();
});

/* Format Group */
function formatWO(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.docno +"   <i class='fa fa-circle-o'></i>   "+ repo.keterangan +"</div>";
    return markup;
}
function formatWOSelection(repo) {
    return repo.docno || repo.text;
}


var defaultInitialBOM = '';
$("#bomno").select2({
    placeholder: "Choose Your BOM",
    // dropdownParent: $('#modalDetailBOM'),
    allowClear: true,
    width:'100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_workingorder_bom',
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
                _paramglobal_: defaultInitialBOM,
                _parameterx_: defaultInitialBOM,
                docref: $("#wono").val(),   // WO yang dipilih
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
    templateResult: formatBOM, // omitted for brevity, see the source of this page
    templateSelection: formatBOMSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    /*
     * Mode update: jangan timpa desc_bom/buildfor dari header existing
     * dengan nilai BOM yang bisa kosong/0.
     */
    if (window.woeSuppressAutoFill) {
        return;
    }

    resetItem();
    enableItem();
    var data = e.params.data;

    $('[name="desc_bom"]')
        .val(String(data.desc_bom || '').trim())
        .prop("readonly", true);

    $('[name="buildfor"]')
        .val(String(data.buildfor || '').trim())
        .prop("readonly", true);

    // $('[name="unit"]').val(data.unit.trim()).prop("readonly", true);
    // $("#batch").val(null).trigger('change');
});

/* Format Group */
function formatBOM(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.docno +"   <i class='fa fa-circle-o'></i>   "+ repo.desc_bom +"</div>";
    return markup;
}
function formatBOMSelection(repo) {
    return repo.desc_bom || repo.text;
}





var defaultInitialBRG = '';
$("#idbarang_jadi").select2({
    placeholder: "Choose Your Item",
    // dropdownParent: $('#modalDetailBRG'),
    allowClear: true,
    width:'100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_workingorder_item',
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
                _paramglobal_: defaultInitialBRG,
                _parameterx_: defaultInitialBRG,
                docref: $("#wono").val(),   // WO yang dipilih
                docnobom: $("#bomno").val(),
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
    templateResult: formatBRG, // omitted for brevity, see the source of this page
    templateSelection: formatBRGSelection // omitted for brevity, see the source of this page
}).on("select2:select", function (e) {
    /*
     * Mode update: jangan timpa nama barang jadi dari header existing
     * dengan respons AJAX yang bisa kosong.
     */
    if (window.woeSuppressAutoFill) {
        return;
    }

    var data = e.params.data;
    $('[name="nmbarang_jadi"]')
        .val(String(data.nmbarang || '').trim())
        .prop("readonly", true);

    // $('[name="unit"]').val(data.unit.trim()).prop("readonly", true);
    // $("#batch").val(null).trigger('change');
});


function formatBRG(repo) {
    if (repo.loading) return repo.text;
    var markup = "<div class='select2-result-repository__description'>" + repo.idbarang + "   <i class='fa fa-circle-o'></i>   " + repo.nmbarang + "</div>";
    return markup;
}

function formatBRGSelection(repo) {
    return repo.nmbarang || repo.text;
}



// COST CENTER
function formatCostcenter(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.idcostcenter +"   <i class='fa fa-circle-o'></i>   "+ repo.nmcostcenter +"</div>";
    return markup;
}

function formatCostcenterSelection(repo) {
    return repo.nmcostcenter || repo.text;
}
//var defaultInitialDivision = $("#newdept").val();
$("#bagian").select2({
    placeholder: "Ketik/Pilih ID Cost Center",
    allowClear: true,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_costcenter',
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
    templateResult: formatCostcenter, // omitted for brevity, see the source of this page
    templateSelection: formatCostcenterSelection // omitted for brevity, see the source of this page
});

let currentKodeSuffix = '';

$('#cabang').on('change', function () {
    if (skipRoleChange) return; // skip

    let idbranch = $(this).val();

    if(idbranch){
        $.ajax({
            url: HOST_URL + '/production/trans/getBranchInfoWOE',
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
                    loadNextSuffixWOE(true)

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

                    /* #docno diselaraskan oleh loadNextSuffixWOE()/syncWoeDocno()
                       agar tidak menunjuk nomor lain (dulu diisi '...0001'). */
                    syncWoeDocno();
                }
            });
    }

});


/* ==================================================================
 * NOMOR DOKUMEN WOE
 * ------------------------------------------------------------------
 * Aturan:
 *  - Sistem tetap menawarkan nomor terbesar + 1 (MAX+1).
 *  - Nomor yang diketik/dipilih user HARUS dipakai apa adanya.
 *    Hidden #docno (yang diposting form final) wajib ikut berubah.
 * ================================================================== */

/* Bangun docno dari prefix/infix/suffix yang terlihat user. */
function woeBuildDocno() {
    let prefix = $.trim($('#prefix').val()).toUpperCase();
    let infix  = $.trim($('#infix').val());
    let suffix = $.trim($('#suffix').val()).toUpperCase();

    if (!prefix || !infix || !suffix) return '';

    return prefix + '/' + infix + '/' + suffix;
}

/* Selaraskan hidden #docno dengan prefix/infix/suffix. */
function syncWoeDocno() {
    let docno = woeBuildDocno();

    if (docno !== '') {
        $('#docno').val(docno);
    }

    return docno;
}

/* User mengubah nomor secara manual -> tandai & sinkronkan. */
$(document).on('input change', '#prefix, #infix, #suffix', function () {
    woeSuffixTouched = true;
    syncWoeDocno();
});

function loadNextSuffixWOE(force) {

    let prefix = $.trim($('#prefix').val()).toUpperCase();
    let infix = $.trim($('#infix').val());

    if (!prefix || !infix || !currentKodeSuffix) return;

    let autoKey = prefix + '|' + infix + '|' + currentKodeSuffix;

    /* Prefix/infix berubah (mis. WO -> WE3) => nomor terakhir prefix baru
       WAJIB dibaca ulang, walaupun field suffix masih berisi nomor lama. */
    if (!force && autoKey !== woeLastAutoKey) {
        force = true;
    }

    /*
     * Jangan menimpa nomor yang sudah ditentukan user pada prefix yang sama.
     * Tawaran MAX+1 hanya dipakai saat suffix masih kosong, atau saat
     * dipaksa (ganti cabang / ganti prefix sehingga kode suffix berubah).
     */
    if (!force && (woeSuffixTouched || $.trim($('#suffix').val()) !== '')) {
        syncWoeDocno();
        return;
    }

    if (force) {
        /* nomor lama (prefix/cabang lama) dibuang, tunggu tawaran baru.
           Input user SETELAH ini tetap dihormati. */
        woeSuffixTouched = false;
    }

    let requestSeq = ++woeSuffixRequestSeq;

    $.ajax({
        url: HOST_URL + '/production/trans/getNextSuffixWOE',
        method: 'GET',
        data: {
            prefix: prefix,
            infix: infix,
            kode_suffix: currentKodeSuffix
        },
        dataType: 'json',
        success: function (res) {
            /* respons usang -> abaikan */
            if (requestSeq !== woeSuffixRequestSeq) return;

            /* user sudah mengetik nomor sendiri saat menunggu -> jangan timpa */
            if (woeSuffixTouched) {
                syncWoeDocno();
                return;
            }

            if (!res.success) {
                Swal.fire('Error', res.message, 'warning');
                return;
            }

            let suffix = $.trim(
                res.suffix || ''
            );

            $('#suffix').val(suffix);

            /* nilai berasal dari sistem -> belum dianggap input user */
            woeSuffixTouched = false;

            /* catat prefix/infix yang nomornya sudah diambil */
            woeLastAutoKey = autoKey;

            syncWoeDocno();
        }
    });

};



$('#prefix').on('blur', function () {
    loadNextSuffixWOE();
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





    tableWOETrx();
    // tablePOApprvTrx();
    // tableWOEDetail();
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