<?php
/*
 * UNTUK PERKIRAAN COA NDK LEVEL 5
 *
 *
 *
 *
 * */

namespace App\Controllers\Arap;

use App\Controllers\BaseController;

class Arap extends BaseController
{

    public function ndk()
    {
        $data['title']="Nota Debit/Kredit";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.L.A.1'; $versirelease='I.L.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.L.A.1'";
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
        $dtl = $this->m_arap->q_ndk_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('arap/transaksi/clearEntryNDK');
            $urlnext = base_url('arap/transaksi/addNDK');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.L.A.1';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();        
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('arap/v_list_ndk',$data);
    }

    function detailNDK()
    {
        /* Penambahan Squence */
        $data['title']="Detail Nota Debit / Kredit";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('arap/transaksi/ndk'));
        }
        $kodemenu='I.L.A.1'; $versirelease='I.L.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.L.A.1'";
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
        $data['dtldata'] = $this->m_arap->q_ndk_master($param)->getRowArray();
        return $this->template->render('arap/v_detail_ndk',$data);
    }

    function list_ndk(){
        $list = $this->m_arap->get_t_front_ndk_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.L.A.1';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint = isset($datadtl['dtl_akses']['a_rendkrt']) && trim($datadtl['dtl_akses']['a_rendkrt']) === 't';
        $canView = isset($datadtl['dtl_akses']['a_view']) && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $docno  = trim($lm->docno);
            $docnoHex = bin2hex($docno);
            $status = trim($lm->status);

            $updateBtn = '';
            $detailBtn = '';
            // $printBtn  = '';
            // $approveBtn  = '';
            // $disapproveBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if (
                $canUpdate &&
                !in_array(strtoupper(trim($status)), ['C', 'CANCELED'])
            ) {
                $updateBtn = '
    <a class="dropdown-item bg-warning" 
        href="' . base_url('arap/transaksi/updateNDK') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
        onclick="return confirm(\'Update This Nota Debit / Kredit : ' . $docno . '\')">
        <i class="fa fa-edit"></i> Update Nota Debit / Kredit 
    </a>';
            }

            if($canView){
                $detailBtn = 
                '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('arap/transaksi/detailNDK') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail Nota Debit / Kredit : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail Nota Debit / Kredit 
                </a>';
            }



            $menuContent = '';

            // if ($status === 'CETAK/PRINT') {

                // hanya detail jika ada akses
                // if ($canView) {
                //     $menuContent .= $detailBtn;
            //         $menuContent .= $printBtn;
            //     }

            // } else {

                // selain status tersebut → tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
                // if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
            //     if ($canApprove)   $menuContent .= $approveBtn;
            //     if ($canApprove)   $menuContent .= $disapproveBtn;
            // }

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
            
            // $row[] = $lm->kdsupplier;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->kdsupplier;
            $row[] = $lm->nmsplr;
            $row[] = $lm->alamatsupplier;
            $row[] = $lm->nmkota;
            // $row[] = $lm->docnohp;
            $row[] = $lm->currcode;
            $docdate  = trim($lm->docdate);
            $jthtempo = (int) $lm->jthtempo;

            if (!empty($docdate)) {

                $date = new \DateTime(trim($lm->docdate));
                $date->modify("+{$jthtempo} days");

                $jatuhTemndk = $date->format('d-m-Y');

            } else {
                $jatuhTemndk = '';
            }

            $row[] = $jatuhTemndk;
            $row[] = $lm->nmsalesman;
            $row[] = $lm->dk;
            // $row[] = $lm->nilai;
            $row[] = '<div class="ratakanan">'. number_format($lm->total, 2, '.', ',') . '</div>';
            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;
            // =========================
// STATUS
// =========================
            // =========================
// STATUS
// =========================
            $status = strtoupper(trim($lm->status));

            if ($status === 'C') {

                $statusHtml = '
        <div class="text-center">
            <span style="font-size:12px"
                  class="badge badge-danger w-100">
                CANCEL
            </span>
        </div>';

            } elseif ($status === 'F') {

                $statusHtml = '
        <div class="text-center">
            <span style="font-size:12px"
                  class="badge badge-primary w-100">
                FINAL USER
            </span>
        </div>';

            } else {

                $statusHtml = '
        <div class="text-center">
            <span style="font-size:12px"
                  class="badge badge-secondary w-100">
                ' . htmlspecialchars(trim($lm->status ?? '')) . '
            </span>
        </div>';
            }

            $row[] = $statusHtml;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_arap->t_front_ndk_view_count_all(),
            "recordsFiltered" => $this->m_arap->t_front_ndk_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    
    function clearEntryNDK()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_arap->q_ndk_master_temp($param);
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('arap/transaksi/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $builder = $this->db->table('sc_tmp.ndk');
        // $builder_dtl = $this->db->table('sc_tmp.ndk_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('arap/transaksi/ndk'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('arap/transaksi/ndk'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
                // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                // echo json_encode($result);
                return redirect()->to(base_url('arap/transaksi/ndk'));
        }

    }

    function addNDK()
    {
        /* Penambahan Squence */
        $data['title']="Input Debit / Kredit";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.L.A.1'; $versirelease='I.L.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.L.A.1'";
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
        $data['mst'] = $this->m_arap->q_ndk_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));


        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_arap->q_ndk_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('arap/v_add_ndk',$data);
    }


   public function getBranchInfoNDK()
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

    public function getNextSuffixNDK()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.ndk')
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

    public function initNDKHeader()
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

        $builder = $this->db->table('sc_tmp.ndk');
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



    public function saveNDKDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = strtoupper(trim($this->request->getPost('docno')));
        $docnopp = strtoupper(trim($this->request->getPost('docnopp')));
        $idurut = $this->request->getPost('idurut'); // HAPUS strtoupper, biarkan apa adanya
        
        // Tambahkan mode untuk membedakan add/edit dengan lebih jelas
        // $mode = $this->request->getPost('mode'); // 'add' atau 'edit'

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
        $builderHeader = $db->table('sc_tmp.ndk');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;
        // Untuk pengambilan data dari Nota Debit / KreditST
        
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
                'senddate'   => date('Y-m-d', strtotime(trim($this->request->getPost('senddate')))),
                'jthtempo'     => $this->request->getPost('jthtempo'),
                'isinclusive'     => $isinclusive,
                
                'kdsupplier'    => strtoupper($this->request->getPost('kdsupplier')),
                'alamatsupplier'    => strtoupper($this->request->getPost('alamatsupplier')),
                'alamatkirim'    => strtoupper($this->request->getPost('alamatkirim')),
                'idtax'    => strtoupper($this->request->getPost('idtax')),
                'currcode'    => strtoupper($this->request->getPost('currcode')),
                'kurs'    => strtoupper($this->request->getPost('kurs')),
                'keterangan'    => strtoupper($this->request->getPost('keterangan')),
                'status'    => 'E',
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.ndk_dtl');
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
            $nilai       = $this->request->getPost('nilai') ?: 0;
            $descriptionndk = strtoupper($this->request->getPost('descriptionndk'));


            // Ambil kurs dari header Nota Debit / Kredit
            $ndkHeader = $builderHeader->select('kurs, idtax')->where('docno', $docno)->get()->getRowArray();
            $kurs = $ndkHeader['kurs'] ?? 0;
            $idtax = $ndkHeader['idtax'] ?? '';
            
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
                $nilaipajak = $nilai + ($nilai * $totalPersentase / 100);
            } else {
                // Jika NON pajak, nilaipajak sama dengan nilai
                $nilaipajak = $nilai;
            }

            $builderDetail->where('uniqueid', $uniqueid)->update([
                'qty'          => $qty,
                'qtybonus'     => $qtybonus,
                'harga'        => $harga,
                'multidisc'    => $multidisc,
                'nilai'        => $nilai,
                'nilaikonversi' => $nilaikonversi,  // Tambahkan ini
                'nilaipajak'   => $nilaipajak,      // Tambahkan ini
                'descriptionndk' => $descriptionndk,
                'updateby'     => $nama,
                'updatedate'   => date('Y-m-d H:i:s')
            ]);
            // $builderDetail->where('uniqueid', $uniqueid)->update([
            //     'qty'          => $qty,
            //     'qtybonus'     => $qtybonus,
            //     'harga'        => $harga,
            //     'multidisc'    => $multidisc,
            //     'nilai'        => $nilai,
            //     'descriptionndk' => $descriptionndk,
            //     'updateby'     => $nama,
            //     'updatedate'   => date('Y-m-d H:i:s')
            // ]);



            $ndkHeader = $builderHeader->select('idtax')->where('docno', $docno)->get()->getRowArray();
            $idtax = $ndkHeader['idtax'] ?? '';
            
            // Hitung total DPP (sum nilai dari ndk_dtl)
            $builderTotalDpp = $db->table('sc_tmp.ndk_dtl');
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
            
            // Update header Nota Debit / Kredit
            $builderHeader->where('docno', $docno)->update([
                'dpp' => number_format($dpp, 2, '.', ''),
                'jumlahpajak' => number_format($jumlahPajak, 2, '.', ''),
                'total' => number_format($total, 2, '.', ''),
                'updateby' => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ]);
            
            $message = 'Data berhasil diupdate';
            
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
                    qty,
                    qtyndk,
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
                // CEK APAKAH ITEM SUDAH ADA DI TMP
                // $duplicate = $builderDetail
                //     ->where('docno', $docno)
                //     ->where('docnopp', $docnopp)
                //     ->where('idbarang', $row->idbarang)
                //     ->where('inputby', $nama)
                //     ->countAllResults();

                $sisaQty = $row->qty - ($row->qtyndk + $row->qtyvoid);
                
                // Jika sisa quantity <= 0, skip item ini
                if ($sisaQty <= 0) {
                    continue; // Lewati item ini
                }

                $duplicate = $builderDetail
                    ->where('uniqueid', $row->uniqueid)
                    ->countAllResults();

                if ($duplicate == 0) {
                    $builderDetail->insert([
                        'docno'         => $docno,
                        'docnopp'       => $docnopp,
                        'idbarang'      => $row->idbarang,
                        'uniqueid'      => $row->uniqueid,
                        'nmbarang'      => $row->nmbarang,
                        'unit'          => $row->unit,
                        'qty'           => $sisaQty,
                        'kurs'          => strtoupper($this->request->getPost('kurs')),
                        'idtax'         => strtoupper($this->request->getPost('idtax')),
                        'currcode'      => strtoupper($this->request->getPost('currcode')),
                        'qtybonus'      => 0, // Default 0 untuk new insert
                        'harga'         => 0, // Default 0 untuk new insert
                        'multidisc'     => 0, // Default 0 untuk new insert
                        'nilai'         => 0, // Default 0 untuk new insert
                        'descriptionpp' => $row->description,
                        'descriptionndk' => $row->description,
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

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'message' => $message
        ]);
    }


    public function updateStatusNDK()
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
        $builder = $db->table('sc_trx.ndk');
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



    function updateNDK()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_arap->q_ndk_master($param)->getRowArray();
        $status = trim($dtl['status']);

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $builder = $this->db->table('sc_trx.ndk');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('arap/transaksi/addNDK'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('arap/transaksi/ndk'));
        }
    }

    function showing_ndktrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_arap->q_ndk_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_ndktemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_arap->q_ndk_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_ndk_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_arap->q_ndk_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_ndk_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.ndk_dtl')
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

    public function delete_ndk_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.ndk_dtl');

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

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data Nota Debit / Kredit Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }


    function list_tmp_ndk_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari Nota Debit / KreditST
        $list = $this->m_arap->get_t_ndk_dtl_temp_view($docno);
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
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->harga, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 2, '.', ',') . '% </div>';
            $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 2, '.', ',') . '</div>';
            $row[] = $lm->descriptionndk;
            $row[] = $lm->descriptionpp;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_arap->t_ndk_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_arap->t_ndk_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_ndk_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari Nota Debit / KreditST
        $list = $this->m_arap->get_t_ndk_dtl_view($docno);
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
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->harga, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 2, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 2, '.', ',') . '</div>';
            $row[] = $lm->descriptionndk;
            $row[] = $lm->descriptionpp;
            $data[] = $row;   
            
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_arap->t_ndk_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_arap->t_ndk_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    public function finalEntryNDK()
    {
        $nama = trim($this->session->get('nama'));

        // =========================================================
        // AMBIL POST
        // =========================================================
//        $docno = strtoupper(trim(
//            $this->request->getPost('docno')
//        ));

        // =========================================================
// AMBIL POST DOCNO
// DOCNO = PREFIX / INFIX / SUFFIX
// =========================================================

        $prefix = strtoupper(trim(
            $this->request->getPost('prefix')
        ));

        $infix = strtoupper(trim(
            $this->request->getPost('infix')
        ));

        $suffix = strtoupper(trim(
            $this->request->getPost('suffix')
        ));

        $docno = '';

        if ($prefix !== '' && $infix !== '' && $suffix !== '') {

            $docno =
                $prefix . '/' .
                $infix . '/' .
                $suffix;

        } else {
            $builderTrxError = $this->db->table('sc_mst.trxerror');


            // =========================================================
            // HAPUS ERROR SEBELUMNYA
            // =========================================================
            $builderTrxError
                ->where('userid', $nama)
                ->where('modul', 'I.L.A.1')
                ->delete();
            $builderTrxError->insert([
                'userid'      => $nama,
                'errorcode'   => 3,
                'nomorakhir1' => 0,
                'nomorakhir2' => 0,
                'modul'       => 'I.L.A.1',
            ]);

            return redirect()
                ->to(base_url('/arap/transaksi/addNDK'))
                ->with(
                    'error',
                    'Prefix, Infix, dan Suffix wajib diisi.'
                );
        }

        $cabang = strtoupper(trim(
            $this->request->getPost('cabang')
        ));

        $idtax = strtoupper(trim(
            $this->request->getPost('idtax')
        ));

        $nmsupplier= strtoupper(trim(
            $this->request->getPost('nmsupplier')
        ));

        $isinclusive = $this->request->getPost('isinclusive')
            ? 'YES'
            : 'NO';


        // =========================================================
        // BUILDER
        // =========================================================
        $builderHeader = $this->db->table('sc_tmp.ndk');
        $builderTrxError = $this->db->table('sc_mst.trxerror');


        // =========================================================
        // HAPUS ERROR SEBELUMNYA
        // =========================================================
        $builderTrxError
            ->where('userid', $nama)
            ->where('modul', 'I.L.A.1')
            ->delete();


        // =========================================================
        // VALIDASI DOCNO
        // =========================================================
        if ($docno === '') {

            $builderTrxError->insert([
                'userid'      => $nama,
                'errorcode'   => 3,
                'nomorakhir1' => 0,
                'nomorakhir2' => 0,
                'modul'       => 'I.L.A.1',
            ]);

            return redirect()->to(
                base_url('/arap/transaksi/addNDK')
            );
        }


        // =========================================================
        // AMBIL NILAI
        // =========================================================
        $kurs = trim(
            $this->request->getPost('kurs')
        );

        $dpp = trim(
            $this->request->getPost('dpp')
        );

        $total = trim(
            $this->request->getPost('total')
        );


        // =========================================================
        // NORMALISASI ANGKA
        // =========================================================
        $kursClean = (float) str_replace(
            ',',
            '',
            $kurs ?: '0'
        );

        $dppClean = (float) str_replace(
            ',',
            '',
            $dpp ?: '0'
        );

        $totalClean = (float) str_replace(
            ',',
            '',
            $total ?: '0'
        );


        // =========================================================
        // VALIDASI DPP
        // TIDAK BOLEH 0 / NEGATIF
        // =========================================================
        if ($dppClean <= 0) {

            $builderTrxError->insert([
                'userid'      => $nama,
                'errorcode'   => 3,
                'nomorakhir1' => 0,
                'nomorakhir2' => 0,
                'modul'       => 'I.L.A.1',
            ]);

            return redirect()
                ->to(base_url('/arap/transaksi/addNDK'))
                ->with(
                    'error',
                    'Nilai transaksi harus lebih besar dari 0.'
                );
        }


        // =========================================================
        // KURS
        // IDR = 1
        // =========================================================
        if ($kursClean <= 0) {
            $kursClean = 1;
        }


        // =========================================================
        // TOTAL
        // =========================================================
        if ($totalClean <= 0) {

            $totalClean = $dppClean;
        }


        // =========================================================
        // JUMLAH PAJAK
        // =========================================================
        $jumlahPajak = $totalClean - $dppClean;

        if ($jumlahPajak < 0) {
            $jumlahPajak = 0;
        }


        // =========================================================
        // TANGGAL
        // FORMAT FORM : DD-MM-YYYY
        // =========================================================
        $docdate = trim(
            $this->request->getPost('docdate')
        );

        $docdateph = null;

        if ($docdate !== '') {

            $dateObj = \DateTime::createFromFormat(
                'd-m-Y',
                $docdate
            );

            if ($dateObj !== false) {

                $docdateph = $dateObj->format('Y-m-d');

            } else {

                $builderTrxError->insert([
                    'userid'      => $nama,
                    'errorcode'   => 3,
                    'nomorakhir1' => 0,
                    'nomorakhir2' => 0,
                    'modul'       => 'I.L.A.1',
                ]);

                return redirect()
                    ->to(base_url('/arap/transaksi/addNDK'))
                    ->with(
                        'error',
                        'Format tanggal tidak valid.'
                    );
            }
        }


        // =========================================================
        // DATA HEADER
        // =========================================================
        $data = [

            'docno'          => $docno,

            'cabang'         => $cabang,

            'docdate'        => $docdateph,

            'jthtempo' => (float) str_replace(
                ',',
                '',
                $this->request->getPost('jthtempo') ?: '0'
            ),
            'isinclusive'    => $isinclusive,

            'kdsalesman'     => strtoupper(
                trim(
                    $this->request->getPost('kdsalesman')
                )
            ),

            'kdsupplier'     => strtoupper(
                trim(
                    $this->request->getPost('kdsupplier')
                )
            ),

            'nmsupplier'     => strtoupper(
                trim(
                    $this->request->getPost('nmsupplier')
                )
            ),

            'alamatsupplier' => strtoupper(
                trim(
                    $this->request->getPost('alamatsupplier')
                )
            ),

            'idtax'          => $idtax,

            'currcode'       => strtoupper(
                trim(
                    $this->request->getPost('currcode')
                )
            ),

            'kurs'           => $kursClean,

            'dpp'            => $dppClean,

            'jumlahpajak'    => $jumlahPajak,

            'total'          => $totalClean,

            'nilai'          => $totalClean * $kursClean,

            'dk'             => strtoupper(
                trim(
                    $this->request->getPost('dk')
                )
            ),

            'perkiraanarap'  => strtoupper(
                trim(
                    $this->request->getPost('perkiraanarap')
                )
            ),

            'perkiraanlawan' => strtoupper(
                trim(
                    $this->request->getPost('perkiraanlawan')
                )
            ),

            'keterangan'     => strtoupper(
                trim(
                    $this->request->getPost('keterangan')
                )
            ),

            'status'         => 'E'
        ];


        // =========================================================
        // CEK DATA HEADER
        // =========================================================
        $cekData = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();


        // =========================================================
        // MULAI TRANSACTION
        // =========================================================
        $this->db->transBegin();


        try {

            // =====================================================
            // UPDATE EXISTING
            // =====================================================
            if ($cekData) {

                $data['updateby'] = $nama;
                $data['updatedate'] = date(
                    'Y-m-d H:i:s'
                );


                $updateHeader = $builderHeader
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($data);


                if (!$updateHeader) {

                    throw new \Exception(
                        'Gagal update header NDK.'
                    );
                }

            }

            // =====================================================
            // INSERT NEW
            // =====================================================
            else {

                $data['inputby'] = $nama;

                $data['inputdate'] = date(
                    'Y-m-d H:i:s'
                );


                $insertHeader = $builderHeader
                    ->insert($data);


                if (!$insertHeader) {

                    throw new \Exception(
                        'Gagal insert header NDK.'
                    );
                }
            }


            // =====================================================
            // FINAL STATUS
            // =====================================================
            $updateStatus = $builderHeader
                ->where('inputby', $nama)
                ->update([
                    'status' => 'F'
                ]);


            if (!$updateStatus) {

                throw new \Exception(
                    'Gagal mengubah status NDK menjadi F.'
                );
            }


            // =====================================================
            // CEK TRANSACTION
            // =====================================================
            if ($this->db->transStatus() === false) {

                throw new \Exception(
                    'Database transaction gagal.'
                );
            }


            // =====================================================
            // COMMIT
            // =====================================================
            $this->db->transCommit();


            // =====================================================
            // SUCCESS
            // =====================================================
            return redirect()->to(
                base_url('/arap/transaksi/ndk')
            );


        } catch (\Throwable $e) {

            // =====================================================
            // ROLLBACK
            // =====================================================
            $this->db->transRollback();


            // =====================================================
            // LOG ERROR
            // =====================================================
            log_message(
                'error',
                'FINAL ENTRY NDK ERROR: ' .
                $e->getMessage()
            );


            // =====================================================
            // SIMPAN ERROR TRANSAKSI
            // =====================================================
            $builderTrxError->insert([
                'userid'      => $nama,
                'errorcode'   => 3,
                'nomorakhir1' => 0,
                'nomorakhir2' => 0,
                'modul'       => 'I.L.A.1',
            ]);


            return redirect()
                ->to(base_url('/arap/transaksi/addNDK'))
                ->with(
                    'error',
                    'Gagal menyimpan transaksi NDK.'
                );
        }
    }
    
    public function finalEntryNDK_DP()
    {
        $nama = trim($this->session->get('nama'));

        $this->db->transStart();

        /*
        ==========================
        VALIDASI DATA Nota Debit / Kredit
        ==========================
        */

        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' 
                    AND (COALESCE(unit, '') = ''  
                    OR qty = '0.00' 
                    OR qty = '0' 
                    OR COALESCE(nmbarang, '') = '' 
                    OR COALESCE(descriptionndk, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_arap->q_ndk_master_temp($param)->getRowArray();
        $cek = $this->m_arap->q_ndk_dtl_temp($paramdtl);
        $cek2 = $this->m_arap->q_ndk_dtl_temp($paramdtl2);

        if(!$header){
            return redirect()->to(base_url('/arap/transaksi/addNDK'));
        }

        $status = trim($header['status']);

        /*
        ==========================
        TRX ERROR CLEAN
        ==========================
        */

        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid',$nama)
                        ->where('modul','I.L.A.1')
                        ->delete();

        if (($status === 'E' && $cek->getNumRows() > 0) || ($cek2->getNumRows() <= 0))
        {
            $builder_trxerror->insert([
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.L.A.1',
            ]);

            return redirect()->to(base_url('/arap/transaksi/addNDK'));
        }

        /*
        ==========================
        AMBIL Nota Debit / KreditST DATA
        ==========================
        */

        $docdate   = trim($this->request->getPost('docdate'));
        $senddate  = trim($this->request->getPost('senddate'));
        $jthtempo = $this->cleanNumber($this->request->getPost('jthtempo'));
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

        $kurs     = $this->cleanNumber($this->request->getPost('kurs'));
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
        UPDATE HEADER TMP Nota Debit / Kredit
        ==========================
        */

        $this->db->table('sc_tmp.ndk')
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

        $header = $this->db->table('sc_tmp.ndk')
            ->where('inputby',$nama)
            ->get()
            ->getRowArray();

        $idurutNDK = $header['idurut'];

        $this->db->table('sc_tmp.ndk')
            ->where('inputby',$nama)
            ->update(['status'=>'F']);

        /* ambil Nota Debit / Kredit final */

        $trxNDK = $this->db->table('sc_trx.ndk')
            ->where('idurut',$idurutNDK)
            ->get()
            ->getRowArray();

        $docnoNDKFinal = $trxNDK['docno'];

        /* ambil suffix */

        /*
        ==========================
        GENERATE DOCNO UMB
        ==========================
        */
        
        $prefix = 'UMK';
        $infix = date('ym', strtotime($this->session->get('logindate')));
        // $kodeSuffix = 'PT';
        $parts = explode('/',$docnoNDKFinal);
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
        LINK Nota Debit / Kredit → UMB
        ==========================
        */

        $this->db->table('sc_trx.ndk')
            ->where('docno',$docnoNDKFinal)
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
            base_url('/arap/transaksi/addUMB')
        );
    }


    function show_ndk(){
        $module = 'NDK';
        $table = 'sc_trx.ndk';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.ndk');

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

        $title = " Rendkrt Purchase Order";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("arap/transaksi/api_ndk/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
            $datamrt =  base_url("assets/mrt/rendkrt_ndk.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/rendkrt_pp_non_header.mrt") ;
        // }

        return $this->fiky_rendkrt->render($datajson,$datamrt,$title,$nama,$module,$table,$docno);
    }

    function api_ndk(){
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
        $datamst = $this->m_arap->q_ndk_master($param);
        $datadtl = $this->m_arap->q_ndk_dtl($param);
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



    public function lapndk()
    {
        $data['title'] = "Laporan Nota Debit / Kredit";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.L.A.2'; $versirelease='I.L.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.L.A.2'";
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
        // $param = " and coalesce(inputby,'')='$nama'";
        // $dtl = $this->m_arap->q_ndk_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        // if ($dtl->getNumRows()>0) {
        //     $title = "WARNING !!!";
        //     $urlclear = base_url('arap/transaksi/clearEntryNDK');
        //     $urlnext = base_url('arap/transaksi/addNDK');
        //     $body = " Entry not finished found....!!!";
        //     $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        // } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.L.A.2';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();        
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('arap/v_list_lapndk',$data);
    }




    /* =========================================================
       FILTER & FORMAT LAPORAN NOTA DEBIT / KREDIT
       ========================================================= */
    private function _lapndk_filter()
    {
        $tglrange = trim((string) $this->request->getPost('tglrange'));
        $tglAwal  = '';
        $tglAkhir = '';

        if ($tglrange !== '') {
            $parts = array_map('trim', explode(' - ', $tglrange));
            if (count($parts) === 2) {
                $d1 = \DateTime::createFromFormat('d-m-Y', $parts[0]);
                $d2 = \DateTime::createFromFormat('d-m-Y', $parts[1]);
                if ($d1 && $d2) {
                    $tglAwal  = $d1->format('Y-m-d');
                    $tglAkhir = $d2->format('Y-m-d');
                }
            }
        }

        $status = strtoupper(trim((string) $this->request->getPost('status')));
        if (!in_array($status, ['F', 'E', 'C', 'ALL'], true)) {
            $status = 'F';
        }

        $dk = strtoupper(trim((string) $this->request->getPost('dk')));
        if (!in_array($dk, ['D', 'K'], true)) {
            $dk = '';
        }

        return [
            'tgl_awal'  => $tglAwal,
            'tgl_akhir' => $tglAkhir,
            'cabang'    => trim((string) $this->request->getPost('cabang')),
            'partner'   => trim((string) $this->request->getPost('partner')),
            'dk'        => $dk,
            'status'    => $status,
            'keyword'   => trim((string) $this->request->getPost('keyword')),
        ];
    }

    private function _lapndk_status_label($status)
    {
        switch (strtoupper(trim((string) $status))) {
            case 'F':
                return 'POSTED';
            case 'E':
                return 'ENTRY';
            case 'C':
                return 'CANCELLED';
            default:
                return trim((string) $status);
        }
    }

    function list_lapndk()
    {
        $filter = $this->_lapndk_filter();

        if ($filter['tgl_awal'] === '' || $filter['tgl_akhir'] === '') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tanggal laporan wajib diisi (dd-mm-yyyy - dd-mm-yyyy).',
            ]);
        }

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);

        $all = in_array($perpage, [0, -1], true);
        if (!$all && ($perpage < 1 || $perpage > 500)) {
            $perpage = 25;
        }

        $total      = $this->m_arap->q_lapndk_register_count($filter);
        $byCurrency = $this->m_arap->q_lapndk_register_summary_currency($filter);

        $summaryByCurrency = [];
        foreach ($byCurrency as $s) {
            $debit  = (float) ($s['total_debit'] ?? 0);
            $kredit = (float) ($s['total_kredit'] ?? 0);

            $summaryByCurrency[] = [
                'currcode'     => trim((string) ($s['currcode'] ?? 'IDR')) ?: 'IDR',
                'total_nota'   => (int) ($s['total_nota'] ?? 0),
                'total_debit'  => $debit,
                'total_kredit' => $kredit,
                'total_dpp'    => (float) ($s['total_dpp'] ?? 0),
                'total_pajak'  => (float) ($s['total_pajak'] ?? 0),
                'selisih'      => $debit - $kredit,
            ];
        }

        $offset = $all ? 0 : ($page - 1) * $perpage;
        $limit  = $all ? null : $perpage;

        $rows = $this->m_arap->q_lapndk_register($filter, $limit, $offset)->getResultArray();

        $data = [];
        $no   = $offset;

        foreach ($rows as $row) {
            $no++;

            $row['no']           = $no;
            $row['docdate_fmt']  = !empty($row['docdate'])
                ? date('d-m-Y', strtotime($row['docdate']))
                : '';
            $row['total']        = (float) $row['total'];
            $row['dpp']          = (float) $row['dpp'];
            $row['jumlahpajak']  = (float) $row['jumlahpajak'];
            $row['kurs']         = (float) $row['kurs'];
            $row['debit']        = (float) $row['debit'];
            $row['kredit']       = (float) $row['kredit'];
            $row['tipe_label']   = ($row['dk'] === 'K')
                ? 'KREDIT'
                : (($row['dk'] === 'D') ? 'DEBIT' : '-');
            $row['status_label'] = $this->_lapndk_status_label($row['status']);

            $data[] = $row;
        }

        $totalPage = $all ? 1 : (int) ceil($total / max(1, $perpage));

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $data,
            'page'       => $all ? 1 : $page,
            'perpage'    => $all ? 0 : $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'summary'    => [
                'total_nota'  => $total,
                'by_currency' => $summaryByCurrency,
            ],
        ]);
    }

    /* =========================================================
       EXPORT EXCEL LAPORAN NOTA DEBIT / KREDIT
       ========================================================= */
    public function export_lapndk()
    {
        $filter = $this->_lapndk_filter();

        if ($filter['tgl_awal'] === '' || $filter['tgl_akhir'] === '') {
            exit('Tanggal laporan wajib diisi.');
        }

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) {
            ob_end_clean();
        }

        $rows    = $this->m_arap->q_lapndk_register($filter, null, 0)->getResultArray();
        $summary = $this->m_arap->q_lapndk_register_summary_currency($filter);

        $periode = date('d-m-Y', strtotime($filter['tgl_awal']))
                 . ' s/d ' . date('d-m-Y', strtotime($filter['tgl_akhir']));

        $infoFilter = 'Cabang : ' . ($filter['cabang'] !== '' ? $filter['cabang'] : 'SEMUA')
            . '   |   Partner : ' . ($filter['partner'] !== '' ? $filter['partner'] : 'SEMUA')
            . '   |   Tipe : ' . ($filter['dk'] === '' ? 'SEMUA' : ($filter['dk'] === 'D' ? 'DEBIT' : 'KREDIT'))
            . '   |   Status : ' . ($filter['status'] === 'ALL' ? 'SEMUA' : $this->_lapndk_status_label($filter['status']))
            . '   |   Pencarian : ' . ($filter['keyword'] !== '' ? $filter['keyword'] : '-');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nota Debit Kredit');

        $sheet->setCellValue('A1', 'LAPORAN NOTA DEBIT / KREDIT');
        $sheet->mergeCells('A1:O1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Periode : ' . $periode);
        $sheet->mergeCells('A2:O2');
        $sheet->setCellValue('A3', $infoFilter);
        $sheet->mergeCells('A3:O3');
        $sheet->setCellValue('A4', 'Jumlah Nota : ' . count($rows)
            . '   |   Dicetak : ' . date('d-m-Y H:i:s')
            . '   |   Sumber : NDK + jurnal POSTED (NDKAPD/NDKAPK/NDKARD/NDKARK)');
        $sheet->mergeCells('A4:O4');

        $headers = [
            'No', 'No. NDK', 'Tanggal', 'Cabang', 'Tipe', 'No. Jurnal',
            'Kode Partner', 'Nama Partner', 'Perkiraan Debit', 'Perkiraan Kredit',
            'Keterangan', 'Curr', 'Debit', 'Kredit', 'Status',
        ];
        $sheet->fromArray($headers, null, 'A6');
        $sheet->getStyle('A6:O6')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => [
                'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1F2937'],
            ],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            'borders'   => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color'       => ['argb' => 'FF9CA3AF'],
                ],
            ],
        ]);

        $rowNum = 7;
        $no     = 0;

        foreach ($rows as $r) {
            $no++;

            $dk = strtoupper(trim((string) ($r['dk'] ?? '')));
            $tipe = $dk === 'K' ? 'KREDIT' : ($dk === 'D' ? 'DEBIT' : '-');
            $cabang = trim((string) ($r['cabang'] ?? ''));
            $nmcabang = trim((string) ($r['nmcabang'] ?? ''));

            $sheet->fromArray([
                $no,
                trim((string) ($r['docno'] ?? '')),
                !empty($r['docdate']) ? date('d-m-Y', strtotime($r['docdate'])) : '',
                $cabang . ($nmcabang !== '' ? ' - ' . $nmcabang : ''),
                $tipe,
                trim((string) ($r['jurnal_docno'] ?? '')),
                trim((string) ($r['kdsupplier'] ?? '')),
                trim((string) ($r['nmsupplier'] ?? '')),
                trim((string) ($r['debit_accounts'] ?? '')),
                trim((string) ($r['credit_accounts'] ?? '')),
                trim((string) ($r['keterangan'] ?? '')),
                trim((string) ($r['currcode'] ?? '')),
                (float) ($r['debit'] ?? 0),
                (float) ($r['kredit'] ?? 0),
                $this->_lapndk_status_label($r['status'] ?? ''),
            ], null, 'A' . $rowNum, true);

            if ($no % 2 === 1) {
                $sheet->getStyle('A' . $rowNum . ':O' . $rowNum)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF9FAFB');
            }

            $rowNum++;
        }

        $lastData = max(7, $rowNum - 1);

        $totalRows = [];

        if ($no === 0) {
            $sheet->setCellValue('A7', 'Tidak ada data untuk filter yang dipilih.');
            $sheet->mergeCells('A7:O7');
            $rowNum = 8;
        } else {
            foreach ($summary as $s) {
                $curr = trim((string) ($s['currcode'] ?? 'IDR')) ?: 'IDR';

                $sheet->mergeCells('A' . $rowNum . ':L' . $rowNum);
                $sheet->setCellValue('A' . $rowNum, 'GRAND TOTAL (' . $curr . ')');
                $sheet->setCellValue('M' . $rowNum, (float) ($s['total_debit'] ?? 0));
                $sheet->setCellValue('N' . $rowNum, (float) ($s['total_kredit'] ?? 0));
                $sheet->setCellValue('O' . $rowNum, (int) ($s['total_nota'] ?? 0) . ' NOTA');
                $sheet->getStyle('A' . $rowNum . ':O' . $rowNum)->applyFromArray([
                    'font'      => ['bold' => true],
                    'fill'      => [
                        'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFFFF2CC'],
                    ],
                    'alignment' => ['horizontal' => 'right'],
                ]);

                $totalRows[] = $rowNum;
                $rowNum++;
            }
        }

        $sheet->setCellValue('A' . $rowNum, 'Catatan: kolom Debit/Kredit mengikuti sisi dokumen NDK '
            . '(D = Debit, K = Kredit) dan dinyatakan dalam mata uang dokumen (kolom Curr); '
            . 'total dihitung per valuta. Perkiraan Debit/Kredit diambil dari baris jurnal POSTED '
            . '(termasuk pajak bila ada).');
        $sheet->mergeCells('A' . $rowNum . ':O' . $rowNum);
        $sheet->getStyle('A' . $rowNum)->getFont()->setItalic(true);

        $sheet->getStyle('A6:O' . $lastData)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
            ->getColor()->setARGB('FFE5E7EB');

        if ($no > 0) {
            $sheet->getStyle('M7:N' . $lastData)->getNumberFormat()->setFormatCode('#,##0.00');

            foreach ($totalRows as $totalRow) {
                $sheet->getStyle('M' . $totalRow . ':N' . $totalRow)
                    ->getNumberFormat()->setFormatCode('#,##0.00');
            }

            $sheet->setAutoFilter('A6:O' . $lastData);
        }

        $widths = [
            'A' => 6, 'B' => 22, 'C' => 12, 'D' => 34, 'E' => 10, 'F' => 22,
            'G' => 14, 'H' => 34, 'I' => 40, 'J' => 40, 'K' => 40, 'L' => 8,
            'M' => 16, 'N' => 16, 'O' => 12,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $sheet->getStyle('I7:J' . $lastData)->getAlignment()
            ->setWrapText(true)
            ->setVertical('top');

        $sheet->freezePane('A7');

        $namaFile = 'Laporan_Nota_Debit_Kredit_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    public function laporan_jurnal_transaksi_ndk()
    {
        $docno = trim($this->request->getPost('docno'));

        if ($docno === '') {
            return $this->response->setJSON([
                'status'   => false,
                'messages' => 'Doc No NDK tidak ditemukan',
                'data'     => []
            ]);
        }

        $params = $this->db->escape($docno);

        $params = "
        AND (
            TRIM(jd.ref_docno) = {$params}
            OR TRIM(jh.docno) = {$params}
        )
    ";

        $query = $this->m_arap->q_laporan_jurnal_transaksi_ndk($params);

        return $this->response->setJSON([
            'status'   => true,
            'messages' => 'OK',
            'data'     => $query->getResultArray()
        ]);
    }


    public function cancelNDK()
    {
        $docno = trim(
            $this->request->getPost('docno')
        );

        if ($docno === '') {

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno NDK tidak boleh kosong.'
            ]);
        }


        $db = \Config\Database::connect();


        try {

            $db->transBegin();


            // =====================================================
            // CEK DOKUMEN NDK
            // =====================================================

            $ndk = $db->table('sc_trx.ndk')
                ->where('docno', $docno)
                ->get()
                ->getRow();


            if (!$ndk) {

                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Dokumen NDK tidak ditemukan.'
                ]);
            }


            // =====================================================
            // UPDATE STATUS NDK = C
            // =====================================================

            $db->table('sc_trx.ndk')
                ->where('docno', $docno)
                ->update([
                    'status' => 'C'
                ]);


            // =====================================================
            // HAPUS transaction_dt DETAIL
            // =====================================================

            $db->table('sc_trx.transaction_dt')
                ->where('docno', $docno)
                ->delete();


            // =====================================================
            // CEK TRANSACTION
            // =====================================================

            if ($db->transStatus() === false) {

                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Cancel NDK gagal.'
                ]);
            }


            $db->transCommit();


            return $this->response->setJSON([
                'success' => true,
                'message' => 'Dokumen NDK berhasil dibatalkan.',
                'docno'   => $docno
            ]);


        } catch (\Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'Cancel NDK Error: ' .
                $e->getMessage()
            );


            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    // ============== Tanda Terima ====================================

    public function tterima()
    {
        $data['title'] = "Tanda Terima Supplier";

        $dtlbranch = $this->m_global->q_branch()->getRowArray();
        $branch = $dtlbranch['branch'];

        /* CODE UNTUK VERSI */
        $nama = trim($this->session->get('nama'));
        $kodemenu = 'I.L.A.2';
        $versirelease = 'I.L.A.2/01';
        $releasedate = date('2025-04-12 00:00:00');

        $versidb = $this->fiky_version->version(
            $kodemenu,
            $versirelease,
            $releasedate,
            $nama
        );

        $x = $this->fiky_menu->menus(
            $kodemenu,
            $versirelease,
            $releasedate
        );

        $data['x'] = $x['rows'];
        $data['y'] = $x['res'];
        $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version'] = $versidb;
        /* END CODE UNTUK VERSI */

        /* CEK ERROR TRANSAKSI */
        $paramerror = " and userid='$nama' and modul='I.L.A.2'";

        $dtlerror = $this->m_trxerror
            ->q_trxerror($paramerror)
            ->getRowArray();

        $count_err = $this->m_trxerror
            ->q_trxerror($paramerror)
            ->getNumRows();

        $errordesc = isset($dtlerror['description'])
            ? trim($dtlerror['description'])
            : '';

        $nomorakhir1 = isset($dtlerror['nomorakhir1'])
            ? trim($dtlerror['nomorakhir1'])
            : '';

        $errorcode = isset($dtlerror['errorcode'])
            ? trim($dtlerror['errorcode'])
            : '';

        if ($count_err > 0 && $errordesc != '') {
            if ($errorcode == 0) {
                $data['message'] = "
                <div class='alert alert-info'>
                    DATA SUCCESSFULLY PROCESSED $nomorakhir1
                </div>";
            } else {
                $data['message'] = "
                <div class='alert alert-info'>
                    $errordesc
                </div>";
            }
        } else {
            if ($errorcode == '0') {
                $data['message'] = "
                <div class='alert alert-info'>
                    DATA SUCCESSFULLY PROCESSED $nomorakhir1
                </div>";
            } else {
                $data['message'] = "";
            }
        }

        /* ITEM ENTRY MASTER CHECK */
        $param = " and coalesce(inputby,'')='$nama'";

        // TODO: Ganti dengan query master temporary Tanda Terima Supplier
        // Query master temporary Tanda Terima Supplier
        $dtl = $this->m_arap->q_tterima_master_temp($param);

        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows() > 0) {
            $title = "WARNING !!!";

            $urlclear = base_url('arap/transaksi/clearEntryTterima');
            $urlnext  = base_url('arap/transaksi/addTterima');

            $body = "Entry not finished found....!!!";

            $data['showUnfinish'] = $this->m_trxerror->unfinish(
                $nama,
                $urlclear,
                $urlnext,
                $title,
                $body
            );
        } else {
            $data['showUnfinish'] = '';
        }

        /* HAK AKSES MENU */
        $kmenu = 'I.L.A.2';
        $role = trim($this->session->get('roleid'));

        $data['dtl_akses'] = $this->m_role
            ->detail_user_akses($role, $kmenu)
            ->getRowArray();

        /* HAPUS ERROR TRANSAKSI USER */
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);

        return $this->template->render(
            '/arap/tterima/v_list_tterima',
            $data
        );
    }


    public function addTterima()
    {
        /* Penambahan Squence */
        $data['title']="Nota Tanda Terima";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.L.A.2'; $versirelease='I.L.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.L.A.2'";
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

        // =====================================================
        // AMBIL TANDA TERIMA TEMP USER
        // HANYA YANG STATUS = E
        // =====================================================
        $builderTmp = $this->db
            ->table('sc_tmp.tterima_hd')
            ->where('TRIM(inputby)', $nama)
            ->where('TRIM(status)', 'E')
            ->orderBy('inputdate', 'DESC')
            ->limit(1);

        $data['dtldata'] = $builderTmp
            ->get()
            ->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_purchase->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('arap/trans/tterima'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;

        // Catatan: header draft Tanda Terima sudah diambil dari
        // sc_tmp.tterima_hd (status E) di atas. Jangan menimpanya
        // dengan data temp modul lain (sebelumnya keliru memakai
        // sc_tmp.po) karena akan mengisi #docno dengan nomor PO
        // dan membuat cabang session tidak pernah dipakai.

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('arap/tterima/v_add_tterima',$data);
    }
    /**
     * DataTables list Tanda Terima Supplier
     */
    /**
     * DataTables list Tanda Terima Supplier
     */
    public function listTterimaTrx()
    {
        $list = $this->m_arap->get_t_tterima_hd();
        $data = array();
        $no = (int) ($_POST['start'] ?? 0);

        $kmenu = 'I.L.A.2';
        $role = trim($this->session->get('roleid'));

        $dtlAkses = $this->m_role
            ->detail_user_akses($role, $kmenu)
            ->getRowArray();

        $canUpdate = isset($dtlAkses['a_update']) &&
            trim($dtlAkses['a_update']) === 't';

        $canView = isset($dtlAkses['a_view']) &&
            trim($dtlAkses['a_view']) === 't';

        $docStatusIcon = function ($value, $label) {
            $value = strtoupper(trim((string) $value));

            $checked = in_array(
                $value,
                array('1', 'Y', 'YES', 'TRUE', 'T', 'OK', 'ADA'),
                true
            );

            if ($checked) {
                return '
                <span class="d-inline-block me-1" title="' .
                    htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '">
                    <i class="fa fa-check-circle text-success"
                       style="font-size:18px;"></i>
                </span>';
            }

            return '
            <span class="d-inline-block me-1" title="' .
                htmlspecialchars($label . ' belum dicentang', ENT_QUOTES, 'UTF-8') . '">
                <i class="fa fa-circle-o text-muted"
                   style="font-size:18px;"></i>
            </span>';
        };

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $docno = trim($lm->docno ?? '');

            $menuContent = '';

            if ($canUpdate) {
                $menuContent .= '
                <a class="dropdown-item bg-warning"
                   href="' .
                    base_url('arap/transaksi/updateTterima') .
                    '?id=' . bin2hex($docno) . '">
                    <i class="fa fa-edit"></i>
                    Edit Tanda Terima
                </a>';
            }

            if ($canView) {
                $menuContent .= '
                <a class="dropdown-item"
                   href="' .
                    base_url('arap/transaksi/detailTterima') .
                    '?docno=' . urlencode($docno) . '">
                    <i class="fa fa-eye"></i>
                    Detail Tanda Terima
                </a>';
            }

            $docnoJs = htmlspecialchars(
                $docno,
                ENT_QUOTES,
                'UTF-8'
            );

            $menuContent .= '
            <a class="dropdown-item bg-primary text-white"
               href="#"
               onclick="btnCetakTterima(\'' . $docnoJs . '\'); return false;">
                <i class="fa fa-print"></i>
                Cetak Tanda Terima
            </a>';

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

            $statusDokumen = '
            <div class="d-flex align-items-center justify-content-center"
                 style="white-space:nowrap;">
                ' .
                $docStatusIcon($lm->cekinvoice ?? '', 'Invoice') .
                $docStatusIcon($lm->cekfakturpajak ?? '', 'Faktur Pajak') .
                $docStatusIcon($lm->ceksj ?? '', 'Surat Jalan') .
                $docStatusIcon($lm->cekpenerimaan ?? '', 'Penerimaan') .
                $docStatusIcon($lm->cekbeaimport ?? '', 'Bea Import') .
                $docStatusIcon($lm->cekdokumen ?? '', 'Dokumen') .
                '</div>';

            $row[] = $no;

            $row[] = $dropdownMenu;

            $row[] = htmlspecialchars(
                $docno,
                ENT_QUOTES,
                'UTF-8'
            );

            $row[] = htmlspecialchars(
                !empty($lm->docdate)
                    ? date('d-m-Y', strtotime($lm->docdate))
                    : '',
                ENT_QUOTES,
                'UTF-8'
            );

            $row[] = htmlspecialchars(
                trim($lm->nmsupplier ?? ''),
                ENT_QUOTES,
                'UTF-8'
            );

            $row[] = htmlspecialchars(
                trim($lm->currcode ?? ''),
                ENT_QUOTES,
                'UTF-8'
            );

            $row[] = number_format(
                (float) ($lm->total ?? 0),
                2,
                '.',
                ','
            );

            $row[] = (
                (float) ($lm->total ?? 0) ===
                (float) ($lm->balance ?? 0)
            )
                ? '<span class="badge"
                     style="background-color:#198754;color:#fff;font-weight:bold;">
                    BALANCE
               </span>'
                : '<span class="badge"
                     style="background-color:#dc3545;color:#fff;font-weight:bold;">
                    NOT BALANCE
               </span>';

            $row[] = htmlspecialchars(
                trim($lm->keterangan ?? ''),
                ENT_QUOTES,
                'UTF-8'
            );

            $row[] = $statusDokumen;

            // Input By
            $row[] = htmlspecialchars(
                trim($lm->inputby ?? ''),
                ENT_QUOTES,
                'UTF-8'
            );

            // Input Date
            $row[] = htmlspecialchars(
                !empty($lm->inputdate)
                    ? date('d-m-Y H:i:s', strtotime($lm->inputdate))
                    : '',
                ENT_QUOTES,
                'UTF-8'
            );

            $data[] = $row;
        }

        $output = array(
            'draw' => (int) ($_POST['draw'] ?? 0),
            'recordsTotal' => $this->m_arap->t_tterima_hd_count_all(),
            'recordsFiltered' => $this->m_arap->t_tterima_hd_count_filtered(),
            'data' => $data
        );

        echo $this->fiky_encryption->jDatatable($output);
    }

    public function getTterimaPrint()
    {
        $docno = trim($this->request->getPost('docno') ?? '');

        if ($docno === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor Tanda Terima tidak tersedia.'
            ]);
        }

        $db = \Config\Database::connect();

        try {

            $header = $db->table('sc_trx.tterima_hd')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            if (!$header) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data Tanda Terima tidak ditemukan.'
                ]);
            }

            $detail = $db->table('sc_trx.tterima_dt')
                ->where('docno', $docno)
                ->orderBy('idurut', 'ASC')
                ->get()
                ->getResultArray();

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data Tanda Terima berhasil diambil.',
                'data' => [
                    'header' => $header,
                    'detail' => $detail
                ]
            ]);

        } catch (\Throwable $e) {

            log_message(
                'error',
                'getTterimaPrint error: ' . $e->getMessage()
            );

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data Tanda Terima.'
            ]);
        }
    }

    // ============================================================
// LIST DETAIL TANDA TERIMA
// Owner : nama session
// Header harus status E
// ============================================================
    public function listTterimaDetail()
    {
        $db      = db_connect();
        $request = $this->request;
        $session = session();

        $nama = trim(
            (string) $session->get('nama')
        );

        if ($nama === '') {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Session nama tidak ditemukan.'
                ]);
        }

        $docno = trim(
            (string) $request->getPost('docno')
        );

        if ($docno === '') {
            return $this->response->setJSON([
                'success' => true,
                'data'    => []
            ]);
        }

        $data = $db->table('sc_tmp.tterima_dt')
            ->select('
            idurut,
            docno,
            idunique,
            nobukti,
            docref,
            noperkiraan,
            namaperkiraan,
            keterangan,
            TRIM(dk) AS dk,
            costprofitcenter,
            nilai,
            status,
            inputby,
            inputdate,
            updateby,
            updatedate,
            docnotmp
        ')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->where('status', 'E')
            ->orderBy('idurut', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'success' => true,
            'status'  => true,
            'data'    => $data
        ]);
    }

    // ============================================================
// SAVE / UPDATE DETAIL TANDA TERIMA
// INSERT : sc_tmp.tterima_dt
// UPDATE : sc_tmp.tterima_dt
// Owner  : nama session
// Header : status E
// ============================================================
    public function saveTterimaDetail()
    {
        $db      = db_connect();
        $request = $this->request;
        $session = session();

        $transStarted = false;

        try {

            // =====================================================
            // USER
            // =====================================================
            $nama = trim(
                (string) $session->get('nama')
            );

            if ($nama === '') {
                return $this->response
                    ->setStatusCode(401)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Session nama tidak ditemukan. Silakan login kembali.'
                    ]);
            }

            // =====================================================
            // ID HEADER
            // =====================================================
            $idurutHeader = trim(
                (string) $request->getPost('idurut')
            );

            if (
                $idurutHeader === '' ||
                !ctype_digit($idurutHeader)
            ) {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'ID header Tanda Terima tidak valid.'
                    ]);
            }

            $idurutHeader = (int) $idurutHeader;

            // =====================================================
            // ID DETAIL / ID UNIQUE
            //
            // idurut_detail = SERIAL numeric
            // idunique      = MD5(docno.inputdate.inputby)
            //
            // uniqueid tetap diterima untuk kompatibilitas,
            // tetapi TIDAK lagi dianggap selalu numeric.
            // =====================================================
            $idurutDetailRaw = trim(
                (string) $request->getPost('idurut_detail')
            );

            $iduniquePosted = trim(
                (string) (
                $request->getPost('idunique')
                    ?: $request->getPost('uniqueid')
                )
            );

            $idurutDetail = 0;

            if ($idurutDetailRaw !== '') {

                if (!ctype_digit($idurutDetailRaw)) {
                    return $this->response
                        ->setStatusCode(400)
                        ->setJSON([
                            'success' => false,
                            'message' => 'ID detail tidak valid.'
                        ]);
                }

                $idurutDetail = (int) $idurutDetailRaw;

            } elseif (
                $iduniquePosted !== '' &&
                preg_match('/^[a-f0-9]{32}$/i', $iduniquePosted)
            ) {

                // idunique MD5 akan dipakai sebagai pencarian UPDATE.
                // Nilai numeric idurut detail akan diambil dari database.

            } elseif ($iduniquePosted !== '') {

                // Kompatibilitas dengan frontend lama yang mengirim
                // uniqueid sebagai numeric ID detail.
                if (ctype_digit($iduniquePosted)) {
                    $idurutDetail = (int) $iduniquePosted;
                } else {
                    return $this->response
                        ->setStatusCode(400)
                        ->setJSON([
                            'success' => false,
                            'message' => 'ID detail / ID unique tidak valid.'
                        ]);
                }
            }

            // =====================================================
            // PERKIRAAN
            // =====================================================
            $perkiraan = strtoupper(
                trim((string) $request->getPost('perkiraan'))
            );

            if ($perkiraan === '') {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Perkiraan wajib diisi.'
                    ]);
            }

            // =====================================================
            // KETERANGAN
            // =====================================================
            $keterangan = strtoupper(
                trim((string) $request->getPost('keterangan_dtl'))
            );

            if ($keterangan === '') {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Keterangan detail wajib diisi.'
                    ]);
            }

            // =====================================================
            // DK
            // =====================================================
            $dk = strtoupper(
                trim((string) $request->getPost('dk'))
            );

            if (!in_array($dk, ['D', 'K'], true)) {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Debit / Kredit tidak valid. Nilai harus D atau K.'
                    ]);
            }

            // =====================================================
            // NILAI
            // =====================================================
            $nilaiRaw = trim(
                (string) $request->getPost('nilai')
            );

            $nilaiRaw = str_replace(
                ',',
                '',
                $nilaiRaw
            );

            $nilaiRaw = preg_replace(
                '/[^0-9.\-]/',
                '',
                $nilaiRaw
            );

            if (
                $nilaiRaw === '' ||
                $nilaiRaw === '-' ||
                !is_numeric($nilaiRaw)
            ) {
                $nilai = 0;
            } else {
                $nilai = (float) $nilaiRaw;
            }

            if ($nilai < 0) {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Nilai tidak boleh negatif.'
                    ]);
            }

            // =====================================================
            // STRING LAIN
            // =====================================================
            $nobukti = strtoupper(
                trim((string) $request->getPost('nobukti'))
            );

            $namaperkiraan = strtoupper(
                trim((string) $request->getPost('namaperkiraan'))
            );

            $costprofitcenter = strtoupper(
                trim((string) $request->getPost('costcenter'))
            );

            // =====================================================
            // TRANSACTION
            // =====================================================
            $db->transBegin();
            $transStarted = true;

            // =====================================================
            // CEK HEADER
            // =====================================================
            $header = $db->table('sc_tmp.tterima_hd')
                ->select(
                    'idurut, docno, cabang, kdsupplier, nmsupplier, status'
                )
                ->where('idurut', $idurutHeader)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->get()
                ->getRowArray();

            if (!$header) {

                $db->transRollback();
                $transStarted = false;

                return $this->response
                    ->setStatusCode(404)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Header Tanda Terima tidak ditemukan atau bukan milik user.'
                    ]);
            }

            // =====================================================
            // CEK CABANG
            // =====================================================
            $cabang = trim(
                (string) ($header['cabang'] ?? '')
            );

            if ($cabang === '') {

                $db->transRollback();
                $transStarted = false;

                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Cabang pada header belum diisi.'
                    ]);
            }

            // =====================================================
            // CEK SUPPLIER
            // =====================================================
            $kdsupplier = trim(
                (string) ($header['kdsupplier'] ?? '')
            );

            if ($kdsupplier === '') {

                $db->transRollback();
                $transStarted = false;

                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Supplier pada header belum diisi.'
                    ]);
            }

            // =====================================================
            // DOCNO DARI DATABASE
            // =====================================================
            $docno = trim(
                (string) ($header['docno'] ?? '')
            );

            if ($docno === '') {

                $db->transRollback();
                $transStarted = false;

                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Nomor Tanda Terima tidak ditemukan.'
                    ]);
            }

            // =====================================================
            // JIKA ID UNIQUE MD5 DIKIRIM, CARI DETAIL
            // =====================================================
            if (
                $idurutDetail <= 0 &&
                $iduniquePosted !== '' &&
                preg_match('/^[a-f0-9]{32}$/i', $iduniquePosted)
            ) {

                $existingByUnique = $db->table('sc_tmp.tterima_dt')
                    ->select('idurut, idunique, inputdate')
                    ->where('idunique', strtolower($iduniquePosted))
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->get()
                    ->getRowArray();

                if ($existingByUnique) {
                    $idurutDetail = (int) $existingByUnique['idurut'];
                }
            }

            // =====================================================
            // UPDATE
            // =====================================================
            if ($idurutDetail > 0) {

                // -----------------------------------------------
                // CEK DETAIL MILIK USER
                // -----------------------------------------------
                $existing = $db->table('sc_tmp.tterima_dt')
                    ->select(
                        'idurut, docno, idunique, inputdate, inputby, status'
                    )
                    ->where('idurut', $idurutDetail)
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->get()
                    ->getRowArray();

                if (!$existing) {

                    $db->transRollback();
                    $transStarted = false;

                    return $this->response
                        ->setStatusCode(404)
                        ->setJSON([
                            'success' => false,
                            'message' => 'Detail tidak ditemukan atau bukan milik user.'
                        ]);
                }

                // Pertahankan idunique yang sudah dibuat saat INSERT.
                $idunique = trim(
                    (string) ($existing['idunique'] ?? '')
                );

                // Untuk data lama yang belum memiliki idunique,
                // buat berdasarkan data asli row tersebut.
                if ($idunique === '') {

                    $existingInputDate = trim(
                        (string) ($existing['inputdate'] ?? '')
                    );

                    if ($existingInputDate === '') {
                        $existingInputDate = date('Y-m-d H:i:s.u');
                    }

                    $idunique = md5(
                        $docno .
                        '.' .
                        $existingInputDate .
                        '.' .
                        $nama
                    );
                }

                $updateData = [
                    'idunique'          => $idunique,
                    'nobukti'           => $nobukti,
                    'noperkiraan'       => $perkiraan,
                    'namaperkiraan'     => $namaperkiraan,
                    'keterangan'        => $keterangan,
                    'dk'                => $dk,
                    'costprofitcenter'  => $costprofitcenter,
                    'nilai'             => $nilai,
                    'updateby'          => $nama,
                    'updatedate'        => date('Y-m-d H:i:s')
                ];

                $updated = $db->table('sc_tmp.tterima_dt')
                    ->where('idurut', $idurutDetail)
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update($updateData);

                if (!$updated) {

                    $db->transRollback();
                    $transStarted = false;

                    return $this->response
                        ->setStatusCode(500)
                        ->setJSON([
                            'success' => false,
                            'message' => 'Gagal mengupdate detail Tanda Terima.'
                        ]);
                }

                $detailId = $idurutDetail;
                $mode     = 'UPDATE';

            } else {

                // =================================================
                // INSERT
                // =================================================

                // Gunakan inputdate yang sama untuk pembentukan idunique.
                $inputDate = date('Y-m-d H:i:s.u');

                $idunique = md5(
                    $docno .
                    '.' .
                    $inputDate .
                    '.' .
                    $nama
                );

                $detailData = [
                    'docno'             => $docno,
                    'idunique'          => $idunique,
                    'nobukti'           => $nobukti,
                    'docref'            => '',
                    'noperkiraan'       => $perkiraan,
                    'namaperkiraan'     => $namaperkiraan,
                    'keterangan'        => $keterangan,
                    'dk'                => $dk,
                    'costprofitcenter'  => $costprofitcenter,
                    'nilai'             => $nilai,
                    'status'            => 'E',
                    'inputby'           => $nama,
                    'inputdate'         => $inputDate,
                    'docnotmp'          => $docno
                ];

                $inserted = $db->table(
                    'sc_tmp.tterima_dt'
                )->insert($detailData);

                if (!$inserted) {

                    $db->transRollback();
                    $transStarted = false;

                    return $this->response
                        ->setStatusCode(500)
                        ->setJSON([
                            'success' => false,
                            'message' => 'Gagal menambahkan detail Tanda Terima.'
                        ]);
                }

                $detailId = $db->insertID();
                $mode     = 'INSERT';
            }

            // =====================================================
            // TRANSACTION STATUS
            // =====================================================
            if ($db->transStatus() === false) {

                $db->transRollback();
                $transStarted = false;

                return $this->response
                    ->setStatusCode(500)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Gagal menyimpan detail Tanda Terima.'
                    ]);
            }

            // =====================================================
            // COMMIT
            // =====================================================
            $db->transCommit();
            $transStarted = false;

            return $this->response
                ->setJSON([
                    'success' => true,
                    'message' => $mode === 'UPDATE'
                        ? 'Detail Tanda Terima berhasil diupdate.'
                        : 'Detail Tanda Terima berhasil ditambahkan.',
                    'data' => [
                        'idurut_header'     => $idurutHeader,
                        'idurut_detail'     => $detailId,
                        'idunique'          => $idunique,
                        'docno'             => $docno,
                        'nobukti'           => $nobukti,
                        'noperkiraan'       => $perkiraan,
                        'namaperkiraan'     => $namaperkiraan,
                        'keterangan'        => $keterangan,
                        'dk'                => $dk,
                        'costprofitcenter'  => $costprofitcenter,
                        'nilai'             => $nilai,
                        'mode'              => $mode
                    ]
                ]);

        } catch (\Throwable $e) {

            if ($transStarted) {
                $db->transRollback();
            }

            log_message(
                'error',
                'saveTterimaDetail error: ' . $e->getMessage()
            );

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage()
                ]);
        }
    }
    // ============================================================
// DELETE DETAIL TANDA TERIMA
// Owner : nama session
// Status : E
// ============================================================
    public function deleteTterimaDetail()
    {
        $db      = db_connect();
        $request = $this->request;
        $session = session();

        try {

            // =====================================================
            // USER DARI SESSION
            // =====================================================
            $nama = trim(
                (string) $session->get('nama')
            );

            if ($nama === '') {
                return $this->response
                    ->setStatusCode(401)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Session nama tidak ditemukan.'
                    ]);
            }

            // =====================================================
            // DOCNO
            // =====================================================
            $docno = trim(
                (string) $request->getPost('docno')
            );

            if ($docno === '') {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Docno Tanda Terima tidak valid.'
                    ]);
            }

            // =====================================================
            // ID DETAIL
            // idurut yang dikirim frontend = ID DETAIL
            // =====================================================
            $idurutDetail = trim(
                (string) $request->getPost('idurut')
            );

            if (
                $idurutDetail === '' ||
                !ctype_digit($idurutDetail) ||
                (int) $idurutDetail <= 0
            ) {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'success' => false,
                        'message' => 'ID detail tidak valid.'
                    ]);
            }

            $idurutDetail = (int) $idurutDetail;

            // =====================================================
            // CEK HEADER
            // Berdasarkan:
            // docno + inputby + status E
            // =====================================================
            $header = $db->table('sc_tmp.tterima_hd')
                ->select('docno, inputby, status')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->get()
                ->getRowArray();

            if (!$header) {
                return $this->response
                    ->setStatusCode(404)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Header Tanda Terima tidak ditemukan atau bukan milik user.'
                    ]);
            }

            // =====================================================
            // CEK DETAIL
            // WHERE:
            // docno
            // idurut
            // inputby = nama
            // status = E
            // =====================================================
            $detail = $db->table('sc_tmp.tterima_dt')
                ->select('idurut, docno, inputby, status')
                ->where('docno', $docno)
                ->where('idurut', $idurutDetail)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->get()
                ->getRowArray();

            if (!$detail) {
                return $this->response
                    ->setStatusCode(404)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Detail Tanda Terima tidak ditemukan atau bukan milik user.'
                    ]);
            }

            // =====================================================
            // DELETE
            // =====================================================
            $deleted = $db->table('sc_tmp.tterima_dt')
                ->where('docno', $docno)
                ->where('idurut', $idurutDetail)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->delete();

            if (!$deleted) {
                return $this->response
                    ->setStatusCode(500)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Gagal menghapus detail Tanda Terima.'
                    ]);
            }

            return $this->response
                ->setJSON([
                    'success' => true,
                    'message' => 'Detail Tanda Terima berhasil dihapus.',
                    'data' => [
                        'docno'         => $docno,
                        'idurut_detail' => $idurutDetail,
                        'inputby'       => $nama
                    ]
                ]);

        } catch (\Throwable $e) {

            log_message(
                'error',
                'deleteTterimaDetail error: ' . $e->getMessage()
            );

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage()
                ]);
        }
    }

// ================================================================
// TAMBAHKAN METHOD BERIKUT KE App\Controllers\Arap\Arap
// Mekanisme mengikuti referensi PO:
// branch -> kode_suffix + infix + prefix -> getNextSuffix -> docno
// ================================================================

    public function getBranchInfoTterima()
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
        // AMBIL KONFIGURASI UMUM
        // ==========================================
        $konfigurasiUmum = $this->db
            ->table('sc_mst.konfigurasi_umum')
            ->get()
            ->getResultArray();

        // ==========================================
        // CEK KONFIGURASI
        // ==========================================
        if (empty($konfigurasiUmum)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Konfigurasi umum belum tersedia.'
            ]);
        }

        // ==========================================
        // LOGIN DATE
        // ==========================================
        $logindate = trim((string) $this->session->get('logindate'));

        // ==========================================
        // FORMAT INFIX
        // ==========================================
        $infix = '';

        if ($logindate !== '') {
            $timestamp = strtotime($logindate);

            if ($timestamp !== false) {
                $infix = date('ym', $timestamp);
            }
        }

        // ==========================================
        // KONFIGURASI TT
        // ==========================================
        $config = $konfigurasiUmum[0];

        /*
         * Prefix Tanda Terima
         *
         * Sesuaikan nama field "tterima"
         * dengan kolom yang ada di sc_mst.konfigurasi_umum.
         */
        $prefix = trim((string) ($config['tt'] ?? ''));

        $currcode = trim((string) ($config['currcode'] ?? ''));
        $idtax    = trim((string) ($config['idtax'] ?? ''));

        // ==========================================
        // VALIDASI PREFIX TT
        // ==========================================
        if ($prefix === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Prefix Tanda Terima belum diset pada konfigurasi umum.'
            ]);
        }

        // ==========================================
        // RESPONSE
        // ==========================================
        return $this->response->setJSON([
            'success' => true,

            // ======================================
            // BRANCH
            // ======================================
            'idbranch'    => trim((string) $row['idbranch']),
            'nmbranch'    => $nmbranch,
            'kode_suffix' => $kodeSuffix,

            // ======================================
            // NOMOR TANDA TERIMA
            // ======================================
            'prefix'      => $prefix,
            'infix'       => $infix,

            // ======================================
            // PERIODE
            // ======================================
            'logindate'   => $logindate,

            // ======================================
            // DEFAULT TRANSAKSI
            // ======================================
            'currcode'    => $currcode,
            'idtax'       => $idtax,

            // ======================================
            // KONFIGURASI
            // ======================================
            'konfigurasi_umum' => $konfigurasiUmum,
        ]);
    }


    public function getNextSuffixTterima()
    {
        $prefix     = trim((string) $this->request->getGet('prefix'));
        $infix      = trim((string) $this->request->getGet('infix'));
        $kodeSuffix = trim((string) $this->request->getGet('kode_suffix'));

        if ($prefix === '' || $infix === '' || $kodeSuffix === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Prefix, infix, dan kode suffix wajib diisi.'
            ]);
        }

        // Mengikuti mekanisme getNextSuffixPO.
        //$prefixPadded = str_pad($prefix, 3, ' ');
        $prefixPadded = trim($prefix);
        $like = $prefixPadded . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db
            ->table('sc_trx.tterima_hd')
            ->select('docno')
            ->like('docno', $like, 'after')
            ->orderBy('docno', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($row) {
            $parts = explode('/', rtrim((string) $row['docno']));
            $lastPart = $parts[2] ?? '';

            // PT0001 / PA0001 / PB0001 -> 0001
            $last = substr($lastPart, 2);
            $next = str_pad(
                ((int) $last) + 1,
                4,
                '0',
                STR_PAD_LEFT
            );
        } else {
            $next = '0001';
        }

        return $this->response->setJSON([
            'success' => true,
            'suffix'  => $kodeSuffix . $next
        ]);
    }

// ================================================================
// TAMBAHKAN ROUTE DALAM group /arap/transaksi
// ================================================================

    private function cleanString($value): string
    {
        return strtoupper(trim((string) ($value ?? '')));
    }

    public function saveTterima()
    {
        try {

            $request = $this->request;
            $session = session();

            // =====================================================
            // USER LOGIN
            // =====================================================
            $nama = $this->cleanString($session->get('nama'));

            if ($nama === '') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Session NIK tidak ditemukan. Silakan login kembali.'
                ]);
            }

            // =====================================================
            // DATA DASAR
            // =====================================================
            $idurut   = $this->cleanString($request->getPost('idurut'));
            $docno    = $this->cleanString($request->getPost('docno'));
            $docdate  = $this->cleanString($request->getPost('docdate'));
            $cabang   = $this->cleanString($request->getPost('cabang'));
            $coabank  = $this->cleanString($request->getPost('coabank'));
            $nmcoabank = $this->cleanString($request->getPost('nmcoabank'));

            // =====================================================
            // VALIDASI INPUT AWAL
            // =====================================================
            if ($docno === '') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nomor Tanda Terima belum terbentuk.'
                ]);
            }

            if ($docdate === '') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tanggal Tanda Terima belum diisi.'
                ]);
            }

            if ($cabang === '') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Cabang belum dipilih.'
                ]);
            }

            // =====================================================
            // DATA HEADER
            // =====================================================
            $data = [

                // HEADER
                'docno' => $docno,

                'docdate' =>
                    $this->convertDateToDb($docdate),

                'cabang' => $cabang,

                'pemohon' =>
                    $this->cleanString(
                        $request->getPost('pemohon')
                    ),

                // SUPPLIER
                'kdsupplier' =>
                    $this->cleanString(
                        $request->getPost('kdsupplier')
                    ),

                'nmsupplier' =>
                    $this->cleanString(
                        $request->getPost('nmsupplier')
                    ),

                'kotasupplier' =>
                    $this->cleanString(
                        $request->getPost('kotasupplier')
                    ),

                'alamatsupplier' =>
                    $this->cleanString(
                        $request->getPost('alamatsupplier')
                    ),

                'alamatkirim' =>
                    $this->cleanString(
                        $request->getPost('alamatkirim')
                    ),

                // DOCUMENT
                'noinvoice' =>
                    $this->cleanString(
                        $request->getPost('noinvoice')
                    ),

                'tglinvoice' =>
                    $this->convertDateToDb(
                        $request->getPost('tglinvoice')
                    ),

                'nosj' =>
                    $this->cleanString(
                        $request->getPost('nosj')
                    ),

                'tglsj' =>
                    $this->convertDateToDb(
                        $request->getPost('tglsj')
                    ),

                'noaju' =>
                    $this->cleanString(
                        $request->getPost('noaju')
                    ),

                'nobl' =>
                    $this->cleanString(
                        $request->getPost('nobl')
                    ),

                'noawb' =>
                    $this->cleanString(
                        $request->getPost('noawb')
                    ),

                'noinvoicebea' =>
                    $this->cleanString(
                        $request->getPost('noinvoicebea')
                    ),

                'tglinvoicebea' =>
                    $this->convertDateToDb(
                        $request->getPost('tglinvoicebea')
                    ),

                'nobkrev' =>
                    $this->cleanString(
                        $request->getPost('nobkrev')
                    ),

                'nofakturpajak' =>
                    $this->cleanString(
                        $request->getPost('nofakturpajak')
                    ),

                // CURRENCY / JATUH TEMPO
                'senddate' =>
                    $this->convertDateToDb(
                        $request->getPost('senddate')
                    ),

                'currcode' =>
                    $this->cleanString(
                        $request->getPost('currcode')
                    ) ?: 'IDR',

                'idtax' =>
                    $this->cleanString(
                        $request->getPost('idtax')
                    ),

                'kurs' =>
                    $this->dbNumber(
                        $request->getPost('kurs')
                    ),

                'jthtempo' =>
                    $this->dbNumber(
                        $request->getPost('jthtempo')
                    ),

                'tgljthtempo' =>
                    $this->convertDateToDb(
                        $request->getPost('tgljthtempo')
                    ),

                'coabank' => $coabank,

                'nmcoabank' => $nmcoabank,

                'isinclusive' =>
                    $this->cleanString(
                        $request->getPost('isinclusive')
                    ) === 'YES'
                        ? 'YES'
                        : 'NO',

                // VALUE
                'dpp' =>
                    $this->dbNumber(
                        $request->getPost('dpp')
                    ),

                'jumlahpajak' =>
                    $this->dbNumber(
                        $request->getPost('jumlahpajak')
                    ),

                'total' =>
                    $this->dbNumber(
                        $request->getPost('total')
                    ),

                'beaimport' =>
                    $this->dbNumber(
                        $request->getPost('beaimport')
                    ),

                'ppnimport' =>
                    $this->dbNumber(
                        $request->getPost('ppnimport')
                    ),

                'pphimport' =>
                    $this->dbNumber(
                        $request->getPost('pphimport')
                    ),

                'biayaangkut' =>
                    $this->dbNumber(
                        $request->getPost('biayaangkut')
                    ),

                'biayaasuransi' =>
                    $this->dbNumber(
                        $request->getPost('biayaasuransi')
                    ),

                'biayalain' =>
                    $this->dbNumber(
                        $request->getPost('biayalain')
                    ),

                'totalestimasi' =>
                    $this->dbNumber(
                        $request->getPost('totalestimasi')
                    ),

                // CHECKLIST
                'cekinvoice' =>
                    $request->getPost('cekinvoice') === '1',

                'ceksj' =>
                    $request->getPost('ceksj') === '1',

                'cekpenerimaan' =>
                    $request->getPost('cekpenerimaan') === '1',

                'cekfakturpajak' =>
                    $request->getPost('cekfakturpajak') === '1',

                'cekbeaimport' =>
                    $request->getPost('cekbeaimport') === '1',

                'cekdokumen' =>
                    $request->getPost('cekdokumen') === '1',

                // STATUS
                'status' =>
                    $this->cleanString(
                        $request->getPost('status')
                    ) ?: 'E',

                'keterangan' =>
                    $this->cleanString(
                        $request->getPost('keterangan')
                    ),
            ];

            // =====================================================
            // DATABASE
            // =====================================================
            $db = db_connect();

            $db->transBegin();

            // =====================================================
            // CARI TEMPORARY MILIK USER
            // =====================================================
            $existing = null;

            if ($idurut !== '') {

                $existing = $db->table('sc_tmp.tterima_hd')
                    ->where('idurut', (int) $idurut)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->get()
                    ->getRowArray();
            }

            if (!$existing) {

                $existing = $db->table('sc_tmp.tterima_hd')
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->orderBy('idurut', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
            }

            // =====================================================
            // UPDATE
            // =====================================================
            if ($existing) {

                $idurut = (int) $existing['idurut'];

                $data['docno'] =
                    $this->cleanString(
                        $existing['docno']
                    );

                $data['cabang'] =
                    $this->cleanString(
                        $existing['cabang']
                    );

                $data['kdsupplier'] =
                    $this->cleanString(
                        $existing['kdsupplier']
                    );

                $data['nmsupplier'] =
                    $this->cleanString(
                        $existing['nmsupplier']
                    );

                $data['alamatsupplier'] =
                    $this->cleanString(
                        $existing['alamatsupplier']
                    );

                $db->table('sc_tmp.tterima_hd')
                    ->where('idurut', $idurut)
                    ->where(
                        'docno',
                        $this->cleanString($existing['docno'])
                    )
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update([
                        ...$data,

                        'status' => 'E',

                        'updateby' => $nama,

                        'updatedate' =>
                            date('Y-m-d H:i:s')
                    ]);

                $message =
                    'Header Tanda Terima berhasil diperbarui.';
            }

            // =====================================================
            // INSERT
            // =====================================================
            else {

                $data['inputby'] = $nama;

                $data['inputdate'] =
                    date('Y-m-d H:i:s');

                $data['docnotmp'] =
                    $docno;

                $data['balance'] = 0;
                $data['beaimport'] = 0;
                $data['ppnimport'] = 0;
                $data['pphimport'] = 0;
                $data['biayaangkut'] = 0;
                $data['biayaasuransi'] = 0;
                $data['biayalain'] = 0;
                $data['totalestimasi'] = 0;

                $db->table('sc_tmp.tterima_hd')
                    ->insert($data);

                $idurut =
                    $db->insertID();

                $message =
                    'Header Tanda Terima berhasil disimpan.';
            }

            // =====================================================
            // TRANSACTION CHECK
            // =====================================================
            if ($db->transStatus() === false) {

                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' =>
                        'Gagal menyimpan header Tanda Terima.'
                ]);
            }

            // =====================================================
            // COMMIT
            // =====================================================
            $db->transCommit();

            // =====================================================
            // RESPONSE
            // =====================================================
            return $this->response->setJSON([
                'success' => true,

                'message' => $message,

                'data' => [
                    'idurut' => $idurut,

                    'docno' =>
                        $data['docno'],

                    'status' => 'E',

                    'inputby' => $nama
                ]
            ]);

        } catch (\Throwable $e) {

            log_message(
                'error',
                'saveTterima error: ' .
                $e->getMessage()
            );

            return $this->response->setJSON([
                'success' => false,
                'message' =>
                    'Terjadi kesalahan: ' .
                    $e->getMessage()
            ]);
        }
    }

    private function convertDateToDb($date)
    {
        if (empty($date)) {
            return null;
        }

        $date = trim($date);

        // DD-MM-YYYY
        if (preg_match(
            '/^(\d{2})-(\d{2})-(\d{4})$/',
            $date,
            $m
        )) {

            return $m[3] . '-' .
                $m[2] . '-' .
                $m[1];
        }

        // YYYY-MM-DD
        if (preg_match(
            '/^\d{4}-\d{2}-\d{2}$/',
            $date
        )) {

            return $date;
        }

        return null;
    }

    private function dbNumber($value)
    {
        if ($value === null) {
            return 0;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return 0;
        }

        // Hapus separator ribuan
        $value = str_replace(',', '', $value);

        // Hilangkan karakter selain angka, minus, dan titik desimal
        $value = preg_replace('/[^0-9.\-]/', '', $value);

        if ($value === '' || $value === '-' || $value === '.') {
            return 0;
        }

        if (!is_numeric($value)) {
            return 0;
        }

        // Kembalikan sebagai numeric string agar aman untuk PostgreSQL numeric
        return $value;
    }




    // ============================================================
// SHOWING TEMP TANDA TERIMA
// HEADER + DETAIL
// ============================================================
    public function showing_tmp_tterima()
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
        // AMBIL HEADER TEMP MILIK USER
        // =========================================================
        $header = $this->db->table('sc_tmp.tterima_hd')
            ->where('TRIM(inputby)', $nama)
            ->where('TRIM(status)', 'E')
            ->orderBy('idurut', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        // =========================================================
        // BELUM ADA TEMP
        // = INPUT BARU
        // =========================================================
        if (!$header) {

            return $this->response->setJSON([
                'status'  => true,
                'mode'    => 'INPUT',
                'message' => 'Belum ada Tanda Terima temporary.',
                'data'    => [
                    'header' => null,
                    'detail' => []
                ]
            ]);
        }

        // =========================================================
        // AMBIL DETAIL BERDASARKAN DOCNO
        // =========================================================
        $detail = $this->db->table('sc_tmp.tterima_dt')
            ->where('docno', $header['docno'])
            ->get()
            ->getResultArray();

        // =========================================================
        // RESPONSE
        // =========================================================
        return $this->response->setJSON([
            'status'  => true,
            'mode'    => 'UPDATE',
            'message' => 'Temporary Tanda Terima ditemukan.',
            'data'    => [
                'header' => $header,
                'detail' => $detail
            ]
        ]);
    }


    public function finalTterima()
    {
        try {

            $request = $this->request;
            $session = session();

            // =====================================================
            // USER LOGIN
            // =====================================================
            $nama = trim((string) $session->get('nama'));

            if ($nama === '') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Session nama tidak ditemukan. Silakan login kembali.'
                ]);
            }


            // =====================================================
            // POST
            // =====================================================
            $idurut = trim(
                (string) $request->getPost('idurut')
            );

            $docno = trim(
                (string) $request->getPost('docno')
            );


            if ($idurut === '' && $docno === '') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID atau nomor Tanda Terima tidak ditemukan.'
                ]);
            }


            // =====================================================
            // DATABASE
            // =====================================================
            $db = db_connect();

            $db->transBegin();


            // =====================================================
            // CARI HEADER TMP MILIK USER
            // =====================================================
            $builder = $db->table('sc_tmp.tterima_hd')
                ->where('inputby', $nama)
                ->where('status', 'E');


            // Prioritaskan ID apabila dikirim
            if ($idurut !== '') {

                $builder->where(
                    'idurut',
                    (int) $idurut
                );

            } else {

                $builder->where(
                    'docno',
                    $docno
                );
            }


            $header = $builder
                ->limit(1)
                ->get()
                ->getRowArray();


            if (!$header) {

                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data Tanda Terima tidak ditemukan atau bukan milik user.'
                ]);
            }


            // =====================================================
            // ID DAN DOCNO OTORITATIF DARI DATABASE
            // =====================================================
            $idurut = (int) $header['idurut'];

            $docno = trim(
                (string) $header['docno']
            );


            // =====================================================
            // UPDATE STATUS E -> F
            // TRIGGER DATABASE AKAN MENJALANKAN FINALISASI
            // =====================================================
            $db->table('sc_tmp.tterima_hd')
                ->where('idurut', $idurut)
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->update([
                    'status' => 'F',
                    'updateby' => $nama,
                    'updatedate' => date('Y-m-d H:i:s')
                ]);


            // =====================================================
            // CEK TRANSACTION
            // =====================================================
            if ($db->transStatus() === false) {

                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal melakukan finalisasi Tanda Terima.'
                ]);
            }


            // =====================================================
            // COMMIT
            // =====================================================
            $db->transCommit();


            return $this->response->setJSON([
                'success' => true,
                'message' => 'Tanda Terima berhasil difinalisasi.',
                'data' => [
                    'idurut' => $idurut,
                    'docno' => $docno,
                    'status' => 'F'
                ]
            ]);

        } catch (\Throwable $e) {

            log_message(
                'error',
                'finalTterima error: ' . $e->getMessage()
            );

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat finalisasi Tanda Terima.'
            ]);
        }
    }
    public function clearEntryTterima()
    {
        $nama   = trim($this->session->get('nama'));
        $urlBack = base_url('arap/transaksi/tterima');

        if ($nama === '') {
            return redirect()->to($urlBack);
        }

        $db = \Config\Database::connect();

        try {

            $db->transBegin();

            /*
             * --------------------------------------------------------------------------
             * 1. Cari dokumen temporary milik user
             * --------------------------------------------------------------------------
             */
            $tmpRows = $db->table('sc_tmp.tterima_hd')
                ->select('idurut, docno, docnotmp')
                ->where('inputby', $nama)
                ->get()
                ->getResultArray();


            /*
             * --------------------------------------------------------------------------
             * 2. Kembalikan transaksi yang sedang diedit
             * --------------------------------------------------------------------------
             */
            foreach ($tmpRows as $tmp) {

                $docnoTmp = trim($tmp['docno'] ?? '');
                $docnoTrx = trim($tmp['docnotmp'] ?? '');

                // Jika docnotmp kosong, gunakan docno temporary
                if ($docnoTrx === '') {
                    $docnoTrx = $docnoTmp;
                }


                /*
                 * ----------------------------------------------------------------------
                 * Kembalikan header permanent menjadi F
                 * ----------------------------------------------------------------------
                 */
                if ($docnoTrx !== '') {

                    $db->table('sc_trx.tterima_hd')
                        ->where('idurut', $tmp['idurut'])
                        ->where('docno', $docnoTrx)
                        ->where('status', 'E')
                        ->update([
                            'status'     => 'F',
                            'updateby'   => $nama,
                            'updatedate' => date('Y-m-d H:i:s')
                        ]);
                }


                /*
                 * ----------------------------------------------------------------------
                 * Kembalikan detail permanent menjadi F
                 * ----------------------------------------------------------------------
                 */
                if ($docnoTrx !== '') {

                    $db->table('sc_trx.tterima_dt')
                        ->where('idurut', $tmp['idurut'])
                        ->where('docno', $docnoTrx)
                        ->where('status', 'E')
                        ->update([
                            'status'     => 'F',
                            'updateby'   => $nama,
                            'updatedate' => date('Y-m-d H:i:s')
                        ]);
                }


                /*
                 * ----------------------------------------------------------------------
                 * HAPUS DETAIL TEMPORARY
                 *
                 * Gunakan docno yang sama dengan header temporary.
                 * Ini memastikan detail hasil "Tarik Penerimaan" ikut terhapus.
                 * ----------------------------------------------------------------------
                 */
                if ($docnoTmp !== '') {

                    $db->table('sc_tmp.tterima_dt')
                        ->where('docno', $docnoTmp)
                        ->delete();
                }
            }


            /*
             * --------------------------------------------------------------------------
             * 3. Hapus detail temporary milik user sebagai fallback
             * --------------------------------------------------------------------------
             *
             * Jika ada detail temporary yang tidak ditemukan melalui header,
             * tetap bersihkan berdasarkan inputby.
             */
            $db->table('sc_tmp.tterima_dt')
                ->where('inputby', $nama)
                ->delete();


            /*
             * --------------------------------------------------------------------------
             * 4. Hapus header temporary
             * --------------------------------------------------------------------------
             */
            $db->table('sc_tmp.tterima_hd')
                ->where('inputby', $nama)
                ->delete();


            /*
             * --------------------------------------------------------------------------
             * 5. Cek transaksi
             * --------------------------------------------------------------------------
             */
            if ($db->transStatus() === false) {

                $db->transRollback();

                log_message(
                    'error',
                    'clearEntryTterima gagal rollback. User: ' . $nama
                );

                return redirect()
                    ->to($urlBack)
                    ->with(
                        'error',
                        'Gagal melakukan clear Tanda Terima.'
                    );
            }


            /*
             * --------------------------------------------------------------------------
             * 6. Commit
             * --------------------------------------------------------------------------
             */
            $db->transCommit();

            return redirect()
                ->to($urlBack)
                ->with(
                    'success',
                    'Entry Tanda Terima dibatalkan dan data temporary berhasil dihapus.'
                );

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'clearEntryTterima ERROR: ' . $e->getMessage()
            );

            return redirect()
                ->to($urlBack)
                ->with(
                    'error',
                    'Gagal clear Tanda Terima: ' . $e->getMessage()
                );
        }
    }

    public function updateTterima()
    {
        $nama = trim(
            (string) $this->session->get('nama')
        );

        // ============================================================
        // DOCNO
        // ============================================================
        $id = trim(
            (string) $this->request->getGet('id')
        );

        if ($id === '') {
            return redirect()->to(
                base_url('arap/transaksi/tterima')
            );
        }

        $docno = hex2bin($id);

        if ($docno === false || trim($docno) === '') {
            return redirect()->to(
                base_url('arap/transaksi/tterima')
            );
        }

        $docno = trim($docno);


        // ============================================================
        // GET HEADER TANDA TERIMA
        // ============================================================
        $param = " AND COALESCE(docno, '') = '" .
            addslashes($docno) .
            "'";

        $dtl = $this->m_arap
            ->q_tterima_master($param)
            ->getRowArray();


        // ============================================================
        // DATA TIDAK DITEMUKAN
        // ============================================================
        if (!$dtl) {
            return redirect()->to(
                base_url('arap/transaksi/tterima')
            );
        }


        // ============================================================
        // STATUS
        // ============================================================
        $status = strtoupper(
            trim((string) ($dtl['status'] ?? ''))
        );


        // ============================================================
        // LOGIN DATE
        // ============================================================
        $logindate = trim(
            (string) $this->session->get('logindate')
        );

        if ($logindate === '') {

            session()->setFlashdata(
                'periode_error',
                'Tanggal login tidak ditemukan.'
            );

            return redirect()->to(
                base_url('arap/transaksi/tterima')
            );
        }


        // ============================================================
        // PERIODE
        // ============================================================
        $periode = date(
            'ym',
            strtotime($logindate)
        );


        // ============================================================
        // CEK CLOSE PERIOD
        // ============================================================
        $closePeriod = $this->db
            ->table('sc_trx.closeperiod')
            ->select('idurut, periode, flagproses, keterangan')
            ->where('TRIM(periode)', $periode)
            ->where('UPPER(TRIM(flagproses))', 'TUTUP')
            ->limit(1)
            ->get()
            ->getRowArray();


        // ============================================================
        // JIKA PERIODE SUDAH TUTUP
        // ============================================================
        if ($closePeriod) {

            $keterangan = trim(
                (string) ($closePeriod['keterangan'] ?? '')
            );

            $message =
                'Periode ' . $periode .
                ' sudah TUTUP. Tidak dapat melakukan edit Tanda Terima.';

            if ($keterangan !== '') {
                $message .= ' ' . $keterangan;
            }

            session()->setFlashdata(
                'periode_error',
                $message
            );

            return redirect()->to(
                base_url('arap/transaksi/tterima')
            );
        }


        // ============================================================
        // STATUS F / P
        // ============================================================
        // F = Final
        // P = Posted
        //
        // Diubah kembali menjadi E agar dapat diedit.
        // ============================================================
        if (
            $status !== 'F' &&
            $status !== 'P'
        ) {

            return redirect()->to(
                base_url('arap/transaksi/tterima')
            );
        }


        // ============================================================
        // UPDATE STATUS F/P -> E
        // ============================================================
        $updated = $this->db
            ->table('sc_trx.tterima_hd')
            ->where('TRIM(docno)', $docno)
            ->whereIn('status', ['F', 'P'])
            ->update([
                'status'     => 'E',
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ]);


        // ============================================================
        // GAGAL UPDATE
        // ============================================================
        if ($updated === false) {

            session()->setFlashdata(
                'periode_error',
                'Tanda Terima gagal dibuka kembali untuk diedit.'
            );

            return redirect()->to(
                base_url('arap/transaksi/tterima')
            );
        }


        // ============================================================
        // REDIRECT KE ADD TTERIMA
        // ============================================================
        return redirect()->to(
            base_url('arap/transaksi/addTterima') .
            '?docno=' .
            urlencode($docno)
        );
    }

    /* TANDA TERIMA LOAD LPB */

    public function tarikPenerimaanTterima()
    {
        $docno      = trim($this->request->getPost('docno'));
        $kdsupplier = trim($this->request->getPost('kdsupplier'));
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
//        $sql = "
//            SELECT
//                TRIM(jd.ref_docno) AS nobukti,
//                TRIM(jd.idcoa) AS noperkiraan,
//                TRIM(td.kdsupplier) AS kdsupplier,
//                TRIM(td.nsupplier) AS nmsupplier,
//                STRING_AGG(
//                    DISTINCT NULLIF(TRIM(td.namabarang), ''),
//                    ' / '
//                    ORDER BY NULLIF(TRIM(td.namabarang), '')
//                ) AS keterangan,
//                SUM(COALESCE(jd.kredit, 0)) AS nilai
//            FROM sc_trx.jurnal_dt jd
//            INNER JOIN sc_trx.transaction_dt td
//                ON TRIM(td.uniqueid) = TRIM(jd.source_uniqueid)
//            WHERE trim(td.journal_type)='GRNREC' and TRIM(td.kdsupplier) = ?
//              AND COALESCE(jd.kredit, 0) > 0
//            GROUP BY
//                TRIM(jd.ref_docno),
//                TRIM(jd.idcoa),
//                TRIM(td.kdsupplier),
//                TRIM(td.nsupplier)
//            ORDER BY
//                TRIM(jd.ref_docno),
//                TRIM(jd.idcoa)
//        ";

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
         * Tidak ada data penerimaan
         */
        if (empty($rows)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Data penerimaan untuk supplier tersebut tidak ada.',
                'data'    => []
            ]);
        }

        $this->db->transBegin();

        try {

            $inserted = 0;
            $skipped  = 0;

            foreach ($rows as $row) {

                $nobukti     = trim($row['nobukti']);
                $noperkiraan = trim($row['noperkiraan']);
                $nilai       = (float) $row['nilai'];
                $keterangan  = trim($row['keterangan'] ?? '');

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
                    ->table('sc_tmp.tterima_dt')
                    ->where('docno', $docno)
                    ->where('nobukti', $nobukti)
                    ->where('noperkiraan', $noperkiraan)
                    ->countAllResults();

                if ($cek > 0) {
                    $skipped++;
                    continue;
                }

                $this->db
                    ->table('sc_tmp.tterima_dt')
                    ->insert([
                        'docno'            => $docno,
                        'idunique'         => $idunique,
                        'nobukti'          => $nobukti,
                        'docref'           => $nobukti,
                        'noperkiraan'      => $noperkiraan,
                        'namaperkiraan'    => '',
                        'keterangan'       => $keterangan,
                        'dk'               => 'D',
                        'costprofitcenter' => '',
                        'nilai'            => $nilai,
                        'status'           => 'E',
                        'inputby'          => $nama,
                        'inputdate'        => date('Y-m-d H:i:s'),
                        'jurnalref'        => 'YES',
                        'nilai_ref'            => $nilai,
                    ]);

                $inserted++;
            }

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

            return $this->response->setJSON([
                'status'   => true,
                'message'  => 'Penerimaan berhasil ditarik ke detail Tanda Terima.',
                'inserted' => $inserted,
                'skipped'  => $skipped,
                'data'     => $rows
            ]);

        } catch (\Throwable $e) {

            $this->db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }


// ============================================================
// DETAIL TANDA TERIMA SUPPLIER
// MODE : VIEW ONLY
// SOURCE : sc_trx.tterima_hd + sc_trx.tterima_dt
// ============================================================
    public function detailTterima()
    {
        $docno = trim(
            (string) $this->request->getGet('docno')
        );

        if ($docno === '') {

            return redirect()->to(
                base_url('arap/transaksi/tterima')
            );
        }

        $db = db_connect();

        try {

            // =====================================================
            // HEADER
            // =====================================================

            $header = $db
                ->table('sc_trx.tterima_hd')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();


            if (!$header) {

                return redirect()
                    ->to(
                        base_url('arap/transaksi/tterima')
                    )
                    ->with(
                        'message',
                        '<div class="alert alert-danger">
                        Data Tanda Terima tidak ditemukan.
                    </div>'
                    );
            }


            // =====================================================
            // DETAIL
            // =====================================================

            $detail = $db
                ->table('sc_trx.tterima_dt')
                ->select('
                idurut,
                docno,
                idunique,
                nobukti,
                docref,
                noperkiraan,
                namaperkiraan,
                keterangan,
                TRIM(dk) AS dk,
                costprofitcenter,
                nilai,
                status,
                inputby,
                inputdate,
                updateby,
                updatedate,
                docnotmp
            ')
                ->where('docno', $docno)
                ->orderBy('idurut', 'ASC')
                ->get()
                ->getResultArray();


            // =====================================================
            // DATA UNTUK VIEW
            // =====================================================

            $data = [

                'title' =>
                    'Detail Tanda Terima Supplier',

                'kodemenu' =>
                    $this->request->getGet('kodemenu')
                    ?? '',

                'y' =>
                    [],

                'message' =>
                    session()->getFlashdata('message'),

                'dtldata' =>
                    $header,

                'detaildata' =>
                    $detail,

                'docno' =>
                    $docno,

                'typeform' =>
                    'DETAIL'

            ];


            return $this->template->render(
                '/arap/tterima/v_detail_tterima',
                $data
            );


        } catch (\Throwable $e) {

            log_message(
                'error',
                'detailTterima error: ' .
                $e->getMessage()
            );


            return redirect()
                ->to(
                    base_url('arap/transaksi/tterima')
                )
                ->with(
                    'message',
                    '<div class="alert alert-danger">
                    Terjadi kesalahan saat mengambil
                    data Tanda Terima.
                </div>'
                );
        }
    }

    public function deleteTterima()
    {
        $docno = trim((string) $this->request->getPost('docno'));
        $nama  = trim((string) $this->session->get('nama'));

        if ($docno === '') {
            return $this->response->setJSON([
                'status'  => false,
                'success' => false,
                'message' => 'Nomor dokumen Tanda Terima tidak ditemukan.'
            ]);
        }

        $db = \Config\Database::connect();

        try {

            $db->transBegin();


            // =====================================================
            // 1. LOCK HEADER
            // =====================================================
            $header = $db->query("
            SELECT
                idurut,
                TRIM(docno) AS docno,
                TRIM(status) AS status,
                TRIM(docdate) AS docdate
            FROM sc_trx.tterima_hd
            WHERE TRIM(docno) = ?
            LIMIT 1
            FOR UPDATE
        ", [$docno])->getRowArray();


            if (!$header) {

                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'success' => false,
                    'message' => 'Data Tanda Terima tidak ditemukan.'
                ]);
            }


            $idurut  = (int) $header['idurut'];
            $docnoDb = trim((string) $header['docno']);
            $status  = strtoupper(trim((string) $header['status']));
            $docdate = trim((string) $header['docdate']);


            // =====================================================
            // 2. CEK CLOSING TRANSAKSI
            // =====================================================
            if ($status === 'C') {

                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'success' => false,
                    'message' => 'Tanda Terima ' . $docnoDb .
                        ' sudah closing dan tidak dapat dihapus.'
                ]);
            }


            // =====================================================
            // 3. CEK TUTUP PERIODE
            // =====================================================
            if ($docdate === '') {

                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'success' => false,
                    'message' => 'Tanggal Tanda Terima tidak ditemukan.'
                ]);
            }


            try {

                $dateObj = new \DateTime($docdate);
                $periode = $dateObj->format('ym');

            } catch (\Throwable $e) {

                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'success' => false,
                    'message' => 'Format tanggal Tanda Terima tidak valid.'
                ]);
            }


            // =====================================================
// CEK PERIODE SUDAH DITUTUP
// =====================================================

            $closePeriod = $db->query("
    SELECT
        idurut,
        periode,
        flagproses,
        keterangan
    FROM sc_trx.closeperiod
    WHERE TRIM(periode) = ?
      AND UPPER(TRIM(flagproses)) = 'TUTUP'
    LIMIT 1
", [$periode])->getRowArray();


            if ($closePeriod) {

                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'success' => false,
                    'message' => 'Tanda Terima ' . $docnoDb .
                        ' tidak dapat dihapus karena periode ' .
                        $periode . ' sudah ditutup.'
                ]);
            }

            $this->db->query("DELETE FROM sc_trx.jurnal_hd_penggunaan
                                    WHERE docno = v_docno
                                      AND EXISTS (
                                          SELECT 1
                                          FROM sc_tmp.tterima_dt
                                          WHERE jurnalref = 'YES'
                                            AND docno = $docno)");
            // =====================================================
            // 5. HAPUS DETAIL
            // =====================================================
            $db->table('sc_trx.tterima_dt')
                ->where('idurut', $idurut)
                ->where('docno', $docnoDb)
                ->delete();


            // =====================================================
            // 6. HAPUS HEADER
            // =====================================================
            $db->table('sc_trx.tterima_hd')
                ->where('idurut', $idurut)
                ->where('docno', $docnoDb)
                ->where('status !=', 'C')
                ->delete();


            // =====================================================
            // 7. CEK TRANSACTION
            // =====================================================
            if ($db->transStatus() === false) {

                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'success' => false,
                    'message' => 'Gagal menghapus Tanda Terima.'
                ]);
            }


            // =====================================================
            // 8. COMMIT
            // =====================================================
            $db->transCommit();


            return $this->response->setJSON([
                'status'  => true,
                'success' => true,
                'message' => 'Tanda Terima ' . $docnoDb .
                    ' berhasil dihapus.',
                'data'    => [
                    'idurut'  => $idurut,
                    'docno'   => $docnoDb,
                    'periode' => $periode,
                    'inputby' => $nama
                ]
            ]);


        } catch (\Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'deleteTterima error: ' . $e->getMessage()
            );

            return $this->response->setJSON([
                'status'  => false,
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus Tanda Terima.'
            ]);
        }
    }

    /* =====================================================================
       DAFTAR HUTANG (AP OUTSTANDING) - MENU I.L.A.3
       Sumber data: sc_trx.v_ap_outstanding (READ ONLY).
       Sinkronisasi sc_trx.ap_hd dari GRNREC dijalankan otomatis saat halaman
       dibuka (CALL sc_trx.sp_ap_sync_lpb(), idempotent).
       ===================================================================== */
    public function daftar_hutang()
    {
        $data['title'] = "Daftar Hutang";
        $dtlbranch = $this->m_global->q_branch()->getRowArray();
        $branch = isset($dtlbranch['branch']) ? $dtlbranch['branch'] : '';

        /* CODE UNTUK VERSI */
        $nama = trim($this->session->get('nama'));
        $kodemenu = 'I.L.A.3'; $versirelease = 'I.L.A.3/01'; $releasedate = date('2025-04-12 00:00:00');
        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu; $data['version'] = $versidb;
        /* END CODE UNTUK VERSI */

        $paramerror = " and userid='$nama' and modul='I.L.A.3'";
        $dtlerror = $this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err = $this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if (isset($dtlerror['description'])) { $errordesc = trim($dtlerror['description']); } else { $errordesc = ''; }
        if (isset($dtlerror['nomorakhir1'])) { $nomorakhir1 = trim($dtlerror['nomorakhir1']); } else { $nomorakhir1 = ''; }
        if (isset($dtlerror['errorcode'])) { $errorcode = trim($dtlerror['errorcode']); } else { $errorcode = ''; }

        if ($count_err > 0 and $errordesc <> '') {
            if ($dtlerror['errorcode'] == 0) {
                $data['message'] = "<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message'] = "<div class='alert alert-info'>$errordesc</div>";
            }
        } else {
            if ($errorcode == '0') {
                $data['message'] = "<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message'] = "";
            }
        }

        $data['showUnfinish'] = '';

        /* Tarik data LPB/GRNREC ke sc_trx.ap_hd setiap halaman dibuka.
           Prosedur idempotent (ON CONFLICT source_doctype+source_docno),
           jadi data hutang tidak pernah dobel. */
        $data['sync_state'] = $this->_sync_ap_lpb_on_open();

        $kmenu = 'I.L.A.3';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);

        return $this->template->render('arap/v_list_daftar_hutang', $data);
    }

    /**
     * Filter Daftar Hutang dari form filter.
     */
    private function _daftar_hutang_filter()
    {
        $tglrange = trim((string) $this->request->getPost('tglrange'));
        $tglAwal  = '';
        $tglAkhir = '';

        if ($tglrange !== '') {
            $parts = array_map('trim', explode(' - ', $tglrange));
            if (count($parts) === 2) {
                $d1 = \DateTime::createFromFormat('d-m-Y', $parts[0]);
                $d2 = \DateTime::createFromFormat('d-m-Y', $parts[1]);
                if ($d1 && $d2) {
                    $tglAwal  = $d1->format('Y-m-d');
                    $tglAkhir = $d2->format('Y-m-d');
                }
            }
        }

        if ($tglAwal !== '' && $tglAkhir !== '' && $tglAwal > $tglAkhir) {
            $tmp      = $tglAwal;
            $tglAwal  = $tglAkhir;
            $tglAkhir = $tmp;
        }

        $status = strtoupper(trim((string) $this->request->getPost('status')));
        if (!in_array($status, array('OPEN', 'PARTIAL', 'OVERDUE', 'PAID', 'VOID', 'ALL'), true)) {
            $status = 'ALL';
        }

        /* Hutang PAID disembunyikan secara default; tampil bila dicentang
           "Tampilkan yang sudah lunas" atau difilter Status = PAID. */
        $showPaid = strtolower(trim((string) $this->request->getPost('show_paid')));
        $hidePaid = !in_array($showPaid, array('1', 'true', 'on', 'yes'), true);

        return array(
            'tgl_awal'    => $tglAwal,
            'tgl_akhir'   => $tglAkhir,
            'supplier'    => trim((string) $this->request->getPost('supplier')),
            'status'      => $status,
            'hide_paid'   => $hidePaid,
            'col_filters' => $this->_daftar_hutang_col_filters(),
        );
    }

    /**
     * Filter kolom ala Excel (JSON: {"kolom":["nilai", ...]}).
     * Kolom divalidasi terhadap whitelist milik model.
     */
    private function _daftar_hutang_col_filters()
    {
        $raw = $this->request->getPost('colfilters');

        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        if (!is_array($raw)) {
            return array();
        }

        $allowed = array_keys($this->m_arap->ap_outstanding_col_filter_columns());
        $result  = array();

        foreach ($raw as $col => $values) {
            if (!in_array($col, $allowed, true) || !is_array($values)) {
                continue;
            }

            $clean = array();
            foreach ($values as $value) {
                if (is_scalar($value)) {
                    $clean[] = (string) $value;
                }
            }

            $clean = array_values(array_unique($clean));
            if (!empty($clean)) {
                $result[$col] = $clean;
            }
        }

        return $result;
    }

    /**
     * Nilai DISTINCT satu kolom untuk dropdown filter header (maks 500).
     */
    public function filter_options_daftar_hutang()
    {
        $column = trim((string) $this->request->getPost('column'));
        $filter = $this->_daftar_hutang_filter();

        /* Opsi dropdown filter harus tetap memuat PAID walaupun daftar
           menyembunyikan hutang yang sudah lunas secara default. */
        unset($filter['hide_paid']);

        if (isset($filter['col_filters'][$column])) {
            unset($filter['col_filters'][$column]);
        }

        try {
            $result = $this->m_arap->q_ap_outstanding_distinct($filter, $column);
        } catch (\Throwable $e) {
            log_message('error', 'filter_options_daftar_hutang: {message}', array('message' => $e->getMessage()));

            return $this->response->setJSON(array(
                'status'  => 'error',
                'message' => 'Gagal memuat pilihan filter.',
            ));
        }

        return $this->response->setJSON(array(
            'status'    => 'ok',
            'column'    => $column,
            'options'   => $result['options'],
            'truncated' => $result['truncated'],
        ));
    }

    /**
     * Panggil sc_trx.sp_ap_sync_lpb() SETIAP kali halaman Daftar Hutang dibuka.
     *
     * - Tanpa throttle: pemanggilan tidak dibatasi per session.
     * - Idempotent: prosedur memakai ON CONFLICT (source_doctype, source_docno)
     *   + advisory lock  => tidak ada baris ap_hd ganda walau dipanggil berulang.
     *
     * @return string ok|error
     */
    private function _sync_ap_lpb_on_open()
    {
        try {
            $this->m_arap->call_ap_sync_lpb();

            return 'ok';
        } catch (\Throwable $e) {
            log_message('error', 'sp_ap_sync_lpb: {message}', array('message' => $e->getMessage()));

            return 'error';
        }
    }

    /**
     * Data server-side untuk tabel Daftar Hutang.
     */
    public function list_daftar_hutang()
    {
        $draw   = (int) ($this->request->getPost('draw') ?? 0);
        $start  = max(0, (int) ($this->request->getPost('start') ?? 0));
        $length = (int) ($this->request->getPost('length') ?? 10);

        $searchPost = $this->request->getPost('search');
        $search = is_array($searchPost) ? trim((string) ($searchPost['value'] ?? '')) : '';

        $orderPost   = $this->request->getPost('order');
        $orderColumn = is_array($orderPost) ? (int) ($orderPost[0]['column'] ?? 3) : 3;
        $orderDir    = is_array($orderPost) ? (string) ($orderPost[0]['dir'] ?? 'asc') : 'asc';

        $columnMap = array(
            2  => 'source_docno',
            3  => 'docdate',
            4  => 'duedate',
            5  => 'kdsupplier',
            6  => 'nsupplier',
            7  => 'currcode',
            8  => 'nilai_hutang',
            9  => 'total_bayar',
            10 => 'outstanding',
            11 => 'aging_days',
            12 => 'payment_status',
        );
        $orderBy = $columnMap[$orderColumn] ?? 'docdate';

        try {
            $filter = $this->_daftar_hutang_filter();
            $list = $this->m_arap->q_ap_outstanding(
                $filter,
                $search,
                $orderBy,
                $orderDir,
                $length === -1 ? null : $length,
                $start
            );

            $data = array();
            $no = $start;
            foreach ($list->getResult() as $lm) {
                $no++;
                $row = array();

                $docdate = !empty($lm->docdate) ? date('d-m-Y', strtotime($lm->docdate)) : '';
                $duedate = !empty($lm->duedate) ? date('d-m-Y', strtotime($lm->duedate)) : '';

                $statusLabel = strtoupper(trim((string) $lm->payment_status));
                $statusClass = 'secondary';
                if ($statusLabel === 'OPEN') { $statusClass = 'info'; }
                elseif ($statusLabel === 'PARTIAL') { $statusClass = 'warning'; }
                elseif ($statusLabel === 'OVERDUE') { $statusClass = 'danger'; }
                elseif ($statusLabel === 'PAID') { $statusClass = 'success'; }
                elseif ($statusLabel === 'VOID') { $statusClass = 'dark'; }

                $row[] = $no;
                $row[] = '<button type="button" class="btn btn-sm btn-outline-primary btn-detail-hutang"'
                    . ' data-docno="' . htmlspecialchars(trim((string) $lm->source_docno), ENT_QUOTES, 'UTF-8') . '"'
                    . ' title="Detail jurnal GRNREC"><i class="fa fa-list-alt"></i></button>';
                $row[] = htmlspecialchars(trim((string) $lm->source_docno), ENT_QUOTES, 'UTF-8');
                $row[] = $docdate;
                $row[] = $duedate;
                $row[] = htmlspecialchars(trim((string) $lm->kdsupplier), ENT_QUOTES, 'UTF-8');
                $row[] = htmlspecialchars(trim((string) $lm->nsupplier), ENT_QUOTES, 'UTF-8');
                $row[] = htmlspecialchars(trim((string) $lm->currcode), ENT_QUOTES, 'UTF-8');
                $row[] = '<div class="ratakanan">' . number_format((float) $lm->nilai_hutang, 2, '.', ',') . '</div>';
                $row[] = '<div class="ratakanan">' . number_format((float) $lm->total_bayar, 2, '.', ',') . '</div>';
                $row[] = '<div class="ratakanan text-bold">' . number_format((float) $lm->outstanding, 2, '.', ',') . '</div>';
                $row[] = '<div class="ratakanan">' . number_format((float) $lm->aging_days, 0, '.', ',') . '</div>';
                $row[] = '<span class="badge bg-' . $statusClass . '">' . $statusLabel . '</span>';

                /* Bukti pelunasan: nomor BKK terakhir + tanggal + kas/bank */
                $buktiLast = trim((string) ($lm->bukti_bayar_last ?? ''));
                $jmlBukti  = (int) ($lm->jml_bukti_bayar ?? 0);
                $nmKas     = trim((string) ($lm->nm_prkkas_bayar ?? ''));
                $tglBayar  = !empty($lm->tgl_bayar_last) ? date('d-m-Y', strtotime((string) $lm->tgl_bayar_last)) : '';

                if ($buktiLast !== '') {
                    $cell = '<span class="fw-semibold">' . htmlspecialchars($buktiLast, ENT_QUOTES, 'UTF-8') . '</span>';
                    if ($tglBayar !== '') {
                        $cell .= ' <span class="text-muted">(' . $tglBayar . ')</span>';
                    }
                    if ($nmKas !== '') {
                        $cell .= '<br><small class="text-muted">' . htmlspecialchars($nmKas, ENT_QUOTES, 'UTF-8') . '</small>';
                    }
                    if ($jmlBukti > 1) {
                        $cell .= ' <span class="badge bg-secondary" title="'
                            . htmlspecialchars(trim((string) ($lm->daftar_bukti_bayar ?? '')), ENT_QUOTES, 'UTF-8')
                            . '">' . $jmlBukti . ' bukti</span>';
                    }
                } else {
                    $cell = '<span class="text-muted">-</span>';
                }

                $row[] = $cell;

                $data[] = $row;
            }

            $output = array(
                'draw'            => $draw,
                'recordsTotal'    => $this->m_arap->q_ap_outstanding_count($filter, ''),
                'recordsFiltered' => $this->m_arap->q_ap_outstanding_count($filter, $search),
                'data'            => $data,
                'summary_total'   => $this->m_arap->q_ap_outstanding_summary_total($filter, $search),
            );
        } catch (\Throwable $e) {
            $output = array(
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => array(),
                'summary_total'   => array(),
                'error'           => 'Gagal memuat Daftar Hutang: ' . $e->getMessage(),
            );

            log_message('error', 'list_daftar_hutang: {message}', array('message' => $e->getMessage()));
        }

        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Detail satu dokumen Daftar Hutang: ringkasan hutang, riwayat pelunasan
     * Bukti Kas/Bank Keluar (sc_trx.jurnal_hd_penggunaan + pengeluarankb),
     * rincian COA pembayaran, jurnal pembayaran (jurnal_hd/jurnal_dt), dan
     * jurnal GRNREC (sc_trx.transaction_dt). Read-only.
     */
    public function detail_daftar_hutang()
    {
        $docno = trim((string) $this->request->getPost('docno'));

        if ($docno === '') {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Dokumen tidak dipilih.',
            ));
        }

        try {
            $header       = $this->m_arap->q_ap_outstanding_by_doc($docno);
            $payments     = $this->m_arap->q_ap_payment_list($docno);
            $paymentLines = $this->m_arap->q_ap_payment_lines($docno);
        } catch (\Throwable $e) {
            log_message('error', 'detail_daftar_hutang: {message}', array('message' => $e->getMessage()));

            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Gagal memuat detail: ' . $e->getMessage(),
            ));
        }

        if (empty($header) && empty($payments) && empty($paymentLines)) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Dokumen ' . $docno . ' tidak ditemukan pada data hutang.',
            ));
        }

        $fmtDate = static function ($value) {
            return !empty($value) ? date('d-m-Y', strtotime((string) $value)) : '';
        };

        $h = is_array($header) ? $header : array();

        $outHeader = array(
            'source_doctype'     => (string) ($h['source_doctype'] ?? ''),
            'source_docno'       => (string) ($h['source_docno'] ?? $docno),
            'kdsupplier'         => (string) ($h['kdsupplier'] ?? ''),
            'nsupplier'          => (string) ($h['nsupplier'] ?? ''),
            'docdate'            => $fmtDate($h['docdate'] ?? ''),
            'duedate'            => $fmtDate($h['duedate'] ?? ''),
            'currcode'           => (string) ($h['currcode'] ?? ''),
            'kurs'               => (float) ($h['kurs'] ?? 0),
            'nilai_hutang'       => (float) ($h['nilai_hutang'] ?? 0),
            'total_bayar'        => (float) ($h['total_bayar'] ?? 0),
            'outstanding'        => (float) ($h['outstanding'] ?? 0),
            'aging_days'         => (int) ($h['aging_days'] ?? 0),
            'payment_status'     => strtoupper(trim((string) ($h['payment_status'] ?? ''))),
            'jml_bukti_bayar'    => (int) ($h['jml_bukti_bayar'] ?? 0),
            'daftar_bukti_bayar' => (string) ($h['daftar_bukti_bayar'] ?? ''),
            'bukti_bayar_last'   => (string) ($h['bukti_bayar_last'] ?? ''),
            'tgl_bayar_last'     => $fmtDate($h['tgl_bayar_last'] ?? ''),
            'prkkas_bayar'       => (string) ($h['prkkas_bayar'] ?? ''),
            'nm_prkkas_bayar'    => (string) ($h['nm_prkkas_bayar'] ?? ''),
        );

        /* Riwayat Bukti Kas/Bank Keluar yang melunasi hutang ini */
        $payMeta     = array();
        $outPayments = array();
        foreach ($payments as $p) {
            $bukti = trim((string) ($p['bukti'] ?? ''));
            $tgl   = $fmtDate($p['tgl_bayar'] ?? '');
            $stat  = strtoupper(trim((string) ($p['status'] ?? '')));

            $payMeta[$bukti] = array('tgl_bayar' => $tgl, 'status' => $stat);

            $outPayments[] = array(
                'bukti'       => $bukti,
                'tgl_bayar'   => $tgl,
                'prkkas'      => (string) ($p['prkkas'] ?? ''),
                'nm_prkkas'   => (string) ($p['nm_prkkas'] ?? ''),
                'keterangan'  => (string) ($p['keterangan'] ?? ''),
                'status'      => $stat,
                'nilai_bayar' => (float) ($p['nilai_bayar'] ?? 0),
                'jml_baris'   => (int) ($p['jml_baris'] ?? 0),
            );
        }

        /* Satu grid: baris debet / kredit dari penggunaan BKK (pembayaran) */
        $outPaymentLines = array();
        foreach ($paymentLines as $pl) {
            $bukti = trim((string) ($pl['bukti'] ?? ''));
            $dk    = strtoupper(trim((string) ($pl['dk'] ?? '')));

            $outPaymentLines[] = array(
                'bukti'      => $bukti,
                'tgl_bayar'  => $payMeta[$bukti]['tgl_bayar'] ?? '',
                'status'     => $payMeta[$bukti]['status'] ?? '',
                'idcoa'      => (string) ($pl['idcoa'] ?? ''),
                'nmcoa'      => (string) ($pl['nmcoa'] ?? ''),
                'dk'         => $dk,
                'dk_label'   => $dk === 'K' ? 'Kredit' : 'Debet',
                'nilai'      => (float) ($pl['nilai'] ?? 0),
                'keterangan' => (string) ($pl['keterangan'] ?? ''),
            );
        }

        return $this->response->setJSON(array(
            'success'       => true,
            'docno'         => $docno,
            'header'        => $outHeader,
            'payments'      => $outPayments,
            'payment_lines' => $outPaymentLines,
        ));
    }

    /* =====================================================================
       IMPORT SALDO AWAL HUTANG (OPENING AP) - MENU I.L.A.3
       Alur: unggah file -> staging -> kroscek -> simpan final ke daftar hutang
       ===================================================================== */

    /**
     * Halaman import saldo awal hutang: form unggah file, hasil kroscek
     * staging (dokumen bisa diklik untuk melihat rincian jurnal saldo awal),
     * tombol bersihkan staging dan tombol simpan final.
     */
    public function import_hutang()
    {
        $data['title'] = 'Import Saldo Awal Hutang';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu = 'I.L.A.3';
        $versirelease = 'I.L.A.3/01';
        $releasedate = date('2025-04-12 00:00:00');

        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows'];
        $data['y'] = $x['res'];
        $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version'] = $versidb;
        $data['nama'] = $nama;

        $data['dtl_akses'] = $this->hutangImportAccess();
        $data['canInput'] = $this->hutangImportCanInput();
        $data['batchInfo'] = $this->hutangImportBatch();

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

        $staging = $this->hutangImportStaging();
        $flashErrors = $this->session->getFlashdata('hutang_import_errors');

        // Nomor bukti jurnal saldo awal (OPENAP): dari session batch, atau dari
        // staging bila session lama belum menyimpannya.
        if (empty($data['batchInfo']['docno']) && !empty($staging['docno'])) {
            $data['batchInfo']['docno'] = $staging['docno'];
        }

        $data['docs'] = $staging['docs'];
        $data['summary'] = $staging['summary'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors) ? $flashErrors : $staging['errors'];
        $data['canSave'] = $staging['ok'] && $this->hutangImportCanInput();

        return $this->template->render('arap/v_import_hutang', $data);
    }

    /** Unduh template import saldo awal hutang (file statis di folder assets). */
    public function templateImportHutang()
    {
        $fileName = 'template_import_saldo_awal_hutang.xlsx';
        $path = FCPATH . 'assets/files/template_import_jaccounting/' . $fileName;

        if (!is_file($path)) {
            log_message('error', 'Template import saldo awal hutang tidak ditemukan: {path}', array('path' => $path));

            return redirect()->to(base_url('arap/transaksi/import_hutang'))
                ->with('error', 'File template import tidak ditemukan pada server. Hubungi administrator.');
        }

        return $this->response->download($path, null, true)->setFileName($fileName);
    }

    /** Hak akses menu Daftar Hutang (I.L.A.3). */
    private function hutangImportAccess(): array
    {
        $role = trim((string) $this->session->get('roleid'));
        $row = $this->m_role->detail_user_akses($role, 'I.L.A.3')->getRowArray();

        return is_array($row) ? $row : array();
    }

    /** Hak input pada menu Daftar Hutang. */
    private function hutangImportCanInput(): bool
    {
        $akses = $this->hutangImportAccess();

        return isset($akses['a_input']) && trim((string) $akses['a_input']) === 't';
    }

    /** Informasi batch unggahan terakhir (disimpan di session). */
    private function hutangImportBatch(): array
    {
        $batch = $this->session->get('hutang_import_batch');

        return is_array($batch) ? $batch : array();
    }

    /**
     * Normalisasi nomor bukti jurnal saldo awal (journal_type OPENAP).
     *
     * Nomor bukti diisi manual oleh pengguna (tidak dibuat otomatis) dan
     * disimpan pada sc_im.ap_opening_hutang.docno (VARCHAR 20). Prosedur
     * sc_im.sp_ap_opening_validate menolak baris tanpa nomor bukti, dan
     * sc_im.sp_ap_opening_to_ap memakai nomor ini sebagai docno jurnal pada
     * sc_trx.transaction_dt (satu batch = satu nomor bukti jurnal).
     */
    private function hutangImportJournalDocno($value): string
    {
        $kode = strtoupper(trim((string) $value));
        $kode = (string) preg_replace('/\s+/', '-', $kode);

        return trim($kode, '-');
    }

    /** Pesan kesalahan format nomor bukti jurnal (string kosong bila valid). */
    private function hutangImportJournalDocnoError(string $docno): string
    {
        if ($docno === '') {
            return 'Nomor bukti jurnal saldo awal wajib diisi manual (maksimal 20 karakter).';
        }
        if (strlen($docno) > 20) {
            return 'Nomor bukti jurnal saldo awal maksimal 20 karakter (nomor yang diisi ' . strlen($docno) . ' karakter).';
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9._\/-]*$/', $docno)) {
            return 'Nomor bukti jurnal saldo awal hanya boleh berisi huruf, angka, titik, garis miring, garis bawah, atau tanda hubung.';
        }

        return '';
    }

    /**
     * Apakah nomor bukti jurnal sudah dipakai transaksi lain?
     *
     * Sumber pemeriksaan:
     * 1. sc_trx.transaction_dt — nomor bukti yang sudah menjadi jurnal transaksi
     *    lain (jurnal OPENAP milik staging sc_im.ap_opening_hutang dikecualikan
     *    agar simpan final dapat diulang setelah kegagalan).
     * 2. sc_im.ap_opening_hutang status 'I' — nomor bukti batch saldo awal lain
     *    yang sudah dibukukan, supaya dua batch tidak memakai nomor bukti sama.
     *
     * $batchId diisi saat simpan final agar baris batch itu sendiri tidak
     * dianggap bentrok.
     */
    private function hutangImportJournalDocnoUsed(string $docno, string $batchId = ''): bool
    {
        if ($docno === '') {
            return false;
        }

        try {
            $row = $this->db->query(
                "SELECT COUNT(*) AS c
                   FROM sc_trx.transaction_dt t
                  WHERE BTRIM(t.docno) = ?
                    AND NOT (
                            t.doctype = 'OPENAP'
                        AND t.journal_type = 'OPENAP'
                        AND t.source_table = 'sc_im.ap_opening_hutang'
                    )",
                array($docno)
            )->getRowArray();

            if ((int) ($row['c'] ?? 0) > 0) {
                return true;
            }

            $row = $this->db->query(
                "SELECT COUNT(*) AS c
                   FROM sc_im.ap_opening_hutang
                  WHERE BTRIM(docno) = ?
                    AND import_status = 'I'
                    AND batch_id <> ?",
                array($docno, $batchId)
            )->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'hutangImportJournalDocnoUsed gagal memeriksa nomor bukti: {pesan}', array('pesan' => $e->getMessage()));

            return false;
        }

        return (int) ($row['c'] ?? 0) > 0;
    }

    /* -----------------------------------------------------------------
       BAGIAN 1 - KONTRAK KOLOM TEMPLATE & PEMBACAAN FILE
       ----------------------------------------------------------------- */

    /** Judul kolom template import saldo awal hutang. */
    private function hutangImportColumnMap(): array
    {
        return array(
            // Nomor bukti / docno diisi manual dari file (tidak dibuat otomatis
            // oleh sistem). Judul lama (NO REFERENSI) tetap diterima agar file
            // template versi sebelumnya masih dapat diunggah.
            'NO BUKTI DOCNO' => 'docno',
            'NO BUKTI' => 'docno',
            'NOMOR BUKTI' => 'docno',
            'NO DOKUMEN' => 'docno',
            'NOMOR DOKUMEN' => 'docno',
            'DOCNO' => 'docno',
            'DOC NO' => 'docno',
            'NO INVOICE' => 'docno',
            'INVOICE' => 'docno',
            'NO REFERENSI' => 'docno',
            'REFERENSI' => 'docno',
            'NO REF' => 'docno',
            'NOMOR REFERENSI' => 'docno',
            'KODE SUPPLIER' => 'kdsupplier',
            'KD SUPPLIER' => 'kdsupplier',
            'KODE PEMASOK' => 'kdsupplier',
            'SUPPLIER' => 'kdsupplier',
            'NAMA SUPPLIER' => 'nsupplier',
            'NAMA PEMASOK' => 'nsupplier',
            'TANGGAL DOKUMEN' => 'docdate',
            'TGL DOKUMEN' => 'docdate',
            'TANGGAL' => 'docdate',
            'TANGGAL INVOICE' => 'docdate',
            'JATUH TEMPO' => 'duedate',
            'TANGGAL JATUH TEMPO' => 'duedate',
            'TGL JATUH TEMPO' => 'duedate',
            'MATA UANG' => 'currcode',
            'CURRCODE' => 'currcode',
            'KURS' => 'kurs',
            'KURS NILAI TUKAR' => 'kurs',
            'NILAI TUKAR' => 'kurs',
            'NILAI HUTANG' => 'nilai_hutang',
            'SALDO HUTANG' => 'nilai_hutang',
            'NILAI' => 'nilai_hutang',
            'KODE COA HUTANG' => 'coa_hutang',
            'COA HUTANG' => 'coa_hutang',
            'AKUN HUTANG' => 'coa_hutang',
            'NAMA COA HUTANG' => 'nmcoa_hutang',
            'NAMA AKUN HUTANG' => 'nmcoa_hutang',
            'KODE COA LAWAN' => 'coa_lawan',
            'COA LAWAN' => 'coa_lawan',
            'AKUN LAWAN' => 'coa_lawan',
            'COA SALDO AWAL' => 'coa_lawan',
            'NAMA COA LAWAN' => 'nmcoa_lawan',
            'NAMA AKUN LAWAN' => 'nmcoa_lawan',
            'KETERANGAN' => 'remarks',
            'CATATAN' => 'remarks',
            'REMARKS' => 'remarks',
        );
    }

    /** Normalkan judul kolom: huruf besar, tanpa simbol ganda. */
    private function hutangImportNormHeader($value): string
    {
        $v = strtoupper(trim((string) $value));
        $v = str_replace(array("\xc2\xa0", "\r", "\n", "\t"), ' ', $v);
        $v = preg_replace('/[^A-Z0-9 ]/', ' ', (string) $v);
        $v = preg_replace('/\s+/', ' ', (string) $v);

        return trim((string) $v);
    }

    /** Posisi bawaan kolom template (dipakai bila judul kolom tidak terbaca). */
    private function hutangImportDefaultPositions(): array
    {
        return array(
            'docno' => 0,
            'kdsupplier' => 1,
            'nsupplier' => 2,
            'docdate' => 3,
            'duedate' => 4,
            'currcode' => 5,
            'kurs' => 6,
            'nilai_hutang' => 7,
            'coa_hutang' => 8,
            'nmcoa_hutang' => 9,
            'coa_lawan' => 10,
            'nmcoa_lawan' => 11,
            'remarks' => 12,
        );
    }

    /** Apakah baris file ini baris judul kolom template? */
    private function hutangImportIsHeaderRow(array $judul): bool
    {
        $adaSupplier = in_array('KODE SUPPLIER', $judul, true) || in_array('KD SUPPLIER', $judul, true);
        $adaNilai = in_array('NILAI HUTANG', $judul, true) || in_array('SALDO HUTANG', $judul, true);

        return $adaSupplier && $adaNilai;
    }

    /** Petakan judul kolom file ke nama field internal. */
    private function hutangImportHeaderMap(array $cells): array
    {
        $spec = $this->hutangImportColumnMap();
        $map = array();
        $terpakai = array();

        foreach ($cells as $index => $cell) {
            $judul = $this->hutangImportNormHeader($cell);
            if ($judul === '' || !isset($spec[$judul])) {
                continue;
            }

            $key = $spec[$judul];
            if (!isset($map[$key])) {
                $map[$key] = (int) $index;
                $terpakai[] = (int) $index;
            }
        }

        foreach ($this->hutangImportDefaultPositions() as $key => $posisi) {
            if (isset($map[$key])) {
                continue;
            }
            while (in_array($posisi, $terpakai, true)) {
                $posisi++;
            }
            $map[$key] = $posisi;
            $terpakai[] = $posisi;
        }

        return $map;
    }

    /** Baca file import (xlsx / xls / csv) menjadi array baris tanpa kunci kolom. */
    private function hutangImportReadRows(string $path, string $ext): array
    {
        if ($ext === 'csv') {
            $rows = array();
            $handle = fopen($path, 'r');
            if ($handle === false) {
                return array();
            }
            $awal = (string) fgets($handle);
            $delimiter = (strpos($awal, ';') !== false && strpos($awal, ',') === false) ? ';' : ',';
            rewind($handle);
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = $data;
            }
            fclose($handle);

            return $rows;
        }

        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            throw new \RuntimeException('Library pembaca file Excel tidak tersedia pada server.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $cadangan = array();

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) {
                $cadangan = $rows;
            }

            foreach (array_slice($rows, 0, 10) as $row) {
                $judul = array();
                foreach ((array) $row as $cell) {
                    $judul[] = $this->hutangImportNormHeader($cell);
                }
                if ($this->hutangImportIsHeaderRow($judul)) {
                    return $rows;
                }
            }
        }

        return $cadangan;
    }

    /* -----------------------------------------------------------------
       BAGIAN 2 - PARSING BARIS FILE MENJADI DATA HUTANG
       ----------------------------------------------------------------- */

    /** Ubah isi file menjadi baris data hutang siap divalidasi. */
    private function hutangImportParseRows(array $rows): array
    {
        $headerIndex = null;
        $headerCells = array();

        foreach ($rows as $index => $row) {
            $judul = array();
            foreach ((array) $row as $cell) {
                $judul[] = $this->hutangImportNormHeader($cell);
            }
            if ($this->hutangImportIsHeaderRow($judul)) {
                $headerIndex = $index;
                $headerCells = (array) $row;
                break;
            }
        }

        if ($headerIndex === null) {
            throw new \RuntimeException('Baris judul kolom tidak ditemukan. Gunakan file template import (kolom KODE SUPPLIER dan NILAI HUTANG wajib ada).');
        }

        $map = $this->hutangImportHeaderMap($headerCells);
        $hasil = array();
        $total = count($rows);

        for ($index = $headerIndex + 1; $index < $total; $index++) {
            $row = (array) $rows[$index];
            if ($this->hutangImportRowEmpty($row, $map)) {
                continue;
            }

            $kdsupplier = strtoupper($this->hutangImportCell($row, $map, 'kdsupplier'));
            $docnoInput = $this->hutangImportRef($this->hutangImportCell($row, $map, 'docno'));

            $item = array(
                'row' => $index + 1,
                'docno_input' => $docnoInput,
                'source_ref' => $this->hutangImportRefFromDocno($docnoInput, $kdsupplier),
                'kdsupplier' => $kdsupplier,
                'nsupplier' => $this->hutangImportCell($row, $map, 'nsupplier'),
                'docdate' => $this->hutangImportParseDate($this->hutangImportCell($row, $map, 'docdate')),
                'duedate' => $this->hutangImportParseDate($this->hutangImportCell($row, $map, 'duedate')),
                'currcode' => strtoupper($this->hutangImportCell($row, $map, 'currcode')),
                'kurs' => $this->hutangImportParseAmount($this->hutangImportCell($row, $map, 'kurs')),
                'nilai_hutang' => $this->hutangImportParseAmount($this->hutangImportCell($row, $map, 'nilai_hutang')),
                'coa_hutang' => strtoupper($this->hutangImportCell($row, $map, 'coa_hutang')),
                'nmcoa_hutang' => $this->hutangImportCell($row, $map, 'nmcoa_hutang'),
                'coa_lawan' => strtoupper($this->hutangImportCell($row, $map, 'coa_lawan')),
                'nmcoa_lawan' => $this->hutangImportCell($row, $map, 'nmcoa_lawan'),
                'remarks' => $this->hutangImportCell($row, $map, 'remarks'),
            );

            if ($item['remarks'] === '') {
                $item['remarks'] = 'Saldo awal hutang';
            }

            $item['source_docno'] = $this->hutangImportDocno($item);
            $hasil[] = $item;
        }

        return $hasil;
    }

    /** Ambil satu sel berdasarkan peta kolom. */
    private function hutangImportCell(array $row, array $map, string $key): string
    {
        if (!isset($map[$key])) {
            return '';
        }

        $value = $row[$map[$key]] ?? null;
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        return trim((string) $value);
    }

    /** Apakah baris file tidak berisi data? */
    private function hutangImportRowEmpty(array $row, array $map): bool
    {
        foreach (array_keys($this->hutangImportDefaultPositions()) as $key) {
            if ($this->hutangImportCell($row, $map, $key) !== '') {
                return false;
            }
        }

        return true;
    }

    /** Rapikan nomor referensi agar sama dengan kunci dokumen di database. */
    private function hutangImportRef(string $value): string
    {
        $v = $this->hutangImportNormHeader($value);
        $v = str_replace(' ', '-', $v);
        $v = preg_replace('/-+/', '-', (string) $v);

        return trim((string) $v, '-');
    }

    /**
     * Turunkan referensi internal dari kolom NO BUKTI / DOCNO.
     * Prefix 'OPN-{kode supplier}-' dibuang bila sudah ditulis pada file
     * sehingga nomor dokumen yang dipakai persis sama dengan isi file.
     * Tidak ada pembentukan nomor urut otomatis di sini.
     */
    private function hutangImportRefFromDocno(string $docno, string $kdsupplier): string
    {
        if ($docno === '') {
            return '';
        }

        $supplier = strtoupper(trim($kdsupplier));
        $prefix = 'OPN-' . $supplier . '-';
        if ($supplier !== '' && strncmp($docno, $prefix, strlen($prefix)) === 0) {
            $docno = substr($docno, strlen($prefix));
        }

        return trim($docno, '-');
    }

    /**
     * Rapikan source_ref staging untuk ditampilkan pada layar kroscek.
     * Penanda teknis dilepas kembali:
     * - TANPA-BUKTI-{row}  : baris tanpa NO BUKTI / DOCNO pada file;
     * - akhiran -DUP{n}    : baris ganda (batch + supplier + source_ref sama)
     *                        yang diberi akhiran agar lolos indeks unik
     *                        uq_ap_opening_batch_ref_supplier.
     */
    private function hutangImportDisplayRef(string $ref): string
    {
        $ref = trim($ref);
        if ($ref === '' || strncmp($ref, 'TANPA-BUKTI-', 12) === 0) {
            return '';
        }

        return trim((string) preg_replace('/-DUP\d+$/', '', $ref));
    }

    /**
     * Susun nomor dokumen saldo awal mengikuti kontrak database:
     * OPN-{kode supplier}-{referensi} (dipotong 50 karakter).
     * Referensi berasal dari NO BUKTI / DOCNO pada file; bila kolom itu
     * kosong, nomor dokumen dibiarkan kosong dan baris ditolak validasi
     * (sistem tidak membuat nomor otomatis).
     */
    private function hutangImportDocno(array $item): string
    {
        $supplier = strtoupper(trim((string) $item['kdsupplier']));
        $referensi = trim((string) $item['source_ref']);

        if ($referensi === '') {
            return '';
        }

        return substr('OPN-' . $supplier . '-' . $referensi, 0, 50);
    }

    /** Ubah nilai sel menjadi tanggal format Y-m-d (null bila tidak valid). */
    private function hutangImportParseDate($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^\d{8}$/', $raw) === 1) {
            $tanggal = \DateTime::createFromFormat('!Ymd', $raw);

            return $tanggal ? $tanggal->format('Y-m-d') : null;
        }

        if (is_numeric($raw)) {
            $serial = (float) $raw;
            if ($serial > 20000 && $serial < 80000 && class_exists('\PhpOffice\PhpSpreadsheet\Shared\Date')) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($serial)->format('Y-m-d');
                } catch (\Throwable $e) {
                    return null;
                }
            }

            return null;
        }

        $bersih = str_replace(array('.', '/', ' '), '-', $raw);
        $bersih = preg_replace('/-+/', '-', $bersih);

        foreach (array('d-m-Y', 'd-m-y', 'Y-m-d', 'm-d-Y') as $format) {
            $tanggal = \DateTime::createFromFormat('!' . $format, $bersih);
            if ($tanggal instanceof \DateTimeInterface) {
                return $tanggal->format('Y-m-d');
            }
        }

        $timestamp = strtotime($raw);

        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    /** Ubah nilai sel menjadi angka (mendukung format 1.234,56 dan 1,234.56). */
    private function hutangImportParseAmount($value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        $negatif = (strpos($raw, '(') !== false);
        $raw = preg_replace('/[^0-9,\.]/', '', $raw);
        if ($raw === '' || $raw === '.' || $raw === ',') {
            return null;
        }

        $koma = strrpos($raw, ',');
        $titik = strrpos($raw, '.');

        if ($koma !== false && $titik !== false) {
            if ($koma > $titik) {
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } else {
                $raw = str_replace(',', '', $raw);
            }
        } elseif ($koma !== false) {
            $desimal = strlen($raw) - $koma - 1;
            $raw = ($desimal === 3) ? str_replace(',', '', $raw) : str_replace(',', '.', $raw);
        }

        if (!is_numeric($raw)) {
            return null;
        }

        $angka = (float) $raw;

        return $negatif ? -1 * abs($angka) : $angka;
    }

    /* -----------------------------------------------------------------
       BAGIAN 3 - VALIDASI MASTER SUPPLIER, COA, PERIODE & DUPLIKASI
       ----------------------------------------------------------------- */

    /** Ambil nomor dokumen saldo awal yang sudah ada pada daftar hutang final. */
    private function hutangImportExistingDocnos(array $docnos): array
    {
        $docnos = array_values(array_unique(array_filter(array_map('trim', $docnos))));
        if (empty($docnos)) {
            return array();
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(source_docno) AS docno
               FROM sc_trx.ap_hd
              WHERE source_doctype = 'OPENING_AP'
                AND UPPER(BTRIM(source_docno)) IN (" . $in . ")",
            array_map('strtoupper', $docnos)
        )->getResultArray();

        $hasil = array();
        foreach ($rows as $row) {
            $hasil[] = (string) $row['docno'];
        }

        return $hasil;
    }

    /**
     * Nomor referensi saldo awal yang jurnal OPENAP-nya sudah pernah terbentuk.
     *
     * Kunci: "KODESUPPLIER|SOURCE_REF" (sama dengan pasangan
     * kdsupplier + ref_docno pada sc_trx.transaction_dt hasil posting
     * sc_im.sp_ap_opening_to_ap). Dipakai validasi agar dokumen yang sudah ada
     * di Daftar Hutang tetapi belum memiliki jurnal saldo awal (mis. import
     * sebelum perbaikan jurnal OPENAP) masih dapat diunggah ulang untuk
     * melengkapi jurnalnya tanpa membuat dokumen ganda.
     */
    private function hutangImportJournalRefs(): array
    {
        $hasil = array();

        try {
            $rows = $this->db->query(
                "SELECT DISTINCT BTRIM(kdsupplier) AS kdsupplier,
                        BTRIM(ref_docno) AS ref_docno
                   FROM sc_trx.transaction_dt
                  WHERE doctype = 'OPENAP'
                    AND journal_type = 'OPENAP'
                    AND source_table = 'sc_im.ap_opening_hutang'"
            )->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'hutangImportJournalRefs gagal membaca transaction_dt: {pesan}', array('pesan' => $e->getMessage()));

            return $hasil;
        }

        foreach ($rows as $row) {
            $kunci = strtoupper(trim((string) $row['kdsupplier'])) . '|' . trim((string) $row['ref_docno']);
            $hasil[$kunci] = true;
        }

        return $hasil;
    }

    /** Peta master supplier: kode => data supplier. */
    private function hutangImportSupplierMap(array $kodes): array
    {
        $kodes = array_values(array_unique(array_filter(array_map('trim', $kodes))));
        if (empty($kodes)) {
            return array();
        }

        $in = implode(',', array_fill(0, count($kodes), '?'));
        $rows = $this->db->query(
            "SELECT UPPER(BTRIM(kdsupplier)) AS kode,
                    BTRIM(nmsupplier) AS nama,
                    UPPER(BTRIM(COALESCE(status, ''))) AS status,
                    UPPER(BTRIM(COALESCE(blacklist, ''))) AS blacklist,
                    UPPER(BTRIM(COALESCE(currency, ''))) AS currency
               FROM sc_mst.mstsupplier
              WHERE UPPER(BTRIM(kdsupplier)) IN (" . $in . ")",
            array_map('strtoupper', $kodes)
        )->getResultArray();

        $peta = array();
        foreach ($rows as $row) {
            $peta[(string) $row['kode']] = $row;
        }

        return $peta;
    }

    /** Peta master COA: kode => data COA beserta jumlah anak akun. */
    private function hutangImportCoaMap(array $kodes): array
    {
        $kodes = array_values(array_unique(array_filter(array_map('trim', $kodes))));
        if (empty($kodes)) {
            return array();
        }

        $in = implode(',', array_fill(0, count($kodes), '?'));
        $rows = $this->db->query(
            "SELECT UPPER(BTRIM(c.idcoa)) AS kode,
                    BTRIM(c.nmcoa) AS nama,
                    (SELECT COUNT(*) FROM sc_mst.coa x WHERE BTRIM(x.induk) = BTRIM(c.idcoa)) AS jmlanak
               FROM sc_mst.coa c
              WHERE UPPER(BTRIM(c.idcoa)) IN (" . $in . ")",
            array_map('strtoupper', $kodes)
        )->getResultArray();

        $peta = array();
        foreach ($rows as $row) {
            $peta[(string) $row['kode']] = $row;
        }

        return $peta;
    }

    /** Daftar rentang periode yang sudah ditutup (closeperiod). */
    private function hutangImportClosedPeriods(): array
    {
        $rows = $this->db->query(
            "SELECT TO_CHAR(tanggal_mulai, 'YYYY-MM-DD') AS tanggal_mulai,
                    TO_CHAR(tanggal_akhir, 'YYYY-MM-DD') AS tanggal_akhir
               FROM sc_trx.closeperiod
              WHERE (
                        UPPER(BTRIM(COALESCE(status_closing, ''))) = 'CLOSED'
                     OR UPPER(BTRIM(COALESCE(flagproses, ''))) IN ('TUTUP', 'CLOSED')
                    )
                AND tanggal_mulai IS NOT NULL
                AND tanggal_akhir IS NOT NULL"
        )->getResultArray();

        return $rows;
    }

    /**
     * Kroscek baris hasil parsing terhadap master supplier, master COA,
     * daftar hutang final, dan periode akuntansi yang sudah ditutup.
     */
    private function hutangImportValidate(array $items): array
    {
        $hasil = array(
            'rows' => array(),
            'errors' => array(),
            'summary' => array('total' => 0, 'valid' => 0, 'error' => 0, 'nilai' => 0),
            'ok' => false,
        );

        if (empty($items)) {
            $hasil['errors'][] = 'File tidak memuat baris data hutang yang dapat dibaca.';

            return $hasil;
        }

        $kodeSupplier = array();
        $kodeCoa = array();
        $docnos = array();
        foreach ($items as $item) {
            $kodeSupplier[] = $item['kdsupplier'];
            $kodeCoa[] = $item['coa_hutang'];
            $kodeCoa[] = $item['coa_lawan'];
            $docnos[] = $item['source_docno'];
        }

        $supplier = $this->hutangImportSupplierMap($kodeSupplier);
        $coa = $this->hutangImportCoaMap($kodeCoa);
        $existing = array_map('strtoupper', $this->hutangImportExistingDocnos($docnos));
        $closed = $this->hutangImportClosedPeriods();
        $jurnal = $this->hutangImportJournalRefs();

        $terpakai = array();
        $totalNilai = 0.0;
        $jmlValid = 0;
        $jmlError = 0;

        foreach ($items as $item) {
            $pesan = $this->hutangImportValidateRow($item, $supplier, $coa, $existing, $closed, $terpakai, $jurnal);

            $item['validation_message'] = implode('; ', $pesan);
            $item['import_status'] = empty($pesan) ? 'V' : 'E';
            $item['nilai_rupiah'] = round((float) $item['nilai_hutang'] * (float) $item['kurs'], 2);

            if (empty($pesan)) {
                $jmlValid++;
                $totalNilai += (float) $item['nilai_hutang'];
            } else {
                $jmlError++;
                $hasil['errors'][] = 'Baris ' . $item['row'] . ' (' . $item['kdsupplier'] . ' / ' . $item['source_ref'] . '): ' . $item['validation_message'];
            }

            $hasil['rows'][] = $item;
        }

        $hasil['summary'] = array(
            'total' => count($items),
            'valid' => $jmlValid,
            'error' => $jmlError,
            'nilai' => $totalNilai,
        );
        $hasil['ok'] = ($jmlValid > 0 && $jmlError === 0);

        return $hasil;
    }

    /**
     * Validasi satu baris hutang. Nilai turunan (nama supplier, mata uang,
     * kurs, nama COA) diisikan dari master bila pada file dikosongkan.
     */
    private function hutangImportValidateRow(array &$item, array $supplier, array $coa, array $existing, array $closed, array &$terpakai, array $jurnal): array
    {
        $pesan = array();

        if ($item['source_ref'] === '') {
            $pesan[] = 'NO BUKTI / DOCNO KOSONG';
        } elseif (strlen('OPN-' . $item['kdsupplier'] . '-' . $item['source_ref']) > 50) {
            $sisa = 50 - strlen('OPN-' . $item['kdsupplier'] . '-');
            $pesan[] = 'NO BUKTI / DOCNO TERLALU PANJANG (MAKSIMAL ' . $sisa . ' KARAKTER)';
        }
        if ($item['kdsupplier'] === '') {
            $pesan[] = 'KODE SUPPLIER KOSONG';
        }

        $dataSupplier = $supplier[$item['kdsupplier']] ?? null;
        if ($item['kdsupplier'] !== '' && $dataSupplier === null) {
            $pesan[] = 'KODE SUPPLIER (' . $item['kdsupplier'] . ') TIDAK TERDAFTAR';
        } elseif (is_array($dataSupplier)) {
            if ($dataSupplier['status'] !== '' && $dataSupplier['status'] !== 'F') {
                $pesan[] = 'SUPPLIER TIDAK AKTIF';
            }
            if (in_array($dataSupplier['blacklist'], array('Y', 'YES', 'YA', '1', 'T'), true)) {
                $pesan[] = 'SUPPLIER BERSTATUS BLACKLIST';
            }
            if ($item['nsupplier'] === '') {
                $item['nsupplier'] = (string) $dataSupplier['nama'];
            }
            if ($item['currcode'] === '' && $dataSupplier['currency'] !== '') {
                $item['currcode'] = (string) $dataSupplier['currency'];
            }
        }

        if ($item['currcode'] === '') {
            $item['currcode'] = 'IDR';
        }

        if ($item['docdate'] === null) {
            $pesan[] = 'TANGGAL DOKUMEN TIDAK VALID';
        }
        if ($item['duedate'] === null) {
            $pesan[] = 'TANGGAL JATUH TEMPO TIDAK VALID';
        }
        if ($item['docdate'] !== null && $item['duedate'] !== null && $item['duedate'] < $item['docdate']) {
            $pesan[] = 'JATUH TEMPO LEBIH KECIL DARI TANGGAL DOKUMEN';
        }

        if ($item['kurs'] === null && $item['currcode'] === 'IDR') {
            $item['kurs'] = 1.0;
        }
        if ($item['kurs'] === null || $item['kurs'] <= 0) {
            $pesan[] = 'KURS HARUS LEBIH BESAR DARI NOL';
        }
        if ($item['nilai_hutang'] === null || $item['nilai_hutang'] <= 0) {
            $pesan[] = 'NILAI HUTANG HARUS LEBIH BESAR DARI NOL';
        }

        $kodeHutang = $item['coa_hutang'];
        if ($kodeHutang === '') {
            $pesan[] = 'COA HUTANG KOSONG';
        } else {
            $dataCoa = $coa[$kodeHutang] ?? null;
            if ($dataCoa === null) {
                $pesan[] = 'COA HUTANG (' . $kodeHutang . ') TIDAK TERDAFTAR';
            } elseif ((int) $dataCoa['jmlanak'] > 0) {
                $pesan[] = 'COA HUTANG (' . $kodeHutang . ') BUKAN AKUN DETAIL';
            } elseif ($item['nmcoa_hutang'] === '') {
                $item['nmcoa_hutang'] = (string) $dataCoa['nama'];
            }
        }

        // COA lawan opsional: pada sistem saldo awal lawan akun boleh kosong.
        // Bila diisi tetap divalidasi terhadap master COA dan tidak boleh sama
        // dengan COA hutang.
        $kodeLawan = $item['coa_lawan'];
        if ($kodeLawan === '') {
            $item['nmcoa_lawan'] = '';
        } else {
            $dataLawan = $coa[$kodeLawan] ?? null;
            if ($dataLawan === null) {
                $pesan[] = 'COA LAWAN (' . $kodeLawan . ') TIDAK TERDAFTAR';
            } elseif ((int) $dataLawan['jmlanak'] > 0) {
                $pesan[] = 'COA LAWAN (' . $kodeLawan . ') BUKAN AKUN DETAIL';
            } elseif ($item['nmcoa_lawan'] === '') {
                $item['nmcoa_lawan'] = (string) $dataLawan['nama'];
            }
        }

        if ($item['coa_hutang'] !== '' && $item['coa_hutang'] === $item['coa_lawan']) {
            $pesan[] = 'COA HUTANG DAN COA LAWAN TIDAK BOLEH SAMA';
        }

        $kunci = $item['kdsupplier'] . '|' . $this->hutangImportNormHeader($item['source_ref']);
        if (isset($terpakai[$kunci])) {
            $pesan[] = 'BARIS GANDA (SUPPLIER DAN NO BUKTI / DOCNO SAMA)';
        }
        $terpakai[$kunci] = true;

        if (in_array(strtoupper($item['source_docno']), $existing, true)) {
            // Dokumen sudah ada di Daftar Hutang. Bila jurnal saldo awal
            // (OPENAP) belum pernah terbentuk, baris tetap diloloskan agar
            // simpan final hanya memposting jurnalnya (prosedur memakai
            // ON CONFLICT DO NOTHING untuk sc_trx.ap_hd). Dokumen yang
            // jurnalnya sudah ada tetap ditolak sebagai duplikat.
            $kunciJurnal = strtoupper((string) $item['kdsupplier']) . '|' . (string) $item['source_ref'];
            if (isset($jurnal[$kunciJurnal])) {
                $pesan[] = 'DOKUMEN SUDAH ADA DI DAFTAR HUTANG';
            }
        }

        if ($item['docdate'] !== null) {
            foreach ($closed as $rentang) {
                if ($item['docdate'] >= $rentang['tanggal_mulai'] && $item['docdate'] <= $rentang['tanggal_akhir']) {
                    $pesan[] = 'PERIODE ' . substr($item['docdate'], 0, 7) . ' SUDAH DITUTUP';
                    break;
                }
            }
        }

        return $pesan;
    }

    /* -----------------------------------------------------------------
       BAGIAN 4 - BACAAN STAGING UNTUK KROSCEK DI LAYAR
       ----------------------------------------------------------------- */

    /**
     * Baca staging batch aktif lalu kelompokkan menjadi dokumen hutang
     * (satu dokumen = satu baris staging) beserta rincian jurnal saldo awal.
     */
    private function hutangImportStaging(): array
    {
        $hasil = array(
            'docs' => array(),
            'errors' => array(),
            'summary' => array('total' => 0, 'valid' => 0, 'error' => 0, 'nilai' => 0),
            'docno' => '',
            'ok' => false,
        );

        $batch = $this->hutangImportBatch();
        $batchId = trim((string) ($batch['batch_id'] ?? ''));
        if ($batchId === '') {
            return $hasil;
        }

        try {
            $rows = $this->db->query(
                "SELECT row_no, source_ref, kdsupplier, nsupplier, docdate, duedate,
                        currcode, kurs, nilai_hutang, coa_hutang, nmcoa_hutang,
                        coa_lawan, nmcoa_lawan, remarks, import_status,
                        validation_message, target_docno, docno, journal_status
                   FROM sc_im.ap_opening_hutang
                  WHERE batch_id = ?
                  ORDER BY row_no NULLS LAST, idurut",
                array($batchId)
            )->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'hutangImportStaging gagal membaca staging: {pesan}', array('pesan' => $e->getMessage()));
            $hasil['errors'][] = 'Data staging tidak dapat dibaca: ' . $this->hutangImportDbMessage($e);

            return $hasil;
        }

        if (empty($rows)) {
            return $hasil;
        }

        $total = 0;
        $nilai = 0.0;

        foreach ($rows as $row) {
            $status = strtoupper(trim((string) $row['import_status']));
            $ref = $this->hutangImportDisplayRef((string) $row['source_ref']);
            $docno = ($ref === '')
                ? ''
                : substr('OPN-' . trim((string) $row['kdsupplier']) . '-' . $ref, 0, 50);
            $kurs = (float) $row['kurs'];
            $nilaiHutang = (float) $row['nilai_hutang'];
            $nilaiRupiah = round($nilaiHutang * $kurs, 2);

            $total++;
            $nilai += $nilaiHutang;

            if ($status === 'E') {
                $hasil['errors'][] = 'Baris ' . (int) $row['row_no'] . ' (' . trim((string) $row['kdsupplier']) . ' / ' . ($ref !== '' ? $ref : 'tanpa no bukti') . '): ' . trim((string) $row['validation_message']);
            }

            $coaHutang = trim((string) $row['coa_hutang']);
            $nmcoaHutang = trim((string) $row['nmcoa_hutang']);
            $coaLawan = trim((string) $row['coa_lawan']);
            $nmcoaLawan = trim((string) $row['nmcoa_lawan']);

            // Saldo awal: baris tanpa COA lawan hanya membentuk dokumen hutang
            // (sc_trx.ap_hd) tanpa jurnal OPENAP, sehingga sisi D tidak
            // ditampilkan pada pratinjau jurnal.
            $details = array();
            if ($coaLawan !== '') {
                $details[] = array(
                    'dk' => 'D',
                    'coa' => $coaLawan,
                    'nmcoa' => $nmcoaLawan,
                    'nilai' => $nilaiRupiah,
                );
            }
            $details[] = array(
                'dk' => 'K',
                'coa' => $coaHutang,
                'nmcoa' => $nmcoaHutang,
                'nilai' => $nilaiRupiah,
            );

            $hasil['docs'][] = array(
                'docno' => $docno,
                'row_no' => (int) $row['row_no'],
                'source_ref' => $ref,
                'kdsupplier' => trim((string) $row['kdsupplier']),
                'nsupplier' => trim((string) $row['nsupplier']),
                'docdate' => (string) $row['docdate'],
                'duedate' => (string) $row['duedate'],
                'currcode' => trim((string) $row['currcode']),
                'kurs' => $kurs,
                'nilai_hutang' => $nilaiHutang,
                'nilai_rupiah' => $nilaiRupiah,
                'remarks' => trim((string) $row['remarks']),
                'status' => $status,
                'validation_message' => trim((string) $row['validation_message']),
                'target_docno' => trim((string) $row['target_docno']),
                'jurnal_docno' => trim((string) $row['docno']),
                'journal_status' => trim((string) $row['journal_status']),
                'coa_hutang' => $coaHutang,
                'nmcoa_hutang' => $nmcoaHutang,
                'coa_lawan' => $coaLawan,
                'nmcoa_lawan' => $nmcoaLawan,
                'details' => $details,
            );
        }

        $jmlValid = 0;
        $jmlError = 0;
        $jurnalDocno = '';
        foreach ($hasil['docs'] as $doc) {
            if ($jurnalDocno === '' && $doc['jurnal_docno'] !== '') {
                $jurnalDocno = $doc['jurnal_docno'];
            }
            if ($doc['status'] === 'E') {
                $jmlError++;
            } elseif ($doc['status'] === 'V' || $doc['status'] === 'I') {
                $jmlValid++;
            }
        }

        $hasil['docno'] = $jurnalDocno;
        $hasil['summary'] = array(
            'total' => $total,
            'valid' => $jmlValid,
            'error' => $jmlError,
            'nilai' => $nilai,
        );
        $hasil['ok'] = ($jmlValid > 0 && $jmlError === 0);

        return $hasil;
    }

    /**
     * Hapus staging batch tertentu.
     *
     * Baris yang sudah dibukukan (import_status = 'I') sengaja DIPERTAHANKAN.
     * sc_trx.ap_hd tidak menyimpan COA hutang, sehingga coa_hutang pada baris
     * staging hasil posting menjadi satu-satunya sumber COA untuk dokumen
     * saldo awal (OPENING_AP). Baris ini dipakai modul Pengeluaran Kas/Bank
     * saat menarik daftar hutang (lihat Finance::tarikHutangSaldoAwalRows()).
     * Pembatalan manual tetap menghapus staging lewat bersihkanImportHutang().
     */
    private function hutangImportPurgeStaging(string $batchId): void
    {
        if ($batchId === '') {
            return;
        }

        $this->db->table('sc_im.ap_opening_hutang')
            ->where('batch_id', $batchId)
            ->where('import_status !=', 'I')
            ->delete();
    }

    /** Ambil pesan inti dari exception database agar layar tidak menampilkan detail teknis. */
    private function hutangImportDbMessage(\Throwable $e): string
    {
        $pesan = $e->getMessage();

        if (preg_match('/ERROR:\s*(.+?)(?:\r?\n|$)/i', $pesan, $cocok)) {
            $pesan = trim($cocok[1]);
        }

        return trim($pesan);
    }

    /* -----------------------------------------------------------------
       BAGIAN 5 - UNGGAH FILE KE STAGING IMPORT
       ----------------------------------------------------------------- */

    /**
     * Unggah file, baca isi, validasi per baris, lalu simpan seluruh baris
     * (valid maupun error) ke staging sc_im.ap_opening_hutang untuk dikroscek
     * sebelum simpan final.
     */
    public function prosesImportHutang()
    {
        set_time_limit(300);
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('arap/transaksi/import_hutang');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->hutangImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Daftar Hutang.');
        }

        // Nomor bukti jurnal saldo awal wajib diisi manual (tidak dibuat
        // otomatis). Nilai ini masuk ke staging.docno dan dipakai prosedur
        // database sebagai docno jurnal OPENAP pada sc_trx.transaction_dt.
        $docnoJurnal = $this->hutangImportJournalDocno($this->request->getPost('docno_jurnal'));
        $docnoError = $this->hutangImportJournalDocnoError($docnoJurnal);
        if ($docnoError !== '') {
            return redirect()->to($redirect)->with('error', $docnoError);
        }
        if ($this->hutangImportJournalDocnoUsed($docnoJurnal)) {
            return redirect()->to($redirect)
                ->with('error', 'Nomor bukti jurnal ' . $docnoJurnal . ' sudah dipakai transaksi lain. Gunakan nomor bukti jurnal yang berbeda.');
        }

        $file = $this->request->getFile('file_import');
        if (!$file || !$file->isValid()) {
            return redirect()->to($redirect)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
            return redirect()->to($redirect)->with('error', 'Format file harus XLSX, XLS, atau CSV.');
        }
        $clientName = (string) $file->getClientName();
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_hutang/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama);
        $newName = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportHutang gagal memindahkan file: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->hutangImportReadRows($path, $ext);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportHutang gagal membaca file: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }
        @unlink($path);
        unset($path);

        try {
            $items = $this->hutangImportParseRows($rows);
        } catch (\Throwable $e) {
            return redirect()->to($redirect)->with('error', 'File tidak dapat diproses: ' . $e->getMessage());
        }
        unset($rows);

        if (empty($items)) {
            return redirect()->to($redirect)->with('error', 'File tidak memuat baris data hutang. Periksa kembali isi file template.');
        }

        $validasi = $this->hutangImportValidate($items);

        // Seluruh baris (valid maupun error) tetap dimasukkan ke staging agar
        // pengguna dapat melihat temuan per baris pada layar kroscek. Baris
        // berstatus E memblokir simpan final sampai file diperbaiki.
        return $this->hutangImportStoreStaging($validasi['rows'], $clientName, $nama, $redirect, $docnoJurnal);
    }

    /**
     * Tulis baris hasil validasi ke staging untuk batch baru dan simpan
     * informasi batch pada session. Staging batch sebelumnya dibersihkan
     * agar satu pengguna hanya memiliki satu batch aktif.
     *
     * $docnoJurnal adalah nomor bukti jurnal saldo awal (OPENAP) yang diisi
     * manual oleh pengguna. Nomor ini disimpan pada setiap baris staging
     * (sc_im.ap_opening_hutang.docno) karena prosedur database memerlukan
     * tepat satu nomor bukti jurnal untuk seluruh batch.
     */
    private function hutangImportStoreStaging(array $rows, string $fileName, string $nama, string $redirect, string $docnoJurnal)
    {
        $batchId = 'SALDO-AWAL-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $sebelum = $this->hutangImportBatch();
        $now = date('Y-m-d H:i:s');

        $staging = array();
        $meta = array();
        $tanggalHariIni = date('Y-m-d');
        $kunciTerpakai = array();
        $urutKunci = array();

        foreach ($rows as $row) {
            $rowNo = (int) $row['row'];
            $status = ($row['import_status'] === 'E') ? 'E' : 'V';
            $pesan = trim((string) ($row['validation_message'] ?? ''));
            $catatan = array();

            $kdsupplier = substr((string) $row['kdsupplier'], 0, 30);
            $ref = trim((string) $row['source_ref']);

            // source_ref bertipe NOT NULL dan unik per batch + supplier. Baris
            // tanpa NO BUKTI / DOCNO tetap disimpan (penanda sementara) supaya
            // temuan validasinya tampil pada kroscek; status 'E' membuat baris
            // ini tidak pernah ikut diposting.
            if ($ref === '') {
                $ref = 'TANPA-BUKTI-' . $rowNo;
            }

            // Indeks unik uq_ap_opening_batch_ref_supplier (batch_id, kdsupplier,
            // source_ref): baris ganda pada file tetap disimpan agar temuan BARIS
            // GANDA tampil pada kroscek, tetapi source_ref-nya diberi akhiran
            // -DUP{n} (dilepas lagi saat ditampilkan). Baris yang semula valid
            // ikut ditandai error karena referensinya berubah.
            $kunci = $kdsupplier . '|' . $ref;
            if (isset($kunciTerpakai[$kunci])) {
                $n = $urutKunci[$kunci] ?? 1;
                do {
                    $n++;
                    $penanda = '-DUP' . $n;
                    $kandidatRef = substr($ref, 0, 50 - strlen($penanda)) . $penanda;
                    $kandidatKunci = $kdsupplier . '|' . $kandidatRef;
                } while (isset($kunciTerpakai[$kandidatKunci]));
                $urutKunci[$kunci] = $n;
                $ref = $kandidatRef;
                $kunci = $kandidatKunci;
                if ($status !== 'E') {
                    $status = 'E';
                    $pesan = trim($pesan . ($pesan !== '' ? '; ' : '') . 'BARIS GANDA (SUPPLIER DAN NO BUKTI / DOCNO SAMA)');
                }
            }
            $kunciTerpakai[$kunci] = true;

            // Kolom tanggal staging bertipe NOT NULL dengan batasan
            // ck_ap_opening_duedate (duedate >= docdate). Baris yang tanggalnya
            // tidak valid tetap disimpan (dijepit memakai tanggal dokumen /
            // tanggal hari ini) supaya tampil pada kroscek; nilai aslinya
            // dicatat pada validation_message.
            $docdate = $row['docdate'] ?? null;
            $duedate = $row['duedate'] ?? null;
            if ($docdate === null) {
                $catatan[] = 'tanggal dokumen kosong/tidak valid';
                $docdate = $tanggalHariIni;
            }
            if ($duedate === null || $duedate < $docdate) {
                if ($duedate !== null && $duedate < $docdate) {
                    $catatan[] = 'jatuh tempo file ' . $duedate . ' < tanggal dokumen ' . $docdate;
                }
                $duedate = $docdate;
            }

            // Batasan ck_ap_opening_kurs / ck_ap_opening_nilai menuntut kurs
            // dan nilai_hutang > 0. Baris error tetap disimpan memakai nilai
            // pengganti (1 / 0,01); status 'E' dan pesan validasinya tetap.
            $kurs = $row['kurs'] === null ? null : (float) $row['kurs'];
            if ($kurs === null || $kurs <= 0) {
                $catatan[] = 'kurs file ' . ($row['kurs'] === null ? 'kosong' : (string) $row['kurs']);
                $kurs = 1.0;
            }
            $nilai = $row['nilai_hutang'] === null ? null : (float) $row['nilai_hutang'];
            if ($nilai === null || $nilai <= 0) {
                $catatan[] = 'nilai hutang file ' . ($row['nilai_hutang'] === null ? 'kosong' : (string) $row['nilai_hutang']);
                $nilai = 0.01;
            }

            if (!empty($catatan)) {
                $pesan = trim($pesan . ($pesan !== '' ? '; ' : '') . 'NILAI FILE ASLI: ' . implode('; ', $catatan));
            }

            $meta[$rowNo] = array('status' => $status, 'message' => $pesan);

            $staging[] = array(
                'batch_id' => $batchId,
                'row_no' => $rowNo,
                'source_ref' => substr($ref, 0, 50),
                'kdsupplier' => $kdsupplier,
                'nsupplier' => substr((string) $row['nsupplier'], 0, 250),
                'docdate' => $docdate,
                'duedate' => $duedate,
                'currcode' => $row['currcode'] !== '' ? substr((string) $row['currcode'], 0, 10) : 'IDR',
                'kurs' => $kurs,
                'nilai_hutang' => $nilai,
                'coa_hutang' => substr((string) $row['coa_hutang'], 0, 30),
                'nmcoa_hutang' => substr((string) $row['nmcoa_hutang'], 0, 250),
                'coa_lawan' => substr((string) $row['coa_lawan'], 0, 30),
                'nmcoa_lawan' => substr((string) $row['nmcoa_lawan'], 0, 250),
                'remarks' => $row['remarks'],
                'docno' => $docnoJurnal,
                'import_status' => $status,
                'validation_message' => $pesan !== '' ? $pesan : null,
                'journal_status' => 'PENDING',
                'inputby' => $nama,
                'inputdate' => $now,
            );
        }

        $db = $this->db;
        $db->transBegin();

        try {
            $this->hutangImportPurgeStaging(trim((string) ($sebelum['batch_id'] ?? '')));

            foreach (array_chunk($staging, 100) as $chunk) {
                $db->table('sc_im.ap_opening_hutang')->insertBatch($chunk);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportHutang gagal menyimpan staging: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $this->hutangImportDbMessage($e));
        }

        // Minta basis data memvalidasi struktur baris staging (prosedur sc_im),
        // lalu kembalikan status 'E' hasil validasi PHP: prosedur database hanya
        // memeriksa struktur sehingga temuan master supplier / COA / duplikat /
        // periode tutup harus tetap menandai baris sebagai error.
        $tolak = array();
        try {
            $db->query('CALL sc_im.sp_ap_opening_validate(?)', array($batchId));

            foreach ($meta as $rowNo => $m) {
                if ($m['status'] !== 'E') {
                    continue;
                }

                $db->table('sc_im.ap_opening_hutang')
                    ->where('batch_id', $batchId)
                    ->where('row_no', $rowNo)
                    ->update(array(
                        'import_status' => 'E',
                        'validation_message' => $m['message'] !== '' ? $m['message'] : null,
                        'updatedate' => date('Y-m-d H:i:s'),
                    ));
            }

            // Pesan 'VALIDASI OK' dari view database tidak perlu ditampilkan
            // pada kolom keterangan kroscek untuk baris yang siap dibukukan.
            $db->table('sc_im.ap_opening_hutang')
                ->where('batch_id', $batchId)
                ->where('import_status', 'V')
                ->where('validation_message', 'VALIDASI OK')
                ->update(array(
                    'validation_message' => null,
                    'updatedate' => date('Y-m-d H:i:s'),
                ));

            $tolak = $db->query(
                "SELECT row_no, kdsupplier, source_ref, validation_message
                   FROM sc_im.ap_opening_hutang
                  WHERE batch_id = ?
                    AND import_status = 'E'
                  ORDER BY idurut",
                array($batchId)
            )->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportHutang gagal menjalankan validasi staging: {pesan}', array('pesan' => $e->getMessage()));
        }

        $this->session->set('hutang_import_batch', array(
            'batch_id' => $batchId,
            'file' => $fileName,
            'baris' => count($staging),
            'uploaded' => $now,
            'user' => $nama,
            'docno' => $docnoJurnal,
        ));

        if (!empty($tolak)) {
            $pesan = array();
            foreach ($tolak as $baris) {
                $refTampil = $this->hutangImportDisplayRef((string) $baris['source_ref']);
                if ($refTampil === '') {
                    $refTampil = 'tanpa no bukti';
                }
                $pesan[] = 'Baris ' . (int) $baris['row_no'] . ' (' . trim((string) $baris['kdsupplier']) . ' / ' . $refTampil . '): ' . trim((string) $baris['validation_message']);
            }

            return redirect()->to($redirect)
                ->with('error', 'Upload tersimpan di staging, namun ' . count($tolak) . ' baris ditolak validasi basis data. Perbaiki file lalu unggah ulang.')
                ->with('hutang_import_errors', $pesan);
        }

        return redirect()->to($redirect)->with(
            'success',
            'Upload berhasil: ' . count($staging) . ' dokumen hutang masuk staging. Periksa hasil kroscek sebelum simpan final.'
        );
    }

    /* -----------------------------------------------------------------
       BAGIAN 6 - SIMPAN FINAL KE DAFTAR HUTANG & BATALKAN STAGING
       ----------------------------------------------------------------- */

    /**
     * Posting seluruh baris staging yang valid menjadi dokumen saldo awal
     * hutang (sc_trx.ap_hd) sekaligus jurnal saldo awal (journal_type OPENAP
     * pada sc_trx.transaction_dt) melalui prosedur sc_im.sp_ap_opening_to_ap.
     *
     * Prosedur mewajibkan tepat satu nomor bukti jurnal per batch
     * (sc_im.ap_opening_hutang.docno, maksimal 20 karakter) dan menolak
     * nomor bukti yang sudah dipakai transaksi lain. Nomor bukti diisi
     * manual oleh pengguna, tidak dibuat otomatis oleh sistem.
     *
     * Baris staging tanpa COA lawan (sistem saldo awal) hanya dibukukan ke
     * sc_trx.ap_hd tanpa jurnal OPENAP (journal_status = SKIPPED_NO_LAWAN).
     */
    public function simpanImportHutang()
    {
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('arap/transaksi/import_hutang');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->hutangImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Daftar Hutang.');
        }

        $batchId = trim((string) ($this->hutangImportBatch()['batch_id'] ?? ''));
        if ($batchId === '') {
            return redirect()->to($redirect)->with('error', 'Tidak ada data staging aktif. Unggah file import terlebih dahulu.');
        }

        try {
            $stat = $this->db->query(
                "SELECT COUNT(*) AS total,
                        COALESCE(COUNT(*) FILTER (WHERE import_status = 'V'), 0) AS valid,
                        COALESCE(COUNT(*) FILTER (WHERE import_status = 'E'), 0) AS error,
                        COALESCE(COUNT(*) FILTER (WHERE import_status = 'I'), 0) AS imported
                   FROM sc_im.ap_opening_hutang
                  WHERE batch_id = ?",
                array($batchId)
            )->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'simpanImportHutang gagal membaca staging: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Data staging tidak dapat dibaca: ' . $this->hutangImportDbMessage($e));
        }

        $total = (int) ($stat['total'] ?? 0);
        $jmlValid = (int) ($stat['valid'] ?? 0);
        $jmlError = (int) ($stat['error'] ?? 0);
        $jmlImported = (int) ($stat['imported'] ?? 0);

        if ($total === 0) {
            $this->session->remove('hutang_import_batch');

            return redirect()->to($redirect)->with('error', 'Data staging batch ini sudah tidak tersedia. Silakan unggah ulang file template.');
        }

        if ($jmlError > 0) {
            $tolak = array();
            foreach ($this->db->query(
                "SELECT row_no, kdsupplier, source_ref, validation_message
                   FROM sc_im.ap_opening_hutang
                  WHERE batch_id = ?
                    AND import_status = 'E'
                  ORDER BY idurut",
                array($batchId)
            )->getResultArray() as $baris) {
                $refTampil = $this->hutangImportDisplayRef((string) $baris['source_ref']);
                if ($refTampil === '') {
                    $refTampil = 'tanpa no bukti';
                }
                $tolak[] = 'Baris ' . (int) $baris['row_no'] . ' (' . trim((string) $baris['kdsupplier']) . ' / ' . $refTampil . '): ' . trim((string) $baris['validation_message']);
            }

            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan: masih ada ' . $jmlError . ' baris tidak valid pada staging.')
                ->with('hutang_import_errors', $tolak);
        }

        if ($jmlValid === 0 && $jmlImported > 0) {
            return redirect()->to($redirect)->with('error', 'Seluruh baris batch ini sudah pernah dibukukan (' . $jmlImported . ' dokumen). Bersihkan staging untuk memulai import baru.');
        }
        if ($jmlValid === 0) {
            return redirect()->to($redirect)->with('error', 'Tidak ada baris valid yang dapat dibukukan pada batch ini.');
        }

        // Nomor bukti jurnal saldo awal (OPENAP). Nilai pada form simpan final
        // boleh mengoreksi nomor bukti saat unggah; bila dikosongkan, nomor
        // bukti yang tersimpan di staging dipakai kembali.
        $docnoJurnal = $this->hutangImportJournalDocno($this->request->getPost('docno_jurnal'));
        if ($docnoJurnal === '') {
            try {
                $docnoJurnal = trim((string) ($this->db->query(
                    "SELECT COALESCE(BTRIM(MAX(docno)), '') AS docno
                       FROM sc_im.ap_opening_hutang
                      WHERE batch_id = ?",
                    array($batchId)
                )->getRowArray()['docno'] ?? ''));
            } catch (\Throwable $e) {
                log_message('error', 'simpanImportHutang gagal membaca nomor bukti jurnal staging: {pesan}', array('pesan' => $e->getMessage()));
            }
        }

        $docnoError = $this->hutangImportJournalDocnoError($docnoJurnal);
        if ($docnoError !== '') {
            return redirect()->to($redirect)->with('error', $docnoError);
        }
        if ($this->hutangImportJournalDocnoUsed($docnoJurnal, $batchId)) {
            return redirect()->to($redirect)
                ->with('error', 'Nomor bukti jurnal ' . $docnoJurnal . ' sudah dipakai transaksi lain. Gunakan nomor bukti jurnal yang berbeda.');
        }

        // Satu transaksi database: simpan nomor bukti jurnal ke staging,
        // posting sc_trx.ap_hd + sc_trx.transaction_dt (OPENAP) lewat prosedur,
        // lalu bersihkan staging batch. Bila prosedur gagal seluruh perubahan
        // dibatalkan sehingga tidak ada AP/jurnal setengah jadi.
        $db = $this->db;
        $db->transBegin();

        try {
            $db->table('sc_im.ap_opening_hutang')
                ->where('batch_id', $batchId)
                ->update(array(
                    'docno' => $docnoJurnal,
                    'updatedate' => date('Y-m-d H:i:s'),
                ));

            $db->query('CALL sc_im.sp_ap_opening_to_ap(?, ?)', array($batchId, substr($nama, 0, 50)));

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Prosedur posting saldo awal hutang gagal dijalankan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanImportHutang gagal posting AP/jurnal saldo awal: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Simpan final dibatalkan: ' . $this->hutangImportDbMessage($e));
        }

        $jmlMasuk = 0;
        $jmlSisa = 0;
        $jmlJurnal = 0;
        $jmlTanpaLawan = 0;
        $totalDebet = 0.0;
        $totalKredit = 0.0;
        try {
            $jmlMasuk = (int) ($this->db->query(
                "SELECT COUNT(*) AS c FROM sc_im.ap_opening_hutang WHERE batch_id = ? AND import_status = 'I'",
                array($batchId)
            )->getRowArray()['c'] ?? 0);
            $jmlSisa = (int) ($this->db->query(
                "SELECT COUNT(*) AS c FROM sc_im.ap_opening_hutang WHERE batch_id = ? AND import_status <> 'I'",
                array($batchId)
            )->getRowArray()['c'] ?? 0);

            // Saldo awal: baris tanpa COA lawan hanya dibukukan sebagai dokumen
            // hutang (sc_trx.ap_hd) tanpa jurnal OPENAP.
            $lawan = $this->db->query(
                "SELECT COALESCE(COUNT(*) FILTER (WHERE BTRIM(COALESCE(coa_lawan, '')) = ''), 0) AS tanpa_lawan
                   FROM sc_im.ap_opening_hutang
                  WHERE batch_id = ?
                    AND import_status = 'I'",
                array($batchId)
            )->getRowArray();
            $jmlTanpaLawan = (int) ($lawan['tanpa_lawan'] ?? 0);

            $jurnal = $this->db->query(
                "SELECT COUNT(*) AS baris,
                        COALESCE(SUM(debet), 0) AS debet,
                        COALESCE(SUM(kredit), 0) AS kredit
                   FROM sc_trx.transaction_dt
                  WHERE BTRIM(docno) = ?
                    AND doctype = 'OPENAP'
                    AND journal_type = 'OPENAP'
                    AND source_table = 'sc_im.ap_opening_hutang'",
                array($docnoJurnal)
            )->getRowArray();
            $jmlJurnal = (int) ($jurnal['baris'] ?? 0);
            $totalDebet = (float) ($jurnal['debet'] ?? 0);
            $totalKredit = (float) ($jurnal['kredit'] ?? 0);
        } catch (\Throwable $e) {
            log_message('error', 'simpanImportHutang gagal menghitung hasil posting: {pesan}', array('pesan' => $e->getMessage()));
        }

        $this->hutangImportPurgeStaging($batchId);
        $this->session->remove('hutang_import_batch');

        if ($jmlMasuk === 0) {
            return redirect()->to($redirect)->with('error', 'Tidak ada dokumen yang berhasil dibukukan. Kemungkinan nomor dokumen sudah ada di Daftar Hutang.');
        }

        $catatanTanpaLawan = ($jmlTanpaLawan > 0)
            ? ' ' . $jmlTanpaLawan . ' dokumen tanpa COA lawan hanya dibukukan ke Daftar Hutang (tanpa jurnal OPENAP).'
            : '';

        if ($jmlJurnal > 0) {
            $pesanJurnal = ' Jurnal saldo awal OPENAP No. ' . $docnoJurnal . ' terposting ' . $jmlJurnal . ' baris (debet Rp '
                . number_format($totalDebet, 2, ',', '.') . ' / kredit Rp ' . number_format($totalKredit, 2, ',', '.') . ').' . $catatanTanpaLawan;
        } elseif ($jmlTanpaLawan > 0 && $jmlTanpaLawan === $jmlMasuk) {
            $pesanJurnal = ' Seluruh dokumen tanpa COA lawan sehingga tidak ada jurnal OPENAP yang dibentuk (hanya dokumen hutang di sc_trx.ap_hd).';
        } else {
            $pesanJurnal = ' Jurnal saldo awal OPENAP No. ' . $docnoJurnal . ' tidak terdeteksi pada sc_trx.transaction_dt; periksa prosedur sc_im.sp_ap_opening_to_ap.';
        }

        if ($jmlSisa > 0) {
            return redirect()->to($redirect)->with(
                'success',
                $jmlMasuk . ' dokumen saldo awal hutang berhasil diproses (AP status A, jurnal OPENAP untuk baris ber-COA lawan). ' . $jmlSisa . ' baris dilewati karena nomor dokumen dan jurnalnya sudah ada di Daftar Hutang.' . $pesanJurnal
            );
        }

        return redirect()->to($redirect)->with(
            'success',
            $jmlMasuk . ' dokumen saldo awal hutang berhasil diproses (AP status A, jurnal OPENAP untuk baris ber-COA lawan).' . $pesanJurnal
        );
    }

    /**
     * Batalkan import saldo awal hutang: baris staging yang belum dibukukan
     * dihapus dan batch aktif pada session dilepas.
     */
    public function bersihkanImportHutang()
    {
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('arap/transaksi/import_hutang');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->hutangImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Daftar Hutang.');
        }

        $batchId = trim((string) ($this->hutangImportBatch()['batch_id'] ?? ''));
        if ($batchId === '') {
            return redirect()->to($redirect)->with('error', 'Tidak ada data staging yang dapat dibatalkan.');
        }

        try {
            $this->db->table('sc_im.ap_opening_hutang')
                ->where('batch_id', $batchId)
                ->whereIn('import_status', array('P', 'V', 'E'))
                ->delete();
        } catch (\Throwable $e) {
            log_message('error', 'bersihkanImportHutang gagal menghapus staging: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Staging gagal dibersihkan: ' . $this->hutangImportDbMessage($e));
        }

        $this->session->remove('hutang_import_batch');

        return redirect()->to($redirect)->with('success', 'Import saldo awal hutang dibatalkan. Data staging batch tersebut sudah dibersihkan.');
    }

    /* =====================================================================
       DAFTAR PIUTANG (AR OUTSTANDING) - MENU I.L.A.4
       Sumber data: sc_trx.ar_hd + sc_trx.ar_allocation (READ ONLY).
       Piutang invoice penjualan ditarik otomatis saat halaman dibuka
       (sc_trx.fn_ar_sync_penjualan, idempotent); saldo awal piutang
       diinput melalui menu Import Data (source_doctype OPENING_AR).
       ===================================================================== */
    public function daftar_piutang()
    {
        $data['title'] = "Daftar Piutang";

        /* CODE UNTUK VERSI */
        $nama = trim($this->session->get('nama'));
        $kodemenu = 'I.L.A.4'; $versirelease = 'I.L.A.4/01'; $releasedate = date('2026-12-17 00:00:00');
        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu; $data['version'] = $versidb;
        /* END CODE UNTUK VERSI */

        $paramerror = " and userid='$nama' and modul='I.L.A.4'";
        $dtlerror = $this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err = $this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if (isset($dtlerror['description'])) { $errordesc = trim($dtlerror['description']); } else { $errordesc = ''; }
        if (isset($dtlerror['nomorakhir1'])) { $nomorakhir1 = trim($dtlerror['nomorakhir1']); } else { $nomorakhir1 = ''; }
        if (isset($dtlerror['errorcode'])) { $errorcode = trim($dtlerror['errorcode']); } else { $errorcode = ''; }

        if ($count_err > 0 and $errordesc <> '') {
            if ($dtlerror['errorcode'] == 0) {
                $data['message'] = "<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message'] = "<div class='alert alert-info'>$errordesc</div>";
            }
        } else {
            if ($errorcode == '0') {
                $data['message'] = "<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message'] = "";
            }
        }

        $data['showUnfinish'] = '';

        /* Tarik invoice penjualan (FINAL/PRINTED/APPROVED) ke sc_trx.ar_hd
           setiap halaman dibuka. Fungsi idempotent (ON CONFLICT
           source_doctype+source_docno), jadi piutang tidak pernah dobel. */
        $data['sync_state'] = $this->_sync_ar_penjualan_on_open();

        $kmenu = 'I.L.A.4';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);

        return $this->template->render('arap/v_list_daftar_piutang', $data);
    }

    /**
     * Panggil sc_trx.fn_ar_sync_penjualan() SETIAP kali halaman Daftar
     * Piutang dibuka.
     *
     * - Tanpa throttle: pemanggilan tidak dibatasi per session.
     * - Idempotent: INSERT ... ON CONFLICT (source_doctype, source_docno)
     *   + advisory lock => tidak ada baris piutang ganda walau berulang.
     *
     * @return string ok|pending|error
     */
    private function _sync_ar_penjualan_on_open()
    {
        try {
            $this->m_arap->call_ar_sync_penjualan();

            /* Masih ada invoice final/approved yang belum menjadi piutang =>
               kemungkinan patch SQL (status 'A') belum diterapkan. */
            if ($this->m_arap->count_ar_sync_pending() > 0) {
                return 'pending';
            }

            return 'ok';
        } catch (\Throwable $e) {
            log_message('error', 'fn_ar_sync_penjualan: {message}', array('message' => $e->getMessage()));

            return 'error';
        }
    }

    /**
     * Filter Daftar Piutang dari form filter.
     */
    private function _daftar_piutang_filter()
    {
        $tglrange = trim((string) $this->request->getPost('tglrange'));
        $tglAwal  = '';
        $tglAkhir = '';

        if ($tglrange !== '') {
            $parts = array_map('trim', explode(' - ', $tglrange));
            if (count($parts) === 2) {
                $d1 = \DateTime::createFromFormat('d-m-Y', $parts[0]);
                $d2 = \DateTime::createFromFormat('d-m-Y', $parts[1]);
                if ($d1 && $d2) {
                    $tglAwal  = $d1->format('Y-m-d');
                    $tglAkhir = $d2->format('Y-m-d');
                }
            }
        }

        if ($tglAwal !== '' && $tglAkhir !== '' && $tglAwal > $tglAkhir) {
            $tmp      = $tglAwal;
            $tglAwal  = $tglAkhir;
            $tglAkhir = $tmp;
        }

        $status = strtoupper(trim((string) $this->request->getPost('status')));
        if (!in_array($status, array('OPEN', 'PARTIAL', 'OVERDUE', 'PAID', 'VOID', 'ALL'), true)) {
            $status = 'ALL';
        }

        /* Piutang PAID/VOID disembunyikan secara default; tampil bila dicentang
           "Tampilkan yang sudah lunas / VOID" atau difilter Status. */
        $showPaid = strtolower(trim((string) $this->request->getPost('show_paid')));
        $hidePaid = !in_array($showPaid, array('1', 'true', 'on', 'yes'), true);

        return array(
            'tgl_awal'    => $tglAwal,
            'tgl_akhir'   => $tglAkhir,
            'customer'    => trim((string) $this->request->getPost('customer')),
            'status'      => $status,
            'hide_paid'   => $hidePaid,
            'col_filters' => $this->_daftar_piutang_col_filters(),
        );
    }

    /**
     * Filter kolom ala Excel (JSON: {"kolom":["nilai", ...]}).
     * Kolom divalidasi terhadap whitelist milik model.
     */
    private function _daftar_piutang_col_filters()
    {
        $raw = $this->request->getPost('colfilters');

        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        if (!is_array($raw)) {
            return array();
        }

        $allowed = array_keys($this->m_arap->ar_outstanding_col_filter_columns());
        $result  = array();

        foreach ($raw as $col => $values) {
            if (!in_array($col, $allowed, true) || !is_array($values)) {
                continue;
            }

            $clean = array();
            foreach ($values as $value) {
                if (is_scalar($value)) {
                    $clean[] = (string) $value;
                }
            }

            $clean = array_values(array_unique($clean));
            if (!empty($clean)) {
                $result[$col] = $clean;
            }
        }

        return $result;
    }

    /**
     * Nilai DISTINCT satu kolom untuk dropdown filter header (maks 500).
     */
    public function filter_options_daftar_piutang()
    {
        $column = trim((string) $this->request->getPost('column'));
        $filter = $this->_daftar_piutang_filter();

        /* Opsi dropdown filter harus tetap memuat PAID/VOID walaupun daftar
           menyembunyikan piutang lunas secara default. */
        unset($filter['hide_paid']);

        if (isset($filter['col_filters'][$column])) {
            unset($filter['col_filters'][$column]);
        }

        try {
            $result = $this->m_arap->q_ar_outstanding_distinct($filter, $column);
        } catch (\Throwable $e) {
            log_message('error', 'filter_options_daftar_piutang: {message}', array('message' => $e->getMessage()));

            return $this->response->setJSON(array(
                'status'  => 'error',
                'message' => 'Gagal memuat pilihan filter.',
            ));
        }

        return $this->response->setJSON(array(
            'status'    => 'ok',
            'column'    => $column,
            'options'   => $result['options'],
            'truncated' => $result['truncated'],
        ));
    }

    /**
     * Data server-side untuk tabel Daftar Piutang.
     */
    public function list_daftar_piutang()
    {
        $draw   = (int) ($this->request->getPost('draw') ?? 0);
        $start  = max(0, (int) ($this->request->getPost('start') ?? 0));
        $length = (int) ($this->request->getPost('length') ?? 10);

        $searchPost = $this->request->getPost('search');
        $search = is_array($searchPost) ? trim((string) ($searchPost['value'] ?? '')) : '';

        $orderPost   = $this->request->getPost('order');
        $orderColumn = is_array($orderPost) ? (int) ($orderPost[0]['column'] ?? 3) : 3;
        $orderDir    = is_array($orderPost) ? (string) ($orderPost[0]['dir'] ?? 'asc') : 'asc';

        $columnMap = array(
            2  => 'source_docno',
            3  => 'docdate',
            4  => 'duedate',
            5  => 'kdcustomer',
            6  => 'ncustomer',
            7  => 'currcode',
            8  => 'nilai_piutang',
            9  => 'total_bayar',
            10 => 'outstanding',
            11 => 'aging_days',
            12 => 'payment_status',
        );
        $orderBy = $columnMap[$orderColumn] ?? 'docdate';

        try {
            $filter = $this->_daftar_piutang_filter();
            $list = $this->m_arap->q_ar_outstanding(
                $filter,
                $search,
                $orderBy,
                $orderDir,
                $length === -1 ? null : $length,
                $start
            );

            $data = array();
            $no = $start;
            foreach ($list->getResult() as $lm) {
                $no++;
                $row = array();

                $docdate = !empty($lm->docdate) ? date('d-m-Y', strtotime($lm->docdate)) : '';
                $duedate = !empty($lm->duedate) ? date('d-m-Y', strtotime($lm->duedate)) : '';

                $statusLabel = strtoupper(trim((string) $lm->payment_status));
                $statusClass = 'secondary';
                if ($statusLabel === 'OPEN') { $statusClass = 'info'; }
                elseif ($statusLabel === 'PARTIAL') { $statusClass = 'warning'; }
                elseif ($statusLabel === 'OVERDUE') { $statusClass = 'danger'; }
                elseif ($statusLabel === 'PAID') { $statusClass = 'success'; }
                elseif ($statusLabel === 'VOID') { $statusClass = 'dark'; }

                $docno = htmlspecialchars(trim((string) $lm->source_docno), ENT_QUOTES, 'UTF-8');

                $row[] = $no;
                $row[] = '<button type="button" class="btn btn-sm btn-outline-primary btn-detail-piutang"'
                    . ' data-docno="' . $docno . '"'
                    . ' title="Detail jurnal piutang"><i class="fa fa-list-alt"></i></button>';
                $row[] = $docno;
                $row[] = $docdate;
                $row[] = $duedate;
                $row[] = htmlspecialchars(trim((string) $lm->kdcustomer), ENT_QUOTES, 'UTF-8');
                $row[] = htmlspecialchars(trim((string) $lm->ncustomer), ENT_QUOTES, 'UTF-8');
                $row[] = htmlspecialchars(trim((string) $lm->currcode), ENT_QUOTES, 'UTF-8');
                $row[] = '<div class="ratakanan">' . number_format((float) $lm->nilai_piutang, 2, '.', ',') . '</div>';
                $row[] = '<div class="ratakanan">' . number_format((float) $lm->total_bayar, 2, '.', ',') . '</div>';
                $row[] = '<div class="ratakanan text-bold">' . number_format((float) $lm->outstanding, 2, '.', ',') . '</div>';
                $row[] = '<div class="ratakanan">' . number_format((float) $lm->aging_days, 0, '.', ',') . '</div>';
                $row[] = '<span class="badge bg-' . $statusClass . '">' . $statusLabel . '</span>';

                /* Bukti pelunasan: nomor penerimaan terakhir + tanggal + kas/bank */
                $buktiLast = trim((string) ($lm->bukti_bayar_last ?? ''));
                $jmlBukti  = (int) ($lm->jml_bukti_bayar ?? 0);
                $nmKas     = trim((string) ($lm->nm_prkkas_bayar ?? ''));
                $tglBayar  = !empty($lm->tgl_bayar_last) ? date('d-m-Y', strtotime((string) $lm->tgl_bayar_last)) : '';

                if ($buktiLast !== '') {
                    $cell = '<span class="fw-semibold">' . htmlspecialchars($buktiLast, ENT_QUOTES, 'UTF-8') . '</span>';
                    if ($tglBayar !== '') {
                        $cell .= ' <span class="text-muted">(' . $tglBayar . ')</span>';
                    }
                    if ($nmKas !== '') {
                        $cell .= '<br><small class="text-muted">' . htmlspecialchars($nmKas, ENT_QUOTES, 'UTF-8') . '</small>';
                    }
                    if ($jmlBukti > 1) {
                        $cell .= ' <span class="badge bg-secondary" title="'
                            . htmlspecialchars(trim((string) ($lm->daftar_bukti_bayar ?? '')), ENT_QUOTES, 'UTF-8')
                            . '">' . $jmlBukti . ' bukti</span>';
                    }
                } else {
                    $cell = '<span class="text-muted">-</span>';
                }

                $row[] = $cell;

                $data[] = $row;
            }

            $output = array(
                'draw'            => $draw,
                'recordsTotal'    => $this->m_arap->q_ar_outstanding_count($filter, ''),
                'recordsFiltered' => $this->m_arap->q_ar_outstanding_count($filter, $search),
                'data'            => $data,
                'summary_total'   => $this->m_arap->q_ar_outstanding_summary_total($filter, $search),
            );
        } catch (\Throwable $e) {
            $output = array(
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => array(),
                'summary_total'   => array(),
                'error'           => 'Gagal memuat Daftar Piutang: ' . $e->getMessage(),
            );

            log_message('error', 'list_daftar_piutang: {message}', array('message' => $e->getMessage()));
        }

        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Detail satu dokumen Daftar Piutang: ringkasan piutang, riwayat pelunasan
     * penerimaan kas/bank (sc_trx.ar_allocation + penerimaankb), rincian COA
     * pembayaran, jurnal pembayaran (jurnal_hd/jurnal_dt), dan jurnal piutang
     * (sc_trx.transaction_dt). Read-only.
     */
    public function detail_daftar_piutang()
    {
        $docno = trim((string) $this->request->getPost('docno'));

        if ($docno === '') {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Dokumen tidak dipilih.',
            ));
        }

        $fmt = static function ($value) {
            return number_format((float) $value, 2, '.', ',');
        };

        try {
            $header         = $this->m_arap->q_ar_outstanding_by_doc($docno);
            $journal        = $this->m_arap->q_ar_journal($docno);
            $payments       = $this->m_arap->q_ar_payment_list($docno);
            $paymentLines   = $this->m_arap->q_ar_payment_lines($docno);
            $paymentJournal = $this->m_arap->q_ar_payment_journal($docno);
        } catch (\Throwable $e) {
            log_message('error', 'detail_daftar_piutang: {message}', array('message' => $e->getMessage()));

            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Gagal memuat detail: ' . $e->getMessage(),
            ));
        }

        if (empty($header) && empty($journal) && empty($payments)) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Dokumen ' . $docno . ' tidak ditemukan pada data piutang.',
            ));
        }

        $fmtDate = static function ($value) {
            return !empty($value) ? date('d-m-Y', strtotime((string) $value)) : '';
        };

        $h = is_array($header) ? $header : array();

        $outHeader = array(
            'source_doctype'     => (string) ($h['source_doctype'] ?? ''),
            'source_docno'       => (string) ($h['source_docno'] ?? $docno),
            'kdcustomer'         => (string) ($h['kdcustomer'] ?? ''),
            'ncustomer'          => (string) ($h['ncustomer'] ?? ''),
            'docdate'            => $fmtDate($h['docdate'] ?? ''),
            'duedate'            => $fmtDate($h['duedate'] ?? ''),
            'currcode'           => (string) ($h['currcode'] ?? ''),
            'kurs'               => $fmt($h['kurs'] ?? 0),
            'nilai_piutang'      => $fmt($h['nilai_piutang'] ?? 0),
            'total_bayar'        => $fmt($h['total_bayar'] ?? 0),
            'outstanding'        => $fmt($h['outstanding'] ?? 0),
            'aging_days'         => (int) ($h['aging_days'] ?? 0),
            'payment_status'     => strtoupper(trim((string) ($h['payment_status'] ?? ''))),
            'jml_bukti_bayar'    => (int) ($h['jml_bukti_bayar'] ?? 0),
            'daftar_bukti_bayar' => (string) ($h['daftar_bukti_bayar'] ?? ''),
            'bukti_bayar_last'   => (string) ($h['bukti_bayar_last'] ?? ''),
            'tgl_bayar_last'     => $fmtDate($h['tgl_bayar_last'] ?? ''),
            'prkkas_bayar'       => (string) ($h['prkkas_bayar'] ?? ''),
            'nm_prkkas_bayar'    => (string) ($h['nm_prkkas_bayar'] ?? ''),
        );

        /* Riwayat penerimaan kas/bank yang melunasi piutang ini */
        $outPayments = array();
        foreach ($payments as $p) {
            $outPayments[] = array(
                'bukti'       => (string) ($p['bukti'] ?? ''),
                'tgl_bayar'   => $fmtDate($p['tgl_bayar'] ?? ''),
                'prkkas'      => (string) ($p['prkkas'] ?? ''),
                'nm_prkkas'   => (string) ($p['nm_prkkas'] ?? ''),
                'keterangan'  => (string) ($p['keterangan'] ?? ''),
                'status'      => strtoupper(trim((string) ($p['status'] ?? ''))),
                'nilai_bayar' => $fmt($p['nilai_bayar'] ?? 0),
                'jml_baris'   => (int) ($p['jml_baris'] ?? 0),
            );
        }

        /* Rincian COA pada baris penerimaan kas/bank */
        $outPaymentLines = array();
        foreach ($paymentLines as $pl) {
            $dk = strtoupper(trim((string) ($pl['dk'] ?? '')));

            $outPaymentLines[] = array(
                'bukti'      => (string) ($pl['bukti'] ?? ''),
                'idcoa'      => (string) ($pl['idcoa'] ?? ''),
                'nmcoa'      => (string) ($pl['nmcoa'] ?? ''),
                'dk'         => $dk,
                'dk_label'   => $dk === 'K' ? 'Kredit' : 'Debet',
                'nilai'      => $fmt($pl['nilai'] ?? 0),
                'keterangan' => (string) ($pl['keterangan'] ?? ''),
            );
        }

        /* Jurnal pembayaran (jurnal_hd / jurnal_dt) milik penerimaan */
        $outPaymentJournal = array();
        foreach ($paymentJournal as $pj) {
            $outPaymentJournal[] = array(
                'bukti'        => (string) ($pj['bukti'] ?? ''),
                'trxdate'      => $fmtDate($pj['trxdate'] ?? ''),
                'journal_type' => (string) ($pj['journal_type'] ?? ''),
                'account_role' => (string) ($pj['account_role'] ?? ''),
                'idcoa'        => (string) ($pj['idcoa'] ?? ''),
                'nmcoa'        => (string) ($pj['nmcoa'] ?? ''),
                'debet'        => $fmt($pj['debet'] ?? 0),
                'kredit'       => $fmt($pj['kredit'] ?? 0),
                'keterangan'   => (string) ($pj['keterangan'] ?? ''),
            );
        }

        /* Jurnal piutang (transaction_dt): invoice penjualan / saldo awal AR */
        $outJournal = array();
        foreach ($journal as $j) {
            $outJournal[] = array(
                'line_no'    => (int) ($j['line_no'] ?? 0),
                'journal_type' => (string) ($j['journal_type'] ?? ''),
                'doctype'    => (string) ($j['doctype'] ?? ''),
                'docno'      => (string) ($j['docno'] ?? ''),
                'ref_docno'  => (string) ($j['ref_docno'] ?? ''),
                'idcoa'      => (string) ($j['idcoa'] ?? ''),
                'idbarang'   => (string) ($j['idbarang'] ?? ''),
                'namabarang' => (string) ($j['namabarang'] ?? ''),
                'keterangan' => (string) ($j['keterangan'] ?? ''),
                'qty'        => $fmt($j['qty'] ?? 0),
                'harga'      => $fmt($j['harga'] ?? 0),
                'nilai'      => $fmt($j['nilai'] ?? 0),
                'currcode'   => (string) ($j['currcode'] ?? ''),
                'kurs'       => $fmt($j['kurs'] ?? 0),
                'debet'      => $fmt($j['debet'] ?? 0),
                'kredit'     => $fmt($j['kredit'] ?? 0),
                'accounting' => (string) ($j['accounting_effect'] ?? ''),
            );
        }

        return $this->response->setJSON(array(
            'success'         => true,
            'docno'           => $docno,
            'header'          => $outHeader,
            'payments'        => $outPayments,
            'payment_lines'   => $outPaymentLines,
            'payment_journal' => $outPaymentJournal,
            'journal'         => $outJournal,
        ));
    }

    /* =====================================================================
       IMPORT SALDO AWAL PIUTANG (OPENING AR) - MENU I.L.A.4
       Alur: unggah file -> staging (sc_im.ar_opening_piutang) -> kroscek ->
       simpan final ke Daftar Piutang + jurnal OPENAR.
       ===================================================================== */

    /**
     * Halaman import saldo awal piutang: form unggah file, hasil kroscek
     * staging (dokumen bisa diklik untuk melihat rincian jurnal saldo awal),
     * tombol bersihkan staging dan tombol simpan final.
     */
    public function import_piutang()
    {
        $data['title'] = 'Import Saldo Awal Piutang';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu = 'I.L.A.4';
        $versirelease = 'I.L.A.4/01';
        $releasedate = date('2026-12-17 00:00:00');

        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows'];
        $data['y'] = $x['res'];
        $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version'] = $versidb;
        $data['nama'] = $nama;

        $data['dtl_akses'] = $this->piutangImportAccess();
        $data['canInput'] = $this->piutangImportCanInput();
        $data['batchInfo'] = $this->piutangImportBatch();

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

        $staging = $this->piutangImportStaging();
        $flashErrors = $this->session->getFlashdata('piutang_import_errors');

        // Nomor bukti jurnal saldo awal (OPENAR): dari session batch, atau dari
        // staging bila session lama belum menyimpannya.
        if (empty($data['batchInfo']['docno']) && !empty($staging['docno'])) {
            $data['batchInfo']['docno'] = $staging['docno'];
        }

        $data['docs'] = $staging['docs'];
        $data['summary'] = $staging['summary'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors) ? $flashErrors : $staging['errors'];
        $data['canSave'] = $staging['ok'] && $this->piutangImportCanInput();

        return $this->template->render('arap/v_import_piutang', $data);
    }

    /** Unduh template import saldo awal piutang (file statis di folder assets). */
    public function templateImportPiutang()
    {
        $fileName = 'template_import_saldo_awal_piutang.xlsx';
        $path = FCPATH . 'assets/files/template_import_jaccounting/' . $fileName;

        if (!is_file($path)) {
            log_message('error', 'Template import saldo awal piutang tidak ditemukan: {path}', array('path' => $path));

            return redirect()->to(base_url('arap/transaksi/import_piutang'))
                ->with('error', 'File template import tidak ditemukan pada server. Hubungi administrator.');
        }

        return $this->response->download($path, null, true)->setFileName($fileName);
    }

    /** Hak akses menu Daftar Piutang (I.L.A.4). */
    private function piutangImportAccess(): array
    {
        $role = trim((string) $this->session->get('roleid'));
        $row = $this->m_role->detail_user_akses($role, 'I.L.A.4')->getRowArray();

        return is_array($row) ? $row : array();
    }

    /** Hak input pada menu Daftar Piutang. */
    private function piutangImportCanInput(): bool
    {
        $akses = $this->piutangImportAccess();

        return isset($akses['a_input']) && trim((string) $akses['a_input']) === 't';
    }

    /** Informasi batch unggahan terakhir (disimpan di session). */
    private function piutangImportBatch(): array
    {
        $batch = $this->session->get('piutang_import_batch');

        return is_array($batch) ? $batch : array();
    }

    /**
     * Normalisasi nomor bukti jurnal saldo awal (journal_type OPENAR).
     *
     * Nomor bukti diisi manual oleh pengguna (tidak dibuat otomatis) dan
     * disimpan pada sc_im.ar_opening_piutang.docno (VARCHAR 20). Prosedur
     * sc_im.sp_ar_opening_validate menolak baris tanpa nomor bukti, dan
     * sc_im.sp_ar_opening_post memakai nomor ini sebagai docno jurnal pada
     * sc_trx.transaction_dt (satu batch = satu nomor bukti jurnal).
     */
    private function piutangImportJournalDocno($value): string
    {
        $kode = strtoupper(trim((string) $value));
        $kode = (string) preg_replace('/\s+/', '-', $kode);

        return trim($kode, '-');
    }

    /** Pesan kesalahan format nomor bukti jurnal (string kosong bila valid). */
    private function piutangImportJournalDocnoError(string $docno): string
    {
        if ($docno === '') {
            return 'Nomor bukti jurnal saldo awal wajib diisi manual (maksimal 20 karakter).';
        }
        if (strlen($docno) > 20) {
            return 'Nomor bukti jurnal saldo awal maksimal 20 karakter (nomor yang diisi ' . strlen($docno) . ' karakter).';
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9._\-\/]*$/', $docno)) {
            return 'Nomor bukti jurnal saldo awal hanya boleh berisi huruf, angka, titik, garis miring, garis bawah, atau tanda hubung.';
        }

        return '';
    }

    /**
     * Apakah nomor bukti jurnal sudah dipakai transaksi lain?
     *
     * Jurnal OPENAR milik staging sc_im.ar_opening_piutang dikecualikan agar
     * proses simpan final dapat diulang setelah kegagalan. Pemeriksaan ini
     * menyalin aturan pada sc_im.sp_ar_opening_post sehingga pengguna
     * mendapat pesan yang jelas sebelum prosedur dijalankan.
     */
    private function piutangImportJournalDocnoUsed(string $docno): bool
    {
        if ($docno === '') {
            return false;
        }

        try {
            $row = $this->db->query(
                "SELECT COUNT(*) AS c
                   FROM sc_trx.transaction_dt t
                  WHERE BTRIM(t.docno) = ?
                    AND NOT (
                            t.doctype = 'OPENAR'
                        AND t.journal_type = 'OPENAR'
                        AND t.source_table = 'sc_im.ar_opening_piutang'
                    )",
                array($docno)
            )->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'piutangImportJournalDocnoUsed gagal membaca transaction_dt: {pesan}', array('pesan' => $e->getMessage()));

            return false;
        }

        return (int) ($row['c'] ?? 0) > 0;
    }

    /* -----------------------------------------------------------------
       BAGIAN 1 - KONTRAK KOLOM TEMPLATE & PEMBACAAN FILE
       ----------------------------------------------------------------- */

    /** Judul kolom template import saldo awal piutang. */
    private function piutangImportColumnMap(): array
    {
        return array(
            // Nomor referensi invoice lama (menjadi source_docno pada ar_hd).
            'NO REFERENSI INVOICE' => 'source_ref',
            'NO REFERENSI' => 'source_ref',
            'NO REF' => 'source_ref',
            'REFERENSI' => 'source_ref',
            'NOMOR REFERENSI' => 'source_ref',
            'NO INVOICE' => 'source_ref',
            'INVOICE' => 'source_ref',
            'NO BUKTI' => 'source_ref',
            'NO DOKUMEN' => 'source_ref',
            'NOMOR DOKUMEN' => 'source_ref',
            'DOCNO' => 'source_ref',
            'DOC NO' => 'source_ref',
            'KODE CUSTOMER' => 'kdcustomer',
            'KD CUSTOMER' => 'kdcustomer',
            'KODE PELANGGAN' => 'kdcustomer',
            'CUSTOMER' => 'kdcustomer',
            'NAMA CUSTOMER' => 'ncustomer',
            'NAMA PELANGGAN' => 'ncustomer',
            'TANGGAL DOKUMEN' => 'docdate',
            'TGL DOKUMEN' => 'docdate',
            'TANGGAL' => 'docdate',
            'TANGGAL INVOICE' => 'docdate',
            'JATUH TEMPO' => 'duedate',
            'TANGGAL JATUH TEMPO' => 'duedate',
            'TGL JATUH TEMPO' => 'duedate',
            'MATA UANG' => 'currcode',
            'CURRCODE' => 'currcode',
            'KURS' => 'kurs',
            'KURS NILAI TUKAR' => 'kurs',
            'NILAI TUKAR' => 'kurs',
            'NILAI PIUTANG' => 'nilai_piutang',
            'SALDO PIUTANG' => 'nilai_piutang',
            'NILAI' => 'nilai_piutang',
            'KODE COA PIUTANG' => 'coa_piutang',
            'COA PIUTANG' => 'coa_piutang',
            'AKUN PIUTANG' => 'coa_piutang',
            'NAMA COA PIUTANG' => 'nmcoa_piutang',
            'NAMA AKUN PIUTANG' => 'nmcoa_piutang',
            'KODE COA LAWAN' => 'coa_lawan',
            'COA LAWAN' => 'coa_lawan',
            'AKUN LAWAN' => 'coa_lawan',
            'COA SALDO AWAL' => 'coa_lawan',
            'NAMA COA LAWAN' => 'nmcoa_lawan',
            'NAMA AKUN LAWAN' => 'nmcoa_lawan',
            'KETERANGAN' => 'remarks',
            'CATATAN' => 'remarks',
            'REMARKS' => 'remarks',
        );
    }

    /** Normalkan judul kolom: huruf besar, tanpa simbol ganda. */
    private function piutangImportNormHeader($value): string
    {
        $v = strtoupper(trim((string) $value));
        $v = str_replace(array("\xc2\xa0", "\r", "\n", "\t"), ' ', $v);
        $v = preg_replace('/[^A-Z0-9 ]/', ' ', (string) $v);
        $v = preg_replace('/\s+/', ' ', (string) $v);

        return trim((string) $v);
    }

    /** Posisi bawaan kolom template (dipakai bila judul kolom tidak terbaca). */
    private function piutangImportDefaultPositions(): array
    {
        return array(
            'source_ref' => 0,
            'kdcustomer' => 1,
            'ncustomer' => 2,
            'docdate' => 3,
            'duedate' => 4,
            'currcode' => 5,
            'kurs' => 6,
            'nilai_piutang' => 7,
            'coa_piutang' => 8,
            'nmcoa_piutang' => 9,
            'coa_lawan' => 10,
            'nmcoa_lawan' => 11,
            'remarks' => 12,
        );
    }

    /** Apakah baris file ini baris judul kolom template? */
    private function piutangImportIsHeaderRow(array $judul): bool
    {
        $adaCustomer = in_array('KODE CUSTOMER', $judul, true) || in_array('KD CUSTOMER', $judul, true);
        $adaNilai = in_array('NILAI PIUTANG', $judul, true) || in_array('SALDO PIUTANG', $judul, true);

        return $adaCustomer && $adaNilai;
    }

    /** Petakan judul kolom file ke nama field internal. */
    private function piutangImportHeaderMap(array $cells): array
    {
        $spec = $this->piutangImportColumnMap();
        $map = array();
        $terpakai = array();

        foreach ($cells as $index => $cell) {
            $judul = $this->piutangImportNormHeader($cell);
            if ($judul === '' || !isset($spec[$judul])) {
                continue;
            }

            $key = $spec[$judul];
            if (!isset($map[$key])) {
                $map[$key] = (int) $index;
                $terpakai[] = (int) $index;
            }
        }

        foreach ($this->piutangImportDefaultPositions() as $key => $posisi) {
            if (isset($map[$key])) {
                continue;
            }
            while (in_array($posisi, $terpakai, true)) {
                $posisi++;
            }
            $map[$key] = $posisi;
            $terpakai[] = $posisi;
        }

        return $map;
    }

    /** Baca file import (xlsx / xls / csv) menjadi array baris tanpa kunci kolom. */
    private function piutangImportReadRows(string $path, string $ext): array
    {
        if ($ext === 'csv') {
            $rows = array();
            $handle = fopen($path, 'r');
            if ($handle === false) {
                return array();
            }
            $awal = (string) fgets($handle);
            $delimiter = (strpos($awal, ';') !== false && strpos($awal, ',') === false) ? ';' : ',';
            rewind($handle);
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = $data;
            }
            fclose($handle);

            return $rows;
        }

        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            throw new \RuntimeException('Library pembaca file Excel tidak tersedia pada server.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $cadangan = array();

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) {
                $cadangan = $rows;
            }

            foreach (array_slice($rows, 0, 10) as $row) {
                $judul = array();
                foreach ((array) $row as $cell) {
                    $judul[] = $this->piutangImportNormHeader($cell);
                }
                if ($this->piutangImportIsHeaderRow($judul)) {
                    return $rows;
                }
            }
        }

        return $cadangan;
    }

    /* -----------------------------------------------------------------
       BAGIAN 2 - PARSING BARIS FILE MENJADI DATA PIUTANG
       ----------------------------------------------------------------- */

    /** Ubah isi file menjadi baris data piutang siap divalidasi. */
    private function piutangImportParseRows(array $rows): array
    {
        $headerIndex = null;
        $headerCells = array();

        foreach ($rows as $index => $row) {
            $judul = array();
            foreach ((array) $row as $cell) {
                $judul[] = $this->piutangImportNormHeader($cell);
            }
            if ($this->piutangImportIsHeaderRow($judul)) {
                $headerIndex = $index;
                $headerCells = (array) $row;
                break;
            }
        }

        if ($headerIndex === null) {
            throw new \RuntimeException('Baris judul kolom tidak ditemukan. Gunakan file template import (kolom KODE CUSTOMER dan NILAI PIUTANG wajib ada).');
        }

        $map = $this->piutangImportHeaderMap($headerCells);
        $hasil = array();
        $total = count($rows);

        for ($index = $headerIndex + 1; $index < $total; $index++) {
            $row = (array) $rows[$index];
            if ($this->piutangImportRowEmpty($row, $map)) {
                continue;
            }

            $item = array(
                'row' => $index + 1,
                'source_ref' => $this->piutangImportRef($this->piutangImportCell($row, $map, 'source_ref')),
                'kdcustomer' => strtoupper($this->piutangImportCell($row, $map, 'kdcustomer')),
                'ncustomer' => $this->piutangImportCell($row, $map, 'ncustomer'),
                'docdate' => $this->piutangImportParseDate($this->piutangImportCell($row, $map, 'docdate')),
                'duedate' => $this->piutangImportParseDate($this->piutangImportCell($row, $map, 'duedate')),
                'currcode' => strtoupper($this->piutangImportCell($row, $map, 'currcode')),
                'kurs' => $this->piutangImportParseAmount($this->piutangImportCell($row, $map, 'kurs')),
                'nilai_piutang' => $this->piutangImportParseAmount($this->piutangImportCell($row, $map, 'nilai_piutang')),
                'coa_piutang' => strtoupper($this->piutangImportCell($row, $map, 'coa_piutang')),
                'nmcoa_piutang' => $this->piutangImportCell($row, $map, 'nmcoa_piutang'),
                'coa_lawan' => strtoupper($this->piutangImportCell($row, $map, 'coa_lawan')),
                'nmcoa_lawan' => $this->piutangImportCell($row, $map, 'nmcoa_lawan'),
                'remarks' => $this->piutangImportCell($row, $map, 'remarks'),
            );

            if ($item['remarks'] === '') {
                $item['remarks'] = 'Saldo awal piutang';
            }

            $hasil[] = $item;
        }

        return $hasil;
    }

    /** Ambil satu sel berdasarkan peta kolom. */
    private function piutangImportCell(array $row, array $map, string $key): string
    {
        if (!isset($map[$key])) {
            return '';
        }

        $value = $row[$map[$key]] ?? null;
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        return trim((string) $value);
    }

    /** Apakah baris file tidak berisi data? */
    private function piutangImportRowEmpty(array $row, array $map): bool
    {
        foreach (array_keys($this->piutangImportDefaultPositions()) as $key) {
            if ($this->piutangImportCell($row, $map, $key) !== '') {
                return false;
            }
        }

        return true;
    }

    /** Rapikan nomor referensi invoice lama agar sama dengan kunci dokumen. */
    private function piutangImportRef(string $value): string
    {
        $v = $this->piutangImportNormHeader($value);
        $v = str_replace(' ', '-', $v);
        $v = preg_replace('/-+/', '-', (string) $v);

        return trim((string) $v, '-');
    }

    /** Ubah nilai sel menjadi tanggal format Y-m-d (null bila tidak valid). */
    private function piutangImportParseDate($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^\d{8}$/', $raw) === 1) {
            $tanggal = \DateTime::createFromFormat('!Ymd', $raw);

            return $tanggal ? $tanggal->format('Y-m-d') : null;
        }

        if (is_numeric($raw)) {
            $serial = (float) $raw;
            if ($serial > 20000 && $serial < 80000 && class_exists('\PhpOffice\PhpSpreadsheet\Shared\Date')) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($serial)->format('Y-m-d');
                } catch (\Throwable $e) {
                    return null;
                }
            }

            return null;
        }

        $bersih = str_replace(array('.', '/', ' '), '-', $raw);
        $bersih = preg_replace('/-+/', '-', $bersih);

        foreach (array('d-m-Y', 'd-m-y', 'Y-m-d', 'm-d-Y') as $format) {
            $tanggal = \DateTime::createFromFormat('!' . $format, $bersih);
            if ($tanggal instanceof \DateTimeInterface) {
                return $tanggal->format('Y-m-d');
            }
        }

        $timestamp = strtotime($raw);

        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    /** Ubah nilai sel menjadi angka (mendukung format 1.234,56 dan 1,234.56). */
    private function piutangImportParseAmount($value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        $negatif = (strpos($raw, '(') !== false);
        $raw = preg_replace('/[^0-9,\.]/', '', $raw);
        if ($raw === '' || $raw === '.' || $raw === ',') {
            return null;
        }

        $koma = strrpos($raw, ',');
        $titik = strrpos($raw, '.');

        if ($koma !== false && $titik !== false) {
            if ($koma > $titik) {
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } else {
                $raw = str_replace(',', '', $raw);
            }
        } elseif ($koma !== false) {
            $desimal = strlen($raw) - $koma - 1;
            $raw = ($desimal === 3) ? str_replace(',', '', $raw) : str_replace(',', '.', $raw);
        }

        if (!is_numeric($raw)) {
            return null;
        }

        $angka = (float) $raw;

        return $negatif ? -1 * abs($angka) : $angka;
    }

    /* -----------------------------------------------------------------
       BAGIAN 3 - VALIDASI MASTER CUSTOMER, COA, PERIODE & DUPLIKASI
       ----------------------------------------------------------------- */

    /** Ambil referensi invoice lama yang sudah ada pada daftar piutang final. */
    private function piutangImportExistingRefs(array $refs): array
    {
        $refs = array_values(array_unique(array_filter(array_map('trim', $refs))));
        if (empty($refs)) {
            return array();
        }

        $in = implode(',', array_fill(0, count($refs), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(source_docno) AS ref
               FROM sc_trx.ar_hd
              WHERE source_doctype = 'OPENING_AR'
                AND UPPER(BTRIM(source_docno)) IN (" . $in . ")",
            array_map('strtoupper', $refs)
        )->getResultArray();

        $hasil = array();
        foreach ($rows as $row) {
            $hasil[] = (string) $row['ref'];
        }

        return $hasil;
    }

    /** Peta master customer: kode => data customer. */
    private function piutangImportCustomerMap(array $kodes): array
    {
        $kodes = array_values(array_unique(array_filter(array_map('trim', $kodes))));
        if (empty($kodes)) {
            return array();
        }

        $in = implode(',', array_fill(0, count($kodes), '?'));
        $rows = $this->db->query(
            "SELECT UPPER(BTRIM(kdcustomer)) AS kode,
                    BTRIM(nmcustomer) AS nama,
                    UPPER(BTRIM(COALESCE(status, ''))) AS status,
                    UPPER(BTRIM(COALESCE(blacklist, ''))) AS blacklist
               FROM sc_mst.customer
              WHERE UPPER(BTRIM(kdcustomer)) IN (" . $in . ")",
            array_map('strtoupper', $kodes)
        )->getResultArray();

        $peta = array();
        foreach ($rows as $row) {
            $peta[(string) $row['kode']] = $row;
        }

        return $peta;
    }

    /** Peta master COA: kode => data COA beserta jumlah anak akun. */
    private function piutangImportCoaMap(array $kodes): array
    {
        $kodes = array_values(array_unique(array_filter(array_map('trim', $kodes))));
        if (empty($kodes)) {
            return array();
        }

        $in = implode(',', array_fill(0, count($kodes), '?'));
        $rows = $this->db->query(
            "SELECT UPPER(BTRIM(c.idcoa)) AS kode,
                    BTRIM(c.nmcoa) AS nama,
                    (SELECT COUNT(*) FROM sc_mst.coa x WHERE BTRIM(x.induk) = BTRIM(c.idcoa)) AS jmlanak
               FROM sc_mst.coa c
              WHERE UPPER(BTRIM(c.idcoa)) IN (" . $in . ")",
            array_map('strtoupper', $kodes)
        )->getResultArray();

        $peta = array();
        foreach ($rows as $row) {
            $peta[(string) $row['kode']] = $row;
        }

        return $peta;
    }

    /** Daftar rentang periode yang sudah ditutup (closeperiod). */
    private function piutangImportClosedPeriods(): array
    {
        $rows = $this->db->query(
            "SELECT TO_CHAR(tanggal_mulai, 'YYYY-MM-DD') AS tanggal_mulai,
                    TO_CHAR(tanggal_akhir, 'YYYY-MM-DD') AS tanggal_akhir
               FROM sc_trx.closeperiod
              WHERE (
                        UPPER(BTRIM(COALESCE(status_closing, ''))) = 'CLOSED'
                     OR UPPER(BTRIM(COALESCE(flagproses, ''))) IN ('TUTUP', 'CLOSED')
                    )
                AND tanggal_mulai IS NOT NULL
                AND tanggal_akhir IS NOT NULL"
        )->getResultArray();

        return $rows;
    }

    /**
     * Kroscek baris hasil parsing terhadap master customer, master COA,
     * daftar piutang final, dan periode akuntansi yang sudah ditutup.
     */
    private function piutangImportValidate(array $items): array
    {
        $hasil = array(
            'rows' => array(),
            'errors' => array(),
            'summary' => array('total' => 0, 'valid' => 0, 'error' => 0, 'nilai' => 0),
            'ok' => false,
        );

        if (empty($items)) {
            $hasil['errors'][] = 'File tidak memuat baris data piutang yang dapat dibaca.';

            return $hasil;
        }

        $kodeCustomer = array();
        $kodeCoa = array();
        $refs = array();
        foreach ($items as $item) {
            $kodeCustomer[] = $item['kdcustomer'];
            $kodeCoa[] = $item['coa_piutang'];
            $kodeCoa[] = $item['coa_lawan'];
            $refs[] = $item['source_ref'];
        }

        $customer = $this->piutangImportCustomerMap($kodeCustomer);
        $coa = $this->piutangImportCoaMap($kodeCoa);
        $existing = array_map('strtoupper', $this->piutangImportExistingRefs($refs));
        $closed = $this->piutangImportClosedPeriods();

        $terpakai = array();
        $totalNilai = 0.0;
        $jmlValid = 0;
        $jmlError = 0;

        foreach ($items as $item) {
            $pesan = $this->piutangImportValidateRow($item, $customer, $coa, $existing, $closed, $terpakai);

            $item['validation_message'] = implode('; ', $pesan);
            $item['import_status'] = empty($pesan) ? 'V' : 'E';
            $item['nilai_rupiah'] = round((float) $item['nilai_piutang'] * (float) $item['kurs'], 2);

            if (empty($pesan)) {
                $jmlValid++;
                $totalNilai += (float) $item['nilai_piutang'];
            } else {
                $jmlError++;
                $hasil['errors'][] = 'Baris ' . $item['row'] . ' (' . $item['kdcustomer'] . ' / ' . $item['source_ref'] . '): ' . $item['validation_message'];
            }

            $hasil['rows'][] = $item;
        }

        $hasil['summary'] = array(
            'total' => count($items),
            'valid' => $jmlValid,
            'error' => $jmlError,
            'nilai' => $totalNilai,
        );
        $hasil['ok'] = ($jmlValid > 0 && $jmlError === 0);

        return $hasil;
    }

    /**
     * Validasi satu baris piutang. Nilai turunan (nama customer, mata uang,
     * kurs, nama COA) diisikan dari master bila pada file dikosongkan.
     */
    private function piutangImportValidateRow(array &$item, array $customer, array $coa, array $existing, array $closed, array &$terpakai): array
    {
        $pesan = array();

        if ($item['source_ref'] === '') {
            $pesan[] = 'NO REFERENSI INVOICE KOSONG';
        } elseif (strlen($item['source_ref']) > 50) {
            $pesan[] = 'NO REFERENSI INVOICE TERLALU PANJANG (MAKSIMAL 50 KARAKTER)';
        }
        if ($item['kdcustomer'] === '') {
            $pesan[] = 'KODE CUSTOMER KOSONG';
        }

        $dataCustomer = $customer[$item['kdcustomer']] ?? null;
        if ($item['kdcustomer'] !== '' && $dataCustomer === null) {
            $pesan[] = 'KODE CUSTOMER (' . $item['kdcustomer'] . ') TIDAK TERDAFTAR';
        } elseif (is_array($dataCustomer)) {
            if ($dataCustomer['status'] !== '' && $dataCustomer['status'] !== 'F') {
                $pesan[] = 'CUSTOMER TIDAK AKTIF';
            }
            if (in_array($dataCustomer['blacklist'], array('Y', 'YES', 'YA', '1', 'T'), true)) {
                $pesan[] = 'CUSTOMER BERSTATUS BLACKLIST';
            }
            if ($item['ncustomer'] === '') {
                $item['ncustomer'] = (string) $dataCustomer['nama'];
            }
        }

        if ($item['currcode'] === '') {
            $item['currcode'] = 'IDR';
        }

        if ($item['docdate'] === null) {
            $pesan[] = 'TANGGAL DOKUMEN TIDAK VALID';
        }
        if ($item['duedate'] === null) {
            $pesan[] = 'TANGGAL JATUH TEMPO TIDAK VALID';
        }
        if ($item['docdate'] !== null && $item['duedate'] !== null && $item['duedate'] < $item['docdate']) {
            $pesan[] = 'JATUH TEMPO LEBIH KECIL DARI TANGGAL DOKUMEN';
        }

        if ($item['kurs'] === null && $item['currcode'] === 'IDR') {
            $item['kurs'] = 1.0;
        }
        if ($item['kurs'] === null || $item['kurs'] <= 0) {
            $pesan[] = 'KURS HARUS LEBIH BESAR DARI NOL';
        }
        if ($item['nilai_piutang'] === null || $item['nilai_piutang'] <= 0) {
            $pesan[] = 'NILAI PIUTANG HARUS LEBIH BESAR DARI NOL';
        }

        foreach (array('coa_piutang' => 'COA PIUTANG', 'coa_lawan' => 'COA LAWAN') as $field => $label) {
            $kode = $item[$field];
            if ($kode === '') {
                $pesan[] = $label . ' KOSONG';
                continue;
            }

            $dataCoa = $coa[$kode] ?? null;
            if ($dataCoa === null) {
                $pesan[] = $label . ' (' . $kode . ') TIDAK TERDAFTAR';
                continue;
            }
            if ((int) $dataCoa['jmlanak'] > 0) {
                $pesan[] = $label . ' (' . $kode . ') BUKAN AKUN DETAIL';
                continue;
            }

            $fieldNama = ($field === 'coa_piutang') ? 'nmcoa_piutang' : 'nmcoa_lawan';
            if ($item[$fieldNama] === '') {
                $item[$fieldNama] = (string) $dataCoa['nama'];
            }
        }

        if ($item['coa_piutang'] !== '' && $item['coa_piutang'] === $item['coa_lawan']) {
            $pesan[] = 'COA PIUTANG DAN COA LAWAN TIDAK BOLEH SAMA';
        }

        $kunci = $item['kdcustomer'] . '|' . $this->piutangImportNormHeader($item['source_ref']);
        if (isset($terpakai[$kunci])) {
            $pesan[] = 'BARIS GANDA (CUSTOMER DAN NO REFERENSI SAMA)';
        }
        $terpakai[$kunci] = true;

        if (in_array(strtoupper($item['source_ref']), $existing, true)) {
            $pesan[] = 'DOKUMEN SUDAH ADA DI DAFTAR PIUTANG';
        }

        if ($item['docdate'] !== null) {
            foreach ($closed as $rentang) {
                if ($item['docdate'] >= $rentang['tanggal_mulai'] && $item['docdate'] <= $rentang['tanggal_akhir']) {
                    $pesan[] = 'PERIODE ' . substr($item['docdate'], 0, 7) . ' SUDAH DITUTUP';
                    break;
                }
            }
        }

        return $pesan;
    }

    /* -----------------------------------------------------------------
       BAGIAN 4 - BACAAN STAGING UNTUK KROSCEK DI LAYAR
       ----------------------------------------------------------------- */

    /**
     * Baca staging batch aktif lalu kelompokkan menjadi dokumen piutang
     * (satu dokumen = satu baris staging) beserta rincian jurnal saldo awal.
     */
    private function piutangImportStaging(): array
    {
        $hasil = array(
            'docs' => array(),
            'errors' => array(),
            'summary' => array('total' => 0, 'valid' => 0, 'error' => 0, 'nilai' => 0),
            'docno' => '',
            'ok' => false,
        );

        $batch = $this->piutangImportBatch();
        $batchId = trim((string) ($batch['batch_id'] ?? ''));
        if ($batchId === '') {
            return $hasil;
        }

        try {
            $rows = $this->db->query(
                "SELECT row_no, source_ref, kdcustomer, ncustomer, docdate, duedate,
                        currcode, kurs, nilai_piutang, coa_piutang, nmcoa_piutang,
                        coa_lawan, nmcoa_lawan, remarks, import_status,
                        validation_message, docno, journal_status, ar_uniqueid
                   FROM sc_im.ar_opening_piutang
                  WHERE batch_id = ?
                  ORDER BY row_no NULLS LAST, idurut",
                array($batchId)
            )->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'piutangImportStaging gagal membaca staging: {pesan}', array('pesan' => $e->getMessage()));
            $hasil['errors'][] = 'Data staging tidak dapat dibaca: ' . $this->piutangImportDbMessage($e);

            return $hasil;
        }

        if (empty($rows)) {
            return $hasil;
        }

        $total = 0;
        $nilai = 0.0;

        foreach ($rows as $row) {
            $status = strtoupper(trim((string) $row['import_status']));
            $ref = trim((string) $row['source_ref']);
            $tanpaBukti = strncmp($ref, 'TANPA-REF-', 10) === 0;
            if ($tanpaBukti) {
                $ref = '';
            }
            $kurs = (float) $row['kurs'];
            $nilaiPiutang = (float) $row['nilai_piutang'];
            $nilaiRupiah = round($nilaiPiutang * $kurs, 2);

            $total++;
            $nilai += $nilaiPiutang;

            if ($status === 'E') {
                $hasil['errors'][] = 'Baris ' . (int) $row['row_no'] . ' (' . trim((string) $row['kdcustomer']) . ' / ' . ($ref !== '' ? $ref : 'tanpa no referensi') . '): ' . trim((string) $row['validation_message']);
            }

            $hasil['docs'][] = array(
                'docno' => $ref,
                'row_no' => (int) $row['row_no'],
                'source_ref' => $ref,
                'kdcustomer' => trim((string) $row['kdcustomer']),
                'ncustomer' => trim((string) $row['ncustomer']),
                'docdate' => (string) $row['docdate'],
                'duedate' => (string) $row['duedate'],
                'currcode' => trim((string) $row['currcode']),
                'kurs' => $kurs,
                'nilai_piutang' => $nilaiPiutang,
                'nilai_rupiah' => $nilaiRupiah,
                'remarks' => trim((string) $row['remarks']),
                'status' => $status,
                'validation_message' => trim((string) $row['validation_message']),
                'jurnal_docno' => trim((string) $row['docno']),
                'journal_status' => trim((string) $row['journal_status']),
                'ar_uniqueid' => trim((string) $row['ar_uniqueid']),
                'details' => array(
                    array(
                        'dk' => 'D',
                        'coa' => trim((string) $row['coa_piutang']),
                        'nmcoa' => trim((string) $row['nmcoa_piutang']),
                        'nilai' => $nilaiRupiah,
                    ),
                    array(
                        'dk' => 'K',
                        'coa' => trim((string) $row['coa_lawan']),
                        'nmcoa' => trim((string) $row['nmcoa_lawan']),
                        'nilai' => $nilaiRupiah,
                    ),
                ),
            );
        }

        $jmlValid = 0;
        $jmlError = 0;
        $jurnalDocno = '';
        foreach ($hasil['docs'] as $doc) {
            if ($jurnalDocno === '' && $doc['jurnal_docno'] !== '') {
                $jurnalDocno = $doc['jurnal_docno'];
            }
            if ($doc['status'] === 'E') {
                $jmlError++;
            } elseif ($doc['status'] === 'V' || $doc['status'] === 'I') {
                $jmlValid++;
            }
        }

        $hasil['docno'] = $jurnalDocno;
        $hasil['summary'] = array(
            'total' => $total,
            'valid' => $jmlValid,
            'error' => $jmlError,
            'nilai' => $nilai,
        );
        $hasil['ok'] = ($jmlValid > 0 && $jmlError === 0);

        return $hasil;
    }

    /**
     * Hapus staging batch tertentu.
     *
     * Baris yang sudah dibukukan (import_status = 'I') sengaja DIPERTAHANKAN
     * sebagai jejak batch. Pembatalan manual menghapus staging lewat
     * bersihkanImportPiutang().
     */
    private function piutangImportPurgeStaging(string $batchId): void
    {
        if ($batchId === '') {
            return;
        }

        $this->db->table('sc_im.ar_opening_piutang')
            ->where('batch_id', $batchId)
            ->where('import_status !=', 'I')
            ->delete();
    }

    /** Ambil pesan inti dari exception database agar layar tidak menampilkan detail teknis. */
    private function piutangImportDbMessage(\Throwable $e): string
    {
        $pesan = $e->getMessage();

        if (preg_match('/ERROR:\s*(.+?)(?:\r?\n|$)/i', $pesan, $cocok)) {
            $pesan = trim($cocok[1]);
        }

        return trim($pesan);
    }

    /* -----------------------------------------------------------------
       BAGIAN 5 - UNGGAH FILE KE STAGING IMPORT
       ----------------------------------------------------------------- */

    /**
     * Unggah file, baca isi, validasi per baris, lalu simpan seluruh baris
     * (valid maupun error) ke staging sc_im.ar_opening_piutang untuk dikroscek
     * sebelum simpan final.
     */
    public function prosesImportPiutang()
    {
        set_time_limit(300);
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('arap/transaksi/import_piutang');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->piutangImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Daftar Piutang.');
        }

        // Nomor bukti jurnal saldo awal wajib diisi manual (tidak dibuat
        // otomatis). Nilai ini masuk ke staging.docno dan dipakai prosedur
        // database sebagai docno jurnal OPENAR pada sc_trx.transaction_dt.
        $docnoJurnal = $this->piutangImportJournalDocno($this->request->getPost('docno_jurnal'));
        $docnoError = $this->piutangImportJournalDocnoError($docnoJurnal);
        if ($docnoError !== '') {
            return redirect()->to($redirect)->with('error', $docnoError);
        }
        if ($this->piutangImportJournalDocnoUsed($docnoJurnal)) {
            return redirect()->to($redirect)
                ->with('error', 'Nomor bukti jurnal ' . $docnoJurnal . ' sudah dipakai transaksi lain. Gunakan nomor bukti jurnal yang berbeda.');
        }

        $file = $this->request->getFile('file_import');
        if (!$file || !$file->isValid()) {
            return redirect()->to($redirect)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
            return redirect()->to($redirect)->with('error', 'Format file harus XLSX, XLS, atau CSV.');
        }
        $clientName = (string) $file->getClientName();
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_piutang/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama);
        $newName = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportPiutang gagal memindahkan file: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->piutangImportReadRows($path, $ext);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportPiutang gagal membaca file: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }
        @unlink($path);
        unset($path);

        try {
            $items = $this->piutangImportParseRows($rows);
        } catch (\Throwable $e) {
            return redirect()->to($redirect)->with('error', 'File tidak dapat diproses: ' . $e->getMessage());
        }
        unset($rows);

        if (empty($items)) {
            return redirect()->to($redirect)->with('error', 'File tidak memuat baris data piutang. Periksa kembali isi file template.');
        }

        $validasi = $this->piutangImportValidate($items);

        // Seluruh baris (valid maupun error) tetap dimasukkan ke staging agar
        // pengguna dapat melihat temuan per baris pada layar kroscek. Baris
        // berstatus E memblokir simpan final sampai file diperbaiki.
        return $this->piutangImportStoreStaging($validasi['rows'], $clientName, $nama, $redirect, $docnoJurnal);
    }

    /**
     * Tulis baris hasil validasi ke staging untuk batch baru dan simpan
     * informasi batch pada session. Staging batch sebelumnya dibersihkan
     * agar satu pengguna hanya memiliki satu batch aktif.
     *
     * $docnoJurnal adalah nomor bukti jurnal saldo awal (OPENAR) yang diisi
     * manual oleh pengguna. Nomor ini disimpan pada setiap baris staging
     * (sc_im.ar_opening_piutang.docno) karena prosedur database memerlukan
     * tepat satu nomor bukti jurnal untuk seluruh batch.
     */
    private function piutangImportStoreStaging(array $rows, string $fileName, string $nama, string $redirect, string $docnoJurnal)
    {
        $batchId = 'SALDO-AWAL-AR-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $sebelum = $this->piutangImportBatch();
        $now = date('Y-m-d H:i:s');
        $tanggalHariIni = date('Y-m-d');

        /* Identitas cabang pengguna untuk kolom staging idbranch/cabang. */
        $dtlbranch = $this->m_global->q_branch()->getRowArray();
        $idbranch = substr(trim((string) ($dtlbranch['branch'] ?? '')), 0, 20);
        $cabang = substr(trim((string) ($dtlbranch['branchname'] ?? '')), 0, 30);

        $staging = array();
        $kunciTerpakai = array();

        foreach ($rows as $row) {
            $docdate = $row['docdate'] ?? null;
            $duedate = $row['duedate'] ?? null;
            $nilai = $row['nilai_piutang'];
            $kurs = $row['kurs'];

            $ref = trim((string) $row['source_ref']);
            // source_ref bertipe NOT NULL dan unik per batch + docno + customer.
            // Baris tanpa NO REFERENSI tetap disimpan (penanda sementara) supaya
            // temuan validasinya tampil pada kroscek; status 'E' membuat baris
            // ini tidak pernah ikut diposting.
            if ($ref === '') {
                $ref = 'TANPA-REF-' . (int) $row['row'];
            }

            // Kolom tanggal staging bertipe NOT NULL dengan CHECK
            // (duedate >= docdate) dan nilai piutang CHECK (> 0). Baris yang
            // tidak lolos tetap disimpan memakai nilai aman agar tampil pada
            // kroscek, namun status 'E' + pesan validasinya dipertahankan
            // sehingga tidak pernah ikut diposting.
            if ($docdate === null) {
                $docdate = $tanggalHariIni;
            }
            if ($duedate === null || $duedate < $docdate) {
                $duedate = $docdate;
            }
            if ($nilai === null || (float) $nilai <= 0) {
                $nilai = 0.01;
            }
            if ($kurs === null || (float) $kurs <= 0) {
                $kurs = 1;
            }

            // UNIQUE (batch_id, docno, kdcustomer, source_ref): baris ganda
            // dalam satu file diberi akhiran nomor baris agar tetap tersimpan
            // sebagai baris ERROR dan tidak menggagalkan seluruh unggahan.
            $kunci = strtoupper(trim((string) $row['kdcustomer'])) . '|' . $ref;
            if (isset($kunciTerpakai[$kunci])) {
                $ref = substr($ref, 0, 42) . '-D' . (int) $row['row'];
            }
            $kunciTerpakai[$kunci] = true;

            $currcode = $row['currcode'] !== '' ? substr((string) $row['currcode'], 0, 3) : 'IDR';

            $staging[] = array(
                'batch_id' => $batchId,
                'row_no' => (int) $row['row'],
                'source_ref' => substr($ref, 0, 50),
                'idbranch' => $idbranch,
                'cabang' => $cabang,
                'kdcustomer' => substr((string) $row['kdcustomer'], 0, 30),
                'ncustomer' => substr((string) $row['ncustomer'], 0, 250),
                'docdate' => $docdate,
                'duedate' => $duedate,
                'currcode' => $currcode,
                'kurs' => (float) $kurs,
                'nilai_piutang' => (float) $nilai,
                'coa_piutang' => substr((string) $row['coa_piutang'], 0, 20),
                'nmcoa_piutang' => substr((string) $row['nmcoa_piutang'], 0, 250),
                'coa_lawan' => substr((string) $row['coa_lawan'], 0, 20),
                'nmcoa_lawan' => substr((string) $row['nmcoa_lawan'], 0, 250),
                'remarks' => $row['remarks'],
                'docno' => $docnoJurnal,
                'import_status' => ($row['import_status'] === 'E') ? 'E' : 'V',
                'validation_message' => $row['validation_message'] !== '' ? $row['validation_message'] : null,
                'journal_status' => 'PENDING',
                'inputby' => $nama,
                'inputdate' => $now,
            );
        }

        $db = $this->db;
        $db->transBegin();

        try {
            $this->piutangImportPurgeStaging(trim((string) ($sebelum['batch_id'] ?? '')));

            foreach (array_chunk($staging, 100) as $chunk) {
                $db->table('sc_im.ar_opening_piutang')->insertBatch($chunk);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportPiutang gagal menyimpan staging: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $this->piutangImportDbMessage($e));
        }

        // Minta basis data memvalidasi struktur baris staging (prosedur sc_im),
        // lalu kembalikan status 'E' hasil validasi PHP: prosedur database hanya
        // memeriksa struktur sehingga temuan master customer / COA / duplikat /
        // periode tutup harus tetap menandai baris sebagai error.
        $tolak = array();
        try {
            $db->query('CALL sc_im.sp_ar_opening_validate(?)', array($batchId));

            foreach ($rows as $row) {
                if (($row['import_status'] ?? '') !== 'E') {
                    continue;
                }

                $db->table('sc_im.ar_opening_piutang')
                    ->where('batch_id', $batchId)
                    ->where('row_no', (int) $row['row'])
                    ->update(array(
                        'import_status' => 'E',
                        'validation_message' => $row['validation_message'],
                        'updatedate' => date('Y-m-d H:i:s'),
                    ));
            }

            // Pesan 'VALID' dari view database tidak perlu ditampilkan pada
            // kolom keterangan kroscek untuk baris yang siap dibukukan.
            $db->table('sc_im.ar_opening_piutang')
                ->where('batch_id', $batchId)
                ->where('import_status', 'V')
                ->where('validation_message', 'VALID')
                ->update(array(
                    'validation_message' => null,
                    'updatedate' => date('Y-m-d H:i:s'),
                ));

            $tolak = $db->query(
                "SELECT row_no, kdcustomer, source_ref, validation_message
                   FROM sc_im.ar_opening_piutang
                  WHERE batch_id = ?
                    AND import_status = 'E'
                  ORDER BY idurut",
                array($batchId)
            )->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportPiutang gagal menjalankan validasi staging: {pesan}', array('pesan' => $e->getMessage()));
        }

        $this->session->set('piutang_import_batch', array(
            'batch_id' => $batchId,
            'file' => $fileName,
            'baris' => count($staging),
            'uploaded' => $now,
            'user' => $nama,
            'docno' => $docnoJurnal,
        ));

        if (!empty($tolak)) {
            $pesan = array();
            foreach ($tolak as $baris) {
                $refTampil = trim((string) $baris['source_ref']);
                if (strncmp($refTampil, 'TANPA-REF-', 10) === 0) {
                    $refTampil = 'tanpa no referensi';
                }
                $pesan[] = 'Baris ' . (int) $baris['row_no'] . ' (' . trim((string) $baris['kdcustomer']) . ' / ' . $refTampil . '): ' . trim((string) $baris['validation_message']);
            }

            return redirect()->to($redirect)
                ->with('error', 'Upload tersimpan di staging, namun ' . count($tolak) . ' baris ditolak validasi basis data. Perbaiki file lalu unggah ulang.')
                ->with('piutang_import_errors', $pesan);
        }

        return redirect()->to($redirect)->with(
            'success',
            'Upload berhasil: ' . count($staging) . ' dokumen piutang masuk staging. Periksa hasil kroscek sebelum simpan final.'
        );
    }

    /* -----------------------------------------------------------------
       BAGIAN 6 - SIMPAN FINAL KE DAFTAR PIUTANG & BATALKAN STAGING
       ----------------------------------------------------------------- */

    /**
     * Posting seluruh baris staging yang valid menjadi dokumen saldo awal
     * piutang (sc_trx.ar_hd) sekaligus jurnal saldo awal (journal_type OPENAR
     * pada sc_trx.transaction_dt) melalui prosedur sc_im.sp_ar_opening_post.
     *
     * Prosedur mewajibkan tepat satu nomor bukti jurnal per batch
     * (sc_im.ar_opening_piutang.docno, maksimal 20 karakter) dan menolak
     * nomor bukti yang sudah dipakai transaksi lain. Nomor bukti diisi
     * manual oleh pengguna, tidak dibuat otomatis oleh sistem.
     */
    public function simpanImportPiutang()
    {
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('arap/transaksi/import_piutang');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->piutangImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Daftar Piutang.');
        }

        $batchId = trim((string) ($this->piutangImportBatch()['batch_id'] ?? ''));
        if ($batchId === '') {
            return redirect()->to($redirect)->with('error', 'Tidak ada data staging aktif. Unggah file import terlebih dahulu.');
        }

        try {
            $stat = $this->db->query(
                "SELECT COUNT(*) AS total,
                        COALESCE(COUNT(*) FILTER (WHERE import_status = 'V'), 0) AS valid,
                        COALESCE(COUNT(*) FILTER (WHERE import_status = 'E'), 0) AS error,
                        COALESCE(COUNT(*) FILTER (WHERE import_status = 'I'), 0) AS imported
                   FROM sc_im.ar_opening_piutang
                  WHERE batch_id = ?",
                array($batchId)
            )->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'simpanImportPiutang gagal membaca staging: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Data staging tidak dapat dibaca: ' . $this->piutangImportDbMessage($e));
        }

        $total = (int) ($stat['total'] ?? 0);
        $jmlValid = (int) ($stat['valid'] ?? 0);
        $jmlError = (int) ($stat['error'] ?? 0);
        $jmlImported = (int) ($stat['imported'] ?? 0);

        if ($total === 0) {
            $this->session->remove('piutang_import_batch');

            return redirect()->to($redirect)->with('error', 'Data staging batch ini sudah tidak tersedia. Silakan unggah ulang file template.');
        }

        if ($jmlError > 0) {
            $tolak = array();
            foreach ($this->db->query(
                "SELECT row_no, kdcustomer, source_ref, validation_message
                   FROM sc_im.ar_opening_piutang
                  WHERE batch_id = ?
                    AND import_status = 'E'
                  ORDER BY idurut",
                array($batchId)
            )->getResultArray() as $baris) {
                $refTampil = trim((string) $baris['source_ref']);
                if (strncmp($refTampil, 'TANPA-REF-', 10) === 0) {
                    $refTampil = 'tanpa no referensi';
                }
                $tolak[] = 'Baris ' . (int) $baris['row_no'] . ' (' . trim((string) $baris['kdcustomer']) . ' / ' . $refTampil . '): ' . trim((string) $baris['validation_message']);
            }

            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan: masih ada ' . $jmlError . ' baris tidak valid pada staging.')
                ->with('piutang_import_errors', $tolak);
        }

        if ($jmlValid === 0 && $jmlImported > 0) {
            return redirect()->to($redirect)->with('error', 'Seluruh baris batch ini sudah pernah dibukukan (' . $jmlImported . ' dokumen). Bersihkan staging untuk memulai import baru.');
        }
        if ($jmlValid === 0) {
            return redirect()->to($redirect)->with('error', 'Tidak ada baris valid yang dapat dibukukan pada batch ini.');
        }

        // Nomor bukti jurnal saldo awal (OPENAR). Nilai pada form simpan final
        // boleh mengoreksi nomor bukti saat unggah; bila dikosongkan, nomor
        // bukti yang tersimpan di staging dipakai kembali.
        $docnoJurnal = $this->piutangImportJournalDocno($this->request->getPost('docno_jurnal'));
        if ($docnoJurnal === '') {
            try {
                $docnoJurnal = trim((string) ($this->db->query(
                    "SELECT COALESCE(BTRIM(MAX(docno)), '') AS docno
                       FROM sc_im.ar_opening_piutang
                      WHERE batch_id = ?",
                    array($batchId)
                )->getRowArray()['docno'] ?? ''));
            } catch (\Throwable $e) {
                log_message('error', 'simpanImportPiutang gagal membaca nomor bukti jurnal staging: {pesan}', array('pesan' => $e->getMessage()));
            }
        }

        $docnoError = $this->piutangImportJournalDocnoError($docnoJurnal);
        if ($docnoError !== '') {
            return redirect()->to($redirect)->with('error', $docnoError);
        }
        if ($this->piutangImportJournalDocnoUsed($docnoJurnal)) {
            return redirect()->to($redirect)
                ->with('error', 'Nomor bukti jurnal ' . $docnoJurnal . ' sudah dipakai transaksi lain. Gunakan nomor bukti jurnal yang berbeda.');
        }

        // Satu transaksi database: simpan nomor bukti jurnal ke staging,
        // posting sc_trx.ar_hd + sc_trx.transaction_dt (OPENAR) lewat prosedur,
        // lalu bersihkan staging batch. Bila prosedur gagal seluruh perubahan
        // dibatalkan sehingga tidak ada AR/jurnal setengah jadi.
        $db = $this->db;
        $db->transBegin();

        try {
            $db->table('sc_im.ar_opening_piutang')
                ->where('batch_id', $batchId)
                ->update(array(
                    'docno' => $docnoJurnal,
                    'updatedate' => date('Y-m-d H:i:s'),
                ));

            $db->query('CALL sc_im.sp_ar_opening_post(?, ?)', array($batchId, substr($nama, 0, 50)));

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Prosedur posting saldo awal piutang gagal dijalankan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanImportPiutang gagal posting AR/jurnal saldo awal: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Simpan final dibatalkan: ' . $this->piutangImportDbMessage($e));
        }

        $jmlMasuk = 0;
        $jmlSisa = 0;
        $jmlJurnal = 0;
        $totalDebet = 0.0;
        $totalKredit = 0.0;
        try {
            $jmlMasuk = (int) ($this->db->query(
                "SELECT COUNT(*) AS c FROM sc_im.ar_opening_piutang WHERE batch_id = ? AND import_status = 'I'",
                array($batchId)
            )->getRowArray()['c'] ?? 0);
            $jmlSisa = (int) ($this->db->query(
                "SELECT COUNT(*) AS c FROM sc_im.ar_opening_piutang WHERE batch_id = ? AND import_status <> 'I'",
                array($batchId)
            )->getRowArray()['c'] ?? 0);

            $jurnal = $this->db->query(
                "SELECT COUNT(*) AS baris,
                        COALESCE(SUM(debet), 0) AS debet,
                        COALESCE(SUM(kredit), 0) AS kredit
                   FROM sc_trx.transaction_dt
                  WHERE BTRIM(docno) = ?
                    AND doctype = 'OPENAR'
                    AND journal_type = 'OPENAR'
                    AND source_table = 'sc_im.ar_opening_piutang'",
                array($docnoJurnal)
            )->getRowArray();
            $jmlJurnal = (int) ($jurnal['baris'] ?? 0);
            $totalDebet = (float) ($jurnal['debet'] ?? 0);
            $totalKredit = (float) ($jurnal['kredit'] ?? 0);
        } catch (\Throwable $e) {
            log_message('error', 'simpanImportPiutang gagal menghitung hasil posting: {pesan}', array('pesan' => $e->getMessage()));
        }

        $this->piutangImportPurgeStaging($batchId);
        $this->session->remove('piutang_import_batch');

        if ($jmlMasuk === 0) {
            return redirect()->to($redirect)->with('error', 'Tidak ada dokumen yang berhasil dibukukan. Kemungkinan referensi invoice sudah ada di Daftar Piutang.');
        }

        $pesanJurnal = ($jmlJurnal > 0)
            ? ' Jurnal saldo awal OPENAR No. ' . $docnoJurnal . ' terposting ' . $jmlJurnal . ' baris (debet Rp '
                . number_format($totalDebet, 2, ',', '.') . ' / kredit Rp ' . number_format($totalKredit, 2, ',', '.') . ').'
            : ' Jurnal saldo awal OPENAR No. ' . $docnoJurnal . ' tidak terdeteksi pada sc_trx.transaction_dt; periksa prosedur sc_im.sp_ar_opening_post.';

        if ($jmlSisa > 0) {
            return redirect()->to($redirect)->with(
                'success',
                $jmlMasuk . ' dokumen saldo awal piutang berhasil dibukukan. ' . $jmlSisa . ' baris dilewati karena referensinya sudah ada di Daftar Piutang.' . $pesanJurnal
            );
        }

        return redirect()->to($redirect)->with(
            'success',
            $jmlMasuk . ' dokumen saldo awal piutang berhasil dibukukan (status dokumen A).' . $pesanJurnal
        );
    }

    /**
     * Batalkan import saldo awal piutang: baris staging yang belum dibukukan
     * dihapus dan batch aktif pada session dilepas.
     */
    public function bersihkanImportPiutang()
    {
        $nama = trim((string) $this->session->get('nama'));
        $redirect = base_url('arap/transaksi/import_piutang');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->piutangImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input pada menu Daftar Piutang.');
        }

        $batchId = trim((string) ($this->piutangImportBatch()['batch_id'] ?? ''));
        if ($batchId === '') {
            return redirect()->to($redirect)->with('error', 'Tidak ada data staging yang dapat dibatalkan.');
        }

        try {
            $this->db->table('sc_im.ar_opening_piutang')
                ->where('batch_id', $batchId)
                ->whereIn('import_status', array('P', 'V', 'E'))
                ->delete();
        } catch (\Throwable $e) {
            log_message('error', 'bersihkanImportPiutang gagal menghapus staging: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Staging gagal dibersihkan: ' . $this->piutangImportDbMessage($e));
        }

        $this->session->remove('piutang_import_batch');

        return redirect()->to($redirect)->with('success', 'Import saldo awal piutang dibatalkan. Data staging batch tersebut sudah dibersihkan.');
    }
}