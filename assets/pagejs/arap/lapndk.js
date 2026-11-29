/*
 * Laporan Nota Debit / Kredit (NDK)
 * Register NDK berbasis jurnal POSTED (ERP accounting).
 */

var lapndkState = {
    page: 1,
    perpage: 25,
    total: 0,
    totalPage: 1
};

function ndkEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : value).html();
}

function ndkMoney(value) {
    var n = Number(value || 0);
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(n);
}

function ndkAmount(value) {
    var n = Number(value || 0);
    return n === 0 ? '-' : ndkMoney(n);
}

function ndkFilters() {
    return {
        tglrange: $('#lapTglRange').val() || '',
        cabang: $('#lapCabang').val() || '',
        partner: $('#lapPartner').val() || '',
        dk: $('#lapDk').val() || '',
        status: $('#lapStatus').val() || 'F',
        keyword: $.trim($('#lapKeyword').val() || '')
    };
}

function ndkValidate() {
    var tgl = $('#lapTglRange').val();
    if (!tgl || tgl.indexOf(' - ') === -1) {
        Swal.fire({
            icon: 'warning',
            title: 'Tanggal wajib diisi',
            text: 'Pilih periode laporan terlebih dahulu (dd-mm-yyyy - dd-mm-yyyy).'
        });
        return false;
    }
    return true;
}

function ndkSetDefaultPeriod() {
    if (typeof moment === 'undefined') {
        return;
    }

    var start = moment().startOf('month');
    var end = moment();
    var picker = $('#lapTglRange').data('daterangepicker');

    $('#lapTglRange').val(
        start.format('DD-MM-YYYY') + ' - ' + end.format('DD-MM-YYYY')
    );

    if (picker) {
        picker.setStartDate(start);
        picker.setEndDate(end);
    }
}

$(function () {
    if ($.fn.daterangepicker) {
        $('#lapTglRange').daterangepicker({
            startDate: moment().startOf('month'),
            endDate: moment(),
            autoUpdateInput: true,
            locale: {
                format: 'DD-MM-YYYY',
                applyLabel: 'Pilih',
                cancelLabel: 'Clear',
                fromLabel: 'Dari',
                toLabel: 'Sampai',
                daysOfWeek: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                firstDay: 1
            }
        });

        $('#lapTglRange').on('cancel.daterangepicker', function () {
            $(this).val('');
        });
    }

    ndkSetDefaultPeriod();

    if ($.fn.select2) {
        $('#lapCabang').select2({
            dropdownParent: $(document.body),
            placeholder: 'Semua Cabang / Job',
            allowClear: true,
            width: '100%',
            ajax: {
                url: HOST_URL + 'api/globalmodule/list_branchjob',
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
                        _paramglobal_: '',
                        _parameterx_: '',
                        term: params.term
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return {
                        results: data.items,
                        pagination: { more: (params.page * 30) < data.total_count }
                    };
                },
                cache: false
            },
            escapeMarkup: function (m) { return m; },
            templateResult: function (repo) {
                if (repo.loading) return repo.text;
                return '<div><strong>' + ndkEsc(repo.idbranch) + '</strong> - ' + ndkEsc(repo.nmbranch) + '</div>';
            },
            templateSelection: function (repo) {
                return repo.nmbranch || repo.text;
            }
        });

        $('#lapPartner').select2({
            dropdownParent: $(document.body),
            placeholder: 'Semua Partner (Supplier / Customer)',
            allowClear: true,
            width: '100%',
            minimumInputLength: 2,
            ajax: {
                url: HOST_URL + 'api/globalmodule/list_cust_and_supplier',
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
                        _paramglobal_: '',
                        _parameterx_: '',
                        term: params.term
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return {
                        results: data.items,
                        pagination: { more: (params.page * 30) < data.total_count }
                    };
                },
                cache: false
            },
            escapeMarkup: function (m) { return m; },
            templateResult: function (repo) {
                if (repo.loading) return repo.text;
                return '<div><strong>' + ndkEsc(repo.kode) + '</strong> - ' + ndkEsc(repo.nama)
                    + '<br><small>' + ndkEsc(repo.tipe) + '</small></div>';
            },
            templateSelection: function (repo) {
                if (!repo.nama) return repo.text;
                return repo.kode + ' - ' + repo.nama;
            }
        });
    }

    $('#btnTarikLapndk').on('click', function () {
        loadLapndk(1);
    });

    $('#perpageSelect').on('change', function () {
        loadLapndk(1);
    });

    $('#lapKeyword').on('keypress', function (e) {
        if (e.which === 13) {
            e.preventDefault();
            loadLapndk(1);
        }
    });

    $('#btnResetLapndk').on('click', function () {
        resetLapndk();
    });

    $('#btnExcelLapndk').on('click', function () {
        if (!ndkValidate()) return;

        Swal.fire({
            icon: 'info',
            title: 'Menyiapkan Excel...',
            text: 'File akan diunduh otomatis sesuai filter.',
            timer: 1600,
            showConfirmButton: false
        });

        $('#formLapndkParam').trigger('submit');
    });

    $('#btnPrintLapndk').on('click', function () {
        if (!ndkValidate()) return;

        var win = window.open('', '_blank');
        if (!win) {
            Swal.fire('Info', 'Popup diblokir browser. Izinkan popup untuk mencetak.', 'warning');
            return;
        }

        win.document.write(
            '<html><body style="font-family:Arial;padding:24px;">' +
            '<b>Memuat data laporan...</b></body></html>'
        );

        loadLapndk(1, true, win);
    });
});

function loadLapndk(page, forPrint, printWin) {
    if (!ndkValidate()) return;

    page = page || 1;
    var perpage = forPrint ? 0 : (parseInt($('#perpageSelect').val(), 10) || 25);
    var $btn = forPrint ? $('#btnPrintLapndk') : $('#btnTarikLapndk');
    var oldHtml = $btn.html();

    $btn.prop('disabled', true);
    if (!forPrint) {
        $btn.html('<i class="fa fa-spinner fa-spin"></i> Memuat...');
    }

    $.ajax({
        url: HOST_URL + 'arap/report/list_lapndk',
        type: 'POST',
        dataType: 'json',
        data: $.extend(ndkFilters(), { page: page, perpage: perpage }),
        success: function (res) {
            if (!res || res.status !== 'ok') {
                var msg = (res && res.message) ? res.message : 'Gagal memuat data laporan.';
                if (printWin) { try { printWin.close(); } catch (e) {} }
                Swal.fire('Error', msg, 'error');
                return;
            }

            lapndkState.page = res.page || 1;
            lapndkState.perpage = res.perpage || perpage;
            lapndkState.total = res.total || 0;
            lapndkState.totalPage = res.total_page || 1;

            if (forPrint) {
                ndkPrint(res, printWin);
                return;
            }

            ndkRender(res);
            $('#previewWrapper').slideDown(150);
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            if (printWin) { try { printWin.close(); } catch (e) {} }
            Swal.fire('Error', 'Terjadi kesalahan saat memuat data.', 'error');
        },
        complete: function () {
            $btn.prop('disabled', false).html(oldHtml);
        }
    });
}

function ndkRender(res) {
    var rows = res.data || [];
    var summary = res.summary || {};
    var html = '';

    if (!rows.length) {
        html = '<tr><td colspan="15" class="text-center text-muted">'
             + 'Tidak ada data untuk filter yang dipilih.</td></tr>';
    } else {
        $.each(rows, function (i, r) {
            var tipeLabel = r.tipe_label || '-';
            var tipeCls = tipeLabel === 'DEBIT' ? 'debit' : (tipeLabel === 'KREDIT' ? 'kredit' : '');
            var status = (r.status || '').toUpperCase();
            var statusCls = status === 'F' ? 'posted' : (status === 'E' ? 'entry' : (status === 'C' ? 'cancelled' : ''));
            var cabang = $.trim((r.cabang || '') + ' - ' + (r.nmcabang || ''));

            html += '<tr>'
                + '<td class="text-center">' + (r.no || (i + 1)) + '</td>'
                + '<td><strong>' + ndkEsc(r.docno) + '</strong></td>'
                + '<td class="text-center">' + ndkEsc(r.docdate_fmt) + '</td>'
                + '<td>' + ndkEsc(cabang) + '</td>'
                + '<td class="text-center"><span class="ndk-badge ' + tipeCls + '">' + ndkEsc(tipeLabel) + '</span></td>'
                + '<td>' + ndkEsc(r.jurnal_docno) + '</td>'
                + '<td>' + ndkEsc(r.kdsupplier) + '</td>'
                + '<td>' + ndkEsc(r.nmsupplier) + '</td>'
                + '<td class="ndk-acc">' + ndkEsc(r.debit_accounts) + '</td>'
                + '<td class="ndk-acc">' + ndkEsc(r.credit_accounts) + '</td>'
                + '<td>' + ndkEsc(r.keterangan) + '</td>'
                + '<td class="text-center">' + ndkEsc(r.currcode) + '</td>'
                + '<td class="num">' + ndkAmount(r.debit) + '</td>'
                + '<td class="num">' + ndkAmount(r.kredit) + '</td>'
                + '<td class="text-center"><span class="ndk-badge ' + statusCls + '">' + ndkEsc(r.status_label) + '</span></td>'
                + '</tr>';
        });
    }

    $('#tblPreviewNDKBody').html(html);
    ndkRenderSummary(summary);
    ndkRenderPager(res.page || 1, res.total_page || 1);

    var info = 'Total ' + Number(res.total || 0).toLocaleString('id-ID') + ' nota';
    if (rows.length) {
        info += ' — menampilkan baris ' + rows[0].no + ' s/d ' + rows[rows.length - 1].no;
    }
    $('#previewInfoNDK').text(info);
}

function ndkCurrencyLines(list, field) {
    list = list || [];

    if (!list.length) {
        return '<div class="ndk-cur-line">0,00</div>';
    }

    return $.map(list, function (c) {
        var curr = c.currcode || 'IDR';
        return '<div class="ndk-cur-line"><span class="ndk-cur">' + ndkEsc(curr) + '</span> '
            + ndkMoney(c[field]) + '</div>';
    }).join('');
}

function ndkRenderSummary(s) {
    s = s || {};
    var list = s.by_currency || [];

    $('#sumNota').text(Number(s.total_nota || 0).toLocaleString('id-ID'));
    $('#sumDebit').html(ndkCurrencyLines(list, 'total_debit'));
    $('#sumKredit').html(ndkCurrencyLines(list, 'total_kredit'));
    $('#sumSelisih').html(ndkCurrencyLines(list, 'selisih'));
    $('#ftDebit').html(ndkCurrencyLines(list, 'total_debit'));
    $('#ftKredit').html(ndkCurrencyLines(list, 'total_kredit'));
    $('#ftNota').text(Number(s.total_nota || 0).toLocaleString('id-ID') + ' NOTA');
}


function ndkRenderPager(page, totalPage) {
    var $ul = $('#pagerNDK').empty();

    if (totalPage <= 1) {
        return;
    }

    function item(label, target, disabled, active) {
        var cls = 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '');
        return '<li class="' + cls + '"><a class="page-link" href="#" data-page="'
            + target + '">' + label + '</a></li>';
    }

    $ul.append(item('&laquo;', page - 1, page <= 1, false));

    var start = Math.max(1, page - 2);
    var end = Math.min(totalPage, start + 4);
    start = Math.max(1, end - 4);

    for (var i = start; i <= end; i++) {
        $ul.append(item(i, i, false, i === page));
    }

    $ul.append(item('&raquo;', page + 1, page >= totalPage, false));

    $ul.off('click').on('click', 'a.page-link', function (e) {
        e.preventDefault();
        if ($(this).parent().hasClass('disabled') || $(this).parent().hasClass('active')) {
            return;
        }
        var target = parseInt($(this).data('page'), 10);
        if (target > 0) {
            loadLapndk(target);
        }
    });
}

function resetLapndk() {
    $('#lapCabang').val(null).trigger('change');
    $('#lapPartner').val(null).trigger('change');
    $('#lapDk').val('');
    $('#lapStatus').val('F');
    $('#lapKeyword').val('');

    ndkSetDefaultPeriod();

    $('#previewWrapper').hide();
    $('#tblPreviewNDKBody').html(
        '<tr><td colspan="15" class="text-center text-muted">Belum ada data.</td></tr>'
    );
    ndkRenderSummary({});
    $('#pagerNDK').empty();
    $('#previewInfoNDK').text('');
}


function ndkPrint(res, win) {
    if (!win) return;

    var rows = res.data || [];
    var summary = res.summary || {};
    var f = ndkFilters();

    var period = f.tglrange || '-';
    var statusText = $('#lapStatus option:selected').text() || f.status;
    var filterInfo = 'Cabang: ' + (f.cabang || 'SEMUA')
        + '  |  Partner: ' + (f.partner || 'SEMUA')
        + '  |  Tipe: ' + (!f.dk ? 'SEMUA' : (f.dk === 'D' ? 'DEBIT' : 'KREDIT'))
        + '  |  Status: ' + (f.status === 'ALL' ? 'SEMUA' : statusText)
        + '  |  Pencarian: ' + (f.keyword || '-');

    var curText = function (field) {
        var list = summary.by_currency || [];
        if (!list.length) return '0,00';

        return $.map(list, function (c) {
            return (c.currcode || 'IDR') + ': ' + ndkMoney(c[field]);
        }).join('  |  ');
    };

    var curHtml = function (field) {
        var list = summary.by_currency || [];
        if (!list.length) return '0,00';

        return $.map(list, function (c) {
            return '<div>' + ndkEsc(c.currcode || 'IDR') + ': ' + ndkMoney(c[field]) + '</div>';
        }).join('');
    };

    var body = '';
    if (!rows.length) {
        body = '<tr><td colspan="15" style="text-align:center;">Tidak ada data untuk filter yang dipilih.</td></tr>';
    } else {
        $.each(rows, function (i, r) {
            var cabang = $.trim((r.cabang || '') + ' - ' + (r.nmcabang || ''));
            body += '<tr>'
                + '<td style="text-align:center;">' + (r.no || (i + 1)) + '</td>'
                + '<td>' + ndkEsc(r.docno) + '</td>'
                + '<td style="text-align:center;">' + ndkEsc(r.docdate_fmt) + '</td>'
                + '<td>' + ndkEsc(cabang) + '</td>'
                + '<td style="text-align:center;">' + ndkEsc(r.tipe_label) + '</td>'
                + '<td>' + ndkEsc(r.jurnal_docno) + '</td>'
                + '<td>' + ndkEsc(r.kdsupplier) + '</td>'
                + '<td>' + ndkEsc(r.nmsupplier) + '</td>'
                + '<td class="acc">' + ndkEsc(r.debit_accounts) + '</td>'
                + '<td class="acc">' + ndkEsc(r.credit_accounts) + '</td>'
                + '<td>' + ndkEsc(r.keterangan) + '</td>'
                + '<td style="text-align:center;">' + ndkEsc(r.currcode) + '</td>'
                + '<td class="num">' + ndkAmount(r.debit) + '</td>'
                + '<td class="num">' + ndkAmount(r.kredit) + '</td>'
                + '<td style="text-align:center;">' + ndkEsc(r.status_label) + '</td>'
                + '</tr>';
        });
    }

    var html = '<!DOCTYPE html><html><head><meta charset="utf-8">'
        + '<title>Laporan Nota Debit Kredit</title>'
        + '<style>'
        + '@page { size: A4 landscape; margin: 10mm; }'
        + 'body { font-family: Arial, Helvetica, sans-serif; font-size: 9px; color:#111; counter-reset: page 1; }'
        + '.header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px; }'
        + '.title { font-size:15px; font-weight:bold; letter-spacing:.04em; }'
        + '.period { margin-top:2px; font-size:10px; }'
        + '.filter { margin-top:2px; color:#444; font-size:8.5px; }'
        + '.summary { margin-top:3px; font-size:9px; font-weight:bold; }'
        + '.printed { text-align:right; font-size:8.5px; color:#444; white-space:nowrap; }'
        + '.page-number:after { content:"Hal " counter(page); }'
        + 'table { width:100%; border-collapse:collapse; }'
        + 'thead { display:table-header-group; }'
        + 'tfoot { display:table-footer-group; }'
        + 'thead th { border-top:1.5px solid #000; border-bottom:1px solid #000; padding:4px 3px;'
        + ' font-size:8px; text-transform:uppercase; text-align:center; vertical-align:middle; }'
        + 'tbody td { padding:3px; font-size:8.5px; border-bottom:1px solid #e5e7eb; vertical-align:top; }'
        + 'tbody td.acc { white-space:normal; min-width:130px; }'
        + 'tfoot th { border-top:1px solid #000; border-bottom:1.5px solid #000; padding:4px 3px; font-size:9px; }'
        + '.num { text-align:right; white-space:nowrap; }'
        + 'tr { page-break-inside: avoid; }'
        + '.footnote { margin-top:6px; font-size:8px; color:#444; }'
        + '</style></head><body>'
        + '<div class="header">'
        + '<div><div class="title">LAPORAN NOTA DEBIT / KREDIT</div>'
        + '<div class="period">Periode: ' + ndkEsc(period) + '</div>'
        + '<div class="filter">' + ndkEsc(filterInfo) + '</div>'
        + '<div class="summary">Jumlah Nota: ' + Number(summary.total_nota || 0).toLocaleString('id-ID')
        + ' &nbsp;|&nbsp; Total Debit: ' + curText('total_debit')
        + ' &nbsp;|&nbsp; Total Kredit: ' + curText('total_kredit')
        + ' &nbsp;|&nbsp; Selisih: ' + curText('selisih') + '</div></div>'
        + '<div class="printed">Dicetak: ' + ndkEsc(new Date().toLocaleString('id-ID'))
        + '<br><span class="page-number"></span></div>'
        + '</div>';

    html += '<table><thead><tr>'
        + '<th>No</th><th>No. NDK</th><th>Tanggal</th><th>Cabang</th><th>Tipe</th>'
        + '<th>No. Jurnal</th><th>Kode Partner</th><th>Nama Partner</th>'
        + '<th>Perkiraan Debit</th><th>Perkiraan Kredit</th>'
        + '<th>Keterangan</th><th>Curr</th><th>Debit</th><th>Kredit</th><th>Status</th>'
        + '</tr></thead><tbody>' + body + '</tbody>'
        + '<tfoot><tr>'
        + '<th colspan="12" style="text-align:right;padding-right:10px;">GRAND TOTAL (PER VALUTA)</th>'
        + '<th class="num">' + curHtml('total_debit') + '</th>'
        + '<th class="num">' + curHtml('total_kredit') + '</th>'
        + '<th style="text-align:center;">' + Number(summary.total_nota || 0).toLocaleString('id-ID')
        + ' NOTA</th>'
        + '</tr></tfoot></table>'
        + '<div class="footnote">Catatan: Debit/Kredit mengikuti sisi dokumen NDK '
        + '(D = Debit, K = Kredit) dan dinyatakan dalam mata uang dokumen (kolom Curr); '
        + 'total dihitung per valuta. Perkiraan = akun utama jurnal; Perkiraan Lawan = counter account. '
        + 'Sumber: NDK + jurnal POSTED (NDKAPD/NDKAPK/NDKARD/NDKARK).</div>';

    html += '</body></html>';

    win.document.open();
    win.document.write(html);
    win.document.close();
    win.focus();

    setTimeout(function () {
        try {
            win.print();
        } catch (e) {
            console.error(e);
        }
    }, 450);
}

