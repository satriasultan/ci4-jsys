
$(".fjurnal").on("change", function () {
    //$("#njurnal").val('00011');
    //Ajax Load data from ajax
    njurnal();
});

function njurnal(){
    //$("#njurnal").val('00011');
    //Ajax Load data from ajax
    var idjurnal = $("#idjurnal").val();
    var periode = $("#periode").val();
    var xsuffix = $("#xsuffix").val();
    var grouptype = 'MRP';
    var modul = 'I.E.A.2';

    $.ajax({
        url: HOST_URL + 'api/globalmodule/njurnal',
        type: "POST",
        data:  {
            idjurnal: idjurnal,
            periode: periode,
            grouptype: grouptype,
            xsuffix: xsuffix,
            modul: modul,
        },
        dataType: "JSON",
        success: function(data)
        {
            $("#idjurnal").val(data.idjurnal);
            $("#periode").val(data.periode);
            $("#xsuffix").val(data.xsuffix);
        },
        error: function (jqXHR, textStatus, errorThrown)
        {
            alert('Error get data from ajax');
        }
    });
}
let skipRoleChange = false;

function documentReadable(){
    var docno = $('[name="docno"]').val()
    $.ajax({
        type: 'GET',
        url: HOST_URL + 'sales/presales/showing_proformatemp',
        data: { docno: docno },
        dataType: 'json',
        success: function(json) {
            json.status = json.dataTables.status;
            json.total_count = json.dataTables.total_count;
            json.items = json.dataTables.items;
            json.incomplete_results = json.dataTables.incomplete_results;
            if(json.dataTables.items.length != 0){
                if (json.dataTables.items[0].status.trim() === 'E') {
                    console.log('--'+ json.dataTables.items[0].status );
                    $('[name="docno"]').val(json.dataTables.items[0].docno).prop('readonly', true);
                    var docnoData = json.dataTables.items[0].docno.trim();
                    let parts = docnoData.split('/'); // ["JTS", "PROF", "0001", "IX", "2025"]

                    // prefix = gabungan bagian sebelum angka
                    let prefix = parts[0] + '/' + parts[1];

                    // infix = angka urut
                    let infix = parts[2];

                    // sufix = gabungan setelah angka
                    let sufix = parts[3] + '/' + parts[4];

                    // set ke field
                    $('[name="prefix"]').val(prefix).prop('readonly', true);
                    $('[name="infix"]').val(infix).prop('readonly', true);
                    $('[name="sufix"]').val(sufix).prop('readonly', true);

    
    
    
                    
                    // var docdateValue = json.dataTables.items[0].docdate;
                    // if (docdateValue) {
                    //     $('[name="docdate"]').val(docdateValue).prop('readonly', true);
                    // } else {
                    //     $('[name="docdate"]').val("").prop('readonly', false);
                    // }
    
                    // Ambil data customer
                    $.ajax({
                        type: 'GET',
                        url: HOST_URL + 'api/globalmodule/list_customer?var=' + json.dataTables.items[0].cust,
                        dataType: 'json',
                    }).then(function (datax) {
                        if (!datax || !datax.items || !datax.items.length) return;

                        var option = new Option(datax.items[0].nmcustomer, datax.items[0].kdcustomer, true, true);
                        $('[name="cust"]').append(option).trigger('change').trigger({
                            type: 'select2:select',
                            params: { data: datax.items[0] }
                        });
                    });


                    $.ajax({
                        type: 'GET',
                        url: HOST_URL + 'api/globalmodule/list_bank_sales?var=' + json.dataTables.items[0].bank,
                        dataType: 'json',
                    }).then(function (datax) {
                        if (!datax || !datax.items || !datax.items.length) return;

                        var option = new Option(datax.items[0].nmbank, datax.items[0].id, true, true);
                        $('[name="bank"]').append(option).trigger('change').trigger({
                            type: 'select2:select',
                            params: { data: datax.items[0] }
                        });
                    });
    
                    // Set field lain
                    skipRoleChange = true;
                    $('[name="rolejob"]').val(json.dataTables.items[0].rolejob.trim()).trigger('change').prop('disabled',true);
                    $('[name="jnsinvoice"]').val(json.dataTables.items[0].jnsinvoice.trim()).trigger('change').prop('disabled',true);

                    // Cabang / Job mengikuti data header draft (referensi addDeliveryOrder)
                    var cabangDraft = $.trim(String(json.dataTables.items[0].cabang || ''));
                    if (cabangDraft !== '' && $('#cabang').length) {
                        if ($('#cabang').find('option').filter(function () { return String($(this).val()) === cabangDraft; }).length === 0) {
                            $('#cabang').append(new Option(cabangDraft, cabangDraft, true, true));
                        }
                        $('#cabang').val(cabangDraft).trigger('change.select2');
                    }
                    var docdateDraft = proformaTrim(json.dataTables.items[0].docdate);
                    $('[name="docdate"]').val(proformaDateDisplay(docdateDraft)).prop('readonly', false);
                    $('[name="phone"]').val(json.dataTables.items[0].phone).prop('readonly', true);
                    $('[name="fax"]').val(json.dataTables.items[0].fax).prop('readonly', true);
                    $('[name="up"]').val(json.dataTables.items[0].up).prop('readonly', true);
                    $('[name="address"]').val(json.dataTables.items[0].address).prop('readonly', true);
                    $('[name="desc"]').val(json.dataTables.items[0].description).prop('readonly', false);

                    $('[name="facrisk"]').val(json.dataTables.items[0].facrisk.trim()).prop('readonly', false);
                    $('[name="shipper"]').val(json.dataTables.items[0].shipper.trim()).prop('readonly', false);
                    $('[name="consignee"]').val(json.dataTables.items[0].consignee.trim()).prop('readonly', false);
                    $('[name="shippingmark"]').val(json.dataTables.items[0].shippingmark.trim()).prop('readonly', false);
                    $('[name="notifyparty"]').val(json.dataTables.items[0].notifyparty.trim()).prop('readonly', false);

                    // Customer Destination / Trader / End User (dropdown customer + alamat dari sc_mst.customer)
                    proformaCustomerPickValue('#customerdestination', json.dataTables.items[0].customerdestination);
                    $('[name="customerdestination_addr"]').val(proformaTrim(json.dataTables.items[0].customerdestination_addr));
                    proformaCustomerPickValue('#trader', json.dataTables.items[0].trader);
                    $('[name="trader_addr"]').val(proformaTrim(json.dataTables.items[0].trader_addr));
                    proformaCustomerPickValue('#enduser', json.dataTables.items[0].enduser);
                    $('[name="enduser_addr"]').val(proformaTrim(json.dataTables.items[0].enduser_addr));

                    $('[name="grosssales"]').val(convertToDbNumber(safeTrim(json.dataTables.items[0].grosssales))).prop('readonly', true);
                    $('[name="downpayment"]').val(convertToDbNumber(safeTrim(json.dataTables.items[0].downpayment))).prop('readonly', false);
                    $('[name="netsales"]').val(convertToDbNumber(safeTrim(json.dataTables.items[0].netsales))).prop('readonly', true);
                    $('[name="taxbasis"]').val(convertToDbNumber(safeTrim(json.dataTables.items[0].taxbasis))).prop('readonly', true);
                    $('[name="vat"]').val(convertToDbNumber(safeTrim(json.dataTables.items[0].vat))).prop('readonly', true);
                    $('[name="pph22"]').val(convertToDbNumber(safeTrim(json.dataTables.items[0].pph22))).prop('readonly', false);
                    $('[name="ttlprice"]').val(convertToDbNumber(safeTrim(json.dataTables.items[0].ttlprice))).prop('readonly', true);

                    $('[name="nmbank"]').val(json.dataTables.items[0].nmbank).prop('readonly', true);
                    $('[name="alamatbank"]').val(json.dataTables.items[0].alamatbank).prop('readonly', true);
                    $('[name="accno"]').val(json.dataTables.items[0].accno).prop('readonly', true);
                    $('[name="accname"]').val(json.dataTables.items[0].accname).prop('readonly', true);
                    $('[name="swiftcode"]').val(json.dataTables.items[0].swiftcode).prop('readonly', true);

                    
                    $('[name="brand"]').val(json.dataTables.items[0].brand.trim()).prop('readonly', false);
                    $('[name="size"]').val(json.dataTables.items[0].size.trim()).prop('readonly', false);
                    $('[name="qty"]').val(json.dataTables.items[0].qty.trim()).prop('readonly', false);
                    $('[name="pembayaran"]').val(json.dataTables.items[0].pembayaran.trim()).prop('readonly', false);
                    $('[name="pengiriman"]').val(json.dataTables.items[0].pengiriman.trim()).prop('readonly', false);
                    $('[name="expdateph"]').val(json.dataTables.items[0].expdate.trim()).prop('readonly', false);
                    $('[name="ketentuan"]').val(json.dataTables.items[0].ketentuan.trim()).prop('readonly', false);

                }
            }
        },
        complete: function(){
            $("#loadMe").modal("hide");
            if (typeof formatProformaSummary === 'function') formatProformaSummary();
        },
        error: function(){
            console.log("Failed To Loading Data");
            $("#loadMe").modal("hide");
        }
    });
}


function setJtsValue(selector, value) {
    $(selector).val(value);
    jaccseparator($(selector)[0], { maxDecimals: 4 });
}

function safeTrim(val) {
    return (val && typeof val === "string") ? val.trim() : (val || "0");
}

$(document).on('keyup blur change', '.jaccseparator', function () {
    jaccseparator(this, { maxDecimals: 4 });
});

function openAddNewItemModal() {
    $('#modalAddItem').modal('show');
    $('#idgroup').val(null).trigger('change');
    $('#subunitenable').val(null).trigger('change');
    $('#unit').val(null).trigger('change');
    $('#subunit').val(null).trigger('change');
    $('#deflocation').val(null).trigger('change');
    $('#defarea').val(null).trigger('change');
    $('#setminstock').val(null).trigger('change');
    $('#chold').val(null).trigger('change');


    $('#formAddItem')[0].reset();
}

function saveNewItem() {
    var formData = $('#formAddItem').serialize();

    $.ajax({
        url: HOST_URL + 'master/item/saveDataItem',
        type: "POST",
        data: formData,
        dataType: "json",
        success: function (response) {
            if (response.status) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.messages,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    $('#formAddItem')[0].reset();
                    $('#idgroup').val(null).trigger('change');
                    $('#subunitenable').val(null).trigger('change');
                    $('#unit').val(null).trigger('change');
                    $('#subunit').val(null).trigger('change');
                    $('#deflocation').val(null).trigger('change');
                    $('#defarea').val(null).trigger('change');
                    $('#setminstock').val(null).trigger('change');
                    $('#chold').val(null).trigger('change');
                    $('#modalAddItem').modal('hide');
                    // refresh data list kalau perlu
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: response.messages
                });
            }
        },
        error: function (xhr, status, error) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Terjadi kesalahan saat menghubungi server.'
            });
        }
    });
}



// +++++++++++++++++++++++++++++++++++++++++++++++++++++ RANAH GROUP ++++++++++++++++++++++++++++++++++++++++//

var defaultInitialGroup = 'BRG';
$("#idgroup").select2({
    placeholder: "Type/Chose Category Item",
    allowClear: true,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_mgroup',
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
                _paramglobal_: defaultInitialGroup,
                _parameterx_: defaultInitialGroup,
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
    templateResult: formatGroup, // omitted for brevity, see the source of this page
    templateSelection: formatGroupSelection // omitted for brevity, see the source of this page
}).on("select2:selecting", function () {
    //$("#newsubdept option[value]").remove();
    //var newOptions = []; // the result of your JSON request
    //$("#id_subdept").val(null).trigger('change');
    //console.log($("#newdept").val());
});
/* Format Group */
function formatGroup(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.idgroup +"   <i class='fa fa-circle-o'></i>   "+ repo.nmgroup +"</div>";
    return markup;
}

function formatGroupSelection(repo) {
    return repo.nmgroup || repo.text;
}



var defaultInitialUnit = 'UNIT';
$("#unit").select2({
    placeholder: "Type/Chose Your Unit",
    allowClear: true,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_unit',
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
                _paramglobal_: defaultInitialUnit,
                _parameterx_: defaultInitialUnit,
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
    templateResult: formatUnit, // omitted for brevity, see the source of this page
    templateSelection: formatUnitSelection // omitted for brevity, see the source of this page
}).on("select2:selecting", function () {
    $("#subunit option[value]").remove();
    var newOptions = []; // the result of your JSON request
    $("#subunit").val(null).trigger('change');
    //console.log($("#newdept").val());
});
/* Format formatUnit */
function formatUnit(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.idunit +"</div>";
    return markup;
}

function formatUnitSelection(repo) {
    return repo.idunit || repo.text;
}



var defaultInitialSubUnit = 'SUBUNIT';
$("#subunit").select2({
    placeholder: "Type/Chose Your Sub Unit",
    allowClear: true,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_subunit',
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
                _paramglobal_: $("#unit").val(),
                _parameterx_: $("#unit").val(),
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
    templateResult: formatUnit, // omitted for brevity, see the source of this page
    templateSelection: formatUnitSelection // omitted for brevity, see the source of this page
}).on("select2:selecting", function () {

});


var defaultInitialLocation = '';
$("#deflocation").select2({
    placeholder: "Type/Chose Location",
    allowClear: true,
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
                _perpage_: 2,
                _paramglobal_: defaultInitialLocation,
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
    templateResult: formatLocation, // omitted for brevity, see the source of this page
    templateSelection: formatLocationSelection // omitted for brevity, see the source of this page
}).on("select2:selecting", function () {
    $("#defarea option[value]").remove();
    var newOptions = []; // the result of your JSON request
    $("#defarea").val(null).trigger('change');
    //console.log($("#newdept").val());
});

/*Location*/
function formatLocation(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.idlocation +"   <i class='fa fa-circle-o'></i>   "+ repo.nmlocation +"</div>";
    return markup;
}

function formatLocationSelection(repo) {
    return repo.nmlocation || repo.text;
}



var defaultInitialArea = '';
$("#defarea").select2({
    placeholder: "Type/Chose Your Sub Unit",
    allowClear: true,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_marea',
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
                _paramglobal_: $("#deflocation").val(),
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
    templateResult: formatArea, // omitted for brevity, see the source of this page
    templateSelection: formatAreaSelection // omitted for brevity, see the source of this page
}).on("select2:selecting", function () {

});
/*Location*/
function formatArea(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.idarea +"   <i class='fa fa-circle-o'></i>   "+ repo.nmarea +"</div>";
    return markup;
}

function formatAreaSelection(repo) {
    return repo.nmarea || repo.text;
}

// trigger ketika rolejob berubah
$('#rolejob').on('change', generateDocNo);

// trigger juga ketika jnsinvoice berubah
$('#jnsinvoice').on('change', generateDocNo);

// trigger ketika cabang / job berubah → No. Dokumen otomatis terisi
$(document).on('change', '#cabang', function () {
    if (window.PF_HEADER_READY) return; // dokumen sudah terbentuk: nomor jangan ditimpa

    generateDocNo();
});

// -------------------------- end of selectize ---------------------------------


function generateDocNo() {
        if (skipRoleChange) return; // skip kalau lagi inisialisasi

        let rolejob = $('#rolejob').val();
        let jnsinvoice = $('#jnsinvoice').val();
        let cabang = $.trim(String($('#cabang').val() || ''));

        /* No. Dokumen dibentuk setelah Cabang, Role/Job & Jenis Invoice terisi */
        if (rolejob && jnsinvoice && cabang) {
            $.ajax({
                url: HOST_URL + '/sales/presales/getRolePOProforma',
                method: 'GET',
                data: {
                    jnsinvoice:  $('#jnsinvoice').val(),
                    rolejob: rolejob,
                    cabang: cabang,
                    codemenu: 'I.S.A.2'
                },
                dataType: 'json',
                success: function (res) {
                    if (res.success) {
                        // let prefixParts = res.prefix.split('/'); // ["JTS", "PH", "25", "08"]

                        $('#prefix').val(res.prefix);       // PREFIX
                        $('#infix').val(res.infix);       // INFIX
                        // $('#infix2').val(res.infix);       // INFIX
                        // $('#infix3').val(res.infix);       // INFIX
                        $('#sufix').val(res.suffix);           // SUFIX

                        // parse infix YYMM -> year, month
                        var sufix = (res.suffix || '').toString(); // contoh: "IX/2025"
                        if (sufix.includes('/')) {
                            $('#docdate').prop('disabled', false);
                            var parts = sufix.split('/');
                            var romanMonth = parts[0]; // IX
                            var year = parseInt(parts[1], 10);

                            // konversi romawi ke angka bulan
                            var romanMap = {
                                'I':1, 'II':2, 'III':3, 'IV':4, 'V':5, 'VI':6,
                                'VII':7, 'VIII':8, 'IX':9, 'X':10, 'XI':11, 'XII':12
                            };
                            var month = romanMap[romanMonth];

                            if (month) {
                                var startDate = moment([year, month-1, 1]);       // bulan romawi -> index 0-based
                                var endDate   = moment(startDate).endOf('month'); // akhir bulan

                                var $el = $('#docdate');
                                var drp = $el.data('daterangepicker');

                                if (drp) {
                                    // update limits & selected date
                                    drp.minDate = startDate;
                                    drp.maxDate = endDate;
                                    drp.setStartDate(startDate);
                                    drp.setEndDate(startDate);
                                    $el.val(startDate.format('DD-MM-YYYY'));
                                } else {
                                    // initialize picker
                                    $el.daterangepicker({
                                        autoUpdateInput: false,
                                        singleDatePicker: true,
                                        showDropdowns: true,
                                        startDate: startDate,
                                        minDate: startDate,
                                        maxDate: endDate,
                                        locale: { format: 'DD-MM-YYYY' },
                                        cancelLabel: 'Clear'
                                    });

                                    // bind handlers
                                    $el.on('apply.daterangepicker', function(ev, picker) {
                                        $(this).val(picker.startDate.format('DD-MM-YYYY'));
                                    });
                                    $el.on('cancel.daterangepicker', function(ev, picker) {
                                        $(this).val('');
                                    });
                                }

                                // isi default ke tanggal awal bulan
                                $el.val(startDate.format('DD-MM-YYYY'));
                            }
                        }
                        // Jika tetap ingin punya 1 full docno juga:
                        $('#docno').val(res.prefix + '/'+ res.infix +'/' + res.suffix); 
                        if (typeof toggleTarikPjo === 'function') toggleTarikPjo();
                        let anu = $('#docno').val();
                        console.info(anu)
                    } else {
                        Swal.fire('Not Found', res.message, 'warning');
                    }
                },

                error: function () {
                    Swal.fire('Error', 'Server error', 'error');
                }
            });
        }
    };

function tableProformaDtl(){
    //"url": HOST_URL + 'stock/bbm/list_tmp_bbm_dtl',
    var docno = $('#docno').val(); // ambil dari hidden input
    //var table = $('#tabbmdtl');
    var table = $('#t_proforma_dtl').DataTable({
        "processing": true, //Feature control the processing indicator.
        "serverSide": true, //Feature control DataTables' server-side processing mode.
        "language":  languageDatatable(),
        "paging": false,
        "lengthChange": true,
        "searching": false,
        "ordering": true,
        "info": false,
        "autoWidth": false,
        "responsive": false,
        "bFilter":true,
        "iDisplayLength": -1,
        "ajax": {
            "url": HOST_URL + 'sales/presales/list_t_proforma_dtl',
            "type": "POST",
            "data": function(data) {
                data.docno = $('#docno').val(); // tambahkan parameter docno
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
                // const dataDetail = json.data;
                return JSON.stringify(json); // return JSON string
            }
        },
        //Set column definition initialisation properties.
        "columnDefs": [
            {
                "targets": [ -1 ], //last column
                "render": function (data, type, full, meta) {
                    return "" + data + "</div>";
                },
                "orderable": false, //set not orderable
            },
            {
                'targets': 0,
                'checkboxes': {
                    'selectRow': true
                }
            },
        ],
        "select": {
            'style': 'multi'
        },
        "order": [[1, 'asc']],
        "initComplete": function () {
            checkTableData(); // Panggil fungsi setelah DataTable selesai diinisialisasi
        }
    });

    // Event listener untuk checkbox di header
    $('#t_proforma_dtl thead input[type="checkbox"]').on('click', function () {
        var isChecked = this.checked; // Status checkbox header
        
        // Pilih semua checkbox di body dan ubah statusnya sesuai checkbox header
        $('#t_proforma_dtl tbody input[type="checkbox"]').each(function () {
            this.checked = isChecked;
        });
    });

    

    $('#delete_item').on('click', function(e){
        // ajax adding data to database
        e.preventDefault();
        const $button = $(this);
        if(isEditing) {
            reloadtableProformaDtl();  // Reload table to restore initial data
            $button.html('<i class="fa fa-trash"></i> Delete').removeClass('btn-secondary').addClass('btn-danger');
            
            // // Disable and style specific inputs (ttlch, ttlseq, ttlton)
            // $("#ttlch, #ttlseq, #ttlton").prop("disabled", true).each(function () {
            //     $(this).css("background-color", "#d6d5d5"); // Grey-out the background to show it's disabled
            // });

            // $("#groupFilter").prop("disabled", false).css("background-color", "#ffffff");

            // $("#periodeFilter").prop("disabled", false).css("background-color", "#ffffff");

            $("#update_item").html('<i class="fa fa-gear"></i> Update');  // Kembali ke tombol Update
            $(".btn-final-entry").show();
            $(".btn-insert-new").show();

            isEditing = false;

        } else {
            var form = $('#frm-example');
            var formdata = false;
            if (window.FormData){
                formdata = new FormData(form[0]);
            } var docno = $('[name="docno"]').val();

            var rows_selected = table.column(0).checkboxes.selected().toArray(); // Konversi ke array
            var length_selected = rows_selected.length;
            //console.log(" TEST " + table.column(0).checkboxes.selected().length);

            if (length_selected > 0) {
                // Iterate over all selected checkboxes
                $.each(rows_selected, function(index, rowId){
                    // console
                    // Create a hidden element
                    $(form).append(
                        $('<input>')
                            .attr('type', 'hidden')
                            .attr('name', 'id[]')
                            .val(rowId)
                    );
                    /* DELETE PP SETELAH PEMILIHAN & CLICK*/
                    Swal.fire({
                        title: 'Warning..!!!',
                        text: 'Some Item details will be removed, are you sure? ' + rows_selected,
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
                            /* AJAX EDIT HERE */
                            // console.log('BEKANTAL');
                            var formdata = new FormData();
                            formdata.append('docno', $('[name="docno"]').val()); // Tambahkan docno
                            rows_selected.forEach(function(rowId) {
                                formdata.append('id[]', rowId); // Tambahkan ID dari database
                            });
                            $.ajax({
                                url: HOST_URL + 'sales/presales/deleteProformaDtl',
                                type: "POST",
                                data: formdata ? formdata : form.serialize(),
                                cache       : false,
                                contentType : false,
                                processData : false,
                                datatype : "JSON",
                                dataFilter: function (data) {
                                    var json = jQuery.parseJSON(data);
                                    if (json.status) //if success close modal and reload ajax table
                                    {
                                        Swal.fire({
                                            title: 'Success...!!!',
                                            text: json.messages,
                                            backdrop: true,
                                            allowOutsideClick: false,
                                            showConfirmButton: true,
                                            showDenyButton: false,
                                            showCancelButton: false,
                                            confirmButtonText: `Ok`,
                                            icon: 'success',
                                            //denyButtonText: `Don't save`,
                                        });
                                        // Reload table dulu, setelah selesai baru checkTableData()
                                        $('#t_proforma_dtl').DataTable().ajax.reload(function () {
                                            checkTableData(); // Panggil setelah reload selesai
                                        });

                                    }
                                }, error: function (jqXHR, textStatus, errorThrown) {
                                    // alert('Gagal Menyimpan / Ubah data / data sudah ada');
                                    swal({
                                        title: "Galat!!",
                                        text: json.messages,
                                        type: "error"
                                    });
                                    reloadtableProformaDtl();
                                    checkTableData()

                                }
                            });

                        }

                    })
                });
                // Edit
            } else {
                Swal.fire({
                    title: 'Ooops..!!!',
                    text: 'Minimal 1 Pilihan' + e,
                    backdrop: true,
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    showDenyButton: true,
                    showCancelButton: false,
                    confirmButtonText: `Ok`,
                    icon: 'question',
                    //denyButtonText: `Don't save`,
                });
            }
            // Prevent actual form submission
            e.preventDefault();
        }
    });

}
function reloadtableProformaDtl()
{
    var table = $('#t_proforma_dtl');
    table.DataTable().ajax.reload(); //reload datatable ajax
}

function checkTableData() {
    var table = $('#t_proforma_dtl').DataTable();
    var rowCount = table.rows().count(); // Ambil jumlah baris

    if (rowCount === 0) {
        $(".btn-final-entry").hide(); // Sembunyikan tombol Final Entry
    } else {
        $(".btn-final-entry").show(); // Tampilkan tombol Final Entry
    }

}


$('#t_proforma_dtl').on('draw.dt', function () {
    $('.unit-dropdown').select2({
        // theme: 'classic', // Gunakan tema klasik agar lebih mirip select default
        // minimumResultsForSearch: -1,
         // Hilangkan kotak pencarian
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_unit',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term // Kirim teks pencarian ke server
                };
            },
            processResults: function (data) {
                return {
                    results: data.items.map(function(item) {
                        return {
                            id: item.idunit,
                            text: item.idunit
                        };
                    })
                };
            }
        },
        // minimumInputLength: 1 // Search aktif setelah 1 karakter
    });
});


$('#t_proforma_dtl').on('draw.dt', function () {
    $('.idbarang-dropdown').select2({
        // theme: 'classic', // Gunakan tema klasik agar lebih mirip select default
        // minimumResultsForSearch: -1,
        minimumInputLength: 2,
        width:'100%',
        allowClear: true,
         // Hilangkan kotak pencarian
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_item',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term // Kirim teks pencarian ke server
                };
            },
            processResults: function (data) {
                return {
                    results: data.items.map(function(item) {
                        return {
                            id: item.idbarang,
                            text: item.nmbarang,
                            idbarang: item.idbarang, // simpan idbarang untuk nanti di render
                            nmbarang: item.nmbarang
                        };
                    })
                };
            },
            templateResult: function (data) {
                if (!data.id) return data.text; // placeholder

                return $(
                    `<span>
                        <strong>${data.idbarang}</strong> 
                        <i class="fa fa-circle text-success" style="font-size:8px;margin:0 4px;"></i> 
                        ${data.nmbarang}
                    </span>`
                );
            },
            templateSelection: function (data) {
                if (!data.id) return data.text;
                return `${data.idbarang} ${data.nmbarang}`;
            }
        },
        // minimumInputLength: 1 // Search aktif setelah 1 karakter
    });
});

let isEditing = false;
 // Handle Update Button Click
$("#update_item").click(function (e) {
    e.preventDefault();
    const $button = $(this);

    if (!isEditing) {

        // $('[name="ttlch"]').prop('readonly', false);
        // $('[name="ttlseq"]').prop('readonly', false);
        // $('[name="ttlton"]').prop('readonly', false);
        // $(".option-dropdown").prop("disabled", false);

        
        // Enable all unit dropdowns
        $(".unit-dropdown").prop("disabled", false).each(function () {
            $(this).next(".select2-container").css("background-color", "#ffffff"); // Enable dropdown visually
        });

        $(".idbarang-dropdown").prop("disabled", false).each(function () {
            $(this).next(".select2-container").css("background-color", "#ffffff"); // Enable dropdown visually
        });

      // Enable kolom type=number khusus di t_proforma_dtl
        $("input[id^='qty_'], input[id^='price_'], input[id^='amount']")
            .prop("disabled", false)
            .css("background-color", "#ffffff");

        // Enable kolom type=text khusus di t_proforma_dtl
        $("input[id^='description_']")
            .prop("disabled", false)
            .css("background-color", "#ffffff");

        // $('[name="docno"]').prop('disabled', true);
        // $('[name="penerima"]').prop('disabled', true);
        // $('[name="dateout"]').prop('disabled', true);
        // $('[name="datereturn"]').prop('disabled', true);
        // $('[name="nopol"]').prop('disabled', true);
        // $('[name="baranglain"]').prop('disabled', true);


        $(".btn-final-entry").hide();
        $(".btn-insert-new").hide();
        $button.html('<i class="fa fa-save"></i> Save Update');
        isEditing = true;

        $("#delete_item").html('<i class="fa fa-times"></i> Cancel Update').removeClass('btn-danger').addClass('btn-secondary');

    } else {
        // Collect updated data
        let updatedData = [];
        $("#t_proforma_dtl tbody tr").each(function () {
            const idurut = $(this).find(".unit-dropdown").data("id");

            // ambil idbarang & nmbarang dari select2
            const idbarang = $(this).find(".idbarang-dropdown").val();
            const nmbarang = $(this).find(".idbarang-dropdown option:selected").text().trim();

            // ambil unit (id & text)
            const idunit = $(this).find(".unit-dropdown").val();
            const nmunit = $(this).find(".unit-dropdown option:selected").text().trim();

            // input number/text
            const qty = convertToDbNumber($("#qty_" + idurut).val()); 
            const price = convertToDbNumber($("#price_" + idurut).val()); 
            const amount = convertToDbNumber($("#amount_" + idurut).val()); 
            // const exchange = convertToDbNumber($("#exchange_" + idurut).val()); 
            const description = $("#description_" + idurut).val();

            updatedData.push({
                idurut,
                idbarang,
                nmbarang,
                idunit,
                nmunit,
                qty,
                price,
                amount,
                // exchange,
                description
            });
        });

        const masterData = {
            docno: $('[name="docno"]').val()
        };


        // Send data to server via AJAX
        $.ajax({
            url: "update_detail_proforma", // Ganti dengan endpoint update di backend
            type: "POST",
            data: { 
                updates: updatedData,
                masterData: masterData
            },
            success: function (response) {
                Swal.fire({
                    title: 'Success...!!!',
                    text: 'Successfully update data',
                    backdrop: true,
                    allowOutsideClick: false,
                    showConfirmButton: true,
                    showDenyButton: false,
                    showCancelButton: false,
                    confirmButtonText: `Ok`,
                    icon: 'success',
                    //denyButtonText: `Don't save`,
                });
                reloadtableProformaDtl();
            },
            error: function (xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Failed to update data. Please try again.'
                });
            }
        });
        calculateSummary()
        // Disable all dropdowns
        $(".unit-dropdown").prop("disabled", true).each(function () {
            $(this).next(".select2-container").css("background-color", "#d6d5d5"); // Disable dropdown visually
        });


        // Disable semua input yang id-nya diawali qty_, price_, exchange_, usdmt_, atau description_
        $("input[id^='qty_'], input[id^='price_'], input[id^='amount_'], input[id^='description_']")
            .prop("disabled", true)
            .css("background-color", "#d6d5d5");


        // $("input[type='text']").prop("disabled", true).each(function () {
        //     $(this).css("background-color", "#d6d5d5"); // Disable input visually
        // });

        // $("input[type='number']").prop("disabled", true).each(function () {
        //     $(this).css("background-color", "#d6d5d5"); // Disable input visually
        // });

        $button.html('<i class="fa fa-gear"></i> Update');
        $(".btn-final-entry").show();
        $(".btn-insert-new").show();
        isEditing = false;
        $("#delete_item").html('<i class="fa fa-trash"></i> Delete').removeClass('btn-secondary').addClass('btn-danger');

        reloadtableProformaDtl()
    }
});



//MASTER CUSTOMER

$("#cust").select2({
    placeholder: "Cari Customer",
    allowClear: true,
    //minimumInputLength: 2, // only start searching when the user has input 3 or more characters
    maximumSelectionLength: 1,
    width: '100%', // Pastikan Select2 mengikuti lebar parent-nya
    multiple: false,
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
                _paramtype_: 'CUSTOMER',
                _parameterx_: '',
                term: params.term,
            };
        },
        processResults: function(data, params) {
            var searchTerm = $("#cust").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmcustomer, data.items[0].kdcustomer, true, true);
                $('#cust').append(option).trigger('change').select2("close");
                // manually trigger the `select2:select` event
                $('#cust').trigger({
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
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatCust, // omitted for brevity, see the source of this page
    templateSelection: formatCustSelection // omitted for brevity, see the source of this page
}).on('select2:select', function (e) {
    var data = e.params.data || {};
    // Bisa berupa item customer langsung, atau response { items: [...] }
    var item = (data && data.items && data.items.length) ? data.items[0] : data;

    if (!item) return;

    // Alamat & kontak hanya diambil dari sc_mst.customer (api/globalmodule/list_customer)
    if (item.alamat_kantor) $('#address').val(proformaTrim(item.alamat_kantor));
    if (item.phone) $('#phone').val(proformaTrim(item.phone));
    if (item.fax) $('#fax').val(proformaTrim(item.fax));
    if (item.cp) $('#up').val(proformaTrim(item.cp));
});

/* Format Group */
function formatCust(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>  " + repo.kdcustomer +"  <i class='fa fa-circle-o'></i>  "+ repo.nmcustomer +"</div>";
    return markup;
}

function formatCustSelection(repo) {
    return repo.nmcustomer || repo.text;
}

/* ------------- Customer Destination / Trader / End User -------------
   Dropdown diambil dari seluruh customer (sc_mst.customer) melalui
   api/globalmodule/list_customer; alamat otomatis memakai kolom
   alamat_kantor milik sc_mst.customer. Nilai boleh diketik manual. */
function proformaCustomerPick(selector, addressSelector, placeholder, customertype) {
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
            data: function(params) {
                return {
                    _search_: params.term || '',
                    _page_: params.page || 1,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 20,
                    _paramglobal_: '',
                    /* Filter sc_mst.customer sesuai customertype (CUSTDEST/TRADER/ENDUSER) */
                    _paramtype_: customertype || '',
                    _parameterx_: '',
                    term: params.term || ''
                };
            },
            processResults: function(data) {
                var results = $.map((data && data.items) ? data.items : [], function(item) {
                    var nm = proformaTrim(item.nmcustomer);

                    return {
                        id: nm,
                        text: nm,
                        kdcustomer: proformaTrim(item.kdcustomer),
                        alamat: proformaTrim(item.alamat_kantor)
                    };
                });

                return { results: results };
            },
            cache: true
        },
        escapeMarkup: function(markup) {
            return markup;
        },
        templateResult: function(repo) {
            if (repo.loading) return repo.text;

            var text = $('<div>').text(repo.text || '').html();

            if (!repo.kdcustomer) return text;

            return "<div class='select2-result-repository__description'>" + $('<div>').text(repo.kdcustomer).html() + " <i class='fa fa-circle-o'></i> " + text + "</div>";
        },
        templateSelection: function(repo) {
            return repo.text;
        }
    }).on('select2:select', function(e) {
        var data = e.params.data || {};

        if (data.alamat && addressSelector && $(addressSelector).length) {
            $(addressSelector).val(data.alamat.toUpperCase());
        }
    }).on('select2:unselect', function() {
        if (addressSelector && $(addressSelector).length) {
            $(addressSelector).val('');
        }
    });
}

function proformaCustomerPickValue(selector, value, addressSelector) {
    var val = proformaTrim(value);

    if (val === '') return;

    if ($(selector).find('option').filter(function() { return String($(this).val()) === val; }).length === 0) {
        $(selector).append(new Option(val, val, true, true));
    }

    $(selector).val(val).trigger('change.select2');

    /* Alamat rekanan otomatis dari master customer bila alamat masih kosong
       (mis. hasil tarik SO tidak membawa alamat). */
    if (addressSelector && $(addressSelector).length && proformaTrim($(addressSelector).val()) === '') {
        proformaFillCustomerAddress(val, addressSelector);
    }
}

/* Ambil alamat_kantor dari sc_mst.customer berdasarkan nama customer. */
function proformaFillCustomerAddress(nmcustomer, addressSelector) {
    var nm = proformaTrim(nmcustomer);
    if (nm === '' || !addressSelector || !$(addressSelector).length) return;

    $.ajax({
        url: HOST_URL + 'api/globalmodule/list_customer',
        type: 'POST',
        dataType: 'json',
        data: {
            _search_: nm,
            _page_: 1,
            _draw_: true,
            _start_: 1,
            _perpage_: 20,
            _paramglobal_: '',
            _paramtype_: '',
            _parameterx_: '',
            term: nm
        },
        success: function(res) {
            var items = (res && res.items) ? res.items : [];

            for (var i = 0; i < items.length; i++) {
                if (proformaTrim(items[i].nmcustomer).toUpperCase() === nm.toUpperCase()) {
                    var alamat = proformaTrim(items[i].alamat_kantor);

                    if (alamat !== '' && proformaTrim($(addressSelector).val()) === '') {
                        $(addressSelector).val(alamat.toUpperCase());
                    }
                    break;
                }
            }
        }
    });
}

proformaCustomerPick('#customerdestination', '#customerdestination_addr', 'Cari / ketik customer destination', 'CUSTDEST');
proformaCustomerPick('#trader', '#trader_addr', 'Cari / ketik trader', 'TRADER');
proformaCustomerPick('#enduser', '#enduser_addr', 'Cari / ketik end user', 'ENDUSER');




$("#bank").select2({
    placeholder: "Cari Bank",
    allowClear: true,
    //minimumInputLength: 2, // only start searching when the user has input 3 or more characters
    maximumSelectionLength: 1,
    width: '100%', // Pastikan Select2 mengikuti lebar parent-nya
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_bank_sales',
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
                _parameterx_: '',
                term: params.term,
            };
        },
        processResults: function(data, params) {
            var searchTerm = $("#bank").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmbank, data.items[0].id, true, true);
                $('#bank').append(option).trigger('change').select2("close");
                // manually trigger the `select2:select` event
                $('#bank').trigger({
                    type: 'select2:select',
                    params: {
                        data: data.items[0]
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
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatDept, // omitted for brevity, see the source of this page
    templateSelection: formatDeptSelection // omitted for brevity, see the source of this page
}).on('select2:select', function (e) {
    var data = e.params.data || {};
    /* Normalisasi: bisa item langsung atau pembungkus { items: [...] } */
    var item = (data && data.items && data.items.length) ? data.items[0] : data;

    if (item.alamat) $('#alamatbank').val(item.alamat);
    // if (item.kodepos) $('#kodeposbank').val(item.kodepos);
    if (item.accname) $('#accname').val(item.accname);
    if (item.accno) $('#accno').val(item.accno);
    if (item.nmbank) $('#nmbank').val(item.nmbank);
    if (item.swiftcode) $('#swiftcode').val(item.swiftcode);
});

/* Format Group */
function formatDept(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.nmbank +"</div>";
    return markup;
}

function formatDeptSelection(repo) {
    return repo.nmbank || repo.text;
}

/* LOADING UNIT FOR INPUT SQUENCE  */
var defaultInitialUnit = "";
$("#idunitinsert").select2({
    width: '100%',
    placeholder: "Select/type Unit",
    allowClear: true,
    //minimumInputLength: 0, // only start searching when the user has input 3 or more characters
    //maximumSelectionLength: 1,
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_unit',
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
                _paramglobal_: defaultInitialUnit,
                _parameterx_: defaultInitialUnit,
                term: params.term,
            };
        },
        processResults: function(data, params) {

            var searchTerm = $("#idunitinsert").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].docno, data.items[0].docno, true, true);
                $('#idunitinsert').append(option).trigger('change').select2("close");
                // manually trigger the `select2:select` event
                $('#idunitinsert').trigger({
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
    escapeMarkup: function(markup) {
        return markup;
    }, // let our custom formatter work
    // minimumInputLength: 1,
    templateResult: formatUnit, // omitted for brevity, see the source of this page
    templateSelection: formatUnitSelection // omitted for brevity, see the source of this page
}).on("change", function () {
});


/* Format Group */
function formatUnit(repo) {
    if (repo.loading) return repo.text;
    var markup ="<div class='select2-result-repository__description'>" + repo.idunit +"</div>";
    return markup;
}

function formatUnitSelection(repo) {
    return repo.idunit|| repo.text;
}


function finalEntryProforma() {
    // Ambil & convert field dari tfoot
    let grossSales   = convertToDbNumber($("#grosssales").val());
    let downPayment  = convertToDbNumber($("#downpayment").val());
    let netSales     = convertToDbNumber($("#netsales").val());
    let taxBasis     = convertToDbNumber($("#taxbasis").val());
    let vat          = convertToDbNumber($("#vat").val());
    let pph22        = convertToDbNumber($("#pph22").val());
    let totalPrice   = convertToDbNumber($("#ttlprice").val());
    let desc         = $("#desc").val();

    // Ambil field dari card Informasi Pembayaran
    let bank         = $("#bank").val();
    let nmbank       = $("#nmbank").val();
    let alamatbank       = $("#alamatbank").val();
    let accno       = $("#accno").val();
    let accname       = $("#accname").val();
    let swiftcode       = $("#swiftcode").val();


    // 🚨 Validasi bank tidak boleh kosong
    if (!bank) {
        Swal.fire({
            icon: 'warning',
            title: 'Perhatian',
            text: 'Bank harus dipilih terlebih dahulu!'
        });
        return false; // stop submit
    }

    if (String($('#jnsinvoice').val() || '').toUpperCase() === 'INVOICE'
        && proformaTrim($('#docnopjo').val()) === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Perhatian',
            text: 'INVOICE wajib menarik PJO yang sudah memiliki jurnal POSTED.'
        });
        return false;
    }

    // Bisa tambahkan field lain sesuai kebutuhan
    let data = {
        grosssales: grossSales,
        downpayment: downPayment,
        netsales: netSales,
        taxbasis: taxBasis,
        vat: vat,
        pph22: pph22,
        ttlprice: totalPrice,
        desc: desc,
        bank: bank,
        nmbank: nmbank,
        alamatbank: alamatbank,
        accno: accno,
        accname:accname,
        swiftcode:swiftcode,
        desc: desc,
        // Tujuan / Rekanan (disimpan ulang saat final entry)
        tujuan_sync: 1,
        customerdestination: $('#customerdestination').val(),
        customerdestination_addr: $('#customerdestination_addr').val(),
        trader: $('#trader').val(),
        trader_addr: $('#trader_addr').val(),
        enduser: $('#enduser').val(),
        enduser_addr: $('#enduser_addr').val()
    };

    // Konfirmasi sebelum submit
    Swal.fire({
        title: 'Yakin?',
        text: "Finish Entry Proforma?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Simpan',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: HOST_URL + 'sales/presales/finalEntryProforma',
                type: "POST",
                data: data,
                dataType: "json",
                success: function(res) {
                    if (res.status === "success") {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: res.message || 'Final entry berhasil disimpan!',
                            showCancelButton: !!res.preview_url,
                            confirmButtonText: res.preview_url ? 'Preview Invoice' : 'OK',
                            cancelButtonText: 'Kembali ke List',
                            allowOutsideClick: false
                        }).then((r) => {
                            if (res.preview_url && r.isConfirmed) {
                                window.location.href = res.preview_url;
                            } else {
                                window.location.href = res.redirect || HOST_URL + 'sales/presales/performainvoice';
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: res.message || 'Final entry gagal disimpan.'
                        }).then(() => {
                            window.location.href = res.redirect || HOST_URL + 'sales/presales/addProforma';
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: 'Terjadi kesalahan sistem: ' + xhr.status
                    }).then(() => {
                        window.location.href = HOST_URL + 'sales/presales/addProforma';
                    });
                }
            });
        }
    });

    return false; // cegah submit form default
}


function insertNewProforma() {
    var docno = proformaTrim($('[name="docno"]').val());
    if (docno === '') {
        Swal.fire('Perhatian', 'Simpan header proforma terlebih dahulu.', 'warning');
        return;
    }
    $('#insertsikbsp').modal('show');
}


function insert_detail_sikbsp(){

    if(  $('#idunitinsert').val() == null){
        Swal.fire({
            icon: 'error',
            title: 'Failed...',
            text: 'Please fill the unit first',
            backdrop: true,
            allowOutsideClick: false,
        })
        return
    }

    if( $('#namabaranginsert').val() == ''){
        Swal.fire({
            icon: 'error',
            title: 'Failed...',
            text: 'Please fill the Item Name first',
            backdrop: true,
            allowOutsideClick: false,
        })
        return
    }

    if( $('#qtyinsert').val() == ''){
        Swal.fire({
            icon: 'error',
            title: 'Failed...',
            text: 'Please fill the Qty first',
            backdrop: true,
            allowOutsideClick: false,
        })
        return
    }

    if( $('#descriptiondetail').val() == ''){
        Swal.fire({
            icon: 'error',
            title: 'Failed...',
            text: 'Please fill the description first',
            backdrop: true,
            allowOutsideClick: false,
        })
        return
    }


    var fillData = {
        'success': true,
        'key': '1203jD0j120dkjjKODNOoimdi)D(J)Jmjid0sjd0ijme09wjei0kjisdjfDSojiodksOjO',
        'message': '',
        'body': {
            docno: proformaTrim($('[name="docno"]').val()),
            idunit: $('#idunitinsert').val(),
            namabarang: $('#namabaranginsert').val(),
            qty: $('#qtyinsert').val(),
            price: $('#priceinsert').val(),
            description: $('#descriptiondetail').val(),
        },
    };

    $.ajax({
        type: "POST",
        url: HOST_URL + 'sales/presales/insert_detail_proforma',
        dataType: 'json',
        contentType: "application/json",
        data: JSON.stringify(fillData),
        success: function (datax) {
            if (datax.status) {
                reloadtableProformaDtl();
                $('#qtyinsert').val('');
                $('#idunitinsert').val('');
                $('#namabaranginsert').val('');
                $('#priceinsert').val('');
                $('#descriptiondetail').val('');

                Swal.fire({
                    title: 'Success...!!!',
                    text: datax.message,
                    icon: 'success',
                    backdrop: true,
                    allowOutsideClick: false,
                    confirmButtonText: `Ok`,
                }).then(() => {
                    $('#insertsikbsp').modal('hide'); // Tutup modal
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Failed...',
                    text: datax.messages,
                    backdrop: true,
                    allowOutsideClick: false,
                })
                reloadtableProformaDtl();
                $('#insertsikbsp').modal('hide');
                // btn reference removed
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
            reloadtableProformaDtl();
            $('#insertsikbsp').modal('hide');
            // btn reference removed
        }
    });
}

$(document).on('input', '.form-control', function () {
    if (!this.id) { return; }
    let id = $(this).attr('id').split('_')[1]; // ambil idurut
    if(id){
        let qty = parseFloat($('#qty_' + id).val().replace(/,/g, '')) || 0;
        let price = parseFloat($('#price_' + id).val().replace(/,/g, '')) || 0;
        let amount = qty * price;    
        $('#amount_' + id).val(jaccformat(amount, { maxDecimals: 4 }));
    }
});

function calculateSummary() {
   let gross = 0;

    // Loop semua baris amount di tabel detail
    $("#t_proforma_dtl tbody tr").each(function() {
        let val = $(this).find("input.amount").val() || "0";
        // konversi dulu dengan convertToDbNumber
        let dbNumber = convertToDbNumber(val);
        gross += dbNumber;
    });

    // Ambil DP
    let dp = convertToDbNumber(($("#downpayment").val())) || 0;

    // Hitung Net Sales
    let net = gross - dp;

    // Tax Basis = Net Sales (asumsi awal, bisa disesuaikan)
    let taxbasis = 11/12*net;

    // V.A.T = 12% tax basis
    let vat = taxbasis * 0.12;

    // PPh 22 = 0.3% net sales
    let pph22 = net * 0.003;

    // Total = Net Sales + VAT + PPh22
    let ttl = net + vat + pph22;

    // Update ke field
    $("#grosssales").val(formatUI(gross));
    $("#netsales").val(formatUI(net));
    $("#taxbasis").val(formatUI(taxbasis));
    $("#vat").val(formatUI(vat));
    $("#pph22").val(formatUI(pph22));
    $("#ttlprice").val(formatUI(ttl));
}

// Pakai jaccseparator versi helper
function formatUI(val) {
    return jaccformat(val, { maxDecimals: 4 });
}

function formatProformaSummary() {
    ['#grosssales', '#downpayment', '#netsales', '#taxbasis', '#vat', '#pph22', '#ttlprice']
        .forEach(function(selector) {
            var el = $(selector)[0];
            if (!el) return;
            el.value = jaccformat(el.value, { maxDecimals: 4 });
            jaccseparator(el, { maxDecimals: 4 });
        });
}

// trigger saat load tabel atau ubah DP
$(document).on("input", "#downpayment", function() {
    calculateSummary();
});

// juga panggil setelah DataTable selesai redraw
$("#t_proforma_dtl").on("draw.dt", function() {
    calculateSummary();
});

function delay(callback, ms) {
    var timer = 0;
    return function() {
        var context = this, args = arguments;
        clearTimeout(timer);
        timer = setTimeout(function () {
            callback.apply(context, args);
        }, ms || 0);
    };
}


$(document).ready(function() {

    /* Tanggal dokumen / tanggal invoice selalu aktif — jangan di-disable. */
    $('#docdate').prop('disabled', false).prop('readonly', false);

    documentReadable();
    // checkTableData();
    // calculateSummary();

    
    tableProformaDtl();
    if (typeof formatProformaSummary === 'function') formatProformaSummary();

});

/* =========================================================
   PROFORMA: TARIK PJO / INVOICE
   ========================================================= */
window.proformaPjo = null;

function proformaTrim(value) {
    return (value === null || value === undefined) ? '' : String(value).trim();
}

/* Tanggal dari server selalu ISO (YYYY-MM-DD) -> tampil dd-mm-yyyy */
function proformaDateDisplay(value) {
    var s = proformaTrim(value);
    var m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);

    return m ? (m[3] + '-' + m[2] + '-' + m[1]) : s;
}

function proformaNum(value) {
    if (value === null || value === undefined || value === '') return 0;
    var n = parseFloat(String(value).replace(/,/g, ''));
    return isNaN(n) ? 0 : n;
}

function proformaFormat(value) {
    return jaccformat(value, { maxDecimals: 4 });
}

function setProformaValue(selector, value) {
    var el = $(selector)[0];
    if (!el) return;
    el.value = proformaFormat(value);
    jaccseparator(el, { maxDecimals: 4 });
}

function toggleTarikPjo() {
    var ready = proformaTrim($('#docno').val()) !== ''
        && proformaTrim($('#docnopjo').val()) !== ''
        && proformaTrim($('#cust').val()) !== '';
    $('#btnTarikPJO').prop('disabled', !ready);
}

function loadPenjualanProforma() {
    $('#docnopjo').select2({
        placeholder: 'Cari No. PJO / Penjualan',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        ajax: {
            url: HOST_URL + 'sales/presales/list_penjualan_proforma',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    _search_: params.term || '',
                    _customer_: $('#cust').val() || ''
                };
            },
            processResults: function(data) {
                var items = (data.items || []).map(function(item) {
                    return {
                        id: proformaTrim(item.docno),
                        text: proformaTrim(item.docno) + ' - ' + proformaTrim(item.nmcustomer),
                        docno: proformaTrim(item.docno),
                        docdate: proformaTrim(item.docdate),
                        kdcustomer: proformaTrim(item.kdcustomer),
                        nmcustomer: proformaTrim(item.nmcustomer),
                        dpp: proformaNum(item.dpp),
                        jumlahpajak: proformaNum(item.jumlahpajak),
                        total: proformaNum(item.total),
                        jurnalno: proformaTrim(item.jurnalno)
                    };
                });
                return { results: items, pagination: { more: false } };
            }
        },
        templateResult: function(repo) {
            if (repo.loading) return repo.text;
            return repo.text;
        }
    }).on('select2:select', function(e) {
        var data = e.params.data || {};
        $('#jurnalno').val(proformaTrim(data.jurnalno));
        window.proformaPjo = {
            dpp: proformaNum(data.dpp),
            ppn: proformaNum(data.jumlahpajak),
            jurnalno: proformaTrim(data.jurnalno)
        };
        toggleTarikPjo();
    }).on('select2:clear', function() {
        $('#jurnalno').val('');
        window.proformaPjo = null;
        toggleTarikPjo();
    });

    toggleTarikPjo();
}

function applyPjoHeader(header, totals) {
    header = header || {};
    totals = totals || {};

    var cust = proformaTrim(header.cust || $('#cust').val());
    if (cust !== '' && $('#cust').val() !== cust) {
        window.proformaSettingCustomer = true;
        var option = new Option(header.nmcustomer || cust, cust, true, true);
        $('#cust').append(option).trigger('change');
        window.proformaSettingCustomer = false;
    }

    if (header.address !== undefined) $('#address').val(header.address);
    if (header.phone !== undefined) $('#phone').val(header.phone);
    if (header.fax !== undefined) $('#fax').val(header.fax);
    if (header.jurnalno !== undefined) $('#jurnalno').val(proformaTrim(header.jurnalno));

    setProformaValue('#grosssales', totals.grosssales);
    setProformaValue('#netsales', totals.netsales);
    setProformaValue('#taxbasis', totals.taxbasis);
    setProformaValue('#vat', totals.vat);
    setProformaValue('#pph22', totals.pph22);
    setProformaValue('#ttlprice', totals.ttlprice);
}


function pullPenjualanProforma() {
    var docno = proformaTrim($('#docno').val());
    var docnopjo = proformaTrim($('#docnopjo').val());

    if (docno === '') {
        Swal.fire('Perhatian', 'No. Jurnal/Dokumen proforma belum terisi.', 'warning');
        return;
    }
    if (docnopjo === '') {
        Swal.fire('Perhatian', 'Pilih No. PJO/Penjualan terlebih dahulu.', 'warning');
        return;
    }

    Swal.fire({
        title: 'Tarik PJO?',
        text: 'Header dan detail PJO ' + docnopjo + ' akan menggantikan detail proforma saat ini.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Tarik',
        cancelButtonText: 'Batal'
    }).then(function(result) {
        if (!result.isConfirmed) return;

        $('#btnTarikPJO').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menarik...');

        $.ajax({
            url: HOST_URL + 'sales/presales/pull_penjualan_proforma',
            type: 'POST',
            dataType: 'json',
            data: { docno: docno, docnopjo: docnopjo }
        }).done(function(res) {
            if (!res || !res.status) {
                Swal.fire('Gagal', (res && res.message) || 'Gagal menarik PJO.', 'error');
                return;
            }

            window.proformaPjo = {
                dpp: proformaNum(res.totals ? res.totals.taxbasis : 0),
                ppn: proformaNum(res.totals ? res.totals.vat : 0),
                jurnalno: proformaTrim(res.header ? res.header.jurnalno : '')
            };
            applyPjoHeader(res.header || {}, res.totals || {});
            reloadtableProformaDtl();
            Swal.fire('Berhasil', res.message || 'PJO berhasil ditarik.', 'success');
        }).fail(function(xhr) {
            Swal.fire('Error', 'Gagal menghubungi server (' + xhr.status + ').', 'error');
        }).always(function() {
            $('#btnTarikPJO').html('<i class="fa fa-download"></i> Tarik PJO');
            toggleTarikPjo();
        });
    });
}

function calculateSummary() {
    var pjo = window.proformaPjo;
    var gross = 0;

    /* Gross selalu dari detail; bila dokumen dari PJO dan detail belum berubah
       (total detail == DPP PJO), pakai angka PJO agar sama dengan jurnal. */
    $('#t_proforma_dtl tbody tr').each(function() {
        gross += proformaNum($(this).find('input.amount').val());
    });

    var pjoDpp   = pjo ? proformaNum(pjo.dpp) : 0;
    var pakaiPjo = pjoDpp > 0 && Math.abs(pjoDpp - gross) < 0.01;

    if (pakaiPjo) {
        gross = pjoDpp;
    }

    var dp  = proformaNum($('#downpayment').val());
    var net = gross - dp;

    if (net < 0) {
        net = 0;
    }

    var taxbasis, vat;

    if (pakaiPjo) {
        taxbasis = pjoDpp;
        vat      = proformaNum(pjo.ppn);
    } else {
        /* DPP nilai lain = 11/12 x DPP (gross) ; PPN 12% x DPP (= 11% x gross).
           Down Payment hanya mengurangi nilai bayar (net), bukan DPP pajak. */
        taxbasis = (11 / 12) * gross;
        vat      = taxbasis * 0.12;
    }

    /* PPh 22 = 0,3% x DPP (gross); selalu mengikuti perubahan detail. */
    var pph22 = gross * 0.003;

    var total = net + vat + pph22;

    setProformaValue('#grosssales', gross);
    setProformaValue('#netsales', net);
    setProformaValue('#taxbasis', taxbasis);
    setProformaValue('#vat', vat);
    setProformaValue('#pph22', pph22);
    setProformaValue('#ttlprice', total);
}

$(function() {
    loadPenjualanProforma();

    $('#cust').on('select2:select', function() {
        if (window.proformaSettingCustomer) return;
        $('#docnopjo').val(null).trigger('change');
        $('#jurnalno').val('');
        window.proformaPjo = null;
        toggleTarikPjo();
    });

    $('#docno, #cust').on('change input', toggleTarikPjo);

    // Muat referensi PJO jika halaman dibuka dari draft yang sudah ditarik.
    var docnoDraft = proformaTrim($('#docno').val());
    if (docnoDraft !== '') {
        $.get(HOST_URL + 'sales/presales/showing_proformatemp', { docno: docnoDraft }, function(json) {
            var item = (json && json.dataTables && json.dataTables.items && json.dataTables.items[0]) || null;
            if (!item || !proformaTrim(item.docnopjo)) return;

            var option = new Option(
                proformaTrim(item.docnopjo) + ' - ' + proformaTrim(item.nmcustomer),
                proformaTrim(item.docnopjo), true, true
            );
            $('#docnopjo').append(option).trigger('change');
            $('#jurnalno').val(proformaTrim(item.jurnalno));
            window.proformaPjo = {
                dpp: proformaNum(item.dpp),
                ppn: proformaNum(item.jumlahpajak),
                jurnalno: proformaTrim(item.jurnalno)
            };
            toggleTarikPjo();
        }, 'json');
    }
});


/* =========================================================================
 * TAMBAH CUSTOMER CEPAT (CUSTOMERTYPE) — tombol + pada header invoice
 * Endpoint sama dengan sales/postsales/addSalesOrder:
 * master/data/nextCustomerCode | checkCustomerCode | quickAddCustomer
 * ========================================================================= */
var PF_CUSTOMER_TYPE_LABEL = {
    CUSTOMER: 'Customer',
    CUSTDEST: 'Customer Destination',
    TRADER: 'Trader',
    ENDUSER: 'End User'
};

function pfCustomerTypeLabel(type) {
    type = proformaTrim(type).toUpperCase();
    return PF_CUSTOMER_TYPE_LABEL[type] || 'Customer';
}

function pfQuickCustomerShowModal() {
    var modalEl = document.getElementById('modalQuickCustomer');
    if (!modalEl) return;

    if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else {
        $('#modalQuickCustomer').modal('show');
    }
}

function pfQuickCustomerHideModal() {
    var modalEl = document.getElementById('modalQuickCustomer');
    if (!modalEl) return;

    if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    } else {
        $('#modalQuickCustomer').modal('hide');
    }
}

function pfQuickCustomerSetCodeInfo(exists, message) {
    var $info = $('#pfqc_kdcustomer_info');
    var $btn = $('#btnSaveQuickCustomer');
    var hasMessage = proformaTrim(message) !== '';

    $info.removeClass('text-success text-danger');

    if (!hasMessage) {
        $info.text('');
    } else {
        $info.text(message).addClass(exists ? 'text-danger' : 'text-success');
    }

    $btn.prop('disabled', !!exists);
}

function pfQuickCustomerLoadCode() {
    var type = proformaTrim($('#pfqc_customertype').val()).toUpperCase() || 'CUSTOMER';

    $('#pfqc_kdcustomer').val('');
    pfQuickCustomerSetCodeInfo(false, '');

    $.ajax({
        url: HOST_URL + 'master/data/nextCustomerCode',
        type: 'POST',
        dataType: 'json',
        data: { customertype: type },
        success: function(res) {
            if (res && res.status && proformaTrim($('#pfqc_kdcustomer').val()) === '') {
                $('#pfqc_kdcustomer').val(res.kdcustomer || '');
                pfQuickCustomerCheckCode();
            }
        },
        error: function(xhr) {
            console.error('nextCustomerCode', xhr.responseText);
        }
    });
}

var pfQuickCustomerCodeTimer = null;

function pfQuickCustomerCheckCode() {
    var code = proformaTrim($('#pfqc_kdcustomer').val()).toUpperCase();
    $('#pfqc_kdcustomer').val(code);

    if (code === '') {
        pfQuickCustomerSetCodeInfo(false, '');
        return;
    }

    $.ajax({
        url: HOST_URL + 'master/data/checkCustomerCode',
        type: 'POST',
        dataType: 'json',
        data: {
            kdcustomer: code,
            customertype: $('#pfqc_customertype').val()
        },
        success: function(res) {
            if (!res || !res.status) return;

            var current = proformaTrim($('#pfqc_kdcustomer').val()).toUpperCase();
            if (current !== proformaTrim(res.kdcustomer).toUpperCase()) return;

            if (res.exists) {
                pfQuickCustomerSetCodeInfo(true, 'Kode customer ' + code + ' sudah ada / sudah digunakan');
            } else {
                pfQuickCustomerSetCodeInfo(false, 'Kode customer ' + code + ' tersedia');

            }
        },
        error: function(xhr) {
            console.error('checkCustomerCode', xhr.responseText);
        }
    });
}

$(document).on('input', '#pfqc_kdcustomer', function() {
    var $el = $(this);
    var code = String($el.val() || '');

    if (code.length > 8) {
        $el.val(code.substring(0, 8));
    }

    pfQuickCustomerSetCodeInfo(false, '');
    clearTimeout(pfQuickCustomerCodeTimer);
    pfQuickCustomerCodeTimer = setTimeout(pfQuickCustomerCheckCode, 400);
});

$(document).on('blur', '#pfqc_kdcustomer', function() {
    clearTimeout(pfQuickCustomerCodeTimer);
    pfQuickCustomerCheckCode();
});

$(document).on('click', '.pf-btn-add-customer', function() {
    var $btn = $(this);
    var type = proformaTrim($btn.data('customertype')).toUpperCase() || 'CUSTOMER';

    $('#pfqc_customertype').val(type);
    $('#pfqc_target').val($btn.data('target') || '');
    $('#pfqc_customertype_text').val(type + ' - ' + pfCustomerTypeLabel(type));
    $('#modalQuickCustomerLabel').text('Tambah ' + pfCustomerTypeLabel(type));

    $('#pfqc_nmcustomer').val('');
    $('#pfqc_alamat_kantor').val('');
    $('#pfqc_phone').val('');
    $('#pfqc_email').val('');
    $('#pfqc_npwp').val('');
    $('#pfqc_jthtempo').val('');

    pfQuickCustomerLoadCode();
    pfQuickCustomerShowModal();

    setTimeout(function() { $('#pfqc_nmcustomer').trigger('focus'); }, 300);
});

function pfQuickCustomerSelect(target, item) {
    var $target = $(target);
    if (!$target.length) return;

    var type = proformaTrim(item.customertype || $('#pfqc_customertype').val()).toUpperCase() || 'CUSTOMER';
    var kdcustomer = proformaTrim(item.kdcustomer);
    var nmcustomer = proformaTrim(item.nmcustomer);

    if (type === 'CUSTOMER') {
        var option = new Option(nmcustomer, kdcustomer, true, true);
        $(option).data('customer-data', item);
        $target.append(option).trigger('change');

        $('#address').val(proformaTrim(item.alamat_kantor));
        $('#phone').val(proformaTrim(item.phone));
        $('#fax').val(proformaTrim(item.fax));
        $('#up').val(proformaTrim(item.cp));

        $target.trigger({
            type: 'select2:select',
            params: { data: item }
        });
    } else {
        if ($target.find('option').filter(function() {
            return String($(this).val()) === nmcustomer;
        }).length === 0) {
            $target.append(new Option(nmcustomer, nmcustomer, true, true));
        }

        $target.val(nmcustomer).trigger('change');

        var addrMap = {
            CUSTDEST: '#customerdestination_addr',
            TRADER: '#trader_addr',
            ENDUSER: '#enduser_addr'
        };

        if (addrMap[type] && $(addrMap[type]).length) {
            $(addrMap[type]).val(proformaTrim(item.alamat_kantor).toUpperCase());
        }

        $target.trigger({
            type: 'select2:select',
            params: { data: { text: nmcustomer, alamat: proformaTrim(item.alamat_kantor), kdcustomer: kdcustomer } }
        });
    }
}

$(document).on('click', '#btnSaveQuickCustomer', function() {
    var $btn = $(this);
    var type = proformaTrim($('#pfqc_customertype').val()).toUpperCase() || 'CUSTOMER';
    var target = $('#pfqc_target').val();
    var nmcustomer = proformaTrim($('#pfqc_nmcustomer').val());
    var kdcustomer = proformaTrim($('#pfqc_kdcustomer').val()).toUpperCase();

    if (nmcustomer === '') {
        Swal.fire('Warning', 'Nama customer wajib diisi', 'warning');
        $('#pfqc_nmcustomer').trigger('focus');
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
            alamat_kantor: $('#pfqc_alamat_kantor').val(),
            phone: $('#pfqc_phone').val(),
            email: $('#pfqc_email').val(),
            npwp: $('#pfqc_npwp').val(),
            jthtempo: (typeof convertToDbNumber === 'function')
                ? convertToDbNumber($('#pfqc_jthtempo').val())
                : $('#pfqc_jthtempo').val()
        },
        success: function(res) {
            if (!res || !res.status) {
                var msg = (res && res.messages) ? res.messages : 'Data customer gagal disimpan';

                if (/sudah\s+(ada|digunakan)/i.test(msg)) {
                    pfQuickCustomerSetCodeInfo(true, 'Kode customer ' + kdcustomer + ' sudah ada / sudah digunakan');
                }

                Swal.fire('Gagal', msg, 'error');
                return;
            }

            pfQuickCustomerSelect(target, res.items || {});
            pfQuickCustomerHideModal();

            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: res.messages || 'Customer berhasil ditambahkan',
                timer: 1600,
                showConfirmButton: false
            });
        },
        error: function(xhr) {
            console.error('quickAddCustomer', xhr.responseText);
            Swal.fire('Error', 'Gagal menghubungi server (' + xhr.status + ')', 'error');
        },
        complete: function() {
            $btn.prop('disabled', false);
        }
    });
});
