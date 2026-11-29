<style>
    .ndk-btn-tarik {
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        border: none; color: #fff; font-weight: 600;
        border-radius: 8px; padding: 10px 20px;
        box-shadow: 0 4px 10px rgba(59, 130, 246, .3);
        transition: all .25s ease;
    }
    .ndk-btn-tarik:hover {
        background: linear-gradient(135deg, #60a5fa, #3b82f6);
        color: #fff; transform: translateY(-2px);
    }
    .ndk-btn-excel {
        background: linear-gradient(135deg, #10b981, #059669);
        border: none; color: #fff; font-weight: 600;
        border-radius: 8px; padding: 10px 20px;
        box-shadow: 0 4px 10px rgba(16, 185, 129, .3);
        transition: all .25s ease;
    }
    .ndk-btn-excel:hover {
        background: linear-gradient(135deg, #34d399, #10b981);
        color: #fff; transform: translateY(-2px);
    }
    .ndk-btn-print {
        background: linear-gradient(135deg, #64748b, #334155);
        border: none; color: #fff; font-weight: 600;
        border-radius: 8px; padding: 10px 20px;
        box-shadow: 0 4px 10px rgba(51, 65, 85, .3);
        transition: all .25s ease;
    }
    .ndk-btn-print:hover {
        background: linear-gradient(135deg, #94a3b8, #475569);
        color: #fff; transform: translateY(-2px);
    }
    .ndk-btn-soft {
        background: #fff; border: 1px solid #cbd5e1; color: #334155;
        font-weight: 600; border-radius: 8px; padding: 10px 20px;
    }
    .ndk-btn-soft:hover { background: #f1f5f9; }
    .ndk-btn-tarik:disabled, .ndk-btn-excel:disabled, .ndk-btn-print:disabled {
        opacity: .6; cursor: not-allowed; transform: none; box-shadow: none;
    }
    .ndk-stat {
        border: 1px solid #e2e8f0; border-radius: 10px;
        padding: 14px 16px; background: #fff; height: 100%;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .06);
    }
    .ndk-stat .lbl {
        font-size: 11px; letter-spacing: .06em; text-transform: uppercase;
        color: #64748b; font-weight: 700;
    }
    .ndk-stat .val { font-size:16px; font-weight:700; color:#0f172a; line-height:1.4; }
    .ndk-stat .ndk-cur-line { font-size:16px; }
    .ndk-cur-line { font-size:12px; font-weight:700; white-space:nowrap; line-height:1.5; }
    .ndk-cur {
        display:inline-block; font-size:9.5px; font-weight:800; letter-spacing:.04em;
        color:#475569; background:#f1f5f9; border-radius:4px; padding:1px 5px; margin-right:2px;
    }
    .ndk-stat.debit .val { color: #b91c1c; }
    .ndk-stat.kredit .val { color: #047857; }
    .ndk-stat.net .val { color: #1d4ed8; }
    #ndkTblWrap { overflow-x: auto; }
    #tblPreviewNDK { font-size: 12.5px; margin-bottom: 0; }
    #tblPreviewNDK thead th {
        white-space: nowrap; vertical-align: middle;
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #fff; border-color: #4b5563 !important;
    }
    #tblPreviewNDK tbody td { white-space: nowrap; vertical-align: middle; }
    #tblPreviewNDK tbody td.ndk-acc { white-space: normal; min-width: 240px; }
    #tblPreviewNDK tfoot th { white-space: nowrap; background: #fffbeb; }
    #tblPreviewNDK .num { text-align: right; font-variant-numeric: tabular-nums; }
    .ndk-badge {
        display: inline-block; padding: 3px 8px; border-radius: 999px;
        font-size: 10.5px; font-weight: 700; letter-spacing: .03em;
    }
    .ndk-badge.debit { background: #fee2e2; color: #991b1b; }
    .ndk-badge.kredit { background: #d1fae5; color: #065f46; }
    .ndk-badge.posted { background: #dbeafe; color: #1e40af; }
    .ndk-badge.entry { background: #fef3c7; color: #92400e; }
    .ndk-badge.cancelled { background: #e5e7eb; color: #4b5563; }
</style>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><?php echo ucwords(strtolower(trim($title))); ?></h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <div class="float-right" style="margin-right:10px;vertical-align:middle;padding-top:.7%;">
                        <i style="color:transparent;"><?php echo $t; ?></i> Menu ID <?php echo $version; ?>
                    </div>
                    <input type="hidden" id="classmenu" value="<?= str_replace('.', '_', $kodemenu) ?>" required>
                    <?php foreach ($y as $y1) { ?>
                        <?php if (trim($y1->kodemenu) != trim($kodemenu)) { ?>
                            <li class="breadcrumb-item"><a href="<?php echo base_url(trim($y1->linkmenu)); ?>"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></a></li>
                        <?php } else { ?>
                            <li class="breadcrumb-item active"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></li>
                        <?php } ?>
                    <?php } ?>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title mb-0" style="color:white;"><i class="fa fa-filter"></i> Filter Laporan</h3>
            </div>

            <form id="formLapndkParam"
                  action="<?= base_url('arap/report/export_lapndk') ?>"
                  method="post"
                  target="downloadFrame">

                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tanggal <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="lapTglRange"
                                       name="tglrange" placeholder="dd-mm-yyyy - dd-mm-yyyy"
                                       autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Cabang / Job</label>
                                <select name="cabang" id="lapCabang" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Partner (Supplier / Customer)</label>
                                <select name="partner" id="lapPartner" class="form-control select2" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tipe Nota</label>
                                <select name="dk" id="lapDk" class="form-control">
                                    <option value="">Semua Tipe</option>
                                    <option value="D">Debit (NDKAPD / NDKARD)</option>
                                    <option value="K">Kredit (NDKAPK / NDKARK)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" id="lapStatus" class="form-control">
                                    <option value="F" selected>POSTED</option>
                                    <option value="E">ENTRY</option>
                                    <option value="C">CANCELLED</option>
                                    <option value="ALL">Semua Status</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="form-group">
                                <label>Pencarian</label>
                                <input type="text" class="form-control" id="lapKeyword" name="keyword"
                                       placeholder="No. NDK / kode atau nama partner / keterangan / no. jurnal"
                                       autocomplete="off">
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 mb-0" style="font-size:12.5px;">
                        <i class="fa fa-info-circle"></i>
                        <b>Dasar laporan (ERP accounting):</b> register NDK dari <code>sc_trx.ndk</code>
                        yang dipadankan dengan jurnal <b>POSTED</b>
                        (<code>NDKAPD</code>/<code>NDKAPK</code> untuk supplier,
                        <code>NDKARD</code>/<code>NDKARK</code> untuk customer).
                        Nota <b>Debit</b>: akun utama di Debit, perkiraan lawan di Kredit.
                        Nota <b>Kredit</b>: akun utama di Kredit, perkiraan lawan di Debit.
                        Kolom <b>Perkiraan Debit/Kredit</b> diambil dari baris jurnal
                        <b>POSTED</b> (termasuk pajak bila ada).
                        Nilai Debit/Kredit dinyatakan dalam <b>mata uang dokumen</b> (kolom Curr)
                        dan <b>total dihitung per valuta</b> agar tidak mencampur IDR dan valas.
                        Status default <b>POSTED</b>; pilih <b>Semua Status</b> bila dokumen
                        ENTRY/CANCELLED juga ingin ditampilkan.
                    </div>
                </div>

                <div class="card-footer d-flex flex-wrap" style="gap:8px;">
                    <button type="button" class="ndk-btn-tarik" id="btnTarikLapndk">
                        <i class="fa fa-search"></i> Tarik Data
                    </button>
                    <button type="button" class="ndk-btn-print" id="btnPrintLapndk">
                        <i class="fa fa-print"></i> Cetak
                    </button>
                    <button type="button" class="ndk-btn-excel" id="btnExcelLapndk">
                        <i class="fa fa-file-excel-o"></i> Cetak Excel
                    </button>
                    <button type="button" class="ndk-btn-soft" id="btnResetLapndk">
                        <i class="fa fa-refresh"></i> Reset
                    </button>
                </div>
            </form>

            <div class="card-body" id="previewWrapper" style="display:none;">
                <div class="row mb-3">
    <div class="col-md-3 mb-2">
        <div class="ndk-stat">
            <div class="lbl">Jumlah Nota</div>
            <div class="val" id="sumNota">0</div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="ndk-stat debit">
            <div class="lbl">Total Debit</div>
            <div class="val" id="sumDebit">0,00</div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="ndk-stat kredit">
            <div class="lbl">Total Kredit</div>
            <div class="val" id="sumKredit">0,00</div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="ndk-stat net">
            <div class="lbl">Selisih (D - K)</div>
            <div class="val" id="sumSelisih">0,00</div>
        </div>
    </div>
</div>

<div id="ndkTblWrap">
    <table id="tblPreviewNDK" class="table table-bordered table-striped table-hover" style="width:100%">
        <thead>
            <tr>
                <th style="text-align:center;">No</th>
                <th>No. NDK</th>
                <th style="text-align:center;">Tanggal</th>
                <th>Cabang</th>
                <th style="text-align:center;">Tipe</th>
                <th>No. Jurnal</th>
                <th>Kode Partner</th>
                <th>Nama Partner</th>
                <th>Perkiraan Debit</th>
                <th>Perkiraan Kredit</th>
                <th>Keterangan</th>
                <th style="text-align:center;">Curr</th>
                <th style="text-align:right;">Debit</th>
                <th style="text-align:right;">Kredit</th>
                <th style="text-align:center;">Status</th>
            </tr>
        </thead>
        <tbody id="tblPreviewNDKBody">
            <tr><td colspan="15" class="text-center text-muted">Belum ada data.</td></tr>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="12" style="text-align:right;padding-right:14px;">GRAND TOTAL (PER VALUTA)</th>
                <th id="ftDebit" style="text-align:right;">0,00</th>
                <th id="ftKredit" style="text-align:right;">0,00</th>
                <th id="ftNota" style="text-align:center;">0 NOTA</th>
            </tr>
        </tfoot>
    </table>
</div>

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap">
    <div class="d-flex align-items-center flex-wrap" style="gap:10px;">
        <label class="mb-0">Baris per halaman:</label>
        <select id="perpageSelect" class="form-control form-control-sm" style="width:80px;">
            <option value="25" selected>25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="200">200</option>
        </select>
        <span id="previewInfoNDK" class="text-muted" style="font-size:12px;"></span>
    </div>
    <nav><ul class="pagination pagination-sm mb-0" id="pagerNDK"></ul></nav>
</div>
            </div>
        </div>
    </div>
</div>

<iframe name="downloadFrame" style="display:none;"></iframe>
<script type="application/javascript" src="<?= base_url('assets/pagejs/arap/lapndk.js') ?>"></script>

