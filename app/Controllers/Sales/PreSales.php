<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;

use function PHPUnit\Framework\isEmpty;

class PreSales extends BaseController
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

    public function taskmanagement()
    {
        $data['title']="Task Management";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.A.1'; $versirelease='I.S.A.1/01'; $releasedate=date('2024-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.A.1'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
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
        //auto insert unit
        $pterror = " and userid='$nama'";
        //BAWA INI PENTING SEKALI DI SETIAP MENU
        $kmenu = 'I.S.A.1';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/presales/v_taskmanagement',$data);
    }

    function list_task()
    {
        $kmenu = 'I.S.A.1';
        $role = trim($this->session->get('roleid'));
        $nama = trim($this->session->get('nama'));

        $datadtl['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        $dataanu['userinfo'] = $this->m_user->getUser(" and username='$nama'")->getRowArray();
        $bagian = trim($this->session->get('bagian'));

        $list = $this->m_sales->get_t_Task_view($nama, $role, $bagian);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $dropdown = '<div class="dropdown">
            <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" id="menu1_' . $no . '" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fa fa-bars"></i>
            </button>
            <div class="dropdown-menu" aria-labelledby="menu1_' . $no . '" role="menu">';
            $dropdown .= '
                    <a class="dropdown-item bg-warning" href="#" onclick="kanban.editTask(\'' . trim($lm->id) . '\')">
                        <i class="fa fa-edit"></i> Edit Task
                    </a>
                    <a class="dropdown-item bg-danger" href="#" onclick="kanban.deleteTask(\'' . trim($lm->id) . '\')">
                        <i class="fa fa-trash"></i> Delete Task
                    </a>
                </div>
                        </div>';
            $row[] =  $dropdown ;
            $row[] = '<b> ' .$lm->id . '</b>';
            $row[] = $lm->title;
            $row[] = $lm->description;
            // $row[] = $lm->kddept;
            $priority = strtolower(trim($lm->priority)); // 'low', 'medium', 'high'
            $priorityLabel = ucfirst($priority); // untuk tampilkan huruf kapital: 'Low', 'Medium', dll

            // Gunakan class sesuai Kanban styling (misal pakai CSS .priority-low, .priority-high, dll)
            $row[] = '
            <span class="w-100 priority-badge priority-' . $priority . '">
                ' . $priorityLabel . '
            </span>';
            $row[] = $lm->assignee;
            $row[] = $lm->reportedto;
            $progress = (int)$lm->progress;

            // Optional: CSS class berdasarkan nilai
            $progressBarClass = 'bg-success';
            if ($progress < 25) {
                $progressBarClass = 'bg-danger';
            } elseif ($progress < 50) {
                $progressBarClass = 'bg-warning';
            } elseif($progress < 100) {
                $progressBarClass = 'bg-info';
            }

            $row[] = '
            <div class="progress-container">
                <div class="progress" style="height: 20px;">
                    <div class="progress-bar ' . $progressBarClass . '" role="progressbar"
                        style="width: ' . $progress . '%;" aria-valuenow="' . $progress . '" aria-valuemin="0" aria-valuemax="100">
                        ' . $progress . '%
                    </div>
                </div>
            </div>';

            $status = strtolower(trim($lm->status));
            $statusLabel = ucfirst($status);

            $badgeClass = 'secondary'; // default

            switch ($status) {
                case 'inprogress':
                    $badgeClass = 'warning';
                    break;
                case 'review':
                    $badgeClass = 'primary';
                    break;
                case 'done':
                    $badgeClass = 'success';
                    break;
                case 'todo':
                default:
                    $badgeClass = 'secondary';
                    break;
            }

            $row[] = '<span class="w-100 badge bg-' . $badgeClass . ' status-badge">' . $statusLabel . '</span>';
            $row[] = $lm->inputby;
            $row[] = !empty($lm->inputdate) ? date('d-m-Y H:i:s', strtotime($lm->inputdate)) : '';
            $row[] = $lm->updateby;
            $row[] = !empty($lm->updatedate) ? date('d-m-Y H:i:s', strtotime($lm->updatedate)) : '';

            $data[] = $row;
        }
        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_sales->t_Task_view_count_all($nama, $role, $bagian),
            "recordsFiltered" => $this->m_sales->t_Task_view_count_filtered($nama, $role, $bagian),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    public function list_task_board()
    {
        if ($this->request->isAJAX()) {
            $kmenu = 'I.S.A.1';
            $role = trim($this->session->get('roleid'));
            $nama = trim($this->session->get('nama'));
            $db = \Config\Database::connect();

            $userinfo = $this->m_user->getUser(" and username='$nama'")->getRowArray();
            $bagian = trim($this->session->get('bagian'));

            $list = $this->m_sales->get_list_task_board($nama, $role, $bagian);

            $tasks = [];
            foreach ($list as $lm) {
                // 🔹 Ambil semua subtask berdasarkan task_id
                $subtasks = $db->table('sc_trx.tasksales_detail')
                    ->where('task_id', $lm->id)
                    ->orderBy('id', 'asc')
                    ->get()
                    ->getResultArray();

                $tasks[] = [
                    'id'          => $lm->id,
                    'title'       => $lm->title,
                    'description' => $lm->description,
                    'assignee'    => $lm->assignee,
                    'priority'    => $lm->priority,
                    'progress'    => (int)$lm->progress,
                    'status'      => strtolower(trim($lm->status)),
                    'createdAt'   => $lm->inputdate,
                    'reportedto'  => $lm->reportedto,
                    'subtasks'    => $subtasks // langsung array hasil query
                ];
            }


            return $this->response->setJSON([
                'status' => true,
                'tasks' => $tasks
            ]);
        }

        return $this->response->setStatusCode(405);
    }

    public function addTask()
    {
        $json = $this->request->getJSON(true);
        $db = \Config\Database::connect();
        $nama = trim($this->session->get('nama'));
        $db->transStart();

        $data = [
            'title'       => $json['title'] ?? '',
            'description' => $json['description'] ?? '',
            'assignee'    => $json['assignee'] ?? '',
            'priority'    => $json['priority'] ?? '',
            'progress'    => $json['progress'] ?? 0,
            'status'      => $json['status'] ?? 'todo',
            'inputby'     => $nama,
            'reportedto'  => $json['reporter'] ?? null
        ];

        $db->table('sc_trx.tasksales')->insert($data);

        // Ambil kembali id yang baru saja dibuat
        $task = $db->table('sc_trx.tasksales')
            ->select('id')
            ->where('inputby', $nama)
            ->orderBy('inputdate', 'DESC')
            ->limit(1)
            ->get()
            ->getRow();

        $taskCode = $task->id ?? null;

        if (!empty($json['subtasks'])) {
            $detailBuilder = $db->table('sc_trx.tasksales_detail');
            foreach ($json['subtasks'] as $sub) {
                $detailBuilder->insert([
                    'task_id'   => $taskCode,
                    'sub_title' => $sub['sub_title'],
                    'is_done'   => $sub['is_done'] ?? false,
                    'inputby'   => $nama
                ]);
            }
        }

        $db->transComplete();

        if ($db->transStatus()) {
            return $this->response->setJSON([
                'success' => true,
                'id' => $taskCode
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to save task or subtasks'
            ]);
        }
    }


    public function updateTask()
    {
        $db = \Config\Database::connect();
        $nama = trim($this->session->get('nama'));
        $json = $this->request->getJSON(true); // ambil JSON sebagai array

        $id         = $json['id'] ?? null;
        $title      = $json['title'] ?? '';
        $description= $json['description'] ?? '';
        $assignee   = $json['assignee'] ?? '';
        $priority   = $json['priority'] ?? '';
        $progress   = $json['progress'] ?? 0;
        $reportedto = $json['reporter'] ?? '';
        $subtasks   = $json['subtasks'] ?? [];

        if (!$id || !$title) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'ID atau judul task tidak valid.'
            ]);
        }

        $db->transBegin();

        try {
            // 1️⃣ Update task utama
            $db->table('sc_trx.tasksales')
                ->where('id', $id)
                ->update([
                    'title'       => $title,
                    'description' => $description,
                    'assignee'    => $assignee,
                    'priority'    => $priority,
                    'progress'    => $progress,
                    'reportedto'  => $reportedto,
                    'updatedate'  => date('Y-m-d H:i:s'),
                    'updateby'    => $nama
                ]);

            // 2️⃣ Hapus subtask lama
            $db->table('sc_trx.tasksales_detail')->where('task_id', $id)->delete();

            // 3️⃣ Insert ulang subtask baru
            foreach ($subtasks as $st) {
                $db->table('sc_trx.tasksales_detail')->insert([
                    'task_id'   => $id,
                    'sub_title' => $st['sub_title'],
                    'is_done'   => $st['is_done'] ? 't' : 'f',
                    'inputby'   => $nama
                ]);
            }

            $db->transCommit();
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Task berhasil diperbarui'
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }






    //PENAWARAN HARGA


    public function offering()
    {
        $data['title']="Penawaran Harga";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.A.2'; $versirelease='I.S.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.A.2'";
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
        $dtl = $this->m_presales->q_offering_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('sales/presales/clearEntryOffering');
            $urlnext = base_url('sales/presales/addOffering');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/presales/v_list_offering',$data);
    }

    function detailOffering()
    {
        /* Penambahan Squence */
        $data['title']="Detail Penawaran Harga";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('sales/presales/offering'));
        }
        $kodemenu='I.S.A.2'; $versirelease='I.S.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.A.2'";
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
        $data['dtldata'] = $this->m_presales->q_offering_master($param)->getRowArray();
        return $this->template->render('sales/presales/v_detail_offering',$data);
    }

    function list_offering(){
        $list = $this->m_presales->get_t_front_offering_view();
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = '<div class="dropdown">
            //                 <button class="btn btn-primary btn-sm dropdown-toggle " style="margin:0px; color:#FFFFFF;" id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false"><i class="fa fa-bars"></i>
            //                     <span class="caret"></span></button>
            //                     <div class="dropdown-menu" role="menu">
            //                         <a style="background-color: #3badf6;"class="dropdown-item" href=' . "'" . base_url('sales/presales/offering/updateOffering') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Update This offering : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-bars"></i> Update Penawaran Harga </a>
            //                         <a style="background-color: #00ff8e;" class="dropdown-item" href=' . "'" . base_url('sales/presales/offering/show_offering') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Print This Data Detail : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-eye"></i> Print Penawaran Harga </a>
            //                         <a style="background-color: red;" class="dropdown-item" href=' . "'" . base_url('sales/presales/offering/deleteOffering') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Remove this offering : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-trash"></i> Delete Penawaran Harga </a>                      
            //                     </div>
            //             </div>
            // ';
            $updateBtn = '<a class="dropdown-item bg-warning" 
                href="' . base_url('sales/presales/updateOffering') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                onclick="return confirm(\'Update This offering : ' . trim($lm->docno) . '\')">
                <i class="fa fa-edit"></i> Update Penawaran Harga 
            </a>';

            $detailBtn = '<a style="background-color: #3badf6;" class="dropdown-item" 
                href="' . base_url('sales/presales/detailOffering') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                onclick="return confirm(\'View This Detail offering : ' . trim($lm->docno) . '\')">
                <i class="fa fa-eye"></i> Detail Penawaran Harga 
            </a>';

            $printBtn = '<a style="background-color: #00ff8e;" class="dropdown-item" 
                            href="' . base_url('sales/presales/show_offering') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                            onclick="return confirm(\'Print This Data Detail : ' . trim($lm->docno) . '\')">
                            <i class="fa fa-print"></i> Print Penawaran Harga 
                        </a>';

            $deleteBtn = '<a class="dropdown-item bg-danger" 
                            href="' . base_url('sales/presales/deleteOffering') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                            onclick="return confirm(\'Cancel this offering : ' . trim($lm->docno) . '\')">
                            <i class="fa fa-trash"></i> Cancel Penawaran Harga 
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
            $row[] = $lm->up;

            // $row[] = $lm->status_desc ?? $lm->status;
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
                    $badgeClass = 'badge-success';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-cetak';
                    break;
                case 'CANCELED':
                    $badgeClass = 'badge-danger ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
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
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_presales->t_front_offering_view_count_all(),
            "recordsFiltered" => $this->m_presales->t_front_offering_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function clearEntryOffering()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_presales->q_offering_master_temp($param);
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('sales/presales/offering'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $builder = $this->db->table('sc_tmp.offering');
        $builder_dtl = $this->db->table('sc_tmp.offeringdtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.offering');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            return redirect()->to(base_url('sales/presales/offering'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('sales/presales/offering'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('sales/presales/offering'));
        }

    }

    function addOffering()
    {
        /* Penambahan Squence */
        $data['title']="Input Penawaran Harga";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.A.2'; $versirelease='I.S.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.S.A.2'";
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
        $data['mst'] = $this->m_presales->q_offering_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_presales->q_offering_master_temp($param)->getRowArray();

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/presales/v_add_offering',$data);
    }

    function showing_cc($id){
        $data = $this->m_manufacture->q_t_CC(" and idchemicalcomposition='$id'")->getRow();
        echo json_encode($data);
    }

    function updateOffering()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_presales->q_offering_master($param)->getRowArray();
        $status = trim($dtl['status']);

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $builder = $this->db->table('sc_trx.offering');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('sales/presales/addOffering'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('sales/presales/offering'));
        }
    }

    function saveOffering(){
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
        $address = strtoupper($this->request->getPost('address'));
        $description = strtoupper($this->request->getPost('desc'));

        // $dateout = strtoupper($this->request->getPost('dateout'));
        // $nopol = strtoupper($this->request->getPost('nopol'));
        // $isreturn = ($this->request->getPost('isreturn'));
        // $datereturn = strtoupper($this->request->getPost('datereturn'));
        // $tujuan = ($this->request->getPost('tujuan'));
        // $jenisbarang = ($this->request->getPost('jenisbarang'));
        // $baranglain = strtoupper($this->request->getPost('baranglain'));
        $countx = $this->m_presales->q_offering_master_temp(" and trim(inputby)='$nama'")->getNumRows();

        // if ($isreturn === 'kembali' && empty($datereturn)) {
        //     return redirect()->to(base_url('sales/presales/addOffering'))
        //         ->with('error', 'Return date is required when selecting "Kembali".');
        // }

        // if ($jenisbarang === 'lainlain' && empty($baranglain)) {
        //     return redirect()->to(base_url('sales/presales/addOffering'))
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
                'phone' => $phone,
                'fax'=>$fax,
                'up'=>$up,
                'address'=>$address,
                'rolejob' => $rolejob,
                // 'datereturn' => (!empty($datereturn) ? date('Y-m-d', strtotime($datereturn)) : null),
                // 'baranglain'=>$baranglain,
                // 'docdate' => date('Y-m-d'),
                'status' => 'E',
                'description' => $description,
                'inputby' => $nama,
                'inputdate' => date('Y-m-d H:i:s'),
            );
            $builder= $this->db->table('sc_tmp.offering');
            $builder->where('docno',$docno);
            $builder->insert($info);
            return redirect()->to(base_url('sales/presales/addOffering'));
        } else {
            /*RETURN FAILED*/
            return redirect()->to(base_url('sales/presales/addOffering'));
        }

    }

    function showing_offeringtrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_presales->q_offering_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_offeringtemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_presales->q_offering_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_offering_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_presales->q_offering_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }


    public function insert_detail_offering()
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
        $builder = $this->db->table('sc_tmp.offeringdtl'); // Sesuaikan dengan tabel Anda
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

    public function insertNewOffering()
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
        $builder = $this->db->table('sc_tmp.offeringdtl');
        $insert = $builder->insert($data_insert);

        // Cek apakah berhasil insert
        if ($insert) {
            return $this->response->setJSON([
                'status' => true,
                'message' => 'Penawaran Harga successfully created!',
                'docno' => $docno
            ]);
        } else {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Failed to create Penawaran Harga. Please try again.'
            ]);
        }
    }




    public function update_detail_offering()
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
                $qty = $update['qty'] ?? 0;
                $price = $update['price'] ?? 0;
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
                $builder = $this->db->table('sc_tmp.offeringdtl');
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
        $suppliers = $this->m_presales->get_itemsales(); // Fungsi di model untuk ambil data supplier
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

    function list_t_offering_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_presales->get_t_offering_dtl_temp_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $kdBarang = trim((string) $lm->idbarang);
            $nmBarang = trim((string) $lm->nmbarang);
            $kdEsc    = htmlspecialchars($kdBarang, ENT_QUOTES, 'UTF-8');
            $nmEsc    = htmlspecialchars($nmBarang, ENT_QUOTES, 'UTF-8');

            /* Baris MULTI menyimpan nmbarang = "docno - keterangan" (sc_trx.penjualan),
               jadi kode barang tidak perlu ditulis ulang di depan nama. */
            $labelBarang = ($kdBarang !== '' && $nmBarang !== ''
                    && strncasecmp($nmBarang, $kdBarang, strlen($kdBarang)) === 0)
                ? $nmEsc
                : $kdEsc . ' <i class="fa fa-circle text-success" style="font-size:8px;"></i> ' . $nmEsc;

            $row[] = '<select disabled class="idbarang-dropdown" style="width: 100%; height: 20px!important; font-size: 12px;" data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . $kdEsc . '">' . $labelBarang . '</option>
            </select>';


            $row[] = '<select disabled class="unit-dropdown" style="width: 100%; height: 20px!important; font-size: 12px; " data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
            <option value="" disabled>-- Choose --</option>
            <option value="' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '</option>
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
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_presales->t_offering_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_presales->t_offering_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_t_offering_dtltrx(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_presales->get_t_offering_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $kdBarang = trim((string) $lm->idbarang);
            $nmBarang = trim((string) $lm->nmbarang);
            $kdEsc    = htmlspecialchars($kdBarang, ENT_QUOTES, 'UTF-8');
            $nmEsc    = htmlspecialchars($nmBarang, ENT_QUOTES, 'UTF-8');

            /* Baris MULTI menyimpan nmbarang = "docno - keterangan" (sc_trx.penjualan),
               jadi kode barang tidak perlu ditulis ulang di depan nama. */
            $labelBarang = ($kdBarang !== '' && $nmBarang !== ''
                    && strncasecmp($nmBarang, $kdBarang, strlen($kdBarang)) === 0)
                ? $nmEsc
                : $kdEsc . ' <i class="fa fa-circle text-success" style="font-size:8px;"></i> ' . $nmEsc;

            $row[] = '<select disabled class="idbarang-dropdown" style="width: 100%; height: 20px!important; font-size: 12px;" data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . $kdEsc . '">' . $labelBarang . '</option>
            </select>';


            $row[] = '<select disabled class="unit-dropdown" style="width: 100%; height: 20px!important; font-size: 12px; " data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
            <option value="" disabled>-- Choose --</option>
            <option value="' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '</option>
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
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_presales->t_offering_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_presales->t_offering_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntryOffering(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(unit, '') = ''  OR qty = '0.00' OR qty = '0' OR COALESCE(nmbarang, '') = '')";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_presales->q_offering_master_temp($param);
        $headerRowOffering = $header->getRowArray();
        $status = trim((string) ($headerRowOffering['status'] ?? ''));
        $docnoOffering = trim((string) ($headerRowOffering['docno'] ?? ''));
        $isUpdateOffering = ($docnoOffering !== '' && $this->db->table('sc_trx.offering')->where('docno', $docnoOffering)->countAllResults() > 0);
        $cek = $this->m_presales->q_offering_dtl_temp($paramdtl);
        $cek2 = $this->m_presales->q_offering_dtl_temp($paramdtl2);


        $builder = $this->db->table('sc_tmp.offering');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.S.A.2');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.S.A.2',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/sales/presales/addOffering'));
        } else {
            // Ambil dari request POST
            $brand       = strtoupper(trim($this->request->getPost('brand')));
            $size        = strtoupper(trim($this->request->getPost('size')));
            $qty         = strtoupper(trim($this->request->getPost('qty')));
            $pembayaran  = strtoupper(trim($this->request->getPost('pembayaran')));
            $pengiriman  = strtoupper(trim($this->request->getPost('pengiriman')));
            $expdateph   = trim($this->request->getPost('expdateph')); // format dd-mm-yyyy
            $ketentuan   = strtoupper(trim($this->request->getPost('ketentuan')));

            // Convert expdate ke format YYYY-MM-DD
            $expdate = null;
            if (!empty($expdateph)) {
                $expdate = date('Y-m-d', strtotime(str_replace('-', '/', $expdateph)));
            }

            // Update data header dulu sebelum set status F
            $updateHeader = [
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
                $paramerror=" and userid='$nama' and modul='I.S.A.2'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                $this->salesLog('I.S.A.2', $docnoOffering, $isUpdateOffering ? 'U' : 'I', [
                    'docno'      => $docnoOffering,
                    'brand'      => $brand,
                    'size'       => $size,
                    'qty'        => $qty,
                    'status'     => 'F',
                ]);

                return redirect()->to(base_url('/sales/presales/offering'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.S.A.2',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/sales/presales/addOffering'));
            }



        }

    }

    function deleteOffering(){
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $builder = $this->db->table('sc_trx.offering');

        // Update status menjadi 'C'
        $iupdate = array('status' => 'C');
        $builder->where('docno', $docno);
        if ($builder->update($iupdate)) {
            $this->salesLog('I.S.A.2', $docno, 'C', [
                'docno'  => trim((string) $docno),
                'status' => 'C',
            ]);

            // // Hapus data dari tabel offering dan offeringdtl sesuai docno dan status 'C'
            // $builder->where('docno', $docno); 
            // $builder->where('status', 'C');
            // $builder->delete();

            // // Menghapus data dari offeringdtl
            // $this->db->table('sc_trx.offeringdtl')
            //         ->where('docno', $docno)
            //         ->where('inputby', $nama)
            //         ->delete();

            return redirect()->to(base_url('sales/presales/offering') . '?status=success&message=Successfully data Canceled');
        } else {
            return redirect()->to(base_url('sales/presales/offering') . '?status=error&message=No updates provided or operation failed');
        }

    }


    function deleteOfferingDtl(){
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
        $builder = $this->db->table('sc_tmp.offeringdtl');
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

    function show_offering(){
        $module = 'I.S';
        $menu = 'I.S.A.3';
        $table = 'sc_trx.offering';
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $builder = $this->db->table('sc_trx.offering');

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

        $title = " Report Penawaran Harga";

        //$datajson =  base_url("manufactur/production/api_offering/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("sales/presales/api_offering/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_offering.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_offering_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama,$module,$table,$docno,$menu);
    }

    function api_offering(){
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
        $datamst = $this->m_presales->q_offering_master($param);
        $datadtl = $this->m_presales->q_offering_dtl($param);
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


    public function getRolePO()
    {
        $jobcode = trim($this->request->getGet('rolejob'));
        $codemenu = 'I.S.A.2';
        $logindate = trim($this->session->get('logindate')); // format: dd-mm-yyyy

        // Buat infix dari logindate
        $infix = '';
        if (!empty($logindate)) {
            $ts = strtotime($logindate);
            $infix = date('ym', $ts); // contoh: 2508
        }

        // Mapping prefix default
        $prefixMap = [
            'JTS'  => 'JTS-PH',
            'MSMI' => 'MSMI-PH',
            'MSMJ' => 'MSM-PH'
        ];
        $prefix = isset($prefixMap[$jobcode]) ? $prefixMap[$jobcode] : '';

        if (empty($prefix) || empty($infix)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Role/Job atau logindate tidak valid'
            ]);
        }

        // Ambil suffix terakhir dari docno di sc_trx.offering
        $builder = $this->db->table('sc_trx.offering');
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


    /*



    SECTION PROFORMA INVOICE

    SECTION PROFORMA INVOICE

    SECTION PROFORMA INVOICE

    SECTION PROFORMA INVOICE

    SECTION PROFORMA INVOICE

    SECTION PROFORMA INVOICE

    SECTION PROFORMA INVOICE

    SECTION PROFORMA INVOICE


        */



    public function proforma()
    {
        $data['title']="Invoicing";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.A.3'; $versirelease='I.S.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.A.3'";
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
        $dtl = $this->m_presales->q_proforma_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        if ($dtl->getNumRows()>0) {
            $title = "WARNING !!!";
            $urlclear = base_url('sales/presales/clearEntryProforma');
            $urlnext = base_url('sales/presales/addProforma');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        /* Otoritas menu (approval / disapprove invoice) */
        $role = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/presales/v_list_proforma',$data);
    }

    function detailProforma()
    {
        /* Penambahan Squence */
        $data['title']="Detail Proforma Invoice";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('sales/presales/performainvoice'));
        }
        $kodemenu='I.S.A.3'; $versirelease='I.S.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.S.A.3'";
        $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        if(isset($dtlerror['description'])) { $errordesc=trim($dtlerror['description']); } else { $errordesc='';  }
        if(isset($dtlerror['nomorakhir1'])) { $nomorakhir1=trim($dtlerror['nomorakhir1']); } else { $nomorakhir1='';  }
        if(isset($dtlerror['errorcode'])) { $errorcode=trim($dtlerror['errorcode']); } else { $errorcode='';  }

        if($count_err>0 and $errordesc<>''){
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
        $data['dtldata'] = $this->m_presales->q_proforma_master($param)->getRowArray();
        return $this->template->render('sales/presales/v_detail_proforma',$data);
    }

    function list_proforma(){
        $nama = trim((string) $this->session->get('nama'));
        $role = trim((string) $this->session->get('roleid'));
        $akses = $this->m_role->detail_user_akses($role, 'I.S.A.3')->getRowArray();
        $canUpdate = trim((string) ($akses['a_update'] ?? '')) === 't';
        $canApprove = trim((string) ($akses['a_approve1'] ?? '')) === 't';

        $list = $this->m_presales->get_t_front_proforma_view();
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            $canModify = $canUpdate && trim((string) $lm->inputby) === $nama;
            $statusCode = strtoupper(trim((string) ($lm->status ?? '')));
            // $row[] = '<div class="dropdown">
            //                 <button class="btn btn-primary btn-sm dropdown-toggle " style="margin:0px; color:#FFFFFF;" id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false"><i class="fa fa-bars"></i>
            //                     <span class="caret"></span></button>
            //                     <div class="dropdown-menu" role="menu">
            //                         <a style="background-color: #3badf6;"class="dropdown-item" href=' . "'" . base_url('sales/presales/performainvoice/updateProforma') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Update This proforma : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-bars"></i> Update Penawaran Harga </a>
            //                         <a style="background-color: #00ff8e;" class="dropdown-item" href=' . "'" . base_url('sales/presales/performainvoice/show_proforma') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Print This Data Detail : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-eye"></i> Print Penawaran Harga </a>
            //                         <a style="background-color: red;" class="dropdown-item" href=' . "'" . base_url('sales/presales/performainvoice/deleteProforma') . '/' . '?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . "'" . ' onclick="return confirm(' . "'" . 'Remove this proforma : ' . trim($lm->docno) . "'" . ')"><i class="fa fa-trash"></i> Delete Penawaran Harga </a>                      
            //                     </div>
            //             </div>
            // ';
            $updateBtn = '<a class="dropdown-item bg-warning" 
                href="' . base_url('sales/presales/updateProforma') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                onclick="return confirm(\'Update This proforma : ' . trim($lm->docno) . '\')">
                <i class="fa fa-edit"></i> Update Proforma Invoice 
            </a>';

            $detailBtn = '<a style="background-color: #3badf6;" class="dropdown-item" 
                href="' . base_url('sales/presales/detailProforma') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                onclick="return confirm(\'View This Detail proforma : ' . trim($lm->docno) . '\')">
                <i class="fa fa-eye"></i> Detail Proforma Invoice 
            </a>';

            $printBtn = '';
            /* Tombol cetak hanya muncul setelah invoice di-approve (A) / sudah tercetak (P) */
            if (in_array($statusCode, ['A', 'P'], true)) {
                $printBtn = '<a style="background-color: #00ff8e;" class="dropdown-item" 
                                href="' . base_url('sales/presales/show_proforma') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                                onclick="return confirm(\'Print This Data Detail : ' . trim($lm->docno) . '\')">
                                <i class="fa fa-print"></i> Print Proforma Invoice 
                            </a>';
            }

            $approveBtn = '';
            $disapproveBtn = '';

            if ($canApprove) {
                if (in_array($statusCode, ['F', 'D'], true)) {
                    $approveBtn = '<a class="dropdown-item bg-success" href="#" 
                        onclick="proformaSetStatus(\'' . htmlspecialchars(trim($lm->docno), ENT_QUOTES, 'UTF-8') . '\', \'A\'); return false;">
                        <i class="fa fa-check-circle"></i> Approve
                    </a>';
                }

                if ($statusCode === 'A') {
                    $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" 
                        onclick="proformaSetStatus(\'' . htmlspecialchars(trim($lm->docno), ENT_QUOTES, 'UTF-8') . '\', \'D\'); return false;">
                        <i class="fa fa-times-circle"></i> Disapprove
                    </a>';
                }
            }

            $deleteBtn = '<a class="dropdown-item bg-danger" 
                            href="' . base_url('sales/presales/deleteProforma') . '/?id=' . bin2hex(trim($lm->docno)) . '&docno=' . bin2hex(trim($lm->docno)) . '" 
                            onclick="return confirm(\'Cancel this proforma : ' . trim($lm->docno) . '\')">
                            <i class="fa fa-trash"></i> Cancel Proforma Invoice 
                        </a>';

            $dropdownMenu = '<div class="dropdown">
                                <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" 
                                    id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false">
                                    <i class="fa fa-bars"></i><span class="caret"></span>
                                </button>
                                <div class="dropdown-menu" role="menu">';

            $statusDesc = strtoupper(trim((string) ($lm->status_desc ?? $lm->status ?? '')));

            if (!in_array($statusDesc, ['CETAK/PRINT', 'CANCEL', 'CANCELED'], true)) {
                $actionButtons = $detailBtn . $printBtn . $approveBtn . $disapproveBtn;
                if ($canModify && in_array($statusCode, ['F', 'D'], true)) {
                    $actionButtons = $updateBtn . $printBtn . $deleteBtn . $detailBtn . $approveBtn . $disapproveBtn;
                }

                $dropdownMenu = '<div class="dropdown">
                                    <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" 
                                        id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false">
                                        <i class="fa fa-bars"></i><span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">' .
                    $actionButtons . '</div>
                                </div>';
            } else {
                // Status CETAK/PRINT: Detail + cetak ulang. CANCEL: hanya Detail.
                $canceled = in_array($statusDesc, ['CANCEL', 'CANCELED'], true);
                $dropdownMenu = '<div class="dropdown">
                                    <button class="btn btn-primary btn-sm dropdown-toggle" style="margin:0px; color:#FFFFFF;" 
                                        id="menu1" type="button" data-bs-toggle="dropdown" autocomplete="off" aria-expanded="false">
                                        <i class="fa fa-bars"></i><span class="caret"></span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">' . ($canceled ? $detailBtn : ($detailBtn . $printBtn)) . '</div>
                                </div>';
            }



            // $dropdownMenu .= $deleteBtn . '</div></div>';

            $row[] = $dropdownMenu;
            $row[] = $lm->docno;
            $row[] = !empty($lm->docdate) ? date('d-m-Y', strtotime($lm->docdate)) : '';
            $row[] = '<span style="font-weight:bold">' . $lm->rolejob . '</span>';
            $row[] = $lm->jnsinvoice;
            $row[] = $lm->nmcust;
            $row[] = $lm->address;
            // $row[] = $lm->linksteelgrade;
            $row[] = $lm->phone;
            $row[] = $lm->fax;
            // $row[] = $lm->up;

            // $row[] = $lm->status_desc ?? $lm->status;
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
                case 'APPROVED':
                    $badgeClass = 'badge-success';
                    break;
                case 'DISAPPROVED':
                    $badgeClass = 'badge-danger';
                    break;
                case 'DITARIK PO':
                    $badgeClass = 'badge-success';
                    break;
                case 'CETAK/PRINT':
                    $badgeClass = 'badge-cetak';
                    break;
                case 'CANCELED':
                    $badgeClass = 'badge-danger ';
                    break;
                default:
                    $badgeClass = 'badge-primary'; // Default (primary) jika status tidak dikenali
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
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_presales->t_front_proforma_view_count_all(),
            "recordsFiltered" => $this->m_presales->t_front_proforma_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Daftar Invoice/Proforma untuk tab "Daftar Belum Approve" (semua user).
     * Otoritas a_approve1 (kodemenu I.S.A.3) untuk checkbox approve.
     */
    function list_proforma_apprv(){
        $role = trim((string) $this->session->get('roleid'));
        $akses = $this->m_role->detail_user_akses($role, 'I.S.A.3')->getRowArray();
        $canApprove = trim((string) ($akses['a_approve1'] ?? '')) === 't';

        $list = $this->m_presales->get_t_front_proforma_apprv_view();
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;

        foreach ($list as $lm) {
            $no++;
            $row = array();

            $docno  = trim((string) ($lm->docno ?? ''));
            $docHex = bin2hex($docno);
            $st     = strtoupper(trim((string) ($lm->status ?? '')));
            $stDesc = strtoupper(trim((string) ($lm->status_desc ?? $st)));

            /* Checkbox bulk approve: hanya status FINAL USER (F) */
            $chkCell = '<div class="text-center"><input type="checkbox" disabled></div>';
            if ($canApprove && $st === 'F') {
                $chkCell = '<div class="text-center"><input type="checkbox" class="row-approve-pf"'
                    . ' value="' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '"'
                    . ' data-status="' . htmlspecialchars($st, ENT_QUOTES, 'UTF-8') . '"></div>';
            }

            $detailBtn = '<a class="dropdown-item" style="background-color:#3badf6;"
                href="' . base_url('sales/presales/detailProforma') . '/?id=' . $docHex . '&docno=' . $docHex . '"
                onclick="return confirm(\'View This Detail : ' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '\')">
                <i class="fa fa-eye"></i> Detail
            </a>';

            $approveBtn = '';
            $disapproveBtn = '';

            if ($canApprove && $st === 'F') {
                $approveBtn = '<a class="dropdown-item bg-success" href="#"
                    onclick="proformaSetStatus(\'' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '\', \'A\'); return false;">
                    <i class="fa fa-check-circle"></i> Approve
                </a>';
            }

            if ($canApprove && $st === 'A') {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#"
                    onclick="proformaSetStatus(\'' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '\', \'D\'); return false;">
                    <i class="fa fa-times-circle"></i> Disapprove
                </a>';
            }

            $menuContent = $detailBtn . $approveBtn . $disapproveBtn;

            /* Tombol cetak tersedia setelah invoice di-approve (A) / tercetak (P) */
            if (in_array($st, ['A', 'P'], true)) {
                $printBtn = '<a class="dropdown-item" style="background-color:#00ff8e;"
                    href="' . base_url('sales/presales/show_proforma') . '/?id=' . $docHex . '&docno=' . $docHex . '"
                    onclick="return confirm(\'Print : ' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '\')">
                    <i class="fa fa-print"></i> Print
                </a>';

                $menuContent = $detailBtn . $printBtn . $approveBtn . $disapproveBtn;
            }

            $dropdownMenu = '<div class="dropdown">
                <button class="btn btn-primary btn-sm dropdown-toggle" type="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa fa-bars"></i>
                </button>
                <div class="dropdown-menu">' . $menuContent . '</div>
            </div>';

            $badge = ($st === 'A') ? 'badge-success' : 'badge-info';

            $row[] = $chkCell;
            $row[] = $dropdownMenu;
            $row[] = '<span style="font-weight:bold">' . htmlspecialchars($docno, ENT_QUOTES, 'UTF-8') . '</span>';
            $row[] = !empty($lm->docdate) ? date('d-m-Y', strtotime($lm->docdate)) : '';
            $row[] = htmlspecialchars(trim((string) ($lm->jnsinvoice ?? '')), ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars(trim((string) ($lm->nmcust ?? $lm->nmcustomer ?? '')), ENT_QUOTES, 'UTF-8');
            $row[] = htmlspecialchars(trim((string) ($lm->alamatcust ?? $lm->address ?? '')), ENT_QUOTES, 'UTF-8');
            $row[] = '<span style="font-weight:bold">' . htmlspecialchars(trim((string) ($lm->rolejob ?? '')), ENT_QUOTES, 'UTF-8') . '</span>';
            $row[] = '<div class="text-end">' . number_format((float) ($lm->total ?? 0), 2, ',', '.') . '</div>';
            $row[] = '<span style="font-size:12px" class="badge ' . $badge . '">' . htmlspecialchars($stDesc) . '</span>';

            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => $this->m_presales->t_front_proforma_apprv_view_count_all(),
            "recordsFiltered" => $this->m_presales->t_front_proforma_apprv_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /**
     * Approve / Disapprove satu invoice.
     * Transisi: F (FINAL USER) / D (DISAPPROVED) -> A (APPROVED);
     *            A -> D (DISAPPROVED).
     * Otoritas: sc_mst.role_permissions.a_approve1 = 't' (kodemenu I.S.A.3).
     */
    public function updateStatusProforma()
    {
        $docno  = strtoupper(trim((string) $this->request->getPost('docno')));
        $status = strtoupper(trim((string) $this->request->getPost('status')));
        $role   = trim((string) $this->session->get('roleid'));
        $nama   = trim((string) $this->session->get('nama'));

        $akses = $this->m_role->detail_user_akses($role, 'I.S.A.3')->getRowArray();
        if (trim((string) ($akses['a_approve1'] ?? '')) !== 't') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Anda tidak berhak melakukan approval invoice (a_approve1 tidak aktif untuk role ' . $role . ').',
            ]);
        }

        if ($docno === '' || !in_array($status, ['A', 'D'], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter approval tidak valid.',
            ]);
        }

        $row = $this->db->table('sc_trx.proforma')
            ->select('docno, status')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Dokumen ' . $docno . ' tidak ditemukan.',
            ]);
        }

        $current = strtoupper(trim((string) ($row['status'] ?? '')));

        if ($status === 'A' && !in_array($current, ['F', 'D'], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Dokumen berstatus ' . ($current === '' ? '-' : $current) . ', tidak dapat di-approve.',
            ]);
        }

        if ($status === 'D' && $current !== 'A') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Dokumen berstatus ' . ($current === '' ? '-' : $current) . ', tidak dapat di-disapprove.',
            ]);
        }

        $this->db->table('sc_trx.proforma')
            ->where('docno', $docno)
            ->where('status', $current)
            ->update([
                'status'     => $status,
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s'),
            ]);

        if ($this->db->affectedRows() === 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Status gagal diubah (dokumen sudah diproses user lain).',
            ]);
        }

        $this->m_global->insertlogtrans($docno, ($status === 'A' ? 'A' : 'D'), 'I.S', 'I.S.A.3');

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Status ' . $docno . ' berhasil diubah menjadi ' . ($status === 'A' ? 'APPROVED' : 'DISAPPROVED') . '.',
        ]);
    }

    /**
     * Tandai invoice/proforma sudah dicetak.
     * Dipanggil dari tombol "Cetak / Print" pada halaman v_print_invoice.
     * Transisi: A (APPROVED) -> P (CETAK/PRINT), sekaligus isi printby/printdate.
     * Dokumen yang sudah P tetap sukses (cetak ulang, tanpa update ulang).
     */
    public function markProformaPrinted()
    {
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));
        $nama  = trim((string) $this->session->get('nama'));

        if ($docno === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor dokumen tidak valid.',
            ]);
        }

        /* Dokumen approved ada di sc_trx; sc_tmp hanya untuk draft. */
        $schema = 'sc_trx';
        $row = $this->db->table('sc_trx.proforma')
            ->select('docno, status')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        if (!$row) {
            $schema = 'sc_tmp';
            $row = $this->db->table('sc_tmp.proforma')
                ->select('docno, status')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();
        }

        if (!$row) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Dokumen ' . $docno . ' tidak ditemukan.',
            ]);
        }

        $current = strtoupper(trim((string) ($row['status'] ?? '')));

        if ($current === 'P') {
            return $this->response->setJSON([
                'success' => true,
                'status'  => 'P',
                'message' => 'Status ' . $docno . ' sudah CETAK/PRINT.',
            ]);
        }

        if ($current !== 'A') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Dokumen berstatus ' . ($current === '' ? '-' : $current)
                    . ', status CETAK/PRINT hanya dapat diubah dari APPROVED.',
            ]);
        }

        $this->db->table($schema . '.proforma')
            ->where('docno', $docno)
            ->where('status', $current)
            ->update([
                'status'     => 'P',
                'printby'    => $nama,
                'printdate'  => date('Y-m-d H:i:s'),
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s'),
            ]);

        if ($this->db->affectedRows() === 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Status gagal diubah (dokumen sudah diproses user lain).',
            ]);
        }

        $this->m_global->insertlogtrans($docno, 'P', 'I.S', 'I.S.A.3');

        return $this->response->setJSON([
            'success' => true,
            'status'  => 'P',
            'message' => 'Status ' . $docno . ' berhasil diubah menjadi CETAK/PRINT.',
        ]);
    }

    /**
     * Approve beberapa invoice sekaligus (checkbox tab "Daftar Belum Approve").
     * Otoritas: sc_mst.role_permissions.a_approve1 = 't' (kodemenu I.S.A.3).
     */
    public function approveMultiProforma()
    {
        $docnos   = $this->request->getPost('docnos');
        $statuses = $this->request->getPost('statuses');

        if (!is_array($docnos) || empty($docnos)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ada dokumen yang dipilih',
            ]);
        }

        $role = trim((string) $this->session->get('roleid'));
        $nama = trim((string) $this->session->get('nama'));

        $akses = $this->m_role->detail_user_akses($role, 'I.S.A.3')->getRowArray();
        if (trim((string) ($akses['a_approve1'] ?? '')) !== 't') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Anda tidak berhak melakukan approval invoice (a_approve1 tidak aktif untuk role ' . $role . ').',
            ]);
        }

        $approved = array();
        $failed   = array();

        foreach ($docnos as $i => $docnoRaw) {
            $docno = strtoupper(trim((string) $docnoRaw));
            if ($docno === '') {
                continue;
            }

            $expect = isset($statuses[$i]) ? strtoupper(trim((string) $statuses[$i])) : 'F';
            if ($expect === '') {
                $expect = 'F';
            }

            $row = $this->db->table('sc_trx.proforma')
                ->select('docno, status')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            if (!$row) {
                $failed[] = array('docno' => $docno, 'message' => 'Invoice ' . $docno . ' tidak ditemukan.');
                continue;
            }

            $current = strtoupper(trim((string) ($row['status'] ?? '')));

            if ($current !== $expect) {
                $failed[] = array(
                    'docno'   => $docno,
                    'message' => 'Invoice ' . $docno . ' sudah berubah status menjadi ' . ($current === '' ? '-' : $current) . '.',
                );
                continue;
            }

            if (!in_array($current, array('F', 'D'), true)) {
                $failed[] = array(
                    'docno'   => $docno,
                    'message' => 'Invoice ' . $docno . ' berstatus ' . ($current === '' ? '-' : $current) . ', tidak dapat di-approve.',
                );
                continue;
            }

            $this->db->table('sc_trx.proforma')
                ->where('docno', $docno)
                ->where('status', $expect)
                ->update(array(
                    'status'     => 'A',
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s'),
                ));

            if ($this->db->affectedRows() === 0) {
                $failed[] = array(
                    'docno'   => $docno,
                    'message' => 'Invoice ' . $docno . ' gagal di-approve (sudah diproses user lain).',
                );
                continue;
            }

            $this->m_global->insertlogtrans($docno, 'A', 'I.S', 'I.S.A.3');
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

    function clearEntryProforma()
    {
        $nama = trim((string) $this->session->get('nama'));
        $back = base_url('sales/presales/performainvoice');

        if ($nama === '') {
            return redirect()->to($back)->with('proforma_error', 'Sesi login tidak valid. Silakan login kembali.');
        }

        // Baca data temporary milik user (bisa kosong bila user belum / sudah tidak input)
        $dtl = $this->m_presales->q_proforma_master_temp(" and coalesce(trim(inputby),'')='" . $nama . "'")->getRowArray();

        if (empty($dtl) || trim((string) ($dtl['docno'] ?? '')) === '') {
            return redirect()->to($back)->with('proforma_error', 'Tidak ada data proforma yang sedang diinput.');
        }

        $docno    = trim((string) $dtl['docno']);
        $status   = strtoupper(trim((string) ($dtl['status'] ?? '')));
        $docnotmp = trim((string) ($dtl['docnotmp'] ?? ''));

        if (!in_array($status, ['E', 'I', ''], true)) {
            return redirect()->to($back)
                ->with('proforma_error', 'Status dokumen (' . $status . ') tidak dapat dibatalkan dari halaman input.');
        }

        $db      = $this->db;
        $revisi  = $this->session->get('proforma_revisi');

        $db->transStart();

        // Bila sesi ini adalah revisi dokumen sc_trx (D/F/P -> E), pulihkan status asal
        if ($docnotmp !== '') {
            $restore = '';

            if (is_array($revisi) && trim((string) ($revisi['docno'] ?? '')) === $docnotmp) {
                $restore = strtoupper(trim((string) ($revisi['status'] ?? '')));
            }

            // Fallback (penanda sesi hilang): dokumen sc_trx yang masih E dikembalikan ke DRAFT
            if ($restore === '') {
                $trx = $db->table('sc_trx.proforma')->where('docno', $docnotmp)->get()->getRowArray();

                if ($trx && strtoupper(trim((string) ($trx['status'] ?? ''))) === 'E') {
                    $restore = 'D';
                }
            }

            if (in_array($restore, ['D', 'F', 'P'], true)) {
                $db->table('sc_trx.proforma')
                    ->where('docno', $docnotmp)
                    ->update([
                        'status'     => $restore,
                        'updateby'   => $nama,
                        'updatedate' => date('Y-m-d H:i:s'),
                    ]);
            }
        }

        // Batalkan input: hapus detail lebih dulu, lalu header temporary milik user
        $db->table('sc_tmp.proformadtl')->where('docno', $docno)->where('inputby', $nama)->delete();
        $db->table('sc_tmp.proforma')->where('docno', $docno)->where('inputby', $nama)->delete();

        $db->transComplete();

        $this->session->remove('proforma_revisi');

        if ($db->transStatus() === false) {
            return redirect()->to($back)
                ->with('proforma_error', 'Data gagal dibatalkan. Periksa data lalu coba lagi.');
        }

        return redirect()->to($back)->with('proforma_success', 'Input proforma ' . $docno . ' berhasil dibatalkan.');
    }

    function addProforma()
    {
        /* Penambahan Squence */
        $data['title']="Input Invoice";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.S.A.3'; $versirelease='I.S.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.S.A.3'";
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
        $data['mst'] = $this->m_presales->q_proforma_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        $data['typeform'] = 'INPUT';
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_presales->q_proforma_master_temp($param)->getRowArray();

        // Pesan dari proses simpan header (mis. No. Jurnal kosong / customer belum dipilih)
        $flashError = session()->getFlashdata('proforma_error');
        if (!empty($flashError)) {
            $data['message'] = "<div class='alert alert-danger'>" . esc($flashError) . "</div>";
        }

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('sales/presales/v_add_proforma',$data);
    }

    // function showing_cc($id){
    //     $data = $this->m_manufacture->q_t_CC(" and idchemicalcomposition='$id'")->getRow();
    //     echo json_encode($data);
    // }

    function updateProforma()
    {
        $nama = trim($this->session->get('nama'));
        $docno = @hex2bin((string) $this->request->getGet('id'));

        if ($docno === false || $docno === '') {
            return redirect()->to(base_url('sales/presales/performainvoice'))
                ->with('proforma_error', 'Nomor dokumen tidak valid.');
        }

        [$aksesOk, $aksesMsg, $dtl] = $this->proforma_akses_update($docno);
        if (!$aksesOk) {
            return redirect()->to(base_url('sales/presales/performainvoice'))
                ->with('proforma_error', $aksesMsg);
        }

        $status = trim((string) ($dtl['status'] ?? ''));

        if (in_array($status, ['D', 'F', 'P'], true)) {
            // Simpan status asal: dipakai clearEntryProforma untuk memulihkan dokumen
            // bila user membatalkan sesi revisi (Back).
            $this->session->set('proforma_revisi', [
                'docno'  => $docno,
                'status' => $status,
            ]);

            $builder = $this->db->table('sc_trx.proforma');
            $builder->where('trim(docno)', $docno);
            $builder->update(['status' => 'E']);

            return redirect()->to(base_url('sales/presales/addProforma'));
        }

        return redirect()->to(base_url('sales/presales/performainvoice'))
            ->with('proforma_error', 'Status dokumen tidak dapat diedit.');
    }

    function saveProforma(){
        $nama = trim($this->session->get('nama'));
        $loccode = trim($this->session->get('loccode'));
        $docref = strtoupper($this->request->getPost('docref'));
        // $penerima = strtoupper($this->request->getPost('penerima'));
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));

        if ($docno === '') {
            return redirect()->to(base_url('sales/presales/addProforma'))
                ->with('proforma_error', 'No. Jurnal/Dokumen proforma belum terbentuk. Lengkapi Prefix / Infix / Suffix terlebih dahulu.');
        }

        if (trim((string) $this->request->getPost('cust')) === '') {
            return redirect()->to(base_url('sales/presales/addProforma'))
                ->with('proforma_error', 'Customer wajib dipilih sebelum memproses Proforma.');
        }
        // Tanggal Dokumen/Periode dikirim dari form dalam format dd-mm-yyyy
        $docdateRaw = trim((string) $this->request->getPost('docdate'));
        $docdate = $docdateRaw;
        if (preg_match('/^(\d{2})[-\/](\d{2})[-\/](\d{4})$/', $docdateRaw, $dm)) {
            $docdate = $dm[3] . '-' . $dm[2] . '-' . $dm[1];
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $docdateRaw, $dm)) {
            $docdate = $dm[1] . '-' . $dm[2] . '-' . $dm[3];
        } elseif ($docdateRaw === '') {
            $docdate = date('Y-m-d');
        }
        $cust = strtoupper($this->request->getPost('cust'));
        $phone = strtoupper($this->request->getPost('phone'));
        $fax = strtoupper($this->request->getPost('fax'));
        $up = strtoupper($this->request->getPost('up'));
        $rolejob = strtoupper($this->request->getPost('rolejob'));
        $address = strtoupper($this->request->getPost('address'));
        $description = strtoupper($this->request->getPost('desc'));

        $pono = strtoupper($this->request->getPost('pono'));
        $podate = $this->proformaDateOrNull($this->request->getPost('podate'));
        $jnsinvoice = strtoupper($this->request->getPost('jnsinvoice'));

        // Cabang / Job (referensi addDeliveryOrder); fallback ke cabang session
        $cabang = strtoupper(trim((string) $this->request->getPost('cabang')));
        if ($cabang === '') {
            $cabang = strtoupper(trim((string) $this->session->get('idbranchjob')));
        }
        $facrisk = strtoupper($this->request->getPost('facrisk'));
        $shipper = strtoupper($this->request->getPost('shipper'));
        $consignee = strtoupper($this->request->getPost('consignee'));
        $shippingmark = strtoupper($this->request->getPost('shippingmark'));
        $notifyparty = strtoupper($this->request->getPost('notifyparty'));
        // Tujuan / Rekanan (customer destination, trader, end user)
        $customerdestination = strtoupper(trim((string) $this->request->getPost('customerdestination')));
        $customerdestination_addr = strtoupper(trim((string) $this->request->getPost('customerdestination_addr')));
        $trader = strtoupper(trim((string) $this->request->getPost('trader')));
        $trader_addr = strtoupper(trim((string) $this->request->getPost('trader_addr')));
        $enduser = strtoupper(trim((string) $this->request->getPost('enduser')));
        $enduser_addr = strtoupper(trim((string) $this->request->getPost('enduser_addr')));
        // $paymentmethod = strtoupper($this->request->getPost('paymentmethod'));
        // $bank = strtoupper($this->request->getPost('bank'));


        // $dateout = strtoupper($this->request->getPost('dateout'));
        // $nopol = strtoupper($this->request->getPost('nopol'));
        // $isreturn = ($this->request->getPost('isreturn'));
        // $datereturn = strtoupper($this->request->getPost('datereturn'));
        // $tujuan = ($this->request->getPost('tujuan'));
        // $jenisbarang = ($this->request->getPost('jenisbarang'));
        // $baranglain = strtoupper($this->request->getPost('baranglain'));
        $countx = $this->m_presales->q_proforma_master_temp(" and trim(inputby)='$nama'")->getNumRows();

        // if ($isreturn === 'kembali' && empty($datereturn)) {
        //     return redirect()->to(base_url('sales/presales/addProforma'))
        //         ->with('error', 'Return date is required when selecting "Kembali".');
        // }

        // if ($jenisbarang === 'lainlain' && empty($baranglain)) {
        //     return redirect()->to(base_url('sales/presales/addProforma'))
        //         ->with('error', 'Other goods description is required when selecting "Lain-lain".');
        // }


        if (empty($countx)) {
            $custRow = $this->m_presales->q_customer_proforma($cust);
            $info = array (
                'docno' => $docno,
                // 'penerima' => $penerima,
                // 'doctype' => $doctype,
                // 'docdate' => date('Y-m-d'),
                'docdate' => $docdate,
                // 'dateout' => $dateout,
                'cust' => $cust,
                'nmcustomer' => trim((string) ($custRow['nmcustomer'] ?? '')),

                'pono' => $pono,
                'podate' => $podate,
                'cabang' => $cabang,
                'jnsinvoice' => $jnsinvoice,
                'facrisk' => $facrisk,
                'shipper' => $shipper,
                'consignee' => $consignee,
                'shippingmark' => $shippingmark,
                'notifyparty' => $notifyparty,
                'customerdestination' => $customerdestination,
                'customerdestination_addr' => $customerdestination_addr,
                'trader' => $trader,
                'trader_addr' => $trader_addr,
                'enduser' => $enduser,
                'enduser_addr' => $enduser_addr,
                // 'paymentmethod' => $paymentmethod,
                // 'bank' => $bank,

                'phone' => ($phone !== '' ? $phone : trim((string) ($custRow['phone'] ?? ''))),
                'fax'=>$fax,
                // 'up'=>$up,
                'address'=>$address,
                'rolejob' => $rolejob,
                // 'datereturn' => (!empty($datereturn) ? date('Y-m-d', strtotime($datereturn)) : null),
                // 'baranglain'=>$baranglain,
                // 'docdate' => date('Y-m-d'),
                'status' => 'E',
                'description' => $description,
                'inputby' => $nama,
                'inputdate' => date('Y-m-d H:i:s'),
            );
            $builder= $this->db->table('sc_tmp.proforma');
            $builder->where('docno',$docno);
            $builder->insert($info);
            $this->session->remove('proforma_revisi');
            return redirect()->to(base_url('sales/presales/addProforma'));
        } else {
            /*RETURN FAILED*/
            return redirect()->to(base_url('sales/presales/addProforma'));
        }

    }

    function showing_proformatrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno='$docno'";
        $data = $this->m_presales->q_proforma_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_proformatemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno='$docno'";
        $data = $this->m_presales->q_proforma_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_proforma_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_presales->q_proforma_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }


    public function insert_detail_proforma()
    {
        if (!$this->proforma_can_update()) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Anda tidak memiliki hak update untuk menu ini.'
            ]);
        }

        $nama = trim($this->session->get('nama'));
        $inputby = $nama;
        $inputdate = date('Y-m-d H:i:s');

        $request_body = file_get_contents('php://input');
        $data = json_decode($request_body);

        if (!isset($data->key) || $data->key !== '1203jD0j120dkjjKODNOoimdi)D(J)Jmjid0sjd0ijme09wjei0kjisdjfDSojiodksOjO') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Invalid Request Key!'
            ]);
        }

        $dataprocess = $data->body ?? null;
        $docno       = trim((string) ($dataprocess->docno ?? ''));
        $idunit      = trim((string) ($dataprocess->idunit ?? ''));
        $namabarang  = trim((string) ($dataprocess->namabarang ?? ''));
        $qty         = trim((string) ($dataprocess->qty ?? ''));
        $price       = trim((string) ($dataprocess->price ?? ''));
        $description = trim((string) ($dataprocess->description ?? ''));

        $qtyVal   = (float) str_replace(',', '', $qty);
        $priceVal = (float) str_replace(',', '', $price);
        $amountVal = round($qtyVal * $priceVal, 4);

        if ($docno === '' || $idunit === '' || $namabarang === '' || $qty === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Lengkapi No. Jurnal/Dokumen, Unit, Nama Barang, dan Qty.'
            ]);
        }

        $header = $this->db->table('sc_tmp.proforma')
            ->where('docno', $docno)
            ->where('inputby', $inputby)
            ->get()
            ->getRowArray();

        if (!$header || trim((string) ($header['status'] ?? '')) !== 'E') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Header proforma belum ada atau tidak dalam status edit.'
            ]);
        }

        $insert = $this->db->table('sc_tmp.proformadtl')->insert([
            'docno'       => $docno,
            'idbarang'    => null,
            'nmbarang'    => $namabarang,
            'unit'        => $idunit,
            'qty'         => $qtyVal,
            'harga'       => $priceVal,
            'hargasatuan' => $priceVal,
            'nilai'       => $amountVal,
            'usdmt'       => 0,
            'exchange'    => 1,
            'amount'      => $amountVal,
            'invmode'     => (strtoupper(trim((string) ($header['invmode'] ?? ''))) === 'MULTI' ? 'MULTI' : 'SINGLE'),
            'currcode'    => trim((string) ($header['currcode'] ?? '')),
            'kurs'        => (float) ($header['kurs'] ?? 1),
            'description' => $description,
            'status'      => 'E',
            'inputby'     => $inputby,
            'inputdate'   => $inputdate,
        ]);

        return $this->response->setJSON([
            'status'  => (bool) $insert,
            'message' => $insert ? 'Detail berhasil disimpan.' : 'Detail gagal disimpan.'
        ]);
    }

    public function insertNewProforma()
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
        $builder = $this->db->table('sc_tmp.proformadtl');
        $insert = $builder->insert($data_insert);

        // Cek apakah berhasil insert
        if ($insert) {
            return $this->response->setJSON([
                'status' => true,
                'message' => 'Proforma Invoice successfully created!',
                'docno' => $docno
            ]);
        } else {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Failed to create Proforma Invoice. Please try again.'
            ]);
        }
    }




    public function update_detail_proforma()
    {
        if (!$this->proforma_can_update()) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak update untuk menu ini.'
            ]);
        }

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
                $qty = $update['qty'] ?? 0;
                $price = $update['price'] ?? 0;
                $amount = $update['amount'] ?? 0;

                if ((float) $amount <= 0) {
                    $amount = round((float) $qty * (float) $price, 4);
                }
                // $exchange = $update['exchange'] ?? 0;

                // $description = strtoupper($update['description']) ?? '';

                if (empty($idurut)) {
                    continue; // Skip jika idurut kosong
                }

                // Data yang akan diupdate
                $infoupdate = [
                    'idbarang' => $idbarang,
                    'nmbarang' => $nmbarang,
                    'unit' => $idunit,
                    'qty' => $qty,
                    'harga' => $price,
                    'hargasatuan' => $price,
                    'nilai' => $amount,
                    'amount' => $amount,
                    // 'usdmt' => $usdmt,

                    // 'description' => $description,
                    'status' => 'F',
                    'updateby' => $updateby,
                    'updatedate' => $updatedate,
                ];

                // Update berdasarkan idurut dan docno = nama
                $builder = $this->db->table('sc_tmp.proformadtl');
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


    // public function get_itemsales()
    // {
    //     $suppliers = $this->m_presales->get_itemsales(); // Fungsi di model untuk ambil data supplier
    //     // Format data yang dikembalikan dalam bentuk yang sesuai dengan Select2
    //     $result = [];
    //     foreach ($suppliers as $supplier) {
    //         $result[] = [
    //             'idsupplier' => $supplier->idsupplier,
    //             'nmsupplier' => $supplier->nmsupplier,
    //             'text' => $supplier->idsupplier . ' <=> ' . $supplier->nmsupplier,
    //         ];
    //     }

    //     echo json_encode(['items' => $result]);
    // }

    function list_t_proforma_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_presales->get_t_proforma_dtl_temp_view($docno);
        $data = array();
        $no = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = (int) $lm->idurut;
            //item
            $kdBarang = trim((string) ($lm->idbarang ?? ''));
            $nmBarang = trim((string) ($lm->nmbarang ?? ''));
            $kdEsc    = htmlspecialchars($kdBarang, ENT_QUOTES, 'UTF-8');
            $nmEsc    = htmlspecialchars($nmBarang, ENT_QUOTES, 'UTF-8');

            /* Baris MULTI menyimpan nmbarang = "docno - keterangan" (sc_trx.penjualan),
               jadi kode barang tidak perlu ditulis ulang di depan nama. */
            $labelBarang = ($kdBarang !== '' && $nmBarang !== ''
                    && strncasecmp($nmBarang, $kdBarang, strlen($kdBarang)) === 0)
                ? $nmEsc
                : $kdEsc . ' <i class="fa fa-circle text-success" style="font-size:8px;"></i> ' . $nmEsc;

            $row[] = '<select disabled class="idbarang-dropdown" data-idbarang="' . $kdEsc . '" data-nmbarang="' . $nmEsc . '" style="width: 100%; height: 20px!important; font-size: 12px;" data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . $kdEsc . '">' . $labelBarang . '</option>
            </select>';


            $row[] = '<input class="form-control ratakanan jaccseparator pf-grid-qty" data-id="'.(int) $lm->idurut.'" style="margin:0px; background-color:#fff;width:100%;" type="text" id="qty_'.(int) $lm->idurut.'" name="qty_'.(int) $lm->idurut.'" value="'.number_format((float) ($lm->qty ?? 0), 2, '.', ',').'" min="0" title="Klik untuk ubah Weight">';
            $unitVal = trim((string) ($lm->unit ?? ''));
            $row[] = '<select disabled class="unit-dropdown" data-unit="' . htmlspecialchars($unitVal, ENT_QUOTES, 'UTF-8') . '" style="width: 100%; height: 20px!important; font-size: 12px; " data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
            <option value="" disabled>-- Choose --</option>
            <option value="' . htmlspecialchars($unitVal, ENT_QUOTES, 'UTF-8') . '" selected>' . htmlspecialchars($unitVal, ENT_QUOTES, 'UTF-8') . '</option>
            </select>';
            //qty

            //price
            // Price dengan Rp sejajar
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                <input class="form-control ratakanan jaccseparator pf-grid-price" 
                    data-id="'.(int) $lm->idurut.'"
                    style="margin:0px; background-color:#fff; width:100%;" 
                    type="text"  
                    id="price_'.$lm->idurut.'" 
                    name="price_'.$lm->idurut.'" 
                    value="'.number_format((float) ($lm->harga ?? 0), 2, '.', ',').'" 
                    min="0" title="Klik untuk ubah Price">
            </div>';

            //currency code (kolom baru: keterangan, berat, harga, currency)
            $row[] = '<input class="form-control pf-currency" style="margin:0px; background-color:#d6d5d5;width:100%; text-align:center; text-transform:uppercase;" type="text" id="currcode_'.$lm->idurut.'" name="currcode_'.$lm->idurut.'" value="'.htmlspecialchars(strtoupper(trim((string) ($lm->currcode ?? ''))), ENT_QUOTES, 'UTF-8').'" disabled>';

            //exchange
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                    <input class="form-control ratakanan jaccseparator amount" style="margin:0px; background-color:#d6d5d5;width: 100%;" 
                    type="text"  
                    id="amount_'.$lm->idurut.'" 
                    name="amount_'.$lm->idurut.'" 
                    value="'.number_format((float) ($lm->amount ?? 0), 3, '.', ',').'" 
                    disabled  min="0">
            </div>';
            //usdmt
            // USDMT dengan $
            // $row[] = '
            // <div style="display:flex; align-items:center;">
            //     <span style="margin-right:4px; font-size:12px;font-weight:bold">$</span>
            //     <input class="form-control ratakanan jaccseparator" 
            //         style="margin:0px; background-color:#d6d5d5; width:100%;" 
            //         type="text"  
            //         id="usdmt_'.$lm->idurut.'" 
            //         name="usdmt_'.$lm->idurut.'" 
            //         value="'.number_format($lm->usdmt, 2, ',', '.').'" 
            //         disabled min="0">
            // </div>';    

            //description
            $row[] = '<input class="form-control "   style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars((string) ($lm->description ?? ''), ENT_QUOTES, 'UTF-8') . '" disabled >';


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'] ?? 1,
            "recordsTotal" => $this->m_presales->t_proforma_dtl_temp_view_count_all($docno),
            "recordsFiltered" => $this->m_presales->t_proforma_dtl_temp_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_t_proforma_dtltrx(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_presales->get_t_proforma_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $kdBarang = trim((string) $lm->idbarang);
            $nmBarang = trim((string) $lm->nmbarang);
            $kdEsc    = htmlspecialchars($kdBarang, ENT_QUOTES, 'UTF-8');
            $nmEsc    = htmlspecialchars($nmBarang, ENT_QUOTES, 'UTF-8');

            /* Baris MULTI menyimpan nmbarang = "docno - keterangan" (sc_trx.penjualan),
               jadi kode barang tidak perlu ditulis ulang di depan nama. */
            $labelBarang = ($kdBarang !== '' && $nmBarang !== ''
                    && strncasecmp($nmBarang, $kdBarang, strlen($kdBarang)) === 0)
                ? $nmEsc
                : $kdEsc . ' <i class="fa fa-circle text-success" style="font-size:8px;"></i> ' . $nmEsc;

            $row[] = '<select disabled class="idbarang-dropdown" style="width: 100%; height: 20px!important; font-size: 12px;" data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
                <option value="" disabled>-- Choose --</option>
                <option value="' . $kdEsc . '">' . $labelBarang . '</option>
            </select>';


            $row[] = '<input class="form-control ratakanan jaccseparator" style="margin:0px; background-color:#d6d5d5;width: 100%;" type="text" id="qty_'.$lm->idurut.'" name="qty_'.$lm->idurut.'" value="'.number_format($lm->qty, 2, '.', ',').'" disabled  min="0">';
            $row[] = '<select disabled class="unit-dropdown" style="width: 100%; height: 20px!important; font-size: 12px; " data-id="' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '">
            <option value="" disabled>-- Choose --</option>
            <option value="' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($lm->unit, ENT_QUOTES, 'UTF-8') . '</option>
            </select>';
            //qty

            //price
            // Price dengan Rp sejajar
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                <input class="form-control ratakanan jaccseparator" 
                    style="margin:0px; background-color:#d6d5d5; width:100%;" 
                    type="text"  
                    id="price_'.$lm->idurut.'" 
                    name="price_'.$lm->idurut.'" 
                    value="'.number_format((float) ($lm->harga ?? 0), 2, '.', ',').'" 
                    disabled min="0">
            </div>';

            //exchange
            $row[] = '
            <div style="display:flex; align-items:center;">
                <span style="margin-right:4px; font-size:12px;font-weight:bold">Rp</span>
                    <input class="form-control ratakanan jaccseparator amount" style="margin:0px; background-color:#d6d5d5;width: 100%;" 
                    type="text"  
                    id="amount_'.$lm->idurut.'" 
                    name="amount_'.$lm->idurut.'" 
                    value="'.number_format($lm->amount, 3, '.', ',').'" 
                    disabled  min="0">
            </div>';
            //usdmt
            // USDMT dengan $
            // $row[] = '
            // <div style="display:flex; align-items:center;">
            //     <span style="margin-right:4px; font-size:12px;font-weight:bold">$</span>
            //     <input class="form-control ratakanan jaccseparator" 
            //         style="margin:0px; background-color:#d6d5d5; width:100%;" 
            //         type="text"  
            //         id="usdmt_'.$lm->idurut.'" 
            //         name="usdmt_'.$lm->idurut.'" 
            //         value="'.number_format($lm->usdmt, 2, ',', '.').'" 
            //         disabled min="0">
            // </div>';    

            //description
            $row[] = '<input class="form-control "   style="text-transform: uppercase;margin:0px; background-color:#d6d5d5;width: 100%" type="text" id="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" name="description_' . htmlspecialchars($lm->idurut, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars($lm->description, ENT_QUOTES, 'UTF-8') . '" disabled >';


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_presales->t_proforma_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_presales->t_proforma_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function finalEntryProforma(){
        if (!$this->proforma_can_update()) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak update untuk menu ini.',
                'redirect' => base_url('/sales/presales/performainvoice'),
            ]);
        }

        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama' AND (COALESCE(unit, '') = ''  OR qty = '0.00' OR qty = '0' OR COALESCE(nmbarang, '') = '')";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_presales->q_proforma_master_temp($param);
        $headerRow = $header->getRowArray();
        $status = trim((string) ($headerRow['status'] ?? ''));
        $proformaDocno = trim((string) ($headerRow['docno'] ?? ''));
        $jnsinvoice = strtoupper(trim((string) ($headerRow['jnsinvoice'] ?? '')));
        $docnopjo = trim((string) ($headerRow['docnopjo'] ?? ''));

        $cek = $this->m_presales->q_proforma_dtl_temp($paramdtl);
        $cek2 = $this->m_presales->q_proforma_dtl_temp($paramdtl2);

        if ($status !== 'E' || $proformaDocno === '') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Header proforma tidak ditemukan atau tidak dalam status edit (E).',
                'redirect' => base_url('/sales/presales/addProforma'),
            ]);
        }

        if ($jnsinvoice === 'INVOICE') {
            if ($docnopjo === '') {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'INVOICE wajib menarik PJO yang sudah memiliki jurnal POSTED.',
                    'redirect' => base_url('/sales/presales/addProforma'),
                ]);
            }

            $pjoCheck = $this->m_presales->q_penjualan_proforma_header($docnopjo);
            if (!$pjoCheck) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'PJO ' . $docnopjo . ' tidak valid atau jurnal SALESX belum POSTED.',
                    'redirect' => base_url('/sales/presales/addProforma'),
                ]);
            }
        }

        $detailRows = $this->db->table('sc_tmp.proformadtl')
            ->where('docno', $proformaDocno)
            ->where('inputby', $nama)
            ->get()
            ->getResultArray();

        $totals = $this->proforma_hitung_totals(
            $headerRow,
            $detailRows,
            $docnopjo !== ''
        );


        $builder = $this->db->table('sc_tmp.proforma');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.S.A.3');
        $builder_trxerror->delete();


        if (($status==='E' and $cek->getNumRows() > 0) or ($cek2->getNumRows() <= '0'))
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.S.A.3',
            );
            $builder_trxerror->insert($infotrxerror);

            // return redirect()->to(base_url('/sales/presales/addProforma'));
            return $this->response->setJSON([
                'status' => 'error',
                'redirect' => base_url('/sales/presales/addProforma')
            ]);
        } else {
            // Ambil dari request POST
            // $brand       = strtoupper(trim($this->request->getPost('brand')));
            // $size        = strtoupper(trim($this->request->getPost('size')));
            // $qty         = strtoupper(trim($this->request->getPost('qty')));
            // $pembayaran  = strtoupper(trim($this->request->getPost('pembayaran')));
            // $pengiriman  = strtoupper(trim($this->request->getPost('pengiriman')));
            // $expdateph   = trim($this->request->getPost('expdateph')); // format dd-mm-yyyy
            // $ketentuan   = strtoupper(trim($this->request->getPost('ketentuan')));

            $downpayment = str_replace(',', '', strtoupper(trim($this->request->getPost('downpayment'))));
            $pph22       = str_replace(',', '', strtoupper(trim($this->request->getPost('pph22'))));

            $totals = $this->proforma_hitung_totals(
                array_merge($headerRow, [
                    'downpayment' => (float) $downpayment,
                    'pph22'       => (float) $pph22,
                ]),
                $detailRows,
                $docnopjo !== ''
            );


            $bank         = strtoupper(trim($this->request->getPost('bank')));
            $nmbank         = strtoupper(trim($this->request->getPost('nmbank')));
            $alamatbank         = strtoupper(trim($this->request->getPost('alamatbank')));
            $accname         = strtoupper(trim($this->request->getPost('accname')));
            $accno         = strtoupper(trim($this->request->getPost('accno')));
            $swiftcode         = strtoupper(trim($this->request->getPost('swiftcode')));
            $desc         = strtoupper(trim($this->request->getPost('desc')));


            // Convert expdate ke format YYYY-MM-DD
            // $expdate = null;
            // if (!empty($expdateph)) {
            //     $expdate = date('Y-m-d', strtotime(str_replace('-', '/', $expdateph)));
            // }

            // Update data header dulu sebelum set status F
            $updateHeader = [
                // 'brand'      => $brand,
                // 'size'       => $size,
                // 'qty'        => $qty,
                // 'pembayaran' => $pembayaran,
                // 'pengiriman' => $pengiriman,
                // 'expdate'    => $expdate,
                // 'ketentuan'  => $ketentuan,

                'grosssales'  => $totals['grosssales'],
                'downpayment' => (float) $downpayment,
                'netsales'    => $totals['netsales'],
                'taxbasis'    => $totals['taxbasis'],
                'vat'         => $totals['vat'],
                'pph22'       => $totals['pph22'],
                'ttlprice'    => $totals['ttlprice'],
                'dpp'         => $totals['grosssales'],
                'jumlahpajak' => $totals['vat'],
                'total'       => $totals['ttlprice'],
                'docnotmp'    => $proformaDocno,

                'description'       => $desc,

                'bank'         => $bank,
                'nmbank'      => $nmbank,
                'alamatbank'      => $alamatbank,
                'accno'      => $accno,
                'accname'      => $accname,
                'swiftcode'      => $swiftcode,

            ];

            // Tujuan / Rekanan: hanya diupdate jika form mengirim penanda tujuan_sync
            // (mencegah nilai lama terhapus saat JS versi lama masih ter-cache browser)
            if ((string) $this->request->getPost('tujuan_sync') === '1') {
                $postAll = $this->request->getPost();
                foreach ([
                    'customerdestination',
                    'customerdestination_addr',
                    'trader',
                    'trader_addr',
                    'enduser',
                    'enduser_addr',
                ] as $fieldTujuan) {
                    if (array_key_exists($fieldTujuan, $postAll)) {
                        $updateHeader[$fieldTujuan] = strtoupper(trim((string) $postAll[$fieldTujuan]));
                    }
                }
            }

            $builder->where('docno', $proformaDocno);
            $builder->where('inputby', $nama);
            $builder->update($updateHeader);

            // Tentukan aksi log: dokumen sudah ada di sc_trx => UPDATE
            $proformaIsUpdate = ($this->db->table('sc_trx.proforma')
                ->where('docno', $proformaDocno)
                ->countAllResults() > 0);

            $info = array(
                'status' => 'F'
            );
            $builder->where('docno', $proformaDocno);
            $builder->where('inputby',$nama);
            if ($builder->update($info)) {
                $paramerror=" and userid='$nama' and modul='I.S.A.3'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));

                // return redirect()->to(base_url('/sales/presales/performainvoice'));
                $this->session->remove('proforma_revisi');

                /* =============================================================
                 * INVOICE / PROFORMA FINAL (APPROVED) → PENJUALAN CETAK/PRINT
                 * Penjualan yang ditarik ke dokumen ini (dari header maupun
                 * detail tarikan) diubah statusnya menjadi 'P' (CETAK/PRINT).
                 * Tujuannya: setelah approve dari menu invoicing, status
                 * Penjualan tidak kembali menjadi APPROVED.
                 * ============================================================= */
                $pjoRefs = [];
                if ($docnopjo !== '') {
                    $pjoRefs[strtoupper(trim($docnopjo))] = true;
                }

                foreach ($detailRows as $dRow) {
                    $refPjo = strtoupper(trim((string) ($dRow['docnopjo'] ?? '')));

                    if ($refPjo !== '') {
                        $pjoRefs[$refPjo] = true;
                    }
                }

                foreach (array_keys($pjoRefs) as $pjoDoc) {
                    $this->db->table('sc_trx.penjualan')
                        ->where('docno', $pjoDoc)
                        ->whereIn('status', ['A', 'F'])
                        ->update([
                            'status'     => 'P',
                            'updateby'   => $nama,
                            'updatedate' => date('Y-m-d H:i:s'),
                        ]);

                    if ($this->db->affectedRows() > 0) {
                        $this->salesLog('I.S.B.4', $pjoDoc, 'P', [
                            'status'   => 'P',
                            'source'   => 'PROFORMA',
                            'proforma' => $proformaDocno,
                        ]);
                    }
                }

                $this->salesLog('I.S.A.3', $proformaDocno, $proformaIsUpdate ? 'U' : 'I', [
                    'docno'      => $proformaDocno,
                    'jnsinvoice' => $jnsinvoice,
                    'docnopjo'   => $docnopjo,
                    'ttlprice'   => $totals['ttlprice'] ?? 0,
                    'status'     => 'F',
                ]);

                return $this->response->setJSON([
                    'status'      => 'success',
                    'message'     => 'Proforma/Invoice berhasil difinalkan.',
                    'docno'       => $proformaDocno,
                    'preview_url' => $this->proforma_preview_url($proformaDocno),
                    'redirect'    => base_url('/sales/presales/performainvoice')
                ]);
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.S.A.3',
                );
                $builder_trxerror->insert($infotrxerror);
                // return redirect()->to(base_url('/sales/presales/addProforma'));
                return $this->response->setJSON([
                    'status' => 'error',
                    'redirect' => base_url('/sales/presales/addProforma')
                ]);
            }



        }

    }

    function deleteProforma(){
        $docno = @hex2bin((string) $this->request->getGet('id'));

        if ($docno === false || $docno === '') {
            return redirect()->to(base_url('sales/presales/performainvoice'))
                ->with('proforma_error', 'Nomor dokumen tidak valid.');
        }

        [$aksesOk, $aksesMsg] = $this->proforma_akses_update($docno);
        if (!$aksesOk) {
            return redirect()->to(base_url('sales/presales/performainvoice'))
                ->with('proforma_error', $aksesMsg);
        }

        $builder = $this->db->table('sc_trx.proforma');
        $builder->where('docno', $docno);
        $builder->update(['status' => 'C']);

        $this->salesLog('I.S.A.3', $docno, 'C', [
            'docno'  => trim((string) $docno),
            'status' => 'C',
        ]);

        return redirect()->to(base_url('sales/presales/performainvoice'))
            ->with('proforma_success', 'Dokumen proforma berhasil dibatalkan.');
    }


    function deleteProformaDtl(){
        $id = $this->request->getPost('id'); // Ambil array ID
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getPost('docno'); // Ambil docno yang dikirim dari AJAX

        if (empty($id) || empty($docno)) {
            echo json_encode(['status' => false, 'messages' => 'Missing Parameters']);
            return;
        }

        if (!$this->proforma_can_update()) {
            echo json_encode(['status' => false, 'messages' => 'Anda tidak memiliki hak update.']);
            return;
        }

        $header = $this->db->table('sc_tmp.proforma')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if (!$header || trim((string) ($header['status'] ?? '')) !== 'E') {
            echo json_encode(['status' => false, 'messages' => 'Dokumen bukan milik Anda atau tidak dalam status edit.']);
            return;
        }


        // $idurut = $id[0];
        $iupdate = array(
            'status' => 'C',
        );
        $builder = $this->db->table('sc_tmp.proformadtl');
        $builder->where('inputby',$nama);
        $builder->where('docno',$docno);
        $builder->whereIn('idurut',$id);

        if ($builder->update($iupdate)) {
            $builder->where('docno',$docno);
            $builder->where('inputby',$nama);
            $builder->whereIn('idurut',$id);
            $builder->where('status','C');

            $builder->delete();

            /* Detail kosong → lepaskan referensi sumber PJO pada header supaya
               Penjualan bisa ditarik kembali dan customer boleh dipilih ulang. */
            $sisaRow = $this->db->query(
                "SELECT COUNT(*) AS n FROM sc_tmp.proformadtl
                  WHERE BTRIM(docno) = BTRIM(?) AND BTRIM(inputby) = BTRIM(?)",
                [$docno, $nama]
            )->getRowArray();
            $sisa = (int) ($sisaRow['n'] ?? 0);

            if ($sisa === 0) {
                $this->db->table('sc_tmp.proforma')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update([
                        'docnopjo'                 => null,
                        'docnoso'                  => null,
                        'docnodo'                  => null,
                        'pono'                     => null,
                        'podate'                   => null,
                        'jurnalno'                 => null,
                        'invmode'                  => null,
                        'customerdestination'      => null,
                        'customerdestination_addr' => null,
                        'trader'                   => null,
                        'trader_addr'              => null,
                        'enduser'                  => null,
                        'enduser_addr'             => null,
                        'grosssales'               => 0,
                        'netsales'                 => 0,
                        'taxbasis'                 => 0,
                        'vat'                      => 0,
                        'ttlprice'                 => 0,
                        'dpp'                      => 0,
                        'jumlahpajak'              => 0,
                        'total'                    => 0,
                        'updateby'                 => $nama,
                        'updatedate'               => date('Y-m-d H:i:s'),
                    ]);
            }

            $getResult = array(
                'status'       => true,
                'messages'     => 'Data Deleting'.' Code: ',
                'detail_empty' => ($sisa === 0),
            );
            echo json_encode($getResult);
        } else {
            $getResult = array('status' => false, 'messages' => 'Data Fail, Try Again');
            echo json_encode($getResult);
        }

    }

    /**
     * Daftar PJO/Penjualan untuk dropdown Proforma/Invoice.
     * Hanya PJO status F + jurnal SALESX POSTED.
     */
    public function list_penjualan_proforma()
    {
        /* Daftar Penjualan untuk proforma tidak dibatasi cabang / job proforma:
           Penjualan dari cabang mana pun tetap muncul & bisa ditarik. */
        $customer = trim((string) ($this->request->getPost('_customer_')
            ?? $this->request->getPost('cust')
            ?? ''));
        $search   = trim((string) $this->request->getPost('_search_'));

        $items = $this->m_presales->q_list_penjualan_proforma('', $customer, $search);

        return $this->response->setJSON([
            'total_count'           => count($items),
            'items'                 => $items,
            'incomplete_getResults' => false,
        ]);
    }

    /**
     * Tarik header + detail PJO ke header/detail proforma temporary.
     */
    public function pull_penjualan_proforma()
    {
        if (!$this->proforma_can_update()) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Anda tidak memiliki hak update untuk menu ini.',
            ]);
        }

        $nama     = trim((string) $this->session->get('nama'));
        $docno    = strtoupper(trim((string) $this->request->getPost('docno')));
        $docnopjo = strtoupper(trim((string) $this->request->getPost('docnopjo')));

        if ($docno === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'No. Jurnal/Dokumen proforma belum terisi.',
            ]);
        }

        if ($docnopjo === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Pilih No. PJO/Penjualan terlebih dahulu.',
            ]);
        }

        $header = $this->db->table('sc_tmp.proforma')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if (!$header) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Header proforma belum tersimpan. Klik Proses terlebih dahulu.',
            ]);
        }

        if (trim((string) $header['status']) !== 'E') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Proforma tidak dalam status edit (E).',
            ]);
        }

        $pjo = $this->m_presales->q_penjualan_proforma_header($docnopjo);

        if (!$pjo) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'PJO tidak ditemukan, belum FINAL, atau jurnal SALESX belum POSTED.',
            ]);
        }

        $jnsinvoice = strtoupper(trim((string) ($header['jnsinvoice'] ?? 'PROFORMA')));
        $custHeader = strtoupper(trim((string) ($header['cust'] ?? '')));
        $custPjo    = strtoupper(trim((string) ($pjo['kdcustomer'] ?? '')));

        if ($custHeader !== '' && $custPjo !== '' && $custHeader !== $custPjo) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Customer proforma tidak sama dengan customer PJO.',
            ]);
        }

        if ($jnsinvoice === 'INVOICE') {
            $used = $this->m_presales->q_proforma_by_pjo($docnopjo, 'INVOICE');
            if ($used && strtoupper(trim((string) $used['docno'])) !== $docno) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'PJO ' . $docnopjo . ' sudah dipakai INVOICE aktif: ' . trim((string) $used['docno']),
                ]);
            }
        }

        $rows = $this->m_presales->q_penjualan_proforma_dtl($docnopjo);
        if (empty($rows)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'PJO tidak memiliki detail item.',
            ]);
        }

        $details = [];
        foreach ($rows as $row) {
            $details[] = [
                'idurutpjo'     => (int) $row->idurut,
                'idbarang'      => trim((string) $row->idbarang),
                'nmbarang'      => trim((string) $row->nmbarang),
                'unit'          => trim((string) $row->unit),
                'qty'           => (float) $row->qty,
                'price'         => (float) $row->harga,
                'amount'        => (float) $row->nilai,
                'discount'      => (float) $row->multidisc,
                'nilaikonversi' => (float) $row->nilaikonversi,
                'nilaipajak'    => (float) $row->nilaipajak,
                'idtax'         => trim((string) $row->idtax),
                'idgudang'      => trim((string) $row->idgudang),
                'idspec'        => (strtoupper(trim((string) $row->idspec)) === 'NULL'
                    ? ''
                    : trim((string) $row->idspec)),
                'description'   => (string) ($row->description ?? ''),
            ];
        }

        $headerForCalc = array_merge($header, [
            'dpp'         => (float) $pjo['dpp'],
            'jumlahpajak' => (float) $pjo['jumlahpajak'],
            'downpayment' => (float) ($header['downpayment'] ?? 0),
            'pph22'       => (float) ($header['pph22'] ?? 0),
        ]);
        $totals = $this->proforma_hitung_totals($headerForCalc, $details, true);

        $db = $this->db;
        $db->transStart();

        $db->table('sc_tmp.proforma')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
                'docnopjo'    => $docnopjo,
                'invmode'     => 'SINGLE',
                'jurnalno'    => trim((string) $pjo['jurnalno']),
                'cust'        => $custPjo,
                'nmcustomer'  => trim((string) $pjo['nmcustomer']),
                'address'     => (string) ($pjo['address'] ?? ''),
                'phone'       => (string) ($pjo['phone'] ?? ''),
                'fax'         => (string) ($pjo['fax'] ?? ''),
                'pono'        => $docnopjo,
                'podate'      => $this->proformaDateOrNull($pjo['docdate'] ?? ''),
                'idtax'       => trim((string) ($pjo['idtax'] ?? '')),
                'isinclusive' => trim((string) ($pjo['isinclusive'] ?? '')),
                'currcode'    => trim((string) ($pjo['currcode'] ?? '')),
                'kurs'        => (float) ($pjo['kurs'] ?? 1),
                'dpp'         => (float) $pjo['dpp'],
                'jumlahpajak' => (float) $pjo['jumlahpajak'],
                'total'       => (float) $pjo['total'],
                'grosssales'  => $totals['grosssales'],
                'netsales'    => $totals['netsales'],
                'taxbasis'    => $totals['taxbasis'],
                'vat'         => $totals['vat'],
                'pph22'       => $totals['pph22'],
                'ttlprice'    => $totals['ttlprice'],
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s'),
            ]);

        $db->table('sc_tmp.proformadtl')
            ->where('docno', $docno)
            ->delete();

        foreach ($details as $detail) {
            $db->table('sc_tmp.proformadtl')->insert([
                'docno'         => $docno,
                'idbarang'      => $detail['idbarang'],
                'nmbarang'      => $detail['nmbarang'],
                'unit'          => $detail['unit'],
                'qty'           => $detail['qty'],
                'harga'         => $detail['price'],
                'hargasatuan'   => $detail['price'],
                'nilai'         => $detail['amount'],
                'usdmt'         => 0,
                'exchange'      => 1,
                'amount'        => $detail['amount'],
                'invmode'       => 'SINGLE',
                'currcode'      => trim((string) ($pjo['currcode'] ?? '')),
                'kurs'          => (float) ($pjo['kurs'] ?? 1),
                'description'   => $detail['description'],
                'status'        => 'E',
                'inputby'       => $nama,
                'inputdate'     => date('Y-m-d H:i:s'),
                'docnopjo'      => $docnopjo,
                'idurutpjo'     => $detail['idurutpjo'],
                'idtax'         => $detail['idtax'],
                'idgudang'      => $detail['idgudang'],
                'idspec'        => $detail['idspec'],
                'nilaikonversi' => $detail['nilaikonversi'],
                'nilaipajak'    => $detail['nilaipajak'],
                'discount'      => $detail['discount'],
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Gagal menarik PJO. Periksa data lalu coba lagi.',
            ]);
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'PJO ' . $docnopjo . ' berhasil ditarik.',
            'header'  => [
                'docno'      => $docno,
                'docnopjo'   => $docnopjo,
                'jurnalno'   => trim((string) $pjo['jurnalno']),
                'cust'       => $custPjo,
                'nmcustomer' => trim((string) $pjo['nmcustomer']),
                'address'    => (string) ($pjo['address'] ?? ''),
                'phone'      => (string) ($pjo['phone'] ?? ''),
                'fax'        => (string) ($pjo['fax'] ?? ''),
                'pono'       => $docnopjo,
                'podate'     => (string) ($pjo['docdate'] ?? ''),
            ],
            'totals'  => $totals,
            'details' => $details,
        ]);
    }

    /* =====================================================================
     * PROFORMA (addProforma) — INLINE DETAIL, TARIK DATA PENJUALAN, DRAFT
     * ---------------------------------------------------------------------
     * Semua fungsi di bawah khusus halaman sales/presales/addProforma.
     * Tidak mengubah alur final entry yang sudah ada.
     * ===================================================================== */

    /**
     * Normalisasi nilai tanggal untuk kolom DATE PostgreSQL.
     * String kosong / format tidak dikenal -> NULL (PostgreSQL menolak '' untuk tipe date).
     */
    private function proformaDateOrNull($value): ?string
    {
        $v = trim((string) $value);

        if ($v === '') {
            return null;
        }

        if (preg_match('/^(\d{2})[-\/](\d{2})[-\/](\d{4})$/', $v, $m)) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }

        return null;
    }

    /** Konversi angka terformat (1.234,56 / 1,234.56) ke float. */
    private function proformaToNumber($value): float
    {
        $s = trim((string) $value);
        if ($s === '') {
            return 0.0;
        }

        $s = str_replace(' ', '', $s);

        if (strpos($s, ',') !== false && strpos($s, '.') !== false) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (strpos($s, ',') !== false) {
            $s = str_replace(',', '.', $s);
        }

        $s = preg_replace('/[^0-9\.\-]/', '', $s);

        return (float) $s;
    }

    /** Header temporary proforma milik user. */
    private function proformaTmpHeader(string $docno, string $nama)
    {
        return $this->db->table('sc_tmp.proforma')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();
    }

    /** Detail temporary proforma milik user. */
    private function proformaTmpDetails(string $docno, string $nama): array
    {
        return $this->db->table('sc_tmp.proformadtl')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->orderBy('idurut', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** Hitung & simpan total ringkasan proforma (gross, net, vat, pph22, total). */
    private function proformaApplyTotals(array $header, array $details): array
    {
        $fromPjo = trim((string) ($header['docnopjo'] ?? '')) !== '';
        $totals  = $this->proforma_hitung_totals($header, $details, $fromPjo);

        $this->db->table('sc_tmp.proforma')
            ->where('docno', $header['docno'])
            ->where('inputby', $header['inputby'])
            ->update([
                'grosssales'  => $totals['grosssales'],
                'netsales'    => $totals['netsales'],
                'taxbasis'    => $totals['taxbasis'],
                'vat'         => $totals['vat'],
                'pph22'       => $totals['pph22'],
                'ttlprice'    => $totals['ttlprice'],
                /* DPP header = gross (dasar pengenaan pajak Penjualan),
                   jumlahpajak = PPN, total = grand total. */
                'dpp'         => $totals['grosssales'],
                'jumlahpajak' => $totals['vat'],
                'total'       => $totals['ttlprice'],
                'updateby'    => $header['inputby'],
                'updatedate'  => date('Y-m-d H:i:s'),
            ]);

        return $totals;
    }

    /** Simpan satu baris detail (insert bila idurut = 0, update bila > 0). */
    public function proformaSaveRow()
    {
        if (!$this->proforma_can_update()) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Anda tidak memiliki hak update untuk menu ini.',
            ]);
        }

        $nama   = trim((string) $this->session->get('nama'));
        $docno  = strtoupper(trim((string) $this->request->getPost('docno')));
        $idurut = (int) $this->request->getPost('idurut');

        if ($docno === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'No. Jurnal/Dokumen belum terbentuk. Klik Proses terlebih dahulu.',
            ]);
        }

        $header = $this->proformaTmpHeader($docno, $nama);
        if (!$header || trim((string) ($header['status'] ?? '')) !== 'E') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Header proforma belum ada atau tidak dalam status edit (E).',
            ]);
        }

        $idbarang    = strtoupper(trim((string) $this->request->getPost('idbarang')));
        $nmbarang    = strtoupper(trim((string) $this->request->getPost('nmbarang')));
        $unit        = strtoupper(trim((string) $this->request->getPost('unit')));
        $description = strtoupper(trim((string) $this->request->getPost('description')));
        $qty         = $this->proformaToNumber($this->request->getPost('qty'));
        $price       = $this->proformaToNumber($this->request->getPost('price'));

        // Simpan DP / PPh22 terbaru dari header (dipakai perhitungan total)
        if ($this->request->getPost('downpayment') !== null || $this->request->getPost('pph22') !== null) {
            $upd = [];

            if ($this->request->getPost('downpayment') !== null) {
                $upd['downpayment'] = $this->proformaToNumber($this->request->getPost('downpayment'));
            }

            if ($this->request->getPost('pph22') !== null) {
                $upd['pph22'] = $this->proformaToNumber($this->request->getPost('pph22'));
            }

            if (!empty($upd)) {
                $this->db->table('sc_tmp.proforma')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($upd);

                $header = $this->proformaTmpHeader($docno, $nama);
            }
        }

        if ($nmbarang === '') {
            return $this->response->setJSON(['status' => false, 'message' => 'Nama Barang wajib diisi.']);
        }

        if ($unit === '') {
            return $this->response->setJSON(['status' => false, 'message' => 'Unit/Satuan wajib dipilih.']);
        }

        if ($qty <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'Qty (Weight) harus lebih besar dari 0.']);
        }

        $currcode    = strtoupper(trim((string) $this->request->getPost('currcode')));

        if (!preg_match('/^[A-Z]{3}$/', $currcode)) {
            $currcode = strtoupper(trim((string) ($header['currcode'] ?? '')));
        }

        if ($currcode === '') {
            $currcode = 'IDR';
        }

        $amount = round($qty * $price, 4);

        // Kolom detail mengikuti skema sc_tmp.proformadtl (tidak ada kolom "price"):
        // harga / hargasatuan = harga satuan, nilai / amount = qty * harga.
        $dataRow = [
            'idbarang'    => $idbarang,
            'nmbarang'    => $nmbarang,
            'unit'        => $unit,
            'qty'         => $qty,
            'harga'       => $price,
            'hargasatuan' => $price,
            'nilai'       => $amount,
            'amount'      => $amount,
            'invmode'     => (strtoupper(trim((string) ($header['invmode'] ?? ''))) === 'MULTI' ? 'MULTI' : 'SINGLE'),
            'currcode'    => $currcode,
            'kurs'        => (float) ($header['kurs'] ?? 1),
            'description' => $description,
        ];

        $idgudang = strtoupper(trim((string) $this->request->getPost('idgudang')));
        $idspec   = strtoupper(trim((string) $this->request->getPost('idspec')));
        $idtax    = strtoupper(trim((string) $this->request->getPost('idtax')));

        if ($idgudang !== '') {
            $dataRow['idgudang'] = $idgudang;
        }

        if ($idspec !== '') {
            $dataRow['idspec'] = $idspec;
        }

        if ($idtax !== '') {
            $dataRow['idtax'] = $idtax;
        }

        if ($idurut > 0) {
            $exists = $this->db->table('sc_tmp.proformadtl')
                ->where('idurut', $idurut)
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->countAllResults();

            if (!$exists) {
                return $this->response->setJSON(['status' => false, 'message' => 'Baris detail tidak ditemukan.']);
            }

            $dataRow['updateby']   = $nama;
            $dataRow['updatedate'] = date('Y-m-d H:i:s');

            $this->db->table('sc_tmp.proformadtl')
                ->where('idurut', $idurut)
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->update($dataRow);
        } else {
            $dataRow['docno']     = $docno;
            $dataRow['status']    = 'E';
            $dataRow['inputby']   = $nama;
            $dataRow['inputdate'] = date('Y-m-d H:i:s');

            $this->db->table('sc_tmp.proformadtl')->insert($dataRow);
            $idurut = (int) $this->db->insertID();
        }

        $totals = $this->proformaApplyTotals($header, $this->proformaTmpDetails($docno, $nama));

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Detail berhasil disimpan.',
            'idurut'  => $idurut,
            'amount'  => $amount,
            'totals'  => $totals,
        ]);
    }

    /** Daftar Penjualan (PJO) FINAL + jurnal SALESX POSTED untuk modal Tarik Data. */
    public function proformaListPjo()
    {
        /* Cabang / Job proforma TIDAK membatasi daftar Penjualan.
           Penjualan dari cabang / job mana pun tetap bisa ditarik ke proforma
           (customer tetap harus sama, divalidasi saat proses tarik). */
        $customer = strtoupper(trim((string) $this->request->getPost('cust')));
        $search   = trim((string) $this->request->getPost('search'));

        $items = $this->m_presales->q_list_penjualan_proforma('', $customer, $search);

        return $this->response->setJSON([
            'status' => true,
            'rows'   => $items,
        ]);
    }

    /** Detail satu Penjualan (parent-child modal Tarik Data) + flag sudah ditarik. */
    public function proformaListPjoDetail()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $docnopjo = strtoupper(trim((string) $this->request->getPost('docnopjo')));
        $docno    = strtoupper(trim((string) $this->request->getPost('docno')));

        if ($docnopjo === '') {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Nomor Penjualan tidak valid.',
                'rows'   => [],
            ]);
        }

        $rows   = $this->m_presales->q_penjualan_proforma_dtl($docnopjo);
        $header = $this->m_presales->q_penjualan_proforma_header($docnopjo);

        // Baris yang sudah ada pada dokumen proforma ini (berdasarkan sumber PJO)
        $pulled = [];
        if ($docno !== '') {
            $tmp = $this->db->query("
                SELECT COALESCE(idurutpjo, 0) AS idurutpjo
                  FROM sc_tmp.proformadtl
                 WHERE docno = ?
                   AND inputby = ?
                   AND TRIM(COALESCE(docnopjo, '')) = ?
                   AND idurutpjo IS NOT NULL
            ", [$docno, $nama, $docnopjo])->getResultArray();

            foreach ($tmp as $t) {
                $pulled[(int) $t['idurutpjo']] = true;
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $idspec = trim((string) ($r->idspec ?? ''));
            if (strtoupper($idspec) === 'NULL') {
                $idspec = '';
            }

            $out[] = [
                'idurutpjo'  => (int) $r->idurut,
                'idbarang'   => trim((string) $r->idbarang),
                'nmbarang'   => trim((string) $r->nmbarang),
                'idspec'     => $idspec,
                'unit'       => trim((string) $r->unit),
                'qty'        => (float) $r->qty,
                'harga'      => (float) $r->harga,
                'multidisc'  => (float) $r->multidisc,
                'nilai'      => (float) $r->nilai,
                'nilaipajak' => (float) $r->nilaipajak,
                'description'=> (string) ($r->description ?? ''),
                'sudah'      => isset($pulled[(int) $r->idurut]) ? 1 : 0,
            ];
        }

        return $this->response->setJSON([
            'status' => true,
            'header' => $header ? [
                'docno'      => trim((string) ($header['docno'] ?? $docnopjo)),
                'docdate'    => (string) ($header['docdate'] ?? ''),
                'kdcustomer' => trim((string) ($header['kdcustomer'] ?? '')),
                'nmcustomer' => trim((string) ($header['nmcustomer'] ?? '')),
                'jurnalno'   => trim((string) ($header['jurnalno'] ?? '')),
                'keterangan' => trim((string) ($header['keterangan'] ?? '')),
                // Referensi SO (auto-select pada header proforma)
                'customerdestination'      => trim((string) ($header['customerdestination'] ?? '')),
                'customerdestination_addr' => trim((string) ($header['customerdestination_addr'] ?? '')),
                'trader'                   => trim((string) ($header['trader'] ?? '')),
                'trader_addr'              => trim((string) ($header['trader_addr'] ?? '')),
                'enduser'                  => trim((string) ($header['enduser'] ?? '')),
                'enduser_addr'             => trim((string) ($header['enduser_addr'] ?? '')),
            ] : null,
            'rows'   => $out,
        ]);
    }

    /** Tarik detail Penjualan terpilih (single / multi dokumen) ke detail proforma. */
    public function proformaPullPjoSelection()
    {
        if (!$this->proforma_can_update()) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Anda tidak memiliki hak update untuk menu ini.',
            ]);
        }

        $nama  = trim((string) $this->session->get('nama'));
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));
        $mode  = strtolower(trim((string) $this->request->getPost('mode')));
        $mode  = ($mode === 'multi') ? 'multi' : 'single';

        $header = ($docno !== '') ? $this->proformaTmpHeader($docno, $nama) : null;

        /* Belum ada header? Bentuk otomatis (skema input hanya pilih Customer,
           tidak perlu klik Proses terlebih dahulu). */
        if (!$header) {
            [$okEnsure, $msgEnsure, $headerEnsure, $infoEnsure] = $this->proformaEnsureTmpHeader($nama);

            if (!$okEnsure) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => $msgEnsure,
                ]);
            }

            $docno  = (string) ($infoEnsure['docno'] ?? '');
            $header = $headerEnsure;
        }

        if (!$header || trim((string) ($header['status'] ?? '')) !== 'E') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Header proforma belum ada atau tidak dalam status edit (E).',
            ]);
        }

        $raw = $this->request->getPost('items');
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw     = is_array($decoded) ? $decoded : explode(',', $raw);
        }
        $raw = is_array($raw) ? $raw : [];

        $picks = [];
        foreach ($raw as $v) {
            $v = trim((string) $v);
            if ($v === '' || strpos($v, '|') === false) {
                continue;
            }

            [$pdoc, $pid] = explode('|', $v, 2);
            $pdoc = strtoupper(trim($pdoc));
            $pid  = (int) $pid;

            if ($pdoc === '' || $pid <= 0) {
                continue;
            }

            if (!isset($picks[$pdoc])) {
                $picks[$pdoc] = [];
            }

            $picks[$pdoc][$pid] = true;
        }

        if (empty($picks)) {
            // Tarik SELURUH detail satu dokumen penjualan: dipakai saat kode docno
            // Penjualan diketik/dipilih langsung pada baris detail inline.
            $docnopjoSingle = strtoupper(trim((string) $this->request->getPost('docnopjo')));

            if ($docnopjoSingle === '') {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Pilih minimal satu detail penjualan yang akan ditarik.',
                ]);
            }

            $rows = $this->m_presales->q_penjualan_proforma_dtl($docnopjoSingle);
            if (empty($rows)) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Penjualan ' . $docnopjoSingle . ' tidak memiliki detail item.',
                ]);
            }

            $picks[$docnopjoSingle] = [];
            foreach ($rows as $row) {
                $picks[$docnopjoSingle][(int) $row->idurut] = true;
            }

            $mode = 'single';
        }

        if ($mode === 'single' && count($picks) > 1) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Mode SINGLE hanya untuk satu dokumen penjualan.',
            ]);
        }

        $docs    = [];
        $details = [];

        foreach ($picks as $pdoc => $ids) {
            $pjo = $this->m_presales->q_penjualan_proforma_header($pdoc);
            if (!$pjo) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Penjualan ' . $pdoc . ' tidak valid / belum FINAL-APPROVE atau jurnal SALESX belum POSTED.',
                ]);
            }

            // Customer proforma harus sama dengan customer dokumen Penjualan
            $custHeader = strtoupper(trim((string) ($header['cust'] ?? '')));
            $custPjo    = strtoupper(trim((string) ($pjo['kdcustomer'] ?? '')));

            if ($custHeader !== '' && $custPjo !== '' && $custHeader !== $custPjo) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Customer proforma (' . $custHeader . ') tidak sama dengan customer Penjualan ' . $pdoc . ' (' . $custPjo . ').',
                ]);
            }

            // Mode MULTI: dokumen diambil utuh (1 dokumen = 1 baris detail),
            // jadi tidak perlu memecah detail per item barang.
            if ($mode === 'multi') {
                $docs[$pdoc] = $pjo;
                continue;
            }

            $rows = $this->m_presales->q_penjualan_proforma_dtl($pdoc);
            foreach ($rows as $row) {
                if (!isset($ids[(int) $row->idurut])) {
                    continue;
                }

                $idspec = trim((string) ($row->idspec ?? ''));
                if (strtoupper($idspec) === 'NULL') {
                    $idspec = '';
                }

                /* Keterangan detail inline (mode SINGLE): nama barang PO dari
                   detail Sales Order yang berelasi (uniqueidso / docnoso + idbarang). */
                $nmPo = trim((string) ($row->nameitemcust ?? ''));
                if ($nmPo === '') {
                    $nmPo = trim((string) ($row->nmbarangso ?? ''));
                }

                $details[] = [
                    'docnopjo'      => $pdoc,
                    'idurutpjo'     => (int) $row->idurut,
                    'uniqueidpjo'   => trim((string) ($row->uniqueid ?? '')),
                    'idbarang'      => trim((string) $row->idbarang),
                    'nmbarang'      => trim((string) $row->nmbarang),
                    'unit'          => trim((string) $row->unit),
                    'qty'           => (float) $row->qty,
                    'price'         => (float) $row->harga,
                    'amount'        => (float) $row->nilai,
                    'nilai'         => (float) $row->nilai,
                    'discount'      => (float) $row->multidisc,
                    'nilaikonversi' => (float) $row->nilaikonversi,
                    'nilaipajak'    => (float) $row->nilaipajak,
                    'idtax'         => trim((string) $row->idtax),
                    'idgudang'      => trim((string) $row->idgudang),
                    'idspec'        => $idspec,
                    'currcode'      => trim((string) ($pjo['currcode'] ?? '')),
                    'kurs'          => (float) ($pjo['kurs'] ?? 1),
                    'description'   => ($nmPo !== '')
                        ? strtoupper($nmPo)
                        : (string) ($row->description ?? ''),
                ];
            }

            $docs[$pdoc] = $pjo;
        }

        // Mode MULTI: semua dokumen yang ditarik wajib dari customer yang sama
        if ($mode === 'multi') {
            $custDocs = [];
            foreach ($docs as $pdocItem => $pjoItem) {
                $custDocs[strtoupper(trim((string) ($pjoItem['kdcustomer'] ?? '')))] = true;
            }

            if (count($custDocs) > 1) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Mode MULTI hanya boleh menarik dokumen dari customer yang sama.',
                ]);
            }
        }

        // Mode MULTI: satu dokumen Penjualan menjadi SATU baris detail.
        // Baris berisi No. Penjualan (bukan kode barang) + total nilai dokumen tersebut.
        if ($mode === 'multi') {
            $details = [];

            foreach ($docs as $pdocAgg => $pjoAgg) {
                $nilai = (float) ($pjoAgg['dpp'] ?? 0);
                $ppn   = (float) ($pjoAgg['jumlahpajak'] ?? 0);

                // Cadangan bila total header Penjualan belum terisi
                if ($nilai <= 0 || $ppn <= 0) {
                    $sumNilai = 0.0;
                    $sumPpn   = 0.0;

                    foreach ($this->m_presales->q_penjualan_proforma_dtl($pdocAgg) as $rowAgg) {
                        $sumNilai += (float) $rowAgg->nilai;
                        $sumPpn   += (float) $rowAgg->nilaipajak;
                    }

                    if ($nilai <= 0) {
                        $nilai = $sumNilai;
                    }

                    if ($ppn <= 0) {
                        $ppn = $sumPpn;
                    }
                }

                $kurs = (float) ($pjoAgg['kurs'] ?? 1);
                $kurs = $kurs > 0 ? $kurs : 1;

                /* Nama barang mode MULTI: "docno - keterangan" (sc_trx.penjualan).
                   nmbarang bertipe character(150) → batasi panjangnya. */
                $ketAgg = trim((string) ($pjoAgg['keterangan'] ?? ''));
                $nmAgg  = ($ketAgg !== '') ? ($pdocAgg . ' - ' . $ketAgg) : $pdocAgg;
                $nmAgg  = function_exists('mb_substr')
                    ? mb_substr($nmAgg, 0, 150)
                    : substr($nmAgg, 0, 150);

                $details[] = [
                    'docnopjo'      => $pdocAgg,
                    'idurutpjo'     => null,
                    'uniqueidpjo'   => null,
                    'idbarang'      => substr($pdocAgg, 0, 20), // idbarang diisi No. Penjualan (char 20)
                    'nmbarang'      => $nmAgg,
                    'unit'          => 'UNIT',
                    'qty'           => 1,
                    'price'         => round($nilai, 4),
                    'amount'        => round($nilai, 4),
                    'nilai'         => round($nilai, 4),
                    'discount'      => 0,
                    'nilaikonversi' => round($nilai * $kurs, 4),
                    'nilaipajak'    => round($ppn, 4),
                    'idtax'         => trim((string) ($pjoAgg['idtax'] ?? '')),
                    'idgudang'      => '',
                    'idspec'        => '',
                    'currcode'      => trim((string) ($pjoAgg['currcode'] ?? '')),
                    'kurs'          => $kurs,
                    'description'   => 'NO. PENJUALAN ' . $pdocAgg,
                ];
            }
        }

        if (empty($details)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Detail penjualan yang dipilih tidak ditemukan.',
            ]);
        }

        $primaryDocno = array_key_first($docs);
        $primary      = $docs[$primaryDocno];

        $dppSum = 0.0;
        $ppnSum = 0.0;
        foreach ($details as $d) {
            $dppSum += (float) $d['nilai'];
            $ppnSum += (float) $d['nilaipajak'];
        }

        $db = $this->db;
        $db->transStart();

        $db->table('sc_tmp.proformadtl')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->delete();

        foreach ($details as $d) {
            $db->table('sc_tmp.proformadtl')->insert([
                'docno'         => $docno,
                'idbarang'      => $d['idbarang'],
                'nmbarang'      => $d['nmbarang'],
                'unit'          => $d['unit'],
                'qty'           => $d['qty'],
                'harga'         => $d['price'],
                'hargasatuan'   => $d['price'],
                'nilai'         => $d['nilai'],
                'usdmt'         => 0,
                'exchange'      => 1,
                'amount'        => $d['amount'],
                'invmode'       => ($mode === 'multi' ? 'MULTI' : 'SINGLE'),
                'currcode'      => trim((string) (($d['currcode'] ?? '') !== '' ? $d['currcode'] : ($primary['currcode'] ?? ''))),
                'kurs'          => (float) ((($d['kurs'] ?? 0) > 0) ? $d['kurs'] : ($primary['kurs'] ?? 1)),
                'description'   => $d['description'],
                'status'        => 'E',
                'inputby'       => $nama,
                'inputdate'     => date('Y-m-d H:i:s'),
                'docnopjo'      => $d['docnopjo'],
                'idurutpjo'     => $d['idurutpjo'],
                'uniqueidpjo'   => $d['uniqueidpjo'],
                'idtax'         => $d['idtax'],
                'idgudang'      => $d['idgudang'],
                'idspec'        => $d['idspec'],
                'nilaikonversi' => $d['nilaikonversi'],
                'nilaipajak'    => $d['nilaipajak'],
                'discount'      => $d['discount'],
            ]);
        }

        $db->table('sc_tmp.proforma')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
                'docnopjo'    => $primaryDocno,
                'jurnalno'    => trim((string) ($primary['jurnalno'] ?? '')),
                'cust'        => strtoupper(trim((string) ($primary['kdcustomer'] ?? ''))),
                'kdcustomer'  => strtoupper(trim((string) ($primary['kdcustomer'] ?? ''))),
                'nmcustomer'  => trim((string) ($primary['nmcustomer'] ?? '')),
                'address'     => (string) ($primary['address'] ?? ''),
                'phone'       => (string) ($primary['phone'] ?? ''),
                'fax'         => (string) ($primary['fax'] ?? ''),
                'pono'        => $primaryDocno,
                'podate'      => $this->proformaDateOrNull($primary['docdate'] ?? ''),
                'idtax'       => trim((string) ($primary['idtax'] ?? '')),
                'isinclusive' => trim((string) ($primary['isinclusive'] ?? '')),
                'currcode'    => trim((string) ($primary['currcode'] ?? '')),
                'kurs'        => (float) ($primary['kurs'] ?? 1),
                'customerdestination'      => trim((string) ($primary['customerdestination'] ?? '')),
                'customerdestination_addr' => trim((string) ($primary['customerdestination_addr'] ?? '')),
                'trader'                   => trim((string) ($primary['trader'] ?? '')),
                'trader_addr'              => trim((string) ($primary['trader_addr'] ?? '')),
                'enduser'                  => trim((string) ($primary['enduser'] ?? '')),
                'enduser_addr'             => trim((string) ($primary['enduser_addr'] ?? '')),
                'invmode'     => ($mode === 'multi' ? 'MULTI' : 'SINGLE'),
                'dpp'         => round($dppSum, 4),
                'jumlahpajak' => round($ppnSum, 4),
                'total'       => round($dppSum + $ppnSum, 4),
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s'),
            ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Gagal menarik data penjualan. Periksa data lalu coba lagi.',
            ]);
        }

        $newHeader = $this->proformaTmpHeader($docno, $nama);
        $totals    = $this->proformaApplyTotals($newHeader, $this->proformaTmpDetails($docno, $nama));

        $message = ($mode === 'multi')
            ? count($details) . ' dokumen Penjualan berhasil ditarik (1 dokumen = 1 baris detail).'
            : count($details) . ' detail penjualan berhasil ditarik.';

        /* Referensi SO (trader / customer destination / end user) untuk header proforma */
        $refDoc = $docs[$primaryDocno] ?? ($docs ? $docs[array_key_first($docs)] : []);
        $refOut = array(
            'trader'                   => trim((string) ($refDoc['trader'] ?? '')),
            'trader_addr'              => trim((string) ($refDoc['trader_addr'] ?? '')),
            'customerdestination'      => trim((string) ($refDoc['customerdestination'] ?? '')),
            'customerdestination_addr' => trim((string) ($refDoc['customerdestination_addr'] ?? '')),
            'enduser'                  => trim((string) ($refDoc['enduser'] ?? '')),
            'enduser_addr'             => trim((string) ($refDoc['enduser_addr'] ?? '')),
        );

        return $this->response->setJSON([
            'status'   => true,
            'message'  => $message,
            'docno'    => $docno,
            'mode'     => $mode,
            'docnopjo' => $primaryDocno,
            'docs'     => array_keys($docs),
            'inserted' => count($details),
            'totals'   => $totals,
            'ref'      => $refOut,
        ]);
    }

    /* =========================================================================
     * AUTO HEADER (TANPA KLIK PROSES)
     * -------------------------------------------------------------------------
     * Skema input addProforma disamakan dengan addPenjualan: cukup pilih
     * Customer, daftar Penjualan langsung bisa ditarik. Header temporary
     * dibentuk otomatis (status E) saat pertama kali dibutuhkan.
     * ========================================================================= */

    /**
     * Bangun nomor dokumen proforma berikutnya (pola getRolePOProforma).
     * Mempertimbangkan nomor di sc_trx.proforma & sc_tmp.proforma.
     */
    private function proformaBuildDocno(string $rolejob, string $jnsinvoice): array
    {
        $rolejob    = strtoupper(trim($rolejob));
        $jnsinvoice = strtoupper(trim($jnsinvoice));

        $codeMap = ['PROFORMA' => 'PROF', 'INVOICE' => 'INVC'];
        $code    = $codeMap[$jnsinvoice] ?? $jnsinvoice;

        $logindate = trim((string) $this->session->get('logindate'));
        $ts        = ($logindate !== '') ? strtotime($logindate) : time();
        $month     = (int) date('m', $ts);
        $year      = date('Y', $ts);

        $romawi = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $bulanRomawi = $romawi[$month] ?? date('m', $ts);

        $pattern = $rolejob . '/' . $code . '/%/' . $bulanRomawi . '/' . $year;
        $used    = [];

        foreach (['sc_trx.proforma', 'sc_tmp.proforma'] as $table) {
            $rows = $this->db->table($table)
                ->select('docno')
                ->like('docno', $pattern, 'after')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $parts = explode('/', (string) ($row['docno'] ?? ''));
                if (isset($parts[2]) && ctype_digit(trim($parts[2]))) {
                    $used[] = (int) trim($parts[2]);
                }
            }
        }

        $used   = array_values(array_unique($used));
        $newSeq = 1;

        if (!empty($used)) {
            $maxSeq = max($used);
            $newSeq = $maxSeq + 1;

            for ($i = 1; $i <= $maxSeq; $i++) {
                if (!in_array($i, $used, true)) {
                    $newSeq = $i;
                    break;
                }
            }
        }

        $seqStr = str_pad((string) $newSeq, 4, '0', STR_PAD_LEFT);

        return [
            'docno'      => $rolejob . '/' . $code . '/' . $seqStr . '/' . $bulanRomawi . '/' . $year,
            'prefix'     => $rolejob . '/' . $code,
            'infix'      => $seqStr,
            'suffix'     => $bulanRomawi . '/' . $year,
            'rolejob'    => $rolejob,
            'jnsinvoice' => $jnsinvoice,
        ];
    }

    /**
     * Pastikan header temporary proforma milik user ada.
     * @return array{0:bool,1:string,2:array|null,3:array}
     */
    private function proformaEnsureTmpHeader(string $nama): array
    {
        $cust = strtoupper(trim((string) $this->request->getPost('cust')));

        $jnsinvoice = strtoupper(trim((string) $this->request->getPost('jnsinvoice')));
        if (!in_array($jnsinvoice, ['PROFORMA', 'INVOICE'], true)) {
            $jnsinvoice = 'PROFORMA';
        }

        $rolejob = strtoupper(trim((string) $this->request->getPost('rolejob')));
        if ($rolejob === '') {
            $rolejob = 'JTS';
        }

        $cabang = strtoupper(trim((string) $this->request->getPost('cabang')));
        if ($cabang === '') {
            $cabang = strtoupper(trim((string) $this->session->get('idbranchjob')));
        }

        $docdate = $this->proformaDateOrNull($this->request->getPost('docdate'));
        if ($docdate === null) {
            $docdate = date('Y-m-d');
        }

        $docnoIn = strtoupper(trim((string) $this->request->getPost('docno')));

        /* Nomor manual dari Prefix / Infix / Suffix (bila diisi user). */
        if ($docnoIn === '') {
            $pfPrefix = strtoupper(trim((string) $this->request->getPost('prefix')));
            $pfInfix  = strtoupper(trim((string) $this->request->getPost('infix')));
            $pfSuffix = strtoupper(trim((string) $this->request->getPost('suffix')));

            if ($pfPrefix !== '' && $pfInfix !== '' && $pfSuffix !== '') {
                $docnoIn = $pfPrefix . '/' . $pfInfix . '/' . $pfSuffix;
            }
        }

        $existing = $this->db->table('sc_tmp.proforma')
            ->where('inputby', $nama)
            ->orderBy('inputdate', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($existing) {
            $existCust = strtoupper(trim((string) ($existing['cust'] ?? '')));

            if ($cust !== '' && $existCust !== '' && $existCust !== $cust) {
                /* Selama detail masih kosong (belum pernah ditarik / sudah dihapus
                   semua), customer masih boleh diganti: header draft disesuaikan. */
                $dtlCountRow = $this->db->query(
                    "SELECT COUNT(*) AS n FROM sc_tmp.proformadtl
                      WHERE BTRIM(docno) = BTRIM(?) AND BTRIM(inputby) = BTRIM(?)",
                    [trim((string) ($existing['docno'] ?? '')), $nama]
                )->getRowArray();
                $hasDtl = (int) ($dtlCountRow['n'] ?? 0);

                if ($hasDtl > 0) {
                    return [
                        false,
                        'Masih ada draft proforma untuk customer ' . $existCust
                            . '. Selesaikan atau batalkan draft tersebut terlebih dahulu.',
                        null,
                        [],
                    ];
                }

                $custRowGanti = $this->m_presales->q_customer_proforma($cust);

                $this->db->table('sc_tmp.proforma')
                    ->where('docno', trim((string) ($existing['docno'] ?? '')))
                    ->where('inputby', $nama)
                    ->update([
                        'cust'                     => $cust,
                        'kdcustomer'               => $cust,
                        'nmcustomer'               => trim((string) ($custRowGanti['nmcustomer'] ?? '')),
                        'address'                  => strtoupper(trim((string) ($custRowGanti['alamat_kantor'] ?? ''))),
                        'phone'                    => strtoupper(trim((string) ($custRowGanti['phone'] ?? ''))),
                        'fax'                      => strtoupper(trim((string) ($custRowGanti['fax'] ?? ''))),
                        'docnopjo'                 => null,
                        'docnoso'                  => null,
                        'docnodo'                  => null,
                        'pono'                     => null,
                        'podate'                   => null,
                        'jurnalno'                 => null,
                        'invmode'                  => null,
                        'customerdestination'      => null,
                        'customerdestination_addr' => null,
                        'trader'                   => null,
                        'trader_addr'              => null,
                        'enduser'                  => null,
                        'enduser_addr'             => null,
                        'dpp'                      => 0,
                        'jumlahpajak'              => 0,
                        'total'                    => 0,
                        'updateby'                 => $nama,
                        'updatedate'               => date('Y-m-d H:i:s'),
                    ]);

                $existing = $this->db->table('sc_tmp.proforma')
                    ->where('docno', trim((string) ($existing['docno'] ?? '')))
                    ->where('inputby', $nama)
                    ->get()
                    ->getRowArray();

                if (!$existing) {
                    return [false, 'Header proforma gagal disesuaikan dengan customer baru.', null, []];
                }
            }

            return [
                true,
                '',
                $existing,
                [
                    'docno'      => trim((string) ($existing['docno'] ?? '')),
                    'jnsinvoice' => strtoupper(trim((string) ($existing['jnsinvoice'] ?? $jnsinvoice))),
                    'rolejob'    => strtoupper(trim((string) ($existing['rolejob'] ?? $rolejob))),
                    'cabang'     => trim((string) ($existing['cabang'] ?? $cabang)),
                    'docdate'    => trim((string) ($existing['docdate'] ?? $docdate)),
                ],
            ];
        }

        if ($cust === '') {
            return [false, 'Pilih Customer terlebih dahulu.', null, []];
        }

        /* Nomor dokumen: pakai dari form bila valid & belum dipakai. */
        $docno  = $docnoIn;
        $built  = [];
        $isUsed = false;

        if ($docno !== '' && substr_count($docno, '/') >= 4) {
            foreach (['sc_trx.proforma', 'sc_tmp.proforma'] as $table) {
                $cek = $this->db->query(
                    "SELECT 1 FROM {$table} WHERE BTRIM(docno) = BTRIM(?) LIMIT 1",
                    [$docno]
                )->getRowArray();

                if ($cek) {
                    $isUsed = true;
                    break;
                }
            }
        }

        if ($docno === '' || substr_count($docno, '/') < 4 || $isUsed) {
            $built = $this->proformaBuildDocno($rolejob, $jnsinvoice);
            $docno = $built['docno'];
        } else {
            $parts = explode('/', $docno);
            $built = [
                'prefix' => $parts[0] . '/' . $parts[1],
                'infix'  => $parts[2],
                'suffix' => $parts[3] . '/' . $parts[4],
            ];
        }

        $custRow = $this->m_presales->q_customer_proforma($cust);

        $address = strtoupper(trim((string) $this->request->getPost('address')));
        if ($address === '') {
            $address = strtoupper(trim((string) ($custRow['alamat_kantor'] ?? '')));
        }

        $phone = strtoupper(trim((string) $this->request->getPost('phone')));
        if ($phone === '') {
            $phone = strtoupper(trim((string) ($custRow['phone'] ?? '')));
        }

        $insert = [
            'docno'      => $docno,
            'docdate'    => $docdate,
            'cust'       => $cust,
            'kdcustomer' => $cust,
            'nmcustomer' => trim((string) ($custRow['nmcustomer'] ?? '')),
            'address'    => $address,
            'phone'      => $phone,
            'fax'        => strtoupper(trim((string) $this->request->getPost('fax'))),
            'cabang'     => $cabang,
            'jnsinvoice' => $jnsinvoice,
            'rolejob'    => $rolejob,
            'status'     => 'E',
            'inputby'    => $nama,
            'inputdate'  => date('Y-m-d H:i:s'),
        ];

        $this->db->table('sc_tmp.proforma')->insert($insert);

        $header = $this->proformaTmpHeader($docno, $nama);

        if (!$header) {
            return [false, 'Header proforma gagal dibentuk. Periksa data lalu coba lagi.', null, []];
        }

        $this->session->remove('proforma_revisi');

        return [
            true,
            '',
            $header,
            [
                'docno'      => $docno,
                'prefix'     => $built['prefix'] ?? '',
                'infix'      => $built['infix'] ?? '',
                'suffix'     => $built['suffix'] ?? '',
                'jnsinvoice' => $jnsinvoice,
                'rolejob'    => $rolejob,
                'cabang'     => $cabang,
                'docdate'    => $docdate,
            ],
        ];
    }

    /** Endpoint: pastikan header proforma ada (dipanggil dari addProforma). */
    public function proformaPrepare()
    {
        if (!$this->proforma_can_update()) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Anda tidak memiliki hak update untuk menu ini.',
            ]);
        }

        $nama = trim((string) $this->session->get('nama'));

        [$ok, $message, $header, $info] = $this->proformaEnsureTmpHeader($nama);

        if (!$ok) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => $message,
            ]);
        }

        return $this->response->setJSON([
            'status'   => true,
            'docno'    => $info['docno'] ?? '',
            'identity' => $info,
            'header'   => $header,
        ]);
    }


    /**
     * Simpan proforma sebagai DRAFT (status D).
     * Trigger sc_tmp.tr_proforma_finalize memindahkan header+detail ke sc_trx
     * dengan status D; dokumen bisa dibuka kembali (updateProforma) untuk revisi.
     */
    public function proformaSaveDraft()
    {
        if (!$this->proforma_can_update()) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Anda tidak memiliki hak update untuk menu ini.',
            ]);
        }

        $nama  = trim((string) $this->session->get('nama'));
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));

        if ($docno === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'No. Jurnal/Dokumen proforma belum terbentuk.',
            ]);
        }

        $header = $this->proformaTmpHeader($docno, $nama);
        if (!$header || trim((string) ($header['status'] ?? '')) !== 'E') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Header proforma belum ada atau tidak dalam status edit (E).',
            ]);
        }

        $details = $this->proformaTmpDetails($docno, $nama);
        if (empty($details)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Detail masih kosong. Tambahkan minimal satu item sebelum menyimpan draft.',
            ]);
        }

        $downpayment = $this->proformaToNumber($this->request->getPost('downpayment'));
        $pph22       = $this->proformaToNumber($this->request->getPost('pph22'));

        $updateHeader = [
            'downpayment' => $downpayment,
            'pph22'       => $pph22,
            'description' => strtoupper(trim((string) $this->request->getPost('desc'))),
            'updateby'    => $nama,
            'updatedate'  => date('Y-m-d H:i:s'),
        ];

        // Data bank hanya ditimpa bila diisi: saat revisi draft, form bisa belum
        // memuat ulang data bank sehingga nilai lama harus dipertahankan.
        foreach (['bank', 'nmbank', 'alamatbank', 'accname', 'accno', 'swiftcode'] as $fieldBank) {
            $valBank = strtoupper(trim((string) $this->request->getPost($fieldBank)));

            if ($valBank !== '') {
                $updateHeader[$fieldBank] = $valBank;
            }
        }

        // Tujuan / Rekanan: ikut disimpan saat draft (sama seperti final entry)
        if ((string) $this->request->getPost('tujuan_sync') === '1') {
            $postAll = $this->request->getPost();

            foreach ([
                'customerdestination',
                'customerdestination_addr',
                'trader',
                'trader_addr',
                'enduser',
                'enduser_addr',
            ] as $fieldTujuan) {
                if (array_key_exists($fieldTujuan, $postAll)) {
                    $updateHeader[$fieldTujuan] = strtoupper(trim((string) $postAll[$fieldTujuan]));
                }
            }
        }

        $this->db->table('sc_tmp.proforma')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update($updateHeader);

        $header = $this->proformaTmpHeader($docno, $nama);
        $this->proformaApplyTotals($header, $details);

        // E -> D : trigger memindahkan dokumen ke sc_trx.proforma sebagai DRAFT
        $this->db->table('sc_tmp.proforma')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update(['status' => 'D']);

        if ($this->db->affectedRows() <= 0) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Draft gagal disimpan. Periksa data lalu coba lagi.',
            ]);
        }

        $this->session->remove('proforma_revisi');

        return $this->response->setJSON([
            'status'   => true,
            'message'  => 'Draft proforma ' . $docno . ' berhasil disimpan. Dokumen dapat dibuka kembali dari daftar untuk revisi.',
            'docno'    => $docno,
            'redirect' => base_url('sales/presales/performainvoice'),
        ]);
    }

    /** Hitung ulang total proforma (dipakai setelah hapus baris / perubahan header). */
    public function proformaRefreshTotals()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));

        $header = $this->proformaTmpHeader($docno, $nama);
        if (!$header) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Header temporary proforma tidak ditemukan.',
            ]);
        }

        // Ikutkan DP / PPh22 terbaru dari form bila dikirim
        if ($this->request->getPost('downpayment') !== null || $this->request->getPost('pph22') !== null) {
            $upd = [];

            if ($this->request->getPost('downpayment') !== null) {
                $upd['downpayment'] = $this->proformaToNumber($this->request->getPost('downpayment'));
            }

            if ($this->request->getPost('pph22') !== null) {
                $upd['pph22'] = $this->proformaToNumber($this->request->getPost('pph22'));
            }

            if (!empty($upd)) {
                $this->db->table('sc_tmp.proforma')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update($upd);

                $header = $this->proformaTmpHeader($docno, $nama);
            }
        }

        $totals = $this->proformaApplyTotals($header, $this->proformaTmpDetails($docno, $nama));

        return $this->response->setJSON([
            'status' => true,
            'totals' => $totals,
        ]);
    }

    private function proforma_hitung_totals(array $header, array $details, bool $fromPjo): array
    {
        /* Gross = total nilai detail (mengikuti hasil edit / tambah / hapus baris). */
        $gross = 0.0;
        foreach ($details as $detail) {
            $row = is_array($detail) ? $detail : (array) $detail;
            $gross += (float) ($row['nilai'] ?? ($row['amount'] ?? 0));
        }

        $downpayment = (float) ($header['downpayment'] ?? 0);
        $headerDpp   = (float) ($header['dpp'] ?? 0);
        $headerPpn   = (float) ($header['jumlahpajak'] ?? 0);

        /* Bila berasal dari PJO dan detail BELUM berubah (DPP header == total
           detail), pakai angka pajak Penjualan agar identik dengan jurnalnya. */
        $pakaiPjo = $fromPjo && $headerDpp > 0 && abs($headerDpp - $gross) < 0.01;

        $net = $gross - $downpayment;
        if ($net < 0) {
            $net = 0.0;
        }

        if ($pakaiPjo) {
            $taxBasis = $headerDpp;
            $vat      = $headerPpn;
        } else {
            /* DPP nilai lain = 11/12 x DPP (gross) ; PPN 12% x DPP (= 11% x gross).
               Down Payment hanya mengurangi nilai bayar (net), bukan DPP pajak. */
            $taxBasis = round((11 / 12) * $gross, 4);
            $vat      = round($taxBasis * 0.12, 4);
        }

        /* PPh 22 = 0,3% x DPP (gross). Field PPh22 di form read-only/otomatis,
           sehingga selalu dihitung ulang mengikuti perubahan detail. */
        $pph22 = round($gross * 0.003, 4);

        $total = $net + $vat + $pph22;

        return [
            'grosssales' => round($gross, 4),
            'netsales'   => round($net, 4),
            'taxbasis'   => round($taxBasis, 4),
            'vat'        => round($vat, 4),
            'pph22'      => round($pph22, 4),
            'ttlprice'   => round($total, 4),
        ];
    }

    private function proforma_preview_url(string $docno): string
    {
        return base_url('sales/presales/show_proforma/?docno=' . bin2hex($docno));
    }

    private function proforma_can_update(): bool
    {
        $role = trim((string) $this->session->get('roleid'));
        $akses = $this->m_role->detail_user_akses($role, 'I.S.A.3')->getRowArray();
        return trim((string) ($akses['a_update'] ?? '')) === 't';
    }

    private function proforma_akses_update(string $docno): array
    {
        $nama = trim((string) $this->session->get('nama'));
        $role = trim((string) $this->session->get('roleid'));

        $header = $this->db->table('sc_trx.proforma')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        if (!$header) {
            return [false, 'Dokumen proforma tidak ditemukan.', null];
        }

        $akses = $this->m_role->detail_user_akses($role, 'I.S.A.3')->getRowArray();
        $canUpdate = trim((string) ($akses['a_update'] ?? '')) === 't';

        if (!$canUpdate) {
            return [false, 'Anda tidak memiliki hak update untuk menu ini.', $header];
        }

        if (trim((string) ($header['inputby'] ?? '')) !== $nama) {
            return [false, 'Dokumen ini bukan milik Anda.', $header];
        }

        return [true, '', $header];
    }

    function show_proforma(){

        $module = 'I.S';
        $menu   = 'I.S.A.3';
        $table  = 'sc_trx.proforma';
        $nama   = trim($this->session->get('nama'));
        $docno  = $this->request->getGet('docno');

        if (empty($docno)) {
            return redirect()->to(base_url('sales/presales/performainvoice'));
        }

        $docno = @hex2bin($docno);
        if ($docno === false || $docno === '') {
            return redirect()->to(base_url('sales/presales/performainvoice'));
        }

        $header = $this->db->table('sc_trx.proforma')
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        $schema = 'sc_trx';

        if (!$header) {
            $header = $this->db->table('sc_tmp.proforma')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();
            $schema = 'sc_tmp';
        }

        if (!$header) {
            return redirect()->to(base_url('sales/presales/performainvoice'));
        }

        /* Cetak hanya untuk dokumen yang sudah di-approve (A) / sudah tercetak (P). */
        $statusDoc = strtoupper(trim((string) ($header['status'] ?? '')));
        if (!in_array($statusDoc, ['A', 'P'], true)) {
            return redirect()->to(base_url('sales/presales/performainvoice'))
                ->with('proforma_error', 'Invoice ' . $docno . ' belum di-approve. Tombol cetak tersedia setelah status APPROVED.');
        }

        /* Layout cetak (merah) dipakai untuk INVOICE maupun PROFORMA.
           Perbedaannya hanya pada judul di dalam view. */
        return view('sales/presales/v_print_invoice', [
            'header' => $header,
            'detail' => $this->m_presales->q_proformadtl_print($docno, $schema),
            'branch' => $this->m_global->q_master_branch()->getRowArray(),
            'docno'  => $docno,
            'nama'   => $nama,
            /* No. PO Customer diambil dari relasi Sales Order (pocust). */
            'pocust' => $this->m_presales->q_proforma_pocust($docno, $schema),
        ]);
    }

    function api_proforma(){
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

        $this->db->query("select sc_trx.pr_generate_pov_proforma_dtl(?, ?)", [$docno, $nama]);
        $databranch = $this->m_global->q_master_branch();
        $param=" and docno='$docno'";
        $datamst = $this->m_presales->q_proforma_master($param);
        $datadtl = $this->m_presales->q_view_print_proforma_dtl($param,$nama);
        // $datadtl = $this->m_presales->q_proforma_dtl($param);
        $masterRows = $datamst->getResult();
        $detail = $masterRows[0] ?? null;
        if ($detail) {

            $tujuan = isset($detail->tujuan) ? trim($detail->tujuan) : '';
            $detail->docno = trim($detail->docno);

            $detail->jnsinvoice = trim($detail->jnsinvoice) == 'PROFORMA' ? 'PROFORMA INVOICE' : 'INVOICE';

            $custRow = $this->m_presales->q_customer_proforma(trim((string) $detail->cust));
            $nmcust  = trim((string) ($custRow['nmcustomer'] ?? ''));
            foreach ($masterRows as $m) {
                $m->nmcustomer = $nmcust;
                $m->jnsinvoice = $detail->jnsinvoice;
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
                'master' => $masterRows,
                'detail' => $datadtl->getResult(),
            ), JSON_PRETTY_PRINT);
    }


    public function getRolePOProforma()
    {
        $jobcode    = trim($this->request->getGet('rolejob'));
        $jnsinvoice = strtoupper(trim($this->request->getGet('jnsinvoice')));
        $logindate  = trim($this->session->get('logindate'));

        if (empty($jobcode) || empty($jnsinvoice) || empty($logindate)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'RoleJob, jnsinvoice, atau logindate tidak valid'
            ]);
        }

        // --- 1. Mapping CODE berdasarkan jenis invoice
        $codeMap = [
            'PROFORMA' => 'PROF',
            'INVOICE'  => 'INVC'
        ];
        $code = isset($codeMap[$jnsinvoice]) ? $codeMap[$jnsinvoice] : $jnsinvoice;

        // --- 2. Ambil bulan & tahun dari logindate
        $ts    = strtotime($logindate);
        $month = (int)date('m', $ts);
        $year  = date('Y', $ts);

        // Konversi bulan ke romawi
        $romawi = [
            1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',
            7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'
        ];
        $bulanRomawi = $romawi[$month];

        // --- 3. Ambil SEMUA sequence yang sudah ada
        $pattern = $jobcode . '/' . $code . '/%/' . $bulanRomawi . '/' . $year;

        $builder = $this->db->table('sc_trx.proforma');
        $builder->select("docno");
        $builder->like('docno', $pattern, 'after');
        $builder->orderBy('docno', 'ASC');

        $result = $builder->get()->getResultArray();

        $newSeq = '0001'; // Default

        if (!empty($result)) {
            $existingSequences = [];

            // Ekstrak sequence number dari setiap docno
            foreach ($result as $row) {
                $parts = explode('/', $row['docno']);
                if (isset($parts[2])) {
                    $existingSequences[] = (int)$parts[2];
                }
            }

            // --- LOGIKA BARU: Cari gap ATAU lanjutkan dari max ---
            $maxSeq = max($existingSequences);
            $newSeq = $maxSeq + 1; // Default: lanjut dari max

            // Cari gap dari 1 sampai maxSeq
            for ($i = 1; $i <= $maxSeq; $i++) {
                if (!in_array($i, $existingSequences)) {
                    $newSeq = $i; // Ketemu gap, gunakan angka ini
                    break;
                }
            }

            $newSeq = str_pad($newSeq, 4, '0', STR_PAD_LEFT);
        }

        // --- 4. Buat docno baru
        $docno = $jobcode . '/' . $code . '/' . $newSeq . '/' . $bulanRomawi . '/' . $year;

        return $this->response->setJSON([
            'success' => true,
            'docno'   => $docno,
            'prefix' => $jobcode . '/'. $code,
            'infix'  => $newSeq,
            'suffix'  => $bulanRomawi . '/' . $year
        ]);
    }





}

