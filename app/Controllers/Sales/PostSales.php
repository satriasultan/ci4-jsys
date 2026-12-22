<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\Sales\DeliveryOrderModel;

use function PHPUnit\Framework\isEmpty;

class PostSales extends BaseController
{

    /**
     * Catat aktivitas transaksi penjualan ke sc_log.logtrans.
     * Log tidak boleh menggagalkan proses bisnis.
     */
    private function salesLog($menu, $docno, $action, array $data = [], $uniqueid = null)
    {
        $docno = trim((string) $docno);

        if ($docno === '') {
            return false;
        }

        try {
            return $this->logingdata->write($docno, $action, 'I.S', $menu, $data, $uniqueid);
        } catch (\Throwable $e) {
            log_message('error', 'salesLog: ' . $e->getMessage());
            return false;
        }
    }

    //Sales Order External


    public function salesorderexternal()
    {
        $data['title']="Sales Order External";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.3'; $versirelease='I.S.B.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.3'";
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
        $dtl = $this->m_postsales->q_salesorderexternal_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('sales/postsales/clearEntrySalesOrderExternal');
            $urlnext = base_url('sales/postsales/addSalesOrderExternal');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_list_salesorderexternal',$data);
    }

    function detailSalesOrderExternal()
    {
        /* Penambahan Squence */
        $data['title']="Detail Sales Order External";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('sales/postsales/salesorderexternal'));
        }
        $kodemenu='I.S.B.3'; $versirelease='I.S.B.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.3'";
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
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_postsales->q_salesorderexternal_master($param)->getRowArray();
        return $this->template->render('sales/postsales/v_detail_salesorderexternal',$data);
    }

    function list_salesorderexternal(){
        $list = $this->m_postsales->get_t_front_salesorderexternal_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = '<div class="dropdown">
            //                 <button class="btn btn-primary btn-sm dropdown-toggle " style="margin:0px; color:#FFFFFF;" id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false"><i class="fa fa-bars"></i>
            //                     <span class="caret"></span></button>
            //                     <div class="dropdown-menu" role="menu">
            //                         <a style="background-color: #3badf6;"class="dropdown-item" href=' . "'" . base_url('sales/postsales/salesorderexternal/updateSalesOrderExternal') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Update This salesorderexternal : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-bars"></i> Update Sales Order External </a>
            //                         <a style="background-color: #00ff8e;" class="dropdown-item" href=' . "'" . base_url('sales/postsales/salesorderexternal/show_salesorderexternal') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Print This Data Detail : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-eye"></i> Print Sales Order External </a>
            //                         <a style="background-color: red;" class="dropdown-item" href=' . "'" . base_url('sales/postsales/salesorderexternal/deleteSalesOrderExternal') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Remove this salesorderexternal : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-trash"></i> Delete Sales Order External </a>                      
            //                     </div>
            //             </div>
            // ';
            $updateBtn = '<a class="dropdown-item bg-warning" 
                href="' . base_url('sales/postsales/updateSalesOrderExternal') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                onclick="return confirm(\'Update This salesorderexternal : ' . trim($lm->docno) . '\')">
                <i class="fa fa-edit"></i> Update Sales Order External 
            </a>';

            $detailBtn = '<a style="background-color: #3badf6;" class="dropdown-item" 
                href="' . base_url('sales/postsales/detailSalesOrderExternal') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                onclick="return confirm(\'View This Detail salesorderexternal : ' . trim($lm->docno) . '\')">
                <i class="fa fa-eye"></i> Detail Sales Order External 
            </a>';

            $printBtn = '<a style="background-color: #00ff8e;" class="dropdown-item" 
                            href="' . base_url('sales/postsales/show_salesorderexternal') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                            onclick="return confirm(\'Print This Data Detail : ' . trim($lm->docno) . '\')">
                            <i class="fa fa-print"></i> Print Sales Order External 
                        </a>';

            $deleteBtn = '<a class="dropdown-item bg-danger" 
                            href="' . base_url('sales/postsales/deleteSalesOrderExternal') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                            onclick="return confirm(\'Cancel this salesorderexternal : ' . trim($lm->docno) . '\')">
                            <i class="fa fa-trash"></i> Cancel Sales Order External 
                        </a>';

            $dropdownMenu = '<div class="dropdown">
                                <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" 
                                    id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false">
                                    <i class="fa fa-bars"></i><span class="caret"></span>
                                </button>
                                <div class="dropdown-menu" role="menu">';

            if (strtoupper($lm->status_desc) !== 'CETAK/PRINT' && strtoupper($lm->status_desc) !== 'CANCEL') {
                // Jika status CETAK/PRINT atau CANCEL, tampilkan semua tombol
                $dropdownMenu = '<div class="dropdown">
                                    <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" 
                                        id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false">
                                        <i class="fa fa-bars"></i><span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">' .
                    $updateBtn . $printBtn . $deleteBtn . $detailBtn . '</div>
                                </div>';
            } else {
                // Jika bukan CETAK/PRINT atau CANCEL, hanya tampilkan tombol Detail
                $dropdownMenu = '<div class="dropdown">
                                    <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" 
                                        id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false">
                                        <i class="fa fa-bars"></i><span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">' . $detailBtn . '</div>
                                </div>';
            }



            // $dropdownMenu .= $deleteBtn . '</div></div>';

            $row[] = $dropdownMenu;
            $row[] = $lm->docno;
            $row[] = !empty($lm->docdate) ? date('d-m-Y', strtotime($lm->docdate)) : '';
            $row[] = '<span style="font-weight:bold" >' . $lm->rolejob . '</span>';
            $row[] = $lm->nmcust;
            $row[] = $lm->address;
            // $row[] = $lm->linksteelgrade;
            $row[] = $lm->phone;
            $row[] = $lm->fax;
            $row[] = $lm->pic;

            // $row[] = $lm->status_desc ?? $lm->status;
            $status = $lm->status_desc ?? $lm->status;
            $badgeClass = 'badge-secondary'; // Default

            switch (strtoupper($status)) {
                case 'FINAL':
                    $badgeClass = 'badge-success';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-info';
                    break;
                case 'CANCEL':
                    $badgeClass = 'badge-warning';
                    break;
            }

            $row[] = '<span style="font-size:12px" class="badge ' . $badgeClass . '">' . htmlspecialchars($status) . '</span>';
            $row[] = $lm->inputby;
            $row[] = !empty($lm->inputdate) ? date('d-m-Y H:i:s', strtotime($lm->inputdate)) : null;

            $row[] = $lm->printby;
            $row[] = !empty($lm->printdate) ? date('d-m-Y H:i:s', strtotime($lm->printdate)) : null;
            //$row[] = '<div align="right">'.number_format($lm->nominal, 2,',','.').'</div>';
            //add html for action
            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_salesorderexternal_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_salesorderexternal_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntrySalesOrderExternal()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_postsales->q_salesorderexternal_master_temp($param);
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('sales/postsales/salesorderexternal'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $builder = $this->db->table('sc_tmp.salesorderexternal');
        $builder_dtl = $this->db->table('sc_tmp.salesorderexternaldtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.salesorderexternal');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('sales/postsales/salesorderexternal'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('sales/postsales/salesorderexternal'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('sales/postsales/salesorderexternal'));
        }

    }

    function addSalesOrderExternal()
    {
        /* Penambahan Squence */
        $data['title']="Input Sales Order External";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.3'; $versirelease='I.S.B.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.S.B.3'";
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
        $data['mst'] = $this->m_postsales->q_salesorderexternal_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_postsales->q_salesorderexternal_master_temp($param)->getRowArray();

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_add_salesorderexternal',$data);
    }

    function showing_cc($id){
        $data = $this->m_manufacture->q_t_CC(" and idchemicalcomposition='$id'")->getRow();
        echo json_encode($data);
    }

    function updateSalesOrderExternal()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_postsales->q_salesorderexternal_master($param)->getRowArray();
        $status = trim($dtl['status']);

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $builder = $this->db->table('sc_trx.salesorderexternal');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('sales/postsales/addSalesOrderExternal'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('sales/postsales/salesorderexternal'));
        }
    }

    function saveSalesOrderExternal(){
        $nama = trim($this->session->get('nama'));
        $loccode = trim($this->session->get('loccode'));
        $docref = strtoupper($this->request->getPost('docref'));
        // $penerima = strtoupper($this->request->getPost('penerima'));
        $docno = strtoupper($this->request->getPost('docno'));
        $docdate = strtoupper($this->request->getPost('docdate'));
        $cust = strtoupper($this->request->getPost('cust'));
        $phone = strtoupper($this->request->getPost('phone'));
        $fax = strtoupper($this->request->getPost('fax'));
        $up = strtoupper($this->request->getPost('up'));
        $rolejob = strtoupper($this->request->getPost('rolejob'));
        $enduser = strtoupper($this->request->getPost('enduser'));
        $trader = strtoupper($this->request->getPost('trader'));
        $pocust = strtoupper($this->request->getPost('pocust'));
        $exchangerate = strtoupper($this->request->getPost('exchangerate'));
        $currency = strtoupper($this->request->getPost('currency'));
        $address = strtoupper($this->request->getPost('address'));
        $pic = strtoupper($this->request->getPost('pic'));
        $description = strtoupper($this->request->getPost('desc'));

        // $dateout = strtoupper($this->request->getPost('dateout'));
        // $nopol = strtoupper($this->request->getPost('nopol'));
        // $isreturn = ($this->request->getPost('isreturn'));
        // $datereturn = strtoupper($this->request->getPost('datereturn'));
        // $tujuan = ($this->request->getPost('tujuan'));
        // $jenisbarang = ($this->request->getPost('jenisbarang'));
        // $baranglain = strtoupper($this->request->getPost('baranglain'));
        $countx = $this->m_postsales->q_salesorderexternal_master_temp(" and trim(inputby)='$nama'")->getNumRows();

        // if ($isreturn === 'kembali' && empty($datereturn)) {
        //     return redirect()->to(base_url('sales/postsales/addSalesOrderExternal'))
        //         ->with('error', 'Return date is required when selecting "Kembali".');
        // }

        // if ($jenisbarang === 'lainlain' && empty($baranglain)) {
        //     return redirect()->to(base_url('sales/postsales/addSalesOrderExternal'))
        //         ->with('error', 'Other goods description is required when selecting "Lain-lain".');
        // }


        if (empty($countx)) {
            $info = array (
                'docno' => $docno,
                // 'penerima' => $penerima,
                // 'doctype' => $doctype,
                // 'docdate' => date('Y-m-d'),
                'docdate' => $docdate,
                // 'dateout' => $dateout,
                'cust' => $cust,
                'currency' => $currency,
                'exchangerate' => $exchangerate,
                'enduser' => $enduser,
                'trader' => $trader,
                'pocust' => $pocust,
                'phone' => $phone,
                'fax'=>$fax,
                'address'=>$address,
                'rolejob' => $rolejob,
                'pic' => $pic,
                // 'datereturn' => (!empty($datereturn) ? date('Y-m-d', strtotime($datereturn)) : null),
                // 'baranglain'=>$baranglain,
                // 'docdate' => date('Y-m-d'),
                'status' => 'E',
                'description' => $description,
                'inputby' => $nama,
                'inputdate' => date('Y-m-d H:i:s'),
            );
            $builder= $this->db->table('sc_tmp.salesorderexternal');
            $builder->where('docno',$docno);
            $builder->insert($info);
            return redirect()->to(base_url('sales/postsales/addSalesOrderExternal'));
        } else {
            /*RETURN FAILED*/
            return redirect()->to(base_url('sales/postsales/addSalesOrderExternal'));
        }

    }

    function showing_salesorderexternaltrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_salesorderexternal_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_salesorderexternaltemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_salesorderexternal_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_salesorderexternal_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_postsales->q_salesorderexternal_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }


    public function insert_detail_salesorderexternal()
    {
        // Ambil data dari session
        $nama = trim($this->session->get('nama'));
        $loccode = trim($this->session->get('loccode'));
        $inputby = $nama;
        $inputdate = date('Y-m-d H:i:s');

        // Ambil body request dalam bentuk JSON
        $request_body = file_get_contents('php://input');
        $data = json_decode($request_body);

        // Validasi apakah request memiliki key yang benar
        if (!isset($data->key) || $data->key !== '1203jD0j120dkjjKODNOoimdi)D(J)Jmjid0sjd0ijme09wjei0kjisdjfDSojiodksOjO') {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid Request Key!'
            ]);
        }

        // Ambil data dari body JSON
        $dataprocess = $data->body;
        $idunit = isset($dataprocess->idunit) ? trim($dataprocess->idunit) : null;
        $namabarang = isset($dataprocess->namabarang) ? trim($dataprocess->namabarang) : null;
        $qty = isset($dataprocess->qty) ? trim($dataprocess->qty) : null;
        $description = isset($dataprocess->description) ? trim($dataprocess->description) : null;

        // Validasi data tidak boleh kosong
        if (empty($idunit) || empty($namabarang) || empty($qty) || empty($description)) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Please fill all required fields (Unit, Item Name, Qty, Description).'
            ]);
        }

        // Data untuk disimpan ke database
        $data_insert = [
            'docno' => $inputby,
            'unit' => $idunit,
            'namabarang' => $namabarang,
            'qty' => $qty,
            'description' => $description,
            'inputby' => $inputby,
            'inputdate' => $inputdate,
            'status' => 'I'
        ];

        // Insert ke database
        $builder = $this->db->table('sc_tmp.salesorderexternaldtl'); // Sesuaikan dengan tabel Anda
        $insert = $builder->insert($data_insert);

        // Cek apakah berhasil insert
        if ($insert) {
            return $this->response->setJSON([
                'status' => true,
                'message' => 'Detail successfully inserted!'
            ]);
        } else {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Failed to insert data. Please try again.'
            ]);
        }
    }

    public function insertNewSalesOrderExternal()
    {
        // Ambil data dari session
        $nama = trim($this->session->get('nama'));
        $inputby = $nama;
        $inputdate = date('Y-m-d H:i:s');
        // Ambil body request dalam bentuk JSON
        $request_body = file_get_contents('php://input');
        $data = json_decode($request_body);

        // Validasi apakah request memiliki key yang benar
        if (!isset($data->key) || $data->key !== '1203jD0j120dkjjKODNOoimdi)D(J)Jmjid0sjd0ijme09wjei0kjisdjfDSojiodksOjO') {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid Request Key!'
            ]);
        }

        // Ambil docno dari body
        $docno = isset($data->body->docno) ? trim($data->body->docno) : '';

        if ($docno === '') {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'docno is required!'
            ]);
        }
        // Data untuk disimpan ke database
        $data_insert = [
            'docno' => $docno,
            'inputby' => $inputby,
            'inputdate' => $inputdate,
            // 'exchange' => 
            'status' => 'I' // Status awal Insert
        ];

        // Insert ke database
        $builder = $this->db->table('sc_tmp.salesorderexternaldtl');
        $insert = $builder->insert($data_insert);

        // Cek apakah berhasil insert
        if ($insert) {
            return $this->response->setJSON([
                'status' => true,
                'message' => 'Sales Order External successfully created!',
                'docno' => $docno
            ]);
        } else {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Failed to create Sales Order External. Please try again.'
            ]);
        }
    }




    public function update_detail_salesorderexternal()
    {
        $nama = trim($this->session->get('nama')); // Mengambil docno dari session
        $request_body = file_get_contents('php://input');
        $data = $this->request->getJSON(); // Mengambil data JSON langsung
        $updateby = $nama;
        $updatedate = date('Y-m-d H:i:s');

        // Ambil data POST (dari frontend)
        $updates = $this->request->getPost('updates');
        $masterData = $this->request->getPost('masterData'); // Ambil data master dari POST


        $response = [];

        if (!empty($updates)) {
            foreach ($updates as $update) {
                $idurut = $update['idurut'] ?? null;
                $idbarang = trim($update['idbarang']) ?? '';
                $nmbarang = trim($update['nmbarang']) ?? '';
                $idunit = $update['idunit'] ?? '';
                $grade = $update['grade'] ?? '';
                $size = $update['size'] ?? '';
                $cutlength = $update['cutlength'] ?? '';
                $specno = $update['specno'] ?? '';
                $ordernumbermsr = $update['ordernumbermsr'] ?? '';
                $etd = $update['etd'] ? date('Y-m-d',strtotime($update['etd'])) : '';

                $qty = $update['qty'] ?? 0;
                $price = $update['price'] ?? 0;
                $amount = $update['amount'] ?? 0;
                $totaldelivery = $update['totaldelivery'] ?? 0;
                $balanceorder = $update['balanceorder'] ?? 0;

                $usdmt = $update['usdmt'] ?? 0;
                $exchange = $update['exchange'] ?? 0;

                $description = strtoupper($update['description']) ?? '';

                if (empty($idurut)) {
                    continue; // Skip jika idurut kosong
                }

                // Data yang akan diupdate
                $infoupdate = [
                    'idbarang' => $idbarang,
                    'nmbarang' => $nmbarang,

                    'grade' => $grade,
                    'size' => $size,
                    'cutlength' => $cutlength,
                    'specno' => $specno,
                    'ordernumbermsr' => $ordernumbermsr,
                    'etd' => $etd,
                    'amount' => $amount,
                    'totaldelivery' => $totaldelivery,
                    'balanceorder' => $balanceorder,


                    'unit' => $idunit,
                    'qty' => $qty,
                    'price' => $price,
                    'exchange' => $exchange,
                    'usdmt' => $usdmt,

                    'description' => $description,
                    'status' => 'F',
                    'updateby' => $updateby,
                    'updatedate' => $updatedate,
                ];

                // Update berdasarkan idurut dan docno = nama
                $builder = $this->db->table('sc_tmp.salesorderexternaldtl');
                $builder->where('idurut', $idurut);
                $builder->where('inputby', $nama);
                $builder->where('docno', trim($masterData['docno']));

                if ($builder->update($infoupdate)) {
                    $response[] = [
                        'idurut' => $idurut,
                        'status' => true,
                        'message' => 'Update successful'
                    ];
                } else {
                    $response[] = [
                        'idurut' => $idurut,
                        'status' => false,
                        'message' => 'Update failed'
                    ];
                }
            }

            // Berikan respons ke frontend
            echo json_encode([
                'status' => 'success',
                'message' => 'Data updated successfully',
                'results' => $response
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'No updates provided'
            ]);
        }
    }


    public function get_itemsales()
    {
        $suppliers = $this->m_postsales->get_itemsales(); // Fungsi di model untuk ambil data supplier
        // Format data yang dikembalikan dalam bentuk yang sesuai dengan Select2
        $result = [];
        foreach ($suppliers as $supplier) {
            $result[] = [
                'idsupplier' => $supplier->idsupplier,
                'nmsupplier' => $supplier->nmsupplier,
                'text' => $supplier->idsupplier . ' <=> ' . $supplier->nmsupplier,
            ];
        }

        echo json_encode(['items' => $result]);
    }

    function list_t_salesorderexternal_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_salesorderexternal_dtl_temp_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = '<select disabled class="idbarang-dropdown" style="width: 100%; height: 20px!important; font-size: 12px;" data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . htmlspecialchars($lm->idbarang, ENT_QUOTES, 'UTF-8') . '" selected>'
                . htmlspecialchars($lm->nmbarang, ENT_QUOTES, 'UTF-8') .
                '</option>
            </select>';


            //grade
            $row[] = '<input class="form-control " maxlength="100"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="grade_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="grade_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->grade, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //size
            $row[] = '<input class="form-control " maxlength="100"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="size_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="size_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->size, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //cutlength
            $row[] = '<input class="form-control " maxlength="100"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="cutlength_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="cutlength_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->cutlength, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //qty
            $row[] = '<input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" type="text" id="qty_'.$lm->idurut.'" name="qty_'.$lm->idurut.'" value="'.number_format($lm->qty, 2, ',', '.').'" disabled  min="0">';

            //unit
            $row[] = '<select disabled class="unit-dropdown" style="width: 100%; height: 20px!important; font-size: 12px; " data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '</option>
                </select>';

            //usdmt
            // USDMT dengan $
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">$</span>
                <input class="form-control ratakanan jtsseparator" 
                    style="margin:0px; background-color:#d6d5d5; width:100%;" 
                    type="text"  
                    id="usdmt_'.$lm->idurut.'" 
                    name="usdmt_'.$lm->idurut.'" 
                    value="'.number_format($lm->usdmt, 2, ',', '.').'" 
                    disabled min="0">
            </div>';


            //price
            // Price dengan Rp sejajar
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                <input class="form-control ratakanan jtsseparator" 
                style="margin:0px; background-color:#d6d5d5; width:100%;" 
                    type="text"  
                    id="price_'.$lm->idurut.'" 
                    name="price_'.$lm->idurut.'" 
                    value="'.number_format($lm->price, 2, ',', '.').'" 
                    disabled min="0">
                    </div>';

            //exchange
            $row[] = '
                <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                <input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" 
                type="text"  
                id="exchange_'.$lm->idurut.'" 
                name="exchange_'.$lm->idurut.'" 
                value="'.number_format($lm->exchange, 2, ',', '.').'" 
                disabled  min="0">
                </div>';

            //total amount
            // Price dengan Rp sejajar
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                <input class="form-control ratakanan jtsseparator" 
                style="margin:0px; background-color:#d6d5d5; width:100%;" 
                    type="text"  
                    id="amount_'.$lm->idurut.'" 
                    name="amount_'.$lm->idurut.'" 
                    value="'.number_format($lm->amount, 2, ',', '.').'" 
                    disabled min="0">
                    </div>';

            //etd
            // $row[] = '<input class="form-control " style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="etd_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="etd_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->etd, ENT_QUOTES, 'UTF-8') . '" disabled >';
            $row[] = '<input type="text" class="form-control" style="margin:0px; background-color:#d6d5d5;width: 100%;" id="etd_'.$lm->idurut.'" name="etd_'.$lm->idurut.'" value="'.($lm->etd ? htmlspecialchars(date('d-m-Y', strtotime($lm->etd)), ENT_QUOTES, 'UTF-8') : '').'" disabled >';

            //ordernumbermsr
            $row[] = '<input class="form-control " maxlength="50"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="ordernumbermsr_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="ordernumbermsr_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->ordernumbermsr, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //description
            $row[] = '<input class="form-control "   style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->description, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //specno
            $row[] = '<input class="form-control " maxlength="150"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="specno_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="specno_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->specno, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //totaldelivery
            $row[] = '<input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" type="text" id="totaldelivery_'.$lm->idurut.'" name="totaldelivery_'.$lm->idurut.'" value="'.number_format($lm->totaldelivery, 2, ',', '.').'" disabled  min="0">';

            //balanceorder
            $row[] = '<input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" type="text" id="balanceorder_'.$lm->idurut.'" name="balanceorder_'.$lm->idurut.'" value="'.number_format($lm->balanceorder, 2, ',', '.').'" disabled  min="0">';

            $row[] = '';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_salesorderexternal_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_salesorderexternal_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_t_salesorderexternal_dtltrx(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_salesorderexternal_dtl_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = '<select disabled class="idbarang-dropdown" style="width: 100%; height: 20px!important; font-size: 12px;" data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . htmlspecialchars($lm->idbarang, ENT_QUOTES, 'UTF-8') . '" selected>'
                . htmlspecialchars($lm->nmbarang, ENT_QUOTES, 'UTF-8') .
                '</option>
            </select>';


            //grade
            $row[] = '<input class="form-control " maxlength="100"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="grade_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="grade_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->grade, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //size
            $row[] = '<input class="form-control " maxlength="100"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="size_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="size_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->size, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //cutlength
            $row[] = '<input class="form-control " maxlength="100"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="cutlength_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="cutlength_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->cutlength, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //qty
            $row[] = '<input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" type="text" id="qty_'.$lm->idurut.'" name="qty_'.$lm->idurut.'" value="'.number_format($lm->qty, 2, ',', '.').'" disabled  min="0">';

            //unit
            $row[] = '<select disabled class="unit-dropdown" style="width: 100%; height: 20px!important; font-size: 12px; " data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '</option>
                </select>';

            //usdmt
            // USDMT dengan $
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">$</span>
                <input class="form-control ratakanan jtsseparator" 
                    style="margin:0px; background-color:#d6d5d5; width:100%;" 
                    type="text"  
                    id="usdmt_'.$lm->idurut.'" 
                    name="usdmt_'.$lm->idurut.'" 
                    value="'.number_format($lm->usdmt, 2, ',', '.').'" 
                    disabled min="0">
            </div>';


            //price
            // Price dengan Rp sejajar
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                <input class="form-control ratakanan jtsseparator" 
                style="margin:0px; background-color:#d6d5d5; width:100%;" 
                    type="text"  
                    id="price_'.$lm->idurut.'" 
                    name="price_'.$lm->idurut.'" 
                    value="'.number_format($lm->price, 2, ',', '.').'" 
                    disabled min="0">
                    </div>';

            //exchange
            $row[] = '
                <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                <input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" 
                type="text"  
                id="exchange_'.$lm->idurut.'" 
                name="exchange_'.$lm->idurut.'" 
                value="'.number_format($lm->exchange, 2, ',', '.').'" 
                disabled  min="0">
                </div>';

            //total amount
            // Price dengan Rp sejajar
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                <input class="form-control ratakanan jtsseparator" 
                style="margin:0px; background-color:#d6d5d5; width:100%;" 
                    type="text"  
                    id="amount_'.$lm->idurut.'" 
                    name="amount_'.$lm->idurut.'" 
                    value="'.number_format($lm->amount, 2, ',', '.').'" 
                    disabled min="0">
                    </div>';

            //etd
            // $row[] = '<input class="form-control " style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="etd_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="etd_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->etd, ENT_QUOTES, 'UTF-8') . '" disabled >';
            $row[] = '<input type="text" class="form-control" style="margin:0px; background-color:#d6d5d5;width: 100%;" id="etd_'.$lm->idurut.'" name="etd_'.$lm->idurut.'" value="'.($lm->etd ? htmlspecialchars(date('d-m-Y', strtotime($lm->etd)), ENT_QUOTES, 'UTF-8') : '').'" disabled >';

            //ordernumbermsr
            $row[] = '<input class="form-control " maxlength="50"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="ordernumbermsr_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="ordernumbermsr_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->ordernumbermsr, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //description
            $row[] = '<input class="form-control "   style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->description, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //specno
            $row[] = '<input class="form-control " maxlength="150"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="specno_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="specno_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->specno, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //totaldelivery
            $row[] = '<input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" type="text" id="totaldelivery_'.$lm->idurut.'" name="totaldelivery_'.$lm->idurut.'" value="'.number_format($lm->totaldelivery, 2, ',', '.').'" disabled  min="0">';

            //balanceorder
            $row[] = '<input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" type="text" id="balanceorder_'.$lm->idurut.'" name="balanceorder_'.$lm->idurut.'" value="'.number_format($lm->balanceorder, 2, ',', '.').'" disabled  min="0">';

            $row[] = '';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_salesorderexternal_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_salesorderexternal_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntrySalesOrderExternal(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(unit, '') = ''  OR qty = '0.00' OR qty = '0' OR COALESCE(nmbarang, '') = '')";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_postsales->q_salesorderexternal_master_temp($param);
        $headerRowExt = $header->getRowArray();
        $status   = trim((string) ($headerRowExt['status'] ?? ''));
        $docnoExt = trim((string) ($headerRowExt['docno'] ?? ''));
        $isUpdateExt = ($docnoExt !== '' && $this->db->table('sc_trx.salesorderexternal')->where('docno', $docnoExt)->countAllResults() > 0);
        $cek = $this->m_postsales->q_salesorderexternal_dtl_temp($paramdtl);
        $cek2 = $this->m_postsales->q_salesorderexternal_dtl_temp($paramdtl2);


        $builder = $this->db->table('sc_tmp.salesorderexternal');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.S.B.3');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.S.B.3',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/sales/postsales/addSalesOrderExternal'));
        } else {
            // Ambil dari request POST
            $grosssales         = strtoupper(trim($this->request->getPost('grosssales')));
            $downpayment         = strtoupper(trim($this->request->getPost('downpayment')));
            $netsales         = strtoupper(trim($this->request->getPost('netsales')));
            $taxbasis         = strtoupper(trim($this->request->getPost('taxbasis')));
            $vat         = strtoupper(trim($this->request->getPost('vat')));
            $pph22         = strtoupper(trim($this->request->getPost('pph22')));
            $ttlprice         = strtoupper(trim($this->request->getPost('ttlprice')));

            $trader         = strtoupper(trim($this->request->getPost('trader')));
            $enduser         = strtoupper(trim($this->request->getPost('enduser')));
            $cust         = strtoupper(trim($this->request->getPost('cust')));
            $currency         = strtoupper(trim($this->request->getPost('currency')));
            $exchangerate         = strtoupper(trim($this->request->getPost('exchangerate')));
            $remark         = strtoupper(trim($this->request->getPost('remark')));
            $paymentmethod         = strtoupper(trim($this->request->getPost('paymentmethod')));
            $phone = strtoupper($this->request->getPost('phone'));
            $fax = strtoupper($this->request->getPost('fax'));
            $address = strtoupper($this->request->getPost('address'));
            $pic = strtoupper($this->request->getPost('pic'));


            $brand       = strtoupper(trim($this->request->getPost('brand')));
            $size        = strtoupper(trim($this->request->getPost('size')));
            $qty         = strtoupper(trim($this->request->getPost('qty')));
            $pembayaran  = strtoupper(trim($this->request->getPost('pembayaran')));
            $pengiriman  = strtoupper(trim($this->request->getPost('pengiriman')));
            $expdateph   = trim($this->request->getPost('expdateph')); // format dd-mm-yyyy
            $ketentuan   = strtoupper(trim($this->request->getPost('ketentuan')));

            $desc         = strtoupper(trim($this->request->getPost('desc')));

            // Convert expdate ke format YYYY-MM-DD
            $expdate = null;
            if (!empty($expdateph)) {
                $expdate = date('Y-m-d', strtotime(str_replace('-', '/', $expdateph)));
            }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                'grosssales'         => $grosssales,
                'downpayment'         => $downpayment,
                'netsales'         => $netsales,
                'taxbasis'         => $taxbasis,
                'vat'         =>    $vat,
                'pph22'         => $pph22,
                'ttlprice'         => $ttlprice,

                'trader'      => $trader,
                'enduser'      => $enduser,
                'cust'      => $cust,
                'currency'      => $currency,
                'exchangerate'      => $exchangerate,
                'remark'      => $remark,
                'paymentmethod'      => $paymentmethod,
                'phone'      => $phone,
                'fax'      => $fax,
                'address'      => $address,
                'pic'      => $pic,


                'description'       => $desc,



                'brand'      => $brand,
                'size'       => $size,
                'qty'        => $qty,
                'pembayaran' => $pembayaran,
                'pengiriman' => $pengiriman,
                'expdate'    => $expdate,
                'ketentuan'  => $ketentuan
            ];

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            $info = array(
                'status' => 'F'
            );
            $builder->where('inputby',$nama);
            if ($builder->update($info)) {
                $paramerror=" and userid='$nama' and modul='I.S.B.3'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                $this->salesLog('I.S.B.6', $docnoExt, $isUpdateExt ? 'U' : 'I', [
                    'docno'    => $docnoExt,
                    'cust'     => $cust,
                    'trader'   => $trader,
                    'enduser'  => $enduser,
                    'ttlprice' => $ttlprice,
                    'currency' => $currency,
                    'status'   => 'F',
                ]);

                // return redirect()->to(base_url('/sales/postsales/salesorderexternal'));
                return $this->response->setJSON([
                    'status' => 'success',
                    'redirect' => base_url('/sales/postsales/salesorderexternal')
                ]);
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.S.B.3',
                );
                $builder_trxerror->insert($infotrxerror);
                // return redirect()->to(base_url('/sales/postsales/addSalesOrderExternal'));
                return $this->response->setJSON([
                    'status' => 'error',
                    'redirect' => base_url('/sales/postsales/addSalesOrderExternal')
                ]);
            }



        }

    }

    function deleteSalesOrderExternal(){
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $builder = $this->db->table('sc_trx.salesorderexternal');

        // Update status menjadi 'C'
        $iupdate = array('status' => 'C');
        $builder->where('docno', $docno);
        if ($builder->update($iupdate)) {
            $this->salesLog('I.S.B.6', $docno, 'C', [
                'docno'  => trim((string) $docno),
                'status' => 'C',
            ]);

            // // Hapus data dari tabel salesorderexternal dan salesorderexternaldtl sesuai docno dan status 'C'
            // $builder->where('docno', $docno); 
            // $builder->where('status', 'C');
            // $builder->delete();

            // // Menghapus data dari salesorderexternaldtl
            // $this->db->table('sc_trx.salesorderexternaldtl')
            //         ->where('docno', $docno)
            //         ->where('inputby', $nama)
            //         ->delete();

            return redirect()->to(base_url('sales/postsales/salesorderexternal') . '?status=success&message=Successfully data Canceled');
        } else {
            return redirect()->to(base_url('sales/postsales/salesorderexternal') . '?status=error&message=No updates provided or operation failed');
        }

    }


    function deleteSalesOrderExternalDtl(){
        $id = $this->request->getPost('id'); // Ambil array ID
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getPost('docno'); // Ambil docno yang dikirim dari AJAX

        if (empty($id) || empty($docno)) {
            echo json_encode(['status' => false, 'messages' => 'Missing Parameters']);
            return;
        }


        // $idurut = $id[0];
        $iupdate = array(
            'status' => 'C',
        );
        $builder = $this->db->table('sc_tmp.salesorderexternaldtl');
        $builder->where('inputby',$nama);
        $builder->where('docno',$docno);
        $builder->whereIn('idurut',$id);

        if ($builder->update($iupdate)) {
            $builder->where('docno',$docno);
            $builder->where('inputby',$nama);
            $builder->whereIn('idurut',$id);
            $builder->where('status','C');

            $builder->delete();

            $getResult = array('status' => true, 'messages' => 'Data Deleting'.' Code: ');
            echo json_encode($getResult);
        } else {
            $getResult = array('status' => false, 'messages' => 'Data Fail, Try Again');
            echo json_encode($getResult);
        }

    }

    function show_salesorderexternal(){
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.salesorderexternal');

        $builder = $builder
            ->where('docno', $docno)
            ->update([
                'status'=> 'P',
                'printby' => $nama,
                'printdate' => date('Y-m-d H:i:s')
            ]);


        $enc_docno = $this->fiky_encryption->sealed($docno);

        //$enc_docdate= $this->fiky_encryption->sealed($docdate);
        // $enc_idlocation = $this->fiky_encryption->sealed($idlocation);
        // $enc_idgroup = $this->fiky_encryption->sealed($idgroup);
        // $enc_formheader = $this->fiky_encryption->sealed($formheader);

        $title = " Report Sales Order External";

        //$datajson =  base_url("manufactur/production/api_salesorderexternal/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("sales/postsales/api_salesorderexternal/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_salesorderexternal.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_salesorderexternal_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama);
    }

    function api_salesorderexternal(){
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
        $datamst = $this->m_postsales->q_salesorderexternal_master($param);
        $datadtl = $this->m_postsales->q_salesorderexternal_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {

            $tujuan = isset($detail->tujuan) ? trim($detail->tujuan) : '';

            // // Tambahkan properti baru isPindah
            // $detail->isPindah = false; // Default value
            // if ($tujuan === 'pindah') {
            //     $detail->isPindah = true;
            // }

            //  // Tambahkan properti baru isPembuangan
            //  $detail->isPembuangan = false; // Default value
            //  if ($tujuan === 'pembuangan') {
            //      $detail->isPembuangan = true;
            //  }

            // // Tambahkan properti baru isPinjam
            // $detail->isPinjam = false; // Default value
            // if ($tujuan === 'pinjam') {
            //     $detail->isPinjam = true;
            // }

            // $isreturn = isset($detail->isreturn) ? trim($detail->isreturn) : '';
            //  // Tambahkan properti baru iskembali
            //  $detail->iskembali = false; // Default value
            //  if ($isreturn === 'kembali') {
            //      $detail->iskembali = true;
            //  }

            //  $detail->istidakkembali = false; // Default value
            //  if ($isreturn === 'tidak_kembali') {
            //      $detail->istidakkembali = true;
            //  }

            //  $jenisbarang = isset($detail->jenisbarang) ? trim($detail->jenisbarang) : '';
            //   // Tambahkan properti baru isAset
            //   $detail->isAset = false; // Default value
            //   if ($jenisbarang === 'aset') {
            //       $detail->isAset = true;
            //   }

            //   // Tambahkan properti baru isPersediaan
            //   $detail->isPersediaan = false; // Default value
            //   if ($jenisbarang === 'persediaan') {
            //       $detail->isPersediaan = true;
            //   }

            //   // Tambahkan properti baru isLainlain
            //   $detail->isLainlain = false; // Default value
            //   if ($jenisbarang === 'lainlain') {
            //       $detail->isLainlain = true;
            //   }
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


    public function getRolePOSOE()
    {
        $jobcode = trim($this->request->getGet('rolejob'));
        $codemenu = 'I.S.B.3';
        $logindate = trim($this->session->get('logindate')); // format: dd-mm-yyyy

        // Buat infix dari logindate
        $infix = '';
        if (!empty($logindate)) {
            $ts = strtotime($logindate);
            $infix = date('ym', $ts); // contoh: 2508
        }

        // Mapping prefix default
        $prefixMap = [
            'JTS'  => 'JTS-SO',
            'MSMI' => 'MSMI-SO',
            'MSMJ' => 'MSM-SO'
        ];
        $prefix = isset($prefixMap[$jobcode]) ? $prefixMap[$jobcode] : '';

        if (empty($prefix) || empty($infix)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Role/Job atau logindate tidak valid'
            ]);
        }

        // Ambil suffix terakhir dari docno di sc_trx.salesorderexternal
        $builder = $this->db->table('sc_trx.salesorderexternal');
        $builder->select("docno");
        $builder->like('docno', $prefix . '/' . $infix . '/', 'after');
        $builder->orderBy('docno', 'DESC');
        $builder->limit(1);
        $row = $builder->get()->getRowArray();

        if (!empty($row['docno'])) {
            $parts = explode('/', $row['docno']);
            $lastSuffix = isset($parts[2]) ? (int)$parts[2] : 0;
            $newSuffix = str_pad($lastSuffix + 1, 6, '0', STR_PAD_LEFT);
        } else {
            $newSuffix = '000001';
        }

        return $this->response->setJSON([
            'success' => true,
            'prefix'  => $prefix,
            'infix'   => $infix,
            'suffix'  => $newSuffix
        ]);
    }

    public function getRate()
    {
        $curr = $this->request->getGet('currcode'); // mis. "USD"
        $date = $this->request->getGet('docdate'); // "2025-08-06"

        $builder = $this->db->table('sc_mst.currency');
        $builder->select('id');
        $builder->where('currcode', $curr);
        $row = $builder->get()->getRow();

        if (!$row) {
            return null; // currency tidak ditemukan
        }

        $idcurr = $row->id;

        // $model = new ExchangeRateModel();
        $nilai = $this->m_postsales->getRate($idcurr, $date);

        return $this->response->setJSON([
            'currency' => $curr,
            'date' => $date,
            'nilai' => $nilai ?? 1, // fallback
        ]);
    }




    // =================================== SALES ORDER ===========================================


    public function salesorder()
    {
        $data['title']="Sales Order";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.1'; $versirelease='I.S.B.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.1'";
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
        $dtl = $this->m_postsales->q_salesorder_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_postsales->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('sales/postsales/clearEntrySalesOrder');
            $urlnext = base_url('sales/postsales/addSalesOrder');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.S.B.1';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_list_salesorder',$data);
    }

    function detailSalesOrder()
    {
        /* Penambahan Squence */
        $data['title']="Detail Sales Order";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }
        $kodemenu='I.S.B.1'; $versirelease='I.S.B.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.1'";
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
        $data['dtldata'] = $this->m_postsales->q_salesorder_master($param)->getRowArray();
        return $this->template->render('sales/postsales/v_detail_salesorder',$data);
    }

    /**
     * Daftar docno SO yang sudah dipakai transaksi Delivery Order / Penjualan
     * (dokumen final maupun draft, selain yang berstatus CANCEL).
     * Dipakai untuk mengunci Update / Batal Sales Order.
     */
    private function soUsedDocnos(): array
    {
        static $cache = null;

        if ($cache !== null) {
            return $cache;
        }

        $sql = "SELECT DISTINCT TRIM(sd.docno) AS docno
                  FROM sc_trx.deliveryorder_dtl d
                  JOIN sc_trx.deliveryorder h ON h.docno = d.docno
                  JOIN sc_trx.salesorder_dtl sd
                    ON (TRIM(sd.uniqueid) = TRIM(d.uniqueidso) OR TRIM(sd.docno) = TRIM(d.docnoso))
                 WHERE (COALESCE(TRIM(d.uniqueidso), '') <> '' OR COALESCE(TRIM(d.docnoso), '') <> '')
                   AND UPPER(TRIM(COALESCE(h.status, ''))) <> 'C'
                UNION
                SELECT DISTINCT TRIM(sd.docno)
                  FROM sc_tmp.deliveryorder_dtl d
                  JOIN sc_tmp.deliveryorder h ON h.docno = d.docno
                  JOIN sc_trx.salesorder_dtl sd
                    ON (TRIM(sd.uniqueid) = TRIM(d.uniqueidso) OR TRIM(sd.docno) = TRIM(d.docnoso))
                 WHERE (COALESCE(TRIM(d.uniqueidso), '') <> '' OR COALESCE(TRIM(d.docnoso), '') <> '')
                   AND UPPER(TRIM(COALESCE(h.status, ''))) <> 'C'
                UNION
                SELECT DISTINCT TRIM(sd.docno)
                  FROM sc_trx.penjualan_dtl p
                  JOIN sc_trx.penjualan h ON h.docno = p.docno
                  JOIN sc_trx.salesorder_dtl sd
                    ON (TRIM(sd.uniqueid) = TRIM(p.uniqueidso)
                        OR TRIM(sd.uniqueid) = TRIM(p.uniqueid)
                        OR TRIM(sd.docno) = TRIM(p.docnoso))
                 WHERE (COALESCE(TRIM(p.uniqueidso), '') <> ''
                        OR COALESCE(TRIM(p.uniqueid), '') <> ''
                        OR COALESCE(TRIM(p.docnoso), '') <> '')
                   AND UPPER(TRIM(COALESCE(h.status, ''))) <> 'C'
                UNION
                SELECT DISTINCT TRIM(sd.docno)
                  FROM sc_tmp.penjualan_dtl p
                  JOIN sc_tmp.penjualan h ON h.docno = p.docno
                  JOIN sc_trx.salesorder_dtl sd
                    ON (TRIM(sd.uniqueid) = TRIM(p.uniqueidso)
                        OR TRIM(sd.uniqueid) = TRIM(p.uniqueid)
                        OR TRIM(sd.docno) = TRIM(p.docnoso))
                 WHERE (COALESCE(TRIM(p.uniqueidso), '') <> ''
                        OR COALESCE(TRIM(p.uniqueid), '') <> ''
                        OR COALESCE(TRIM(p.docnoso), '') <> '')
                   AND UPPER(TRIM(COALESCE(h.status, ''))) <> 'C'";

        $map = array();

        try {
            $rows = $this->db->query($sql)->getResultArray();
            foreach ($rows as $row) {
                $docno = trim((string) ($row['docno'] ?? ''));
                if ($docno !== '') {
                    $map[$docno] = true;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'soUsedDocnos: ' . $e->getMessage());
        }

        $cache = $map;

        return $map;
    }

    /** Cek satu SO sudah dipakai DO / Penjualan. */
    private function soIsUsedByTransaction($docno): bool
    {
        $docno = trim((string) $docno);

        if ($docno === '') {
            return false;
        }

        $used = $this->soUsedDocnos();

        return isset($used[$docno]);
    }

    function list_salesorder(){
        /* Monitoring SO: satu baris per detail barang (header + detail) */
        $list = $this->m_postsales->get_t_front_salesorder_line_view();

        /* SO yang sudah dipakai DO / Penjualan tidak boleh diupdate / dibatalkan */
        $usedDocnos = $this->soUsedDocnos();

        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;


        $kmenu = 'I.S.B.1';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView = isset($datadtl['dtl_akses']['a_view']) && trim($datadtl['dtl_akses']['a_view']) === 't';
        $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';
        $canDelete = isset($datadtl['dtl_akses']['a_delete']) && trim($datadtl['dtl_akses']['a_delete']) === 't';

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
            $cancelBtn  = '';
            $usedInfo   = '';

            // Status SO: F=FINAL USER, P=CETAK/PRINT, A=APPROVED, D=DISAPPROVED,
            // E=REVISION/EDITING, C=CANCEL, DO=DIPROSES DO
            $statusCode = strtoupper(trim((string) $lm->status));
            $isCancel   = ($statusCode === 'C');
            $isUsed     = isset($usedDocnos[$docno]) || $statusCode === 'DO';
            $isOwner    = ($nama !== '' && strcasecmp(trim((string) $lm->inputby), $nama) === 0);

            $updatableStatus   = in_array($statusCode, array('F', 'P', 'A', 'D', 'E'), true);
            $cancellableStatus = in_array($statusCode, array('F', 'P', 'A', 'D'), true);

            // =========================
            // Build button by access
            // =========================

            // Update diizinkan selama SO belum dipakai DO / Penjualan
            if ($canUpdate && $isOwner && !$isUsed && $updatableStatus) {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('sales/postsales/updateSalesOrder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This Sales Order : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Sales Order 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('sales/postsales/detailSalesOrder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail Sales Order : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail Sales Order 
                </a>';
            }

            if ($canPrint && (trim($status) == 'APPROVED' || trim($status) == 'CETAK/PRINT')) {
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('sales/postsales/show_salesorder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Preview Sales Order : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Preview Sales Order 
                </a>';
            }

            // Batal diizinkan selama SO belum dipakai DO / Penjualan
            if ($canDelete && $isOwner && !$isUsed && $cancellableStatus) {
                $cancelBtn =  '<a class="dropdown-item bg-danger" href="#" onclick="setToCancel(\'' . trim($lm->docno) . '\');">
                        <i class="fa fa-undo"></i> Batalkan Sales Order</a>';
            }

            if ($isUsed && !$isCancel && ($canUpdate || $canDelete)) {
                $usedInfo = '<a class="dropdown-item disabled text-muted" href="javascript:void(0)">
                        <i class="fa fa-lock"></i> Sudah dipakai DO / Penjualan (tidak bisa update / batal)</a>';
            }


            // if (trim($status) !== 'APPROVED' && trim($status) !== 'REVISION/EDITING') {
            //         $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
            //             <i class="fa fa-check-circle"></i> Approve</a>';
            // }

            if (trim($status) == 'APPROVED') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Disapprove</a>';
            }




            $menuContent = '';

            if ($isCancel) {

                // Dokumen CANCEL hanya boleh dilihat
                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                // selain CANCEL → tampilkan sesuai hak akses / aturan pemakaian
                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canApprove)   $menuContent .= $approveBtn;
                if ($canApprove)   $menuContent .= $disapproveBtn;
                if ($canDelete)   $menuContent .= $cancelBtn;
                $menuContent .= $usedInfo;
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

            $row[] = $dropdownMenu;
            $row[] = trim((string) $lm->docno);

            /* Customer / Destination */
            $custName = trim((string) $lm->nmcustomer);
            $custCode = trim((string) $lm->kdcustomer);
            $destName = trim((string) $lm->customerdestination);

            $custHtml = '<div class="so-list-cust"><b>' . htmlspecialchars($custName !== '' ? $custName : $custCode, ENT_QUOTES, 'UTF-8') . '</b>';

            if ($destName !== '' && strtoupper($destName) !== strtoupper($custName)) {
                $custHtml .= '<div class="so-list-sub">' . htmlspecialchars($destName, ENT_QUOTES, 'UTF-8') . '</div>';
            }

            $custHtml .= '</div>';

            $row[] = $custHtml;
            $row[] = trim((string) $lm->trader);
            $row[] = trim((string) $lm->enduser);

            /* Tanggal PO */
            $row[] = !empty(trim((string) $lm->docdate)) ? date('d-m-Y', strtotime(trim($lm->docdate))) : '';

            $row[] = trim((string) $lm->pocust);
            $row[] = trim((string) $lm->ordernumber);

            $grade = trim((string) $lm->grade);
            $row[] = $grade !== '' ? $grade : trim((string) $lm->gradecustomer);
            $row[] = trim((string) $lm->sizes);

            $row[] = '<div class="ratakanan">' . $this->soFormatGridNumber($lm->cutlhmm) . '</div>';

            $qtyUnit = strtoupper(trim((string) $lm->unit));
            $row[] = '<div class="ratakanan">' . $this->soFormatGridNumber($lm->qty)
                . ($qtyUnit !== '' ? ' <small class="text-muted">' . htmlspecialchars($qtyUnit, ENT_QUOTES, 'UTF-8') . '</small>' : '')
                . '</div>';

            $row[] = '<div class="ratakanan">' . $this->soFormatGridNumber($lm->harga) . '</div>';
            $row[] = '<div class="ratakanan">' . $this->soFormatGridNumber($lm->kurs) . '</div>';
            $row[] = '<div class="ratakanan">' . $this->soFormatGridNumber($lm->harga_rp_kg) . '</div>';

            /* Delivery Date */
            $row[] = !empty(trim((string) $lm->delivdate)) ? date('d-m-Y', strtotime(trim($lm->delivdate))) : '';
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
                case 'DIPROSES DO':
                    $badgeClass = 'badge-cetak ';
                    break;
                case 'DIPROSES PENJUALAN':
                    $badgeClass = 'badge-cetak ';
                    break;
                case 'CANCEL':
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
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_salesorder_line_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_salesorder_line_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    /* =========================================================
     * BALANCE ORDER — monitoring sisa qty pengiriman per detail SO.
     * ========================================================= */
    public function salesorder_balance_order()
    {
        $data['title'] = "Sales Order Balance Order";
        $nama = trim($this->session->get('nama'));
        $kodemenu = 'I.S.B.1';
        $versirelease = 'I.S.B.1/01';
        $releasedate = date('2025-04-12 00:00:00');
        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu; $data['version'] = $versidb;
        $data['message'] = '';
        $data['showUnfinish'] = '';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();
        return $this->template->render('sales/postsales/v_list_salesorder_balance_order', $data);
    }

    function list_salesorder_balance_order(){
        /* Balance Order: satu baris per detail SO + sisa qty pengiriman */
        $list = $this->m_postsales->get_t_front_salesorder_balance_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $docno     = trim((string) $lm->docno);
            $idurut    = (int) $lm->dtl_idurut;
            $statusDtl = strtoupper(trim((string) $lm->dtl_status));
            /* Sudah dijustifikasi: status 'C' atau ada catatan '[TOLERANCE ...]' */
            $justified = ($statusDtl === 'C')
                || (stripos((string) $lm->description, '[TOLERANCE') !== false);
            $balance   = (float) $lm->balance_order;
            $unit      = strtoupper(trim((string) $lm->unit));

            /* Checkbox (baris yang sudah dijustifikasi tidak bisa dipilih) */
            $row[] = '<div class="text-center"><input type="checkbox" class="so-bo-check" value="'
                . htmlspecialchars($docno . '|' . $idurut, ENT_QUOTES, 'UTF-8') . '"'
                . ($statusDtl === 'C' ? ' disabled title="Sudah dijustifikasi tolerance"' : '') . '></div>';

            $row[] = $no;

            /* No. SO */
            $row[] = '<b>' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '</b>';

            /* No. PO Customer (pocust) — kolom sendiri sebelum Tanggal */
            $row[] = htmlspecialchars(trim((string) $lm->pocust), ENT_QUOTES, 'UTF-8');

            $row[] = !empty(trim((string) $lm->docdate)) ? date('d-m-Y', strtotime(trim($lm->docdate))) : '';

            $custHtml = '<div class="so-bo-cust"><b>' . htmlspecialchars(trim((string) $lm->nmcustomer), ENT_QUOTES, 'UTF-8') . '</b>';
            $custHtml .= '<div class="so-bo-sub">' . htmlspecialchars(trim((string) $lm->kdcustomer), ENT_QUOTES, 'UTF-8') . '</div>';
            $custHtml .= '</div>';
            $row[] = $custHtml;

            $row[] = htmlspecialchars(trim((string) $lm->idbarang), ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars(trim((string) $lm->nmbarang), ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars(trim((string) $lm->grade), ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars(trim((string) $lm->sizes), ENT_QUOTES, 'UTF-8');
            $row[] = '<div class="text-center">' . htmlspecialchars($unit, ENT_QUOTES, 'UTF-8') . '</div>';

            $row[] = '<div class="ratakanan">' . $this->soFormatGridNumber($lm->qty) . '</div>';

            /* Kolom pengiriman (Deliveries) */
            for ($i = 1; $i <= 5; $i++) {
                $qtyField = 'd' . $i . '_qty';
                $docField = 'd' . $i . '_docno';
                $row[] = $this->soBalanceDeliveryCell($lm->$qtyField ?? 0, $lm->$docField ?? '');
            }

            $row[] = '<div class="ratakanan">' . $this->soFormatGridNumber($lm->total_delivery) . '</div>';

            $balanceClass = $balance > 0 ? 'so-bo-balance' : 'so-bo-balance-done';
            $row[] = '<div class="ratakanan ' . $balanceClass . '">' . $this->soFormatGridNumber($balance) . '</div>';

            $row[] = $this->soBalanceStatusHtml($statusDtl, $justified);

            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_salesorder_balance_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_salesorder_balance_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /* Update status detail SO (multi checkbox) — status 'C' = tutup baris, 'F' = aktif */
    public function updateStatusSalesOrderDtl()
    {
        $nama = trim($this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Session berakhir, silakan login ulang.']);
        }

        $status = strtoupper(trim((string) $this->request->getPost('status')));

        if (!in_array($status, ['F', 'C'], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Status tidak valid.']);
        }

        $items = $this->soBalanceParseItems($this->request->getPost('items'));

        if (count($items) === 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Pilih minimal satu baris data.']);
        }

        $updated = $this->m_postsales->update_salesorder_dtl_batch($items, $status, '', $nama);

        if ($updated < 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status detail sales order.']);
        }

        if ($updated === 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada baris detail yang terupdate.']);
        }

        $action = ($status === 'C') ? 'C' : 'U';
        $logged = array();

        foreach ($items as $item) {
            if (isset($logged[$item['docno']])) {
                continue;
            }

            $logged[$item['docno']] = true;
            $this->m_global->insertlogtrans($item['docno'], $action, 'I.S', 'I.S.B.1');
        }

        return $this->response->setJSON([
            'success' => true,
            'updated' => $updated,
            'message' => $updated . ' baris detail sales order berhasil diupdate.',
        ]);
    }

    /* Simpan justifikasi tolerance untuk baris detail SO terpilih */
    public function justifikasiToleranceSalesOrder()
    {
        $nama = trim($this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Session berakhir, silakan login ulang.']);
        }

        $items       = $this->soBalanceParseItems($this->request->getPost('items'));
        $justifikasi = trim((string) $this->request->getPost('justifikasi'));
        $status      = strtoupper(trim((string) $this->request->getPost('status')));

        if (count($items) === 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Pilih minimal satu baris data.']);
        }

        if ($justifikasi === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Justifikasi tolerance wajib diisi.']);
        }

        if (mb_strlen($justifikasi) > 500) {
            $justifikasi = mb_substr($justifikasi, 0, 500);
        }

        if ($status === '') {
            $status = 'C';
        }

        if (!in_array($status, ['F', 'C'], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Status tidak valid.']);
        }

        $note    = '[TOLERANCE ' . date('d-m-Y H:i') . ' - ' . $nama . '] ' . $justifikasi;
        $updated = $this->m_postsales->update_salesorder_dtl_batch($items, $status, $note, $nama);

        if ($updated < 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal menyimpan justifikasi tolerance.']);
        }

        if ($updated === 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada baris detail yang terupdate.']);
        }

        $action = ($status === 'C') ? 'C' : 'U';
        $logged = array();

        foreach ($items as $item) {
            if (isset($logged[$item['docno']])) {
                continue;
            }

            $logged[$item['docno']] = true;
            $this->m_global->insertlogtrans($item['docno'], $action, 'I.S', 'I.S.B.1');
        }

        return $this->response->setJSON([
            'success' => true,
            'updated' => $updated,
            'message' => 'Justifikasi tolerance berhasil disimpan untuk ' . $updated . ' baris detail.',
        ]);
    }

    /* =========================================================
     * POPUP INFORMASI DELIVERY ORDER (klik kolom Delivery 1..5)
     * ========================================================= */
    public function deliveryOrderBalanceInfo()
    {
        $nama = trim($this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Session berakhir, silakan login ulang.']);
        }

        $docno = trim((string) $this->request->getPost('docno'));

        if ($docno === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Nomor Delivery Order tidak valid.']);
        }

        $info = $this->m_postsales->q_deliveryorder_balance_info($docno);

        if ($info === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data Delivery Order ' . $docno . ' tidak ditemukan.',
            ]);
        }

        $header = $info['header'];
        $detail = $info['detail'];

        $rows      = array();
        $totalQty  = 0;
        $totalQtySo = 0;
        $no        = 0;

        foreach ($detail as $d) {
            $no++;
            $qty   = (float) ($d['qty'] ?? 0);
            $qtyso = (float) ($d['qtyso'] ?? 0);

            $totalQty   += $qty;
            $totalQtySo += $qtyso;

            $rows[] = array(
                'no'          => $no,
                'docnoso'     => trim((string) ($d['docnoso'] ?? '')),
                'idbarang'    => trim((string) ($d['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($d['nmbarang'] ?? '')),
                'idspec'      => trim((string) ($d['idspec'] ?? '')),
                'unit'        => trim((string) ($d['unit'] ?? '')),
                'qty'         => $this->soFormatGridNumber($qty),
                'qtyso'       => $this->soFormatGridNumber($qtyso),
                'description' => trim((string) ($d['description'] ?? '')),
            );
        }

        $docdate     = trim((string) ($header['docdate'] ?? ''));
        $inputdate   = trim((string) ($header['inputdate'] ?? ''));
        $statusDesc  = trim((string) ($header['status_desc'] ?? ''));
        $statusCode  = trim((string) ($header['status'] ?? ''));

        return $this->response->setJSON([
            'success' => true,
            'header'  => array(
                'docno'             => trim((string) ($header['docno'] ?? '')),
                'docdate'           => $docdate !== '' ? date('d-m-Y', strtotime($docdate)) : '',
                'docnoso'           => trim((string) ($header['docnoso'] ?? '')),
                'status'            => $statusCode,
                'status_desc'       => $statusDesc !== '' ? $statusDesc : $statusCode,
                'kdcustomer'        => trim((string) ($header['kdcust'] ?? $header['kdcustomer'] ?? '')),
                'nmcustomer'        => trim((string) ($header['nmcust'] ?? $header['nmcustomer'] ?? '')),
                'alamatcustomer'    => trim((string) ($header['alamatcust'] ?? $header['alamatcustomer'] ?? '')),
                'kdcustomerdeliv'   => trim((string) ($header['kdcustdeliv'] ?? $header['kdcustomerdeliv'] ?? '')),
                'nmcustomerdeliv'   => trim((string) ($header['nmcustdeliv'] ?? $header['nmcustomerdeliv'] ?? '')),
                'alamatdeliv'       => trim((string) ($header['alamatcustdeliv'] ?? $header['alamatcustomerdeliv'] ?? '')),
                'nmsalesman'        => trim((string) ($header['nmsalesman'] ?? $header['kdsalesman'] ?? '')),
                'nmbranch'          => trim((string) ($header['nmbranch'] ?? '')),
                'keterangan'        => trim((string) ($header['keterangan'] ?? '')),
                'inputby'           => trim((string) ($header['inputby'] ?? '')),
                'inputdate'         => $inputdate !== '' ? date('d-m-Y H:i', strtotime($inputdate)) : '',
            ),
            'detail'        => $rows,
            'total_row'     => count($rows),
            'total_qty'     => $this->soFormatGridNumber($totalQty),
            'total_qty_raw' => $totalQty,
            'total_qtyso'   => $this->soFormatGridNumber($totalQtySo),
        ]);
    }

    /* Parse item terpilih: JSON string / array "docno|idurut" */
    private function soBalanceParseItems($raw)
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : array();
        }

        if (!is_array($raw)) {
            return array();
        }

        $items = array();

        foreach ($raw as $value) {
            if (is_array($value)) {
                $docno  = trim((string) ($value['docno'] ?? ''));
                $idurut = (int) ($value['idurut'] ?? 0);
            } else {
                $parts  = explode('|', (string) $value);
                $docno  = trim((string) ($parts[0] ?? ''));
                $idurut = (int) ($parts[1] ?? 0);
            }

            if ($docno === '' || $idurut <= 0) {
                continue;
            }

            $items[$docno . '|' . $idurut] = array('docno' => $docno, 'idurut' => $idurut);
        }

        return array_values($items);
    }

    /* Cell qty pengiriman + dokumen DO (klik DO -> popup informasi pengiriman) */
    private function soBalanceDeliveryCell($qty, $docno)
    {
        if ((float) $qty <= 0) {
            return '<div class="ratakanan text-muted">-</div>';
        }

        $docno = trim((string) $docno);
        $html  = '<div class="ratakanan">' . $this->soFormatGridNumber($qty);

        if ($docno !== '') {
            $html .= '<div class="so-bo-sub"><a href="#" class="so-bo-do-link" data-docno="'
                . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8')
                . '" title="Klik untuk lihat informasi Delivery Order">'
                . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '</a></div>';
        }

        return $html . '</div>';
    }

    /* Badge status detail SO (justified = sudah ada justifikasi tolerance) */
    private function soBalanceStatusHtml($status, $justified = false)
    {
        $status    = strtoupper(trim((string) $status));
        $justified = $justified || ($status === 'C');

        switch ($status) {
            case 'C':
                $label = 'JUSTIFIKASI';
                $class = 'badge-success';
                break;
            case 'F':
                $label = $justified ? 'JUSTIFIKASI' : 'AKTIF';
                $class = $justified ? 'badge-success' : 'badge-info';
                break;
            case 'E':
                $label = 'REVISI';
                $class = 'badge-warning';
                break;
            default:
                $label = ($status === '') ? '-' : $status;
                $class = 'badge-secondary';
                break;
        }

        return '<div class="text-center"><span style="font-size:12px" class="badge ' . $class . '">'
            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span></div>';
    }

    function list_salesorder_apprv(){
        $list = $this->m_postsales->get_t_front_salesorder_apprv_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;


        $kmenu = 'I.S.B.1';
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

            if ($canUpdate && trim($status) === 'FINAL USER') {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('sales/postsales/updateSalesOrder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This Sales Order : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Sales Order 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('sales/postsales/detailSalesOrder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail Sales Order : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail Sales Order 
                </a>';
            }

            if ($canPrint && (trim($status) == 'APPROVED' || trim($status) == 'CETAK/PRINT')) {
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('sales/postsales/show_salesorder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print Sales Order : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print Sales Order 
                </a>';
            }


            // Approve hanya untuk dokumen berstatus FINAL USER (otoritas a_approve1)
            if (trim($status) === 'FINAL USER') {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
                        <i class="fa fa-check-circle"></i> Approve</a>';
            }

            if (trim($status) === 'APPROVED') {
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

            // Checkbox approve: hanya aktif untuk user dengan a_approve1 dan status FINAL USER
            $statusCodeApprv = strtoupper(trim((string) $lm->status));
            $chkCell = '<div class="text-center"><input type="checkbox" disabled></div>';
            if ($canApprove && $statusCodeApprv === 'F') {
                $chkCell = '<div class="text-center"><input type="checkbox" class="row-approve-so"'
                    . ' value="' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-status="' . htmlspecialchars($statusCodeApprv, ENT_QUOTES, 'UTF-8') . '"></div>';
            }

            $row[] = $chkCell;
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


            $row[] = $lm->kdcustomer;
            $row[] = $lm->nmcustomer;
            $row[] = $lm->alamatcustomer;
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

            $row[] = $lm->nmsalesman;
            $row[] = $lm->pocust;
            $row[] = $lm->keterangan;

            $row[] = $lm->nmbranch;
            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_salesorder_apprv_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_salesorder_apprv_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntrySalesOrder()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_postsales->q_salesorder_master_temp($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('sales/postsales/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $builder = $this->db->table('sc_tmp.salesorder');
        $builder_dtl = $this->db->table('sc_tmp.salesorder_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('sales/postsales/salesorder'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('sales/postsales/salesorder'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }

    }

    function addSalesOrder()
    {
        /* Penambahan Squence */
        $data['title']="Input Sales Order";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.1'; $versirelease='I.S.B.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.S.B.1'";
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
        $data['mst'] = $this->m_postsales->q_salesorder_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_postsales->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_postsales->q_salesorder_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_add_salesorder',$data);
    }


    public function getBranchInfoSalesOrder()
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
        $prefix = trim($konfigurasiUmum[0]['salesorder']) ?? '';
        $currcode = trim($konfigurasiUmum[0]['currcode']) ?? '';
        $idtax = trim($konfigurasiUmum[0]['idtax']) ?? '';

        $logindate = $this->session->get('logindate'); // dd-mm-yyyy
        $infix = date('ym', strtotime($logindate));

        return $this->response->setJSON([
            'success'      => true,
            'kode_suffix'  => $kodeSuffix,
            'infix'        => $infix,
            'logindate'        => $logindate,
            'prefix'        => $prefix,
            'konfigurasi_umum' => $konfigurasiUmum,
            'currcode' => $currcode,
            'idtax' => $idtax,

        ]);
    }

    public function getNextSuffixSalesOrder()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.salesorder')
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

    /* =========================================================
     * CABANG / JOB mengikuti session user login.
     * - User "01 JATIM TAMAN STEEL" boleh memakai cabang pilihan.
     * - User PLAN 1 / PLAN 2 (PLANT I / PLANT II) dipaksa memakai
     *   cabang session, walaupun request dimanipulasi.
     * ========================================================= */
    private function salesOrderResolveBranch($cabang)
    {
        $posted     = trim((string) $cabang);
        $sessionId  = trim((string) $this->session->get('idbranchjob'));
        $sessionKey = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $this->session->get('nmbranchjob'))));

        if ($sessionId === '' || $sessionKey === '') {
            return $posted;
        }

        $isPlantBranch      = strpos($sessionKey, 'PLANT') !== false
            || strpos($sessionKey, 'PLAN1') !== false
            || strpos($sessionKey, 'PLAN2') !== false;

        $isHeadOfficeBranch = ($sessionId === '01')
            || strpos($sessionKey, 'JATIMTAMANSTEEL') !== false;

        if (!$isHeadOfficeBranch || $isPlantBranch) {
            return $sessionId;
        }

        return ($posted !== '') ? $posted : $sessionId;
    }

    public function initSalesOrderHeader()
    {
        $nama = trim($this->session->get('nama'));

        $docno      = strtoupper($this->request->getPost('docno'));
        $docdate    = $this->request->getPost('docdate');
        $cabang     = $this->salesOrderResolveBranch($this->request->getPost('cabang'));
        $pemohon    = strtoupper($this->request->getPost('pemohon'));
        // $estpakai   = $this->request->getPost('estpakai');
        // $keterangan = strtoupper($this->request->getPost('keterangan'));

        if (!$docno || !$docdate || !$cabang) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Header belum lengkap'
            ]);
        }

        $builder = $this->db->table('sc_tmp.salesorder');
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



    public function saveSalesOrderDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = strtoupper(trim($this->request->getPost('docno')));
        // $docnopo = strtoupper(trim($this->request->getPost('docnopo')));
        $idurut = $this->request->getPost('idurut'); // HAPUS strtoupper, biarkan apa adanya

        // Tambahkan mode untuk membedakan add/edit dengan lebih jelas
        // $mode = $this->request->getPost('mode'); // 'add' atau 'edit'

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No. Jurnal tidak boleh kosong'
            ]);
        }

        // No. PO Customer wajib diisi sebelum input detail (mode ADD).
        // Mode EDIT (idurut terisi) tetap diizinkan agar baris lama dapat diperbaiki.
        if (empty($idurut) && trim((string) $this->request->getPost('pocust')) === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No. PO Customer wajib diisi sebelum input detail'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.salesorder');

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

            /* Open price mengikuti grade customer (sc_mst.gradecust.isopenprice) */
            $gradecustomer = $this->soClip(strtoupper(trim((string) $this->request->getPost('gradecustomer'))), 20);
            $isopenprice   = $this->m_postsales->getGradeOpenPrice($gradecustomer) ? 'YES' : 'NO';

            try {
                $builderHeader->insert([
                    'docno'     => $this->soClip($docno, 30),
                    'cabang'     => $this->salesOrderResolveBranch($this->request->getPost('cabang')),
                    'docdate'   => date('Y-m-d', strtotime(trim($this->request->getPost('docdate')))),
                    'delivdate'   => date('Y-m-d', strtotime(trim($this->request->getPost('delivdate')))),
                    'jthtempo'     => $this->soToNumber($this->request->getPost('jthtempo')),
                    'isinclusive'     => $isinclusive,
                    'isopenprice'     => $isopenprice,

                    'kdcustomer'    => $this->soClip(strtoupper((string) $this->request->getPost('kdcustomer')), 20),
                    'nmcustomer'    => $this->soClip(strtoupper((string) $this->request->getPost('nmcustomer')), 100),
                    'alamatcustomer'    => strtoupper((string) $this->request->getPost('alamatcustomer')),
                    // 'alamatkirim'    => strtoupper($this->request->getPost('alamatkirim')),
                    'customerdestination'      => $this->soClip(strtoupper((string) $this->request->getPost('customerdestination')), 150),
                    'trader'                   => $this->soClip(strtoupper((string) $this->request->getPost('trader')), 150),
                    'enduser'                  => $this->soClip(strtoupper((string) $this->request->getPost('enduser')), 150),
                    'idtax'    => $this->soClip(strtoupper((string) $this->request->getPost('idtax')), 20),
                    'kdsalesman'    => $this->soClip($this->request->getPost('kdsalesman'), 20),
                    'gradecustomer'    => $gradecustomer,
                    'currcode'    => $this->soClip(strtoupper((string) $this->request->getPost('currcode')), 10),
                    'kurs'    => $this->soToNumber($this->request->getPost('kurs')),
                    'keterangan'    => strtoupper((string) $this->request->getPost('keterangan')),
                    'pocust'    => $this->soClip(strtoupper((string) $this->request->getPost('pocust')), 50),
                    'ordernumber' => $this->soClip(strtoupper((string) $this->request->getPost('ordernumber')), 20),
                    'nodp'    => $this->soClip(strtoupper((string) $this->request->getPost('nodp')), 50),
                    'status'    => 'E',
                    'inputby'   => $this->soClip($nama, 50),
                    'inputdate' => date('Y-m-d H:i:s')
                ]);
            } catch (\Throwable $e) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan header: ' . $e->getMessage()
                ]);
            }

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.salesorder_dtl');
        // $insertCount = 0;
        $message = '';

        // CEK MODE: ADD atau EDIT
        if (!empty($idurut)) {
            $uniqueid = $this->request->getPost('uniqueid');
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
            $bomdesc = strtoupper($this->request->getPost('bomdesc'));
            $idprincipal = strtoupper($this->request->getPost('idprincipal'));
            $idgudang = strtoupper($this->request->getPost('idgudang'));
            $idspec = strtoupper($this->request->getPost('idspec'));


            // Ambil kurs dari header SO
            $soHeader = $builderHeader->select('kurs, idtax')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()->getRowArray();
            $kurs = $soHeader['kurs'] ?? 0;
            $idtax = $soHeader['idtax'] ?? '';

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

            $updateDetail = [
                'qty'          => $qty,
                // 'qtybonus'     => $qtybonus,
                'harga'        => $harga,
                'multidisc'    => $multidisc,
                'nilai'        => $nilai,
                'nilaikonversi' => $nilaikonversi,  // Tambahkan ini
                'nilaipajak'   => $nilaipajak,      // Tambahkan ini
                'kurs'          => strtoupper((string) $this->request->getPost('kurs')),
                'idtax'         => strtoupper((string) $this->request->getPost('idtax')),
                'currcode'      => strtoupper((string) $this->request->getPost('currcode')),
                // 'volitem'      => $volitem,

                // 'biaya'      => $biaya,
                // 'biaya2'      => $biaya2,
                'idprincipal'      => $idprincipal,
                'idgudang'      => $idgudang,
                'idspec'      => $idspec,

                'bomdesc' => $bomdesc,
                'updateby'     => $nama,
                'updatedate'   => date('Y-m-d H:i:s')
            ];

            /* Grade / Sizes / Cut L / Unit L / Nama Item Cust hanya diperbarui
               bila dikirim form (modal detail lama tidak memiliki field ini). */
            $soOptionalTextFields = [
                'grade'        => 50,
                'sizes'        => 50,
                'unitlh'       => 20,
                'nameitemcust' => 100,
            ];

            foreach ($soOptionalTextFields as $soField => $soLen) {
                if ($this->request->getPost($soField) !== null) {
                    $updateDetail[$soField] = $this->soClip(strtoupper((string) $this->request->getPost($soField)), $soLen);
                }
            }

            /* Unit L selalu diisi MM (input readonly di form). */
            if (isset($updateDetail['unitlh']) && $updateDetail['unitlh'] === '') {
                $updateDetail['unitlh'] = 'MM';
            }

            if ($this->request->getPost('cutlhmm') !== null) {
                $updateDetail['cutlhmm'] = $this->soToNumber($this->request->getPost('cutlhmm'));
            }

            // ETD / ETA hanya diperbarui bila dikirim form (modal update tidak memilikinya)
            if ($this->request->getPost('etd') !== null) {
                $updateDetail['etd'] = $this->soNormalizeDate($this->request->getPost('etd'));
            }

            if ($this->request->getPost('eta') !== null) {
                $updateDetail['eta'] = $this->soNormalizeDate($this->request->getPost('eta'));
            }

            try {
                $builderDetail
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('uniqueid', $uniqueid)
                    ->update($updateDetail);
            } catch (\Throwable $e) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal mengubah detail: ' . $e->getMessage()
                ]);
            }





            $message = 'Data berhasil diupdate';

        } else {

            // =====================================================
            // MODE ADD - INSERT DATA DARI PP
            // =====================================================
            $idbarang    = $this->soClip($this->request->getPost('idbarang'), 30);
            $nmbarang    = $this->soClip(strtoupper((string) $this->request->getPost('nmbarang')), 150);
            $unit        = $this->soClip(strtoupper((string) $this->request->getPost('unit')), 20);
            $grade       = $this->soClip(strtoupper((string) $this->request->getPost('grade')), 50);
            $sizes       = $this->soClip(strtoupper((string) $this->request->getPost('sizes')), 50);
            $cutlhmm     = $this->soToNumber($this->request->getPost('cutlhmm'));
            $unitlh      = $this->soClip(strtoupper((string) $this->request->getPost('unitlh')), 20);
            if ($unitlh === '') {
                $unitlh = 'MM';
            }
            $nameitemcust = $this->soClip(strtoupper((string) $this->request->getPost('nameitemcust')), 100);
            $qty         = $this->request->getPost('qty');
            $harga       = $this->request->getPost('harga') ?: 0;
            $multidisc   = $this->request->getPost('multidisc') ?: 0;
            $nilai       = $this->request->getPost('nilai') ?: 0;
            $bomdesc = strtoupper($this->request->getPost('bomdesc'));
            $idprincipal = strtoupper($this->request->getPost('idprincipal'));
            $idgudang = strtoupper($this->request->getPost('idgudang'));
            $idspec = strtoupper($this->request->getPost('idspec'));


            // Ambil kurs dari header SO
            $soHeader = $builderHeader->select('kurs, idtax')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()->getRowArray();
            $kurs = $soHeader['kurs'] ?? 0;
            $idtax = $soHeader['idtax'] ?? '';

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



            /* Urutan tampilan detail (idurut_view) = MAX + 1 per dokumen */
            $maxViewRow = $db->table('sc_tmp.salesorder_dtl')
                ->select('COALESCE(MAX(idurut_view), 0) AS max_view')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            $idurutView = (int) ($maxViewRow['max_view'] ?? 0) + 1;

            $inputdate = date('Y-m-d H:i:s');
            $rawUnique = $nmbarang
                . '|' . $docno
                . '|' . $nama
                . '|' . $inputdate;

            /* uniqueid bertipe varchar(50), sedangkan hash sha256 = 64 karakter.
               Wajib dipotong, kalau tidak INSERT gagal ("value too long for
               character varying(50)") dan seluruh transaksi ikut batal. */
            $uniqueid  = substr(hash('sha256', $rawUnique), 0, 50);


            // 🔹 INSERT (nilai string dibatasi panjang kolom agar aman di PostgreSQL)
            try {
                $saved = $builderDetail->insert([
                    'docno'       => $this->soClip($docno, 30),
                    'idbarang'    => $this->soClip($idbarang, 30),
                    'nmbarang'    => $this->soClip($nmbarang, 150),
                    'grade'       => $grade,
                    'sizes'       => $sizes,
                    'cutlhmm'     => $cutlhmm,
                    'unitlh'      => $unitlh,
                    'nameitemcust' => $nameitemcust,
                    'unit'        => $this->soClip($unit, 20),
                    'qty'         => $qty,
                    'multidisc'         => $multidisc,
                    'harga'         => $harga,
                    'idprincipal'      => $this->soClip($idprincipal, 20),
                    'idgudang'      => $this->soClip($idgudang, 20),
                    'idspec'      => $this->soClip($idspec, 50),
                    'etd'         => $this->soNormalizeDate($this->request->getPost('etd')),
                    'eta'         => $this->soNormalizeDate($this->request->getPost('eta')),
                    'nilai'         => $nilai,
                    'nilaipajak'         => $nilaipajak,
                    'nilaikonversi'         => $nilaikonversi,
                    'kurs'          => $this->soToNumber($this->request->getPost('kurs')),
                    'idtax'         => $this->soClip(strtoupper((string) $this->request->getPost('idtax')), 20),
                    'currcode'      => $this->soClip(strtoupper((string) $this->request->getPost('currcode')), 10),
                    'bomdesc' => $bomdesc,
                    'idurut_view' => $idurutView,
                    'status'      => 'F',
                    'inputby'     => $this->soClip($nama, 50),
                    'inputdate'   => date('Y-m-d H:i:s'),
                    'uniqueid'    => $uniqueid
                ]);
            } catch (\Throwable $e) {
                /* Rollback wajib: kalau transaksi PostgreSQL dibiarkan gagal,
                   query berikutnya (termasuk write session) ikut error dan
                   halaman membalas 500. */
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan detail: ' . $e->getMessage()
                ]);
            }

            if ($saved === false) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan detail, periksa kembali data yang diinput.'
                ]);
            }

            $message = "item berhasil ditambahkan";
        }

        $salesorderHeader = $builderHeader->select('idtax')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()->getRowArray();

        $idtax = $salesorderHeader['idtax'] ?? '';

        // Hitung total DPP (sum nilai dari po_dtl)
        $builderTotalDpp = $db->table('sc_tmp.salesorder_dtl');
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

        // Update header SalesOrder
        $headerUpdate = [
            'dpp' => number_format($dpp, 4, '.', ''),
            'jumlahpajak' => number_format($jumlahPajak, 4, '.', ''),
            'total' => number_format($total, 4, '.', ''),
            'updateby' => $nama,
            'updatedate' => date('Y-m-d H:i:s')
        ];

        /* Customer Destination / Trader / End User hanya ikut diupdate bila
           dikirim oleh form (halaman detail memakai form terpisah). */
        foreach (['customerdestination', 'trader', 'enduser'] as $soField) {
            if ($this->request->getPost($soField) !== null) {
                $headerUpdate[$soField] = $this->soClip(strtoupper((string) $this->request->getPost($soField)), 150);
            }
        }

        /* Order Number (header) hanya diupdate bila dikirim oleh form. */
        if ($this->request->getPost('ordernumber') !== null) {
            $headerUpdate['ordernumber'] = $this->soClip(strtoupper((string) $this->request->getPost('ordernumber')), 20);
        }

        $builderHeader->where('docno', $docno)->where('inputby', $nama)->update($headerUpdate);

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'message' => $message
        ]);
    }


    public function recalculate_tax_temp()
    {
        $db   = db_connect();
        $nama = trim($this->session->get('nama'));
        $idtax = strtoupper(trim($this->request->getPost('idtax')));

        // Cek apakah sc_tmp.salesorder (header temp) ada
        $builderHeader = $db->table('sc_tmp.salesorder');
        $header = $builderHeader->where('inputby', $nama)->get()->getRowArray();

        if (empty($header)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Header temp belum ada, skip update detail.'
            ]);
        }

        // Cek apakah sc_tmp.salesorder_dtl ada data
        $builderDetail = $db->table('sc_tmp.salesorder_dtl');
        $countDetail = $builderDetail->where('inputby', $nama)->countAllResults(false);

        if ($countDetail <= 0) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Detail temp belum ada, skip update.'
            ]);
        }

        // Ambil total persentase pajak dari sc_mst.tax_dtl
        $totalPersentase = 0;
        if (!empty($idtax) && $idtax !== 'NON') {
            $taxDetails = $db->table('sc_mst.tax_dtl')
                ->select('percentation')
                ->where('idtax', $idtax)
                ->get()
                ->getResultArray();

            foreach ($taxDetails as $tax) {
                $totalPersentase += (float) ($tax['percentation'] ?? 0);
            }
        }

        // Ambil semua detail milik user
        $details = $builderDetail
            ->select('uniqueid, nilai')
            ->where('inputby', $nama)
            ->get()
            ->getResultArray();

        // Update per baris
        foreach ($details as $row) {
            $nilai = (float) $row['nilai'];

            if ($totalPersentase > 0 && $nilai > 0) {
                $nilaipajak = $nilai * $totalPersentase / 100;
            } else {
                // NON pajak → nilaipajak = 0 (atau = nilai, tergantung bisnis)
                $nilaipajak = 0;
            }

            $builderDetail
                ->where('uniqueid', $row['uniqueid'])
                ->where('inputby', $nama)
                ->update([
                    'idtax'      => $idtax,
                    'nilaipajak' => $nilaipajak,
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s'),
                ]);
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Update $countDetail baris berhasil.",
            'count'   => $countDetail,
            'percent' => $totalPersentase,
        ]);
    }


    public function updateStatusSalesOrder()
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

        /* =====================================================================
         * OTORITAS APPROVAL
         * Approve (A) & Disapprove/Reject (F) hanya untuk user yang memiliki
         * hak a_approve1 = 't' pada sc_mst.role_permissions kodemenu I.S.B.1
         * ===================================================================== */
        $roleApv    = trim((string) $this->session->get('roleid'));
        $aksesApv   = $this->m_role->detail_user_akses($roleApv, 'I.S.B.1')->getRowArray();
        $canApprove = isset($aksesApv['a_approve1']) && trim($aksesApv['a_approve1']) === 't';

        if (($status === 'A' || $status === 'F') && !$canApprove) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Anda tidak berhak melakukan approval Sales Order (a_approve1 tidak aktif untuk role ' . $roleApv . ').'
            ]);
        }

        $db = \Config\Database::connect();
        $so = $db->table('sc_trx.salesorder')->where('docno', $docno)->get()->getRowArray();

        if (!$so) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sales Order ' . $docno . ' tidak ditemukan'
            ]);
        }

        $current = strtoupper(trim((string) ($so['status'] ?? '')));
        $owner   = trim((string) ($so['inputby'] ?? ''));

        /* ===== VALIDASI TRANSISI STATUS APPROVAL ===== */
        if ($status === 'A' && !in_array($current, array('F', 'D'), true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sales Order berstatus ' . ($current === '' ? '-' : $current) . ' tidak dapat di-approve (harus FINAL USER).'
            ]);
        }

        if ($status === 'F' && !in_array($current, array('A', 'P'), true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sales Order berstatus ' . ($current === '' ? '-' : $current) . ' tidak dapat di-disapprove.'
            ]);
        }

        if ($current === 'C') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sales Order sudah berstatus CANCEL'
            ]);
        }

        if ($status === 'C') {
            if ($current === 'DO') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sales Order sudah diproses DO, tidak dapat dibatalkan'
                ]);
            }

            if ($current === 'E') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sales Order sedang dalam revisi/editing. Batalkan dari halaman input Sales Order.'
                ]);
            }

            if ($owner !== '' && $nama !== '' && strcasecmp($owner, $nama) !== 0) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Hanya user yang menginput Sales Order ini yang dapat membatalkan'
                ]);
            }

            if ($this->soIsUsedByTransaction($docno)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Sales Order ' . $docno . ' sudah dipakai transaksi Delivery Order / Penjualan, tidak dapat dibatalkan'
                ]);
            }
        }

        $info = array(
            'status'     => $status,
            'updateby'   => $nama,
            'updatedate' => date('Y-m-d H:i:s'),
        );

        // Untuk CANCEL: normalisasi ke FINAL USER dulu agar trigger mencatat F -> C
        if ($status === 'C' && $current !== 'F') {
            $db->table('sc_trx.salesorder')->where('docno', $docno)->update(array(
                'status'     => 'F',
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s'),
            ));
        }

        $builder = $db->table('sc_trx.salesorder');
        $builder->where('docno', $docno);
        $update = $builder->update($info);

        if ($update) {
            // ===============================
            // LOG MENGGUNAKAN FUNGSI HELPER
            // ===============================
            $this->m_global->insertlogtrans(
                $docno,
                $action,           // A / R / C (1 huruf)
                'I.S',             // kode module dari menuprg
                'I.S.B.1'          // kode menu untuk SO
            );

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }



    /**
     * Approve beberapa Sales Order sekaligus (checkbox pada tab
     * "Daftar SO Belum Approve" halaman /sales/postsales/salesorder).
     *
     * Otoritas mengikuti pola menu PP:
     * sc_mst.role_permissions -> kodemenu = 'I.S.B.1' dan a_approve1 = 't'.
     */
    public function approveMultiSalesOrder()
    {
        $docnos   = $this->request->getPost('docnos');
        $statuses = $this->request->getPost('statuses');

        if (!is_array($docnos) || empty($docnos)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ada dokumen yang dipilih'
            ]);
        }

        $role = trim((string) $this->session->get('roleid'));
        $nama = trim((string) $this->session->get('nama'));

        /* ===== Otoritas approval (a_approve1 pada kodemenu I.S.B.1) ===== */
        $akses = $this->m_role->detail_user_akses($role, 'I.S.B.1')->getRowArray();
        if (!isset($akses['a_approve1']) || trim($akses['a_approve1']) !== 't') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Anda tidak berhak melakukan approval Sales Order (a_approve1 tidak aktif untuk role ' . $role . ').'
            ]);
        }

        $db       = \Config\Database::connect();
        $approved = array();
        $failed   = array();

        foreach ($docnos as $i => $docnoRaw) {
            $docno = trim((string) $docnoRaw);
            if ($docno === '') {
                continue;
            }

            $expect = isset($statuses[$i]) ? strtoupper(trim((string) $statuses[$i])) : 'F';
            if ($expect === '') {
                $expect = 'F';
            }

            $row = $db->table('sc_trx.salesorder')
                ->select('docno, status, inputby')
                ->where('docno', $docno)
                ->get()->getRowArray();

            if (!$row) {
                $failed[] = array('docno' => $docno, 'message' => 'Sales Order ' . $docno . ' tidak ditemukan.');
                continue;
            }

            $current = strtoupper(trim((string) ($row['status'] ?? '')));

            /* SO yang statusnya sudah berubah (diproses user lain) dilewati */
            if ($current !== $expect) {
                $failed[] = array(
                    'docno'   => $docno,
                    'message' => 'SO ' . $docno . ' sudah berubah status menjadi ' . ($current === '' ? '-' : $current) . '.'
                );
                continue;
            }

            /* Hanya dokumen FINAL USER / DISAPPROVED yang boleh di-approve */
            if (!in_array($current, array('F', 'D'), true)) {
                $failed[] = array(
                    'docno'   => $docno,
                    'message' => 'SO ' . $docno . ' berstatus ' . ($current === '' ? '-' : $current) . ', tidak dapat di-approve.'
                );
                continue;
            }

            $db->transBegin();

            $db->table('sc_trx.salesorder')
                ->where('docno', $docno)
                ->where('status', $expect)
                ->update(array(
                    'status'     => 'A',
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s'),
                ));

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                $failed[] = array(
                    'docno'   => $docno,
                    'message' => 'SO ' . $docno . ' gagal di-approve (sudah diproses user lain).'
                );
                continue;
            }

            /* Log transaksi (action A = APPROVE, modul I.S, menu I.S.B.1) */
            $this->m_global->insertlogtrans($docno, 'A', 'I.S', 'I.S.B.1');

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


    function updateSalesOrder()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $docno = $this->request->getGet('id');
        $docno = $docno ? @hex2bin($docno) : '';
        $docno = trim((string) $docno);

        if ($docno === '') {
            session()->setFlashdata('periode_error', 'Nomor Sales Order tidak valid.');
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }

        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_postsales->q_salesorder_master($param)->getRowArray();

        if (!$dtl) {
            session()->setFlashdata('periode_error', 'Sales Order ' . $docno . ' tidak ditemukan.');
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }

        $status = strtoupper(trim((string) ($dtl['status'] ?? '')));
        $owner  = trim((string) ($dtl['inputby'] ?? ''));

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_postsales->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }

        if ($owner !== '' && $nama !== '' && strcasecmp($owner, $nama) !== 0) {
            session()->setFlashdata('periode_error',
                'Sales Order ' . $docno . ' bukan milik user login, tidak dapat diupdate.'
            );
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }

        if ($status === 'C') {
            session()->setFlashdata('periode_error',
                'Sales Order ' . $docno . ' sudah berstatus CANCEL, tidak dapat diupdate.'
            );
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }

        /* SO yang sudah dipakai DO / Penjualan tidak boleh diupdate */
        if ($status === 'DO' || $this->soIsUsedByTransaction($docno)) {
            session()->setFlashdata('periode_error',
                'Sales Order ' . $docno . ' sudah dipakai transaksi Delivery Order / Penjualan. Update tidak dapat dilakukan.'
            );
            return redirect()->to(base_url('sales/postsales/salesorder'));
        }

        // Sudah dalam revisi/editing: langsung buka halaman input
        if ($status === 'E') {
            return redirect()->to(base_url('sales/postsales/addSalesOrder'));
        }

        $now = date('Y-m-d H:i:s');

        /* Normalisasi ke FINAL USER dulu agar trigger revisi F -> E
           menyalin header + detail SO ke sc_tmp (mekanisme edit existing). */
        if ($status !== 'F') {
            $this->db->table('sc_trx.salesorder')
                ->where('docno', $docno)
                ->update(array(
                    'status'     => 'F',
                    'updateby'   => $nama,
                    'updatedate' => $now,
                ));
        }

        $this->db->table('sc_trx.salesorder')
            ->where('docno', $docno)
            ->update(array(
                'status'     => 'E',
                'updateby'   => $nama,
                'updatedate' => $now,
            ));

        return redirect()->to(base_url('sales/postsales/addSalesOrder'));
    }

    function showing_salesordertrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_salesorder_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_salesordertemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_postsales->q_salesorder_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_salesorder_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_postsales->q_salesorder_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_salesorder_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.salesorder_dtl')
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

    public function delete_salesorder_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.salesorder_dtl');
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
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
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

            // ======================================
            // CEK HEADER MASIH DRAFT (belum final)
            // ======================================
            $headerRow = $db->table('sc_tmp.salesorder')
                ->select('status')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            if (!$headerRow || strtoupper(trim($headerRow['status'])) === 'F') {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen sudah final, tidak dapat diubah'
                ]);
            }

            // ======================================
            // DELETE DETAIL
            // ======================================
            $builder
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->delete();

            $sisa = $db->table('sc_tmp.salesorder_dtl')
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->countAllResults();

            if ($sisa > 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            // ======================================
            // RECALCULATE HEADER
            // ======================================
            $builderHeader = $db->table('sc_tmp.salesorder');

            $salesorderHeader = $builderHeader
                ->select('idtax')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            $idtax = $salesorderHeader['idtax'] ?? '';

            $builderTotalDpp = $db->table('sc_tmp.salesorder_dtl');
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
                    'dpp'         => number_format($dpp, 4, '.', ''),
                    'jumlahpajak' => number_format($jumlahPajak, 4, '.', ''),
                    'total'       => number_format($total, 4, '.', ''),
                    'updateby'    => $nama,
                    'updatedate'  => date('Y-m-d H:i:s')
                ]);

            $db->transCommit();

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

    /* =====================================================
     * OPEN PRICE MENGIKUTI GRADE CUSTOMER
     * ===================================================== */

    /* Info grade customer + flag open price (dipakai saat pilih customer) */
    public function getCustomerGradeInfo()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Session login tidak ditemukan'
            ]);
        }

        $kdcustomer = trim((string) $this->request->getGet('kdcustomer'));
        $grade      = strtoupper(trim((string) $this->request->getGet('grade')));

        if ($grade === '' && $kdcustomer !== '') {
            $grade = strtoupper($this->m_postsales->getCustomerGrade($kdcustomer));
        }

        return $this->response->setJSON([
            'success'     => true,
            'grade'       => $grade,
            'isopenprice' => $this->m_postsales->getGradeOpenPrice($grade) ? 'YES' : 'NO'
        ]);
    }

    /* Ubah grade pada draft (temp) + simpan flag open price hasil derivasi grade */
    public function changeGradeTemp()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Session login tidak ditemukan'
            ]);
        }

        $docno = strtoupper(trim((string) $this->request->getPost('docno')));
        $grade = strtoupper(trim((string) $this->request->getPost('grade')));

        if ($grade === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Transaction Grade wajib diisi'
            ]);
        }

        $isopenprice = $this->m_postsales->getGradeOpenPrice($grade) ? 'YES' : 'NO';
        $saved       = false;

        if ($docno !== '') {
            $exists = $this->db->table('sc_tmp.salesorder')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->countAllResults();

            if ($exists > 0) {
                $this->db->transStart();

                $this->db->table('sc_tmp.salesorder')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update([
                        'gradecustomer' => $grade,
                        'isopenprice'   => $isopenprice,
                        'updateby'      => $nama,
                        'updatedate'    => date('Y-m-d H:i:s')
                    ]);

                $this->db->transComplete();

                $saved = true;
            }
        }

        return $this->response->setJSON([
            'success'     => true,
            'saved'       => $saved,
            'grade'       => $grade,
            'isopenprice' => $isopenprice,
            'message'     => 'Transaction Grade berhasil diubah'
        ]);
    }

    /* Pindahkan urutan detail draft memakai idurut_view (tombol ▲ / ▼) */
    public function moveDetailOrder()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Session login tidak ditemukan'
            ]);
        }

        $uniqueid  = trim((string) $this->request->getPost('uniqueid'));
        $direction = strtolower(trim((string) $this->request->getPost('direction')));

        if ($uniqueid === '' || ! in_array($direction, ['up', 'down'], true)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter urutan tidak valid'
            ]);
        }

        $rowDetail = $this->db->table('sc_tmp.salesorder_dtl')
            ->select('docno')
            ->where('uniqueid', $uniqueid)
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

        $rowHeader = $this->db->table('sc_tmp.salesorder')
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
            $orderRow = $this->m_postsales->getSalesOrderDetailOrder($docno, $nama);

            $ids = [];
            foreach ($orderRow as $item) {
                $ids[] = (string) $item['uniqueid'];
            }

            $index = array_search($uniqueid, $ids, true);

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
                    'message' => 'Urutan sudah berada di batas'
                ]);
            }

            $swap         = $ids[$index];
            $ids[$index]  = $ids[$target];
            $ids[$target] = $swap;

            /* Tulis ulang idurut_view 1..N agar urutan konsisten dan tanpa nilai kosong */
            $seq = 1;
            foreach ($ids as $id) {
                $this->db->table('sc_tmp.salesorder_dtl')
                    ->where('uniqueid', $id)
                    ->where('inputby', $nama)
                    ->update(['idurut_view' => $seq]);

                $seq++;
            }

            $this->db->transCommit();

            return $this->response->setJSON([
                'status'  => true,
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

    /* Format angka grid detail: maksimal 4 desimal, tanpa nol di belakang koma
       (5.0000 -> 5, 5.5000 -> 5.5). Desimal memakai titik, ribuan memakai koma. */
    private function soFormatGridNumber($value, $decimals = 4)
    {
        $text = number_format((float) $value, $decimals, '.', ',');

        if (strpos($text, '.') !== false) {
            $text = rtrim(rtrim($text, '0'), '.');
        }

        return ($text === '' || $text === '-0') ? '0' : $text;
    }

    /* Normalisasi tanggal dari form: input date (Y-m-d) atau teks (d-m-Y / d/m/Y) */
    private function soNormalizeDate($value)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date instanceof \DateTime && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    /* Potong nilai string sesuai panjang kolom PostgreSQL (varchar).
       Mencegah error "value too long for character varying(n)". */
    private function soClip($value, int $length)
    {
        if ($value === null) {
            return null;
        }

        $value = (string) $value;

        return (mb_strlen($value) > $length) ? mb_substr($value, 0, $length) : $value;
    }

    /* Konversi input POST ke angka; string kosong / bukan angka menjadi default
       (mencegah error "invalid input syntax for type numeric" di PostgreSQL). */
    private function soToNumber($value, $default = 0)
    {
        $value = trim((string) $value);

        if ($value === '' || !is_numeric($value)) {
            return $default;
        }

        return $value + 0;
    }

    function list_tmp_salesorder_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_salesorder_dtl_temp_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueid;
            //item
            // $row[] = $lm->docnopo;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = trim((string) $lm->grade);
            $row[] = trim((string) $lm->sizes);
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->cutlhmm) . '</div>';
            $row[] = trim((string) $lm->unitlh) !== '' ? trim((string) $lm->unitlh) : 'MM';
            $row[] = trim((string) $lm->nameitemcust);
            $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->qty) . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->harga) . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. $this->soFormatGridNumber($lm->nilai) . '</div>';
            $row[] = '<div class="text-center">'. ($lm->etd ? date('d-m-Y', strtotime($lm->etd)) : '') . '</div>';
            $row[] = '<div class="text-center">'. ($lm->eta ? date('d-m-Y', strtotime($lm->eta)) : '') . '</div>';
            $row[] = '<div class="text-center">'. trim((string) $lm->idgudang) . '</div>';
            $row[] = $lm->bomdesc;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_salesorder_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_salesorder_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_salesorder_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_salesorder_dtl_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            // $row[] = $lm->docnopo;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            // Grade / Sizes / Cut L / Unit L / Nama Item (PO) — sama dengan grid
            // inline add Sales Order (kolom char() di TRIM karena blank-padded).
            $row[] = trim((string) $lm->grade);
            $row[] = trim((string) $lm->sizes);
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->cutlhmm) . '</div>';
            $row[] = trim((string) $lm->unitlh) !== '' ? trim((string) $lm->unitlh) : 'MM';
            $row[] = trim((string) $lm->nameitemcust);
            $row[] = $lm->idprincipal;
            $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->qty) . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->harga) . '</div>';
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->multidisc) . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. $this->soFormatGridNumber($lm->nilai) . '</div>';
            $row[] = '<div class="text-center">'. ($lm->etd ? date('d-m-Y', strtotime($lm->etd)) : '') . '</div>';
            $row[] = '<div class="text-center">'. ($lm->eta ? date('d-m-Y', strtotime($lm->eta)) : '') . '</div>';
            $row[] = '<div class="text-center">'. trim((string) $lm->idgudang) . '</div>';
            $row[] = $lm->bomdesc;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;

        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_salesorder_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_salesorder_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntrySalesOrder(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $builder = $this->db->table('sc_tmp.salesorder');

        // Ambil header draft milik user (bind via Query Builder, hindari interpolasi SQL)
        $headerRow = $builder
            ->where('inputby', $nama)
            ->orderBy('inputdate', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $status = $headerRow ? trim($headerRow['status']) : '';
        $docno  = $headerRow ? trim($headerRow['docno']) : '';
        $isUpdateDoc = ($docno !== '' && $this->db->table('sc_trx.salesorder')->where('docno', $docno)->countAllResults() > 0);

        // Detail tidak valid (unit kosong / qty 0 / nmbarang kosong / harga 0 / nilai 0)
        $cek = $this->db->table('sc_tmp.salesorder_dtl')
            ->where('inputby', $nama)
            ->groupStart()
            ->where('unit', '')
            ->orWhere('qty', '0.00')
            ->orWhere('qty', '0')
            ->orWhere('nmbarang', '')
            ->orWhere('harga', '0.00')
            ->orWhere('harga', '0')
            ->orWhere('nilai', '0.00')
            ->orWhere('nilai', '0')
            ->groupEnd()
            ->countAllResults();

        // Total detail
        $cek2 = $this->db->table('sc_tmp.salesorder_dtl')
            ->where('inputby', $nama)
            ->countAllResults();

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.S.B.1');
        $builder_trxerror->delete();


        if (($status==='E' and $cek > 0) or ($cek2 <= 0))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek,
                'nomorakhir2' => $cek2,
                'modul' => 'I.S.B.1',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/sales/postsales/addSalesOrder'));
        } else {
            // Ambil dari request POST
            // $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            // $docdate   = trim($this->request->getPost('docdate'));
            $delivdate   = trim($this->request->getPost('delivdate'));
            // $senddate   = trim($this->request->getPost('senddate'));
            $jthtempo   = trim($this->request->getPost('jthtempo'));
            // $kdcustomer   = trim($this->request->getPost('kdcustomer'));
            // $nmcustomer   = trim($this->request->getPost('nmcustomer'));
            $alamatcustomer   = trim($this->request->getPost('alamatcustomer'));
            $gradecustomer   = trim($this->request->getPost('gradecustomer'));
            if ($gradecustomer === '' && $headerRow) {
                $gradecustomer = trim((string) ($headerRow['gradecustomer'] ?? ''));
            }
            // $alamatkirim   = trim($this->request->getPost('alamatkirim'));
            // $keterangan   = trim($this->request->getPost('keterangan'));
            $currcode   = trim($this->request->getPost('currcode'));
            $salesman   = trim($this->request->getPost('kdsalesman'));

            $dpp         = $this->request->getPost('dpp');
            $jumlahpajak = $this->request->getPost('jumlahpajak');
            $total       = $this->request->getPost('total');

            // Konversi: hapus koma ribuan, pertahankan titik desimal
            $dpp_clean         = str_replace(',', '', $dpp);
            $jumlahpajak_clean = str_replace(',', '', $jumlahpajak);
            $total_clean       = str_replace(',', '', $total);

            // Pastikan numeric (opsional tapi disarankan)
            $dpp_clean         = floatval($dpp_clean);
            $jumlahpajak_clean = floatval($jumlahpajak_clean);
            $total_clean       = floatval($total_clean);
            // $kurs   = trim($this->request->getPost('kurs'));
            // $isinclusive   = trim($this->request->getPost('isinclusive'));
            $idtax   = trim($this->request->getPost('idtax'));
            $keterangan   = strtoupper(trim($this->request->getPost('keterangan')));
            $nodp   = trim($this->request->getPost('nodp'));
            $pocust   = trim($this->request->getPost('pocust'));
            $ordernumber = trim((string) $this->request->getPost('ordernumber'));
            $customerdestination = strtoupper(trim((string) $this->request->getPost('customerdestination')));
            $trader              = strtoupper(trim((string) $this->request->getPost('trader')));
            $enduser             = strtoupper(trim((string) $this->request->getPost('enduser')));
            $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';
            /* Open price mengikuti grade customer (sc_mst.gradecust.isopenprice) */
            $isopenprice = $this->m_postsales->getGradeOpenPrice($gradecustomer) ? 'YES' : 'NO';



            // **BERSIHKAN FORMAT KURS**
            $kurs = trim($this->request->getPost('kurs'));
            $kurs_clean = 0;
            if (!empty($kurs)) {
                $kurs_clean = str_replace(',', '', $kurs);
                // $kurs_clean = str_replace('.', '.', $kurs_clean);
                // $kurs_clean = floatval($kurs_clean);
            }

            // Convert expdate ke format YYYY-MM-DD
            // $docdateph = null;
            // if (!empty($docdate)) {
            //     $docdateph = date('Y-m-d', strtotime($docdate));
            // }

            $delivdateph = null;
            if (!empty($delivdate)) {
                $delivdateph = date('Y-m-d', strtotime($delivdate));
            }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                // 'docdate'        => $docdateph,
                'delivdate'       => $delivdateph,
                'jthtempo'       => $jthtempo,
                // 'kdcustomer'     => strtoupper($kdcustomer),
                // 'nmcustomer'     => strtoupper($nmcustomer),
                'alamatcustomer' => strtoupper($alamatcustomer),
                'gradecustomer' => strtoupper($gradecustomer),
                'customerdestination' => $this->soClip($customerdestination, 150),
                'trader' => $this->soClip($trader, 150),
                'enduser' => $this->soClip($enduser, 150),
                // 'alamatkirim'    => strtoupper($alamatkirim),
                'dpp'     => $dpp_clean,
                'jumlahpajak'     => $jumlahpajak_clean,
                'total'     => $total_clean,

                'keterangan'     => $keterangan,
                'currcode'       => $currcode,
                'kdsalesman'       => $salesman,
                'kurs'           => $kurs_clean,
                'isinclusive'    => strtoupper($isinclusive),
                'isopenprice'    => strtoupper($isopenprice),
                'idtax'          => strtoupper($idtax),
                // 'keterangan'         => strtoupper($keterangan),
                'pocust'         => strtoupper($pocust),
                'ordernumber'    => $this->soClip(strtoupper($ordernumber), 20),
                'nodp'         => strtoupper($nodp),
                // 'pemohon'       => $pemohon (jika masih diperlukan nanti bisa ditambahkan)
            ];

            try {
                $this->db->transStart();

                // Update header (scoped ke pemilik + docno)
                $this->db->table('sc_tmp.salesorder')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($updateHeader);

                // FINALIZE: CAS status E -> F (trigger tmp->trx berjalan di sini)
                $this->db->table('sc_tmp.salesorder')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update(['status' => 'F']);

                $errDb = $this->sales_errorDb();

                // read-back: trigger sukses akan menghapus baris tmp
                $sisa = $this->db->table('sc_tmp.salesorder')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->countAllResults();

                if ($errDb !== '' || $sisa > 0) {
                    $this->db->transRollback();

                    $infotrxerror = array(
                        'userid' => $nama,
                        'errorcode' => 3,
                        'nomorakhir1' => $cek,
                        'nomorakhir2' => $cek2,
                        'modul' => 'I.S.B.1',
                    );
                    $builder_trxerror->insert($infotrxerror);
                    return redirect()->to(base_url('/sales/postsales/addSalesOrder'));
                }

                $this->db->transComplete();

                $this->salesLog('I.S.B.1', $docno, $isUpdateDoc ? 'U' : 'I', [
                    'docno'      => $docno,
                    'kdcustomer' => $headerRow['kdcustomer'] ?? '',
                    'nmcustomer' => $headerRow['nmcustomer'] ?? '',
                    'total'      => $total_clean,
                    'status'     => 'F',
                ]);
            } catch (\Throwable $e) {
                $this->db->transRollback();

                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek,
                    'nomorakhir2' => $cek2,
                    'modul' => 'I.S.B.1',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/sales/postsales/addSalesOrder'));
            }

            return redirect()->to(base_url('/sales/postsales/salesorder'));



        }

    }


    function show_salesorder(){
        $module = 'I.S';
        $menu = 'I.S.B.1';
        $table = "sc_trx.salesorder";
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.salesorder');
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_postsales->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('sales/postsales/salesorder'));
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

        $title = " Report Sales Order";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("sales/postsales/api_salesorder/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_salesorder.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_salesorder(){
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
        $datamst = $this->m_postsales->q_salesorder_master($param);
        $datadtl = $this->m_postsales->q_salesorder_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {

            $kdcustomer = trim($detail->kdcustomer);

            $customer = $this->db->query("
                SELECT nmcustomer 
                FROM sc_mst.customer 
                WHERE TRIM(kdcustomer) = ?
                LIMIT 1
            ", [$kdcustomer])->getRow();

            // 🔹 Set ke object detail
            $detail->nmcustomerdata = $customer->nmcustomer ?? '';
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




    // =================================== DELIVERY ORDER ===========================================


    public function deliveryorder()
    {
        $data['title']="Delivery Order";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.2'; $versirelease='I.S.B.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.2'";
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
        $dtl = $this->m_postsales->q_deliveryorder_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('sales/postsales/clearEntryDeliveryOrder');
            $urlnext = base_url('sales/postsales/addDeliveryOrder');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.S.B.2';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_list_deliveryorder',$data);
    }

    function detailDeliveryOrder()
    {
        /* Penambahan Squence */
        $data['title']="Detail DeliveryOrder";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('sales/postsales/deliveryorder'));
        }
        $kodemenu='I.S.B.2'; $versirelease='I.S.B.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.2'";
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
        $data['dtldata'] = $this->m_postsales->q_deliveryorder_master($param)->getRowArray();
        return $this->template->render('sales/postsales/v_detail_deliveryorder',$data);
    }

    function list_deliveryorder(){
        $list = $this->m_postsales->get_t_front_deliveryorder_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;


        $kmenu = 'I.S.B.2';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView = isset($datadtl['dtl_akses']['a_view']) && trim($datadtl['dtl_akses']['a_view']) === 't';
        // $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';
        $canDelete = isset($datadtl['dtl_akses']['a_delete']) && trim($datadtl['dtl_akses']['a_delete']) === 't';

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $status = strtoupper(trim($lm->status_desc));
            $statusRaw = strtoupper(trim((string) ($lm->status ?? '')));
            // Status 'D' = DRAFT (alur trigger DO); master trxtype memetakan 'D' ke DISAPPROVED.
            if ($statusRaw === 'D') {
                $status = 'DRAFT';
            }

            $docno  = trim($lm->docno);
            $docnoHex = bin2hex($docno);


            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $approveBtn  = '';
            $disapproveBtn  = '';
            $cancelBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->inputby) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER'
            ){
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('sales/postsales/updateDeliveryOrder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Update This DeliveryOrder : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update DeliveryOrder 
                </a>';
            }
            // Draft (status 'D') bisa dilanjutkan: revisi draft memindahkan
            // dokumen kembali ke sc_tmp dengan status 'E'.
            if ($updateBtn === '' && $canUpdate && trim($lm->inputby) == $nama
                && empty($lm->printby) && empty($lm->printdate)
                && trim($status) == 'DRAFT'
            ) {
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('sales/postsales/updateDeliveryOrder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Lanjutkan Draft DeliveryOrder : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Lanjutkan Draft 
                </a>';
            }



            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('sales/postsales/detailDeliveryOrder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail DeliveryOrder : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail DeliveryOrder 
                </a>';
            }

            if ($canPrint && (trim($status) == 'FINAL USER' || trim($status) == 'CETAK/PRINT')) {
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('sales/postsales/show_deliveryorder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Print DeliveryOrder : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print DeliveryOrder 
                </a>';
            }

            if ($canDelete && trim($lm->inputby) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER'
            ) {
                $cancelBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToCancel(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-undo"></i> Batalkan Delivery Order</a>';
            }
            // Draft (status 'D') boleh dibatalkan tanpa revert stok & qtydo SO.
            if ($cancelBtn === '' && $canDelete && trim($lm->inputby) == $nama
                && empty($lm->printby) && empty($lm->printdate)
                && trim($status) == 'DRAFT'
            ) {
                $cancelBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToCancel(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-undo"></i> Batalkan Delivery Order</a>';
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
                if ($canDelete)   $menuContent .= $cancelBtn;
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
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $status = $lm->status_desc ?? $lm->status;
            if ($statusRaw === 'D') {
                $status = 'DRAFT';
            }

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
                case 'SJ PARTIAL':
                    $badgeClass = 'badge-primary';
                    break;
                case 'SJ FULL':
                    $badgeClass = 'badge-cetak';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-success ';
                    break;
                case 'CANCEL':
                    $badgeClass = 'badge-danger ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
                    break;
            }

            

            $row[] = $lm->kdcust;
            $row[] = $lm->nmcust;
            $row[] = $lm->alamatcust;
            $row[] = $lm->nmkota;
            // $row[] = $lm->kdcustdeliv;
            $row[] = $lm->nmcustdeliv;
            $row[] = $lm->alamatcustdeliv;
            $row[] = $lm->nmkotadeliv;
            // $row[] = $lm->currcode;
            // $row[] = date(
            //     'd-m-Y',
            //     strtotime(trim($lm->senddate))
            // );
            // $docdate  = trim($lm->docdate);
            // $jthtempo = (int) $lm->jthtempo;

            // if (!empty($docdate)) {

            //     $date = new \DateTime(trim($lm->docdate));
            //     $date->modify("+{$jthtempo} days");

            //     $jatuhTempo = $date->format('d-m-Y');

            // } else {
            //     $jatuhTempo = '';
            // }

            // $row[] = $jatuhTempo;

            $row[] = $lm->nmsalesman;
            // $row[] = $lm->pocust;
            $row[] = $lm->keterangan;

            $row[] = $lm->nmbranch;

            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_deliveryorder_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_deliveryorder_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function list_deliveryorder_apprv(){
        $list = $this->m_postsales->get_t_front_deliveryorder_apprv_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;


        $kmenu = 'I.S.B.2';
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
                    href="' . base_url('sales/postsales/updateDeliveryOrder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Update This DeliveryOrder : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update DeliveryOrder 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('sales/postsales/detailDeliveryOrder') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail DeliveryOrder : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail DeliveryOrder 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('sales/postsales/show_po') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Print DeliveryOrder : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print DeliveryOrder 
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

            

            $row[] = $lm->kdcust;
            $row[] = $lm->nmcust;
            $row[] = $lm->alamatcust;
            $row[] = $lm->nmkota;
            $row[] = $lm->kdcustdeliv;
            $row[] = $lm->nmcustdeliv;
            $row[] = $lm->alamatcustdeliv;
            $row[] = $lm->nmkotadeliv;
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

            $row[] = $lm->nmsalesman;
            // $row[] = $lm->pocust;
            $row[] = $lm->keterangan;

            $row[] = $lm->nmbranch;

            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_deliveryorder_apprv_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_deliveryorder_apprv_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntryDeliveryOrder()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_postsales->q_deliveryorder_master_temp($param);
        $row = $dtl->getRowArray();
        if(empty($row)){
            return redirect()->to(base_url('sales/postsales/deliveryorder'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('sales/postsales/pp'));
        // }
        $status   = trim($row['status']);
        /* docnotmp diisi trigger saat revisi (sc_trx status D/F -> E) =
           docno asli dokumen di sc_trx.deliveryorder */
        $docnotmp = trim((string) ($row['docnotmp'] ?? ''));
        $builder = $this->db->table('sc_tmp.deliveryorder');
        $builder_dtl = $this->db->table('sc_tmp.deliveryorder_dtl');

        if ($status==='I') {
            $builder->where('inputby',$nama);
            $builder->delete();
            // detail temporary ikut dibersihkan (tidak menyisakan baris yatim)
            $builder_dtl->where('inputby',$nama);
            $builder_dtl->delete();
            return redirect()->to(base_url('sales/postsales/deliveryorder'));
        } else if ($status==='E') {
            /* Satu transaksi: pembatalan entry temporary dan pengembalian status
               dokumen di sc_trx harus berhasil bersama-sama. */
            $this->db->transBegin();
            try {
                // Batal input di tmp (E -> C). Trigger sc_tmp.tr_deliveryorder_finalize()
                // yang menghapus header + detail temporary.
                $builder->where('inputby',$nama);
                $builder->update(array('status' => 'C'));

                /* Detail ditemukan / dokumen sudah ada di sc_trx: status DO di sc_trx
                   WAJIB kembali ke 'D' (draft). Saat Edit, sc_trx berubah D/F -> 'E'
                   dan datanya disalin ke sc_tmp (docnotmp = docno asli); kalau entry
                   dibatalkan (clear entry) status 'E' tertinggal sehingga DO tidak
                   tampil di tab Draft maupun tab status lain dan tidak bisa
                   dilanjutkan. */
                if ($docnotmp !== '') {
                    $hasDtl = $this->db->query(
                        "select 1 as ada from sc_trx.deliveryorder_dtl where trim(docno) = ? limit 1",
                        [$docnotmp]
                    )->getRowArray();

                    if (!empty($hasDtl)) {
                        $builderTrx = $this->db->table('sc_trx.deliveryorder');
                        $builderTrx->where('trim(docno)', $docnotmp);
                        $builderTrx->where("trim(status) = 'E'");
                        $builderTrx->update(array(
                            'status'     => 'D',
                            'updateby'   => $nama,
                            'updatedate' => date('Y-m-d H:i:s'),
                        ));
                    }
                }

                $this->db->transCommit();
            } catch (\Throwable $e) {
                $this->db->transRollback();
                return redirect()->to(base_url('sales/postsales/deliveryorder'));
            }

            $result = array('status' => true, 'messages' => 'Sukses Di Proses');
            echo json_encode($result);
            return redirect()->to(base_url('sales/postsales/deliveryorder'));
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('sales/postsales/deliveryorder'));
        }

    }

    function addDeliveryOrder()
    {
        /* Penambahan Squence */
        $data['title']="Input Delivery Order";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.2'; $versirelease='I.S.B.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.S.B.2'";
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


        // Pesan dari validasi simpan final (mis. stok tidak mencukupi)
        $doFlashError = session()->getFlashdata('do_error');
        if (!empty($doFlashError)) {
            $data['message'] .= "<div class='alert alert-warning'>" . esc($doFlashError) . "</div>";
        }

        $param = " and trim(inputby)='$nama'";
        $data['mst'] = $this->m_postsales->q_deliveryorder_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_postsales->q_deliveryorder_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_add_deliveryorder_inline',$data);
    }


    public function getBranchInfoDeliveryOrder()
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
        $prefix = trim($konfigurasiUmum[0]['deliveryorder']) ?? '';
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

    public function getNextSuffixDeliveryOrder()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.deliveryorder')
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

    public function initDeliveryOrderHeader()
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

        $builder = $this->db->table('sc_tmp.deliveryorder');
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



    public function saveDeliveryOrderDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = strtoupper(trim($this->request->getPost('docno')));
        $docnoso = strtoupper(trim($this->request->getPost('docnoso')));
        $idurut = $this->request->getPost('idurut'); // HAPUS strtoupper, biarkan apa adanya

        // Tambahkan mode untuk membedakan add/edit dengan lebih jelas
        // $mode = $this->request->getPost('mode'); // 'add' atau 'edit'

        if (!$docno || !$docnoso) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No. Jurnal tidak boleh kosong'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderSO = $db->table('sc_trx.salesorder');
        $soData = $builderSO
            ->select('currcode, kurs, idtax, isinclusive')
            ->where('docno', $docnoso)
            ->get()
            ->getRowArray();

        // Jika data SO tidak ditemukan, beri response error
        if (!$soData) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => "Data SO dengan nomor {$docnoso} tidak ditemukan"
            ]);
        }


        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.deliveryorder');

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
                // 'delivdate'   => date('Y-m-d', strtotime(trim($this->request->getPost('delivdate')))),
                // 'jthtempo'     => $this->request->getPost('jthtempo'),
                // 'isinclusive'     => $isinclusive,
                // 'isopenprice'     => $isopenprice,

                'kdcustomer'    => strtoupper($this->request->getPost('kdcustomer')),
                'alamatcustomer'    => strtoupper($this->request->getPost('alamatcustomer')),
                'kdcustomerdeliv'    => strtoupper($this->request->getPost('kdcustomerdeliv')),
                'alamatcustomerdeliv'    => strtoupper($this->request->getPost('alamatcustomerdeliv')),
                // 'alamatkirim'    => strtoupper($this->request->getPost('alamatkirim')),
                // 'idtax'    => strtoupper($this->request->getPost('idtax')),
                'kdsalesman'    => ($this->request->getPost('kdsalesman')),
                // 'gradecustomer'    => ($this->request->getPost('gradecustomer')),
                // 'carabayar'    => strtoupper($this->request->getPost('carabayar')),
                // 'pocust'    => strtoupper($this->request->getPost('pocust')),
                // 'currcode'    => strtoupper($this->request->getPost('currcode')),
                // 'kurs'    => ($this->request->getPost('kurs')),
                'keterangan'    => strtoupper($this->request->getPost('keterangan')),
                // 'pocust'    => strtoupper($this->request->getPost('pocust')),
                // 'nodp'    => strtoupper($this->request->getPost('nodp')),
                'status'    => 'E',
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.deliveryorder_dtl');
        $insertCount = 0;
        $message = '';

        // CEK MODE: ADD atau EDIT
        if (!empty($idurut)) {

            $uniqueid = $this->request->getPost('uniqueid');
            // =====================================================
            // MODE EDIT - UPDATE DATA
            // =====================================================
            $qty         = $this->request->getPost('qty');
            // $qtybonus    = $this->request->getPost('qtybonus') ?: 0;
            // $volitem   = $this->request->getPost('volitem') ?: 0;
            // $biaya   = $this->request->getPost('biaya') ?: 0;
            // $biaya2   = $this->request->getPost('biaya2') ?: 0;
            $idgudang = strtoupper($this->request->getPost('idgudang'));

            $builderDetail->where('uniqueid', $uniqueid)->update([
                'qty'          => $qty,
                // 'qtybonus'     => $qtybonus,
                // 'harga'        => $harga,
                // 'multidisc'    => $multidisc,
                // 'nilai'        => $nilai,
                // 'nilaikonversi' => $nilaikonversi,
                // 'nilaipajak' => $nilaipajak,
                // 'idtax' => $idtax,
                // 'kurs' => $kurs,
                // 'currcode' => $poData['currcode'] ?? '',
                // 'volitem'      => $volitem,

                // 'biaya'      => $biaya,
                // 'biaya2'      => $biaya2,
                // 'idprincipal'      => $idprincipal,
                'idgudang'      => $idgudang,
                // 'idspec'      => $idspec,

                'updateby'     => $nama,
                'updatedate'   => date('Y-m-d H:i:s')
            ]);





            $message = 'Data berhasil diupdate';

        } else {
            // =====================================================
            // MODE ADD - INSERT DATA DARI PP
            // =====================================================
            $soDetails = $db->query("
                SELECT 
                    docno,
                    idbarang,
                    uniqueid,
                    nmbarang,
                    unit,
                    qty,
                    qtypenjualan,
                    idgudang,
                    qtydo
                FROM sc_trx.salesorder_dtl
                WHERE TRIM(docno) = ?
            ", [$docnoso])->getResult();

            if (empty($soDetails)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data SO tidak ditemukan'
                ]);
            }

            foreach ($soDetails as $row) {
                $qtyDOSaatIni = 0;

                $existingDO = $db->query("
                    SELECT qty 
                    FROM sc_tmp.deliveryorder_dtl 
                    WHERE
                    uniqueid = ?
                ", [$row->uniqueid])->getRow();

                if ($existingDO) {
                    $qtyDOSaatIni = $existingDO->qty;
                }

                $sisaQty = $row->qty - ($row->qtypenjualan + $row->qtydo - $qtyDOSaatIni);
                if ($sisaQty <= 0) continue;

                $duplicate = $builderDetail
                    ->where('docno', $docno)
                    ->where('uniqueid', $row->uniqueid)
                    ->countAllResults();

                if ($duplicate == 0) {
                    $builderDetail->insert([
                        'docno'         => $docno,
                        'docnoso'       => $docnoso,
                        'idbarang'      => $row->idbarang,
                        'uniqueid'      => $row->uniqueid,
                        'nmbarang'      => $row->nmbarang,
                        'unit'          => $row->unit,
                        'qty'           => $sisaQty,
                        // 'idprincipal'   => $row->idprincipal,
                        'idgudang'      => $row->idgudang,
                        // 'idspec'        => $row->idspec,
                        // 'harga'         => $row->harga, // Default 0 untuk new insert
                        // 'multidisc'     =>  $row->multidisc, // Default 0 untuk new insert
                        // 'nilaipajak'    => $nilaipajakRow,
                        // 'nilaikonversi' => $nilaikonversiRow,
                        // 'currcode'      => $row->currcode,
                        // 'kurs'          => $row->kurs,
                        // 'idtax'         => $row->idtax,
                        // 'nilai'         => $sisaQty * $row->harga, // Default 0 untuk new insert
                        // 'description' => $row->description,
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


    public function updateStatusDeliveryOrder()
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
        $builder = $db->table('sc_trx.deliveryorder');
        $builder->where('docno', $docno);
        /*tambahan sultan*/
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
            $this->m_global->insertlogtrans(
                $docno,
                $action,           // A / R / C (1 huruf)
                'I.S',             // kode module dari menuprg
                'I.S.B.2'          // kode menu untuk PENJUALAN
            );

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }



    function updateDeliveryOrder()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_postsales->q_deliveryorder_master($param)->getRowArray();
        $status = strtoupper(trim((string) ($dtl['status'] ?? '')));

        // D = Draft  : revisi draft (D -> E) tanpa revert qtydo / stok
        // F = Final  : revisi final (F -> E) dengan revert qtydo / stok
        // P = Printed: sama seperti final
        if (in_array($status, ['D', 'F', 'P'], true)) {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $builder = $this->db->table('sc_trx.deliveryorder');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('sales/postsales/addDeliveryOrder'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('sales/postsales/deliveryorder'));
        }
    }

    function showing_deliveryordertrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_deliveryorder_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_deliveryordertemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_deliveryorder_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_deliveryorder_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_postsales->q_deliveryorder_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_deliveryorder_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.deliveryorder_dtl')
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

    public function delete_deliveryorder_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.deliveryorder_dtl');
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
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->get()
                ->getResultArray();

            if (empty($rows)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            // ======================================
            // CEK HEADER MASIH DRAFT (belum final)
            // ======================================
            $docno = $rows[0]['docno'];

            $headerRow = $db->table('sc_tmp.deliveryorder')
                ->select('status')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            if (!$headerRow || strtoupper(trim($headerRow['status'])) === 'F') {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen sudah final, tidak dapat diubah'
                ]);
            }

            // ======================================
            // DELETE DETAIL
            // ======================================
            $builder
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->delete();

            $sisa = $db->table('sc_tmp.deliveryorder_dtl')
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->countAllResults();

            if ($sisa > 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }


            $db->transCommit();

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data DO Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    function list_tmp_deliveryorder_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_deliveryorder_dtl_temp_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueid;
            //item
            // $row[] = $lm->docnosj;
            $row[] = $lm->docnoso;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            // $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;
            // $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->harga, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 4, '.', ',') . '% </div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 4, '.', ',') . '</div>';
            // $row[] = $lm->description;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_deliveryorder_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_deliveryorder_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_deliveryorder_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_deliveryorder_dtl_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            // $row[] = $lm->docnosj;
            $row[] = $lm->docnoso;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            // $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;
            // $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->harga, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 4, '.', ',') . '</div>';
            // $row[] = $lm->description;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;

        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_deliveryorder_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_deliveryorder_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function finalEntryDeliveryOrder_SJ()
    {
        $nama = trim($this->session->get('nama'));

        /*
        ==========================
        1. VALIDASI DATA DO (SAMA seperti finalEntryDeliveryOrder)
        ==========================
        */
        $param     = " and coalesce(inputby,'')='$nama'";
        $paramdtl  = " AND COALESCE(inputby, '') = '$nama' 
                    AND (COALESCE(unit, '') = ''  
                    OR qty = '0.00' 
                    OR qty = '0' 
                    OR COALESCE(nmbarang, '') = '') ";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_postsales->q_deliveryorder_master_temp($param);
        $status = trim($header->getRowArray()['status']);
        $cek    = $this->m_postsales->q_deliveryorder_dtl_temp($paramdtl);
        $cek2   = $this->m_postsales->q_deliveryorder_dtl_temp($paramdtl2);

        $builder = $this->db->table('sc_tmp.deliveryorder');

        // Bersihkan trxerror
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.S.B.2');
        $builder_trxerror->delete();

        if (($status === 'E' && $cek->getNumRows() > 0) || ($cek2->getNumRows() <= 0)) {
            $builder_trxerror->insert([
                'userid'      => $nama,
                'errorcode'   => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul'       => 'I.S.B.2',
            ]);
            return redirect()->to(base_url('/sales/postsales/addDeliveryOrder'));
        }

        /*
        ==========================
        2. AMBIL POST DATA & UPDATE HEADER TMP (SAMA)
        ==========================
        */
        $kdcustomer          = trim($this->request->getPost('kdcustomer'));
        $alamatcustomer      = trim($this->request->getPost('alamatcustomer'));
        $kdcustomerdeliv     = trim($this->request->getPost('kdcustomerdeliv'));
        $alamatcustomerdeliv = trim($this->request->getPost('alamatcustomerdeliv'));
        $salesman            = trim($this->request->getPost('kdsalesman'));
        $keterangan          = trim($this->request->getPost('keterangan'));

        $updateHeader = [
            'kdcustomer'          => strtoupper($kdcustomer),
            'alamatcustomer'      => strtoupper($alamatcustomer),
            'kdcustomerdeliv'     => strtoupper($kdcustomerdeliv),
            'alamatcustomerdeliv' => strtoupper($alamatcustomerdeliv),
            'keterangan'          => strtoupper($keterangan),
            'kdsalesman'          => $salesman,
        ];

        $builder->where('inputby', $nama);
        $builder->update($updateHeader);

        /*
        ==========================
        3. FINALIZE DO (E → F) — SAMA
        Trigger tr_deliveryorder_finalize jalan:
        - insert ke sc_trx.deliveryorder + dtl
        - update qtydo di salesorder_dtl
        - insert logtrans
        - delete tmp DO
        ==========================
        */
        $builder->where('inputby', $nama);
        $ok = $builder->update(['status' => 'F']);

        if (!$ok) {
            $builder_trxerror->insert([
                'userid'      => $nama,
                'errorcode'   => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul'       => 'I.S.B.2',
            ]);
            return redirect()->to(base_url('/sales/postsales/addDeliveryOrder'));
        }

        /*
        ==========================
        4. AMBIL DOCNO DO DARI sc_log.logtrans
        (yang barusan diinsert oleh trigger)
        ==========================
        */
        $log = $this->db->table('sc_log.logtrans')
            ->where('inputby', $nama)
            ->where('modul', 'PENJUALAN')
            ->where('menu', 'DELIVERY ORDER')
            ->orderBy('inputdate', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!$log) {
            // Tidak ada log → tidak bisa lanjut, redirect ke halaman DO
            return redirect()->to(base_url('/sales/postsales/deliveryorder'));
        }

        $docnoDO = trim($log['docno']);

        /*
        ==========================
        5. AMBIL HEADER DO DARI sc_trx.deliveryorder
        ==========================
        */
        $headerDO = $this->db->table('sc_trx.deliveryorder')
            ->where('docno', $docnoDO)
            ->get()
            ->getRowArray();

        if (!$headerDO) {
            return redirect()->to(base_url('/sales/postsales/deliveryorder'));
        }

        /*
        ==========================
        6. VALIDASI: SEMUA qtysj = qty?
        Kalau semua sudah sama → tidak perlu SJ baru
        ==========================
        */
        $totalBelumSJ = $this->db->table('sc_trx.deliveryorder_dtl')
            ->where('docno', $docnoDO)
            ->where('COALESCE(qtysj, 0) < qty', null, false)
            ->countAllResults();

        if ($totalBelumSJ === 0) {
            // Semua sudah di-SJ → langsung redirect ke addSuratJalan
            return redirect()->to(base_url('/sales/postsales/addSuratJalan'));
        }

        /*
        ==========================
        7. CLEAR TMP SJ MILIK USER INI
        (harus ada 1 docno per user)
        ==========================
        */
        $this->db->table('sc_tmp.suratjalan_dtl')
            ->where('inputby', $nama)
            ->delete();

        $this->db->table('sc_tmp.suratjalan')
            ->where('inputby', $nama)
            ->delete();

        /*
        ==========================
        8. AMBIL KONFIGURASI UMUM (prefix suratjalan)
        ==========================
        */
        $konfig = $this->db->table('sc_mst.konfigurasi_umum')
            ->get()
            ->getRowArray();

        $prefix = trim($konfig['suratjalan'] ?? '');

        if ($prefix === '') {
            throw new \RuntimeException('Prefix suratjalan belum dikonfigurasi.');
        }

        /*
        ==========================
        9. TENTUKAN kodeSuffix DARI CABANG DO
        ==========================
        */
        $idbranch = trim($headerDO['cabang']);

        $branch = $this->db->table('sc_mst.branchjob')
            ->select('nmbranch')
            ->where('idbranch', $idbranch)
            ->get()
            ->getRowArray();

        if (!$branch) {
            throw new \RuntimeException('Cabang DO tidak ditemukan di branchjob.');
        }

        $map = [
            'PT JATIM TAMAN STEEL MFG' => 'PT',
            'PLANT I'                  => 'PA',
            'PLANT II'                 => 'PB',
        ];

        $kodeSuffix = $map[trim($branch['nmbranch'])] ?? '';

        if ($kodeSuffix === '') {
            throw new \RuntimeException('Mapping cabang belum diset: ' . $branch['nmbranch']);
        }

        /*
        ==========================
        10. INFIX DARI logindate
        ==========================
        */
        $logindate = $this->session->get('logindate');
        $infix     = date('ym', strtotime($logindate));

        /*
        ==========================
        11. GENERATE DOCNO SJ
        ==========================
        */
        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $lastSJ = $this->db->query("
            SELECT docno FROM sc_trx.suratjalan 
            WHERE docno LIKE ? 
            UNION ALL
            SELECT docno FROM sc_tmp.suratjalan 
            WHERE docno LIKE ? 
            ORDER BY docno DESC LIMIT 1
        ", [$like . '%', $like . '%'])->getRowArray();

        if ($lastSJ) {
            $parts = explode('/', trim($lastSJ['docno']));
            $last  = substr($parts[2], strlen($kodeSuffix));
            $next  = str_pad(((int)$last) + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $next = '0001';
        }

        $docnoSJ = $prefix . '/' . $infix . '/' . $kodeSuffix . $next;

        /*
        ==========================
        12. INSERT HEADER SJ KE TMP (status E)
        ==========================
        */
        $this->db->table('sc_tmp.suratjalan')->insert([
            'docno'               => $docnoSJ,
            'docdate'             => $headerDO['docdate'],
            'cabang'              => $headerDO['cabang'],
            'pemohon'             => $headerDO['pemohon'],
            'kdcustomer'          => $headerDO['kdcustomer'],
            'nmcustomer'          => $headerDO['nmcustomer'],
            'alamatcustomer'      => $headerDO['alamatcustomer'],
            'gradecustomer'       => $headerDO['gradecustomer'],
            'kdcustomerdeliv'     => $headerDO['kdcustomerdeliv'],
            'nmcustomerdeliv'     => $headerDO['nmcustomerdeliv'],
            'alamatcustomerdeliv' => $headerDO['alamatcustomerdeliv'],
            'kdsalesman'          => $headerDO['kdsalesman'],
            'jthtempo'            => $headerDO['jthtempo'],
            'idtax'               => $headerDO['idtax'],
            'isinclusive'         => $headerDO['isinclusive'],
            'isopenprice'         => $headerDO['isopenprice'],
            'currcode'            => $headerDO['currcode'],
            'kurs'                => $headerDO['kurs'],
            'dpp'                 => $headerDO['dpp'],
            'jumlahpajak'         => $headerDO['jumlahpajak'],
            'total'               => $headerDO['total'],
            'carabayar'           => $headerDO['carabayar'],
            'keterangan'          => $headerDO['keterangan'],
            'status'              => 'E',
            'inputby'             => $nama,
            'inputdate'           => date('Y-m-d H:i:s'),
        ]);

        /*
        ==========================
        13. INSERT DETAIL SJ KE TMP
            docnodo = docnoDO
            qty = qtydo - qtysj (sisa)
        ==========================
        */
        $details = $this->db->table('sc_trx.deliveryorder_dtl')
            ->where('docno', $docnoDO)
            ->where('COALESCE(qtysj, 0) < qty', null, false)
            ->get()
            ->getResultArray();

        $detailSJ = [];
        foreach ($details as $d) {
            $sisaQty = (float)$d['qty'] - (float)($d['qtysj'] ?? 0);

            if ($sisaQty <= 0) continue;

            $detailSJ[] = [
                'docno'          => $docnoSJ,
                // 'docnoso'        => $d['docnoso'],
                'docnodo'        => $docnoDO,          // ← dari logtrans
                'uniqueid'       => $d['uniqueid'],
                'idbarang'       => $d['idbarang'],
                'nmbarang'       => $d['nmbarang'],
                // 'idprincipal'    => $d['idprincipal'],
                'idgudang'       => $d['idgudang'],
                // 'idspec'         => $d['idspec'],
                'unit'           => $d['unit'],
                'qty'            => $sisaQty,
                // 'harga'          => $d['harga'],
                // 'multidisc'      => $d['multidisc'],
                // 'nilai'          => $d['nilai'],
                // 'idtax'          => $d['idtax'],
                // 'currcode'       => $d['currcode'],
                // 'kurs'           => $d['kurs'],
                // 'nilaikonversi'  => $d['nilaikonversi'],
                // 'nilaipajak'     => $d['nilaipajak'],
                // 'bomdesc'        => $d['bomdesc'],
                // 'description'    => $d['description'],
                'status'         => 'E',
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s'),
            ];
        }

        if (!empty($detailSJ)) {
            $this->db->table('sc_tmp.suratjalan_dtl')->insertBatch($detailSJ);
        }

        /*
        ==========================
        14. REDIRECT KE addSuratJalan
            (JANGAN finalize SJ — biarkan E di tmp)
        ==========================
        */
        return redirect()->to(base_url('/sales/postsales/addSuratJalan'));
    }


    function finalEntryDeliveryOrder(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $builder = $this->db->table('sc_tmp.deliveryorder');

        // Bila form mengirim docno, finalize hanya untuk dokumen tersebut.
        $docnoPost = strtoupper(trim((string) $this->request->getPost('docno')));
        if ($docnoPost !== '') {
            $builder->where('docno', $docnoPost);
        }

        // Ambil header draft milik user (bind via Query Builder, hindari interpolasi SQL)
        $headerRow = $builder
            ->where('inputby', $nama)
            ->orderBy('inputdate', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $status = $headerRow ? trim($headerRow['status']) : '';
        $docno  = $headerRow ? trim($headerRow['docno']) : '';
        $isUpdateDoc = ($docno !== '' && $this->db->table('sc_trx.deliveryorder')->where('docno', $docno)->countAllResults() > 0);

        // Detail tidak valid (unit kosong / qty 0 / nmbarang kosong)
        $cek = $this->db->table('sc_tmp.deliveryorder_dtl')
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->groupStart()
            ->where('unit', '')
            ->orWhere('qty', '0.00')
            ->orWhere('qty', '0')
            ->orWhere('nmbarang', '')
            ->groupEnd()
            ->countAllResults();

        // Total detail
        $cek2 = $this->db->table('sc_tmp.deliveryorder_dtl')
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->countAllResults();

        // ------------------------------------------------------------------
        // Validasi stok akhir (gudang + idbarang + spec).
        // Stok KOSONG (0 / minus) => HANYA boleh disimpan sebagai draft.
        // ------------------------------------------------------------------
        $doModel    = new DeliveryOrderModel();
        $stokKurang = [];
        if ($docno !== '') {
            $rowsStok = $this->db->table('sc_tmp.deliveryorder_dtl')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getResultArray();

            // Stok posisi tanggal dokumen DO (sc_trx.stkblc s/d docdate header).
            $docdateStok = $doModel->normalDate($headerRow['docdate'] ?? '');
            $stokInfo    = $doModel->stokForRows($rowsStok, $docdateStok);

            foreach ($rowsStok as $dRow) {
                $info = $stokInfo[(int) ($dRow['idurut'] ?? 0)] ?? null;
                $stok = $info ? (float) $info['stokakhir'] : 0.0;
                $qty  = $doModel->num($dRow['qty'] ?? 0);

                if ($stok <= 0) {
                    $stokKurang[] = trim((string) ($dRow['idbarang'] ?? ''))
                        . ' / ' . trim((string) ($dRow['idgudang'] ?? ''))
                        . ' / ' . (trim((string) ($dRow['idspec'] ?? '')) !== '' ? trim((string) $dRow['idspec']) : '-')
                        . ' : stok ' . $this->soFormatGridNumber($stok)
                        . ', butuh ' . $this->soFormatGridNumber($qty);
                }
            }
        }

        if (!empty($stokKurang)) {
            return redirect()
                ->to(base_url('/sales/postsales/addDeliveryOrder'))
                ->with('do_error', 'Stok kosong sehingga tidak bisa Simpan Final: '
                    . implode('; ', array_slice($stokKurang, 0, 5))
                    . '. Simpan sebagai DRAFT atau perbaiki gudang / spec.');
        }

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.S.B.2');
        $builder_trxerror->delete();


        if (($status==='E' and $cek > 0) or ($cek2 <= 0))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek,
                'nomorakhir2' => $cek2,
                'modul' => 'I.S.B.2',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/sales/postsales/addDeliveryOrder'));
        } else {
            // Ambil dari request POST
            // $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            // $docdate   = trim($this->request->getPost('docdate'));
            // $senddate   = trim($this->request->getPost('senddate'));
            // $jthtempo   = trim($this->request->getPost('jthtempo'));
            $kdcustomer   = trim($this->request->getPost('kdcustomer'));
            $alamatcustomer   = trim($this->request->getPost('alamatcustomer'));
            // $gradecustomer   = trim($this->request->getPost('gradecustomer'));
            $kdcustomerdeliv   = trim($this->request->getPost('kdcustomerdeliv'));
            $alamatcustomerdeliv   = trim($this->request->getPost('alamatcustomerdeliv'));
            // $alamatkirim   = trim($this->request->getPost('alamatkirim'));
            // $keterangan   = trim($this->request->getPost('keterangan'));
            // $currcode   = trim($this->request->getPost('currcode'));
            $salesman   = trim($this->request->getPost('kdsalesman'));
            // $kurs   = trim($this->request->getPost('kurs'));
            // $isinclusive   = trim($this->request->getPost('isinclusive'));
            // $idtax   = trim($this->request->getPost('idtax'));
            $keterangan   = trim($this->request->getPost('keterangan'));
            // $carabayar   = trim($this->request->getPost('carabayar'));
            // $pocust   = trim($this->request->getPost('pocust'));
            // $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';
            // $isopenprice = $this->request->getPost('isopenprice') ? 'YES' : 'NO';



            // **BERSIHKAN FORMAT KURS**
            // $kurs = trim($this->request->getPost('kurs'));
            // $kurs_clean = 0;
            // if (!empty($kurs)) {
            //     $kurs_clean = str_replace(',', '', $kurs);
            //     // $kurs_clean = str_replace('.', '.', $kurs_clean);
            //     // $kurs_clean = floatval($kurs_clean);
            // }

            // Convert expdate ke format YYYY-MM-DD
            // $docdateph = null;
            // if (!empty($docdate)) {
            //     $docdateph = date('Y-m-d', strtotime($docdate));
            // }

            // $delivdateph = null;
            // if (!empty($delivdate)) {
            //     $delivdateph = date('Y-m-d', strtotime($delivdate));
            // }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                // 'docdate'        => $docdateph,
                // 'delivdate'       => $delivdateph,
                // 'jthtempo'       => $jthtempo,
                'kdcustomer'     => strtoupper($kdcustomer),
                'alamatcustomer' => strtoupper($alamatcustomer),
                // 'gradecustomer' => strtoupper($gradecustomer),
                'kdcustomerdeliv'     => strtoupper($kdcustomerdeliv),
                'alamatcustomerdeliv' => strtoupper($alamatcustomerdeliv),
                // 'alamatkirim'    => strtoupper($alamatkirim),
                'keterangan'     => strtoupper($keterangan),
                // 'currcode'       => $currcode,
                'kdsalesman'       => $salesman,
                // 'kurs'           => $kurs_clean,
                // 'isinclusive'    => strtoupper($isinclusive),
                // 'isopenprice'    => strtoupper($isopenprice),
                // 'idtax'          => strtoupper($idtax),
                // 'pocust'         => strtoupper($pocust),
                // 'carabayar'         => strtoupper($carabayar),
                // 'pemohon'       => $pemohon (jika masih diperlukan nanti bisa ditambahkan)
            ];

            try {
                $this->db->transStart();

                // Update header (scoped ke pemilik + docno)
                $this->db->table('sc_tmp.deliveryorder')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($updateHeader);

                // FINALIZE: CAS status E -> F (trigger tmp->trx berjalan di sini)
                $this->db->table('sc_tmp.deliveryorder')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update(['status' => 'F']);

                $errDb = $this->sales_errorDb();

                // read-back: trigger sukses akan menghapus baris tmp
                $sisa = $this->db->table('sc_tmp.deliveryorder')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->countAllResults();

                if ($errDb !== '' || $sisa > 0) {
                    $this->db->transRollback();

                    $infotrxerror = array(
                        'userid' => $nama,
                        'errorcode' => 3,
                        'nomorakhir1' => $cek,
                        'nomorakhir2' => $cek2,
                        'modul' => 'I.S.B.2',
                    );
                    $builder_trxerror->insert($infotrxerror);
                    return redirect()->to(base_url('/sales/postsales/addDeliveryOrder'));
                }

                $this->db->transComplete();

                $this->salesLog('I.S.B.2', $docno, $isUpdateDoc ? 'U' : 'I', [
                    'docno'           => $docno,
                    'kdcustomer'      => $headerRow['kdcustomer'] ?? '',
                    'kdcustomerdeliv' => $headerRow['kdcustomerdeliv'] ?? '',
                    'status'          => 'F',
                ]);
            } catch (\Throwable $e) {
                $this->db->transRollback();

                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek,
                    'nomorakhir2' => $cek2,
                    'modul' => 'I.S.B.2',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/sales/postsales/addDeliveryOrder'));
            }

            return redirect()->to(base_url('/sales/postsales/deliveryorder'));



        }

    }


    function show_deliveryorder(){
        $module = 'I.S';
        $menu = 'I.S.B.2';
        $table = "sc_trx.deliveryorder";
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.deliveryorder');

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

        $title = " Report Delivery Order";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("sales/postsales/api_deliveryorder/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_deliveryorder.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_deliveryorder(){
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
        $datamst = $this->m_postsales->q_deliveryorder_master($param);
        $datadtl = $this->m_postsales->q_deliveryorder_dtl($param);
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










    // =================================== SURAT JALAN ===========================================


    public function suratjalan()
    {
        $data['title']="Surat Jalan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.3'; $versirelease='I.S.B.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.3'";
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
        $dtl = $this->m_postsales->q_suratjalan_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('sales/postsales/clearEntrySuratJalan');
            $urlnext = base_url('sales/postsales/addSuratJalan');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.S.B.3';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_list_suratjalan',$data);
    }

    function detailSuratJalan()
    {
        /* Penambahan Squence */
        $data['title']="Detail SuratJalan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('sales/postsales/suratjalan'));
        }
        $kodemenu='I.S.B.3'; $versirelease='I.S.B.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.3'";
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
        $data['dtldata'] = $this->m_postsales->q_suratjalan_master($param)->getRowArray();
        return $this->template->render('sales/postsales/v_detail_suratjalan',$data);
    }

    function list_suratjalan(){
        $list = $this->m_postsales->get_t_front_suratjalan_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;


        $kmenu = 'I.S.B.3';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView = isset($datadtl['dtl_akses']['a_view']) && trim($datadtl['dtl_akses']['a_view']) === 't';
        // $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';
        $canDelete = isset($datadtl['dtl_akses']['a_delete']) && trim($datadtl['dtl_akses']['a_delete']) === 't';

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
            $cancelBtn  = '';

            // =========================
            // Build button by access
            // =========================

            if ($canUpdate && trim($lm->inputby) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER'
            ){
                $updateBtn = '
                <a class="dropdown-item bg-warning" 
                    href="' . base_url('sales/postsales/updateSuratJalan') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Update This SuratJalan : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update SuratJalan 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('sales/postsales/detailSuratJalan') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail SuratJalan : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail SuratJalan 
                </a>';
            }

            if ($canPrint && (trim($status) == 'FINAL USER' || trim($status) == 'CETAK/PRINT')) {
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('sales/postsales/show_suratjalan') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Print SuratJalan : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print SuratJalan 
                </a>';
            }

            if ($canDelete && trim($lm->inputby) == $nama && empty($lm->printby) &&
                empty($lm->printdate) &&
                trim($status) == 'FINAL USER'
            ) {
                $cancelBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToCancel(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-undo"></i> Batalkan Surat Jalan</a>';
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
                if ($canDelete)   $menuContent .= $cancelBtn;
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

            

            $row[] = $lm->kdcust;
            $row[] = $lm->nmcust;
            $row[] = $lm->alamatcust;
            $row[] = $lm->nmkota;
            // $row[] = $lm->kdcustdeliv;
            $row[] = $lm->nmcustdeliv;
            $row[] = $lm->alamatcustdeliv;
            $row[] = $lm->nmkotadeliv;
            // $row[] = $lm->currcode;
            // $row[] = date(
            //     'd-m-Y',
            //     strtotime(trim($lm->senddate))
            // );
            // $docdate  = trim($lm->docdate);
            // $jthtempo = (int) $lm->jthtempo;

            // if (!empty($docdate)) {

            //     $date = new \DateTime(trim($lm->docdate));
            //     $date->modify("+{$jthtempo} days");

            //     $jatuhTempo = $date->format('d-m-Y');

            // } else {
            //     $jatuhTempo = '';
            // }

            // $row[] = $jatuhTempo;

            $row[] = $lm->nmsalesman;
            // $row[] = $lm->pocust;
            $row[] = $lm->keterangan;

            $row[] = $lm->nmbranch;

            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_suratjalan_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_suratjalan_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function list_suratjalan_apprv(){
        $list = $this->m_postsales->get_t_front_suratjalan_apprv_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;


        $kmenu = 'I.S.B.3';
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
                    href="' . base_url('sales/postsales/updateSuratJalan') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Update This SuratJalan : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update SuratJalan 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('sales/postsales/detailSuratJalan') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail SuratJalan : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail SuratJalan 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('sales/postsales/show_po') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Print SuratJalan : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print SuratJalan 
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

            

            $row[] = $lm->kdcust;
            $row[] = $lm->nmcust;
            $row[] = $lm->alamatcust;
            $row[] = $lm->nmkota;
            $row[] = $lm->kdcustdeliv;
            $row[] = $lm->nmcustdeliv;
            $row[] = $lm->alamatcustdeliv;
            $row[] = $lm->nmkotadeliv;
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

            $row[] = $lm->nmsalesman;
            // $row[] = $lm->pocust;
            $row[] = $lm->keterangan;

            $row[] = $lm->nmbranch;

            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_suratjalan_apprv_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_suratjalan_apprv_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntrySuratJalan()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_postsales->q_suratjalan_master_temp($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('sales/postsales/suratjalan'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('sales/postsales/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $builder = $this->db->table('sc_tmp.suratjalan');
        $builder_dtl = $this->db->table('sc_tmp.suratjalan_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('sales/postsales/suratjalan'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('sales/postsales/suratjalan'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('sales/postsales/suratjalan'));
        }

    }

    function addSuratJalan()
    {
        /* Penambahan Squence */
        $data['title']="Input Surat Jalan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.3'; $versirelease='I.S.B.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.S.B.3'";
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
        $data['mst'] = $this->m_postsales->q_suratjalan_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_postsales->q_suratjalan_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_add_suratjalan',$data);
    }


    public function getBranchInfoSuratJalan()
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
        $prefix = trim($konfigurasiUmum[0]['suratjalan']) ?? '';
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

    public function getNextSuffixSuratJalan()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.suratjalan')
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

    public function initSuratJalanHeader()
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

        $builder = $this->db->table('sc_tmp.suratjalan');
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



    public function saveSuratJalanDetail()
    {
        $nama   = trim($this->session->get('nama'));
        $docno  = strtoupper(trim($this->request->getPost('docno')));
        $docnodo = strtoupper(trim($this->request->getPost('docnodo')));
        $idurut = $this->request->getPost('idurut'); // HAPUS strtoupper, biarkan apa adanya

        // Tambahkan mode untuk membedakan add/edit dengan lebih jelas
        // $mode = $this->request->getPost('mode'); // 'add' atau 'edit'

        if (!$docno || !$docnodo) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No. Jurnal tidak boleh kosong'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderSO = $db->table('sc_trx.salesorder');
        $soData = $builderSO
            ->select('currcode, kurs, idtax, isinclusive')
            ->where('docno', $docnodo)
            ->get()
            ->getRowArray();

        // Jika data SO tidak ditemukan, beri response error
        if (!$soData) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => "Data SO dengan nomor {$docnodo} tidak ditemukan"
            ]);
        }


        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.suratjalan');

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
                // 'delivdate'   => date('Y-m-d', strtotime(trim($this->request->getPost('delivdate')))),
                // 'jthtempo'     => $this->request->getPost('jthtempo'),
                // 'isinclusive'     => $isinclusive,
                // 'isopenprice'     => $isopenprice,

                'kdcustomer'    => strtoupper($this->request->getPost('kdcustomer')),
                'alamatcustomer'    => strtoupper($this->request->getPost('alamatcustomer')),
                'kdcustomerdeliv'    => strtoupper($this->request->getPost('kdcustomerdeliv')),
                'alamatcustomerdeliv'    => strtoupper($this->request->getPost('alamatcustomerdeliv')),
                // 'alamatkirim'    => strtoupper($this->request->getPost('alamatkirim')),
                // 'idtax'    => strtoupper($this->request->getPost('idtax')),
                'kdsalesman'    => ($this->request->getPost('kdsalesman')),
                // 'gradecustomer'    => ($this->request->getPost('gradecustomer')),
                // 'carabayar'    => strtoupper($this->request->getPost('carabayar')),
                // 'pocust'    => strtoupper($this->request->getPost('pocust')),
                // 'currcode'    => strtoupper($this->request->getPost('currcode')),
                // 'kurs'    => ($this->request->getPost('kurs')),
                'keterangan'    => strtoupper($this->request->getPost('keterangan')),
                // 'pocust'    => strtoupper($this->request->getPost('pocust')),
                // 'nodp'    => strtoupper($this->request->getPost('nodp')),
                'status'    => 'E',
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        }

        $builderDetail = $db->table('sc_tmp.suratjalan_dtl');
        $insertCount = 0;
        $message = '';

        // CEK MODE: ADD atau EDIT
        if (!empty($idurut)) {

            $uniqueid = $this->request->getPost('uniqueid');
            // =====================================================
            // MODE EDIT - UPDATE DATA
            // =====================================================
            $qty         = $this->request->getPost('qty');
            // $qtybonus    = $this->request->getPost('qtybonus') ?: 0;
            // $volitem   = $this->request->getPost('volitem') ?: 0;
            // $biaya   = $this->request->getPost('biaya') ?: 0;
            // $biaya2   = $this->request->getPost('biaya2') ?: 0;
            $idgudang = strtoupper($this->request->getPost('idgudang'));

            $builderDetail->where('uniqueid', $uniqueid)->update([
                'qty'          => $qty,
                // 'qtybonus'     => $qtybonus,
                // 'harga'        => $harga,
                // 'multidisc'    => $multidisc,
                // 'nilai'        => $nilai,
                // 'nilaikonversi' => $nilaikonversi,
                // 'nilaipajak' => $nilaipajak,
                // 'idtax' => $idtax,
                // 'kurs' => $kurs,
                // 'currcode' => $poData['currcode'] ?? '',
                // 'volitem'      => $volitem,

                // 'biaya'      => $biaya,
                // 'biaya2'      => $biaya2,
                // 'idprincipal'      => $idprincipal,
                'idgudang'      => $idgudang,
                // 'idspec'      => $idspec,

                'updateby'     => $nama,
                'updatedate'   => date('Y-m-d H:i:s')
            ]);





            $message = 'Data berhasil diupdate';

        } else {
            // =====================================================
            // MODE ADD - INSERT DATA DARI PP
            // =====================================================
            $soDetails = $db->query("
                SELECT 
                    docno,
                    idbarang,
                    uniqueid,
                    nmbarang,
                    unit,
                    qty,
                    qtysj,
                    idgudang,
                    qtydo
                FROM sc_trx.salesorder_dtl
                WHERE TRIM(docno) = ?
            ", [$docnodo])->getResult();

            if (empty($soDetails)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data SO tidak ditemukan'
                ]);
            }

            foreach ($soDetails as $row) {
                $qtySJSaatIni = 0;

                $existingSJ = $db->query("
                    SELECT qty 
                    FROM sc_tmp.suratjalan_dtl 
                    WHERE
                    uniqueid = ?
                ", [$row->uniqueid])->getRow();

                if ($existingSJ) {
                    $qtySJSaatIni = $existingSJ->qty;
                }

                $sisaQty = $row->qty - ($row->qtysj - $qtySJSaatIni);
                if ($sisaQty <= 0) continue;

                $duplicate = $builderDetail
                    ->where('docno', $docno)
                    ->where('uniqueid', $row->uniqueid)
                    ->countAllResults();

                if ($duplicate == 0) {
                    $builderDetail->insert([
                        'docno'         => $docno,
                        'docnodo'       => $docnodo,
                        'idbarang'      => $row->idbarang,
                        'uniqueid'      => $row->uniqueid,
                        'nmbarang'      => $row->nmbarang,
                        'unit'          => $row->unit,
                        'qty'           => $sisaQty,
                        // 'idprincipal'   => $row->idprincipal,
                        'idgudang'      => $row->idgudang,
                        // 'idspec'        => $row->idspec,
                        // 'harga'         => $row->harga, // Default 0 untuk new insert
                        // 'multidisc'     =>  $row->multidisc, // Default 0 untuk new insert
                        // 'nilaipajak'    => $nilaipajakRow,
                        // 'nilaikonversi' => $nilaikonversiRow,
                        // 'currcode'      => $row->currcode,
                        // 'kurs'          => $row->kurs,
                        // 'idtax'         => $row->idtax,
                        // 'nilai'         => $sisaQty * $row->harga, // Default 0 untuk new insert
                        // 'description' => $row->description,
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


    public function updateStatusSuratJalan()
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
        $builder = $db->table('sc_trx.suratjalan');
        $builder->where('docno', $docno);
        /*tambahan sultan*/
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
            $this->m_global->insertlogtrans(
                $docno,
                $action,           // A / R / C (1 huruf)
                'I.S',             // kode module dari menuprg
                'I.S.B.3'          // kode menu untuk PENJUALAN
            );

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }



    function updateSuratJalan()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_postsales->q_suratjalan_master($param)->getRowArray();
        $status = trim($dtl['status']);

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $builder = $this->db->table('sc_trx.suratjalan');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('sales/postsales/addSuratJalan'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('sales/postsales/suratjalan'));
        }
    }

    function showing_suratjalantrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_suratjalan_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_suratjalantemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_suratjalan_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_suratjalan_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_postsales->q_suratjalan_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_suratjalan_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.suratjalan_dtl')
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

    public function delete_suratjalan_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.suratjalan_dtl');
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
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->get()
                ->getResultArray();

            if (empty($rows)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            // ======================================
            // CEK HEADER MASIH DRAFT (belum final)
            // ======================================
            $docno = $rows[0]['docno'];

            $headerRow = $db->table('sc_tmp.suratjalan')
                ->select('status')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            if (!$headerRow || strtoupper(trim($headerRow['status'])) === 'F') {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen sudah final, tidak dapat diubah'
                ]);
            }

            // ======================================
            // DELETE DETAIL
            // ======================================
            $builder
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->delete();

            $sisa = $db->table('sc_tmp.suratjalan_dtl')
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->countAllResults();

            if ($sisa > 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }


            $db->transCommit();

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data DO Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    function list_tmp_suratjalan_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_suratjalan_dtl_temp_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueid;
            //item
            // $row[] = $lm->docnosj;
            $row[] = $lm->docnodo;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            // $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;
            // $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->harga, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 4, '.', ',') . '% </div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 4, '.', ',') . '</div>';
            // $row[] = $lm->description;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_suratjalan_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_suratjalan_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_suratjalan_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_suratjalan_dtl_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            // $row[] = $lm->docnosj;
            $row[] = $lm->docnodo;
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            // $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;
            // $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->harga, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->multidisc, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan text-bold">'. number_format($lm->nilai, 4, '.', ',') . '</div>';
            // $row[] = $lm->description;
            // $row[] = $lm->descriptionpp;
            $data[] = $row;

        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_suratjalan_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_suratjalan_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntrySuratJalan(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $builder = $this->db->table('sc_tmp.suratjalan');

        // Ambil header draft milik user (bind via Query Builder, hindari interpolasi SQL)
        $headerRow = $builder
            ->where('inputby', $nama)
            ->orderBy('inputdate', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $status = $headerRow ? trim($headerRow['status']) : '';
        $docno  = $headerRow ? trim($headerRow['docno']) : '';
        $isUpdateDoc = ($docno !== '' && $this->db->table('sc_trx.suratjalan')->where('docno', $docno)->countAllResults() > 0);

        // Detail tidak valid (unit kosong / qty 0 / nmbarang kosong)
        $cek = $this->db->table('sc_tmp.suratjalan_dtl')
            ->where('inputby', $nama)
            ->groupStart()
            ->where('unit', '')
            ->orWhere('qty', '0.00')
            ->orWhere('qty', '0')
            ->orWhere('nmbarang', '')
            ->groupEnd()
            ->countAllResults();

        // Total detail
        $cek2 = $this->db->table('sc_tmp.suratjalan_dtl')
            ->where('inputby', $nama)
            ->countAllResults();

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.S.B.3');
        $builder_trxerror->delete();


        if (($status==='E' and $cek > 0) or ($cek2 <= 0))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek,
                'nomorakhir2' => $cek2,
                'modul' => 'I.S.B.3',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/sales/postsales/addSuratJalan'));
        } else {
            // Ambil dari request POST
            // $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            // $docdate   = trim($this->request->getPost('docdate'));
            // $senddate   = trim($this->request->getPost('senddate'));
            // $jthtempo   = trim($this->request->getPost('jthtempo'));
            $kdcustomer   = trim($this->request->getPost('kdcustomer'));
            $alamatcustomer   = trim($this->request->getPost('alamatcustomer'));
            // $gradecustomer   = trim($this->request->getPost('gradecustomer'));
            $kdcustomerdeliv   = trim($this->request->getPost('kdcustomerdeliv'));
            $alamatcustomerdeliv   = trim($this->request->getPost('alamatcustomerdeliv'));
            // $alamatkirim   = trim($this->request->getPost('alamatkirim'));
            // $keterangan   = trim($this->request->getPost('keterangan'));
            // $currcode   = trim($this->request->getPost('currcode'));
            $salesman   = trim($this->request->getPost('kdsalesman'));
            // $kurs   = trim($this->request->getPost('kurs'));
            // $isinclusive   = trim($this->request->getPost('isinclusive'));
            // $idtax   = trim($this->request->getPost('idtax'));
            $keterangan   = trim($this->request->getPost('keterangan'));
            // $carabayar   = trim($this->request->getPost('carabayar'));
            // $pocust   = trim($this->request->getPost('pocust'));
            // $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';
            // $isopenprice = $this->request->getPost('isopenprice') ? 'YES' : 'NO';



            // **BERSIHKAN FORMAT KURS**
            // $kurs = trim($this->request->getPost('kurs'));
            // $kurs_clean = 0;
            // if (!empty($kurs)) {
            //     $kurs_clean = str_replace(',', '', $kurs);
            //     // $kurs_clean = str_replace('.', '.', $kurs_clean);
            //     // $kurs_clean = floatval($kurs_clean);
            // }

            // Convert expdate ke format YYYY-MM-DD
            // $docdateph = null;
            // if (!empty($docdate)) {
            //     $docdateph = date('Y-m-d', strtotime($docdate));
            // }

            // $delivdateph = null;
            // if (!empty($delivdate)) {
            //     $delivdateph = date('Y-m-d', strtotime($delivdate));
            // }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                // 'docdate'        => $docdateph,
                // 'delivdate'       => $delivdateph,
                // 'jthtempo'       => $jthtempo,
                'kdcustomer'     => strtoupper($kdcustomer),
                'alamatcustomer' => strtoupper($alamatcustomer),
                // 'gradecustomer' => strtoupper($gradecustomer),
                'kdcustomerdeliv'     => strtoupper($kdcustomerdeliv),
                'alamatcustomerdeliv' => strtoupper($alamatcustomerdeliv),
                // 'alamatkirim'    => strtoupper($alamatkirim),
                'keterangan'     => strtoupper($keterangan),
                // 'currcode'       => $currcode,
                'kdsalesman'       => $salesman,
                // 'kurs'           => $kurs_clean,
                // 'isinclusive'    => strtoupper($isinclusive),
                // 'isopenprice'    => strtoupper($isopenprice),
                // 'idtax'          => strtoupper($idtax),
                // 'pocust'         => strtoupper($pocust),
                // 'carabayar'         => strtoupper($carabayar),
                // 'pemohon'       => $pemohon (jika masih diperlukan nanti bisa ditambahkan)
            ];

            try {
                $this->db->transStart();

                // Update header (scoped ke pemilik + docno)
                $this->db->table('sc_tmp.suratjalan')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($updateHeader);

                // FINALIZE: CAS status E -> F (trigger tmp->trx berjalan di sini)
                $this->db->table('sc_tmp.suratjalan')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update(['status' => 'F']);

                $errDb = $this->sales_errorDb();

                // read-back: trigger sukses akan menghapus baris tmp
                $sisa = $this->db->table('sc_tmp.suratjalan')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->countAllResults();

                if ($errDb !== '' || $sisa > 0) {
                    $this->db->transRollback();

                    $infotrxerror = array(
                        'userid' => $nama,
                        'errorcode' => 3,
                        'nomorakhir1' => $cek,
                        'nomorakhir2' => $cek2,
                        'modul' => 'I.S.B.3',
                    );
                    $builder_trxerror->insert($infotrxerror);
                    return redirect()->to(base_url('/sales/postsales/addSuratJalan'));
                }

                $this->db->transComplete();

                $this->salesLog('I.S.B.3', $docno, $isUpdateDoc ? 'U' : 'I', [
                    'docno'           => $docno,
                    'kdcustomer'      => $headerRow['kdcustomer'] ?? '',
                    'kdcustomerdeliv' => $headerRow['kdcustomerdeliv'] ?? '',
                    'status'          => 'F',
                ]);
            } catch (\Throwable $e) {
                $this->db->transRollback();

                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek,
                    'nomorakhir2' => $cek2,
                    'modul' => 'I.S.B.3',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/sales/postsales/addSuratJalan'));
            }

            return redirect()->to(base_url('/sales/postsales/suratjalan'));



        }

    }


    function show_suratjalan(){
        $module = 'I.S';
        $menu = 'I.S.B.3';
        $table = "sc_trx.suratjalan";
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.suratjalan');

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

        $title = " Report Surat Jalan";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("sales/postsales/api_suratjalan/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_suratjalan.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_suratjalan(){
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
        $datamst = $this->m_postsales->q_suratjalan_master($param);
        $datadtl = $this->m_postsales->q_suratjalan_dtl($param);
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



    // =================================== PENJUALAN ===========================================


    public function penjualan()
    {
        $data['title']="Penjualan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.4'; $versirelease='I.S.B.4/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.4'";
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
        $dtl = $this->m_postsales->q_penjualan_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_postsales->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('sales/postsales/clearEntryPenjualan');
            $urlnext = base_url('sales/postsales/addPenjualan');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        /* Tarik piutang invoice penjualan ke sc_trx.ar_hd setiap halaman
           dibuka (sc_trx.fn_ar_sync_penjualan, idempotent) - pola sama
           dengan menu ARAP > Daftar Piutang (I.L.A.4). */
        $data['sync_state'] = $this->pjSyncArPenjualanOnOpen();

        $kmenu = 'I.S.B.4';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_list_penjualan',$data);
    }

    /**
     * Panggil sc_trx.fn_ar_sync_penjualan() SETIAP kali halaman Penjualan
     * dibuka (pola sama dengan menu ARAP > Daftar Piutang / I.L.A.4).
     *
     * - Idempotent: INSERT ... ON CONFLICT (source_doctype, source_docno)
     *   + pg_advisory_xact_lock => tidak ada baris piutang ganda walau
     *   halaman dibuka berulang kali.
     * - Status invoice yang ditarik: FINAL USER (F), PRINTED (P), APPROVED (A);
     *   CANCEL (C) men-void piutang yang belum memiliki alokasi penerimaan.
     *
     * @return string ok|pending|error
     */
    private function pjSyncArPenjualanOnOpen()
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
            log_message('error', 'fn_ar_sync_penjualan (penjualan): {message}', array('message' => $e->getMessage()));

            return 'error';
        }
    }

    function detailPenjualan()
    {
        /* Penambahan Squence */
        $data['title']="Detail Penjualan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('sales/postsales/penjualan'));
        }
        $kodemenu='I.S.B.4'; $versirelease='I.S.B.4/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.4'";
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
        $data['dtldata'] = $this->m_postsales->q_penjualan_master($param)->getRowArray();
        return $this->template->render('sales/postsales/v_detail_penjualan',$data);
    }

    function list_penjualan(){
        $list = $this->m_postsales->get_t_front_penjualan_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;


        $kmenu = 'I.S.B.4';
        $nama=trim($this->session->get('nama'));
        $role=trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();

        $canUpdate = isset($datadtl['dtl_akses']['a_update']) && trim($datadtl['dtl_akses']['a_update']) === 't';
        $canPrint = isset($datadtl['dtl_akses']['a_report']) && trim($datadtl['dtl_akses']['a_report']) === 't';
        $canView = isset($datadtl['dtl_akses']['a_view']) && trim($datadtl['dtl_akses']['a_view']) === 't';
        // $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';
        // $canDelete = isset($datadtl['dtl_akses']['a_delete']) && trim($datadtl['dtl_akses']['a_delete']) === 't';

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
                    href="' . base_url('sales/postsales/updatePenjualan') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This Penjualan : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Penjualan 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('sales/postsales/detailPenjualan') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail Penjualan : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail Penjualan 
                </a>';
            }

            /* Print Penjualan dihapus dari daftar — alur approval menggantikan cetak. */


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
                }

            } else {

                // selain status tersebut → tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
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


            $row[] = $lm->kdcust;
            $row[] = $lm->nmcust;
            $row[] = $lm->alamatcust;
            $row[] = $lm->nmkota;
            // $row[] = $lm->kdcustdeliv;
            $row[] = $lm->nmcustdeliv;
            $row[] = $lm->alamatcustdeliv;
            $row[] = $lm->nmkotadeliv;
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

            $row[] = $lm->nmsalesman;
            // $row[] = $lm->pocust;
            $row[] = $lm->keterangan;

            $row[] = $lm->nmbranch;
            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_penjualan_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_penjualan_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function list_penjualan_apprv(){
        $list = $this->m_postsales->get_t_front_penjualan_apprv_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;


        $kmenu = 'I.S.B.4';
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
                    href="' . base_url('sales/postsales/updatePenjualan') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'Update This Penjualan : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Penjualan 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('sales/postsales/detailPenjualan') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return confirm(\'View Detail Penjualan : ' . $docno . '\')">
                    <i class="fa fa-eye"></i> Detail Penjualan 
                </a>';
            }

            /* Print Penjualan dihapus dari daftar approve — alur approval menggantikan cetak. */


            // Approve hanya untuk dokumen FINAL USER (otoritas a_approve1)
            if (trim($status) === 'FINAL USER') {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToApproved(\'' . trim($lm->docno) . '\');">
                        <i class="fa fa-check-circle"></i> Approve</a>';
            }

            if (trim($status) === 'APPROVED') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToDisapproved(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Disapprove</a>';
            }


            $menuContent = '';

            if ($status === 'CETAK/PRINT') {

                // hanya detail jika ada akses
                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                // selain status tersebut: tampilkan sesuai hak akses
                if ($canUpdate) $menuContent .= $updateBtn;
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

            // Checkbox approve: aktif hanya untuk user dengan a_approve1 & status FINAL USER
            $statusCodeApprv = strtoupper(trim((string) $lm->status));
            $chkCell = '<div class="text-center"><input type="checkbox" disabled></div>';
            if ($canApprove && $statusCodeApprv === 'F') {
                $chkCell = '<div class="text-center"><input type="checkbox" class="row-approve-pj"'
                    . ' value="' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-status="' . htmlspecialchars($statusCodeApprv, ENT_QUOTES, 'UTF-8') . '"></div>';
            }

            $row[] = $chkCell;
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


            $row[] = $lm->kdcust;
            $row[] = $lm->nmcust;
            $row[] = $lm->alamatcust;
            $row[] = $lm->nmkota;
            $row[] = $lm->kdcustdeliv;
            $row[] = $lm->nmcustdeliv;
            $row[] = $lm->alamatcustdeliv;
            $row[] = $lm->nmkotadeliv;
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

            $row[] = $lm->nmsalesman;
            // $row[] = $lm->pocust;
            $row[] = $lm->keterangan;

            $row[] = $lm->nmbranch;
            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_penjualan_apprv_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_penjualan_apprv_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntryPenjualan()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_postsales->q_penjualan_master_temp($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('sales/postsales/penjualan'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('sales/postsales/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $builder = $this->db->table('sc_tmp.penjualan');
        $builder_dtl = $this->db->table('sc_tmp.penjualan_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('sales/postsales/penjualan'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('sales/postsales/penjualan'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('sales/postsales/penjualan'));
        }

    }

    function addPenjualan()
    {
        /* Penambahan Squence */
        $data['title']="Input Penjualan";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.4'; $versirelease='I.S.B.4/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.S.B.4'";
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


        $flashError = session()->getFlashdata('penjualan_error');
        if (!empty($flashError)) {
            $data['message'] = "<div class='alert alert-danger'>" . esc($flashError) . "</div>" . ($data['message'] ?? '');
        }

        $param = " and trim(inputby)='$nama'";
        $data['mst'] = $this->m_postsales->q_penjualan_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_postsales->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('sales/postsales/penjualan'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_postsales->q_penjualan_master_temp($param)->getRowArray();

        /* Referensi SO (read-only) untuk header Penjualan:
           No. PO Customer, Order Number, No. DP, Tgl. Kirim, Customer
           Destination, Trader, End User. Sumber: sc_trx.salesorder dari SO
           yang detailnya sudah ditarik ke dokumen ini. */
        $docnoDraft    = trim((string) ($data['dtldata']['docno'] ?? ''));
        $data['soref'] = ($docnoDraft !== '') ? $this->pjSoRefRows($docnoDraft, $nama) : [];

        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_add_penjualan',$data);
    }


    public function getBranchInfoPenjualan()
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
        $prefix = trim($konfigurasiUmum[0]['penjualan']) ?? '';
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

    /**
     * Daftar SO untuk menu PENJUALAN.
     *
     * Berbeda dari api/globalmodule/list_so yang memfilter dari potongan suffix
     * docno (2 huruf setelah slash terakhir), method ini memfilter berdasarkan
     * kolom sc_trx.salesorder.cabang (idbranch). Dengan begitu SO yang suffix-nya
     * diubah menjadi angka (mis. SOF/2611/000001) tetap bisa ditarik selama
     * cabangnya sama dengan cabang header Penjualan.
     */
    public function list_so_penjualan()
    {
        $search   = strtoupper(trim((string) $this->request->getPost('_search_')));
        $branchId = trim((string) $this->request->getPost('_branchid_'));
        $cust     = trim((string) $this->request->getPost('_paramglobalcust_'));
        $kodeSO   = trim((string) $this->request->getPost('_paramglobal_'));

        // Escape kutip tunggal (pola query q_so() memakai string parameter).
        $searchEsc = str_replace("'", "''", $search);
        $branchEsc = str_replace("'", "''", $branchId);
        $custEsc   = str_replace("'", "''", $cust);
        $kodeEsc   = str_replace("'", "''", $kodeSO);

        $param = " and (so.docno ilike '%{$searchEsc}%'"
               . " or upper(coalesce(so.keterangan,'')) like '%{$searchEsc}%')";

        if ($branchEsc !== '') {
            // Filter utama: cabang SO harus sama dengan cabang header Penjualan.
            $param .= " and trim(so.cabang) = '{$branchEsc}'";
        } elseif ($kodeEsc !== '') {
            // Fallback kompatibilitas bila cabang belum terpilih.
            $param .= " and substring(trim(so.docno) from '.*/([A-Z]{2})') = '{$kodeEsc}'";
        }

        if ($custEsc !== '') {
            $param .= " and trim(so.kdcustomer) = '{$custEsc}'";
        }

        $param .= " order by so.docno asc";

        $items = $this->m_global->q_so($param)->getResult();
        $count = count($items);

        return $this->response->setJSON([
            'total_count'            => $count,
            'items'                  => $items,
            'incomplete_getResults'  => false,
        ]);
    }

    /**
     * Referensi Sales Order untuk header Penjualan (READ-ONLY).
     *
     * sc_tmp.penjualan / sc_trx.penjualan tidak memiliki kolom pocust,
     * ordernumber, nodp, delivdate, customerdestination, trader, maupun
     * enduser. Karena itu nilai referensi dibaca langsung dari
     * sc_trx.salesorder milik SO yang detailnya sudah ditarik ke dokumen
     * Penjualan ini (kolom docnoso pada sc_tmp.penjualan_dtl — terisi baik
     * oleh Tarik SO maupun Tarik DO).
     *
     * @return array<int,array<string,string>>
     */
    private function pjSoRefRows($docno, $inputby)
    {
        $docno   = trim((string) $docno);
        $inputby = trim((string) $inputby);

        if ($docno === '' || $inputby === '') {
            return [];
        }

        $sql = "SELECT TRIM(so.docno)                                AS docno,
                       so.docdate,
                       TRIM(COALESCE(so.kdcustomer, ''))           AS kdcustomer,
                       TRIM(COALESCE(so.nmcustomer, ''))           AS nmcustomer,
                       TRIM(COALESCE(so.pocust, ''))               AS pocust,
                       TRIM(COALESCE(so.ordernumber, ''))          AS ordernumber,
                       TRIM(COALESCE(so.nodp, ''))                 AS nodp,
                       so.delivdate,
                       TRIM(COALESCE(so.customerdestination, ''))  AS customerdestination,
                       TRIM(COALESCE(so.trader, ''))               AS trader,
                       TRIM(COALESCE(so.enduser, ''))              AS enduser,
                       TRIM(COALESCE(so.keterangan, ''))           AS keterangan,
                       TRIM(COALESCE(so.status, ''))               AS status,
                       /* Mata uang & pajak header SO (untuk auto-fill header Penjualan) */
                       TRIM(COALESCE(so.currcode, ''))             AS currcode,
                       COALESCE(so.kurs, 1)                        AS kurs,
                       TRIM(COALESCE(so.idtax, ''))                AS idtax,
                       /* isinclusive bertipe boolean */
                       CASE WHEN COALESCE(so.isinclusive, false)
                            THEN 'YES' ELSE 'NO' END               AS isinclusive
                  FROM sc_trx.salesorder so
                 WHERE TRIM(so.docno) IN (
                           SELECT DISTINCT TRIM(d.docnoso)
                             FROM sc_tmp.penjualan_dtl d
                            WHERE TRIM(d.docno) = ?
                              AND COALESCE(TRIM(d.inputby), '') = ?
                              AND COALESCE(TRIM(d.docnoso), '') <> ''
                       )
                 ORDER BY so.docdate ASC, so.docno ASC";

        $rows = $this->db->query($sql, [$docno, $inputby])->getResultArray();
        $out  = [];

        foreach ($rows as $row) {
            $docdate = trim((string) ($row['docdate'] ?? ''));
            $deliv   = trim((string) ($row['delivdate'] ?? ''));

            $out[] = [
                'docno'                => (string) ($row['docno'] ?? ''),
                'docdate'              => ($docdate !== '') ? date('d-m-Y', strtotime($docdate)) : '',
                'kdcustomer'           => (string) ($row['kdcustomer'] ?? ''),
                'nmcustomer'           => (string) ($row['nmcustomer'] ?? ''),
                'pocust'               => (string) ($row['pocust'] ?? ''),
                'ordernumber'          => (string) ($row['ordernumber'] ?? ''),
                'nodp'                 => (string) ($row['nodp'] ?? ''),
                'delivdate'            => ($deliv !== '') ? date('d-m-Y', strtotime($deliv)) : '',
                'customerdestination'  => (string) ($row['customerdestination'] ?? ''),
                'trader'               => (string) ($row['trader'] ?? ''),
                'enduser'              => (string) ($row['enduser'] ?? ''),
                'keterangan'           => (string) ($row['keterangan'] ?? ''),
                'status'               => (string) ($row['status'] ?? ''),
                'currcode'             => strtoupper(trim((string) ($row['currcode'] ?? ''))),
                'kurs'                 => (float) ($row['kurs'] ?? 1),
                'idtax'                => strtoupper(trim((string) ($row['idtax'] ?? ''))),
                'isinclusive'          => $this->pjYesNo($row['isinclusive'] ?? null),
            ];
        }

        return $out;
    }

    /**
     * Endpoint referensi SO (dipakai JS untuk menyegarkan panel referensi
     * setelah detail SO / DO ditarik tanpa reload halaman).
     */
    public function pjSoRef()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));

        return $this->response->setJSON([
            'success' => true,
            'rows'    => $this->pjSoRefRows($docno, $nama),
        ]);
    }

    /**
     * Lookup stok (read-only) untuk detail item Penjualan.
     * Sumber sama dengan validasi final: sc_trx.stkblc.
     */
    public function stock_penjualan_item()
    {
        $idbarang = trim((string) $this->request->getPost('idbarang'));
        $idgudang = trim((string) $this->request->getPost('idgudang'));
        $idspec   = trim((string) $this->request->getPost('idspec'));

        return $this->response->setJSON([
            'total' => $this->sales_stock_saldo($idbarang, $idgudang, $idspec),
        ]);
    }

    public function getNextSuffixPenjualan()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.penjualan')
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

    public function initPenjualanHeader()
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

        $builder = $this->db->table('sc_tmp.penjualan');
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



    // public function savePenjualanDetail()
    // {
    //     $nama   = trim($this->session->get('nama'));
    //     $docno  = strtoupper(trim($this->request->getPost('docno')));
    //     $docnoso = strtoupper(trim($this->request->getPost('docnoso')));
    //     $docnosj = strtoupper(trim($this->request->getPost('docnosj')));

    //     $idurut = $this->request->getPost('idurut'); // HAPUS strtoupper, biarkan apa adanya

    //     // Tambahkan mode untuk membedakan add/edit dengan lebih jelas
    //     // $mode = $this->request->getPost('mode'); // 'add' atau 'edit'

    //     if (!$docno) {
    //         return $this->response->setJSON([
    //             'success' => false,
    //             'message' => 'No. Jurnal tidak boleh kosong'
    //         ]);
    //     }

    //     // Harus salah satu: SO atau SJ (XOR)
    //     if (($docnoso && $docnosj) || (!$docnoso && !$docnosj)) {
    //         return $this->response->setJSON([
    //             'success' => false,
    //             'message' => 'Pilih salah satu: No. SO atau No. SJ (tidak boleh keduanya / kosong keduanya)'
    //         ]);
    //     }

    //     $isFromSJ = !empty($docnosj);



    //     $db = $this->db;
    //     $db->transStart();

    //     $builderSO = $db->table('sc_trx.salesorder');
    //     $soData = $builderSO
    //         ->select('currcode, kurs, idtax, isinclusive')
    //         ->where('docno', $docnoso)
    //         ->get()
    //         ->getRowArray();

    //     // Jika data SO tidak ditemukan, beri response error
    //     if (!$soData) {
    //         $db->transRollback();
    //         return $this->response->setJSON([
    //             'success' => false,
    //             'message' => "Data SO dengan nomor {$docnoso} tidak ditemukan"
    //         ]);
    //     }


    //     // =====================================================
    //     // CEK / INSERT HEADER
    //     // =====================================================
    //     $builderHeader = $db->table('sc_tmp.penjualan');

    //     $exists = $builderHeader
    //         ->where('docno', $docno)
    //         ->where('inputby', $nama)
    //         ->countAllResults();

    //     $reload = false;
    //     // Untuk pengambilan data dari POST

    //     if ($exists == 0) {
    //         $isinclusive = strtoupper(trim(
    //             $this->request->getPost('isinclusive')
    //             ?? $dataprocess->isinclusive
    //             ?? 'NO'
    //         ));

    //         $isinclusive = ($isinclusive === 'YES') ? 'YES' : 'NO';

    //         $isopenprice = strtoupper(trim(
    //             $this->request->getPost('isopenprice')
    //             ?? $dataprocess->isopenprice
    //             ?? 'NO'
    //         ));

    //         $isopenprice = ($isopenprice === 'YES') ? 'YES' : 'NO';

    //         $builderHeader->insert([
    //             'docno'     => $docno,
    //             'cabang'     => $this->request->getPost('cabang'),
    //             'docdate'   => date('Y-m-d', strtotime(trim($this->request->getPost('docdate')))),
    //             // 'delivdate'   => date('Y-m-d', strtotime(trim($this->request->getPost('delivdate')))),
    //             'jthtempo'     => $this->request->getPost('jthtempo'),
    //             'isinclusive'     => $isinclusive,
    //             'isopenprice'     => $isopenprice,

    //             'kdcustomer'    => strtoupper($this->request->getPost('kdcustomer')),
    //             'alamatcustomer'    => strtoupper($this->request->getPost('alamatcustomer')),
    //             'kdcustomerdeliv'    => strtoupper($this->request->getPost('kdcustomerdeliv')),
    //             'alamatcustomerdeliv'    => strtoupper($this->request->getPost('alamatcustomerdeliv')),
    //             // 'alamatkirim'    => strtoupper($this->request->getPost('alamatkirim')),
    //             'idtax'    => strtoupper($this->request->getPost('idtax')),
    //             'kdsalesman'    => ($this->request->getPost('kdsalesman')),
    //             'gradecustomer'    => ($this->request->getPost('gradecustomer')),
    //             'carabayar'    => strtoupper($this->request->getPost('carabayar')),
    //             // 'pocust'    => strtoupper($this->request->getPost('pocust')),
    //             'currcode'    => strtoupper($this->request->getPost('currcode')),
    //             'kurs'    => ($this->request->getPost('kurs')),
    //             'keterangan'    => strtoupper($this->request->getPost('keterangan')),
    //             // 'pocust'    => strtoupper($this->request->getPost('pocust')),
    //             // 'nodp'    => strtoupper($this->request->getPost('nodp')),
    //             'status'    => 'E',
    //             'inputby'   => $nama,
    //             'inputdate' => date('Y-m-d H:i:s')
    //         ]);

    //         $reload = true;
    //     }

    //     $builderDetail = $db->table('sc_tmp.penjualan_dtl');
    //     $insertCount = 0;
    //     $message = '';

    //     // CEK MODE: ADD atau EDIT
    //     if (!empty($idurut)) {

    //         $uniqueid = $this->request->getPost('uniqueid');
    //         // =====================================================
    //         // MODE EDIT - UPDATE DATA
    //         // =====================================================
    //         $qty         = $this->request->getPost('qty');
    //         // $qtybonus    = $this->request->getPost('qtybonus') ?: 0;
    //         $harga       = $this->request->getPost('harga') ?: 0;
    //         $multidisc   = $this->request->getPost('multidisc') ?: 0;
    //         // $volitem   = $this->request->getPost('volitem') ?: 0;
    //         // $biaya   = $this->request->getPost('biaya') ?: 0;
    //         // $biaya2   = $this->request->getPost('biaya2') ?: 0;
    //         $nilai       = $this->request->getPost('nilai') ?: 0;
    //         $description = strtoupper($this->request->getPost('description'));
    //         $idprincipal = strtoupper($this->request->getPost('idprincipal'));
    //         $idgudang = strtoupper($this->request->getPost('idgudang'));
    //         $idspec = strtoupper($this->request->getPost('idspec'));

    //         $nilai = $qty * $harga;
    //         $h = $db->table('sc_tmp.penjualan')
    //             ->select('kurs,idtax')
    //             ->where('docno', $docno)
    //             ->get()
    //             ->getRowArray();

    //         $kurs = $h['kurs'] ?? 1;
    //         $idtax = $h['idtax'] ?? 'NON';
    //         $nilaikonversi = $nilai * $kurs;
    //         $nilaipajak = 0;

    //         if (!empty($idtax) && trim($idtax) !== 'NON' && $nilai > 0) {
    //             $taxDetails = $db->table('sc_mst.tax_dtl')
    //                 ->select('percentation')
    //                 ->where('idtax', $idtax)
    //                 ->get()
    //                 ->getResultArray();

    //             $totalPersen = array_sum(array_column($taxDetails, 'percentation'));
    //             // $nilaipajak = $nilai + ($nilai * $totalPersen / 100);
    //             $nilaipajak = $nilai * $totalPersen / 100;
    //         }

    //         $builderDetail->where('uniqueid', $uniqueid)->update([
    //             'qty'          => $qty,
    //             // 'qtybonus'     => $qtybonus,
    //             'harga'        => $harga,
    //             'multidisc'    => $multidisc,
    //             'nilai'        => $nilai,
    //             'nilaikonversi' => $nilaikonversi,
    //             'nilaipajak' => $nilaipajak,
    //             'idtax' => $idtax,
    //             'kurs' => $kurs,
    //             'currcode' => $poData['currcode'] ?? '',
    //             // 'volitem'      => $volitem,

    //             // 'biaya'      => $biaya,
    //             // 'biaya2'      => $biaya2,
    //             'idprincipal'      => $idprincipal,
    //             'idgudang'      => $idgudang,
    //             'idspec'      => $idspec,

    //             'description' => $description,
    //             'updateby'     => $nama,
    //             'updatedate'   => date('Y-m-d H:i:s')
    //         ]);





    //         $message = 'Data berhasil diupdate';

    //     } else {
    //         // =====================================================
    //         // MODE ADD - INSERT DATA DARI PP
    //         // =====================================================
    //         $soDetails = $db->query("
    //             SELECT
    //                 docno,
    //                 idbarang,
    //                 uniqueid,
    //                 nmbarang,
    //                 unit,
    //                 qty,
    //                 idprincipal,
    //                 idgudang,
    //                 idspec,
    //                 nilaipajak,
    //                 nilaikonversi,
    //                 multidisc,
    //                 qtypenjualan,
    //                 harga,
    //                 currcode,
    //                 idtax,
    //                 kurs,
    //                 nilai
    //             FROM sc_trx.salesorder_dtl
    //             WHERE TRIM(docno) = ?
    //         ", [$docnoso])->getResult();

    //         if (empty($soDetails)) {
    //             $db->transRollback();
    //             return $this->response->setJSON([
    //                 'success' => false,
    //                 'message' => 'Data SO tidak ditemukan'
    //             ]);
    //         }

    //         foreach ($soDetails as $row) {
    //             $sisaQty = $row->qty - ($row->qtypenjualan);
    //             if ($sisaQty <= 0) continue;

    //             $duplicate = $builderDetail
    //                 ->where('docno', $docno)
    //                 ->where('uniqueid', $row->uniqueid)
    //                 ->countAllResults();

    //             $nilaiRow = $row->qty * $row->harga;
    //             $h = $db->table('sc_tmp.penjualan')
    //                 ->select('kurs,idtax')
    //                 ->where('docno', $docno)
    //                 ->get()
    //                 ->getRowArray();

    //             $kurs = $h['kurs'] ?? 1;
    //             $idtaxRow = $h['idtaxRow'] ?? 'NON';
    //             $nilaikonversiRow = $nilaiRow * $kurs;
    //             $nilaipajakRow = 0;

    //             if (!empty($idtaxRow) && trim($idtaxRow) !== 'NON' && $nilaiRow > 0) {
    //                 $taxDetails = $db->table('sc_mst.tax_dtl')
    //                     ->select('percentation')
    //                     ->where('idtax', $idtaxRow)
    //                     ->get()
    //                     ->getResultArray();

    //                 $totalPersen = array_sum(array_column($taxDetails, 'percentation'));
    //                 // $nilaipajakRow = $nilai + ($nilai * $totalPersen / 100);
    //                 $nilaipajakRow = $nilaiRow * $totalPersen / 100;
    //             }

    //             if ($duplicate == 0) {
    //                 $builderDetail->insert([
    //                     'docno'         => $docno,
    //                     'docnoso'       => $docnoso,
    //                     'idbarang'      => $row->idbarang,
    //                     'uniqueid'      => $row->uniqueid,
    //                     'nmbarang'      => $row->nmbarang,
    //                     'unit'          => $row->unit,
    //                     'qty'           => $sisaQty,
    //                     'idprincipal'   => $row->idprincipal,
    //                     'idgudang'      => $row->idgudang,
    //                     'idspec'        => $row->idspec,
    //                     'harga'         => $row->harga, // Default 0 untuk new insert
    //                     'multidisc'     =>  $row->multidisc, // Default 0 untuk new insert
    //                     'nilaipajak'    => $nilaipajakRow,
    //                     'nilaikonversi' => $nilaikonversiRow,
    //                     'currcode'      => $row->currcode,
    //                     'kurs'          => $row->kurs,
    //                     'idtax'         => $row->idtax,
    //                     'nilai'         => $sisaQty * $row->harga, // Default 0 untuk new insert
    //                     // 'description' => $row->description,
    //                     'inputby'       => $nama,
    //                     'inputdate'     => date('Y-m-d H:i:s')
    //                 ]);

    //                 $insertCount++;
    //             }
    //         }

    //         $message = $insertCount > 0
    //                     ? "$insertCount item berhasil ditambahkan"
    //                     : "Semua item sudah ada sebelumnya";
    //     }

    //     $penjualanHeader = $builderHeader->select('idtax')->where('docno', $docno)->get()->getRowArray();
    //     $idtax = $penjualanHeader['idtax'] ?? '';

    //     // Hitung total DPP (sum nilai dari po_dtl)
    //     $builderTotalDpp = $db->table('sc_tmp.penjualan_dtl');
    //     $totalDpp = $builderTotalDpp->select('COALESCE(SUM(nilai), 0) as total_dpp')
    //         ->where('docno', $docno)
    //         ->get()
    //         ->getRowArray();

    //     $dpp = $totalDpp['total_dpp'] ?? 0;

    //     // Hitung jumlah pajak berdasarkan idtax
    //     $jumlahPajak = 0;

    //     if (!empty($idtax) && trim($idtax) !== 'NON'  && $dpp > 0) {
    //         // Ambil detail tax dari sc_mst.tax_dtl
    //         $builderTaxDtl = $db->table('sc_mst.tax_dtl');
    //         $taxDetails = $builderTaxDtl->select('percentation')
    //             ->where('idtax', $idtax)
    //             ->get()
    //             ->getResultArray();

    //         foreach ($taxDetails as $tax) {
    //             $persentase = $tax['percentation'] ?? 0;
    //             $jumlahPajak += $dpp * ($persentase / 100);
    //         }
    //     }

    //     // Hitung total (DPP + Jumlah Pajak)
    //     $total = $dpp + $jumlahPajak;

    //     // Update header LPB
    //     $builderHeader->where('docno', $docno)->update([
    //         'dpp' => number_format($dpp, 4, '.', ''),
    //         'jumlahpajak' => number_format($jumlahPajak, 4, '.', ''),
    //         'total' => number_format($total, 4, '.', ''),
    //         'updateby' => $nama,
    //         'updatedate' => date('Y-m-d H:i:s')
    //     ]);

    //     $db->transComplete();

    //     return $this->response->setJSON([
    //         'success' => true,
    //         'reload'  => $reload,
    //         'message' => $message
    //     ]);
    // }

    /* =====================================================================
     * TARIK DO -> PENJUALAN (khusus halaman sales/postsales/addPenjualan)
     * ---------------------------------------------------------------------
     * pjListDO       : daftar DO yang sudah POSTED (status P) dan masih memiliki sisa qty
     * pjListDODetail : detail DO (parent-child pada modal Tarik DO)
     * pjPullDO       : tarik detail DO terpilih ke sc_tmp.penjualan_dtl
     * ===================================================================== */

    public function pjListDO()
    {
        $kdcustomer = strtoupper(trim((string) $this->request->getPost('kdcustomer')));
        $search     = trim((string) $this->request->getPost('search'));

        $sql = "SELECT a.docno,
                       a.docdate,
                       a.kdcustomer,
                       a.nmcustomer,
                       COALESCE(a.total, 0) AS total,
                       a.status,
                       COALESCE(a.currcode, '') AS currcode,
                       COALESCE(a.kurs, 0) AS kurs
                  FROM sc_trx.deliveryorder a
                 WHERE COALESCE(TRIM(a.docno), '') <> ''
                   AND UPPER(TRIM(a.status)) IN ('A', 'P')
                   AND (? = '' OR TRIM(a.kdcustomer) = ?)
                   AND (? = '' OR a.docno ILIKE ? OR a.nmcustomer ILIKE ?)
                   AND EXISTS (
                        SELECT 1
                          FROM sc_trx.deliveryorder_dtl d
                         WHERE TRIM(d.docno) = TRIM(a.docno)
                           AND (COALESCE(d.qty, 0) - COALESCE(d.qtysj, 0)) > 0
                   )
                 ORDER BY a.docdate DESC, a.docno DESC
                 LIMIT 50";

        $rows = $this->db->query($sql, [
            $kdcustomer, $kdcustomer,
            $search, '%' . $search . '%', '%' . $search . '%',
        ])->getResultArray();

        return $this->response->setJSON([
            'success' => true,
            'rows'    => $rows,
        ]);
    }

    public function pjListDODetail()
    {
        $nama    = trim($this->session->get('nama'));
        $docnodo = strtoupper(trim((string) $this->request->getPost('docnodo')));
        $docno   = strtoupper(trim((string) $this->request->getPost('docno')));

        if ($docnodo === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor DO tidak valid',
                'rows'    => [],
            ]);
        }

        $rows = $this->db->query("
            SELECT idurut,
                   TRIM(uniqueid) AS uniqueid,
                   TRIM(COALESCE(uniqueidso, '')) AS uniqueidso,
                   idbarang,
                   nmbarang,
                   COALESCE(idspec, '') AS idspec,
                   COALESCE(unit, '') AS unit,
                   COALESCE(qty, 0) AS qty,
                   COALESCE(qtysj, 0) AS qtysj,
                   COALESCE(harga, 0) AS harga,
                   COALESCE(multidisc, 0) AS multidisc,
                   COALESCE(idprincipal, '') AS idprincipal,
                   COALESCE(idgudang, '') AS idgudang,
                   COALESCE(description, '') AS description
              FROM sc_trx.deliveryorder_dtl
             WHERE TRIM(docno) = ?
             ORDER BY idurut ASC
        ", [$docnodo])->getResultArray();

        // Qty yang sudah masuk draft penjualan user ini (per baris DO)
        $pulled  = [];
        $tmpRows = $this->db->query("
            SELECT TRIM(COALESCE(uniqueiddo, '')) AS uid,
                   COALESCE(SUM(qty), 0) AS qty
              FROM sc_tmp.penjualan_dtl
             WHERE inputby = ?
               AND COALESCE(TRIM(uniqueiddo), '') <> ''
               AND (? = '' OR TRIM(docno) = ?)
             GROUP BY 1
        ", [$nama, $docno, $docno])->getResultArray();

        foreach ($tmpRows as $tmp) {
            $uid = trim((string) ($tmp['uid'] ?? ''));
            if ($uid !== '') {
                $pulled[$uid] = (float) ($tmp['qty'] ?? 0);
            }
        }

        // Qty yang sudah masuk dokumen penjualan FINAL untuk DO ini
        $trxRows = $this->db->query("
            SELECT TRIM(COALESCE(uniqueiddo, '')) AS uid,
                   COALESCE(SUM(qty), 0) AS qty
              FROM sc_trx.penjualan_dtl
             WHERE COALESCE(TRIM(uniqueiddo), '') <> ''
               AND TRIM(COALESCE(docnodo, '')) = ?
             GROUP BY 1
        ", [$docnodo])->getResultArray();

        foreach ($trxRows as $trx) {
            $uid = trim((string) ($trx['uid'] ?? ''));
            if ($uid !== '') {
                $pulled[$uid] = (float) ($pulled[$uid] ?? 0) + (float) ($trx['qty'] ?? 0);
            }
        }

        foreach ($rows as &$row) {
            $uid     = trim((string) ($row['uniqueid'] ?? ''));
            $dipakai = isset($pulled[$uid]) ? (float) $pulled[$uid] : 0;

            $row['qtydo']   = (float) ($row['qty'] ?? 0);
            $row['qtysisa'] = max(0, $row['qtydo'] - (float) ($row['qtysj'] ?? 0) - $dipakai);
            $row['sudah']   = ($dipakai > 0) ? 1 : 0;
        }
        unset($row);

        return $this->response->setJSON([
            'success' => true,
            'rows'    => $rows,
        ]);
    }


    public function pjPullDO()
    {
        $nama    = trim($this->session->get('nama'));
        $docno   = strtoupper(trim((string) $this->request->getPost('docno')));
        $docnodo = strtoupper(trim((string) $this->request->getPost('docnodo')));

        // Detail DO terpilih (uniqueid baris DO)
        $ids = $this->request->getPost('ids');
        if (is_string($ids)) {
            $ids     = trim($ids);
            $decoded = ($ids !== '' && $ids[0] === '[') ? json_decode($ids, true) : null;
            $ids     = is_array($decoded) ? $decoded : ($ids === '' ? [] : explode(',', $ids));
        }
        $ids = is_array($ids) ? $ids : [];

        $picks = [];
        foreach ($ids as $v) {
            $v = trim((string) $v);
            if ($v !== '') {
                $picks[$v] = $v;
            }
        }

        if ($docno === '' || $docnodo === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor jurnal / DO tidak valid',
            ]);
        }

        if (empty($picks)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Centang minimal satu detail DO yang akan ditarik',
            ]);
        }

        $db  = $this->db;
        $doH = $db->table('sc_trx.deliveryorder')->where('docno', $docnodo)->get()->getRowArray();

        if (!$doH) {
            return $this->response->setJSON([
                'success' => false,
                'message' => "Data DO dengan nomor {$docnodo} tidak ditemukan",
            ]);
        }

        /* Hanya DO yang sudah APPROVED (A) atau CETAK/PRINT-POSTED (P) yang
           boleh ditarik ke Penjualan — filter sama dengan pjListDO(). */
        $doStatus = strtoupper(trim((string) ($doH['status'] ?? '')));

        if (!in_array($doStatus, array('A', 'P'), true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => "DO {$docnodo} berstatus " . ($doStatus === '' ? '-' : $doStatus)
                    . ", hanya DO APPROVED (A) / CETAK-PRINT (P) yang dapat ditarik",
            ]);
        }

        $db->transStart();

        // =====================================================
        // HEADER (pola sama dengan savePenjualanDetail)
        // =====================================================
        $builderHeader = $db->table('sc_tmp.penjualan');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        /* Referensi SO / DO asal tarikan (ikut header DO) */
        $docnosoDo = strtoupper(trim((string) ($doH['docnoso'] ?? '')));

        /* Header SO asal DO — mata uang & pajak Penjualan mengikuti SO.
           Bila DO tidak memiliki SO, dipakai nilai header DO. */
        $soH = null;
        if ($docnosoDo !== '') {
            $soH = $db->table('sc_trx.salesorder')->where('docno', $docnosoDo)->get()->getRowArray();
        }

        if ($exists == 0) {
            $isinclusive = strtoupper(trim($this->request->getPost('isinclusive') ?? 'NO'));
            $isinclusive = ($isinclusive === 'YES') ? 'YES' : 'NO';

            $isopenprice = strtoupper(trim($this->request->getPost('isopenprice') ?? 'NO'));
            $isopenprice = ($isopenprice === 'YES') ? 'YES' : 'NO';

            $docdatePost = trim((string) $this->request->getPost('docdate'));
            $docdate     = ($docdatePost !== '') ? date('Y-m-d', strtotime($docdatePost)) : date('Y-m-d');

            $kdcustomer = strtoupper(trim((string) $this->request->getPost('kdcustomer')));
            if ($kdcustomer === '') {
                $kdcustomer = strtoupper(trim((string) ($doH['kdcustomer'] ?? '')));
            }

            $alamatcustomer = trim((string) $this->request->getPost('alamatcustomer'));
            if ($alamatcustomer === '') {
                $alamatcustomer = trim((string) ($doH['alamatcustomer'] ?? ''));
            }

            $kdcustomerdeliv = strtoupper(trim((string) $this->request->getPost('kdcustomerdeliv')));
            if ($kdcustomerdeliv === '') {
                $kdcustomerdeliv = strtoupper(trim((string) ($doH['kdcustomerdeliv'] ?? $doH['kdcustomer'] ?? '')));
            }

            $alamatcustomerdeliv = trim((string) $this->request->getPost('alamatcustomerdeliv'));
            if ($alamatcustomerdeliv === '') {
                $alamatcustomerdeliv = trim((string) ($doH['alamatcustomerdeliv'] ?? $doH['alamatcustomer'] ?? ''));
            }

            /* Mata uang & pajak header Penjualan otomatis mengikuti header SO
               asal DO (fallback ke header DO, lalu nilai form). */
            $currTaxSrc = $soH ?: $doH;

            $idtax = strtoupper(trim((string) ($currTaxSrc['idtax'] ?? '')));
            if ($idtax === '') {
                $idtax = strtoupper(trim((string) ($doH['idtax'] ?? '')));
            }
            if ($idtax === '') {
                $idtax = strtoupper(trim((string) $this->request->getPost('idtax')));
            }

            $currcode = strtoupper(trim((string) ($currTaxSrc['currcode'] ?? '')));
            if ($currcode === '') {
                $currcode = strtoupper(trim((string) ($doH['currcode'] ?? '')));
            }
            if ($currcode === '') {
                $currcode = strtoupper(trim((string) $this->request->getPost('currcode')));
            }

            $kurs = (float) ($currTaxSrc['kurs'] ?? 0);
            if ($kurs <= 0) {
                $kurs = (float) ($doH['kurs'] ?? 0);
            }
            if ($kurs <= 0) {
                $kurs = (float) $this->request->getPost('kurs');
            }
            if ($kurs <= 0) {
                $kurs = 1;
            }

            /* =================================================
             * INFO & KETERANGAN HEADER DO IKUT DIMASUKKAN
             * Nilai dari form dipakai bila ada, selain itu
             * ambil dari header sc_trx.deliveryorder.
             * ================================================= */
            $pemohon = trim((string) $this->request->getPost('pemohon'));
            if ($pemohon === '') {
                $pemohon = trim((string) ($doH['pemohon'] ?? ''));
            }

            $nmcustomer = trim((string) $this->request->getPost('nmcustomer'));
            if ($nmcustomer === '') {
                $nmcustomer = trim((string) ($doH['nmcustomer'] ?? ''));
            }

            $nmcustomerdeliv = trim((string) $this->request->getPost('nmcustomerdeliv'));
            if ($nmcustomerdeliv === '') {
                $nmcustomerdeliv = trim((string) ($doH['nmcustomerdeliv'] ?? ''));
                if ($nmcustomerdeliv === '') {
                    $nmcustomerdeliv = $nmcustomer;
                }
            }

            $jthtempo = trim((string) $this->request->getPost('jthtempo'));
            if ($jthtempo === '') {
                $jthtempo = trim((string) ($doH['jthtempo'] ?? ''));
            }

            $kdsalesman = strtoupper(trim((string) $this->request->getPost('kdsalesman')));
            if ($kdsalesman === '') {
                $kdsalesman = strtoupper(trim((string) ($doH['kdsalesman'] ?? '')));
            }

            $gradecustomer = strtoupper(trim((string) $this->request->getPost('gradecustomer')));
            if ($gradecustomer === '') {
                $gradecustomer = strtoupper(trim((string) ($doH['gradecustomer'] ?? '')));
            }

            $carabayar = strtoupper(trim((string) $this->request->getPost('carabayar')));
            if ($carabayar === '') {
                $carabayar = strtoupper(trim((string) ($doH['carabayar'] ?? '')));
            }

            $keterangan = strtoupper(trim((string) $this->request->getPost('keterangan')));
            if ($keterangan === '') {
                $keterangan = strtoupper(trim((string) ($doH['keterangan'] ?? '')));
            }

            $builderHeader->insert([
                'docno'               => $docno,
                'docnoso'             => ($docnosoDo !== '') ? $docnosoDo : null,
                'docnodo'             => $docnodo,
                'cabang'              => $this->request->getPost('cabang'),
                'docdate'             => $docdate,
                'pemohon'             => $pemohon,
                'jthtempo'            => ($jthtempo !== '') ? $jthtempo : null,
                'isinclusive'         => $isinclusive,
                'isopenprice'         => $isopenprice,
                'kdcustomer'          => $kdcustomer,
                'nmcustomer'          => $nmcustomer,
                'alamatcustomer'      => strtoupper($alamatcustomer),
                'kdcustomerdeliv'     => $kdcustomerdeliv,
                'nmcustomerdeliv'     => $nmcustomerdeliv,
                'alamatcustomerdeliv' => strtoupper($alamatcustomerdeliv),
                'idtax'               => $idtax,
                'kdsalesman'          => $kdsalesman,
                'gradecustomer'       => $gradecustomer,
                'carabayar'           => $carabayar,
                'currcode'            => $currcode,
                'kurs'                => $kurs,
                'keterangan'          => $keterangan,
                'status'              => 'E',
                'inputby'             => $nama,
                'inputdate'           => date('Y-m-d H:i:s'),
            ]);

            $reload = true;
        } else {
            /* Header sudah ada (mis. baris diinput lebih dulu): lengkapi
               informasi & keterangan yang masih kosong dari header DO. */
            $headNow = $builderHeader
                ->select('pemohon, nmcustomer, nmcustomerdeliv, keterangan, carabayar, kdsalesman, gradecustomer, jthtempo, docnoso, docnodo')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            if ($headNow) {
                $doInfo = [
                    'pemohon'         => (string) ($doH['pemohon'] ?? ''),
                    'nmcustomer'      => (string) ($doH['nmcustomer'] ?? ''),
                    'nmcustomerdeliv' => ((string) ($doH['nmcustomerdeliv'] ?? '') !== '')
                        ? (string) $doH['nmcustomerdeliv']
                        : (string) ($doH['nmcustomer'] ?? ''),
                    'keterangan'      => (string) ($doH['keterangan'] ?? ''),
                    'carabayar'       => (string) ($doH['carabayar'] ?? ''),
                    'kdsalesman'      => (string) ($doH['kdsalesman'] ?? ''),
                    'gradecustomer'   => (string) ($doH['gradecustomer'] ?? ''),
                    'jthtempo'        => (string) ($doH['jthtempo'] ?? ''),
                    'docnoso'         => $docnosoDo,
                    'docnodo'         => $docnodo,
                ];

                $fill = [];
                foreach ($doInfo as $col => $val) {
                    if (trim((string) ($headNow[$col] ?? '')) === '' && trim($val) !== '') {
                        $fill[$col] = $val;
                    }
                }

                if (!empty($fill)) {
                    $fill['updateby']   = $nama;
                    $fill['updatedate'] = date('Y-m-d H:i:s');

                    $db->table('sc_tmp.penjualan')
                        ->where('docno', $docno)
                        ->where('inputby', $nama)
                        ->update($fill);
                }
            }

            /* Selaraskan mata uang, pajak, dan kurs dengan header SO asal DO
               (fallback header DO) agar draft langsung mengikuti SO. */
            $syncSrc = $soH ?: $doH;
            $sync    = [];

            $syncCurr = strtoupper(trim((string) ($syncSrc['currcode'] ?? '')));
            if ($syncCurr !== '') {
                $sync['currcode'] = $syncCurr;
            }

            $syncTax = strtoupper(trim((string) ($syncSrc['idtax'] ?? '')));
            if ($syncTax !== '') {
                $sync['idtax'] = $syncTax;
            }

            $syncKurs = (float) ($syncSrc['kurs'] ?? 0);
            if ($syncKurs > 0) {
                $sync['kurs'] = $syncKurs;
            }

            if (!empty($sync)) {
                $sync['updateby']   = $nama;
                $sync['updatedate'] = date('Y-m-d H:i:s');

                $db->table('sc_tmp.penjualan')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($sync);
            }
        }

        // =====================================================
        // DETAIL DO -> sc_tmp.penjualan_dtl
        // =====================================================
        $builderDetail = $db->table('sc_tmp.penjualan_dtl');

        $ph     = implode(',', array_fill(0, count($picks), '?'));
        $params = array_merge([$docnodo], array_values($picks));

        $rows = $db->query("
            SELECT idurut,
                   TRIM(uniqueid) AS uniqueid,
                   TRIM(COALESCE(uniqueidso, '')) AS uniqueidso,
                   idbarang,
                   nmbarang,
                   COALESCE(idspec, '') AS idspec,
                   COALESCE(unit, '') AS unit,
                   COALESCE(qty, 0) AS qty,
                   COALESCE(qtysj, 0) AS qtysj,
                   COALESCE(harga, 0) AS harga,
                   COALESCE(multidisc, 0) AS multidisc,
                   COALESCE(idprincipal, '') AS idprincipal,
                   COALESCE(idgudang, '') AS idgudang,
                   COALESCE(description, '') AS description
              FROM sc_trx.deliveryorder_dtl
             WHERE TRIM(docno) = ?
               AND TRIM(uniqueid) IN ({$ph})
             ORDER BY idurut ASC
        ", $params)->getResultArray();

        if (empty($rows)) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Detail DO yang dipilih tidak ditemukan',
            ]);
        }

        /* =====================================================
           ETD / ETA baris DO diambil dari SO asal
           (sc_trx.salesorder_dtl), dicocokkan dengan docno SO pada
           header DO + uniqueidso baris DO.
           ===================================================== */
        $soEtdMap = [];

        $soUidList = [];
        foreach ($rows as $row) {
            $uidSo = trim((string) ($row['uniqueidso'] ?? ''));
            if ($uidSo !== '') {
                $soUidList[$uidSo] = $uidSo;
            }
        }
        $soUidList = array_values($soUidList);

        if (!empty($soUidList)) {
            $phSo = implode(',', array_fill(0, count($soUidList), '?'));

            // Kunci utama: docno SO (header DO) + uniqueid baris SO
            if ($docnosoDo !== '') {
                $soRows = $db->query("
                    SELECT TRIM(uniqueid) AS uid, etd, eta
                      FROM sc_trx.salesorder_dtl
                     WHERE TRIM(docno) = ?
                       AND TRIM(uniqueid) IN ({$phSo})
                ", array_merge([$docnosoDo], $soUidList))->getResultArray();

                foreach ($soRows as $soRow) {
                    $soEtdMap[trim((string) $soRow['uid'])] = [
                        'etd' => $soRow['etd'] ?? null,
                        'eta' => $soRow['eta'] ?? null,
                    ];
                }
            }

            // Cadangan: cocokkan uniqueid saja (bila docnoso header kosong/beda)
            $soMissing = array_values(array_diff($soUidList, array_keys($soEtdMap)));
            if (!empty($soMissing)) {
                $phMiss = implode(',', array_fill(0, count($soMissing), '?'));

                $soRows = $db->query("
                    SELECT TRIM(uniqueid) AS uid, etd, eta
                      FROM sc_trx.salesorder_dtl
                     WHERE TRIM(uniqueid) IN ({$phMiss})
                ", $soMissing)->getResultArray();

                foreach ($soRows as $soRow) {
                    $soEtdMap[trim((string) $soRow['uid'])] = [
                        'etd' => $soRow['etd'] ?? null,
                        'eta' => $soRow['eta'] ?? null,
                    ];
                }
            }
        }

        $head = $db->table('sc_tmp.penjualan')
            ->select('kurs, idtax, currcode')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        $kursHeader = (float) ($head['kurs'] ?? 1);
        if ($kursHeader <= 0) {
            $kursHeader = 1;
        }

        $idtaxHeader = trim((string) ($head['idtax'] ?? 'NON'));
        $currHeader  = trim((string) ($head['currcode'] ?? ''));

        $taxPercent = 0;
        if ($idtaxHeader !== '' && strtoupper($idtaxHeader) !== 'NON') {
            $taxRows = $db->table('sc_mst.tax_dtl')
                ->select('percentation')
                ->where('idtax', $idtaxHeader)
                ->get()
                ->getResultArray();

            $taxPercent = array_sum(array_column($taxRows, 'percentation'));
        }

        $inserted  = 0;

        foreach ($rows as $row) {
            $uid = trim((string) ($row['uniqueid'] ?? ''));
            if ($uid === '') {
                continue;
            }

            $uidSo  = trim((string) ($row['uniqueidso'] ?? ''));
            $etdRow = $soEtdMap[$uidSo]['etd'] ?? null;
            $etaRow = $soEtdMap[$uidSo]['eta'] ?? null;

            // Sudah ada di dokumen ini?
            $dup = $db->query("
                SELECT COUNT(*) AS c
                  FROM sc_tmp.penjualan_dtl
                 WHERE docno = ?
                   AND inputby = ?
                   AND TRIM(COALESCE(uniqueiddo, '')) = ?
            ", [$docno, $nama, $uid])->getRowArray();

            if ((int) ($dup['c'] ?? 0) > 0) {
                /* Baris sudah ditarik sebelumnya: lengkapi ETD/ETA yang kosong
                   dari SO asal agar tidak tertinggal null. */
                if ($etdRow !== null || $etaRow !== null) {
                    $db->query("
                        UPDATE sc_tmp.penjualan_dtl
                           SET etd = COALESCE(etd, ?),
                               eta = COALESCE(eta, ?)
                         WHERE docno = ?
                           AND inputby = ?
                           AND TRIM(COALESCE(uniqueiddo, '')) = ?
                    ", [$etdRow, $etaRow, $docno, $nama, $uid]);
                }

                continue;
            }

            // Qty yang sudah dipakai draft lain milik user ini
            $lain = $db->query("
                SELECT COALESCE(SUM(qty), 0) AS qty
                  FROM sc_tmp.penjualan_dtl
                 WHERE inputby = ?
                   AND TRIM(COALESCE(uniqueiddo, '')) = ?
                   AND docno <> ?
            ", [$nama, $uid, $docno])->getRowArray();

            $sisa = (float) ($row['qty'] ?? 0)
                  - (float) ($row['qtysj'] ?? 0)
                  - (float) ($lain['qty'] ?? 0);

            // Kurangi qty yang sudah masuk dokumen penjualan FINAL untuk DO ini
            $trxFinal = $db->query("
                SELECT COALESCE(SUM(qty), 0) AS qty
                  FROM sc_trx.penjualan_dtl
                 WHERE TRIM(COALESCE(uniqueiddo, '')) = ?
                   AND TRIM(COALESCE(docnodo, '')) = ?
            ", [$uid, $docnodo])->getRowArray();

            $sisa -= (float) ($trxFinal['qty'] ?? 0);

            if ($sisa <= 0) {
                continue;
            }

            $harga = (float) ($row['harga'] ?? 0);
            $disc  = (float) ($row['multidisc'] ?? 0);

            $idspec = trim((string) ($row['idspec'] ?? ''));
            if (strtoupper($idspec) === 'NULL') {
                $idspec = '';
            }

            $nilai         = $sisa * $harga;
            $nilaikonversi = $nilai * $kursHeader;
            $nilaipajak    = ($taxPercent > 0) ? ($nilai * $taxPercent / 100) : 0;

            $builderDetail->insert([
                'docno'          => $docno,
                'docnoso'        => $docnosoDo,
                'docnodo'        => $docnodo,
                'idurutdo'       => (int) ($row['idurut'] ?? 0),
                'uniqueiddo'     => $uid,
                'uniqueidso'     => trim((string) ($row['uniqueidso'] ?? '')),
                'uniqueid'       => (trim((string) ($row['uniqueidso'] ?? '')) !== '')
                                        ? trim((string) $row['uniqueidso'])
                                        : $uid,
                'idbarang'       => strtoupper(trim((string) ($row['idbarang'] ?? ''))),
                'nmbarang'       => strtoupper(trim((string) ($row['nmbarang'] ?? ''))),
                /* Barang menurut dokumen sumber (DO) disimpan sebagai referensi
                   sehingga kolom "Item SJ / DO" pada grid terisi. */
                'idbarangref'    => strtoupper(trim((string) ($row['idbarang'] ?? ''))),
                'nmbarangref'    => strtoupper(trim((string) ($row['nmbarang'] ?? ''))),
                'idprincipal'    => strtoupper(trim((string) ($row['idprincipal'] ?? ''))),
                'idgudang'       => strtoupper(trim((string) ($row['idgudang'] ?? ''))),
                'idspec'         => $idspec,
                'unit'           => strtoupper(trim((string) ($row['unit'] ?? ''))),
                'qtyref'         => (float) ($row['qty'] ?? 0),
                'hargasatuanref' => $harga,
                'qty'            => $sisa,
                'harga'          => $harga,
                'hargasatuan'    => $harga,
                'multidisc'      => $disc,
                'nilai'          => $nilai,
                'idtax'          => $idtaxHeader,
                'currcode'       => $currHeader,
                'kurs'           => $kursHeader,
                'nilaikonversi'  => $nilaikonversi,
                'nilaipajak'     => $nilaipajak,
                'description'    => strtoupper(trim((string) ($row['description'] ?? ''))),
                'etd'            => $etdRow,
                'eta'            => $etaRow,
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s'),
            ]);

            $inserted++;
        }

        // =====================================================
        // HITUNG TOTAL HEADER
        // =====================================================
        $penjualanHeader = $builderHeader->select('idtax')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()->getRowArray();

        $idtaxHead = trim((string) ($penjualanHeader['idtax'] ?? ''));

        $totalDpp = $db->table('sc_tmp.penjualan_dtl')
            ->select('COALESCE(SUM(nilai), 0) AS total_dpp')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        $dpp         = (float) ($totalDpp['total_dpp'] ?? 0);
        $jumlahPajak = 0;

        if ($idtaxHead !== '' && strtoupper($idtaxHead) !== 'NON' && $dpp > 0) {
            $taxRows = $db->table('sc_mst.tax_dtl')
                ->select('percentation')
                ->where('idtax', $idtaxHead)
                ->get()
                ->getResultArray();

            foreach ($taxRows as $tax) {
                $jumlahPajak += $dpp * (((float) ($tax['percentation'] ?? 0)) / 100);
            }
        }

        $total = $dpp + $jumlahPajak;

        $builderHeader->where('inputby', $nama)
            ->where('docno', $docno)
            ->update([
                'dpp'         => number_format($dpp, 4, '.', ''),
                'jumlahpajak' => number_format($jumlahPajak, 4, '.', ''),
                'total'       => number_format($total, 4, '.', ''),
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s'),
            ]);

        $db->transComplete();

        if (!$db->transStatus()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menarik DO, transaksi dibatalkan',
            ]);
        }

        return $this->response->setJSON([
            'success'  => true,
            'reload'   => $reload,
            'inserted' => $inserted,
            /* Header sumber tarikan: mata uang & pajak header Penjualan
               otomatis mengikuti header SO (fallback header DO). */
            'so_head'  => [
                'docno'       => $docnosoDo,
                'currcode'    => strtoupper(trim((string) ($soH['currcode'] ?? $doH['currcode'] ?? ''))),
                'kurs'        => (float) ($soH['kurs'] ?? $doH['kurs'] ?? 0),
                'idtax'       => strtoupper(trim((string) ($soH['idtax'] ?? $doH['idtax'] ?? ''))),
                'isinclusive' => $this->pjYesNo($soH['isinclusive'] ?? $doH['isinclusive'] ?? null),
            ],
            'message'  => $inserted > 0
                ? $inserted . ' detail DO berhasil ditarik'
                : 'Tidak ada detail baru (sudah ada di dokumen ini)',
        ]);
    }

    /* =====================================================================
     * TARIK SO -> PENJUALAN (modal Tarik SO / DO pada addPenjualan)
     * ---------------------------------------------------------------------
     * Catatan outstanding SO:
     * kolom sc_trx.salesorder_dtl.qtydo & qtypenjualan TIDAK dipelihara
     * (tidak ada trigger/function yang meng-update-nya, nilainya selalu 0),
     * jadi sisa SO dihitung dari dokumen nyata:
     *   1) qty yang sudah masuk DO di sc_trx (status bukan C / E)
     *   2) qty yang sudah masuk Penjualan final yang ditarik langsung dari SO
     *      (penjualan_dtl.uniqueiddo kosong + docnoso terisi)
     *   3) qty yang masih berstatus draft di sc_tmp.penjualan_dtl
     * Baris penjualan yang berasal dari DO / SJ tidak dihitung lagi karena
     * sudah terwakili oleh qty DO pada poin 1.
     * ===================================================================== */

    /**
     * Subquery agregat qty SO yang sudah terpakai (per uniqueid baris SO).
     * Kolom: uid, qty_do, qty_pj, qty_used.
     */
    private function pjSoUsedQtySql(): string
    {
        return "(SELECT u.uid,
                        SUM(u.qty_do) AS qty_do,
                        SUM(u.qty_pj) AS qty_pj,
                        SUM(u.qty_do) + SUM(u.qty_pj) AS qty_used
                   FROM (
                         SELECT TRIM(d.uniqueidso) AS uid,
                                COALESCE(d.qty, 0) AS qty_do,
                                0::numeric AS qty_pj
                           FROM sc_trx.deliveryorder_dtl d
                           JOIN sc_trx.deliveryorder h ON h.docno = d.docno
                          WHERE COALESCE(TRIM(d.uniqueidso), '') <> ''
                            AND h.status NOT IN ('C', 'E')
                         UNION ALL
                         SELECT TRIM(p.uniqueid) AS uid,
                                0::numeric AS qty_do,
                                COALESCE(p.qty, 0) AS qty_pj
                           FROM sc_trx.penjualan_dtl p
                           JOIN sc_trx.penjualan ph ON ph.docno = p.docno
                          WHERE COALESCE(TRIM(p.uniqueid), '') <> ''
                            AND COALESCE(TRIM(p.uniqueiddo), '') = ''
                            AND COALESCE(TRIM(p.docnoso), '') <> ''
                            AND ph.status NOT IN ('C')
                        ) u
                  GROUP BY u.uid)";
    }

    /** Normalisasi nilai boolean PostgreSQL menjadi 'YES' / 'NO'. */
    private function pjYesNo($v): string
    {
        if (is_bool($v)) {
            return $v ? 'YES' : 'NO';
        }

        return in_array(strtoupper(trim((string) $v)), ['T', 'TRUE', '1', 'Y', 'YES'], true)
            ? 'YES'
            : 'NO';
    }

    /**
     * Daftar SO outstanding untuk modal Tarik SO.
     * Hanya SO yang masih punya minimal satu baris outstanding yang tampil.
     */
    public function pjListSO()
    {
        $kdcustomer = strtoupper(trim((string) $this->request->getPost('kdcustomer')));
        $search     = trim((string) $this->request->getPost('search'));
        $used       = $this->pjSoUsedQtySql();

        $sql = "SELECT a.docno,
                       a.docdate,
                       a.kdcustomer,
                       a.nmcustomer,
                       COALESCE(a.total, 0) AS total,
                       a.status,
                       COALESCE(a.currcode, '') AS currcode,
                       COALESCE(a.kurs, 0) AS kurs,
                       COALESCE(o.sisa_qty, 0) AS sisa_qty,
                       COALESCE(o.sisa_nilai, 0) AS sisa_nilai,
                       COALESCE(o.jml_baris, 0) AS jml_baris
                  FROM sc_trx.salesorder a
                  JOIN (SELECT z.docno,
                               SUM(z.sisa) AS sisa_qty,
                               SUM(z.sisa * z.harga * (1 - COALESCE(z.multidisc, 0) / 100)) AS sisa_nilai,
                               COUNT(*) AS jml_baris
                          FROM (SELECT TRIM(sd.docno) AS docno,
                                       GREATEST(COALESCE(sd.qty, 0) - COALESCE(u.qty_used, 0), 0) AS sisa,
                                       COALESCE(sd.harga, 0) AS harga,
                                       COALESCE(sd.multidisc, 0) AS multidisc
                                  FROM sc_trx.salesorder_dtl sd
                                  LEFT JOIN {$used} u ON u.uid = TRIM(sd.uniqueid)) z
                         WHERE z.sisa > 0
                         GROUP BY z.docno) o
                    ON o.docno = TRIM(a.docno)
                 WHERE COALESCE(TRIM(a.docno), '') <> ''
                   AND UPPER(TRIM(a.status)) IN ('A', 'P')
                   AND (? = '' OR TRIM(a.kdcustomer) = ?)
                   AND (? = '' OR a.docno ILIKE ? OR a.nmcustomer ILIKE ?)
                 ORDER BY a.docdate DESC, a.docno DESC
                 LIMIT 50";

        $rows = $this->db->query($sql, [
            $kdcustomer, $kdcustomer,
            $search, '%' . $search . '%', '%' . $search . '%',
        ])->getResultArray();

        return $this->response->setJSON([
            'success' => true,
            'rows'    => $rows,
        ]);
    }

    /**
     * Detail baris SO + qty outstanding (untuk modal Tarik SO).
     */
    public function pjListSODetail()
    {
        $nama    = trim((string) $this->session->get('nama'));
        $docnoso = strtoupper(trim((string) $this->request->getPost('docnoso')));
        $docno   = strtoupper(trim((string) $this->request->getPost('docno')));

        if ($docnoso === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor SO tidak valid',
                'rows'    => [],
            ]);
        }

        $db = $this->db;

        $head = $db->table('sc_trx.salesorder')
            ->select('docno, docdate, kdcustomer, nmcustomer, status, currcode, kurs')
            ->where('docno', $docnoso)
            ->get()
            ->getRowArray();

        if (!$head) {
            return $this->response->setJSON([
                'success' => false,
                'message' => "Data SO dengan nomor {$docnoso} tidak ditemukan",
                'rows'    => [],
            ]);
        }

        $rows = $db->query("
            SELECT idurut,
                   TRIM(uniqueid) AS uniqueid,
                   idbarang,
                   nmbarang,
                   COALESCE(idspec, '') AS idspec,
                   COALESCE(unit, '') AS unit,
                   COALESCE(qty, 0) AS qty,
                   COALESCE(harga, 0) AS harga,
                   COALESCE(multidisc, 0) AS multidisc,
                   COALESCE(idprincipal, '') AS idprincipal,
                   COALESCE(idgudang, '') AS idgudang,
                   COALESCE(description, '') AS description,
                   etd,
                   eta
              FROM sc_trx.salesorder_dtl
             WHERE TRIM(docno) = ?
             ORDER BY idurut ASC
        ", [$docnoso])->getResultArray();

        // Qty yang sudah terpakai di dokumen final (DO + penjualan langsung dari SO)
        $usedMap  = [];
        $usedSql  = $this->pjSoUsedQtySql();

        $usedRows = $db->query("
            SELECT u.uid, u.qty_do, u.qty_pj
              FROM {$usedSql} u
             WHERE u.uid IN (SELECT TRIM(uniqueid) FROM sc_trx.salesorder_dtl WHERE TRIM(docno) = ?)
        ", [$docnoso])->getResultArray();

        foreach ($usedRows as $used) {
            $uid = trim((string) ($used['uid'] ?? ''));
            if ($uid !== '') {
                $usedMap[$uid] = [
                    'qty_do' => (float) ($used['qty_do'] ?? 0),
                    'qty_pj' => (float) ($used['qty_pj'] ?? 0),
                ];
            }
        }

        // Qty draft penjualan: dipisah antara dokumen ini dan dokumen lain
        $draftMap = [];

        $draftRows = $db->query("
            SELECT TRIM(COALESCE(uniqueid, '')) AS uid,
                   COALESCE(SUM(CASE WHEN TRIM(docno) = ? AND inputby = ? THEN COALESCE(qty, 0) ELSE 0 END), 0) AS qty_this,
                   COALESCE(SUM(CASE WHEN TRIM(docno) <> ? THEN COALESCE(qty, 0) ELSE 0 END), 0) AS qty_other
              FROM sc_tmp.penjualan_dtl
             WHERE COALESCE(TRIM(uniqueid), '') <> ''
               AND COALESCE(TRIM(uniqueiddo), '') = ''
               AND COALESCE(TRIM(docnoso), '') <> ''
             GROUP BY 1
        ", [$docno, $nama, $docno])->getResultArray();

        foreach ($draftRows as $draft) {
            $uid = trim((string) ($draft['uid'] ?? ''));
            if ($uid !== '') {
                $draftMap[$uid] = [
                    'qty_this'  => (float) ($draft['qty_this'] ?? 0),
                    'qty_other' => (float) ($draft['qty_other'] ?? 0),
                ];
            }
        }

        foreach ($rows as &$row) {
            $uid     = trim((string) ($row['uniqueid'] ?? ''));
            $qtySo   = (float) ($row['qty'] ?? 0);
            $qtyDo   = (float) ($usedMap[$uid]['qty_do'] ?? 0);
            $qtyPj   = (float) ($usedMap[$uid]['qty_pj'] ?? 0);
            $qtyLain = (float) ($draftMap[$uid]['qty_other'] ?? 0);
            $pulled  = (float) ($draftMap[$uid]['qty_this'] ?? 0);

            $row['qtyso']   = $qtySo;
            $row['qtydo']   = $qtyDo;
            $row['qtypj']   = $qtyPj;
            $row['qtylain'] = $qtyLain;
            $row['qtyused'] = $qtyDo + $qtyPj + $qtyLain;
            $row['qtysisa'] = max(0, $qtySo - $row['qtyused'] - $pulled);
            $row['sudah']   = ($pulled > 0) ? 1 : 0;
        }
        unset($row);

        return $this->response->setJSON([
            'success' => true,
            'head'    => [
                'docno'       => trim((string) ($head['docno'] ?? '')),
                'docdate'     => $head['docdate'] ?? null,
                'kdcustomer'  => trim((string) ($head['kdcustomer'] ?? '')),
                'nmcustomer'  => trim((string) ($head['nmcustomer'] ?? '')),
                'currcode'    => trim((string) ($head['currcode'] ?? '')),
                'kurs'        => (float) ($head['kurs'] ?? 0),
            ],
            'rows'    => $rows,
        ]);
    }

    /**
     * Tarik detail SO (sc_trx.salesorder_dtl) -> sc_tmp.penjualan_dtl.
     * Pola mengikuti pjPullDO, sumber data SO dan memperhitungkan qty
     * yang sudah terpakai DO / penjualan / draft penjualan lain.
     */
    public function pjPullSO()
    {
        $nama    = trim($this->session->get('nama'));
        $docno   = strtoupper(trim((string) $this->request->getPost('docno')));
        $docnoso = strtoupper(trim((string) $this->request->getPost('docnoso')));

        // Detail SO terpilih (uniqueid baris SO)
        $ids = $this->request->getPost('ids');
        if (is_string($ids)) {
            $ids     = trim($ids);
            $decoded = ($ids !== '' && $ids[0] === '[') ? json_decode($ids, true) : null;
            $ids     = is_array($decoded) ? $decoded : ($ids === '' ? [] : explode(',', $ids));
        }
        $ids = is_array($ids) ? $ids : [];

        $picks = [];
        foreach ($ids as $v) {
            $v = trim((string) $v);
            if ($v !== '') {
                $picks[$v] = $v;
            }
        }

        if ($docno === '' || $docnoso === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor jurnal / SO tidak valid',
            ]);
        }

        if (empty($picks)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Centang minimal satu detail SO yang akan ditarik',
            ]);
        }

        $db  = $this->db;
        $soH = $db->table('sc_trx.salesorder')->where('docno', $docnoso)->get()->getRowArray();

        if (!$soH) {
            return $this->response->setJSON([
                'success' => false,
                'message' => "Data SO dengan nomor {$docnoso} tidak ditemukan",
            ]);
        }

        /* Hanya SO yang sudah APPROVED (A) atau CETAK/PRINT-POSTED (P) yang
           boleh ditarik — filter sama dengan pjListSO(). */
        $soStatus = strtoupper(trim((string) ($soH['status'] ?? '')));

        if (!in_array($soStatus, array('A', 'P'), true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => "SO {$docnoso} berstatus " . ($soStatus === '' ? '-' : $soStatus)
                    . ", hanya SO APPROVED (A) / CETAK-PRINT (P) yang dapat ditarik",
            ]);
        }

        $db->transStart();

        // =====================================================
        // HEADER (pola sama dengan pjPullDO)
        // =====================================================
        $builderHeader = $db->table('sc_tmp.penjualan');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        if ($exists == 0) {
            $isinclusive = strtoupper(trim($this->request->getPost('isinclusive') ?? ''));
            if ($isinclusive !== 'YES' && $isinclusive !== 'NO') {
                $isinclusive = $this->pjYesNo($soH['isinclusive'] ?? null);
            }

            $isopenprice = strtoupper(trim($this->request->getPost('isopenprice') ?? ''));
            if ($isopenprice !== 'YES' && $isopenprice !== 'NO') {
                $isopenprice = $this->pjYesNo($soH['isopenprice'] ?? null);
            }

            $docdatePost = trim((string) $this->request->getPost('docdate'));
            $docdate     = ($docdatePost !== '')
                ? date('Y-m-d', strtotime($docdatePost))
                : (trim((string) ($soH['docdate'] ?? '')) !== ''
                    ? date('Y-m-d', strtotime((string) $soH['docdate']))
                    : date('Y-m-d'));

            $kdcustomer = strtoupper(trim((string) $this->request->getPost('kdcustomer')));
            if ($kdcustomer === '') {
                $kdcustomer = strtoupper(trim((string) ($soH['kdcustomer'] ?? '')));
            }

            $nmcustomer = trim((string) $this->request->getPost('nmcustomer'));
            if ($nmcustomer === '') {
                $nmcustomer = trim((string) ($soH['nmcustomer'] ?? ''));
            }

            $alamatcustomer = trim((string) $this->request->getPost('alamatcustomer'));
            if ($alamatcustomer === '') {
                $alamatcustomer = trim((string) ($soH['alamatcustomer'] ?? ''));
            }

            $kdcustomerdeliv = strtoupper(trim((string) $this->request->getPost('kdcustomerdeliv')));
            if ($kdcustomerdeliv === '') {
                $kdcustomerdeliv = $kdcustomer;
            }

            $nmcustomerdeliv = trim((string) $this->request->getPost('nmcustomerdeliv'));
            if ($nmcustomerdeliv === '') {
                $nmcustomerdeliv = $nmcustomer;
            }

            $alamatcustomerdeliv = trim((string) $this->request->getPost('alamatcustomerdeliv'));
            if ($alamatcustomerdeliv === '') {
                $alamatcustomerdeliv = $alamatcustomer;
            }

            /* Mata uang & pajak header Penjualan otomatis mengikuti header SO
               (fallback ke nilai form bila SO tidak memiliki nilainya). */
            $idtax = strtoupper(trim((string) ($soH['idtax'] ?? '')));
            if ($idtax === '') {
                $idtax = strtoupper(trim((string) $this->request->getPost('idtax')));
            }

            $currcode = strtoupper(trim((string) ($soH['currcode'] ?? '')));
            if ($currcode === '') {
                $currcode = strtoupper(trim((string) $this->request->getPost('currcode')));
            }

            $kurs = (float) ($soH['kurs'] ?? 0);
            if ($kurs <= 0) {
                $kurs = (float) $this->request->getPost('kurs');
            }
            if ($kurs <= 0) {
                $kurs = 1;
            }

            $pemohon = trim((string) $this->request->getPost('pemohon'));
            if ($pemohon === '') {
                $pemohon = trim((string) ($soH['pemohon'] ?? ''));
            }

            $jthtempo = trim((string) $this->request->getPost('jthtempo'));
            if ($jthtempo === '') {
                $jthtempo = trim((string) ($soH['jthtempo'] ?? ''));
            }

            $kdsalesman = strtoupper(trim((string) $this->request->getPost('kdsalesman')));
            if ($kdsalesman === '') {
                $kdsalesman = strtoupper(trim((string) ($soH['kdsalesman'] ?? '')));
            }

            $gradecustomer = strtoupper(trim((string) $this->request->getPost('gradecustomer')));
            if ($gradecustomer === '') {
                $gradecustomer = strtoupper(trim((string) ($soH['gradecustomer'] ?? '')));
            }

            /* sc_trx.salesorder tidak memiliki kolom carabayar. */
            $carabayar = strtoupper(trim((string) $this->request->getPost('carabayar')));

            $keterangan = strtoupper(trim((string) $this->request->getPost('keterangan')));
            if ($keterangan === '') {
                $keterangan = strtoupper(trim((string) ($soH['keterangan'] ?? '')));
            }

            $builderHeader->insert([
                'docno'               => $docno,
                'docnoso'             => $docnoso,
                'docnodo'             => null,
                'cabang'              => $this->request->getPost('cabang'),
                'docdate'             => $docdate,
                'pemohon'             => $pemohon,
                'jthtempo'            => ($jthtempo !== '') ? $jthtempo : null,
                'isinclusive'         => $isinclusive,
                'isopenprice'         => $isopenprice,
                'kdcustomer'          => $kdcustomer,
                'nmcustomer'          => $nmcustomer,
                'alamatcustomer'      => strtoupper($alamatcustomer),
                'kdcustomerdeliv'     => $kdcustomerdeliv,
                'nmcustomerdeliv'     => $nmcustomerdeliv,
                'alamatcustomerdeliv' => strtoupper($alamatcustomerdeliv),
                'idtax'               => $idtax,
                'kdsalesman'          => $kdsalesman,
                'gradecustomer'       => $gradecustomer,
                'carabayar'           => $carabayar,
                'currcode'            => $currcode,
                'kurs'                => $kurs,
                'keterangan'          => $keterangan,
                'status'              => 'E',
                'inputby'             => $nama,
                'inputdate'           => date('Y-m-d H:i:s'),
            ]);

            $reload = true;
        } else {
            /* Header sudah ada: lengkapi informasi yang masih kosong dari
               header SO. docnodo tidak diubah agar referensi DO tetap utuh. */
            $headNow = $builderHeader
                ->select('pemohon, nmcustomer, nmcustomerdeliv, keterangan, kdsalesman, gradecustomer, jthtempo, docnoso')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            if ($headNow) {
                $soInfo = [
                    'pemohon'         => (string) ($soH['pemohon'] ?? ''),
                    'nmcustomer'      => (string) ($soH['nmcustomer'] ?? ''),
                    'nmcustomerdeliv' => (string) ($soH['nmcustomer'] ?? ''),
                    'keterangan'      => (string) ($soH['keterangan'] ?? ''),
                    'kdsalesman'      => (string) ($soH['kdsalesman'] ?? ''),
                    'gradecustomer'   => (string) ($soH['gradecustomer'] ?? ''),
                    'jthtempo'        => (string) ($soH['jthtempo'] ?? ''),
                    'docnoso'         => $docnoso,
                ];

                $fill = [];
                foreach ($soInfo as $col => $val) {
                    if (trim((string) ($headNow[$col] ?? '')) === '' && trim($val) !== '') {
                        $fill[$col] = $val;
                    }
                }

                if (!empty($fill)) {
                    $fill['updateby']   = $nama;
                    $fill['updatedate'] = date('Y-m-d H:i:s');

                    $db->table('sc_tmp.penjualan')
                        ->where('docno', $docno)
                        ->where('inputby', $nama)
                        ->update($fill);
                }
            }

            /* Selaraskan mata uang, pajak, dan kurs dengan header SO agar
               draft langsung mengikuti SO. */
            $sync = [];

            $syncCurr = strtoupper(trim((string) ($soH['currcode'] ?? '')));
            if ($syncCurr !== '') {
                $sync['currcode'] = $syncCurr;
            }

            $syncTax = strtoupper(trim((string) ($soH['idtax'] ?? '')));
            if ($syncTax !== '') {
                $sync['idtax'] = $syncTax;
            }

            $syncKurs = (float) ($soH['kurs'] ?? 0);
            if ($syncKurs > 0) {
                $sync['kurs'] = $syncKurs;
            }

            if (!empty($sync)) {
                $sync['updateby']   = $nama;
                $sync['updatedate'] = date('Y-m-d H:i:s');

                $db->table('sc_tmp.penjualan')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($sync);
            }
        }

        // =====================================================
        // DETAIL SO -> sc_tmp.penjualan_dtl
        // =====================================================
        $builderDetail = $db->table('sc_tmp.penjualan_dtl');

        $ph      = implode(',', array_fill(0, count($picks), '?'));
        $pickIds = array_values($picks);

        $rows = $db->query("
            SELECT idurut,
                   TRIM(uniqueid) AS uniqueid,
                   idbarang,
                   nmbarang,
                   COALESCE(idspec, '') AS idspec,
                   COALESCE(unit, '') AS unit,
                   COALESCE(qty, 0) AS qty,
                   COALESCE(harga, 0) AS harga,
                   COALESCE(multidisc, 0) AS multidisc,
                   COALESCE(idprincipal, '') AS idprincipal,
                   COALESCE(idgudang, '') AS idgudang,
                   COALESCE(description, '') AS description,
                   etd,
                   eta
              FROM sc_trx.salesorder_dtl
             WHERE TRIM(docno) = ?
               AND TRIM(uniqueid) IN ({$ph})
             ORDER BY idurut ASC
        ", array_merge([$docnoso], $pickIds))->getResultArray();

        if (empty($rows)) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Detail SO yang dipilih tidak ditemukan',
            ]);
        }

        // Qty outstanding per baris SO (dokumen final: DO + penjualan langsung SO)
        $usedSql  = $this->pjSoUsedQtySql();
        $usedMap  = [];
        $usedRows = $db->query("
            SELECT u.uid, u.qty_used
              FROM {$usedSql} u
             WHERE u.uid IN ({$ph})
        ", $pickIds)->getResultArray();

        foreach ($usedRows as $used) {
            $uid = trim((string) ($used['uid'] ?? ''));
            if ($uid !== '') {
                $usedMap[$uid] = (float) ($used['qty_used'] ?? 0);
            }
        }

        // Qty yang sudah dipakai draft penjualan dokumen lain
        $draftMap  = [];
        $draftRows = $db->query("
            SELECT TRIM(COALESCE(uniqueid, '')) AS uid,
                   COALESCE(SUM(COALESCE(qty, 0)), 0) AS qty
              FROM sc_tmp.penjualan_dtl
             WHERE COALESCE(TRIM(uniqueid), '') <> ''
               AND COALESCE(TRIM(uniqueiddo), '') = ''
               AND COALESCE(TRIM(docnoso), '') <> ''
               AND TRIM(docno) <> ?
             GROUP BY 1
        ", [$docno])->getResultArray();

        foreach ($draftRows as $draft) {
            $uid = trim((string) ($draft['uid'] ?? ''));
            if ($uid !== '') {
                $draftMap[$uid] = (float) ($draft['qty'] ?? 0);
            }
        }

        $head = $db->table('sc_tmp.penjualan')
            ->select('kurs, idtax, currcode')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        $kursHeader = (float) ($head['kurs'] ?? 1);
        if ($kursHeader <= 0) {
            $kursHeader = 1;
        }

        $idtaxHeader = trim((string) ($head['idtax'] ?? 'NON'));
        $currHeader  = trim((string) ($head['currcode'] ?? ''));

        $taxPercent = 0;
        if ($idtaxHeader !== '' && strtoupper($idtaxHeader) !== 'NON') {
            $taxRows = $db->table('sc_mst.tax_dtl')
                ->select('percentation')
                ->where('idtax', $idtaxHeader)
                ->get()
                ->getResultArray();

            $taxPercent = array_sum(array_column($taxRows, 'percentation'));
        }

        $inserted = 0;

        foreach ($rows as $row) {
            $uid = trim((string) ($row['uniqueid'] ?? ''));
            if ($uid === '') {
                continue;
            }

            // Sudah ada di dokumen ini? (baris yang ditarik langsung dari SO)
            $dup = $db->query("
                SELECT COUNT(*) AS c
                  FROM sc_tmp.penjualan_dtl
                 WHERE docno = ?
                   AND inputby = ?
                   AND TRIM(COALESCE(uniqueid, '')) = ?
                   AND COALESCE(TRIM(uniqueiddo), '') = ''
            ", [$docno, $nama, $uid])->getRowArray();

            if ((int) ($dup['c'] ?? 0) > 0) {
                continue;
            }

            $sisa = (float) ($row['qty'] ?? 0)
                  - (float) ($usedMap[$uid] ?? 0)
                  - (float) ($draftMap[$uid] ?? 0);

            if ($sisa <= 0) {
                continue;
            }

            $harga = (float) ($row['harga'] ?? 0);
            $disc  = (float) ($row['multidisc'] ?? 0);

            $idspec = trim((string) ($row['idspec'] ?? ''));
            if (strtoupper($idspec) === 'NULL') {
                $idspec = '';
            }

            $etdRow = (trim((string) ($row['etd'] ?? '')) !== '') ? $row['etd'] : null;
            $etaRow = (trim((string) ($row['eta'] ?? '')) !== '') ? $row['eta'] : null;

            $nilai         = $sisa * $harga;
            $nilaikonversi = $nilai * $kursHeader;
            $nilaipajak    = ($taxPercent > 0) ? ($nilai * $taxPercent / 100) : 0;

            $builderDetail->insert([
                'docno'          => $docno,
                'docnoso'        => $docnoso,
                'docnodo'        => null,
                'idurutso'       => (int) ($row['idurut'] ?? 0),
                'uniqueidso'     => $uid,
                'uniqueid'       => $uid,
                'idbarang'       => strtoupper(trim((string) ($row['idbarang'] ?? ''))),
                'nmbarang'       => strtoupper(trim((string) ($row['nmbarang'] ?? ''))),
                /* Barang menurut dokumen sumber (SO) disimpan sebagai referensi
                   sehingga kolom "Item SJ / DO" pada grid terisi. */
                'idbarangref'    => strtoupper(trim((string) ($row['idbarang'] ?? ''))),
                'nmbarangref'    => strtoupper(trim((string) ($row['nmbarang'] ?? ''))),
                'idprincipal'    => strtoupper(trim((string) ($row['idprincipal'] ?? ''))),
                'idgudang'       => strtoupper(trim((string) ($row['idgudang'] ?? ''))),
                'idspec'         => $idspec,
                'unit'           => strtoupper(trim((string) ($row['unit'] ?? ''))),
                'qtyref'         => (float) ($row['qty'] ?? 0),
                'hargasatuanref' => $harga,
                'qty'            => $sisa,
                'harga'          => $harga,
                'hargasatuan'    => $harga,
                'multidisc'      => $disc,
                'nilai'          => $nilai,
                'idtax'          => $idtaxHeader,
                'currcode'       => $currHeader,
                'kurs'           => $kursHeader,
                'nilaikonversi'  => $nilaikonversi,
                'nilaipajak'     => $nilaipajak,
                'description'    => strtoupper(trim((string) ($row['description'] ?? ''))),
                'etd'            => $etdRow,
                'eta'            => $etaRow,
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s'),
            ]);

            $inserted++;
        }

        // =====================================================
        // HITUNG TOTAL HEADER
        // =====================================================
        $penjualanHeader = $builderHeader->select('idtax')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()->getRowArray();

        $idtaxHead = trim((string) ($penjualanHeader['idtax'] ?? ''));

        $totalDpp = $db->table('sc_tmp.penjualan_dtl')
            ->select('COALESCE(SUM(nilai), 0) AS total_dpp')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        $dpp         = (float) ($totalDpp['total_dpp'] ?? 0);
        $jumlahPajak = 0;

        if ($idtaxHead !== '' && strtoupper($idtaxHead) !== 'NON' && $dpp > 0) {
            $taxRows = $db->table('sc_mst.tax_dtl')
                ->select('percentation')
                ->where('idtax', $idtaxHead)
                ->get()
                ->getResultArray();

            foreach ($taxRows as $tax) {
                $jumlahPajak += $dpp * (((float) ($tax['percentation'] ?? 0)) / 100);
            }
        }

        $total = $dpp + $jumlahPajak;

        $builderHeader->where('inputby', $nama)
            ->where('docno', $docno)
            ->update([
                'dpp'         => number_format($dpp, 4, '.', ''),
                'jumlahpajak' => number_format($jumlahPajak, 4, '.', ''),
                'total'       => number_format($total, 4, '.', ''),
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s'),
            ]);

        $db->transComplete();

        if (!$db->transStatus()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menarik SO, transaksi dibatalkan',
            ]);
        }

        return $this->response->setJSON([
            'success'  => true,
            'reload'   => $reload,
            'inserted' => $inserted,
            'so_ref'   => $this->pjSoRefRows($docno, $nama),
            /* Header SO asal tarikan: mata uang & pajak header Penjualan
               otomatis mengikuti SO. */
            'so_head'  => [
                'docno'       => $docnoso,
                'currcode'    => strtoupper(trim((string) ($soH['currcode'] ?? ''))),
                'kurs'        => (float) ($soH['kurs'] ?? 0),
                'idtax'       => strtoupper(trim((string) ($soH['idtax'] ?? ''))),
                'isinclusive' => $this->pjYesNo($soH['isinclusive'] ?? null),
                'isopenprice' => $this->pjYesNo($soH['isopenprice'] ?? null),
            ],
            'message'  => $inserted > 0
                ? $inserted . ' detail SO berhasil ditarik'
                : 'Tidak ada detail baru (sisa SO sudah habis / sudah ada di dokumen ini)',
        ]);
    }

    public function savePenjualanDetail()
    {
        $nama    = trim($this->session->get('nama'));
        $docno   = strtoupper(trim($this->request->getPost('docno')));
        $docnoso = strtoupper(trim($this->request->getPost('docnoso')));
        $docnosj = strtoupper(trim($this->request->getPost('docnosj')));
        $idurut  = $this->request->getPost('idurut');

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No. Jurnal tidak boleh kosong'
            ]);
        }

        // >>> XOR SO / SJ
        if (($docnoso && $docnosj) || (!$docnoso && !$docnosj)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Pilih salah satu: No. SO atau No. SJ (tidak boleh keduanya / kosong keduanya)'
            ]);
        }

        $isFromSJ = !empty($docnosj);

        $db = $this->db;
        $db->transStart();

        // =====================================================
        // VALIDASI SUMBER (SO atau SJ)
        // =====================================================
        if ($isFromSJ) {
            $sjCek = $db->table('sc_trx.suratjalan')
                ->select('docno')
                ->where('docno', $docnosj)
                ->get()
                ->getRowArray();

            if (!$sjCek) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => "Data SJ dengan nomor {$docnosj} tidak ditemukan"
                ]);
            }

            // Ambil SO dari trace SJ -> DO -> SO
            $soDariSj = $db->query("
                SELECT DISTINCT d.docnoso
                FROM sc_trx.suratjalan_dtl sj
                JOIN sc_trx.deliveryorder_dtl d ON d.docno = sj.docnodo
                WHERE TRIM(sj.docno) = ?
                LIMIT 1
            ", [$docnosj])->getRowArray();

            $docnoso = $soDariSj['docnoso'] ?? '';
        }

        // Ambil header SO (untuk SO maupun SJ, ujungnya tetap SO)
        $soData = $db->table('sc_trx.salesorder')
            ->select('currcode, kurs, idtax, isinclusive')
            ->where('docno', $docnoso)
            ->get()
            ->getRowArray();

        if (!$soData) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => "Data SO dengan nomor {$docnoso} tidak ditemukan"
            ]);
        }

        // =====================================================
        // CEK / INSERT HEADER
        // =====================================================
        $builderHeader = $db->table('sc_tmp.penjualan');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        if ($exists == 0) {
            /* Mata uang & pajak header Penjualan otomatis mengikuti header SO
               (fallback ke nilai form bila SO tidak memiliki nilainya). */
            $soCurrcode = strtoupper(trim((string) ($soData['currcode'] ?? '')));
            if ($soCurrcode === '') {
                $soCurrcode = strtoupper(trim((string) $this->request->getPost('currcode')));
            }

            $soIdtax = strtoupper(trim((string) ($soData['idtax'] ?? '')));
            if ($soIdtax === '') {
                $soIdtax = strtoupper(trim((string) $this->request->getPost('idtax')));
            }

            $soKurs = (float) ($soData['kurs'] ?? 0);
            if ($soKurs <= 0) {
                $soKurs = (float) $this->request->getPost('kurs');
            }

            $isinclusive = strtoupper(trim($this->request->getPost('isinclusive') ?? 'NO'));
            $isinclusive = ($isinclusive === 'YES') ? 'YES' : 'NO';

            $isopenprice = strtoupper(trim($this->request->getPost('isopenprice') ?? 'NO'));
            $isopenprice = ($isopenprice === 'YES') ? 'YES' : 'NO';

            $builderHeader->insert([
                'docno'                 => $docno,
                'cabang'                => $this->request->getPost('cabang'),
                'docdate'               => date('Y-m-d', strtotime(trim($this->request->getPost('docdate')))),
                'jthtempo'              => $this->request->getPost('jthtempo'),
                'isinclusive'           => $isinclusive,
                'isopenprice'           => $isopenprice,
                'kdcustomer'            => strtoupper($this->request->getPost('kdcustomer')),
                'alamatcustomer'        => strtoupper($this->request->getPost('alamatcustomer')),
                'kdcustomerdeliv'       => strtoupper($this->request->getPost('kdcustomerdeliv')),
                'alamatcustomerdeliv'   => strtoupper($this->request->getPost('alamatcustomerdeliv')),
                'idtax'                 => $soIdtax,
                'kdsalesman'            => $this->request->getPost('kdsalesman'),
                'gradecustomer'         => $this->request->getPost('gradecustomer'),
                'carabayar'             => strtoupper($this->request->getPost('carabayar')),
                'currcode'              => $soCurrcode,
                'kurs'                  => $soKurs,
                'keterangan'            => strtoupper($this->request->getPost('keterangan')),
                'status'                => 'E',
                'inputby'               => $nama,
                'inputdate'             => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        } else {
            /* Header sudah ada (draft sebelumnya): selaraskan mata uang,
               pajak, dan kurs dengan header SO yang ditarik. */
            $sync = [];

            $syncCurr = strtoupper(trim((string) ($soData['currcode'] ?? '')));
            if ($syncCurr !== '') {
                $sync['currcode'] = $syncCurr;
            }

            $syncTax = strtoupper(trim((string) ($soData['idtax'] ?? '')));
            if ($syncTax !== '') {
                $sync['idtax'] = $syncTax;
            }

            $syncKurs = (float) ($soData['kurs'] ?? 0);
            if ($syncKurs > 0) {
                $sync['kurs'] = $syncKurs;
            }

            if (!empty($sync)) {
                $db->table('sc_tmp.penjualan')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($sync);
            }
        }

        $builderDetail = $db->table('sc_tmp.penjualan_dtl');
        $insertCount = 0;
        $message = '';

        // =====================================================
        // MODE EDIT
        // =====================================================
        if (!empty($idurut)) {

            $uniqueid = $this->request->getPost('uniqueid');

            $qty         = $this->request->getPost('qty');
            $harga       = $this->request->getPost('harga') ?: 0;
            $multidisc   = $this->request->getPost('multidisc') ?: 0;
            $nilai       = $this->request->getPost('nilai') ?: 0;
            $description = strtoupper($this->request->getPost('description'));
            $idprincipal = strtoupper($this->request->getPost('idprincipal'));
            $idgudang    = strtoupper($this->request->getPost('idgudang'));

            // >>> FIX: normalisasi idspec (inline, tanpa helper)
            $idspec = strtoupper(trim($this->request->getPost('idspec') ?? ''));
            if ($idspec === '' || $idspec === 'NULL') {
                $idspec = '';
            }

            /* "Item" (barang yang dijual) dapat diganti, mengikuti pola
               "Item DO" pada Delivery Order. Barang menurut dokumen sumber
               tetap disimpan pada idbarangref / nmbarangref. */
            $idbarangPost = strtoupper(trim((string) $this->request->getPost('idbarang')));
            $unitPost     = strtoupper(trim((string) $this->request->getPost('unit')));

            $nilai = $qty * $harga;

            $h = $db->table('sc_tmp.penjualan')
                ->select('kurs, idtax, currcode')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            $kurs     = $h['kurs'] ?? 1;
            $idtax    = $h['idtax'] ?? 'NON';
            $currcode = $h['currcode'] ?? '';

            $nilaikonversi = $nilai * $kurs;
            $nilaipajak = 0;

            if (!empty($idtax) && trim($idtax) !== 'NON' && $nilai > 0) {
                $taxDetails = $db->table('sc_mst.tax_dtl')
                    ->select('percentation')
                    ->where('idtax', $idtax)
                    ->get()
                    ->getResultArray();

                $totalPersen = array_sum(array_column($taxDetails, 'percentation'));
                $nilaipajak = $nilai * $totalPersen / 100;
            }

            // ===== VALIDASI STOK (mode edit) =====
            $rowCek = $db->table('sc_tmp.penjualan_dtl')
                ->select('idbarang, nmbarang, unit, idbarangref, nmbarangref')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('uniqueid', $uniqueid)
                ->get()
                ->getRowArray();

            $idbarangLama = trim((string) ($rowCek['idbarang'] ?? ''));
            $nmbarangLama = trim((string) ($rowCek['nmbarang'] ?? ''));
            $unitLama     = strtoupper(trim((string) ($rowCek['unit'] ?? '')));
            $refKodeLama  = trim((string) ($rowCek['idbarangref'] ?? ''));

            $idbarangCek = $idbarangLama;
            $nmbarangCek = $nmbarangLama;
            $updateItem  = array();

            /* Ganti barang yang dijual: barang baru wajib ada pada master
               barang; bila baris belum punya barang referensi maka barang
               dokumen sumber disimpan lebih dahulu. */
            if ($idbarangPost !== '' && strtoupper($idbarangLama) !== $idbarangPost) {
                $barangBaru = $db->table('sc_mst.mbarang')
                    ->select('idbarang, nmbarang, unit')
                    ->where('idbarang', $idbarangPost)
                    ->get()
                    ->getRowArray();

                if (!$barangBaru) {
                    $db->transRollback();
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Barang ' . $idbarangPost . ' tidak ditemukan pada master barang.'
                    ]);
                }

                $idbarangCek = strtoupper(trim((string) ($barangBaru['idbarang'] ?? $idbarangPost)));
                $nmbarangCek = strtoupper(trim((string) ($barangBaru['nmbarang'] ?? '')));

                $unitBaru = ($unitPost !== '')
                    ? $unitPost
                    : strtoupper(trim((string) ($barangBaru['unit'] ?? '')));

                if ($unitBaru === '') {
                    $unitBaru = $unitLama;
                }

                $updateItem = array(
                    'idbarang' => $idbarangCek,
                    'nmbarang' => $nmbarangCek,
                    'unit'     => $unitBaru
                );

                if ($refKodeLama === '' && $idbarangLama !== '') {
                    $updateItem['idbarangref'] = strtoupper($idbarangLama);
                    $updateItem['nmbarangref'] = strtoupper($nmbarangLama);
                }
            }

            if ($idbarangCek === '') {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Barang pada detail tidak ditemukan. Silakan muat ulang data.'
                ]);
            }

            $qtyOtherRow = $db->query("
                SELECT COALESCE(SUM(qty),0) AS qty
                FROM sc_tmp.penjualan_dtl
                WHERE docno = ?
                AND inputby = ?
                AND TRIM(idbarang) = ?
                AND TRIM(idgudang) = ?
                AND COALESCE(NULLIF(TRIM(idspec), ''), '') = ?
                AND TRIM(uniqueid) <> ?
            ", [$docno, $nama, $idbarangCek, $idgudang, $idspec, (string) $uniqueid])->getRowArray();

            $stokSaldo = $this->sales_stock_saldo($idbarangCek, $idgudang, $idspec);
            $qtyTotal  = (float) ($qtyOtherRow['qty'] ?? 0) + (float) $qty;

            if ($idgudang === '') {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gudang untuk barang ' . $idbarangCek . ' belum dipilih.'
                ]);
            }

            if ($qtyTotal > $stokSaldo) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Stok tidak mencukupi untuk ' . $idbarangCek
                        . ($nmbarangCek !== '' ? ' (' . $nmbarangCek . ')' : '')
                        . ' di gudang ' . $idgudang
                        . ($idspec !== '' ? ', batch ' . $idspec : '')
                        . '. Tersedia: ' . $this->soFormatGridNumber($stokSaldo)
                        . ', dibutuhkan: ' . $this->soFormatGridNumber($qtyTotal) . '.'
                ]);
            }
            // ===== END VALIDASI STOK =====
            $updateData = array(
                'qty'           => $qty,
                'harga'         => $harga,
                'multidisc'     => $multidisc,
                'nilai'         => $nilai,
                'nilaikonversi' => $nilaikonversi,
                'nilaipajak'    => $nilaipajak,
                'idtax'         => $idtax,
                'kurs'          => $kurs,
                'currcode'      => $currcode,
                'idprincipal'   => $idprincipal,
                'idgudang'      => $idgudang,
                'idspec'        => $idspec,
                'description'   => $description
            );

            /* Barang yang dijual ikut diperbarui bila diganti */
            if (!empty($updateItem)) {
                $updateData = array_merge($updateData, $updateItem);
            }

            $updateData['updateby']   = $nama;
            $updateData['updatedate'] = date('Y-m-d H:i:s');

            $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('uniqueid', $uniqueid)->update($updateData);

            $message = 'Data berhasil diupdate';

        } else {
            // =====================================================
            // MODE ADD
            // =====================================================

            if ($isFromSJ) {
                // >>> FIX: idspec dinormalisasi di SQL
                $soDetails = $db->query("
                    SELECT
                        sj.docno,
                        sj.idbarang,
                        sj.uniqueid,
                        sj.nmbarang,
                        sj.unit,
                        sj.qty,
                        sj.idgudang,
                        COALESCE(so.idprincipal, '')   AS idprincipal,
                        CASE
                            WHEN so.idspec IS NULL OR UPPER(TRIM(so.idspec)) = 'NULL' THEN ''
                            ELSE TRIM(so.idspec)
                        END                            AS idspec,
                        COALESCE(so.harga, 0)          AS harga,
                        COALESCE(so.multidisc, 0)      AS multidisc,
                        COALESCE(so.currcode, 'IDR')   AS currcode,
                        COALESCE(so.idtax, 'NON')      AS idtax,
                        COALESCE(so.kurs, 1)           AS kurs,
                        COALESCE(so.nilaipajak, 0)     AS nilaipajak,
                        COALESCE(so.nilaikonversi, 0)  AS nilaikonversi,
                        sj.qtypenjualan,
                        COALESCE(so.nilai, 0)          AS nilai
                    FROM sc_trx.suratjalan_dtl sj
                    LEFT JOIN sc_trx.salesorder_dtl so
                        ON so.uniqueid = sj.uniqueid
                    WHERE TRIM(sj.docno) = ?
                ", [$docnosj])->getResult();
            } else {
                // >>> FIX: idspec dinormalisasi di SQL
                $soDetails = $db->query("
                    SELECT
                        docno,
                        idbarang,
                        uniqueid,
                        nmbarang,
                        unit,
                        qty,
                        idprincipal,
                        idgudang,
                        CASE
                            WHEN idspec IS NULL OR UPPER(TRIM(idspec)) = 'NULL' THEN ''
                            ELSE TRIM(idspec)
                        END             AS idspec,
                        nilaipajak,
                        nilaikonversi,
                        multidisc,
                        qtypenjualan,
                        qtydo,
                        harga,
                        currcode,
                        idtax,
                        kurs,
                        nilai
                    FROM sc_trx.salesorder_dtl
                    WHERE TRIM(docno) = ?
                ", [$docnoso])->getResult();
            }

            if (empty($soDetails)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $isFromSJ ? 'Data SJ tidak ditemukan' : 'Data SO tidak ditemukan'
                ]);
            }

            /* =====================================================
               OUTSTANDING SO (untuk penarikan langsung dari SO)
               sc_trx.salesorder_dtl.qtydo & qtypenjualan TIDAK dipelihara
               (selalu 0), jadi sisa dihitung dari dokumen nyata:
               DO final + penjualan final (tarik langsung SO) + draft
               penjualan pada dokumen lain.
               ===================================================== */
            $soUsedTrx   = [];
            $soDraftLain = [];

            if (!$isFromSJ) {
                $usedSql  = $this->pjSoUsedQtySql();
                $usedRows = $db->query("
                    SELECT u.uid, u.qty_used
                      FROM {$usedSql} u
                     WHERE u.uid IN (
                           SELECT TRIM(uniqueid)
                             FROM sc_trx.salesorder_dtl
                            WHERE TRIM(docno) = ?
                     )
                ", [$docnoso])->getResultArray();

                foreach ($usedRows as $used) {
                    $uid = trim((string) ($used['uid'] ?? ''));
                    if ($uid !== '') {
                        $soUsedTrx[$uid] = (float) ($used['qty_used'] ?? 0);
                    }
                }

                $draftRows = $db->query("
                    SELECT TRIM(COALESCE(uniqueid, '')) AS uid,
                           COALESCE(SUM(COALESCE(qty, 0)), 0) AS qty
                      FROM sc_tmp.penjualan_dtl
                     WHERE COALESCE(TRIM(uniqueid), '') <> ''
                       AND COALESCE(TRIM(uniqueiddo), '') = ''
                       AND COALESCE(TRIM(docnoso), '') <> ''
                       AND TRIM(docno) <> ?
                     GROUP BY 1
                ", [$docno])->getResultArray();

                foreach ($draftRows as $draft) {
                    $uid = trim((string) ($draft['uid'] ?? ''));
                    if ($uid !== '') {
                        $soDraftLain[$uid] = (float) ($draft['qty'] ?? 0);
                    }
                }
            }

            foreach ($soDetails as $row) {

                if ($isFromSJ) {
                    $qtyPenjualanSaatIni = 0;

                    $existingPenjualan = $db->query("
                        SELECT COALESCE(SUM(qty), 0) AS qty
                        FROM sc_tmp.penjualan_dtl
                        WHERE uniqueid = ?
                        AND docno <> ?
                    ", [$row->uniqueid, $docno])->getRow();

                    if ($existingPenjualan) {
                        $qtyPenjualanSaatIni = $existingPenjualan->qty;
                    }

                    $sisaQty = $row->qty - ($row->qtypenjualan - $qtyPenjualanSaatIni);

                } else {
                    /* Sisa SO = qty SO - (DO + penjualan final + draft lain).
                       Kolom qtydo / qtypenjualan pada salesorder_dtl tidak
                       dipakai karena tidak pernah dipelihara. */
                    $uidRow  = trim((string) $row->uniqueid);
                    $sisaQty = (float) $row->qty
                             - (float) ($soUsedTrx[$uidRow] ?? 0)
                             - (float) ($soDraftLain[$uidRow] ?? 0);
                }

                if ($sisaQty <= 0) continue;

                $dupBuilder = $builderDetail
                    ->where('docno', $docno)
                    ->where('uniqueid', $row->uniqueid)
                    ->where('inputby', $nama);

                /* sc_tmp.penjualan_dtl tidak memiliki kolom docnosj. Baris yang
                   berasal dari SJ disimpan dengan docnoso NULL, baris dari SO
                   memakai nomor SO. */
                if ($isFromSJ) {
                    $dupBuilder->where('docnoso', null);
                } else {
                    $dupBuilder->where('docnoso', $docnoso);
                }

                $duplicate = $dupBuilder->countAllResults();

                $nilaiRow = $sisaQty * $row->harga;

                $h = $db->table('sc_tmp.penjualan')
                    ->select('kurs, idtax')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->get()
                    ->getRowArray();

                $kurs = $h['kurs'] ?? 1;
                $idtaxRow = $h['idtax'] ?? 'NON';

                $nilaikonversiRow = $nilaiRow * $kurs;
                $nilaipajakRow = 0;

                if (!empty($idtaxRow) && trim($idtaxRow) !== 'NON' && $nilaiRow > 0) {
                    $taxDetails = $db->table('sc_mst.tax_dtl')
                        ->select('percentation')
                        ->where('idtax', $idtaxRow)
                        ->get()
                        ->getResultArray();

                    $totalPersen = array_sum(array_column($taxDetails, 'percentation'));
                    $nilaipajakRow = $nilaiRow * $totalPersen / 100;
                }

                if ($duplicate == 0) {
                    $builderDetail->insert([
                        'docno'         => $docno,
                        'docnoso'       => $isFromSJ ? null : $docnoso,
                        // kolom docnosj tidak ada pada sc_tmp.penjualan_dtl
                        'idbarang'      => $row->idbarang,
                        /* Barang menurut dokumen sumber (SO / SJ) disimpan
                           sebagai referensi kolom "Item SJ / DO". */
                        'idbarangref'   => strtoupper(trim((string) $row->idbarang)),
                        'nmbarangref'   => strtoupper(trim((string) $row->nmbarang)),
                        'uniqueid'      => $row->uniqueid,
                        'nmbarang'      => $row->nmbarang,
                        'unit'          => $row->unit,
                        'qty'           => $sisaQty,
                        'idprincipal'   => $row->idprincipal,
                        'idgudang'      => $row->idgudang,
                        'idspec'        => $row->idspec,   // sudah bersih dari query
                        'harga'         => $row->harga,
                        'multidisc'     => $row->multidisc,
                        'nilaipajak'    => $nilaipajakRow,
                        'nilaikonversi' => $nilaikonversiRow,
                        'currcode'      => $row->currcode,
                        'kurs'          => $row->kurs,
                        'idtax'         => $row->idtax,
                        'nilai'         => $sisaQty * $row->harga,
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

        // =====================================================
        // HITUNG TOTAL
        // =====================================================
        $penjualanHeader = $builderHeader->select('idtax')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()->getRowArray();
        $idtax = $penjualanHeader['idtax'] ?? '';

        $builderTotalDpp = $db->table('sc_tmp.penjualan_dtl');
        $totalDpp = $builderTotalDpp->select('COALESCE(SUM(nilai), 0) as total_dpp')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        $dpp = $totalDpp['total_dpp'] ?? 0;
        $jumlahPajak = 0;

        if (!empty($idtax) && trim($idtax) !== 'NON' && $dpp > 0) {
            $taxDetails = $db->table('sc_mst.tax_dtl')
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

        $builderHeader->where('inputby', $nama)
            ->where('docno', $docno)->update([
                'dpp'         => number_format($dpp, 4, '.', ''),
                'jumlahpajak' => number_format($jumlahPajak, 4, '.', ''),
                'total'       => number_format($total, 4, '.', ''),
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s')
            ]);

        $db->transComplete();

        return $this->response->setJSON([
            'success' => true,
            'reload'  => $reload,
            'message' => $message,
            /* Header SO asal detail: dipakai JS untuk menyetel Mata Uang &
               Pajak pada form header Penjualan. */
            'so_head' => [
                'docno'       => $docnoso,
                'currcode'    => strtoupper(trim((string) ($soData['currcode'] ?? ''))),
                'kurs'        => (float) ($soData['kurs'] ?? 0),
                'idtax'       => strtoupper(trim((string) ($soData['idtax'] ?? ''))),
                'isinclusive' => $this->pjYesNo($soData['isinclusive'] ?? null),
            ],
        ]);
    }


    public function updateStatusPenjualan()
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

        $action = '';
        switch ($status) {
            case 'A': $action = 'A'; break;  // APPROVED → 1 huruf
            case 'F': $action = 'R'; break;  // DISAPPROVE / REJECT → 1 huruf (R)
            case 'C': $action = 'C'; break;  // CANCEL → 1 huruf
            default:
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Status tidak valid'
                ]);
        }

        /* =====================================================================
         * OTORITAS APPROVAL
         * Approve (A) & Disapprove/Reject (F) hanya untuk user yang memiliki
         * hak a_approve1 = 't' pada sc_mst.role_permissions kodemenu I.S.B.4
         * ===================================================================== */
        $roleApv    = trim((string) $this->session->get('roleid'));
        $aksesApv   = $this->m_role->detail_user_akses($roleApv, 'I.S.B.4')->getRowArray();
        $canApprove = isset($aksesApv['a_approve1']) && trim($aksesApv['a_approve1']) === 't';

        if (($status === 'A' || $status === 'F') && !$canApprove) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Anda tidak berhak melakukan approval Penjualan (a_approve1 tidak aktif untuk role ' . $roleApv . ').'
            ]);
        }

        $db  = \Config\Database::connect();
        $row = $db->table('sc_trx.penjualan')
            ->select('docno, status, inputby')
            ->where('docno', $docno)
            ->get()->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Penjualan ' . $docno . ' tidak ditemukan'
            ]);
        }

        $current = strtoupper(trim((string) ($row['status'] ?? '')));
        $owner   = trim((string) ($row['inputby'] ?? ''));

        if ($current === 'C') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Penjualan sudah berstatus CANCEL'
            ]);
        }

        /* ===== VALIDASI TRANSISI STATUS ===== */
        if ($status === 'A' && !in_array($current, array('F', 'D'), true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Penjualan berstatus ' . ($current === '' ? '-' : $current) . ' tidak dapat di-approve (harus FINAL USER).'
            ]);
        }

        if ($status === 'F' && !in_array($current, array('A', 'P'), true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Penjualan berstatus ' . ($current === '' ? '-' : $current) . ' tidak dapat di-disapprove.'
            ]);
        }

        if ($status === 'C' && $owner !== '' && $nama !== '' && strcasecmp($owner, $nama) !== 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Hanya user yang menginput Penjualan ini yang dapat membatalkan'
            ]);
        }

        $info = array(
            'status'     => $status,
            'updateby'   => $nama,
            'updatedate' => date('Y-m-d H:i:s'),
        );

        $builder = $db->table('sc_trx.penjualan');
        $builder->where('docno', $docno);
        $update = $builder->update($info);

        if ($update) {
            // LOG MENGGUNAKAN FUNGSI HELPER (A / R / C)
            $this->m_global->insertlogtrans($docno, $action, 'I.S', 'I.S.B.4');

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }



    /**
     * Approve beberapa Penjualan sekaligus (checkbox pada tab
     * "Daftar Penjualan Belum Approve" halaman /sales/postsales/penjualan).
     *
     * Otoritas mengikuti pola Sales Order / PP:
     * sc_mst.role_permissions -> kodemenu = 'I.S.B.4' dan a_approve1 = 't'.
     */
    public function approveMultiPenjualan()
    {
        $docnos   = $this->request->getPost('docnos');
        $statuses = $this->request->getPost('statuses');

        if (!is_array($docnos) || empty($docnos)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ada dokumen yang dipilih'
            ]);
        }

        $role = trim((string) $this->session->get('roleid'));
        $nama = trim((string) $this->session->get('nama'));

        /* ===== Otoritas approval (a_approve1 pada kodemenu I.S.B.4) ===== */
        $akses = $this->m_role->detail_user_akses($role, 'I.S.B.4')->getRowArray();
        if (!isset($akses['a_approve1']) || trim($akses['a_approve1']) !== 't') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Anda tidak berhak melakukan approval Penjualan (a_approve1 tidak aktif untuk role ' . $role . ').'
            ]);
        }

        $db       = \Config\Database::connect();
        $approved = array();
        $failed   = array();

        foreach ($docnos as $i => $docnoRaw) {
            $docno = trim((string) $docnoRaw);
            if ($docno === '') {
                continue;
            }

            $expect = isset($statuses[$i]) ? strtoupper(trim((string) $statuses[$i])) : 'F';
            if ($expect === '') {
                $expect = 'F';
            }

            $row = $db->table('sc_trx.penjualan')
                ->select('docno, status, inputby')
                ->where('docno', $docno)
                ->get()->getRowArray();

            if (!$row) {
                $failed[] = array('docno' => $docno, 'message' => 'Penjualan ' . $docno . ' tidak ditemukan.');
                continue;
            }

            $current = strtoupper(trim((string) ($row['status'] ?? '')));

            /* Dokumen yang statusnya sudah berubah (diproses user lain) dilewati */
            if ($current !== $expect) {
                $failed[] = array(
                    'docno'   => $docno,
                    'message' => 'Penjualan ' . $docno . ' sudah berubah status menjadi ' . ($current === '' ? '-' : $current) . '.'
                );
                continue;
            }

            /* Hanya dokumen FINAL USER / DISAPPROVED yang boleh di-approve */
            if (!in_array($current, array('F', 'D'), true)) {
                $failed[] = array(
                    'docno'   => $docno,
                    'message' => 'Penjualan ' . $docno . ' berstatus ' . ($current === '' ? '-' : $current) . ', tidak dapat di-approve.'
                );
                continue;
            }

            $db->transBegin();

            $db->table('sc_trx.penjualan')
                ->where('docno', $docno)
                ->where('status', $expect)
                ->update(array(
                    'status'     => 'A',
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s'),
                ));

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                $failed[] = array(
                    'docno'   => $docno,
                    'message' => 'Penjualan ' . $docno . ' gagal di-approve (sudah diproses user lain).'
                );
                continue;
            }

            /* Log transaksi (action A = APPROVE, modul I.S, menu I.S.B.4) */
            $this->m_global->insertlogtrans($docno, 'A', 'I.S', 'I.S.B.4');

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


    function updatePenjualan()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_postsales->q_penjualan_master($param)->getRowArray();
        $status = trim($dtl['status']);

        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_postsales->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('sales/postsales/penjualan'));
        }
        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $builder = $this->db->table('sc_trx.penjualan');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('sales/postsales/addPenjualan'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('sales/postsales/penjualan'));
        }
    }

    function showing_penjualantrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_penjualan_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_penjualantemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno' and inputby='$nama'";
        $data = $this->m_postsales->q_penjualan_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_penjualan_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_postsales->q_penjualan_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }



    public function get_penjualan_detail()
    {
        $id = $this->request->getGet('id');

        $row = $this->db->table('sc_tmp.penjualan_dtl')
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

    public function delete_penjualan_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.penjualan_dtl');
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
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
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

            // ======================================
            // CEK HEADER MASIH DRAFT (belum final)
            // ======================================
            $headerRow = $db->table('sc_tmp.penjualan')
                ->select('status')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();

            if (!$headerRow || strtoupper(trim($headerRow['status'])) === 'F') {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen sudah final, tidak dapat diubah'
                ]);
            }

            // ======================================
            // DELETE DETAIL
            // ======================================
            $builder
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->delete();

            $sisa = $db->table('sc_tmp.penjualan_dtl')
                ->where('inputby', $nama)
                ->whereIn('uniqueid', $ids)
                ->countAllResults();

            if ($sisa > 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }

            // ======================================
            // RECALCULATE HEADER
            // ======================================
            $builderHeader = $db->table('sc_tmp.penjualan');

            $penjualanHeader = $builderHeader
                ->select('idtax')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            $idtax = $penjualanHeader['idtax'] ?? '';

            $builderTotalDpp = $db->table('sc_tmp.penjualan_dtl');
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
                    'dpp'         => number_format($dpp, 4, '.', ''),
                    'jumlahpajak' => number_format($jumlahPajak, 4, '.', ''),
                    'total'       => number_format($total, 4, '.', ''),
                    'updateby'    => $nama,
                    'updatedate'  => date('Y-m-d H:i:s')
                ]);

            $db->transCommit();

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

    /* Nomor referensi baris detail Penjualan (kolom "No. SJ / DO").
       sc_tmp.penjualan_dtl / sc_trx.penjualan_dtl pada DB yang dipakai aplikasi
       tidak memiliki kolom docnosj; baris hasil "Tarik DO" menyimpan nomor DO
       pada docnodo. Karena itu pembacaan harus aman terhadap property yang
       tidak ada supaya server-side DataTables tidak error (Ajax error). */
    private function penjualan_dtl_ref_doc($row)
    {
        foreach (array('docnosj', 'docnodo') as $col) {
            if (property_exists($row, $col)) {
                $val = trim((string) $row->$col);
                if ($val !== '') {
                    return $val;
                }
            }
        }

        return '';
    }

    /* Baca satu kolom baris detail Penjualan dengan aman (kolom bisa tidak
       tersedia pada view / skema lama). */
    private function penjualan_dtl_attr($row, $col)
    {
        if (!is_object($row) || !property_exists($row, $col)) {
            return '';
        }

        $val = trim((string) $row->$col);

        return (strtoupper($val) === 'NULL') ? '' : $val;
    }

    /* Sel barang pada grid detail Penjualan: kode barang (tebal) + nama
       barang (kecil) supaya kode dan nama barang sama-sama terlihat.
       mode 'ref'  => "Item SJ / DO" : barang menurut dokumen sumber
                      (idbarangref / nmbarangref)
       mode 'item' => "Item"         : barang yang dijual
                      (idbarang / nmbarang) + penanda bila berbeda */
    private function penjualan_item_cell($row, $mode = 'item')
    {
        $refKode = $this->penjualan_dtl_attr($row, 'idbarangref');
        $refNama = $this->penjualan_dtl_attr($row, 'nmbarangref');
        $kode    = $this->penjualan_dtl_attr($row, 'idbarang');
        $nama    = $this->penjualan_dtl_attr($row, 'nmbarang');

        if ($mode === 'ref') {
            /* Baris lama (draft sebelum kolom referensi terisi) memakai
               barang yang dijual sebagai acuan dokumen sumber. */
            if ($refKode === '') {
                $refKode = $kode;
                $refNama = $nama;
            }

            if ($refKode === '') {
                return '<span class="text-muted">-</span>';
            }

            return $this->penjualan_item_label($refKode, $refNama);
        }

        if ($kode === '') {
            return '<span class="text-muted">-</span>';
        }

        $html = $this->penjualan_item_label($kode, $nama);

        if ($refKode !== '' && strtoupper($refKode) !== strtoupper($kode)) {
            $html .= ' <span class="badge bg-warning text-dark" '
                   . 'title="Barang yang dijual berbeda dari barang pada dokumen sumber">SUBST</span>';
        }

        return $html;
    }

    /* Markup kode barang + nama barang dalam satu sel. */
    private function penjualan_item_label($kode, $nama)
    {
        $kode = esc(trim((string) $kode), 'html');
        $nama = esc(trim((string) $nama), 'html');

        if ($nama === '' || $nama === $kode) {
            return '<div><strong>' . $kode . '</strong></div>';
        }

        return '<div><strong>' . $kode . '</strong></div>'
             . '<small class="text-muted">' . $nama . '</small>';
    }

    function list_tmp_penjualan_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_penjualan_dtl_temp_view($docno);
        $data = array();
        $stockCache = [];
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueid;
            //item
            $row[] = $this->penjualan_dtl_ref_doc($lm);
            $row[] = $lm->docnoso;
            // Kolom "Item SJ / DO" (barang menurut dokumen sumber) dan
            // "Item" (barang yang dijual): kode tebal + nama barang,
            // mengikuti tampilan Item SO / Item DO pada grid Delivery Order.
            $row[] = $this->penjualan_item_cell($lm, 'ref');
            $row[] = $this->penjualan_item_cell($lm, 'item');
            $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;
            $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->qty) . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->qtybonus, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->harga) . '</div>';
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->multidisc) . '% </div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->volitem, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya, 0, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->biaya2, 0, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan text-bold">'. $this->soFormatGridNumber($lm->nilai) . '</div>';
            $row[] = $lm->description;
            $idbarangRow = trim((string) $lm->idbarang);
            $idgudangRow = trim((string) $lm->idgudang);
            $idspecRow   = trim((string) ($lm->idspec ?? ''));
            if ($idspecRow === '' || strtoupper($idspecRow) === 'NULL') {
                $idspecRow = '';
            }

            $stockKey = $idbarangRow . '|' . $idgudangRow . '|' . $idspecRow;
            if (!isset($stockCache[$stockKey])) {
                $stockCache[$stockKey] = $this->sales_stock_saldo($idbarangRow, $idgudangRow, $idspecRow);
            }

            $stokRow     = (float) $stockCache[$stockKey];
            $qtyRow      = (float) $lm->qty;
            $stokRowText = $this->soFormatGridNumber($stokRow);

            if ($idgudangRow === '') {
                $row[] = '<div class="ratakanan text-danger" title="Gudang belum dipilih">- <i class="fa fa-exclamation-triangle"></i></div>';
            } elseif ($qtyRow > $stokRow) {
                $row[] = '<div class="ratakanan text-danger" title="Qty melebihi stok gudang (tersedia ' . $stokRowText . ')">'
                       . $stokRowText . ' <i class="fa fa-exclamation-triangle"></i></div>';
            } else {
                $row[] = '<div class="ratakanan">' . $stokRowText . '</div>';
            }
            // $row[] = $lm->descriptionpp;
            /* Kolom Aksi (index 15) dirender di sisi client oleh penjualan_inline.js
               (tombol update / hapus baris). Server tetap wajib mengirim satu nilai
               placeholder agar jumlah kolom data sama dengan jumlah <th> pada
               v_add_penjualan.php (16 kolom); jika tidak, DataTables memunculkan
               "Requested unknown parameter '15' for row 0, column 15". */
            $row[] = '';
            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_penjualan_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_penjualan_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_penjualan_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_penjualan_dtl_view($docno);
        $data = array();
        $stockCache = [];
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;

        foreach ($list as $lm) {
            $no++;
            $row = array();
            /* Urutan kolom disamakan dengan grid input Penjualan
               (v_add_penjualan / penjualan_inline):
               0 idurut, 1 No. SJ/DO, 2 SO, 3 Item SJ/DO, 4 Item,
               5 Principal, 6 Gudang, 7 Spec, 8 Satuan, 9 Qty,
               10 Harga, 11 Multi Disc, 12 Nilai, 13 Keterangan, 14 Stok */
            $row[] = $lm->idurut;
            $row[] = $this->penjualan_dtl_ref_doc($lm);
            $row[] = $lm->docnoso;
            // Kolom "Item SJ / DO" (barang menurut dokumen sumber) dan
            // "Item" (barang yang dijual): kode tebal + nama barang.
            $row[] = $this->penjualan_item_cell($lm, 'ref');
            $row[] = $this->penjualan_item_cell($lm, 'item');
            $row[] = $lm->idprincipal;
            $row[] = $lm->idgudang;
            $row[] = $lm->idspec;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->qty) . '</div>';
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->harga) . '</div>';
            $row[] = '<div class="ratakanan">'. $this->soFormatGridNumber($lm->multidisc) . '% </div>';
            $row[] = '<div class="ratakanan text-bold">'. $this->soFormatGridNumber($lm->nilai) . '</div>';
            $row[] = $lm->description;

            /* Kolom Stok gudang (menyesuaikan kolom "Stok" pada grid input) */
            $idbarangRow = trim((string) $lm->idbarang);
            $idgudangRow = trim((string) $lm->idgudang);
            $idspecRow   = trim((string) ($lm->idspec ?? ''));

            if ($idspecRow === '' || strtoupper($idspecRow) === 'NULL') {
                $idspecRow = '';
            }

            $stockKey = $idbarangRow . '|' . $idgudangRow . '|' . $idspecRow;
            if (!isset($stockCache[$stockKey])) {
                $stockCache[$stockKey] = $this->sales_stock_saldo($idbarangRow, $idgudangRow, $idspecRow);
            }

            $stokRow     = (float) $stockCache[$stockKey];
            $qtyRow      = (float) $lm->qty;
            $stokRowText = $this->soFormatGridNumber($stokRow);

            if ($idgudangRow === '') {
                $row[] = '<div class="ratakanan text-danger" title="Gudang belum dipilih">- <i class="fa fa-exclamation-triangle"></i></div>';
            } elseif ($qtyRow > $stokRow) {
                $row[] = '<div class="ratakanan text-danger" title="Qty melebihi stok gudang (tersedia ' . $stokRowText . ')">'
                       . $stokRowText . ' <i class="fa fa-exclamation-triangle"></i></div>';
            } else {
                $row[] = '<div class="ratakanan">' . $stokRowText . '</div>';
            }

            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_penjualan_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_penjualan_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Hapus dokumen Penjualan final (sc_trx.penjualan).
     *
     * Detail yang dihapus otomatis mengembalikan (membebaskan) outstanding SO
     * karena sisa SO dihitung dari dokumen nyata. Referensi jurnal transaksi
     * (sc_trx.transaction_dt: DELIVR & SALESX) ikut dihapus; trigger yang sudah
     * ada pada transaction_dt akan membalik stok (stkblc), jurnal akuntansi,
     * dan transaction_hd.
     */
    public function deletePenjualanFinal()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));

        if ($nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sesi login tidak valid, silakan login ulang.',
            ]);
        }

        if ($docno === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor Penjualan tidak valid.',
            ]);
        }

        $db = $this->db;

        $head = $db->query(
            "SELECT BTRIM(docno) AS docno, docdate, BTRIM(COALESCE(status, '')) AS status
               FROM sc_trx.penjualan
              WHERE BTRIM(docno) = ?
              LIMIT 1",
            [$docno]
        )->getRowArray();

        if (!$head) {
            return $this->response->setJSON([
                'success' => false,
                'message' => "Dokumen Penjualan {$docno} tidak ditemukan.",
            ]);
        }

        $status = strtoupper(trim((string) ($head['status'] ?? '')));

        if ($status === 'E') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Dokumen sedang dalam proses revisi (status E). Selesaikan / batalkan revisi terlebih dahulu.',
            ]);
        }

        /* Guard periode tutup: dokumen pada periode TUTUP tidak boleh dihapus. */
        $docdate = trim((string) ($head['docdate'] ?? ''));

        if ($docdate !== '') {
            $periode    = date('ym', strtotime($docdate));
            $dtlPeriode = $this->m_postsales->q_cek_periode($periode)->getRowArray();

            if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Periode ' . $periode . ' sudah TUTUP. Dokumen tidak dapat dihapus.',
                ]);
            }
        }

        $db->transBegin();

        try {
            /* 1) Referensi jurnal & stok. Trigger DELETE pada transaction_dt
                  otomatis membalik stkblc, menandai CANCELLED jurnal yang
                  terkait, dan menghitung ulang transaction_hd. */
            $db->query(
                "DELETE FROM sc_trx.transaction_dt
                  WHERE BTRIM(docno) = ?
                    AND journal_type IN ('DELIVR', 'SALESX')",
                [$docno]
            );

            /* 2) Izinkan sistem menghapus detail jurnal (guard
                  fn_validate_jurnal_detail_status hanya mengizinkan status
                  DRAFT). Flag resmi sistem: sc_trx.journal_status_sync.
                  Dipasang setelah delete transaction_dt karena trigger cancel
                  jurnal mereset flag ini ke '0'. */
            $db->query("SELECT set_config('sc_trx.journal_status_sync', '1', true)");

            /* 3) Hapus referensi jurnal akuntansi dokumen (jurnal_hd +
                  jurnal_dt), termasuk baris CANCELLED hasil reversal, agar
                  tidak tersisa di laporan jurnal. Pola sama dengan modul
                  Pengeluaran Kas/Bank (Finance). */
            $db->query(
                "DELETE FROM sc_trx.jurnal_dt
                  WHERE jurnal_id IN (
                        SELECT id
                          FROM sc_trx.jurnal_hd
                         WHERE BTRIM(docno) = BTRIM(?)
                           AND UPPER(BTRIM(doctype)) = ?
                  )",
                [$docno, 'SALES']
            );
            $db->query(
                "DELETE FROM sc_trx.jurnal_hd
                  WHERE BTRIM(docno) = BTRIM(?)
                    AND UPPER(BTRIM(doctype)) = ?",
                [$docno, 'SALES']
            );

            /* 4) Detail & header dokumen final */
            $db->query("DELETE FROM sc_trx.penjualan_dtl WHERE BTRIM(docno) = ?", [$docno]);
            $db->query("DELETE FROM sc_trx.penjualan      WHERE BTRIM(docno) = ?", [$docno]);

            /* 5) Bersihkan sisa draft (bila ada) dengan nomor yang sama */
            $db->query("DELETE FROM sc_tmp.penjualan_dtl WHERE BTRIM(docno) = ?", [$docno]);
            $db->query("DELETE FROM sc_tmp.penjualan      WHERE BTRIM(docno) = ?", [$docno]);

            if ($db->transStatus() === false) {
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menghapus dokumen, transaksi dibatalkan.',
                ]);
            }

            $db->transCommit();

            $this->salesLog('I.S.B.4', $docno, 'D', [
                'docno'  => $docno,
                'status' => $status,
                'action' => 'DELETE FINAL',
            ]);

            return $this->response->setJSON([
                'success'  => true,
                'docno'    => $docno,
                'redirect' => base_url('sales/postsales/penjualan'),
                'message'  => 'Dokumen Penjualan ' . $docno . ' berhasil dihapus '
                            . '(detail, referensi jurnal, jurnal akuntansi, dan pengaruh stok dibatalkan).',
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'deletePenjualanFinal gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus dokumen: ' . $e->getMessage(),
            ]);
        }
    }


    function finalEntryPenjualan(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $builder = $this->db->table('sc_tmp.penjualan');

        // Ambil header draft milik user (bind via Query Builder, hindari interpolasi SQL)
        $headerRow = $builder
            ->where('inputby', $nama)
            ->orderBy('inputdate', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $status = $headerRow ? trim($headerRow['status']) : '';
        $docno  = $headerRow ? trim($headerRow['docno']) : '';
        $isUpdateDoc = ($docno !== '' && $this->db->table('sc_trx.penjualan')->where('docno', $docno)->countAllResults() > 0);

        // Detail tidak valid (unit kosong / qty 0 / nmbarang kosong / harga 0 / nilai 0)
        $cek = $this->db->table('sc_tmp.penjualan_dtl')
            ->where('inputby', $nama)
            ->groupStart()
            ->where('unit', '')
            ->orWhere('qty', '0.00')
            ->orWhere('qty', '0')
            ->orWhere('nmbarang', '')
            ->orWhere('harga', '0.00')
            ->orWhere('harga', '0')
            ->orWhere('nilai', '0.00')
            ->orWhere('nilai', '0')
            ->groupEnd()
            ->countAllResults();

        // Total detail
        $cek2 = $this->db->table('sc_tmp.penjualan_dtl')
            ->where('inputby', $nama)
            ->countAllResults();

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.S.B.4');
        $builder_trxerror->delete();


        if (($status==='E' and $cek > 0) or ($cek2 <= 0))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek,
                'nomorakhir2' => $cek2,
                'modul' => 'I.S.B.4',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/sales/postsales/addPenjualan'));
        } else {
            // ======================================
            // CEK STOK (kurang stok) sebelum final
            // ======================================
            $pesanStok = $this->sales_cek_stok_penjualan($docno, $nama);
            if ($pesanStok !== '') {
                session()->setFlashdata('penjualan_error', $pesanStok);
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek,
                    'nomorakhir2' => $cek2,
                    'modul' => 'I.S.B.4',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/sales/postsales/addPenjualan'));
            }

            // Ambil dari request POST
            // $pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            // $docdate   = trim($this->request->getPost('docdate'));
            // $senddate   = trim($this->request->getPost('senddate'));
            $jthtempo   = trim($this->request->getPost('jthtempo'));
            // $kdcustomer   = trim($this->request->getPost('kdcustomer'));
            $alamatcustomer   = trim($this->request->getPost('alamatcustomer'));
            $gradecustomer   = trim($this->request->getPost('gradecustomer'));
            $kdcustomerdeliv   = trim($this->request->getPost('kdcustomerdeliv'));
            $alamatcustomerdeliv   = trim($this->request->getPost('alamatcustomerdeliv'));
            // $alamatkirim   = trim($this->request->getPost('alamatkirim'));
            // $keterangan   = trim($this->request->getPost('keterangan'));
            $currcode   = trim($this->request->getPost('currcode'));
            $salesman   = trim($this->request->getPost('kdsalesman'));
            // $kurs   = trim($this->request->getPost('kurs'));
            // $isinclusive   = trim($this->request->getPost('isinclusive'));
            $idtax   = trim($this->request->getPost('idtax'));
            $keterangan   = trim($this->request->getPost('keterangan'));
            $carabayar   = trim($this->request->getPost('carabayar'));
            // $pocust   = trim($this->request->getPost('pocust'));
            $isinclusive = $this->request->getPost('isinclusive') ? 'YES' : 'NO';
            $isopenprice = $this->request->getPost('isopenprice') ? 'YES' : 'NO';



            // **BERSIHKAN FORMAT KURS**
            $kurs = trim($this->request->getPost('kurs'));
            $kurs_clean = 0;
            if (!empty($kurs)) {
                $kurs_clean = str_replace(',', '', $kurs);
                // $kurs_clean = str_replace('.', '.', $kurs_clean);
                // $kurs_clean = floatval($kurs_clean);
            }

            // Convert expdate ke format YYYY-MM-DD
            // $docdateph = null;
            // if (!empty($docdate)) {
            //     $docdateph = date('Y-m-d', strtotime($docdate));
            // }

            // $delivdateph = null;
            // if (!empty($delivdate)) {
            //     $delivdateph = date('Y-m-d', strtotime($delivdate));
            // }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                // 'docdate'        => $docdateph,
                // 'delivdate'       => $delivdateph,
                'jthtempo'       => $jthtempo,
                // 'kdcustomer'     => strtoupper($kdcustomer),
                'alamatcustomer' => strtoupper($alamatcustomer),
                'gradecustomer' => strtoupper($gradecustomer),
                'kdcustomerdeliv'     => strtoupper($kdcustomerdeliv),
                'alamatcustomerdeliv' => strtoupper($alamatcustomerdeliv),
                // 'alamatkirim'    => strtoupper($alamatkirim),
                'keterangan'     => strtoupper($keterangan),
                'currcode'       => $currcode,
                'kdsalesman'       => $salesman,
                'kurs'           => $kurs_clean,
                'isinclusive'    => strtoupper($isinclusive),
                'isopenprice'    => strtoupper($isopenprice),
                'idtax'          => strtoupper($idtax),
                // 'pocust'         => strtoupper($pocust),
                'carabayar'         => strtoupper($carabayar),
                // 'pemohon'       => $pemohon (jika masih diperlukan nanti bisa ditambahkan)
            ];

            /* Jangan menimpa informasi/keterangan header draft (mis. hasil
               tarik DO) dengan nilai kosong dari form. */
            foreach ([
                'jthtempo',
                'alamatcustomer',
                'gradecustomer',
                'kdcustomerdeliv',
                'alamatcustomerdeliv',
                'keterangan',
                'currcode',
                'kdsalesman',
                'idtax',
                'carabayar',
            ] as $col) {
                if (trim((string) ($updateHeader[$col] ?? '')) === '') {
                    $updateHeader[$col] = $headerRow[$col] ?? $updateHeader[$col];
                }
            }

            if ((float) ($updateHeader['kurs'] ?? 0) <= 0) {
                $updateHeader['kurs'] = $headerRow['kurs'] ?? $updateHeader['kurs'];
            }

            try {
                $this->db->transStart();

                // Update header (scoped ke pemilik + docno)
                $this->db->table('sc_tmp.penjualan')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($updateHeader);

                // FINALIZE: CAS status E -> F (trigger tmp->trx berjalan di sini)
                $this->db->table('sc_tmp.penjualan')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update(['status' => 'F']);

                $errDb = $this->sales_errorDb();

                // read-back: trigger sukses akan menghapus baris tmp
                $sisa = $this->db->table('sc_tmp.penjualan')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->countAllResults();

                if ($errDb !== '' || $sisa > 0) {
                    $this->db->transRollback();

                    $infotrxerror = array(
                        'userid' => $nama,
                        'errorcode' => 3,
                        'nomorakhir1' => $cek,
                        'nomorakhir2' => $cek2,
                        'modul' => 'I.S.B.4',
                    );
                    $builder_trxerror->insert($infotrxerror);
                    return redirect()->to(base_url('/sales/postsales/addPenjualan'));
                }

                $this->db->transComplete();

                $this->salesLog('I.S.B.4', $docno, $isUpdateDoc ? 'U' : 'I', [
                    'docno'      => $docno,
                    'kdcustomer' => $headerRow['kdcustomer'] ?? '',
                    'nmcustomer' => $headerRow['nmcustomer'] ?? '',
                    'total'      => $headerRow['total'] ?? 0,
                    'status'     => 'F',
                ]);
            } catch (\Throwable $e) {
                $this->db->transRollback();

                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek,
                    'nomorakhir2' => $cek2,
                    'modul' => 'I.S.B.4',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/sales/postsales/addPenjualan'));
            }

            return redirect()->to(base_url('/sales/postsales/penjualan'));



        }

    }


    function show_penjualan(){
        $module = 'I.S';
        $menu = 'I.S.B.4';
        $table = "sc_trx.penjualan";
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.penjualan');
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_postsales->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('sales/postsales/penjualan'));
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

        $title = " Report Penjualan";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("sales/postsales/api_penjualan/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_penjualan.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_penjualan(){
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
        $datamst = $this->m_postsales->q_penjualan_master($param);
        $datadtl = $this->m_postsales->q_penjualan_dtl($param);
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



    public function laporan_jurnal_transaksi_pjo()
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
                    'messages' => 'Doc No Penjualan tidak ditemukan',
                    'data'     => []
                ]);
            }

            // =================================================
            // PARAMETER QUERY
            // =================================================
            $params = "AND TRIM(jh.docno) = " . $this->db->escape($docno);

            // =================================================
            // GET DATA
            // =================================================
            $query = $this->m_postsales->q_laporan_jurnal_transaksi($params);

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

            log_message('error', 'laporan_jurnal_transaksi_pjo: ' . $e->getMessage());

            return $this->response->setJSON([
                'status'   => false,
                'messages' => $e->getMessage(),
                'data'     => []
            ]);

        }
    }



    // SURAT ORDER INTERNAL
    // SURAT ORDER INTERNAL
    // SURAT ORDER INTERNAL
    // SURAT ORDER INTERNAL
    // SURAT ORDER INTERNAL
    // SURAT ORDER INTERNAL
    // SURAT ORDER INTERNAL
    // SURAT ORDER INTERNAL


    public function soi()
    {
        $data['title']="Surat Order Internal";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.5'; $versirelease='I.S.B.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.5'";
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
        $dtl = $this->m_postsales->q_soi_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('sales/postsales/clearEntrySOI');
            $urlnext = base_url('sales/postsales/addSOI');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_list_soi',$data);
    }

    function detailSOI()
    {
        /* Penambahan Squence */
        $data['title']="Detail Surat Order Internal";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('sales/postsales/soi'));
        }
        $kodemenu='I.S.B.5'; $versirelease='I.S.B.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.B.5'";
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
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_postsales->q_soi_master($param)->getRowArray();
        return $this->template->render('sales/postsales/v_detail_soi',$data);
    }

    function list_soi(){
        $list = $this->m_postsales->get_t_front_soi_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = '<div class="dropdown">
            //                 <button class="btn btn-primary btn-sm dropdown-toggle " style="margin:0px; color:#FFFFFF;" id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false"><i class="fa fa-bars"></i>
            //                     <span class="caret"></span></button>
            //                     <div class="dropdown-menu" role="menu">
            //                         <a style="background-color: #3badf6;"class="dropdown-item" href=' . "'" . base_url('sales/postsales/soi/updateSOI') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Update This soi : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-bars"></i> Update Surat Order Internal </a>
            //                         <a style="background-color: #00ff8e;" class="dropdown-item" href=' . "'" . base_url('sales/postsales/soi/show_soi') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Print This Data Detail : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-eye"></i> Print Surat Order Internal </a>
            //                         <a style="background-color: red;" class="dropdown-item" href=' . "'" . base_url('sales/postsales/soi/deleteSOI') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Remove this soi : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-trash"></i> Delete Surat Order Internal </a>
            //                     </div>
            //             </div>
            // ';
            $updateBtn = '<a class="dropdown-item bg-warning" 
                href="' . base_url('sales/postsales/updateSOI') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                onclick="return confirm(\'Update This soi : ' . trim($lm->docno) . '\')">
                <i class="fa fa-edit"></i> Update Surat Order Internal 
            </a>';

            $detailBtn = '<a style="background-color: #3badf6;" class="dropdown-item" 
                href="' . base_url('sales/postsales/detailSOI') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                onclick="return confirm(\'View This Detail soi : ' . trim($lm->docno) . '\')">
                <i class="fa fa-eye"></i> Detail Surat Order Internal 
            </a>';

            $printBtn = '<a style="background-color: #00ff8e;" class="dropdown-item" 
                            href="' . base_url('sales/postsales/show_soi') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                            onclick="return confirm(\'Print This Data Detail : ' . trim($lm->docno) . '\')">
                            <i class="fa fa-print"></i> Print Surat Order Internal 
                        </a>';

            $deleteBtn = '<a class="dropdown-item bg-danger" 
                            href="' . base_url('sales/postsales/deleteSOI') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                            onclick="return confirm(\'Cancel this soi : ' . trim($lm->docno) . '\')">
                            <i class="fa fa-trash"></i> Cancel Surat Order Internal 
                        </a>';

            $dropdownMenu = '<div class="dropdown">
                                <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" 
                                    id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false">
                                    <i class="fa fa-bars"></i><span class="caret"></span>
                                </button>
                                <div class="dropdown-menu" role="menu">';

            if (strtoupper($lm->status_desc) !== 'CETAK/PRINT' && strtoupper($lm->status_desc) !== 'CANCEL') {
                // Jika status CETAK/PRINT atau CANCEL, tampilkan semua tombol
                $dropdownMenu = '<div class="dropdown">
                                    <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" 
                                        id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false">
                                        <i class="fa fa-bars"></i><span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">' .
                    $updateBtn . $printBtn . $deleteBtn . $detailBtn . '</div>
                                </div>';
            } else {
                // Jika bukan CETAK/PRINT atau CANCEL, hanya tampilkan tombol Detail
                $dropdownMenu = '<div class="dropdown">
                                    <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" 
                                        id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false">
                                        <i class="fa fa-bars"></i><span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">' . $detailBtn . '</div>
                                </div>';
            }



            // $dropdownMenu .= $deleteBtn . '</div></div>';

            $row[] = $dropdownMenu;
            $row[] = $lm->docno;
            $row[] = !empty($lm->docdate) ? date('d-m-Y', strtotime($lm->docdate)) : '';
            $row[] = '<span style="font-weight:bold" >' . $lm->rolejob . '</span>';
            $row[] = $lm->nmcust;
            $row[] = $lm->po;
            $row[] = $lm->pocust;
            // $row[] = $lm->linksteelgrade;
            $row[] = $lm->revno;
            $row[] = $lm->description;
            // $row[] = $lm->pic;

            // $row[] = $lm->status_desc ?? $lm->status;
            $status = $lm->status_desc ?? $lm->status;
            $badgeClass = 'badge-secondary'; // Default

            switch (strtoupper($status)) {
                case 'FINAL':
                    $badgeClass = 'badge-success';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-info';
                    break;
                case 'CANCEL':
                    $badgeClass = 'badge-warning';
                    break;
            }

            $row[] = '<span style="font-size:12px" class="badge ' . $badgeClass . '">' . htmlspecialchars($status) . '</span>';
            $row[] = $lm->inputby;
            $row[] = !empty($lm->inputdate) ? date('d-m-Y H:i:s', strtotime($lm->inputdate)) : null;

            $row[] = $lm->printby;
            $row[] = !empty($lm->printdate) ? date('d-m-Y H:i:s', strtotime($lm->printdate)) : null;
            //$row[] = '<div align="right">'.number_format($lm->nominal, 2,',','.').'</div>';
            //add html for action
            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_front_soi_view_count_all(),
            "recordsFiltered" => $this->m_postsales->t_front_soi_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function importSOIDetailFromPO()
    {
        $po = trim($this->request->getPost('po'));
        $cust = trim($this->request->getPost('cust'));
        $nama = trim($this->session->get('nama'));

        // 1. Validasi parameter PO
        if (empty($po)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Parameter PO tidak boleh kosong.'
            ]);
        }

        $db = db_connect();

        // 2. Ambil data Sales Order External Detail berdasarkan PO
        $builderSO = $db->table('sc_trx.salesorderexternaldtl');
        $builderSO->where('docno', $po);
        $soDetail = $builderSO->get()->getResultArray();

        if (empty($soDetail)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Data Sales Order External Detail tidak ditemukan untuk PO tersebut.'
            ]);
        }

        // 3. Ambil docno dari sc_tmp.soi berdasarkan user aktif
        $builderSOI = $db->table('sc_tmp.soi');
        $builderSOI->select('docno');
        $builderSOI->where('inputby', $nama);
        $soi = $builderSOI->get()->getRowArray();

        if (empty($soi)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Data SOI sementara untuk user aktif tidak ditemukan.'
            ]);
        }

        $docnoSOI = $soi['docno'];

        // 4. UPDATE DATA PO di sc_tmp.soi
        $builderUpdateSOI = $db->table('sc_tmp.soi');
        $builderUpdateSOI->where('inputby', $nama); // WHERE condition sama
        $builderUpdateSOI->where('docno', $docnoSOI); // Tambahan condition untuk lebih aman

        $dataUpdateSOI = [
            'po' => $po, // Simpan PO ke kolom yang sesuai
            'cust' => $cust, // Simpan Cust ke kolom yang sesuai
            'updateby' => $nama,
            'updatedate' => date('Y-m-d H:i:s')
        ];

        $builderUpdateSOI->update($dataUpdateSOI);


        // 4. Siapkan data insert ke sc_tmp.soidtl
        $builderInsert = $db->table('sc_tmp.soidtl');

        foreach ($soDetail as $row) {
            $dataInsert = [
                'docno'         => $docnoSOI,
                'idbarang'      => $row['idbarang'] ?? null,
                'cust'          => $row['cust'] ?? null,
                'nmbarang'      => $row['nmbarang'] ?? null,
                'grade'         => $row['grade'] ?? null,
                'size'          => $row['size'] ?? null,
                'cutlength'     => $row['cutlength'] ?? null,
                'qty'           => $row['qty'] ?? 0,
                'unit'          => $row['unit'] ?? null,
                'usdmt'         => $row['usdmt'] ?? 0,
                'price'         => $row['price'] ?? 0,
                'exchange'      => $row['exchange'] ?? 0,
                'amount'        => $row['amount'] ?? 0,
                'etd'           => $row['etd'] ?? null,
                'ordernumbermsr'=> $row['ordernumbermsr'] ?? null,
                'specno'        => $row['specno'] ?? null,
                'totaldelivery' => $row['totaldelivery'] ?? 0,
                'balanceorder'  => $row['balanceorder'] ?? 0,
                'description'   => $row['description'] ?? null,
                'status'        => $row['status'] ?? 'E', // default draft
                'inputby'       => $nama,
                'inputdate'     => date('Y-m-d H:i:s'),
                'updateby'      => $nama,
                'updatedate'    => date('Y-m-d H:i:s'),
                'docnotmp'      => $row['docnotmp'] ?? null
            ];

            $builderInsert->insert($dataInsert);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Data Sales Order External berhasil diimpor ke SOI Detail.',
            'inserted' => count($soDetail)
        ]);
    }


    public function clearTmpSOIDetail()
    {
        $db   = db_connect();
        $nama = trim($this->session->get('nama'));

        if (!$nama) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Parameter inputby tidak ditemukan.'
            ]);
        }

        try {
            // ✅ 1. Hapus semua detail temporary SOI berdasarkan user
            $db->table('sc_tmp.soidtl')
                ->where('inputby', $nama)
                ->delete();

            // ✅ 2. Hapus value PO & CUST di header SOI user yang sama
            $db->table('sc_tmp.soi')
                ->where('inputby', $nama)
                ->update([
                    'po'   => null,
                    'cust' => null
                ]);

            return $this->response->setJSON([
                'status'  => 'success',
                'message' => 'Data temporary SOI detail, PO, dan CUST berhasil dikosongkan.'
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ]);
        }
    }



    function clearEntrySOI()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_postsales->q_soi_master_temp($param);
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('sales/postsales/soi'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $builder = $this->db->table('sc_tmp.soi');
        $builder_dtl = $this->db->table('sc_tmp.soidtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.soi');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('sales/postsales/soi'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('sales/postsales/soi'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('sales/postsales/soi'));
        }

    }

    function addSOI()
    {
        /* Penambahan Squence */
        $data['title']="Input Surat Order Internal";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.B.5'; $versirelease='I.S.B.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.S.B.5'";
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
        $data['mst'] = $this->m_postsales->q_soi_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_postsales->q_soi_master_temp($param)->getRowArray();

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/postsales/v_add_soi',$data);
    }


    function updateSOI()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_postsales->q_soi_master($param)->getRowArray();
        $status = trim($dtl['status']);

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $builder = $this->db->table('sc_trx.soi');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('sales/postsales/addSOI'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('sales/postsales/soi'));
        }
    }

    function saveSOI(){
        $nama = trim($this->session->get('nama'));
        $loccode = trim($this->session->get('loccode'));
        $docref = strtoupper($this->request->getPost('docref'));
        // $penerima = strtoupper($this->request->getPost('penerima'));
        $docno = strtoupper($this->request->getPost('docno'));
        $docdate = strtoupper($this->request->getPost('docdate'));
        // $cust = strtoupper($this->request->getPost('cust'));
        // $phone = strtoupper($this->request->getPost('phone'));
        // $fax = strtoupper($this->request->getPost('fax'));
        // $up = strtoupper($this->request->getPost('up'));
        $rolejob = strtoupper($this->request->getPost('rolejob'));
        // $enduser = strtoupper($this->request->getPost('enduser'));
        // $trader = strtoupper($this->request->getPost('trader'));
        // $pocust = strtoupper($this->request->getPost('pocust'));
        // $exchangerate = strtoupper($this->request->getPost('exchangerate'));
        // $currency = strtoupper($this->request->getPost('currency'));
        // $address = strtoupper($this->request->getPost('address'));
        // $pic = strtoupper($this->request->getPost('pic'));
        // $description = strtoupper($this->request->getPost('desc'));

        // $dateout = strtoupper($this->request->getPost('dateout'));
        // $nopol = strtoupper($this->request->getPost('nopol'));
        // $isreturn = ($this->request->getPost('isreturn'));
        // $datereturn = strtoupper($this->request->getPost('datereturn'));
        // $tujuan = ($this->request->getPost('tujuan'));
        // $jenisbarang = ($this->request->getPost('jenisbarang'));
        // $baranglain = strtoupper($this->request->getPost('baranglain'));
        $countx = $this->m_postsales->q_soi_master_temp(" and trim(inputby)='$nama'")->getNumRows();

        // if ($isreturn === 'kembali' && empty($datereturn)) {
        //     return redirect()->to(base_url('sales/postsales/addSOI'))
        //         ->with('error', 'Return date is required when selecting "Kembali".');
        // }

        // if ($jenisbarang === 'lainlain' && empty($baranglain)) {
        //     return redirect()->to(base_url('sales/postsales/addSOI'))
        //         ->with('error', 'Other goods description is required when selecting "Lain-lain".');
        // }


        if (empty($countx)) {
            $info = array (
                'docno' => $docno,
                // 'penerima' => $penerima,
                // 'doctype' => $doctype,
                // 'docdate' => date('Y-m-d'),
                'docdate' => $docdate,
                // 'dateout' => $dateout,
                // 'cust' => $cust,
                // 'currency' => $currency,
                // 'exchangerate' => $exchangerate,
                // 'enduser' => $enduser,
                // 'trader' => $trader,
                // 'pocust' => $pocust,
                // 'phone' => $phone,
                // 'fax'=>$fax,
                // 'address'=>$address,
                'rolejob' => $rolejob,
                // 'pic' => $pic,
                // 'datereturn' => (!empty($datereturn) ? date('Y-m-d', strtotime($datereturn)) : null),
                // 'baranglain'=>$baranglain,
                // 'docdate' => date('Y-m-d'),
                'status' => 'E',
                // 'description' => $description,
                'inputby' => $nama,
                'inputdate' => date('Y-m-d H:i:s'),
            );
            $builder= $this->db->table('sc_tmp.soi');
            $builder->where('docno',$docno);
            $builder->insert($info);
            return redirect()->to(base_url('sales/postsales/addSOI'));
        } else {
            /*RETURN FAILED*/
            return redirect()->to(base_url('sales/postsales/addSOI'));
        }

    }

    function showing_soitrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_soi_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_soitemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_postsales->q_soi_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_soi_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_postsales->q_soi_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }


    public function insert_detail_soi()
    {
        // Ambil data dari session
        $nama = trim($this->session->get('nama'));
        $loccode = trim($this->session->get('loccode'));
        $inputby = $nama;
        $inputdate = date('Y-m-d H:i:s');

        // Ambil body request dalam bentuk JSON
        $request_body = file_get_contents('php://input');
        $data = json_decode($request_body);

        // Validasi apakah request memiliki key yang benar
        if (!isset($data->key) || $data->key !== '1203jD0j120dkjjKODNOoimdi)D(J)Jmjid0sjd0ijme09wjei0kjisdjfDSojiodksOjO') {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid Request Key!'
            ]);
        }

        // Ambil data dari body JSON
        $dataprocess = $data->body;
        $idunit = isset($dataprocess->idunit) ? trim($dataprocess->idunit) : null;
        $namabarang = isset($dataprocess->namabarang) ? trim($dataprocess->namabarang) : null;
        $qty = isset($dataprocess->qty) ? trim($dataprocess->qty) : null;
        $description = isset($dataprocess->description) ? trim($dataprocess->description) : null;

        // Validasi data tidak boleh kosong
        if (empty($idunit) || empty($namabarang) || empty($qty) || empty($description)) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Please fill all required fields (Unit, Item Name, Qty, Description).'
            ]);
        }

        // Data untuk disimpan ke database
        $data_insert = [
            'docno' => $inputby,
            'unit' => $idunit,
            'namabarang' => $namabarang,
            'qty' => $qty,
            'description' => $description,
            'inputby' => $inputby,
            'inputdate' => $inputdate,
            'status' => 'I'
        ];

        // Insert ke database
        $builder = $this->db->table('sc_tmp.soidtl'); // Sesuaikan dengan tabel Anda
        $insert = $builder->insert($data_insert);

        // Cek apakah berhasil insert
        if ($insert) {
            return $this->response->setJSON([
                'status' => true,
                'message' => 'Detail successfully inserted!'
            ]);
        } else {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Failed to insert data. Please try again.'
            ]);
        }
    }

    public function insertNewSOI()
    {
        // Ambil data dari session
        $nama = trim($this->session->get('nama'));
        $inputby = $nama;
        $inputdate = date('Y-m-d H:i:s');
        // Ambil body request dalam bentuk JSON
        $request_body = file_get_contents('php://input');
        $data = json_decode($request_body);

        // Validasi apakah request memiliki key yang benar
        if (!isset($data->key) || $data->key !== '1203jD0j120dkjjKODNOoimdi)D(J)Jmjid0sjd0ijme09wjei0kjisdjfDSojiodksOjO') {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid Request Key!'
            ]);
        }

        // Ambil docno dari body
        $docno = isset($data->body->docno) ? trim($data->body->docno) : '';

        if ($docno === '') {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'docno is required!'
            ]);
        }
        // Data untuk disimpan ke database
        $data_insert = [
            'docno' => $docno,
            'inputby' => $inputby,
            'inputdate' => $inputdate,
            // 'exchange' =>
            'status' => 'I' // Status awal Insert
        ];

        // Insert ke database
        $builder = $this->db->table('sc_tmp.soidtl');
        $insert = $builder->insert($data_insert);

        // Cek apakah berhasil insert
        if ($insert) {
            return $this->response->setJSON([
                'status' => true,
                'message' => 'Surat Order Internal successfully created!',
                'docno' => $docno
            ]);
        } else {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Failed to create Surat Order Internal. Please try again.'
            ]);
        }
    }




    public function update_detail_soi()
    {
        $nama = trim($this->session->get('nama')); // Mengambil docno dari session
        $request_body = file_get_contents('php://input');
        $data = $this->request->getJSON(); // Mengambil data JSON langsung
        $updateby = $nama;
        $updatedate = date('Y-m-d H:i:s');

        // Ambil data POST (dari frontend)
        $updates = $this->request->getPost('updates');
        $masterData = $this->request->getPost('masterData'); // Ambil data master dari POST


        $response = [];

        if (!empty($updates)) {
            foreach ($updates as $update) {
                $idurut = $update['idurut'] ?? null;
                $idbarang = trim($update['idbarang']) ?? '';
                $nmbarang = trim($update['nmbarang']) ?? '';
                $idunit = $update['idunit'] ?? '';
                $grade = $update['grade'] ?? '';
                $size = $update['size'] ?? '';
                $cutlength = $update['cutlength'] ?? '';
                $specno = $update['specno'] ?? '';
                $ordernumbermsr = $update['ordernumbermsr'] ?? '';
                $etd = $update['etd'] ? date('Y-m-d',strtotime($update['etd'])) : '';

                $qty = $update['qty'] ?? 0;
                $price = $update['price'] ?? 0;
                $amount = $update['amount'] ?? 0;
                $totaldelivery = $update['totaldelivery'] ?? 0;
                $balanceorder = $update['balanceorder'] ?? 0;

                $usdmt = $update['usdmt'] ?? 0;
                $exchange = $update['exchange'] ?? 0;

                $description = strtoupper($update['description']) ?? '';

                if (empty($idurut)) {
                    continue; // Skip jika idurut kosong
                }

                // Data yang akan diupdate
                $infoupdate = [
                    'idbarang' => $idbarang,
                    'nmbarang' => $nmbarang,

                    'grade' => $grade,
                    'size' => $size,
                    'cutlength' => $cutlength,
                    'specno' => $specno,
                    'ordernumbermsr' => $ordernumbermsr,
                    'etd' => $etd,
                    'amount' => $amount,
                    'totaldelivery' => $totaldelivery,
                    'balanceorder' => $balanceorder,


                    'unit' => $idunit,
                    'qty' => $qty,
                    'price' => $price,
                    'exchange' => $exchange,
                    'usdmt' => $usdmt,

                    'description' => $description,
                    'status' => 'F',
                    'updateby' => $updateby,
                    'updatedate' => $updatedate,
                ];

                // Update berdasarkan idurut dan docno = nama
                $builder = $this->db->table('sc_tmp.soidtl');
                $builder->where('idurut', $idurut);
                $builder->where('inputby', $nama);
                $builder->where('docno', trim($masterData['docno']));

                if ($builder->update($infoupdate)) {
                    $response[] = [
                        'idurut' => $idurut,
                        'status' => true,
                        'message' => 'Update successful'
                    ];
                } else {
                    $response[] = [
                        'idurut' => $idurut,
                        'status' => false,
                        'message' => 'Update failed'
                    ];
                }
            }

            // Berikan respons ke frontend
            echo json_encode([
                'status' => 'success',
                'message' => 'Data updated successfully',
                'results' => $response
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'No updates provided'
            ]);
        }
    }

    function list_t_soi_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_soi_dtl_temp_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = '<select disabled class="idbarang-dropdown" style="width: 100%; height: 20px!important; font-size: 12px;" data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . htmlspecialchars($lm->idbarang, ENT_QUOTES, 'UTF-8') . '" selected>'
                . htmlspecialchars($lm->nmbarang, ENT_QUOTES, 'UTF-8') .
                '</option>
            </select>';


            //grade
            $row[] = '<input class="form-control " maxlength="100"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="grade_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="grade_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->grade, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //size
            $row[] = '<input class="form-control " maxlength="100"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="size_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="size_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->size, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //cutlength
            $row[] = '<input class="form-control " maxlength="100"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="cutlength_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="cutlength_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->cutlength, ENT_QUOTES, 'UTF-8') . '" disabled >';

            //qty
            $row[] = '<input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" type="text" id="qty_'.$lm->idurut.'" name="qty_'.$lm->idurut.'" value="'.number_format($lm->qty, 2, ',', '.').'" disabled  min="0">';

            //unit
            $row[] = '<select disabled class="unit-dropdown" style="width: 100%; height: 20px!important; font-size: 12px; " data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '</option>
                </select>';

            //ordernumbermsr
            $row[] = '<input class="form-control " maxlength="50"  style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="ordernumbermsr_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="ordernumbermsr_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->ordernumbermsr, ENT_QUOTES, 'UTF-8') . '" disabled >';
            $row[] = '';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_soi_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_soi_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_t_soi_dtltrx(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_postsales->get_t_soi_dtl_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = '<select disabled class="idbarang-dropdown" style="width: 100%; height: 20px!important; font-size: 12px;" data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . htmlspecialchars($lm->idbarang, ENT_QUOTES, 'UTF-8') . '" selected>'
                . htmlspecialchars($lm->nmbarang, ENT_QUOTES, 'UTF-8') .
                '</option>
            </select>';



            //qty
            $row[] = '<input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" type="text" id="qty_'.$lm->idurut.'" name="qty_'.$lm->idurut.'" value="'.number_format($lm->qty, 2, ',', '.').'" disabled  min="0">';

            //price
            // Price dengan Rp sejajar
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                <input class="form-control ratakanan jtsseparator" 
                    style="margin:0px; background-color:#d6d5d5; width:100%;" 
                    type="text"  
                    id="price_'.$lm->idurut.'" 
                    name="price_'.$lm->idurut.'" 
                    value="'.number_format($lm->price, 2, ',', '.').'" 
                    disabled min="0">
            </div>';

            //exchange
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                    <input class="form-control ratakanan jtsseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" 
                    type="text"  
                    id="exchange_'.$lm->idurut.'" 
                    name="exchange_'.$lm->idurut.'" 
                    value="'.number_format($lm->exchange, 2, ',', '.').'" 
                    disabled  min="0">
            </div>';
            //usdmt
            // USDMT dengan $
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">$</span>
                <input class="form-control ratakanan jtsseparator" 
                    style="margin:0px; background-color:#d6d5d5; width:100%;" 
                    type="text"  
                    id="usdmt_'.$lm->idurut.'" 
                    name="usdmt_'.$lm->idurut.'" 
                    value="'.number_format($lm->usdmt, 2, ',', '.').'" 
                    disabled min="0">
            </div>';

            //description
            $row[] = '<input class="form-control "   style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->description, ENT_QUOTES, 'UTF-8') . '" disabled >';


            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 0,
            "recordsTotal" => $this->m_postsales->t_soi_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_postsales->t_soi_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntrySOI(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(unit, '') = ''  OR qty = '0.00' OR qty = '0' OR COALESCE(nmbarang, '') = '')";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_postsales->q_soi_master_temp($param);
        $headerRowSoi = $header->getRowArray();
        $status    = trim((string) ($headerRowSoi['status'] ?? ''));
        $docnoSoi  = trim((string) ($headerRowSoi['docno'] ?? ''));
        $isUpdateSoi = ($docnoSoi !== '' && $this->db->table('sc_trx.soi')->where('docno', $docnoSoi)->countAllResults() > 0);
        $cek = $this->m_postsales->q_soi_dtl_temp($paramdtl);
        $cek2 = $this->m_postsales->q_soi_dtl_temp($paramdtl2);


        $builder = $this->db->table('sc_tmp.soi');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.S.B.5');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.S.B.5',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/sales/postsales/addSOI'));
        } else {
            // Ambil dari request POST
            $cust         = strtoupper(trim($this->request->getPost('cust')));
            $revno         = strtoupper(trim($this->request->getPost('revno')));
            $pocust         = strtoupper(trim($this->request->getPost('pocust')));
            $po       = strtoupper(trim($this->request->getPost('po')));
            $desc         = strtoupper(trim($this->request->getPost('desc')));


            // Update data header dulu sebelum set status F
            $updateHeader = [
                'cust'      => $cust,
                'pocust'      => $pocust,
                'po'      => $po,
                'revno'      => $revno,
                'description'       => $desc,
            ];

            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            $info = array(
                'status' => 'F'
            );
            $builder->where('inputby',$nama);
            if ($builder->update($info)) {
                $paramerror=" and userid='$nama' and modul='I.S.B.5'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                $this->salesLog('I.S.B.5', $docnoSoi, $isUpdateSoi ? 'U' : 'I', [
                    'docno'     => $docnoSoi,
                    'cust'      => $cust,
                    'pocust'    => $pocust,
                    'po'        => $po,
                    'status'    => 'F',
                ]);

                // return redirect()->to(base_url('/sales/postsales/soi'));
                return $this->response->setJSON([
                    'status' => 'success',
                    'redirect' => base_url('/sales/postsales/soi')
                ]);
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.S.B.5',
                );
                $builder_trxerror->insert($infotrxerror);
                // return redirect()->to(base_url('/sales/postsales/addSOI'));
                return $this->response->setJSON([
                    'status' => 'error',
                    'redirect' => base_url('/sales/postsales/addSOI')
                ]);
            }



        }

    }

    function deleteSOI(){
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $builder = $this->db->table('sc_trx.soi');

        // Update status menjadi 'C'
        $iupdate = array('status' => 'C');
        $builder->where('docno', $docno);
        if ($builder->update($iupdate)) {
            $this->salesLog('I.S.B.5', $docno, 'C', [
                'docno'  => trim((string) $docno),
                'status' => 'C',
            ]);

            // // Hapus data dari tabel soi dan soidtl sesuai docno dan status 'C'
            // $builder->where('docno', $docno);
            // $builder->where('status', 'C');
            // $builder->delete();

            // // Menghapus data dari soidtl
            // $this->db->table('sc_trx.soidtl')
            //         ->where('docno', $docno)
            //         ->where('inputby', $nama)
            //         ->delete();

            return redirect()->to(base_url('sales/postsales/soi') . '?status=success&message=Successfully data Canceled');
        } else {
            return redirect()->to(base_url('sales/postsales/soi') . '?status=error&message=No updates provided or operation failed');
        }

    }


    function deleteSOIDtl(){
        $id = $this->request->getPost('id'); // Ambil array ID
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getPost('docno'); // Ambil docno yang dikirim dari AJAX

        if (empty($id) || empty($docno)) {
            echo json_encode(['status' => false, 'messages' => 'Missing Parameters']);
            return;
        }


        // $idurut = $id[0];
        $iupdate = array(
            'status' => 'C',
        );
        $builder = $this->db->table('sc_tmp.soidtl');
        $builder->where('inputby',$nama);
        $builder->where('docno',$docno);
        $builder->whereIn('idurut',$id);

        if ($builder->update($iupdate)) {
            $builder->where('docno',$docno);
            $builder->where('inputby',$nama);
            $builder->whereIn('idurut',$id);
            $builder->where('status','C');

            $builder->delete();

            $getResult = array('status' => true, 'messages' => 'Data Deleting'.' Code: ');
            echo json_encode($getResult);
        } else {
            $getResult = array('status' => false, 'messages' => 'Data Fail, Try Again');
            echo json_encode($getResult);
        }

    }

    function show_soi(){
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.soi');

        $builder = $builder
            ->where('docno', $docno)
            ->update([
                'status'=> 'P',
                'printby' => $nama,
                'printdate' => date('Y-m-d H:i:s')
            ]);


        $enc_docno = $this->fiky_encryption->sealed($docno);

        //$enc_docdate= $this->fiky_encryption->sealed($docdate);
        // $enc_idlocation = $this->fiky_encryption->sealed($idlocation);
        // $enc_idgroup = $this->fiky_encryption->sealed($idgroup);
        // $enc_formheader = $this->fiky_encryption->sealed($formheader);

        $title = " Report Surat Order Internal";

        //$datajson =  base_url("manufactur/production/api_soi/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("sales/postsales/api_soi/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/soi.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/soi_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama);
    }

    function api_soi(){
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

        $this->db->query("select sc_trx.pr_generate_pov_soidtl('$docno','$nama');");
        $databranch = $this->m_global->q_master_branch();
        $param=" and docno='$docno'";
        $datamst = $this->m_postsales->q_soi_master($param);
        $datadtl = $this->m_postsales->q_view_print_soi_dtl($param,$nama);
        // $datadtl = $this->m_postsales->q_soi_dtl($param);
        $tampungdtl = $datamst->getResult();
        $detail = $tampungdtl[0] ?? null;
        if ($detail) {
            // $tujuan = isset($detail->tujuan) ? trim($detail->tujuan) : '';
            $detail->docno = trim($detail->docno);
            // === Hitung TOTAL QTY dari datadtl ===
            $sumQty = 0;

            foreach ($datadtl->getResult() as $row) {
                // pastikan null jadi 0
                $sumQty += floatval($row->qty ?? 0);
            }

            // Tambahkan property baru
            $detail->ttlqty = $sumQty;   // atau $detail->sumqty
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


    public function getRolePOSOI()
    {
        $jobcode = trim($this->request->getGet('rolejob'));
        $codemenu = 'I.S.B.5';
        $logindate = trim($this->session->get('logindate')); // format: dd-mm-yyyy

        // Buat infix dari logindate
        $infix = '';
        if (!empty($logindate)) {
            $ts = strtotime($logindate);
            $infix = date('ym', $ts); // contoh: 2508
        }

        // Mapping prefix default
        $prefixMap = [
            'JTS'  => 'JTS-SOI',
            'MSMI' => 'MSMI-SOI',
            'MSMJ' => 'MSM-SOI'
        ];
        $prefix = isset($prefixMap[$jobcode]) ? $prefixMap[$jobcode] : '';

        if (empty($prefix) || empty($infix)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Role/Job atau logindate tidak valid'
            ]);
        }

        // Ambil suffix terakhir dari docno di sc_trx.soi
        $builder = $this->db->table('sc_trx.soi');
        $builder->select("docno");
        $builder->like('docno', $prefix . '/' . $infix . '/', 'after');
        $builder->orderBy('docno', 'DESC');
        $builder->limit(1);
        $row = $builder->get()->getRowArray();

        if (!empty($row['docno'])) {
            $parts = explode('/', $row['docno']);
            $lastSuffix = isset($parts[2]) ? (int)$parts[2] : 0;
            $newSuffix = str_pad($lastSuffix + 1, 6, '0', STR_PAD_LEFT);
        } else {
            $newSuffix = '000001';
        }

        return $this->response->setJSON([
            'success' => true,
            'prefix'  => $prefix,
            'infix'   => $infix,
            'suffix'  => $newSuffix
        ]);
    }

    public function getRateSOI()
    {
        $curr = $this->request->getGet('currcode'); // mis. "USD"
        $date = $this->request->getGet('docdate'); // "2025-08-06"

        $builder = $this->db->table('sc_mst.currency');
        $builder->select('id');
        $builder->where('currcode', $curr);
        $row = $builder->get()->getRow();

        if (!$row) {
            return null; // currency tidak ditemukan
        }

        $idcurr = $row->id;

        // $model = new ExchangeRateModel();
        $nilai = $this->m_postsales->getRate($idcurr, $date);

        return $this->response->setJSON([
            'currency' => $curr,
            'date' => $date,
            'nilai' => $nilai ?? 1, // fallback
        ]);
    }




    /* ================================================================
       HELPER PENJUALAN (pola sama seperti helper modul PRODUCTION)
       ================================================================ */

    /* Flash message (tipe + teks). */
    private function sales_msg($type, $text)
    {
        return ['type' => $type, 'text' => $text];
    }

    /* Render flash menjadi alert (kelas sama seperti $message existing). */
    private function sales_msg_html($flash)
    {
        if (empty($flash) || empty($flash['text'])) {
            return '';
        }

        $cls = 'alert-info';
        if ($flash['type'] === 'success') {
            $cls = 'alert-success';
        } elseif ($flash['type'] === 'error') {
            $cls = 'alert-danger';
        } elseif ($flash['type'] === 'warning') {
            $cls = 'alert-warning';
        }

        return "<div class='alert " . $cls . "'>" . $flash['text'] . "</div>";
    }

    /* Verifikasi hasil update lewat READ-BACK.
       Menggantikan $this->db->affectedRows() yang tidak aman pada driver
       Postgre CI4 ini (bila query gagal, resultID=false sehingga
       pg_affected_rows() melempar TypeError dan error asli tertutup). */
    private function sales_hitungStatus($table, $docno, $inputby, $status)
    {
        $builder = $this->db->table($table)->where('status', $status);

        if ($docno !== null && $docno !== '') {
            $builder->where('docno', trim($docno));
        }

        if ($inputby !== null && $inputby !== '') {
            $builder->where('inputby', $inputby);
        }

        return $builder->countAllResults();
    }

    /* Ambil pesan error terakhir dari koneksi Postgre.
       WAJIB dipanggil SEGERA setelah query yang gagal (sebelum query lain),
       karena setelah transaksi abort, query berikutnya menutupi error asli. */
    private function sales_errorDb()
    {
        try {
            if (!empty($this->db->connID)) {
                return trim((string) pg_last_error($this->db->connID));
            }
        } catch (\Throwable $x) {
            return '';
        }

        return '';
    }

    /* Terjemahkan error database menjadi pesan yang ramah untuk user. */
    private function sales_pesan_db($e)
    {
        $pesan = $e->getMessage();
        $db   = $this->sales_errorDb();

        if ($db !== '') {
            $pesan = $db;
        }

        return $pesan;
    }

    /* Saldo stok gudang (read-only) untuk item + gudang + batch.
       Sumber: sc_trx.stkblc (sama dengan posting/validasi final). */
    private function sales_stock_saldo($idbarang, $idgudang, $idspec = '')
    {
        $idbarang = trim((string) $idbarang);
        $idgudang = trim((string) $idgudang);
        $idspec   = trim((string) $idspec);

        if ($idspec === '' || strtoupper($idspec) === 'NULL') {
            $idspec = '';
        }

        if ($idbarang === '' || $idgudang === '') {
            return 0.0;
        }

        $row = $this->db->query("
            SELECT (COALESCE(SUM(qty_in),0) - COALESCE(SUM(qty_out),0)) AS saldo
            FROM sc_trx.stkblc
            WHERE TRIM(idbarang) = ?
            AND TRIM(warehouse) = ?
            AND COALESCE(NULLIF(TRIM(batch), ''), '') = ?
        ", [$idbarang, $idgudang, $idspec])->getRowArray();

        return (float) ($row['saldo'] ?? 0);
    }

    /* Cek kecukupan stok untuk draft penjualan (cegah kurang stok).
       Return : '' bila cukup, selain itu pesan error. */
    private function sales_cek_stok_penjualan($docno, $inputby)
    {
        $rows = $this->db->table('sc_tmp.penjualan_dtl')
            ->where('docno', $docno)
            ->where('inputby', $inputby)
            ->get()
            ->getResultArray();

        foreach ($rows as $r) {
            $idbarang = trim((string)($r['idbarang'] ?? ''));
            $idgudang = trim((string)($r['idgudang'] ?? ''));
            $idspec   = trim((string)($r['idspec'] ?? ''));
            $qty      = (float)($r['qty'] ?? 0);

            // Normalisasi: null / '' / 'NULL' / 'null' → ''
            if ($idspec === '' || strtoupper($idspec) === 'NULL') {
                $idspec = '';
            }

            if ($idbarang === '' || $qty <= 0) {
                continue;
            }

            $saldo = $this->db->query("
                SELECT (COALESCE(SUM(qty_in),0) - COALESCE(SUM(qty_out),0)) AS saldo
                FROM sc_trx.stkblc
                WHERE TRIM(idbarang) = ?
                AND TRIM(warehouse) = ?
                AND COALESCE(NULLIF(TRIM(batch), ''), '') = ?
            ", [$idbarang, $idgudang, $idspec])->getRowArray();

            $sisa = (float)($saldo['saldo'] ?? 0);

            if ($qty > $sisa) {
                return 'Stok tidak mencukupi untuk barang ' . $idbarang
                    . ' (gudang ' . $idgudang . '). Tersedia: ' . $sisa
                    . ', dibutuhkan: ' . $qty;
            }
        }

        return '';
    }

    /* ==================================================================
     * DELIVERY ORDER – INLINE ENTRY (addDeliveryOrder)
     * Endpoint khusus halaman add/edit DO. Tidak menyentuh menu lain.
     * ================================================================== */

    private function doModel()
    {
        return new DeliveryOrderModel();
    }

    public function doLoadDeliveryOrder()
    {
        $docno = strtoupper(trim((string) ($this->request->getGet('docno') ?? $this->request->getPost('docno'))));
        if ($docno === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Nomor DO kosong']);
        }
        $model = $this->doModel();
        $nama  = trim((string) $this->session->get('nama'));
        $rows  = $model->getDetail($docno);
        $docdate = $model->getDocDate($docno, $nama);

        return $this->response->setJSON([
            'success' => true,
            'header'  => $model->getHeader($docno),
            'rows'    => $rows,
            'docdate' => $docdate,
            // Stok akhir sc_trx.stkblc posisi tanggal DO (bukan nilai tersimpan).
            'stok'    => $model->stokForRows($rows, $docdate),
        ]);
    }

    public function doSaveDeliveryOrderHeader()
    {
        $nama   = trim($this->session->get('nama'));
        $model  = $this->doModel();
        $header = $model->saveHeader($this->request->getPost(), $nama);

        if (!$header) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nomor DO wajib diisi']);
        }

        $header = $model->recalcTotals(trim((string) $header['docno']));

        return $this->response->setJSON([
            'success' => true,
            'header'  => $header,
            'message' => 'Header Delivery Order tersimpan',
        ]);
    }

    public function doSaveDeliveryOrderRow()
    {
        $nama     = trim($this->session->get('nama'));
        $model    = $this->doModel();
        $post     = $this->request->getPost();

        $docno    = strtoupper(trim((string) ($post['docno'] ?? '')));
        $idbarang = strtoupper(trim((string) ($post['idbarang'] ?? '')));
        $idgudang = strtoupper(trim((string) ($post['idgudang'] ?? '')));
        $unit     = strtoupper(trim((string) ($post['unit'] ?? '')));
        $qty      = $model->num($post['qty'] ?? 0);

        if ($docno === '' || $idbarang === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Item DO wajib dipilih']);
        }
        if ($idgudang === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Gudang wajib dipilih']);
        }
        if ($unit === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Satuan wajib dipilih']);
        }
        if ($qty <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Qty harus lebih besar dari 0']);
        }

        $row = $model->saveDetail($post, $nama);
        if (!$row) {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal menyimpan item DO']);
        }

        return $this->response->setJSON([
            'success' => true,
            'row'     => $row,
            'header'  => $model->getHeader($docno),
            'message' => 'Item DO tersimpan',
        ]);
    }

    /**
     * Simpan Draft = dokumen resmi DRAFT (status 'D').
     *
     * Alurnya mengikuti trigger sc_tmp.tr_deliveryorder_finalize():
     *   E -> D  : header + detail dipindah dari sc_tmp ke sc_trx dengan
     *             status 'D' TANPA update qtydo SO dan TANPA potong stok.
     * Stok kosong/kurang TIDAK memblokir draft — hanya dilaporkan sebagai
     * peringatan (baris dengan stok kosong tetap hanya boleh Simpan Draft).
     */
    public function doSaveDeliveryOrderDraft()
    {
        $nama  = trim($this->session->get('nama'));
        $model = $this->doModel();
        $post  = $this->request->getPost();

        $docno = strtoupper(trim((string) ($post['docno'] ?? '')));
        if ($docno === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Nomor DO wajib diisi']);
        }
        if (trim((string) ($post['kdcustomer'] ?? '')) === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Customer wajib dipilih']);
        }

        $header = $model->saveHeader($post, $nama);
        if (!$header) {
            return $this->response->setJSON(['success' => false, 'message' => 'Header DO gagal disimpan']);
        }

        $rows = $model->getDetail($docno);
        if (empty($rows)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Detail DO masih kosong']);
        }

        // Validasi baris sama seperti simpan final.
        foreach ($rows as $r) {
            if (
                trim((string) ($r['unit'] ?? '')) === ''
                || $model->num($r['qty'] ?? 0) <= 0
                || trim((string) ($r['nmbarang'] ?? '')) === ''
            ) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Masih ada baris dengan satuan / qty / nama barang kosong',
                ]);
            }
        }

        $header = $model->recalcTotals($docno);

        // Peringatan stok posisi tanggal DO (sc_trx.stkblc s/d docdate).
        $docdate  = $model->normalDate($header['docdate'] ?? '');
        $stokInfo = $model->stokForRows($rows, $docdate);

        $stokKurang = [];
        foreach ($rows as $r) {
            $info = $stokInfo[(int) ($r['idurut'] ?? 0)] ?? null;
            if (!$info || empty($info['kurang'])) {
                continue;
            }
            $stokKurang[] = trim((string) $r['idbarang'])
                . ' / ' . trim((string) $r['idgudang'])
                . ' / ' . (trim((string) $r['idspec']) !== '' ? trim((string) $r['idspec']) : '-')
                . ' : stok ' . $this->soFormatGridNumber($info['stokakhir'])
                . ', butuh ' . $this->soFormatGridNumber($info['qty']);
        }

        try {
            $this->db->transBegin();

            // Penanda untuk membaca nomor final (trigger bisa menaikkan nomor
            // bila nomor sudah dipakai dokumen lain di sc_trx).
            $mxRow  = $this->db->query("SELECT COALESCE(MAX(idurut), 0) AS mx FROM sc_trx.deliveryorder")->getRowArray();
            $idMax  = (int) ($mxRow['mx'] ?? 0);

            // CAS E -> D: trigger memindahkan header+detail ke sc_trx (status 'D').
            $this->db->table('sc_tmp.deliveryorder')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->update([
                    'status'     => 'D',
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s'),
                ]);

            if ($this->db->affectedRows() <= 0) {
                $this->db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Draft DO tidak bisa disimpan (header temporary tidak ditemukan / sudah diproses).',
                ]);
            }

            $saved = $this->db->query(
                "SELECT TRIM(docno) AS docno
                   FROM sc_trx.deliveryorder
                  WHERE idurut > ?
                    AND status = 'D'
                    AND TRIM(inputby) = ?
                  ORDER BY idurut DESC
                  LIMIT 1",
                [$idMax, $nama]
            )->getRowArray();

            $newDocno = trim((string) ($saved['docno'] ?? ''));
            if ($newDocno === '') {
                $this->db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Draft DO gagal diproses oleh database (trigger draft tidak berjalan).',
                ]);
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Draft DO gagal disimpan: ' . $e->getMessage(),
            ]);
        }

        return $this->response->setJSON([
            'success'     => true,
            'docno'       => $newDocno,
            'status'      => 'D',
            'redirect'    => base_url('sales/postsales/deliveryorder'),
            'stok_kurang' => $stokKurang,
            'message'     => 'Draft Delivery Order tersimpan',
        ]);
    }

    public function doDeleteDeliveryOrderRow()
    {
        $model  = $this->doModel();
        $docno  = strtoupper(trim((string) $this->request->getPost('docno')));
        $idurut = (int) $this->request->getPost('idurut');

        if ($docno === '' || $idurut <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Parameter hapus tidak valid']);
        }

        $model->deleteDetail($docno, $idurut);

        return $this->response->setJSON([
            'success' => true,
            'header'  => $model->getHeader($docno),
            'message' => 'Item DO dihapus',
        ]);
    }

    public function doSwapDeliveryOrderRow()
    {
        $model     = $this->doModel();
        $docno     = strtoupper(trim((string) $this->request->getPost('docno')));
        $idurutView = (int) $this->request->getPost('idurut_view');
        $direction = strtolower(trim((string) $this->request->getPost('direction')));

        if ($docno === '' || $idurutView <= 0 || !in_array($direction, ['up', 'down'], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Parameter urutan tidak valid']);
        }

        $ok = $model->swapView($docno, $idurutView, $direction);

        return $this->response->setJSON([
            'success' => $ok,
            'rows'    => $model->getDetail($docno),
            'message' => $ok ? '' : 'Baris sudah berada di posisi teratas/terbawah',
        ]);
    }

    public function doListSO()
    {
        $model = $this->doModel();
        $rows  = $model->listSO(
            (string) $this->request->getPost('kdcustomer'),
            (string) $this->request->getPost('search')
        );

        return $this->response->setJSON(['success' => true, 'rows' => $rows]);
    }

    /**
     * Detail SO untuk modal Tarik SO (parent-child, bisa pilih sebagian baris).
     */
    public function doListSODetail()
    {
        $model   = $this->doModel();
        $docnoso = strtoupper(trim((string) $this->request->getPost('docnoso')));
        $docno   = strtoupper(trim((string) $this->request->getPost('docno')));

        if ($docnoso === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor SO tidak valid',
                'rows'    => [],
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'rows'    => $model->listSODetail($docnoso, $docno),
        ]);
    }

    public function doPullSO()
    {
        $nama    = trim($this->session->get('nama'));
        $docno   = strtoupper(trim((string) $this->request->getPost('docno')));
        $docnoso = strtoupper(trim((string) $this->request->getPost('docnoso')));

        // Detail SO terpilih (uniqueid). Kosong = tarik semua item SO.
        $ids = $this->request->getPost('ids');
        if (is_string($ids)) {
            $ids = trim($ids);
            $decoded = ($ids !== '' && $ids[0] === '[') ? json_decode($ids, true) : null;
            $ids = is_array($decoded) ? $decoded : ($ids === '' ? [] : explode(',', $ids));
        }
        $ids = is_array($ids) ? $ids : [];

        $picks = [];
        foreach ($ids as $v) {
            $v = trim((string) $v);
            if ($v !== '') {
                $picks[$v] = $v;
            }
        }

        $model = $this->doModel();
        $res   = $model->pullSO($docno, $docnoso, $nama, array_values($picks));

        if (!empty($res['success'])) {
            $res['rows'] = $model->getDetail($docno);
        }

        return $this->response->setJSON($res);
    }

    public function doStokDeliveryOrder()
    {
        $model    = $this->doModel();
        $nama     = trim((string) $this->session->get('nama'));
        $docno    = strtoupper(trim((string) ($this->request->getPost('docno') ?? '')));
        $idbarang = strtoupper(trim((string) $this->request->getPost('idbarang')));
        $idgudang = strtoupper(trim((string) $this->request->getPost('idgudang')));
        $idspec   = trim((string) $this->request->getPost('idspec'));
        $qty      = $model->num($this->request->getPost('qty') ?? 0);

        // Batas stok = tanggal dokumen DO (header sc_tmp milik user).
        $docdate = $model->normalDate($this->request->getPost('docdate') ?? '');
        if ($docdate === '') {
            $docdate = $model->getDocDate($docno, $nama);
        }

        $stok = $model->stokAkhir($idbarang, $idgudang, $idspec, $docdate);

        return $this->response->setJSON([
            'success'   => true,
            'stok'      => $stok,
            'docdate'   => $docdate,
            'kosong'    => ($stok <= 0),
            'kurang'    => (($stok <= 0) || ($qty > $stok)),
        ]);
    }

    /**
     * Refresh stok akhir seluruh baris inline (satu query agregat).
     * Dipakai saat grid detail dimuat ulang / tanggal DO berubah.
     */
    public function doStokDeliveryOrderRows()
    {
        $model = $this->doModel();
        $nama  = trim((string) $this->session->get('nama'));
        $docno = strtoupper(trim((string) ($this->request->getPost('docno') ?? '')));

        if ($docno === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor DO kosong',
                'rows'    => [],
            ]);
        }

        $docdate = $model->normalDate($this->request->getPost('docdate') ?? '');
        if ($docdate === '') {
            $docdate = $model->getDocDate($docno, $nama);
        }

        $rows = $model->getDetail($docno);

        return $this->response->setJSON([
            'success' => true,
            'docdate' => $docdate,
            'rows'    => $model->stokForRows($rows, $docdate),
        ]);
    }

    /**
     * Kurs otomatis dari sc_mst.exchangerate berdasarkan docdate:
     * rate terakhir pada / sebelum docdate, fallback rate terakhir.
     */
    public function doKursDeliveryOrder()
    {
        $model    = $this->doModel();
        $currcode = strtoupper(trim((string) ($this->request->getPost('currcode') ?? '')));
        $docdate  = trim((string) ($this->request->getPost('docdate') ?? ''));

        return $this->response->setJSON([
            'success' => true,
            'kurs'    => $model->kursByDocdate($currcode, $docdate),
        ]);
    }



}

