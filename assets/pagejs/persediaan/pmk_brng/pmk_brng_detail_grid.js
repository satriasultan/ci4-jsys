/* =========================================================================
 * PMK BARANG — GRID DETAIL READ-ONLY (HALAMAN VIEW)
 * Tampilan disamakan dengan halaman Add (theme pmk_brng_theme.css).
 * Data: window.PMK_DTL_ROWS (dari controller detail_pmk_brng_mst).
 * Tanpa kolom aksi, tanpa tombol, tanpa shortcut.
 * Kolom Harga, Nilai (pmk-col-money) dan Stok Tersedia (pmk-col-stock)
 * disembunyikan lewat blok <style> halaman detail agar tampilannya
 * sama dengan halaman input Pemakaian Barang. Nilai kolom tetap dirender
 * (dipakai untuk grand total Qty & Nilai pada tfoot).
 * ========================================================================= */

var pmkViewState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' }
};

function pmkViewTable()  { return $('#pmkGrid'); }
function pmkViewBody()   { return $('#pmkGridBody'); }
function pmkViewExists() { return pmkViewBody().length > 0; }

function pmkViewEsc(v) {
    return $('<div>').text(v == null ? '' : String(v)).html();
}

function pmkViewNum(v) {
    var n = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}

function pmkViewDec(v, dec) {
    dec = (dec == null) ? 2 : dec;

    return pmkViewNum(v).toLocaleString('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: dec
    });
}

function pmkViewLoc(r) {
    var nm = $.trim(r.nmlocation || '');
    return nm !== '' ? nm : $.trim(r.idlocation || '');
}

function pmkViewVisibleRows() {
    var rows = (pmkViewState.rows || []).slice();
    var term = $.trim(String(pmkViewState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.idbarang, r.nmbarang, r.idlocation, r.nmlocation, r.batch, r.unit, r.description]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = pmkViewState.sort.key;

    if (key) {
        var dir = (pmkViewState.sort.dir === 'desc') ? -1 : 1;
        var numeric = ['qty', 'val', 'valsum', 'qtystock'];

        rows.sort(function (a, b) {
            if (numeric.indexOf(key) !== -1) {
                return (pmkViewNum(a[key]) - pmkViewNum(b[key])) * dir;
            }

            var get = function (r) {
                /* Kolom Gudang ditampilkan sebagai kode (sama dengan halaman
                   input), jadi urutan mengikuti kode gudang. */
                if (key === 'idlocation') { return $.trim(r.idlocation || '') || pmkViewLoc(r); }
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

function pmkViewSortIndicator() {
    pmkViewTable().find('thead th.pmk-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('pmk-sort-asc pmk-sort-desc');

        if ($th.data('key') === pmkViewState.sort.key) {
            $th.addClass(pmkViewState.sort.dir === 'asc' ? 'pmk-sort-asc' : 'pmk-sort-desc');
        }
    });
}

function pmkViewTotals() {
    var qty = 0;
    var val = 0;

    $.each(pmkViewState.rows || [], function (i, r) {
        qty += pmkViewNum(r.qty);
        val += pmkViewNum(r.valsum != null ? r.valsum : (pmkViewNum(r.qty) * pmkViewNum(r.val)));
    });

    $('#totalQty').text(pmkViewDec(qty, 2));
    $('#totalNilai').text(pmkViewDec(val, 2));
}

function pmkViewEmptyState() {
    pmkViewBody().find('tr.pmk-empty-row').remove();

    if (pmkViewBody().find('tr').length > 0) { return; }

    var pesan = (pmkViewState.rows || []).length > 0
        ? '<i class="fa fa-search"></i> Tidak ada data yang cocok dengan pencarian "' + pmkViewEsc($.trim(pmkViewState.search)) + '".'
        : '<i class="fa fa-inbox"></i> Tidak ada detail barang untuk dokumen ini.';

    pmkViewBody().append('<tr class="pmk-empty-row"><td colspan="10" tabindex="0">' + pesan + '</td></tr>');
}

function pmkViewRow(r) {
    var desc = $.trim(r.description || '');
    var locCode = $.trim(r.idlocation || '');
    var locName = $.trim(r.nmlocation || '');
    var locTitle = locCode !== '' && locName !== '' ? locCode + ' - ' + locName : pmkViewLoc(r);

    return '' +
        '<tr>' +
        '  <td class="pmk-cell-loc" title="' + pmkViewEsc(locTitle) + '"><span class="pmk-readonly-text pmk-loc-code">' + pmkViewEsc(locCode) + '</span></td>' +
        '  <td class="pmk-cell-idbarang" title="' + pmkViewEsc(r.idbarang) + '"><span class="pmk-readonly-text pmk-idbarang">' + pmkViewEsc(r.idbarang) + '</span></td>' +
        '  <td title="' + pmkViewEsc(r.nmbarang) + '"><span class="pmk-readonly-text pmk-name-text">' + pmkViewEsc(r.nmbarang) + '</span></td>' +
        '  <td title="' + pmkViewEsc(r.batch) + '">' + pmkViewEsc(r.batch) + '</td>' +
        '  <td class="text-center">' + pmkViewEsc(r.unit) + '</td>' +
        '  <td class="text-end"><span class="pmk-readonly-number">' + pmkViewDec(r.qty, 2) + '</span></td>' +
        '  <td class="text-end pmk-col-money"><span class="pmk-readonly-number">' + pmkViewDec(r.val, 2) + '</span></td>' +
        '  <td class="text-end pmk-col-money"><span class="pmk-readonly-number">' + pmkViewDec(r.valsum, 2) + '</span></td>' +
        '  <td class="text-end pmk-col-stock"><span class="pmk-readonly-number pmk-stock-text">' + pmkViewDec(r.qtystock, 2) + '</span></td>' +
        '  <td class="pmk-cell-desc" title="' + pmkViewEsc(desc) + '"><span class="pmk-readonly-text pmk-desc-text">' + pmkViewEsc(desc) + '</span></td>' +
        '</tr>';
}

function pmkViewRender() {
    if (!pmkViewExists()) { return; }

    pmkViewBody().empty();

    $.each(pmkViewVisibleRows(), function (i, r) {
        pmkViewBody().append(pmkViewRow(r));
    });

    pmkViewSortIndicator();
    pmkViewEmptyState();
    pmkViewTotals();
}

$(function () {
    if (!pmkViewExists()) { return; }

    pmkViewState.rows = Array.isArray(window.PMK_DTL_ROWS) ? window.PMK_DTL_ROWS : [];

    $('#pmkGridSearch')
        .off('input.pmkview')
        .on('input.pmkview', function () {
            pmkViewState.search = $(this).val();
            pmkViewRender();
        });

    pmkViewTable()
        .find('thead th.pmk-sortable')
        .off('click.pmkview')
        .on('click.pmkview', function () {
            var key = $(this).data('key');

            if (!key) { return; }

            if (pmkViewState.sort.key === key) {
                pmkViewState.sort.dir = (pmkViewState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                pmkViewState.sort.key = key;
                pmkViewState.sort.dir = 'asc';
            }

            pmkViewRender();
        });

    pmkViewRender();
});

