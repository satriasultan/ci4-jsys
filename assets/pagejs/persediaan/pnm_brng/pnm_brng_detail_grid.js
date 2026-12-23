/* =========================================================================
 * PNM BARANG — GRID DETAIL READ-ONLY (HALAMAN VIEW)
 * Tampilan disamakan dengan halaman Add (theme pnm_brng_theme.css).
 * Data: window.PNM_DTL_ROWS (dari controller detail_pnm_brng_mst).
 * Tanpa kolom aksi, tanpa tombol, tanpa shortcut.
 * ========================================================================= */

var pnmViewState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' }
};

function pnmViewTable()  { return $('#pnmGrid'); }
function pnmViewBody()   { return $('#pnmGridBody'); }
function pnmViewExists() { return pnmViewBody().length > 0; }

function pnmViewEsc(v) {
    return $('<div>').text(v == null ? '' : String(v)).html();
}

function pnmViewNum(v) {
    var n = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}

function pnmViewDec(v, dec) {
    dec = (dec == null) ? 2 : dec;

    return pnmViewNum(v).toLocaleString('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: dec
    });
}

/* Harga / Nilai: tampilkan pecahan apa adanya (maks 4 desimal, sesuai kolom
   numeric(18,4)). Nilai seperti 0.0001 tidak boleh dibulatkan menjadi 0. */
function pnmViewDecView(v) {
    var n = pnmViewNum(v);
    var rapi2 = Math.abs(n - Math.round(n * 100) / 100) < 0.0000001;
    var dec = rapi2 ? 2 : 4;

    return n.toLocaleString('en-US', {
        minimumFractionDigits: dec,
        maximumFractionDigits: dec
    });
}

function pnmViewLoc(r) {
    var nm = $.trim(r.nmlocation || '');
    return nm !== '' ? nm : $.trim(r.idlocation || '');
}

function pnmViewVisibleRows() {
    var rows = (pnmViewState.rows || []).slice();
    var term = $.trim(String(pnmViewState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.idbarang, r.nmbarang, r.idlocation, r.nmlocation, r.batch, r.unit, r.description]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = pnmViewState.sort.key;

    if (key) {
        var dir = (pnmViewState.sort.dir === 'desc') ? -1 : 1;
        var numeric = ['qty', 'val', 'valsum'];

        rows.sort(function (a, b) {
            if (numeric.indexOf(key) !== -1) {
                return (pnmViewNum(a[key]) - pnmViewNum(b[key])) * dir;
            }

            var get = function (r) {
                if (key === 'idlocation') { return pnmViewLoc(r); }
                return r[key];
            };

            var av = $.trim(String(get(a) == null ? '' : get(a))).toUpperCase();
            var bv = $.trim(String(get(b) == null ? '' : get(b))).toUpperCase();

            if (av === bv) { return 0; }
            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function pnmViewSortIndicator() {
    pnmViewTable().find('thead th.pnm-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('pnm-sort-asc pnm-sort-desc');

        if ($th.data('key') === pnmViewState.sort.key) {
            $th.addClass(pnmViewState.sort.dir === 'asc' ? 'pnm-sort-asc' : 'pnm-sort-desc');
        }
    });
}

function pnmViewTotals() {
    var qty = 0;
    var val = 0;

    $.each(pnmViewState.rows || [], function (i, r) {
        qty += pnmViewNum(r.qty);
        val += pnmViewNum(r.valsum != null ? r.valsum : (pnmViewNum(r.qty) * pnmViewNum(r.val)));
    });

    $('#totalQty').text(pnmViewDec(qty, 2));
    $('#totalNilai').text(pnmViewDecView(val));
}

function pnmViewEmptyState() {
    pnmViewBody().find('tr.pnm-empty-row').remove();

    if (pnmViewBody().find('tr').length > 0) { return; }

    var pesan = (pnmViewState.rows || []).length > 0
        ? '<i class="fa fa-search"></i> Tidak ada data yang cocok dengan pencarian "' + pnmViewEsc($.trim(pnmViewState.search)) + '".'
        : '<i class="fa fa-inbox"></i> Tidak ada detail barang untuk dokumen ini.';

    pnmViewBody().append('<tr class="pnm-empty-row"><td colspan="9" tabindex="0">' + pesan + '</td></tr>');
}

function pnmViewRow(r) {
    var desc = $.trim(r.description || '');

    return '' +
        '<tr>' +
        '  <td title="' + pnmViewEsc(pnmViewLoc(r)) + '"><span class="pnm-readonly-text">' + pnmViewEsc(pnmViewLoc(r)) + '</span></td>' +
        '  <td title="' + pnmViewEsc(r.idbarang) + '">' + pnmViewEsc(r.idbarang) + '</td>' +
        '  <td title="' + pnmViewEsc(r.nmbarang) + '"><span class="pnm-readonly-text">' + pnmViewEsc(r.nmbarang) + '</span></td>' +
        '  <td title="' + pnmViewEsc(r.batch) + '">' + pnmViewEsc(r.batch) + '</td>' +
        '  <td class="text-center">' + pnmViewEsc(r.unit) + '</td>' +
        '  <td class="text-end"><span class="pnm-readonly-number">' + pnmViewDec(r.qty, 2) + '</span></td>' +
        '  <td class="text-end"><span class="pnm-readonly-number">' + pnmViewDecView(r.val) + '</span></td>' +
        '  <td class="text-end"><span class="pnm-readonly-number">' + pnmViewDecView(r.valsum) + '</span></td>' +
        '  <td title="' + pnmViewEsc(desc) + '"><span class="pnm-readonly-text">' + pnmViewEsc(desc) + '</span></td>' +
        '</tr>';
}

function pnmViewRender() {
    if (!pnmViewExists()) { return; }

    pnmViewBody().empty();

    $.each(pnmViewVisibleRows(), function (i, r) {
        pnmViewBody().append(pnmViewRow(r));
    });

    pnmViewSortIndicator();
    pnmViewEmptyState();
    pnmViewTotals();
}

$(function () {
    if (!pnmViewExists()) { return; }

    pnmViewState.rows = Array.isArray(window.PNM_DTL_ROWS) ? window.PNM_DTL_ROWS : [];

    $('#pnmGridSearch')
        .off('input.pnmview')
        .on('input.pnmview', function () {
            pnmViewState.search = $(this).val();
            pnmViewRender();
        });

    pnmViewTable()
        .find('thead th.pnm-sortable')
        .off('click.pnmview')
        .on('click.pnmview', function () {
            var key = $(this).data('key');

            if (!key) { return; }

            if (pnmViewState.sort.key === key) {
                pnmViewState.sort.dir = (pnmViewState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                pnmViewState.sort.key = key;
                pnmViewState.sort.dir = 'asc';
            }

            pnmViewRender();
        });

    pnmViewRender();
});

