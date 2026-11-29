/* =========================================================================
 * AJUSTMENT STOCK — GRID DETAIL READ-ONLY (HALAMAN VIEW)
 * Tampilan disamakan dengan halaman input & modul Transfer Lokasi.
 * Tanpa kolom aksi, tanpa tombol, tanpa shortcut (view only).
 * Endpoint: GET persediaan/trans/list_trx_ajustment_stock_dtl_grid
 * ========================================================================= */

var astViewState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' }
};

function astViewTable()  { return $('#tmp_ajustmentdtl'); }
function astViewBody()   { return $('#tmpAjustmentBody'); }
function astViewExists() { return astViewBody().length > 0; }

function astViewEsc(v) {
    return $('<div>').text(v == null ? '' : String(v)).html();
}

function astViewNum(v) {
    var n = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}

function astViewDec(v, dec) {
    dec = (dec == null) ? 2 : dec;

    return astViewNum(v).toLocaleString('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: dec
    });
}

function astViewDocno() {
    return $.trim($('#docno').val() || '');
}

function astViewVisibleRows() {
    var rows = (astViewState.rows || []).slice();
    var term = $.trim(String(astViewState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.idbarang, r.nmbarang, r.idlocation, r.dk, r.batch, r.unit, r.description]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = astViewState.sort.key;

    if (key) {
        var dir = (astViewState.sort.dir === 'desc') ? -1 : 1;
        var numeric = ['qty', 'valqty', 'val', 'valsum', 'qtystock'];

        rows.sort(function (a, b) {
            if (numeric.indexOf(key) !== -1) {
                return (astViewNum(a[key]) - astViewNum(b[key])) * dir;
            }

            var av = $.trim(String(a[key] == null ? '' : a[key])).toUpperCase();
            var bv = $.trim(String(b[key] == null ? '' : b[key])).toUpperCase();

            if (av === bv) { return 0; }
            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function astViewSortIndicator() {
    astViewTable().find('thead th.tl-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('tl-sort-asc tl-sort-desc');

        if ($th.data('key') === astViewState.sort.key) {
            $th.addClass(astViewState.sort.dir === 'asc' ? 'tl-sort-asc' : 'tl-sort-desc');
        }
    });
}

function astViewTotals() {
    var qty = 0;
    var val = 0;

    $.each(astViewState.rows || [], function (i, r) {
        qty += astViewNum(r.qty);
        val += astViewNum(r.qty) * astViewNum(r.valqty);
    });

    $('#astTotalQty').text(astViewDec(qty, 2));
    $('#astTotalVal').text(astViewDec(val, 2));
}
function astViewEmptyState() {
    astViewBody().find('tr.ast-empty-row').remove();

    if (astViewBody().find('tr').length > 0) { return; }

    var pesan = (astViewState.rows || []).length > 0
        ? '<i class="fa fa-search"></i> Tidak ada data yang cocok dengan pencarian "' + astViewEsc($.trim(astViewState.search)) + '".'
        : '<i class="fa fa-inbox"></i> Tidak ada detail barang untuk dokumen ini.';

    astViewBody().append('<tr class="ast-empty-row"><td colspan="10" tabindex="0">' + pesan + '</td></tr>');
}

function astViewRow(r) {
    var dk = (String(r.dk || 'D').toUpperCase() === 'K') ? 'K' : 'D';
    var desc = $.trim(r.description || '');
    var nmb = $.trim(r.nmbarang || '');
    var batch = $.trim(r.batch || '');
    var loc = $.trim(r.idlocation || '');

    return '' +
        '<tr class="ast-row-view">' +
        '  <td title="' + astViewEsc(r.idbarang) + '">' + astViewEsc(r.idbarang) + '</td>' +
        '  <td title="' + astViewEsc(nmb) + '"><span class="tl-readonly-text">' + astViewEsc(nmb) + '</span></td>' +
        '  <td title="' + astViewEsc(loc) + '"><span class="tl-readonly-text">' + astViewEsc(loc) + '</span></td>' +
        '  <td class="text-center">' + dk + '</td>' +
        '  <td title="' + astViewEsc(batch) + '"><span class="tl-readonly-text">' + astViewEsc(batch) + '</span></td>' +
        '  <td class="text-center">' + astViewEsc(r.unit) + '</td>' +
        '  <td class="text-end"><span class="tl-readonly-number">' + astViewDec(r.qty, 2) + '</span></td>' +
        '  <td class="text-end"><span class="tl-readonly-number">' + astViewDec(r.valqty, 2) + '</span></td>' +
        '  <td class="text-end"><span class="tl-readonly-number">' + astViewDec(astViewNum(r.qty) * astViewNum(r.valqty), 2) + '</span></td>' +
        '  <td title="' + astViewEsc(desc) + '"><span class="tl-readonly-text">' + astViewEsc(desc) + '</span></td>' +
        '</tr>';
}

function astViewRender() {
    if (!astViewExists()) { return; }

    astViewBody().empty();

    $.each(astViewVisibleRows(), function (i, r) {
        astViewBody().append(astViewRow(r));
    });

    astViewSortIndicator();
    astViewEmptyState();
    astViewTotals();
}

function astViewLoad() {
    $.ajax({
        url: HOST_URL + 'persediaan/trans/list_trx_ajustment_stock_dtl_grid',
        type: 'GET',
        dataType: 'json',
        data: { docno: astViewDocno() }
    }).done(function (res) {
        astViewState.rows = (res && res.items) ? res.items : [];
        astViewRender();
    }).fail(function () {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal memuat data detail' });
        }
    });
}

$(function () {
    if (!astViewExists()) { return; }

    $('#tlGridSearch')
        .off('input.astview')
        .on('input.astview', function () {
            astViewState.search = $(this).val();
            astViewRender();
        });

    astViewTable()
        .find('thead th.tl-sortable')
        .off('click.astview')
        .on('click.astview', function () {
            var key = $(this).data('key');

            if (!key) { return; }

            if (astViewState.sort.key === key) {
                astViewState.sort.dir = (astViewState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                astViewState.sort.key = key;
                astViewState.sort.dir = 'asc';
            }

            astViewRender();
        });

    astViewLoad();
});

