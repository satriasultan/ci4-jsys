<?php
/* Finance.php */

namespace App\Controllers\Finance;

use App\Controllers\BaseController;

class Finance extends BaseController
{

    // =================================== PO ===========================================


    public function jup()
    {
        $data['title']="Jurnal Umum Perkiraan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.K.A.1'; $versirelease='I.K.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.K.A.1'";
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

        // Pesan gagal/sukses dari proses update JUP (tombol Update di daftar JUP)
        $flashUpdate = $this->session->getFlashdata('jup_update_error');
        if (!empty($flashUpdate)) {
            $data['message'] .= "<div class='alert alert-danger'>" . esc($flashUpdate) . "</div>";
        }

        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_finance->q_jup_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('ka/accounting/clearEntryJUP');
            $urlnext = base_url('ka/accounting/addJUP');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.K.A.1';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('finance/accounting/v_list_jup',$data);
    }

    function detailJUP()
    {
        /* Penambahan Squence */
        $data['title']="Detail Jurnal Umum Perkiraan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('ka/accounting/jup'));
        }
        $kodemenu='I.K.A.1'; $versirelease='I.K.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.K.A.1'";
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
        $data['dtldata'] = $this->m_finance->q_jup_master($param)->getRowArray();
        return $this->template->render('finance/accounting/v_detail_jup',$data);
    }

    function list_jup(){
        $list = $this->m_finance->get_t_front_jup_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.K.A.1';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView = isset($datadtl['dtl_akses']['a_view']) && trim($datadtl['dtl_akses']['a_view']) === 't';
        // $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status = strtoupper(trim($lm->status_desc));
            $docno  = trim($lm->docno);
            $docnoHex = bin2hex($docno);


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            // $approveBtn  = '';
            // $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && $status != "REVISION/EDITING" && $status != "APPROVED") {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('ka/accounting/updateJUP') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Update This Jurnal Umum Perkiraan : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Jurnal Umum Perkiraan 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('ka/accounting/detailJUP') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail Jurnal Umum Perkiraan : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail Jurnal Umum Perkiraan 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('ka/accounting/show_jup') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Preview Jurnal Umum Perkiraan : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Preview Jurnal Umum Perkiraan 
                </a>';
            }


            // if (trim($status) !== 'APPROVED' && trim($status) !== 'REVISION/EDITING') {
            //         $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
            //             <i class="fa fa-check-circle"></i> Approve</a>';
            // }

            // if (trim($status) == 'APPROVED') {
            //     $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
            //         <i class="fa fa-times-circle"></i> Disapprove</a>';
            // }


            $menuContent = '';

            if ($status === 'CETAK/PRINT') {

                // hanya detail jika ada akses
                if ($canView) {
                    $menuContent .= $detailBtn;
                    $menuContent .= $printBtn;
                }

            } else {

                // selain status tersebut → tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                // if ($canApprove)   $menuContent .= $approveBtn;
                // if ($canApprove)   $menuContent .= $disapproveBtn;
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
                'd/m/Y',
                strtotime(trim($lm->docdate))
            );
            $status = $lm->status_desc ?? $lm->status;
            $badgeClass = 'badge-secondary'; // Default

            switch (strtoupper($status)) {
                case 'DRAFT':
                    $badgeClass = 'badge-secondary';
                    break;
                case 'REVISION/EDITING':
                    $badgeClass = 'badge-warning';
                    break;
                case 'FINAL USER':
                    $badgeClass = 'badge-info';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-success ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
                    break;
            }

            // $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';

            // $row[] = $lm->kdsupplier;
            // $row[] = $lm->nmsupplier;
            // $row[] = $lm->alamatsupplier;
            // $row[] = $lm->nmkota;
            // $row[] = $lm->currcode;
            // $row[] = date(
            //     'd/m/Y',
            //     strtotime(trim($lm->senddate))
            // );
            // $docdate  = trim($lm->docdate);
            // $jthtempo = (int) $lm->jthtempo;

            // if (!empty($docdate)) {

            //     $date = new \DateTime(trim($lm->docdate));
            //     $date->modify("+{$jthtempo} days");

            //     $jatuhTempo = $date->format('d/m/Y');

            // } else {
            //     $jatuhTempo = '';
            // }

            // $row[] = $jatuhTempo;

            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_finance->t_front_jup_view_count_all(),
            "recordsFiltered" => $this->m_finance->t_front_jup_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }



    function clearEntryJUP()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_finance->q_jup_master_temp($param);
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('ka/finance/pp'));
        // }
        $tmpRow = $dtl->getRowArray();
        $status = trim((string) ($tmpRow['status'] ?? ''));
        $builder = $this->db->table('sc_tmp.jup');
        $builder_dtl = $this->db->table('sc_tmp.jup_dtl');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM CLEAR / BATAL) */
        $logDocno  = trim((string) ($tmpRow['docno'] ?? ''));
        $logHeader = $logDocno !== '' ? $this->financeLogHeader('sc_tmp.jup', $logDocno) : array();
        $logItems  = $logDocno !== '' ? $this->financeLogItems('sc_tmp.jup_dtl', $logDocno) : array();

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $deleted = $builder->where('inputby',$nama)->delete();

            /* LOG AKTIVITAS : HAPUS DRAFT JURNAL UMUM PERKIRAAN (I.K.A.1) */
            if ($deleted && $logDocno !== '') {
                $logData = array_merge($logHeader, $this->financeLogTotals($logItems));
                $logData['docno']       = $logDocno;
                $logData['jumlah_item'] = count($logItems);
                $logData['items']       = $logItems;
                $logData['mode']        = 'HAPUS DRAFT JURNAL UMUM PERKIRAAN';

                $this->financeLogWrite($logDocno, 'D', 'I.K.A.1', $logData);
            }

            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('ka/accounting/jup'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                /* LOG AKTIVITAS : BATAL DRAFT JURNAL UMUM PERKIRAAN (I.K.A.1) */
                if ($logDocno !== '') {
                    $logData = array_merge($logHeader, $this->financeLogTotals($logItems));
                    $logData['docno']       = $logDocno;
                    $logData['status']      = 'C';
                    $logData['status_lama'] = 'E';
                    $logData['status_baru'] = 'C';
                    $logData['jumlah_item'] = count($logItems);
                    $logData['items']       = $logItems;
                    $logData['mode']        = 'BATAL DRAFT JURNAL UMUM PERKIRAAN';

                    $this->financeLogWrite($logDocno, 'C', 'I.K.A.1', $logData);
                }

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('ka/accounting/jup'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('ka/accounting/jup'));
        }

    }

    function addJUP()
    {
        /* Penambahan Squence */
        $data['title']="Input Jurnal Umum Perkiraan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.K.A.1'; $versirelease='I.K.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.K.A.1'";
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

        // Pesan gagal simpan final karena balance tidak nol
        $flashBalance = $this->session->getFlashdata('jup_balance_error');
        if (!empty($flashBalance)) {
            $data['message'] .= "<div class='alert alert-danger'>" . esc($flashBalance) . "</div>";
        }

        // Pesan gagal simpan final karena detail belum lengkap / belum ada
        $flashFinal = $this->session->getFlashdata('jup_final_error');
        if (!empty($flashFinal)) {
            $data['message'] .= "<div class='alert alert-warning'>" . esc($flashFinal) . "</div>";
        }

        $param = " and trim(inputby)='$nama'";
        $data['mst'] = $this->m_finance->q_jup_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_finance->q_jup_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('finance/accounting/v_add_jup',$data);
    }


    public function getBranchInfoJUP()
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

        $logindate = $this->session->get('logindate'); // dd-mm-yyyy
        $infix = date('ym', strtotime($logindate));

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix
        ]);
    }

    public function getNextSuffixJUP()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.jup')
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

    public function initJUPHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = strtoupper($this->request->getPost('docno'));
        $docdate    = $this->request->getPost('docdate');
        $cabang     = $this->request->getPost('cabang');
        $pemohon    = strtoupper($this->request->getPost('pemohon'));
        // $estpakai   = $this->request->getPost('estpakai');
        // $keterangan = strtoupper($this->request->getPost('keterangan'));

        if (!$docno || !$docdate || !$cabang) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Header belum lengkap'
            ]);
        }

        $builder = $this->db->table('sc_tmp.jup');
        $exists = $builder->where('docno', $docno)->countAllResults();

        // HEADER SUDAH ADA → TIDAK PERLU RELOAD
        if ($exists > 0) {
            return $this->response->setJSON([
                'success' => true,
                'reload'  => false
            ]);
        }

        // HEADER BARU → INSERT
        $builder->insert([
            'docno'      => $docno,
            'docdate'    => $docdate,
            'cabang'     => $cabang,
            'pemohon'    => $pemohon,
            // 'estpakai'   => $estpakai,
            'status'     => 'E',
            // 'keterangan' => $keterangan,
            'inputby'    => $nama,
            'inputdate'  => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON([
            'success' => true,
            'reload'  => true   // ⬅ PENTING
        ]);
    }



    public function saveJUPDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = strtoupper(trim($this->request->getPost('docno')));
        // ID detail dari hidden field #idurut pada modal (formJUPDetail).
        $idurutRaw = trim((string) ($this->request->getPost('idurut') ?? ''));

        $idurut = null;

        if ($idurutRaw !== '') {
            if (!ctype_digit($idurutRaw) || (int) $idurutRaw <= 0) {
                throw new \RuntimeException('ID detail tidak valid');
            }

            $idurut = (int) $idurutRaw;
        }

        // Tambahkan mode untuk membedakan add/edit dengan lebih jelas
        // $mode = $this->request->getPost('mode'); // 'add' atau 'edit'

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak boleh kosong'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.jup');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;
        // Untuk pengambilan data dari POST

        if ($exists == 0) {

            $builderHeader->insert([
                'docno'     => $docno,
                'cabang'     => $this->request->getPost('cabang'),
                'docdate'   => date('Y-m-d', strtotime(trim($this->request->getPost('docdate')))),
                // 'senddate'   => date('Y-m-d', strtotime(trim($this->request->getPost('senddate')))),
                // 'jthtempo'     => $this->request->getPost('jthtempo'),
                // 'isinclusive'     => $isinclusive,

                // 'kdsupplier'    => strtoupper($this->request->getPost('kdsupplier')),
                // 'alamatsupplier'    => strtoupper($this->request->getPost('alamatsupplier')),
                // 'alamatkirim'    => strtoupper($this->request->getPost('alamatkirim')),
                // 'idtax'    => strtoupper($this->request->getPost('idtax')),
                // 'currcode'    => strtoupper($this->request->getPost('currcode')),
                // 'kurs'    => strtoupper($this->request->getPost('kurs')),
                'keterangan'    => strtoupper($this->request->getPost('keterangan')),
                'status'    => 'E',
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.jup_dtl');
        $insertCount = 0;
        $message = '';

        // -----------------------------------------------------
        // Cabang header sebagai default Cost Center detail.
        // uq_transaction_hd tidak memuat kolom cabang, sehingga
        // transaction_dt dengan arah (D/K) sama tetapi cabang berbeda
        // akan bentrok saat simpan final. Cost Center kosong ('')
        // selalu dianggap sama dengan cabang header.
        // -----------------------------------------------------
        $headerRow = $builderHeader
            ->select('cabang')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        $cabangHeader = strtoupper(trim((string) ($headerRow['cabang'] ?? '')));

        $idcoa    = $this->request->getPost('idcoa');
        $nmcoa    = strtoupper($this->request->getPost('nmcoa'));
        $nilai       = $this->request->getPost('nilai') ?: 0;
        $remarks = strtoupper($this->request->getPost('remarks'));
        $dk = strtoupper($this->request->getPost('dk'));
        $cabangdtl = strtoupper(trim((string) $this->request->getPost('cabangdtl')));

        if ($cabangdtl === '') {
            $cabangdtl = $cabangHeader;
        }

        // CEK MODE: ADD atau EDIT
        if (!empty($idurut)) {
            $uniqueid = $this->request->getPost('uniqueid'); // HAPUS strtoupper, biarkan
            // 🔹 UPDATE
            $builderDetail->where('idurut', $idurut)->update([
                'idcoa'    => $idcoa,
                'nmcoa'    => $nmcoa,
                'dk'        => $dk,
                'nilai'        => $nilai,
                'cabang'        => $cabangdtl,
                'remarks' => $remarks,
                'updateby'     => $nama,
                'updatedate'   => date('Y-m-d H:i:s')
            ]);

            // // Update header PO
            // $builderHeader->where('docno', $docno)->update([
            //     // 'dpp' => number_format($dpp, 2, '.', ''),
            //     // 'jumlahpajak' => number_format($jumlahPajak, 2, '.', ''),
            //     'balance' => number_format($balance, 2, '.', ''),
            //     'updateby' => $nama,
            //     'updatedate' => date('Y-m-d H:i:s')
            // ]);

            $message = 'Data berhasil diupdate';

        } else {
            $inputdate = date('Y-m-d H:i:s');
            $rawUnique = $nmcoa
                . '|' . $docno
                . '|' . $nama
                . '|' . $inputdate;

            $uniqueid  = hash('sha256', $rawUnique);


            // 🔹 INSERT
            $builderDetail->insert([
                'docno'       => $docno,
                'idcoa'    => $idcoa,
                'nmcoa'    => $nmcoa,
                'dk'         => $dk,
                'cabang'         => $cabangdtl,
                'remarks' => $remarks,
                'nilai' => $nilai,
                'status'      => 'F',
                'inputby'     => $nama,
                'inputdate'   => date('Y-m-d H:i:s'),
                'uniqueid'    => $uniqueid
            ]);
        }


        // =====================================================
        // HITUNG ULANG BALANCE HEADER
        // =====================================================

        $getBalance = $db->table('sc_tmp.jup_dtl')
            ->select("
                SUM(CASE WHEN UPPER(TRIM(COALESCE(dk,''))) IN ('DEBIT','D','DR') THEN nilai ELSE 0 END) AS total_debit,
                SUM(CASE WHEN UPPER(TRIM(COALESCE(dk,''))) IN ('KREDIT','K','CREDIT','CR') THEN nilai ELSE 0 END) AS total_kredit
            ")
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $totalDebit  = ($getBalance['total_debit'] ?? 0);
        $totalKredit = ($getBalance['total_kredit'] ?? 0);

        // balance = debit - kredit
        $balance = $totalDebit - $totalKredit;

        // update header
        $builderHeader->where('docno', $docno)->update([
            'balance'    => $balance,
            'updateby'   => $nama,
            'updatedate' => date('Y-m-d H:i:s')
        ]);
        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'message' => $message
        ]);
    }
    /**
     * Ambil seluruh baris detail draft JUP (sc_tmp.jup_dtl) untuk grid inline addJUP.
     *
     * Dipakai oleh assets/pagejs/finance/jup_add.js (jupLoadDraft).
     */
    public function getJUPDraftRows()
    {
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));
        $nama  = trim((string) $this->session->get('nama'));

        if ($docno === '' || $nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor jurnal belum terbentuk.',
                'rows'    => [],
            ]);
        }

        $rows = $this->db->table('sc_tmp.jup_dtl')
            ->select('idurut, idcoa, nmcoa, dk, cabang, remarks, nilai')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->orderBy('idurut', 'ASC')
            ->get()
            ->getResultArray();

        $balance = $this->getJUPTempBalance($docno);

        return $this->response->setJSON([
            'success'      => true,
            'docno'        => $docno,
            'rows'         => $rows,
            'total_debit'  => $balance['total_debit'],
            'total_kredit' => $balance['total_kredit'],
            'balance'      => $balance['balance'],
        ]);
    }

    /**
     * Simpan seluruh baris grid JUP sekaligus (replace detail draft).
     *
     * Header sc_tmp.jup dipakai ulang / dibuat bila belum ada, lalu seluruh
     * baris grid ditulis ulang ke sc_tmp.jup_dtl. Hal ini menjaga agar draft
     * yang difinalisasi oleh finalEntryJUP() hanya berisi satu header + satu
     * set detail milik user yang sedang login.
     */
    public function saveJUPDetailsBulk()
    {
        $nama       = trim((string) $this->session->get('nama'));
        $docno      = strtoupper(trim((string) $this->request->getPost('docno')));
        $docdate    = trim((string) $this->request->getPost('docdate'));
        $cabang     = strtoupper(trim((string) $this->request->getPost('cabang')));
        $keterangan = strtoupper(trim((string) $this->request->getPost('keterangan')));

        if ($nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Session berakhir, silakan login ulang.',
            ]);
        }

        if ($docno === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor jurnal belum terbentuk.',
            ]);
        }

        if ($cabang === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cabang / Job header belum dipilih.',
            ]);
        }

        $rows = json_decode((string) $this->request->getPost('rows'), true);

        if (!is_array($rows) || count($rows) === 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Detail perkiraan masih kosong.',
            ]);
        }

        // Normalisasi tanggal header (input memakai format YYYY-MM-DD).
        $docdateDb = null;

        if ($docdate !== '') {
            foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $format) {
                $parsed = \DateTime::createFromFormat($format, $docdate);

                if ($parsed !== false) {
                    $docdateDb = $parsed->format('Y-m-d');
                    break;
                }
            }

            if ($docdateDb === null) {
                $time      = strtotime($docdate);
                $docdateDb = $time !== false ? date('Y-m-d', $time) : null;
            }
        }

        // -----------------------------------------------------
        // VALIDASI BARIS GRID
        // -----------------------------------------------------
        $clean = [];

        foreach ($rows as $i => $row) {
            $line = $i + 1;

            $idcoa     = strtoupper(trim((string) ($row['idcoa'] ?? '')));
            $nmcoa     = strtoupper(trim((string) ($row['nmcoa'] ?? '')));
            $dk        = strtoupper(trim((string) ($row['dk'] ?? '')));
            $cabangDtl = strtoupper(trim((string) ($row['cabang'] ?? '')));
            $remarks   = strtoupper(trim((string) ($row['remarks'] ?? '')));
            $nilai     = (float) str_replace(',', '', (string) ($row['nilai'] ?? '0'));

            if ($idcoa === '' || $nmcoa === '') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Baris ' . $line . ': kode / nama perkiraan belum lengkap.',
                ]);
            }

            if ($dk !== 'D' && $dk !== 'K') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Baris ' . $line . ': kolom Debit / Kredit belum dipilih.',
                ]);
            }

            if ($cabangDtl === '') {
                $cabangDtl = $cabang;
            }

            if ($remarks === '') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Baris ' . $line . ': keterangan baris masih kosong.',
                ]);
            }

            if (!($nilai > 0)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Baris ' . $line . ': nilai harus lebih besar dari 0.',
                ]);
            }

            $clean[] = [
                'idcoa'   => $idcoa,
                'nmcoa'   => $nmcoa,
                'dk'      => $dk,
                'cabang'  => $cabangDtl,
                'remarks' => $remarks,
                'nilai'   => $nilai,
            ];
        }

        $db = $this->db;
        $db->transBegin();

        try {
            $now = date('Y-m-d H:i:s');

            $header = $db->table('sc_tmp.jup')
                ->select('idurut, docno, docnotmp')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            // -------------------------------------------------
            // Aplikasi hanya mendukung satu draft JUP per user.
            // Draft baru milik user (bukan salinan dokumen yang sedang
            // direvisi) dibersihkan agar finalEntryJUP() tidak salah
            // mengambil header.
            // -------------------------------------------------
            $otherDrafts = $db->table('sc_tmp.jup')
                ->select('docno, docnotmp')
                ->where('inputby', $nama)
                ->where('docno <>', $docno)
                ->get()
                ->getResultArray();

            foreach ($otherDrafts as $draft) {
                $draftDocno = trim((string) ($draft['docno'] ?? ''));
                $draftRef   = trim((string) ($draft['docnotmp'] ?? ''));

                if ($draftDocno === '' || $draftRef !== '') {
                    continue; // salinan revisi dokumen final, jangan dihapus
                }

                $db->table('sc_tmp.jup_dtl')->where('docno', $draftDocno)->delete();
                $db->table('sc_tmp.jup')
                    ->where('docno', $draftDocno)
                    ->where('inputby', $nama)
                    ->delete();
            }

            // -------------------------------------------------
            // HEADER
            // -------------------------------------------------
            if (!$header) {
                $db->table('sc_tmp.jup')->insert([
                    'docno'      => $docno,
                    'docdate'    => $docdateDb,
                    'cabang'     => $cabang,
                    'keterangan' => $keterangan,
                    'status'     => 'E',
                    'inputby'    => $nama,
                    'inputdate'  => $now,
                ]);
            } else {
                $updateHeader = [
                    'cabang'     => $cabang,
                    'keterangan' => $keterangan,
                    'updateby'   => $nama,
                    'updatedate' => $now,
                ];

                if ($docdateDb !== null) {
                    $updateHeader['docdate'] = $docdateDb;
                }

                $db->table('sc_tmp.jup')
                    ->where('docno', $docno)
                    ->update($updateHeader);
            }

            // -------------------------------------------------
            // DETAIL (replace)
            // -------------------------------------------------
            $db->table('sc_tmp.jup_dtl')->where('docno', $docno)->delete();

            $seq = 0;

            foreach ($clean as $row) {
                $seq++;

                // uniqueid tetap unik walau COA sama pada satu dokumen.
                $uniqueid = hash('sha256', $row['nmcoa'] . '|' . $docno . '|' . $nama . '|' . $now . '|' . $seq);

                $db->table('sc_tmp.jup_dtl')->insert([
                    'docno'     => $docno,
                    'idcoa'     => $row['idcoa'],
                    'nmcoa'     => $row['nmcoa'],
                    'dk'        => $row['dk'],
                    'cabang'    => $row['cabang'],
                    'remarks'   => $row['remarks'],
                    'nilai'     => $row['nilai'],
                    'status'    => 'F',
                    'inputby'   => $nama,
                    'inputdate' => $now,
                    'uniqueid'  => $uniqueid,
                ]);
            }

            // -------------------------------------------------
            // BALANCE HEADER
            // -------------------------------------------------
            $balance = $this->getJUPTempBalance($docno);

            $db->table('sc_tmp.jup')
                ->where('docno', $docno)
                ->update([
                    'balance'    => $balance['balance'],
                    'updateby'   => $nama,
                    'updatedate' => $now,
                ]);

            if ($db->transStatus() === false) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan detail JUP.',
                ]);
            }

            $db->transCommit();

            return $this->response->setJSON([
                'success'      => true,
                'docno'        => $docno,
                'message'      => 'Detail JUP berhasil disimpan.',
                'total_debit'  => $balance['total_debit'],
                'total_kredit' => $balance['total_kredit'],
                'balance'      => $balance['balance'],
            ]);

        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'saveJUPDetailsBulk gagal menyimpan detail {docno}: {pesan}', [
                'docno' => $docno,
                'pesan' => $e->getMessage(),
            ]);

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan detail JUP: ' . $e->getMessage(),
            ]);
        }
    }




    public function updateStatusPO()
    {
        $docno = $this->request->getPost('docno');
        $status = $this->request->getPost('status');
        if (!$docno || !$status) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter tidak lengkap'
            ]);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('sc_trx.po');
        $builder->where('docno', $docno);
        /*tambahan sultan*/
        $info = array('status' => $status);
        $update = $builder->update($info);

        if ($update) {
            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }



    /**
     * Buka dokumen JUP yang sudah final / cetak ke halaman input untuk direvisi.
     *
     * Alur yang dipakai (sesuai trigger database sc_trx.tr_jup()):
     *   status sc_trx.jup diubah F -> E, lalu trigger menyalin header + detail
     *   ke sc_tmp.jup / sc_tmp.jup_dtl dengan docnotmp = docno.
     *   Dengan docnotmp terisi, "Simpan Final Data" berikutnya memperbarui
     *   dokumen yang sama (tidak membuat nomor dokumen baru).
     */
    function updateJUP()
    {
        $nama = trim((string) $this->session->get('nama'));
        $urlBack = base_url('ka/accounting/jup');

        if ($nama === '') {
            return redirect()->to($urlBack);
        }

        // id / docno dikirim dalam bentuk hex (lihat tombol Update di list JUP)
        $idHex = trim((string) $this->request->getGet('id'));
        if ($idHex === '') {
            $idHex = trim((string) $this->request->getGet('docno'));
        }

        $docno = '';
        if ($idHex !== '' && ctype_xdigit($idHex) && strlen($idHex) % 2 === 0) {
            $docno = trim((string) hex2bin($idHex));
        }

        if ($docno === '') {
            $this->session->setFlashdata('jup_update_error',
                'Dokumen JUP tidak valid. Silakan pilih data dari daftar JUP.');
            return redirect()->to($urlBack);
        }

        $db = \Config\Database::connect();

        try {
            $header = $db->table('sc_trx.jup')
                ->select('*')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            if (!$header) {
                $this->session->setFlashdata('jup_update_error',
                    'Dokumen JUP ' . esc($docno) . ' tidak ditemukan.');
                return redirect()->to($urlBack);
            }

            $status = strtoupper(trim((string) $header['status']));

            if (!in_array($status, ['F', 'P'], true)) {
                $this->session->setFlashdata('jup_update_error',
                    'Dokumen JUP ' . esc($docno) . ' berstatus ' . esc($status) . ' sehingga tidak dapat diupdate. '
                    . 'Hanya dokumen FINAL USER (F) atau CETAK/PRINT (P) yang dapat diupdate.');
                return redirect()->to($urlBack);
            }

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM REVISI) */
            $logHeader = $this->financeLogFilterHeaderRow($header);
            $logItems  = $this->financeLogItems('sc_trx.jup_dtl', $docno);

            // Satu dokumen hanya boleh diedit satu user pada satu waktu karena
            // trigger menyalin dokumen ke tabel temporary (sc_tmp.jup).
            $draft = $db->table('sc_tmp.jup')
                ->select('inputby')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            if ($draft && trim((string) $draft['inputby']) !== $nama) {
                $this->session->setFlashdata('jup_update_error',
                    'Dokumen JUP ' . esc($docno) . ' sedang diedit oleh user lain ('
                    . esc(trim((string) $draft['inputby'])) . ').');
                return redirect()->to($urlBack);
            }

            $now = date('Y-m-d H:i:s');

            $db->transBegin();

            // Aplikasi hanya mendukung satu draft JUP per user, jadi draft lama
            // (milik user ini) dan sisa draft dokumen ini dibersihkan dulu.
            $db->table('sc_tmp.jup_dtl')->where('inputby', $nama)->orWhere('docno', $docno)->delete();
            $db->table('sc_tmp.jup')->where('inputby', $nama)->orWhere('docno', $docno)->delete();

            // Status P (cetak) dinormalkan ke F dulu, sebab trigger tr_jup()
            // hanya menyalin dokumen ke temporary saat transisi F -> E.
            if ($status === 'P') {
                $db->table('sc_trx.jup')
                    ->where('docno', $docno)
                    ->where('status', 'P')
                    ->update([
                        'status'     => 'F',
                        'updateby'   => $nama,
                        'updatedate' => $now,
                    ]);
            }

            // F -> E : trigger sc_trx.tr_jup() menyalin header + detail ke
            // sc_tmp.jup / sc_tmp.jup_dtl beserta docnotmp = docno.
            $db->table('sc_trx.jup')
                ->where('docno', $docno)
                ->where('status', 'F')
                ->update([
                    'status'     => 'E',
                    'updateby'   => $nama,
                    'updatedate' => $now,
                ]);

            $tempHeader = $db->table('sc_tmp.jup')->where('docno', $docno)->countAllResults();

            if ((int) $tempHeader === 0) {
                $db->transRollback();
                $this->session->setFlashdata('jup_update_error',
                    'Dokumen JUP ' . esc($docno) . ' gagal dibuka untuk diupdate. Silakan hubungi administrator.');
                return redirect()->to($urlBack);
            }

            // Hasil salinan trigger memakai inputby pembuat dokumen; alihkan ke
            // user yang melakukan update agar halaman input (addJUP) menampilkannya.
            $db->table('sc_tmp.jup')
                ->where('docno', $docno)
                ->update([
                    'inputby'    => $nama,
                    'updateby'   => $nama,
                    'updatedate' => $now,
                ]);

            $db->table('sc_tmp.jup_dtl')
                ->where('docno', $docno)
                ->update([
                    'inputby'    => $nama,
                    'updateby'   => $nama,
                    'updatedate' => $now,
                ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                $this->session->setFlashdata('jup_update_error',
                    'Dokumen JUP ' . esc($docno) . ' gagal dibuka untuk diupdate.');
                return redirect()->to($urlBack);
            }

            $db->transCommit();

            /* LOG AKTIVITAS : BUKA JURNAL UMUM PERKIRAAN UNTUK EDIT (I.K.A.1) */
            $logData = array_merge($logHeader, $this->financeLogTotals($logItems));
            $logData['docno']       = $docno;
            $logData['status']      = 'E';
            $logData['status_lama'] = $status;
            $logData['status_baru'] = 'E';
            $logData['jumlah_item'] = count($logItems);
            $logData['items']       = $logItems;
            $logData['mode']        = 'EDIT ULANG JURNAL UMUM PERKIRAAN';

            $this->financeLogWrite($docno, 'E', 'I.K.A.1', $logData);
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'updateJUP gagal buka dokumen {docno}: {pesan}', [
                'docno' => $docno,
                'pesan' => $e->getMessage(),
            ]);

            $this->session->setFlashdata('jup_update_error',
                'Dokumen JUP ' . esc($docno) . ' gagal dibuka untuk diupdate: ' . esc($e->getMessage()));
            return redirect()->to($urlBack);
        }

        // Draft sudah tersalin ke sc_tmp.jup / sc_tmp.jup_dtl.
        return redirect()->to(base_url('ka/accounting/addJUP'));
    }

    function showing_juptrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_finance->q_jup_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_juptemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_finance->q_jup_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_jup_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_finance->q_jup_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_jup_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.jup_dtl')
            ->where('idurut', $id)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Data tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'data'   => $row
        ]);
    }

    public function delete_jup_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.jup_dtl');

        // ambil ids (bisa array atau single)
        $ids = $request->getPost('ids');

        // normalisasi: pastikan array
        if (empty($ids)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter ids tidak boleh kosong'
            ]);
        }

        if (!is_array($ids)) {
            $ids = [$ids];
        }

        $db->transBegin();

        try {

            // docno yang terpengaruh (dipakai untuk hitung ulang balance header)
            $deletedRows = $db->table('sc_tmp.jup_dtl')
                ->select('*')
                ->whereIn('idurut', $ids)
                ->get()
                ->getResultArray();

            $docnoList = array_values(array_unique(array_column($deletedRows, 'docno')));

            $builder
                ->whereIn('idurut', $ids)
                ->delete();

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            // HITUNG ULANG BALANCE HEADER (balance = total debit - total kredit)
            foreach ($docnoList as $docnoDtl) {
                $docnoDtl = trim((string) $docnoDtl);

                if ($docnoDtl === '') {
                    continue;
                }

                $balanceDtl = $this->getJUPTempBalance($docnoDtl);

                $db->table('sc_tmp.jup')
                    ->where('docno', $docnoDtl)
                    ->update([
                        'balance'    => $balanceDtl['balance'],
                        'updateby'   => trim((string) $this->session->get('nama')),
                        'updatedate' => date('Y-m-d H:i:s')
                    ]);
            }

            $db->transCommit();

            /* LOG AKTIVITAS : HAPUS DETAIL DRAFT JURNAL UMUM PERKIRAAN (I.K.A.1) */
            foreach ($docnoList as $docnoDtl) {
                $docnoDtl = trim((string) $docnoDtl);

                if ($docnoDtl === '') {
                    continue;
                }

                $items = $this->financeLogFilterItemRows(array_values(array_filter(
                    $deletedRows,
                    static function ($row) use ($docnoDtl) {
                        return trim((string) ($row['docno'] ?? '')) === $docnoDtl;
                    }
                )));

                $logData = array_merge(
                    $this->financeLogHeader('sc_tmp.jup', $docnoDtl),
                    $this->financeLogTotals($items)
                );

                $logData['docno']        = $docnoDtl;
                $logData['ids']          = array_values($ids);
                $logData['jumlah']       = count($items);
                $logData['deleted_data'] = $items;
                $logData['mode']         = 'HAPUS DETAIL DRAFT JURNAL UMUM PERKIRAAN';

                $this->financeLogWrite($docnoDtl, 'D', 'I.K.A.1', $logData);
            }

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data JUP Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }


    function list_tmp_jup_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_finance->get_t_jup_dtl_temp_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->idcoa;
            $row[] = $lm->nmcoa;
            $row[] = $lm->remarks;
            $row[] = $lm->dk;
            $row[] = $lm->cabang;
            $row[] = '<div class="ratakanan">'. number_format($lm->nilai, 2, '.', ',') . '</div>';
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_finance->t_jup_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_finance->t_jup_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_jup_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_finance->get_t_jup_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->idcoa;
            $row[] = $lm->nmcoa;
            $row[] = $lm->remarks;
            $row[] = $lm->dk;
            $row[] = $lm->cabang;
            $row[] = '<div class="ratakanan">'. number_format($lm->nilai, 2, '.', ',') . '</div>';
            $data[] = $row;

        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_finance->t_jup_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_finance->t_jup_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    /**
     * Total debit, total kredit dan balance (debit - kredit) dari detail JUP temporary.
     */
    private function getJUPTempBalance($docno)
    {
        $docno = trim((string) $docno);

        if ($docno === '') {
            return [
                'total_debit'  => 0.0,
                'total_kredit' => 0.0,
                'balance'      => 0.0,
            ];
        }

        $row = $this->db->table('sc_tmp.jup_dtl')
            ->select("
                COALESCE(SUM(CASE WHEN UPPER(TRIM(COALESCE(dk,''))) IN ('DEBIT','D','DR') THEN nilai ELSE 0 END),0) AS total_debit,
                COALESCE(SUM(CASE WHEN UPPER(TRIM(COALESCE(dk,''))) IN ('KREDIT','K','CREDIT','CR') THEN nilai ELSE 0 END),0) AS total_kredit
            ")
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $totalDebit  = (float) ($row['total_debit'] ?? 0);
        $totalKredit = (float) ($row['total_kredit'] ?? 0);

        return [
            'total_debit'  => $totalDebit,
            'total_kredit' => $totalKredit,
            'balance'      => $totalDebit - $totalKredit,
        ];
    }

    function finalEntryJUP(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(dk, '') = ''  OR nilai = '0.00' OR COALESCE(nmcoa, '') = '' OR COALESCE(remarks, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_finance->q_jup_master_temp($param);
        $headerRow = $header->getRowArray();

        if (!$headerRow) {
            $this->session->setFlashdata('jup_balance_error', 'Data header JUP tidak ditemukan. Silakan ulangi input JUP.');
            return redirect()->to(base_url('/ka/accounting/addJUP'));
        }

        $status = trim($headerRow['status'] ?? '');
        $cek = $this->m_finance->q_jup_dtl_temp($paramdtl);
        $cek2 = $this->m_finance->q_jup_dtl_temp($paramdtl2);

        // VALIDASI BALANCE: total debit harus sama dengan total kredit
        $jupBalance = $this->getJUPTempBalance($headerRow['docno'] ?? '');


        $builder = $this->db->table('sc_tmp.jup');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');

        // =====================================================
        // TOLAK SIMPAN FINAL JIKA TOTAL DEBIT <> TOTAL KREDIT
        // (balance harus 0, tidak boleh hanya mengandalkan validasi client)
        // =====================================================
        if (abs($jupBalance['balance']) > 0.005)
        {
            $this->session->setFlashdata('jup_balance_error',
                'Total Debit (' . number_format($jupBalance['total_debit'], 2, '.', ',') . ') ' .
                'dengan Total Kredit (' . number_format($jupBalance['total_kredit'], 2, '.', ',') . ') tidak sama. ' .
                'Balance harus 0 sebelum data disimpan (balance saat ini: ' .
                number_format($jupBalance['balance'], 2, '.', ',') . ').');

            return redirect()->to(base_url('/ka/accounting/addJUP'));
        }

        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.K.A.1');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.K.A.1',
            );
            $builder_trxerror->insert($infotrxerror);

            // Beri pesan yang jelas agar tombol "Simpan Final Data" tidak
            // terkesan tidak berfungsi (penyebab penolakan selalu ditampilkan)
            $this->session->setFlashdata('jup_final_error',
                $cek->getNumRows() > 0
                    ? 'Simpan final ditolak: ada ' . $cek->getNumRows() . ' baris detail yang belum lengkap (Debit/Kredit, Nilai, Nama Perkiraan, atau Keterangan masih kosong).'
                    : 'Simpan final ditolak: belum ada detail perkiraan yang diinput.');

            return redirect()->to(base_url('/ka/accounting/addJUP'));
        } else {
            // Ambil dari request POST
            // $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $docdate   = trim($this->request->getPost('docdate'));
            $keterangan   = trim($this->request->getPost('keterangan'));

            // Convert expdate ke format YYYY-MM-DD
            $docdateph = null;
            if (!empty($docdate)) {
                $docdateph = date('Y-m-d', strtotime(str_replace('-', '/', $docdate)));
            }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                'docdate'        => $docdateph,
                // 'senddate'       => $senddateph,
                // 'jthtempo'       => $jthtempo,
                // 'kdsupplier'     => strtoupper($kdsupplier),
                // 'alamatsupplier' => strtoupper($alamatsupplier),
                // 'alamatkirim'    => strtoupper($alamatkirim),
                'keterangan'     => strtoupper($keterangan),
                // 'currcode'       => $currcode,
                // 'kurs'           => $kurs_clean,
                // 'isinclusive'    => strtoupper($isinclusive),
                // 'idtax'          => strtoupper($idtax),
                // 'syarat'         => strtoupper($syarat)
                // 'pemohon'       => $pemohon (jika masih diperlukan nanti bisa ditambahkan)
            ];

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM STATUS F) */
            $logDocno    = trim((string) ($headerRow['docno'] ?? ''));
            $logData     = null;
            $logIsUpdate = false;

            if ($logDocno !== '') {
                list($logData, $logIsUpdate) = $this->financeLogFinalData(
                    'sc_tmp.jup',
                    'sc_tmp.jup_dtl',
                    'sc_trx.jup',
                    'sc_trx.jup_dtl',
                    $logDocno,
                    'FINALISASI JURNAL UMUM PERKIRAAN'
                );
            }

            $info = array(
                'status' => 'F'
            );
            $builder->where('inputby',$nama);

            // -------------------------------------------------
            // UPDATE status F memicu trigger sc_tmp.tr_jup_finalize().
            // Jika trigger gagal (mis. bentrok uq_transaction_hd),
            // tampilkan pesan yang bisa dibaca user, bukan error page.
            // -------------------------------------------------
            try {
                $simpanFinal = $builder->update($info);
            } catch (\Throwable $e) {
                log_message('error', 'finalEntryJUP gagal simpan final: {pesan}', [
                    'pesan' => $e->getMessage(),
                ]);

                $this->session->setFlashdata('jup_final_error', $this->buildJUPFinalErrorMessage($e));

                return redirect()->to(base_url('/ka/accounting/addJUP'));
            }

            if ($simpanFinal) {
                $paramerror=" and userid='$nama' and modul='I.K.A.1'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                /* LOG AKTIVITAS : FINALISASI JURNAL UMUM PERKIRAAN (I.K.A.1) */
                if ($logData !== null) {
                    $this->financeLogWrite($logDocno, $logIsUpdate ? 'U' : 'I', 'I.K.A.1', $logData);
                }

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/ka/accounting/jup'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.K.A.1',
                );
                $builder_trxerror->insert($infotrxerror);

                $this->session->setFlashdata('jup_final_error',
                    'Simpan final gagal disimpan. Periksa kembali detail perkiraan (Debit/Kredit, Nilai, Nama Perkiraan, Keterangan, dan Cost Center) lalu coba lagi.');

                return redirect()->to(base_url('/ka/accounting/addJUP'));
            }



        }

    }

    /**
     * Pesan ramah untuk kegagalan simpan final JUP (exception dari trigger DB).
     */
    private function buildJUPFinalErrorMessage(\Throwable $e)
    {
        $raw = (string) $e->getMessage();

        // Bentrok unique key header transaksi:
        // UNIQUE (docno, doctype, journal_type, type_in_out, idbranch, ref_docno, ref_doctype)
        // -> terjadi bila ada lebih dari satu baris arah (D/K) yang sama
        //    dengan cabang/Cost Center berbeda pada satu dokumen.
        if (stripos($raw, 'uq_transaction_hd') !== false) {
            return 'Simpan final gagal: kunci header transaksi bentrok (uq_transaction_hd). '
                . 'Penyebab umumnya ada lebih dari satu baris detail dengan arah (Debit/Kredit) '
                . 'dan cabang sama tetapi Cost Center berbeda, sehingga header hanya mendukung '
                . 'satu baris per arah. Samakan Cost Center pada baris detail tersebut, lalu simpan ulang.';
        }

        // COA / nilai / DK tidak valid (validasi di sc_trx.fn_sync_jup_detail_jvgenl)
        if (preg_match('/COA .* tidak ditemukan|COA JUP kosong|DK JUP harus|Nilai JUP tidak boleh negatif/i', $raw)) {
            return 'Simpan final ditolak: ' . trim(preg_replace('/\s+/', ' ', $raw));
        }

        $singkat = trim(preg_replace('/\s+/', ' ', $raw));

        if (function_exists('mb_substr')) {
            $singkat = mb_substr($singkat, 0, 300);
        } else {
            $singkat = substr($singkat, 0, 300);
        }

        return 'Simpan final gagal diproses oleh database: ' . $singkat;
    }

    public function finalEntryPO_DP()
    {
        $nama = trim($this->session->get('nama'));

        $this->db->transStart();

        /*
        ==========================
        VALIDASI DATA PO
        ==========================
        */

        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' 
                    AND (COALESCE(unit, '') = ''  
                    OR qty = '0.00' 
                    OR qty = '0' 
                    OR COALESCE(nmbarang, '') = '' 
                    OR COALESCE(descriptionpo, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_finance->q_po_master_temp($param)->getRowArray();
        $cek = $this->m_finance->q_po_dtl_temp($paramdtl);
        $cek2 = $this->m_finance->q_po_dtl_temp($paramdtl2);

        if(!$header){
            return redirect()->to(base_url('/ka/finance/addPO'));
        }

        $status = trim($header['status']);

        /*
        ==========================
        TRX ERROR CLEAN
        ==========================
        */

        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid',$nama)
            ->where('modul','I.K.A.1')
            ->delete();

        if (($status === 'E' && $cek->getNumRows() > 0) || ($cek2->getNumRows() <= 0))
        {
            $builder_trxerror->insert([
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.K.A.1',
            ]);

            return redirect()->to(base_url('/ka/finance/addPO'));
        }

        /*
        ==========================
        AMBIL POST DATA
        ==========================
        */

        $docdate   = trim($this->request->getPost('docdate'));
        $senddate  = trim($this->request->getPost('senddate'));
        $jthtempo  = trim($this->request->getPost('jthtempo'));
        $kdsupplier = trim($this->request->getPost('kdsupplier'));
        $alamatsupplier = trim($this->request->getPost('alamatsupplier'));
        $alamatkirim = trim($this->request->getPost('alamatkirim'));
        $keterangan = trim($this->request->getPost('keterangan'));
        $currcode = trim($this->request->getPost('currcode'));
        $idtax = trim($this->request->getPost('idtax'));
        $syarat = trim($this->request->getPost('syarat'));
        $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';
        $dpp_clean = $this->cleanNumber($this->request->getPost('dpp'));
        $jumlahpajak_clean = $this->cleanNumber($this->request->getPost('jumlahpajak'));
        $total_clean = $this->cleanNumber($this->request->getPost('total'));

        /*
        ==========================
        FORMAT KURS
        ==========================
        */

        $kurs = trim($this->request->getPost('kurs'));
        $kurs_clean = !empty($kurs) ? str_replace(',', '', $kurs) : 0;

        /*
        ==========================
        FORMAT DATE
        ==========================
        */

        $docdateph = !empty($docdate) ? date('Y-m-d', strtotime(str_replace('-', '/', $docdate))) : null;
        $senddateph = !empty($senddate) ? date('Y-m-d', strtotime(str_replace('-', '/', $senddate))) : null;

        /*
        ==========================
        UPDATE HEADER TMP PO
        ==========================
        */

        $this->db->table('sc_tmp.po')
            ->where('inputby',$nama)
            ->update([
                'docdate' => $docdateph,
                'senddate' => $senddateph,
                'jthtempo' => $jthtempo,
                'kdsupplier' => strtoupper($kdsupplier),
                'alamatsupplier' => strtoupper($alamatsupplier),
                'alamatkirim' => strtoupper($alamatkirim),
                'keterangan' => strtoupper($keterangan),
                'currcode' => $currcode,
                'kurs' => $kurs_clean,
                'dpp' => $dpp_clean,
                'jumlahpajak' => $jumlahpajak_clean,
                'total' => $total_clean,
                'isinclusive' => strtoupper($isinclusive),
                'idtax' => strtoupper($idtax),
                'syarat' => strtoupper($syarat)
            ]);

        /*
        ==========================
        AMBIL HEADER LAGI
        ==========================
        */

        $header = $this->db->table('sc_tmp.po')
            ->where('inputby',$nama)
            ->get()
            ->getRowArray();

        $idurutPO = $header['idurut'];

        $this->db->table('sc_tmp.po')
            ->where('inputby',$nama)
            ->update(['status'=>'F']);

        /* ambil PO final */

        $trxPO = $this->db->table('sc_trx.po')
            ->where('idurut',$idurutPO)
            ->get()
            ->getRowArray();

        $docnoPOFinal = $trxPO['docno'];

        /* ambil suffix */

        /*
        ==========================
        GENERATE DOCNO UMB
        ==========================
        */

        $prefix = 'UMK';
        $infix = date('ym', strtotime($this->session->get('logindate')));
        // $kodeSuffix = 'PT';
        $parts = explode('/',$docnoPOFinal);
        $suffixPart = trim($parts[2]);
        $kodeSuffix = preg_replace('/[0-9]/','',$suffixPart);

        $like = $prefix.'/'.$infix.'/'.$kodeSuffix;

        $sql = "
            SELECT docno FROM sc_trx.umb WHERE docno LIKE '$like%'
            UNION ALL
            SELECT docno FROM sc_tmp.umb WHERE docno LIKE '$like%'
            ORDER BY docno DESC
            LIMIT 1
        ";

        $row = $this->db->query($sql)->getRowArray();

        if($row){
            $parts = explode('/',$row['docno']);
            $last = preg_replace('/[^0-9]/','',$parts[2]);
            $next = str_pad(((int)$last)+1,4,'0',STR_PAD_LEFT);
        }else{
            $next = '0001';
        }

        $docnoUMB = $prefix.'/'.$infix.'/'.$kodeSuffix.$next;

        /*
        ==========================
        INSERT TMP UMB
        ==========================
        */


        $this->db->table('sc_tmp.umb')->insert([
            'docno'          => $docnoUMB,
            'docdate'        => $header['docdate'],
            'cabang'         => $header['cabang'],
            'jthtempo'       => $header['jthtempo'],
            'kdsupplier'     => $header['kdsupplier'],
            'nmsupplier'     => $header['nmsupplier'],
            'alamatsupplier' => $header['alamatsupplier'],
            'currcode'       => $header['currcode'],
            'kurs'           => $header['kurs'],
            'idtax'          => $header['idtax'],
            'isinclusive'    => $header['isinclusive'],
            'dpp'            => $header['dpp'],
            'jumlahpajak'    => $header['jumlahpajak'],
            'total'          => $header['total'],
            'keterangan'     => $header['keterangan'],
            'dk'             => 'KREDIT',
            'status'         => 'E',
            'inputby'        => $nama,
            'inputdate'      => date('Y-m-d H:i:s')
        ]);

        /*
        ==========================
        VALIDASI INSERT TMP
        ==========================
        */

        $cekTmp = $this->db->table('sc_tmp.umb')
            ->where('docno', $docnoUMB)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if(!$cekTmp){
            $this->db->transRollback();
            throw new \RuntimeException('Insert TMP UMB gagal.');
        }

        /*
        ==========================
        FINALIZE TMP (E → F)
        Trigger akan:
        - insert ke sc_trx.umb
        - delete sc_tmp.umb
        ==========================
        */

        $this->db->table('sc_tmp.umb')
            ->where('docno', $docnoUMB)
            ->where('inputby', $nama)
            ->update([
                'status' => 'F'
            ]);

        /*
        ==========================
        AMBIL DOCNO FINAL DI TRX
        (docno bisa berubah karena trigger)
        ==========================
        */

        $trxUMB = $this->db->table('sc_trx.umb')
            ->where('inputby', $nama)
            ->orderBy('inputdate','DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if(!$trxUMB){
            $this->db->transRollback();
            throw new \RuntimeException('Finalize UMB gagal, data tidak masuk trx.');
        }

        $docnoUMBFinal = $trxUMB['docno'];

        /*
        ==========================
        UBAH TRX → EDIT MODE (F → E)
        Trigger akan insert kembali ke TMP
        ==========================
        */

        $this->db->table('sc_trx.umb')
            ->where('docno', $docnoUMBFinal)
            ->update([
                'status' => 'E'
            ]);

        /*
        ==========================
        LINK PO → UMB
        ==========================
        */

        $this->db->table('sc_trx.po')
            ->where('docno',$docnoPOFinal)
            ->update([
                'docnoumb' => $docnoUMBFinal
            ]);

        $this->db->transComplete();

        /*
        ==========================
        REDIRECT
        ==========================
        */

        return redirect()->to(
            base_url('/ka/finance/addUMB')
        );
    }


    function show_jup(){
        $module = 'Jurnal Umum Perkiraan';
        $table = 'sc_trx.jup';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.jup');

        /* LOG AKTIVITAS : CETAK JURNAL UMUM PERKIRAAN (I.K.A.1) */
        if (is_string($docno) && trim($docno) !== '') {
            $logItems = $this->financeLogItems('sc_trx.jup_dtl', $docno);
            $logData  = array_merge(
                $this->financeLogHeader('sc_trx.jup', $docno),
                $this->financeLogTotals($logItems)
            );

            $logData['docno']       = $docno;
            $logData['jumlah_item'] = count($logItems);
            $logData['items']       = $logItems;
            $logData['mode']        = 'CETAK JURNAL UMUM PERKIRAAN';

            $this->financeLogWrite($docno, 'P', 'I.K.A.1', $logData);
        }

        //    $builder = $builder
        //         ->where('docno', $docno)
        //         ->update([
        //             'status'=> 'P',
        //             'printby' => $nama,
        //             'printdate' => date('Y-m-d H:i:s')
        //         ]);


        $enc_docno = $this->fiky_encryption->sealed($docno);

        //$enc_docdate= $this->fiky_encryption->sealed($docdate);
        // $enc_idlocation = $this->fiky_encryption->sealed($idlocation);
        // $enc_idgroup = $this->fiky_encryption->sealed($idgroup);
        // $enc_formheader = $this->fiky_encryption->sealed($formheader);

        $title = " Bukti Jurnal";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("ka/accounting/api_jup/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_jup.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno);
    }

    function api_jup(){
        $nama = trim($this->session->get('nama'));

        $dtlbranch = $this->m_global->q_master_branch()->getRowArray();
        $branch = strtoupper(trim($dtlbranch['branch']));
        $docno=trim($this->fiky_encryption->unseal($this->request->getGet('enc_docno')));
        //$docdate=trim($this->fiky_encryption->unseal($this->request->getGet('enc_docdate')));
        // $idlocation=trim($this->fiky_encryption->unseal($this->request->getGet('enc_idlocation')));
        // $idgroup=trim($this->fiky_encryption->unseal($this->request->getGet('enc_idgroup')));
        //$docno=trim($this->request->getGet('enc_docno'));

        // $ddate = explode(' - ',$docdate);
        // $tgl1 = date('Y-m-d',strtotime($ddate[0]));
        // $tgl2 = date('Y-m-d',strtotime($ddate[1]));

        if (empty($docno) or $docno==='') {
            $param_brg = "";
        } else {
            $param_brg = " and docno='$docno'";
        }

        // //idgroup
        // if (!empty($idgroup)) {
        //     $param_group=" and idgroup='$idgroup'";
        // } else {  $param_group=""; }


        $databranch = $this->m_global->q_master_branch();
        $param=" and docno='$docno'";
        $datamst = $this->m_finance->q_jup_master($param);
        $datadtl = $this->m_finance->q_jup_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {


            // // 🔹 Ambil nmsupplier berdasarkan kdsupplier
            // $kdsupplier = trim($detail->kdsupplier);

            // $supplier = $this->db->query("
            //     SELECT nmsupplier
            //     FROM sc_mst.mstsupplier
            //     WHERE TRIM(kdsupplier) = ?
            //     LIMIT 1
            // ", [$kdsupplier])->getRow();

            // // 🔹 Set ke object detail
            // $detail->nmsupplierdata = $supplier->nmsupplier ?? '';
            // $nilai = $detail->total; // dari database

            // $data['total'] = $nilai;
            // $data['total_terbilang'] = strtoupper($this->terbilang($nilai));
            // $detail->terbilang = $data['total_terbilang'];


            // $currcode = trim($detail->currcode);

            // $currency = $this->db->query("
            //     SELECT currname
            //     FROM sc_mst.currency
            //     WHERE TRIM(currcode) = ?
            //     LIMIT 1
            // ", [$currcode])->getRow();

            // $cleanedCurrname = $currency->currname ?? '';
            // $cleanedCurrname = str_replace('(LUAR NEGERI)', '', $cleanedCurrname);
            // $cleanedCurrname = trim($cleanedCurrname);

            // $detail->currname = $cleanedCurrname;



            $detail->namauser = $nama;

        }

        $detailRows = $datadtl->getResultArray();

        // minimum row yang ingin ditampilkan
        $minRow = 20;

        // hitung kekurangan
        $kurang = $minRow - count($detailRows);

        // =========================
        // DATA ASLI = dummy 0
        // =========================
        foreach ($detailRows as &$row) {
            $row['dummy'] = 0;
        }

        // =========================
        // TAMBAHKAN ROW KOSONG
        // =========================
        if ($kurang > 0) {

            for ($i = 0; $i < $kurang; $i++) {

                $detailRows[] = [

                    // penanda row kosong
                    'dummy'        => 1,

                    // field existing
                    'accno'        => '',
                    'accname'      => '',
                    'keterangan'   => '',
                    'debet'        => '',
                    'kredit'       => '',
                    'nilai'        => ''

                ];
            }
        }

        header("Content-Type: text/json");
        return json_encode(
            array(

                'info' => array([
                    //'date1' => date('d-m-Y',strtotime($tgl1)),
                    //'date2' => date('d-m-Y',strtotime($tgl2)),
                    'date1' => date('d-m-Y'),
                    'date2' => date('d-m-Y'),
                    'datenow' => date('d-m-Y'),
                    'userid' => $nama,
                    'param' => $param,

                ]
                ),
                'branch' => $databranch->getResult(),
                'master' => $datamst->getResult(),
                'detail' => $detailRows,
            ), JSON_PRETTY_PRINT);
    }


    function penyebut($nilai) {
        $nilai = abs($nilai);
        $huruf = array("", "satu", "dua", "tiga", "empat", "lima", "enam",
            "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
        $temp = "";

        if ($nilai < 12) {
            $temp = " " . $huruf[$nilai];
        } else if ($nilai < 20) {
            $temp = $this->penyebut($nilai - 10) . " belas";
        } else if ($nilai < 100) {
            $temp = $this->penyebut($nilai / 10) . " puluh" . $this->penyebut($nilai % 10);
        } else if ($nilai < 200) {
            $temp = " seratus" . $this->penyebut($nilai - 100);
        } else if ($nilai < 1000) {
            $temp = $this->penyebut($nilai / 100) . " ratus" . $this->penyebut($nilai % 100);
        } else if ($nilai < 2000) {
            $temp = " seribu" . $this->penyebut($nilai - 1000);
        } else if ($nilai < 1000000) {
            $temp = $this->penyebut($nilai / 1000) . " ribu" . $this->penyebut($nilai % 1000);
        } else if ($nilai < 1000000000) {
            $temp = $this->penyebut($nilai / 1000000) . " juta" . $this->penyebut($nilai % 1000000);
        } else if ($nilai < 1000000000000) {
            $temp = $this->penyebut($nilai / 1000000000) . " milyar" . $this->penyebut($nilai % 1000000000);
        }

        return $temp;
    }

    function terbilang($nilai) {
        $nilai = floatval($nilai);

        $integer = floor($nilai);
        $decimal = $nilai - $integer;

        $hasil = trim($this->penyebut($integer));

        // Handle decimal (koma)
        if ($decimal > 0) {
            $decimalStr = substr(strstr(number_format($nilai, 2, '.', ''), '.'), 1);
            $angka = ["0"=>"nol","1"=>"satu","2"=>"dua","3"=>"tiga","4"=>"empat","5"=>"lima","6"=>"enam","7"=>"tujuh","8"=>"delapan","9"=>"sembilan"];

            $hasil .= " koma";

            for ($i = 0; $i < strlen($decimalStr); $i++) {
                $hasil .= " " . $angka[$decimalStr[$i]];
            }
        }

        return strtoupper($hasil);
    }


    // =================================== UMB ===========================================


    public function umt()
    {
        $data['title']="Uang Muka Titipan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.K.B.1'; $versirelease='I.K.B.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.K.B.1'";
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
        /* Pesan kegagalan proses (update / clear entry) */
        $flashError = $this->session->getFlashdata('umt_error');
        if (!empty($flashError)) {
            $data['message'] .= "<div class='alert alert-danger'>" . esc($flashError) . "</div>";
        }
        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_finance->q_umt_master_temp($param);
        /* Header sisa revisi (status E) yang draftnya sudah tidak ada */
        $paramstale = " and coalesce(inputby,'')='$nama' and trim(status)='E'";
        $dtlstale = $this->m_finance->q_umt_master($paramstale);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0 || $dtlstale->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('ka/finance/clearEntryUMT');
            $urlnext = base_url('ka/finance/addUMT');
            /* Bila yang menggantung hanya header sisa revisi (draftnya sudah tidak ada),
               Continue diarahkan ke updateUMT supaya dokumen yang sama dilanjutkan
               dan tidak meninggalkan header berstatus E. */
            if ($dtl->getNumRows() === 0) {
                $rowStale = $dtlstale->getRowArray();
                if (!empty($rowStale['docno'])) {
                    $urlnext = base_url('ka/finance/updateUMT') . '/?id=' . bin2hex(trim($rowStale['docno'])) . '&docno=' . bin2hex(trim($rowStale['docno']));
                }
            }
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.K.B.1';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('finance/finance/v_list_umt',$data);
    }

    function detailUMT()
    {
        /* Penambahan Squence */
        $data['title']="Detail Uang Muka Titipan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('ka/finance/umt'));
        }
        $kodemenu='I.K.B.1'; $versirelease='I.K.B.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.K.B.1'";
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
        $data['dtldata'] = $this->m_finance->q_umt_master($param)->getRowArray();
        return $this->template->render('finance/finance/v_detail_umt',$data);
    }

    function list_umt(){
        $list = $this->m_finance->get_t_front_umt_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.K.B.1';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView = isset($datadtl['dtl_akses']['a_view']) && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status = strtoupper(trim($lm->status_desc));
            $docno  = trim($lm->docno);
            $docnoHex = bin2hex($docno);
            /* Revisi milik user sendiri tetap boleh dibuka kembali dari daftar */
            $isOwnDraft = ($status === 'REVISION/EDITING' && trim($lm->inputby) === $nama);


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && $status != "APPROVED" && ($status != "REVISION/EDITING" || $isOwnDraft)) {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('ka/finance/updateUMT') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Update This Uang Muka Titipan : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Uang Muka Titipan 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('ka/finance/detailUMT') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail Uang Muka Titipan : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail Uang Muka Titipan 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('ka/finance/show_po') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Print Uang Muka Titipan : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print Uang Muka Titipan 
                </a>';
            }


            // if (trim($status) !== 'APPROVED' && trim($status) !== 'REVISION/EDITING') {
            //         $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
            //             <i class="fa fa-check-circle"></i> Approve</a>';
            // }

            // if (trim($status) == 'APPROVED') {
            //     $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
            //         <i class="fa fa-times-circle"></i> Disapprove</a>';
            // }


            $menuContent = '';

            if ($status === 'CETAK/PRINT') {

                // hanya detail jika ada akses
                if ($canView) {
                    $menuContent .= $detailBtn;
                    $menuContent .= $printBtn;
                }

            } else {

                // selain status tersebut → tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canApprove)   $menuContent .= $approveBtn;
                if ($canApprove)   $menuContent .= $disapproveBtn;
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
                'd/m/Y',
                strtotime(trim($lm->docdate))
            );
            $status = $lm->status_desc ?? $lm->status;
            $badgeClass = 'badge-secondary'; // Default

            switch (strtoupper($status)) {
                case 'DRAFT':
                    $badgeClass = 'badge-secondary';
                    break;
                case 'REVISION/EDITING':
                    $badgeClass = 'badge-warning';
                    break;
                case 'FINAL USER':
                    $badgeClass = 'badge-info';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-success ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
                    break;
            }

            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';

            // Tipe uang muka: 'P' = Pembelian (Supplier / uang muka keluar),
            // selain 'P' = Penjualan (Customer / uang muka masuk).
            $tipeUm = strtoupper(trim((string) ($lm->tipe_um ?? 'P')));
            if ($tipeUm !== 'P') { $tipeUm = 'J'; }

            $kdsupplier = trim((string) ($lm->kdsupplier ?? ''));
            $kdcustomer = trim((string) ($lm->kdcustomer ?? ''));

            $kodeParty   = $tipeUm === 'P' ? $kdsupplier : $kdcustomer;
            $namaParty   = trim((string) ($lm->nmsplr ?? ''));
            $alamatParty = trim((string) ($lm->alamatsplr ?? ''));

            $tipeLabel = $tipeUm === 'P'
                ? '<span class="badge badge-info">PEMBELIAN</span>'
                : '<span class="badge badge-primary">PENJUALAN</span>';

            $row[] = '<div class="text-center">' . $tipeLabel . '</div>';
            $row[] = $kodeParty;
            $row[] = $namaParty;
            $row[] = $alamatParty;
            $row[] = $lm->nmkota;
            $row[] = $lm->currcode;

            $docdate  = trim($lm->docdate);
            $jthtempo = (int) $lm->jthtempo;

            if (!empty($docdate)) {

                $date = new \DateTime(trim($lm->docdate));
                $date->modify("+{$jthtempo} days");

                $jatuhTempo = $date->format('d/m/Y');

            } else {
                $jatuhTempo = '';
            }

            $row[] = $jatuhTempo;
            // D/K mengikuti tipe uang muka (dihitung di trigger jurnal):
            // Pembelian = Debit uang muka, Penjualan = Kredit uang muka.
            $row[] = $tipeUm === 'P' ? 'D' : 'K';
            $row[] = '<div class="ratakanan">'. number_format((float) $lm->dpp, 0, '.', ',') . '</div>';
            $row[] = $lm->keterangan;

            $row[] = $lm->nmbranch;


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_finance->t_front_umt_view_count_all(),
            "recordsFiltered" => $this->m_finance->t_front_umt_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function clearEntryUMT()
    {
        $nama = trim($this->session->get('nama'));
        $db   = $this->db;

        /* Draft (entry baru / revisi) milik user */
        $drafts = $db->table('sc_tmp.umt')
            ->select('*')
            ->where('trim(inputby)', $nama)
            ->get()->getResultArray();

        /* Header sisa revisi yang statusnya masih E */
        $leftovers = $db->table('sc_trx.umt')
            ->select('*')
            ->where('trim(inputby)', $nama)
            ->where('trim(status)', 'E')
            ->get()->getResultArray();

        if ($drafts === array() && $leftovers === array()) {
            return redirect()->to(base_url('ka/finance/umt'));
        }

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM CLEAR) */
        $logEvents = array();

        foreach ($drafts as $row) {
            $logEvents[] = array(
                'docno' => trim((string) ($row['docno'] ?? '')),
                'data'  => array_merge(
                    $this->financeLogFilterHeaderRow($row),
                    array(
                        'status'      => 'DELETED',
                        'status_lama' => trim((string) ($row['status'] ?? '')),
                        'status_baru' => 'DRAFT DIHAPUS',
                        'mode'        => 'HAPUS DRAFT UANG MUKA TITIPAN',
                    )
                ),
            );
        }

        $db->transBegin();

        try {
            /* 1. Buang draft milik user (DRAFT / REVISI).
                  Header final + jurnal tidak pernah dihapus saat revisi dibuka,
                  jadi dokumen otomatis tampil kembali dengan status semula. */
            if ($drafts !== array()) {
                $db->table('sc_tmp.umt')->where('trim(inputby)', $nama)->delete();
            }

            /* 2. Rapikan header yang tertinggal berstatus E (revisi lama) */
            foreach ($leftovers as $row) {
                $docno = trim((string) $row['docno']);

                if ($docno === '') {
                    continue;
                }

                $headerLog = $this->financeLogFilterHeaderRow($row);
                $adaJurnal = $db->table('sc_trx.transaction_dt')
                    ->where('trim(docno)', $docno)
                    ->where('doctype', 'UMT')
                    ->countAllResults();

                if ($adaJurnal > 0) {
                    /* Jurnal masih ada -> kembalikan ke status final */
                    $db->table('sc_trx.umt')
                        ->where('trim(docno)', $docno)
                        ->update(array(
                            'status'     => 'F',
                            'docnotmp'   => '',
                            'updateby'   => $nama,
                            'updatedate' => date('Y-m-d H:i:s'),
                        ));

                    $headerLog['status_lama'] = 'E';
                    $headerLog['status_baru'] = 'F';
                    $headerLog['mode']        = 'BATAL REVISI UANG MUKA TITIPAN';
                } else {
                    /* Jurnal sudah tidak ada -> header sisa hasil unpost, hapus */
                    $db->table('sc_trx.umt')
                        ->where('trim(docno)', $docno)
                        ->delete();

                    $headerLog['status_lama'] = 'E';
                    $headerLog['status_baru'] = 'DIHAPUS';
                    $headerLog['mode']        = 'HAPUS HEADER SISA UANG MUKA TITIPAN';
                }

                $logEvents[] = array(
                    'docno' => $docno,
                    'data'  => array_merge(
                        $headerLog,
                        array('status' => ($headerLog['status_baru'] ?? '') === 'F' ? 'F' : 'DELETED')
                    ),
                );
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal membersihkan data Uang Muka Titipan.');
            }

            $db->transCommit();

            /* LOG AKTIVITAS : CLEAR ENTRY UANG MUKA TITIPAN (I.K.B.1) */
            foreach ($logEvents as $event) {
                $eventDocno = trim((string) ($event['docno'] ?? ''));

                if ($eventDocno === '') {
                    continue;
                }

                $eventData = is_array($event['data'] ?? null) ? $event['data'] : array();
                $eventData['docno'] = $eventDocno;

                $action = (($eventData['status_baru'] ?? '') === 'F') ? 'C' : 'D';

                $this->financeLogWrite($eventDocno, $action, 'I.K.B.1', $eventData);
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'clearEntryUMT: ' . $e->getMessage());
            $this->session->setFlashdata('umt_error', 'Gagal membersihkan data Uang Muka Titipan.');
        }

        return redirect()->to(base_url('ka/finance/umt'));
    }

    function addUMT()
    {
        /* Penambahan Squence */
        $data['title']="Input Uang Muka Titipan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.K.B.1'; $versirelease='I.K.B.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.K.B.1'";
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
        $data['mst'] = $this->m_finance->q_umt_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_finance->q_umt_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);

        /* Pesan kegagalan Final Entry (mis. validasi / trigger jurnal) */
        $flashError = $this->session->getFlashdata('umt_error');
        if (!empty($flashError)) {
            $data['message'] .= "<div class='alert alert-danger'>" . esc($flashError) . "</div>";
        }

        return $this->template->render('finance/finance/v_add_umt',$data);
    }


    public function getBranchInfoUMT()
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

        $logindate = $this->session->get('logindate'); // dd-mm-yyyy
        $infix = date('ym', strtotime($logindate));

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix
        ]);
    }

    public function getNextSuffixUMT()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.umt')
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

    public function initUMTHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = strtoupper($this->request->getPost('docno'));
        $docdate    = $this->request->getPost('docdate');
        $cabang     = $this->request->getPost('cabang');
        $pemohon    = strtoupper($this->request->getPost('pemohon'));
        // $estpakai   = $this->request->getPost('estpakai');
        // $keterangan = strtoupper($this->request->getPost('keterangan'));

        if (!$docno || !$docdate || !$cabang) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Header belum lengkap'
            ]);
        }

        $builder = $this->db->table('sc_tmp.umt');
        $exists = $builder->where('docno', $docno)->countAllResults();

        // HEADER SUDAH ADA → TIDAK PERLU RELOAD
        if ($exists > 0) {
            return $this->response->setJSON([
                'success' => true,
                'reload'  => false
            ]);
        }

        // HEADER BARU → INSERT
        $builder->insert([
            'docno'      => $docno,
            'docdate'    => $docdate,
            'cabang'     => $cabang,
            'pemohon'    => $pemohon,
            // 'estpakai'   => $estpakai,
            'status'     => 'E',
            // 'keterangan' => $keterangan,
            'inputby'    => $nama,
            'inputdate'  => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON([
            'success' => true,
            'reload'  => true   // ⬅ PENTING
        ]);
    }



    public function saveUMTDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = strtoupper(trim($this->request->getPost('docno')));
        $docnopo = strtoupper(trim($this->request->getPost('docnopo')));
        $idurut = $this->request->getPost('idurut'); // HAPUS strtoupper, biarkan apa adanya

        // Tambahkan mode untuk membedakan add/edit dengan lebih jelas
        // $mode = $this->request->getPost('mode'); // 'add' atau 'edit'

        if (!$docno || !$docnopo) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno atau Docno PP tidak boleh kosong'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.umt');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;
        // Untuk pengambilan data dari POST

        if ($exists == 0) {
            $isinclusive = strtoupper(trim(
                $this->request->getPost('isinclusive')
                ?? $dataprocess->isinclusive
                ?? 'NO'
            ));

            $isinclusive = ($isinclusive === 'YES') ? 'YES' : 'NO';

            $builderHeader->insert([
                'docno'     => $docno,
                'cabang'     => $this->request->getPost('cabang'),
                'docdate'   => date('Y-m-d', strtotime(trim($this->request->getPost('docdate')))),
                // 'senddate'   => date('Y-m-d', strtotime(trim($this->request->getPost('senddate')))),
                'jthtempo'     => $this->request->getPost('jthtempo'),
                'isinclusive'     => $isinclusive,

                'kdsupplier'    => strtoupper($this->request->getPost('kdsupplier')),
                'alamatsupplier'    => strtoupper($this->request->getPost('alamatsupplier')),
                // 'alamatkirim'    => strtoupper($this->request->getPost('alamatkirim')),
                'idtax'    => strtoupper($this->request->getPost('idtax')),
                'biayavol'    => ($this->request->getPost('biayavol')),
                'biayavol2'    => ($this->request->getPost('biayavol2')),
                'nosj'    => strtoupper($this->request->getPost('nosj')),
                'nofaktur'    => strtoupper($this->request->getPost('nofaktur')),
                'currcode'    => strtoupper($this->request->getPost('currcode')),
                'kurs'    => ($this->request->getPost('kurs')),
                'keterangan'    => strtoupper($this->request->getPost('keterangan')),
                'status'    => 'E',
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.umt_dtl');
        $insertCount = 0;
        $message = '';

        // CEK MODE: ADD atau EDIT
        if (!empty($idurut)) {
            $uniqueid = $this->request->getPost('uniqueid'); // HAPUS strtoupper, biarkan apa adanya
            // =====================================================
            // MODE EDIT - UPDATE DATA
            // =====================================================
            $qty         = $this->request->getPost('qty');
            $qtybonus    = $this->request->getPost('qtybonus') ?: 0;
            $harga       = $this->request->getPost('harga') ?: 0;
            $multidisc   = $this->request->getPost('multidisc') ?: 0;
            $volitem   = $this->request->getPost('volitem') ?: 0;
            $biaya   = $this->request->getPost('biaya') ?: 0;
            $biaya2   = $this->request->getPost('biaya2') ?: 0;
            $nilai       = $this->request->getPost('nilai') ?: 0;
            $descriptionpo = strtoupper($this->request->getPost('descriptionpo'));
            $idprincipal = strtoupper($this->request->getPost('idprincipal'));
            $idgudang = strtoupper($this->request->getPost('idgudang'));
            $idspec = strtoupper($this->request->getPost('idspec'));

            $builderDetail->where('uniqueid', $uniqueid)->update([
                'qty'          => $qty,
                'qtybonus'     => $qtybonus,
                'harga'        => $harga,
                'multidisc'    => $multidisc,
                'nilai'        => $nilai,
                'volitem'      => $volitem,

                'biaya'      => $biaya,
                'biaya2'      => $biaya2,
                'idprincipal'      => $idprincipal,
                'idgudang'      => $idgudang,
                'idspec'      => $idspec,

                'descriptionpo' => $descriptionpo,
                'updateby'     => $nama,
                'updatedate'   => date('Y-m-d H:i:s')
            ]);





            $message = 'Data berhasil diupdate';

        } else {
            // =====================================================
            // MODE ADD - INSERT DATA DARI PP
            // =====================================================
            $poDetails = $db->query("
                SELECT 
                    docno,
                    idbarang,
                    uniqueid,
                    nmbarang,
                    unit,
                    qty,
                    qtybonus,
                    multidisc,
                    harga,
                    nilai,
                    descriptionpo,
                    descriptionpp
                FROM sc_trx.po_dtl
                WHERE TRIM(docno) = ?
            ", [$docnopo])->getResult();

            if (empty($poDetails)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data PO tidak ditemukan'
                ]);
            }

            foreach ($poDetails as $row) {
                // CEK APAKAH ITEM SUDAH ADA DI TMP
                // $duplicate = $builderDetail
                //     ->where('docno', $docno)
                //     ->where('docnopp', $docnopp)
                //     ->where('idbarang', $row->idbarang)
                //     ->where('inputby', $nama)
                //     ->countAllResults();

                $duplicate = $builderDetail
                    ->where('docno', $docno)
                    ->where('uniqueid', $row->uniqueid)
                    ->countAllResults();

                if ($duplicate == 0) {
                    $builderDetail->insert([
                        'docno'         => $docno,
                        'docnopo'       => $docnopo,
                        'idbarang'      => $row->idbarang,
                        'uniqueid'      => $row->uniqueid,
                        'nmbarang'      => $row->nmbarang,
                        'unit'          => $row->unit,
                        'qty'           => $row->qty,
                        'qtybonus'      => 0, // Default 0 untuk new insert
                        'harga'         => $row->harga, // Default 0 untuk new insert
                        'multidisc'     => 0, // Default 0 untuk new insert
                        'volitem'     => 0, // Default 0 untuk new insert
                        'biaya'     => 0, // Default 0 untuk new insert
                        'biaya2'     => 0, // Default 0 untuk new insert
                        'nilai'         => $row->nilai, // Default 0 untuk new insert
                        'descriptionpp' => $row->descriptionpp,
                        'descriptionpo' => $row->descriptionpo,
                        'inputby'       => $nama,
                        'inputdate'     => date('Y-m-d H:i:s')
                    ]);

                    $insertCount++;
                }
            }

            $message = $insertCount > 0
                ? "$insertCount item berhasil ditambahkan"
                : "Semua item sudah ada sebelumnya";
        }

        $umtHeader = $builderHeader->select('idtax')->where('docno', $docno)->get()->getRowArray();
        $idtax = $umtHeader['idtax'] ?? '';

        // Hitung total DPP (sum nilai dari po_dtl)
        $builderTotalDpp = $db->table('sc_tmp.umt_dtl');
        $totalDpp = $builderTotalDpp->select('COALESCE(SUM(nilai), 0) as total_dpp')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $dpp = $totalDpp['total_dpp'] ?? 0;

        // Hitung jumlah pajak berdasarkan idtax
        $jumlahPajak = 0;

        if (!empty($idtax) && trim($idtax) !== 'NON'  && $dpp > 0) {
            // Ambil detail tax dari sc_mst.tax_dtl
            $builderTaxDtl = $db->table('sc_mst.tax_dtl');
            $taxDetails = $builderTaxDtl->select('percentation')
                ->where('idtax', $idtax)
                ->get()
                ->getResultArray();

            foreach ($taxDetails as $tax) {
                $persentase = $tax['percentation'] ?? 0;
                $jumlahPajak += $dpp * ($persentase / 100);
            }
        }

        // Hitung total (DPP + Jumlah Pajak)
        $total = $dpp + $jumlahPajak;

        // Update header UMT
        $builderHeader->where('docno', $docno)->update([
            'dpp' => number_format($dpp, 2, '.', ''),
            'jumlahpajak' => number_format($jumlahPajak, 2, '.', ''),
            'total' => number_format($total, 2, '.', ''),
            'updateby' => $nama,
            'updatedate' => date('Y-m-d H:i:s')
        ]);

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'message' => $message
        ]);
    }


    public function updateStatusUMT()
    {
        $docno = $this->request->getPost('docno');
        $status = $this->request->getPost('status');
        if (!$docno || !$status) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter tidak lengkap'
            ]);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('sc_trx.umt');
        $builder->where('docno', $docno);
        /*tambahan sultan*/
        $info = array('status' => $status);
        $update = $builder->update($info);

        if ($update) {
            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }



    /**
     * Buat draft revisi (sc_tmp.umt) dari header final (sc_trx.umt).
     *
     * Header final dan jurnal lamanya TIDAK diubah/dihapus di sini, sehingga
     * pembatalan revisi (Clear Entry) cukup membuang draft dan dokumen
     * otomatis kembali ke status semula tanpa kehilangan data.
     * Trigger sc_tmp.tr_umt_finalize() tetap dipakai saat Final Entry
     * (FLOW 2) untuk mengganti header + jurnal.
     */
    private function createUMTRevisionDraft($header, $docno, $nama)
    {
        $tipe = trim((string) $header['tipe_um']);

        $draft = array(
            'idurut'      => $header['idurut'],
            'docno'       => $docno,
            'docdate'     => trim((string) $header['docdate']),
            'tipe_um'     => ($tipe !== '') ? $tipe : 'P',
            'cabang'      => $header['cabang'],
            'pemohon'     => $header['pemohon'],
            'kdsupplier'  => $header['kdsupplier'],
            'nmsupplier'  => $header['nmsupplier'],
            'kdcustomer'  => $header['kdcustomer'],
            'nmcustomer'  => $header['nmcustomer'],
            'prkkas'      => $header['prkkas'],
            'prkum'       => $header['prkum'],
            'idtax'       => $header['idtax'],
            'isinclusive' => $header['isinclusive'],
            'currcode'    => $header['currcode'],
            'kurs'        => $header['kurs'],
            'dpp'         => $header['dpp'],
            'jumlahpajak' => $header['jumlahpajak'],
            'total'       => $header['total'],
            'jthtempo'    => $header['jthtempo'],
            'keterangan'  => $header['keterangan'],
            'status'      => 'E',
            'inputby'     => $nama,
            'inputdate'   => $header['inputdate'],
            'updateby'    => $nama,
            'updatedate'  => date('Y-m-d H:i:s'),
            'docnotmp'    => $docno,
        );

        $this->db->transBegin();

        try {
            $this->db->table('sc_tmp.umt')->insert($draft);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan draft revisi Uang Muka Titipan.');
            }

            $this->db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'createUMTRevisionDraft(' . $docno . '): ' . $e->getMessage());
            return false;
        }
    }


    function updateUMT()
    {
        $nama = trim($this->session->get('nama'));
        $hex  = (string) $this->request->getGet('id');
        $docno = (ctype_xdigit($hex) && strlen($hex) % 2 === 0) ? trim((string) hex2bin($hex)) : '';

        if ($docno === '') {
            return redirect()->to(base_url('ka/finance/umt'));
        }

        $db = $this->db;

        $header = $db->table('sc_trx.umt')
            ->where('trim(docno)', $docno)
            ->where('trim(inputby)', $nama)
            ->get()->getRowArray();

        if (!$header) {
            return redirect()->to(base_url('ka/finance/umt'));
        }

        $status = trim((string) $header['status']);

        if (!in_array($status, array('F', 'P', 'E'), true)) {
            return redirect()->to(base_url('ka/finance/umt'));
        }

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM REVISI) */
        $logHeader = $this->financeLogFilterHeaderRow($header);

        $draft = $db->table('sc_tmp.umt')
            ->where('trim(docno)', $docno)
            ->get()->getRowArray();

        /* addUMT() hanya membaca satu draft per user -> pastikan tidak ada
           draft lain yang masih menggantung supaya data tidak tertukar. */
        $draftLain = $db->table('sc_tmp.umt')
            ->select('docno')
            ->where('trim(inputby)', $nama)
            ->get()->getResultArray();

        foreach ($draftLain as $row) {
            if (trim((string) $row['docno']) !== $docno) {
                $this->session->setFlashdata('umt_error', 'Masih ada entry Uang Muka Titipan lain yang belum selesai. Silakan Final Entry atau Clear Entry terlebih dahulu.');
                return redirect()->to(base_url('ka/finance/umt'));
            }
        }

        if ($draft) {
            /* Draft sudah ada: lanjutkan draft yang tersimpan, jangan ditimpa */
            if (trim((string) $draft['inputby']) !== $nama) {
                $this->session->setFlashdata('umt_error', "Dokumen $docno sedang direvisi oleh user lain.");
                return redirect()->to(base_url('ka/finance/umt'));
            }
        } else if (!$this->createUMTRevisionDraft($header, $docno, $nama)) {
            $this->session->setFlashdata('umt_error', "Gagal membuka revisi dokumen $docno.");
            return redirect()->to(base_url('ka/finance/umt'));
        }

        /* LOG AKTIVITAS : BUKA UANG MUKA TITIPAN UNTUK EDIT (I.K.B.1) */
        $logData = $logHeader;
        $logData['docno']       = $docno;
        $logData['status']      = 'E';
        $logData['status_lama'] = $status;
        $logData['status_baru'] = 'E';
        $logData['mode']        = 'EDIT ULANG UANG MUKA TITIPAN';

        $this->financeLogWrite($docno, 'E', 'I.K.B.1', $logData);

        return redirect()->to(base_url('ka/finance/addUMT'));
    }

    function showing_umttrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_finance->q_umt_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_umttemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_finance->q_umt_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_umt_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_finance->q_umt_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }


    function finalEntryUMT() {
        $nama = trim($this->session->get('nama'));
        $docno = trim($this->request->getPost('docno'));

        // Hapus data error sebelumnya
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.K.B.1');
        $builder_trxerror->delete();

        if ($docno === '') {
            // Insert error jika docno kosong
            $infotrxerror = [
                'userid' => $nama,
                'errorcode' => 3,
                'modul' => 'I.K.B.1',
            ];
            $builder_trxerror->insert($infotrxerror);
            return redirect()->to(base_url('/ka/finance/addUMT'));
        }

        // ============================ AMBIL INPUT ============================
        $cabang     = strtoupper(trim((string) $this->request->getPost('cabang')));
        $docdate    = trim((string) $this->request->getPost('docdate'));
        $pemohon    = strtoupper(trim((string) $this->request->getPost('pemohon')));
        $keterangan = strtoupper(trim((string) $this->request->getPost('keterangan')));

        // Tipe uang muka: 'P' = Pembelian (Supplier / uang muka keluar),
        // selain 'P' = Penjualan (Customer / uang muka masuk).
        $tipe_um = strtoupper(substr(trim((string) $this->request->getPost('tipe_um')), 0, 1));
        if ($tipe_um !== 'P') { $tipe_um = 'J'; }

        // Perkiraan: prkum = akun uang muka (idcoa), prkkas = counter (kas/bank)
        $prkum = strtoupper(trim((string) $this->request->getPost('prkum')));
        if ($prkum === '') {
            // kompatibilitas nama field lama
            $prkum = strtoupper(trim((string) $this->request->getPost('prkarap')));
        }
        $prkkas = strtoupper(trim((string) $this->request->getPost('prkkas')));

        // Supplier hanya untuk pembelian, customer hanya untuk penjualan
        $kdsupplier = $nmsupplier = $kdcustomer = $nmcustomer = '';
        if ($tipe_um === 'P') {
            $kdsupplier = strtoupper(trim((string) $this->request->getPost('kdsupplier')));
            $nmsupplier = strtoupper(trim((string) $this->request->getPost('nmsupplier')));
        } else {
            $kdcustomer = strtoupper(trim((string) $this->request->getPost('kdcustomer')));
            $nmcustomer = strtoupper(trim((string) $this->request->getPost('nmcustomer')));
        }

        $currcode    = strtoupper(trim((string) $this->request->getPost('currcode')));
        $idtax       = strtoupper(trim((string) $this->request->getPost('idtax')));
        $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';

        // Bersihkan format angka
        $jthtempo_clean    = (float) $this->cleanNumber($this->request->getPost('jthtempo'));
        $kurs_clean        = (float) $this->cleanNumber($this->request->getPost('kurs'));
        $dpp_clean         = (float) $this->cleanNumber($this->request->getPost('dpp'));
        $jumlahpajak_clean = (float) $this->cleanNumber($this->request->getPost('jumlahpajak'));
        $total_clean       = (float) $this->cleanNumber($this->request->getPost('total'));

        // Tanggal dokumen disimpan sebagai karakter 'YYYY-MM-DD' (trigger memakai ::DATE)
        $docdateph = '';
        $ts = ($docdate !== '') ? strtotime(str_replace('-', '/', $docdate)) : false;
        if ($ts !== false) {
            $docdateph = date('Y-m-d', $ts);
        }

        /* =========================================================
           LENGKAPI HEADER DARI DRAFT
           Saat revisi, sebagian field header bisa tidak terkirim
           (mis. cabang dikunci di UI). Ambil ulang dari draft
           sc_tmp.umt / sc_trx.umt agar header tetap lengkap.
           ========================================================= */
        if ($cabang === '' || $docdateph === '') {
            $draft = $this->db->table('sc_tmp.umt')
                ->where('docno', $docno)
                ->orderBy('inputdate', 'DESC')
                ->get()
                ->getRowArray();

            if (!$draft) {
                $draft = $this->db->table('sc_trx.umt')
                    ->where('docno', $docno)
                    ->get()
                    ->getRowArray();
            }

            if ($draft) {
                if ($cabang === '' && trim((string) ($draft['cabang'] ?? '')) !== '') {
                    $cabang = strtoupper(trim((string) $draft['cabang']));
                }
                if ($docdateph === '' && trim((string) ($draft['docdate'] ?? '')) !== '') {
                    $tsDraft = strtotime(str_replace('-', '/', trim((string) $draft['docdate'])));
                    if ($tsDraft !== false) {
                        $docdateph = date('Y-m-d', $tsDraft);
                    }
                }
            }
        }

        // ============================ VALIDASI ============================
        $errors = [];
        if ($cabang === '') {
            $errors[] = 'Cabang / Job belum dipilih.';
        }
        if ($docdateph === '') {
            $errors[] = 'Tanggal dokumen tidak valid.';
        }
        if ($prkum === '') {
            $errors[] = 'Perkiraan Uang Muka belum dipilih.';
        }
        if ($prkkas === '') {
            $errors[] = 'Perkiraan Kas/Bank belum dipilih.';
        }
        if ($tipe_um === 'P' && $kdsupplier === '') {
            $errors[] = 'Tipe PEMBELIAN wajib memilih Supplier.';
        }
        if ($tipe_um !== 'P' && $kdcustomer === '') {
            $errors[] = 'Tipe PENJUALAN wajib memilih Customer.';
        }

        if (!empty($errors)) {
            $this->session->setFlashdata('umt_error', implode(' ', $errors));
            return redirect()->to(base_url('/ka/finance/addUMT'));
        }

        // ============================ SIMPAN ============================
        $header = [
            'cabang'      => $cabang,
            'docdate'     => $docdateph,
            'tipe_um'     => $tipe_um,
            'pemohon'     => $pemohon,
            'kdsupplier'  => $kdsupplier,
            'nmsupplier'  => $nmsupplier,
            'kdcustomer'  => $kdcustomer,
            'nmcustomer'  => $nmcustomer,
            'prkum'       => $prkum,
            'prkkas'      => $prkkas,
            'idtax'       => $idtax,
            'isinclusive' => $isinclusive,
            'currcode'    => $currcode,
            'kurs'        => $kurs_clean,
            'dpp'         => $dpp_clean,
            'jumlahpajak' => $jumlahpajak_clean,
            'total'       => $total_clean,
            'jthtempo'    => $jthtempo_clean,
            'keterangan'  => $keterangan,
        ];

        $this->db->transBegin();

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM STATUS F) */
        $logIsUpdate = $this->financeLogExists('sc_trx.umt', $docno);
        $logData     = $header;
        $logData['docno']  = $docno;
        $logData['status'] = 'F';
        $logData['mode']   = 'FINALISASI UANG MUKA TITIPAN';

        try {
            $existingData = $this->db->table('sc_tmp.umt')
                ->where('inputby', $nama)
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            if ($existingData) {
                // Draft sudah ada -> perbaharui header (status dijaga 'E')
                $this->db->table('sc_tmp.umt')
                    ->where('inputby', $nama)
                    ->where('docno', $docno)
                    ->update(array_merge($header, [
                        'status'     => 'E',
                        'updateby'   => $nama,
                        'updatedate' => date('Y-m-d H:i:s'),
                    ]));
            } else {
                // Draft baru
                $this->db->table('sc_tmp.umt')->insert(array_merge($header, [
                    'docno'     => $docno,
                    'status'    => 'E',
                    'inputby'   => $nama,
                    'inputdate' => date('Y-m-d H:i:s'),
                ]));
            }

            // Status E -> F : trigger sc_tmp.tr_umt_finalize() memindahkan data ke
            // sc_trx.umt dan posting jurnal UMTITP ke sc_trx.transaction_dt.
            $this->db->table('sc_tmp.umt')
                ->where('inputby', $nama)
                ->where('docno', $docno)
                ->update(['status' => 'F']);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal disimpan.');
            }

            $this->db->transCommit();

            /* LOG AKTIVITAS : FINALISASI UANG MUKA TITIPAN (I.K.B.1) */
            $this->financeLogWrite($docno, $logIsUpdate ? 'U' : 'I', 'I.K.B.1', $logData);

            return redirect()->to(base_url('/ka/finance/umt'));

        } catch (\Throwable $e) {
            $this->db->transRollback();

            $this->db->table('sc_mst.trxerror')->insert([
                'userid'    => $nama,
                'errorcode' => 3,
                'modul'     => 'I.K.B.1',
            ]);

            $this->session->setFlashdata('umt_error', 'Final Entry gagal: ' . $e->getMessage());

            return redirect()->to(base_url('/ka/finance/addUMT'));
        }
    }


    private function cleanNumber($value) {
        if (empty($value)) return 0;
        return str_replace(',', '', $value);
    }

    function show_umt(){
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.umt');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM CETAK) */
        $logHeader = $this->financeLogHeader('sc_trx.umt', $docno);

        $printed = $builder
            ->where('docno', $docno)
            ->update([
                'status'=> 'P',
                'printby' => $nama,
                'printdate' => date('Y-m-d H:i:s')
            ]);

        /* LOG AKTIVITAS : CETAK UANG MUKA TITIPAN (I.K.B.1) */
        if ($printed && is_string($docno) && trim($docno) !== '') {
            $logData = $logHeader;
            $logData['docno']       = $docno;
            $logData['status']      = 'P';
            $logData['status_lama'] = $logHeader['status'] ?? '';
            $logData['status_baru'] = 'P';
            $logData['printby']     = $nama;
            $logData['printdate']   = date('Y-m-d H:i:s');
            $logData['mode']        = 'CETAK UANG MUKA TITIPAN';

            $this->financeLogWrite($docno, 'P', 'I.K.B.1', $logData);
        }


        $enc_docno = $this->fiky_encryption->sealed($docno);

        //$enc_docdate= $this->fiky_encryption->sealed($docdate);
        // $enc_idlocation = $this->fiky_encryption->sealed($idlocation);
        // $enc_idgroup = $this->fiky_encryption->sealed($idgroup);
        // $enc_formheader = $this->fiky_encryption->sealed($formheader);

        $title = " Report Void Permintaan Pembelian";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("ka/finance/api_umt/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_umt.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama);
    }

    function api_umt(){
        $nama = trim($this->session->get('nama'));

        $dtlbranch = $this->m_global->q_master_branch()->getRowArray();
        $branch = strtoupper(trim($dtlbranch['branch']));
        $docno=trim($this->fiky_encryption->unseal($this->request->getGet('enc_docno')));
        //$docdate=trim($this->fiky_encryption->unseal($this->request->getGet('enc_docdate')));
        // $idlocation=trim($this->fiky_encryption->unseal($this->request->getGet('enc_idlocation')));
        // $idgroup=trim($this->fiky_encryption->unseal($this->request->getGet('enc_idgroup')));
        //$docno=trim($this->request->getGet('enc_docno'));

        // $ddate = explode(' - ',$docdate);
        // $tgl1 = date('Y-m-d',strtotime($ddate[0]));
        // $tgl2 = date('Y-m-d',strtotime($ddate[1]));

        if (empty($docno) or $docno==='') {
            $param_brg = "";
        } else {
            $param_brg = " and docno='$docno'";
        }

        // //idgroup
        // if (!empty($idgroup)) {
        //     $param_group=" and idgroup='$idgroup'";
        // } else {  $param_group=""; }


        $databranch = $this->m_global->q_master_branch();
        $param=" and docno='$docno'";
        $datamst = $this->m_finance->q_umt_master($param);
        $datadtl = $this->m_finance->q_umt_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {

            $tujuan = isset($detail->tujuan) ? trim($detail->tujuan) : '';

            // Tambahkan properti baru isPindah
            $detail->isPindah = false; // Default value
            if ($tujuan === 'pindah') {
                $detail->isPindah = true;
            }

            // Tambahkan properti baru isPembuangan
            $detail->isPembuangan = false; // Default value
            if ($tujuan === 'pembuangan') {
                $detail->isPembuangan = true;
            }

            // Tambahkan properti baru isPinjam
            $detail->isPinjam = false; // Default value
            if ($tujuan === 'pinjam') {
                $detail->isPinjam = true;
            }

            $isreturn = isset($detail->isreturn) ? trim($detail->isreturn) : '';
            // Tambahkan properti baru iskembali
            $detail->iskembali = false; // Default value
            if ($isreturn === 'kembali') {
                $detail->iskembali = true;
            }

            $detail->istidakkembali = false; // Default value
            if ($isreturn === 'tidak_kembali') {
                $detail->istidakkembali = true;
            }

            $jenisbarang = isset($detail->jenisbarang) ? trim($detail->jenisbarang) : '';
            // Tambahkan properti baru isAset
            $detail->isAset = false; // Default value
            if ($jenisbarang === 'aset') {
                $detail->isAset = true;
            }

            // Tambahkan properti baru isPersediaan
            $detail->isPersediaan = false; // Default value
            if ($jenisbarang === 'persediaan') {
                $detail->isPersediaan = true;
            }

            // Tambahkan properti baru isLainlain
            $detail->isLainlain = false; // Default value
            if ($jenisbarang === 'lainlain') {
                $detail->isLainlain = true;
            }
        }

        header("Content-Type: text/json");
        return json_encode(
            array(

                'info' => array([
                    //'date1' => date('d-m-Y',strtotime($tgl1)),
                    //'date2' => date('d-m-Y',strtotime($tgl2)),
                    'date1' => date('d-m-Y'),
                    'date2' => date('d-m-Y'),
                    'datenow' => date('d-m-Y'),
                    'userid' => $nama,
                    'param' => $param,

                ]
                ),
                'branch' => $databranch->getResult(),
                'master' => $datamst->getResult(),
                'detail' => $datadtl->getResult(),
            ), JSON_PRETTY_PRINT);
    }


    // ============== PENERIMAAN KAS BANK ====================================

    public function penerimaankb()
    {
        $data['title']="Penerimaan Kas/Bank";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.K.B.2'; $versirelease='I.K.B.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.K.B.2'";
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
        /* Flash message hasil aksi (mis. hapus transaksi Penerimaan Kas/Bank). */
        $flashSuccess = $this->session->getFlashdata('success');
        $flashError = $this->session->getFlashdata('error');

        if (!empty($flashSuccess)) {
            $data['message'] .= "<div class='alert alert-success'>" . esc($flashSuccess) . "</div>";
        }

        if (!empty($flashError)) {
            $data['message'] .= "<div class='alert alert-danger'>" . esc($flashError) . "</div>";
        }


        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_finance->q_penerimaankb_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('ka/finance/clearEntryPenerimaanKB');
            $urlnext = base_url('ka/finance/addPenerimaanKB');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.K.B.2';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('finance/finance/v_list_penerimaankb',$data);
    }

    function detailPenerimaanKB()
    {
        /* Penambahan Squence */
        $data['title']="Detail Penerimaan Kas/Bank";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('ka/finance/penerimaankb'));
        }
        $kodemenu='I.K.B.2'; $versirelease='I.K.B.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.K.B.2'";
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
        $dtldata = $this->m_finance->q_penerimaankb_master($param)->getRowArray();
        $data['dtldata'] = $dtldata;

        $deleteState = $this->penerimaanKBDeleteState(is_array($dtldata) ? $dtldata : [], $nama);
        $data['isPemohon'] = $deleteState['isPemohon'];
        $data['canDelete'] = $deleteState['canDelete'];
        $data['deleteBlockedReason'] = $deleteState['blockedReason'];

        return $this->template->render('finance/finance/v_detail_penerimaankb',$data);
    }
    /**
     * Status boleh-tidaknya hapus transaksi Penerimaan Kas/Bank.
     * Syarat: user login adalah pemohon/penginput dan periode dokumen belum TUTUP.
     *
     * @return array{isPemohon:bool, canDelete:bool, periode:string, blockedReason:string}
     */
    private function penerimaanKBDeleteState(array $header, string $nama): array
    {
        if (empty($header)) {
            return [
                'isPemohon'     => false,
                'canDelete'     => false,
                'periode'       => '',
                'blockedReason' => 'Data transaksi tidak ditemukan.',
            ];
        }

        /* Identitas user login: username (nama), NIK, dan user */
        $identitas = [];
        foreach ([
            $nama,
            (string) $this->session->get('nik'),
            (string) $this->session->get('user'),
        ] as $id) {
            $id = strtoupper(trim($id));
            if ($id !== '') {
                $identitas[$id] = true;
            }
        }

        $pemohon = strtoupper(trim((string) ($header['pemohon'] ?? '')));
        $inputby = strtoupper(trim((string) ($header['inputby'] ?? '')));

        $state = [
            'isPemohon'     => false,
            'canDelete'     => false,
            'periode'       => '',
            'blockedReason' => '',
        ];

        $cocokPemohon = ($pemohon !== '' && isset($identitas[$pemohon]))
            || ($inputby !== '' && isset($identitas[$inputby]));

        if (empty($identitas) || !$cocokPemohon) {
            $state['blockedReason'] = 'Hanya user pemohon/penginput transaksi ini yang dapat menghapus.';
            return $state;
        }

        $state['isPemohon'] = true;

        $role = trim((string) $this->session->get('roleid'));
        $akses = $this->m_role->detail_user_akses($role, 'I.K.B.2')->getRowArray();

        if (!isset($akses['a_delete']) || trim((string) $akses['a_delete']) !== 't') {
            $state['blockedReason'] = 'Role Anda tidak memiliki hak hapus (a_delete) untuk menu I.K.B.2.';
            return $state;
        }

        $docdate = trim((string) ($header['docdate'] ?? ''));
        $tsDoc = $docdate !== '' ? strtotime(str_replace('/', '-', $docdate)) : false;

        if ($tsDoc === false) {
            $state['blockedReason'] = 'Tanggal dokumen tidak valid sehingga periode tidak dapat diperiksa.';
            return $state;
        }

        $state['periode'] = date('ym', $tsDoc);
        $dtlPeriode = $this->m_purchase->q_cek_periode($state['periode'])->getRowArray();

        if ($dtlPeriode && strtoupper(trim((string) ($dtlPeriode['flagproses'] ?? ''))) === 'TUTUP') {
            $state['blockedReason'] = 'Periode ' . $state['periode'] . ' sudah TUTUP. Transaksi tidak dapat dihapus.';
            return $state;
        }

        $state['canDelete'] = true;

        return $state;
    }

    /**
     * Hapus transaksi Penerimaan Kas/Bank (header + detail + jejak jurnal).
     * Hanya pemohon/penginput dengan hak a_delete dan periode belum TUTUP.
     */
    public function hapusPenerimaanKB()
    {
        $nama = trim((string) $this->session->get('nama'));
        $redirectList = base_url('ka/finance/penerimaankb');

        if ($nama === '') {
            return redirect()->to(base_url('login'));
        }

        $raw = trim((string) ($this->request->getPost('docno') ?? ''));

        if ($raw === '') {
            $raw = trim((string) ($this->request->getPost('id') ?? ''));
        }

        $raw = trim(urldecode($raw), " \t\n\r\0\x0B\"'");
        $docno = $raw;

        if ($raw !== '' && strpos($raw, '/') === false && ctype_xdigit($raw) && (strlen($raw) % 2 === 0)) {
            $decoded = @hex2bin($raw);

            if ($decoded !== false && trim($decoded) !== '') {
                $docno = trim($decoded);
            }
        }

        if ($docno === '') {
            return redirect()->to($redirectList)
                ->with('error', 'Nomor dokumen yang akan dihapus tidak valid.');
        }

        $db = $this->db;
        $logData = null;
        $db->transBegin();

        try {
            $header = $db->query(
                'SELECT * FROM sc_trx.penerimaankb WHERE BTRIM(docno) = BTRIM(?) ORDER BY idurut DESC FOR UPDATE',
                [$docno]
            )->getRowArray();

            if (!$header) {
                throw new \RuntimeException('Transaksi Penerimaan Kas/Bank ' . $docno . ' tidak ditemukan.');
            }

            $deleteState = $this->penerimaanKBDeleteState($header, $nama);

            if (!$deleteState['isPemohon'] || $deleteState['blockedReason'] !== '') {
                throw new \RuntimeException($deleteState['blockedReason']);
            }

            $jmlDtl = (int) ($db->query(
                'SELECT COUNT(*) AS n FROM sc_trx.penerimaankb_dtl WHERE BTRIM(docno) = BTRIM(?)',
                [$docno]
            )->getRowArray()['n'] ?? 0);

            if ($jmlDtl === 0) {
                throw new \RuntimeException('Detail transaksi kosong, tidak ada yang bisa dihapus.');
            }

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS PERMANEN) */
            $logItems = $this->financeLogItems('sc_trx.penerimaankb_dtl', $docno);
            $logData  = array_merge(
                $this->financeLogFilterHeaderRow($header),
                $this->financeLogTotals($logItems)
            );

            $logData['docno']       = $docno;
            $logData['jumlah_item'] = count($logItems);
            $logData['items']       = $logItems;
            $logData['mode']        = 'HAPUS TRANSAKSI PENERIMAAN KAS/BANK';

            // Detail dihapus lebih dulu: trigger detail menghapus transaction_dt
            // dan membatalkan jurnal (CANCELLED) sebelum header dihapus.
            $db->query('DELETE FROM sc_trx.penerimaankb_dtl WHERE BTRIM(docno) = BTRIM(?)', [$docno]);

            // Sisa jejak transaksi (jika ada baris detail yang sudah tidak lengkap).
            $db->query(
                "DELETE FROM sc_trx.transaction_dt WHERE BTRIM(docno) = BTRIM(?) AND BTRIM(doctype) = 'PENERIMAANKB'",
                [$docno]
            );

            // Bersihkan draft staging bila masih ada.
            $db->query('DELETE FROM sc_tmp.penerimaankb_dtl WHERE BTRIM(docno) = BTRIM(?)', [$docno]);
            $db->query('DELETE FROM sc_tmp.penerimaankb WHERE BTRIM(docno) = BTRIM(?)', [$docno]);

            $db->query('DELETE FROM sc_trx.penerimaankb WHERE BTRIM(docno) = BTRIM(?)', [$docno]);

            if (!$db->transStatus()) {
                throw new \RuntimeException('Gagal menghapus transaksi Penerimaan Kas/Bank.');
            }

            $db->transCommit();

            /* LOG AKTIVITAS : HAPUS TRANSAKSI PENERIMAAN KAS/BANK (I.K.B.2) */
            if ($logData !== null) {
                $this->financeLogWrite($docno, 'D', 'I.K.B.2', $logData);
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'hapusPenerimaanKB [' . $docno . '] : ' . $e->getMessage());

            return redirect()->to($redirectList)
                ->with('error', 'Hapus transaksi gagal: ' . $e->getMessage());
        }

        return redirect()->to($redirectList)
            ->with('success', 'Transaksi Penerimaan Kas/Bank ' . $docno . ' berhasil dihapus.');
    }




    function list_penerimaankb(){
        $list = $this->m_finance->get_t_front_penerimaankb_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.K.B.2';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView = isset($datadtl['dtl_akses']['a_view']) && trim($datadtl['dtl_akses']['a_view']) === 't';
        // $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status = strtoupper(trim($lm->status_desc));
            $docno  = trim($lm->docno);
            $docnoHex = bin2hex($docno);


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            // $approveBtn  = '';
            // $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && $status != "REVISION/EDITING" && $status != "APPROVED") {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('ka/finance/updatePenerimaanKB') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Update This Penerimaan Kas/Bank : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Penerimaan Kas/Bank 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('ka/finance/detailPenerimaanKB') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail Penerimaan Kas/Bank : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail Penerimaan Kas/Bank 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('ka/finance/show_penerimaankb') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Preview Penerimaan Kas/Bank : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Preview Penerimaan Kas/Bank 
                </a>';
            }


            // if (trim($status) !== 'APPROVED' && trim($status) !== 'REVISION/EDITING') {
            //         $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
            //             <i class="fa fa-check-circle"></i> Approve</a>';
            // }

            // if (trim($status) == 'APPROVED') {
            //     $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
            //         <i class="fa fa-times-circle"></i> Disapprove</a>';
            // }


            $menuContent = '';

            if ($status === 'CETAK/PRINT') {

                // hanya detail jika ada akses
                if ($canView) {
                    $menuContent .= $detailBtn;
                    $menuContent .= $printBtn;
                }

            } else {

                // selain status tersebut → tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                // if ($canApprove)   $menuContent .= $approveBtn;
                // if ($canApprove)   $menuContent .= $disapproveBtn;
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
                'd/m/Y',
                strtotime(trim($lm->docdate))
            );
            $status = $lm->status_desc ?? $lm->status;
            $badgeClass = 'badge-secondary'; // Default

            switch (strtoupper($status)) {
                case 'DRAFT':
                    $badgeClass = 'badge-secondary';
                    break;
                case 'REVISION/EDITING':
                    $badgeClass = 'badge-warning';
                    break;
                case 'FINAL USER':
                    $badgeClass = 'badge-info';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-success ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
                    break;
            }

            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';

            $row[] = $lm->kdcustomer;
            $row[] = $lm->nmcustomernew;
            $row[] = $lm->alamatcustomer;
            $row[] = $lm->nmkota;
            $row[] = $lm->currcode;
            // $row[] = date(
            //     'd/m/Y',
            //     strtotime(trim($lm->senddate))
            // );
            // $docdate  = trim($lm->docdate);
            // $jthtempo = (int) $lm->jthtempo;

            // if (!empty($docdate)) {

            //     $date = new \DateTime(trim($lm->docdate));
            //     $date->modify("+{$jthtempo} days");

            //     $jatuhTempo = $date->format('d/m/Y');

            // } else {
            //     $jatuhTempo = '';
            // }

            // $row[] = $jatuhTempo;
            $row[] = $lm->np;
            $row[] = $lm->prkkas;
            $row[] = $lm->nmcoa;
            $row[] = '<div class="ratakanan">'. number_format($lm->dpp, 2, '.', ',') . '</div>';

            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_finance->t_front_penerimaankb_view_count_all(),
            "recordsFiltered" => $this->m_finance->t_front_penerimaankb_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }



    function clearEntryPenerimaanKB()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_finance->q_penerimaankb_master_temp($param);
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('ka/finance/pp'));
        // }
        $tmpRow = $dtl->getRowArray();
        $status = trim((string) ($tmpRow['status'] ?? ''));
        $builder = $this->db->table('sc_tmp.penerimaankb');
        $builder_dtl = $this->db->table('sc_tmp.penerimaankb_dtl');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM CLEAR / BATAL) */
        $logDocno  = trim((string) ($tmpRow['docno'] ?? ''));
        $logHeader = $logDocno !== '' ? $this->financeLogHeader('sc_tmp.penerimaankb', $logDocno) : array();
        $logItems  = $logDocno !== '' ? $this->financeLogItems('sc_tmp.penerimaankb_dtl', $logDocno) : array();

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $deleted = $builder->where('inputby',$nama)->delete();

            /* LOG AKTIVITAS : HAPUS DRAFT PENERIMAAN KAS/BANK (I.K.B.2) */
            if ($deleted && $logDocno !== '') {
                $logData = array_merge($logHeader, $this->financeLogTotals($logItems));
                $logData['docno']       = $logDocno;
                $logData['jumlah_item'] = count($logItems);
                $logData['items']       = $logItems;
                $logData['mode']        = 'HAPUS DRAFT PENERIMAAN KAS/BANK';

                $this->financeLogWrite($logDocno, 'D', 'I.K.B.2', $logData);
            }

            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('ka/finance/penerimaankb'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                /* LOG AKTIVITAS : BATAL DRAFT PENERIMAAN KAS/BANK (I.K.B.2) */
                if ($logDocno !== '') {
                    $logData = array_merge($logHeader, $this->financeLogTotals($logItems));
                    $logData['docno']       = $logDocno;
                    $logData['status']      = 'C';
                    $logData['status_lama'] = 'E';
                    $logData['status_baru'] = 'C';
                    $logData['jumlah_item'] = count($logItems);
                    $logData['items']       = $logItems;
                    $logData['mode']        = 'BATAL DRAFT PENERIMAAN KAS/BANK';

                    $this->financeLogWrite($logDocno, 'C', 'I.K.B.2', $logData);
                }

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('ka/finance/penerimaankb'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('ka/finance/penerimaankb'));
        }

    }

    function addPenerimaanKB()
    {
        /* Penambahan Squence */
        $data['title']="Input Penerimaan Kas/Bank";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.K.B.2'; $versirelease='I.K.B.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.K.B.2'";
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
        $data['mst'] = $this->m_finance->q_penerimaankb_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_finance->q_penerimaankb_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('finance/finance/v_add_penerimaankb',$data);
    }


    public function getBranchInfoPenerimaanKB()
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

        $logindate = $this->session->get('logindate'); // dd-mm-yyyy
        $infix = date('ym', strtotime($logindate));

        // =========================================================
        // NOMOR BUKTI TERAKHIR (AUTO SUFFIX) UNTUK CABANG INI
        // Prefix default No. Bukti Penerimaan Kas/Bank = BKM
        // =========================================================
        $prefix   = 'BKM';
        $lastInfo = $this->getLastSuffixPenerimaanKB($prefix, $infix, $kodeSuffix);

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix,
            'prefix'       => $prefix,
            'last_docno'   => $lastInfo['last_docno'],
            'last_number'  => $lastInfo['last_number'],
            'last_suffix'  => $lastInfo['last_suffix'],
            'next_suffix'  => $lastInfo['next_suffix']
        ]);
    }

    public function getNextSuffixPenerimaanKB()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $lastInfo = $this->getLastSuffixPenerimaanKB($prefix, $infix, $kodeSuffix);

        return $this->response->setJSON([
            'success'     => true,
            'suffix'      => $lastInfo['next_suffix'],
            'last_docno'  => $lastInfo['last_docno'],
            'last_suffix' => $lastInfo['last_suffix']
        ]);
    }

    /**
     * Ambil nomor bukti terakhir sekaligus nomor berikutnya (auto suffix)
     * dari sc_trx.penerimaankb untuk prefix / infix / kode suffix tertentu.
     *
     * Contoh: prefix=BKM, infix=2611, kodeSuffix=PA
     *   last_docno  = BKM/2611/PA0001
     *   last_number = 1
     *   last_suffix = PA0001
     *   next_suffix = PA0002
     */
    private function getLastSuffixPenerimaanKB(string $prefix, string $infix, string $kodeSuffix): array
    {
        $sql = "SELECT docno,
                       CAST(SUBSTRING(split_part(TRIM(docno), '/', 3) FROM 3) AS INTEGER) AS nomor
                FROM sc_trx.penerimaankb
                WHERE split_part(TRIM(docno), '/', 1) = ?
                  AND split_part(TRIM(docno), '/', 2) = ?
                  AND UPPER(split_part(TRIM(docno), '/', 3)) LIKE ?
                  AND SUBSTRING(split_part(TRIM(docno), '/', 3) FROM 3) ~ '^[0-9]+$'
                ORDER BY nomor DESC
                LIMIT 1";

        $row = $this->db->query($sql, [$prefix, $infix, $kodeSuffix . '%'])->getRowArray();

        $lastNo = $row ? (int) $row['nomor'] : 0;

        return [
            'last_docno'  => $row ? trim((string) $row['docno']) : '',
            'last_number' => $lastNo,
            'last_suffix' => $lastNo > 0
                ? $kodeSuffix . str_pad((string) $lastNo, 4, '0', STR_PAD_LEFT)
                : '',
            'next_suffix' => $kodeSuffix . str_pad((string) ($lastNo + 1), 4, '0', STR_PAD_LEFT)
        ];
    }

    public function initPenerimaanKBHeader()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User login tidak ditemukan.'
            ]);
        }

        // =========================================================
        // AMBIL DATA HEADER DARI POST
        // =========================================================
        $docno          = strtoupper(trim((string) $this->request->getPost('docno')));
        $docdate        = trim((string) $this->request->getPost('docdate'));
        $cabang         = trim((string) $this->request->getPost('cabang'));
        $pemohon        = $nama;
        $kdcustomer     = strtoupper(trim((string) $this->request->getPost('kdcustomer')));
        $nmcustomer     = strtoupper(trim((string) $this->request->getPost('nmcustomer')));
        $alamatcustomer = strtoupper(trim((string) $this->request->getPost('alamatcustomer')));
        $prkkas         = trim((string) $this->request->getPost('prkkas'));
        $np             = trim((string) $this->request->getPost('np'));
        $currcode       = strtoupper(trim((string) $this->request->getPost('currcode')));
        $kurs           = $this->request->getPost('kurs');
        $keterangan     = trim((string) $this->request->getPost('keterangan'));

        // Nilai diterima dikirim lewat field #total (konsep Pengeluaran KB)
        // atau dpp. Keduanya diterima.
        $totalPosted = trim((string) $this->request->getPost('total'));
        $dpp         = trim((string) $this->request->getPost('dpp'));

        if ($dpp === '' && $totalPosted !== '') {
            $dpp = $totalPosted;
        }

        $toNumber = static function ($value) {
            $value = str_replace(',', '', trim((string) ($value ?? '')));

            return $value === '' ? 0 : (float) $value;
        };

        // =========================================================
        // VALIDASI HEADER MINIMAL
        // =========================================================
        if ($docno === '' || $docdate === '' || $cabang === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor dokumen, tanggal, dan cabang wajib diisi.'
            ]);
        }

        if ($kdcustomer === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Customer wajib dipilih.'
            ]);
        }

        if ($prkkas === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Perkiraan Kas/Bank (prkkas) wajib diisi.'
            ]);
        }

        // =========================================================
        // CEK DOCNO SUDAH DIGUNAKAN DI TRANSAKSI
        // =========================================================
        $docnoTrx = $this->db
            ->table('sc_trx.penerimaankb')
            ->where('docno', $docno)
            ->countAllResults();

        if ($docnoTrx > 0) {
            return $this->response->setJSON([
                'success' => false,
                'reload'  => false,
                'message' => 'Nomor dokumen ' . $docno
                    . ' sudah digunakan. Ubah No. Bukti (suffix) terlebih dahulu.'
            ]);
        }

        // =========================================================
        // CEK / SIMPAN HEADER TEMPORARY
        // =========================================================
        $builder = $this->db->table('sc_tmp.penerimaankb');

        $existing = $builder
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->where('status', 'E')
            ->get()
            ->getRowArray();

        $data = [
            'docdate'        => $this->penerimaanKBDateDisplay($docdate) ?: date('d-m-Y'),
            'cabang'         => $cabang,
            'pemohon'        => $pemohon,
            'kdcustomer'     => $kdcustomer,
            'nmcustomer'     => $nmcustomer,
            'alamatcustomer' => $alamatcustomer,
            'prkkas'         => $prkkas,
            'np'             => $np,
            'currcode'       => $currcode !== '' ? $currcode : 'IDR',
            'kurs'           => $toNumber($kurs),
            'dpp'            => $toNumber($dpp),
            'keterangan'     => $keterangan,
            'inputdate'      => date('Y-m-d H:i:s')
        ];

        try {
            if ($existing) {
                // =====================================================
                // UPDATE HEADER TEMPORARY YANG SUDAH ADA
                // =====================================================
                $idurut = $existing['idurut'];

                $updated = $this->db
                    ->table('sc_tmp.penerimaankb')
                    ->where('idurut', $idurut)
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update($data);

                if (!$updated && $this->db->error()['code'] != 0) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Gagal memperbarui header temporary.'
                    ]);
                }

                // total & balance dihitung dari SELURUH baris detail
                $this->recalcPenerimaanKBBalance($docno, $nama);

                return $this->response->setJSON([
                    'success' => true,
                    'reload'  => false,
                    'message' => 'Header temporary berhasil diperbarui.',
                    'data'    => [
                        'idurut' => $idurut,
                        'docno'  => $docno
                    ]
                ]);
            }

            // =========================================================
            // INSERT HEADER TEMPORARY BARU
            // =========================================================
            $data['docno']   = $docno;
            $data['status']  = 'E';
            $data['inputby'] = $nama;

            $inserted = $this->db
                ->table('sc_tmp.penerimaankb')
                ->insert($data);

            if (!$inserted) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan header temporary.'
                ]);
            }

            $idurut = $this->db->insertID();

            return $this->response->setJSON([
                'success' => true,
                'reload'  => false,
                'message' => 'Header temporary berhasil disimpan.',
                'data'    => [
                    'idurut' => $idurut,
                    'docno'  => $docno
                ]
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'initPenerimaanKBHeader: ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan header temporary.'
            ]);
        }
    }

    /**
     * Hitung ulang total & balance header Penerimaan Kas/Bank.
     *
     * Kondisi disamakan dengan Pengeluaran Kas/Bank: SELURUH baris detail
     * ikut dihitung (tanpa filter status), karena trigger finalisasi
     * (sc_tmp.penerimaankb_finalize) memindahkan semua detail ke sc_trx
     * dan trigger BANKIN membuat jurnal dari semua detail tersebut.
     *
     *   total   = SUM(kredit) - SUM(debit)
     *   balance = dpp + SUM(debit) - SUM(kredit)   => 0 bila sudah balance
     */
    private function recalcPenerimaanKBBalance($docno, $nama = '')
    {
        $docno = trim((string) $docno);

        if ($docno === '') {
            return null;
        }

        $getBalance = $this->db->table('sc_tmp.penerimaankb_dtl')
            ->select("
                COALESCE(SUM(CASE WHEN UPPER(TRIM(COALESCE(dk,''))) IN ('DEBIT','D') THEN nilai ELSE 0 END),0) AS total_debit,
                COALESCE(SUM(CASE WHEN UPPER(TRIM(COALESCE(dk,''))) IN ('KREDIT','K','CREDIT','CR') THEN nilai ELSE 0 END),0) AS total_kredit
            ")
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $totalDebit  = (float) ($getBalance['total_debit'] ?? 0);
        $totalKredit = (float) ($getBalance['total_kredit'] ?? 0);

        $headerRow = $this->db->table('sc_tmp.penerimaankb')
            ->select('dpp')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        if (!$headerRow) {
            return null;
        }

        $dpp = (float) ($headerRow['dpp'] ?? 0);

        $updateHeader = [
            'total'      => $totalKredit - $totalDebit,
            'balance'    => $dpp + $totalDebit - $totalKredit,
            'updatedate' => date('Y-m-d H:i:s')
        ];

        if ($nama !== '') {
            $updateHeader['updateby'] = $nama;
        }

        $this->db->table('sc_tmp.penerimaankb')
            ->where('docno', $docno)
            ->update($updateHeader);

        return [
            'total'       => $updateHeader['total'],
            'balance'     => $updateHeader['balance'],
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit
        ];
    }

    /**
     * Normalisasi tanggal ke format tampilan dd-mm-yyyy.
     * Menerima input dd-mm-yyyy maupun yyyy-mm-dd.
     * Format ini juga diterima oleh trigger jurnal BANKIN.
     */
    private function penerimaanKBDateDisplay($value)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        // yyyy-mm-dd
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $value, $m)) {
            return sprintf('%02d-%02d-%04d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        // dd-mm-yyyy / dd/mm/yyyy
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})/', $value, $m)) {
            return sprintf('%02d-%02d-%04d', (int) $m[1], (int) $m[2], (int) $m[3]);
        }

        $ts = strtotime($value);

        return $ts ? date('d-m-Y', $ts) : $value;
    }

    public function getPenjualanCust()
    {
        $db   = $this->db;
        $nama = trim($this->session->get('nama'));

        $docno      = strtoupper(trim($this->request->getPost('docno')));
        $cabang     = strtoupper(trim($this->request->getPost('cabang')));
        $docdate    = trim($this->request->getPost('docdate'));
        $kdcustomer = strtoupper(trim($this->request->getPost('kdcustomer')));
        $alamatcustomer = strtoupper(trim($this->request->getPost('alamatcustomer')));
        $currcode = strtoupper(trim($this->request->getPost('currcode')));
        $kurs = strtoupper(trim($this->request->getPost('kurs')));

        if (empty($docno) || empty($cabang) || empty($kdcustomer) || empty($currcode)) {

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data header belum lengkap'
            ]);
        }

        $db->transStart();
        $reload = false;

        // =====================================================
        // INSERT HEADER JIKA BELUM ADA
        // =====================================================

        $cekHeader = $db->table('sc_tmp.penerimaankb')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        if ($cekHeader == 0) {

            $db->table('sc_tmp.penerimaankb')->insert([
                'docno'     => $docno,
                'cabang'    => $cabang,
                'kdcustomer'    => $kdcustomer,
                'alamatcustomer'    => $alamatcustomer,
                'currcode'    => $currcode,
                'kurs'    => $kurs,
                'docdate'   => $this->penerimaanKBDateDisplay($docdate) ?: date('d-m-Y'),
                'status'    => 'E',
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s')
            ]);
            $reload = true;
        }

        // =====================================================
        // UPDATE HEADER CUSTOMER
        // Catatan penting:
        //   Detail TIDAK dihapus dan TIDAK diisi di sini.
        //   Penarikan piutang customer dilakukan lewat tombol
        //   "Tarik Piutang Customer" (Finance::tarikPiutangCustomer),
        //   mengikuti pola Pengeluaran Kas/Bank (tombol Tarik).
        // =====================================================

        $updateHeader = [
            'kdcustomer'     => $kdcustomer,
            'alamatcustomer' => $alamatcustomer,
            'currcode'       => $currcode,
            'updateby'       => $nama,
            'updatedate'     => date('Y-m-d H:i:s')
        ];

        if ($kurs !== '') {
            $updateHeader['kurs'] = $kurs;
        }

        if ($docdate !== '') {
            $updateHeader['docdate'] = $this->penerimaanKBDateDisplay($docdate);
        }

        $db->table('sc_tmp.penerimaankb')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update($updateHeader);

        // total & balance dihitung dari SELURUH detail (kondisi Pengeluaran KB)
        $this->recalcPenerimaanKBBalance($docno, $nama);

        $db->transComplete();

        if ($db->transStatus() === false) {

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memproses data'
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'total'   => 0
        ]);
    }


    public function savePenerimaanKBDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = strtoupper(trim($this->request->getPost('docno')));
        // $docnopp = strtoupper(trim($this->request->getPost('docnopp')));
        $idurut = $this->request->getPost('idurut'); // HAPUS strtoupper, biarkan apa adanya

        // Tambahkan mode untuk membedakan add/edit dengan lebih jelas
        // $mode = $this->request->getPost('mode'); // 'add' atau 'edit'

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak boleh kosong'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        // =====================================================
        // PARSER ANGKA (aman untuk format "1,000.00")
        // =====================================================
        $toNumber = static function ($value) {
            $value = str_replace(',', '', trim((string) ($value ?? '')));

            return $value === '' ? 0 : (float) $value;
        };

        // Nilai diterima: field #total (konsep Pengeluaran KB) atau dpp
        $dppPosted = trim((string) $this->request->getPost('dpp'));

        if ($dppPosted === '') {
            $dppPosted = trim((string) $this->request->getPost('total'));
        }

        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.penerimaankb');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;
        // Untuk pengambilan data dari POST

        if ($exists == 0) {

            $docdatePost = trim((string) $this->request->getPost('docdate'));

            $builderHeader->insert([
                'docno'          => $docno,
                'cabang'         => strtoupper(trim((string) $this->request->getPost('cabang'))),
                'docdate'        => $this->penerimaanKBDateDisplay($docdatePost) ?: date('d-m-Y'),
                'dpp'            => $toNumber($dppPosted),
                'jumlahpajak'    => $toNumber($this->request->getPost('ppn')),
                'total'          => $toNumber($this->request->getPost('total')),
                'prkkas'         => strtoupper(trim((string) $this->request->getPost('prkkas'))),
                'kdcustomer'     => strtoupper(trim((string) $this->request->getPost('kdcustomer'))),
                'nmcustomer'     => strtoupper(trim((string) $this->request->getPost('nmcustomer'))),
                'alamatcustomer' => strtoupper(trim((string) $this->request->getPost('alamatcustomer'))),
                'currcode'       => strtoupper(trim((string) $this->request->getPost('currcode'))),
                'kurs'           => $toNumber($this->request->getPost('kurs')),
                'keterangan'     => strtoupper(trim((string) $this->request->getPost('keterangan'))),
                'status'         => 'E',
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.penerimaankb_dtl');
        $insertCount = 0;
        $message = '';

        // =====================================================
        // IDENTITAS DETAIL
        // =====================================================
        $idcoa     = trim((string) $this->request->getPost('idcoa'));
        $nmcoa     = strtoupper(trim((string) $this->request->getPost('nmcoa')));
        $nobukti   = strtoupper(trim((string) $this->request->getPost('nobukti')));
        $remarks   = strtoupper(trim((string) $this->request->getPost('remarks')));
        $dk        = strtoupper(trim((string) $this->request->getPost('dk')));
        $cabangdtl = strtoupper(trim((string) $this->request->getPost('cabangdtl')));
        $nilai     = $toNumber($this->request->getPost('nilai'));

        // Lengkapi nama perkiraan dari master bila tidak terkirim / kosong.
        // Dipakai juga oleh validasi final (nmcoa tidak boleh kosong).
        if ($idcoa !== '' && $nmcoa === '') {
            $coaRow = $db->table('sc_mst.coa')
                ->select('nmcoa')
                ->where('idcoa', $idcoa)
                ->get()
                ->getRowArray();

            $nmcoa = strtoupper(trim((string) ($coaRow['nmcoa'] ?? '')));
        }

        // Normalisasi DK ke 'D' / 'K'
        $dk = in_array($dk, ['D', 'DEBIT', 'DR'], true) ? 'D' : 'K';

        // =====================================================
        // MATA UANG / KURS HEADER + NILAI AKHIR
        // Kondisi sama dengan Pengeluaran Kas/Bank:
        //   nilaiakhir = nilai x kurs (dipakai trigger jurnal BANKIN)
        // =====================================================
        $headerCurr = $db->table('sc_tmp.penerimaankb')
            ->select('currcode, kurs')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $currcode = strtoupper(trim((string) ($headerCurr['currcode'] ?? '')));
        $currcode = $currcode !== '' ? $currcode : 'IDR';

        $kurs = $toNumber($headerCurr['kurs'] ?? 0);

        if ($kurs <= 0) {
            $kurs = 1;
        }

        $nilaiakhir = round($nilai * $kurs, 2);

        $detailData = [
            'nobukti'    => $nobukti,
            'idcoa'      => $idcoa,
            'nmcoa'      => $nmcoa,
            'dk'         => $dk,
            'nilai'      => $nilai,
            'nilaiakhir' => $nilaiakhir,
            'currcode'   => $currcode,
            'kurs'       => $kurs,
            'cabang'     => $cabangdtl,
            'remarks'    => $remarks,
            'jurnalref'  => 'YES',
            'nilai_ref'  => $nilaiakhir,
            'updateby'   => $nama,
            'updatedate' => date('Y-m-d H:i:s')
        ];

        // CEK MODE: ADD atau EDIT
        if (!empty($idurut)) {
            $uniqueid = $this->request->getPost('uniqueid'); // HAPUS strtoupper, biarkan
            // 🔹 UPDATE
            $builderDetail->where('idurut', $idurut)->update($detailData);

            $message = 'Data berhasil diupdate';

            // Total & balance header dihitung ulang di akhir method
            // (recalcPenerimaanKBBalance) memakai SELURUH baris detail.

        } else {
            $inputdate = date('Y-m-d H:i:s');
            $rawUnique = $nmcoa
                . '|' . $docno
                . '|' . $nama
                . '|' . $inputdate;

            $uniqueid  = hash('sha256', $rawUnique);


            // 🔹 INSERT
            $detailData['docno']     = $docno;
            $detailData['inputby']   = $nama;
            $detailData['inputdate'] = $inputdate;
            $detailData['uniqueid']  = $uniqueid;

            $builderDetail->insert($detailData);

            $message = 'Data berhasil disimpan';
        }


        // =====================================================
        // HITUNG ULANG TOTAL & BALANCE HEADER
        // Memakai SELURUH baris detail (kondisi sama dengan
        // Pengeluaran Kas/Bank).
        // =====================================================
        $this->recalcPenerimaanKBBalance($docno, $nama);

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'message' => $message
        ]);
    }




    function updatePenerimaanKB()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_finance->q_penerimaankb_master($param)->getRowArray();
        $status = trim($dtl['status']);

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $builder = $this->db->table('sc_trx.penerimaankb');
            $builder->where('trim(docno)', $docno);
            $updated = $builder->update($info);

            /* LOG AKTIVITAS : BUKA PENERIMAAN KAS/BANK UNTUK EDIT (I.K.B.2) */
            if ($updated && is_string($docno) && trim($docno) !== '') {
                $logItems = $this->financeLogItems('sc_trx.penerimaankb_dtl', $docno);
                $logData  = array_merge(
                    $this->financeLogFilterHeaderRow(is_array($dtl) ? $dtl : array()),
                    $this->financeLogTotals($logItems)
                );

                $logData['docno']       = trim($docno);
                $logData['status']      = 'E';
                $logData['status_lama'] = $status;
                $logData['status_baru'] = 'E';
                $logData['jumlah_item'] = count($logItems);
                $logData['items']       = $logItems;
                $logData['mode']        = 'EDIT ULANG PENERIMAAN KAS/BANK';

                $this->financeLogWrite(trim($docno), 'E', 'I.K.B.2', $logData);
            }

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('ka/finance/addPenerimaanKB'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('ka/finance/penerimaankb'));
        }
    }

    function showing_penerimaankbtrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_finance->q_penerimaankb_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_penerimaankbtemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_finance->q_penerimaankb_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_penerimaankb_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_finance->q_penerimaankb_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_penerimaankb_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.penerimaankb_dtl')
            ->where('idurut', $id)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Data tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'data'   => $row
        ]);
    }

    public function delete_penerimaankb_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();

        // Ambil IDs
        $ids = $request->getPost('ids');

        if (empty($ids)) {
            return $this->response->setJSON([
                'status'  => false,
                'success' => false,
                'message' => 'Parameter IDs tidak boleh kosong.'
            ]);
        }

        // Normalisasi menjadi array
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        // Bersihkan dan validasi IDs
        $ids = array_values(array_unique(array_filter(
            array_map(
                static fn($id) => trim((string) $id),
                $ids
            ),
            static fn($id) => $id !== ''
        )));

        if (empty($ids)) {
            return $this->response->setJSON([
                'status'  => false,
                'success' => false,
                'message' => 'Tidak ada ID detail yang valid.'
            ]);
        }

        $nama = trim((string) session()->get('nama'));

        try {
            $db->transBegin();

            /*
             * Identifier baris detail Penerimaan Kas/Bank = idurut
             * (sesuai checkbox pada tabel detail), uniqueid tetap
             * didukung agar kompatibel dengan pemanggil lama.
             */
            $numericIds = array_values(array_filter(
                $ids,
                static fn($id) => ctype_digit((string) $id)
            ));

            $detailQuery = $db->table('sc_tmp.penerimaankb_dtl')
                ->select('*')
                ->groupStart();

            if (!empty($numericIds)) {
                $detailQuery
                    ->whereIn('idurut', $numericIds)
                    ->orWhereIn('uniqueid', $ids);
            } else {
                $detailQuery->whereIn('uniqueid', $ids);
            }

            $detailRows = $detailQuery->groupEnd()->get()->getResultArray();

            if (empty($detailRows)) {
                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'success' => false,
                    'message' => 'Data detail Penerimaan Kas Bank tidak ditemukan.'
                ]);
            }

            $deleteIds = array_values(array_unique(array_map(
                static fn($row) => (string) $row['idurut'],
                $detailRows
            )));

            $affectedDocnos = array_values(array_unique(array_filter(array_map(
                static fn($row) => trim((string) ($row['docno'] ?? '')),
                $detailRows
            ))));

            $db->table('sc_tmp.penerimaankb_dtl')
                ->whereIn('idurut', $deleteIds)
                ->delete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Gagal menghapus detail Penerimaan Kas Bank.'
                );
            }

            // Hitung ulang total & balance header untuk setiap dokumen yang terpengaruh
            // (memakai SELURUH baris detail - kondisi sama dengan Pengeluaran Kas/Bank)
            foreach ($affectedDocnos as $docnoAffected) {
                $this->recalcPenerimaanKBBalance($docnoAffected, $nama);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Gagal menghitung ulang balance Penerimaan Kas Bank.'
                );
            }

            $db->transCommit();

            /* LOG AKTIVITAS : HAPUS DETAIL DRAFT PENERIMAAN KAS/BANK (I.K.B.2) */
            foreach ($affectedDocnos as $docnoAffected) {
                $rowsDeleted = $this->financeLogFilterItemRows(array_values(array_filter(
                    $detailRows,
                    static function ($row) use ($docnoAffected) {
                        return trim((string) ($row['docno'] ?? '')) === $docnoAffected;
                    }
                )));

                $logData = array_merge(
                    $this->financeLogHeader('sc_tmp.penerimaankb', $docnoAffected),
                    $this->financeLogTotals($rowsDeleted)
                );

                $logData['docno']        = $docnoAffected;
                $logData['ids']          = array_values($ids);
                $logData['jumlah']       = count($rowsDeleted);
                $logData['deleted_data'] = $rowsDeleted;
                $logData['mode']         = 'HAPUS DETAIL DRAFT PENERIMAAN KAS/BANK';

                $this->financeLogWrite($docnoAffected, 'D', 'I.K.B.2', $logData);
            }

            return $this->response->setJSON([
                'status'  => true,
                'success' => true,
                'message' => 'Data Penerimaan Kas Bank Detail berhasil dihapus.'
            ]);

        } catch (\Throwable $e) {
            $db->transRollback();

            log_message(
                'error',
                'delete_penerimaankb_detail: ' . $e->getMessage()
            );

            return $this->response->setJSON([
                'status'  => false,
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus detail Penerimaan Kas Bank.'
            ]);
        }
    }

    public function update_status_penerimaankb_dtl()
    {
        $nama   = trim(session()->get('nama'));
        $id     = $this->request->getPost('id');
        $status = $this->request->getPost('status');

        $db = db_connect();

        try {

            $db->transBegin();

            // ambil docno berdasarkan idurut
            $detail = $db->table('sc_tmp.penerimaankb_dtl')
                ->select('docno')
                ->where('idurut', $id)
                ->get()
                ->getRowArray();

            if (!$detail) {
                throw new \Exception('Detail tidak ditemukan');
            }

            $docno = trim($detail['docno']);

            // update status detail
            $db->table('sc_tmp.penerimaankb_dtl')
                ->where('idurut', $id)
                ->update([
                    'status' => $status ?: null
                ]);

            // hitung ulang total & balance header
            // (memakai SELURUH baris detail - kondisi sama dengan Pengeluaran Kas/Bank)
            $this->recalcPenerimaanKBBalance($docno, $nama);

            if ($db->transStatus() === false) {
                throw new \Exception('Gagal update data');
            }

            $db->transCommit();

            return $this->response->setJSON([
                'success' => true
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }


    function list_tmp_penerimaankb_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_finance->get_t_penerimaankb_dtl_temp_view($docno);
        $data = array();

        foreach ($list as $lm) {
            $row = array();

            // 0. Checkbox (identifier baris = idurut)
            $row[] = [
                'id'       => $lm->idurut,
                'uniqueid' => $lm->uniqueid,
                'checked'  => trim((string) $lm->status) === 'F' ? 'checked' : ''
            ];

            // 1-6. Kolom tampilan (konsep sama dengan Pengeluaran Kas/Bank)
            $row[] = $lm->nobukti;
            $row[] = trim((string) $lm->idcoa) . '  -  ' . trim((string) $lm->nmcoa);
            $row[] = $lm->remarks;
            $row[] = strtoupper(trim((string) $lm->dk));
            $row[] = $lm->cabang;
            $row[] = '<div class="ratakanan">' . number_format((float) $lm->nilai, 2, '.', ',') . '</div>';

            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_finance->t_penerimaankb_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_finance->t_penerimaankb_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Grid inline detail Penerimaan Kas/Bank (halaman input / edit).
     *
     * Mengembalikan seluruh baris draft milik user login dalam bentuk JSON
     * agar dapat dirender langsung sebagai grid inline (pola sama dengan
     * list_tmp_lpb_dtl_grid pada modul LPB).
     *
     * READ ONLY: tidak ada perubahan struktur / data selain SELECT.
     */
    public function list_tmp_penerimaankb_dtl_grid()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));

        // Bila docno belum terbentuk (halaman input baru), pakai dokumen
        // temporary aktif milik user sehingga baris draft lama (docno lain)
        // tidak ikut tampil di grid.
        if ($docno === '') {
            $headerRow = $this->db->table('sc_tmp.penerimaankb')
                ->select('docno')
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->orderBy('idurut', 'DESC')
                ->get()
                ->getRowArray();

            $docno = strtoupper(trim((string) ($headerRow['docno'] ?? '')));
        }

        if ($docno === '') {
            return $this->response->setJSON(array('items' => array()));
        }

        $builder = $this->db->table('sc_tmp.penerimaankb_dtl')
            ->select('idurut, uniqueid, docno, nobukti, idcoa, nmcoa, remarks, dk, cabang, nilai, nilaiakhir, currcode, kurs, status')
            ->where('inputby', $nama)
            ->where('docno', $docno);

        $rows = $builder->orderBy('idurut', 'ASC')->get()->getResultArray();

        $items = array();

        foreach ($rows as $row) {
            $items[] = array(
                'idurut'     => (int) $row['idurut'],
                'uniqueid'   => trim((string) ($row['uniqueid'] ?? '')),
                'docno'      => trim((string) ($row['docno'] ?? '')),
                'nobukti'    => trim((string) ($row['nobukti'] ?? '')),
                'idcoa'      => trim((string) ($row['idcoa'] ?? '')),
                'nmcoa'      => trim((string) ($row['nmcoa'] ?? '')),
                'remarks'    => trim((string) ($row['remarks'] ?? '')),
                'dk'         => trim((string) ($row['dk'] ?? '')),
                'cabang'     => trim((string) ($row['cabang'] ?? '')),
                'nilai'      => (float) ($row['nilai'] ?? 0),
                'nilaiakhir' => (float) ($row['nilaiakhir'] ?? 0),
                'currcode'   => trim((string) ($row['currcode'] ?? '')),
                'kurs'       => (float) ($row['kurs'] ?? 0),
                'status'     => trim((string) ($row['status'] ?? '')),
            );
        }

        return $this->response->setJSON(array('items' => $items));
    }

    function list_trx_penerimaankb_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_finance->get_t_penerimaankb_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $checked = trim($lm->status) == 'F' ? 'checked' : '';

            $row[] = [
                'id' => $lm->idurut,
                'checked' => $checked
            ];



            $row[] = $lm->nobukti;
            //item
            $row[] = $lm->idcoa;
            $row[] = $lm->nmcoa;
            $row[] = $lm->remarks;
            $row[] = $lm->dk;
            $row[] = trim($lm->status) == 'F'
                ? '<span class="badge bg-success">DIPILIH</span>'
                : '<span class="badge bg-secondary text-dark">BELUM DIPILIH</span>';
            $row[] = $lm->cabang;
            $row[] = '<div class="ratakanan">'. number_format($lm->nilai, 2, '.', ',') . '</div>';
            $data[] = $row;

        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_finance->t_penerimaankb_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_finance->t_penerimaankb_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntryPenerimaanKB(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' 
        AND (COALESCE(dk, '') = ''  
        OR nilai = '0.00' 
        OR COALESCE(nmcoa, '') = ''
        OR COALESCE(remarks, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_finance->q_penerimaankb_master_temp($param);
        $status = trim($header->getRowArray()['status']);
        $cek = $this->m_finance->q_penerimaankb_dtl_temp($paramdtl);
        $cek2 = $this->m_finance->q_penerimaankb_dtl_temp($paramdtl2);


        $builder = $this->db->table('sc_tmp.penerimaankb');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.K.B.2');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.K.B.2',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/ka/finance/addPenerimaanKB'));
        } else {
            $keterangan = trim((string) $this->request->getPost('keterangan'));
            $prkkas     = strtoupper(trim((string) $this->request->getPost('prkkas')));
            $dpp        = trim((string) $this->request->getPost('dpp'));

            // #prkkas dapat terkunci (disabled) pada UI setelah header tersimpan,
            // sehingga diambil dari header temporary bila tidak terkirim.
            if ($prkkas === '') {
                $rowPrkkas = $this->db->table('sc_tmp.penerimaankb')
                    ->select('prkkas')
                    ->where('inputby', $nama)
                    ->get()
                    ->getRowArray();

                $prkkas = strtoupper(trim((string) ($rowPrkkas['prkkas'] ?? '')));
            }

            // Field #total (konsep Pengeluaran KB) dipakai bila dpp kosong
            if ($dpp === '') {
                $dpp = trim((string) $this->request->getPost('total'));
            }

            // =====================================================
            // VALIDASI: Perkiraan Kas/Bank (prkkas) WAJIB diisi.
            // Trigger jurnal BANKIN pada sc_trx.penerimaankb_dtl akan
            // menolak detail bila header.prkkas kosong.
            // =====================================================
            if ($prkkas === '') {
                $builder_trxerror->insert([
                    'userid'      => $nama,
                    'errorcode'   => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul'       => 'I.K.B.2',
                ]);

                return redirect()->to(base_url('/ka/finance/addPenerimaanKB'));
            }

            $dpp_clean = (float) str_replace(',', '', $dpp);

            // 1) Update header dulu sebelum set status F
            $updateHeader = [
                'prkkas'     => $prkkas,
                'dpp'        => $dpp_clean,
                'keterangan' => strtoupper($keterangan),
            ];

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            // 2) Hitung total & balance dari SELURUH baris detail
            //    (kondisi sama dengan Pengeluaran Kas/Bank)
            $headerTmp = $this->db->table('sc_tmp.penerimaankb')
                ->select('docno')
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            if ($headerTmp) {
                $this->recalcPenerimaanKBBalance(trim((string) $headerTmp['docno']), $nama);
            }

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM STATUS F) */
            $logDocno    = trim((string) ($headerTmp['docno'] ?? ''));
            $logData     = null;
            $logIsUpdate = false;

            if ($logDocno !== '') {
                list($logData, $logIsUpdate) = $this->financeLogFinalData(
                    'sc_tmp.penerimaankb',
                    'sc_tmp.penerimaankb_dtl',
                    'sc_trx.penerimaankb',
                    'sc_trx.penerimaankb_dtl',
                    $logDocno,
                    'FINALISASI PENERIMAAN KAS/BANK'
                );
            }

            $info = array(
                'status' => 'F'
            );
            $builder->where('inputby',$nama);
            if ($builder->update($info)) {
                $paramerror=" and userid='$nama' and modul='I.K.B.2'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                /* LOG AKTIVITAS : FINALISASI PENERIMAAN KAS/BANK (I.K.B.2) */
                if ($logData !== null) {
                    $this->financeLogWrite($logDocno, $logIsUpdate ? 'U' : 'I', 'I.K.B.2', $logData);
                }

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/ka/finance/penerimaankb'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.K.B.2',
                );
                $builder_trxerror->insert($infotrxerror);

                // Catat penyebab kegagalan (mis. periode CLOSED pada modul closing)
                $dbError = $this->db->error();
                log_message(
                    'error',
                    'finalEntryPenerimaanKB gagal finalisasi: '
                    . ($dbError['message'] ?? 'penyebab tidak diketahui')
                );

                return redirect()->to(base_url('/ka/finance/addPenerimaanKB'));
            }



        }

    }



    /**
     * Laporan Jurnal Transaksi Penerimaan Kas/Bank (read only).
     * Sumber jurnal: sc_trx.jurnal_hd + sc_trx.jurnal_dt (status POSTED),
     * nama customer diambil dari dokumen sc_trx.penerimaankb.
     */
    public function laporan_jurnal_transaksi_penerimaankb()
    {
        try {

            // =================================================
            // GET DOCNO
            // =================================================

            $docno = trim(
                $this->request->getPost('docno')
            );


            // =================================================
            // VALIDASI
            // =================================================

            if ($docno === '') {

                return $this->response
                    ->setJSON([

                        'status'   => false,

                        'messages' => 'Doc No Penerimaan Kas/Bank tidak ditemukan',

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

            $query = $this->m_finance
                ->q_laporan_jurnal_transaksi_penerimaankb($params);


            $data = $query->getResultArray();


            // =================================================
            // RESPONSE
            // =================================================

            return $this->response
                ->setJSON([

                    'status'   => true,

                    'messages' => 'Data berhasil diambil',

                    'data'     => $data

                ]);

        }
        catch (\Throwable $e) {

            log_message(
                'error',
                'laporan_jurnal_transaksi_penerimaankb: '
                . $e->getMessage()
            );


            return $this->response
                ->setJSON([

                    'status'   => false,

                    'messages' => $e->getMessage(),

                    'data'     => []

                ]);

        }

    }

    /**
     * Laporan Jurnal Transaksi Jurnal Umum Perkiraan (JUP) (read only).
     * Sumber jurnal: sc_trx.jurnal_hd + sc_trx.jurnal_dt (status POSTED),
     * keterangan diambil dari dokumen asal sc_trx.jup.
     */
    public function laporan_jurnal_transaksi_jup()
    {
        try {

            // =================================================
            // GET DOCNO
            // =================================================

            $docno = trim(
                $this->request->getPost('docno')
            );


            // =================================================
            // VALIDASI
            // =================================================

            if ($docno === '') {

                return $this->response
                    ->setJSON([

                        'status'   => false,

                        'messages' => 'Doc No Jurnal Umum Perkiraan tidak ditemukan',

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

            $query = $this->m_finance
                ->q_laporan_jurnal_transaksi_jup($params);


            $data = $query->getResultArray();


            // =================================================
            // RESPONSE
            // =================================================

            return $this->response
                ->setJSON([

                    'status'   => true,

                    'messages' => 'Data berhasil diambil',

                    'data'     => $data

                ]);

        }
        catch (\Throwable $e) {

            log_message(
                'error',
                'laporan_jurnal_transaksi_jup: '
                . $e->getMessage()
            );


            return $this->response
                ->setJSON([

                    'status'   => false,

                    'messages' => $e->getMessage(),

                    'data'     => []

                ]);

        }

    }

    function show_penerimaankb(){
        $module = 'Penerimaan Kas/Bank';
        $table = 'sc_trx.penerimaankb';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.penerimaankb');

        /* LOG AKTIVITAS : CETAK PENERIMAAN KAS/BANK (I.K.B.2) */
        if (is_string($docno) && trim($docno) !== '') {
            $logItems = $this->financeLogItems('sc_trx.penerimaankb_dtl', $docno);
            $logData  = array_merge(
                $this->financeLogHeader('sc_trx.penerimaankb', $docno),
                $this->financeLogTotals($logItems)
            );

            $logData['docno']       = $docno;
            $logData['jumlah_item'] = count($logItems);
            $logData['items']       = $logItems;
            $logData['mode']        = 'CETAK PENERIMAAN KAS/BANK';

            $this->financeLogWrite($docno, 'P', 'I.K.B.2', $logData);
        }

        //    $builder = $builder
        //         ->where('docno', $docno)
        //         ->update([
        //             'status'=> 'P',
        //             'printby' => $nama,
        //             'printdate' => date('Y-m-d H:i:s')
        //         ]);


        $enc_docno = $this->fiky_encryption->sealed($docno);

        //$enc_docdate= $this->fiky_encryption->sealed($docdate);
        // $enc_idlocation = $this->fiky_encryption->sealed($idlocation);
        // $enc_idgroup = $this->fiky_encryption->sealed($idgroup);
        // $enc_formheader = $this->fiky_encryption->sealed($formheader);

        $title = " Bukti Jurnal";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("ka/finance/api_penerimaankb/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_penerimaankb.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno);
    }

    function api_penerimaankb(){
        $nama = trim($this->session->get('nama'));

        $dtlbranch = $this->m_global->q_master_branch()->getRowArray();
        $branch = strtoupper(trim($dtlbranch['branch']));
        $docno=trim($this->fiky_encryption->unseal($this->request->getGet('enc_docno')));
        //$docdate=trim($this->fiky_encryption->unseal($this->request->getGet('enc_docdate')));
        // $idlocation=trim($this->fiky_encryption->unseal($this->request->getGet('enc_idlocation')));
        // $idgroup=trim($this->fiky_encryption->unseal($this->request->getGet('enc_idgroup')));
        //$docno=trim($this->request->getGet('enc_docno'));

        // $ddate = explode(' - ',$docdate);
        // $tgl1 = date('Y-m-d',strtotime($ddate[0]));
        // $tgl2 = date('Y-m-d',strtotime($ddate[1]));

        if (empty($docno) or $docno==='') {
            $param_brg = "";
        } else {
            $param_brg = " and docno='$docno'";
        }

        // //idgroup
        // if (!empty($idgroup)) {
        //     $param_group=" and idgroup='$idgroup'";
        // } else {  $param_group=""; }


        $databranch = $this->m_global->q_master_branch();
        $param=" and docno='$docno'";
        $datamst = $this->m_finance->q_penerimaankb_master($param);
        $datadtl = $this->m_finance->q_penerimaankb_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {


            // // 🔹 Ambil nmcustomer berdasarkan kdcustomer
            $kdcustomer = trim($detail->kdcustomer);

            $customer = $this->db->query("
                SELECT nmcustomer 
                FROM sc_mst.customer 
                WHERE TRIM(kdcustomer) = ?
                LIMIT 1
            ", [$kdcustomer])->getRow();

            // 🔹 Set ke object detail
            $detail->nmcustomerdata = $customer->nmcustomer ?? '';
            $nilai = $detail->total; // dari database

            $data['total'] = $nilai;
            $data['total_terbilang'] = strtoupper($this->terbilang($nilai));
            $detail->terbilang = $data['total_terbilang'];


            $currcode = trim($detail->currcode);

            $currency = $this->db->query("
                SELECT currname 
                FROM sc_mst.currency 
                WHERE TRIM(currcode) = ?
                LIMIT 1
            ", [$currcode])->getRow();

            $cleanedCurrname = $currency->currname ?? '';
            $cleanedCurrname = str_replace('(LUAR NEGERI)', '', $cleanedCurrname);
            $cleanedCurrname = trim($cleanedCurrname);

            $detail->currname = $cleanedCurrname;

            $prkkas = trim($detail->prkkas);
            $coa = $this->db->query("
                SELECT nmcoa 
                FROM sc_mst.coa 
                WHERE TRIM(idcoa) = ?
                LIMIT 1
            ", [$prkkas])->getRow();

            if ($coa !== null) {
                $cleanedPrkkas = trim($coa->nmcoa);
            } else {
                $cleanedPrkkas = '';
            }

            $detail->perkkasname = $cleanedPrkkas;


            $detail->namauser = $nama;

        }

        $detailRows = $datadtl->getResultArray();

        // minimum row yang ingin ditampilkan
        $minRow = 20;

        // hitung kekurangan
        $kurang = $minRow - count($detailRows);

        // =========================
        // DATA ASLI = dummy 0
        // =========================
        foreach ($detailRows as &$row) {
            $row['dummy'] = 0;
        }

        // =========================
        // TAMBAHKAN ROW KOSONG
        // =========================
        if ($kurang > 0) {

            for ($i = 0; $i < $kurang; $i++) {

                $detailRows[] = [

                    // penanda row kosong
                    'dummy'        => 1,

                    // field existing
                    'idcoa'        => '',
                    'nobukti'      => '',
                    'remarks'   => '',
                    'dk'        => '',
                    'kredit'       => '',
                    'nilai'        => ''

                ];
            }
        }

        header("Content-Type: text/json");
        return json_encode(
            array(

                'info' => array([
                    //'date1' => date('d-m-Y',strtotime($tgl1)),
                    //'date2' => date('d-m-Y',strtotime($tgl2)),
                    'date1' => date('d-m-Y'),
                    'date2' => date('d-m-Y'),
                    'datenow' => date('d-m-Y'),
                    'userid' => $nama,
                    'param' => $param,

                ]
                ),
                'branch' => $databranch->getResult(),
                'master' => $datamst->getResult(),
                'detail' => $detailRows,
            ), JSON_PRETTY_PRINT);
    }





    // ============== PENGELUARAN KAS BANK ====================================

    public function pengeluarankb()
    {
        $data['title']="Pengeluaran Kas/Bank";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.K.B.3'; $versirelease='I.K.B.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.K.B.3'";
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
        $dtl = $this->m_finance->q_pengeluarankb_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('ka/finance/clearfinalPengeluaranKB');
            $urlnext = base_url('ka/finance/addPengeluaranKB');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.K.B.3';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('finance/finance/v_list_pengeluarankb',$data);
    }

    function detailPengeluaranKB()
    {
        /* Penambahan Squence */
        $data['title']="Detail Pengeluaran Kas/Bank";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('ka/finance/pengeluarankb'));
        }
        $kodemenu='I.K.B.3'; $versirelease='I.K.B.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.K.B.3'";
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
        $data['dtldata'] = $this->m_finance->q_pengeluarankb_master($param)->getRowArray();

        $deleteState = $this->pengeluaranKBDeleteState(
            is_array($data['dtldata']) ? $data['dtldata'] : [],
            $nama
        );
        $data['isPemohon'] = $deleteState['isPemohon'];
        $data['canDelete'] = $deleteState['canDelete'];
        $data['deleteBlockedReason'] = $deleteState['blockedReason'];

        return $this->template->render('finance/finance/v_detail_pengeluarankb',$data);
    }


    /**
     * Status boleh-tidaknya hapus transaksi Pengeluaran Kas/Bank.
     * Syarat: user login adalah pemohon/penginput dan periode dokumen belum TUTUP.
     *
     * @return array{isPemohon:bool, canDelete:bool, periode:string, blockedReason:string}
     */
    private function pengeluaranKBDeleteState(array $header, string $nama): array
    {
        if (empty($header)) {
            return [
                'isPemohon'     => false,
                'canDelete'     => false,
                'periode'       => '',
                'blockedReason' => 'Data transaksi tidak ditemukan.',
            ];
        }

        /* Identitas user login: username (nama), NIK, dan user */
        $identitas = [];
        foreach ([
            $nama,
            (string) $this->session->get('nik'),
            (string) $this->session->get('user'),
        ] as $id) {
            $id = strtoupper(trim($id));
            if ($id !== '') {
                $identitas[$id] = true;
            }
        }

        $pemohon = strtoupper(trim((string) ($header['pemohon'] ?? '')));
        $inputby = strtoupper(trim((string) ($header['inputby'] ?? '')));

        $state = [
            'isPemohon'     => false,
            'canDelete'     => false,
            'periode'       => '',
            'blockedReason' => '',
        ];

        $cocokPemohon = ($pemohon !== '' && isset($identitas[$pemohon]))
            || ($inputby !== '' && isset($identitas[$inputby]));

        if (empty($identitas) || !$cocokPemohon) {
            $state['blockedReason'] = 'Hanya user pemohon/penginput transaksi ini yang dapat menghapus.';
            return $state;
        }

        $state['isPemohon'] = true;

        $role = trim((string) $this->session->get('roleid'));
        $akses = $this->m_role->detail_user_akses($role, 'I.K.B.3')->getRowArray();

        if (!isset($akses['a_delete']) || trim((string) $akses['a_delete']) !== 't') {
            $state['blockedReason'] = 'Role Anda tidak memiliki hak hapus (a_delete) untuk menu I.K.B.3.';
            return $state;
        }

        $docdate = trim((string) ($header['docdate'] ?? ''));
        $tsDoc = $docdate !== '' ? strtotime(str_replace('/', '-', $docdate)) : false;

        if ($tsDoc === false) {
            $state['blockedReason'] = 'Tanggal dokumen tidak valid sehingga periode tidak dapat diperiksa.';
            return $state;
        }

        $state['periode'] = date('ym', $tsDoc);
        $dtlPeriode = $this->m_purchase->q_cek_periode($state['periode'])->getRowArray();

        if ($dtlPeriode && strtoupper(trim((string) ($dtlPeriode['flagproses'] ?? ''))) === 'TUTUP') {
            $state['blockedReason'] = 'Periode ' . $state['periode'] . ' sudah TUTUP. Transaksi tidak dapat dihapus.';
            return $state;
        }

        $state['canDelete'] = true;

        return $state;
    }



    /**
     * Hapus transaksi Pengeluaran Kas/Bank (header + detail + jurnal terkait).
     * Hanya pemohon/penginput dengan hak a_delete dan periode belum TUTUP.
     */
    public function hapusPengeluaranKB()
    {
        $nama = trim((string) $this->session->get('nama'));
        $redirectList = base_url('ka/finance/pengeluarankb');

        if ($nama === '') {
            return redirect()->to(base_url('login'));
        }

        $raw = trim((string) ($this->request->getPost('docno') ?? ''));

        if ($raw === '') {
            $raw = trim((string) ($this->request->getPost('id') ?? ''));
        }

        $raw = trim(urldecode($raw), " \t\n\r\0\x0B\"'");
        $docno = $raw;

        if ($raw !== '' && strpos($raw, '/') === false && ctype_xdigit($raw) && (strlen($raw) % 2 === 0)) {
            $decoded = @hex2bin($raw);

            if ($decoded !== false && trim($decoded) !== '') {
                $docno = trim($decoded);
            }
        }

        if ($docno === '') {
            return redirect()->to($redirectList)
                ->with('error', 'Nomor dokumen yang akan dihapus tidak valid.');
        }

        $db = $this->db;
        $logData = null;
        $db->transBegin();

        try {
            $header = $db->query(
                'SELECT * FROM sc_trx.pengeluarankb WHERE BTRIM(docno) = BTRIM(?) ORDER BY idurut DESC FOR UPDATE',
                [$docno]
            )->getRowArray();

            if (!$header) {
                throw new \RuntimeException('Transaksi Pengeluaran Kas/Bank ' . $docno . ' tidak ditemukan.');
            }

            $deleteState = $this->pengeluaranKBDeleteState($header, $nama);

            if (!$deleteState['isPemohon'] || $deleteState['blockedReason'] !== '') {
                throw new \RuntimeException($deleteState['blockedReason']);
            }

            $jmlDtl = (int) ($db->query(
                'SELECT COUNT(*) AS n FROM sc_trx.pengeluarankb_dtl WHERE BTRIM(docno) = BTRIM(?)',
                [$docno]
            )->getRowArray()['n'] ?? 0);

            if ($jmlDtl === 0) {
                throw new \RuntimeException('Detail transaksi kosong, tidak ada yang bisa dihapus.');
            }

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM HAPUS PERMANEN) */
            $logItems = $this->financeLogItems('sc_trx.pengeluarankb_dtl', $docno);
            $logData  = array_merge(
                $this->financeLogFilterHeaderRow($header),
                $this->financeLogTotals($logItems)
            );

            $logData['docno']       = $docno;
            $logData['jumlah_item'] = count($logItems);
            $logData['items']       = $logItems;
            $logData['mode']        = 'HAPUS TRANSAKSI PENGELUARAN KAS/BANK';

            // Jurnal penggunaan hasil finalisasi.
            $db->query('DELETE FROM sc_trx.jurnal_hd_penggunaan WHERE BTRIM(docno) = BTRIM(?)', [$docno]);

            // Detail dihapus lebih dulu: trigger detail menghapus transaction_dt (BANKOT).
            $db->query('DELETE FROM sc_trx.pengeluarankb_dtl WHERE BTRIM(docno) = BTRIM(?)', [$docno]);

            // Sisa jejak transaksi (jika ada baris detail yang sudah tidak lengkap).
            $db->query(
                "DELETE FROM sc_trx.transaction_dt WHERE BTRIM(docno) = BTRIM(?) AND BTRIM(doctype) = 'PENGELUARANKB'",
                [$docno]
            );

            // Jurnal akuntansi dokumen (jurnal_hd + jurnal_dt), termasuk baris
            // CANCELLED hasil reversal agar tidak tampil di laporan jurnal.
            $db->query(
                'DELETE FROM sc_trx.jurnal_dt WHERE jurnal_id IN (
                    SELECT id FROM sc_trx.jurnal_hd
                    WHERE BTRIM(docno) = BTRIM(?) AND UPPER(BTRIM(doctype)) = ?
                 )',
                [$docno, 'PENGELUARANKB']
            );
            $db->query(
                'DELETE FROM sc_trx.jurnal_hd WHERE BTRIM(docno) = BTRIM(?) AND UPPER(BTRIM(doctype)) = ?',
                [$docno, 'PENGELUARANKB']
            );

            // Bersihkan draft staging bila masih ada.
            $db->query('DELETE FROM sc_tmp.pengeluarankb_dtl WHERE BTRIM(docno) = BTRIM(?)', [$docno]);
            $db->query('DELETE FROM sc_tmp.pengeluarankb WHERE BTRIM(docno) = BTRIM(?)', [$docno]);

            $db->query('DELETE FROM sc_trx.pengeluarankb WHERE BTRIM(docno) = BTRIM(?)', [$docno]);

            if (!$db->transStatus()) {
                throw new \RuntimeException('Gagal menghapus transaksi Pengeluaran Kas/Bank.');
            }

            $db->transCommit();

            /* LOG AKTIVITAS : HAPUS TRANSAKSI PENGELUARAN KAS/BANK (I.K.B.3) */
            if ($logData !== null) {
                $this->financeLogWrite($docno, 'D', 'I.K.B.3', $logData);
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'hapusPengeluaranKB [' . $docno . '] : ' . $e->getMessage());

            return redirect()->to($redirectList)
                ->with('error', 'Hapus transaksi gagal: ' . $e->getMessage());
        }

        return redirect()->to($redirectList)
            ->with('success', 'Transaksi Pengeluaran Kas/Bank ' . $docno . ' berhasil dihapus.');
    }


    public function list_pengeluarankb()
    {
        $list = $this->m_finance->get_t_front_pengeluarankb_view();
        $data = array();

        $no = (int) ($_POST['start'] ?? 0);

        $kmenu = 'I.K.B.3';
        $nama  = trim($this->session->get('nama'));
        $role  = trim($this->session->get('roleid'));

        $akses = $this->m_role
            ->detail_user_akses($role, $kmenu)
            ->getRowArray();

        $canUpdate = isset($akses['a_update'])
            && trim($akses['a_update']) === 't';

        $canPrint = isset($akses['a_report'])
            && trim($akses['a_report']) === 't';

        $canView = isset($akses['a_view'])
            && trim($akses['a_view']) === 't';

        foreach ($list as $lm) {
            $no++;

            $row = array();

            $status = strtoupper(trim(
                $lm->status_desc ?? $lm->status ?? ''
            ));

            $docno = trim($lm->docno ?? '');
            $docnoHex = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn = '';
            $dropdownMenu = '';

            // =====================================
            // TOMBOL BERDASARKAN HAK AKSES
            // =====================================
            if (
                $canUpdate &&
                $status !== 'REVISION/EDITING' &&
                $status !== 'APPROVED' &&
                $status !== 'CETAK/PRINT'
            ) {
                $updateBtn =
                    '<a class="dropdown-item bg-warning"
                    href="' . base_url('ka/finance/updatePengeluaranKB')
                    . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                    onclick="return confirm('
                    . htmlspecialchars(
                        json_encode(
                            'Update Pengeluaran Kas/Bank: ' . $docno
                        ),
                        ENT_QUOTES,
                        'UTF-8'
                    )
                    . ')">
                    <i class="fa fa-edit"></i>
                    Update Pengeluaran Kas/Bank
                </a>';
            }

            if ($canView) {
                $detailBtn =
                    '<a class="dropdown-item"
                    style="background-color:#3badf6;"
                    href="' . base_url('ka/finance/detailPengeluaranKB')
                    . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">
                    <i class="fa fa-eye"></i>
                    Detail Pengeluaran Kas/Bank
                </a>';
            }

            if ($canPrint) {
                $printBtn =
                    '<a class="dropdown-item"
                    style="background-color:#00ff8e;"
                    href="' . base_url('ka/finance/show_pengeluarankb')
                    . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">
                    <i class="fa fa-print"></i>
                    Preview Pengeluaran Kas/Bank
                </a>';
            }

            // =====================================
            // MENU DROPDOWN
            // =====================================
            if ($status === 'CETAK/PRINT') {
                if ($canView) {
                    $dropdownMenu .= $detailBtn;
                }

                if ($canPrint) {
                    $dropdownMenu .= $printBtn;
                }
            } else {
                if ($canUpdate) {
                    $dropdownMenu .= $updateBtn;
                }

                if ($canPrint) {
                    $dropdownMenu .= $printBtn;
                }

                if ($canView) {
                    $dropdownMenu .= $detailBtn;
                }
            }

            if ($dropdownMenu !== '') {
                $dropdownMenu =
                    '<div class="dropdown">
                    <button class="btn btn-primary btn-sm dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="fa fa-bars"></i>
                    </button>
                    <div class="dropdown-menu">'
                    . $dropdownMenu .
                    '</div>
                </div>';
            }

            // =====================================
            // BADGE STATUS
            // =====================================
            switch ($status) {
                case 'DRAFT':
                    $badgeClass = 'badge-secondary';
                    break;

                case 'REVISION/EDITING':
                    $badgeClass = 'badge-warning';
                    break;

                case 'FINAL USER':
                    $badgeClass = 'badge-info';
                    break;

                case 'CETAK/PRINT':
                    $badgeClass = 'badge-success';
                    break;

                default:
                    $badgeClass = 'badge-primary';
                    break;
            }

            // =====================================
            // DATA ROW
            // Urutan harus sama dengan header HTML
            // =====================================
            $row[] = $no;
            $row[] = $dropdownMenu;
            $row[] = $lm->docno ?? '';
            $row[] = !empty($lm->docdate)
                ? date('d-m-Y', strtotime(trim($lm->docdate)))
                : '';

            $row[] = $lm->kdsupplier ?? '';
            $row[] = $lm->nmsuppliernew ?? '';
            $row[] = $lm->alamatsupplier ?? '';
            $row[] = $lm->nmkota ?? '';
            $row[] = $lm->currcode ?? '';
            $row[] = ($lm->kurs === null || trim((string) $lm->kurs) === '')
                ? ''
                : number_format((float) $lm->kurs, 2, '.', ',');
            $row[] = $lm->prkkas ?? '';
            $row[] = $lm->nmcoa ?? '';
            $row[] = ($lm->total === null || trim((string) $lm->total) === '')
                ? ''
                : number_format((float) $lm->total, 2, '.', ',');
            $row[] = $lm->keterangan ?? '';
            $row[] = $lm->nmbranch ?? '';

            $row[] =
                '<div class="text-center">
                <span class="badge ' . $badgeClass . ' w-100">'
                . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') .
                '</span>
            </div>';

            $data[] = $row;
        }

        // =====================================
        // RESPONS DATATABLES
        // =====================================
        $output = array(
            'draw' => (int) ($_POST['draw'] ?? 0),
            'recordsTotal' =>
                $this->m_finance->t_front_pengeluarankb_view_count_all(),
            'recordsFiltered' =>
                $this->m_finance->t_front_pengeluarankb_view_count_filtered(),
            'data' => $data
        );

        echo $this->fiky_encryption->jDatatable($output);
    }



    function clearEntryPengeluaranKB()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_finance->q_pengeluarankb_master_temp($param);
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('ka/finance/pp'));
        // }
        $tmpRow = $dtl->getRowArray();
        $status = trim((string) ($tmpRow['status'] ?? ''));
        $builder = $this->db->table('sc_tmp.pengeluarankb');
        $builder_dtl = $this->db->table('sc_tmp.pengeluarankb_dtl');

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM CLEAR / BATAL) */
        $logDocno  = trim((string) ($tmpRow['docno'] ?? ''));
        $logHeader = $logDocno !== '' ? $this->financeLogHeader('sc_tmp.pengeluarankb', $logDocno) : array();
        $logItems  = $logDocno !== '' ? $this->financeLogItems('sc_tmp.pengeluarankb_dtl', $logDocno) : array();

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $deleted = $builder->where('inputby',$nama)->delete();

            /* LOG AKTIVITAS : HAPUS DRAFT PENGELUARAN KAS/BANK (I.K.B.3) */
            if ($deleted && $logDocno !== '') {
                $logData = array_merge($logHeader, $this->financeLogTotals($logItems));
                $logData['docno']       = $logDocno;
                $logData['jumlah_item'] = count($logItems);
                $logData['items']       = $logItems;
                $logData['mode']        = 'HAPUS DRAFT PENGELUARAN KAS/BANK';

                $this->financeLogWrite($logDocno, 'D', 'I.K.B.3', $logData);
            }

            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('ka/finance/pengeluarankb'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                /* LOG AKTIVITAS : BATAL DRAFT PENGELUARAN KAS/BANK (I.K.B.3) */
                if ($logDocno !== '') {
                    $logData = array_merge($logHeader, $this->financeLogTotals($logItems));
                    $logData['docno']       = $logDocno;
                    $logData['status']      = 'C';
                    $logData['status_lama'] = 'E';
                    $logData['status_baru'] = 'C';
                    $logData['jumlah_item'] = count($logItems);
                    $logData['items']       = $logItems;
                    $logData['mode']        = 'BATAL DRAFT PENGELUARAN KAS/BANK';

                    $this->financeLogWrite($logDocno, 'C', 'I.K.B.3', $logData);
                }

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('ka/finance/pengeluarankb'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('ka/finance/pengeluarankb'));
        }

    }

    function addPengeluaranKB()
    {
        /* Penambahan Squence */
        $data['title']="Input Pengeluaran Kas/Bank";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.K.B.3'; $versirelease='I.K.B.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.K.B.3'";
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
        $data['mst'] = $this->m_finance->q_pengeluarankb_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_finance->q_pengeluarankb_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('finance/finance/v_add_pengeluarankb',$data);
    }


    public function getBranchInfoPengeluaranKB()
    {
        // ==========================================
        // AMBIL ID BRANCH
        // ==========================================
        $idbranch = trim((string) $this->request->getGet('idbranch'));

        // ==========================================
        // VALIDASI
        // ==========================================
        if ($idbranch === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Branch wajib dipilih.'
            ]);
        }

        // ==========================================
        // AMBIL DATA BRANCH
        // ==========================================
        $row = $this->db
            ->table('sc_mst.branchjob')
            ->select('idbranch, nmbranch')
            ->where('idbranch', $idbranch)
            ->get()
            ->getRowArray();

        // ==========================================
        // CEK BRANCH
        // ==========================================
        if (!$row) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cabang tidak ditemukan.'
            ]);
        }

        // ==========================================
        // MAPPING NAMA BRANCH
        // ==========================================
        $map = [
            'PT JATIM TAMAN STEEL MFG' => 'PT',
            'PLANT I'                  => 'PA',
            'PLANT II'                 => 'PB',
        ];

        $nmbranch   = trim((string) $row['nmbranch']);
        $kodeSuffix = $map[$nmbranch] ?? '';

        // ==========================================
        // CEK MAPPING
        // ==========================================
        if ($kodeSuffix === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Mapping cabang belum diset.'
            ]);
        }

        // ==========================================
        // AMBIL KONFIGURASI
        // ==========================================
        // $konfigurasi = $this->db
        //     ->table('sc_mst.konfigurasi')
        //     ->get()
        //     ->getResultArray();

        // ==========================================
        // AMBIL KONFIGURASI UMUM
        // ==========================================
        $konfigurasiUmum = $this->db
            ->table('sc_mst.konfigurasi_umum')
            ->get()
            ->getResultArray();

        // ==========================================
        // LOGIN DATE
        // ==========================================
        $logindate = trim((string) $this->session->get('logindate'));

        // ==========================================
        // FORMAT INFIX
        // ==========================================
        $infix = '';

        if ($logindate !== '') {
            $infix = date('ym', strtotime($logindate));
        }

        // Karena hanya 1 row, ambil index ke-0
        $prefix = trim($konfigurasiUmum[0]['kaskeluar']) ?? '';
        $currcode = $konfigurasiUmum[0]['currcode'] ?? '';
        $idtax = $konfigurasiUmum[0]['idtax'] ?? '';

        // ==========================================
        // RESPONSE
        // ==========================================
        return $this->response->setJSON([
            'success' => true,

            // BRANCH
            'idbranch'    => trim($row['idbranch']),
            'nmbranch'    => $nmbranch,
            'kode_suffix' => $kodeSuffix,
            'infix'     => $infix,

            // PERIODE
            'logindate' => $logindate,
            'prefix'        => $prefix,
            'konfigurasi_umum' => $konfigurasiUmum,
            'currcode'      => $currcode,
            'idtax'         => $idtax,
            // KONFIGURASI
            // 'konfigurasi' => $konfigurasi,
        ]);
    }

    public function getNextSuffixPengeluaranKB()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.pengeluarankb')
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

    public function initPengeluaranKBHeader()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User login tidak ditemukan.'
            ]);
        }

        // =========================================================
        // AMBIL DATA HEADER DARI POST
        // =========================================================
        $docno         = strtoupper(trim((string) $this->request->getPost('docno')));
        $docdate       = trim((string) $this->request->getPost('docdate'));
        $cabang        = trim((string) $this->request->getPost('cabang'));
        $pemohon       = $nama;
        $kdsupplier    = trim((string) $this->request->getPost('kdsupplier'));
        $nmsupplier    = trim((string) $this->request->getPost('nmsupplier'));
        $alamatsupplier = trim((string) $this->request->getPost('alamatsupplier'));
        $prkkas        = trim((string) $this->request->getPost('prkkas'));
        $np            = trim((string) $this->request->getPost('np'));
        $jthtempo      = $this->request->getPost('jthtempo');
        $isinclusive   = trim((string) $this->request->getPost('isinclusive'));
        $currcode      = strtoupper(trim((string) $this->request->getPost('currcode')));
        $kurs          = $this->request->getPost('kurs');
        $dpp           = $this->request->getPost('dpp');
        $jumlahpajak   = $this->request->getPost('jumlahpajak');
        $total         = $this->request->getPost('total');
        $keterangan    = trim((string) $this->request->getPost('keterangan'));
        $balance       = $this->request->getPost('balance');
        $docnotmp      = trim((string) $this->request->getPost('docnotmp'));

        // =========================================================
        // VALIDASI HEADER MINIMAL
        // =========================================================
        if ($docno === '' || $docdate === '' || $cabang === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor dokumen, tanggal, dan cabang wajib diisi.'
            ]);
        }

        // Perkiraan Kas/Bank wajib dipilih sebelum header disimpan.
        if ($prkkas === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Perkiraan Kas/Bank wajib diisi.'
            ]);
        }
        // =========================================================
        // CEK DOCNO SUDAH DIGUNAKAN DI TRANSAKSI DETAIL
        // =========================================================
        $docnoTrx = $this->db
            ->table('sc_trx.pengeluarankb')
            ->where('docno', $docno)
            ->countAllResults();

        if ($docnoTrx > 0) {
            return $this->response->setJSON([
                'success' => false,
                'reload'  => false,
                'message' => 'Nomor dokumen ' . $docno .
                    ' sudah digunakan pada transaksi detail. Input header ditolak.'
            ]);
        }
        // =========================================================
        // KONVERSI ANGKA
        // =========================================================
        $toNumber = static function ($value, $default = 0) {
            if ($value === null || trim((string) $value) === '') {
                return $default;
            }

            return (float) str_replace(',', '', (string) $value);
        };

        $jthtempo    = $toNumber($jthtempo);
        $kurs        = $toNumber($kurs, 1);
        $dpp         = $toNumber($dpp);
        $jumlahpajak = $toNumber($jumlahpajak);
        $total       = $toNumber($total);
        $balance     = $toNumber($balance);

        // Nilai header (yang harus dialokasikan) disimpan pada dpp.
        // Kompatibilitas: input lama hanya mengirim total.
        if ($dpp <= 0 && $total > 0) {
            $dpp = $total;
        }

        // =========================================================
// CEK HEADER TEMP MILIK USER
// =========================================================
        $builder = $this->db->table('sc_tmp.pengeluarankb');

        $existing = $builder
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->where('status', 'E')
            ->get()
            ->getRowArray();

// =========================================================
// DATA HEADER
// =========================================================
        $data = [
            'docdate'        => $docdate,
            'cabang'         => $cabang,
            'pemohon'        => $pemohon,
            'kdsupplier'     => $kdsupplier,
            'nmsupplier'     => $nmsupplier,
            'alamatsupplier' => $alamatsupplier,
            'prkkas'         => $prkkas,
            'np'             => $np,
            'jthtempo'       => $jthtempo,
            'isinclusive'    => $isinclusive,
            'currcode'       => $currcode !== '' ? $currcode : 'IDR',
            'kurs'           => $kurs,
            'dpp'            => $dpp,
            'jumlahpajak'    => $jumlahpajak,
            'total'          => $total,
            'keterangan'     => $keterangan,
            'balance'        => $balance,
            'inputdate'      => date('Y-m-d H:i:s'),
            'docnotmp'       => $docnotmp !== '' ? $docnotmp : null
        ];

        try {
            if ($existing) {
                // =====================================================
                // UPDATE HEADER TEMPORARY YANG SUDAH ADA
                // =====================================================
                $idurut = $existing['idurut'];

                $updated = $this->db
                    ->table('sc_tmp.pengeluarankb')
                    ->where('idurut', $idurut)
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update($data);

                if (!$updated && $this->db->error()['code'] != 0) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Gagal memperbarui header temporary.'
                    ]);
                }

                $this->recalcPengeluaranKBBalance($docno, $nama);

                return $this->response->setJSON([
                    'success' => true,
                    'reload'  => false,
                    'message' => 'Header temporary berhasil diperbarui.',
                    'data'    => [
                        'idurut' => $idurut,
                        'docno'  => $docno
                    ]
                ]);
            }

            // =========================================================
            // INSERT HEADER TEMPORARY BARU
            // =========================================================
            $data['docno']     = $docno;
            $data['status']    = 'E';
            $data['inputby']   = $nama;

            $inserted = $this->db
                ->table('sc_tmp.pengeluarankb')
                ->insert($data);

            if (!$inserted) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan header temporary.'
                ]);
            }

            $idurut = $this->db->insertID();

            $this->recalcPengeluaranKBBalance($docno, $nama);

            return $this->response->setJSON([
                'success' => true,
                'reload'  => true,
                'message' => 'Header temporary berhasil disimpan.',
                'data'    => [
                    'idurut' => $idurut,
                    'docno'  => $docno
                ]
            ]);

        } catch (\Throwable $e) {
            log_message('error', 'initPengeluaranKBHeader: ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan header.'
            ]);
        }
    }

    /* TANDA TERIMA LOAD LPB */

    public function tarikPenerimaanBarangSupplier()
    {
        $docno      = strtoupper(trim($this->request->getPost('docno')));
        $kdsupplier = strtoupper(trim($this->request->getPost('kdsupplier')));
        $nama = trim(
            (string) $this->session->get('nama')
        );

        if ($docno == '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Nomor Tanda Terima belum tersedia.'
            ]);
        }

        if ($kdsupplier == '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Supplier belum dipilih.'
            ]);
        }

        /*
         * Perkiraan Kas/Bank wajib terisi sebelum detail ditarik.
         * Tanpa prkkas, header temporary akan tersimpan kosong dan
         * finalisasi gagal.
         */
        $prkkas = strtoupper(trim((string) $this->request->getPost('prkkas')));

        if ($prkkas === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Perkiraan Kas/Bank pada header wajib diisi sebelum menarik detail.'
            ]);
        }

        /*
         * Header temporary wajib ada sebelum detail ditarik, agar finalisasi
         * tidak gagal dengan pesan "tidak ditemukan atau bukan milik user".
         */
        $idurut = $this->ensurePengeluaranKBHeader(
            $docno,
            $nama,
            [
                'docdate'       => $this->request->getPost('docdate'),
                'cabang'        => $this->request->getPost('cabang'),
                'kdsupplier'    => $kdsupplier,
                'nmsupplier'    => $this->request->getPost('nmsupplier'),
                'alamatsupplier' => $this->request->getPost('alamatsupplier'),
                'prkkas'        => $this->request->getPost('prkkas'),
                'nmprkkas'      => $this->request->getPost('nmprkkas'),
                'currcode'      => $this->request->getPost('currcode'),
                'kurs'          => $this->request->getPost('kurs'),
                'dpp'           => $this->request->getPost('dpp'),
            ]
        );

        if (!$idurut) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Header Pengeluaran Kas/Bank gagal disiapkan. Silakan login kembali.'
            ]);
        }

        /*
         * Relasi:
         *
         * jurnal_dt.source_uniqueid
         *          =
         * transaction_dt.uniqueid
         *
         * Yang diambil hanya jurnal_dt.kredit.
         *
         * Summary:
         * 1 LPB + 1 COA = 1 baris
         *
         * Keterangan diambil dari transaction_dt.namabarang
         * dan digabung menggunakan " / ".
         */


        $sql = "SELECT
    TRIM(jd.ref_docno)   AS nobukti,
    TRIM(jd.idcoa)       AS noperkiraan,
    TRIM(td.kdsupplier)  AS kdsupplier,
    TRIM(td.nsupplier)   AS nmsupplier,
    STRING_AGG(
        DISTINCT NULLIF(TRIM(td.namabarang), ''),
        ' / '
        ORDER BY NULLIF(TRIM(td.namabarang), '')
    ) AS keterangan,
    SUM(COALESCE(jd.kredit, 0))
      - COALESCE(MAX(penggunaan.total_digunakan), 0) AS nilai
FROM sc_trx.jurnal_dt jd
INNER JOIN sc_trx.jurnal_hd jh
    ON jh.id = jd.jurnal_id
INNER JOIN sc_trx.transaction_dt td
    ON TRIM(td.uniqueid) = TRIM(jd.source_uniqueid)
LEFT JOIN (
    SELECT
        TRIM(nobukti)     AS nobukti,
        TRIM(noperkiraan) AS noperkiraan,
        SUM(COALESCE(nilai, 0)) AS total_digunakan
    FROM sc_trx.jurnal_hd_penggunaan
    GROUP BY
        TRIM(nobukti),
        TRIM(noperkiraan)
) penggunaan
    ON  penggunaan.nobukti     = TRIM(jd.ref_docno)
    AND penggunaan.noperkiraan = TRIM(jd.idcoa)
WHERE TRIM(td.journal_type) = 'GRNREC'
  AND TRIM(td.kdsupplier)   = ?
  AND COALESCE(jd.kredit, 0) > 0
  AND TRIM(jh.status)       = 'POSTED'
  AND TRIM(jd.status)       = 'POSTED'
GROUP BY
    TRIM(jd.ref_docno),
    TRIM(jd.idcoa),
    TRIM(td.kdsupplier),
    TRIM(td.nsupplier),
    penggunaan.total_digunakan
HAVING
    SUM(COALESCE(jd.kredit, 0))
      - COALESCE(MAX(penggunaan.total_digunakan), 0) > 0
ORDER BY
    TRIM(jd.ref_docno),
    TRIM(jd.idcoa); ";

        $rows = $this->db->query($sql, [$kdsupplier])->getResultArray();

        /*
         * Lengkapi dengan baris Daftar Hutang (sc_trx.ap_hd) yang masih
         * memiliki sisa, termasuk SALDO AWAL (source_doctype = 'OPENING_AP')
         * yang tidak memiliki jurnal GRNREC. Tanpa langkah ini hutang saldo
         * awal tidak pernah bisa dilunasi melalui Pengeluaran Kas/Bank.
         */
        $perluCoa     = array();
        $dokumenAda   = array();

        foreach ($rows as $rowAwal) {
            $dokumenAda[trim((string) $rowAwal['nobukti'])] = true;
        }

        foreach ($this->tarikHutangSaldoAwalRows($kdsupplier) as $rowHutang) {
            $nobukti = trim((string) ($rowHutang['nobukti'] ?? ''));
            $coa     = trim((string) ($rowHutang['noperkiraan'] ?? ''));

            if ($nobukti === '') {
                continue;
            }

            /*
             * Dokumen yang sudah ditarik dari jurnal GRNREC tidak boleh
             * ditambahkan lagi (bisa dobel alokasi), meskipun COA-nya berbeda.
             */
            if (isset($dokumenAda[$nobukti])) {
                continue;
            }

            /*
             * sc_tmp.pengeluarankb_dtl.nobukti dan
             * sc_trx.jurnal_hd_penggunaan.nobukti bertipe character(30).
             */
            if (strlen($nobukti) > 30) {
                $perluCoa[] = $nobukti . ' (no bukti melebihi 30 karakter)';
                continue;
            }

            /*
             * sc_trx.ap_hd tidak menyimpan COA. Baris tanpa COA tidak dapat
             * dibukukan sebagai pelunasan hutang, jadi dilewati dan
             * dilaporkan ke layar.
             */
            if ($coa === '') {
                $perluCoa[] = $nobukti . ' (COA hutang tidak tersedia)';
                continue;
            }

            $dokumenAda[$nobukti] = true;

            $rows[] = array(
                'nobukti'     => $nobukti,
                'noperkiraan' => $coa,
                'kdsupplier'  => trim((string) ($rowHutang['kdsupplier'] ?? '')),
                'nmsupplier'  => trim((string) ($rowHutang['nmsupplier'] ?? '')),
                'keterangan'  => trim((string) ($rowHutang['keterangan'] ?? '')),
                'nilai'       => (float) ($rowHutang['nilai'] ?? 0),
            );
        }

        /*
         * Tidak ada data penerimaan / hutang yang dapat ditarik
         */
        if (empty($rows)) {
            $pesanKosong = 'Data penerimaan maupun daftar hutang untuk supplier tersebut tidak ada.';

            if (!empty($perluCoa)) {
                $pesanKosong .= ' Dokumen berikut belum dapat ditarik: '
                    . implode(', ', $perluCoa) . '.';
            }

            return $this->response->setJSON([
                'status'    => false,
                'message'   => $pesanKosong,
                'idurut'    => $idurut,
                'docno'     => $docno,
                'perlu_coa' => $perluCoa,
                'data'      => []
            ]);
        }

        $this->db->transBegin();

        try {

            $inserted = 0;
            $skipped  = 0;

            /*
             * Mata uang / kurs header temporary dipakai untuk menghitung
             * nilaiakhir, sama seperti detail yang diinput manual.
             */
            $headerRow = $this->db->table('sc_tmp.pengeluarankb')
                ->select('currcode, kurs')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            $currcode = strtoupper(trim((string) ($headerRow['currcode'] ?? '')));
            $currcode = $currcode !== '' ? $currcode : 'IDR';

            $kurs = (float) ($headerRow['kurs'] ?? 0);
            if ($kurs <= 0) {
                $kurs = 1;
            }

            $coaCache = [];

            foreach ($rows as $row) {

                $nobukti     = trim($row['nobukti']);
                $noperkiraan = trim($row['noperkiraan']);
                $nilai       = (float) $row['nilai'];
                $keterangan  = trim($row['keterangan'] ?? '');

                if ($nobukti === '' || $noperkiraan === '' || $nilai <= 0) {
                    continue;
                }

                /*
                 * 1 Tanda Terima + 1 LPB + 1 COA
                 */
                $idunique = md5(
                    $docno
                    . '|'
                    . $nobukti
                    . '|'
                    . $noperkiraan
                );

                /*
                 * Jangan insert data yang sama dua kali.
                 */
                $cek = $this->db
                    ->table('sc_tmp.pengeluarankb_dtl')
                    ->where('docno', $docno)
                    ->where('nobukti', $nobukti)
                    ->where('idcoa', $noperkiraan)
                    ->countAllResults();

                if ($cek > 0) {
                    $skipped++;
                    continue;
                }

                /*
                 * Nama perkiraan (nmcoa) untuk tampilan detail.
                 */
                if (!array_key_exists($noperkiraan, $coaCache)) {
                    $coaRow = $this->db->query(
                        "SELECT COALESCE(BTRIM(nmcoa::TEXT), '') AS nmcoa
                           FROM sc_mst.coa
                          WHERE BTRIM(idcoa::TEXT) = ?",
                        [$noperkiraan]
                    )->getRowArray();

                    $coaCache[$noperkiraan] = $coaRow ? trim((string) $coaRow['nmcoa']) : '';
                }

                $nilaiakhir = round($nilai * $kurs, 2);

                $this->db
                    ->table('sc_tmp.pengeluarankb_dtl')
                    ->insert([
                        'docno'      => $docno,
                        'nobukti'    => $nobukti,
                        'idcoa'      => $noperkiraan,
                        'nmcoa'      => $coaCache[$noperkiraan],
                        'remarks'    => '(' . $nobukti . ') ' . $keterangan,
                        'dk'         => 'D',
                        'cabang'     => '',
                        'nilai'      => $nilai,
                        'nilaiakhir' => $nilaiakhir,
                        'currcode'   => $currcode,
                        'kurs'       => $kurs,
                        'uniqueid'   => $idunique,
                        'status'     => 'E',
                        'inputby'    => $nama,
                        'inputdate'  => date('Y-m-d H:i:s'),
                        'jurnalref'  => 'YES',
                        'nilai_ref'  => $nilaiakhir,
                    ]);

                $inserted++;
            }

            /* Hitung ulang total & balance header dari seluruh detail. */
            $balance = $this->recalcPengeluaranKBBalance($docno, $nama);

            if ($this->db->transStatus() === false) {
                throw new \Exception(
                    'Gagal menyimpan detail Tanda Terima.'
                );
            }

            $this->db->transCommit();

            /*
             * Semua data sudah pernah ditarik
             */
            if ($inserted == 0) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data penerimaan sudah pernah ditarik.',
                    'data'    => []
                ]);
            }

            /* LOG AKTIVITAS : TARIK PENERIMAAN BARANG SUPPLIER (I.K.B.3) */
            $logItems = $this->financeLogItems('sc_tmp.pengeluarankb_dtl', $docno);
            $logData  = array_merge(
                $this->financeLogHeader('sc_tmp.pengeluarankb', $docno),
                $this->financeLogTotals($logItems)
            );

            $logData['docno']       = $docno;
            $logData['jumlah_item'] = count($logItems);
            $logData['items']       = $logItems;
            $logData['inserted']    = $inserted;
            $logData['skipped']     = $skipped;
            $logData['mode']        = 'TARIK PENERIMAAN BARANG SUPPLIER';

            $this->financeLogWrite($docno, 'U', 'I.K.B.3', $logData);

            return $this->response->setJSON([
                'status'    => true,
                'message'   => 'Penerimaan dan daftar hutang berhasil ditarik.',
                'idurut'    => $idurut,
                'docno'     => $docno,
                'total'     => $balance['total'] ?? 0,
                'inserted'  => $inserted,
                'skipped'   => $skipped,
                'perlu_coa' => $perluCoa,
                'data'      => $rows
            ]);

        } catch (\Throwable $e) {

            $this->db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Baris Daftar Hutang (sc_trx.ap_hd) yang masih memiliki sisa untuk
     * supplier terpilih, termasuk SALDO AWAL (source_doctype 'OPENING_AP')
     * yang tidak memiliki jurnal GRNREC. Read only, tanpa DDL/DML.
     *
     * Sisa hutang dihitung dari pemakaian riil
     * sc_trx.jurnal_hd_penggunaan (sama seperti perhitungan menu Daftar
     * Hutang), bukan hanya dari view sc_trx.v_ap_outstanding.
     *
     * COA hutang tidak tersimpan pada sc_trx.ap_hd. Sumber COA:
     *   1. staging import saldo awal sc_im.ap_opening_hutang.coa_hutang
     *      (baris status 'I' dipertahankan setelah posting),
     *      dicocokkan per ap_uniqueid / target_docno / supplier + mata uang;
     *   2. cadangan: COA hutang yang pernah dipakai melunasi hutang supplier
     *      yang sama pada sc_trx.jurnal_hd_penggunaan.
     *
     * @return array baris: nobukti, noperkiraan, kdsupplier, nmsupplier,
     *               keterangan, nilai, source_doctype
     */
    private function tarikHutangSaldoAwalRows(string $kdsupplier): array
    {
        $kdsupplier = trim($kdsupplier);

        if ($kdsupplier === '') {
            return array();
        }

        $sql = "SELECT
    TRIM(h.source_docno) AS nobukti,
    COALESCE(
        NULLIF(TRIM(COALESCE(s.coa_hutang, '')), ''),
        TRIM(COALESCE(hist.idcoa, ''))
    ) AS noperkiraan,
    TRIM(h.kdsupplier) AS kdsupplier,
    COALESCE(
        NULLIF(TRIM(h.nsupplier), ''),
        TRIM(COALESCE(s.nsupplier, ''))
    ) AS nmsupplier,
    COALESCE(
        NULLIF(TRIM(h.remarks), ''),
        'SALDO AWAL HUTANG'
    ) AS keterangan,
    (h.nilai_hutang - COALESCE(pak.total_dipakai, 0)) AS nilai,
    TRIM(h.source_doctype) AS source_doctype
FROM sc_trx.ap_hd h
LEFT JOIN LATERAL (
    SELECT x.coa_hutang, x.nsupplier
      FROM sc_im.ap_opening_hutang x
     WHERE TRIM(COALESCE(x.coa_hutang, '')) <> ''
       AND (
             TRIM(COALESCE(x.ap_uniqueid, '')) = TRIM(h.ap_uniqueid)
          OR TRIM(COALESCE(x.target_docno, '')) = TRIM(h.source_docno)
          OR (    TRIM(x.kdsupplier) = TRIM(h.kdsupplier)
              AND UPPER(TRIM(x.currcode)) = UPPER(TRIM(h.currcode)) )
           )
     ORDER BY
        CASE WHEN TRIM(COALESCE(x.ap_uniqueid, '')) = TRIM(h.ap_uniqueid)
               OR TRIM(COALESCE(x.target_docno, '')) = TRIM(h.source_docno)
             THEN 0 ELSE 1 END,
        x.idurut DESC
     LIMIT 1
) s ON TRUE
LEFT JOIN LATERAL (
    SELECT u.noperkiraan AS idcoa
      FROM sc_trx.jurnal_hd_penggunaan u
      INNER JOIN sc_trx.ap_hd h2
              ON TRIM(h2.source_docno) = TRIM(u.nobukti)
     WHERE TRIM(h2.kdsupplier) = TRIM(h.kdsupplier)
       AND UPPER(TRIM(COALESCE(u.dk, ''))) = 'D'
       AND TRIM(COALESCE(u.noperkiraan, '')) <> ''
     ORDER BY u.inputdate DESC NULLS LAST
     LIMIT 1
) hist ON TRUE
LEFT JOIN (
    SELECT
        TRIM(u.nobukti) AS nobukti,
        SUM(
            CASE WHEN UPPER(TRIM(COALESCE(u.dk, ''))) = 'K'
                 THEN -COALESCE(u.nilai, 0)
                 ELSE  COALESCE(u.nilai, 0) END
        ) AS total_dipakai
      FROM sc_trx.jurnal_hd_penggunaan u
     WHERE TRIM(COALESCE(u.nobukti, '')) <> ''
       AND UPPER(TRIM(COALESCE(u.status, 'P')))
           NOT IN ('C', 'CANCEL', 'CANCELLED')
     GROUP BY TRIM(u.nobukti)
) pak ON pak.nobukti = TRIM(h.source_docno)
WHERE TRIM(h.kdsupplier) = ?
  AND TRIM(h.status) = 'A'
  AND (h.nilai_hutang - COALESCE(pak.total_dipakai, 0)) > 0
ORDER BY
    TRIM(h.source_docno),
    TRIM(h.source_doctype);";

        try {
            return $this->db->query($sql, [$kdsupplier])->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'tarikHutangSaldoAwalRows: {pesan}', array('pesan' => $e->getMessage()));

            return array();
        }
    }

    /**
     * Pastikan header temporary Pengeluaran Kas/Bank sudah tersimpan untuk
     * user yang sedang login.
     *
     * Tombol Tarik (Penerimaan / Hutang) dapat ditekan sebelum user membuka
     * modal detail. Tanpa header temporary, finalisasi akan gagal dengan
     * pesan "Data Pengeluaran Kas Bank tidak ditemukan atau bukan milik user."
     *
     * @return int|null idurut header temporary
     */
    private function ensurePengeluaranKBHeader($docno, $nama, array $payload = array())
    {
        $docno = strtoupper(trim((string) $docno));
        $nama  = trim((string) $nama);

        if ($docno === '' || $nama === '') {
            return null;
        }

        $existing = $this->db->table('sc_tmp.pengeluarankb')
            ->select('idurut')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->where('status', 'E')
            ->get()
            ->getRowArray();

        if ($existing) {
            /* Perbarui identitas header agar detail hasil tarik konsisten. */
            $update = array();
            $fields = array(
                'cabang',
                'docdate',
                'kdsupplier',
                'nmsupplier',
                'alamatsupplier',
                'prkkas',
                'nmprkkas',
                'currcode',
                'kurs',
            );

            foreach ($fields as $field) {
                if (!array_key_exists($field, $payload)) {
                    continue;
                }

                $value = $payload[$field];

                if (is_string($value) && trim($value) === '') {
                    continue;
                }

                if ($value === null) {
                    continue;
                }

                $update[$field] = $value;
            }

            if (!empty($update)) {
                $update['updateby']   = $nama;
                $update['updatedate'] = date('Y-m-d H:i:s');

                $this->db->table('sc_tmp.pengeluarankb')
                    ->where('idurut', $existing['idurut'])
                    ->update($update);
            }

            return (int) $existing['idurut'];
        }

        $toNumber = static function ($value, $default = 0) {
            if ($value === null || trim((string) $value) === '') {
                return $default;
            }

            return (float) str_replace(',', '', (string) $value);
        };

        $cabang = trim((string) ($payload['cabang'] ?? ''));

        if ($cabang === '' && isset($this->m_global)) {
            try {
                $branchRow = $this->m_global->q_branch()->getRowArray();
                $cabang    = trim((string) ($branchRow['branch'] ?? ''));
            } catch (\Throwable $e) {
                $cabang = '';
            }
        }

        $docdate = trim((string) ($payload['docdate'] ?? ''));
        if ($docdate === '') {
            $docdate = date('Y-m-d');
        }

        $currcode = strtoupper(trim((string) ($payload['currcode'] ?? '')));
        $kurs     = $toNumber($payload['kurs'] ?? 1, 1);
        $dpp      = $toNumber($payload['dpp'] ?? 0);

        /*
         * Header temporary tidak boleh dibuat tanpa Perkiraan Kas/Bank,
         * karena finalisasi akan gagal saat membaca prkkas.
         */
        $prkkas = strtoupper(trim((string) ($payload['prkkas'] ?? '')));

        if ($prkkas === '') {
            return null;
        }

        $insert = array(
            'docno'           => $docno,
            'docdate'         => $docdate,
            'cabang'          => $cabang,
            'pemohon'         => $nama,
            'kdsupplier'      => strtoupper(trim((string) ($payload['kdsupplier'] ?? ''))),
            'nmsupplier'      => trim((string) ($payload['nmsupplier'] ?? '')),
            'alamatsupplier'  => trim((string) ($payload['alamatsupplier'] ?? '')),
            'prkkas'          => trim((string) ($payload['prkkas'] ?? '')),
            'nmprkkas'        => trim((string) ($payload['nmprkkas'] ?? '')),
            'currcode'        => $currcode !== '' ? $currcode : 'IDR',
            'kurs'            => $kurs > 0 ? $kurs : 1,
            'dpp'             => $dpp > 0 ? $dpp : 0,
            'status'          => 'E',
            'inputby'         => $nama,
            'inputdate'       => date('Y-m-d H:i:s'),
        );

        $this->db->table('sc_tmp.pengeluarankb')->insert($insert);

        return (int) $this->db->insertID();
    }

    /**
     * Hitung ulang total & balance header temporary Pengeluaran Kas/Bank
     * dari seluruh baris detail (sc_tmp.pengeluarankb_dtl).
     * Dipakai setelah proses "Tarik Penerimaan Barang Supplier".
     */
    private function recalcPengeluaranKBBalance($docno, $nama = '')
    {
        $docno = trim((string) $docno);

        if ($docno === '') {
            return null;
        }

        $getBalance = $this->db->table('sc_tmp.pengeluarankb_dtl')
            ->select("
                COALESCE(SUM(CASE WHEN UPPER(TRIM(COALESCE(dk,''))) IN ('DEBIT','D','DR') THEN nilai ELSE 0 END),0) AS total_debit,
                COALESCE(SUM(CASE WHEN UPPER(TRIM(COALESCE(dk,''))) IN ('KREDIT','K','CREDIT','CR') THEN nilai ELSE 0 END),0) AS total_kredit
            ")
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $totalDebit  = (float) ($getBalance['total_debit'] ?? 0);
        $totalKredit = (float) ($getBalance['total_kredit'] ?? 0);

        $headerRow = $this->db->table('sc_tmp.pengeluarankb')
            ->select('dpp')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        if (!$headerRow) {
            return null;
        }

        $dpp = (float) ($headerRow['dpp'] ?? 0);

        // total = debit - kredit ; balance = dpp + kredit - debit
        $total   = $totalDebit - $totalKredit;
        $balance = $dpp + $totalKredit - $totalDebit;

        $updateHeader = [
            'total'      => $total,
            'balance'    => $balance,
            'updatedate' => date('Y-m-d H:i:s'),
        ];

        if ($nama !== '') {
            $updateHeader['updateby'] = $nama;
        }

        $this->db->table('sc_tmp.pengeluarankb')
            ->where('docno', $docno)
            ->update($updateHeader);

        return [
            'total'        => $total,
            'balance'      => $balance,
            'total_debit'  => $totalDebit,
            'total_kredit' => $totalKredit,
        ];
    }

    /*
     * =====================================================================
     * TARIK PIUTANG CUSTOMER - PENERIMAAN KAS/BANK
     * =====================================================================
     * Konsep sama dengan tombol "Tarik Pengeluaran Kas Bank" pada Pengeluaran
     * Kas/Bank, perbedaannya:
     *   - Pengeluaran KB menarik HUTANG (AP) supplier dari LPB.
     *   - Penerimaan KB menarik PIUTANG (AR) customer dari dokumen penjualan
     *     (input /sales/postsales/penjualan) yang sudah final (status 'F').
     *
     * Sumber angka = dokumen penjualan, karena modul Penjualan tidak menulis
     * jurnal (sc_trx.jurnal_dt / sc_trx.transaction_dt):
     *   sc_trx.penjualan.total
     *   - sc_trx.penerimaankb_dtl (status 'F', dk KREDIT) yang sudah memakai
     *     piutang tersebut pada dokumen Penerimaan Kas/Bank sebelumnya.
     *
     * COA piutang diambil dari sc_mst.currency.ppiutang sesuai currcode
     * dokumen penjualan.
     * Hasil tarik masuk ke sc_tmp.penerimaankb_dtl dengan dk = 'KREDIT'
     * (meng-kredit piutang karena kas/bank bertambah) dan status 'E'
     * sehingga harus dicentang (checked) dulu oleh user.
     */

    /**
     * Ambil baris sisa piutang customer dari dokumen penjualan yang final.
     */
    private function piutangCustomerRows($kdcustomer, $currcode = '')
    {
        $kdcustomer = strtoupper(trim($kdcustomer));
        $currcode   = strtoupper(trim($currcode));

        if ($kdcustomer === '') {
            return [];
        }

        /*
         * Sumber piutang = dokumen penjualan yang sudah final
         * (sc_trx.penjualan, hasil input /sales/postsales/penjualan).
         *
         * Modul Penjualan tidak menulis jurnal (jurnal_dt / transaction_dt),
         * jadi sisa piutang dihitung dari:
         *   sc_trx.penjualan.total
         *   - nilai yang sudah dipakai dokumen Penerimaan Kas/Bank lain
         *     (sc_trx.penerimaankb_dtl dengan status 'F' dan dk KREDIT)
         *
         * COA piutang diambil dari sc_mst.currency.ppiutang sesuai
         * currcode masing-masing dokumen penjualan.
         */
        $sql = "SELECT
                    TRIM(p.docno)                                            AS nobukti,
                    TRIM(COALESCE(cur.ppiutang, ''))                         AS noperkiraan,
                    COALESCE(TRIM(coa.nmcoa), '')                            AS namaperkiraan,
                    TRIM(p.kdcustomer)                                       AS kdcustomer,
                    COALESCE(TRIM(cust.nmcustomer), '')                      AS nmcustomer,
                    COALESCE(TRIM(p.keterangan), '')                         AS keterangan,
                    TRIM(COALESCE(p.cabang, ''))                             AS cabang,
                    COALESCE(p.total, 0) - COALESCE(used.total_digunakan, 0) AS nilai
                FROM sc_trx.penjualan p
                LEFT JOIN sc_mst.currency cur
                       ON TRIM(cur.currcode) = TRIM(COALESCE(p.currcode, ''))
                LEFT JOIN sc_mst.coa coa
                       ON TRIM(coa.idcoa) = TRIM(COALESCE(cur.ppiutang, ''))
                LEFT JOIN sc_mst.customer cust
                       ON TRIM(cust.kdcustomer) = TRIM(p.kdcustomer)
                LEFT JOIN (
                    SELECT
                        TRIM(nobukti)           AS nobukti,
                        SUM(COALESCE(nilai, 0)) AS total_digunakan
                    FROM sc_trx.penerimaankb_dtl
                    WHERE UPPER(TRIM(COALESCE(dk, ''))) IN ('KREDIT', 'K')
                    GROUP BY TRIM(nobukti)
                ) used
                       ON used.nobukti = TRIM(p.docno)
                WHERE TRIM(COALESCE(p.kdcustomer, '')) = ?
                  AND TRIM(COALESCE(p.status, '')) = 'F'
                  AND COALESCE(TRIM(cur.ppiutang), '') <> ''
                  AND ( ? = '' OR TRIM(COALESCE(p.currcode, '')) = ? )
                  AND COALESCE(p.total, 0) - COALESCE(used.total_digunakan, 0) > 0
                ORDER BY TRIM(p.docno)";

        return $this->db->query($sql, [$kdcustomer, $currcode, $currcode])->getResultArray();
    }

    /**
     * Simpan baris piutang hasil tarik ke detail sementara Penerimaan KB.
     * 1 dokumen + 1 bukti (invoice) + 1 COA = 1 baris, tidak dobel.
     */
    private function insertPiutangCustomerDetail($docno, $rows, $nama)
    {
        $inserted = 0;
        $skipped  = 0;

        // =====================================================
        // MATA UANG / KURS HEADER
        // Dipakai untuk nilaiakhir = nilai x kurs, sama seperti
        // detail yang diinput manual pada Pengeluaran Kas/Bank.
        // =====================================================
        $headerRow = $this->db->table('sc_tmp.penerimaankb')
            ->select('currcode, kurs')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $currcode = strtoupper(trim((string) ($headerRow['currcode'] ?? '')));
        $currcode = $currcode !== '' ? $currcode : 'IDR';

        $kurs = (float) ($headerRow['kurs'] ?? 0);

        if ($kurs <= 0) {
            $kurs = 1;
        }

        foreach ($rows as $row) {
            $nobukti    = trim((string) ($row['nobukti'] ?? ''));
            $idcoa      = trim((string) ($row['noperkiraan'] ?? ''));
            $nilai      = (float) ($row['nilai'] ?? 0);
            $keterangan = trim((string) ($row['keterangan'] ?? ''));
            $nmcoa      = trim((string) ($row['namaperkiraan'] ?? ''));

            if ($idcoa !== '' && $nmcoa === '') {
                $coaRow = $this->db->table('sc_mst.coa')
                    ->select('nmcoa')
                    ->where('idcoa', $idcoa)
                    ->get()
                    ->getRowArray();

                $nmcoa = trim((string) ($coaRow['nmcoa'] ?? ''));
            }

            if ($nobukti === '' || $idcoa === '' || $nilai <= 0) {
                continue;
            }

            $cek = $this->db->table('sc_tmp.penerimaankb_dtl')
                ->where('docno', $docno)
                ->where('nobukti', $nobukti)
                ->where('idcoa', $idcoa)
                ->countAllResults();

            if ($cek > 0) {
                $skipped++;
                continue;
            }

            $nilaiakhir = round($nilai * $kurs, 2);

            $this->db->table('sc_tmp.penerimaankb_dtl')->insert([
                'docno'      => $docno,
                'nobukti'    => $nobukti,
                'idcoa'      => $idcoa,
                'nmcoa'      => $nmcoa,
                'remarks'    => '(' . $nobukti . ') ' . $keterangan,
                'dk'         => 'K',
                'cabang'     => trim((string) ($row['cabang'] ?? '')),
                'nilai'      => $nilai,
                'nilaiakhir' => $nilaiakhir,
                'currcode'   => $currcode,
                'kurs'       => $kurs,
                'jurnalref'  => 'YES',
                'nilai_ref'  => $nilaiakhir,
                'status'     => 'E',
                'inputby'    => $nama,
                'inputdate'  => date('Y-m-d H:i:s'),
                'uniqueid'   => md5($docno . '|' . $nobukti . '|' . $idcoa),
            ]);

            $inserted++;
        }

        return [$inserted, $skipped];
    }

    /**
     * TARIK PIUTANG CUSTOMER (tombol Tarik pada Penerimaan Kas/Bank).
     */
    public function tarikPiutangCustomer()
    {
        $docno      = strtoupper(trim((string) $this->request->getPost('docno')));
        $kdcustomer = strtoupper(trim((string) $this->request->getPost('kdcustomer')));
        $currcode   = strtoupper(trim((string) $this->request->getPost('currcode')));
        $nama       = trim((string) $this->session->get('nama'));

        if ($docno === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Nomor bukti Penerimaan Kas/Bank belum tersedia.'
            ]);
        }

        if ($kdcustomer === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Customer belum dipilih.'
            ]);
        }

        $rows = $this->piutangCustomerRows($kdcustomer, $currcode);

        if (empty($rows)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Tidak ada sisa piutang customer tersebut (dokumen penjualan belum final atau sudah lunas).',
                'data'    => []
            ]);
        }

        $this->db->transBegin();

        try {
            [$inserted, $skipped] = $this->insertPiutangCustomerDetail($docno, $rows, $nama);

            // Hitung ulang total & balance header dari seluruh detail
            $this->recalcPenerimaanKBBalance($docno, $nama);

            if ($this->db->transStatus() === false) {
                throw new \Exception('Gagal menyimpan detail piutang customer.');
            }

            $this->db->transCommit();

            if ($inserted === 0) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data piutang customer sudah pernah ditarik.',
                    'data'    => []
                ]);
            }

            /* LOG AKTIVITAS : TARIK PIUTANG CUSTOMER PENERIMAAN KAS/BANK (I.K.B.2) */
            $logItems = $this->financeLogItems('sc_tmp.penerimaankb_dtl', $docno);
            $logData  = array_merge(
                $this->financeLogHeader('sc_tmp.penerimaankb', $docno),
                $this->financeLogTotals($logItems)
            );

            $logData['docno']       = $docno;
            $logData['jumlah_item'] = count($logItems);
            $logData['items']       = $logItems;
            $logData['inserted']    = $inserted;
            $logData['skipped']     = $skipped;
            $logData['mode']        = 'TARIK PIUTANG CUSTOMER';

            $this->financeLogWrite($docno, 'U', 'I.K.B.2', $logData);

            return $this->response->setJSON([
                'status'   => true,
                'message'  => 'Piutang customer berhasil ditarik.',
                'inserted' => $inserted,
                'skipped'  => $skipped,
                'data'     => $rows
            ]);
        } catch (\Throwable $e) {
            $this->db->rollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * LOOKUP PIUTANG CUSTOMER BERDASARKAN NO. BUKTI (Sumber Dokumen).
     *
     * Sumber data sama dengan ARAP > Transaksi > Daftar Piutang:
     *   sc_trx.ar_hd + sc_trx.ar_allocation
     * COA piutang = sc_mst.currency.ppiutang sesuai currcode.
     *
     * READ ONLY (SELECT). Dipakai grid inline Penerimaan Kas/Bank saat
     * user mengetik No. Bukti lalu menekan Tab.
     */
    public function lookupPiutangPenerimaanKB()
    {
        $nobukti    = strtoupper(trim((string) $this->request->getPost('nobukti')));
        $kdcustomer = strtoupper(trim((string) $this->request->getPost('kdcustomer')));

        if ($nobukti === '') {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'EMPTY',
                'message' => 'No. Bukti wajib diisi.'
            ]);
        }

        $sqlAr = "
            SELECT
                BTRIM(h.source_docno)                                                    AS nobukti,
                BTRIM(COALESCE(h.kdcustomer, ''))                                        AS kdcustomer,
                BTRIM(COALESCE(h.ncustomer, ''))                                         AS nmcustomer,
                BTRIM(COALESCE(h.cabang, ''))                                            AS cabang,
                BTRIM(COALESCE(h.currcode, ''))                                          AS currcode,
                COALESCE(h.kurs, 0)                                                      AS kurs,
                COALESCE(h.nilai_piutang, 0)                                             AS nilai_piutang,
                COALESCE(al.total_bayar, 0)                                              AS total_bayar,
                GREATEST(COALESCE(h.nilai_piutang, 0) - COALESCE(al.total_bayar, 0), 0)  AS outstanding,
                BTRIM(COALESCE(cur.ppiutang, ''))                                        AS idcoa,
                COALESCE(BTRIM(coa.nmcoa), '')                                           AS nmcoa,
                BTRIM(COALESCE(cur.currname, ''))                                        AS currname,
                COALESCE(BTRIM(p.keterangan), '')                                        AS keterangan,
                COALESCE(BTRIM(cust.alamat_kantor), '')                                  AS alamatcustomer,
                h.docdate,
                h.duedate,
                UPPER(BTRIM(COALESCE(h.status, 'A')))                                    AS ar_status
            FROM sc_trx.ar_hd h
            LEFT JOIN (
                SELECT a.ar_uniqueid, SUM(COALESCE(a.nilai_alokasi, 0)) AS total_bayar
                FROM sc_trx.ar_allocation a
                WHERE UPPER(BTRIM(COALESCE(a.status, 'A'))) = 'A'
                GROUP BY a.ar_uniqueid
            ) al ON al.ar_uniqueid = h.ar_uniqueid
            LEFT JOIN sc_mst.currency cur
                   ON BTRIM(cur.currcode) = BTRIM(COALESCE(h.currcode, ''))
            LEFT JOIN sc_mst.coa coa
                   ON BTRIM(coa.idcoa) = BTRIM(COALESCE(cur.ppiutang, ''))
            LEFT JOIN sc_trx.penjualan p
                   ON BTRIM(p.docno) = BTRIM(h.source_docno)
            LEFT JOIN sc_mst.customer cust
                   ON BTRIM(cust.kdcustomer) = BTRIM(h.kdcustomer)
            WHERE h.source_doctype = 'PENJUALAN'
              AND UPPER(BTRIM(h.source_docno)) = ?";

        $binds = [$nobukti];

        if ($kdcustomer !== '') {
            $sqlAr .= " AND UPPER(BTRIM(h.kdcustomer)) = ?";
            $binds[] = $kdcustomer;
        }

        $sqlAr .= " ORDER BY h.ar_uniqueid DESC LIMIT 1";

        $row    = $this->db->query($sqlAr, $binds)->getRowArray();
        $source = 'DAFTAR_PIUTANG';

        if (!$row) {
            /* Fallback: invoice penjualan yang belum tersinkron ke sc_trx.ar_hd
               (halaman Daftar Piutang belum pernah dibuka). */
            $row    = $this->lookupPiutangPenjualanRow($nobukti, $kdcustomer);
            $source = 'PENJUALAN';
        }

        if (!$row) {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'NOT_FOUND',
                'message' => 'No. Bukti ' . $nobukti . ' tidak ditemukan pada piutang customer.'
            ]);
        }

        $arStatus    = strtoupper(trim((string) ($row['ar_status'] ?? '')));
        $outstanding = (float) ($row['outstanding'] ?? 0);
        $totalBayar  = (float) ($row['total_bayar'] ?? 0);
        $idcoa       = trim((string) ($row['idcoa'] ?? ''));
        $realDocno   = trim((string) ($row['nobukti'] ?? $nobukti));
        $nmcustomer  = trim((string) ($row['nmcustomer'] ?? ''));
        $keterangan  = trim((string) ($row['keterangan'] ?? ''));
        $duedate     = trim((string) ($row['duedate'] ?? ''));

        if ($arStatus === 'V') {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'VOID',
                'message' => 'Piutang ' . $realDocno . ' sudah VOID.'
            ]);
        }

        if ($outstanding <= 0.005) {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'PAID',
                'message' => 'Piutang ' . $realDocno . ' sudah lunas / tidak ada sisa.'
            ]);
        }

        if ($idcoa === '') {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'NO_COA',
                'message' => 'COA piutang (currency.ppiutang) belum diset untuk mata uang '
                    . trim((string) ($row['currcode'] ?? '')) . '.'
            ]);
        }

        $paymentStatus = 'OPEN';

        if ($totalBayar > 0) {
            $paymentStatus = 'PARTIAL';
        } elseif ($duedate !== '' && substr($duedate, 0, 10) < date('Y-m-d')) {
            $paymentStatus = 'OVERDUE';
        }

        $remarks = '(' . $realDocno . ')';

        if ($keterangan !== '') {
            $remarks .= ' ' . $keterangan;
        } elseif ($nmcustomer !== '') {
            $remarks .= ' ' . $nmcustomer;
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Piutang ' . $realDocno . ' ditemukan.',
            'data'    => [
                'nobukti'        => $realDocno,
                'kdcustomer'     => trim((string) ($row['kdcustomer'] ?? '')),
                'nmcustomer'     => $nmcustomer,
                'alamatcustomer' => trim((string) ($row['alamatcustomer'] ?? '')),
                'cabang'         => trim((string) ($row['cabang'] ?? '')),
                'currcode'       => trim((string) ($row['currcode'] ?? '')),
                'currname'       => trim((string) ($row['currname'] ?? '')),
                'kurs'           => (float) ($row['kurs'] ?? 0),
                'idcoa'          => $idcoa,
                'nmcoa'          => trim((string) ($row['nmcoa'] ?? '')),
                'dk'             => 'K',
                'nilai'          => $outstanding,
                'nilai_piutang'  => (float) ($row['nilai_piutang'] ?? 0),
                'total_bayar'    => $totalBayar,
                'outstanding'    => $outstanding,
                'remarks'        => $remarks,
                'payment_status' => $paymentStatus,
                'docdate'        => $row['docdate'] ?? null,
                'duedate'        => $row['duedate'] ?? null,
                'source'         => $source
            ]
        ]);
    }

    /**
     * Fallback lookup: invoice penjualan (status F/P/A) untuk No. Bukti yang
     * belum tersinkron ke sc_trx.ar_hd. Sisa dihitung dari total penjualan
     * dikurangi pemakaian pada sc_trx.penerimaankb_dtl (dk KREDIT).
     */
    private function lookupPiutangPenjualanRow($nobukti, $kdcustomer = '')
    {
        $sql = "
            SELECT
                BTRIM(p.docno)                                                          AS nobukti,
                BTRIM(COALESCE(p.kdcustomer, ''))                                       AS kdcustomer,
                BTRIM(COALESCE(cust.nmcustomer, ''))                                    AS nmcustomer,
                BTRIM(COALESCE(p.cabang, ''))                                           AS cabang,
                BTRIM(COALESCE(p.currcode, ''))                                         AS currcode,
                COALESCE(p.kurs, 0)                                                     AS kurs,
                COALESCE(p.total, 0)                                                    AS nilai_piutang,
                COALESCE(used.total_digunakan, 0)                                       AS total_bayar,
                GREATEST(COALESCE(p.total, 0) - COALESCE(used.total_digunakan, 0), 0)   AS outstanding,
                BTRIM(COALESCE(cur.ppiutang, ''))                                       AS idcoa,
                COALESCE(BTRIM(coa.nmcoa), '')                                          AS nmcoa,
                BTRIM(COALESCE(cur.currname, ''))                                       AS currname,
                BTRIM(COALESCE(p.keterangan, ''))                                       AS keterangan,
                BTRIM(COALESCE(cust.alamat_kantor, ''))                                 AS alamatcustomer,
                p.docdate,
                p.docdate + CEIL(GREATEST(COALESCE(p.jthtempo, 0), 0))::INTEGER         AS duedate,
                'OPEN'                                                                  AS ar_status
            FROM sc_trx.penjualan p
            LEFT JOIN sc_mst.currency cur
                   ON BTRIM(cur.currcode) = BTRIM(COALESCE(p.currcode, ''))
            LEFT JOIN sc_mst.coa coa
                   ON BTRIM(coa.idcoa) = BTRIM(COALESCE(cur.ppiutang, ''))
            LEFT JOIN sc_mst.customer cust
                   ON BTRIM(cust.kdcustomer) = BTRIM(p.kdcustomer)
            LEFT JOIN (
                SELECT BTRIM(nobukti) AS nobukti, SUM(COALESCE(nilai, 0)) AS total_digunakan
                FROM sc_trx.penerimaankb_dtl
                WHERE UPPER(BTRIM(COALESCE(dk, ''))) IN ('KREDIT', 'K')
                GROUP BY BTRIM(nobukti)
            ) used ON used.nobukti = BTRIM(p.docno)
            WHERE UPPER(BTRIM(p.docno)) = ?
              AND UPPER(BTRIM(COALESCE(p.doctype, 'SALES'))) = 'SALES'
              AND UPPER(BTRIM(COALESCE(p.status, ''))) IN ('F', 'P', 'A')
              AND COALESCE(cur.ppiutang, '') <> ''";

        $binds = [$nobukti];

        if ($kdcustomer !== '') {
            $sql .= " AND UPPER(BTRIM(p.kdcustomer)) = ?";
            $binds[] = $kdcustomer;
        }

        $sql .= " LIMIT 1";

        return $this->db->query($sql, $binds)->getRowArray();
    }

    public function getPembelianSup()
    {
        $db   = $this->db;
        $nama = trim($this->session->get('nama'));

        $docno      = strtoupper(trim($this->request->getPost('docno')));
        $cabang     = strtoupper(trim($this->request->getPost('cabang')));
        $docdate    = trim($this->request->getPost('docdate'));
        $kdsupplier = strtoupper(trim($this->request->getPost('kdsupplier')));
        $alamatsupplier = strtoupper(trim($this->request->getPost('alamatsupplier')));
        $currcode = strtoupper(trim($this->request->getPost('currcode')));
        $kurs = strtoupper(trim($this->request->getPost('kurs')));

        if (empty($docno) || empty($cabang) || empty($kdsupplier) || empty($currcode)) {

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data header belum lengkap'
            ]);
        }

        $db->transStart();
        $reload = false;

        // =====================================================
        // INSERT HEADER JIKA BELUM ADA
        // =====================================================

        $cekHeader = $db->table('sc_tmp.pengeluarankb')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        if ($cekHeader == 0) {

            $db->table('sc_tmp.pengeluarankb')->insert([
                'docno'     => $docno,
                'cabang'    => $cabang,
                'kdsupplier'    => $kdsupplier,
                'alamatsupplier'    => $alamatsupplier,
                'currcode'    => $currcode,
                'kurs'    => $kurs,
                'docdate'   => date('Y-m-d', strtotime($docdate)),
                'status'    => 'E',
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s')
            ]);
            $reload = true;
        }

        // =====================================================
        // HAPUS DETAIL LAMA
        // =====================================================

        $db->table('sc_tmp.pengeluarankb_dtl')
            ->where('docno', $docno)
            ->delete();

        // =====================================================
        // AMBIL DATA PEMBELIAN
        /*
         *
         * SELECT p.docno, p.nilaikonversi, p.nilaipajak, p.nilaikonversi + p.nilaipajak AS bb, p.keterangan, j.idcoa, j.kredit, 'D' as dk
FROM (
    SELECT TRIM(a.docno) AS docno, SUM(a.nilaikonversi) AS nilaikonversi, SUM(a.nilaipajak) AS nilaipajak, CONCAT_WS(' / ', MAX(TRIM(a.nmbarang)), MAX(TRIM(a.descriptionpo)), MAX(TRIM(b.nmsupplier)), MAX(TRIM(b.keterangan))) AS keterangan
    FROM sc_trx.lpb_dtl a
    LEFT JOIN sc_trx.lpb b ON TRIM(a.docno) = TRIM(b.docno)
    WHERE TRIM(b.kdsupplier) = 'S-1234'
    GROUP BY TRIM(a.docno)
) p
LEFT JOIN (
    SELECT TRIM(ref_docno) AS docno, MAX(idcoa) AS idcoa, MAX(kredit) AS kredit
    FROM sc_trx.jurnal_dt
    WHERE COALESCE(kredit,0) != 0
    AND TRIM(ref_doctype) = 'GR'
    GROUP BY TRIM(ref_docno)
) j ON j.docno = p.docno
ORDER BY p.docno;
*/
        // =====================================================

        $pembelian = $db->query("
    SELECT 
        'PEMBELIAN' AS sourcetype,
        TRIM(p.docno) AS docref,
        p.docdate,
        TRIM(p.kdsupplier) AS kodepartner,
        (
            COALESCE(p.total, 0) -
            COALESCE(
                (
                    SELECT SUM(COALESCE(pkbd.nilai, 0))
                    FROM sc_trx.pengeluarankb_dtl pkbd
                    WHERE TRIM(pkbd.nobukti) = TRIM(p.docno)
                    AND TRIM(COALESCE(pkbd.status, '')) = 'F'
                ),
                0
            )
        ) AS nilaitotal,
        TRIM(p.cabang) AS cabang,
        p.keterangan
    FROM sc_trx.lpb p
    WHERE TRIM(COALESCE(p.kdsupplier, '')) = TRIM(?)
    AND TRIM(COALESCE(p.currcode, '')) = TRIM(?)
    AND TRIM(COALESCE(p.status, '')) = 'F'
    AND (
        COALESCE(p.total, 0) -
        COALESCE(
            (
                SELECT SUM(COALESCE(pkbd.nilai, 0))
                FROM sc_trx.pengeluarankb_dtl pkbd
                WHERE TRIM(pkbd.nobukti) = TRIM(p.docno)
                AND TRIM(COALESCE(pkbd.status, '')) = 'F'
            ),
            0
        )
    ) > 0

    UNION ALL

    SELECT 
        'NDK' AS sourcetype,
        TRIM(n.docno) AS docref,
        n.docdate,
        TRIM(n.kdsupplier) AS kodepartner,
        (
            COALESCE(n.total, 0) -
            COALESCE(
                (
                    SELECT SUM(COALESCE(pkbd.nilai, 0))
                    FROM sc_trx.pengeluarankb_dtl pkbd
                    WHERE TRIM(pkbd.nobukti) = TRIM(n.docno)
                    AND TRIM(COALESCE(pkbd.status, '')) = 'F'
                ),
                0
            )
        ) AS nilaitotal,
        TRIM(n.cabang) AS cabang,
        n.keterangan
    FROM sc_trx.ndk n
    WHERE TRIM(COALESCE(n.kdsupplier, '')) = TRIM(?)
    AND TRIM(COALESCE(n.currcode, '')) = TRIM(?)
    AND TRIM(COALESCE(n.status, '')) = 'F'
    AND (
        COALESCE(n.total, 0) -
        COALESCE(
            (
                SELECT SUM(COALESCE(pkbd.nilai, 0))
                FROM sc_trx.pengeluarankb_dtl pkbd
                WHERE TRIM(pkbd.nobukti) = TRIM(n.docno)
                AND TRIM(COALESCE(pkbd.status, '')) = 'F'
            ),
            0
        )
    ) > 0

    ORDER BY docdate ASC, docref ASC

", [

            // =====================================================
            // PEMBELIAN / LPB
            // =====================================================

            $kdsupplier,
            $currcode,

            // =====================================================
            // NDK
            // =====================================================

            $kdsupplier,
            $currcode

        ])->getResult();

        // =====================================================
        // INSERT DETAIL
        // =====================================================

        $currencyData = $db->query("
            SELECT 
                c.currcode,
                c.phutang
            FROM sc_mst.currency c
            WHERE trim(c.currcode) = ?
        ", [$currcode])->getRow();

        $idcoa = null;
        $nmcoa = null;

        if (!empty($currencyData) && !empty($currencyData->phutang)) {

            $idcoa = trim($currencyData->phutang);

            $coaData = $db->query("
                SELECT nmcoa
                FROM sc_mst.coa
                WHERE trim(idcoa) = ?
            ", [$idcoa])->getRow();

            if (!empty($coaData)) {
                $nmcoa = trim($coaData->nmcoa);
            }
        }

        foreach ($pembelian as $row) {

            $rawUnique =
                $docno . '|' .
                $row->docref . '|' .
                microtime(true);

            $uniqueid = hash('sha256', $rawUnique);
            $dk = 'DEBIT';

            $db->table('sc_tmp.pengeluarankb_dtl')->insert([

                'docno'        => $docno,
                'nobukti'      => $row->docref,
                'idcoa'        => $idcoa,
                'nmcoa'        => $nmcoa,
                'remarks'      => "(" . $docno . ") " . $row->keterangan,
                'nilai'        => $row->nilaitotal ?? 0,
                'dk'           => $dk,
                'cabang'           => $row->cabang,
                // 'status'       => 'F',
                'inputby'      => $nama,
                'inputdate'    => date('Y-m-d H:i:s'),
                'uniqueid'     => $uniqueid,
                'jurnalref'        => 'YES',
                'nilai_ref'    => $row->nilaitotal ?? 0
            ]);
        }

        // =====================================================
        // UPDATE HEADER CUSTOMER
        // =====================================================

        $getBalance = $db->table('sc_tmp.pengeluarankb_dtl')
            ->select("
                SUM(CASE WHEN dk='DEBIT' THEN nilai ELSE 0 END) AS total_debit,
                SUM(CASE WHEN dk='KREDIT' THEN nilai ELSE 0 END) AS total_kredit
            ")
            ->where('docno', $docno)
            ->where("TRIM(status) = 'F'", null, false)
            ->get()
            ->getRowArray();

        $totalDebit  = ($getBalance['total_debit'] ?? 0);
        $totalKredit = ($getBalance['total_kredit'] ?? 0);

        // balance = debit - kredit
        $total = $totalDebit - $totalKredit;


        $db->table('sc_tmp.pengeluarankb')
            ->where('docno', $docno)
            ->update([
                'kdsupplier'     => $kdsupplier,
                'total'     => $total,
                // 'total'     => 0,
                'updateby'        => $nama,
                'updatedate'      => date('Y-m-d H:i:s')
            ]);

        $db->transComplete();

        if ($db->transStatus() === false) {

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memproses data'
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'total'   => count($pembelian)
        ]);
    }



    public function savePengeluaranKBDetail()
    {
        $db   = $this->db;
        $post = $this->request->getPost();
        $nama = trim((string) $this->session->get('nama'));
        $now  = date('Y-m-d H:i:s');

        $docno = strtoupper(trim((string) ($post['docno'] ?? '')));

        if ($docno === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No. Bukti tidak boleh kosong'
            ]);
        }

        $toNumber = static function ($value) {
            $value = str_replace(',', '', trim((string) ($value ?? '0')));

            return $value === ''
                ? 0
                : (is_numeric($value) ? (float) $value : null);
        };

        $nilai = $toNumber($post['nilai'] ?? 0);

        if ($nilai === null || $nilai <= 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nilai detail harus lebih besar dari 0'
            ]);
        }

        // =====================================================
        // IDENTITAS DETAIL DAN VALIDASI
        // =====================================================
        $idurut = trim((string) ($post['idurut_detail'] ?? ''));
        $uniqueid = trim((string) ($post['uniqueid'] ?? ''));

        // Kompatibilitas nama field COA dari frontend.
        $idcoa = trim((string) (
            $post['perkiraan']
            ?? $post['idperkiraan']
            ?? $post['idcoa']
            ?? ''
        ));

        $nobukti = strtoupper(trim((string) ($post['nobukti'] ?? '')));

        $nmcoa = strtoupper(trim((string) (
            $post['nmperkiraan']
            ?? $post['namaperkiraan']
            ?? $post['nmcoa']
            ?? ''
        )));

        $dk = strtoupper(trim((string) ($post['dk'] ?? '')));
        $cabangdtl = trim((string) ($post['costcenter'] ?? ''));
        $remarks = strtoupper(trim((string) ($post['keterangan_dtl'] ?? '')));

        // Mode edit juga dapat dikirim secara eksplisit oleh frontend.
        $mode = strtolower(trim((string) ($post['mode'] ?? '')));
        $isEdit = in_array($mode, ['edit', 'update'], true)
            || $idurut !== ''
            || $uniqueid !== '';

        // Edit tidak boleh berubah menjadi INSERT tanpa sengaja.
        if ($isEdit && $idurut === '' && $uniqueid === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Identitas detail untuk Edit kosong. Data tidak disimpan.'
            ]);
        }

        if ($idcoa === '' || $nmcoa === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Perkiraan dan nama perkiraan tidak boleh kosong'
            ]);
        }

        if ($remarks === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Keterangan detail tidak boleh kosong'
            ]);
        }

        if (!in_array($dk, ['D', 'K'], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Jenis debit/kredit harus D atau K'
            ]);
        }

        $docnoDetail = trim((string) ($post['docno_detail'] ?? ''));

        if ($docnoDetail !== '' && strtoupper($docnoDetail) !== $docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No. Bukti detail tidak sesuai'
            ]);
        }

        // =====================================================
        // AMBIL HEADER TMP
        // =====================================================
        $header = $db->table('sc_tmp.pengeluarankb')
            ->select('currcode, kurs, prkkas')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if (!$header) {
            // Header temporary belum ada (mis. input inline sebelum modal
            // dibuka). Bentuk header dari field yang dikirim, sehingga
            // prkkas dan identitas header tetap tersimpan.
            $createdIdurut = $this->ensurePengeluaranKBHeader($docno, $nama, $post);

            if ($createdIdurut) {
                $header = $db->table('sc_tmp.pengeluarankb')
                    ->select('currcode, kurs, prkkas')
                    ->where('idurut', $createdIdurut)
                    ->get()
                    ->getRowArray();
            }
        }

        if (!$header) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Header Pengeluaran Kas/Bank tidak ditemukan. ' .
                    'Perkiraan Kas/Bank pada header wajib diisi.'
            ]);
        }

        // =====================================================
        // SINKRONISASI HEADER DARI FORM DETAIL
        // Detail (termasuk input inline) dapat disimpan sebelum header
        // lengkap. Field header yang ikut dikirim disimpan lebih dulu,
        // agar prkkas dan identitas header tidak kosong saat simpan final.
        // =====================================================
        $syncHeader = array();

        $postedPrkkas   = trim((string) ($post['prkkas'] ?? ''));
        $postedNmprkkas = trim((string) ($post['nmprkkas'] ?? ''));

        if (strtoupper($postedPrkkas) !== '') {
            $syncHeader['prkkas'] = $postedPrkkas;
        }

        if ($postedNmprkkas !== '') {
            $syncHeader['nmprkkas'] = $postedNmprkkas;
        }

        foreach (array(
            'docdate',
            'cabang',
            'kdsupplier',
            'nmsupplier',
            'alamatsupplier',
            'keterangan'
        ) as $field) {
            $value = trim((string) ($post[$field] ?? ''));

            if ($value !== '') {
                $syncHeader[$field] = $value;
            }
        }

        $postedCurrcode = strtoupper(trim((string) ($post['currcode'] ?? '')));

        if ($postedCurrcode !== '') {
            $syncHeader['currcode'] = $postedCurrcode;
        }

        $postedKurs = $toNumber($post['kurs'] ?? 0);

        if ($postedKurs !== null && $postedKurs > 0) {
            $syncHeader['kurs'] = $postedKurs;
        }

        if (!empty($syncHeader)) {
            $syncHeader['updateby']   = $nama;
            $syncHeader['updatedate'] = $now;

            $db->table('sc_tmp.pengeluarankb')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->update($syncHeader);

            $header = array_merge($header, $syncHeader);
        }

        // Perkiraan Kas/Bank header wajib terisi sebelum detail disimpan.
        $prkkasHeader = strtoupper(trim((string) ($header['prkkas'] ?? '')));

        if ($prkkasHeader === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Perkiraan Kas/Bank pada header wajib dipilih sebelum menyimpan detail.'
            ]);
        }

        $currcode = strtoupper(trim((string) ($header['currcode'] ?? 'IDR')));
        $currcode = $currcode !== '' ? $currcode : 'IDR';

        $kurs = $toNumber($header['kurs'] ?? 0);

        if ($currcode === 'IDR' && ($kurs === null || $kurs == 0)) {
            $kurs = 1;
        }

        if ($kurs === null || $kurs <= 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Kurs header tidak valid untuk mata uang ' . $currcode
            ]);
        }

        $nilaiakhir = round($nilai * $kurs, 2);

        // =====================================================
        // DATA DETAIL
        // =====================================================
        $detailData = [
            'idcoa'      => $idcoa,
            'nobukti'    => $nobukti,
            'nmcoa'      => $nmcoa,
            'dk'         => $dk,
            'nilai'      => $nilai,
            'nilaiakhir' => $nilaiakhir,
            'currcode'   => $currcode,
            'kurs'       => $kurs,
            'cabang'     => $cabangdtl,
            'remarks'    => $remarks,
            'updateby'   => $nama,
            'updatedate' => $now,
            'jurnalref'        => 'YES',
            'nilai_ref'  => $nilaiakhir
        ];

        $detailTable = $db->table('sc_tmp.pengeluarankb_dtl');

        try {
            $db->transBegin();

            if ($isEdit) {
                // =================================================
                // EDIT: VERIFIKASI DATA TERLEBIH DAHULU
                // =================================================
                $check = $db->table('sc_tmp.pengeluarankb_dtl')
                    ->where('docno', $docno)
                    ->where('inputby', $nama);

                if ($idurut !== '') {
                    $check->where('idurut', $idurut);
                } else {
                    $check->where('uniqueid', $uniqueid);
                }

                $existing = $check->get()->getRowArray();

                if (!$existing) {
                    throw new \RuntimeException(
                        'Detail yang akan diedit tidak ditemukan. ' .
                        'Tidak ada baris baru yang dibuat.'
                    );
                }

                // UPDATE hanya baris yang telah ditemukan.
                $update = $db->table('sc_tmp.pengeluarankb_dtl')
                    ->where('docno', $docno)
                    ->where('inputby', $nama);

                if ($idurut !== '') {
                    $update->where('idurut', $idurut);
                } else {
                    $update->where('uniqueid', $uniqueid);
                }

                if ($update->update($detailData) === false) {
                    $error = $db->error();

                    throw new \RuntimeException(
                        'Gagal memperbarui detail: ' .
                        ($error['message'] ?? 'Penyebab tidak diketahui')
                    );
                }

                $message = 'Detail berhasil diperbarui';

            } else {
                // =================================================
                // INPUT BARU: INSERT HANYA JIKA BUKAN MODE EDIT
                // =================================================
                if ($uniqueid === '') {
                    $uniqueid = hash(
                        'sha256',
                        $docno . '|' . $idcoa . '|' . $nama . '|' . $now
                    );
                }

                $detailData['docno']     = $docno;
                $detailData['inputby']   = $nama;
                $detailData['inputdate'] = $now;
                $detailData['uniqueid']  = $uniqueid;

                if (!$detailTable->insert($detailData)) {
                    $error = $db->error();

                    throw new \RuntimeException(
                        'Gagal menyimpan detail: ' .
                        ($error['message'] ?? 'Penyebab tidak diketahui')
                    );
                }

                $message = 'Detail berhasil ditambahkan';
            }

            // =====================================================
            // SIMPAN NILAI HEADER (dpp) & HITUNG ULANG BALANCE
            // =====================================================
            $dppHeader = $toNumber($post['dpp'] ?? 0);

            if ($dppHeader > 0) {
                $db->table('sc_tmp.pengeluarankb')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update([
                        'dpp'        => $dppHeader,
                        'updateby'   => $nama,
                        'updatedate' => $now
                    ]);
            }

            // total = debit - kredit (total alokasi)
            // balance = dpp + kredit - debit (0 bila sudah balance)
            $this->recalcPengeluaranKBBalance($docno, $nama);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal');
            }

            $db->transCommit();

            return $this->response->setJSON([
                'success'    => true,
                'reload'     => true,
                'message'    => $message,
                'currcode'   => $currcode,
                'kurs'       => $kurs,
                'nilai'      => $nilai,
                'nilaiakhir' => $nilaiakhir
            ]);

        } catch (\Throwable $e) {
            $db->transRollback();

            log_message(
                'error',
                'savePengeluaranKBDetail: ' . $e->getMessage()
            );

            return $this->response->setJSON([
                'success' => false,
                'reload'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function update_status_pengeluarankb_dtl()
    {
        $nama   = trim(session()->get('nama'));
        $id     = $this->request->getPost('id');
        $status = $this->request->getPost('status');

        $db = db_connect();

        try {

            $db->transBegin();

            // ambil docno berdasarkan idurut
            $detail = $db->table('sc_tmp.pengeluarankb_dtl')
                ->select('docno')
                ->where('idurut', $id)
                ->get()
                ->getRowArray();

            if (!$detail) {
                throw new \Exception('Detail tidak ditemukan');
            }

            $docno = trim($detail['docno']);

            // update status detail
            $db->table('sc_tmp.pengeluarankb_dtl')
                ->where('idurut', $id)
                ->update([
                    'status' => $status ?: null
                ]);

            // hitung ulang balance dari detail yang status = F
            $getBalance = $db->table('sc_tmp.pengeluarankb_dtl')
                ->select("
                    COALESCE(SUM(CASE WHEN dk='DEBIT' THEN nilai ELSE 0 END),0) AS total_debit,
                    COALESCE(SUM(CASE WHEN dk='KREDIT' THEN nilai ELSE 0 END),0) AS total_kredit
                ")
                ->where('docno', $docno)
                ->where("TRIM(status) = 'F'", null, false)
                ->get()
                ->getRowArray();

            $totalDebit  = ($getBalance['total_debit'] ?? 0);
            $totalKredit = ($getBalance['total_kredit'] ?? 0);

            $getHeader = $db->table('sc_tmp.pengeluarankb')
                ->select('dpp')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            if (!$getHeader) {
                throw new \Exception('Header tidak ditemukan');
            }


            // balance = debit - kredit
            $total =   $totalDebit - $totalKredit;
            $balance = $getHeader['dpp'] +  $totalKredit - $totalDebit;

            // update header
            $db->table('sc_tmp.pengeluarankb')
                ->where('docno', $docno)
                ->update([
                    'total'    => $total,
                    'balance'    => $balance,
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s')
                ]);

            if ($db->transStatus() === false) {
                throw new \Exception('Gagal update data');
            }

            $db->transCommit();

            return $this->response->setJSON([
                'success' => true
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }



    public function updatePengeluaranKB()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));

        if ($docno === false || trim($docno) === '') {
            return redirect()->to(base_url('ka/finance/pengeluarankb'));
        }

        $docno = trim($docno);

        $header = $this->db->table('sc_trx.pengeluarankb')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        if (!$header) {
            $header = $this->db->table('sc_tmp.pengeluarankb')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();
        }

        if (!$header) {
            return redirect()->to(base_url('ka/finance/pengeluarankb'));
        }

        $status = strtoupper(trim($header['status'] ?? ''));

        /* SNAPSHOT LOG AKTIVITAS (SEBELUM REVISI) */
        $logHeader   = $this->financeLogFilterHeaderRow($header);
        $detailTable = $this->financeLogExists('sc_trx.pengeluarankb', $docno)
            ? 'sc_trx.pengeluarankb_dtl'
            : 'sc_tmp.pengeluarankb_dtl';
        $logItems    = $this->financeLogItems($detailTable, $docno);

        // Periode berdasarkan tanggal login
        $logindate = trim($this->session->get('logindate'));
        $periode = date('ym', strtotime($logindate));

        $dtlPeriode = $this->m_purchase
            ->q_cek_periode($periode)
            ->getRowArray();

        if (
            $dtlPeriode &&
            strtoupper(trim($dtlPeriode['flagproses'] ?? '')) === 'TUTUP'
        ) {
            session()->setFlashdata(
                'periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );

            return redirect()->to(base_url('ka/finance/pengeluarankb'));
        }

        if ($status === 'F' || $status === 'P') {
            $updated = $this->db->table('sc_trx.pengeluarankb')
                ->where('docno', $docno)
                ->update(['status' => 'E']);

            /* LOG AKTIVITAS : BUKA PENGELUARAN KAS/BANK UNTUK EDIT (I.K.B.3) */
            if ($updated) {
                $logData = array_merge($logHeader, $this->financeLogTotals($logItems));
                $logData['docno']       = $docno;
                $logData['status']      = 'E';
                $logData['status_lama'] = $status;
                $logData['status_baru'] = 'E';
                $logData['jumlah_item'] = count($logItems);
                $logData['items']       = $logItems;
                $logData['mode']        = 'EDIT ULANG PENGELUARAN KAS/BANK';

                $this->financeLogWrite($docno, 'E', 'I.K.B.3', $logData);
            }

            return redirect()->to(
                base_url('ka/finance/addPengeluaranKB')
            );
        }

        if ($status === 'E') {
            return redirect()->to(
                base_url('ka/finance/addPengeluaranKB')
            );
        }

        return redirect()->to(base_url('ka/finance/pengeluarankb'));
    }


    public function showing_pengeluarankbtemp()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'User login tidak ditemukan.',
                'data'    => null
            ]);
        }

        // =========================================================
        // AMBIL HEADER TEMPORARY MILIK USER
        // =========================================================
        $header = $this->db->table('sc_tmp.pengeluarankb')
            ->where('TRIM(inputby)', $nama)
            ->where('TRIM(status)', 'E')
            ->orderBy('idurut', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        // =========================================================
        // BELUM ADA TEMPORARY = INPUT BARU
        // =========================================================
        if (!$header) {
            return $this->response->setJSON([
                'status'  => true,
                'mode'    => 'INPUT',
                'message' => 'Belum ada Pengeluaran Kas Bank temporary.',
                'data'    => [
                    'header' => null,
                    'detail' => []
                ]
            ]);
        }

        $docno = trim($header['docno']);

        // =========================================================
        // AMBIL DETAIL BERDASARKAN DOCNO
        // =========================================================
        $detail = $this->db->table('sc_tmp.pengeluarankb_dtl')
            ->where('docno', $docno)
            ->where('TRIM(inputby)', $nama)
            ->get()
            ->getResultArray();

        // =========================================================
        // RESPONSE
        // =========================================================
        return $this->response->setJSON([
            'status'  => true,
            'mode'    => 'UPDATE',
            'message' => 'Temporary Pengeluaran Kas Bank ditemukan.',
            'data'    => [
                'header' => $header,
                'detail' => $detail
            ]
        ]);
    }

    function showing_pengeluarankb_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_finance->q_pengeluarankb_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }

    /**
     * Ambil header Pengeluaran Kas/Bank (read only) dari sc_trx.pengeluarankb.
     * Dipakai oleh halaman Detail Pengeluaran Kas/Bank.
     */
    function showing_pengeluarankbtrx(){
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_finance->q_pengeluarankb_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }



    public function get_pengeluarankb_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.pengeluarankb_dtl')
            //->where('idurut', $id)
            ->where('uniqueid', $id)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Data tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'data'   => $row
        ]);
    }

    public function delete_pengeluarankb_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.pengeluarankb_dtl');
        $nama    = trim((string) session()->get('nama'));

        // Ambil IDs (bisa array atau single)
        $ids = $request->getPost('ids');

        // Validasi IDs
        if (empty($ids)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter ids tidak boleh kosong'
            ]);
        }

        // Normalisasi: pastikan array
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        $db->transBegin();

        try {
            // Simpan docno terdampak agar total & balance header
            // dapat dihitung ulang setelah detail dihapus.
            $docnoRows = $db->table('sc_tmp.pengeluarankb_dtl')
                ->select('*')
                ->whereIn('uniqueid', $ids)
                ->get()
                ->getResultArray();

            $docnos = [];

            foreach ($docnoRows as $docnoRow) {
                $docnoAffected = trim((string) ($docnoRow['docno'] ?? ''));

                if ($docnoAffected !== '') {
                    $docnos[$docnoAffected] = $docnoAffected;
                }
            }

            $builder
                ->whereIn('uniqueid', $ids)
                ->delete();

            if ($db->affectedRows() === 0) {
                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data PengeluaranKB Detail tidak ditemukan'
                ]);
            }

            foreach ($docnos as $docnoAffected) {
                $this->recalcPengeluaranKBBalance($docnoAffected, $nama);
            }

            $db->transCommit();

            /* LOG AKTIVITAS : HAPUS DETAIL DRAFT PENGELUARAN KAS/BANK (I.K.B.3) */
            foreach ($docnos as $docnoAffected) {
                $rowsDeleted = $this->financeLogFilterItemRows(array_values(array_filter(
                    $docnoRows,
                    static function ($row) use ($docnoAffected) {
                        return trim((string) ($row['docno'] ?? '')) === $docnoAffected;
                    }
                )));

                $logData = array_merge(
                    $this->financeLogHeader('sc_tmp.pengeluarankb', $docnoAffected),
                    $this->financeLogTotals($rowsDeleted)
                );

                $logData['docno']        = $docnoAffected;
                $logData['ids']          = array_values($ids);
                $logData['jumlah']       = count($rowsDeleted);
                $logData['deleted_data'] = $rowsDeleted;
                $logData['mode']         = 'HAPUS DETAIL DRAFT PENGELUARAN KAS/BANK';

                $this->financeLogWrite($docnoAffected, 'D', 'I.K.B.3', $logData);
            }

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data PengeluaranKB Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {
            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }



    function list_tmp_pengeluarankb_dtl()
    {
        $docno = trim((string) $this->request->getPost('docno'));
        $list  = $this->m_finance->get_t_pengeluarankb_dtl_temp_view($docno);

        $data = [];
        $draw = (int) ($this->request->getPost('draw') ?? 0);

        foreach ($list as $lm) {
            $row = [];

            // 0. Checkbox menggunakan uniqueid
            $row[] = $lm->uniqueid;

            // 1-6. Kolom tampilan yang sudah ada
            $row[] = $lm->nobukti;
            $row[] = ($lm->idcoa ?? '') . '  -  ' . ($lm->nmcoa ?? '');
            $row[] = $lm->remarks ?? '';
            $row[] = $lm->dk ?? '';
            $row[] = $lm->cabang ?? '';
            $row[] = '<div class="ratakanan">'
                . number_format((float) ($lm->nilai ?? 0), 2, '.', ',')
                . '</div>';

            // 7-11. Kolom tambahan untuk proses Edit Detail
            $row[] = $lm->idcoa ?? '';
            $row[] = $lm->nmcoa ?? '';
            $row[] = $lm->nilai_ref ?? $lm->nilai ?? '';
            $row[] = $lm->jurnalref ?? '';
            $row[] = $lm->costcenter ?? $lm->cabang ?? '';

            $data[] = $row;
        }

        $output = [
            'draw'            => $draw,
            'recordsTotal'    => $this->m_finance
                ->t_pengeluarankb_dtl_temp_view_count_all($docno),
            'recordsFiltered' => $this->m_finance
                ->t_pengeluarankb_dtl_temp_view_count_filtered($docno),
            'data'            => $data
        ];

        echo $this->fiky_encryption->jDatatable($output);
    }


    /**
     * Grid inline detail Pengeluaran Kas/Bank (halaman input / edit).
     *
     * READ ONLY: tidak ada perubahan struktur / data selain SELECT.
     */
    public function list_tmp_pengeluarankb_dtl_grid()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));

        if ($docno === '') {
            $headerRow = $this->db->table('sc_tmp.pengeluarankb')
                ->select('docno')
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->orderBy('idurut', 'DESC')
                ->get()
                ->getRowArray();

            $docno = strtoupper(trim((string) ($headerRow['docno'] ?? '')));
        }

        if ($docno === '') {
            return $this->response->setJSON(array('items' => array()));
        }

        $rows = $this->db->table('sc_tmp.pengeluarankb_dtl')
            ->select('idurut, uniqueid, docno, nobukti, idcoa, nmcoa, remarks, dk, cabang, nilai, nilaiakhir, currcode, kurs, status')
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->orderBy('idurut', 'ASC')
            ->get()
            ->getResultArray();

        $items = array();

        foreach ($rows as $row) {
            $items[] = array(
                'idurut'     => (int) $row['idurut'],
                'uniqueid'   => trim((string) ($row['uniqueid'] ?? '')),
                'docno'      => trim((string) ($row['docno'] ?? '')),
                'nobukti'    => trim((string) ($row['nobukti'] ?? '')),
                'idcoa'      => trim((string) ($row['idcoa'] ?? '')),
                'nmcoa'      => trim((string) ($row['nmcoa'] ?? '')),
                'remarks'    => trim((string) ($row['remarks'] ?? '')),
                'dk'         => trim((string) ($row['dk'] ?? '')),
                'cabang'     => trim((string) ($row['cabang'] ?? '')),
                'nilai'      => (float) ($row['nilai'] ?? 0),
                'nilaiakhir' => (float) ($row['nilaiakhir'] ?? 0),
                'currcode'   => trim((string) ($row['currcode'] ?? '')),
                'kurs'       => (float) ($row['kurs'] ?? 0),
                'status'     => trim((string) ($row['status'] ?? '')),
            );
        }

        return $this->response->setJSON(array('items' => $items));
    }

    /**
     * LOOKUP HUTANG SUPPLIER BERDASARKAN NO. BUKTI (LPB / SALDO AWAL AP).
     *
     * READ ONLY (SELECT). Dipakai grid inline Pengeluaran Kas/Bank saat
     * user mengetik No. Bukti lalu menekan Tab.
     */
    public function lookupHutangPengeluaranKB()
    {
        $nobukti    = strtoupper(trim((string) $this->request->getPost('nobukti')));
        $kdsupplier = strtoupper(trim((string) $this->request->getPost('kdsupplier')));

        if ($nobukti === '') {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'EMPTY',
                'message' => 'No. Bukti wajib diisi.'
            ]);
        }

        $row    = null;
        $source = 'GRNREC';

        try {
            $row = $this->lookupHutangGrnrecRow($nobukti, $kdsupplier);
        } catch (\Throwable $e) {
            log_message('error', 'lookupHutangGrnrecRow: ' . $e->getMessage());
            $row = null;
        }

        if (!$row) {
            $source = 'OPENING_AP';

            try {
                $row = $this->lookupHutangSaldoAwalRow($nobukti, $kdsupplier);
            } catch (\Throwable $e) {
                log_message('error', 'lookupHutangSaldoAwalRow: ' . $e->getMessage());
                $row = null;
            }
        }

        if (!$row) {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'NOT_FOUND',
                'message' => 'No. Bukti ' . $nobukti . ' tidak ditemukan pada hutang supplier.'
            ]);
        }

        $realDocno = trim((string) ($row['nobukti'] ?? $nobukti));

        // Outstanding + status mengikuti Daftar Hutang (view AP).
        try {
            $ap = $this->db->query(
                "SELECT outstanding, payment_status, nsupplier, currcode, kurs, docdate, duedate
                   FROM sc_trx.v_ap_outstanding
                  WHERE TRIM(source_docno) = ?
                  LIMIT 1",
                [$realDocno]
            )->getRowArray();

            if ($ap) {
                $row['outstanding']    = (float) ($ap['outstanding'] ?? $row['outstanding'] ?? 0);
                $row['payment_status'] = trim((string) ($ap['payment_status'] ?? ''));
                $row['nmsupplier']     = trim((string) ($ap['nsupplier'] ?? $row['nmsupplier'] ?? ''));
                $row['currcode']       = trim((string) ($ap['currcode'] ?? $row['currcode'] ?? ''));
                $row['kurs']           = (float) ($ap['kurs'] ?? $row['kurs'] ?? 0);
                $row['docdate']        = $ap['docdate'] ?? ($row['docdate'] ?? null);
                $row['duedate']        = $ap['duedate'] ?? ($row['duedate'] ?? null);
            }
        } catch (\Throwable $e) {
            log_message('error', 'lookupHutangPengeluaranKB v_ap_outstanding: ' . $e->getMessage());
        }

        $outstanding = (float) ($row['outstanding'] ?? 0);
        $idcoa       = trim((string) ($row['idcoa'] ?? ''));
        $status      = strtoupper(trim((string) ($row['payment_status'] ?? '')));

        if ($status === 'VOID') {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'VOID',
                'message' => 'Hutang ' . $realDocno . ' sudah VOID.'
            ]);
        }

        if ($outstanding <= 0.005) {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'PAID',
                'message' => 'Hutang ' . $realDocno . ' sudah lunas / tidak ada sisa.'
            ]);
        }

        if ($idcoa === '') {
            return $this->response->setJSON([
                'status'  => false,
                'code'    => 'NO_COA',
                'message' => 'COA hutang untuk ' . $realDocno . ' tidak ditemukan.'
            ]);
        }

        $keterangan = trim((string) ($row['keterangan'] ?? ''));
        $nmSupplier = trim((string) ($row['nmsupplier'] ?? ''));
        $remarks    = '(' . $realDocno . ')';

        if ($keterangan !== '') {
            $remarks .= ' ' . $keterangan;
        } elseif ($nmSupplier !== '') {
            $remarks .= ' ' . $nmSupplier;
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Hutang ' . $realDocno . ' ditemukan.',
            'data'    => [
                'nobukti'        => $realDocno,
                'idcoa'          => $idcoa,
                'nmcoa'          => trim((string) ($row['nmcoa'] ?? '')),
                'kdsupplier'     => trim((string) ($row['kdsupplier'] ?? '')),
                'nmsupplier'     => $nmSupplier,
                'alamatsupplier' => trim((string) ($row['alamatsupplier'] ?? '')),
                'keterangan'     => $keterangan,
                'remarks'        => $remarks,
                'dk'             => 'D',
                'nilai'          => $outstanding,
                'outstanding'    => $outstanding,
                'currcode'       => trim((string) ($row['currcode'] ?? 'IDR')),
                'kurs'           => (float) ($row['kurs'] ?? 1),
                'payment_status' => $status !== '' ? $status : 'OPEN',
                'docdate'        => $row['docdate'] ?? null,
                'duedate'        => $row['duedate'] ?? null,
                'source'         => $source
            ]
        ]);
    }

    /**
     * Baris hutang GRNREC (LPB) untuk satu No. Bukti.
     */
    private function lookupHutangGrnrecRow($nobukti, $kdsupplier = '')
    {
        $sql = "
            SELECT
                BTRIM(jd.ref_docno)                                                         AS nobukti,
                BTRIM(jd.idcoa)                                                             AS idcoa,
                COALESCE(BTRIM(coa.nmcoa), '')                                              AS nmcoa,
                BTRIM(td.kdsupplier)                                                        AS kdsupplier,
                COALESCE(NULLIF(BTRIM(td.nsupplier), ''), BTRIM(COALESCE(ah.nsupplier, ''))) AS nmsupplier,
                COALESCE(BTRIM(sup.alamat), '')                                             AS alamatsupplier,
                STRING_AGG(
                    DISTINCT NULLIF(BTRIM(td.namabarang), ''),
                    ' / '
                    ORDER BY NULLIF(BTRIM(td.namabarang), '')
                )                                                                           AS keterangan,
                SUM(COALESCE(jd.kredit, 0)) - COALESCE(MAX(penggunaan.total_digunakan), 0)  AS outstanding,
                COALESCE(NULLIF(BTRIM(COALESCE(ah.currcode, '')), ''), BTRIM(COALESCE(lpb.currcode, 'IDR'))) AS currcode,
                COALESCE(NULLIF(ah.kurs, 0), NULLIF(lpb.kurs, 0), 1)                        AS kurs,
                ah.docdate,
                ah.duedate
            FROM sc_trx.jurnal_dt jd
            INNER JOIN sc_trx.jurnal_hd jh
                    ON jh.id = jd.jurnal_id
            INNER JOIN sc_trx.transaction_dt td
                    ON BTRIM(td.uniqueid) = BTRIM(jd.source_uniqueid)
            LEFT JOIN sc_trx.ap_hd ah
                   ON BTRIM(ah.source_docno) = BTRIM(jd.ref_docno)
            LEFT JOIN sc_trx.lpb lpb
                   ON BTRIM(lpb.docno) = BTRIM(jd.ref_docno)
            LEFT JOIN sc_mst.coa coa
                   ON BTRIM(coa.idcoa) = BTRIM(jd.idcoa)
            LEFT JOIN sc_mst.mstsupplier sup
                   ON BTRIM(sup.kdsupplier) = BTRIM(td.kdsupplier)
            LEFT JOIN (
                SELECT
                    BTRIM(nobukti)     AS nobukti,
                    BTRIM(noperkiraan) AS noperkiraan,
                    SUM(COALESCE(nilai, 0)) AS total_digunakan
                FROM sc_trx.jurnal_hd_penggunaan
                GROUP BY BTRIM(nobukti), BTRIM(noperkiraan)
            ) penggunaan
                   ON penggunaan.nobukti = BTRIM(jd.ref_docno)
                  AND penggunaan.noperkiraan = BTRIM(jd.idcoa)
            WHERE BTRIM(td.journal_type) = 'GRNREC'
              AND UPPER(BTRIM(jd.ref_docno)) = ?
              AND COALESCE(jd.kredit, 0) > 0
              AND BTRIM(jh.status) = 'POSTED'
              AND BTRIM(jd.status) = 'POSTED'";

        $binds = [$nobukti];

        if ($kdsupplier !== '') {
            $sql .= " AND UPPER(BTRIM(td.kdsupplier)) = ?";
            $binds[] = $kdsupplier;
        }

        $sql .= "
            GROUP BY
                jd.ref_docno, jd.idcoa, coa.nmcoa, td.kdsupplier, td.nsupplier,
                ah.nsupplier, sup.alamat, ah.currcode, lpb.currcode, ah.kurs, lpb.kurs,
                ah.docdate, ah.duedate, penggunaan.total_digunakan
            HAVING SUM(COALESCE(jd.kredit, 0)) - COALESCE(MAX(penggunaan.total_digunakan), 0) > 0
            LIMIT 1";

        return $this->db->query($sql, $binds)->getRowArray();
    }

    /**
     * Baris hutang saldo awal (OPENING_AP) untuk satu No. Bukti.
     */
    private function lookupHutangSaldoAwalRow($nobukti, $kdsupplier = '')
    {
        $sql = "
            SELECT
                BTRIM(h.source_docno) AS nobukti,
                COALESCE(
                    NULLIF(BTRIM(COALESCE(s.coa_hutang, '')), ''),
                    BTRIM(COALESCE(hist.idcoa, ''))
                ) AS idcoa,
                COALESCE(BTRIM(coa.nmcoa), '') AS nmcoa,
                BTRIM(h.kdsupplier) AS kdsupplier,
                COALESCE(
                    NULLIF(BTRIM(h.nsupplier), ''),
                    BTRIM(COALESCE(s.nsupplier, ''))
                ) AS nmsupplier,
                COALESCE(BTRIM(sup.alamat), '') AS alamatsupplier,
                COALESCE(
                    NULLIF(BTRIM(h.remarks), ''),
                    'SALDO AWAL HUTANG'
                ) AS keterangan,
                (h.nilai_hutang - COALESCE(pak.total_dipakai, 0)) AS outstanding,
                BTRIM(COALESCE(h.currcode, 'IDR')) AS currcode,
                COALESCE(h.kurs, 1) AS kurs,
                h.docdate,
                h.duedate
            FROM sc_trx.ap_hd h
            LEFT JOIN LATERAL (
                SELECT x.coa_hutang, x.nsupplier
                  FROM sc_im.ap_opening_hutang x
                 WHERE BTRIM(COALESCE(x.coa_hutang, '')) <> ''
                   AND (
                         BTRIM(COALESCE(x.ap_uniqueid, '')) = BTRIM(h.ap_uniqueid)
                      OR BTRIM(COALESCE(x.target_docno, '')) = BTRIM(h.source_docno)
                      OR (    BTRIM(x.kdsupplier) = BTRIM(h.kdsupplier)
                          AND UPPER(BTRIM(x.currcode)) = UPPER(BTRIM(h.currcode)) )
                   )
                 ORDER BY
                    CASE WHEN BTRIM(COALESCE(x.ap_uniqueid, '')) = BTRIM(h.ap_uniqueid)
                           OR BTRIM(COALESCE(x.target_docno, '')) = BTRIM(h.source_docno)
                         THEN 0 ELSE 1 END,
                    x.idurut DESC
                 LIMIT 1
            ) s ON TRUE
            LEFT JOIN LATERAL (
                SELECT u.noperkiraan AS idcoa
                  FROM sc_trx.jurnal_hd_penggunaan u
                  INNER JOIN sc_trx.ap_hd h2
                          ON BTRIM(h2.source_docno) = BTRIM(u.nobukti)
                 WHERE BTRIM(h2.kdsupplier) = BTRIM(h.kdsupplier)
                   AND UPPER(BTRIM(COALESCE(u.dk, ''))) = 'D'
                   AND BTRIM(COALESCE(u.noperkiraan, '')) <> ''
                 ORDER BY u.inputdate DESC NULLS LAST
                 LIMIT 1
            ) hist ON TRUE
            LEFT JOIN sc_mst.coa coa
                   ON BTRIM(coa.idcoa) = BTRIM(COALESCE(s.coa_hutang, hist.idcoa, ''))
            LEFT JOIN sc_mst.mstsupplier sup
                   ON BTRIM(sup.kdsupplier) = BTRIM(h.kdsupplier)
            LEFT JOIN (
                SELECT
                    BTRIM(u.nobukti) AS nobukti,
                    SUM(
                        CASE WHEN UPPER(BTRIM(COALESCE(u.dk, ''))) = 'K'
                             THEN -COALESCE(u.nilai, 0)
                             ELSE  COALESCE(u.nilai, 0) END
                    ) AS total_dipakai
                  FROM sc_trx.jurnal_hd_penggunaan u
                 WHERE BTRIM(COALESCE(u.nobukti, '')) <> ''
                   AND UPPER(BTRIM(COALESCE(u.status, 'P')))
                       NOT IN ('C', 'CANCEL', 'CANCELLED')
                 GROUP BY BTRIM(u.nobukti)
            ) pak ON pak.nobukti = BTRIM(h.source_docno)
            WHERE UPPER(BTRIM(h.source_docno)) = ?
              AND BTRIM(h.status) = 'A'";

        $binds = [$nobukti];

        if ($kdsupplier !== '') {
            $sql .= " AND UPPER(BTRIM(h.kdsupplier)) = ?";
            $binds[] = $kdsupplier;
        }

        $sql .= "
              AND (h.nilai_hutang - COALESCE(pak.total_dipakai, 0)) > 0
            LIMIT 1";

        return $this->db->query($sql, $binds)->getRowArray();
    }


    function list_trx_pengeluarankb_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_finance->get_t_pengeluarankb_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $checked = trim($lm->status) == 'F' ? 'checked' : '';

            $row[] = [
                'id' => $lm->idurut,
                'checked' => $checked
            ];



            $row[] = $lm->nobukti;
            //item
            $row[] = $lm->idcoa;
            $row[] = $lm->nmcoa;
            $row[] = $lm->remarks;
            $row[] = $lm->dk;
            $row[] = trim($lm->status) == 'F'
                ? '<span class="badge bg-success">DIPILIH</span>'
                : '<span class="badge bg-secondary text-dark">BELUM DIPILIH</span>';
            $row[] = $lm->cabang;
            $row[] = '<div class="ratakanan">'. number_format($lm->nilai, 2, '.', ',') . '</div>';
            $data[] = $row;

        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_finance->t_pengeluarankb_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_finance->t_pengeluarankb_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    /**
     * Laporan Jurnal Transaksi Pengeluaran Kas/Bank (read only).
     * Sumber jurnal: sc_trx.jurnal_hd + sc_trx.jurnal_dt (status POSTED),
     * nama supplier diambil dari dokumen sc_trx.pengeluarankb.
     */
    public function laporan_jurnal_transaksi_pengeluarankb()
    {
        try {

            // =================================================
            // GET DOCNO
            // =================================================

            $docno = trim(
                $this->request->getPost('docno')
            );


            // =================================================
            // VALIDASI
            // =================================================

            if ($docno === '') {

                return $this->response
                    ->setJSON([

                        'status'   => false,

                        'messages' => 'Doc No Pengeluaran Kas/Bank tidak ditemukan',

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

            $query = $this->m_finance
                ->q_laporan_jurnal_transaksi_pengeluarankb($params);


            $data = $query->getResultArray();


            // =================================================
            // RESPONSE
            // =================================================

            return $this->response
                ->setJSON([

                    'status'   => true,

                    'messages' => 'Data berhasil diambil',

                    'data'     => $data

                ]);

        }
        catch (\Throwable $e) {

            log_message(
                'error',
                'laporan_jurnal_transaksi_pengeluarankb: '
                . $e->getMessage()
            );


            return $this->response
                ->setJSON([

                    'status'   => false,

                    'messages' => $e->getMessage(),

                    'data'     => []

                ]);

        }

    }


    public function finalPengeluaranKB()
    {
        $db = db_connect();
        $nama = trim((string) session()->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Session nama tidak ditemukan. Silakan login kembali.'
            ]);
        }

        $idurut = trim((string) $this->request->getPost('idurut'));
        $docno  = trim((string) $this->request->getPost('docno'));

        if ($idurut === '' && $docno === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'ID atau nomor Pengeluaran Kas Bank tidak ditemukan.'
            ]);
        }

        try {
            $db->transBegin();

            $builder = $db->table('sc_tmp.pengeluarankb')
                ->where('inputby', $nama)
                ->where('status', 'E');

            if ($idurut !== '') {
                $builder->where('idurut', (int) $idurut);
            } else {
                $builder->where('docno', $docno);
            }

            $header = $builder->get()->getRowArray();

            if (!$header) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data Pengeluaran Kas Bank tidak ditemukan atau bukan milik user.'
                ]);
            }

            $idurut = (int) $header['idurut'];
            $docno  = trim((string) $header['docno']);

            /*
             * VALIDASI PERKIRAAN KAS/BANK (PRKKAS)
             * Header wajib memiliki perkiraan kas/bank agar jurnal final
             * tidak kosong. Nilai dari form dipakai bila dikirim.
             */
            $prkkas       = strtoupper(trim((string) $this->request->getPost('prkkas')));
            $nmprkkas     = trim((string) $this->request->getPost('nmprkkas'));
            $headerPrkkas = strtoupper(trim((string) ($header['prkkas'] ?? '')));

            if ($prkkas === '') {
                $prkkas = $headerPrkkas;
            }

            if ($prkkas === '') {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Perkiraan Kas/Bank pada header wajib diisi sebelum finalisasi.'
                ]);
            }

            if ($nmprkkas === '') {
                $nmprkkas = trim((string) ($header['nmprkkas'] ?? ''));
            }

            $dppFinal = (float) str_replace(
                ',',
                '',
                (string) $this->request->getPost('dpp')
            );

            $updateHeader = [
                'status'     => 'F',
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ];

            // Simpan nilai header terakhir dari form (jika dikirim).
            if ($dppFinal > 0) {
                $updateHeader['dpp'] = $dppFinal;
            }

            // Sinkronkan perkiraan kas/bank terakhir dari form.
            if ($prkkas !== $headerPrkkas) {
                $updateHeader['prkkas'] = $prkkas;
            }

            if ($nmprkkas !== '') {
                $updateHeader['nmprkkas'] = $nmprkkas;
            }

            /* SNAPSHOT LOG AKTIVITAS (SEBELUM STATUS F) */
            $logHeader = $this->financeLogFilterHeaderRow($header);

            if ($dppFinal > 0) {
                $logHeader['dpp'] = $dppFinal;
            }

            $logHeader['prkkas']   = $prkkas;
            $logHeader['nmprkkas'] = $nmprkkas;

            $logItems    = $this->financeLogItems('sc_tmp.pengeluarankb_dtl', $docno);
            $logIsUpdate = $this->financeLogExists('sc_trx.pengeluarankb', $docno);
            $logData     = array_merge($logHeader, $this->financeLogTotals($logItems));

            $logData['docno']       = $docno;
            $logData['status']      = 'F';
            $logData['jumlah_item'] = count($logItems);
            $logData['items']       = $logItems;
            $logData['mode']        = 'FINALISASI PENGELUARAN KAS/BANK';

            $db->table('sc_tmp.pengeluarankb')
                ->where('idurut', $idurut)
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->update($updateHeader);

            // Pastikan total alokasi & balance header konsisten.
            $this->recalcPengeluaranKBBalance($docno, $nama);

            if ($db->transStatus() === false) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal melakukan finalisasi Pengeluaran Kas Bank.'
                ]);
            }

            $db->transCommit();

            /* LOG AKTIVITAS : FINALISASI PENGELUARAN KAS/BANK (I.K.B.3) */
            $this->financeLogWrite($docno, $logIsUpdate ? 'U' : 'I', 'I.K.B.3', $logData);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Pengeluaran Kas Bank berhasil difinalisasi.',
                'data' => [
                    'idurut' => $idurut,
                    'docno'  => $docno,
                    'status' => 'F'
                ]
            ]);

        } catch (\Throwable $e) {
            if ($db->transStatus() !== false) {
                $db->transRollback();
            }

            log_message('error', 'finalPengeluaranKB error: ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat finalisasi Pengeluaran Kas Bank.'
            ]);
        }
    }

    public function clearfinalPengeluaranKB()
    {
        $db = db_connect();
        $nama = trim((string) session()->get('nama'));
        $urlBack = base_url('ka/finance/pengeluarankb');

        if ($nama === '') {
            return redirect()->to($urlBack);
        }

        try {
            $db->transBegin();

            $tmpRows = $db->table('sc_tmp.pengeluarankb')
                ->select('*')
                ->where('inputby', $nama)
                ->get()
                ->getResultArray();

            $logEvents = array();

            foreach ($tmpRows as $tmp) {
                $idurut  = $tmp['idurut'];
                $docnoTmp = trim((string) ($tmp['docno'] ?? ''));
                $docnoTrx = trim((string) ($tmp['docnotmp'] ?? ''));

                if ($docnoTrx === '') {
                    $docnoTrx = $docnoTmp;
                }

                /* SNAPSHOT LOG AKTIVITAS (SEBELUM BATAL REVISI / HAPUS DRAFT) */
                $eventDocno = $docnoTrx !== '' ? $docnoTrx : $docnoTmp;

                if ($eventDocno !== '') {
                    $adaHeaderFinal = $this->financeLogExists('sc_trx.pengeluarankb', $eventDocno);
                    $eventHeader    = $adaHeaderFinal
                        ? $this->financeLogHeader('sc_trx.pengeluarankb', $eventDocno)
                        : array();

                    if (empty($eventHeader)) {
                        $eventHeader = $this->financeLogFilterHeaderRow($tmp);
                    }

                    $eventItems = $this->financeLogItems('sc_trx.pengeluarankb_dtl', $eventDocno);
                    $eventData  = array_merge($eventHeader, $this->financeLogTotals($eventItems));

                    $eventData['docno']       = $eventDocno;
                    $eventData['status_lama'] = 'E';

                    if ($adaHeaderFinal) {
                        $eventData['status']      = 'F';
                        $eventData['status_baru'] = 'F';
                        $eventData['mode']        = 'BATAL REVISI PENGELUARAN KAS/BANK';
                    } else {
                        $eventData['status']      = 'DELETED';
                        $eventData['status_baru'] = 'DIHAPUS';
                        $eventData['mode']        = 'HAPUS DRAFT PENGELUARAN KAS/BANK';
                    }

                    $eventData['jumlah_item'] = count($eventItems);
                    $eventData['items']       = $eventItems;

                    $logEvents[] = array(
                        'docno'  => $eventDocno,
                        'action' => $adaHeaderFinal ? 'C' : 'D',
                        'data'   => $eventData,
                    );
                }

                // Kembalikan header permanent menjadi F
                if ($docnoTrx !== '') {
                    $db->table('sc_trx.pengeluarankb')
                        ->where('idurut', $idurut)
                        ->where('docno', $docnoTrx)
                        ->where('status', 'E')
                        ->update([
                            'status'     => 'F',
                            'updateby'   => $nama,
                            'updatedate' => date('Y-m-d H:i:s')
                        ]);

                    // Kembalikan detail permanent menjadi F
                    $db->table('sc_trx.pengeluarankb_dtl')
                        ->where('idurut', $idurut)
                        ->where('docno', $docnoTrx)
                        ->where('status', 'E')
                        ->update([
                            'status'     => 'F',
                            'updateby'   => $nama,
                            'updatedate' => date('Y-m-d H:i:s')
                        ]);
                }

                // Hapus detail temporary
                if ($docnoTmp !== '') {
                    $db->table('sc_tmp.pengeluarankb_dtl')
                        ->where('docno', $docnoTmp)
                        ->delete();
                }
            }

            // Bersihkan detail temporary milik user
            $db->table('sc_tmp.pengeluarankb_dtl')
                ->where('inputby', $nama)
                ->delete();

            // Hapus header temporary milik user
            $db->table('sc_tmp.pengeluarankb')
                ->where('inputby', $nama)
                ->delete();

            if ($db->transStatus() === false) {
                $db->transRollback();

                return redirect()->to($urlBack)
                    ->with('error', 'Gagal membersihkan Pengeluaran Kas Bank.');
            }

            $db->transCommit();

            /* LOG AKTIVITAS : BATAL REVISI PENGELUARAN KAS/BANK (I.K.B.3) */
            foreach ($logEvents as $event) {
                $eventDocno = trim((string) ($event['docno'] ?? ''));

                if ($eventDocno === '') {
                    continue;
                }

                $this->financeLogWrite(
                    $eventDocno,
                    trim((string) ($event['action'] ?? 'C')),
                    'I.K.B.3',
                    is_array($event['data'] ?? null) ? $event['data'] : array()
                );
            }

            return redirect()->to($urlBack)
                ->with('success', 'Entry Pengeluaran Kas Bank berhasil dibersihkan.');

        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'clearfinalPengeluaranKB error: ' . $e->getMessage());

            return redirect()->to($urlBack)
                ->with('error', 'Gagal membersihkan Pengeluaran Kas Bank.');
        }
    }

    function show_pengeluarankb(){
        $module = 'Pengeluaran Kas/Bank';
        $table = 'sc_trx.pengeluarankb';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.pengeluarankb');

        /* LOG AKTIVITAS : CETAK PENGELUARAN KAS/BANK (I.K.B.3) */
        if (is_string($docno) && trim($docno) !== '') {
            $logItems = $this->financeLogItems('sc_trx.pengeluarankb_dtl', $docno);
            $logData  = array_merge(
                $this->financeLogHeader('sc_trx.pengeluarankb', $docno),
                $this->financeLogTotals($logItems)
            );

            $logData['docno']       = $docno;
            $logData['jumlah_item'] = count($logItems);
            $logData['items']       = $logItems;
            $logData['mode']        = 'CETAK PENGELUARAN KAS/BANK';

            $this->financeLogWrite($docno, 'P', 'I.K.B.3', $logData);
        }

        //    $builder = $builder
        //         ->where('docno', $docno)
        //         ->update([
        //             'status'=> 'P',
        //             'printby' => $nama,
        //             'printdate' => date('Y-m-d H:i:s')
        //         ]);


        $enc_docno = $this->fiky_encryption->sealed($docno);

        //$enc_docdate= $this->fiky_encryption->sealed($docdate);
        // $enc_idlocation = $this->fiky_encryption->sealed($idlocation);
        // $enc_idgroup = $this->fiky_encryption->sealed($idgroup);
        // $enc_formheader = $this->fiky_encryption->sealed($formheader);

        $title = " Bukti Jurnal";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("ka/finance/api_pengeluarankb/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_pengeluarankb.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno);
    }

    function api_pengeluarankb(){
        $nama = trim($this->session->get('nama'));

        $dtlbranch = $this->m_global->q_master_branch()->getRowArray();
        $branch = strtoupper(trim($dtlbranch['branch']));
        $docno=trim($this->fiky_encryption->unseal($this->request->getGet('enc_docno')));
        //$docdate=trim($this->fiky_encryption->unseal($this->request->getGet('enc_docdate')));
        // $idlocation=trim($this->fiky_encryption->unseal($this->request->getGet('enc_idlocation')));
        // $idgroup=trim($this->fiky_encryption->unseal($this->request->getGet('enc_idgroup')));
        //$docno=trim($this->request->getGet('enc_docno'));

        // $ddate = explode(' - ',$docdate);
        // $tgl1 = date('Y-m-d',strtotime($ddate[0]));
        // $tgl2 = date('Y-m-d',strtotime($ddate[1]));

        if (empty($docno) or $docno==='') {
            $param_brg = "";
        } else {
            $param_brg = " and docno='$docno'";
        }

        // //idgroup
        // if (!empty($idgroup)) {
        //     $param_group=" and idgroup='$idgroup'";
        // } else {  $param_group=""; }


        $databranch = $this->m_global->q_master_branch();
        $param=" and docno='$docno'";
        $datamst = $this->m_finance->q_pengeluarankb_master($param);
        $datadtl = $this->m_finance->q_pengeluarankb_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {


            // 🔹 Ambil nmsupplier berdasarkan kdsupplier
            $kdsupplier = trim($detail->kdsupplier);

            $supplier = $this->db->query("
                SELECT nmsupplier 
                FROM sc_mst.mstsupplier 
                WHERE TRIM(kdsupplier) = ?
                LIMIT 1
            ", [$kdsupplier])->getRow();

            // 🔹 Set ke object detail
            $detail->nmsupplierdata = $supplier->nmsupplier ?? '';
            $nilai = $detail->total; // dari database

            $data['total'] = $nilai;
            $data['total_terbilang'] = strtoupper($this->terbilang($nilai));
            $detail->terbilang = $data['total_terbilang'];


            $currcode = trim($detail->currcode);

            $currency = $this->db->query("
                SELECT currname 
                FROM sc_mst.currency 
                WHERE TRIM(currcode) = ?
                LIMIT 1
            ", [$currcode])->getRow();

            $cleanedCurrname = $currency->currname ?? '';
            $cleanedCurrname = str_replace('(LUAR NEGERI)', '', $cleanedCurrname);
            $cleanedCurrname = trim($cleanedCurrname);

            $detail->currname = $cleanedCurrname;

            $prkkas = trim($detail->prkkas);
            $coa = $this->db->query("
                SELECT nmcoa 
                FROM sc_mst.coa 
                WHERE TRIM(idcoa) = ?
                LIMIT 1
            ", [$prkkas])->getRow();

            if ($coa !== null) {
                $cleanedPrkkas = trim($coa->nmcoa);
            } else {
                $cleanedPrkkas = '';
            }
            $detail->prkkasname = $cleanedPrkkas;


            $detail->namauser = $nama;

        }

        $detailRows = $datadtl->getResultArray();

        // minimum row yang ingin ditampilkan
        $minRow = 20;

        // hitung kekurangan
        $kurang = $minRow - count($detailRows);

        // =========================
        // DATA ASLI = dummy 0
        // =========================
        foreach ($detailRows as &$row) {
            $row['dummy'] = 0;
        }

        // =========================
        // TAMBAHKAN ROW KOSONG
        // =========================
        if ($kurang > 0) {

            for ($i = 0; $i < $kurang; $i++) {

                $detailRows[] = [

                    // penanda row kosong
                    'dummy'        => 1,

                    // field existing
                    'idcoa'        => '',
                    'nobukti'      => '',
                    'remarks'   => '',
                    'dk'        => '',
                    'kredit'       => '',
                    'nilai'        => ''

                ];
            }
        }

        header("Content-Type: text/json");
        return json_encode(
            array(

                'info' => array([
                    //'date1' => date('d-m-Y',strtotime($tgl1)),
                    //'date2' => date('d-m-Y',strtotime($tgl2)),
                    'date1' => date('d-m-Y'),
                    'date2' => date('d-m-Y'),
                    'datenow' => date('d-m-Y'),
                    'userid' => $nama,
                    'param' => $param,

                ]
                ),
                'branch' => $databranch->getResult(),
                'master' => $datamst->getResult(),
                'detail' => $detailRows,
            ), JSON_PRETTY_PRINT);
    }



    public function loadPerSupplier()
    {
        $kdsupplier = $this->request->getGet('kdsupplier');

        if (empty($kdsupplier)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Kode supplier tidak boleh kosong'
            ]);
        }

        // proses/query berdasarkan supplier
        $data = $this->m_finance->loadPerSupplier($kdsupplier);

        return $this->response->setJSON([
            'status' => true,
            'data'   => $data
        ]);
    }


    /* =====================================================================
     * IMPORT PENGELUARAN KAS / BANK
     * ---------------------------------------------------------------------
     * Alur: unggah Excel -> staging sc_im.pengeluarankb_mst_imp /
     *       pengeluarankb_dtl_imp -> kroscek -> simpan final.
     * Simpan final menulis draft sc_tmp.pengeluarankb (status E -> F)
     * sehingga trigger sc_tmp.pengeluarankb_finalize() menulis
     * sc_trx.pengeluarankb(_dtl), sc_trx.jurnal_hd_penggunaan, dan
     * sc_trx.transaction_dt (BANKOT). Staging sc_im dibersihkan setelah
     * seluruh dokumen terverifikasi.
     * ===================================================================== */

    /** Nama file template import Pengeluaran Kas/Bank. */
    private function pkgImportTemplateFile(): string
    {
        return 'template_import_pengeluaran_kasbank.xlsx';
    }

    /** Hak input pada menu Pengeluaran Kas/Bank (I.K.B.3). */
    private function pkgImportCanInput(): bool
    {
        $role = trim((string) $this->session->get('roleid'));
        $row  = $this->m_role->detail_user_akses($role, 'I.K.B.3')->getRowArray();

        return isset($row['a_input']) && trim((string) $row['a_input']) === 't';
    }

    /** Normalisasi label kolom template: hanya huruf/angka, uppercase. */
    private function pkgImportLabel(string $label): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($label)));
    }

    /**
     * Kontrak kolom template import Pengeluaran Kas/Bank (18 kolom).
     * Label kembar (NOBUKTI dan NILAI) dibedakan berdasarkan urutan
     * kemunculan: kolom blok header dipetakan lebih dulu, sisanya detail.
     */
    private function pkgImportColumnRules(): array
    {
        return [
            ['CABANG', 'cabang'],
            ['NOBUKTI', 'nobukti'],
            ['TGL', 'tanggal'],
            ['PPREFERENSI', 'pp'],
            ['SUPPID', 'kdsupplier'],
            ['NAMA', 'nmsupplier_header'],
            ['CURRCODE', 'currcode'],
            ['CURIDR', 'kurs'],
            ['PRKKASBANK', 'prkkas'],
            ['NILAI', 'nilai_header'],
            ['KETERANGANHEADER', 'keterangan_header'],
            ['NOBUKTI', 'nobukti_dtl'],
            ['KODEPERK', 'kode_perk'],
            ['KETERANGAN', 'keterangan_detail'],
            ['DK', 'dk'],
            ['COSTPROFITCENTER', 'cabang_dtl'],
            ['JOB', 'job'],
            ['NILAI', 'nilai'],
        ];
    }

    /**
     * Kolom wajib pada file import (selain kolom pelengkap).
     * No.Bukti detail tidak wajib ada karena boleh kosong (mengikuti input
     * manual Pengeluaran Kas/Bank); yang wajib adalah Kode Perk. (perkiraan).
     */
    private function pkgImportRequiredKeys(): array
    {
        return [
            'cabang' => 'CABANG',
            'nobukti' => 'NOBUKTI',
            'tanggal' => 'TGL',
            'kdsupplier' => 'SUPP ID',
            'prkkas' => 'PRK KAS/BANK',
            'nilai_header' => 'NILAI (header)',
            'kode_perk' => 'Kode Perk.',
            'dk' => 'DK',
            'nilai' => 'Nilai (detail)',
        ];
    }

    /**
     * Halaman import Pengeluaran Kas/Bank.
     * Menampilkan hasil staging (sc_im) + kroscek live sebelum simpan final.
     */
    public function importPengeluaranKB()
    {
        $data['title'] = 'Import Pengeluaran Kas/Bank';
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        /* CODE UNTUK VERSI */
        $kodemenu = 'I.K.B.3';
        $versirelease = 'I.K.B.3/01';
        $releasedate = date('2025-04-12 00:00:00');
        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows'];
        $data['y'] = $x['res'];
        $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version'] = $versidb;
        /* END CODE UNTUK VERSI */

        $role = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $data['message'] = '';
        $data['templateFile'] = $this->pkgImportTemplateFile();
        $data['stagingInstalled'] = $this->m_finance->pkgImportStagingInstalled();

        $crosscheck = $data['stagingInstalled']
            ? $this->pkgImportCrosscheckAll($nama)
            : ['docs' => [], 'errors' => [], 'warnings' => [], 'ok' => true];

        $flashErrors = $this->session->getFlashdata('pkg_import_errors');
        $flashWarnings = $this->session->getFlashdata('pkg_import_warnings');

        $data['docs'] = $crosscheck['docs'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors) ? $flashErrors : $crosscheck['errors'];
        $data['importWarnings'] = is_array($flashWarnings) && !empty($flashWarnings) ? $flashWarnings : $crosscheck['warnings'];
        $data['crosscheckOk'] = $crosscheck['ok'];
        $data['crosscheckPassed'] = $this->pkgImportCrosscheckIsFresh($nama);
        $data['canInput'] = $this->pkgImportCanInput();
        $data['canSave'] = $crosscheck['ok'] && !empty($crosscheck['docs'])
            && $data['crosscheckPassed'] && $data['canInput'];

        $totalDebit = 0;
        $totalKredit = 0;
        $totalDetail = 0;
        $totalNilai = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalDebit += (float) ($doc['total_debit'] ?? 0);
            $totalKredit += (float) ($doc['total_kredit'] ?? 0);
            $totalNilai += (float) ($doc['nilai_header'] ?? 0);
            $totalDetail += count($doc['details'] ?? []);
        }
        $data['totalDebit'] = $totalDebit;
        $data['totalKredit'] = $totalKredit;
        $data['totalNilai'] = $totalNilai;
        $data['totalDetail'] = $totalDetail;

        return $this->template->render('finance/finance/v_import_pengeluarankb', $data);
    }

    /**
     * Unduh template import Pengeluaran Kas/Bank.
     * File statis: assets/files/template_import_jaccounting/
     *              template_import_pengeluaran_kasbank.xlsx
     */
    public function downloadTemplatePengeluaranKB()
    {
        $fileName = $this->pkgImportTemplateFile();
        $path = FCPATH . 'assets/files/template_import_jaccounting/' . $fileName;

        if (!is_file($path)) {
            log_message('error', 'Template import Pengeluaran Kas/Bank tidak ditemukan: {path}', ['path' => $path]);
            return redirect()->to(base_url('ka/finance/importPengeluaranKB'))
                ->with('error', 'File template import tidak ditemukan pada server. Hubungi administrator.');
        }

        return $this->response->download($path, null, true)->setFileName($fileName);
    }



    /** Baca file import: pilih sheet yang memuat baris header template. */
    private function pkgImportReadRows(string $path): array
    {
        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            return $this->readExcel($path);
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $fallback = [];

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) {
                $fallback = $rows;
            }

            foreach (array_slice($rows, 0, 10) as $row) {
                $cells = array_map(fn($v) => $this->pkgImportLabel((string) $v), (array) $row);
                if (in_array('NOBUKTI', $cells, true) && in_array('KODEPERK', $cells, true)) {
                    return $rows;
                }
            }
        }

        return $fallback;
    }

    /** Petakan baris header template menjadi indeks kolom per kunci data. */
    private function pkgImportHeaderIndex(array $headerCells): array
    {
        $index = [];
        $rules = $this->pkgImportColumnRules();

        foreach ($headerCells as $i => $label) {
            $loose = $this->pkgImportLabel((string) $label);
            if ($loose === '') {
                continue;
            }

            foreach ($rules as $rule) {
                [$pattern, $key] = $rule;
                if (array_key_exists($key, $index)) {
                    continue;
                }
                if ($loose === $pattern || str_starts_with($loose, $pattern)) {
                    $index[$key] = $i;
                    break;
                }
            }
        }

        return $index;
    }

    /**
     * Baca baris file import menjadi dokumen Pengeluaran Kas/Bank (header +
     * detail) sekaligus memvalidasi kolom wajib, master cabang/supplier/
     * perkiraan, tanggal, DK, mata uang dan keseimbangan NILAI.
     */
    private function pkgImportParseRows(array $rows): array
    {
        $errors = [];
        $warnings = [];
        $docs = [];

        if (empty($rows)) {
            return ['docs' => [], 'errors' => [['row' => 0, 'docno' => '', 'message' => 'File kosong, tidak ada baris yang dapat dibaca.']], 'warnings' => []];
        }

        $headerIndex = null;
        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $cells = array_map(fn($v) => $this->pkgImportLabel((string) $v), (array) $row);
            if (in_array('NOBUKTI', $cells, true) && in_array('KODEPERK', $cells, true)) {
                $headerIndex = $idx;
                break;
            }
        }

        if ($headerIndex === null) {
            return ['docs' => [], 'errors' => [['row' => 1, 'docno' => '', 'message' => 'Baris header template (NOBUKTI + Kode Perk.) tidak ditemukan. Gunakan template import Pengeluaran Kas/Bank.']], 'warnings' => []];
        }

        $headerCells = array_map(static fn($v) => (string) $v, (array) $rows[$headerIndex]);
        $index = $this->pkgImportHeaderIndex($headerCells);

        $missing = [];
        foreach ($this->pkgImportRequiredKeys() as $key => $label) {
            if (!array_key_exists($key, $index)) {
                $missing[] = $label;
            }
        }
        if (!empty($missing)) {
            return ['docs' => [], 'errors' => [['row' => $headerIndex + 1, 'docno' => '', 'message' => 'Kolom template belum lengkap: ' . implode(', ', $missing) . '.']], 'warnings' => []];
        }

        $coaMap = $this->jupImportCoaMap();
        $branchMap = $this->jupImportBranchMap();
        $supplierMap = $this->m_finance->pkgImportSupplierMap();
        $sessionBranch = trim((string) $this->session->get('idbranchjob'));

        foreach (array_slice($rows, $headerIndex + 1) as $offset => $row) {
            $excelRow = $headerIndex + 2 + $offset;
            $row = (array) $row;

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

            $cell = static fn(string $key) => isset($index[$key]) ? trim((string) ($row[$index[$key]] ?? '')) : '';

            $docno = strtoupper($cell('nobukti'));
            $rowErrors = [];

            if ($docno === '') {
                $rowErrors[] = 'NOBUKTI wajib diisi.';
            } elseif (strlen($docno) > 30) {
                $rowErrors[] = 'NOBUKTI maksimal 30 karakter.';
            } elseif (!preg_match('/\d$/', $docno)) {
                $rowErrors[] = 'NOBUKTI harus diakhiri angka (aturan penomoran dokumen).';
            }

            [$cabang, $cabangError] = $this->jupImportResolveBranch($cell('cabang'), $branchMap, $sessionBranch);
            if ($cabangError !== '') {
                $rowErrors[] = $cabangError;
            }

            $tanggalRaw = $cell('tanggal');
            $docdate = $tanggalRaw === '' ? date('Y-m-d') : $this->jupImportParseDate($tanggalRaw);
            if ($docdate === null) {
                $rowErrors[] = 'TGL tidak valid, gunakan format DD-MM-YYYY dan tanggal harus ada pada kalender.';
            }

            $nilaiHeader = $this->jupImportParseAmount($cell('nilai_header'));
            if ($cell('nilai_header') === '') {
                $rowErrors[] = 'NILAI header wajib diisi.';
            } elseif ($nilaiHeader <= 0) {
                $rowErrors[] = 'NILAI header harus lebih besar dari 0.';
            }

            $pp = strtoupper(substr($cell('pp'), 0, 20));

            $kdsupplier = strtoupper($cell('kdsupplier'));
            if ($kdsupplier === '') {
                $rowErrors[] = 'SUPP ID wajib diisi.';
            }

            $prkkas = strtoupper($cell('prkkas'));
            if ($prkkas === '') {
                $rowErrors[] = 'PRK KAS/BANK wajib diisi.';
            } elseif (!isset($coaMap[$prkkas])) {
                $rowErrors[] = 'PRK KAS/BANK ' . $prkkas . ' tidak terdaftar pada master perkiraan.';
            }

            $currcode = strtoupper($cell('currcode'));
            if ($currcode === '') {
                $currcode = 'IDR';
            } elseif (strlen($currcode) > 3) {
                $rowErrors[] = 'CURRCODE maksimal 3 karakter.';
            }

            $kurs = $this->jupImportParseAmount($cell('kurs'));
            if ($currcode === 'IDR') {
                $kurs = 1;
            } elseif ($kurs <= 0) {
                $rowErrors[] = 'CUR/IDR wajib diisi (lebih besar dari 0) untuk mata uang selain IDR.';
            }

            $keteranganHeader = $cell('keterangan_header');

            // No.Bukti detail opsional (boleh kosong) seperti input manual
            // Pengeluaran Kas/Bank. Yang wajib adalah Kode Perk. (perkiraan).
            $nobuktiDtl = strtoupper(substr($cell('nobukti_dtl'), 0, 30));

            $kodePerk = strtoupper($cell('kode_perk'));
            if ($kodePerk === '') {
                $rowErrors[] = 'Kode Perk. wajib diisi.';
            } elseif (!isset($coaMap[$kodePerk])) {
                $rowErrors[] = 'Kode Perk. ' . $kodePerk . ' tidak terdaftar pada master perkiraan.';
            }

            $dkRaw = strtoupper($cell('dk'));
            if (in_array($dkRaw, ['D', 'DEBIT', 'DEBET', 'DR'], true)) {
                $dk = 'D';
            } elseif (in_array($dkRaw, ['K', 'KREDIT', 'CREDIT', 'CR'], true)) {
                $dk = 'K';
            } else {
                $dk = '';
                $rowErrors[] = 'DK harus D atau K.';
            }

            $nilai = $this->jupImportParseAmount($cell('nilai'));
            if ($cell('nilai') === '') {
                $rowErrors[] = 'Nilai detail wajib diisi.';
            } elseif ($nilai <= 0) {
                $rowErrors[] = 'Nilai detail harus lebih besar dari 0.';
            }

            $remarks = $cell('keterangan_detail');
            if ($remarks === '') {
                $rowErrors[] = 'Keterangan detail wajib diisi.';
            }

            $cabangDtlRaw = $cell('cabang_dtl');
            if ($cabangDtlRaw === '') {
                $cabangDtl = $cabang;
                $cabangDtlError = '';
            } else {
                [$cabangDtl, $cabangDtlError] = $this->jupImportResolveBranch($cabangDtlRaw, $branchMap, $cabang);
            }
            if ($cabangDtlError !== '') {
                $rowErrors[] = 'Cost/Profit Center: ' . $cabangDtlError;
            }

            if (!empty($rowErrors)) {
                foreach ($rowErrors as $msg) {
                    $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => $msg];
                }
                continue;
            }

            $headerKey = [
                'cabang' => $cabang,
                'docdate' => $docdate,
                'pp' => $pp,
                'kdsupplier' => $kdsupplier,
                'currcode' => $currcode,
                'kurs' => round($kurs, 6),
                'prkkas' => $prkkas,
                'nilai_header' => round($nilaiHeader, 2),
                'keterangan' => $keteranganHeader,
            ];

            if (!isset($docs[$docno])) {
                $master = $supplierMap[$kdsupplier] ?? null;
                if ($master === null) {
                    $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => 'SUPP ID ' . $kdsupplier . ' tidak terdaftar pada master supplier.'];
                    continue;
                }

                $docs[$docno] = array_merge($headerKey, [
                    'docno' => $docno,
                    'nmsupplier' => strtoupper((string) $master['nmsupplier']),
                    'alamatsupplier' => strtoupper((string) $master['alamat']),
                    'jthtempo' => (float) $master['jthtempo'],
                    'nmprkkas' => strtoupper((string) ($coaMap[$prkkas] ?? '')),
                    'row_no' => $excelRow,
                    'details' => [],
                ]);

                $nmFile = $cell('nmsupplier_header');
                if ($nmFile !== '' && strtoupper($nmFile) !== strtoupper((string) $master['nmsupplier'])) {
                    $warnings[] = [
                        'row' => $excelRow,
                        'docno' => $docno,
                        'message' => 'NAMA SUPP pada file (' . $nmFile . ') berbeda dengan master (' . $master['nmsupplier'] . '); yang dipakai adalah master.',
                    ];
                }
            } else {
                $labels = [
                    'cabang' => 'CABANG',
                    'docdate' => 'TGL',
                    'pp' => 'PP/REFERENSI',
                    'kdsupplier' => 'SUPP ID',
                    'prkkas' => 'PRK KAS/BANK',
                    'currcode' => 'CURRCODE',
                    'kurs' => 'CUR/IDR',
                    'nilai_header' => 'NILAI (header)',
                    'keterangan' => 'KETERANGAN HEADER',
                ];

                $mismatch = [];
                foreach ($labels as $key => $label) {
                    $same = in_array($key, ['kurs', 'nilai_header'], true)
                        ? abs((float) $docs[$docno][$key] - (float) $headerKey[$key]) <= 0.005
                        : $docs[$docno][$key] === $headerKey[$key];

                    if (!$same) {
                        $mismatch[] = $label;
                    }
                }

                if (!empty($mismatch)) {
                    $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => implode(', ', $mismatch) . ' berbeda dengan baris sebelumnya untuk NOBUKTI yang sama.'];
                    continue;
                }
            }

            $line = count($docs[$docno]['details']) + 1;

            $docs[$docno]['details'][] = [
                'row_no' => $excelRow,
                'nobukti' => $nobuktiDtl,
                'idcoa' => $kodePerk,
                'nmcoa' => strtoupper((string) ($coaMap[$kodePerk] ?? '')),
                'remarks' => $remarks,
                'dk' => $dk,
                'cabang' => $cabangDtl,
                'nilai' => round($nilai, 2),
                'nilaiakhir' => round($nilai * $kurs, 2),
                'currcode' => $currcode,
                'kurs' => round($kurs, 6),
                'job' => strtoupper(substr($cell('job'), 0, 30)),
                'uniqueid' => hash('sha256', 'PKGIMPORT|' . $docno . '|' . $line . '|' . $kodePerk . '|' . $nilai . '|' . $dk . '|' . $remarks),
            ];
        }

        foreach ($docs as $docno => $doc) {
            if (empty($doc['details'])) {
                $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' tidak memiliki baris detail.'];
                continue;
            }

            $debit = 0;
            $kredit = 0;
            foreach ($doc['details'] as $dtl) {
                if ($dtl['dk'] === 'D') {
                    $debit += (float) $dtl['nilai'];
                } else {
                    $kredit += (float) $dtl['nilai'];
                }
            }

            // Pengeluaran Kas/Bank: NILAI header = DEBIT - KREDIT.
            $selisih = round((float) $doc['nilai_header'] - ($debit - $kredit), 2);
            if (abs($selisih) > 0.05) {
                $errors[] = [
                    'row' => $doc['row_no'],
                    'docno' => $docno,
                    'message' => 'NILAI header (' . number_format((float) $doc['nilai_header'], 2)
                        . ') tidak sama dengan DEBIT - KREDIT (' . number_format($debit - $kredit, 2)
                        . '), selisih ' . number_format($selisih, 2) . '.',
                ];
            }
        }

        if (empty($docs) && empty($errors)) {
            $errors[] = ['row' => $headerIndex + 2, 'docno' => '', 'message' => 'Tidak ada baris data pada file.'];
        }

        return ['docs' => $docs, 'errors' => $errors, 'warnings' => $warnings];
    }

    /**
     * Unggah file import Pengeluaran Kas/Bank: baca, validasi, lalu tulis ke
     * staging sc_im.pengeluarankb_mst_imp / pengeluarankb_dtl_imp milik user.
     * Belum menyentuh transaksi final.
     */
    public function prosesImportPengeluaranKB()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/finance/importPengeluaranKB');

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->pkgImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Pengeluaran Kas/Bank.');
        }

        if (!$this->m_finance->pkgImportStagingInstalled()) {
            return redirect()->to($redirect)->with('error', 'Fasilitas staging import belum tersedia. Hubungi administrator sistem.');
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

        $uploadPath = WRITEPATH . 'uploads/import_pengeluarankb/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama !== '' ? $nama : 'user');
        $newName  = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportPengeluaranKB gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->pkgImportReadRows($path);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportPengeluaranKB gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }
        @unlink($path);

        $parsed = $this->pkgImportParseRows($rows);
        if (!empty($parsed['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid. Perbaiki file lalu unggah ulang.')
                ->with('pkg_import_errors', $parsed['errors'])
                ->with('pkg_import_warnings', $parsed['warnings'] ?? []);
        }

        $docs = array_values($parsed['docs']);
        if (empty($docs)) {
            return redirect()->to($redirect)->with('error', 'Tidak ada dokumen yang dapat diimport dari file tersebut.');
        }

        $db      = $this->db;
        $now     = date('Y-m-d H:i:s');
        $nDetail = 0;

        $db->transBegin();

        try {
            // Staging upload sebelumnya milik user ini dibersihkan agar tidak menumpuk.
            $this->m_finance->pkgImportClearStaging($nama);

            foreach ($docs as $doc) {
                $db->table('sc_im.pengeluarankb_mst_imp')->insert([
                    'docno'          => $doc['docno'],
                    'docdate'        => $doc['docdate'],
                    'cabang'         => $doc['cabang'],
                    'pemohon'        => strtoupper($nama),
                    'kdsupplier'     => $doc['kdsupplier'],
                    'nmsupplier'     => $doc['nmsupplier'],
                    'alamatsupplier' => $doc['alamatsupplier'],
                    'prkkas'         => $doc['prkkas'],
                    'nmprkkas'       => $doc['nmprkkas'],
                    'np'             => '',
                    'jthtempo'       => $doc['jthtempo'],
                    'isinclusive'    => 'N',
                    'currcode'       => $doc['currcode'],
                    'kurs'           => $doc['kurs'],
                    'dpp'            => $doc['nilai_header'],
                    'jumlahpajak'    => 0,
                    'total'          => $doc['nilai_header'],
                    'status'         => 'E',
                    'keterangan'     => $doc['keterangan'],
                    'balance'        => 0,
                    'inputby'        => $nama,
                    'inputdate'      => $now,
                    'total_item'     => count($doc['details']),
                ]);

                $detailRows = [];
                foreach ($doc['details'] as $dtl) {
                    $detailRows[] = [
                        'docno'          => $doc['docno'],
                        'nobukti'        => $dtl['nobukti'],
                        'idcoa'          => $dtl['idcoa'],
                        'nmcoa'          => $dtl['nmcoa'],
                        'remarks'        => $dtl['remarks'],
                        'dk'             => $dtl['dk'],
                        'cabang'         => $dtl['cabang'],
                        'nilai'          => $dtl['nilai'],
                        'nilaiakhir'     => $dtl['nilaiakhir'],
                        'currcode'       => $doc['currcode'],
                        'kurs'           => $doc['kurs'],
                        'currcode_trans' => $doc['currcode'],
                        'kurs_trans'     => $doc['kurs'],
                        'nilai_trans'    => $dtl['nilai'],
                        'uniqueid'       => $dtl['uniqueid'],
                        'status'         => 'E',
                        'inputby'        => $nama,
                        'inputdate'      => $now,
                        'jurnalref'      => 'YES',
                        'nilai_ref'      => $dtl['nilai'],
                    ];
                }

                foreach (array_chunk($detailRows, 200) as $chunk) {
                    $db->table('sc_im.pengeluarankb_dtl_imp')->insertBatch($chunk);
                }

                $nDetail += count($detailRows);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportPengeluaranKB gagal menyimpan staging: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $e->getMessage());
        }

        // Staging berubah: tanda kroscek lama tidak berlaku lagi.
        $this->pkgImportClearCrosscheckPassed();

        return redirect()->to($redirect)
            ->with('success', 'Upload berhasil: ' . count($docs) . ' dokumen / ' . $nDetail . ' baris detail masuk ke staging. Periksa hasil kroscek lalu lakukan simpan final.')
            ->with('pkg_import_warnings', $parsed['warnings'] ?? []);
    }

    /** Muat staging user lalu kroscek terhadap transaksi final. */
    private function pkgImportCrosscheckAll(string $nama): array
    {
        if (!$this->m_finance->pkgImportStagingInstalled()) {
            return ['docs' => [], 'errors' => [], 'warnings' => [], 'ok' => true];
        }

        $headers = $this->m_finance->pkgImportStagingHeaders($nama);
        $details = $this->m_finance->pkgImportStagingDetails($nama);

        return $this->pkgImportCrosscheck($headers, $details);
    }

    /**
     * Sidik staging: dipakai agar kroscek yang disetujui benar-benar milik
     * data yang sedang ditampilkan (bukan staging lama).
     */
    private function pkgImportStagingSignature(string $nama, array $headers, array $details): string
    {
        $parts = ['U|' . $nama];

        foreach ($headers as $row) {
            $parts[] = 'H|' . (string) ($row['idurut'] ?? '')
                . '|' . trim((string) ($row['docno'] ?? ''))
                . '|' . trim((string) ($row['docdate'] ?? ''))
                . '|' . (string) ($row['total'] ?? '');
        }

        foreach ($details as $row) {
            $parts[] = 'D|' . (string) ($row['idurut'] ?? '')
                . '|' . trim((string) ($row['docno'] ?? ''))
                . '|' . trim((string) ($row['nobukti'] ?? ''))
                . '|' . (string) ($row['nilai'] ?? '')
                . '|' . trim((string) ($row['dk'] ?? ''));
        }

        return hash('sha256', implode("\n", $parts));
    }

    /** Tandai bahwa kroscek untuk staging saat ini sudah disetujui user. */
    private function pkgImportSetCrosscheckPassed(string $nama): void
    {
        $headers = $this->m_finance->pkgImportStagingHeaders($nama);
        $details = $this->m_finance->pkgImportStagingDetails($nama);

        $this->session->set('pkg_import_crosscheck', $this->pkgImportStagingSignature($nama, $headers, $details));
        $this->session->set('pkg_import_crosscheck_time', time());
    }

    /** Hapus tanda kroscek (setelah upload baru, batal, atau simpan final). */
    private function pkgImportClearCrosscheckPassed(): void
    {
        $this->session->remove('pkg_import_crosscheck');
        $this->session->remove('pkg_import_crosscheck_time');
    }

    /** Apakah kroscek yang disetujui masih berlaku untuk staging saat ini. */
    private function pkgImportCrosscheckIsFresh(string $nama): bool
    {
        $saved = trim((string) $this->session->get('pkg_import_crosscheck'));
        if ($saved === '' || !$this->m_finance->pkgImportStagingInstalled()) {
            return false;
        }

        $headers = $this->m_finance->pkgImportStagingHeaders($nama);
        if (empty($headers)) {
            return false;
        }

        $details = $this->m_finance->pkgImportStagingDetails($nama);
        $signature = $this->pkgImportStagingSignature($nama, $headers, $details);

        if (!hash_equals($saved, $signature)) {
            return false;
        }

        $stamp = (int) $this->session->get('pkg_import_crosscheck_time');

        return $stamp > 0 && (time() - $stamp) <= 1800;
    }

    /**
     * Kroscek staging import Pengeluaran Kas/Bank terhadap transaksi final.
     * Diperiksa: duplikasi NOBUKTI di staging, keberadaan NOBUKTI pada
     * transaksi final, kelengkapan detail, keseimbangan NILAI header terhadap
     * (DEBIT - KREDIT), master perkiraan, No.Bukti detail pada menu NDK/LPB
     * (hanya peringatan, tidak menghalangi simpan final), serta periode
     * akuntansi yang tutup.
     */
    private function pkgImportCrosscheck(array $headers, array $details): array
    {
        $errors   = [];
        $warnings = [];

        if (empty($headers)) {
            return ['docs' => [], 'errors' => [], 'warnings' => [], 'ok' => false];
        }

        $closedPeriods = $this->m_finance->jupImportClosedPeriods();
        $coaMap        = $this->jupImportCoaMap();

        $docnos = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno !== '') {
                $docnos[$docno] = true;
            }
        }
        $docnos = array_keys($docnos);

        $existingMap = array_fill_keys($this->m_finance->pkgImportExistingDocnos($docnos), true);

        // No.Bukti detail opsional: bila diisi wajib berasal dari dokumen
        // NDK / LPB yang aktif; bila kosong tetap boleh diposting.
        $nobuktiList = [];
        foreach ($details as $detail) {
            $nobukti = strtoupper(trim((string) ($detail['nobukti'] ?? '')));
            if ($nobukti !== '') {
                $nobuktiList[$nobukti] = true;
            }
        }
        $validNobukti = $this->m_finance->pkgImportValidNobuktiMap(array_keys($nobuktiList));

        $detailsByDoc = [];
        foreach ($details as $detail) {
            $docno = trim((string) ($detail['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }

            $nobukti = strtoupper(trim((string) ($detail['nobukti'] ?? '')));

            $detailsByDoc[$docno][] = [
                'idurut'        => (int) ($detail['idurut'] ?? 0),
                'row_no'        => (int) ($detail['idurut'] ?? 0),
                'nobukti'       => $nobukti,
                'nobukti_valid' => $nobukti !== '' && isset($validNobukti[$nobukti]),
                'idcoa'         => strtoupper(trim((string) ($detail['idcoa'] ?? ''))),
                'nmcoa'         => trim((string) ($detail['nmcoa'] ?? '')),
                'remarks'       => (string) ($detail['remarks'] ?? ''),
                'dk'            => strtoupper(trim((string) ($detail['dk'] ?? ''))),
                'cabang'        => trim((string) ($detail['cabang'] ?? '')),
                'nilai'         => (float) ($detail['nilai'] ?? 0),
                'nilaiakhir'    => (float) ($detail['nilaiakhir'] ?? 0),
                'currcode'      => trim((string) ($detail['currcode'] ?? 'IDR')),
                'kurs'          => (float) ($detail['kurs'] ?? 1),
                'job'           => '',
            ];
        }

        $docs = [];
        $seen = [];

        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }

            if (isset($seen[$docno])) {
                $errors[] = [
                    'row'     => (int) ($header['idurut'] ?? 0),
                    'docno'   => $docno,
                    'message' => 'NOBUKTI ' . $docno . ' muncul lebih dari satu kali pada staging import.',
                ];
                continue;
            }
            $seen[$docno] = true;

            $rows        = $detailsByDoc[$docno] ?? [];
            $totalDebit  = 0.0;
            $totalKredit = 0.0;

            foreach ($rows as $row) {
                $nilai = (float) $row['nilai'];
                if (in_array($row['dk'], ['D', 'DEBIT', 'DEBET', 'DR'], true)) {
                    $totalDebit += $nilai;
                } else {
                    $totalKredit += $nilai;
                }
            }

            $totalDebit  = round($totalDebit, 2);
            $totalKredit = round($totalKredit, 2);
            $nilaiHeader = round((float) ($header['total'] ?? 0), 2);
            $selisih     = round($totalDebit - $totalKredit - $nilaiHeader, 2);

            $docdate  = trim((string) ($header['docdate'] ?? ''));
            $currcode = strtoupper(trim((string) ($header['currcode'] ?? 'IDR')));
            $kurs     = (float) ($header['kurs'] ?? 0);

            $docs[] = [
                'docno'          => $docno,
                'docdate'        => $docdate,
                'cabang'         => trim((string) ($header['cabang'] ?? '')),
                'pp'             => trim((string) ($header['pp'] ?? '')),
                'kdsupplier'     => strtoupper(trim((string) ($header['kdsupplier'] ?? ''))),
                'nmsupplier'     => trim((string) ($header['nmsupplier'] ?? '')),
                'alamatsupplier' => trim((string) ($header['alamatsupplier'] ?? '')),
                'jthtempo'       => (float) ($header['jthtempo'] ?? 0),
                'currcode'       => $currcode,
                'kurs'           => $kurs,
                'prkkas'         => strtoupper(trim((string) ($header['prkkas'] ?? ''))),
                'nmprkkas'       => trim((string) ($header['nmprkkas'] ?? '')),
                'nilai_header'   => $nilaiHeader,
                'keterangan'     => trim((string) ($header['keterangan'] ?? '')),
                'row_no'         => (int) ($header['idurut'] ?? 0),
                'total_debit'    => $totalDebit,
                'total_kredit'   => $totalKredit,
                'selisih'        => $selisih,
                'detail_count'   => count($rows),
                'exists'         => isset($existingMap[$docno]),
                'closed'         => false,
                'details'        => $rows,
            ];

            $last = count($docs) - 1;

            $this->pkgImportCrosscheckRules($docs[$last], $coaMap, $closedPeriods, $errors, $warnings);
        }

        return [
            'docs'     => $docs,
            'errors'   => $errors,
            'warnings' => $warnings,
            'ok'       => empty($errors),
        ];
    }

    /**
     * Aturan kroscek per dokumen staging (dipisah agar mudah dibaca).
     * Dipanggil dengan referensi agar status periode tutup dapat disimpan.
     */
    private function pkgImportCrosscheckRules(array &$doc, array $coaMap, array $closedPeriods, array &$errors, array &$warnings): void
    {
        $docno = $doc['docno'];

        if ($doc['detail_count'] === 0) {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' tidak memiliki baris detail.'];
        }

        if ($doc['detail_count'] > 0 && abs((float) $doc['selisih']) > 0.05) {
            $errors[] = [
                'row'     => $doc['row_no'],
                'docno'   => $docno,
                'message' => 'NOBUKTI ' . $docno . ': NILAI header (' . number_format((float) $doc['nilai_header'], 2)
                    . ') tidak sama dengan DEBIT - KREDIT (' . number_format((float) $doc['total_debit'] - (float) $doc['total_kredit'], 2)
                    . '), selisih ' . number_format((float) $doc['selisih'], 2) . '.',
            ];
        }

        if ($doc['kdsupplier'] === '') {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' belum memiliki SUPP ID.'];
        }

        if ($doc['prkkas'] === '' || !isset($coaMap[$doc['prkkas']])) {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'PRK KAS/BANK ' . $doc['prkkas'] . ' pada NOBUKTI ' . $docno . ' tidak terdaftar pada master perkiraan.'];
        }

        if ($doc['currcode'] !== '' && $doc['currcode'] !== 'IDR' && (float) $doc['kurs'] <= 0) {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'CUR/IDR NOBUKTI ' . $docno . ' harus lebih besar dari 0 karena CURRCODE ' . $doc['currcode'] . '.'];
        }

        foreach ($doc['details'] as $i => $row) {
            $idcoa = strtoupper(trim((string) ($row['idcoa'] ?? '')));
            if ($idcoa === '' || !isset($coaMap[$idcoa])) {
                $errors[] = [
                    'row'     => (int) ($row['row_no'] ?? $doc['row_no']),
                    'docno'   => $docno,
                    'message' => 'Kode Perk. ' . ($idcoa === '' ? '(kosong)' : $idcoa) . ' pada NOBUKTI ' . $docno
                        . ' baris detail ke-' . ($i + 1) . ' tidak terdaftar pada master perkiraan.',
                ];
            }

            if (abs((float) ($row['nilai'] ?? 0)) < 0.005) {
                $errors[] = [
                    'row'     => (int) ($row['row_no'] ?? $doc['row_no']),
                    'docno'   => $docno,
                    'message' => 'NOBUKTI ' . $docno . ' memiliki baris detail NILAI 0 pada urutan ' . ($i + 1)
                        . ' sehingga tidak dapat diposting. Batalkan import lalu unggah ulang file tanpa baris NILAI 0.',
                ];
            }

            // No.Bukti detail opsional (boleh kosong). Bila diisi tetapi tidak
            // ada pada menu NDK / LPB yang belum dibatalkan, tampilkan sebagai
            // peringatan saja agar simpan final tetap dapat dilakukan.
            $nobukti = strtoupper(trim((string) ($row['nobukti'] ?? '')));
            if ($nobukti !== '' && empty($row['nobukti_valid'])) {
                $warnings[] = [
                    'row'     => (int) ($row['row_no'] ?? $doc['row_no']),
                    'docno'   => $docno,
                    'message' => 'No.Bukti ' . $nobukti . ' pada NOBUKTI ' . $docno . ' baris detail ke-' . ($i + 1)
                        . ' tidak ditemukan pada dokumen NDK/LPB yang aktif. Pastikan dokumen tersebut sudah diinput dan belum dibatalkan. (Peringatan saja, simpan final tetap dapat dilakukan.)',
                ];
            }
        }

        if (!empty($doc['exists'])) {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' sudah terdaftar pada transaksi Pengeluaran Kas/Bank.'];
        }

        $docdate = trim((string) $doc['docdate']);
        $period  = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $docdate, $m) ? substr($m[1], 2, 2) . $m[2] : '';

        if ($period !== '' && in_array($period, $closedPeriods, true)) {
            $doc['closed'] = true;
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' berada pada periode ' . $period . ' yang sudah TUTUP (closing).'];
        }
    }

    /**
     * Kroscek data staging import Pengeluaran Kas/Bank milik user yang login.
     * Bila seluruh dokumen valid, tanda kroscek disimpan pada session sehingga
     * tombol Simpan Final dapat dipakai.
     */
    public function kroscekImportPengeluaranKB()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/finance/importPengeluaranKB');

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->pkgImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Pengeluaran Kas/Bank.');
        }

        if (!$this->m_finance->pkgImportStagingInstalled()) {
            return redirect()->to($redirect)->with('error', 'Fasilitas staging import belum tersedia. Hubungi administrator sistem.');
        }

        $headers = $this->m_finance->pkgImportStagingHeaders($nama);
        if (empty($headers)) {
            $this->pkgImportClearCrosscheckPassed();
            return redirect()->to($redirect)->with('error', 'Belum ada data staging. Unggah file import terlebih dahulu.');
        }

        $details    = $this->m_finance->pkgImportStagingDetails($nama);
        $crosscheck = $this->pkgImportCrosscheck($headers, $details);

        if (!$crosscheck['ok']) {
            $this->pkgImportClearCrosscheckPassed();
            return redirect()->to($redirect)
                ->with('error', 'Kroscek gagal: ' . count($crosscheck['errors']) . ' masalah ditemukan. Perbaiki file lalu unggah ulang.')
                ->with('pkg_import_errors', $crosscheck['errors'])
                ->with('pkg_import_warnings', $crosscheck['warnings']);
        }

        $this->pkgImportSetCrosscheckPassed($nama);

        $totalDetail = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalDetail += (int) $doc['detail_count'];
        }

        $warningText = empty($crosscheck['warnings'])
            ? ''
            : ' ' . count($crosscheck['warnings']) . ' peringatan (tidak menghalangi simpan final).';

        return redirect()->to($redirect)
            ->with('success', 'Kroscek berhasil: ' . count($crosscheck['docs']) . ' dokumen / ' . $totalDetail
                . ' baris detail valid dan siap disimpan final.' . $warningText)
            ->with('pkg_import_warnings', $crosscheck['warnings']);
    }

    /**
     * Simpan final: staging sc_im diposting ke transaksi resmi melalui
     * sc_tmp.pengeluarankb (status E -> F) sehingga trigger
     * sc_tmp.pengeluarankb_finalize() menulis sc_trx.pengeluarankb(_dtl),
     * jurnal_hd_penggunaan, dan trigger BANKOT membentuk transaction_dt.
     * Staging sc_im baru dihapus setelah seluruh dokumen terverifikasi.
     */
    public function simpanFinalImportPengeluaranKB()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/finance/importPengeluaranKB');

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->pkgImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Pengeluaran Kas/Bank.');
        }

        if (!$this->m_finance->pkgImportStagingInstalled()) {
            return redirect()->to($redirect)->with('error', 'Fasilitas staging import belum tersedia. Hubungi administrator sistem.');
        }

        $headers = $this->m_finance->pkgImportStagingHeaders($nama);
        if (empty($headers)) {
            $this->pkgImportClearCrosscheckPassed();
            return redirect()->to($redirect)->with('error', 'Tidak ada data import yang siap disimpan. Silakan unggah file terlebih dahulu.');
        }

        if (!$this->pkgImportCrosscheckIsFresh($nama)) {
            return redirect()->to($redirect)->with('error', 'Lakukan kroscek ulang sebelum menyimpan final. Kroscek sebelumnya sudah kedaluwarsa atau data staging berubah.');
        }

        $details    = $this->m_finance->pkgImportStagingDetails($nama);
        $crosscheck = $this->pkgImportCrosscheck($headers, $details);

        if (!$crosscheck['ok']) {
            $this->pkgImportClearCrosscheckPassed();
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada data yang belum valid.')
                ->with('pkg_import_errors', $crosscheck['errors']);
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
            // 1. Pastikan belum ada dokumen final dengan NOBUKTI yang sama.
            $duplikat = $this->m_finance->pkgImportExistingDocnos($docnos);
            if (!empty($duplikat)) {
                throw new \RuntimeException('NOBUKTI berikut sudah ada pada transaksi Pengeluaran Kas/Bank: ' . implode(', ', $duplikat) . '.');
            }

            // 2. Bersihkan draft sc_tmp milik user untuk NOBUKTI ini agar tidak dobel.
            $db->table('sc_tmp.pengeluarankb_dtl')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();
            $db->table('sc_tmp.pengeluarankb')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();

            // 3. Tulis draft sc_tmp dari hasil kroscek.
            $detailRows   = [];
            $idurutMap    = [];
            $postedDocnos = [];

            foreach ($docs as $doc) {
                $nilaiHeader = round((float) $doc['nilai_header'], 2);
                $selisih     = round($nilaiHeader - ((float) $doc['total_debit'] - (float) $doc['total_kredit']), 2);

                if (abs($selisih) > 0.05) {
                    throw new \RuntimeException('Dokumen ' . $doc['docno'] . ' tidak balance (selisih ' . number_format($selisih, 2) . ').');
                }

                $kurs     = (float) $doc['kurs'] > 0 ? (float) $doc['kurs'] : 1;
                $currcode = $doc['currcode'] !== '' ? $doc['currcode'] : 'IDR';

                $db->table('sc_tmp.pengeluarankb')->insert([
                    'docno'          => $doc['docno'],
                    'docdate'        => $this->penerimaanKBDateDisplay($doc['docdate']),
                    'cabang'         => strtoupper((string) $doc['cabang']),
                    'pemohon'        => strtoupper($nama),
                    'kdsupplier'     => $doc['kdsupplier'],
                    'nmsupplier'     => strtoupper((string) $doc['nmsupplier']),
                    'alamatsupplier' => strtoupper((string) $doc['alamatsupplier']),
                    'prkkas'         => $doc['prkkas'],
                    'nmprkkas'       => strtoupper((string) $doc['nmprkkas']),
                    'np'             => '',
                    'jthtempo'       => (float) $doc['jthtempo'],
                    'isinclusive'    => 'N',
                    'currcode'       => $currcode,
                    'kurs'           => $kurs,
                    'dpp'            => $nilaiHeader,
                    'jumlahpajak'    => 0,
                    'total'          => $nilaiHeader,
                    'status'         => 'E',
                    'keterangan'     => strtoupper((string) $doc['keterangan']),
                    'balance'        => 0,
                    'inputby'        => $nama,
                    'inputdate'      => $now,
                ]);

                // idurut draft dipakai memetakan dokumen final, karena trigger
                // finalize dapat menomori ulang docno yang sudah terpakai.
                $draft = $db->table('sc_tmp.pengeluarankb')
                    ->select('idurut')
                    ->where('inputby', $nama)
                    ->where('docno', $doc['docno'])
                    ->where('status', 'E')
                    ->orderBy('idurut', 'DESC')
                    ->get()
                    ->getRowArray();

                $idurut = (int) ($draft['idurut'] ?? 0);
                if ($idurut <= 0) {
                    throw new \RuntimeException('Draft sc_tmp untuk dokumen ' . $doc['docno'] . ' tidak terbentuk.');
                }

                $idurutMap[$doc['docno']] = $idurut;

                $line = 0;
                foreach ($doc['details'] as $dtl) {
                    $line++;
                    $nilai      = round((float) $dtl['nilai'], 2);
                    $nilaiAkhir = round((float) ($dtl['nilaiakhir'] ?? 0), 2);
                    if (abs($nilaiAkhir) < 0.005) {
                        $nilaiAkhir = $nilai;
                    }

                    $detailRows[] = [
                        'docno'          => $doc['docno'],
                        'nobukti'        => (string) $dtl['nobukti'],
                        'idcoa'          => strtoupper(trim((string) $dtl['idcoa'])),
                        'nmcoa'          => (string) $dtl['nmcoa'],
                        'remarks'        => (string) $dtl['remarks'],
                        'dk'             => strtoupper(trim((string) $dtl['dk'])),
                        'cabang'         => (string) $dtl['cabang'],
                        'nilai'          => $nilai,
                        'nilaiakhir'     => $nilaiAkhir,
                        'uniqueid'       => hash('sha256', 'PKGIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
                        'status'         => 'E',
                        'inputby'        => $nama,
                        'inputdate'      => $now,
                        'jurnalref'      => 'YES',
                        'nilai_ref'      => $nilai,
                        'currcode'       => $currcode,
                        'kurs'           => $kurs,
                        'currcode_trans' => $currcode,
                        'kurs_trans'     => $kurs,
                        'nilai_trans'    => $nilai,
                    ];
                }
            }

            foreach (array_chunk($detailRows, 200) as $chunk) {
                $db->table('sc_tmp.pengeluarankb_dtl')->insertBatch($chunk);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Draft sc_tmp gagal disimpan.');
            }

            // 4. Status E -> F per dokumen memicu trigger sc_tmp.pengeluarankb_finalize().
            foreach ($docs as $doc) {
                $db->table('sc_tmp.pengeluarankb')
                    ->where('inputby', $nama)
                    ->where('docno', $doc['docno'])
                    ->where('status', 'E')
                    ->update([
                        'status'     => 'F',
                        'updateby'   => $nama,
                        'updatedate' => $now,
                    ]);

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Posting final dokumen ' . $doc['docno'] . ' gagal pada database.');
                }

                // 5. Verifikasi hasil posting dokumen + jurnal (BANKOT & jurnal penggunaan).
                $idurut     = (int) ($idurutMap[$doc['docno']] ?? 0);
                $finalDraft = $db->table('sc_trx.pengeluarankb')
                    ->select('docno')
                    ->where('idurut', $idurut)
                    ->where('inputby', $nama)
                    ->get()
                    ->getRowArray();

                $finalDocno = trim((string) ($finalDraft['docno'] ?? ''));
                if ($finalDocno === '') {
                    throw new \RuntimeException('Dokumen ' . $doc['docno'] . ' tidak terbentuk pada transaksi final.');
                }

                $final = $this->m_finance->pkgImportFinalHeader($finalDocno);
                if (!$final) {
                    throw new \RuntimeException('Dokumen ' . $finalDocno . ' tidak ditemukan pada transaksi final.');
                }

                if (strtoupper(trim((string) ($final['status'] ?? ''))) !== 'F') {
                    throw new \RuntimeException('Dokumen ' . $finalDocno . ' tersimpan dengan status ' . trim((string) $final['status']) . ', bukan F.');
                }

                if (abs((float) ($final['balance'] ?? 0)) > 0.05) {
                    throw new \RuntimeException('Dokumen ' . $finalDocno . ' memiliki balance ' . trim((string) $final['balance']) . ' setelah posting.');
                }

                $jumlahDetail = count($doc['details']);

                if ($this->m_finance->pkgImportFinalDetailCount($finalDocno) !== $jumlahDetail) {
                    throw new \RuntimeException('Jumlah detail dokumen ' . $finalDocno . ' pada transaksi tidak sesuai (seharusnya ' . $jumlahDetail . ' baris).');
                }

                if ($this->m_finance->pkgImportTransactionCount($finalDocno) !== $jumlahDetail) {
                    throw new \RuntimeException('Jurnal BANKOT dokumen ' . $finalDocno . ' tidak terbentuk lengkap (seharusnya ' . $jumlahDetail . ' baris).');
                }

                if ($this->m_finance->pkgImportJurnalPenggunaanCount($finalDocno) !== $jumlahDetail) {
                    throw new \RuntimeException('Jurnal penggunaan dokumen ' . $finalDocno . ' tidak terbentuk lengkap (seharusnya ' . $jumlahDetail . ' baris).');
                }

                $postedDocnos[$finalDocno] = $finalDocno;
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalImportPengeluaranKB gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Simpan final gagal: ' . $this->pkgImportFinalErrorMessage($e));
        }

        // Staging hanya dihapus setelah seluruh dokumen terverifikasi.
        $stagingCleared = true;
        try {
            $this->m_finance->pkgImportClearStaging($nama);
        } catch (\Throwable $e) {
            $stagingCleared = false;
            log_message('error', 'simpanFinalImportPengeluaranKB gagal membersihkan staging: {pesan}', ['pesan' => $e->getMessage()]);
        }

        $this->pkgImportClearCrosscheckPassed();

        /* LOG AKTIVITAS : IMPORT FINAL PENGELUARAN KAS/BANK (I.K.B.3) */
        foreach (array_keys($postedDocnos) as $docnoImport) {
            $docnoImport = trim((string) $docnoImport);

            if ($docnoImport === '') {
                continue;
            }

            $logData = $this->financeLogFinalSnapshot(
                'sc_trx.pengeluarankb',
                'sc_trx.pengeluarankb_dtl',
                $docnoImport,
                'IMPORT FINAL PENGELUARAN KAS/BANK',
                array('menu_import' => 'PENGELUARAN KAS/BANK')
            );

            $this->financeLogWrite($docnoImport, 'I', 'I.K.B.3', $logData);
        }

        $renamed = array_values(array_diff(array_keys($postedDocnos), $docnos));
        $pesan   = 'Simpan final berhasil: ' . count($postedDocnos) . ' dokumen Pengeluaran Kas/Bank telah diposting ke transaksi final. '
                 . 'Jumlah detail, jurnal BANKOT, dan jurnal penggunaan sudah terverifikasi.';

        if ($stagingCleared) {
            $pesan .= ' Staging import pengguna sudah dibersihkan.';
        } else {
            $pesan .= ' Namun staging import pengguna belum berhasil dibersihkan otomatis; gunakan tombol Batalkan Import agar data staging tidak diproses ulang.';
        }

        if (!empty($renamed)) {
            $pesan .= ' Sistem menomori ulang dokumen berikut karena nomornya sudah dipakai: ' . implode(', ', $renamed) . '.';
        }

        return redirect()->to($redirect)->with('success', $pesan);
    }

    /** Terjemahkan error database posting Pengeluaran Kas/Bank jadi pesan ringkas. */
    private function pkgImportFinalErrorMessage(\Throwable $e): string
    {
        $raw = trim(preg_replace('/\s+/', ' ', (string) $e->getMessage()));

        if (preg_match('/COA (detail|bank) .*tidak ditemukan|COA bank \(prkkas\) kosong|COA perkiraan detail kosong/i', $raw)) {
            return 'Perkiraan (COA) pada file tidak terdaftar di master COA. ' . $raw;
        }

        if (stripos($raw, 'nilaiakhir wajib diisi') !== false) {
            return 'Nilai detail wajib diisi. Periksa kolom Nilai pada file import.';
        }

        if (stripos($raw, 'Nilai detail tidak boleh negatif') !== false) {
            return 'Nilai detail tidak boleh negatif. Periksa kembali nominal pada file import.';
        }

        if (stripos($raw, 'Format docdate tidak dikenali') !== false) {
            return 'Format tanggal (TGL) tidak dikenali. Gunakan format dd-mm-yyyy atau yyyy-mm-dd.';
        }

        if (stripos($raw, 'harus diakhiri angka') !== false) {
            return 'NOBUKTI harus diakhiri angka agar dapat dinomori otomatis oleh sistem.';
        }

        if (stripos($raw, 'Nomor dokumen melebihi 30 karakter') !== false) {
            return 'Nomor bukti hasil penomoran otomatis melebihi 30 karakter. Pendekkan NOBUKTI pada file import.';
        }

        if (stripos($raw, 'pk_trx_pengeluarankb') !== false || stripos($raw, 'pengeluarankb_dtl_pkey') !== false) {
            return 'Terjadi bentrok data saat posting (kunci transaksi sudah dipakai). Ulangi import dengan NOBUKTI lain.';
        }

        if (stripos($raw, 'uniqueid') !== false && stripos($raw, 'transaction_dt') !== false) {
            return 'Jurnal transaksi bentrok (uniqueid sudah dipakai). Ulangi simpan final beberapa saat lagi.';
        }

        // Jangan tampilkan nama schema/tabel database pada antarmuka pengguna.
        $raw = str_ireplace(
            [
                'sc_trx.', 'sc_tmp.', 'sc_im.', 'sc_mst.',
                'pengeluarankb_mst_imp', 'pengeluarankb_dtl_imp', 'pengeluarankb_dtl', 'pengeluarankb',
                'transaction_dt', 'jurnal_hd_penggunaan',
            ],
            [
                '', '', '', '',
                'staging header', 'staging detail', 'detail dokumen', 'dokumen',
                'jurnal transaksi', 'jurnal penggunaan',
            ],
            $raw
        );

        if (function_exists('mb_substr')) {
            return 'Simpan final gagal diproses oleh database: ' . mb_substr($raw, 0, 300);
        }

        return 'Simpan final gagal diproses oleh database: ' . substr($raw, 0, 300);
    }

    /** Batalkan import: bersihkan staging sc_im milik user. */
    public function cancelImportPengeluaranKB()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/finance/importPengeluaranKB');

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->pkgImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Pengeluaran Kas/Bank.');
        }

        try {
            $this->m_finance->pkgImportClearStaging($nama);
        } catch (\Throwable $e) {
            log_message('error', 'cancelImportPengeluaranKB gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'Gagal membersihkan staging: ' . $e->getMessage());
        }

        $this->pkgImportClearCrosscheckPassed();

        return redirect()->to($redirect)->with('success', 'Data import dibatalkan dan staging dibersihkan.');
    }

    private function readCSV($filepath): array
    {
        $rows = [];
        if (($handle = fopen($filepath, 'r')) === false) throw new \RuntimeException('File CSV tidak dapat dibuka.');
        $first = fgets($handle);
        $delimiter = (strpos((string)$first, ';') !== false && strpos((string)$first, ',') === false) ? ';' : ',';
        rewind($handle);
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) $rows[] = $data;
        fclose($handle);
        return $rows;
    }

    private function readExcel($filepath): array
    {
        if (class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filepath);
            return $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        }
        if (class_exists('\\Shuchkin\\SimpleXLSX')) {
            $xlsx = \Shuchkin\SimpleXLSX::parse($filepath);
            if ($xlsx) return $xlsx->rows();
            throw new \RuntimeException('File XLSX tidak dapat dibaca.');
        }
        throw new \RuntimeException('Library PhpSpreadsheet/SimpleXLSX tidak tersedia.');
    }

    private function parseDate($value): ?string
    {
        if ($value instanceof \DateTimeInterface) return $value->format('Y-m-d');
        $value = trim((string)$value);
        if ($value === '') return null;
        if (is_numeric($value) && (float)$value > 0 && (float)$value < 100000 && class_exists('\\PhpOffice\\PhpSpreadsheet\\Shared\\Date')) {
            try { return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$value)->format('Y-m-d'); } catch (\Throwable $e) {}
        }
        foreach (['d-m-Y','d/m/Y','Y-m-d','d M Y','d F Y','m/d/Y','Y/m/d','d.m.Y'] as $format) {
            $dt = \DateTime::createFromFormat('!'.$format, $value);
            if ($dt && $dt->format($format) === $value) return $dt->format('Y-m-d');
        }
        $ts = strtotime($value);
        return $ts === false ? null : date('Y-m-d', $ts);
    }

    /**
     * Parser angka khusus file import BK. PhpSpreadsheet toArray() mengembalikan
     * angka sebagai string berformat ribuan (mis. "1,186,298,070"), jadi cleanNumber()
     * umum (strip koma saja) tidak cukup bila formatnya Indonesia ("1.186.298.070,50").
     */
    private function parseImportNumber($value): float
    {
        if (is_int($value) || is_float($value)) return (float) $value;
        $v = trim((string) $value);
        if ($v === '') return 0.0;
        $v = str_replace(["\xc2\xa0", ' '], '', $v);
        $negative = str_starts_with($v, '(') && str_ends_with($v, ')');
        $v = trim($v, '()');
        if (str_contains($v, ',') && str_contains($v, '.')) {
            // Pemisah paling kanan diasumsikan desimal.
            if (strrpos($v, ',') > strrpos($v, '.')) $v = str_replace(',', '.', str_replace('.', '', $v));
            else $v = str_replace(',', '', $v);
        } elseif (str_contains($v, ',')) {
            $parts = explode(',', $v);
            $v = count($parts) === 2 && strlen($parts[1]) <= 2 ? $parts[0].'.'.$parts[1] : implode('', $parts);
        } elseif (substr_count($v, '.') > 1) {
            $v = str_replace('.', '', $v);
        } elseif (str_contains($v, '.') && strlen(substr(strrchr($v, '.'), 1)) === 3) {
            $v = str_replace('.', '', $v);
        }
        $v = preg_replace('/[^0-9.\-]/', '', $v);
        $number = is_numeric($v) ? (float) $v : 0.0;
        return $negative ? -$number : $number;
    }

    /* =========================================================
     * IMPORT JURNAL UMUM PERKIRAAN (JUP)
     * Alur: upload file -> staging per user -> kroscek -> simpan final.
     * Simpan final menulis header/detail jurnal ke transaksi, membentuk
     * transaksi jurnal (transaction_dt / transaction_hd) melalui trigger
     * yang sudah ada, lalu membersihkan staging user tersebut.
     * ========================================================= */

    public function importdataJup()
    {
        $data['title'] = 'Import Jurnal Umum Perkiraan';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu = 'I.K.A.1';
        $versirelease = 'I.K.A.1/01';
        $releasedate = date('2025-04-12 00:00:00');

        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows'];
        $data['y'] = $x['res'];
        $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version'] = $versidb;
        $data['nama'] = $nama;

        $role = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $staging = $this->jupImportLoadStaging($nama);
        $crosscheck = $this->jupImportCrosscheck($staging['headers'], $staging['details']);

        $message = '';
        $success = $this->session->getFlashdata('success');
        $error = $this->session->getFlashdata('error');
        if (!empty($success)) $message .= "<div class='alert alert-success'>" . $success . "</div>";
        if (!empty($error)) $message .= "<div class='alert alert-danger'>" . $error . "</div>";

        $flashErrors = $this->session->getFlashdata('jup_import_errors');
        $flashSkipped = $this->session->getFlashdata('jup_import_skipped');
        $data['message'] = $message;
        $data['docs'] = $crosscheck['docs'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors) ? $flashErrors : $crosscheck['errors'];
        $data['importSkipped'] = is_array($flashSkipped) ? $flashSkipped : [];
        $data['canSave'] = ($crosscheck['ok'] && !empty($crosscheck['docs']));

        $totalDebit = 0;
        $totalKredit = 0;
        $totalDetail = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalDebit += (float) ($doc['total_debit'] ?? 0);
            $totalKredit += (float) ($doc['total_kredit'] ?? 0);
            $totalDetail += count($doc['details'] ?? []);
        }
        $data['totalDebit'] = $totalDebit;
        $data['totalKredit'] = $totalKredit;
        $data['totalDetail'] = $totalDetail;

        return $this->template->render('finance/accounting/v_import_jup', $data);
    }

    /**
     * Unduh template import JUP.
     * File template statis diambil dari
     * assets/files/template_import_jaccounting/template_import_juk.xlsx.
     */
    public function templateImportJup()
    {
        $fileName = 'template_import_juk.xlsx';
        $path     = FCPATH . 'assets/files/template_import_jaccounting/' . $fileName;

        if (!is_file($path)) {
            log_message('error', 'Template import JUP tidak ditemukan: {path}', ['path' => $path]);
            return redirect()->to(base_url('ka/accounting/importdataJup'))
                ->with('error', 'File template import tidak ditemukan pada server. Hubungi administrator.');
        }

        return $this->response->download($path, null, true)->setFileName($fileName);
    }

    /** Kontrak kolom template import JUP (baris header pada file Excel). */
    private function jupImportColumnMap(): array
    {
        return [
            'CABANG' => 'cabang',
            'NOBUKTI' => 'nobukti',
            'TANGGAL' => 'tanggal',
            'KETERANGAN HEADER' => 'keterangan_header',
            'KODE PERK' => 'kode_perk',
            'NAMA PERKIRAAN' => 'nama_perkiraan',
            'KETERANGAN DETAIL' => 'keterangan_detail',
            'DK' => 'dk',
            'NILAI' => 'nilai',
        ];
    }

    /** Peta cabang / cost center (kode => nama, nama => kode). */
    private function jupImportBranchMap(): array
    {
        $rows = $this->db->query(
            "SELECT btrim(idbranch) AS idbranch, btrim(nmbranch) AS nmbranch
               FROM sc_mst.branchjob
              WHERE btrim(coalesce(idbranch, '')) <> ''
              ORDER BY btrim(idbranch)"
        )->getResultArray();

        $byId = [];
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

    /** Peta perkiraan (kode => nama) untuk validasi kolom KODE PERK. */
    private function jupImportCoaMap(): array
    {
        $rows = $this->db->query(
            "SELECT btrim(idcoa) AS idcoa, btrim(nmcoa) AS nmcoa
               FROM sc_mst.coa
              WHERE btrim(coalesce(idcoa, '')) <> ''"
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[trim((string) $row['idcoa'])] = trim((string) $row['nmcoa']);
        }

        return $map;
    }

    /**
     * Terjemahkan isi kolom CABANG menjadi kode cabang.
     * Urutan: kode persis -> nama persis -> awalan nama (mis. "PLANT") ->
     * cabang default user yang login.
     */
    private function jupImportResolveBranch(string $raw, array $branchMap, string $sessionBranch): array
    {
        $raw = strtoupper(trim($raw));
        $sessionBranch = trim($sessionBranch);

        if ($raw === '') {
            return $sessionBranch !== '' ? [$sessionBranch, ''] : ['', 'CABANG wajib diisi.'];
        }
        if (isset($branchMap['by_id'][$raw])) return [$raw, ''];
        if (isset($branchMap['by_name'][$raw])) return [$branchMap['by_name'][$raw], ''];

        // Toleransi penulisan kode bertingkat tanpa nol depan: "1.02" = "01.02",
        // "PLANT" tetap diselesaikan lewat pencocokan awalan nama di bawah.
        $normalId = static function (string $value): string {
            $parts = explode('.', $value);
            foreach ($parts as $i => $segment) {
                if ($segment !== '' && ctype_digit($segment)) {
                    $parts[$i] = (string) ((int) $segment);
                }
            }

            return implode('.', $parts);
        };

        $rawNorm = $normalId($raw);
        foreach ($branchMap['by_id'] as $id => $nama) {
            if ($normalId((string) $id) === $rawNorm) return [(string) $id, ''];
        }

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
     * Parser NILAI khusus JUP: template memakai titik sebagai desimal
     * (contoh 661226435.45718), sehingga heuristik ribuan tidak dipakai
     * untuk satu titik.
     */
    private function jupImportParseAmount($value): float
    {
        if (is_int($value) || is_float($value)) return (float) $value;

        $v = trim((string) $value);
        if ($v === '') return 0.0;
        $v = str_replace(["\xc2\xa0", ' '], '', $v);
        $v = preg_replace('/[^0-9,.\-]/', '', $v);
        if ($v === '' || $v === '-' || $v === '.') return 0.0;

        $commas = substr_count($v, ',');
        $dots = substr_count($v, '.');

        if ($commas > 0 && $dots > 0) {
            if (strrpos($v, ',') > strrpos($v, '.')) $v = str_replace(',', '.', str_replace('.', '', $v));
            else $v = str_replace(',', '', $v);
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

        return is_numeric($v) ? (float) $v : 0.0;
    }

    /**
     * Baca file import JUP: pilih sheet yang memuat baris header template
     * (NOBUKTI + KODE PERK). File template resmi memiliki sheet petunjuk,
     * sehingga sheet aktif belum tentu berisi data.
     */
    private function jupImportReadRows(string $path): array
    {
        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            return $this->readExcel($path);
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $fallback = [];

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) $fallback = $rows;

            foreach (array_slice($rows, 0, 10) as $row) {
                $cells = array_map(static fn($v) => strtoupper(trim((string) $v)), (array) $row);
                if (in_array('NOBUKTI', $cells, true) && in_array('KODE PERK', $cells, true)) {
                    return $rows;
                }
            }
        }

        return $fallback;
    }

    /**
     * Tanggal import JUP divalidasi ketat: hanya format yang didukung dan
     * tanggal harus benar-benar ada pada kalender (31-02 ditolak).
     */
    private function jupImportParseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') return null;

        if (is_numeric($value) && (float) $value > 0 && (float) $value < 100000
            && class_exists('\\PhpOffice\\PhpSpreadsheet\\Shared\\Date')) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                ? sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1])
                : null;
        }

        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3])
                : null;
        }

        return null;
    }

    /**
     * Baca baris file import menjadi dokumen JUP (header + detail) sekaligus
     * memvalidasi kolom wajib, master cabang/perkiraan, tanggal dan DK.
     */
    private function jupImportParseRows(array $rows): array
    {
        $errors = [];
        $docs = [];
        $skipped = [];

        if (empty($rows)) {
            return ['docs' => [], 'errors' => [['row' => 0, 'docno' => '', 'message' => 'File kosong, tidak ada baris yang dapat dibaca.']]];
        }

        $headerIndex = null;
        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $cells = array_map(static fn($v) => strtoupper(trim((string) $v)), (array) $row);
            if (in_array('NOBUKTI', $cells, true) && in_array('KODE PERK', $cells, true)) {
                $headerIndex = $idx;
                break;
            }
        }
        if ($headerIndex === null) {
            return ['docs' => [], 'errors' => [['row' => 1, 'docno' => '', 'message' => 'Baris header template (NOBUKTI dan KODE PERK) tidak ditemukan. Gunakan template import JUP.']]];
        }

        $columnMap = $this->jupImportColumnMap();
        $headerCells = array_map(static fn($v) => strtoupper(trim((string) $v)), (array) $rows[$headerIndex]);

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

        $coaMap = $this->jupImportCoaMap();
        $branchMap = $this->jupImportBranchMap();
        $sessionBranch = trim((string) $this->session->get('idbranchjob'));
        $today = date('Y-m-d');

        foreach (array_slice($rows, $headerIndex + 1) as $offset => $row) {
            $excelRow = $headerIndex + 2 + $offset;
            $row = (array) $row;

            $isEmpty = true;
            foreach ($index as $col) {
                if (trim((string) ($row[$col] ?? '')) !== '') { $isEmpty = false; break; }
            }
            if ($isEmpty) continue;

            $cell = static fn(string $key) => trim((string) ($row[$index[$key]] ?? ''));

            $docno = strtoupper($cell('nobukti'));
            $rowErrors = [];
            if ($docno === '') $rowErrors[] = 'NOBUKTI wajib diisi.';
            elseif (strlen($docno) > 20) $rowErrors[] = 'NOBUKTI maksimal 20 karakter.';

            [$cabang, $cabangError] = $this->jupImportResolveBranch($cell('cabang'), $branchMap, $sessionBranch);
            if ($cabangError !== '') $rowErrors[] = $cabangError;

            $tanggalRaw = $cell('tanggal');
            $docdate = $tanggalRaw === '' ? $today : $this->jupImportParseDate($tanggalRaw);
            if ($docdate === null) $rowErrors[] = 'TANGGAL tidak valid, gunakan format DD-MM-YYYY dan tanggal harus ada pada kalender.';

            $kodePerk = strtoupper($cell('kode_perk'));
            if ($kodePerk === '') $rowErrors[] = 'KODE PERK wajib diisi.';
            elseif (!isset($coaMap[$kodePerk])) $rowErrors[] = 'KODE PERK ' . $kodePerk . ' tidak terdaftar pada master perkiraan.';

            $keteranganDetail = $cell('keterangan_detail');
            if ($keteranganDetail === '') $rowErrors[] = 'KETERANGAN DETAIL wajib diisi.';

            $dkRaw = strtoupper($cell('dk'));
            if (in_array($dkRaw, ['D', 'DEBIT', 'DEBET'], true)) $dk = 'D';
            elseif (in_array($dkRaw, ['K', 'KREDIT', 'CREDIT'], true)) $dk = 'K';
            else { $dk = ''; $rowErrors[] = 'DK harus D atau K.'; }

            $nilaiRaw = $cell('nilai');
            if ($nilaiRaw === '') $rowErrors[] = 'NILAI wajib diisi.';
            $nilai = $this->jupImportParseAmount($nilaiRaw);
            if ($nilai < 0) $rowErrors[] = 'NILAI tidak boleh negatif.';

            if (!empty($rowErrors)) {
                foreach ($rowErrors as $msg) $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => $msg];
                continue;
            }

            // Baris NILAI 0 tidak dapat diposting: fungsi JVGENL
            // (sc_trx.fn_post_jvgenl_document) menolak nilai <= 0 sehingga
            // transaksi gagal saat simpan final. Baris seperti ini dilewati
            // dan dilaporkan terpisah pada halaman import.
            if (abs($nilai) < 0.005) {
                $skipped[] = [
                    'row'     => $excelRow,
                    'docno'   => $docno,
                    'message' => 'Baris dilewati: NILAI 0 pada KODE PERK ' . $kodePerk . ' tidak dapat diposting.',
                ];
                continue;
            }

            $keteranganHeader = $cell('keterangan_header');
            if (!isset($docs[$docno])) {
                $docs[$docno] = [
                    'docno' => $docno,
                    'docdate' => $docdate,
                    'cabang' => $cabang,
                    'keterangan' => $keteranganHeader,
                    'details' => [],
                ];
            } elseif ($docs[$docno]['cabang'] !== $cabang) {
                $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => 'CABANG berbeda dengan baris sebelumnya untuk NOBUKTI yang sama.'];
                continue;
            } elseif ($docs[$docno]['docdate'] !== $docdate) {
                $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => 'TANGGAL berbeda dengan baris sebelumnya untuk NOBUKTI yang sama.'];
                continue;
            } elseif ($docs[$docno]['keterangan'] !== $keteranganHeader) {
                $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => 'KETERANGAN HEADER berbeda dengan baris sebelumnya untuk NOBUKTI yang sama.'];
                continue;
            }

            $docs[$docno]['details'][] = [
                'idcoa' => $kodePerk,
                'nmcoa' => $coaMap[$kodePerk],
                'remarks' => $keteranganDetail,
                'dk' => $dk,
                'nilai' => round($nilai, 2),
                'errors' => [],
            ];
        }

        if (empty($docs) && empty($errors)) {
            $errors[] = $skipped === []
                ? ['row' => $headerIndex + 2, 'docno' => '', 'message' => 'Tidak ada baris data pada file.']
                : ['row' => $headerIndex + 2, 'docno' => '', 'message' => 'Seluruh baris memiliki NILAI 0 sehingga tidak ada data yang dapat diposting.'];
        }

        return ['docs' => $docs, 'errors' => $errors, 'skipped' => $skipped];
    }

    /**
     * Kroscek staging terhadap transaksi final dan hitung saldo per dokumen.
     * Mengembalikan daftar dokumen siap simpan beserta daftar kesalahan.
     */
    private function jupImportCrosscheck(array $headers, array $details): array
    {
        $errors = [];
        if (empty($headers)) {
            return ['docs' => [], 'errors' => [], 'ok' => false];
        }

        // Periode yang sudah ditutup (closing) tidak boleh diposting.
        $closedPeriods = $this->m_finance->jupImportClosedPeriods();

        $docnos = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno !== '') $docnos[$docno] = true;
        }
        $docnos = array_keys($docnos);

        $existing = [];
        if (!empty($docnos)) {
            $existing = $this->m_finance->jupImportExistingDocnos($docnos);
            $existingMap = array_fill_keys($existing, true);
        } else {
            $existingMap = [];
        }

        $detailsByDoc = [];
        foreach ($details as $detail) {
            $docno = trim((string) ($detail['docno'] ?? ''));
            if ($docno === '') continue;
            $detailsByDoc[$docno][] = $detail;
        }

        $docs = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') continue;

            $rows = $detailsByDoc[$docno] ?? [];
            $totalDebit = 0;
            $totalKredit = 0;
            foreach ($rows as $row) {
                $nilai = (float) ($row['nilai'] ?? 0);
                if (strtoupper(trim((string) ($row['dk'] ?? ''))) === 'D') $totalDebit += $nilai;
                else $totalKredit += $nilai;
            }

            $doc = [
                'docno' => $docno,
                'docdate' => (string) ($header['docdate'] ?? ''),
                'cabang' => trim((string) ($header['cabang'] ?? '')),
                'keterangan' => (string) ($header['keterangan'] ?? ''),
                'total_debit' => round($totalDebit, 2),
                'total_kredit' => round($totalKredit, 2),
                'selisih' => round($totalDebit - $totalKredit, 2),
                'detail_count' => count($rows),
                'exists' => isset($existingMap[$docno]),
                'closed' => false,
                'details' => $rows,
            ];

            // Staging lama bisa saja masih menyimpan baris NILAI 0 (mis. sisa
            // upload sebelum validasi ini ada). Baris tersebut harus dibersihkan
            // karena akan ditolak oleh trigger JVGENL saat simpan final.
            $barisNol = [];
            foreach ($rows as $i => $row) {
                if (abs((float) ($row['nilai'] ?? 0)) < 0.005) {
                    $barisNol[] = ($i + 1) . ' (' . trim((string) ($row['idcoa'] ?? '')) . ')';
                }
            }
            if (!empty($barisNol)) {
                $errors[] = [
                    'row'    => '',
                    'docno'  => $docno,
                    'message' => 'NOBUKTI ' . $docno . ' memiliki baris dengan NILAI 0 pada urutan ' . implode(', ', $barisNol)
                        . ' sehingga tidak dapat diposting. Batalkan import lalu unggah ulang file tanpa baris NILAI 0.',
                ];
            }

            if ($doc['exists']) {
                $doc['message'] = 'NOBUKTI sudah ada pada transaksi.';
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' sudah terdaftar pada transaksi jurnal.'];
            }

            $period = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $doc['docdate'], $m)
                ? substr($m[1], 2, 2) . $m[2]
                : '';
            if ($period !== '' && in_array($period, $closedPeriods, true)) {
                $doc['closed'] = true;
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' berada pada periode ' . $period . ' yang sudah TUTUP (closing).'];
            }
            if ($doc['detail_count'] === 0) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' tidak memiliki baris detail.'];
            }
            if ($doc['detail_count'] > 0 && abs($doc['selisih']) > 0.00001) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' tidak balance (debit ' . number_format($doc['total_debit'], 2) . ' / kredit ' . number_format($doc['total_kredit'], 2) . ').'];
            }

            $docs[] = $doc;
        }

        return ['docs' => $docs, 'errors' => $errors, 'ok' => empty($errors)];
    }

    /** Ambil data staging JUP milik user yang login (dibatasi NOBUKTI hasil upload). */
    private function jupImportLoadStaging(string $nama): array
    {
        $docnos = array_keys($this->jupImportSessionDocnos());
        if (empty($docnos)) {
            return ['headers' => [], 'details' => []];
        }

        return [
            'headers' => $this->m_finance->jupImportStagingHeaders($nama, $docnos),
            'details' => $this->m_finance->jupImportStagingDetails($nama, $docnos),
        ];
    }

    /**
     * Daftar NOBUKTI hasil upload terakhir milik user (disimpan di session) agar
     * data staging import tidak tercampur dengan draft JUP yang diinput manual.
     */
    private function jupImportSessionDocnos(): array
    {
        $list = $this->session->get('jup_import_docnos');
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

    private function jupImportSetSessionDocnos(array $docnos): void
    {
        $clean = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $clean[$docno] = $docno;
            }
        }
        $this->session->set('jup_import_docnos', array_values($clean));
    }

    /**
     * Upload file import JUP: baca file, validasi, lalu tulis ke staging
     * (sc_tmp.jup / sc_tmp.jup_dtl) milik user. Belum menyentuh transaksi.
     */
    public function prosesImportJup()
    {
        set_time_limit(300);
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/accounting/importdataJup');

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

        $uploadPath = WRITEPATH . 'uploads/import_jup/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama !== '' ? $nama : 'user');
        $newName  = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportJup gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->jupImportReadRows($path);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportJup gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }
        @unlink($path);

        $parsed = $this->jupImportParseRows($rows);
        $skipped = $parsed['skipped'] ?? [];
        if (!empty($parsed['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid. Perbaiki file lalu unggah ulang.')
                ->with('jup_import_errors', $parsed['errors']);
        }

        $docs   = array_values($parsed['docs']);
        $docnos = [];
        foreach ($docs as $doc) {
            $docnos[] = $doc['docno'];
        }

        $db   = $this->db;
        $now  = date('Y-m-d H:i:s');
        $lama = array_keys($this->jupImportSessionDocnos());

        $db->transBegin();

        $detailRows = [];
        try {
            // Bersihkan staging import sebelumnya (hasil upload lama) agar tidak menumpuk.
            if (!empty($lama)) {
                $db->table('sc_tmp.jup_dtl')->where('inputby', $nama)->whereIn('docno', $lama)->delete();
                $db->table('sc_tmp.jup')->where('inputby', $nama)->whereIn('docno', $lama)->delete();
            }

            // Bersihkan sisa data untuk NOBUKTI yang akan ditulis ulang.
            $db->table('sc_tmp.jup_dtl')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();
            $db->table('sc_tmp.jup')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();

            foreach ($docs as $doc) {
                $totalDebit = 0.0;
                foreach ($doc['details'] as $dtl) {
                    if ($dtl['dk'] === 'D') {
                        $totalDebit += (float) $dtl['nilai'];
                    }
                }

                $db->table('sc_tmp.jup')->insert([
                    'docno'      => $doc['docno'],
                    'docdate'    => $doc['docdate'],
                    'cabang'     => $doc['cabang'],
                    'pemohon'    => strtoupper($nama),
                    'keterangan' => $doc['keterangan'],
                    'balance'    => 0,
                    'total'      => $totalDebit,
                    'status'     => 'E',
                    'inputby'    => $nama,
                    'inputdate'  => $now,
                ]);

                $line = 0;
                foreach ($doc['details'] as $dtl) {
                    $line++;
                    $detailRows[] = [
                        'docno'     => $doc['docno'],
                        'idcoa'     => $dtl['idcoa'],
                        'nmcoa'     => $dtl['nmcoa'],
                        'dk'        => $dtl['dk'],
                        'cabang'    => $doc['cabang'],
                        'remarks'   => $dtl['remarks'],
                        'nilai'     => $dtl['nilai'],
                        'status'    => 'F',
                        'inputby'   => $nama,
                        'inputdate' => $now,
                        'uniqueid'  => hash('sha256', 'JUPIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
                    ];
                }
            }

            foreach (array_chunk($detailRows, 200) as $chunk) {
                $db->table('sc_tmp.jup_dtl')->insertBatch($chunk);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportJup gagal menyimpan staging: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $e->getMessage());
        }

        $this->jupImportSetSessionDocnos($docnos);

        $pesan = 'Upload berhasil: ' . count($docnos) . ' dokumen / ' . count($detailRows) . ' baris detail masuk ke staging.'
            . ' Periksa hasil kroscek sebelum simpan final.';
        if (!empty($skipped)) {
            $pesan .= ' ' . count($skipped) . ' baris NILAI 0 dilewati dan tidak diposting.';
        }

        return redirect()->to($redirect)
            ->with('success', $pesan)
            ->with('jup_import_skipped', $skipped);
    }

    /**
     * Simpan final: kroscek ulang staging, posting ke transaksi JUP melalui
     * alur status E -> F (trigger database), lalu staging dibersihkan.
     */
    public function simpanFinalImportJup()
    {
        set_time_limit(300);
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/accounting/importdataJup');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $staging = $this->jupImportLoadStaging($nama);
        if (empty($staging['headers'])) {
            return redirect()->to($redirect)->with('error', 'Tidak ada data import yang siap disimpan. Silakan unggah file terlebih dahulu.');
        }

        $crosscheck = $this->jupImportCrosscheck($staging['headers'], $staging['details']);
        if (!$crosscheck['ok']) {
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada baris yang belum valid.')
                ->with('jup_import_errors', $crosscheck['errors']);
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
            // 1. Pastikan belum ada dokumen final dengan NOBUKTI yang sama.
            $duplikat = $this->m_finance->jupImportExistingDocnos($docnos);
            if (!empty($duplikat)) {
                throw new \RuntimeException('NOBUKTI berikut sudah ada pada transaksi final: ' . implode(', ', $duplikat) . '.');
            }

            // 2. Bersihkan sisa staging untuk NOBUKTI ini agar tidak dobel.
            $db->table('sc_tmp.jup_dtl')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();
            $db->table('sc_tmp.jup')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();

            // 3. Tulis ulang staging dari hasil kroscek.
            $detailRows = [];
            foreach ($docs as $doc) {
                $db->table('sc_tmp.jup')->insert([
                    'docno'      => $doc['docno'],
                    'docdate'    => $doc['docdate'],
                    'cabang'     => $doc['cabang'],
                    'pemohon'    => strtoupper($nama),
                    'keterangan' => $doc['keterangan'],
                    'balance'    => 0,
                    'total'      => $doc['total_debit'],
                    'status'     => 'E',
                    'inputby'    => $nama,
                    'inputdate'  => $now,
                ]);

                $line = 0;
                foreach ($doc['details'] as $dtl) {
                    $line++;
                    $detailRows[] = [
                        'docno'     => $doc['docno'],
                        'idcoa'     => trim((string) $dtl['idcoa']),
                        'nmcoa'     => trim((string) $dtl['nmcoa']),
                        'dk'        => trim((string) $dtl['dk']),
                        'cabang'    => $doc['cabang'],
                        'remarks'   => (string) $dtl['remarks'],
                        'nilai'     => (float) $dtl['nilai'],
                        'status'    => 'F',
                        'inputby'   => $nama,
                        'inputdate' => $now,
                        'uniqueid'  => hash('sha256', 'JUPIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
                    ];
                }
            }

            foreach (array_chunk($detailRows, 200) as $chunk) {
                $db->table('sc_tmp.jup_dtl')->insertBatch($chunk);
            }

            // 4. Status E -> F memicu trigger sc_tmp.tr_jup_finalize() yang
            //    memposting header/detail ke sc_trx.jup / sc_trx.jup_dtl dan
            //    mentrigger pembentukan transaction_dt (JVGENL).
            //    Update dilakukan SATU dokumen per statement: trigger juga
            //    menghapus baris staging dokumen tersebut, sehingga update massal
            //    berisiko melewatkan dokumen lain pada statement yang sama.
            foreach ($docs as $doc) {
                $db->table('sc_tmp.jup')
                    ->where('inputby', $nama)
                    ->where('docno', $doc['docno'])
                    ->where('status', 'E')
                    ->update([
                        'status'     => 'F',
                        'updateby'   => $nama,
                        'updatedate' => $now,
                    ]);

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Penyimpanan final dokumen ' . $doc['docno'] . ' gagal pada database.');
                }

                // 5. Verifikasi hasil posting per dokumen.
                $header = $db->table('sc_trx.jup')
                    ->select('docno, status')
                    ->where('docno', $doc['docno'])
                    ->get()
                    ->getRowArray();

                if (!$header) {
                    throw new \RuntimeException('Dokumen ' . $doc['docno'] . ' tidak terbentuk pada transaksi final. '
                        . 'Kemungkinan nomor bukti sudah dipakai sehingga sistem membuat nomor baru.');
                }

                $jumlahDetail = count($doc['details']);
                if ($this->m_finance->jupImportFinalDetailCount($doc['docno']) !== $jumlahDetail) {
                    throw new \RuntimeException('Jumlah detail dokumen ' . $doc['docno'] . ' pada transaksi tidak sesuai (seharusnya ' . $jumlahDetail . ' baris).');
                }

                if ($this->m_finance->jupImportTransactionCount($doc['docno']) !== $jumlahDetail) {
                    throw new \RuntimeException('Transaksi jurnal dokumen ' . $doc['docno'] . ' tidak terbentuk lengkap (seharusnya ' . $jumlahDetail . ' baris).');
                }
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalImportJup gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Simpan final gagal: ' . $this->buildJUPFinalErrorMessage($e));
        }

        /* LOG AKTIVITAS : IMPORT FINAL JURNAL UMUM PERKIRAAN (I.K.A.1) */
        foreach ($docnos as $docnoImport) {
            $docnoImport = trim((string) $docnoImport);

            if ($docnoImport === '') {
                continue;
            }

            $logData = $this->financeLogFinalSnapshot(
                'sc_trx.jup',
                'sc_trx.jup_dtl',
                $docnoImport,
                'IMPORT FINAL JURNAL UMUM PERKIRAAN',
                array('menu_import' => 'JURNAL UMUM PERKIRAAN')
            );

            $this->financeLogWrite($docnoImport, 'I', 'I.K.A.1', $logData);
        }

        $this->jupImportSetSessionDocnos([]);

        return redirect()->to($redirect)->with(
            'success',
            'Simpan final berhasil: ' . count($docnos) . ' dokumen JUP telah diposting dan staging dibersihkan.'
        );
    }

    /** Batalkan import: hapus staging hasil upload milik user. */
    public function cancelImportJup()
    {
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/accounting/importdataJup');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $docnos = array_keys($this->jupImportSessionDocnos());

        try {
            if (!empty($docnos)) {
                $this->db->table('sc_tmp.jup_dtl')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();
                $this->db->table('sc_tmp.jup')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();
            }
        } catch (\Throwable $e) {
            log_message('error', 'cancelImportJup gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'Gagal membersihkan staging: ' . $e->getMessage());
        }

        $this->jupImportSetSessionDocnos([]);

        return redirect()->to($redirect)->with('success', 'Data import dibatalkan dan staging dibersihkan.');
    }

    /* =====================================================================
     * IMPORT PENERIMAAN KAS / BANK
     * ---------------------------------------------------------------------
     * Alur: unggah Excel -> staging import (berkas JSON milik user)
     *       -> kroscek -> simpan final ke sc_trx (lewat sc_tmp + trigger).
     * Tidak ada penulisan ke sc_tmp/sc_trx sebelum simpan final.
     * ===================================================================== */

    /** Nama file template import Penerimaan Kas/Bank. */
    private function pkbImportTemplateFile(): string
    {
        return 'template_import_penerimaan_kasbank.xlsx';
    }

    /** Hak input pada menu Penerimaan Kas/Bank (I.K.B.2). */
    private function pkbImportCanInput(): bool
    {
        $role = trim((string) $this->session->get('roleid'));
        $row  = $this->m_role->detail_user_akses($role, 'I.K.B.2')->getRowArray();

        return isset($row['a_input']) && trim((string) $row['a_input']) === 't';
    }

    /** Normalisasi label kolom template: hanya huruf/angka, uppercase. */
    private function pkbImportLabel(string $label): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($label)));
    }

    /**
     * Kontrak kolom template import Penerimaan Kas/Bank (18 kolom, berurutan).
     * Label kembar (NOBUKTI dan NILAI) dibedakan berdasarkan urutan kemunculan:
     * kolom blok header dipetakan lebih dulu, sisanya ke blok detail.
     */
    private function pkbImportColumnRules(): array
    {
        return [
            ['CABANG', 'cabang'],
            ['NOBUKTI', 'nobukti'],
            ['TGL', 'tanggal'],
            ['PPREFERENSI', 'pp'],
            ['CODECUSTOMER', 'kdcustomer'],
            ['NAMACUSTOMER', 'nmcustomer_header'],
            ['CURRCODE', 'currcode'],
            ['CURIDRISI1JIKAIDR', 'kurs'],
            ['CURIDR', 'kurs'],
            ['PRKKASBANK', 'prkkas'],
            ['PRKKAS', 'prkkas'],
            ['NILAI', 'nilai_header'],
            ['KETERANGANHEADER', 'keterangan_header'],
            ['NOBUKTI', 'nobukti_dtl'],
            ['KODEPERK', 'kode_perk'],
            ['KETERANGAN', 'keterangan_detail'],
            ['DK', 'dk'],
            ['COSTPROFITCENTER', 'cabang_dtl'],
            ['JOB', 'job'],
            ['NILAI', 'nilai'],
        ];
    }

    /** Kolom wajib pada file import (selain kolom pelengkap). */
    private function pkbImportRequiredKeys(): array
    {
        return [
            'cabang' => 'CABANG',
            'nobukti' => 'NOBUKTI',
            'tanggal' => 'TGL',
            'kdcustomer' => 'CODE CUSTOMER',
            'prkkas' => 'PRK KAS/BANK',
            'nilai_header' => 'NILAI (header)',
            'kode_perk' => 'KODE PERK.',
            'dk' => 'DK',
            'nilai' => 'NILAI (detail)',
        ];
    }

    /**
     * Halaman import Penerimaan Kas/Bank.
     * Menampilkan hasil staging (sc_im) + kroscek live sebelum simpan final.
     */
    public function importPenerimaanKB()
    {
        $data['title'] = 'Import Penerimaan Kas/Bank';
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        /* CODE UNTUK VERSI */
        $kodemenu = 'I.K.B.2';
        $versirelease = 'I.K.B.2/01';
        $releasedate = date('2025-04-12 00:00:00');
        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows'];
        $data['y'] = $x['res'];
        $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version'] = $versidb;
        /* END CODE UNTUK VERSI */

        $role = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $data['message'] = '';
        $data['templateFile'] = $this->pkbImportTemplateFile();
        $data['stagingInstalled'] = $this->m_finance->pkbImportStagingInstalled();

        $crosscheck = $data['stagingInstalled']
            ? $this->pkbImportCrosscheckAll($nama)
            : ['docs' => [], 'errors' => [], 'warnings' => [], 'ok' => true];

        $flashErrors = $this->session->getFlashdata('pkb_import_errors');
        $flashWarnings = $this->session->getFlashdata('pkb_import_warnings');

        $data['docs'] = $crosscheck['docs'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors) ? $flashErrors : $crosscheck['errors'];
        $data['importWarnings'] = is_array($flashWarnings) && !empty($flashWarnings) ? $flashWarnings : $crosscheck['warnings'];
        $data['crosscheckOk'] = $crosscheck['ok'];
        $data['crosscheckPassed'] = $this->pkbImportCrosscheckIsFresh($nama);
        $data['canInput'] = $this->pkbImportCanInput();
        $data['canSave'] = $crosscheck['ok'] && !empty($crosscheck['docs'])
            && $data['crosscheckPassed'] && $data['canInput'];

        $totalDebit = 0;
        $totalKredit = 0;
        $totalDetail = 0;
        $totalNilai = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalDebit += (float) ($doc['total_debit'] ?? 0);
            $totalKredit += (float) ($doc['total_kredit'] ?? 0);
            $totalNilai += (float) ($doc['nilai_header'] ?? 0);
            $totalDetail += count($doc['details'] ?? []);
        }
        $data['totalDebit'] = $totalDebit;
        $data['totalKredit'] = $totalKredit;
        $data['totalNilai'] = $totalNilai;
        $data['totalDetail'] = $totalDetail;

        return $this->template->render('finance/finance/v_import_penerimaankb', $data);
    }

    /**
     * Unduh template import Penerimaan Kas/Bank.
     * File statis: assets/files/template_import_jaccounting/
     *              template_import_penerimaan_kasbank.xlsx
     */
    public function templateImportPenerimaanKB()
    {
        $fileName = $this->pkbImportTemplateFile();
        $path = FCPATH . 'assets/files/template_import_jaccounting/' . $fileName;

        if (!is_file($path)) {
            log_message('error', 'Template import Penerimaan Kas/Bank tidak ditemukan: {path}', ['path' => $path]);
            return redirect()->to(base_url('ka/finance/importPenerimaanKB'))
                ->with('error', 'File template import tidak ditemukan pada server. Hubungi administrator.');
        }

        return $this->response->download($path, null, true)->setFileName($fileName);
    }

    /**
     * Baca file import Penerimaan Kas/Bank: pilih sheet yang memuat baris
     * header template (NOBUKTI + KODE PERK). Sheet petunjuk pada template
     * resmi membuat sheet aktif belum tentu berisi data.
     */
    private function pkbImportReadRows(string $path): array
    {
        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            return $this->readExcel($path);
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $fallback = [];

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) $fallback = $rows;

            foreach (array_slice($rows, 0, 10) as $row) {
                $cells = array_map(fn($v) => $this->pkbImportLabel((string) $v), (array) $row);
                if (in_array('NOBUKTI', $cells, true) && in_array('KODEPERK', $cells, true)) {
                    return $rows;
                }
            }
        }

        return $fallback;
    }

    /** Petakan baris header template menjadi indeks kolom per kunci data. */
    private function pkbImportHeaderIndex(array $headerCells): array
    {
        $index = [];
        $rules = $this->pkbImportColumnRules();

        foreach ($headerCells as $i => $label) {
            $loose = $this->pkbImportLabel((string) $label);
            if ($loose === '') {
                continue;
            }

            foreach ($rules as $rule) {
                [$pattern, $key] = $rule;
                if ($loose === $pattern && !array_key_exists($key, $index)) {
                    $index[$key] = $i;
                    break;
                }
            }
        }

        return $index;
    }

    /**
     * Baca baris file import menjadi dokumen Penerimaan Kas/Bank (header +
     * detail) sekaligus memvalidasi kolom wajib, master cabang/perkiraan/
     * customer, tanggal, DK, mata uang dan keseimbangan NILAI.
     */
    private function pkbImportParseRows(array $rows): array
    {
        $errors = [];
        $warnings = [];
        $docs = [];

        if (empty($rows)) {
            return ['docs' => [], 'errors' => [['row' => 0, 'docno' => '', 'message' => 'File kosong, tidak ada baris yang dapat dibaca.']], 'warnings' => []];
        }

        $headerIndex = null;
        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $cells = array_map(fn($v) => $this->pkbImportLabel((string) $v), (array) $row);
            if (in_array('NOBUKTI', $cells, true) && in_array('KODEPERK', $cells, true)) {
                $headerIndex = $idx;
                break;
            }
        }

        if ($headerIndex === null) {
            return ['docs' => [], 'errors' => [['row' => 1, 'docno' => '', 'message' => 'Baris header template (NOBUKTI + KODE PERK.) tidak ditemukan. Gunakan template import Penerimaan Kas/Bank.']], 'warnings' => []];
        }

        $headerCells = array_map(static fn($v) => (string) $v, (array) $rows[$headerIndex]);
        $index = $this->pkbImportHeaderIndex($headerCells);

        $missing = [];
        foreach ($this->pkbImportRequiredKeys() as $key => $label) {
            if (!array_key_exists($key, $index)) {
                $missing[] = $label;
            }
        }
        if (!empty($missing)) {
            return ['docs' => [], 'errors' => [['row' => $headerIndex + 1, 'docno' => '', 'message' => 'Kolom template belum lengkap: ' . implode(', ', $missing) . '.']], 'warnings' => []];
        }

        $coaMap = $this->jupImportCoaMap();
        $branchMap = $this->jupImportBranchMap();
        $customerMap = $this->m_finance->pkbImportCustomerMap();
        $sessionBranch = trim((string) $this->session->get('idbranchjob'));

        foreach (array_slice($rows, $headerIndex + 1) as $offset => $row) {
            $excelRow = $headerIndex + 2 + $offset;
            $row = (array) $row;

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

            $cell = static fn(string $key) => isset($index[$key]) ? trim((string) ($row[$index[$key]] ?? '')) : '';

            $docno = strtoupper($cell('nobukti'));
            $rowErrors = [];

            if ($docno === '') {
                $rowErrors[] = 'NOBUKTI wajib diisi.';
            } elseif (strlen($docno) > 20) {
                $rowErrors[] = 'NOBUKTI maksimal 20 karakter.';
            } elseif (!preg_match('/\d$/', $docno)) {
                $rowErrors[] = 'NOBUKTI harus diakhiri angka.';
            }

            [$cabang, $cabangError] = $this->jupImportResolveBranch($cell('cabang'), $branchMap, $sessionBranch);
            if ($cabangError !== '') {
                $rowErrors[] = $cabangError;
            }

            $tanggalRaw = $cell('tanggal');
            $docdate = $tanggalRaw === '' ? date('Y-m-d') : $this->jupImportParseDate($tanggalRaw);
            if ($docdate === null) {
                $rowErrors[] = 'TGL tidak valid, gunakan format DD-MM-YYYY dan tanggal harus ada pada kalender.';
            }

            $nilaiHeader = $this->jupImportParseAmount($cell('nilai_header'));
            if ($cell('nilai_header') === '') {
                $rowErrors[] = 'NILAI header wajib diisi.';
            } elseif ($nilaiHeader <= 0) {
                $rowErrors[] = 'NILAI header harus lebih besar dari 0.';
            }

            $pp = strtoupper(substr($cell('pp'), 0, 20));

            $kdcustomer = strtoupper($cell('kdcustomer'));
            if ($kdcustomer === '') {
                $rowErrors[] = 'CODE CUSTOMER wajib diisi.';
            }

            $prkkas = strtoupper($cell('prkkas'));
            if ($prkkas === '') {
                $rowErrors[] = 'PRK KAS/BANK wajib diisi.';
            } elseif (!isset($coaMap[$prkkas])) {
                $rowErrors[] = 'PRK KAS/BANK ' . $prkkas . ' tidak terdaftar pada master perkiraan.';
            }

            $currcode = strtoupper($cell('currcode'));
            if ($currcode === '') {
                $currcode = 'IDR';
            } elseif (strlen($currcode) > 3) {
                $rowErrors[] = 'CURRCODE maksimal 3 karakter.';
            }

            $kurs = $this->jupImportParseAmount($cell('kurs'));
            if ($currcode === 'IDR') {
                $kurs = 1;
            } elseif ($kurs <= 0) {
                $rowErrors[] = 'KURS wajib diisi (lebih besar dari 0) untuk mata uang selain IDR.';
            }

            $keteranganHeader = $cell('keterangan_header');

            /* ------------------------- blok detail ------------------------- */
            $kodePerk = strtoupper($cell('kode_perk'));
            if ($kodePerk === '') {
                $rowErrors[] = 'KODE PERK. wajib diisi.';
            } elseif (!isset($coaMap[$kodePerk])) {
                $rowErrors[] = 'KODE PERK. ' . $kodePerk . ' tidak terdaftar pada master perkiraan.';
            }

            $dkRaw = strtoupper($cell('dk'));
            if (in_array($dkRaw, ['D', 'DEBIT', 'DEBET', 'DR'], true)) {
                $dk = 'D';
            } elseif (in_array($dkRaw, ['K', 'KREDIT', 'CREDIT', 'CR'], true)) {
                $dk = 'K';
            } else {
                $dk = '';
                $rowErrors[] = 'DK harus D atau K.';
            }

            $nilai = $this->jupImportParseAmount($cell('nilai'));
            if ($cell('nilai') === '') {
                $rowErrors[] = 'NILAI detail wajib diisi.';
            } elseif ($nilai <= 0) {
                $rowErrors[] = 'NILAI detail harus lebih besar dari 0.';
            }

            $remarks = $cell('keterangan_detail');
            if ($remarks === '') {
                $rowErrors[] = 'KETERANGAN detail wajib diisi.';
            }

            $cabangDtlRaw = $cell('cabang_dtl');
            if ($cabangDtlRaw === '') {
                $cabangDtl = $cabang;
                $cabangDtlError = '';
            } else {
                [$cabangDtl, $cabangDtlError] = $this->jupImportResolveBranch($cabangDtlRaw, $branchMap, $cabang);
            }
            if ($cabangDtlError !== '') {
                $rowErrors[] = 'COST/PROFIT CENTER: ' . $cabangDtlError;
            }

            $nobuktiDtl = strtoupper(substr($cell('nobukti_dtl'), 0, 30));

            if (!empty($rowErrors)) {
                foreach ($rowErrors as $msg) {
                    $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => $msg];
                }
                continue;
            }

            $headerKey = [
                'cabang' => $cabang,
                'docdate' => $docdate,
                'pp' => $pp,
                'kdcustomer' => $kdcustomer,
                'currcode' => $currcode,
                'kurs' => round($kurs, 6),
                'prkkas' => $prkkas,
                'nilai_header' => round($nilaiHeader, 2),
                'keterangan' => $keteranganHeader,
            ];

            if (!isset($docs[$docno])) {
                $master = $customerMap[$kdcustomer] ?? null;
                if ($master === null) {
                    $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => 'CODE CUSTOMER ' . $kdcustomer . ' tidak terdaftar pada master customer.'];
                    continue;
                }

                $docs[$docno] = array_merge($headerKey, [
                    'docno' => $docno,
                    'nmcustomer' => strtoupper((string) $master['nmcustomer']),
                    'alamatcustomer' => strtoupper((string) $master['alamat1']),
                    'jthtempo' => (float) $master['jthtempo'],
                    'nmprkkas' => strtoupper((string) ($coaMap[$prkkas] ?? '')),
                    'row_no' => $excelRow,
                    'details' => [],
                ]);

                $nmFile = $cell('nmcustomer_header');
                if ($nmFile !== '' && strtoupper($nmFile) !== strtoupper((string) $master['nmcustomer'])) {
                    $warnings[] = [
                        'row' => $excelRow,
                        'docno' => $docno,
                        'message' => 'NAMA CUSTOMER pada file (' . $nmFile . ') berbeda dengan master (' . $master['nmcustomer'] . '); yang dipakai adalah master.',
                    ];
                }
            } else {
                $labels = [
                    'cabang' => 'CABANG',
                    'docdate' => 'TGL',
                    'pp' => 'PP/REFERENSI',
                    'kdcustomer' => 'CODE CUSTOMER',
                    'prkkas' => 'PRK KAS/BANK',
                    'currcode' => 'CURRCODE',
                    'kurs' => 'CUR/IDR',
                    'nilai_header' => 'NILAI (header)',
                    'keterangan' => 'KETERANGAN HEADER',
                ];

                $mismatch = [];
                foreach ($labels as $key => $label) {
                    $same = in_array($key, ['kurs', 'nilai_header'], true)
                        ? abs((float) $docs[$docno][$key] - (float) $headerKey[$key]) <= 0.005
                        : $docs[$docno][$key] === $headerKey[$key];

                    if (!$same) {
                        $mismatch[] = $label;
                    }
                }

                if (!empty($mismatch)) {
                    $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => implode(', ', $mismatch) . ' berbeda dengan baris sebelumnya untuk NOBUKTI yang sama.'];
                    continue;
                }
            }

            $line = count($docs[$docno]['details']) + 1;

            $docs[$docno]['details'][] = [
                'row_no' => $excelRow,
                'nobukti' => $nobuktiDtl,
                'idcoa' => $kodePerk,
                'nmcoa' => strtoupper((string) ($coaMap[$kodePerk] ?? '')),
                'remarks' => $remarks,
                'dk' => $dk,
                'cabang' => $cabangDtl,
                'nilai' => round($nilai, 2),
                'nilaiakhir' => round($nilai * $kurs, 2),
                'job' => strtoupper(substr($cell('job'), 0, 30)),
                'uniqueid' => hash('sha256', 'PKBIMPORT|' . $docno . '|' . $line . '|' . $kodePerk . '|' . $nilai . '|' . $dk),
            ];
        }

        foreach ($docs as $docno => $doc) {
            if (empty($doc['details'])) {
                $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' tidak memiliki baris detail.'];
                continue;
            }

            $debit = 0;
            $kredit = 0;
            foreach ($doc['details'] as $dtl) {
                if ($dtl['dk'] === 'D') {
                    $debit += (float) $dtl['nilai'];
                } else {
                    $kredit += (float) $dtl['nilai'];
                }
            }

            $selisih = round((float) $doc['nilai_header'] - ($kredit - $debit), 2);
            if (abs($selisih) > 0.05) {
                $errors[] = [
                    'row' => $doc['row_no'],
                    'docno' => $docno,
                    'message' => 'NILAI header (' . number_format((float) $doc['nilai_header'], 2)
                        . ') tidak sama dengan KREDIT - DEBIT (' . number_format($kredit - $debit, 2)
                        . '), selisih ' . number_format($selisih, 2) . '.',
                ];
            }
        }

        if (empty($docs) && empty($errors)) {
            $errors[] = ['row' => $headerIndex + 2, 'docno' => '', 'message' => 'Tidak ada baris data pada file.'];
        }

        return ['docs' => $docs, 'errors' => $errors, 'warnings' => $warnings];
    }

    /** Muat staging user lalu kroscek terhadap transaksi final. */
    private function pkbImportCrosscheckAll(string $nama): array
    {
        if (!$this->m_finance->pkbImportStagingInstalled()) {
            return ['docs' => [], 'errors' => [], 'warnings' => [], 'ok' => true];
        }

        $headers = $this->m_finance->pkbImportStagingHeaders($nama);
        $details = $this->m_finance->pkbImportStagingDetails($nama);

        return $this->pkbImportCrosscheck($headers, $details);
    }

    /**
     * Sidik staging: dipakai agar kroscek yang disetujui benar-benar milik
     * data yang sedang ditampilkan (bukan staging lama).
     */
    private function pkbImportStagingSignature(string $nama, array $headers, array $details): string
    {
        $parts = ['U|' . $nama];

        foreach ($headers as $row) {
            $parts[] = 'H|' . trim((string) ($row['docno'] ?? ''))
                . '|' . (string) ($row['nilai_header'] ?? '')
                . '|' . trim((string) ($row['currcode'] ?? ''))
                . '|' . (string) ($row['kurs'] ?? '');
        }

        foreach ($details as $row) {
            $parts[] = 'D|' . trim((string) ($row['docno'] ?? ''))
                . '|' . (string) ($row['id'] ?? '')
                . '|' . (string) ($row['nilai'] ?? '')
                . '|' . trim((string) ($row['dk'] ?? ''));
        }

        return hash('sha256', implode("\n", $parts));
    }

    /** Tandai bahwa kroscek untuk staging saat ini sudah disetujui user. */
    private function pkbImportSetCrosscheckPassed(string $nama): void
    {
        $headers = $this->m_finance->pkbImportStagingHeaders($nama);
        $details = $this->m_finance->pkbImportStagingDetails($nama);

        $this->session->set('pkb_import_crosscheck', $this->pkbImportStagingSignature($nama, $headers, $details));
        $this->session->set('pkb_import_crosscheck_time', time());
    }

    /** Hapus tanda kroscek (setelah upload baru, batal, atau simpan final). */
    private function pkbImportClearCrosscheckPassed(): void
    {
        $this->session->remove('pkb_import_crosscheck');
        $this->session->remove('pkb_import_crosscheck_time');
    }

    /** Apakah kroscek yang disetujui masih berlaku untuk staging saat ini. */
    private function pkbImportCrosscheckIsFresh(string $nama): bool
    {
        $saved = trim((string) $this->session->get('pkb_import_crosscheck'));
        if ($saved === '' || !$this->m_finance->pkbImportStagingInstalled()) {
            return false;
        }

        $headers = $this->m_finance->pkbImportStagingHeaders($nama);
        if (empty($headers)) {
            return false;
        }

        $details = $this->m_finance->pkbImportStagingDetails($nama);
        $signature = $this->pkbImportStagingSignature($nama, $headers, $details);

        if (!hash_equals($saved, $signature)) {
            return false;
        }

        $stamp = (int) $this->session->get('pkb_import_crosscheck_time');

        return $stamp > 0 && (time() - $stamp) <= 1800;
    }

    /**
     * Kroscek staging import Penerimaan Kas/Bank terhadap transaksi final.
     * Yang diperiksa: duplikasi NOBUKTI di staging, keberadaan NOBUKTI pada
     * transaksi final, kelengkapan detail, keseimbangan NILAI header terhadap
     * (KREDIT - DEBIT), master perkiraan, serta periode akuntansi yang tutup.
     */
    private function pkbImportCrosscheck(array $headers, array $details): array
    {
        $errors   = [];
        $warnings = [];

        if (empty($headers)) {
            return ['docs' => [], 'errors' => [], 'warnings' => [], 'ok' => false];
        }

        $closedPeriods = $this->m_finance->jupImportClosedPeriods();
        $coaMap        = $this->jupImportCoaMap();

        $docnos = [];
        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno !== '') {
                $docnos[$docno] = true;
            }
        }
        $docnos = array_keys($docnos);

        $existingMap = array_fill_keys($this->m_finance->pkbImportExistingDocnos($docnos), true);

        $detailsByDoc = [];
        foreach ($details as $detail) {
            $docno = trim((string) ($detail['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }
            $detailsByDoc[$docno][] = $detail;
        }

        $docs = [];
        $seen = [];

        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }

            if (isset($seen[$docno])) {
                $errors[] = [
                    'row'     => (int) ($header['row_no'] ?? 0),
                    'docno'   => $docno,
                    'message' => 'NOBUKTI ' . $docno . ' muncul lebih dari satu kali pada staging import.',
                ];
                continue;
            }
            $seen[$docno] = true;

            $rows        = $detailsByDoc[$docno] ?? [];
            $totalDebit  = 0.0;
            $totalKredit = 0.0;

            foreach ($rows as $row) {
                $nilai = (float) ($row['nilai'] ?? 0);
                $dk    = strtoupper(trim((string) ($row['dk'] ?? '')));

                if (in_array($dk, ['D', 'DEBIT', 'DEBET', 'DR'], true)) {
                    $totalDebit += $nilai;
                } else {
                    $totalKredit += $nilai;
                }
            }

            $totalDebit  = round($totalDebit, 2);
            $totalKredit = round($totalKredit, 2);
            $nilaiHeader = round((float) ($header['nilai_header'] ?? 0), 2);
            $selisih     = round($totalKredit - $totalDebit - $nilaiHeader, 2);

            $docdate    = trim((string) ($header['docdate'] ?? ''));
            $currcode   = strtoupper(trim((string) ($header['currcode'] ?? 'IDR')));
            $kurs       = (float) ($header['kurs'] ?? 0);
            $prkkas     = strtoupper(trim((string) ($header['prkkas'] ?? '')));
            $kdcustomer = strtoupper(trim((string) ($header['kdcustomer'] ?? '')));

            $docs[] = [
                'docno'          => $docno,
                'docdate'        => $docdate,
                'cabang'         => trim((string) ($header['cabang'] ?? '')),
                'pp'             => trim((string) ($header['pp'] ?? '')),
                'kdcustomer'     => $kdcustomer,
                'nmcustomer'     => trim((string) ($header['nmcustomer'] ?? '')),
                'alamatcustomer' => (string) ($header['alamatcustomer'] ?? ''),
                'jthtempo'       => (float) ($header['jthtempo'] ?? 0),
                'currcode'       => $currcode,
                'kurs'           => $kurs,
                'prkkas'         => $prkkas,
                'nmprkkas'       => trim((string) ($header['nmprkkas'] ?? '')),
                'nilai_header'   => $nilaiHeader,
                'keterangan'     => (string) ($header['keterangan'] ?? ''),
                'row_no'         => (int) ($header['row_no'] ?? 0),
                'total_debit'    => $totalDebit,
                'total_kredit'   => $totalKredit,
                'selisih'        => $selisih,
                'detail_count'   => count($rows),
                'exists'         => isset($existingMap[$docno]),
                'closed'         => false,
                'details'        => $rows,
            ];

            $last = count($docs) - 1;

            $this->pkbImportCrosscheckRules($docs[$last], $coaMap, $closedPeriods, $errors);
        }

        return [
            'docs'     => $docs,
            'errors'   => $errors,
            'warnings' => $warnings,
            'ok'       => empty($errors),
        ];
    }
    /**
     * Aturan kroscek per dokumen staging (dipisah agar mudah dibaca).
     * Dipanggil dengan referensi agar status periode tutup dapat disimpan.
     */
    private function pkbImportCrosscheckRules(array &$doc, array $coaMap, array $closedPeriods, array &$errors): void
    {
        $docno = $doc['docno'];

        if ($doc['detail_count'] === 0) {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' tidak memiliki baris detail.'];
        }

        if ($doc['detail_count'] > 0 && abs((float) $doc['selisih']) > 0.05) {
            $errors[] = [
                'row'     => $doc['row_no'],
                'docno'   => $docno,
                'message' => 'NOBUKTI ' . $docno . ': NILAI header (' . number_format((float) $doc['nilai_header'], 2)
                    . ') tidak sama dengan KREDIT - DEBIT (' . number_format((float) $doc['total_kredit'] - (float) $doc['total_debit'], 2)
                    . '), selisih ' . number_format((float) $doc['selisih'], 2) . '.',
            ];
        }

        if ($doc['kdcustomer'] === '') {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' belum memiliki CODE CUSTOMER.'];
        }

        if ($doc['prkkas'] === '' || !isset($coaMap[$doc['prkkas']])) {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'PRK KAS/BANK ' . $doc['prkkas'] . ' pada NOBUKTI ' . $docno . ' tidak terdaftar pada master perkiraan.'];
        }

        if ($doc['currcode'] !== '' && $doc['currcode'] !== 'IDR' && (float) $doc['kurs'] <= 0) {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'KURS NOBUKTI ' . $docno . ' harus lebih besar dari 0 karena CURRCODE ' . $doc['currcode'] . '.'];
        }

        foreach ($doc['details'] as $i => $row) {
            $idcoa = strtoupper(trim((string) ($row['idcoa'] ?? '')));
            if ($idcoa === '' || !isset($coaMap[$idcoa])) {
                $errors[] = [
                    'row'     => (int) ($row['row_no'] ?? $doc['row_no']),
                    'docno'   => $docno,
                    'message' => 'KODE PERK. ' . ($idcoa === '' ? '(kosong)' : $idcoa) . ' pada NOBUKTI ' . $docno
                        . ' baris detail ke-' . ($i + 1) . ' tidak terdaftar pada master perkiraan.',
                ];
            }

            if (abs((float) ($row['nilai'] ?? 0)) < 0.005) {
                $errors[] = [
                    'row'     => (int) ($row['row_no'] ?? $doc['row_no']),
                    'docno'   => $docno,
                    'message' => 'NOBUKTI ' . $docno . ' memiliki baris detail NILAI 0 pada urutan ' . ($i + 1)
                        . ' sehingga tidak dapat diposting. Batalkan import lalu unggah ulang file tanpa baris NILAI 0.',
                ];
            }
        }

        if (!empty($doc['exists'])) {
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' sudah terdaftar pada transaksi Penerimaan Kas/Bank.'];
        }

        $docdate = trim((string) $doc['docdate']);
        $period  = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $docdate, $m) ? substr($m[1], 2, 2) . $m[2] : '';

        if ($period !== '' && in_array($period, $closedPeriods, true)) {
            $doc['closed'] = true;
            $errors[] = ['row' => $doc['row_no'], 'docno' => $docno, 'message' => 'NOBUKTI ' . $docno . ' berada pada periode ' . $period . ' yang sudah TUTUP (closing).'];
        }
    }

    /**
     * Unggah file import Penerimaan Kas/Bank: baca, validasi, lalu tulis ke
     * staging import milik user (berkas JSON). Belum menyentuh transaksi final.
     */
    public function prosesImportPenerimaanKB()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/finance/importPenerimaanKB');

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->pkbImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Penerimaan Kas/Bank.');
        }

        if (!$this->m_finance->pkbImportStagingInstalled()) {
            return redirect()->to($redirect)->with('error', 'Folder staging import belum dapat ditulisi pada server ini. Hubungi administrator sistem.');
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

        $uploadPath = WRITEPATH . 'uploads/import_penerimaankb/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama !== '' ? $nama : 'user');
        $newName  = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportPenerimaanKB gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->pkbImportReadRows($path);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportPenerimaanKB gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }
        @unlink($path);

        $parsed = $this->pkbImportParseRows($rows);
        if (!empty($parsed['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid. Perbaiki file lalu unggah ulang.')
                ->with('pkb_import_errors', $parsed['errors'])
                ->with('pkb_import_warnings', $parsed['warnings'] ?? []);
        }

        $docs    = array_values($parsed['docs']);
        if (empty($docs)) {
            return redirect()->to($redirect)->with('error', 'Tidak ada dokumen yang dapat diimport dari file tersebut.');
        }

        $token = bin2hex(random_bytes(16));

        try {
            // Staging upload sebelumnya milik user ini digantikan upload terbaru.
            $nDetail = $this->m_finance->pkbImportSaveStaging($nama, $docs, $token);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportPenerimaanKB gagal menyimpan staging: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $e->getMessage());
        }

        // Staging berubah: tanda kroscek lama tidak berlaku lagi.
        $this->pkbImportClearCrosscheckPassed();

        return redirect()->to($redirect)
            ->with('success', 'Upload berhasil: ' . count($docs) . ' dokumen / ' . $nDetail . ' baris detail masuk ke staging. Periksa hasil kroscek lalu lakukan simpan final.')
            ->with('pkb_import_warnings', $parsed['warnings'] ?? []);
    }

    /**
     * Kroscek data staging import Penerimaan Kas/Bank milik user yang login.
     * Bila seluruh dokumen valid, tanda kroscek disimpan pada session sehingga
     * tombol Simpan Final dapat dipakai.
     */
    public function kroscekImportPenerimaanKB()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/finance/importPenerimaanKB');

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->pkbImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Penerimaan Kas/Bank.');
        }

        if (!$this->m_finance->pkbImportStagingInstalled()) {
            return redirect()->to($redirect)->with('error', 'Folder staging import belum dapat ditulisi pada server ini. Hubungi administrator sistem.');
        }

        $headers = $this->m_finance->pkbImportStagingHeaders($nama);
        if (empty($headers)) {
            $this->pkbImportClearCrosscheckPassed();
            return redirect()->to($redirect)->with('error', 'Belum ada data staging. Unggah file import terlebih dahulu.');
        }

        $details    = $this->m_finance->pkbImportStagingDetails($nama);
        $crosscheck = $this->pkbImportCrosscheck($headers, $details);

        if (!$crosscheck['ok']) {
            $this->pkbImportClearCrosscheckPassed();
            return redirect()->to($redirect)
                ->with('error', 'Kroscek gagal: ' . count($crosscheck['errors']) . ' masalah ditemukan. Perbaiki file lalu unggah ulang.')
                ->with('pkb_import_errors', $crosscheck['errors'])
                ->with('pkb_import_warnings', $crosscheck['warnings']);
        }

        $this->pkbImportSetCrosscheckPassed($nama);

        $totalDetail = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalDetail += (int) $doc['detail_count'];
        }

        return redirect()->to($redirect)
            ->with('success', 'Kroscek berhasil: ' . count($crosscheck['docs']) . ' dokumen / ' . $totalDetail
                . ' baris detail valid dan siap disimpan final.')
            ->with('pkb_import_warnings', $crosscheck['warnings']);
    }

    /**
     * Simpan final: staging import diposting ke transaksi resmi melalui
     * sc_tmp.penerimaankb (status E -> F) sehingga trigger
     * sc_tmp.penerimaankb_finalize() menulis ke sc_trx.penerimaankb(_dtl)
     * dan trigger BANKIN membentuk transaction_dt.
     */
    public function simpanFinalImportPenerimaanKB()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/finance/importPenerimaanKB');

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->pkbImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Penerimaan Kas/Bank.');
        }

        if (!$this->m_finance->pkbImportStagingInstalled()) {
            return redirect()->to($redirect)->with('error', 'Folder staging import belum dapat ditulisi pada server ini. Hubungi administrator sistem.');
        }

        $headers = $this->m_finance->pkbImportStagingHeaders($nama);
        if (empty($headers)) {
            $this->pkbImportClearCrosscheckPassed();
            return redirect()->to($redirect)->with('error', 'Tidak ada data import yang siap disimpan. Silakan unggah file terlebih dahulu.');
        }

        if (!$this->pkbImportCrosscheckIsFresh($nama)) {
            return redirect()->to($redirect)->with('error', 'Lakukan kroscek ulang sebelum menyimpan final. Kroscek sebelumnya sudah kedaluwarsa atau data staging berubah.');
        }

        $details    = $this->m_finance->pkbImportStagingDetails($nama);
        $crosscheck = $this->pkbImportCrosscheck($headers, $details);

        if (!$crosscheck['ok']) {
            $this->pkbImportClearCrosscheckPassed();
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada data yang belum valid.')
                ->with('pkb_import_errors', $crosscheck['errors']);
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
            // 1. Pastikan belum ada dokumen final dengan NOBUKTI yang sama.
            $duplikat = $this->m_finance->pkbImportExistingDocnos($docnos);
            if (!empty($duplikat)) {
                throw new \RuntimeException('NOBUKTI berikut sudah ada pada transaksi Penerimaan Kas/Bank: ' . implode(', ', $duplikat) . '.');
            }

            // 2. Bersihkan draft sc_tmp milik user untuk NOBUKTI ini agar tidak dobel.
            $db->table('sc_tmp.penerimaankb_dtl')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();
            $db->table('sc_tmp.penerimaankb')->where('inputby', $nama)->whereIn('docno', $docnos)->delete();

            // 3. Tulis draft sc_tmp dari hasil kroscek.
            $detailRows = [];
            $idurutMap  = [];
            $postedDocnos = [];

            foreach ($docs as $doc) {
                $nilaiHeader = round((float) $doc['nilai_header'], 2);
                $totalDpp    = round((float) $doc['total_kredit'] - (float) $doc['total_debit'], 2);
                $balance     = round($nilaiHeader + (float) $doc['total_debit'] - (float) $doc['total_kredit'], 2);

                if (abs($balance) > 0.05) {
                    throw new \RuntimeException('Dokumen ' . $doc['docno'] . ' tidak balance (selisih ' . number_format($balance, 2) . ').');
                }

                $db->table('sc_tmp.penerimaankb')->insert([
                    'docno'          => $doc['docno'],
                    'docdate'        => $this->penerimaanKBDateDisplay($doc['docdate']),
                    'cabang'         => strtoupper((string) $doc['cabang']),
                    'pemohon'        => strtoupper($nama),
                    'kdcustomer'     => $doc['kdcustomer'],
                    'nmcustomer'     => strtoupper((string) $doc['nmcustomer']),
                    'alamatcustomer' => strtoupper((string) $doc['alamatcustomer']),
                    'prkkas'         => $doc['prkkas'],
                    'nmprkkas'       => strtoupper((string) $doc['nmprkkas']),
                    'np'             => '',
                    'jthtempo'       => (float) $doc['jthtempo'],
                    'isinclusive'    => 'N',
                    'currcode'       => $doc['currcode'] !== '' ? $doc['currcode'] : 'IDR',
                    'kurs'           => (float) $doc['kurs'] > 0 ? (float) $doc['kurs'] : 1,
                    'dpp'            => $nilaiHeader,
                    'jumlahpajak'    => 0,
                    'total'          => $totalDpp,
                    'status'         => 'E',
                    'keterangan'     => strtoupper((string) $doc['keterangan']),
                    'balance'        => $balance,
                    'inputby'        => $nama,
                    'inputdate'      => $now,
                ]);

                // idurut draft dipakai memetakan dokumen final, karena trigger
                // finalize dapat menomori ulang docno yang sudah terpakai.
                $draft = $db->table('sc_tmp.penerimaankb')
                    ->select('idurut')
                    ->where('inputby', $nama)
                    ->where('docno', $doc['docno'])
                    ->where('status', 'E')
                    ->orderBy('idurut', 'DESC')
                    ->get()
                    ->getRowArray();

                $idurut = (int) ($draft['idurut'] ?? 0);
                if ($idurut <= 0) {
                    throw new \RuntimeException('Draft sc_tmp untuk dokumen ' . $doc['docno'] . ' tidak terbentuk.');
                }

                $idurutMap[$doc['docno']] = $idurut;

                $line = 0;
                foreach ($doc['details'] as $dtl) {
                    $line++;
                    $nilai = round((float) $dtl['nilai'], 2);

                    $detailRows[] = [
                        'docno'      => $doc['docno'],
                        'nobukti'    => (string) $dtl['nobukti'],
                        'idcoa'      => strtoupper(trim((string) $dtl['idcoa'])),
                        'nmcoa'      => (string) $dtl['nmcoa'],
                        'remarks'    => (string) $dtl['remarks'],
                        'dk'         => strtoupper(trim((string) $dtl['dk'])),
                        'cabang'     => (string) $dtl['cabang'],
                        'nilai'      => $nilai,
                        'nilaiakhir' => $nilai,
                        'nilai_ref'  => $nilai,
                        'jurnalref'  => 'YES',
                        'currcode'   => $doc['currcode'] !== '' ? $doc['currcode'] : 'IDR',
                        'kurs'       => (float) $doc['kurs'] > 0 ? (float) $doc['kurs'] : 1,
                        'uniqueid'   => hash('sha256', 'PKBIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
                        'status'     => 'E',
                        'inputby'    => $nama,
                        'inputdate'  => $now,
                    ];
                }
            }

            foreach (array_chunk($detailRows, 200) as $chunk) {
                $db->table('sc_tmp.penerimaankb_dtl')->insertBatch($chunk);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Draft sc_tmp gagal disimpan.');
            }

            // 4. Status E -> F per dokumen memicu trigger sc_tmp.penerimaankb_finalize().
            foreach ($docs as $doc) {
                $db->table('sc_tmp.penerimaankb')
                    ->where('inputby', $nama)
                    ->where('docno', $doc['docno'])
                    ->where('status', 'E')
                    ->update([
                        'status'     => 'F',
                        'updateby'   => $nama,
                        'updatedate' => $now,
                    ]);

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Posting final dokumen ' . $doc['docno'] . ' gagal pada database.');
                }

                // 5. Verifikasi hasil posting per dokumen (dipetakan lewat idurut).
                $idurut     = (int) ($idurutMap[$doc['docno']] ?? 0);
                $finalDraft = $db->table('sc_trx.penerimaankb')
                    ->select('docno')
                    ->where('idurut', $idurut)
                    ->where('inputby', $nama)
                    ->get()
                    ->getRowArray();

                $finalDocno = trim((string) ($finalDraft['docno'] ?? ''));
                if ($finalDocno === '') {
                    throw new \RuntimeException('Dokumen ' . $doc['docno'] . ' tidak terbentuk pada transaksi final.');
                }

                $final = $this->m_finance->pkbImportFinalHeader($finalDocno);
                if (!$final) {
                    throw new \RuntimeException('Dokumen ' . $finalDocno . ' tidak ditemukan pada transaksi final.');
                }

                if (strtoupper(trim((string) ($final['status'] ?? ''))) !== 'F') {
                    throw new \RuntimeException('Dokumen ' . $finalDocno . ' tersimpan dengan status ' . trim((string) $final['status']) . ', bukan F.');
                }

                if (abs((float) ($final['balance'] ?? 0)) > 0.05) {
                    throw new \RuntimeException('Dokumen ' . $finalDocno . ' memiliki balance ' . trim((string) $final['balance']) . ' setelah posting.');
                }

                $jumlahDetail = count($doc['details']);

                if ($this->m_finance->pkbImportFinalDetailCount($finalDocno) !== $jumlahDetail) {
                    throw new \RuntimeException('Jumlah detail dokumen ' . $finalDocno . ' pada transaksi tidak sesuai (seharusnya ' . $jumlahDetail . ' baris).');
                }

                if ($this->m_finance->pkbImportTransactionCount($finalDocno) !== $jumlahDetail) {
                    throw new \RuntimeException('Jurnal BANKIN dokumen ' . $finalDocno . ' tidak terbentuk lengkap (seharusnya ' . $jumlahDetail . ' baris).');
                }

                $postedDocnos[$finalDocno] = $finalDocno;
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalImportPenerimaanKB gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Simpan final gagal: ' . $this->pkbImportFinalErrorMessage($e));
        }

        // Staging hanya dibersihkan setelah seluruh dokumen terverifikasi.
        try {
            $this->m_finance->pkbImportClearStaging($nama);
        } catch (\Throwable $e) {
            log_message('error', 'simpanFinalImportPenerimaanKB gagal membersihkan staging: {pesan}', ['pesan' => $e->getMessage()]);
        }

        $this->pkbImportClearCrosscheckPassed();

        /* LOG AKTIVITAS : IMPORT FINAL PENERIMAAN KAS/BANK (I.K.B.2) */
        foreach (array_keys($postedDocnos) as $docnoImport) {
            $docnoImport = trim((string) $docnoImport);

            if ($docnoImport === '') {
                continue;
            }

            $logData = $this->financeLogFinalSnapshot(
                'sc_trx.penerimaankb',
                'sc_trx.penerimaankb_dtl',
                $docnoImport,
                'IMPORT FINAL PENERIMAAN KAS/BANK',
                array('menu_import' => 'PENERIMAAN KAS/BANK')
            );

            $this->financeLogWrite($docnoImport, 'I', 'I.K.B.2', $logData);
        }

        $renamed = array_values(array_diff(array_keys($postedDocnos), $docnos));
        $pesan   = 'Simpan final berhasil: ' . count($postedDocnos) . ' dokumen Penerimaan Kas/Bank telah diposting ke transaksi final dan staging dibersihkan.';

        if (!empty($renamed)) {
            $pesan .= ' Sistem menomori ulang dokumen berikut karena nomornya sudah dipakai: ' . implode(', ', $renamed) . '.';
        }

        return redirect()->to($redirect)->with('success', $pesan);
    }



    /** Terjemahkan error database posting Penerimaan Kas/Bank jadi pesan ringkas. */
    private function pkbImportFinalErrorMessage(\Throwable $e): string
    {
        $raw = trim(preg_replace('/\s+/', ' ', (string) $e->getMessage()));

        if (preg_match('/COA (detail|bank) .*tidak ditemukan|COA bank \(prkkas\) kosong/i', $raw)) {
            return 'Perkiraan (COA) pada file tidak terdaftar di master COA. ' . $raw;
        }

        if (stripos($raw, 'Nilai akhir wajib diisi') !== false) {
            return 'Nilai detail wajib diisi. Periksa kolom NILAI pada file import.';
        }

        if (stripos($raw, 'Nilai detail tidak boleh negatif') !== false) {
            return 'Nilai detail tidak boleh negatif. Periksa kembali nominal pada file import.';
        }

        if (stripos($raw, 'Format docdate tidak dikenali') !== false) {
            return 'Format tanggal (TGL) tidak dikenali. Gunakan format dd-mm-yyyy atau yyyy-mm-dd.';
        }

        if (stripos($raw, 'Nomor dokumen melebihi 30 karakter') !== false) {
            return 'Nomor bukti hasil penomoran otomatis melebihi 30 karakter. Pendekkan NOBUKTI pada file import.';
        }

        if (stripos($raw, 'pk_trx_penerimaankb') !== false || stripos($raw, 'penerimaankb_dtl_pkey') !== false) {
            return 'Terjadi bentrok data saat posting (kunci transaksi sudah dipakai). Ulangi import dengan NOBUKTI lain.';
        }

        if (stripos($raw, 'uniqueid') !== false && stripos($raw, 'transaction_dt') !== false) {
            return 'Jurnal transaksi bentrok (uniqueid sudah dipakai). Ulangi simpan final beberapa saat lagi.';
        }

        if (function_exists('mb_substr')) {
            return 'Simpan final gagal diproses oleh database: ' . mb_substr($raw, 0, 300);
        }

        return 'Simpan final gagal diproses oleh database: ' . substr($raw, 0, 300);
    }

    /** Batalkan import: bersihkan staging import milik user. */
    public function cancelImportPenerimaanKB()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('ka/finance/importPenerimaanKB');

        if ($nama === '') {
            return redirect()->to(base_url('login'))->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        if (!$this->pkbImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Penerimaan Kas/Bank.');
        }

        try {
            $this->m_finance->pkbImportClearStaging($nama);
        } catch (\Throwable $e) {
            log_message('error', 'cancelImportPenerimaanKB gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to($redirect)->with('error', 'Gagal membersihkan staging: ' . $e->getMessage());
        }

        $this->pkbImportClearCrosscheckPassed();

        return redirect()->to($redirect)->with('success', 'Data import dibatalkan dan staging dibersihkan.');
    }

    /* =========================================================
       LOG AKTIVITAS KEUANGAN & ACCOUNTING (sc_log.logtrans)
       ---------------------------------------------------------
       Helper di bawah HANYA membaca data untuk snapshot dan
       menulis log. Alur transaksi I.K.A.1 / I.K.B.1 - I.K.B.3
       tidak diubah sama sekali.
       ========================================================= */

    /**
     * Tulis log aktivitas keuangan & accounting (modul I.K).
     */
    private function financeLogWrite($docno, $action, $menu, array $data = [])
    {
        $docno = trim((string) $docno);

        return $this->logingdata->write(
            $docno !== '' ? $docno : '-',
            $action,
            'I.K',
            $menu,
            $data
        );
    }

    /**
     * Kolom header yang ikut dicatat pada payload log.
     */
    private function financeLogHeaderFields()
    {
        return array(
            'doctype', 'docdate', 'docref', 'docnotmp', 'cabang', 'pemohon', 'tipe_um',
            'kdcustomer', 'nmcustomer', 'alamatcustomer',
            'kdsupplier', 'nmsupplier', 'alamatsupplier',
            'prkkas', 'nmprkkas', 'prkum', 'np', 'idtax', 'isinclusive',
            'currcode', 'kurs', 'dpp', 'jumlahpajak', 'total', 'balance',
            'jthtempo', 'keterangan', 'printby', 'printdate', 'status',
        );
    }

    /**
     * Snapshot header. Bila $docno kosong, dicari berdasarkan inputby
     * (dipakai pada halaman entry yang hanya menyimpan draft milik user).
     */
    private function financeLogHeader($table, $docno, $user = null)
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

            $row = $builder->orderBy('idurut', 'DESC')->limit(1)->get()->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'Logingdata snapshot header ' . $table . ': ' . $e->getMessage());

            return array();
        }

        if (empty($row)) {
            return array();
        }

        return $this->financeLogFilterHeaderRow($row);
    }

    /**
     * Filter baris header menjadi payload log yang ringkas.
     */
    private function financeLogFilterHeaderRow(array $row)
    {
        $out = array('docno' => trim((string) ($row['docno'] ?? '')));
        $numeric = array('kurs', 'dpp', 'jumlahpajak', 'total', 'balance');

        foreach ($this->financeLogHeaderFields() as $field) {
            if (!array_key_exists($field, $row) || $row[$field] === null || $row[$field] === '') {
                continue;
            }

            $value = $row[$field];

            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value !== '' && in_array($field, $numeric, true)) {
                $value = (float) $value;
            }

            $out[$field] = $value;
        }

        return $out;
    }

    /**
     * Snapshot detail draft/transaksi (hanya kolom penting agar log ringkas).
     */
    private function financeLogItems($table, $docno, $key = 'idurut')
    {
        $docno = trim((string) $docno);

        if ($docno === '' || trim((string) $table) === '') {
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

        return $this->financeLogFilterItemRows($rows);
    }

    /**
     * Snapshot baris tertentu (mis. sebelum hapus detail berdasarkan id).
     */
    private function financeLogRowsByIds($table, $column, array $ids)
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

        return $this->financeLogFilterItemRows($rows);
    }

    /**
     * Filter baris detail menjadi payload log yang ringkas.
     */
    private function financeLogFilterItemRows(array $rows)
    {
        $keep = array(
            'idurut', 'docno', 'nobukti', 'idcoa', 'nmcoa', 'remarks',
            'dk', 'cabang', 'nilai', 'nilaiakhir', 'nilai_ref', 'jurnalref',
            'currcode', 'kurs', 'status',
        );

        $items = array();
        $numeric = array('nilai', 'nilaiakhir', 'nilai_ref', 'kurs');

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $item = array();

            foreach ($keep as $field) {
                if (!array_key_exists($field, $row) || $row[$field] === null) {
                    continue;
                }

                $value = $row[$field];

                if (is_string($value)) {
                    $value = trim($value);
                }

                if ($value !== '' && in_array($field, $numeric, true)) {
                    $value = (float) $value;
                }

                $item[$field] = $value;
            }

            $items[] = $item;
        }

        return $items;
    }

    /**
     * Cek dokumen sudah ada di tabel transaksi (finalisasi ulang / edit).
     */
    private function financeLogExists($table, $docno)
    {
        $docno = trim((string) $docno);

        if ($docno === '' || trim((string) $table) === '') {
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
     * Hitung total debit / kredit dari snapshot detail.
     */
    private function financeLogTotals(array $items)
    {
        $totalDebit  = 0.0;
        $totalKredit = 0.0;

        foreach ($items as $item) {
            $dk    = strtoupper(trim((string) ($item['dk'] ?? '')));
            $nilai = (float) ($item['nilai'] ?? 0);

            if (in_array($dk, array('D', 'DEBIT', 'DR'), true)) {
                $totalDebit += $nilai;
            } elseif (in_array($dk, array('K', 'KREDIT', 'CREDIT', 'CR'), true)) {
                $totalKredit += $nilai;
            }
        }

        return array(
            'total_debit'  => $totalDebit,
            'total_kredit' => $totalKredit,
        );
    }

    /**
     * Susun payload finalisasi (header + item) dari tabel temporary
     * sebelum status diubah menjadi 'F'.
     *
     * @return array [payload, sudahAdaDiTabelTransaksi]
     */
    private function financeLogFinalData($tmpHeader, $tmpDetail, $trxHeader, $trxDetail, $docno, $mode = '')
    {
        $docno = trim((string) $docno);

        $data = $tmpHeader !== '' ? $this->financeLogHeader($tmpHeader, $docno) : array();

        if (empty($data) && $trxHeader !== '') {
            $data = $this->financeLogHeader($trxHeader, $docno);
        }

        $items = $tmpDetail !== '' ? $this->financeLogItems($tmpDetail, $docno) : array();

        if (empty($items) && $trxDetail !== '') {
            $items = $this->financeLogItems($trxDetail, $docno);
        }

        $data['docno']       = $docno;
        $data['status']      = 'F';
        $data['jumlah_item'] = count($items);
        $data                = array_merge($data, $this->financeLogTotals($items));

        if ($tmpDetail !== '' || $trxDetail !== '') {
            $data['items'] = $items;
        }

        if ($mode !== '') {
            $data['mode'] = $mode;
        }

        return array($data, $this->financeLogExists($trxHeader, $docno));
    }

    /**
     * Payload dokumen final setelah posting (dipakai import final).
     */
    private function financeLogFinalSnapshot($headerTable, $detailTable, $docno, $mode, array $extra = array())
    {
        $docno = trim((string) $docno);
        $data  = $this->financeLogHeader($headerTable, $docno);
        $items = $detailTable !== '' ? $this->financeLogItems($detailTable, $docno) : array();

        $data['docno']       = $docno;
        $data['status']      = 'F';
        $data['jumlah_item'] = count($items);
        $data                = array_merge($data, $this->financeLogTotals($items));

        if ($detailTable !== '') {
            $data['items'] = $items;
        }

        foreach ($extra as $key => $value) {
            $data[$key] = $value;
        }

        $data['mode'] = $mode;

        return $data;
    }








}
