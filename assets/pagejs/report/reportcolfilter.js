/* =========================================================
   FILTER HEADER EXCEL-STYLE (DISTINCT + CHECKBOX)
   Komponen reusable untuk tabel preview laporan.

   Pemakaian (di view laporan):
     new ReportColFilter({
         table:     '#tblPreviewKS',                  // tabel preview
         hidden:    '#bbColFilters',                  // input hidden name=colfilters
         endpoint:  '.../filterOptionsLaporanKartuStock',
         extraData: function () {                     // filter halaman (non-kolom)
             return {
                 tglrange:   $('#lapTglRange').val() || '',
                 cabang:     $('#lapCabang').val() || ''
             };
         }
     });

   Syarat pada <th> yang bisa difilter:
     data-cf="nama_kolom"     -> key filter (harus ada di whitelist server)
     data-cf-label="Label"    -> judul popup (opsional)
     data-cf-num="1"          -> opsional, nilai ditampilkan sebagai angka

   Catatan: report.js memanggil bbColFilterResetAll() saat Reset,
   fungsi tersebut di-bind otomatis oleh komponen ini.
   ========================================================= */
(function ($) {
    'use strict';

    var MAX_OPTIONS = 500;   // server juga membatasi maksimal 500 nilai
    var STYLE_ID    = 'report-colfilter-style';

    var CSS = ''
        + 'table thead th.cf-col{position:relative;padding-right:26px;}'
        + '.cf-btn{position:absolute;right:4px;top:50%;transform:translateY(-50%);'
        + 'background:rgba(255,255,255,0.18);border:none;color:#fff;border-radius:4px;'
        + 'padding:2px 4px;font-size:11px;line-height:1;cursor:pointer;display:inline-flex;'
        + 'align-items:center;gap:2px;}'
        + '.cf-btn:hover{background:rgba(255,255,255,0.35);}'
        + '.cf-btn.active{background:#f59e0b;color:#fff;box-shadow:0 0 0 1px #b45309 inset;}'
        + '.cf-count{font-size:10px;font-weight:700;}'
        + '.cf-pop{position:absolute;z-index:20000;width:285px;background:#fff;'
        + 'border:1px solid #cbd5e1;border-radius:8px;box-shadow:0 10px 30px rgba(15,23,42,0.25);'
        + 'font-size:12px;overflow:hidden;text-align:left;}'
        + '.cf-head{display:flex;justify-content:space-between;align-items:center;'
        + 'padding:8px 10px;background:#1f2937;color:#fff;font-weight:600;}'
        + '.cf-x{background:none;border:none;color:#fff;font-size:16px;line-height:1;cursor:pointer;}'
        + '.cf-search-wrap{padding:8px 10px 4px;}'
        + '.cf-search{width:100%;padding:4px 6px;border:1px solid #cbd5e1;border-radius:4px;font-size:12px;}'
        + '.cf-tools{display:flex;gap:8px;align-items:center;padding:2px 10px 6px;flex-wrap:wrap;}'
        + '.cf-tools a{color:#2563eb;cursor:pointer;font-size:11px;text-decoration:none;}'
        + '.cf-tools a:hover{text-decoration:underline;}'
        + '.cf-selected{margin-left:auto;color:#64748b;font-size:11px;}'
        + '.cf-list{max-height:230px;overflow-y:auto;border-top:1px solid #e2e8f0;'
        + 'border-bottom:1px solid #e2e8f0;padding:4px 0;}'
        + '.cf-item{display:flex;align-items:center;gap:6px;padding:3px 10px;margin:0;'
        + 'cursor:pointer;font-weight:normal;}'
        + '.cf-item:hover{background:#f1f5f9;}'
        + '.cf-item input{margin:0;}'
        + '.cf-item span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}'
        + '.cf-note{padding:4px 10px;color:#b45309;font-size:11px;}'
        + '.cf-empty{padding:10px;text-align:center;color:#94a3b8;}'
        + '.cf-foot{display:flex;gap:6px;padding:8px 10px;align-items:center;}'
        + '.cf-foot .btn{padding:3px 8px;font-size:11px;}'
        + '.cf-foot .cf-reset{margin-right:auto;color:#dc2626;background:none;border:none;'
        + 'padding:0;font-size:11px;cursor:pointer;}';

    function injectStyle() {
        if (document.getElementById(STYLE_ID)) return;
        var el = document.createElement('style');
        el.id = STYLE_ID;
        el.type = 'text/css';
        el.appendChild(document.createTextNode(CSS));
        (document.head || document.getElementsByTagName('head')[0]).appendChild(el);
    }

    function ReportColFilter(opts) {
        this.opts = $.extend({
            table:     '',
            hidden:    '#bbColFilters',
            endpoint:  '',
            keys:      null,      // mode otomatis: array key per <th> (null = kolom tanpa filter)
            extraData: function () { return {}; },
            canReload: function () { return !!($('#lapTglRange').val() || ''); },
            onApply:   null
        }, opts || {});

        this.filters = {};
        this.cache   = {};
        this.numCols = {};
        this.$pop    = null;

        this.init();
    }

    var P = ReportColFilter.prototype;


    /* ---------------- state ---------------- */

    P.save = function () {
        $(this.opts.hidden).val($.isEmptyObject(this.filters) ? '' : JSON.stringify(this.filters));
    };

    P.syncFromInput = function () {
        this.filters = {};
        try {
            var raw = $(this.opts.hidden).val();
            var obj = raw ? JSON.parse(raw) : {};
            if (obj && typeof obj === 'object' && !Array.isArray(obj)) this.filters = obj;
        } catch (e) {
            this.filters = {};
        }
    };

    P.refreshButtons = function () {
        var self = this;
        $(self.opts.table + ' thead th[data-cf]').each(function () {
            var $th  = $(this);
            var vals = self.filters[$th.attr('data-cf')] || [];
            var $btn = $th.find('.cf-btn');
            if (vals.length > 0) {
                $btn.addClass('active').find('.cf-count').text(vals.length);
            } else {
                $btn.removeClass('active').find('.cf-count').text('');
            }
        });
    };

    P.close = function () {
        if (this.$pop) {
            this.$pop.remove();
            this.$pop = null;
        }
        $(document).off('mousedown.reportcf keydown.reportcf');
    };

    P.resetAll = function () {
        this.filters = {};
        this.cache   = {};
        $(this.opts.hidden).val('');
        this.close();
        this.refreshButtons();
    };

    P.displayValue = function (col, val) {
        var v = (val === null || val === undefined) ? '' : String(val);
        if (this.numCols[col]) {
            var n = parseFloat(v);
            if (!isNaN(n) && typeof fmtNum === 'function') return fmtNum(n);
        }
        return v === '' ? '(kosong)' : v;
    };

    /* ---------------- init ---------------- */

    P.init = function () {
        var self = this;

        injectStyle();
        self.syncFromInput();

        /* Mode otomatis: pasang key filter pada <th> berdasarkan urutan kolom.
           (dipakai laporan yang tidak menulis data-cf langsung di view) */
        if ($.isArray(self.opts.keys) && self.opts.keys.length) {
            $(self.opts.table + ' thead tr:first th').each(function (i) {
                var key = self.opts.keys[i];
                if (!key) return;
                var $th = $(this);
                if (!$th.attr('data-cf')) {
                    $th.attr('data-cf', String(key));
                    $th.attr('data-cf-label', $.trim($th.text()));
                }
            });
        }

        /* Pastikan input hidden tersedia (dipakai preview & cetak Excel) */
        if (!$(self.opts.hidden).length) {
            var $hidden = $('<input type="hidden" id="bbColFilters" name="colfilters" value="">');
            var $form   = $('#formLaporanParam');
            if ($form.length) $form.append($hidden);
            else $(self.opts.table).closest('.card').append($hidden);
        }

        $(self.opts.table + ' thead th[data-cf]').each(function () {
            var $th = $(this);
            var col = String($th.attr('data-cf') || '');
            if (!col) return;

            self.numCols[col] = String($th.attr('data-cf-num') || '') === '1';

            if ($th.find('.cf-btn').length) return;   // sudah pernah dipasang

            $th.addClass('cf-col');
            var $btn = $('<button type="button" class="cf-btn"></button>')
                .attr('title', 'Filter ' + ($th.attr('data-cf-label') || $.trim($th.text())))
                .html('<i class="fa fa-filter"></i><span class="cf-count"></span>');
            $th.append($btn);
            $btn.on('click', function (e) {
                e.stopPropagation();
                self.open($th);
            });
        });

        self.refreshButtons();

        // dipakai lintas laporan: report.js memanggil bbColFilterResetAll()
        window.bbColFilterResetAll = function () { self.resetAll(); };
    };


    /* ---------------- popup ---------------- */

    P.open = function ($th) {
        var self    = this;
        var col     = String($th.attr('data-cf') || '');
        var label   = $th.attr('data-cf-label') || $.trim($th.text());
        var current = (self.filters[col] || []).slice();

        self.close();

        var $pop  = $('<div class="cf-pop"></div>');
        var $head = $('<div class="cf-head"></div>');
        $head.append($('<span></span>').text('Filter: ' + label));
        var $x = $('<button type="button" class="cf-x">&times;</button>');
        $head.append($x);
        $pop.append($head);

        var $search = $('<input type="text" class="cf-search" placeholder="Cari isi kolom...">');
        $pop.append($('<div class="cf-search-wrap"></div>').append($search));

        var $tools = $('<div class="cf-tools"></div>');
        var $all   = $('<a href="javascript:void(0)">Pilih semua</a>');
        var $none  = $('<a href="javascript:void(0)">Kosongkan</a>');
        var $sel   = $('<span class="cf-selected">0 dipilih</span>');
        $tools.append($all).append($none).append($sel);
        $pop.append($tools);

        var $list = $('<div class="cf-list"><div class="cf-empty">Memuat pilihan...</div></div>');
        $pop.append($list);

        var $foot   = $('<div class="cf-foot"></div>');
        var $reset  = $('<button type="button" class="cf-reset">Hapus filter</button>');
        var $cancel = $('<button type="button" class="btn btn-default">Batal</button>');
        var $apply  = $('<button type="button" class="btn btn-primary">Terapkan</button>');
        $foot.append($reset).append($cancel).append($apply);
        $pop.append($foot);

        $('body').append($pop);
        self.$pop = $pop;

        var rect    = $th[0].getBoundingClientRect();
        var left    = rect.left + window.pageXOffset;
        var maxLeft = window.pageXOffset + window.innerWidth - 295;
        if (left > maxLeft) left = Math.max(window.pageXOffset + 8, maxLeft);
        $pop.css({ left: left + 'px', top: (rect.bottom + window.pageYOffset + 4) + 'px' });

        function updateCount() {
            $sel.text($list.find('input[type=checkbox]:checked').length + ' dipilih');
        }

        function renderOptions(options, truncated) {
            $list.empty();
            if (!options || options.length === 0) {
                $list.html('<div class="cf-empty">Tidak ada pilihan.</div>');
                return;
            }
            $.each(options, function (i, val) {
                var raw = (val === null || val === undefined) ? '' : String(val);
                var txt = self.displayValue(col, raw);
                var $item = $('<label class="cf-item"></label>');
                var $cb = $('<input type="checkbox">').val(raw)
                    .prop('checked', current.indexOf(raw) !== -1);
                $item.append($cb).append($('<span></span>').text(txt).attr('title', txt));
                $list.append($item);
            });
            if (truncated) {
                $list.append($('<div class="cf-note"></div>')
                    .text('Ditampilkan maksimal ' + MAX_OPTIONS + ' nilai. Gunakan pencarian untuk mempersempit.'));
            }
            updateCount();
        }

        function applyFilter(values) {
            if (values && values.length) self.filters[col] = values;
            else delete self.filters[col];

            self.cache = {};
            self.save();
            self.refreshButtons();
            self.close();

            if (typeof self.opts.onApply === 'function') {
                self.opts.onApply();
            } else if (self.opts.canReload() && typeof tarikData === 'function') {
                tarikData(1);
            }

        }

        $search.on('input', function () {
            var q = $.trim($(this).val()).toLowerCase();
            $list.find('.cf-item').each(function () {
                $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
            });
        });
        $list.on('change', 'input[type=checkbox]', updateCount);
        $all.on('click', function () {
            $list.find('.cf-item:visible input[type=checkbox]').prop('checked', true);
            updateCount();
        });
        $none.on('click', function () {
            $list.find('.cf-item:visible input[type=checkbox]').prop('checked', false);
            updateCount();
        });
        $apply.on('click', function () {
            var vals = [];
            $list.find('input[type=checkbox]:checked').each(function () { vals.push($(this).val()); });
            applyFilter(vals);
        });
        $reset.on('click', function () { applyFilter([]); });
        $cancel.on('click', function () { self.close(); });
        $x.on('click', function () { self.close(); });

        $(document).on('mousedown.reportcf', function (e) {
            if ($(e.target).closest('.cf-pop, .cf-btn').length === 0) self.close();
        });
        $(document).on('keydown.reportcf', function (e) {
            if (e.key === 'Escape') self.close();
        });

        var extra = {};
        try {
            extra = self.opts.extraData() || {};
        } catch (err) {
            extra = {};
        }

        var cacheKey = JSON.stringify({ col: col, params: extra, filters: self.filters });

        if (self.cache[cacheKey]) {
            renderOptions(self.cache[cacheKey].options, !!self.cache[cacheKey].truncated);
            return;
        }

        $.ajax({
            url: self.opts.endpoint,
            type: 'POST',
            dataType: 'json',
            data: $.extend({}, extra, {
                column:     col,
                colfilters: $(self.opts.hidden).val() || ''
            }),
            success: function (res) {
                if (!res || res.status !== 'ok') {
                    $list.html('<div class="cf-empty">Gagal memuat pilihan.</div>');
                    return;
                }
                if (!self.$pop || self.$pop[0] !== $pop[0]) return;   // popup sudah ditutup

                var options = res.options || [];
                var trunc   = !!res.truncated;
                self.cache[cacheKey] = { options: options, truncated: trunc };
                renderOptions(options, trunc);
            },
            error: function () {
                $list.html('<div class="cf-empty">Gagal memuat pilihan.</div>');
            }
        });
    };

    window.ReportColFilter = ReportColFilter;
})(jQuery);
