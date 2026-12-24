<?php
/* Purchase.php  */

namespace App\Controllers\Purchase;

use App\Controllers\BaseController;

class Purchase extends BaseController
{

    public function pp()
    {

        $data['title']="Permintaan Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.1'; $versirelease='I.P.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */
        $logindate = trim($this->session->get('logindate'));
        $paramerror=" and userid='$nama' and modul='I.P.A.1'";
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
        $dtl = $this->m_purchase->q_pp_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('purchase/trans/clearEntryPP');
            $urlnext = base_url('purchase/trans/addPP');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.P.A.1';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);

        // Jumlah PP yang masih "Belum Approve" untuk badge di tab Daftar PP Belum Approve
        $data['pendingCount'] = (int) $this->m_purchase->count_pending_pp_apprv();

        return $this->template->render('purchase/pp/v_list_pp',$data);
    }

    function detailPP()
    {
        /* Penambahan Squence */
        $data['title']="Detail Permintaan Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('purchase/trans/pp'));
        }
        $kodemenu='I.P.A.1'; $versirelease='I.P.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.1'";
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
        $data['dtldata'] = $this->m_purchase->q_pp_master($param)->getRowArray();

        /* ===== AKSES HAPUS: a_delete + status F + inputby = login ===== */
        $aksesHapus = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), 'I.P.A.1')->getRowArray();
        $data['canDelete'] = !empty($aksesHapus)
            && trim((string) ($aksesHapus['a_delete'] ?? '')) === 't'
            && strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))) === 'F'
            && trim((string) ($data['dtldata']['inputby'] ?? '')) === $nama;

        /* ====== NAMA CABANG & LABEL STATUS (read only, untuk tampilan detail) ====== */
        $cabangId = isset($data['dtldata']['cabang']) ? trim((string) $data['dtldata']['cabang']) : '';

        $dtlbranchjob = $this->m_global->q_branchjob(" and idbranch=" . $this->db->escape($cabangId))->getRowArray();
        $data['nmbranch'] = isset($dtlbranchjob['nmbranch']) ? trim($dtlbranchjob['nmbranch']) : $cabangId;

        $statusCode = isset($data['dtldata']['status']) ? strtoupper(trim((string) $data['dtldata']['status'])) : '';

        $dtlstatus = $this->db->table('sc_mst.trxtype')
            ->select('uraian')
            ->where('kdtrx', $statusCode)
            ->where('jenistrx', 'I.P.A.1')
            ->get()
            ->getRowArray();

        $data['statusCode'] = $statusCode;
        $data['statusText'] = isset($dtlstatus['uraian']) ? trim($dtlstatus['uraian']) : $statusCode;

        /* ====== BARIS DETAIL (sc_trx.pp_dtl) - read only untuk grid view ====== */
        $data['dtldetail'] = $this->db->query(
            "SELECT idurut,
                    TRIM(COALESCE(idbarang, ''))    AS idbarang,
                    TRIM(COALESCE(nmbarang, ''))    AS nmbarang,
                    TRIM(COALESCE(batch, ''))       AS batch,
                    TRIM(COALESCE(capexno, ''))     AS capexno,
                    TRIM(COALESCE(unit, ''))        AS unit,
                    COALESCE(qty, 0)                AS qty,
                    COALESCE(description, '')       AS description,
                    TRIM(COALESCE(status, ''))      AS status
               FROM sc_trx.pp_dtl
              WHERE TRIM(docno) = TRIM(?)
              ORDER BY COALESCE(idurut_view, idurut), idurut",
            [$decoded_docno]
        )->getResultArray();

        return $this->template->render('purchase/pp/v_detail_pp',$data);
    }

    function list_pp(){
        $list = $this->m_purchase->get_t_front_pp_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.1';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint  = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView   = isset($datadtl['dtl_akses']['a_view'])   && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canInput  = isset($datadtl['dtl_akses']['a_input'])  && trim($datadtl['dtl_akses']['a_input']) === 't';
        $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status    = strtoupper(trim($lm->status_desc));
            $docno     = trim($lm->docno);
            $docnoHex  = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->pemohon) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER'
            ) {

                $updateBtn = '
                    <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updatePP') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This PP : ' . $docno . '\')">
                        <i class="fa fa-edit"></i> Update Permintaan Pembelian 
                    </a>';
            }

            if ($canUpdate && trim($lm->pemohon) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER'
            ) {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToCancel(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-undo"></i> Batalkan Permintaan Pembelian</a>';
            }

            if ($canView) {
                $detailBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailPP') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                        <i class="fa fa-eye"></i> Detail Permintaan Pembelian 
                    </a>';
            }

            if ($canPrint && (trim($status) == 'APPROVED' || trim($status) == 'CETAK/PRINT')) {
                $printBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_pp') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Preview PP : ' . $docno . '\')">
                        <i class="fa fa-print"></i> Preview Permintaan Pembelian 
                    </a>';
            }

            if (trim($status) == 'APPROVED') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Disapprove</a>';
            }

            // =========================
            // RULE STATUS
            // =========================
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
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->pemohon;
            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;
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
                case 'DITARIK PO':
                    $badgeClass = 'badge-cetak';
                    break;
                case 'VOID PP':
                    $badgeClass = 'badge-danger';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-success';
                    break;
                case 'CANCELED':
                    $badgeClass = 'badge-danger ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
                    break;
            }

            $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';

            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_pp_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_pp_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function list_pp_apprv(){
        $list = $this->m_purchase->get_t_front_pp_apprv_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.1';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint  = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView   = isset($datadtl['dtl_akses']['a_view'])   && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canInput  = isset($datadtl['dtl_akses']['a_input'])  && trim($datadtl['dtl_akses']['a_input']) === 't';
        $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status    = strtoupper(trim($lm->status_desc));
            $docno     = trim($lm->docno);
            $docnoHex  = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->pemohon) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER'
            ) {

                $updateBtn = '
                    <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updatePP') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Update This PP : ' . $docno . '\')">
                        <i class="fa fa-edit"></i> Update Permintaan Pembelian 
                    </a>';
            }

            if ($canView) {
                $detailBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailPP') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                        <i class="fa fa-eye"></i> Detail Permintaan Pembelian 
                    </a>';
            }

            if ($canPrint) {
                $printBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_pp') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Print PP : ' . $docno . '\')">
                        <i class="fa fa-print"></i> Print Permintaan Pembelian 
                    </a>';
            }

            if (trim($status) !== 'APPROVED' && trim($status) !== 'REVISION/EDITING') {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
                        <i class="fa fa-check-circle"></i> Approve</a>';
            }

            if (trim($status) == 'APPROVED') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Disapprove</a>';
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
                // if ($canUpdate) $menuContent .= $updateBtn;
                // if ($canPrint)  $menuContent .= $printBtn;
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

            $chkCell = '<div class=text-center><input type=checkbox disabled></div>';
            if ($canApprove && trim($status) === 'FINAL USER') {
                $chkCell = '<div class=text-center><input type=checkbox class=row-approve value=' . trim($docno) . ' data-status=' . trim($lm->status) . '></div>';
            }

            $eyeCell = '';
            if ($canView) {
                $dq      = chr(34);
                $eyeHref = base_url('purchase/trans/detailPP') . '/?id=' . $docnoHex . '&docno=' . $docnoHex;
                $eyeCell = '<div class=' . $dq . 'text-center' . $dq . '>'
                    . '<a class=' . $dq . 'btn-detail-eye' . $dq
                    . ' href=' . $dq . $eyeHref . $dq
                    . ' title=' . $dq . 'Detail' . $dq . '>'
                    . '<i class=' . $dq . 'fa fa-eye' . $dq . '></i></a></div>';
            }

            $row[] = $chkCell;
            $row[] = $no;
            $row[] = $eyeCell;

            $row[] = $lm->docno;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->pemohon;
            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;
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
                case 'DITARIK PO':
                    $badgeClass = 'badge-cetak';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-success';
                    break;
                case 'CANCELED':
                    $badgeClass = 'badge-danger ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
                    break;
            }

            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';

            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_pp_apprv_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_pp_apprv_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    public function updateStatusPP()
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

        // ===============================
        // GUARD APPROVAL PP (menu I.P.A.1)
        // - hanya role dengan a_approve1='t' (MANAGER dept) yang boleh approve/reject
        // - PP harus milik departemen approver (inputby = NIK pembuat)
        // ===============================
        if (in_array(strtoupper(trim($status)), array('A', 'F'), true)) {
            $roleApprover = trim((string) $this->session->get('roleid'));
            $akses        = $this->m_role->detail_user_akses($roleApprover, 'I.P.A.1')->getRowArray();
            $bolehApprove = isset($akses['a_approve1']) && trim($akses['a_approve1']) === 't';

            $ppRow        = $db->table('sc_trx.pp')
                ->select('inputby')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            // Jaga-jaga bila M_Purchase yang ter-deploy masih versi lama:
            // jangan sampai approval gagal 500 hanya karena method tidak ada.
            if (! method_exists($this->m_purchase, 'dept_pembuat_pp')
                || ! method_exists($this->m_purchase, 'dept_approver_pp')) {
                log_message(
                    'critical',
                    'UPDATE STATUS PP: M_Purchase versi lama (dept_pembuat_pp/dept_approver_pp tidak tersedia). '
                    . 'Sinkronkan app/Models/Purchase/M_Purchase.php dengan versi terbaru.'
                );

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Aplikasi belum sinkron dengan versi terbaru (model approval PP lama). Hubungi admin.'
                ]);
            }

            $deptPemohon  = $this->m_purchase->dept_pembuat_pp($ppRow['inputby'] ?? '');
            $deptApprover = $this->m_purchase->dept_approver_pp($roleApprover);

            if (! $bolehApprove || $deptApprover === null || $deptPemohon === null
                || $deptApprover !== $deptPemohon) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak berhak mengubah status PP ini.'
                ]);
            }
        }

        $builder = $db->table('sc_trx.pp');
        $builder->where('docno', $docno);
        $info = array('status' => $status);
        $update = $builder->update($info);

        $action = '';
        switch ($status) {
            case 'A': $action = 'A'; break;  // APPROVED → 1 huruf
            case 'F': $action = 'R'; break;  // REJECT → 1 huruf (R)
            case 'C': $action = 'C'; break;  // CANCEL → 1 huruf
            default:
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Status tidak valid'
                ]);
        }

        if ($update) {
            // ===============================
            // LOG MENGGUNAKAN FUNGSI HELPER
            // ===============================
            $this->purchaseLogWrite($docno, $action, 'I.P.A.1', $this->purchaseLogSnapshot('I.P.A.1', $docno, array(
                'event'       => 'STATUS',
                'status_baru' => $status,
            )));

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }

    /**
     * Approve banyak PP sekaligus (bulk) dari daftar PP Belum Approve.
     * Optimistic lock: hanya dokumen yang statusnya MASIH sama dengan yang
     * dilihat approver yang di-update. Bila kalah cepat dengan user lain,
     * dokumen tsb dilaporkan gagal beserta siapa yang sudah memproses.
     */
    public function approveMultiPP()
    {
        $docnos   = $this->request->getPost('docnos');
        $statuses = $this->request->getPost('statuses');

        if (! is_array($docnos) || empty($docnos)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada dokumen yang dipilih']);
        }

        $role = trim((string) $this->session->get('roleid'));
        $nama = trim((string) $this->session->get('nama'));

        $akses = $this->m_role->detail_user_akses($role, 'I.P.A.1')->getRowArray();
        if (! isset($akses['a_approve1']) || trim($akses['a_approve1']) !== 't') {
            return $this->response->setJSON(['success' => false, 'message' => 'Anda tidak berhak melakukan approval PP.']);
        }

        $modelOk      = method_exists($this->m_purchase, 'dept_pembuat_pp') && method_exists($this->m_purchase, 'dept_approver_pp');
        $deptApprover = $modelOk ? $this->m_purchase->dept_approver_pp($role) : null;

        $db       = \Config\Database::connect();
        $approved = array();
        $failed   = array();

        foreach ($docnos as $i => $docnoRaw) {
            $docno = trim((string) $docnoRaw);
            if ($docno === '') {
                continue;
            }

            $expect = isset($statuses[$i]) ? trim((string) $statuses[$i]) : 'F';
            if ($expect === '') {
                $expect = 'F';
            }

            $row = $db->table('sc_trx.pp')->select('docno, status, inputby')->where('docno', $docno)->get()->getRowArray();

            if (! $row) {
                $failed[] = array('docno' => $docno, 'message' => 'Dokumen PP ' . $docno . ' tidak ditemukan.');
                continue;
            }

            if ($modelOk) {
                $deptPemohon = $this->m_purchase->dept_pembuat_pp($row['inputby'] ?? '' );
                if ($deptApprover === null || $deptPemohon === null || $deptApprover !== $deptPemohon) {
                    $failed[] = array('docno' => $docno, 'message' => 'PP ' . $docno . ' bukan milik departemen Anda.');
                    continue;
                }
            }

            $db->transBegin();

            $db->table('sc_trx.pp')
                ->where('docno', $docno)
                ->where('status', $expect)
                ->update(array('status' => 'A', 'updateby' => $nama, 'updatedate' => date('Y-m-d H:i:s')));

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                $failed[] = array('docno' => $docno, 'message' => $this->approvalRaceMessage('sc_trx.pp', 'I.P.A.1', 'PP', $docno));
                continue;
            }

            $this->purchaseLogWrite($docno, 'A', 'I.P.A.1', $this->purchaseLogSnapshot('I.P.A.1', $docno, array(
                'event'       => 'APPROVE_MULTI',
                'status_lama' => $expect,
                'status_baru' => 'A',
            )));
            $db->transCommit();
            $approved[] = $docno;
        }

        return $this->response->setJSON(array(
            'success'        => true,
            'approved'       => $approved,
            'failed'         => $failed,
            'count_approved' => count($approved),
            'count_failed'   => count($failed),
        ));
    }

    /**
     * Susun pesan bila dokumen sudah diproses user lain (kalah cepat).
     */
    private function approvalRaceMessage($table, $jenistrx, $label, $docno)
    {
        $db  = \Config\Database::connect();
        $row = $db->table($table)->select('status, updateby, updatedate')->where('docno', $docno)->get()->getRowArray();

        if (! $row) {
            return $label . ' ' . $docno . ' sudah tidak ada di database.';
        }

        $status = trim((string) ($row['status'] ?? '' ));
        $who    = trim((string) ($row['updateby'] ?? '' ));
        $when   = trim((string) ($row['updatedate'] ?? '' ));

        $uraian = $status;
        $trx    = $db->table('sc_mst.trxtype')->select('uraian')->where('kdtrx', $status)->where('jenistrx', $jenistrx)->get()->getRowArray();
        if ($trx && trim((string) $trx['uraian']) !== '') {
            $uraian = trim((string) $trx['uraian']);
        }

        $namaUser = '';
        if ($who !== '') {
            $u = $db->table('sc_mst.user')
                ->select('nik, username, nmlengkap, nickname')
                ->groupStart()->where('nik', $who)->orWhere('username', $who)->groupEnd()
                ->get()->getRowArray();
            if ($u) {
                $namaUser = trim((string) ($u['nickname'] ?? '' ));
                if ($namaUser === '') {
                    $namaUser = trim((string) ($u['nmlengkap'] ?? '' ));
                }
                if ($namaUser === '') {
                    $namaUser = trim((string) ($u['username'] ?? '' ));
                }
            }
            if ($namaUser === '') {
                $namaUser = $who;
            }
        }

        $msg = $label . ' ' . $docno . ' sudah diproses';
        if (strtoupper($uraian) === 'APPROVED') {
            $msg = $label . ' ' . $docno . ' sudah di-approve';
        }
        if ($namaUser !== '') {
            $msg .= ' oleh ' . $namaUser;
        }
        if ($when !== '') {
            $msg .= ' pada ' . date('d/m/Y H:i', strtotime($when));
        }

        return $msg . ' (status sekarang: ' . $uraian . ').';
    }

    function clearEntryPP()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_purchase->q_pp_master_temp($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('purchase/trans/pp'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('purchase/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logDraft = trim((string) ($dtl->getRowArray()['docno'] ?? ''));
        $builder = $this->db->table('sc_tmp.pp');
        $builder_dtl = $this->db->table('sc_tmp.pp_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $logPayload = $this->purchaseLogSnapshot('I.P.A.1', $logDraft, array(
                'event'       => 'CLEAR_DRAFT',
                'status_lama' => $status,
                'status_baru' => 'DELETED',
            ));
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            $this->purchaseLogWrite($logDraft, 'D', 'I.P.A.1', $logPayload);
            return redirect()->to(base_url('purchase/trans/pp'));
        } else if ($status==='E') {
            $logPayload = $this->purchaseLogSnapshot('I.P.A.1', $logDraft, array(
                'event'       => 'CLEAR_EDIT',
                'status_lama' => $status,
                'status_baru' => 'C',
            ));
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $this->purchaseLogWrite($logDraft, 'C', 'I.P.A.1', $logPayload);
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('purchase/trans/pp'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('purchase/trans/pp'));
        }

    }

    function addPP()
    {
        /* Penambahan Squence */
        $data['title']="Input Permintaan Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.1'; $versirelease='I.P.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.P.A.1'";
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
        $data['mst'] = $this->m_purchase->q_pp_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/pp'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_purchase->q_pp_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/pp/v_add_pp',$data);
    }

    function showing_cc($id){
        $data = $this->m_manufacture->q_t_CC(" and idchemicalcomposition='$id'")->getRow();
        echo json_encode($data);
    }


    public function getBranchInfo()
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
        $prefix = trim($konfigurasiUmum[0]['pp']) ?? '';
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

    public function getNextSuffixPP()
    {
        $prefix      = ($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $prefix = trim($prefix);

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.pp')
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
     * Normalisasi docno: uppercase + trim (prefix boleh 1-3 karakter).
     * Contoh: ' jm/2612/PA0001 ' menjadi 'JM/2612/PA0001'
     */
    private function normalizeDocno($docno)
    {
        return strtoupper(trim((string) $docno));
    }

    public function initPPHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = $this->normalizeDocno($this->request->getPost('docno'));
        $docdate    = $this->request->getPost('docdate');
        $cabang     = $this->request->getPost('cabang');
        $pemohon    = strtoupper($this->request->getPost('pemohon'));
        $estpakai   = $this->request->getPost('estpakai');
        $keterangan = strtoupper($this->request->getPost('keterangan'));

        if (!$docno || !$docdate || !$cabang) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Header belum lengkap'
            ]);
        }

        $builder = $this->db->table('sc_tmp.pp');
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
            'estpakai'   => $estpakai,
            'status'     => 'E',
            'keterangan' => $keterangan,
            'inputby'    => $nama,
            'inputdate'  => date('Y-m-d H:i:s')
        ]);

        /* LOG INPUT HEADER */
        $this->purchaseLogWrite($docno, 'I', 'I.P.A.1', $this->purchaseLogSnapshot('I.P.A.1', $docno, array(
            'event' => 'INPUT_HEADER',
        )));
        return $this->response->setJSON([
            'success' => true,
            'reload'  => true   // ⬅ PENTING
        ]);
    }





    public function savePPDetail()
    {
        $nama       = trim($this->session->get('nama'));
        $logindate  = trim($this->session->get('logindate'));

        // ==========================================
        // VALIDASI INPUT AWAL CABANG / JOB
        // ==========================================
        $cabang = trim((string) $this->request->getPost('cabang'));

        // Cabang wajib dipilih, termasuk untuk user PT JATIM TAMAN STEEL
        if ($cabang === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cabang / Job wajib dipilih.'
            ]);
        }

        if (!$this->ppIsAllowedInitialBranch($cabang)) {
            $sessionBranchLabel = trim((string) $this->session->get('nmbranchjob'));

            if ($sessionBranchLabel === '') {
                $sessionBranchLabel = trim((string) $this->session->get('idbranchjob'));
            }

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cabang / Job harus sesuai dengan cabang user login ('
                    . $sessionBranchLabel . ').'
            ]);
        }

        $docno = $this->normalizeDocno($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut'); // 🔹 untuk update

        /* String To Time */
        $cek_logindate = date('Ym', strtotime($this->session->get('logindate')));
        $cek_docdate   = date('Ym', strtotime($this->request->getPost('docdate')));

        // ==========================================
        // PERIODE HARUS SAMA
        // ==========================================
        if ($cek_logindate != $cek_docdate) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Periode tanggal dokumen harus sama dengan periode login. Periode aktif: '
                    . date('m-Y', strtotime($this->session->get('logindate')))
            ]);
        }

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.pp');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        // =========================
        // INSERT HEADER JIKA BELUM ADA
        // =========================
        if ($exists == 0) {

            $builderHeader->insert([
                'docno'      => $docno,
                'docdate'    => date('Y-m-d', strtotime($this->request->getPost('docdate'))),
                'cabang'     => $cabang,
                'pemohon'    => strtoupper($this->request->getPost('pemohon')),
                'estpakai'   => $this->request->getPost('estpakai'),
                'status'     => 'E',
                'keterangan' => strtoupper($this->request->getPost('keterangan')),
                'inputby'    => $nama,
                'inputdate'  => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================
        $idbarang    = $this->request->getPost('idbarang');
        $nmbarang    = strtoupper($this->request->getPost('nmbarang'));
        $capexno     = strtoupper($this->request->getPost('capexno'));
        $unit        = strtoupper($this->request->getPost('unit'));
        $qty         = $this->request->getPost('qty');
        $batch       = strtoupper(trim($this->request->getPost('batch') ?? '')); // 🔹 NEW
        $description = strtoupper($this->request->getPost('description'));

        $builderDetail = $db->table('sc_tmp.pp_dtl');

        // =========================
        // CEK DUPLIKASI
        // =========================
        $builderDuplicate = $builderDetail
            ->where('docno', $docno)
            ->where('idbarang', $idbarang)
            ->where('nmbarang', $nmbarang)
            ->where('capexno', $capexno)
            ->where('unit', $unit)
            ->where('batch', $batch)        // 🔹 NEW
            ->where('qty', $qty)
            ->where('description', $description);

        // jika mode update → jangan bandingkan dengan dirinya sendiri
        if ($idurut) {
            $builderDuplicate->where('idurut !=', $idurut);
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
            $builderDetail->where('idurut', $idurut)->update([
                'idbarang'    => $idbarang,
                'nmbarang'    => $nmbarang,
                'capexno'     => $capexno,
                'unit'        => $unit,
                'batch'       => $batch,        // 🔹 NEW
                'qty'         => $qty,
                'qtypo'       => 0,
                'description' => $description,
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s')
            ]);

        } else {

            $inputdate = date('Y-m-d H:i:s');
            $rawUnique = $nmbarang
                . '|' . $docno
                . '|' . $nama
                . '|' . $inputdate;

            $uniqueid = hash('sha256', $rawUnique);

            // urutan manual (idurut_view) awal = baris terakhir (append di bawah)
            $maxViewRow = $db->query(
                "SELECT COALESCE(MAX(COALESCE(idurut_view, idurut)), 0) AS max_view
                   FROM sc_tmp.pp_dtl
                  WHERE TRIM(inputby) = ?",
                [$nama]
            )->getRowArray();

            $idurutView = ((int) ($maxViewRow['max_view'] ?? 0)) + 1;

            // 🔹 INSERT
            $builderDetail->insert([
                'docno'       => $docno,
                'idbarang'    => $idbarang,
                'nmbarang'    => $nmbarang,
                'capexno'     => $capexno,
                'unit'        => $unit,
                'batch'       => $batch,        // 🔹 NEW
                'qty'         => $qty,
                'qtypo'       => 0,
                'description' => $description,
                'status'      => 'F',
                'inputby'     => $nama,
                'inputdate'   => date('Y-m-d H:i:s'),
                'uniqueid'    => $uniqueid,
                'idurut_view' => $idurutView
            ]);
        }

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload
        ]);
    }




    function updatePP()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_purchase->q_pp_master($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/pp'));
        }

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $logPayload = $this->purchaseLogSnapshot('I.P.A.1', $docno, array(
                'event'       => 'OPEN_EDIT',
                'status_lama' => $status,
                'status_baru' => 'E',
            ));
            $builder = $this->db->table('sc_trx.pp');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);
            $this->purchaseLogWrite($docno, 'E', 'I.P.A.1', $logPayload);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('purchase/trans/addPP'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('purchase/trans/pp'));
        }
    }

    function showing_pptrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_purchase->q_pp_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_pptemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_purchase->q_pp_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_pp_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_purchase->q_pp_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_pp_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.pp_dtl')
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

    public function delete_pp_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.pp_dtl');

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

        /* Snapshot baris yang akan dihapus (log DELETE_DETAIL) */
        $logRows    = $this->purchaseLogRowsByIds('sc_tmp.pp_dtl', 'idurut', $ids);
        $logDocno   = trim((string) ($logRows[0]['docno'] ?? ''));
        $logPayload = $this->purchaseLogSnapshot('I.P.A.1', $logDocno, array(
            'event'       => 'DELETE_DETAIL',
            'table'       => 'sc_tmp.pp_dtl',
            'deleted_ids' => array_values($ids),
            'jumlah'      => count($logRows),
            'items'       => $logRows,
        ));

        $db->transBegin();

        try {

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

            $db->transCommit();

            $this->purchaseLogWrite($logDocno, 'D', 'I.P.A.1', $logPayload);

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data PP Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }


    function list_tmp_pp_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_pp_dtl_temp_view($docno);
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
            $row[] = $lm->batch;
            $row[] = $lm->capexno;
            /*status pp detail tidak usah dimunculkan dulu */
//            $row[] = trim($lm->status) == 'VP' ?
//            '<div class="text-center"><span style="font-size:12px" class="badge badge-danger w-100">' . 'Void PP' . '</span></div>' :
//            '<div class="text-center"><span style="font-size:12px" class="badge badge-primary w-100">' . 'Final User' . '</span></div>'  ;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'
                . number_format((float) $lm->qty, 2, '.', ',')
                . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_pp_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_pp_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Baris detail draft PP untuk grid inline (JSON, tanpa enkripsi DataTables).
     * Hanya membaca sc_tmp.pp_dtl milik user login.
     */
    public function list_tmp_pp_dtl_grid()
    {
        $rows  = $this->m_purchase->q_pp_dtl_temp_grid();
        $items = array();

        foreach ($rows as $row) {
            $items[] = array(
                'idurut'      => (int) $row['idurut'],
                'docno'       => trim((string) ($row['docno'] ?? '')),
                'idbarang'    => trim((string) ($row['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($row['nmbarang'] ?? '')),
                'batch'       => trim((string) ($row['batch'] ?? '')),
                'capexno'     => trim((string) ($row['capexno'] ?? '')),
                'unit'        => trim((string) ($row['unit'] ?? '')),
                'qty'         => (float) ($row['qty'] ?? 0),
                'description' => trim((string) ($row['description'] ?? '')),
            );
        }

        return $this->response->setJSON(array('items' => $items));
    }

    /* ==========================================================
     * PINDAH URUTAN DETAIL DRAFT PP (tombol ▲ / ▼)
     * Memakai kolom idurut_view pada sc_tmp.pp_dtl (pola Sales Order),
     * tanpa mengubah struktur database.
     * ========================================================== */
    public function movePPDetailOrder()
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

        $rowDetail = $this->db->table('sc_tmp.pp_dtl')
            ->select('idurut, docno')
            ->where('idurut', $idurut)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if (! $rowDetail) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data detail tidak ditemukan'
            ]);
        }

        $docno = trim((string) $rowDetail['docno']);

        $rowHeader = $this->db->table('sc_tmp.pp')
            ->select('status')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if ($rowHeader && in_array(strtoupper(trim((string) $rowHeader['status'])), ['F', 'P'], true)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Dokumen sudah final, urutan tidak dapat diubah'
            ]);
        }

        $this->db->transBegin();

        try {
            $orderRow = $this->m_purchase->get_pp_dtl_temp_order($nama);

            $ids = [];
            foreach ($orderRow as $item) {
                $ids[] = (int) $item['idurut'];
            }

            $index = array_search($idurut, $ids, true);

            if ($index === false) {
                $this->db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            $target = ($direction === 'up') ? $index - 1 : $index + 1;

            if ($target < 0 || $target >= count($ids)) {
                $this->db->transRollback();

                return $this->response->setJSON([
                    'status'  => true,
                    'changed' => false,
                    'message' => 'Urutan sudah berada di batas'
                ]);
            }

            // Tukar posisi baris terpilih dengan baris tetangganya
            $swap         = $ids[$index];
            $ids[$index]  = $ids[$target];
            $ids[$target] = $swap;

            // Tulis ulang idurut_view 1..N agar urutan konsisten
            $seq = 1;
            foreach ($ids as $id) {
                $this->db->table('sc_tmp.pp_dtl')
                    ->where('idurut', $id)
                    ->where('inputby', $nama)
                    ->update(['idurut_view' => $seq]);

                $seq++;
            }

            $this->db->transCommit();

            return $this->response->setJSON([
                'status'  => true,
                'changed' => true,
                'message' => 'Urutan detail berhasil diubah'
            ]);

        } catch (\Throwable $e) {

            $this->db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    function list_trx_pp_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_pp_dtl_view($docno);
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
            $row[] = $lm->batch;
            $row[] = $lm->capexno;

            $row[] = $lm->qty;
            $row[] = $lm->unit;

            $row[] = $lm->description;
            $row[] = trim($lm->status) == 'VP' ?
                '<div class="text-center"><span style="font-size:12px" class="badge badge-danger w-100">' . 'Void PP' . '</span></div>' :
                '<div class="text-center"><span style="font-size:12px" class="badge badge-primary w-100">' . 'Final User' . '</span></div>'  ;
            $data[] = $row;

        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_pp_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_pp_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    public function finalEntryPP()
    {
        // ==========================================
        // SESSION
        // ==========================================

        $nama = trim(
            (string) $this->session->get('nama')
        );

        $logindate = trim(
            (string) $this->session->get('logindate')
        );


        // ==========================================
        // AMBIL DOCDATE
        // ==========================================

        $docdate = trim(
            (string) $this->request->getPost('docdate')
        );


        // ==========================================
        // VALIDASI TANGGAL
        // ==========================================

        if ($logindate === '' || $docdate === '') {

            return redirect()
                ->back()
                ->with(
                    'error',
                    'Tanggal login dan tanggal dokumen wajib diisi.'
                );
        }


        // ==========================================
        // STRING TO TIME
        // ==========================================

        $cek_logindate = date(
            'Ym',
            strtotime($logindate)
        );

        $cek_docdate = date(
            'Ym',
            strtotime($docdate)
        );


        // ==========================================
        // PERIODE HARUS SAMA
        // ==========================================

        if ($cek_logindate != $cek_docdate) {

            return redirect()
                ->back()
                ->with(
                    'error',
                    'Periode tanggal dokumen harus sama dengan periode login. Periode aktif: '
                    . date(
                        'm-Y',
                        strtotime($logindate)
                    )
                );
        }


        // ==========================================
        // PARAMETER QUERY
        // ==========================================

        $param = " AND COALESCE(inputby,'')='$nama'";

        $paramdtl = "
        AND COALESCE(inputby, '') = '$nama'
        AND (
            COALESCE(unit, '') = ''
            OR qty = '0.00'
            OR qty = '0'
            OR COALESCE(nmbarang, '') = ''
            OR COALESCE(description, '') = ''
        )
    ";

        $paramdtl2 = "
        AND COALESCE(inputby, '') = '$nama'
    ";


        // ==========================================
        // AMBIL HEADER
        // ==========================================

        $header = $this->m_purchase->q_pp_master_temp(
            $param
        );

        $headerRow = $header->getRowArray();

        $status = trim(
            (string) ($headerRow['status'] ?? '')
        );


        // ==========================================
        // VALIDASI INPUT AWAL CABANG / JOB
        // ==========================================
        $headerCabang = trim(
            (string) ($headerRow['cabang'] ?? '')
        );

        // Dokumen yang sudah ada header tetap wajib memiliki cabang
        if ($headerRow && $headerCabang === '') {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Cabang / Job pada dokumen belum diisi. '
                    . 'Silakan hapus draft PP lalu input ulang.'
                );
        }

        if (
            $headerCabang !== ''
            && !$this->ppIsAllowedInitialBranch($headerCabang)
        ) {
            $sessionBranchLabel = trim((string) $this->session->get('nmbranchjob'));

            if ($sessionBranchLabel === '') {
                $sessionBranchLabel = trim((string) $this->session->get('idbranchjob'));
            }

            return redirect()
                ->back()
                ->with(
                    'error',
                    'Cabang / Job pada dokumen tidak sesuai dengan cabang user login ('
                    . $sessionBranchLabel . ').'
                );
        }


        // ==========================================
        // CEK DETAIL
        // ==========================================

        $cek = $this->m_purchase->q_pp_dtl_temp(
            $paramdtl
        );

        $cek2 = $this->m_purchase->q_pp_dtl_temp(
            $paramdtl2
        );


        // ==========================================
        // BUILDER
        // ==========================================

        $builder = $this->db->table(
            'sc_tmp.pp'
        );


        // ==========================================
        // INSERT TRX ERROR
        // ==========================================

        $builder_trxerror = $this->db->table(
            'sc_mst.trxerror'
        );


        // HAPUS ERROR LAMA

        $builder_trxerror
            ->where('userid', $nama)
            ->where('modul', 'I.P.A.1')
            ->delete();


        // ==========================================
        // VALIDASI DETAIL
        // ==========================================

        if (
            ($status === 'E' && $cek->getNumRows() > 0)
            || ($cek2->getNumRows() <= 0)
        ) {

            $infotrxerror = [

                'userid' => $nama,

                'errorcode' => 3,

                'nomorakhir1' => $cek->getNumRows(),

                'nomorakhir2' => $cek2->getNumRows(),

                'modul' => 'I.P.A.1'

            ];


            $builder_trxerror->insert(
                $infotrxerror
            );


            return redirect()->to(
                base_url('/purchase/trans/addPP')
            );
        }


        // ==========================================
        // AMBIL DATA POST
        // ==========================================

        $pemohon = strtoupper(
            trim(
                (string) $this->request->getPost('pemohon')
            )
        );

        $keterangan = strtoupper(
            trim(
                (string) $this->request->getPost('keterangan')
            )
        );

        $estpakai = trim(
            (string) $this->request->getPost('estpakai')
        );


        // ==========================================
        // CONVERT ESTPAKAI
        // ==========================================

        $estpakaiph = null;

        if (!empty($estpakai)) {

            $estpakaiph = date(
                'Y-m-d',
                strtotime($estpakai)
            );
        }


        // ==========================================
        // CONVERT DOCDATE
        // ==========================================

        $docdateph = date(
            'Y-m-d',
            strtotime($docdate)
        );


        // ==========================================
        // UPDATE HEADER
        // ==========================================

        $updateHeader = [

            'docdate' => $docdateph,

            'pemohon' => $pemohon,

            'keterangan' => $keterangan,

            'estpakai' => $estpakaiph

        ];


        $builder
            ->where('inputby', $nama)
            ->update($updateHeader);


        // ==========================================
        // UPDATE STATUS FINAL
        // ==========================================

        $info = [

            'status' => 'F'

        ];


        $builder
            ->where('inputby', $nama);

        /* LOG FINALISASI PP — snapshot diambil dari draft (sebelum trigger
           memindahkan data ke sc_trx.pp) */
        $logDocno = trim((string) ($headerRow['docno'] ?? ''));

        if ($logDocno === '') {
            $logDocno = $this->purchaseLogDraftDocno('I.P.A.1', $nama);
        }

        $logAction  = ($logDocno !== '' && $this->purchaseLogExists('sc_trx.pp', $logDocno)) ? 'U' : 'I';
        $logPayload = $this->purchaseLogSnapshot('I.P.A.1', $logDocno, array(
            'event'       => 'FINALIZE',
            'status_lama' => $status,
            'status_baru' => 'F',
        ));


        if ($builder->update($info)) {

            $this->purchaseLogWrite($logDocno, $logAction, 'I.P.A.1', $logPayload);

            return redirect()->to(
                base_url('/purchase/trans/pp')
            );
        }


        // ==========================================
        // JIKA UPDATE GAGAL
        // ==========================================

        $infotrxerror = [

            'userid' => $nama,

            'errorcode' => 3,

            'nomorakhir1' => $cek->getNumRows(),

            'nomorakhir2' => $cek2->getNumRows(),

            'modul' => 'I.P.A.1'

        ];


        $builder_trxerror->insert(
            $infotrxerror
        );


        return redirect()->to(
            base_url('/purchase/trans/addPP')
        );
    }


    function show_pp(){
        $module = 'I.P';
        $menu = 'I.P.A.1';
        $table = 'sc_trx.pp';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.pp');
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/pp'));
        }
//       $builder = $builder
//            ->where('docno', $docno)
//            ->update([
//                'status'=> 'P',
//                'printby' => $nama,
//                'printdate' => date('Y-m-d H:i:s')
//            ]);


        $enc_docno = $this->fiky_encryption->sealed($docno);

        //$enc_docdate= $this->fiky_encryption->sealed($docdate);
        // $enc_idlocation = $this->fiky_encryption->sealed($idlocation);
        // $enc_idgroup = $this->fiky_encryption->sealed($idgroup);
        // $enc_formheader = $this->fiky_encryption->sealed($formheader);

        $title = " Report Permintaan Pembelian";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("purchase/trans/api_pp/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_pp.mrt") ;

        /* LOG PRINT PP */
        $this->purchaseLogWrite($docno, 'P', 'I.P.A.1', $this->purchaseLogSnapshot('I.P.A.1', $docno, array(
            'event' => 'PRINT',
        )));
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_pp(){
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
        $datamst = $this->m_purchase->q_pp_master($param);
        $datadtl = $this->m_purchase->q_pp_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {
            $detail->namauser = $nama;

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










    // ============================== VOID PP ==========================================
    public function voidpp()
    {
        $data['title']="Void PP";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.2'; $versirelease='I.P.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.2'";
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
        $dtl = $this->m_purchase->q_voidpp_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('purchase/trans/clearEntryVoidPP');
            $urlnext = base_url('purchase/trans/addVoidPP');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.P.A.2';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/voidpp/v_list_voidpp',$data);
    }

    function detailVoidPP()
    {
        /* Penambahan Squence */
        $data['title']="Detail Void PP";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('purchase/trans/voidpp'));
        }
        $kodemenu='I.P.A.2'; $versirelease='I.P.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.2'";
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
        $data['dtldata'] = $this->m_purchase->q_voidpp_master($param)->getRowArray();

        /* ===== AKSES HAPUS: a_delete + status F + inputby = login ===== */
        $aksesHapus = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), 'I.P.A.2')->getRowArray();
        $data['canDelete'] = !empty($aksesHapus)
            && trim((string) ($aksesHapus['a_delete'] ?? '')) === 't'
            && strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))) === 'F'
            && trim((string) ($data['dtldata']['inputby'] ?? '')) === $nama;

        /* ====== NAMA CABANG & LABEL STATUS (read only, untuk tampilan detail) ====== */
        $cabangId = isset($data['dtldata']['cabang']) ? trim((string) $data['dtldata']['cabang']) : '';

        $dtlbranchjob = $this->m_global->q_branchjob(" and idbranch=" . $this->db->escape($cabangId))->getRowArray();
        $data['nmbranch'] = isset($dtlbranchjob['nmbranch']) ? trim($dtlbranchjob['nmbranch']) : $cabangId;

        $statusCode = isset($data['dtldata']['status']) ? strtoupper(trim((string) $data['dtldata']['status'])) : '';

        $dtlstatus = $this->db->table('sc_mst.trxtype')
            ->select('uraian')
            ->where('kdtrx', $statusCode)
            ->where('jenistrx', 'I.P.A.2')
            ->get()
            ->getRowArray();

        $data['statusCode'] = $statusCode;
        $data['statusText'] = isset($dtlstatus['uraian']) ? trim($dtlstatus['uraian']) : $statusCode;

        /* ====== BARIS DETAIL (sc_trx.voidpp_dtl) - read only untuk grid view ====== */
        $data['dtldetail'] = $this->db->query(
            "SELECT idurut,
                    TRIM(COALESCE(docnopp, ''))   AS docnopp,
                    TRIM(COALESCE(idbarang, ''))  AS idbarang,
                    TRIM(COALESCE(nmbarang, ''))  AS nmbarang,
                    TRIM(COALESCE(capexno, ''))   AS capexno,
                    TRIM(COALESCE(unit, ''))      AS unit,
                    COALESCE(qty, 0)              AS qty,
                    COALESCE(description, '')     AS description,
                    TRIM(COALESCE(status, ''))    AS status
               FROM sc_trx.voidpp_dtl
              WHERE TRIM(docno) = TRIM(?)
              ORDER BY idurut",
            [$decoded_docno]
        )->getResultArray();

        return $this->template->render('purchase/voidpp/v_detail_voidpp',$data);
    }

    function list_voidpp(){
        $list = $this->m_purchase->get_t_front_voidpp_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.2';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView = isset($datadtl['dtl_akses']['a_view']) && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canInput = isset($datadtl['dtl_akses']['a_input']) && trim($datadtl['dtl_akses']['a_input']) === 't';
        $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status = strtoupper(trim($lm->status_desc));
            $docno  = trim($lm->docno);
            $docnoHex = bin2hex($docno);


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->pemohon) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER') {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updateVoidPP') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This VoidPP : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Void Permintaan Pembelian 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailVoidPP') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail Void Permintaan Pembelian 
                </a>';
            }

            if($canPrint && (trim($status) == 'FINAL USER' || trim($status) == 'CETAK/PRINT')){
                $printBtn = '
                    <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_voidpp') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Preview PP : ' . $docno . '\')">
                        <i class="fa fa-print"></i> Preview Permintaan Pembelian 
                    </a>';
            }


            if ($canUpdate && trim($lm->pemohon) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER'
            ) {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToCancel(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-undo"></i> Batalkan Void PP</a>';
            }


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
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->pemohon;
            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;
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
                case 'CANCELED':
                    $badgeClass = 'badge-danger ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
                    break;
            }

            $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_voidpp_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_voidpp_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntryVoidPP()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_purchase->q_voidpp_master_temp($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('purchase/trans/voidpp'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('purchase/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logDraft = trim((string) ($dtl->getRowArray()['docno'] ?? ''));
        $builder = $this->db->table('sc_tmp.voidpp');
        $builder_dtl = $this->db->table('sc_tmp.voidpp_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $logPayload = $this->purchaseLogSnapshot('I.P.A.2', $logDraft, array(
                'event'       => 'CLEAR_DRAFT',
                'status_lama' => $status,
                'status_baru' => 'DELETED',
            ));
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            $this->purchaseLogWrite($logDraft, 'D', 'I.P.A.2', $logPayload);
            return redirect()->to(base_url('purchase/trans/voidpp'));
        } else if ($status==='E') {
            $logPayload = $this->purchaseLogSnapshot('I.P.A.2', $logDraft, array(
                'event'       => 'CLEAR_EDIT',
                'status_lama' => $status,
                'status_baru' => 'C',
            ));
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $this->purchaseLogWrite($logDraft, 'C', 'I.P.A.2', $logPayload);
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('purchase/trans/voidpp'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('purchase/trans/voidpp'));
        }

    }

    function addVoidPP()
    {
        /* Penambahan Squence */
        $data['title']="Input Void PP";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.2'; $versirelease='I.P.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.P.A.2'";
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
        $data['mst'] = $this->m_purchase->q_voidpp_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/voidpp'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_purchase->q_voidpp_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/voidpp/v_add_voidpp',$data);
    }


    public function getBranchInfoVoid()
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
            'PT JATIM TAMAN STEEL MFG' => '00',
            'PLANT I'                 => '00',
            'PLANT II'                => '00',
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
        $prefix = trim($konfigurasiUmum[0]['voidpp']) ?? '';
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

    public function getNextSuffixVoidPP()
    {
        $prefix      = ($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $prefix = trim($prefix);

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.voidpp')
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

    public function initVoidPPHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = $this->normalizeDocno($this->request->getPost('docno'));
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

        $builder = $this->db->table('sc_tmp.voidpp');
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

        /* LOG INPUT HEADER */
        $this->purchaseLogWrite($docno, 'I', 'I.P.A.2', $this->purchaseLogSnapshot('I.P.A.2', $docno, array(
            'event' => 'INPUT_HEADER',
        )));

        return $this->response->setJSON([
            'success' => true,
            'reload'  => true   // ⬅ PENTING
        ]);
    }



    public function saveVoidPPDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = $this->normalizeDocno($this->request->getPost('docno'));
        $docnopp = strtoupper(trim($this->request->getPost('docnopp')));
        $idurut = $this->request->getPost('idurut'); // Untuk mode edit

        if (!$docno || !$docnopp) {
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
        $builderHeader = $db->table('sc_tmp.voidpp');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        if ($exists == 0) {
            $builderHeader->insert([
                'docno'     => $docno,
                'docdate'   => date('Y-m-d', strtotime($this->request->getPost('docdate'))),
                'cabang'    => $this->request->getPost('cabang'),
                'pemohon'   => strtoupper($this->request->getPost('pemohon')),
                'status'    => 'E',
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.voidpp_dtl');
        $insertCount = 0;
        $message = '';

        // =====================================================
        // CEK MODE: ADD atau EDIT
        // =====================================================
        if (!empty($idurut)) {
            // =====================================================
            // MODE EDIT - UPDATE QTY SAJA
            // =====================================================
            $uniqueid = $this->request->getPost('uniqueid');
            $qtyVoid = $this->request->getPost('qty'); // Qty yang akan divoid

            // Ambil data asli dari PP_DTL untuk validasi
            $ppDetail = $db->query("
            SELECT 
                qty,
                qtypo,
                qtyvoid,
                (qty - (qtypo + qtyvoid)) as sisa_qty
            FROM sc_trx.pp_dtl
            WHERE TRIM(uniqueid) = ?
        ", [$uniqueid])->getRow();

            if (!$ppDetail) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data PP tidak ditemukan'
                ]);
            }

            // Validasi: qty void tidak boleh melebihi sisa qty
            if ($qtyVoid > $ppDetail->sisa_qty) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Qty void (' . $qtyVoid . ') melebihi sisa qty (' . $ppDetail->sisa_qty . ')'
                ]);
            }

            // Update di sc_tmp.voidpp_dtl
            $builderDetail->where('uniqueid', $uniqueid)->update([
                'qty'        => $qtyVoid,
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ]);

            $message = 'Data void berhasil diupdate';

        } else {
            // =====================================================
            // MODE ADD - INSERT DATA DARI PP
            // =====================================================
            $ppDetails = $db->query("
            SELECT 
                docno,
                idbarang,
                uniqueid,
                nmbarang,
                unit,
                capexno,
                qty,
                qtypo,
                qtyvoid,
                description
            FROM sc_trx.pp_dtl
            WHERE TRIM(docno) = ?
            AND TRIM(COALESCE(status,'')) <> 'VP'
        ", [$docnopp])->getResult();

            if (empty($ppDetails)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data PP tidak ditemukan'
                ]);
            }

            foreach ($ppDetails as $row) {
                // $sisaQty = $row->qty - ($row->qtypo + $row->qtyvoid);
                // =====================================================
                // CEK APAKAH ITEM INI SEDANG DIEDIT
                // Cari di sc_tmp.voidpp_dtl dengan docno yang sama dan uniqueid yang sama
                // =====================================================
                $qtyVoidSaatIni = 0;

                $existingVoid = $db->query("
                SELECT qty 
                FROM sc_tmp.voidpp_dtl 
                WHERE
                uniqueid = ?
            ", [$row->uniqueid])->getRow();

                if ($existingVoid) {
                    $qtyVoidSaatIni = $existingVoid->qty;
                }

                // Hitung sisa qty dengan mengeluarkan qty void yang sedang diedit
                $sisaQty = $row->qty - ($row->qtypo + $row->qtyvoid - $qtyVoidSaatIni);

                // Jika sisa quantity <= 0, skip item ini
                if ($sisaQty <= 0) {
                    continue;
                }

                // Cek apakah item sudah ada di tmp
                $duplicate = $builderDetail
                    ->where('uniqueid', $row->uniqueid)
                    ->countAllResults();

                if ($duplicate == 0) {
                    $builderDetail->insert([
                        'docno'       => $docno,
                        'docnopp'     => $docnopp,
                        'idbarang'    => $row->idbarang,
                        'nmbarang'    => $row->nmbarang,
                        'uniqueid'    => $row->uniqueid,
                        'unit'        => $row->unit,
                        'capexno'     => $row->capexno,
                        'qty'         => $sisaQty, // Default ambil semua sisa
                        'description' => $row->description,
                        'inputby'     => $nama,
                        'inputdate'   => date('Y-m-d H:i:s')
                    ]);

                    $insertCount++;
                }
            }

            $message = $insertCount > 0
                ? "$insertCount item berhasil ditambahkan"
                : "Semua item sudah ada sebelumnya";
        }

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'message' => $message
        ]);
    }


    public function updateStatusVoidPP()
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
        $builder = $db->table('sc_trx.voidpp');
        $builder->where('docno', $docno);
        $info = array('status' => $status);
        $update = $builder->update($info);

        // Map status ke action (1 huruf)
        $action = '';
        switch ($status) {
            case 'C': $action = 'C'; break;  // CANCEL
            default:
                $action = 'U';  // default update
        }

        if ($update) {
            // ===============================
            // LOG MENGGUNAKAN FUNGSI HELPER
            // ===============================
            $this->purchaseLogWrite($docno, $action, 'I.P.A.2', $this->purchaseLogSnapshot('I.P.A.2', $docno, array(
                'event'       => 'STATUS',
                'status_baru' => $status,
            )));

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal update status'
            ]);
        }
    }


    function updateVoidPP()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_purchase->q_voidpp_master($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/voidpp'));
        }

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $logPayload = $this->purchaseLogSnapshot('I.P.A.2', $docno, array(
                'event'       => 'OPEN_EDIT',
                'status_lama' => $status,
                'status_baru' => 'E',
            ));
            $builder = $this->db->table('sc_trx.voidpp');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);
            $this->purchaseLogWrite($docno, 'E', 'I.P.A.2', $logPayload);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('purchase/trans/addVoidPP'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('purchase/trans/voidpp'));
        }
    }

    function showing_voidpptrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_purchase->q_voidpp_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_voidpptemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_purchase->q_voidpp_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_voidpp_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_purchase->q_voidpp_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_voidpp_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.voidpp_dtl')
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

    public function delete_voidpp_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.voidpp_dtl');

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

        /* Snapshot baris yang akan dihapus (log DELETE_DETAIL) */
        $logRows    = $this->purchaseLogRowsByIds('sc_tmp.voidpp_dtl', 'idurut', $ids);
        $logDocno   = trim((string) ($logRows[0]['docno'] ?? ''));
        $logPayload = $this->purchaseLogSnapshot('I.P.A.2', $logDocno, array(
            'event'       => 'DELETE_DETAIL',
            'table'       => 'sc_tmp.voidpp_dtl',
            'deleted_ids' => array_values($ids),
            'jumlah'      => count($logRows),
            'items'       => $logRows,
        ));

        $db->transBegin();

        try {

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

            $db->transCommit();

            $this->purchaseLogWrite($logDocno, 'D', 'I.P.A.2', $logPayload);

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data Void PP Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }


    function list_tmp_voidpp_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_voidpp_dtl_temp_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->docnopp;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->capexno;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $lm->qty  . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_voidpp_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_voidpp_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Baris detail draft Void PP untuk grid inline (JSON, tanpa enkripsi DataTables).
     * Hanya membaca sc_tmp.voidpp_dtl milik user login.
     */
    public function list_tmp_voidpp_dtl_grid()
    {
        $rows  = $this->m_purchase->q_voidpp_dtl_temp_grid();
        $items = array();

        foreach ($rows as $row) {
            $items[] = array(
                'idurut'      => (int) $row['idurut'],
                'docno'       => trim((string) ($row['docno'] ?? '')),
                'docnopp'     => trim((string) ($row['docnopp'] ?? '')),
                'idbarang'    => trim((string) ($row['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($row['nmbarang'] ?? '')),
                'uniqueid'    => trim((string) ($row['uniqueid'] ?? '')),
                'capexno'     => trim((string) ($row['capexno'] ?? '')),
                'unit'        => trim((string) ($row['unit'] ?? '')),
                'qty'         => (float) ($row['qty'] ?? 0),
                'description' => trim((string) ($row['description'] ?? '')),
            );
        }

        return $this->response->setJSON(array('items' => $items));
    }

    function list_trx_voidpp_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_voidpp_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->docnopp;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->capexno;
            $row[] = $lm->unit;
            $row[] = $lm->qty;
            $row[] = $lm->description;
            $data[] = $row;

        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_voidpp_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_voidpp_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntryVoidPP(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(unit, '') = ''  OR qty = '0.00' OR qty = '0' OR COALESCE(nmbarang, '') = '' OR COALESCE(description, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_purchase->q_voidpp_master_temp($param);
        $hdrTemp   = $header->getRowArray() ?: [];
        $status    = trim((string) ($hdrTemp['status'] ?? ''));
        $tempDocno = trim((string) ($hdrTemp['docno'] ?? ''));
        $cek = $this->m_purchase->q_voidpp_dtl_temp($paramdtl);
        $cek2 = $this->m_purchase->q_voidpp_dtl_temp($paramdtl2);


        $builder = $this->db->table('sc_tmp.voidpp');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.P.A.2');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.P.A.2',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/purchase/trans/addVoidPP'));
        } else {
            // Ambil dari request POST
            $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $docdate   = trim($this->request->getPost('docdate'));
            // Convert expdate ke format YYYY-MM-DD

            // Convert expdate ke format YYYY-MM-DD
            $docdateph = null;
            if (!empty($docdate)) {
                $docdateph = date('Y-m-d', strtotime($docdate));
            }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                'docdate'      => $docdateph,
                'pemohon'       => $pemohon
            ];

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            $info = array(
                'status' => 'F'
            );
            $builder->where('inputby',$nama);

            /* LOG FINALISASI VOID PP — snapshot dari draft sebelum trigger */
            $logDocno = $tempDocno;

            if ($logDocno === '') {
                $logDocno = $this->purchaseLogDraftDocno('I.P.A.2', $nama);
            }

            $logAction  = ($logDocno !== '' && $this->purchaseLogExists('sc_trx.voidpp', $logDocno)) ? 'U' : 'I';
            $logPayload = $this->purchaseLogSnapshot('I.P.A.2', $logDocno, array(
                'event'       => 'FINALIZE',
                'status_lama' => $status,
                'status_baru' => 'F',
            ));

            if ($builder->update($info)) {

                $this->purchaseLogWrite($logDocno, $logAction, 'I.P.A.2', $logPayload);

                $paramerror=" and userid='$nama' and modul='I.P.A.2'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/purchase/trans/voidpp'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.P.A.2',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/purchase/trans/addVoidPP'));
            }



        }

    }


    function show_voidpp(){
        $module = 'I.P';
        $menu = 'I.P.A.2';
        $table = 'sc_trx.voidpp';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.voidpp');
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/voidpp'));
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

        $title = " Report Void Permintaan Pembelian";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("purchase/trans/api_voidpp/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_voidpp.mrt") ;

        /* LOG PRINT VOID PP */
        $this->purchaseLogWrite($docno, 'P', 'I.P.A.2', $this->purchaseLogSnapshot('I.P.A.2', $docno, array(
            'event' => 'PRINT',
        )));
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_voidpp(){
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
        $datamst = $this->m_purchase->q_voidpp_master($param);
        $datadtl = $this->m_purchase->q_voidpp_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {
            $detail->namauser = $nama;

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









    // =================================== PO ===========================================


    public function po()
    {
        $data['title']="Purchase Order (PO)";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.3'; $versirelease='I.P.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.3'";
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
        $dtl = $this->m_purchase->q_po_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('purchase/trans/clearEntryPO');
            $urlnext = base_url('purchase/trans/addPO');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.P.A.3';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);

        // Jumlah PO yang masih "Belum Approve" untuk badge di tab Daftar PO Belum Approve
        $data['pendingCount'] = (int) $this->m_purchase->count_pending_po_apprv();

        return $this->template->render('purchase/po/v_list_po',$data);
    }

    function detailPO()
    {
        /* Penambahan Squence */
        $data['title']="Detail PO";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('purchase/trans/po'));
        }
        $kodemenu='I.P.A.3'; $versirelease='I.P.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.3'";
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
        $data['dtldata'] = $this->m_purchase->q_po_master($param)->getRowArray();

        /* ===== AKSES HAPUS: a_delete + status F + inputby = login ===== */
        $aksesHapus = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), 'I.P.A.3')->getRowArray();
        $data['canDelete'] = !empty($aksesHapus)
            && trim((string) ($aksesHapus['a_delete'] ?? '')) === 't'
            && strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))) === 'F'
            && trim((string) ($data['dtldata']['inputby'] ?? '')) === $nama;

        /* ====== NAMA CABANG & STATUS (read only) ====== */
        $cabangId = isset($data['dtldata']['cabang']) ? trim((string) $data['dtldata']['cabang']) : '';

        $dtlbranchjob = $this->m_global->q_branchjob(" and idbranch=" . $this->db->escape($cabangId))->getRowArray();
        $data['nmbranch'] = isset($dtlbranchjob['nmbranch']) ? trim($dtlbranchjob['nmbranch']) : $cabangId;

        $statusCode = isset($data['dtldata']['status']) ? strtoupper(trim((string) $data['dtldata']['status'])) : '';

        $dtlstatus = $this->db->table('sc_mst.trxtype')
            ->select('uraian')
            ->where('kdtrx', $statusCode)
            ->where('jenistrx', 'I.P.A.3')
            ->get()
            ->getRowArray();

        $data['statusCode'] = $statusCode;
        $data['statusText'] = isset($dtlstatus['uraian']) ? trim($dtlstatus['uraian']) : $statusCode;

        /* ====== BARIS DETAIL (sc_trx.po_dtl) ====== */
        $data['dtldetail'] = $this->db->query(
            "SELECT idurut,
                    TRIM(COALESCE(docnopp, ''))   AS docnopp,
                    TRIM(COALESCE(idbarang, ''))  AS idbarang,
                    TRIM(COALESCE(nmbarang, ''))  AS nmbarang,
                    TRIM(COALESCE(batch, ''))     AS batch,
                    TRIM(COALESCE(capexno, ''))   AS capexno,
                    etd,
                    COALESCE(etdnotes, '')        AS etdnotes,
                    TRIM(COALESCE(unit, ''))      AS unit,
                    COALESCE(qty, 0)              AS qty,
                    COALESCE(harga, 0)            AS harga,
                    COALESCE(nilai, 0)            AS nilai,
                    COALESCE(nilaikonversi, 0)    AS nilaikonversi,
                    COALESCE(descriptionpo, '')   AS descriptionpo,
                    COALESCE(descriptionpp, '')   AS descriptionpp,
                    TRIM(COALESCE(status, ''))    AS status
               FROM sc_trx.po_dtl
              WHERE TRIM(docno) = TRIM(?)
              ORDER BY idurut",
            [$decoded_docno]
        )->getResultArray();

        return $this->template->render('purchase/po/v_detail_po',$data);
    }

    function list_po(){
        $list = $this->m_purchase->get_t_front_po_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.3';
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


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->inputby) == $nama &&  !in_array(trim($status), ['REVISION/EDITING', 'APPROVED','DITARIK LPB'])) {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updatePO') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This PO : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update PO 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailPO') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail PO 
                </a>';
            }

            //if($canPrint && trim($status) == 'APPROVED' && (empty($lm->printby) && empty($lm->printdate))){
            if (
                $canPrint &&
                in_array(trim($status), ['APPROVED', 'CETAK/PRINT'])
            ) {
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_po') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Preview PO : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print/Preview PO 
                </a>';
            }


            if (trim($status) &&  !in_array(trim($status), ['REVISION/EDITING', 'APPROVED','DITARIK LPB'])) {
                //if (trim($status) !== 'APPROVED' && trim($status) !== 'REVISION/EDITING') {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
                        <i class="fa fa-check-circle"></i> Approve</a>';
            }

            if (trim($status) == 'APPROVED') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Disapprove</a>';
            }

            if ($canUpdate && trim($lm->inputby) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER'
            ) {
//                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToCancel(\'' . trim($lm->docno) . '\');">
//                    <i class="fa fa-undo"></i> Batalkan Purchase Order</a>';
            }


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
                'd-m-Y',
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
                case 'DITARIK LPB':
                    $badgeClass = 'badge-cetak ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
                    break;
            }


            $row[] = $lm->kdsupplier;
            $row[] = $lm->nmsupplier;
            $row[] = $lm->alamatsupplier;
            $row[] = $lm->nmkota;
            $row[] = $lm->currcode;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->senddate))
            );
            $docdate  = trim($lm->docdate);
            $jthtempo = (int) $lm->jthtempo;

            if (!empty($docdate)) {

                $date = new \DateTime(trim($lm->docdate));
                $date->modify("+{$jthtempo} days");

                $jatuhTempo = $date->format('d-m-Y');

            } else {
                $jatuhTempo = '';
            }

            $row[] = $jatuhTempo;

            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;
            $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_po_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_po_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    public function list_po_apprv()
    {
        $list = $this->m_purchase->get_t_front_po_apprv_view(true);

        $data = array();

        $no = $_POST['start'];

        $kmenu = 'I.P.A.3';

        $nama = trim($this->session->get('nama'));
        $role = trim($this->session->get('roleid'));

        // =====================================================
        // HAK AKSES
        // =====================================================
        $datadtl['dtl_akses'] =
            $this->m_role
                ->detail_user_akses($role, $kmenu)
                ->getRowArray();

        $dataanu['userinfo'] =
            $this->m_user
                ->getUser(" and username='$nama'")
                ->getRowArray();

        $canUpdate =
            isset($datadtl['dtl_akses']['a_update']) &&
            trim($datadtl['dtl_akses']['a_update']) === 't';

        $canPrint =
            isset($datadtl['dtl_akses']['a_report']) &&
            trim($datadtl['dtl_akses']['a_report']) === 't';

        $canView =
            isset($datadtl['dtl_akses']['a_view']) &&
            trim($datadtl['dtl_akses']['a_view']) === 't';

        $canApprove =
            isset($datadtl['dtl_akses']['a_approve1']) &&
            trim($datadtl['dtl_akses']['a_approve1']) === 't';


        // =====================================================
        // LOOP DATA
        // =====================================================
        foreach ($list as $lm) {

            // =================================================
            // STATUS
            // =================================================
            $status = strtoupper(trim(
                $lm->status_desc ?? $lm->status ?? ''
            ));


            // =================================================
            // HANYA FINAL USER
            // STATUS LAIN TIDAK DITAMPILKAN
            // =================================================
            if ($status !== 'FINAL USER') {
                continue;
            }


            // =================================================
            // NOMOR
            // =================================================
            $no++;

            $row = array();


            // =================================================
            // DOCNO
            // =================================================
            $docno = trim($lm->docno);

            $docnoHex = bin2hex($docno);


            // =================================================
            // RESET BUTTON
            // =================================================
            $updateBtn     = '';
            $detailBtn     = '';
            $printBtn      = '';
            $approveBtn    = '';
            $disapproveBtn = '';


            // =================================================
            // UPDATE
            // =================================================
            if (
                $canUpdate &&
                $status !== 'REVISION/EDITING' &&
                $status !== 'APPROVED'
            ) {

                $updateBtn = '
                <a
                    class="dropdown-item bg-warning"
                    href="' .
                    base_url('purchase/trans/updatePO') .
                    '/?id=' . $docnoHex .
                    '&docno=' . $docnoHex . '"
                    onclick="return confirm(\'Update This PO : ' .
                    htmlspecialchars($docno, ENT_QUOTES) .
                    '\')"
                >
                    <i class="fa fa-edit"></i>
                    Update PO
                </a>
            ';
            }


            // =================================================
            // DETAIL
            // =================================================
            if ($canView) {

                $detailBtn = '
                <a
                    class="dropdown-item"
                    style="background-color:#3badf6;"
                    href="' .
                    base_url('purchase/trans/detailPO') .
                    '/?id=' . $docnoHex .
                    '&docno=' . $docnoHex . '"
                >
                    <i class="fa fa-eye"></i>
                    Detail PO
                </a>
            ';
            }


            // =================================================
            // PRINT
            // =================================================



            // =================================================
            // APPROVE
            // =================================================
            if (
                $canApprove &&
                $status !== 'APPROVED' &&
                $status !== 'REVISION/EDITING'
            ) {

                $approveBtn = '
                <a
                    class="dropdown-item bg-success"
                    href="#"
                    onclick="setToApproved(\'' .
                    htmlspecialchars($docno, ENT_QUOTES) .
                    '\'); return false;"
                >
                    <i class="fa fa-check-circle"></i>
                    Approve
                </a>
            ';
            }


            // =================================================
            // DISAPPROVE
            // =================================================
            if (
                $canApprove &&
                $status === 'APPROVED'
            ) {

                $disapproveBtn = '
                <a
                    class="dropdown-item bg-danger"
                    href="#"
                    onclick="setToDisapproved(\'' .
                    htmlspecialchars($docno, ENT_QUOTES) .
                    '\'); return false;"
                >
                    <i class="fa fa-times-circle"></i>
                    Disapprove
                </a>
            ';
            }


            // =================================================
            // MENU
            // =================================================
            $menuContent = '';

            // Karena hanya FINAL USER yang boleh masuk,
            // langsung gunakan hak akses yang sama.
            // if ($canUpdate) {
            //     $menuContent .= $updateBtn;
            // }

            if ($canView) {
                $menuContent .= $detailBtn;
            }

            // if ($canPrint) {
            //     $menuContent .= $printBtn;
            // }

            if ($canApprove) {
                $menuContent .= $approveBtn;
                $menuContent .= $disapproveBtn;
            }


            // =================================================
            // DROPDOWN
            // =================================================
            if ($menuContent !== '') {

                $dropdownMenu = '
                <div class="dropdown">

                    <button
                        class="btn btn-primary btn-sm dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                    >
                        <i class="fa fa-bars"></i>
                    </button>

                    <div class="dropdown-menu">

                        ' . $menuContent . '

                    </div>

                </div>
            ';

            } else {

                $dropdownMenu = '';
            }


            // =================================================
            // COLUMN
            // =================================================
            $chkCell = '<div class=text-center><input type=checkbox disabled></div>';
            if ($canApprove && trim($status) === 'FINAL USER') {
                $chkCell = '<div class=text-center><input type=checkbox class=row-approve value=' . trim($docno) . ' data-status=' . trim($lm->status) . '></div>';
            }

            $eyeCell = '';
            if ($canView) {
                $dq      = chr(34);
                $eyeHref = base_url('purchase/trans/detailPO') . '/?id=' . $docnoHex . '&docno=' . $docnoHex;
                $eyeCell = '<div class=' . $dq . 'text-center' . $dq . '>'
                    . '<a class=' . $dq . 'btn-detail-eye' . $dq
                    . ' href=' . $dq . $eyeHref . $dq
                    . ' title=' . $dq . 'Detail' . $dq . '>'
                    . '<i class=' . $dq . 'fa fa-eye' . $dq . '></i></a></div>';
            }

            $row[] = $chkCell;
            $row[] = $no;
            $row[] = $eyeCell;

            $row[] = $lm->docno;


            // =================================================
            // DOC DATE
            // =================================================
            $row[] = !empty($lm->docdate)
                ? date(
                    'd-m-Y',
                    strtotime(trim($lm->docdate))
                )
                : '';


            // =================================================
            // JATUH TEMPO
            // =================================================
            $docdate  = trim($lm->docdate);
            $jthtempo = (int) $lm->jthtempo;

            if (!empty($docdate)) {

                $date = new \DateTime($docdate);

                $date->modify("+{$jthtempo} days");

                $jatuhTempo = $date->format('d-m-Y');

            } else {

                $jatuhTempo = '';
            }

            $row[] = $jatuhTempo;


            // =================================================
            // SEND DATE
            // =================================================
            $row[] = !empty($lm->senddate)
                ? date(
                    'd-m-Y',
                    strtotime(trim($lm->senddate))
                )
                : '';


            // =================================================
            // KETERANGAN
            // =================================================
            $row[] = $lm->keterangan;


            // =================================================
            // SUPPLIER
            // =================================================
            $row[] = $lm->kdsupplier;

            $row[] = $lm->nmsupplier;


            // =================================================
            // STATUS BADGE
            // =================================================
            $badgeClass = 'badge-secondary';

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

                case 'APPROVED':
                    $badgeClass = 'badge-primary';
                    break;

                default:
                    $badgeClass = 'badge-secondary';
                    break;
            }


            $row[] = '
            <div class="text-center">

                <span
                    style="font-size:12px"
                    class="badge ' .
                $badgeClass .
                ' w-100"
                >
                    ' .
                htmlspecialchars(
                    $status,
                    ENT_QUOTES,
                    'UTF-8'
                ) .
                '
                </span>

            </div>
        ';


            // =================================================
            // PUSH ROW
            // =================================================
            $data[] = $row;
        }


        // =====================================================
        // DATATABLE RESPONSE
        // =====================================================
        $output = array(

            "draw" =>
                $_POST['draw'],

            "recordsTotal" =>
                $this->m_purchase
                    ->count_pending_po_apprv(),

            "recordsFiltered" =>
                $this->m_purchase
                    ->count_pending_po_apprv(),

            "data" =>
                $data,
        );


        echo $this->fiky_encryption
            ->jDatatable($output);
    }

    /**
     * Endpoint kecil untuk mengembalikan jumlah PO "Belum Approve" (FINAL USER)
     * yang dipakai JS untuk memperbarui badge #pending-count.
     */
    public function count_po_apprv()
    {
        $count = (int) $this->m_purchase->count_pending_po_apprv();
        echo json_encode(['count' => $count]);
    }

    function clearEntryPO()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_purchase->q_po_master_temp($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('purchase/trans/po'));
        }
        $status = trim($dtl->getRowArray()['status']);
        $logDraft = trim((string) ($dtl->getRowArray()['docno'] ?? ''));
        $builder = $this->db->table('sc_tmp.po');
        $builder_dtl = $this->db->table('sc_tmp.po_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $logPayload = $this->purchaseLogSnapshot('I.P.A.3', $logDraft, array(
                'event'       => 'CLEAR_DRAFT',
                'status_lama' => $status,
                'status_baru' => 'DELETED',
            ));
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            $this->purchaseLogWrite($logDraft, 'D', 'I.P.A.3', $logPayload);
            return redirect()->to(base_url('purchase/trans/po'));
        } else if ($status==='E') {
            $logPayload = $this->purchaseLogSnapshot('I.P.A.3', $logDraft, array(
                'event'       => 'CLEAR_EDIT',
                'status_lama' => $status,
                'status_baru' => 'C',
            ));
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $this->purchaseLogWrite($logDraft, 'C', 'I.P.A.3', $logPayload);
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('purchase/trans/po'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('purchase/trans/po'));
        }

    }

    function addPO()
    {
        /* Penambahan Squence */
        $data['title']="Input PO";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.3'; $versirelease='I.P.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.P.A.3'";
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
        $data['mst'] = $this->m_purchase->q_po_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/po'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_purchase->q_po_master_temp($param)->getRowArray();

        /* Jumlah detail temp milik user → dipakai untuk mengunci header PO */
        $paramdtlcount = " and coalesce(inputby,'$nama')='$nama'";
        $data['detailcount'] = $this->m_purchase->q_po_dtl_temp($paramdtlcount)->getNumRows();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/po/v_add_po',$data);
    }


    public function getBranchInfoPO()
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
        $prefix = trim($konfigurasiUmum[0]['po']) ?? '';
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

    public function getNextSuffixPO()
    {
        $prefix      = ($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $prefix = trim($prefix);

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.po')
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

    public function initPOHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = $this->normalizeDocno($this->request->getPost('docno'));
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

        $builder = $this->db->table('sc_tmp.po');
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

        /* LOG INPUT HEADER */
        $this->purchaseLogWrite($docno, 'I', 'I.P.A.3', $this->purchaseLogSnapshot('I.P.A.3', $docno, array(
            'event' => 'INPUT_HEADER',
        )));

        return $this->response->setJSON([
            'success' => true,
            'reload'  => true   // ⬅ PENTING
        ]);
    }



    public function savePODetail()
    {
        $nama            = trim($this->session->get('nama'));
        $docno           = $this->normalizeDocno($this->request->getPost('docno'));
        $docnopp         = strtoupper(trim($this->request->getPost('docnopp')));
        $idurut          = $this->request->getPost('idurut');
        $multidisc       = $this->request->getPost('multidisc');
        $totaldiscount   = $this->request->getPost('totaldiscount');
        $multidisctype   = $this->request->getPost('multidisctype');
        $idhistory_price = $this->request->getPost('idhistory_price');
        $capexno         = trim(strtoupper($this->request->getPost('capexno')));
        $batch           = trim($this->request->getPost('batch'));

// =============================================
// 🔹 ETD & ETD NOTES
// =============================================
        $etd      = trim((string) $this->request->getPost('etd'));
        $etdnotes = trim(strtoupper((string) $this->request->getPost('etdnotes')));

// Convert tanggal ETD dari dd-mm-yyyy → Y-m-d (pakai DateTime biar presisi)
        $etdDate = null;
        if (!empty($etd)) {
            $dt = \DateTime::createFromFormat('d-m-Y', $etd);
            if ($dt && $dt->format('d-m-Y') === $etd) {
                $etdDate = $dt->format('Y-m-d');
            } else {
                log_message('error', '[savePODetail] Format ETD tidak valid: ' . $etd);
            }
        }

        if ($etdnotes === null) {
            $etdnotes = '';
        }

// 🔹 COALESCE batch — jangan boleh NULL
        if ($batch === null || $batch === '') {
            $batch = '';
        }

        if (!$docno || !$docnopp) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno atau Docno PP tidak boleh kosong'
            ]);
        }

        // =====================================================
        // VALIDASI HEADER BARU: PAYMENT TYPE & PO LOKAL/IMPORT WAJIB
        // (hanya untuk pembuatan header pertama kali)
        // =====================================================
        $headerExists = $this->db->table('sc_tmp.po')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        if ($headerExists == 0) {
            $paymenttypeChk = strtoupper(trim((string) $this->request->getPost('paymenttype')));
            if (!in_array($paymenttypeChk, ['LC', 'TT', 'CASH', 'GIRO'], true)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Payment Type wajib dipilih sebelum input detail'
                ]);
            }

            $polokalChk = strtoupper(trim((string) $this->request->getPost('polokal')));
            if (!in_array($polokalChk, ['LOKAL', 'IMPORT'], true)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'PO Lokal / Import wajib dipilih sebelum input detail'
                ]);
            }
        }


        $db = $this->db;
        $db->transStart();

        // =====================================================
        // ADVISORY LOCK
        // =====================================================
        $db->query("SELECT pg_advisory_xact_lock(hashtext(?))", [$docno]);

        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.po');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        if ($exists == 0) {
            $isinclusive = strtoupper(trim(
                $this->request->getPost('isinclusive')
                ?? $dataprocess->isinclusive
                ?? 'NO'
            ));

            $isinclusive = ($isinclusive === 'YES') ? 'YES' : 'NO';

            // PAYMENT TYPE & PO LOKAL / IMPORT (char(20), nullable)
            $paymenttype = strtoupper(trim((string) $this->request->getPost('paymenttype')));
            $paymenttype = in_array($paymenttype, ['LC', 'TT', 'CASH', 'GIRO'], true) ? $paymenttype : null;

            $polokal = strtoupper(trim((string) $this->request->getPost('polokal')));
            $polokal = in_array($polokal, ['LOKAL', 'IMPORT'], true) ? $polokal : null;

            if ($builderHeader->insert([
                    'docno'          => $docno,
                    'cabang'         => $this->request->getPost('cabang'),
                    'docdate'        => date('Y-m-d', strtotime(trim($this->request->getPost('docdate')))),
                    'senddate'       => date('Y-m-d', strtotime(trim($this->request->getPost('senddate')))),
                    'jthtempo'       => $this->request->getPost('jthtempo'),
                    'isinclusive'    => $isinclusive,
                    'kdsupplier'     => strtoupper($this->request->getPost('kdsupplier')),
                    'nmsupplier'     => strtoupper($this->request->getPost('nmsupplier')),
                    'alamatsupplier' => strtoupper($this->request->getPost('alamatsupplier')),
                    'alamatkirim'    => strtoupper($this->request->getPost('alamatkirim')),
                    'idtax'          => strtoupper($this->request->getPost('idtax')),
                    'currcode'       => strtoupper($this->request->getPost('currcode')),
                    'kurs'           => strtoupper($this->request->getPost('kurs')),
                    'keterangan'     => strtoupper($this->request->getPost('keterangan')),
                    'paymenttype'    => $paymenttype,
                    'polokal'        => $polokal,
                    'status'         => 'E',
                    'inputby'        => $nama,
                    'inputdate'      => date('Y-m-d H:i:s')
                ]) === false) {
                log_message('error', '[savePODetail] HEADER INSERT FAILED: ' . json_encode($db->error()));
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal membuat header PO (transaksi dibatalkan). Cek log server untuk detailnya.'
                ]);
            }

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.po_dtl');
        $insertCount   = 0;
        $message       = '';

        // =====================================================
        // 🔹 AMBIL SENDDATE DARI HEADER PO (untuk default ETD)
        // =====================================================
        $senddateDefault = null;

        $qHeaderPO = $builderHeader
            ->select('senddate')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get();
        $headerPO = $qHeaderPO ? $qHeaderPO->getRowArray() : null;

        if ($headerPO && !empty($headerPO['senddate'])) {
            $senddateDefault = $headerPO['senddate'];
        }

        // =====================================================
        // CEK MODE: EDIT / ADD
        // =====================================================
        if (!empty($idurut)) {

            // =====================================================
            // MODE EDIT - UPDATE DATA
            // =====================================================
            $uniqueid      = $this->request->getPost('uniqueid');
            $uniqueidpo    = $this->request->getPost('uniqueidpo');
            $qty           = $this->request->getPost('qty');
            $qtybonus      = $this->request->getPost('qtybonus') ?: 0;
            $harga         = $this->request->getPost('harga') ?: 0;
            $multidisc     = $this->request->getPost('multidisc') ?: 0;
            $nilai         = $this->request->getPost('nilai') ?: 0;
            $descriptionpo = strtoupper($this->request->getPost('descriptionpo'));

            if (empty($uniqueidpo)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'uniqueidpo wajib dikirim saat mode edit'
                ]);
            }

            // =====================================================
            // VALIDASI QTY TERHADAP SISA QTY PP
            // =====================================================
            // qty_pengurang = qty PP yang sudah dipakai PO LAIN + qty void
            //  - p1 : baris PO temp (draft) yang BELUM difinalkan, yaitu baris
            //         yang belum punya pasangan di sc_trx.po_dtl (uniqueid +
            //         docno). Baris yang sedang diedit dikecualikan.
            //         Tanpa syarat ini baris draft hasil buka ulang (docnotmp)
            //         akan terhitung dua kali (temp + final).
            //  - p2 : baris PO final, DIKECUALIKAN bila docno-nya = dokumen ini
            //         (saat dokumen dibuka ulang, barisnya sudah ada di
            //         sc_trx.po_dtl sehingga tidak boleh dihitung sebagai
            //         pemakaian → dulu sisa qty PP selalu 0 dan qty ditolak)
            //  - p3 : qty void PP
            // Dijumlah (bukan COALESCE) supaya pemakaian dari beberapa sumber
            // tetap terhitung seluruhnya.
            // ppd.qtypo tidak dipakai lagi karena nilainya = total
            // sc_trx.po_dtl (termasuk baris milik dokumen ini).
            $p2Expr = $this->ppPoUsedExpr('pod');

            $qPPDetail = $db->query("
            SELECT
                ppd.qty,
                ppd.qtypo,
                ppd.qtyvoid,
                COALESCE(p1.qty, 0)
                    + COALESCE(p2.qty, 0)
                    + COALESCE(p3.qty, 0) AS qty_pengurang
            FROM sc_trx.pp_dtl ppd
            LEFT JOIN LATERAL (
                SELECT SUM(qty) AS qty
                FROM sc_tmp.po_dtl d
                WHERE d.uniqueid = ppd.uniqueid
                  AND rtrim(d.uniqueidpo) != rtrim(?)
                  AND NOT EXISTS (
                      SELECT 1
                      FROM sc_trx.po_dtl tx
                      WHERE tx.uniqueid = d.uniqueid
                        AND rtrim(tx.docno) = rtrim(d.docno)
                  )
            ) p1 ON TRUE
            LEFT JOIN LATERAL (
                SELECT {$p2Expr} AS qty
                FROM sc_trx.po_dtl pod
                WHERE pod.uniqueid = ppd.uniqueid
                  AND rtrim(pod.docno) != rtrim(?)
            ) p2 ON TRUE
            LEFT JOIN LATERAL (
                SELECT SUM(qty) AS qty
                FROM sc_trx.voidpp_dtl
                WHERE uniqueid = ppd.uniqueid
            ) p3 ON TRUE
            WHERE TRIM(ppd.uniqueid) = TRIM(?)
            LIMIT 1
        ", [$uniqueidpo, $docno, $uniqueid]);

            $ppDetail = $qPPDetail ? $qPPDetail->getRow() : null;

            if (!$ppDetail) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data PP tidak ditemukan'
                ]);
            }

            $sisaTersedia = $ppDetail->qty - $ppDetail->qty_pengurang;

            if ($qty > $sisaTersedia) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Qty (' . $qty . ') melebihi sisa qty PP yang tersedia (' . $sisaTersedia . ')'
                ]);
            }

            // Ambil kurs dari header PO
            $poHeader = $builderHeader->select('kurs, idtax')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()->getRowArray();
            $kurs  = $poHeader['kurs'] ?? 0;
            $idtax = $poHeader['idtax'] ?? '';

            $nilaikonversi = $nilai * $kurs;

            $nilaipajak = 0;
            if (!empty($idtax) && trim($idtax) !== 'NON' && $nilai > 0) {
                $taxDetails = $db->table('sc_mst.tax_dtl')
                    ->select('percentation')
                    ->where('idtax', $idtax)
                    ->get()
                    ->getResultArray();

                $totalPersentase = 0;
                foreach ($taxDetails as $tax) {
                    $totalPersentase += $tax['percentation'] ?? 0;
                }

                $nilaipajak = $nilai * $totalPersentase / 100;
            } else {
                // idtax NON / kosong → tidak ada pajak
                $nilaipajak = 0;
            }

            // =====================================================
            // UPDATE DETAIL — pakai uniqueidpo, batch pakai COALESCE
            // =====================================================
            // =============================================
            // 🔹 ETD: kalau kosong → pakai senddate header
            // =============================================
            $etdFinal = $etdDate;
            if (empty($etdFinal) && !empty($senddateDefault)) {
                $etdFinal = $senddateDefault;
            }

            $builderDetail
                ->where('uniqueidpo', $uniqueidpo)
                ->where('docno', $docno)
                ->update([
                    'qty'             => $qty,
                    'qtybonus'        => $qtybonus,
                    'harga'           => $harga,
                    'multidisc'       => $multidisc,
                    'nilai'           => $nilai,
                    'nilaikonversi'   => $nilaikonversi,
                    'nilaipajak'      => $nilaipajak,
                    'kurs'            => strtoupper($this->request->getPost('kurs')),
                    'idtax'           => strtoupper($this->request->getPost('idtax')),
                    'currcode'        => strtoupper($this->request->getPost('currcode')),
                    'totaldiscount'   => $this->request->getPost('totaldiscount'),
                    'multidisctype'   => $this->request->getPost('multidisctype'),
                    'idhistory_price' => $this->request->getPost('idhistory_price'),
                    'descriptionpo'   => $descriptionpo,
                    'capexno'         => $capexno,
                    'etd'             => $etdFinal,      // 🔹 fallback ke senddate kalau kosong
                    'etdnotes'        => $etdnotes,
                    'updateby'        => $nama,
                    'updatedate'      => date('Y-m-d H:i:s')
                ]);

            $message = 'Data berhasil diupdate';

        } else {

            // =====================================================
            // MODE ADD - INSERT DATA DARI PP
            // Konsep:
            //   - qty insert = SISA (tidak boleh melebihi)
            //   - selama sisa > 0 → INSERT BARIS BARU
            //   - uniqueidpo di-generate otomatis oleh trigger AFTER INSERT
            //   - baris lama JANGAN di-update
            //   - cegah double insert dalam 1x request via tracking array
            // =====================================================
            // qty_pengurang = qty PP yang sudah dipakai + qty void
            //  - p1 : seluruh baris PO temp (termasuk dokumen ini) → cegah tarik ulang
            //  - p2 : baris PO final, DIKECUALIKAN bila docno-nya = dokumen ini
            //         (barisnya sudah ada di sc_trx.po_dtl saat dokumen dibuka
            //         ulang, jadi tidak boleh dihitung sebagai pemakaian)
            //  - p3 : qty void PP
            // Dijumlah (bukan COALESCE) supaya semua sumber pemakaian terhitung.
            // ppd.qtypo tidak dipakai lagi karena nilainya = total sc_trx.po_dtl
            // (termasuk baris milik dokumen ini).
            $p2Expr = $this->ppPoUsedExpr('pod');

            $qPPDetails = $db->query("
        SELECT
            ppd.docno,
            ppd.idbarang,
            ppd.uniqueid,
            ppd.nmbarang,
            ppd.unit,
            ppd.qty,
            ppd.capexno,
            ppd.qtypo,
            ppd.qtyvoid,
            ppd.description,
            COALESCE(ppd.batch, '') AS batch,

            COALESCE(p1.qty, 0)
                + COALESCE(p2.qty, 0)
                + COALESCE(p3.qty, 0) AS qty_pengurang

        FROM sc_trx.pp_dtl ppd

        LEFT JOIN LATERAL (
            SELECT SUM(qty) AS qty
            FROM sc_tmp.po_dtl
            WHERE uniqueid = ppd.uniqueid
            -- 🔹 tidak mengecualikan docno
        ) p1 ON TRUE

        LEFT JOIN LATERAL (
            SELECT {$p2Expr} AS qty
            FROM sc_trx.po_dtl pod
            WHERE pod.uniqueid = ppd.uniqueid
              AND rtrim(pod.docno) != rtrim(?)
        ) p2 ON TRUE

        LEFT JOIN LATERAL (
            SELECT SUM(qty) AS qty
            FROM sc_trx.voidpp_dtl
            WHERE uniqueid = ppd.uniqueid
        ) p3 ON TRUE

        WHERE TRIM(ppd.docno) = TRIM(?)
          AND TRIM(COALESCE(ppd.status,'')) <> 'VP'

        ORDER BY ppd.idurut
    ", [$docno, $docnopp]);

            $ppDetails = $qPPDetails ? $qPPDetails->getResult() : [];

            if (empty($ppDetails)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data PP tidak ditemukan'
                ]);
            }

            // 🔹 Tracking per request — cegah double insert untuk sisa yang sama
            $insertedKeys = [];

            // 🔹 Satu timestamp untuk seluruh baris pada request ini
            $inputDate = date('Y-m-d H:i:s');

            foreach ($ppDetails as $row) {

                // =====================================================
                // HITUNG SISA = qty_pp − qty_pengurang
                // =====================================================
                $sisaQty = (float)$row->qty - (float)$row->qty_pengurang;

                // Skip kalau sisa <= 0
                if ($sisaQty <= 0) {
                    continue;
                }

                // =====================================================
                // CEGAH DOUBLE INSERT DALAM 1x REQUEST
                // =====================================================
                $key = $row->uniqueid . '|' . $sisaQty;

                if (isset($insertedKeys[$key])) {
                    continue;
                }

                // =====================================================
                // BATCH COALESCE
                // =====================================================
                $batchFromPP = $row->batch ?? '';
                if ($batchFromPP === null) {
                    $batchFromPP = '';
                }

                // =====================================================
                // INSERT BARIS BARU
                // — uniqueidpo WAJIB dikirim dari sini, karena kolom
                //   sc_tmp.po_dtl.uniqueidpo NOT NULL tanpa default
                //   (trigger AFTER INSERT tidak bisa menolong).
                //   Format md5 32 karakter, sama seperti data lama.
                //   Keunikan dijamin oleh uniqueid PP + idbarang + rand.
                // =====================================================
                // =============================================
                // 🔹 ETD: kalau user tidak isi → pakai senddate
                // =============================================
                $etdFinal = $etdDate;
                if (empty($etdFinal) && !empty($senddateDefault)) {
                    $etdFinal = $senddateDefault;
                }

                $payload = [
                    'docno'           => $docno,
                    'docnopp'         => $docnopp,
                    'idbarang'        => $row->idbarang,
                    'uniqueid'        => $row->uniqueid,
                    'uniqueidpo'      => md5(mt_rand(0, 99999) . $docno . $row->uniqueid . $row->idbarang . $inputDate),
                    'nmbarang'        => $row->nmbarang,
                    'unit'            => $row->unit,
                    'capexno'         => $row->capexno,
                    'qty'             => $sisaQty,
                    'batch'           => $batchFromPP,
                    'kurs'            => strtoupper($this->request->getPost('kurs')),
                    'idtax'           => strtoupper($this->request->getPost('idtax')),
                    'currcode'        => strtoupper($this->request->getPost('currcode')),
                    'totaldiscount'   => $this->request->getPost('totaldiscount'),
                    'multidisctype'   => $this->request->getPost('multidisctype'),
                    'idhistory_price' => $this->request->getPost('idhistory_price'),
                    'qtybonus'        => 0,
                    'harga'           => 0,
                    'multidisc'       => 0,
                    'nilai'           => 0,
                    'descriptionpp'   => $row->description,
                    'descriptionpo'   => $row->description,
                    'etd'             => $etdFinal,      // 🔹 default = senddate kalau kosong
                    'etdnotes'        => $etdnotes,
                    'inputby'         => $nama,
                    'inputdate'       => $inputDate
                ];

                $ok = $builderDetail->insert($payload);

                if (!$ok) {
                    log_message('error', '[savePODetail][ADD] INSERT FAILED: ' . json_encode($db->error()));
                    log_message('error', '[savePODetail][ADD] Payload: ' . json_encode($payload));
                } else {
                    $insertedKeys[$key] = true;
                    $insertCount++;
                }
            }

            $message = $insertCount > 0
                ? "$insertCount item berhasil ditambahkan"
                : "Tidak ada sisa untuk ditambahkan";
        }

        // =====================================================
        // CEGAH TRANSAKSI ABORTED (ADD & EDIT)
        // Kalau ada query yang gagal, PostgreSQL menandai transaksi
        // "aborted" sehingga semua query berikutnya ikut gagal dan
        // memicu "Call to a member function getRowArray() on false".
        // =====================================================
        if (!$db->transStatus()) {
            log_message('error', '[savePODetail] Transaksi dibatalkan: ' . json_encode($db->error()));
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan detail PO (transaksi dibatalkan). Cek log server untuk detailnya.'
            ]);
        }

        // =====================================================
        // HITUNG ULANG DPP & TOTAL HEADER
        // =====================================================
        $qHeader  = $builderHeader->select('idtax')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get();
        $poHeader = $qHeader ? $qHeader->getRowArray() : null;
        $idtax    = $poHeader['idtax'] ?? '';

        $qTotalDpp = $db->table('sc_tmp.po_dtl')
            ->select('COALESCE(SUM(nilai), 0) as total_dpp')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get();
        $totalDpp = $qTotalDpp ? $qTotalDpp->getRowArray() : null;

        $dpp = $totalDpp['total_dpp'] ?? 0;

        $jumlahPajak = 0;
        if (!empty($idtax) && trim($idtax) !== 'NON' && $dpp > 0) {
            $qTax = $db->table('sc_mst.tax_dtl')
                ->select('percentation')
                ->where('idtax', $idtax)
                ->get();
            $taxDetails = $qTax ? $qTax->getResultArray() : [];

            foreach ($taxDetails as $tax) {
                $persentase = $tax['percentation'] ?? 0;
                $jumlahPajak += $dpp * ($persentase / 100);
            }
        }

        $total = $dpp + $jumlahPajak;

        $builderHeader->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
                'dpp'         => number_format($dpp, 2, '.', ''),
                'jumlahpajak' => number_format($jumlahPajak, 2, '.', ''),
                'total'       => number_format($total, 2, '.', ''),
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s')
            ]);

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'message' => $message
        ]);
    }


    /**
     * Approve banyak PO sekaligus (bulk) dari daftar PO Belum Approve.
     * Optimistic lock: hanya PO yang statusnya masih sama dengan yang dilihat
     * approver yang di-update; bila kalah cepat, dilaporkan siapa pemrosesnya.
     */
    public function approveMultiPO()
    {
        $docnos   = $this->request->getPost('docnos');
        $statuses = $this->request->getPost('statuses');

        if (! is_array($docnos) || empty($docnos)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada dokumen yang dipilih']);
        }

        $role = trim((string) $this->session->get('roleid'));
        $nama = trim((string) $this->session->get('nama'));

        $akses = $this->m_role->detail_user_akses($role, 'I.P.A.3')->getRowArray();
        if (! isset($akses['a_approve1']) || trim($akses['a_approve1']) !== 't') {
            return $this->response->setJSON(['success' => false, 'message' => 'Anda tidak berhak melakukan approval PO.']);
        }

        $db       = \Config\Database::connect();
        $approved = array();
        $failed   = array();

        foreach ($docnos as $i => $docnoRaw) {
            $docno = trim((string) $docnoRaw);
            if ($docno === '') {
                continue;
            }

            $expect = isset($statuses[$i]) ? trim((string) $statuses[$i]) : 'F';
            if ($expect === '') {
                $expect = 'F';
            }

            $row = $db->table('sc_trx.po')->select('docno, status')->where('docno', $docno)->get()->getRowArray();

            if (! $row) {
                $failed[] = array('docno' => $docno, 'message' => 'Dokumen PO ' . $docno . ' tidak ditemukan.');
                continue;
            }

            $db->transBegin();

            $db->table('sc_trx.po')
                ->where('docno', $docno)
                ->where('status', $expect)
                ->update(array('status' => 'A', 'updateby' => $nama, 'updatedate' => date('Y-m-d H:i:s')));

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                $failed[] = array('docno' => $docno, 'message' => $this->approvalRaceMessage('sc_trx.po', 'I.P.A.3', 'PO', $docno));
                continue;
            }

            $this->purchaseLogWrite($docno, 'A', 'I.P.A.3', $this->purchaseLogSnapshot('I.P.A.3', $docno, array(
                'event'       => 'APPROVE_MULTI',
                'status_lama' => $expect,
                'status_baru' => 'A',
            )));
            $db->transCommit();
            $approved[] = $docno;
        }

        return $this->response->setJSON(array(
            'success'        => true,
            'approved'       => $approved,
            'failed'         => $failed,
            'count_approved' => count($approved),
            'count_failed'   => count($failed),
        ));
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
        $info = array('status' => $status);
        $update = $builder->update($info);

        $action = '';
        switch ($status) {
            case 'A': $action = 'A'; break;  // APPROVED → 1 huruf
            case 'F': $action = 'R'; break;  // REJECT → 1 huruf (R)
            case 'C': $action = 'C'; break;  // CANCEL → 1 huruf
            default:
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Status tidak valid'
                ]);
        }

        if ($update) {
            // ===============================
            // LOG MENGGUNAKAN FUNGSI HELPER
            // ===============================
            $this->purchaseLogWrite($docno, $action, 'I.P.A.3', $this->purchaseLogSnapshot('I.P.A.3', $docno, array(
                'event'       => 'STATUS',
                'status_baru' => $status,
            )));

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal update status'
            ]);
        }
    }



    function updatePO()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_purchase->q_po_master($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/po'));
        }

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $logPayload = $this->purchaseLogSnapshot('I.P.A.3', $docno, array(
                'event'       => 'OPEN_EDIT',
                'status_lama' => $status,
                'status_baru' => 'E',
            ));
            $builder = $this->db->table('sc_trx.po');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);
            $this->purchaseLogWrite($docno, 'E', 'I.P.A.3', $logPayload);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('purchase/trans/addPO'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('purchase/trans/po'));
        }
    }

    function showing_potrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_purchase->q_po_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_potemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_purchase->q_po_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_po_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_purchase->q_po_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }




    public function get_po_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.po_dtl')
            ->select("
            idurut,
            TRIM(docno) AS docno,
            TRIM(docnopp) AS docnopp,
            TRIM(idbarang) AS idbarang,
            TRIM(nmbarang) AS nmbarang,
            TRIM(unit) AS unit,
            qty,
            qtybonus,
            harga,
            multidisc,
            nilai,
            descriptionpo,
            descriptionpp,
            TRIM(status) AS status,
            inputby,
            inputdate,
            updateby,
            updatedate,
            TRIM(docnotmp) AS docnotmp,
            uniqueid,
            uniqueidpo,
            TRIM(idtax) AS idtax,
            TRIM(currcode) AS currcode,
            kurs,
            nilaikonversi,
            nilaipajak,
            qtylpb,
            qtyvoid,
            TRIM(capexno) AS capexno,
            TRIM(idhistory_price) AS idhistory_price,
            TRIM(multidisctype) AS multidisctype,
            totaldiscount,
            TRIM(batch) AS batch,               -- 🔹 NEW
            etd,                                  -- 🔹 NEW
            TRIM(etdnotes) AS etdnotes           -- 🔹 NEW
        ", false)
            ->where('uniqueidpo', $id)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'data'   => $row
        ]);
    }


    public function delete_po_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.po_dtl');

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

        /* Snapshot baris yang akan dihapus (log DELETE_DETAIL) */
        $logRows    = $this->purchaseLogRowsByIds('sc_tmp.po_dtl', 'uniqueidpo', $ids);
        $logDocno   = trim((string) ($logRows[0]['docno'] ?? ''));
        $logPayload = $this->purchaseLogSnapshot('I.P.A.3', $logDocno, array(
            'event'       => 'DELETE_DETAIL',
            'table'       => 'sc_tmp.po_dtl',
            'deleted_ids' => array_values($ids),
            'jumlah'      => count($logRows),
            'items'       => $logRows,
        ));

        $db->transBegin();

        try {
            // 1. AMBIL docno DARI SALAH SATU DETAIL SEBELUM DIHAPUS
            $docno = '';
            $firstDetail = $builder
                ->select('docno')
                ->whereIn('uniqueidpo', $ids)
                ->get()
                ->getRowArray();

            if ($firstDetail) {
                $docno = $firstDetail['docno'];
            }

            $builder
                ->whereIn('uniqueidpo', $ids)
                ->delete();

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            // 2. RECALCULATE HEADER
            if (!empty($docno)) {
                $this->recalculateHeaderPO($docno);
            }

            $db->transCommit();

            $this->purchaseLogWrite($logDocno, 'D', 'I.P.A.3', $logPayload);

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data PO Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    private function recalculateHeaderPO($docno)
    {
        $db = \Config\Database::connect();
        $builderHeader = $db->table('sc_tmp.po');

        // Ambil idtax dari header
        $poHeader = $builderHeader->select('idtax')->where('docno', $docno)->get()->getRowArray();
        $idtax = $poHeader['idtax'] ?? '';

        // Hitung total DPP (sum nilai dari po_dtl)
        $builderTotalDpp = $db->table('sc_tmp.po_dtl');
        $totalDpp = $builderTotalDpp->select('COALESCE(SUM(nilai), 0) as total_dpp')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $dpp = $totalDpp['total_dpp'] ?? 0;

        // Hitung jumlah pajak
        $jumlahPajak = 0;
        if (!empty($idtax) && trim($idtax) !== 'NON' && $dpp > 0) {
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

        // Hitung total
        $total = $dpp + $jumlahPajak;

        // Update header
        $builderHeader->where('docno', $docno)->update([
            'dpp' => number_format($dpp, 2, '.', ''),
            'jumlahpajak' => number_format($jumlahPajak, 2, '.', ''),
            'total' => number_format($total, 2, '.', ''),
            'updateby' => session('nama'),
            'updatedate' => date('Y-m-d H:i:s')
        ]);
    }


    /* Format angka untuk tampilan grid / view :
       bila seluruh digit desimalnya 0 (mis. 33.333,0000) -> tampil tanpa desimal,
       bila ada digit selain 0 (mis. 33.333,5000) -> tetap 4 digit desimal. */
    private function formatPoNumber($value, $decimals = 4)
    {
        $num = round((float) $value, $decimals);

        if ($decimals > 0 && abs($num - round($num)) < 0.0000001) {
            $decimals = 0;
        }

        return number_format($num, $decimals, '.', ',');
    }


    /* Format angka untuk tampilan grid / view LPB :
       bila seluruh digit desimalnya 0 (mis. 33.333,0000) -> tampil tanpa desimal,
       bila ada digit selain 0 (mis. 33.333,5000) -> tetap 4 digit desimal. */
    private function formatLpbNumber($value, $decimals = 4)
    {
        $num = round((float) $value, $decimals);

        if ($decimals > 0 && abs($num - round($num)) < 0.0000001) {
            $decimals = 0;
        }

        return number_format($num, $decimals, '.', ',');
    }


    /**
     * Baris detail draft PO untuk grid inline (JSON).
     */
    public function list_tmp_po_dtl_grid()
    {
        $rows  = $this->m_purchase->q_po_dtl_temp_grid();
        $items = array();

        foreach ($rows as $row) {
            $items[] = array(
                'idurut'         => (int) $row['idurut'],
                'docno'          => trim((string) ($row['docno'] ?? '')),
                'docnopp'        => trim((string) ($row['docnopp'] ?? '')),
                'idbarang'       => trim((string) ($row['idbarang'] ?? '')),
                'nmbarang'       => trim((string) ($row['nmbarang'] ?? '')),
                'unit'           => trim((string) ($row['unit'] ?? '')),
                'qty'            => (float) ($row['qty'] ?? 0),
                'harga'          => (float) ($row['harga'] ?? 0),
                'nilai'          => (float) ($row['nilai'] ?? 0),
                'nilaikonversi'  => (float) ($row['nilaikonversi'] ?? 0),
                'capexno'        => trim((string) ($row['capexno'] ?? '')),
                'batch'          => trim((string) ($row['batch'] ?? '')),
                'etd'            => $row['etd'] ?? null,
                'etdnotes'       => trim((string) ($row['etdnotes'] ?? '')),
                'uniqueid'       => trim((string) ($row['uniqueid'] ?? '')),
                'uniqueidpo'     => trim((string) ($row['uniqueidpo'] ?? '')),
                'descriptionpo'  => trim((string) ($row['descriptionpo'] ?? '')),
                'descriptionpp'  => trim((string) ($row['descriptionpp'] ?? '')),
                'kurs'           => (float) ($row['kurs'] ?? 0),
                'idtax'          => trim((string) ($row['idtax'] ?? '')),
                'currcode'       => trim((string) ($row['currcode'] ?? '')),
                'multidisc'      => (float) ($row['multidisc'] ?? 0),
                'multidisctype'  => trim((string) ($row['multidisctype'] ?? '')),
                'totaldiscount'  => (float) ($row['totaldiscount'] ?? 0),
                'idhistory_price' => trim((string) ($row['idhistory_price'] ?? '')),
                'status'         => trim((string) ($row['status'] ?? '')),
            );
        }

        return $this->response->setJSON(array('items' => $items));
    }

    /* ==========================================================
     * PINDAH URUTAN DETAIL DRAFT PO (tombol ▲ / ▼)
     * Memakai kolom idurut_view pada sc_tmp.po_dtl (pola Sales Order / PP),
     * tanpa mengubah struktur database.
     * ========================================================== */
    public function movePODetailOrder()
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

        $rowDetail = $this->db->table('sc_tmp.po_dtl')
            ->select('idurut, docno')
            ->where('idurut', $idurut)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if (! $rowDetail) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data detail tidak ditemukan'
            ]);
        }

        $docno = trim((string) $rowDetail['docno']);

        $rowHeader = $this->db->table('sc_tmp.po')
            ->select('status')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if ($rowHeader && in_array(strtoupper(trim((string) $rowHeader['status'])), ['F', 'P'], true)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Dokumen sudah final, urutan tidak dapat diubah'
            ]);
        }

        $this->db->transBegin();

        try {
            $orderRow = $this->m_purchase->get_po_dtl_temp_order($nama);

            $ids = [];
            foreach ($orderRow as $item) {
                $ids[] = (int) $item['idurut'];
            }

            $index = array_search($idurut, $ids, true);

            if ($index === false) {
                $this->db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            $target = ($direction === 'up') ? $index - 1 : $index + 1;

            if ($target < 0 || $target >= count($ids)) {
                $this->db->transRollback();

                return $this->response->setJSON([
                    'status'  => true,
                    'changed' => false,
                    'message' => 'Urutan sudah berada di batas'
                ]);
            }

            // Tukar posisi baris terpilih dengan baris tetangganya
            $swap         = $ids[$index];
            $ids[$index]  = $ids[$target];
            $ids[$target] = $swap;

            // Tulis ulang idurut_view 1..N agar urutan konsisten
            $seq = 1;
            foreach ($ids as $id) {
                $this->db->table('sc_tmp.po_dtl')
                    ->where('idurut', $id)
                    ->where('inputby', $nama)
                    ->update(['idurut_view' => $seq]);

                $seq++;
            }

            $this->db->transCommit();

            return $this->response->setJSON([
                'status'  => true,
                'changed' => true,
                'message' => 'Urutan detail berhasil diubah'
            ]);

        } catch (\Throwable $e) {

            $this->db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    function list_tmp_po_dtl(){
        $docno = trim((string) $this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_po_dtl_temp_view($docno);
        $data = array();
        $no = (int) ($_POST['start'] ?? 0);
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueidpo;
//        $row[] = $lm->uniqueid;
            //$row[] = $lm->idurut;
            //item
            $row[] = $lm->docnopp;
            $row[] = $lm->idbarang;
            $row[] = '<div class="po-cell-ellipsis" title="' .
                htmlspecialchars((string) $lm->nmbarang, ENT_QUOTES) . '">' .
                $lm->nmbarang . '</div>';
            $row[] = '<div class="po-cell-ellipsis po-cell-ellipsis-sm" title="' .
                htmlspecialchars((string) $lm->batch, ENT_QUOTES) . '">' .
                $lm->batch . '</div>';
            $row[] = $lm->capexno;

            // =========================================
            // 🔹 ETD (menggantikan Multi Disc)
            // =========================================
            $etdFormatted = !empty($lm->etd)
                ? date('d-m-Y', strtotime($lm->etd))
                : '';
            $row[] = $etdFormatted;

            // =========================================
            // 🔹 ETD NOTES (menggantikan Total Disc)
            // =========================================
            $row[] = '<div class="po-cell-ellipsis" title="' .
                htmlspecialchars((string) $lm->etdnotes, ENT_QUOTES) . '">' .
                $lm->etdnotes . '</div>';

            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $this->formatPoNumber($lm->qty) . '</div>';
            /*$row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 2, '.', ',') . '</div>';*/
            $row[] = '<div class="ratakanan">'. $this->formatPoNumber($lm->harga) . '</div>';

            // Multi Disc & Total Disc tetap di-comment
//        $multidisctype = trim($lm->multidisctype ?? '');
//        $multidisc = (float) ($lm->multidisc ?? 0);
//        $row[] = '<div class="ratakanan">' .
//            number_format($multidisc, 2, '.', ',') .
//            (
//            $multidisc > 0 &&
//            in_array($multidisctype, ['PERCENT', '%'])
//                ? ' %'
//                : ''
//            ) .
//            '</div>';
//        $row[] = '<div class="ratakanan">'. number_format($lm->totaldiscount, 2, '.', ',') . '</div>';

            $row[] = '<div class="ratakanan text-bold">'. $this->formatPoNumber($lm->nilai) . '</div>';

            // 🔹 Nilai setelah dikonversi ke base currency (IDR)
            $row[] = '<div class="ratakanan">'. $this->formatPoNumber($lm->nilaikonversi) . '</div>';

            $row[] = '<div class="po-cell-ellipsis" title="' .
                htmlspecialchars((string) $lm->descriptionpo, ENT_QUOTES) . '">' .
                $lm->descriptionpo . '</div>';

            $row[] = '<div class="po-cell-ellipsis" title="' .
                htmlspecialchars((string) $lm->descriptionpp, ENT_QUOTES) . '">' .
                $lm->descriptionpp . '</div>';
            $data[] = $row;
        }

        $output = array(
            "draw" => (int) ($_POST['draw'] ?? 1),
            "recordsTotal" => $this->m_purchase->t_po_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_po_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_po_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_po_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->docnopp;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->batch;
            $row[] = $lm->capexno;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 2, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->harga, 2, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 2, '.', ',') . '</div>';
            $row[] = $lm->descriptionpo;
            $row[] = $lm->descriptionpp;
            $data[] = $row;

        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_po_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_po_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntryPO(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(unit, '') = ''  OR qty = '0.00' OR qty = '0' OR COALESCE(nmbarang, '') = '' OR COALESCE(descriptionpo, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_purchase->q_po_master_temp($param);
        $hdrTemp   = $header->getRowArray() ?: [];
        $status    = trim((string) ($hdrTemp['status'] ?? ''));
        $tempDocno = trim((string) ($hdrTemp['docno'] ?? ''));
        $cek = $this->m_purchase->q_po_dtl_temp($paramdtl);
        $cek2 = $this->m_purchase->q_po_dtl_temp($paramdtl2);

        // =====================================================
        // CEK QTY DAN HARGA DETAIL PO
        // =====================================================

        $cekQtyHargaKosong = $this->db
            ->table('sc_tmp.po_dtl')
            ->where('inputby', $nama)
            ->groupStart()
            ->where('qty IS NULL', null, false)
            ->orWhere('qty <=', 0)
            ->orWhere('harga IS NULL', null, false)
            ->orWhere('harga <=', 0)
            ->groupEnd()
            ->countAllResults();



        $builder = $this->db->table('sc_tmp.po');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.P.A.3');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.P.A.3',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/purchase/trans/addPO'));
        } else {
            // Ambil dari request POST
            // $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $docdate   = trim($this->request->getPost('docdate'));
            $senddate   = trim($this->request->getPost('senddate'));
            $jthtempo   = trim($this->request->getPost('jthtempo'));
            $kdsupplier = trim($this->request->getPost('kdsupplier'));
            $nmsupplier = trim($this->request->getPost('nmsupplier'));
            $alamatsupplier   = trim($this->request->getPost('alamatsupplier'));
            $alamatkirim   = trim($this->request->getPost('alamatkirim'));
            $keterangan   = trim($this->request->getPost('keterangan'));
            $currcode   = trim($this->request->getPost('currcode'));
            // $kurs   = trim($this->request->getPost('kurs'));
            // $isinclusive   = trim($this->request->getPost('isinclusive'));
            $idtax   = trim($this->request->getPost('idtax'));
            $syarat   = trim($this->request->getPost('syarat'));
            $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';

            // PAYMENT TYPE & PO LOKAL / IMPORT (char(20), nullable)
            $paymenttype = strtoupper(trim((string) $this->request->getPost('paymenttype')));
            $polokal     = strtoupper(trim((string) $this->request->getPost('polokal')));



            // **BERSIHKAN FORMAT KURS**
            $kurs = trim($this->request->getPost('kurs'));
            $kurs_clean = 0;
            if (!empty($kurs)) {
                $kurs_clean = str_replace(',', '', $kurs);
                // $kurs_clean = str_replace('.', '.', $kurs_clean);
                // $kurs_clean = floatval($kurs_clean);
            }

            // Convert expdate ke format YYYY-MM-DD
            $docdateph = null;
            if (!empty($docdate)) {
                $docdateph = date('Y-m-d', strtotime($docdate));
            }

            $senddateph = null;
            if (!empty($senddate)) {
                $senddateph = date('Y-m-d', strtotime($senddate));
            }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                'docdate'        => $docdateph,
                'senddate'       => $senddateph,
                'jthtempo'       => $jthtempo,
                'kdsupplier'     => strtoupper($kdsupplier),
                'nmsupplier'     => strtoupper($nmsupplier),
                'alamatsupplier' => strtoupper($alamatsupplier),
                'alamatkirim'    => strtoupper($alamatkirim),
                'keterangan'     => strtoupper($keterangan),
                'currcode'       => $currcode,
                'kurs'           => $kurs_clean,
                'isinclusive'    => strtoupper($isinclusive),
                'idtax'          => strtoupper($idtax),
                'syarat'         => strtoupper($syarat)
                // 'pemohon'       => $pemohon (jika masih diperlukan nanti bisa ditambahkan)
            ];

            // PAYMENT TYPE & PO LOKAL / IMPORT (hanya diisi bila nilainya valid)
            if (in_array($paymenttype, ['LC', 'TT', 'CASH', 'GIRO'], true)) {
                $updateHeader['paymenttype'] = $paymenttype;
            }

            if (in_array($polokal, ['LOKAL', 'IMPORT'], true)) {
                $updateHeader['polokal'] = $polokal;
            }

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            $info = array(
                'status' => 'F'
            );
            $builder->where('inputby',$nama);

            /* LOG FINALISASI PO — snapshot dari draft sebelum trigger */
            $logDocno = $tempDocno;

            if ($logDocno === '') {
                $logDocno = $this->purchaseLogDraftDocno('I.P.A.3', $nama);
            }

            $logAction  = ($logDocno !== '' && $this->purchaseLogExists('sc_trx.po', $logDocno)) ? 'U' : 'I';
            $logPayload = $this->purchaseLogSnapshot('I.P.A.3', $logDocno, array(
                'event'       => 'FINALIZE',
                'status_lama' => $status,
                'status_baru' => 'F',
            ));

            // =====================================================
            // VALIDASI QTY DAN HARGA
            // =====================================================

            if ($cekQtyHargaKosong > 0) {

                $this->session->setFlashdata(
                    'error',
                    'Tidak dapat Final Entry. Masih terdapat ' .
                    $cekQtyHargaKosong .
                    ' item dengan Quantity atau Harga kosong / 0.'
                );

                return redirect()->to(
                    base_url('/purchase/trans/addPO')
                );

            } else {

                if ($builder->update($info)) {

                    $this->purchaseLogWrite($logDocno, $logAction, 'I.P.A.3', $logPayload);

                    $paramerror = " and userid='$nama' and modul='I.P.A.3'";

                    $dtlerror = $this->m_trxerror
                        ->q_trxerror($paramerror)
                        ->getRowArray();

                    $count_err = $this->m_trxerror
                        ->q_trxerror($paramerror)
                        ->getNumRows();

                    return redirect()->to(
                        base_url('/purchase/trans/po')
                    );

                } else {

                    $infotrxerror = array(
                        'userid'       => $nama,
                        'errorcode'    => 3,
                        'nomorakhir1'  => $cek->getNumRows(),
                        'nomorakhir2'  => $cek2->getNumRows(),
                        'modul'        => 'I.P.A.3',
                    );

                    $builder_trxerror->insert($infotrxerror);

                    return redirect()->to(
                        base_url('/purchase/trans/addPO')
                    );
                }
            }

        }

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

        $header = $this->m_purchase->q_po_master_temp($param)->getRowArray();
        $cek = $this->m_purchase->q_po_dtl_temp($paramdtl);
        $cek2 = $this->m_purchase->q_po_dtl_temp($paramdtl2);

        if(!$header){
            return redirect()->to(base_url('/purchase/trans/addPO'));
        }

        $status = trim($header['status']);

        /*
        ==========================
        TRX ERROR CLEAN
        ==========================
        */

        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid',$nama)
            ->where('modul','I.P.A.3')
            ->delete();

        if (($status === 'E' && $cek->getNumRows() > 0) || ($cek2->getNumRows() <= 0))
        {
            $builder_trxerror->insert([
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.P.A.3',
            ]);

            return redirect()->to(base_url('/purchase/trans/addPO'));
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
            base_url('/purchase/trans/addUMB')
        );
    }


    /**
     * Deteksi PO Impor dari prefix docno.
     * PO Impor = prefix TEPAT 3 huruf dan berakhiran "I"
     * (contoh: JTI, PTI, JDI, PDI, TCI, JFI, PRI, JCI, PCI, JRI).
     * Prefix 2 huruf seperti "JI " (padding spasi pada kolom char(3)) BUKAN impor.
     */
    private function isPoImpor($docno)
    {
        $prefix = strtoupper(trim(substr(trim((string) $docno), 0, 3)));

        return preg_match('/^[A-Z]{2}I$/', $prefix) === 1;
    }

    function show_po(){
        $module = 'I.P';
        $menu = 'I.P.A.3';
        $table = 'sc_trx.po';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.po');
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/po'));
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

        $title = " Report Purchase Order";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("purchase/trans/api_po/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        // PO Impor memakai template tersendiri (prefix 3 huruf berakhiran "I")
        if ($this->isPoImpor($docno) && is_file(FCPATH . 'assets/mrt/report_po_impor.mrt')) {
            $datamrt =  base_url("assets/mrt/report_po_impor.mrt") ;
        } else {
            $datamrt =  base_url("assets/mrt/report_po.mrt") ;
        }

        /* LOG PRINT PO */
        $this->purchaseLogWrite($docno, 'P', 'I.P.A.3', $this->purchaseLogSnapshot('I.P.A.3', $docno, array(
            'event' => 'PRINT',
        )));
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_po(){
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
        $datamst = $this->m_purchase->q_po_master($param);
        $datadtl = $this->m_purchase->q_po_dtl($param);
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

            // Terbilang: PO impor memakai Bahasa Inggris, selain itu Bahasa Indonesia
            $terbilangNilai = $this->isPoImpor($docno) ? $this->terbilang_en($nilai) : $this->terbilang($nilai);

            $data['total_terbilang'] = strtoupper($terbilangNilai);
            $detail->terbilang      = $data['total_terbilang'];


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



            $detail->namauser = $nama;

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

    /**
     * Penyebut angka Bahasa Inggris untuk bilangan bulat (dipakai terbilang_en).
     */
    function penyebut_en($nilai) {
        $nilai = (int) abs($nilai);

        $satuan = array(
            0 => '', 1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five',
            6 => 'six', 7 => 'seven', 8 => 'eight', 9 => 'nine', 10 => 'ten',
            11 => 'eleven', 12 => 'twelve', 13 => 'thirteen', 14 => 'fourteen',
            15 => 'fifteen', 16 => 'sixteen', 17 => 'seventeen', 18 => 'eighteen',
            19 => 'nineteen'
        );
        $puluhan = array(
            2 => 'twenty', 3 => 'thirty', 4 => 'forty', 5 => 'fifty',
            6 => 'sixty', 7 => 'seventy', 8 => 'eighty', 9 => 'ninety'
        );
        $skala = array('', ' thousand', ' million', ' billion', ' trillion');

        if ($nilai < 20) {
            return $satuan[$nilai];
        }

        if ($nilai < 100) {
            $temp = $puluhan[(int) ($nilai / 10)];
            if ($nilai % 10 > 0) {
                $temp .= '-' . $satuan[$nilai % 10];
            }

            return $temp;
        }

        if ($nilai < 1000) {
            $temp = $satuan[(int) ($nilai / 100)] . ' hundred';
            if ($nilai % 100 > 0) {
                $temp .= ' and ' . $this->penyebut_en($nilai % 100);
            }

            return $temp;
        }

        // pecah per kelompok 3 digit
        $grup = array();
        $sisa = $nilai;
        $i    = 0;

        while ($sisa > 0) {
            $grup[$i] = $sisa % 1000;
            $sisa     = (int) ($sisa / 1000);
            $i++;
        }

        $bagian = array();

        for ($i = count($grup) - 1; $i >= 0; $i--) {
            if ($grup[$i] == 0) {
                continue;
            }

            $bagian[] = trim($this->penyebut_en($grup[$i]) . $skala[$i]);
        }

        return implode(' ', $bagian);
    }

    /**
     * Terbilang Bahasa Inggris (untuk PO impor).
     * Contoh: 1234.56 => ONE THOUSAND TWO HUNDRED AND THIRTY-FOUR POINT FIVE SIX
     */
    function terbilang_en($nilai) {
        $nilai = floatval($nilai);

        $integer = floor($nilai);
        $decimal = $nilai - $integer;

        $hasil = ($integer == 0) ? 'zero' : trim($this->penyebut_en($integer));

        // Handle decimal (point)
        if ($decimal > 0) {
            $decimalStr = substr(strstr(number_format($nilai, 2, '.', ''), '.'), 1);
            $angka = array(
                '0' => 'zero', '1' => 'one', '2' => 'two', '3' => 'three', '4' => 'four',
                '5' => 'five', '6' => 'six', '7' => 'seven', '8' => 'eight', '9' => 'nine'
            );

            $hasil .= " point";

            for ($i = 0; $i < strlen($decimalStr); $i++) {
                $hasil .= " " . $angka[$decimalStr[$i]];
            }
        }

        return strtoupper($hasil);
    }









    // =================================== PO ===========================================


    public function voidpo()
    {
        $data['title']="Void PO";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.4'; $versirelease='I.P.A.4/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.4'";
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
        $dtl = $this->m_purchase->q_voidpo_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('purchase/trans/clearEntryVoidPO');
            $urlnext = base_url('purchase/trans/addVoidPO');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.P.A.4';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $data['pendingCount'] = (int) $this->m_purchase->count_pending_voidpo_apprv();
        $data['openPending']  = strtolower(trim((string) $this->request->getGet('tab'))) === 'pending';
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/voidpo/v_list_voidpo',$data);
    }

    function detailVoidPO()
    {
        /* Penambahan Squence */
        $data['title']="Detail Void PO";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('purchase/trans/voidpo'));
        }
        $kodemenu='I.P.A.4'; $versirelease='I.P.A.4/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.4'";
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
        $data['dtldata'] = $this->m_purchase->q_voidpo_master($param)->getRowArray();

        /* ===== AKSES HAPUS: a_delete + status F + inputby = login ===== */
        $aksesHapus = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), 'I.P.A.4')->getRowArray();
        $data['canDelete'] = !empty($aksesHapus)
            && trim((string) ($aksesHapus['a_delete'] ?? '')) === 't'
            && strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))) === 'F'
            && trim((string) ($data['dtldata']['inputby'] ?? '')) === $nama;

        /* ====== NAMA CABANG & STATUS (read only) ====== */
        $cabangId = isset($data['dtldata']['cabang']) ? trim((string) $data['dtldata']['cabang']) : '';

        $dtlbranchjob = $this->m_global->q_branchjob(" and idbranch=" . $this->db->escape($cabangId))->getRowArray();
        $data['nmbranch'] = isset($dtlbranchjob['nmbranch']) ? trim($dtlbranchjob['nmbranch']) : $cabangId;

        $statusCode = isset($data['dtldata']['status']) ? strtoupper(trim((string) $data['dtldata']['status'])) : '';

        $dtlstatus = $this->db->table('sc_mst.trxtype')
            ->select('uraian')
            ->where('kdtrx', $statusCode)
            ->where('jenistrx', 'I.P.A.3')
            ->get()
            ->getRowArray();

        $data['statusCode'] = $statusCode;
        $data['statusText'] = isset($dtlstatus['uraian']) ? trim($dtlstatus['uraian']) : $statusCode;

        /* ====== BARIS DETAIL (sc_trx.voidpo_dtl) ====== */
        $data['dtldetail'] = $this->db->query(
            "SELECT idurut,
                    TRIM(COALESCE(docnopo, ''))   AS docnopo,
                    TRIM(COALESCE(idbarang, ''))  AS idbarang,
                    TRIM(COALESCE(nmbarang, ''))  AS nmbarang,
                    TRIM(COALESCE(capexno, ''))   AS capexno,
                    TRIM(COALESCE(unit, ''))      AS unit,
                    COALESCE(qty, 0)              AS qty,
                    COALESCE(harga, 0)            AS harga,
                    COALESCE(nilai, 0)            AS nilai,
                    COALESCE(descriptionpo, '')   AS description,
                    TRIM(COALESCE(status, ''))    AS status
               FROM sc_trx.voidpo_dtl
              WHERE TRIM(docno) = TRIM(?)
              ORDER BY idurut",
            [$decoded_docno]
        )->getResultArray();

        return $this->template->render('purchase/voidpo/v_detail_voidpo',$data);
    }

    function list_voidpo(){
        $list = $this->m_purchase->get_t_front_voidpo_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.4';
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


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && $status != "REVISION/EDITING" && $status != "APPROVED") {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updateVoidPO') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This Void PO : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Void PO 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailVoidPO') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail Void PO 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_voidpo') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print Void PO : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print Void PO 
                </a>';
            }


            /* ===== APPROVE / DISAPPROVE (mode O = ajukan PP outstanding) ===== */
            $voidmodeRow = strtoupper(trim((string) ($lm->voidmode ?? 'N')));
            $statusRaw   = strtoupper(trim((string) ($lm->status ?? '')));

            if ($statusRaw === 'F' && $voidmodeRow === 'O') {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-check-circle"></i> Approve</a>';
            }

            if ($statusRaw === 'A' && $voidmodeRow === 'A') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Disapprove</a>';
            }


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
                'd-m-Y',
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


            $row[] = $lm->kdsupplier;
            $row[] = $lm->nmsupplier;
            $row[] = $lm->alamatsupplier;
            $row[] = $lm->nmkota;
            $row[] = $lm->currcode;
            // $row[] = date(
            //     'd-m-Y',
            //     strtotime(trim($lm->senddate))
            // );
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

            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;
            $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_voidpo_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_voidpo_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function list_voidpo_apprv(){
        $list = $this->m_purchase->get_t_front_voidpo_apprv_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.4';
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
            $statusRaw   = strtoupper(trim((string) ($lm->status ?? '')));
            $voidmodeRow = strtoupper(trim((string) ($lm->voidmode ?? 'N')));

            /* checkbox approve (approver + outstanding F/mode O) */
            $chkCell = '<div class="text-center"><input type="checkbox" disabled></div>';
            if ($canApprove && $statusRaw === 'F' && $voidmodeRow === 'O') {
                $chkCell = '<div class="text-center"><input type="checkbox" class="row-approve" value="'
                    . htmlspecialchars($docno, ENT_QUOTES) . '" data-status="F"></div>';
            }

            /* ikon mata detail */
            $eyeCell = '';
            if ($canView) {
                $dq = chr(34);
                $eyeHref = base_url('purchase/trans/detailVoidPO') . '/?id=' . $docnoHex . '&docno=' . $docnoHex;
                $eyeCell = '<div class=' . $dq . 'text-center' . $dq . '>'
                    . '<a class=' . $dq . 'btn-detail-eye' . $dq
                    . ' href=' . $dq . $eyeHref . $dq
                    . ' title=' . $dq . 'Detail Void PO' . $dq . '>'
                    . '<i class=' . $dq . 'fa fa-eye' . $dq . '></i></a></div>';
            }


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && $status != "REVISION/EDITING" && $status != "APPROVED") {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updateVoidPO') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This Void PO : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Void PO 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailVoidPO') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail Void PO 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_voidpo') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print Void PO : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print Void PO 
                </a>';
            }


            if (trim($status) !== 'APPROVED' && trim($status) !== 'REVISION/EDITING') {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
                        <i class="fa fa-check-circle"></i> Approve</a>';
            }

            if (trim($status) == 'APPROVED') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Disapprove</a>';
            }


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

            $row[] = $chkCell;
            $row[] = $no;
            $row[] = $eyeCell;

            $row[] = $lm->docno;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );

            $docdate  = trim($lm->docdate);
            $jthtempo = (int) $lm->jthtempo;

            if (!empty($docdate)) {

                $date = new \DateTime(trim($lm->docdate));
                $date->modify("+{$jthtempo} days");

                $jatuhTempo = $date->format('d/m/Y');

            } else {
                $jatuhTempo = '';
            }

            /* kolom disamakan dengan grid list_voidpo */
            $row[] = $lm->kdsupplier;
            $row[] = $lm->nmsupplier;
            $row[] = trim((string) ($lm->alamatsplr ?? ''));
            $row[] = trim((string) ($lm->nmkota ?? ''));
            $row[] = trim((string) ($lm->currcode ?? ''));
            $row[] = $jatuhTempo;
            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;
            $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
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
            // $row[] = $lm->alamatsupplier;
            // $row[] = $lm->nmkota;



            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_voidpo_apprv_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_voidpo_apprv_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntryVoidPO()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_purchase->q_voidpo_master_temp($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('purchase/trans/voidpo'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('purchase/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logDraft = trim((string) ($dtl->getRowArray()['docno'] ?? ''));
        $builder = $this->db->table('sc_tmp.voidpo');
        $builder_dtl = $this->db->table('sc_tmp.voidpo_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $logPayload = $this->purchaseLogSnapshot('I.P.A.4', $logDraft, array(
                'event'       => 'CLEAR_DRAFT',
                'status_lama' => $status,
                'status_baru' => 'DELETED',
            ));
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            $this->purchaseLogWrite($logDraft, 'D', 'I.P.A.4', $logPayload);
            return redirect()->to(base_url('purchase/trans/voidpo'));
        } else if ($status==='E') {
            $logPayload = $this->purchaseLogSnapshot('I.P.A.4', $logDraft, array(
                'event'       => 'CLEAR_EDIT',
                'status_lama' => $status,
                'status_baru' => 'C',
            ));
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $this->purchaseLogWrite($logDraft, 'C', 'I.P.A.4', $logPayload);
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('purchase/trans/voidpo'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('purchase/trans/voidpo'));
        }

    }

    function addVoidPO()
    {
        /* Penambahan Squence */
        $data['title']="Input VoidPO";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.4'; $versirelease='I.P.A.4/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.P.A.4'";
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
        $data['mst'] = $this->m_purchase->q_voidpo_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/voidpo'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_purchase->q_voidpo_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/voidpo/v_add_voidpo',$data);
    }


    public function getBranchInfoVoidPO()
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
        $prefix = trim($konfigurasiUmum[0]['voidpo']) ?? '';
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

    public function getNextSuffixVoidPO()
    {
        $prefix      = ($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $prefix = trim($prefix);

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.voidpo')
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

    public function initVoidPOHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = $this->normalizeDocno($this->request->getPost('docno'));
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

        $builder = $this->db->table('sc_tmp.voidpo');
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

        /* LOG INPUT HEADER */
        $this->purchaseLogWrite($docno, 'I', 'I.P.A.4', $this->purchaseLogSnapshot('I.P.A.4', $docno, array(
            'event' => 'INPUT_HEADER',
        )));

        return $this->response->setJSON([
            'success' => true,
            'reload'  => true   // ⬅ PENTING
        ]);
    }



    public function saveVoidPODetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = $this->normalizeDocno($this->request->getPost('docno'));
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

        $builderPO = $db->table('sc_trx.po');
        $poData = $builderPO
            ->select('currcode, kurs, idtax, isinclusive')
            ->where('docno', $docnopo)
            ->get()
            ->getRowArray();

        // Jika data PO tidak ditemukan, beri response error
        if (!$poData) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => "Data PO dengan nomor {$docnopo} tidak ditemukan"
            ]);
        }

        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.voidpo');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;
        // Untuk pengambilan data dari POST

        if ($exists == 0) {
            $currcode   = $poData['currcode'] ?? '';
            $kurs       = $poData['kurs'] ?? 0;
            $idtax      = $poData['idtax'] ?? '';
            $isinclusive = strtoupper(trim($poData['isinclusive'] ?? 'NO'));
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
                'idtax'         => strtoupper($idtax),
                'currcode'      => strtoupper($currcode),
                'kurs'          => $kurs ?? 1,                                     // ← Dari PO
                'keterangan'    => strtoupper($this->request->getPost('keterangan')),
                'status'    => 'E',
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.voidpo_dtl');
        $insertCount = 0;
        $message = '';

        // CEK MODE: ADD atau EDIT
        if (!empty($idurut)) {
            $uniqueid = $this->request->getPost('uniqueid'); // HAPUS strtoupper, biarkan apa adanya
            // =====================================================
            // MODE EDIT - UPDATE DATA
            // =====================================================
            $qty         = $this->request->getPost('qty');
            // $qtybonus    = $this->request->getPost('qtybonus') ?: 0;
            $harga       = $this->request->getPost('harga') ?: 0;
            // $multidisc   = $this->request->getPost('multidisc') ?: 0;
            $nilai       = $this->request->getPost('nilai') ?: 0;
            // $descriptionpo = strtoupper($this->request->getPost('descriptionpo'));

            // =====================================================
            // VALIDASI QTY TERHADAP SISA QTY PO (untuk VOID PO)
            // =====================================================
            $poDetail = $db->query("
                SELECT
                    qty,
                    COALESCE(qtylpb, 0)  AS qtylpb,
                    COALESCE(qtyvoid, 0) AS qtyvoid,
                    (qty - COALESCE(qtylpb, 0) - COALESCE(qtyvoid, 0)) AS sisa_qty
                FROM sc_trx.po_dtl
                WHERE TRIM(uniqueid) = ?
            ", [$uniqueid])->getRow();

            if (!$poDetail) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data PO tidak ditemukan'
                ]);
            }

            // Sisa yang bisa di-void = sisa_qty dari PO
            // (qtyvoid sudah realtime dari trigger Void PO final)
            $sisaTersedia = $poDetail->sisa_qty;

            if ($qty > $sisaTersedia) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Qty void (' . $qty . ') melebihi sisa qty PO yang bisa di-void (' . $sisaTersedia . ')'
                ]);
            }


            // Ambil kurs dari header PO
            $voidpoHeader = $builderHeader->select('kurs, idtax')
                ->where('inputby', $nama)
                ->where('docno', $docno)
                ->get()->getRowArray();
            $kurs = $voidpoHeader['kurs'] ?? 0;
            $idtax = $voidpoHeader['idtax'] ?? '';

            // Hitung nilaikonversi = nilai * kurs
            $nilaikonversi = $nilai * $kurs;

            // Hitung nilaipajak berdasarkan idtax
            $nilaipajak = 0;
            if (!empty($idtax) && trim($idtax) !== 'NON' && $nilai > 0) {
                // Ambil detail tax dari sc_mst.tax_dtl
                $builderTaxDtl = $db->table('sc_mst.tax_dtl');
                $taxDetails = $builderTaxDtl->select('percentation')
                    ->where('idtax', $idtax)
                    ->get()
                    ->getResultArray();

                $totalPersentase = 0;
                foreach ($taxDetails as $tax) {
                    $persentase = $tax['percentation'] ?? 0;
                    $totalPersentase += $persentase;
                }

                // Hitung nilaipajak = nilai + (nilai * totalPersentase / 100)
                // $nilaipajak = $nilai + ($nilai * $totalPersentase / 100);
                $nilaipajak = $nilai * $totalPersentase / 100;
            } else {
                // Jika NON pajak, nilaipajak sama dengan nilai
                $nilaipajak = $nilai;
            }

            $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('uniqueid', $uniqueid)->update([
                    'qty'          => $qty,
                    // 'qtybonus'     => $qtybonus,
                    'harga'        => $harga,
                    // 'multidisc'    => $multidisc,
                    'nilai'        => $nilai,
                    'nilaikonversi' => $nilaikonversi,
                    'nilaipajak'   => $nilaipajak,
                    // 'descriptionpo' => $descriptionpo,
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
                    *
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
                $qtyVoidSaatIni = 0;

                $existingVoid = $db->query("
                    SELECT qty 
                    FROM sc_tmp.voidpo_dtl 
                    WHERE
                    uniqueid = ?
                ", [$row->uniqueid])->getRow();

                if ($existingVoid) {
                    $qtyVoidSaatIni = $existingVoid->qty;
                }

                $sisaQty = $row->qty - ($row->qtylpb + $row->qtyvoid - $qtyVoidSaatIni);


                // Jika sisa quantity <= 0, skip item ini
                if ($sisaQty <= 0) {
                    continue; // Lewati item ini
                }

                $duplicate = $builderDetail
                    ->where('docno', $docno)
                    ->where('uniqueid', $row->uniqueid)
                    ->countAllResults();

                if ($duplicate == 0) {
                    $builderDetail->insert([
                        'docno'         => $docno,
                        'docnopo'       => $docnopo,
                        'idbarang'      => $row->idbarang,
                        'capexno'      => $row->capexno,
                        'uniqueid'      => $row->uniqueid,
                        'nmbarang'      => $row->nmbarang,
                        'unit'          => $row->unit,
                        'qty'           => $sisaQty,
                        'harga'         => $row->harga, // Default 0 untuk new insert
                        'nilai'         => $this->voidpoNormalizeDppFromPo($row), // DPP net (hindari PPN dobel)
                        'nilaipajak'    => $row->nilaipajak,
                        'nilaikonversi' => $row->nilaikonversi,
                        'currcode'         => $row->currcode,
                        'kurs'          => $row->kurs,
                        'idtax'         => $row->idtax,
                        // 'qtybonus'      => 0, // Default 0 untuk new insert
                        // 'multidisc'     => 0, // Default 0 untuk new insert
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

        $voidpoHeader = $builderHeader->select('idtax')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()->getRowArray();
        $idtax = $voidpoHeader['idtax'] ?? '';

        // Hitung total DPP (sum nilai dari po_dtl)
        $builderTotalDpp = $db->table('sc_tmp.voidpo_dtl');
        $totalDpp = $builderTotalDpp->select('COALESCE(SUM(nilai), 0) as total_dpp')
            ->where('docno', $docno)
            ->where('inputby', $nama)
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

        // Update header Void PO
        $builderHeader->where('docno', $docno)->where('inputby', $nama)->update([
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
    /**
     * Normalisasi DPP detail PO untuk Void PO.
     * Data lama/import dapat menyimpan nilai gross (DPP + PPN),
     * sehingga PPN akan dobel bila nilai disalin apa adanya.
     */
    private function voidpoNormalizeDppFromPo($row): float
    {
        $nilai = (float) ($row->nilai ?? 0);
        $pajak = (float) ($row->nilaipajak ?? 0);
        $konv  = (float) ($row->nilaikonversi ?? 0);

        if ($pajak > 0 && $konv > 0
            && abs($nilai - ($konv + $pajak)) <= 0.01) {
            return $nilai - $pajak;
        }

        return $nilai;
    }



    public function updateStatusVoidPO()
    {
        $nama   = trim((string) $this->session->get('nama'));
        $docno  = trim((string) $this->request->getPost('docno'));
        $status = strtoupper(trim((string) $this->request->getPost('status')));

        if ($docno === '' || $status === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter tidak lengkap'
            ]);
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $modeExpr = $this->voidpoHasVoidmode()
                ? "UPPER(BTRIM(COALESCE(voidmode, 'N')))"
                : "'N'";

            $hdr = $db->query(
                "SELECT BTRIM(docno) AS docno,
                        UPPER(BTRIM(status)) AS status,
                        {$modeExpr} AS voidmode
                   FROM sc_trx.voidpo
                  WHERE BTRIM(docno) = BTRIM(?)
                  FOR UPDATE",
                [$docno]
            )->getRowArray();

            if (!$hdr) {
                throw new \RuntimeException('Dokumen Void PO tidak ditemukan.');
            }

            /* IZIN APPROVAL: A (approve) / D / F (disapprove) wajib a_approve1 */
            if (in_array($status, ['A', 'D', 'F'], true)) {
                $akses = $this->m_role
                    ->detail_user_akses(trim((string) $this->session->get('roleid')), 'I.P.A.4')
                    ->getRowArray();

                if (empty($akses) || trim((string) ($akses['a_approve1'] ?? '')) !== 't') {
                    throw new \RuntimeException('Anda tidak memiliki hak approve untuk Void PO.');
                }
            }

            $newMode = $hdr['voidmode'];

            if ($status === 'A' && $hdr['status'] === 'F' && $hdr['voidmode'] === 'O') {
                /* APPROVE mode O -> rilis komitmen PP (qtypo turun) */
                $this->releasePpCommitmentForVoidPO($docno);
                $newMode = 'A';
            } elseif (in_array($status, ['D', 'F', 'C'], true) && $hdr['voidmode'] === 'A') {
                /* DISAPPROVE -> kembalikan komitmen PP (qtypo naik) */
                $this->restorePpCommitmentForVoidPO($docno);
                $newMode = 'R';
            }

            $upd = ['status' => $status];
            if ($this->voidpoHasVoidmode()) {
                $upd['voidmode'] = $newMode;
            }

            $db->table('sc_trx.voidpo')
                ->where('docno', $docno)
                ->update($upd);

            $db->transCommit();

            $act = ['A' => 'APPROVE', 'D' => 'REJECT', 'F' => 'REJECT', 'C' => 'CANCEL'][$status] ?? 'UPDATE';
            $this->logVoidPoStatus($docno, $act, $nama);

            return $this->response->setJSON(['success' => true]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'updateStatusVoidPO [' . $docno . ']: ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Cek ketersediaan kolom sc_trx.voidpo.voidmode (fitur Void PO 2 skema).
     * Jika belum di-ALTER, aplikasi tetap berjalan seperti sebelumnya.
     */
    private function voidpoHasVoidmode(): bool
    {
        static $has = null;

        if ($has !== null) {
            return $has;
        }

        try {
            $has = (bool) $this->db->query(
                "SELECT 1
                   FROM information_schema.columns
                  WHERE table_schema = 'sc_trx'
                    AND table_name = 'voidpo'
                    AND column_name = 'voidmode'
                  LIMIT 1"
            )->getRowArray();
        } catch (\Throwable $e) {
            $has = false;
        }

        return $has;
    }

    /**
     * Ekspresi SUM qty PO final yang masih memakai PP.
     * Qty PO yang sudah di-void DAN disetujui (status A + voidmode A) dikurangkan,
     * sehingga PP kembali tersedia untuk ditarik PO baru. Void yang masih pending
     * (F/O) atau ditolak (R) tetap dihitung sebagai pemakaian.
     */
    private function ppPoUsedExpr(string $alias = 'pod'): string
    {
        if (! $this->voidpoHasVoidmode()) {
            return "SUM({$alias}.qty)";
        }

        return "SUM(GREATEST({$alias}.qty - COALESCE((
                    SELECT SUM(vd.qty)
                      FROM sc_trx.voidpo_dtl vd
                      JOIN sc_trx.voidpo v ON BTRIM(v.docno) = BTRIM(vd.docno)
                     WHERE BTRIM(vd.docnopo) = BTRIM({$alias}.docno)
                       AND BTRIM(vd.uniqueid) = BTRIM({$alias}.uniqueid)
                       AND UPPER(BTRIM(v.status)) = 'A'
                       AND UPPER(BTRIM(COALESCE(v.voidmode, 'N'))) = 'A'
                ), 0), 0))";
    }

    /**
     * Rilis komitmen PP untuk Void PO mode O yang disetujui.
     * qtypo dikurangi sebesar qty baris void (per uniqueid), status dihitung ulang.
     */
    private function releasePpCommitmentForVoidPO(string $docno): void
    {
        $this->db->query(
            "UPDATE sc_trx.pp_dtl d
                SET qtypo  = GREATEST(0, COALESCE(d.qtypo, 0) - x.qty_used),
                    status = CASE
                                 WHEN d.qty = GREATEST(0, COALESCE(d.qtypo, 0) - x.qty_used) THEN 'PO'
                                 ELSE 'F'
                             END
               FROM (
                    SELECT uniqueid, SUM(COALESCE(qty, 0)) AS qty_used
                      FROM sc_trx.voidpo_dtl
                     WHERE BTRIM(docno) = BTRIM(?)
                       AND uniqueid IS NOT NULL
                       AND BTRIM(uniqueid) <> ''
                     GROUP BY uniqueid
               ) x
              WHERE d.uniqueid = x.uniqueid",
            [$docno]
        );

        $this->refreshPpStatusForVoidPO($docno);
    }

    /**
     * Kembalikan komitmen PP (dipakai saat disapprove / hapus / batal void / edit).
     */
    private function restorePpCommitmentForVoidPO(string $docno): void
    {
        $this->db->query(
            "UPDATE sc_trx.pp_dtl d
                SET qtypo  = GREATEST(0, COALESCE(d.qtypo, 0) + x.qty_used),
                    status = CASE
                                 WHEN d.qty = GREATEST(0, COALESCE(d.qtypo, 0) + x.qty_used) THEN 'PO'
                                 ELSE 'F'
                             END
               FROM (
                    SELECT uniqueid, SUM(COALESCE(qty, 0)) AS qty_used
                      FROM sc_trx.voidpo_dtl
                     WHERE BTRIM(docno) = BTRIM(?)
                       AND uniqueid IS NOT NULL
                       AND BTRIM(uniqueid) <> ''
                     GROUP BY uniqueid
               ) x
              WHERE d.uniqueid = x.uniqueid",
            [$docno]
        );

        $this->refreshPpStatusForVoidPO($docno);
    }

    /**
     * Hitung ulang status header PP setelah qtypo berubah.
     */
    private function refreshPpStatusForVoidPO(string $docno): void
    {
        $this->db->query(
            "UPDATE sc_trx.pp p
                SET status = CASE
                    WHEN EXISTS (SELECT 1 FROM sc_trx.pp_dtl d
                                  WHERE BTRIM(d.docno) = BTRIM(p.docno)
                                    AND COALESCE(d.qtypo, 0) > 0) THEN 'PO'
                    WHEN EXISTS (SELECT 1 FROM sc_trx.pp_dtl d
                                  WHERE BTRIM(d.docno) = BTRIM(p.docno)
                                    AND UPPER(BTRIM(d.status)) = 'VP') THEN 'VP'
                    ELSE 'P'
                END
              WHERE BTRIM(p.docno) IN (
                    SELECT DISTINCT BTRIM(d.docno)
                      FROM sc_trx.pp_dtl d
                      JOIN (
                            SELECT uniqueid
                              FROM sc_trx.voidpo_dtl
                             WHERE BTRIM(docno) = BTRIM(?)
                               AND uniqueid IS NOT NULL
                               AND BTRIM(uniqueid) <> ''
                             GROUP BY uniqueid
                      ) x ON d.uniqueid = x.uniqueid
              )",
            [$docno]
        );
    }

    /**
     * Log status Void PO ke sc_log.logtrans (1 kode aksi + snapshot dokumen).
     */
    private function logVoidPoStatus(string $docno, string $action, string $nama): void
    {
        try {
            $ip = '';

            if (class_exists('\\App\\Libraries\\Fiky_encryption')) {
                $enc = new \App\Libraries\Fiky_encryption();
                $ip  = (string) $enc->getUserIP();
            }

            $event = strtoupper(trim((string) $action));
            $code  = array(
                'APPROVE'  => 'A',
                'APPROVED' => 'A',
                'REJECT'   => 'R',
                'CANCEL'   => 'C',
                'DELETE'   => 'D',
            );

            $code = $code[$event] ?? ($event !== '' ? substr($event, 0, 1) : 'U');

            $this->purchaseLogWrite($docno, $code, 'I.P.A.4', $this->purchaseLogSnapshot('I.P.A.4', $docno, array(
                'event'    => $event,
                'log_user' => trim((string) $nama),
            )));
        } catch (\Throwable $e) {
            log_message('error', 'logVoidPoStatus [' . $docno . ']: ' . $e->getMessage());
        }
    }




    /** Jumlah Void PO outstanding untuk badge tab "Belum Approve". */
    public function count_voidpo_apprv()
    {
        echo json_encode(['count' => (int) $this->m_purchase->count_pending_voidpo_apprv()]);
    }

    /** Approve banyak Void PO sekaligus (outstanding F + mode O). */
    public function approveMultiVoidPO()
    {
        $docnos = $this->request->getPost('docnos');
        $nama   = trim((string) $this->session->get('nama'));

        if (! is_array($docnos) || empty($docnos)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada dokumen yang dipilih']);
        }

        $akses = $this->m_role
            ->detail_user_akses(trim((string) $this->session->get('roleid')), 'I.P.A.4')
            ->getRowArray();

        if (empty($akses) || trim((string) ($akses['a_approve1'] ?? '')) !== 't') {
            return $this->response->setJSON(['success' => false, 'message' => 'Anda tidak berhak melakukan approval Void PO.']);
        }

        if (! $this->voidpoHasVoidmode()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Kolom voidmode belum tersedia. Jalankan alter_voidpo_voidmode.sql terlebih dahulu.',
            ]);
        }

        $db       = $this->db;
        $approved = array();
        $failed   = array();

        foreach ($docnos as $docnoRaw) {
            $docno = trim((string) $docnoRaw);

            if ($docno === '') {
                continue;
            }

            $db->transBegin();

            try {
                $hdr = $db->query(
                    "SELECT BTRIM(docno) AS docno,
                            UPPER(BTRIM(status)) AS status,
                            UPPER(BTRIM(COALESCE(voidmode, 'N'))) AS voidmode
                       FROM sc_trx.voidpo
                      WHERE BTRIM(docno) = BTRIM(?)
                      FOR UPDATE",
                    [$docno]
                )->getRowArray();

                if (! $hdr) {
                    throw new \RuntimeException('Dokumen Void PO ' . $docno . ' tidak ditemukan.');
                }

                if ($hdr['status'] !== 'F' || $hdr['voidmode'] !== 'O') {
                    throw new \RuntimeException('Dokumen ' . $docno . ' bukan outstanding approval (status F / mode O).');
                }

                /* rilis komitmen PP lalu set APPROVED (mode A) */
                $this->releasePpCommitmentForVoidPO($docno);

                $db->table('sc_trx.voidpo')
                    ->where('docno', $docno)
                    ->update(['status' => 'A', 'voidmode' => 'A']);

                $db->transCommit();

                $this->logVoidPoStatus($docno, 'APPROVE', $nama);

                $approved[] = $docno;
            } catch (\Throwable $e) {
                $db->transRollback();

                $failed[] = array('docno' => $docno, 'message' => $e->getMessage());
            }
        }

        return $this->response->setJSON(array(
            'success'        => true,
            'approved'       => $approved,
            'failed'         => $failed,
            'count_approved' => count($approved),
            'count_failed'   => count($failed),
        ));
    }

    function updateVoidPO()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_purchase->q_voidpo_master($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/voidpo'));
        }

        if ($status === 'F' || $status === 'P') {
            /* ===== MODE VOID PO saat edit =====
               A (sudah approve) -> komitmen PP dikembalikan lalu mode direset
               O -> mode direset (user pilih ulang saat simpan final)
               N -> tetap N                                        */
            $voidmode = 'N';
            if ($this->voidpoHasVoidmode()) {
                $modeRow  = $this->db->query(
                    "SELECT UPPER(BTRIM(COALESCE(voidmode, 'N'))) AS voidmode
                       FROM sc_trx.voidpo
                      WHERE BTRIM(docno) = BTRIM(?)",
                    [$docno]
                )->getRowArray();
                $voidmode = $modeRow['voidmode'] ?? 'N';
            }

            if ($voidmode === 'A') {
                $this->restorePpCommitmentForVoidPO($docno);
            }

            $info = array(
                'status'   => 'E',
            );
            if ($this->voidpoHasVoidmode()) {
                $info['voidmode'] = 'N';
            }
            $logPayload = $this->purchaseLogSnapshot('I.P.A.4', $docno, array(
                'event'       => 'OPEN_EDIT',
                'status_lama' => $status,
                'status_baru' => 'E',
            ));
            $builder = $this->db->table('sc_trx.voidpo');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);
            $this->purchaseLogWrite($docno, 'E', 'I.P.A.4', $logPayload);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('purchase/trans/addVoidPO'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('purchase/trans/voidpo'));
        }
    }

    function showing_voidpotrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_purchase->q_voidpo_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_voidpotemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_purchase->q_voidpo_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_voidpo_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_purchase->q_voidpo_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_voidpo_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.voidpo_dtl')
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

    public function delete_voidpo_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.voidpo_dtl');
        $nama    = trim($this->session->get('nama'));

        $ids = $request->getPost('ids');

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

            // ======================================
            // AMBIL DOCNO DARI DETAIL
            // ======================================
            $rows = $builder
                ->select('docno')
                ->whereIn('idurut', $ids)
                ->get()
                ->getResultArray();

            if (empty($rows)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            // karena Anda yakin semua docno sama
            $docno = $rows[0]['docno'];

            // OPTIONAL VALIDATION (lebih aman)
            foreach ($rows as $r) {
                if ($r['docno'] !== $docno) {
                    $db->transRollback();
                    return $this->response->setJSON([
                        'status'  => false,
                        'message' => 'Docno tidak konsisten'
                    ]);
                }
            }

            /* Snapshot baris yang akan dihapus (log DELETE_DETAIL) */
            $logRows    = $this->purchaseLogRowsByIds('sc_tmp.voidpo_dtl', 'idurut', $ids);
            $logPayload = $this->purchaseLogSnapshot('I.P.A.4', $docno, array(
                'event'       => 'DELETE_DETAIL',
                'table'       => 'sc_tmp.voidpo_dtl',
                'deleted_ids' => array_values($ids),
                'jumlah'      => count($logRows),
                'items'       => $logRows,
            ));


            // ======================================
            // DELETE DETAIL
            // ======================================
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

            // ======================================
            // RECALCULATE HEADER
            // ======================================
            $builderHeader = $db->table('sc_tmp.voidpo');

            $voidpoHeader = $builderHeader
                ->select('idtax')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            $idtax = $voidpoHeader['idtax'] ?? '';

            $builderTotalDpp = $db->table('sc_tmp.voidpo_dtl');
            $totalDpp = $builderTotalDpp
                ->select('COALESCE(SUM(nilai), 0) as total_dpp')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            $dpp = $totalDpp['total_dpp'] ?? 0;

            $jumlahPajak = 0;

            if (!empty($idtax) && trim($idtax) !== 'NON' && $dpp > 0) {

                $builderTaxDtl = $db->table('sc_mst.tax_dtl');
                $taxDetails = $builderTaxDtl
                    ->select('percentation')
                    ->where('idtax', $idtax)
                    ->get()
                    ->getResultArray();

                foreach ($taxDetails as $tax) {
                    $persentase = $tax['percentation'] ?? 0;
                    $jumlahPajak += $dpp * ($persentase / 100);
                }
            }

            $total = $dpp + $jumlahPajak;

            $builderHeader
                ->where('docno', $docno)
                ->update([
                    'dpp'         => number_format($dpp, 2, '.', ''),
                    'jumlahpajak' => number_format($jumlahPajak, 2, '.', ''),
                    'total'       => number_format($total, 2, '.', ''),
                    'updateby'    => $nama,
                    'updatedate'  => date('Y-m-d H:i:s')
                ]);

            $db->transCommit();
            $this->purchaseLogWrite($docno, 'D', 'I.P.A.4', $logPayload);



            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data PO Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    function list_tmp_voidpo_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_voidpo_dtl_temp_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->docnopo;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->capexno;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->harga, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 0, '.', ',') . '% </div>';
            $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 0, '.', ',') . '</div>';
            // $row[] = $lm->descriptionpo;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_voidpo_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_voidpo_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Baris detail draft Void PO untuk grid inline (JSON).
     */
    public function list_tmp_voidpo_dtl_grid()
    {
        $rows  = $this->m_purchase->q_voidpo_dtl_temp_grid();
        $items = array();

        foreach ($rows as $row) {
            $items[] = array(
                'idurut'      => (int) $row['idurut'],
                'docno'       => trim((string) ($row['docno'] ?? '')),
                'docnopo'     => trim((string) ($row['docnopo'] ?? '')),
                'idbarang'    => trim((string) ($row['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($row['nmbarang'] ?? '')),
                'uniqueid'    => trim((string) ($row['uniqueid'] ?? '')),
                'capexno'     => trim((string) ($row['capexno'] ?? '')),
                'unit'        => trim((string) ($row['unit'] ?? '')),
                'qty'         => (float) ($row['qty'] ?? 0),
                'harga'       => (float) ($row['harga'] ?? 0),
                'nilai'       => (float) ($row['nilai'] ?? 0),
                'description' => trim((string) ($row['description'] ?? '')),
            );
        }

        return $this->response->setJSON(array('items' => $items));
    }

    function list_trx_voidpo_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_voidpo_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->docnopo;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->capexno;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->harga, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 0, '.', ',') . '</div>';
            // $row[] = $lm->descriptionpo;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;

        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_voidpo_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_voidpo_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntryVoidPO(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(unit, '') = ''  OR qty = '0.00' OR qty = '0' OR COALESCE(nmbarang, '') = '' OR COALESCE(descriptionpo, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_purchase->q_voidpo_master_temp($param);
        $hdrTemp   = $header->getRowArray();
        $status    = trim((string) ($hdrTemp['status'] ?? ''));
        $tempDocno = trim((string) ($hdrTemp['docno'] ?? ''));
        $cek = $this->m_purchase->q_voidpo_dtl_temp($paramdtl);
        $cek2 = $this->m_purchase->q_voidpo_dtl_temp($paramdtl2);


        $builder = $this->db->table('sc_tmp.voidpo');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.P.A.4');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.P.A.4',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/purchase/trans/addVoidPO'));
        } else {
            // Ambil dari request POST
            // $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $docdate   = trim($this->request->getPost('docdate'));
            // $senddate   = trim($this->request->getPost('senddate'));
            $jthtempo   = trim($this->request->getPost('jthtempo'));
            $kdsupplier   = trim($this->request->getPost('kdsupplier'));
            $alamatsupplier   = trim($this->request->getPost('alamatsupplier'));
            // $alamatkirim   = trim($this->request->getPost('alamatkirim'));
            $keterangan   = trim($this->request->getPost('keterangan'));
            $currcode   = trim($this->request->getPost('currcode'));
            // $kurs   = trim($this->request->getPost('kurs'));
            // $isinclusive   = trim($this->request->getPost('isinclusive'));
            $idtax   = trim($this->request->getPost('idtax'));
            // $syarat   = trim($this->request->getPost('syarat'));
            $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';



            // **BERSIHKAN FORMAT KURS**
            $kurs = trim($this->request->getPost('kurs'));
            $kurs_clean = 0;
            if (!empty($kurs)) {
                $kurs_clean = str_replace(',', '', $kurs);
                // $kurs_clean = str_replace('.', '.', $kurs_clean);
                // $kurs_clean = floatval($kurs_clean);
            }

            // Convert expdate ke format YYYY-MM-DD
            $docdateph = null;
            if (!empty($docdate)) {
                $docdateph = date('Y-m-d', strtotime($docdate));
            }

            // $senddateph = null;
            // if (!empty($senddate)) {
            //     $senddateph = date('Y-m-d', strtotime(str_replace('-', '/', $senddate)));
            // }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                'docdate'        => $docdateph,
                // 'senddate'       => $senddateph,
                'jthtempo'       => $jthtempo,
                'kdsupplier'     => strtoupper($kdsupplier),
                'alamatsupplier' => strtoupper($alamatsupplier),
                // 'alamatkirim'    => strtoupper($alamatkirim),
                'keterangan'     => strtoupper($keterangan),
                'currcode'       => $currcode,
                'kurs'           => $kurs_clean,
                'isinclusive'    => strtoupper($isinclusive),
                'idtax'          => strtoupper($idtax)
                // 'syarat'         => strtoupper($syarat)
                // 'pemohon'       => $pemohon (jika masih diperlukan nanti bisa ditambahkan)
            ];

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            $info = array(
                'status' => 'F'
            );
            $builder->where('inputby',$nama);

            /* LOG FINALISASI VOID PO — snapshot dari draft sebelum trigger */
            $logDocno = $tempDocno;

            if ($logDocno === '') {
                $logDocno = $this->purchaseLogDraftDocno('I.P.A.4', $nama);
            }

            $logAction  = ($logDocno !== '' && $this->purchaseLogExists('sc_trx.voidpo', $logDocno)) ? 'U' : 'I';
            $logPayload = $this->purchaseLogSnapshot('I.P.A.4', $logDocno, array(
                'event'       => 'FINALIZE',
                'status_lama' => $status,
                'status_baru' => 'F',
            ));

            if ($builder->update($info)) {

                $this->purchaseLogWrite($logDocno, $logAction, 'I.P.A.4', $logPayload);

                /* ===== MODE VOID PO =====
                   N = void permanen (default)
                   O = ajukan PP outstanding (menunggu approval) */
                $voidmode = strtoupper(trim((string) $this->request->getPost('voidmode')));
                if ($voidmode !== 'O') {
                    $voidmode = 'N';
                }

                if ($tempDocno !== '' && $this->voidpoHasVoidmode()) {
                    $this->db->table('sc_trx.voidpo')
                        ->where('docno', $tempDocno)
                        ->update(['voidmode' => $voidmode]);
                }

                $paramerror=" and userid='$nama' and modul='I.P.A.4'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/purchase/trans/voidpo'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.P.A.4',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/purchase/trans/addVoidPO'));
            }



        }

    }


    function show_voidpo(){
        $module = 'I.P';
        $menu = 'I.P.A.4';
        $table = 'sc_trx.voidpo';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.voidpo');
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/voidpo'));
        }
        // $builder = $builder
        //     ->where('docno', $docno)
        //     ->update([
        //         'status'=> 'P',
        //         'printby' => $nama,
        //         'printdate' => date('Y-m-d H:i:s')
        //     ]);


        $enc_docno = $this->fiky_encryption->sealed($docno);

        //$enc_docdate= $this->fiky_encryption->sealed($docdate);
        // $enc_idlocation = $this->fiky_encryption->sealed($idlocation);
        // $enc_idgroup = $this->fiky_encryption->sealed($idgroup);
        // $enc_formheader = $this->fiky_encryption->sealed($formheader);

        $title = " Report Void Purchase Order";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("purchase/trans/api_voidpo/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_voidpo.mrt") ;

        /* LOG PRINT VOID PO */
        $this->purchaseLogWrite($docno, 'P', 'I.P.A.4', $this->purchaseLogSnapshot('I.P.A.4', $docno, array(
            'event' => 'PRINT',
        )));
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_voidpo(){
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
        $datamst = $this->m_purchase->q_voidpo_master($param);
        $datadtl = $this->m_purchase->q_voidpo_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {

            $detail->namauser = $nama;
            $kdsupplier = trim($detail->kdsupplier);

            $supplier = $this->db->query("
                SELECT nmsupplier 
                FROM sc_mst.mstsupplier 
                WHERE TRIM(kdsupplier) = ?
                LIMIT 1
            ", [$kdsupplier])->getRow();

            // 🔹 Set ke object detail
            $detail->nmsupplierdata = $supplier->nmsupplier ?? '';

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




    // =================================== UMB ===========================================


    public function umb()
    {
        $data['title']="Uang Muka Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.5'; $versirelease='I.P.A.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.5'";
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
        $dtl = $this->m_purchase->q_umb_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('purchase/trans/clearEntryUMB');
            $urlnext = base_url('purchase/trans/addUMB');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.P.A.5';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/umb/v_list_umb',$data);
    }

    function detailUMB()
    {
        /* Penambahan Squence */
        $data['title']="Detail Uang Muka Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('purchase/trans/umb'));
        }
        $kodemenu='I.P.A.5'; $versirelease='I.P.A.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.5'";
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
        $data['dtldata'] = $this->m_purchase->q_umb_master($param)->getRowArray();
        return $this->template->render('purchase/umb/v_detail_umb',$data);
    }

    function list_umb(){
        $list = $this->m_purchase->get_t_front_umb_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.5';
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


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && $status != "REVISION/EDITING" && $status != "APPROVED") {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updateUMB') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This Uang Muka Pembelian : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Uang Muka Pembelian 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailUMB') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail Uang Muka Pembelian 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_po') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print Uang Muka Pembelian : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print Uang Muka Pembelian 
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
                'd-m-Y',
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

            $row[] = $lm->kdsupplier;
            $row[] = $lm->nmsupplier;
            $row[] = $lm->alamatsupplier;
            $row[] = $lm->nmkota;
            $row[] = $lm->currcode;
            // $row[] = date(
            //     'd-m-Y',
            //     strtotime(trim($lm->senddate))
            // );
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
            $row[] = $lm->dk;
            $row[] = '<div class="ratakanan">'. number_format($lm->dpp, 0, '.', ',') . '</div>';
            $row[] = $lm->keterangan;

            $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = $lm->nmbranch;


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_umb_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_umb_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function clearEntryUMB()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_purchase->q_umb_master_temp($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('purchase/trans/po'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('purchase/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logDraft = trim((string) ($dtl->getRowArray()['docno'] ?? ''));
        $builder = $this->db->table('sc_tmp.umb');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $logPayload = $this->purchaseLogSnapshot('I.P.A.5', $logDraft, array(
                'event'       => 'CLEAR_DRAFT',
                'status_lama' => $status,
                'status_baru' => 'DELETED',
            ));
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            $this->purchaseLogWrite($logDraft, 'D', 'I.P.A.5', $logPayload);
            return redirect()->to(base_url('purchase/trans/umb'));
        } else if ($status==='E') {
            $logPayload = $this->purchaseLogSnapshot('I.P.A.5', $logDraft, array(
                'event'       => 'CLEAR_EDIT',
                'status_lama' => $status,
                'status_baru' => 'C',
            ));
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $this->purchaseLogWrite($logDraft, 'C', 'I.P.A.5', $logPayload);
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('purchase/trans/umb'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('purchase/trans/umb'));
        }

    }

    function addUMB()
    {
        /* Penambahan Squence */
        $data['title']="Input Uang Muka Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.5'; $versirelease='I.P.A.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.P.A.5'";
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
        $data['mst'] = $this->m_purchase->q_umb_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/umb'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_purchase->q_umb_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/umb/v_add_umb',$data);
    }


    public function getBranchInfoUMB()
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
            ->getResultArray();

        $logindate = $this->session->get('logindate'); // dd-mm-yyyy
        $infix = date('ym', strtotime($logindate));
        // Karena hanya 1 row, ambil index ke-0
        $prefix = trim($konfigurasiUmum[0]['umb']) ?? '';
        $currcode = $konfigurasiUmum[0]['currcode'] ?? '';
        $idtax = $konfigurasiUmum[0]['idtax'] ?? '';

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix,
            'logindate' => $logindate,
            'prefix'        => $prefix,
            'konfigurasi_umum' => $konfigurasiUmum,
            'currcode'      => $currcode,
            'idtax'         => $idtax
        ]);
    }

    public function getNextSuffixUMB()
    {
        $prefix      = ($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $prefix = trim($prefix);

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.umb')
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

    public function initUMBHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = $this->normalizeDocno($this->request->getPost('docno'));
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

        $builder = $this->db->table('sc_tmp.umb');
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

        /* LOG INPUT HEADER */
        $this->purchaseLogWrite($docno, 'I', 'I.P.A.5', $this->purchaseLogSnapshot('I.P.A.5', $docno, array(
            'event' => 'INPUT_HEADER',
        )));

        return $this->response->setJSON([
            'success' => true,
            'reload'  => true   // ⬅ PENTING
        ]);
    }



    public function saveUMBDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = $this->normalizeDocno($this->request->getPost('docno'));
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
        $builderHeader = $db->table('sc_tmp.umb');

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

        $builderDetail = $db->table('sc_tmp.umb_dtl');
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

        $umbHeader = $builderHeader->select('idtax')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()->getRowArray();
        $idtax = $umbHeader['idtax'] ?? '';

        // Hitung total DPP (sum nilai dari po_dtl)
        $builderTotalDpp = $db->table('sc_tmp.umb_dtl');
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

        // Update header UMB
        $builderHeader->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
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


    public function updateStatusUMB()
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
        $builder = $db->table('sc_trx.umb');
        $builder->where('docno', $docno);
        /*tambahan sultan*/
        $info = array('status' => $status);
        $update = $builder->update($info);

        // Map status ke action (1 huruf)
        $action = '';
        switch ($status) {
            case 'C': $action = 'C'; break;  // CANCEL
            default:
                $action = 'U';  // default update
        }

        if ($update) {
            // ===============================
            // LOG MENGGUNAKAN FUNGSI HELPER
            // ===============================
            $this->purchaseLogWrite($docno, $action, 'I.P.A.5', $this->purchaseLogSnapshot('I.P.A.5', $docno, array(
                'event'       => 'STATUS',
                'status_baru' => $status,
            )));

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal update status'
            ]);
        }
    }



    function updateUMB()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_purchase->q_umb_master($param)->getRowArray();
        $status = trim($dtl['status']);


        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/umb'));
        }

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $logPayload = $this->purchaseLogSnapshot('I.P.A.5', $docno, array(
                'event'       => 'OPEN_EDIT',
                'status_lama' => $status,
                'status_baru' => 'E',
            ));
            $builder = $this->db->table('sc_trx.umb');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);
            $this->purchaseLogWrite($docno, 'E', 'I.P.A.5', $logPayload);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('purchase/trans/addUMB'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('purchase/trans/umb'));
        }
    }

    function showing_umbtrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_purchase->q_umb_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_umbtemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby = '$nama'";
        $data = $this->m_purchase->q_umb_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_umb_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_purchase->q_umb_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }


    function finalEntryUMB() {
        $nama = trim($this->session->get('nama'));
        $docno = trim($this->request->getPost('docno'));

        // Hapus data error sebelumnya
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.P.A.5');
        $builder_trxerror->delete();

        if ($docno === '') {
            // Insert error jika docno kosong
            $infotrxerror = [
                'userid' => $nama,
                'errorcode' => 3,
                'modul' => 'I.P.A.5',
            ];
            $builder_trxerror->insert($infotrxerror);
            return redirect()->to(base_url('/purchase/trans/addUMB'));
        }

        // Ambil semua data dari POST
        $cabang = trim($this->request->getPost('cabang'));
        $docdate = trim($this->request->getPost('docdate'));
        $dk = strtoupper($this->request->getPost('dk'));
        $prkarap = strtoupper($this->request->getPost('prkarap'));
        $kdsupplier = strtoupper($this->request->getPost('kdsupplier'));
        $alamatsupplier = strtoupper($this->request->getPost('alamatsupplier'));
        $keterangan = strtoupper($this->request->getPost('keterangan'));
        $currcode = strtoupper($this->request->getPost('currcode'));
        $idtax = strtoupper($this->request->getPost('idtax'));
        $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';

        // Bersihkan format angka
        $kurs_clean = $this->cleanNumber($this->request->getPost('kurs'));
        $dpp_clean = $this->cleanNumber($this->request->getPost('dpp'));
        $jumlahpajak_clean = $this->cleanNumber($this->request->getPost('jumlahpajak'));
        $total_clean = $this->cleanNumber($this->request->getPost('total'));

        // Convert date
        $docdateph = !empty($docdate) ? date('Y-m-d', strtotime($docdate)) : null;

        // **CEK APAKAH DATA SUDAH ADA**
        $existingData = $this->db->table('sc_tmp.umb')
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $builder = $this->db->table('sc_tmp.umb');

        if ($existingData) {
            // **UPDATE DATA YANG SUDAH ADA**
            $updateHeader = [
                'docdate' => $docdateph,
                'dk' => $dk,
                'prkarap' => $prkarap,
                'kdsupplier' => strtoupper($kdsupplier),
                'alamatsupplier' => strtoupper($alamatsupplier),
                'currcode' => $currcode,
                'kurs' => $kurs_clean,
                'dpp' => $dpp_clean,
                'jumlahpajak' => $jumlahpajak_clean,
                'total' => $total_clean,
                'isinclusive' => $isinclusive,
                'idtax' => strtoupper($idtax),
                'keterangan' => strtoupper($keterangan) // Hanya 1 kali
            ];

            $builder->where('inputby', $nama)
                ->where('docno', $docno)
                ->update($updateHeader);
        } else {
            // **INSERT DATA BARU**
            $insertHeader = [
                'docno' => $docno,
                'cabang' => $cabang,
                'docdate' => $docdateph,
                'dk' => $dk,
                'prkarap' => $prkarap,
                'kdsupplier' => strtoupper($kdsupplier),
                'alamatsupplier' => strtoupper($alamatsupplier),
                'currcode' => $currcode,
                'kurs' => $kurs_clean,
                'dpp' => $dpp_clean,
                'jumlahpajak' => $jumlahpajak_clean,
                'total' => $total_clean,
                'isinclusive' => $isinclusive,
                'idtax' => strtoupper($idtax),
                'keterangan' => strtoupper($keterangan),
                'inputby' => $nama,
                'inputdate' => date('Y-m-d H:i:s'),
                'status' => 'E' // Status awal E
            ];

            $builder->insert($insertHeader);
        }

        // **UPDATE STATUS MENJADI F** (untuk trigger)
        /* LOG FINALISASI UMB — snapshot dari draft sebelum trigger */
        $logDocno   = trim((string) $docno);
        $logAction  = ($logDocno !== '' && $this->purchaseLogExists('sc_trx.umb', $logDocno)) ? 'U' : 'I';
        $logPayload = $this->purchaseLogSnapshot('I.P.A.5', $logDocno, array(
            'event'       => 'FINALIZE',
            'status_baru' => 'F',
        ));

        $updateStatus = $builder
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->update(['status' => 'F']);

        if ($updateStatus) {
            // Berhasil update status
            $this->purchaseLogWrite($logDocno, $logAction, 'I.P.A.5', $logPayload);
            $paramerror=" and userid='$nama' and modul='I.P.A.5'";
            $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
            $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

            // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

            return redirect()->to(base_url('/purchase/trans/umb'));
        } else {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                // 'nomorakhir1' => $cek->getNumRows(),
                // 'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.P.A.5',
            );
            $builder_trxerror->insert($infotrxerror);
            return redirect()->to(base_url('/purchase/trans/addUMB'));
        }
    }


    private function cleanNumber($value) {
        if (empty($value)) return 0;
        return str_replace(',', '', $value);
    }

    function show_umb(){
        $module = 'I.P';
        $menu = 'I.P.A.5';
        $table = 'sc_trx.umb';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.umb');
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/po'));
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

        $title = " Report Uang Muka Pembelian";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("purchase/trans/api_umb/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_umb.mrt") ;

        /* LOG PRINT UMB */
        $this->purchaseLogWrite($docno, 'P', 'I.P.A.5', $this->purchaseLogSnapshot('I.P.A.5', $docno, array(
            'event' => 'PRINT',
        )));
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_umb(){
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
        $datamst = $this->m_purchase->q_umb_master($param);
        $datadtl = $this->m_purchase->q_umb_dtl($param);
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








    // =================================== LPB ===========================================


    public function lpb()
    {
        $data['title']="Penerimaan Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.6'; $versirelease='I.P.A.6/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.6'";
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
        $dtl = $this->m_purchase->q_lpb_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('purchase/trans/clearEntryLPB');
            $urlnext = base_url('purchase/trans/addLPB');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.P.A.6';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);

        /* Tarik data LPB/GRNREC ke sc_trx.ap_hd setiap halaman LPB dibuka.
           Pola sama dengan Arap::daftar_hutang() pada menu Daftar Hutang.
           Prosedur sp_ap_sync_lpb() idempotent (advisory lock +
           ON CONFLICT source_doctype+source_docno), sehingga data hutang
           tidak pernah dobel walau halaman dibuka berulang. */
        $data['sync_state'] = $this->_sync_ap_lpb_on_open();

        return $this->template->render('purchase/lpb/v_list_lpb',$data);
    }

    /**
     * Panggil sc_trx.sp_ap_sync_lpb() SETIAP kali halaman LPB dibuka.
     *
     * - Tanpa throttle: pemanggilan tidak dibatasi per session.
     * - Idempotent: prosedur memakai advisory lock + ON CONFLICT
     *   (source_doctype, source_docno) => tidak ada baris ap_hd ganda.
     * - Kegagalan sinkronisasi tidak boleh menggagalkan halaman LPB;
     *   status dikirim ke view untuk ditampilkan sebagai peringatan.
     *
     * @return string ok|error
     */
    private function _sync_ap_lpb_on_open()
    {
        try {
            $this->m_arap->call_ap_sync_lpb();

            return 'ok';
        } catch (\Throwable $e) {
            log_message('error', 'sp_ap_sync_lpb (LPB): {message}', array('message' => $e->getMessage()));

            return 'error';
        }
    }

    function detailLPB()
    {
        /* Penambahan Squence */
        $data['title']="Detail Penerimaan Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('purchase/trans/lpb'));
        }
        $kodemenu='I.P.A.6'; $versirelease='I.P.A.6/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.6'";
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
        $data['dtldata'] = $this->m_purchase->q_lpb_master($param)->getRowArray();

        /* ====== NAMA CABANG & STATUS (read only) ====== */
        $cabangId = isset($data['dtldata']['cabang']) ? trim((string) $data['dtldata']['cabang']) : '';

        $dtlbranchjob = $this->m_global->q_branchjob(" and idbranch=" . $this->db->escape($cabangId))->getRowArray();
        $data['nmbranch'] = isset($dtlbranchjob['nmbranch']) ? trim($dtlbranchjob['nmbranch']) : $cabangId;

        $statusCode = isset($data['dtldata']['status']) ? strtoupper(trim((string) $data['dtldata']['status'])) : '';
        $data['statusCode'] = $statusCode;
        $data['statusText'] = $statusCode;

        /* ====== BARIS DETAIL (sc_trx.lpb_dtl) ====== */
        // kolom idurut_view berasal dari patch DB (lpb_patch01_numeric4.sql)
        $orderDetail = $this->hasColumn('sc_trx.lpb_dtl', 'idurut_view')
            ? 'COALESCE(idurut_view, idurut), idurut'
            : 'idurut';

        $data['dtldetail'] = $this->db->query(
            "SELECT idurut,
                    TRIM(COALESCE(docnopo, ''))    AS docnopo,
                    TRIM(COALESCE(idbarang, ''))   AS idbarang,
                    TRIM(COALESCE(nmbarang, ''))   AS nmbarang,
                    TRIM(COALESCE(capexno, ''))    AS capexno,
                    TRIM(COALESCE(idgudang, ''))   AS idgudang,
                    TRIM(COALESCE(batch, ''))      AS batch,
                    etd,
                    COALESCE(etdnotes, '')         AS etdnotes,
                    TRIM(COALESCE(unit, ''))       AS unit,
                    COALESCE(qty, 0)               AS qty,
                    COALESCE(harga, 0)             AS harga,
                    COALESCE(nilai, 0)             AS nilai,
                    COALESCE(nilaikonversi, 0)     AS nilaikonversi,
                    COALESCE(descriptionpo, '')    AS descriptionpo,
                    COALESCE(descriptionpp, '')    AS descriptionpp,
                    TRIM(COALESCE(idprincipal, '')) AS idprincipal,
                    TRIM(COALESCE(status, ''))     AS status
               FROM sc_trx.lpb_dtl
              WHERE TRIM(docno) = TRIM(?)
              ORDER BY " . $orderDetail,
            [$decoded_docno]
        )->getResultArray();

        return $this->template->render('purchase/lpb/v_detail_lpb',$data);
    }

    function list_lpb(){
        $list = $this->m_purchase->get_t_front_lpb_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.6';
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


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate  && trim($lm->inputby) == $nama && $status == "FINAL USER") {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updateLPB') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This Penerimaan Pembelian : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Penerimaan Pembelian 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailLPB') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail Penerimaan Pembelian 
                </a>';
            }

            if($canPrint && ($status == "FINAL USER" || $status == "CETAK/PRINT")){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_lpb') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Preview Penerimaan Pembelian : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Preview Penerimaan Pembelian 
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
                'd-m-Y',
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


            $row[] = $lm->kdsupplier;
            $row[] = $lm->nmsupplier;
            $row[] = $lm->alamatsupplier;
            $row[] = $lm->nmkota;
            $row[] = $lm->currcode;
            // $row[] = date(
            //     'd-m-Y',
            //     strtotime(trim($lm->senddate))
            // );
            $docdate  = trim($lm->docdate);
            $jthtempo = (int) $lm->jthtempo;

            if (!empty($docdate)) {

                $date = new \DateTime(trim($lm->docdate));
                $date->modify("+{$jthtempo} days");

                $jatuhTempo = $date->format('d-m-Y');

            } else {
                $jatuhTempo = '';
            }

            $row[] = $jatuhTempo;

            $row[] = $lm->keterangan;
//            $row[] = $lm->nofaktur;
//            $row[] = $lm->nosj;

            $row[] = $lm->nmbranch;
            $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_lpb_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_lpb_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function list_lpb_apprv(){
        $list = $this->m_purchase->get_t_front_lpb_apprv_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.6';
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


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && $status != "REVISION/EDITING" && $status != "APPROVED") {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updateLPB') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This LPB : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update LPB 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailLPB') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail LPB 
                </a>';
            }

            if($canPrint && $status != "REVISION/EDITING"){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_lpb') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print LPB : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print LPB 
                </a>';
            }


            if (trim($status) !== 'APPROVED' && trim($status) !== 'REVISION/EDITING') {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
                        <i class="fa fa-check-circle"></i> Approve</a>';
            }

            if (trim($status) == 'APPROVED') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Disapprove</a>';
            }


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
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );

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
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->senddate))
            );
            $row[] = $lm->keterangan;
            $row[] = $lm->kdsupplier;
            $row[] = $lm->nmsupplier;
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
            // $row[] = $lm->alamatsupplier;
            // $row[] = $lm->nmkota;



            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_lpb_apprv_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_lpb_apprv_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntryLPB()
    {
        $nama = trim($this->session->get('nama'));

        $param = " AND COALESCE(inputby,'') = '$nama'";

        $dtl = $this->m_purchase->q_lpb_master_temp($param);

        // =====================================================
        // JIKA TIDAK ADA DATA / ROW LANGSUNG KEMBALI KE LPB
        // =====================================================
        if (!$dtl || $dtl->getNumRows() == 0) {
            return redirect()->to(base_url('purchase/trans/lpb'));
        }

        $row = $dtl->getRowArray();

        // JIKA DOCNO ATAU DATA TIDAK ADA
        if (empty($row) || empty(trim($row['docno'] ?? ''))) {
            return redirect()->to(base_url('purchase/trans/lpb'));
        }

        $status = trim($row['status'] ?? '');
        $logDraft = trim((string) ($row['docno'] ?? ''));

        $builder = $this->db->table('sc_tmp.lpb');
        $builder_dtl = $this->db->table('sc_tmp.lpb_dtl');

        if ($status === 'I') {

            $logPayload = $this->purchaseLogSnapshot('I.P.A.6', $logDraft, array(
                'event'       => 'CLEAR_DRAFT',
                'status_lama' => $status,
                'status_baru' => 'DELETED',
            ));

            $builder
                ->where('inputby', $nama)
                ->delete();

            $builder_dtl
                ->where('inputby', $nama)
                ->delete();

            $this->purchaseLogWrite($logDraft, 'D', 'I.P.A.6', $logPayload);

            return redirect()->to(base_url('purchase/trans/lpb'));

        } elseif ($status === 'E') {

            $logPayload = $this->purchaseLogSnapshot('I.P.A.6', $logDraft, array(
                'event'       => 'CLEAR_EDIT',
                'status_lama' => $status,
                'status_baru' => 'C',
            ));

            $builder->where('inputby', $nama);

            if ($builder->update([
                'status' => 'C'
            ])) {

                $this->purchaseLogWrite($logDraft, 'C', 'I.P.A.6', $logPayload);

                return redirect()->to(base_url('purchase/trans/lpb'));

            } else {

                return redirect()->to(base_url('purchase/trans/lpb'));

            }

        }

        return redirect()->to(base_url('purchase/trans/lpb'));
    }

    function addLPB()
    {
        /* Penambahan Squence */
        $data['title']="Input Penerimaan Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.6'; $versirelease='I.P.A.6/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.P.A.6'";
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
        $data['mst'] = $this->m_purchase->q_lpb_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        /* informasi periode login untuk validasi tanggal dokumen (view + JS) */
        $data['periodeTutup'] = ($dtlPeriode && strtoupper(trim((string) ($dtlPeriode['flagproses'] ?? ''))) === 'TUTUP');
        $data['periodeInfo']  = [
            'periode'    => trim((string) ($dtlPeriode['periode'] ?? $periode)),
            'keterangan' => trim((string) ($dtlPeriode['keterangan'] ?? '')),
        ];


        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/lpb'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_purchase->q_lpb_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/lpb/v_add_lpb',$data);
    }


    public function getBranchInfoLPB()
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
        $prefix = trim($konfigurasiUmum[0]['lpb']) ?? '';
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

    public function getNextSuffixLPB()
    {
        $prefix      = ($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $prefix = trim($prefix);

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.lpb')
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

    public function initLPBHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = $this->normalizeDocno($this->request->getPost('docno'));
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

        $builder = $this->db->table('sc_tmp.lpb');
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
            'status'     => 'E',
            'inputby'    => $nama,
            'inputdate'  => date('Y-m-d H:i:s')
        ]);

        /* LOG INPUT HEADER */
        $this->purchaseLogWrite($docno, 'I', 'I.P.A.6', $this->purchaseLogSnapshot('I.P.A.6', $docno, array(
            'event' => 'INPUT_HEADER',
        )));

        return $this->response->setJSON([
            'success' => true,
            'reload'  => true   // ⬅ PENTING
        ]);
    }



    public function saveLPBDetail()
    {
        $nama    = trim($this->session->get('nama'));
        $docno   = $this->normalizeDocno($this->request->getPost('docno') ?? '');
        $docnopo = strtoupper(trim($this->request->getPost('docnopo') ?? ''));
        $idurut  = $this->request->getPost('idurut');

        // PAYMENT TYPE (char(20), nullable) : hanya nilai yang dikenal
        $paymenttype = strtoupper(trim((string) $this->request->getPost('paymenttype')));
        $paymenttype = in_array($paymenttype, ['LC', 'TT', 'CASH', 'GIRO'], true) ? $paymenttype : null;

        // PO LOKAL / IMPORT (char(20), nullable) : hanya nilai yang dikenal
        $polokal = strtoupper(trim((string) $this->request->getPost('polokal')));
        $polokal = in_array($polokal, ['LOKAL', 'IMPORT'], true) ? $polokal : null;

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak boleh kosong'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $modeEdit = !empty($idurut);

        $poData = null;
        if (!$modeEdit) {
            $poData = $db->table('sc_trx.po')
                ->select('currcode, kurs, idtax, isinclusive, keterangan, paymenttype, polokal')
                ->where('docno', $docnopo)
                ->get()
                ->getRowArray();

            if (!$poData) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => "Data PO dengan nomor {$docnopo} tidak ditemukan"
                ]);
            }
        }

        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.lpb');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        if ($exists == 0) {
            $currcode    = $poData['currcode']   ?? '';
            $kurs        = $poData['kurs']       ?? 0;
            $idtax       = $poData['idtax']      ?? '';
            $isinclusive = strtoupper(trim($poData['isinclusive'] ?? 'NO'));
            $isinclusive = ($isinclusive === 'YES') ? 'YES' : 'NO';

            // 🔧 Keterangan header LPB: pakai isian user, kalau kosong
            //    ikut keterangan header PO (hasil Tarik Data PO Detail)
            $keteranganHeader = trim((string) $this->request->getPost('keterangan'));
            if ($keteranganHeader === '' && !empty($poData['keterangan'])) {
                $keteranganHeader = trim((string) $poData['keterangan']);
            }

            // 🔧 Payment Type & PO Lokal / Import : pakai isian user, kalau
            //    kosong ikut header PO (kolom sc_trx.po)
            if ($paymenttype === null) {
                $paymenttype = strtoupper(trim((string) ($poData['paymenttype'] ?? '')));
                $paymenttype = in_array($paymenttype, ['LC', 'TT', 'CASH', 'GIRO'], true) ? $paymenttype : null;
            }

            if ($polokal === null) {
                $polokal = strtoupper(trim((string) ($poData['polokal'] ?? '')));
                $polokal = in_array($polokal, ['LOKAL', 'IMPORT'], true) ? $polokal : null;
            }

            $db->table('sc_tmp.lpb')->insert([
                'docno'          => $docno,
                'cabang'         => $this->request->getPost('cabang'),
                'docdate'        => date('Y-m-d', strtotime(trim($this->request->getPost('docdate')))),
                'jthtempo'       => $this->request->getPost('jthtempo'),
                'isinclusive'    => $isinclusive,
                'kdsupplier'     => strtoupper($this->request->getPost('kdsupplier')),
                'nmsupplier'     => strtoupper($this->request->getPost('nmsupplier')),
                'alamatsupplier' => strtoupper($this->request->getPost('alamatsupplier')),
                'idtax'          => strtoupper($idtax),
                'biayavol'       => $this->request->getPost('biayavol')  ?? 0,
                'biayavol2'      => $this->request->getPost('biayavol2') ?? 0,
                'nosj'           => strtoupper($this->request->getPost('nosj')),
                'nofaktur'       => strtoupper($this->request->getPost('nofaktur')),
                'currcode'       => strtoupper($currcode),
                'kurs'           => $kurs ?: 1,
                'paymenttype'    => $paymenttype,
                'polokal'        => $polokal,
                'keterangan'     => strtoupper($keteranganHeader),
                'pemohon'        => strtoupper($this->request->getPost('pemohon') ?? $nama),
                'status'         => 'E',
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        } else {
            // header sudah ada : simpan perubahan Payment Type & PO Lokal / Import
            $updateTmpHeader = [];

            if ($paymenttype !== null) {
                $updateTmpHeader['paymenttype'] = $paymenttype;
            }

            if ($polokal !== null) {
                $updateTmpHeader['polokal'] = $polokal;
            }

            if (!empty($updateTmpHeader)) {
                $db->table('sc_tmp.lpb')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($updateTmpHeader);
            }
        }

        $insertCount = 0;
        $message     = '';

        // =====================================================
        // MODE EDIT
        // =====================================================
        if ($modeEdit) {

            $idurutEdit = (int) $idurut;

            if ($idurutEdit <= 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID detail (idurut) tidak valid'
                ]);
            }

            // =====================================================
            // AMBIL BARIS DETAIL YANG AKAN DIUBAH
            // Hanya baris milik dokumen ini & milik user login
            // =====================================================
            $detailRow = $db->table('sc_tmp.lpb_dtl')
                ->select('uniqueid')
                ->where('idurut', $idurutEdit)
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            if (!$detailRow) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data detail tidak ditemukan pada dokumen ' . $docno
                ]);
            }

            // 🔧 FIX: uniqueid diambil dari database (di-TRIM),
            //         tidak pernah ditempel apa adanya ke dalam string SQL
            $uniqueid = trim((string) ($detailRow['uniqueid'] ?? ''));

            if ($uniqueid === '') {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Uniqueid PO pada detail ini kosong, hapus lalu input ulang detail'
                ]);
            }

            // ---- Input post
            $qty       = (float) ($this->request->getPost('qty')       ?? 0);
            $harga     = (float) ($this->request->getPost('harga')     ?? 0);
            $qtybonus  = (float) ($this->request->getPost('qtybonus')  ?? 0);
            $multidisc = (float) ($this->request->getPost('multidisc') ?? 0);
            $volitem   = (float) ($this->request->getPost('volitem')   ?? 0);
            $biaya     = (float) ($this->request->getPost('biaya')     ?? 0);
            $biaya2    = (float) ($this->request->getPost('biaya2')    ?? 0);

            $descriptionpo = strtoupper($this->request->getPost('descriptionpo') ?? '');
            $idprincipal   = strtoupper(trim($this->request->getPost('idprincipal') ?? ''));
            $idgudang      = strtoupper($this->request->getPost('idgudang') ?? '');

            // 🔧 FIX: input batch (sebelumnya idspec)
            $batchPost = strtoupper(trim($this->request->getPost('batch') ?? ''));

            // 🔧 nilai = (qty * harga) - diskon
            $nilaiAwal = $qty * $harga;
            $diskon    = $nilaiAwal * $multidisc / 100;
            $nilai     = $nilaiAwal - $diskon;

            // =====================================================
            // VALIDASI QTY TERHADAP SISA QTY PO
            // 🔧 FIX: uniqueid dikirim sebagai bind (?), bukan string
            //         yang ditempel ke SQL (penyebab error PostgreSQL
            //         "trailing junk after numeric literal")
            // =====================================================
            $poDetail = $db->query("
            SELECT
                qty,
                COALESCE(qtylpb, 0)  AS qtylpb,
                COALESCE(qtyvoid, 0) AS qtyvoid,
                COALESCE(batch, '')  AS batch_po,
                (qty - COALESCE(qtylpb, 0) - COALESCE(qtyvoid, 0)) AS sisa_qty
            FROM sc_trx.po_dtl
            WHERE TRIM(uniqueid) = ?
        ", [$uniqueid])->getRow();

            if (!$poDetail) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data PO tidak ditemukan'
                ]);
            }

            // =====================================================
            // 🔧 FIX: baris yang diedit bisa berasal dari LPB yang sudah
            //    final (dibuka ulang via docnotmp). Qty baris tersebut
            //    SUDAH ikut terhitung di sc_trx.po_dtl.qtylpb oleh trigger
            //    finalisasi, sehingga harus dikreditkan kembali — kalau
            //    tidak, qty yang tidak berubah pun dianggap melebihi sisa
            //    (mis. Qty Penerimaan (1) melebihi sisa (0.0000)).
            //    Pola ini sama dengan validasi void PO di controller ini.
            // =====================================================
            $rowLama = $db->query("
            SELECT COALESCE(SUM(qty), 0) AS qty_lama
            FROM sc_trx.lpb_dtl
            WHERE TRIM(docno) = ?
              AND TRIM(uniqueid) = ?
        ", [$docno, $uniqueid])->getRow();

            $qtyLamaSendiri = (float) ($rowLama->qty_lama ?? 0);

            // sisa PO + qty baris ini yang sudah tercatat di LPB final
            $sisaTersedia = (float) $poDetail->sisa_qty + $qtyLamaSendiri;

            if ($qty > $sisaTersedia) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Qty Penerimaan (' . $qty . ') melebihi sisa qty PO yang bisa diterima ('
                        . number_format($sisaTersedia, 4, '.', '') . ')'
                ]);
            }

            // ---- Ambil header tmp
            $h = $db->table('sc_tmp.lpb')
                ->select('kurs, idtax, currcode')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            $kurs     = (float) ($h['kurs']     ?? 1);
            $idtax    = $h['idtax']    ?? 'NON';
            $currcode = $h['currcode'] ?? 'IDR';

            if ($kurs <= 0) $kurs = 1;

            $nilaikonversi = $nilai * $kurs;

            // 🔧 nilaipajak untuk NON = 0
            $nilaipajak = 0;
            if (!empty($idtax) && trim($idtax) !== 'NON' && $nilai > 0) {
                $taxDetails = $db->table('sc_mst.tax_dtl')
                    ->select('percentation')
                    ->where('idtax', $idtax)
                    ->get()
                    ->getResultArray();

                $totalPersen = array_sum(array_column($taxDetails, 'percentation'));
                $nilaipajak  = $nilai * $totalPersen / 100;
            }

            // 🔧 FIX: batch langsung dari POST; kalau kosong fallback ke batch PO
            $batchFinal = $batchPost !== '' ? $batchPost : ($poDetail->batch_po ?? '');

            // ETD & ETD NOTES (inline grid mengirim Y-m-d; tetap terima d-m-Y)
            $etdPost     = trim((string) $this->request->getPost('etd'));
            $etdnotesPost = strtoupper(trim((string) $this->request->getPost('etdnotes')));
            $etdDb       = null;

            if ($etdPost !== '') {
                $dtEtd = \DateTime::createFromFormat('Y-m-d', $etdPost);

                if (!$dtEtd) {
                    $dtEtd = \DateTime::createFromFormat('d-m-Y', $etdPost);
                }

                if ($dtEtd) {
                    $etdDb = $dtEtd->format('Y-m-d');
                }
            }

            // =====================================================
            // UPDATE DETAIL — hanya 1 baris pada dokumen ini
            // (idurut = primary key, docno & inputby sebagai pengunci)
            // Tidak ada tabel lain yang diubah di mode edit
            // =====================================================
            $db->table('sc_tmp.lpb_dtl')
                ->where('idurut', $idurutEdit)
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->update([
                    'qty'           => $qty,
                    'qtybonus'      => $qtybonus,
                    'harga'         => $harga,
                    'multidisc'     => $multidisc,
                    'nilai'         => $nilai,
                    'nilaikonversi' => $nilaikonversi,
                    'nilaipajak'    => $nilaipajak,
                    'idtax'         => $idtax,
                    'kurs'          => $kurs,
                    'currcode'      => $currcode,
                    'volitem'       => $volitem,
                    'biaya'         => $biaya,
                    'biaya2'        => $biaya2,
                    'idprincipal'   => $idprincipal,
                    'idgudang'      => $idgudang,
                    'batch'         => $batchFinal,   // 🔧 batch, bukan idspec
                    'etd'           => $etdDb,
                    'etdnotes'      => $etdnotesPost,
                    'descriptionpo' => $descriptionpo,
                    'updateby'      => $nama,
                    'updatedate'    => date('Y-m-d H:i:s')
                ]);

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Detail gagal diupdate (data sudah berubah), silakan reload halaman'
                ]);
            }

            $message = 'Data berhasil diupdate';

        } else {

            // =====================================================
            // MODE ADD
            // =====================================================
            if (empty($docnopo)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Docno PO kosong'
                ]);
            }

            $sql = "
    SELECT
        idbarang, uniqueid, uniqueidpo, nmbarang, capexno, unit,
        qty, qtylpb, qtyvoid, harga, idtax, currcode, kurs,
        descriptionpp, descriptionpo, batch, etd, etdnotes
    FROM sc_trx.po_dtl
    WHERE TRIM(docno) = ?
";

            $query = $db->query($sql, [$docnopo]);

// ======================================
// VALIDASI QUERY PO DETAIL
// ======================================
            if ($query === false) {

                $error = $db->error();

                log_message('error', 'SAVE LPB DETAIL - QUERY PO FAILED');
                log_message('error', 'DOCNO PO: ' . $docnopo);
                log_message('error', 'SQL ERROR: ' . json_encode($error));
                log_message('error', 'LAST QUERY: ' . $db->getLastQuery());

                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal membaca detail PO: '
                        . ($error['message'] ?? 'Database query error')
                ]);
            }

            $poDetails = $query->getResult();

            if (empty($poDetails)) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'PO tidak ditemukan atau tidak memiliki detail'
                ]);
            }

            $headerTmp = $db->table('sc_tmp.lpb')
                ->select('idtax, currcode, kurs')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            $idtaxHeader    = $headerTmp['idtax']    ?? ($poData['idtax']    ?? 'NON');
            $currcodeHeader = $headerTmp['currcode'] ?? ($poData['currcode'] ?? 'IDR');
            $kursHeader     = (float) ($headerTmp['kurs'] ?? ($poData['kurs'] ?? 1));
            if ($kursHeader <= 0) $kursHeader = 1;

            // 🔧 FIX: input batch dari POST (bukan idspec)
            $batchPost = strtoupper(trim($this->request->getPost('batch') ?? ''));

            // urutan manual (idurut_view) awal untuk baris yang ditarik dari PO
            // (kolom idurut_view hanya dipakai kalau sudah dipasang patch DB)
            $hasViewOrder = $this->hasColumn('sc_tmp.lpb_dtl', 'idurut_view');
            $maxViewRow = $db->query(
                "SELECT COALESCE(MAX(" . ($hasViewOrder ? 'COALESCE(idurut_view, idurut)' : 'idurut') . "), 0) AS max_view
                   FROM sc_tmp.lpb_dtl
                  WHERE TRIM(inputby) = ?",
                [$nama]
            )->getRowArray();

            $idurutView = ((int) ($maxViewRow['max_view'] ?? 0)) + 1;

            foreach ($poDetails as $row) {

                $sisaQty = (float) $row->qty
                    - (float) ($row->qtylpb  ?? 0)
                    - (float) ($row->qtyvoid ?? 0);

                if ($sisaQty <= 0) {
                    continue;
                }

                $duplicate = $db->table('sc_tmp.lpb_dtl')
                    ->where('docno', $docno)
                    ->where('uniqueid', $row->uniqueid)
                    ->countAllResults();

                if ($duplicate > 0) {
                    continue;
                }

                $barang = $db->query("
                SELECT deflocation FROM sc_mst.mbarang
                WHERE TRIM(idbarang) = ? LIMIT 1
            ", [trim($row->idbarang)])->getRow();

                $harga      = (float) ($row->harga ?? 0);
                $nilai      = $sisaQty * $harga;

                $kursRow    = (float) ($row->kurs ?? $kursHeader);
                if ($kursRow <= 0) $kursRow = 1;

                $nilaikonversi = $nilai * $kursRow;

                $idtaxRow = trim($row->idtax ?? '') ?: $idtaxHeader;
                $nilaipajak = 0;
                if (!empty($idtaxRow) && trim($idtaxRow) !== 'NON' && $nilai > 0) {
                    $taxDetails = $db->table('sc_mst.tax_dtl')
                        ->select('percentation')
                        ->where('idtax', $idtaxRow)
                        ->get()
                        ->getResultArray();

                    $totalPersen = array_sum(array_column($taxDetails, 'percentation'));
                    $nilaipajak  = $nilai * $totalPersen / 100;
                }

                // 🔧 FIX: batch dari POST kalau diisi, kalau tidak pakai batch PO
                $batchFinal = $batchPost !== ''
                    ? $batchPost
                    : ($row->batch ?? '');

                $rowInsert = [
                    'docno'         => $docno,
                    'docnopo'       => $docnopo,
                    'idbarang'      => $row->idbarang,
                    'uniqueid'      => $row->uniqueid,
                    'uniqueidpo'    => $row->uniqueidpo,
                    'nmbarang'      => $row->nmbarang,
                    'capexno'       => $row->capexno,
                    'idgudang'      => $barang->deflocation ?? '',
                    'unit'          => $row->unit,
                    'qty'           => $sisaQty,
                    'harga'         => $harga,
                    'nilai'         => $nilai,
                    'nilaipajak'    => $nilaipajak,
                    'nilaikonversi' => $nilaikonversi,
                    'currcode'      => $row->currcode   ?? $currcodeHeader,
                    'kurs'          => $kursRow,
                    'idtax'         => $idtaxRow,
                    'descriptionpp' => $row->descriptionpp,
                    'descriptionpo' => $row->descriptionpo,
                    'idprincipal'   => strtoupper(trim($this->request->getPost('idprincipal') ?? '')),
                    'batch'         => $batchFinal,
                    'etd'           => $row->etd      ?? null,
                    'etdnotes'      => $row->etdnotes ?? '',
                    'inputby'       => $nama,
                    'inputdate'     => date('Y-m-d H:i:s'),
                ];

                // idurut_view hanya diisi kalau kolomnya sudah ada di database
                if ($hasViewOrder) {
                    $rowInsert['idurut_view'] = $idurutView;
                }

                $db->table('sc_tmp.lpb_dtl')->insert($rowInsert);

                $insertCount++;
                $idurutView++;
            }

            $message = $insertCount > 0
                ? "$insertCount item berhasil ditambahkan"
                : "Semua item sudah ada sebelumnya";
        }

        // =====================================================
        // HITUNG TOTAL HEADER
        // =====================================================
        $lpbHeader = $builderHeader
            ->select('idtax')
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $idtax = $lpbHeader['idtax'] ?? '';

        $totalDpp = $db->table('sc_tmp.lpb_dtl')
            ->select('COALESCE(SUM(nilai), 0) as total_dpp')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        $dpp = (float) ($totalDpp['total_dpp'] ?? 0);

        $jumlahPajak = 0;
        if (!empty($idtax) && trim($idtax) !== 'NON' && $dpp > 0) {
            $taxDetails = $db->table('sc_mst.tax_dtl')
                ->select('percentation')
                ->where('idtax', $idtax)
                ->get()
                ->getResultArray();

            foreach ($taxDetails as $tax) {
                $persentase   = (float) ($tax['percentation'] ?? 0);
                $jumlahPajak += $dpp * ($persentase / 100);
            }
        }

        $total = $dpp + $jumlahPajak;

        $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
                'dpp'         => number_format($dpp, 2, '.', ''),
                'jumlahpajak' => number_format($jumlahPajak, 2, '.', ''),
                'total'       => number_format($total, 2, '.', ''),
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s')
            ]);

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'message' => $message
        ]);
    }


    public function updateStatusLPB()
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
        $builder = $db->table('sc_trx.lpb');
        $builder->where('docno', $docno);
        /*tambahan sultan*/
        $info = array('status' => $status);
        $update = $builder->update($info);

        // Map status ke action (1 huruf)
        $action = '';
        switch ($status) {
            case 'C': $action = 'C'; break;  // CANCEL
            default:
                $action = 'U';  // default update
        }

        if ($update) {
            // ===============================
            // LOG MENGGUNAKAN FUNGSI HELPER
            // ===============================
            $this->purchaseLogWrite($docno, $action, 'I.P.A.6', $this->purchaseLogSnapshot('I.P.A.6', $docno, array(
                'event'       => 'STATUS',
                'status_baru' => $status,
            )));

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal update status'
            ]);
        }
    }



    function updateLPB()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_purchase->q_lpb_master($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/lpb'));
        }

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $logPayload = $this->purchaseLogSnapshot('I.P.A.6', $docno, array(
                'event'       => 'OPEN_EDIT',
                'status_lama' => $status,
                'status_baru' => 'E',
            ));
            $builder = $this->db->table('sc_trx.lpb');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);
            $this->purchaseLogWrite($docno, 'E', 'I.P.A.6', $logPayload);

            /* Kolom paymenttype & polokal belum ikut disalin oleh fungsi trigger
               sc_trx.tr_lpb(), jadi disalin manual ke header temporary. */
            $paymenttypeHeader = strtoupper(trim((string) ($dtl['paymenttype'] ?? '')));
            $polokalHeader     = strtoupper(trim((string) ($dtl['polokal'] ?? '')));

            $updateTmpHeader = [];

            if ($paymenttypeHeader !== '') {
                $updateTmpHeader['paymenttype'] = $paymenttypeHeader;
            }

            if ($polokalHeader !== '') {
                $updateTmpHeader['polokal'] = $polokalHeader;
            }

            if (!empty($updateTmpHeader)) {
                $this->db->table('sc_tmp.lpb')
                    ->where('trim(docno)', $docno)
                    ->update($updateTmpHeader);
            }

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('purchase/trans/addLPB'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('purchase/trans/lpb'));
        }
    }

    function showing_lpbtrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_purchase->q_lpb_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_lpbtemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby = '$nama'";
        $data = $this->m_purchase->q_lpb_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_lpb_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_purchase->q_lpb_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_lpb_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.lpb_dtl')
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

    public function delete_document_lpb()
    {
        try {
            // =====================================================
            // USER LOGIN
            // =====================================================
            $nama = trim($this->session->get('nama') ?? '');

            // =====================================================
            // DOCNO
            // =====================================================
            $docno = trim($this->request->getPost('docno') ?? '');


            // =====================================================
            // VALIDASI DOCNO
            // =====================================================
            if ($docno === '') {

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Document Number LPB tidak ditemukan.'
                ]);

            }


            // =====================================================
            // VALIDASI USER
            // =====================================================
            if ($nama === '') {

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'User login tidak ditemukan.'
                ]);

            }


            /* Snapshot dokumen sebelum dihapus (log DELETE_DOCUMENT) */
            $logPayload = $this->purchaseLogSnapshot('I.P.A.6', $docno, array(
                'event' => 'DELETE_DOCUMENT',
            ));

            // =====================================================
            // PANGGIL POSTGRESQL FUNCTION
            // SELECT sc_trx.sp_delete_lpb('DOCNO', 'USERNAME');
            // =====================================================
            $query = $this->db->query(
                "SELECT sc_trx.sp_delete_lpb(?, ?) AS result",
                [
                    $docno,
                    $nama
                ]
            );


            $result = $query->getRowArray();


            // =====================================================
            // VALIDASI RESULT DATABASE
            // =====================================================
            if (!$result || empty($result['result'])) {

                throw new \Exception(
                    'Tidak ada response dari proses penghapusan LPB.'
                );

            }


            // =====================================================
            // POSTGRESQL JSONB RESULT
            // =====================================================
            $response = json_decode(
                $result['result'],
                true
            );


            if (!$response) {

                throw new \Exception(
                    'Response database tidak valid.'
                );

            }


            // =====================================================
            // JIKA FUNCTION MENGEMBALIKAN GAGAL
            // =====================================================
            if (
                !isset($response['success'])
                || $response['success'] !== true
            ) {

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $response['message']
                        ?? 'Gagal menghapus LPB.'
                ]);

            }


            // =====================================================
            // SUCCESS
            // =====================================================
            $this->purchaseLogWrite($docno, 'D', 'I.P.A.6', $logPayload);

            return $this->response->setJSON([
                'success'      => true,
                'message'      => $response['message']
                    ?? 'LPB berhasil dihapus.',
                'docno'        => $response['docno']
                    ?? $docno,
                'total_detail' => $response['total_detail']
                    ?? 0
            ]);


        } catch (\Throwable $e) {

            // =====================================================
            // ERROR / EXCEPTION
            // =====================================================
            log_message(
                'error',
                'DELETE LPB ERROR [' . $docno . '] : ' . $e->getMessage()
            );


            return $this->response
                ->setStatusCode(500)
                ->setJSON([

                    'success' => false,

                    'message' => 'Gagal menghapus LPB: '
                        . $e->getMessage()

                ]);

        }

    }

    /* ============================================================
       HAPUS DOKUMEN PEMBELIAN (HARD DELETE + REVERT QTY)
       ------------------------------------------------------------
       Rule tombol (canDelete):
         PP (I.P.A.1) / VOID PP (I.P.A.2) / PO (I.P.A.3) / VOID PO (I.P.A.4)
         => a_delete = 't'  AND  status dokumen = 'F'  AND  inputby = login

       Revert qty (kebalikan trigger finalize):
         PO      -> pp_dtl.qtypo   (dikurangi) + status pp/pp_dtl dihitung ulang
         VOID PP -> pp_dtl.qtyvoid (dikurangi) + status pp/pp_dtl dihitung ulang
         VOID PO -> po_dtl.qtyvoid (dikurangi) + status po/po_dtl dihitung ulang
         PP      -> tidak ada qty (PP adalah sumber)

       Status header dikembalikan mengikuti trigger database (BUKAN ke 'F'):
         PO      -> 'PO' bila masih ada qtypo > 0 (masih ditarik PO lain),
                    selain itu 'P'  (sama dengan sc_trx.tr_po saat PO di-cancel)
         VOID PP -> 'PO' bila masih ada qtypo > 0, 'VP' bila SEMUA baris void
                    penuh, selain itu 'P'  (sama dengan sc_trx.tr_voidpp)
         VOID PO -> 'LPB' bila masih ada qtylpb > 0, 'VP' bila SEMUA baris void
                    penuh, selain itu 'P'  (sama dengan sc_trx.tr_voidpo)

       Catatan: 'P' = CETAK/PRINT. PP yang bisa ditarik PO harus berstatus
       P/PO (q_pp) dan PO yang bisa di-VOID harus berstatus P/LPB (q_po),
       sehingga revert tidak boleh menurunkan status induk ke 'F'.

       Arsip: sc_his.<menu>_del_mst / _del_dtl
       ============================================================ */

    public function delete_document_pp()
    {
        return $this->deletePurchaseDocProcess('I.P.A.1', 'sc_trx.pp', 'sc_trx.pp_dtl', 'sc_his.pp_del_mst', 'sc_his.pp_del_dtl');
    }

    public function delete_document_voidpp()
    {
        return $this->deletePurchaseDocProcess('I.P.A.2', 'sc_trx.voidpp', 'sc_trx.voidpp_dtl', 'sc_his.voidpp_del_mst', 'sc_his.voidpp_del_dtl');
    }

    public function delete_document_po()
    {
        return $this->deletePurchaseDocProcess('I.P.A.3', 'sc_trx.po', 'sc_trx.po_dtl', 'sc_his.po_del_mst', 'sc_his.po_del_dtl');
    }

    public function delete_document_voidpo()
    {
        return $this->deletePurchaseDocProcess('I.P.A.4', 'sc_trx.voidpo', 'sc_trx.voidpo_dtl', 'sc_his.voidpo_del_mst', 'sc_his.voidpo_del_dtl');
    }

    /**
     * Proses hapus dokumen pembelian (dipakai 4 menu di atas).
     */
    private function deletePurchaseDocProcess(string $menu, string $hdrTable, string $dtlTable, string $archHdr, string $archDtl)
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'User login tidak ditemukan.']);
        }

        /* docno boleh plain atau hex (mengikuti tautan) */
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
            return $this->response->setJSON(['success' => false, 'message' => 'Nomor dokumen wajib dikirim.']);
        }

        /* IZIN */
        $akses = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), $menu)->getRowArray();

        if (empty($akses) || trim((string) ($akses['a_delete'] ?? '')) !== 't') {
            return $this->response->setJSON(['success' => false, 'message' => 'Anda tidak memiliki hak hapus untuk menu ini.']);
        }

        /* TABEL ARSIP WAJIB ADA (fail-safe) */
        $cek = $this->db->query(
            'SELECT to_regclass(?) AS t1, to_regclass(?) AS t2',
            [$archHdr, $archDtl]
        )->getRowArray();

        if (empty($cek['t1']) || empty($cek['t2'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tabel arsip hapus belum tersedia. Hubungi admin.']);
        }

        $db = $this->db;
        $db->transBegin();

        try {
            /* HEADER (LOCK) */
            $hdr = $db->query(
                "SELECT * FROM {$hdrTable} WHERE BTRIM(docno) = BTRIM(?) FOR UPDATE",
                [$docno]
            )->getRowArray();

            if (!$hdr) {
                throw new \RuntimeException('Dokumen tidak ditemukan.');
            }

            if (trim((string) $hdr['inputby']) !== $nama) {
                throw new \RuntimeException('Dokumen ini bukan milik Anda (input by: ' . trim((string) $hdr['inputby']) . ').');
            }

            $status = strtoupper(trim((string) $hdr['status']));

            if ($status !== 'F') {
                throw new \RuntimeException('Hanya dokumen berstatus FINAL USER (F) yang dapat dihapus. Status saat ini: ' . ($status !== '' ? $status : '-') . '.');
            }

            /* GUARD PERIODE TUTUP (berdasarkan docdate dokumen) */
            $logindate = trim((string) $this->session->get('logindate'));
            $docdate   = trim((string) ($hdr['docdate'] ?? ''));
            $tsDoc     = $docdate !== '' ? strtotime($docdate) : false;
            $periode   = date('ym', $tsDoc !== false ? $tsDoc : (strtotime($logindate) ?: time()));

            $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

            if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
                throw new \RuntimeException('Periode ' . $periode . ' sudah TUTUP. Dokumen tidak dapat dihapus.');
            }

            /* DETAIL WAJIB ADA */
            $jmlDtl = (int) ($db->query(
                "SELECT COUNT(*) AS n FROM {$dtlTable} WHERE BTRIM(docno) = BTRIM(?)",
                [$docno]
            )->getRowArray()['n'] ?? 0);

            if ($jmlDtl === 0) {
                throw new \RuntimeException('Detail dokumen kosong, tidak ada yang bisa dihapus.');
            }

            /* VALIDASI DEPENDENSI (per menu) */
            $this->purchaseDeleteGuard($menu, $docno);

            /* REVERT QTY (per menu) */
            $this->purchaseDeleteRevert($menu, $docno);

            /* SNAPSHOT LOG — wajib diambil sebelum data dihapus */
            $logPayload = $this->purchaseLogSnapshot($menu, $docno, array(
                'event'       => 'DELETE',
                'status_lama' => $status,
                'status_baru' => 'DELETED',
            ));

            /* ARSIP (header + detail) */
            $this->archivePurchaseDoc($hdrTable, $archHdr, $docno, $nama);
            $this->archivePurchaseDoc($dtlTable, $archDtl, $docno, $nama);

            /* HARD DELETE — selalu memakai kunci docno (tidak pernah per-idurut) */
            $db->query("DELETE FROM {$dtlTable} WHERE BTRIM(docno) = BTRIM(?)", [$docno]);
            $db->query("DELETE FROM {$hdrTable} WHERE BTRIM(docno) = BTRIM(?)", [$docno]);

            /* LOG dipindah setelah commit (action char(10); 'D' -> 'DELETE DATA' = 11 char) */

            $db->transCommit();

            try {
                $ipLog = '';
                if (class_exists('\App\Libraries\Fiky_encryption')) {
                    $enc   = new \App\Libraries\Fiky_encryption();
                    $ipLog = (string) $enc->getUserIP();
                }

                $this->purchaseLogWrite($docno, 'D', $menu, $logPayload);
            } catch (\Throwable $e) {
                log_message('error', 'log delete purchase [' . $menu . '][' . $docno . ']: ' . $e->getMessage());
            }

            return $this->response->setJSON([
                'success'      => true,
                'message'      => 'Dokumen ' . $docno . ' berhasil dihapus.',
                'docno'        => $docno,
                'total_detail' => $jmlDtl,
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'deletePurchaseDocProcess [' . $menu . '][' . $docno . '] : ' . $e->getMessage());

            return $this->response->setJSON(['success' => false, 'message' => $e->getMessage()]);
        }
    }


    /**
     * Validasi dependensi sebelum dokumen pembelian dihapus.
     */
    private function purchaseDeleteGuard(string $menu, string $docno): void
    {
        if ($menu === 'I.P.A.1') {
            /* PP: belum ditarik ke PO dan belum di-void */
            $row = $this->db->query(
                "SELECT COUNT(*) AS n FROM sc_trx.pp_dtl
                  WHERE BTRIM(docno) = BTRIM(?)
                    AND (COALESCE(qtypo, 0) <> 0 OR COALESCE(qtyvoid, 0) <> 0)",
                [$docno]
            )->getRowArray();

            if ((int) ($row['n'] ?? 0) > 0) {
                throw new \RuntimeException('PP tidak dapat dihapus karena sudah ditarik ke PO atau sudah di-void.');
            }

            return;
        }

        if ($menu === 'I.P.A.3') {
            /* PO: belum diterima pada LPB dan belum di-void */
            $row = $this->db->query(
                "SELECT COUNT(*) AS n FROM sc_trx.po_dtl
                  WHERE BTRIM(docno) = BTRIM(?)
                    AND (COALESCE(qtylpb, 0) <> 0 OR COALESCE(qtyvoid, 0) <> 0)",
                [$docno]
            )->getRowArray();

            if ((int) ($row['n'] ?? 0) > 0) {
                throw new \RuntimeException('PO tidak dapat dihapus karena sudah diterima pada LPB atau sudah di-void.');
            }
        }

        if ($menu === 'I.P.A.2' || $menu === 'I.P.A.4') {
            /* VOID PP / VOID PO: dokumen induk tidak boleh CANCELED (cegah dokumen hidup lagi) */
            $parentTable = $menu === 'I.P.A.2' ? 'sc_trx.pp'         : 'sc_trx.po';
            $parentCol   = $menu === 'I.P.A.2' ? 'docnopp'           : 'docnopo';
            $voidTable   = $menu === 'I.P.A.2' ? 'sc_trx.voidpp_dtl' : 'sc_trx.voidpo_dtl';

            $parents = $this->db->query(
                "SELECT DISTINCT BTRIM({$parentCol}) AS docno
                   FROM {$voidTable}
                  WHERE BTRIM(docno) = BTRIM(?)
                    AND BTRIM(COALESCE({$parentCol}, '')) <> ''",
                [$docno]
            )->getResultArray();

            foreach ($parents as $parent) {
                $hdr = $this->db->query(
                    "SELECT BTRIM(status) AS status
                       FROM {$parentTable}
                      WHERE BTRIM(docno) = BTRIM(?)
                      FOR UPDATE",
                    [$parent['docno']]
                )->getRowArray();

                /* induk sudah tidak ada -> tidak ada yang perlu direvert */
                if (!$hdr) {
                    continue;
                }

                if (strtoupper(trim((string) $hdr['status'])) === 'C') {
                    throw new \RuntimeException(
                        'Tidak dapat dihapus: dokumen induk ' . trim((string) $parent['docno']) . ' sudah CANCELED.'
                    );
                }
            }
        }
    }

    /**
     * Revert qty (kebalikan trigger finalize) sebelum dokumen dihapus.
     */
    private function purchaseDeleteRevert(string $menu, string $docno): void
    {
        $db = $this->db;

        if ($menu === 'I.P.A.3') {
            /* PO -> pp_dtl.qtypo dikurangi (trigger tr_po_finalize menambah) */
            $db->query(
                "UPDATE sc_trx.pp_dtl d
                    SET qtypo  = GREATEST(0, COALESCE(d.qtypo, 0) - x.qty_used),
                        status = CASE
                                    WHEN d.qty = GREATEST(0, COALESCE(d.qtypo, 0) - x.qty_used) THEN 'PO'
                                    ELSE 'F'
                                 END
                   FROM (
                        SELECT uniqueid, SUM(COALESCE(qty, 0)) AS qty_used
                          FROM sc_trx.po_dtl
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND uniqueid IS NOT NULL
                           AND BTRIM(uniqueid) <> ''
                         GROUP BY uniqueid
                        ) x
                  WHERE d.uniqueid = x.uniqueid
                    AND BTRIM(d.docno) IN (
                        SELECT DISTINCT BTRIM(docnopp)
                          FROM sc_trx.po_dtl
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND BTRIM(COALESCE(docnopp, '')) <> ''
                    )",
                [$docno, $docno]
            );

            $db->query(
                "UPDATE sc_trx.pp p
                    SET status = CASE
                        WHEN EXISTS (SELECT 1 FROM sc_trx.pp_dtl d
                                      WHERE BTRIM(d.docno) = BTRIM(p.docno)
                                        AND COALESCE(d.qtypo, 0) > 0) THEN 'PO'
                        ELSE 'P'
                    END
                  WHERE BTRIM(p.docno) IN (
                        SELECT DISTINCT BTRIM(docnopp)
                          FROM sc_trx.po_dtl
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND BTRIM(COALESCE(docnopp, '')) <> ''
                    )",
                [$docno]
            );

            return;
        }

        if ($menu === 'I.P.A.2') {
            /* VOID PP -> pp_dtl.qtyvoid dikurangi (trigger tr_voidpp_finalize menambah) */
            $db->query(
                "UPDATE sc_trx.pp_dtl d
                    SET qtyvoid = GREATEST(0, COALESCE(d.qtyvoid, 0) - x.qty_used),
                        status  = CASE
                                     WHEN d.qty = GREATEST(0, COALESCE(d.qtyvoid, 0) - x.qty_used) THEN 'VP'
                                     ELSE 'F'
                                  END
                   FROM (
                        SELECT uniqueid, SUM(COALESCE(qty, 0)) AS qty_used
                          FROM sc_trx.voidpp_dtl
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND uniqueid IS NOT NULL
                           AND BTRIM(uniqueid) <> ''
                         GROUP BY uniqueid
                        ) x
                  WHERE d.uniqueid = x.uniqueid
                    AND BTRIM(d.docno) IN (
                        SELECT DISTINCT BTRIM(docnopp)
                          FROM sc_trx.voidpp_dtl
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND BTRIM(COALESCE(docnopp, '')) <> ''
                    )",
                [$docno, $docno]
            );

            $db->query(
                "UPDATE sc_trx.pp p
                    SET status = CASE
                        WHEN EXISTS (SELECT 1 FROM sc_trx.pp_dtl d
                                      WHERE BTRIM(d.docno) = BTRIM(p.docno)
                                        AND COALESCE(d.qtypo, 0) > 0) THEN 'PO'
                        WHEN NOT EXISTS (SELECT 1 FROM sc_trx.pp_dtl d
                                      WHERE BTRIM(d.docno) = BTRIM(p.docno)
                                        AND d.qty <> COALESCE(d.qtyvoid, 0)) THEN 'VP'
                        ELSE 'P'
                    END
                  WHERE BTRIM(p.docno) IN (
                        SELECT DISTINCT BTRIM(docnopp)
                          FROM sc_trx.voidpp_dtl
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND BTRIM(COALESCE(docnopp, '')) <> ''
                    )",
                [$docno]
            );

            return;
        }

        if ($menu === 'I.P.A.4') {
            /* VOID PO -> po_dtl.qtyvoid dikurangi (trigger tr_voidpo_finalize menambah) */
            $voidmode = 'N';
            if ($this->voidpoHasVoidmode()) {
                $modeRow  = $db->query(
                    "SELECT UPPER(BTRIM(COALESCE(voidmode, 'N'))) AS voidmode
                       FROM sc_trx.voidpo
                      WHERE BTRIM(docno) = BTRIM(?)",
                    [$docno]
                )->getRowArray();
                $voidmode = $modeRow['voidmode'] ?? 'N';
            }

            $db->query(
                "UPDATE sc_trx.po_dtl d
                    SET qtyvoid = GREATEST(0, COALESCE(d.qtyvoid, 0) - x.qty_used),
                        status  = CASE
                                     WHEN d.qty = GREATEST(0, COALESCE(d.qtyvoid, 0) - x.qty_used) THEN 'VP'
                                     WHEN COALESCE(d.qtylpb, 0) >= d.qty THEN 'LPB'
                                     ELSE 'F'
                                  END
                   FROM (
                        SELECT uniqueid, SUM(COALESCE(qty, 0)) AS qty_used
                          FROM sc_trx.voidpo_dtl
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND uniqueid IS NOT NULL
                           AND BTRIM(uniqueid) <> ''
                         GROUP BY uniqueid
                        ) x
                  WHERE d.uniqueid = x.uniqueid
                    AND BTRIM(d.docno) IN (
                        SELECT DISTINCT BTRIM(docnopo)
                          FROM sc_trx.voidpo_dtl
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND BTRIM(COALESCE(docnopo, '')) <> ''
                    )",
                [$docno, $docno]
            );

            $db->query(
                "UPDATE sc_trx.po p
                    SET status = CASE
                        WHEN EXISTS (SELECT 1 FROM sc_trx.po_dtl d
                                      WHERE BTRIM(d.docno) = BTRIM(p.docno)
                                        AND COALESCE(d.qtylpb, 0) > 0) THEN 'LPB'
                        WHEN NOT EXISTS (SELECT 1 FROM sc_trx.po_dtl d
                                      WHERE BTRIM(d.docno) = BTRIM(p.docno)
                                        AND d.qty <> COALESCE(d.qtyvoid, 0)) THEN 'VP'
                        ELSE 'P'
                    END
                  WHERE BTRIM(p.docno) IN (
                        SELECT DISTINCT BTRIM(docnopo)
                          FROM sc_trx.voidpo_dtl
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND BTRIM(COALESCE(docnopo, '')) <> ''
                    )",
                [$docno]
            );

            /* mode A (sudah approve) -> komitmen PP ikut dikembalikan */
            if ($voidmode === 'A') {
                $this->restorePpCommitmentForVoidPO($docno);
            }
        }
    }


    /**
     * Salin dokumen ke tabel arsip.
     * Kolom arsip identik dengan tabel sumber (dibuat dengan LIKE), sehingga
     * daftar kolom diambil langsung dari information_schema agar tidak salah.
     *
     * @return int jumlah baris yang diarsipkan
     */
    private function archivePurchaseDoc(string $srcTable, string $archTable, string $docno, string $nama): int
    {
        [$schema, $table] = array_pad(explode('.', $srcTable, 2), 2, '');

        $cols = [];

        $rows = $this->db->query(
            "SELECT column_name
               FROM information_schema.columns
              WHERE table_schema = ? AND table_name = ?
              ORDER BY ordinal_position",
            [$schema, $table]
        )->getResultArray();

        foreach ($rows as $r) {
            $cols[] = '"' . str_replace('"', '""', $r['column_name']) . '"';
        }

        if (count($cols) === 0) {
            throw new \RuntimeException('Struktur tabel ' . $srcTable . ' tidak ditemukan.');
        }

        $colList = implode(', ', $cols);

        $this->db->query(
            "INSERT INTO {$archTable} ({$colList}, deletedby, deleteddate)
             SELECT {$colList}, ?, CURRENT_TIMESTAMP
               FROM {$srcTable}
              WHERE BTRIM(docno) = BTRIM(?)",
            [$nama, $docno]
        );

        return (int) $this->db->affectedRows();
    }


    public function delete_lpb_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.lpb_dtl');
        $nama    = trim($this->session->get('nama'));

        $ids = $request->getPost('ids');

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

            // ======================================
            // AMBIL DOCNO DARI DETAIL
            // ======================================
            $rows = $builder
                ->select('docno')
                ->whereIn('idurut', $ids)
                ->get()
                ->getResultArray();

            if (empty($rows)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            // karena Anda yakin semua docno sama
            $docno = $rows[0]['docno'];

            // OPTIONAL VALIDATION (lebih aman)
            foreach ($rows as $r) {
                if ($r['docno'] !== $docno) {
                    $db->transRollback();
                    return $this->response->setJSON([
                        'status'  => false,
                        'message' => 'Docno tidak konsisten'
                    ]);
                }
            }

            /* Snapshot baris yang akan dihapus (log DELETE_DETAIL) */
            $logRows    = $this->purchaseLogRowsByIds('sc_tmp.lpb_dtl', 'idurut', $ids);
            $logPayload = $this->purchaseLogSnapshot('I.P.A.6', $docno, array(
                'event'       => 'DELETE_DETAIL',
                'table'       => 'sc_tmp.lpb_dtl',
                'deleted_ids' => array_values($ids),
                'jumlah'      => count($logRows),
                'items'       => $logRows,
            ));


            // ======================================
            // DELETE DETAIL
            // ======================================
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

            // ======================================
            // RECALCULATE HEADER
            // ======================================
            $builderHeader = $db->table('sc_tmp.lpb');

            $lpbHeader = $builderHeader
                ->select('idtax')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            $idtax = $lpbHeader['idtax'] ?? '';

            $builderTotalDpp = $db->table('sc_tmp.lpb_dtl');
            $totalDpp = $builderTotalDpp
                ->select('COALESCE(SUM(nilai), 0) as total_dpp')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            $dpp = $totalDpp['total_dpp'] ?? 0;

            $jumlahPajak = 0;

            if (!empty($idtax) && trim($idtax) !== 'NON' && $dpp > 0) {

                $builderTaxDtl = $db->table('sc_mst.tax_dtl');
                $taxDetails = $builderTaxDtl
                    ->select('percentation')
                    ->where('idtax', $idtax)
                    ->get()
                    ->getResultArray();

                foreach ($taxDetails as $tax) {
                    $persentase = $tax['percentation'] ?? 0;
                    $jumlahPajak += $dpp * ($persentase / 100);
                }
            }

            $total = $dpp + $jumlahPajak;

            $builderHeader
                ->where('docno', $docno)
                ->update([
                    'dpp'         => number_format($dpp, 2, '.', ''),
                    'jumlahpajak' => number_format($jumlahPajak, 2, '.', ''),
                    'total'       => number_format($total, 2, '.', ''),
                    'updateby'    => $nama,
                    'updatedate'  => date('Y-m-d H:i:s')
                ]);

            $db->transCommit();
            $this->purchaseLogWrite($docno, 'D', 'I.P.A.6', $logPayload);



            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data PO Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Baris detail draft LPB untuk grid inline (JSON).
     */
    public function list_tmp_lpb_dtl_grid()
    {
        $rows  = $this->m_purchase->q_lpb_dtl_temp_grid();
        $items = array();

        foreach ($rows as $row) {
            $items[] = array(
                'idurut'        => (int) $row['idurut'],
                'docno'         => trim((string) ($row['docno'] ?? '')),
                'docnopo'       => trim((string) ($row['docnopo'] ?? '')),
                'idbarang'      => trim((string) ($row['idbarang'] ?? '')),
                'nmbarang'      => trim((string) ($row['nmbarang'] ?? '')),
                'capexno'       => trim((string) ($row['capexno'] ?? '')),
                'idgudang'      => trim((string) ($row['idgudang'] ?? '')),
                'batch'         => trim((string) ($row['batch'] ?? '')),
                'etd'           => $row['etd'] ?? null,
                'etdnotes'      => trim((string) ($row['etdnotes'] ?? '')),
                'unit'          => trim((string) ($row['unit'] ?? '')),
                'qty'           => (float) ($row['qty'] ?? 0),
                'harga'         => (float) ($row['harga'] ?? 0),
                'nilai'         => (float) ($row['nilai'] ?? 0),
                'nilaikonversi' => (float) ($row['nilaikonversi'] ?? 0),
                'uniqueid'      => trim((string) ($row['uniqueid'] ?? '')),
                'uniqueidpo'    => trim((string) ($row['uniqueidpo'] ?? '')),
                'descriptionpo' => trim((string) ($row['descriptionpo'] ?? '')),
                'descriptionpp' => trim((string) ($row['descriptionpp'] ?? '')),
                'idprincipal'   => trim((string) ($row['idprincipal'] ?? '')),
                'kurs'          => (float) ($row['kurs'] ?? 0),
                'idtax'         => trim((string) ($row['idtax'] ?? '')),
                'currcode'      => trim((string) ($row['currcode'] ?? '')),
                'status'        => trim((string) ($row['status'] ?? '')),
            );
        }

        return $this->response->setJSON(array('items' => $items));
    }

    /* ==========================================================
     * PINDAH URUTAN DETAIL DRAFT LPB (tombol ▲ / ▼)
     * Memakai kolom idurut_view pada sc_tmp.lpb_dtl (pola Sales Order),
     * tanpa mengubah struktur database.
     * ========================================================== */
    public function moveLPBDetailOrder()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Session login tidak ditemukan'
            ]);
        }

        // fitur urutan butuh kolom idurut_view (patch lpb_patch01_numeric4.sql)
        if (! $this->hasColumn('sc_tmp.lpb_dtl', 'idurut_view')) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Fitur ubah urutan belum aktif: kolom idurut_view belum ada di database'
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

        $rowDetail = $this->db->table('sc_tmp.lpb_dtl')
            ->select('idurut, docno')
            ->where('idurut', $idurut)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if (! $rowDetail) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data detail tidak ditemukan'
            ]);
        }

        $docno = trim((string) $rowDetail['docno']);

        $rowHeader = $this->db->table('sc_tmp.lpb')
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

        $this->db->transBegin();

        try {
            $orderRow = $this->m_purchase->get_lpb_dtl_temp_order($nama);

            $ids = [];
            foreach ($orderRow as $item) {
                $ids[] = (int) $item['idurut'];
            }

            $index = array_search($idurut, $ids, true);

            if ($index === false) {
                $this->db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            $target = ($direction === 'up') ? $index - 1 : $index + 1;

            if ($target < 0 || $target >= count($ids)) {
                $this->db->transRollback();

                return $this->response->setJSON([
                    'status'  => true,
                    'changed' => false,
                    'message' => 'Urutan sudah berada di batas'
                ]);
            }

            // Tukar posisi baris terpilih dengan baris tetangganya
            $swap         = $ids[$index];
            $ids[$index]  = $ids[$target];
            $ids[$target] = $swap;

            // Tulis ulang idurut_view 1..N agar urutan konsisten
            $seq = 1;
            foreach ($ids as $id) {
                $this->db->table('sc_tmp.lpb_dtl')
                    ->where('idurut', $id)
                    ->where('inputby', $nama)
                    ->update(['idurut_view' => $seq]);

                $seq++;
            }

            $this->db->transCommit();

            return $this->response->setJSON([
                'status'  => true,
                'changed' => true,
                'message' => 'Urutan detail berhasil diubah'
            ]);

        } catch (\Throwable $e) {

            $this->db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    function list_tmp_lpb_dtl(){
        $docno = trim((string) $this->request->getPost('docno'));
        $list = $this->m_purchase->get_t_lpb_dtl_temp_view($docno);
        $data = array();
        $no = (int) ($_POST['start'] ?? 0);
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->docnopo;
            $row[] = $lm->idbarang;
            $row[] = '<div class="lpb-cell-ellipsis" title="' .
                htmlspecialchars((string) $lm->nmbarang, ENT_QUOTES) . '">' .
                $lm->nmbarang . '</div>';
            $row[] = $lm->capexno;
//            $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;

            // 🔧 batch (sebelumnya idspec)
            $row[] = '<div class="lpb-cell-ellipsis lpb-cell-ellipsis-sm" title="' .
                htmlspecialchars((string) $lm->batch, ENT_QUOTES) . '">' .
                $lm->batch . '</div>';

            // 🔧 ETD & ETD Notes
            $row[] = !empty($lm->etd) ? date('d-m-Y', strtotime($lm->etd)) : '';
            $row[] = '<div class="lpb-cell-ellipsis" title="' .
                htmlspecialchars((string) $lm->etdnotes, ENT_QUOTES) . '">' .
                $lm->etdnotes . '</div>';

            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $this->formatLpbNumber($lm->qty) . '</div>';
//            $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. $this->formatLpbNumber($lm->harga) . '</div>';
//            $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 2, '.', ',') . '% </div>';
//            $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 2, '.', ',') . '</div>';
//            $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 2, '.', ',') . '</div>';
//            $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. $this->formatLpbNumber($lm->nilai) . '</div>';

            // 🔹 Nilai setelah dikonversi ke base currency (IDR)
            $row[] = '<div class="ratakanan">'. $this->formatLpbNumber($lm->nilaikonversi) . '</div>';

            $row[] = '<div class="lpb-cell-ellipsis" title="' .
                htmlspecialchars((string) $lm->descriptionpo, ENT_QUOTES) . '">' .
                $lm->descriptionpo . '</div>';
            $row[] = '<div class="lpb-cell-ellipsis" title="' .
                htmlspecialchars((string) $lm->descriptionpp, ENT_QUOTES) . '">' .
                $lm->descriptionpp . '</div>';
            $data[] = $row;
        }

        $output = array(
            "draw" => (int) ($_POST['draw'] ?? 1),
            "recordsTotal" => $this->m_purchase->t_lpb_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_lpb_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_lpb_dtl(){
        $docno = trim($this->request->getPost('docno'));
        $list = $this->m_purchase->get_t_lpb_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->docnopo;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->capexno;
            $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;

            // 🔧 batch (sebelumnya idspec)
            $row[] = $lm->batch;

            // 🔧 ETD & ETD Notes
            $row[] = !empty($lm->etd) ? date('d-m-Y', strtotime($lm->etd)) : '';
            $row[] = $lm->etdnotes;

            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $this->formatLpbNumber($lm->qty) . '</div>';
            $row[] = '<div class="ratakanan">'. $this->formatLpbNumber($lm->qtybonus) . '</div>';
            $row[] = '<div class="ratakanan">'. $this->formatLpbNumber($lm->harga) . '</div>';
//            $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 2, '.', ',') . '</div>';
//            $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 2, '.', ',') . '</div>';
//            $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 2, '.', ',') . '</div>';
//            $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. $this->formatLpbNumber($lm->nilai) . '</div>';
            $row[] = $lm->descriptionpo;
            $row[] = $lm->descriptionpp;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_lpb_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_lpb_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    /**
     * Validasi periode transaksi LPB saat simpan final.
     *  - Bila $mustSamePeriod = true (simpan final manual), tanggal dokumen
     *    wajib berada pada bulan/periode yang sama dengan periode login.
     *  - Bila $mustSamePeriod = false (import), tanggal dokumen tidak boleh
     *    melewati periode bulan login.
     *  - Tanggal dokumen tidak boleh berada pada periode yang sudah TUTUP
     *    (sc_trx.closeperiod.flagproses = 'TUTUP').
     *
     * @param string $docdate Tanggal dokumen (DD-MM-YYYY atau Y-m-d).
     * @return string|null Pesan kesalahan, atau null bila lolos validasi.
     */
    private function lpbPeriodeError($docdate, $mustSamePeriod = false)
    {
        $docdate   = trim((string) $docdate);
        $logindate = trim((string) $this->session->get('logindate'));

        $docTs = ($docdate !== '') ? strtotime($docdate) : false;

        if ($docTs === false) {
            return 'Tanggal dokumen wajib diisi dengan format tanggal yang benar.';
        }

        $loginTs = ($logindate !== '') ? strtotime($logindate) : false;

        if ($mustSamePeriod && $loginTs !== false && date('Ym', $docTs) !== date('Ym', $loginTs)) {
            return 'Tanggal dokumen (' . date('d-m-Y', $docTs) . ') tidak sama dengan periode login '
                . date('m-Y', $loginTs) . '.';
        }

        if ($loginTs !== false && date('Ym', $docTs) > date('Ym', $loginTs)) {
            return 'Tanggal dokumen (' . date('d-m-Y', $docTs) . ') tidak boleh melebihi periode login '
                . date('m-Y', $loginTs) . '.';
        }

        $dtlPeriode = $this->m_purchase->q_cek_periode(date('ym', $docTs))->getRowArray();

        if ($dtlPeriode && strtoupper(trim((string) ($dtlPeriode['flagproses'] ?? ''))) === 'TUTUP') {
            $keterangan = trim((string) ($dtlPeriode['keterangan'] ?? ''));

            return 'Periode ' . date('m-Y', $docTs) . ' sudah TUTUP'
                . ($keterangan !== '' ? ' (' . $keterangan . ')' : '')
                . '. Transaksi tidak dapat disimpan pada periode yang sudah ditutup.';
        }

        return null;
    }


    function finalEntryLPB(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(unit, '') = ''  OR qty = '0.00' OR qty = '0' OR COALESCE(nmbarang, '') = '' OR COALESCE(descriptionpo, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_purchase->q_lpb_master_temp($param);
        $headerRow = $header->getRowArray() ?: [];
        $status = trim($headerRow['status'] ?? '');

        /* ====== GUARD PERIODE SAAT SIMPAN FINAL ======
         * Transaksi LPB tidak boleh disimpan:
         *  - bila tanggal dokumen bukan pada bulan periode login, atau
         *  - bila periode tanggal dokumen sudah TUTUP (Tools > Closing Periode).
         */
        $docdatePeriode = trim((string) $this->request->getPost('docdate'));

        if ($docdatePeriode === '') {
            $docdatePeriode = trim((string) ($headerRow['docdate'] ?? ''));
        }

        $periodeError = $this->lpbPeriodeError($docdatePeriode, true);

        if ($periodeError !== null) {
            return redirect()->to(base_url('/purchase/trans/addLPB'))
                ->with('periode_error', $periodeError);
        }
        /* ============================================ */

        $cek = $this->m_purchase->q_lpb_dtl_temp($paramdtl);
        $cek2 = $this->m_purchase->q_lpb_dtl_temp($paramdtl2);


        $builder = $this->db->table('sc_tmp.lpb');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.P.A.6');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.P.A.6',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/purchase/trans/addLPB'));
        } else {
            // Ambil dari request POST
            // $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $docdate   = trim($this->request->getPost('docdate'));
            // $senddate   = trim($this->request->getPost('senddate'));
            // $jthtempo   = trim($this->request->getPost('jthtempo'));
            // $kdsupplier   = trim($this->request->getPost('kdsupplier'));
            // $alamatsupplier   = trim($this->request->getPost('alamatsupplier'));
            // $alamatkirim   = trim($this->request->getPost('alamatkirim'));
            $keterangan   = trim($this->request->getPost('keterangan'));
            // $currcode   = trim($this->request->getPost('currcode'));
            $nosj   = trim($this->request->getPost('nosj'));
            $nofaktur   = trim($this->request->getPost('nofaktur'));

            // PAYMENT TYPE (char(20), nullable) : hanya nilai yang dikenal
            $paymenttype   = strtoupper(trim((string) $this->request->getPost('paymenttype')));
            $paymenttype   = in_array($paymenttype, ['LC', 'TT', 'CASH', 'GIRO'], true) ? $paymenttype : null;

            if ($paymenttype === null) {
                // fallback: nilai yang sudah tersimpan di header sc_tmp.lpb
                $paymenttype = strtoupper(trim((string) ($headerRow['paymenttype'] ?? '')));
                $paymenttype = in_array($paymenttype, ['LC', 'TT', 'CASH', 'GIRO'], true) ? $paymenttype : null;
            }

            // PO LOKAL / IMPORT (char(20), nullable) : hanya nilai yang dikenal
            $polokal   = strtoupper(trim((string) $this->request->getPost('polokal')));
            $polokal   = in_array($polokal, ['LOKAL', 'IMPORT'], true) ? $polokal : null;

            if ($polokal === null) {
                // fallback: nilai yang sudah tersimpan di header sc_tmp.lpb
                $polokal = strtoupper(trim((string) ($headerRow['polokal'] ?? '')));
                $polokal = in_array($polokal, ['LOKAL', 'IMPORT'], true) ? $polokal : null;
            }
            // $kurs   = trim($this->request->getPost('kurs'));
            // $isinclusive   = trim($this->request->getPost('isinclusive'));
            // $idtax   = trim($this->request->getPost('idtax'));
            $keterangan   = trim($this->request->getPost('keterangan'));
            // $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';



            // **BERSIHKAN FORMAT KURS**
            // $kurs = trim($this->request->getPost('kurs'));
            // $kurs_clean = 0;
            // if (!empty($kurs)) {
            //     $kurs_clean = str_replace(',', '', $kurs);
            //     // $kurs_clean = str_replace('.', '.', $kurs_clean);
            //     // $kurs_clean = floatval($kurs_clean);
            // }

            // Convert expdate ke format YYYY-MM-DD
            $docdateph = null;
            if (!empty($docdate)) {
                $docdateph = date('Y-m-d', strtotime($docdate));
            }

            // $senddateph = null;
            // if (!empty($senddate)) {
            //     $senddateph = date('Y-m-d', strtotime(str_replace('-', '/', $senddate)));
            // }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                'docdate'        => $docdateph,
                // 'senddate'       => $senddateph,
                // 'jthtempo'       => $jthtempo,
                // 'kdsupplier'     => strtoupper($kdsupplier),
                // 'alamatsupplier' => strtoupper($alamatsupplier),
                // 'alamatkirim'    => strtoupper($alamatkirim),
                'nofaktur'     => strtoupper($nofaktur),
                'nosj'     => strtoupper($nosj),
                'keterangan'     => strtoupper($keterangan),
                // 'currcode'       => $currcode,
                // 'kurs'           => $kurs_clean,
                // 'isinclusive'    => strtoupper($isinclusive),
                // 'idtax'          => strtoupper($idtax),
                // 'pemohon'       => $pemohon (jika masih diperlukan nanti bisa ditambahkan)
            ];

            if ($paymenttype !== null) {
                $updateHeader['paymenttype'] = $paymenttype;
            }

            if ($polokal !== null) {
                $updateHeader['polokal'] = $polokal;
            }

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            $info = array(
                'status' => 'F'
            );
            $builder->where('inputby',$nama);

            /* LOG FINALISASI LPB — snapshot dari draft sebelum trigger */
            $logDocno = trim((string) ($headerRow['docno'] ?? ''));

            if ($logDocno === '') {
                $logDocno = $this->purchaseLogDraftDocno('I.P.A.6', $nama);
            }

            $logAction  = ($logDocno !== '' && $this->purchaseLogExists('sc_trx.lpb', $logDocno)) ? 'U' : 'I';
            $logPayload = $this->purchaseLogSnapshot('I.P.A.6', $logDocno, array(
                'event'       => 'FINALIZE',
                'status_lama' => $status,
                'status_baru' => 'F',
            ));

            if ($builder->update($info)) {
                $this->purchaseLogWrite($logDocno, $logAction, 'I.P.A.6', $logPayload);

                /* Kolom paymenttype & polokal belum ikut dipindahkan oleh fungsi
                   trigger sc_tmp.tr_lpb_finalize(), jadi disimpan langsung ke
                   header transaksi memakai idurut yang sama. */
                $idurutHeader = (int) ($headerRow['idurut'] ?? 0);

                if ($idurutHeader > 0) {
                    $updateTrxHeader = [];

                    if ($paymenttype !== null) {
                        $updateTrxHeader['paymenttype'] = $paymenttype;
                    }

                    if ($polokal !== null) {
                        $updateTrxHeader['polokal'] = $polokal;
                    }

                    if (!empty($updateTrxHeader)) {
                        $this->db->table('sc_trx.lpb')
                            ->where('idurut', $idurutHeader)
                            ->update($updateTrxHeader);
                    }
                }

                $paramerror=" and userid='$nama' and modul='I.P.A.6'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/purchase/trans/lpb'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.P.A.6',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/purchase/trans/addLPB'));
            }



        }

    }


    // =================================== IMPORT LPB ===========================================
    //
    // Alur: unggah Excel -> validasi baris -> staging (sc_im.lpb_mst_imp / sc_im.lpb_dtl_imp)
    //       -> kroscek -> simpan final: tulis sc_tmp.lpb / sc_tmp.lpb_dtl (status 'E'),
    //       lalu status diubah 'F' sehingga trigger sc_tmp.tr_lpb_finalize() memposting ke
    //       sc_trx.lpb / sc_trx.lpb_dtl, menambah sc_trx.po_dtl.qtylpb dan membersihkan sc_tmp.

    /**
     * Halaman import penerimaan pembelian (LPB).
     * Data hasil unggah hanya masuk staging, belum menjadi transaksi.
     */
    public function importdataLPB()
    {
        $data['title'] = 'Import Penerimaan Pembelian';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu = 'I.P.A.6';
        $versirelease = 'I.P.A.6/01';
        $releasedate = date('2025-04-12 00:00:00');

        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows'];
        $data['y'] = $x['res'];
        $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version'] = $versidb;

        $role = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        if (!isset($data['dtl_akses']['a_input']) || trim((string) $data['dtl_akses']['a_input']) !== 't') {
            return redirect()->to(base_url('purchase/trans/lpb'))
                ->with('error', 'Anda tidak memiliki hak akses input Penerimaan Pembelian.');
        }

        $message = '';
        $success = $this->session->getFlashdata('success');
        $error = $this->session->getFlashdata('error');
        if (!empty($success)) {
            $message .= "<div class='alert alert-success'>" . $success . "</div>";
        }
        if (!empty($error)) {
            $message .= "<div class='alert alert-danger'>" . $error . "</div>";
        }
        $data['message'] = $message;

        $staging = $this->lpbImportLoadStaging($nama);
        $crosscheck = $this->lpbImportBuildDocs(
            $this->lpbImportStagingSources($staging['headers'], $staging['details']),
            $nama
        );

        $flashErrors = $this->session->getFlashdata('lpb_import_errors');

        $data['docs'] = $crosscheck['docs'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors) ? $flashErrors : $crosscheck['errors'];
        $data['canSave'] = ($crosscheck['ok'] && !empty($crosscheck['docs']));

        $totalNilai = 0.0;
        $totalDetail = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalNilai += (float) ($doc['total'] ?? 0);
            $totalDetail += count($doc['details'] ?? []);
        }
        $data['totalNilai'] = $totalNilai;
        $data['totalDetail'] = $totalDetail;

        return $this->template->render('purchase/lpb/v_import_lpb', $data);
    }

    /**
     * Unduh template import LPB. Template dibuat ulang setiap kali diunduh agar
     * urutan kolom selalu sama dengan kontrak lpbImportColumnMap().
     */
    public function templateImportLPB()
    {
        $redirect = base_url('purchase/trans/importdataLPB');
        $fileName = 'template_import_lpb.xlsx';
        $folder = WRITEPATH . 'uploads/import_lpb/';

        if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat pada server.');
        }

        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            return redirect()->to($redirect)->with('error', 'Library Excel (PhpSpreadsheet) tidak tersedia pada server.');
        }

        $path = $folder . $fileName;

        try {
            $kolom = array_keys($this->lpbImportColumnMap());

            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Import LPB');
            $sheet->fromArray($kolom, null, 'A1');
            $sheet->fromArray([
                'POB/0000/PB0000',
                'LPB/0000/PA0000',
                date('d/m/Y'),
                '0000000000000000',
                1,
                '00000000000000000000000000000000',
                'CONTOH NAMA SUPPLIER',
                'CONTOH NAMA BARANG',
                'CONTOH URAIAN PENERIMAAN',
                date('d/m/Y'),
            ], null, 'A2');

            foreach ($kolom as $i => $label) {
                $sheet->getColumnDimension(chr(65 + $i))->setWidth(26);
            }
            $sheet->getStyle('A1:' . chr(64 + count($kolom)) . '1')->getFont()->setBold(true);

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save($path);
            $spreadsheet->disconnectWorksheets();
        } catch (\Throwable $e) {
            log_message('error', 'templateImportLPB gagal membuat template: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Template import tidak dapat dibuat: ' . $e->getMessage());
        }

        return $this->response->download($path, null, true)->setFileName($fileName);
    }

    /** Kontrak kolom template import LPB (baris header pada file Excel). */
    private function lpbImportColumnMap(): array
    {
        return [
            'OBL'           => 'docnopo',
            'JURNAL'        => 'docno',
            'DATE_'         => 'docdate',
            'BRG'           => 'idbarang',
            'LNS'           => 'lns',
            'UNIQUEIDOBD'   => 'uniqueid',
            'NAMA_SUPPLIER' => 'namasupplier',
            'NAMA_BARANG'   => 'namabarang',
            'REMPD'         => 'description',
            'TGLKIRIM'      => 'tglkirim',
        ];
    }

    /** Daftar JURNAL (docno LPB) hasil unggahan terakhir milik user. */
    private function lpbImportSessionDocnos(): array
    {
        $list = $this->session->get('lpb_import_docnos');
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

    private function lpbImportSetSessionDocnos(array $docnos): void
    {
        $clean = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $clean[$docno] = $docno;
            }
        }

        $this->session->set('lpb_import_docnos', array_values($clean));
    }

    /**
     * Baca file import LPB. Sheet yang dipakai adalah sheet yang memuat baris
     * header template (JURNAL + UNIQUEIDOBD), karena file lama bisa memiliki
     * beberapa sheet.
     */
    private function lpbImportReadRows(string $path): array
    {
        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            throw new \RuntimeException('Library pembaca Excel (PhpSpreadsheet) tidak tersedia.');
        }

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $fallback = [];
        $hasil = null;

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, false, true, false);
            if ($index === 0) {
                $fallback = $rows;
            }

            foreach (array_slice($rows, 0, 10) as $row) {
                $cells = array_map(static fn($v) => strtoupper(trim((string) $v)), (array) $row);
                if (in_array('JURNAL', $cells, true) && in_array('UNIQUEIDOBD', $cells, true)) {
                    $hasil = $rows;
                    break 2;
                }
            }
        }

        $spreadsheet->disconnectWorksheets();

        return $hasil ?? $fallback;
    }

    /**
     * Tanggal import divalidasi ketat: hanya format yang didukung dan tanggal
     * harus benar-benar ada pada kalender (31/02 ditolak).
     */
    private function lpbImportParseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 0 && (float) $value < 100000
            && class_exists('\\PhpOffice\\PhpSpreadsheet\\Shared\\Date')) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        if (preg_match('/^(\d{1,2})[-\/. ](\d{1,2})[-\/. ](\d{2,4})$/', $value, $m)) {
            $tahun = (int) $m[3];
            if ($tahun < 100) {
                $tahun += 2000;
            }

            return checkdate((int) $m[2], (int) $m[1], $tahun)
                ? sprintf('%04d-%02d-%02d', $tahun, (int) $m[2], (int) $m[1])
                : null;
        }

        if (preg_match('/^(\d{4})[-\/. ](\d{1,2})[-\/. ](\d{1,2})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3])
                : null;
        }

        return null;
    }

    /**
     * Baca baris file import LPB menjadi dokumen (JURNAL / OBL) beserta daftar
     * UNIQUEIDOBD, sekaligus memvalidasi kolom wajib, format tanggal, penomoran
     * dokumen dan baris ganda di dalam file.
     */
    private function lpbImportParseRows(array $rows): array
    {
        $errors = [];
        $docs = [];

        if (empty($rows)) {
            return ['docs' => [], 'errors' => [['row' => 0, 'docno' => '', 'message' => 'File kosong, tidak ada baris yang dapat dibaca.']]];
        }

        $headerIndex = null;
        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $cells = array_map(static fn($v) => strtoupper(trim((string) $v)), (array) $row);
            if (in_array('JURNAL', $cells, true) && in_array('UNIQUEIDOBD', $cells, true)) {
                $headerIndex = $idx;
                break;
            }
        }
        if ($headerIndex === null) {
            return ['docs' => [], 'errors' => [['row' => 1, 'docno' => '', 'message' => 'Baris header template (JURNAL dan UNIQUEIDOBD) tidak ditemukan. Gunakan template import LPB.']]];
        }

        $columnMap = $this->lpbImportColumnMap();
        $headerCells = array_map(static fn($v) => strtoupper(trim((string) $v)), (array) $rows[$headerIndex]);

        $index = [];
        foreach ($headerCells as $i => $label) {
            if (isset($columnMap[$label])) {
                $index[$columnMap[$label]] = $i;
            }
        }

        $wajib = ['docnopo' => 'OBL', 'docno' => 'JURNAL', 'idbarang' => 'BRG', 'uniqueid' => 'UNIQUEIDOBD'];
        $missing = [];
        foreach ($wajib as $key => $label) {
            if (!array_key_exists($key, $index)) {
                $missing[] = $label;
            }
        }
        if (!empty($missing)) {
            return ['docs' => [], 'errors' => [['row' => $headerIndex + 1, 'docno' => '', 'message' => 'Kolom template belum lengkap: ' . implode(', ', $missing) . '.']]];
        }

        $today = date('Y-m-d');
        $seen = [];

        foreach (array_slice($rows, $headerIndex + 1, null, true) as $offset => $row) {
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

            $docno = strtoupper($cell('docno'));
            $docnopo = strtoupper($cell('docnopo'));
            $idbarang = strtoupper($cell('idbarang'));
            $uniqueid = strtoupper($cell('uniqueid'));

            $rowErrors = [];

            if ($docno === '') {
                $rowErrors[] = 'JURNAL wajib diisi.';
            } elseif (strlen($docno) > 30) {
                $rowErrors[] = 'JURNAL maksimal 30 karakter.';
            } elseif (strpos($docno, 'LPB/') !== 0) {
                $rowErrors[] = 'JURNAL harus berawalan LPB/ (import ini hanya untuk penerimaan, bukan retur).';
            }

            if ($docnopo === '') {
                $rowErrors[] = 'OBL (nomor PO) wajib diisi.';
            } elseif (strlen($docnopo) > 30) {
                $rowErrors[] = 'OBL maksimal 30 karakter.';
            }

            if ($idbarang === '') {
                $rowErrors[] = 'BRG (kode barang) wajib diisi.';
            } elseif (strlen($idbarang) > 20) {
                $rowErrors[] = 'BRG maksimal 20 karakter.';
            }

            if ($uniqueid === '') {
                $rowErrors[] = 'UNIQUEIDOBD wajib diisi.';
            } elseif (!preg_match('/^[0-9A-F]{32,64}$/', $uniqueid)) {
                $rowErrors[] = 'UNIQUEIDOBD harus berupa kode hex 32 sampai 64 karakter.';
            } elseif ($docno !== '' && isset($seen[$docno][$uniqueid])) {
                $rowErrors[] = 'Baris ganda: UNIQUEIDOBD ini sudah dipakai pada baris ' . $seen[$docno][$uniqueid] . ' untuk JURNAL ' . $docno . '.';
            }

            $dateRaw = $cell('docdate');
            $docdate = $dateRaw === '' ? $today : $this->lpbImportParseDate($dateRaw);
            if ($docdate === null) {
                $rowErrors[] = 'DATE_ tidak valid, gunakan format DD/MM/YYYY dan tanggal harus ada pada kalender.';
            }

            if (!empty($rowErrors)) {
                $errors[] = ['row' => $excelRow, 'docno' => $docno, 'message' => implode(' ', $rowErrors)];
                continue;
            }

            $seen[$docno][$uniqueid] = $excelRow;

            if (!isset($docs[$docno])) {
                $docs[$docno] = [
                    'docno'       => $docno,
                    'docnopo'     => $docnopo,
                    'docdate'     => $docdate,
                    'description' => $cell('description'),
                    'items'       => [],
                ];
            }

            if ($docs[$docno]['docnopo'] !== $docnopo) {
                $errors[] = [
                    'row'     => $excelRow,
                    'docno'   => $docno,
                    'message' => 'Satu JURNAL hanya boleh berisi satu nomor PO (OBL). Baris ini memakai PO ' . $docnopo
                        . ', sedangkan dokumen sudah memakai PO ' . $docs[$docno]['docnopo'] . '.',
                ];
                continue;
            }

            $docs[$docno]['items'][] = [
                'uniqueid'  => $uniqueid,
                'idbarang'  => $idbarang,
                'excel_row' => $excelRow,
            ];
        }

        if (empty($docs) && empty($errors)) {
            $errors[] = ['row' => 0, 'docno' => '', 'message' => 'File tidak berisi baris data yang dapat diimport.'];
        }

        return ['docs' => array_values($docs), 'errors' => $errors];
    }

    /**
     * Ambil data staging LPB milik user yang login untuk JURNAL hasil unggahan
     * terakhir (session lpb_import_docnos), supaya draft manual tidak tercampur.
     */
    private function lpbImportLoadStaging(string $nama): array
    {
        $docnos = array_keys($this->lpbImportSessionDocnos());
        if (empty($docnos)) {
            return ['headers' => [], 'details' => []];
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));

        $sqlDetail = "SELECT d.idurut, BTRIM(d.docno::text) AS docno, BTRIM(d.docnopo::text) AS docnopo,
                             d.uniqueid, d.idbarang, d.nmbarang, d.unit, d.qty, d.harga, d.nilai,
                             d.batch, d.etd, d.etdnotes, d.idgudang, d.idtax, d.currcode, d.kurs,
                             d.nilaikonversi, d.nilaipajak, d.uniqueidpo, d.capexno,
                             d.descriptionpo, d.descriptionpp, d.idprincipal, d.qtybonus,
                             d.multidisc, d.volitem, d.biaya, d.biaya2
                        FROM sc_im.lpb_dtl_imp d
                       WHERE BTRIM(COALESCE(d.inputby::text, '')) = ?
                         AND d.docno IN (" . $in . ")
                       ORDER BY d.docno, d.idurut";

        $binds = array_merge([$nama], $docnos);
        $details = $this->db->query($sqlDetail, $binds)->getResultArray();

        $sqlHeader = "SELECT BTRIM(docno::text) AS docno, docdate, pemohon, keterangan, status, total_item
                        FROM sc_im.lpb_mst_imp
                       WHERE BTRIM(COALESCE(cabang::text, '')) = ''
                         AND docno IN (" . $in . ")";

        $headers = [];
        foreach ($this->db->query($sqlHeader, $docnos)->getResultArray() as $row) {
            $headers[trim((string) $row['docno'])] = $row;
        }

        return ['headers' => $headers, 'details' => $details];
    }

    /**
     * Susun data staging menjadi kumpulan dokumen sumber (docno, docnopo, item)
     * yang bentuknya sama dengan hasil pembacaan file Excel supaya validasi
     * staging dan validasi file memakai jalur yang sama.
     */
    private function lpbImportStagingSources(array $headers, array $details): array
    {
        $grouped = [];

        foreach ($details as $row) {
            $docno = trim((string) ($row['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }

            if (!isset($grouped[$docno])) {
                $header = $headers[$docno] ?? [];
                $docdate = trim((string) ($header['docdate'] ?? ''));

                $grouped[$docno] = [
                    'docno'       => $docno,
                    'docnopo'     => trim((string) ($row['docnopo'] ?? '')),
                    'docdate'     => $docdate !== '' ? $docdate : date('Y-m-d'),
                    'description' => '',
                    'items'       => [],
                ];
            }

            $grouped[$docno]['items'][] = [
                'uniqueid'  => trim((string) ($row['uniqueid'] ?? '')),
                'idbarang'  => trim((string) ($row['idbarang'] ?? '')),
                'excel_row' => (int) ($row['idurut'] ?? 0),
            ];
        }

        return array_values($grouped);
    }

    /**
     * Validasi dokumen sumber (hasil baca file maupun staging) terhadap data
     * transaksi dan hitung ulang qty/nilai dari sisa qty PO.
     *
     * Aturan: qty yang diterima = sisa qty PO (qty - qtylpb - qtyvoid), jadi
     * template import tidak memuat kolom qty. Dipakai bersama oleh proses
     * upload dan halaman staging agar aturannya identik.
     */
    private function lpbImportBuildDocs(array $sources, string $nama): array
    {
        $docs = [];
        $errors = [];

        if (empty($sources)) {
            return ['docs' => [], 'errors' => [], 'ok' => false];
        }

        $docnos = [];
        $poDocnos = [];
        $uniqueids = [];
        foreach ($sources as $src) {
            $docnos[] = trim((string) $src['docno']);
            $poDocnos[trim((string) $src['docnopo'])] = trim((string) $src['docnopo']);
            foreach ($src['items'] as $item) {
                $uid = strtoupper(trim((string) ($item['uniqueid'] ?? '')));
                if ($uid !== '') {
                    $uniqueids[$uid] = $uid;
                }
            }
        }

        $poLines = $this->lpbImportFetchPoLines(array_values($uniqueids));
        $usedUids = $this->lpbImportFetchUsedUniqueids(array_values($uniqueids));
        $existing = $this->lpbImportFetchExistingLpb($docnos);
        $poHeaders = $this->lpbImportFetchPoHeaders(array_values($poDocnos));

        $branchId = trim((string) $this->session->get('idbranchjob'));
        $canChooseBranch = $this->ppCanChooseAnyBranch();

        foreach ($sources as $src) {
            $docno = trim((string) $src['docno']);
            $docnopo = trim((string) $src['docnopo']);
            if ($docno === '') {
                continue;
            }

            $poHeader = $poHeaders[$docnopo] ?? null;

            $docErrors = [];
            $details = [];
            $total = 0.0;
            $totalPajak = 0.0;
            $seen = [];

            if (isset($existing[$docno])) {
                $docErrors[] = 'JURNAL ' . $docno . ' sudah ada pada transaksi LPB.';
            }

            if (!$poHeader) {
                $docErrors[] = 'PO ' . $docnopo . ' tidak ditemukan pada transaksi PO.';
            } else {
                $poBranch = trim((string) ($poHeader['cabang'] ?? ''));
                if (!$canChooseBranch && $branchId !== '' && $poBranch !== '' && $poBranch !== $branchId) {
                    $docErrors[] = 'PO ' . $docnopo . ' milik cabang ' . $poBranch
                        . ', sedangkan cabang login Anda ' . $branchId . '.';
                }
            }

            $lineNo = 0;
            foreach ($src['items'] as $item) {
                $lineNo++;
                $uid = strtoupper(trim((string) ($item['uniqueid'] ?? '')));
                $idbarang = strtoupper(trim((string) ($item['idbarang'] ?? '')));
                $ref = ((int) ($item['excel_row'] ?? 0)) > 0 ? 'Baris ' . $item['excel_row'] : 'Baris ' . $lineNo;

                $rowErrors = [];
                if ($uid === '') {
                    $rowErrors[] = 'UNIQUEIDOBD kosong.';
                } elseif (isset($seen[$uid])) {
                    $rowErrors[] = 'UNIQUEIDOBD ganda di dalam dokumen ini.';
                }
                $seen[$uid] = true;

                $poLine = $uid !== '' ? ($poLines[$uid] ?? null) : null;
                $sisa = 0.0;

                if ($uid !== '' && !$poLine) {
                    $rowErrors[] = 'UNIQUEIDOBD tidak ditemukan pada data PO.';
                }

                if ($poLine) {
                    if (strtoupper(trim((string) $poLine['docno'])) !== strtoupper($docnopo)) {
                        $rowErrors[] = 'UNIQUEIDOBD milik PO ' . trim((string) $poLine['docno']) . '.';
                    }
                    if ($idbarang !== '' && strtoupper(trim((string) $poLine['idbarang'])) !== $idbarang) {
                        $rowErrors[] = 'BRG tidak sesuai barang pada PO (' . trim((string) $poLine['idbarang']) . ').';
                    }
                    if (strlen(trim((string) $poLine['uniqueid'])) > 64) {
                        $rowErrors[] = 'UNIQUEIDOBD pada PO lebih dari 64 karakter sehingga tidak dapat diproses.';
                    }
                    if (isset($usedUids[$uid])) {
                        $rowErrors[] = 'Barang sudah diterima pada LPB ' . $usedUids[$uid] . '.';
                    }

                    $sisa = (float) $poLine['qty']
                        - (float) ($poLine['qtylpb'] ?? 0)
                        - (float) ($poLine['qtyvoid'] ?? 0);

                    if ($sisa <= 0.00001) {
                        $rowErrors[] = 'Sisa qty PO sudah 0 (qty ' . $this->formatLpbNumber((float) $poLine['qty'])
                            . ', sudah diterima ' . $this->formatLpbNumber((float) ($poLine['qtylpb'] ?? 0))
                            . ', void ' . $this->formatLpbNumber((float) ($poLine['qtyvoid'] ?? 0)) . ').';
                    }
                }

                $headerTax = trim((string) ($poHeader['idtax'] ?? ''));
                $lineTax = trim((string) ($poLine['idtax'] ?? ''));
                $lineCurr = trim((string) ($poLine['currcode'] ?? ''));
                $headerCurr = trim((string) ($poHeader['currcode'] ?? 'IDR'));
                $kurs = (float) ($poLine['kurs'] ?? 0);
                if ($kurs <= 0) {
                    $kurs = 1;
                }

                $detail = [
                    'line'          => $lineNo,
                    'source_row'    => (int) ($item['excel_row'] ?? 0),
                    'docno'         => $docno,
                    'docnopo'       => $docnopo,
                    'uniqueid'      => $poLine ? trim((string) $poLine['uniqueid']) : $uid,
                    'uniqueidpo'    => trim((string) ($poLine['uniqueidpo'] ?? '')),
                    'idbarang'      => $poLine ? trim((string) $poLine['idbarang']) : $idbarang,
                    'nmbarang'      => trim((string) ($poLine['nmbarang'] ?? '')),
                    'idprincipal'   => '',
                    'idgudang'      => trim((string) ($poLine['deflocation'] ?? '')),
                    'unit'          => trim((string) ($poLine['unit'] ?? '')),
                    'qty'           => 0.0,
                    'qtybonus'      => (float) ($poLine['qtybonus'] ?? 0),
                    'harga'         => (float) ($poLine['harga'] ?? 0),
                    'multidisc'     => (float) ($poLine['multidisc'] ?? 0),
                    'nilai'         => 0.0,
                    'descriptionpo' => trim((string) ($poLine['descriptionpo'] ?? '')),
                    'descriptionpp' => trim((string) ($poLine['descriptionpp'] ?? '')),
                    'capexno'       => trim((string) ($poLine['capexno'] ?? '')),
                    'batch'         => trim((string) ($poLine['batch'] ?? '')),
                    'etd'           => trim((string) ($poLine['etd'] ?? '')),
                    'etdnotes'      => trim((string) ($poLine['etdnotes'] ?? '')),
                    'idtax'         => $lineTax !== '' ? $lineTax : $headerTax,
                    'currcode'      => $lineCurr !== '' ? $lineCurr : $headerCurr,
                    'kurs'          => $kurs,
                    'nilaikonversi' => 0.0,
                    'nilaipajak'    => 0.0,
                    'sisa_qty'      => round(max(0, $sisa), 4),
                    'row_status'    => 'OK',
                    'row_error'     => '',
                ];

                if (empty($rowErrors) && $poLine) {
                    $harga = (float) $detail['harga'];
                    $nilaiAwal = $sisa * $harga;
                    $nilai = $nilaiAwal - ($nilaiAwal * ((float) $detail['multidisc'] / 100));

                    $detail['qty'] = round($sisa, 4);
                    $detail['nilai'] = round($nilai, 2);
                    $detail['nilaikonversi'] = round($nilai * (float) $detail['kurs'], 2);
                    $detail['nilaipajak'] = round($nilai * ($this->lpbImportTaxPercent($detail['idtax']) / 100), 2);

                    $total += $detail['nilai'];
                    $totalPajak += $detail['nilaipajak'];
                } else {
                    $detail['row_status'] = 'ERROR';
                    $detail['row_error'] = implode(' ', $rowErrors);
                    $docErrors[] = $ref . ' (' . $uid . '): ' . $detail['row_error'];
                }

                $details[] = $detail;
            }

            $poIsinclusive = strtoupper(trim((string) ($poHeader['isinclusive'] ?? 'NO')));
            $poPayment = strtoupper(trim((string) ($poHeader['paymenttype'] ?? '')));
            $poPolokal = strtoupper(trim((string) ($poHeader['polokal'] ?? '')));

            $docDate = trim((string) ($src['docdate'] ?? ''));
            $keterangan = trim((string) ($src['description'] ?? ''));
            if ($keterangan === '' && $poHeader) {
                $keterangan = trim((string) ($poHeader['keterangan'] ?? ''));
            }

            $docStatus = empty($docErrors) ? 'VALID' : 'ERROR';
            foreach ($docErrors as $pesan) {
                $errors[] = ['row' => '', 'docno' => $docno, 'message' => $pesan];
            }

            $docs[] = [
                'docno'          => $docno,
                'docnopo'        => $docnopo,
                'docdate'        => $docDate !== '' ? $docDate : date('Y-m-d'),
                'keterangan'     => $keterangan,
                'pemohon'        => strtoupper($nama),
                'kdsupplier'     => trim((string) ($poHeader['kdsupplier'] ?? '')),
                'nmsupplier'     => trim((string) ($poHeader['nmsupplier'] ?? '')),
                'alamatsupplier' => trim((string) ($poHeader['alamatsupplier'] ?? '')),
                'cabang'         => trim((string) ($poHeader['cabang'] ?? '')),
                'jthtempo'       => (float) ($poHeader['jthtempo'] ?? 0),
                'idtax'          => trim((string) ($poHeader['idtax'] ?? '')),
                'isinclusive'    => $poIsinclusive === 'YES' ? 'YES' : 'NO',
                'currcode'       => trim((string) ($poHeader['currcode'] ?? 'IDR')),
                'kurs'           => max(1, (float) ($poHeader['kurs'] ?? 1)),
                'paymenttype'    => in_array($poPayment, ['LC', 'TT', 'CASH', 'GIRO'], true) ? $poPayment : '',
                'polokal'        => in_array($poPolokal, ['LOKAL', 'IMPORT'], true) ? $poPolokal : '',
                'details'        => $details,
                'total'          => round($total, 2),
                'total_pajak'    => round($totalPajak, 2),
                'status'         => $docStatus,
                'errors'         => $docErrors,
            ];
        }

        $ok = empty($errors);
        foreach ($docs as $doc) {
            if (($doc['status'] ?? '') !== 'VALID') {
                $ok = false;
                break;
            }
        }

        return ['docs' => $docs, 'errors' => $errors, 'ok' => $ok];
    }

    /**
     * Ambil baris PO (sc_trx.po_dtl) berdasarkan daftar UNIQUEIDOBD.
     * Key hasil: UNIQUEIDOBD huruf besar tanpa spasi.
     */
    private function lpbImportFetchPoLines(array $uniqueids): array
    {
        $out = [];
        $ids = [];
        foreach ($uniqueids as $uid) {
            $uid = strtoupper(trim((string) $uid));
            if ($uid !== '') {
                $ids[$uid] = $uid;
            }
        }
        if (empty($ids)) {
            return $out;
        }

        foreach (array_chunk(array_values($ids), 400) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));

            $sql = "SELECT BTRIM(p.docno::text) AS docno, p.uniqueid, p.uniqueidpo, p.idbarang, p.nmbarang,
                           p.unit, p.qty, p.qtybonus, p.harga, p.multidisc, p.idtax, p.currcode, p.kurs,
                           p.qtylpb, p.qtyvoid, p.batch, p.etd, p.etdnotes, p.capexno,
                           p.descriptionpo, p.descriptionpp
                      FROM sc_trx.po_dtl p
                     WHERE LOWER(BTRIM(p.uniqueid::text)) IN (" . $in . ")";

            $binds = array_map(static fn($v) => strtolower($v), $chunk);
            foreach ($this->db->query($sql, $binds)->getResultArray() as $row) {
                $key = strtoupper(trim((string) $row['uniqueid']));
                $row['idbarang'] = trim((string) ($row['idbarang'] ?? ''));
                $out[$key] = $row;
            }
        }

        if (!empty($out)) {
            $lokasi = $this->lpbImportFetchDefLocations(array_column($out, 'idbarang'));
            foreach ($out as $key => $row) {
                $out[$key]['deflocation'] = $lokasi[strtoupper(trim((string) $row['idbarang']))] ?? '';
            }
        }

        return $out;
    }

    /** Lokasi gudang default barang (sc_mst.mbarang.deflocation). */
    private function lpbImportFetchDefLocations(array $idbarangs): array
    {
        $out = [];
        $ids = [];
        foreach ($idbarangs as $id) {
            $id = strtoupper(trim((string) $id));
            if ($id !== '') {
                $ids[$id] = $id;
            }
        }
        if (empty($ids)) {
            return $out;
        }

        foreach (array_chunk(array_values($ids), 400) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT UPPER(BTRIM(idbarang::text)) AS idbarang,
                           MAX(BTRIM(COALESCE(deflocation::text, ''))) AS deflocation
                      FROM sc_mst.mbarang
                     WHERE UPPER(BTRIM(idbarang::text)) IN (" . $in . ")
                     GROUP BY 1";

            foreach ($this->db->query($sql, $chunk)->getResultArray() as $row) {
                $out[strtoupper(trim((string) $row['idbarang']))] = trim((string) ($row['deflocation'] ?? ''));
            }
        }

        return $out;
    }

    /** UNIQUEIDOBD yang sudah pernah dipakai pada LPB final (sc_trx.lpb_dtl). */
    private function lpbImportFetchUsedUniqueids(array $uniqueids): array
    {
        $out = [];
        $ids = [];
        foreach ($uniqueids as $uid) {
            $uid = strtoupper(trim((string) $uid));
            if ($uid !== '') {
                $ids[$uid] = $uid;
            }
        }
        if (empty($ids)) {
            return $out;
        }

        foreach (array_chunk(array_values($ids), 400) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT LOWER(BTRIM(uniqueid::text)) AS uid, MIN(BTRIM(docno::text)) AS docno
                      FROM sc_trx.lpb_dtl
                     WHERE LOWER(BTRIM(COALESCE(uniqueid::text, ''))) IN (" . $in . ")
                     GROUP BY 1";

            $binds = array_map(static fn($v) => strtolower($v), $chunk);
            foreach ($this->db->query($sql, $binds)->getResultArray() as $row) {
                $out[strtoupper(trim((string) $row['uid']))] = trim((string) ($row['docno'] ?? ''));
            }
        }

        return $out;
    }

    /** JURNAL (docno LPB) yang sudah ada pada transaksi final. */
    private function lpbImportFetchExistingLpb(array $docnos): array
    {
        $out = [];
        $list = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $list[$docno] = $docno;
            }
        }
        if (empty($list)) {
            return $out;
        }

        foreach (array_chunk(array_values($list), 400) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT DISTINCT BTRIM(docno::text) AS docno FROM sc_trx.lpb WHERE docno IN (" . $in . ")";

            foreach ($this->db->query($sql, $chunk)->getResultArray() as $row) {
                $out[trim((string) $row['docno'])] = true;
            }
        }

        return $out;
    }

    /** Header PO (sc_trx.po) untuk supplier, pajak, kurs dan tipe pembayaran LPB. */
    private function lpbImportFetchPoHeaders(array $docnos): array
    {
        $out = [];
        $list = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $list[$docno] = $docno;
            }
        }
        if (empty($list)) {
            return $out;
        }

        foreach (array_chunk(array_values($list), 400) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT BTRIM(docno::text) AS docno, BTRIM(COALESCE(cabang::text, '')) AS cabang,
                           kdsupplier, nmsupplier, alamatsupplier, jthtempo, idtax, isinclusive,
                           currcode, kurs, keterangan, paymenttype, polokal, status
                      FROM sc_trx.po
                     WHERE docno IN (" . $in . ")";

            foreach ($this->db->query($sql, $chunk)->getResultArray() as $row) {
                $out[trim((string) $row['docno'])] = $row;
            }
        }

        return $out;
    }

    /** Total persen pajak untuk satu kode pajak (sc_mst.tax_dtl). */
    private function lpbImportTaxPercent(string $idtax): float
    {
        static $cache = [];

        $idtax = strtoupper(trim($idtax));
        if ($idtax === '' || $idtax === 'NON') {
            return 0.0;
        }

        if (!array_key_exists($idtax, $cache)) {
            $rows = $this->db->table('sc_mst.tax_dtl')
                ->select('percentation')
                ->where('idtax', $idtax)
                ->get()
                ->getResultArray();

            $cache[$idtax] = array_sum(array_map(
                static fn($row) => (float) ($row['percentation'] ?? 0),
                $rows
            ));
        }

        return (float) $cache[$idtax];
    }

    /** Hapus staging LPB milik user untuk JURNAL tertentu. */
    private function lpbImportDeleteStaging(string $nama, array $docnos): void
    {
        $list = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $list[$docno] = $docno;
            }
        }
        if (empty($list)) {
            return;
        }

        $db = $this->db;

        $db->table('sc_im.lpb_dtl_imp')
            ->where('inputby', $nama)
            ->whereIn('docno', array_values($list))
            ->delete();

        $db->table('sc_im.lpb_mst_imp')
            ->whereIn('docno', array_values($list))
            ->where("BTRIM(COALESCE(cabang::text, '')) = ''", null, false)
            ->delete();
    }

    /**
     * Upload file import LPB: baca file, validasi, lalu tulis ke staging
     * (sc_im.lpb_mst_imp / sc_im.lpb_dtl_imp) milik user. Belum menyentuh transaksi.
     */
    public function prosesImportLPB()
    {
        set_time_limit(300);
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('purchase/trans/importdataLPB');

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
        if ($file->getSize() > 15 * 1024 * 1024) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 15 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_lpb/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama);
        $newName = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportLPB gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->lpbImportReadRows($path);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportLPB gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }
        @unlink($path);

        $parsed = $this->lpbImportParseRows($rows);
        if (!empty($parsed['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid. Perbaiki file lalu unggah ulang.')
                ->with('lpb_import_errors', $this->lpbImportLimitErrors($parsed['errors']));
        }

        $resolved = $this->lpbImportBuildDocs($parsed['docs'], $nama);
        if (!$resolved['ok'] || empty($resolved['docs'])) {
            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: data PO belum dapat diproses. Periksa daftar temuan lalu perbaiki file.')
                ->with('lpb_import_errors', $this->lpbImportLimitErrors($resolved['errors']));
        }

        $docs = $resolved['docs'];
        $docnos = [];
        foreach ($docs as $doc) {
            $docnos[] = $doc['docno'];
        }

        $db = $this->db;
        $now = date('Y-m-d H:i:s');
        $lama = array_keys($this->lpbImportSessionDocnos());

        $db->transBegin();
        $jumlahDetail = 0;

        try {
            if (!empty($lama)) {
                $this->lpbImportDeleteStaging($nama, $lama);
            }
            $this->lpbImportDeleteStaging($nama, $docnos);

            foreach ($docs as $doc) {
                $db->table('sc_im.lpb_mst_imp')->insert([
                    'docno'       => $doc['docno'],
                    'docdate'     => $doc['docdate'],
                    'cabang'      => '',
                    'pemohon'     => $doc['pemohon'],
                    'idtax'       => $doc['idtax'],
                    'isinclusive' => $doc['isinclusive'],
                    'currcode'    => $doc['currcode'],
                    'kurs'        => $doc['kurs'],
                    'keterangan'  => strtoupper((string) $doc['keterangan']),
                    'status'      => 'E',
                    'inputby'     => $nama,
                    'inputdate'   => $now,
                    'doctype'     => 'GR',
                    'total_item'  => count($doc['details']),
                ]);

                $rowsDtl = [];
                foreach ($doc['details'] as $dtl) {
                    $rowsDtl[] = $this->lpbImportStagingRow($dtl, $nama, $now);
                    $jumlahDetail++;
                }

                foreach (array_chunk($rowsDtl, 200) as $chunk) {
                    $db->table('sc_im.lpb_dtl_imp')->insertBatch($chunk);
                }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportLPB gagal menyimpan staging: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $e->getMessage());
        }

        $this->lpbImportSetSessionDocnos($docnos);

        return redirect()->to($redirect)->with(
            'success',
            'Upload berhasil: ' . count($docnos) . ' dokumen / ' . $jumlahDetail
            . ' baris detail masuk ke staging. Periksa hasil kroscek sebelum simpan final.'
        );
    }

    /** Susun satu baris staging sc_im.lpb_dtl_imp dari detail tervalidasi. */
    private function lpbImportStagingRow(array $dtl, string $nama, string $now): array
    {
        $etd = trim((string) ($dtl['etd'] ?? ''));
        if ($etd === '' || strpos($etd, '0000-00-00') === 0) {
            $etd = null;
        }

        return [
            'docno'         => $dtl['docno'],
            'docnopo'       => $dtl['docnopo'],
            'uniqueid'      => $dtl['uniqueid'],
            'uniqueidpo'    => $dtl['uniqueidpo'],
            'idbarang'      => mb_substr((string) $dtl['idbarang'], 0, 20),
            'nmbarang'      => mb_substr((string) $dtl['nmbarang'], 0, 150),
            'idprincipal'   => mb_substr((string) $dtl['idprincipal'], 0, 20),
            'idgudang'      => mb_substr((string) $dtl['idgudang'], 0, 30),
            'unit'          => mb_substr((string) $dtl['unit'], 0, 20),
            'qty'           => $dtl['qty'],
            'qtybonus'      => $dtl['qtybonus'],
            'harga'         => $dtl['harga'],
            'multidisc'     => $dtl['multidisc'],
            'nilai'         => $dtl['nilai'],
            'descriptionpo' => $dtl['descriptionpo'],
            'descriptionpp' => $dtl['descriptionpp'],
            'capexno'       => mb_substr((string) $dtl['capexno'], 0, 30),
            'batch'         => mb_substr((string) $dtl['batch'], 0, 100),
            'etd'           => $etd,
            'etdnotes'      => mb_substr((string) $dtl['etdnotes'], 0, 100),
            'idtax'         => mb_substr((string) $dtl['idtax'], 0, 20),
            'currcode'      => mb_substr((string) $dtl['currcode'], 0, 3),
            'kurs'          => $dtl['kurs'],
            'nilaikonversi' => $dtl['nilaikonversi'],
            'nilaipajak'    => $dtl['nilaipajak'],
            'status'        => 'E',
            'inputby'       => $nama,
            'inputdate'     => $now,
            'doctype'       => 'GR',
        ];
    }

    /** Batasi jumlah temuan yang disimpan pada flashdata agar tidak membengkak. */
    private function lpbImportLimitErrors(array $errors): array
    {
        $max = 200;
        if (count($errors) <= $max) {
            return $errors;
        }

        $potong = array_slice($errors, 0, $max);
        $potong[] = [
            'row'     => '',
            'docno'   => '',
            'message' => 'Masih ada ' . (count($errors) - $max) . ' temuan lain yang tidak ditampilkan. Perbaiki file lalu unggah ulang.',
        ];

        return $potong;
    }

    /**
     * Simpan final: kroscek ulang staging, tulis ke sc_tmp.lpb / sc_tmp.lpb_dtl
     * lalu ubah status E -> F sehingga trigger sc_tmp.tr_lpb_finalize()
     * memposting ke sc_trx.lpb / sc_trx.lpb_dtl sekaligus menambah qtylpb PO.
     * Staging import dibersihkan setelah semua dokumen berhasil.
     */
    public function simpanFinalImportLPB()
    {
        set_time_limit(300);
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('purchase/trans/importdataLPB');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $staging = $this->lpbImportLoadStaging($nama);
        if (empty($staging['details'])) {
            return redirect()->to($redirect)->with('error', 'Tidak ada data staging yang dapat disimpan.');
        }

        $crosscheck = $this->lpbImportBuildDocs(
            $this->lpbImportStagingSources($staging['headers'], $staging['details']),
            $nama
        );

        if (!$crosscheck['ok'] || empty($crosscheck['docs'])) {
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada temuan pada data staging.')
                ->with('lpb_import_errors', $this->lpbImportLimitErrors($crosscheck['errors']));
        }

        $docs = $crosscheck['docs'];

        /* ====== GUARD PERIODE SAAT SIMPAN FINAL IMPORT ======
         * Tanggal dokumen tidak boleh melewati periode login dan tidak boleh
         * berada pada periode yang sudah TUTUP (sc_trx.closeperiod).
         */
        foreach ($docs as $doc) {
            $periodeError = $this->lpbPeriodeError($doc['docdate'] ?? '');

            if ($periodeError !== null) {
                return redirect()->to($redirect)
                    ->with('error', 'Simpan final dibatalkan pada JURNAL '
                        . ($doc['docno'] ?? '-') . ': ' . $periodeError);
            }
        }
        /* ==================================================== */

        $docnos = [];
        foreach ($docs as $doc) {
            $docnos[] = $doc['docno'];
        }

        $db = $this->db;
        $now = date('Y-m-d H:i:s');
        $sessionBranch = trim((string) $this->session->get('idbranchjob'));
        $canChooseBranch = $this->ppCanChooseAnyBranch();

        $db->transBegin();

        try {
            // 1. Pastikan belum ada dokumen final dengan JURNAL yang sama.
            $duplikat = $this->lpbImportFetchExistingLpb($docnos);
            if (!empty($duplikat)) {
                throw new \RuntimeException(
                    'JURNAL berikut sudah ada pada transaksi final: ' . implode(', ', array_keys($duplikat)) . '.'
                );
            }

            // 2. Pastikan JURNAL ini belum dipakai pada draft LPB (sc_tmp.lpb).
            $in = implode(',', array_fill(0, count($docnos), '?'));
            $tmpDraft = $db->query(
                "SELECT BTRIM(docno::text) AS docno, BTRIM(COALESCE(inputby::text, '')) AS inputby
                   FROM sc_tmp.lpb
                  WHERE docno IN (" . $in . ")
                  LIMIT 1",
                $docnos
            )->getRowArray();

            if ($tmpDraft) {
                $pemilik = trim((string) ($tmpDraft['inputby'] ?? ''));
                $pesan = strcasecmp($pemilik, $nama) === 0
                    ? 'JURNAL ' . trim((string) $tmpDraft['docno']) . ' masih ada pada draft LPB Anda. Selesaikan atau batalkan draft tersebut dahulu.'
                    : 'JURNAL ' . trim((string) $tmpDraft['docno']) . ' sedang dipakai pada draft LPB pengguna lain (' . $pemilik . ').';

                throw new \RuntimeException($pesan);
            }

            // 3. Bersihkan sisa draft sc_tmp untuk JURNAL ini agar tidak dobel.
            $db->table('sc_tmp.lpb_dtl')->whereIn('docno', $docnos)->delete();
            $db->table('sc_tmp.lpb')->whereIn('docno', $docnos)->delete();

            foreach ($docs as $doc) {
                $cabang = $doc['cabang'];
                if ($canChooseBranch || $sessionBranch === '') {
                    $cabang = $doc['cabang'] !== '' ? $doc['cabang'] : $sessionBranch;
                } else {
                    $cabang = $sessionBranch;
                }

                $dpp = (float) $doc['total'];
                $jumlahPajak = (float) $doc['total_pajak'];

                $db->table('sc_tmp.lpb')->insert([
                    'docno'          => $doc['docno'],
                    'docdate'        => $doc['docdate'],
                    'cabang'         => $cabang,
                    'pemohon'        => $doc['pemohon'],
                    'kdsupplier'     => mb_substr(strtoupper((string) $doc['kdsupplier']), 0, 30),
                    'nmsupplier'     => mb_substr(strtoupper((string) $doc['nmsupplier']), 0, 250),
                    'alamatsupplier' => strtoupper((string) $doc['alamatsupplier']),
                    'jthtempo'       => $doc['jthtempo'],
                    'biayavol'       => 0,
                    'biayavol2'      => 0,
                    'nosj'           => '',
                    'nofaktur'       => '',
                    'idtax'          => mb_substr((string) $doc['idtax'], 0, 20),
                    'isinclusive'    => $doc['isinclusive'],
                    'currcode'       => mb_substr((string) $doc['currcode'], 0, 3),
                    'kurs'           => $doc['kurs'],
                    'dpp'            => number_format($dpp, 2, '.', ''),
                    'jumlahpajak'    => number_format($jumlahPajak, 2, '.', ''),
                    'total'          => number_format($dpp + $jumlahPajak, 2, '.', ''),
                    'keterangan'     => strtoupper((string) $doc['keterangan']),
                    'status'         => 'E',
                    'inputby'        => $nama,
                    'inputdate'      => $now,
                    'paymenttype'    => $doc['paymenttype'] !== '' ? $doc['paymenttype'] : null,
                    'polokal'        => $doc['polokal'] !== '' ? $doc['polokal'] : null,
                ]);

                $rowsDtl = [];
                $viewOrder = 1;
                foreach ($doc['details'] as $dtl) {
                    $etd = trim((string) $dtl['etd']);
                    if ($etd === '' || strpos($etd, '0000-00-00') === 0) {
                        $etd = null;
                    }

                    $rowsDtl[] = [
                        'docno'         => $doc['docno'],
                        'docnopo'       => $dtl['docnopo'],
                        'uniqueid'      => $dtl['uniqueid'],
                        'uniqueidpo'    => $dtl['uniqueidpo'],
                        'idbarang'      => mb_substr((string) $dtl['idbarang'], 0, 20),
                        'nmbarang'      => mb_substr((string) $dtl['nmbarang'], 0, 150),
                        'idprincipal'   => mb_substr((string) $dtl['idprincipal'], 0, 20),
                        'idgudang'      => mb_substr((string) $dtl['idgudang'], 0, 30),
                        'unit'          => mb_substr((string) $dtl['unit'], 0, 20),
                        'qty'           => $dtl['qty'],
                        'qtybonus'      => $dtl['qtybonus'],
                        'harga'         => $dtl['harga'],
                        'multidisc'     => $dtl['multidisc'],
                        'nilai'         => $dtl['nilai'],
                        'descriptionpo' => $dtl['descriptionpo'],
                        'descriptionpp' => $dtl['descriptionpp'],
                        'capexno'       => mb_substr((string) $dtl['capexno'], 0, 30),
                        'batch'         => mb_substr((string) $dtl['batch'], 0, 100),
                        'etd'           => $etd,
                        'etdnotes'      => mb_substr((string) $dtl['etdnotes'], 0, 100),
                        'idtax'         => mb_substr((string) $dtl['idtax'], 0, 20),
                        'currcode'      => mb_substr((string) $dtl['currcode'], 0, 3),
                        'kurs'          => $dtl['kurs'],
                        'nilaikonversi' => $dtl['nilaikonversi'],
                        'nilaipajak'    => $dtl['nilaipajak'],
                        'qtyretur'      => 0,
                        'inputby'       => $nama,
                        'inputdate'     => $now,
                        'doctype'       => 'GR',
                        'idurut_view'   => $viewOrder,
                    ];
                    $viewOrder++;
                }

                foreach (array_chunk($rowsDtl, 200) as $chunk) {
                    $db->table('sc_tmp.lpb_dtl')->insertBatch($chunk);
                }

                // 4. Status E -> F memicu trigger sc_tmp.tr_lpb_finalize().
                //    Update SATU dokumen per statement karena trigger juga
                //    membersihkan baris sc_tmp dokumen tersebut.
                $db->table('sc_tmp.lpb')
                    ->where('docno', $doc['docno'])
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update([
                        'status'     => 'F',
                        'updateby'   => $nama,
                        'updatedate' => $now,
                    ]);

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Dokumen ' . $doc['docno'] . ' gagal difinalisasi pada database.');
                }

                $header = $db->query(
                    "SELECT BTRIM(docno::text) AS docno FROM sc_trx.lpb WHERE BTRIM(docno::text) = ? LIMIT 1",
                    [$doc['docno']]
                )->getRowArray();

                if (!$header) {
                    throw new \RuntimeException(
                        'Dokumen ' . $doc['docno'] . ' tidak terbentuk pada transaksi LPB. '
                        . 'Kemungkinan nomor dokumen sudah dipakai sehingga sistem membuat nomor baru.'
                    );
                }

                $jumlahDetail = count($doc['details']);
                $cekDetail = $db->query(
                    "SELECT COUNT(*) AS jml FROM sc_trx.lpb_dtl WHERE BTRIM(docno::text) = ?",
                    [$doc['docno']]
                )->getRowArray();

                if ((int) ($cekDetail['jml'] ?? 0) !== $jumlahDetail) {
                    throw new \RuntimeException(
                        'Jumlah detail dokumen ' . $doc['docno'] . ' pada transaksi LPB tidak sesuai (seharusnya '
                        . $jumlahDetail . ' baris).'
                    );
                }
            }

            // Bersihkan staging import milik user setelah semua dokumen terposting.
            $this->lpbImportDeleteStaging($nama, $docnos);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalImportLPB gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Simpan final gagal: ' . $e->getMessage());
        }

        $this->lpbImportSetSessionDocnos([]);

        return redirect()->to($redirect)->with(
            'success',
            'Simpan final berhasil: ' . count($docnos) . ' dokumen LPB telah diposting dan staging dibersihkan.'
        );
    }

    /** Batalkan import: hapus staging hasil unggahan milik user. */
    public function cancelImportLPB()
    {
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('purchase/trans/importdataLPB');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $docnos = array_keys($this->lpbImportSessionDocnos());

        try {
            $this->lpbImportDeleteStaging($nama, $docnos);
        } catch (\Throwable $e) {
            log_message('error', 'cancelImportLPB gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Gagal membersihkan staging: ' . $e->getMessage());
        }

        $this->lpbImportSetSessionDocnos([]);

        return redirect()->to($redirect)->with('success', 'Data import dibatalkan dan staging dibersihkan.');
    }

    function show_lpb(){
        $module = 'I.P';
        $menu = 'I.P.A.6';
        $table = 'sc_trx.lpb';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.lpb');
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/lpb'));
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

        $title = " Report Penerimaan Pembelian";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("purchase/trans/api_lpb/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_lpb.mrt") ;

        /* LOG PRINT LPB */
        $this->purchaseLogWrite($docno, 'P', 'I.P.A.6', $this->purchaseLogSnapshot('I.P.A.6', $docno, array(
            'event' => 'PRINT',
        )));
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_lpb(){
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
        $datamst = $this->m_purchase->q_lpb_master($param);
        $datadtl = $this->m_purchase->q_lpb_dtl($param);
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



            // 🔹 Ambil nmsupplier berdasarkan currcode
            $currcode = trim($detail->currcode);

            $curr = $this->db->query("
                SELECT currname 
                FROM sc_mst.currency 
                WHERE TRIM(currcode) = ?
                LIMIT 1
            ", [$currcode])->getRow();

            // 🔹 Set ke object detail
            $detail->currname = $curr->currname ?? '';


            $jthtempo = !empty($detail->jthtempo) ? (int) $detail->jthtempo : 0;

            if (!empty(trim($detail->docdate)) && $jthtempo > 0) {
                $date = new \DateTime(trim($detail->docdate));
                $date->modify("+{$jthtempo} days");
                $jatuhTempo = $date->format('Y-m-d'); // Format database: 2026-04-13
            } else if (!empty(trim($detail->docdate))) {
                $jatuhTempo = trim($detail->docdate); // Langsung pakai docdate asli
            } else {
                $jatuhTempo = '';
            }

            $detail->jatuhtempodate = $jatuhTempo;
            $detail->namauser = $nama;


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






    // =================================== RETUR ===========================================


    public function returbeli()
    {
        $data['title']="Retur Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.7'; $versirelease='I.P.A.7/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.7'";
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
        $param = " and coalesce(inputby,'')='$nama' and coalesce(status,'')<>'C'";
        $dtl = $this->m_purchase->q_returbeli_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('purchase/trans/clearEntryReturBeli');
            $urlnext = base_url('purchase/trans/addReturBeli');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.P.A.7';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/returbeli/v_list_returbeli',$data);
    }

    function detailReturBeli()
    {
        /* Penambahan Squence */
        $data['title']="Detail Retur Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('purchase/trans/returbeli'));
        }
        $kodemenu='I.P.A.7'; $versirelease='I.P.A.7/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.P.A.7'";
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
        $data['dtldata'] = $this->m_purchase->q_returbeli_master($param)->getRowArray();
        return $this->template->render('purchase/returbeli/v_detail_returbeli',$data);
    }

    function list_returbeli(){
        $list = $this->m_purchase->get_t_front_returbeli_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.7';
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


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';
            $journalBtn = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->inputby) == $nama && $status != "REVISION/EDITING" && $status != "APPROVED") {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updateReturBeli') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This Retur Pembelian : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Retur Pembelian 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailReturBeli') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail Retur Pembelian 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_returbeli') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print Retur Pembelian : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print Retur Pembelian 
                </a>';
            }

            // Detail + laporan jurnal transaksi retur
            if ($canView) {
                $journalBtn = '
                <a class="dropdown-item"
                    style="background-color:#e8eef5;"
                    href="' . base_url('purchase/trans/detailReturBeli') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '#jurnal">
                    <i class="fa fa-book"></i> Detail &amp; Jurnal Retur Pembelian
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
                    $menuContent .= $journalBtn;

                }

            } else {

                // selain status tersebut → tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canView)   $menuContent .= $journalBtn;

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
                'd-m-Y',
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


            $row[] = $lm->kdsupplier;
            $row[] = $lm->nmsupplier;
            $row[] = $lm->alamatsupplier;
            $row[] = $lm->nmkota;
            $row[] = $lm->currcode;
            // $row[] = date(
            //     'd-m-Y',
            //     strtotime(trim($lm->senddate))
            // );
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

            $row[] = $lm->keterangan;
            // $row[] = $lm->nofaktur;
            // $row[] = $lm->nosj;

            $row[] = $lm->nmbranch;
            $row[] = trim((string) ($lm->inputby ?? ''));
            $row[] = !empty($lm->inputdate) ? date('d-m-Y', strtotime($lm->inputdate)) : '';
            $row[] = !empty($lm->updatedate) ? date('d-m-Y', strtotime($lm->updatedate)) : '';
            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_returbeli_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_returbeli_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function list_returbeli_apprv(){
        $list = $this->m_purchase->get_t_front_returbeli_apprv_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.P.A.7';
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


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && $status != "REVISION/EDITING" && $status != "APPROVED") {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('purchase/trans/updateReturBeli') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This ReturBeli : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update ReturBeli 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('purchase/trans/detailReturBeli') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    >
                    <i class="fa fa-eye"></i> Detail ReturBeli 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('purchase/trans/show_returbeli') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print ReturBeli : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print ReturBeli 
                </a>';
            }


            if (trim($status) !== 'APPROVED' && trim($status) !== 'REVISION/EDITING') {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
                        <i class="fa fa-check-circle"></i> Approve</a>';
            }

            if (trim($status) == 'APPROVED') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Disapprove</a>';
            }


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
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );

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
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->senddate))
            );
            $row[] = $lm->keterangan;
            $row[] = $lm->kdsupplier;
            $row[] = $lm->nmsupplier;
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
            // $row[] = $lm->alamatsupplier;
            // $row[] = $lm->nmkota;



            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_front_returbeli_apprv_view_count_all(),
            "recordsFiltered" => $this->m_purchase->t_front_returbeli_apprv_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntryReturBeli()
    {
        $nama = trim($this->session->get('nama'));

        /* Ambil draft yang masih aktif (E = entry, I = insert) saja.
           Baris lama berstatus C tidak boleh ikut terambil. */
        $param = " and coalesce(inputby,'')='$nama'
                   and coalesce(status,'') in ('E','I')
                   order by idurut desc";

        $dtl = $this->m_purchase->q_returbeli_master_temp($param);

        if (!$dtl || $dtl->getNumRows() == 0) {
            return redirect()->to(base_url('purchase/trans/returbeli'));
        }

        $row   = $dtl->getRowArray();
        $docno = trim((string) ($row['docno'] ?? ''));
        $status = trim((string) ($row['status'] ?? ''));

        if ($status === 'I') {

            /* Belum pernah disimpan detail -> hapus header & detail */
            $logPayload = $this->purchaseLogSnapshot('I.P.A.7', $docno, array(
                'event'       => 'CLEAR_DRAFT',
                'status_lama' => $status,
                'status_baru' => 'DELETED',
            ));

            $this->db->query("
                DELETE FROM sc_tmp.returbeli
                 WHERE COALESCE(inputby, '') = ?
                   AND TRIM(docno) = ?
            ", [$nama, $docno]);

            $this->db->query("
                DELETE FROM sc_tmp.returbeli_dtl
                 WHERE COALESCE(inputby, '') = ?
                   AND TRIM(docno) = ?
            ", [$nama, $docno]);

            $this->purchaseLogWrite($docno, 'D', 'I.P.A.7', $logPayload);

        } elseif ($status === 'E') {

            /* Draft E -> C (pola LPB), detail draft ikut dibersihkan
               supaya tidak muncul lagi di grid halaman input. */
            $logPayload = $this->purchaseLogSnapshot('I.P.A.7', $docno, array(
                'event'       => 'CLEAR_EDIT',
                'status_lama' => $status,
                'status_baru' => 'C',
            ));

            $this->db->query("
                UPDATE sc_tmp.returbeli
                   SET status = 'C'
                 WHERE COALESCE(inputby, '') = ?
                   AND TRIM(docno) = ?
            ", [$nama, $docno]);

            $this->db->query("
                DELETE FROM sc_tmp.returbeli_dtl
                 WHERE COALESCE(inputby, '') = ?
                   AND TRIM(docno) = ?
            ", [$nama, $docno]);

            $this->purchaseLogWrite($docno, 'C', 'I.P.A.7', $logPayload);
        }

        return redirect()->to(base_url('purchase/trans/returbeli'));
    }

    function addReturBeli()
    {
        /* Penambahan Squence */
        $data['title']="Input Retur Pembelian";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.P.A.7'; $versirelease='I.P.A.7/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.P.A.7'";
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

        $param = " and trim(inputby)='$nama' and coalesce(status,'')<>'C'";
        $data['mst'] = $this->m_purchase->q_returbeli_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/returbeli'));
        }
        // =================================


        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama' and coalesce(status,'')<>'C'";
        $data['dtldata'] = $this->m_purchase->q_returbeli_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('purchase/returbeli/v_add_returbeli',$data);
    }


    public function getBranchInfoReturBeli()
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
        $prefix = trim($konfigurasiUmum[0]['returbeli']) ?? '';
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

    public function getNextSuffixReturBeli()
    {
        $prefix      = ($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $prefix = trim($prefix);

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.returbeli')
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

    public function initReturBeliHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = $this->normalizeDocno($this->request->getPost('docno'));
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

        $builder = $this->db->table('sc_tmp.returbeli');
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

        /* LOG INPUT HEADER */
        $this->purchaseLogWrite($docno, 'I', 'I.P.A.7', $this->purchaseLogSnapshot('I.P.A.7', $docno, array(
            'event' => 'INPUT_HEADER',
        )));

        return $this->response->setJSON([
            'success' => true,
            'reload'  => true   // ⬅ PENTING
        ]);
    }



    public function saveReturBeliDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = $this->normalizeDocno($this->request->getPost('docno'));
        $docnolpb = strtoupper(trim($this->request->getPost('docnolpb')));
        $idurut = $this->request->getPost('idurut'); // HAPUS strtoupper, biarkan apa adanya

        // Tambahkan mode untuk membedakan add/edit dengan lebih jelas
        // $mode = $this->request->getPost('mode'); // 'add' atau 'edit'

        if (!$docno || !$docnolpb) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno atau Docno LPB tidak boleh kosong'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderLPB = $db->table('sc_trx.lpb');
        $lpbData = $builderLPB
            ->select('currcode, kurs, idtax, isinclusive')
            ->where('docno', $docnolpb)
            ->get()
            ->getRowArray();

        // Jika data LPB tidak ditemukan, beri response error
        if (!$lpbData) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => "Data LPB dengan nomor {$docnolpb} tidak ditemukan"
            ]);
        }


        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.returbeli');

        /* Nilai dari LPB sumber: dipakai saat insert header DAN untuk
           melengkapi header yang sudah ada (mis. dibuat lebih dulu). */
        $lpbCurrcode = strtoupper(trim((string) ($lpbData['currcode'] ?? '')));
        $lpbIdtax    = strtoupper(trim((string) ($lpbData['idtax'] ?? '')));
        $lpbKurs     = (float) ($lpbData['kurs'] ?? 0);
        $lpbIncl     = strtoupper(trim((string) ($lpbData['isinclusive'] ?? 'NO')));
        $lpbIncl     = ($lpbIncl === 'YES') ? 'YES' : 'NO';

        $existingHeader = $db->table('sc_tmp.returbeli')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        /* Header berstatus C (sudah di-clear) dianggap tidak ada,
           sehingga bisa dipakai ulang sebagai draft baru. */
        $exists = (!empty($existingHeader)
            && strtoupper(trim((string) ($existingHeader['status'] ?? ''))) !== 'C') ? 1 : 0;

        $reload = false;
        // Untuk pengambilan data dari POST

        if ($exists == 0) {
            $headerData = [
                'docno'          => $docno,
                'cabang'         => $this->request->getPost('cabang'),
                'docdate'        => date('Y-m-d', strtotime(trim($this->request->getPost('docdate')))),
                'jthtempo'       => $this->request->getPost('jthtempo'),
                'isinclusive'    => $lpbIncl,
                'kdsupplier'     => strtoupper($this->request->getPost('kdsupplier')),
                'alamatsupplier' => strtoupper($this->request->getPost('alamatsupplier')),
                'idtax'          => $lpbIdtax,
                'currcode'       => $lpbCurrcode,
                'kurs'           => ($lpbKurs > 0 ? $lpbKurs : 1),
                'keterangan'     => strtoupper($this->request->getPost('keterangan')),
                'complain'       => strtoupper($this->request->getPost('complain')),
                'status'         => 'E',
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s'),
            ];

            if (!empty($existingHeader)) {
                /* Header lama status C dengan docno sama -> aktifkan kembali */
                $headerData['dpp']         = 0;
                $headerData['jumlahpajak'] = 0;
                $headerData['total']       = 0;
                $headerData['updateby']    = $nama;
                $headerData['updatedate']  = date('Y-m-d H:i:s');

                $db->table('sc_tmp.returbeli')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($headerData);
            } else {
                $builderHeader->insert($headerData);
                $reload = true;
            }
        } else {
            /* Header sudah ada: lengkapi field yang masih kosong dari LPB
               (idtax, currcode, kurs, isinclusive). Tanpa ini header bisa
               tersimpan kosong bila dibuat oleh proses lain lebih dulu. */
            $sync = [];

            if (trim((string) ($existingHeader['idtax'] ?? '')) === '' && $lpbIdtax !== '') {
                $sync['idtax'] = $lpbIdtax;
            }

            if (trim((string) ($existingHeader['currcode'] ?? '')) === '' && $lpbCurrcode !== '') {
                $sync['currcode'] = $lpbCurrcode;
            }

            if ((float) ($existingHeader['kurs'] ?? 0) <= 0 && $lpbKurs > 0) {
                $sync['kurs'] = $lpbKurs;
            }

            if (trim((string) ($existingHeader['isinclusive'] ?? '')) === '') {
                $sync['isinclusive'] = $lpbIncl;
            }

            if (!empty($sync)) {
                $sync['updateby']   = $nama;
                $sync['updatedate'] = date('Y-m-d H:i:s');

                $db->table('sc_tmp.returbeli')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($sync);
            }
        }

        $builderDetail = $db->table('sc_tmp.returbeli_dtl');
        $insertCount = 0;
        $message = '';

        // CEK MODE: ADD atau EDIT
        if (!empty($idurut)) {
            $uniqueid = $this->request->getPost('uniqueid'); // HAPUS strtoupper, biarkan apa adanya
            // =====================================================
            // MODE EDIT - UPDATE DATA
            // =====================================================
            $qty         = $this->request->getPost('qty');
            // $qtybonus    = $this->request->getPost('qtybonus') ?: 0;
            $harga       = $this->request->getPost('harga') ?: 0;
            $multidisc   = $this->request->getPost('multidisc') ?: 0;
            // $volitem   = $this->request->getPost('volitem') ?: 0;
            // $biaya   = $this->request->getPost('biaya') ?: 0;
            // $biaya2   = $this->request->getPost('biaya2') ?: 0;
            $nilai       = $this->request->getPost('nilai') ?: 0;
            $descriptionpo = strtoupper($this->request->getPost('descriptionpo'));
            // $idprincipal = strtoupper($this->request->getPost('idprincipal'));
            $idgudang = strtoupper($this->request->getPost('idgudang'));
            $idspec = strtoupper($this->request->getPost('idspec'));

            // =====================================================
            // VALIDASI QTY TERHADAP SISA QTY PO (untuk LPB)
            // =====================================================
            $lpbDetail = $db->query("
                SELECT
                    qty,
                    COALESCE(qtyretur, 0)  AS qtyretur,
                    (qty - COALESCE(qtyretur, 0)) AS sisa_qty
                FROM sc_trx.lpb_dtl
                WHERE TRIM(uniqueid) = ?
            ", [$uniqueid])->getRow();

            if (!$lpbDetail) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data PO tidak ditemukan'
                ]);
            }

            if ($qty > $lpbDetail->sisa_qty) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Qty Retur (' . $qty . ') melebihi sisa qty Penerimaan yang bisa diretur (' . $lpbDetail->sisa_qty . ')'
                ]);
            }

            $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('uniqueid', $uniqueid)->update([
                    'qty'          => $qty,
                    // 'qtybonus'     => $qtybonus,
                    'harga'        => $harga,
                    'multidisc'    => $multidisc,
                    'nilai'        => $nilai,
                    // WAJIB angka (bukan NULL): dipakai trigger accounting
                    'nilaipajak'   => 0,
                    // 'volitem'      => $volitem,

                    // 'biaya'      => $biaya,
                    // 'biaya2'      => $biaya2,
                    // 'idprincipal'      => $idprincipal,
                    'idgudang'      => $idgudang,
                    'idspec'      => $idspec,

                    'descriptionpo' => $descriptionpo,
                    'updateby'     => $nama,
                    'updatedate'   => date('Y-m-d H:i:s')
                ]);





            $message = 'Data berhasil diupdate';

        } else {
            // =====================================================
            // MODE ADD - INSERT DATA DARI LPB
            // =====================================================
            // Catatan: sc_trx.lpb_dtl TIDAK memiliki kolom idspec.
            $lpbDetails = $db->query("
                SELECT 
                    docno,
                    idbarang,
                    uniqueid,
                    nmbarang,
                    capexno,
                    unit,
                    qty,
                    qtyretur,
                    idgudang,
                    multidisc,
                    harga,
                    nilai,
                    descriptionpo,
                    descriptionpp,
                    idtax,
                    currcode,
                    kurs
                FROM sc_trx.lpb_dtl
                WHERE TRIM(docno) = ?
            ", [$docnolpb])->getResult();

            if (empty($lpbDetails)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Detail LPB tidak ditemukan'
                ]);
            }

            foreach ($lpbDetails as $row) {
                // CEK APAKAH ITEM SUDAH ADA DI TMP
                // $duplicate = $builderDetail
                //     ->where('docno', $docno)
                //     ->where('docnopp', $docnopp)
                //     ->where('idbarang', $row->idbarang)
                //     ->where('inputby', $nama)
                //     ->countAllResults();

                $qtyReturSaatIni = 0;

                $existingRetur = $db->query("
                    SELECT qty 
                    FROM sc_tmp.returbeli_dtl 
                    WHERE uniqueid = ?
                ", [$row->uniqueid])->getRow();

                if ($existingRetur) {
                    $qtyReturSaatIni = $existingRetur->qty;
                }

                $sisaQty = $row->qty - ($row->qtyretur - $qtyReturSaatIni);

                $duplicate = $builderDetail
                    ->where('docno', $docno)
                    ->where('uniqueid', $row->uniqueid)
                    ->countAllResults();

                if ($duplicate == 0) {
                    $builderDetail->insert([
                        'docno'         => $docno,
                        'docnolpb'       => $docnolpb,
                        'idbarang'      => $row->idbarang,
                        'uniqueid'      => $row->uniqueid,
                        'nmbarang'      => $row->nmbarang,
                        'capexno'      => $row->capexno,
                        'unit'          => $row->unit,
                        'qty'           => $row->qty,
                        'idgudang'           => $row->idgudang,
                        // sc_trx.lpb_dtl tidak punya kolom idspec -> kosongkan
                        'idspec'           => '',
                        // 'qtybonus'      => 0, // Default 0 untuk new insert
                        'harga'         => $row->harga, // Default 0 untuk new insert
                        'multidisc'     => 0, // Default 0 untuk new insert
                        // 'volitem'     => 0, // Default 0 untuk new insert
                        // 'biaya'     => 0, // Default 0 untuk new insert
                        // 'biaya2'     => 0, // Default 0 untuk new insert
                        'nilai'         => $row->nilai, // Default 0 untuk new insert
                        // WAJIB angka (bukan NULL): trigger accounting memakai
                        // total = nilai + nilaipajak; NULL membuat jurnal tidak balance
                        'nilaipajak'    => 0,
                        'descriptionpp' => $row->descriptionpp,
                        'descriptionpo' => $row->descriptionpo,
                        // idtax / currcode / kurs per baris dari LPB detail
                        'idtax'         => trim((string) ($row->idtax ?? '')),
                        'currcode'      => trim((string) ($row->currcode ?? '')),
                        'kurs'          => ((float) ($row->kurs ?? 0) > 0 ? (float) $row->kurs : 1),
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

        $returbeliHeader = $builderHeader->select('idtax')
            ->where('inputby', $nama)
            ->where('docno', $docno)->get()->getRowArray();
        $idtax = $returbeliHeader['idtax'] ?? '';

        // Hitung total DPP (sum nilai dari po_dtl)
        $builderTotalDpp = $db->table('sc_tmp.returbeli_dtl');
        $totalDpp = $builderTotalDpp->select('COALESCE(SUM(nilai), 0) as total_dpp')
            ->where('docno', $docno)
            ->where('inputby', $nama)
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

        // Update header ReturBeli
        $builderHeader->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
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


    public function updateStatusReturBeli()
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
        $builder = $db->table('sc_trx.returbeli');
        $builder->where('docno', $docno);
        /*tambahan sultan*/
        $info = array('status' => $status);
        $update = $builder->update($info);

        // Map status ke action (1 huruf)
        $action = '';
        switch ($status) {
            case 'C': $action = 'C'; break;  // CANCEL
            default:
                $action = 'U';  // default update
        }

        if ($update) {
            // ===============================
            // LOG MENGGUNAKAN FUNGSI HELPER
            // ===============================
            $this->purchaseLogWrite($docno, $action, 'I.P.A.7', $this->purchaseLogSnapshot('I.P.A.7', $docno, array(
                'event'       => 'STATUS',
                'status_baru' => $status,
            )));

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal update status'
            ]);
        }
    }



    function updateReturBeli()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_purchase->q_returbeli_master($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/returbeli'));
        }

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $logPayload = $this->purchaseLogSnapshot('I.P.A.7', $docno, array(
                'event'       => 'OPEN_EDIT',
                'status_lama' => $status,
                'status_baru' => 'E',
            ));
            $builder = $this->db->table('sc_trx.returbeli');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);
            $this->purchaseLogWrite($docno, 'E', 'I.P.A.7', $logPayload);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('purchase/trans/addReturBeli'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('purchase/trans/returbeli'));
        }
    }

    function showing_returbelitrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_purchase->q_returbeli_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_returbelitemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_purchase->q_returbeli_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_returbeli_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_purchase->q_returbeli_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_returbeli_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.returbeli_dtl')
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

    public function delete_returbeli_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.returbeli_dtl');
        $nama    = trim($this->session->get('nama'));

        $ids = $request->getPost('ids');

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

            // ======================================
            // AMBIL DOCNO DARI DETAIL
            // ======================================
            $rows = $builder
                ->select('docno')
                ->whereIn('idurut', $ids)
                ->get()
                ->getResultArray();

            if (empty($rows)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            // karena Anda yakin semua docno sama
            $docno = $rows[0]['docno'];

            // OPTIONAL VALIDATION (lebih aman)
            foreach ($rows as $r) {
                if ($r['docno'] !== $docno) {
                    $db->transRollback();
                    return $this->response->setJSON([
                        'status'  => false,
                        'message' => 'Docno tidak konsisten'
                    ]);
                }
            }

            /* Snapshot baris yang akan dihapus (log DELETE_DETAIL) */
            $logRows    = $this->purchaseLogRowsByIds('sc_tmp.returbeli_dtl', 'idurut', $ids);
            $logPayload = $this->purchaseLogSnapshot('I.P.A.7', $docno, array(
                'event'       => 'DELETE_DETAIL',
                'table'       => 'sc_tmp.returbeli_dtl',
                'deleted_ids' => array_values($ids),
                'jumlah'      => count($logRows),
                'items'       => $logRows,
            ));


            // ======================================
            // DELETE DETAIL
            // ======================================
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

            // ======================================
            // RECALCULATE HEADER
            // ======================================
            $builderHeader = $db->table('sc_tmp.returbeli');

            $returbeliHeader = $builderHeader
                ->select('idtax')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            $idtax = $returbeliHeader['idtax'] ?? '';

            $builderTotalDpp = $db->table('sc_tmp.returbeli_dtl');
            $totalDpp = $builderTotalDpp
                ->select('COALESCE(SUM(nilai), 0) as total_dpp')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            $dpp = $totalDpp['total_dpp'] ?? 0;

            $jumlahPajak = 0;

            if (!empty($idtax) && trim($idtax) !== 'NON' && $dpp > 0) {

                $builderTaxDtl = $db->table('sc_mst.tax_dtl');
                $taxDetails = $builderTaxDtl
                    ->select('percentation')
                    ->where('idtax', $idtax)
                    ->get()
                    ->getResultArray();

                foreach ($taxDetails as $tax) {
                    $persentase = $tax['percentation'] ?? 0;
                    $jumlahPajak += $dpp * ($persentase / 100);
                }
            }

            $total = $dpp + $jumlahPajak;

            $builderHeader
                ->where('docno', $docno)
                ->update([
                    'dpp'         => number_format($dpp, 2, '.', ''),
                    'jumlahpajak' => number_format($jumlahPajak, 2, '.', ''),
                    'total'       => number_format($total, 2, '.', ''),
                    'updateby'    => $nama,
                    'updatedate'  => date('Y-m-d H:i:s')
                ]);

            $db->transCommit();

            $this->purchaseLogWrite($docno, 'D', 'I.P.A.7', $logPayload);

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data PO Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    function list_tmp_returbeli_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_returbeli_dtl_temp_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->docnolpb;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->capexno;
            // $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;
            $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->harga, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 0, '.', ',') . '% </div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 0, '.', ',') . '</div>';
            // $row[] = $lm->descriptionpo;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_returbeli_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_returbeli_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Baris detail draft Retur Beli untuk grid inline (JSON).
     * Menggantikan DataTables server-side lama.
     */
    public function list_tmp_returbeli_dtl_grid()
    {
        $nama  = trim($this->session->get('nama'));
        $rows  = $this->m_purchase->q_returbeli_dtl_temp_grid($nama);
        $items = array();
        $totalQty   = 0;
        $totalNilai = 0;

        foreach ($rows as $row) {
            $qty   = (float) ($row['qty'] ?? 0);
            $nilai = (float) ($row['nilai'] ?? 0);

            $totalQty   += $qty;
            $totalNilai += $nilai;

            $items[] = array(
                'idurut'        => (int) $row['idurut'],
                'docno'         => trim((string) ($row['docno'] ?? '')),
                'docnolpb'      => trim((string) ($row['docnolpb'] ?? '')),
                'uniqueid'      => trim((string) ($row['uniqueid'] ?? '')),
                'idbarang'      => trim((string) ($row['idbarang'] ?? '')),
                'nmbarang'      => trim((string) ($row['nmbarang'] ?? '')),
                'capexno'       => trim((string) ($row['capexno'] ?? '')),
                'idgudang'      => trim((string) ($row['idgudang'] ?? '')),
                'idspec'        => trim((string) ($row['idspec'] ?? '')),
                'unit'          => trim((string) ($row['unit'] ?? '')),
                'qty'           => $qty,
                'harga'         => (float) ($row['harga'] ?? 0),
                'multidisc'     => (float) ($row['multidisc'] ?? 0),
                'nilai'         => $nilai,
                'descriptionpo' => trim((string) ($row['descriptionpo'] ?? '')),
                'descriptionpp' => trim((string) ($row['descriptionpp'] ?? '')),
            );
        }

        return $this->response->setJSON(array(
            'success' => true,
            'items'   => $items,
            'totals'  => array('qty' => $totalQty, 'nilai' => $totalNilai),
        ));
    }

    function list_trx_returbeli_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_purchase->get_t_returbeli_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = $lm->docnolpb;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->capexno;
            // $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;
            $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->harga, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 0, '.', ',') . '</div>';
            // $row[] = $lm->descriptionpo;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;

        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_purchase->t_returbeli_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_purchase->t_returbeli_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntryReturBeli(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama' and coalesce(status,'')<>'C'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(unit, '') = ''  OR qty = '0.00' OR qty = '0' OR COALESCE(nmbarang, '') = '' OR COALESCE(descriptionpo, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_purchase->q_returbeli_master_temp($param);
        $headerRow = $header->getRowArray() ?: [];
        $status = trim((string) ($headerRow['status'] ?? ''));
        $cek = $this->m_purchase->q_returbeli_dtl_temp($paramdtl);
        $cek2 = $this->m_purchase->q_returbeli_dtl_temp($paramdtl2);


        $builder = $this->db->table('sc_tmp.returbeli');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.P.A.7');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.P.A.7',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/purchase/trans/addReturBeli'));
        } else {
            // Ambil dari request POST
            // $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $docdate   = trim($this->request->getPost('docdate'));
            // $senddate   = trim($this->request->getPost('senddate'));
            $jthtempo   = trim($this->request->getPost('jthtempo'));
            $kdsupplier   = trim($this->request->getPost('kdsupplier'));
            $alamatsupplier   = trim($this->request->getPost('alamatsupplier'));
            // $alamatkirim   = trim($this->request->getPost('alamatkirim'));
            $keterangan   = trim($this->request->getPost('keterangan'));
            $currcode   = trim($this->request->getPost('currcode'));
            // $kurs   = trim($this->request->getPost('kurs'));
            // $isinclusive   = trim($this->request->getPost('isinclusive'));
            $idtax   = trim($this->request->getPost('idtax'));
            $keterangan   = trim($this->request->getPost('keterangan'));
            $complain   = trim($this->request->getPost('complain'));

            /* ------------------------------------------------------------
             * currcode / idtax / isinclusive di form = DISABLED sehingga
             * tidak ikut ter-POST. Jangan menimpa header dengan nilai kosong:
             * pakai nilai header yang ada, lalu fallback ke header LPB.
             * ------------------------------------------------------------ */
            if ($currcode === '') {
                $currcode = trim((string) ($headerRow['currcode'] ?? ''));
            }

            if ($idtax === '') {
                $idtax = trim((string) ($headerRow['idtax'] ?? ''));
            }

            $isinclusivePost = $this->request->getPost('isinclusive');
            $isinclusive = ($isinclusivePost === null)
                ? strtoupper(trim((string) ($headerRow['isinclusive'] ?? 'NO')))
                : ($isinclusivePost ? 'YES' : 'NO');

            // **BERSIHKAN FORMAT KURS**
            $kurs = trim((string) $this->request->getPost('kurs'));
            $kurs_clean = 0;
            if ($kurs !== '') {
                $kurs_clean = (float) str_replace(',', '', $kurs);
            }

            /* Fallback terakhir: ambil dari header LPB sumber (detail pertama) */
            if ($currcode === '' || $idtax === '' || $kurs_clean <= 0) {
                $lpbSource = $this->db->query("
                    SELECT l.idtax, l.currcode, l.kurs, l.isinclusive
                      FROM sc_tmp.returbeli_dtl d
                      JOIN sc_trx.lpb l ON TRIM(l.docno) = TRIM(d.docnolpb)
                     WHERE COALESCE(d.inputby, '') = ?
                       AND TRIM(d.docno) = TRIM(?)
                     ORDER BY d.idurut
                     LIMIT 1
                ", [$nama, trim((string) ($headerRow['docno'] ?? ''))])->getRowArray();

                if ($lpbSource) {
                    if ($currcode === '') {
                        $currcode = trim((string) ($lpbSource['currcode'] ?? ''));
                    }

                    if ($idtax === '') {
                        $idtax = trim((string) ($lpbSource['idtax'] ?? ''));
                    }

                    if ($kurs_clean <= 0) {
                        $kurs_clean = (float) ($lpbSource['kurs'] ?? 0);
                    }

                    if (trim((string) ($headerRow['isinclusive'] ?? '')) === '') {
                        $isinclusive = strtoupper(trim((string) ($lpbSource['isinclusive'] ?? 'NO')));
                    }
                }
            }

            if ($kurs_clean <= 0) {
                $kurs_clean = 1;
            }

            // Convert expdate ke format YYYY-MM-DD
            $docdateph = null;
            if (!empty($docdate)) {
                $docdateph = date('Y-m-d', strtotime($docdate));
            }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                'docdate'        => $docdateph,
                'jthtempo'       => $jthtempo,
                'kdsupplier'     => strtoupper($kdsupplier),
                'alamatsupplier' => strtoupper($alamatsupplier),
                'keterangan'     => strtoupper($keterangan),
                'complain'       => strtoupper($complain),
                'isinclusive'    => ($isinclusive === 'YES') ? 'YES' : 'NO',
            ];

            if ($currcode !== '') {
                $updateHeader['currcode'] = strtoupper($currcode);
            }

            if ($idtax !== '') {
                $updateHeader['idtax'] = strtoupper($idtax);
            }

            if ($kurs_clean > 0) {
                $updateHeader['kurs'] = $kurs_clean;
            }

            /* ------------------------------------------------------------
             * NORMALISASI DETAIL SEBELUM FINAL
             * Trigger sc_tmp.tr_returbeli_finalize menulis ke
             * sc_trx.transaction_dt dengan:
             *     total = r_dtl.nilai + r_dtl.nilaipajak
             * Bila nilaipajak NULL maka total NULL -> baris DEBET (AP)
             * tidak terbentuk dan fn_post_accounting_transaction
             * melempar error "Jurnal ... tidak balance".
             * ------------------------------------------------------------ */
            $this->db->query("
                UPDATE sc_tmp.returbeli_dtl
                   SET nilai      = COALESCE(nilai, 0),
                       nilaipajak = 0
                 WHERE COALESCE(inputby, '') = ?
            ", [$nama]);

            /* Lengkapi idtax / currcode / kurs per baris dari header LPB
               (detail lama bisa NULL karena tidak pernah diisi saat insert). */
            $this->db->query("
                UPDATE sc_tmp.returbeli_dtl d
                   SET idtax    = COALESCE(NULLIF(TRIM(d.idtax), ''), NULLIF(TRIM(l.idtax), '')),
                       currcode = COALESCE(NULLIF(TRIM(d.currcode), ''), NULLIF(TRIM(l.currcode), '')),
                       kurs     = COALESCE(NULLIF(d.kurs, 0), NULLIF(l.kurs, 0), 1)
                  FROM sc_trx.lpb l
                 WHERE TRIM(l.docno) = TRIM(d.docnolpb)
                   AND COALESCE(d.inputby, '') = ?
            ", [$nama]);

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            $info = array(
                'status' => 'F'
            );
            $builder->where('inputby',$nama);

            /* LOG FINALISASI RETUR BELI — snapshot dari draft sebelum trigger */
            $logDocno = trim((string) ($headerRow['docno'] ?? ''));

            if ($logDocno === '') {
                $logDocno = $this->purchaseLogDraftDocno('I.P.A.7', $nama);
            }

            $logAction  = ($logDocno !== '' && $this->purchaseLogExists('sc_trx.returbeli', $logDocno)) ? 'U' : 'I';
            $logPayload = $this->purchaseLogSnapshot('I.P.A.7', $logDocno, array(
                'event'       => 'FINALIZE',
                'status_lama' => $status,
                'status_baru' => 'F',
            ));

            if ($builder->update($info)) {

                $this->purchaseLogWrite($logDocno, $logAction, 'I.P.A.7', $logPayload);

                $paramerror=" and userid='$nama' and modul='I.P.A.7'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                return redirect()->to(base_url('/purchase/trans/returbeli'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.P.A.7',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/purchase/trans/addReturBeli'));
            }



        }

    }


    function show_returbeli(){
        $module = 'I.P';
        $menu = 'I.P.A.7';
        $table = 'sc_trx.returbeli';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.returbeli');
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('purchase/trans/lpb'));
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

        $title = " Report Retur Pembelian";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("purchase/trans/api_returbeli/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_returbeli.mrt") ;

        /* LOG PRINT RETUR BELI */
        $this->purchaseLogWrite($docno, 'P', 'I.P.A.7', $this->purchaseLogSnapshot('I.P.A.7', $docno, array(
            'event' => 'PRINT',
        )));
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_returbeli(){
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
        $datamst = $this->m_purchase->q_returbeli_master($param);
        $datadtl = $this->m_purchase->q_returbeli_dtl($param);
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

    public function historyHargaPO()
    {
        $idbarang = trim($this->request->getGet('idbarang'));

        if ($idbarang === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'ID Barang tidak boleh kosong',
                'data' => []
            ]);
        }

        try {
            $sql = "
                SELECT
                    TRIM(d.idbarang) AS idbarang,
                    TRIM(d.nmbarang) AS nmbarang,
                    TRIM(h.docno) AS docno,
                    h.docdate,
                    TRIM(h.kdsupplier) AS kdsupplier,
                    TRIM(s.nmsupplier) AS supplier,
                    TRIM(h.currcode) AS currcode,
                    COALESCE(h.kurs, 1) AS kurs,
                    COALESCE(d.qty, 0) AS qty,
                    COALESCE(d.harga, 0) AS harga,
                    COALESCE(d.nilai, 0) AS nilai,
                    TRIM(d.docnopo) AS docnopo
                FROM sc_trx.lpb_dtl d
                INNER JOIN sc_trx.lpb h ON TRIM(h.docno) = TRIM(d.docno)
                LEFT JOIN sc_mst.mstsupplier s ON TRIM(s.kdsupplier) = TRIM(h.kdsupplier)
                WHERE TRIM(d.idbarang) = ?
                    AND COALESCE(d.harga, 0) > 0
                    AND TRIM(COALESCE(h.status, '')) IN ('F', 'P')
                ORDER BY h.docdate DESC, h.docno DESC, d.idurut DESC
                LIMIT 50
            ";

            $rows = $this->db->query($sql, [$idbarang])->getResultArray();
            $data = [];

            foreach ($rows as $row) {
                $data[] = [
                    'idbarang' => trim($row['idbarang'] ?? ''),
                    'nmbarang' => trim($row['nmbarang'] ?? ''),
                    'docno' => trim($row['docno'] ?? ''),
                    'docnopo' => trim($row['docnopo'] ?? ''),
                    'docdate' => !empty($row['docdate']) ? date('d-m-Y', strtotime($row['docdate'])) : '-',
                    'kdsupplier' => trim($row['kdsupplier'] ?? ''),
                    'supplier' => trim($row['supplier'] ?? '-'),
                    'currcode' => trim($row['currcode'] ?? 'IDR'),
                    'kurs' => (float)($row['kurs'] ?? 1),
                    'qty' => (float)($row['qty'] ?? 0),
                    'harga' => (float)($row['harga'] ?? 0),
                    'nilai' => (float)($row['nilai'] ?? 0)
                ];
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'History harga penerimaan barang berhasil diambil',
                'data' => $data
            ]);

        } catch (\Throwable $e) {
            log_message('error', 'historyHargaPO ERROR : ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengambil history harga penerimaan',
                'error' => $e->getMessage(),
                'data' => []
            ]);
        }
    }



    public function laporan_jurnal_transaksi_lpb()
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

                        'messages' => 'Doc No LPB tidak ditemukan',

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

            $query = $this->m_purchase
                ->q_laporan_jurnal_transaksi($params);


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
                'laporan_jurnal_transaksi_lpb: '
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

    public function laporan_jurnal_transaksi_returbeli()
    {
        try {
            $docno = trim((string) $this->request->getPost('docno'));

            if ($docno === '') {
                return $this->response->setJSON([
                    'status'   => false,
                    'messages' => 'Doc No Retur Pembelian tidak ditemukan',
                    'data'     => []
                ]);
            }

            // Jurnal retur memakai docno retur pada jurnal_hd.
            // Supplier tetap terbaca dari LPB referensi (ref_docno).
            $params = " AND TRIM(jh.docno) = " . $this->db->escape($docno);

            $query = $this->m_purchase->q_laporan_jurnal_transaksi($params);
            $data  = $query->getResultArray();

            return $this->response->setJSON([
                'status'   => true,
                'messages' => 'Data berhasil diambil',
                'data'     => $data
            ]);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'laporan_jurnal_transaksi_returbeli: ' . $e->getMessage()
            );

            return $this->response->setJSON([
                'status'   => false,
                'messages' => $e->getMessage(),
                'data'     => []
            ]);
        }
    }

    /**
     * Cek total onhand 1 item di 1 branch
     * URL: purchase/trans/see_stock_itemperbranch?idbranch=xxx&idbarang=yyy
     */
    public function see_stock_itemperbranch()
    {
        // =============================
        // AMBIL PARAMETER
        // =============================
        $idbranch = $this->request->getGet('idbranch')
            ?? $this->request->getPost('idbranch');

        $idbarang = $this->request->getGet('idbarang')
            ?? $this->request->getPost('idbarang');

        $batch = $this->request->getGet('batch')
            ?? $this->request->getPost('batch');
        $batch = trim((string) ($batch ?? ''));

        // =============================
        // VALIDASI PARAMETER
        // =============================
        if (empty($idbranch) || empty($idbarang)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter idbranch dan idbarang wajib diisi.',
                'data'    => null
            ]);
        }

        // =============================
        // ESCAPE PARAMETER
        // =============================
        $idbranchEsc = $this->db->escape(trim((string) $idbranch));
        $idbarangEsc = $this->db->escape(trim((string) $idbarang));

        // 🔹 Filter batch — SELALU diterapkan
        // batch kosong  → hanya baris tanpa batch
        // batch terisi  → hanya baris dengan batch tsb
        $batchEsc    = $this->db->escape($batch);
        $batchFilter = " AND TRIM(COALESCE(sg.batch, '')) = TRIM({$batchEsc}) ";

        // =============================
        // QUERY
        // =============================
        $sql = "
        SELECT
            ml.idbranchjob,
            ml.nmbranchjob,
            sg.idbarang,
            COUNT(DISTINCT sg.idlocation) AS total_gudang,
            COUNT(DISTINCT sg.batch)      AS total_batch,
            SUM(COALESCE(sg.onhand, 0))   AS total_onhand
        FROM sc_mst.stkgdw sg
        INNER JOIN sc_mst.mlocation ml
                ON TRIM(ml.idlocation) = TRIM(sg.idlocation)
        WHERE TRIM(ml.idbranchjob) = TRIM({$idbranchEsc})
          AND TRIM(sg.idbarang)    = TRIM({$idbarangEsc})
          {$batchFilter}
        GROUP BY
            ml.idbranchjob,
            ml.nmbranchjob,
            sg.idbarang
    ";

        $query = $this->db->query($sql);

        // =============================
        // GUARD: query gagal
        // =============================
        if ($query === false) {
            log_message('error', 'see_stock_itemperbranch gagal: ' . print_r($this->db->error(), true));
            log_message('error', 'SQL: ' . $sql);
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Query gagal. Hubungi administrator.',
                'data'    => null
            ]);
        }

        $result = $query->getRow();

        // =============================
        // HANDLE JIKA DATA TIDAK ADA
        // =============================
        if (!$result) {
            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Tidak ada stock untuk item ini di branch tersebut.',
                'data'    => [
                    'idbranchjob'  => $idbranch,
                    'nmbranchjob'  => null,
                    'idbarang'     => $idbarang,
                    'batch'        => $batch,
                    'total_gudang' => 0,
                    'total_batch'  => 0,
                    'total_onhand' => 0
                ]
            ]);
        }

        // =============================
        // FORMAT RESPONSE
        // =============================
        return $this->response->setJSON([
            'status' => true,
            'data'   => [
                'idbranchjob'  => trim($result->idbranchjob),
                'nmbranchjob'  => trim((string) $result->nmbranchjob),
                'idbarang'     => trim($result->idbarang),
                'batch'        => $batch,
                'total_gudang' => (int)   $result->total_gudang,
                'total_batch'  => (int)   $result->total_batch,
                'total_onhand' => (float) $result->total_onhand
            ]
        ]);
    }

    // ==========================================================
    // VALIDASI INPUT AWAL CABANG / JOB (KHUSUS ADDPP)
    // ==========================================================

    private function ppSessionBranchName()
    {
        return strtoupper(trim((string) $this->session->get('nmbranchjob')));
    }

    private function ppCanChooseAnyBranch()
    {
        // Normalisasi agar variasi penulisan (PT / PT. / spasi ganda) tetap dikenali
        $branchKey = preg_replace(
            '/[^A-Z0-9]/',
            '',
            $this->ppSessionBranchName()
        );

        return $branchKey !== ''
            && strpos($branchKey, 'PTJATIMTAMANSTEEL') === 0;
    }

    private function ppCanonicalBranchName($branchName)
    {
        $key = preg_replace(
            '/[^A-Z0-9]/',
            '',
            strtoupper(trim((string) $branchName))
        );

        $aliases = [
            'PLANI'             => 'PLANTI',
            'PLAN1'             => 'PLANTI',
            'PLANT1'            => 'PLANTI',
            'PLANII'            => 'PLANTII',
            'PLAN2'             => 'PLANTII',
            'PLANT2'            => 'PLANTII',
            'PTJATIMTAMANSTEEL' => 'PTJATIMTAMANSTEELMFG',
        ];

        return $aliases[$key] ?? $key;
    }

    private function ppIsAllowedInitialBranch($branchId)
    {
        $branchId          = trim((string) $branchId);
        $sessionBranchId   = trim((string) $this->session->get('idbranchjob'));
        $sessionBranchName = $this->ppSessionBranchName();

        // Cabang wajib dipilih, termasuk untuk user PT JATIM TAMAN STEEL
        if ($branchId === '') {
            return false;
        }

        // PT JATIM TAMAN STEEL bebas memilih cabang / job
        if ($this->ppCanChooseAnyBranch()) {
            return true;
        }

        // Session lama belum memiliki data cabang -> jangan kunci user
        if ($sessionBranchId === '' && $sessionBranchName === '') {
            return true;
        }

        if ($sessionBranchId !== '' && $branchId === $sessionBranchId) {
            return true;
        }

        // Fallback pencocokan nama (PLAN I / PLAN 1 / PLANT I dianggap sama)
        if ($sessionBranchName !== '') {
            $row = $this->db->table('sc_mst.branchjob')
                ->select('nmbranch')
                ->where('idbranch', $branchId)
                ->get()
                ->getRowArray();

            if (
                $row
                && $this->ppCanonicalBranchName($row['nmbranch'] ?? '')
                === $this->ppCanonicalBranchName($sessionBranchName)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek keberadaan kolom pada tabel PostgreSQL (read-only).
     *
     * Dipakai untuk kolom opsional hasil patch DB (mis. lpb_dtl.idurut_view).
     * Tetap aman walau versi M_Purchase yang ter-deploy belum punya has_column(),
     * sehingga request tidak gagal dengan error
     * "You must set the database table to be used with your query."
     */
    private function hasColumn($schemaTable, $column)
    {
        $model = $this->m_purchase ?? null;

        if (is_object($model) && method_exists($model, 'has_column')) {
            try {
                return (bool) $model->has_column($schemaTable, $column);
            } catch (\Throwable $e) {
                log_message('warning', 'CEK KOLOM (model) GAGAL: ' . $e->getMessage());
            }
        }

        try {
            [$schema, $tabel] = array_pad(explode('.', (string) $schemaTable, 2), 2, 'public');

            $row = $this->db->query(
                "select 1
                   from information_schema.columns
                  where table_schema = ?
                    and table_name   = ?
                    and column_name  = ?
                  limit 1",
                [$schema, $tabel, $column]
            )->getRowArray();

            return ! empty($row);
        } catch (\Throwable $e) {
            log_message('error', 'CEK KOLOM GAGAL: ' . $e->getMessage());

            return false;
        }
    }


    /* =====================================================================
     * LOG AKTIVITAS PEMBELIAN (library Logingdata)
     * Modul I.P, menu I.P.A.1 s/d I.P.A.7.
     * Kegagalan menulis log tidak boleh menggagalkan proses bisnis.
     * ===================================================================== */

    private function purchaseLogWrite($docno, $action, $menu, array $data = [])
    {
        $docno = trim((string) $docno);

        try {
            return $this->logingdata->write(
                $docno !== '' ? $docno : '-',
                $action,
                'I.P',
                $menu,
                $data
            );
        } catch (\Throwable $e) {
            log_message('error', 'purchaseLogWrite [' . $menu . '][' . $docno . '] : ' . $e->getMessage());

            return false;
        }
    }

    private function purchaseLogHeaderFields()
    {
        return array(
            'doctype', 'docdate', 'jthtempo', 'senddate', 'docref', 'cabang', 'pemohon',
            'bagian', 'kdsupplier', 'nmsupplier', 'alamatsupplier', 'alamatkirim',
            'keterangan', 'description', 'currcode', 'kurs', 'isinclusive', 'idtax',
            'syarat', 'paymenttype', 'polokal', 'dk', 'prkarap',
            'dpp', 'jumlahpajak', 'total', 'complain', 'nosj', 'nofaktur',
            'docnoumb', 'voidmode', 'printby', 'printdate', 'status',
            'inputby', 'inputdate', 'updateby', 'updatedate',
        );
    }

    private function purchaseLogItemFields()
    {
        return array(
            'idurut', 'uniqueid', 'docno', 'docref', 'docnopo', 'docnolpb', 'docnoumb',
            'idbarang', 'nmbarang', 'idbarang_jadi', 'nmbarang_jadi',
            'description', 'descriptionpo', 'descriptionpp', 'batch', 'capexno',
            'idgudang', 'nmgudang', 'idlocation', 'nmlocation', 'idbagian', 'nmbagian',
            'unit', 'qty', 'qtypo', 'qtylpb', 'qtyretur',
            'harga', 'nilai', 'nilaipajak', 'nilaikonversi', 'total',
            'idtax', 'currcode', 'kurs', 'etd', 'etdnotes',
            'status', 'inputby', 'inputdate', 'updateby', 'updatedate',
        );
    }

    /**
     * Snapshot header (baris tunggal) dari tabel draft / transaksi.
     */
    private function purchaseLogHeader($table, $docno, $key = 'docno')
    {
        $docno = trim((string) $docno);

        if ($table === '' || $docno === '') {
            return array();
        }

        try {
            $row = $this->db->query(
                "SELECT * FROM {$table} WHERE BTRIM({$key}) = BTRIM(?) LIMIT 1",
                array($docno)
            )->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'Logingdata snapshot header ' . $table . ' : ' . $e->getMessage());

            return array();
        }

        return empty($row) ? array() : $this->purchaseLogFilterHeaderRow($row);
    }

    private function purchaseLogFilterHeaderRow(array $row)
    {
        $out = array('docno' => trim((string) ($row['docno'] ?? '')));

        foreach ($this->purchaseLogHeaderFields() as $field) {
            if (array_key_exists($field, $row) && $row[$field] !== null && $row[$field] !== '') {
                $out[$field] = $row[$field];
            }
        }

        return $out;
    }

    /**
     * Snapshot detail dokumen (semua baris, urut idurut).
     */
    private function purchaseLogItems($table, $docno, $key = 'docno')
    {
        $docno = trim((string) $docno);

        if ($table === '' || $docno === '') {
            return array();
        }

        try {
            $rows = $this->db->query(
                "SELECT * FROM {$table} WHERE BTRIM({$key}) = BTRIM(?) ORDER BY idurut ASC",
                array($docno)
            )->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Logingdata snapshot detail ' . $table . ' : ' . $e->getMessage());

            return array();
        }

        return $this->purchaseLogFilterItemRows($rows);
    }

    private function purchaseLogRowsByIds($table, $column, array $ids)
    {
        if ($table === '' || $column === '' || empty($ids)) {
            return array();
        }

        try {
            $rows = $this->db->table($table)
                ->whereIn($column, array_values($ids))
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Logingdata snapshot baris ' . $table . ' : ' . $e->getMessage());

            return array();
        }

        return $this->purchaseLogFilterItemRows($rows);
    }

    private function purchaseLogFilterItemRows(array $rows)
    {
        $items = array();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $item = array();

            foreach ($this->purchaseLogItemFields() as $field) {
                if (array_key_exists($field, $row)) {
                    $item[$field] = $row[$field];
                }
            }

            $items[] = $item;
        }

        return $items;
    }

    private function purchaseLogExists($table, $docno)
    {
        $docno = trim((string) $docno);

        if ($table === '' || $docno === '') {
            return false;
        }

        try {
            $row = $this->db->query(
                "SELECT COUNT(*) AS n FROM {$table} WHERE BTRIM(docno) = BTRIM(?)",
                array($docno)
            )->getRowArray();

            return (int) ($row['n'] ?? 0) > 0;
        } catch (\Throwable $e) {
            log_message('error', 'Logingdata cek dokumen ' . $table . ' : ' . $e->getMessage());

            return false;
        }
    }

    private function purchaseLogTables()
    {
        return array(
            'I.P.A.1' => array(
                'trx_h' => 'sc_trx.pp', 'trx_d' => 'sc_trx.pp_dtl',
                'tmp_h' => 'sc_tmp.pp', 'tmp_d' => 'sc_tmp.pp_dtl',
            ),
            'I.P.A.2' => array(
                'trx_h' => 'sc_trx.voidpp', 'trx_d' => 'sc_trx.voidpp_dtl',
                'tmp_h' => 'sc_tmp.voidpp', 'tmp_d' => 'sc_tmp.voidpp_dtl',
            ),
            'I.P.A.3' => array(
                'trx_h' => 'sc_trx.po', 'trx_d' => 'sc_trx.po_dtl',
                'tmp_h' => 'sc_tmp.po', 'tmp_d' => 'sc_tmp.po_dtl',
            ),
            'I.P.A.4' => array(
                'trx_h' => 'sc_trx.voidpo', 'trx_d' => 'sc_trx.voidpo_dtl',
                'tmp_h' => 'sc_tmp.voidpo', 'tmp_d' => 'sc_tmp.voidpo_dtl',
            ),
            'I.P.A.5' => array(
                'trx_h' => 'sc_trx.umb', 'trx_d' => '',
                'tmp_h' => 'sc_tmp.umb', 'tmp_d' => '',
            ),
            'I.P.A.6' => array(
                'trx_h' => 'sc_trx.lpb', 'trx_d' => 'sc_trx.lpb_dtl',
                'tmp_h' => 'sc_tmp.lpb', 'tmp_d' => 'sc_tmp.lpb_dtl',
            ),
            'I.P.A.7' => array(
                'trx_h' => 'sc_trx.returbeli', 'trx_d' => 'sc_trx.returbeli_dtl',
                'tmp_h' => 'sc_tmp.returbeli', 'tmp_d' => 'sc_tmp.returbeli_dtl',
            ),
        );
    }

    /**
     * Docno draft milik user pada menu tertentu (dipakai bila docno tidak tersedia).
     */
    private function purchaseLogDraftDocno($menu, $nama)
    {
        $map  = $this->purchaseLogTables();
        $nama = trim((string) $nama);

        if (!isset($map[$menu]) || $nama === '') {
            return '';
        }

        $table = $map[$menu]['tmp_h'] ?? '';

        if ($table === '') {
            return '';
        }

        try {
            $row = $this->db->query(
                "SELECT TRIM(docno) AS docno FROM {$table}
                  WHERE COALESCE(inputby, '') = ?
                  ORDER BY inputdate DESC NULLS LAST
                  LIMIT 1",
                array($nama)
            )->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'purchaseLogDraftDocno ' . $table . ' : ' . $e->getMessage());

            return '';
        }

        return trim((string) ($row['docno'] ?? ''));
    }

    /**
     * Snapshot lengkap dokumen pembelian (header + item + total).
     * Urutan sumber: draft dulu (perubahan edit), lalu transaksi.
     */
    private function purchaseLogSnapshot($menu, $docno, array $extra = [])
    {
        $docno = trim((string) $docno);
        $map   = $this->purchaseLogTables();

        if (!isset($map[$menu]) || $docno === '') {
            return array_merge(array('docno' => $docno), $extra);
        }

        $cfg = $map[$menu];

        $sources = array(
            array(
                'source' => 'TMP',
                'header' => $cfg['tmp_h'] ?? '',
                'detail' => $cfg['tmp_d'] ?? '',
            ),
            array(
                'source' => 'TRX',
                'header' => $cfg['trx_h'] ?? '',
                'detail' => $cfg['trx_d'] ?? '',
            ),
        );

        foreach ($sources as $src) {
            if ($src['header'] === '') {
                continue;
            }

            $header = $this->purchaseLogHeader($src['header'], $docno);

            if (empty($header)) {
                continue;
            }

            $items = $src['detail'] !== ''
                ? $this->purchaseLogItems($src['detail'], $docno)
                : array();

            $totalQty   = 0.0;
            $totalNilai = 0.0;

            foreach ($items as $item) {
                $totalQty   += (float) ($item['qty'] ?? 0);
                $totalNilai += (float) ($item['nilai'] ?? $item['total'] ?? 0);
            }

            $data = array_merge($header, array(
                'docno'       => $docno,
                'source'      => $src['source'],
                'jumlah_item' => count($items),
                'total_qty'   => $totalQty,
                'total_nilai' => $totalNilai,
                'items'       => $items,
            ));

            return array_merge($data, $extra);
        }

        return array_merge(array('docno' => $docno, 'status' => 'NOT_FOUND'), $extra);
    }




}