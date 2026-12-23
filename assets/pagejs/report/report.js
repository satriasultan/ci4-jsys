/* =========================================================
   LAPORAN PP / PO / VOID PO — report.js
   Dipakai oleh:
   - v_outspp, v_pphistory     (jenisLaporan: outstanding | history)
   - v_outspo, v_pohistory     (jenisLaporan: outstanding_po | history_po)
   - v_voidpo                  (jenisLaporan: void_po)
   ========================================================= */

/* =========================================================
   STATE
   ========================================================= */
var lapState = {
    page: 1,
    perpage: 25,
    totalPage: 0,
    total: 0,
    inited: false
};

/* =========================================================
   DETEKSI MODE (PP / PO / VOID PO)
   ========================================================= */
function getMode() {
    var jenis = $('#jenisLaporan').val() || '';


    /* ====== LPB ====== */
    if (jenis === 'lpb') {
        return {
            type:       'LPB',
            previewUrl: HOST_URL + 'report/trans/previewLaporanLPB',
            bodyId:     'tblPreviewLPBBody',
            colspan:    47        // No + 46 data (LPB + master supplier/barang + jurnal hutang)
        };
    }
    if (jenis === 'void_po') {
        return {
            type:       'VPO',
            previewUrl: HOST_URL + 'report/trans/previewLaporanVoidPO',
            bodyId:     'tblPreviewVPOBody',
            colspan:    19
        };
    }
    if (jenis === 'outstanding_po' || jenis === 'history_po') {
        if (jenis === 'history_po') {
            return {
                type:       'PO_HISTORY',
                previewUrl: HOST_URL + 'report/trans/previewLaporanPO',
                bodyId:     'tblPreviewPOBody',
                colspan:    17        // No + 16 data
            };
        }
        return {
            type:       'PO',
            previewUrl: HOST_URL + 'report/trans/previewLaporanPO',
            bodyId:     'tblPreviewPOBody',
            colspan:    25        // 25 kolom (sesuai aslinya)
        };
    }
    /* ====== PP ====== */
    if (jenis === 'history') {
        return {
            type:       'PP_HISTORY',
            previewUrl: HOST_URL + 'report/trans/previewLaporanPP',
            bodyId:     'tblPreviewPPBody',
            colspan:    17        // 17 kolom (No + 16 data history)
        };
    }
    /* ====== SALES ORDER ====== */
    if (jenis === 'salesorder') {
        return {
            type:       'SO',
            previewUrl: HOST_URL + 'report/trans/previewLaporanSalesOrder',
            bodyId:     'tblPreviewSOBody',
            colspan:    23   // No + 22 data (balance order)
        };
    }

    /* ====== PENJUALAN ====== */
    if (jenis === 'penjualan') {
        return {
            type:       'PJ',
            previewUrl: HOST_URL + 'report/trans/previewLaporanPenjualan',
            bodyId:     'tblPreviewPJBody',
            colspan:    48   // No + 47 data (SO -> DO -> Penjualan -> Penerimaan KB)
        };
    }

    /* ====== MASTER BARANG ====== */
    if (jenis === 'masterbarang') {
        return {
            type:       'MB',
            previewUrl: HOST_URL + 'report/trans/previewLaporanMasterBarang',
            bodyId:     'tblPreviewMBBody',
            colspan:    42   // No + 41 data
        };
    }

    if (jenis === 'analisamutasi') {
        return {
            type:       'AM',
            previewUrl: HOST_URL + 'report/trans/previewLaporanAnalisaMutasi',
            bodyId:     'tblPreviewAMBody',
            colspan:    19   // No + 18 data (Nilai Saldo, Nilai Per Item, HPP)
        };
    }

    if (jenis === 'kartustock') {
        return {
            type:       'KS',
            previewUrl: HOST_URL + 'report/trans/previewLaporanKartuStock',
            bodyId:     'tblPreviewKSBody',
            colspan:    16        // No + 15 data (per batch)
        };
    }

    if (jenis === 'posisibrg') {
        return {
            type:       'PB',
            previewUrl: HOST_URL + 'report/trans/previewLaporanPosisiBrg',
            bodyId:     'tblPreviewPBBody',
            colspan:    20        // No + 19 data (per batch)
        };
    }

    /* ====== PENERIMAAN BARANG (I.H.D.4) ====== */
    if (jenis === 'pnmbrng') {
        return {
            type:       'PNM',
            previewUrl: HOST_URL + 'report/trans/previewLaporanPenerimaanBrg',
            bodyId:     'tblPreviewPNMBody',
            colspan:    19        // No + 18 data (header penerimaan + detail barang)
        };
    }

    /* ====== PEMAKAIAN BARANG (I.H.D.5) ====== */
    if (jenis === 'pmkbrng') {
        return {
            type:       'PMK',
            previewUrl: HOST_URL + 'report/trans/previewLaporanPemakaianBrg',
            bodyId:     'tblPreviewPMKBody',
            colspan:    19        // No + 18 data (header pemakaian + detail barang)
        };
    }

    if (jenis === 'mastersupplier') {
        return {
            type:       'MS',
            previewUrl: HOST_URL + 'report/trans/previewLaporanMasterSupplier',
            bodyId:     'tblPreviewMSBody',
            colspan:    16
        };
    }
    if (jenis === 'mastercustomer') {
        return {
            type:       'MC',
            previewUrl: HOST_URL + 'report/trans/previewLaporanMasterCustomer',
            bodyId:     'tblPreviewMCBody',
            colspan:    42
        };
    }
    if (jenis === 'poharian') {
        return {
            type:       'PH',
            previewUrl: HOST_URL + 'report/trans/previewLaporanPOHarian',
            bodyId:     'tblPreviewPHBody',
            colspan:    12
        };
    }

    if (jenis === 'umurhutang') {
        return {
            type:       'UH',
            previewUrl: HOST_URL + 'report/trans/previewLaporanUmurHutang',
            bodyId:     'tblPreviewUHBody',
            colspan:    28        // ✅ No + 27 data (detail LPB + status + aging + progress)
        };
    }
    if (jenis === 'umurpiutang') {
        return {
            type:       'UP',
            previewUrl: HOST_URL + 'report/trans/previewLaporanUmurPiutang',
            bodyId:     'tblPreviewUPBody',
            colspan:    25        // No + 24 data (aging piutang per invoice)
        };
    }
    if (jenis === 'umurpiutangglobal') {
        return {
            type:       'UPG',
            previewUrl: HOST_URL + 'report/trans/previewLaporanUmurPiutangGlobal',
            bodyId:     'tblPreviewUPGBody',
            colspan:    16        // No + 15 data (aging global per customer, IDR)
        };
    }

    if (jenis === 'historynotapiutang' || jenis === 'historynotahutang') {
        return {
            type:       'HN',
            previewUrl: HOST_URL + 'report/trans/' + (jenis === 'historynotapiutang'
                            ? 'previewLaporanHistoryNotaPiutang'
                            : 'previewLaporanHistoryNotaHutang'),
            bodyId:     'tblPreviewHNBody',
            colspan:    18,       // No + 17 kolom (debet + kredit + saldo; AR/AP arah berlawanan)
            /* AP (hutang): Kode & Nama Supplier diletakkan di kiri tabel
               karena laporan memang grouping per supplier. */
            partyLeft:  (jenis === 'historynotahutang')
        };
    }

    if (jenis === 'posisihutang') {
        return {
            type: 'PSH',
            previewUrl: HOST_URL + 'report/trans/previewLaporanPosisiHutang',
            bodyId: 'tblPreviewPSHBody',
            colspan: 12
        };
    }
    if (jenis === 'posisipiutang') {
        return {
            type: 'PSP',
            previewUrl: HOST_URL + 'report/trans/previewLaporanPosisiPiutang',
            bodyId: 'tblPreviewPSPBody',
            colspan: 10
        };
    }
    if (jenis === 'bukuhutang') {
        return {
            type: 'BH',
            previewUrl: HOST_URL + 'report/trans/previewLaporanBukuHutang',
            bodyId: 'tblPreviewBHBody',
            colspan: 9        // No + kode + nama + curr + saldo awal + penambahan + pembayaran + saldo akhir + aging
        };
    }
    if (jenis === 'bukupiutang') {
        return {
            type: 'BP',
            previewUrl: HOST_URL + 'report/trans/previewLaporanBukuPiutang',
            bodyId: 'tblPreviewBPBody',
            colspan: 17       // No + 16 data (saldo awal + mutasi + saldo berjalan)
        };
    }
    if (jenis === 'proyeksihutang') {
        return {
            type: 'PRJ',
            previewUrl: HOST_URL + 'report/trans/previewLaporanProyeksiHutang',
            bodyId: 'tblPreviewPRJBody',
            colspan: 15       // No + 14 data (proyeksi bayar per periode)
        };
    }
    if (jenis === 'proyeksipiutang') {
        return {
            type: 'ARP',
            previewUrl: HOST_URL + 'report/trans/previewLaporanProyeksiPiutang',
            bodyId: 'tblPreviewPRJBody',
            colspan: 15       // No + 14 data (proyeksi terima per periode)
        };
    }
    /* ====== LAPORAN WO ====== */
    if (jenis === 'laporanwo') {
        return {
            type:       'WO',
            previewUrl: HOST_URL + 'report/trans/previewLaporanWO',
            bodyId:     'tblPreviewWOBody',
            colspan:    16
        };
    }

    /* ====== BUKU BESAR DETAIL ====== */
    if (jenis === 'bukubesar') {
        return {
            type:       'BB',
            previewUrl: HOST_URL + 'report/trans/previewLaporanBukuBesarDetail',
            bodyId:     'tblPreviewBBBody',
            colspan:    9
        };
    }

    /* ====== KAS & BANK DETAIL ====== */
    if (jenis === 'kasbankdetail') {
        return {
            type:       'KB',
            previewUrl: HOST_URL + 'report/trans/previewLaporanKasBankDetail',
            bodyId:     'tblPreviewKBBody',
            colspan:    13       // No + 12 data (saldo awal + mutasi + saldo berjalan)
        };
    }

    /* ====== NERACA SALDO - LEVEL ====== */
    if (jenis === 'neracasaldo') {
        return {
            type:       'NS',
            previewUrl: HOST_URL + 'report/trans/previewLaporanNeracaSaldo',
            bodyId:     'tblPreviewNSBody',
            colspan:    9        // COA, Nama, Induk, Saldo Awal, Debet, Kredit, Saldo Akhir, LEVEL_, Job
        };
    }

    /* ====== JURNAL TRANSAKSI ====== */
    if (jenis === 'jurnaltransaksi') {
        return {
            type:       'JT',
            previewUrl: HOST_URL + 'report/trans/previewLaporanJurnalTransaksi',
            bodyId:     'tblPreviewJTBody',
            colspan:    16       // No + 15 data (jurnal + baris COA + cek balance)
        };
    }

    /* ====== LABA RUGI ====== */
    if (jenis === 'labarugi') {
        return {
            type:       'LR',
            previewUrl: HOST_URL + 'report/trans/previewLaporanLabaRugi',
            bodyId:     'tblPreviewLRBody',
            colspan:    7
        };
    }
    return {
        type:       'PP',
        previewUrl: HOST_URL + 'report/trans/previewLaporanPP',
        bodyId:     'tblPreviewPPBody',
        colspan:    15
    };
}

/* =========================================================
   PARAMETER FILTER HALAMAN (dipakai preview, Excel, & filter header)
   ========================================================= */
function lapFilterParams() {
    var mode = getMode();

    var tgl = $('#lapTglRange').val() || '';
    if (mode.type === 'LR') tgl = $('#lapTglSingle').val() || '';

    return {
        jenisLaporan:  $('#jenisLaporan').val(),
        tglrange:      tgl,
        periode:       $('#lapPeriode').val() || '',
        docno:         $('#lapDocno').val() || '',
        idbarang:      $('#lapIdbarang').val() || '',
        kdsupplier:    $('#lapKdsupplier').val() || '',
        kdprk:         $('#lapKdprk').val() || '',
        colfilters:    $('#bbColFilters').val() || '',
        jenisKasBank:  $('#lapJenisKasBank').val() || '',
        interval:      $('#lapInterval').val() || 30,
        horizon:       $('#lapHorizon').val() || 30,
        status_hutang: $('#lapStatusHutang').val() || 'OUTSTANDING',
        status_nota:   $('#lapStatusNota').val() || 'SEMUA',
        statusJurnal:  $('#lapStatusJurnal').val() || 'POSTED',
        journalType:   $('#lapJournalType').val() || '',
        levelNeraca:   $('#lapLevelNeraca').val() || 5,
        status_wo:     $('#lapStatusWo').val() || '',
        wono:          $('#lapWono').val() || '',
        cabang:        $('#lapCabang').val() || '',
        pemohon:       $('#lapPemohon').val() || '',
        kdcustomer:    $('#lapKdcustomer').val() || '',
        idlocation:    $('#lapIdlocation').val() || ''
    };
}

/* =========================================================
   TARIK DATA → AJAX preview
   ========================================================= */
function tarikData(page) {
    page = page || 1;
    var mode = getMode();

    var jenis      = $('#jenisLaporan').val();
    var tgl        = $('#lapTglRange').val();
    var periode    = $('#lapPeriode').val() || '';
    var docno      = $('#lapDocno').val();
    var idbarang   = $('#lapIdbarang').val();
    var kdsupp     = $('#lapKdsupplier').val();
    var cabang     = $('#lapCabang').val();
    var pemohon    = $('#lapPemohon').val();
    var idlocation = $('#lapIdlocation').val();
    var kdcust     = $('#lapKdcustomer').val();
    var wono       = $('#lapWono').val();
    var statusWo   = $('#lapStatusWo').val();
    // kalau LR, pakai input single date
    if (mode.type === 'LR') {
        tgl = $('#lapTglSingle').val();
    }

    var filterKhusus = (mode.type === 'PP') ? idbarang
                    : (mode.type === 'SO' || mode.type === 'PJ') ? kdcust
                    : (mode.type === 'MB' || mode.type === 'AM' || mode.type === 'KS' || mode.type === 'PB' || mode.type === 'PNM' || mode.type === 'PMK') ? idbarang
                    : (mode.type === 'MC' || mode.type === 'UP' || mode.type === 'PSP' || mode.type === 'BP' || mode.type === 'ARP' || mode.type === 'UPG') ? kdcust
                    : (mode.type === 'HN') ? (kdcust || kdsupp)
                    : (mode.type === 'MS' || mode.type === 'PH' || mode.type === 'UH' || mode.type === 'PSH') ? kdsupp
                    : kdsupp;

    var modeBolehKosong = (mode.type === 'MB' || mode.type === 'MS' || mode.type === 'MC' || mode.type === 'UH' || mode.type === 'UP' || mode.type === 'UPG' || mode.type === 'HN' || mode.type === 'BH');

// validasi khusus LR: tanggal wajib
    if (mode.type === 'LR' && !tgl) {
        Swal.fire({ icon: 'warning', title: 'Tanggal wajib diisi.' });
        return;
    }

    if (!modeBolehKosong && !tgl && !docno && !filterKhusus && !cabang && !pemohon && !periode) {
        Swal.fire({ icon: 'warning', title: 'Filter Kosong', text: 'Minimal isi salah satu filter.' });
        return;
    }

    lapState.perpage = parseInt($('#perpageSelect').val()) || 25;

    $('#btnTarikData').prop('disabled', true)
        .html('<i class="fa fa-spinner fa-spin"></i> Memuat...');
    $('#' + mode.bodyId).html(
        '<tr><td colspan="' + mode.colspan + '" class="text-center text-muted">Memuat data...</td></tr>'
    );

    $.ajax({
        url: mode.previewUrl,
        type: 'POST',
        dataType: 'json',
        data: $.extend(lapFilterParams(), {
            page:    page,
            perpage: lapState.perpage
        }),
        success: function (res) {
            if (!res || res.status !== 'ok') {
                Swal.fire('Error', 'Gagal memuat data.', 'error');
                return;
            }
            lapState.page      = res.page;
            lapState.totalPage = res.total_page;
            lapState.total     = res.total;
            lapState.inited    = true;

            renderPreview(res.data, res.page, res.perpage, mode);
            renderPager(res.page, res.total_page);
            if (mode.type === 'UH') {
                renderRingkasanUH(res.ringkasan);
            }
            if (mode.type === 'UP') {
                renderRingkasanUP(res.ringkasan);
            }
            if (mode.type === 'UPG') {
                renderRingkasanUPG(res.ringkasan);
            }
            if (mode.type === 'HN') {
                renderRingkasanHN(res.ringkasan);
            }
            if (mode.type === 'BP') {
                renderRingkasanBP(res.ringkasan);
            }
            if (mode.type === 'KB') {
                renderRingkasanKB(res.ringkasan);
            }
            if (mode.type === 'NS') {
                renderRingkasanNS(res.ringkasan);
            }
            if (mode.type === 'JT') {
                renderRingkasanJT(res.ringkasan);
            }
            if (mode.type === 'PRJ') {
                renderRingkasanPRJ(res.ringkasan, res.periode);
            }
            if (mode.type === 'ARP') {
                renderRingkasanARP(res.ringkasan, res.periode);
            }
            $('#previewInfo').text(
                'Total ' + res.total.toLocaleString('id-ID') + ' baris — ' +
                'halaman ' + res.page + ' dari ' + (res.total_page || 1)
            );

            $('#previewWrapper').slideDown(150);
            $('#btnCetakExcel').prop('disabled', false);
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            Swal.fire('Error', 'Terjadi kesalahan saat memuat data.', 'error');
        },
        complete: function () {
            $('#btnTarikData').prop('disabled', false)
                .html('<i class="fa fa-search"></i> Tarik Data');
        }
    });
}

/* =========================================================
   RENDER TABEL — PP / PO / VPO
   ========================================================= */
/* =========================================================
   DEEP-LINK: Posisi Barang -> Kartu Stock (tab baru)
   Filter tanggal/cabang mengikuti halaman posisi, gudang + batch
   mengikuti baris yang diklik.
   ========================================================= */
function buildKartuStockUrl(r) {
    var qs  = new URLSearchParams();
    var tgl = $('#lapTglRange').val() || '';
    var cab = ((r.job_kode || $('#lapCabang').val() || '') + '').trim();

    if (tgl) qs.set('tglrange', tgl);
    if (cab) qs.set('cabang', cab);
    if (r.idlocation) qs.set('idlocation', r.idlocation);
    if (r.idbarang)   qs.set('idbarang', r.idbarang);

    /* batch selalu dikirim (termasuk kosong) agar persis baris yang diklik */
    qs.set('batch', (r.batch || '') + '');
    qs.set('nmbarang', (r.nmbarang || '') + '');
    qs.set('nmlocation', (r.nmlocation || '') + '');
    qs.set('auto', '1');

    return HOST_URL + 'report/trans/kartustock?' + qs.toString();
}

function renderPreview(rows, page, perpage, mode) {
    var bodyId = mode.bodyId;
    window._lastLRParent = null;   // ← TAMBAHKAN BARIS INI
    if (!rows || rows.length === 0) {
        $('#' + bodyId).html(
            '<tr><td colspan="' + mode.colspan + '" class="text-center text-muted">Tidak ada data sesuai filter.</td></tr>'
        );
        return;
    }

    var startNo = ((page - 1) * perpage) + 1;
    var kbNo    = startNo - 1;   // nomor baris mutasi kas/bank (baris saldo awal tanpa nomor)
    var pbNo    = startNo - 1;   // nomor baris posisi barang (baris TOTAL tidak bernomor)
    var amNo    = startNo - 1;   // nomor baris analisa mutasi (baris TOTAL tidak bernomor)
    var ksNo    = startNo - 1;   // nomor baris kartu stock (baris TOTAL tidak bernomor)
    var hnNo    = startNo - 1;   // nomor baris history nota (baris TOTAL tidak bernomor)
    var html = '';

    rows.forEach(function (r, i) {
        
        if (mode.type === 'LPB') {
        /* ---------- PEMBELIAN / PENERIMAAN BARANG: 46 kolom ---------- */
        html += '<tr>' +
            '<td>' + (startNo + i) + '</td>' +
            '<td>' + escapeHtml(r.no_jurnal) + '</td>' +
            '<td>' + escapeHtml(r.tgl_lpb) + '</td>' +
            '<td>' + escapeHtml(r.tgl_jt) + '</td>' +
            '<td>' + escapeHtml(r.currcode) + '</td>' +
            '<td class="text-right">' + fmtNum(r.kurs) + '</td>' +
            '<td>' + escapeHtml(r.kdsupplier) + '</td>' +
            '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
            '<td>' + escapeHtml(r.alamat) + '</td>' +
            '<td>' + escapeHtml(r.kota) + '</td>' +
            '<td>' + escapeHtml(r.kdsalesman) + '</td>' +
            '<td>' + escapeHtml(r.nmsalesman) + '</td>' +
            '<td>' + escapeHtml(r.idbarang) + '</td>' +
            '<td>' + escapeHtml(r.nmbarang) + '</td>' +
            '<td>' + escapeHtml(r.unit) + '</td>' +
            '<td class="text-right">' + fmtNum(r.qty_lpb) + '</td>' +
            '<td class="text-right">' + fmtNum(r.qty_bonus) + '</td>' +
            '<td class="text-right">' + fmtNum(r.nilai_bonus) + '</td>' +
            '<td class="text-right">' + fmtNum(r.nilai_bruto) + '</td>' +
            '<td class="text-right">' + fmtNum(r.nilai_disc) + '</td>' +
            '<td class="text-right">' + fmtNum(r.nilai_pajak) + '</td>' +
            '<td>' + escapeHtml(r.ppn_non) + '</td>' +
            '<td>' + escapeHtml(r.capexno) + '</td>' +
            '<td>' + escapeHtml(r.job) + '</td>' +
            '<td>' + escapeHtml(r.nmjob) + '</td>' +
            '<td>' + escapeHtml(r.nofaktur) + '</td>' +
            '<td class="text-right">' + fmtNum(r.biaya1) + '</td>' +
            '<td class="text-right">' + fmtNum(r.biaya2) + '</td>' +
            '<td>' + escapeHtml(r.idprincipal) + '</td>' +
            '<td>' + escapeHtml(r.nmprincipal) + '</td>' +
            '<td>' + escapeHtml(r.ket_lpb) + '</td>' +
            '<td>' + escapeHtml(r.npwp) + '</td>' +
            '<td>' + escapeHtml(r.batch) + '</td>' +
            '<td>' + escapeHtml(r.tgl_expired) + '</td>' +
            '<td>' + escapeHtml(r.kadar) + '</td>' +
            '<td>' + escapeHtml(r.tgl_lulus) + '</td>' +
            '<td>' + escapeHtml(r.penanggung_jawab) + '</td>' +
            '<td>' + escapeHtml(r.docnopo) + '</td>' +
            '<td>' + escapeHtml(r.docnopp) + '</td>' +
            '<td>' + escapeHtml(r.idjenisproduk) + '</td>' +
            '<td>' + escapeHtml(r.nmjenisproduk) + '</td>' +
            '<td>' + escapeHtml(r.ket_lpbdtl) + '</td>' +
            '<td>' + escapeHtml(r.ket_pp) + '</td>' +
            '<td>' + escapeHtml(r.idcoa_hutang) + '</td>' +
            '<td>' + escapeHtml(r.nmcoa_hutang) + '</td>' +
            '<td>' + escapeHtml(r.tgl_jurnal) + '</td>' +
            '<td class="text-right">' + fmtNum(r.nilai_hutang) + '</td>' +
        '</tr>';
    } else if (mode.type === 'VPO') {
            /* ---------- VOID PO: 19 kolom ---------- */
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.docdate) + '</td>' +
                '<td>' + escapeHtml(r.cabang) + '</td>' +
                '<td>' + escapeHtml(r.kdsupplier) + '</td>' +
                '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
                '<td>' + escapeHtml(r.docnopo) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty) + '</td>' +
                '<td class="text-right">' + fmtNum(r.harga) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai) + '</td>' +
                '<td>' + escapeHtml(r.descriptionpo) + '</td>' +
                '<td>' + escapeHtml(r.descriptionpp) + '</td>' +
                '<td>' + escapeHtml(r.capexno) + '</td>' +
                // '<td>' + escapeHtml(r.status_vp) + '</td>' +
                '<td>' + escapeHtml(r.keterangan_vp) + '</td>' +
                '<td>' + escapeHtml(r.currcode) + '</td>' +
            '</tr>';
        } else if (mode.type === 'PO_HISTORY') {
            /* ---------- PO HISTORY: 17 kolom ---------- */
            var st = (r.status_outstanding || '').toUpperCase();
            var badge = 'secondary';
            if (st === 'FINISH')           badge = 'success';
            else if (st === 'OUTSTANDING') badge = 'warning';
            else if (st === 'CANCEL')      badge = 'danger';

            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docno_po) + '</td>' +
                '<td>' + escapeHtml(r.jurnal) + '</td>' +
                '<td>' + escapeHtml(r.docdate) + '</td>' +
                '<td>' + escapeHtml(r.kdsupplier) + '</td>' +
                '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_realisasi) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai) + '</td>' +
                '<td>' + escapeHtml(r.job) + '</td>' +
                '<td>' + escapeHtml(r.nama_job) + '</td>' +
                '<td class="text-right">' + fmtNum(r.harga_po) + '</td>' +
                '<td>' + escapeHtml(r.ket_item_pp) + '</td>' +
                '<td>' + escapeHtml(r.tgl_kirim) + '</td>' +
                '<td><span class="badge badge-' + badge + '">' + escapeHtml(st) + '</span></td>' +
            '</tr>';
        } else if (mode.type === 'PO') {
            /* ---------- PO: 25 kolom ---------- */
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.docdate) + '</td>' +
                '<td>' + escapeHtml(r.cabang) + '</td>' +
                '<td>' + escapeHtml(r.kdsupplier) + '</td>' +
                '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
                '<td>' + escapeHtml(r.pemohon) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qtybonus) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qtylpb) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qtyvoid) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_proses) + '</td>' +
                '<td class="text-right">' + fmtNum(r.harga) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai) + '</td>' +
                '<td class="text-right">' + fmtNum(r.multidisc) + '</td>' +
                '<td class="text-right">' + fmtNum(r.totaldiscount) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilaipajak) + '</td>' +
                '<td>' + escapeHtml(r.descriptionpo) + '</td>' +
                '<td>' + escapeHtml(r.descriptionpp) + '</td>' +
                '<td>' + escapeHtml(r.status_dtl) + '</td>' +
                '<td>' + escapeHtml(r.status_po) + '</td>' +
                '<td>' + escapeHtml(r.keterangan_po) + '</td>' +
            '</tr>';
        } else if (mode.type === 'PP_HISTORY') {
            /* ---------- PP HISTORY: 17 kolom ---------- */
            var st = (r.status_outstanding || '').toUpperCase();
            var badge = 'secondary';
            if (st === 'FINISH')          badge = 'success';
            else if (st === 'OUTSTANDING') badge = 'warning';
            else if (st === 'CANCEL')      badge = 'danger';

            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docno_pp) + '</td>' +
                '<td>' + escapeHtml(r.jurnal) + '</td>' +
                '<td>' + escapeHtml(r.docdate) + '</td>' +
                '<td>' + escapeHtml(r.userid) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_realisasi) + '</td>' +
                '<td>' + escapeHtml(r.nama_user) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td>' + escapeHtml(r.spec) + '</td>' +
                '<td>' + escapeHtml(r.ket_pp_header) + '</td>' +
                '<td>' + escapeHtml(r.ket_detail) + '</td>' +
                '<td>' + escapeHtml(r.tglpakai) + '</td>' +
                '<td>' + escapeHtml(r.job) + '</td>' +
                '<td><span class="badge badge-' + badge + '">' + escapeHtml(st) + '</span></td>' +
            '</tr>';
        } else if (mode.type === 'SO') {
            /* ---------- BALANCE ORDER: 23 kolom ---------- */
            var custDest = $.trim(r.nmcustomer || '');
            var destName = $.trim(r.customerdestination || '');

            if (destName !== '' && destName.toUpperCase() !== custDest.toUpperCase()) {
                custDest += (custDest !== '' ? ' / ' : '') + destName;
            }

            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.docdate) + '</td>' +
                '<td>' + escapeHtml(custDest) + '</td>' +
                '<td>' + escapeHtml(r.trader) + '</td>' +
                '<td>' + escapeHtml(r.enduser) + '</td>' +
                '<td>' + escapeHtml(r.pocust) + '</td>' +
                '<td>' + escapeHtml(r.ordernumber) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td>' + escapeHtml(r.grade) + '</td>' +
                '<td>' + escapeHtml(r.sizes) + '</td>' +
                '<td class="text-right">' + fmtNum(r.cutlhmm) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_so) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_do) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_pjo) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_realisasi) + '</td>' +
                '<td class="text-right' + (Number(r.balance) < 0 ? ' text-danger' : '') + '">' + fmtNum(r.balance) + '</td>' +
                '<td class="text-right">' + fmtNum(r.harga) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai) + '</td>' +
                '<td>' + escapeHtml(r.job) + '</td>' +
                '<td>' + escapeHtml(r.namajob) + '</td>' +
            '</tr>';
        } else if (mode.type === 'PJ') {
            /* ---------- PENJUALAN: 48 kolom (SO -> DO -> Penjualan -> Penerimaan KB) ---------- */
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.docdate) + '</td>' +
                '<td>' + escapeHtml(r.docnoso) + '</td>' +
                '<td>' + escapeHtml(r.docdate_so) + '</td>' +
                '<td>' + escapeHtml(r.docnodo) + '</td>' +
                '<td>' + escapeHtml(r.docdate_do) + '</td>' +
                '<td>' + escapeHtml(r.docno_penerimaan) + '</td>' +
                '<td>' + escapeHtml(r.tgl_penerimaan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_penerimaan) + '</td>' +
                '<td>' + escapeHtml(r.status) + '</td>' +
                '<td>' + escapeHtml(r.tgljt) + '</td>' +
                '<td>' + escapeHtml(r.currcode) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kurs) + '</td>' +
                '<td>' + escapeHtml(r.kdcustomer) + '</td>' +
                '<td>' + escapeHtml(r.nmcustomer) + '</td>' +
                '<td>' + escapeHtml(r.alamatcustomer) + '</td>' +
                '<td>' + escapeHtml(r.nmkota) + '</td>' +
                '<td>' + escapeHtml(r.kdsalesman) + '</td>' +
                '<td>' + escapeHtml(r.nmsalesman) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.harga) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilaidisc) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilaibruto) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilaipajak) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai) + '</td>' +
                '<td>' + escapeHtml(r.job) + '</td>' +
                '<td>' + escapeHtml(r.namajob) + '</td>' +
                '<td>' + escapeHtml(r.npwp) + '</td>' +
                '<td>' + escapeHtml(r.market) + '</td>' +
                '<td>' + escapeHtml(r.region) + '</td>' +
                '<td>' + escapeHtml(r.idgudang) + '</td>' +
                '<td>' + escapeHtml(r.nmgudang) + '</td>' +
                '<td>' + escapeHtml(r.idspec) + '</td>' +
                '<td>' + escapeHtml(r.keteranganbarang) + '</td>' +
                '<td>' + escapeHtml(r.specbarang) + '</td>' +
                '<td>' + escapeHtml(r.idprincipal) + '</td>' +
                '<td>' + escapeHtml(r.nmprincipal) + '</td>' +
                '<td>' + escapeHtml(r.golongan) + '</td>' +
                '<td>' + escapeHtml(r.jenisproduk) + '</td>' +
                '<td>' + escapeHtml(r.kelompokbarang) + '</td>' +
                '<td>' + escapeHtml(r.desa) + '</td>' +
                '<td>' + escapeHtml(r.kecamatan) + '</td>' +
                '<td>' + escapeHtml(r.wilayah) + '</td>' +
                '<td>' + escapeHtml(r.keteranganpenjualan) + '</td>' +
            '</tr>';
        } else if (mode.type === 'MB') {
            /* ---------- MASTER BARANG: 42 kolom ---------- */
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.minstock) + '</td>' +
                '<td class="text-right">' + fmtNum(r.ppersediaan) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td>' + escapeHtml(r.description) + '</td>' +
                '<td>' + escapeHtml(r.discontinue) + '</td>' +
                '<td>' + escapeHtml(r.inputby) + '</td>' +
                '<td>' + escapeHtml(r.inputdate) + '</td>' +
                '<td>' + escapeHtml(r.idgroup) + '</td>' +
                '<td class="text-right">' + fmtNum(r.berat) + '</td>' +
                '<td class="text-right">' + fmtNum(r.lsize) + '</td>' +
                '<td class="text-right">' + fmtNum(r.psize) + '</td>' +
                '<td class="text-right">' + fmtNum(r.tsize) + '</td>' +
                '<td>' + escapeHtml(r.idtype) + '</td>' +
                '<td>' + escapeHtml(r.idgolonganbarang) + '</td>' +
                '<td>' + escapeHtml(r.idjenisproduk) + '</td>' +
                '<td>' + escapeHtml(r.idkelompokbarang) + '</td>' +
                '<td>' + escapeHtml(r.launchingdate) + '</td>' +
                '<td>' + escapeHtml(r.deflocation) + '</td>' +
                '<td>' + escapeHtml(r.batch) + '</td>' +
                '<td>' + escapeHtml(r.idprincipal) + '</td>' +
                '<td class="text-right">' + fmtNum(r.batasexpdate) + '</td>' +
                '<td>' + escapeHtml(r.fastmoving) + '</td>' +
                '<td>' + escapeHtml(r.withserialno) + '</td>' +
                '<td>' + escapeHtml(r.prksuratjalan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.volume) + '</td>' +
                '<td>' + escapeHtml(r.lokasireff) + '</td>' +
                '<td>' + escapeHtml(r.satuandinkes) + '</td>' +
                '<td>' + escapeHtml(r.konversidinkes) + '</td>' +
                '<td>' + escapeHtml(r.job) + '</td>' +
                '<td>' + escapeHtml(r.approval) + '</td>' +
                '<td>' + escapeHtml(r.tglapproved) + '</td>' +
                '<td>' + escapeHtml(r.approvedby) + '</td>' +
                '<td>' + escapeHtml(r.prkrevenue) + '</td>' +
                '<td>' + escapeHtml(r.prkhpp) + '</td>' +
                '<td>' + escapeHtml(r.prkproduksi) + '</td>' +
                '<td>' + escapeHtml(r.kategoribarang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.gw) + '</td>' +
                '<td>' + escapeHtml(r.kdtax) + '</td>' +
                '<td>' + escapeHtml(r.satuantax) + '</td>' +
            '</tr>';
        } else if (mode.type === 'AM') {
            /* ---------- ANALISA MUTASI: baris TOTAL per barang (hasil UNION) ---------- */
            if (parseInt(r.is_total, 10) === 1) {
                html += '<tr class="font-weight-bold" style="background:#fff200;">' +
                    '<td class="text-center">-</td>' +
                    '<td>TOTAL</td>' +
                    '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                    '<td>' + escapeHtml(r.batch) + '</td>' +
                    '<td>' + escapeHtml(r.unit) + '</td>' +
                    '<td></td>' +
                    '<td></td>' +
                    '<td>TOTAL</td>' +
                    '<td class="text-right">' + fmtNum(r.qty_debet) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.nilai_debet) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.qty_kredit) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.nilai_kredit) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.saldo_qty_akhir) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.saldo_cost_akhir) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.nilai_per_item) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.hpp) + '</td>' +
                    '<td>' + escapeHtml(r.principal) + '</td>' +
                    '<td>' + escapeHtml(r.perkiraan) + '</td>' +
                    '<td>' + escapeHtml(r.nama_perkiraan) + '</td>' +
                '</tr>';
                return;   // baris total tidak menambah nomor urut
            }

            html += '<tr>' +
                '<td>' + (++amNo) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td>' + escapeHtml(r.batch) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td>' + escapeHtml(r.trxdate) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.keterangan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_kredit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_kredit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.saldo_qty_akhir) + '</td>' +
                '<td class="text-right">' + fmtNum(r.saldo_cost_akhir) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_per_item) + '</td>' +
                '<td class="text-right">' + fmtNum(r.hpp) + '</td>' +
                '<td>' + escapeHtml(r.principal) + '</td>' +
                '<td>' + escapeHtml(r.perkiraan) + '</td>' +
                '<td>' + escapeHtml(r.nama_perkiraan) + '</td>' +
            '</tr>';
        } else if (mode.type === 'KS') {
            /* ---------- KARTU STOCK: baris TOTAL per gudang (hasil UNION) ---------- */
            if (parseInt(r.is_total, 10) === 1) {
                html += '<tr class="font-weight-bold" style="background:#fff200;">' +
                    '<td class="text-center">-</td>' +
                    '<td>' + escapeHtml(r.idlocation) + '</td>' +
                    '<td>' + escapeHtml(r.nmgudang) + '</td>' +
                    '<td>TOTAL</td>' +
                    '<td></td>' +
                    '<td></td>' +
                    '<td></td>' +
                    '<td></td>' +
                    '<td>TOTAL</td>' +
                    '<td class="text-right">' + fmtNum(r.qty_debet) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.qty_kredit) + '</td>' +
                    '<td class="text-right"><b>' + fmtNum(r.qty_saldo) + '</b></td>' +
                    '<td>' + escapeHtml(r.job) + '</td>' +
                    '<td></td>' +
                    '<td></td>' +
                    '<td></td>' +
                '</tr>';
                return;   // baris total tidak menambah nomor urut
            }

            html += '<tr>' +
                '<td>' + (++ksNo) + '</td>' +
                '<td>' + escapeHtml(r.idlocation) + '</td>' +
                '<td>' + escapeHtml(r.nmgudang) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td>' + escapeHtml(r.trxdate) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.keterangan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_kredit) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.qty_saldo) + '</b></td>' +
                '<td>' + escapeHtml(r.job) + '</td>' +
                '<td>' + escapeHtml(r.principal) + '</td>' +
                '<td>' + escapeHtml(r.batch) + '</td>' +
                '<td>' + escapeHtml(r.expdate) + '</td>' +
            '</tr>';
        } else if (mode.type === 'PB') {
            /* ---------- POSISI BARANG: baris TOTAL per gudang (hasil UNION) ---------- */
            if (parseInt(r.is_total, 10) === 1) {
                html += '<tr class="font-weight-bold" style="background:#fff200;">' +
                    '<td class="text-center">-</td>' +
                    '<td>TOTAL</td>' +
                    '<td></td>' +
                    '<td></td>' +
                    '<td></td>' +
                    '<td>' + escapeHtml(r.idlocation) + '</td>' +
                    '<td>' + escapeHtml(r.nmlocation) + '</td>' +
                    '<td></td>' +
                    '<td class="text-right">' + fmtNum(r.saldo_awal) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.saldo_akhir) + '</td>' +
                    '<td></td><td></td><td></td><td></td><td></td><td></td><td></td>' +
                '</tr>';
                return;   // baris total tidak menambah nomor urut
            }

            var ksUrl = (r.idbarang ? escapeHtml(buildKartuStockUrl(r)) : '');
            var ksCell = function (val) {
                if (ksUrl === '') {
                    return escapeHtml(val);
                }

                return '<a class="pb-ks-link" href="' + ksUrl + '" target="_blank" rel="noopener" '
                    + 'title="Buka Kartu Stock">' + escapeHtml(val) + '</a>';
            };

            html += '<tr>' +
                '<td>' + (++pbNo) + '</td>' +
                '<td>' + ksCell(r.idbarang) + '</td>' +
                '<td>' + ksCell(r.nmbarang) + '</td>' +
                '<td>' + escapeHtml(r.batch) + '</td>' +
                '<td>' + escapeHtml(r.expdate) + '</td>' +
                '<td>' + escapeHtml(r.idlocation) + '</td>' +
                '<td>' + escapeHtml(r.nmlocation) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.saldo_awal) + '</td>' +
                '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.saldo_akhir) + '</td>' +
                '<td>' + escapeHtml(r.job_kode) + '</td>' +
                '<td>' + escapeHtml(r.namajob) + '</td>' +
                '<td>' + escapeHtml(r.golongan) + '</td>' +
                '<td>' + escapeHtml(r.jenisproduk) + '</td>' +
                '<td>' + escapeHtml(r.kelompok) + '</td>' +
                '<td>' + escapeHtml(r.principal) + '</td>' +
                '<td>' + escapeHtml(r.keteranganbarang) + '</td>' +
                '<td>' + escapeHtml(r.bomdesc) + '</td>' +
            '</tr>';
        } else if (mode.type === 'PNM' || mode.type === 'PMK') {
            /* ---------- PENERIMAAN / PEMAKAIAN BARANG: No + 18 kolom ---------- */
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.tanggal) + '</td>' +
                '<td>' + escapeHtml(r.keterangan) + '</td>' +
                '<td>' + escapeHtml(r.job_kode) + '</td>' +
                '<td>' + escapeHtml(r.idlocation) + '</td>' +
                '<td>' + escapeHtml(r.idcostcenter) + '</td>' +
                '<td>' + escapeHtml(r.nmlocation) + '</td>' +
                '<td>' + escapeHtml(r.nmcostcenter) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty) + '</td>' +
                '<td class="text-center">' + escapeHtml(r.dk) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td>' + escapeHtml(r.batch) + '</td>' +
                '<td>' + escapeHtml(r.expdate) + '</td>' +
                '<td class="text-right">' + fmtNum(r.price) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai) + '</td>' +
                '<td>' + escapeHtml(r.groupbrg) + '</td>' +
            '</tr>';
        } else if (mode.type === 'MS') {
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.kdsupplier) + '</td>' +
                '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
                '<td>' + escapeHtml(r.cp) + '</td>' +
                '<td>' + escapeHtml(r.phone) + '</td>' +
                '<td>' + escapeHtml(r.fax) + '</td>' +
                '<td>' + escapeHtml(r.alamat) + '</td>' +
                '<td>' + escapeHtml(r.kodepos) + '</td>' +
                '<td>' + escapeHtml(r.npwp) + '</td>' +
                '<td>' + escapeHtml(r.keterangan) + '</td>' +
                '<td>' + escapeHtml(r.nmkota) + '</td>' +
                '<td>' + escapeHtml(r.nmmarket) + '</td>' +
                '<td>' + escapeHtml(r.email) + '</td>' +
                '<td>' + escapeHtml(r.jabatan) + '</td>' +
                '<td>' + escapeHtml(r.npkp) + '</td>' +
                '<td class="text-right">' + fmtNum(r.jthtempo) + '</td>' +
            '</tr>';
        } else if (mode.type === 'MC') {
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.kdcustomer) + '</td>' +
                '<td>' + escapeHtml(r.nmcustomer) + '</td>' +
                '<td>' + escapeHtml(r.cp) + '</td>' +
                '<td>' + escapeHtml(r.phone) + '</td>' +
                '<td>' + escapeHtml(r.fax) + '</td>' +
                '<td>' + escapeHtml(r.alamat) + '</td>' +
                '<td>' + escapeHtml(r.kodepos) + '</td>' +
                '<td>' + escapeHtml(r.npwp) + '</td>' +
                '<td>' + escapeHtml(r.keterangan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.plafon) + '</td>' +
                '<td>' + escapeHtml(r.nmkota) + '</td>' +
                '<td>' + escapeHtml(r.nmmarket) + '</td>' +
                '<td>' + escapeHtml(r.blacklist) + '</td>' +
                '<td>' + escapeHtml(r.namanpwp) + '</td>' +
                '<td>' + escapeHtml(r.alamatnpwp) + '</td>' +
                '<td>' + escapeHtml(r.nmkotanpwp) + '</td>' +
                '<td>' + escapeHtml(r.email) + '</td>' +
                '<td>' + escapeHtml(r.jabatan) + '</td>' +
                '<td>' + escapeHtml(r.npkp) + '</td>' +
                '<td>' + escapeHtml(r.grade) + '</td>' +
                '<td>' + escapeHtml(r.koderetur) + '</td>' +
                '<td>' + escapeHtml(r.salesman) + '</td>' +
                '<td>' + escapeHtml(r.kolektor) + '</td>' +
                '<td>' + escapeHtml(r.billto) + '</td>' +
                '<td>' + escapeHtml(r.sendto) + '</td>' +
                '<td>' + escapeHtml(r.statusfpj) + '</td>' +
                '<td class="text-right">' + fmtNum(r.jthtempo) + '</td>' +
                '<td>' + escapeHtml(r.jenisidpembeli) + '</td>' +
                '<td>' + escapeHtml(r.idtkupembeli) + '</td>' +
                '<td>' + escapeHtml(r.namapsa) + '</td>' +
                '<td>' + escapeHtml(r.emailpsa) + '</td>' +
                '<td>' + escapeHtml(r.telppsa) + '</td>' +
                '<td>' + escapeHtml(r.noijinpsa) + '</td>' +
                '<td>' + escapeHtml(r.namaapoteker) + '</td>' +
                '<td>' + escapeHtml(r.kodestra) + '</td>' +
                '<td>' + escapeHtml(r.nosipa) + '</td>' +
                '<td>' + escapeHtml(r.telpapoteker) + '</td>' +
                '<td>' + escapeHtml(r.emailapoteker) + '</td>' +
                '<td>' + escapeHtml(r.alamatapoteker) + '</td>' +
                '<td>' + escapeHtml(r.masaberlakusipa) + '</td>' +
                '<td>' + escapeHtml(r.masaberlakupsa) + '</td>' +
            '</tr>';
        } else if (mode.type === 'PH') {
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docdate) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.harga) + '</td>' +
                '<td>' + escapeHtml(r.currcode) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kurs) + '</td>' +
                '<td>' + escapeHtml(r.keterangan) + '</td>' +
                '<td>' + escapeHtml(r.senddate) + '</td>' +
            '</tr>';
        } else if (mode.type === 'UH') {
            /* ---------- UMUR HUTANG: detail LPB + status + bucket aging ---------- */
            var umur = parseInt(r.umur, 10);
            if (isNaN(umur)) umur = 0;

            var sisa = parseFloat(r.sisa);
            if (isNaN(sisa)) sisa = 0;

            var pct = parseFloat(r.progress);
            if (isNaN(pct) || pct < 0) pct = 0;
            if (pct > 100) pct = 100;

            var rowClass = 'uh-row-safe';
            if (sisa <= 0.005)        rowClass = 'uh-row-lunas';
            else if (umur > 0)        rowClass = 'uh-row-overdue';
            else if (umur >= -7)      rowClass = 'uh-row-soon';

            var badgeBayar = 'uh-badge uh-badge-warning';
            if (r.status_bayar === 'LUNAS')          badgeBayar = 'uh-badge uh-badge-success';
            else if (r.status_bayar === 'SEBAGIAN')  badgeBayar = 'uh-badge uh-badge-info';

            var badgeJt = 'uh-badge uh-badge-secondary';
            if (sisa <= 0.005)          badgeJt = 'uh-badge uh-badge-success';
            else if (umur > 0)          badgeJt = 'uh-badge uh-badge-danger';
            else if (umur >= -7)        badgeJt = 'uh-badge uh-badge-warning';

            var barClass = 'uh-progress-bar';
            if (sisa <= 0.005)      barClass = 'uh-progress-bar uh-progress-green';
            else if (umur > 0)      barClass = 'uh-progress-bar uh-progress-red';

            var tglBayar = uhDate(r.tgl_bayar);

            html += '<tr class="' + rowClass + '">' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.nobukti) + '</td>' +
                '<td>' + escapeHtml(uhDate(r.tgl_doc)) + '</td>' +
                '<td>' + escapeHtml(r.nofaktur) + '</td>' +
                '<td>' + escapeHtml(r.kdsupplier) + '</td>' +
                '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
                '<td class="uh-wrap">' + escapeHtml(r.alamatsupplier) + '</td>' +
                '<td>' + escapeHtml(r.kdprk) + '</td>' +
                '<td>' + escapeHtml(r.nmprk) + '</td>' +
                '<td class="text-center">' + escapeHtml(r.currcode) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kurs) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_hutang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_bayar) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.sisa) + '</b></td>' +
                '<td>' + uhProgressHtml(pct, barClass) + '</td>' +
                '<td>' + escapeHtml(uhDate(r.tgl_jt_supplier)) + '</td>' +
                '<td>' + escapeHtml(uhDate(r.tgl_jt)) + '</td>' +
                '<td class="text-center"><span class="' + badgeBayar + '">' +
                    escapeHtml(r.status_bayar) + '</span></td>' +
                '<td class="text-center"><span class="' + badgeJt + '">' +
                    escapeHtml(r.status_jt) + '</span></td>' +
                '<td class="text-right">' + umur + '</td>' +
                '<td class="text-right">' + fmtNum(r.belum_jt) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_jt_1) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_jt_2) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_jt_3) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_jt_4) + '</td>' +
                '<td>' + escapeHtml(r.no_bukti) + '</td>' +
                '<td>' + escapeHtml(tglBayar) + '</td>' +
                '<td class="uh-wrap">' + escapeHtml(r.keterangan) + '</td>' +
                '</tr>';
        } else if (mode.type === 'UP') {
            var umurUP = parseInt(r.umur, 10);
            if (isNaN(umurUP)) umurUP = 0;
            var rowClsUP = (umurUP > 0) ? 'up-row-late' : '';

            html += '<tr' + (rowClsUP ? ' class="' + rowClsUP + '"' : '') + '>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.kdcustomer) + '</td>' +
                '<td>' + escapeHtml(r.nmcustomer) + '</td>' +
                '<td>' + escapeHtml(r.kdprk) + '</td>' +
                '<td>' + escapeHtml(r.nmprk) + '</td>' +
                '<td>' + escapeHtml(r.docdate) + '</td>' +
                '<td>' + escapeHtml(r.tgljt) + '</td>' +
                '<td>' + escapeHtml(r.dk) + '</td>' +
                '<td>' + escapeHtml(r.keterangan) + '</td>' +
                '<td>' + escapeHtml(r.currcode) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kurs) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_belum_jt) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_jt_1) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_jt_2) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_jt_3) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_jt_4) + '</td>' +
                '<td class="text-right">' + fmtNum(r.umur) + '</td>' +
                '<td>' + escapeHtml(r.kodejob) + '</td>' +
                '<td>' + escapeHtml(r.namajob) + '</td>' +
                '<td>' + escapeHtml(r.alamatcustomer) + '</td>' +
                '<td>' + escapeHtml(r.kotacustomer) + '</td>' +
                '<td>' + escapeHtml(r.kdsalesman) + '</td>' +
                '<td>' + escapeHtml(r.nmsalesman) + '</td>' +
            '</tr>';
        } else if (mode.type === 'HN') {
            /* ---------- HISTORY NOTA (AR/AP): baris nota + pelunasan ----------
               AR : nota = debet, pelunasan = kredit
               AP : nota = kredit, pelunasan = debet
               Baris TOTAL per supplier (is_total = 1) & GRAND TOTAL (2). */
            var isTotalHN = parseInt(r.is_total, 10);
            if (isNaN(isTotalHN)) isTotalHN = 0;

            if (isTotalHN > 0) {
                var lblTotalHN = (isTotalHN === 2) ? 'GRAND TOTAL' : 'TOTAL';
                var kdTotalHN  = (isTotalHN === 2) ? '' : $.trim(r.kdparty || '');
                var nmTotalHN  = (isTotalHN === 2) ? '' : $.trim(r.nmparty || '');

                if (mode.partyLeft) {
                    /* AP: supplier di kolom kiri (grouping per supplier) */
                    html += '<tr class="hn-row-total">' +
                        '<td class="text-center">-</td>' +
                        '<td>' + escapeHtml(kdTotalHN) + '</td>' +
                        '<td>' + escapeHtml(nmTotalHN) + '</td>' +
                        '<td></td>' +
                        '<td>' + lblTotalHN + '</td>' +
                        '<td></td><td></td><td></td><td></td><td></td>' +
                        '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                        '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                        '<td class="text-right hn-saldo"><b>' + fmtNum(r.saldo) + '</b></td>' +
                        '<td></td><td></td><td></td><td></td><td></td>' +
                    '</tr>';
                    return;   // baris total tidak menambah nomor urut
                }

                html += '<tr class="hn-row-total">' +
                    '<td class="text-center">-</td>' +
                    '<td></td>' +
                    '<td>' + lblTotalHN + '</td>' +
                    '<td></td>' +
                    '<td>' + escapeHtml(kdTotalHN) + '</td>' +
                    '<td>' + escapeHtml(nmTotalHN) + '</td>' +
                    '<td></td><td></td><td></td><td></td>' +
                    '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                    '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                    '<td class="text-right hn-saldo"><b>' + fmtNum(r.saldo) + '</b></td>' +
                    '<td></td><td></td><td></td><td></td><td></td>' +
                '</tr>';
                return;   // baris total tidak menambah nomor urut
            }

            var isNotaHN = (String(r.jenis_baris || '').toUpperCase() === 'NOTA');
            var stHN = isNotaHN ? String(r.status_nota || '').toUpperCase() : '';

            var clsHN = isNotaHN ? 'hn-row-nota' : 'hn-row-bayar';
            if (stHN === 'LUNAS')      clsHN += ' hn-row-lunas';
            else if (stHN === 'BELUM') clsHN += ' hn-row-belum';

            var badgeHN = 'uh-badge uh-badge-secondary';
            if (stHN === 'LUNAS')         badgeHN = 'uh-badge uh-badge-success';
            else if (stHN === 'SEBAGIAN') badgeHN = 'uh-badge uh-badge-info';
            else if (stHN === 'BELUM')    badgeHN = 'uh-badge uh-badge-danger';

            var saldoHN = parseFloat(r.saldo || 0);
            if (isNaN(saldoHN)) saldoHN = 0;

            var debetHN = parseFloat(r.debet || 0);
            if (isNaN(debetHN)) debetHN = 0;

            var kreditHN = parseFloat(r.kredit || 0);
            if (isNaN(kreditHN)) kreditHN = 0;

            var noNotaHN = isNotaHN
                ? escapeHtml(r.nobukti)
                : '&#8627; ' + escapeHtml(r.bukti_pelunasan || '');

            html += '<tr class="' + clsHN + '">' +
                '<td>' + (++hnNo) + '</td>' +
                (mode.partyLeft
                    ? '<td>' + escapeHtml(r.kdparty) + '</td>' +
                      '<td>' + escapeHtml(r.nmparty) + '</td>'
                    : '') +
                '<td>' + escapeHtml(uhDate(r.tgl)) + '</td>' +
                '<td' + (isNotaHN ? '' : ' class="hn-no-nota"') + '>' + noNotaHN + '</td>' +
                '<td>' + (isNotaHN ? '' : escapeHtml(r.no_bukti_bank || '')) + '</td>' +
                (mode.partyLeft
                    ? ''
                    : '<td>' + escapeHtml(r.kdparty) + '</td>' +
                      '<td>' + escapeHtml(r.nmparty) + '</td>') +
                '<td>' + escapeHtml(r.kdprk) + '</td>' +
                '<td>' + escapeHtml(r.nmprk) + '</td>' +
                '<td class="text-center">' + (isNotaHN ? escapeHtml(r.currcode) : '') + '</td>' +
                '<td class="text-right">' + (isNotaHN ? fmtNum(r.kurs) : '') + '</td>' +
                '<td class="text-right">' +
                    (mode.partyLeft
                        ? (kreditHN > 0.004 ? fmtNum(kreditHN) : '')   /* AP: penambahan */
                        : (debetHN  > 0.004 ? fmtNum(debetHN)  : '')) + '</td>' +
                '<td class="text-right">' +
                    (mode.partyLeft
                        ? (debetHN  > 0.004 ? fmtNum(debetHN)  : '')   /* AP: pembayaran */
                        : (kreditHN > 0.004 ? fmtNum(kreditHN) : '')) + '</td>' +
                '<td class="text-right hn-saldo' + (saldoHN <= 0.005 ? ' text-success' : '') + '"><b>' +
                    fmtNum(saldoHN) + '</b></td>' +
                '<td>' + (isNotaHN ? escapeHtml(uhDate(r.tgl_jt)) : '') + '</td>' +
                '<td class="text-right">' + (isNotaHN ? escapeHtml(r.umur) : '') + '</td>' +
                '<td class="text-center">' +
                    (isNotaHN
                        ? '<span class="' + badgeHN + '">' + escapeHtml(r.status_nota) + '</span>'
                        : '') + '</td>' +
                '<td>' + (isNotaHN ? escapeHtml(r.cabang) : '') + '</td>' +
                '<td>' + (isNotaHN ? escapeHtml(r.namajob) : '') + '</td>' +
            '</tr>';
        } else if (mode.type === 'UPG') {
            /* ---------- UMUR PIUTANG GLOBAL: per customer (IDR) ---------- */
            var telatUPG = parseFloat(r.terlambat || 0);
            var rowClsUPG = (telatUPG > 0) ? 'upg-row-late' : '';

            html += '<tr' + (rowClsUPG ? ' class="' + rowClsUPG + '"' : '') + '>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.kdcustomer) + '</td>' +
                '<td>' + escapeHtml(r.nmcustomer) + '</td>' +
                '<td>' + escapeHtml(r.alamatcustomer) + '</td>' +
                '<td>' + escapeHtml(r.kotacustomer) + '</td>' +
                '<td>' + escapeHtml(r.nmsalesman) + '</td>' +
                '<td class="text-right">' + uhInt(r.jml_nota) + '</td>' +
                '<td class="text-right">' + fmtNum(r.belum_jt) + '</td>' +
                '<td class="text-right">' + fmtNum(r.jt_1) + '</td>' +
                '<td class="text-right">' + fmtNum(r.jt_2) + '</td>' +
                '<td class="text-right">' + fmtNum(r.jt_3) + '</td>' +
                '<td class="text-right">' + fmtNum(r.jt_4) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.total_sisa) + '</b></td>' +
                '<td class="text-right">' + fmtNum(r.terlambat) + '</td>' +
                '<td class="text-right">' + escapeHtml(r.umur_maks) + '</td>' +
                '<td class="text-right">' + fmtNum(r.pct_total) + '%</td>' +
            '</tr>';
        } else if (mode.type === 'PSH') {
            /* ---------- POSISI HUTANG: rekap per supplier (sumber Daftar Hutang) ---------- */
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.kdprk) + '</td>' +
                '<td>' + escapeHtml(r.nmprk) + '</td>' +
                '<td>' + escapeHtml(r.kdsupplier) + '</td>' +
                '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
                '<td class="text-right">' + uhInt(r.jml_nota) + '</td>' +
                '<td class="text-center">' + escapeHtml(uhDate(r.tgl_nota_terakhir)) + '</td>' +
                '<td class="text-center">' + escapeHtml(uhDate(r.tgl_jt_terdekat)) + '</td>' +
                '<td class="text-right">' + fmtNum(r.saldo_awal) + '</td>' +
                '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.saldo_akhir) + '</b></td>' +
            '</tr>';
        } else if (mode.type === 'PRJ') {
            /* ---------- PROYEKSI HUTANG: jadwal bayar per periode ---------- */
            var pke  = parseInt(r.periode_ke, 10);
            if (isNaN(pke)) pke = 99;
            var umur = parseInt(r.umur, 10);
            if (isNaN(umur)) umur = 0;

            var rowCls = '';
            if (pke === 0)      rowCls = 'prj-row-late';
            else if (pke === 1) rowCls = 'prj-row-soon';

            var prioritas = (r.prioritas || '').toUpperCase();
            var badgeCls = 'prj-badge prj-badge-rencana';
            if (prioritas === 'KRITIS')      badgeCls = 'prj-badge prj-badge-kritis';
            else if (prioritas === 'TINGGI') badgeCls = 'prj-badge prj-badge-tinggi';
            else if (prioritas === 'SEGERA') badgeCls = 'prj-badge prj-badge-segera';

            var rentang = '';
            if (r.periode_mulai && r.periode_selesai) {
                rentang = uhDate(r.periode_mulai) + ' s/d ' + uhDate(r.periode_selesai);
            } else if (r.periode_selesai) {
                rentang = 's/d ' + uhDate(r.periode_selesai);
            }

            html += '<tr' + (rowCls ? ' class="' + rowCls + '"' : '') + '>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.kdsupplier) + '</td>' +
                '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
                '<td>' + escapeHtml(r.nobukti) + '</td>' +
                '<td>' + escapeHtml(r.nofaktur) + '</td>' +
                '<td>' + escapeHtml(uhDate(r.tgl_doc)) + '</td>' +
                '<td>' + escapeHtml(uhDate(r.tgl_jt)) + '</td>' +
                '<td class="text-right">' + umur + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_hutang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_bayar) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.sisa) + '</b></td>' +
                '<td class="text-right">' + fmtNum(r.sisa_idr) + '</td>' +
                '<td title="' + escapeHtml(rentang) + '">' + escapeHtml(r.periode_label) +
                    (rentang ? '<br><small class="text-muted">' + escapeHtml(rentang) + '</small>' : '') + '</td>' +
                '<td class="text-center"><span class="' + badgeCls + '">' +
                    escapeHtml(r.prioritas) + '</span></td>' +
                '<td>' + escapeHtml(r.cabang) + '</td>' +
                '</tr>';
        } else if (mode.type === 'ARP') {
            /* ---------- PROYEKSI PIUTANG: jadwal terima per periode ---------- */
            var pkeA = parseInt(r.periode_ke, 10);
            if (isNaN(pkeA)) pkeA = 99;
            var umurA = parseInt(r.umur, 10);
            if (isNaN(umurA)) umurA = 0;

            var rowClsA = '';
            if (pkeA === 0)      rowClsA = 'prj-row-late';
            else if (pkeA === 1) rowClsA = 'prj-row-soon';

            var priorA = (r.prioritas || '').toUpperCase();
            var badgeA = 'prj-badge prj-badge-rencana';
            if (priorA === 'KRITIS')      badgeA = 'prj-badge prj-badge-kritis';
            else if (priorA === 'TINGGI') badgeA = 'prj-badge prj-badge-tinggi';
            else if (priorA === 'SEGERA') badgeA = 'prj-badge prj-badge-segera';

            var rentangA = '';
            if (r.periode_mulai && r.periode_selesai) {
                rentangA = uhDate(r.periode_mulai) + ' s/d ' + uhDate(r.periode_selesai);
            } else if (r.periode_selesai) {
                rentangA = 's/d ' + uhDate(r.periode_selesai);
            }

            html += '<tr' + (rowClsA ? ' class="' + rowClsA + '"' : '') + '>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.kdcustomer) + '</td>' +
                '<td>' + escapeHtml(r.nmcustomer) + '</td>' +
                '<td>' + escapeHtml(r.nobukti) + '</td>' +
                '<td>' + escapeHtml(r.nofaktur) + '</td>' +
                '<td>' + escapeHtml(uhDate(r.tgl_doc)) + '</td>' +
                '<td>' + escapeHtml(uhDate(r.tgl_jt)) + '</td>' +
                '<td class="text-right">' + umurA + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_piutang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.nilai_bayar) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.sisa) + '</b></td>' +
                '<td class="text-right">' + fmtNum(r.sisa_idr) + '</td>' +
                '<td title="' + escapeHtml(rentangA) + '">' + escapeHtml(r.periode_label) +
                    (rentangA ? '<br><small class="text-muted">' + escapeHtml(rentangA) + '</small>' : '') + '</td>' +
                '<td class="text-center"><span class="' + badgeA + '">' +
                    escapeHtml(r.prioritas) + '</span></td>' +
                '<td>' + escapeHtml(r.cabang) + '</td>' +
                '</tr>';
        } else if (mode.type === 'BH') {
            /* ---------- BUKU PEMBANTU HUTANG: rekap per supplier ---------- */
            var saldoAkhirBH = parseFloat(r.saldo_akhir || 0);
            if (isNaN(saldoAkhirBH)) saldoAkhirBH = 0;

            /* kolom aging = umur hutang (hari): jumlah umur LPB yang masih bersisa */
            var umurAgingBH = parseInt(r.umur_aging, 10);
            if (isNaN(umurAgingBH)) umurAgingBH = 0;

            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.kdsupplier) + '</td>' +
                '<td>' + escapeHtml(r.nmsupplier) + '</td>' +
                '<td class="text-center">' + escapeHtml(r.currcode || 'IDR') + '</td>' +
                '<td class="text-right">' + fmtNum(r.saldo_awal) + '</td>' +
                '<td class="text-right">' + fmtNum(r.penambahan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.pembayaran) + '</td>' +
                '<td class="text-right' + (saldoAkhirBH <= 0.005 ? ' text-success' : '') +
                    '"><b>' + fmtNum(saldoAkhirBH) + '</b></td>' +
                '<td class="text-right" title="Total umur (hari) seluruh LPB yang masih bersisa">' +
                    '<b>' + umurAgingBH + '</b></td>' +
                '</tr>';
        } else if (mode.type === 'BP') {
            /* ---------- BUKU PEMBANTU PIUTANG: saldo awal + mutasi + saldo ---------- */
            var isAwalBP = (parseInt(r.is_awal, 10) === 0);
            var rowClsBP = '';
            if (isAwalBP) rowClsBP = 'bp-row-awal';
            else if ((r.jenis || '').toUpperCase() === 'PENERIMAAN') rowClsBP = 'bp-row-bayar';

            html += '<tr' + (rowClsBP ? ' class="' + rowClsBP + '"' : '') + '>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + (isAwalBP ? '' : escapeHtml(uhDate(r.tgl))) + '</td>' +
                '<td>' + escapeHtml(r.kdcustomer) + '</td>' +
                '<td>' + escapeHtml(r.nmcustomer) + '</td>' +
                '<td>' + escapeHtml(r.kdprk) + '</td>' +
                '<td>' + escapeHtml(r.nmprk) + '</td>' +
                '<td class="text-center">' + escapeHtml(r.jenis) + '</td>' +
                '<td>' + escapeHtml(r.bukti) + '</td>' +
                '<td>' + escapeHtml(r.nofaktur) + '</td>' +
                '<td class="bp-wrap">' + escapeHtml(r.keterangan) + '</td>' +
                '<td class="text-center">' + escapeHtml(r.currcode) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kurs) + '</td>' +
                '<td>' + escapeHtml(uhDate(r.tgl_jt)) + '</td>' +
                '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.saldo) + '</b></td>' +
                '<td>' + escapeHtml(r.cabang) + '</td>' +
                '</tr>';
        } else if (mode.type === 'PSP') {
            /* ---------- POSISI PIUTANG (AR): 10 kolom ---------- */
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.kdprk) + '</td>' +
                '<td>' + escapeHtml(r.nmprk) + '</td>' +
                '<td>' + escapeHtml(r.currcode) + '</td>' +
                '<td>' + escapeHtml(r.kdcustomer) + '</td>' +
                '<td>' + escapeHtml(r.nmcustomer) + '</td>' +
                '<td class="text-right">' + fmtNum(r.saldo_awal) + '</td>' +
                '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.saldo_akhir) + '</b></td>' +
            '</tr>';
        }  else if (mode.type === 'WO') {
            /* ---------- LAPORAN WO: 16 kolom ---------- */

            // tentukan class warna berdasarkan jenis transaksi
            var rowClass = '';
            var jt = (r.jenis_transaksi || '').toUpperCase();
            if (jt.indexOf('TEORITIS') !== -1)              rowClass = 'row-teoritis';
            else if (jt.indexOf('MATERIAL RELEASE') !== -1) rowClass = 'row-matrelease';
            else if (jt.indexOf('BPNM') !== -1)             rowClass = 'row-bpnm';
            else if (jt.indexOf('PENERIMAAN') !== -1)       rowClass = 'row-penerimaanbp';

            var dkClass = (r.dk === 'D') ? 'text-primary' : 'text-danger';

            html += '<tr class="' + rowClass + '">' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.wono) + '</td>' +
                '<td>' + escapeHtml(r.bomno) + '</td>' +
                '<td>' + escapeHtml(r.keterangan_bom) + '</td>' +
                '<td>' + escapeHtml(r.batchno || r.spec) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty) + '</td>' +
                '<td class="text-center ' + dkClass + '"><b>' + escapeHtml(r.dk) + '</b></td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.hrg_stdcost) + '</td>' +
                '<td>' + escapeHtml(r.jns) + '</td>' +
                '<td>' + escapeHtml(r.finish_date) + '</td>' +
                '<td>' + escapeHtml(r.status_wo) + '</td>' +
                '<td>' + escapeHtml(r.jenis_transaksi) + '</td>' +
                '<td>' + escapeHtml(r.docno_realisasi) + '</td>' +
                '</tr>';
        } else if (mode.type === 'BB') {
            /* ---------- BUKU BESAR DETAIL: 9 kolom ---------- */
            // Tanggal buku besar ditampilkan dengan format DD/MM/YYYY
            var tglBB = r.docdate || '';
            if (/^\d{2}-\d{2}-\d{4}$/.test(tglBB)) {
                var partsBB = tglBB.split('-');
                tglBB = partsBB[0] + '/' + partsBB[1] + '/' + partsBB[2];
            } else if (/^\d{4}-\d{2}-\d{2}/.test(tglBB)) {
                var pBB = tglBB.substring(0, 10).split('-');
                tglBB = pBB[2] + '/' + pBB[1] + '/' + pBB[0];
            }

            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.nmprk) + '</td>' +
                '<td>' + escapeHtml(r.kdprk) + '</td>' +
                '<td>' + escapeHtml(tglBB) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.keterangan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                '<td>' + escapeHtml(r.namajobchild) + '</td>' +
                '</tr>';
        } else if (mode.type === 'KB') {
            /* ---------- KAS & BANK DETAIL: 13 kolom ---------- */
            var isAwalKB = (parseInt(r.is_awal, 10) === 0);
            var rowClsKB = '';
            if (isAwalKB) rowClsKB = 'kb-row-awal';
            else if (Number(r.debet || 0) > 0) rowClsKB = 'kb-row-masuk';

            if (!isAwalKB) kbNo++;

            html += '<tr' + (rowClsKB ? ' class="' + rowClsKB + '"' : '') + '>' +
                '<td class="text-center">' + (isAwalKB ? '' : kbNo) + '</td>' +
                '<td>' + escapeHtml(r.kdprk) + '</td>' +
                '<td>' + escapeHtml(r.nmprk) + '</td>' +
                '<td class="text-center">' + escapeHtml(r.currcode) + '</td>' +
                '<td class="text-center">' + escapeHtml(uhDate(r.tgl)) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.journal_type) + '</td>' +
                '<td>' + escapeHtml(r.ref_docno) + '</td>' +
                '<td class="kb-wrap">' + escapeHtml(r.keterangan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.saldo) + '</b></td>' +
                '<td>' + escapeHtml(r.cabang) + '</td>' +
                '</tr>';
        } else if (mode.type === 'NS') {
            /* ---------- NERACA SALDO - LEVEL: 9 kolom ---------- */
            var lvlNS = parseInt(r.level, 10) || 0;
            var rowClsNS = '';
            if (lvlNS > 0 && lvlNS <= 2)            rowClsNS = 'ns-row-group';
            else if (r.kelompok === 'LABA RUGI')    rowClsNS = 'ns-row-laba-rugi';

            /* Saldo Awal & Saldo Akhir disajikan NET:
               debet = positif, kredit = negatif (tanpa kolom D/K terpisah) */
            html += '<tr' + (rowClsNS ? ' class="' + rowClsNS + '"' : '') + '>' +
                '<td>' + escapeHtml(r.idcoa) + '</td>' +
                '<td class="ns-wrap">' + escapeHtml(r.nmcoa) + '</td>' +
                '<td class="text-center">' + escapeHtml(r.induk) + '</td>' +
                '<td class="text-right">' + fmtNum(r.saldo_awal_net) + '</td>' +
                '<td class="text-right">' + fmtNum(r.mutasi_debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.mutasi_kredit) + '</td>' +
                '<td class="text-right"><b>' + fmtNum(r.saldo_akhir_net) + '</b></td>' +
                '<td class="text-center">' + lvlNS + '</td>' +
                '<td>' + escapeHtml(r.job) + '</td>' +
                '</tr>';
        } else if (mode.type === 'JT') {
            /* ---------- JURNAL TRANSAKSI: 16 kolom ---------- */
            var statusJT = (r.status || '').toUpperCase();
            var rowClsJT = '';
            if (statusJT === 'CANCELLED')                       rowClsJT = 'jt-row-cancelled';
            else if (r.cek_balance === 'TIDAK BALANCE')          rowClsJT = 'jt-row-unbalance';

            var cekClsJT = (r.cek_balance === 'BALANCE') ? 'text-success' : 'text-danger';
            var stsClsJT = (statusJT === 'POSTED') ? 'text-success' : 'text-danger';

            html += '<tr' + (rowClsJT ? ' class="' + rowClsJT + '"' : '') + '>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td class="text-center">' + escapeHtml(r.jurnal_id) + '</td>' +
                '<td class="text-center">' + escapeHtml(uhDate(r.tgl)) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.journal_type) + '</td>' +
                '<td>' + escapeHtml(r.module) + '</td>' +
                '<td>' + escapeHtml(r.ref_docno) + '</td>' +
                '<td>' + escapeHtml(r.idcoa) + '</td>' +
                '<td>' + escapeHtml(r.nmcoa) + '</td>' +
                '<td class="jt-wrap">' + escapeHtml(r.keterangan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.debet) + '</td>' +
                '<td class="text-right">' + fmtNum(r.kredit) + '</td>' +
                '<td>' + escapeHtml(r.cabang) + '</td>' +
                '<td class="text-center">' + escapeHtml(r.currcode) + '</td>' +
                '<td class="' + stsClsJT + '"><b>' + escapeHtml(r.status) + '</b></td>' +
                '<td class="' + cekClsJT + '"><b>' + escapeHtml(r.cek_balance) + '</b></td>' +
                '</tr>';
        } else if (mode.type === 'LR') {
            /* ---------- LABA RUGI: 7 kolom ---------- */
            // Beri class row-parent hanya pada baris PERTAMA tiap grup parent
            var isNewParent = (r.parent !== window._lastLRParent);
            window._lastLRParent = r.parent;
            var rowClass = isNewParent ? 'row-parent' : '';

            html += '<tr class="' + rowClass + '">' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.parent) + '</td>' +
                '<td>' + escapeHtml(r.description) + '</td>' +
                '<td class="text-right">' + fmtNum(r.bulan_lalu) + '</td>' +
                '<td class="text-right">' + fmtNum(r.bulan_berjalan) + '</td>' +
                '<td class="text-right">' + fmtNum(r.tahun_berjalan) + '</td>' +
                '<td>' + escapeHtml(r.job) + '</td>' +
                '</tr>';
        }
        else {
            /* ---------- PP OUTSTANDING: 15 kolom ---------- */
            html += '<tr>' +
                '<td>' + (startNo + i) + '</td>' +
                '<td>' + escapeHtml(r.docno) + '</td>' +
                '<td>' + escapeHtml(r.docdate) + '</td>' +
                '<td>' + escapeHtml(r.cabang) + '</td>' +
                '<td>' + escapeHtml(r.pemohon) + '</td>' +
                '<td>' + escapeHtml(r.idbarang) + '</td>' +
                '<td>' + escapeHtml(r.nmbarang) + '</td>' +
                '<td>' + escapeHtml(r.unit) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qtypo) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qtyvoid) + '</td>' +
                '<td class="text-right">' + fmtNum(r.qty_proses) + '</td>' +
                '<td>' + escapeHtml(r.description) + '</td>' +
                '<td>' + escapeHtml(r.capexno) + '</td>' +
                '<td>' + escapeHtml(r.keterangan_pp) + '</td>' +
            '</tr>';
        }
    });

    $('#' + bodyId).html(html);
}

/* =========================================================
   RENDER PAGER
   ========================================================= */
function renderPager(page, totalPage) {
    var html = '';
    if (totalPage <= 1) {
        $('#pagerPP').html('');
        return;
    }
    var prevDis = (page <= 1) ? 'disabled' : '';
    var nextDis = (page >= totalPage) ? 'disabled' : '';

    html += '<li class="page-item ' + prevDis + '"><a class="page-link" href="javascript:void(0)" onclick="gotoPage(' + (page - 1) + ')">&laquo;</a></li>';

    var start = Math.max(1, page - 3);
    var end   = Math.min(totalPage, start + 6);
    start     = Math.max(1, end - 6);

    if (start > 1) {
        html += '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="gotoPage(1)">1</a></li>';
        if (start > 2) html += '<li class="page-item disabled"><span class="page-link">…</span></li>';
    }
    for (var i = start; i <= end; i++) {
        var active = (i === page) ? 'active' : '';
        html += '<li class="page-item ' + active + '"><a class="page-link" href="javascript:void(0)" onclick="gotoPage(' + i + ')">' + i + '</a></li>';
    }
    if (end < totalPage) {
        if (end < totalPage - 1) html += '<li class="page-item disabled"><span class="page-link">…</span></li>';
        html += '<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="gotoPage(' + totalPage + ')">' + totalPage + '</a></li>';
    }

    html += '<li class="page-item ' + nextDis + '"><a class="page-link" href="javascript:void(0)" onclick="gotoPage(' + (page + 1) + ')">&raquo;</a></li>';

    $('#pagerPP').html(html);
}

function gotoPage(p) {
    if (p < 1 || (lapState.totalPage > 0 && p > lapState.totalPage)) return;
    tarikData(p);
}

function changePerpage() {
    lapState.page = 1;
    if (lapState.inited) tarikData(1);
}

/* =========================================================
   HELPERS
   ========================================================= */
function escapeHtml(s) {
    if (s === null || s === undefined) return '';
    return String(s)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

// function fmtNum(v) {
//     if (v === null || v === undefined || v === '') return '0';
//     var n = parseFloat(v);
//     if (isNaN(n)) return v;
//     return n.toLocaleString('id-ID');
// }

function fmtNum(v) {
    if (v === null || v === undefined || v === '') return '0,00';
    var n = parseFloat(v);
    if (isNaN(n)) return v;
    // Menambahkan 2 angka desimal di belakang koma
    return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/* =========================================================
   UMUR HUTANG — PROGRESS BAR & KARTU RINGKASAN (REMINDER)
   ========================================================= */
function uhNum(v) {
    var n = parseFloat(v);
    if (isNaN(n)) n = 0;
    return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function uhInt(v) {
    var n = parseInt(v, 10);
    if (isNaN(n)) n = 0;
    return n.toLocaleString('id-ID');
}

function uhDate(v) {
    if (!v) return '';
    var s = String(v).substring(0, 10);
    var p = s.split('-');
    if (p.length === 3) {
        // YYYY-MM-DD / YYYY-MM-DD HH:MM:SS  ->  DD/MM/YYYY
        if (p[0].length === 4) return p[2] + '/' + p[1] + '/' + p[0];
        // DD-MM-YYYY  ->  DD/MM/YYYY
        return p[0] + '/' + p[1] + '/' + p[2];
    }
    return s;
}

function uhProgressHtml(pct, barClass) {
    var p = parseFloat(pct);
    if (isNaN(p) || p < 0) p = 0;
    if (p > 100) p = 100;
    return '<div class="uh-progress" title="' + p.toFixed(2) + '%">' +
               '<div class="' + barClass + '" style="width:' + p + '%"></div>' +
           '</div>' +
           '<small class="uh-progress-text">' + p.toFixed(2) + '%</small>';
}

function renderRingkasanPRJ(ring, periode) {
    if (!ring) return;

    $('#prjTotalSisa').text(uhNum(ring.total_sisa_idr));
    $('#prjTotalSisaSub').text(
        uhInt(ring.jml_buku) + ' buku · ' + uhInt(ring.jml_supplier) + ' supplier'
    );

    $('#prjTerlambat').text(uhNum(ring.total_terlambat));
    $('#prjDalamHorizon').text(uhNum(ring.total_dalam_horizon));
    $('#prjLuarHorizon').text(uhNum(ring.total_luar_horizon));

    $('#prjDalamHorizonSub').text('jatuh tempo ≤ horizon');
    $('#prjLuarHorizonSub').text('belum masuk rencana bayar');

    /* pita periode */
    var html = '';
    if (periode && periode.length) {
        $.each(periode, function (idx, p) {
            var cls = 'prj-periode-item';
            if (parseInt(p.periode_ke, 10) === 0) cls += ' late';
            else if (parseInt(p.periode_ke, 10) === 1) cls += ' warn';
            else if (String(p.periode_label).toUpperCase().indexOf('LUAR') !== -1) cls += ' over';

            var rentang = '';
            if (p.periode_mulai && p.periode_selesai) {
                rentang = uhDate(p.periode_mulai) + ' s/d ' + uhDate(p.periode_selesai);
            } else if (p.periode_selesai) {
                rentang = 's/d ' + uhDate(p.periode_selesai);
            }

            html += '<div class="' + cls + '">' +
                        '<span>' + escapeHtml(p.periode_label) + '</span>' +
                        '<b>' + uhNum(p.sisa_idr) + '</b>' +
                        '<small>' + uhInt(p.jml_buku) + ' buku' +
                            (rentang ? ' · ' + escapeHtml(rentang) : '') + '</small>' +
                    '</div>';
        });
    }
    $('#prjPeriode').html(html);

    $('#prjRingkasan').slideDown(150);
}

function renderRingkasanARP(ring, periode) {
    if (!ring) return;

    $('#prjTotalSisa').text(uhNum(ring.total_sisa_idr));
    $('#prjTotalSisaSub').text(
        uhInt(ring.jml_invoice) + ' invoice · ' + uhInt(ring.jml_customer) + ' customer'
    );

    $('#prjTerlambat').text(uhNum(ring.total_terlambat));
    $('#prjDalamHorizon').text(uhNum(ring.total_dalam_horizon));
    $('#prjLuarHorizon').text(uhNum(ring.total_luar_horizon));

    $('#prjDalamHorizonSub').text('jatuh tempo ≤ horizon');
    $('#prjLuarHorizonSub').text('belum masuk rencana terima');

    /* pita periode */
    var html = '';
    if (periode && periode.length) {
        $.each(periode, function (idx, p) {
            var cls = 'prj-periode-item';
            if (parseInt(p.periode_ke, 10) === 0) cls += ' late';
            else if (parseInt(p.periode_ke, 10) === 1) cls += ' warn';
            else if (String(p.periode_label).toUpperCase().indexOf('LUAR') !== -1) cls += ' over';

            var rentang = '';
            if (p.periode_mulai && p.periode_selesai) {
                rentang = uhDate(p.periode_mulai) + ' s/d ' + uhDate(p.periode_selesai);
            } else if (p.periode_selesai) {
                rentang = 's/d ' + uhDate(p.periode_selesai);
            }

            html += '<div class="' + cls + '">' +
                        '<span>' + escapeHtml(p.periode_label) + '</span>' +
                        '<b>' + uhNum(p.sisa_idr) + '</b>' +
                        '<small>' + uhInt(p.jml_buku) + ' invoice' +
                            (rentang ? ' · ' + escapeHtml(rentang) : '') + '</small>' +
                    '</div>';
        });
    }
    $('#prjPeriode').html(html);

    $('#prjRingkasan').slideDown(150);
}


function renderRingkasanHN(ring) {
    if (!ring) return;

    $('#hnTotalNilai').text(uhNum(ring.total_nilai));
    $('#hnTotalBayar').text(uhNum(ring.total_bayar));
    $('#hnTotalSisa').text(uhNum(ring.total_sisa));
    $('#hnStatus').text(
        'Lunas ' + uhInt(ring.jml_lunas) +
        ' / Sebagian ' + uhInt(ring.jml_sebagian) +
        ' / Belum ' + uhInt(ring.jml_belum)
    );
    $('#hnJml').text(uhInt(ring.jml_nota));

    $('#hnRingkasan').slideDown(150);
}


function renderRingkasanBP(ring) {
    if (!ring) return;

    $('#bpSaldoAwal').text(uhNum(ring.total_saldo_awal));
    $('#bpTotalDebet').text(uhNum(ring.total_debet));
    $('#bpTotalKredit').text(uhNum(ring.total_kredit));
    $('#bpSaldoAkhir').text(uhNum(ring.total_saldo_akhir));
    $('#bpJml').text(uhInt(ring.jml_customer) + ' / ' + uhInt(ring.jml_baris));

    $('#bpRingkasan').slideDown(150);
}

function renderRingkasanKB(ring) {
    if (!ring) return;

    $('#kbSaldoAwal').text(uhNum(ring.total_saldo_awal));
    $('#kbTotalDebet').text(uhNum(ring.total_debet));
    $('#kbTotalKredit').text(uhNum(ring.total_kredit));
    $('#kbSaldoAkhir').text(uhNum(ring.total_saldo_akhir));
    $('#kbJml').text(uhInt(ring.jml_akun) + ' / ' + uhInt(ring.jml_baris));

    $('#kbRingkasan').slideDown(150);
}

function renderRingkasanJT(ring) {
    if (!ring) return;

    $('#jtTotalDebet').text(uhNum(ring.total_debet));
    $('#jtTotalKredit').text(uhNum(ring.total_kredit));
    $('#jtSelisih').text(uhNum(ring.selisih));
    $('#jtJurnal').text(uhInt(ring.jml_jurnal));
    $('#jtBaris').text(uhInt(ring.jml_baris));
    $('#jtTidakBalance').text(uhInt(ring.jml_tidak_balance));

    var balance = (typeof ring.jurnal_balance !== 'undefined')
                ? !!ring.jurnal_balance
                : ((Math.abs(parseFloat(ring.selisih) || 0) < 0.005)
                    && (parseInt(ring.jml_tidak_balance, 10) || 0) === 0);
    $('#jtStatus')
        .text(balance ? 'BALANCE' : 'TIDAK BALANCE')
        .removeClass('text-success text-danger')
        .addClass(balance ? 'text-success' : 'text-danger');

    $('#jtRingkasan').slideDown(150);
}

function renderRingkasanNS(ring) {
    if (!ring) return;

    $('#nsAwalDebet').text(uhNum(ring.total_saldo_awal_debet));
    $('#nsAwalKredit').text(uhNum(ring.total_saldo_awal_kredit));
    $('#nsMutasiDebet').text(uhNum(ring.total_mutasi_debet));
    $('#nsMutasiKredit').text(uhNum(ring.total_mutasi_kredit));
    $('#nsAkhirDebet').text(uhNum(ring.total_saldo_akhir_debet));
    $('#nsAkhirKredit').text(uhNum(ring.total_saldo_akhir_kredit));
    $('#nsSelisih').text(uhNum(ring.selisih_akhir));

    var balance = (Math.abs(parseFloat(ring.selisih_akhir) || 0) < 0.005);
    $('#nsStatus')
        .text(balance ? 'BALANCE' : 'TIDAK BALANCE')
        .removeClass('text-success text-danger')
        .addClass(balance ? 'text-success' : 'text-danger');

    $('#nsJml').text(
        uhInt(ring.jml_akun) + ' akun · ' +
        uhInt(ring.jml_belum_klasifikasi) + ' belum klasifikasi'
    );

    $('#nsRingkasan').slideDown(150);
}

function renderRingkasanUH(ring) {
    if (!ring) return;

    var pct = parseFloat(ring.progress);
    if (isNaN(pct)) pct = 0;
    if (pct > 100) pct = 100;
    if (pct < 0) pct = 0;

    var bukuOutstanding = parseInt(ring.jml_buku || 0, 10) - parseInt(ring.jml_lunas || 0, 10);
    if (bukuOutstanding < 0) bukuOutstanding = 0;

    $('#uhTotalHutang').text(uhNum(ring.total_hutang));
    $('#uhTotalHutangSub').text(uhInt(ring.jml_buku) + ' buku · IDR ' + uhNum(ring.total_hutang_idr));

    $('#uhTotalBayar').text(uhNum(ring.total_bayar));
    $('#uhBarBayar').css('width', pct + '%');
    $('#uhTotalBayarSub').text(pct.toFixed(2) + '% dari total hutang');

    $('#uhTotalSisa').text(uhNum(ring.total_sisa_idr));
    $('#uhTotalSisaSub').text('IDR · ' + uhInt(bukuOutstanding) + ' buku outstanding');

    $('#uhTerlambat').text(uhNum(ring.total_terlambat));
    $('#uhTerlambatSub').text(
        uhInt(ring.jml_terlambat) + ' buku · maks ' + uhInt(ring.umur_maks) + ' hari'
    );

    $('#uhBucket0').text(uhNum(ring.total_belum_jt));
    $('#uhBucket1').text(uhNum(ring.total_jt_1));
    $('#uhBucket2').text(uhNum(ring.total_jt_2));
    $('#uhBucket3').text(uhNum(ring.total_jt_3));
    $('#uhBucket4').text(uhNum(ring.total_jt_4));

    $('#uhRingkasan').slideDown(150);
}

function renderRingkasanUP(ring) {
    if (!ring) return;

    $('#upTotalSisa').text(uhNum(ring.total_sisa));
    $('#upBelumJt').text(uhNum(ring.total_belum_jt));
    $('#upJt1').text(uhNum(ring.total_jt_1));
    $('#upJt2').text(uhNum(ring.total_jt_2));
    $('#upJt3').text(uhNum(ring.total_jt_3));
    $('#upJt4').text(uhNum(ring.total_jt_4));
    $('#upJml').text(
        uhInt(ring.jml_invoice) + ' / ' + uhInt(ring.jml_customer) + ' / ' + uhInt(ring.umur_maks)
    );

    $('#upRingkasan').slideDown(150);
}

function renderRingkasanUPG(ring) {
    if (!ring) return;

    $('#upgTotalSisa').text(uhNum(ring.total_sisa));
    $('#upgBelumJt').text(uhNum(ring.total_belum_jt));
    $('#upgJt1').text(uhNum(ring.total_jt_1));
    $('#upgJt2').text(uhNum(ring.total_jt_2));
    $('#upgJt3').text(uhNum(ring.total_jt_3));
    $('#upgJt4').text(uhNum(ring.total_jt_4));
    $('#upgTerlambat').text(uhNum(ring.total_terlambat));
    $('#upgJml').text(uhInt(ring.jml_customer) + ' / ' + uhInt(ring.jml_nota));

    $('#upgRingkasan').slideDown(150);
}


/* =========================================================
   SUBMIT EXCEL
   ========================================================= */
function submitLaporan() {
    if (!lapState.inited) {
        Swal.fire('Info', 'Silakan Tarik Data terlebih dahulu.', 'info');
        return false;
    }

    var jenis = $('#jenisLaporan').val();
    if (!jenis) {
        Swal.fire('Error', 'Jenis laporan tidak dikenal.', 'error');
        return false;
    }

    Swal.fire({
        icon: 'question',
        title: 'Cetak Excel?',
        html: 'Akan mengekspor <b>' + lapState.total.toLocaleString('id-ID') + '</b> baris sesuai filter.<br>Lanjutkan?',
        showCancelButton: true,
        confirmButtonText: 'Ya, Cetak',
        cancelButtonText: 'Batal'
    }).then(function (r) {
        if (!r.isConfirmed) return;
        $('#formLaporanParam').submit();
        Swal.fire({
            icon: 'success',
            title: 'Sedang mengunduh...',
            text: 'File Excel akan segera terunduh.',
            timer: 2000,
            showConfirmButton: false
        });
    });

    return false;
}

/* =========================================================
   RESET
   ========================================================= */
function resetLaporanParam() {
    var form = document.getElementById('formLaporanParam');
    if (form) form.reset();

    // Reset select2
    $('#lapIdbarang').val(null).trigger('change');
    $('#lapKdsupplier').val(null).trigger('change');
    $('#lapCabang').val(null).trigger('change');
    $('#lapKdcustomer').val(null).trigger('change');
    $('#lapTglRange').val('');
    // Reset periode (laporan hutang, format YYYYMM) — kembali ke bulan berjalan
    var defaultPeriode = $('#lapPeriode').data('default') || '';
    if (defaultPeriode) {
        $('#lapPeriode').val(defaultPeriode);
        // sinkronkan date picker periode bila aktif (Tempusdominus)
        if (window.moment && $.fn.datetimepicker && $('#lapPeriode').data('datetimepicker')) {
            $('#lapPeriode').datetimepicker('date', moment(defaultPeriode, 'YYYYMM'));
        }
    }
// Reset tanggal single untuk LR — kembali ke default (akhir bulan)
    var defaultLRDate = $('#lapTglSingle').data('default') || '';
    $('#lapTglSingle').val(defaultLRDate);
    $('#lapIdlocation').val(null).trigger('change');
    $('#lapDocno').val('');
    $('#lapKdprk').val(null).trigger('change');
    // Kembalikan rentang tanggal default (jika view menyediakan)
    var defaultRange = $('#lapTglRange').data('default') || '';
    if (defaultRange) $('#lapTglRange').val(defaultRange);
    $('#lapJenisKasBank').val('');
    $('#lapInterval').val('30');
    $('#lapStatusHutang').val('OUTSTANDING');
    $('#lapStatusJurnal').val('POSTED');
    $('#uhRingkasan').hide();
    $('#upRingkasan').hide();
    $('#upgRingkasan').hide();
    $('#bpRingkasan').hide();
    $('#hnRingkasan').hide();
    $('#kbRingkasan').hide();
    $('#nsRingkasan').hide();
    $('#jtRingkasan').hide();
    $('#lapLevelNeraca').val('5');
    $('#lapJournalType').val('');
    $('#prjRingkasan').hide();

    // Reset filter header tabel (Excel-style) bila ada
    $('#bbColFilters').val('');
    if (typeof bbColFilterResetAll === 'function') bbColFilterResetAll();

    // Reset state
    lapState = { page: 1, perpage: 25, totalPage: 0, total: 0, inited: false };

    var mode = getMode();
    $('#previewWrapper').hide();
    $('#' + mode.bodyId).html(
        '<tr><td colspan="' + mode.colspan + '" class="text-center text-muted">Belum ada data.</td></tr>'
    );
    $('#pagerPP').html('');
    $('#previewInfo').text('-');
    $('#btnCetakExcel').prop('disabled', true);

    /* Buku pembantu hutang & piutang: filter utama hanya periode dan nilainya
       selalu ada (default bulan berjalan), jadi setelah reset data default
       langsung ditarik lagi supaya halaman kembali ke kondisi awal. */
    if ((mode.type === 'BH' || mode.type === 'BP') && $('#lapPeriode').val()) {
        tarikData(1);
    }
}

/* =========================================================
   INIT — Select2, Daterangepicker
   ========================================================= */
var laporanSelect2Init = false;

$(function () {
    if (laporanSelect2Init) return;
    laporanSelect2Init = true;

    var jenis = $('#jenisLaporan').val() || '';
    var isPO  = (jenis === 'outstanding_po' || jenis === 'history_po');
    var isLPB = (jenis === 'lpb');
    var isVPO = (jenis === 'void_po');
    var isPP  = !isPO && !isVPO && !isLPB;

    /* --- Daterangepicker --- */
    $('#lapTglRange').daterangepicker({
        autoUpdateInput: false,
        locale: { cancelLabel: 'Clear', format: 'DD-MM-YYYY' }
    });
    $('#lapTglRange').on('apply.daterangepicker', function (ev, picker) {
        $(this).val(
            picker.startDate.format('DD-MM-YYYY') + ' - ' +
            picker.endDate.format('DD-MM-YYYY')
        );
    });
    $('#lapTglRange').on('cancel.daterangepicker', function () {
        $(this).val('');
    });

    /* =====================================================
    Select2 ID Barang — hanya untuk PP & MASTER BARANG
    ===================================================== */
    if ((isPP || jenis === 'masterbarang' || jenis === 'analisamutasi') && $('#lapIdbarang').length) {
        var defaultInitialGroupBrng = '';
        $('#lapIdbarang').select2({
            placeholder: "Choose Your Item List",
            dropdownParent: $(document.body),
            allowClear: true,
            width: '100%',
            minimumInputLength: 2,
            ajax: {
                url: HOST_URL + 'api/globalmodule/list_item',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _search_: params.term,
                        _page_: params.page,
                        _draw_: true,
                        _start_: 1,
                        _perpage_: 2,
                        _paramglobal_: defaultInitialGroupBrng,
                        _parameterx_: defaultInitialGroupBrng,
                        term: params.term,
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return {
                        results: data.items,
                        pagination: { more: (params.page * 30) < data.total_count }
                    };
                },
                cache: false
            },
            escapeMarkup: function (markup) { return markup; },
            templateResult: formatItem,
            templateSelection: formatItemSelection
        });
    }

    /* =====================================================
    Select2 Supplier — untuk PO & VOID PO
    ===================================================== */
    if ((isPO || isVPO || isLPB || jenis === 'mastersupplier' || jenis === 'poharian' || jenis === 'umurhutang' || jenis === 'posisihutang' || jenis === 'bukuhutang' || jenis === 'proyeksihutang' || jenis === 'historynotahutang') && $('#lapKdsupplier').length) {
        var defaultInitialSupplier = '';
        $('#lapKdsupplier').select2({
            dropdownParent: $(document.body),
            placeholder: "Type / Choose Supplier",
            allowClear: true,
            width: '100%',
            minimumInputLength: 2,
            ajax: {
                url: HOST_URL + 'api/globalmodule/list_supplier_new',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _search_: params.term,
                        _page_: params.page,
                        _draw_: true,
                        _start_: 1,
                        _perpage_: 2,
                        _paramglobal_: defaultInitialSupplier,
                        _parameterx_: defaultInitialSupplier,
                        term: params.term,
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return {
                        results: data.items,
                        pagination: { more: (params.page * 30) < data.total_count }
                    };
                },
                cache: false
            },
            escapeMarkup: function (markup) { return markup; },
            templateResult: formatSupplier,
            templateSelection: formatSupplierSelection
        });
    }


    /* =====================================================
    Select2 Customer — untuk Sales Order
    ===================================================== */
    if ((jenis === 'salesorder' || jenis === 'penjualan' || jenis === 'mastercustomer' || jenis === 'umurpiutang' || jenis === 'umurpiutangglobal' || jenis === 'posisipiutang' || jenis === 'bukupiutang' || jenis === 'proyeksipiutang' || jenis === 'historynotapiutang') && $('#lapKdcustomer').length) {
        var defaultInitialCustomer = '';
        $('#lapKdcustomer').select2({
            dropdownParent: $(document.body),
            placeholder: "Type / Choose Customer",
            allowClear: true,
            width: '100%',
            ajax: {
                url: HOST_URL + 'api/globalmodule/list_customer',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _search_: params.term,
                        _page_: params.page,
                        _draw_: true,
                        _start_: 1,
                        _perpage_: 2,
                        _paramglobal_: defaultInitialCustomer,
                        _parameterx_: defaultInitialCustomer,
                        term: params.term,
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return {
                        results: data.items,
                        pagination: { more: (params.page * 30) < data.total_count }
                    };
                },
                cache: false
            },
            escapeMarkup: function (markup) { return markup; },
            templateResult: formatCustomer,
            templateSelection: formatCustomerSelection
        });
    }

    /* =====================================================
    Select2 COA — untuk Umur Hutang & Umur Piutang
    ===================================================== */
    if ((jenis === 'umurhutang' || jenis === 'umurpiutang' || jenis === 'umurpiutangglobal' || jenis === 'posisihutang' || jenis === 'posisipiutang' || jenis === 'bukubesar' || jenis === 'kasbankdetail' || jenis === 'jurnaltransaksi' || jenis === 'bukuhutang' || jenis === 'bukupiutang' || jenis === 'proyeksihutang' || jenis === 'proyeksipiutang' || jenis === 'historynotapiutang' || jenis === 'historynotahutang') && $('#lapKdprk').length) {
        var defaultInitialCOA = '';
        $('#lapKdprk').select2({
            dropdownParent: $(document.body),
            placeholder: "Type / Choose Perkiraan",
            allowClear: true,
            width: '100%',
            minimumInputLength: 2,
            ajax: {
                url: HOST_URL + 'api/globalmodule/list_coa',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _search_: params.term,
                        _page_: params.page,
                        _draw_: true,
                        _start_: 1,
                        _perpage_: 2,
                        _paramglobal_: defaultInitialCOA,
                        _parameterx_: defaultInitialCOA,
                        term: params.term,
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return {
                        results: data.items,
                        pagination: { more: (params.page * 30) < data.total_count }
                    };
                },
                cache: false
            },
            escapeMarkup: function (markup) { return markup; },
            templateResult: formatCOA,
            templateSelection: formatCOASelection
        });
    }

    /* =====================================================
    Select2 Gudang — untuk Kartu Stock
    ===================================================== */
    if ((jenis === 'kartustock' || jenis === 'posisibrg' || jenis === 'pnmbrng' || jenis === 'pmkbrng') && $('#lapIdlocation').length) {
        var defaultInitialLocation = '';

        $('#lapIdlocation').select2({
            dropdownParent: $(document.body),
            placeholder: " -- Pilih Gudang -- ",
            allowClear: true,
            width: '100%',
            maximumSelectionLength: 1,
            multiple: false,
            ajax: {
                url: HOST_URL + 'api/globalmodule/list_mlocation',   // <-- pakai ini
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _search_: params.term,
                        _page_: params.page,
                        _draw_: true,
                        _start_: 1,
                        _perpage_: 2,
                        _paramglobal_: defaultInitialLocation,
                        _parameterx_: defaultInitialLocation,
                        term: params.term,
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return {
                        results: data.items,
                        pagination: { more: (params.page * 30) < data.total_count }
                    };
                },
                cache: true
            },
            escapeMarkup: function (markup) { return markup; },
            templateResult: formatLocation,
            templateSelection: formatLocationSelection
        });
    }

    /* =====================================================
       Select2 Cabang — untuk semua laporan
       ===================================================== */
    if ($('#lapCabang').length) {
        var defaultInitialBranch = '';
        $('#lapCabang').select2({
            dropdownParent: $(document.body),
            placeholder: "Type / Choose your Branch",
            allowClear: true,
            width: '100%',
            multiple: false,
            ajax: {
                url: HOST_URL + 'api/globalmodule/list_branchjob',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _search_: params.term,
                        _page_: params.page,
                        _draw_: true,
                        _start_: 1,
                        _perpage_: 2,
                        _paramglobal_: defaultInitialBranch,
                        _parameterx_: defaultInitialBranch,
                        term: params.term,
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;
                    return {
                        results: data.items,
                        pagination: { more: (params.page * 30) < data.total_count }
                    };
                },
                cache: false
            },
            escapeMarkup: function (markup) { return markup; },
            templateResult: formatBranch,
            templateSelection: formatBranchSelection
        });
    }





    // =====================================================
    // EVENT LISTENER GLOBAL (Agar tombol di View berfungsi)
    // =====================================================
    $('#btnTarikData').off('click').on('click', function() {
        tarikData(1);
    });

    $('#perpageSelect').off('change').on('change', function() {
        changePerpage();
    });

    $('#btnCetakExcel').off('click').on('click', function() {
        submitLaporan();
    });






});

/* =========================================================
   FORMAT HELPER
   ========================================================= */
function formatItem(repo) {
    if (repo.loading) return repo.text;
    return "<div class='select2-result-repository__description'>" +
           repo.idbarang + "   <i class='fa fa-circle-o'></i>   " +
           repo.nmbarang + "</div>";
}
function formatItemSelection(repo) {
    return repo.idbarang || repo.text;
}

function formatBranch(repo) {
    if (repo.loading) return repo.text;
    return "<div class='select2-result-repository__description'>" +
           repo.idbranch + "   <i class='fa fa-circle-o'></i>   " +
           repo.nmbranch + "</div>";
}
function formatBranchSelection(repo) {
    return repo.nmbranch || repo.text;
}

function formatSupplier(repo) {
    if (repo.loading) return repo.text;
    return "<div class='select2-result-repository__description'>" +
           repo.kdsupplier + "   <i class='fa fa-circle-o'></i>   " +
           repo.nmsupplier + "</div>";
}
function formatSupplierSelection(repo) {
    return repo.nmsupplier || repo.text;
}

function formatCustomer(repo) {
    if (repo.loading) return repo.text;
    return "<div class='select2-result-repository__description'>" +
           repo.kdcustomer + "   <i class='fa fa-circle-o'></i>   " +
           repo.nmcustomer + "</div>";
}
function formatCustomerSelection(repo) {
    return repo.nmcustomer || repo.text;
}

function formatLocation(repo) {
    if (repo.loading) return repo.text;
    return "<div class='select2-result-repository__description'>" +
           repo.idlocation + "   <i class='fa fa-circle-o'></i>   " +
           repo.nmlocation + "</div>";
}
function formatLocationSelection(repo) {
    return repo.nmlocation || repo.text;
}

function formatCOA(repo) {
    if (repo.loading) return repo.text;
    var kd = repo.idcoa || repo.id || repo.kdprk || '';
    var nm = repo.nmcoa || repo.nmprk || '';
    return "<div class='select2-result-repository__description'>" +
           escapeHtml(kd) + "   <i class='fa fa-circle-o'></i>   " +
           escapeHtml(nm) + "</div>";
}
function formatCOASelection(repo) {
    // API list_coa mengembalikan idcoa / nmcoa (fallback ke kdprk / nmprk)
    var kd = repo.idcoa || repo.id || repo.kdprk || '';
    var nm = repo.nmcoa || repo.nmprk || '';
    if (kd !== '' && nm !== '') return kd + ' - ' + nm;
    return nm || kd || repo.text;
}

/* =========================================================
   FILTER HEADER (EXCEL-STYLE) UNTUK SEMUA LAPORAN
   ---------------------------------------------------------
   Peta: jenisLaporan -> daftar key kolom sesuai urutan <th>.
   null = kolom tidak bisa difilter (mis. kolom No / kolom gabungan).
   Laporan yang sudah punya filter header sendiri di view-nya
   (Kartu Stock, Posisi/Penerimaan/Pemakaian Barang, Analisa Mutasi,
   Buku Besar) tidak didaftarkan di sini.
   ========================================================= */
var LAP_HEADER_FILTER_KEYS = {
    'outstanding': [
        null, 'docno', 'docdate', 'cabang', 'pemohon', 'idbarang', 'nmbarang', 'unit',
        'qty', 'qtypo', 'qtyvoid', 'qty_proses', 'description', 'capexno', 'keterangan_pp'
    ],
    'history': [
        null, 'docno_pp', 'jurnal', 'docdate', 'userid', 'idbarang', 'qty', 'qty_realisasi',
        'nama_user', 'nmbarang', 'unit', 'spec', 'ket_pp_header', 'ket_detail',
        'tglpakai', 'job', 'status_outstanding'
    ],
    'outstanding_po': [
        null, 'docno', 'docdate', 'cabang', 'kdsupplier', 'nmsupplier', 'pemohon', 'idbarang',
        'nmbarang', 'unit', 'qty', 'qtybonus', 'qtylpb', 'qtyvoid', 'qty_proses', 'harga',
        'nilai', 'multidisc', 'totaldiscount', 'nilaipajak', 'descriptionpo', 'descriptionpp',
        'keterangan_po'
    ],
    'history_po': [
        null, 'docno_po', 'jurnal', 'docdate', 'kdsupplier', 'nmsupplier', 'idbarang',
        'nmbarang', 'qty', 'qty_realisasi', 'unit', 'nilai', 'job', 'nama_job', 'harga_po',
        'ket_item_pp', 'tgl_kirim', 'status_outstanding'
    ],
    'void_po': [
        null, 'docno', 'docdate', 'cabang', 'kdsupplier', 'nmsupplier', 'docnopo', 'idbarang',
        'nmbarang', 'unit', 'qty', 'harga', 'nilai', 'descriptionpo', 'descriptionpp',
        'capexno', 'keterangan_vp', 'currcode'
    ],
    'lpb': [
        null, 'no_jurnal', 'tgl_lpb', 'tgl_jt', 'currcode', 'kurs', 'kdsupplier', 'nmsupplier',
        'alamat', 'kota', 'kdsalesman', 'nmsalesman', 'idbarang', 'nmbarang', 'unit',
        'qty_lpb', 'qty_bonus', 'nilai_bonus', 'nilai_bruto', 'nilai_disc', 'nilai_pajak',
        'ppn_non', 'capexno', 'job', 'nmjob', 'nofaktur', 'biaya1', 'biaya2', 'idprincipal',
        'nmprincipal', 'ket_lpb', 'npwp', 'batch', 'tgl_expired', 'kadar', 'tgl_lulus',
        'penanggung_jawab', 'docnopo', 'docnopp', 'idjenisproduk', 'nmjenisproduk',
        'ket_lpbdtl', 'ket_pp', 'idcoa_hutang', 'nmcoa_hutang', 'tgl_jurnal', 'nilai_hutang'
    ],
    'salesorder': [
        null, 'docno', 'docdate', null, 'trader', 'enduser', 'pocust', 'ordernumber',
        'idbarang', 'nmbarang', 'grade', 'sizes', 'cutlhmm', 'unit', 'qty_so', 'qty_do',
        'qty_pjo', 'qty_realisasi', 'balance', 'harga', 'nilai', 'job', 'namajob'
    ],
    'penjualan': [
        null, 'docno', 'docdate', 'docnoso', 'docdate_so', 'docnodo', 'docdate_do',
        'docno_penerimaan', 'tgl_penerimaan', 'nilai_penerimaan', 'status', 'tgljt',
        'currcode', 'kurs', 'kdcustomer', 'nmcustomer', 'alamatcustomer', 'nmkota',
        'kdsalesman', 'nmsalesman', 'idbarang', 'nmbarang', 'qty', 'unit', 'harga',
        'nilaidisc', 'nilaibruto', 'nilaipajak', 'nilai', 'job', 'namajob', 'npwp',
        'market', 'region', 'idgudang', 'nmgudang', 'idspec', 'keteranganbarang',
        'specbarang', 'idprincipal', 'nmprincipal', 'golongan', 'jenisproduk',
        'kelompokbarang', 'desa', 'kecamatan', 'wilayah', 'keteranganpenjualan'
    ],
    'masterbarang': [
        null, 'idbarang', 'nmbarang', 'minstock', 'ppersediaan', 'unit', 'description',
        'discontinue', 'inputby', 'inputdate', 'idgroup', 'berat', 'lsize', 'psize', 'tsize',
        'idtype', 'idgolonganbarang', 'idjenisproduk', 'idkelompokbarang', 'launchingdate',
        'deflocation', 'batch', 'idprincipal', 'batasexpdate', 'fastmoving', 'withserialno',
        'prksuratjalan', 'volume', 'lokasireff', 'satuandinkes', 'konversidinkes', 'job',
        'approval', 'tglapproved', 'approvedby', 'prkrevenue', 'prkhpp', 'prkproduksi',
        'kategoribarang', 'gw', 'kdtax', 'satuantax'
    ],
    'mastercustomer': [
        null, 'kdcustomer', 'nmcustomer', 'cp', 'phone', 'fax', 'alamat', 'kodepos', 'npwp',
        'keterangan', 'plafon', 'nmkota', 'nmmarket', 'blacklist', 'namanpwp', 'alamatnpwp',
        'nmkotanpwp', 'email', 'jabatan', 'npkp', 'grade', 'koderetur', 'salesman',
        'kolektor', 'billto', 'sendto', 'statusfpj', 'jthtempo', 'jenisidpembeli',
        'idtkupembeli', 'namapsa', 'emailpsa', 'telppsa', 'noijinpsa', 'namaapoteker',
        'kodestra', 'nosipa', 'telpapoteker', 'emailapoteker', 'alamatapoteker',
        'masaberlakusipa', 'masaberlakupsa'
    ],
    'mastersupplier': [
        null, 'kdsupplier', 'nmsupplier', 'cp', 'phone', 'fax', 'alamat', 'kodepos', 'npwp',
        'keterangan', 'nmkota', 'nmmarket', 'email', 'jabatan', 'npkp', 'jthtempo'
    ],
    'poharian': [
        null, 'docdate', 'docno', 'nmbarang', 'nmsupplier', 'qty', 'unit', 'harga',
        'currcode', 'kurs', 'keterangan', 'senddate'
    ],
    'umurhutang': [
        null, 'nobukti', 'tgl_doc', 'nofaktur', 'kdsupplier', 'nmsupplier', 'alamatsupplier',
        'kdprk', 'nmprk', 'currcode', 'kurs', 'nilai_hutang', 'nilai_bayar', 'sisa', null,
        'tgl_jt_supplier', 'tgl_jt', 'status_bayar', 'status_jt', 'umur', 'belum_jt',
        'nilai_jt_1', 'nilai_jt_2', 'nilai_jt_3', 'nilai_jt_4', 'no_bukti', 'tgl_bayar',
        'keterangan'
    ],
    'umurpiutang': [
        null, 'docno', 'kdcustomer', 'nmcustomer', 'kdprk', 'nmprk', 'docdate', 'tgljt',
        'dk', 'keterangan', 'currcode', 'kurs', 'nilai', 'nilai_belum_jt', 'nilai_jt_1',
        'nilai_jt_2', 'nilai_jt_3', 'nilai_jt_4', 'umur', 'kodejob', 'namajob',
        'alamatcustomer', 'kotacustomer', 'kdsalesman', 'nmsalesman'
    ],

    'umurpiutangglobal': [
        null, 'kdcustomer', 'nmcustomer', 'alamatcustomer', 'kotacustomer', 'nmsalesman',
        'jml_nota', 'belum_jt', 'jt_1', 'jt_2', 'jt_3', 'jt_4', 'total_sisa', 'terlambat',
        'umur_maks', 'pct_total'
    ],
    'historynotapiutang': [
        null, 'tgl', 'nobukti', 'no_bukti_bank', 'kdparty', 'nmparty', 'kdprk', 'nmprk',
        'currcode', 'kurs', 'debet', 'kredit', 'saldo', 'tgl_jt', 'umur', 'status_nota',
        'cabang', 'namajob'
    ],
    'historynotahutang': [
        null, 'kdparty', 'nmparty', 'tgl', 'nobukti', 'no_bukti_bank', 'kdprk', 'nmprk',
        'currcode', 'kurs', 'kredit', 'debet', 'saldo', 'tgl_jt', 'umur', 'status_nota',
        'cabang', 'namajob'
    ],
    'posisihutang': [
        null, 'kdprk', 'nmprk', 'kdsupplier', 'nmsupplier', 'jml_nota', 'tgl_nota_terakhir',
        'tgl_jt_terdekat', 'saldo_awal', 'debet', 'kredit', 'saldo_akhir'
    ],
    'posisipiutang': [
        null, 'kdprk', 'nmprk', 'currcode', 'kdcustomer', 'nmcustomer', 'saldo_awal',
        'debet', 'kredit', 'saldo_akhir'
    ],
    'bukuhutang': [
        null, 'kdsupplier', 'nmsupplier', 'currcode', 'saldo_awal', 'penambahan',
        'pembayaran', 'saldo_akhir', 'umur_aging'
    ],
    'bukupiutang': [
        null, 'tgl', 'kdcustomer', 'nmcustomer', 'kdprk', 'nmprk', 'jenis', 'bukti',
        'nofaktur', 'keterangan', 'currcode', 'kurs', 'tgl_jt', 'debet', 'kredit', 'saldo',
        'cabang'
    ],
    'proyeksihutang': [
        null, 'kdsupplier', 'nmsupplier', 'nobukti', 'nofaktur', 'tgl_doc', 'tgl_jt', 'umur',
        'nilai_hutang', 'nilai_bayar', 'sisa', 'sisa_idr', 'periode_label', 'prioritas', 'cabang'
    ],
    'proyeksipiutang': [
        null, 'kdcustomer', 'nmcustomer', 'nobukti', 'nofaktur', 'tgl_doc', 'tgl_jt', 'umur',
        'nilai_piutang', 'nilai_bayar', 'sisa', 'sisa_idr', 'periode_label', 'prioritas', 'cabang'
    ],
    'laporanwo': [
        null, 'wono', 'bomno', 'keterangan_bom', 'batchno', 'idbarang', 'nmbarang', 'qty',
        'dk', 'unit', 'hrg_stdcost', 'jns', 'finish_date', 'status_wo', 'jenis_transaksi',
        'docno_realisasi'
    ],
    'kasbankdetail': [
        null, 'kdprk', 'nmprk', 'currcode', 'tgl', 'docno', 'journal_type', 'ref_docno',
        'keterangan', 'debet', 'kredit', 'saldo', 'cabang'
    ],
    'neracasaldo': [
        'idcoa', 'nmcoa', 'induk', 'saldo_awal_net', 'mutasi_debet', 'mutasi_kredit',
        'saldo_akhir_net', 'level', 'job'
    ],
    'jurnaltransaksi': [
        null, 'jurnal_id', 'tgl', 'docno', 'journal_type', 'module', 'ref_docno', 'idcoa',
        'nmcoa', 'keterangan', 'debet', 'kredit', 'cabang', 'currcode', 'status', 'cek_balance'
    ],
    'labarugi': [
        null, 'parent', 'description', 'bulan_lalu', 'bulan_berjalan', 'tahun_berjalan', 'job'
    ]
};

/* Muat komponen filter header bila belum ada di halaman */
function lapLoadReportColFilter(cb) {
    if (window.ReportColFilter) return cb();

    var s = document.createElement('script');
    s.src = HOST_URL + 'assets/pagejs/report/reportcolfilter.js';
    s.onload = cb;
    (document.body || document.head).appendChild(s);
}

/* Pasang filter header otomatis pada tabel preview laporan */
$(function () {
    if (!$('#jenisLaporan').length) return;

    var jenis = $('#jenisLaporan').val() || 'outstanding';
    var keys  = LAP_HEADER_FILTER_KEYS[jenis];
    if (!keys) return;                       // laporan sudah punya filter sendiri

    var mode   = getMode();
    var $table = $('#' + mode.bodyId).closest('table');
    if (!$table.length) return;
    if ($table.find('thead th[data-cf]').length) return;

    var tableId = $table.attr('id');
    if (!tableId) return;

    lapLoadReportColFilter(function () {
        window.lapColFilter = new ReportColFilter({
            table:    '#' + tableId,
            hidden:   '#bbColFilters',
            keys:     keys,
            endpoint: mode.previewUrl,
            extraData: function () { return lapFilterParams(); },
            onApply:  function () { tarikData(1); }
        });
    });
});
