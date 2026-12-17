/* =========================================================
   LAPORAN LOG TRANSAKSI (menu I.H.I.1)
   Halaman : report/logtrans/historylog
   ========================================================= */
(function ($) {
    'use strict';

    var LOG = { page: 1, perpage: 25, total: 0, totalPage: 0, loaded: false };
    var COLSPAN = 12;

    /* ---------------- whitelist IP ---------------- */

    var WHITELIST_IPS = Object.create(null);

    function normalizeIpKey(ip) {
        var key = String(ip || '').trim().toLowerCase();
        if (key.indexOf('::ffff:') === 0) key = key.substring(7);
        return key;
    }

    function setWhitelistIps(list) {
        WHITELIST_IPS = Object.create(null);
        (list || []).forEach(function (item) {
            var ip  = (item && typeof item === 'object') ? item.ip : item;
            var key = normalizeIpKey(ip);
            if (key !== '') WHITELIST_IPS[key] = true;
        });
    }

    function isWhitelistedIp(ip) {
        var key = normalizeIpKey(ip);
        return key !== '' && WHITELIST_IPS[key] === true;
    }

    setWhitelistIps(window.LOG_WHITELIST_IPS || []);

    /* ---------------- helper ---------------- */

    function esc(v) {
        if (v === null || v === undefined) return '';
        return String(v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function fmtInt(n) {
        n = parseInt(n, 10) || 0;
        return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function dash(v) {
        if (v === null || v === undefined || String(v).trim() === '') {
            return '<span class="lg-muted">-</span>';
        }
        return esc(v);
    }

    function emptyRow(msg) {
        return '<tr><td colspan="' + COLSPAN + '" class="text-center text-muted">' + esc(msg) + '</td></tr>';
    }

    /* ---------------- deteksi IP lokal / luar ---------------- */

    function isPrivateIp(ip) {
        ip = String(ip || '').trim();
        if (ip === '') return false;

        /* IPv4-mapped IPv6, contoh ::ffff:10.0.0.7 */
        var v4 = ip.replace(/^::ffff:/i, '');

        if (/^\d{1,3}(\.\d{1,3}){3}$/.test(v4)) {
            var p = v4.split('.');
            var a = parseInt(p[0], 10);
            var b = parseInt(p[1], 10);

            if (a === 0)   return true;                        /* 0.0.0.0/8      */
            if (a === 10)  return true;                        /* 10.0.0.0/8     */
            if (a === 127) return true;                        /* loopback       */
            if (a === 169 && b === 254) return true;           /* link-local     */
            if (a === 172 && b >= 16 && b <= 31) return true;  /* 172.16.0.0/12  */
            if (a === 192 && b === 168) return true;           /* 192.168.0.0/16 */
            return false;
        }

        var low = ip.toLowerCase();
        if (low === '::1' || low === '::') return true;        /* loopback IPv6  */
        if (/^f[cd][0-9a-f]{2}:/.test(low)) return true;       /* fc00::/7 (ULA) */
        if (/^fe[89ab][0-9a-f]:/.test(low)) return true;       /* fe80::/10      */

        return false;
    }

    function ipIsExternal(ip) {
        ip = String(ip || '').trim();
        return ip !== '' && !isPrivateIp(ip) && !isWhitelistedIp(ip);
    }

    function ipCell(ip) {
        ip = String(ip || '').trim();
        if (ip === '') return '<span class="lg-muted">-</span>';
        if (isWhitelistedIp(ip) && !isPrivateIp(ip)) {
            return '<span class="lg-ip lg-ip--whitelisted" title="IP diizinkan (whitelist)">'
                + '<i class="fa fa-shield"></i> ' + esc(ip) + '</span>';
        }
        if (ipIsExternal(ip)) {
            return '<span class="lg-ip lg-ip--external" title="Akses dari jaringan luar (IP publik)">'
                + '<i class="fa fa-globe"></i> ' + esc(ip) + '</span>';
        }
        return '<span class="lg-ip lg-ip--local" title="Akses dari jaringan internal">' + esc(ip) + '</span>';
    }

    function actionClass(a) {
        a = String(a || '').toUpperCase();
        if (a.indexOf('LOGIN') === 0) return 'lg-badge--login';
        if (a.indexOf('LOGOUT') === 0) return 'lg-badge--logout';
        if (a.indexOf('DELETE') === 0 || a.indexOf('VOID') === 0 || a.indexOf('HAPUS') === 0) return 'lg-badge--danger';
        if (a.indexOf('INSERT') === 0 || a.indexOf('CREATE') === 0 || a.indexOf('TAMBAH') === 0) return 'lg-badge--success';
        if (a.indexOf('UPDATE') === 0 || a.indexOf('EDIT') === 0 || a.indexOf('UBAH') === 0) return 'lg-badge--warn';
        if (a.indexOf('PRINT') === 0 || a.indexOf('CETAK') === 0 || a.indexOf('EXPORT') === 0 || a.indexOf('DOWNLOAD') === 0) return 'lg-badge--info';
        return 'lg-badge--neutral';
    }

    /* =========================================================
       KOLOM MEDIA
       Hanya informasi perangkat & sistem operasi.
       URL tidak ditampilkan (tetap tersimpan pada snapshot JSON).
       ========================================================= */

    function mediaCell(r) {
        var parts = [];
        if (r.device_label) parts.push(r.device_label);
        if (r.os_label)     parts.push(r.os_label);

        if (!parts.length) return '<span class="lg-muted">-</span>';

        var text = parts.join(' \u00b7 ');

        return '<span class="lg-media-device" title="' + esc(text) + '">' + esc(text) + '</span>';
    }

    function actionBadge(action) {
        if (!action) return '<span class="lg-muted">-</span>';
        return '<span class="lg-badge ' + actionClass(action) + '">' + esc(action) + '</span>';
    }

    function moduleBadge(modul) {
        if (!modul) return '<span class="lg-muted">-</span>';
        return '<span class="lg-chip">' + esc(modul) + '</span>';
    }

    function userCell(r) {
        var name = r.username || r.inputby;
        if (!name) return '<span class="lg-muted">-</span>';
        var html = '<span class="lg-user">' + esc(name) + '</span>';
        if (r.username && r.inputby && r.username !== r.inputby) {
            html += ' <span class="lg-userid">(' + esc(r.inputby) + ')</span>';
        }
        return html;
    }

    function jsonButton(r) {
        if (Number(r.json_valid) !== 1) return '<span class="lg-muted">-</span>';
        return '<button type="button" class="lg-detail-btn" data-id="' + esc(r.id_serial) + '">'
            + '<i class="fa fa-eye"></i> Detail</button>';
    }

    function collect() {
        return {
            tglrange:   $('#lapTglRange').val() || '',
            modul:      $('#lapModul').val() || '',
            aksi:       $('#lapAksi').val() || '',
            user:       $('#lapUser').val() || '',
            keyword:    $('#lapKeyword').val() || '',
            colfilters: $('#bbColFilters').val() || ''
        };
    }

    /* ---------------- render ---------------- */

    function renderRows(rows) {
        var $body = $('#tblPreviewLOGBody');
        if (!rows || !rows.length) {
            $body.html(emptyRow('Tidak ada data pada filter ini.'));
            return;
        }

        var html = '';
        for (var i = 0; i < rows.length; i++) {
            var r   = rows[i];
            var no  = (LOG.page - 1) * LOG.perpage + i + 1;
            var dev = [];
            if (r.browser_label) dev.push(r.browser_label);
            if (r.os_label)      dev.push(r.os_label);
            if (r.device_label)  dev.push(r.device_label);
            if (r.screen)        dev.push(r.screen);

            var external = ipIsExternal(r.ip);

            var devTxt = dev.length ? dev.join(' \u00b7 ') : '';

            html += '<tr' + (external ? ' class="lg-row-external"' : '') + '>'
                + '<td class="text-center lg-muted">' + no + '</td>'
                + '<td class="lg-nowrap"><span class="lg-date">' + esc(r.tanggal) + '</span>'
                + ' <span class="lg-time">' + esc(r.jam) + '</span></td>'
                + '<td class="lg-docno">' + dash(r.docno) + '</td>'
                + '<td>' + moduleBadge(r.modul) + '</td>'
                + '<td class="lg-menu" title="' + esc(r.menu) + '">' + dash(r.menu) + '</td>'
                + '<td>' + actionBadge(r.action) + '</td>'
                + '<td>' + userCell(r) + '</td>'
                + '<td class="lg-nowrap">' + ipCell(r.ip) + '</td>'
                + '<td class="lg-device"' + (devTxt ? ' title="' + esc(devTxt) + '"' : '') + '>'
                + (devTxt ? esc(devTxt) : '<span class="lg-muted">-</span>') + '</td>'
                + '<td class="lg-media">' + mediaCell(r) + '</td>'
                + '<td class="lg-nowrap">' + dash(r.app_label) + '</td>'
                + '<td class="text-center">' + jsonButton(r) + '</td>'
                + '</tr>';
        }
        $body.html(html);
    }

    function renderPager(page, totalPage) {
        var $p = $('#pagerPP').empty();
        if (totalPage <= 1) return;

        function item(label, target, active, disabled) {
            return '<li class="page-item' + (active ? ' active' : '') + (disabled ? ' disabled' : '') + '">'
                + '<a class="page-link" href="javascript:void(0)" data-page="' + target + '">' + label + '</a></li>';
        }

        var html  = item('&laquo;', page - 1, false, page <= 1);
        var start = Math.max(1, page - 3);
        var end   = Math.min(totalPage, start + 6);
        start = Math.max(1, end - 6);
        for (var p = start; p <= end; p++) {
            html += item(p, p, p === page, false);
        }
        html += item('&raquo;', page + 1, false, page >= totalPage);
        $p.html(html);
    }

    /* ---------------- load ---------------- */

    function loadData(page) {
        if (typeof page !== 'number' || page < 1) page = 1;
        LOG.page    = page;
        LOG.perpage = parseInt($('#perpageSelect').val(), 10) || 25;

        var payload = collect();
        payload.page    = LOG.page;
        payload.perpage = LOG.perpage;

        $('#btnTarikData').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memuat...');

        $.ajax({
            url: HOST_URL + 'report/logtrans/previewHistoryLog',
            type: 'POST',
            dataType: 'json',
            data: payload,
            success: function (res) {
                if (!res || res.status !== 'ok') {
                    $('#tblPreviewLOGBody').html(emptyRow('Gagal memuat data.'));
                    $('#previewWrapper').show();
                    return;
                }

                LOG.total     = parseInt(res.total, 10) || 0;
                LOG.totalPage = parseInt(res.totalPage, 10) || 1;

                renderRows(res.rows || []);
                renderPager(res.page, res.totalPage);

                $('#previewInfo').text(
                    'Periode ' + res.periode + ' \u00b7 ' + fmtInt(res.total) + ' baris \u00b7 Halaman '
                    + res.page + ' dari ' + res.totalPage
                );
                $('#previewWrapper').show();
                $('#btnCetakExcel').prop('disabled', LOG.total <= 0);
                LOG.loaded = LOG.total > 0;
            },
            error: function (xhr) {
                $('#tblPreviewLOGBody').html(emptyRow('Terjadi kesalahan saat memuat data.'));
                $('#previewWrapper').show();
                if (window.console) console.error(xhr && xhr.responseText);
            },
            complete: function () {
                $('#btnTarikData').prop('disabled', false).html('<i class="fa fa-search"></i> Tarik Data');
            }
        });
    }

    window.tarikData = function (page) { loadData(page); };

    /* ---------------- detail JSON ---------------- */

    function fieldRow(label, value) {
        if (value === null || value === undefined || String(value) === '') return '';
        return '<div class="lg-field"><div class="lg-field-label">' + esc(label) + '</div>'
            + '<div class="lg-field-value">' + esc(value) + '</div></div>';
    }

    function fieldRowHtml(label, html) {
        if (!html) return '';
        return '<div class="lg-field"><div class="lg-field-label">' + esc(label) + '</div>'
            + '<div class="lg-field-value">' + html + '</div></div>';
    }

    /* Label ramah untuk atribut klien tambahan (diisi halaman login) */
    var FIELD_LABEL = {
        viewport:             'Ukuran Viewport',
        pixel_ratio:          'Rasio Piksel (DPR)',
        color_depth:          'Kedalaman Warna',
        hardware_concurrency: 'Jumlah CPU Logis',
        device_memory:        'RAM Perangkat (GB)',
        touch_support:        'Dukungan Layar Sentuh',
        cookies_enabled:      'Cookie Browser Aktif',
        mobile_device:        'Perangkat Mobile',

        /* payload aktivitas transaksi (mis. Permintaan Pembelian / PP) */
        mode:          'Mode / Jenis Aktivitas',
        docno:         'No. Dokumen',
        docdate:       'Tanggal Dokumen',
        cabang:        'Cabang / Job',
        pemohon:       'Pemohon',
        estpakai:      'Estimasi Pakai',
        keterangan:    'Keterangan',
        status_lama:   'Status Sebelum',
        status_baru:   'Status Sesudah',
        jumlah_item:   'Jumlah Item',
        total_qty:     'Total Qty',
        items:         'Rincian Item',
        ids:           'ID Baris (idurut)',
        jumlah:        'Jumlah Baris',
        deleted_data:  'Data Terhapus',
        idbarang:      'Kode Barang',
        nmbarang:      'Nama Barang',
        batch:         'Batch',
        capexno:       'No. Capex',
        unit:          'Satuan',
        qty:           'Qty',
        description:   'Keterangan Item',

        /* payload transaksi pembelian lainnya (Void PP/PO, UMB, LPB, Retur) */
        idurut:        'No. Urut',
        docnopo:       'No. PO',
        docnolpb:      'No. LPB',
        docnopp:       'No. PP',
        status:        'Status',
        kdsupplier:    'Kode Supplier',
        nmsupplier:    'Nama Supplier',
        currcode:      'Mata Uang',
        kurs:          'Kurs',
        dpp:           'DPP',
        jumlahpajak:   'Jumlah Pajak',
        total:         'Total',
        idtax:         'Kode Pajak',
        nosj:          'No. Surat Jalan',
        nofaktur:      'No. Faktur',
        complain:      'Keluhan',
        dk:            'D/K',
        prkarap:       'Perkiraan',
        paymenttype:   'Tipe Pembayaran',
        polokal:       'PO Lokal / Import',
        harga:         'Harga',
        nilai:         'Nilai',
        descriptionpo: 'Keterangan PO',
        descriptionpp: 'Keterangan PP',

        /* payload transaksi keuangan & accounting (JUP, UMT, Kas/Bank) */
        tipe_um:        'Tipe Uang Muka',
        prkkas:         'Perkiraan Kas/Bank',
        prkum:          'Perkiraan Uang Muka',
        nmprkkas:       'Nama Perkiraan Kas/Bank',
        np:             'No. Pajak / NP',
        kdcustomer:     'Kode Customer',
        nmcustomer:     'Nama Customer',
        alamatcustomer: 'Alamat Customer',
        alamatsupplier: 'Alamat Supplier',
        jthtempo:       'Jatuh Tempo',
        nobukti:        'No. Bukti',
        idcoa:          'Kode Perkiraan',
        nmcoa:          'Nama Perkiraan',
        remarks:        'Keterangan Baris',
        nilaiakhir:     'Nilai Akhir',
        nilai_ref:      'Nilai Referensi',
        jurnalref:      'Referensi Jurnal',
        balance:        'Balance',
        total_debit:    'Total Debit',
        total_kredit:   'Total Kredit',
        inserted:       'Jumlah Ditambahkan',
        skipped:        'Jumlah Dilewati',

        /* payload transaksi persediaan (Transfer, Adjustment, PMK, PNM) */
        doctype:            'Jenis Dokumen',
        docref:             'No. Referensi',
        docnotmp:           'No. Dokumen Asal (Revisi)',
        cabang_sent:        'Cabang Pengirim',
        idlocation_from:    'Gudang Asal',
        idlocation_to:      'Gudang Tujuan',
        idlocation_transit: 'Gudang Transit',
        idlocation:         'Gudang',
        currency:           'Mata Uang',
        isinclusive:        'Termasuk Pajak',
        idcostcenter:       'Kode Cost Center',
        nmcostcenter:       'Nama Cost Center',
        unit_default:       'Satuan Default',
        conversion_factor:  'Faktor Konversi',
        qty_base:           'Qty Satuan Default',
        lotno:              'No. Lot',
        val:                'Nilai Satuan',
        valqty:             'Nilai Qty',
        valsum:             'Total Nilai',
        total_nilai:        'Total Nilai',
        printby:            'Dicetak Oleh',
        printdate:          'Tanggal Cetak',
        menu_import:        'Menu Import',

        /* payload transaksi produksi (Standart Cost s/d BPNM) */
        event:          'Aktivitas',
        source:         'Sumber Data',
        docno_asal:     'No. Dokumen Asal',
        jumlah_import:  'Jumlah Baris Import',
        target_status:  'Status Tujuan',
        woeno:          'No. WOE',
        wono:           'No. WO',
        bomno:          'No. BOM',
        bom_ids:        'Daftar BOM',
        desc_bom:       'Keterangan BOM',
        idbarang_jadi:  'Kode Barang Jadi',
        nmbarang_jadi:  'Nama Barang Jadi',
        idbarang_bom:   'Kode Barang BOM',
        nmbarang_bom:   'Nama Barang BOM',
        buildfor:       'Build For',
        buildunit:      'Satuan Build For',
        minimumqty:     'Minimum Qty',
        batchno:        'No. Batch',
        bagian:         'Bagian',
        tabno:          'No. Tab',
        nmlocation:     'Nama Lokasi',
        doctype_detail: 'Jenis Detail',
        standartcost:   'Standart Cost',
        actualcost:     'Actual Cost',
        lastcost:       'Last Cost',
        newcost:        'New Cost',
        totalcost:      'Total Cost',
        idbagian:       'Kode Bagian',
        nmbagian:       'Nama Bagian',
        spec:           'Spesifikasi',
        issub:          'Sub Item',
        ttlmaterial:    'Total Material',
        ttlcost:        'Total Cost BOM',
        ttlwip:         'Total WIP',
        ttlprice:       'Total Harga',
        buildfor_lama:  'Build For Sebelum',
        buildfor_baru:  'Build For Sesudah'
    };

    function dataLabel(k) {
        if (FIELD_LABEL[k]) return FIELD_LABEL[k];
        return String(k).replace(/_/g, ' ').toUpperCase();
    }

    /* Nilai bertipe objek/array diubah menjadi baris "KEY: value" agar
       tidak menampilkan isi JSON mentah pada modal detail. */
    function plainLines(v) {
        if (v === null || v === undefined) return '';
        if (typeof v !== 'object') return String(v);

        if (Object.prototype.toString.call(v) === '[object Array]') {
            return v.map(function (item, idx) {
                return (idx + 1) + '. ' + plainLines(item);
            }).join('\n');
        }

        return Object.keys(v).map(function (k) {
            return dataLabel(k) + ': ' + plainLines(v[k]);
        }).join('\n');
    }

    /* Render atribut aktivitas (kode modul/menu/aksi) + payload data CRUD */
    function renderActivity(act, payload) {
        var html = '';
        act = act || {};

        html += fieldRow('Kode Modul', act.modul_code);
        html += fieldRow('Kode Menu', act.menu_code);
        html += fieldRow('Kode Aksi', act.action_code);

        var data = payload || {};
        Object.keys(data).forEach(function (k) {
            var v = data[k];
            if (v !== null && typeof v === 'object') {
                html += fieldRow(dataLabel(k), plainLines(v));
            } else {
                html += fieldRow(dataLabel(k), v);
            }
        });

        return html;
    }

    /* ---------------- helper tampilan informasi klien ---------------- */

    function joinParts(arr) {
        var out = [];
        (arr || []).forEach(function (v) {
            if (v === null || v === undefined) return;
            var s = $.trim(String(v));
            if (s !== '') out.push(s);
        });
        return out.join(' ');
    }

    /* Baris tambahan untuk key yang belum ditangani khusus, sehingga
       atribut baru dari collector tetap ikut tampil. */
    function extraRows(obj, handled) {
        var html = '';
        if (!obj || typeof obj !== 'object') return html;
        Object.keys(obj).forEach(function (k) {
            if (handled.indexOf(k) !== -1) return;
            var v = obj[k];
            if (v === null || v === undefined) return;
            if (typeof v === 'string' && $.trim(v) === '') return;
            if (Object.prototype.toString.call(v) === '[object Array]' && v.length === 0) return;
            if (typeof v === 'object') html += fieldRow(dataLabel(k), plainLines(v));
            else html += fieldRow(dataLabel(k), v);
        });
        return html;
    }

    /* Satu blok informasi: judul + grid label/nilai */
    function sectionBlock(title, icon, rows) {
        if (!rows) return '';
        return '<div class="lg-sec">'
            + '<div class="lg-sec-title"><i class="fa ' + icon + '"></i> ' + esc(title) + '</div>'
            + '<div class="lg-field-grid">' + rows + '</div>'
            + '</div>';
    }

    function openDetail(id) {
        if (!id) return;

        $('#logDetailModal').modal('show');
        $('#logDetailTitle').text('Detail Log');
        $('#logDetailSub').text('');
        $('#logDetailMeta').html('<div class="lg-detail-loading"><i class="fa fa-spinner fa-spin"></i> Memuat detail...</div>');
        $('#logDetailClient').html('');
        $('#logDetailData').html('');

        $.ajax({
            url: HOST_URL + 'report/logtrans/detailHistoryLog',
            type: 'POST',
            dataType: 'json',
            data: { id_serial: id },
            success: function (res) {
                if (!res || res.status !== 'ok') {
                    $('#logDetailMeta').html('<div class="lg-detail-loading">Detail tidak dapat dimuat.</div>');
                    return;
                }

                var d = res.data || {};
                var j = res.json || {};

                var c   = j.client || {};
                var rq  = j.request || {};
                var env = j.environment || {};
                var app = j.application || {};
                var br  = c.browser || {};
                var os  = c.os || {};
                var dv  = c.device || {};
                var scr = env.screen || {};

                var browserTxt = joinParts([br.name, br.version]);
                var osTxt      = joinParts([os.name, os.version]);
                var devTxt     = joinParts([dv.type, dv.manufacturer, dv.model]);

                $('#logDetailTitle').text('Detail Log' + (d.docno ? ' - ' + d.docno : ''));

                var sub = [];
                if (d.waktu) sub.push(d.waktu);
                var akses = [browserTxt, osTxt].filter(function (x) { return x; }).join(' / ');
                if (akses) sub.push(akses);
                if (devTxt) sub.push(devTxt);
                if (c.ip || d.ip) sub.push(c.ip || d.ip);
                $('#logDetailSub').text(sub.join(' \u00b7 '));

                /* --- identitas log --- */
                var ident = '';
                ident += fieldRow('Waktu', d.waktu);
                ident += fieldRow('Docno', d.docno);
                ident += fieldRow('Modul', d.modul);
                ident += fieldRow('Menu', d.menu);
                ident += fieldRow('Aksi', d.action);
                ident += fieldRow('User', d.username || d.inputby);
                ident += fieldRow('Input By', d.inputby);
                ident += fieldRowHtml('IP Akses (Log)', d.ip ? ipCell(d.ip) : '');
                ident += fieldRowHtml('IP Client (Perangkat)', c.ip ? ipCell(c.ip) : '');
                ident += fieldRow('Unique ID', d.uniqueid);

                $('#logDetailMeta').html(ident || '<div class="lg-detail-loading">Tidak ada atribut tambahan.</div>');

                /* --- informasi klien: perangkat, browser, IP, lingkungan --- */
                var cli = '';
                cli += fieldRow('Browser', browserTxt);
                cli += fieldRow('Engine Browser', br.engine);
                cli += fieldRow('Sistem Operasi', osTxt);
                cli += fieldRow('Tipe Perangkat', dv.type);
                cli += fieldRow('Manufaktur', dv.manufacturer);
                cli += fieldRow('Model Perangkat', dv.model);
                cli += fieldRow('Platform', c.platform);
                cli += fieldRow('Bahasa', env.language);
                cli += fieldRow('Timezone', env.timezone);
                if (scr.width || scr.height) {
                    cli += fieldRow('Resolusi Layar', (parseInt(scr.width, 10) || 0) + ' x ' + (parseInt(scr.height, 10) || 0));
                }
                cli += fieldRow('User Agent', c.user_agent);
                cli += extraRows(br, ['name', 'version', 'engine']);
                cli += extraRows(os, ['name', 'version']);
                cli += extraRows(dv, ['type', 'manufacturer', 'model']);
                cli += extraRows(scr, ['width', 'height']);
                cli += extraRows(env, ['language', 'timezone', 'screen']);
                cli += extraRows(c, ['ip', 'user_agent', 'browser', 'os', 'device', 'platform']);

                /* --- request HTTP --- */
                var req = '';
                req += fieldRow('Metode HTTP', rq.method);
                req += fieldRow('Protokol', rq.protocol);
                req += fieldRow('URL Akses', rq.url);
                req += fieldRow('Referer', rq.referer);
                req += extraRows(rq, ['method', 'protocol', 'url', 'referer']);

                /* --- aplikasi --- */
                var appv = '';
                appv += fieldRow('Nama Aplikasi', app.name);
                appv += fieldRow('Versi Aplikasi', app.version);
                appv += extraRows(app, ['name', 'version']);

                var blocks = '';
                blocks += sectionBlock('Perangkat & Browser', 'fa-laptop', cli);
                blocks += sectionBlock('Akses HTTP (Request)', 'fa-exchange', req);
                blocks += sectionBlock('Aplikasi', 'fa-window-maximize', appv);

                $('#logDetailClient').html(blocks || '<div class="lg-detail-loading">Informasi klien tidak tersedia pada log ini.</div>');

                var dataHtml = renderActivity(j.activity, j.data);
                $('#logDetailData').html(dataHtml
                    ? '<div class="lg-field-grid">' + dataHtml + '</div>'
                    : '<div class="lg-detail-loading">Tidak ada payload data aktivitas pada log ini.</div>');
            },
            error: function () {
                $('#logDetailMeta').html('<div class="lg-detail-loading">Terjadi kesalahan saat memuat detail.</div>');
                $('#logDetailClient').html('');
            }
        });
    }

    /* ---------------- whitelist IP (modal) ---------------- */

    function wlAlert(type, message) {
        if (!message) {
            $('#wlIpAlert').empty();
            return;
        }
        var cls = type === 'success' ? 'alert-success' : (type === 'danger' ? 'alert-danger' : 'alert-info');
        $('#wlIpAlert').html(
            '<div class="alert ' + cls + ' py-2 mb-2" style="font-size:12px;">' + esc(message) + '</div>'
        );
    }

    function renderWhitelistRows(rows) {
        rows = rows || [];
        $('#wlIpCount').text(rows.length + ' IP');

        if (!rows.length) {
            $('#wlIpBody').html('<tr><td colspan="3" class="text-center text-muted">Belum ada data.</td></tr>');
            return;
        }

        var html = '';
        rows.forEach(function (r) {
            var ip   = r && r.ip ? String(r.ip) : '';
            var desc = r && r.description ? String(r.description) : '';

            html += '<tr>'
                + '<td class="lg-ip lg-ip--local">' + esc(ip) + '</td>'
                + '<td>' + (desc !== '' ? esc(desc) : '<span class="lg-muted">-</span>') + '</td>'
                + '<td class="text-center">'
                + '<button type="button" class="btn btn-sm btn-danger lg-wl-del" data-ip="' + esc(ip) + '" title="Hapus">'
                + '<i class="fa fa-trash"></i></button>'
                + '</td></tr>';
        });

        $('#wlIpBody').html(html);
    }

    function whitelistErrorMessage(xhr) {
        if (xhr && xhr.responseJSON && xhr.responseJSON.message) return xhr.responseJSON.message;
        return 'Terjadi kesalahan saat menghubungi server.';
    }

    function applyWhitelistRows(rows) {
        setWhitelistIps(rows || []);
        renderWhitelistRows(rows || []);
        if (LOG.loaded && LOG.total > 0) loadData(LOG.page);
    }

    function loadWhitelistIp() {
        $('#wlIpBody').html('<tr><td colspan="3" class="text-center text-muted">Memuat...</td></tr>');

        $.ajax({
            url: HOST_URL + 'report/logtrans/listWhitelistIp',
            type: 'POST',
            dataType: 'json'
        }).done(function (res) {
            if (!res || res.status !== 'ok') {
                renderWhitelistRows([]);
                wlAlert('danger', (res && res.message) || 'Whitelist IP tidak dapat dimuat.');
                return;
            }
            wlAlert('', '');
            setWhitelistIps(res.rows || []);
            renderWhitelistRows(res.rows || []);
        }).fail(function (xhr) {
            renderWhitelistRows([]);
            wlAlert('danger', whitelistErrorMessage(xhr));
        });
    }

    function submitWhitelistIp(e) {
        if (e) e.preventDefault();

        var ip = $.trim($('#wlIp').val());
        if (ip === '') {
            wlAlert('danger', 'IP wajib diisi.');
            return;
        }

        var $btn = $('#btnSaveWhitelistIp');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

        $.ajax({
            url: HOST_URL + 'report/logtrans/saveWhitelistIp',
            type: 'POST',
            dataType: 'json',
            data: {
                ip: ip,
                description: $.trim($('#wlDescription').val())
            }
        }).done(function (res) {
            if (!res || res.status !== 'ok') {
                wlAlert('danger', (res && res.message) || 'Gagal menyimpan whitelist IP.');
                return;
            }
            $('#wlIp, #wlDescription').val('');
            wlAlert('success', res.message || 'Whitelist IP disimpan.');
            applyWhitelistRows(res.rows || []);
        }).fail(function (xhr) {
            wlAlert('danger', whitelistErrorMessage(xhr));
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
        });
    }

    function deleteWhitelistIp(ip) {
        ip = $.trim(String(ip || ''));
        if (ip === '') return;

        function run() {
            $.ajax({
                url: HOST_URL + 'report/logtrans/deleteWhitelistIp',
                type: 'POST',
                dataType: 'json',
                data: { ip: ip }
            }).done(function (res) {
                if (!res || res.status !== 'ok') {
                    wlAlert('danger', (res && res.message) || 'Gagal menghapus whitelist IP.');
                    return;
                }
                wlAlert('success', res.message || 'IP dihapus dari whitelist.');
                applyWhitelistRows(res.rows || []);
            }).fail(function (xhr) {
                wlAlert('danger', whitelistErrorMessage(xhr));
            });
        }

        if (window.Swal) {
            Swal.fire({
                title: 'Hapus Whitelist IP',
                text: 'Hapus ' + ip + ' dari whitelist?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545'
            }).then(function (r) { if (r.isConfirmed) run(); });
        } else if (window.confirm('Hapus ' + ip + ' dari whitelist?')) {
            run();
        }
    }

    /* ---------------- reset / cetak / perpage ---------------- */

    function info(msg) {
        if (window.Swal) Swal.fire('Informasi', msg, 'info');
        else window.alert(msg);
    }

    function resetLaporanParam() {
        var $form = $('#formLaporanParam');
        if ($form.length) $form[0].reset();

        $('#lapTglRange').val($('#lapTglRange').data('default') || '');
        $('#lapKeyword').val('');
        $('#lapModul, #lapAksi, #lapUser').val(null).trigger('change');

        if (window.LOGColFilter && typeof window.LOGColFilter.resetAll === 'function') {
            window.LOGColFilter.resetAll();
        }
        $('#bbColFilters').val('');

        LOG = { page: 1, perpage: 25, total: 0, totalPage: 0, loaded: false };

        $('#perpageSelect').val('25');
        $('#previewWrapper').hide();
        $('#tblPreviewLOGBody').html(emptyRow('Belum ada data.'));
        $('#pagerPP').empty();
        $('#previewInfo').text('-');
        $('#btnCetakExcel').prop('disabled', true);
    }

    function submitLaporan() {
        if (LOG.total <= 0) { info('Tarik data terlebih dahulu sebelum mencetak Excel.'); return; }

        function go() { $('#formLaporanParam').submit(); }

        if (window.Swal) {
            Swal.fire({
                title: 'Cetak Excel',
                text: 'Download laporan sesuai filter yang aktif?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Download',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#059669'
            }).then(function (r) { if (r.isConfirmed) go(); });
        } else if (window.confirm('Download laporan sesuai filter yang aktif?')) {
            go();
        }
    }

    function changePerpage() {
        LOG.perpage = parseInt($('#perpageSelect').val(), 10) || 25;
        if (LOG.total > 0) loadData(1);
    }

    /* ---------------- init ---------------- */

    $(function () {
        /* daterangepicker */
        var def   = String($('#lapTglRange').data('default') || '');
        var parts = def.split(' - ');
        var drp   = {
            autoUpdateInput: false,
            locale: { cancelLabel: 'Clear', applyLabel: 'Terapkan', format: 'DD-MM-YYYY' }
        };
        if (window.moment && parts.length === 2 && parts[0] !== '') {
            drp.startDate = moment(parts[0], 'DD-MM-YYYY');
            drp.endDate   = moment(parts[1], 'DD-MM-YYYY');
        }

        $('#lapTglRange').daterangepicker(drp);
        $('#lapTglRange').on('apply.daterangepicker', function (ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY') + ' - ' + picker.endDate.format('DD-MM-YYYY'));
        });
        $('#lapTglRange').on('cancel.daterangepicker', function () {
            $(this).val('');
        });

        /* select2 */
        if ($.fn.select2) {
            $('#lapModul, #lapAksi, #lapUser').select2({
                placeholder: 'Semua',
                allowClear: true,
                width: '100%',
                dropdownParent: $(document.body)
            });
        }

        /* tombol & navigasi */
        $('#btnTarikData').off('click').on('click', function () { loadData(1); });
        $('#btnCetakExcel').off('click').on('click', submitLaporan);
        $('#perpageSelect').off('change').on('change', changePerpage);

        $('#pagerPP').off('click', '.page-link').on('click', '.page-link', function () {
            var p = parseInt($(this).data('page'), 10);
            if (!isNaN(p) && p >= 1 && p <= LOG.totalPage && p !== LOG.page) loadData(p);
        });

        $('#tblPreviewLOGBody').off('click', '.lg-detail-btn').on('click', '.lg-detail-btn', function () {
            openDetail($(this).data('id'));
        });

        /* whitelist IP */
        $('#btnWhitelistIp').off('click').on('click', function () {
            wlAlert('', '');
            loadWhitelistIp();
            $('#whitelistIpModal').modal('show');
        });

        $('#formWhitelistIp').off('submit').on('submit', submitWhitelistIp);

        $('#wlIpBody').off('click', '.lg-wl-del').on('click', '.lg-wl-del', function () {
            deleteWhitelistIp($(this).data('ip'));
        });

        $('#whitelistIpModal').off('hidden.bs.modal.logtransWl').on('hidden.bs.modal.logtransWl', function () {
            $('#formWhitelistIp')[0].reset();
            wlAlert('', '');
        });

        $('#lapKeyword').off('keypress').on('keypress', function (e) {
            if (e.which === 13) { e.preventDefault(); loadData(1); }
        });

        /* filter kolom ala Excel */
        if (window.ReportColFilter) {
            window.LOGColFilter = new ReportColFilter({
                table:     '#tblPreviewLOG',
                hidden:    '#bbColFilters',
                endpoint:  HOST_URL + 'report/logtrans/filterOptionsLaporanHistoryLog',
                extraData: collect,
                onApply:   function () { loadData(1); }
            });
        }
    });

    /* expose untuk komponen / tombol inline */
    window.submitLaporan     = submitLaporan;
    window.changePerpage     = changePerpage;
    window.resetLaporanParam = resetLaporanParam;
    window.logOpenDetail     = openDetail;

})(jQuery);

