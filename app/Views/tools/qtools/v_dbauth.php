<link rel="stylesheet" href="<?= base_url('assets/pagejs/tools/qtools/qtools.css') ?>">

<ol class="breadcrumb">
    <li><a href="<?= base_url('tools/rebalancetools') ?>"><i class="fa fa-balance-scale"></i> Rebalance Tools</a></li>
    <li class="active"><i class="fa fa-database"></i> QTools</li>
</ol>

<div class="qtools-auth-wrap">
    <div class="qtools-auth-card">
        <div class="qtools-auth-head">
            <div class="qtools-auth-icon"><i class="fa fa-lock"></i></div>
            <h3>QTools Authentication</h3>
            <p>Verifikasi ulang user ERP dan kredensial PostgreSQL diperlukan untuk membuka Query Tools.</p>
        </div>

        <div class="qtools-auth-body">
            <div class="qtools-conn-summary">
                <div>
                    <span>Host</span>
                    <strong><?= esc($db_host) ?></strong>
                </div>
                <div>
                    <span>Port</span>
                    <strong><?= esc((string) $db_port) ?></strong>
                </div>
                <div>
                    <span>Database</span>
                    <strong><?= esc($db_name) ?></strong>
                </div>
            </div>
            <p class="qtools-auth-note">
                <i class="fa fa-info-circle"></i>
                Host, port dan nama database diambil otomatis dari konfigurasi database CI4.
                Password ERP hanya dipakai untuk verifikasi ulang ke tabel <code>sc_mst.user</code>
                dan tidak disimpan. Kredensial PostgreSQL disimpan terenkripsi pada session
                server-side dan tidak pernah ditulis ke localStorage, cookie, atau log.
            </p>

            <?php if (! empty($auth_error)) : ?>
                <div class="alert alert-danger qtools-auth-alert">
                    <i class="fa fa-times-circle"></i> <?= esc($auth_error) ?>
                </div>
            <?php else : ?>
                <div class="alert qtools-auth-alert" id="qt-auth-alert" style="display:none;"></div>
            <?php endif; ?>

            <form id="qt-auth-form" autocomplete="off">
                <input type="hidden" name="_qtoken" value="<?= esc($qtoken, 'attr') ?>">

                <div class="qtools-auth-section">
                    <div class="qtools-auth-section-title">
                        <i class="fa fa-user"></i> 1. Verifikasi User ERP
                    </div>

                    <div class="form-group">
                        <label for="qt-erp-username">ERP Username</label>
                        <div class="input-group">
                            <span class="input-group-addon input-group-text"><i class="fa fa-user"></i></span>
                            <input type="text"
                                   class="form-control"
                                   id="qt-erp-username"
                                   name="erp_username"
                                   value="<?= esc($erp_username ?? '', 'attr') ?>"
                                   placeholder="Username ERP (sc_mst.user)"
                                   maxlength="128"
                                   autocomplete="off"
                                   required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="qt-erp-password">ERP Password</label>
                        <div class="input-group">
                            <span class="input-group-addon input-group-text"><i class="fa fa-key"></i></span>
                            <input type="password"
                                   class="form-control"
                                   id="qt-erp-password"
                                   name="erp_password"
                                   placeholder="Password ERP"
                                   maxlength="512"
                                   autocomplete="off"
                                   required>
                        </div>
                        <p class="qtools-auth-note" style="margin:8px 0 0;">
                            <i class="fa fa-shield"></i>
                            Diverifikasi ulang dari tabel <code>sc_mst.user</code> (model login existing).
                        </p>
                    </div>
                </div>

                <div class="qtools-auth-section">
                    <div class="qtools-auth-section-title">
                        <i class="fa fa-database"></i> 2. Kredensial PostgreSQL
                    </div>
                </div>

                <div class="form-group">
                    <label for="qt-db-username">Database Username</label>
                    <div class="input-group">
                        <span class="input-group-addon input-group-text"><i class="fa fa-user"></i></span>
                        <input type="text"
                               class="form-control"
                               id="qt-db-username"
                               name="db_username"
                               placeholder="PostgreSQL username"
                               maxlength="128"
                               autocomplete="off"
                               required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="qt-db-password">Database Password</label>
                    <div class="input-group">
                        <span class="input-group-addon input-group-text"><i class="fa fa-key"></i></span>
                        <input type="password"
                               class="form-control"
                               id="qt-db-password"
                               name="db_password"
                               placeholder="PostgreSQL password"
                               maxlength="512"
                               autocomplete="new-password"
                               required>
                    </div>
                </div>

                <div class="qtools-auth-actions">
                    <button type="button" class="btn btn-default btn-secondary" id="qt-test-connection">
                        <i class="fa fa-plug"></i> Test Connection
                    </button>
                    <button type="submit" class="btn btn-primary" id="qt-connect">
                        <i class="fa fa-sign-in"></i> Connect
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    var QTOOLS_AUTH_CONFIG = <?= json_encode([
        'urlTest'    => base_url('tools/qtools/test-connection'),
        'urlConnect' => base_url('tools/qtools/connect'),
        'token'      => $qtoken,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('assets/pagejs/tools/qtools/qtools-auth.js') ?>"></script>
