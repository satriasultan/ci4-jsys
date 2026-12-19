<?php
$info = $db_info ?? [];
$dbLabel = (string) ($info['database'] ?? $db_name ?? '');
$userLabel = (string) ($info['username'] ?? '');
$versionLabel = (string) ($info['version_short'] ?? ($info['version'] ?? ''));
$versionFull = (string) ($info['version'] ?? '');
$hostLabel = (string) ($info['host'] ?? $db_host ?? '');
$portLabel = (int) ($info['port'] ?? $db_port ?? 5432);
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/qtools-codemirror/codemirror.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/plugins/qtools-codemirror/theme/material-darker.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/pagejs/tools/qtools/qtools.css') ?>">

<div class="qtools-app">
    <div class="qtools-topbar">
        <div class="qtools-brand">
            <span class="qtools-logo"><i class="fa fa-database"></i></span>
            <div>
                <strong>QTools</strong>
                <small>Mini pgAdmin</small>
            </div>
        </div>

        <div class="qtools-connection">
            <span class="qtools-status-dot" id="qt-status-dot"></span>
            <span class="qtools-status-label" id="qt-status-label">Connected</span>
            <span class="qtools-sep"></span>
            <span class="qtools-conn-item">
                <i class="fa fa-server"></i>
                <strong id="qt-header-db"><?= esc($dbLabel) ?></strong>
            </span>
            <span class="qtools-conn-item" title="Login kedua PostgreSQL">
                <i class="fa fa-user"></i>
                <span id="qt-header-user"><?= esc($userLabel) ?></span>
            </span>
            <span class="qtools-conn-item" title="<?= esc($versionFull, 'attr') ?>">
                <i class="fa fa-code-fork"></i>
                <span id="qt-header-version"><?= esc($versionLabel) ?></span>
            </span>
            <span class="qtools-conn-item qtools-conn-host" title="Konfigurasi koneksi CI4">
                <i class="fa fa-plug"></i>
                <span id="qt-header-host"><?= esc($hostLabel) ?>:<?= esc((string) $portLabel) ?></span>
            </span>
        </div>

        <div class="qtools-topbar-actions">
            <button type="button" class="btn btn-default btn-secondary btn-xs" id="qt-reconnect" title="Buka ulang koneksi dengan kredensial session">
                <i class="fa fa-refresh"></i> Reconnect
            </button>
            <button type="button" class="btn btn-default btn-secondary btn-xs" id="qt-disconnect" title="Akhiri sesi database">
                <i class="fa fa-plug"></i> Disconnect
            </button>
            <button type="button" class="btn btn-warning btn-xs" id="qt-change-connection" title="Ganti kredensial database">
                <i class="fa fa-exchange"></i> Change Connection
            </button>
        </div>
    </div>

    <div class="qtools-body">
        <aside class="qtools-explorer">
            <div class="qtools-panel-title">
                <span><i class="fa fa-sitemap"></i> Database Explorer</span>
                <button type="button" class="btn btn-default btn-secondary btn-xs" id="qt-explorer-refresh" title="Refresh explorer">
                    <i class="fa fa-refresh"></i>
                </button>
            </div>
            <div class="qtools-search">
                <i class="fa fa-search"></i>
                <input type="text" id="qt-explorer-search" placeholder="Search database objects...">
            </div>
            <div class="qtools-tree" id="qt-explorer-tree">
                <ul class="qt-tree-root">
                    <li class="qt-node" data-kind="root" data-root="databases" data-loaded="0">
                        <div class="qt-node-row">
                            <span class="qt-caret"><i class="fa fa-caret-right"></i></span>
                            <span class="qt-label"><i class="fa fa-database qt-ico"></i> Database</span>
                        </div>
                        <ul class="qt-children"></ul>
                    </li>
                    <li class="qt-node" data-kind="root" data-root="schemas" data-loaded="0">
                        <div class="qt-node-row">
                            <span class="qt-caret"><i class="fa fa-caret-right"></i></span>
                            <span class="qt-label"><i class="fa fa-folder-open-o qt-ico"></i> Schemas</span>
                        </div>
                        <ul class="qt-children"></ul>
                    </li>
                </ul>
                <div class="qtools-tree-hint">
                    <i class="fa fa-lock"></i> Objek mengikuti privilege user PostgreSQL yang login.
                </div>
            </div>
        </aside>

        <section class="qtools-main">
            <div class="qtools-toolbar">
                <button type="button" class="btn btn-success btn-sm" id="qt-execute" title="Execute (Ctrl + Enter)">
                    <i class="fa fa-play"></i> Execute
                </button>
                <button type="button" class="btn btn-info btn-sm" id="qt-explain" title="Explain query">
                    <i class="fa fa-search-plus"></i> Explain
                </button>
                <button type="button" class="btn btn-default btn-secondary btn-sm" id="qt-format" title="Format SQL">
                    <i class="fa fa-magic"></i> Format SQL
                </button>
                <button type="button" class="btn btn-default btn-secondary btn-sm" id="qt-clear" title="Clear editor">
                    <i class="fa fa-eraser"></i> Clear
                </button>
                <button type="button" class="btn btn-default btn-secondary btn-sm" id="qt-refresh" title="Refresh explorer & connection">
                    <i class="fa fa-refresh"></i> Refresh
                </button>

                <div class="qtools-toolbar-right">
                    <label for="qt-timeout">Timeout</label>
                    <select id="qt-timeout" class="form-control input-sm">
                        <option value="15000">15 s</option>
                        <option value="30000" selected>30 s</option>
                        <option value="60000">60 s</option>
                        <option value="120000">120 s</option>
                    </select>
                    <span class="label label-default" title="Batas hasil SELECT">
                        Max <?= (int) ($row_limit ?? 1000) ?> rows
                    </span>
                </div>
            </div>

            <div class="qtools-editor">
                <textarea id="qtools-sql" class="qtools-sql" spellcheck="false">SELECT current_database() AS database,
       current_user AS username,
       version() AS server_version,
       now() AS server_time;</textarea>
            </div>

            <div class="qtools-output">
                <ul class="nav nav-tabs qtools-tabs" role="tablist">
                    <li class="active">
                        <a class="nav-link" href="#qt-tab-data" data-toggle="tab" data-bs-toggle="tab">
                            <i class="fa fa-table"></i> Data Output
                            <span class="badge" id="qt-data-badge">0</span>
                        </a>
                    </li>
                    <li>
                        <a class="nav-link" href="#qt-tab-messages" data-toggle="tab" data-bs-toggle="tab">
                            <i class="fa fa-terminal"></i> Messages
                            <span class="badge" id="qt-messages-badge">0</span>
                        </a>
                    </li>
                    <li>
                        <a class="nav-link" href="#qt-tab-notifications" data-toggle="tab" data-bs-toggle="tab">
                            <i class="fa fa-bell-o"></i> Notifications
                            <span class="badge" id="qt-notifications-badge">0</span>
                        </a>
                    </li>
                    <li>
                        <a class="nav-link" href="#qt-tab-history" data-toggle="tab" data-bs-toggle="tab">
                            <i class="fa fa-history"></i> Query History
                        </a>
                    </li>
                </ul>

                <div class="tab-content qtools-tab-content">
                    <div class="tab-pane active" id="qt-tab-data">
                        <div class="qt-data-toolbar">
                            <span id="qt-data-summary">Belum ada query yang dieksekusi.</span>
                            <div class="qt-data-actions">
                                <select id="qt-page-size" class="form-control input-sm" title="Rows per page">
                                    <option value="25">25 / page</option>
                                    <option value="50">50 / page</option>
                                    <option value="100" selected>100 / page</option>
                                    <option value="250">250 / page</option>
                                </select>
                                <button type="button" class="btn btn-default btn-secondary btn-xs" id="qt-copy" disabled>
                                    <i class="fa fa-copy"></i> Copy
                                </button>
                                <button type="button" class="btn btn-default btn-secondary btn-xs" id="qt-export-csv" disabled>
                                    <i class="fa fa-file-text-o"></i> CSV
                                </button>
                                <button type="button" class="btn btn-default btn-secondary btn-xs" id="qt-export-excel" disabled>
                                    <i class="fa fa-file-excel-o"></i> Excel
                                </button>
                            </div>
                        </div>
                        <div id="qt-data-empty" class="qt-empty">
                            <i class="fa fa-table"></i>
                            <p>Eksekusi query untuk melihat hasil di sini.</p>
                        </div>
                        <div class="qt-table-wrap" id="qt-table-wrap" style="display:none;">
                            <table id="qt-result-table" class="table table-condensed table-striped qt-result-table">
                                <thead></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <div class="qt-table-footer" id="qt-table-footer" style="display:none;">
                            <ul class="pagination pagination-sm" id="qt-pager"></ul>
                            <span id="qt-page-info"></span>
                        </div>
                    </div>

                    <div class="tab-pane" id="qt-tab-messages">
                        <div id="qt-messages" class="qt-log">
                            <div class="qt-log-empty">Belum ada pesan eksekusi.</div>
                        </div>
                    </div>

                    <div class="tab-pane" id="qt-tab-notifications">
                        <div id="qt-notifications" class="qt-log">
                            <div class="qt-log-empty">Belum ada notifikasi.</div>
                        </div>
                    </div>

                    <div class="tab-pane" id="qt-tab-history">
                        <div class="qt-history-toolbar">
                            <button type="button" class="btn btn-default btn-secondary btn-xs" id="qt-history-refresh">
                                <i class="fa fa-refresh"></i> Refresh
                            </button>
                            <button type="button" class="btn btn-danger btn-xs" id="qt-history-clear">
                                <i class="fa fa-trash-o"></i> Clear History
                            </button>
                        </div>
                        <div id="qt-history-empty" class="qt-empty">
                            <i class="fa fa-history"></i>
                            <p>Belum ada query history pada session ini.</p>
                        </div>
                        <div class="qt-table-wrap" id="qt-history-wrap" style="display:none;">
                            <table class="table table-condensed table-striped qt-history-table">
                                <thead>
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th style="width:140px;">Waktu</th>
                                    <th style="width:110px;">User</th>
                                    <th style="width:90px;">Status</th>
                                    <th style="width:70px;">Rows</th>
                                    <th style="width:80px;">Time</th>
                                    <th>SQL</th>
                                    <th style="width:80px;">Aksi</th>
                                </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="qtools-statusbar">
        <span id="qt-status-text"><i class="fa fa-circle text-success"></i> Ready</span>
        <span class="qtools-shortcut"><kbd>Ctrl</kbd> + <kbd>Enter</kbd> Execute</span>
    </div>

    <div class="qtools-loading" id="qt-loading">
        <div class="qtools-spinner"><i class="fa fa-circle-o-notch fa-spin"></i></div>
        <div>Mengeksekusi query...</div>
    </div>
</div>

<div class="modal fade" id="qt-confirm-modal" tabindex="-1" role="dialog" aria-labelledby="qt-confirm-title">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header qtools-confirm-header">
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="qt-confirm-title">
                    <i class="fa fa-exclamation-triangle"></i> Konfirmasi Query Destruktif
                </h4>
            </div>
            <div class="modal-body">
                <p id="qt-confirm-reason"></p>
                <pre id="qt-confirm-sql" class="qtools-confirm-sql"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="qt-confirm-run">
                    <i class="fa fa-exclamation-triangle"></i> Ya, Jalankan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    var QTOOLS_CONFIG = <?= json_encode([
        'token'          => $qtoken,
        'rowLimit'       => (int) ($row_limit ?? 1000),
        'defaultTimeout' => (int) ($default_timeout ?? 30000),
        'urls'           => [
            'execute'         => base_url('tools/qtools/execute'),
            'format'          => base_url('tools/qtools/format'),
            'explorer'        => base_url('tools/qtools/explorer'),
            'history'         => base_url('tools/qtools/history'),
            'historyClear'    => base_url('tools/qtools/history/clear'),
            'status'          => base_url('tools/qtools/status'),
            'reconnect'       => base_url('tools/qtools/reconnect'),
            'disconnect'      => base_url('tools/qtools/disconnect'),
            'change'          => base_url('tools/qtools/change-connection'),
            'page'            => base_url('tools/qtools'),
            'login'           => base_url('/'),
        ],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('assets/plugins/qtools-codemirror/codemirror.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/qtools-codemirror/mode/sql/sql.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/qtools-codemirror/addon/edit/matchbrackets.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/qtools-codemirror/addon/edit/closebrackets.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/qtools-codemirror/addon/selection/active-line.min.js') ?>"></script>
<script src="<?= base_url('assets/pagejs/tools/qtools/qtools.js') ?>"></script>
