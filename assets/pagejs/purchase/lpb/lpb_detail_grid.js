/* LPB detail grid (read-only) */
var lpbDetailState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' }
};

function lpbDetailEsc(v) { return $('<div>').text(v == null ? '' : String(v)).html(); }
function lpbDetailNum(v) {
    var n = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}
function lpbDetailDec(v, dec) {
    dec = dec == null ? 4 : dec;
    return lpbDetailNum(v).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
}
/* Tampilan angka pada VIEW detail : pemisah ribuan "," dan desimal ".",
   minimal 2 digit desimal (".00"), maksimal 4 digit agar presisi numeric(18,4)
   tidak hilang. */
function lpbDetailView(v) {
    if (typeof lpbFormatView === 'function') {
        return lpbFormatView(v);
    }

    return lpbDetailNum(v).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 4
    });
}
function lpbDetailDate(v) {
    if (!v) return '';
    var m = String(v).match(/^(\d{4})-(\d{2})-(\d{2})/);
    return m ? (m[3] + '-' + m[2] + '-' + m[1]) : String(v);
}
function lpbDetailStatus(code) {
    code = $.trim(String(code || '')).toUpperCase();

    if (code === 'VP' || code === 'VOID PO') return '<span class="badge badge-danger">Void PO</span>';
    if (code === 'F' || code === 'FINAL USER') return '<span class="badge badge-info">Final User</span>';
    if (code === 'E' || code === 'REVISION/EDITING') return '<span class="badge badge-warning">Revision/Editing</span>';
    if (code === 'A' || code === 'APPROVED') return '<span class="badge badge-primary">Approved</span>';
    if (code === '') return '-';

    return '<span class="badge badge-secondary">' + lpbDetailEsc(code) + '</span>';
}

function lpbDetailRows() {
    var rows = (lpbDetailState.rows || []).slice();
    var term = $.trim(String(lpbDetailState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.docnopo, r.idbarang, r.nmbarang, r.capexno, r.idgudang, r.batch, r.etdnotes, r.unit, r.descriptionpo, r.descriptionpp]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = lpbDetailState.sort.key;

    if (key) {
        var dir = lpbDetailState.sort.dir === 'desc' ? -1 : 1;

        rows.sort(function (a, b) {
            if (key === 'qty' || key === 'harga' || key === 'nilai' || key === 'nilaikonversi') {
                return (lpbDetailNum(a[key]) - lpbDetailNum(b[key])) * dir;
            }

            var av = $.trim(String(a[key] == null ? '' : a[key])).toUpperCase();
            var bv = $.trim(String(b[key] == null ? '' : b[key])).toUpperCase();

            if (av === bv) return 0;
            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function lpbDetailRender() {
    var $body = $('#lpbGridBody');

    if (!$body.length) return;

    $body.empty();

    var rows = lpbDetailRows();

    $.each(rows, function (i, r) {
        $body.append(
            '<tr class="lpb-row-saved">' +
            '<td>' + lpbDetailEsc($.trim(r.docnopo || '')) + '</td>' +
            '<td>' + lpbDetailEsc($.trim(r.idbarang || '')) + '</td>' +
            '<td class="lpb-col-nama"><span class="lpb-readonly-text">' + lpbDetailEsc($.trim(r.nmbarang || '')) + '</span></td>' +
            '<td>' + lpbDetailEsc($.trim(r.capexno || '')) + '</td>' +
            '<td>' + lpbDetailEsc($.trim(r.idgudang || '')) + '</td>' +
            '<td>' + lpbDetailEsc($.trim(r.batch || '')) + '</td>' +
            '<td class="text-center">' + lpbDetailEsc(lpbDetailDate(r.etd)) + '</td>' +
            '<td>' + lpbDetailEsc($.trim(r.etdnotes || '')) + '</td>' +
            '<td class="text-center">' + lpbDetailEsc($.trim(r.unit || '')) + '</td>' +
            '<td class="text-end">' + lpbDetailView(r.qty) + '</td>' +
            '<td class="text-end">' + lpbDetailView(r.harga) + '</td>' +
            '<td class="text-end">' + lpbDetailView(r.nilai) + '</td>' +
            '<td class="text-end">' + lpbDetailView(r.nilaikonversi) + '</td>' +
            '<td class="lpb-col-desc">' + lpbDetailEsc($.trim(r.descriptionpo || '')) + '</td>' +
            '<td class="lpb-col-desc">' + lpbDetailEsc($.trim(r.descriptionpp || '')) + '</td>' +
            '<td>' + lpbDetailStatus(r.status) + '</td>' +
            '</tr>'
        );
    });

    if (!rows.length) {
        $body.append('<tr class="lpb-empty-row"><td colspan="16" tabindex="0"><i class="fa fa-search"></i> Tidak ada data yang cocok.</td></tr>');
    }

    var qty = 0, nilai = 0, nilaiIdr = 0;

    $.each(lpbDetailState.rows || [], function (i, r) {
        qty += lpbDetailNum(r.qty);
        nilai += lpbDetailNum(r.nilai);
        nilaiIdr += lpbDetailNum(r.nilaikonversi);
    });

    $('#lpbDetailTotalQty').text(lpbDetailView(qty));
    $('#lpbDetailTotalNilai').text(lpbDetailView(nilai));
    $('#lpbDetailTotalNilaiIdr').text(lpbDetailView(nilaiIdr));
    $('#lpbDetailRowCount').text((lpbDetailState.rows || []).length);

    $('#lpbGrid thead th.lpb-sortable').each(function () {
        var $th = $(this);
        $th.removeClass('po-sort-asc po-sort-desc');

        if ($th.data('key') === lpbDetailState.sort.key) {
            $th.addClass(lpbDetailState.sort.dir === 'asc' ? 'po-sort-asc' : 'po-sort-desc');
        }
    });
}

$(function () {
    if (!$('#lpbGrid').length) return;

    lpbDetailState.rows = Array.isArray(window.LPB_DTL_ROWS) ? window.LPB_DTL_ROWS : [];

    $('#lpbDetailSearch').off('input.podetail').on('input.podetail', function () {
        lpbDetailState.search = $(this).val();
        lpbDetailRender();
    });

    $('#lpbGrid thead').off('click.podetail', 'th.lpb-sortable').on('click.podetail', 'th.lpb-sortable', function () {
        var key = $(this).data('key');

        if (!key) return;

        if (lpbDetailState.sort.key === key) {
            lpbDetailState.sort.dir = lpbDetailState.sort.dir === 'asc' ? 'desc' : 'asc';
        } else {
            lpbDetailState.sort.key = key;
            lpbDetailState.sort.dir = 'asc';
        }

        lpbDetailRender();
    });

    lpbDetailRender();
});
