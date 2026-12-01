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

/* =========================================================
 * KOMPATIBILITAS BOOTSTRAP 5
 * Bootstrap 5 tidak lagi menyediakan plugin jQuery .modal().
 * Shim kecil ini membuat pemanggilan .modal('hide'/'show')
 * pada modul Uang Muka Titipan tetap aman (no-op bila elemen
 * tidak ada). Tidak mengubah perilaku bila plugin sudah ada.
 * ========================================================= */
(function ($) {
    if (!$ || $.fn.modal) {
        return;
    }

    $.fn.modal = function (action) {
        return this.each(function () {
            if (!window.bootstrap || !bootstrap.Modal) {
                return;
            }

            var instance = bootstrap.Modal.getOrCreateInstance(this);

            if (action === 'hide') {
                instance.hide();
            } else if (action === 'show') {
                instance.show();
            } else if (action === 'toggle') {
                instance.toggle();
            }
        });
    };
})(window.jQuery);

function tableUMTTrx(){
    // var lg = languageDatatable;
    var initTable = function () {
        var table = $('#tableumtTrx');

        // Halaman input (addUMT) memakai file JS yang sama tanpa tabel list.
        if (!table.length) {
            return;
        }

        // Hindari inisialisasi DataTable berulang
        if ($.fn.DataTable.isDataTable('#tableumtTrx')) {
            table.DataTable().destroy();
        }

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
            "scrollX": true, //agar kolom tidak wrap, tabel bisa di-scroll ke samping
            "scrollCollapse": true,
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
                "url": HOST_URL + 'ka/finance/list_umt',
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

            "initComplete": function () {
                var api = this.api();

                // Pastikan lebar kolom dihitung ulang
                setTimeout(function () {
                    api.columns.adjust();
                }, 100);
            },

            "drawCallback": function () {
                this.api().columns.adjust();
            }

        });

    };


    return initTable();
}

function reload_tableUMTTrx()
{
    if ($.fn.DataTable.isDataTable('#tableumtTrx')) {
        $('#tableumtTrx').DataTable().ajax.reload(null, false); //reload datatable ajax
    } else {
        tableUMTTrx();
    }
    //console.log('HALO HALO BANDUNG');
}

$('#btn-filter-tx').click(function(){ //button filter event click
    var table = $('#tableumtTrx');
    table.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});
$('#btn-reset-tx').click(function(){ //button reset event click
    $('#form-filter')[0].reset();
    var table = $('#tableumtTrx');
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

    // Halaman list memuat file JS yang sama, tetapi tidak punya input docno.
    // Lewati proses ini bila nomor dokumen belum tersedia.
    if (docno === undefined || docno === null || String(docno).trim() === '') {
        $("#loadMe").modal("hide");
        return;
    }

    $.ajax({
        type: 'GET',
        url: HOST_URL + 'ka/finance/showing_umttemp',
        data: { docno: docno },
        dataType: 'json',
        dataFilter: function(data) {
            var json = jQuery.parseJSON(data);
            json.status = json.dataTables.status;
            json.total_count = json.dataTables.total_count;
            json.items = json.dataTables.items;
            json.incomplete_results = json.dataTables.incomplete_results;

            // Tidak ada draft tersimpan untuk nomor dokumen ini.
            if (!json.dataTables.items || json.dataTables.items.length === 0) {
                $("#loadMe").modal("hide");
                return;
            }

            $('[name="docno"]').val(json.dataTables.items[0].docno).prop('readonly', true);
            var docnoData = json.dataTables.items[0].docno.trim();
            let prefixParts = docnoData.split('/'); // ["JTS", "PH", "25", "08"]
            $('[name="prefix"]').val(prefixParts[0]).prop('readonly', true);
            $('[name="infix"]').val(prefixParts[1]).prop('readonly', true);
            $('[name="sufix"]').val(prefixParts[2]).prop('readonly', true);


            // ---- Tipe uang muka & pemohon -------------------------------------
            var tipeUmData = $.trim(String(json.dataTables.items[0].tipe_um || 'P')).toUpperCase();
            if (tipeUmData !== 'P') { tipeUmData = 'J'; }
            $('[name="tipe_um"]').val(tipeUmData);
            $('[name="pemohon"]').val(json.dataTables.items[0].pemohon || '');
            applyTipeUM(true);

            // ---- Supplier (tipe PEMBELIAN) / Customer (tipe PENJUALAN) --------
            if (tipeUmData === 'P') {
                $.ajax({
                    type: 'GET',
                    url: HOST_URL + 'api/globalmodule/list_cust_and_supplier' + '?var=' + $.trim(String(json.dataTables.items[0].kdsupplier || '')),
                    dataType: 'json',
                    delay: 250,
                }).then(function (datax) {
                    if (!datax.items || datax.items.length === 0) { return; }

                    var supplierData = datax.items[0];
                    var option = new Option(supplierData.nama, supplierData.kode, true, true);
                    $(option).data('supplier-data', supplierData);

                    $('[name="kdsupplier"]').append(option).trigger('change');

                    $('#nmsupplier').val($.trim(String(json.dataTables.items[0].nmsupplier || supplierData.nama || '')));
                    $('#infoAlamatSupplier').val(supplierData.alamat || '');
                });
            } else {
                $.ajax({
                    type: 'GET',
                    url: HOST_URL + 'api/globalmodule/list_customer' + '?var=' + $.trim(String(json.dataTables.items[0].kdcustomer || '')),
                    dataType: 'json',
                    delay: 250,
                }).then(function (datax) {
                    if (!datax.items || datax.items.length === 0) { return; }

                    var customerData = datax.items[0];
                    var option = new Option(customerData.nmcustomer, customerData.kdcustomer, true, true);
                    $(option).data('customer-data', customerData);

                    $('[name="kdcustomer"]').append(option).trigger('change');

                    $('#nmcustomer').val($.trim(String(json.dataTables.items[0].nmcustomer || customerData.nmcustomer || '')));
                    $('#infoAlamatCustomer').val(customerData.alamat_kantor || '');
                });
            }

            //$('[name="idgroup"]').val(json.dataTables.items[0].idgroup);
            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_branchjob' + '?var=' + json.dataTables.items[0].cabang,
                dataType: 'json',
                delay: 250,
            }).then(function (datax) {
                // create the option and append to Select2
                // Data draft sudah ada -> jangan hitung ulang nomor/tanggal dari cabang
                skipRoleChange = true;

                var option = new Option(datax.items[0].nmbranch, datax.items[0].idbranch, true, true);
                var $cabang = $('[name="cabang"]');
                $cabang.append(option).trigger('change');

                /* JANGAN prop('disabled', true): field disabled tidak ikut ter-submit,
                   sehingga finalEntryUMT menerima cabang kosong saat edit dari transaksi.
                   Kunci tampilan select2 saja, nilai tetap ikut POST. */
                $cabang.prop('disabled', false)
                       .attr('aria-disabled', 'true')
                       .addClass('umt-branch-locked');
                var $sel2Cabang = $cabang.next('.select2-container');
                $sel2Cabang.css({ 'pointer-events': 'none', 'opacity': '0.9' });
                $sel2Cabang.find('.select2-selection').css({
                    'background-color': '#e9ecef',
                    'cursor': 'not-allowed'
                });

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
                // tampilkan currcode saja (bukan nama mata uang)
                var option = new Option((currencyData.currcode || '').trim(), currencyData.currcode, true, true);
                $(option).data('currency-data', currencyData); // Simpan data lengkap
                
                $('[name="currcode"]').append(option).trigger('change');
                
                // Set alamat dan phone langsung
                setJtsValue('[name="kurs"]', convertToDbNumber(json.dataTables.items[0].kurs));
                $('[name="kurs"]').prop('readonly', false);
                // $("#phone").val(data.phone).prop('readonly', true);
            });

            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_coa' + '?var=' + json.dataTables.items[0].prkum,
                dataType: 'json',
                delay: 250,
            }).then(function (datax) {
                // create the option and append to Select2
                
                // datax.phone = data.phone;
                
                // create the option dan simpan data lengkap
                var option = new Option(datax.nmcoa, datax.idcoa, true, true);
                $(option).data('coa-data', datax); // Simpan data lengkap
                
                $('[name="prkum"]').append(option).trigger('change');
                
            });

            $.ajax({
                type: 'GET',
                url: HOST_URL + 'api/globalmodule/list_coa' + '?var=' + json.dataTables.items[0].prkkas,
                dataType: 'json',
                delay: 250,
            }).then(function (datax) {
                // create the option and append to Select2
                
                // datax.phone = data.phone;
                
                // create the option dan simpan data lengkap
                var option = new Option(datax.nmcoa, datax.idcoa, true, true);
                $(option).data('coa-data', datax); // Simpan data lengkap
                
                $('[name="prkkas"]').append(option).trigger('change');
                
            });
            skipRoleChange = true;
            $('[name="docdate"]').val(json.dataTables.items[0].docdate).prop('readonly', false);
            // $('[name="senddate"]').val(json.dataTables.items[0].senddate);
            
            // setJtsValue('[name="biayavol"]', convertToDbNumber(json.dataTables.items[0].biayavol));
            // setJtsValue('[name="biayavol2"]', convertToDbNumber(json.dataTables.items[0].biayavol2));
            setJtsValue('[name="jthtempo"]', convertToDbNumber(json.dataTables.items[0].jthtempo));
            setJtsValue('[name="kurs"]', convertToDbNumber(json.dataTables.items[0].kurs));
            $('[name="isinclusive"]').prop(
                'checked',
                $.trim((json.dataTables.items[0].isinclusive || '')).toUpperCase() === 'YES'
            );
            // Debit/Kredit tidak lagi diinput: dihitung dari tipe_um oleh trigger jurnal
            $('[name="keterangan"]').val(json.dataTables.items[0].keterangan)
            if (tipeUmData === 'P') {
                $('[name="kdsupplier"]').val(json.dataTables.items[0].kdsupplier)
            } else {
                $('[name="kdcustomer"]').val(json.dataTables.items[0].kdcustomer)
            }
            $('[name="idtax"]').val(json.dataTables.items[0].idtax)
            $('[name="currcode"]').val(json.dataTables.items[0].currcode)
            $('[name="isinclusive"]').val(json.dataTables.items[0].isinclusive)
            // $('[name="biayavol"]').val(json.dataTables.items[0].biayavol)
            // $('[name="biayavol2"]').val(json.dataTables.items[0].biayavol2)
            $('[name="kurs"]').val(json.dataTables.items[0].kurs)
            // $('[name="nofaktur"]').val(json.dataTables.items[0].nofaktur).prop('disabled',true);
            // $('[name="nosj"]').val(json.dataTables.items[0].nosj).prop('disabled',true);
            // $('[name="syarat"]').val(json.dataTables.items[0].syarat);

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




function formatCurrency(repo) {
if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.currcode +"   <i class='fa fa-circle'></i>   "+ repo.currname +"   <i class='fa fa-circle'></i>   "+  repo.kurs +"  </div>";
    return markup;
}
function formatCurrencySelection(repo) {
    // Tampilkan kode mata uang saja (mis. IDR), bukan nama lengkapnya
    var currcode = (repo.currcode || repo.id || '').toString().trim();
    if (currcode !== '') return currcode;
    return repo.text;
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

function hitungPajak() {

    let dpp = $('#dpp').val().replace(/,/g,'');
    let idtax = $('#idtax').val();
    let isinclusive = $('#isinclusive').is(':checked');


    if(!dpp) dpp = 0;

    if(isinclusive){    
        $('#jumlahpajak').val('0');
        $('#total').val(parseFloat(dpp).toLocaleString());
        return;
    }

    if(!idtax){
        $('#jumlahpajak').val('0');
        $('#total').val(dpp);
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

            $('#jumlahpajak').val(jumlahPajak.toLocaleString());
            $('#total').val(total.toLocaleString());

        }
    });

}
$('#isinclusive').on('change', function(){
    if($(this).is(':checked')){
        $('#idtax').prop('disabled', true);
    } else {
        $('#idtax').prop('disabled', false);
    }
    hitungPajak();
});

$('#dpp').on('keyup change', function(){
    hitungPajak();
});



function setJtsValue(selector, value) {
    $(selector).val(value);
    _jtsseparator($(selector)[0]);
}




$(document).on('input', '.jtsseparator', function () {
    _jtsseparator(this);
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


function saveUMTDetail() {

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

        let formData = new FormData(document.getElementById('formUMTDetail'));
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
        formData.set('docno', $('#prefix').val() + '/' + $('#infix').val() + '/' + $('#sufix').val());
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
            url: HOST_URL + 'ka/finance/saveUMTDetail',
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
                $('#modalDetailUMT').modal('hide');
                $('#modalUpdateUMT').modal('hide');
                $('#formUMTUpdate')[0].reset();
                reload_table_umt_dtl();
                documentReadable()
                $('#formUMTDetail')[0].reset();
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


/* Modal Perkiraan */
    $("#prkum").select2({
        // dropdownParent: $('#modalTaxDetail'), // WAJIB di modal
        placeholder: "Pilih Perkiraan Uang Muka",
        allowClear: true,
        width:'100%',
        // maximumSelectionLength: 1,
        // multiple: false,
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_coa',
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
                    _paramglobal_: "",
                    _parameterx_: "",
                    term: params.term,
                };
            },
            processResults: function (data, params) {
                var searchTerm = $("#prkum").data("select2").$dropdown.find("input").val();
                if (data.items.length === 1 && data.items[0].text === searchTerm) {
                    var option = new Option(data.items[0].idcoa, true, true);
                    $('#prkum').append(option).trigger('change').select2("close");
                    // manually trigger the `select2:select` event
                    $('#prkum').trigger({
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
        templateResult: formatCoa, // omitted for brevity, see the source of this page
        templateSelection: formatCoaSelection // omitted for brevity, see the source of this page
    }).on("select2:select", function (e) {

    });

    
    $("#prkkas").select2({
        // dropdownParent: $('#modalTaxDetail'), // WAJIB di modal
        placeholder: "Pilih Perkiraan",
        allowClear: true,
        width:'100%',
        // maximumSelectionLength: 1,
        // multiple: false,
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_coa',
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
                    _paramglobal_: "",
                    _parameterx_: "",
                    term: params.term,
                };
            },
            processResults: function (data, params) {
                var searchTerm = $("#prkkas").data("select2").$dropdown.find("input").val();
                if (data.items.length === 1 && data.items[0].text === searchTerm) {
                    var option = new Option(data.items[0].idcoa, true, true);
                    $('#prkkas').append(option).trigger('change').select2("close");
                    // manually trigger the `select2:select` event
                    $('#prkkas').trigger({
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
        templateResult: formatCoa, // omitted for brevity, see the source of this page
        templateSelection: formatCoaSelection // omitted for brevity, see the source of this page
    }).on("select2:select", function (e) {

    });

     function formatCoa(repo) {
        if (repo.loading) return repo.text;

        var markup  = "<div class='select2-result-repository'>";
        markup += "  <div class='select2-result-repository__title'><b>" + repo.idcoa + "</b></div>";
        markup += "  <div class='select2-result-repository__description text-muted'>" + repo.nmcoa + "</div>";
        markup += "</div>";

        return markup;
    }

    
    function formatCoaSelection(repo) {
        if (!repo.idcoa) return repo.text;
        return repo.idcoa + " - " + repo.nmcoa;
    }




function formatSupplier(repo) {

    if (repo.loading) {
        return repo.text;
    }

    return `
        <div>
            <strong>${repo.kode}</strong> - ${repo.nama}
            <br>
            <small>${repo.tipe}</small>
        </div>
    `;
}

function formatSupplierSelection(repo) {
    return repo.nama || repo.text;
}

// ======================= PEMBELIAN ==================================

//var defaultInitialGol = $("#newdept").val();
$("#kdsupplier").select2({
    placeholder: "Ketik/Pilih Supplier",
    allowClear: true,
    width: '100%',
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_cust_and_supplier',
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

        // Nama supplier ikut disimpan ke header (kolom nmsupplier)
        $("#nmsupplier").val(selectedData.nama || '');
        $("#infoAlamatSupplier").val(selectedData.alamat || '');

        // Default jatuh tempo dari master supplier (bila belum diisi)
        if (!$("#jthtempo").val()) {
            $("#jthtempo").val(selectedData.jthtempo || '');
        }
    }
}).on("select2:clear", function () {
    $("#nmsupplier").val('');
    $("#infoAlamatSupplier").val('');
});


/* ------------------- CUSTOMER (tipe PENJUALAN) ------------------- */
function formatCustomer(repo) {
    if (repo.loading) {
        return repo.text;
    }

    return `
        <div>
            <strong>${repo.kdcustomer}</strong> - ${repo.nmcustomer}
            <br>
            <small>${repo.kota_kantor || ''}</small>
        </div>
    `;
}

function formatCustomerSelection(repo) {
    return repo.nmcustomer || repo.text;
}

$("#kdcustomer").select2({
    placeholder: "Ketik/Pilih Customer",
    allowClear: true,
    width: '100%',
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
                _perpage_: 2,
                _paramglobal_: '',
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
        cache: true
    },
    escapeMarkup: function(markup) {
        return markup;
    },
    templateResult: formatCustomer,
    templateSelection: formatCustomerSelection
}).on("select2:select", function (e) {
    if (e.params && e.params.data) {
        var selectedData = e.params.data;

        // Nama customer ikut disimpan ke header (kolom nmcustomer)
        $("#nmcustomer").val(selectedData.nmcustomer || '');
        $("#infoAlamatCustomer").val(selectedData.alamat_kantor || '');

        // Default jatuh tempo dari master customer (bila belum diisi)
        if (!$("#jthtempo").val()) {
            $("#jthtempo").val(selectedData.jthtempo || '');
        }
    }
}).on("select2:clear", function () {
    $("#nmcustomer").val('');
    $("#infoAlamatCustomer").val('');
});

/* =========================================================
 * TIPE UANG MUKA
 *   P = PEMBELIAN  -> input SUPPLIER (uang muka keluar / Debit)
 *   J = PENJUALAN  -> input CUSTOMER (uang muka masuk / Kredit)
 * ========================================================= */
function applyTipeUM(keepValues) {
    var tipe = ($("#tipe_um").val() || 'P').toString().toUpperCase();
    if (tipe !== 'P') { tipe = 'J'; }

    var isPembelian = (tipe === 'P');

    $("#blockSupplier").toggle(isPembelian);
    $("#blockCustomer").toggle(!isPembelian);

    // required hanya pada sisi yang aktif
    $("#kdsupplier").prop('required', isPembelian);
    $("#kdcustomer").prop('required', !isPembelian);

    // Keterangan input supplier / customer
    $("#partyTitle").text(isPembelian
        ? "Input Supplier (Uang Muka Pembelian)"
        : "Input Customer (Uang Muka Penjualan)");

    $("#dkInfo").html(isPembelian
        ? "Uang muka keluar &mdash; Debit Uang Muka"
        : "Uang muka masuk &mdash; Kredit Uang Muka");

    if (keepValues === true) {
        return;
    }

    // Bersihkan sisi yang tidak dipakai agar tidak ikut tersimpan
    if (isPembelian) {
        $("#kdcustomer").val(null).trigger('change');
        $("#nmcustomer").val('');
        $("#infoAlamatCustomer").val('');
    } else {
        $("#kdsupplier").val(null).trigger('change');
        $("#nmsupplier").val('');
        $("#infoAlamatSupplier").val('');
    }
}

$("#tipe_um").on('change', function () {
    applyTipeUM(false);
});


let currentKodeSuffix = '';

$('#cabang').on('change', function () {
    if (skipRoleChange) return; // skip

    let idbranch = $(this).val();

    if(idbranch){
        $.ajax({
                url: HOST_URL + '/ka/finance/getBranchInfoUMT',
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
                    $('#prefix').val('UMK');             // default
                    $('#sufix').val(currentKodeSuffix + '0001');

                    var infix = (res.infix || '').toString();
                    if (infix.length === 4) {
                        $('#docdate').prop('disabled', false);
                        var yy = infix.substring(0,2);
                        var mm = infix.substring(2,4);
                        var year = 2000 + parseInt(yy,10);
                        var month = parseInt(mm,10) - 1; // moment month index

                        var today = moment();

                        var startDate = moment([year, month, 1]);
                        var endDate = moment(startDate).endOf('month');

                        var $el = $('#docdate');
                        var drp = $el.data('daterangepicker');

                        if (drp) {
                            // update limits & selected date
                            drp.minDate = startDate;
                            drp.maxDate = endDate;
                            drp.setStartDate(startDate);
                            drp.setEndDate(startDate);
                        } else {
                            // fallback: (re)initialize with limits
                            $el.daterangepicker({
                                autoUpdateInput: false,
                                singleDatePicker: true,
                                showDropdowns: true,
                                startDate: today,
                                minDate: startDate,
                                maxDate: endDate,
                                locale: { format: 'YYYY-MM-DD' },
                                cancelLabel: 'Clear'
                            });
                            // rebind handlers jika perlu (apply/cancel)
                            $el.on('apply.daterangepicker', function(ev, picker) {
                                $(this).val(picker.startDate.format('YYYY-MM-DD'));
                            });
                            $el.on('cancel.daterangepicker', function(ev, picker) {
                                $(this).val('');
                            });
                        }

                        // isi input langsung (opsional)
                        $el.val(today.format('YYYY-MM-DD'));
                    }

                    $('#docno').val(
                        'UMK/' + res.infix + '/' + currentKodeSuffix + '0001'
                    );
                }
            });
    }
    
});


$('#prefix').on('blur', function () {
    let prefix = $(this).val().toUpperCase();
    let infix  = $('#infix').val();

    if (!prefix || !infix || !currentKodeSuffix) return;

    $.ajax({
        url: HOST_URL + '/ka/finance/getNextSuffixUMT',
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

            $('#sufix').val(res.suffix);
            $('#docno').val(
                prefix + '/' + infix + '/' + res.suffix
            );
        }
    });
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





    tableUMTTrx();
    // tablePOApprvTrx();
    // tableUMTDetail();
    //read_qrcode();

    // Halaman input: sinkronkan blok Supplier/Customer dengan Tipe Uang Muka
    if ($('#tipe_um').length) {
        applyTipeUM(true);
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
    $("#loadMe").modal("hide");




});