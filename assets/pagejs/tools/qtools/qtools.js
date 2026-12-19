/*
 * QTools - mini pgAdmin 4 (JSYS ERP)
 * Front-end workbench: explorer, editor, output, history.
 * Tidak menyimpan kredensial / SQL pada localStorage.
 */
(function ($) {
    'use strict';

    var cfg = window.QTOOLS_CONFIG || null;

    if (!cfg) {
        return;
    }

    var state = {
        columns: [],
        rows: [],
        page: 1,
        pageSize: 100,
        hasMore: false,
        lastSql: '',
        history: [],
        pendingSql: null
    };

    var editor = null;

    function escapeHtml(value) {
        return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
    }

    function escapeAttr(value) {
        return escapeHtml(value).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function timeLabel() {
        var now = new Date();
        var pad = function (n) { return (n < 10 ? '0' : '') + n; };

        return pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
    }

    function fileStamp() {
        var now = new Date();
        var pad = function (n) { return (n < 10 ? '0' : '') + n; };

        return now.getFullYear()
            + pad(now.getMonth() + 1)
            + pad(now.getDate())
            + '-'
            + pad(now.getHours())
            + pad(now.getMinutes())
            + pad(now.getSeconds());
    }

    function formatMs(value) {
        var number = parseFloat(value || 0);

        return (isNaN(number) ? 0 : number).toFixed(2) + ' ms';
    }

    function setStatus(text, type) {
        var css = type || 'success';
        $('#qt-status-text').html('<i class="fa fa-circle text-' + css + '"></i> ' + escapeHtml(text));
    }

    function setConnectionStatus(online, label) {
        $('#qt-status-dot').toggleClass('offline', !online);
        $('#qt-status-label').toggleClass('offline', !online).text(label || (online ? 'Connected' : 'Offline'));
    }

    function setBusy(busy) {
        $('#qt-loading').toggleClass('qt-visible', !!busy);
        $('#qt-execute, #qt-explain, #qt-format').prop('disabled', !!busy);

        if (busy) {
            setStatus('Mengeksekusi query...', 'warning');
        }
    }

    function notify(type, title, message, detail) {
        var icons = {
            success: 'fa-check-circle',
            danger: 'fa-times-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        var html = '<div class="qt-notice qt-notice-' + type + '">'
            + '<div class="qt-notice-icon"><i class="fa ' + (icons[type] || icons.info) + '"></i></div>'
            + '<div class="qt-notice-body">'
            + '<div class="qt-notice-title">' + escapeHtml(title) + '</div>'
            + (message ? '<div>' + escapeHtml(message) + '</div>' : '')
            + (detail ? '<div class="qt-notice-detail">' + escapeHtml(detail) + '</div>' : '')
            + '<div class="qt-notice-meta">' + timeLabel() + '</div>'
            + '</div></div>';

        $('#qt-notifications .qt-log-empty').remove();
        $('#qt-notifications').prepend(html);
        $('#qt-notifications-badge').text($('#qt-notifications .qt-notice').length);
    }

    function logMessage(text, type) {
        var css = type === 'danger' ? 'style="color:#ff9a8e;"' : (type === 'warning' ? 'style="color:#f1c40f;"' : '');

        $('#qt-messages .qt-log-empty').remove();
        $('#qt-messages').append(
            '<div class="qt-log-line" ' + css + '>'
            + '<span class="qt-log-time">' + timeLabel() + '</span>'
            + escapeHtml(text)
            + '</div>'
        );
        $('#qt-messages').scrollTop($('#qt-messages')[0].scrollHeight);
        $('#qt-messages-badge').text($('#qt-messages .qt-log-line').length);
    }

    function showModalById(id) {
        var element = document.getElementById(id);

        if (!element) {
            return;
        }

        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(element).show();
        } else if (window.jQuery && $(element).modal) {
            $(element).modal('show');
        }
    }

    function hideModalById(id) {
        var element = document.getElementById(id);

        if (!element) {
            return;
        }

        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(element).hide();
        } else if (window.jQuery && $(element).modal) {
            $(element).modal('hide');
        }
    }

    function showTab(selector) {
        var element = document.querySelector('.qtools-tabs a[href="' + selector + '"]');

        if (!element) {
            return;
        }

        if (window.bootstrap && window.bootstrap.Tab) {
            window.bootstrap.Tab.getOrCreateInstance(element).show();
            return;
        }

        var $link = $(element);

        if ($link.tab) {
            $link.tab('show');
        }
    }

    function handleSessionLost(res) {
        var redirect = (res && res.redirect) ? res.redirect : cfg.urls.login;

        setConnectionStatus(false, 'Session berakhir');
        window.alert((res && res.message) ? res.message : 'Session ERP / database berakhir. Silakan login ulang.');
        window.location.href = redirect;
    }

    function api(options) {
        var settings = $.extend({}, options);

        settings.dataType = 'json';
        settings.headers = $.extend({}, settings.headers || {}, {
            'X-QTools-Token': cfg.token,
            'X-Requested-With': 'XMLHttpRequest'
        });
        settings.cache = false;

        return $.ajax(settings);
    }

    function initEditor() {
        var element = document.getElementById('qtools-sql');

        if (!element) {
            return;
        }

        if (window.CodeMirror) {
            editor = window.CodeMirror.fromTextArea(element, {
                mode: 'text/x-pgsql',
                theme: 'material-darker',
                lineNumbers: true,
                matchBrackets: true,
                autoCloseBrackets: true,
                styleActiveLine: true,
                indentUnit: 2,
                tabSize: 2,
                lineWrapping: true,
                extraKeys: {
                    'Ctrl-Enter': function () { executeCurrent(); },
                    'Cmd-Enter': function () { executeCurrent(); }
                }
            });

            editor.setSize(null, 250);
        } else {
            $(element).on('keydown', function (event) {
                if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
                    event.preventDefault();
                    executeCurrent();
                }
            });
        }
    }

    function getSql() {
        if (editor) {
            var selection = editor.getSelection();

            return (selection && $.trim(selection) !== '') ? selection : editor.getValue();
        }

        return $('#qtools-sql').val() || '';
    }

    function setSql(sql) {
        if (editor) {
            editor.setValue(sql || '');
            editor.focus();
        } else {
            $('#qtools-sql').val(sql || '').focus();
        }
    }

    function executeCurrent() {
        var sql = $.trim(getSql());

        if (sql === '') {
            notify('warning', 'SQL kosong', 'Tulis query terlebih dahulu.');
            return;
        }

        executeSql(sql, {});
    }

    function executeSql(sql, options) {
        options = options || {};

        var payload = {
            sql: sql,
            timeout: $('#qt-timeout').val() || cfg.defaultTimeout,
            _qtoken: cfg.token
        };

        if (options.confirmed) {
            payload.confirmed = '1';
        }

        state.lastSql = sql;
        setBusy(true);

        api({
            url: cfg.urls.execute,
            type: 'POST',
            data: payload
        }).done(function (res) {
            if (res && res.requires_confirmation) {
                openConfirm(sql, res.reason);
                return;
            }

            if (res && res.status) {
                renderResult(res);
            } else {
                renderError(res || { message: 'Terjadi kesalahan saat mengeksekusi query.' });
            }
        }).fail(function (xhr) {
            var res = xhr.responseJSON || null;

            if (xhr.status === 401) {
                handleSessionLost(res);
                return;
            }

            if (xhr.status === 409 && res && res.requires_confirmation) {
                openConfirm(sql, res.reason);
                return;
            }

            if (xhr.status === 419) {
                notify('danger', 'Token keamanan', 'Token keamanan tidak valid. Halaman akan dimuat ulang.');
                window.setTimeout(function () { window.location.reload(); }, 1200);
                return;
            }

            renderError(res || { message: 'Gagal mengeksekusi query (HTTP ' + xhr.status + ').' });
        }).always(function () {
            setBusy(false);
        });
    }

    function openConfirm(sql, reason) {
        state.pendingSql = sql;
        $('#qt-confirm-reason').text(reason || 'Statement ini berpotensi destruktif.');
        $('#qt-confirm-sql').text(sql);
        showModalById('qt-confirm-modal');
    }

    function applyInfo(info) {
        if (!info) {
            return;
        }

        $('#qt-header-db').text(info.database || '');
        $('#qt-header-user').text(info.username || '');
        $('#qt-header-version')
            .text(info.version_short || info.version || '')
            .closest('.qtools-conn-item')
            .attr('title', info.version || '');
        $('#qt-header-host').text((info.host || info.configured_host || '') + ':' + (info.port || info.configured_port || ''));
        setConnectionStatus(true, 'Connected');
    }

    function checkStatus() {
        api({
            url: cfg.urls.status,
            type: 'GET'
        }).done(function (res) {
            if (res && res.status && res.info) {
                applyInfo(res.info);
            }
        }).fail(function (xhr) {
            if (xhr.status === 401) {
                handleSessionLost(xhr.responseJSON || null);
            }
        });
    }

    function renderResult(res) {
        state.columns = res.columns || [];
        state.rows = res.rows || [];
        state.page = 1;
        state.hasMore = !!res.has_more;
        state.lastSql = state.lastSql || '';

        var count = state.rows.length;

        $('#qt-data-badge').text(count);
        logMessage(res.message || ('Query selesai dalam ' + formatMs(res.exec_ms) + '.'));

        if (state.columns.length > 0) {
            renderTable();
            $('#qt-data-empty').hide();
            $('#qt-table-wrap').show();
            $('#qt-table-footer').show();

            var summary = count + ' row';
            if (state.hasMore) {
                summary += ' (dibatasi ' + (cfg.rowLimit || 1000) + ' row, masih ada data lain)';
            }
            summary += ' - ' + formatMs(res.exec_ms) + ' - ' + (res.statement_type || '');

            $('#qt-data-summary').text(summary);
            $('#qt-copy, #qt-export-csv, #qt-export-excel').prop('disabled', count === 0);
            showTab('#qt-tab-data');
        } else {
            $('#qt-table-wrap').hide();
            $('#qt-table-footer').hide();
            $('#qt-data-empty').show().html(
                '<i class="fa fa-check-circle" style="color:#8fcfa9;"></i>'
                + '<p>' + escapeHtml(res.message || 'Statement berhasil dieksekusi.') + '</p>'
                + '<small>' + escapeHtml(formatMs(res.exec_ms)) + '</small>'
            );
            $('#qt-data-summary').text((res.statement_type || 'Statement') + ' selesai - ' + formatMs(res.exec_ms));
            $('#qt-copy, #qt-export-csv, #qt-export-excel').prop('disabled', true);
            showTab('#qt-tab-messages');
        }

        if (res.notices && res.notices.length) {
            $.each(res.notices, function (index, notice) {
                notify('warning', 'PostgreSQL Notice', notice);
                logMessage('NOTICE: ' + notice, 'warning');
            });
        }

        notify('success', 'Query berhasil', res.message || '');
        setConnectionStatus(true, 'Connected');
        setStatus(res.message || 'Query berhasil.', 'success');
    }

    function renderError(res) {
        var error = (res && res.error) ? res.error : {};
        var message = (res && res.message) || error.message || 'Terjadi kesalahan pada query.';
        var details = [];

        if (error.code) {
            details.push('SQLSTATE: ' + error.code);
        }
        if (error.detail) {
            details.push('Detail: ' + error.detail);
        }
        if (error.hint) {
            details.push('Hint: ' + error.hint);
        }
        if (error.position) {
            details.push('Position: ' + error.position);
        }
        if (error.context) {
            details.push('Context: ' + error.context);
        }

        logMessage('ERROR: ' + message, 'danger');

        $.each(details, function (index, line) {
            logMessage(line, 'danger');
        });

        notify('danger', 'PostgreSQL Error', message, details.join('\n'));
        $('#qt-data-summary').text('Query terakhir gagal: ' + message);
        showTab('#qt-tab-messages');
        setStatus('Error: ' + message, 'danger');

        if (error.code === 'CONNECTION') {
            setConnectionStatus(false, 'Offline');
        }
    }

    function formatCell(value) {
        if (value === null || value === undefined) {
            return '<span class="qt-null">NULL</span>';
        }

        var text = (typeof value === 'object') ? JSON.stringify(value) : String(value);
        var display = text.length > 300 ? text.substring(0, 300) + '...' : text;
        var title = text.length > 2000 ? text.substring(0, 2000) : text;

        return '<span title="' + escapeAttr(title) + '">' + escapeHtml(display) + '</span>';
    }

    function renderTable() {
        var total = state.rows.length;
        var pages = Math.max(1, Math.ceil(total / state.pageSize));

        if (state.page > pages) {
            state.page = pages;
        }

        var start = (state.page - 1) * state.pageSize;
        var pageRows = state.rows.slice(start, start + state.pageSize);
        var header = '<tr><th class="qt-row-number">#</th>';

        $.each(state.columns, function (index, column) {
            header += '<th>' + escapeHtml(column) + '</th>';
        });
        header += '</tr>';

        $('#qt-result-table thead').html(header);

        var body = '';

        if (pageRows.length === 0) {
            body = '<tr><td colspan="' + (state.columns.length + 1) + '" class="text-center text-muted">0 row</td></tr>';
        } else {
            $.each(pageRows, function (rowIndex, row) {
                body += '<tr><td class="qt-row-number">' + (start + rowIndex + 1) + '</td>';

                for (var i = 0; i < state.columns.length; i++) {
                    body += '<td>' + formatCell(row[i]) + '</td>';
                }

                body += '</tr>';
            });
        }

        $('#qt-result-table tbody').html(body);
        buildPager(pages);

        var from = total === 0 ? 0 : (start + 1);
        var to = Math.min(start + state.pageSize, total);
        var info = 'Menampilkan ' + from + '-' + to + ' dari ' + total + ' row';

        if (state.hasMore) {
            info += ' (hasil dibatasi ' + (cfg.rowLimit || 1000) + ' row)';
        }

        $('#qt-page-info').text(info);
    }

    function buildPager(pages) {
        var $pager = $('#qt-pager').empty();

        if (pages <= 1) {
            return;
        }

        function add(label, page, disabled, active) {
            $pager.append(
                '<li class="' + (disabled ? 'disabled' : '') + (active ? ' active' : '') + '">'
                + '<a href="#" data-page="' + page + '">' + label + '</a>'
                + '</li>'
            );
        }

        add('&laquo;', state.page - 1, state.page === 1, false);

        var first = Math.max(1, state.page - 2);
        var last = Math.min(pages, state.page + 2);

        if (first > 1) {
            add('1', 1, false, state.page === 1);
        }
        if (first > 2) {
            $pager.append('<li class="disabled"><a href="#">...</a></li>');
        }

        for (var page = first; page <= last; page++) {
            add(String(page), page, false, page === state.page);
        }

        if (last < pages - 1) {
            $pager.append('<li class="disabled"><a href="#">...</a></li>');
        }
        if (last < pages) {
            add(String(pages), pages, false, state.page === pages);
        }

        add('&raquo;', state.page + 1, state.page === pages, false);
    }

    function rawCell(value) {
        if (value === null || value === undefined) {
            return '';
        }

        return (typeof value === 'object') ? JSON.stringify(value) : String(value);
    }

    function resultTsv() {
        var lines = [];
        var index;
        var row;

        lines.push(state.columns.join('\t'));

        for (var r = 0; r < state.rows.length; r++) {
            row = state.rows[r];
            var cells = [];

            for (index = 0; index < state.columns.length; index++) {
                cells.push(rawCell(row[index]).replace(/[\t\r\n]+/g, ' '));
            }

            lines.push(cells.join('\t'));
        }

        return lines.join('\n');
    }

    function resultCsv() {
        function quote(value) {
            var text = rawCell(value).replace(/\r\n/g, '\n');
            return '"' + text.replace(/"/g, '""') + '"';
        }

        var lines = [];
        var index;

        lines.push(state.columns.map(quote).join(','));

        for (var r = 0; r < state.rows.length; r++) {
            var cells = [];

            for (index = 0; index < state.columns.length; index++) {
                cells.push(quote(state.rows[r][index]));
            }

            lines.push(cells.join(','));
        }

        return lines.join('\r\n');
    }

    function resultExcelHtml() {
        var html = '<html><head><meta charset="utf-8"></head><body><table border="1"><thead><tr>';

        $.each(state.columns, function (index, column) {
            html += '<th>' + escapeHtml(column) + '</th>';
        });

        html += '</tr></thead><tbody>';

        $.each(state.rows, function (rowIndex, row) {
            html += '<tr>';

            for (var i = 0; i < state.columns.length; i++) {
                html += '<td>' + escapeHtml(rawCell(row[i])) + '</td>';
            }

            html += '</tr>';
        });

        html += '</tbody></table></body></html>';

        return html;
    }

    function downloadBlob(content, filename, mime) {
        var blob = new Blob([content], { type: mime });
        var url = window.URL.createObjectURL(blob);
        var link = document.createElement('a');

        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.setTimeout(function () { window.URL.revokeObjectURL(url); }, 500);
    }

    function copyFallback(text) {
        var $temp = $('<textarea>').css({ position: 'fixed', top: '-1000px', opacity: 0 }).val(text).appendTo('body');

        $temp[0].select();

        try {
            document.execCommand('copy');
            notify('success', 'Clipboard', 'Hasil query disalin ke clipboard.');
        } catch (error) {
            notify('danger', 'Clipboard', 'Browser menolak akses clipboard.');
        }

        $temp.remove();
    }

    function copyResult() {
        var text = resultTsv();

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                notify('success', 'Clipboard', 'Hasil query disalin ke clipboard (TSV).');
            }).catch(function () {
                copyFallback(text);
            });
        } else {
            copyFallback(text);
        }
    }

    function quoteIdent(name) {
        return '"' + String(name).replace(/"/g, '""') + '"';
    }

    function nodeHtml(kind, label, icon, options) {
        options = options || {};

        var classes = 'qt-node' + (options.className ? ' ' + options.className : '');
        var attrs = ' data-kind="' + escapeAttr(kind) + '" data-loaded="0"';
        var caretClass = options.leaf ? ' qt-empty' : '';
        var badge = options.badge ? ' <span class="qt-kind-badge">' + escapeHtml(options.badge) + '</span>' : '';

        if (options.root) {
            attrs += ' data-root="' + escapeAttr(options.root) + '"';
        }
        if (options.schema) {
            attrs += ' data-schema="' + escapeAttr(options.schema) + '"';
        }
        if (options.name) {
            attrs += ' data-name="' + escapeAttr(options.name) + '"';
        }
        if (options.insert) {
            attrs += ' data-insert="' + escapeAttr(options.insert) + '"';
        }

        return '<li class="' + classes + '"' + attrs + '>'
            + '<div class="qt-node-row">'
            + '<span class="qt-caret' + caretClass + '"><i class="fa fa-caret-right"></i></span>'
            + '<span class="qt-label" title="' + escapeAttr(label) + '">'
            + '<i class="fa ' + icon + ' qt-ico"></i> ' + escapeHtml(label) + badge
            + '</span></div>'
            + '<ul class="qt-children"></ul>'
            + '</li>';
    }

    function stateNodeHtml(text, cssClass) {
        return '<li class="qt-node qt-muted ' + (cssClass || '') + '">'
            + '<div class="qt-node-row">'
            + '<span class="qt-caret qt-empty"></span>'
            + '<span class="qt-label">' + escapeHtml(text) + '</span>'
            + '</div></li>';
    }

    function setChildren($node, html) {
        $node.children('ul.qt-children').html(html);
    }

    function setNodeLoading($node) {
        setChildren($node, stateNodeHtml('Loading...', 'qt-tree-loading'));
    }

    function nodeErrorMessage($node, message) {
        setChildren($node, stateNodeHtml(message, ''));
        $node.addClass('qt-open').data('loaded', '1').removeData('loading');
    }

    function appendCategories($schemaNode, schemaName) {
        var categories = [
            { type: 'tables', label: 'Tables', icon: 'fa-table' },
            { type: 'views', label: 'Views', icon: 'fa-eye' },
            { type: 'functions', label: 'Functions', icon: 'fa-code' },
            { type: 'procedures', label: 'Procedures', icon: 'fa-cogs' },
            { type: 'sequences', label: 'Sequences', icon: 'fa-list-ol' }
        ];
        var html = '';

        $.each(categories, function (index, category) {
            html += nodeHtml('category', category.label, category.icon, {
                schema: schemaName,
                name: category.type
            });
        });

        setChildren($schemaNode, html);
    }

    function loadRoot($node) {
        if ($node.data('loaded') === '1' || $node.data('loading')) {
            return;
        }

        var root = $node.data('root');
        var type = root === 'databases' ? 'databases' : 'schemas';

        $node.data('loading', true).addClass('qt-open');
        setNodeLoading($node);

        api({
            url: cfg.urls.explorer,
            type: 'GET',
            data: { type: type }
        }).done(function (res) {
            if (!res || !res.status) {
                nodeErrorMessage($node, (res && res.message) ? res.message : 'Gagal memuat explorer.');
                notify('danger', 'Explorer', (res && res.message) ? res.message : 'Gagal memuat explorer.');
                return;
            }

            var items = (res.data && res.data.items) ? res.data.items : [];
            var html = '';
            var currentDb = $('#qt-header-db').text();

            if (!items.length) {
                html = stateNodeHtml('(empty)');
            } else if (type === 'databases') {
                $.each(items, function (index, item) {
                    var isCurrent = String(item.name) === currentDb;
                    html += nodeHtml('db', item.name, 'fa-database', {
                        name: item.name,
                        leaf: true,
                        className: isCurrent ? 'qt-current' : '',
                        badge: isCurrent ? 'current' : ''
                    });
                });
            } else {
                $.each(items, function (index, item) {
                    html += nodeHtml('schema', item.name, 'fa-folder-o', {
                        schema: item.name,
                        className: 'qt-schema'
                    });
                });
            }

            setChildren($node, html);
            $node.data('loaded', '1').removeData('loading');

            if (type === 'schemas') {
                $node.children('ul.qt-children').children('li').each(function () {
                    appendCategories($(this), $(this).data('schema'));
                });
            }
        }).fail(function (xhr) {
            var res = xhr.responseJSON || null;

            if (xhr.status === 401) {
                handleSessionLost(res);
                return;
            }

            nodeErrorMessage($node, (res && res.message) ? res.message : 'Gagal memuat explorer.');
        });
    }

    function loadCategory($node) {
        if ($node.data('loaded') === '1' || $node.data('loading')) {
            return;
        }

        var type = $node.data('name');
        var schema = $node.data('schema');

        $node.data('loading', true).addClass('qt-open');
        setNodeLoading($node);

        api({
            url: cfg.urls.explorer,
            type: 'GET',
            data: { type: type, schema: schema }
        }).done(function (res) {
            if (!res || !res.status) {
                nodeErrorMessage($node, (res && res.message) ? res.message : 'Gagal memuat objek.');
                return;
            }

            var items = (res.data && res.data.items) ? res.data.items : [];
            var html = '';

            if (!items.length) {
                html = stateNodeHtml('(empty)');
            } else {
                $.each(items, function (index, item) {
                    var icon = 'fa-table';
                    var leaf = false;
                    var insert = '';
                    var badge = '';

                    if (type === 'tables') {
                        icon = 'fa-table';
                        insert = quoteIdent(schema) + '.' + quoteIdent(item.name);
                        badge = item.kind || '';
                    } else if (type === 'views') {
                        icon = 'fa-eye';
                        insert = quoteIdent(schema) + '.' + quoteIdent(item.name);
                        badge = item.kind || '';
                    } else if (type === 'functions' || type === 'procedures') {
                        icon = type === 'functions' ? 'fa-code' : 'fa-cogs';
                        leaf = true;
                        insert = quoteIdent(schema) + '.' + quoteIdent(item.name) + '(';
                        badge = item.arguments || '';
                    } else if (type === 'sequences') {
                        icon = 'fa-list-ol';
                        leaf = true;
                        insert = quoteIdent(schema) + '.' + quoteIdent(item.name);
                        badge = item.data_type || '';
                    }

                    html += nodeHtml(type, item.name, icon, {
                        schema: schema,
                        name: item.name,
                        leaf: leaf,
                        insert: insert,
                        badge: badge
                    });
                });
            }

            setChildren($node, html);
            $node.data('loaded', '1').removeData('loading');
        }).fail(function (xhr) {
            var res = xhr.responseJSON || null;

            if (xhr.status === 401) {
                handleSessionLost(res);
                return;
            }

            nodeErrorMessage($node, (res && res.message) ? res.message : 'Gagal memuat objek.');
        });
    }

    function loadColumns($node) {
        if ($node.data('loaded') === '1' || $node.data('loading')) {
            return;
        }

        var schema = $node.data('schema');
        var name = $node.data('name');

        $node.data('loading', true).addClass('qt-open');
        setNodeLoading($node);

        api({
            url: cfg.urls.explorer,
            type: 'GET',
            data: { type: 'columns', schema: schema, name: name }
        }).done(function (res) {
            if (!res || !res.status) {
                nodeErrorMessage($node, (res && res.message) ? res.message : 'Gagal memuat kolom.');
                return;
            }

            var items = (res.data && res.data.items) ? res.data.items : [];
            var html = '';

            if (!items.length) {
                html = stateNodeHtml('(no columns)');
            } else {
                $.each(items, function (index, item) {
                    html += nodeHtml('column', item.name, 'fa-columns', {
                        schema: schema,
                        name: item.name,
                        leaf: true,
                        insert: quoteIdent(item.name),
                        badge: item.data_type || ''
                    });
                });
            }

            setChildren($node, html);
            $node.data('loaded', '1').removeData('loading');
        }).fail(function (xhr) {
            var res = xhr.responseJSON || null;

            if (xhr.status === 401) {
                handleSessionLost(res);
                return;
            }

            nodeErrorMessage($node, (res && res.message) ? res.message : 'Gagal memuat kolom.');
        });
    }

    function toggleNode($node, forceOpen) {
        var isOpen = $node.hasClass('qt-open');

        if (isOpen && forceOpen !== true) {
            $node.removeClass('qt-open');
            return;
        }

        $node.addClass('qt-open');

        if ($node.data('loaded') === '1' || $node.data('loading')) {
            return;
        }

        var kind = $node.data('kind');

        if (kind === 'root') {
            loadRoot($node);
        } else if (kind === 'category') {
            loadCategory($node);
        } else if (kind === 'schema') {
            $node.data('loaded', '1');
        } else if (kind === 'tables' || kind === 'views') {
            loadColumns($node);
        } else {
            $node.data('loaded', '1');
        }
    }

    function insertAtCursor(text) {
        if (!text) {
            return;
        }

        if (editor) {
            editor.getDoc().replaceSelection(text);
            editor.focus();
            return;
        }

        var element = $('#qtools-sql')[0];

        if (!element) {
            return;
        }

        var start = element.selectionStart || 0;
        var end = element.selectionEnd || 0;
        var value = element.value || '';

        element.value = value.substring(0, start) + text + value.substring(end);
        element.selectionStart = element.selectionEnd = start + text.length;
        element.focus();
    }

    function insertFromNode($node) {
        var insert = $node.attr('data-insert');

        if (!insert) {
            return;
        }

        insertAtCursor(insert);
        notify('info', 'Insert object', 'Objek disisipkan ke SQL editor.', insert);
        setStatus('Object inserted ke editor.', 'success');
    }

    function filterTree() {
        var query = $.trim($('#qt-explorer-search').val()).toLowerCase();
        var $nodes = $('#qt-explorer-tree li.qt-node');

        $nodes.removeClass('qt-hidden');

        if (query === '') {
            return;
        }

        $nodes.each(function () {
            var $node = $(this);
            var own = $.trim($node.children('.qt-node-row').find('.qt-label').text()).toLowerCase();
            var hasMatch = own.indexOf(query) !== -1;

            if (!hasMatch) {
                $node.find('.qt-label').each(function () {
                    if ($(this).text().toLowerCase().indexOf(query) !== -1) {
                        hasMatch = true;
                        return false;
                    }
                });
            }

            if (!hasMatch) {
                $node.addClass('qt-hidden');
            }
        });
    }

    function refreshExplorer() {
        $('#qt-explorer-tree li.qt-node[data-kind="root"]').each(function () {
            var $node = $(this);

            $node
                .removeClass('qt-open')
                .data('loaded', '0')
                .removeData('loading');

            setChildren($node, '');
            loadRoot($node);
        });
    }

    function loadHistory() {
        api({
            url: cfg.urls.history,
            type: 'GET'
        }).done(function (res) {
            if (res && res.status) {
                state.history = res.data || [];
                renderHistory();
            }
        }).fail(function (xhr) {
            if (xhr.status === 401) {
                handleSessionLost(xhr.responseJSON || null);
            }
        });
    }

    function renderHistory() {
        var $tbody = $('#qt-history-wrap tbody').empty();
        var items = state.history || [];

        if (!items.length) {
            $('#qt-history-wrap').hide();
            $('#qt-history-empty').show();
            return;
        }

        $('#qt-history-empty').hide();
        $('#qt-history-wrap').show();

        $.each(items, function (index, item) {
            var status = item.status === 'success'
                ? '<span class="label label-success">success</span>'
                : '<span class="label label-danger">error</span>';
            var sql = String(item.sql || '').replace(/\s+/g, ' ');
            var preview = sql.length > 140 ? sql.substring(0, 140) + '...' : sql;
            var rows = (item.row_count !== null && item.row_count !== undefined && parseInt(item.row_count, 10) > 0)
                ? item.row_count
                : (item.affected_rows !== null && item.affected_rows !== undefined ? item.affected_rows : 0);

            $tbody.append(
                '<tr>'
                + '<td>' + (index + 1) + '</td>'
                + '<td>' + escapeHtml(item.at || '') + '</td>'
                + '<td title="' + escapeAttr(item.db_user || '') + '">' + escapeHtml(item.user || '') + '</td>'
                + '<td>' + status + '</td>'
                + '<td>' + escapeHtml(String(rows)) + '</td>'
                + '<td>' + escapeHtml(formatMs(item.exec_ms)) + '</td>'
                + '<td><span class="qt-history-sql" title="' + escapeAttr(item.sql || '') + '">' + escapeHtml(preview) + '</span></td>'
                + '<td>'
                + '<button type="button" class="btn btn-default btn-xs qt-history-rerun" data-index="' + index + '" title="Run again"><i class="fa fa-play"></i></button> '
                + '<button type="button" class="btn btn-default btn-xs qt-history-copy" data-index="' + index + '" title="Copy SQL"><i class="fa fa-copy"></i></button>'
                + '</td>'
                + '</tr>'
            );
        });
    }

    function clearHistory() {
        if (!window.confirm('Hapus seluruh query history pada session ini?')) {
            return;
        }

        api({
            url: cfg.urls.historyClear,
            type: 'POST',
            data: { _qtoken: cfg.token }
        }).done(function (res) {
            if (res && res.status) {
                state.history = [];
                renderHistory();
                notify('success', 'Query History', res.message || 'History dibersihkan.');
            } else {
                notify('danger', 'Query History', (res && res.message) ? res.message : 'Gagal membersihkan history.');
            }
        }).fail(function (xhr) {
            if (xhr.status === 401) {
                handleSessionLost(xhr.responseJSON || null);
                return;
            }

            notify('danger', 'Query History', 'Gagal membersihkan history.');
        });
    }

    function formatSql() {
        var sql = $.trim(getSql());

        if (sql === '') {
            notify('warning', 'SQL kosong', 'Tulis query terlebih dahulu.');
            return;
        }

        api({
            url: cfg.urls.format,
            type: 'POST',
            data: { sql: sql, _qtoken: cfg.token }
        }).done(function (res) {
            if (res && res.status && typeof res.formatted === 'string') {
                setSql(res.formatted);
                logMessage('SQL diformat.');
                setStatus('SQL diformat.', 'success');
            } else {
                notify('danger', 'Format SQL', (res && res.message) ? res.message : 'Gagal memformat SQL.');
            }
        }).fail(function (xhr) {
            if (xhr.status === 401) {
                handleSessionLost(xhr.responseJSON || null);
                return;
            }

            notify('danger', 'Format SQL', 'Gagal memformat SQL.');
        });
    }

    function explainSql() {
        var sql = $.trim(getSql());

        if (sql === '') {
            notify('warning', 'SQL kosong', 'Tulis query terlebih dahulu.');
            return;
        }

        var statement = sql.replace(/;\s*$/, '');
        var explain;

        if (/^explain\b/i.test(statement)) {
            explain = statement;
        } else {
            explain = 'EXPLAIN (VERBOSE true, FORMAT TEXT)\n' + statement;
        }

        executeSql(explain, {});
    }

    function reconnect() {
        setBusy(true);
        api({
            url: cfg.urls.reconnect,
            type: 'POST',
            data: { _qtoken: cfg.token }
        }).done(function (res) {
            if (res && res.status) {
                applyInfo(res.info || null);
                notify('success', 'Reconnect', res.message || 'Reconnect berhasil.');
                logMessage(res.message || 'Reconnect berhasil.');
                setStatus('Reconnect berhasil.', 'success');
            } else {
                notify('danger', 'Reconnect', (res && res.message) ? res.message : 'Reconnect gagal.');
                setStatus('Reconnect gagal.', 'danger');

                if (res && res.redirect) {
                    window.setTimeout(function () { window.location.href = res.redirect; }, 1200);
                }
            }
        }).fail(function (xhr) {
            var res = xhr.responseJSON || null;

            if (xhr.status === 401) {
                handleSessionLost(res);
                return;
            }

            notify('danger', 'Reconnect', (res && res.message) ? res.message : 'Reconnect gagal.');
        }).always(function () {
            setBusy(false);
        });
    }

    function disconnect() {
        if (!window.confirm('Akhiri sesi database QTools? Kredensial PostgreSQL akan dihapus dari session.')) {
            return;
        }

        api({
            url: cfg.urls.disconnect,
            type: 'POST',
            data: { _qtoken: cfg.token }
        }).done(function (res) {
            window.location.href = (res && res.redirect) ? res.redirect : cfg.urls.page;
        }).fail(function (xhr) {
            var res = xhr.responseJSON || null;

            if (xhr.status === 401) {
                handleSessionLost(res);
                return;
            }

            notify('danger', 'Disconnect', (res && res.message) ? res.message : 'Gagal mengakhiri sesi database.');
        });
    }

    function changeConnection() {
        if (!window.confirm('Ganti koneksi database? Anda akan diminta memasukkan kredensial baru.')) {
            return;
        }

        api({
            url: cfg.urls.change,
            type: 'POST',
            data: { _qtoken: cfg.token }
        }).done(function (res) {
            window.location.href = (res && res.redirect) ? res.redirect : cfg.urls.page;
        }).fail(function (xhr) {
            var res = xhr.responseJSON || null;

            if (xhr.status === 401) {
                handleSessionLost(res);
                return;
            }

            notify('danger', 'Change Connection', (res && res.message) ? res.message : 'Gagal mengganti koneksi.');
        });
    }

    function bindEvents() {
        $('#qt-execute').on('click', executeCurrent);
        $('#qt-explain').on('click', explainSql);
        $('#qt-format').on('click', formatSql);
        $('#qt-reconnect').on('click', reconnect);
        $('#qt-disconnect').on('click', disconnect);
        $('#qt-change-connection').on('click', changeConnection);

        $('#qt-clear').on('click', function () {
            setSql('');
            state.columns = [];
            state.rows = [];
            state.page = 1;
            state.hasMore = false;
            $('#qt-result-table thead, #qt-result-table tbody').empty();
            $('#qt-table-wrap, #qt-table-footer').hide();
            $('#qt-data-empty').show().html('<i class="fa fa-table"></i><p>Eksekusi query untuk melihat hasil di sini.</p>');
            $('#qt-data-summary').text('Editor dibersihkan.');
            $('#qt-data-badge').text('0');
            $('#qt-copy, #qt-export-csv, #qt-export-excel').prop('disabled', true);
            setStatus('Editor dibersihkan.', 'success');
        });

        $('#qt-refresh').on('click', function () {
            refreshExplorer();
            checkStatus();
            logMessage('Explorer dan status koneksi di-refresh.');
            notify('info', 'Refresh', 'Database Explorer dan status koneksi di-refresh.');
            setStatus('Refreshed.', 'success');
        });

        $('#qt-copy').on('click', function () {
            if (state.rows.length) {
                copyResult();
            }
        });

        $('#qt-export-csv').on('click', function () {
            if (!state.rows.length) {
                return;
            }

            downloadBlob('\uFEFF' + resultCsv(), 'qtools-result-' + fileStamp() + '.csv', 'text/csv;charset=utf-8;');
            notify('success', 'Export CSV', 'File CSV dibuat dari ' + state.rows.length + ' row.');
        });

        $('#qt-export-excel').on('click', function () {
            if (!state.rows.length) {
                return;
            }

            downloadBlob('\uFEFF' + resultExcelHtml(), 'qtools-result-' + fileStamp() + '.xls', 'application/vnd.ms-excel;charset=utf-8;');
            notify('success', 'Export Excel', 'File Excel dibuat dari ' + state.rows.length + ' row.');
        });

        $('#qt-page-size').on('change', function () {
            state.pageSize = parseInt($(this).val(), 10) || 100;
            state.page = 1;
            renderTable();
        });

        $('#qt-pager').on('click', 'a[data-page]', function (event) {
            event.preventDefault();

            var page = parseInt($(this).attr('data-page'), 10);

            if (!page || $(this).parent().hasClass('disabled')) {
                return;
            }

            state.page = page;
            renderTable();
        });

        $('#qt-confirm-run').on('click', function () {
            var sql = state.pendingSql;

            state.pendingSql = null;
            hideModalById('qt-confirm-modal');

            if (sql) {
                executeSql(sql, { confirmed: true });
            }
        });

        $('#qt-history-refresh').on('click', loadHistory);
        $('#qt-history-clear').on('click', clearHistory);
        $('#qt-explorer-refresh').on('click', refreshExplorer);

        $('#qt-explorer-search').on('input keyup', filterTree);

        $('#qt-explorer-tree').on('click', '.qt-caret', function (event) {
            event.preventDefault();
            event.stopPropagation();

            var $caret = $(this);

            if ($caret.hasClass('qt-empty')) {
                return;
            }

            toggleNode($caret.closest('li.qt-node'));
        });

        $('#qt-explorer-tree').on('click', '.qt-node-row', function () {
            var $node = $(this).closest('li.qt-node');
            var kind = String($node.data('kind'));

            $('#qt-explorer-tree .qt-node-row').removeClass('qt-selected');
            $(this).addClass('qt-selected');

            if (kind === 'db') {
                if ($node.hasClass('qt-current')) {
                    notify('info', 'Database', 'Koneksi aktif ke database ' + $('#qt-header-db').text() + '.');
                } else {
                    notify('info', 'Database', 'Koneksi QTools mengikuti database pada konfigurasi CI4. Gunakan Change Connection untuk mengganti kredensial / database.');
                }
                return;
            }

            if (kind === 'column' || kind === 'functions' || kind === 'procedures' || kind === 'sequences') {
                insertFromNode($node);
                return;
            }

            toggleNode($node);
        });

        $('#qt-explorer-tree').on('dblclick', '.qt-node-row', function () {
            insertFromNode($(this).closest('li.qt-node'));
        });

        $('#qt-history-wrap').on('click', '.qt-history-rerun', function () {
            var index = parseInt($(this).attr('data-index'), 10);
            var item = state.history[index];

            if (!item || !item.sql) {
                return;
            }

            setSql(item.sql);
            executeSql(item.sql, {});
        });

        $('#qt-history-wrap').on('click', '.qt-history-copy', function () {
            var index = parseInt($(this).attr('data-index'), 10);
            var item = state.history[index];

            if (item && item.sql) {
                copyFallback(item.sql);
            }
        });

        // Bootstrap 5 memakai native event shown.bs.tab (bukan jQuery event).
        var tabLinks = document.querySelectorAll('.qtools-tabs a[data-toggle="tab"]');

        Array.prototype.forEach.call(tabLinks, function (element) {
            element.addEventListener('shown.bs.tab', function () {
                if (this.getAttribute('href') === '#qt-tab-history') {
                    loadHistory();
                }
            });
        });

        // Bootstrap 3 / AdminLTE lama.
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (event) {
            var target = $(event.target).attr('href');

            if (target === '#qt-tab-history') {
                loadHistory();
            }
        });
    }

    function init() {
        initEditor();
        bindEvents();

        $('#qt-explorer-tree li.qt-node[data-kind="root"]').each(function () {
            loadRoot($(this));
        });

        logMessage('QTools siap. Koneksi PostgreSQL menggunakan kredensial user yang login.');

        notify(
            'info',
            'Session database aktif',
            'Database ' + $('#qt-header-db').text() + ' sebagai ' + $('#qt-header-user').text() + '.'
        );

        setStatus('Ready', 'success');
        setConnectionStatus(true, 'Connected');

        window.setInterval(checkStatus, 300000);
    }

    $(function () {
        init();
    });
})(jQuery);
