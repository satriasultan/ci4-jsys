<?php
/*
Controller Persediaan.js */

namespace App\Controllers\Persediaan;

use App\Controllers\BaseController;
use App\Traits\BranchScopeTrait;

// guard: pastikan trait scope cabang selalu ter-load (hindari "Trait not found")
require_once APPPATH . 'Traits/BranchScopeTrait.php';

class Persediaan extends BaseController
{
    use BranchScopeTrait;

    public function perintah_transfer()
    {
        $data['title']="SPK Transfers Lokasi";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.1'; $versirelease='I.Q.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.Q.A.1'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }
        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_persediaan->q_tmp_transfer_spk_mst($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        $data['periodeTutup'] = false;
        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            $data['periodeTutup'] = true;
            $data['periodeInfo']  = [
                'periode'    => trim($dtlPeriode['periode']),
                'keterangan' => trim($dtlPeriode['keterangan']),
            ];
        }
        /* ===================================================== */

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('persediaan/trans/clearSpkTransfers');
            $urlnext = base_url('persediaan/trans/addSPKtransfers');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.Q.A.1';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('/persediaan/transfer/v_spk_transfer',$data);
    }

    function addSPKtransfers(){
        /* Penambahan Squence */
        $data['title']="Input Perintah Transfer";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.1'; $versirelease='I.Q.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.Q.A.1'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }

        $param = " and trim(inputby)='$nama'";
        $data['mst'] = $this->m_persediaan->q_tmp_transfer_spk_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_persediaan->q_tmp_transfer_spk_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('persediaan/transfer/v_add_spk_transfers',$data);
    }


    public function saveSPKTransferDetail()
    {
        $nama=trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut     = $this->request->getPost('idurut'); // 🔹 untuk update

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.transfer_spk_mst');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        // =========================
        // INSERT HEADER JIKA BELUM ADA
        // =========================
        if ($exists == 0) {

//docno character(30) COLLATE pg_catalog."default" NOT NULL,
//doctype character(20) default 'SPK_TRANSFERS' ,
//docdate character(20) COLLATE pg_catalog."default",
//cabang character (30 ) COLLATE pg_catalog."default",
//pemohon character(100) COLLATE pg_catalog."default",
//estpakai character(20) COLLATE pg_catalog."default",
//idlocation_from character(30),
//idlocation_to character(30),
//idlocation_transit character(30),
//status character(6) COLLATE pg_catalog."default",
//keterangan TEXT,
//inputby character varying(50) COLLATE pg_catalog."default",
//inputdate timestamp without time zone,
//updateby character varying(50) COLLATE pg_catalog."default",
//updatedate timestamp without time zone,
//printby character varying(50) COLLATE pg_catalog."default",
//printdate timestamp without time zone,
//docnotmp character(30) COLLATE pg_catalog."default",

            $builderHeader->insert([
                'docno'      => $docno,
                'doctype'    => 'SPK_TRANSFERS',
                'docdate'    => trim($this->request->getPost('docdate')),
                'cabang'     => trim($this->request->getPost('cabang')),
                'cabang_sent'     => trim($this->request->getPost('cabang_sent')),
                'pemohon'    => strtoupper(trim($this->request->getPost('pemohon'))),
                'estpakai'   => $this->request->getPost('estpakai'),
                'idlocation_from'    => strtoupper(trim($this->request->getPost('idlocation_from'))),
                'idlocation_to'    => strtoupper(trim($this->request->getPost('idlocation_to'))),
                'idlocation_transit'    => strtoupper(trim($this->request->getPost('idlocation_transit'))),
                'status'     => 'E',
                'keterangan' => strtoupper(trim($this->request->getPost('keterangan'))),
                'inputby'    => $nama,
                'inputdate'  => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================
        $uniqueid = $this->request->getPost('iduniq');
        $idbarang    = trim($this->request->getPost('idbarang'));
        $nmbarang    = strtoupper(trim($this->request->getPost('nmbarang')));
        $unit        = strtoupper(trim($this->request->getPost('unit')));
        $qtystock    = trim($this->request->getPost('qtystock'));
        $qty         = trim($this->request->getPost('qty'));
        $description = strtoupper(trim($this->request->getPost('description')));

        $builderDetail = $db->table('sc_tmp.transfer_spk_dtl');

        // =========================
        // CEK DUPLIKASI
        // =========================
        $builderDuplicate = $builderDetail
            ->where('docno', $docno)
            ->where('idbarang', $idbarang)
            ->where('nmbarang', $nmbarang)
            ->where('unit', $unit)
            ->where('qty', $qty)
            ->where('inputby', $nama)
            ->where('description', $description);

        // jika mode update → jangan bandingkan dengan dirinya sendiri
        if ($idurut) {
            $builderDuplicate->where('iduniq !=', $uniqueid);
        }

        $duplicate = $builderDuplicate->countAllResults();

        if ($duplicate > 0) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak boleh menginputkan item yang sama dengan keterangan yang sama'
            ]);
        }

        // =========================
        // INSERT / UPDATE DETAIL
        // =========================
        if ($idurut) {

            // 🔹 UPDATE
            $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('iduniq', $uniqueid)
                ->update([
                    'idbarang'    => $idbarang,
                    'nmbarang'    => $nmbarang,
                    'unit'        => $unit,
                    'qty'         => $qty,
                    'description' => $description,
                    'updateby'     => $nama,
                    'updatedate'   => date('Y-m-d H:i:s')
                ]);

        } else {

            $inputdate = date('Y-m-d H:i:s');
            $rawUnique = $idbarang
                . '|' . $docno
                . '|' . $inputdate;

            $uniqueid  = hash('sha256', $rawUnique);


            // 🔹 INSERT
            $builderDetail->insert([
                'docno'       => $docno,
                'idbarang'    => $idbarang,
                'nmbarang'    => $nmbarang,
                'unit'        => $unit,
                'qty'         => $qty,
                'description' => $description,
                'inputby'     => $nama,
                'inputdate'   => date('Y-m-d H:i:s'),
                'iduniq'    => $uniqueid
            ]);
        }

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload
        ]);
    }

    public function getBranchInfoSPKTransfer()
    {
        $idbranch = trim($this->request->getGet('idbranch'));

        $row = $this->db->table('sc_mst.branchjob')
            ->select('nmbranch')
            ->where('idbranch', $idbranch)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cabang tidak ditemukan'
            ]);
        }

        // mapping nmbranch → kode suffix
        $map = [
            'PT JATIM TAMAN STEEL MFG' => 'PT',
            'PLANT I'                 => 'PA',
            'PLANT II'                => 'PB',
        ];

        $kodeSuffix = $map[trim($row['nmbranch'])] ?? '';

        if ($kodeSuffix === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mapping cabang belum diset'
            ]);
        }

        $konfigurasiUmum = $this->db
            ->table('sc_mst.konfigurasi_umum')
            ->get()
            ->getResultArray(); // Ini mengembalikan array of objects/arrays


        // Karena hanya 1 row, ambil index ke-0
        $prefix = trim($konfigurasiUmum[0]['ptal']) ?? '';
        $currcode = $konfigurasiUmum[0]['currcode'] ?? '';
        $idtax = $konfigurasiUmum[0]['idtax'] ?? '';

        $logindate = $this->session->get('logindate'); // dd-mm-yyyy
        $infix = date('ym', strtotime($logindate));

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix,
            'logindate'     => $logindate,
            'prefix'        => $prefix,
            'konfigurasi_umum' => $konfigurasiUmum,
            'currcode'      => $currcode,
            'idtax'         => $idtax,
        ]);
    }

    public function getNextSuffixSPKTransfer()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.transfer_spk_mst')
            ->select('docno')
            ->like('docno', $like, 'after')
            ->orderBy('docno', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($row) {
            $parts = explode('/', $row['docno']);
            $last  = substr($parts[2], 2); // ambil angka setelah PT/PA/PB
            $next  = str_pad(((int)$last) + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $next = '0001';
        }

        return $this->response->setJSON([
            'success' => true,
            'suffix'  => $kodeSuffix . $next
        ]);
    }

    function showing_spk_mst_tmp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_persediaan->q_tmp_transfer_spk_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_tmp_spk_transfer_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_persediaan
            ->q_tmp_transfer_spk_dtl(" and idurut='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    // UNTUK TRX
    function showing_spk_mst_trx(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_persediaan->q_trx_transfer_spk_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_trx_spk_transfer_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_persediaan
            ->q_trx_transfer_spk_dtl(" and idurut='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }



    function list_tmp_spk_transfers_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_persediaan->get_tmp_transfer_spk_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $lm->qty  . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->tmp_transfer_spk_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_persediaan->tmp_transfer_spk_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearSpkTransfers()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_persediaan->q_tmp_transfer_spk_mst($param);
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('persediaan/trans/pp'));
        // }
        $logRow    = $dtl->getRowArray();
        $status    = trim((string) ($logRow['status'] ?? ''));
        $docnoLog  = trim((string) ($logRow['docno'] ?? ''));
        $logItems  = $this->inventoryLogItems('sc_tmp.transfer_spk_dtl', $docnoLog);
        $builder = $this->db->table('sc_tmp.transfer_spk_mst');
        $builder_dtl = $this->db->table('sc_tmp.transfer_spk_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();

            /* LOG AKTIVITAS : HAPUS DRAFT PERINTAH TRANSFER LOKASI (I.Q.A.1) */
            $this->inventoryLogWrite($docnoLog, 'D', 'I.Q.A.1', array(
                'docno'        => $docnoLog,
                'status_lama'  => $status,
                'jumlah_item'  => count($logItems),
                'items'        => $logItems,
                'mode'         => 'HAPUS DRAFT PERINTAH TRANSFER LOKASI',
            ));
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                /* LOG AKTIVITAS : BATAL DRAFT PERINTAH TRANSFER LOKASI (I.Q.A.1) */
                $this->inventoryLogWrite($docnoLog, 'C', 'I.Q.A.1', array(
                    'docno'        => $docnoLog,
                    'status_lama'  => $status,
                    'status_baru'  => 'C',
                    'jumlah_item'  => count($logItems),
                    'mode'         => 'BATAL DRAFT PERINTAH TRANSFER LOKASI',
                ));

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
        }

    }

    public function deleteSPKTransferDetail()
    {
        $ids = $this->request->getPost('ids');

        if (!$ids || !is_array($ids)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data tidak valid'
            ]);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('sc_tmp.transfer_spk_dtl');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS DETAIL) */
        $deletedRows = $this->inventoryLogRowsByIds('sc_tmp.transfer_spk_dtl', 'idurut', $ids);

        try {

            $db->transBegin(); // START TRANSACTION

            $builder->whereIn('idurut', $ids)->delete();

            // Cek apakah semua benar-benar terhapus
            if ($db->affectedRows() !== count($ids)) {
                throw new \Exception('Sebagian data gagal dihapus');
            }

            if ($db->transStatus() === false) {
                throw new \Exception('Transaksi gagal');
            }

            $db->transCommit(); // COMMIT jika sukses semua

            /* LOG AKTIVITAS : HAPUS DETAIL DRAFT PERINTAH TRANSFER LOKASI (I.Q.A.1) */
            $docnoLog = '';
            foreach ($deletedRows as $dr) {
                if (trim((string) ($dr['docno'] ?? '')) !== '') {
                    $docnoLog = trim((string) $dr['docno']);
                    break;
                }
            }

            $this->inventoryLogWrite($docnoLog, 'D', 'I.Q.A.1', array(
                'docno'        => $docnoLog,
                'ids'          => array_values($ids),
                'jumlah'       => count($deletedRows),
                'deleted_data' => $deletedRows,
                'mode'         => 'HAPUS DETAIL DRAFT PERINTAH TRANSFER LOKASI',
            ));

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Semua data berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback(); // ROLLBACK jika ada error

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ]);
        }
    }


    function finalSpkTransfers(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_persediaan->q_tmp_transfer_spk_mst($param);
        $tmpHeader = $header->getRowArray();
        $status = trim((string) ($tmpHeader['status'] ?? ''));
        $cek = $this->m_persediaan->q_tmp_transfer_spk_dtl($paramdtl);
        $cek2 = $this->m_persediaan->q_tmp_transfer_spk_dtl($paramdtl2);


        $builder = $this->db->table(' sc_tmp.transfer_spk_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.Q.A.1');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.Q.A.1',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/persediaan/trans/addSPKtransfers'));
        } else {
            // Ambil dari request POST
            //$pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $keterangan = strtoupper(trim($this->request->getPost('keterangan')));
//

            // Update data header dulu sebelum set status F
            $updateHeader = [
//                'docdate'      => $docdateph,
//                'pemohon'       => $pemohon,
                'keterangan'        => $keterangan,
//                'estpakai' => $estpakaiph,
            ];

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM FINALISASI) */
            $logDocno    = trim((string) ($tmpHeader['docno'] ?? ''));
            $logData     = null;
            $logIsUpdate = false;

            if ($logDocno !== '') {
                $logIsUpdate = $this->inventoryLogExists('sc_trx.transfer_spk_mst', $logDocno);

                list($logData, $logIsUpdate) = $this->inventoryLogFinalData(
                    'sc_tmp.transfer_spk_mst',
                    'sc_tmp.transfer_spk_dtl',
                    'sc_trx.transfer_spk_mst',
                    $logDocno,
                    $logIsUpdate ? 'FINALISASI ULANG (EDIT)' : 'FINALISASI BARU'
                );
            }

            $info = array(
                'status' => 'F',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama
            );
            $builder->where('inputby',$nama);
            if ($builder->update($info)) {

                /* LOG AKTIVITAS : FINALISASI PERINTAH TRANSFER LOKASI (I.Q.A.1) */
                if ($logData !== null) {
                    $this->inventoryLogWrite($logDocno, $logIsUpdate ? 'U' : 'I', 'I.Q.A.1', $logData);
                }

                $paramerror=" and userid='$nama' and modul='I.Q.A.1'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/persediaan/trans/perintah_transfer'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.Q.A.1',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/persediaan/trans/addSPKtransfers'));
            }



        }

    }

    /*TRXXXXXXXXXXXXXXXXXXXXXXXX*/


    function list_trx_spk_transfers_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_persediaan->get_trx_transfer_spk_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $lm->qty  . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->trx_transfer_spk_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_persediaan->trx_transfer_spk_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_spk_transfers(){
        $list = $this->m_persediaan->get_t_trx_transfer_spk_mst_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.Q.A.1';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint  = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView   = isset($datadtl['dtl_akses']['a_view'])   && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canInput  = isset($datadtl['dtl_akses']['a_input'])  && trim($datadtl['dtl_akses']['a_input']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status    = strtoupper(trim($lm->status));
            $docno     = trim($lm->docno);
            $docnoHex  = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->pemohon) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) !== 'DITARIK PO'
            ) {

                $updateBtn = '
                    <a class="dropdown-item bg-warning" 
                    href="' . base_url('persediaan/trans/updateSPKTransfers') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This SPK Transfers : ' . $docno . '\')">
                        <i class="fa fa-edit"></i> Update 
                    </a>';
            }

            if ($canView) {
                $detailBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('persediaan/trans/detailSpkTransfers') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail 
                    </a>';
            }

            if ($canPrint) {
                $printBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('persediaan/trans/show_pp') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print SPK : ' . $docno . '\')">
                        <i class="fa fa-print"></i> Print 
                    </a>';
            }

            // =========================
            // RULE STATUS
            // =========================
            $menuContent = '';

            if ($status === 'CETAK/PRINT') {

                // hanya detail jika ada akses
                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                // selain status tersebut → tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
            }

            // =========================
            // Final Dropdown (jangan tampil kalau kosong)
            // =========================
            if ($menuContent !== '') {

                $dropdownMenu = '
                    <div class="dropdown">
                        <button class="btn btn-primary btn-sm dropdown-toggle" 
                                type="button" 
                                data-bs-toggle="dropdown" 
                                aria-expanded="false">
                            <i class="fa fa-bars"></i>
                        </button>
                        <div class="dropdown-menu">
                            ' . $menuContent . '
                        </div>
                    </div>';

            } else {

                // Tidak punya hak akses apapun
                $dropdownMenu = '';
            }

            $row[] = $no;
            $row[] = $dropdownMenu;

            $row[] = $lm->docno;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->idlocation_from;
            $row[] = $lm->idlocation_to;
            $row[] = $lm->idlocation_transit;
            $row[] = $lm->keterangan;
                        $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = $lm->nmstatus;


$data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->t_trx_transfer_spk_mst_view_count_all(),
            "recordsFiltered" => $this->m_persediaan->t_trx_transfer_spk_mst_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function updateSPKTransfers()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_persediaan->q_trx_transfer_spk_mst($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
        }

        if ($status === 'F' || $status === 'P') {

            $info = array(
                'status' => 'E',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama,
            );
            $builder = $this->db->table('sc_trx.transfer_spk_mst');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            /* LOG AKTIVITAS : BUKA PERINTAH TRANSFER LOKASI UNTUK EDIT (I.Q.A.1) */
            $logData = $this->inventoryLogFilterHeaderRow(is_array($dtl) ? $dtl : array());
            $logData['docno']       = $docno;
            $logData['status_lama'] = $status;
            $logData['status_baru'] = 'E';
            $logData['mode']        = 'EDIT ULANG PERINTAH TRANSFER LOKASI';

            $this->inventoryLogWrite($docno, 'E', 'I.Q.A.1', $logData);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('persediaan/trans/addSPKtransfers'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
        }
    }
    function detailSpkTransfers()
    {
        /* Penambahan Squence */
        $data['title']="Detail SPK Transfer";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
        }
        $kodemenu='I.Q.A.1'; $versirelease='I.Q.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.Q.A.1'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }

        $decoded_docno = hex2bin($docno); // Decode docno yang dikirim dalam bentuk hex
        $param = " and coalesce(docno,'') = '$decoded_docno'";
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_persediaan->q_trx_transfer_spk_mst($param)->getRowArray();
        return $this->template->render('persediaan/transfer/v_detail_spk_transfers',$data);
    }


    /* TRANSFER LOKASI +++++++++++++++++++++++++++++++++++++++++++++++++*/
    function transfer_lokasi()
    {
        //I.Q.A.2
        $data['title']="Transfer Antar Lokasi";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.2'; $versirelease='I.Q.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.Q.A.2'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }
        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_persediaan->q_tmp_transfer_location_mst($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        $data['periodeTutup'] = false;
        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            $data['periodeTutup'] = true;
            $data['periodeInfo']  = [
                'periode'    => trim($dtlPeriode['periode']),
                'keterangan' => trim($dtlPeriode['keterangan']),
            ];
        }
        /* ===================================================== */

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('persediaan/trans/clearTransferLokasi');
            $urlnext = base_url('persediaan/trans/addTransferLokasi');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.Q.A.2';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();

        /* ===== SCOPE CABANG (SESSION) ===== */
        $data['branchScope'] = $this->branchScopeInfo();
        $data['dtl_branch']  = $this->branchScopeIsAll()
            ? $this->m_global->q_branchjob('')->getResultArray()
            : [];

        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('persediaan/transferlocation/v_transfer_location',$data);


    }

    function list_trx_transfer_location(){
        $list = $this->m_persediaan->get_trx_transfer_location_mst_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.Q.A.1';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint  = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView   = isset($datadtl['dtl_akses']['a_view'])   && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canInput  = isset($datadtl['dtl_akses']['a_input'])  && trim($datadtl['dtl_akses']['a_input']) === 't';

        /* ====== PERIODE CLOSING TERAKHIR (validasi berdasarkan docdate) ====== */
        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();
        $closingLabel   = '';

        if (!empty($closingPeriode)) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }
        }

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status    = strtoupper(trim($lm->status));
            $docno     = trim($lm->docno);
            $docnoHex  = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';

            /* docdate transaksi masuk periode yang sudah ditutup? */
            $isClosed = $this->m_persediaan->isPeriodeClosed(trim((string) $lm->docdate), $closingPeriode);

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->pemohon) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) !== 'DITARIK PO'
            ) {

                if ($isClosed) {

                    /* docdate sudah masuk periode closing -> Update tidak dapat diklik */
                    $closedTitle = 'Tidak dapat diupdate, periode sudah ditutup.';

                    if ($closingLabel !== '') {
                        $closedTitle = 'Tidak dapat diupdate, periode ' . $closingLabel . ' sudah ditutup.';
                    }

                    $closedTitleEsc = htmlspecialchars($closedTitle, ENT_QUOTES, 'UTF-8');

                    $updateBtn = '
                        <span class="dropdown-item bg-warning disabled"
                              role="button"
                              aria-disabled="true"
                              title="' . $closedTitleEsc . '"
                              style="cursor:not-allowed;pointer-events:auto;opacity:.65;">
                            <i class="fa fa-edit"></i> Update
                            <small style="font-weight:700;">(Periode Tutup)</small>
                        </span>';
                } else {

                    $updateBtn = '
                        <a class="dropdown-item bg-warning" 
                        href="' . base_url('persediaan/trans/updateTransfersLocation') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                        onclick="return guardPeriodeTutup(event) && confirm(\'Update Transfers Location : ' . $docno . '\')">
                            <i class="fa fa-edit"></i> Update 
                        </a>';
                }
            }

            if ($canView) {
                $detailBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('persediaan/trans/detailTransfersLocation') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                        <i class="fa fa-eye"></i> Detail 
                    </a>';
            }

            if ($canPrint) {
                $printBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('persediaan/trans/showPrint') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print Transfer Lokasi : ' . $docno . '\')">
                        <i class="fa fa-print"></i> Print 
                    </a>';
            }

            // =========================
            // RULE STATUS
            // =========================
            $menuContent = '';

            if ($status === 'CETAK/PRINT') {

                // hanya detail jika ada akses
                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                // selain status tersebut → tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
            }

            // =========================
            // Final Dropdown (jangan tampil kalau kosong)
            // =========================
            if ($menuContent !== '') {

                $dropdownMenu = '
                    <div class="dropdown">
                        <button class="btn btn-primary btn-sm dropdown-toggle" 
                                type="button" 
                                data-bs-toggle="dropdown" 
                                aria-expanded="false">
                            <i class="fa fa-bars"></i>
                        </button>
                        <div class="dropdown-menu">
                            ' . $menuContent . '
                        </div>
                    </div>';

            } else {

                // Tidak punya hak akses apapun
                $dropdownMenu = '';
            }

            $row[] = $no;
            $row[] = $dropdownMenu;

            $row[] = $lm->docno;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );

            // CABANG (mengikuti scope session)
            $kdCabang = trim((string) ($lm->cabang ?? ''));
            $nmCabang = trim((string) ($lm->nmbranch ?? ''));
            $row[] = $nmCabang !== '' ? $nmCabang : $kdCabang;
            $row[] = $lm->idlocation_from;
            $row[] = $lm->idlocation_to;
//            $row[] = $lm->idlocation_transit;
            $row[] = $lm->description;

            // =========================
            // STATUS BADGE
            // =========================
            $nmstatus   = trim((string) ($lm->nmstatus ?? ''));
            $statusText = $nmstatus !== '' ? $nmstatus : $status;
            $statusUp   = strtoupper($statusText);

            if (in_array($status, array('C', 'X'), true) || strpos($statusUp, 'CANCEL') !== false
                || strpos($statusUp, 'BATAL') !== false || strpos($statusUp, 'DITARIK') !== false) {
                $badgeClass = 'bg-danger';
            } elseif ($status === 'P' || strpos($statusUp, 'CETAK') !== false || strpos($statusUp, 'PRINT') !== false) {
                $badgeClass = 'bg-success';
            } elseif ($status === 'F' || strpos($statusUp, 'FINAL') !== false || strpos($statusUp, 'APPROV') !== false) {
                $badgeClass = 'bg-info';
            } elseif ($status === 'E' || strpos($statusUp, 'REVIS') !== false || strpos($statusUp, 'EDIT') !== false) {
                $badgeClass = 'bg-warning text-dark';
            } else {
                // 'I' / INPUT / OPEN / DRAFT / lainnya
                $badgeClass = 'bg-secondary';
            }

            $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = '<div class="text-center"><span class="badge badge-status ' . $badgeClass . '">'
                . htmlspecialchars($statusText) . '</span></div>';
$data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->trx_transfer_location_mst_view_count_all(),
            "recordsFiltered" => $this->m_persediaan->trx_transfer_location_mst_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }
    function addTransferLokasi(){
        /* Penambahan Squence */
        $data['title']="Add Transfer Lokasi";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.2'; $versirelease='I.Q.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.Q.A.2'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }

        $param = " and trim(inputby)='$nama'";
        $data['mst'] = $this->m_persediaan->q_tmp_transfer_location_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();
        $tlPeriodeTutup = ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP');

        if ($tlPeriodeTutup) {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/transfer_lokasi'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_persediaan->q_tmp_transfer_location_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        /* ====== BATAS TANGGAL EDIT (BULAN TANGGAL LOGIN & PERIODE TUTUP) ======
           Tanggal transfer tetap boleh diubah saat posisi edit, tetapi:
           - hanya boleh di bulan tanggal login (session logindate)
           - tidak boleh melebihi tanggal login
           - tidak boleh masuk periode yang sudah TUTUP (closing bulan)        */
        $tlClosing    = $this->m_persediaan->q_periode_closing_last()->getRowArray();
        $tlClosingEnd = '';
        $tlClosingRaw = trim((string) ($tlClosing['tanggal_akhir'] ?? ''));

        if ($tlClosingRaw !== '') {
            $tlTs = strtotime($tlClosingRaw);
            if ($tlTs !== false) {
                $tlClosingEnd = date('d-m-Y', $tlTs);
            }
        } elseif (preg_match('/^(\d{2})(\d{2})$/', trim((string) ($tlClosing['periode'] ?? '')), $tlM)) {
            $tlClosingEnd = date('t-m-Y', strtotime('20' . $tlM[1] . '-' . $tlM[2] . '-01'));
        }

        $data['tlLogindate']    = $logindate;
        $data['tlClosingEnd']   = $tlClosingEnd;
        $data['tlPeriodeTutup'] = $tlPeriodeTutup ? 1 : 0;

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('persediaan/transferlocation/v_add_transfer_location',$data);
    }


    /* ============================================================
       VALIDASI TANGGAL TRANSFER ANTAR LOKASI (I.Q.A.2)
       - Harus di periode BULAN tanggal login (session logindate)
       - Tidak boleh melebihi tanggal login
       - Tidak boleh masuk periode yang sudah TUTUP (closing bulan)
       Return: pesan error ('' = valid)
       ============================================================ */
    private function tlValidateDocdate($docdate)
    {
        $docdate = substr(trim((string) $docdate), 0, 10);

        if ($docdate === '') {
            return '';
        }

        $ts = strtotime($docdate);

        if ($ts === false) {
            return 'Format tanggal transfer tidak valid.';
        }

        $logindate = trim((string) $this->session->get('logindate'));
        $tsLogin   = $logindate !== '' ? strtotime($logindate) : false;

        /* wajib di bulan yang sama dengan tanggal login */
        if ($tsLogin !== false && date('Y-m', $ts) !== date('Y-m', $tsLogin)) {
            return 'Tanggal transfer harus dalam periode bulan tanggal login ('
                . date('m-Y', $tsLogin) . ').';
        }

        if ($tsLogin !== false && date('Y-m-d', $ts) > date('Y-m-d', $tsLogin)) {
            return 'Tanggal transfer tidak boleh melebihi tanggal login (' . date('d-m-Y', $tsLogin) . ').';
        }

        $closing = $this->m_persediaan->q_periode_closing_last()->getRowArray();

        if (!empty($closing) && $this->m_persediaan->isPeriodeClosed($docdate, $closing)) {
            $label = trim((string) ($closing['periode'] ?? ''));

            if ($label === '') {
                $label = trim((string) ($closing['tanggal_akhir'] ?? ''));
            }

            return 'Tanggal transfer sudah masuk periode TUTUP'
                . ($label !== '' ? ' (' . $label . ')' : '') . '.';
        }

        return '';
    }


    public function saveTransferLocationDetail()
    {
        $nama  = trim($this->session->get('nama'));
        $docno = strtoupper($this->request->getPost('docno'));

        // Bila prefix/infix/suffix dikirim lengkap, docno dibangun dari situ
        // agar perubahan prefix tidak tertimpa nilai #docno lama di browser.
        $pfxPrefix = strtoupper(trim((string) $this->request->getPost('prefix')));
        $pfxInfix  = trim((string) $this->request->getPost('infix'));
        $pfxSuffix = trim((string) $this->request->getPost('suffix'));

        if ($pfxPrefix !== '' && $pfxInfix !== '' && $pfxSuffix !== '') {
            $docno = $pfxPrefix . '/' . $pfxInfix . '/' . $pfxSuffix;
        }
        $idurut = $this->request->getPost('idurut');

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        // ================================================
        // HEADER — check & insert jika belum ada
        // ================================================
        $builderHeader = $db->table('sc_tmp.transfer_location_mst');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        if ($exists == 0) {
            $insertDocdate = trim((string) $this->request->getPost('docdate'));
            $docdateErr    = $this->tlValidateDocdate($insertDocdate);

            if ($docdateErr !== '') {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $docdateErr
                ]);
            }

            $builderHeader->insert([
                'docno'         => $docno,
                'doctype'       => 'TRFWHS',
                'docref'        => trim($this->request->getPost('docref')),
                'docdate'       => $insertDocdate,
                'cabang'        => trim($this->request->getPost('cabang')),
                'cabang_sent'   => trim($this->request->getPost('cabang_sent')),
                'pemohon'       => strtoupper(trim($this->request->getPost('pemohon'))),
                'estpakai'      => $this->request->getPost('estpakai'),
                'idlocation_from'    => strtoupper(trim($this->request->getPost('idlocation_from'))),
                'idlocation_to'      => strtoupper(trim($this->request->getPost('idlocation_to'))),
                // idlocation_transit tidak digunakan pada form input (field disembunyikan)
                'idlocation_transit' => strtoupper(trim((string) $this->request->getPost('idlocation_transit'))),
                'status'        => 'E',
                'description'   => strtoupper(trim((string) ($this->request->getPost('keterangan') ?? $this->request->getPost('description')))),
                'inputby'       => $nama,
                'inputdate'     => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        } else {

            // ================================================
            // UPDATE HEADER (DRAFT) SAAT SIMPAN DETAIL
            // Hanya kolom yang benar-benar dikirim form yang di-update,
            // supaya keterangan/pemohon/tujuan tidak hilang saat simpan item.
            // ================================================
            $headerUpdate = [];

            $postKeterangan = $this->request->getPost('keterangan');

            if ($postKeterangan !== null || $this->request->getPost('description') !== null) {
                $headerUpdate['description'] = strtoupper(trim((string) ($postKeterangan ?? $this->request->getPost('description'))));
            }
            if ($this->request->getPost('pemohon') !== null) {
                $headerUpdate['pemohon'] = strtoupper(trim((string) $this->request->getPost('pemohon')));
            }
            if ($this->request->getPost('docref') !== null) {
                $headerUpdate['docref'] = trim((string) $this->request->getPost('docref'));
            }
            if ($this->request->getPost('docdate') !== null) {
                $postDocdate = trim((string) $this->request->getPost('docdate'));
                $docdateErr  = $this->tlValidateDocdate($postDocdate);

                if ($docdateErr !== '') {
                    $db->transRollback();

                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $docdateErr
                    ]);
                }

                $headerUpdate['docdate'] = $postDocdate;
            }
            if ($this->request->getPost('cabang') !== null) {
                $headerUpdate['cabang'] = trim((string) $this->request->getPost('cabang'));
            }
            if ($this->request->getPost('cabang_sent') !== null) {
                $headerUpdate['cabang_sent'] = trim((string) $this->request->getPost('cabang_sent'));
            }

            // location hanya di-update bila terisi (jangan mengosongkan header)
            $locFrom = strtoupper(trim((string) $this->request->getPost('idlocation_from')));
            if ($locFrom !== '') {
                $headerUpdate['idlocation_from'] = $locFrom;
            }

            $locTo = strtoupper(trim((string) $this->request->getPost('idlocation_to')));
            if ($locTo !== '') {
                $headerUpdate['idlocation_to'] = $locTo;
            }

            $locTransit = strtoupper(trim((string) $this->request->getPost('idlocation_transit')));
            if ($locTransit !== '') {
                $headerUpdate['idlocation_transit'] = $locTransit;
            }

            if (!empty($headerUpdate)) {
                $headerUpdate['updateby']   = $nama;
                $headerUpdate['updatedate'] = date('Y-m-d H:i:s');

                $updateHeader = $db->table('sc_tmp.transfer_location_mst')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update($headerUpdate);

                if ($updateHeader === false) {
                    $error = $db->error();
                    $db->transRollback();

                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $error['message']
                    ]);
                }
            }
        }

        // ================================================
        // DETAIL — AMBIL SEMUA FIELD
        // ================================================
        $uniqueid          = $this->request->getPost('iduniq');

        /* idbarang dari Select2 bisa berbentuk id gabungan
           (idbarang||||idlocation). Yang disimpan cukup kode barangnya
           dan dipotong sesuai lebar kolom character(20). */
        $idbarang          = strtoupper(trim((string) $this->request->getPost('idbarang')));
        $idbarang          = trim(explode('|', $idbarang)[0]);
        $idbarang          = substr($idbarang, 0, 20);

        $nmbarang          = strtoupper(trim((string) $this->request->getPost('nmbarang')));
        $nmbarang          = substr($nmbarang, 0, 150);

        $batch             = strtoupper(trim((string) ($this->request->getPost('batch') ?? '')));
        $batch             = substr(trim(explode('|', $batch)[0]), 0, 20);

        $lotno             = strtoupper(trim((string) ($this->request->getPost('lotno') ?? '')));
        $lotno             = substr($lotno, 0, 20);

        $unit              = strtoupper(trim((string) $this->request->getPost('unit')));
        $unit              = substr($unit, 0, 20);

        $unit_default      = strtoupper(trim((string) ($this->request->getPost('unit_default') ?? $unit)));
        $unit_default      = substr($unit_default, 0, 20);
        $conversion_factor = (float) ($this->request->getPost('conversion_factor') ?? 1);

        if ($conversion_factor <= 0) {
            $conversion_factor = 1;
        }

        $qty               = (float) $this->request->getPost('qty');
        $qtystock          = (float) $this->request->getPost('qtystock');
        $val               = (float) ($this->request->getPost('val') ?? 0);

        // hitung qty_base = qty * conversion_factor
        $qty_base = $qty * $conversion_factor;

        $description = strtoupper(trim($this->request->getPost('description')));

        // ================================================
        // VALIDASI DASAR
        // ================================================
        if (!$idbarang) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Item belum dipilih'
            ]);
        }

        if ($qty <= 0) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Qty harus lebih dari 0'
            ]);
        }

        // ================================================
        // 🔥 BLOCKING: QTY > STOCK TIDAK BOLEH
        // ================================================
        if ($qtystock <= 0) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Stock tidak tersedia untuk item ini'
            ]);
        }

        if ($qty_base > $qtystock) {
            $db->transRollback();

            $qtyStockDisplay = number_format($qtystock, 2, ',', '.');
            $qtyBaseDisplay  = number_format($qty_base, 2, ',', '.');

            return $this->response->setJSON([
                'success' => false,
                'message' =>
                    'Qty melebihi stock yang tersedia. ' .
                    'Qty (dalam satuan dasar) = ' . $qtyBaseDisplay .
                    ', Stock tersedia = ' . $qtyStockDisplay .
                    ' ' . $unit_default
            ]);
        }

        // ================================================
        // INSERT / UPDATE
        // ================================================
        $builderDetail = $db->table('sc_tmp.transfer_location_dtl');

        $dataDetail = [
            'docno'             => $docno,
            'doctype'           => 'TRFWHS',
            'idbarang'          => $idbarang,
            'nmbarang'          => $nmbarang,
            'unit'              => $unit,
            'unit_default'      => $unit_default,
            'conversion_factor' => $conversion_factor,
            'qty'               => $qty,
            'qty_base'          => $qty_base,
            'qtystock'          => $qtystock,
            'batch'             => $batch,
            'lotno'             => $lotno,
            'val'               => $val,
            'description'       => $description,
        ];

        if ($idurut) {
            // ================================================
            // UPDATE
            // ================================================
            $dataDetail['updateby']   = $nama;
            $dataDetail['updatedate'] = date('Y-m-d H:i:s');

            $updated = $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('iduniq', $uniqueid)
                ->update($dataDetail);

            if (!$updated) {
                $error = $db->error();
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }

        } else {
            // ================================================
            // INSERT
            // ================================================
            $inputdate = date('Y-m-d H:i:s');
            $rawUnique = $idbarang . '|' . $batch . '|' . $lotno . '|' . $docno . '|' . $inputdate;
            $uniqueid  = hash('sha256', $rawUnique);

            $dataDetail['inputby']   = $nama;
            $dataDetail['inputdate'] = $inputdate;
            $dataDetail['iduniq']    = $uniqueid;

            $inserted = $builderDetail->insert($dataDetail);

            if (!$inserted) {
                $error = $db->error();
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Transaction gagal'
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload
        ]);
    }
    function showing_transfer_location_mst_tmp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_persediaan->q_tmp_transfer_location_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_tmp_transfer_location_dtl()
    {
        $id = $this->request->getGet('id');
        $inputby = trim($this->session->get('nama'));
        $data = $this->m_persediaan
            ->q_tmp_transfer_location_dtl(" and iduniq='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    // UNTUK TRX
    function showing_transfer_mst_trx(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_persediaan->q_trx_transfer_location_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_trx_transfer_location_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_persediaan
            ->q_trx_transfer_location_dtl(" and idurut='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function finalTransferLocation(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header    = $this->m_persediaan->q_tmp_transfer_location_mst($param);
        $tmpHeader = $header->getRowArray();
        $status    = trim((string) ($tmpHeader['status'] ?? ''));
        $cek = $this->m_persediaan->q_tmp_transfer_location_mst($paramdtl);
        $cek2 = $this->m_persediaan->q_tmp_transfer_location_mst($paramdtl2);

        /* ==================================================================
           GUARD PERIODE TUTUP (anti bypass saat finalize)
           Bila docdate dokumen (tmp header maupun dokumen asal di sc_trx)
           sudah masuk periode yang DITUTUP (sc_trx.closeperiod), proses
           simpan/finalize tidak diizinkan (tidak ada data yang diubah).
           ================================================================== */
        $docdateFinalize = trim((string) ($tmpHeader['docdate'] ?? ''));
        $origDocdate     = '';
        $postDocdateFinal = trim((string) $this->request->getPost('docdate'));

        /* GUARD TANGGAL: tanggal yang diposting / tersimpan tidak boleh
           melebihi tanggal login dan tidak boleh masuk periode TUTUP. */
        $docdateChecked = $postDocdateFinal !== '' ? $postDocdateFinal : $docdateFinalize;
        $docdateError   = $this->tlValidateDocdate($docdateChecked);

        if ($docdateError !== '') {
            session()->setFlashdata('periode_error', $docdateError . ' Dokumen tidak dapat disimpan/diupdate.');

            return redirect()->to(base_url('/persediaan/trans/addTransferLokasi'));
        }

        if (!empty($tmpHeader['docno'])) {
            $orig = $this->db->query(
                "SELECT docdate
                   FROM sc_trx.transfer_location_mst
                  WHERE BTRIM(docno) = ?
                  LIMIT 1",
                [trim((string) $tmpHeader['docno'])]
            )->getRowArray();

            if (!empty($orig['docdate'])) {
                $origDocdate = trim((string) $orig['docdate']);
            }
        }

        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();

        $docClosed = (!empty($closingPeriode)
                && $docdateFinalize !== ''
                && $this->m_persediaan->isPeriodeClosed($docdateFinalize, $closingPeriode))
            || (!empty($closingPeriode)
                && $origDocdate !== ''
                && $this->m_persediaan->isPeriodeClosed($origDocdate, $closingPeriode));

        if ($docClosed) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }

            session()->setFlashdata('periode_error',
                'Tanggal transaksi sudah masuk periode TUTUP'
                . ($closingLabel !== '' ? ' (' . $closingLabel . ')' : '')
                . '. Dokumen tidak dapat disimpan/diupdate.'
            );

            return redirect()->to(base_url('/persediaan/trans/transfer_lokasi'));
        }


        $builder = $this->db->table(' sc_tmp.transfer_location_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.Q.A.1');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.Q.A.2',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/persediaan/trans/addTransferLokasi'));
        } else {
            // Ambil dari request POST
            //$pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $keterangan = strtoupper(trim($this->request->getPost('keterangan')));
//

            // Update data header dulu sebelum set status F
            $updateHeader = [
//                'docdate'      => $docdateph,
//                'pemohon'       => $pemohon,
                'description'        => $keterangan,
//                'estpakai' => $estpakaiph,
            ];

            /* Tanggal transfer boleh diubah saat posisi edit (sudah divalidasi:
               tidak boleh melebihi tanggal login & bukan periode TUTUP). */
            if ($postDocdateFinal !== '') {
                $updateHeader['docdate'] = $postDocdateFinal;
            }


            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM FINALISASI) */
            $logDocno    = trim((string) ($tmpHeader['docno'] ?? ''));
            $logData     = null;
            $logIsUpdate = false;

            if ($logDocno !== '') {
                $logIsUpdate = $this->inventoryLogExists('sc_trx.transfer_location_mst', $logDocno);

                list($logData, $logIsUpdate) = $this->inventoryLogFinalData(
                    'sc_tmp.transfer_location_mst',
                    'sc_tmp.transfer_location_dtl',
                    'sc_trx.transfer_location_mst',
                    $logDocno,
                    $logIsUpdate ? 'FINALISASI ULANG (EDIT)' : 'FINALISASI BARU'
                );
            }


            $info = array(
                'status' => 'F',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama
            );
            $builder->where('inputby',$nama);
            if ($builder->update($info)) {
                $paramerror=" and userid='$nama' and modul='I.Q.A.1'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                /* LOG AKTIVITAS : FINALISASI TRANSFER ANTAR LOKASI (I.Q.A.2) */
                if ($logData !== null) {
                    $this->inventoryLogWrite($logDocno, $logIsUpdate ? 'U' : 'I', 'I.Q.A.2', $logData);
                }

                /* ====== ALERT SUKSES (SERTAKAN NO. DOKUMEN) ======
                   Supaya user tahu dokumen terakhir yang ditambahkan /
                   diupdate saat kembali ke daftar Transfer Antar Lokasi. */
                $flashDocno  = $logDocno !== ''
                    ? $logDocno
                    : trim((string) ($tmpHeader['docno'] ?? ''));
                $flashAction = $logIsUpdate ? 'diupdate' : 'ditambahkan';
                $flashMsg    = 'Data Transfer Antar Lokasi berhasil ' . $flashAction
                    . ($flashDocno !== '' ? '. No. Dokumen : ' . $flashDocno : '') . '.';

                session()->setFlashdata('success', $flashMsg);

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/persediaan/trans/transfer_lokasi'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.Q.A.1',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/persediaan/trans/addTransferLokasi'));
            }



        }

    }

    public function list_tmp_transfer_location_dtl()
    {
        $docno = trim($this->request->getPost('docno'));

        try {
            $list = $this->m_persediaan
                ->get_tmp_transfer_location_dtl_view($docno);

            if (!is_array($list)) {
                $list = [];
            }
        } catch (\Throwable $e) {
            log_message('error',
                '[list_tmp_transfer_location_dtl] ' . $e->getMessage());

            echo $this->fiky_encryption->jDatatable([
                'draw'            => (int) ($_POST['draw'] ?? 0),
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
                'error'           => $e->getMessage(),
            ]);
            return;
        }

        $data = [];
        $no   = (int) ($_POST['start'] ?? 0);

        foreach ($list as $lm) {

            $no++;

            $qty     = (float) ($lm->qty      ?? 0);
            $qtyBase = (float) ($lm->qty_base ?? $qty);
            $unit    = trim($lm->unit         ?? '');
            $unitDef = trim($lm->unit_default ?? $unit);

            $fmtQty  = number_format($qty,     0, ',', '.');
            $fmtBase = number_format($qtyBase, 0, ',', '.');

            $row = [];

            /* 0 — iduniq (hidden) */
            $row[] = $lm->iduniq;

            /* 1 — ID Barang (kiri) */
            $row[] = htmlspecialchars($lm->idbarang ?? '');

            /* 2 — Nama Barang (kiri) */
            $row[] = htmlspecialchars($lm->nmbarang ?? '');

            /* 3 — Satuan (TENGAH) */
            $row[] = '<div class="ratatengah">'
                . htmlspecialchars($unit)
                . '</div>';

            /* 4 — Qty Input (KANAN) */
            $row[] = '<div class="ratakanan">'
                . $fmtQty . ' ' . htmlspecialchars($unit)
                . '</div>';

            /* 5 — Unit Default (TENGAH) */
            $row[] = '<div class="ratatengah">'
                . '<span class="badge-unit-default">'
                . htmlspecialchars($unitDef)
                . '</span>'
                . '</div>';

            /* 6 — Qty Base (KANAN) */
            $row[] = '<div class="ratakanan qty-base">'
                . $fmtBase . ' ' . htmlspecialchars($unitDef)
                . '</div>';

            /* 7 — Keterangan (kiri) */
            $row[] = htmlspecialchars($lm->description ?? '');

            $data[] = $row;
        }

        $recordsTotal    = (int) $this->m_persediaan
            ->tmp_transfer_location_dtl_view_count_all($docno);
        $recordsFiltered = (int) $this->m_persediaan
            ->tmp_transfer_location_dtl_view_count_filtered($docno);

        $output = [
            "draw"            => (int) ($_POST['draw'] ?? 0),
            "recordsTotal"    => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data"            => $data,
        ];

        echo $this->fiky_encryption->jDatatable($output);
    }

    /* ============================================================
       GRID INLINE — detail draft transfer lokasi (JSON)
       Dipakai oleh assets/pagejs/persediaan/transferlocation/transferlocation_grid.js
       supaya halaman input tidak lagi memakai modal + DataTables.
       ============================================================ */
    public function list_tmp_transfer_location_dtl_grid()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $docno = trim((string) $this->request->getGet('docno'));

        $param = " and coalesce(inputby,'')=" . $this->db->escape($nama);

        if ($docno !== '') {
            $param .= " and trim(docno)=" . $this->db->escape($docno);
        }

        try {
            $rows  = $this->m_persediaan
                ->q_tmp_transfer_location_dtl($param)
                ->getResultArray();
            $items = [];

            foreach ($rows as $row) {
                $items[] = [
                    'idurut'            => (int) ($row['idurut'] ?? 0),
                    'iduniq'            => trim((string) ($row['iduniq'] ?? '')),
                    'docno'             => trim((string) ($row['docno'] ?? '')),
                    'idbarang'          => trim((string) ($row['idbarang'] ?? '')),
                    'nmbarang'          => trim((string) ($row['nmbarang'] ?? '')),
                    'batch'             => trim((string) ($row['batch'] ?? '')),
                    'lotno'             => trim((string) ($row['lotno'] ?? '')),
                    'unit'              => trim((string) ($row['unit'] ?? '')),
                    'unit_default'      => trim((string) ($row['unit_default'] ?? '')),
                    'conversion_factor' => (float) ($row['conversion_factor'] ?? 1),
                    'qty'               => (float) ($row['qty'] ?? 0),
                    'qty_base'          => (float) ($row['qty_base'] ?? 0),
                    'qtystock'          => (float) ($row['qtystock'] ?? 0),
                    'description'       => trim((string) ($row['description'] ?? '')),
                ];
            }

            /* ==========================================================
               REFRESH QTY STOCK BARIS TERSIMPAN
               ----------------------------------------------------------
               Qty stock di sc_tmp.transfer_location_dtl adalah snapshot
               saat baris diinput. Ambil ulang saldo akhir ledger
               (status F, IN/OUT) supaya kolom Qty Stock selalu sama
               dengan saldo akhir laporan Analisa Mutasi Stock.
               ========================================================== */
            if (!empty($items)) {
                $headerTmp = $this->m_persediaan
                    ->q_tmp_transfer_location_mst($param)
                    ->getRowArray();

                $locFrom = trim((string) ($headerTmp['idlocation_from'] ?? ''));

                if ($locFrom !== '') {
                    $stockMap = $this->m_balance->stock_onhand_by_item_batch(
                        $locFrom,
                        array_column($items, 'idbarang')
                    );

                    if (!empty($stockMap)) {
                        foreach ($items as &$it) {
                            $key = strtoupper(trim((string) $it['idbarang']))
                                 . '|' . strtoupper(trim((string) $it['batch']));

                            if (array_key_exists($key, $stockMap)) {
                                $it['qtystock'] = $stockMap[$key];
                            }
                        }
                        unset($it);
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error',
                '[list_tmp_transfer_location_dtl_grid] ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage(),
                'items'   => [],
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'items'   => $items,
        ]);
    }

    public function list_trx_transfer_location_dtl()
    {
        $docno = trim($this->request->getPost('docno'));

        try {
            $list = $this->m_persediaan
                ->get_trx_transfer_location_dtl_view($docno);

            if (!is_array($list)) {
                $list = [];
            }
        } catch (\Throwable $e) {
            log_message('error',
                '[list_trx_transfer_location_dtl] ' . $e->getMessage());

            echo $this->fiky_encryption->jDatatable([
                'draw'            => (int) ($_POST['draw'] ?? 0),
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => [],
                'error'           => $e->getMessage(),
            ]);
            return;
        }

        $data = [];
        $no   = (int) ($_POST['start'] ?? 0);

        foreach ($list as $lm) {

            $no++;

            $qty     = (float) ($lm->qty      ?? 0);
            $qtyBase = (float) ($lm->qty_base ?? $qty);
            $unit    = trim($lm->unit         ?? '');
            $unitDef = trim($lm->unit_default ?? $unit);

            $fmtQty  = number_format($qty,     0, ',', '.');
            $fmtBase = number_format($qtyBase, 0, ',', '.');

            $row = [];

            /* 0 — iduniq (hidden) */
            $row[] = $lm->iduniq;

            /* 1 — ID Barang (kiri) */
            $row[] = htmlspecialchars($lm->idbarang ?? '');

            /* 2 — Nama Barang (kiri) */
            $row[] = htmlspecialchars($lm->nmbarang ?? '');

            /* 3 — Satuan (TENGAH) */
            $row[] = '<div class="ratatengah">'
                . htmlspecialchars($unit)
                . '</div>';

            /* 4 — Qty Input (KANAN) */
            $row[] = '<div class="ratakanan">'
                . $fmtQty . ' ' . htmlspecialchars($unit)
                . '</div>';

            /* 5 — Unit Default (TENGAH) */
            $row[] = '<div class="ratatengah">'
                . '<span class="badge-unit-default">'
                . htmlspecialchars($unitDef)
                . '</span>'
                . '</div>';

            /* 6 — Qty Base (KANAN) */
            $row[] = '<div class="ratakanan qty-base">'
                . $fmtBase . ' ' . htmlspecialchars($unitDef)
                . '</div>';

            /* 7 — Keterangan (kiri) */
            $row[] = htmlspecialchars($lm->description ?? '');

            $data[] = $row;
        }

        $recordsTotal    = (int) $this->m_persediaan
            ->trx_transfer_location_dtl_view_count_all($docno);
        $recordsFiltered = (int) $this->m_persediaan
            ->trx_transfer_location_dtl_view_count_filtered($docno);

        $output = [
            "draw"            => (int) ($_POST['draw'] ?? 0),
            "recordsTotal"    => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data"            => $data,
        ];

        echo $this->fiky_encryption->jDatatable($output);
    }

    /* ============================================================
       GRID READ-ONLY — detail transaksi transfer lokasi (JSON)
       Dipakai halaman view v_detail_transfer_location.php
       (query SELECT saja, tanpa perubahan data)
       ============================================================ */
    public function list_trx_transfer_location_dtl_grid()
    {
        $docno = trim((string) $this->request->getGet('docno'));

        if ($docno === '') {
            return $this->response->setJSON(['success' => true, 'items' => []]);
        }

        try {
            $hasViewOrder = $this->_pmkBrngHasColumn('sc_trx.transfer_location_dtl', 'idurut_view');
            $orderExpr    = $hasViewOrder
                ? 'COALESCE(idurut_view, idurut)'
                : 'idurut';

            $rows = $this->db->table('sc_trx.transfer_location_dtl')
                ->select('idurut, iduniq, docno, idbarang, nmbarang, unit, unit_default, '
                    . 'conversion_factor, qty, qty_base, batch, lotno, description')
                ->where('docno = ' . $this->db->escape($docno))
                ->orderBy($orderExpr, 'ASC', false)
                ->orderBy('idurut', 'ASC')
                ->get()
                ->getResultArray();

            $items = [];

            foreach ($rows as $row) {
                $items[] = [
                    'idurut'            => (int) ($row['idurut'] ?? 0),
                    'iduniq'            => trim((string) ($row['iduniq'] ?? '')),
                    'idbarang'          => trim((string) ($row['idbarang'] ?? '')),
                    'nmbarang'          => trim((string) ($row['nmbarang'] ?? '')),
                    'batch'             => trim((string) ($row['batch'] ?? '')),
                    'lotno'             => trim((string) ($row['lotno'] ?? '')),
                    'unit'              => trim((string) ($row['unit'] ?? '')),
                    'unit_default'      => trim((string) ($row['unit_default'] ?? '')),
                    'conversion_factor' => (float) ($row['conversion_factor'] ?? 1),
                    'qty'               => (float) ($row['qty'] ?? 0),
                    'qty_base'          => (float) ($row['qty_base'] ?? 0),
                    'qtystock'          => null, /* tidak disimpan di tabel trx */
                    'description'       => trim((string) ($row['description'] ?? '')),
                ];
            }
        } catch (\Throwable $e) {
            log_message('error', '[list_trx_transfer_location_dtl_grid] ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage(),
                'items'   => [],
            ]);
        }

        return $this->response->setJSON(['success' => true, 'items' => $items]);
    }

    function updateTransfersLocation()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_persediaan->q_trx_transfer_location_mst($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/transfer_lokasi'));
        }

        /* ====== GUARD PERIODE CLOSING BERDASARKAN DOCDATE (ANTI BYPASS) ====== */
        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();

        if (!empty($dtl)
            && $this->m_persediaan->isPeriodeClosed(trim((string) ($dtl['docdate'] ?? '')), $closingPeriode)
        ) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }

            session()->setFlashdata('periode_error',
                'Tanggal transaksi sudah masuk periode TUTUP'
                . ($closingLabel !== '' ? ' (' . $closingLabel . ')' : '')
                . '. Dokumen tidak dapat diupdate.'
            );

            return redirect()->to(base_url('persediaan/trans/transfer_lokasi'));
        }


        if ($status === 'F' || $status === 'P') {

            $info = array(
                'status' => 'E',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama,
            );
            $builder = $this->db->table('sc_trx.transfer_location_mst');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            /* LOG AKTIVITAS : BUKA TRANSFER ANTAR LOKASI UNTUK EDIT (I.Q.A.2) */
            $logData = $this->inventoryLogFilterHeaderRow(is_array($dtl) ? $dtl : array());
            $logData['docno']       = $docno;
            $logData['status_lama'] = $status;
            $logData['status_baru'] = 'E';
            $logData['mode']        = 'EDIT ULANG TRANSFER ANTAR LOKASI';

            $this->inventoryLogWrite($docno, 'E', 'I.Q.A.2', $logData);

            /* ALERT: tampilkan nomor dokumen yang sedang dibuka untuk edit. */
            session()->setFlashdata('success',
                'Transaksi ' . $docno . ' berhasil dibuka untuk diupdate. '
                . 'Ubah data bila perlu lalu klik Simpan Final Data.');

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('persediaan/trans/addTransferLokasi'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('persediaan/trans/transfer_lokasi'));
        }
    }
    private function hdrDetailPersediaan($dtl)
    {
        $dtl = is_array($dtl) ? $dtl : [];

        $pick = function ($k) use ($dtl) {
            return trim((string) ($dtl[$k] ?? ''));
        };

        $hdr = [
            'docno' => $pick('docno'),
            'docdate' => '',
            'docref' => $pick('docref'),
            'pemohon' => $pick('pemohon'),
            'description' => $pick('description'),
            'cabang' => $pick('cabang'),
            'nmcabang' => '',
            'cabang_sent' => $pick('cabang_sent'),
            'nmcabang_sent' => '',
            'idlocation_from' => $pick('idlocation_from'),
            'nmloc_from' => '',
            'idlocation_to' => $pick('idlocation_to'),
            'nmloc_to' => '',
            'idlocation_transit' => $pick('idlocation_transit'),
            'nmloc_transit' => '',
        ];

        if (!empty($dtl['docdate'])) {
            $hdr['docdate'] = date('d-m-Y', strtotime($dtl['docdate']));
        }

        if ($hdr['cabang'] !== '') {
            $pv = $hdr['cabang'];
            $r = $this->m_global->q_branchjob(" and trim(idbranch)='$pv'")->getRowArray();
            $hdr['nmcabang'] = trim((string) ($r['nmbranch'] ?? '')) ?: $pv;
        }

        if ($hdr['cabang_sent'] !== '') {
            $pv = $hdr['cabang_sent'];
            $r = $this->m_global->q_branchjob(" and trim(idbranch)='$pv'")->getRowArray();
            $hdr['nmcabang_sent'] = trim((string) ($r['nmbranch'] ?? '')) ?: $pv;
        }

        foreach (['from', 'to', 'transit'] as $k) {
            $col = 'idlocation_' . $k;
            if ($hdr[$col] !== '') {
                $pv = $hdr[$col];
                $r = $this->m_global->q_mlocation(" and trim(idlocation)='$pv'")->getRowArray();
                $hdr['nmloc_' . $k] = trim((string) ($r['nmlocation'] ?? '')) ?: $pv;
            }
        }

        return $hdr;
    }

    function detailTransfersLocation()
    {
        /* Penambahan Squence */
        $data['title']="Detail Transfer Lokasi";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
        }
        $kodemenu='I.Q.A.2'; $versirelease='I.Q.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.Q.A.2'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }

        $decoded_docno = hex2bin($docno); // Decode docno yang dikirim dalam bentuk hex
        $param = " and coalesce(docno,'') = '$decoded_docno'";
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_persediaan->q_trx_transfer_location_mst($param)->getRowArray();
        $data['hdr'] = $this->hdrDetailPersediaan($data['dtldata']);

        /* ==================================================================
           STATUS PERIODE (TUTUP BULAN)
           Bila periode sudah ditutup -> HAPUS TRANSAKSI tidak diizinkan.
           Sumber: sc_trx.closeperiod (Tools :: Proses Tutup Bulan)
             a. periode tanggal login berstatus TUTUP      -> $periodeTutup
             b. docdate transaksi  <= akhir periode TUTUP  -> $docClosedByPeriode
           (pola sama dengan detail_pmk_brng_mst)
           ================================================================== */
        $logindate  = trim((string) $this->session->get('logindate'));
        $periode    = $logindate !== '' ? date('ym', strtotime($logindate)) : date('ym');
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        $data['periodeTutup'] = false;

        if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
            $data['periodeTutup'] = true;
            $data['periodeInfo']  = [
                'periode'    => trim((string) $dtlPeriode['periode']),
                'keterangan' => trim((string) $dtlPeriode['keterangan']),
            ];
        }

        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();
        $docdateView    = trim((string) ($data['dtldata']['docdate'] ?? ''));

        $data['docClosedByPeriode'] = (!empty($closingPeriode) && $docdateView !== ''
            && $this->m_persediaan->isPeriodeClosed($docdateView, $closingPeriode)) ? 1 : 0;

        $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

        if ($closingLabel === '') {
            $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
        }

        $data['closingLabel'] = $closingLabel;

        /* dokumen terkunci (periode tutup) -> Hapus Transaksi tidak boleh dipakai */
        $data['isTransLocked'] = ($data['periodeTutup'] || $data['docClosedByPeriode'] === 1) ? 1 : 0;

        return $this->template->render('persediaan/transferlocation/v_detail_transfer_location',$data);
    }

    public function getBranchInfoStockTransfers()
    {
        $idbranch = trim($this->request->getGet('idbranch'));

        $row = $this->db->table('sc_mst.branchjob')
            ->select('nmbranch')
            ->where('idbranch', $idbranch)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cabang tidak ditemukan'
            ]);
        }

        // mapping nmbranch → kode suffix
        $map = [
            'PT JATIM TAMAN STEEL MFG' => 'PT',
            'PLANT I'                 => 'PA',
            'PLANT II'                => 'PB',
        ];

        $kodeSuffix = $map[trim($row['nmbranch'])] ?? '';

        if ($kodeSuffix === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mapping cabang belum diset'
            ]);
        }

        $konfigurasiUmum = $this->db
            ->table('sc_mst.konfigurasi_umum')
            ->get()
            ->getResultArray(); // Ini mengembalikan array of objects/arrays


        // Karena hanya 1 row, ambil index ke-0
        $prefix = trim($konfigurasiUmum[0]['transferantarlokasi']) ?? '';
        $currcode = $konfigurasiUmum[0]['currcode'] ?? '';
        $idtax = $konfigurasiUmum[0]['idtax'] ?? '';

        $logindate = $this->session->get('logindate'); // dd-mm-yyyy
        $infix = date('ym', strtotime($logindate));

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix,
            'logindate'     => $logindate,
            'prefix'        => $prefix,
            'konfigurasi_umum' => $konfigurasiUmum,
            'currcode'      => $currcode,
            'idtax'         => $idtax,
        ]);
    }

    public function getNextSuffixStockTransfers()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.transfer_location_mst')
            ->select('docno')
            ->like('docno', $like, 'after')
            ->orderBy('docno', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($row) {
            $parts = explode('/', $row['docno']);
            $last  = substr($parts[2], 2); // ambil angka setelah PT/PA/PB
            $next  = str_pad(((int)$last) + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $next = '0001';
        }

        return $this->response->setJSON([
            'success' => true,
            'suffix'  => $kodeSuffix . $next
        ]);
    }


    /* ============================================================
   DELETE DETAIL TRANSFER LOKASI
   Route: deleteTransferLokasiDetail
   ============================================================ */
    public function deleteTransferLokasiDetail()
    {
        $ids = $this->request->getPost('ids');

        if (!$ids || !is_array($ids) || count($ids) === 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data tidak valid / tidak ada yang dipilih'
            ]);
        }

        /* Sanitasi */
        $cleanIds = [];
        foreach ($ids as $id) {
            $v = trim((string) $id);
            if ($v !== '') {
                $cleanIds[] = $v;
            }
        }

        if (count($cleanIds) === 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'ID tidak valid'
            ]);
        }

        /* -------------------------------------------------
           ✅ TABLE YANG BENAR: sc_tmp.transfer_location_dtl
           ------------------------------------------------- */
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.transfer_location_dtl');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS DETAIL) */
        $deletedRows = $this->inventoryLogRowsByIds('sc_tmp.transfer_location_dtl', 'iduniq', $cleanIds);

        try {

            $db->transBegin();

            /* Hapus berdasarkan iduniq */
            $builder->whereIn('iduniq', $cleanIds)->delete();

            $affected = $db->affectedRows();

            if ($affected !== count($cleanIds)) {
                throw new \Exception(
                    'Sebagian data tidak ditemukan. '
                    . 'Diminta: ' . count($cleanIds)
                    . ', Terhapus: ' . $affected
                );
            }

            if ($db->transStatus() === false) {
                throw new \Exception('Transaksi gagal');
            }

            $db->transCommit();

            /* LOG AKTIVITAS : HAPUS DETAIL DRAFT TRANSFER ANTAR LOKASI (I.Q.A.2) */
            $docnoLog = '';
            foreach ($deletedRows as $dr) {
                if (trim((string) ($dr['docno'] ?? '')) !== '') {
                    $docnoLog = trim((string) $dr['docno']);
                    break;
                }
            }

            $this->inventoryLogWrite($docnoLog, 'D', 'I.Q.A.2', array(
                'docno'        => $docnoLog,
                'ids'          => array_values($cleanIds),
                'jumlah'       => count($deletedRows),
                'deleted_data' => $deletedRows,
                'mode'         => 'HAPUS DETAIL DRAFT TRANSFER ANTAR LOKASI',
            ));

            return $this->response->setJSON([
                'success'  => true,
                'message'  => $affected . ' data berhasil dihapus',
                'affected' => $affected
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message('error',
                '[deleteTransferLokasiDetail] ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ]);
        }
    }
    /* ============================================================
       URUTAN DETAIL DRAFT TRANSFER LOKASI (tombol ▲ / ▼)
       ------------------------------------------------------------
       Route   : moveTransferLocationDetailOrder (POST)
       Tabel   : sc_tmp.transfer_location_dtl
       Param   : idurut (bigint), direction (up|down)

       Urutan disimpan pada dua kolom:
         - idurut      : diurutkan ulang (dipakai laporan / posting lama)
         - idurut_view : dinomori 1..n sesuai urutan baru (kolom patch)
       Trigger sc_tmp.fn_tmp_transfer_location_dtl_calc hanya mengisi
       idurut_view saat NULL, sehingga penomoran ulang harus eksplisit.
       ============================================================ */
    public function moveTransferLocationDetailOrder()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Session login tidak ditemukan'
            ]);
        }

        $idurut    = (int) $this->request->getPost('idurut');
        $direction = strtolower(trim((string) $this->request->getPost('direction')));

        if ($idurut <= 0 || ! in_array($direction, ['up', 'down'], true)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter urutan tidak valid'
            ]);
        }

        $rowDetail = $this->db->query(
            "SELECT TRIM(docno) AS docno
               FROM sc_tmp.transfer_location_dtl
              WHERE idurut = ?
                AND TRIM(inputby) = ?
              LIMIT 1",
            [$idurut, $nama]
        )->getRowArray();

        if (! $rowDetail) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data detail tidak ditemukan'
            ]);
        }

        $docno = trim((string) $rowDetail['docno']);

        $rowHeader = $this->db->query(
            "SELECT TRIM(status) AS status
               FROM sc_tmp.transfer_location_mst
              WHERE TRIM(docno) = ?
                AND TRIM(inputby) = ?
              LIMIT 1",
            [$docno, $nama]
        )->getRowArray();

        if ($rowHeader && strtoupper(trim((string) $rowHeader['status'])) === 'F') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Dokumen sudah final, urutan tidak dapat diubah'
            ]);
        }

        $hasViewOrder = $this->_pmkBrngHasColumn('sc_tmp.transfer_location_dtl', 'idurut_view');

        $orderExpr = $hasViewOrder
            ? 'COALESCE(idurut_view, idurut) ASC, idurut ASC'
            : 'idurut ASC';

        $orderRows = $this->db->query(
            "SELECT idurut
               FROM sc_tmp.transfer_location_dtl
              WHERE TRIM(inputby) = ?
                AND TRIM(docno) = ?
              ORDER BY $orderExpr",
            [$nama, $docno]
        )->getResultArray();

        $ids   = array_map('intval', array_column($orderRows, 'idurut'));
        $index = array_search($idurut, $ids, true);

        if ($index === false) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data detail tidak ditemukan'
            ]);
        }

        $target = ($direction === 'up') ? $index - 1 : $index + 1;

        if ($target < 0 || $target >= count($ids)) {
            return $this->response->setJSON([
                'status'  => true,
                'changed' => false,
                'message' => 'Urutan sudah berada di batas'
            ]);
        }

        $this->db->transBegin();

        try {
            $this->_transferLocationSwapIdurut($ids[$index], $ids[$target], $hasViewOrder, $nama, $docno);

            $this->db->transCommit();

            return $this->response->setJSON([
                'status'  => true,
                'changed' => true,
                'message' => 'Urutan detail berhasil diubah'
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'MOVE TRANSFER LOCATION DETAIL GAGAL: ' . $e->getMessage());

            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Gagal mengubah urutan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Tukar posisi dua baris draft transfer lokasi (pola sama dengan PMK).
     * idurut ditukar lewat nilai sementara negatif (idurut bukan bagian
     * primary key — PK = docno + iduniq), lalu idurut_view dinomori ulang
     * 1..n sesuai urutan idurut yang baru.
     */
    private function _transferLocationSwapIdurut($idA, $idB, $hasViewOrder, $nama, $docno)
    {
        $idA = (int) $idA;
        $idB = (int) $idB;

        if ($idA === $idB) {
            return;
        }

        $table = 'sc_tmp.transfer_location_dtl';
        $where = 'idurut = ? AND TRIM(inputby) = ? AND TRIM(docno) = ?';

        $tempId = -1 * (max(abs($idA), abs($idB)) + 1000);

        while ($this->db->query(
            'SELECT 1 FROM ' . $table . ' WHERE idurut = ? LIMIT 1',
            [$tempId]
        )->getRowArray()) {
            $tempId--;
        }

        $this->db->query(
            "UPDATE $table SET idurut = ? WHERE $where",
            [$tempId, $idA, $nama, $docno]
        );

        if ($this->db->affectedRows() < 1) {
            throw new \RuntimeException('Baris pertama tidak dapat dipindah');
        }

        $this->db->query(
            "UPDATE $table SET idurut = ? WHERE $where",
            [$idA, $idB, $nama, $docno]
        );

        if ($this->db->affectedRows() < 1) {
            throw new \RuntimeException('Baris kedua tidak dapat dipindah');
        }

        $this->db->query(
            "UPDATE $table SET idurut = ? WHERE $where",
            [$idB, $tempId, $nama, $docno]
        );

        if (! $hasViewOrder) {
            return;
        }

        /* Samakan idurut_view dengan urutan idurut yang baru. */
        $rows = $this->db->query(
            "SELECT idurut
               FROM sc_tmp.transfer_location_dtl
              WHERE TRIM(inputby) = ?
                AND TRIM(docno) = ?
              ORDER BY idurut ASC",
            [$nama, $docno]
        )->getResultArray();

        $seq = 1;

        foreach ($rows as $row) {
            $this->db->query(
                "UPDATE $table SET idurut_view = ? WHERE $where",
                [$seq, (int) $row['idurut'], $nama, $docno]
            );

            $seq++;
        }
    }

    /* ============================================================
       HAPUS TRANSAKSI TRANSFER LOKASI (header + detail ter-posting)
       Route : delete_trx_transfer_location
       ------------------------------------------------------------
       Tabel target : sc_trx.transfer_location_mst (header)
                      sc_trx.transfer_location_dtl  (detail)

       Catatan posting (mengikuti pola delete_trx_pmk_brng):
        - Stok (sc_trx.stkblc) dan jurnal (sc_trx.jurnal_hd/dt) TIDAK
          dihapus manual. Baris sc_trx.transfer_location_dtl diposting ke
          sc_trx.transaction_dt oleh trigger
          sc_trx.tr_transfer_location_dtl_to_transaction; pada operasi
          DELETE trigger tersebut menghapus transaction_dt sehingga
          trg_transaction_stock & trg_zz_transaction_accounting
          otomatis membalik stok dan jurnal.
        - Karena itu urutan hapus WAJIB detail dahulu, kemudian header.
        - Bila stok sudah terpakai transaksi downstream, trigger
          trg_block_delete_downstream_stock akan menolak (RAISE EXCEPTION);
          seluruh proses di-rollback dan pesan error dikembalikan ke user.

       Hanya dokumen berstatus 'F' (final) yang boleh dihapus.
       Input POST : docno (plain atau hex).
       ============================================================ */
    public function delete_trx_transfer_location()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Session user tidak ditemukan, silakan login ulang.',
            ]);
        }

        /* docno bisa dikirim plain atau hex (mengikuti tautan list) */
        $raw = trim((string) ($this->request->getPost('docno') ?? ''));

        if ($raw === '') {
            $raw = trim((string) $this->request->getPost('id'));
        }

        $raw   = trim(urldecode($raw), " \t\n\r\0\x0B\"'");
        $docno = $raw;

        if ($raw !== '' && strpos($raw, '/') === false && ctype_xdigit($raw) && (strlen($raw) % 2 === 0)) {
            $decoded = @hex2bin($raw);

            if ($decoded !== false && trim($decoded) !== '') {
                $docno = trim($decoded);
            }
        }

        if ($docno === '') {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Doc No Transfer Lokasi tidak ditemukan.',
            ]);
        }

        $db = \Config\Database::connect();

        $header = $db->query(
            "SELECT TRIM(docno) AS docno, TRIM(COALESCE(status, '')) AS status, docdate
               FROM sc_trx.transfer_location_mst
              WHERE BTRIM(docno) = ?",
            [$docno]
        )->getRowArray();

        if (!$header) {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Transaksi ' . $docno . ' tidak ditemukan pada sc_trx.transfer_location_mst.',
            ]);
        }

        $status = trim((string) $header['status']);

        if ($status !== 'F') {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Hanya transaksi berstatus FINAL (F) yang dapat dihapus. Status dokumen saat ini: '
                    . ($status === '' ? '-' : $status) . '.',
            ]);
        }

        /* ==================================================================
           GUARD PERIODE TUTUP (anti bypass)
           Bila docdate transaksi sudah masuk periode yang DITUTUP
           (sc_trx.closeperiod.flagproses = 'TUTUP') maka HAPUS ditolak.
           ================================================================== */
        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();

        if (!empty($closingPeriode)
            && $this->m_persediaan->isPeriodeClosed(trim((string) ($header['docdate'] ?? '')), $closingPeriode)
        ) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }

            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Transaksi ' . $docno . ' tidak dapat dihapus, periode '
                    . ($closingLabel !== '' ? $closingLabel : '') . ' sudah ditutup.',
            ]);
        }

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS PERMANEN) */
        $logHeader = $this->inventoryLogHeader('sc_trx.transfer_location_mst', $docno);
        $logItems  = $this->inventoryLogItems('sc_trx.transfer_location_dtl', $docno);


        $db->transBegin();

        try {

            /* 1. DETAIL -> trigger membalik stok & jurnal otomatis */
            $db->query("DELETE FROM sc_trx.transfer_location_dtl WHERE BTRIM(docno) = ?", [$docno]);

            if ($db->transStatus() === false) {
                throw new \Exception('Gagal menghapus detail transaksi.');
            }

            /* 2. HEADER */
            $db->query("DELETE FROM sc_trx.transfer_location_mst WHERE BTRIM(docno) = ?", [$docno]);

            /* 3. Sisa draft revisi di sc_tmp (bila ada) */
            $db->query(
                "DELETE FROM sc_tmp.transfer_location_dtl
                  WHERE BTRIM(docno) = ?
                     OR BTRIM(COALESCE(docnotmp, '')) = ?",
                [$docno, $docno]
            );
            $db->query(
                "DELETE FROM sc_tmp.transfer_location_mst
                  WHERE BTRIM(docno) = ?
                     OR BTRIM(COALESCE(docnotmp, '')) = ?",
                [$docno, $docno]
            );

            if ($db->transStatus() === false) {
                throw new \Exception('Transaksi gagal diproses.');
            }

            $db->transCommit();

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message('error', 'delete_trx_transfer_location: ' . $e->getMessage());

            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Gagal menghapus transaksi ' . $docno . ': ' . $e->getMessage(),
            ]);
        }

        /* LOG AKTIVITAS : HAPUS PERMANEN TRANSFER ANTAR LOKASI (I.Q.A.2) */
        $logData = $logHeader;
        $logData['docno']       = $docno;
        $logData['jumlah_item'] = count($logItems);
        $logData['items']       = $logItems;
        $logData['deleted_data'] = $logItems;
        $logData['status_lama'] = trim((string) ($header['status'] ?? ''));
        $logData['mode']        = 'HAPUS PERMANEN TRANSFER ANTAR LOKASI';

        $this->inventoryLogWrite($docno, 'D', 'I.Q.A.2', $logData);

        /* ALERT SUKSES DI HALAMAN DAFTAR (SETELAH REDIRECT DARI DETAIL):
           user dapat melihat nomor dokumen terakhir yang dihapus. */
        session()->setFlashdata('success',
            'Transaksi ' . $docno . ' berhasil dihapus. Stok dan jurnal terkait telah dibalik.');

        return $this->response->setJSON([
            'status'   => true,
            'success'  => true,
            'docno'    => $docno,
            'messages' => 'Transaksi ' . $docno . ' berhasil dihapus. Stok dan jurnal terkait telah dibalik.',
        ]);
    }

    /* ============================================================
   CLEAR TRANSFER LOKASI
   - Kembalikan status sc_trx.transfer_location_mst ke 'F'
     untuk dokumen milik user yang masih tertinggal di status
     'E' (mis. Edit dibatalkan sebelum finalize).
   - Hapus TMP header + detail milik user yang login
     (status apa pun: I, E, F, P, C) supaya entry yang
     menggantung benar-benar hilang dari menu transfer_lokasi.
   ============================================================ */

    function clearTransferLokasi()
    {
        $nama = trim($this->session->get('nama'));

        // -------------------------------------------------
        // Validasi session
        // -------------------------------------------------
        if (empty($nama)) {
            return redirect()->to(base_url('persediaan/trans/transfer_lokasi'));
        }

        // -------------------------------------------------
        // Ambil semua data TMP header milik user
        // -------------------------------------------------
        $param = " AND COALESCE(inputby,'') = " . $this->db->escape($nama);
        $dtl   = $this->m_persediaan->q_tmp_transfer_location_mst($param);
        $rows  = $dtl ? $dtl->getResultArray() : [];

        // Kumpulkan docno milik user (untuk hapus detail)
        $docnos = [];
        foreach ($rows as $row) {
            $docno = trim((string) ($row['docno'] ?? ''));
            if ($docno !== '') {
                $docnos[] = $docno;
            }
        }

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM CLEAR) */
        $logRows = [];
        foreach ($rows as $row) {
            $rowDocno = trim((string) ($row['docno'] ?? ''));
            if ($rowDocno === '') {
                continue;
            }

            $logRows[] = [
                'docno'  => $rowDocno,
                'status' => trim((string) ($row['status'] ?? '')),
                'header' => $this->inventoryLogFilterHeaderRow($row),
                'items'  => $this->inventoryLogItems('sc_tmp.transfer_location_dtl', $rowDocno),
            ];
        }


        // -------------------------------------------------
        // Koneksi DB & transaksi
        // -------------------------------------------------
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $now = date('Y-m-d H:i:s');

            // =================================================
            // KEMBALIKAN STATUS TRX KE 'F'
            // Saat user menekan Edit, updateTransfersLocation()
            // mengubah status sc_trx.transfer_location_mst
            // dari 'F'/'P' menjadi 'E'. Jika entry edit dibatalkan
            // (Clear), status dokumen harus kembali ke 'F'.
            // =================================================
            $totalReset = 0;

            // 1) Reset berdasarkan docno yang masih ada di TMP
            if (count($docnos) > 0) {
                $placeholders = implode(',', array_fill(0, count($docnos), '?'));
                $bind = array_merge([$now, $nama], $docnos);

                $db->query(
                    "UPDATE sc_trx.transfer_location_mst
                        SET status = 'F', updatedate = ?, updateby = ?
                      WHERE status = 'E'
                        AND trim(docno) IN ($placeholders)",
                    $bind
                );

                $totalReset += $db->affectedRows();
            }

            // 2) Reset sisa dokumen milik user yang masih tertinggal
            //    di status 'E' (mis. Edit lalu langsung Clear tanpa
            //    menyimpan detail sehingga TMP header tak terbentuk)
            $db->query(
                "UPDATE sc_trx.transfer_location_mst
                    SET status = 'F', updatedate = ?, updateby = ?
                  WHERE status = 'E'
                    AND updateby = ?",
                [$now, $nama, $nama]
            );

            $totalReset += $db->affectedRows();

            // =================================================
            // HAPUS TMP HEADER + DETAIL MILIK USER
            // (berlaku untuk semua status: I, E, F, P, C)
            // =================================================
            if (count($rows) > 0) {

                // 1. Hapus detail berdasarkan pemilik entry
                $db->table('sc_tmp.transfer_location_dtl')
                    ->where('inputby', $nama)
                    ->delete();

                // 1b. Hapus detail lain dengan docno yang sama (jaga-jaga)
                if (count($docnos) > 0) {
                    $db->table('sc_tmp.transfer_location_dtl')
                        ->whereIn('docno', $docnos)
                        ->delete();
                }

                // 2. Hapus header
                $db->table('sc_tmp.transfer_location_mst')
                    ->where('inputby', $nama)
                    ->delete();
            }

            // 3. Cek status transaksi
            if ($db->transStatus() === false) {
                throw new \Exception('Gagal memproses clear Transfer Lokasi');
            }

            $db->transCommit();

            /* LOG AKTIVITAS : CLEAR TRANSFER ANTAR LOKASI (I.Q.A.2) */
            foreach ($logRows as $lr) {
                $actionLog = ($lr['status'] === 'E') ? 'C' : 'D';
                $logData   = $lr['header'];
                $logData['docno']        = $lr['docno'];
                $logData['status_lama']  = $lr['status'];
                $logData['status_baru']  = ($actionLog === 'C') ? 'F' : '';
                $logData['jumlah_item']  = count($lr['items']);
                $logData['items']        = $lr['items'];
                $logData['deleted_data'] = ($actionLog === 'D') ? $lr['items'] : [];
                $logData['mode']         = ($actionLog === 'C')
                    ? 'BATAL EDIT TRANSFER ANTAR LOKASI (STATUS KEMBALI F)'
                    : 'HAPUS DRAFT TRANSFER ANTAR LOKASI';

                $this->inventoryLogWrite($lr['docno'], $actionLog, 'I.Q.A.2', $logData);
            }

            $countTmp = count($rows);
            $msg = array();
            if ($countTmp > 0) {
                $msg[] = $countTmp . ' entry TMP dihapus';
            }
            if ($totalReset > 0) {
                $msg[] = $totalReset . ' dokumen dikembalikan ke status F';
            }

            /* Sertakan nomor dokumen yang ikut di-clear agar user tahu
               dokumen terakhir yang dihapus / dikembalikan statusnya. */
            $docnoInfo = '';
            if (count($docnos) > 0) {
                $docnoInfo = ' No. Dokumen : '
                    . implode(', ', array_slice($docnos, 0, 5))
                    . (count($docnos) > 5 ? ', ...' : '') . '.';
            }

            $pesan = count($msg) > 0
                ? 'Clear berhasil. ' . implode(', ', $msg) . '.' . $docnoInfo
                : 'Tidak ada entry menggantung untuk di-clear.';

            log_message('info',
                '[clearTransferLokasi] User=' . $nama .
                ' reset=' . $totalReset .
                ' clearedTmp=' . $countTmp);

            return redirect()->to(base_url('persediaan/trans/transfer_lokasi'))
                ->with('success', $pesan);

        } catch (\Throwable $e) {

            // Rollback transaksi
            $db->transRollback();

            log_message('error',
                '[clearTransferLokasi] User=' . $nama .
                ' error=' . $e->getMessage());

            return redirect()->to(base_url('persediaan/trans/transfer_lokasi'))
                ->with('error', 'Clear gagal: ' . $e->getMessage());
        }
    }



    /* AJUSTMENT STOCK */
    function ajustment_stock()
    {
        //I.Q.A.3
        $data['title']="Ajustment Stock";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.3'; $versirelease='I.Q.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.Q.A.3'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }
        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_persediaan->q_tmp_ajustment_stock_mst($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        $data['periodeTutup'] = false;
        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            $data['periodeTutup'] = true;
            $data['periodeInfo']  = [
                'periode'    => trim($dtlPeriode['periode']),
                'keterangan' => trim($dtlPeriode['keterangan']),
            ];
        }
        /* ===================================================== */

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('persediaan/trans/clear_ajustment_stock');
            $urlnext = base_url('persediaan/trans/add_ajustment_stock_mst');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.Q.A.3';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('persediaan/ajustment_stock/v_ajustment_stock',$data);


    }

    function list_trx_ajustment_stock_mst(){
        $list = $this->m_persediaan->get_trx_ajustment_stock_mst_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.Q.A.3';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint  = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView   = isset($datadtl['dtl_akses']['a_view'])   && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canInput  = isset($datadtl['dtl_akses']['a_input'])  && trim($datadtl['dtl_akses']['a_input']) === 't';
        $canDelete  = isset($datadtl['dtl_akses']['a_delete'])  && trim($datadtl['dtl_akses']['a_delete']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status    = strtoupper(trim($lm->status));
            $docno     = trim($lm->docno);
            $docnoHex  = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $deleteBtn = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->pemohon) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) !== 'DITARIK PO'
            ) {

                $updateBtn = '
                    <a class="dropdown-item bg-warning" 
                    href="' . base_url('persediaan/trans/updateAjustmentStock') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update Transfers Location : ' . $docno . '\')">
                        <i class="fa fa-edit"></i> Update 
                    </a>';
            }

            if ($canView) {
                $detailBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('persediaan/trans/detailAjustmentStock') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                        <i class="fa fa-eye"></i> Detail 
                    </a>';
            }

            if ($canPrint) {
                $printBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('persediaan/trans/showPrintAjustmentStock') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print Transfer Lokasi : ' . $docno . '\')">
                        <i class="fa fa-print"></i> Print 
                    </a>';
            }

            if ($canDelete) {
                $deleteBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#FF7C7CD6;" 
                    href="' . base_url('persediaan/trans/cancelAjustmentStock') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Batal Transaksi : ' . $docno . '\')">
                        <i class="fa fa-trash"></i> Cancel 
                    </a>';
            }

            // =========================
            // RULE STATUS
            // =========================
            $menuContent = '';

            if ($status === 'P' or $status === 'C') {

                // hanya detail jika ada akses
                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                // selain status tersebut → tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canDelete)   $menuContent .= $deleteBtn;
            }

            // =========================
            // Final Dropdown (jangan tampil kalau kosong)
            // =========================
            if ($menuContent !== '') {

                $dropdownMenu = '
                    <div class="dropdown">
                        <button class="btn btn-primary btn-sm dropdown-toggle" 
                                type="button" 
                                data-bs-toggle="dropdown" 
                                aria-expanded="false">
                            <i class="fa fa-bars"></i>
                        </button>
                        <div class="dropdown-menu">
                            ' . $menuContent . '
                        </div>
                    </div>';

            } else {

                // Tidak punya hak akses apapun
                $dropdownMenu = '';
            }

            $status = strtoupper(trim($lm->status));
            $statusLabel = htmlspecialchars(trim((string) ($lm->nmstatus ?? '')), ENT_QUOTES, 'UTF-8');
            $badge = 'secondary'; // default grey

            switch ($status) {

                case 'C':
                case 'D':
                    $badge = 'danger'; // merah
                    break;

                case 'I':
                    $badge = 'secondary'; // abu default
                    break;

                case 'E':
                    $badge = 'primary'; // biru
                    break;

                case 'F':
                    $badge = 'success'; // hijau
                    break;

                case 'A':
                case 'A1':
                case 'A2':
                case 'A3':
                    $badge = 'primary'; // biru
                    break;

                case 'P':
                    $badge = 'success'; // hijau
                    break;
            }

            $statusBadge = '<span class="badge bg-'.$badge.' text-dark w-100" style="font-size:14px;display:block;padding:6px 8px;">'.$statusLabel.'</span>';

            $row[] = $no;
            $row[] = $dropdownMenu;
            $row[] = htmlspecialchars(trim((string) $lm->docno), ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars(trim((string) $lm->docref), ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars(trim((string) $lm->cabang), ENT_QUOTES, 'UTF-8');
            $row[] = !empty($lm->docdate) ? date('d-m-Y', strtotime(trim((string) $lm->docdate))) : '';
            $row[] = htmlspecialchars(trim((string) ($lm->inputby ?? '')), ENT_QUOTES, 'UTF-8');
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = htmlspecialchars(trim((string) $lm->description), ENT_QUOTES, 'UTF-8');
            $row[] = '<div class="text-center">' . $statusBadge . '</div>';


$data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->trx_ajustment_stock_mst_view_count_all(),
            "recordsFiltered" => $this->m_persediaan->trx_ajustment_stock_mst_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Ambil harga persediaan (avg_cost) untuk auto-fill di adjustment stock.
     *
     * Route: GET/POST /persediaan/trans/getHargaPersediaan
     *
     * Parameter:
     *   - idbarang
     *   - idlocation
     *   - batch
     *
     * Response:
     *   { "success": true, "valqty": 12345.67, "avg_cost": 12345.67, "qty": 100 }
     */
    public function getHargaPersediaan()
    {
        $idbarang   = trim($this->request->getPost('idbarang')   ?? $this->request->getGet('idbarang')   ?? '');
        $idlocation = trim($this->request->getPost('idlocation') ?? $this->request->getGet('idlocation') ?? '');
        $batch      = trim($this->request->getPost('batch')      ?? $this->request->getGet('batch')      ?? '');

        if ($idbarang === '' || $idlocation === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'idbarang dan idlocation wajib diisi'
            ]);
        }

        // Ambil avg_cost dari stkblc_avgcost
        $row = $this->db->query("
        SELECT 
            ac.avg_cost,
            ac.qty,
            ac.total_value
        FROM sc_trx.stkblc_avgcost ac
        WHERE TRIM(ac.idbarang::TEXT)   = ?
          AND TRIM(ac.idlocation::TEXT) = ?
          AND TRIM(COALESCE(ac.batch::TEXT, '')) = ?
        LIMIT 1
    ", [$idbarang, $idlocation, $batch])->getRowArray();

        if (!$row) {
            // Fallback: ambil dari stkblc.unitcost terakhir (IN)
            $row2 = $this->db->query("
            SELECT 
                sb.unitcost AS avg_cost,
                0 AS qty,
                0 AS total_value
            FROM sc_trx.stkblc sb
            WHERE TRIM(sb.idbarang::TEXT)   = ?
              AND TRIM(sb.idlocation::TEXT) = ?
              AND TRIM(COALESCE(sb.batch::TEXT, '')) = ?
              AND sb.type_in_out = 'IN'
              AND sb.unitcost > 0
            ORDER BY sb.docdate DESC, sb.id DESC
            LIMIT 1
        ", [$idbarang, $idlocation, $batch])->getRowArray();

            if ($row2) {
                return $this->response->setJSON([
                    'success'  => true,
                    'valqty'   => (float) $row2['avg_cost'],
                    'avg_cost' => (float) $row2['avg_cost'],
                    'qty'      => 0,
                    'source'   => 'STKBLC_FALLBACK',
                ]);
            }

            return $this->response->setJSON([
                'success'  => true,
                'valqty'   => 0,
                'avg_cost' => 0,
                'qty'      => 0,
                'source'   => 'NOT_FOUND',
            ]);
        }

        return $this->response->setJSON([
            'success'  => true,
            'valqty'   => (float) $row['avg_cost'],
            'avg_cost' => (float) $row['avg_cost'],
            'qty'      => (float) $row['qty'],
            'total_value' => (float) $row['total_value'],
            'source'   => 'AVGCOST',
        ]);
    }
    function add_ajustment_stock_mst(){
        /* Penambahan Squence */
        $data['title']="Add Ajustment Stock";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.3'; $versirelease='I.Q.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.Q.A.3'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }

        $param = " and trim(inputby)='$nama'";
        $data['mst'] = $this->m_persediaan->q_tmp_ajustment_stock_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/ajustment_stock'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_persediaan->q_tmp_ajustment_stock_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('persediaan/ajustment_stock/v_add_ajustment_stock',$data);
    }


    public function save_ajustment_stock_detail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = strtoupper(trim($this->request->getPost('docno')));
        $idurut = $this->request->getPost('idurut');
        $iduniq = trim($this->request->getPost('iduniq'));   // ✅ tambah iduniq

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }

        /* Sanitasi lebar kolom (idbarang dari Select2 bisa berbentuk id gabungan
           idbarang||||idlocation dan bisa melebihi character(20)). */
        $idbarangDtl = strtoupper(trim((string) $this->request->getPost('idbarang')));
        $idbarangDtl = trim(explode('|', $idbarangDtl)[0]);
        $idbarangDtl = substr($idbarangDtl, 0, 20);

        $nmbarangDtl = substr(strtoupper(trim((string) $this->request->getPost('nmbarang'))), 0, 150);
        $unitDtl     = substr(strtoupper(trim((string) $this->request->getPost('unit'))), 0, 20);
        $locDtl      = substr(strtoupper(trim((string) $this->request->getPost('idlocation_dtl'))), 0, 30);
        $batchDtl    = substr(strtoupper(trim((string) $this->request->getPost('batch'))), 0, 50);

        $db = $this->db;
        $db->transStart();

        try {

            $builderHeader = $db->table('sc_tmp.ajustment_stock_mst');

            $exists = $builderHeader
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->countAllResults();

            $reload = false;

            // ============================================================
            // INSERT HEADER JIKA BELUM ADA
            // ============================================================
            if ($exists == 0) {

                $insertHeader = $builderHeader->insert([
                    'docno'          => $docno,
                    'doctype'        => 'AJUSTMENT_STOCK',
                    'docref'         => trim($this->request->getPost('docref')),
                    'docdate'        => trim($this->request->getPost('docdate')),
                    'cabang'         => trim($this->request->getPost('cabang')),
                    // 'cabang_sent' => trim($this->request->getPost('cabang_sent')),
                    'pemohon'        => strtoupper(trim($this->request->getPost('pemohon'))),
                    // 'estpakai'    => $this->request->getPost('estpakai'),
                    // 'idlocation_from'    => strtoupper(trim($this->request->getPost('idlocation_from'))),
                    // 'idlocation_to'      => strtoupper(trim($this->request->getPost('idlocation_to'))),
                    // 'idlocation_transit' => strtoupper(trim($this->request->getPost('idlocation_transit'))),

                    // ✅ Tambah field yang sebelumnya hilang
                    'currency'       => strtoupper(trim($this->request->getPost('currency'))) ?: 'IDR',
                    'kurs'           => floatval($this->request->getPost('kurs')) ?: 1,
                    'isinclusive'    => strtoupper(trim($this->request->getPost('isinclusive'))) ?: 'NO',
                    'idtax'          => strtoupper(trim($this->request->getPost('idtax'))) ?: 'NON',

                    'status'         => 'E',
                    'description'    => strtoupper(trim($this->request->getPost('keterangan'))),
                    'inputby'        => $nama,
                    'inputdate'      => date('Y-m-d H:i:s'),
                ]);

                if (!$insertHeader) {
                    $error = $db->error();
                    $db->transRollback();

                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $error['message'] ?? 'Gagal insert header'
                    ]);
                }

                $reload = true;
            }

            // ============================================================
            // CEK DUPLIKAT DETAIL
            // ============================================================
            $builderDetail = $db->table('sc_tmp.ajustment_stock_dtl');

            if ($iduniq) {
                // ✅ Pakai iduniq (TEXT), BUKAN idurut (BIGINT)
                $cekDtl = $builderDetail
                    ->where('docno', $docno)
                    ->where('iduniq', $iduniq)
                    ->countAllResults();

                $isUpdate = ($cekDtl > 0);
            } else {
                $isUpdate = false;
            }

            // ============================================================
            // DATA DETAIL
            // ============================================================
            $dataDtl = [
                'docno'        => $docno,
                'doctype'      => 'AJUSTMENT_STOCK',
                'docref'       => trim($this->request->getPost('docref')),
                'idbarang'     => $idbarangDtl,
                'nmbarang'     => $nmbarangDtl,
                'unit'         => $unitDtl,
                'qtystock'     => floatval($this->request->getPost('qtystock')),
                'qty'          => floatval($this->request->getPost('qty')),
                'dk'           => strtoupper(trim($this->request->getPost('dk'))),          // D / K
                'currency'     => strtoupper(trim($this->request->getPost('currency'))) ?: 'IDR',
                'valqty'       => floatval($this->request->getPost('valqty')),               // harga satuan
                'idlocation'   => $locDtl, // ✅ fix mapping
                'batch'        => $batchDtl,
                'description'  => strtoupper(trim($this->request->getPost('description'))),
                'val'          => floatval($this->request->getPost('val')),                  // nilai total
                'valsum'       => floatval($this->request->getPost('valsum')),               // nilai + tax
                'status'       => 'E',
                'inputby'      => $nama,
                'inputdate'    => date('Y-m-d H:i:s'),
                'iduniq'       => $iduniq ?: md5($docno . '|' . microtime(true)),
            ];

            // ============================================================
            // UPDATE atau INSERT DETAIL
            // ============================================================
            if ($isUpdate) {

                // UPDATE by iduniq
                $update = $builderDetail
                    ->where('docno', $docno)
                    ->where('iduniq', $iduniq)
                    ->update($dataDtl);

                if (!$update) {
                    $error = $db->error();
                    $db->transRollback();
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $error['message'] ?? 'Gagal update detail'
                    ]);
                }

            } else {

                // INSERT baru
                $insertDtl = $builderDetail->insert($dataDtl);

                if (!$insertDtl) {
                    $error = $db->error();
                    $db->transRollback();
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $error['message'] ?? 'Gagal insert detail'
                    ]);
                }
            }

            // ============================================================
            // COMMIT
            // ============================================================
            $db->transComplete();

            if ($db->transStatus() === false) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transaksi gagal'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => $isUpdate
                    ? 'Data detail berhasil diupdate'
                    : 'Data detail berhasil disimpan',
                'reload'  => $reload,
                'iduniq'  => $dataDtl['iduniq'],
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage(),
            ]);
        }
    }


    function showing_ajustment_stock_mst_tmp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_persediaan->q_tmp_ajustment_stock_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_tmp_ajustment_stock_dtl()
    {
        $id = $this->request->getGet('id');
        $nama=trim($this->session->get('nama'));
        $data = $this->m_persediaan
            ->q_tmp_ajustment_stock_dtl(" and inputby='$nama' and iduniq='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    // UNTUK TRX
    function showing_ajustment_stock_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_persediaan->q_trx_ajustment_stock_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_trx_ajustment_stock_mst_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_persediaan
            ->q_trx_ajustment_stock_mst_dtl(" and idurut='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function final_ajustment_stock_mst(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_persediaan->q_tmp_ajustment_stock_mst($param);
        $tmpHeader = $header->getRowArray();
        $status = trim((string) ($tmpHeader['status'] ?? ''));
        $cek = $this->m_persediaan->q_tmp_ajustment_stock_mst($paramdtl);
        $cek2 = $this->m_persediaan->q_tmp_ajustment_stock_mst($paramdtl2);


        $builder = $this->db->table(' sc_tmp.ajustment_stock_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.Q.A.1');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.Q.A.3',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/persediaan/trans/addTransferLokasi'));
        } else {
            // Ambil dari request POST
            //$pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $keterangan = strtoupper(trim($this->request->getPost('keterangan')));
//

            // Update data header dulu sebelum set status F
            $updateHeader = [
//                'docdate'      => $docdateph,
//                'pemohon'       => $pemohon,
                'description'        => $keterangan,
//                'estpakai' => $estpakaiph,
            ];

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM FINALISASI) */
            $logDocno    = trim((string) ($tmpHeader['docno'] ?? ''));
            $logData     = null;
            $logIsUpdate = false;

            if ($logDocno !== '') {
                $logIsUpdate = $this->inventoryLogExists('sc_trx.ajustment_stock_mst', $logDocno);

                list($logData, $logIsUpdate) = $this->inventoryLogFinalData(
                    'sc_tmp.ajustment_stock_mst',
                    'sc_tmp.ajustment_stock_dtl',
                    'sc_trx.ajustment_stock_mst',
                    $logDocno,
                    $logIsUpdate ? 'FINALISASI ULANG (EDIT)' : 'FINALISASI BARU'
                );
            }


            $info = array(
                'status' => 'F',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama
            );
            $builder->where('inputby',$nama);
            if ($builder->update($info)) {
                /* LOG AKTIVITAS : FINALISASI AJUSTMENT STOCK (I.Q.A.3) */
                if ($logData !== null) {
                    $this->inventoryLogWrite($logDocno, $logIsUpdate ? 'U' : 'I', 'I.Q.A.3', $logData);
                }


                $paramerror=" and userid='$nama' and modul='I.Q.A.1'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/persediaan/trans/ajustment_stock'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.Q.A.1',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/persediaan/trans/addTransferLokasi'));
            }



        }

    }

    public function list_tmp_ajustment_stock_dtl_grid()
    {
        $nama  = trim($this->session->get('nama'));
        $docno = trim((string) $this->request->getPost('docno'));

        $builder = $this->db->table('sc_tmp.ajustment_stock_dtl');
        $builder->where('inputby', $nama);
        if ($docno !== '') { $builder->where('docno', $docno); }
        $builder->orderBy('idurut');

        $rows = $builder->get()->getResultArray();
        $out  = [];

        foreach ($rows as $r) {
            $out[] = [
                'iduniq'      => (string) ($r['iduniq'] ?? ''),
                'idbarang'    => trim((string) ($r['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($r['nmbarang'] ?? '')),
                'idlocation'  => trim((string) ($r['idlocation'] ?? '')),
                'dk'          => strtoupper(trim((string) ($r['dk'] ?? 'D'))),
                'batch'       => trim((string) ($r['batch'] ?? '')),
                'unit'        => trim((string) ($r['unit'] ?? '')),
                'qty'         => (float) ($r['qty'] ?? 0),
                'qtystock'    => (float) ($r['qtystock'] ?? 0),
                'valqty'      => (float) ($r['valqty'] ?? 0),
                'val'         => (float) ($r['val'] ?? 0),
                'valsum'      => (float) ($r['valsum'] ?? 0),
                'description' => trim((string) ($r['description'] ?? '')),
            ];
        }

        return $this->response->setJSON(['status' => true, 'rows' => $out]);
    }


    function list_tmp_ajustment_stock_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_persediaan->get_tmp_ajustment_stock_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->iduniq;
            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->idlocation;
            $row[] = $lm->dk;
            $row[] = $lm->batch;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->valqty, 2, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->get_tmp_ajustment_stock_dtl_view($docno),
            "recordsFiltered" => $this->m_persediaan->tmp_ajustment_stock_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function updateAjustmentStock()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_persediaan->q_trx_ajustment_stock_mst($param)->getRowArray();
        $status = trim($dtl['status']);

        if ($status === 'F' || $status === 'P') {

            $info = array(
                'status' => 'E',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama,
            );
            $builder = $this->db->table('sc_trx.ajustment_stock_mst');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            /* LOG AKTIVITAS : BUKA AJUSTMENT STOCK UNTUK EDIT (I.Q.A.3) */
            $logData = $this->inventoryLogFilterHeaderRow(is_array($dtl) ? $dtl : array());
            $logData['docno']       = $docno;
            $logData['status_lama'] = $status;
            $logData['status_baru'] = 'E';
            $logData['mode']        = 'EDIT ULANG AJUSTMENT STOCK';

            $this->inventoryLogWrite($docno, 'E', 'I.Q.A.3', $logData);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('persediaan/trans/add_ajustment_stock_mst'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('persediaan/trans/ajustment_stock'));
        }
    }

    function cancelAjustmentStock()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_persediaan->q_trx_ajustment_stock_mst($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/ajustment_stock'));
        }

        if ($status === 'F' or $status === 'P') {

            $info = array(
                'status' => 'C',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama,
            );
            $builder = $this->db->table('sc_trx.ajustment_stock_mst');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            /* LOG AKTIVITAS : CANCEL / BATAL AJUSTMENT STOCK (I.Q.A.3) */
            $logData = $this->inventoryLogFilterHeaderRow(is_array($dtl) ? $dtl : array());
            $logData['docno']       = $docno;
            $logData['status_lama'] = $status;
            $logData['status_baru'] = 'C';
            $logData['mode']        = 'CANCEL AJUSTMENT STOCK';

            $this->inventoryLogWrite($docno, 'C', 'I.Q.A.3', $logData);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('persediaan/trans/ajustment_stock'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('persediaan/trans/ajustment_stock'));
        }
    }

    function detailAjustmentStock()
    {
        /* Penambahan Squence */
        $data['title']="Detail Ajustment Stock";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
        }
        $kodemenu='I.Q.A.3'; $versirelease='I.Q.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.Q.A.3'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }

        $decoded_docno = hex2bin($docno); // Decode docno yang dikirim dalam bentuk hex
        $param = " and coalesce(docno,'') = '$decoded_docno'";
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_persediaan->q_trx_ajustment_stock_mst($param)->getRowArray();
        $data['hdr'] = $this->hdrDetailPersediaan($data['dtldata']);
        return $this->template->render('persediaan/ajustment_stock/v_detail_ajustment_stock',$data);
    }

    public function getBranch_ajustment_stock()
    {
        $idbranch = trim($this->request->getGet('idbranch'));

        $row = $this->db->table('sc_mst.branchjob')
            ->select('nmbranch')
            ->where('idbranch', $idbranch)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cabang tidak ditemukan'
            ]);
        }

        // mapping nmbranch → kode suffix
        $map = [
            'PT JATIM TAMAN STEEL MFG' => 'PT',
            'PLANT I'                 => 'PA',
            'PLANT II'                => 'PB',
        ];

        $kodeSuffix = $map[trim($row['nmbranch'])] ?? '';

        if ($kodeSuffix === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mapping cabang belum diset'
            ]);
        }

        $konfigurasiUmum = $this->db
            ->table('sc_mst.konfigurasi_umum')
            ->get()
            ->getResultArray(); // Ini mengembalikan array of objects/arrays


        // Karena hanya 1 row, ambil index ke-0
        $prefix = trim($konfigurasiUmum[0]['adjusmentstock']) ?? '';
        $currcode = $konfigurasiUmum[0]['currcode'] ?? '';
        $idtax = $konfigurasiUmum[0]['idtax'] ?? '';

        $logindate = $this->session->get('logindate'); // dd-mm-yyyy
        $infix = date('ym', strtotime($logindate));

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix,
            'logindate'     => $logindate,
            'prefix'        => $prefix,
            'konfigurasi_umum' => $konfigurasiUmum,
            'currcode'      => $currcode,
            'idtax'         => $idtax,
        ]);
    }

    public function getNextSuffix_ajustment_stock()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.ajustment_stock_mst')
            ->select('docno')
            ->like('docno', $like, 'after')
            ->orderBy('docno', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($row) {
            $parts = explode('/', $row['docno']);
            $last  = substr($parts[2], 2); // ambil angka setelah PT/PA/PB
            $next  = str_pad(((int)$last) + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $next = '0001';
        }

        return $this->response->setJSON([
            'success' => true,
            'suffix'  => $kodeSuffix . $next
        ]);
    }


    function clear_ajustment_stock()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_persediaan->q_tmp_ajustment_stock_mst($param);
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('persediaan/trans/pp'));
        // }
        $logRow    = $dtl->getRowArray();
        $status    = trim((string) ($logRow['status'] ?? ''));
        $docnoLog  = trim((string) ($logRow['docno'] ?? ''));
        $logItems  = $this->inventoryLogItems('sc_tmp.ajustment_stock_dtl', $docnoLog);
        $builder = $this->db->table('sc_tmp.ajustment_stock_mst');
        $builder_dtl = $this->db->table('sc_tmp.transfer_location_dtl_mst');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();

            /* LOG AKTIVITAS : HAPUS DRAFT AJUSTMENT STOCK (I.Q.A.3) */
            $this->inventoryLogWrite($docnoLog, 'D', 'I.Q.A.3', array(
                'docno'        => $docnoLog,
                'status_lama'  => $status,
                'jumlah_item'  => count($logItems),
                'items'        => $logItems,
                'mode'         => 'HAPUS DRAFT AJUSTMENT STOCK',
            ));
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('persediaan/trans/ajustment_stock'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                /* LOG AKTIVITAS : BATAL DRAFT AJUSTMENT STOCK (I.Q.A.3) */
                $this->inventoryLogWrite($docnoLog, 'C', 'I.Q.A.3', array(
                    'docno'       => $docnoLog,
                    'status_lama' => $status,
                    'status_baru' => 'C',
                    'jumlah_item' => count($logItems),
                    'mode'        => 'BATAL DRAFT AJUSTMENT STOCK',
                ));

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('persediaan/trans/ajustment_stock'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('persediaan/trans/ajustment_stock'));
        }

    }

    public function deleteAjustmentStockDetail()
    {
        $ids = $this->request->getPost('ids');

        if (!$ids || !is_array($ids)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data tidak valid'
            ]);
        }

        $ids = array_values(array_filter(array_map('trim', $ids)));

        if (empty($ids)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ada data yang dipilih'
            ]);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('sc_tmp.ajustment_stock_dtl');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS DETAIL) */
        $deletedRows = $this->inventoryLogRowsByIds('sc_tmp.ajustment_stock_dtl', 'iduniq', $ids);

        try {
            $db->transBegin();

            // ✅ Pakai iduniq, BUKAN idurut
            $existing = $builder
                ->select('iduniq, docno')
                ->whereIn('iduniq', $ids)
                ->get()
                ->getResultArray();

            if (empty($existing)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            $foundIds = array_column($existing, 'iduniq');

            $builder->whereIn('iduniq', $foundIds)->delete();
            $deleted = $db->affectedRows();

            if ($deleted === 0) {
                throw new \Exception('Tidak ada data yang terhapus');
            }

            $docnos = array_unique(array_column($existing, 'docno'));

            foreach ($docnos as $docno) {
                $sisa = $db->table('sc_tmp.ajustment_stock_dtl')
                    ->where('docno', $docno)
                    ->countAllResults();

                if ($sisa === 0) {
                    $db->table('sc_tmp.ajustment_stock_mst')
                        ->where('docno', $docno)
                        ->delete();
                }
            }

            $db->transCommit();

            /* LOG AKTIVITAS : HAPUS DETAIL DRAFT AJUSTMENT STOCK (I.Q.A.3) */
            $docnoLog = trim((string) ($docnos[0] ?? ''));

            $this->inventoryLogWrite($docnoLog, 'D', 'I.Q.A.3', array(
                'docno'        => $docnoLog,
                'ids'          => array_values($foundIds),
                'jumlah'       => count($deletedRows),
                'deleted_data' => $deletedRows,
                'mode'         => 'HAPUS DETAIL DRAFT AJUSTMENT STOCK',
            ));

            return $this->response->setJSON([
                'success' => true,
                'message' => $deleted . ' data berhasil dihapus',
                'deleted' => $deleted
            ]);

        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus: ' . $e->getMessage()
            ]);
        }
    }


    function list_trx_ajustment_stock_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_persediaan->get_trx_ajustment_stock_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->idlocation;
            $row[] = $lm->dk;
            $row[] = $lm->batch;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->valqty, 2, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->trx_ajustment_stock_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_persediaan->trx_ajustment_stock_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /* ============================================================
       GRID READ-ONLY — detail transaksi adjustment stock (JSON)
       Dipakai halaman view v_detail_ajustment_stock.php
       ============================================================ */
    public function list_trx_ajustment_stock_dtl_grid()
    {
        $docno = trim((string) $this->request->getGet('docno'));

        if ($docno === '') {
            return $this->response->setJSON(['success' => true, 'items' => []]);
        }

        try {
            $rows = $this->db->table('sc_trx.ajustment_stock_dtl')
                ->select('idurut, iduniq, docno, idbarang, nmbarang, idlocation, dk, batch, '
                    . 'unit, qty, qtystock, valqty, val, valsum, description')
                ->where('docno = ' . $this->db->escape($docno))
                ->orderBy('idurut', 'asc')
                ->get()
                ->getResultArray();

            $items = [];

            foreach ($rows as $row) {
                $items[] = [
                    'idurut'      => (int) ($row['idurut'] ?? 0),
                    'iduniq'      => trim((string) ($row['iduniq'] ?? '')),
                    'idbarang'    => trim((string) ($row['idbarang'] ?? '')),
                    'nmbarang'    => trim((string) ($row['nmbarang'] ?? '')),
                    'idlocation'  => trim((string) ($row['idlocation'] ?? '')),
                    'dk'          => strtoupper(trim((string) ($row['dk'] ?? 'D'))),
                    'batch'       => trim((string) ($row['batch'] ?? '')),
                    'unit'        => trim((string) ($row['unit'] ?? '')),
                    'qty'         => (float) ($row['qty'] ?? 0),
                    'qtystock'    => (float) ($row['qtystock'] ?? 0),
                    'valqty'      => (float) ($row['valqty'] ?? 0),
                    'val'         => (float) ($row['val'] ?? 0),
                    'valsum'      => (float) ($row['valsum'] ?? 0),
                    'description' => trim((string) ($row['description'] ?? '')),
                ];
            }
        } catch (\Throwable $e) {
            log_message('error', '[list_trx_ajustment_stock_dtl_grid] ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage(),
                'items'   => [],
            ]);
        }

        return $this->response->setJSON(['success' => true, 'items' => $items]);
    }

    function ajustment_item_value()
    {
        echo 'UNDER CONSTUCTION';
        //I.Q.A.4
    }





    /* PEMAKAIAN BARANG  */
    function pmk_brng()
    {
        //I.Q.A.5
        $data['title']="Pemakaian Barang";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.5'; $versirelease='I.Q.A.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.Q.A.5'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }
        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_persediaan->q_tmp_pmk_brng_mst($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        $data['periodeTutup'] = false;
        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            $data['periodeTutup'] = true;
            $data['periodeInfo']  = [
                'periode'    => trim($dtlPeriode['periode']),
                'keterangan' => trim($dtlPeriode['keterangan']),
            ];
        }
        /* ===================================================== */

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('persediaan/trans/clear_pmk_brng');
            $urlnext = base_url('persediaan/trans/add_pmk_brng_mst');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.Q.A.5';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();

        /* ===== SCOPE CABANG (SESSION) ===== */
        $data['branchScope'] = $this->branchScopeInfo();
        $data['dtl_branch']  = $this->branchScopeIsAll()
            ? $this->m_global->q_branchjob('')->getResultArray()
            : [];

        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('persediaan/pmk_brng/v_pmk_brng',$data);


    }

    function list_trx_pmk_brng_mst(){
        $list = $this->m_persediaan->get_trx_pmk_brng_mst_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.Q.A.5';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint  = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView   = isset($datadtl['dtl_akses']['a_view'])   && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canInput  = isset($datadtl['dtl_akses']['a_input'])  && trim($datadtl['dtl_akses']['a_input']) === 't';

            /* ====== PERIODE CLOSING TERAKHIR (untuk disable tombol Update) ====== */
            $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();
            $closingLabel   = '' ;

            if (!empty($closingPeriode)) {
                $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

                if ($closingLabel === '') {
                    $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
                }
            }

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status    = strtoupper(trim($lm->status));
            $docno     = trim($lm->docno);
            $docnoHex  = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $jurnalBtn = '';
            $clearBtn  = '';

            /* docdate transaksi masuk periode yang sudah ditutup? */
            $isClosed = $this->m_persediaan->isPeriodeClosed(trim((string) $lm->docdate), $closingPeriode);

            // =========================
            // Build button by access
            // =========================

            /* TUGAS 3: tombol Update HANYA untuk transaksi FINAL ('F' / 'P').
               Status 'E' (Entry/Draft) tidak boleh di-update (hidden).
               Dokumen lama tanpa pemohon (kosong) tetap boleh di-update
               selama user punya hak a_update. */
            $pemohon       = trim((string) $lm->pemohon);
            $isRowOwner    = ($pemohon === '' || $pemohon === $nama);

            if ($canUpdate && in_array($status, array('F', 'P'), true) && $isRowOwner && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) !== 'DITARIK '
            ) {

                if ($isClosed) {

                    /* docdate sudah masuk periode closing -> Update tidak dapat diklik */
                    $closedTitle = 'Tidak dapat diupdate, periode sudah ditutup.';

                    if ($closingLabel !== '') {
                        $closedTitle = 'Tidak dapat diupdate, periode ' . $closingLabel . ' sudah ditutup.';
                    }

                    $closedTitleEsc = htmlspecialchars($closedTitle, ENT_QUOTES, 'UTF-8');

                    $updateBtn = '
                        <span class="dropdown-item bg-warning disabled pmk-item-closed"
                              role="button"
                              aria-disabled="true"
                              title="' . $closedTitleEsc . '"
                              style="cursor:not-allowed;pointer-events:auto;opacity:.65;">
                            <i class="fa fa-edit"></i> Update
                            <small style="font-weight:700;">(Periode Tutup)</small>
                        </span>';
                } else {

                    $updateBtn = '
                        <a class="dropdown-item bg-warning"
                        href="' . base_url('persediaan/trans/updatePmkBrg') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                        onclick="return guardPeriodeTutup(event) && confirm(\'Update Pemakaian Barang : ' . $docno . '\')">
                            <i class="fa fa-edit"></i> Update
                        </a>';
                }
            }

            if ($canView) {
                $detailBtn = '
                    <a class="dropdown-item pmk-act-detail"
                       style="background-color:#3badf6;"
                       href="' . base_url('persediaan/trans/detail_pmk_brng_mst') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">
                        <i class="fa fa-eye"></i> Detail Pemakaian Barang
                    </a>';

                /* tombol jurnal: dibuka oleh modal #modalLaporanJurnalPmk
                   (handler .pmk-act-jurnal pada pmk_brng_list.js) */
                $jurnalBtn = '
                    <a class="dropdown-item pmk-act-jurnal"
                       style="background-color:#e7f0ff;"
                       href="#" data-docno="' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '">
                        <i class="fa fa-book"></i> Laporan Jurnal Transaksi
                    </a>';
            }

            if ($canPrint) {
                $printBtn = '
                    <a class="dropdown-item"
                    style="background-color:#00ff8e;"
                    href="' . base_url('persediaan/trans/showPrintPmkBrg') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print Pemakaian Barang : ' . $docno . '\')">
                        <i class="fa fa-print"></i> Print
                    </a>';
            }

            /* TUGAS 4: tombol Clear (finalisasi E -> F) hanya untuk status 'E'.
               Konfirmasi ditampilkan sebelum proses clear dijalankan.
               URL tanpa trailing slash agar tidak terkena redirect 301.
               PERIODE TUTUP: Clear (salah satu bentuk edit) tidak diizinkan. */
            if ($canUpdate && $status === 'E') {

                if ($isClosed) {

                    $closedTitle = 'Tidak dapat difinalisasi, periode'
                        . ($closingLabel !== '' ? ' ' . $closingLabel : '')
                        . ' sudah ditutup.';

                    $clearBtn = '
                        <span class="dropdown-item bg-warning disabled pmk-item-closed"
                              role="button"
                              aria-disabled="true"
                              title="' . htmlspecialchars($closedTitle, ENT_QUOTES, 'UTF-8') . '"
                              style="cursor:not-allowed;pointer-events:auto;opacity:.65;">
                            <i class="fa fa-check-circle"></i> Clear / Finalisasi
                            <small style="font-weight:700;">(Periode Tutup)</small>
                        </span>';

                } else {

                    $clearBtn = '
                        <a class="dropdown-item pmk-act-clear"
                           style="background-color:#28a745;color:#ffffff;"
                           href="' . base_url('persediaan/trans/clear_pmk_brng') . '?docno=' . $docnoHex . '&id=' . $docnoHex . '"
                           onclick="return confirm(\'Yakin ingin mem-finalisasi transaksi ini? Data tidak dapat diubah setelahnya.\')">
                            <i class="fa fa-check-circle"></i> Clear / Finalisasi
                        </a>';
                }
            }

            // =========================
            // RULE STATUS (urutan: Detail -> Jurnal -> Clear -> Update -> Print)
            // =========================
            $menuContent = '';

            if ($status === 'CETAK/PRINT') {

                if ($canView) {
                    $menuContent .= $detailBtn;
                    $menuContent .= $jurnalBtn;
                }

            } else {

                if ($canView)   $menuContent .= $detailBtn;
                if ($canView)   $menuContent .= $jurnalBtn;
                if ($canUpdate) $menuContent .= $clearBtn;
                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
            }

            // =========================
            // Final Dropdown (jangan tampil kalau kosong)
            // =========================
            if ($menuContent !== '') {

                $dropdownMenu = '
                    <div class="dropdown">
                        <button class="btn btn-primary btn-sm dropdown-toggle" 
                                type="button" 
                                data-bs-toggle="dropdown" 
                                aria-expanded="false">
                            <i class="fa fa-bars"></i>
                        </button>
                        <div class="dropdown-menu">
                            ' . $menuContent . '
                        </div>
                    </div>';

            } else {

                // Tidak punya hak akses apapun
                $dropdownMenu = '';
            }

            // =========================
            // STATUS BADGE
            // =========================
            $nmstatus   = trim((string) ($lm->nmstatus ?? ''));
            $statusText = $nmstatus !== '' ? $nmstatus : $status;

            $badgeMap = array(
                'F' => 'badge-info',       // FINAL USER
                'O' => 'badge-primary',    // FINAL TRANSACTION
                'P' => 'badge-success',    // CETAK/PRINT
                'A' => 'badge-primary',    // APPROVED
                'D' => 'badge-danger',     // DISAPPROVED
                'E' => 'badge-warning',    // REVISION/EDITING
                'I' => 'badge-secondary',  // DRAFT
            );
            $badgeClass = isset($badgeMap[$status]) ? $badgeMap[$status] : 'badge-secondary';
            $statusBadge = '<div class="text-center"><span style="font-size:12px" class="badge '
                . $badgeClass . ' w-100">'
                . htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8') . '</span></div>';

            $cabangText = trim((string) $lm->nmbranch) !== '' ? trim((string) $lm->nmbranch) : trim((string) $lm->cabang);
            $bagianText = trim((string) $lm->nmcostcenter) !== '' ? trim((string) $lm->nmcostcenter) : trim((string) $lm->idcostcenter);

            /* Kode Bagian / Cost Center (idcostcenter) untuk kolom
               "Kode Costcenter" pada grid list. */
            $ccCode = trim((string) ($lm->idcostcenter ?? ''));

            // =========================
            // ROW DATA
            // Kolom 0..11 dipakai <th> utama view; kolom 12 (kode cost center)
            // ditempatkan paling akhir agar indeks lama tidak bergeser.
            // Urutan tampilan diatur di assets/pagejs/persediaan/pmk_brng/pmk_brng.js
            // =========================
            $row[] = $no;
            $row[] = $dropdownMenu;
            $row[] = htmlspecialchars($docno, ENT_QUOTES, 'UTF-8');
            $row[] = date('d-m-Y', strtotime(trim((string) $lm->docdate)));
            $row[] = htmlspecialchars($cabangText, ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars($bagianText, ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars(trim((string) $lm->description), ENT_QUOTES, 'UTF-8');
            $row[] = number_format((float) $lm->total, 4, '.', ',');
                        $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = $statusBadge;

            /* Kode Bagian / Cost Center (idcostcenter) — dipakai kolom
               "Kode Costcenter" pada DataTables (index 12). */
            $row[] = htmlspecialchars($ccCode, ENT_QUOTES, 'UTF-8');

$data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->trx_pmk_brng_mst_view_count_all(),
            "recordsFiltered" => $this->m_persediaan->trx_pmk_brng_mst_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }
    function add_pmk_brng_mst(){
        /* Penambahan Squence */
        $data['title']="Input Pemakaian Barang";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.5'; $versirelease='I.Q.A.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.Q.A.5'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }

        $param = " and trim(inputby)='$nama'";
        $data['mst'] = $this->m_persediaan->q_tmp_pmk_brng_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));


        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/pmk_brng'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_persediaan->q_tmp_pmk_brng_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('persediaan/pmk_brng/v_add_pmk_brg',$data);
    }


    public function save_pmk_brng_detail()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }

        $db = $this->db;
        $hasViewOrder = $this->_pmkBrngHasIdurutView();
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.pmk_brng_mst');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        // =========================
        // INSERT HEADER JIKA BELUM ADA
        // =========================
        if ($exists == 0) {

            $insertHeader = $builderHeader->insert([
                'docno'      => $docno,
                'doctype'    => 'PMKBRG',
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => trim($this->request->getPost('docdate')),
                'cabang'     => trim($this->request->getPost('cabang')),
//                'cabang_sent'=> trim($this->request->getPost('cabang_sent')),
                'pemohon'    => strtoupper(trim($this->request->getPost('pemohon'))),
                'estpakai'   => $this->request->getPost('estpakai'),
                'idlocation_from'    => strtoupper(trim($this->request->getPost('idlocation_from'))),
                'idcostcenter'    => strtoupper(trim($this->request->getPost('idcostcenter'))),
//                'idlocation_to'      => strtoupper(trim($this->request->getPost('idlocation_to'))),
//                'idlocation_transit' => strtoupper(trim($this->request->getPost('idlocation_transit'))),
                'status'     => 'E',
                'description' => strtoupper(trim((string) (
                    $this->request->getPost('header_description') ?? $this->request->getPost('description')
                ))),
                'inputby'    => $nama,
                'inputdate'  => date('Y-m-d H:i:s')
            ]);

            if (!$insertHeader) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }

            $reload = true;
        } else {

            /* =========================
               UPDATE HEADER (SUDAH ADA)
               Lanjutan draft baru / sesi revisi (F -> E).
               Header hanya boleh berubah pada Keterangan dan Bagian /
               Cost Center; cabang, tanggal, dan nomor jurnal tidak ditimpa.
               ========================= */
            $headerDesc = strtoupper(trim((string) (
                $this->request->getPost('header_description') ?? $this->request->getPost('description')
            )));

            $updateHeader = array(
                'description' => $headerDesc,
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s'),
            );

            $headerCc = $this->_pmkBrngCostcenter($this->request->getPost('idcostcenter'));

            if ($headerCc !== null) {
                $updateHeader['idcostcenter'] = $headerCc['idcostcenter'];
                $updateHeader['nmcostcenter'] = $headerCc['nmcostcenter'];
            }

            $db->table('sc_tmp.pmk_brng_mst')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->update($updateHeader);

        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================
        $uniqueid    = trim((string) $this->request->getPost('iduniq'));
        $idbarang    = trim((string) $this->request->getPost('idbarang'));
        $nmbarang    = strtoupper(trim((string) $this->request->getPost('nmbarang')));
        $unit        = strtoupper(trim((string) $this->request->getPost('unit')));
        $idlocation  = trim((string) $this->request->getPost('idlocation'));
        if ($idlocation === '') {
            $idlocation = trim((string) $this->request->getPost('idlocation_dtl'));
        }
        $idcostcenter = strtoupper(trim((string) $this->request->getPost('idcostcenter')));
        $batch       = trim((string) $this->request->getPost('batch'));
        $qty         = (float) $this->request->getPost('qty');
        $val         = (float) $this->request->getPost('val');
        $valsum      = (float) $this->request->getPost('valsum');
        $qtystock    = (float) $this->request->getPost('qtystock');
        $qtybase     = (float) $this->request->getPost('qty_base');
        $docref      = strtoupper(trim((string) $this->request->getPost('docref')));
        $description = strtoupper(trim((string) $this->request->getPost('description')));

        if (!$idbarang) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Item belum dipilih'
            ]);
        }

        /* Barang JSA / JASA tidak memiliki kartu stok: Qty tidak divalidasi
           terhadap stok dan nilainya boleh 0 (diposting ke jurnal oleh
           trigger accounting), sehingga baris tetap bisa disimpan. */
        $isJasa = $this->_pmkBrngIsJasa($idbarang);

        if ($idlocation === '') {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gudang belum dipilih'
            ]);
        }

        if (!($qty > 0)) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Qty harus lebih besar dari 0'
            ]);
        }

        /* Tanggal dokumen dipakai avg cost renewal (moving average s.d.
           tanggal dokumen). Header baru dibuat pada penyimpanan baris
           pertama -> urutan: tanggal kiriman form, tanggal header draft,
           lalu hari ini (lihat _pmk_avgcost_norm_date). */
        $docdatePmk = trim((string) $this->request->getPost('docdate'));

        if ($docdatePmk === '') {
            $docdatePmk = (string) $this->m_persediaan->q_pmk_brng_docdate($docno, $nama);
        }

        /* =========================
           HARGA BARIS (READ ONLY DI GRID)
           Grid detail mengisi Harga dari harga rata-rata kartu stok
           (sc_trx.fn_avgcost_stkblc, fallback sc_trx.stkblc_avgcost) via
           get_stock_pmk_brng. Bila AJAX tersebut
           gagal / belum jalan, harga terkirim 0. Hitung ulang di server agar
           baris tidak tersimpan bernilai 0: baris bernilai 0 membuat
           transaction_dt.nilai = 0 sehingga jurnal STKOUT kosong dan Simpan
           Final ditolak trigger fn_post_accounting_transaction
           ("Journal type STKOUT belum menghasilkan nilai accounting").
           ========================= */
        if ($val <= 0) {
            if ($valsum > 0 && $qty > 0) {
                /* Nilai sudah ada (mis. dikirim langsung) -> turunkan harga
                   satuan agar Harga dan Nilai tetap konsisten. */
                $val = round($valsum / $qty, 2);
            } else {
                $val = round((float) $this->m_persediaan->q_avgcost_pmk($idlocation, $idbarang, $batch, $unit, $docdatePmk), 2);
            }
        }

        if ($valsum <= 0) {
            $valsum = round($qty * $val, 2);
        }

        /* Barang JSA / JASA tanpa harga rata-rata tetap boleh disimpan:
           nilainya diposting ke jurnal oleh trigger accounting. */
        if ($valsum <= 0 && !$isJasa) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'code'    => 'NILAI',
                'message' => 'Nilai pemakaian barang ' . $idbarang . ' belum tersedia: harga rata-rata '
                    . 'kartu stok satuan ' . ($unit !== '' ? $unit : '-')
                    . ($batch !== '' ? ' batch ' . $batch : '')
                    . ' s.d. tanggal dokumen masih 0. Pastikan nilai penerimaan (totalcost) barang '
                    . 'tersebut sudah ada pada kartu stok, atau pilih batch / satuan lain, lalu simpan ulang baris ini.'
            ]);
        }

        // =========================
        // VALIDASI STOK (READ ONLY) - BUFFERED
        // Tidak mengurangi stok: pengurangan dilakukan trigger saat Simpan Final.
        // Qty tidak boleh melebihi stok tersedia, yaitu stok fisik dikurangi
        // qty baris draft LAIN pada kombinasi gudang + barang + batch yang sama.
        //
        // BARANG JSA / JASA : tidak punya kartu stok dan nilainya masuk jurnal
        // (trigger accounting), sehingga pengecekan stok DILEWATI.
        //
        // SESI EDIT DOKUMEN FINAL (F -> E): qty dokumen sudah memotong stok
        // fisik (sc_trx.stkblc) ketika Simpan Final. Agar baris yang qty-nya
        // tidak berubah tetap lolos validasi, kembalikan HANYA qty yang benar-
        // benar sudah terposting untuk dokumen asal (sc_trx.pmk_brng_dtl via
        // docnotmp). Qty dokumen asal bersifat TETAP sehingga stok efektif =
        // fisik + qty asal = posisi stok sebelum dokumen ini diposting dan
        // TIDAK bisa naik sendiri saat qty diperbesar lalu disimpan berulang.
        // Dokumen baru (tanpa docnotmp) -> qty asal = 0 -> murni stok fisik.
        // =========================
        $qtystock = 0.0;
        $stokOnhand = 0.0;
        $stokSedia = 0.0;

        if (!$isJasa) {

            $stokOnhandDb = (float) $this->m_persediaan->q_stock_onhand_pmk($idlocation, $idbarang, $batch);
            $stokLain     = (float) $this->m_persediaan->q_stock_booked_pmk($nama, $idlocation, $idbarang, $batch, $idurut);

            $stokDocnotmp = $this->_pmk_brng_active_docnotmp($nama, $docno);
            $stokOrigin   = $stokDocnotmp !== ''
                ? (float) $this->m_persediaan->q_stock_origin_posted_pmk($stokDocnotmp, $idlocation, $idbarang, $batch)
                : 0.0;

            $stokOnhand = $stokOnhandDb + $stokOrigin;

            /* qtystock disimpan dari hasil hitung server (bukan nilai kiriman
               client), agar stok pada detail pemakaian selalu sama dengan
               kartu stock / ledger sc_trx.stkblc. */
            $qtystock = $stokOnhand;

            $stokSedia  = $stokOnhand - $stokLain;

            if ($stokSedia < 0) {
                $stokSedia = 0;
            }

            if ($qty > $stokSedia) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success'   => false,
                    'code'      => 'STOK',
                    'message'   => 'Qty melebihi stok tersedia. Stok tersedia: '
                        . number_format($stokSedia, 2, '.', ',')
                        . ' (stok fisik ' . number_format($stokOnhand, 2, '.', ',')
                        . ' - draft lain ' . number_format($stokLain, 2, '.', ',') . ').',
                    'stok'          => $stokOnhand,
                    'stok_tersedia' => $stokSedia
                ]);
            }
        }

        $builderDetail = $db->table('sc_tmp.pmk_brng_dtl');

        // =========================
        // CATATAN: MULTI BARIS BARANG SAMA DIPERBOLEHKAN
        // =========================
        // Satu dokumen boleh memuat beberapa baris dengan idbarang/unit/qty
        // yang sama (mis. pemakaian bertahap untuk cost center atau batch
        // berbeda). Identitas tiap baris dijaga oleh iduniq yang unik
        // sehingga posting ke sc_trx.transaction_dt tidak saling menimpa.

        // =========================
        // INSERT / UPDATE DETAIL
        // =========================
        if ($idurut) {

            $updateDetail = $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('iduniq', $uniqueid)
                ->update([
                    'doctype'    => 'PMKBRG',
                    'docref'     => $docref,
                    'idbarang'    => $idbarang,
                    'nmbarang'    => $nmbarang,
                    'idlocation'    => $idlocation,
                    'idcostcenter'    => $idcostcenter,
                    'unit'        => $unit,
                    'batch'         => $batch,
                    'qtystock'         => $qtystock,
                    'qty'         => $qty,
                    'qty_base'    => $qtybase > 0 ? $qtybase : $qty,
                    'val'         => $val,
                    'valsum'      => $valsum,
                    'description' => $description,
                    'updateby'    => $nama,
                    'updatedate'  => date('Y-m-d H:i:s')
                ]);

            if (!$updateDetail) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }

        } else {

            $inputdate = date('Y-m-d H:i:s');

            /* iduniq harus UNIK PER BARIS (bukan per barang/dokumen) karena
               fn_sync_pmk_dtl_to_transaction memakai
               uniqueid = MD5(docno|iduniq|'pmk') sebagai identitas baris
               transaction_dt. Bila iduniq sama, baris kedua akan menimpa
               baris pertama pada posting stok. */
            $rawUnique = $idbarang . '|' . $docno . '|' . $nama . '|' . $inputdate
                . '|' . microtime(true) . '|' . mt_rand();
            $uniqueid  = hash('sha256', $rawUnique);

            $rowInsert = [
                'doctype'    => 'PMKBRG',
                'docno'       => $docno,
                'docref'     => $docref,
                'idlocation'    => $idlocation,
                'idcostcenter'    => $idcostcenter,
                'idbarang'    => $idbarang,
                'nmbarang'    => $nmbarang,
                'batch'         => $batch,
                'unit'        => $unit,
                'qtystock'         => $qtystock,
                'qty'         => $qty,
                'qty_base'    => $qtybase > 0 ? $qtybase : $qty,
                'val'         => $val,
                'valsum'      => $valsum,
                'description' => $description,
                'inputby'     => $nama,
                'inputdate'   => $inputdate,
                'iduniq'      => $uniqueid
            ];

            /* Baris baru selalu masuk di urutan paling bawah. */
            if ($hasViewOrder) {
                $maxView = $db->query(
                    "SELECT COALESCE(MAX(COALESCE(idurut_view, idurut)), 0) AS max_view
                       FROM sc_tmp.pmk_brng_dtl
                      WHERE TRIM(inputby) = ?
                        AND TRIM(docno) = ?",
                    [$nama, $docno]
                )->getRowArray();

                $rowInsert['idurut_view'] = ((int) ($maxView['max_view'] ?? 0)) + 1;
            }

            $insertDetail = $builderDetail->insert($rowInsert);

            if (!$insertDetail) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Transaction gagal'
            ]);
        }

        return $this->response->setJSON([
            'success'       => true,
            'reload'        => $reload,
            'docno'         => $docno,
            'stok'          => $stokOnhand,
            'stok_tersedia' => $stokSedia
        ]);
    }


    /**
     * Data detail Pemakaian Barang (draft) untuk grid input cepat.
     * Read-only: hanya SELECT pada sc_tmp.pmk_brng_dtl.
     * Kolom 'stok' = stok tersedia saat ini (sc_trx.stkblc), dipakai grid
     * untuk menampilkan & memvalidasi Qty sebelum Simpan Final.
     */
    public function list_pmk_brng_dtl_grid()
    {
        $nama  = trim($this->session->get('nama'));
        $docno = trim((string) $this->request->getPost('docno'));

        $param = " and coalesce(inputby,'') = " . $this->db->escape($nama);

        /* Grid hanya menampilkan baris milik dokumen yang sedang dibuka.
           Tanpa filter docno, baris dari draft lain milik user yang sama
           ikut terbawa dan urutannya menjadi tidak sesuai input. */
        if ($docno !== '') {
            $param .= " and trim(docno) = " . $this->db->escape($docno);
        }

        $hasViewOrder = $this->_pmkBrngHasIdurutView();
        $rows         = $this->m_persediaan->q_tmp_pmk_brng_dtl($param)->getResultArray();

        /* Urutan input: idurut_view (bila kolom tersedia), fallback idurut.
           q_tmp_pmk_brng_dtl mengembalikan idurut DESC, jadi diurutkan ulang
           di sini agar baris terlama selalu berada di atas. */
        usort($rows, function ($a, $b) use ($hasViewOrder) {
            $aView = $hasViewOrder && isset($a['idurut_view']) && $a['idurut_view'] !== null
                ? (int) $a['idurut_view']
                : (int) ($a['idurut'] ?? 0);
            $bView = $hasViewOrder && isset($b['idurut_view']) && $b['idurut_view'] !== null
                ? (int) $b['idurut_view']
                : (int) ($b['idurut'] ?? 0);

            if ($aView === $bView) {
                return ((int) ($a['idurut'] ?? 0)) <=> ((int) ($b['idurut'] ?? 0));
            }

            return $aView <=> $bView;
        });

        $items      = array();
        $totalQty   = 0;
        $totalNilai = 0;

        /* Ambil stok sekali untuk semua barang pada draft (hindari N+1 query).
           Kunci: idbarang|idlocation|batch  -> qty on-hand. */
        $idbarangs = array();

        foreach ($rows as $r) {
            $idb = trim((string) ($r['idbarang'] ?? ''));

            if ($idb !== '') {
                $idbarangs[$idb] = $idb;
            }
        }

        $stokMap   = array();   // idbarang|idlocation|batch => qty
        $stokTotal = array();   // idbarang|idlocation        => qty (semua batch)

        if (count($idbarangs) > 0) {
            $params   = array_values($idbarangs);
            $inMarks  = implode(',', array_fill(0, count($params), '?'));

            $stokRows = $this->db->query(
                "SELECT TRIM(idbarang) AS idbarang,
                        TRIM(COALESCE(idlocation,'')) AS idlocation,
                        TRIM(COALESCE(batch,'')) AS batch,
                        SUM(COALESCE(qty_in,0)) - SUM(COALESCE(qty_out,0)) AS stok
                   FROM sc_trx.stkblc
                  WHERE TRIM(idbarang) IN ($inMarks)
                  GROUP BY TRIM(idbarang), TRIM(COALESCE(idlocation,'')), TRIM(COALESCE(batch,''))",
                $params
            )->getResultArray();

            foreach ($stokRows as $sr) {
                $keyItem = $sr['idbarang'] . '|' . $sr['idlocation'];
                $stok     = (float) $sr['stok'];

                /* Kunci batch diseragamkan uppercase karena draft lama /
                   pilihan grid dapat tersimpan uppercase, sedangkan
                   sc_trx.stkblc menyimpan batch sesuai master (mixed-case). */
                $mapKey = $keyItem . '|' . strtoupper((string) $sr['batch']);
                $stokMap[$mapKey] = (isset($stokMap[$mapKey]) ? $stokMap[$mapKey] : 0) + $stok;
                $stokTotal[$keyItem] = (isset($stokTotal[$keyItem]) ? $stokTotal[$keyItem] : 0) + $stok;
            }
        }

        /* TUGAS 1: qty yang sudah dibooking baris draft lain (per grup),
           agar tampilan "Stok Tersedia" tetap konsisten setelah reload grid. */
        $bookedMap   = array();   // idbarang|idlocation|batch => qty
        $bookedTotal = array();   // idbarang|idlocation        => qty

        foreach ($rows as $rb) {
            $idb = trim((string) ($rb['idbarang'] ?? ''));
            $idl = trim((string) ($rb['idlocation'] ?? ''));
            $bch = trim((string) ($rb['batch'] ?? ''));

            if ($idb === '' || $idl === '') {
                continue;
            }

            $keyItem = $idb . '|' . $idl;
            $qtyRow  = (float) ($rb['qty'] ?? 0);
            $bchKey  = strtoupper($bch);

            $bookedMap[$keyItem . '|' . $bchKey] = (isset($bookedMap[$keyItem . '|' . $bchKey])
                ? $bookedMap[$keyItem . '|' . $bchKey] : 0) + $qtyRow;

            $bookedTotal[$keyItem] = (isset($bookedTotal[$keyItem])
                ? $bookedTotal[$keyItem] : 0) + $qtyRow;
        }

        /* Tipe barang (idgroup / grouptype) tiap baris draft.
           Barang JSA / JASA tidak memakai stok (nilainya masuk jurnal),
           sehingga grid tidak boleh memblokir Qty-nya saat stok = 0. */
        $groupMap = array();

        if (count($idbarangs) > 0) {
            $groupRows = $this->db->query(
                "SELECT BTRIM(idbarang) AS idbarang,
                        UPPER(BTRIM(COALESCE(idgroup,''))) AS idgroup,
                        UPPER(BTRIM(COALESCE(grouptype,''))) AS grouptype
                   FROM sc_mst.mbarang
                  WHERE BTRIM(idbarang) IN ("
                    . implode(',', array_fill(0, count($idbarangs), '?')) . ")",
                array_values($idbarangs)
            )->getResultArray();

            foreach ($groupRows as $gr) {
                $idb = trim((string) ($gr['idbarang'] ?? ''));

                if ($idb !== '') {
                    $groupMap[$idb] = $gr;
                }
            }
        }

        foreach ($rows as $r) {
            $qty    = (float) ($r['qty'] ?? 0);
            $val    = (float) ($r['val'] ?? 0);
            $valsum = (float) ($r['valsum'] ?? 0);

            $idlocation = trim((string) ($r['idlocation'] ?? ''));
            $idbarang   = trim((string) ($r['idbarang'] ?? ''));
            $batch      = trim((string) ($r['batch'] ?? ''));

            $stokFisik = 0;
            $stok      = 0;
            $stokMax   = 0;

            if ($idlocation !== '' && $idbarang !== '') {
                $keyItem = $idbarang . '|' . $idlocation;

                if ($batch !== '') {
                    $batchKey  = strtoupper($batch);
                    $stokFisik = isset($stokMap[$keyItem . '|' . $batchKey]) ? $stokMap[$keyItem . '|' . $batchKey] : 0;
                    $booked    = isset($bookedMap[$keyItem . '|' . $batchKey]) ? $bookedMap[$keyItem . '|' . $batchKey] : 0;
                } else {
                    $stokFisik = isset($stokTotal[$keyItem]) ? $stokTotal[$keyItem] : 0;
                    $booked    = isset($bookedTotal[$keyItem]) ? $bookedTotal[$keyItem] : 0;
                }

                /* stok tampil = stok fisik - SELURUH qty draft grup
                   (buffering, sesuai rumus pada spesifikasi) */
                $stok = $stokFisik - $booked;

                if ($stok < 0) {
                    $stok = 0;
                }

                /* batas Qty baris ini = fisik - qty draft baris LAIN */
                $bookedLain = $booked - $qty;

                if ($bookedLain < 0) {
                    $bookedLain = 0;
                }

                $stokMax = $stokFisik - $bookedLain;

                if ($stokMax < 0) {
                    $stokMax = 0;
                }
            }

            $items[] = array(
                'idurut'      => trim((string) ($r['idurut'] ?? '')),
                'iduniq'      => trim((string) ($r['iduniq'] ?? '')),
                'idbarang'    => $idbarang,
                'nmbarang'    => trim((string) ($r['nmbarang'] ?? '')),
                'idlocation'  => $idlocation,
                'batch'       => $batch,
                'unit'        => trim((string) ($r['unit'] ?? '')),
                'qty'         => $qty,
                'val'         => $val,
                'valsum'      => $valsum,
                'stok'        => $stok,
                'stok_fisik'  => $stokFisik,
                'stok_max'    => $stokMax,
                'qtystock'    => (float) ($r['qtystock'] ?? 0),
                'idgroup'     => (string) ($groupMap[$idbarang]['idgroup'] ?? ''),
                'grouptype'   => (string) ($groupMap[$idbarang]['grouptype'] ?? ''),
                'description' => trim((string) ($r['description'] ?? '')),
            );

            $totalQty   += $qty;
            $totalNilai += $valsum;
        }

        return $this->response->setJSON(array(
            'success'     => true,
            'items'       => $items,
            'total_qty'   => $totalQty,
            'total_nilai' => $totalNilai,
        ));
    }

    /**
     * Pindah urutan detail draft Pemakaian Barang (tombol ▲ / ▼).
     *
     * Mengikuti pola addLPB:
     *  - bila sc_tmp.pmk_brng_dtl sudah memiliki kolom idurut_view (patch
     *    opsional sql/pmk_patch01_idurut_view.sql), urutan manual disimpan
     *    pada kolom tersebut;
     *  - bila kolom belum ada (instalasi lama), urutan dipindahkan dengan
     *    menukar nilai idurut. Cara ini tetap aman karena idurut hanya
     *    primary key tabel draft dan trigger finalisasi menyalin idurut
     *    apa adanya ke sc_trx.pmk_brng_dtl.
     */
    public function movePmkBrngDetailOrder()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Session login tidak ditemukan'
            ]);
        }

        $idurut    = (int) $this->request->getPost('idurut');
        $direction = strtolower(trim((string) $this->request->getPost('direction')));

        if ($idurut <= 0 || ! in_array($direction, ['up', 'down'], true)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter urutan tidak valid'
            ]);
        }

        $hasViewOrder = $this->_pmkBrngHasIdurutView();

        $rowDetail = $this->db->query(
            "SELECT TRIM(docno) AS docno
               FROM sc_tmp.pmk_brng_dtl
              WHERE idurut = ?
                AND TRIM(inputby) = ?
              LIMIT 1",
            [$idurut, $nama]
        )->getRowArray();

        if (! $rowDetail) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data detail tidak ditemukan'
            ]);
        }

        $docno = trim((string) $rowDetail['docno']);

        $rowHeader = $this->db->table('sc_tmp.pmk_brng_mst')
            ->select('status')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if ($rowHeader && strtoupper(trim((string) $rowHeader['status'])) === 'F') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Dokumen sudah final, urutan tidak dapat diubah'
            ]);
        }

        $orderExpr = $hasViewOrder
            ? 'COALESCE(idurut_view, idurut) ASC, idurut ASC'
            : 'idurut ASC';

        $orderRows = $this->db->query(
            "SELECT idurut
               FROM sc_tmp.pmk_brng_dtl
              WHERE TRIM(inputby) = ?
                AND TRIM(docno) = ?
              ORDER BY $orderExpr",
            [$nama, $docno]
        )->getResultArray();

        $ids   = array_map('intval', array_column($orderRows, 'idurut'));
        $index = array_search($idurut, $ids, true);

        if ($index === false) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data detail tidak ditemukan'
            ]);
        }

        $target = ($direction === 'up') ? $index - 1 : $index + 1;

        if ($target < 0 || $target >= count($ids)) {
            return $this->response->setJSON([
                'status'  => true,
                'changed' => false,
                'message' => 'Urutan sudah berada di batas'
            ]);
        }

        $this->db->transBegin();

        try {
            $this->_pmkBrngSwapIdurut($nama, $docno, $ids[$index], $ids[$target], $hasViewOrder);

            $this->db->transCommit();

            return $this->response->setJSON([
                'status'  => true,
                'changed' => true,
                'message' => 'Urutan detail berhasil diubah'
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'MOVE PMK DETAIL GAGAL: ' . $e->getMessage());

            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Gagal mengubah urutan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Tukar posisi dua baris draft PMK tanpa mengubah struktur database.
     * idurut ditukar lewat nilai sementara negatif agar tidak melanggar
     * primary key saat proses update.
     */
    private function _pmkBrngSwapIdurut($nama, $docno, $idA, $idB, $hasViewOrder)
    {
        $idA = (int) $idA;
        $idB = (int) $idB;

        if ($idA === $idB) {
            return;
        }

        $tempId = -1 * (max(abs($idA), abs($idB)) + 1000);

        while ($this->db->table('sc_tmp.pmk_brng_dtl')
            ->where('idurut', $tempId)
            ->countAllResults() > 0) {
            $tempId--;
        }

        $this->db->table('sc_tmp.pmk_brng_dtl')
            ->where('idurut', $idA)
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->update(['idurut' => $tempId]);

        $this->db->table('sc_tmp.pmk_brng_dtl')
            ->where('idurut', $idB)
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->update(['idurut' => $idA]);

        $this->db->table('sc_tmp.pmk_brng_dtl')
            ->where('idurut', $tempId)
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->update(['idurut' => $idB]);

        if (! $hasViewOrder) {
            return;
        }

        /* Samakan idurut_view dengan urutan idurut yang baru. */
        $rows = $this->db->query(
            "SELECT idurut
               FROM sc_tmp.pmk_brng_dtl
              WHERE TRIM(inputby) = ?
                AND TRIM(docno) = ?
              ORDER BY idurut ASC",
            [$nama, $docno]
        )->getResultArray();

        $seq = 1;

        foreach ($rows as $row) {
            $this->db->table('sc_tmp.pmk_brng_dtl')
                ->where('idurut', (int) $row['idurut'])
                ->where('inputby', $nama)
                ->where('docno', $docno)
                ->update(['idurut_view' => $seq]);

            $seq++;
        }
    }

    /**
     * Cek keberadaan kolom pada tabel PostgreSQL (read-only).
     * Dipakai untuk kolom opsional hasil patch DB (mis. idurut_view).
     */
    private function _pmkBrngHasColumn($schemaTable, $column)
    {
        try {
            [$schema, $tabel] = array_pad(explode('.', (string) $schemaTable, 2), 2, 'public');

            $row = $this->db->query(
                "SELECT 1
                   FROM information_schema.columns
                  WHERE table_schema = ?
                    AND table_name   = ?
                    AND column_name  = ?
                  LIMIT 1",
                [$schema, $tabel, $column]
            )->getRowArray();

            return ! empty($row);
        } catch (\Throwable $e) {
            log_message('error', 'CEK KOLOM PMK GAGAL: ' . $e->getMessage());

            return false;
        }
    }

    private function _pmkBrngHasIdurutView()
    {
        return $this->_pmkBrngHasColumn('sc_tmp.pmk_brng_dtl', 'idurut_view');
    }

    /**
     * Cek apakah barang bertipe JASA (JSA / JASA).
     *
     * Barang JSA / JASA tidak memiliki kartu stok (sc_trx.stkblc) sehingga
     * Qty-nya TIDAK boleh divalidasi terhadap stok. Nilainya masuk jurnal
     * lewat trigger accounting (idgroup = 'JSA' / grouptype = 'JASA'),
     * jadi baris tetap boleh disimpan walau stok gudang = 0.
     *
     * @param string $idbarang
     *
     * @return bool
     */
    private function _pmkBrngIsJasa($idbarang)
    {
        $idbarang = trim((string) $idbarang);

        if ($idbarang === '') {
            return false;
        }

        $row = $this->db->query(
            "SELECT 1 AS jasa
               FROM sc_mst.mbarang
              WHERE BTRIM(idbarang) = BTRIM(?)
                AND (UPPER(BTRIM(COALESCE(idgroup, '')))   IN ('JSA', 'JASA')
                  OR UPPER(BTRIM(COALESCE(grouptype, ''))) IN ('JSA', 'JASA'))
              LIMIT 1",
            array($idbarang)
        )->getRowArray();

        return ! empty($row);
    }

    /**
     * Versi batch dari _pmkBrngIsJasa untuk validasi Simpan Final.
     *
     * @param array $idbarangs daftar idbarang pada dokumen
     *
     * @return array [idbarang => true] khusus barang JSA / JASA
     */
    private function _pmkBrngJasaSet(array $idbarangs)
    {
        $ids = array();

        foreach ($idbarangs as $idb) {
            $idb = trim((string) $idb);

            if ($idb !== '') {
                $ids[$idb] = $idb;
            }
        }

        if (count($ids) === 0) {
            return array();
        }

        $params  = array_values($ids);
        $inMarks = implode(',', array_fill(0, count($params), '?'));

        $rows = $this->db->query(
            "SELECT BTRIM(idbarang) AS idbarang
               FROM sc_mst.mbarang
              WHERE BTRIM(idbarang) IN ($inMarks)
                AND (UPPER(BTRIM(COALESCE(idgroup, '')))   IN ('JSA', 'JASA')
                  OR UPPER(BTRIM(COALESCE(grouptype, ''))) IN ('JSA', 'JASA'))",
            $params
        )->getResultArray();

        $set = array();

        foreach ($rows as $r) {
            $idb = trim((string) ($r['idbarang'] ?? ''));

            if ($idb !== '') {
                $set[$idb] = true;
            }
        }

        return $set;
    }

    /**
     * Master gudang untuk dropdown grid detail (read-only).
     * Sumber: sc_mst.mlocation.
     */
    public function list_location_pmk_brng()
    {
        $rows = $this->db->query(
            "SELECT TRIM(idlocation) AS idlocation,
                    TRIM(nmlocation) AS nmlocation,
                    TRIM(COALESCE(idbranchjob,'')) AS idbranchjob
               FROM sc_mst.mlocation
              ORDER BY nmlocation ASC"
        )->getResultArray();

        $branch = trim((string) $this->request->getPost('branch'));
        $items  = $rows;

        /* Admin / user scope semua cabang harus bisa melihat seluruh gudang.
           User cabang tetap diprioritaskan melihat gudang cabangnya sendiri. */
        $role    = strtoupper(trim((string) $this->session->get('roleid')));
        $isAdmin = $this->branchScopeIsAll()
            || in_array($role, array('AD', 'ADM', 'SA', 'SUBIT'), true)
            || strpos($role, 'ADM') === 0
            || strpos($role, 'IT') === 0;

        if (!$isAdmin && $branch !== '') {
            $filtered = array_values(array_filter($rows, function ($row) use ($branch) {
                return trim((string) $row['idbranchjob']) === $branch;
            }));

            if (count($filtered) > 0) {
                $items = $filtered;
            }
        }

        return $this->response->setJSON(array(
            'success' => true,
            'items'   => $items,
        ));
    }

    /**
     * Pencarian barang untuk dropdown ID Barang pada grid detail (read-only).
     */
    public function search_item_pmk_brng()
    {
        $term = strtoupper(trim((string) $this->request->getPost('term')));
        $page = (int) $this->request->getPost('page');

        if ($page < 1) {
            $page = 1;
        }

        $limit  = 30;
        $offset = ($page - 1) * $limit;

        $sql = "SELECT TRIM(idbarang) AS idbarang,
                       TRIM(nmbarang) AS nmbarang,
                       TRIM(COALESCE(unit,'')) AS unit,
                       COALESCE(lastprice,0) AS lastprice,
                       UPPER(BTRIM(COALESCE(idgroup,''))) AS idgroup,
                       UPPER(BTRIM(COALESCE(grouptype,''))) AS grouptype
                  FROM sc_mst.mbarang
                 WHERE COALESCE(chold,'NO') <> 'YES'";

        if ($term !== '') {
            $esc = $this->db->escapeLikeString($term);
            $sql .= " AND (UPPER(TRIM(idbarang)) LIKE '%$esc%' OR UPPER(TRIM(nmbarang)) LIKE '%$esc%')";
        }

        $sql .= " ORDER BY nmbarang ASC LIMIT " . ($limit + 1) . " OFFSET " . $offset;

        $rows = $this->db->query($sql)->getResultArray();
        $more = count($rows) > $limit;

        if ($more) {
            $rows = array_slice($rows, 0, $limit);
        }

        return $this->response->setJSON(array(
            'success' => true,
            'items'   => $rows,
            'more'    => $more,
        ));
    }

    /**
     * Auto-fill Nama Barang, Satuan, dan Harga pada grid detail (read-only).
     */
    public function get_item_pmk_brng()
    {
        $idbarang = trim((string) $this->request->getPost('idbarang'));

        if ($idbarang === '') {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'ID barang tidak boleh kosong',
            ));
        }

        $item = $this->db->query(
            "SELECT TRIM(idbarang) AS idbarang,
                    TRIM(nmbarang) AS nmbarang,
                    TRIM(COALESCE(unit,'')) AS unit,
                    COALESCE(lastprice,0) AS lastprice,
                    UPPER(BTRIM(COALESCE(idgroup,''))) AS idgroup,
                    UPPER(BTRIM(COALESCE(grouptype,''))) AS grouptype
               FROM sc_mst.mbarang
              WHERE TRIM(idbarang) = ?
              LIMIT 1",
            array($idbarang)
        )->getRowArray();

        if (!$item) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Barang tidak ditemukan pada master.',
            ));
        }

        $units = $this->db->query(
            "SELECT TRIM(idunit) AS idunit,
                    TRIM(COALESCE(cdefault,'')) AS cdefault,
                    COALESCE(conv_value,1) AS conv_value
               FROM sc_mst.mbarang_unit
              WHERE TRIM(idbarang) = ?
              ORDER BY TRIM(COALESCE(cdefault,'')) DESC, TRIM(idunit) ASC",
            array($idbarang)
        )->getResultArray();

        return $this->response->setJSON(array(
            'success' => true,
            'data'    => $item,
            'units'   => $units,
        ));
    }

    /**
     * Daftar Batch / Spec berdasarkan ID Barang (read-only).
     * Sumber: sc_mst.batch.
     */
    public function list_batch_pmk_brng()
    {
        $idbarang = trim((string) $this->request->getPost('idbarang'));
        $term     = strtoupper(trim((string) $this->request->getPost('term')));
        $page     = (int) $this->request->getPost('page');

        if ($page < 1) {
            $page = 1;
        }

        if ($idbarang === '') {
            return $this->response->setJSON(array(
                'success' => true,
                'items'   => array(),
                'more'    => false,
                'message' => 'Pilih barang terlebih dahulu',
            ));
        }

        $limit  = 30;
        $offset = ($page - 1) * $limit;

        /* Batch diambil dari stok ledger (sc_trx.stkblc) pada gudang terpilih
           agar hanya batch yang benar-benar memiliki stok yang muncul.
           Bila stok ledger belum berisi batch, fallback ke master sc_mst.batch. */
        $idlocation = trim((string) $this->request->getPost('idlocation'));

        $sql = "SELECT TRIM(batch) AS batch
                  FROM sc_trx.stkblc
                 WHERE TRIM(idbarang) = ?
                   AND COALESCE(TRIM(batch), '') <> ''";

        $binds = array($idbarang);

        if ($idlocation !== '') {
            $sql .= " AND TRIM(COALESCE(idlocation, '')) = ?";
            $binds[] = $idlocation;
        }

        if ($term !== '') {
            $sql .= " AND UPPER(TRIM(batch)) LIKE ?";
            $binds[] = '%' . $this->db->escapeLikeString($term) . '%';
        }

        $sql .= " GROUP BY TRIM(batch)
                 HAVING SUM(COALESCE(qty_in,0)) - SUM(COALESCE(qty_out,0)) > 0
                  ORDER BY TRIM(batch) ASC
                  LIMIT " . ($limit + 1) . " OFFSET " . $offset;

        $rows = $this->db->query($sql, $binds)->getResultArray();

        if (count($rows) === 0) {
            $sqlMaster = "SELECT TRIM(batch) AS batch
                            FROM sc_mst.batch
                           WHERE TRIM(idbarang) = ?
                             AND COALESCE(TRIM(batch), '') <> ''";

            $bindsMaster = array($idbarang);

            if ($term !== '') {
                $sqlMaster .= " AND UPPER(TRIM(batch)) LIKE ?";
                $bindsMaster[] = '%' . $this->db->escapeLikeString($term) . '%';
            }

            $sqlMaster .= " GROUP BY TRIM(batch)
                            ORDER BY TRIM(batch) ASC
                            LIMIT " . ($limit + 1);

            $rows = $this->db->query($sqlMaster, $bindsMaster)->getResultArray();
        }


        $more = count($rows) > $limit;

        if ($more) {
            $rows = array_slice($rows, 0, $limit);
        }

        $items = array();

        foreach ($rows as $row) {
            $batch = trim((string) ($row['batch'] ?? ''));

            if ($batch === '') {
                continue;
            }

            $items[] = array(
                'id'    => $batch,
                'text'  => $batch,
                'batch' => $batch,
            );
        }

        return $this->response->setJSON(array(
            'success' => true,
            'items'   => $items,
            'more'    => $more,
        ));
    }

    /**
     * Deteksi sesi EDIT dokumen yang sudah final (F -> E).
     * Draft aktif user di sc_tmp.pmk_brng_mst memiliki docnotmp terisi bila
     * sesi merupakan edit dokumen final yang sudah memotong stok fisik.
     */
    private function _pmk_brng_is_edit_session($nama)
    {
        $row = $this->db->table('sc_tmp.pmk_brng_mst')
            ->select('docnotmp')
            ->where('inputby', $nama)
            ->orderBy('inputdate', 'DESC')
            ->limit(1)
            ->get()->getRowArray();

        return $row && trim((string) ($row['docnotmp'] ?? '')) !== '';
    }

    /**
     * Nomor dokumen final asal (docnotmp) untuk sesi edit milik user.
     *
     * Bila $docno draft aktif diberikan, docnotmp diambil dari header draft
     * tersebut; bila kosong, fallback ke header draft terbaru user.
     * Mengembalikan '' bila bukan sesi edit dokumen final (dokumen baru).
     *
     * @param string $nama  user pemilik draft (session nama)
     * @param string $docno docno draft aktif (opsional)
     *
     * @return string
     */
    private function _pmk_brng_active_docnotmp($nama, $docno = '')
    {
        $sql = "SELECT TRIM(COALESCE(docnotmp, '')) AS docnotmp
                  FROM sc_tmp.pmk_brng_mst
                 WHERE TRIM(inputby) = TRIM(?)";

        $binds = array($nama);

        if (trim((string) $docno) !== '') {
            $sql .= " AND TRIM(docno) = TRIM(?)";
            $binds[] = $docno;
        }

        $sql .= " ORDER BY inputdate DESC LIMIT 1";

        $row = $this->db->query($sql, $binds)->getRowArray();

        return trim((string) ($row['docnotmp'] ?? ''));
    }

    /**
     * Master Bagian / Cost Center (read only).
     *
     * Dipakai header Pemakaian Barang: nilai yang disimpan pada
     * sc_tmp/sc_trx.pmk_brng_mst adalah idcostcenter + nmcostcenter.
     *
     * @param string $idcostcenter kode cost center dari input user
     *
     * @return array|null ['idcostcenter' => string, 'nmcostcenter' => string]
     */
    private function _pmkBrngCostcenter($idcostcenter)
    {
        $id = strtoupper(trim((string) $idcostcenter));

        if ($id === '') {
            return null;
        }

        $row = $this->db->query(
            "SELECT TRIM(idcostcenter) AS idcostcenter,
                    TRIM(nmcostcenter) AS nmcostcenter
               FROM sc_mst.costcenter
              WHERE BTRIM(idcostcenter) = BTRIM(?)
              LIMIT 1",
            array($id)
        )->getRowArray();

        if (empty($row)) {
            return null;
        }

        return array(
            'idcostcenter' => strtoupper(trim((string) $row['idcostcenter'])),
            'nmcostcenter' => trim((string) $row['nmcostcenter']),
        );
    }

    /**
     * STOK TERSEDIA untuk PMK (read-only).
     * Sumber on-hand: sc_trx.stkblc | harga: sc_trx.fn_avgcost_stkblc (avg cost renewal, fallback stkblc_avgcost lalu lastprice).
     */
    public function get_stock_pmk_brng()
    {
        $idbarang   = trim((string) $this->request->getPost('idbarang'));
        $idlocation = trim((string) $this->request->getPost('idlocation'));
        $batch      = trim((string) $this->request->getPost('batch'));
        $unit       = strtoupper(trim((string) $this->request->getPost('unit')));
        $idurut     = trim((string) $this->request->getPost('idurut'));
        $docno      = trim((string) $this->request->getPost('docno'));
        $docdate    = trim((string) $this->request->getPost('docdate'));
        $nama       = trim((string) $this->session->get('nama'));

        /* Harga rata-rata bersumber pada ITEM (barang + batch + satuan s.d.
           tanggal dokumen), bukan pada gudang. Karena itu endpoint ini tetap
           memberi harga walau gudang belum dipilih; stok baru dihitung bila
           gudang sudah ada. */
        if ($idbarang === '') {
            return $this->response->setJSON(array(
                'success'       => false,
                'message'       => 'Barang wajib dipilih',
                'stok'          => 0,
                'stok_fisik'    => 0,
                'stok_tmp'      => 0,
                'stok_tersedia' => 0,
                'avgcost'       => 0,
            ));
        }

        /* ============================================================
           BUFFERING STOK (TUGAS 1)
           stok tersedia = stok fisik gudang (sc_trx.stkblc)
                         - total qty yang sudah dibooking di draft
                           sc_tmp.pmk_brng_dtl (user + gudang + barang + batch)
           'stok_max' = batas Qty baris ini (idurut) = fisik - draft baris LAIN.
           ============================================================ */
        $stokFisikDb = 0.0;
        $stokTmp     = 0.0;
        $docnotmp    = '';
        $stokOrigin  = 0.0;

        /* Stok tersedia hanya bermakna bila gudang sudah dipilih. */
        if ($idlocation !== '') {
            $stokFisikDb = (float) $this->m_persediaan->q_stock_onhand_pmk($idlocation, $idbarang, $batch);
            $stokTmp     = (float) $this->m_persediaan->q_stock_booked_pmk($nama, $idlocation, $idbarang, $batch);

            /* Sesi edit dokumen final: stok fisik efektif = fisik (sc_trx.stkblc)
               + qty yang BENAR-BENAR sudah terposting untuk dokumen asal
               (sc_trx.pmk_brng_dtl via docnotmp). BUKAN total draft aktif, karena
               draft bisa terus bertambah tiap kali qty diperbesar lalu disimpan
               sehingga batas stok ikut naik (menyebabkan stok bisa bertambah).
               Qty dokumen asal bersifat TETAP sehingga batas = posisi stok
               sebelum dokumen diposting.
               Dokumen baru (tanpa docnotmp) -> qty asal = 0 -> murni stok fisik. */
            $docnotmp   = $this->_pmk_brng_active_docnotmp($nama, $docno);
            $stokOrigin = $docnotmp !== ''
                ? (float) $this->m_persediaan->q_stock_origin_posted_pmk($docnotmp, $idlocation, $idbarang, $batch)
                : 0.0;
        }

        $stokFisik = $stokFisikDb + $stokOrigin;

        $tersedia  = $stokFisik - $stokTmp;

        if ($tersedia < 0) {
            $tersedia = 0;
        }

        $stokMax = null;

        if ($idurut !== '' && $idlocation !== '') {
            $stokLain = (float) $this->m_persediaan->q_stock_booked_pmk($nama, $idlocation, $idbarang, $batch, $idurut);
            $stokMax  = $stokFisik - $stokLain;

            if ($stokMax < 0) {
                $stokMax = 0;
            }
        }

        /* Harga rata-rata: moving average kartu stok
           (sc_trx.fn_avgcost_stkblc) per barang + batch + satuan s.d.
           tanggal dokumen PMK. Bila header draft belum ada (baris pertama
           belum disimpan) dipakai tanggal kiriman grid, lalu hari ini. */
        if ($docdate === '' && $docno !== '') {
            $docdate = (string) $this->m_persediaan->q_pmk_brng_docdate($docno, $nama);
        }

        $avgcost = (float) $this->m_persediaan->q_avgcost_pmk($idlocation, $idbarang, $batch, $unit, $docdate);

        return $this->response->setJSON(array(
            'success'       => true,
            'idbarang'      => $idbarang,
            'idlocation'    => $idlocation,
            'batch'         => $batch,
            'stok'          => $stokFisik,      // kompatibilitas pemanggil lama
            'stok_fisik'    => $stokFisik,
            'stok_tmp'      => $stokTmp,
            'stok_tersedia' => $tersedia,
            'stok_max'      => $stokMax,
            'avgcost'       => $avgcost,
        ));
    }

    function showing_pmk_brng_mst_tmp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_persediaan->q_tmp_pmk_brng_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_tmp_pmk_brng_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_persediaan
            ->q_tmp_pmk_brng_dtl(" and idurut='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    // UNTUK TRX
    function showing_pmk_brng_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_persediaan->q_trx_pmk_brng_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_trx_pmk_brng_mst_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_persediaan
            ->q_trx_pmk_brng_mst_dtl(" and idurut='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function final_pmk_barang()
    {
        $db = \Config\Database::connect();
        $nama = trim($this->session->get('nama'));

        // 🔥 WAJIB: ambil docno spesifik (bukan semua inputby)
        $docno = trim($this->request->getPost('docno'));

        if (!$docno) {
            return redirect()->back()->with('error', 'Docno tidak ditemukan');
        }

        try {

            $db->transStart();

            // =========================
            // 🔒 LOCK HEADER (ANTI DOUBLE FINAL)
            // =========================
            $header = $db->query("
            SELECT * 
            FROM sc_tmp.pmk_brng_mst
            WHERE TRIM(docno) = ?
              AND TRIM(inputby) = ?
            FOR UPDATE
        ", [$docno, $nama])->getRowArray();

            if (!$header) {
                throw new \Exception('Data tidak ditemukan');
            }

            if (trim($header['status']) !== 'E') {
                throw new \Exception('Status bukan E (tidak bisa FINAL)');
            }

            // =========================
            // 🔥 VALIDASI STOK (SERVER SIDE, ANTI BYPASS)
            // PMK mengurangi stok -> cukup bandingkan Qty baris dengan
            // Qtystock yang tersimpan pada baris tsb (per baris).
            // Qty TIDAK boleh melebihi Qtystock.
            // =========================
            $details = $db->query("
                SELECT TRIM(idbarang)            AS idbarang,
                       TRIM(nmbarang)            AS nmbarang,
                       TRIM(idlocation)          AS idlocation,
                       TRIM(COALESCE(batch,''))  AS batch,
                       COALESCE(qty,0)           AS qty,
                       COALESCE(qtystock,0)      AS qtystock,
                       COALESCE(val,0)           AS val,
                       COALESCE(valsum,0)        AS valsum
                  FROM sc_tmp.pmk_brng_dtl
                 WHERE TRIM(docno) = ?
                   AND TRIM(inputby) = ?
                 ORDER BY idurut
            ", [$docno, $nama])->getResultArray();

            if (count($details) === 0) {
                throw new \Exception('Detail barang belum ada, tidak dapat disimpan final');
            }

            /* Daftar barang JSA / JASA pada dokumen ini. Barang jasa tidak
               memakai stok sehingga validasi Qtystock & nilai dilewati. */
            $jasaItems = $this->_pmkBrngJasaSet(array_column($details, 'idbarang'));

            foreach ($details as $d) {
                $qty      = (float) $d['qty'];
                $qtystock = (float) $d['qtystock'];

                /* Barang JSA / JASA tidak punya kartu stok -> Qty tidak
                   dibandingkan dengan Qtystock (nilainya masuk jurnal). */
                if (isset($jasaItems[trim((string) $d['idbarang'])])) {
                    continue;
                }

                if ($qty > $qtystock) {
                    throw new \Exception(
                        'Stok tidak mencukupi untuk barang ' . trim((string) $d['idbarang'])
                        . ' (gudang ' . trim((string) $d['idlocation']) . '). Qty '
                        . number_format($qty, 2, '.', ',')
                        . ' > qtystock ' . number_format($qtystock, 2, '.', ',') . '.'
                    );
                }
            }

            // =========================
            // 🔥 VALIDASI NILAI (ANTI JURNAL STKOUT KOSONG)
            // Nilai baris dipakai trigger sc_trx.fn_pmk_dtl_to_transaction untuk
            // mengisi transaction_dt.nilai (journal_type STKOUT). Jurnal STKOUT
            // memakai value_source NILAI, sehingga baris bernilai 0 membuat
            // seluruh baris jurnal dilewati dan trigger menolak dengan pesan
            // "Journal type STKOUT belum menghasilkan nilai accounting".
            // Tolak lebih awal dengan pesan yang bisa ditindaklanjuti user.
            // =========================
            $barisTanpaNilai = [];

            foreach ($details as $d) {
                if ((float) $d['valsum'] > 0) {
                    continue;
                }

                /* Barang JSA / JASA boleh bernilai 0: nilainya dibentuk dari
                   jurnal / master jasa, bukan dari kartu stok. */
                if (isset($jasaItems[trim((string) $d['idbarang'])])) {
                    continue;
                }

                $nmbarang = trim((string) ($d['nmbarang'] ?? ''));

                $barisTanpaNilai[] = 'barang ' . trim((string) $d['idbarang'])
                    . ($nmbarang !== '' ? ' - ' . $nmbarang : '')
                    . ' (gudang ' . trim((string) $d['idlocation'])
                    . ((string) $d['batch'] !== '' ? ', batch ' . $d['batch'] : '')
                    . ', qty ' . number_format((float) $d['qty'], 2, '.', ',') . ')';
            }

            if (!empty($barisTanpaNilai)) {
                throw new \Exception(
                    'Nilai pemakaian belum terbentuk (harga rata-rata kartu stok / last price barang = 0) untuk: '
                    . implode('; ', $barisTanpaNilai)
                    . '. Harga baris diambil dari average cost kartu stok (sc_trx.fn_avgcost_stkblc) '
                    . 'per barang + batch + satuan s.d. tanggal dokumen, fallback harga rata-rata gudang '
                    . '(sc_trx.stkblc_avgcost) lalu last price barang. Perbaiki data harga rata-rata barang '
                    . 'tersebut atau pilih gudang / batch lain, lalu simpan ulang baris detail sebelum Simpan Final.'
                );
            }

            // =========================
            // 🔥 UPDATE HEADER (KETERANGAN + BAGIAN / COST CENTER)
            // Header yang boleh berubah hanya keterangan dan cost center.
            // Perubahan cost center WAJIB ikut ke seluruh baris detail draft
            // karena trigger hanya menyalin sc_tmp -> sc_trx saat status E -> F
            // dan trigger plot COA menghitung ulang idcoa / counter_idcoa per
            // baris. Dengan begitu sc_trx.pmk_brng_mst (hd),
            // sc_trx.pmk_brng_dtl, dan posting sc_trx.transaction_dt memakai
            // cost center aktual sesuai inputan terakhir.
            // =========================
            $keterangan = strtoupper(trim((string) $this->request->getPost('keterangan')));
            $ccHeader   = $this->_pmkBrngCostcenter($this->request->getPost('idcostcenter'));

            if ($ccHeader === null) {
                /* Fallback: pakai cost center yang sudah tersimpan pada draft
                   (mis. draft lama / pilihan belum termuat) agar Simpan Final
                   tidak terblokir; perubahan user tetap diprioritaskan. */
                $ccHeader = $this->_pmkBrngCostcenter($header['idcostcenter'] ?? '');
            }

            if ($ccHeader === null) {
                throw new \Exception(
                    'Bagian / Cost Center wajib dipilih dan harus terdaftar pada master cost center.'
                );
            }

            $db->table('sc_tmp.pmk_brng_mst')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->update([
                    'description'  => $keterangan,
                    'idcostcenter' => $ccHeader['idcostcenter'],
                    'nmcostcenter' => $ccHeader['nmcostcenter']
                ]);

            /* Sinkronisasi cost center ke seluruh baris detail draft.
               Hanya baris yang cost center-nya berbeda yang di-update agar
               trigger plot COA tidak dijalankan tanpa perlu. */
            $db->query(
                "UPDATE sc_tmp.pmk_brng_dtl
                    SET idcostcenter = ?,
                        nmcostcenter = ?,
                        updateby     = ?,
                        updatedate   = ?
                  WHERE TRIM(docno) = ?
                    AND TRIM(inputby) = ?
                    AND BTRIM(COALESCE(idcostcenter, '')) <> BTRIM(?)",
                [
                    $ccHeader['idcostcenter'],
                    $ccHeader['nmcostcenter'],
                    $nama,
                    date('Y-m-d H:i:s'),
                    $docno,
                    $nama,
                    $ccHeader['idcostcenter']
                ]
            );

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM FINALISASI) */
            $logIsUpdate = $this->inventoryLogExists('sc_trx.pmk_brng_mst', $docno);
            list($logData, $logIsUpdate) = $this->inventoryLogFinalData(
                'sc_tmp.pmk_brng_mst',
                'sc_tmp.pmk_brng_dtl',
                'sc_trx.pmk_brng_mst',
                $docno,
                $logIsUpdate ? 'FINALISASI ULANG (EDIT)' : 'FINALISASI BARU'
            );


            // =========================
            // 🔥 FINAL (INI YANG MEMICU TRIGGER)
            // =========================
            $db->table('sc_tmp.pmk_brng_mst')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->update([
                    'status' => 'F',
                    'updatedate' => date('Y-m-d H:i:s'),
                    'updateby' => $nama
                ]);

            // =========================
            // 🔥 COMMIT
            // =========================
            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \Exception('Gagal final');
            }

            /* LOG AKTIVITAS : FINALISASI PEMAKAIAN BARANG (I.Q.A.5) */
            if ($logData !== null) {
                $this->inventoryLogWrite($docno, $logIsUpdate ? 'U' : 'I', 'I.Q.A.5', $logData);
            }


            return redirect()->to(base_url('/persediaan/trans/pmk_brng'))
                ->with('success', 'Data berhasil di FINAL');

        } catch (\Throwable $e) {

            $db->transRollback();

            // simpan ke trxerror (optional)
            $db->table('sc_mst.trxerror')->insert([
                'userid' => $nama,
                'errorcode' => 3,
                'modul' => 'I.Q.A.5'
            ]);

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    function list_tmp_pmk_brng_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_persediaan->get_tmp_pmk_brng_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->idlocation;
            $row[] = $lm->batch;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $lm->qty  . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->get_tmp_pmk_brng_dtl_view($docno),
            "recordsFiltered" => $this->m_persediaan->tmp_pmk_brng_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /* ============================================================
       LIST DETAIL PEMAKAIAN BARANG (TRANSAKSI FINAL)
       Sumber: sc_trx.pmk_brng_dtl difilter per docno
       ============================================================ */
    function list_trx_pmk_brng_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_persediaan->get_trx_pmk_brng_dtl_view($docno);
        $data = array();
        $no = $_POST['start'] ?? 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            $row[] = $lm->idurut;
            //item
            $row[] = trim($lm->idbarang);
            $row[] = trim($lm->nmbarang);
            $row[] = trim($lm->nmlocation) != '' ? trim($lm->nmlocation) : trim($lm->idlocation);
            $row[] = trim($lm->batch);
            $row[] = trim($lm->unit);
            $row[] = '<div class="ratakanan">'. number_format((float) $lm->qty, 2, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'] ?? 0,
            "recordsTotal" => $this->m_persediaan->trx_pmk_brng_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_persediaan->trx_pmk_brng_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }




    function updatePmkBrg()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_persediaan->q_trx_pmk_brng_mst($param)->getRowArray();

        if (empty($dtl)) {
            session()->setFlashdata('error', 'Transaksi tidak ditemukan.');

            return redirect()->to(base_url('persediaan/trans/pmk_brng'));
        }

        $status = strtoupper(trim((string) $dtl['status']));

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/pmk_brng'));
        }

        /* ====== GUARD PERIODE CLOSING BERDASARKAN DOCDATE (ANTI BYPASS) ====== */
        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();

        if (!empty($dtl) && $this->m_persediaan->isPeriodeClosed(trim((string) $dtl['docdate']), $closingPeriode)) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }

            session()->setFlashdata('periode_error',
                'Tanggal transaksi sudah masuk periode TUTUP'
                . ($closingLabel !== '' ? ' (' . $closingLabel . ')' : '')
                . '. Dokumen tidak dapat diupdate.'
            );

            return redirect()->to(base_url('persediaan/trans/pmk_brng'));
        }

        /* TUGAS 3: transaksi status 'E' (Entry/Draft) tidak boleh diedit. */
        if ($status === 'E') {
            session()->setFlashdata('error', 'Transaksi berstatus Draft, tidak dapat diedit.');

            return redirect()->to(base_url('persediaan/trans/pmk_brng'));
        }

        if ($status === 'F' || $status === 'P') {

            /* F/P -> E : trigger sc_trx.tr_trx_pmk_brng_mst akan menyalin
               dokumen ke sc_tmp sebagai draft revisi.
               Catatan: sc_trx.pmk_brng_mst tidak punya kolom tgl_posting /
               user_posting, jadi dipakai updatedate / updateby. */
            $this->db->query(
                "UPDATE sc_trx.pmk_brng_mst
                    SET status = 'E',
                        updateby = ?,
                        updatedate = ?
                  WHERE TRIM(docno) = ?",
                [$nama, date('Y-m-d H:i:s'), $docno]
            );

            /* LOG AKTIVITAS : BUKA PEMAKAIAN BARANG UNTUK EDIT (I.Q.A.5) */
            $logData = $this->inventoryLogFilterHeaderRow($dtl);
            $logData['docno']       = $docno;
            $logData['status_lama'] = $status;
            $logData['status_baru'] = 'E';
            $logData['mode']        = 'EDIT ULANG PEMAKAIAN BARANG';

            $this->inventoryLogWrite($docno, 'E', 'I.Q.A.5', $logData);

            // Redirect ke halaman input Pemakaian Barang
            return redirect()->to(base_url('persediaan/trans/add_pmk_brng_mst'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            session()->setFlashdata('error', 'Status transaksi tidak dapat diupdate.');

            return redirect()->to(base_url('persediaan/trans/pmk_brng'));
        }
    }
    function detail_pmk_brng_mst()
    {
        /* Penambahan Squence */
        $data['title']="Detail Pemakaian Barang ";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('persediaan/trans/perintah_transfer'));
        }
        $kodemenu='I.Q.A.5'; $versirelease='I.Q.A.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.Q.A.5'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }

        $decoded_docno = hex2bin($docno); // Decode docno yang dikirim dalam bentuk hex
        $param = " and coalesce(docno,'') = '$decoded_docno'";
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'DETAIL';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_persediaan->q_trx_pmk_brng_mst($param)->getRowArray();

        /* ==================================================================
           HAK HAPUS TRANSAKSI: HANYA USER PEMOHON
           Tombol "Hapus Transaksi" hanya boleh muncul bila user yang login
           (session 'nama') sama dengan pemohon dokumen (sc_trx.pmk_brng_mst).
           Dokumen lama tanpa pemohon -> pemilik dianggap inputby (pembuat).
           ================================================================== */
        $pemohonDoc = isset($data['dtldata']['pemohon']) ? trim((string) $data['dtldata']['pemohon']) : '';
        $inputbyDoc = isset($data['dtldata']['inputby']) ? trim((string) $data['dtldata']['inputby']) : '';

        if ($pemohonDoc !== '') {
            $data['isPemohon'] = (strcasecmp($pemohonDoc, $nama) === 0) ? 1 : 0;
        } else {
            $data['isPemohon'] = ($inputbyDoc !== '' && strcasecmp($inputbyDoc, $nama) === 0) ? 1 : 0;
        }

        /* nama pemohon untuk ditampilkan pada pesan view */
        $data['pemohonDoc'] = $pemohonDoc !== '' ? $pemohonDoc : $inputbyDoc;

        /* ==================================================================
           STATUS PERIODE (TUTUP BULAN)
           Bila periode sudah ditutup -> EDIT (Update) & HAPUS tidak diizinkan.
           Sumber: sc_trx.closeperiod (Tools :: Proses Tutup Bulan)
             a. periode tanggal login berstatus TUTUP      -> $periodeTutup
             b. docdate transaksi  <= akhir periode TUTUP  -> $docClosedByPeriode
           ================================================================== */
        $logindate  = trim((string) $this->session->get('logindate'));
        $periode    = $logindate !== '' ? date('ym', strtotime($logindate)) : date('ym');
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        $data['periodeTutup'] = false;

        if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
            $data['periodeTutup'] = true;
            $data['periodeInfo']  = [
                'periode'    => trim((string) $dtlPeriode['periode']),
                'keterangan' => trim((string) $dtlPeriode['keterangan']),
            ];
        }

        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();
        $docdateView    = trim((string) ($data['dtldata']['docdate'] ?? ''));

        $data['docClosedByPeriode'] = (!empty($closingPeriode) && $docdateView !== ''
            && $this->m_persediaan->isPeriodeClosed($docdateView, $closingPeriode)) ? 1 : 0;

        $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

        if ($closingLabel === '') {
            $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
        }

        $data['closingLabel'] = $closingLabel;

        /* dokumen terkunci (periode tutup) -> Hapus & Update tidak boleh dipakai */
        $data['isTransLocked'] = ($data['periodeTutup'] || $data['docClosedByPeriode'] === 1) ? 1 : 0;

        /* ====== NAMA CABANG & COST CENTER (untuk tampilan detail) ====== */
        $cabang       = isset($data['dtldata']['cabang']) ? trim($data['dtldata']['cabang']) : '';
        $idcostcenter = isset($data['dtldata']['idcostcenter']) ? trim($data['dtldata']['idcostcenter']) : '';

        $dtlbranchjob = $this->m_global->q_branchjob(" and idbranch=" . $this->db->escape($cabang))->getRowArray();
        $dtlcostcntr  = $this->m_global->q_costcenter(" and idcostcenter=" . $this->db->escape($idcostcenter))->getRowArray();

        $data['nmbranch']     = isset($dtlbranchjob['nmbranch']) ? trim($dtlbranchjob['nmbranch']) : $cabang;
        $data['nmcostcenter'] = isset($dtlcostcntr['nmcostcenter']) ? trim($dtlcostcntr['nmcostcenter']) : $idcostcenter;

        /* DETAIL transaksi (read-only) untuk grid di halaman view */
        $data['dtldetail'] = $this->db->query(
            "SELECT x.idurut,
                    x.idbarang,
                    x.nmbarang,
                    x.unit,
                    x.qty,
                    x.val,
                    x.valsum,
                    x.qtystock,
                    x.batch,
                    x.idlocation,
                    TRIM(COALESCE(ml.nmlocation, '')) AS nmlocation,
                    x.description
               FROM sc_trx.pmk_brng_dtl x
               LEFT JOIN sc_mst.mlocation ml
                      ON TRIM(ml.idlocation) = TRIM(x.idlocation)
              WHERE TRIM(x.docno) = TRIM(?)
              ORDER BY x.idurut",
            [$decoded_docno]
        )->getResultArray();

        return $this->template->render('persediaan/pmk_brng/v_detail_pmk_brng',$data);
    }

    /**
     * Laporan Jurnal Transaksi Pemakaian Barang PNM (read only).
     * Sumber jurnal: sc_trx.jurnal_hd + sc_trx.jurnal_dt (status POSTED),
     * cost center diambil dari dokumen asal sc_trx.pnm_brng_mst.
     */
    public function laporan_jurnal_transaksi_pnm()
    {
        try {
            $docno = trim($this->request->getPost('docno'));

            if ($docno === '') {
                return $this->response->setJSON([
                    'status'   => false,
                    'messages' => 'Doc No Pemakaian Barang tidak ditemukan',
                    'data'     => []
                ]);
            }

            $params = "
                AND TRIM(jh.docno) = " . $this->db->escape($docno);

            $query = $this->m_persediaan
                ->q_laporan_jurnal_transaksi_pnm($params);

            $data = $query->getResultArray();

            return $this->response->setJSON([
                'status'   => true,
                'messages' => 'Data berhasil diambil',
                'data'     => $data
            ]);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'laporan_jurnal_transaksi_pnm: ' . $e->getMessage()
            );

            return $this->response->setJSON([
                'status'   => false,
                'messages' => $e->getMessage(),
                'data'     => []
            ]);
        }
    }

    /**
     * Laporan Jurnal Transaksi Pemakaian Barang (read only).
     * Sumber jurnal: sc_trx.jurnal_hd + sc_trx.jurnal_dt (status POSTED),
     * cost center diambil dari dokumen asal sc_trx.pmk_brng_mst.
     */
    public function laporan_jurnal_transaksi_pmk()
    {
        try {

            // =================================================
            // GET DOCNO
            // =================================================

            $docno = trim($this->request->getPost('docno'));

            // =================================================
            // VALIDASI
            // =================================================

            if ($docno === '') {

                return $this->response->setJSON([

                    'status'   => false,

                    'messages' => 'Doc No Pemakaian Barang tidak ditemukan',

                    'data'     => []

                ]);

            }

            // =================================================
            // PARAMETER QUERY
            // =================================================

            $params = "

            AND TRIM(jh.docno) = " .
                $this->db->escape($docno);

            // =================================================
            // GET DATA
            // =================================================

            $query = $this->m_persediaan
                ->q_laporan_jurnal_transaksi_pmk($params);

            $data = $query->getResultArray();

            // =================================================
            // RESPONSE
            // =================================================

            return $this->response->setJSON([

                'status'   => true,

                'messages' => 'Data berhasil diambil',

                'data'     => $data

            ]);

        } catch (\Throwable $e) {

            log_message(
                'error',
                'laporan_jurnal_transaksi_pmk: '
                . $e->getMessage()
            );

            return $this->response->setJSON([

                'status'   => false,

                'messages' => $e->getMessage(),

                'data'     => []

            ]);
        }
    }


    public function getBranch_pmk_brng()
    {
        $idbranch = trim($this->request->getGet('idbranch'));

        $row = $this->db->table('sc_mst.branchjob')
            ->select('nmbranch')
            ->where('idbranch', $idbranch)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cabang tidak ditemukan'
            ]);
        }

        // mapping nmbranch → kode suffix
        $map = [
            'PT JATIM TAMAN STEEL MFG' => 'PT',
            'PLANT I'                 => 'PA',
            'PLANT II'                => 'PB',
        ];

        $kodeSuffix = $map[trim($row['nmbranch'])] ?? '';

        if ($kodeSuffix === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mapping cabang belum diset'
            ]);
        }
        $konfigurasiUmum = $this->db
            ->table('sc_mst.konfigurasi_umum')
            ->get()
            ->getResultArray(); // Ini mengembalikan array of objects/arrays


        // Karena hanya 1 row, ambil index ke-0
        $prefix = trim($konfigurasiUmum[0]['pmkbarang']) ?? '';
        $currcode = $konfigurasiUmum[0]['currcode'] ?? '';
        $idtax = $konfigurasiUmum[0]['idtax'] ?? '';

        $logindate = trim((string) $this->session->get('logindate')); // dd-mm-yyyy
        $timeLogin = $logindate !== '' ? strtotime($logindate) : time();
        $infix     = date('ym', $timeLogin ?: time());

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix,
            'logindate'     => $logindate,
            'prefix'        => $prefix,
            'konfigurasi_umum' => $konfigurasiUmum,
            'currcode'      => $currcode,
            'idtax'         => $idtax,
        ]);
    }

    /**
     * Penomoran otomatis KHUSUS modul PMK (Pemakaian Barang).
     * Format : {prefix}/{infix}/{kode_suffix}{urut:4}
     * Contoh : PBL/2611/PT0001
     *
     * Urut berikutnya dihitung dari MAX nomor yang sudah ada pada
     * sc_trx.pmk_brng_mst DAN sc_tmp.pmk_brng_mst (draft), agar nomor
     * tidak bentrok ketika draft belum di-final.
     *
     * Read-only (SELECT saja).
     */
    public function getNextSuffix_pmk_brng()
    {
        $prefix     = strtoupper(trim((string) $this->request->getGet('prefix')));
        $infix      = trim((string) $this->request->getGet('infix'));
        $kodeSuffix = strtoupper(trim((string) $this->request->getGet('kode_suffix')));

        /* infix = periode (yy mm) dari tanggal login. Fallback: tanggal hari ini,
           supaya nomor tidak pernah terbentuk dari periode kosong. */
        if ($infix === '') {
            $logindate = trim((string) $this->session->get('logindate'));
            $time      = $logindate !== '' ? strtotime($logindate) : time();
            $infix     = date('ym', $time ?: time());
        }

        if ($prefix === '' || $kodeSuffix === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter penomoran belum lengkap',
                'suffix'  => ''
            ]);
        }

        $like    = $prefix . '/' . $infix . '/' . $kodeSuffix;
        $maxUrut = 0;
        $found   = 0;

        foreach (['sc_trx.pmk_brng_mst', 'sc_tmp.pmk_brng_mst'] as $tabel) {

            /* Ambil beberapa nomor terakhir (bukan hanya 1) lalu hitung
               nilai urut terbesar secara numerik, agar penomoran tetap
               benar walau ada docno dengan panjang digit berbeda. */
            $rows = $this->db->query(
                "SELECT TRIM(docno) AS docno
                   FROM {$tabel}
                  WHERE TRIM(docno) LIKE ?
                  ORDER BY TRIM(docno) DESC
                  LIMIT 100",
                array($like . '%')
            )->getResultArray();

            foreach ($rows as $row) {

                $docno = trim((string) ($row['docno'] ?? ''));

                if ($docno === '') {
                    continue;
                }

                $parts = explode('/', $docno);

                if (count($parts) < 3) {
                    continue;
                }

                $last = trim($parts[2]);

                /* buang kode suffix di depan (PT/PA/PB/...) */
                if (strlen($last) > strlen($kodeSuffix)
                    && stripos($last, $kodeSuffix) === 0) {
                    $last = substr($last, strlen($kodeSuffix));
                }

                $urut = (int) preg_replace('/[^0-9]/', '', $last);

                if ($urut > $maxUrut) {
                    $maxUrut = $urut;
                }

                $found++;
            }
        }

        $next = str_pad((string) ($maxUrut + 1), 4, '0', STR_PAD_LEFT);

        return $this->response->setJSON([
            'success' => true,
            'prefix'  => $prefix,
            'infix'   => $infix,
            'suffix'  => $kodeSuffix . $next,
            'docno'   => $prefix . '/' . $infix . '/' . $kodeSuffix . $next,
            'last'    => $maxUrut,
            'rows'    => $found
        ]);
    }

    public function delete_pmk_brng()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Session login tidak ditemukan'
            ]);
        }

        $ids = $this->request->getPost('ids');

        if (!$ids || !is_array($ids)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data tidak valid'
            ]);
        }

        /* Hanya idurut numerik yang diproses. */
        $ids = array_values(array_unique(array_filter(array_map(
            static function ($id) {
                return (int) trim((string) $id);
            },
            $ids
        ), static function ($id) {
            return $id > 0;
        })));

        if (empty($ids)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data tidak valid'
            ]);
        }

        $db = \Config\Database::connect();

        /*
         * Halaman add/edit PMK mengirim source=tmp karena detailnya berada di
         * sc_tmp.pmk_brng_dtl. Pemanggil lama (detail transaksi final) tidak
         * mengirim source sehingga tetap memakai sc_trx.pmk_brng_dtl.
         */
        $source  = strtolower(trim((string) $this->request->getPost('source')));
        $isTmp   = ($source === 'tmp');
        $builder = $db->table($isTmp ? 'sc_tmp.pmk_brng_dtl' : 'sc_trx.pmk_brng_dtl');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS DETAIL) */
        $deletedRows = $this->inventoryLogRowsByIds(
            $isTmp ? 'sc_tmp.pmk_brng_dtl' : 'sc_trx.pmk_brng_dtl',
            'idurut',
            $ids
        );

        try {

            $db->transBegin(); // START TRANSACTION

            $builder->whereIn('idurut', $ids);

            if ($isTmp) {
                $builder->where('inputby', $nama);
            }

            $builder->delete();

            // Cek apakah semua benar-benar terhapus
            if ($db->affectedRows() !== count($ids)) {
                throw new \Exception('Sebagian data gagal dihapus');
            }

            if ($db->transStatus() === false) {
                throw new \Exception('Transaksi gagal');
            }

            $db->transCommit(); // COMMIT jika sukses semua

            /* LOG AKTIVITAS : HAPUS DETAIL PEMAKAIAN BARANG (I.Q.A.5) */
            $docnoLog = '';
            foreach ($deletedRows as $dr) {
                if (trim((string) ($dr['docno'] ?? '')) !== '') {
                    $docnoLog = trim((string) $dr['docno']);
                    break;
                }
            }

            $this->inventoryLogWrite($docnoLog, 'D', 'I.Q.A.5', array(
                'docno'        => $docnoLog,
                'ids'          => array_values($ids),
                'jumlah'       => count($deletedRows),
                'deleted_data' => $deletedRows,
                'mode'         => $isTmp
                    ? 'HAPUS DETAIL DRAFT PEMAKAIAN BARANG'
                    : 'HAPUS DETAIL TRANSAKSI PEMAKAIAN BARANG',
            ));

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Semua data berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback(); // ROLLBACK jika ada error

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ]);
        }
    }
    /**
     * HAPUS TRANSAKSI Pemakaian Barang (header + detail ter-posting).
     *
     * Tabel target : sc_trx.pmk_brng_mst (header) dan sc_trx.pmk_brng_dtl.
     *
     * Catatan posting (lihat clear_pmk_brng):
     *  - stok (sc_trx.stkblc) dan jurnal (sc_trx.jurnal_hd/dt) TIDAK dihapus
     *    manual. Baris sc_trx.pmk_brng_dtl diposting ke sc_trx.transaction_dt
     *    oleh trigger sc_trx.tr_pmk_brng_dtl_to_transaction; pada operasi
     *    DELETE trigger tersebut menghapus transaction_dt sehingga
     *    trg_transaction_stock & trg_zz_transaction_accounting otomatis
     *    membalik stok dan jurnal.
     *  - Karena itu urutan hapus WAJIB detail dahulu, kemudian header.
     *  - Bila stok sudah terpakai transaksi downstream, trigger
     *    trg_block_delete_downstream_stock akan menolak (RAISE EXCEPTION);
     *    seluruh proses di-rollback dan pesan error dikembalikan ke user.
     *
     * Hanya dokumen berstatus 'F' (final) yang boleh dihapus.
     * Input POST : docno (plain atau hex) atau id (hex).
     */
    public function delete_trx_pmk_brng()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Session user tidak ditemukan, silakan login ulang.',
            ]);
        }

        /* docno bisa dikirim plain atau hex (mengikuti tautan list) */
        $raw = trim((string) ($this->request->getPost('docno') ?? ''));

        if ($raw === '') {
            $raw = trim((string) $this->request->getPost('id'));
        }

        $raw   = trim(urldecode($raw), " \t\n\r\0\x0B\"'");
        $docno = $raw;

        if ($raw !== '' && strpos($raw, '/') === false && ctype_xdigit($raw) && (strlen($raw) % 2 === 0)) {
            $decoded = @hex2bin($raw);

            if ($decoded !== false && trim($decoded) !== '') {
                $docno = trim($decoded);
            }
        }

        if ($docno === '') {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Doc No Pemakaian Barang tidak ditemukan.',
            ]);
        }

        $db = \Config\Database::connect();

        $header = $db->query(
            "SELECT TRIM(docno) AS docno,
                    TRIM(COALESCE(status, '')) AS status,
                    TRIM(COALESCE(pemohon, '')) AS pemohon,
                    TRIM(COALESCE(inputby, '')) AS inputby,
                    docdate
               FROM sc_trx.pmk_brng_mst
              WHERE BTRIM(docno) = ?",
            [$docno]
        )->getRowArray();

        if (!$header) {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Transaksi ' . $docno . ' tidak ditemukan pada sc_trx.pmk_brng_mst.',
            ]);
        }

        /* ==================================================================
           GUARD PEMILIK (anti bypass)
           Hapus HANYA boleh dilakukan oleh user pemohon dokumen
           (session 'nama' == sc_trx.pmk_brng_mst.pemohon).
           Dokumen lama tanpa pemohon -> pemilik = inputby (pembuat).
           ================================================================== */
        $pemohonDoc = trim((string) ($header['pemohon'] ?? ''));
        $inputbyDoc = trim((string) ($header['inputby'] ?? ''));
        $pemilikDoc = $pemohonDoc !== '' ? $pemohonDoc : $inputbyDoc;

        if ($pemilikDoc === '' || strcasecmp($pemilikDoc, $nama) !== 0) {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Transaksi ' . $docno . ' hanya dapat dihapus oleh user pemohon'
                    . ($pemilikDoc !== '' ? ' (' . $pemilikDoc . ')' : '') . '.',
            ]);
        }

        $status = trim((string) $header['status']);

        if ($status !== 'F') {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Hanya transaksi berstatus FINAL (F) yang dapat dihapus. Status dokumen saat ini: '
                    . ($status === '' ? '-' : $status) . '.',
            ]);
        }

        /* ==================================================================
           GUARD PERIODE TUTUP (anti bypass)
           Bila docdate transaksi sudah masuk periode yang DITUTUP
           (sc_trx.closeperiod.flagproses = 'TUTUP') maka HAPUS ditolak.
           ================================================================== */
        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();

        if (!empty($closingPeriode)
            && $this->m_persediaan->isPeriodeClosed(trim((string) ($header['docdate'] ?? '')), $closingPeriode)
        ) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }

            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Transaksi ' . $docno . ' tidak dapat dihapus, periode '
                    . ($closingLabel !== '' ? $closingLabel : '') . ' sudah ditutup.',
            ]);
        }

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS PERMANEN) */
        $logHeader = $this->inventoryLogHeader('sc_trx.pmk_brng_mst', $docno);
        $logItems  = $this->inventoryLogItems('sc_trx.pmk_brng_dtl', $docno);


        $db->transBegin();

        try {

            /* 1. DETAIL -> trigger membalik stok & jurnal otomatis */
            $db->query("DELETE FROM sc_trx.pmk_brng_dtl WHERE BTRIM(docno) = ?", [$docno]);

            if ($db->transStatus() === false) {
                throw new \Exception('Gagal menghapus detail transaksi.');
            }

            /* 2. HEADER */
            $db->query("DELETE FROM sc_trx.pmk_brng_mst WHERE BTRIM(docno) = ?", [$docno]);

            /* 3. Sisa draft revisi di sc_tmp (bila ada) */
            $db->query(
                "DELETE FROM sc_tmp.pmk_brng_dtl
                  WHERE BTRIM(docno) = ?
                     OR BTRIM(COALESCE(docnotmp, '')) = ?",
                [$docno, $docno]
            );
            $db->query(
                "DELETE FROM sc_tmp.pmk_brng_mst
                  WHERE BTRIM(docno) = ?
                     OR BTRIM(COALESCE(docnotmp, '')) = ?",
                [$docno, $docno]
            );

            if ($db->transStatus() === false) {
                throw new \Exception('Transaksi gagal diproses.');
            }

            $db->transCommit();

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message('error', 'delete_trx_pmk_brng: ' . $e->getMessage());

            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Gagal menghapus transaksi ' . $docno . ': ' . $e->getMessage(),
            ]);
        }

        /* LOG AKTIVITAS : HAPUS PERMANEN PEMAKAIAN BARANG (I.Q.A.5) */
        $logData = $logHeader;
        $logData['docno']        = $docno;
        $logData['jumlah_item']  = count($logItems);
        $logData['items']        = $logItems;
        $logData['deleted_data'] = $logItems;
        $logData['status_lama']  = trim((string) ($header['status'] ?? ''));
        $logData['mode']         = 'HAPUS PERMANEN PEMAKAIAN BARANG';

        $this->inventoryLogWrite($docno, 'D', 'I.Q.A.5', $logData);

        return $this->response->setJSON([
            'status'   => true,
            'success'  => true,
            'docno'    => $docno,
            'messages' => 'Transaksi ' . $docno . ' berhasil dihapus. Stok dan jurnal terkait telah dibalik.',
        ]);
    }

    /**
     * CLEAR / FINALISASI transaksi Pemakaian Barang.
     *
     * Dipanggil dari dua tempat:
     *  a. Tombol "Clear" pada modal "Entry not finished" (M_Trxerror::unfinish)
     *     -> TANPA parameter docno. Semua draft TMP milik user dibuang dan
     *        dokumen yang sedang diedit (status 'E') dikembalikan ke 'F'.
     *  b. Tombol "Clear / Finalisasi" pada halaman list
     *     (?docno=<hex> atau ?docno=<docno asli>).
     *
     * Alur bisnis PMK (mengikuti pola clearTransferLokasi):
     *  1. Dokumen sudah ada di sc_trx.pmk_brng_mst dengan status 'E'
     *     (sedang diedit / draft revisi)  -> status dikembalikan ke 'F'
     *     dan draft revisi di sc_tmp dibuang.
     *  2. Dokumen masih berupa draft entry baru di sc_tmp.pmk_brng_mst
     *     (belum pernah ke sc_trx)       -> status draft di-set 'F'
     *     sehingga trigger sc_tmp.tr_tmp_pmk_brng_mst menyalin dokumen ke
     *     sc_trx.pmk_brng_mst / sc_trx.pmk_brng_dtl.
     *
     * Catatan stok & jurnal (PENTING):
     *  - Posting stok (sc_trx.stkblc) dan jurnal (sc_trx.jurnal_hd/dt)
     *    TIDAK dilakukan manual di controller. Semua baris detail yang
     *    masuk ke sc_trx.pmk_brng_dtl otomatis diproses oleh trigger
     *    sc_trx.fn_pmk_dtl_to_transaction -> sc_trx.transaction_dt ->
     *    trg_transaction_stock / trg_zz_transaction_accounting.
     *  - Jadi controller tidak boleh insert stok/jurnal sendiri (dokumen
     *    akan ter-posting dua kali).
     *
     * Catatan struktur: sc_trx.pmk_brng_mst tidak memiliki kolom
     * tgl_posting / user_posting, field yang diupdate adalah
     * updateby / updatedate.
     */
    function clear_pmk_brng()
    {
        $db     = \Config\Database::connect();
        $nama   = trim((string) $this->session->get('nama'));
        $isAjax = $this->request->isAJAX();

        if ($nama === '') {

            $pesan = 'Clear gagal: session user tidak ditemukan, silakan login ulang.';

            if ($isAjax) {
                return $this->response->setJSON(array(
                    'status'   => false,
                    'success'  => false,
                    'messages' => $pesan,
                    'message'  => $pesan,
                ));
            }

            return redirect()->to(base_url('persediaan/trans/pmk_brng'))
                ->with('error', $pesan);
        }

        /* docno dari list dikirim dalam bentuk hex (mengikuti tautan lain) */
        $raw = trim((string) ($this->request->getGet('docno') ?? ''));

        if ($raw === '') {
            $raw = trim((string) $this->request->getPost('docno'));
        }

        if ($raw === '') {
            $raw = trim((string) ($this->request->getGet('id') ?? ''));
        }

        if ($raw === '') {
            $raw = trim((string) $this->request->getPost('id'));
        }

        $raw   = trim(urldecode($raw), " \t\n\r\0\x0B\"'");
        $docno = $raw;

        if ($raw !== '' && strpos($raw, '/') === false && ctype_xdigit($raw) && (strlen($raw) % 2 === 0)) {
            $decoded = @hex2bin($raw);

            if ($decoded !== false && trim($decoded) !== '') {
                $docno = trim($decoded);
            }
        }

        /* =========================================================
         * A. TANPA DOCNO — dipanggil dari modal "Entry not finished"
         *    (tombol Clear). Draft TMP milik user dibuang dan status
         *    dokumen yang sedang diedit dikembalikan ke 'F'.
         * ========================================================= */
        if ($docno === '') {

            try {

                $db->transBegin();

                /* A1. Header TMP milik user:
                 *     - entry baru   : inputby = user
                 *     - draft revisi : docnotmp = dokumen berstatus 'E'
                 *                      yang terakhir di-update user
                 *       (inputby draft revisi adalah pembuat dokumen
                 *        asli, bukan user yang melakukan edit)
                 */
                $rows = $db->query(
                    "SELECT TRIM(docno) AS docno,
                            TRIM(COALESCE(docnotmp, '')) AS docnotmp
                       FROM sc_tmp.pmk_brng_mst
                      WHERE BTRIM(COALESCE(inputby, '')) = ?
                         OR BTRIM(COALESCE(docnotmp, '')) IN (
                                SELECT BTRIM(docno)
                                  FROM sc_trx.pmk_brng_mst
                                 WHERE UPPER(BTRIM(status)) = 'E'
                                   AND BTRIM(COALESCE(updateby, '')) = ?
                            )
                      FOR UPDATE",
                    array($nama, $nama)
                )->getResultArray();

                $docnos      = array();   // docno header TMP
                $resetDocnos = array();   // docno dokumen yang dibatalkan editnya

                foreach ($rows as $row) {
                    $rowDocno = trim((string) ($row['docno'] ?? ''));
                    $baseDoc  = trim((string) ($row['docnotmp'] ?? ''));

                    if ($rowDocno !== '') {
                        $docnos[$rowDocno] = $rowDocno;
                    }

                    if ($baseDoc !== '') {
                        $resetDocnos[$baseDoc] = $baseDoc;
                    }
                }
                /* SNAPSHOT LOG AKTIVITAS (SEBELUM CLEAR) */
                $logRows = array();

                foreach ($rows as $row) {
                    $rowDocno = trim((string) ($row['docno'] ?? ''));
                    $baseDoc  = trim((string) ($row['docnotmp'] ?? ''));

                    if ($rowDocno === '') {
                        continue;
                    }

                    $logRows[] = array(
                        'docno'  => $rowDocno,
                        'action' => ($baseDoc !== '') ? 'C' : 'D',
                        'header' => $this->inventoryLogHeader('sc_tmp.pmk_brng_mst', $rowDocno),
                        'items'  => $this->inventoryLogItems('sc_tmp.pmk_brng_dtl', $rowDocno),
                    );
                }



                $now        = date('Y-m-d H:i:s');
                $totalReset = 0;

                /* A2. Batalkan mode edit (E -> F) pada dokumen final.
                 *     Trigger sc_trx.tr_trx_pmk_brng_mst hanya bekerja
                 *     untuk F -> E, jadi detail transaksi tidak berubah.
                 */
                if (count($resetDocnos) > 0) {
                    $placeholders = implode(',', array_fill(0, count($resetDocnos), '?'));

                    $db->query(
                        "UPDATE sc_trx.pmk_brng_mst
                            SET status = 'F',
                                updateby = ?,
                                updatedate = ?
                          WHERE UPPER(BTRIM(status)) = 'E'
                            AND BTRIM(docno) IN ($placeholders)",
                        array_merge(array($nama, $now), array_values($resetDocnos))
                    );

                    $totalReset += $db->affectedRows();
                }

                /* A2b. Sisa dokumen mode edit milik user yang draft TMP-nya
                 *      sudah tidak ada (mis. terhapus manual).
                 */
                $db->query(
                    "UPDATE sc_trx.pmk_brng_mst
                        SET status = 'F',
                            updateby = ?,
                            updatedate = ?
                      WHERE UPPER(BTRIM(status)) = 'E'
                        AND BTRIM(COALESCE(updateby, '')) = ?",
                    array($nama, $now, $nama)
                );

                $totalReset += $db->affectedRows();

                /* A3. Hapus draft TMP milik user (detail dulu, lalu header) */
                $db->query(
                    "DELETE FROM sc_tmp.pmk_brng_dtl
                      WHERE BTRIM(COALESCE(inputby, '')) = ?",
                    array($nama)
                );

                if (count($docnos) > 0) {
                    $placeholders = implode(',', array_fill(0, count($docnos), '?'));
                    $bind         = array_merge(array_values($docnos), array_values($docnos));

                    $db->query(
                        "DELETE FROM sc_tmp.pmk_brng_dtl
                          WHERE BTRIM(docno) IN ($placeholders)
                             OR BTRIM(COALESCE(docnotmp, '')) IN ($placeholders)",
                        $bind
                    );
                }

                $db->query(
                    "DELETE FROM sc_tmp.pmk_brng_mst
                      WHERE BTRIM(COALESCE(inputby, '')) = ?",
                    array($nama)
                );

                if (count($docnos) > 0) {
                    $placeholders = implode(',', array_fill(0, count($docnos), '?'));

                    $db->query(
                        "DELETE FROM sc_tmp.pmk_brng_mst
                          WHERE BTRIM(docno) IN ($placeholders)
                             OR BTRIM(COALESCE(docnotmp, '')) IN ($placeholders)",
                        array_merge(array_values($docnos), array_values($docnos))
                    );
                }

                if ($db->transStatus() === false) {
                    throw new \Exception('Gagal memproses clear Pemakaian Barang.');
                }

                $db->transCommit();

                /* LOG AKTIVITAS : CLEAR / BATAL DRAFT PEMAKAIAN BARANG (I.Q.A.5) */
                foreach ($logRows as $lr) {
                    $logData = $lr['header'];
                    $logData['docno']        = $lr['docno'];
                    $logData['status_lama']  = $lr['header']['status'] ?? '';
                    $logData['status_baru']  = ($lr['action'] === 'C') ? 'F' : '';
                    $logData['jumlah_item']  = count($lr['items']);
                    $logData['items']        = $lr['items'];
                    $logData['deleted_data'] = ($lr['action'] === 'D') ? $lr['items'] : array();
                    $logData['mode']         = ($lr['action'] === 'C')
                        ? 'BATAL EDIT PEMAKAIAN BARANG (STATUS KEMBALI F)'
                        : 'HAPUS DRAFT PEMAKAIAN BARANG';

                    $this->inventoryLogWrite($lr['docno'], $lr['action'], 'I.Q.A.5', $logData);
                }


                $countTmp = count($docnos);
                $msg      = array();

                if ($countTmp > 0) {
                    $msg[] = $countTmp . ' draft dihapus';
                }

                if ($totalReset > 0) {
                    $msg[] = $totalReset . ' dokumen dikembalikan ke status F';
                }

                $pesan = count($msg) > 0
                    ? 'Clear berhasil. ' . implode(', ', $msg) . '.'
                    : 'Tidak ada entry menggantung untuk di-clear.';

                log_message('info', '[clear_pmk_brng] user=' . $nama
                    . ' mode=CLEAR_UNFINISHED'
                    . ' draft=' . $countTmp
                    . ' reset=' . $totalReset);

                if ($isAjax) {
                    return $this->response->setJSON(array(
                        'status'   => true,
                        'success'  => true,
                        'mode'     => 'CLEAR_UNFINISHED',
                        'draft'    => $countTmp,
                        'reset'    => $totalReset,
                        'messages' => $pesan,
                        'message'  => $pesan,
                    ));
                }

                return redirect()->to(base_url('persediaan/trans/pmk_brng'))
                    ->with('success', $pesan);

            } catch (\Throwable $e) {

                $db->transRollback();

                log_message('error', '[clear_pmk_brng] user=' . $nama
                    . ' mode=CLEAR_UNFINISHED'
                    . ' error=' . $e->getMessage());

                $pesan = 'Clear gagal: ' . $e->getMessage();

                if ($isAjax) {
                    return $this->response->setJSON(array(
                        'status'   => false,
                        'success'  => false,
                        'messages' => $pesan,
                        'message'  => $pesan,
                    ));
                }

                return redirect()->to(base_url('persediaan/trans/pmk_brng'))
                    ->with('error', $pesan);
            }
        }

        /* =========================================================
         * B. DENGAN DOCNO — finalisasi / clear satu dokumen
         * ========================================================= */

        /* B0. GUARD PERIODE TUTUP (anti bypass)
         *     Finalisasi/clear satu dokumen termasuk bentuk EDIT. Bila
         *     docdate dokumen sudah masuk periode TUTUP -> tolak. */
        $docHdr = $db->query(
            "SELECT docdate
               FROM sc_trx.pmk_brng_mst
              WHERE BTRIM(docno) = ?",
            array($docno)
        )->getRowArray();

        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();

        if (!empty($closingPeriode)
            && $this->m_persediaan->isPeriodeClosed(trim((string) ($docHdr['docdate'] ?? '')), $closingPeriode)
        ) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }

            $pesan = 'Clear gagal: transaksi ' . $docno . ' berada pada periode '
                . ($closingLabel !== '' ? $closingLabel . ' ' : '') . 'yang sudah ditutup.';

            if ($isAjax) {
                return $this->response->setJSON(array(
                    'status'   => false,
                    'success'  => false,
                    'messages' => $pesan,
                    'message'  => $pesan,
                ));
            }

            return redirect()->to(base_url('persediaan/trans/pmk_brng'))->with('error', $pesan);
        }

        try {

            $db->transBegin();

            /* =========================================================
             * 1. HEADER sc_trx — dokumen yang sudah pernah Final.
             *    Lock baris agar tidak dobel proses oleh user lain.
             * ========================================================= */
            $trx = $db->query(
                "SELECT TRIM(docno) AS docno, TRIM(status) AS status
                   FROM sc_trx.pmk_brng_mst
                  WHERE BTRIM(docno) = ?
                  FOR UPDATE",
                array($docno)
            )->getRowArray();

            /* =========================================================
             * 2. HEADER sc_tmp — draft entry baru / draft revisi.
             *    Revisi ditandai docnotmp = docno asli.
             * ========================================================= */
            $tmp = $db->query(
                "SELECT TRIM(docno) AS docno,
                        idurut,
                        TRIM(COALESCE(docnotmp, '')) AS docnotmp,
                        TRIM(status) AS status
                   FROM sc_tmp.pmk_brng_mst
                  WHERE BTRIM(docno) = ?
                     OR BTRIM(COALESCE(docnotmp, '')) = ?
                  ORDER BY CASE WHEN BTRIM(COALESCE(docnotmp, '')) = '' THEN 1 ELSE 0 END
                  LIMIT 1
                  FOR UPDATE",
                array($docno, $docno)
            )->getRowArray();

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM PROSES) */
            $logTmpDocno = trim((string) ($tmp['docno'] ?? ''));
            $logTmpHeader = ($logTmpDocno !== '')
                ? $this->inventoryLogHeader('sc_tmp.pmk_brng_mst', $logTmpDocno)
                : array();
            $logTmpItems = ($logTmpDocno !== '')
                ? $this->inventoryLogItems('sc_tmp.pmk_brng_dtl', $logTmpDocno)
                : array();
            $logTrxHeader = $trx ? $this->inventoryLogHeader('sc_trx.pmk_brng_mst', $docno) : array();
            $logTrxItems  = $trx ? $this->inventoryLogItems('sc_trx.pmk_brng_dtl', $docno) : array();


            $now      = date('Y-m-d H:i:s');
            $finalDoc = $docno;
            $mode     = '';

            if ($trx) {

                $status = strtoupper(trim((string) $trx['status']));

                if ($status === 'E') {

                    /* ---------------------------------------------
                     * E -> F : batalkan mode edit (Clear/Finalisasi).
                     * Detail trx tidak dihapus sehingga stok & jurnal
                     * tetap seperti saat dokumen di-finalisasi dulu.
                     * --------------------------------------------- */
                    $db->query(
                        "UPDATE sc_trx.pmk_brng_mst
                            SET status = 'F',
                                updateby = ?,
                                updatedate = ?
                          WHERE BTRIM(docno) = ?
                            AND UPPER(BTRIM(status)) = 'E'",
                        array($nama, $now, $docno)
                    );

                    /* buang draft revisi / draft entry milik dokumen ini */
                    $db->query(
                        "DELETE FROM sc_tmp.pmk_brng_dtl
                          WHERE BTRIM(docno) = ?
                             OR BTRIM(COALESCE(docnotmp, '')) = ?",
                        array($docno, $docno)
                    );
                    $db->query(
                        "DELETE FROM sc_tmp.pmk_brng_mst
                          WHERE BTRIM(docno) = ?
                             OR BTRIM(COALESCE(docnotmp, '')) = ?",
                        array($docno, $docno)
                    );

                    $mode = 'RESTORE_F';

                } elseif ($status === 'F' || $status === 'P') {

                    /* sudah Final: cukup bersihkan sisa draft revisi */
                    $db->query(
                        "DELETE FROM sc_tmp.pmk_brng_dtl
                          WHERE BTRIM(docno) = ?
                             OR BTRIM(COALESCE(docnotmp, '')) = ?",
                        array($docno, $docno)
                    );
                    $db->query(
                        "DELETE FROM sc_tmp.pmk_brng_mst
                          WHERE BTRIM(docno) = ?
                             OR BTRIM(COALESCE(docnotmp, '')) = ?",
                        array($docno, $docno)
                    );

                    $mode = 'ALREADY_F';

                } else {
                    throw new \Exception('Transaksi berstatus ' . $status . ', tidak dapat di-finalisasi.');
                }

            } elseif ($tmp) {

                /* ---------------------------------------------
                 * Dokumen masih draft di sc_tmp (belum pernah masuk
                 * sc_trx). Finalisasi = set status 'F' pada header TMP;
                 * trigger sc_tmp.tr_tmp_pmk_brng_mst menyalin header +
                 * detail ke sc_trx sehingga stok & jurnal ter-posting
                 * otomatis oleh trigger transaksi.
                 * --------------------------------------------- */
                $tmpDocno = trim((string) $tmp['docno']);

                if ($tmpDocno === '') {
                    throw new \Exception('Draft transaksi tidak valid (docno kosong).');
                }

                $tmpStatus = strtoupper(trim((string) $tmp['status']));

                if ($tmpStatus !== 'E') {
                    throw new \Exception(
                        'Draft transaksi ' . $tmpDocno . ' berstatus ' . $tmpStatus
                        . ', tidak dapat di-finalisasi.'
                    );
                }

                $db->query(
                    "UPDATE sc_tmp.pmk_brng_mst
                        SET status = 'F',
                            updateby = ?,
                            updatedate = ?
                      WHERE BTRIM(docno) = ?
                        AND UPPER(BTRIM(status)) = 'E'",
                    array($nama, $now, $tmpDocno)
                );

                /* Trigger hanya menghapus sc_tmp.pmk_brng_mst pada kondisi
                   "sudah ada di sc_trx". Bersihkan sisa detail TMP yang
                   mungkin tertinggal (PK sc_tmp.pmk_brng_mst = docno). */
                $db->query(
                    "DELETE FROM sc_tmp.pmk_brng_dtl
                      WHERE BTRIM(docno) = ?",
                    array($tmpDocno)
                );

                $db->query(
                    "DELETE FROM sc_tmp.pmk_brng_mst
                      WHERE BTRIM(docno) = ?",
                    array($tmpDocno)
                );

                $finalDoc = trim((string) $tmp['docnotmp']) !== ''
                    ? trim((string) $tmp['docnotmp'])
                    : $tmpDocno;

                $mode = 'FINALIZE_DRAFT';

            } else {
                throw new \Exception('Transaksi ' . $docno . ' tidak ditemukan.');
            }

            /* =========================================================
             * 3. VERIFIKASI HASIL
             *    Tidak memakai affectedRows() saja, karena status juga
             *    bisa diubah oleh trigger database.
             * ========================================================= */
            $verify = null;

            /* Trigger sc_tmp.tr_tmp_pmk_brng_mst dapat menomori ulang
               docno draft bila docno tersebut sudah dipakai di sc_trx.
               idurut ikut di-copy ke sc_trx (draft baru maupun revisi),
               jadi cari lewat idurut lebih dulu. */
            if ($mode === 'FINALIZE_DRAFT' && !empty($tmp['idurut'])) {
                $verify = $db->query(
                    "SELECT TRIM(docno) AS docno, TRIM(status) AS status
                       FROM sc_trx.pmk_brng_mst
                      WHERE idurut = ?",
                    array((int) $tmp['idurut'])
                )->getRowArray();

                if ($verify) {
                    $finalDoc = trim((string) $verify['docno']);
                }
            }

            if (!$verify) {
                $verify = $db->query(
                    "SELECT TRIM(docno) AS docno, TRIM(status) AS status
                       FROM sc_trx.pmk_brng_mst
                      WHERE BTRIM(docno) = ?",
                    array($finalDoc)
                )->getRowArray();
            }

            if (!$verify) {
                throw new \Exception('Dokumen ' . $finalDoc . ' tidak ada di tabel transaksi.');
            }

            $statusAfter = strtoupper(trim((string) $verify['status']));

            /* ALREADY_F: dokumen memang sudah final (F) atau sudah
               diposting (P) - hanya sisa draft yang dibersihkan. */
            $statusValid = ($mode === 'ALREADY_F')
                ? in_array($statusAfter, array('F', 'P'), true)
                : ($statusAfter === 'F');

            if (!$statusValid) {
                throw new \Exception('Status dokumen ' . $finalDoc . ' masih ' . $statusAfter . ', finalisasi gagal.');
            }

            if ($db->transStatus() === false) {
                throw new \Exception('Gagal memproses finalisasi Pemakaian Barang.');
            }

            $db->transCommit();
            /* LOG AKTIVITAS : FINALISASI / CLEAR PEMAKAIAN BARANG (I.Q.A.5) */
            if ($mode === 'FINALIZE_DRAFT') {
                $logData = $logTmpHeader;
                $logData['docno']       = $finalDoc;
                $logData['status']      = 'F';
                $logData['jumlah_item'] = count($logTmpItems);
                $logData['items']       = $logTmpItems;
                $logData['mode']        = 'FINALISASI DRAFT PEMAKAIAN BARANG';

                $this->inventoryLogWrite($finalDoc, 'I', 'I.Q.A.5', $logData);
            } elseif ($mode === 'RESTORE_F') {
                $logData = $logTrxHeader;
                $logData['docno']       = $finalDoc;
                $logData['status_lama'] = 'E';
                $logData['status_baru'] = 'F';
                $logData['jumlah_item'] = count($logTrxItems);
                $logData['mode']        = 'BATAL EDIT PEMAKAIAN BARANG (STATUS KEMBALI F)';

                $this->inventoryLogWrite($finalDoc, 'C', 'I.Q.A.5', $logData);
            } elseif ($mode === 'ALREADY_F' && $logTmpDocno !== '') {
                $logData = $logTmpHeader;
                $logData['docno']        = $finalDoc;
                $logData['jumlah_item']  = count($logTmpItems);
                $logData['items']        = $logTmpItems;
                $logData['deleted_data'] = $logTmpItems;
                $logData['mode']         = 'HAPUS DRAFT REVISI PEMAKAIAN BARANG';

                $this->inventoryLogWrite($finalDoc, 'D', 'I.Q.A.5', $logData);
            }



            $pesan = ($mode === 'ALREADY_F')
                ? 'Transaksi ' . $finalDoc . ' sudah berstatus Final.'
                : 'Transaksi berhasil di-finalisasi';

            log_message('info', '[clear_pmk_brng] user=' . $nama
                . ' docno=' . $docno
                . ' mode=' . $mode
                . ' final=' . $finalDoc);

            if ($isAjax) {
                return $this->response->setJSON(array(
                    'status'   => true,
                    'success'  => true,
                    'docno'    => $finalDoc,
                    'mode'     => $mode,
                    'messages' => $pesan,
                    'message'  => $pesan,
                ));
            }

            return redirect()->to(base_url('persediaan/trans/pmk_brng'))
                ->with('success', $pesan);

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message('error', '[clear_pmk_brng] user=' . $nama
                . ' docno=' . $docno
                . ' error=' . $e->getMessage());

            $pesan = 'Finalisasi gagal: ' . $e->getMessage();

            if ($isAjax) {
                return $this->response->setJSON(array(
                    'status'   => false,
                    'success'  => false,
                    'messages' => $pesan,
                    'message'  => $pesan,
                ));
            }

            return redirect()->to(base_url('persediaan/trans/pmk_brng'))
                ->with('error', $pesan);
        }
    }


    /* ************************************************************ PENERIMAAN BARANG  ************************************************************************/
    function pnm_barang()
    {
        //I.Q.A.6
        $data['title']="Penerimaan Barang";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.6'; $versirelease='I.Q.A.6/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.Q.A.6'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }
        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_persediaan->q_tmp_pnm_brng_mst($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        $data['periodeTutup'] = false;
        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            $data['periodeTutup'] = true;
            $data['periodeInfo']  = [
                'periode'    => trim($dtlPeriode['periode']),
                'keterangan' => trim($dtlPeriode['keterangan']),
            ];
        }
        /* ===================================================== */

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('persediaan/trans/clear_pnm_brng');
            $urlnext = base_url('persediaan/trans/add_pnm_brng_mst');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.Q.A.6';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('persediaan/pnm_brng/v_pnm_brng',$data);


    }

    function list_trx_pnm_brng_mst(){
        $list = $this->m_persediaan->get_trx_pnm_brng_mst_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.Q.A.6';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint  = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView   = isset($datadtl['dtl_akses']['a_view'])   && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canInput  = isset($datadtl['dtl_akses']['a_input'])  && trim($datadtl['dtl_akses']['a_input']) === 't';

        /* ====== PERIODE CLOSING TERAKHIR (untuk disable tombol Update) ====== */
        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();
        $closingLabel   = '';

        if (!empty($closingPeriode)) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }
        }

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status    = strtoupper(trim($lm->status));
            $docno     = trim($lm->docno);
            $docnoHex  = bin2hex($docno);

            /* docdate transaksi masuk periode yang sudah ditutup? */
            $isClosed = $this->m_persediaan->isPeriodeClosed(trim((string) $lm->docdate), $closingPeriode);

            $updateBtn = '';
            $detailBtn = '';
            $jurnalBtn = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->pemohon) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) !== 'DITARIK '
            ) {

                if ($isClosed) {

                    /* docdate sudah masuk periode closing -> Update tidak dapat diklik */
                    $closedTitle = 'Tidak dapat diupdate, periode sudah ditutup.';

                    if ($closingLabel !== '') {
                        $closedTitle = 'Tidak dapat diupdate, periode ' . $closingLabel . ' sudah ditutup.';
                    }

                    $closedTitleEsc = htmlspecialchars($closedTitle, ENT_QUOTES, 'UTF-8');

                    $updateBtn = '
                        <span class="dropdown-item bg-warning disabled pnm-item-closed"
                              role="button"
                              aria-disabled="true"
                              title="' . $closedTitleEsc . '"
                              style="cursor:not-allowed;pointer-events:auto;opacity:.65;">
                            <i class="fa fa-edit"></i> Update
                            <small style="font-weight:700;">(Periode Tutup)</small>
                        </span>';
                } else {

                    $updateBtn = '
                        <a class="dropdown-item bg-warning"
                        href="' . base_url('persediaan/trans/updatepnmBrg') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                        onclick="return guardPeriodeTutup(event) && confirm(\'Update Penerimaan Barang : ' . $docno . '\')">
                            <i class="fa fa-edit"></i> Update
                        </a>';
                }
            }

            if ($canView) {
                $detailBtn = '
                    <a class="dropdown-item pnm-act-detail"
                       style="background-color:#3badf6;"
                       href="' . base_url('persediaan/trans/detail_pnm_brng_mst') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">
                        <i class="fa fa-eye"></i> Detail Penerimaan Barang
                    </a>';
            }

            if ($canView) {
                /* tombol jurnal: dibuka oleh modal #modalLaporanJurnalPnm
                   (handler .pnm-act-jurnal pada pnm_brng_list.js) */
                $jurnalBtn = '
                    <a class="dropdown-item pnm-act-jurnal"
                       style="background-color:#e7f0ff;"
                       href="#" data-docno="' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '">
                        <i class="fa fa-book"></i> Laporan Jurnal Transaksi
                    </a>';
            }


            // =========================
            // RULE STATUS
            // =========================
            $menuContent = '';

            if ($status === 'CETAK/PRINT') {

                /* LPB-style: Detail + Jurnal */
                if ($canView)  $menuContent .= $detailBtn;
                $menuContent .= $jurnalBtn;

            } else {

                /* urutan: Detail -> Laporan Jurnal -> Update */
                if ($canView)   $menuContent .= $detailBtn;
                $menuContent .= $jurnalBtn;
                if ($canUpdate) $menuContent .= $updateBtn;
            }

            // =========================
            // Final Dropdown (jangan tampil kalau kosong)
            // =========================
            if ($menuContent !== '') {

                $dropdownMenu = '
                    <div class="dropdown">
                        <button class="btn btn-primary btn-sm dropdown-toggle" 
                                type="button" 
                                data-bs-toggle="dropdown" 
                                aria-expanded="false">
                            <i class="fa fa-bars"></i>
                        </button>
                        <div class="dropdown-menu">
                            ' . $menuContent . '
                        </div>
                    </div>';

            } else {

                // Tidak punya hak akses apapun
                $dropdownMenu = '';
            }

            // =========================
            // STATUS BADGE
            // =========================
            /* badge Bootstrap, konsisten dengan halaman LPB */
            $badgeMap = array(
                'F' => 'badge-info',       // FINAL USER
                'O' => 'badge-primary',    // FINAL TRANSACTION
                'P' => 'badge-success',    // CETAK/PRINT
                'A' => 'badge-primary',    // APPROVED
                'D' => 'badge-danger',     // DISAPPROVED
                'E' => 'badge-warning',    // REVISION/EDITING
                'I' => 'badge-secondary',  // DRAFT
            );
            $badgeClass = isset($badgeMap[$status]) ? $badgeMap[$status] : 'badge-secondary';
            $statusText = trim((string) $lm->nmstatus) !== '' ? trim($lm->nmstatus) : $status;
            $statusBadge = '<div class="text-center"><span style="font-size:12px" class="badge '
                . $badgeClass . ' w-100">'
                . htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8') . '</span></div>';

            $cabangText = trim((string) $lm->nmbranch) !== '' ? trim($lm->nmbranch) : trim((string) $lm->cabang);
            $bagianText = trim((string) $lm->nmcostcenter) !== '' ? trim($lm->nmcostcenter) : trim((string) $lm->idcostcenter);

            // =========================
            // ROW DATA (urutan harus sama dengan <th> view)
            // =========================
            $row[] = $no;
            $row[] = $dropdownMenu;   // Action (kolom ke-2, seperti LPB)
            $row[] = htmlspecialchars($docno, ENT_QUOTES, 'UTF-8');
            $row[] = date('d-m-Y', strtotime(trim($lm->docdate)));
            $row[] = htmlspecialchars($cabangText, ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars($bagianText, ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars(trim((string) $lm->docref), ENT_QUOTES, 'UTF-8');
            /* Total Penerimaan Barang: 2 desimal untuk nilai normal, 4 desimal
               bila memang punya pecahan kecil (mis. 0,5348) agar tidak tampil 0. */
            $totalNilaiList = (float) $lm->total;
            $totalDecList   = (abs($totalNilaiList - round($totalNilaiList, 2)) < 0.0000001) ? 2 : 4;
            $row[] = number_format($totalNilaiList, $totalDecList, '.', ',');
                        $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = $statusBadge;


$data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->trx_pnm_brng_mst_view_count_all(),
            "recordsFiltered" => $this->m_persediaan->trx_pnm_brng_mst_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }
    function add_pnm_brng_mst(){
        /* Penambahan Squence */
        $data['title']="Input Penerimaan Barang";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.Q.A.6'; $versirelease='I.Q.A.6/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.Q.A.6'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
            if ($dtlerror['errorcode']==0){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="<div class='alert alert-info'>$errordesc</div>";
            }

        }else {
            if ($errorcode=='0'){
                $data['message']="<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message']="";
            }

        }

        /* Pesan validasi COA dari proses Simpan Final Data (final_pnm_barang) */
        $flashCoa = session()->getFlashdata('coa_error');
        if (! empty($flashCoa)) {
            $data['message'] = "<div class='alert alert-danger'>" . esc($flashCoa) . "</div>";
        }

        $param = " and trim(inputby)='$nama'";
        $data['mst'] = $this->m_persediaan->q_tmp_pnm_brng_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));


        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/pnm_barang'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_persediaan->q_tmp_pnm_brng_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('persediaan/pnm_brng/v_add_pnm_brg',$data);
    }


    /**
     * Simpan detail Pemakaian Barang.
     * Dibungkus try/catch supaya error database (termasuk error COA dari trigger
     * sc_tmp.tr_tmp_pnm_brng_mst / sc_trx.fn_sync_pnm_brng_dtl_to_transaction)
     * tampil sebagai pesan JSON yang bisa dibaca user, bukan halaman error database.
     */
    public function save_pnm_brng_detail()
    {
        try {
            return $this->save_pnm_brng_detail_process();
        } catch (\Throwable $ex) {
            try {
                $this->db->transRollback();
            } catch (\Throwable $e) {
            }

            $pesanDb = trim(explode("\n", $ex->getMessage())[0]);
            $isCoa   = (stripos($pesanDb, 'COA') !== false);

            return $this->response->setJSON([
                'success' => false,
                'code'    => $isCoa ? 'COA' : 'DB',
                'message' => $isCoa
                    ? 'Data tidak dapat disimpan. ' . $pesanDb . '. Lengkapi COA pada master terlebih dahulu.'
                    : 'Data gagal disimpan. ' . $pesanDb,
            ]);
        }
    }

    private function save_pnm_brng_detail_process()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        $docref = strtoupper(trim((string) $this->request->getPost('docref')));

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.pnm_brng_mst');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        // =========================
        // INSERT HEADER JIKA BELUM ADA
        // =========================
        if ($exists == 0) {

            $insertHeader = $builderHeader->insert([
                'docno'      => $docno,
                'doctype'    => 'PNMBRG',
                'docref'     => $docref,
                'docdate'    => trim($this->request->getPost('docdate')),
                'cabang'     => trim($this->request->getPost('cabang')),
//                'cabang_sent'=> trim($this->request->getPost('cabang_sent')),
                'pemohon'    => strtoupper(trim($this->request->getPost('pemohon'))),
                'estpakai'   => $this->request->getPost('estpakai'),
                'idlocation_from'    => strtoupper(trim($this->request->getPost('idlocation_from'))),
                'idcostcenter'    => strtoupper(trim($this->request->getPost('idcostcenter'))),
//                'idlocation_to'      => strtoupper(trim($this->request->getPost('idlocation_to'))),
//                'idlocation_transit' => strtoupper(trim($this->request->getPost('idlocation_transit'))),
                'status'     => 'E',
                // Grid input cepat mengirim header_description terpisah dari
                // description detail. Bila tidak dikirim (form modal lama),
                // perilaku tetap sama seperti sebelumnya.
                'description' => strtoupper(trim((string) ($this->request->getPost('header_description') ?? $this->request->getPost('description')))),
                'inputby'    => $nama,
                'inputdate'  => date('Y-m-d H:i:s')
            ]);

            if (!$insertHeader) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }

            $reload = true;
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================
        $uniqueid = $this->request->getPost('iduniq');
        $idbarang    = trim($this->request->getPost('idbarang'));
        $nmbarang    = strtoupper(trim($this->request->getPost('nmbarang')));
        $unit        = strtoupper(trim($this->request->getPost('unit')));
        $idlocation    = trim($this->request->getPost('idlocation_dtl'));
        $qtystock    = trim($this->request->getPost('qtystock'));
        $batch    = trim($this->request->getPost('batch'));
        $qty         = (float) $this->request->getPost('qty');
        $val         = (float) $this->request->getPost('val');
        $valsum         = (float) $this->request->getPost('valsum');
        $description = strtoupper(trim($this->request->getPost('description')));

        if (!$idbarang) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Item belum dipilih'
            ]);
        }

        // =========================
        // CEK COA MASTER (BARANG & COST CENTER)
        // =========================
        // Validasi sama dengan trigger sc_trx.fn_sync_pnm_brng_dtl_to_transaction():
        // COA persediaan dari master barang, COA biaya dari master cost center.
        // Ditampilkan lebih awal supaya user tahu penyebabnya sejak simpan detail.
        $hdrRow = $db->table('sc_tmp.pnm_brng_mst')
            ->select('idcostcenter')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();
        $idcostcenterHdr = trim((string) ($hdrRow['idcostcenter'] ?? ''));

        $cekCoa = $this->m_persediaan->q_cek_coa_item_pnm_brng($idbarang, $idcostcenterHdr)->getResultArray();
        if (count($cekCoa) > 0) {
            $pesanCoa = array();
            foreach ($cekCoa as $rowCoa) {
                if (strtoupper(trim($rowCoa['jenis'])) === 'BARANG') {
                    $nmCoa = trim($rowCoa['nama']);
                    $pesanCoa[] = 'COA Persediaan belum diisi pada master barang: ' . trim($rowCoa['kode'])
                        . ($nmCoa !== '' ? ' - ' . $nmCoa : '');
                } else {
                    $ccCoa = trim($rowCoa['kode']);
                    $pesanCoa[] = ($ccCoa !== '')
                        ? 'COA Biaya belum diisi pada master cost center: ' . $ccCoa
                        : 'Cost center belum dipilih pada header Pemakaian Barang';
                }
            }

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'code'    => 'COA',
                'message' => implode('. ', $pesanCoa) . '. Lengkapi COA pada master terlebih dahulu.',
            ]);
        }

        $builderDetail = $db->table('sc_tmp.pnm_brng_dtl');

        // =========================
        // CEK DUPLIKASI
        // =========================
        $builderDuplicate = $builderDetail
            ->where('docno', $docno)
            ->where('idbarang', $idbarang)
            ->where('nmbarang', $nmbarang)
            ->where('unit', $unit)
            ->where('qty', $qty)
            ->where('inputby', $nama)
            ->where('description', $description);

        if ($idurut) {
            // idurut = primary key detail (bigint), iduniq = hash SHA-256.
            // Perbandingan bigint <> text ditolak PostgreSQL pada proses update,
            // sehingga pengecualian baris yang sedang diedit memakai idurut.
            $builderDuplicate->where('idurut !=', (int) $idurut);
        }

        $duplicate = $builderDuplicate->countAllResults();

        if ($duplicate > 0) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak boleh menginputkan item yang sama dengan keterangan yang sama'
            ]);
        }

        // =========================
        // INSERT / UPDATE DETAIL
        // =========================
        if ($idurut) {

            $updateDetail = $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('iduniq', $uniqueid)
                ->update([
                    'doctype'    => 'PNMBRG',
                    'docref'     => $docref,
                    'idbarang'    => $idbarang,
                    'nmbarang'    => $nmbarang,
                    'idlocation'    => $idlocation,
                    'unit'        => $unit,
                    'batch'         => $batch,
                    'qty'         => $qty,
                    'val'         => $val,
                    'valsum'         => $valsum,
                    'description' => $description,
                    'updateby'    => $nama,
                    'updatedate'  => date('Y-m-d H:i:s')
                ]);

            if (!$updateDetail) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }

        } else {

            $inputdate = date('Y-m-d H:i:s');

            $rawUnique = $idbarang . '|' . $docno . '|' . $inputdate;
            $uniqueid  = hash('sha256', $rawUnique);

            $insertDetail = $builderDetail->insert([
                'docno'       => $docno,
                'doctype'    => 'PNMBRG',
                'docref'     => $docref,
                'idlocation'    => $idlocation,
                'idbarang'    => $idbarang,
                'nmbarang'    => $nmbarang,
                'batch'         => $batch,
                'unit'        => $unit,
                'qty'         => $qty,
                'val'         => $val,
                'valsum'         => $valsum,
                'description' => $description,
                'inputby'     => $nama,
                'inputdate'   => $inputdate,
                'iduniq'      => $uniqueid
            ]);

            if (!$insertDetail) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Transaction gagal'
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload
        ]);
    }


    function showing_pnm_brng_mst_tmp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_persediaan->q_tmp_pnm_brng_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_tmp_pnm_brng_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_persediaan
            ->q_tmp_pnm_brng_dtl(" and idurut='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Data detail Penerimaan Barang (draft) untuk grid input cepat.
     * Mengembalikan seluruh kolom yang dibutuhkan grid, termasuk iduniq
     * (dipakai endpoint update save_pnm_brng_detail), plus grand total.
     * Read-only: tidak mengubah struktur maupun isi tabel.
     */
    public function list_pnm_brng_dtl_grid()
    {
        $nama  = trim($this->session->get('nama'));
        $docno = trim((string) $this->request->getPost('docno'));

        $param = " and coalesce(inputby,'') = " . $this->db->escape($nama);

        /* Grid hanya menampilkan baris milik dokumen yang sedang dibuka.
           Tanpa filter docno, baris dari draft lain milik user yang sama
           ikut terbawa dan urutannya menjadi tidak sesuai input. */
        if ($docno !== '') {
            $param .= " and trim(docno) = " . $this->db->escape($docno);
        }

        $hasViewOrder = $this->_pnmBrngHasIdurutView();
        $rows         = $this->m_persediaan->q_tmp_pnm_brng_dtl($param)->getResultArray();

        /* Urutan input: idurut_view (bila kolom tersedia), fallback idurut.
           q_tmp_pnm_brng_dtl mengembalikan idurut DESC, jadi diurutkan ulang
           di sini agar baris terlama selalu berada di atas. */
        usort($rows, function ($a, $b) use ($hasViewOrder) {
            $aView = $hasViewOrder && isset($a['idurut_view']) && $a['idurut_view'] !== null
                ? (int) $a['idurut_view']
                : (int) ($a['idurut'] ?? 0);
            $bView = $hasViewOrder && isset($b['idurut_view']) && $b['idurut_view'] !== null
                ? (int) $b['idurut_view']
                : (int) ($b['idurut'] ?? 0);

            if ($aView === $bView) {
                return ((int) ($a['idurut'] ?? 0)) <=> ((int) ($b['idurut'] ?? 0));
            }

            return $aView <=> $bView;
        });

        $items      = array();
        $totalQty   = 0;
        $totalNilai = 0;

        foreach ($rows as $r) {
            $qty    = (float) ($r['qty'] ?? 0);
            $val    = (float) ($r['val'] ?? 0);
            $valsum = (float) ($r['valsum'] ?? 0);

            $items[] = array(
                'idurut'      => trim((string) ($r['idurut'] ?? '')),
                'iduniq'      => trim((string) ($r['iduniq'] ?? '')),
                'idbarang'    => trim((string) ($r['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($r['nmbarang'] ?? '')),
                'idlocation'  => trim((string) ($r['idlocation'] ?? '')),
                'batch'       => trim((string) ($r['batch'] ?? '')),
                'unit'        => trim((string) ($r['unit'] ?? '')),
                'qty'         => $qty,
                'val'         => $val,
                'valsum'      => $valsum,
                'description' => trim((string) ($r['description'] ?? '')),
            );

            $totalQty   += $qty;
            $totalNilai += $valsum;
        }

        return $this->response->setJSON(array(
            'success'     => true,
            'items'       => $items,
            'total_qty'   => $totalQty,
            'total_nilai' => $totalNilai,
        ));
    }

    /**
     * Pindah urutan satu baris draft detail Penerimaan Barang (tombol ▲ / ▼).
     *
     * Mengikuti pola movePmkBrngDetailOrder():
     *  - bila sc_tmp.pnm_brng_dtl sudah memiliki kolom idurut_view, urutan
     *    manual disimpan pada kolom tersebut;
     *  - bila kolom belum ada (instalasi lama), urutan dipindahkan dengan
     *    menukar nilai idurut. Cara ini tetap aman karena idurut hanya
     *    primary key tabel draft dan trigger finalisasi menyalin idurut
     *    apa adanya ke sc_trx.pnm_brng_dtl.
     *
     * Param POST: idurut (bigint baris draft), direction (up|down)
     */
    public function movePnmBrngDetailOrder()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Session login tidak ditemukan'
            ]);
        }

        $idurut    = (int) $this->request->getPost('idurut');
        $direction = strtolower(trim((string) $this->request->getPost('direction')));

        if ($idurut <= 0 || ! in_array($direction, ['up', 'down'], true)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter urutan tidak valid'
            ]);
        }

        $hasViewOrder = $this->_pnmBrngHasIdurutView();

        $rowDetail = $this->db->query(
            "SELECT TRIM(docno) AS docno
               FROM sc_tmp.pnm_brng_dtl
              WHERE idurut = ?
                AND TRIM(inputby) = ?
              LIMIT 1",
            [$idurut, $nama]
        )->getRowArray();

        if (! $rowDetail) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data detail tidak ditemukan'
            ]);
        }

        $docno = trim((string) $rowDetail['docno']);

        $rowHeader = $this->db->query(
            "SELECT TRIM(status) AS status
               FROM sc_tmp.pnm_brng_mst
              WHERE TRIM(docno) = ?
                AND TRIM(inputby) = ?
              LIMIT 1",
            [$docno, $nama]
        )->getRowArray();

        if ($rowHeader && strtoupper(trim((string) $rowHeader['status'])) === 'F') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Dokumen sudah final, urutan tidak dapat diubah'
            ]);
        }

        $orderExpr = $hasViewOrder
            ? 'COALESCE(idurut_view, idurut) ASC, idurut ASC'
            : 'idurut ASC';

        $orderRows = $this->db->query(
            "SELECT idurut
               FROM sc_tmp.pnm_brng_dtl
              WHERE TRIM(inputby) = ?
                AND TRIM(docno) = ?
              ORDER BY $orderExpr",
            [$nama, $docno]
        )->getResultArray();

        $ids   = array_map('intval', array_column($orderRows, 'idurut'));
        $index = array_search($idurut, $ids, true);

        if ($index === false) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data detail tidak ditemukan'
            ]);
        }

        $target = ($direction === 'up') ? $index - 1 : $index + 1;

        if ($target < 0 || $target >= count($ids)) {
            return $this->response->setJSON([
                'status'  => true,
                'changed' => false,
                'message' => 'Urutan sudah berada di batas'
            ]);
        }

        $this->db->transBegin();

        try {
            $this->_pnmBrngSwapIdurut($nama, $docno, $ids[$index], $ids[$target], $hasViewOrder);

            $this->db->transCommit();

            return $this->response->setJSON([
                'status'  => true,
                'changed' => true,
                'message' => 'Urutan detail berhasil diubah'
            ]);
        } catch (\Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'MOVE PNM DETAIL GAGAL: ' . $e->getMessage());

            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Gagal mengubah urutan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Tukar posisi dua baris draft PNM tanpa mengubah struktur database.
     * idurut ditukar lewat nilai sementara negatif agar tidak melanggar
     * primary key saat proses update.
     */
    private function _pnmBrngSwapIdurut($nama, $docno, $idA, $idB, $hasViewOrder)
    {
        $idA = (int) $idA;
        $idB = (int) $idB;

        if ($idA === $idB) {
            return;
        }

        $tempId = -1 * (max(abs($idA), abs($idB)) + 1000);

        while ($this->db->query(
            "SELECT 1 FROM sc_tmp.pnm_brng_dtl WHERE idurut = ? LIMIT 1",
            [$tempId]
        )->getRowArray()) {
            $tempId--;
        }

        /* idurut ditukar lewat nilai sementara negatif agar tidak melanggar
           primary key. Semua WHERE memakai TRIM() supaya tetap cocok bila
           kolom varchar menyimpan spasi (pola query modul PNM lainnya). */
        $this->db->query(
            "UPDATE sc_tmp.pnm_brng_dtl
                SET idurut = ?
              WHERE idurut = ?
                AND TRIM(inputby) = ?
                AND TRIM(docno) = ?",
            [$tempId, $idA, $nama, $docno]
        );

        $this->db->query(
            "UPDATE sc_tmp.pnm_brng_dtl
                SET idurut = ?
              WHERE idurut = ?
                AND TRIM(inputby) = ?
                AND TRIM(docno) = ?",
            [$idA, $idB, $nama, $docno]
        );

        $this->db->query(
            "UPDATE sc_tmp.pnm_brng_dtl
                SET idurut = ?
              WHERE idurut = ?
                AND TRIM(inputby) = ?
                AND TRIM(docno) = ?",
            [$idB, $tempId, $nama, $docno]
        );

        if (! $hasViewOrder) {
            return;
        }

        /* Samakan idurut_view dengan urutan idurut yang baru. */
        $rows = $this->db->query(
            "SELECT idurut
               FROM sc_tmp.pnm_brng_dtl
              WHERE TRIM(inputby) = ?
                AND TRIM(docno) = ?
              ORDER BY idurut ASC",
            [$nama, $docno]
        )->getResultArray();

        $seq = 1;

        foreach ($rows as $row) {
            $this->db->query(
                "UPDATE sc_tmp.pnm_brng_dtl
                    SET idurut_view = ?
                  WHERE idurut = ?
                    AND TRIM(inputby) = ?
                    AND TRIM(docno) = ?",
                [$seq, (int) $row['idurut'], $nama, $docno]
            );

            $seq++;
        }
    }

    /**
     * Apakah sc_tmp.pnm_brng_dtl memiliki kolom idurut_view?
     * Pengecekan memakai helper read-only _pmkBrngHasColumn() agar query
     * information_schema tidak diduplikasi.
     */
    private function _pnmBrngHasIdurutView()
    {
        return $this->_pmkBrngHasColumn('sc_tmp.pnm_brng_dtl', 'idurut_view');
    }

    /**
     * Master gudang untuk dropdown grid detail (read-only).
     * Hanya memakai SELECT pada sc_mst.mlocation, tidak mengubah data.
     */
    public function list_location_pnm_brng()
    {
        $rows = $this->db->query(
            "SELECT TRIM(idlocation) AS idlocation,
                    TRIM(nmlocation) AS nmlocation,
                    TRIM(COALESCE(idbranchjob,'')) AS idbranchjob
               FROM sc_mst.mlocation
              ORDER BY nmlocation ASC"
        )->getResultArray();

        $branch = trim((string) $this->request->getPost('branch'));
        $items  = $rows;

        // Prioritaskan gudang milik cabang; bila tidak ada, tampilkan semua
        if ($branch !== '') {
            $filtered = array_values(array_filter($rows, function ($row) use ($branch) {
                return trim((string) $row['idbranchjob']) === $branch;
            }));

            if (count($filtered) > 0) {
                $items = $filtered;
            }
        }

        return $this->response->setJSON(array(
            'success' => true,
            'items'   => $items,
        ));
    }

    /**
     * Pencarian barang untuk dropdown ID Barang pada grid detail (read-only).
     * Mengembalikan idbarang, nmbarang, unit default, dan harga terakhir.
     */
    public function search_item_pnm_brng()
    {
        $term = strtoupper(trim((string) $this->request->getPost('term')));
        $page = (int) $this->request->getPost('page');

        if ($page < 1) {
            $page = 1;
        }

        $limit  = 30;
        $offset = ($page - 1) * $limit;

        $sql = "SELECT TRIM(idbarang) AS idbarang,
                       TRIM(nmbarang) AS nmbarang,
                       TRIM(COALESCE(unit,'')) AS unit,
                       COALESCE(lastprice,0) AS lastprice
                  FROM sc_mst.mbarang
                 WHERE COALESCE(chold,'NO') <> 'YES'";

        if ($term !== '') {
            $esc = $this->db->escapeLikeString($term);
            $sql .= " AND (UPPER(TRIM(idbarang)) LIKE '%$esc%' OR UPPER(TRIM(nmbarang)) LIKE '%$esc%')";
        }

        $sql .= " ORDER BY nmbarang ASC LIMIT " . ($limit + 1) . " OFFSET " . $offset;

        $rows = $this->db->query($sql)->getResultArray();
        $more = count($rows) > $limit;

        if ($more) {
            $rows = array_slice($rows, 0, $limit);
        }

        return $this->response->setJSON(array(
            'success' => true,
            'items'   => $rows,
            'more'    => $more,
        ));
    }

    /**
     * Auto-fill Nama Barang, Satuan, dan Harga pada grid detail (read-only).
     */
    public function get_item_pnm_brng()
    {
        $idbarang = trim((string) $this->request->getPost('idbarang'));

        if ($idbarang === '') {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'ID barang tidak boleh kosong',
            ));
        }

        $item = $this->db->query(
            "SELECT TRIM(idbarang) AS idbarang,
                    TRIM(nmbarang) AS nmbarang,
                    TRIM(COALESCE(unit,'')) AS unit,
                    COALESCE(lastprice,0) AS lastprice
               FROM sc_mst.mbarang
              WHERE TRIM(idbarang) = ?
              LIMIT 1",
            array($idbarang)
        )->getRowArray();

        if (!$item) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Barang tidak ditemukan pada master.',
            ));
        }

        $units = $this->db->query(
            "SELECT TRIM(idunit) AS idunit,
                    TRIM(COALESCE(cdefault,'')) AS cdefault,
                    COALESCE(conv_value,1) AS conv_value
               FROM sc_mst.mbarang_unit
              WHERE TRIM(idbarang) = ?
              ORDER BY TRIM(COALESCE(cdefault,'')) DESC, TRIM(idunit) ASC",
            array($idbarang)
        )->getResultArray();

        return $this->response->setJSON(array(
            'success' => true,
            'data'    => $item,
            'units'   => $units,
        ));
    }

    /**
     * Daftar Batch / Spec berdasarkan ID Barang (read-only).
     * Sumber: sc_mst.batch. Dipakai Select2 kolom Batch/Spec pada grid detail.
     */
    public function list_batch_pnm_brng()
    {
        $idbarang = trim((string) $this->request->getPost('idbarang'));
        $term     = strtoupper(trim((string) $this->request->getPost('term')));
        $page     = (int) $this->request->getPost('page');

        if ($page < 1) {
            $page = 1;
        }

        if ($idbarang === '') {
            return $this->response->setJSON(array(
                'success' => true,
                'items'   => array(),
                'more'    => false,
                'message' => 'Pilih barang terlebih dahulu',
            ));
        }

        $limit  = 30;
        $offset = ($page - 1) * $limit;

        $sql = "SELECT TRIM(batch) AS batch
                  FROM sc_mst.batch
                 WHERE TRIM(idbarang) = ?
                   AND COALESCE(TRIM(batch), '') <> ''";

        $binds = array($idbarang);

        if ($term !== '') {
            $sql .= " AND UPPER(TRIM(batch)) LIKE ?";
            $binds[] = '%' . $this->db->escapeLikeString($term) . '%';
        }

        $sql .= " GROUP BY TRIM(batch)
                  ORDER BY TRIM(batch) ASC
                  LIMIT " . ($limit + 1) . " OFFSET " . $offset;

        $rows = $this->db->query($sql, $binds)->getResultArray();
        $more = count($rows) > $limit;

        if ($more) {
            $rows = array_slice($rows, 0, $limit);
        }

        $items = array();

        foreach ($rows as $row) {
            $batch = trim((string) ($row['batch'] ?? ''));

            if ($batch === '') {
                continue;
            }

            $items[] = array(
                'id'    => $batch,
                'text'  => $batch,
                'batch' => $batch,
            );
        }

        return $this->response->setJSON(array(
            'success' => true,
            'items'   => $items,
            'more'    => $more,
        ));
    }

    /**
     * HARGA OTOMATIS baris Penerimaan Barang dari NILAI PERSEDIAAN.
     *
     * Sumber utama (patch_avgcost_01, read-only):
     *   sc_trx.fn_avgcost_stkblc(idbarang, batch, idunit, docdate)
     *   - moving average kumulatif s.d. TANGGAL DOKUMEN
     *   - kunci idbarang + batch + satuan (TANPA gudang)
     *   - transfer (TRFWHS/BINMOV/BRNTRF) tidak diperhitungkan
     * Fallback: sc_trx.stkblc_avgcost -> sc_mst.mbarang.lastprice.
     *
     * Dipakai grid detail inline (pnm_brng_add.js) saat memilih ID Barang,
     * Batch / Spec, atau Satuan. Harga tetap dapat diubah manual per baris.
     */
    public function get_avgcost_pnm_brng()
    {
        $idbarang = trim((string) $this->request->getPost('idbarang'));
        $batch    = trim((string) $this->request->getPost('batch'));
        $unit     = strtoupper(trim((string) $this->request->getPost('unit')));
        $docdate  = trim((string) $this->request->getPost('docdate'));

        if ($idbarang === '') {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Barang wajib dipilih',
                'avgcost' => 0,
            ));
        }

        /* q_avgcost_pmk() bersifat generik: rata-rata bergerak per
           barang + batch + satuan s.d. tanggal dokumen. Gudang tidak
           dipakai pada sumber utama (hanya pada fallback mekanisme lama). */
        $avgcost = (float) $this->m_persediaan->q_avgcost_pmk('', $idbarang, $batch, $unit, $docdate);

        return $this->response->setJSON(array(
            'success'  => true,
            'idbarang' => $idbarang,
            'batch'    => $batch,
            'unit'     => $unit,
            'docdate'  => $docdate,
            'avgcost'  => $avgcost,
        ));
    }

    // UNTUK TRX
    function showing_pnm_brng_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_persediaan->q_trx_pnm_brng_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_trx_pnm_brng_mst_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_persediaan
            ->q_trx_pnm_brng_mst_dtl(" and idurut='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function get_summary_pnm() {
        $docno = trim($this->request->getPost('docno'));

        // Query sum ke database
        $summary = $this->m_persediaan->q_tmp_pnm_brng_dtl_summary(" and docno='$docno'")->getRowArray();

        echo json_encode([
            'total_qty'   => number_format($summary['total_qty'], 2, '.', ','),
            'total_nilai' => number_format($summary['valsum'], 4, '.', ',')
        ]);
    }

    function final_pnm_barang(){
        $nama = trim($this->session->get('nama'));

        /* ====== GUARD PERIODE TUTUP (defensif: periode bisa ditutup saat input berjalan) ====== */
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat menyimpan final transaksi.'
            );
            return redirect()->to(base_url('persediaan/trans/pnm_barang'));
        }
        // ========================================================================================
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_persediaan->q_tmp_pnm_brng_mst($param);
        $tmpHeader = $header->getRowArray();
        $status = trim((string) ($tmpHeader['status'] ?? ''));
        $cek = $this->m_persediaan->q_tmp_pnm_brng_mst($paramdtl);
        $cek2 = $this->m_persediaan->q_tmp_pnm_brng_mst($paramdtl2);


        $builder = $this->db->table(' sc_tmp.pnm_brng_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.Q.A.6');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.Q.A.6',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/persediaan/trans/add_pnm_brg_mst'));
        } else {
            /* GUARD COA: cegah error dari trigger sc_tmp.tr_tmp_pnm_brng_mst()
               (COA persediaan master barang / COA biaya master cost center belum diisi) */
            $dtlCoa = $this->m_persediaan->q_cek_coa_pnm_brng($nama)->getResultArray();
            if (count($dtlCoa) > 0) {
                $listBarang = [];
                $listCc = [];
                foreach ($dtlCoa as $rowCoa) {
                    if (strtoupper(trim($rowCoa['jenis'])) === 'BARANG') {
                        $listBarang[] = trim($rowCoa['kode']);
                    } else {
                        $listCc[] = trim($rowCoa['kode']);
                    }
                }
                $pesan = 'Data belum dapat disimpan. ';
                if (count($listBarang) > 0) {
                    $pesan .= 'COA Persediaan belum diisi pada master barang: ' . implode(', ', $listBarang) . '. ';
                }
                $listCcKode = array_values(array_filter($listCc, function ($v) {
                    return trim((string) $v) !== '';
                }));
                if (count($listCcKode) > 0) {
                    $pesan .= 'COA Biaya belum diisi pada master cost center: ' . implode(', ', $listCcKode) . '. ';
                }
                if (count($listCcKode) < count($listCc)) {
                    $pesan .= 'Cost center belum dipilih pada header Pemakaian Barang. ';
                }
                $pesan .= 'Lengkapi COA pada master terlebih dahulu.';

                session()->setFlashdata('coa_error', $pesan);
                return redirect()->to(base_url('/persediaan/trans/add_pnm_brng_mst'));
            }


// Ambil dari request POST
            //$pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $keterangan = strtoupper(trim($this->request->getPost('keterangan')));
            $docrefPost = strtoupper(trim((string) $this->request->getPost('docref')));

            // docref header (referensi) disimpan bareng keterangan saat Simpan Final.
            // Prioritas nilai dari form; fallback ke docref header yang sudah tersimpan.
            $hdrDocref = $this->m_persediaan->q_tmp_pnm_brng_mst($param)->getRowArray();
            $docrefHdr = strtoupper(trim((string) ($hdrDocref['docref'] ?? '')));
            $docrefFinal = ($docrefPost !== '') ? $docrefPost : $docrefHdr;

            // Sinkronkan docref detail dari docref header supaya ref_docno
            // pada sc_trx.transaction_hd tidak NULL (not-null constraint).
            if ($docrefFinal !== '') {
                $this->db->table('sc_tmp.pnm_brng_dtl')
                    ->where('inputby', $nama)
                    ->where("coalesce(trim(docref), '') = ''")
                    ->set('docref', $docrefFinal)
                    ->update();
            }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                'description'        => $keterangan,
            ];
            if ($docrefFinal !== '') {
                $updateHeader['docref'] = $docrefFinal;
            }

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM FINALISASI) */
            $logDocno    = trim((string) ($tmpHeader['docno'] ?? ''));
            $logData     = null;
            $logIsUpdate = false;

            if ($logDocno !== '') {
                $logIsUpdate = $this->inventoryLogExists('sc_trx.pnm_brng_mst', $logDocno);

                list($logData, $logIsUpdate) = $this->inventoryLogFinalData(
                    'sc_tmp.pnm_brng_mst',
                    'sc_tmp.pnm_brng_dtl',
                    'sc_trx.pnm_brng_mst',
                    $logDocno,
                    $logIsUpdate ? 'FINALISASI ULANG (EDIT)' : 'FINALISASI BARU'
                );
            }


            $info = array(
                'status' => 'F',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama
            );
            $builder->where('inputby',$nama);
            try {
                $simpanFinal = $builder->update($info);
            } catch (\Throwable $ex) {
                /* Tampilkan pesan yang mudah dibaca, bukan halaman error database */
                $pesanDb = trim(explode("\n", $ex->getMessage())[0]);
                $pesanDb = preg_replace('/^pg_query\(\):\s*Query failed:\s*/i', '', $pesanDb);
                $pesanDb = preg_replace('/^ERROR:\s*/i', '', $pesanDb);
                session()->setFlashdata('coa_error', 'Data gagal disimpan. ' . $pesanDb);
                return redirect()->to(base_url('/persediaan/trans/add_pnm_brng_mst'));
            }
            if ($simpanFinal) {
                /* LOG AKTIVITAS : FINALISASI PENERIMAAN BARANG (I.Q.A.6) */
                if ($logData !== null) {
                    $this->inventoryLogWrite($logDocno, $logIsUpdate ? 'U' : 'I', 'I.Q.A.6', $logData);
                }


                $paramerror=" and userid='$nama' and modul='I.Q.A.6'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/persediaan/trans/pnm_barang'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.Q.A.6',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/persediaan/trans/pnm_barang'));
            }



        }

    }

    /**
     * Cek kelengkapan COA (AJAX) sebelum Simpan Final Data Pemakaian Barang.
     * Mengembalikan daftar barang tanpa COA persediaan dan cost center tanpa COA biaya.
     */
    function check_coa_pnm_brng(){
        $nama = trim($this->session->get('nama'));
        $rows = $this->m_persediaan->q_cek_coa_pnm_brng($nama)->getResultArray();

        $barang = array();
        $costcenter = array();
        foreach ($rows as $row) {
            if (strtoupper(trim($row['jenis'])) === 'BARANG') {
                $barang[] = array(
                    'kode' => trim($row['kode']),
                    'nama' => trim($row['nama']),
                );
            } else {
                $costcenter[] = array(
                    'kode' => trim($row['kode']),
                );
            }
        }

        return $this->response->setJSON(array(
            'status'     => (count($barang) === 0 && count($costcenter) === 0),
            'barang'     => $barang,
            'costcenter' => $costcenter,
        ));
    }


    function list_tmp_pnm_brng_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_persediaan->get_tmp_pnm_brng_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->idlocation;
            $row[] = $lm->batch;
            $row[] = $lm->unit;
// Menambahkan number_format: (variabel, jumlah desimal, pemisah desimal, pemisah ribuan)
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->val, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->valsum, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_persediaan->get_tmp_pnm_brng_dtl_view($docno),
            "recordsFiltered" => $this->m_persediaan->tmp_pnm_brng_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function updatepnmBrg()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_persediaan->q_trx_pnm_brng_mst($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('persediaan/trans/pnm_barang'));
        }

        /* ====== GUARD PERIODE CLOSING BERDASARKAN DOCDATE TRANSAKSI ====== */
        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();
        $docdateTrans   = trim((string) ($dtl['docdate'] ?? ''));

        if ($this->m_persediaan->isPeriodeClosed($docdateTrans, $closingPeriode)) {
            $closedLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            session()->setFlashdata('periode_error',
                'Tanggal transaksi ' . $docdateTrans
                . ($closedLabel !== '' ? ' berada pada periode ' . $closedLabel : '')
                . ' yang sudah TUTUP. Tidak dapat melakukan update.'
            );

            return redirect()->to(base_url('persediaan/trans/pnm_barang'));
        }

        if ($status === 'F' || $status === 'P') {

            $info = array(
                'status' => 'E',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama,
            );
            $builder = $this->db->table('sc_trx.pnm_brng_mst');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            /* LOG AKTIVITAS : BUKA PENERIMAAN BARANG UNTUK EDIT (I.Q.A.6) */
            $logData = $this->inventoryLogFilterHeaderRow(is_array($dtl) ? $dtl : array());
            $logData['docno']       = $docno;
            $logData['status_lama'] = $status;
            $logData['status_baru'] = 'E';
            $logData['mode']        = 'EDIT ULANG PENERIMAAN BARANG';

            $this->inventoryLogWrite($docno, 'E', 'I.Q.A.6', $logData);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('persediaan/trans/add_pnm_brng_mst'));
        } else {
            // Jika status bukan 'F', redirect ke halaman list
            return redirect()->to(base_url('persediaan/trans/pnm_barang'));
        }
    }
    function detail_pnm_brng_mst()
    {
        /* Penambahan Squence */
        $data['title'] = "Detail Penerimaan Barang";
        $dtlbranch = $this->m_global->q_branch()->getRowArray();
        $branch = $dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama = trim($this->session->get('nama'));

        $docno = trim((string) $this->request->getGet('docno'));

        if ($docno === '') {
            return redirect()->to(base_url('persediaan/trans/pnm_barang'));
        }

        $kodemenu = 'I.Q.A.6';
        $versirelease = 'I.Q.A.6/01';
        $releasedate = date('2025-04-12 00:00:00');
        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows'];
        $data['y'] = $x['res'];
        $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version'] = $versidb;
        $data['nama'] = $nama;
        /* END CODE UNTUK VERSI */

        $paramerror = " and userid='$nama' and modul='I.Q.A.6'";
        $dtlerror = $this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err = $this->m_trxerror->q_trxerror($paramerror)->getNumRows();

        if (isset($dtlerror['description'])) { $errordesc = trim($dtlerror['description']); } else { $errordesc = ''; }
        if (isset($dtlerror['nomorakhir1'])) { $nomorakhir1 = trim($dtlerror['nomorakhir1']); } else { $nomorakhir1 = ''; }
        if (isset($dtlerror['errorcode'])) { $errorcode = trim($dtlerror['errorcode']); } else { $errorcode = ''; }

        if ($count_err > 0 and $errordesc) {
            if ($dtlerror['errorcode'] == 0) {
                $data['message'] = "<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message'] = "<div class='alert alert-info'>$errordesc</div>";
            }
        } else {
            if ($errorcode == '0') {
                $data['message'] = "<div class='alert alert-info'>DATA SUKSES DIPROSES $nomorakhir1 </div>";
            } else {
                $data['message'] = "";
            }
        }

        /* docno dikirim dalam bentuk hex dari halaman list */
        $decoded_docno = (ctype_xdigit($docno) && strlen($docno) % 2 === 0)
            ? (string) hex2bin($docno)
            : $docno;

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);

        /* HEADER: sc_trx.pnm_brng_mst (+ nama cabang / cost center / pemohon / status / total) */
        $header = $this->m_persediaan->q_detail_pnm_brng_mst($decoded_docno)->getRowArray();

        if (!$header) {
            return redirect()->to(base_url('persediaan/trans/pnm_barang'))
                ->with('error', 'Transaksi Penerimaan Barang tidak ditemukan.');
        }

        /* DETAIL: sc_trx.pnm_brng_dtl (+ nama gudang) */
        $detail = $this->m_persediaan->q_detail_pnm_brng_dtl($decoded_docno)->getResultArray();

        $data['typeform'] = 'DETAIL';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $header;
        $data['dtldetail'] = $detail;

        /* ====== PERIODE TUTUP (sc_trx.closeperiod) : HAPUS DILARANG ======
         * Tombol "Hapus Transaksi" pada halaman detail hanya aktif bila
         * docdate transaksi BELUM masuk periode yang ditutup. */
        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();
        $closingLabel   = '';

        if (!empty($closingPeriode)) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }
        }

        $data['isTransLocked'] = (!empty($closingPeriode)
            && $this->m_persediaan->isPeriodeClosed(trim((string) ($header['docdate'] ?? '')), $closingPeriode))
            ? 1 : 0;

        $data['closingLabel'] = $closingLabel;

        return $this->template->render('persediaan/pnm_brng/v_detail_pnm_brng', $data);
    }

    public function getBranch_pnm_brng()
    {
        $idbranch = trim($this->request->getGet('idbranch'));

        $row = $this->db->table('sc_mst.branchjob')
            ->select('nmbranch')
            ->where('idbranch', $idbranch)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cabang tidak ditemukan'
            ]);
        }

        // mapping nmbranch → kode suffix
        $map = [
            'PT JATIM TAMAN STEEL MFG' => 'PT',
            'PLANT I'                 => 'PA',
            'PLANT II'                => 'PB',
        ];

        $kodeSuffix = $map[trim($row['nmbranch'])] ?? '';

        if ($kodeSuffix === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mapping cabang belum diset'
            ]);
        }
        $konfigurasiUmum = $this->db
            ->table('sc_mst.konfigurasi_umum')
            ->get()
            ->getResultArray(); // Ini mengembalikan array of objects/arrays


        // Karena hanya 1 row, ambil index ke-0
        $prefix = trim($konfigurasiUmum[0]['pnmbarang']) ?? '';
        $currcode = $konfigurasiUmum[0]['currcode'] ?? '';
        $idtax = $konfigurasiUmum[0]['idtax'] ?? '';


        $logindate = $this->session->get('logindate'); // dd-mm-yyyy
        $infix = date('ym', strtotime($logindate));

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix,
            'logindate'     => $logindate,
            'prefix'        => $prefix,
            'konfigurasi_umum' => $konfigurasiUmum,
            'currcode'      => $currcode,
            'idtax'         => $idtax,
        ]);
    }

    public function getNextSuffix_pnm_brng()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.pnm_brng_mst')
            ->select('docno')
            ->like('docno', $like, 'after')
            ->orderBy('docno', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($row) {
            $parts = explode('/', $row['docno']);
            $last  = substr($parts[2], 2); // ambil angka setelah PT/PA/PB
            $next  = str_pad(((int)$last) + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $next = '0001';
        }

        return $this->response->setJSON([
            'success' => true,
            'suffix'  => $kodeSuffix . $next
        ]);
    }

    /**
     * HAPUS data Penerimaan Barang (I.Q.A.6) — DUA MODE:
     *
     *  1. MODE DETAIL DRAFT (parameter `ids` = array idurut)
     *     -> hapus baris sc_tmp.pnm_brng_dtl (dipakai halaman Entry/Edit).
     *
     *  2. MODE TRANSAKSI (parameter `docno` plain/hex atau `id` hex)
     *     -> hapus dokumen sc_trx.pnm_brng_mst + sc_trx.pnm_brng_dtl
     *        beserta sisa draft di sc_tmp.
     *        Dipakai tombol "Hapus Transaksi" pada halaman DETAIL
     *        (persediaan/trans/detail_pnm_brng_mst).
     *
     * Catatan stok & jurnal: DELETE pada sc_trx.pnm_brng_dtl diproses oleh
     * trigger sc_trx.fn_pnm_brng_dtl_to_transaction yang menghapus baris
     * sc_trx.transaction_dt (uniqueid = MD5(docno|iduniq), doctype 'PNMBRG'),
     * sehingga stok & jurnal otomatis dibalik. Controller TIDAK boleh
     * menambah/menghapus stok atau jurnal secara manual.
     */
    public function delete_pnm_brng()
    {
        $ids = $this->request->getPost('ids');

        /* ---------- MODE TRANSAKSI (halaman DETAIL) ---------- */
        $raw = trim((string) ($this->request->getPost('docno') ?? ''));

        if ($raw === '') {
            $raw = trim((string) $this->request->getPost('id'));
        }

        if ((!$ids || !is_array($ids)) && $raw !== '') {
            return $this->deleteTrxPnmBrng($raw);
        }

        if (!$ids || !is_array($ids)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data tidak valid'
            ]);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('sc_tmp.pnm_brng_dtl');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS DETAIL) */
        $deletedRows = $this->inventoryLogRowsByIds('sc_tmp.pnm_brng_dtl', 'idurut', $ids);

        try {

            $db->transBegin(); // START TRANSACTION

            $builder->whereIn('idurut', $ids)->delete();

            // Cek apakah semua benar-benar terhapus
            if ($db->affectedRows() !== count($ids)) {
                throw new \Exception('Sebagian data gagal dihapus');
            }

            if ($db->transStatus() === false) {
                throw new \Exception('Transaksi gagal');
            }

            $db->transCommit(); // COMMIT jika sukses semua

            /* LOG AKTIVITAS : HAPUS DETAIL DRAFT PENERIMAAN BARANG (I.Q.A.6) */
            $docnoLog = '';
            foreach ($deletedRows as $dr) {
                if (trim((string) ($dr['docno'] ?? '')) !== '') {
                    $docnoLog = trim((string) $dr['docno']);
                    break;
                }
            }

            $this->inventoryLogWrite($docnoLog, 'D', 'I.Q.A.6', array(
                'docno'        => $docnoLog,
                'ids'          => array_values($ids),
                'jumlah'       => count($deletedRows),
                'deleted_data' => $deletedRows,
                'mode'         => 'HAPUS DETAIL DRAFT PENERIMAAN BARANG',
            ));

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Semua data berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback(); // ROLLBACK jika ada error

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ]);
        }
    }


    /**
     * HAPUS SATU TRANSAKSI Penerimaan Barang (sc_trx.pnm_brng_mst/dtl).
     * Dipanggil dari delete_pnm_brng() mode transaksi (halaman detail).
     *
     * @param string $raw docno asli atau hex
     */
    private function deleteTrxPnmBrng($raw)
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'message'  => 'Session user tidak ditemukan, silakan login ulang.',
                'messages' => 'Session user tidak ditemukan, silakan login ulang.',
            ]);
        }

        /* docno bisa dikirim plain atau hex (id parameter dari halaman list) */
        $raw   = trim(urldecode($raw), " \t\n\r\0\x0B\"'");
        $docno = $raw;

        if ($raw !== '' && strpos($raw, '/') === false && ctype_xdigit($raw) && (strlen($raw) % 2 === 0)) {
            $decoded = @hex2bin($raw);

            if ($decoded !== false && trim($decoded) !== '') {
                $docno = trim($decoded);
            }
        }

        if ($docno === '') {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'message'  => 'Doc No Penerimaan Barang tidak ditemukan.',
                'messages' => 'Doc No Penerimaan Barang tidak ditemukan.',
            ]);
        }

        $db = \Config\Database::connect();

        $header = $db->query(
            "SELECT TRIM(docno) AS docno, TRIM(COALESCE(status, '')) AS status, docdate
               FROM sc_trx.pnm_brng_mst
              WHERE BTRIM(docno) = ?",
            [$docno]
        )->getRowArray();

        if (!$header) {
            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'message'  => 'Transaksi ' . $docno . ' tidak ditemukan pada sc_trx.pnm_brng_mst.',
                'messages' => 'Transaksi ' . $docno . ' tidak ditemukan pada sc_trx.pnm_brng_mst.',
            ]);
        }

        $status = trim((string) $header['status']);

        if ($status !== 'F') {
            $pesan = 'Hanya transaksi berstatus FINAL (F) yang dapat dihapus. Status dokumen saat ini: '
                . ($status === '' ? '-' : $status) . '.';

            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'message'  => $pesan,
                'messages' => $pesan,
            ]);
        }

        /* ==================================================================
           GUARD PERIODE TUTUP (anti bypass) — sama seperti modul PMK.
           Bila docdate transaksi sudah masuk periode yang ditutup
           (sc_trx.closeperiod.flagproses = 'TUTUP') maka HAPUS ditolak.
           ================================================================== */
        $closingPeriode = $this->m_persediaan->q_periode_closing_last()->getRowArray();

        if (!empty($closingPeriode)
            && $this->m_persediaan->isPeriodeClosed(trim((string) ($header['docdate'] ?? '')), $closingPeriode)
        ) {
            $closingLabel = trim((string) ($closingPeriode['periode'] ?? ''));

            if ($closingLabel === '') {
                $closingLabel = trim((string) ($closingPeriode['tanggal_akhir'] ?? ''));
            }

            $pesan = 'Transaksi ' . $docno . ' tidak dapat dihapus, periode '
                . $closingLabel . ' sudah ditutup.';

            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'message'  => $pesan,
                'messages' => $pesan,
            ]);
        }

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS PERMANEN) */
        $logHeader = $this->inventoryLogHeader('sc_trx.pnm_brng_mst', $docno);
        $logItems  = $this->inventoryLogItems('sc_trx.pnm_brng_dtl', $docno);


        $db->transBegin();

        try {

            /* 1. DETAIL -> trigger membalik stok & jurnal otomatis */
            $db->query("DELETE FROM sc_trx.pnm_brng_dtl WHERE BTRIM(docno) = ?", [$docno]);

            if ($db->transStatus() === false) {
                throw new \Exception('Gagal menghapus detail transaksi.');
            }

            /* 2. HEADER */
            $db->query("DELETE FROM sc_trx.pnm_brng_mst WHERE BTRIM(docno) = ?", [$docno]);

            /* 3. Sisa draft revisi di sc_tmp (bila ada) */
            $db->query(
                "DELETE FROM sc_tmp.pnm_brng_dtl
                  WHERE BTRIM(docno) = ?
                     OR BTRIM(COALESCE(docnotmp, '')) = ?",
                [$docno, $docno]
            );
            $db->query(
                "DELETE FROM sc_tmp.pnm_brng_mst
                  WHERE BTRIM(docno) = ?
                     OR BTRIM(COALESCE(docnotmp, '')) = ?",
                [$docno, $docno]
            );

            if ($db->transStatus() === false) {
                throw new \Exception('Transaksi gagal diproses.');
            }

            $db->transCommit();

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message('error', 'deleteTrxPnmBrng: ' . $e->getMessage());

            return $this->response->setJSON([
                'status'   => false,
                'success'  => false,
                'message'  => 'Gagal menghapus transaksi ' . $docno . ': ' . $e->getMessage(),
                'messages' => 'Gagal menghapus transaksi ' . $docno . ': ' . $e->getMessage(),
            ]);
        }

        /* LOG AKTIVITAS : HAPUS PERMANEN PENERIMAAN BARANG (I.Q.A.6) */
        $logData = $logHeader;
        $logData['docno']        = $docno;
        $logData['jumlah_item']  = count($logItems);
        $logData['items']        = $logItems;
        $logData['deleted_data'] = $logItems;
        $logData['status_lama']  = trim((string) ($header['status'] ?? ''));
        $logData['mode']         = 'HAPUS PERMANEN PENERIMAAN BARANG';

        $this->inventoryLogWrite($docno, 'D', 'I.Q.A.6', $logData);

        return $this->response->setJSON([
            'status'   => true,
            'success'  => true,
            'docno'    => $docno,
            'message'  => 'Transaksi ' . $docno . ' berhasil dihapus. Stok dan jurnal terkait telah dibalik.',
            'messages' => 'Transaksi ' . $docno . ' berhasil dihapus. Stok dan jurnal terkait telah dibalik.',
        ]);
    }


    function clear_pnm_brng()
    {
        $url = base_url('persediaan/trans/pnm_barang');
        $nama = trim($this->session->get('nama'));

        if ($nama === '') {
            return redirect()->to($url)
                ->with('error', 'Clear gagal: session nama kosong.');
        }

        $param = " AND COALESCE(TRIM(inputby), '') = "
            . $this->db->escape($nama);

        $dtl = $this->m_persediaan->q_tmp_pnm_brng_mst($param);

        if (!$dtl) {
            return redirect()->to($url)
                ->with('error', 'Clear gagal: query header tidak menghasilkan data.');
        }

        $header = $dtl->getRowArray();

        if (empty($header)) {
            return redirect()->to($url)
                ->with('error', 'Clear gagal: header PNM Barang tidak ditemukan untuk user ' . $nama . '.');
        }

        $status = trim($header['status'] ?? '');
        $docno  = trim($header['docno'] ?? '');

        $builder = $this->db->table('sc_tmp.pnm_brng_mst');
        $builderDtl = $this->db->table('sc_tmp.pnm_brng_dtl');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM CLEAR) */
        $logHeader = $this->inventoryLogFilterHeaderRow($header);
        $logItems  = $this->inventoryLogItems('sc_tmp.pnm_brng_dtl', $docno);

        if ($status === 'I') {
            $this->db->transBegin();

            try {
                $builderDtl
                    ->where('inputby', $nama)
                    ->delete();

                $error = $this->db->error();

                if (!empty($error['code'])) {
                    throw new \RuntimeException(
                        'Gagal menghapus detail: ' . $error['message']
                    );
                }

                $jumlah = $this->db->affectedRows();

                if ($this->db->transStatus() === false) {
                    throw new \RuntimeException(
                        'Transaksi penghapusan detail gagal.'
                    );
                }

                $this->db->transCommit();

                /* LOG AKTIVITAS : HAPUS DETAIL DRAFT PENERIMAAN BARANG (I.Q.A.6) */
                $logData = $logHeader;
                $logData['docno']        = $docno;
                $logData['status_lama']  = $status;
                $logData['jumlah_item']  = count($logItems);
                $logData['items']        = $logItems;
                $logData['deleted_data'] = $logItems;
                $logData['mode']         = 'HAPUS DETAIL DRAFT PENERIMAAN BARANG';

                $this->inventoryLogWrite($docno, 'D', 'I.Q.A.6', $logData);

                return redirect()->to($url)->with(
                    'success',
                    "Clear berhasil. Detail terhapus: {$jumlah}. Header tetap dipertahankan."
                );

            } catch (\Throwable $e) {
                $this->db->transRollback();

                log_message('error', 'clear_pnm_brng: ' . $e->getMessage());

                return redirect()->to($url)->with(
                    'error',
                    'Clear gagal menghapus detail: ' . $e->getMessage()
                );
            }
        }

        if ($status === 'E') {
            $builder
                ->where('inputby', $nama)
                ->where('docno', $docno)
                ->update(['status' => 'C']);

            $error = $this->db->error();

            if (!empty($error['code'])) {
                log_message('error', 'clear_pnm_brng update: ' . $error['message']);

                return redirect()->to($url)->with(
                    'error',
                    'Gagal mengubah status menjadi C: ' . $error['message']
                );
            }

            if ($this->db->affectedRows() < 1) {
                return redirect()->to($url)->with(
                    'error',
                    "Clear gagal: header {$docno} tidak berubah. Periksa status dan trigger."
                );
            }

            /* LOG AKTIVITAS : BATAL DRAFT PENERIMAAN BARANG (I.Q.A.6) */
            $logData = $logHeader;
            $logData['docno']       = $docno;
            $logData['status_lama'] = $status;
            $logData['status_baru'] = 'C';
            $logData['jumlah_item'] = count($logItems);
            $logData['mode']        = 'BATAL DRAFT PENERIMAAN BARANG';

            $this->inventoryLogWrite($docno, 'C', 'I.Q.A.6', $logData);

            return redirect()->to($url)
                ->with('success', "Clear berhasil. Dokumen {$docno} dibatalkan.");
        }

        return redirect()->to($url)->with(
            'error',
            "Clear gagal: status '{$status}' tidak didukung."
        );
    }

    /* =========================================================
     * IMPORT PEMAKAIAN BARANG (I.Q.A.5)
     *
     * Alur kerja (mengikuti pola Import Jurnal Umum Perkiraan):
     *   1. Unggah file  -> validasi baris -> masuk staging import.
     *   2. Kroscek      -> duplikat nomor dokumen, periode tutup,
     *                      kelengkapan master, dan ketersediaan stok.
     *   3. Simpan final -> menulis draft pemakaian barang (status E),
     *                      lalu status diubah menjadi F sehingga trigger
     *                      memposting dokumen ke transaksi pemakaian
     *                      barang dan membentuk transaksi persediaan.
     *                      Setelah sukses, staging import dibersihkan.
     * ========================================================= */

    /** Halaman import Pemakaian Barang (unggah, kroscek, simpan final). */
    public function import_pemakaian_brg()
    {
        $data['title'] = 'Import Pemakaian Barang';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu     = 'I.Q.A.5';
        $versirelease = 'I.Q.A.5/01';
        $releasedate  = date('2025-04-12 00:00:00');

        $versidb          = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x                = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x']        = $x['rows'];
        $data['y']        = $x['res'];
        $data['t']        = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version']  = $versidb;
        $data['nama']     = $nama;

        $role              = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $staging    = $this->pmkImportLoadStaging($nama);
        $crosscheck = $this->pmkImportCrosscheck($staging['headers'], $staging['details']);

        $message = '';
        $success = $this->session->getFlashdata('success');
        $error   = $this->session->getFlashdata('error');
        if (!empty($success)) $message .= "<div class='alert alert-success'>" . $success . "</div>";
        if (!empty($error))   $message .= "<div class='alert alert-danger'>" . $error . "</div>";

        $flashErrors  = $this->session->getFlashdata('pmk_import_errors');
        $flashSkipped = $this->session->getFlashdata('pmk_import_skipped');

        $data['message']      = $message;
        $data['docs']         = $crosscheck['docs'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors)
            ? $flashErrors
            : $crosscheck['errors'];
        $data['importSkipped'] = is_array($flashSkipped) ? $flashSkipped : [];
        $data['canSave']      = ($crosscheck['ok'] && !empty($crosscheck['docs']));

        $totalQty    = 0;
        $totalNilai  = 0;
        $totalDetail = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalQty    += (float) ($doc['total_qty'] ?? 0);
            $totalNilai  += (float) ($doc['total_nilai'] ?? 0);
            $totalDetail += count($doc['details'] ?? []);
        }
        $data['totalQty']    = $totalQty;
        $data['totalNilai']  = $totalNilai;
        $data['totalDetail'] = $totalDetail;

        return $this->template->render('persediaan/pmk_brng/v_import_pmk_brng', $data);
    }

    /**
     * Unduh template import Pemakaian Barang.
     * File template statis diambil dari
     * assets/files/template_import_jaccounting/inq_pemakaian_brg_lengkap.xlsx
     * dan diunduh dengan nama file yang sama seperti template aslinya.
     */
    public function templateImportPemakaianBrg()
    {
        $fileName = 'inq_pemakaian_brg_lengkap.xlsx';
        $path     = FCPATH . 'assets/files/template_import_jaccounting/' . $fileName;

        if (!is_file($path)) {
            log_message('error', 'Template import Pemakaian Barang tidak ditemukan: {path}', ['path' => $path]);

            return redirect()->to(base_url('persediaan/trans/import_pemakaian_brg'))
                ->with('error', 'File template import tidak ditemukan pada server. Hubungi administrator.');
        }

        return $this->response->download($path, null, true)->setFileName($fileName);
    }

    /**
     * Unggah file import: baca file, validasi baris, lalu tulis ke staging
     * import (header + detail). Belum menyentuh transaksi pemakaian barang.
     */
    public function prosesImportPemakaianBrg()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('persediaan/trans/import_pemakaian_brg');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $file = $this->request->getFile('file_import');
        if (!$file || !$file->isValid()) {
            return redirect()->to($redirect)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return redirect()->to($redirect)->with('error', 'Format file harus XLSX, XLS, atau CSV.');
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_pmk_brng/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama);
        $newName  = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportPemakaianBrg gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->pmkImportReadRows($path);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportPemakaianBrg gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }
        @unlink($path);

        $parsed = $this->pmkImportParseRows($rows);

        // Error fatal (format/kolom/NO.BUKTI kosong) membatalkan seluruh upload.
        if (!empty($parsed['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid. Perbaiki file lalu unggah ulang.')
                ->with('pmk_import_errors', $parsed['errors']);
        }

        $skipped = is_array($parsed['skipped'] ?? null) ? $parsed['skipped'] : [];

        // Seluruh dokumen tidak lolos validasi: tidak ada yang bisa diimpor.
        if (empty($parsed['docs'])) {
            return redirect()->to($redirect)
                ->with('error', 'Tidak ada dokumen valid pada file. Seluruh ' . count($skipped) . ' dokumen dilewati, lihat panel "Dokumen Dilewati" untuk alasannya.')
                ->with('pmk_import_skipped', $skipped);
        }

        $docs   = array_values($parsed['docs']);
        $docnos = [];
        foreach ($docs as $doc) {
            $docnos[] = $doc['docno'];
        }

        $db   = $this->db;
        $now  = date('Y-m-d H:i:s');
        $lama = array_keys($this->pmkImportSessionDocnos());

        $db->transBegin();

        try {
            // Bersihkan staging hasil upload sebelumnya milik user ini.
            $this->pmkImportDeleteStaging(array_merge($lama, $docnos));
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportPemakaianBrg gagal membersihkan staging: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Staging lama gagal dibersihkan: ' . $e->getMessage());
        }

        try {
            $this->pmkImportWriteStaging($docs, $nama, $now);

            // Verifikasi header staging benar-benar terbentuk untuk setiap
            // dokumen (dibuat oleh trigger sinkronisasi detail -> header).
            // Tanpa header, kroscek header/detail tidak akan menampilkan apa pun.
            $in = implode(',', array_fill(0, count($docnos), '?'));
            $rowHeader = $db->query(
                "SELECT COUNT(DISTINCT BTRIM(docno)) AS jml
                   FROM sc_im.pmk_brng_mst_imp
                  WHERE BTRIM(docno) IN ($in)",
                $docnos
            )->getRowArray();

            $jmlHeader = (int) ($rowHeader['jml'] ?? 0);
            if ($jmlHeader !== count($docnos)) {
                throw new \RuntimeException(
                    'Header staging hanya terbentuk untuk ' . $jmlHeader . ' dari ' . count($docnos) . ' dokumen.'
                );
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportPemakaianBrg gagal menulis staging: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $e->getMessage());
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan.');
        }

        $db->transCommit();
        $this->pmkImportSetSessionDocnos($docnos);

        $pesan = 'Upload berhasil: ' . count($docnos) . ' dokumen masuk staging. Periksa hasil kroscek sebelum simpan final.';
        if (!empty($skipped)) {
            $pesan .= ' ' . count($skipped) . ' dokumen dilewati karena data belum valid (lihat panel "Dokumen Dilewati").';
        }

        return redirect()->to($redirect)
            ->with('success', $pesan)
            ->with('pmk_import_skipped', $skipped);
    }

    /** Tulis dokumen hasil parsing ke staging import (dipanggil dalam transaksi). */
    private function pmkImportWriteStaging(array $docs, string $nama, string $now): void
    {
        $db = $this->db;

        $detailRows = [];
        foreach ($docs as $doc) {
            $line = 0;
            foreach ($doc['details'] as $dtl) {
                $line++;
                $detailRows[] = [
                    'docno'             => $doc['docno'],
                    'doctype'           => 'PMKBRG',
                    'docref'            => '',
                    'idurut_view'       => $line,
                    'idbarang'          => $dtl['idbarang'],
                    'nmbarang'          => $dtl['nmbarang'],
                    'unit'              => $dtl['unit'],
                    'qtystock'          => 0,
                    'qty'               => $dtl['qty'],
                    'description'       => $dtl['description'],
                    'status'            => 'E',
                    'val'               => $dtl['val'],
                    'valsum'            => $dtl['valsum'],
                    'inputby'           => $nama,
                    'inputdate'         => $now,
                    'iduniq'            => hash('sha256', 'PMKIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
                    'idcostcenter'      => $dtl['idcostcenter'],
                    'nmcostcenter'      => $dtl['nmcostcenter'],
                    'batch'             => $dtl['batch'],
                    'idlocation'        => $dtl['idlocation'],
                    'conversion_factor' => 1,
                    'qty_base'          => $dtl['qty'],
                ];
            }
        }

        // Baris detail ditulis lebih dulu; header disinkronkan otomatis
        // (jumlah baris per dokumen) oleh trigger pada tabel detail.
        foreach (array_chunk($detailRows, 200) as $chunk) {
            $db->table('sc_im.pmk_brng_dtl_imp')->insertBatch($chunk);
        }

        // Metadata header: tanggal, cabang/job, bagian, keterangan, dsb.
        foreach ($docs as $doc) {
            $db->query(
                "UPDATE sc_im.pmk_brng_mst_imp
                    SET docdate         = ?,
                        docref          = ?,
                        cabang          = ?,
                        pemohon         = ?,
                        idlocation_from = ?,
                        description     = ?,
                        idcostcenter    = ?,
                        nmcostcenter    = ?,
                        inputby         = ?,
                        inputdate       = ?
                  WHERE BTRIM(docno) = ?",
                [
                    $doc['docdate'],
                    '',
                    $doc['cabang'],
                    strtoupper($nama),
                    $doc['idlocation_from'],
                    $doc['keterangan'],
                    $doc['idcostcenter'],
                    $doc['nmcostcenter'],
                    $nama,
                    $now,
                    $doc['docno'],
                ]
            );
        }
    }

    /**
     * Simpan final: kroscek ulang staging, tulis draft pemakaian barang,
     * posting melalui perubahan status E -> F (trigger database), verifikasi
     * hasil transaksi, lalu bersihkan staging import.
     */
    public function simpanFinalImportPemakaianBrg()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('persediaan/trans/import_pemakaian_brg');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $staging = $this->pmkImportLoadStaging($nama);
        if (empty($staging['headers'])) {
            return redirect()->to($redirect)
                ->with('error', 'Tidak ada data import yang siap disimpan. Silakan unggah file terlebih dahulu.');
        }

        $crosscheck = $this->pmkImportCrosscheck($staging['headers'], $staging['details']);
        if (!$crosscheck['ok']) {
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada temuan pada hasil kroscek.')
                ->with('pmk_import_errors', $crosscheck['errors']);
        }

        $docs   = $crosscheck['docs'];
        $docnos = [];
        foreach ($docs as $doc) {
            $docnos[] = $doc['docno'];
        }

        $db  = $this->db;
        $now = date('Y-m-d H:i:s');
        $db->transBegin();

        try {
            // 1. Pastikan nomor dokumen belum dipakai transaksi final.
            $duplikat = $this->pmkImportExistingDocnos($docnos);
            if (!empty($duplikat)) {
                throw new \RuntimeException('Nomor dokumen berikut sudah ada pada transaksi pemakaian barang: ' . implode(', ', $duplikat) . '.');
            }

            // 2. Pastikan tidak ada draft input manual dengan nomor yang sama.
            $draft = $db->query(
                "SELECT BTRIM(docno) AS docno FROM sc_tmp.pmk_brng_mst
                  WHERE BTRIM(docno) IN (" . implode(',', array_fill(0, count($docnos), '?')) . ")",
                $docnos
            )->getResultArray();
            if (!empty($draft)) {
                $list = array_map(static fn($r) => trim((string) $r['docno']), $draft);
                throw new \RuntimeException('Nomor dokumen berikut masih ada pada draft input: ' . implode(', ', $list) . '. Selesaikan atau batalkan draft tersebut.');
            }

            // 3. Tulis draft pemakaian barang (status E) hasil kroscek.
            foreach ($docs as $doc) {
                $this->pmkImportInsertDraft($doc, $nama, $now);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Draft pemakaian barang gagal disimpan.');
            }

            // 4. Status E -> F memicu trigger pemakaian barang: dokumen disalin
            //    ke transaksi pemakaian barang, stok diposting, transaksi
            //    persediaan (detail + header) dibentuk, lalu draft dibersihkan.
            foreach ($docs as $doc) {
                $db->table('sc_tmp.pmk_brng_mst')
                    ->where('docno', $doc['docno'])
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update([
                        'status'     => 'F',
                        'updateby'   => $nama,
                        'updatedate' => $now,
                    ]);

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Penyimpanan final dokumen ' . $doc['docno'] . ' gagal pada database.');
                }

                $this->pmkImportVerifyPosted($doc);
            }

            // 5. Bersihkan staging import setelah seluruh dokumen sukses.
            $this->pmkImportDeleteStaging($docnos);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalImportPemakaianBrg gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Simpan final gagal: ' . $e->getMessage());
        }

        $this->pmkImportSetSessionDocnos([]);

        /* LOG AKTIVITAS : IMPORT FINAL PEMAKAIAN BARANG (I.Q.A.5) */
        foreach ($docs as $doc) {
            $this->inventoryLogWrite(
                trim((string) ($doc['docno'] ?? '')),
                'I',
                'I.Q.A.5',
                $this->inventoryLogImportData($doc, 'PEMAKAIAN BARANG', 'IMPORT FINAL PEMAKAIAN BARANG')
            );
        }

        return redirect()->to($redirect)->with(
            'success',
            'Simpan final berhasil: ' . count($docnos)
                . ' dokumen pemakaian barang telah diposting dan data staging dibersihkan.'
        );
    }

    /** Tulis satu dokumen staging menjadi draft pemakaian barang (status E). */
    private function pmkImportInsertDraft(array $doc, string $nama, string $now): void
    {
        $db = $this->db;

        $db->table('sc_tmp.pmk_brng_mst')->insert([
            'docno'           => $doc['docno'],
            'doctype'         => 'PMKBRG',
            'docdate'         => $doc['docdate'],
            'docref'          => '',
            'cabang'          => $doc['cabang'],
            'pemohon'         => strtoupper($nama),
            'idlocation_from' => $doc['idlocation_from'],
            'status'          => 'E',
            'description'     => $doc['keterangan'],
            'inputby'         => $nama,
            'inputdate'       => $now,
            'idcostcenter'    => $doc['idcostcenter'],
            'nmcostcenter'    => $doc['nmcostcenter'],
        ]);

        $line = 0;
        foreach ($doc['details'] as $dtl) {
            $line++;
            $db->table('sc_tmp.pmk_brng_dtl')->insert([
                'docno'             => $doc['docno'],
                'doctype'           => 'PMKBRG',
                'docref'            => '',
                'idurut_view'       => $line,
                'idbarang'          => $dtl['idbarang'],
                'nmbarang'          => $dtl['nmbarang'],
                'unit'              => $dtl['unit'],
                'batch'             => $dtl['batch'],
                'idlocation'        => $dtl['idlocation'],
                'idcostcenter'      => $dtl['idcostcenter'],
                'nmcostcenter'      => $dtl['nmcostcenter'],
                'qtystock'          => $dtl['qtystock'],
                'qty'               => $dtl['qty'],
                'qty_base'          => $dtl['qty'],
                'val'               => $dtl['val'],
                'valsum'            => $dtl['valsum'],
                'description'       => $dtl['description'],
                'status'            => 'E',
                'conversion_factor' => 1,
                'inputby'           => $nama,
                'inputdate'         => $now,
                'iduniq'            => hash('sha256', 'PMKIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
            ]);
        }
    }

    /** Verifikasi hasil posting satu dokumen (header, detail, transaksi persediaan). */
    private function pmkImportVerifyPosted(array $doc): void
    {
        $db = $this->db;

        $header = $db->query(
            "SELECT BTRIM(docno) AS docno FROM sc_trx.pmk_brng_mst WHERE BTRIM(docno) = ? LIMIT 1",
            [$doc['docno']]
        )->getRowArray();

        if (empty($header)) {
            throw new \RuntimeException('Dokumen ' . $doc['docno'] . ' tidak terbentuk pada transaksi pemakaian barang.');
        }

        $jumlahDetail = count($doc['details']);

        $rowSimpan = $db->query(
            "SELECT COUNT(*) AS jml FROM sc_trx.pmk_brng_dtl WHERE BTRIM(docno) = ?",
            [$doc['docno']]
        )->getRowArray();
        if ((int) ($rowSimpan['jml'] ?? 0) !== $jumlahDetail) {
            throw new \RuntimeException('Jumlah baris dokumen ' . $doc['docno'] . ' pada transaksi tidak sesuai (seharusnya ' . $jumlahDetail . ' baris).');
        }

        $rowTrx = $db->query(
            "SELECT COUNT(*) AS jml FROM sc_trx.transaction_dt WHERE BTRIM(docno) = ?",
            [$doc['docno']]
        )->getRowArray();
        if ((int) ($rowTrx['jml'] ?? 0) !== $jumlahDetail) {
            throw new \RuntimeException('Transaksi persediaan dokumen ' . $doc['docno'] . ' tidak terbentuk lengkap (seharusnya ' . $jumlahDetail . ' baris).');
        }

        $rowHd = $db->query(
            "SELECT COUNT(*) AS jml FROM sc_trx.transaction_hd WHERE BTRIM(docno) = ?",
            [$doc['docno']]
        )->getRowArray();
        if ((int) ($rowHd['jml'] ?? 0) < 1) {
            throw new \RuntimeException('Header transaksi persediaan dokumen ' . $doc['docno'] . ' tidak terbentuk.');
        }
    }

    /** Batalkan import: hapus seluruh staging hasil unggahan user ini. */
    public function cancelImportPemakaianBrg()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('persediaan/trans/import_pemakaian_brg');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $docnos = array_keys($this->pmkImportSessionDocnos());

        try {
            $this->pmkImportDeleteStaging($docnos);
        } catch (\Throwable $e) {
            log_message('error', 'cancelImportPemakaianBrg gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Gagal membersihkan staging: ' . $e->getMessage());
        }

        $this->pmkImportSetSessionDocnos([]);

        return redirect()->to($redirect)->with('success', 'Data import dibatalkan dan staging dibersihkan.');
    }

    /* ============ HELPER STAGING IMPORT PEMAKAIAN BARANG ============ */

    /** Daftar nomor dokumen hasil unggahan terakhir (disimpan di session). */
    private function pmkImportSessionDocnos(): array
    {
        $list = $this->session->get('pmk_import_docnos');
        if (!is_array($list)) {
            return [];
        }

        $out = [];
        foreach ($list as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $out[$docno] = true;
            }
        }

        return $out;
    }

    /** Simpan daftar nomor dokumen hasil unggahan ke session. */
    private function pmkImportSetSessionDocnos(array $docnos): void
    {
        $clean = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $clean[$docno] = $docno;
            }
        }

        $this->session->set('pmk_import_docnos', array_values($clean));
    }

    /**
     * Hapus staging import untuk nomor dokumen tertentu.
     * Detail dihapus lebih dulu (trigger penyeimbang header berjalan per baris),
     * baru kemudian header — termasuk baris header hasil sinkronisasi otomatis.
     */
    private function pmkImportDeleteStaging(array $docnos): void
    {
        $docnos = array_values(array_unique(array_filter(
            array_map(static fn($d) => trim((string) $d), $docnos),
            static fn($d) => $d !== ''
        )));

        if (empty($docnos)) {
            return;
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));

        $this->db->query("DELETE FROM sc_im.pmk_brng_dtl_imp WHERE BTRIM(docno) IN ($in)", $docnos);
        $this->db->query("DELETE FROM sc_im.pmk_brng_mst_imp WHERE BTRIM(docno) IN ($in)", $docnos);
    }

    /** Nomor dokumen yang sudah ada pada transaksi pemakaian barang final. */
    private function pmkImportExistingDocnos(array $docnos): array
    {
        $docnos = array_values(array_unique(array_filter(
            array_map(static fn($d) => trim((string) $d), $docnos),
            static fn($d) => $d !== ''
        )));

        if (empty($docnos)) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($docnos), '?'));
        $bind = array_merge($docnos, $docnos);

        $rows = $this->db->query(
            "SELECT DISTINCT BTRIM(docno) AS docno FROM (
                 SELECT docno FROM sc_trx.pmk_brng_mst WHERE BTRIM(docno) IN ($in)
                 UNION
                 SELECT docno FROM sc_trx.pmk_brng_dtl WHERE BTRIM(docno) IN ($in)
             ) x",
            $bind
        )->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $docno = trim((string) ($row['docno'] ?? ''));
            if ($docno !== '') {
                $out[] = $docno;
            }
        }

        return $out;
    }

    /** Ambil data staging import milik user (dibatasi nomor dokumen hasil unggahan). */
    private function pmkImportLoadStaging(string $nama): array
    {
        $docnos = array_keys($this->pmkImportSessionDocnos());
        if (empty($docnos)) {
            return ['headers' => [], 'details' => []];
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));

        $headers = $this->db->query(
            "SELECT BTRIM(docno)                    AS docno,
                    BTRIM(COALESCE(doctype, ''))   AS doctype,
                    BTRIM(COALESCE(docdate, ''))   AS docdate,
                    BTRIM(COALESCE(cabang, ''))    AS cabang,
                    BTRIM(COALESCE(pemohon, ''))   AS pemohon,
                    BTRIM(COALESCE(idlocation_from, '')) AS idlocation_from,
                    COALESCE(description, '')      AS description,
                    BTRIM(COALESCE(idcostcenter, '')) AS idcostcenter,
                    BTRIM(COALESCE(nmcostcenter, '')) AS nmcostcenter,
                    COALESCE(total_item, 0)        AS total_item
               FROM sc_im.pmk_brng_mst_imp
              WHERE BTRIM(docno) IN ($in)
              ORDER BY docno",
            $docnos
        )->getResultArray();

        $details = $this->db->query(
            "SELECT BTRIM(docno)                    AS docno,
                    COALESCE(idurut_view, 0)       AS idurut_view,
                    id                            AS id,
                    BTRIM(COALESCE(idbarang, ''))  AS idbarang,
                    BTRIM(COALESCE(nmbarang, ''))  AS nmbarang,
                    BTRIM(COALESCE(unit, ''))      AS unit,
                    BTRIM(COALESCE(batch, ''))     AS batch,
                    BTRIM(COALESCE(idlocation, '')) AS idlocation,
                    BTRIM(COALESCE(idcostcenter, '')) AS idcostcenter,
                    BTRIM(COALESCE(nmcostcenter, '')) AS nmcostcenter,
                    COALESCE(qty, 0)               AS qty,
                    COALESCE(val, 0)               AS val,
                    COALESCE(valsum, 0)            AS valsum,
                    COALESCE(description, '')      AS description
               FROM sc_im.pmk_brng_dtl_imp
              WHERE BTRIM(docno) IN ($in)
              ORDER BY docno, COALESCE(idurut_view, 0), id",
            $docnos
        )->getResultArray();

        return ['headers' => $headers, 'details' => $details];
    }

    /* ============ HELPER PARSING FILE IMPORT PEMAKAIAN BARANG ============ */

    /** Kontrak kolom template import (label baris judul file Excel). */
    private function pmkImportColumnMap(): array
    {
        return [
            'NOBUKTI'          => 'docno',
            'TANGGAL'          => 'tanggal',
            'KETERANGAN'       => 'keterangan',
            // Template ekspor aplikasi lama memakai kolom "Keterangan header"
            // (satu keterangan untuk dokumen, tanpa keterangan per baris).
            // Dipetakan terpisah agar description header terisi tanpa memaksa
            // description detail ikut terisi.
            'KETERANGANHEADER' => 'keterangan_header',
            'KODEJOB'          => 'kode_job',
            'KODEGDG'          => 'kode_gdg',
            'KODEBAG'          => 'kode_bag',
            'GUDANG'           => 'gudang',
            'BAGIAN'           => 'bagian',
            'KODEBAHAN'        => 'kode_bahan',
            'NAMABAHAN'        => 'nama_bahan',
            'QTYBAHAN'         => 'qty',
            'DK'               => 'dk',
            'SATUAN'           => 'satuan',
            'NOBATCH'          => 'batch',
            'EXPIREDDATE'      => 'expired',
            'PRICE'            => 'price',
            'NILAI'            => 'nilai',
            'GROUPBRG'         => 'group_brg',
        ];
    }

    /** Normalisasi label kolom: huruf besar tanpa spasi/tanda baca. */
    private function pmkImportLabel($value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $value)));
    }

    /**
     * Baca file import: pilih sheet yang memuat baris judul template
     * (NO.BUKTI + KODE BAHAN), karena file bisa memiliki lebih dari satu sheet.
     */
    private function pmkImportReadRows(string $path): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($ext === 'csv') {
            $rows = [];
            if (($handle = fopen($path, 'r')) !== false) {
                while (($data = fgetcsv($handle, 0, ',')) !== false) {
                    $rows[] = $data;
                }
                fclose($handle);
            }

            return $rows;
        }

        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            throw new \RuntimeException('Library pembaca Excel (PhpSpreadsheet) tidak tersedia pada server.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $fallback    = [];

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) {
                $fallback = $rows;
            }

            foreach (array_slice($rows, 0, 10) as $row) {
                $cells = array_map([$this, 'pmkImportLabel'], (array) $row);
                if (in_array('NOBUKTI', $cells, true) && in_array('KODEBAHAN', $cells, true)) {
                    return $rows;
                }
            }
        }

        return $fallback;
    }

    /** Tanggal import: keluar format tampilan aplikasi (dd-mm-yyyy). */
    private function pmkImportParseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 0 && (float) $value < 100000
            && class_exists('\PhpOffice\PhpSpreadsheet\Shared\Date')) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('d-m-Y');
            } catch (\Throwable $e) {
                return null;
            }
        }

        // dd/mm/yyyy, dd-mm-yyyy, dd.mm.yyyy
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                ? sprintf('%02d-%02d-%04d', (int) $m[1], (int) $m[2], (int) $m[3])
                : null;
        }

        // yyyy-mm-dd, yyyy/mm/dd
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? sprintf('%02d-%02d-%04d', (int) $m[3], (int) $m[2], (int) $m[1])
                : null;
        }

        return null;
    }

    /** Parser angka: titik desimal dipakai template, koma dibuang bila ribuan. */
    private function pmkImportParseAmount($value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $v = trim((string) $value);
        if ($v === '') {
            return 0.0;
        }

        $negative = (strpos($v, '(') !== false && strpos($v, ')') !== false) || strpos($v, '-') === 0;
        $v = str_replace(["\xc2\xa0", ' ', '(', ')'], '', $v);
        $v = preg_replace('/[^0-9,.\-]/', '', $v);

        if ($v === '' || $v === '-' || $v === '.' || $v === ',') {
            return 0.0;
        }

        $commas = substr_count($v, ',');
        $dots   = substr_count($v, '.');

        if ($commas > 0 && $dots > 0) {
            if (strrpos($v, ',') > strrpos($v, '.')) {
                $v = str_replace(',', '.', str_replace('.', '', $v));
            } else {
                $v = str_replace(',', '', $v);
            }
        } elseif ($commas > 0) {
            if ($commas > 1) {
                $v = str_replace(',', '', $v);
            } else {
                [$left, $right] = explode(',', $v);
                $v = strlen($right) === 3 ? $left . $right : $left . '.' . $right;
            }
        } elseif ($dots > 1) {
            $v = str_replace('.', '', $v);
        }

        $v = preg_replace('/[^0-9.\-]/', '', $v);
        $number = is_numeric($v) ? (float) $v : 0.0;

        return $negative ? -$number : $number;
    }

    /**
     * Baca baris file import menjadi dokumen persediaan (header + detail)
     * sekaligus memvalidasi master gudang, bagian/cost center, barang, tanggal,
     * qty, dan nilai.
     *
     * Dipakai bersama oleh import Pemakaian Barang (DK = K) dan import
     * Penerimaan Barang (DK = D), sehingga nilai DK yang sah serta nama
     * template diparameterkan.
     *
     * $allowZeroValue dipakai Penerimaan Barang: dokumen koreksi/selisih
     * konversi boleh memuat baris dengan nilai 0 (sama seperti input manual
     * yang tidak mewajibkan harga satuan), sedangkan Pemakaian Barang tetap
     * mewajibkan nilai karena menyangkut pengeluaran persediaan.
     */
    private function pmkImportParseRows(
        array $rows,
        array $dkAllowed = ['K', 'KREDIT', 'CREDIT'],
        string $dkHint = 'K (pemakaian barang mengurangi persediaan)',
        string $templateLabel = 'Pemakaian Barang',
        bool $allowZeroValue = false
    ): array
    {
        $errors    = [];
        $docIssues = [];

        if (empty($rows)) {
            return [
                'docs'   => [],
                'errors' => [['row' => 0, 'docno' => '', 'message' => 'File kosong, tidak ada baris yang dapat dibaca.']],
            ];
        }

        $columnMap = $this->pmkImportColumnMap();

        $headerIndex = null;
        $headerCells = [];
        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $cells = array_map([$this, 'pmkImportLabel'], (array) $row);
            if (in_array('NOBUKTI', $cells, true) && in_array('KODEBAHAN', $cells, true)) {
                $headerIndex = $idx;
                $headerCells = $cells;
                break;
            }
        }

        if ($headerIndex === null) {
            return [
                'docs'   => [],
                'errors' => [[
                    'row'     => 1,
                    'docno'   => '',
                    'message' => 'Baris judul template (NO.BUKTI dan KODE BAHAN) tidak ditemukan. Gunakan template import ' . $templateLabel . '.',
                ]],
            ];
        }

        $index = [];
        foreach ($headerCells as $i => $label) {
            if (isset($columnMap[$label]) && !isset($index[$columnMap[$label]])) {
                $index[$columnMap[$label]] = $i;
            }
        }

        $wajib = [
            'docno'      => 'NO.BUKTI',
            'kode_gdg'   => 'KODE GDG',
            'kode_bag'   => 'KODE BAG',
            'kode_bahan' => 'KODE BAHAN',
            'qty'        => 'QTY BAHAN',
        ];
        $missing = [];
        foreach ($wajib as $key => $label) {
            if (!array_key_exists($key, $index)) {
                $missing[] = $label;
            }
        }
        if (!empty($missing)) {
            return [
                'docs'   => [],
                'errors' => [[
                    'row'     => $headerIndex + 1,
                    'docno'   => '',
                    'message' => 'Kolom template belum lengkap: ' . implode(', ', $missing) . '.',
                ]],
            ];
        }

        // ---------- Lolos 1: kumpulkan baris mentah ----------
        $raw       = [];
        $kodeGdg   = [];
        $kodeBag   = [];
        $namaBag   = [];
        $kodeBahan = [];
        $kodeJob   = [];

        foreach (array_slice($rows, $headerIndex + 1) as $offset => $row) {
            $row      = (array) $row;
            $excelRow = $headerIndex + 2 + $offset;

            $isEmpty = true;
            foreach ($index as $col) {
                if (trim((string) ($row[$col] ?? '')) !== '') {
                    $isEmpty = false;
                    break;
                }
            }
            if ($isEmpty) {
                continue;
            }

            // Kolom di luar daftar wajib (mis. KETERANGAN, BATCH, PRICE) boleh
            // tidak ada pada template. Kembalikan string kosong agar tidak
            // memicu "Undefined array key" saat template sengaja tidak memuat
            // kolom tersebut.
            $cell = static fn(string $key) => isset($index[$key])
                ? trim((string) ($row[$index[$key]] ?? ''))
                : '';

            // Baris rekap/total di bagian bawah file (hanya kolom QTY / NILAI
            // yang terisi) bukan baris detail sehingga dilewati, bukan error.
            if ($cell('docno') === '' && $cell('kode_bahan') === '') {
                continue;
            }

            $item = [
                'row'        => $excelRow,
                'docno'      => strtoupper($cell('docno')),
                'tanggal'    => $cell('tanggal'),
                'keterangan' => $cell('keterangan'),
                'keterangan_header' => $cell('keterangan_header'),
                'kode_job'   => $cell('kode_job'),
                'kode_gdg'   => $cell('kode_gdg'),
                'kode_bag'   => $cell('kode_bag'),
                'bagian'     => isset($index['bagian']) ? trim((string) ($row[$index['bagian']] ?? '')) : '',
                'kode_bahan' => $cell('kode_bahan'),
                'nama_bahan' => $cell('nama_bahan'),
                'qty'        => $cell('qty'),
                'dk'         => strtoupper($cell('dk')),
                'satuan'     => strtoupper($cell('satuan')),
                'batch'      => $cell('batch'),
                'price'      => $cell('price'),
                'nilai'      => $cell('nilai'),
            ];

            $raw[] = $item;

            if ($item['kode_gdg'] !== '')   $kodeGdg[$item['kode_gdg']]     = true;
            if ($item['kode_bag'] !== '')   $kodeBag[$item['kode_bag']]     = true;
            if ($item['bagian'] !== '')     $namaBag[$item['bagian']]       = true;
            if ($item['kode_bahan'] !== '') $kodeBahan[$item['kode_bahan']] = true;
            if ($item['kode_job'] !== '')   $kodeJob[$item['kode_job']]     = true;
        }

        if (empty($raw)) {
            return [
                'docs'   => [],
                'errors' => [['row' => $headerIndex + 2, 'docno' => '', 'message' => 'Tidak ada baris data pada file.']],
            ];
        }

        // ---------- Master referensi ----------
        $locMap    = $this->pmkImportLoadLocations(array_keys($kodeGdg));
        $ccMap     = $this->pmkImportLoadCostcenters(array_keys($kodeBag));
        $ccNameMap = $this->pmkImportLoadCostcentersByName(array_keys($namaBag));
        $itemMap   = $this->pmkImportLoadItems(array_keys($kodeBahan));
        $branchMap = $this->pmkImportLoadBranches(array_keys($kodeJob));

        $docs  = [];
        $today = date('d-m-Y');

        // ---------- Lolos 2: validasi baris & bentuk dokumen ----------
        foreach ($raw as $item) {
            $excelRow  = $item['row'];
            $docno     = $item['docno'];
            $rowErrors = [];

            if ($docno === '') {
                $rowErrors[] = 'NO.BUKTI wajib diisi.';
            } elseif (strlen($docno) > 30) {
                $rowErrors[] = 'NO.BUKTI maksimal 30 karakter.';
            }

            $docdate = $today;
            if ($item['tanggal'] !== '') {
                $parsedDate = $this->pmkImportParseDate($item['tanggal']);
                if ($parsedDate === null) {
                    $rowErrors[] = 'TANGGAL tidak valid, gunakan format DD/MM/YYYY dan tanggal harus ada pada kalender.';
                } else {
                    $docdate = $parsedDate;
                }
            }

            $loc = $locMap[$item['kode_gdg']] ?? null;
            if ($item['kode_gdg'] === '') {
                $rowErrors[] = 'KODE GDG wajib diisi.';
            } elseif ($loc === null) {
                $rowErrors[] = 'KODE GDG ' . $item['kode_gdg'] . ' tidak terdaftar pada master gudang.';
            }

            // KODE BAG dicocokkan ke master bagian / cost center. File ekspor
            // dari aplikasi lama dapat memuat kode bagian lama, sehingga bila
            // kodenya tidak terdaftar dicoba dicocokkan lewat nama kolom BAGIAN.
            $cc    = $ccMap[$item['kode_bag']] ?? null;
            $ccVia = 'kode';
            if ($cc === null && $item['bagian'] !== '') {
                $cc = $ccNameMap[$this->pmkImportNameKey($item['bagian'])] ?? null;
                if ($cc !== null) {
                    $ccVia = 'nama';
                }
            }

            if ($item['kode_bag'] === '') {
                $rowErrors[] = 'KODE BAG wajib diisi.';
            } elseif ($cc === null) {
                $rowErrors[] = 'KODE BAG ' . $item['kode_bag'] . ' tidak terdaftar pada master bagian / cost center'
                    . ($item['bagian'] !== '' ? ' (nama bagian "' . $item['bagian'] . '" juga tidak cocok)' : '') . '.';
            } elseif ($cc['pbiaya'] === '') {
                $rowErrors[] = ($ccVia === 'nama'
                    ? 'Bagian "' . $item['bagian'] . '" (master ' . $cc['idcostcenter'] . ')'
                    : 'KODE BAG ' . $item['kode_bag'])
                    . ' belum memiliki COA biaya pada master bagian / cost center.';
            }

            $cabang = $item['kode_job'];
            if ($cabang === '' && $loc !== null) {
                $cabang = $loc['idbranchjob'];
            }
            if ($cabang === '') {
                $rowErrors[] = 'KODE JOB wajib diisi (tidak dapat diturunkan dari gudang).';
            } elseif (!isset($branchMap[$cabang])) {
                $rowErrors[] = 'KODE JOB ' . $cabang . ' tidak terdaftar pada master cabang.';
            } elseif ($loc !== null && $loc['idbranchjob'] !== '' && $loc['idbranchjob'] !== $cabang) {
                $rowErrors[] = 'KODE JOB ' . $cabang . ' tidak sesuai dengan cabang gudang ' . $item['kode_gdg'] . ' (' . $loc['idbranchjob'] . ').';
            }

            $barang = $itemMap[$item['kode_bahan']] ?? null;
            if ($item['kode_bahan'] === '') {
                $rowErrors[] = 'KODE BAHAN wajib diisi.';
            } elseif ($barang === null) {
                $rowErrors[] = 'KODE BAHAN ' . $item['kode_bahan'] . ' tidak terdaftar pada master barang.';
            } elseif ($barang['ppersediaan'] === '') {
                $rowErrors[] = 'KODE BAHAN ' . $item['kode_bahan'] . ' belum memiliki COA persediaan pada master barang.';
            }

            $qty = $this->pmkImportParseAmount($item['qty']);
            if ($item['qty'] === '') {
                $rowErrors[] = 'QTY BAHAN wajib diisi.';
            } elseif ($qty <= 0) {
                $rowErrors[] = 'QTY BAHAN harus lebih besar dari 0.';
            }

            if ($item['dk'] !== '' && !in_array($item['dk'], $dkAllowed, true)) {
                $rowErrors[] = 'DK harus ' . $dkHint . '.';
            }

            // Harga satuan dan nilai mengikuti presisi kolom database
            // numeric(18,4). Pembulatan 2 desimal membuat harga sangat kecil
            // (contoh 0,0001 pada dokumen selisih konversi) hilang menjadi 0,00.
            $val   = round($this->pmkImportParseAmount($item['price']), 4);
            $nilai = round($this->pmkImportParseAmount($item['nilai']), 4);
            if ($nilai <= 0 && $qty > 0 && $val > 0) {
                $nilai = round($qty * $val, 4);
            }
            if ($nilai < 0 || $val < 0) {
                $rowErrors[] = 'NILAI dan harga satuan tidak boleh negatif.';
            } elseif ($nilai <= 0 && !$allowZeroValue) {
                $rowErrors[] = 'NILAI wajib diisi dan harus lebih besar dari 0.';
            } elseif ($val <= 0 && $qty > 0 && $nilai > 0) {
                // Turunkan harga satuan dari nilai (4 desimal) bila kolom PRICE
                // kosong / bernilai 0 pada file.
                $val = round($nilai / $qty, 4);
            }

            if (!empty($rowErrors)) {
                if ($docno === '') {
                    foreach ($rowErrors as $msg) {
                        $errors[] = ['row' => $excelRow, 'docno' => '', 'message' => $msg];
                    }
                } else {
                    foreach ($rowErrors as $msg) {
                        $docIssues[$docno][] = ['row' => $excelRow, 'message' => $msg];
                    }
                }
                continue;
            }

            // Keterangan header: kolom "Keterangan header" diutamakan, lalu
            // fallback ke kolom "Keterangan" (template lama). Keterangan detail
            // tetap hanya dari kolom "Keterangan" agar pola dokumen sama
            // dengan input manual (header terisi, detail boleh kosong).
            $keteranganHeader = strtoupper(
                $item['keterangan_header'] !== '' ? $item['keterangan_header'] : $item['keterangan']
            );
            $keteranganDetail = strtoupper($item['keterangan']);

            if (!isset($docs[$docno])) {
                $docs[$docno] = [
                    'docno'           => $docno,
                    'docdate'         => $docdate,
                    'cabang'          => $cabang,
                    'keterangan'      => $keteranganHeader,
                    'kode_gdg'        => $item['kode_gdg'],
                    'idlocation_from' => $loc['idlocation'],
                    'idcostcenter'    => $cc['idcostcenter'],
                    'nmcostcenter'    => $cc['nmcostcenter'],
                    'details'         => [],
                ];
            } elseif ($docs[$docno]['docdate'] !== $docdate) {
                $docIssues[$docno][] = ['row' => $excelRow, 'message' => 'TANGGAL berbeda dengan baris sebelumnya untuk NO.BUKTI yang sama.'];
                continue;
            } elseif ($docs[$docno]['cabang'] !== $cabang) {
                $docIssues[$docno][] = ['row' => $excelRow, 'message' => 'KODE JOB berbeda dengan baris sebelumnya untuk NO.BUKTI yang sama.'];
                continue;
            }

            $docs[$docno]['details'][] = [
                'line'         => count($docs[$docno]['details']) + 1,
                'excel_row'    => $excelRow,
                'idbarang'     => $barang['idbarang'],
                'nmbarang'     => $barang['nmbarang'] !== '' ? $barang['nmbarang'] : strtoupper($item['nama_bahan']),
                'unit'         => $item['satuan'] !== '' ? $item['satuan'] : $barang['unit'],
                'batch'        => $this->pmkImportNormalizeBatch($item['batch']),
                'qty'          => round($qty, 6),
                'val'          => $val,
                'valsum'       => $nilai,
                'description'  => $keteranganDetail,
                'idlocation'   => $loc['idlocation'],
                'nmlocation'   => $loc['nmlocation'],
                'idcostcenter' => $cc['idcostcenter'],
                'nmcostcenter' => $cc['nmcostcenter'],
                'idcoa'        => $barang['ppersediaan'] ?? '',
                'qtystock'     => 0,
            ];
        }

        // Dokumen yang salah satu barisnya tidak lolos validasi dilewati
        // seluruhnya (tidak masuk staging) agar tidak ada dokumen yang
        // tersimpan dalam keadaan tidak lengkap. Alasan dilewati ditampilkan
        // pada panel "Dokumen Dilewati".
        $skipped = [];
        foreach ($docIssues as $docno => $issues) {
            unset($docs[$docno]);

            // Alasan yang sama cukup ditampilkan sekali agar panel
            // "Dokumen Dilewati" tetap terbaca pada file berbaris banyak.
            $alasan = [];
            foreach ($issues as $issue) {
                $alasan[$issue['message']] = ($alasan[$issue['message']] ?? 0) + 1;
            }

            $teks = [];
            foreach ($alasan as $pesan => $jml) {
                $teks[] = $jml > 1 ? $pesan . ' (' . $jml . ' baris)' : $pesan;
            }

            $skipped[] = [
                'docno'   => $docno,
                'row'     => $issues[0]['row'] ?? '',
                'rows'    => count($issues),
                'message' => implode(' | ', $teks),
            ];
        }

        usort($skipped, static fn($a, $b) => ((int) ($a['row'] ?: 0)) <=> ((int) ($b['row'] ?: 0)));

        if (empty($docs) && empty($errors) && empty($skipped)) {
            $errors[] = ['row' => $headerIndex + 2, 'docno' => '', 'message' => 'Tidak ada baris data pada file.'];
        }

        return ['docs' => $docs, 'errors' => $errors, 'skipped' => $skipped];
    }

    /** Batch disimpan dalam huruf besar mengikuti grid input aplikasi. */
    private function pmkImportNormalizeBatch(string $batch): string
    {
        $batch = preg_replace('/\s+/', ' ', trim($batch));

        return strtoupper((string) $batch);
    }

    /* ============ HELPER MASTER IMPORT PEMAKAIAN BARANG ============ */

    /** Master gudang: idlocation => [idlocation, nmlocation, idbranchjob]. */
    private function pmkImportLoadLocations(array $codes): array
    {
        $codes = array_values(array_unique(array_filter(array_map('trim', $codes), static fn($v) => $v !== '')));
        if (empty($codes)) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($codes), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(idlocation)                AS idlocation,
                    BTRIM(COALESCE(nmlocation, ''))  AS nmlocation,
                    BTRIM(COALESCE(idbranchjob, '')) AS idbranchjob
               FROM sc_mst.mlocation
              WHERE BTRIM(idlocation) IN ($in)",
            $codes
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $id = trim((string) $row['idlocation']);
            if ($id !== '') {
                $map[$id] = [
                    'idlocation'  => $id,
                    'nmlocation'  => trim((string) $row['nmlocation']),
                    'idbranchjob' => trim((string) $row['idbranchjob']),
                ];
            }
        }

        return $map;
    }

    /** Master bagian / cost center: idcostcenter => [idcostcenter, nmcostcenter, pbiaya]. */
    private function pmkImportLoadCostcenters(array $codes): array
    {
        $codes = array_values(array_unique(array_filter(array_map('trim', $codes), static fn($v) => $v !== '')));
        if (empty($codes)) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($codes), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(idcostcenter)               AS idcostcenter,
                    BTRIM(COALESCE(nmcostcenter, '')) AS nmcostcenter,
                    BTRIM(COALESCE(pbiaya, ''))       AS pbiaya
               FROM sc_mst.costcenter
              WHERE BTRIM(idcostcenter) IN ($in)",
            $codes
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $id = trim((string) $row['idcostcenter']);
            if ($id !== '') {
                $map[$id] = [
                    'idcostcenter' => $id,
                    'nmcostcenter' => trim((string) $row['nmcostcenter']),
                    'pbiaya'       => trim((string) $row['pbiaya']),
                ];
            }
        }

        return $map;
    }

    /**
     * Kunci pencocokan nama bagian / cost center (huruf besar tanpa spasi
     * dan tanda baca) agar "KOREKSI  PERSEDIAAN JTS 2" dan "Koreksi
     * Persediaan JTS 2" dianggap sama.
     */
    private function pmkImportNameKey(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($value)));
    }

    /**
     * Master bagian / cost center berdasarkan nama: kunci nama => baris master.
     *
     * Dipakai sebagai cadangan ketika KODE BAG pada file ekspor lama tidak
     * terdaftar pada master (kode lama / kode dari aplikasi sumber), tetapi
     * nama bagiannya masih sama dengan master. Nama yang ganda pada master
     * tidak dipakai karena hasil pencocokannya tidak pasti.
     */
    private function pmkImportLoadCostcentersByName(array $names): array
    {
        $wanted = [];
        foreach ($names as $name) {
            $key = $this->pmkImportNameKey((string) $name);
            if ($key !== '') {
                $wanted[$key] = true;
            }
        }

        if (empty($wanted)) {
            return [];
        }

        $rows = $this->db->query(
            "SELECT BTRIM(idcostcenter)               AS idcostcenter,
                    BTRIM(COALESCE(nmcostcenter, '')) AS nmcostcenter,
                    BTRIM(COALESCE(pbiaya, ''))       AS pbiaya
               FROM sc_mst.costcenter"
        )->getResultArray();

        $map      = [];
        $duplikat = [];
        foreach ($rows as $row) {
            $id  = trim((string) $row['idcostcenter']);
            $key = $this->pmkImportNameKey((string) $row['nmcostcenter']);
            if ($id === '' || $key === '' || !isset($wanted[$key])) {
                continue;
            }

            if (isset($map[$key])) {
                $duplikat[$key] = true;
                continue;
            }

            $map[$key] = [
                'idcostcenter' => $id,
                'nmcostcenter' => trim((string) $row['nmcostcenter']),
                'pbiaya'       => trim((string) $row['pbiaya']),
            ];
        }

        foreach (array_keys($duplikat) as $key) {
            unset($map[$key]);
        }

        return $map;
    }

    /** Master barang: idbarang => [idbarang, nmbarang, unit, ppersediaan]. */
    private function pmkImportLoadItems(array $codes): array
    {
        $codes = array_values(array_unique(array_filter(array_map('trim', $codes), static fn($v) => $v !== '')));
        if (empty($codes)) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($codes), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(idbarang)                  AS idbarang,
                    BTRIM(COALESCE(nmbarang, ''))     AS nmbarang,
                    BTRIM(COALESCE(unit, ''))         AS unit,
                    BTRIM(COALESCE(ppersediaan, ''))  AS ppersediaan
               FROM sc_mst.mbarang
              WHERE BTRIM(idbarang) IN ($in)",
            $codes
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $id = trim((string) $row['idbarang']);
            if ($id !== '') {
                $map[$id] = [
                    'idbarang'    => $id,
                    'nmbarang'    => trim((string) $row['nmbarang']),
                    'unit'        => trim((string) $row['unit']),
                    'ppersediaan' => trim((string) $row['ppersediaan']),
                ];
            }
        }

        return $map;
    }

    /** Master cabang: idbranch => nmbranch. */
    private function pmkImportLoadBranches(array $codes): array
    {
        $codes = array_values(array_unique(array_filter(array_map('trim', $codes), static fn($v) => $v !== '')));
        if (empty($codes)) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($codes), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(idbranch)               AS idbranch,
                    BTRIM(COALESCE(nmbranch, '')) AS nmbranch
               FROM sc_mst.branchjob
              WHERE BTRIM(idbranch) IN ($in)",
            $codes
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $id = trim((string) $row['idbranch']);
            if ($id !== '') {
                $map[$id] = trim((string) $row['nmbranch']);
            }
        }

        return $map;
    }

    /**
     * Peta stok fisik (buku besar persediaan) untuk sekumpulan baris detail.
     *
     * Struktur hasil:
     *   ['batch' => 'barang|gudang|BATCH' => qty, 'all' => 'barang|gudang' => qty]
     * Nilai 'all' dipakai bila baris tidak memiliki nomor batch (stok dihitung
     * dari seluruh batch gudang tersebut), sama seperti validasi grid input.
     */
    private function pmkImportStockOnhand(array $details): array
    {
        $items = [];
        foreach ($details as $dtl) {
            $idb = trim((string) ($dtl['idbarang'] ?? ''));
            if ($idb !== '') {
                $items[$idb] = $idb;
            }
        }

        if (empty($items)) {
            return ['batch' => [], 'all' => []];
        }

        $in   = implode(',', array_fill(0, count($items), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(idbarang)                             AS idbarang,
                    BTRIM(COALESCE(idlocation, ''))             AS idlocation,
                    UPPER(BTRIM(COALESCE(batch, '')))           AS batch,
                    SUM(COALESCE(qty_in, 0)) - SUM(COALESCE(qty_out, 0)) AS stok
               FROM sc_trx.stkblc
              WHERE BTRIM(idbarang) IN ($in)
              GROUP BY 1, 2, 3",
            array_values($items)
        )->getResultArray();

        $byBatch = [];
        $byAll   = [];

        foreach ($rows as $row) {
            $key  = trim((string) $row['idbarang']) . '|' . trim((string) $row['idlocation']);
            $stok = (float) ($row['stok'] ?? 0);

            $byBatch[$key . '|' . strtoupper(trim((string) $row['batch']))] = $stok;
            $byAll[$key] = ($byAll[$key] ?? 0) + $stok;
        }

        return ['batch' => $byBatch, 'all' => $byAll];
    }

    /** Qty yang sudah dibooking pada seluruh draft pemakaian barang aktif. */
    private function pmkImportStockBooked(array $details): array
    {
        $items = [];
        foreach ($details as $dtl) {
            $idb = trim((string) ($dtl['idbarang'] ?? ''));
            if ($idb !== '') {
                $items[$idb] = $idb;
            }
        }

        if (empty($items)) {
            return ['batch' => [], 'all' => []];
        }

        $in   = implode(',', array_fill(0, count($items), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(idbarang)                   AS idbarang,
                    BTRIM(COALESCE(idlocation, ''))   AS idlocation,
                    UPPER(BTRIM(COALESCE(batch, ''))) AS batch,
                    SUM(COALESCE(qty, 0))             AS qty
               FROM sc_tmp.pmk_brng_dtl
              WHERE BTRIM(idbarang) IN ($in)
              GROUP BY 1, 2, 3",
            array_values($items)
        )->getResultArray();

        $byBatch = [];
        $byAll   = [];

        foreach ($rows as $row) {
            $key = trim((string) $row['idbarang']) . '|' . trim((string) $row['idlocation']);
            $qty = (float) ($row['qty'] ?? 0);

            $byBatch[$key . '|' . strtoupper(trim((string) $row['batch']))] = $qty;
            $byAll[$key] = ($byAll[$key] ?? 0) + $qty;
        }

        return ['batch' => $byBatch, 'all' => $byAll];
    }

    /**
     * Kroscek staging terhadap transaksi final: duplikat nomor dokumen,
     * periode tutup, kelengkapan detail, dan ketersediaan stok.
     */
    private function pmkImportCrosscheck(array $headers, array $details): array
    {
        if (empty($headers)) {
            return ['docs' => [], 'errors' => [], 'ok' => false];
        }

        $errors = [];

        $docnos = [];
        $cabangs = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno !== '') {
                $docnos[$docno] = $docno;
            }
            $cab = trim((string) ($header['cabang'] ?? ''));
            if ($cab !== '') {
                $cabangs[$cab] = $cab;
            }
        }
        $docnos = array_values($docnos);

        $detailsByDoc = [];
        foreach ($details as $detail) {
            $docno = trim((string) ($detail['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }
            $detailsByDoc[$docno][] = $detail;
        }

        // Gudang asal pada header: pakai idlocation_from header; bila kosong
        // (staging hasil upload versi lama) diturunkan dari detail pertama.
        $gudangAsal = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }

            $from = trim((string) ($header['idlocation_from'] ?? ''));
            if ($from === '' && !empty($detailsByDoc[$docno])) {
                $from = trim((string) ($detailsByDoc[$docno][0]['idlocation'] ?? ''));
            }
            $gudangAsal[$docno] = $from;
        }

        $locMap      = $this->pmkImportLoadLocations(array_values(array_filter($gudangAsal, static fn($v) => $v !== '')));
        $existingMap = array_fill_keys($this->pmkImportExistingDocnos($docnos), true);
        $branchMap   = $this->pmkImportLoadBranches(array_values($cabangs));

        // ---------- Ketersediaan stok ----------
        $onhand      = $this->pmkImportStockOnhand($details);
        $booked      = $this->pmkImportStockBooked($details);
        $reqBatch    = [];
        $reqNoBatch  = [];
        $batchTotal  = [];

        foreach ($details as $detail) {
            $key   = trim((string) $detail['idbarang']) . '|' . trim((string) $detail['idlocation']);
            $batch = strtoupper(trim((string) $detail['batch']));
            $qty   = (float) $detail['qty'];

            if ($batch !== '') {
                $reqBatch[$key . '|' . $batch] = ($reqBatch[$key . '|' . $batch] ?? 0) + $qty;
                $batchTotal[$key] = ($batchTotal[$key] ?? 0) + $qty;
            } else {
                $reqNoBatch[$key] = ($reqNoBatch[$key] ?? 0) + $qty;
            }
        }

        $stokError = [];
        foreach ($reqBatch as $skuKey => $qty) {
            $stok      = (float) ($onhand['batch'][$skuKey] ?? 0);
            $booking   = (float) ($booked['batch'][$skuKey] ?? 0);
            $tersedia  = $stok - $booking;

            if ($qty > $tersedia + 0.000001) {
                $stokError[$skuKey] = [
                    'required'  => $qty,
                    'available' => $tersedia,
                ];
            }
        }
        foreach ($reqNoBatch as $key => $qty) {
            $stok     = (float) ($onhand['all'][$key] ?? 0);
            $booking  = (float) ($booked['all'][$key] ?? 0);
            $tersedia = $stok - $booking - (float) ($batchTotal[$key] ?? 0);

            if ($qty > $tersedia + 0.000001) {
                $stokError[$key] = [
                    'required'  => $qty,
                    'available' => $tersedia,
                ];
            }
        }

        // Periode tutup per bulan dokumen.
        $closedCache = [];

        $docs = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }

            $rows = $detailsByDoc[$docno] ?? [];

            $totalQty   = 0.0;
            $totalNilai = 0.0;
            $detailOut  = [];

            foreach ($rows as $row) {
                $key   = trim((string) $row['idbarang']) . '|' . trim((string) $row['idlocation']);
                $batch = strtoupper(trim((string) $row['batch']));

                $stok = $batch !== ''
                    ? (float) ($onhand['batch'][$key . '|' . $batch] ?? 0)
                    : (float) ($onhand['all'][$key] ?? 0);

                $qty = (float) ($row['qty'] ?? 0);
                $totalQty   += $qty;
                $totalNilai += (float) ($row['valsum'] ?? 0);

                // ---------- Kroscek data detail ----------
                $baris = (int) ($row['idurut_view'] ?? 0);
                if (trim((string) $row['idbarang']) === '') {
                    $errors[] = [
                        'row'     => '',
                        'docno'   => $docno,
                        'message' => 'NO.BUKTI ' . $docno . ' baris ' . $baris . ' tidak memiliki KODE BAHAN.',
                    ];
                }
                if (trim((string) $row['idlocation']) === '') {
                    $errors[] = [
                        'row'     => '',
                        'docno'   => $docno,
                        'message' => 'NO.BUKTI ' . $docno . ' baris ' . $baris . ' tidak memiliki GUDANG.',
                    ];
                }
                if ($qty <= 0) {
                    $errors[] = [
                        'row'     => '',
                        'docno'   => $docno,
                        'message' => 'NO.BUKTI ' . $docno . ' baris ' . $baris . ' memiliki QTY 0 / negatif.',
                    ];
                }

                $detailOut[] = [
                    'idbarang'     => trim((string) $row['idbarang']),
                    'nmbarang'     => trim((string) $row['nmbarang']),
                    'unit'         => trim((string) $row['unit']),
                    'batch'        => $batch,
                    'idlocation'   => trim((string) $row['idlocation']),
                    'idcostcenter' => trim((string) $row['idcostcenter']),
                    'nmcostcenter' => trim((string) $row['nmcostcenter']),
                    'qty'          => $qty,
                    'val'          => (float) ($row['val'] ?? 0),
                    'valsum'       => (float) ($row['valsum'] ?? 0),
                    'description'  => (string) ($row['description'] ?? ''),
                    'qtystock'     => $stok,
                ];
            }

            $docdate = trim((string) ($header['docdate'] ?? ''));
            $cabang  = trim((string) ($header['cabang'] ?? ''));
            $gudang  = (string) ($gudangAsal[$docno] ?? '');

            $doc = [
                'docno'           => $docno,
                'docdate'         => $docdate,
                'cabang'          => $cabang,
                'nmbranch'        => $branchMap[$cabang] ?? '',
                'idlocation_from' => $gudang,
                'nmlocation_from' => (string) ($locMap[$gudang]['nmlocation'] ?? ''),
                'keterangan'      => (string) ($header['description'] ?? ''),
                'idcostcenter'    => trim((string) ($header['idcostcenter'] ?? '')),
                'nmcostcenter'    => trim((string) ($header['nmcostcenter'] ?? '')),
                'total_qty'       => round($totalQty, 6),
                'total_nilai'     => round($totalNilai, 2),
                'detail_count'    => count($detailOut),
                'exists'          => isset($existingMap[$docno]),
                'closed'          => false,
                'stock_ok'        => true,
                'details'         => $detailOut,
            ];

            // ---------- Kroscek data header ----------
            if (!preg_match('/^\d{2}-\d{2}-\d{4}$/', $docdate)) {
                $errors[] = [
                    'row'     => '',
                    'docno'   => $docno,
                    'message' => 'NO.BUKTI ' . $docno . ' memiliki TANGGAL header tidak valid (' . ($docdate === '' ? 'kosong' : $docdate) . ').',
                ];
            }

            if ($cabang === '') {
                $errors[] = [
                    'row'     => '',
                    'docno'   => $docno,
                    'message' => 'NO.BUKTI ' . $docno . ' belum memiliki KODE JOB / CABANG pada header.',
                ];
            } elseif (!isset($branchMap[$cabang])) {
                $errors[] = [
                    'row'     => '',
                    'docno'   => $docno,
                    'message' => 'KODE JOB / CABANG ' . $cabang . ' pada header tidak terdaftar pada master cabang.',
                ];
            }

            if ($gudang === '') {
                $errors[] = [
                    'row'     => '',
                    'docno'   => $docno,
                    'message' => 'NO.BUKTI ' . $docno . ' belum memiliki GUDANG asal pada header.',
                ];
            } elseif (!isset($locMap[$gudang])) {
                $errors[] = [
                    'row'     => '',
                    'docno'   => $docno,
                    'message' => 'GUDANG asal ' . $gudang . ' pada header tidak terdaftar pada master gudang.',
                ];
            }

            // Periode tutup (closing) tidak boleh diposting.
            $periode = '';
            if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $docdate, $m)) {
                $periode = substr($m[3], 2, 2) . $m[2];
            }

            if ($periode !== '') {
                if (!array_key_exists($periode, $closedCache)) {
                    $rowPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();
                    $closedCache[$periode] = $rowPeriode
                        && strtoupper(trim((string) ($rowPeriode['flagproses'] ?? ''))) === 'TUTUP';
                }
                if ($closedCache[$periode]) {
                    $doc['closed'] = true;
                    $errors[] = [
                        'row'     => '',
                        'docno'   => $docno,
                        'message' => 'NO.BUKTI ' . $docno . ' berada pada periode ' . $periode . ' yang sudah TUTUP (closing).',
                    ];
                }
            }

            if ($doc['exists']) {
                $errors[] = [
                    'row'     => '',
                    'docno'   => $docno,
                    'message' => 'NO.BUKTI ' . $docno . ' sudah terdaftar pada transaksi pemakaian barang.',
                ];
            }

            if ($doc['detail_count'] === 0) {
                $errors[] = [
                    'row'     => '',
                    'docno'   => $docno,
                    'message' => 'NO.BUKTI ' . $docno . ' tidak memiliki baris detail.',
                ];
            }

            // Tandai dokumen yang memakai barang dengan stok kurang. Pesan
            // kekurangan stok dilaporkan sekali (agregat) setelah loop dokumen.
            foreach ($doc['details'] as $dtl) {
                $key  = $dtl['idbarang'] . '|' . $dtl['idlocation'];
                $bKey = $dtl['batch'] !== '' ? $key . '|' . $dtl['batch'] : $key;

                if (isset($stokError[$bKey])) {
                    $doc['stock_ok'] = false;
                    break;
                }
            }

            $docs[] = $doc;
        }

        // Kekurangan stok dilaporkan sekali per barang + gudang + batch karena
        // kebutuhannya sudah diagregasi dari seluruh baris staging.
        foreach ($stokError as $bKey => $info) {
            [$idbarang, $idlocation, $batch] = array_pad(explode('|', (string) $bKey), 3, '');

            $errors[] = [
                'row'     => '',
                'docno'   => '',
                'message' => 'Stok tidak mencukupi untuk barang ' . $idbarang
                    . ' di gudang ' . $idlocation
                    . ($batch !== '' ? ' batch ' . $batch : ' (semua batch)')
                    . ': kebutuhan ' . number_format((float) $info['required'], 2, ',', '.')
                    . ' / tersedia ' . number_format((float) $info['available'], 2, ',', '.') . '.',
            ];
        }

        return ['docs' => $docs, 'errors' => $errors, 'ok' => empty($errors)];
    }

    /* =========================================================
     * IMPORT PENERIMAAN BARANG (I.Q.A.6)
     *
     * Alur kerja (mengikuti pola Import Pemakaian Barang):
     *   1. Unggah file  -> validasi baris -> masuk staging import
     *                      (sc_im.pnm_brng_mst_imp / pnm_brng_dtl_imp).
     *   2. Kroscek      -> duplikat nomor dokumen, periode tutup, dan
     *                      kelengkapan master (cabang, gudang, bagian,
     *                      barang). Penerimaan menambah stok sehingga
     *                      tidak ada pemeriksaan ketersediaan stok.
     *   3. Simpan final -> menulis draft penerimaan barang (status E),
     *                      lalu status diubah menjadi F sehingga trigger
     *                      memposting dokumen ke transaksi penerimaan
     *                      barang dan membentuk transaksi persediaan
     *                      dengan DK = D (menambah stok). Staging import
     *                      dibersihkan setelah seluruh dokumen sukses.
     * ========================================================= */

    /** Halaman import Penerimaan Barang (unggah, kroscek, simpan final). */
    public function import_penerimaan_brg()
    {
        $data['title'] = 'Import Penerimaan Barang';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu     = 'I.Q.A.6';
        $versirelease = 'I.Q.A.6/01';
        $releasedate  = date('2025-04-12 00:00:00');

        $versidb          = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x                = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x']        = $x['rows'];
        $data['y']        = $x['res'];
        $data['t']        = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version']  = $versidb;
        $data['nama']     = $nama;

        $role              = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $staging    = $this->pnmImportLoadStaging($nama);
        $crosscheck = $this->pnmImportCrosscheck($staging['headers'], $staging['details']);

        $message = '';
        $success = $this->session->getFlashdata('success');
        $error   = $this->session->getFlashdata('error');
        if (!empty($success)) $message .= "<div class='alert alert-success'>" . $success . "</div>";
        if (!empty($error))   $message .= "<div class='alert alert-danger'>" . $error . "</div>";

        $flashErrors  = $this->session->getFlashdata('pnm_import_errors');
        $flashSkipped = $this->session->getFlashdata('pnm_import_skipped');

        $data['message']      = $message;
        $data['docs']         = $crosscheck['docs'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors)
            ? $flashErrors
            : $crosscheck['errors'];
        $data['importSkipped'] = is_array($flashSkipped) ? $flashSkipped : [];
        $data['canSave']      = ($crosscheck['ok'] && !empty($crosscheck['docs']));

        $totalQty    = 0;
        $totalNilai  = 0;
        $totalDetail = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalQty    += (float) ($doc['total_qty'] ?? 0);
            $totalNilai  += (float) ($doc['total_nilai'] ?? 0);
            $totalDetail += count($doc['details'] ?? []);
        }
        $data['totalQty']    = $totalQty;
        $data['totalNilai']  = $totalNilai;
        $data['totalDetail'] = $totalDetail;

        return $this->template->render('persediaan/pnm_brng/v_import_pnm_brng', $data);
    }

    /**
     * Unduh template import Penerimaan Barang.
     * File template statis diambil dari
     * assets/files/template_import_jaccounting/inq_penerimaan_brg_lengkap_ok.xlsx.
     */
    public function templateImportPenerimaanBrg()
    {
        $fileName = 'inq_penerimaan_brg_lengkap_ok.xlsx';
        $path     = FCPATH . 'assets/files/template_import_jaccounting/' . $fileName;

        if (!is_file($path)) {
            log_message('error', 'Template import Penerimaan Barang tidak ditemukan: {path}', ['path' => $path]);

            return redirect()->to(base_url('persediaan/trans/import_penerimaan_brg'))
                ->with('error', 'File template import tidak ditemukan pada server. Hubungi administrator.');
        }

        return $this->response->download($path, null, true)->setFileName($fileName);
    }

    /**
     * Unggah file import penerimaan barang: baca file, validasi baris, lalu
     * tulis ke staging import (header + detail). Belum menyentuh transaksi
     * penerimaan barang.
     */
    public function prosesImportPenerimaanBrg()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('persediaan/trans/import_penerimaan_brg');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $file = $this->request->getFile('file_import');
        if (!$file || !$file->isValid()) {
            return redirect()->to($redirect)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return redirect()->to($redirect)->with('error', 'Format file harus XLSX, XLS, atau CSV.');
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_pnm_brng/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama);
        $newName  = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportPenerimaanBrg gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->pmkImportReadRows($path);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportPenerimaanBrg gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }
        @unlink($path);

        // Penerimaan barang menambah persediaan sehingga hanya DK = D yang sah.
        // Baris bernilai 0 tetap diterima karena dokumen koreksi/selisih
        // konversi dapat memuat baris tanpa nilai (sama seperti input manual).
        $parsed = $this->pmkImportParseRows(
            $rows,
            ['D', 'DEBET', 'DEBIT'],
            'D (penerimaan barang menambah persediaan)',
            'Penerimaan Barang',
            true
        );
        if (!empty($parsed['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid. Perbaiki file lalu unggah ulang.')
                ->with('pnm_import_errors', $parsed['errors']);
        }

        $skipped = is_array($parsed['skipped'] ?? null) ? $parsed['skipped'] : [];

        // Seluruh dokumen tidak lolos validasi: tidak ada yang bisa diimpor.
        // Tanpa cabang ini upload akan "berhasil" tanpa dokumen / hanya dengan
        // sebagian dokumen sehingga pengguna tidak tahu dokumen mana yang hilang.
        if (empty($parsed['docs'])) {
            // Sertakan alasan penolakan langsung pada pesan agar penyebabnya
            // terbaca tanpa harus membuka panel "Dokumen Dilewati".
            // Panel tetap diisi daftar lengkap (semua dokumen & semua alasan).
            $alasan = [];
            foreach (array_slice($skipped, 0, 3) as $skip) {
                $pesanSkip = trim((string) ($skip['message'] ?? ''));
                if ($pesanSkip === '') {
                    continue;
                }

                $docnoSkip = trim((string) ($skip['docno'] ?? ''));
                $alasan[]  = ($docnoSkip !== '' ? $docnoSkip . ': ' : '') . $pesanSkip;
            }

            $detail = '';
            if (!empty($alasan)) {
                $teksAlasan = implode(' | ', $alasan) . (count($skipped) > 3 ? ' | ...' : '');
                $detail     = ' Alasan: ' . esc($teksAlasan);
            }

            return redirect()->to($redirect)
                ->with('error', 'Tidak ada dokumen valid pada file. Seluruh ' . count($skipped) . ' dokumen dilewati, lihat panel "Dokumen Dilewati" untuk alasannya.' . $detail)
                ->with('pnm_import_skipped', $skipped);
        }

        $docs   = array_values($parsed['docs']);
        $docnos = [];
        foreach ($docs as $doc) {
            $docnos[] = $doc['docno'];
        }

        $db   = $this->db;
        $now  = date('Y-m-d H:i:s');
        $lama = array_keys($this->pnmImportSessionDocnos());

        $db->transBegin();

        try {
            // Bersihkan staging hasil upload sebelumnya milik user ini.
            $this->pnmImportDeleteStaging(array_merge($lama, $docnos));
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportPenerimaanBrg gagal membersihkan staging: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Staging lama gagal dibersihkan: ' . $e->getMessage());
        }

        try {
            $this->pnmImportWriteStaging($docs, $nama, $now);

            // Verifikasi header staging benar-benar terbentuk untuk setiap
            // dokumen (dibuat oleh trigger sinkronisasi detail -> header).
            $in = implode(',', array_fill(0, count($docnos), '?'));
            $rowHeader = $db->query(
                "SELECT COUNT(DISTINCT BTRIM(docno)) AS jml
                   FROM sc_im.pnm_brng_mst_imp
                  WHERE BTRIM(docno) IN ($in)",
                $docnos
            )->getRowArray();

            $jmlHeader = (int) ($rowHeader['jml'] ?? 0);
            if ($jmlHeader !== count($docnos)) {
                throw new \RuntimeException(
                    'Header staging hanya terbentuk untuk ' . $jmlHeader . ' dari ' . count($docnos) . ' dokumen.'
                );
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportPenerimaanBrg gagal menulis staging: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $e->getMessage());
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan.');
        }

        $db->transCommit();
        $this->pnmImportSetSessionDocnos($docnos);

        $pesan = 'Upload berhasil: ' . count($docnos) . ' dokumen masuk staging. Periksa hasil kroscek sebelum simpan final.';
        if (!empty($skipped)) {
            $pesan .= ' ' . count($skipped) . ' dokumen dilewati karena data belum valid (lihat panel "Dokumen Dilewati").';
        }

        return redirect()->to($redirect)
            ->with('success', $pesan)
            ->with('pnm_import_skipped', $skipped);
    }

    /** Tulis dokumen hasil parsing ke staging import (dipanggil dalam transaksi). */
    private function pnmImportWriteStaging(array $docs, string $nama, string $now): void
    {
        $db = $this->db;

        $detailRows = [];
        foreach ($docs as $doc) {
            $line = 0;
            foreach ($doc['details'] as $dtl) {
                $line++;
                $detailRows[] = [
                    'docno'        => $doc['docno'],
                    'doctype'      => 'PNMBRG',
                    'docref'       => '',
                    'idurut_view'  => $line,
                    'idbarang'     => $dtl['idbarang'],
                    'nmbarang'     => $dtl['nmbarang'],
                    'unit'         => $dtl['unit'],
                    'qtystock'     => 0,
                    'qty'          => $dtl['qty'],
                    'description'  => $dtl['description'],
                    'status'       => 'E',
                    'val'          => $dtl['val'],
                    'valsum'       => $dtl['valsum'],
                    'inputby'      => $nama,
                    'inputdate'    => $now,
                    'iduniq'       => hash('sha256', 'PNMIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
                    'idcostcenter' => $dtl['idcostcenter'],
                    'idcoa'        => (string) ($dtl['idcoa'] ?? ''),
                    'batch'        => $dtl['batch'],
                    'idlocation'   => $dtl['idlocation'],
                ];
            }
        }

        // Baris detail ditulis lebih dulu; header disinkronkan otomatis
        // (jumlah baris per dokumen) oleh trigger pada tabel detail.
        foreach (array_chunk($detailRows, 200) as $chunk) {
            $db->table('sc_im.pnm_brng_dtl_imp')->insertBatch($chunk);
        }

        // Metadata header: tanggal, cabang/job, gudang penerimaan, bagian dan
        // keterangan (tabel staging tidak memiliki kolom nmcostcenter).
        foreach ($docs as $doc) {
            $db->query(
                "UPDATE sc_im.pnm_brng_mst_imp
                    SET docdate         = ?,
                        docref          = ?,
                        cabang          = ?,
                        pemohon         = ?,
                        idlocation_from = ?,
                        description     = ?,
                        idcostcenter    = ?,
                        inputby         = ?,
                        inputdate       = ?
                  WHERE BTRIM(docno) = ?",
                [
                    $doc['docdate'],
                    '',
                    $doc['cabang'],
                    strtoupper($nama),
                    $doc['idlocation_from'],
                    $doc['keterangan'],
                    $doc['idcostcenter'],
                    $nama,
                    $now,
                    $doc['docno'],
                ]
            );
        }
    }

    /**
     * Simpan final: kroscek ulang staging, tulis draft penerimaan barang,
     * posting melalui perubahan status E -> F (trigger database), verifikasi
     * hasil transaksi, lalu bersihkan staging import.
     */
    public function simpanFinalImportPenerimaanBrg()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('persediaan/trans/import_penerimaan_brg');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $staging = $this->pnmImportLoadStaging($nama);
        if (empty($staging['headers'])) {
            return redirect()->to($redirect)
                ->with('error', 'Tidak ada data import yang siap disimpan. Silakan unggah file terlebih dahulu.');
        }

        $crosscheck = $this->pnmImportCrosscheck($staging['headers'], $staging['details']);
        if (!$crosscheck['ok']) {
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada temuan pada hasil kroscek.')
                ->with('pnm_import_errors', $crosscheck['errors']);
        }

        $docs   = $crosscheck['docs'];
        $docnos = [];
        foreach ($docs as $doc) {
            $docnos[] = $doc['docno'];
        }

        $db  = $this->db;
        $now = date('Y-m-d H:i:s');
        $db->transBegin();

        try {
            // 1. Pastikan nomor dokumen belum dipakai transaksi final.
            $duplikat = $this->pnmImportExistingDocnos($docnos);
            if (!empty($duplikat)) {
                throw new \RuntimeException('Nomor dokumen berikut sudah ada pada transaksi penerimaan barang: ' . implode(', ', $duplikat) . '.');
            }

            // 2. Pastikan tidak ada draft input manual dengan nomor yang sama.
            $draft = $db->query(
                "SELECT BTRIM(docno) AS docno FROM sc_tmp.pnm_brng_mst
                  WHERE BTRIM(docno) IN (" . implode(',', array_fill(0, count($docnos), '?')) . ")",
                $docnos
            )->getResultArray();
            if (!empty($draft)) {
                $list = array_map(static fn($r) => trim((string) $r['docno']), $draft);
                throw new \RuntimeException('Nomor dokumen berikut masih ada pada draft input: ' . implode(', ', $list) . '. Selesaikan atau batalkan draft tersebut.');
            }

            // 3. Tulis draft penerimaan barang (status E) hasil kroscek.
            foreach ($docs as $doc) {
                $this->pnmImportInsertDraft($doc, $nama, $now);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Draft penerimaan barang gagal disimpan.');
            }

            // 4. Status E -> F memicu trigger penerimaan barang: dokumen disalin
            //    ke transaksi penerimaan barang, transaksi persediaan (DK = D,
            //    menambah stok) dibentuk, lalu draft dibersihkan.
            foreach ($docs as $doc) {
                $db->table('sc_tmp.pnm_brng_mst')
                    ->where('docno', $doc['docno'])
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update([
                        'status'     => 'F',
                        'updateby'   => $nama,
                        'updatedate' => $now,
                    ]);

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Penyimpanan final dokumen ' . $doc['docno'] . ' gagal pada database.');
                }

                $this->pnmImportVerifyPosted($doc);
            }

            // 5. Bersihkan staging import setelah seluruh dokumen sukses.
            $this->pnmImportDeleteStaging($docnos);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalImportPenerimaanBrg gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Simpan final gagal: ' . $e->getMessage());
        }

        $this->pnmImportSetSessionDocnos([]);

        /* LOG AKTIVITAS : IMPORT FINAL PENERIMAAN BARANG (I.Q.A.6) */
        foreach ($docs as $doc) {
            $this->inventoryLogWrite(
                trim((string) ($doc['docno'] ?? '')),
                'I',
                'I.Q.A.6',
                $this->inventoryLogImportData($doc, 'PENERIMAAN BARANG', 'IMPORT FINAL PENERIMAAN BARANG')
            );
        }

        return redirect()->to($redirect)->with(
            'success',
            'Simpan final berhasil: ' . count($docnos)
                . ' dokumen penerimaan barang telah diposting dan data staging dibersihkan.'
        );
    }

    /** Tulis satu dokumen staging menjadi draft penerimaan barang (status E). */
    private function pnmImportInsertDraft(array $doc, string $nama, string $now): void
    {
        $db = $this->db;

        $db->table('sc_tmp.pnm_brng_mst')->insert([
            'docno'           => $doc['docno'],
            'doctype'         => 'PNMBRG',
            'docdate'         => $doc['docdate'],
            'docref'          => '',
            'cabang'          => $doc['cabang'],
            'pemohon'         => strtoupper($nama),
            'idlocation_from' => $doc['idlocation_from'],
            'status'          => 'E',
            'description'     => $doc['keterangan'],
            'inputby'         => $nama,
            'inputdate'       => $now,
            'idcostcenter'    => $doc['idcostcenter'],
        ]);

        $line = 0;
        foreach ($doc['details'] as $dtl) {
            $line++;
            $db->table('sc_tmp.pnm_brng_dtl')->insert([
                'docno'        => $doc['docno'],
                'doctype'      => 'PNMBRG',
                'docref'       => '',
                'idurut_view'  => $line,
                'idbarang'     => $dtl['idbarang'],
                'nmbarang'     => $dtl['nmbarang'],
                'unit'         => $dtl['unit'],
                'batch'        => $dtl['batch'],
                'idlocation'   => $dtl['idlocation'],
                'idcostcenter' => $dtl['idcostcenter'],
                'idcoa'        => (string) ($dtl['idcoa'] ?? ''),
                'qtystock'     => $dtl['qtystock'],
                'qty'          => $dtl['qty'],
                'val'          => $dtl['val'],
                'valsum'       => $dtl['valsum'],
                'description'  => $dtl['description'],
                'status'       => 'E',
                'inputby'      => $nama,
                'inputdate'    => $now,
                'iduniq'       => hash('sha256', 'PNMIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
            ]);
        }
    }

    /** Verifikasi hasil posting satu dokumen (header, detail, transaksi persediaan). */
    private function pnmImportVerifyPosted(array $doc): void
    {
        $db = $this->db;

        $header = $db->query(
            "SELECT BTRIM(docno) AS docno FROM sc_trx.pnm_brng_mst WHERE BTRIM(docno) = ? LIMIT 1",
            [$doc['docno']]
        )->getRowArray();

        if (empty($header)) {
            throw new \RuntimeException('Dokumen ' . $doc['docno'] . ' tidak terbentuk pada transaksi penerimaan barang.');
        }

        $jumlahDetail = count($doc['details']);

        $rowSimpan = $db->query(
            "SELECT COUNT(*) AS jml FROM sc_trx.pnm_brng_dtl WHERE BTRIM(docno) = ?",
            [$doc['docno']]
        )->getRowArray();
        if ((int) ($rowSimpan['jml'] ?? 0) !== $jumlahDetail) {
            throw new \RuntimeException('Jumlah baris dokumen ' . $doc['docno'] . ' pada transaksi tidak sesuai (seharusnya ' . $jumlahDetail . ' baris).');
        }

        $rowTrx = $db->query(
            "SELECT COUNT(*) AS jml FROM sc_trx.transaction_dt
              WHERE BTRIM(docno) = ? AND BTRIM(doctype) = 'PNMBRG'",
            [$doc['docno']]
        )->getRowArray();
        if ((int) ($rowTrx['jml'] ?? 0) !== $jumlahDetail) {
            throw new \RuntimeException('Transaksi persediaan dokumen ' . $doc['docno'] . ' tidak terbentuk lengkap (seharusnya ' . $jumlahDetail . ' baris).');
        }
    }

    /** Batalkan import: hapus seluruh staging hasil unggahan user ini. */
    public function cancelImportPenerimaanBrg()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('persediaan/trans/import_penerimaan_brg');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $docnos = array_keys($this->pnmImportSessionDocnos());

        try {
            $this->pnmImportDeleteStaging($docnos);
        } catch (\Throwable $e) {
            log_message('error', 'cancelImportPenerimaanBrg gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Gagal membersihkan staging: ' . $e->getMessage());
        }

        $this->pnmImportSetSessionDocnos([]);

        return redirect()->to($redirect)->with('success', 'Data import dibatalkan dan staging dibersihkan.');
    }

    /* ============ HELPER STAGING IMPORT PENERIMAAN BARANG ============ */

    /** Daftar nomor dokumen hasil unggahan terakhir (disimpan di session). */
    private function pnmImportSessionDocnos(): array
    {
        $list = $this->session->get('pnm_import_docnos');
        if (!is_array($list)) {
            return [];
        }

        $out = [];
        foreach ($list as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $out[$docno] = true;
            }
        }

        return $out;
    }

    /** Simpan daftar nomor dokumen hasil unggahan ke session. */
    private function pnmImportSetSessionDocnos(array $docnos): void
    {
        $clean = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $clean[$docno] = $docno;
            }
        }

        $this->session->set('pnm_import_docnos', array_values($clean));
    }

    /**
     * Hapus staging import untuk nomor dokumen tertentu.
     * Detail dihapus lebih dulu (trigger penyeimbang header berjalan per baris),
     * baru kemudian header — termasuk baris header hasil sinkronisasi otomatis.
     */
    private function pnmImportDeleteStaging(array $docnos): void
    {
        $docnos = array_values(array_unique(array_filter(
            array_map(static fn($d) => trim((string) $d), $docnos),
            static fn($d) => $d !== ''
        )));

        if (empty($docnos)) {
            return;
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));

        $this->db->query("DELETE FROM sc_im.pnm_brng_dtl_imp WHERE BTRIM(docno) IN ($in)", $docnos);
        $this->db->query("DELETE FROM sc_im.pnm_brng_mst_imp WHERE BTRIM(docno) IN ($in)", $docnos);
    }

    /** Nomor dokumen yang sudah ada pada transaksi penerimaan barang final. */
    private function pnmImportExistingDocnos(array $docnos): array
    {
        $docnos = array_values(array_unique(array_filter(
            array_map(static fn($d) => trim((string) $d), $docnos),
            static fn($d) => $d !== ''
        )));

        if (empty($docnos)) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($docnos), '?'));
        $bind = array_merge($docnos, $docnos);

        $rows = $this->db->query(
            "SELECT DISTINCT BTRIM(docno) AS docno FROM (
                 SELECT docno FROM sc_trx.pnm_brng_mst WHERE BTRIM(docno) IN ($in)
                 UNION
                 SELECT docno FROM sc_trx.pnm_brng_dtl WHERE BTRIM(docno) IN ($in)
             ) x",
            $bind
        )->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $docno = trim((string) ($row['docno'] ?? ''));
            if ($docno !== '') {
                $out[] = $docno;
            }
        }

        return $out;
    }

    /** Ambil data staging import milik user (dibatasi nomor dokumen hasil unggahan). */
    private function pnmImportLoadStaging(string $nama): array
    {
        $docnos = array_keys($this->pnmImportSessionDocnos());
        if (empty($docnos)) {
            return ['headers' => [], 'details' => []];
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));

        // Tabel staging penerimaan barang tidak memiliki kolom nmcostcenter;
        // nama bagian/cost center diturunkan dari master saat kroscek.
        $headers = $this->db->query(
            "SELECT BTRIM(docno)                    AS docno,
                    BTRIM(COALESCE(doctype, ''))   AS doctype,
                    BTRIM(COALESCE(docdate, ''))   AS docdate,
                    BTRIM(COALESCE(cabang, ''))    AS cabang,
                    BTRIM(COALESCE(pemohon, ''))   AS pemohon,
                    BTRIM(COALESCE(idlocation_from, '')) AS idlocation_from,
                    COALESCE(description, '')      AS description,
                    BTRIM(COALESCE(idcostcenter, '')) AS idcostcenter,
                    COALESCE(total_item, 0)        AS total_item
               FROM sc_im.pnm_brng_mst_imp
              WHERE BTRIM(docno) IN ($in)
              ORDER BY docno",
            $docnos
        )->getResultArray();

        $details = $this->db->query(
            "SELECT BTRIM(docno)                    AS docno,
                    COALESCE(idurut_view, 0)       AS idurut_view,
                    id                            AS id,
                    BTRIM(COALESCE(idbarang, ''))  AS idbarang,
                    BTRIM(COALESCE(nmbarang, ''))  AS nmbarang,
                    BTRIM(COALESCE(unit, ''))      AS unit,
                    BTRIM(COALESCE(batch, ''))     AS batch,
                    BTRIM(COALESCE(idlocation, '')) AS idlocation,
                    BTRIM(COALESCE(idcostcenter, '')) AS idcostcenter,
                    BTRIM(COALESCE(idcoa, ''))     AS idcoa,
                    COALESCE(qty, 0)               AS qty,
                    COALESCE(val, 0)               AS val,
                    COALESCE(valsum, 0)            AS valsum,
                    COALESCE(description, '')      AS description
               FROM sc_im.pnm_brng_dtl_imp
              WHERE BTRIM(docno) IN ($in)
              ORDER BY docno, COALESCE(idurut_view, 0), id",
            $docnos
        )->getResultArray();

        return ['headers' => $headers, 'details' => $details];
    }

    /**
     * Kroscek staging penerimaan barang terhadap transaksi final: duplikat
     * nomor dokumen, periode tutup, kelengkapan master cabang/gudang/bagian/
     * barang, dan kelengkapan COA persediaan & COA biaya yang dipakai trigger
     * posting. Penerimaan menambah stok sehingga stok tidak diperiksa.
     */
    private function pnmImportCrosscheck(array $headers, array $details): array
    {
        if (empty($headers)) {
            return ['docs' => [], 'errors' => [], 'ok' => false];
        }

        $errors = [];

        $docnos  = [];
        $cabangs = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno !== '' && !isset($docnos[$docno])) {
                $docnos[$docno] = $docno;
            }

            $cabang = trim((string) ($header['cabang'] ?? ''));
            if ($cabang !== '') {
                $cabangs[$cabang] = $cabang;
            }
        }
        $cabangs = array_values($cabangs);

        $detailsByDoc = [];
        $kodeBag      = [];
        $kodeBahan    = [];
        foreach ($details as $detail) {
            $docno = trim((string) ($detail['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }
            $detailsByDoc[$docno][] = $detail;

            $bag = trim((string) ($detail['idcostcenter'] ?? ''));
            if ($bag !== '') {
                $kodeBag[$bag] = $bag;
            }
            $idb = trim((string) ($detail['idbarang'] ?? ''));
            if ($idb !== '') {
                $kodeBahan[$idb] = $idb;
            }
        }

        // Gudang penerimaan pada header: pakai idlocation_from header; bila
        // kosong (staging hasil upload versi lama) diturunkan dari detail.
        $gudangTerima = [];
        $kodeGdg      = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }

            $loc = trim((string) ($header['idlocation_from'] ?? ''));
            if ($loc === '' && !empty($detailsByDoc[$docno])) {
                $loc = trim((string) ($detailsByDoc[$docno][0]['idlocation'] ?? ''));
            }

            $gudangTerima[$docno] = $loc;
            if ($loc !== '') {
                $kodeGdg[$loc] = $loc;
            }
        }

        $locMap      = $this->pmkImportLoadLocations(array_values($kodeGdg));
        $ccMap       = $this->pmkImportLoadCostcenters(array_values($kodeBag));
        $itemMap     = $this->pmkImportLoadItems(array_values($kodeBahan));
        $existingMap = array_fill_keys($this->pnmImportExistingDocnos(array_values($docnos)), true);
        $branchMap   = $this->pmkImportLoadBranches($cabangs);

        // Periode tutup per bulan dokumen.
        $closedCache = [];

        $docs = [];

        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }

            $baris = $detailsByDoc[$docno] ?? [];

            $pushErr = static function ($rowNo, string $message) use (&$errors, $docno): void {
                $errors[] = [
                    'row'     => ($rowNo === 0 || $rowNo === null) ? '' : $rowNo,
                    'docno'   => $docno,
                    'message' => $message,
                ];
            };

            if (empty($baris)) {
                $pushErr(0, 'Dokumen tidak memiliki baris detail pada staging.');
            }

            $docdate = trim((string) ($header['docdate'] ?? ''));
            $cabang  = trim((string) ($header['cabang'] ?? ''));
            $gudang  = trim((string) ($gudangTerima[$docno] ?? ''));
            $bagHdr  = trim((string) ($header['idcostcenter'] ?? ''));

            // Tanggal staging disimpan apa adanya dalam format dd-mm-yyyy
            // (sama seperti penyimpanan dokumen manual), bukan diubah ke Y-m-d.
            $periode = '';
            if ($docdate === '') {
                $pushErr(0, 'Tanggal dokumen kosong. Format tanggal yang benar: dd-mm-yyyy.');
            } elseif (
                !preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $docdate, $mDate)
                || !checkdate((int) $mDate[2], (int) $mDate[1], (int) $mDate[3])
            ) {
                $pushErr(0, 'Tanggal dokumen "' . $docdate . '" tidak valid. Gunakan format dd-mm-yyyy.');
            } else {
                $periode = substr($mDate[3], 2, 2) . $mDate[2];
            }

            if ($cabang === '' || !isset($branchMap[$cabang])) {
                $pushErr(0, 'Kode job/cabang "' . $cabang . '" tidak terdaftar pada master cabang.');
            }

            if ($gudang === '' || !isset($locMap[$gudang])) {
                $pushErr(0, 'Gudang penerimaan "' . $gudang . '" tidak terdaftar pada master lokasi.');
            }

            if ($bagHdr !== '' && !isset($ccMap[$bagHdr])) {
                $pushErr(0, 'Bagian/cost center header "' . $bagHdr . '" tidak terdaftar pada master cost center.');
            }

            $closed = false;
            if ($periode !== '') {
                if (!array_key_exists($periode, $closedCache)) {
                    $rowPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();
                    $closedCache[$periode] = !empty($rowPeriode)
                        && strtoupper(trim((string) ($rowPeriode['flagproses'] ?? ''))) === 'TUTUP';
                }
                $closed = $closedCache[$periode];
                if ($closed) {
                    $pushErr(0, 'Periode ' . $periode . ' sudah ditutup sehingga dokumen tidak dapat diproses.');
                }
            }

            $exists = isset($existingMap[$docno]);
            if ($exists) {
                $pushErr(0, 'Nomor dokumen sudah ada pada transaksi penerimaan barang.');
            }

            $totalItem = (int) ($header['total_item'] ?? 0);
            if ($totalItem > 0 && $totalItem !== count($baris)) {
                $pushErr(0, 'Jumlah baris staging (' . count($baris) . ') tidak sesuai total item header (' . $totalItem . ').');
            }

            $detailValid   = [];
            $totalQtyDoc   = 0.0;
            $totalNilaiDoc = 0.0;
            $line          = 0;

            foreach ($baris as $row) {
                $line++;

                $idbarang = trim((string) ($row['idbarang'] ?? ''));
                $nmbarang = trim((string) ($row['nmbarang'] ?? ''));
                $unit     = trim((string) ($row['unit'] ?? ''));
                $bag      = trim((string) ($row['idcostcenter'] ?? ''));
                $dtlLoc   = trim((string) ($row['idlocation'] ?? ''));
                $batch    = trim((string) ($row['batch'] ?? ''));
                $ket      = trim((string) ($row['description'] ?? ''));
                $qty      = (float) ($row['qty'] ?? 0);
                $val      = (float) ($row['val'] ?? 0);
                $valsumIn = (float) ($row['valsum'] ?? 0);

                $rowNo = (int) ($row['idurut_view'] ?? 0);
                if ($rowNo <= 0) {
                    $rowNo = $line;
                }

                if ($idbarang === '') {
                    $pushErr($rowNo, 'Baris ' . $line . ' : kode barang kosong.');
                    continue;
                }

                $item = $itemMap[$idbarang] ?? null;
                if ($item === null) {
                    $pushErr($rowNo, 'Baris ' . $line . ' : kode barang ' . $idbarang . ' tidak terdaftar pada master barang.');
                    continue;
                }

                $coaPersediaan = trim((string) ($item['ppersediaan'] ?? ''));
                if ($coaPersediaan === '') {
                    $pushErr($rowNo, 'Baris ' . $line . ' : COA persediaan barang ' . $idbarang . ' belum diisi.');
                }

                if ($bag === '') {
                    $pushErr($rowNo, 'Baris ' . $line . ' : bagian/cost center kosong.');
                } elseif (!isset($ccMap[$bag])) {
                    $pushErr($rowNo, 'Baris ' . $line . ' : bagian/cost center ' . $bag . ' tidak terdaftar.');
                } else {
                    $coaBiaya = trim((string) ($ccMap[$bag]['pbiaya'] ?? $ccMap[$bag]['idcoa'] ?? ''));
                    if ($coaBiaya === '') {
                        $pushErr($rowNo, 'Baris ' . $line . ' : COA biaya bagian ' . $bag . ' belum diisi.');
                    }
                }

                if ($dtlLoc === '') {
                    $pushErr($rowNo, 'Baris ' . $line . ' : gudang barang kosong.');
                } elseif (!isset($locMap[$dtlLoc])) {
                    $pushErr($rowNo, 'Baris ' . $line . ' : gudang ' . $dtlLoc . ' tidak terdaftar.');
                }

                if ($unit === '') {
                    $pushErr($rowNo, 'Baris ' . $line . ' : satuan barang kosong.');
                }
                if ($qty <= 0) {
                    $pushErr($rowNo, 'Baris ' . $line . ' : qty harus lebih besar dari 0.');
                }
                // Penerimaan barang mengikuti input manual: baris koreksi /
                // selisih konversi boleh bernilai 0, hanya nilai negatif yang
                // ditolak.
                if ($val < 0) {
                    $pushErr($rowNo, 'Baris ' . $line . ' : harga satuan tidak boleh negatif.');
                }

                // Nilai dari file diutamakan (presisi 4 desimal). Nilai tidak
                // boleh dihitung ulang bulat 2 desimal karena baris bernilai
                // kecil (0,0057) akan berubah menjadi 0 setelah harga 0,0001
                // dibulatkan.
                $valsum = $valsumIn > 0 ? round($valsumIn, 4) : round($qty * $val, 4);
                if ($val <= 0 && $qty > 0 && $valsum > 0) {
                    $val = round($valsum / $qty, 4);
                }
                $totalQtyDoc   += $qty;
                $totalNilaiDoc += $valsum;

                $detailValid[] = [
                    'idbarang'     => $idbarang,
                    'nmbarang'     => $nmbarang,
                    'unit'         => $unit,
                    'batch'        => $batch,
                    'idlocation'   => $dtlLoc !== '' ? $dtlLoc : $gudang,
                    'idcostcenter' => $bag,
                    'nmcostcenter' => trim((string) ($ccMap[$bag]['nmcostcenter'] ?? '')),
                    'idcoa'        => $coaPersediaan,
                    'qtystock'     => 0,
                    'qty'          => $qty,
                    'val'          => $val,
                    'valsum'       => $valsum,
                    'description'  => $ket,
                ];
            }

            // Bagian header boleh kosong pada staging lama: turunkan dari baris
            // detail pertama agar tampilan kroscek tetap informatif.
            $bagRef = $bagHdr;
            if ($bagRef === '' && !empty($detailValid)) {
                $bagRef = trim((string) ($detailValid[0]['idcostcenter'] ?? ''));
            }

            $docs[] = [
                'docno'           => $docno,
                'docdate'         => $docdate,
                'cabang'          => $cabang,
                'nmbranch'        => $branchMap[$cabang] ?? '',
                'idlocation_from' => $gudang,
                'nmlocation_from' => trim((string) ($locMap[$gudang]['nmlocation'] ?? '')),
                'idcostcenter'    => $bagRef,
                'nmcostcenter'    => trim((string) ($ccMap[$bagRef]['nmcostcenter'] ?? '')),
                'keterangan'      => trim((string) ($header['description'] ?? '')),
                'details'         => $detailValid,
                'detail_count'    => count($detailValid),
                'total_qty'       => round($totalQtyDoc, 2),
                'total_nilai'     => round($totalNilaiDoc, 4),
                'exists'          => $exists,
                'closed'          => $closed,
                // Penerimaan barang selalu menambah stok sehingga tidak ada
                // validasi ketersediaan stok seperti pada pemakaian barang.
                'stock_ok'        => true,
            ];
        }

        return ['docs' => $docs, 'errors' => $errors, 'ok' => empty($errors)];
    }

    /* ===== PMK IMPORT END ===== */

    /* =========================================================
     * IMPORT TRANSFER ANTAR LOKASI (I.Q.A.2)
     *
     * Alur kerja (mengikuti pola Import Jurnal Umum Perkiraan dan
     * Import Pemakaian Barang):
     *   1. Unggah file  -> validasi baris -> staging import
     *                      (sc_im.transfer_location_mst_imp /
     *                       sc_im.transfer_location_dtl_imp).
     *   2. Kroscek      -> duplikat nomor dokumen pada transaksi final,
     *                      draft yang masih aktif, periode tutup,
     *                      kelengkapan master gudang/barang/satuan,
     *                      dan ketersediaan stok gudang asal.
     *   3. Simpan final -> menulis draft transfer antar lokasi (status E)
     *                      ke sc_tmp.transfer_location_mst / _dtl, lalu
     *                      status diubah menjadi F sehingga trigger yang
     *                      sudah ada memposting dokumen ke sc_trx dan
     *                      membentuk transaksi persediaan. Staging import
     *                      dibersihkan setelah seluruh dokumen sukses.
     * ========================================================= */

    /** Halaman import Transfer Antar Lokasi (unggah, kroscek, simpan final). */
    public function import_transfer_lokasi()
    {
        $data['title'] = 'Import Transfer Antar Lokasi';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu     = 'I.Q.A.2';
        $versirelease = 'I.Q.A.2/01';
        $releasedate  = date('2025-04-12 00:00:00');

        $versidb          = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x                = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x']        = $x['rows'];
        $data['y']        = $x['res'];
        $data['t']        = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version']  = $versidb;
        $data['nama']     = $nama;

        $role              = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $stagingReady = $this->tlImportStagingReady();
        $data['stagingReady'] = $stagingReady;

        $staging    = $this->tlImportLoadStaging($nama);
        $crosscheck = $this->tlImportCrosscheck($staging['headers'], $staging['details']);

        $message = '';
        $success = $this->session->getFlashdata('success');
        $error   = $this->session->getFlashdata('error');
        if (!empty($success)) $message .= "<div class='alert alert-success'>" . $success . "</div>";
        if (!empty($error))   $message .= "<div class='alert alert-danger'>" . $error . "</div>";

        $flashErrors = $this->session->getFlashdata('tl_import_errors');

        $data['message']      = $message;
        $data['docs']         = $crosscheck['docs'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors)
            ? $flashErrors
            : $crosscheck['errors'];
        $data['canSave']      = ($crosscheck['ok'] && !empty($crosscheck['docs']));

        $totalQty    = 0;
        $totalNilai  = 0;
        $totalDetail = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalQty    += (float) ($doc['total_qty'] ?? 0);
            $totalNilai  += (float) ($doc['total_nilai'] ?? 0);
            $totalDetail += count($doc['details'] ?? []);
        }
        $data['totalQty']    = $totalQty;
        $data['totalNilai']  = $totalNilai;
        $data['totalDetail'] = $totalDetail;

        return $this->template->render('persediaan/transferlocation/v_import_transfer_location', $data);
    }

    /**
     * Unduh template import Transfer Antar Lokasi.
     * File template statis diambil dari
     * assets/files/template_import_jaccounting/template_import_transfer_lokasi.xlsx.
     */
    public function templateImportTransferLokasi()
    {
        $fileName = 'template_import_transfer_lokasi.xlsx';
        $path     = FCPATH . 'assets/files/template_import_jaccounting/' . $fileName;

        if (!is_file($path)) {
            log_message('error', 'Template import Transfer Antar Lokasi tidak ditemukan: {path}', ['path' => $path]);

            return redirect()->to(base_url('persediaan/trans/import_transfer_lokasi'))
                ->with('error', 'File template import tidak ditemukan pada server. Hubungi administrator.');
        }

        return $this->response->download($path, null, true)->setFileName($fileName);
    }

    /** Cek ketersediaan tabel staging import transfer antar lokasi. */
    private function tlImportStagingReady(): bool
    {
        try {
            $row = $this->db->query(
                "SELECT COUNT(*) AS jml
                   FROM information_schema.tables
                  WHERE table_schema = 'sc_im'
                    AND table_name IN ('transfer_location_mst_imp', 'transfer_location_dtl_imp')"
            )->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'tlImportStagingReady gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return false;
        }

        return (int) ($row['jml'] ?? 0) === 2;
    }

    /** Pesan error yang aman ditampilkan (tanpa nama tabel/skema database). */
    private function tlImportSafeError(\Throwable $e): string
    {
        $msg = trim($e->getMessage());
        if ($msg === '') {
            return 'Terjadi kesalahan pada proses import. Silakan hubungi administrator.';
        }

        if (stripos($msg, 'duplicate key') !== false || stripos($msg, 'unique constraint') !== false) {
            return 'Nomor dokumen sudah dipakai pada data staging atau transaksi. Periksa kembali NOBUKTI pada file import.';
        }

        $msg = preg_replace('/\bsc_(im|tmp|trx|mst)\.[a-z0-9_]+/i', 'data terkait', $msg);
        $msg = preg_replace('/\bsc_(im|tmp|trx|mst)\b/i', 'data terkait', $msg);

        return $msg;
    }

    /**
     * Unggah file import: baca file, validasi baris, lalu tulis ke staging
     * import (header + detail). Belum menyentuh transaksi transfer.
     */
    public function prosesImportTransferLokasi()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('persediaan/trans/import_transfer_lokasi');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->tlImportStagingReady()) {
            return redirect()->to($redirect)
                ->with('error', 'Tabel staging import belum tersedia. Jalankan script sql/create_transfer_location_import_staging.sql terlebih dahulu.');
        }

        $file = $this->request->getFile('file_import');
        if (!$file || !$file->isValid()) {
            return redirect()->to($redirect)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return redirect()->to($redirect)->with('error', 'Format file harus XLSX, XLS, atau CSV.');
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_transfer_lokasi/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama);
        $newName  = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportTransferLokasi gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->tlImportReadRows($path);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportTransferLokasi gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $this->tlImportSafeError($e));
        }
        @unlink($path);

        $parsed = $this->tlImportParseRows($rows);

        if (!empty($parsed['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid. Perbaiki file lalu unggah ulang.')
                ->with('tl_import_errors', $parsed['errors']);
        }

        if (empty($parsed['docs'])) {
            return redirect()->to($redirect)->with('error', 'Tidak ada dokumen valid pada file. Periksa kembali isi template import.');
        }

        $docs   = array_values($parsed['docs']);
        $docnos = [];
        foreach ($docs as $doc) {
            $docnos[] = $doc['docno'];
        }

        $db   = $this->db;
        $now  = date('Y-m-d H:i:s');
        $lama = array_keys($this->tlImportSessionDocnos());

        $db->transBegin();

        try {
            // Bersihkan staging hasil upload sebelumnya milik user ini.
            $this->tlImportDeleteStaging(array_merge($lama, $docnos));
            $this->tlImportPurgeStagingForUser($nama);
            $this->tlImportWriteStaging($docs, $nama, $now);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportTransferLokasi gagal menulis staging: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $this->tlImportSafeError($e));
        }

        $this->tlImportSetSessionDocnos($docnos);

        return redirect()->to($redirect)->with(
            'success',
            'Upload berhasil: ' . count($docnos) . ' dokumen masuk staging. Periksa hasil kroscek sebelum simpan final.'
        );
    }

    /** Tulis dokumen hasil parsing ke staging import (dipanggil dalam transaksi). */
    private function tlImportWriteStaging(array $docs, string $nama, string $now): void
    {
        $db = $this->db;

        $detailRows = [];
        foreach ($docs as $doc) {
            $line = 0;
            foreach ($doc['details'] as $dtl) {
                $line++;
                $detailRows[] = [
                    'docno'             => $doc['docno'],
                    'doctype'           => 'TRFWHS',
                    'docref'            => '',
                    'idurut_view'       => $line,
                    'idbarang'          => $dtl['idbarang'],
                    'nmbarang'          => $dtl['nmbarang'],
                    'unit'              => $dtl['unit'],
                    'unit_default'      => $dtl['unit_default'],
                    'conversion_factor' => $dtl['conversion_factor'],
                    'qty'               => $dtl['qty'],
                    'qty_base'          => $dtl['qty_base'],
                    'qtystock'          => $dtl['qtystock'],
                    'batch'             => $dtl['batch'],
                    'description'       => $dtl['description'],
                    'status'            => 'E',
                    'val'               => $dtl['val'],
                    'valsum'            => $dtl['valsum'],
                    'inputby'           => $nama,
                    'inputdate'         => $now,
                    'iduniq'            => hash('sha256', 'TLIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
                ];
            }
        }

        foreach ($docs as $doc) {
            $db->table('sc_im.transfer_location_mst_imp')->insert([
                'docno'              => $doc['docno'],
                'doctype'            => 'TRFWHS',
                'docdate'            => $doc['docdate'],
                'docref'             => '',
                'cabang'             => $doc['cabang'],
                'cabang_sent'        => $doc['cabang'],
                'pemohon'            => strtoupper($nama),
                'estpakai'           => '',
                'idlocation_from'    => $doc['idlocation_from'],
                'idlocation_to'      => $doc['idlocation_to'],
                'idlocation_transit' => '',
                'status'             => 'E',
                'description'        => $doc['keterangan'],
                'inputby'            => $nama,
                'inputdate'          => $now,
                'total_item'         => count($doc['details']),
            ]);
        }

        foreach (array_chunk($detailRows, 200) as $chunk) {
            $db->table('sc_im.transfer_location_dtl_imp')->insertBatch($chunk);
        }
    }

    /**
     * Simpan final: kroscek ulang staging, tulis draft transfer antar lokasi,
     * posting melalui perubahan status E -> F (trigger database), verifikasi
     * hasil transaksi, lalu bersihkan staging import.
     */
    public function simpanFinalImportTransferLokasi()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('persediaan/trans/import_transfer_lokasi');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->tlImportStagingReady()) {
            return redirect()->to($redirect)
                ->with('error', 'Tabel staging import belum tersedia. Jalankan script sql/create_transfer_location_import_staging.sql terlebih dahulu.');
        }

        $staging = $this->tlImportLoadStaging($nama);
        if (empty($staging['headers'])) {
            return redirect()->to($redirect)
                ->with('error', 'Tidak ada data import yang siap disimpan. Silakan unggah file terlebih dahulu.');
        }

        $crosscheck = $this->tlImportCrosscheck($staging['headers'], $staging['details']);
        if (!$crosscheck['ok']) {
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada temuan pada hasil kroscek.')
                ->with('tl_import_errors', $crosscheck['errors']);
        }

        $docs   = $crosscheck['docs'];
        $docnos = [];
        foreach ($docs as $doc) {
            $docnos[] = $doc['docno'];
        }

        $db  = $this->db;
        $now = date('Y-m-d H:i:s');
        $db->transBegin();

        try {
            // 1. Pastikan nomor dokumen belum dipakai transaksi final.
            $duplikat = $this->tlImportExistingDocnos($docnos);
            if (!empty($duplikat)) {
                throw new \RuntimeException('Nomor dokumen berikut sudah ada pada transaksi transfer antar lokasi: ' . implode(', ', $duplikat) . '.');
            }

            // 2. Pastikan tidak ada draft input dengan nomor yang sama.
            $draft = $this->tlImportDraftDocnos($docnos);
            if (!empty($draft)) {
                throw new \RuntimeException('Nomor dokumen berikut masih ada pada draft input: ' . implode(', ', $draft) . '. Selesaikan atau batalkan draft tersebut.');
            }

            // 3. Tulis draft transfer antar lokasi (status E).
            foreach ($docs as $doc) {
                $db->table('sc_tmp.transfer_location_dtl')
                    ->where('docno', $doc['docno'])
                    ->where('inputby', $nama)
                    ->delete();
                $db->table('sc_tmp.transfer_location_mst')
                    ->where('docno', $doc['docno'])
                    ->where('inputby', $nama)
                    ->delete();

                $this->tlImportInsertDraft($doc, $nama, $now);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Draft transfer antar lokasi gagal disimpan.');
            }

            // 4. Status E -> F memicu trigger sc_tmp.tr_tmp_transfer_location_mst:
            //    dokumen disalin ke sc_trx.transfer_location_mst / _dtl, lalu
            //    detail membentuk transaksi persediaan (transaction_dt) dan
            //    draft sc_tmp dibersihkan oleh trigger.
            foreach ($docs as $doc) {
                $db->table('sc_tmp.transfer_location_mst')
                    ->where('docno', $doc['docno'])
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update([
                        'status'     => 'F',
                        'updateby'   => $nama,
                        'updatedate' => $now,
                    ]);

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Penyimpanan final dokumen ' . $doc['docno'] . ' gagal pada database.');
                }

                $this->tlImportVerifyPosted($doc);
            }

            // 5. Bersihkan staging import setelah seluruh dokumen sukses.
            $this->tlImportDeleteStaging($docnos);
            $this->tlImportPurgeStagingForUser($nama);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalImportTransferLokasi gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Simpan final gagal: ' . $this->tlImportSafeError($e));
        }

        $this->tlImportSetSessionDocnos([]);

        /* LOG AKTIVITAS : IMPORT FINAL TRANSFER ANTAR LOKASI (I.Q.A.2) */
        foreach ($docs as $doc) {
            $this->inventoryLogWrite(
                trim((string) ($doc['docno'] ?? '')),
                'I',
                'I.Q.A.2',
                $this->inventoryLogImportData($doc, 'TRANSFER ANTAR LOKASI', 'IMPORT FINAL TRANSFER ANTAR LOKASI')
            );
        }

        return redirect()->to($redirect)->with(
            'success',
            'Simpan final berhasil: ' . count($docnos)
                . ' dokumen transfer antar lokasi telah diposting dan data staging dibersihkan.'
        );
    }

    /** Tulis satu dokumen staging menjadi draft transfer antar lokasi (status E). */
    private function tlImportInsertDraft(array $doc, string $nama, string $now): void
    {
        $db = $this->db;

        $db->table('sc_tmp.transfer_location_mst')->insert([
            'docno'              => $doc['docno'],
            'doctype'            => 'TRFWHS',
            'docdate'            => $doc['docdate'],
            'docref'             => '',
            'cabang'             => $doc['cabang'],
            'cabang_sent'        => $doc['cabang'],
            'pemohon'            => strtoupper($nama),
            'estpakai'           => '',
            'idlocation_from'    => $doc['idlocation_from'],
            'idlocation_to'      => $doc['idlocation_to'],
            'idlocation_transit' => '',
            'status'             => 'E',
            'description'        => $doc['keterangan'],
            'inputby'            => $nama,
            'inputdate'          => $now,
            'docnotmp'           => null,
        ]);

        $line = 0;
        foreach ($doc['details'] as $dtl) {
            $line++;
            $db->table('sc_tmp.transfer_location_dtl')->insert([
                'docno'             => $doc['docno'],
                'doctype'           => 'TRFWHS',
                'docref'            => '',
                'idurut_view'       => $line,
                'idbarang'          => $dtl['idbarang'],
                'nmbarang'          => $dtl['nmbarang'],
                'unit'              => $dtl['unit'],
                'unit_default'      => $dtl['unit_default'],
                'conversion_factor' => $dtl['conversion_factor'],
                'qty'               => $dtl['qty'],
                'qty_base'          => $dtl['qty_base'],
                'qtystock'          => $dtl['qtystock'],
                'batch'             => $dtl['batch'],
                'lotno'             => '',
                'val'               => $dtl['val'],
                'valsum'            => $dtl['valsum'],
                'description'       => $dtl['description'],
                'status'            => 'E',
                'inputby'           => $nama,
                'inputdate'         => $now,
                'docnotmp'          => null,
                'iduniq'            => hash('sha256', 'TLFINAL|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
            ]);
        }
    }

    /** Verifikasi hasil posting satu dokumen (header, detail, transaksi persediaan). */
    private function tlImportVerifyPosted(array $doc): void
    {
        $db = $this->db;

        $header = $db->query(
            "SELECT BTRIM(docno) AS docno FROM sc_trx.transfer_location_mst WHERE BTRIM(docno) = ? LIMIT 1",
            [$doc['docno']]
        )->getRowArray();

        if (empty($header)) {
            throw new \RuntimeException('Dokumen ' . $doc['docno'] . ' tidak terbentuk pada transaksi transfer antar lokasi. '
                . 'Kemungkinan nomor bukti sudah dipakai sehingga sistem membuat nomor baru.');
        }

        $jumlahDetail = count($doc['details']);

        $rowDtl = $db->query(
            "SELECT COUNT(*) AS jml FROM sc_trx.transfer_location_dtl WHERE BTRIM(docno) = ?",
            [$doc['docno']]
        )->getRowArray();
        if ((int) ($rowDtl['jml'] ?? 0) !== $jumlahDetail) {
            throw new \RuntimeException('Jumlah baris dokumen ' . $doc['docno'] . ' pada transaksi tidak sesuai (seharusnya ' . $jumlahDetail . ' baris).');
        }

        // Setiap baris transfer membentuk 2 transaksi persediaan (OUT gudang asal
        // dan IN gudang tujuan) melalui trigger sc_trx.
        $rowTrx = $db->query(
            "SELECT COUNT(*) AS jml FROM sc_trx.transaction_dt WHERE BTRIM(docno) = ?",
            [$doc['docno']]
        )->getRowArray();
        if ((int) ($rowTrx['jml'] ?? 0) !== ($jumlahDetail * 2)) {
            throw new \RuntimeException('Transaksi persediaan dokumen ' . $doc['docno'] . ' tidak terbentuk lengkap (seharusnya ' . ($jumlahDetail * 2) . ' baris).');
        }
    }

    /** Batalkan import: hapus seluruh staging hasil unggahan user ini. */
    public function cancelImportTransferLokasi()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('persediaan/trans/import_transfer_lokasi');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $docnos = array_keys($this->tlImportSessionDocnos());

        try {
            $this->tlImportDeleteStaging($docnos);
            $this->tlImportPurgeStagingForUser($nama);
        } catch (\Throwable $e) {
            log_message('error', 'cancelImportTransferLokasi gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Gagal membersihkan staging: ' . $this->tlImportSafeError($e));
        }

        $this->tlImportSetSessionDocnos([]);

        return redirect()->to($redirect)->with('success', 'Data import dibatalkan dan staging dibersihkan.');
    }

    /* ============ HELPER STAGING IMPORT TRANSFER ANTAR LOKASI ============ */

    /** Daftar nomor dokumen hasil unggahan terakhir (disimpan di session). */
    private function tlImportSessionDocnos(): array
    {
        $list = $this->session->get('tl_import_docnos');
        if (!is_array($list)) {
            return [];
        }

        $out = [];
        foreach ($list as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $out[$docno] = true;
            }
        }

        return $out;
    }

    /** Simpan daftar nomor dokumen hasil unggahan ke session. */
    private function tlImportSetSessionDocnos(array $docnos): void
    {
        $clean = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $clean[$docno] = $docno;
            }
        }

        $this->session->set('tl_import_docnos', array_values($clean));
    }

    /** Hapus staging import untuk nomor dokumen tertentu (detail lebih dulu). */
    private function tlImportDeleteStaging(array $docnos): void
    {
        $docnos = array_values(array_unique(array_filter(
            array_map(static fn($d) => trim((string) $d), $docnos),
            static fn($d) => $d !== ''
        )));

        if (empty($docnos)) {
            return;
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));

        $this->db->query("DELETE FROM sc_im.transfer_location_dtl_imp WHERE BTRIM(docno) IN ($in)", $docnos);
        $this->db->query("DELETE FROM sc_im.transfer_location_mst_imp WHERE BTRIM(docno) IN ($in)", $docnos);
    }

    /** Hapus seluruh staging import milik satu user (dipakai saat unggah ulang/batal/final). */
    private function tlImportPurgeStagingForUser(string $nama): void
    {
        $nama = trim($nama);
        if ($nama === '') {
            return;
        }

        $this->db->query("DELETE FROM sc_im.transfer_location_dtl_imp WHERE BTRIM(inputby) = ?", [$nama]);
        $this->db->query("DELETE FROM sc_im.transfer_location_mst_imp WHERE BTRIM(inputby) = ?", [$nama]);
    }

    /** Nomor dokumen yang sudah ada pada transaksi transfer antar lokasi final. */
    private function tlImportExistingDocnos(array $docnos): array
    {
        $docnos = array_values(array_unique(array_filter(
            array_map(static fn($d) => trim((string) $d), $docnos),
            static fn($d) => $d !== ''
        )));

        if (empty($docnos)) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($docnos), '?'));
        $bind = array_merge($docnos, $docnos);

        $rows = $this->db->query(
            "SELECT DISTINCT BTRIM(docno) AS docno FROM (
                 SELECT docno FROM sc_trx.transfer_location_mst WHERE BTRIM(docno) IN ($in)
                 UNION
                 SELECT docno FROM sc_trx.transfer_location_dtl WHERE BTRIM(docno) IN ($in)
             ) x",
            $bind
        )->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $docno = trim((string) ($row['docno'] ?? ''));
            if ($docno !== '') {
                $out[] = $docno;
            }
        }

        return $out;
    }

    /** Nomor dokumen yang masih dipakai draft input (sc_tmp) oleh user mana pun. */
    private function tlImportDraftDocnos(array $docnos): array
    {
        $docnos = array_values(array_unique(array_filter(
            array_map(static fn($d) => trim((string) $d), $docnos),
            static fn($d) => $d !== ''
        )));

        if (empty($docnos)) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($docnos), '?'));
        $rows = $this->db->query(
            "SELECT DISTINCT BTRIM(docno) AS docno
               FROM sc_tmp.transfer_location_mst
              WHERE BTRIM(docno) IN ($in)",
            $docnos
        )->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $docno = trim((string) ($row['docno'] ?? ''));
            if ($docno !== '') {
                $out[] = $docno;
            }
        }

        return $out;
    }

    /* ============ HELPER PARSING FILE IMPORT TRANSFER ANTAR LOKASI ============ */

    /** Ambil data staging import milik user (dibatasi nomor dokumen hasil unggahan). */
    private function tlImportLoadStaging(string $nama): array
    {
        if (!$this->tlImportStagingReady()) {
            return ['headers' => [], 'details' => []];
        }

        $docnos = array_keys($this->tlImportSessionDocnos());
        if (empty($docnos)) {
            return ['headers' => [], 'details' => []];
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));

        $headers = $this->db->query(
            "SELECT BTRIM(docno)                          AS docno,
                    BTRIM(COALESCE(doctype, ''))          AS doctype,
                    BTRIM(COALESCE(docdate, ''))          AS docdate,
                    BTRIM(COALESCE(cabang, ''))           AS cabang,
                    BTRIM(COALESCE(cabang_sent, ''))      AS cabang_sent,
                    BTRIM(COALESCE(pemohon, ''))          AS pemohon,
                    BTRIM(COALESCE(idlocation_from, ''))  AS idlocation_from,
                    BTRIM(COALESCE(idlocation_to, ''))    AS idlocation_to,
                    BTRIM(COALESCE(idlocation_transit, '')) AS idlocation_transit,
                    COALESCE(description, '')             AS description,
                    COALESCE(total_item, 0)               AS total_item
               FROM sc_im.transfer_location_mst_imp
              WHERE BTRIM(docno) IN ($in)
                AND BTRIM(inputby) = ?
              ORDER BY docno",
            array_merge($docnos, [$nama])
        )->getResultArray();

        $details = $this->db->query(
            "SELECT BTRIM(docno)                            AS docno,
                    COALESCE(idurut_view, 0)                 AS idurut_view,
                    id                                       AS id,
                    BTRIM(COALESCE(idbarang, ''))            AS idbarang,
                    BTRIM(COALESCE(nmbarang, ''))            AS nmbarang,
                    BTRIM(COALESCE(unit, ''))                AS unit,
                    BTRIM(COALESCE(unit_default, ''))        AS unit_default,
                    COALESCE(conversion_factor, 1)           AS conversion_factor,
                    COALESCE(qty, 0)                         AS qty,
                    COALESCE(qty_base, 0)                    AS qty_base,
                    COALESCE(qtystock, 0)                    AS qtystock,
                    BTRIM(COALESCE(batch, ''))               AS batch,
                    COALESCE(val, 0)                         AS val,
                    COALESCE(valsum, 0)                      AS valsum,
                    COALESCE(description, '')                AS description
               FROM sc_im.transfer_location_dtl_imp
              WHERE BTRIM(docno) IN ($in)
                AND BTRIM(inputby) = ?
              ORDER BY docno, COALESCE(idurut_view, 0), id",
            array_merge($docnos, [$nama])
        )->getResultArray();

        return ['headers' => $headers, 'details' => $details];
    }

    /** Kontrak kolom template import (label baris judul file Excel). */
    private function tlImportColumnMap(): array
    {
        return [
            'CABANG'            => 'cabang',
            'NOBUKTI'           => 'docno',
            'TANGGALTRL'        => 'tanggal',
            'GUDANGASAL'        => 'gudang_asal',
            'GUDANGTUJUAN'      => 'gudang_tujuan',
            'KETERANGANHEADER'  => 'keterangan_header',
            'IDBARANG'          => 'idbarang',
            'NAMABARANG'        => 'nmbarang',
            'BATCHSPEC'         => 'batch',
            'QTYSENT'           => 'qty',
            'SATUAN'            => 'satuan',
            'KETERANGANDETAIL'  => 'keterangan_detail',
        ];
    }

    /**
     * Baca file import: pilih sheet yang memuat baris judul template
     * (NOBUKTI + IDBARANG + GUDANG ASAL), karena file bisa memiliki lebih
     * dari satu sheet.
     */
    private function tlImportReadRows(string $path): array
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($ext === 'csv') {
            $rows = [];
            if (($handle = fopen($path, 'r')) !== false) {
                while (($data = fgetcsv($handle, 0, ',')) !== false) {
                    $rows[] = $data;
                }
                fclose($handle);
            }

            return $rows;
        }

        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            throw new \RuntimeException('Library pembaca Excel (PhpSpreadsheet) tidak tersedia pada server.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $fallback    = [];

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            // Nilai mentah (formatData = false) dipakai agar kode gudang/barang
            // yang selnya berformat tanggal tidak berubah menjadi tanggal.
            // Kolom TANGGAL TRL tetap terbaca karena pmkImportParseDate()
            // menangani serial tanggal Excel.
            $rows = $sheet->toArray(null, true, false, false);
            if ($index === 0) {
                $fallback = $rows;
            }

            foreach (array_slice($rows, 0, 10) as $row) {
                $cells = array_map([$this, 'pmkImportLabel'], (array) $row);
                if (in_array('NOBUKTI', $cells, true)
                    && in_array('IDBARANG', $cells, true)
                    && in_array('GUDANGASAL', $cells, true)
                ) {
                    return $rows;
                }
            }
        }

        return $fallback;
    }

    /**
     * Terjemahkan isi kolom CABANG menjadi kode cabang.
     * Urutan: kode persis -> nama persis -> awalan nama (mis. "PLANT") ->
     * cabang default user yang login.
     */
    private function tlImportResolveBranch(string $raw, array $branchMap, string $sessionBranch): array
    {
        $raw = strtoupper(trim($raw));
        $sessionBranch = trim($sessionBranch);

        if ($raw === '') {
            return $sessionBranch !== '' ? [$sessionBranch, ''] : ['', 'CABANG wajib diisi.'];
        }
        if (isset($branchMap['by_id'][$raw])) return [$raw, ''];
        if (isset($branchMap['by_name'][$raw])) return [$branchMap['by_name'][$raw], ''];

        $candidates = [];
        foreach ($branchMap['by_name'] as $name => $id) {
            if ($name !== '' && str_starts_with($name, $raw)) $candidates[$id] = $id;
        }
        if (count($candidates) === 1) return [reset($candidates), ''];
        if (count($candidates) > 1) {
            if ($sessionBranch !== '' && isset($candidates[$sessionBranch])) return [$sessionBranch, ''];
            return [reset($candidates), ''];
        }

        return ['', 'CABANG "' . $raw . '" tidak terdaftar pada master cabang.'];
    }

    /**
     * Cabang dokumen: bila kolom CABANG berisi cabang induk (mis. 01) sedangkan
     * gudang asal berada pada cabang turunannya (mis. 01.01 / PLANT I), maka
     * cabang gudang asal yang dipakai agar dokumen konsisten dengan input
     * manual dan tetap terlihat pada daftar transfer sesuai scope cabang user.
     */
    private function tlImportEffectiveCabang(string $cabang, array $locations, string $gudangAsal): string
    {
        $cabang = trim($cabang);
        if ($cabang === '') {
            return '';
        }

        $locBranch = trim((string) ($locations[$gudangAsal]['idbranchjob'] ?? ''));
        if ($locBranch !== '' && $locBranch !== $cabang && str_starts_with($locBranch, $cabang . '.')) {
            return $locBranch;
        }

        return $cabang;
    }

    /**
     * Baca baris file import menjadi dokumen transfer antar lokasi
     * (header + detail) sekaligus memvalidasi master cabang, gudang, barang,
     * satuan, tanggal, dan qty.
     */
    private function tlImportParseRows(array $rows): array
    {
        $errors = [];

        if (empty($rows)) {
            return ['docs' => [], 'errors' => [['row' => 0, 'docno' => '', 'message' => 'File kosong, tidak ada baris yang dapat dibaca.']]];
        }

        $columnMap = $this->tlImportColumnMap();

        $headerIndex = null;
        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $cells = array_map([$this, 'pmkImportLabel'], (array) $row);
            if (in_array('NOBUKTI', $cells, true)
                && in_array('IDBARANG', $cells, true)
                && in_array('GUDANGASAL', $cells, true)
            ) {
                $headerIndex = $idx;
                break;
            }
        }
        if ($headerIndex === null) {
            return ['docs' => [], 'errors' => [['row' => 1, 'docno' => '', 'message' => 'Baris judul template (NOBUKTI, IDBARANG, GUDANG ASAL) tidak ditemukan. Gunakan template import Transfer Antar Lokasi.']]];
        }

        $headerCells = array_map([$this, 'pmkImportLabel'], (array) $rows[$headerIndex]);
        $index = [];
        foreach ($headerCells as $i => $label) {
            foreach ($columnMap as $templateLabel => $key) {
                if ($label === $templateLabel) $index[$key] = $i;
            }
        }

        $missing = [];
        foreach ($columnMap as $templateLabel => $key) {
            if (!array_key_exists($key, $index)) $missing[] = $templateLabel;
        }
        if (!empty($missing)) {
            return ['docs' => [], 'errors' => [['row' => $headerIndex + 1, 'docno' => '', 'message' => 'Kolom template belum lengkap: ' . implode(', ', $missing) . '.']]];
        }

        $branchMap     = $this->tlImportLoadBranchMap();
        $sessionBranch = trim((string) $this->session->get('idbranchjob'));

        // ---------- Pass 1: validasi per baris (tanpa master) ----------
        $lines = [];
        foreach (array_slice($rows, $headerIndex + 1) as $offset => $row) {
            $excelRow = $headerIndex + 2 + $offset;
            $row      = (array) $row;

            $isEmpty = true;
            foreach ($index as $col) {
                if (trim((string) ($row[$col] ?? '')) !== '') { $isEmpty = false; break; }
            }
            if ($isEmpty) continue;

            $cell = static fn(string $key) => trim((string) ($row[$index[$key]] ?? ''));

            $docno            = strtoupper($cell('docno'));
            $kodeCabang       = $cell('cabang');
            $tanggalRaw       = $cell('tanggal');
            $gudangAsal       = strtoupper($cell('gudang_asal'));
            $gudangTujuan     = strtoupper($cell('gudang_tujuan'));
            $keteranganHeader = $cell('keterangan_header');
            $idbarang         = strtoupper($cell('idbarang'));
            $nmbarangFile     = $cell('nmbarang');
            $batch            = $cell('batch');
            $qtyRaw           = $cell('qty');
            $satuan           = strtoupper($cell('satuan'));
            $keteranganDetail = $cell('keterangan_detail');

            $rowErrors = [];

            if ($docno === '') {
                $rowErrors[] = 'NOBUKTI wajib diisi.';
            } elseif (strlen($docno) > 30) {
                $rowErrors[] = 'NOBUKTI maksimal 30 karakter.';
            }

            [$cabang, $cabangError] = $this->tlImportResolveBranch($kodeCabang, $branchMap, $sessionBranch);
            if ($cabangError !== '') $rowErrors[] = $cabangError;

            $docdate = $this->pmkImportParseDate($tanggalRaw);
            if ($docdate === null) $rowErrors[] = 'TANGGAL TRL tidak valid, gunakan format DD-MM-YYYY.';

            if ($gudangAsal === '') $rowErrors[] = 'GUDANG ASAL wajib diisi.';
            if ($gudangTujuan === '') $rowErrors[] = 'GUDANG TUJUAN wajib diisi.';
            if ($gudangAsal !== '' && $gudangAsal === $gudangTujuan) {
                $rowErrors[] = 'GUDANG ASAL dan GUDANG TUJUAN tidak boleh sama.';
            }

            if ($idbarang === '') {
                $rowErrors[] = 'IDBARANG wajib diisi.';
            } elseif (strlen($idbarang) > 20) {
                $rowErrors[] = 'IDBARANG maksimal 20 karakter.';
            }

            $qty = $this->pmkImportParseAmount($qtyRaw);
            if ($qtyRaw === '') {
                $rowErrors[] = 'QTY SENT wajib diisi.';
            } elseif ($qty <= 0) {
                $rowErrors[] = 'QTY SENT harus lebih besar dari 0.';
            }

            $lines[] = [
                'excel_row'         => $excelRow,
                'docno'             => $docno,
                'cabang'            => $cabang,
                'docdate'           => $docdate,
                'gudang_asal'       => $gudangAsal,
                'gudang_tujuan'     => $gudangTujuan,
                'keterangan_header' => $keteranganHeader,
                'idbarang'          => $idbarang,
                'nmbarang_file'     => $nmbarangFile,
                'batch'             => $batch,
                'qty'               => round($qty, 6),
                'satuan'            => $satuan,
                'keterangan_detail' => $keteranganDetail,
                'errors'            => $rowErrors,
            ];
        }

        if (empty($lines)) {
            return ['docs' => [], 'errors' => [['row' => $headerIndex + 2, 'docno' => '', 'message' => 'Tidak ada baris data pada file.']]];
        }

        return $this->tlImportBuildDocs($lines, $errors);
    }

    /**
     * Pass 2: validasi master (barang, gudang, satuan) dan penyusunan dokumen
     * header + detail, lalu hitung estimasi nilai dan stok gudang asal.
     */
    private function tlImportBuildDocs(array $lines, array $errors): array
    {
        $items     = $this->pmkImportLoadItems(array_column($lines, 'idbarang'));
        $locations = $this->pmkImportLoadLocations(array_merge(
            array_column($lines, 'gudang_asal'),
            array_column($lines, 'gudang_tujuan')
        ));
        $unitMap   = $this->tlImportLoadItemUnits(array_column($lines, 'idbarang'));

        $docs = [];

        foreach ($lines as $line) {
            $excelRow  = (int) $line['excel_row'];
            $docno     = $line['docno'];
            $rowErrors = $line['errors'];

            $item = null;
            if ($line['idbarang'] !== '') {
                $item = $items[$line['idbarang']] ?? null;
                if (!$item) {
                    $rowErrors[] = 'IDBARANG ' . $line['idbarang'] . ' tidak terdaftar pada master barang.';
                }
            }

            if ($line['gudang_asal'] !== '' && !isset($locations[$line['gudang_asal']])) {
                $rowErrors[] = 'GUDANG ASAL ' . $line['gudang_asal'] . ' tidak terdaftar pada master gudang.';
            }
            if ($line['gudang_tujuan'] !== '' && !isset($locations[$line['gudang_tujuan']])) {
                $rowErrors[] = 'GUDANG TUJUAN ' . $line['gudang_tujuan'] . ' tidak terdaftar pada master gudang.';
            }

            $unit     = $line['satuan'];
            $conv     = 1.0;
            $nmbarang = $line['nmbarang_file'];

            if ($item) {
                $nmbarang = $item['nmbarang'] !== '' ? $item['nmbarang'] : $nmbarang;

                if ($unit === '') {
                    $unit = strtoupper(trim((string) $item['unit']));
                }

                if ($unit === '') {
                    $rowErrors[] = 'SATUAN wajib diisi (master barang belum memiliki satuan dasar).';
                } else {
                    $uKey = $item['idbarang'] . '|' . $unit;
                    if (isset($unitMap[$uKey])) {
                        $conv = (float) $unitMap[$uKey];
                    } elseif (strtoupper(trim((string) $item['unit'])) === $unit) {
                        $conv = 1.0;
                    } else {
                        $rowErrors[] = 'SATUAN ' . $unit . ' tidak terdaftar untuk barang ' . $item['idbarang'] . '.';
                    }

                    if ($conv <= 0) $conv = 1.0;
                }
            }

            if (!empty($rowErrors)) {
                foreach ($rowErrors as $msg) {
                    $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => $msg];
                }
                continue;
            }

            $keteranganHeader = strtoupper($line['keterangan_header']);
            $cabangLine       = $this->tlImportEffectiveCabang($line['cabang'], $locations, $line['gudang_asal']);

            if (!isset($docs[$docno])) {
                $docs[$docno] = [
                    'docno'           => $docno,
                    'docdate'         => $line['docdate'],
                    'cabang'          => $cabangLine,
                    'idlocation_from' => $line['gudang_asal'],
                    'idlocation_to'   => $line['gudang_tujuan'],
                    'keterangan'      => $keteranganHeader,
                    'details'         => [],
                ];
            } else {
                $head = $docs[$docno];
                $beda = '';
                if ($head['cabang'] !== $cabangLine) $beda = 'CABANG';
                elseif ($head['docdate'] !== $line['docdate']) $beda = 'TANGGAL TRL';
                elseif ($head['idlocation_from'] !== $line['gudang_asal']) $beda = 'GUDANG ASAL';
                elseif ($head['idlocation_to'] !== $line['gudang_tujuan']) $beda = 'GUDANG TUJUAN';
                elseif ($head['keterangan'] !== $keteranganHeader) $beda = 'KETERANGAN HEADER';

                if ($beda !== '') {
                    $errors[] = [
                        'row'     => $excelRow,
                        'docno'   => $docno,
                        'message' => $beda . ' berbeda dengan baris sebelumnya untuk NOBUKTI yang sama.',
                    ];
                    continue;
                }
            }

            $docs[$docno]['details'][] = [
                'idbarang'          => $item['idbarang'],
                'nmbarang'          => $nmbarang,
                'unit'              => $unit,
                'unit_default'      => $unit,
                'conversion_factor' => $conv,
                'qty'               => $line['qty'],
                'qty_base'          => round($line['qty'] * $conv, 2),
                'batch'             => $line['batch'],
                'description'       => $line['keterangan_detail'],
                'val'               => 0.0,
                'valsum'            => 0.0,
                'qtystock'          => 0.0,
                'idlocation_from'   => $line['gudang_asal'],
            ];
        }

        if (empty($docs) && empty($errors)) {
            $errors[] = ['row' => 1, 'docno' => '', 'message' => 'Tidak ada dokumen valid pada file.'];
        }

        return ['docs' => $this->tlImportApplyCostStock($docs), 'errors' => $errors, 'skipped' => []];
    }

    /**
     * Isi estimasi nilai (harga rata-rata gudang asal) dan stok gudang asal
     * pada setiap baris. Nilai final tetap dihitung ulang oleh trigger saat
     * simpan final.
     */
    private function tlImportApplyCostStock(array $docs): array
    {
        if (empty($docs)) {
            return $docs;
        }

        $details = [];
        foreach ($docs as $doc) {
            foreach ($doc['details'] as $dtl) {
                $details[] = $dtl;
            }
        }

        if (empty($details)) {
            return $docs;
        }

        $avgMap = $this->tlImportLoadAvgCosts($details);
        $onhand = $this->tlImportLoadStockOnhand($details);

        foreach ($docs as $docno => $doc) {
            foreach ($doc['details'] as $i => $dtl) {
                $idb   = (string) $dtl['idbarang'];
                $loc   = (string) $dtl['idlocation_from'];
                $batch = strtoupper(trim((string) $dtl['batch']));
                $key   = $idb . '|' . $loc . '|' . $batch;

                $val  = round((float) ($avgMap[$key] ?? 0), 2);
                $stok = $batch !== ''
                    ? (float) ($onhand['batch'][$key] ?? 0)
                    : (float) ($onhand['all'][$idb . '|' . $loc] ?? 0);

                $docs[$docno]['details'][$i]['val']      = $val;
                $docs[$docno]['details'][$i]['valsum']   = round((float) $dtl['qty_base'] * $val, 2);
                $docs[$docno]['details'][$i]['qtystock'] = round($stok, 6);
            }
        }

        return $docs;
    }

    /* ============ HELPER MASTER IMPORT TRANSFER ANTAR LOKASI ============ */

    /** Peta cabang (kode => nama, nama => kode) untuk validasi kolom CABANG. */
    private function tlImportLoadBranchMap(): array
    {
        $rows = $this->db->query(
            "SELECT BTRIM(idbranch) AS idbranch, BTRIM(nmbranch) AS nmbranch
               FROM sc_mst.branchjob
              WHERE BTRIM(COALESCE(idbranch, '')) <> ''
              ORDER BY BTRIM(idbranch)"
        )->getResultArray();

        $byId   = [];
        $byName = [];
        foreach ($rows as $row) {
            $id = trim((string) $row['idbranch']);
            $nm = trim((string) $row['nmbranch']);
            if ($id === '') continue;
            $byId[$id] = $nm !== '' ? $nm : $id;
            if ($nm !== '') $byName[strtoupper($nm)] = $id;
        }

        return ['by_id' => $byId, 'by_name' => $byName];
    }

    /** Peta satuan barang: 'IDBARANG|SATUAN' => nilai konversi. */
    private function tlImportLoadItemUnits(array $items): array
    {
        $items = array_values(array_unique(array_filter(array_map('trim', $items), static fn($v) => $v !== '')));
        if (empty($items)) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($items), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(idbarang)         AS idbarang,
                    BTRIM(idunit)           AS idunit,
                    COALESCE(conv_value, 1) AS conv_value
               FROM sc_mst.mbarang_unit
              WHERE BTRIM(idbarang) IN ($in)",
            $items
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $key = trim((string) $row['idbarang']) . '|' . strtoupper(trim((string) $row['idunit']));
            $map[$key] = (float) $row['conv_value'];
        }

        return $map;
    }

    /**
     * Harga rata-rata gudang asal per 'IDBARANG|GUDANG|BATCH'.
     * Sumber utama sc_trx.stkblc_avgcost, fallback unit cost IN terakhir pada
     * sc_trx.stkblc (mengikuti logika trigger nilai transfer antar lokasi).
     */
    private function tlImportLoadAvgCosts(array $details): array
    {
        $items = [];
        $locs  = [];
        foreach ($details as $dtl) {
            $idb = trim((string) ($dtl['idbarang'] ?? ''));
            $loc = trim((string) ($dtl['idlocation_from'] ?? ''));
            if ($idb !== '') $items[$idb] = $idb;
            if ($loc !== '') $locs[$loc] = $loc;
        }

        if (empty($items) || empty($locs)) {
            return [];
        }

        $items = array_values($items);
        $locs  = array_values($locs);
        $inI   = implode(',', array_fill(0, count($items), '?'));
        $inL   = implode(',', array_fill(0, count($locs), '?'));
        $bind  = array_merge($items, $locs);

        $map = [];

        $rows = $this->db->query(
            "SELECT BTRIM(idbarang)                       AS idbarang,
                    BTRIM(idlocation)                     AS idlocation,
                    UPPER(BTRIM(COALESCE(batch, '')))     AS batch,
                    COALESCE(avg_cost, 0)                 AS avg_cost
               FROM sc_trx.stkblc_avgcost
              WHERE BTRIM(idbarang) IN ($inI)
                AND BTRIM(idlocation) IN ($inL)",
            $bind
        )->getResultArray();

        foreach ($rows as $row) {
            $key = trim((string) $row['idbarang']) . '|' . trim((string) $row['idlocation']) . '|' . strtoupper(trim((string) $row['batch']));
            $val = (float) $row['avg_cost'];
            if (!isset($map[$key]) || $map[$key] <= 0) {
                $map[$key] = $val;
            }
        }

        $needFallback = false;
        foreach ($details as $dtl) {
            $key = trim((string) $dtl['idbarang']) . '|' . trim((string) $dtl['idlocation_from']) . '|' . strtoupper(trim((string) $dtl['batch']));
            if (!isset($map[$key]) || $map[$key] <= 0) {
                $needFallback = true;
                break;
            }
        }

        if ($needFallback) {
            $rows2 = $this->db->query(
                "SELECT BTRIM(idbarang)                       AS idbarang,
                        BTRIM(idlocation)                     AS idlocation,
                        UPPER(BTRIM(COALESCE(batch, '')))     AS batch,
                        COALESCE(unitcost, 0)                 AS unitcost
                   FROM sc_trx.stkblc
                  WHERE type_in_out = 'IN'
                    AND COALESCE(unitcost, 0) > 0
                    AND BTRIM(idbarang) IN ($inI)
                    AND BTRIM(idlocation) IN ($inL)
                  ORDER BY docdate DESC, id DESC",
                $bind
            )->getResultArray();

            foreach ($rows2 as $row) {
                $key = trim((string) $row['idbarang']) . '|' . trim((string) $row['idlocation']) . '|' . strtoupper(trim((string) $row['batch']));
                if (!isset($map[$key]) || $map[$key] <= 0) {
                    $map[$key] = (float) $row['unitcost'];
                }
            }
        }

        return $map;
    }

    /**
     * Stok fisik gudang asal per barang + gudang + batch.
     * Struktur: ['batch' => 'barang|gudang|BATCH' => qty, 'all' => 'barang|gudang' => qty]
     */
    private function tlImportLoadStockOnhand(array $details): array
    {
        $items = [];
        $locs  = [];
        foreach ($details as $dtl) {
            $idb = trim((string) ($dtl['idbarang'] ?? ''));
            $loc = trim((string) ($dtl['idlocation_from'] ?? ''));
            if ($idb !== '') $items[$idb] = $idb;
            if ($loc !== '') $locs[$loc] = $loc;
        }

        if (empty($items) || empty($locs)) {
            return ['batch' => [], 'all' => []];
        }

        $items = array_values($items);
        $locs  = array_values($locs);
        $inI   = implode(',', array_fill(0, count($items), '?'));
        $inL   = implode(',', array_fill(0, count($locs), '?'));

        $rows = $this->db->query(
            "SELECT BTRIM(idbarang)                       AS idbarang,
                    BTRIM(idlocation)                     AS idlocation,
                    UPPER(BTRIM(COALESCE(batch, '')))     AS batch,
                    SUM(COALESCE(qty_in, 0)) - SUM(COALESCE(qty_out, 0)) AS stok
               FROM sc_trx.stkblc
              WHERE BTRIM(idbarang) IN ($inI)
                AND BTRIM(idlocation) IN ($inL)
              GROUP BY 1, 2, 3",
            array_merge($items, $locs)
        )->getResultArray();

        $byBatch = [];
        $byAll   = [];

        foreach ($rows as $row) {
            $key  = trim((string) $row['idbarang']) . '|' . trim((string) $row['idlocation']);
            $stok = (float) ($row['stok'] ?? 0);

            $byBatch[$key . '|' . strtoupper(trim((string) $row['batch']))] = $stok;
            $byAll[$key] = ($byAll[$key] ?? 0) + $stok;
        }

        return ['batch' => $byBatch, 'all' => $byAll];
    }

    /**
     * Kroscek staging terhadap transaksi final: duplikat nomor dokumen,
     * draft aktif, periode tutup, kelengkapan master, dan ketersediaan stok
     * gudang asal.
     */
    private function tlImportCrosscheck(array $headers, array $details): array
    {
        if (empty($headers)) {
            return ['docs' => [], 'errors' => [], 'ok' => false];
        }

        $errors = [];

        $docnos  = [];
        $cabangs = [];
        $locs    = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno !== '') $docnos[$docno] = $docno;

            $cab = trim((string) ($header['cabang'] ?? ''));
            if ($cab !== '') $cabangs[$cab] = $cab;

            foreach (['idlocation_from', 'idlocation_to'] as $f) {
                $loc = trim((string) ($header[$f] ?? ''));
                if ($loc !== '') $locs[$loc] = $loc;
            }
        }
        $docnos = array_values($docnos);

        $detailsByDoc = [];
        foreach ($details as $detail) {
            $docno = trim((string) ($detail['docno'] ?? ''));
            if ($docno === '') continue;
            $detailsByDoc[$docno][] = $detail;
        }

        $branchMap   = $this->tlImportLoadBranchMap();
        $locMap      = $this->pmkImportLoadLocations(array_values($locs));
        $items       = $this->pmkImportLoadItems(array_map(
            static fn($d) => trim((string) ($d['idbarang'] ?? '')),
            $details
        ));
        $existingMap = array_fill_keys($this->tlImportExistingDocnos($docnos), true);
        $draftMap    = array_fill_keys($this->tlImportDraftDocnos($docnos), true);

        // ---------- Kebutuhan stok agregat per barang + gudang asal ----------
        $stockDetails = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') continue;

            $from = trim((string) ($header['idlocation_from'] ?? ''));
            foreach ($detailsByDoc[$docno] ?? [] as $row) {
                $stockDetails[] = [
                    'idbarang'        => trim((string) ($row['idbarang'] ?? '')),
                    'idlocation_from' => $from,
                    'batch'           => trim((string) ($row['batch'] ?? '')),
                    'qty'             => (float) ($row['qty_base'] ?? 0) > 0
                        ? (float) $row['qty_base']
                        : (float) ($row['qty'] ?? 0),
                ];
            }
        }

        $onhand     = $this->tlImportLoadStockOnhand($stockDetails);
        $reqBatch   = [];
        $reqNoBatch = [];
        $batchTotal = [];

        foreach ($stockDetails as $row) {
            $key   = $row['idbarang'] . '|' . $row['idlocation_from'];
            $batch = strtoupper(trim((string) $row['batch']));
            $qty   = (float) $row['qty'];

            if ($key === '|' || $qty <= 0) continue;

            if ($batch !== '') {
                $reqBatch[$key . '|' . $batch] = ($reqBatch[$key . '|' . $batch] ?? 0) + $qty;
                $batchTotal[$key] = ($batchTotal[$key] ?? 0) + $qty;
            } else {
                $reqNoBatch[$key] = ($reqNoBatch[$key] ?? 0) + $qty;
            }
        }

        $stokError = [];
        foreach ($reqBatch as $skuKey => $qty) {
            $stok = (float) ($onhand['batch'][$skuKey] ?? 0);
            if ($qty > $stok + 0.000001) {
                $stokError[$skuKey] = ['required' => $qty, 'available' => $stok];
            }
        }
        foreach ($reqNoBatch as $key => $qty) {
            $stok = (float) ($onhand['all'][$key] ?? 0) - (float) ($batchTotal[$key] ?? 0);
            if ($qty > $stok + 0.000001) {
                $stokError[$key] = ['required' => $qty, 'available' => $stok];
            }
        }

        $closing     = $this->m_persediaan->q_periode_closing_last()->getRowArray();
        $closedCache = [];

        $docs = [];

        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') continue;

            $rows = $detailsByDoc[$docno] ?? [];

            $docdate = trim((string) ($header['docdate'] ?? ''));
            $cabang  = trim((string) ($header['cabang'] ?? ''));
            $from    = trim((string) ($header['idlocation_from'] ?? ''));
            $to      = trim((string) ($header['idlocation_to'] ?? ''));

            $totalQty   = 0.0;
            $totalNilai = 0.0;
            $detailOut  = [];

            foreach ($rows as $row) {
                $batch = trim((string) ($row['batch'] ?? ''));
                $qty   = (float) ($row['qty'] ?? 0);

                $key  = trim((string) $row['idbarang']) . '|' . $from;
                $bKey = $key . '|' . strtoupper($batch);
                $stok = $batch !== ''
                    ? (float) ($onhand['batch'][$bKey] ?? 0)
                    : (float) ($onhand['all'][$key] ?? 0);

                $totalQty   += $qty;
                $totalNilai += (float) ($row['valsum'] ?? 0);

                $baris = (int) ($row['idurut_view'] ?? 0);
                if (trim((string) $row['idbarang']) === '') {
                    $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' baris ' . $baris . ' tidak memiliki IDBARANG.'];
                } elseif (!isset($items[trim((string) $row['idbarang'])])) {
                    $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' baris ' . $baris . ' memakai IDBARANG yang tidak terdaftar pada master barang.'];
                }
                if ($qty <= 0) {
                    $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' baris ' . $baris . ' memiliki QTY 0 / negatif.'];
                }

                $detailOut[] = [
                    'idbarang'          => trim((string) $row['idbarang']),
                    'nmbarang'          => trim((string) $row['nmbarang']),
                    'unit'              => trim((string) $row['unit']),
                    'conversion_factor' => (float) ($row['conversion_factor'] ?? 1),
                    'qty'               => $qty,
                    'qty_base'          => (float) ($row['qty_base'] ?? 0),
                    'batch'             => $batch,
                    'qtystock'          => $stok,
                    'val'               => (float) ($row['val'] ?? 0),
                    'valsum'            => (float) ($row['valsum'] ?? 0),
                    'description'       => (string) ($row['description'] ?? ''),
                ];
            }

            $doc = [
                'docno'           => $docno,
                'docdate'         => $docdate,
                'cabang'          => $cabang,
                'nmbranch'        => $branchMap['by_id'][$cabang] ?? '',
                'idlocation_from' => $from,
                'nmlocation_from' => (string) ($locMap[$from]['nmlocation'] ?? ''),
                'idlocation_to'   => $to,
                'nmlocation_to'   => (string) ($locMap[$to]['nmlocation'] ?? ''),
                'keterangan'      => (string) ($header['description'] ?? ''),
                'total_qty'       => round($totalQty, 6),
                'total_nilai'     => round($totalNilai, 2),
                'detail_count'    => count($detailOut),
                'exists'          => isset($existingMap[$docno]),
                'draft'           => isset($draftMap[$docno]),
                'closed'          => false,
                'stock_ok'        => true,
                'details'         => $detailOut,
            ];

            // ---------- Kroscek data header ----------
            if (!preg_match('/^\d{2}-\d{2}-\d{4}$/', $docdate)) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' memiliki TANGGAL TRL tidak valid (' . ($docdate === '' ? 'kosong' : $docdate) . ').'];
            }

            if ($cabang === '') {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' belum memiliki CABANG pada header.'];
            } elseif (!isset($branchMap['by_id'][$cabang])) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'CABANG ' . $cabang . ' pada header tidak terdaftar pada master cabang.'];
            }

            if ($from === '') {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' belum memiliki GUDANG ASAL pada header.'];
            } elseif (!isset($locMap[$from])) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'GUDANG ASAL ' . $from . ' pada header tidak terdaftar pada master gudang.'];
            }

            if ($to === '') {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' belum memiliki GUDANG TUJUAN pada header.'];
            } elseif (!isset($locMap[$to])) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'GUDANG TUJUAN ' . $to . ' pada header tidak terdaftar pada master gudang.'];
            }

            if ($from !== '' && $from === $to) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' memiliki GUDANG ASAL dan GUDANG TUJUAN yang sama.'];
            }

            if ($doc['exists']) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' sudah terdaftar pada transaksi transfer antar lokasi.'];
            }

            if ($doc['draft']) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' masih ada pada draft input. Selesaikan atau batalkan draft tersebut.'];
            }

            // Periode tutup (closing) tidak boleh diposting.
            $periode = '';
            if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $docdate, $m)) {
                $periode = substr($m[3], 2, 2) . $m[2];
            }

            $closedFlag = false;
            if ($periode !== '') {
                if (!array_key_exists($periode, $closedCache)) {
                    $rowPeriode = $this->m_persediaan->q_cek_periode($periode)->getRowArray();
                    $closedCache[$periode] = $rowPeriode
                        && strtoupper(trim((string) ($rowPeriode['flagproses'] ?? ''))) === 'TUTUP';
                }
                $closedFlag = $closedCache[$periode];
            }

            $closedDate = !empty($closing) && $docdate !== ''
                && $this->m_persediaan->isPeriodeClosed($docdate, $closing);

            if ($closedFlag || $closedDate) {
                $doc['closed'] = true;
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' berada pada periode yang sudah TUTUP (closing).'];
            }

            if ($doc['detail_count'] === 0) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' tidak memiliki baris detail.'];
            }

            // Tandai dokumen yang memakai barang dengan stok kurang.
            foreach ($doc['details'] as $dtl) {
                $key  = $dtl['idbarang'] . '|' . $from;
                $bKey = $dtl['batch'] !== '' ? $key . '|' . strtoupper($dtl['batch']) : $key;

                if (isset($stokError[$bKey])) {
                    $doc['stock_ok'] = false;
                    break;
                }
            }

            $docs[] = $doc;
        }

        // Kekurangan stok dilaporkan sekali per barang + gudang + batch karena
        // kebutuhannya sudah diagregasi dari seluruh baris staging.
        foreach ($stokError as $skuKey => $info) {
            [$idbarang, $idlocation, $batch] = array_pad(explode('|', (string) $skuKey), 3, '');

            $errors[] = [
                'row'     => '',
                'docno'   => '',
                'message' => 'Stok tidak mencukupi untuk barang ' . $idbarang
                    . ' di gudang ' . $idlocation
                    . ($batch !== '' ? ' batch ' . $batch : ' (semua batch)')
                    . ': kebutuhan ' . number_format((float) $info['required'], 2, ',', '.')
                    . ' / tersedia ' . number_format((float) $info['available'], 2, ',', '.') . '.',
            ];
        }

        return ['docs' => $docs, 'errors' => $errors, 'ok' => empty($errors)];
    }

    /* =========================================================
       LOG AKTIVITAS PERSEDIAAN (sc_log.logtrans)
       ---------------------------------------------------------
       Helper di bawah HANYA membaca data untuk snapshot dan
       menulis log. Alur transaksi I.Q.A.1 - I.Q.A.6 tidak
       diubah sama sekali.
       ========================================================= */

    /**
     * Tulis log aktivitas persediaan (modul I.Q).
     */
    private function inventoryLogWrite($docno, $action, $menu, array $data = [])
    {
        $docno = trim((string) $docno);

        return $this->logingdata->write(
            $docno !== '' ? $docno : '-',
            $action,
            'I.Q',
            $menu,
            $data
        );
    }

    /**
     * Kolom header yang ikut dicatat pada payload log.
     */
    private function inventoryLogHeaderFields()
    {
        return array(
            'doctype', 'docdate', 'docref', 'cabang', 'cabang_sent', 'pemohon',
            'estpakai', 'idlocation_from', 'idlocation_to', 'idlocation_transit',
            'keterangan', 'description', 'currency', 'kurs', 'isinclusive',
            'idtax', 'idcostcenter', 'nmcostcenter', 'printby', 'printdate', 'status',
        );
    }

    /**
     * Snapshot header. Bila $docno kosong, dicari berdasarkan inputby
     * (dipakai pada halaman entry yang hanya menyimpan draft milik user).
     */
    private function inventoryLogHeader($table, $docno, $user = null)
    {
        $docno = trim((string) $docno);

        try {
            $builder = $this->db->table($table);

            if ($docno !== '') {
                $builder->where('docno', $docno);
            } elseif ($user !== null && trim((string) $user) !== '') {
                $builder->where('inputby', trim((string) $user));
            } else {
                return array();
            }

            $row = $builder->get()->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'Logingdata snapshot header ' . $table . ': ' . $e->getMessage());

            return array();
        }

        if (empty($row)) {
            return array();
        }

        return $this->inventoryLogFilterHeaderRow($row);
    }

    /**
     * Filter baris header menjadi payload log yang ringkas.
     */
    private function inventoryLogFilterHeaderRow(array $row)
    {
        $out = array('docno' => trim((string) ($row['docno'] ?? '')));

        foreach ($this->inventoryLogHeaderFields() as $field) {
            if (array_key_exists($field, $row) && $row[$field] !== null && $row[$field] !== '') {
                $out[$field] = $row[$field];
            }
        }

        return $out;
    }

    /**
     * Snapshot detail draft/transaksi (hanya kolom penting agar log ringkas).
     */
    private function inventoryLogItems($table, $docno, $key = 'idurut')
    {
        $docno = trim((string) $docno);

        if ($docno === '') {
            return array();
        }

        try {
            $rows = $this->db->table($table)
                ->where('docno', $docno)
                ->orderBy($key, 'asc')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Logingdata snapshot detail ' . $table . ': ' . $e->getMessage());

            return array();
        }

        return $this->inventoryLogFilterItemRows($rows);
    }

    /**
     * Snapshot baris tertentu (mis. sebelum hapus detail berdasarkan id).
     */
    private function inventoryLogRowsByIds($table, $column, array $ids)
    {
        if (empty($ids)) {
            return array();
        }

        try {
            $rows = $this->db->table($table)
                ->whereIn($column, array_values($ids))
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Logingdata snapshot baris ' . $table . ': ' . $e->getMessage());

            return array();
        }

        return $this->inventoryLogFilterItemRows($rows);
    }

    /**
     * Filter baris detail menjadi payload log yang ringkas.
     */
    private function inventoryLogFilterItemRows(array $rows)
    {
        $keep = array(
            'idurut', 'idurut_view', 'docno', 'docref', 'doctype', 'iduniq',
            'idbarang', 'nmbarang', 'batch', 'lotno', 'unit', 'unit_default',
            'conversion_factor', 'qty', 'qty_base', 'qtystock', 'idlocation',
            'dk', 'val', 'valqty', 'valsum', 'idcostcenter', 'nmcostcenter',
            'description', 'status',
        );

        $items = array();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $item = array();

            foreach ($keep as $field) {
                if (array_key_exists($field, $row)) {
                    $item[$field] = $row[$field];
                }
            }

            $items[] = $item;
        }

        return $items;
    }



    /**
     * Cek dokumen sudah ada di tabel transaksi (finalisasi ulang / edit).
     */
    private function inventoryLogExists($table, $docno)
    {
        $docno = trim((string) $docno);

        if ($docno === '') {
            return false;
        }

        try {
            return $this->db->table($table)->where('docno', $docno)->countAllResults() > 0;
        } catch (\Throwable $e) {
            log_message('error', 'Logingdata cek dokumen ' . $table . ': ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Susun payload finalisasi (header + item) sebelum status diubah ke 'F'.
     *
     * @return array [payload, sudahAdaDiTabelTransaksi]
     */
    private function inventoryLogFinalData($tmpHeader, $tmpDetail, $trxHeader, $docno, $mode = '')
    {
        $docno = trim((string) $docno);
        $items = $this->inventoryLogItems($tmpDetail, $docno);

        $totalQty   = 0.0;
        $totalNilai = 0.0;

        foreach ($items as $item) {
            $totalQty   += (float) ($item['qty'] ?? 0);
            $totalNilai += (float) ($item['valsum'] ?? 0);
        }

        $data = $this->inventoryLogHeader($tmpHeader, $docno);
        $data['docno']       = $docno;
        $data['status']      = 'F';
        $data['jumlah_item'] = count($items);
        $data['total_qty']   = $totalQty;
        $data['total_nilai'] = $totalNilai;
        $data['items']       = $items;

        if ($mode !== '') {
            $data['mode'] = $mode;
        }

        return array($data, $this->inventoryLogExists($trxHeader, $docno));
    }

    /**
     * Payload finalisasi dokumen hasil import (per dokumen).
     */
    private function inventoryLogImportData(array $doc, $menuLabel = '', $mode = 'IMPORT FINAL')
    {
        $docno   = trim((string) ($doc['docno'] ?? ''));
        $details = is_array($doc['details'] ?? null) ? $doc['details'] : [];

        $totalQty   = 0.0;
        $totalNilai = 0.0;

        foreach ($details as $dtl) {
            if (!is_array($dtl)) {
                continue;
            }

            $totalQty   += (float) ($dtl['qty'] ?? 0);
            $totalNilai += (float) ($dtl['valsum'] ?? 0);
        }

        $data = array(
            'docno'       => $docno,
            'docdate'     => $doc['docdate'] ?? '',
            'cabang'      => $doc['cabang'] ?? '',
            'status'      => 'F',
            'jumlah_item' => count($details),
            'total_qty'   => $totalQty,
            'total_nilai' => $totalNilai,
            'mode'        => $mode,
        );

        if ($menuLabel !== '') {
            $data['menu_import'] = $menuLabel;
        }

        return $data;
    }


}













