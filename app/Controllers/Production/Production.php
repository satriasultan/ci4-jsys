<?php
/*
 * select * from sc_mst.trxtype;
--DELETE FROM sc_mst.trxtype WHERE JENISTRX='I.R.A.1';
insert into sc_mst.trxtype
(kdtrx,jenistrx,uraian)
values
('I','I.R.A.1','DRAFT'),
('E','I.R.A.1','REVISION/EDITING'),
('F','I.R.A.1','FINAL USER'),
('A','I.R.A.1','APPROVED'),
('D','I.R.A.1','DISAPPROVED'),
('P','I.R.A.1','CETAK/PRINT'),
('O','I.R.A.1','FINAL TRANSACTION');
 *
 * */

namespace App\Controllers\Production;

use App\Controllers\BaseController;

class Production extends BaseController
{

    public function index()
    {
        echo 'pg_Exception';
    }
    public function standart_cost()
    {
        $data['title']="Standart Cost Production";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.1'; $versirelease='I.R.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.1'";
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
        $dtl = $this->m_production->q_tmp_standart_cost_mst($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('production/trans/clearStandartCostTmp');
            $urlnext = base_url('production/trans/add_standart_cost');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.R.A.1';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('/production/standart_cost/v_standart_cost',$data);
    }

    function list_standart_cost_mst(){

        $list = $this->m_production->get_mst_standart_cost_mst_view();

        $data = array();
        $no   = $_POST['start'];

        $kmenu = 'I.R.A.1';

        $nama = trim($this->session->get('nama'));
        $role = trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] =
            $this->m_role
                ->detail_user_akses($role, $kmenu)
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

        $canInput =
            isset($datadtl['dtl_akses']['a_input']) &&
            trim($datadtl['dtl_akses']['a_input']) === 't';

        $canDelete =
            isset($datadtl['dtl_akses']['a_delete']) &&
            trim($datadtl['dtl_akses']['a_delete']) === 't';

        foreach ($list as $lm) {

            $no++;

            $row = array();

            $status   = strtoupper(trim($lm->status));
            $docno    = trim($lm->docno);
            $docnoHex = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $deleteBtn = '';

            // =====================================
            // UPDATE
            // =====================================
            if ($canUpdate  && trim($lm->inputby) == $nama && $status=='F') {

                $updateBtn = '
                <a class="dropdown-item bg-warning"
                   href="' . base_url('production/trans/updateStandartCost') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Update Standard Cost : ' . $docno . '\')">

                    <i class="fa fa-edit"></i> Update

                </a>';
            }

            // =====================================
            // DETAIL
            // =====================================
            if ($canView) {

                $detailBtn = '
                <a class="dropdown-item"
                   style="background-color:#3badf6;"
                   href="' . base_url('production/trans/detailStandartCost') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">

                    <i class="fa fa-eye"></i> Detail

                </a>';
            }


            // =====================================
            // CANCEL
            // =====================================
            if ($canDelete) {

                $deleteBtn = '
                <a class="dropdown-item"
                   style="background-color:#FF7C7CD6;"
                   href="' . base_url('production/trans/cancelStandartCost') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Cancel Standard Cost : ' . $docno . '\')">

                    <i class="fa fa-trash"></i> Cancel

                </a>';
            }

            // =====================================
            // RULE STATUS
            // =====================================
            $menuContent = '';

            if ($status === 'P' || $status === 'C') {

                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canDelete) $menuContent .= $deleteBtn;
            }

            // =====================================
            // DROPDOWN
            // =====================================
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

                $dropdownMenu = '';
            }

            // =====================================
            // STATUS BADGE
            // =====================================
            $badgeClass = 'badge-primary'; // Default

            switch ($status) {

                case 'C':
                case 'D':
                    $badgeClass = 'badge-danger';
                    break;

                case 'E':
                    $badgeClass = 'badge-primary';
                    break;

                case 'F':
                    $badgeClass = 'badge-success';
                    break;

                case 'P':
                    $badgeClass = 'badge-warning';
                    break;

                default:
                    $badgeClass = 'badge-secondary';
                    break;
            }

            $statusLabel = isset($lm->nmstatus)
                ? $lm->nmstatus
                : $status;

            // =====================================
            // ROW DATA
            // =====================================
            $row[] = $no;
            $row[] = $dropdownMenu;

            $row[] = $lm->docno;
            $row[] = $lm->cabang;
            $row[] = $lm->pemohon;

            $row[] = $lm->docdate1;
            $row[] = $lm->activedate1;

            $row[] = $lm->description;


            $row[] = $lm->inputby;
            $row[] = $lm->inputdate1;
            $row[] = $lm->updatedate1;

            $row[] = '<div class="text-center">'
                . '<span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">'
                . htmlspecialchars($statusLabel)
                . '</span>'
                . '</div>';

            $data[] = $row;
        }

        $output = array(

            "draw" => $_POST['draw'],

            "recordsTotal" =>
                $this->m_production
                    ->mst_standart_cost_mst_view_count_all(),

            "recordsFiltered" =>
                $this->m_production
                    ->mst_standart_cost_mst_view_count_filtered(),

            "data" => $data,
        );

        echo $this->fiky_encryption->jDatatable($output);
    }

    function add_standart_cost(){

        $data['title']="Input Standart Cost";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.1'; $versirelease='I.R.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.R.A.1'";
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
        $data['mst'] = $this->m_production->q_tmp_standart_cost_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/standart_cost'));
        }
        // =================================

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_production->q_tmp_standart_cost_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('production/standart_cost/v_add_standart_cost',$data);
    }

    function showing_tmp_standart_cost_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno) . " and inputby = '$nama'";
        $data = $this->m_production->q_tmp_standart_cost_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_mst_standart_cost_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno);
        $data = $this->m_production->q_mst_standart_cost_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function getBranchInfo_standart_cost()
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
        $prefix = trim($konfigurasiUmum[0]['scp']) ?? '';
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
    public function getNextSuffix_standart_cost_mst()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_mst.standart_cost_mst')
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


    // =========================================================
    // tanggal form (dd-mm-yyyy) -> tanggal database (Y-m-d)
    // =========================================================
    private function stdCostDateToDb($val)
    {
        $val = trim((string) $val);
        if ($val === '') {
            return null;
        }

        $dt = \DateTime::createFromFormat('d-m-Y', $val);
        if ($dt && $dt->format('d-m-Y') === $val) {
            return $dt->format('Y-m-d');
        }

        $ts = strtotime($val); // sudah ISO (Y-m-d) / format lain yang dimengerti
        return $ts ? date('Y-m-d', $ts) : $val;
    }
    /* =========================================================
     * IMPORT STANDART COST (HISTORY)
     * Template : assets/files/template_import_jaccounting/history_std_cost.xls
     *            (Kode | No.Bukti | Tgl Berlaku | Nama Barang |
     *             No.batch Reff | Satuan | Actual Cost | Last Std Cost |
     *             Nilai Standard Cost | Mata Uang)
     * Alur : upload Excel -> staging sc_im.history_std_cost_mst / _dtl
     *        -> kroscek -> simpan final (status E -> F pada sc_tmp,
     *        trigger database memposting ke tabel sc_mst):
     *        idgroup = 'JSA' -> sc_mst.biaya_standart_mst / _dtl
     *        lainnya         -> sc_mst.standart_cost_mst / _dtl
     * ========================================================= */

    /** Halaman import standart cost (upload + kroscek staging). */
    public function import_standart_cost()
    {
        $data['title'] = 'Import Standart Cost Production';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu     = 'I.R.A.1';
        $versirelease = 'I.R.A.1/01';
        $releasedate  = date('2025-04-12 00:00:00');

        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x       = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x']        = $x['rows'];
        $data['y']        = $x['res'];
        $data['t']        = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version']  = $versidb;
        $data['nama']     = $nama;

        $role              = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $message = '';
        $success = $this->session->getFlashdata('success');
        $error   = $this->session->getFlashdata('error');
        if (!empty($success)) $message .= "<div class='alert alert-success'>" . $success . "</div>";
        if (!empty($error))   $message .= "<div class='alert alert-danger'>" . $error . "</div>";
        $data['message'] = $message;

        $flashErrors = $this->session->getFlashdata('stdcost_import_errors');
        $staging     = $this->stdCostImportStaging();

        $data['importErrors']  = is_array($flashErrors) && !empty($flashErrors) ? $flashErrors : $staging['errors'];
        // Staging disusun master-detail: tiap dokumen (No.Bukti) membawa daftar detailnya.
        $data['docs']          = $staging['headers'];
        $data['summary']       = $staging['summary'];
        $data['canSave']       = (!empty($staging['rows']) && empty($staging['errors']));
        $data['canInput']      = $this->stdCostImportCanInput();

        return $this->template->render('production/standart_cost/v_import_standart_cost', $data);
    }

    /**
     * Unduh template import standart cost.
     * Template memakai file standar history_std_cost.xls pada folder
     * assets/files/template_import_jaccounting.
     */
    public function templateImportStandartCost()
    {
        $redirect = base_url('production/trans/import_standart_cost');
        $path     = FCPATH . 'assets/files/template_import_jaccounting/history_std_cost.xls';

        if (!is_file($path)) {
            return redirect()->to($redirect)->with('error', 'File template history_std_cost.xls tidak ditemukan pada folder template.');
        }

        return $this->response->download($path, null, true);
    }

    /** Hak akses input pada menu I.R.A.1. */
    private function stdCostImportAccess(): array
    {
        $role = trim((string) $this->session->get('roleid'));
        $row  = $this->m_role->detail_user_akses($role, 'I.R.A.1')->getRowArray();

        return is_array($row) ? $row : array();
    }

    private function stdCostImportCanInput(): bool
    {
        $akses = $this->stdCostImportAccess();

        return isset($akses['a_input']) && trim((string) $akses['a_input']) === 't';
    }

    /**
     * Kontrak kolom template import standart cost.
     * Mengikuti template standar history_std_cost.xls :
     * Kode | No.Bukti | Tgl Berlaku | Nama Barang | No.batch Reff | Satuan |
     * Actual Cost | Last Std Cost | Nilai Standard Cost | Mata Uang
     * Kolom versi lama (IDBARANG/NEW COST/...) tetap didukung.
     */
    private function stdCostImportColumnMap(): array
    {
        return array(
            'KODE'                => 'idbarang',
            'KODE BARANG'         => 'idbarang',
            'IDBARANG'            => 'idbarang',
            'ID BARANG'           => 'idbarang',
            'NO BUKTI'            => 'no_bukti',
            'NOBUKTI'             => 'no_bukti',
            'NOMOR BUKTI'         => 'no_bukti',
            'TGL BERLAKU'         => 'activedate_row',
            'TANGGAL BERLAKU'     => 'activedate_row',
            'TGL AKTIVASI'        => 'activedate_row',
            'TANGGAL AKTIVASI'    => 'activedate_row',
            'NAMA BARANG'         => 'nmbarang_file',
            'NAMA'                => 'nmbarang_file',
            'NO BATCH REFF'       => 'batch_reff',
            'NO BATCH REF'        => 'batch_reff',
            'NOBATCH REFF'        => 'batch_reff',
            'BATCH REFF'          => 'batch_reff',
            'BATCH REF'           => 'batch_reff',
            'BATCH'               => 'batch_reff',
            'SATUAN'              => 'unit',
            'UNIT'                => 'unit',
            'ACTUAL COST'         => 'actualcost',
            'ACTUALCOST'          => 'actualcost',
            'LAST STD COST'       => 'lastcost',
            'LAST STDCOST'        => 'lastcost',
            'LAST COST'           => 'lastcost',
            'LASTCOST'            => 'lastcost',
            'NILAI STANDARD COST' => 'newcost',
            'NILAI STANDART COST' => 'newcost',
            'NILAI STANDAR COST'  => 'newcost',
            'NILAI STD COST'      => 'newcost',
            'NILAI STDCOST'       => 'newcost',
            'STANDART COST'       => 'newcost',
            'STANDARD COST'       => 'newcost',
            'NEW COST'            => 'newcost',
            'NEWCOST'             => 'newcost',
            'MATA UANG'           => 'currcode',
            'CURRCODE'            => 'currcode',
            'KURS'                => 'currcode',
            'KETERANGAN'          => 'keterangan',
            'DESCRIPTION'         => 'keterangan',
        );
    }

    /** Normalisasi judul kolom template (upper, pemisah -> spasi). */
    private function stdCostImportNormHeader($value): string
    {
        $value = strtoupper(trim((string) $value));
        $value = str_replace(array("\xc2\xa0", '_', '.', ':', '/', '-'), ' ', $value);

        return trim((string) preg_replace('/\s+/', ' ', $value));
    }

    /** Petakan posisi kolom header sesuai kontrak kolom template. */
    private function stdCostImportHeaderMap(array $cells): array
    {
        $columnMap = $this->stdCostImportColumnMap();
        $map       = array();

        foreach ($cells as $pos => $cell) {
            $cell = $this->stdCostImportNormHeader($cell);
            if ($cell !== '' && isset($columnMap[$cell]) && !isset($map[$columnMap[$cell]])) {
                $map[$columnMap[$cell]] = $pos;
            }
        }

        return $map;
    }

    /**
     * Nama job untuk kode job dokumen:
     * PT => PT JATIM TAMAN STEEL, PA => PLAN I, PB => PLAN II.
     */
    private function stdCostImportJobName(string $kodeSuffix): string
    {
        $map = array(
            'PT' => 'PT JATIM TAMAN STEEL',
            'PA' => 'PLAN I',
            'PB' => 'PLAN II',
        );

        return $map[strtoupper(trim($kodeSuffix))] ?? '';
    }

    /**
     * Ambil kode job (PT/PA/PB) dari No.Bukti historis,
     * contoh HSC/2401/PT0004 => PT, HSC/2501/PA0002 => PA.
     */
    private function stdCostImportDocnoSuffix(string $noBukti): string
    {
        $noBukti = strtoupper(trim($noBukti));
        if ($noBukti === '') {
            return '';
        }

        $parts = explode('/', $noBukti);
        $last  = trim((string) end($parts));

        if (preg_match('/^([A-Z]{2})[0-9]*$/', $last, $m)) {
            return $m[1];
        }

        return '';
    }

    /**
     * Cabang/job pada sc_mst.branchjob berdasarkan kode job dokumen.
     * PT => PT JATIM TAMAN STEEL (MFG), PA => PLAN(T) I, PB => PLAN(T) II.
     */
    private function stdCostImportBranchBySuffix(string $kodeSuffix): array
    {
        $job = $this->stdCostImportJobName($kodeSuffix);
        if ($job === '') {
            return array();
        }

        $rows = $this->db->query(
            "SELECT btrim(idbranch) AS idbranch, btrim(nmbranch) AS nmbranch
               FROM sc_mst.branchjob
              WHERE coalesce(trim(status), '') = 'F'
              ORDER BY btrim(idbranch)"
        )->getResultArray();

        $want = str_replace('PLANT', 'PLAN', $job);

        foreach ($rows as $row) {
            $nama = preg_replace('/\s+/', ' ', strtoupper(trim((string) $row['nmbranch'])));
            $nama = str_replace('PLANT', 'PLAN', $nama);

            if ($nama === $want || strpos($nama, $want . ' ') === 0) {
                return array(
                    'idbranch'    => trim((string) $row['idbranch']),
                    'nmbranch'    => trim((string) $row['nmbranch']),
                    'kode_suffix' => strtoupper(trim($kodeSuffix)),
                );
            }
        }

        return array();
    }

    /** Parser angka template (titik = desimal, koma = ribuan/desimal). */
    private function stdCostImportParseAmount($value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $v = trim((string) $value);
        if ($v === '') {
            return 0.0;
        }
        $v = str_replace(array("\xc2\xa0", ' '), '', $v);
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
                list($left, $right) = explode(',', $v);
                $v = strlen($right) === 3 ? $left . $right : $left . '.' . $right;
            }
        } elseif ($dots > 1) {
            $v = str_replace('.', '', $v);
        }

        return is_numeric($v) ? (float) $v : 0.0;
    }

    /**
     * Ubah nilai kolom tanggal file (serial Excel / teks) menjadi Y-m-d.
     * Mengembalikan string kosong bila tanggal tidak dapat dibaca.
     */
    private function stdCostImportParseDateCell($value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        if (is_numeric($raw)) {
            $serial = (float) $raw;
            if ($serial > 20000 && $serial < 80000) {
                if (class_exists('\\PhpOffice\\PhpSpreadsheet\\Shared\\Date')) {
                    try {
                        return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($serial)->format('Y-m-d');
                    } catch (\Throwable $e) {
                        return '';
                    }
                }

                return gmdate('Y-m-d', (int) round(($serial - 25569) * 86400));
            }

            return '';
        }

        foreach (array('d-m-Y', 'd/m/Y', 'Y-m-d', 'd.m.Y', 'd M Y') as $format) {
            $dt = \DateTime::createFromFormat($format, $raw);
            if ($dt instanceof \DateTime && $dt->format($format) === $raw) {
                return $dt->format('Y-m-d');
            }
        }

        // Buang bagian jam (contoh "01/01/2024 00:00:00") lalu coba ulang.
        $datePart = preg_replace('/\s+\d{1,2}:\d{2}(:\d{2})?$/', '', $raw);
        if (is_string($datePart) && $datePart !== '' && $datePart !== $raw) {
            return $this->stdCostImportParseDateCell($datePart);
        }

        $ts = strtotime($raw);

        return $ts !== false ? date('Y-m-d', $ts) : '';
    }

    /**
     * Baca file: pakai sheet yang memuat baris header template
     * (Kode/IDBARANG + Nilai Standard Cost/NEW COST), sheet pertama menjadi
     * cadangan. CSV dibaca langsung dengan fgetcsv().
     */
    private function stdCostImportReadRows(string $path, string $ext): array
    {
        if ($ext === 'csv') {
            $rows   = array();
            $handle = fopen($path, 'r');
            if ($handle === false) {
                return array();
            }
            $first     = fgets($handle);
            $delimiter = (strpos((string) $first, ';') !== false && strpos((string) $first, ',') === false) ? ';' : ',';
            rewind($handle);
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = $data;
            }
            fclose($handle);

            return $rows;
        }

        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            throw new \RuntimeException('Library PhpSpreadsheet tidak tersedia untuk membaca file Excel.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $fallback    = array();

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) {
                $fallback = $rows;
            }

            foreach (array_slice($rows, 0, 10) as $row) {
                $map = $this->stdCostImportHeaderMap((array) $row);
                if (isset($map['idbarang'], $map['newcost'])) {
                    return $rows;
                }
            }
        }

        return $fallback;
    }

    /**
     * Ubah baris file menjadi data staging + validasi master barang.
     * Mendukung template history_std_cost.xls :
     * Kode | No.Bukti | Tgl Berlaku | Nama Barang | No.batch Reff | Satuan |
     * Actual Cost | Last Std Cost | Nilai Standard Cost | Mata Uang
     * Kolom versi lama (IDBARANG/BATCH REFF/UNIT/ACTUAL COST/LAST COST/NEW COST)
     * tetap didukung.
     *
     * No.Bukti wajib diisi karena dipakai sebagai nomor dokumen (satu No.Bukti
     * = satu dokumen header) dan Tgl Berlaku wajib diisi per dokumen.
     *
     * Mengembalikan array('rows' => [...], 'errors' => [...], 'file_dates' => [...]).
     */
    private function stdCostImportParseRows(array $rows, string $expectedCurrcode = ''): array
    {
        if (empty($rows)) {
            return array(
                'rows'       => array(),
                'errors'     => array(array('row' => 0, 'idbarang' => '', 'message' => 'File kosong, tidak ada baris yang dapat dibaca.')),
                'file_dates' => array(),
            );
        }

        $headerIndex = null;
        $index       = array();

        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $map = $this->stdCostImportHeaderMap((array) $row);
            if (isset($map['idbarang'], $map['newcost'])) {
                $headerIndex = $idx;
                $index       = $map;
                break;
            }
        }

        if ($headerIndex === null) {
            return array(
                'rows'       => array(),
                'errors'     => array(array('row' => 1, 'idbarang' => '', 'message' => 'Baris header template (Kode dan Nilai Standard Cost) tidak ditemukan. Gunakan template import standart cost.')),
                'file_dates' => array(),
            );
        }

        $errors    = array();
        $rawRows   = array();
        $fileDates = array();

        foreach ($rows as $idx => $row) {
            if ($idx <= $headerIndex) {
                continue;
            }

            $row      = (array) $row;
            $excelRow = $idx + 1;

            $pick = static function ($pos) use ($row) {
                if ($pos === null) {
                    return '';
                }
                $value = $row[$pos] ?? '';
                if ($value instanceof \DateTimeInterface) {
                    return $value->format('d-m-Y');
                }

                return trim((string) $value);
            };

            $idbarang   = strtoupper($pick($index['idbarang'] ?? null));
            $noBukti    = $pick($index['no_bukti'] ?? null);
            $tglRaw     = $pick($index['activedate_row'] ?? null);
            $batch      = $pick($index['batch_reff'] ?? null);
            $unit       = strtoupper($pick($index['unit'] ?? null));
            $actualRaw  = $pick($index['actualcost'] ?? null);
            $lastRaw    = $pick($index['lastcost'] ?? null);
            $newRaw     = $pick($index['newcost'] ?? null);
            $mataUang   = strtoupper($pick($index['currcode'] ?? null));
            $keterangan = $pick($index['keterangan'] ?? null);

            if ($idbarang === '' && $batch === '' && $unit === '' && $actualRaw === '' && $lastRaw === '' && $newRaw === '' && $tglRaw === '' && $keterangan === '' && $noBukti === '') {
                continue;
            }

            $noBukti = strtoupper((string) preg_replace('/\s+/', '', $noBukti));

            if ($idbarang === '') {
                $errors[] = array('row' => $excelRow, 'idbarang' => '', 'message' => 'Kode barang wajib diisi.');
                continue;
            }
            if (strlen($idbarang) > 50) {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'Kode barang maksimal 50 karakter.');
                continue;
            }
            if ($noBukti === '') {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'No.Bukti wajib diisi (No.Bukti dipakai sebagai nomor dokumen).');
                continue;
            }
            $kodeSuffixRow = $this->stdCostImportDocnoSuffix($noBukti);
            if ($kodeSuffixRow === '' || $this->stdCostImportJobName($kodeSuffixRow) === '') {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'No.Bukti ' . $noBukti . ' tidak sesuai format job (contoh HSC/2401/PT0004, PA0000, PB0000).');
                continue;
            }
            if ($tglRaw === '') {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'Tgl Berlaku wajib diisi untuk dokumen ' . $noBukti . '.');
                continue;
            }
            if ($newRaw === '') {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'Nilai Standard Cost wajib diisi.');
                continue;
            }
            if (strlen($batch) > 100) {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'No. batch Reff maksimal 100 karakter.');
                continue;
            }
            if (strlen($unit) > 20) {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'Satuan maksimal 20 karakter.');
                continue;
            }

            if (!preg_match('/\d/', $newRaw)) {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'Nilai Standard Cost tidak valid: ' . $newRaw . '.');
                continue;
            }
            $newcost = $this->stdCostImportParseAmount($newRaw);
            if ($newcost < 0) {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'Nilai Standard Cost tidak boleh negatif.');
                continue;
            }

            $activedateRow = $this->stdCostImportParseDateCell($tglRaw);
            if ($activedateRow === '') {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'Tgl Berlaku tidak valid: ' . $tglRaw . ' (gunakan format DD-MM-YYYY).');
                continue;
            }
            $fileDates[$activedateRow] = true;

            if ($expectedCurrcode !== '' && $mataUang !== '' && $mataUang !== strtoupper($expectedCurrcode)) {
                $errors[] = array('row' => $excelRow, 'idbarang' => $idbarang, 'message' => 'Mata Uang ' . $mataUang . ' tidak sesuai konfigurasi (' . strtoupper($expectedCurrcode) . ').');
                continue;
            }

            // Satu No.Bukti = satu dokumen, jadi duplikat dicek per dokumen.
            $key = $noBukti . '|' . $idbarang . '|' . strtoupper($batch);
            if (isset($rawRows[$key])) {
                $prevDate = (string) $rawRows[$key]['activedate'];
                if ($prevDate !== '' && ($activedateRow === '' || $activedateRow < $prevDate)) {
                    continue; // baris historis lebih lama, diabaikan
                }
            }

            $rawRows[$key] = array(
                'row'         => $excelRow,
                'idbarang'    => $idbarang,
                'no_bukti'    => $noBukti,
                'activedate'  => $activedateRow,
                'batch_reff'  => $batch,
                'unit'        => $unit,
                'actualcost'  => $this->stdCostImportParseAmount($actualRaw),
                'lastcost'    => $this->stdCostImportParseAmount($lastRaw),
                'newcost'     => round($newcost, 4),
                'currcode'    => $mataUang,
                'keterangan'  => $keterangan,
                'kode_suffix' => $kodeSuffixRow,
            );
        }

        if (empty($rawRows) && empty($errors)) {
            $errors[] = array('row' => $headerIndex + 2, 'idbarang' => '', 'message' => 'Tidak ada baris data pada file.');
        }

        if (empty($rawRows)) {
            return array('rows' => array(), 'errors' => $errors, 'file_dates' => array_keys($fileDates));
        }

        $rawRows = array_values($rawRows);

        $master = $this->stdCostImportMasterMap(array_column($rawRows, 'idbarang'));
        $result = array();

        foreach ($rawRows as $row) {
            $idbarang = $row['idbarang'];

            if (!isset($master[$idbarang])) {
                $errors[] = array('row' => $row['row'], 'idbarang' => $idbarang, 'message' => 'Kode barang tidak terdaftar pada master barang (sc_mst.mbarang).');
                continue;
            }

            $barang = $master[$idbarang];

            $row['nmbarang']   = $barang['nmbarang'];
            $row['idgroup']    = $barang['idgroup'];
            $row['unit']       = $row['unit'] !== '' ? $row['unit'] : $barang['unit'];
            $row['actualcost'] = $row['actualcost'] > 0 ? $row['actualcost'] : (float) $barang['actualcost'];
            $row['lastcost']   = $row['lastcost'] > 0 ? $row['lastcost'] : (float) $barang['lastcost'];
            $row['target']     = $barang['idgroup'] === 'JSA' ? 'BIAYA_STANDART' : 'STANDART_COST';
            $result[]          = $row;
        }

        return array('rows' => $result, 'errors' => $errors, 'file_dates' => array_keys($fileDates));
    }

    /** Ambil data master barang (id, nama, group, unit, cost) dalam satu query. */
    private function stdCostImportMasterMap(array $idbarang): array
    {
        $map = array();
        $ids = array_values(array_unique(array_filter(array_map('trim', $idbarang))));

        foreach (array_chunk($ids, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT btrim(idbarang) AS idbarang,
                           btrim(nmbarang) AS nmbarang,
                           btrim(idgroup) AS idgroup,
                           btrim(unit) AS unit,
                           COALESCE(actualcost, 0) AS actualcost,
                           COALESCE(lastcost, 0) AS lastcost
                      FROM sc_mst.mbarang
                     WHERE btrim(idbarang) IN ($placeholders)";

            $rows = $this->db->query($sql, $chunk)->getResultArray();
            foreach ($rows as $row) {
                $map[trim((string) $row['idbarang'])] = array(
                    'nmbarang'   => trim((string) $row['nmbarang']),
                    'idgroup'    => strtoupper(trim((string) $row['idgroup'])),
                    'unit'       => trim((string) $row['unit']),
                    'actualcost' => (float) $row['actualcost'],
                    'lastcost'   => (float) $row['lastcost'],
                );
            }
        }

        return $map;
    }

    /**
     * Kelompokkan baris hasil parse menjadi dokumen per No.Bukti.
     * Satu No.Bukti pada file = satu dokumen: docno memakai No.Bukti apa adanya,
     * tanggal berlaku dan job diambil dari dokumen tersebut.
     */
    private function stdCostImportGroups(array $rows): array
    {
        $groups = array();
        $errors = array();

        foreach ($rows as $row) {
            $docno  = strtoupper(trim((string) ($row['no_bukti'] ?? '')));
            $date   = trim((string) ($row['activedate'] ?? ''));
            $suffix = strtoupper(trim((string) ($row['kode_suffix'] ?? '')));

            if ($docno === '' || $date === '' || $suffix === '') {
                $errors[] = array(
                    'row'      => (int) ($row['row'] ?? 0),
                    'idbarang' => (string) ($row['idbarang'] ?? ''),
                    'message'  => 'No.Bukti / Tgl Berlaku / kode job tidak lengkap pada baris ini.',
                );
                continue;
            }

            if (!isset($groups[$docno])) {
                $groups[$docno] = array(
                    'docno'       => $docno,
                    'activedate'  => $date,
                    'kode_suffix' => $suffix,
                    'rows'        => array(),
                );
            } elseif ($groups[$docno]['kode_suffix'] !== $suffix) {
                $errors[] = array(
                    'row'      => (int) ($row['row'] ?? 0),
                    'idbarang' => (string) ($row['idbarang'] ?? ''),
                    'message'  => 'Dokumen ' . $docno . ' memuat kode job berbeda (' . $groups[$docno]['kode_suffix'] . ' dan ' . $suffix . ').',
                );
                continue;
            } elseif ($date > $groups[$docno]['activedate']) {
                $groups[$docno]['activedate'] = $date;
            }

            $groups[$docno]['rows'][] = $row;
        }

        foreach ($groups as $docno => $group) {
            $branch = $this->stdCostImportBranchBySuffix($group['kode_suffix']);
            if (empty($branch)) {
                $errors[] = array(
                    'row'      => 0,
                    'idbarang' => '',
                    'message'  => 'Dokumen ' . $docno . ': kode job ' . $group['kode_suffix'] . ' tidak ditemukan pada sc_mst.branchjob.',
                );
                continue;
            }

            $groups[$docno]['cabang']     = strtoupper(trim((string) $branch['idbranch']));
            $groups[$docno]['nmbranch']   = trim((string) $branch['nmbranch']);
            $groups[$docno]['total_item'] = count($group['rows']);
        }

        return array('groups' => $groups, 'errors' => $errors);
    }

    /** Ganti prefiks dokumen (HSC/... => BSC/...) untuk tabel tujuan lain. */
    private function stdCostImportSwapPrefix(string $docno, string $prefix): string
    {
        $parts = explode('/', strtoupper(trim($docno)));
        if (count($parts) > 1) {
            array_shift($parts);

            return strtoupper(trim($prefix)) . '/' . implode('/', $parts);
        }

        return strtoupper(trim($prefix)) . strtoupper(trim($docno));
    }

    /** Cek apakah nomor dokumen sudah dipakai pada tabel tujuan (mst / tmp). */
    private function stdCostImportDocExists(string $target, string $docno): bool
    {
        $cfg = $this->stdCostImportPostingConfig($target);

        if ($this->db->table($cfg['mst'])->where('docno', $docno)->countAllResults() > 0) {
            return true;
        }

        return $this->db->table($cfg['tmp_mst'])->where('docno', $docno)->countAllResults() > 0;
    }

    /** Batch import aktif pada session user. */
    private function stdCostImportBatch(): array
    {
        $batch = $this->session->get('stdcost_import_batch');

        return is_array($batch) ? $batch : array();
    }

    /**
     * Data staging + kroscek untuk halaman import.
     * Satu batch dapat berisi banyak dokumen: satu dokumen per No.Bukti.
     */
    private function stdCostImportStaging(): array
    {
        $summary = array(
            'total_doc'     => 0,
            'total_row'     => 0,
            'total_newcost' => 0.0,
            'total_actual'  => 0.0,
            'total_last'    => 0.0,
            'total_jsa'     => 0,
            'total_non_jsa' => 0,
        );

        $empty = array('headers' => array(), 'rows' => array(), 'errors' => array(), 'summary' => $summary);

        $batch  = $this->stdCostImportBatch();
        $groups = isset($batch['groups']) && is_array($batch['groups']) ? $batch['groups'] : array();
        if (empty($groups)) {
            return $empty;
        }

        $currcode = trim((string) ($batch['currcode'] ?? 'IDR'));
        $docnos   = array();
        $dates    = array();

        foreach ($groups as $group) {
            $docno = trim((string) ($group['docno'] ?? ''));
            if ($docno === '' || empty($group['activedate'])) {
                continue;
            }
            $docnos[]     = $docno;
            $dates[$docno] = trim((string) $group['activedate']);
        }

        if (empty($docnos)) {
            return $empty;
        }

        $placeholders = implode(',', array_fill(0, count($docnos), '?'));
        $params       = array_merge($docnos, array($currcode));

        $headersDb = $this->db->query(
            "SELECT btrim(h.docno) AS docno, h.activedate, btrim(h.currcode) AS currcode, btrim(h.cabang) AS cabang,
                    btrim(h.pemohon) AS pemohon, h.description, h.total_item, h.inputby, h.inputdate,
                    btrim(COALESCE(b.nmbranch, '')) AS nmbranch
               FROM sc_im.history_std_cost_mst h
               LEFT JOIN sc_mst.branchjob b ON btrim(b.idbranch) = btrim(h.cabang)
              WHERE btrim(h.docno) IN ($placeholders) AND btrim(h.currcode) = ?
              ORDER BY h.activedate, btrim(h.docno)",
            $params
        )->getResultArray();

        $rowsDb = $this->db->query(
            "SELECT btrim(d.docno) AS docno, d.activedate, d.id,
                    btrim(d.idbarang) AS idbarang,
                    btrim(d.nmbarang) AS nmbarang,
                    COALESCE(d.batch_reff, '') AS batch_reff,
                    btrim(d.unit) AS unit,
                    COALESCE(d.actualcost, 0) AS actualcost,
                    COALESCE(d.lastcost, 0) AS lastcost,
                    COALESCE(d.newcost, 0) AS newcost,
                    COALESCE(d.description, '') AS keterangan,
                    UPPER(btrim(COALESCE(m.idgroup, ''))) AS idgroup
               FROM sc_im.history_std_cost_dtl d
               LEFT JOIN sc_mst.mbarang m ON btrim(m.idbarang) = btrim(d.idbarang)
              WHERE btrim(d.docno) IN ($placeholders) AND btrim(d.currcode) = ?
              ORDER BY btrim(d.docno), btrim(d.idbarang), d.id",
            $params
        )->getResultArray();

        $headers = array();
        foreach ($headersDb as $headerRow) {
            $docno = trim((string) $headerRow['docno']);
            if (!isset($dates[$docno]) || trim((string) $headerRow['activedate']) !== $dates[$docno]) {
                continue;
            }

            $headerRow['detail_count']  = 0;
            $headerRow['total_newcost'] = 0.0;
            $headerRow['total_jsa']     = 0;
            $headerRow['total_non_jsa'] = 0;
            $headerRow['details']       = array();
            $headers[$docno]            = $headerRow;
        }

        $errors = array();
        $rows   = array();
        $nomor  = 0;
        $adaJsa = 0;
        $adaNon = 0;

        foreach ($rowsDb as $row) {
            $docno = trim((string) $row['docno']);
            if (!isset($headers[$docno]) || trim((string) $row['activedate']) !== $dates[$docno]) {
                continue;
            }

            $nomor++;
            $row['no']     = $nomor;
            $row['target'] = 'STANDART_COST';

            if ($row['idgroup'] === '') {
                $errors[] = array(
                    'row'      => $nomor,
                    'idbarang' => $row['idbarang'],
                    'message'  => 'Barang tidak ditemukan pada master (sc_mst.mbarang).',
                );
            } elseif ($row['idgroup'] === 'JSA') {
                $row['target'] = 'BIAYA_STANDART';
                $adaJsa++;
                $headers[$docno]['total_jsa']++;
            } else {
                $adaNon++;
                $headers[$docno]['total_non_jsa']++;
            }

            $summary['total_row']++;
            $summary['total_newcost'] += (float) $row['newcost'];
            $summary['total_actual']  += (float) $row['actualcost'];
            $summary['total_last']    += (float) $row['lastcost'];

            $headers[$docno]['detail_count']++;
            $headers[$docno]['total_newcost'] += (float) $row['newcost'];
            $headers[$docno]['details'][]      = $row;

            $rows[] = $row;
        }

        // Tandai dokumen yang nomornya sudah dipakai transaksi (dilewati saat simpan final).
        $prefixBsc = strtoupper(trim((string) ($batch['prefix_bsc'] ?? 'BSC')));
        if ($prefixBsc === '') {
            $prefixBsc = 'BSC';
        }

        foreach ($headers as $docno => $headerRow) {
            $headers[$docno]['sudah_ada'] = $this->stdCostImportDocExists('STANDART_COST', $docno)
                || $this->stdCostImportDocExists('BIAYA_STANDART', $this->stdCostImportSwapPrefix($docno, $prefixBsc));
        }

        $summary['total_doc']     = count($headers);
        $summary['total_jsa']     = $adaJsa;
        $summary['total_non_jsa'] = $adaNon;

        return array('headers' => array_values($headers), 'rows' => $rows, 'errors' => $errors, 'summary' => $summary);
    }

    /**
     * Upload file import: validasi lalu tulis staging ke
     * sc_im.history_std_cost_mst / sc_im.history_std_cost_dtl.
     * Belum menyentuh transaksi standart cost.
     */
    public function prosesImportStandartCost()
    {
        set_time_limit(300);
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('production/trans/import_standart_cost');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->stdCostImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak akses input pada menu Standart Cost.');
        }

        $oldBatch = $this->stdCostImportBatch();

        $file = $this->request->getFile('file_import');
        if (!$file || !$file->isValid()) {
            return redirect()->to($redirect)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
            return redirect()->to($redirect)->with('error', 'Format file harus XLSX, XLS, atau CSV.');
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_standart_cost/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama !== '' ? $nama : 'user');
        $newName  = 'stdcost_' . $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportStandartCost gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        $konf      = $this->db->table('sc_mst.konfigurasi_umum')->get()->getRowArray();
        $prefixBsc = strtoupper(trim((string) ($konf['bs'] ?? 'BSC')));
        $currcode  = strtoupper(trim((string) ($konf['currcode'] ?? 'IDR')));
        if ($prefixBsc === '') $prefixBsc = 'BSC';
        if ($currcode === '')  $currcode  = 'IDR';

        try {
            $rows   = $this->stdCostImportReadRows($path, $ext);
            $parsed = $this->stdCostImportParseRows($rows, $currcode);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportStandartCost gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File gagal dibaca: ' . $e->getMessage());
        }

        if (!empty($parsed['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Import dibatalkan karena ada ' . count($parsed['errors']) . ' baris yang belum valid. Perbaiki file lalu unggah ulang.')
                ->with('stdcost_import_errors', $parsed['errors']);
        }

        $dataRows = $parsed['rows'];
        if (empty($dataRows)) {
            return redirect()->to($redirect)->with('error', 'Tidak ada baris valid yang dapat diimport.');
        }

        // Satu No.Bukti pada file = satu dokumen; docno memakai No.Bukti apa adanya.
        $grouped = $this->stdCostImportGroups($dataRows);
        if (!empty($grouped['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Import dibatalkan: ' . $grouped['errors'][0]['message'])
                ->with('stdcost_import_errors', $grouped['errors']);
        }

        $groups = $grouped['groups'];
        if (empty($groups)) {
            return redirect()->to($redirect)->with('error', 'Tidak ada dokumen yang dapat diimport.');
        }

        // Validasi tanggal + periode tutup per dokumen (satu periode per No.Bukti).
        $periodeTutup = array();

        foreach ($groups as $docno => $group) {
            $activedate = trim((string) $group['activedate']);
            if ($activedate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $activedate)) {
                return redirect()->to($redirect)->with('error', 'Tanggal berlaku dokumen ' . $docno . ' tidak valid.');
            }

            $dtlPeriode = $this->m_production->q_cek_periode(date('ym', strtotime($activedate)))->getRowArray();
            if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
                $periodeTutup[$docno] = trim((string) $dtlPeriode['periode']);
            }
        }

        if (!empty($periodeTutup)) {
            $list = array();
            foreach ($periodeTutup as $docno => $periode) {
                $list[] = $docno . ' (periode ' . $periode . ')';
            }

            return redirect()->to($redirect)->with(
                'error',
                'Periode sudah ditutup untuk dokumen: ' . implode(', ', array_slice($list, 0, 10))
                . (count($list) > 10 ? ', ...' : '') . '. Import standart cost tidak dapat dilakukan.'
            );
        }

        $now         = date('Y-m-d H:i:s');
        $description = '';
        $db          = $this->db;

        $db->transBegin();

        try {
            // Bersihkan staging batch sebelumnya (dokumen lama hasil upload sebelum ini).
            $oldGroups = isset($oldBatch['groups']) && is_array($oldBatch['groups']) ? $oldBatch['groups'] : array();
            foreach ($oldGroups as $oldGroup) {
                $oldDocno = trim((string) ($oldGroup['docno'] ?? ''));
                $oldDate  = trim((string) ($oldGroup['activedate'] ?? ''));
                if ($oldDocno === '' || $oldDate === '') {
                    continue;
                }

                $db->table('sc_im.history_std_cost_dtl')->where('docno', $oldDocno)->where('activedate', $oldDate)->delete();
                $db->table('sc_im.history_std_cost_mst')->where('docno', $oldDocno)->where('activedate', $oldDate)->delete();
            }

            $batchGroups = array();
            $detailRows  = array();

            foreach ($groups as $docno => $group) {
                $activedate = trim((string) $group['activedate']);
                $cabang     = strtoupper(trim((string) $group['cabang']));

                // Staging bersifat sementara: dokumen dengan No.Bukti sama ditulis ulang.
                $db->table('sc_im.history_std_cost_dtl')->where('docno', $docno)->where('activedate', $activedate)->delete();
                $db->table('sc_im.history_std_cost_mst')->where('docno', $docno)->where('activedate', $activedate)->delete();

                $insertHeader = $db->table('sc_im.history_std_cost_mst')->insert(array(
                    'docno'       => $docno,
                    'doctype'     => 'HSC',
                    'activedate'  => $activedate,
                    'currcode'    => $currcode,
                    'cabang'      => $cabang,
                    'pemohon'     => $nama,
                    'docdate'     => $activedate,
                    'docref'      => '',
                    'status'      => 'F',
                    'description' => $description,
                    'total_item'  => (int) $group['total_item'],
                    'inputby'     => $nama,
                    'inputdate'   => $now,
                ));

                if (!$insertHeader) {
                    throw new \RuntimeException('Header staging dokumen ' . $docno . ' gagal disimpan.');
                }

                foreach ($group['rows'] as $row) {
                    $detailRows[] = array(
                        'docno'       => $docno,
                        'doctype'     => 'HSC',
                        'activedate'  => $activedate,
                        'currcode'    => $currcode,
                        'idbarang'    => $row['idbarang'],
                        'nmbarang'    => $row['nmbarang'],
                        'batch_reff'  => $row['batch_reff'],
                        'unit'        => $row['unit'],
                        'actualcost'  => $row['actualcost'],
                        'lastcost'    => $row['lastcost'],
                        'newcost'     => $row['newcost'],
                        'description' => $row['keterangan'],
                        'status'      => 'F',
                        'inputby'     => $nama,
                        'inputdate'   => $now,
                        'uniqueid'    => hash('sha256', 'STDCOSTIMPORT|' . $docno . '|' . $row['idbarang'] . '|' . $row['batch_reff'] . '|' . $nama . '|' . $now),
                    );
                }

                $batchGroups[] = array(
                    'docno'       => $docno,
                    'activedate'  => $activedate,
                    'currcode'    => $currcode,
                    'cabang'      => $cabang,
                    'nmbranch'    => trim((string) $group['nmbranch']),
                    'kode_suffix' => strtoupper(trim((string) $group['kode_suffix'])),
                    'total_item'  => (int) $group['total_item'],
                );
            }

            foreach (array_chunk($detailRows, 200) as $chunk) {
                $db->table('sc_im.history_std_cost_dtl')->insertBatch($chunk);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportStandartCost gagal menyimpan staging: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $e->getMessage());
        }

        $this->session->set('stdcost_import_batch', array(
            'groups'     => $batchGroups,
            'currcode'   => $currcode,
            'prefix_bsc' => $prefixBsc,
            'pemohon'    => $nama,
        ));

        $contoh = array();
        foreach (array_slice($batchGroups, 0, 3) as $groupInfo) {
            $contoh[] = $groupInfo['docno'] . ' (' . $groupInfo['total_item'] . ' item, '
                . date('d-m-Y', strtotime($groupInfo['activedate'])) . ')';
        }

        return redirect()->to($redirect)->with(
            'success',
            'Upload berhasil: ' . count($batchGroups) . ' dokumen / ' . count($detailRows)
            . ' baris masuk staging sesuai No.Bukti pada file. Contoh: ' . implode('; ', $contoh)
            . (count($batchGroups) > 3 ? '; ...' : '') . '. Periksa hasil kroscek sebelum simpan final.'
        );
    }

    /** Konfigurasi tabel tujuan posting standart cost / biaya standart. */
    private function stdCostImportPostingConfig(string $target): array
    {
        if ($target === 'BIAYA_STANDART') {
            return array(
                'mst'     => 'sc_mst.biaya_standart_mst',
                'dtl'     => 'sc_mst.biaya_standart_dtl',
                'tmp_mst' => 'sc_tmp.biaya_standart_mst',
                'tmp_dtl' => 'sc_tmp.biaya_standart_dtl',
                'doctype' => 'BIAYA_STANDART',
            );
        }

        return array(
            'mst'     => 'sc_mst.standart_cost_mst',
            'dtl'     => 'sc_mst.standart_cost_dtl',
            'tmp_mst' => 'sc_tmp.standart_cost_mst',
            'tmp_dtl' => 'sc_tmp.standart_cost_dtl',
            'doctype' => 'STDCOST',
        );
    }

    /**
     * Posting satu dokumen (hasil staging satu No.Bukti) ke tabel tujuan:
     * tulis sc_tmp status E, lalu ubah ke status F sehingga trigger database
     * menyalin ke sc_mst dan memperbarui actualcost/lastcost master barang.
     * Nomor dokumen mengikuti No.Bukti pada file.
     */
    private function stdCostImportPostDoc(string $target, string $docno, array $rows, array $group, string $now, string $nama): string
    {
        $db         = $this->db;
        $cfg        = $this->stdCostImportPostingConfig($target);
        $activedate = trim((string) $group['activedate']);
        $cabang     = strtoupper(trim((string) $group['cabang']));

        $db->table($cfg['tmp_dtl'])->where('docno', $docno)->delete();
        $db->table($cfg['tmp_mst'])->where('docno', $docno)->delete();

        $insertHeader = $db->table($cfg['tmp_mst'])->insert(array(
            'docno'         => $docno,
            'doctype'       => $cfg['doctype'],
            'cabang'        => $cabang,
            'pemohon'       => $nama,
            'docdate'       => $activedate,
            'activedate'    => $activedate,
            'docref'        => '',
            'status'        => 'E',
            'description'   => '',
            'penyesuaian_a' => '',
            'penyesuaian_b' => '',
            'dari_bagian'   => '',
            'ajustment'     => false,
            'inputby'       => $nama,
            'inputdate'     => $now,
        ));

        if (!$insertHeader) {
            throw new \RuntimeException('Header staging ' . $cfg['tmp_mst'] . ' untuk ' . $docno . ' gagal disimpan.');
        }

        $details = array();
        $line    = 0;
        foreach ($rows as $row) {
            $line++;
            $details[] = array(
                'docno'       => $docno,
                'doctype'     => $cfg['doctype'],
                'cabang'      => $cabang,
                'docdate'     => $activedate,
                'activedate'  => $activedate,
                'idbarang'    => $row['idbarang'],
                'nmbarang'    => $row['nmbarang'],
                'description' => (string) $row['keterangan'],
                'unit'        => $row['unit'],
                'actualcost'  => round((float) $row['actualcost'], 4),
                'lastcost'    => round((float) $row['lastcost'], 4),
                'newcost'     => round((float) $row['newcost'], 4),
                'status'      => 'E',
                'inputby'     => $nama,
                'inputdate'   => $now,
                'uniqueid'    => hash('sha256', 'STDCOSTIMPORTDTL|' . $docno . '|' . $line . '|' . $row['idbarang'] . '|' . $nama . '|' . $now),
            );
        }

        foreach (array_chunk($details, 200) as $chunk) {
            $db->table($cfg['tmp_dtl'])->insertBatch($chunk);
        }

        // Status E -> F memicu trigger sc_tmp -> sc_mst (termasuk update master barang).
        $db->table($cfg['tmp_mst'])
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->where('status', 'E')
            ->update(array(
                'status'     => 'F',
                'updateby'   => $nama,
                'updatedate' => $now,
            ));

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Posting final dokumen ' . $docno . ' gagal pada database.');
        }

        $jumlahFinal = $db->table($cfg['dtl'])->where('docno', $docno)->countAllResults();
        if ((int) $jumlahFinal !== count($rows)) {
            throw new \RuntimeException(
                'Jumlah detail dokumen ' . $docno . ' tidak sesuai (seharusnya ' . count($rows) . ' baris, ditemukan ' . (int) $jumlahFinal . ').'
            );
        }

        return $docno;
    }

    /**
     * Simpan final import: kroscek ulang staging lalu posting ke tabel tujuan
     * (JSA -> biaya_standart, lainnya -> standart_cost) melalui trigger status
     * E -> F pada tabel sc_tmp. Staging import dibersihkan setelah sukses.
     */
    public function simpanFinalImportStandartCost()
    {
        set_time_limit(300);
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('production/trans/import_standart_cost');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->stdCostImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak akses input pada menu Standart Cost.');
        }

        $batch   = $this->stdCostImportBatch();
        $staging = $this->stdCostImportStaging();

        if (empty($batch['groups']) || empty($staging['rows'])) {
            return redirect()->to($redirect)->with('error', 'Tidak ada data import yang siap disimpan. Silakan unggah file terlebih dahulu.');
        }

        if (!empty($staging['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada baris yang belum valid.')
                ->with('stdcost_import_errors', $staging['errors']);
        }

        $konf      = $this->db->table('sc_mst.konfigurasi_umum')->get()->getRowArray();
        $prefixBsc = strtoupper(trim((string) ($konf['bs'] ?? 'BSC')));
        if ($prefixBsc === '') $prefixBsc = 'BSC';

        $rowsByDoc = array();
        foreach ($staging['rows'] as $row) {
            $rowsByDoc[trim((string) $row['docno'])][] = $row;
        }

        // Validasi periode tutup per dokumen.
        $periodeTutup = array();

        foreach ($batch['groups'] as $group) {
            $docno      = trim((string) ($group['docno'] ?? ''));
            $activedate = trim((string) ($group['activedate'] ?? ''));
            if ($docno === '' || $activedate === '' || empty($rowsByDoc[$docno])) {
                continue;
            }

            $dtlPeriode = $this->m_production->q_cek_periode(date('ym', strtotime($activedate)))->getRowArray();
            if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
                $periodeTutup[] = $docno . ' (periode ' . trim((string) $dtlPeriode['periode']) . ')';
            }
        }

        if (!empty($periodeTutup)) {
            return redirect()->to($redirect)->with(
                'error',
                'Periode sudah ditutup untuk dokumen: ' . implode(', ', array_slice($periodeTutup, 0, 10))
                . (count($periodeTutup) > 10 ? ', ...' : '') . '. Simpan final dibatalkan.'
            );
        }

        $now      = date('Y-m-d H:i:s');
        $db       = $this->db;
        $dokumen  = array();
        $dilewati = array();

        $db->transBegin();

        try {
            foreach ($batch['groups'] as $group) {
                $docno      = trim((string) ($group['docno'] ?? ''));
                $activedate = trim((string) ($group['activedate'] ?? ''));
                $pemohon    = trim((string) ($batch['pemohon'] ?? $nama));

                if ($docno === '' || $activedate === '' || empty($rowsByDoc[$docno])) {
                    continue;
                }

                $split = array('STANDART_COST' => array(), 'BIAYA_STANDART' => array());
                foreach ($rowsByDoc[$docno] as $row) {
                    $target = ($row['target'] ?? '') === 'BIAYA_STANDART' ? 'BIAYA_STANDART' : 'STANDART_COST';
                    $split[$target][] = $row;
                }

                if (!empty($split['STANDART_COST'])) {
                    if ($this->stdCostImportDocExists('STANDART_COST', $docno)) {
                        $dilewati[] = $docno . ' (standart cost)';
                    } else {
                        $dokumen[] = array(
                            'target' => 'STANDART_COST',
                            'docno'  => $this->stdCostImportPostDoc('STANDART_COST', $docno, $split['STANDART_COST'], $group, $now, $pemohon),
                            'item'   => count($split['STANDART_COST']),
                        );
                    }
                }

                if (!empty($split['BIAYA_STANDART'])) {
                    $bscDocno = $this->stdCostImportSwapPrefix($docno, $prefixBsc);

                    if ($this->stdCostImportDocExists('BIAYA_STANDART', $bscDocno)) {
                        $dilewati[] = $bscDocno . ' (biaya standart)';
                    } else {
                        $dokumen[] = array(
                            'target' => 'BIAYA_STANDART',
                            'docno'  => $this->stdCostImportPostDoc('BIAYA_STANDART', $bscDocno, $split['BIAYA_STANDART'], $group, $now, $pemohon),
                            'item'   => count($split['BIAYA_STANDART']),
                        );
                    }
                }

                $db->table('sc_im.history_std_cost_dtl')
                    ->where('docno', $docno)
                    ->where('activedate', $activedate)
                    ->delete();
                $db->table('sc_im.history_std_cost_mst')
                    ->where('docno', $docno)
                    ->where('activedate', $activedate)
                    ->delete();
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi final gagal disimpan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalImportStandartCost gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Simpan final gagal: ' . $e->getMessage());
        }

        foreach ($dokumen as $info) {
            $menuImport = (($info['target'] ?? '') === 'BIAYA_STANDART') ? 'I.R.A.2' : 'I.R.A.1';
            $docImport  = trim((string) ($info['docno'] ?? ''));

            $this->productionLogWrite($docImport, 'I', $menuImport, array_merge(
                $this->productionLogSnapshot($menuImport, $docImport, array(
                    'event'        => 'IMPORT_FINAL',
                    'menu_import'  => 'IMPORT STANDART COST',
                    'jumlah_import' => (int) ($info['item'] ?? 0),
                )),
                array('status' => 'F', 'event' => 'IMPORT_FINAL')
            ));
        }

        $this->session->remove('stdcost_import_batch');

        $contoh = array();
        foreach (array_slice($dokumen, 0, 5) as $info) {
            $contoh[] = $info['docno'] . ' (' . $info['item'] . ' item)';
        }

        $pesan = 'Simpan final selesai: ' . count($dokumen) . ' dokumen / ' . count($staging['rows'])
            . ' baris diposting sesuai No.Bukti.';
        if (!empty($contoh)) {
            $pesan .= ' Contoh: ' . implode('; ', $contoh) . (count($dokumen) > 5 ? '; ...' : '') . '.';
        }
        if (!empty($dilewati)) {
            $pesan .= ' ' . count($dilewati) . ' dokumen dilewati karena nomornya sudah ada pada transaksi: '
                . implode(', ', array_slice($dilewati, 0, 5)) . (count($dilewati) > 5 ? ', ...' : '') . '.';
        }
        $pesan .= ' Staging import sudah dibersihkan.';

        return redirect()->to($redirect)->with(empty($dokumen) ? 'error' : 'success', $pesan);
    }

    /** Batalkan import: hapus staging hasil upload milik session user. */
    public function cancelImportStandartCost()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('production/trans/import_standart_cost');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }

        $batch  = $this->stdCostImportBatch();
        $groups = isset($batch['groups']) && is_array($batch['groups']) ? $batch['groups'] : array();
        if (empty($groups)) {
            $this->session->remove('stdcost_import_batch');

            return redirect()->to($redirect)->with('success', 'Tidak ada staging import yang perlu dibatalkan.');
        }

        $db = $this->db;
        $db->transBegin();

        try {
            $docnos = array();
            foreach ($groups as $group) {
                $docno      = trim((string) ($group['docno'] ?? ''));
                $activedate = trim((string) ($group['activedate'] ?? ''));
                if ($docno === '' || $activedate === '') {
                    continue;
                }

                $db->table('sc_im.history_std_cost_dtl')
                    ->where('docno', $docno)
                    ->where('activedate', $activedate)
                    ->delete();
                $db->table('sc_im.history_std_cost_mst')
                    ->where('docno', $docno)
                    ->where('activedate', $activedate)
                    ->delete();

                $docnos[] = $docno;
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Staging gagal dihapus.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'cancelImportStandartCost gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Batalkan import gagal: ' . $e->getMessage());
        }

        $this->session->remove('stdcost_import_batch');

        $contoh = array_slice($docnos, 0, 5);

        return redirect()->to($redirect)->with(
            'success',
            'Staging import dibatalkan dan dibersihkan: ' . count($docnos) . ' dokumen ('
            . implode(', ', $contoh) . (count($docnos) > 5 ? ', ...' : '') . ').'
        );
    }

    /* =========================================================================
     * IMPORT BOM PRODUCTION
     * -------------------------------------------------------------------------
     * Template : assets/files/template_import_jaccounting/template_import_bom_prd.xlsx
     * Staging  : sc_im.bom_mst_imp / sc_im.bom_dtl_imp
     *            (header diisi otomatis oleh trigger sc_im.fn_bom_dtl_imp_sync_header
     *             -> sc_im.fn_bom_refresh_header, lalu dilengkapi proses import)
     * Final    : draft sc_tmp.bom_mst / sc_tmp.bom_dtl status E -> F; trigger
     *            sc_tmp.tr_tmp_bom_mst menyalin draft ke sc_trx.bom_mst / sc_trx.bom_dtl
     *            dan memberi nomor dokumen baru bila nomor sudah dipakai.
     * ========================================================================= */

    public function import_bom()
    {
        $data['title'] = 'Import BOM Production';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu     = 'I.R.A.3';
        $versirelease = 'I.R.A.3/01';
        $releasedate  = date('2025-04-12 00:00:00');

        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x       = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x']        = $x['rows'];
        $data['y']        = $x['res'];
        $data['t']        = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version']  = $versidb;
        $data['nama']     = $nama;

        $role              = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $message = '';
        $success = $this->session->getFlashdata('success');
        $error   = $this->session->getFlashdata('error');
        if (!empty($success)) $message .= "<div class='alert alert-success'>" . $success . "</div>";
        if (!empty($error))   $message .= "<div class='alert alert-danger'>" . $error . "</div>";
        $data['message'] = $message;

        $flashErrors = $this->session->getFlashdata('bom_import_errors');
        $staging     = $this->bomImportStaging();

        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors) ? $flashErrors : $staging['errors'];
        // Staging disusun master-detail: tiap dokumen (No.Bukti) membawa daftar detailnya.
        $data['docs']     = $staging['headers'];
        $data['summary']  = $staging['summary'];
        $data['canSave']  = (!empty($staging['rows']) && empty($staging['errors']) && $this->bomImportCanInput());
        $data['canInput'] = $this->bomImportCanInput();
        $data['branches'] = $this->bomImportBranches();

        return $this->template->render('production/bom/v_import_bom_prd', $data);
    }

    /**
     * Unduh template import BOM.
     * Template memakai file template_import_bom_prd.xlsx pada folder
     * assets/files/template_import_jaccounting.
     */
    public function templateImportBom()
    {
        $redirect = base_url('production/trans/import_bom_prd');
        $path     = FCPATH . 'assets/files/template_import_jaccounting/template_import_bom_prd.xlsx';

        if (!is_file($path)) {
            return redirect()->to($redirect)->with('error', 'File template template_import_bom_prd.xlsx tidak ditemukan pada folder template.');
        }

        return $this->response->download($path, null, true);
    }

    /** Hak akses input pada menu BOM (I.R.A.3). */
    private function bomImportAccess(): array
    {
        $role = trim((string) $this->session->get('roleid'));
        $row  = $this->m_role->detail_user_akses($role, 'I.R.A.3')->getRowArray();

        return is_array($row) ? $row : array();
    }

    private function bomImportCanInput(): bool
    {
        $akses = $this->bomImportAccess();

        return isset($akses['a_input']) && trim((string) $akses['a_input']) === 't';
    }

    /** Info batch upload terakhir (nomor dokumen staging) yang disimpan di session. */
    private function bomImportBatch(): array
    {
        $batch = $this->session->get('bom_import_batch');

        return is_array($batch) ? $batch : array();
    }

    /** Daftar cabang: idbranch => nmbranch (sc_mst.branchjob). */
    private function bomImportBranches(): array
    {
        $rows = $this->db->query("SELECT btrim(idbranch) AS idbranch, btrim(nmbranch) AS nmbranch
                                    FROM sc_mst.branchjob
                                   ORDER BY btrim(idbranch)")->getResultArray();
        $out  = array();
        foreach ($rows as $row) {
            $id = trim((string) $row['idbranch']);
            if ($id === '') {
                continue;
            }
            $out[$id] = trim((string) $row['nmbranch']);
        }

        return $out;
    }

    /**
     * Terjemahkan kolom CABANG pada file (nama cabang / kode / kode pada No.Bukti)
     * menjadi idbranch: PT JATIM TAMAN STEEL MFG / PT -> 01, PLANT I / PA -> 01.01,
     * PLANT II / PB -> 01.02.
     */
    private function bomImportBranchId(string $value, array $branches): string
    {
        $raw = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $value)));
        if ($raw === '') {
            return '';
        }

        foreach ($branches as $id => $nm) {
            if ($raw === strtoupper(trim((string) $id)) || $raw === strtoupper(trim((string) $nm))) {
                return (string) $id;
            }
        }

        $alias = array(
            'PT'       => '01',
            'PA'       => '01.01',
            'PB'       => '01.02',
            'PLANT 1'  => '01.01',
            'PLANT 2'  => '01.02',
            'PLANT I'  => '01.01',
            'PLANT II' => '01.02',
        );

        return $alias[$raw] ?? '';
    }

    /**
     * Kontrak kolom template import_bom_prd.xlsx:
     * A CABANG | B NO.BUKTI | C TANGGAL | D IDBARANG (barang jadi) |
     * E KETERANGAN HEADER | F BUILD FOR | G MINIMUM QTY | H SATUAN |
     * I IDBARANG (detail) | J NAMA BARANG | K JENIS (MATERIAL/COST/WIP) |
     * L QTY | M SATUAN DETAIL | N STANDART COST OTOMATIS | O STANDART COST OTOMATIS.
     */
    private function bomImportColumnMap(): array
    {
        return array(
            'CABANG'                                         => array('cabang_row'),
            'NOBUKTI'                                        => array('docno'),
            'NO BUKTI'                                       => array('docno'),
            'NOMOR BUKTI'                                    => array('docno'),
            'TANGGAL'                                        => array('docdate_row'),
            'TGL'                                            => array('docdate_row'),
            'TANGGAL DOKUMEN'                                => array('docdate_row'),
            'IDBARANG'                                       => array('idbarang_jadi', 'idbarang'),
            'ID BARANG'                                      => array('idbarang_jadi', 'idbarang'),
            'KODE BARANG'                                    => array('idbarang_jadi', 'idbarang'),
            'KETERANGAN HEADER BISA SAMA DENGAN NAMA BARANG' => array('keterangan'),
            'KETERANGAN HEADER'                              => array('keterangan'),
            'KETERANGAN'                                     => array('keterangan'),
            'BUILD FOR'                                      => array('buildfor'),
            'BUILDFOR'                                       => array('buildfor'),
            'MINIMUM QTY'                                    => array('minimumqty'),
            'MINIMUMQTY'                                     => array('minimumqty'),
            'SATUAN'                                         => array('buildunit'),
            'SATUAN HEADER'                                  => array('buildunit'),
            'NAMA BARANG'                                    => array('nmbarang_file'),
            'NAMA'                                           => array('nmbarang_file'),
            'JENIS'                                          => array('doctype_detail'),
            'TYPE'                                           => array('doctype_detail'),
            'TIPE'                                           => array('doctype_detail'),
            'QTY'                                            => array('qty'),
            'QUANTITY'                                       => array('qty'),
            'SATUAN DETAIL'                                  => array('unit'),
            'STANDART COST OTOMATIS'                         => array('standartcost_file', 'totalcost_file'),
            'STANDARD COST OTOMATIS'                         => array('standartcost_file', 'totalcost_file'),
            'STANDART COST'                                  => array('standartcost_file', 'totalcost_file'),
            'STANDARD COST'                                  => array('standartcost_file', 'totalcost_file'),
        );
    }

    /** Posisi kolom bawaan template (0 = kolom A). */
    private function bomImportDefaultPositions(): array
    {
        return array(
            'cabang_row'        => 0,
            'docno'             => 1,
            'docdate_row'       => 2,
            'idbarang_jadi'     => 3,
            'keterangan'        => 4,
            'buildfor'          => 5,
            'minimumqty'        => 6,
            'buildunit'         => 7,
            'idbarang'          => 8,
            'nmbarang_file'     => 9,
            'doctype_detail'    => 10,
            'qty'               => 11,
            'unit'              => 12,
            'standartcost_file' => 13,
            'totalcost_file'    => 14,
        );
    }

    /** Normalisasi judul kolom: huruf besar, tanpa tanda baca, spasi tunggal. */
    private function bomImportNormHeader($value): string
    {
        $v = strtoupper(trim((string) $value));
        $v = str_replace(array("\xc2\xa0", "\r", "\n", "\t"), ' ', $v);
        $v = preg_replace('/[^A-Z0-9 ]/', ' ', $v);
        $v = preg_replace('/\s+/', ' ', (string) $v);

        return trim((string) $v);
    }

    /**
     * Peta judul kolom -> posisi kolom pada baris header file. Kolom yang tidak
     * ditemukan memakai posisi bawaan template sehingga template lama tetap terbaca.
     */
    private function bomImportHeaderMap(array $cells): array
    {
        $map   = array();
        $spec  = $this->bomImportColumnMap();
        $isian = array();
        $urut  = array();

        foreach ($cells as $index => $cell) {
            $judul = $this->bomImportNormHeader($cell);
            if ($judul === '' || !isset($spec[$judul])) {
                continue;
            }

            // Judul yang muncul lebih dari sekali (IDBARANG header & detail,
            // STANDART COST OTOMATIS kiri & kanan) dipetakan berurutan sesuai
            // daftar kolom pada kontrak template.
            $ke   = isset($urut[$judul]) ? $urut[$judul] : 0;
            $keys = $spec[$judul];

            if (!isset($keys[$ke])) {
                continue;
            }

            $key = $keys[$ke];
            if (!isset($map[$key])) {
                $map[$key] = (int) $index;
                $isian[]   = (int) $index;
            }
            $urut[$judul] = $ke + 1;
        }

        foreach ($this->bomImportDefaultPositions() as $key => $position) {
            if (isset($map[$key])) {
                continue;
            }
            while (in_array($position, $isian, true)) {
                $position++;
            }
            $map[$key] = $position;
            $isian[]   = $position;
        }

        return $map;
    }

    /** Baca file import (xlsx / xls / csv) menjadi array baris tanpa kunci kolom. */
    private function bomImportReadRows(string $path, string $ext): array
    {
        if ($ext === 'csv') {
            $rows   = array();
            $handle = fopen($path, 'r');
            if ($handle === false) {
                return array();
            }
            $first     = fgets($handle);
            $delimiter = (strpos((string) $first, ';') !== false && strpos((string) $first, ',') === false) ? ';' : ',';
            rewind($handle);
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = $data;
            }
            fclose($handle);

            return $rows;
        }

        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            throw new \RuntimeException('Library PhpSpreadsheet tidak tersedia untuk membaca file Excel.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $fallback    = array();

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) {
                $fallback = $rows;
            }

            foreach (array_slice($rows, 0, 10) as $row) {
                $judul = array();
                foreach ((array) $row as $cell) {
                    $judul[] = $this->bomImportNormHeader($cell);
                }
                if (in_array('NOBUKTI', $judul, true) && in_array('JENIS', $judul, true)) {
                    return $rows;
                }
            }
        }

        return $fallback;
    }

    /**
     * Pass 1: baca baris file menjadi dokumen BOM (header + detail mentah).
     * Satu No.Bukti = satu dokumen. Kolom A..H dibaca dari baris pertama
     * dokumen, kolom I..O menjadi baris detail. Baris tanpa No.Bukti, tanpa
     * IDBARANG detail, dan tanpa QTY (mis. baris petunjuk pada template)
     * dilewati.
     */
    private function bomImportParseRows(array $rows, array $branches): array
    {
        $docs     = array();
        $errors   = array();
        $map      = null;
        $totalRow = 0;

        foreach ($rows as $i => $row) {
            $row   = array_values((array) $row);
            $judul = array();
            foreach ($row as $cell) {
                $judul[] = $this->bomImportNormHeader($cell);
            }

            if (in_array('NOBUKTI', $judul, true) && in_array('JENIS', $judul, true)) {
                $map = $this->bomImportHeaderMap($row);
                continue;
            }

            if ($map === null) {
                continue;
            }

            $ambil = function ($key) use ($row, $map) {
                $idx = $map[$key] ?? null;

                return ($idx === null || !array_key_exists($idx, $row)) ? '' : $row[$idx];
            };

            $baris  = $i + 1;
            $docno  = strtoupper(trim((string) $ambil('docno')));
            $idJadi = strtoupper(trim((string) $ambil('idbarang_jadi')));
            $idDtl  = strtoupper(trim((string) $ambil('idbarang')));
            $jenis  = strtoupper(trim((string) $ambil('doctype_detail')));
            $qty    = $this->stdCostImportParseAmount($ambil('qty'));

            if ($docno === '' && $idDtl === '' && $qty <= 0) {
                continue;
            }

            $totalRow++;

            if ($docno === '') {
                $errors[] = array('row' => $baris, 'idbarang' => $idDtl, 'docno' => '', 'message' => 'NOBUKTI wajib diisi pada setiap baris detail.');
                continue;
            }
            if (strlen($docno) > 30) {
                $errors[] = array('row' => $baris, 'idbarang' => $idDtl, 'docno' => $docno, 'message' => 'NOBUKTI maksimal 30 karakter.');
                continue;
            }

            if (!isset($docs[$docno])) {
                $cabangRaw    = trim((string) $ambil('cabang_row'));
                $docs[$docno] = array(
                    'docno'       => $docno,
                    'cabang'      => $this->bomImportBranchId($cabangRaw, $branches),
                    'cabang_raw'  => $cabangRaw,
                    'docdate'     => $this->stdCostImportParseDateCell($ambil('docdate_row')),
                    'idbarang'    => $idJadi,
                    'keterangan'  => strtoupper(trim((string) $ambil('keterangan'))),
                    'buildfor'    => $this->stdCostImportParseAmount($ambil('buildfor')),
                    'minimumqty'  => $this->stdCostImportParseAmount($ambil('minimumqty')),
                    'buildunit'   => strtoupper(trim((string) $ambil('buildunit'))),
                    'ttlmaterial' => 0.0,
                    'ttlcost'     => 0.0,
                    'ttlwip'      => 0.0,
                    'ttlprice'    => 0.0,
                    'details'     => array(),
                );
            }

            if ($docs[$docno]['idbarang'] === '' && $idJadi !== '') {
                $docs[$docno]['idbarang'] = $idJadi;
            }

            $docs[$docno]['details'][] = array(
                'row'            => $baris,
                'doctype_detail' => $jenis === '' ? 'MATERIAL' : $jenis,
                'idbarang'       => $idDtl,
                'nmbarang'       => strtoupper(trim((string) $ambil('nmbarang_file'))),
                'qty'            => $qty,
                'unit'           => strtoupper(trim((string) $ambil('unit'))),
                'cost_file'      => $this->stdCostImportParseAmount($ambil('standartcost_file')),
                'total_file'     => $this->stdCostImportParseAmount($ambil('totalcost_file')),
            );
        }

        return array('docs' => $docs, 'errors' => $errors, 'total_row' => $totalRow);
    }

    /** Peta master barang (nama, group, satuan) untuk validasi baris import BOM. */
    private function bomImportMasterMap(array $idbarang): array
    {
        $map = array();
        $ids = array_values(array_unique(array_filter(array_map('trim', array_map('strval', $idbarang)))));

        foreach (array_chunk($ids, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql          = 'SELECT btrim(idbarang) AS idbarang, '
                . 'btrim(nmbarang) AS nmbarang, btrim(idgroup) AS idgroup, btrim(unit) AS unit '
                . 'FROM sc_mst.mbarang WHERE btrim(idbarang) IN (' . $placeholders . ')';

            foreach ($this->db->query($sql, $chunk)->getResultArray() as $row) {
                $map[trim((string) $row['idbarang'])] = array(
                    'nmbarang' => trim((string) $row['nmbarang']),
                    'idgroup'  => strtoupper(trim((string) $row['idgroup'])),
                    'unit'     => trim((string) $row['unit']),
                );
            }
        }

        return $map;
    }

    /**
     * Standart cost terakhir (status F) per barang. Barang grup JSA memakai
     * sc_mst.biaya_standart_dtl, selain itu sc_mst.standart_cost_dtl.
     */
    private function bomImportCostMap(array $idbarang, array $master): array
    {
        $map = array();
        $jsa = array();
        $non = array();

        foreach (array_unique(array_filter(array_map('trim', array_map('strval', $idbarang)))) as $id) {
            if (isset($master[$id]) && $master[$id]['idgroup'] === 'JSA') {
                $jsa[] = $id;
            } else {
                $non[] = $id;
            }
        }

        $sumber = array(
            array('table' => 'sc_mst.standart_cost_dtl', 'ids' => $non),
            array('table' => 'sc_mst.biaya_standart_dtl', 'ids' => $jsa),
        );

        foreach ($sumber as $cfg) {
            foreach (array_chunk($cfg['ids'], 500) as $chunk) {
                if (empty($chunk)) {
                    continue;
                }

                $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                $sql          = 'SELECT idbarang, newcost FROM ('
                    . 'SELECT btrim(a.idbarang) AS idbarang, COALESCE(a.newcost, 0) AS newcost, '
                    . 'ROW_NUMBER() OVER (PARTITION BY btrim(a.idbarang) ORDER BY a.activedate DESC) AS rn '
                    . 'FROM ' . $cfg['table'] . ' a '
                    . "WHERE a.status = 'F' AND btrim(a.idbarang) IN (" . $placeholders . ')'
                    . ') x WHERE rn = 1';

                foreach ($this->db->query($sql, $chunk)->getResultArray() as $row) {
                    $map[trim((string) $row['idbarang'])] = (float) $row['newcost'];
                }
            }
        }

        return $map;
    }

    /**
     * Pass 2: validasi dokumen + detail, lengkapi nama barang / satuan /
     * standart cost kosong dari master, lalu hitung total header.
     * Mengembalikan array('docs' => dokumen valid, 'errors' => temuan, 'summary' => ringkasan).
     */
    private function bomImportValidate(array $docs, array $errors): array
    {
        $summary = array(
            'total_doc'      => count($docs),
            'total_row'      => 0,
            'valid_doc'      => 0,
            'valid_row'      => 0,
            'total_material' => 0.0,
            'total_cost'     => 0.0,
            'total_wip'      => 0.0,
            'total_price'    => 0.0,
        );

        foreach ($docs as $doc) {
            $summary['total_row'] += count($doc['details']);
        }

        if (empty($docs)) {
            return array('docs' => array(), 'errors' => $errors, 'summary' => $summary);
        }

        $ids = array();
        foreach ($docs as $doc) {
            $ids[] = $doc['idbarang'];
            foreach ($doc['details'] as $dtl) {
                $ids[] = $dtl['idbarang'];
            }
        }

        $master  = $this->bomImportMasterMap($ids);
        $costMap = $this->bomImportCostMap($ids, $master);
        $periode = array();
        $valid   = array();

        foreach ($docs as $docno => $doc) {
            $docError = 0;
            // Nomor baris pertama dokumen pada file: dipakai sebagai acuan temuan
            // tingkat dokumen agar pengguna mudah menemukan barisnya.
            $refRow = !empty($doc['details']) ? (int) $doc['details'][0]['row'] : '';

            if ($doc['cabang'] === '') {
                $errors[] = array('row' => $refRow, 'docno' => $docno, 'idbarang' => '', 'message' => 'Dokumen ' . $docno . ': CABANG "' . $doc['cabang_raw'] . '" tidak dikenali (gunakan PT / PLANT I / PLANT II).');
                $docError++;
            }

            if ($doc['docdate'] === '') {
                $errors[] = array('row' => $refRow, 'docno' => $docno, 'idbarang' => '', 'message' => 'Dokumen ' . $docno . ': TANGGAL dokumen tidak valid (gunakan dd/mm/yyyy atau yyyy-mm-dd).');
                $docError++;
            } else {
                $kodePeriode = date('ym', strtotime($doc['docdate']));
                if (!array_key_exists($kodePeriode, $periode)) {
                    $rowPeriode = $this->m_production->q_cek_periode($kodePeriode)->getRowArray();
                    $periode[$kodePeriode] = array(
                        'label' => $rowPeriode ? trim((string) $rowPeriode['periode']) : $kodePeriode,
                        'tutup' => $rowPeriode && strtoupper(trim((string) $rowPeriode['flagproses'])) === 'TUTUP',
                    );
                }

                if ($periode[$kodePeriode]['tutup']) {
                    $errors[] = array('row' => $refRow, 'docno' => $docno, 'idbarang' => '', 'message' => 'Dokumen ' . $docno . ': periode ' . $periode[$kodePeriode]['label'] . ' sudah ditutup.');
                    $docError++;
                }
            }

            // Catatan: No.Bukti yang sudah terdaftar pada transaksi BOM TIDAK
            // ditolak. Trigger sc_tmp.tr_tmp_bom_mst otomatis memberi nomor baru
            // saat simpan final (mis. BOM/2612/PT0001 -> BOM/2612/PT0002).

            if ($doc['idbarang'] === '') {
                $errors[] = array('row' => $refRow, 'docno' => $docno, 'idbarang' => '', 'message' => 'Dokumen ' . $docno . ': IDBARANG barang jadi (kolom D) wajib diisi.');
                $docError++;
            } elseif (!isset($master[$doc['idbarang']])) {
                $errors[] = array('row' => $refRow, 'docno' => $docno, 'idbarang' => $doc['idbarang'], 'message' => 'Dokumen ' . $docno . ': IDBARANG ' . $doc['idbarang'] . ' tidak ditemukan pada master barang.');
                $docError++;
            } else {
                $doc['nmbarang'] = $master[$doc['idbarang']]['nmbarang'];
                if ($doc['buildunit'] === '') {
                    $doc['buildunit'] = $master[$doc['idbarang']]['unit'];
                }
            }

            $details = array();

            foreach ($doc['details'] as $dtl) {
                $jenis = strtoupper(trim((string) $dtl['doctype_detail']));
                $id    = trim((string) $dtl['idbarang']);
                $nmDtl = trim((string) $dtl['nmbarang']);
                $qty   = (float) $dtl['qty'];

                if (!in_array($jenis, array('MATERIAL', 'COST', 'WIP'), true)) {
                    $errors[] = array('row' => $dtl['row'], 'docno' => $docno, 'idbarang' => $id, 'message' => 'JENIS "' . $jenis . '" tidak dikenal (MATERIAL / COST / WIP).');
                    $docError++;
                    continue;
                }

                // MATERIAL wajib memakai kode barang master; COST / WIP boleh
                // berupa biaya bebas (cukup nama barang).
                if ($jenis === 'MATERIAL' && $id === '') {
                    $errors[] = array('row' => $dtl['row'], 'docno' => $docno, 'idbarang' => '', 'message' => 'IDBARANG detail (kolom I) wajib diisi untuk baris MATERIAL.');
                    $docError++;
                    continue;
                }
                if ($id !== '' && !isset($master[$id])) {
                    $errors[] = array('row' => $dtl['row'], 'docno' => $docno, 'idbarang' => $id, 'message' => 'IDBARANG ' . $id . ' tidak ditemukan pada master barang.');
                    $docError++;
                    continue;
                }
                if ($id === '' && $nmDtl === '') {
                    $errors[] = array('row' => $dtl['row'], 'docno' => $docno, 'idbarang' => '', 'message' => 'NAMA BARANG (kolom J) wajib diisi untuk baris COST / WIP tanpa IDBARANG.');
                    $docError++;
                    continue;
                }
                if ($qty <= 0) {
                    $errors[] = array('row' => $dtl['row'], 'docno' => $docno, 'idbarang' => $id, 'message' => 'QTY harus lebih besar dari 0.');
                    $docError++;
                    continue;
                }

                $cost = (float) $dtl['cost_file'];
                if ($cost <= 0 && (float) $dtl['total_file'] > 0) {
                    $cost = (float) $dtl['total_file'] / $qty;
                }
                if ($cost <= 0 && isset($costMap[$id])) {
                    $cost = (float) $costMap[$id];
                }

                $unit = (string) $dtl['unit'];
                if ($unit === '' && isset($master[$id])) {
                    $unit = $master[$id]['unit'];
                }

                $details[] = array(
                    'source_row'     => (int) $dtl['row'],
                    'doctype_detail' => $jenis,
                    'idbarang'       => $id,
                    'nmbarang'       => isset($master[$id]) ? $master[$id]['nmbarang'] : $nmDtl,
                    'qty'            => round($qty, 4),
                    'unit'           => $unit,
                    'standartcost'   => round($cost, 4),
                    'totalcost'      => round($qty * $cost, 2),
                );
            }

            if ($docError > 0) {
                continue;
            }
            if (empty($details)) {
                $errors[] = array('row' => $refRow, 'docno' => $docno, 'idbarang' => $doc['idbarang'], 'message' => 'Dokumen ' . $docno . ': tidak memiliki baris detail yang valid.');
                continue;
            }

            $ttlMaterial = 0.0;
            $ttlCost     = 0.0;
            $ttlWip      = 0.0;

            foreach ($details as $dtl) {
                if ($dtl['doctype_detail'] === 'MATERIAL') {
                    $ttlMaterial += $dtl['totalcost'];
                } elseif ($dtl['doctype_detail'] === 'COST') {
                    $ttlCost += $dtl['totalcost'];
                } else {
                    $ttlWip += $dtl['totalcost'];
                }
            }

            $doc['details']     = $details;
            $doc['total_item']  = count($details);
            $doc['ttlmaterial'] = round($ttlMaterial, 2);
            $doc['ttlcost']     = round($ttlCost, 2);
            $doc['ttlwip']      = round($ttlWip, 2);
            $doc['ttlprice']    = round($ttlMaterial + $ttlCost + $ttlWip, 2);

            $valid[$docno] = $doc;

            $summary['valid_doc']++;
            $summary['valid_row']      += $doc['total_item'];
            $summary['total_material'] += $doc['ttlmaterial'];
            $summary['total_cost']     += $doc['ttlcost'];
            $summary['total_wip']      += $doc['ttlwip'];
            $summary['total_price']    += $doc['ttlprice'];
        }

        foreach (array('total_material', 'total_cost', 'total_wip', 'total_price') as $key) {
            $summary[$key] = round($summary[$key], 2);
        }

        return array('docs' => $valid, 'errors' => $errors, 'summary' => $summary);
    }

    /**
     * Baca staging import BOM (sc_im.bom_mst_imp + sc_im.bom_dtl_imp) lalu
     * susun master-detail untuk halaman kroscek. Header dibuat otomatis oleh
     * trigger detail, sehingga cabang / barang jadi diisi ulang oleh proses
     * import setelah detail tersimpan.
     */
    private function bomImportStaging(): array
    {
        $headers = $this->db->query(
            'SELECT idurut, btrim(docno) AS docno, btrim(cabang) AS cabang, docdate, '
            . 'btrim(idbarang_jadi) AS idbarang_jadi, COALESCE(nmbarang_jadi, \'\') AS nmbarang_jadi, '
            . 'COALESCE(keterangan, \'\') AS keterangan, COALESCE(buildfor, 0) AS buildfor, '
            . 'COALESCE(minimumqty, 0) AS minimumqty, btrim(buildunit) AS buildunit, '
            . 'COALESCE(ttlmaterial, 0) AS ttlmaterial, COALESCE(ttlcost, 0) AS ttlcost, '
            . 'COALESCE(ttlwip, 0) AS ttlwip, COALESCE(ttlprice, 0) AS ttlprice, '
            . 'COALESCE(total_item, 0) AS total_item, btrim(status) AS status '
            . 'FROM sc_im.bom_mst_imp ORDER BY docno'
        )->getResultArray();

        $details = $this->db->query(
            'SELECT btrim(docno) AS docno, btrim(doctype_detail) AS doctype_detail, '
            . 'btrim(idbarang) AS idbarang, COALESCE(nmbarang, \'\') AS nmbarang, '
            . 'COALESCE(description, \'\') AS description, COALESCE(qty, 0) AS qty, '
            . 'btrim(unit) AS unit, COALESCE(standartcost, 0) AS standartcost, '
            . 'COALESCE(totalcost, 0) AS totalcost, COALESCE(newcost, 0) AS newcost '
            . 'FROM sc_im.bom_dtl_imp ORDER BY docno, idurut'
        )->getResultArray();

        $perDoc = array();
        foreach ($details as $row) {
            $perDoc[$row['docno']][] = $row;
        }

        $errors = array();

        // Kroscek duplikat bersifat informasi (bukan temuan): No.Bukti yang sudah
        // terdaftar pada transaksi BOM tetap boleh diimport karena trigger
        // sc_tmp.tr_tmp_bom_mst memberi nomor baru saat simpan final.
        $trxDup = array();
        try {
            $trxDup = $this->bomImportTrxDocnos(array_map(static function ($header) {
                return (string) ($header['docno'] ?? '');
            }, $headers));
        } catch (\Throwable $e) {
            log_message('error', 'bomImportStaging gagal cek nomor transaksi: {pesan}', ['pesan' => $e->getMessage()]);
        }

        foreach ($headers as $i => $header) {
            $docno = $header['docno'];

            $headers[$i]['details']  = isset($perDoc[$docno]) ? $perDoc[$docno] : array();
            $headers[$i]['renumber'] = isset($trxDup[$docno]);

            if ($header['cabang'] === '') {
                $errors[] = array('row' => '', 'docno' => $docno, 'idbarang' => '', 'message' => 'Dokumen ' . $docno . ': cabang belum terisi pada staging.');
            }
            if ($header['idbarang_jadi'] === '') {
                $errors[] = array('row' => '', 'docno' => $docno, 'idbarang' => '', 'message' => 'Dokumen ' . $docno . ': barang jadi belum terisi pada staging.');
            }
            if (trim((string) $header['docdate']) === '') {
                $errors[] = array('row' => '', 'docno' => $docno, 'idbarang' => '', 'message' => 'Dokumen ' . $docno . ': tanggal dokumen belum terisi pada staging.');
            }
            if (empty($headers[$i]['details'])) {
                $errors[] = array('row' => '', 'docno' => $docno, 'idbarang' => '', 'message' => 'Dokumen ' . $docno . ': belum memiliki detail.');
            } elseif ((int) $header['total_item'] !== count($headers[$i]['details'])) {
                $errors[] = array(
                    'row'     => '',
                    'docno'   => $docno,
                    'idbarang' => '',
                    'message' => 'Dokumen ' . $docno . ': jumlah item header (' . (int) $header['total_item']
                        . ') tidak sama dengan baris detail staging (' . count($headers[$i]['details']) . ').',
                );
            }
        }

        $summary = array(
            'total_doc'      => count($headers),
            'total_row'      => count($details),
            'total_material' => 0.0,
            'total_cost'     => 0.0,
            'total_wip'      => 0.0,
            'total_price'    => 0.0,
        );

        foreach ($headers as $header) {
            $summary['total_material'] += (float) $header['ttlmaterial'];
            $summary['total_cost']     += (float) $header['ttlcost'];
            $summary['total_wip']      += (float) $header['ttlwip'];
            $summary['total_price']    += (float) $header['ttlprice'];
        }

        foreach (array('total_material', 'total_cost', 'total_wip', 'total_price') as $key) {
            $summary[$key] = round($summary[$key], 2);
        }

        return array('headers' => $headers, 'rows' => $details, 'errors' => $errors, 'summary' => $summary);
    }

    /** Daftar nomor dokumen yang sedang berada di staging BOM. */
    private function bomImportStagedDocnos(): array
    {
        $rows = $this->db->query('SELECT btrim(docno) AS docno FROM sc_im.bom_mst_imp ORDER BY docno')->getResultArray();
        $out  = array();

        foreach ($rows as $row) {
            $docno = trim((string) $row['docno']);
            if ($docno !== '') {
                $out[] = $docno;
            }
        }

        return $out;
    }

    /**
     * Nomor dokumen yang sudah terdaftar pada transaksi BOM
     * (sc_trx.bom_mst / sc_trx.bom_dtl). Dipakai sebagai informasi pada kroscek:
     * dokumen dengan nomor ini akan diberi nomor baru oleh trigger saat simpan
     * final (badge "Nomor Baru"), bukan sebagai temuan yang memblokir.
     *
     * @return array<string,bool> peta docno => true
     */
    private function bomImportTrxDocnos(array $docnos): array
    {
        $list = array();
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $list[$docno] = true;
            }
        }

        $list = array_keys($list);
        $out  = array();

        foreach (array_chunk($list, 300) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql          = 'SELECT btrim(docno) AS docno FROM sc_trx.bom_mst WHERE btrim(docno) IN (' . $placeholders . ')'
                . ' UNION '
                . 'SELECT btrim(docno) AS docno FROM sc_trx.bom_dtl WHERE btrim(docno) IN (' . $placeholders . ')';

            foreach ($this->db->query($sql, array_merge($chunk, $chunk))->getResultArray() as $row) {
                $docno = trim((string) $row['docno']);
                if ($docno !== '') {
                    $out[$docno] = true;
                }
            }
        }

        return $out;
    }

    /** Hapus staging (detail lalu header) untuk daftar nomor dokumen. */
    private function bomImportPurgeStaging(array $docnos): void
    {
        foreach (array_unique($docnos) as $docno) {
            $docno = trim((string) $docno);
            if ($docno === '') {
                continue;
            }

            $this->db->query('DELETE FROM sc_im.bom_dtl_imp WHERE btrim(docno) = ?', array($docno));
            $this->db->query('DELETE FROM sc_im.bom_mst_imp WHERE btrim(docno) = ?', array($docno));
        }
    }

    /**
     * Bersihkan seluruh tabel temporary import BOM sebelum unggahan baru
     * ditulis, agar sisa staging / draft dari proses sebelumnya tidak ikut
     * tampil pada kroscek. Detail dihapus lebih dulu: trigger
     * sc_im.fn_bom_dtl_imp_sync_header ikut membersihkan header terkait.
     */
    private function bomImportPurgeAllStaging(): void
    {
        $this->db->query('DELETE FROM sc_im.bom_dtl_imp');
        $this->db->query('DELETE FROM sc_im.bom_mst_imp');
    }

    /** Ringkasan error database terakhir: kode + pesan (untuk pesan ke pengguna). */
    private function bomImportDbMessage(): string
    {
        $err = $this->db->error();

        if (empty($err['code']) && empty($err['message'])) {
            return '';
        }

        return trim(((int) ($err['code'] ?? 0)) . ': ' . (string) ($err['message'] ?? ''));
    }

    /** Normalisasi tanggal hasil staging (pg date) agar aman saat di-insert. */
    private function bomImportDbDate($value, string $fallback = ''): string
    {
        $value = trim((string) $value);

        if ($value === '' || strtoupper($value) === 'NULL') {
            return $fallback;
        }

        $ts = strtotime($value);

        return $ts === false ? $fallback : date('Y-m-d', $ts);
    }

    /**
     * Batalkan import: bersihkan staging BOM (nomor dokumen pada batch terakhir,
     * atau seluruh staging bila batch tidak tercatat).
     */
    public function cancelImportBom()
    {
        $redirect = base_url('production/trans/import_bom_prd');
        $nama     = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->bomImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak akses input pada menu BOM.');
        }

        $batch  = $this->bomImportBatch();
        $docnos = isset($batch['docs']) && is_array($batch['docs']) ? $batch['docs'] : array();
        $docnos = array_values(array_filter(array_map('trim', array_map('strval', $docnos))));

        if (empty($docnos)) {
            $docnos = $this->bomImportStagedDocnos();
        }

        if (empty($docnos)) {
            return redirect()->to($redirect)->with('error', 'Tidak ada data staging yang dapat dibatalkan.');
        }

        $db = $this->db;
        $db->transBegin();

        try {
            $this->bomImportPurgeStaging($docnos);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Staging gagal dibersihkan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'cancelImportBom gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Gagal membersihkan staging: ' . $e->getMessage());
        }

        $this->session->remove('bom_import_batch');

        return redirect()->to($redirect)->with('success', 'Staging import BOM dibersihkan (' . count($docnos) . ' dokumen).');
    }

    /**
     * Upload file import BOM: parse + validasi dua tahap, lalu tulis staging ke
     * sc_im.bom_dtl_imp (header sc_im.bom_mst_imp diisi otomatis oleh trigger
     * detail). Belum menyentuh transaksi BOM.
     */
    public function prosesImportBom()
    {
        set_time_limit(300);
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('production/trans/import_bom_prd');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->bomImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak akses input pada menu BOM.');
        }

        $file = $this->request->getFile('file_import');
        if (!$file || !$file->isValid()) {
            return redirect()->to($redirect)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
            return redirect()->to($redirect)->with('error', 'Format file harus XLSX, XLS, atau CSV.');
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_bom/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama !== '' ? $nama : 'user');
        $newName  = 'bom_' . $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportBom gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        $konf     = $this->db->table('sc_mst.konfigurasi_umum')->get()->getRowArray();
        $currcode = strtoupper(trim((string) ($konf['currcode'] ?? 'IDR')));
        if ($currcode === '') {
            $currcode = 'IDR';
        }

        try {
            $rows   = $this->bomImportReadRows($path, $ext);
            $parsed = $this->bomImportParseRows($rows, $this->bomImportBranches());
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportBom gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File gagal dibaca: ' . $e->getMessage());
        }

        $check = $this->bomImportValidate($parsed['docs'], $parsed['errors']);

        if (!empty($check['errors'])) {
            @unlink($path);

            return redirect()->to($redirect)
                ->with('error', 'Import dibatalkan karena ada ' . count($check['errors']) . ' temuan pada file. Perbaiki file lalu unggah ulang.')
                ->with('bom_import_errors', $check['errors']);
        }

        $docs = $check['docs'];
        if (empty($docs)) {
            @unlink($path);

            return redirect()->to($redirect)->with('error', 'Tidak ada dokumen valid yang dapat diimport.');
        }

        $now = date('Y-m-d H:i:s');
        $db  = $this->db;

        $db->transBegin();

        try {
            // Tabel temporary dibersihkan lebih dulu, baru data file baru
            // dimasukkan: sisa staging dari unggahan sebelumnya tidak boleh
            // tercampur / muncul sebagai temuan pada kroscek.
            $this->bomImportPurgeAllStaging();

            $detailRows = array();

            foreach ($docs as $docno => $doc) {
                foreach ($doc['details'] as $dtl) {
                    $detailRows[] = array(
                        'docno'          => $docno,
                        'doctype'        => 'BOM',
                        'doctype_detail' => $dtl['doctype_detail'],
                        'cabang'         => $doc['cabang'],
                        'pemohon'        => $nama,
                        'docdate'        => $doc['docdate'],
                        'idbarang'       => $dtl['idbarang'],
                        'nmbarang'       => $dtl['nmbarang'],
                        'description'    => '',
                        'qty'            => $dtl['qty'],
                        'unit'           => $dtl['unit'],
                        'standartcost'   => $dtl['standartcost'],
                        'totalcost'      => $dtl['totalcost'],
                        'newcost'        => 0,
                        'currcode'       => $currcode,
                        'status'         => 'E',
                        'inputby'        => $nama,
                        'inputdate'      => $now,
                    );
                }
            }

            foreach (array_chunk($detailRows, 100) as $chunk) {
                $db->table('sc_im.bom_dtl_imp')->insertBatch($chunk);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Detail staging gagal disimpan.');
            }

            // Header dibuat trigger detail dengan cabang / barang jadi kosong: lengkapi.
            foreach ($docs as $docno => $doc) {
                $db->table('sc_im.bom_mst_imp')
                    ->where('btrim(docno)', $docno)
                    ->update(array(
                        'cabang'        => $doc['cabang'],
                        'pemohon'       => $nama,
                        'docdate'       => $doc['docdate'],
                        'idbarang_jadi' => $doc['idbarang'],
                        'nmbarang_jadi' => $doc['nmbarang'],
                        'keterangan'    => mb_substr((string) $doc['keterangan'], 0, 200),
                        'buildfor'      => $doc['buildfor'],
                        'minimumqty'    => $doc['minimumqty'],
                        'buildunit'     => $doc['buildunit'],
                        'ttlmaterial'   => $doc['ttlmaterial'],
                        'ttlcost'       => $doc['ttlcost'],
                        'ttlwip'        => $doc['ttlwip'],
                        'ttlprice'      => $doc['ttlprice'],
                        'total_item'    => (int) $doc['total_item'],
                        'status'        => 'E',
                        'updateby'      => $nama,
                        'updatedate'    => $now,
                    ));

                // Bila header belum terbentuk (mis. trigger detail non-aktif),
                // buat eksplisit agar dokumen tetap tampil pada kroscek.
                if ($db->affectedRows() < 1) {
                    $db->table('sc_im.bom_mst_imp')->insert(array(
                        'docno'         => $docno,
                        'doctype'       => 'BOM',
                        'cabang'        => $doc['cabang'],
                        'pemohon'       => $nama,
                        'docdate'       => $doc['docdate'],
                        'idbarang_jadi' => $doc['idbarang'],
                        'nmbarang_jadi' => $doc['nmbarang'],
                        'keterangan'    => mb_substr((string) $doc['keterangan'], 0, 200),
                        'buildfor'      => $doc['buildfor'],
                        'minimumqty'    => $doc['minimumqty'],
                        'buildunit'     => $doc['buildunit'],
                        'ttlmaterial'   => $doc['ttlmaterial'],
                        'ttlcost'       => $doc['ttlcost'],
                        'ttlwip'        => $doc['ttlwip'],
                        'ttlprice'      => $doc['ttlprice'],
                        'total_item'    => (int) $doc['total_item'],
                        'status'        => 'E',
                        'inputby'       => $nama,
                        'inputdate'     => $now,
                        'updateby'      => $nama,
                        'updatedate'    => $now,
                    ));
                }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }

            // Pastikan seluruh baris file benar-benar masuk staging.
            $stagedDtl = (int) ($db->query('SELECT COUNT(*) AS jml FROM sc_im.bom_dtl_imp')->getRowArray()['jml'] ?? 0);
            if ($stagedDtl !== count($detailRows)) {
                throw new \RuntimeException('jumlah detail staging (' . $stagedDtl . ') tidak sama dengan file (' . count($detailRows) . ')');
            }

            $stagedDoc = (int) ($db->query('SELECT COUNT(*) AS jml FROM sc_im.bom_mst_imp')->getRowArray()['jml'] ?? 0);
            if ($stagedDoc !== count($docs)) {
                throw new \RuntimeException('jumlah dokumen staging (' . $stagedDoc . ') tidak sama dengan file (' . count($docs) . ')');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            $dbDetail = $this->bomImportDbMessage();
            log_message('error', 'prosesImportBom gagal menyimpan staging: {pesan} | db: {db}', array('pesan' => $e->getMessage(), 'db' => $dbDetail));

            return redirect()->to($redirect)->with(
                'error',
                'Data staging gagal disimpan: ' . $e->getMessage() . ($dbDetail !== '' ? ' [' . $dbDetail . ']' : '')
            );
        }

        $batchDocs = array();
        foreach ($docs as $docno => $doc) {
            $batchDocs[] = array(
                'docno'      => $docno,
                'cabang'     => $doc['cabang'],
                'total_item' => (int) $doc['total_item'],
                'ttlprice'   => (float) $doc['ttlprice'],
            );
        }

        $this->session->set('bom_import_batch', array(
            'docs'     => array_keys($docs),
            'info'     => $batchDocs,
            'currcode' => $currcode,
            'pemohon'  => $nama,
        ));

        $contoh = array();
        foreach (array_slice($batchDocs, 0, 3) as $info) {
            $contoh[] = $info['docno'] . ' (' . $info['total_item'] . ' item)';
        }

        return redirect()->to($redirect)->with(
            'success',
            'Upload berhasil: ' . count($batchDocs) . ' dokumen / ' . count($detailRows)
            . ' baris masuk staging. Contoh: ' . implode('; ', $contoh)
            . (count($batchDocs) > 3 ? '; ...' : '') . '. Periksa kroscek sebelum simpan final.'
        );
    }

    /**
     * Simpan final import BOM: pindahkan staging ke sc_tmp.bom_mst / bom_dtl
     * (status 'E'), lalu set status 'F' sehingga trigger tr_tmp_bom_mst menyalin
     * dokumen ke sc_trx.bom_mst / bom_dtl (nomor dokumen mengikuti pola BOM).
     */
    public function simpanFinalImportBom()
    {
        set_time_limit(300);
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('production/trans/import_bom_prd');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->bomImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak akses input pada menu BOM.');
        }

        $staging = $this->bomImportStaging();

        if (empty($staging['headers'])) {
            return redirect()->to($redirect)->with('error', 'Staging kosong. Unggah file import terlebih dahulu.');
        }
        if (!empty($staging['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Staging belum lengkap: ' . $staging['errors'][0]['message'])
                ->with('bom_import_errors', $staging['errors']);
        }

        $currcode = 'IDR';
        $batch    = $this->bomImportBatch();
        if (!empty($batch['currcode'])) {
            $currcode = strtoupper(trim((string) $batch['currcode']));
        } else {
            $konf     = $this->db->table('sc_mst.konfigurasi_umum')->get()->getRowArray();
            $currcode = strtoupper(trim((string) ($konf['currcode'] ?? 'IDR')));
            if ($currcode === '') {
                $currcode = 'IDR';
            }
        }

        $now = date('Y-m-d H:i:s');
        $db  = $this->db;

        $db->transBegin();

        $hasil = array();

        try {
            // Nomor dokumen yang sudah terdaftar pada sc_trx tidak menjadi
            // penghalang: trigger sc_tmp.tr_tmp_bom_mst otomatis menerbitkan
            // nomor baru (mis. BOM/2612/PT0001 -> BOM/2612/PT0002).

            foreach ($staging['headers'] as $header) {
                $docno   = trim((string) $header['docno']);
                $docdate = $this->bomImportDbDate($header['docdate'], date('Y-m-d'));

                // Sisa draft sebelumnya untuk dokumen yang sama dibersihkan.
                $db->table('sc_tmp.bom_dtl')->where('btrim(docno)', $docno)->where('inputby', $nama)->delete();
                $db->table('sc_tmp.bom_mst')->where('btrim(docno)', $docno)->where('inputby', $nama)->delete();

                $db->table('sc_tmp.bom_mst')->insert(array(
                    'docno'         => $docno,
                    'doctype'       => 'BOM',
                    'cabang'        => trim((string) $header['cabang']),
                    'pemohon'       => $nama,
                    'docdate'       => $docdate,
                    'idbarang_jadi' => trim((string) $header['idbarang_jadi']),
                    'nmbarang_jadi' => (string) $header['nmbarang_jadi'],
                    'docref'        => '',
                    'status'        => 'E',
                    'keterangan'    => (string) $header['keterangan'],
                    'buildfor'      => (float) $header['buildfor'],
                    'buildunit'     => trim((string) $header['buildunit']),
                    'minimumqty'    => (float) $header['minimumqty'],
                    'ttlmaterial'   => (float) $header['ttlmaterial'],
                    'ttlcost'       => (float) $header['ttlcost'],
                    'ttlwip'        => (float) $header['ttlwip'],
                    'ttlprice'      => (float) $header['ttlprice'],
                    'dari_bagian'   => '',
                    'inactive'      => false,
                    'inputby'       => $nama,
                    'inputdate'     => $now,
                    'updateby'      => $nama,
                    'updatedate'    => $now,
                    'docnotmp'      => '',
                ));

                $tmpMst = $db->table('sc_tmp.bom_mst')
                    ->select('idurut')
                    ->where('btrim(docno)', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->orderBy('idurut', 'DESC')
                    ->get()->getRowArray();

                if (empty($tmpMst['idurut'])) {
                    throw new \RuntimeException('draft dokumen sementara tidak terbentuk');
                }

                $idurutTmp = (int) $tmpMst['idurut'];

                $detailRows = array();
                $idx        = 0;

                foreach ($header['details'] as $row) {
                    $idx++;
                    $detailRows[] = array(
                        'docno'          => $docno,
                        'doctype'        => 'BOM',
                        'doctype_detail' => trim((string) $row['doctype_detail']),
                        'cabang'         => trim((string) $header['cabang']),
                        'pemohon'        => $nama,
                        'docdate'        => $docdate,
                        'idbarang'       => trim((string) $row['idbarang']),
                        'nmbarang'       => (string) $row['nmbarang'],
                        'description'    => (string) $row['description'],
                        'qty'            => (float) $row['qty'],
                        'unit'           => trim((string) $row['unit']),
                        'standartcost'   => (float) $row['standartcost'],
                        'totalcost'      => (float) $row['totalcost'],
                        'newcost'        => (float) $row['newcost'],
                        'currcode'       => $currcode,
                        'idbagian'       => '',
                        'nmbagian'       => '',
                        'status'         => 'E',
                        'inputby'        => $nama,
                        'inputdate'      => $now,
                        'updateby'       => $nama,
                        'updatedate'     => $now,
                        'docnotmp'       => '',
                        'uniqueid'       => hash('sha256', 'BOMIMPORT|' . $docno . '|' . $idurutTmp . '|' . $idx . '|' . $nama),
                    );
                }

                foreach (array_chunk($detailRows, 100) as $chunk) {
                    $db->table('sc_tmp.bom_dtl')->insertBatch($chunk);
                }

                // Trigger tr_tmp_bom_mst menyalin ke sc_trx.bom_mst / bom_dtl lalu
                // membersihkan baris sc_tmp.
                $db->table('sc_tmp.bom_mst')
                    ->where('btrim(docno)', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update(array('status' => 'F', 'updateby' => $nama, 'updatedate' => $now));

                $masuk = $db->query(
                    'SELECT btrim(docno) AS docno FROM sc_trx.bom_mst WHERE idurut = ? AND btrim(inputby) = ?',
                    array($idurutTmp, $nama)
                )->getRowArray();

                if (empty($masuk['docno'])) {
                    throw new \RuntimeException('dokumen ' . $docno . ' gagal dipindahkan ke transaksi BOM (draft idurut ' . $idurutTmp . ')');
                }

                $docnoFinal = trim((string) $masuk['docno']);

                $jmlDtl = (int) $db->query(
                    'SELECT COUNT(*) AS jml FROM sc_trx.bom_dtl WHERE btrim(docno) = ?',
                    array($docnoFinal)
                )->getRowArray()['jml'];

                if ($jmlDtl !== $idx) {
                    throw new \RuntimeException('jumlah detail transaksi (' . $jmlDtl . ') tidak sama dengan staging (' . $idx . ')');
                }

                $hasil[] = array('asal' => $docno, 'final' => $docnoFinal, 'item' => $idx);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Penyimpanan final gagal.');
            }

            $db->transCommit();

            foreach ($hasil as $rowImport) {
                $docImport = trim((string) ($rowImport['final'] ?? ''));

                $this->productionLogWrite($docImport, 'I', 'I.R.A.3', array_merge(
                    $this->productionLogSnapshot('I.R.A.3', $docImport, array(
                        'event'         => 'IMPORT_FINAL',
                        'menu_import'   => 'IMPORT BOM',
                        'docno_asal'    => trim((string) ($rowImport['asal'] ?? '')),
                        'jumlah_import' => (int) ($rowImport['item'] ?? 0),
                    )),
                    array('status' => 'F', 'event' => 'IMPORT_FINAL')
                ));
            }

        } catch (\Throwable $e) {
            $db->transRollback();
            $dbDetail = $this->bomImportDbMessage();
            log_message('error', 'simpanFinalImportBom gagal: {pesan} | db: {db}', array('pesan' => $e->getMessage(), 'db' => $dbDetail));

            return redirect()->to($redirect)->with(
                'error',
                'Simpan final dibatalkan: ' . $e->getMessage() . ($dbDetail !== '' ? ' [' . $dbDetail . ']' : '')
            );
        }

        // Staging sudah terpakai: bersihkan agar halaman kroscek kosong kembali.
        try {
            $this->bomImportPurgeStaging(array_map(static function ($row) {
                return (string) $row['asal'];
            }, $hasil));
        } catch (\Throwable $e) {
            log_message('error', 'simpanFinalImportBom gagal membersihkan staging: {pesan}', ['pesan' => $e->getMessage()]);
        }

        $this->session->remove('bom_import_batch');

        $pesan = array();
        foreach ($hasil as $row) {
            $pesan[] = $row['asal'] . ' -> ' . $row['final'] . ' (' . $row['item'] . ' item)';
        }

        return redirect()->to($redirect)->with(
            'success',
            'Simpan final berhasil: ' . count($hasil) . ' dokumen BOM masuk transaksi. ' . implode('; ', $pesan) . '.'
        );
    }


    public function save_standart_cost_mst()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        $cabang = strtoupper(trim($this->request->getPost('cabang')));

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.standart_cost_mst');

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
                'doctype'    => 'STDCOST',
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => $this->stdCostDateToDb($this->request->getPost('docdate')),
                'activedate' => $this->stdCostDateToDb($this->request->getPost('activedate')),
                'cabang'     => $cabang,
                'penyesuaian_a'    => trim($this->request->getPost('penyesuaian_a')),
                'penyesuaian_b'   => trim($this->request->getPost('penyesuaian_b')),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                'dari_bagian'       => trim($this->request->getPost('dari_bagian')),
                'ajustment'       => 'false',


                'status'     => 'E',
                'description' => strtoupper(trim($this->request->getPost('keterangan'))),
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

            // header sudah ada: sinkronkan cabang / tanggal / ref dari form
            $builderHeader
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->update([
                    'cabang'     => $cabang,
                    'docref'     => trim($this->request->getPost('docref')),
                    'docdate'    => $this->stdCostDateToDb($this->request->getPost('docdate')),
                    'activedate' => $this->stdCostDateToDb($this->request->getPost('activedate')),
                    'pemohon'    => trim($this->request->getPost('pemohon')),
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s'),
                ]);
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================
        $uniqueid = $this->request->getPost('uniqueid');

        $idbarang    = strtoupper(trim($this->request->getPost('idbarang')));
        $nmbarang    = strtoupper(trim($this->request->getPost('nmbarang')));
        $unit    = strtoupper(trim($this->request->getPost('unit')));
        $actualcost    = strtoupper(trim($this->request->getPost('actualcost')));
        $lastcost    = strtoupper(trim($this->request->getPost('lastcost')));
        $newcost    = strtoupper(trim($this->request->getPost('newcost')));
        $description_detail    = strtoupper(trim($this->request->getPost('description_detail')));



        if (!$idbarang) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Item belum dipilih'
            ]);
        }

        $builderDetail = $db->table('sc_tmp.standart_cost_dtl');

        // =========================
        // CEK DUPLIKASI
        // =========================
        $builderDuplicate = $builderDetail
            ->where('docno', $docno)
            ->where('idbarang', $idbarang)
            ->where('nmbarang', $nmbarang)
            ->where('unit', $unit)
            ->where('inputby', $nama)
            // ->where('description', $description_detail)
        ;

        if ($uniqueid) {
            $builderDuplicate->where('uniqueid !=', $uniqueid);
        }

        $duplicate = $builderDuplicate->countAllResults();

        if ($duplicate > 0) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak boleh menginputkan item yang sama'
            ]);
        }

        // =========================
        // INSERT / UPDATE DETAIL
        // =========================
        if ($idurut) {

            $updateDetail = $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('uniqueid', $uniqueid)
                ->update([
                    'doctype'    => 'STDCOST',
                    'idbarang'    => $idbarang,
                    'nmbarang'    => $nmbarang,
                    'unit'        => $unit,
                    'docdate'    => $this->stdCostDateToDb($this->request->getPost('docdate')),
                    'activedate' => $this->stdCostDateToDb($this->request->getPost('activedate')),
                    'cabang'     => $cabang,
                    'newcost'        => $newcost,
                    'actualcost'        => $actualcost,
                    'lastcost'        => $lastcost,
                    'description' => $description_detail,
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
                'doctype'    => 'STDCOST',
                'idbarang'    => $idbarang,
                'nmbarang'    => $nmbarang,
                'unit'        => $unit,
                'docdate'    => $this->stdCostDateToDb($this->request->getPost('docdate')),
                'activedate' => $this->stdCostDateToDb($this->request->getPost('activedate')),
                'cabang'     => $cabang,
                //'batch'         => $batch,
                //'qty'         => $qty,
                'newcost'        => $newcost,
                'actualcost'        => $actualcost,
                'lastcost'        => $lastcost,
                'description' => $description_detail,
                'inputby'    => $nama,
                'inputdate'  => date('Y-m-d H:i:s'),
                'uniqueid'  => $uniqueid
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



    function clearStandartCostTmp()
    {
        $nama = trim($this->session->get('nama'));

        $param = " AND COALESCE(inputby,'') = '$nama'";

        $dtl = $this->m_production->q_tmp_standart_cost_mst($param);

        // =====================================================
        // JIKA TIDAK ADA DATA / ROW LANGSUNG KEMBALI KE LIST
        // =====================================================
        if (!$dtl || $dtl->getNumRows() == 0) {
            return redirect()->to(base_url('production/trans/standart_cost'));
        }

        $row = $dtl->getRowArray();
        $logDocno = trim((string) ($row['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.1', $logDocno, array('event' => 'CLEAR'));

        // JIKA DOCNO ATAU DATA TIDAK ADA
        // ... existing code ...

        if (!empty(trim($_POST['f_docno'] ?? ''))) {
            $builder->like('trim(upper(docno))', strtoupper(trim($_POST['f_docno'])));
        }

        if (!empty(trim($_POST['f_cabang'] ?? ''))) {
            $builder->like('trim(upper(cabang))', strtoupper(trim($_POST['f_cabang'])));
        }

        if (!empty(trim($_POST['f_pemohon'] ?? ''))) {
            $builder->like('trim(upper(pemohon))', strtoupper(trim($_POST['f_pemohon'])));
        }

        // ... existing code ...

        $status = trim($row['status'] ?? '');

        $builder     = $this->db->table('sc_tmp.standart_cost_mst');
        $builder_dtl = $this->db->table('sc_tmp.standart_cost_dtl');

        if ($status === 'I') {

            $builder
                ->where('inputby', $nama)
                ->delete();

            $builder_dtl
                ->where('inputby', $nama)
                ->delete();

            $this->productionLogWrite($logDocno, 'D', 'I.R.A.1', array_merge($logSnapshot, array(
                'status' => 'DELETED',
                'event'  => 'CLEAR_DRAFT',
            )));

            return redirect()->to(base_url('production/trans/standart_cost'));

        } elseif ($status === 'E') {

            $builder->where('inputby', $nama);

            if ($builder->update([
                'status' => 'C'
            ])) {

                $builder_dtl
                    ->where('inputby', $nama)
                    ->delete();

                $this->productionLogWrite($logDocno, 'C', 'I.R.A.1', array_merge($logSnapshot, array(
                    'status' => 'C',
                    'event'  => 'CLEAR_EDIT',
                )));

                return redirect()->to(base_url('production/trans/standart_cost'));

            } else {

                return redirect()->to(base_url('production/trans/standart_cost'));

            }

        }

        return redirect()->to(base_url('production/trans/standart_cost'));
    }



    function list_tmp_standart_cost_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_standart_cost_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueid;
            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->actualcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->lastcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->newcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_standart_cost_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_standart_cost_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /* =========================================================
     * Grid detail Standart Cost (JSON, tanpa protokol DataTables)
     * Dipakai oleh inline grid ala pmk_brng (assets/pagejs/production/
     * standart_cost/standart_cost_grid.js).
     * Urutan: idurut ASC (baris lama di atas, baris baru di bawah).
     * ========================================================= */
    public function list_standart_cost_dtl_grid()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $param = " and coalesce(inputby,'') = " . $this->db->escape($nama)
            . " order by idurut asc";

        $rows  = $this->m_production->q_tmp_standart_cost_dtl($param)->getResultArray();
        $items = array();

        foreach ($rows as $r) {
            $items[] = array(
                'uniqueid'    => trim((string) ($r['uniqueid'] ?? '')),
                'idurut'      => trim((string) ($r['idurut'] ?? '')),
                'idbarang'    => trim((string) ($r['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($r['nmbarang'] ?? '')),
                'unit'        => trim((string) ($r['unit'] ?? '')),
                'actualcost'  => (float) ($r['actualcost'] ?? 0),
                'lastcost'    => (float) ($r['lastcost'] ?? 0),
                'newcost'     => (float) ($r['newcost'] ?? 0),
                'description' => trim((string) ($r['description'] ?? '')),
            );
        }

        return $this->response->setJSON(array(
            'status' => true,
            'total'  => count($items),
            'items'  => $items,
        ));
    }

    function list_mst_standart_cost_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_mst_standart_cost_dtl_view($docno);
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
            $row[] = '<div class="ratakanan">'. number_format($lm->actualcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->lastcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->newcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->mst_standart_cost_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->mst_standart_cost_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function final_input_standart_cost(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_production->q_tmp_standart_cost_mst($param);
        $status = trim($header->getRowArray()['status']);
        $cek = $this->m_production->q_tmp_standart_cost_mst($paramdtl);
        $cek2 = $this->m_production->q_tmp_standart_cost_mst($paramdtl2);

        $logRow      = $header->getRowArray();
        $logDocno    = trim((string) ($logRow['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.1', $logDocno, array('event' => 'FINALIZE'));
        $logAction   = $this->productionLogExists('sc_mst.standart_cost_mst', $logDocno) ? 'U' : 'I';


        $builder = $this->db->table('sc_tmp.standart_cost_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.R.A.1');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.R.A.1',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/production/trans/standart_cost'));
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

            $info = array(
                'status' => 'F',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama
            );
            $builder->where('inputby',$nama);
            if ($builder->update($info)) {
                $paramerror=" and userid='$nama' and modul='I.R.A.1'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));
                $this->productionLogWrite($logDocno, $logAction, 'I.R.A.1', array_merge($logSnapshot, array(
                    'status' => 'F',
                    'event'  => 'FINALIZE',
                )));

                return redirect()->to(base_url('/production/trans/standart_cost'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.R.A.1',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/production/trans/standart_cost'));
            }



        }

    }

    public function get_standart_cost_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_production->q_tmp_standart_cost_dtl(" and uniqueid='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function delete_standart_cost_dtl()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $nama    = trim(session()->get('nama'));

        // ambil ids (bisa array atau single) — ini uniqueid/idurut detail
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

            // =========================
            // 1. AMBIL DOCNO DARI DETAIL YANG AKAN DIHAPUS
            // =========================
            $detailRows = $db->table('sc_tmp.standart_cost_dtl')
                ->select('docno, uniqueid')
                ->whereIn('uniqueid', $ids)
                ->where('inputby', $nama)
                ->get()
                ->getResult();

            if (empty($detailRows)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            // kumpulkan docno unik
            $docnoList = array_unique(array_column($detailRows, 'docno'));

            $logDeleted   = $this->productionLogRowsByIds('sc_tmp.standart_cost_dtl', 'uniqueid', $ids);
            $logSnapshots = array();

            foreach ($docnoList as $logDoc) {
                $logSnapshots[$logDoc] = $this->productionLogSnapshot('I.R.A.1', $logDoc, array(
                    'event'        => 'DELETE_DETAIL',
                    'ids'          => $ids,
                    'deleted_data' => $logDeleted,
                ));
            }

            // =========================
            // 2. HAPUS DETAIL YANG DIPILIH SAJA
            // =========================
            $db->table('sc_tmp.standart_cost_dtl')
                ->whereIn('uniqueid', $ids)
                ->where('inputby', $nama)
                ->delete();

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Gagal menghapus detail'
                ]);
            }

            // =========================
            // 3. CEK APAKAH MASIH ADA DETAIL LAIN DI DOCNO TERSEBUT
            // =========================
            foreach ($docnoList as $docno) {

                $sisa = $db->table('sc_tmp.standart_cost_dtl')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->countAllResults();

                // kalau tidak ada sisa detail → hapus header
                if ($sisa == 0) {
                    $db->table('sc_tmp.standart_cost_mst')
                        ->where('docno', $docno)
                        ->where('inputby', $nama)
                        ->delete();
                }
            }

            $db->transCommit();

            foreach ($logSnapshots as $logDoc => $logData) {
                $this->productionLogWrite($logDoc, 'D', 'I.R.A.1', array_merge($logData, array(
                    'status' => 'DELETED_DETAIL',
                    'event'  => 'DELETE_DETAIL',
                )));
            }

            // setelah transCommit, sebelum return
            $sisaDetail = $db->table('sc_tmp.standart_cost_dtl')
                ->where('inputby', $nama)
                ->countAllResults();

            return $this->response->setJSON([
                'status'      => true,
                'message'     => 'Data berhasil dihapus',
                'sisa_detail' => $sisaDetail
            ]);


        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function updateStandartCost()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/standart_cost'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/standart_cost')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_mst.standart_cost_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to(
                base_url('production/trans/standart_cost')
            )->with(
                'error',
                'Document tidak ditemukan'
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.1', trim($docno), array('event' => 'OPEN_EDIT'));

        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {

            $info = [

                'status'     => 'E',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,

            ];

            // =====================================
            // UPDATE
            // =====================================
            $update = $this->db
                ->table('sc_mst.standart_cost_mst')
                ->where('docno', trim($docno))
                ->update($info);

            // =====================================
            // SUCCESS
            // =====================================
            if ($update) {
                $this->productionLogWrite(trim($docno), 'E', 'I.R.A.1', array_merge($logSnapshot, array(
                    'status' => 'E',
                    'event'  => 'OPEN_EDIT',
                )));

                return redirect()->to(
                    base_url('production/trans/add_standart_cost')
                )->with(
                    'success',
                    'Document berhasil dibuka untuk edit'
                );
            }

            // =====================================
            // FAILED
            // =====================================
            return redirect()->to(
                base_url('production/trans/standart_cost')
            )->with(
                'error',
                'Gagal update document'
            );
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/standart_cost')
        )->with(
            'warning',
            'Document sedang diproses user lain'
        );
    }

    function detailStandartCost()
    {
        /* Penambahan Squence */
        $data['title']="Detail Standart Cost";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('production/trans/standart_cost'));
        }
        $kodemenu='I.R.A.1'; $versirelease='I.R.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.1'";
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
        $param = " and coalesce(docno,'') = " . $this->db->escape($decoded_docno);
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'DETAIL';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_production->q_mst_standart_cost_mst($param)->getRowArray();
        return $this->template->render('production/standart_cost/v_detail_standart_cost',$data);
    }

    public function cancelStandartCost()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/standart_cost'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/standart_cost')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_mst.standart_cost_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to(
                base_url('production/trans/standart_cost')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Document tidak ditemukan.')
            );
        }

        // =====================================
        // VALIDASI PEMILIK DOKUMEN
        // =====================================
        if (trim($dtl['inputby']) !== $nama) {

            return redirect()->to(
                base_url('production/trans/standart_cost')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat dicancel.')
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.1', trim($docno), array('event' => 'CANCEL'));

        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {
            $info = [
                'status'     => 'C',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,
            ];

            $this->db->transStart();

            try {
                $this->db
                    ->table('sc_mst.standart_cost_mst')
                    ->where('docno', trim($docno))
                    ->whereIn('status', ['F', 'P'])
                    ->update($info);

                $errDb = $this->prod_errorDb();

                if ($errDb !== '') {
                    $this->db->transRollback();
                    return redirect()->to(base_url('production/trans/standart_cost'))->with('prod_msg', $this->prod_msg('error', 'Proses gagal : ' . $errDb));
                }
                if ($this->prod_hitungStatus('sc_mst.standart_cost_mst', $docno, null, 'C') <= 0) {
                    $this->db->transRollback();
                    return redirect()->to(base_url('production/trans/standart_cost'))->with('prod_msg', $this->prod_msg('warning', 'Dokumen sudah dicancel / berubah oleh proses lain.'));
                }

                $this->db
                    ->table('sc_mst.standart_cost_dtl')
                    ->where('docno', trim($docno))
                    ->update($info);

                $this->db->transComplete();
            } catch (\Throwable $e) {
                $this->db->transRollback();
                return redirect()->to(base_url('production/trans/standart_cost'))->with('prod_msg', $this->prod_msg('error', $this->prod_pesan_db($e)));
            }

            if ($this->db->transStatus() === false) {
                return redirect()->to(base_url('production/trans/standart_cost'))->with('prod_msg', $this->prod_msg('error', 'Gagal cancel document.'));
            }

            $this->productionLogWrite(trim($docno), 'C', 'I.R.A.1', array_merge($logSnapshot, array(
                'status' => 'C',
                'event'  => 'CANCEL',
            )));

            return redirect()->to(base_url('production/trans/standart_cost'))->with('prod_msg', $this->prod_msg('success', 'Standart Cost ' . trim($docno) . ' berhasil dicancel.'));
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/standart_cost')
        )->with(
            'warning',
            'Document tidak bisa dicancel'
        );
    }


    /* BIAYA STANDART PRODUKSI  I.R.A.2*/
    public function biaya_standart()
    {
        $data['title']="Biaya Standart Production";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.2'; $versirelease='I.R.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.2'";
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
        $dtl = $this->m_production->q_tmp_biaya_standart_mst($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('production/trans/clearBiayaStandartTmp');
            $urlnext = base_url('production/trans/add_biaya_standart');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.R.A.2';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('/production/biaya_standart/v_biaya_standart',$data);
    }

    function list_biaya_standart_mst(){

        $list = $this->m_production->get_mst_biaya_standart_mst_view();

        $data = array();
        $no   = $_POST['start'];

        $kmenu = 'I.R.A.2';

        $nama = trim($this->session->get('nama'));
        $role = trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] =
            $this->m_role
                ->detail_user_akses($role, $kmenu)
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

        $canInput =
            isset($datadtl['dtl_akses']['a_input']) &&
            trim($datadtl['dtl_akses']['a_input']) === 't';

        $canDelete =
            isset($datadtl['dtl_akses']['a_delete']) &&
            trim($datadtl['dtl_akses']['a_delete']) === 't';

        foreach ($list as $lm) {

            $no++;

            $row = array();

            $status   = strtoupper(trim($lm->status));
            $docno    = trim($lm->docno);
            $docnoHex = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $deleteBtn = '';

            // =====================================
            // UPDATE
            // =====================================
            if ($canUpdate && trim($lm->inputby) == $nama && $status=='F') {

                $updateBtn = '
                <a class="dropdown-item bg-warning"
                   href="' . base_url('production/trans/updateBiayaStandart') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Update Biaya Standart Produksi : ' . $docno . '\')">

                    <i class="fa fa-edit"></i> Update

                </a>';
            }

            // =====================================
            // DETAIL
            // =====================================
            if ($canView) {

                $detailBtn = '
                <a class="dropdown-item"
                   style="background-color:#3badf6;"
                   href="' . base_url('production/trans/detailBiayaStandart') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">

                    <i class="fa fa-eye"></i> Detail

                </a>';
            }


            // =====================================
            // CANCEL
            // =====================================
            if ($canDelete) {

                $deleteBtn = '
                <a class="dropdown-item"
                   style="background-color:#FF7C7CD6;"
                   href="' . base_url('production/trans/cancelBiayaStandart') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Cancel Biaya Standart Produksi : ' . $docno . '\')">

                    <i class="fa fa-trash"></i> Cancel

                </a>';
            }

            // =====================================
            // RULE STATUS
            // =====================================
            $menuContent = '';

            if ($status === 'P' || $status === 'C') {

                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canDelete) $menuContent .= $deleteBtn;
            }

            // =====================================
            // DROPDOWN
            // =====================================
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

                $dropdownMenu = '';
            }

            // =====================================
            // STATUS BADGE
            // =====================================
            $badgeClass = 'badge-primary'; // Default

            switch ($status) {

                case 'C':
                    $badgeClass = 'badge-danger';
                    break;

                case 'E':
                    $badgeClass = 'badge-warning';
                    break;

                case 'F':
                    $badgeClass = 'badge-info';
                    break;

                default:
                    $badgeClass = 'badge-secondary';
                    break;
            }

            $statusLabel = isset($lm->nmstatus)
                ? $lm->nmstatus
                : $status;

            // =====================================
            // ROW DATA
            // =====================================
            $row[] = $no;
            $row[] = $dropdownMenu;

            $row[] = $lm->docno;
            $row[] = $lm->cabang;
            $row[] = $lm->pemohon;

            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->activedate;

            $row[] = $lm->description;


            $row[] = $lm->inputby;
            $row[] = $this->prod_fmt_inputdate($lm->inputdate);
            $row[] = $this->prod_fmt_inputdate($lm->updatedate);

            $row[] = '<div class="text-center">'
                . '<span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">'
                . htmlspecialchars($statusLabel)
                . '</span>'
                . '</div>';

            $data[] = $row;
        }

        $output = array(

            "draw" => $_POST['draw'],

            "recordsTotal" =>
                $this->m_production
                    ->mst_biaya_standart_mst_view_count_all(),

            "recordsFiltered" =>
                $this->m_production
                    ->mst_biaya_standart_mst_view_count_filtered(),

            "data" => $data,
        );

        echo $this->fiky_encryption->jDatatable($output);
    }

    function add_biaya_standart(){

        $data['title']="Input Standart Cost";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.2'; $versirelease='I.R.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.R.A.2'";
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
        $data['mst'] = $this->m_production->q_tmp_biaya_standart_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/biaya_standart'));
        }
        // =================================s

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_production->q_tmp_biaya_standart_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('production/biaya_standart/v_add_biaya_standart',$data);
    }

    function showing_tmp_biaya_standart_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno) . " and inputby='$nama'";
        $data = $this->m_production->q_tmp_biaya_standart_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_mst_biaya_standart_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno);
        $data = $this->m_production->q_mst_biaya_standart_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function getBranchInfo_biaya_standart()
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
        $prefix = trim($konfigurasiUmum[0]['bs']) ?? '';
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

    public function getNextSuffix_biaya_standart_mst()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_mst.biaya_standart_mst')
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


    public function save_biaya_standart_mst()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        $cabang = strtoupper(trim($this->request->getPost('cabang')));

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.biaya_standart_mst');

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
                'doctype'    => 'BIAYA_STANDART',
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => trim($this->request->getPost('docdate')),
                'activedate'     => trim($this->request->getPost('activedate')),
                'cabang'     => $cabang,
                'penyesuaian_a'    => trim($this->request->getPost('penyesuaian_a')),
                'penyesuaian_b'   => trim($this->request->getPost('penyesuaian_b')),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                'dari_bagian'       => trim($this->request->getPost('dari_bagian')),
                'ajustment'       => 'false',


                'status'     => 'E',
                'description' => strtoupper(trim($this->request->getPost('keterangan'))),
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
        $uniqueid = $this->request->getPost('uniqueid');
        $idbarang    = strtoupper(trim($this->request->getPost('idbarang')));
        $nmbarang    = strtoupper(trim($this->request->getPost('nmbarang')));
        $unit    = strtoupper(trim($this->request->getPost('unit')));
        $actualcost    = strtoupper(trim($this->request->getPost('actualcost')));
        $lastcost    = strtoupper(trim($this->request->getPost('lastcost')));
        $newcost    = strtoupper(trim($this->request->getPost('newcost')));
        $description_detail    = strtoupper(trim($this->request->getPost('description_detail')));



        if (!$idbarang) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Item belum dipilih'
            ]);
        }

        $builderDetail = $db->table('sc_tmp.biaya_standart_dtl');

        // =========================
        // CEK DUPLIKASI
        // =========================
        $builderDuplicate = $builderDetail
            ->where('docno', $docno)
            ->where('idbarang', $idbarang)
            ->where('nmbarang', $nmbarang)
            ->where('unit', $unit)
            ->where('inputby', $nama)
            ->where('description', $description_detail);

        if ($uniqueid) {
            $builderDuplicate->where('uniqueid !=', $uniqueid);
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
                ->where('uniqueid', $uniqueid)
                ->update([
                    'doctype'    => 'BIAYA_STANDART',
                    'idbarang'    => $idbarang,
                    'nmbarang'    => $nmbarang,
                    'unit'        => $unit,
                    'docdate'    => trim($this->request->getPost('docdate')),
                    'activedate'     => trim($this->request->getPost('activedate')),
                    'newcost'        => $newcost,
                    'actualcost'        => $actualcost,
                    'lastcost'        => $lastcost,
                    'description' => $description_detail,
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
                'doctype'    => 'BIAYA_STANDART',
                'idbarang'    => $idbarang,
                'nmbarang'    => $nmbarang,
                'unit'        => $unit,
                'docdate'    => trim($this->request->getPost('docdate')),
                'activedate'     => trim($this->request->getPost('activedate')),
                //'batch'         => $batch,
                //'qty'         => $qty,
                'newcost'        => $newcost,
                'actualcost'        => $actualcost,
                'lastcost'        => $lastcost,
                'description' => $description_detail,
                'inputby'    => $nama,
                'inputdate'  => date('Y-m-d H:i:s'),
                'uniqueid'  => $uniqueid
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



    function clearBiayaStandartTmp()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_tmp_biaya_standart_mst($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('production/trans/biaya_standart'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('production/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logRow = $dtl->getRowArray();
        $logDocno = trim((string) ($logRow['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.2', $logDocno, array('event' => 'CLEAR'));
        $builder = $this->db->table('sc_tmp.biaya_standart_mst');
        $builder_dtl = $this->db->table('sc_tmp.biaya_standart_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();

            $this->productionLogWrite($logDocno, 'D', 'I.R.A.2', array_merge($logSnapshot, array(
                'status' => 'DELETED',
                'event'  => 'CLEAR_DRAFT',
            )));

            return redirect()->to(base_url('production/trans/biaya_standart'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                $builder->where('inputby',$nama);
                $builder->delete();
                $builder_dtl->where('inputby',$nama);
                $builder_dtl->delete();

                $this->productionLogWrite($logDocno, 'C', 'I.R.A.2', array_merge($logSnapshot, array(
                    'status' => 'C',
                    'event'  => 'CLEAR_EDIT',
                )));

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('production/trans/biaya_standart'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('production/trans/biaya_standart'));
        }

    }



    function list_tmp_biaya_standart_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_biaya_standart_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueid;
            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->actualcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->lastcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->newcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_biaya_standart_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_biaya_standart_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /* =========================================================
     * Grid detail Biaya Standart (JSON, tanpa protokol DataTables)
     * Dipakai oleh inline grid ala pmk_brng
     * (assets/pagejs/production/biaya_standart/biaya_standart_grid.js).
     * Urutan: idurut ASC (baris lama di atas, baris baru di bawah).
     * ========================================================= */
    public function list_biaya_standart_dtl_grid()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $param = " and coalesce(inputby,'') = " . $this->db->escape($nama)
            . " order by idurut asc";

        $rows  = $this->m_production->q_tmp_biaya_standart_dtl($param)->getResultArray();
        $items = array();

        foreach ($rows as $r) {
            $items[] = array(
                'uniqueid'    => trim((string) ($r['uniqueid'] ?? '')),
                'idurut'      => trim((string) ($r['idurut'] ?? '')),
                'idbarang'    => trim((string) ($r['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($r['nmbarang'] ?? '')),
                'unit'        => trim((string) ($r['unit'] ?? '')),
                'actualcost'  => (float) ($r['actualcost'] ?? 0),
                'lastcost'    => (float) ($r['lastcost'] ?? 0),
                'newcost'     => (float) ($r['newcost'] ?? 0),
                'description' => trim((string) ($r['description'] ?? '')),
            );
        }

        return $this->response->setJSON(array(
            'status' => true,
            'total'  => count($items),
            'items'  => $items,
        ));
    }

    function list_mst_biaya_standart_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_mst_biaya_standart_dtl_view($docno);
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
            $row[] = '<div class="ratakanan">'. number_format($lm->actualcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->lastcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->newcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->mst_biaya_standart_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->mst_biaya_standart_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function final_input_biaya_standart(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_production->q_tmp_biaya_standart_mst($param);
        $status = trim($header->getRowArray()['status']);
        $cek = $this->m_production->q_tmp_biaya_standart_mst($paramdtl);
        $cek2 = $this->m_production->q_tmp_biaya_standart_mst($paramdtl2);

        $logRow      = $header->getRowArray();
        $logDocno    = trim((string) ($logRow['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.2', $logDocno, array('event' => 'FINALIZE'));
        $logAction   = $this->productionLogExists('sc_mst.biaya_standart_mst', $logDocno) ? 'U' : 'I';


        $builder = $this->db->table('sc_tmp.biaya_standart_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.R.A.2');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.R.A.2',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/production/trans/biaya_standart'));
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

            $info = array(
                'status' => 'F',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama
            );
            $builder->where('inputby',$nama);
            if ($builder->update($info)) {
                $paramerror=" and userid='$nama' and modul='I.R.A.2'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));
                $this->productionLogWrite($logDocno, $logAction, 'I.R.A.2', array_merge($logSnapshot, array(
                    'status' => 'F',
                    'event'  => 'FINALIZE',
                )));

                return redirect()->to(base_url('/production/trans/biaya_standart'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.R.A.2',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/production/trans/biaya_standart'));
            }



        }

    }

    public function get_biaya_standart_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_production->q_tmp_biaya_standart_dtl(" and uniqueid='$id'");

        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    public function delete_biaya_standart_dtl()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $nama    = trim(session()->get('nama'));

        // ambil ids (bisa array atau single) — ini uniqueid/idurut detail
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

            // =========================
            // 1. AMBIL DOCNO DARI DETAIL YANG AKAN DIHAPUS
            // =========================
            $detailRows = $db->table('sc_tmp.biaya_standart_dtl')
                ->select('docno, uniqueid')
                ->whereIn('uniqueid', $ids)
                ->where('inputby', $nama)
                ->get()
                ->getResult();

            if (empty($detailRows)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            // kumpulkan docno unik
            $docnoList = array_unique(array_column($detailRows, 'docno'));

            $logDeleted   = $this->productionLogRowsByIds('sc_tmp.biaya_standart_dtl', 'uniqueid', $ids);
            $logSnapshots = array();

            foreach ($docnoList as $logDoc) {
                $logSnapshots[$logDoc] = $this->productionLogSnapshot('I.R.A.2', $logDoc, array(
                    'event'        => 'DELETE_DETAIL',
                    'ids'          => $ids,
                    'deleted_data' => $logDeleted,
                ));
            }

            // =========================
            // 2. HAPUS DETAIL YANG DIPILIH SAJA
            // =========================
            $db->table('sc_tmp.biaya_standart_dtl')
                ->whereIn('uniqueid', $ids)
                ->where('inputby', $nama)
                ->delete();

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Gagal menghapus detail'
                ]);
            }

            // =========================
            // 3. CEK APAKAH MASIH ADA DETAIL LAIN DI DOCNO TERSEBUT
            // =========================
            foreach ($docnoList as $docno) {

                $sisa = $db->table('sc_tmp.biaya_standart_dtl')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->countAllResults();

                // kalau tidak ada sisa detail → hapus header
                if ($sisa == 0) {
                    $db->table('sc_tmp.biaya_standart_mst')
                        ->where('docno', $docno)
                        ->where('inputby', $nama)
                        ->delete();
                }
            }

            $db->transCommit();

            foreach ($logSnapshots as $logDoc => $logData) {
                $this->productionLogWrite($logDoc, 'D', 'I.R.A.2', array_merge($logData, array(
                    'status' => 'DELETED_DETAIL',
                    'event'  => 'DELETE_DETAIL',
                )));
            }

            // setelah transCommit, sebelum return
            $sisaDetail = $db->table('sc_tmp.biaya_standart_dtl')
                ->where('inputby', $nama)
                ->countAllResults();

            return $this->response->setJSON([
                'status'      => true,
                'message'     => 'Data berhasil dihapus',
                'sisa_detail' => $sisaDetail
            ]);


        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function updateBiayaStandart()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/biaya_standart'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/biaya_standart')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_mst.biaya_standart_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to(
                base_url('production/trans/biaya_standart')
            )->with(
                'error',
                'Document tidak ditemukan'
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.2', trim($docno), array('event' => 'OPEN_EDIT'));

        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {

            $info = [

                'status'     => 'E',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,

            ];

            // =====================================
            // UPDATE
            // =====================================
            $update = $this->db
                ->table('sc_mst.biaya_standart_mst')
                ->where('docno', trim($docno))
                ->update($info);

            // =====================================
            // SUCCESS
            // =====================================
            if ($update) {
                $this->productionLogWrite(trim($docno), 'E', 'I.R.A.2', array_merge($logSnapshot, array(
                    'status' => 'E',
                    'event'  => 'OPEN_EDIT',
                )));

                return redirect()->to(
                    base_url('production/trans/add_biaya_standart')
                )->with(
                    'success',
                    'Document berhasil dibuka untuk edit'
                );
            }

            // =====================================
            // FAILED
            // =====================================
            return redirect()->to(
                base_url('production/trans/biaya_standart')
            )->with(
                'error',
                'Gagal update document'
            );
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/biaya_standart')
        )->with(
            'warning',
            'Document sedang diproses user lain'
        );
    }

    function detailBiayaStandart()
    {
        /* Penambahan Squence */
        $data['title']="Detail Biaya Standart";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('production/trans/biaya_standart'));
        }
        $kodemenu='I.R.A.2'; $versirelease='I.R.A.2/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.2'";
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
        $param = " and coalesce(docno,'') = " . $this->db->escape($decoded_docno);
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'DETAIL';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_production->q_mst_biaya_standart_mst($param)->getRowArray();
        return $this->template->render('production/biaya_standart/v_detail_biaya_standart',$data);
    }

    public function cancelBiayaStandart()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/biaya_standart'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/biaya_standart')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_mst.biaya_standart_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to(
                base_url('production/trans/biaya_standart')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Document tidak ditemukan.')
            );
        }

        // =====================================
        // VALIDASI PEMILIK DOKUMEN
        // =====================================
        if (trim($dtl['inputby']) !== $nama) {

            return redirect()->to(
                base_url('production/trans/biaya_standart')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat dicancel.')
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.2', trim($docno), array('event' => 'CANCEL'));


        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {
            $info = [
                'status'     => 'C',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,
            ];

            $this->db->transStart();

            try {
                $this->db
                    ->table('sc_mst.biaya_standart_mst')
                    ->where('docno', trim($docno))
                    ->whereIn('status', ['F', 'P'])
                    ->update($info);

                $errDb = $this->prod_errorDb();

                if ($errDb !== '') {
                    $this->db->transRollback();
                    return redirect()->to(base_url('production/trans/biaya_standart'))->with('prod_msg', $this->prod_msg('error', 'Proses gagal : ' . $errDb));
                }
                if ($this->prod_hitungStatus('sc_mst.biaya_standart_mst', $docno, null, 'C') <= 0) {
                    $this->db->transRollback();
                    return redirect()->to(base_url('production/trans/biaya_standart'))->with('prod_msg', $this->prod_msg('warning', 'Dokumen sudah dicancel / berubah oleh proses lain.'));
                }

                $this->db
                    ->table('sc_mst.biaya_standart_dtl')
                    ->where('docno', trim($docno))
                    ->update($info);

                $this->db->transComplete();
            } catch (\Throwable $e) {
                $this->db->transRollback();
                return redirect()->to(base_url('production/trans/biaya_standart'))->with('prod_msg', $this->prod_msg('error', $this->prod_pesan_db($e)));
            }

            if ($this->db->transStatus() === false) {
                return redirect()->to(base_url('production/trans/biaya_standart'))->with('prod_msg', $this->prod_msg('error', 'Gagal cancel document.'));
            }

            $this->productionLogWrite(trim($docno), 'C', 'I.R.A.2', array_merge($logSnapshot, array(
                'status' => 'C',
                'event'  => 'CANCEL',
            )));

            return redirect()->to(base_url('production/trans/biaya_standart'))->with('prod_msg', $this->prod_msg('success', 'Biaya Standart ' . trim($docno) . ' berhasil dicancel.'));
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/biaya_standart')
        )->with(
            'warning',
            'Document tidak bisa dicancel'
        );
    }


    /* BOM Bill Of Material  */

    public function bom()
    {
        $data['title']="Bill Of Material";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.3'; $versirelease='I.R.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.3'";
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
        $dtl = $this->m_production->q_tmp_bom_mst($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('production/trans/clear_bom_Tmp');
            $urlnext = base_url('production/trans/add_bom');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.R.A.3';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        // Ringkasan kartu dashboard (total / released / draft / komponen)
        $data['summary'] = $this->m_production->q_summary_bom();


        return $this->template->render('/production/bom/v_bom',$data);
    }

    function list_bom_mst(){

        $list = $this->m_production->get_trx_bom_mst_view();

        $data = array();
        $no   = $_POST['start'];

        $kmenu = 'I.R.A.3';

        $nama = trim($this->session->get('nama'));
        $role = trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] =
            $this->m_role
                ->detail_user_akses($role, $kmenu)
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

        $canInput =
            isset($datadtl['dtl_akses']['a_input']) &&
            trim($datadtl['dtl_akses']['a_input']) === 't';

        $canDelete =
            isset($datadtl['dtl_akses']['a_delete']) &&
            trim($datadtl['dtl_akses']['a_delete']) === 't';

        $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';


        foreach ($list as $lm) {

            $no++;

            $row = array();

            $status   = strtoupper(trim($lm->status));
            $docno    = trim($lm->docno);
            $docnoHex = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $deleteBtn = '';
            $disapproveBtn = '';
            $approveBtn = '';


            // =====================================
            // UPDATE
            // =====================================
            if ($canUpdate && trim($lm->inputby) == $nama && $status=='F') {

                $updateBtn = '
                <a class="dropdown-item bg-warning"
                   href="' . base_url('production/trans/update_bom_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Update Bill of Material : ' . $docno . '\')">

                    <i class="fa fa-edit"></i> Update

                </a>';
            }

            // =====================================
            // DETAIL
            // =====================================
            if ($canView) {

                $detailBtn = '
                <a class="dropdown-item"
                   style="background-color:#3badf6;"
                   href="' . base_url('production/trans/detail_bom_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">

                    <i class="fa fa-eye"></i> Detail

                </a>';
            }


            // =====================================
            // CANCEL
            // =====================================
            if ($canDelete  && trim($lm->inputby) == $nama && $status=='F') {

                $deleteBtn = '
                <a class="dropdown-item"
                   style="background-color:#FF7C7CD6;"
                   href="' . base_url('production/trans/cancel_bom_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Cancel Bill of Material : ' . $docno . '\')">

                    <i class="fa fa-trash"></i> Cancel

                </a>';
            }

            if (trim($status) == 'A' && $canApprove) {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToUnreleased(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Unrelease</a>';
            }

            if (trim($status) == 'F' && $canApprove) {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToReleased(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-check-circle"></i> Release</a>';
            }

            // =====================================
            // RULE STATUS
            // =====================================
            $menuContent = '';

            if ($status === 'P' || $status === 'C') {

                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canDelete) $menuContent .= $deleteBtn;
                if ($canApprove)   $menuContent .= $disapproveBtn;
                if ($canApprove)   $menuContent .= $approveBtn;

            }

            // =====================================
            // DROPDOWN
            // =====================================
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

                $dropdownMenu = '';
            }

            // =====================================
            // STATUS BADGE
            // =====================================
            $badgeClass = 'badge-primary'; // Default

            switch ($status) {

                case 'C':
                    $badgeClass = 'badge-danger';
                    break;

                case 'E':
                    $badgeClass = 'badge-warning';
                    break;

                case 'F':
                    $badgeClass = 'badge-info';
                    break;

                case 'A':
                    $badgeClass = 'badge-success';
                    break;

                default:
                    $badgeClass = 'badge-secondary';
                    break;
            }

            $statusLabel = isset($lm->nmstatus)
                ? $lm->nmstatus
                : $status;

            // =====================================
            // ROW DATA
            // =====================================
            $row[] = $no;
            $row[] = $dropdownMenu;

            $row[] = $lm->docno;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->idbarang_jadi;

            $row[] = $lm->nmbarang;

            $row[] = $lm->buildfor;
            $row[] = $lm->buildunit;


            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;

            $row[] = $lm->inputby;
            $row[] = $this->prod_fmt_inputdate($lm->inputdate);
            $row[] = $this->prod_fmt_inputdate($lm->updatedate);

            $row[] = '<div class="text-center">'
                . '<span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">'
                . htmlspecialchars($statusLabel)
                . '</span>'
                . '</div>';

            $data[] = $row;
        }

        $output = array(

            "draw" => $_POST['draw'],

            "recordsTotal" =>
                $this->m_production
                    ->trx_bom_mst_view_count_all(),

            "recordsFiltered" =>
                $this->m_production
                    ->trx_bom_mst_view_count_filtered(),

            "data" => $data,
        );

        echo $this->fiky_encryption->jDatatable($output);
    }

    public function updateStatusBOM()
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

        // =====================================================
        // VALIDASI APPROVE (A): BOM harus punya detail/komponen
        // =====================================================
        if ($status === 'A') {
            $jmlDtl = $db->table('sc_trx.bom_dtl')
                ->where('docno', $docno)
                ->countAllResults();

            if ($jmlDtl <= 0) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'BOM tidak dapat di-approve karena detail/komponen masih kosong.'
                ]);
            }
        }

        // =====================================================
        // VALIDASI UNRELEASE (F):
        // BOM tidak boleh di-unrelease bila masih dipakai/ditarik
        // oleh Working Order, baik draft (sc_tmp) maupun trx (sc_trx)
        // =====================================================
        if ($status === 'F') {

            // 1) Sudah ditarik WO (transaksi) — WO batal (C) dikecualikan
            $refTrx = $db->query("
                SELECT DISTINCT TRIM(b.docref) AS docref
                FROM sc_trx.workingorder_bom_mst b
                LEFT JOIN sc_trx.workingorder_mst w
                       ON TRIM(w.docno) = TRIM(b.docref)
                WHERE TRIM(b.docno) = ?
                  AND COALESCE(UPPER(TRIM(w.status)), '') <> 'C'
                ORDER BY 1
            ", [$docno])->getResultArray();

            if (!empty($refTrx)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'BOM sudah ditarik WO nomor '
                        . implode(', ', array_column($refTrx, 'docref'))
                        . '. BOM tidak dapat di-unrelease.'
                ]);
            }

            // 2) Sedang diproses tarik WO (draft user di sc_tmp)
            $refTmp = $db->query("
                SELECT TRIM(b.docref) AS docref, TRIM(b.inputby) AS inputby
                FROM sc_tmp.workingorder_bom_mst b
                WHERE TRIM(b.docno) = ?
                ORDER BY b.inputdate DESC NULLS LAST
                LIMIT 1
            ", [$docno])->getRowArray();

            if ($refTmp) {
                $message = 'BOM sedang diproses tarik WO oleh ' . trim($refTmp['inputby']);

                if (trim($refTmp['docref']) !== '') {
                    $message .= ' (WO ' . trim($refTmp['docref']) . ')';
                }

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $message . '. BOM tidak dapat di-unrelease.'
                ]);
            }
        }

        $logSnapshot = $this->productionLogSnapshot('I.R.A.3', $docno, array(
            'event'         => 'APPROVAL',
            'target_status' => $status,
        ));

        $builder = $db->table('sc_trx.bom_mst');
        $builder->where('docno', $docno);
        $info = array('status' => $status);
        $update = $builder->update($info);

        $action = '';
        switch ($status) {
            case 'A': $action = 'A'; break;  // APPROVED → 1 huruf
            case 'F': $action = 'R'; break;  // REJECT → 1 huruf (R)
            // case 'C': $action = 'C'; break;  // CANCEL → 1 huruf
            default:
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Status tidak valid'
                ]);
        }

        if ($update) {
            $this->productionLogWrite($docno, $action, 'I.R.A.3', array_merge($logSnapshot, array(
                'status' => $status,
                'event'  => 'APPROVAL',
            )));

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }

    function add_bom(){

        $data['title']="Input Standart Cost";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.3'; $versirelease='I.R.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.R.A.3'";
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
        $data['mst'] = $this->m_production->q_tmp_bom_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/bom'));
        }
        // =================================s

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_production->q_tmp_bom_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('production/bom/v_add_bom',$data);
    }

    function showing_tmp_bom_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno) . " and inputby='$nama'";
        $data = $this->m_production->q_tmp_bom_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_mst_bom_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno);
        $data = $this->m_production->q_trx_bom_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function getBranchInfo_bom()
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
        $prefix = trim($konfigurasiUmum[0]['bom']) ?? '';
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

    public function getNextSuffix_bom_mst()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.bom_mst')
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


    public function save_bom_mst()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        $doctype_detail = strtoupper(trim($this->request->getPost('doctype_detail')));

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }


        if (!$doctype_detail) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tipe Detail tidak ditemukan'
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.bom_mst');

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
                'doctype'    => 'bom',
                'cabang'     => trim($this->request->getPost('cabang')),
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => trim($this->request->getPost('docdate')),
                'idbarang_jadi'     => trim($this->request->getPost('idbarang_jadi')),
                'buildfor'    => trim($this->request->getPost('buildfor')),
                'buildunit'    => trim($this->request->getPost('buildunit')),
                'minimumqty'   => trim($this->request->getPost('minimumqty')),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                // 'dari_bagian'       => trim($this->request->getPost('dari_bagian')),
                'inactive'       => 'false',


                'status'     => 'E',
                'keterangan' => strtoupper(trim($this->request->getPost('keterangan'))),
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

        if ($doctype_detail == 'MATERIAL') {
            $uniqueid = $this->request->getPost('uniqueidMaterial');
            $idbarang    = strtoupper(trim($this->request->getPost('idbarangMaterial')));
            $nmbarang    = strtoupper(trim($this->request->getPost('nmbarangmaterial')));
            $unit        = strtoupper(trim($this->request->getPost('unitMaterial')));
            $qty         = $this->request->getPost('qtymaterial');
            $standartcost= $this->request->getPost('standartcostmaterial');
            $totalcost   = $this->request->getPost('totalcostmaterial');
            $description = strtoupper(trim($this->request->getPost('description_detail_material')));

        } elseif ($doctype_detail == 'COST') {
            $uniqueid = $this->request->getPost('uniqueidCost');
            $idbarang    = strtoupper(trim($this->request->getPost('idbarangCost')));
            $nmbarang    = strtoupper(trim($this->request->getPost('nmbarangcost')));
            $unit        = strtoupper(trim($this->request->getPost('unitCost')));
            $qty         = $this->request->getPost('qtycost');
            $standartcost= $this->request->getPost('standartcostcost');
            $totalcost   = $this->request->getPost('totalcostcost');
            $description = strtoupper(trim($this->request->getPost('description_detail_cost')));

        } elseif ($doctype_detail == 'WIP') {
            $uniqueid = $this->request->getPost('uniqueidWip');
            $idbarang    = strtoupper(trim($this->request->getPost('idbarangWip')));
            $nmbarang    = strtoupper(trim($this->request->getPost('nmbarangwip')));
            $unit        = strtoupper(trim($this->request->getPost('unitWip')));
            $qty         = $this->request->getPost('qtywip');
            $standartcost= $this->request->getPost('standartcostwip');
            $totalcost   = $this->request->getPost('totalcostwip');
            $description = strtoupper(trim($this->request->getPost('description_detail_wip')));

        } else {

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tipe detail tidak valid'
            ]);

        }


        if (!$idbarang) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Item belum dipilih'
            ]);
        }

        $builderDetail = $db->table('sc_tmp.bom_dtl');

        // =========================
        // CEK DUPLIKASI
        // =========================
        $builderDuplicate = $builderDetail
            ->where('docno', $docno)
            ->where('doctype_detail', $doctype_detail)
            ->where('idbarang', $idbarang)
            ->where('nmbarang', $nmbarang)
            ->where('unit', $unit)
            ->where('inputby', $nama)
            // ->where('description', $description)
        ;

        if ($uniqueid) {
            $builderDuplicate->where('uniqueid !=', $uniqueid);
        }

        $duplicate = $builderDuplicate->countAllResults();

        if ($duplicate > 0) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak boleh menginputkan item yang sama'
            ]);
        }

        // =========================
        // INSERT / UPDATE DETAIL
        // =========================
        if ($idurut) {

            $updateDetail = $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('uniqueid', $uniqueid)
                ->update([
                    'doctype_detail' => $doctype_detail,
                    'idbarang'       => $idbarang,
                    'nmbarang'       => $nmbarang,
                    'unit'           => $unit,
                    'docdate'        => trim($this->request->getPost('docdate')),
                    'qty'            => $qty,
                    'standartcost'   => $standartcost,
                    'totalcost'      => $totalcost,
                    'description'    => $description,
                    'updateby'       => $nama,
                    'updatedate'     => date('Y-m-d H:i:s')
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

            $rawUnique = $doctype_detail . '|' . $idbarang . '|' . $docno . '|' . $inputdate;
            $uniqueid  = hash('sha256', $rawUnique);

            $insertDetail = $builderDetail->insert([
                'docno'          => $docno,
                'doctype_detail' => $doctype_detail,
                'idbarang'       => $idbarang,
                'nmbarang'       => $nmbarang,
                'unit'           => $unit,
                'docdate'        => trim($this->request->getPost('docdate')),
                'qty'            => $qty,
                'standartcost'   => $standartcost,
                'totalcost'      => $totalcost,
                'description'    => $description,
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s'),
                'uniqueid'       => $uniqueid
            ]);
        }

        $totals = $db->query("
            SELECT
                COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'MATERIAL' THEN totalcost ELSE 0 END),0) AS ttlmaterial,
                COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'COST'     THEN totalcost ELSE 0 END),0) AS ttlcost,
                COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'WIP'      THEN totalcost ELSE 0 END),0) AS ttlwip
            FROM sc_tmp.bom_dtl
            WHERE docno = ? AND inputby = ?
        ", [$docno, $nama])->getRowArray();

        $ttlmaterial = (float)$totals['ttlmaterial'];
        $ttlcost     = (float)$totals['ttlcost'];
        $ttlwip      = (float)$totals['ttlwip'];
        $ttlprice    = $ttlmaterial + $ttlcost + $ttlwip;

        $db->table('sc_tmp.bom_mst')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
                'ttlmaterial' => $ttlmaterial,
                'ttlcost'     => $ttlcost,
                'ttlwip'      => $ttlwip,
                'ttlprice'    => $ttlprice,
                'updateby'    => $nama,
                'updatedate'  => date('Y-m-d H:i:s')
            ]);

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



    function clear_bom_Tmp()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_tmp_bom_mst($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('production/trans/bom'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('production/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logRow = $dtl->getRowArray();
        $logDocno = trim((string) ($logRow['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.3', $logDocno, array('event' => 'CLEAR'));
        $builder = $this->db->table('sc_tmp.bom_mst');
        $builder_dtl = $this->db->table('sc_tmp.bom_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();

            $this->productionLogWrite($logDocno, 'D', 'I.R.A.3', array_merge($logSnapshot, array(
                'status' => 'DELETED',
                'event'  => 'CLEAR_DRAFT',
            )));

            return redirect()->to(base_url('production/trans/bom'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                $builder->where('inputby',$nama);
                $builder->delete();
                $builder_dtl->where('inputby',$nama);
                $builder_dtl->delete();

                $this->productionLogWrite($logDocno, 'C', 'I.R.A.3', array_merge($logSnapshot, array(
                    'status' => 'C',
                    'event'  => 'CLEAR_EDIT',
                )));

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('production/trans/bom'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('production/trans/bom'));
        }

    }


    //MATERIAL
    function list_tmp_bom_material_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_bom_material_dtl_view($docno);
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
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_bom_material_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_bom_material_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_bom_material_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_bom_material_dtl_view($docno);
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
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_bom_material_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_bom_material_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    //COST
    function list_tmp_bom_cost_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_bom_cost_dtl_view($docno);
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
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_bom_cost_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_bom_cost_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_bom_cost_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_bom_cost_dtl_view($docno);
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
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_bom_cost_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_bom_cost_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    //WIP
    function list_tmp_bom_wip_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_bom_wip_dtl_view($docno);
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
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_bom_wip_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_bom_wip_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_bom_wip_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_bom_wip_dtl_view($docno);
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
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_bom_wip_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_bom_wip_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function final_input_bom(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_production->q_tmp_bom_mst($param)->getRowArray();
        $status = trim($header['status']);
        $docno  = trim($header['docno']);
        $cek = $this->m_production->q_tmp_bom_mst($paramdtl);
        $cek2 = $this->m_production->q_tmp_bom_mst($paramdtl2);

        $logSnapshot = $this->productionLogSnapshot('I.R.A.3', $docno, array('event' => 'FINALIZE'));
        $logAction   = $this->productionLogExists('sc_trx.bom_mst', $docno) ? 'U' : 'I';


        $builder = $this->db->table('sc_tmp.bom_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.R.A.3');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.R.A.3',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/production/trans/bom'));
        } else {
            // Ambil dari request POST
            $keterangan = strtoupper(trim($this->request->getPost('keterangan')));
            $idbarang_jadi = strtoupper(trim($this->request->getPost('idbarang_jadi')));
            $buildfor_raw   = $this->request->getPost('buildfor');
            $minimumqty_raw = $this->request->getPost('minimumqty');

            // buang pemisah ribuan (koma atau titik tergantung format), lalu pastikan desimal pakai titik
            $buildfor   = str_replace(',', '', (string) $buildfor_raw);   // "23,687.7078" -> "23687.7078"
            $minimumqty = str_replace(',', '', (string) $minimumqty_raw);

            // validasi kalau bukan angka, fallback 0
            $buildfor   = is_numeric($buildfor)   ? $buildfor   : 0;
            $minimumqty = is_numeric($minimumqty) ? $minimumqty : 0;

            // Update data header dulu sebelum set status F
            $updateHeader = [
                'keterangan' => $keterangan,
                'idbarang_jadi' => $idbarang_jadi,
                'buildfor' => $buildfor,
                'minimumqty' => $minimumqty
            ];

            $builder->where('TRIM(docno)', $docno)
                ->where('TRIM(inputby)', $nama)
                ->where('TRIM(status)', 'E')
                ->update($updateHeader);

            $info = array('status' => 'F', 'updatedate' => date('Y-m-d H:i:s'), 'updateby' => $nama);

            $this->db->table('sc_tmp.bom_mst')
                ->where('TRIM(docno)', $docno)
                ->where('TRIM(inputby)', $nama)
                ->where('TRIM(status)', 'E')
                ->update($info);

            $errDb = $this->prod_errorDb();

            if ($errDb !== '') {
                return redirect()->to(base_url('/production/trans/bom'))->with('prod_msg', $this->prod_msg('error', 'Proses gagal : ' . $errDb));
            }

            if ($this->prod_hitungStatus('sc_trx.bom_mst', $docno, null, 'F') > 0) {
                $this->productionLogWrite($docno, $logAction, 'I.R.A.3', array_merge($logSnapshot, array(
                    'status' => 'F',
                    'event'  => 'FINALIZE',
                )));

                return redirect()->to(base_url('/production/trans/bom'))->with('prod_msg', $this->prod_msg('success', 'BOM ' . $docno . ' berhasil di-final.'));
            }

            return redirect()->to(base_url('/production/trans/bom'))->with('prod_msg', $this->prod_msg('warning', 'Dokumen berubah oleh proses lain. Silakan muat ulang.'));
        }

    }

    /* =========================================================
     * Grid detail BOM (JSON) — dipakai 3 tab: MATERIAL / COST / WIP
     * Dipakai oleh inline grid ala pmk_brng
     * (assets/pagejs/production/bom/bom_grid.js).
     * Satu tabel sc_tmp.bom_dtl, dibedakan oleh doctype_detail.
     * ========================================================= */
    public function list_bom_dtl_grid()
    {
        $nama    = trim((string) $this->session->get('nama'));
        $doctype = strtoupper(trim((string) $this->request->getGet('doctype')));

        if (!in_array($doctype, ['MATERIAL', 'COST', 'WIP'], true)) {
            return $this->response->setJSON(array(
                'status'  => false,
                'message' => 'Tipe detail tidak valid',
                'total'   => 0,
                'items'   => array(),
            ));
        }

        $param = " and coalesce(inputby,'') = " . $this->db->escape($nama)
            . " and upper(trim(coalesce(doctype_detail,''))) = " . $this->db->escape($doctype)
            . " order by idurut asc";

        $list  = $this->m_production->q_tmp_bom_dtl($param)->getResultArray();
        $items = array();

        foreach ($list as $lm) {
            $qty  = (float) ($lm['qty'] ?? 0);
            $cost = (float) ($lm['standartcost'] ?? 0);

            $items[] = array(
                'uniqueid'    => trim((string) ($lm['uniqueid'] ?? '')),
                'idurut'      => trim((string) ($lm['idurut'] ?? '')),
                'doctype'     => $doctype,
                'idbarang'    => trim((string) ($lm['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($lm['nmbarang'] ?? '')),
                'qty'         => $qty,
                'unit'        => trim((string) ($lm['unit'] ?? '')),
                'standartcost' => $cost,
                'totalcost'   => (float) ($lm['totalcost'] ?? ($qty * $cost)),
                'description' => trim((string) ($lm['description'] ?? '')),
            );
        }

        return $this->response->setJSON(array(
            'status' => true,
            'total'  => count($items),
            'items'  => $items,
        ));
    }

    public function get_bom_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_production->q_tmp_bom_dtl(" and idurut=" . $this->db->escape($id));

        if (!$data) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Data tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        ]);
    }


    public function delete_bom_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.bom_dtl');
        $nama = trim(session()->get('nama'));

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

            // Ambil docno dari salah satu detail yang akan dihapus
            $firstId = $ids[0];

            $row = $db->table('sc_tmp.bom_dtl')
                ->select('docno')
                ->where('idurut', $firstId)
                ->get()
                ->getRow();

            if (!$row) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            $docno = $row->docno;

            $logSnapshot = $this->productionLogSnapshot('I.R.A.3', $docno, array(
                'event'        => 'DELETE_DETAIL',
                'ids'          => $ids,
                'deleted_data' => $this->productionLogRowsByIds('sc_tmp.bom_dtl', 'idurut', $ids),
            ));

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


            $totals = $db->query("
                SELECT
                    COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'MATERIAL' THEN totalcost ELSE 0 END),0) AS ttlmaterial,
                    COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'COST' THEN totalcost ELSE 0 END),0) AS ttlcost,
                    COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'WIP' THEN totalcost ELSE 0 END),0) AS ttlwip
                FROM sc_tmp.bom_dtl
                WHERE docno = ? AND inputby = ?
            ", [$docno, $nama])->getRowArray();

            $ttlmaterial = (float)$totals['ttlmaterial'];
            $ttlcost     = (float)$totals['ttlcost'];
            $ttlwip      = (float)$totals['ttlwip'];
            $ttlprice    = $ttlmaterial + $ttlcost + $ttlwip;

            $db->table('sc_tmp.bom_mst')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->update([
                    'ttlmaterial' => $ttlmaterial,
                    'ttlcost'     => $ttlcost,
                    'ttlwip'      => $ttlwip,
                    'ttlprice'    => $ttlprice,
                    'updateby'    => $nama,
                    'updatedate'  => date('Y-m-d H:i:s')
                ]);

            $db->transCommit();

            $this->productionLogWrite($docno, 'D', 'I.R.A.3', array_merge($logSnapshot, array(
                'status' => 'DELETED_DETAIL',
                'event'  => 'DELETE_DETAIL',
            )));

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data BOM Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function update_bom_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/bom'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/bom')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.bom_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {
            return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('error', 'Document tidak ditemukan.'));
        }

        // VALIDASI PEMILIK DOKUMEN
        if (trim($dtl['inputby']) !== $nama) {
            return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat diubah.'));
        }

        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.3', trim($docno), array('event' => 'OPEN_EDIT'));

        if ($status === 'F' || $status === 'P') {

            $info = ['status' => 'E', 'updatedate' => date('Y-m-d H:i:s'), 'updateby' => $nama];

            // UPDATE (pengaman status : hanya F/P yang boleh dibuka edit)
            $this->db
                ->table('sc_trx.bom_mst')
                ->where('docno', trim($docno))
                ->whereIn('status', ['F', 'P'])
                ->update($info);

            $errDb = $this->prod_errorDb();

            if ($errDb !== '') {
                return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('error', 'Proses gagal : ' . $errDb));
            }

            if ($this->prod_hitungStatus('sc_trx.bom_mst', $docno, null, 'E') > 0) {
                $this->productionLogWrite(trim($docno), 'E', 'I.R.A.3', array_merge($logSnapshot, array(
                    'status' => 'E',
                    'event'  => 'OPEN_EDIT',
                )));

                return redirect()->to(base_url('production/trans/add_bom'))->with('prod_msg', $this->prod_msg('success', 'BOM ' . trim($docno) . ' berhasil dibuka untuk edit.'));
            }

            return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('warning', 'Dokumen berubah oleh proses lain. Silakan muat ulang.'));
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/bom')
        )->with(
            'warning',
            'Document sedang diproses user lain'
        );
    }

    function detail_bom_()
    {
        /* Penambahan Squence */
        $data['title']="Detail Bill Of Material";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('production/trans/bom'));
        }
        $kodemenu='I.R.A.3'; $versirelease='I.R.A.3/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.3'";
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
        $param = " and coalesce(docno,'') = " . $this->db->escape($decoded_docno);
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_production->q_trx_bom_mst($param)->getRowArray();
        return $this->template->render('production/bom/v_detail_bom',$data);
    }

    public function cancel_bom_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/bom'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/bom')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.bom_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {
            return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('error', 'Document tidak ditemukan.'));
        }

        // VALIDASI PEMILIK DOKUMEN
        if (trim($dtl['inputby']) !== $nama) {
            return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat dicancel.'));
        }

        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.3', trim($docno), array('event' => 'CANCEL'));

        if ($status === 'F' || $status === 'P') {
            $info = ['status' => 'C', 'updatedate' => date('Y-m-d H:i:s'), 'updateby' => $nama];

            $this->db->transStart();

            try {
                $this->db
                    ->table('sc_trx.bom_mst')
                    ->where('docno', trim($docno))
                    ->whereIn('status', ['F', 'P'])
                    ->update($info);

                $errDb = $this->prod_errorDb();

                if ($errDb !== '') {
                    $this->db->transRollback();
                    return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('error', 'Proses gagal : ' . $errDb));
                }
                if ($this->prod_hitungStatus('sc_trx.bom_mst', $docno, null, 'C') <= 0) {
                    $this->db->transRollback();
                    return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('warning', 'Dokumen sudah dicancel / berubah oleh proses lain.'));
                }

                $this->db
                    ->table('sc_trx.bom_dtl')
                    ->where('docno', trim($docno))
                    ->update($info);

                $this->db->transComplete();
            } catch (\Throwable $e) {
                $this->db->transRollback();
                return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('error', $this->prod_pesan_db($e)));
            }

            if ($this->db->transStatus() === false) {
                return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('error', 'Gagal cancel document.'));
            }

            $this->productionLogWrite(trim($docno), 'C', 'I.R.A.3', array_merge($logSnapshot, array(
                'status' => 'C',
                'event'  => 'CANCEL',
            )));

            return redirect()->to(base_url('production/trans/bom'))->with('prod_msg', $this->prod_msg('success', 'BOM ' . trim($docno) . ' berhasil dicancel.'));
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/bom')
        )->with(
            'warning',
            'Document tidak bisa dicancel'
        );
    }




    /* Working Order  */

    public function workingorder()
    {
        $data['title']="Working Order";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.4'; $versirelease='I.R.A.4/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.4'";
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
        $dtl = $this->m_production->q_tmp_workingorder_mst($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('production/trans/clear_workingorder_Tmp');
            $urlnext = base_url('production/trans/add_workingorder');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.R.A.4';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        // Ringkasan kartu dashboard (total / finish / unfinish / final)
        $data['summary'] = $this->m_production->q_summary_wo();


        return $this->template->render('/production/workingorder/v_workingorder',$data);
    }

    function list_workingorder_mst(){

        $list = $this->m_production->get_trx_workingorder_mst_view();

        $data = array();
        $no   = $_POST['start'];

        $kmenu = 'I.R.A.4';

        $nama = trim($this->session->get('nama'));
        $role = trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] =
            $this->m_role
                ->detail_user_akses($role, $kmenu)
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

        $canInput =
            isset($datadtl['dtl_akses']['a_input']) &&
            trim($datadtl['dtl_akses']['a_input']) === 't';

        $canDelete =
            isset($datadtl['dtl_akses']['a_delete']) &&
            trim($datadtl['dtl_akses']['a_delete']) === 't';

        $canApprove = isset($datadtl['dtl_akses']['a_approve1']) && trim($datadtl['dtl_akses']['a_approve1']) === 't';


        foreach ($list as $lm) {

            $no++;

            $row = array();

            $status   = strtoupper(trim($lm->status));
            $docno    = trim($lm->docno);
            $docnoHex = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $deleteBtn = '';
            $disapproveBtn = '';
            $approveBtn = '';


            // =====================================
            // UPDATE
            // =====================================
            if ($canUpdate  && trim($lm->inputby) == $nama && $status=='F') {

                $updateBtn = '
                <a class="dropdown-item bg-warning"
                   href="' . base_url('production/trans/update_workingorder_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Update Working Order : ' . $docno . '\')">

                    <i class="fa fa-edit"></i> Update

                </a>';
            }

            // =====================================
            // DETAIL
            // =====================================
            if ($canView) {

                $detailBtn = '
                <a class="dropdown-item"
                   style="background-color:#3badf6;"
                   href="' . base_url('production/trans/detail_workingorder_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">

                    <i class="fa fa-eye"></i> Detail

                </a>';
            }

            /* Tombol Cancel dihapus dari list — sudah digantikan tombol Hapus
               pada halaman detail (status F + inputby = login). */

            if (trim($status) == 'A' && $canApprove) {
                $disapproveBtn = '<a class="dropdown-item bg-danger" href="#" onclick="setToProgress(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-times-circle"></i> Progress</a>';
            }

            if (trim($status) == 'F' && $canApprove) {
                $approveBtn = '<a class="dropdown-item bg-success" href="#" onclick="setToCompleted(\'' . trim($lm->docno) . '\');">
                    <i class="fa fa-check-circle"></i> Complete</a>';
            }

            // =====================================
            // RULE STATUS
            // =====================================
            $menuContent = '';

            if ($status === 'P' || $status === 'C') {

                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canDelete) $menuContent .= $deleteBtn;
                if ($canApprove)   $menuContent .= $disapproveBtn;
                if ($canApprove)   $menuContent .= $approveBtn;
            }

            // =====================================
            // DROPDOWN
            // =====================================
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

                $dropdownMenu = '';
            }

            // =====================================
            // STATUS BADGE
            // =====================================
            $badgeClass = 'badge-primary'; // Default

            switch ($status) {

                case 'C':
                    $badgeClass = 'badge-danger';
                    break;

                case 'E':
                    $badgeClass = 'badge-warning';
                    break;

                case 'F':
                    $badgeClass = 'badge-info';
                    break;
                case 'A':
                    $badgeClass = 'badge-success';
                    break;
                default:
                    $badgeClass = 'badge-secondary';
                    break;
            }

            $statusLabel = isset($lm->nmstatus)
                ? $lm->nmstatus
                : $status;

            // =====================================
            // ROW DATA
            // =====================================
            $row[] = $no;
            $row[] = $dropdownMenu;

            $row[] = $lm->docno;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->nmcustomer;

            $row[] = $lm->alamatcust;

            $row[] = $lm->nmkota;
            $row[] = $lm->noso;
            $row[] = $lm->docdatefinish;


            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;

            $row[] = $lm->inputby;
            $row[] = $this->prod_fmt_inputdate($lm->inputdate);
            $row[] = $this->prod_fmt_inputdate($lm->updatedate);

            $row[] = '<div class="text-center">'
                . '<span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">'
                . htmlspecialchars($statusLabel)
                . '</span>'
                . '</div>';

            $data[] = $row;
        }

        $output = array(

            "draw" => $_POST['draw'],

            "recordsTotal" =>
                $this->m_production
                    ->trx_workingorder_mst_view_count_all(),

            "recordsFiltered" =>
                $this->m_production
                    ->trx_workingorder_mst_view_count_filtered(),

            "data" => $data,
        );

        echo $this->fiky_encryption->jDatatable($output);
    }


    public function updateStatusWO()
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

        // =====================================================
        // VALIDASI APPROVE (A): WO harus sudah punya BOM detail
        // =====================================================
        if ($status === 'A') {
            $jmlDtl = $db->table('sc_trx.workingorder_bom_dtl')
                ->where('docref', $docno)
                ->countAllResults();

            if ($jmlDtl <= 0) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Working Order tidak dapat di-approve karena BOM detail masih kosong.'
                ]);
            }
        }

        $logSnapshot = $this->productionLogSnapshot('I.R.A.4', $docno, array(
            'event'         => 'APPROVAL',
            'target_status' => $status,
        ));

        $builder = $db->table('sc_trx.workingorder_mst');
        $builder->where('docno', $docno);
        $info = array('status' => $status);
        $update = $builder->update($info);

        $action = '';
        switch ($status) {
            case 'A': $action = 'A'; break;  // APPROVED → 1 huruf
            case 'F': $action = 'R'; break;  // REJECT → 1 huruf (R)
            // case 'C': $action = 'C'; break;  // CANCEL → 1 huruf
            default:
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Status tidak valid'
                ]);
        }

        if ($update) {
            $this->productionLogWrite($docno, $action, 'I.R.A.4', array_merge($logSnapshot, array(
                'status' => $status,
                'event'  => 'APPROVAL',
            )));

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }

    function add_workingorder(){

        $data['title']="Input Working Order";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.4'; $versirelease='I.R.A.4/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.R.A.4'";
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
        $data['mst'] = $this->m_production->q_tmp_workingorder_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/workingorder'));
        }
        // =================================s

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_production->q_tmp_workingorder_mst($param)->getRowArray();
        $data['has_bom_history'] = false;
        if (!empty($data['dtldata']['docno'])) {
            $data['has_bom_history'] = $this->prod_wo_bom_history_exists(trim((string) $data['dtldata']['docno']));
        }
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('production/workingorder/v_add_workingorder',$data);
    }

    function showing_tmp_workingorder_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno) . " and inputby='$nama'";
        $data = $this->m_production->q_tmp_workingorder_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_trx_workingorder_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno);
        $data = $this->m_production->q_trx_workingorder_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function getBranchInfo_workingorder()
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

        // mapping nmbranch → kode suffix (normalisasi: spasi/titik/angka/romawi)
        $branchKey = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $row['nmbranch']));

        $map = [
            'PTJATIMTAMANSTEELMFG' => 'PT',
            'PTJATIMTAMANSTEEL'    => 'PT',
            'JATIMTAMANSTEELMFG'   => 'PT',
            'JATIMTAMANSTEEL'      => 'PT',
            'PLANTI'               => 'PA',
            'PLANT1'               => 'PA',
            'PLAN1'                => 'PA',
            'PLANTII'              => 'PB',
            'PLANT2'               => 'PB',
            'PLAN2'                => 'PB',
        ];

        $kodeSuffix = strtoupper(trim($map[$branchKey] ?? ''));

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
        $prefix = trim($konfigurasiUmum[0]['workorder']) ?? '';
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

    public function getNextSuffix_workingorder_mst()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.workingorder_mst')
            ->select('docno')
            ->where("UPPER(docno) LIKE " . $this->db->escape(strtoupper($like) . '%'))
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


    public function save_workingorder_mst()
    {
        $nama = trim($this->session->get('nama'));
        $docnoWo  = strtoupper(trim((string) $this->request->getPost('docno')));
        $docnoBom = strtoupper(trim((string) $this->request->getPost('docnobom')));

        // Resolve cabang: terima idbranch (01.02) atau nama (PLANT II / PLANT 2)
        // lalu simpan sebagai idbranch. Tidak ada fallback ke PT.
        $cabangPost     = trim((string) $this->request->getPost('cabang'));
        $cabangResolved = $this->prod_resolve_branch_id($cabangPost);
        // $idurut = $this->request->getPost('idurut');
        // $doctype_detail = strtoupper(trim($this->request->getPost('doctype_detail')));

        if (!$docnoWo) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }


        // if (!$doctype_detail) {
        //     return $this->response->setJSON([
        //         'success' => false,
        //         'message' => 'Tipe Detail tidak ditemukan'
        //     ]);
        // }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.workingorder_mst');

        $exists = $builderHeader
            ->where('docno', $docnoWo)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        // =========================
        // INSERT HEADER JIKA BELUM ADA
        // =========================
        if ($exists == 0) {

            $kdcustomer   = trim($this->request->getPost('kdcustomer'));
            $nmcustomer   = trim($this->request->getPost('nmcustomer'));
            $alamatcustomer   = trim($this->request->getPost('alamatcustomer'));

            $insertHeader = $builderHeader->insert([
                'docno'      => $docnoWo,
                'doctype'    => 'workingorder',
                'cabang'     => $cabangResolved,
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => trim($this->request->getPost('docdate')),
                'docdatefinish' => !empty(trim($this->request->getPost('docdatefinish') ?? ''))
                    ? date('Y-m-d', strtotime($this->request->getPost('docdatefinish')))
                    : null,
                'kdcustomer'     => strtoupper($kdcustomer),
                'nmcustomer'     => strtoupper($nmcustomer),
                'alamatcustomer' => strtoupper($alamatcustomer),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                'status'     => 'E',
                'keterangan' => strtoupper(trim($this->request->getPost('keterangan'))),
                'noso' => strtoupper(trim($this->request->getPost('noso'))),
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

        /*
        |--------------------------------------------------------------------------
        | 2. CEK BOM SUDAH DIPILIH ATAU BELUM
        |--------------------------------------------------------------------------
        */
        $cekBom = $db->table('sc_tmp.workingorder_bom_mst')
            ->where('docno', $docnoBom)
            ->where('inputby', $nama)
            ->where('docref', $docnoWo)
            ->countAllResults();

        if ($cekBom > 0) {

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'BOM sudah dipilih'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 3. AMBIL BOM MST
        |--------------------------------------------------------------------------
        */
        $bomMst = $db->table('sc_trx.bom_mst')
            ->where('docno', $docnoBom)
            ->get()
            ->getRowArray();

        if (!$bomMst) {

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'BOM tidak ditemukan'
            ]);
        }

        // =====================================================
        // VALIDASI R1 : BOM harus berstatus APPROVE (A)
        // agar boleh ditarik ke Working Order.
        // =====================================================
        if (strtoupper(trim($bomMst['status'])) !== 'A') {

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'BOM belum di-approve (status bukan A). Tidak dapat ditarik ke WO.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 4. INSERT WORKINGORDER_BOM_MST
        |--------------------------------------------------------------------------
        */
        // -----------------------------------------------------
        // PENGUAT: nmbarang_jadi sering kosong karena bom_mst
        // tidak selalu menyimpannya. Ambil dari master barang.
        // -----------------------------------------------------
        $nmJadi = trim((string) ($bomMst['nmbarang_jadi'] ?? ''));

        if ($nmJadi === '') {
            $rowBarang = $db->query("
                SELECT TRIM(nmbarang) AS nmbarang
                  FROM sc_mst.mbarang
                 WHERE TRIM(idbarang) = TRIM(?)
                 LIMIT 1
            ", [trim((string) ($bomMst['idbarang_jadi'] ?? ''))])->getRowArray();

            $nmJadi = trim((string) ($rowBarang['nmbarang'] ?? ''));
        }

        if ($nmJadi === '') {
            $nmJadi = trim((string) ($bomMst['idbarang_jadi'] ?? ''));
        }

        $insertBomMst = $bomMst;

        unset($insertBomMst['id']);
        unset($insertBomMst['idurut']);
        unset($insertBomMst['dari_bagian']);
        unset($insertBomMst['inactive']);

        $insertBomMst['docref']    = $docnoWo;
        $insertBomMst['desc_bom']    = $insertBomMst['keterangan'];
        $insertBomMst['nmbarang_jadi'] = $nmJadi;
        $insertBomMst['inputby']   = $nama;
        $insertBomMst['inputdate'] = date('Y-m-d H:i:s');
        unset($insertBomMst['keterangan']);

        $db->table('sc_tmp.workingorder_bom_mst')
            ->insert($insertBomMst);

        /*
        |--------------------------------------------------------------------------
        | 5. AMBIL BOM DETAIL
        |--------------------------------------------------------------------------
        */
        $bomDtl = $db->table('sc_trx.bom_dtl')
            ->where('docno', $docnoBom)
            ->get()
            ->getResultArray();

        /*
        |--------------------------------------------------------------------------
        | 6. INSERT WORKINGORDER_BOM_DTL
        |--------------------------------------------------------------------------
        */
        foreach ($bomDtl as $row) {

            unset($row['id']);

            $row['docref']    = $docnoWo;
            $row['inputby']   = $nama;
            $row['inputdate'] = date('Y-m-d H:i:s');

            $db->table('sc_tmp.workingorder_bom_dtl')
                ->insert($row);
        }

        // -----------------------------------------------------
        // CATAT BOM BARU PADA LOG (HANYA MODE EDIT WO)
        // -----------------------------------------------------
        if ($this->prod_bom_log_ready()) {
            $woTmp = $db->query("
                SELECT TRIM(docno) AS docno,
                       TRIM(COALESCE(docnotmp, '')) AS docnotmp,
                       TRIM(status) AS status
                  FROM sc_tmp.workingorder_mst
                 WHERE TRIM(docno) = TRIM(?)
                   AND TRIM(inputby) = TRIM(?)
                 LIMIT 1
            ", [$docnoWo, $nama])->getRowArray();

            if ($woTmp
                && trim((string) ($woTmp['docnotmp'] ?? '')) !== ''
                && strtoupper(trim((string) ($woTmp['status'] ?? ''))) === 'E') {

                $pending = $this->prod_wo_bom_log_pending(trim((string) $woTmp['docnotmp']), $nama);

                if ($pending) {
                    $db->table('sc_log.workingorder_bom_change')
                        ->where('id', $pending['id'])
                        ->update([
                            'bomno_baru'     => $docnoBom,
                            'idbarang_baru'  => $bomMst['idbarang_jadi'] ?? null,
                            'nmbarang_baru'  => $nmJadi,
                            'buildfor_baru'  => $bomMst['buildfor'] ?? null,
                            'buildunit_baru' => $bomMst['buildunit'] ?? null,
                            'desc_bom_baru'  => $insertBomMst['desc_bom'] ?? null,
                        ]);
                }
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



    function clear_workingorder_Tmp()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_tmp_workingorder_mst($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('production/trans/workingorder'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('production/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logRow = $dtl->getRowArray();
        $logDocno = trim((string) ($logRow['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.4', $logDocno, array('event' => 'CLEAR'));
        $builder = $this->db->table('sc_tmp.workingorder_mst');
        $builder_dtl = $this->db->table('sc_tmp.workingorder_bom_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();

            $this->productionLogWrite($logDocno, 'D', 'I.R.A.4', array_merge($logSnapshot, array(
                'status' => 'DELETED',
                'event'  => 'CLEAR_DRAFT',
            )));

            return redirect()->to(base_url('production/trans/workingorder'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                // Batalkan log perubahan BOM yang masih PENDING
                if ($this->prod_bom_log_ready()) {
                    try {
                        $this->db->table('sc_log.workingorder_bom_change')
                            ->where('status', 'PENDING')
                            ->where('inputby', $nama)
                            ->update([
                                'status'    => 'CANCELLED',
                                'applyby'   => $nama,
                                'applydate' => date('Y-m-d H:i:s'),
                            ]);
                    } catch (\Throwable $e) {
                        // jangan gagalkan proses cancel WO
                    }
                }

                $builder->where('inputby',$nama);
                $builder->delete();
                $builder_dtl->where('inputby',$nama);
                $builder_dtl->delete();

                $this->productionLogWrite($logDocno, 'C', 'I.R.A.4', array_merge($logSnapshot, array(
                    'status' => 'C',
                    'event'  => 'CLEAR_EDIT',
                )));

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('production/trans/workingorder'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('production/trans/workingorder'));
        }

    }

    //BOM
    function list_tmp_workingorder_bom_mst(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_workingorder_bom_mst_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            // $row[] = $lm->idurut;
            $row[] = '
            <div class="btn-group">

                <button type="button"
                        class="btn btn-warning btn-sm btn-edit"
                        data-id="'.$lm->docno.'">
                    <i class="fa fa-edit"></i>
                </button>
                <button type="button"
                        class="btn btn-success btn-sm btn-save-update d-none"
                        data-id="'.$lm->docno.'">
                    <i class="fa fa-check"></i>
                </button>

                &nbsp
                <button type="button"
                        class="btn btn-secondary btn-sm btn-cancel-update d-none"
                        data-id="'.$lm->docno.'">
                    <i class="fa fa-times"></i>
                </button>
                <button type="button"
                        class="btn btn-danger btn-sm btn-delete"
                        data-id="'.$lm->docno.'">
                    <i class="fa fa-trash"></i>
                </button>
                

            </div>';
            $row[] = $lm->docno;
            $row[] = $lm->desc_bom;
            $row[] = $lm->idbarang_jadi;
            $row[] = $lm->nmbarang_jadi;
            // $row[] = '<div class="ratakanan">'. number_format($lm->buildfor, 4, '.', ',') . '</div>';
            $row[] = '
            <input type="text"
                class="form-control form-control-sm jaccseparator ratakanan buildfor-input"
                data-id="'.$lm->docno.'"
                value="'.number_format($lm->buildfor, 4, '.', ',').'"
                disabled>';
            $row[] = $lm->buildunit;
            // $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->ttlprice, 4, '.', ',') . '</div>';
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_workingorder_bom_mst_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_workingorder_bom_mst_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_workingorder_bom_mst(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_workingorder_bom_mst_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            // $row[] = $lm->idurut;

            //item
            $row[] = $lm->docno;
            $row[] = $lm->desc_bom;
            $row[] = $lm->idbarang_jadi;
            $row[] = $lm->nmbarang_jadi;
            $row[] = '<div class="ratakanan">'. number_format($lm->buildfor, 4, '.', ',') . '</div>';
            $row[] = $lm->buildunit;
            // $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->ttlprice, 4, '.', ',') . '</div>';
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_workingorder_bom_mst_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_workingorder_bom_mst_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    //MATERIAL
    function list_tmp_workingorder_material_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_workingorder_material_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->docref;
            $row[] = $lm->docno;

            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_workingorder_material_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_workingorder_material_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_workingorder_material_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_workingorder_material_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->docref;
            $row[] = $lm->docno;

            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_workingorder_material_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_workingorder_material_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    //COST
    function list_tmp_workingorder_cost_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_workingorder_cost_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->docref;
            $row[] = $lm->docno;

            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_workingorder_cost_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_workingorder_cost_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_workingorder_cost_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_workingorder_cost_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->docref;
            $row[] = $lm->docno;

            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_workingorder_cost_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_workingorder_cost_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    //WIP
    function list_tmp_workingorder_wip_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_workingorder_wip_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->docref;
            $row[] = $lm->docno;

            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_workingorder_wip_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_workingorder_wip_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function list_trx_workingorder_wip_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_workingorder_wip_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->docref;
            $row[] = $lm->docno;

            //item
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_workingorder_wip_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_workingorder_wip_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function final_input_workingorder(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_production->q_tmp_workingorder_mst($param)->getRowArray();
        $status = trim($header['status']);
        $docno  = trim($header['docno']);
        $cek = $this->m_production->q_tmp_workingorder_mst($paramdtl);
        $cek2 = $this->m_production->q_tmp_workingorder_mst($paramdtl2);

        $logSnapshot = $this->productionLogSnapshot('I.R.A.4', $docno, array('event' => 'FINALIZE'));
        $logAction   = $this->productionLogExists('sc_trx.workingorder_mst', $docno) ? 'U' : 'I';


        $builder = $this->db->table('sc_tmp.workingorder_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.R.A.4');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.R.A.4',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/production/trans/workingorder'));
        } else {
            // Ambil dari request POST
            $keterangan = strtoupper(trim($this->request->getPost('keterangan')));
            $kdcustomer = strtoupper(trim($this->request->getPost('kdcustomer')));
            $nmcustomer = strtoupper(trim($this->request->getPost('nmcustomer')));
            $alamatcustomer = strtoupper(trim($this->request->getPost('alamatcustomer')));
            $noso = strtoupper(trim($this->request->getPost('noso')));

            $db = $this->db;
            $db->transBegin();

            try {
                // Kunci per WO (hindari final ganda / bentrok cancel)
                $db->query("SELECT pg_advisory_xact_lock(hashtext(?))", [$docno]);

                // Penguat nmbarang_jadi (tmp) sebelum trigger memindahkan BOM
                $this->prod_heal_wo_bom_nmbarang($docno, $nama);

                // -------------------------------------------------
                // RESOLVE LOG PERUBAHAN BOM (SEBELUM STATUS F)
                // -------------------------------------------------
                $log     = null;
                $newBom  = '';
                $logNoop = false;

                if ($this->prod_bom_log_ready()) {
                    $log = $this->prod_wo_bom_log_pending($docno, $nama);
                }

                if ($log) {
                    $oldRef = trim((string) ($log['bomno_referensi'] ?? ''));
                    if ($oldRef === '') {
                        $oldRef = trim((string) ($log['bomno_lama'] ?? ''));
                    }

                    $newBom = trim((string) ($log['bomno_baru'] ?? ''));

                    $tmpBoms = $db->query("
                        SELECT TRIM(docno) AS docno
                          FROM sc_tmp.workingorder_bom_mst
                         WHERE TRIM(docref) = TRIM(?)
                           AND TRIM(inputby) = TRIM(?)
                    ", [$docno, $nama])->getResultArray();

                    $adaLama  = false;
                    $kandidat = [];

                    foreach ($tmpBoms as $tb) {
                        $bn = trim((string) ($tb['docno'] ?? ''));
                        if ($bn === '') {
                            continue;
                        }

                        if ($bn === trim((string) ($log['bomno_lama'] ?? '')) || $bn === $oldRef) {
                            $adaLama = true;
                        } else {
                            $kandidat[] = $bn;
                        }
                    }

                    if ($newBom === '') {
                        $kandidat = array_values(array_unique($kandidat));

                        if (count($kandidat) === 1) {
                            $newBom = $kandidat[0];
                        } elseif ($adaLama) {
                            $newBom  = trim((string) ($log['bomno_lama'] ?? ''));
                            $logNoop = true;
                        } else {
                            throw new \Exception('BOM baru belum dipilih. Tarik BOM pengganti sebelum Simpan Final.');
                        }
                    }

                    if ($newBom === '') {
                        throw new \Exception('BOM baru belum dipilih. Tarik BOM pengganti sebelum Simpan Final.');
                    }

                    $adaBaru = false;
                    foreach ($tmpBoms as $tb) {
                        if (trim((string) ($tb['docno'] ?? '')) === $newBom) {
                            $adaBaru = true;
                            break;
                        }
                    }

                    if (!$logNoop && !$adaBaru) {
                        throw new \Exception('BOM baru ' . $newBom . ' tidak ditemukan pada draft WO. Silakan tarik ulang BOM.');
                    }

                    if (trim((string) ($log['jenis'] ?? '')) === 'GANTI_BOM'
                        && $oldRef !== ''
                        && $newBom === trim((string) ($log['bomno_lama'] ?? ''))
                        && $oldRef === trim((string) ($log['bomno_lama'] ?? ''))) {
                        $logNoop = true;
                    }
                }

                // Update data header dulu sebelum set status F
                $updateHeader = [
                    'noso'              => $noso,
                    'keterangan'        => $keterangan,
                    'kdcustomer'        => $kdcustomer,
                    'nmcustomer'        => $nmcustomer,
                    'alamatcustomer'    => $alamatcustomer,
                ];

                $headerUpdated = $builder->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update($updateHeader);

                if ($headerUpdated === false) {
                    throw new \Exception($this->prod_errorDb());
                }

                $info = array('status' => 'F', 'updatedate' => date('Y-m-d H:i:s'), 'updateby' => $nama);

                $statusUpdated = $this->db->table('sc_tmp.workingorder_mst')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update($info);

                if ($statusUpdated === false) {
                    throw new \Exception($this->prod_errorDb());
                }

                // -------------------------------------------------
                // TERAPKAN HEADER TURUNAN (SETELAH TRIGGER GANTI BOM)
                // -------------------------------------------------
                if ($log) {
                    if ($logNoop) {
                        $this->prod_wo_bom_log_mark($log['id'], 'CANCELLED', $nama);
                    } else {
                        $oldRef2 = trim((string) ($log['bomno_referensi'] ?? ''));
                        if ($oldRef2 === '') {
                            $oldRef2 = trim((string) ($log['bomno_lama'] ?? ''));
                        }

                        if (trim((string) ($log['bomno_baru'] ?? '')) === '' && $newBom !== '') {
                            $db->table('sc_log.workingorder_bom_change')
                                ->where('id', $log['id'])
                                ->update(['bomno_baru' => $newBom]);
                        }

                        $affected = ['woe' => 0, 'mr' => 0, 'pbp' => 0, 'bpnm' => 0, 'total' => 0];

                        if ($oldRef2 !== '') {
                            $affected = $this->prod_apply_wo_bom_downstream($docno, $oldRef2, $newBom, $nama);
                        }

                        $this->prod_wo_bom_log_mark($log['id'], 'APPLIED', $nama, $affected);
                    }
                }

                if ($db->transStatus() === false) {
                    throw new \Exception('Transaksi gagal');
                }

                $db->transCommit();

                if ($this->prod_hitungStatus('sc_trx.workingorder_mst', $docno, null, 'F') > 0) {
                    $this->productionLogWrite($docno, $logAction, 'I.R.A.4', array_merge($logSnapshot, array(
                        'status' => 'F',
                        'event'  => 'FINALIZE',
                    )));

                    return redirect()->to(base_url('/production/trans/workingorder'))->with('prod_msg', $this->prod_msg('success', 'Working Order ' . $docno . ' berhasil di-final.'));
                }

                return redirect()->to(base_url('/production/trans/workingorder'))->with('prod_msg', $this->prod_msg('warning', 'Dokumen berubah oleh proses lain. Silakan muat ulang.'));

            } catch (\Throwable $e) {
                $db->transRollback();
                return redirect()->to(base_url('/production/trans/workingorder'))->with('prod_msg', $this->prod_msg('error', 'Proses gagal : ' . $e->getMessage()));
            }
        }

    }

    public function get_workingorder_bom_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_production->q_tmp_workingorder_bom_dtl(" and idurut=" . $this->db->escape($id));

        if (!$data) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Data tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        ]);
    }

    /* Preview dampak ganti BOM / konfirmasi final WO (read-only). */
    public function preview_workingorder_bom_change()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $ids   = $this->request->getPost('ids');
        $docno = trim((string) $this->request->getPost('docno'));
        $docref = trim((string) $this->request->getPost('docref'));

        if (!is_array($ids)) {
            $ids = ($ids === null || $ids === '') ? [] : [$ids];
        }

        $isEdit  = false;
        $wono    = '';
        $bomno   = '';
        $bomRow  = null;
        $woRow   = null;

        if (!empty($ids)) {
            $id = trim((string) $ids[0]);

            $bomRow = $this->db->query("
                SELECT TRIM(docno) AS docno, TRIM(docref) AS docref,
                       idbarang_jadi, nmbarang_jadi, buildfor, buildunit, desc_bom
                  FROM sc_tmp.workingorder_bom_mst
                 WHERE TRIM(docno) = TRIM(?)
                   AND TRIM(inputby) = TRIM(?)
                   " . ($docref !== '' ? "AND TRIM(docref) = TRIM(?)" : "") . "
                 LIMIT 1
            ", $docref !== '' ? [$id, $nama, $docref] : [$id, $nama])->getRowArray();

            if (!$bomRow) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data BOM tidak ditemukan.'
                ]);
            }

            $wono  = trim((string) $bomRow['docref']);
            $bomno = trim((string) $bomRow['docno']);

            $woRow = $this->db->query("
                SELECT TRIM(docno) AS docno,
                       TRIM(COALESCE(docnotmp, '')) AS docnotmp,
                       TRIM(status) AS status
                  FROM sc_tmp.workingorder_mst
                 WHERE TRIM(docno) = TRIM(?)
                   AND TRIM(inputby) = TRIM(?)
                 LIMIT 1
            ", [$wono, $nama])->getRowArray();
        } elseif ($docno !== '') {
            $woRow = $this->db->query("
                SELECT TRIM(docno) AS docno,
                       TRIM(COALESCE(docnotmp, '')) AS docnotmp,
                       TRIM(status) AS status
                  FROM sc_tmp.workingorder_mst
                 WHERE TRIM(docno) = TRIM(?)
                   AND TRIM(inputby) = TRIM(?)
                 LIMIT 1
            ", [$docno, $nama])->getRowArray();

            if (!$woRow) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Draft WO tidak ditemukan.'
                ]);
            }

            $wono = trim((string) $woRow['docno']);
        } else {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter tidak lengkap.'
            ]);
        }

        $isEdit = $woRow
            && trim((string) ($woRow['docnotmp'] ?? '')) !== ''
            && strtoupper(trim((string) ($woRow['status'] ?? ''))) === 'E';

        $pending  = $isEdit ? $this->prod_wo_bom_log_pending($wono, $nama) : null;
        $bomnoRef = '';

        if ($pending) {
            $bomnoRef = trim((string) ($pending['bomno_referensi'] ?? ''));
            if ($bomnoRef === '') {
                $bomnoRef = trim((string) ($pending['bomno_lama'] ?? ''));
            }
        }

        if ($bomnoRef === '') {
            $bomnoRef = $bomno; // preview hapus: BOM yang akan dihapus
        }

        $drafts  = $isEdit ? $this->prod_wo_bom_active_draft_rows($wono) : [];
        $impacts = ($isEdit && $bomnoRef !== '')
            ? $this->prod_wo_bom_impact_rows($wono, $bomnoRef)
            : [];

        $hasPbpFinal = false;
        $hasPrinted  = false;

        foreach ($impacts as $r) {
            $st = strtoupper(trim((string) ($r['status'] ?? '')));

            if (trim((string) ($r['modul'] ?? '')) === 'PENERIMAAN BP'
                && in_array($st, ['F', 'P', 'A'], true)) {
                $hasPbpFinal = true;
            }

            if ($st === 'P') {
                $hasPrinted = true;
            }
        }

        // BOM baru mungkin belum tercatat di log (mis. BOM ditarik lebih dulu,
        // baru BOM lama dihapus). Infer dari BOM yang ada di draft.
        $bomnoBaru = $pending ? trim((string) ($pending['bomno_baru'] ?? '')) : '';

        if ($isEdit && $pending && $bomnoBaru === '' && $bomnoRef !== '') {
            $tmpBoms = $this->db->query("
                SELECT TRIM(docno) AS docno
                  FROM sc_tmp.workingorder_bom_mst
                 WHERE TRIM(docref) = TRIM(?)
                   AND TRIM(inputby) = TRIM(?)
            ", [$wono, $nama])->getResultArray();

            $kandidat = [];
            foreach ($tmpBoms as $tb) {
                $bn = trim((string) ($tb['docno'] ?? ''));
                if ($bn === '') {
                    continue;
                }

                if ($bn !== trim((string) ($pending['bomno_lama'] ?? '')) && $bn !== $bomnoRef) {
                    $kandidat[] = $bn;
                }
            }

            $kandidat = array_values(array_unique($kandidat));
            if (count($kandidat) === 1) {
                $bomnoBaru = $kandidat[0];
            }
        }

        return $this->response->setJSON([
            'status'       => true,
            'log_ready'    => $this->prod_bom_log_ready(),
            'is_edit'      => $isEdit,
            'wono'         => $wono,
            'bomno_lama'   => $bomnoRef,
            'bomno_baru'   => $bomnoBaru,
            'has_pending'  => (bool) $pending,
            'drafts'       => $drafts,
            'draft_count'  => count($drafts),
            'impacts'      => $impacts,
            'impact_count' => count($impacts),
            'has_pbp_final'=> $hasPbpFinal,
            'has_printed'  => $hasPrinted,
        ]);
    }

    /* Riwayat BOM sebuah WO (read-only). */
    public function list_workingorder_bom_history()
    {
        $role  = trim((string) $this->session->get('roleid'));
        $docno = trim((string) $this->request->getPost('docno'));

        $akses   = $this->m_role->detail_user_akses($role, 'I.R.A.4')->getRowArray();
        $canView = isset($akses['a_view']) && trim((string) $akses['a_view']) === 't';

        if (!$canView) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Anda tidak memiliki akses melihat riwayat BOM.'
            ]);
        }

        if ($docno === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Nomor WO tidak boleh kosong.'
            ]);
        }

        if (!$this->prod_bom_log_ready()) {
            return $this->response->setJSON([
                'status'  => true,
                'docno'   => $docno,
                'items'   => [],
                'boms'    => [],
                'current' => [],
                'message' => 'Fitur riwayat BOM belum aktif (tabel log belum tersedia).'
            ]);
        }

        $items   = $this->m_production->q_wo_bom_history($docno)->getResultArray();
        $current = $this->m_production->q_wo_current_bom($docno)->getResultArray();

        $currentBoms = [];
        foreach ($current as $c) {
            $b = trim((string) ($c['bomno'] ?? ''));
            if ($b !== '') {
                $currentBoms[$b] = true;
            }
        }

        // BOM yang pernah dipakai = hanya log APPLIED + BOM aktif.
        $used = [];
        foreach (array_reverse($items) as $r) {
            if (strtoupper(trim((string) ($r['status'] ?? ''))) !== 'APPLIED') {
                continue;
            }

            foreach ([$r['bomno_referensi'] ?? '', $r['bomno_baru'] ?? ''] as $b) {
                $b = trim((string) $b);
                if ($b !== '') {
                    $used[$b] = true;
                }
            }
        }

        foreach (array_keys($currentBoms) as $b) {
            $used[$b] = true;
        }

        $boms = [];
        foreach (array_keys($used) as $b) {
            $master = $this->db->query("
                SELECT TRIM(bm.docno) AS bomno,
                       bm.idbarang_jadi,
                       COALESCE(NULLIF(TRIM(bm.nmbarang_jadi), ''), TRIM(mb.nmbarang)) AS nmbarang_jadi,
                       bm.keterangan AS desc_bom
                  FROM sc_trx.bom_mst bm
                  LEFT JOIN sc_mst.mbarang mb
                         ON TRIM(mb.idbarang) = TRIM(bm.idbarang_jadi)
                 WHERE TRIM(bm.docno) = TRIM(?)
                 LIMIT 1
            ", [$b])->getRowArray();

            $boms[] = [
                'bomno'         => $b,
                'idbarang_jadi' => $master['idbarang_jadi'] ?? null,
                'nmbarang_jadi' => $master['nmbarang_jadi'] ?? null,
                'desc_bom'      => $master['desc_bom'] ?? null,
                'aktif'         => isset($currentBoms[$b]),
            ];
        }

        return $this->response->setJSON([
            'status'  => true,
            'docno'   => $docno,
            'items'   => $items,
            'boms'    => $boms,
            'current' => $current,
        ]);
    }

    public function save_update_workingorder_bom()
    {
        $db = \Config\Database::connect();

        $nama = trim($this->session->get('nama'));

        $docno = trim($this->request->getPost('docno'));

        $docref = trim((string) $this->request->getPost('docref'));

        $buildforBaru = trim(str_replace(',', '', (string) $this->request->getPost('buildfor')));

        /* Build For (qty) baru wajib angka dan > 0 */
        if (!is_numeric($buildforBaru) || (float) $buildforBaru <= 0) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Build For (qty) baru tidak valid.'
            ]);
        }

        $db->transBegin();

        try{

            $sqlMst  = "SELECT *
                        FROM sc_tmp.workingorder_bom_mst
                        WHERE TRIM(docno)=?
                        AND TRIM(inputby)=?";
            $bindMst = [$docno, $nama];

            if ($docref !== '') {
                $sqlMst .= " AND TRIM(docref)=TRIM(?)";
                $bindMst[] = $docref;
            }

            $mst = $db->query($sqlMst . " LIMIT 1", $bindMst)->getRow();

            if(!$mst){
                throw new \Exception('Data BOM tidak ditemukan');
            }

            $buildforLama = (float)$mst->buildfor;

            if($buildforLama <= 0){
                throw new \Exception('Build For lama tidak valid');
            }

            $wono     = trim((string) ($mst->docref ?? ''));
            $docnotmp = trim((string) ($mst->docnotmp ?? ''));

            // BOM yang baru ditarik saat edit belum tentu punya docnotmp.
            // Ambil WO dari log PENDING (jika ada) agar buildfor tetap tercatat.
            if ($docnotmp === '' && $wono !== '' && $this->prod_bom_log_ready()) {
                $pendingWo = $this->prod_wo_bom_log_pending($wono, $nama);
                if ($pendingWo && trim((string) ($pendingWo['jenis'] ?? '')) === 'GANTI_BOM') {
                    $docnotmp = $wono;
                }
            }

            $ket      = strtoupper(trim((string) $this->request->getPost('keterangan')));

            if ($ket === '') {
                $ket = 'UBAH BUILD FOR';
            }

            /*
            |------------------------------------------------------------------
            | SCOPE DOKUMEN
            | PK workingorder_bom_* = (docno, docref). docref = nomor WO, jadi
            | wajib ikut agar BOM milik WO lain tidak ikut tersentuh.
            |------------------------------------------------------------------
            */
            $wonoScope       = trim((string) ($wono !== '' ? $wono : $docref));
            $buildforLamaStr = trim((string) $mst->buildfor);

            $scopeCols = ['docno', 'inputby'];

            if ($wonoScope !== '') {
                $scopeCols[] = 'docref';
            }

            $whereDtl = [];
            $whereMst = [];

            foreach ($scopeCols as $col) {
                $whereDtl[] = "BTRIM({$col}) = BTRIM(?)";
                $whereMst[] = "BTRIM(m.{$col}) = BTRIM(?)";
            }

            $whereDtl = implode(' AND ', $whereDtl);
            $whereMst = implode(' AND ', $whereMst);

            $bindScope = [$docno, $nama];

            if ($wonoScope !== '') {
                $bindScope[] = $wonoScope;
            }

            /*
            |------------------------------------------------------------------
            | 1) RECALC DETAIL (MATERIAL / COST / WIP)
            |    qty baru       = qty lama x (buildfor baru / buildfor lama)
            |    totalcost baru = qty baru x standartcost
            |    Dihitung numeric (bukan float PHP) TANPA pembulatan; pembulatan
            |    hanya untuk tampilan. Semua ekspresi SET memakai nilai qty LAMA.
            |------------------------------------------------------------------
            */
            /* 1a) qty baru — kolom numeric(18,4) yang menyimpan 4 desimal */
            $db->query("
                UPDATE sc_tmp.workingorder_bom_dtl
                   SET qty        = COALESCE(qty, 0) * ?::numeric(18,4) / ?::numeric(18,4),
                       updateby   = ?,
                       updatedate = CURRENT_TIMESTAMP
                 WHERE {$whereDtl}
            ", array_merge(
                [$buildforBaru, $buildforLamaStr, $nama],
                $bindScope
            ));

            /* 1b) totalcost dihitung dari qty yang SUDAH tersimpan,
                   agar totalcost = qty x standartcost konsisten (tanpa ROUND) */
            $db->query("
                UPDATE sc_tmp.workingorder_bom_dtl
                   SET totalcost  = COALESCE(qty, 0) * COALESCE(standartcost, 0)
                 WHERE {$whereDtl}
            ", $bindScope);

            /*
            |------------------------------------------------------------------
            | 2) RECALC HEADER (kaidah BOM/WO — sama dengan modul BOM)
            |      ttlmaterial = SUM(totalcost) doctype_detail MATERIAL
            |      ttlcost     = SUM(totalcost) doctype_detail COST
            |      ttlwip      = SUM(totalcost) doctype_detail WIP
            |      ttlprice    = ttlmaterial + ttlcost + ttlwip
            |------------------------------------------------------------------
            */
            $db->query("
                UPDATE sc_tmp.workingorder_bom_mst m
                   SET buildfor    = ?::numeric(18,4),
                       ttlmaterial = t.ttlmaterial,
                       ttlcost     = t.ttlcost,
                       ttlwip      = t.ttlwip,
                       ttlprice    = t.ttlmaterial + t.ttlcost + t.ttlwip,
                       updateby    = ?,
                       updatedate  = CURRENT_TIMESTAMP
                  FROM (
                        SELECT COALESCE(SUM(CASE WHEN BTRIM(doctype_detail) = 'MATERIAL' THEN COALESCE(totalcost, 0) ELSE 0 END), 0) AS ttlmaterial,
                               COALESCE(SUM(CASE WHEN BTRIM(doctype_detail) = 'COST'     THEN COALESCE(totalcost, 0) ELSE 0 END), 0) AS ttlcost,
                               COALESCE(SUM(CASE WHEN BTRIM(doctype_detail) = 'WIP'      THEN COALESCE(totalcost, 0) ELSE 0 END), 0) AS ttlwip
                          FROM sc_tmp.workingorder_bom_dtl
                         WHERE {$whereDtl}
                  ) t
                 WHERE {$whereMst}
            ", array_merge(
                [$buildforBaru, $nama],
                $bindScope,
                $bindScope
            ));

            /*
            |------------------------------------------------------------------
            | 3) PASTIKAN HEADER SUDAH TERUPDATE
            |------------------------------------------------------------------
            */
            $cekHeader = $db->query("
                SELECT 1 AS ok
                  FROM sc_tmp.workingorder_bom_mst m
                 WHERE {$whereMst}
                 LIMIT 1
            ", $bindScope)->getRow();

            if (!$cekHeader) {
                throw new \Exception('Gagal memperbarui header BOM (buildfor/total).');
            }

            if ($docnotmp !== ''
                && abs($buildforLama - (float) $buildforBaru) > 0.0001
                && $this->prod_bom_log_ready()
                && $this->prod_wo_has_downstream($wono) > 0) {
                $pending = $this->prod_wo_bom_log_pending($docnotmp, $nama);

                if ($pending) {
                    $pendingNew = trim((string) ($pending['bomno_baru'] ?? ''));

                    if ($pendingNew === '' || $pendingNew === $docno) {
                        $db->table('sc_log.workingorder_bom_change')
                            ->where('id', $pending['id'])
                            ->update([
                                'bomno_baru'     => $docno,
                                'buildfor_baru'  => $buildforBaru,
                                'buildunit_baru' => $mst->buildunit ?? null,
                            ]);
                    }
                } else {
                    // Referensi = BOM yang masih direferensikan dokumen turunan
                    // (BOM final di trx). Jika hanya satu, pakai itu.
                    $referensi = $docno;
                    $trxBoms = $this->db->query("
                        SELECT TRIM(docno) AS docno
                          FROM sc_trx.workingorder_bom_mst
                         WHERE TRIM(docref) = TRIM(?)
                         ORDER BY docno
                    ", [$wono])->getResultArray();

                    if (count($trxBoms) === 1) {
                        $referensi = trim((string) ($trxBoms[0]['docno'] ?? ''));
                    }

                    $db->table('sc_log.workingorder_bom_change')->insert([
                        'docno'           => $docnotmp,
                        'jenis'           => 'UBAH_BUILDFOR',
                        'bomno_lama'      => $docno,
                        'bomno_baru'      => $docno,
                        'bomno_referensi' => $referensi,
                        'idbarang_lama'   => $mst->idbarang_jadi ?? null,
                        'idbarang_baru'   => $mst->idbarang_jadi ?? null,
                        'nmbarang_baru'   => $mst->nmbarang_jadi ?? null,
                        'buildfor_lama'   => $buildforLama,
                        'buildfor_baru'   => $buildforBaru,
                        'buildunit_baru'  => $mst->buildunit ?? null,
                        'desc_bom_baru'   => $mst->desc_bom ?? null,
                        'keterangan'      => $ket,
                        'status'          => 'PENDING',
                        'inputby'         => $nama,
                        'inputdate'       => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            if($db->transStatus() === FALSE){
                throw new \Exception('Gagal update');
            }

            $db->transCommit();

            $logWo = $wono !== '' ? $wono : $docref;

            $this->productionLogWrite($logWo, 'U', 'I.R.A.4', array_merge(
                $this->productionLogSnapshot('I.R.A.4', $logWo, array(
                    'event'         => 'CHANGE_BOM_BUILDFOR',
                    'bomno'         => $docno,
                    'buildfor_lama' => $buildforLama,
                    'buildfor_baru' => $buildforBaru,
                    'keterangan'    => $ket,
                )),
                array('event' => 'CHANGE_BOM_BUILDFOR')
            ));

            return $this->response->setJSON([
                'status'=>true
            ]);

        }catch(\Throwable $e){

            $db->transRollback();

            return $this->response->setJSON([
                'status'=>false,
                'message'=>$e->getMessage()
            ]);

        }
    }


    public function delete_workingorder_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.workingorder_bom_mst');
        $nama = trim(session()->get('nama'));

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

        $keterangan = strtoupper(trim((string) $request->getPost('keterangan')));
        if ($keterangan === '') {
            $keterangan = 'GANTI BOM';
        }

        $db->transBegin();

        try {

            // Ambil BOM yang akan dihapus (sekaligus validasi kepemilikan)
            $docref = trim((string) $request->getPost('docref'));
            $ph   = implode(',', array_fill(0, count($ids), '?'));
            $bind = array_merge(
                [$nama],
                array_map(function ($v) {
                    return trim((string) $v);
                }, $ids)
            );

            $sqlRows = "
                SELECT TRIM(docno) AS docno, TRIM(docref) AS docref,
                       idbarang_jadi, nmbarang_jadi, buildfor, buildunit, desc_bom
                  FROM sc_tmp.workingorder_bom_mst
                 WHERE TRIM(inputby) = TRIM(?)
                   AND TRIM(docno) IN ({$ph})";

            if ($docref !== '') {
                $sqlRows .= " AND TRIM(docref) = TRIM(?)";
                $bind[] = $docref;
            }

            $rows = $db->query($sqlRows, $bind)->getResultArray();

            if (empty($rows)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            $wono   = trim((string) $rows[0]['docref']);
            $bomIds = array_map(function ($r) {
                return trim((string) $r['docno']);
            }, $rows);

            $logSnapshot = $this->productionLogSnapshot('I.R.A.4', $wono, array(
                'event'        => 'DELETE_DETAIL',
                'bom_ids'      => $bomIds,
                'keterangan'   => $keterangan,
                'deleted_data' => $rows,
            ));

            // Status WO draft (mode edit bila docnotmp terisi)
            $wo = $db->query("
                SELECT TRIM(docno) AS docno,
                       TRIM(COALESCE(docnotmp, '')) AS docnotmp,
                       TRIM(status) AS status
                  FROM sc_tmp.workingorder_mst
                 WHERE TRIM(docno) = TRIM(?)
                   AND TRIM(inputby) = TRIM(?)
                 LIMIT 1
            ", [$wono, $nama])->getRowArray();

            $isEdit = $wo
                && trim((string) ($wo['docnotmp'] ?? '')) !== ''
                && strtoupper(trim((string) ($wo['status'] ?? ''))) === 'E';

            if ($isEdit && $this->prod_bom_log_ready()) {

                // Blokir jika masih ada draft transaksi turunan
                $drafts = $this->prod_wo_bom_active_draft_rows($wono);
                if (!empty($drafts)) {
                    $pesan = [];
                    foreach ($drafts as $d) {
                        $pesan[] = trim((string) $d['modul']) . ' ' . trim((string) $d['docno']) .
                            ' (' . trim((string) $d['inputby']) . ')';
                    }

                    $db->transRollback();
                    return $this->response->setJSON([
                        'status'  => false,
                        'message' => 'Tidak dapat mengganti BOM. Masih ada draft transaksi turunan yang belum final: ' .
                            implode(', ', $pesan) .
                            '. Batalkan atau final-kan draft tersebut terlebih dahulu.'
                    ]);
                }

                // Rantai log: pending sebelumnya menjadi SUPERSEDED
                $pending      = $this->prod_wo_bom_log_pending($wono, $nama);
                $rootBom      = '';
                $rootIdBarang = null;
                $rootBuildfor = null;

                if ($pending) {
                    $rootBom = trim((string) ($pending['bomno_referensi'] ?? ''));
                    if ($rootBom === '') {
                        $rootBom = trim((string) ($pending['bomno_lama'] ?? ''));
                    }
                    $rootIdBarang = $pending['idbarang_lama'] ?? null;
                    $rootBuildfor = $pending['buildfor_lama'] ?? null;

                    $db->table('sc_log.workingorder_bom_change')
                        ->where('id', $pending['id'])
                        ->update(['status' => 'SUPERSEDED']);
                }

                foreach ($rows as $r) {
                    $bom = trim((string) $r['docno']);

                    if ($rootBom === '') {
                        $rootBom      = $bom;
                        $rootIdBarang = $r['idbarang_jadi'] ?? null;
                        $rootBuildfor = $r['buildfor'] ?? null;
                    }

                    $db->table('sc_log.workingorder_bom_change')->insert([
                        'docno'           => $wono,
                        'jenis'           => 'GANTI_BOM',
                        'bomno_lama'      => $bom,
                        'bomno_baru'      => null,
                        'bomno_referensi' => $rootBom,
                        'idbarang_lama'   => $rootIdBarang,
                        'buildfor_lama'   => $rootBuildfor,
                        'keterangan'      => $keterangan,
                        'status'          => 'PENDING',
                        'inputby'         => $nama,
                        'inputdate'       => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            // Hapus header BOM
            $builder->whereIn('docno', $bomIds)
                ->where('inputby', $nama)
                ->delete();

            // Hapus detail BOM per BOM (bukan hanya ids[0])
            foreach ($bomIds as $bom) {
                $db->table('sc_tmp.workingorder_bom_dtl')
                    ->where('docno', $bom)
                    ->where('inputby', $nama)
                    ->delete();
            }




            $db->transCommit();

            $this->productionLogWrite($wono, 'D', 'I.R.A.4', array_merge($logSnapshot, array(
                'status' => 'DELETED_DETAIL',
                'event'  => 'DELETE_DETAIL',
            )));

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data WO Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function update_workingorder_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/workingorder'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/workingorder')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.workingorder_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {
            return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('error', 'Document tidak ditemukan.'));
        }

        // VALIDASI PEMILIK DOKUMEN
        if (trim($dtl['inputby']) !== $nama) {
            return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat diubah.'));
        }

        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.4', trim($docno), array('event' => 'OPEN_EDIT'));

        if ($status === 'F' || $status === 'P') {

            $info = ['status' => 'E', 'updatedate' => date('Y-m-d H:i:s'), 'updateby' => $nama];

            // UPDATE (pengaman status : hanya F/P yang boleh dibuka edit)
            $this->db
                ->table('sc_trx.workingorder_mst')
                ->where('docno', trim($docno))
                ->whereIn('status', ['F', 'P'])
                ->update($info);

            $errDb = $this->prod_errorDb();

            if ($errDb !== '') {
                return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('error', 'Proses gagal : ' . $errDb));
            }

            if ($this->prod_hitungStatus('sc_trx.workingorder_mst', $docno, null, 'E') > 0) {
                $this->productionLogWrite(trim($docno), 'E', 'I.R.A.4', array_merge($logSnapshot, array(
                    'status' => 'E',
                    'event'  => 'OPEN_EDIT',
                )));

                return redirect()->to(base_url('production/trans/add_workingorder'))->with('prod_msg', $this->prod_msg('success', 'Working Order ' . trim($docno) . ' berhasil dibuka untuk edit.'));
            }

            return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('warning', 'Dokumen berubah oleh proses lain. Silakan muat ulang.'));
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/workingorder')
        )->with(
            'warning',
            'Document sedang diproses user lain'
        );
    }

    function detail_workingorder_()
    {
        /* Penambahan Squence */
        $data['title']="Detail Bill Of Material";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('production/trans/workingorder'));
        }
        $kodemenu='I.R.A.4'; $versirelease='I.R.A.4/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.4'";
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
        $param = " and coalesce(docno,'') = " . $this->db->escape($decoded_docno);
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_production->q_trx_workingorder_mst($param)->getRowArray();
        $data['has_bom_history'] = $this->prod_wo_bom_history_exists(trim((string) $decoded_docno));

        /* ===== AKSES HAPUS: a_delete + status F/C + inputby = login ===== */
        $aksesHapus = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), $kodemenu)->getRowArray();
        $data['canDelete'] = !empty($aksesHapus)
            && trim((string) ($aksesHapus['a_delete'] ?? '')) === 't'
            && in_array(strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))), ['F', 'C'], true)
            && trim((string) ($data['dtldata']['inputby'] ?? '')) === $nama;

        return $this->template->render('production/workingorder/v_detail_workingorder',$data);
    }

    public function cancel_workingorder_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/workingorder'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/workingorder')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.workingorder_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {
            return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('error', 'Document tidak ditemukan.'));
        }

        // VALIDASI PEMILIK DOKUMEN
        if (trim($dtl['inputby']) !== $nama) {
            return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat dicancel.'));
        }

        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.4', trim($docno), array('event' => 'CANCEL'));

        if ($status === 'F' || $status === 'P') {
            $info = ['status' => 'C', 'updatedate' => date('Y-m-d H:i:s'), 'updateby' => $nama];

            $this->db->transStart();

            try {
                $this->db
                    ->table('sc_trx.workingorder_mst')
                    ->where('docno', trim($docno))
                    ->whereIn('status', ['F', 'P'])
                    ->update($info);

                $errDb = $this->prod_errorDb();

                if ($errDb !== '') {
                    $this->db->transRollback();
                    return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('error', 'Proses gagal : ' . $errDb));
                }
                if ($this->prod_hitungStatus('sc_trx.workingorder_mst', $docno, null, 'C') <= 0) {
                    $this->db->transRollback();
                    return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('warning', 'Dokumen sudah dicancel / berubah oleh proses lain.'));
                }

                $this->db
                    ->table('sc_trx.workingorder_bom_dtl')
                    ->where('docno', trim($docno))
                    ->update($info);

                $this->db->transComplete();
            } catch (\Throwable $e) {
                $this->db->transRollback();
                return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('error', $this->prod_pesan_db($e)));
            }

            if ($this->db->transStatus() === false) {
                return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('error', 'Gagal cancel document.'));
            }

            $this->productionLogWrite(trim($docno), 'C', 'I.R.A.4', array_merge($logSnapshot, array(
                'status' => 'C',
                'event'  => 'CANCEL',
            )));

            return redirect()->to(base_url('production/trans/workingorder'))->with('prod_msg', $this->prod_msg('success', 'Working Order ' . trim($docno) . ' berhasil dicancel.'));
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/workingorder')
        )->with(
            'warning',
            'Document tidak bisa dicancel'
        );
    }



    // ======================= WORK ORDER EXECUTION



    public function woe()
    {
        $data['title']="Work Order Execution";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.5'; $versirelease='I.R.A.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.5'";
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
        $dtl = $this->m_production->q_woe_master_temp($param);
        $logindate = trim($this->session->get('logindate'));
        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('production/trans/clearEntryWOE');
            $urlnext = base_url('production/trans/addWOE');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.R.A.5';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('production/woe/v_list_woe',$data);
    }

    function detailWOE()
    {
        /* Penambahan Squence */
        $data['title']="Detail Work Order Execution";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('production/trans/woe'));
        }
        $kodemenu='I.R.A.5'; $versirelease='I.R.A.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.5'";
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

        /* flash message (mis. guard input Material Release dari WOE) */
        $data['message'] = $this->prod_msg_html(session()->getFlashdata('prod_msg')) . $data['message'];

        $decoded_docno = hex2bin($docno); // Decode docno yang dikirim dalam bentuk hex
        $param = " and coalesce(docno,'') = " . $this->db->escape($decoded_docno);
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'DETAIL';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_production->q_woe_master($param)->getRowArray();

        /* ===== AKSES INPUT MATERIAL RELEASE (bypass dari WOE, sama seperti tombol Input MR) ===== */
        $aksesMR = $this->m_role
            ->detail_user_akses(trim((string) $this->session->get('roleid')), 'I.R.A.8')
            ->getRowArray();
        $wonoWoe = trim((string) ($data['dtldata']['wono'] ?? ''));

        $data['canInputMR'] = !empty($aksesMR)
            && trim((string) ($aksesMR['a_input'] ?? '')) === 't'
            && strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))) === 'F'
            && $wonoWoe !== ''
            && $this->prod_cek_wo($wonoWoe) === '';
        $data['mrWoeHex'] = bin2hex($decoded_docno);

        /* ===== AKSES HAPUS: a_delete + status F/C + inputby = login ===== */
        $aksesHapus = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), $kodemenu)->getRowArray();
        $data['canDelete'] = !empty($aksesHapus)
            && trim((string) ($aksesHapus['a_delete'] ?? '')) === 't'
            && in_array(strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))), ['F', 'C'], true)
            && trim((string) ($data['dtldata']['inputby'] ?? '')) === $nama;

        return $this->template->render('production/woe/v_detail_woe',$data);
    }

    function list_woe(){
        $list = $this->m_production->get_t_front_woe_view();
        $data = array();
        $no = $_POST['start'];


        $kmenu = 'I.R.A.5';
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
                    href="' . base_url('production/trans/updateWOE') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Update This Work Order Execution : ' . $docno . '\')">
                    <i class="fa fa-edit"></i> Update Work Order Execution 
                </a>';
            }

            if($canView){
                $detailBtn =
                    '<a class="dropdown-item" 
                    style="background-color:#3badf6;" 
                    href="' . base_url('production/trans/detailWOE') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">
                    <i class="fa fa-eye"></i> Detail Work Order Execution 
                </a>';
            }

            if($canPrint){
                $printBtn = '
                <a class="dropdown-item" 
                    style="background-color:#00ff8e;" 
                    href="' . base_url('production/trans/show_po') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '" 
                    onclick="return guardPeriodeTutup(event) && confirm(\'Print Work Order Execution : ' . $docno . '\')">
                    <i class="fa fa-print"></i> Print Work Order Execution 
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

                // selain status tersebut â†’ tampilkan sesuai hak akses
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


            $row[] = $lm->bagian;
            $row[] = $lm->idbarang_jadi;
            $row[] = $lm->batchno;
            // $row[] = $lm->buildfor;
            $row[] = '<div class="ratakanan">'. number_format($lm->buildfor, 4, '.', ',') . '</div>';
            $row[] = $lm->keterangan;

            $row[] = $lm->inputby;
            $row[] = $this->prod_fmt_inputdate($lm->inputdate);
            $row[] = $this->prod_fmt_inputdate($lm->updatedate);

            $row[] = '<div class="text-center"><span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">' . htmlspecialchars($status) . '</span></div>';


            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->t_front_woe_view_count_all(),
            "recordsFiltered" => $this->m_production->t_front_woe_view_count_filtered(),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


    function clearEntryWOE()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_woe_master_temp($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('production/trans/woe'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('production/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logRow = $dtl->getRowArray();
        $logDocno = trim((string) ($logRow['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.5', $logDocno, array('event' => 'CLEAR'));
        $builder = $this->db->table('sc_tmp.woe');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();
            // $builderDtl= $this->db->table('sc_tmp.pp');
            // $builderDtl->where('inputby',$nama);
            // $builderDtl->delete();
            $this->productionLogWrite($logDocno, 'D', 'I.R.A.5', array_merge($logSnapshot, array(
                'status' => 'DELETED',
                'event'  => 'CLEAR_DRAFT',
            )));

            return redirect()->to(base_url('production/trans/woe'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {
                $this->productionLogWrite($logDocno, 'C', 'I.R.A.5', array_merge($logSnapshot, array(
                    'status' => 'C',
                    'event'  => 'CLEAR_EDIT',
                )));

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('production/trans/woe'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('production/trans/woe'));
        }

    }

    function addWOE()
    {
        /* Penambahan Squence */
        $data['title']="Input Work Order Execution";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.5'; $versirelease='I.R.A.5/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.R.A.5'";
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
        $data['mst'] = $this->m_production->q_woe_master_temp($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/woe'));
        }
        // =================================s

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_production->q_woe_master_temp($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('production/woe/v_add_woe',$data);
    }


    public function getBranchInfoWOE()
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

        // mapping nmbranch â†’ kode suffix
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
        $prefix = trim($konfigurasiUmum[0]['workorderexecution']) ?? '';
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

    public function getNextSuffixWOE()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.woe')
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

    public function initWOEHeader()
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

        $builder = $this->db->table('sc_tmp.woe');
        $exists = $builder->where('docno', $docno)->countAllResults();

        // HEADER SUDAH ADA → pastikan cabang tidak tertinggal kosong.
        if ($exists > 0) {
            $builder->where('docno', $docno)
                ->where('inputby', $nama)
                ->update([
                    'cabang'     => $cabang,
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s'),
                ]);

            return $this->response->setJSON([
                'success' => true,
                'reload'  => false
            ]);
        }

        // HEADER BARU â†’ INSERT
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
            'reload'  => true   // â¬… PENTING
        ]);
    }



    public function saveWOEDetail()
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
        $builderHeader = $db->table('sc_tmp.woe');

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

            /*
             * sc_tmp.woe hanya memiliki kolom header WOE.
             * Jangan memasukkan kolom LPB (jthtempo, supplier, tax, kurs, dll)
             * yang tidak ada di tabel ini.
             */
            $cabangInsert = trim((string) $this->request->getPost('cabang'));
            if ($cabangInsert === '') {
                $suffix = strtoupper(substr((string) strrchr(trim($docno), '/'), 1));
                if (strpos($suffix, 'PA') === 0) {
                    $cabangInsert = '01.01';
                } elseif (strpos($suffix, 'PB') === 0) {
                    $cabangInsert = '01.02';
                }
            }

            $builderHeader->insert([
                'docno'      => $docno,
                'cabang'     => $cabangInsert,
                'docdate'    => date('Y-m-d', strtotime(trim($this->request->getPost('docdate')))),
                'pemohon'    => strtoupper(trim((string) $this->request->getPost('pemohon'))),
                'keterangan' => strtoupper((string) $this->request->getPost('keterangan')),
                'status'     => 'E',
                'inputby'    => $nama,
                'inputdate'  => date('Y-m-d H:i:s')
            ]);

            $reload = true;
        } else {
            /*
             * Header sudah ada: jangan biarkan cabang kosong/tertinggal
             * saat user memilih/mengubah cabang setelah draft dibuat.
             */
            $cabangPost = trim((string) $this->request->getPost('cabang'));

            if ($cabangPost === '') {
                $suffix = strtoupper(substr((string) strrchr(trim($docno), '/'), 1));
                if (strpos($suffix, 'PA') === 0) {
                    $cabangPost = '01.01';
                } elseif (strpos($suffix, 'PB') === 0) {
                    $cabangPost = '01.02';
                }
            }

            if ($cabangPost !== '') {
                $builderHeader
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update([
                        'cabang'     => $cabangPost,
                        'updateby'   => $nama,
                        'updatedate' => date('Y-m-d H:i:s'),
                    ]);
            }
        }

        $builderDetail = $db->table('sc_tmp.woe_dtl');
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

            $builderDetail
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('uniqueid', $uniqueid)
                ->update([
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
                    ->where('inputby', $nama)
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

        $woeHeader = $builderHeader->select('idtax')
            ->where('inputby', $nama)
            ->where('docno', $docno)->get()->getRowArray();
        $idtax = $woeHeader['idtax'] ?? '';

        // Hitung total DPP (sum nilai dari po_dtl)
        $builderTotalDpp = $db->table('sc_tmp.woe_dtl');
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

        // Update header WOE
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


    public function updateStatusWOE()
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
        $logSnapshot = $this->productionLogSnapshot('I.R.A.5', $docno, array(
            'event'         => 'UPDATE_STATUS',
            'target_status' => $status,
        ));
        $logAction = 'U';

        if ($status === 'A') {
            $logAction = 'A';
        } elseif ($status === 'R' || $status === 'F') {
            $logAction = 'R';
        } elseif ($status === 'C') {
            $logAction = 'C';
        } elseif ($status === 'P') {
            $logAction = 'P';
        }

        $builder = $db->table('sc_trx.woe');
        $builder->where('docno', $docno);
        /*tambahan sultan*/
        $info = array('status' => $status);
        $update = $builder->update($info);

        if ($update) {
            $this->productionLogWrite($docno, $logAction, 'I.R.A.5', array_merge($logSnapshot, array(
                'status' => $status,
                'event'  => 'UPDATE_STATUS',
            )));

            return $this->response->setJSON(['success' => true]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update status']);
        }
    }



    function updateWOE()
    {
        $nama = trim($this->session->get('nama'));
        $docno = hex2bin($this->request->getGet('id'));
        $param = " and coalesce(docno,'')='$docno'";
        $dtl = $this->m_production->q_woe_master($param)->getRowArray();
        $status = trim($dtl['status']);
        $logSnapshot = $this->productionLogSnapshot('I.R.A.5', $docno, array('event' => 'OPEN_EDIT'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/woe'));
        }

        if ($status === 'F' || $status === 'P') {
            // Update hanya status di tabel sc_trx.standart_usage_mst
            $info = array(
                'status' => 'E',
            );
            $builder = $this->db->table('sc_trx.woe');
            $builder->where('trim(docno)', $docno);
            $builder->update($info);

            $this->productionLogWrite($docno, 'E', 'I.R.A.5', array_merge($logSnapshot, array(
                'status' => 'E',
                'event'  => 'OPEN_EDIT',
            )));

            // Redirect ke halaman addStdUsage
            return redirect()->to(base_url('production/trans/addWOE'));
        } else {
            // Jika status bukan 'F', redirect ke halaman mrpgroup
            return redirect()->to(base_url('production/trans/woe'));
        }
    }

    function showing_woetrx(){
        $nama=trim($this->session->get('nama'));
        $docno = trim($this->request->getGet('docno')); // Ambil parameter docno dari Ajax

        $param = " and docno=" . $this->db->escape($docno);
        $data = $this->m_production->q_woe_master($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_woetemp(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno) . " and inputby='$nama'";
        $data = $this->m_production->q_woe_master_temp($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_woe_dtl($id){
        $nama = trim($this->session->get('nama'));
        $data = $this->m_production->q_woe_dtl_temp(" and docno='$nama' and idurut='$id'")->getRow();
        echo json_encode($data);
    }


    function finalEntryWOE() {
        $nama = trim($this->session->get('nama'));

        /* Nomor dari hidden #docno. Bila kosong, bangun dari prefix/infix/suffix
           agar nomor yang terlihat user tidak hilang. */
        $docno = strtoupper(trim((string) $this->request->getPost('docno')));

        if ($docno === '') {
            $postPrefix = strtoupper(trim((string) $this->request->getPost('prefix')));
            $postInfix  = trim((string) $this->request->getPost('infix'));
            $postSuffix = strtoupper(trim((string) $this->request->getPost('suffix')));

            if ($postPrefix !== '' && $postInfix !== '' && $postSuffix !== '') {
                $docno = $postPrefix . '/' . $postInfix . '/' . $postSuffix;
            }
        }

        $logSnapshot = $this->productionLogSnapshot('I.R.A.5', $docno, array('event' => 'FINALIZE'));
        $logAction   = $this->productionLogExists('sc_trx.woe', $docno) ? 'U' : 'I';

        // Hapus data error sebelumnya
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.R.A.5');
        $builder_trxerror->delete();

        if ($docno === '') {
            // Insert error jika docno kosong
            $infotrxerror = [
                'userid' => $nama,
                'errorcode' => 3,
                'modul' => 'I.R.A.5',
            ];
            $builder_trxerror->insert($infotrxerror);
            return redirect()->to(base_url('/production/trans/addWOE'));
        }

        /* Format wajib PREFIX/YYMM/SUFFIX (contoh WE3/2612/PB0077).
           Nomor yang diketik user dipakai apa adanya; nomor yang sudah
           terpakai ditangani trigger sc_trx.tr_woe_finalize. */
        if (!preg_match('/^[A-Z0-9]{1,3}\/[0-9]{4}\/[A-Z0-9]{0,2}[0-9]{4}$/', $docno)) {
            $builder_trxerror->insert([
                'userid' => $nama,
                'errorcode' => 3,
                'modul' => 'I.R.A.5',
            ]);

            session()->setFlashdata(
                'woe_error',
                'Nomor dokumen ' . $docno . ' tidak valid. Gunakan format PREFIX/YYMM/SUFFIX, contoh WE3/2612/PB0077.'
            );

            return redirect()->to(base_url('/production/trans/addWOE'));
        }

        // Ambil semua data dari POST
        $cabang = trim($this->request->getPost('cabang'));

        $docdateRaw = trim((string) $this->request->getPost('docdate'));
        $docdate = $docdateRaw !== ''
            ? date('Y-m-d', strtotime($docdateRaw))
            : '';

        $pemohon = trim($this->request->getPost('pemohon'));
        $bagian = strtoupper($this->request->getPost('bagian'));
        $wono = strtoupper($this->request->getPost('wono'));
        $bomno = strtoupper($this->request->getPost('bomno'));
        $idbarang_jadi = strtoupper($this->request->getPost('idbarang_jadi'));
        $nmbarang_jadi = strtoupper($this->request->getPost('nmbarang_jadi'));
        $desc_bom = strtoupper($this->request->getPost('desc_bom'));
        $batchno = strtoupper($this->request->getPost('batchno'));
        $keterangan = strtoupper($this->request->getPost('keterangan'));

        // Bersihkan format angka
        $buildfor_clean = $this->cleanNumber($this->request->getPost('buildfor'));
        // $dpp_clean = $this->cleanNumber($this->request->getPost('dpp'));
        // $jumlahpajak_clean = $this->cleanNumber($this->request->getPost('jumlahpajak'));
        // $total_clean = $this->cleanNumber($this->request->getPost('total'));

        // Convert date
        $docdateph = !empty($docdate) ? date('Y-m-d', strtotime(str_replace('-', '/', $docdate))) : null;

        // **CEK APAKAH DATA SUDAH ADA**
        $existingData = $this->db->table('sc_tmp.woe')
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->get()
            ->getRowArray();

        /*
         * Fallback update: jangan menimpa nilai lama dengan kosong/0
         * jika field tidak ikut terkirim dari form.
         */
        if (trim((string) $this->request->getPost('buildfor')) === '') {
            $buildfor_clean = $existingData['buildfor'] ?? $buildfor_clean;
        }

        if ($cabang === '') {
            $cabang = trim((string) ($existingData['cabang'] ?? ''));
        }

        if ($cabang === '') {
            $suffix = strtoupper(substr((string) strrchr(trim($docno), '/'), 1));
            if (strpos($suffix, 'PA') === 0) {
                $cabang = '01.01';
            } elseif (strpos($suffix, 'PB') === 0) {
                $cabang = '01.02';
            }
        }

        if ($docdateph === null && !empty($existingData['docdate'])) {
            $docdateph = $existingData['docdate'];
        }

        $builder = $this->db->table('sc_tmp.woe');

        if ($existingData) {
            // **UPDATE DATA YANG SUDAH ADA**
            $updateHeader = [
                'cabang' => $cabang,
                'docdate' => $docdateph,
                'pemohon' => $pemohon,
                'bagian' => $bagian,
                'wono' => $wono,
                'bomno' => $bomno,
                'desc_bom' => strtoupper($desc_bom),
                'idbarang_jadi' => strtoupper($idbarang_jadi),
                'nmbarang_jadi' => strtoupper($nmbarang_jadi),
                'batchno' => $batchno,
                'buildfor' => $buildfor_clean,
                'keterangan' => strtoupper($keterangan), // Hanya 1 kali
                'updateby' => $nama,
                'updatedate' => date('Y-m-d H:i:s'),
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
                'pemohon' => $pemohon,
                'bagian' => $bagian,
                'wono' => $wono,
                'bomno' => $bomno,
                'desc_bom' => strtoupper($desc_bom),
                'idbarang_jadi' => strtoupper($idbarang_jadi),
                'nmbarang_jadi' => strtoupper($nmbarang_jadi),
                'batchno' => $batchno,
                'buildfor' => $buildfor_clean,
                'keterangan' => strtoupper($keterangan),
                'inputby' => $nama,
                'inputdate' => date('Y-m-d H:i:s'),
                'status' => 'E' // Status awal E
            ];

            $builder->insert($insertHeader);
        }

        // **UPDATE STATUS MENJADI F** (untuk trigger)
        $updateStatus = $builder
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->update(['status' => 'F']);

        if ($updateStatus) {
            // Berhasil update status
            $paramerror=" and userid='$nama' and modul='I.R.A.5'";
            $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
            $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

            // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));
            $this->productionLogWrite($docno, $logAction, 'I.R.A.5', array_merge($logSnapshot, array(
                'status' => 'F',
                'event'  => 'FINALIZE',
            )));

            return redirect()->to(base_url('/production/trans/woe'));
        } else {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                // 'nomorakhir1' => $cek->getNumRows(),
                // 'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.R.A.5',
            );
            $builder_trxerror->insert($infotrxerror);
            return redirect()->to(base_url('/production/trans/addWOE'));
        }
    }


    private function cleanNumber($value) {
        if (empty($value)) return 0;
        return str_replace(',', '', $value);
    }

    function show_woe(){
        $nama = trim($this->session->get('nama'));
        $docno = $this->request->getGet('docno');  // Mengambil 'docno' dari URL
        //$docdate = $this->request->getPost('docdate');
        // $idlocation = $this->request->getPost('idlocation');
        // $idgroup = $this->request->getPost('idgroup');
        // $formheader = $this->request->getPost('formheader');
        $nama = trim($this->session->get('nama'));
        // $docno = hex2bin($this->request->getGet('docno'));
        $docno = hex2bin($docno);
        $logSnapshot = $this->productionLogSnapshot('I.R.A.5', $docno, array('event' => 'PRINT'));
        $builder = $this->db->table('sc_trx.woe');

        $builder = $builder
            ->where('docno', $docno)
            ->update([
                'status'=> 'P',
                'printby' => $nama,
                'printdate' => date('Y-m-d H:i:s')
            ]);

        $this->productionLogWrite($docno, 'P', 'I.R.A.5', array_merge($logSnapshot, array(
            'status' => 'P',
            'event'  => 'PRINT',
        )));


        $enc_docno = $this->fiky_encryption->sealed($docno);

        //$enc_docdate= $this->fiky_encryption->sealed($docdate);
        // $enc_idlocation = $this->fiky_encryption->sealed($idlocation);
        // $enc_idgroup = $this->fiky_encryption->sealed($idgroup);
        // $enc_formheader = $this->fiky_encryption->sealed($formheader);

        $title = " Report Void Permintaan Pembelian";

        //$datajson =  base_url("manufactur/production/api_pp/?enc_idbarang=$enc_idbarang&enc_docdate=$enc_docdate&enc_idlocation=$enc_idlocation&enc_idgroup=$enc_idgroup") ;
        $datajson =  base_url("production/trans/api_woe/?enc_docno=$enc_docno") ;

        // if($formheader==="HEADER"){
        $datamrt =  base_url("assets/mrt/report_woe.mrt") ;
        // } else {
        //     $datamrt =  base_url("assets/mrt/report_pp_non_header.mrt") ;
        // }

        return $this->fiky_report->render($datajson,$datamrt,$title,$nama);
    }

    function api_woe(){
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
            $param_brg = " and docno=" . $this->db->escape($docno);
        }

        // //idgroup
        // if (!empty($idgroup)) {
        //     $param_group=" and idgroup='$idgroup'";
        // } else {  $param_group=""; }


        $databranch = $this->m_global->q_master_branch();
        $param=" and docno=" . $this->db->escape($docno);
        $datamst = $this->m_production->q_woe_master($param);
        $datadtl = $this->m_production->q_woe_dtl($param);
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








    /* MATERIAL RELEASE  */

    public function materialrelease()
    {
        $data['title']="Material Release";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.8'; $versirelease='I.R.A.8/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.8'";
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

        /* Flash message dari proses FINAL / CANCEL (Sprint 1) */
        $flash = session()->getFlashdata('prod_msg');
        $data['message'] = $this->prod_msg_html($flash) . $data['message'];

        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_tmp_materialrelease_mst($param);
        $logindate = trim($this->session->get('logindate'));

        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('production/trans/clear_materialrelease_Tmp');
            $urlnext = base_url('production/trans/add_materialrelease');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.R.A.8';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('/production/materialrelease/v_materialrelease',$data);
    }

    function list_materialrelease_mst(){

        $list = $this->m_production->get_trx_materialrelease_mst_view();

        $data = array();
        $no   = $_POST['start'];

        $kmenu = 'I.R.A.8';

        $nama = trim($this->session->get('nama'));
        $role = trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] =
            $this->m_role
                ->detail_user_akses($role, $kmenu)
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

        $canInput =
            isset($datadtl['dtl_akses']['a_input']) &&
            trim($datadtl['dtl_akses']['a_input']) === 't';

        $canDelete =
            isset($datadtl['dtl_akses']['a_delete']) &&
            trim($datadtl['dtl_akses']['a_delete']) === 't';

        foreach ($list as $lm) {

            $no++;

            $row = array();

            $status   = strtoupper(trim($lm->status));
            $docno    = trim($lm->docno);
            $docnoHex = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $deleteBtn = '';

            // =====================================
            // UPDATE
            // =====================================
            if ($canUpdate && trim($lm->inputby) == $nama && $status=='F') {

                $updateBtn = '
                <a class="dropdown-item bg-warning"
                   href="' . base_url('production/trans/update_materialrelease_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Update Material Release : ' . $docno . '\')">

                    <i class="fa fa-edit"></i> Update

                </a>';
            }

            // =====================================
            // DETAIL
            // =====================================
            if ($canView) {

                $detailBtn = '
                <a class="dropdown-item"
                   style="background-color:#3badf6;"
                   href="' . base_url('production/trans/detail_materialrelease_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">

                    <i class="fa fa-eye"></i> Detail

                </a>';
            }


            /* Tombol Cancel dihapus dari list — sudah digantikan tombol Hapus
               pada halaman detail (status F + inputby = login). */

            // =====================================
            // RULE STATUS
            // =====================================
            $menuContent = '';

            if ($status === 'P' || $status === 'C') {

                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canDelete) $menuContent .= $deleteBtn;
            }

            // =====================================
            // DROPDOWN
            // =====================================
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

                $dropdownMenu = '';
            }

            // =====================================
            // STATUS BADGE
            // =====================================
            $badgeClass = 'badge-primary'; // Default

            switch ($status) {

                case 'C':
                    $badgeClass = 'badge-danger';
                    break;

                case 'E':
                    $badgeClass = 'badge-warning';
                    break;

                case 'F':
                    $badgeClass = 'badge-info';
                    break;

                case 'A':
                    $badgeClass = 'badge-success';
                    break;

                default:
                    $badgeClass = 'badge-secondary';
                    break;
            }

            $statusLabel = isset($lm->nmstatus)
                ? $lm->nmstatus
                : $status;

            // =====================================
            // ROW DATA
            // =====================================
            $row[] = $no;
            $row[] = $dropdownMenu;

            $row[] = $lm->docno;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->idbarang_jadi;

            $row[] = $lm->nmbarang;

            $row[] = $lm->buildfor;
            $row[] = $lm->buildunit;


            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;

            $row[] = $lm->inputby;
            $row[] = $this->prod_fmt_inputdate($lm->inputdate);
            $row[] = $this->prod_fmt_inputdate($lm->updatedate);

            $row[] = '<div class="text-center">'
                . '<span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">'
                . htmlspecialchars($statusLabel)
                . '</span>'
                . '</div>';

            $data[] = $row;
        }

        $output = array(

            "draw" => $_POST['draw'],

            "recordsTotal" =>
                $this->m_production
                    ->trx_materialrelease_mst_view_count_all(),

            "recordsFiltered" =>
                $this->m_production
                    ->trx_materialrelease_mst_view_count_filtered(),

            "data" => $data,
        );

        echo $this->fiky_encryption->jDatatable($output);
    }

    function add_materialrelease(){

        $data['title']="Input Standart Cost";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.8'; $versirelease='I.R.A.8/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.R.A.8'";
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

        /* Flash message dari proses FINAL (gagal) supaya pesan error tampil di
           halaman input, bukan di halaman list yang tertutup modal unfinished. */
        $flash = session()->getFlashdata('prod_msg');
        $data['message'] = $this->prod_msg_html($flash) . $data['message'];

        $param = " and trim(inputby)='$nama'";
        $data['mst'] = $this->m_production->q_tmp_materialrelease_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/materialrelease'));
        }
        // =================================s

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_production->q_tmp_materialrelease_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('production/materialrelease/v_add_materialrelease',$data);
    }

    /**
     * Cek apakah user masih punya draft Material Release di sc_tmp.
     * Dipakai tombol Material Release di Detail WOE (validasi 1 draft / user).
     */
    public function check_tmp_materialrelease_draft()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON(['exists' => false]);
        }

        $row = $this->db->query(
            "SELECT BTRIM(docno) AS docno,
                    BTRIM(COALESCE(woeno, '')) AS woeno,
                    UPPER(BTRIM(status)) AS status,
                    BTRIM(COALESCE(docnotmp, '')) AS docnotmp
               FROM sc_tmp.materialrelease_mst
              WHERE coalesce(inputby, '') = ?
              ORDER BY inputdate DESC
              LIMIT 1",
            [$nama]
        )->getRowArray();

        if (!$row) {
            return $this->response->setJSON(['exists' => false]);
        }

        return $this->response->setJSON([
            'exists' => true,
            'docno'  => trim((string) $row['docno']),
            'woeno'  => trim((string) $row['woeno']),
            'status' => trim((string) $row['status']),
            'edit'   => trim((string) $row['docnotmp']) !== '',
        ]);
    }

    /**
     * Input Material Release langsung dari Detail WOE (bypass).
     * Hanya membuka halaman; draft ke sc_tmp dibuat saat user memilih gudang
     * melalui endpoint existing save_materialrelease_from_wo.
     */
    public function add_materialrelease_from_woe()
    {
        $nama = trim((string) $this->session->get('nama'));
        $kodemenu = 'I.R.A.8';

        $woeHex   = trim((string) $this->request->getGet('woe'));
        $woeDocno = '';

        if ($woeHex !== '' && ctype_xdigit($woeHex) && (strlen($woeHex) % 2 === 0)) {
            $decoded = @hex2bin($woeHex);

            if ($decoded !== false) {
                $woeDocno = trim($decoded);
            }
        }

        $urlWoe = base_url('production/trans/woe');

        if ($woeDocno === '') {
            return redirect()->to($urlWoe)->with('prod_msg', $this->prod_msg('error', 'Nomor WOE tidak valid.'));
        }

        $data['backUrl'] = base_url('production/trans/detailWOE')
            . '/?id=' . bin2hex($woeDocno) . '&docno=' . bin2hex($woeDocno);
        $data['selfUrl'] = base_url('production/trans/add_materialrelease_from_woe')
            . '?woe=' . bin2hex($woeDocno);

        /* ===== AKSES INPUT (sama seperti tombol Input di list MR) ===== */
        $akses = $this->m_role
            ->detail_user_akses(trim((string) $this->session->get('roleid')), $kodemenu)
            ->getRowArray();

        if (empty($akses) || trim((string) ($akses['a_input'] ?? '')) !== 't') {
            return redirect()->to($data['backUrl'])->with(
                'prod_msg',
                $this->prod_msg('error', 'Anda tidak memiliki hak input Material Release.')
            );
        }

        /* ===== WOE HARUS FINAL (F) ===== */
        $woe = $this->m_production
            ->q_woe_master(" and trim(docno) = " . $this->db->escape($woeDocno))
            ->getRowArray();

        if (!$woe) {
            return redirect()->to($urlWoe)->with('prod_msg', $this->prod_msg('error', 'WOE ' . $woeDocno . ' tidak ditemukan.'));
        }

        $statusWoe = strtoupper(trim((string) ($woe['status'] ?? '')));

        if ($statusWoe !== 'F') {
            return redirect()->to($data['backUrl'])->with(
                'prod_msg',
                $this->prod_msg('error', 'WOE ' . $woeDocno . ' berstatus ' . ($statusWoe !== '' ? $statusWoe : '-') . '. Hanya WOE FINAL (F) yang dapat dibuatkan Material Release.')
            );
        }

        $wono    = trim((string) ($woe['wono'] ?? ''));
        $pesanWo = $this->prod_cek_wo($wono);

        if ($pesanWo !== '') {
            return redirect()->to($data['backUrl'])->with('prod_msg', $this->prod_msg('error', $pesanWo));
        }

        /* ===== GUARD PERIODE TUTUP (sama seperti add_materialrelease) ===== */
        $logindate  = trim((string) $this->session->get('logindate'));
        $periode    = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            return redirect()->to($data['backUrl'])->with(
                'prod_msg',
                $this->prod_msg('error', 'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.')
            );
        }

        /* ===== HEADER HALAMAN ===== */
        $data['title'] = "Input Material Release";
        $dtlbranch     = $this->m_global->q_branch()->getRowArray();
        $branch        = $dtlbranch['branch'];
        $versirelease  = 'I.R.A.8/01';
        $releasedate   = date('2025-04-12 00:00:00');
        $versidb       = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x             = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version']  = $versidb;
        $data['nama']     = $nama;

        $data['message']    = $this->prod_msg_html(session()->getFlashdata('prod_msg'));
        $data['typeform']   = 'INPUT';
        $data['userlogin']  = $nama;
        $data['dtldata']    = null;
        $data['fromWOE']    = 1;
        $data['mrConflict'] = 0;

        /* normalisasi nilai char(n) agar tidak menampilkan spasi padding */
        $woeView = $woe;

        foreach (['docno', 'wono', 'bomno', 'idbarang_jadi', 'bagian'] as $kol) {
            if (isset($woeView[$kol])) {
                $woeView[$kol] = trim((string) $woeView[$kol]);
            }
        }

        $data['woeData'] = $woeView;

        /* ===== CEK DRAFT AKTIF (1 draft per user) ===== */
        $paramDraft = " and coalesce(inputby,'') = " . $this->db->escape($nama);
        $draft      = $this->m_production->q_tmp_materialrelease_mst($paramDraft)->getRowArray();

        if (!empty($draft)) {
            $draftWoeno  = trim((string) ($draft['woeno'] ?? ''));
            $draftMode   = trim((string) ($draft['docnotmp'] ?? ''));
            $draftStatus = strtoupper(trim((string) ($draft['status'] ?? '')));
            $sameWoe     = strcasecmp($draftWoeno, $woeDocno) === 0;

            if ($sameWoe && $draftStatus === 'E' && $draftMode === '') {
                /* lanjutkan draft WOE yang sama (docno/tanggal/gudang boleh diubah) */
                $data['dtldata'] = $draft;
            } else {
                $data['mrConflict']  = 1;
                $data['draftDocno']  = trim((string) ($draft['docno'] ?? ''));
                $data['draftWoeno']  = $draftWoeno;
                $data['draftStatus'] = $draftStatus;
            }
        }

        $this->m_trxerror->q_deltrxerror(" and userid='$nama'");

        return $this->template->render('production/materialrelease/v_add_materialrelease_from_woe', $data);
    }

    /**
     * Update HEADER draft Material Release dari halaman bypass WOE.
     * Hanya menyentuh sc_tmp (status tetap E) sehingga trigger tidak bereaksi.
     * Field opsional: docno, docdate, idlocation/nmlocation.
     */
    public function update_tmp_materialrelease_header()
    {
        $nama = trim((string) $this->session->get('nama'));

        if ($nama === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'User login tidak ditemukan.']);
        }

        $docno   = strtoupper(trim((string) $this->request->getPost('docno')));
        $docdate = strtoupper(trim((string) $this->request->getPost('docdate')));
        $idloc   = strtoupper(trim((string) $this->request->getPost('idlocation')));
        $nmloc   = strtoupper(trim((string) $this->request->getPost('nmlocation')));

        if ($docno === '' && $docdate === '' && $idloc === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada perubahan yang dikirim.']);
        }

        $db = $this->db;
        $db->transBegin();

        try {
            /* draft baru maupun draft edit (reopen) milik user.
               Utamakan docno yang dikirim form supaya perubahan tanggal tidak
               masuk ke draft lain saat user punya lebih dari satu draft.
               Fallback ke draft terakhir hanya bila docno kosong / tidak ada. */
            $sqlHdr = "SELECT BTRIM(docno) AS docno,
                              BTRIM(COALESCE(docnotmp, '')) AS docnotmp,
                              docdate,
                              BTRIM(COALESCE(idlocation, '')) AS idlocation
                         FROM sc_tmp.materialrelease_mst
                        WHERE coalesce(inputby, '') = ?
                          AND status = 'E'";
            $bindHdr = [$nama];

            if ($docno !== '') {
                $sqlHdr   .= " AND UPPER(BTRIM(docno)) = UPPER(BTRIM(?))";
                $bindHdr[] = $docno;
            }

            $sqlHdr .= " ORDER BY inputdate DESC LIMIT 1 FOR UPDATE";

            $hdr = $db->query($sqlHdr, $bindHdr)->getRowArray();

            if (!$hdr && $docno !== '') {
                // Fallback hanya aman bila user punya tepat satu draft E
                // (mis. docno baru hasil rename belum ada di tabel).
                // Bila ada beberapa draft, jangan menebak supaya tanggal tidak
                // masuk ke dokumen lain.
                $rowCnt = $db->query(
                    "SELECT COUNT(*) AS jml
                       FROM sc_tmp.materialrelease_mst
                      WHERE coalesce(inputby, '') = ?
                        AND status = 'E'",
                    [$nama]
                )->getRowArray();

                if ((int) ($rowCnt['jml'] ?? 0) === 1) {
                    $hdr = $db->query(
                        "SELECT BTRIM(docno) AS docno,
                                BTRIM(COALESCE(docnotmp, '')) AS docnotmp,
                                docdate,
                                BTRIM(COALESCE(idlocation, '')) AS idlocation
                           FROM sc_tmp.materialrelease_mst
                          WHERE coalesce(inputby, '') = ?
                            AND status = 'E'
                          ORDER BY inputdate DESC
                          LIMIT 1
                          FOR UPDATE",
                        [$nama]
                    )->getRowArray();
                }
            }

            if (!$hdr) {
                throw new \RuntimeException('Draft Material Release tidak ditemukan atau sudah difinalkan.');
            }

            $oldDocno    = trim((string) $hdr['docno']);
            $newDocno    = $oldDocno;
            $isEditDraft = trim((string) ($hdr['docnotmp'] ?? '')) !== '';

            /* ===== RENAME DOCNO (tmp-only, hanya draft baru) ===== */
            if (!$isEditDraft && $docno !== '' && strtoupper($oldDocno) !== $docno) {
                if (strlen($docno) > 30) {
                    throw new \RuntimeException('Nomor dokumen terlalu panjang (maksimal 30 karakter).');
                }

                if (!preg_match('/^[A-Z0-9]{1,3}\/[0-9]{4}\/[A-Z0-9]{0,2}[0-9]{4}$/', $docno)) {
                    throw new \RuntimeException('Format nomor dokumen tidak valid. Gunakan PREFIX/YYMM/SUFFIX (contoh: MR3/2612/PB0001).');
                }

                $dupTmp = $db->query(
                    "SELECT 1 FROM sc_tmp.materialrelease_mst
                      WHERE UPPER(BTRIM(docno)) = UPPER(BTRIM(?))
                      LIMIT 1",
                    [$docno]
                )->getRowArray();

                if ($dupTmp) {
                    throw new \RuntimeException('Nomor dokumen ' . $docno . ' sudah dipakai draft lain.');
                }

                $dupTrx = $db->query(
                    "SELECT 1 FROM sc_trx.materialrelease_mst
                      WHERE UPPER(BTRIM(docno)) = UPPER(BTRIM(?))
                      LIMIT 1",
                    [$docno]
                )->getRowArray();

                if ($dupTrx) {
                    throw new \RuntimeException('Nomor dokumen ' . $docno . ' sudah dipakai dokumen Material Release lain.');
                }

                $db->table('sc_tmp.materialrelease_mst')
                    ->where('docno', $oldDocno)
                    ->where('inputby', $nama)
                    ->update([
                        'docno'      => $docno,
                        'updateby'   => $nama,
                        'updatedate' => date('Y-m-d H:i:s'),
                    ]);

                $db->table('sc_tmp.materialrelease_dtl')
                    ->where('docno', $oldDocno)
                    ->where('inputby', $nama)
                    ->update([
                        'docno'      => $docno,
                        'updateby'   => $nama,
                        'updatedate' => date('Y-m-d H:i:s'),
                    ]);

                $newDocno = $docno;
            }

            /* ===== UPDATE TANGGAL / GUDANG ===== */
            $upd = ['updateby' => $nama, 'updatedate' => date('Y-m-d H:i:s')];

            if ($docdate !== '') {
                $d = \DateTime::createFromFormat('d-m-Y', $docdate);

                if (!($d instanceof \DateTime) || $d->format('d-m-Y') !== $docdate) {
                    throw new \RuntimeException('Format tanggal tidak valid (gunakan DD-MM-YYYY).');
                }

                $upd['docdate'] = $d->format('Y-m-d');
            }

            if ($idloc !== '') {
                $upd['idlocation'] = $idloc;

                if ($nmloc !== '') {
                    $upd['nmlocation'] = $nmloc;
                }
            }

            $db->table('sc_tmp.materialrelease_mst')
                ->where('docno', $newDocno)
                ->where('inputby', $nama)
                ->update($upd);

            if (isset($upd['docdate'])) {
                $db->table('sc_tmp.materialrelease_dtl')
                    ->where('docno', $newDocno)
                    ->where('inputby', $nama)
                    ->update(['docdate' => $upd['docdate']]);
            }

            /* Tanggal / gudang berubah -> harga (HPP) seluruh detail dihitung ulang
               memakai policy: stkblc per tanggal -> fallback stkblc_avgcost. */
            if (isset($upd['docdate']) || isset($upd['idlocation'])) {
                $this->prod_mr_refresh_harga($newDocno, $nama);
            }

            $db->transCommit();

            return $this->response->setJSON([
                'success'    => true,
                'docno'      => $newDocno,
                'docdate'    => $upd['docdate'] ?? '',
                'idlocation' => $upd['idlocation'] ?? '',
                'nmlocation' => $upd['nmlocation'] ?? '',
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();

            return $this->response->setJSON(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    function showing_tmp_materialrelease_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno) . " and inputby='$nama'";
        $data = $this->m_production->q_tmp_materialrelease_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_trx_materialrelease_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno);
        $data = $this->m_production->q_trx_materialrelease_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function getBranchInfo_materialrelease()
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

        // mapping nmbranch â†’ kode suffix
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
        $prefix = trim($konfigurasiUmum[0]['materialrelease']) ?? '';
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

    public function getNextSuffix_materialrelease_mst()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.materialrelease_mst')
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


    public function save_materialrelease_from_wo()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        // $doctype_detail = strtoupper(trim($this->request->getPost('doctype_detail')));

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }

        // =========================
        // VALIDASI WO
        // Hanya WO status FINAL (F) yang boleh ditarik.
        // WO yang sudah COMPLETED (A) tidak boleh ditarik lagi.
        // =========================
        $wono = trim($this->request->getPost('wono'));

        $pesanWo = $this->prod_cek_wo($wono);

        if ($pesanWo !== '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => $pesanWo
            ]);
        }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.materialrelease_mst');
        $builderDetail = $db->table('sc_tmp.materialrelease_dtl');
        $oldWoeno  = trim($this->request->getPost('old_woeno'));
        $woeno = trim($this->request->getPost('woeno'));

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        // WO yang tersimpan di dokumen (untuk deteksi ganti WO)
        $wonoLama = '';
        if ($exists > 0) {
            $rowLama = $this->m_production->q_tmp_materialrelease_doc($docno, $nama)->getRowArray();
            if ($rowLama) {
                $wonoLama = trim($rowLama['wono']);
            }
        }

        $reload = false;

        // Tanggal header dari form (DD-MM-YYYY / Y-m-d) dinormalisasi ke kolom date.
        $docDateSql = $this->prod_normalizeDate($this->request->getPost('docdate'));

        // =========================
        // INSERT HEADER JIKA BELUM ADA
        // =========================
        if ($exists == 0) {

            $insertHeader = $builderHeader->insert([
                'docno'      => $docno,
                'doctype'    => 'materialrelease',
                'cabang'     => trim($this->request->getPost('cabang')),
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => ($docDateSql !== null ? $docDateSql : date('Y-m-d')),
                'woeno'     => $woeno,
                'wono'     => $wono,
                'bomno'     => trim($this->request->getPost('bomno')),
                'idbarang_jadi'     => trim($this->request->getPost('idbarang_jadi')),
                'nmbarang_jadi'     => trim($this->request->getPost('nmbarang_jadi')),
                'buildfor'    => trim($this->request->getPost('buildfor')),
                'batchno'    => trim($this->request->getPost('batchno')),
                'buildunit'    => trim($this->request->getPost('buildunit')),
                'idlocation'    => trim($this->request->getPost('idlocation')),
                'nmlocation'    => trim($this->request->getPost('nmlocation')),
                'bagian'    => trim($this->request->getPost('bagian')),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                'status'     => 'E',
                'keterangan' => strtoupper(trim($this->request->getPost('keterangan'))),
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

            $headerUpd = [
                'woeno'        => $woeno,
                'wono'         => $wono,
                'bomno'        => trim($this->request->getPost('bomno')),
                'idbarang_jadi'=> trim($this->request->getPost('idbarang_jadi')),
                'nmbarang_jadi'=> trim($this->request->getPost('nmbarang_jadi')),
                'buildfor'     => trim($this->request->getPost('buildfor')),
                'buildunit'    => trim($this->request->getPost('buildunit')),
                'batchno'      => trim($this->request->getPost('batchno')),
                'bagian'       => trim($this->request->getPost('bagian')),
                'idlocation'   => trim($this->request->getPost('idlocation')),
                'nmlocation'   => trim($this->request->getPost('nmlocation')),
                'keterangan'   => strtoupper(trim($this->request->getPost('keterangan'))),
                'updateby'     => $nama,
                'updatedate'   => date('Y-m-d H:i:s'),
            ];

            if ($docDateSql !== null) {
                $headerUpd['docdate'] = $docDateSql;
            }

            $updateHeader = $builderHeader
                ->where('docno',$docno)
                ->where('inputby',$nama)
                ->update($headerUpd);

            if (!$updateHeader) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }
        }


        // =========================
        // HAPUS DETAIL GENERATE WOE LAMA
        // Kalau WO berubah -> bersihkan SEMUA detail dokumen ini supaya
        // 1 dokumen hanya berisi 1 WO (menjaga akurasi costing & jurnal).
        // =========================
        // =========================
        // BERSIHKAN DETAIL DOKUMEN INI SEBELUM GENERATE ULANG DARI WO
        // (idempoten: tarik ulang / double-click tidak menghasilkan baris ganda)
        // =========================
        $delete = $builderDetail
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->delete();

        if (!$delete) {

            $error = $db->error();

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => $error['message']
            ]);
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================

        $list = $db->query("
            SELECT *
            FROM sc_trx.workingorder_bom_dtl
            WHERE trim(docref)=trim(?)
        ",[$wono])->getResult();

        if(empty($list)) {
            $db->transRollback();

            return $this->response->setJSON([
                'success'=>false,
                'message'=>'Detail WO tidak ditemukan.'
            ]);
        }

        foreach($list as $row){

            // uniqueid deterministik -> aman diulang, tidak menghasilkan baris ganda
            $rawUnique = $docno . '|' . trim($row->idbarang) . '|' . trim($row->doctype_detail) . '|' . $row->idurut;

            $insert = $builderDetail->insert([

                'docno'=>$docno,
                'docref'=>$woeno,
                'doctype_detail'=> $row->doctype_detail,
                'cabang'=>trim($this->request->getPost('cabang')),
                'idbarang'=>$row->idbarang,
                'nmbarang'=>$row->nmbarang,
                'unit'=>$row->unit,
                'qty'=>$row->qty,
                'description'=>$row->description,
                'issub'=> 'F',
                // 'spec'=>$row->spec,

                'inputby'=>$nama,
                'inputdate'=>date('Y-m-d H:i:s'),

                'uniqueid'=>hash('sha256',$rawUnique)

            ]);

            if (!$insert) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }

        }

        // Harga seluruh detail (termasuk hasil generate WOE) dihitung dengan
        // policy stkblc per tanggal -> fallback stkblc_avgcost.
        $this->prod_mr_refresh_harga($docno, $nama);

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


    public function save_materialrelease_mst()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        // $doctype_detail = strtoupper(trim($this->request->getPost('doctype_detail')));

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }


        // if (!$doctype_detail) {
        //     return $this->response->setJSON([
        //         'success' => false,
        //         'message' => 'Tipe Detail tidak ditemukan'
        //     ]);
        // }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.materialrelease_mst');

        $exists = $builderHeader
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->countAllResults();

        $reload = false;

        // Tanggal header: boleh diubah selama draft status E. Format form
        // (DD-MM-YYYY) dinormalisasi ke Y-m-d agar aman untuk kolom date.
        $docDatePost = trim((string) $this->request->getPost('docdate'));
        $docDateSql  = $this->prod_normalizeDate($docDatePost) ?? $docDatePost;

        // =========================
        // INSERT HEADER JIKA BELUM ADA
        // =========================
        if ($exists == 0) {

            $insertHeader = $builderHeader->insert([
                'docno'      => $docno,
                'doctype'    => 'materialrelease',
                'cabang'     => trim($this->request->getPost('cabang')),
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => ($docDateSql !== '' ? $docDateSql : date('Y-m-d')),
                'woeno'     => trim($this->request->getPost('woeno')),
                'wono'     => trim($this->request->getPost('wono')),
                'bomno'     => trim($this->request->getPost('bomno')),
                'idbarang_jadi'     => trim($this->request->getPost('idbarang_jadi')),
                'nmbarang_jadi'     => trim($this->request->getPost('nmbarang_jadi')),
                'buildfor'    => trim($this->request->getPost('buildfor')),
                'batchno'    => trim($this->request->getPost('batchno')),
                'buildunit'    => trim($this->request->getPost('buildunit')),
                'idlocation'    => trim($this->request->getPost('idlocation')),
                'nmlocation'    => trim($this->request->getPost('nmlocation')),
                'bagian'    => trim($this->request->getPost('bagian')),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                'tabno'      => trim($this->request->getPost('tabno')),
                'status'     => 'E',
                'keterangan' => strtoupper(trim($this->request->getPost('keterangan'))),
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

            // =========================
            // UPDATE HEADER (draft) SAAT SIMPAN DETAIL
            // Kolom mengikuti yang di-update di final_input_materialrelease
            // supaya keterangan/batchno/bagian/tabno tidak hilang.
            // Tanggal & gudang boleh diubah (input maupun draft edit).
            // =========================
            $headerUpd = [
                'keterangan' => strtoupper(trim((string) $this->request->getPost('keterangan'))),
                'batchno'    => trim((string) $this->request->getPost('batchno')),
                'bagian'     => trim((string) $this->request->getPost('bagian')),
                'tabno'      => trim((string) $this->request->getPost('tabno')),
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s'),
            ];

            if ($docDateSql !== '') {
                $headerUpd['docdate'] = $docDateSql;
            }

            $postLoc = trim((string) $this->request->getPost('idlocation'));

            if ($postLoc !== '') {
                $headerUpd['idlocation'] = $postLoc;

                $postNmLoc = trim((string) $this->request->getPost('nmlocation'));

                if ($postNmLoc !== '') {
                    $headerUpd['nmlocation'] = $postNmLoc;
                }
            }

            $updateHeader = $db->table('sc_tmp.materialrelease_mst')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->update($headerUpd);

            if (!$updateHeader) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }

            // Tanggal header berubah -> detail ikut menyesuaikan agar HPP
            // dihitung pada tanggal yang sama.
            if (isset($headerUpd['docdate'])) {
                $db->table('sc_tmp.materialrelease_dtl')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->update(['docdate' => $headerUpd['docdate']]);
            }
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================
        // Tanggal efektif header untuk detail (hindari bind NULL / '').
        $hdrNow = $db->table('sc_tmp.materialrelease_mst')
            ->select('docdate')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        $detailDocdate = trim((string) ($hdrNow['docdate'] ?? ''));

        if ($detailDocdate === '') {
            $detailDocdate = date('Y-m-d');
        }

        $uniqueid = $this->request->getPost('uniqueid'); // HAPUS strtoupper, biarkan apa adanya

        // $idbarang    = strtoupper(trim($this->request->getPost('idbarang')));
        $nmbarang    = strtoupper(trim($this->request->getPost('nmbarang')));
        $unit        = strtoupper(trim($this->request->getPost('unit')));
        $qty         = $this->request->getPost('qty');
        $issub = $this->request->getPost('issub') == 'T' ? 'T' : 'F';
        // $issub         = $this->request->getPost('issub');
        // $spec = $this->request->getPost('spec');
        $description = strtoupper(trim($this->request->getPost('description')));

        $idbarang     = null;
        // $nmbarang     = null;

        $idbarangBom  = null;
        // $nmbarangBom  = null;

        if($issub == 'T'){

            $idbarang    = trim($this->request->getPost('idbarang'));
            // $nmbarang    = trim($this->request->getPost('nmbarang'));

        }
        else{

            $idbarangBom = trim($this->request->getPost('idbarang_bom'));
            // $nmbarangBom = trim($this->request->getPost('nmbarang'));

        }


        if (!$idbarang && !$idbarangBom) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Item belum dipilih'
            ]);
        }

        $builderDetail = $db->table('sc_tmp.materialrelease_dtl');
        $spec = strtoupper(trim($this->request->getPost('spec')));

        // =========================
        // CEK DUPLIKASI
        // =========================
        $builderDuplicate = $builderDetail
            ->where('docno', $docno)
            // ->where('doctype_detail', $doctype_detail)
            ->where('idbarang', $idbarang)
            ->where('nmbarang', $nmbarang)
            ->where('unit', $unit)
            ->where('inputby', $nama)
            ->where('description', $description);

        if ($uniqueid) {
            $builderDuplicate->where('uniqueid !=', $uniqueid);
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
                ->where('uniqueid', $uniqueid)
                ->update([
                    // 'doctype_detail' => $doctype_detail,
                    'idbarang' => $idbarang ?? $idbarangBom,                    'nmbarang'       => $nmbarang,
                    'idbarang_bom'       => $idbarangBom,
                    // 'nmbarang_bom'       => $nmbarangBom,
                    'unit'           => $unit,
                    'docdate'        => $detailDocdate,
                    'qty'            => $qty,
                    'issub'            => $issub,
                    'description'    => $description,
                    'spec'           => $spec,
                    'updateby'       => $nama,
                    'updatedate'     => date('Y-m-d H:i:s')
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

            $itemUnique = ($issub == 'T') ? $idbarang : $idbarangBom;
            $rawUnique = $itemUnique . '|' . $docno . '|' . $inputdate;
            $uniqueid  = hash('sha256', $rawUnique);

            $insertDetail = $builderDetail->insert([
                'docno'          => $docno,
                // 'doctype_detail' => $doctype_detail,
                'cabang'=>trim($this->request->getPost('cabang')),
                'idbarang'       => ($idbarang !== null && $idbarang !== '') ? $idbarang : $idbarangBom,
                'nmbarang'       => $nmbarang,
                'idbarang_bom'       => $idbarangBom,
                // 'nmbarang_bom'       => $nmbarangBom,
                'unit'           => $unit,
                'docdate'        => $detailDocdate,
                'qty'            => $qty,
                'issub'            => $issub,
                // 'standartcost'   => $standartcost,
                // 'totalcost'      => $totalcost,
                'description'    => $description,
                'spec'           => $spec,
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s'),
                'uniqueid'       => $uniqueid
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


        // Harga seluruh detail disegarkan dengan policy tanggal/gudang terbaru.
        // (Kolom harga-only: trigger fill harga tidak ikut jalan.)
        $this->prod_mr_refresh_harga($docno, $nama);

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

    /**
     * Normalisasi tanggal dari form (DD-MM-YYYY / Y-m-d / DD/MM/YYYY / Y/m/d)
     * menjadi format kolom date (Y-m-d). Null bila kosong / tidak valid.
     */
    private function prod_normalizeDate($value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y', 'Y/m/d'] as $format) {
            $dt = \DateTime::createFromFormat('!' . $format, $value);

            if ($dt instanceof \DateTime && $dt->format($format) === $value) {
                return $dt->format('Y-m-d');
            }
        }

        return null;
    }

    /**
     * Hitung ulang harga (HPP) seluruh detail draft Material Release memakai
     * policy: stkblc per tanggal (fn_avgcost_stkblc) -> fallback stkblc_avgcost.
     * Dipanggil setelah header berubah (tanggal/gudang) atau setelah simpan
     * detail, supaya recalc trigger pada header tidak meninggalkan harga lama.
     */
    private function prod_mr_refresh_harga(string $docno, string $nama): void
    {
        $hdr = $this->db->table('sc_tmp.materialrelease_mst')
            ->select('docno, docnotmp, docdate, idlocation')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->get()
            ->getRowArray();

        if (!$hdr) {
            return;
        }

        $rows = $this->db->query(
            "SELECT uniqueid,
                    BTRIM(idbarang)           AS idbarang,
                    BTRIM(COALESCE(spec, '')) AS spec,
                    BTRIM(COALESCE(unit, '')) AS unit,
                    docdate
               FROM sc_tmp.materialrelease_dtl
              WHERE BTRIM(docno) = BTRIM(?)
                AND COALESCE(inputby, '') = ?",
            [$docno, $nama]
        )->getResultArray();

        if (empty($rows)) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        foreach ($rows as $d) {
            $docdate = trim((string) ($d['docdate'] ?? ''));

            if ($docdate === '') {
                $docdate = trim((string) ($hdr['docdate'] ?? ''));
            }

            $harga = $this->m_production->q_mr_hpp_price(
                trim((string) $d['idbarang']),
                trim((string) $d['spec']),
                trim((string) $d['unit']),
                $docdate,
                trim((string) ($hdr['idlocation'] ?? ''))
            );

            if ($harga <= 0) {
                continue; // tidak ada harga: pertahankan snapshot yang ada
            }

            $this->db->table('sc_tmp.materialrelease_dtl')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('uniqueid', $d['uniqueid'])
                ->update([
                    'harga'      => $harga,
                    'updateby'   => $nama,
                    'updatedate' => $now,
                ]);
        }
    }



    function clear_materialrelease_Tmp()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_tmp_materialrelease_mst($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('production/trans/materialrelease'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('production/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logRow = $dtl->getRowArray();
        $logDocno = trim((string) ($logRow['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.8', $logDocno, array('event' => 'CLEAR'));
        $builder = $this->db->table('sc_tmp.materialrelease_mst');
        $builder_dtl = $this->db->table('sc_tmp.materialrelease_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();

            $this->productionLogWrite($logDocno, 'D', 'I.R.A.8', array_merge($logSnapshot, array(
                'status' => 'DELETED',
                'event'  => 'CLEAR_DRAFT',
            )));

            return redirect()->to(base_url('production/trans/materialrelease'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                $builder->where('inputby',$nama);
                $builder->delete();
                $builder_dtl->where('inputby',$nama);
                $builder_dtl->delete();

                $this->productionLogWrite($logDocno, 'C', 'I.R.A.8', array_merge($logSnapshot, array(
                    'status' => 'C',
                    'event'  => 'CLEAR_EDIT',
                )));

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('production/trans/materialrelease'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('production/trans/materialrelease'));
        }

    }


    /* =========================================================
     * IMPORT MATERIAL RELEASE (I.R.A.8)
     *
     * Alur kerja (mengikuti pola Import Penerimaan Barang / Import BOM):
     *   1. Unggah file  -> validasi baris -> staging import
     *                      (sc_im.materialrelease_mst_imp / _dtl_imp).
     *   2. Kroscek      -> WO / BOM / barang jadi / build for, master barang
     *                      & satuan, stok gudang + batch + tanggal, HPP,
     *                      duplikat nomor dokumen, dan periode tutup.
     *   3. Simpan final -> draft sc_tmp.materialrelease_mst/_dtl (status E)
     *                      lalu status E -> F sehingga trigger yang sudah
     *                      ada memposting ke sc_trx.materialrelease_mst/dt
     *                      + transaction_dt (WOISSU). Staging dibersihkan.
     *
     * Tidak mengubah trigger / method Material Release yang sudah ada.
     * ========================================================= */

    /** Halaman import Material Release (unggah, kroscek, simpan final). */
    public function import_materialrelease()
    {
        $data['title'] = 'Import Material Release';
        $nama = trim((string) $this->session->get('nama'));

        $kodemenu     = 'I.R.A.8';
        $versirelease = 'I.R.A.8/01';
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

        /* ===== GUARD PERIODE TUTUP (sama seperti add_materialrelease) ===== */
        $logindate  = $this->mrImportLoginDate();
        $periode    = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        $data['periodeTutup'] = false;
        $data['periodeInfo']  = array('periode' => trim((string) $periode), 'keterangan' => '');

        if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
            $data['periodeTutup'] = true;
            $data['periodeInfo']  = array(
                'periode'    => trim((string) ($dtlPeriode['periode'] ?? $periode)),
                'keterangan' => trim((string) ($dtlPeriode['keterangan'] ?? '')),
            );
        }

        if (!$this->mrImportCanInput()) {
            return redirect()->to(base_url('production/trans/materialrelease'))
                ->with('prod_msg', $this->prod_msg('error', 'Anda tidak memiliki hak input Material Release.'));
        }

        if ($data['periodeTutup']) {
            return redirect()->to(base_url('production/trans/materialrelease'))
                ->with('prod_msg', $this->prod_msg('error', 'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'));
        }

        $stagingReady         = $this->mrImportStagingReady();
        $data['stagingReady'] = $stagingReady;

        if ($stagingReady) {
            $staging    = $this->mrImportLoadStaging($nama);
            $crosscheck = $this->mrImportCrosscheck($staging['headers'], $staging['details']);
        } else {
            $crosscheck = array('docs' => array(), 'errors' => array(), 'ok' => false);
        }

        $message = '';
        $success = $this->session->getFlashdata('success');
        $error   = $this->session->getFlashdata('error');
        if (!empty($success)) $message .= "<div class='alert alert-success'>" . $success . "</div>";
        if (!empty($error))   $message .= "<div class='alert alert-danger'>" . $error . "</div>";
        $data['message'] = $this->prod_msg_html($this->session->getFlashdata('prod_msg')) . $message;

        $flashErrors  = $this->session->getFlashdata('mr_import_errors');
        $flashSkipped = $this->session->getFlashdata('mr_import_skipped');

        $data['docs'] = $crosscheck['docs'];
        $data['importErrors'] = is_array($flashErrors) && !empty($flashErrors)
            ? $flashErrors
            : $crosscheck['errors'];
        $data['importSkipped'] = is_array($flashSkipped) ? $flashSkipped : array();
        $data['canSave']       = ($stagingReady && $crosscheck['ok'] && !empty($crosscheck['docs']));

        $totalQty    = 0;
        $totalNilai  = 0;
        $totalDetail = 0;
        foreach ($crosscheck['docs'] as $doc) {
            $totalQty    += (float) ($doc['total_qty'] ?? 0);
            $totalNilai  += (float) ($doc['total_nilai'] ?? 0);
            $totalDetail += count($doc['details'] ?? array());
        }
        $data['totalQty']     = $totalQty;
        $data['totalNilai']   = $totalNilai;
        $data['totalDetail']  = $totalDetail;
        $data['templateFile']    = 'template_import_materialrelease.xlsx';
        $data['templateColumns'] = $this->mrImportTemplateColumnsForView();

        return $this->template->render('production/materialrelease/v_import_materialrelease', $data);
    }

    /**
     * Unduh template import Material Release (XLSX).
     * File statis : assets/files/template_import_jaccounting/
     *               template_import_materialrelease.xlsx
     * Bila file statis belum ada, XLSX dibuat langsung oleh aplikasi.
     */
    public function templateImportMaterialRelease()
    {
        $fileName = 'template_import_materialrelease.xlsx';
        $path     = FCPATH . 'assets/files/template_import_jaccounting/' . $fileName;

        if (is_file($path)) {
            return $this->response->download($path, null, true)->setFileName($fileName);
        }

        try {
            if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
                throw new \RuntimeException('Library PhpSpreadsheet tidak tersedia.');
            }

            return $this->mrImportDownloadTemplateXlsx($fileName);
        } catch (\Throwable $e) {
            log_message('error', 'templateImportMaterialRelease gagal membuat XLSX: {pesan}', array('pesan' => $e->getMessage()));

            $csvName = 'template_import_materialrelease.csv';
            $csvPath = FCPATH . 'assets/files/template_import_jaccounting/' . $csvName;

            if (is_file($csvPath)) {
                return $this->response->download($csvPath, null, true)->setFileName($csvName);
            }

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename=' . chr(34) . $csvName . chr(34))
                ->setBody($this->mrImportTemplateCsv());
        }
    }

    /**
     * Kontrak kolom template import Material Release.
     * wajib=true -> header merah, wajib=false -> header hijau.
     */
    private function mrImportTemplateSpec(): array
    {
        return array(
            'NO.BUKTI' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 20,
                'tip'    => 'Boleh kosong; nomor dokumen dibuat otomatis.',
            ),
            'TANGGAL' => array(
                'wajib'  => false,
                'format' => 'date',
                'width'  => 14,
                'tip'    => 'DD/MM/YYYY. Boleh kosong, memakai tanggal login.',
            ),
            'NO.WOE' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 20,
                'tip'    => 'Opsional. Bila diisi harus WOE FINAL dan cocok dengan NO.WO / NO.BOM.',
            ),
            'NO.WO' => array(
                'wajib'  => true,
                'format' => 'text',
                'width'  => 20,
                'tip'    => 'Wajib. WO harus berstatus FINAL (F).',
            ),
            'NO.BOM' => array(
                'wajib'  => true,
                'format' => 'text',
                'width'  => 20,
                'tip'    => 'Wajib. BOM harus terdaftar pada WO dan berstatus FINAL.',
            ),
            'BARANG JADI' => array(
                'wajib'  => true,
                'format' => 'text',
                'width'  => 20,
                'tip'    => 'Wajib. Kode barang jadi sesuai BOM/WOE.',
            ),
            'NAMA BARANG JADI' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 26,
                'tip'    => 'Opsional. Bila diisi harus cocok dengan master barang.',
            ),
            'BUILD FOR' => array(
                'wajib'  => true,
                'format' => 'number',
                'width'  => 12,
                'tip'    => 'Wajib. Harus sama dengan BUILD FOR pada WOE/BOM.',
            ),
            'KODE GDG' => array(
                'wajib'  => true,
                'format' => 'text',
                'width'  => 12,
                'tip'    => 'Wajib. Gudang harus terdaftar dan cabangnya sesuai WO/WOE.',
            ),
            'BAGIAN' => array(
                'wajib'  => true,
                'format' => 'text',
                'width'  => 12,
                'tip'    => 'Wajib, boleh kosong bila WOE sudah memiliki bagian.',
            ),
            'NO. BATCH HEADER' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 20,
                'tip'    => 'Opsional.',
            ),
            'KETERANGAN HEADER' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 26,
                'tip'    => 'Opsional.',
            ),
            'KODE BAHAN' => array(
                'wajib'  => true,
                'format' => 'text',
                'width'  => 20,
                'tip'    => 'Wajib untuk baris MATERIAL.',
            ),
            'NAMA BAHAN' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 28,
                'tip'    => 'Opsional untuk MATERIAL; wajib untuk COST/WIP tanpa KODE BAHAN.',
            ),
            'JENIS' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 12,
                'tip'    => 'MATERIAL / COST / WIP. Default MATERIAL.',
            ),
            'QTY' => array(
                'wajib'  => true,
                'format' => 'number',
                'width'  => 12,
                'tip'    => 'Wajib, harus lebih besar dari 0.',
            ),
            'SATUAN' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 10,
                'tip'    => 'Opsional. Bila diisi harus satuan milik barang.',
            ),
            'NO. BATCH' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 18,
                'tip'    => 'Opsional. Bila diisi harus memiliki saldo pada gudang dan tanggal dokumen.',
            ),
            'KETERANGAN' => array(
                'wajib'  => false,
                'format' => 'text',
                'width'  => 28,
                'tip'    => 'Opsional.',
            ),
        );
    }


    /** Ringkasan kolom template untuk badge di halaman import. */
    private function mrImportTemplateColumnsForView(): array
    {
        $out = array();
        foreach ($this->mrImportTemplateSpec() as $label => $spec) {
            $out[] = array(
                'label' => $label,
                'wajib' => !empty($spec['wajib']),
            );
        }

        return $out;
    }

    /** Bangun workbook template XLSX (header berwarna + sheet petunjuk). */
    private function mrImportBuildTemplateXlsx()
    {
        $spec        = $this->mrImportTemplateSpec();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template MR');

        $lastDataRow = 1000;
        $colIndex    = 1;
        $textColumns = array();
        $numColumns  = array();
        $dateColumns = array();
        $jenisColumn = '';
        $qtyColumn   = '';

        foreach ($spec as $label => $meta) {
            $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValueExplicit($letter . '1', $label, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->getColumnDimension($letter)->setWidth((float) ($meta['width'] ?? 18));

            $isWajib = !empty($meta['wajib']);
            $sheet->getStyle($letter . '1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB($isWajib ? 'FFC00000' : 'FF00B050');

            $format = (string) ($meta['format'] ?? 'text');
            if ($format === 'date') {
                $dateColumns[] = $letter;
            } elseif ($format === 'number') {
                $numColumns[] = $letter;
            } else {
                $textColumns[] = $letter;
            }

            if ($label === 'JENIS') {
                $jenisColumn = $letter;
            }
            if ($label === 'QTY') {
                $qtyColumn = $letter;
            }

            $colIndex++;
        }

        $lastColumn  = $sheet->getHighestColumn();
        $headerRange = 'A1:' . $lastColumn . '1';

        $sheet->getStyle($headerRange)->getFont()
            ->setBold(true)
            ->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle($headerRange)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
            ->getColor()->setARGB('FFB7B7B7');
        $sheet->getRowDimension(1)->setRowHeight(34);

        foreach ($textColumns as $letter) {
            $sheet->getStyle($letter . '2:' . $letter . $lastDataRow)
                ->getNumberFormat()->setFormatCode('@');
            $sheet->getStyle($letter . '2:' . $letter . $lastDataRow)
                ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
        }
        foreach ($dateColumns as $letter) {
            $sheet->getStyle($letter . '2:' . $letter . $lastDataRow)
                ->getNumberFormat()->setFormatCode('DD/MM/YYYY');
        }
        foreach ($numColumns as $letter) {
            $sheet->getStyle($letter . '2:' . $letter . $lastDataRow)
                ->getNumberFormat()->setFormatCode('#,##0.####');
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter($headerRange);


        if ($jenisColumn !== '') {
            $jenisDv = new \PhpOffice\PhpSpreadsheet\Cell\DataValidation();
            $jenisDv->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
            $jenisDv->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_STOP);
            $jenisDv->setAllowBlank(true);
            $jenisDv->setShowErrorMessage(true);
            $jenisDv->setShowDropDown(true);
            $jenisDv->setErrorTitle('JENIS tidak valid');
            $jenisDv->setError('Gunakan MATERIAL, COST, atau WIP.');
            $jenisDv->setFormula1(chr(34) . 'MATERIAL,COST,WIP' . chr(34));
            $sheet->setDataValidation($jenisColumn . '2:' . $jenisColumn . $lastDataRow, $jenisDv);
        }

        if ($qtyColumn !== '') {
            $qtyDv = new \PhpOffice\PhpSpreadsheet\Cell\DataValidation();
            $qtyDv->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_DECIMAL);
            $qtyDv->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_STOP);
            $qtyDv->setOperator(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::OPERATOR_GREATERTHAN);
            $qtyDv->setAllowBlank(true);
            $qtyDv->setShowErrorMessage(true);
            $qtyDv->setErrorTitle('QTY tidak valid');
            $qtyDv->setError('QTY harus lebih besar dari 0.');
            $qtyDv->setFormula1('0');
            $sheet->setDataValidation($qtyColumn . '2:' . $qtyColumn . $lastDataRow, $qtyDv);
        }

        $this->mrImportTemplateGuideSheet($spreadsheet, $spec);
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /** Sheet petunjuk: legenda merah/hijau dan penjelasan tiap kolom. */
    private function mrImportTemplateGuideSheet($spreadsheet, array $spec): void
    {
        $help = $spreadsheet->createSheet();
        $help->setTitle('Petunjuk');

        $help->mergeCells('A1:C1');
        $help->setCellValue('A1', 'PETUNJUK IMPORT MATERIAL RELEASE');
        $help->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FFFFFFFF');
        $help->getStyle('A1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF1F4E78');
        $help->getStyle('A1')->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $help->getRowDimension(1)->setRowHeight(28);

        $help->setCellValue('A3', 'MERAH = WAJIB');
        $help->getStyle('A3')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $help->getStyle('A3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFC00000');
        $help->getStyle('A3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $help->mergeCells('B3:C3');
        $help->setCellValue('B3', 'HIJAU = OPSIONAL / BOLEH KOSONG');
        $help->getStyle('B3')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $help->getStyle('B3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF00B050');
        $help->getStyle('B3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $help->fromArray(array('Kolom', 'Status', 'Keterangan'), null, 'A5');
        $help->getStyle('A5:C5')->getFont()->setBold(true);
        $help->getStyle('A5:C5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE2E8F0');

        $row = 6;
        foreach ($spec as $label => $meta) {
            $isWajib = !empty($meta['wajib']);
            $help->setCellValue('A' . $row, $label);
            $help->setCellValue('B' . $row, $isWajib ? 'WAJIB' : 'OPSIONAL');
            $help->setCellValue('C' . $row, (string) ($meta['tip'] ?? ''));
            $help->getStyle('B' . $row)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $help->getStyle('B' . $row)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB($isWajib ? 'FFC00000' : 'FF00B050');
            $help->getStyle('B' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $help->getStyle('C' . $row)->getAlignment()->setWrapText(true);
            $row++;
        }

        $row++;
        $help->mergeCells('A' . $row . ':C' . $row);
        $help->setCellValue('A' . $row, 'CATATAN PENTING');
        $help->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        $notes = array(
            'Satu baris Excel = satu baris detail Material Release.',
            'Jangan mengubah nama header pada sheet Template MR.',
            'NO.BUKTI boleh kosong; nomor dibuat otomatis.',
            'TANGGAL boleh kosong; memakai tanggal login.',
            'NO.WO / NO.BOM / BARANG JADI / BUILD FOR harus sesuai WO/BOM FINAL.',
            'KODE BAHAN wajib untuk MATERIAL; NAMA BAHAN wajib untuk COST/WIP tanpa kode.',
            'QTY harus lebih besar dari 0.',
            'Periode TUTUP tidak dapat diimport.',
        );
        foreach ($notes as $i => $note) {
            $help->mergeCells('A' . $row . ':C' . $row);
            $help->setCellValue('A' . $row, ($i + 1) . '. ' . $note);
            $help->getStyle('A' . $row)->getAlignment()->setWrapText(true);
            $help->getRowDimension($row)->setRowHeight(30);
            $row++;
        }

        $help->getColumnDimension('A')->setWidth(24);
        $help->getColumnDimension('B')->setWidth(14);
        $help->getColumnDimension('C')->setWidth(80);
        $help->freezePane('A6');

        $ex = $spreadsheet->createSheet();
        $ex->setTitle('Contoh MR');
        $ex->mergeCells('A1:S1');
        $ex->setCellValue('A1', 'CONTOH PENGISIAN - JANGAN DIUPLOAD SEBAGAI DATA');
        $ex->getStyle('A1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $ex->getStyle('A1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF1F4E78');
        $ex->fromArray(array_keys($this->mrImportTemplateSpec()), null, 'A3');
        $ex->fromArray(array('PMR/2612/PA0001', date('d/m/Y'), 'WOE/2612/PA0229', 'WO/2612/PA0229', 'BOM/2612/PT0001', 'BLA-AAA-160B3L1', 'BILLET WIP SUP9-LVS160_MASS PRO', '24163', '16401', '10505', 'BATCH-MR-CONTOH', 'CONTOH HEADER MATERIAL', '01040100000008', 'SCRAP', 'MATERIAL', '100', 'KG', '', 'CONTOH BOM ITEM - HAPUS SEBELUM UPLOAD'), null, 'A4');
        $ex->fromArray(array('PMR/2612/PA0001', date('d/m/Y'), 'WOE/2612/PA0229', 'WO/2612/PA0229', 'BOM/2612/PT0001', 'BLA-AAA-160B3L1', 'BILLET WIP SUP9-LVS160_MASS PRO', '24163', '16401', '10505', 'BATCH-MR-CONTOH', 'CONTOH HEADER COST', '', 'BIAYA LISTRIK PRODUKSI', 'COST', '1', 'LOT', '', 'CONTOH BARIS COST - HAPUS SEBELUM UPLOAD'), null, 'A5');
        $ex->getStyle('A3:S3')->getFont()->setBold(true)->getColor()->setARGB('FF1F2937');
        $ex->getStyle('A3:S3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9E1F2');
        $ex->getStyle('A4:S5')->getFont()->setItalic(true);
        foreach (range('A', 'S') as $c) { $ex->getColumnDimension($c)->setWidth(18); }
        $ex->freezePane('A4');

    }


    /** Kirim file XLSX template ke browser. */
    private function mrImportDownloadTemplateXlsx(string $fileName)
    {
        $spreadsheet = $this->mrImportBuildTemplateXlsx();

        $tempFile = tempnam(sys_get_temp_dir(), 'template_mr_');
        if ($tempFile === false) {
            $spreadsheet->disconnectWorksheets();
            throw new \RuntimeException('Tidak dapat membuat file template.');
        }

        try {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save($tempFile);

            $content = file_get_contents($tempFile);
            if ($content === false) {
                throw new \RuntimeException('File template gagal dibaca.');
            }
        } finally {
            @unlink($tempFile);
            $spreadsheet->disconnectWorksheets();
        }

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename=' . chr(34) . $fileName . chr(34))
            ->setBody($content);
    }

    /** Isi template CSV (dipakai bila file statis dan XLSX tidak tersedia). */
    private function mrImportTemplateCsv(): string
    {
        $kolom = array(
            'NO.BUKTI', 'TANGGAL', 'NO.WOE', 'NO.WO', 'NO.BOM', 'BARANG JADI',
            'NAMA BARANG JADI', 'BUILD FOR', 'KODE GDG', 'BAGIAN',
            'NO. BATCH HEADER', 'KETERANGAN HEADER', 'KODE BAHAN', 'NAMA BAHAN',
            'JENIS', 'QTY', 'SATUAN', 'NO. BATCH', 'KETERANGAN',
        );

        $baris = array(
            array('PMR/2612/PA0001', date('d/m/Y'), 'WOE/2612/PA0229', 'WO/2612/PA0229', 'BOM/2612/PT0001',
                'BLA-AAA-160B3L1', 'BLA-AAA-160B3L1', '24163', '16401', '10505',
                'BATCH-MR-CONTOH', 'IMPORT MATERIAL RELEASE CONTOH', '01040100000008', 'SCRAP',
                'MATERIAL', '100', 'KG', '', 'CONTOH BARIS 1 - HAPUS SEBELUM PAKAI'),
            array('PMR/2612/PA0001', date('d/m/Y'), 'WOE/2612/PA0229', 'WO/2612/PA0229', 'BOM/2612/PT0001',
                'BLA-AAA-160B3L1', 'BLA-AAA-160B3L1', '24163', '16401', '10505',
                'BATCH-MR-CONTOH', 'IMPORT MATERIAL RELEASE CONTOH', '', 'BIAYA LISTRIK PRODUKSI',
                'COST', '1', 'LOT', '', 'CONTOH BARIS COST - HAPUS SEBELUM PAKAI'),
        );

        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, $kolom, ',');
        foreach ($baris as $row) {
            fputcsv($fh, $row, ',');
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }



    /**
     * Unggah file import Material Release: baca file, validasi baris, lalu
     * tulis ke staging import (header + detail). Belum menyentuh transaksi
     * Material Release.
     */
    public function prosesImportMaterialRelease()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('production/trans/import_materialrelease');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->mrImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input Material Release.');
        }
        if (!$this->mrImportStagingReady()) {
            return redirect()->to($redirect)
                ->with('error', 'Tabel staging import belum tersedia. Jalankan script sql materialrelease_patch_import01.sql terlebih dahulu.');
        }

        /* ===== GUARD PERIODE TUTUP ===== */
        $periode    = date('ym', strtotime($this->mrImportLoginDate()));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();
        if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
            return redirect()->to($redirect)
                ->with('error', 'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan import.');
        }

        $file = $this->request->getFile('file_import');
        if (!$file || !$file->isValid()) {
            return redirect()->to($redirect)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
            return redirect()->to($redirect)->with('error', 'Format file harus XLSX, XLS, atau CSV.');
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_materialrelease/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama !== '' ? $nama : 'user');
        $newName  = 'mr_' . $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportMaterialRelease gagal memindahkan file: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows   = $this->mrImportReadRows($path, $ext);
            $parsed = $this->mrImportParseRows($rows, $nama);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesImportMaterialRelease gagal membaca file: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'File gagal dibaca: ' . $this->mrImportSafeError($e));
        }
        @unlink($path);

        if (!empty($parsed['errors'])) {
            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid. Perbaiki file lalu unggah ulang.')
                ->with('mr_import_errors', $parsed['errors']);
        }

        $skipped = is_array($parsed['skipped'] ?? null) ? $parsed['skipped'] : array();

        if (empty($parsed['docs'])) {
            $alasan = array();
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
                $detail = ' Alasan: ' . implode(' | ', $alasan) . (count($skipped) > 3 ? ' | ...' : '');
            }

            return redirect()->to($redirect)
                ->with('error', 'Tidak ada dokumen valid pada file. Seluruh ' . count($skipped) . ' dokumen dilewati, lihat panel "Dokumen Dilewati".' . $detail)
                ->with('mr_import_skipped', $skipped);
        }


        try {
            $docs = $this->mrImportAssignNumbers($parsed['docs']);
        } catch (\Throwable $e) {
            log_message('error', 'prosesImportMaterialRelease gagal membuat nomor dokumen: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Nomor dokumen gagal dibuat: ' . $this->mrImportSafeError($e));
        }

        if (empty($docs)) {
            return redirect()->to($redirect)->with('error', 'Tidak ada dokumen valid yang dapat diimport.');
        }

        $docnos = array_keys($docs);
        $now    = date('Y-m-d H:i:s');
        $db     = $this->db;

        $db->transBegin();

        try {
            // Staging dibersihkan lebih dulu agar sisa unggahan sebelumnya
            // tidak tercampur pada halaman kroscek.
            $this->mrImportPurgeAllStaging();
            $this->mrImportWriteStaging($docs, $nama, $now);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }

            $in        = implode(',', array_fill(0, count($docnos), '?'));
            $stagedDtl = (int) ($db->query(
                "SELECT COUNT(*) AS jml FROM sc_im.materialrelease_dtl_imp WHERE BTRIM(docno) IN ($in)",
                $docnos
            )->getRowArray()['jml'] ?? 0);

            $jmlDtlFile = 0;
            foreach ($docs as $doc) {
                $jmlDtlFile += count($doc['details']);
            }
            if ($stagedDtl !== $jmlDtlFile) {
                throw new \RuntimeException('Jumlah detail staging (' . $stagedDtl . ') tidak sama dengan file (' . $jmlDtlFile . ').');
            }

            $stagedDoc = (int) ($db->query(
                "SELECT COUNT(*) AS jml FROM sc_im.materialrelease_mst_imp WHERE BTRIM(docno) IN ($in)",
                $docnos
            )->getRowArray()['jml'] ?? 0);
            if ($stagedDoc !== count($docnos)) {
                throw new \RuntimeException('Jumlah dokumen staging (' . $stagedDoc . ') tidak sama dengan file (' . count($docnos) . ').');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'prosesImportMaterialRelease gagal menyimpan staging: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $this->mrImportSafeError($e));
        }

        $this->mrImportSetBatch(array('docs' => $docnos, 'pemohon' => $nama));

        $pesan = 'Upload berhasil: ' . count($docnos) . ' dokumen masuk staging. Periksa hasil kroscek sebelum simpan final.';
        if (!empty($skipped)) {
            $pesan .= ' ' . count($skipped) . ' dokumen dilewati karena data belum valid (lihat panel "Dokumen Dilewati").';
        }

        return redirect()->to($redirect)
            ->with('success', $pesan)
            ->with('mr_import_skipped', $skipped);
    }

    /**
     * Batalkan import: hapus seluruh staging milik batch terakhir
     * (atau seluruh staging bila batch tidak tercatat).
     */
    public function cancelImportMaterialRelease()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('production/trans/import_materialrelease');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->mrImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input Material Release.');
        }
        if (!$this->mrImportStagingReady()) {
            return redirect()->to($redirect)->with('error', 'Tabel staging import belum tersedia.');
        }

        $batch  = $this->mrImportBatch();
        $docnos = isset($batch['docs']) && is_array($batch['docs']) ? $batch['docs'] : array();

        try {
            if (empty($docnos)) {
                $this->mrImportPurgeAllStaging();
                $jumlah = 0;
            } else {
                $this->mrImportDeleteStaging($docnos);
                $jumlah = count($docnos);
            }
        } catch (\Throwable $e) {
            log_message('error', 'cancelImportMaterialRelease gagal: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Gagal membersihkan staging: ' . $this->mrImportSafeError($e));
        }

        $this->mrImportSetBatch(array());

        return redirect()->to($redirect)->with(
            'success',
            'Staging import Material Release dibersihkan' . ($jumlah > 0 ? ' (' . $jumlah . ' dokumen)' : '') . '.'
        );
    }


    /* ===== HELPER DASAR IMPORT MATERIAL RELEASE ===== */

    /** Hak akses input menu Material Release (I.R.A.8). */
    private function mrImportAccess(): array
    {
        $role = trim((string) $this->session->get('roleid'));
        $row  = $this->m_role->detail_user_akses($role, 'I.R.A.8')->getRowArray();

        return is_array($row) ? $row : array();
    }

    private function mrImportCanInput(): bool
    {
        $akses = $this->mrImportAccess();

        return isset($akses['a_input']) && trim((string) $akses['a_input']) === 't';
    }

    /** Tanggal login (dd-mm-yyyy); fallback tanggal hari ini. */
    private function mrImportLoginDate(): string
    {
        $logindate = trim((string) $this->session->get('logindate'));

        if ($logindate !== '' && strtotime($logindate) !== false) {
            return date('d-m-Y', strtotime($logindate));
        }

        return date('d-m-Y');
    }

    /** Batch upload terakhir (nomor dokumen staging) disimpan di session. */
    private function mrImportBatch(): array
    {
        $batch = $this->session->get('mr_import_batch');

        return is_array($batch) ? $batch : array();
    }

    private function mrImportSetBatch(array $batch): void
    {
        if (empty($batch)) {
            $this->session->remove('mr_import_batch');

            return;
        }

        $this->session->set('mr_import_batch', $batch);
    }

    /** Cek ketersediaan tabel staging import Material Release. */
    private function mrImportStagingReady(): bool
    {
        static $ready = null;

        if ($ready !== null) {
            return $ready;
        }

        try {
            $row = $this->db->query(
                "SELECT COUNT(*) AS jml
                   FROM information_schema.tables
                  WHERE table_schema = 'sc_im'
                    AND table_name IN ('materialrelease_mst_imp', 'materialrelease_dtl_imp')"
            )->getRowArray();

            $ready = ((int) ($row['jml'] ?? 0) === 2);
        } catch (\Throwable $e) {
            log_message('error', 'mrImportStagingReady gagal: {pesan}', array('pesan' => $e->getMessage()));
            $ready = false;
        }

        return $ready;
    }


    /** Baca file import (xlsx / xls / csv) menjadi array baris tanpa kunci kolom. */
    private function mrImportReadRows(string $path, string $ext): array
    {
        if ($ext === 'csv') {
            $rows   = array();
            $handle = fopen($path, 'r');
            if ($handle === false) {
                return array();
            }

            $first     = fgets($handle);
            $delimiter = (strpos((string) $first, ';') !== false && strpos((string) $first, ',') === false) ? ';' : ',';
            rewind($handle);

            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (isset($data[0]) && is_string($data[0])) {
                    $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
                }
                $rows[] = $data;
            }
            fclose($handle);

            return $rows;
        }

        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            throw new \RuntimeException('Library PhpSpreadsheet tidak tersedia untuk membaca file Excel.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $fallback    = array();

        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) {
                $fallback = $rows;
            }

            foreach (array_slice($rows, 0, 10) as $row) {
                $judul = array();
                foreach ((array) $row as $cell) {
                    $judul[] = $this->mrImportNormHeader($cell);
                }
                if (in_array('NOBUKTI', $judul, true) && in_array('KODEBAHAN', $judul, true)) {
                    return $rows;
                }
            }
        }

        return $fallback;
    }

    /** Normalisasi judul kolom: huruf besar tanpa spasi/tanda baca. */
    private function mrImportNormHeader($value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $value)));
    }

    /** Kontrak kolom template import Material Release. */
    private function mrImportColumnMap(): array
    {
        return array(
            'NOBUKTI'              => 'docno',
            'NOMORBUKTI'           => 'docno',
            'TANGGAL'              => 'tanggal',
            'TGL'                  => 'tanggal',
            'TANGGALDOKUMEN'       => 'tanggal',
            'NOWOE'                => 'woeno',
            'NOMORWOE'             => 'woeno',
            'WOE'                  => 'woeno',
            'NOWORKORDEREXECUTION' => 'woeno',
            'NOWO'                 => 'wono',
            'NOMORWO'              => 'wono',
            'WO'                   => 'wono',
            'WORKORDER'            => 'wono',
            'NOWORKORDER'          => 'wono',
            'NOBOM'                => 'bomno',
            'NOMORBOM'             => 'bomno',
            'BOM'                  => 'bomno',
            'BARANGJADI'           => 'idbarang_jadi',
            'KODEBARANGJADI'       => 'idbarang_jadi',
            'IDBARANGJADI'         => 'idbarang_jadi',
            'NAMABARANGJADI'       => 'nmbarang_jadi',
            'BUILDFOR'             => 'buildfor',
            'BUILDQTYFOR'          => 'buildfor',
            'KODEGDG'              => 'kode_gdg',
            'GUDANG'               => 'kode_gdg',
            'KODEGUDANG'           => 'kode_gdg',
            'BAGIAN'               => 'bagian',
            'UNTUKBAGIAN'          => 'bagian',
            'NOBATCHHEADER'        => 'batchno',
            'BATCHHEADER'          => 'batchno',
            'NOBATCHREFF'          => 'batchno',
            'BATCHREFF'            => 'batchno',
            'KETERANGANHEADER'     => 'keterangan_header',
            'KODEBAHAN'            => 'idbarang',
            'IDBARANG'             => 'idbarang',
            'NAMABAHAN'            => 'nmbarang',
            'JENIS'                => 'jenis',
            'TYPE'                 => 'jenis',
            'TIPE'                 => 'jenis',
            'QTY'                  => 'qty',
            'QUANTITY'             => 'qty',
            'SATUAN'               => 'unit',
            'NOBATCH'              => 'batch',
            'NOMORBATCH'           => 'batch',
            'BATCH'                => 'batch',
            'KETERANGAN'           => 'keterangan',
        );
    }


    /** Parser angka (desimal titik; koma ribuan dibuang bila perlu). */
    private function mrImportParseAmount($value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $v = trim((string) $value);
        if ($v === '') {
            return 0.0;
        }

        $negative = (strpos($v, '(') !== false && strpos($v, ')') !== false) || strpos($v, '-') === 0;
        $v = str_replace(array("\xc2\xa0", ' ', '(', ')'), '', $v);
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
                list($left, $right) = explode(',', $v);
                $v = strlen($right) === 3 ? $left . $right : $left . '.' . $right;
            }
        } elseif ($dots > 1) {
            $v = str_replace('.', '', $v);
        }

        $v      = preg_replace('/[^0-9.\-]/', '', $v);
        $number = is_numeric($v) ? (float) $v : 0.0;

        return $negative ? -$number : $number;
    }

    /** Tanggal import ke format tampilan aplikasi (dd-mm-yyyy). */
    private function mrImportParseDate(string $value): ?string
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

        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                ? sprintf('%02d-%02d-%04d', (int) $m[1], (int) $m[2], (int) $m[3])
                : null;
        }

        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? sprintf('%02d-%02d-%04d', (int) $m[3], (int) $m[2], (int) $m[1])
                : null;
        }

        return null;
    }

    /** Tanggal staging (dd-mm-yyyy) -> Y-m-d untuk kolom date. */
    private function mrImportDbDate($value, string $fallback = ''): string
    {
        $value = trim((string) $value);
        $date  = $value !== '' ? $this->mrImportParseDate($value) : null;

        if ($date === null) {
            if ($fallback !== '') {
                return $fallback;
            }

            return date('Y-m-d');
        }

        $dt = \DateTime::createFromFormat('!d-m-Y', $date);

        return $dt instanceof \DateTime ? $dt->format('Y-m-d') : date('Y-m-d');
    }

    /** Batch disimpan dalam huruf besar mengikuti grid input aplikasi. */
    private function mrImportNormalizeBatch(string $batch): string
    {
        $batch = preg_replace('/\s+/', ' ', trim($batch));

        return strtoupper((string) $batch);
    }

    /** Kunci pencocokan nama (huruf besar tanpa spasi/tanda baca). */
    private function mrImportNameKey(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($value)));
    }

    private function mrImportJenisValid(string $jenis): bool
    {
        return in_array(strtoupper(trim($jenis)), array('MATERIAL', 'COST', 'WIP'), true);
    }

    private function mrImportFieldLabel(string $field): string
    {
        $map = array(
            'docdate'       => 'TANGGAL',
            'woeno'         => 'NO.WOE',
            'wono'          => 'NO.WO',
            'bomno'         => 'NO.BOM',
            'idbarang_jadi' => 'BARANG JADI',
            'kode_gdg'      => 'KODE GDG',
            'bagian'        => 'BAGIAN',
            'batchno'       => 'NO. BATCH HEADER',
        );

        return $map[$field] ?? strtoupper($field);
    }


    /**
     * Baca baris file import menjadi dokumen Material Release.
     * Satu NO.BUKTI = satu dokumen (satu WO). Bila NO.BUKTI dikosongkan,
     * baris digabung berdasarkan NO.WO + TANGGAL + KODE GDG dan nomor
     * dokumen dibuat otomatis.
     */
    private function mrImportParseRows(array $rows, string $nama): array
    {
        $errors    = array();
        $docIssues = array();

        if (empty($rows)) {
            return array(
                'docs'    => array(),
                'errors'  => array(array('row' => 0, 'docno' => '', 'message' => 'File kosong, tidak ada baris yang dapat dibaca.')),
                'skipped' => array(),
            );
        }

        $columnMap   = $this->mrImportColumnMap();
        $headerIndex = null;
        $headerCells = array();

        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $cells = array_map(array($this, 'mrImportNormHeader'), (array) $row);
            if (in_array('NOBUKTI', $cells, true) && in_array('KODEBAHAN', $cells, true)) {
                $headerIndex = $idx;
                $headerCells = $cells;
                break;
            }
        }

        if ($headerIndex === null) {
            return array(
                'docs'    => array(),
                'errors'  => array(array(
                    'row'     => 1,
                    'docno'   => '',
                    'message' => 'Baris judul template (NO.BUKTI dan KODE BAHAN) tidak ditemukan. Gunakan template import Material Release.',
                )),
                'skipped' => array(),
            );
        }

        $index = array();
        foreach ($headerCells as $i => $label) {
            if (isset($columnMap[$label]) && !isset($index[$columnMap[$label]])) {
                $index[$columnMap[$label]] = $i;
            }
        }

        $wajib   = array('docno' => 'NO.BUKTI', 'idbarang' => 'KODE BAHAN', 'qty' => 'QTY');
        $missing = array();
        foreach ($wajib as $key => $label) {
            if (!array_key_exists($key, $index)) {
                $missing[] = $label;
            }
        }
        if (!empty($missing)) {
            return array(
                'docs'    => array(),
                'errors'  => array(array(
                    'row'     => $headerIndex + 1,
                    'docno'   => '',
                    'message' => 'Kolom template belum lengkap: ' . implode(', ', $missing) . '.',
                )),
                'skipped' => array(),
            );
        }

        $logindate = $this->mrImportLoginDate();
        $docs      = array();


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

            $cell = static function (string $key) use ($row, $index) {
                return isset($index[$key]) ? trim((string) ($row[$index[$key]] ?? '')) : '';
            };

            $docnoRaw  = strtoupper($cell('docno'));
            $kodeBahan = $cell('idbarang');
            $qtyRaw    = $cell('qty');

            // Baris rekap/total (tanpa NO.BUKTI dan KODE BAHAN) diabaikan.
            if ($docnoRaw === '' && $kodeBahan === '') {
                continue;
            }

            $wono    = strtoupper($cell('wono'));
            $kodeGdg = strtoupper($cell('kode_gdg'));

            $tanggalRaw = $cell('tanggal');
            $tanggal    = $tanggalRaw === '' ? $logindate : ($this->mrImportParseDate($tanggalRaw) ?? '');

            $jenis = strtoupper($cell('jenis'));
            if ($jenis === '') {
                $jenis = 'MATERIAL';
            }
            $qty = $this->mrImportParseAmount($qtyRaw);

            if ($docnoRaw === '') {
                if ($wono === '' || $kodeGdg === '') {
                    $errors[] = array(
                        'row'     => $excelRow,
                        'docno'   => '',
                        'message' => 'NO.BUKTI kosong: isi NO.WO dan KODE GDG agar nomor dokumen dapat dibuat otomatis.',
                    );
                    continue;
                }
                $docKey = 'AUTO|' . $wono . '|' . $tanggal . '|' . $kodeGdg;
            } else {
                $docKey = 'DOC|' . $docnoRaw;
            }

            $headerBag = array(
                'docno'             => $docnoRaw,
                'docdate'           => $tanggal,
                'woeno'             => strtoupper($cell('woeno')),
                'wono'              => $wono,
                'bomno'             => strtoupper($cell('bomno')),
                'idbarang_jadi'     => strtoupper($cell('idbarang_jadi')),
                'nmbarang_jadi'     => strtoupper($cell('nmbarang_jadi')),
                'buildfor'          => $this->mrImportParseAmount($cell('buildfor')),
                'kode_gdg'          => $kodeGdg,
                'bagian'            => strtoupper($cell('bagian')),
                'batchno'           => strtoupper($cell('batchno')),
                'keterangan_header' => strtoupper($cell('keterangan_header')),
            );

            $rowIssues = array();
            if ($tanggal === '') {
                $rowIssues[] = 'TANGGAL tidak valid, gunakan format DD/MM/YYYY dan tanggal harus ada pada kalender.';
            }
            if ($kodeBahan === '' && $jenis === 'MATERIAL') {
                $rowIssues[] = 'KODE BAHAN wajib diisi untuk baris MATERIAL.';
            }
            if ($qtyRaw === '') {
                $rowIssues[] = 'QTY wajib diisi.';
            } elseif ($qty <= 0) {
                $rowIssues[] = 'QTY harus lebih besar dari 0.';
            }
            if (!$this->mrImportJenisValid($jenis)) {
                $rowIssues[] = 'JENIS "' . $jenis . '" tidak dikenal (MATERIAL / COST / WIP).';
            }

            if (!isset($docs[$docKey])) {
                $docs[$docKey] = array_merge($headerBag, array(
                    'auto'       => ($docnoRaw === ''),
                    'source_row' => $excelRow,
                    'details'    => array(),
                ));
            } else {
                foreach (array('docdate', 'woeno', 'wono', 'bomno', 'idbarang_jadi', 'kode_gdg', 'bagian', 'batchno') as $f) {
                    if ((string) $docs[$docKey][$f] !== (string) $headerBag[$f]) {
                        $rowIssues[] = 'Isian ' . $this->mrImportFieldLabel($f) . ' berbeda dengan baris sebelumnya untuk dokumen yang sama.';
                        break;
                    }
                }
                if (abs((float) $docs[$docKey]['buildfor'] - (float) $headerBag['buildfor']) > 0.005) {
                    $rowIssues[] = 'BUILD FOR berbeda dengan baris sebelumnya untuk dokumen yang sama.';
                }

                if ($docs[$docKey]['nmbarang_jadi'] === '' && $headerBag['nmbarang_jadi'] !== '') {
                    $docs[$docKey]['nmbarang_jadi'] = $headerBag['nmbarang_jadi'];
                }
                if ($docs[$docKey]['keterangan_header'] === '' && $headerBag['keterangan_header'] !== '') {
                    $docs[$docKey]['keterangan_header'] = $headerBag['keterangan_header'];
                }
                if ($docs[$docKey]['bagian'] === '' && $headerBag['bagian'] !== '') {
                    $docs[$docKey]['bagian'] = $headerBag['bagian'];
                }
            }

            $docnoForMsg = $docnoRaw !== '' ? $docnoRaw : '(otomatis ' . $wono . ')';

            if (!empty($rowIssues)) {
                foreach ($rowIssues as $msg) {
                    $docIssues[$docKey][] = array('row' => $excelRow, 'message' => $msg, 'docno' => $docnoForMsg);
                }
                continue;
            }

            $docs[$docKey]['details'][] = array(
                'row'            => $excelRow,
                'doctype_detail' => $jenis,
                'idbarang'       => strtoupper($kodeBahan),
                'nmbarang'       => strtoupper($cell('nmbarang')),
                'unit'           => strtoupper($cell('unit')),
                'qty'            => round($qty, 6),
                'batch'          => $this->mrImportNormalizeBatch($cell('batch')),
                'description'    => strtoupper($cell('keterangan')),
            );
        }


        if (empty($docs) && empty($errors)) {
            $errors[] = array('row' => $headerIndex + 2, 'docno' => '', 'message' => 'Tidak ada baris data pada file.');
        }

        // Dokumen yang salah satu barisnya tidak lolos validasi struktural
        // dilewati seluruhnya agar tidak masuk staging dalam keadaan tidak
        // lengkap. Alasan ditampilkan pada panel "Dokumen Dilewati".
        $skipped = array();
        foreach ($docIssues as $docKey => $issues) {
            unset($docs[$docKey]);

            $alasan = array();
            foreach ($issues as $issue) {
                $alasan[$issue['message']] = ($alasan[$issue['message']] ?? 0) + 1;
            }

            $teks = array();
            foreach ($alasan as $pesan => $jml) {
                $teks[] = $jml > 1 ? $pesan . ' (' . $jml . ' baris)' : $pesan;
            }

            $skipped[] = array(
                'docno'   => $issues[0]['docno'] ?? '',
                'row'     => $issues[0]['row'] ?? '',
                'rows'    => count($issues),
                'message' => implode(' | ', $teks),
            );
        }

        usort($skipped, static function ($a, $b) {
            return ((int) ($a['row'] ?: 0)) <=> ((int) ($b['row'] ?: 0));
        });

        return array('docs' => $docs, 'errors' => $errors, 'skipped' => $skipped);
    }

    /**
     * Lengkapi nomor dokumen: NO.BUKTI kosong -> dibuat otomatis mengikuti
     * pola form input Material Release (prefix/ym/suffix + nomor urut).
     */
    private function mrImportAssignNumbers(array $docs): array
    {
        $prefix = 'PMR';

        try {
            $konf = $this->db->table('sc_mst.konfigurasi_umum')->select('materialrelease')->get()->getRowArray();
            if (!empty($konf['materialrelease'])) {
                $prefix = trim((string) $konf['materialrelease']);
            }
        } catch (\Throwable $e) {
            $prefix = 'PMR';
        }
        if ($prefix === '') {
            $prefix = 'PMR';
        }

        $logindate = $this->mrImportLoginDate();
        $out       = array();
        $used      = array();

        foreach ($docs as $key => $doc) {
            $docno = trim((string) ($doc['docno'] ?? ''));

            if ($docno === '') {
                $tanggal = trim((string) ($doc['docdate'] ?? ''));
                $ym      = date('ym', strtotime($tanggal !== '' ? $tanggal : $logindate));
                $cabang  = $this->mrImportResolveCabang($doc);
                $docno   = $this->mrImportNextDocno($prefix, $ym, $cabang, $used);
            }

            $docno = strtoupper($docno);

            if (isset($out[$docno])) {
                // Dua dokumen berbeda menghasilkan nomor sama: beri nomor baru.
                $ym    = date('ym', strtotime($doc['docdate'] !== '' ? $doc['docdate'] : $logindate));
                $docno = $this->mrImportNextDocno($prefix, $ym, $this->mrImportResolveCabang($doc), $used);
            }

            $used[$docno]       = true;
            $doc['docno']       = $docno;
            $out[$docno]        = $doc;
        }

        return $out;
    }

    /** Cabang WO/WOE untuk membentuk suffix nomor dokumen. */
    private function mrImportResolveCabang(array $doc): string
    {
        $cabang = '';

        try {
            $woeno = trim((string) ($doc['woeno'] ?? ''));
            $wono  = trim((string) ($doc['wono'] ?? ''));
            $bomno = trim((string) ($doc['bomno'] ?? ''));

            if ($woeno !== '') {
                $row = $this->db->query(
                    "SELECT BTRIM(COALESCE(cabang, '')) AS cabang FROM sc_trx.woe WHERE BTRIM(docno) = ? LIMIT 1",
                    array($woeno)
                )->getRowArray();
                if (!empty($row['cabang'])) {
                    $cabang = trim((string) $row['cabang']);
                }
            }

            if ($cabang === '' && $wono !== '' && $bomno !== '') {
                $row = $this->db->query(
                    "SELECT BTRIM(COALESCE(cabang, '')) AS cabang
                       FROM sc_trx.workingorder_bom_mst
                      WHERE BTRIM(COALESCE(docref, '')) = ? AND BTRIM(docno) = ?
                      ORDER BY docdate DESC LIMIT 1",
                    array($wono, $bomno)
                )->getRowArray();
                if (!empty($row['cabang'])) {
                    $cabang = trim((string) $row['cabang']);
                }
            }

            if ($cabang === '' && $wono !== '') {
                $row = $this->db->query(
                    "SELECT BTRIM(COALESCE(cabang, '')) AS cabang FROM sc_trx.workingorder_mst WHERE BTRIM(docno) = ? LIMIT 1",
                    array($wono)
                )->getRowArray();
                if (!empty($row['cabang'])) {
                    $cabang = trim((string) $row['cabang']);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'mrImportResolveCabang gagal: {pesan}', array('pesan' => $e->getMessage()));
        }

        return $cabang;
    }


    /** Suffix nomor dokumen berdasarkan cabang (PT / PA / PB). */
    private function mrImportSuffixCabang(string $cabang): string
    {
        $cabang = trim($cabang);
        if ($cabang === '') {
            return '';
        }

        $nmbranch = '';

        try {
            $row = $this->db->query(
                "SELECT BTRIM(COALESCE(nmbranch, '')) AS nmbranch FROM sc_mst.branchjob WHERE BTRIM(idbranch) = ? LIMIT 1",
                array($cabang)
            )->getRowArray();
            if (!empty($row['nmbranch'])) {
                $nmbranch = trim((string) $row['nmbranch']);
            }
        } catch (\Throwable $e) {
            $nmbranch = '';
        }

        $key = strtoupper(preg_replace('/[^A-Z0-9]/', '', $nmbranch));
        $map = array(
            'PTJATIMTAMANSTEELMFG' => 'PT',
            'PT'                   => 'PT',
            'PLANTI'               => 'PA',
            'PLANT1'               => 'PA',
            'PLANTII'              => 'PB',
            'PLANT2'               => 'PB',
        );

        return $map[$key] ?? '';
    }

    /** Apakah nomor dokumen sudah dipakai (transaksi / draft / staging). */
    private function mrImportDocnoExists(string $docno): bool
    {
        $docno = trim($docno);
        if ($docno === '') {
            return true;
        }

        try {
            $row = $this->db->query(
                "SELECT 1 AS ada
                   FROM (
                        SELECT docno FROM sc_trx.materialrelease_mst WHERE BTRIM(docno) = ?
                        UNION ALL
                        SELECT docno FROM sc_tmp.materialrelease_mst WHERE BTRIM(docno) = ?
                        UNION ALL
                        SELECT docno FROM sc_im.materialrelease_mst_imp WHERE BTRIM(docno) = ?
                   ) x LIMIT 1",
                array($docno, $docno, $docno)
            )->getRowArray();

            return !empty($row);
        } catch (\Throwable $e) {
            // Tabel staging mungkin belum ada: cukup cek transaksi.
            try {
                $row = $this->db->query(
                    "SELECT 1 AS ada FROM sc_trx.materialrelease_mst WHERE BTRIM(docno) = ? LIMIT 1",
                    array($docno)
                )->getRowArray();

                return !empty($row);
            } catch (\Throwable $e2) {
                return false;
            }
        }
    }

    /** Nomor dokumen berikutnya untuk prefix / bulan / suffix tertentu. */
    private function mrImportNextDocno(string $prefix, string $ym, string $cabang, array $used): string
    {
        $suffix = $this->mrImportSuffixCabang($cabang);
        $like   = $prefix . '/' . $ym . '/' . $suffix;

        $next = 1;

        try {
            $row = $this->db->query(
                "SELECT BTRIM(docno) AS docno
                   FROM sc_trx.materialrelease_mst
                  WHERE BTRIM(docno) LIKE ?
                  ORDER BY BTRIM(docno) DESC
                  LIMIT 1",
                array($like . '%')
            )->getRowArray();

            if (!empty($row['docno']) && preg_match('/(\d+)$/', trim((string) $row['docno']), $m)) {
                $next = ((int) $m[1]) + 1;
            }
        } catch (\Throwable $e) {
            $next = 1;
        }

        $candidate = $like . str_pad((string) $next, 4, '0', STR_PAD_LEFT);

        while (isset($used[$candidate]) || $this->mrImportDocnoExists($candidate)) {
            $next++;
            $candidate = $like . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }


    /* ===== HELPER STAGING IMPORT MATERIAL RELEASE ===== */

    /** Tulis hasil parsing ke staging import (header + detail). */
    private function mrImportWriteStaging(array $docs, string $nama, string $now): void
    {
        $db = $this->db;

        $headerRows = array();
        $detailRows = array();

        foreach ($docs as $doc) {
            $headerRows[] = array(
                'docno'         => $doc['docno'],
                'doctype'       => 'materialrelease',
                'cabang'        => (string) ($doc['cabang'] ?? ''),
                'pemohon'       => strtoupper($nama),
                'docdate'       => (string) ($doc['docdate'] ?? ''),
                'idlocation'    => (string) ($doc['kode_gdg'] ?? ($doc['idlocation'] ?? '')),
                'nmlocation'    => (string) ($doc['nmlocation'] ?? ''),
                'woeno'         => (string) ($doc['woeno'] ?? ''),
                'wono'          => (string) ($doc['wono'] ?? ''),
                'bomno'         => (string) ($doc['bomno'] ?? ''),
                'idbarang_jadi' => (string) ($doc['idbarang_jadi'] ?? ''),
                'nmbarang_jadi' => (string) ($doc['nmbarang_jadi'] ?? ''),
                'buildfor'      => (float) ($doc['buildfor'] ?? 0),
                'buildunit'     => (string) ($doc['buildunit'] ?? ''),
                'batchno'       => (string) ($doc['batchno'] ?? ''),
                'bagian'        => (string) ($doc['bagian'] ?? ''),
                'keterangan'    => (string) ($doc['keterangan_header'] ?? ''),
                'status'        => 'E',
                'total_item'    => count($doc['details']),
                'source_row'    => (int) ($doc['source_row'] ?? 0),
                'inputby'       => $nama,
                'inputdate'     => $now,
                'updateby'      => $nama,
                'updatedate'    => $now,
            );

            $line = 0;
            foreach ($doc['details'] as $dtl) {
                $line++;
                $detailRows[] = array(
                    'docno'          => $doc['docno'],
                    'idurut_view'    => $line,
                    'source_row'     => (int) ($dtl['row'] ?? 0),
                    'idbarang'       => (string) ($dtl['idbarang'] ?? ''),
                    'nmbarang'       => (string) ($dtl['nmbarang'] ?? ''),
                    'unit'           => (string) ($dtl['unit'] ?? ''),
                    'qty'            => (float) ($dtl['qty'] ?? 0),
                    'spec'           => (string) ($dtl['batch'] ?? ''),
                    'description'    => (string) ($dtl['description'] ?? ''),
                    'issub'          => 'F',
                    'doctype_detail' => (string) ($dtl['doctype_detail'] ?? 'MATERIAL'),
                    'idbarang_bom'   => (string) ($dtl['idbarang'] ?? ''),
                    'status'         => 'E',
                    'harga'          => 0,
                    'inputby'        => $nama,
                    'inputdate'      => $now,
                    'iduniq'         => hash('sha256', 'MRIMPORT|' . $doc['docno'] . '|' . $line . '|' . $nama . '|' . $now),
                );
            }
        }

        foreach (array_chunk($headerRows, 100) as $chunk) {
            $db->table('sc_im.materialrelease_mst_imp')->insertBatch($chunk);
        }

        foreach (array_chunk($detailRows, 200) as $chunk) {
            $db->table('sc_im.materialrelease_dtl_imp')->insertBatch($chunk);
        }
    }

    /** Bersihkan seluruh staging import Material Release. */
    private function mrImportPurgeAllStaging(): void
    {
        $this->db->query('DELETE FROM sc_im.materialrelease_dtl_imp');
        $this->db->query('DELETE FROM sc_im.materialrelease_mst_imp');
    }

    /** Hapus staging (detail lalu header) untuk daftar nomor dokumen. */
    private function mrImportDeleteStaging(array $docnos): void
    {
        $docnos = array_values(array_unique(array_filter(
            array_map(static function ($d) { return trim((string) $d); }, $docnos),
            static function ($d) { return $d !== ''; }
        )));

        if (empty($docnos)) {
            return;
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));

        $this->db->query("DELETE FROM sc_im.materialrelease_dtl_imp WHERE BTRIM(docno) IN ($in)", $docnos);
        $this->db->query("DELETE FROM sc_im.materialrelease_mst_imp WHERE BTRIM(docno) IN ($in)", $docnos);
    }


    /** Ambil data staging import milik batch terakhir (header + detail). */
    private function mrImportLoadStaging(string $nama): array
    {
        $batch  = $this->mrImportBatch();
        $docnos = isset($batch['docs']) && is_array($batch['docs'])
            ? array_values(array_filter(array_map(static function ($d) { return trim((string) $d); }, $batch['docs'])))
            : array();

        if (empty($docnos)) {
            return array('headers' => array(), 'details' => array());
        }

        $in = implode(',', array_fill(0, count($docnos), '?'));

        $headers = $this->db->query(
            "SELECT BTRIM(docno)                    AS docno,
                    BTRIM(COALESCE(doctype, ''))   AS doctype,
                    BTRIM(COALESCE(cabang, ''))    AS cabang,
                    BTRIM(COALESCE(pemohon, ''))   AS pemohon,
                    BTRIM(COALESCE(docdate, ''))   AS docdate,
                    BTRIM(COALESCE(idlocation, '')) AS idlocation,
                    BTRIM(COALESCE(nmlocation, '')) AS nmlocation,
                    BTRIM(COALESCE(woeno, ''))     AS woeno,
                    BTRIM(COALESCE(wono, ''))      AS wono,
                    BTRIM(COALESCE(bomno, ''))     AS bomno,
                    BTRIM(COALESCE(idbarang_jadi, '')) AS idbarang_jadi,
                    COALESCE(nmbarang_jadi, '')    AS nmbarang_jadi,
                    COALESCE(buildfor, 0)          AS buildfor,
                    BTRIM(COALESCE(buildunit, '')) AS buildunit,
                    BTRIM(COALESCE(batchno, ''))   AS batchno,
                    BTRIM(COALESCE(bagian, ''))    AS bagian,
                    COALESCE(keterangan, '')       AS keterangan,
                    BTRIM(COALESCE(status, ''))    AS status,
                    COALESCE(total_item, 0)        AS total_item,
                    COALESCE(source_row, 0)        AS source_row
               FROM sc_im.materialrelease_mst_imp
              WHERE BTRIM(docno) IN ($in)
                AND COALESCE(inputby, '') = ?
              ORDER BY docno",
            array_merge($docnos, array($nama))
        )->getResultArray();

        $details = $this->db->query(
            "SELECT BTRIM(docno)                    AS docno,
                    COALESCE(idurut_view, 0)       AS idurut_view,
                    COALESCE(source_row, 0)        AS source_row,
                    BTRIM(COALESCE(idbarang, ''))  AS idbarang,
                    COALESCE(nmbarang, '')         AS nmbarang,
                    BTRIM(COALESCE(unit, ''))      AS unit,
                    BTRIM(COALESCE(doctype_detail, 'MATERIAL')) AS doctype_detail,
                    COALESCE(qty, 0)               AS qty,
                    BTRIM(COALESCE(spec, ''))      AS spec,
                    COALESCE(description, '')      AS description,
                    COALESCE(harga, 0)             AS harga,
                    BTRIM(COALESCE(iduniq, ''))    AS iduniq
               FROM sc_im.materialrelease_dtl_imp
              WHERE BTRIM(docno) IN ($in)
                AND COALESCE(inputby, '') = ?
              ORDER BY docno, COALESCE(idurut_view, 0), id",
            array_merge($docnos, array($nama))
        )->getResultArray();

        return array('headers' => $headers, 'details' => $details);
    }

    /** Nomor dokumen yang sudah ada pada transaksi Material Release final. */
    private function mrImportExistingDocnos(array $docnos): array
    {
        $docnos = array_values(array_unique(array_filter(
            array_map(static function ($d) { return trim((string) $d); }, $docnos),
            static function ($d) { return $d !== ''; }
        )));

        if (empty($docnos)) {
            return array();
        }

        $in   = implode(',', array_fill(0, count($docnos), '?'));
        $bind = array_merge($docnos, $docnos);

        $rows = $this->db->query(
            "SELECT DISTINCT BTRIM(docno) AS docno FROM (
                 SELECT docno FROM sc_trx.materialrelease_mst WHERE BTRIM(docno) IN ($in)
                 UNION
                 SELECT docno FROM sc_trx.materialrelease_dtl WHERE BTRIM(docno) IN ($in)
             ) x",
            $bind
        )->getResultArray();

        $out = array();
        foreach ($rows as $row) {
            $docno = trim((string) ($row['docno'] ?? ''));
            if ($docno !== '') {
                $out[] = $docno;
            }
        }

        return $out;
    }


    /* ===== HELPER MASTER IMPORT MATERIAL RELEASE ===== */

    private function mrImportCodes(array $values): array
    {
        return array_values(array_unique(array_filter(array_map(static function ($v) {
            return trim((string) $v);
        }, $values), static function ($v) {
            return $v !== '';
        })));
    }

    /** Master gudang: idlocation => [idlocation, nmlocation, idbranchjob]. */
    private function mrImportLoadLocations(array $codes): array
    {
        $codes = $this->mrImportCodes($codes);
        if (empty($codes)) {
            return array();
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

        $map = array();
        foreach ($rows as $row) {
            $id = trim((string) $row['idlocation']);
            if ($id !== '') {
                $map[$id] = array(
                    'idlocation'  => $id,
                    'nmlocation'  => trim((string) $row['nmlocation']),
                    'idbranchjob' => trim((string) $row['idbranchjob']),
                );
            }
        }

        return $map;
    }

    /** Master cabang: idbranch => nmbranch. */
    private function mrImportLoadBranches(array $codes): array
    {
        $codes = $this->mrImportCodes($codes);
        if (empty($codes)) {
            return array();
        }

        $in   = implode(',', array_fill(0, count($codes), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(idbranch)               AS idbranch,
                    BTRIM(COALESCE(nmbranch, '')) AS nmbranch
               FROM sc_mst.branchjob
              WHERE BTRIM(idbranch) IN ($in)",
            $codes
        )->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $id = trim((string) $row['idbranch']);
            if ($id !== '') {
                $map[$id] = trim((string) $row['nmbranch']);
            }
        }

        return $map;
    }

    /**
     * Seluruh cabang: idbranch => nmbranch.
     * Dipakai kroscek Material Release karena cabang dokumen diturunkan dari
     * WO / WOE (bukan dari isian file), sehingga tidak bisa di-preload per kode.
     */
    private function mrImportLoadAllBranches(): array
    {
        $rows = $this->db->query(
            "SELECT BTRIM(idbranch)               AS idbranch,
                    BTRIM(COALESCE(nmbranch, '')) AS nmbranch
               FROM sc_mst.branchjob"
        )->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $id = trim((string) $row['idbranch']);
            if ($id !== '') {
                $map[$id] = trim((string) $row['nmbranch']);
            }
        }

        return $map;
    }

    /** Master barang: idbarang => [nmbarang, unit, ppersediaan]. */
    private function mrImportLoadItems(array $codes): array
    {
        $codes = $this->mrImportCodes($codes);
        if (empty($codes)) {
            return array();
        }

        $in   = implode(',', array_fill(0, count($codes), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(idbarang)                 AS idbarang,
                    BTRIM(COALESCE(nmbarang, ''))    AS nmbarang,
                    BTRIM(COALESCE(unit, ''))        AS unit,
                    BTRIM(COALESCE(ppersediaan, '')) AS ppersediaan
               FROM sc_mst.mbarang
              WHERE BTRIM(idbarang) IN ($in)",
            $codes
        )->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $id = trim((string) $row['idbarang']);
            if ($id !== '') {
                $map[$id] = array(
                    'idbarang'    => $id,
                    'nmbarang'    => trim((string) $row['nmbarang']),
                    'unit'        => trim((string) $row['unit']),
                    'ppersediaan' => trim((string) $row['ppersediaan']),
                );
            }
        }

        return $map;
    }

    /**
     * Satuan yang terdaftar per barang (sc_mst.mbarang_unit).
     * Hasil: item => [units => [UNIT => true], default => UNIT].
     */
    private function mrImportLoadItemUnits(array $codes): array
    {
        $codes = $this->mrImportCodes($codes);
        if (empty($codes)) {
            return array();
        }

        $map = array();

        try {
            $in   = implode(',', array_fill(0, count($codes), '?'));
            $rows = $this->db->query(
                "SELECT BTRIM(idbarang)              AS idbarang,
                        BTRIM(idunit)                AS idunit,
                        BTRIM(COALESCE(cdefault, '')) AS cdefault
                   FROM sc_mst.mbarang_unit
                  WHERE BTRIM(idbarang) IN ($in)",
                $codes
            )->getResultArray();

            foreach ($rows as $row) {
                $id   = trim((string) $row['idbarang']);
                $unit = strtoupper(trim((string) $row['idunit']));
                if ($id === '' || $unit === '') {
                    continue;
                }

                if (!isset($map[$id])) {
                    $map[$id] = array('units' => array(), 'default' => '');
                }

                $map[$id]['units'][$unit] = true;
                if (strtoupper(trim((string) $row['cdefault'])) === 'YES' && $map[$id]['default'] === '') {
                    $map[$id]['default'] = $unit;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'mrImportLoadItemUnits gagal: {pesan}', array('pesan' => $e->getMessage()));
        }

        return $map;
    }

    /** Status & cabang WO: wono => [status, cabang]. */
    private function mrImportLoadWoInfo(array $wonos): array
    {
        $wonos = $this->mrImportCodes($wonos);
        if (empty($wonos)) {
            return array();
        }

        $in   = implode(',', array_fill(0, count($wonos), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(docno)                 AS docno,
                    BTRIM(COALESCE(status, ''))  AS status,
                    BTRIM(COALESCE(cabang, ''))  AS cabang
               FROM sc_trx.workingorder_mst
              WHERE BTRIM(docno) IN ($in)",
            $wonos
        )->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $id = trim((string) $row['docno']);
            if ($id !== '') {
                $map[$id] = array(
                    'status' => strtoupper(trim((string) $row['status'])),
                    'cabang' => trim((string) $row['cabang']),
                );
            }
        }

        return $map;
    }

    /**
     * BOM WO: key "wono|bomno" => [idbarang_jadi, buildfor, buildunit,
     * cabang, status].
     */
    private function mrImportLoadBomMst(array $wonos): array
    {
        $wonos = $this->mrImportCodes($wonos);
        if (empty($wonos)) {
            return array();
        }

        $in   = implode(',', array_fill(0, count($wonos), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(COALESCE(docref, ''))    AS docref,
                    BTRIM(docno)                   AS docno,
                    BTRIM(COALESCE(idbarang_jadi, '')) AS idbarang_jadi,
                    COALESCE(buildfor, 0)          AS buildfor,
                    BTRIM(COALESCE(buildunit, '')) AS buildunit,
                    BTRIM(COALESCE(cabang, ''))    AS cabang,
                    BTRIM(COALESCE(status, ''))    AS status
               FROM sc_trx.workingorder_bom_mst
              WHERE BTRIM(COALESCE(docref, '')) IN ($in)",
            $wonos
        )->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $wono = trim((string) $row['docref']);
            $bom  = trim((string) $row['docno']);
            if ($wono === '' || $bom === '') {
                continue;
            }
            $map[$wono . '|' . $bom] = array(
                'idbarang_jadi' => trim((string) $row['idbarang_jadi']),
                'buildfor'      => (float) $row['buildfor'],
                'buildunit'     => trim((string) $row['buildunit']),
                'cabang'        => trim((string) $row['cabang']),
                'status'        => strtoupper(trim((string) $row['status'])),
            );
        }

        return $map;
    }

    /** QTY BOM material per WO: wono => [idbarang => qty]. */
    private function mrImportLoadBomDtl(array $wonos): array
    {
        $wonos = $this->mrImportCodes($wonos);
        if (empty($wonos)) {
            return array();
        }

        $in   = implode(',', array_fill(0, count($wonos), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(docref)              AS docref,
                    BTRIM(idbarang)            AS idbarang,
                    COALESCE(SUM(qty), 0)      AS qty
               FROM sc_trx.workingorder_bom_dtl
              WHERE BTRIM(docref) IN ($in)
                AND UPPER(BTRIM(COALESCE(doctype_detail, 'MATERIAL'))) = 'MATERIAL'
              GROUP BY 1, 2",
            $wonos
        )->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $wono = trim((string) $row['docref']);
            $idb  = trim((string) $row['idbarang']);
            if ($wono === '' || $idb === '') {
                continue;
            }
            if (!isset($map[$wono])) {
                $map[$wono] = array();
            }
            $map[$wono][$idb] = (float) $row['qty'];
        }

        return $map;
    }



    /** WOE: docno => [status, wono, bomno, idbarang_jadi, buildfor, bagian, cabang]. */
    private function mrImportLoadWoe(array $docnos): array
    {
        $docnos = $this->mrImportCodes($docnos);
        if (empty($docnos)) {
            return array();
        }

        $in   = implode(',', array_fill(0, count($docnos), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(docno)                     AS docno,
                    BTRIM(COALESCE(status, ''))      AS status,
                    BTRIM(COALESCE(wono, ''))        AS wono,
                    BTRIM(COALESCE(bomno, ''))       AS bomno,
                    BTRIM(COALESCE(idbarang_jadi, '')) AS idbarang_jadi,
                    COALESCE(buildfor, 0)            AS buildfor,
                    BTRIM(COALESCE(bagian, ''))      AS bagian,
                    BTRIM(COALESCE(cabang, ''))      AS cabang
               FROM sc_trx.woe
              WHERE BTRIM(docno) IN ($in)",
            $docnos
        )->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $id = trim((string) $row['docno']);
            if ($id !== '') {
                $map[$id] = array(
                    'status'        => strtoupper(trim((string) $row['status'])),
                    'wono'          => trim((string) $row['wono']),
                    'bomno'         => trim((string) $row['bomno']),
                    'idbarang_jadi' => trim((string) $row['idbarang_jadi']),
                    'buildfor'      => (float) $row['buildfor'],
                    'bagian'        => trim((string) $row['bagian']),
                    'cabang'        => trim((string) $row['cabang']),
                );
            }
        }

        return $map;
    }

    /**
     * Qty material yang sudah dirilis (MR final non-cancel) per WO:
     * wono => [idbarang => qty].
     */
    private function mrImportReleasedQty(array $wonos): array
    {
        $wonos = $this->mrImportCodes($wonos);
        if (empty($wonos)) {
            return array();
        }

        $in   = implode(',', array_fill(0, count($wonos), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(h.wono)              AS wono,
                    BTRIM(d.idbarang)          AS idbarang,
                    COALESCE(SUM(d.qty), 0)    AS qty
               FROM sc_trx.materialrelease_dtl d
               JOIN sc_trx.materialrelease_mst h
                 ON BTRIM(h.docno) = BTRIM(d.docno)
              WHERE BTRIM(COALESCE(h.wono, '')) IN ($in)
                AND UPPER(BTRIM(COALESCE(h.status, ''))) NOT IN ('C', 'D')
                AND UPPER(BTRIM(COALESCE(d.doctype_detail, 'MATERIAL'))) = 'MATERIAL'
              GROUP BY 1, 2",
            $wonos
        )->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $wono = trim((string) $row['wono']);
            $idb  = trim((string) $row['idbarang']);
            if ($wono === '' || $idb === '') {
                continue;
            }
            if (!isset($map[$wono])) {
                $map[$wono] = array();
            }
            $map[$wono][$idb] = (float) $row['qty'];
        }

        return $map;
    }


    /**
     * Booking qty pada draft Material Release aktif (status E/I) per
     * gudang + barang + batch, plus daftar docnotmp (draft edit) supaya
     * pergerakan dokumen lama tidak dihitung dobel.
     */
    private function mrImportDraftBookings(array $locations): array
    {
        $locations = $this->mrImportCodes($locations);
        if (empty($locations)) {
            return array('rows' => array(), 'edit' => array());
        }

        $in   = implode(',', array_fill(0, count($locations), '?'));
        $rows = $this->db->query(
            "SELECT BTRIM(h.idlocation)                   AS idlocation,
                    BTRIM(d.idbarang)                     AS idbarang,
                    UPPER(BTRIM(COALESCE(d.spec, '')))    AS batch,
                    COALESCE(SUM(d.qty), 0)               AS qty,
                    h.docdate                             AS docdate,
                    BTRIM(COALESCE(h.docnotmp, ''))       AS docnotmp
               FROM sc_tmp.materialrelease_dtl d
               JOIN sc_tmp.materialrelease_mst h
                 ON BTRIM(h.docno) = BTRIM(d.docno)
              WHERE UPPER(BTRIM(COALESCE(h.status, ''))) IN ('E', 'I')
                AND BTRIM(COALESCE(h.idlocation, '')) IN ($in)
              GROUP BY 1, 2, 3, h.docdate, 6",
            $locations
        )->getResultArray();

        $list = array();
        $edit = array();

        foreach ($rows as $row) {
            $loc   = trim((string) $row['idlocation']);
            $item  = trim((string) $row['idbarang']);
            $batch = strtoupper(trim((string) $row['batch']));
            $qty   = (float) $row['qty'];
            $date  = $this->mrImportDbDate((string) ($row['docdate'] ?? ''));
            $dtnp  = trim((string) $row['docnotmp']);

            if ($dtnp !== '') {
                $edit[$dtnp] = true;
            }

            if ($loc === '' || $item === '' || $qty == 0.0) {
                continue;
            }

            $list[] = array(
                'idlocation' => $loc,
                'idbarang'   => $item,
                'batch'      => $batch,
                'qty'        => $qty,
                'date'       => $date,
            );
        }

        return array('rows' => $list, 'edit' => $edit);
    }

    /**
     * Saldo stok gudang per barang + batch s/d tanggal dokumen.
     * Hasil: [loc|Y-m-d][item|BATCH] = qty.
     */
    private function mrImportStockMap(array $pairs, array $editDocnos): array
    {
        $cache = array();

        foreach ($pairs as $pair) {
            $loc  = trim((string) ($pair['loc'] ?? ''));
            $date = trim((string) ($pair['date'] ?? ''));

            if ($loc === '' || $date === '') {
                continue;
            }

            $key = $loc . '|' . $date;
            if (isset($cache[$key])) {
                continue;
            }

            $params   = array($loc, $date);
            $whereDoc = '';

            if (!empty($editDocnos)) {
                $edits    = array_values($editDocnos);
                $in       = implode(',', array_fill(0, count($edits), '?'));
                $whereDoc = " AND BTRIM(COALESCE(docno, '')) NOT IN ($in)";
                $params   = array_merge($params, $edits);
            }

            $rows = $this->db->query(
                "SELECT BTRIM(idbarang)                    AS idbarang,
                        UPPER(BTRIM(COALESCE(batch, '')))  AS batch,
                        COALESCE(SUM(COALESCE(qty_in, 0) - COALESCE(qty_out, 0)), 0) AS stock
                   FROM sc_trx.stkblc
                  WHERE BTRIM(idlocation) = ?
                    AND COALESCE(grouptype, 'STOCK') = 'STOCK'
                    AND docdate <= ?$whereDoc
                  GROUP BY 1, 2",
                $params
            )->getResultArray();

            $map = array();
            foreach ($rows as $row) {
                $idb   = trim((string) $row['idbarang']);
                $batch = strtoupper(trim((string) $row['batch']));
                if ($idb === '') {
                    continue;
                }
                $map[$idb . '|' . $batch] = (float) $row['stock'];
            }

            $cache[$key] = $map;
        }

        return $cache;
    }


    /**
     * Kroscek staging Material Release terhadap transaksi final:
     * WO / BOM / barang jadi / build for, master gudang / bagian / barang /
     * satuan, duplikat nomor dokumen, periode tutup, stok gudang + batch +
     * tanggal, dan ketersediaan HPP.
     */
    private function mrImportCrosscheck(array $headers, array $details): array
    {
        if (empty($headers)) {
            return array('docs' => array(), 'errors' => array(), 'ok' => false);
        }

        $errors = array();

        $detailsByDoc = array();
        $docnos       = array();
        $locations    = array();
        $items        = array();
        $wonos        = array();
        $bomnos       = array();
        $woenos       = array();
        $cabangs      = array();

        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }
            $docnos[$docno] = $docno;

            $wono = trim((string) ($header['wono'] ?? ''));
            if ($wono !== '') $wonos[$wono] = $wono;

            $bomno = trim((string) ($header['bomno'] ?? ''));
            if ($bomno !== '') $bomnos[$bomno] = $bomno;

            $woeno = trim((string) ($header['woeno'] ?? ''));
            if ($woeno !== '') $woenos[$woeno] = $woeno;

            $cabang = trim((string) ($header['cabang'] ?? ''));
            if ($cabang !== '') $cabangs[$cabang] = $cabang;

            $loc = trim((string) ($header['idlocation'] ?? ''));
            if ($loc !== '') $locations[$loc] = $loc;

            $bgJadi = trim((string) ($header['idbarang_jadi'] ?? ''));
            if ($bgJadi !== '') $items[$bgJadi] = $bgJadi;
        }

        foreach ($details as $detail) {
            $docno = trim((string) ($detail['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }
            $detailsByDoc[$docno][] = $detail;

            $idb = trim((string) ($detail['idbarang'] ?? ''));
            if ($idb !== '') $items[$idb] = $idb;
        }

        $locMap      = $this->mrImportLoadLocations(array_values($locations));
        $branchMap   = $this->mrImportLoadAllBranches();
        $itemMap     = $this->mrImportLoadItems(array_values($items));
        $unitMap     = $this->mrImportLoadItemUnits(array_values($items));
        $woMap       = $this->mrImportLoadWoInfo(array_values($wonos));
        $bomMap      = $this->mrImportLoadBomMst(array_values($wonos));
        $bomDtl      = $this->mrImportLoadBomDtl(array_values($wonos));
        $woeMap      = $this->mrImportLoadWoe(array_values($woenos));
        $releasedMap = $this->mrImportReleasedQty(array_values($wonos));
        $bookings    = $this->mrImportDraftBookings(array_values($locations));
        $existMap    = array_fill_keys($this->mrImportExistingDocnos(array_values($docnos)), true);

        $konfProduksi = '';
        try {
            $konf = $this->db->table('sc_mst.konfigurasi_umum')->select('pproduksi')->get()->getRowArray();
            $konfProduksi = trim((string) ($konf['pproduksi'] ?? ''));
        } catch (\Throwable $e) {
            $konfProduksi = '';
        }

        $journalOk = false;
        try {
            $rowJ = $this->db->query(
                "SELECT 1 AS ada FROM sc_mst.journal_type WHERE BTRIM(journal_type) = 'WOISSU' LIMIT 1"
            )->getRowArray();
            $journalOk = !empty($rowJ);
        } catch (\Throwable $e) {
            $journalOk = false;
        }

        $closedCache = array();
        $hppCache    = array();
        $docs        = array();
        $demand      = array();
        $demandDocs  = array();
        $demandItem     = array();
        $demandItemDocs = array();


        $logindate = $this->mrImportLoginDate();

        foreach ($headers as $header) {
            $docno = trim((string) ($header['docno'] ?? ''));
            if ($docno === '') {
                continue;
            }

            $baris     = $detailsByDoc[$docno] ?? array();
            $docErrors = 0;

            $pushErr = function ($rowNo, string $message) use (&$errors, $docno, &$docErrors) {
                $errors[] = array(
                    'row'     => ($rowNo === 0 || $rowNo === null) ? '' : $rowNo,
                    'docno'   => $docno,
                    'message' => $message,
                );
                $docErrors++;
            };

            if (empty($baris)) {
                $pushErr(0, 'Dokumen tidak memiliki baris detail pada staging.');
            }

            $docdate  = trim((string) ($header['docdate'] ?? ''));
            $wono     = trim((string) ($header['wono'] ?? ''));
            $woeno    = trim((string) ($header['woeno'] ?? ''));
            $bomno    = trim((string) ($header['bomno'] ?? ''));
            $bgJadi   = trim((string) ($header['idbarang_jadi'] ?? ''));
            $buildfor = (float) ($header['buildfor'] ?? 0);
            $loc      = trim((string) ($header['idlocation'] ?? ''));
            $bagian   = trim((string) ($header['bagian'] ?? ''));

            /* ===== Nomor & tanggal dokumen ===== */
            if (strlen($docno) > 30) {
                $pushErr(0, 'NO.BUKTI maksimal 30 karakter.');
            }
            if (!preg_match('/\d$/', $docno)) {
                $pushErr(0, 'NO.BUKTI harus diakhiri angka (mis. PMR/2612/PA0001) agar dapat diposting.');
            }

            $periode = '';
            if ($docdate === '') {
                $pushErr(0, 'Tanggal dokumen kosong. Format tanggal yang benar: dd-mm-yyyy.');
            } else {
                $tanggal = $this->mrImportParseDate($docdate);
                if ($tanggal === null) {
                    $pushErr(0, 'Tanggal dokumen "' . $docdate . '" tidak valid. Gunakan format dd-mm-yyyy.');
                } else {
                    $periode = date('ym', strtotime($tanggal));
                }
            }

            $closed = false;
            if ($periode !== '') {
                if (!array_key_exists($periode, $closedCache)) {
                    $rowPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();
                    $closedCache[$periode] = !empty($rowPeriode)
                        && strtoupper(trim((string) ($rowPeriode['flagproses'] ?? ''))) === 'TUTUP';
                }
                $closed = $closedCache[$periode];
                if ($closed) {
                    $pushErr(0, 'Periode ' . $periode . ' sudah ditutup sehingga dokumen tidak dapat diproses.');
                }
            }

            $exists = isset($existMap[$docno]);
            if ($exists) {
                $pushErr(0, 'Nomor dokumen sudah ada pada transaksi Material Release.');
            }


            /* ===== WO / BOM / Barang Jadi / Build For ===== */
            $woe = ($woeno !== '' && isset($woeMap[$woeno])) ? $woeMap[$woeno] : null;
            $wo  = ($wono !== '' && isset($woMap[$wono])) ? $woMap[$wono] : null;
            $bom = ($wono !== '' && $bomno !== '') ? ($bomMap[$wono . '|' . $bomno] ?? null) : null;

            $cabang = '';

            if ($wono === '') {
                $pushErr(0, 'NO.WO wajib diisi.');
            } elseif ($wo === null) {
                $pushErr(0, 'NO.WO ' . $wono . ' tidak ditemukan pada transaksi WO.');
            } else {
                if ($wo['status'] === 'A') {
                    $pushErr(0, 'WO ' . $wono . ' sudah COMPLETED, tidak dapat ditarik lagi.');
                } elseif ($wo['status'] !== 'F') {
                    $pushErr(0, 'WO ' . $wono . ' berstatus ' . ($wo['status'] !== '' ? $wo['status'] : '-') . '. Hanya WO status FINAL (F) yang dapat ditarik.');
                }
                $cabang = $wo['cabang'];
            }

            if ($bomno === '') {
                $pushErr(0, 'NO.BOM wajib diisi.');
            } elseif ($wono !== '' && $wo !== null && $bom === null) {
                $pushErr(0, 'NO.BOM ' . $bomno . ' tidak sesuai dengan NO.WO ' . $wono . '.');
            } elseif ($bom !== null) {
                if ($bom['status'] !== '' && $bom['status'] !== 'F') {
                    $pushErr(0, 'BOM ' . $bomno . ' berstatus ' . $bom['status'] . '. Hanya BOM FINAL (F) yang dapat dipakai.');
                }
                if ($cabang === '') {
                    $cabang = $bom['cabang'];
                }
            }

            if ($woeno !== '') {
                if ($woe === null) {
                    $pushErr(0, 'NO.WOE ' . $woeno . ' tidak ditemukan.');
                } else {
                    if ($woe['status'] !== 'F') {
                        $pushErr(0, 'WOE ' . $woeno . ' berstatus ' . ($woe['status'] !== '' ? $woe['status'] : '-') . '. Hanya WOE FINAL (F) yang dapat dipakai.');
                    }
                    if ($woe['wono'] !== '' && $wono !== '' && $woe['wono'] !== $wono) {
                        $pushErr(0, 'NO.WO ' . $wono . ' tidak sesuai dengan WOE ' . $woeno . ' (' . $woe['wono'] . ').');
                    }
                    if ($woe['bomno'] !== '' && $bomno !== '' && $woe['bomno'] !== $bomno) {
                        $pushErr(0, 'NO.BOM ' . $bomno . ' tidak sesuai dengan WOE ' . $woeno . ' (' . $woe['bomno'] . ').');
                    }
                    if ($woe['idbarang_jadi'] !== '' && $bgJadi !== '' && $woe['idbarang_jadi'] !== $bgJadi) {
                        $pushErr(0, 'BARANG JADI tidak sesuai dengan WOE ' . $woeno . ' (' . $woe['idbarang_jadi'] . ').');
                    }
                    if ($woe['buildfor'] > 0 && abs($woe['buildfor'] - $buildfor) > 0.005) {
                        $pushErr(0, 'BUILD FOR tidak sesuai dengan WOE ' . $woeno . ' (' . number_format($woe['buildfor'], 2, '.', ',') . ').');
                    }
                    if ($cabang === '') {
                        $cabang = $woe['cabang'];
                    }
                    if ($bagian === '' && $woe['bagian'] !== '') {
                        $bagian = $woe['bagian'];
                    }
                }
            }

            if ($bom !== null) {
                if ($bgJadi !== '' && $bom['idbarang_jadi'] !== '' && $bom['idbarang_jadi'] !== $bgJadi) {
                    $pushErr(0, 'BARANG JADI ' . $bgJadi . ' tidak sesuai dengan BOM ' . $bomno . ' (' . $bom['idbarang_jadi'] . ').');
                }
                if ($bom['buildfor'] > 0 && abs($bom['buildfor'] - $buildfor) > 0.005) {
                    $pushErr(0, 'BUILD FOR tidak sesuai dengan BOM ' . $bomno . ' (' . number_format($bom['buildfor'], 2, '.', ',') . ').');
                }
            }

            if ($bgJadi === '') {
                $pushErr(0, 'BARANG JADI wajib diisi.');
            } elseif (!isset($itemMap[$bgJadi])) {
                $pushErr(0, 'BARANG JADI ' . $bgJadi . ' tidak ditemukan pada master barang.');
            }

            $nmJadi = trim((string) ($header['nmbarang_jadi'] ?? ''));
            if ($bgJadi !== '' && isset($itemMap[$bgJadi]) && $nmJadi !== '') {
                // Nama boleh dikosongkan; bila diisi harus nama master (atau kode
                // barang jadi itu sendiri, karena template sering diisi kode).
                if ($this->mrImportNameKey($nmJadi) !== $this->mrImportNameKey($bgJadi)
                    && $this->mrImportNameKey($nmJadi) !== $this->mrImportNameKey($itemMap[$bgJadi]['nmbarang'])) {
                    $pushErr(0, 'NAMA BARANG JADI "' . $nmJadi . '" tidak sesuai dengan master barang ' . $bgJadi . ' (' . $itemMap[$bgJadi]['nmbarang'] . ').');
                }
            }

            if ($cabang === '' && $woe !== null) {
                $cabang = $woe['cabang'];
            }
            if ($cabang === '') {
                $pushErr(0, 'Cabang WO tidak diketahui. Periksa NO.WO / NO.WOE.');
            } elseif (!isset($branchMap[$cabang])) {
                $pushErr(0, 'Kode cabang "' . $cabang . '" tidak terdaftar pada master cabang.');
            }

            /* ===== Gudang & bagian header ===== */
            if ($loc === '') {
                $pushErr(0, 'KODE GDG wajib diisi.');
            } elseif (!isset($locMap[$loc])) {
                $pushErr(0, 'Gudang "' . $loc . '" tidak terdaftar pada master lokasi.');
            } elseif ($cabang !== '' && $locMap[$loc]['idbranchjob'] !== ''
                && $locMap[$loc]['idbranchjob'] !== $cabang) {
                $pushErr(0, 'Gudang ' . $loc . ' bukan milik cabang ' . $cabang . ' (cabang gudang: ' . $locMap[$loc]['idbranchjob'] . ').');
            }

            if ($bagian === '') {
                $pushErr(0, 'BAGIAN (untuk bagian) wajib diisi atau tersedia pada WOE.');
            }


            /* ===== Detail barang ===== */
            $detailValid   = array();
            $totalQtyDoc   = 0.0;
            $totalNilaiDoc = 0.0;
            $docItemQty    = array();
            $line          = 0;

            foreach ($baris as $row) {
                $line++;

                $idbarang = trim((string) ($row['idbarang'] ?? ''));
                $nmbarang = trim((string) ($row['nmbarang'] ?? ''));
                $unit     = strtoupper(trim((string) ($row['unit'] ?? '')));
                $jenis    = strtoupper(trim((string) ($row['doctype_detail'] ?? 'MATERIAL')));
                if ($jenis === '') {
                    $jenis = 'MATERIAL';
                }
                $batch = strtoupper(trim((string) ($row['spec'] ?? '')));
                $ket   = trim((string) ($row['description'] ?? ''));
                $qty   = (float) ($row['qty'] ?? 0);

                $rowNo = (int) ($row['source_row'] ?? 0);
                if ($rowNo <= 0) {
                    $rowNo = (int) ($row['idurut_view'] ?? 0);
                }
                if ($rowNo <= 0) {
                    $rowNo = $line;
                }

                if (!$this->mrImportJenisValid($jenis)) {
                    $pushErr($rowNo, 'Baris ' . $line . ' : JENIS "' . $jenis . '" tidak dikenal (MATERIAL / COST / WIP).');
                    continue;
                }

                if ($qty <= 0) {
                    $pushErr($rowNo, 'Baris ' . $line . ' : QTY harus lebih besar dari 0.');
                }

                $item = $idbarang !== '' ? ($itemMap[$idbarang] ?? null) : null;

                if ($idbarang !== '' && $item === null) {
                    $pushErr($rowNo, 'Baris ' . $line . ' : KODE BAHAN ' . $idbarang . ' tidak terdaftar pada master barang.');
                    continue;
                }

                if ($idbarang === '' && $jenis === 'MATERIAL') {
                    $pushErr($rowNo, 'Baris ' . $line . ' : KODE BAHAN wajib diisi untuk baris MATERIAL.');
                    continue;
                }

                if ($idbarang === '' && $nmbarang === '') {
                    $pushErr($rowNo, 'Baris ' . $line . ' : NAMA BAHAN wajib diisi untuk baris COST / WIP tanpa KODE BAHAN.');
                    continue;
                }

                /* Nama barang harus cocok dengan master (tidak boleh beda).
                   Nilai yang sama dengan kode barang dianggap valid. */
                if ($item !== null && $nmbarang !== ''
                    && $this->mrImportNameKey($nmbarang) !== $this->mrImportNameKey($idbarang)
                    && $this->mrImportNameKey($nmbarang) !== $this->mrImportNameKey($item['nmbarang'])) {
                    $pushErr($rowNo, 'Baris ' . $line . ' : NAMA BAHAN "' . $nmbarang . '" tidak sesuai dengan master barang ' . $idbarang . ' (' . $item['nmbarang'] . ').');
                    continue;
                }


                /* Satuan harus milik barang tsb. */
                $unitDefault = '';
                if ($item !== null) {
                    if (isset($unitMap[$idbarang])) {
                        $unitDefault = strtoupper(trim((string) ($unitMap[$idbarang]['default'] ?? '')));
                        if ($unitDefault === '') {
                            $unitKeys    = array_keys($unitMap[$idbarang]['units'] ?? array());
                            $unitDefault = $unitKeys ? (string) $unitKeys[0] : '';
                        }
                    }
                    if ($unitDefault === '') {
                        $unitDefault = strtoupper(trim((string) $item['unit']));
                    }

                    if ($unit === '') {
                        $unit = $unitDefault;
                    } elseif (isset($unitMap[$idbarang]) && !empty($unitMap[$idbarang]['units'])
                        && !isset($unitMap[$idbarang]['units'][$unit])) {
                        $pushErr($rowNo, 'Baris ' . $line . ' : SATUAN "' . $unit . '" tidak terdaftar untuk barang ' . $idbarang . '.');
                        continue;
                    } elseif (!isset($unitMap[$idbarang]) && $unitDefault !== '' && $unit !== $unitDefault) {
                        $pushErr($rowNo, 'Baris ' . $line . ' : SATUAN "' . $unit . '" tidak sesuai dengan satuan barang ' . $idbarang . ' (' . $unitDefault . ').');
                        continue;
                    }
                }

                if ($jenis === 'MATERIAL') {
                    if ($item === null) {
                        continue;
                    }

                    if ($item['ppersediaan'] === '') {
                        $pushErr($rowNo, 'Baris ' . $line . ' : COA persediaan barang ' . $idbarang . ' belum diisi.');
                        continue;
                    }

                    if ($wono === '' || empty($bomDtl[$wono][$idbarang])) {
                        $pushErr($rowNo, 'Baris ' . $line . ' : barang ' . $idbarang . ' tidak terdapat pada BOM ' . $bomno . ' (WO ' . $wono . ').');
                        continue;
                    }

                    if ($loc === '' || $periode === '') {
                        continue;
                    }

                    $tanggalDb = $this->mrImportDbDate($docdate);
                    $dKey      = $loc . '|' . $tanggalDb . '|' . $idbarang . '|' . $batch;
                    $iKey      = $loc . '|' . $tanggalDb . '|' . $idbarang;

                    if (!isset($demand[$dKey])) {
                        $demand[$dKey] = 0.0;
                    }
                    $demand[$dKey] += $qty;

                    if (!isset($demandDocs[$dKey])) {
                        $demandDocs[$dKey] = array();
                    }
                    $demandDocs[$dKey][$docno] = true;

                    if (!isset($demandItem[$iKey])) {
                        $demandItem[$iKey] = 0.0;
                        $demandItemDocs[$iKey] = array();
                    }
                    $demandItem[$iKey] += $qty;
                    $demandItemDocs[$iKey][$docno] = true;

                    if (!isset($docItemQty[$idbarang])) {
                        $docItemQty[$idbarang] = 0.0;
                    }
                    $docItemQty[$idbarang] += $qty;
                }

                $totalQtyDoc += $qty;

                $detailValid[] = array(
                    'idbarang'       => $idbarang,
                    'nmbarang'       => $item !== null ? $item['nmbarang'] : $nmbarang,
                    'doctype_detail' => $jenis,
                    'unit'           => $unit,
                    'batch'          => $batch,
                    'qty'            => round($qty, 4),
                    'harga'          => 0.0,
                    'nilai'          => 0.0,
                    'stock'          => null,
                    'description'    => $ket,
                    'source_row'     => $rowNo,
                    'idcoa'          => $item !== null ? $item['ppersediaan'] : '',
                );
            }

            /* ===== Batas QTY BOM per WO (akumulatif) ===== */
            $released = $releasedMap[$wono] ?? array();

            foreach ($docItemQty as $idb => $qtyDoc) {
                $qtyBom = (float) ($bomDtl[$wono][$idb] ?? 0);

                if ($qtyBom <= 0) {
                    continue;
                }

                $sudah = (float) ($released[$idb] ?? 0);

                if (($sudah + $qtyDoc) > ($qtyBom + 0.0001)) {
                    $pushErr(0, 'QTY bahan ' . $idb . ' (' . number_format($qtyDoc, 4, ',', '.')
                        . ') melebihi sisa BOM WO ' . $wono . ' (BOM ' . number_format($qtyBom, 4, ',', '.')
                        . ', sudah dirilis ' . number_format($sudah, 4, ',', '.') . ').');
                }
            }


            $docs[$docno] = array(
                'docno'         => $docno,
                'docdate'       => $docdate,
                'cabang'        => $cabang,
                'nmbranch'      => $branchMap[$cabang] ?? '',
                'woeno'         => $woeno,
                'wono'          => $wono,
                'bomno'         => $bomno,
                'idbarang_jadi' => $bgJadi,
                'nmbarang_jadi' => $itemMap[$bgJadi]['nmbarang'] ?? $nmJadi,
                'buildfor'      => $buildfor,
                'buildunit'     => $bom['buildunit'] ?? '',
                'idlocation'    => $loc,
                'nmlocation'    => $locMap[$loc]['nmlocation'] ?? '',
                'bagian'        => $bagian,
                'batchno'       => trim((string) ($header['batchno'] ?? '')),
                'keterangan'    => trim((string) ($header['keterangan'] ?? '')),
                'details'       => $detailValid,
                'detail_count'  => count($detailValid),
                'total_qty'     => round($totalQtyDoc, 4),
                'total_nilai'   => 0.0,
                'exists'        => $exists,
                'closed'        => $closed,
                'stock_ok'      => true,
                'hpp_ok'        => true,
                'doc_errors'    => $docErrors,
            );
        }

        /* ===== Stok gudang + barang + batch + tanggal =====
           Mengikuti validasi grid input Material Release:
           - stok per batch dipakai bila batch benar-benar ada pada buku besar;
           - bila batch kosong / tidak terdaftar, dipakai total stok barang
             pada gudang + tanggal dokumen (termasuk pemeriksaan total). */
        $stockPairs = array();
        foreach ($demandItem as $iKey => $qtyNeed) {
            $parts        = array_pad(explode('|', $iKey), 3, '');
            $stockPairs[] = array('loc' => $parts[0], 'date' => $parts[1]);
        }

        $stockMap = $this->mrImportStockMap($stockPairs, array_keys($bookings['edit']));

        /* Total stok per barang (semua batch) untuk setiap lokasi + tanggal. */
        $itemTotals = array();
        foreach ($stockMap as $ldKey => $map) {
            $tot = array();
            foreach ($map as $ibKey => $qty) {
                $parts = explode('|', $ibKey);
                $it    = $parts[0];
                $tot[$it] = ($tot[$it] ?? 0) + (float) $qty;
            }
            $itemTotals[$ldKey] = $tot;
        }

        $bookRows = array();
        $bookItem = array();
        foreach ($bookings['rows'] as $b) {
            $bk = $b['idlocation'] . '|' . $b['idbarang'] . '|' . $b['batch'];
            if (!isset($bookRows[$bk])) {
                $bookRows[$bk] = array();
            }
            $bookRows[$bk][] = array('date' => $b['date'], 'qty' => (float) $b['qty']);

            $ik = $b['idlocation'] . '|' . $b['idbarang'];
            if (!isset($bookItem[$ik])) {
                $bookItem[$ik] = array();
            }
            $bookItem[$ik][] = array('date' => $b['date'], 'qty' => (float) $b['qty']);
        }

        /* ---- Pemeriksaan total stok per barang ---- */
        $itemInfo = array();
        foreach ($demandItem as $iKey => $qtyNeed) {
            $parts = array_pad(explode('|', $iKey), 3, '');
            $dLoc  = $parts[0];
            $dDate = $parts[1];
            $dItem = $parts[2];

            $stock  = (float) ($itemTotals[$dLoc . '|' . $dDate][$dItem] ?? 0);
            $booked = 0.0;

            foreach (($bookItem[$dLoc . '|' . $dItem] ?? array()) as $b) {
                if ($b['date'] <= $dDate) {
                    $booked += (float) $b['qty'];
                }
            }

            $itemInfo[$iKey] = array(
                'stock'     => $stock,
                'booked'    => $booked,
                'available' => $stock - $booked,
                'need'      => $qtyNeed,
            );
        }

        foreach ($itemInfo as $iKey => $info) {
            if ($info['need'] > $info['available'] + 0.000001) {
                $parts = array_pad(explode('|', $iKey), 3, '');

                $errors[] = array(
                    'row'     => '',
                    'docno'   => '',
                    'message' => 'Stok tidak mencukupi untuk barang ' . $parts[2]
                        . ' gudang ' . $parts[0]
                        . ' tanggal ' . date('d-m-Y', strtotime($parts[1]))
                        . ': kebutuhan ' . number_format($info['need'], 4, ',', '.')
                        . ' / tersedia ' . number_format($info['available'], 4, ',', '.') . ' (semua batch).',
                );

                foreach (array_keys($demandItemDocs[$iKey] ?? array()) as $affected) {
                    if (isset($docs[$affected])) {
                        $docs[$affected]['stock_ok'] = false;
                    }
                }
            }
        }

        /* ---- Pemeriksaan stok per batch (bila batch ada di buku besar) ---- */
        $stockInfo = array();
        foreach ($demand as $dKey => $qtyNeed) {
            $parts  = array_pad(explode('|', $dKey), 4, '');
            $dLoc   = $parts[0];
            $dDate  = $parts[1];
            $dItem  = $parts[2];
            $dBatch = $parts[3];

            if ($dBatch === '') {
                continue;
            }

            if (!isset($stockMap[$dLoc . '|' . $dDate][$dItem . '|' . $dBatch])) {
                $errors[] = array(
                    'row'     => '',
                    'docno'   => '',
                    'message' => 'NO. BATCH ' . $dBatch . ' tidak memiliki saldo stok barang ' . $dItem
                        . ' pada gudang ' . $dLoc
                        . ' tanggal ' . date('d-m-Y', strtotime($dDate))
                        . '. Periksa kembali NO. BATCH / gudang / tanggal dokumen.',
                );

                foreach (array_keys($demandDocs[$dKey] ?? array()) as $affected) {
                    if (isset($docs[$affected])) {
                        $docs[$affected]['stock_ok'] = false;
                    }
                }
                continue;
            }

            $stock  = (float) $stockMap[$dLoc . '|' . $dDate][$dItem . '|' . $dBatch];
            $booked = 0.0;

            $bk = $dLoc . '|' . $dItem . '|' . $dBatch;
            foreach (($bookRows[$bk] ?? array()) as $b) {
                if ($b['date'] <= $dDate) {
                    $booked += (float) $b['qty'];
                }
            }

            $stockInfo[$dKey] = array(
                'stock'     => $stock,
                'booked'    => $booked,
                'available' => $stock - $booked,
                'need'      => $qtyNeed,
            );
        }

        foreach ($stockInfo as $dKey => $info) {
            if ($info['need'] > $info['available'] + 0.000001) {
                $parts  = array_pad(explode('|', $dKey), 4, '');
                $dLoc   = $parts[0];
                $dDate  = $parts[1];
                $dItem  = $parts[2];
                $dBatch = $parts[3];

                $errors[] = array(
                    'row'     => '',
                    'docno'   => '',
                    'message' => 'Stok tidak mencukupi untuk barang ' . $dItem
                        . ' gudang ' . $dLoc
                        . ' batch ' . $dBatch
                        . ' tanggal ' . date('d-m-Y', strtotime($dDate))
                        . ': kebutuhan ' . number_format($info['need'], 4, ',', '.')
                        . ' / tersedia ' . number_format($info['available'], 4, ',', '.') . '.',
                );

                foreach (array_keys($demandDocs[$dKey] ?? array()) as $affected) {
                    if (isset($docs[$affected])) {
                        $docs[$affected]['stock_ok'] = false;
                    }
                }
            }
        }

        foreach ($docs as $dn => $doc) {
            $tglDb = $this->mrImportDbDate($doc['docdate']);

            foreach ($doc['details'] as $i => $dtl) {
                if (strtoupper((string) $dtl['doctype_detail']) !== 'MATERIAL') {
                    continue;
                }

                $iKey = $doc['idlocation'] . '|' . $tglDb . '|' . $dtl['idbarang'];
                $av   = isset($itemInfo[$iKey]) ? (float) $itemInfo[$iKey]['available'] : 0.0;

                $bKey = $doc['idlocation'] . '|' . $tglDb . '|' . $dtl['idbarang'] . '|' . $dtl['batch'];
                if ($dtl['batch'] !== '') {
                    // Batch diisi: tampilkan saldo batch tsb (0 bila tidak ada).
                    $av = isset($stockInfo[$bKey]) ? (float) $stockInfo[$bKey]['available'] : 0.0;
                }

                $docs[$dn]['details'][$i]['stock'] = $av;
            }
        }


        /* ===== Prasyarat posting jurnal ===== */
        if ($konfProduksi === '') {
            $errors[] = array(
                'row'     => '',
                'docno'   => '',
                'message' => 'Akun BDP produksi (konfigurasi_umum.pproduksi) belum diisi. Material Release tidak dapat diposting.',
            );
        }
        if (!$journalOk) {
            $errors[] = array(
                'row'     => '',
                'docno'   => '',
                'message' => 'JOURNAL TYPE WOISSU belum terdaftar pada master journal type. Jalankan script simulasi balance terlebih dahulu.',
            );
        }

        /* ===== HPP (dipakai trigger posting sebagai snapshot harga) ===== */
        $today = date('Y-m-d');

        foreach ($docs as $dn => $doc) {
            if ((int) $doc['doc_errors'] > 0 || empty($doc['stock_ok'])) {
                continue;
            }

            $tglDb = $this->mrImportDbDate($doc['docdate']);
            $locD  = $doc['idlocation'];
            $total = 0.0;

            foreach ($doc['details'] as $i => $dtl) {
                if (strtoupper((string) $dtl['doctype_detail']) !== 'MATERIAL') {
                    continue;
                }

                $cacheKey = $dtl['idbarang'] . '|' . $dtl['batch'] . '|' . $dtl['unit'] . '|' . $tglDb . '|' . $locD;

                if (!array_key_exists($cacheKey, $hppCache)) {
                    $harga = 0.0;

                    try {
                        $harga = (float) $this->m_production->q_mr_hpp_price(
                            $dtl['idbarang'],
                            $dtl['batch'],
                            $dtl['unit'],
                            $tglDb,
                            $locD
                        );

                        if ($harga <= 0) {
                            $harga = (float) $this->m_production->q_mr_hpp_price(
                                $dtl['idbarang'],
                                $dtl['batch'],
                                $dtl['unit'],
                                $today,
                                $locD
                            );
                        }
                    } catch (\Throwable $e) {
                        $harga = 0.0;
                    }

                    $hppCache[$cacheKey] = $harga;
                }

                $harga = (float) $hppCache[$cacheKey];

                if ($harga <= 0) {
                    $errors[] = array(
                        'row'     => (int) $dtl['source_row'],
                        'docno'   => $dn,
                        'message' => 'HPP barang ' . $dtl['idbarang']
                            . ' gudang ' . $locD
                            . ' batch ' . $dtl['batch']
                            . ' belum tersedia pada tanggal dokumen maupun sampai ' . date('d-m-Y') . '.',
                    );
                    $docs[$dn]['hpp_ok'] = false;
                    continue;
                }

                $nilai = round((float) $dtl['qty'] * $harga, 2);
                $total += $nilai;

                $docs[$dn]['details'][$i]['harga'] = $harga;
                $docs[$dn]['details'][$i]['nilai'] = $nilai;
            }

            $docs[$dn]['total_nilai'] = round($total, 4);
        }

        $out = array();
        foreach ($docs as $doc) {
            unset($doc['doc_errors']);
            $out[] = $doc;
        }

        return array('docs' => $out, 'errors' => $errors, 'ok' => empty($errors));
    }


    /**
     * Simpan final: kroscek ulang staging, tulis draft Material Release
     * (status E), posting melalui perubahan status E -> F (trigger database),
     * verifikasi hasil transaksi, lalu bersihkan staging import.
     */
    public function simpanFinalImportMaterialRelease()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url('production/trans/import_materialrelease');

        if ($nama === '') {
            return redirect()->to($redirect)->with('error', 'Sesi pengguna tidak dikenali. Silakan login ulang.');
        }
        if (!$this->mrImportCanInput()) {
            return redirect()->to($redirect)->with('error', 'Anda tidak memiliki hak input Material Release.');
        }
        if (!$this->mrImportStagingReady()) {
            return redirect()->to($redirect)->with('error', 'Tabel staging import belum tersedia.');
        }

        $periode    = date('ym', strtotime($this->mrImportLoginDate()));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();
        if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
            return redirect()->to($redirect)
                ->with('error', 'Periode ' . $periode . ' sudah TUTUP. Simpan final dibatalkan.');
        }

        $staging = $this->mrImportLoadStaging($nama);
        if (empty($staging['headers'])) {
            return redirect()->to($redirect)
                ->with('error', 'Tidak ada data import yang siap disimpan. Silakan unggah file terlebih dahulu.');
        }

        $crosscheck = $this->mrImportCrosscheck($staging['headers'], $staging['details']);
        if (!$crosscheck['ok']) {
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada temuan pada hasil kroscek.')
                ->with('mr_import_errors', $crosscheck['errors']);
        }

        $docs = $crosscheck['docs'];
        if (empty($docs)) {
            return redirect()->to($redirect)->with('error', 'Tidak ada dokumen valid yang dapat disimpan.');
        }

        /* ===== Satu draft per user (jangan menabrak alur input manual) ===== */
        $draft = $this->db->query(
            "SELECT BTRIM(docno) AS docno
               FROM sc_tmp.materialrelease_mst
              WHERE COALESCE(inputby, '') = ?
              ORDER BY inputdate DESC
              LIMIT 1",
            array($nama)
        )->getRowArray();

        if (!empty($draft['docno'])) {
            return redirect()->to($redirect)->with(
                'error',
                'Masih ada draft Material Release ' . trim((string) $draft['docno'])
                . ' milik Anda. Selesaikan atau batalkan draft tersebut sebelum simpan final import.'
            );
        }

        $db  = $this->db;
        $now = date('Y-m-d H:i:s');

        $db->transBegin();

        $hasil = array();


        try {
            $docnos = array_map(static function ($d) {
                return trim((string) $d['docno']);
            }, $docs);

            $duplikat = $this->mrImportExistingDocnos($docnos);
            if (!empty($duplikat)) {
                throw new \RuntimeException('Nomor dokumen berikut sudah ada pada transaksi Material Release: ' . implode(', ', $duplikat) . '.');
            }

            foreach ($docs as $doc) {
                $docno = trim((string) $doc['docno']);

                if (!preg_match('/\d$/', $docno)) {
                    throw new \RuntimeException('Nomor dokumen ' . $docno . ' harus diakhiri angka agar dapat diposting.');
                }

                $db->query('SELECT pg_advisory_xact_lock(hashtext(?))', array($docno));

                /* Bersihkan sisa draft sebelumnya untuk nomor yang sama. */
                $db->table('sc_tmp.materialrelease_dtl')
                    ->where('BTRIM(docno) = ' . $db->escape($docno), null, false)
                    ->where('inputby', $nama)
                    ->delete();
                $db->table('sc_tmp.materialrelease_mst')
                    ->where('BTRIM(docno) = ' . $db->escape($docno), null, false)
                    ->where('inputby', $nama)
                    ->delete();

                $this->mrImportInsertDraft($doc, $nama, $now);

                $jmlMaterial = 0;
                foreach ($doc['details'] as $dtl) {
                    if (strtoupper((string) $dtl['doctype_detail']) === 'MATERIAL') {
                        $jmlMaterial++;
                    }
                }

                // E -> F memicu trigger existing: copy ke sc_trx, transaction_dt
                // (WOISSU OUT), stkblc & jurnal, lalu draft sc_tmp dibersihkan.
                $db->table('sc_tmp.materialrelease_mst')
                    ->where('docno', $docno)
                    ->where('inputby', $nama)
                    ->where('status', 'E')
                    ->update(array(
                        'status'     => 'F',
                        'updateby'   => $nama,
                        'updatedate' => $now,
                    ));

                if ($db->transStatus() === false) {
                    $err    = $db->error();
                    $detail = trim((string) ($err['message'] ?? ''));

                    throw new \RuntimeException(
                        'Penyimpanan final dokumen ' . $docno . ' gagal pada database.'
                        . ($detail !== '' ? ' ' . $detail : '')
                    );
                }

                $final = $this->mrImportVerifyPosted($docno, $nama, $now, $jmlMaterial, count($doc['details']));

                $hasil[] = array(
                    'asal'   => $docno,
                    'final'  => $final,
                    'item'   => count($doc['details']),
                );
            }

            // Staging dibersihkan setelah seluruh dokumen sukses.
            $this->mrImportDeleteStaging($docnos);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Penyimpanan final gagal.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalImportMaterialRelease gagal: {pesan}', array('pesan' => $e->getMessage()));

            return redirect()->to($redirect)->with('error', 'Simpan final dibatalkan: ' . $this->mrImportSafeError($e));
        }

        $this->mrImportSetBatch(array());

        foreach ($hasil as $rowImport) {
            $finalDocno = trim((string) $rowImport['final']);

            $this->productionLogWrite($finalDocno, 'I', 'I.R.A.8', array_merge(
                $this->productionLogSnapshot('I.R.A.8', $finalDocno, array(
                    'event'         => 'IMPORT_FINAL',
                    'menu_import'   => 'IMPORT MATERIAL RELEASE',
                    'docno_asal'    => trim((string) $rowImport['asal']),
                    'jumlah_import' => (int) ($rowImport['item'] ?? 0),
                )),
                array('status' => 'F', 'event' => 'IMPORT_FINAL')
            ));
        }

        $pesan = array();
        foreach ($hasil as $row) {
            $pesan[] = $row['asal'] . ' -> ' . $row['final'] . ' (' . $row['item'] . ' baris)';
        }

        return redirect()->to($redirect)->with(
            'success',
            'Simpan final berhasil: ' . count($hasil) . ' dokumen Material Release telah diposting. ' . implode('; ', $pesan) . '.'
        );
    }


    /**
     * Tulis satu dokumen staging menjadi draft Material Release (status E)
     * pada sc_tmp.materialrelease_mst / _dtl.
     */
    private function mrImportInsertDraft(array $doc, string $nama, string $now): int
    {
        $db      = $this->db;
        $docno   = trim((string) $doc['docno']);
        $docdate = $this->mrImportDbDate($doc['docdate']);

        $db->table('sc_tmp.materialrelease_mst')->insert(array(
            'docno'         => $docno,
            'doctype'       => 'materialrelease',
            'cabang'        => (string) ($doc['cabang'] ?? ''),
            'pemohon'       => strtoupper($nama),
            'docdate'       => $docdate,
            'idlocation'    => (string) ($doc['idlocation'] ?? ''),
            'nmlocation'    => (string) ($doc['nmlocation'] ?? ''),
            'woeno'         => (string) ($doc['woeno'] ?? ''),
            'wono'          => (string) ($doc['wono'] ?? ''),
            'bomno'         => (string) ($doc['bomno'] ?? ''),
            'desc_bom'      => '',
            'idbarang_jadi' => (string) ($doc['idbarang_jadi'] ?? ''),
            'nmbarang_jadi' => (string) ($doc['nmbarang_jadi'] ?? ''),
            'buildfor'      => (float) ($doc['buildfor'] ?? 0),
            'buildunit'     => (string) ($doc['buildunit'] ?? ''),
            'batchno'       => (string) ($doc['batchno'] ?? ''),
            'bagian'        => (string) ($doc['bagian'] ?? ''),
            'docref'        => (string) ($doc['woeno'] ?? ''),
            'status'        => 'E',
            'keterangan'    => (string) ($doc['keterangan'] ?? ''),
            'inputby'       => $nama,
            'inputdate'     => $now,
        ));

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Draft header ' . $docno . ' gagal disimpan.');
        }

        $hdr = $db->table('sc_tmp.materialrelease_mst')
            ->select('idurut')
            ->where('BTRIM(docno) = ' . $db->escape($docno), null, false)
            ->where('inputby', $nama)
            ->where('status', 'E')
            ->orderBy('idurut', 'DESC')
            ->get()
            ->getRowArray();

        $idurut = (int) ($hdr['idurut'] ?? 0);

        if ($idurut <= 0) {
            throw new \RuntimeException('Draft header ' . $docno . ' tidak terbentuk.');
        }

        $line = 0;
        $rows = array();

        foreach ($doc['details'] as $dtl) {
            $line++;
            $jenis = strtoupper((string) ($dtl['doctype_detail'] ?? 'MATERIAL'));

            $rows[] = array(
                'docno'          => $docno,
                'doctype'        => 'materialrelease',
                'doctype_detail' => $jenis,
                'cabang'         => (string) ($doc['cabang'] ?? ''),
                'docref'         => (string) ($doc['woeno'] ?? ''),
                'pemohon'        => strtoupper($nama),
                'docdate'        => $docdate,
                'idbarang'       => (string) ($dtl['idbarang'] ?? ''),
                'nmbarang'       => (string) ($dtl['nmbarang'] ?? ''),
                'idbarang_bom'   => $jenis === 'MATERIAL' ? (string) ($dtl['idbarang'] ?? '') : '',
                'description'    => (string) ($dtl['description'] ?? ''),
                'qty'            => (float) ($dtl['qty'] ?? 0),
                'unit'           => (string) ($dtl['unit'] ?? ''),
                'spec'           => (string) ($dtl['batch'] ?? ''),
                'issub'          => 'F',
                'harga'          => (float) ($dtl['harga'] ?? 0),
                'status'         => 'E',
                'inputby'        => $nama,
                'inputdate'      => $now,
                'uniqueid'       => hash('sha256', 'MRIMPORT|' . $docno . '|' . $line . '|' . $nama . '|' . $now),
            );
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            $db->table('sc_tmp.materialrelease_dtl')->insertBatch($chunk);
        }

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Draft detail ' . $docno . ' gagal disimpan.');
        }

        return $idurut;
    }


    /**
     * Verifikasi hasil posting satu dokumen (header, detail, transaksi
     * persediaan). Nomor final dapat berbeda bila trigger memberi nomor baru.
     */
    private function mrImportVerifyPosted(string $asal, string $nama, string $now, int $jmlMaterial, int $jmlDetail): string
    {
        $db = $this->db;

        $row = $db->query(
            "SELECT BTRIM(docno) AS docno FROM sc_trx.materialrelease_mst WHERE BTRIM(docno) = ? LIMIT 1",
            array($asal)
        )->getRowArray();

        if (empty($row['docno'])) {
            $row = $db->query(
                "SELECT BTRIM(docno) AS docno
                   FROM sc_trx.materialrelease_mst
                  WHERE BTRIM(inputby) = ? AND inputdate = ?
                  ORDER BY inputdate DESC
                  LIMIT 1",
                array($nama, $now)
            )->getRowArray();
        }

        if (empty($row['docno'])) {
            throw new \RuntimeException('Dokumen ' . $asal . ' tidak terbentuk pada transaksi Material Release.');
        }

        $final = trim((string) $row['docno']);

        $rowSimpan = $db->query(
            "SELECT COUNT(*) AS jml FROM sc_trx.materialrelease_dtl WHERE BTRIM(docno) = ?",
            array($final)
        )->getRowArray();

        if ((int) ($rowSimpan['jml'] ?? 0) !== $jmlDetail) {
            throw new \RuntimeException('Jumlah baris dokumen ' . $final . ' pada transaksi tidak sesuai (seharusnya ' . $jmlDetail . ' baris).');
        }

        $rowTrx = $db->query(
            "SELECT COUNT(*) AS jml
               FROM sc_trx.transaction_dt
              WHERE BTRIM(docno) = ?
                AND BTRIM(COALESCE(journal_type, '')) = 'WOISSU'",
            array($final)
        )->getRowArray();

        if ((int) ($rowTrx['jml'] ?? 0) !== $jmlMaterial) {
            throw new \RuntimeException('Transaksi persediaan dokumen ' . $final . ' tidak terbentuk lengkap (seharusnya ' . $jmlMaterial . ' baris MATERIAL).');
        }

        return $final;
    }

    /** Pesan error yang aman ditampilkan (tanpa nama tabel/skema database). */
    private function mrImportSafeError(\Throwable $e): string
    {
        $msg = trim($e->getMessage());

        if ($msg === '') {
            return 'Terjadi kesalahan pada proses import. Silakan hubungi administrator.';
        }

        if (stripos($msg, 'duplicate key') !== false || stripos($msg, 'unique constraint') !== false) {
            return 'Nomor dokumen sudah dipakai pada data staging atau transaksi. Periksa kembali NO.BUKTI.';
        }

        $msg = preg_replace('/\bsc_(im|tmp|trx|mst|log)\.[a-z0-9_]+/i', 'data terkait', $msg);
        $msg = preg_replace('/\bsc_(im|tmp|trx|mst|log)\b/i', 'data terkait', $msg);

        return $msg;
    }

    //MATERIAL
    function list_tmp_materialrelease_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_materialrelease_dtl_view($docno);

        // Header draft: gudang, tanggal, dan docno efektif untuk info stok.
        // Stok dibaca per tanggal dokumen dan TIDAK mengikutkan pergerakan
        // dokumen ini sendiri (docnotmp bila ada, kalau tidak docno).
        $idlocation     = '';
        $stockAsOf      = '';
        $stockExclude   = '';

        $hdr = null;
        if ($docno !== '') {
            $hdr = $this->db->table('sc_tmp.materialrelease_mst')
                ->select('docno, docnotmp, docdate, idlocation')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();
        }

        // Datatable detail tidak mengirim docno -> ambil header draft milik user
        // (mengikuti filter model: inputby = session nama)
        if (!$hdr) {
            $nama = trim((string) $this->session->get('nama'));

            $hdr = $this->db->table('sc_tmp.materialrelease_mst')
                ->select('docno, docnotmp, docdate, idlocation')
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->orderBy('idurut', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            if (!$hdr) {
                $hdr = $this->db->table('sc_tmp.materialrelease_mst')
                    ->select('docno, docnotmp, docdate, idlocation')
                    ->where('inputby', $nama)
                    ->orderBy('idurut', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
            }
        }

        if ($hdr) {
            $idlocation   = trim((string) $hdr['idlocation']);
            $stockAsOf    = trim((string) ($hdr['docdate'] ?? ''));
            $stockExclude = trim((string) ($hdr['docnotmp'] ?? ''));

            // draft edit: pergerakan yang harus dikecualikan memakai docno lama
            if ($stockExclude === '') {
                $stockExclude = trim((string) ($hdr['docno'] ?? ''));
            }
        }

        // preload saldo stok dari sc_trx.stkblc (presisi 4 desimal).
        // Catatan: sc_mst.stkgdw.onhand bertipe numeric(18,2) sehingga qty
        // di bawah 0,005 terbaca 0,00 dan membuat kolom Stok / validasi MR salah.
        //   - per (idbarang + batch)
        //   - per idbarang (total semua batch, dipakai bila spec/batch kosong)
        $stockMap = array();
        $stockItemMap = array();
        if ($idlocation !== '') {
            // Bind NULL tidak dipakai: driver ini meng-interpolate nilai
            // sehingga NULL menjadi '' dan cast tanggal akan gagal.
            $whereDate = '';
            $whereDoc  = '';
            $params    = [$idlocation];

            if ($stockAsOf !== '') {
                $whereDate = ' AND docdate <= ?';
                $params[]  = $stockAsOf;
            }

            if ($stockExclude !== '') {
                $whereDoc = " AND BTRIM(COALESCE(docno, '')) <> ?";
                $params[] = $stockExclude;
            }

            $rows = $this->db->query("
                SELECT TRIM(idbarang) AS idbarang,
                       TRIM(COALESCE(batch,'')) AS batch,
                       COALESCE(SUM(COALESCE(qty_in,0) - COALESCE(qty_out,0)), 0) AS stock
                FROM sc_trx.stkblc
                WHERE TRIM(idlocation) = ?
                  AND COALESCE(grouptype, 'STOCK') = 'STOCK'
                  {$whereDate}
                  {$whereDoc}
                GROUP BY TRIM(idbarang), TRIM(COALESCE(batch,''))
            ", $params)->getResultArray();
            foreach ($rows as $r) {
                $idb = trim((string) $r['idbarang']);
                $btc = trim((string) $r['batch']);
                $stk = (float) $r['stock'];
                $stockMap[$idb . '|' . $btc] = $stk;
                if (!isset($stockItemMap[$idb])) {
                    $stockItemMap[$idb] = 0;
                }
                $stockItemMap[$idb] += $stk;
            }
        }

        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueid;
            //item
            $row[] = '
            <div class="text-center">
                <input type="checkbox" disabled ' . (trim($lm->issub) === 'T' ? 'checked' : '') . '>
            </div>
            ';
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->spec;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';

            // KOLOM STOK (hanya baris MATERIAL yang dibandingkan dengan stok gudang)
            $isMaterial = strtoupper(trim((string) $lm->doctype_detail)) === 'MATERIAL';
            if ($isMaterial) {
                $qty   = (float) $lm->qty;
                $idb   = trim((string) $lm->idbarang);
                $btc   = trim((string) $lm->spec);
                if ($btc !== '') {
                    // spec tidak selalu berupa batch: bila tidak ada batch yang sama,
                    // pakai total stok item agar tidak salah terbaca 0
                    $stock = (float) ($stockMap[$idb . '|' . $btc] ?? $stockItemMap[$idb] ?? 0);
                } else {
                    $stock = (float) ($stockItemMap[$idb] ?? 0);
                }
                $over  = ($qty > $stock);
                $row[] = '<div class="ratakanan" data-stock="' . $stock . '" data-qty="' . $qty . '" data-over="' . ($over ? '1' : '0') . '">'
                    . number_format($stock, 4, '.', ',')
                    . ($over ? ' <i class="fa fa-exclamation-triangle text-warning" title="Qty melebihi stok gudang"></i>' : '')
                    . '</div>';
            } else {
                $row[] = '<div class="ratakanan" data-over="0">-</div>';
            }

            $row[] = $lm->unit;
            // $row[] = '<div class="ratakanan">'. number_format($lm->standartcost, 4, '.', ',') . '</div>';
            // $row[] = '<div class="ratakanan">'. number_format($lm->totalcost, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_materialrelease_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_materialrelease_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /* =========================================================
     * Grid detail Material Release (JSON, tanpa protokol DataTables)
     * Dipakai oleh inline grid ala pmk_brng
     * (assets/pagejs/production/materialrelease/materialrelease_grid.js).
     * Mengembalikan juga kolom Stok (sc_trx.stkblc, presisi 4 desimal).
     * ========================================================= */
    public function list_materialrelease_dtl_grid()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $docno = trim((string) $this->request->getGet('docno'));

        /* idlocation header (gudang terpilih) → dasar hitung stok */
        $hdr = null;

        if ($docno !== '') {
            $hdr = $this->db->table('sc_tmp.materialrelease_mst')
                ->select('idlocation')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()
                ->getRowArray();
        }

        if (!$hdr) {
            $hdr = $this->db->table('sc_tmp.materialrelease_mst')
                ->select('idlocation')
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->orderBy('idurut', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
        }

        if (!$hdr) {
            $hdr = $this->db->table('sc_tmp.materialrelease_mst')
                ->select('idlocation')
                ->where('inputby', $nama)
                ->orderBy('idurut', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
        }

        $idlocation = $hdr ? trim((string) $hdr['idlocation']) : '';

        /* preload saldo stok dari sc_trx.stkblc (presisi 4 desimal) */
        $stockMap     = array();
        $stockItemMap = array();

        if ($idlocation !== '') {
            $rows = $this->db->query("
                SELECT TRIM(idbarang) AS idbarang,
                       TRIM(COALESCE(batch,'')) AS batch,
                       COALESCE(SUM(COALESCE(qty_in,0) - COALESCE(qty_out,0)), 0) AS stock
                FROM sc_trx.stkblc
                WHERE TRIM(idlocation) = ?
                  AND COALESCE(grouptype, 'STOCK') = 'STOCK'
                GROUP BY TRIM(idbarang), TRIM(COALESCE(batch,''))
            ", [$idlocation])->getResultArray();

            foreach ($rows as $r) {
                $idb = trim((string) $r['idbarang']);
                $btc = trim((string) $r['batch']);
                $stk = (float) $r['stock'];

                $stockMap[$idb . '|' . $btc] = $stk;

                if (!isset($stockItemMap[$idb])) {
                    $stockItemMap[$idb] = 0;
                }

                $stockItemMap[$idb] += $stk;
            }
        }

        $param = " and coalesce(inputby,'') = " . $this->db->escape($nama)
            . " order by idurut asc";

        $list  = $this->m_production->q_tmp_materialrelease_dtl($param)->getResultArray();
        $items = array();

        foreach ($list as $lm) {
            $issub = (trim((string) ($lm['issub'] ?? '')) === 'T') ? 'T' : 'F';

            $idb = trim((string) ($lm['idbarang'] ?? ''));
            $idbBom = trim((string) ($lm['idbarang_bom'] ?? ''));

            /* baris BOM lama bisa punya idbarang NULL (insert versi lama hanya
               mengisi idbarang_bom) → pakai idbarang_bom agar tetap tampil */
            if ($idb === '') {
                $idb = $idbBom;
            }

            $btc = trim((string) ($lm['spec'] ?? ''));
            $qty = (float) ($lm['qty'] ?? 0);

            if ($btc !== '') {
                $stock = (float) ($stockMap[$idb . '|' . $btc] ?? $stockItemMap[$idb] ?? 0);
            } else {
                $stock = (float) ($stockItemMap[$idb] ?? 0);
            }

            $items[] = array(
                'uniqueid'       => trim((string) ($lm['uniqueid'] ?? '')),
                'idurut'         => trim((string) ($lm['idurut'] ?? '')),
                'issub'          => $issub,
                'idbarang'       => $idb,
                'idbarang_bom'   => $idbBom,
                'nmbarang'       => trim((string) ($lm['nmbarang'] ?? '')),
                'spec'           => $btc,
                'qty'            => $qty,
                'unit'           => trim((string) ($lm['unit'] ?? '')),
                'description'    => trim((string) ($lm['description'] ?? '')),
                'doctype_detail' => trim((string) ($lm['doctype_detail'] ?? '')),
                'stock'          => $stock,
                'idlocation'     => $idlocation,
            );
        }

        return $this->response->setJSON(array(
            'status' => true,
            'total'  => count($items),
            'items'  => $items,
        ));
    }

    function list_trx_materialrelease_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_materialrelease_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = '
            <div class="text-center">
                <input type="checkbox" disabled ' . (trim($lm->issub) === 'T' ? 'checked' : '') . '>
            </div>
            ';
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->spec;
            $row[] = '<div class="ratakanan">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_materialrelease_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_materialrelease_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /* ============================================================
       SPRINT 1 - HELPER PENGAMAN PRODUCTION
       Dipakai modul Material Release (modul lain menyusul).
       Semua method di bawah ini TAMBAHAN, tidak mengubah yang lama.
       ============================================================ */

    /* Susun data flash message. $type : success | error | warning */
    private function prod_msg($type, $text)
    {
        return ['type' => $type, 'text' => $text];
    }

    /* Render flash message menjadi alert (kelas sama seperti $message existing). */
    private function prod_msg_html($flash)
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

    /* Cek WO yang akan ditarik.
       Aturan : hanya WO status 'F' yang boleh ditarik.
       Return : '' kalau boleh, selain itu pesan error. */
    private function prod_cek_wo($wono)
    {
        $wono = trim($wono);

        if ($wono === '') {
            return 'Nomor WO belum dipilih.';
        }

        $dtl = $this->m_production->q_wo_status($wono)->getRowArray();

        if (!$dtl) {
            return 'WO ' . $wono . ' tidak ditemukan.';
        }

        $status = strtoupper(trim($dtl['status']));

        if ($status === 'A') {
            return 'WO ' . $wono . ' sudah COMPLETED, tidak dapat ditarik lagi.';
        }

        if ($status !== 'F') {
            return 'WO ' . $wono . ' berstatus ' . $status . '. Hanya WO status FINAL (F) yang dapat ditarik.';
        }

        return '';
    }

    /* Resolve cabang dari idbranch ATAU nama cabang (PLANT I/II, PT ...).
       Return idbranch bila ketemu; selain itu kembalikan nilai asli (trim). */
    private function prod_resolve_branch_id($value)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        // 1) sudah berupa idbranch
        $row = $this->db->table('sc_mst.branchjob')
            ->select('idbranch')
            ->where('idbranch', $value)
            ->get()
            ->getRowArray();

        if ($row) {
            return trim((string) $row['idbranch']);
        }

        // 2) berupa nama cabang → normalisasi
        $aliases = [
            'PTJATIMTAMANSTEELMFG' => 'PTJATIMTAMANSTEELMFG',
            'PTJATIMTAMANSTEEL'    => 'PTJATIMTAMANSTEELMFG',
            'JATIMTAMANSTEELMFG'   => 'PTJATIMTAMANSTEELMFG',
            'JATIMTAMANSTEEL'      => 'PTJATIMTAMANSTEELMFG',
            'PLANTI'               => 'PLANTI',
            'PLANT1'               => 'PLANTI',
            'PLAN1'                => 'PLANTI',
            'PLANTII'              => 'PLANTII',
            'PLANT2'               => 'PLANTII',
            'PLAN2'                => 'PLANTII',
        ];

        $want = strtoupper(preg_replace('/[^A-Z0-9]/', '', $value));
        $want = $aliases[$want] ?? $want;

        $rows = $this->db->table('sc_mst.branchjob')
            ->select('idbranch, nmbranch')
            ->get()
            ->getResultArray();

        foreach ($rows as $r) {
            $key = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $r['nmbranch']));
            $key = $aliases[$key] ?? $key;

            if ($key !== '' && $key === $want) {
                return trim((string) $r['idbranch']);
            }
        }

        return $value;
    }

    /* Cek kunci WO untuk dokumen turunan.
       Aturan : kalau WO sudah 'A' (completed) maka dokumen turunan terkunci.
       Return : '' kalau boleh diubah, selain itu pesan error. */
    private function prod_cek_wo_lock($wono)
    {
        $wono = trim($wono);

        if ($wono === '') {
            return '';
        }

        $dtl = $this->m_production->q_wo_status($wono)->getRowArray();

        if ($dtl && strtoupper(trim($dtl['status'])) === 'A') {
            return 'WO ' . $wono . ' sudah COMPLETED. Dokumen ini terkunci dan tidak dapat diubah.';
        }

        return '';
    }

    /* Format tanggal input untuk kolom list produksi. */
    private function prod_fmt_inputdate($value, $format = 'd-m-Y')
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $ts = strtotime($value);

        return $ts ? date($format, $ts) : $value;
    }

    /* ============================================================
       LOG / RIWAYAT PERUBAHAN BOM WORKING ORDER
       ============================================================ */

    /* Cek ketersediaan tabel log. Jika script DDL belum dijalankan,
       modul WO tetap berjalan seperti biasa (fitur log non-aktif). */
    private function prod_bom_log_ready()
    {
        static $ready = null;

        if ($ready !== null) {
            return $ready;
        }

        try {
            $row = $this->db->query("
                SELECT to_regclass('sc_log.workingorder_bom_change') AS tbl
            ")->getRowArray();

            $ready = !empty($row['tbl']);
        } catch (\Throwable $e) {
            $ready = false;
        }

        return $ready;
    }

    /* Apakah WO sudah punya riwayat perubahan BOM. */
    private function prod_wo_bom_history_exists($wono)
    {
        if (!$this->prod_bom_log_ready()) {
            return false;
        }

        try {
            $row = $this->m_production->q_wo_bom_history_exists($wono)->getRowArray();
            return ((int) ($row['jml'] ?? 0)) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /* Log PENDING terakhir untuk sebuah WO (opsional milik user). */
    private function prod_wo_bom_log_pending($wono, $inputby = null)
    {
        if (!$this->prod_bom_log_ready()) {
            return null;
        }

        try {
            $row = $this->m_production->q_wo_bom_pending($wono, $inputby)->getRowArray();
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /* Tandai log selesai / batal / digantikan. */
    private function prod_wo_bom_log_mark($id, $status, $nama, $affected = null)
    {
        if (!$this->prod_bom_log_ready() || empty($id)) {
            return;
        }

        $data = [
            'status'    => strtoupper(trim((string) $status)),
            'applyby'   => $nama,
            'applydate' => date('Y-m-d H:i:s'),
        ];

        if (is_array($affected)) {
            $data['affected_count'] = (int) ($affected['total'] ?? 0);
            $data['affected_list']  = json_encode($affected);
        }

        $this->db->table('sc_log.workingorder_bom_change')
            ->where('id', $id)
            ->update($data);
    }

    /* Draft turunan aktif (E) — untuk blokir ganti BOM. */
    private function prod_wo_bom_active_draft_rows($wono)
    {
        try {
            return $this->m_production->q_wo_bom_active_draft($wono)->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /* Dokumen turunan yang header-nya akan mengikuti BOM baru. */
    private function prod_wo_bom_impact_rows($wono, $bomno)
    {
        try {
            return $this->m_production->q_wo_bom_impact($wono, $bomno)->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /* Jumlah dokumen turunan aktif (trx / tmp) untuk sebuah WO. */
    private function prod_wo_has_downstream($wono)
    {
        try {
            $row = $this->m_production->q_wo_has_downstream($wono)->getRowArray();
            return (int) ($row['total'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /* Penguat: pastikan nmbarang_jadi di tmp WO BOM tidak kosong
       sebelum trigger memindahkannya ke trx. */
    private function prod_heal_wo_bom_nmbarang($wono, $nama)
    {
        try {
            $this->db->query("
                UPDATE sc_tmp.workingorder_bom_mst w
                SET nmbarang_jadi = COALESCE(
                        NULLIF(TRIM(w.nmbarang_jadi), ''),
                        (SELECT NULLIF(TRIM(m.nmbarang), '')
                           FROM sc_mst.mbarang m
                          WHERE TRIM(m.idbarang) = TRIM(w.idbarang_jadi)
                          LIMIT 1),
                        TRIM(w.idbarang_jadi)
                    )
                WHERE TRIM(w.docref) = TRIM(?)
                  AND TRIM(w.inputby) = TRIM(?)
                  AND COALESCE(TRIM(w.nmbarang_jadi), '') = ''
            ", [$wono, $nama]);
        } catch (\Throwable $e) {
            // Penguat bersifat opsional; jangan gagalkan final WO.
        }
    }

    /* Update header satu tabel turunan (hanya jika status bukan C/E). */
    private function prod_update_downstream_header($table, array $set, $wono, $bomnoLama, $withUnit = false)
    {
        $countRow = $this->db->query("
            SELECT COUNT(*) AS jml
              FROM {$table}
             WHERE TRIM(wono) = TRIM(?)
               AND TRIM(COALESCE(bomno, '')) = TRIM(?)
               AND COALESCE(TRIM(status), '') NOT IN ('C', 'E')
        ", [$wono, $bomnoLama])->getRowArray();

        $count = (int) ($countRow['jml'] ?? 0);
        if ($count <= 0) {
            return 0;
        }

        $cols = ['bomno', 'desc_bom', 'idbarang_jadi', 'nmbarang_jadi', 'buildfor'];
        if ($withUnit) {
            $cols[] = 'buildunit';
        }

        $setSql = implode(', ', array_map(function ($c) {
            return $c . ' = ?';
        }, $cols));

        $bind = [];
        foreach ($cols as $c) {
            $bind[] = $set[$c] ?? null;
        }
        $bind[] = $wono;
        $bind[] = $bomnoLama;

        $ok = $this->db->query("
            UPDATE {$table}
               SET {$setSql}
             WHERE TRIM(wono) = TRIM(?)
               AND TRIM(COALESCE(bomno, '')) = TRIM(?)
               AND COALESCE(TRIM(status), '') NOT IN ('C', 'E')
        ", $bind);

        if ($ok === false) {
            throw new \Exception($this->prod_errorDb());
        }

        return $count;
    }

    /* Terapkan perubahan header ke seluruh dokumen turunan. */
    private function prod_apply_wo_bom_downstream($wono, $bomnoLama, $bomnoBaru, $nama)
    {
        $wono      = trim((string) $wono);
        $bomnoLama = trim((string) $bomnoLama);
        $bomnoBaru = trim((string) $bomnoBaru);

        $result = ['woe' => 0, 'mr' => 0, 'pbp' => 0, 'bpnm' => 0, 'total' => 0];

        if ($wono === '' || $bomnoLama === '' || $bomnoBaru === '') {
            return $result;
        }

        $bom = $this->db->query("
            SELECT TRIM(docno) AS bomno, idbarang_jadi, nmbarang_jadi,
                   buildfor, buildunit, desc_bom
              FROM sc_trx.workingorder_bom_mst
             WHERE TRIM(docref) = TRIM(?)
               AND TRIM(docno) = TRIM(?)
             LIMIT 1
        ", [$wono, $bomnoBaru])->getRowArray();

        if (!$bom) {
            throw new \Exception('BOM baru ' . $bomnoBaru . ' tidak ditemukan pada WO ' . $wono . '.');
        }

        $nmJadi = trim((string) ($bom['nmbarang_jadi'] ?? ''));

        if ($nmJadi === '') {
            $rowBarang = $this->db->query("
                SELECT TRIM(nmbarang) AS nmbarang
                  FROM sc_mst.mbarang
                 WHERE TRIM(idbarang) = TRIM(?)
                 LIMIT 1
            ", [trim((string) ($bom['idbarang_jadi'] ?? ''))])->getRowArray();

            $nmJadi = trim((string) ($rowBarang['nmbarang'] ?? ''));
        }

        if ($nmJadi === '') {
            $nmJadi = trim((string) ($bom['idbarang_jadi'] ?? ''));
        }

        $set = [
            'bomno'         => $bomnoBaru,
            'desc_bom'      => $bom['desc_bom'] ?? null,
            'idbarang_jadi' => $bom['idbarang_jadi'] ?? null,
            'nmbarang_jadi' => $nmJadi,
            'buildfor'      => $bom['buildfor'] ?? null,
        ];

        $result['woe']  = $this->prod_update_downstream_header('sc_trx.woe', $set, $wono, $bomnoLama, false);
        $result['mr']   = $this->prod_update_downstream_header('sc_trx.materialrelease_mst', $set + ['buildunit' => $bom['buildunit'] ?? null], $wono, $bomnoLama, true);
        $result['pbp']  = $this->prod_update_downstream_header('sc_trx.penerimaanbp_mst', $set + ['buildunit' => $bom['buildunit'] ?? null], $wono, $bomnoLama, true);
        $result['bpnm'] = $this->prod_update_downstream_header('sc_trx.bpnm_mst', $set + ['buildunit' => $bom['buildunit'] ?? null], $wono, $bomnoLama, true);

        $result['total'] = $result['woe'] + $result['mr'] + $result['pbp'] + $result['bpnm'];

        return $result;
    }

    /* Ambil docno draft milik user (authoritative, tidak percaya input client).
       Return : array ['docno'=>..., 'row'=>...] atau null kalau tidak ada. */
    private function prod_ambil_draft($table, $docno, $inputby)
    {
        $sql = "SELECT * FROM " . $table . "
                    WHERE coalesce(inputby,'') = ?
                      AND (? = '' OR trim(docno) = trim(?))
                    ORDER BY inputdate DESC
                    LIMIT 1";

        $row = $this->db->query($sql, [$inputby, $docno, $docno])->getRowArray();

        if (!$row) {
            return null;
        }

        return ['docno' => trim($row['docno']), 'row' => $row];
    }

    /* Verifikasi hasil update lewat READ-BACK.
       Dipakai menggantikan $this->db->affectedRows() yang tidak aman pada
       driver Postgre CI4 ini (bila query gagal, resultID=false sehingga
       pg_affected_rows() melempar TypeError dan error asli tertutup).
       Return : jumlah baris yang cocok dengan status yang diharapkan. */
    /* Verifikasi hasil update lewat READ-BACK (read-back murni).
       Menggantikan $this->db->affectedRows() yang tidak aman pada driver
       Postgre CI4 ini (bila query gagal, resultID=false sehingga
       pg_affected_rows() melempar TypeError dan error asli tertutup). */
    private function prod_hitungStatus($table, $docno, $inputby, $status)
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
    private function prod_errorDb()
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
    private function prod_pesan_db($e)
    {
        $pesan = $e->getMessage();

        if (stripos($pesan, 'NEGATIVE STOCK') !== false) {
            return 'Stok tidak mencukupi. ' . $pesan;
        }

        if (stripos($pesan, 'tidak balance') !== false) {
            return 'Jurnal tidak balance, proses dibatalkan. ' . $pesan;
        }

        if (stripos($pesan, 'belum menghasilkan nilai accounting') !== false) {
            return 'Jurnal accounting belum dapat dibentuk karena nilai accounting nol. '
                . 'Periksa mapping COA journal type dokumen ini. ' . $pesan;
        }

        if (stripos($pesan, 'COA tidak ter-resolve') !== false
            || stripos($pesan, 'tidak ditemukan. account_role') !== false
        ) {
            return 'COA barang belum lengkap. Periksa mapping COA persediaan/jasa barang pada dokumen ini. ' . $pesan;
        }

        if (stripos($pesan, 'duplicate key') !== false) {
            return 'Data sudah ada (duplikat). Silakan muat ulang halaman.';
        }

        if (stripos($pesan, 'foreign key') !== false) {
            return 'Data terkait tidak ditemukan. Periksa kembali pilihan Anda.';
        }

        return 'Proses gagal : ' . $pesan;
    }


    function final_input_materialrelease(){
        $nama = trim($this->session->get('nama'));
        $url_list = base_url('/production/trans/materialrelease');

        /* Halaman form asal submit (add / add_from_woe / reopen). Kalau FINAL gagal,
           user dikembalikan ke form (draft masih ada) supaya pesan error terlihat.
           Redirect ke halaman list membuat pesan tertutup modal "Entry not finished". */
        $ref      = trim((string) $this->request->getServer('HTTP_REFERER'));
        $url_form = base_url('/production/trans/add_materialrelease');

        if ($ref !== ''
            && strpos($ref, base_url('production/trans/')) === 0
            && (stripos($ref, 'add_materialrelease') !== false
                || stripos($ref, 'update_materialrelease') !== false)) {
            $url_form = $ref;
        }

        // docno dari form (opsional). Docno authoritative tetap diambil dari draft di DB.
        $docno = strtoupper(trim($this->request->getPost('docno')));

        // =====================================
        // AMBIL DRAFT MILIK USER
        // =====================================
        $draft = $this->prod_ambil_draft('sc_tmp.materialrelease_mst', $docno, $nama);

        if ($draft === null) {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Draft Material Release tidak ditemukan. Silakan input ulang.')
            );
        }

        $docno = $draft['docno'];
        $logSnapshot = $this->productionLogSnapshot('I.R.A.8', $docno, array('event' => 'FINALIZE'));
        $logAction   = $this->productionLogExists('sc_trx.materialrelease_mst', $docno) ? 'U' : 'I';

        // =====================================
        // VALIDASI STATUS DRAFT
        // =====================================
        $status = strtoupper(trim($draft['row']['status']));

        if ($status !== 'E') {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('warning', 'Dokumen ' . $docno . ' tidak dapat di-final karena statusnya ' . $status . '.')
            );
        }

        // =====================================
        // SINKRONISASI TANGGAL DARI FORM FINAL
        // =====================================
        // Form final ikut mengirim docdate (termasuk dari halaman MR dari WOE
        // yang tidak selalu menyimpan header saat tanggal diubah). Tanggal yang
        // valid diterapkan ke header + detail lalu harga dihitung ulang supaya
        // dokumen tidak terposting memakai tanggal lama.
        $docDatePost = trim((string) $this->request->getPost('docdate'));

        if ($docDatePost !== '') {
            try {
                $docDateSql = $this->prod_normalizeDate($docDatePost);
                $docDateDb  = trim((string) ($draft['row']['docdate'] ?? ''));

                if ($docDateSql !== null && $docDateSql !== $docDateDb) {
                    $this->db->table('sc_tmp.materialrelease_mst')
                        ->where('docno', $docno)
                        ->where('inputby', $nama)
                        ->update([
                            'docdate'    => $docDateSql,
                            'updateby'   => $nama,
                            'updatedate' => date('Y-m-d H:i:s'),
                        ]);

                    $this->db->table('sc_tmp.materialrelease_dtl')
                        ->where('docno', $docno)
                        ->where('inputby', $nama)
                        ->update([
                            'docdate'    => $docDateSql,
                            'updateby'   => $nama,
                            'updatedate' => date('Y-m-d H:i:s'),
                        ]);

                    $this->prod_mr_refresh_harga($docno, $nama);

                    // Dipakai validasi HPP di bawah (q_tmp_materialrelease_hpp_kosong).
                    $draft['row']['docdate'] = $docDateSql;
                }
            } catch (\Throwable $e) {
                return redirect()->to($url_form)->with(
                    'prod_msg',
                    $this->prod_msg('error', $this->prod_pesan_db($e))
                );
            }
        }

        // =====================================
        // VALIDASI KUNCI WO (WO sudah A -> terkunci)
        // =====================================
        $pesanWo = $this->prod_cek_wo_lock($draft['row']['wono']);

        if ($pesanWo !== '') {
            return redirect()->to($url_form)->with('prod_msg', $this->prod_msg('error', $pesanWo));
        }

        // =====================================
        // VALIDASI DETAIL
        // =====================================
        $stat = $this->m_production->q_tmp_materialrelease_dtl_stat($docno, $nama)->getRowArray();

        if (!$stat || (int) $stat['jml'] <= 0) {
            return redirect()->to($url_form)->with(
                'prod_msg',
                $this->prod_msg('error', 'Detail Material Release masih kosong. Tidak dapat di-final.')
            );
        }

        if ((int) $stat['qtyinvalid'] > 0) {
            return redirect()->to($url_form)->with(
                'prod_msg',
                $this->prod_msg('error', 'Masih ada ' . $stat['qtyinvalid'] . ' baris detail dengan QTY 0 / tidak valid.')
            );
        }

        /* =====================================
           SEGARKAN HPP SELURUH DETAIL SEBELUM VALIDASI FINAL
           =====================================
           Memakai policy q_mr_hpp_price() yang sudah aman (avg cost per gudang
           sebagai sumber utama). Tanpa ini, baris detail yang tersimpan dengan
           harga 0 (mis. draft lama / hasil tarik WO saat HPP belum ada) bisa
           lolos validasi lalu gagal saat posting. */
        try {
            $this->prod_mr_refresh_harga($docno, $nama);
        } catch (\Throwable $e) {
            return redirect()->to($url_form)->with(
                'prod_msg',
                $this->prod_msg('error', 'Gagal menyegarkan HPP detail: ' . $this->prod_pesan_db($e))
            );
        }

        // =====================================
        // VALIDASI HPP (avg cost) SEBELUM FINAL
        // =====================================
        // HPP pada tanggal dokumen bisa 0 karena saldo stok pada tanggal tsb
        // minus (data awal belum benar). Trigger DB (aa_mr_harga_fallback)
        // akan memakai HPP terakhir yang tersedia TANPA mengubah docdate.
        // Di sini hanya dipastikan HPP pengganti itu memang ada; bila tidak ada
        // sama sekali, final dibatalkan dengan pesan yang jelas.
        $docdateHdr = trim((string) ($draft['row']['docdate'] ?? ''));

        $hppKosong = $this->m_production
            ->q_tmp_materialrelease_hpp_kosong($docno, $nama, $docdateHdr)
            ->getResultArray();

        if (!empty($hppKosong)) {
            $hppKosongHariIni = $this->m_production
                ->q_tmp_materialrelease_hpp_kosong($docno, $nama, date('Y-m-d'))
                ->getResultArray();

            if (!empty($hppKosongHariIni)) {
                $daftar = array();

                foreach ($hppKosongHariIni as $hk) {
                    $idb = trim((string) ($hk['idbarang'] ?? ''));
                    $nmb = trim((string) ($hk['nmbarang'] ?? ''));
                    $loc = trim((string) ($hk['idlocation'] ?? ''));

                    $daftar[] = ($idb !== '' ? $idb : '-')
                        . ($nmb !== '' ? ' (' . $nmb . ')' : '')
                        . ($loc !== '' ? ' @gudang ' . $loc : '');
                }

                $daftar = array_values(array_unique($daftar));
                $jml    = count($daftar);

                if ($jml > 10) {
                    $daftar = array_slice($daftar, 0, 10);
                    $daftar[] = 'dan ' . ($jml - 10) . ' item lainnya';
                }

                return redirect()->to($url_form)->with(
                    'prod_msg',
                    $this->prod_msg('error',
                        'Tidak dapat di-final: HPP untuk item berikut belum tersedia pada tanggal dokumen'
                        . ($docdateHdr !== '' ? ' (' . date('d-m-Y', strtotime($docdateHdr)) . ')' : '')
                        . ' maupun sampai ' . date('d-m-Y') . ' : ' . implode(', ', $daftar)
                        . '. Input dulu penerimaan/saldo awal untuk item tersebut, atau pilih gudang lain.')
                );
            }

            // HPP tanggal dokumen 0 tetapi HPP terakhir tersedia -> trigger DB
            // memakai HPP terakhir. Catat jejaknya untuk kebutuhan rebalance.
            $logDaftar = array();

            foreach ($hppKosong as $hk) {
                $logDaftar[] = trim((string) ($hk['idbarang'] ?? '')) . ' qty=' . trim((string) ($hk['qty'] ?? ''));
            }

            log_message('warning', 'final_input_materialrelease [' . $docno . '] HPP tgl '
                . $docdateHdr . ' kosong, memakai HPP terakhir per ' . date('Y-m-d') . ' : '
                . implode('; ', $logDaftar));
        }

        // =====================================
        // UNIQUEID DETAIL (untuk verifikasi harga setelah posting)
        // =====================================
        $detailUniqueids = array();

        $dtlUid = $this->db->query(
            "SELECT BTRIM(uniqueid) AS uniqueid
               FROM sc_tmp.materialrelease_dtl
              WHERE BTRIM(docno) = BTRIM(?)
                AND COALESCE(inputby, '') = ?",
            [$docno, $nama]
        )->getResultArray();

        foreach ($dtlUid as $u) {
            $uid = trim((string) ($u['uniqueid'] ?? ''));

            if ($uid !== '') {
                $detailUniqueids[] = $uid;
            }
        }

        // =====================================
        // UPDATE HEADER + SET STATUS FINAL
        // =====================================
        $keterangan = strtoupper(trim((string) $this->request->getPost('keterangan')));
        $batchno    = strtoupper(trim($this->request->getPost('batchno')));
        $bagian     = strtoupper(trim($this->request->getPost('bagian')));
        $tabno      = strtoupper(trim($this->request->getPost('tabno')));

        $builder = $this->db->table('sc_tmp.materialrelease_mst');

        $this->db->transStart();

        try {
            // Mode edit (reopen): posting lama masih ada di sc_trx/stkblc.
            // Hapus lebih awal di transaksi yang sama agar recalc harga pada
            // trigger header tidak menghitung pergerakan dokumen ini sendiri.
            // Trigger final edit tetap melakukan DELETE yang sama (idempotent).
            $docnotmpEdit = trim((string) ($draft['row']['docnotmp'] ?? ''));

            if ($docnotmpEdit !== '') {
                $this->db->table('sc_trx.materialrelease_dtl')
                    ->where('docno', $docnotmpEdit)
                    ->delete();

                $this->db->table('sc_trx.materialrelease_mst')
                    ->where('docno', $docnotmpEdit)
                    ->delete();
            }

            // update data header dulu (tanpa status)
            $builder->where('docno', $docno);
            $builder->where('inputby', $nama);
            $builder->update([
                'keterangan' => $keterangan,
                'batchno'    => $batchno,
                'bagian'     => $bagian,
                'tabno'      => $tabno,
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ]);

            // set FINAL dengan pengaman status (mencegah double final)
            $builder->where('docno', $docno);
            $builder->where('inputby', $nama);
            $builder->where('status', 'E');
            $builder->update([
                'status'     => 'F',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama
            ]);

            $errDb = $this->prod_errorDb();

            if ($errDb !== '') {
                $this->db->transRollback();

                return redirect()->to($url_form)->with(
                    'prod_msg',
                    $this->prod_msg('error', 'Proses gagal : ' . $errDb)
                );
            }
            $terpengaruh = $this->prod_hitungStatus('sc_trx.materialrelease_mst', $docno, null, 'F');

            if ($terpengaruh <= 0) {
                $this->db->transRollback();

                return redirect()->to($url_list)->with(
                    'prod_msg',
                    $this->prod_msg('warning', 'Dokumen ' . $docno . ' sudah di-final oleh proses lain.')
                );
            }

            // Pengaman: harga hasil copy ke sc_trx tidak boleh 0 / negatif.
            // (Mencegah posting nilai 0 bila trigger DB memakai recalc lama.)
            if (!empty($detailUniqueids)) {
                $ph = implode(',', array_fill(0, count($detailUniqueids), '?'));

                $bad = $this->db->query(
                    "SELECT COUNT(*) AS jml
                       FROM sc_trx.materialrelease_dtl
                      WHERE uniqueid IN ($ph)
                        AND UPPER(BTRIM(COALESCE(doctype_detail, 'MATERIAL'))) = 'MATERIAL'
                        AND COALESCE(harga, 0) <= 0",
                    $detailUniqueids
                )->getRowArray();

                if ((int) ($bad['jml'] ?? 0) > 0) {
                    $this->db->transRollback();

                    return redirect()->to($url_form)->with(
                        'prod_msg',
                        $this->prod_msg('error',
                            'Tidak dapat di-final: harga (HPP) baris material masih 0 / negatif setelah posting. '
                            . 'Periksa nilai persediaan (stkblc) atau jalankan patch HPP Material Release.')
                    );
                }
            }

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return redirect()->to($url_form)->with(
                'prod_msg',
                $this->prod_msg('error', $this->prod_pesan_db($e))
            );
        }

        if ($this->db->transStatus() === false) {
            return redirect()->to($url_form)->with(
                'prod_msg',
                $this->prod_msg('error', 'Final Material Release gagal diproses.')
            );
        }

        // bersihkan penanda error lama
        $this->db->table('sc_mst.trxerror')
            ->where('userid', $nama)
            ->where('modul', 'I.R.A.8')
            ->delete();

        $this->productionLogWrite($docno, $logAction, 'I.R.A.8', array_merge($logSnapshot, array(
            'status' => 'F',
            'event'  => 'FINALIZE',
        )));

        return redirect()->to($url_list)->with(
            'prod_msg',
            $this->prod_msg('success', 'Material Release ' . $docno . ' berhasil di-final.')
        );
    }

    public function get_materialrelease_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_production->q_tmp_materialrelease_dtl(" and uniqueid='$id'");

        if (!$data) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Data tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        ]);
    }


    public function delete_materialrelease_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.materialrelease_dtl');
        $nama = trim(session()->get('nama'));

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

            // Ambil docno dari salah satu detail yang akan dihapus
            $firstId = $ids[0];

            $row = $db->table('sc_tmp.materialrelease_dtl')
                ->select('docno')
                ->where('uniqueid', $firstId)
                ->where('inputby', $nama)
                ->get()
                ->getRow();

            if (!$row) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            $docno = $row->docno;

            // =========================
            // VALIDASI HEADER : hanya draft (E) yang boleh diubah
            // dan WO belum completed (A)
            // =========================
            $header = $this->m_production->q_tmp_materialrelease_doc($docno, $nama)->getRowArray();

            if (!$header) {
                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen tidak ditemukan / bukan milik Anda.'
                ]);
            }

            if (strtoupper(trim($header['status'])) !== 'E') {
                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen sudah di-final, detail tidak dapat diubah.'
                ]);
            }

            $pesanWo = $this->prod_cek_wo_lock($header['wono']);

            if ($pesanWo !== '') {
                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => $pesanWo
                ]);
            }

            $logSnapshot = $this->productionLogSnapshot('I.R.A.8', $docno, array(
                'event'        => 'DELETE_DETAIL',
                'ids'          => $ids,
                'deleted_data' => $this->productionLogRowsByIds('sc_tmp.materialrelease_dtl', 'uniqueid', $ids),
            ));

            $builder
                ->whereIn('uniqueid', $ids)
                ->where('inputby', $nama)
                ->delete();

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }


            // $totals = $db->query("
            //     SELECT
            //         COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'MATERIAL' THEN totalcost ELSE 0 END),0) AS ttlmaterial,
            //         COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'COST' THEN totalcost ELSE 0 END),0) AS ttlcost,
            //         COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'WIP' THEN totalcost ELSE 0 END),0) AS ttlwip
            //     FROM sc_tmp.materialrelease_dtl
            //     WHERE docno = ?
            // ", [$docno])->getRowArray();

            // $ttlmaterial = (float)$totals['ttlmaterial'];
            // $ttlcost     = (float)$totals['ttlcost'];
            // $ttlwip      = (float)$totals['ttlwip'];
            // $ttlprice    = $ttlmaterial + $ttlcost + $ttlwip;

            // $db->table('sc_tmp.materialrelease_mst')
            //     ->where('docno', $docno)
            //     ->update([
            //         'ttlmaterial' => $ttlmaterial,
            //         'ttlcost'     => $ttlcost,
            //         'ttlwip'      => $ttlwip,
            //         'ttlprice'    => $ttlprice,
            //         'updateby'    => $nama,
            //         'updatedate'  => date('Y-m-d H:i:s')
            //     ]);

            $db->transCommit();

            $this->productionLogWrite($docno, 'D', 'I.R.A.8', array_merge($logSnapshot, array(
                'status' => 'DELETED_DETAIL',
                'event'  => 'DELETE_DETAIL',
            )));

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data Material Release Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $this->prod_pesan_db($e)
            ]);
        }
    }

    public function update_materialrelease_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* Dipakai blok penanganan error di bawah (sebelumnya variabel ini belum
           didefinisikan sehingga pesan gagal reopen memicu "Undefined variable". */
        $url_list = base_url('production/trans/materialrelease');

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/materialrelease'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/materialrelease')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.materialrelease_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to(
                base_url('production/trans/materialrelease')
            )->with(
                'error',
                'Document tidak ditemukan'
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.8', trim($docno), array('event' => 'OPEN_EDIT'));

        // =====================================
        // VALIDASI PEMILIK DOKUMEN
        // =====================================
        if (trim($dtl['inputby']) !== $nama) {

            return redirect()->to(
                base_url('production/trans/materialrelease')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat diubah.')
            );
        }

        // =====================================
        // VALIDASI KUNCI WO (WO sudah A -> terkunci)
        // =====================================
        $pesanWo = $this->prod_cek_wo_lock($dtl['wono']);

        if ($pesanWo !== '') {

            return redirect()->to(
                base_url('production/trans/materialrelease')
            )->with(
                'prod_msg',
                $this->prod_msg('error', $pesanWo)
            );
        }

        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {

            $info = [

                'status'     => 'E',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,

            ];

            // =====================================
            // UPDATE (pengaman status : hanya F/P yang boleh dibuka edit)
            // =====================================
            $this->db
                ->table('sc_trx.materialrelease_mst')
                ->where('docno', trim($docno))
                ->whereIn('status', ['F', 'P'])
                ->update($info);

            // =====================================
            // SUCCESS
            // =====================================
            $errDb = $this->prod_errorDb();

            if ($errDb !== '') {
                $this->db->transRollback();

                return redirect()->to($url_list)->with(
                    'prod_msg',
                    $this->prod_msg('error', 'Proses gagal : ' . $errDb)
                );
            }
            if ($this->prod_hitungStatus('sc_trx.materialrelease_mst', $docno, null, 'E') > 0) {
                $this->productionLogWrite(trim($docno), 'E', 'I.R.A.8', array_merge($logSnapshot, array(
                    'status' => 'E',
                    'event'  => 'OPEN_EDIT',
                )));

                return redirect()->to(
                    base_url('production/trans/add_materialrelease')
                )->with(
                    'prod_msg',
                    $this->prod_msg('success', 'Material Release ' . trim($docno) . ' berhasil dibuka untuk edit.')
                );
            }

            // =====================================
            // FAILED
            // =====================================
            return redirect()->to(
                base_url('production/trans/materialrelease')
            )->with(
                'prod_msg',
                $this->prod_msg('warning', 'Dokumen berubah oleh proses lain. Silakan muat ulang.')
            );
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/materialrelease')
        )->with(
            'prod_msg',
            $this->prod_msg('warning', 'Document sedang diproses user lain.')
        );
    }

    function detail_materialrelease_()
    {
        /* Penambahan Squence */
        $data['title']="Detail Material Release";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('production/trans/materialrelease'));
        }
        $kodemenu='I.R.A.8'; $versirelease='I.R.A.8/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.8'";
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
        $param = " and coalesce(docno,'') = " . $this->db->escape($decoded_docno);
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_production->q_trx_materialrelease_mst($param)->getRowArray();

        /* ===== AKSES HAPUS: a_delete + status F + inputby = login ===== */
        $aksesHapus = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), $kodemenu)->getRowArray();
        $data['canDelete'] = !empty($aksesHapus)
            && trim((string) ($aksesHapus['a_delete'] ?? '')) === 't'
            && strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))) === 'F'
            && trim((string) ($data['dtldata']['inputby'] ?? '')) === $nama;

        return $this->template->render('production/materialrelease/v_detail_materialrelease',$data);
    }

    public function cancel_materialrelease_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));
        $url_list = base_url('production/trans/materialrelease');

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error', 'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.');
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.')
            );
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Parameter dokumen tidak lengkap.')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        if (!ctype_xdigit($id)) {

            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Parameter dokumen tidak valid.')
            );
        }

        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.materialrelease_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Document tidak ditemukan.')
            );
        }

        // =====================================
        // VALIDASI PEMILIK DOKUMEN
        // =====================================
        if (trim($dtl['inputby']) !== $nama) {

            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat dicancel.')
            );
        }

        // =====================================
        // VALIDASI KUNCI WO (WO sudah A -> terkunci)
        // =====================================
        $pesanWo = $this->prod_cek_wo_lock($dtl['wono']);

        if ($pesanWo !== '') {

            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', $pesanWo)
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.8', trim($docno), array('event' => 'CANCEL'));


        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {
            $info = [

                'status'     => 'C',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,

            ];

// =====================================
// START TRANSACTION
// =====================================
            $this->db->transStart();

            try {
// =====================================
// UPDATE MASTER (pengaman status : hanya F/P yang boleh jadi C)
// =====================================
                $this->db
                    ->table('sc_trx.materialrelease_mst')
                    ->where('docno', trim($docno))
                    ->whereIn('status', ['F', 'P'])
                    ->update($info);

                $errDb = $this->prod_errorDb();

                if ($errDb !== '') {
                    $this->db->transRollback();

                    return redirect()->to($url_list)->with(
                        'prod_msg',
                        $this->prod_msg('error', 'Proses gagal : ' . $errDb)
                    );
                }
                if ($this->prod_hitungStatus('sc_trx.materialrelease_mst', $docno, null, 'C') <= 0) {
                    $this->db->transRollback();

                    return redirect()->to($url_list)->with(
                        'prod_msg',
                        $this->prod_msg('warning', 'Dokumen sudah dicancel / berubah oleh proses lain.')
                    );
                }

// =====================================
// UPDATE DETAIL
// =====================================
                $this->db
                    ->table('sc_trx.materialrelease_dtl')
                    ->where('docno', trim($docno))
                    ->update($info);

// =====================================
// COMMIT
// =====================================
                $this->db->transComplete();
            } catch (\Throwable $e) {
                $this->db->transRollback();

                return redirect()->to($url_list)->with(
                    'prod_msg',
                    $this->prod_msg('error', $this->prod_pesan_db($e))
                );
            }

// =====================================
// RESULT
// =====================================
            if ($this->db->transStatus() === false) {

                return redirect()->to($url_list)->with(
                    'prod_msg',
                    $this->prod_msg('error', 'Gagal cancel document.')
                );
            }

            $this->productionLogWrite(trim($docno), 'C', 'I.R.A.8', array_merge($logSnapshot, array(
                'status' => 'C',
                'event'  => 'CANCEL',
            )));

            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('success', 'Material Release ' . trim($docno) . ' berhasil dicancel.')
            );
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to($url_list)->with(
            'prod_msg',
            $this->prod_msg('warning', 'Document tidak bisa dicancel (status ' . $status . ').')
        );
    }

















    /* PENERIMAAN BARANG PRODUKSI  */

    public function penerimaanbp()
    {
        $data['title']="Penerimaan Barang Produksi";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.9'; $versirelease='I.R.A.9/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.9'";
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
        /* Flash message dari proses FINAL / CANCEL (Sprint 2) */
        $flash = session()->getFlashdata('prod_msg');
        $data['message'] = $this->prod_msg_html($flash) . $data['message'];

        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_tmp_penerimaanbp_mst($param);
        $logindate = trim($this->session->get('logindate'));

        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('production/trans/clear_penerimaanbp_Tmp');
            $urlnext = base_url('production/trans/add_penerimaanbp');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.R.A.9';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('/production/penerimaanbp/v_penerimaanbp',$data);
    }

    function list_penerimaanbp_mst(){

        $list = $this->m_production->get_trx_penerimaanbp_mst_view();

        $data = array();
        $no   = $_POST['start'];

        $kmenu = 'I.R.A.9';

        $nama = trim($this->session->get('nama'));
        $role = trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] =
            $this->m_role
                ->detail_user_akses($role, $kmenu)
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

        $canInput =
            isset($datadtl['dtl_akses']['a_input']) &&
            trim($datadtl['dtl_akses']['a_input']) === 't';

        $canDelete =
            isset($datadtl['dtl_akses']['a_delete']) &&
            trim($datadtl['dtl_akses']['a_delete']) === 't';

        foreach ($list as $lm) {

            $no++;

            $row = array();

            $status   = strtoupper(trim($lm->status));
            $docno    = trim($lm->docno);
            $docnoHex = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $deleteBtn = '';

            // =====================================
            // UPDATE
            // =====================================
            if ($canUpdate  && trim($lm->inputby) == $nama && $status=='F') {

                $updateBtn = '
                <a class="dropdown-item bg-warning"
                   href="' . base_url('production/trans/update_penerimaanbp_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Update Penerimaan Barang Produksi : ' . $docno . '\')">

                    <i class="fa fa-edit"></i> Update

                </a>';
            }

            // =====================================
            // DETAIL
            // =====================================
            if ($canView) {

                $detailBtn = '
                <a class="dropdown-item"
                   style="background-color:#3badf6;"
                   href="' . base_url('production/trans/detail_penerimaanbp_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">

                    <i class="fa fa-eye"></i> Detail

                </a>';
            }


            /* Tombol Cancel dihapus dari list — sudah digantikan tombol Hapus
               pada halaman detail (status F + inputby = login). */

            // =====================================
            // RULE STATUS
            // =====================================
            $menuContent = '';

            if ($status === 'P' || $status === 'C') {

                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canDelete) $menuContent .= $deleteBtn;
            }

            // =====================================
            // DROPDOWN
            // =====================================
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

                $dropdownMenu = '';
            }

            // =====================================
            // STATUS BADGE
            // =====================================
            $badgeClass = 'badge-primary'; // Default

            switch ($status) {

                case 'C':
                    $badgeClass = 'badge-danger';
                    break;

                case 'E':
                    $badgeClass = 'badge-warning';
                    break;

                case 'F':
                    $badgeClass = 'badge-info';
                    break;

                case 'A':
                    $badgeClass = 'badge-success';
                    break;

                default:
                    $badgeClass = 'badge-secondary';
                    break;
            }

            $statusLabel = isset($lm->nmstatus)
                ? $lm->nmstatus
                : $status;

            // =====================================
            // ROW DATA
            // =====================================
            $row[] = $no;
            $row[] = $dropdownMenu;

            $row[] = $lm->docno;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->idbarang_jadi;

            $row[] = $lm->nmbarang;

            $row[] = $lm->buildfor;
            $row[] = $lm->buildunit;


            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;

            $row[] = $lm->inputby;
            $row[] = $this->prod_fmt_inputdate($lm->inputdate);
            $row[] = $this->prod_fmt_inputdate($lm->updatedate);

            $row[] = '<div class="text-center">'
                . '<span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">'
                . htmlspecialchars($statusLabel)
                . '</span>'
                . '</div>';

            $data[] = $row;
        }

        $output = array(

            "draw" => $_POST['draw'],

            "recordsTotal" =>
                $this->m_production
                    ->trx_penerimaanbp_mst_view_count_all(),

            "recordsFiltered" =>
                $this->m_production
                    ->trx_penerimaanbp_mst_view_count_filtered(),

            "data" => $data,
        );

        echo $this->fiky_encryption->jDatatable($output);
    }

    function add_penerimaanbp(){

        $data['title']="Input Standart Cost";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.9'; $versirelease='I.R.A.9/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.R.A.9'";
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
        $data['mst'] = $this->m_production->q_tmp_penerimaanbp_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));


        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/penerimaanbp'));
        }
        // =================================s

        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_production->q_tmp_penerimaanbp_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('production/penerimaanbp/v_add_penerimaanbp',$data);
    }

    function showing_tmp_penerimaanbp_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno) . " and inputby='$nama'";
        $data = $this->m_production->q_tmp_penerimaanbp_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_trx_penerimaanbp_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno);
        $data = $this->m_production->q_trx_penerimaanbp_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function getBranchInfo_penerimaanbp()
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

        // mapping nmbranch â†’ kode suffix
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
        $prefix = trim($konfigurasiUmum[0]['penerimaanbarangprod']) ?? '';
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

    public function getNextSuffix_penerimaanbp_mst()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.penerimaanbp_mst')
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


    public function save_penerimaanbp_from_wo()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        // $doctype_detail = strtoupper(trim($this->request->getPost('doctype_detail')));
        $docdate = trim($this->request->getPost('docdate'));
        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }


        if (!$docdate) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tanggal Dokumen belum diisi'
            ]);
        }

        // =========================
        // VALIDASI WO (Sprint 2)
        // Hanya WO status FINAL (F) yang boleh ditarik.
        // WO yang sudah COMPLETED (A) tidak boleh ditarik lagi.
        // =========================
        $wono = trim($this->request->getPost('wono'));

        $pesanWo = $this->prod_cek_wo($wono);

        if ($pesanWo !== '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => $pesanWo
            ]);
        }
        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.penerimaanbp_mst');
        $builderDetail = $db->table('sc_tmp.penerimaanbp_dtl');
        $oldWoeno  = trim($this->request->getPost('old_woeno'));
        $woeno = trim($this->request->getPost('woeno'));
        $wono  = trim($this->request->getPost('wono'));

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
                'doctype'    => 'penerimaanbp',
                'cabang'     => trim($this->request->getPost('cabang')),
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => trim($this->request->getPost('docdate')),
                'woeno'     => trim($this->request->getPost('woeno')),
                'wono'     => trim($this->request->getPost('wono')),
                'bomno'     => trim($this->request->getPost('bomno')),
                'idbarang_jadi'     => trim($this->request->getPost('idbarang_jadi')),
                'nmbarang_jadi'     => trim($this->request->getPost('nmbarang_jadi')),
                // 'buildfor'    => trim($this->request->getPost('buildfor')),
                'batchno'    => trim($this->request->getPost('batchno')),
                // 'buildunit'    => trim($this->request->getPost('buildunit')),
                'idlocation'    => trim($this->request->getPost('idlocation')),
                'nmlocation'    => trim($this->request->getPost('nmlocation')),
                'bagian'    => trim($this->request->getPost('bagian')),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                'status'     => 'E',
                'keterangan' => strtoupper(trim($this->request->getPost('keterangan'))),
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

            $updateHeader = $builderHeader
                ->where('docno',$docno)
                ->where('inputby',$nama)
                ->update([

                    'woeno'        => trim($this->request->getPost('woeno')),
                    'wono'         => trim($this->request->getPost('wono')),
                    'bomno'        => trim($this->request->getPost('bomno')),
                    'idbarang_jadi'=> trim($this->request->getPost('idbarang_jadi')),
                    'nmbarang_jadi'=> trim($this->request->getPost('nmbarang_jadi')),
                    // 'buildfor'     => trim($this->request->getPost('buildfor')),
                    // 'buildunit'    => trim($this->request->getPost('buildunit')),
                    'batchno'      => trim($this->request->getPost('batchno')),
                    'bagian'       => trim($this->request->getPost('bagian')),
                    'idlocation'   => trim($this->request->getPost('idlocation')),
                    'nmlocation'   => trim($this->request->getPost('nmlocation')),
                    'keterangan'   => strtoupper(trim($this->request->getPost('keterangan'))),
                    'updateby'     => $nama,
                    'updatedate'   => date('Y-m-d H:i:s')
                ]);

            if (!$updateHeader) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }
        }


        // =========================
        // HAPUS DETAIL GENERATE WOE LAMA
        // =========================

        // =========================
        // BERSIHKAN DETAIL DOKUMEN INI SEBELUM GENERATE ULANG DARI WO
        // (idempoten: tarik ulang / double-click tidak menghasilkan baris ganda)
        // =========================
        $delete = $builderDetail
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->delete();

        if (!$delete) {

            $error = $db->error();

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => $error['message']
            ]);
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================

        $wono = trim($this->request->getPost('wono'));

        // $list = $db->query("
        //     SELECT *
        //     FROM sc_trx.workingorder_bom_dtl
        //     WHERE trim(docref)=trim(?)
        // ",[$wono])->getResult();

        $list = $db->query("
            SELECT
                bm.*,
                COALESCE(NULLIF(TRIM(bm.nmbarang_jadi), ''), TRIM(mb.nmbarang)) AS nmbarang,
                CASE
                    WHEN COALESCE(bm.buildfor, 0) = 0 THEN 0
                    ELSE COALESCE(bm.ttlprice, 0) / bm.buildfor
                END AS harga
            FROM sc_trx.workingorder_bom_mst bm
            LEFT JOIN sc_mst.mbarang mb
                ON TRIM(mb.idbarang) = TRIM(bm.idbarang_jadi)
            WHERE TRIM(bm.docref)=TRIM(?)
        ", [
            $wono
        ])->getResult();

        if(empty($list)) {
            $db->transRollback();

            return $this->response->setJSON([
                'success'=>false,
                'message'=>'Detail WO tidak ditemukan.'
            ]);
        }

        foreach($list as $row){

            // uniqueid deterministik -> aman diulang, tidak menghasilkan baris ganda.
            // docno = nomor BOM (komponen PK), jadi aman bila 1 WO punya >1 barang jadi.
            $rawUnique = $docno . '|' . trim($row->idbarang_jadi) . '|MATERIAL|' . trim($row->docno);
            $harga = $row->harga;
            $qty   = $row->buildfor;
            $nilai = $qty * $harga;

            $insert = $builderDetail->insert([

                'docno'=>$docno,
                'docref'=>trim($this->request->getPost('woeno')),
                // Barang JADI tetap ditandai MATERIAL agar tetap ter-posting oleh sync PBP.
                'doctype_detail'=> 'MATERIAL',

                'cabang'=>trim($this->request->getPost('cabang')),
                'idbarang'=>trim($row->idbarang_jadi),
                'nmbarang'=>$row->nmbarang,
                'unit'=>$row->buildunit,
                'qty'=>$row->buildfor,
                'description'=>$row->desc_bom,
                'issub'=> 'F',
                'harga' => $harga,
                'nilai' => $nilai,
                // 'spec'=>$row->spec,

                'inputby'=>$nama,
                'inputdate'=>date('Y-m-d H:i:s'),

                'uniqueid'=>hash('sha256',$rawUnique)

            ]);

            if (!$insert) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }

        }

        $total = $db->query("
            SELECT COALESCE(SUM(nilai),0) AS ttlprice
            FROM sc_tmp.penerimaanbp_dtl
            WHERE docno = ? and inputby = ?
        ", [$docno, $nama])->getRow();

        $db->table('sc_tmp.penerimaanbp_mst')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
                'ttlprice'   => $total->ttlprice,
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ]);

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


    public function save_penerimaanbp_mst()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        // $doctype_detail = strtoupper(trim($this->request->getPost('doctype_detail')));

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }


        // if (!$doctype_detail) {
        //     return $this->response->setJSON([
        //         'success' => false,
        //         'message' => 'Tipe Detail tidak ditemukan'
        //     ]);
        // }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.penerimaanbp_mst');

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
                'doctype'    => 'penerimaanbp',
                'cabang'     => trim($this->request->getPost('cabang')),
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => trim($this->request->getPost('docdate')),
                'woeno'     => trim($this->request->getPost('woeno')),
                'wono'     => trim($this->request->getPost('wono')),
                'bomno'     => trim($this->request->getPost('bomno')),
                'idbarang_jadi'     => trim($this->request->getPost('idbarang_jadi')),
                'nmbarang_jadi'     => trim($this->request->getPost('nmbarang_jadi')),
                // 'buildfor'    => trim($this->request->getPost('buildfor')),
                'batchno'    => trim($this->request->getPost('batchno')),
                // 'buildunit'    => trim($this->request->getPost('buildunit')),
                'idlocation'    => trim($this->request->getPost('idlocation')),
                'nmlocation'    => trim($this->request->getPost('nmlocation')),
                'bagian'    => trim($this->request->getPost('bagian')),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                'tabno'      => trim($this->request->getPost('tabno')),
                'status'     => 'E',
                'keterangan' => strtoupper(trim($this->request->getPost('keterangan'))),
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

            // =========================
            // UPDATE HEADER (draft) SAAT SIMPAN DETAIL
            // Kolom mengikuti yang di-update di final_input_penerimaanbp
            // supaya keterangan/batchno/bagian/tabno tidak hilang
            // =========================
            $headerUpdate = [
                'keterangan' => strtoupper(trim((string) $this->request->getPost('keterangan'))),
                'batchno'    => trim((string) $this->request->getPost('batchno')),
                'bagian'     => trim((string) $this->request->getPost('bagian')),
                'tabno'      => trim((string) $this->request->getPost('tabno')),
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ];

            // idlocation/nmlocation hanya diikutkan bila dikirim
            $postLoc = trim((string) $this->request->getPost('idlocation'));
            if ($postLoc !== '') {
                $headerUpdate['idlocation'] = $postLoc;
                $headerUpdate['nmlocation'] = trim((string) $this->request->getPost('nmlocation'));
            }

            $updateHeader = $db->table('sc_tmp.penerimaanbp_mst')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->update($headerUpdate);

            if (!$updateHeader) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================
        $uniqueid = $this->request->getPost('uniqueid');
        // $idbarang    = strtoupper(trim($this->request->getPost('idbarang')));
        $nmbarang    = strtoupper(trim($this->request->getPost('nmbarang')));
        $unit        = strtoupper(trim($this->request->getPost('unit')));
        $qty         = $this->request->getPost('qty');
        $harga         = $this->request->getPost('harga');
        $nilai         = $this->request->getPost('nilai');
        $issub = $this->request->getPost('issub') == 'T' ? 'T' : 'F';
        // $issub         = $this->request->getPost('issub');
        // $spec = $this->request->getPost('spec');
        $description = strtoupper(trim($this->request->getPost('description')));

        $idbarang     = null;
        // $nmbarang     = null;

        // $idbarangBom  = null;
        // $nmbarangBom  = null;

        if($issub == 'T'){

            $idbarang    = trim($this->request->getPost('idbarang'));
            // $nmbarang    = trim($this->request->getPost('nmbarang'));

        }
        else{

            $idbarang = trim($this->request->getPost('idbarang_bom'));
            // $nmbarangBom = trim($this->request->getPost('nmbarang'));

        }


        if (!$idbarang) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Item belum dipilih'
            ]);
        }

        $builderDetail = $db->table('sc_tmp.penerimaanbp_dtl');

        // =========================
        // CEK DUPLIKASI
        // =========================
        $builderDuplicate = $builderDetail
            ->where('docno', $docno)
            // ->where('doctype_detail', $doctype_detail)
            ->where('idbarang', $idbarang)
            ->where('nmbarang', $nmbarang)
            ->where('unit', $unit)
            ->where('inputby', $nama)
            ->where('description', $description);

        if ($uniqueid) {
            $builderDuplicate->where('uniqueid !=', $uniqueid);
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
                ->where('uniqueid', $uniqueid)
                ->where('inputby', $nama)
                ->where('docno', $docno)
                ->update([
                    // 'doctype_detail' => $doctype_detail,
                    'cabang'=>trim($this->request->getPost('cabang')),
                    'idbarang'       => $idbarang,
                    'nmbarang'       => $nmbarang,
                    // 'idbarang_bom'       => $idbarangBom,
                    // 'nmbarang_bom'       => $nmbarangBom,
                    'unit'           => $unit,
                    'docdate'        => trim($this->request->getPost('docdate')),
                    'qty'            => $qty,
                    'harga'            => $harga,
                    'nilai'            => $nilai,
                    'issub'            => $issub,
                    'description'    => $description,
                    'updateby'       => $nama,
                    'updatedate'     => date('Y-m-d H:i:s')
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

            $itemUnique = $idbarang;
            $rawUnique = $itemUnique . '|' . $docno . '|' . $inputdate;
            $uniqueid  = hash('sha256', $rawUnique);

            $insertDetail = $builderDetail->insert([
                'docno'          => $docno,
                // 'doctype_detail' => $doctype_detail,
                'cabang'=>trim($this->request->getPost('cabang')),
                'idbarang'       => $idbarang,
                'nmbarang'       => $nmbarang,
                // 'idbarang_bom'       => $idbarangBom,
                // 'nmbarang_bom'       => $nmbarangBom,
                'unit'           => $unit,
                'docdate'        => trim($this->request->getPost('docdate')),
                'qty'            => $qty,
                'issub'            => $issub,
                'harga'            => $harga,
                'nilai'            => $nilai,
                // 'standartcost'   => $standartcost,
                // 'totalcost'      => $totalcost,
                'description'    => $description,
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s'),
                'uniqueid'       => $uniqueid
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

        $total = $db->query("
            SELECT COALESCE(SUM(nilai),0) AS ttlprice
            FROM sc_tmp.penerimaanbp_dtl
            WHERE docno = ? and inputby = ?
        ", [$docno, $nama])->getRow();

        $db->table('sc_tmp.penerimaanbp_mst')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
                'ttlprice'   => $total->ttlprice,
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ]);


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



    function clear_penerimaanbp_Tmp()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_tmp_penerimaanbp_mst($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('production/trans/penerimaanbp'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('production/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logRow = $dtl->getRowArray();
        $logDocno = trim((string) ($logRow['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.9', $logDocno, array('event' => 'CLEAR'));
        $builder = $this->db->table('sc_tmp.penerimaanbp_mst');
        $builder_dtl = $this->db->table('sc_tmp.penerimaanbp_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();

            $this->productionLogWrite($logDocno, 'D', 'I.R.A.9', array_merge($logSnapshot, array(
                'status' => 'DELETED',
                'event'  => 'CLEAR_DRAFT',
            )));

            return redirect()->to(base_url('production/trans/penerimaanbp'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                $builder->where('inputby',$nama);
                $builder->delete();
                $builder_dtl->where('inputby',$nama);
                $builder_dtl->delete();

                $this->productionLogWrite($logDocno, 'C', 'I.R.A.9', array_merge($logSnapshot, array(
                    'status' => 'C',
                    'event'  => 'CLEAR_EDIT',
                )));

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('production/trans/penerimaanbp'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('production/trans/penerimaanbp'));
        }

    }


    //MATERIAL
    function list_tmp_penerimaanbp_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_penerimaanbp_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueid;
            //item
            $row[] = '
            <div class="text-center">
                <input type="checkbox" disabled ' . (trim($lm->issub) === 'T' ? 'checked' : '') . '>
            </div>
            ';
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->spec;
            $row[] = '<div class="ratakanan" data-export="'.$lm->qty.'">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan" data-export="'.$lm->harga.'">'. number_format($lm->harga, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan" data-export="'.$lm->nilai.'">'. number_format($lm->nilai, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_penerimaanbp_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_penerimaanbp_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /* =========================================================
     * Grid detail Penerimaan Barang Jadi (BP) — JSON
     * Dipakai oleh inline grid ala pmk_brng
     * (assets/pagejs/production/penerimaanbp/penerimaanbp_grid.js).
     * ========================================================= */
    public function list_penerimaanbp_dtl_grid()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $param = " and coalesce(inputby,'') = " . $this->db->escape($nama)
            . " order by idurut asc";

        $list  = $this->m_production->q_tmp_penerimaanbp_dtl($param)->getResultArray();
        $items = array();

        foreach ($list as $lm) {
            $qty   = (float) ($lm['qty'] ?? 0);
            $harga = (float) ($lm['harga'] ?? 0);
            $nilai = (float) ($lm['nilai'] ?? ($qty * $harga));

            $items[] = array(
                'uniqueid'    => trim((string) ($lm['uniqueid'] ?? '')),
                'idurut'      => trim((string) ($lm['idurut'] ?? '')),
                'issub'       => (trim((string) ($lm['issub'] ?? '')) === 'T') ? 'T' : 'F',
                'idbarang'    => trim((string) ($lm['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($lm['nmbarang'] ?? '')),
                'spec'        => trim((string) ($lm['spec'] ?? '')),
                'qty'         => $qty,
                'unit'        => trim((string) ($lm['unit'] ?? '')),
                'harga'       => $harga,
                'nilai'       => $nilai,
                'description' => trim((string) ($lm['description'] ?? '')),
            );
        }

        return $this->response->setJSON(array(
            'status' => true,
            'total'  => count($items),
            'items'  => $items,
        ));
    }

    function list_trx_penerimaanbp_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_penerimaanbp_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = '
            <div class="text-center">
                <input type="checkbox" disabled ' . (trim($lm->issub) === 'T' ? 'checked' : '') . '>
            </div>
            ';
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->spec;
            $row[] = '<div class="ratakanan" data-export="'.$lm->qty.'">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan" data-export="'.$lm->harga.'">'. number_format($lm->harga, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan" data-export="'.$lm->nilai.'">'. number_format($lm->nilai, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_penerimaanbp_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_penerimaanbp_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function final_input_penerimaanbp(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_production->q_tmp_penerimaanbp_mst($param);
        $status = trim($header->getRowArray()['status']);
        $cek = $this->m_production->q_tmp_penerimaanbp_mst($paramdtl);
        $cek2 = $this->m_production->q_tmp_penerimaanbp_mst($paramdtl2);


        // =========================
        // VALIDASI FINAL (Sprint 2)
        // =========================
        $url_list = base_url('/production/trans/penerimaanbp');
        $draft = $this->prod_ambil_draft('sc_tmp.penerimaanbp_mst', '', $nama);

        if ($draft === null) {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Draft Penerimaan Barang Produksi tidak ditemukan. Silakan input ulang.')
            );
        }

        $docno = $draft['docno'];
        $logSnapshot = $this->productionLogSnapshot('I.R.A.9', $docno, array('event' => 'FINALIZE'));
        $logAction   = $this->productionLogExists('sc_trx.penerimaanbp_mst', $docno) ? 'U' : 'I';

        if (strtoupper(trim($draft['row']['status'])) !== 'E') {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('warning', 'Dokumen ' . $docno . ' tidak dapat di-final karena statusnya ' . strtoupper(trim($draft['row']['status'])) . '.')
            );
        }

        $pesanWo = $this->prod_cek_wo_lock($draft['row']['wono']);

        if ($pesanWo !== '') {
            return redirect()->to($url_list)->with('prod_msg', $this->prod_msg('error', $pesanWo));
        }

        $stat = $this->m_production->q_tmp_penerimaanbp_dtl_stat($docno, $nama)->getRowArray();

        if (!$stat || (int) $stat['jml'] <= 0) {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Detail Penerimaan Barang Produksi masih kosong. Tidak dapat di-final.')
            );
        }

        if ((int) $stat['qtyinvalid'] > 0) {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Masih ada ' . $stat['qtyinvalid'] . ' baris detail dengan QTY 0 / tidak valid.')
            );
        }
        $builder = $this->db->table('sc_tmp.penerimaanbp_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.R.A.9');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.R.A.9',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/production/trans/penerimaanbp'));
        } else {
            // Ambil dari request POST
            //$pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $keterangan = strtoupper(trim($this->request->getPost('keterangan')));
            $batchno = strtoupper(trim($this->request->getPost('batchno')));
            // $idlocation = strtoupper(trim($this->request->getPost('idlocation')));
            // $nmlocation = strtoupper(trim($this->request->getPost('nmlocation')));
            $bagian = strtoupper(trim($this->request->getPost('bagian')));
            $idlocation = strtoupper(trim($this->request->getPost('idlocation')));
            $nmlocation = strtoupper(trim($this->request->getPost('nmlocation')));
            $tabno = strtoupper(trim($this->request->getPost('tabno')));
//

            // Update data header dulu sebelum set status F
            $updateHeader = [
//                'docdate'      => $docdateph,
//                'pemohon'       => $pemohon,
                'keterangan'       => $keterangan,
                'batchno'           => $batchno,
                'bagian'           => $bagian,
                'idlocation'           => $idlocation,
                'nmlocation'           => $nmlocation,
                'tabno'           => $tabno,

//                'estpakai' => $estpakaiph,
            ];

            /* Update header + set status F memicu trigger DB
               (sc_tmp.tr_tmp_penerimaanbp_mst -> sc_trx.penerimaanbp_dtl ->
                transaction_dt -> jurnal). Bila trigger gagal, driver Postgre
               CI4 melempar ErrorException; error ditangkap di sini agar user
               menerima pesan yang bisa dibaca, bukan halaman error 500. */
            try {
                $builder->where('docno', $docno);
                $builder->where('inputby', $nama);
                $builder->where('status', 'E');
                $builder->update($updateHeader);

                $info = array(
                    'status' => 'F',
                    'updatedate' => date('Y-m-d H:i:s'),
                    'updateby' => $nama
                );
                $builder->where('docno', $docno);
                $builder->where('inputby',$nama);
                $builder->where('status', 'E');
                $builder->update($info);

                $errDb = $this->prod_errorDb();
            } catch (\Throwable $e) {
                return redirect()->to($url_list)->with(
                    'prod_msg',
                    $this->prod_msg('error', $this->prod_pesan_db($e))
                );
            }

            if ($errDb !== '') {
                $this->db->transRollback();

                return redirect()->to($url_list)->with(
                    'prod_msg',
                    $this->prod_msg('error', 'Proses gagal : ' . $errDb)
                );
            }
            if ($this->prod_hitungStatus('sc_trx.penerimaanbp_mst', $docno, null, 'F') > 0) {
                $paramerror=" and userid='$nama' and modul='I.R.A.9'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));
                $this->productionLogWrite($docno, $logAction, 'I.R.A.9', array_merge($logSnapshot, array(
                    'status' => 'F',
                    'event'  => 'FINALIZE',
                )));

                return redirect()->to(base_url('/production/trans/penerimaanbp'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.R.A.9',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/production/trans/penerimaanbp'));
            }



        }

    }

    public function get_penerimaanbp_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_production->q_tmp_penerimaanbp_dtl(" and uniqueid='$id'");

        if (!$data) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Data tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        ]);
    }


    public function delete_penerimaanbp_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $nama    = trim(session()->get('nama'));

        // Ambil IDs (bisa array atau single)
        $ids = $request->getPost('ids');

        // Normalisasi: pastikan array
        if (empty($ids)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter ids tidak boleh kosong'
            ]);
        }

        if (!is_array($ids)) {
            $ids = [$ids];
        }

        $ids = array_values(array_filter($ids, function ($id) {
            return is_string($id) && trim($id) !== '';
        }));

        if (empty($ids)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Parameter ids tidak valid'
            ]);
        }

        $db->transBegin();

        try {
            // Ambil docno dari detail yang akan dihapus
            $rows = $db->table('sc_tmp.penerimaanbp_dtl')
                ->select('uniqueid, docno')
                ->whereIn('uniqueid', $ids)
                ->get()
                ->getResultArray();

            if (empty($rows)) {
                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            // Pastikan seluruh detail berasal dari dokumen yang sama
            $docnos = array_unique(array_column($rows, 'docno'));

            if (count($docnos) !== 1) {
                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Detail yang dihapus harus berasal dari dokumen yang sama'
                ]);
            }

            $docno = $docnos[0];

            // =========================
            // VALIDASI HEADER : hanya draft (E) yang boleh diubah,
            // dan WO belum completed (A)
            // =========================
            $header = $db->table('sc_tmp.penerimaanbp_mst')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()->getRowArray();

            if (!$header) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen tidak ditemukan / bukan milik Anda.'
                ]);
            }

            if (strtoupper(trim($header['status'])) !== 'E') {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen sudah di-final, detail tidak dapat diubah.'
                ]);
            }

            $pesanWo = $this->prod_cek_wo_lock($header['wono']);

            if ($pesanWo !== '') {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => $pesanWo
                ]);
            }

            $logSnapshot = $this->productionLogSnapshot('I.R.A.9', $docno, array(
                'event'        => 'DELETE_DETAIL',
                'ids'          => $ids,
                'deleted_data' => $this->productionLogRowsByIds('sc_tmp.penerimaanbp_dtl', 'uniqueid', $ids),
            ));

            // Hapus detail
            $db->table('sc_tmp.penerimaanbp_dtl')
                ->whereIn('uniqueid', $ids)
                ->where('docno', $docno)
                ->delete();

            if ($db->affectedRows() === 0) {
                $db->transRollback();

                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data gagal dihapus atau tidak ditemukan'
                ]);
            }

            // Hitung ulang nilai detail yang masih tersisa
            $totals = $db->query("
                SELECT
                    COALESCE(
                        SUM(
                            CASE
                                WHEN TRIM(doctype_detail) = 'MATERIAL'
                                THEN COALESCE(nilai, 0)
                                ELSE 0
                            END
                        ), 0
                    ) AS ttlmaterial,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN TRIM(doctype_detail) = 'COST'
                                THEN COALESCE(nilai, 0)
                                ELSE 0
                            END
                        ), 0
                    ) AS ttlcost,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN TRIM(doctype_detail) = 'WIP'
                                THEN COALESCE(nilai, 0)
                                ELSE 0
                            END
                        ), 0
                    ) AS ttlwip

                FROM sc_tmp.penerimaanbp_dtl
                WHERE docno = ?
            ", [$docno])->getRowArray();

            $ttlmaterial = (float) ($totals['ttlmaterial'] ?? 0);
            $ttlcost    = (float) ($totals['ttlcost'] ?? 0);
            $ttlwip      = (float) ($totals['ttlwip'] ?? 0);

            // Total akhir
            $ttlprice = $ttlmaterial + $ttlcost + $ttlwip;

            // Update header
            $db->table('sc_tmp.penerimaanbp_mst')
                ->where('docno', $docno)
                ->update([
                    'ttlprice'   => $ttlprice,
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s')
                ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal memperbarui total header');
            }

            $db->transCommit();

            $this->productionLogWrite($docno, 'D', 'I.R.A.9', array_merge($logSnapshot, array(
                'status' => 'DELETED_DETAIL',
                'event'  => 'DELETE_DETAIL',
            )));

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data Penerimaan Barang Produksi Detail berhasil dihapus',
                'data'    => [
                    'docno'       => trim($docno),
                    'ttlmaterial' => $ttlmaterial,
                    'ttlcost'    => $ttlcost,
                    'ttlwip'      => $ttlwip,
                    'ttlprice'    => $ttlprice
                ]
            ]);

        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'delete_penerimaanbp_detail: ' . $e->getMessage());

            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Terjadi kesalahan saat menghapus detail penerimaan barang'
            ]);
        }
    }


    public function update_penerimaanbp_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/penerimaanbp'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.penerimaanbp_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Document tidak ditemukan.')
            );
        }

        // =====================================
        // VALIDASI PEMILIK DOKUMEN
        // =====================================
        if (trim($dtl['inputby']) !== $nama) {

            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat diproses.')
            );
        }

        // =====================================
        // VALIDASI KUNCI WO
        // =====================================
        $pesanWo = $this->prod_cek_wo_lock($dtl['wono']);

        if ($pesanWo !== '') {

            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            )->with(
                'prod_msg',
                $this->prod_msg('error', $pesanWo)
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.9', trim($docno), array('event' => 'OPEN_EDIT'));

        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {

            $info = [

                'status'     => 'E',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,

            ];

            // =====================================
            // UPDATE (pengaman status : hanya F/P yang boleh dibuka edit)
            // =====================================
            $this->db
                ->table('sc_trx.penerimaanbp_mst')
                ->where('docno', trim($docno))
                ->whereIn('status', ['F', 'P'])
                ->update($info);

            $errDb = $this->prod_errorDb();

            if ($errDb !== '') {

                return redirect()->to(
                    base_url('production/trans/penerimaanbp')
                )->with(
                    'prod_msg',
                    $this->prod_msg('error', 'Proses gagal : ' . $errDb)
                );
            }

            if ($this->prod_hitungStatus('sc_trx.penerimaanbp_mst', $docno, null, 'E') > 0) {
                $this->productionLogWrite(trim($docno), 'E', 'I.R.A.9', array_merge($logSnapshot, array(
                    'status' => 'E',
                    'event'  => 'OPEN_EDIT',
                )));

                return redirect()->to(
                    base_url('production/trans/add_penerimaanbp')
                )->with(
                    'prod_msg',
                    $this->prod_msg('success', 'Penerimaan Barang Produksi ' . trim($docno) . ' berhasil dibuka untuk edit.')
                );
            }

            // =====================================
            // FAILED
            // =====================================
            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            )->with(
                'prod_msg',
                $this->prod_msg('warning', 'Dokumen berubah oleh proses lain. Silakan muat ulang.')
            );
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/penerimaanbp')
        )->with(
            'warning',
            'Document sedang diproses user lain'
        );
    }

    function detail_penerimaanbp_()
    {
        /* Penambahan Squence */
        $data['title']="Detail Penerimaan Barang Produksi";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('production/trans/penerimaanbp'));
        }
        $kodemenu='I.R.A.9'; $versirelease='I.R.A.9/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.9'";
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
        $param = " and coalesce(docno,'') = " . $this->db->escape($decoded_docno);
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_production->q_trx_penerimaanbp_mst($param)->getRowArray();

        /* ===== AKSES HAPUS: a_delete + status F + inputby = login ===== */
        $aksesHapus = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), $kodemenu)->getRowArray();
        $data['canDelete'] = !empty($aksesHapus)
            && trim((string) ($aksesHapus['a_delete'] ?? '')) === 't'
            && strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))) === 'F'
            && trim((string) ($data['dtldata']['inputby'] ?? '')) === $nama;

        return $this->template->render('production/penerimaanbp/v_detail_penerimaanbp',$data);
    }

    public function cancel_penerimaanbp_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/penerimaanbp'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.penerimaanbp_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Document tidak ditemukan.')
            );
        }

        // =====================================
        // VALIDASI PEMILIK DOKUMEN
        // =====================================
        if (trim($dtl['inputby']) !== $nama) {

            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat diproses.')
            );
        }

        // =====================================
        // VALIDASI KUNCI WO
        // =====================================
        $pesanWo = $this->prod_cek_wo_lock($dtl['wono']);

        if ($pesanWo !== '') {

            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            )->with(
                'prod_msg',
                $this->prod_msg('error', $pesanWo)
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.9', trim($docno), array('event' => 'CANCEL'));


        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {
            $info = [

                'status'     => 'C',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,

            ];

            $this->db->transStart();

            try {
                $this->db
                    ->table('sc_trx.penerimaanbp_mst')
                    ->where('docno', trim($docno))
                    ->whereIn('status', ['F', 'P'])
                    ->update($info);

                $errDb = $this->prod_errorDb();

                if ($errDb !== '') {
                    $this->db->transRollback();

                    return redirect()->to(
                        base_url('production/trans/penerimaanbp')
                    )->with(
                        'prod_msg',
                        $this->prod_msg('error', 'Proses gagal : ' . $errDb)
                    );
                }
                if ($this->prod_hitungStatus('sc_trx.penerimaanbp_mst', $docno, null, 'C') <= 0) {
                    $this->db->transRollback();

                    return redirect()->to(
                        base_url('production/trans/penerimaanbp')
                    )->with(
                        'prod_msg',
                        $this->prod_msg('warning', 'Dokumen sudah dicancel / berubah oleh proses lain.')
                    );
                }

                $this->db
                    ->table('sc_trx.penerimaanbp_dtl')
                    ->where('docno', trim($docno))
                    ->update($info);

                $this->db->transComplete();
            } catch (\Throwable $e) {
                $this->db->transRollback();

                return redirect()->to(
                    base_url('production/trans/penerimaanbp')
                )->with(
                    'prod_msg',
                    $this->prod_msg('error', $this->prod_pesan_db($e))
                );
            }

            if ($this->db->transStatus() === false) {

                return redirect()->to(
                    base_url('production/trans/penerimaanbp')
                )->with(
                    'prod_msg',
                    $this->prod_msg('error', 'Gagal cancel document.')
                );
            }

            $this->productionLogWrite(trim($docno), 'C', 'I.R.A.9', array_merge($logSnapshot, array(
                'status' => 'C',
                'event'  => 'CANCEL',
            )));

            return redirect()->to(
                base_url('production/trans/penerimaanbp')
            )->with(
                'prod_msg',
                $this->prod_msg('success', 'Penerimaan Barang Produksi ' . trim($docno) . ' berhasil dicancel.')
            );
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/penerimaanbp')
        )->with(
            'warning',
            'Document tidak bisa dicancel'
        );
    }














    /* BIAYA PRODUKSI NON MATERIAL  */

    public function biaya_produksi_non_material()
    {
        $data['title']="Biaya Produksi Non Material";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.10'; $versirelease='I.R.A.10/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.10'";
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
        /* Flash message dari proses FINAL / CANCEL (Sprint 2) */
        $flash = session()->getFlashdata('prod_msg');
        $data['message'] = $this->prod_msg_html($flash) . $data['message'];

        /* Item Entry Master Check */
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_tmp_bpnm_mst($param);
        $logindate = trim($this->session->get('logindate'));

        $periode   = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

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
            $urlclear = base_url('production/trans/clear_bpnm_Tmp');
            $urlnext = base_url('production/trans/add_bpnm');
            $body = " Entry not finished found....!!!";
            $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.R.A.10';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('/production/bpnm/v_bpnm',$data);
    }

    function list_bpnm_mst(){

        $list = $this->m_production->get_trx_bpnm_mst_view();

        $data = array();
        $no   = $_POST['start'];

        $kmenu = 'I.R.A.10';

        $nama = trim($this->session->get('nama'));
        $role = trim($this->session->get('roleid'));

        $datadtl['dtl_akses'] =
            $this->m_role
                ->detail_user_akses($role, $kmenu)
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

        $canInput =
            isset($datadtl['dtl_akses']['a_input']) &&
            trim($datadtl['dtl_akses']['a_input']) === 't';

        $canDelete =
            isset($datadtl['dtl_akses']['a_delete']) &&
            trim($datadtl['dtl_akses']['a_delete']) === 't';

        foreach ($list as $lm) {

            $no++;

            $row = array();

            $status   = strtoupper(trim($lm->status));
            $docno    = trim($lm->docno);
            $docnoHex = bin2hex($docno);

            $updateBtn = '';
            $detailBtn = '';
            $printBtn  = '';
            $deleteBtn = '';

            // =====================================
            // UPDATE
            // =====================================
            if ($canUpdate && trim($lm->inputby) == $nama && $status=='F') {

                $updateBtn = '
                <a class="dropdown-item bg-warning"
                   href="' . base_url('production/trans/update_bpnm_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '"
                   onclick="return guardPeriodeTutup(event) && confirm(\'Update Biaya Produksi Non Material : ' . $docno . '\')">

                    <i class="fa fa-edit"></i> Update

                </a>';
            }

            // =====================================
            // DETAIL
            // =====================================
            if ($canView) {

                $detailBtn = '
                <a class="dropdown-item"
                   style="background-color:#3badf6;"
                   href="' . base_url('production/trans/detail_bpnm_') . '/?id=' . $docnoHex . '&docno=' . $docnoHex . '">

                    <i class="fa fa-eye"></i> Detail

                </a>';
            }


            /* Tombol Cancel dihapus dari list — sudah digantikan tombol Hapus
               pada halaman detail (status F + inputby = login). */

            // =====================================
            // RULE STATUS
            // =====================================
            $menuContent = '';

            if ($status === 'P' || $status === 'C') {

                if ($canView) {
                    $menuContent .= $detailBtn;
                }

            } else {

                if ($canUpdate) $menuContent .= $updateBtn;
                if ($canPrint)  $menuContent .= $printBtn;
                if ($canView)   $menuContent .= $detailBtn;
                if ($canDelete) $menuContent .= $deleteBtn;
            }

            // =====================================
            // DROPDOWN
            // =====================================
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

                $dropdownMenu = '';
            }

            // =====================================
            // STATUS BADGE
            // =====================================
            $badgeClass = 'badge-primary'; // Default

            switch ($status) {

                case 'C':
                    $badgeClass = 'badge-danger';
                    break;

                case 'E':
                    $badgeClass = 'badge-warning';
                    break;

                case 'F':
                    $badgeClass = 'badge-info';
                    break;

                case 'A':
                    $badgeClass = 'badge-success';
                    break;

                default:
                    $badgeClass = 'badge-secondary';
                    break;
            }

            $statusLabel = isset($lm->nmstatus)
                ? $lm->nmstatus
                : $status;

            // =====================================
            // ROW DATA
            // =====================================
            $row[] = $no;
            $row[] = $dropdownMenu;

            $row[] = $lm->docno;
            $row[] = date(
                'd-m-Y',
                strtotime(trim($lm->docdate))
            );
            $row[] = $lm->idbarang_jadi;

            $row[] = $lm->nmbarang;

            $row[] = $lm->buildfor;
            $row[] = $lm->buildunit;


            $row[] = $lm->keterangan;
            $row[] = $lm->nmbranch;

            $row[] = $lm->inputby;
            $row[] = $this->prod_fmt_inputdate($lm->inputdate);
            $row[] = $this->prod_fmt_inputdate($lm->updatedate);

            $row[] = '<div class="text-center">'
                . '<span style="font-size:12px" class="badge ' . $badgeClass . ' w-100">'
                . htmlspecialchars($statusLabel)
                . '</span>'
                . '</div>';

            $data[] = $row;
        }

        $output = array(

            "draw" => $_POST['draw'],

            "recordsTotal" =>
                $this->m_production
                    ->trx_bpnm_mst_view_count_all(),

            "recordsFiltered" =>
                $this->m_production
                    ->trx_bpnm_mst_view_count_filtered(),

            "data" => $data,
        );

        echo $this->fiky_encryption->jDatatable($output);
    }

    function add_bpnm(){

        $data['title']="Input Standart Cost";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.R.A.10'; $versirelease='I.R.A.10/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */


        $paramerror=" and userid='$nama' and modul='I.R.A.10'";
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
        $data['mst'] = $this->m_production->q_tmp_bpnm_mst($param)->getRowArray();
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/bpnm'));
        }
        // =================================s
        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $param = " and trim(inputby)='$nama'";
        $data['dtldata'] = $this->m_production->q_tmp_bpnm_mst($param)->getRowArray();
        $logindate  = trim($this->session->get('logindate'));
        $ts    = strtotime($logindate);

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('production/bpnm/v_add_bpnm',$data);
    }

    function showing_tmp_bpnm_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno) . " and inputby='$nama'";
        $data = $this->m_production->q_tmp_bpnm_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function showing_trx_bpnm_mst(){
        $docno = trim($this->request->getGet('docno')); // ambil dari GET
        $nama=trim($this->session->get('nama'));
        $param = " and docno=" . $this->db->escape($docno);
        $data = $this->m_production->q_trx_bpnm_mst($param);
        $output = array(
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    public function getBranchInfo_bpnm()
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

        // mapping nmbranch â†’ kode suffix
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
        $prefix = trim($konfigurasiUmum[0]['bpnm']) ?? '';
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

    public function getNextSuffix_bpnm_mst()
    {
        $prefix      = trim($this->request->getGet('prefix'));
        $infix       = trim($this->request->getGet('infix'));
        $kodeSuffix  = trim($this->request->getGet('kode_suffix'));

        $like = $prefix . '/' . $infix . '/' . $kodeSuffix;

        $row = $this->db->table('sc_trx.bpnm_mst')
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


    public function save_bpnm_from_wo()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        // $doctype_detail = strtoupper(trim($this->request->getPost('doctype_detail')));
        $docdate = trim($this->request->getPost('docdate'));
        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }


        if (!$docdate) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tanggal Dokumen belum diisi'
            ]);
        }

        // =========================
        // VALIDASI WO (Sprint 2)
        // Hanya WO status FINAL (F) yang boleh ditarik.
        // WO yang sudah COMPLETED (A) tidak boleh ditarik lagi.
        // =========================
        $wono = trim($this->request->getPost('wono'));

        $pesanWo = $this->prod_cek_wo($wono);

        if ($pesanWo !== '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => $pesanWo
            ]);
        }
        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.bpnm_mst');
        $builderDetail = $db->table('sc_tmp.bpnm_dtl');
        $oldWoeno  = trim($this->request->getPost('old_woeno'));
        $woeno = trim($this->request->getPost('woeno'));
        $wono  = trim($this->request->getPost('wono'));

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
                'doctype'    => 'bpnm',
                'cabang'     => trim($this->request->getPost('cabang')),
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => trim($this->request->getPost('docdate')),
                'woeno'     => trim($this->request->getPost('woeno')),
                'wono'     => trim($this->request->getPost('wono')),
                'bomno'     => trim($this->request->getPost('bomno')),
                'idbarang_jadi'     => trim($this->request->getPost('idbarang_jadi')),
                'nmbarang_jadi'     => trim($this->request->getPost('nmbarang_jadi')),
                'buildfor'    => trim($this->request->getPost('buildfor')),
                'batchno'    => trim($this->request->getPost('batchno')),
                'buildunit'    => trim($this->request->getPost('buildunit')),
                // 'idlocation'    => trim($this->request->getPost('idlocation')),
                // 'nmlocation'    => trim($this->request->getPost('nmlocation')),
                'bagian'    => trim($this->request->getPost('bagian')),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                'status'     => 'E',
                'keterangan' => strtoupper(trim($this->request->getPost('keterangan'))),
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

            $updateHeader = $builderHeader
                ->where('docno',$docno)
                ->where('inputby',$nama)
                ->update([

                    'woeno'        => trim($this->request->getPost('woeno')),
                    'wono'         => trim($this->request->getPost('wono')),
                    'bomno'        => trim($this->request->getPost('bomno')),
                    'idbarang_jadi'=> trim($this->request->getPost('idbarang_jadi')),
                    'nmbarang_jadi'=> trim($this->request->getPost('nmbarang_jadi')),
                    'buildfor'     => trim($this->request->getPost('buildfor')),
                    'buildunit'    => trim($this->request->getPost('buildunit')),
                    'batchno'      => trim($this->request->getPost('batchno')),
                    'bagian'       => trim($this->request->getPost('bagian')),
                    // 'idlocation'   => trim($this->request->getPost('idlocation')),
                    // 'nmlocation'   => trim($this->request->getPost('nmlocation')),
                    'keterangan'   => strtoupper(trim($this->request->getPost('keterangan'))),
                    'updateby'     => $nama,
                    'updatedate'   => date('Y-m-d H:i:s')
                ]);

            if (!$updateHeader) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }
        }


        // =========================
        // HAPUS DETAIL GENERATE WOE LAMA
        // =========================

        // =========================
        // BERSIHKAN DETAIL DOKUMEN INI SEBELUM GENERATE ULANG DARI WO
        // (idempoten: tarik ulang / double-click tidak menghasilkan baris ganda)
        // =========================
        $delete = $builderDetail
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->delete();

        if (!$delete) {

            $error = $db->error();

            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => $error['message']
            ]);
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================

        $wono = trim($this->request->getPost('wono'));

        // $list = $db->query("
        //     SELECT *
        //     FROM sc_trx.workingorder_bom_dtl
        //     WHERE trim(docref)=trim(?)
        // ",[$wono])->getResult();

        $list = $db->query("
            SELECT
                w.*,
                COALESCE(sc.newcost,0) AS harga
            FROM sc_trx.workingorder_bom_dtl w

            LEFT JOIN (
                SELECT
                    a.idbarang,
                    a.newcost,
                    ROW_NUMBER() OVER(
                        PARTITION BY a.idbarang
                        ORDER BY a.activedate DESC
                    ) rn
                FROM sc_mst.standart_cost_dtl a
                WHERE a.status='F'
                AND a.activedate <= ?
            ) sc
                ON TRIM(sc.idbarang)=TRIM(w.idbarang)
                AND sc.rn=1

            WHERE TRIM(w.docref)=TRIM(?) and TRIM(w.doctype_detail) = 'COST'
        ", [
            $docdate,
            $wono
        ])->getResult();

        if(empty($list)) {
            $db->transRollback();

            return $this->response->setJSON([
                'success'=>false,
                'message'=>'Detail WO tidak ditemukan.'
            ]);
        }

        foreach($list as $row){

            // uniqueid deterministik -> aman diulang, tidak menghasilkan baris ganda
            $rawUnique = $docno . '|' . trim($row->idbarang) . '|' . trim($row->doctype_detail) . '|' . $row->idurut;
            $harga = $row->standartcost;
            $qty   = $row->qty;
            $nilai = $qty * $harga;

            $insert = $builderDetail->insert([

                'docno'=>$docno,
                // Propagasi doctype_detail dari baris WO BOM (pola sama seperti Material Release).
                // Tanpa ini kolom jatuh ke DEFAULT 'MATERIAL', sedangkan filter sync BPNM
                // adalah doctype_detail <> 'MATERIAL' -> dokumen FINAL tapi TIDAK posting.
                'doctype_detail'=> $row->doctype_detail,

                'docref'=>trim($this->request->getPost('woeno')),
                'cabang'=>trim($this->request->getPost('cabang')),
                'idbarang'=>$row->idbarang,
                'nmbarang'=>$row->nmbarang,
                'unit'=>$row->unit,
                'qty'=>$row->qty,
                'description'=>$row->description,
                'issub'=> 'F',
                'harga' => $harga,
                'nilai' => $nilai,
                // 'spec'=>$row->spec,

                'inputby'=>$nama,
                'inputdate'=>date('Y-m-d H:i:s'),

                'uniqueid'=>hash('sha256',$rawUnique)

            ]);

            if (!$insert) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }

        }

        $total = $db->query("
            SELECT COALESCE(SUM(nilai),0) AS ttlprice
            FROM sc_tmp.bpnm_dtl
            WHERE docno = ? and inputby = ?
        ", [$docno, $nama])->getRow();

        $db->table('sc_tmp.bpnm_mst')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
                'ttlprice'   => $total->ttlprice,
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ]);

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


    public function save_bpnm_mst()
    {
        $nama = trim($this->session->get('nama'));
        $docno  = strtoupper($this->request->getPost('docno'));
        $idurut = $this->request->getPost('idurut');
        // $doctype_detail = strtoupper(trim($this->request->getPost('doctype_detail')));

        if (!$docno) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Docno tidak ditemukan'
            ]);
        }


        // if (!$doctype_detail) {
        //     return $this->response->setJSON([
        //         'success' => false,
        //         'message' => 'Tipe Detail tidak ditemukan'
        //     ]);
        // }

        $db = $this->db;
        $db->transStart();

        $builderHeader = $db->table('sc_tmp.bpnm_mst');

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
                'doctype'    => 'bpnm',
                'cabang'     => trim($this->request->getPost('cabang')),
                'docref'     => trim($this->request->getPost('docref')),
                'docdate'    => trim($this->request->getPost('docdate')),
                'woeno'     => trim($this->request->getPost('woeno')),
                'wono'     => trim($this->request->getPost('wono')),
                'bomno'     => trim($this->request->getPost('bomno')),
                'idbarang_jadi'     => trim($this->request->getPost('idbarang_jadi')),
                'nmbarang_jadi'     => trim($this->request->getPost('nmbarang_jadi')),
                'buildfor'    => trim($this->request->getPost('buildfor')),
                'batchno'    => trim($this->request->getPost('batchno')),
                'buildunit'    => trim($this->request->getPost('buildunit')),
                // 'idlocation'    => trim($this->request->getPost('idlocation')),
                // 'nmlocation'    => trim($this->request->getPost('nmlocation')),
                'bagian'    => trim($this->request->getPost('bagian')),
                'pemohon'       => trim($this->request->getPost('pemohon')),
                'tabno'      => trim($this->request->getPost('tabno')),
                'status'     => 'E',
                'keterangan' => strtoupper(trim($this->request->getPost('keterangan'))),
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

            // =========================
            // UPDATE HEADER (draft) SAAT SIMPAN DETAIL
            // Kolom mengikuti yang di-update di final_input_bpnm
            // supaya keterangan/batchno/bagian/tabno tidak hilang
            // =========================
            $updateHeader = $db->table('sc_tmp.bpnm_mst')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->where('status', 'E')
                ->update([
                    'keterangan' => strtoupper(trim((string) $this->request->getPost('keterangan'))),
                    'batchno'    => trim((string) $this->request->getPost('batchno')),
                    'bagian'     => trim((string) $this->request->getPost('bagian')),
                    'tabno'      => trim((string) $this->request->getPost('tabno')),
                    'updateby'   => $nama,
                    'updatedate' => date('Y-m-d H:i:s')
                ]);

            if (!$updateHeader) {
                $error = $db->error();
                $db->transRollback();

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $error['message']
                ]);
            }
        }

        // =========================
        // AMBIL DATA DETAIL
        // =========================
        $uniqueid = $this->request->getPost('uniqueid');
        // $idbarang    = strtoupper(trim($this->request->getPost('idbarang')));
        $nmbarang    = strtoupper(trim($this->request->getPost('nmbarang')));
        $unit        = strtoupper(trim($this->request->getPost('unit')));
        $qty         = $this->request->getPost('qty');
        $harga         = $this->request->getPost('harga');
        $nilai         = $this->request->getPost('nilai');
        $issub = $this->request->getPost('issub') == 'T' ? 'T' : 'F';
        // $issub         = $this->request->getPost('issub');
        // $spec = $this->request->getPost('spec');
        $description = strtoupper(trim($this->request->getPost('description')));

        $idbarang     = null;
        // $nmbarang     = null;

        // $idbarangBom  = null;
        // $nmbarangBom  = null;

        if($issub == 'T'){

            $idbarang    = trim($this->request->getPost('idbarang'));
            // $nmbarang    = trim($this->request->getPost('nmbarang'));

        }
        else{

            $idbarang = trim($this->request->getPost('idbarang_bom'));
            // $nmbarangBom = trim($this->request->getPost('nmbarang'));

        }


        if (!$idbarang) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Item belum dipilih'
            ]);
        }

        $builderDetail = $db->table('sc_tmp.bpnm_dtl');

        // =========================
        // CEK DUPLIKASI
        // =========================
        $builderDuplicate = $builderDetail
            ->where('docno', $docno)
            // ->where('doctype_detail', $doctype_detail)
            ->where('idbarang', $idbarang)
            ->where('nmbarang', $nmbarang)
            ->where('unit', $unit)
            ->where('inputby', $nama)
            ->where('description', $description);

        if ($uniqueid) {
            $builderDuplicate->where('uniqueid !=', $uniqueid);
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
                ->where('uniqueid', $uniqueid)
                ->where('inputby', $nama)
                ->update([
                    // 'doctype_detail' => $doctype_detail,
                    'cabang'=>trim($this->request->getPost('cabang')),
                    'idbarang'       => $idbarang,
                    'nmbarang'       => $nmbarang,
                    // 'idbarang_bom'       => $idbarangBom,
                    // 'nmbarang_bom'       => $nmbarangBom,
                    'unit'           => $unit,
                    'docdate'        => trim($this->request->getPost('docdate')),
                    'qty'            => $qty,
                    'harga'            => $harga,
                    'nilai'            => $nilai,
                    'issub'            => $issub,
                    'description'    => $description,
                    'updateby'       => $nama,
                    'updatedate'     => date('Y-m-d H:i:s')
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

            $itemUnique = $idbarang;
            $rawUnique = $itemUnique . '|' . $docno . '|' . $inputdate;
            $uniqueid  = hash('sha256', $rawUnique);

            $insertDetail = $builderDetail->insert([
                'docno'          => $docno,
                // 'doctype_detail' => $doctype_detail,
                // BPNM = biaya produksi NON MATERIAL. Nilai default kolom 'MATERIAL'
                // membuat baris tidak pernah diposting (filter sync: doctype_detail <> 'MATERIAL').
                // Samakan dengan jalur tarik WO (baris BOM COST) -> 'COST'.
                'doctype_detail' => 'COST',

                'cabang'=>trim($this->request->getPost('cabang')),
                'idbarang'       => $idbarang,
                'nmbarang'       => $nmbarang,
                // 'idbarang_bom'       => $idbarangBom,
                // 'nmbarang_bom'       => $nmbarangBom,
                'unit'           => $unit,
                'docdate'        => trim($this->request->getPost('docdate')),
                'qty'            => $qty,
                'issub'            => $issub,
                'harga'            => $harga,
                'nilai'            => $nilai,
                // 'standartcost'   => $standartcost,
                // 'totalcost'      => $totalcost,
                'description'    => $description,
                'inputby'        => $nama,
                'inputdate'      => date('Y-m-d H:i:s'),
                'uniqueid'       => $uniqueid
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

        $total = $db->query("
            SELECT COALESCE(SUM(nilai),0) AS ttlprice
            FROM sc_tmp.bpnm_dtl
            WHERE docno = ? and inputby = ?
        ", [$docno, $nama])->getRow();

        $db->table('sc_tmp.bpnm_mst')
            ->where('docno', $docno)
            ->where('inputby', $nama)
            ->update([
                'ttlprice'   => $total->ttlprice,
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s')
            ]);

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



    function clear_bpnm_Tmp()
    {
        $nama=trim($this->session->get('nama'));
        $param = " and coalesce(inputby,'')='$nama'";
        $dtl = $this->m_production->q_tmp_bpnm_mst($param);
        if(empty($dtl->getRowArray())){
            return redirect()->to(base_url('production/trans/biaya_produksi_non_material'));
        }
        // if(isEmpty($dtl->getRowArray()['status'])){
        //     return redirect()->to(base_url('production/trans/pp'));
        // }
        $status = trim($dtl->getRowArray()['status']);
        $logRow = $dtl->getRowArray();
        $logDocno = trim((string) ($logRow['docno'] ?? ''));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.10', $logDocno, array('event' => 'CLEAR'));
        $builder = $this->db->table('sc_tmp.bpnm_mst');
        $builder_dtl = $this->db->table('sc_tmp.bpnm_dtl');

        if ($status==='I') {
            // $builder= $this->db->table('sc_tmp.standart_usage_mst');
            $builder->where('inputby',$nama);
            $builder->delete();

            $this->productionLogWrite($logDocno, 'D', 'I.R.A.10', array_merge($logSnapshot, array(
                'status' => 'DELETED',
                'event'  => 'CLEAR_DRAFT',
            )));

            return redirect()->to(base_url('production/trans/biaya_produksi_non_material'));
        } else if ($status==='E') {
            $builder->where('inputby',$nama);
            if ($builder->update(array('status' => 'C'))) {

                $builder->where('inputby',$nama);
                $builder->delete();
                $builder_dtl->where('inputby',$nama);
                $builder_dtl->delete();

                $this->productionLogWrite($logDocno, 'C', 'I.R.A.10', array_merge($logSnapshot, array(
                    'status' => 'C',
                    'event'  => 'CLEAR_EDIT',
                )));

                $result = array('status' => true, 'messages' => 'Sukses Di Proses');
                echo json_encode($result);
                return redirect()->to(base_url('production/trans/biaya_produksi_non_material'));
            }
            else {
                $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
                echo json_encode($result);
            }
        } else {
            // $result = array('status' => false, 'messages' => 'Data Gagal Di Proses Ada Kesalahan Data');
            // echo json_encode($result);
            return redirect()->to(base_url('production/trans/biaya_produksi_non_material'));
        }

    }


    //MATERIAL
    function list_tmp_bpnm_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_tmp_bpnm_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->uniqueid;
            //item
            $row[] = '
            <div class="text-center">
                <input type="checkbox" disabled ' . (trim($lm->issub) === 'T' ? 'checked' : '') . '>
            </div>
            ';
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->spec;
            $row[] = '<div class="ratakanan" data-export="'.$lm->qty.'">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan" data-export="'.$lm->harga.'">'. number_format($lm->harga, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan" data-export="'.$lm->nilai.'">'. number_format($lm->nilai, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->tmp_bpnm_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->tmp_bpnm_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    /* =========================================================
     * Grid detail BPNM (JSON, tanpa protokol DataTables)
     * Dipakai oleh inline grid ala pmk_brng
     * (assets/pagejs/production/bpnm/bpnm_grid.js).
     * ========================================================= */
    public function list_bpnm_dtl_grid()
    {
        $nama  = trim((string) $this->session->get('nama'));
        $param = " and coalesce(inputby,'') = " . $this->db->escape($nama)
            . " order by idurut asc";

        $list  = $this->m_production->q_tmp_bpnm_dtl($param)->getResultArray();
        $items = array();

        foreach ($list as $lm) {
            $qty   = (float) ($lm['qty'] ?? 0);
            $harga = (float) ($lm['harga'] ?? 0);
            $nilai = (float) ($lm['nilai'] ?? ($qty * $harga));

            $items[] = array(
                'uniqueid'    => trim((string) ($lm['uniqueid'] ?? '')),
                'idurut'      => trim((string) ($lm['idurut'] ?? '')),
                'issub'       => (trim((string) ($lm['issub'] ?? '')) === 'T') ? 'T' : 'F',
                'idbarang'    => trim((string) ($lm['idbarang'] ?? '')),
                'nmbarang'    => trim((string) ($lm['nmbarang'] ?? '')),
                'spec'        => trim((string) ($lm['spec'] ?? '')),
                'qty'         => $qty,
                'unit'        => trim((string) ($lm['unit'] ?? '')),
                'harga'       => $harga,
                'nilai'       => $nilai,
                'description' => trim((string) ($lm['description'] ?? '')),
            );
        }

        return $this->response->setJSON(array(
            'status' => true,
            'total'  => count($items),
            'items'  => $items,
        ));
    }

    function list_trx_bpnm_dtl(){
        $docno = trim($this->request->getPost('docno')); // ambil dari POST
        $list = $this->m_production->get_trx_bpnm_dtl_view($docno);
        $data = array();
        $no = $_POST['start'];
        foreach ($list as $lm) {
            $no++;
            $row = array();
            // $row[] = $no;
            $row[] = $lm->idurut;
            //item
            $row[] = '
            <div class="text-center">
                <input type="checkbox" disabled ' . (trim($lm->issub) === 'T' ? 'checked' : '') . '>
            </div>
            ';
            $row[] = $lm->idbarang;
            $row[] = $lm->nmbarang;
            $row[] = $lm->spec;
            $row[] = '<div class="ratakanan" data-export="'.$lm->qty.'">'. number_format($lm->qty, 4, '.', ',') . '</div>';
            $row[] = $lm->unit;
            $row[] = '<div class="ratakanan" data-export="'.$lm->harga.'">'. number_format($lm->harga, 4, '.', ',') . '</div>';
            $row[] = '<div class="ratakanan" data-export="'.$lm->nilai.'">'. number_format($lm->nilai, 4, '.', ',') . '</div>';
            $row[] = $lm->description;
            $data[] = $row;
        }

        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->m_production->trx_bpnm_dtl_view_count_all($docno),
            "recordsFiltered" => $this->m_production->trx_bpnm_dtl_view_count_filtered($docno),
            "data" => $data,
        );
        echo $this->fiky_encryption->jDatatable($output);
    }

    function final_input_bpnm(){
        $nama = trim($this->session->get('nama'));
        // $loccode = trim($this->session->get('loccode'));
        $param = " and coalesce(inputby,'')='$nama'";
        $paramdtl = " AND COALESCE(inputby, '') = '$nama'";
        $paramdtl2 = " and coalesce(inputby,'')='$nama'";

        $header = $this->m_production->q_tmp_bpnm_mst($param);
        $status = trim($header->getRowArray()['status']);
        $cek = $this->m_production->q_tmp_bpnm_mst($paramdtl);
        $cek2 = $this->m_production->q_tmp_bpnm_mst($paramdtl2);


        // =========================
        // VALIDASI FINAL (Sprint 2)
        // =========================
        $url_list = base_url('/production/trans/biaya_produksi_non_material');
        $draft = $this->prod_ambil_draft('sc_tmp.bpnm_mst', '', $nama);

        if ($draft === null) {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Draft Biaya Produksi Non Material tidak ditemukan. Silakan input ulang.')
            );
        }

        $docno = $draft['docno'];
        $logSnapshot = $this->productionLogSnapshot('I.R.A.10', $docno, array('event' => 'FINALIZE'));
        $logAction   = $this->productionLogExists('sc_trx.bpnm_mst', $docno) ? 'U' : 'I';

        if (strtoupper(trim($draft['row']['status'])) !== 'E') {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('warning', 'Dokumen ' . $docno . ' tidak dapat di-final karena statusnya ' . strtoupper(trim($draft['row']['status'])) . '.')
            );
        }

        $pesanWo = $this->prod_cek_wo_lock($draft['row']['wono']);

        if ($pesanWo !== '') {
            return redirect()->to($url_list)->with('prod_msg', $this->prod_msg('error', $pesanWo));
        }

        $stat = $this->m_production->q_tmp_bpnm_dtl_stat($docno, $nama)->getRowArray();

        if (!$stat || (int) $stat['jml'] <= 0) {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Detail Biaya Produksi Non Material masih kosong. Tidak dapat di-final.')
            );
        }

        if ((int) $stat['qtyinvalid'] > 0) {
            return redirect()->to($url_list)->with(
                'prod_msg',
                $this->prod_msg('error', 'Masih ada ' . $stat['qtyinvalid'] . ' baris detail dengan QTY 0 / tidak valid.')
            );
        }
        $builder = $this->db->table('sc_tmp.bpnm_mst');

        //INSERT TRX ERROR
        $builder_trxerror = $this->db->table('sc_mst.trxerror');
        $builder_trxerror->where('userid', $nama);
        $builder_trxerror->where('modul', 'I.R.A.10');
        $builder_trxerror->delete();


        if ($status==='E' and $cek->getNumRows() <= 0)
        {
            $infotrxerror = array(
                'userid' => $nama,
                'errorcode' => 3,
                'nomorakhir1' => $cek->getNumRows(),
                'nomorakhir2' => $cek2->getNumRows(),
                'modul' => 'I.R.A.10',
            );
            $builder_trxerror->insert($infotrxerror);

            return redirect()->to(base_url('/production/trans/biaya_produksi_non_material'));
        } else {
            // Ambil dari request POST
            //$pemohon = strtoupper(trim($this->request->getPost('pemohon')));
            $keterangan = strtoupper(trim($this->request->getPost('keterangan')));
            $batchno = strtoupper(trim($this->request->getPost('batchno')));
            // $idlocation = strtoupper(trim($this->request->getPost('idlocation')));
            // $nmlocation = strtoupper(trim($this->request->getPost('nmlocation')));
            $bagian = strtoupper(trim($this->request->getPost('bagian')));
            $tabno = strtoupper(trim($this->request->getPost('tabno')));
//

            // Update data header dulu sebelum set status F
            $updateHeader = [
//                'docdate'      => $docdateph,
//                'pemohon'       => $pemohon,
                'keterangan'       => $keterangan,
                'batchno'           => $batchno,
                'bagian'           => $bagian,
                // 'idlocation'           => $idlocation,
                // 'nmlocation'           => $nmlocation,
                'tabno'           => $tabno,

//                'estpakai' => $estpakaiph,
            ];

            $builder->where('docno', $docno);
            $builder->where('inputby', $nama);
            $builder->where('status', 'E');
            $builder->update($updateHeader);

            $info = array(
                'status' => 'F',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby' => $nama
            );
            $builder->where('docno', $docno);
            $builder->where('inputby',$nama);
            $builder->where('status', 'E');
            $builder->update($info);

            $errDb = $this->prod_errorDb();

            if ($errDb !== '') {
                $this->db->transRollback();

                return redirect()->to($url_list)->with(
                    'prod_msg',
                    $this->prod_msg('error', 'Proses gagal : ' . $errDb)
                );
            }
            if ($this->prod_hitungStatus('sc_trx.bpnm_mst', $docno, null, 'F') > 0) {
                $paramerror=" and userid='$nama' and modul='I.R.A.10'";
                $dtlerror=$this->m_trxerror->q_trxerror($paramerror)->getRowArray();
                $count_err=$this->m_trxerror->q_trxerror($paramerror)->getNumRows();

                // $docno = trim(bin2hex(trim($dtlerror['nomorakhir1'])));
                $this->productionLogWrite($docno, $logAction, 'I.R.A.10', array_merge($logSnapshot, array(
                    'status' => 'F',
                    'event'  => 'FINALIZE',
                )));

                return redirect()->to(base_url('/production/trans/biaya_produksi_non_material'));
            } else {
                $infotrxerror = array(
                    'userid' => $nama,
                    'errorcode' => 3,
                    'nomorakhir1' => $cek->getNumRows(),
                    'nomorakhir2' => $cek2->getNumRows(),
                    'modul' => 'I.R.A.10',
                );
                $builder_trxerror->insert($infotrxerror);
                return redirect()->to(base_url('/production/trans/biaya_produksi_non_material'));
            }



        }

    }

    public function get_bpnm_dtl()
    {
        $id = $this->request->getGet('id');

        $data = $this->m_production->q_tmp_bpnm_dtl(" and uniqueid='$id'");

        if (!$data) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Data tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'total_count' => $data->getNumRows(),
            'items' => $data->getResult(),
            'incomplete_getResults' => false,
        ]);
    }


    public function delete_bpnm_detail()
    {
        $request = service('request');
        $db      = \Config\Database::connect();
        $builder = $db->table('sc_tmp.bpnm_dtl');
        $nama = trim(session()->get('nama'));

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

            // Ambil docno dari salah satu detail yang akan dihapus
            $firstId = $ids[0];

            $row = $db->table('sc_tmp.bpnm_dtl')
                ->select('docno')
                ->where('uniqueid', $firstId)
                ->where('inputby', $nama)
                ->get()
                ->getRow();

            if (!$row) {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data detail tidak ditemukan'
                ]);
            }

            $docno = $row->docno;

            // =========================
            // VALIDASI HEADER : hanya draft (E) yang boleh diubah
            // =========================
            $header = $db->table('sc_tmp.bpnm_mst')
                ->where('docno', $docno)
                ->where('inputby', $nama)
                ->get()->getRowArray();

            if (!$header) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen tidak ditemukan / bukan milik Anda.'
                ]);
            }

            if (strtoupper(trim($header['status'])) !== 'E') {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Dokumen sudah di-final, detail tidak dapat diubah.'
                ]);
            }

            $pesanWo = $this->prod_cek_wo_lock($header['wono']);

            if ($pesanWo !== '') {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => $pesanWo
                ]);
            }

            $logSnapshot = $this->productionLogSnapshot('I.R.A.10', $docno, array(
                'event'        => 'DELETE_DETAIL',
                'ids'          => $ids,
                'deleted_data' => $this->productionLogRowsByIds('sc_tmp.bpnm_dtl', 'uniqueid', $ids),
            ));

            $builder
                ->whereIn('uniqueid', $ids)
                ->where('inputby', $nama)
                ->delete();

            if ($db->affectedRows() === 0) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Data tidak ditemukan'
                ]);
            }


            // $totals = $db->query("
            //     SELECT
            //         COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'MATERIAL' THEN totalcost ELSE 0 END),0) AS ttlmaterial,
            //         COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'COST' THEN totalcost ELSE 0 END),0) AS ttlcost,
            //         COALESCE(SUM(CASE WHEN TRIM(doctype_detail) = 'WIP' THEN totalcost ELSE 0 END),0) AS ttlwip
            //     FROM sc_tmp.bpnm_dtl
            //     WHERE docno = ?
            // ", [$docno])->getRowArray();

            // $ttlmaterial = (float)$totals['ttlmaterial'];
            // $ttlcost     = (float)$totals['ttlcost'];
            // $ttlwip      = (float)$totals['ttlwip'];
            // $ttlprice    = $ttlmaterial + $ttlcost + $ttlwip;

            // $db->table('sc_tmp.bpnm_mst')
            //     ->where('docno', $docno)
            //     ->update([
            //         'ttlmaterial' => $ttlmaterial,
            //         'ttlcost'     => $ttlcost,
            //         'ttlwip'      => $ttlwip,
            //         'ttlprice'    => $ttlprice,
            //         'updateby'    => $nama,
            //         'updatedate'  => date('Y-m-d H:i:s')
            //     ]);

            $db->transCommit();

            $this->productionLogWrite($docno, 'D', 'I.R.A.10', array_merge($logSnapshot, array(
                'status' => 'DELETED_DETAIL',
                'event'  => 'DELETE_DETAIL',
            )));

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Data Biaya Produksi Non Material Detail berhasil dihapus'
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function update_bpnm_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/bpnm'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.bpnm_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Document tidak ditemukan.')
            );
        }

        // =====================================
        // VALIDASI PEMILIK DOKUMEN
        // =====================================
        if (trim($dtl['inputby']) !== $nama) {

            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat diproses.')
            );
        }

        // =====================================
        // VALIDASI KUNCI WO
        // =====================================
        $pesanWo = $this->prod_cek_wo_lock($dtl['wono']);

        if ($pesanWo !== '') {

            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            )->with(
                'prod_msg',
                $this->prod_msg('error', $pesanWo)
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.10', trim($docno), array('event' => 'OPEN_EDIT'));

        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {

            $info = [

                'status'     => 'E',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,

            ];

            // =====================================
            // UPDATE (pengaman status : hanya F/P yang boleh dibuka edit)
            // =====================================
            $this->db
                ->table('sc_trx.bpnm_mst')
                ->where('docno', trim($docno))
                ->whereIn('status', ['F', 'P'])
                ->update($info);

            $errDb = $this->prod_errorDb();

            if ($errDb !== '') {

                return redirect()->to(
                    base_url('production/trans/biaya_produksi_non_material')
                )->with(
                    'prod_msg',
                    $this->prod_msg('error', 'Proses gagal : ' . $errDb)
                );
            }

            if ($this->prod_hitungStatus('sc_trx.bpnm_mst', $docno, null, 'E') > 0) {
                $this->productionLogWrite(trim($docno), 'E', 'I.R.A.10', array_merge($logSnapshot, array(
                    'status' => 'E',
                    'event'  => 'OPEN_EDIT',
                )));

                return redirect()->to(
                    base_url('production/trans/add_bpnm')
                )->with(
                    'prod_msg',
                    $this->prod_msg('success', 'Biaya Produksi Non Material ' . trim($docno) . ' berhasil dibuka untuk edit.')
                );
            }

            // =====================================
            // FAILED
            // =====================================
            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            )->with(
                'prod_msg',
                $this->prod_msg('warning', 'Dokumen berubah oleh proses lain. Silakan muat ulang.')
            );
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/biaya_produksi_non_material')
        )->with(
            'warning',
            'Document sedang diproses user lain'
        );
    }

    function detail_bpnm_()
    {
        /* Penambahan Squence */
        $data['title']="Detail Biaya Produksi Non Material";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'];
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));

        $docno = $this->request->getGet('docno');
        if (empty($docno)) {
            return redirect()->to(base_url('production/trans/biaya_produksi_non_material'));
        }
        $kodemenu='I.R.A.10'; $versirelease='I.R.A.10/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        $data['nama']=$nama; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.R.A.10'";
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
        $param = " and coalesce(docno,'') = " . $this->db->escape($decoded_docno);
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        $data['typeform'] = 'INPUT';
        $data['userlogin'] = $nama;
        $data['docnoParam'] = $decoded_docno;
        $data['dtldata'] = $this->m_production->q_trx_bpnm_mst($param)->getRowArray();

        /* ===== AKSES HAPUS: a_delete + status F + inputby = login ===== */
        $aksesHapus = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), $kodemenu)->getRowArray();
        $data['canDelete'] = !empty($aksesHapus)
            && trim((string) ($aksesHapus['a_delete'] ?? '')) === 't'
            && strtoupper(trim((string) ($data['dtldata']['status'] ?? ''))) === 'F'
            && trim((string) ($data['dtldata']['inputby'] ?? '')) === $nama;

        return $this->template->render('production/bpnm/v_detail_bpnm',$data);
    }

    public function cancel_bpnm_()
    {
        $nama = trim(session()->get('nama'));
        $logindate = trim($this->session->get('logindate'));

        /* ====== GUARD PERIODE TUTUP ====== */
        $periode = date('ym', strtotime($logindate));
        $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

        if ($dtlPeriode && strtoupper(trim($dtlPeriode['flagproses'])) === 'TUTUP') {
            // Set pesan error ke session flash, lalu redirect ke list
            session()->setFlashdata('periode_error',
                'Periode ' . $periode . ' sudah TUTUP. Tidak dapat melakukan input.'
            );
            return redirect()->to(base_url('production/trans/bpnm'));
        }
        // =====================================
        // GET PARAMETER
        // =====================================
        $id = $this->request->getGet('id');

        if (empty($id)) {

            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            );
        }

        // =====================================
        // DOCNO
        // =====================================
        $docno = hex2bin($id);

        // =====================================
        // GET DATA
        // =====================================
        $dtl = $this->db
            ->table('sc_trx.bpnm_mst')
            ->where('docno', trim($docno))
            ->get()
            ->getRowArray();

        // =====================================
        // VALIDASI DATA
        // =====================================
        if (!$dtl) {

            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Document tidak ditemukan.')
            );
        }

        // =====================================
        // VALIDASI PEMILIK DOKUMEN
        // =====================================
        if (trim($dtl['inputby']) !== $nama) {

            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            )->with(
                'prod_msg',
                $this->prod_msg('error', 'Dokumen ini bukan milik Anda, tidak dapat diproses.')
            );
        }

        // =====================================
        // VALIDASI KUNCI WO
        // =====================================
        $pesanWo = $this->prod_cek_wo_lock($dtl['wono']);

        if ($pesanWo !== '') {

            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            )->with(
                'prod_msg',
                $this->prod_msg('error', $pesanWo)
            );
        }

        // =====================================
        // STATUS
        // =====================================
        $status = strtoupper(trim($dtl['status']));
        $logSnapshot = $this->productionLogSnapshot('I.R.A.10', trim($docno), array('event' => 'CANCEL'));


        // =====================================
        // VALIDASI STATUS
        // =====================================
        if ($status === 'F' || $status === 'P') {
            $info = [

                'status'     => 'C',
                'updatedate' => date('Y-m-d H:i:s'),
                'updateby'   => $nama,

            ];

            $this->db->transStart();

            try {
                $this->db
                    ->table('sc_trx.bpnm_mst')
                    ->where('docno', trim($docno))
                    ->whereIn('status', ['F', 'P'])
                    ->update($info);

                $errDb = $this->prod_errorDb();

                if ($errDb !== '') {
                    $this->db->transRollback();

                    return redirect()->to(
                        base_url('production/trans/biaya_produksi_non_material')
                    )->with(
                        'prod_msg',
                        $this->prod_msg('error', 'Proses gagal : ' . $errDb)
                    );
                }
                if ($this->prod_hitungStatus('sc_trx.bpnm_mst', $docno, null, 'C') <= 0) {
                    $this->db->transRollback();

                    return redirect()->to(
                        base_url('production/trans/biaya_produksi_non_material')
                    )->with(
                        'prod_msg',
                        $this->prod_msg('warning', 'Dokumen sudah dicancel / berubah oleh proses lain.')
                    );
                }

                $this->db
                    ->table('sc_trx.bpnm_dtl')
                    ->where('docno', trim($docno))
                    ->update($info);

                $this->db->transComplete();
            } catch (\Throwable $e) {
                $this->db->transRollback();

                return redirect()->to(
                    base_url('production/trans/biaya_produksi_non_material')
                )->with(
                    'prod_msg',
                    $this->prod_msg('error', $this->prod_pesan_db($e))
                );
            }

            if ($this->db->transStatus() === false) {

                return redirect()->to(
                    base_url('production/trans/biaya_produksi_non_material')
                )->with(
                    'prod_msg',
                    $this->prod_msg('error', 'Gagal cancel document.')
                );
            }

            $this->productionLogWrite(trim($docno), 'C', 'I.R.A.10', array_merge($logSnapshot, array(
                'status' => 'C',
                'event'  => 'CANCEL',
            )));

            return redirect()->to(
                base_url('production/trans/biaya_produksi_non_material')
            )->with(
                'prod_msg',
                $this->prod_msg('success', 'Biaya Produksi Non Material ' . trim($docno) . ' berhasil dicancel.')
            );
        }

        // =====================================
        // STATUS INVALID
        // =====================================
        return redirect()->to(
            base_url('production/trans/biaya_produksi_non_material')
        )->with(
            'warning',
            'Document tidak bisa dicancel'
        );
    }


    /* ============================================================
       LAPORAN JURNAL TRANSAKSI (detail Material Release / PBP / BPNM)
       Dipanggil AJAX oleh tombol "Laporan Jurnal Transaksi" di halaman detail.
       Mengembalikan baris jurnal (jurnal_hd + jurnal_dt) yang sudah POSTED.
       ============================================================ */
    public function laporan_jurnal_transaksi()
    {
        try {
            $docno = trim($this->request->getPost('docno'));

            if ($docno === '') {
                return $this->response->setJSON([
                    'status'   => false,
                    'messages' => 'Doc No tidak ditemukan',
                    'data'     => []
                ]);
            }

            $params = "AND TRIM(jh.docno) = " . $this->db->escape($docno);

            $query = $this->m_production->q_laporan_jurnal_transaksi($params);

            return $this->response->setJSON([
                'status'   => true,
                'messages' => 'Data berhasil diambil',
                'data'     => $query->getResultArray()
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'laporan_jurnal_transaksi: ' . $e->getMessage());

            return $this->response->setJSON([
                'status'   => false,
                'messages' => $e->getMessage(),
                'data'     => []
            ]);
        }
    }


    /* =====================================================================
     * HAPUS DOKUMEN PRODUKSI
     * WO (I.R.A.4), WOE (I.R.A.5), Material Release (I.R.A.8),
     * Penerimaan Barang Produksi (I.R.A.9), Biaya Produksi Non Material
     * (I.R.A.10).
     *
     * Pola sama dengan modul Purchase:
     *  - izin a_delete + status FINAL USER (F) + inputby = user login
     *  - periode dokumen tidak boleh TUTUP
     *  - validasi dependensi dokumen turunan
     *  - arsip ke sc_his sebelum hard delete
     *  - revert stok & jurnal otomatis oleh trigger DELETE pada
     *    sc_trx.*_dtl -> transaction_dt -> stkblc/jurnal
     * ===================================================================== */

    public function delete_document_workingorder()
    {
        return $this->deleteProductionDocProcess('I.R.A.4', [
            ['table' => 'sc_trx.workingorder_mst',     'arch' => 'sc_his.workingorder_del_mst',     'key' => 'docno'],
            ['table' => 'sc_trx.workingorder_bom_mst', 'arch' => 'sc_his.workingorder_bom_del_mst', 'key' => 'docref'],
            ['table' => 'sc_trx.workingorder_bom_dtl', 'arch' => 'sc_his.workingorder_bom_dtl_del', 'key' => 'docref'],
        ], 'WO');
    }

    public function delete_document_woe()
    {
        return $this->deleteProductionDocProcess('I.R.A.5', [
            ['table' => 'sc_trx.woe', 'arch' => 'sc_his.woe_del', 'key' => 'docno'],
        ], 'WOE');
    }

    public function delete_document_materialrelease()
    {
        return $this->deleteProductionDocProcess('I.R.A.8', [
            ['table' => 'sc_trx.materialrelease_mst', 'arch' => 'sc_his.materialrelease_del_mst', 'key' => 'docno'],
            ['table' => 'sc_trx.materialrelease_dtl', 'arch' => 'sc_his.materialrelease_del_dtl', 'key' => 'docno'],
        ], 'Material Release');
    }

    public function delete_document_penerimaanbp()
    {
        return $this->deleteProductionDocProcess('I.R.A.9', [
            ['table' => 'sc_trx.penerimaanbp_mst', 'arch' => 'sc_his.penerimaanbp_del_mst', 'key' => 'docno'],
            ['table' => 'sc_trx.penerimaanbp_dtl', 'arch' => 'sc_his.penerimaanbp_del_dtl', 'key' => 'docno'],
        ], 'Penerimaan Barang Produksi');
    }

    public function delete_document_bpnm()
    {
        return $this->deleteProductionDocProcess('I.R.A.10', [
            ['table' => 'sc_trx.bpnm_mst', 'arch' => 'sc_his.bpnm_del_mst', 'key' => 'docno'],
            ['table' => 'sc_trx.bpnm_dtl', 'arch' => 'sc_his.bpnm_del_dtl', 'key' => 'docno'],
        ], 'Biaya Produksi Non Material');
    }

    /**
     * Proses hapus dokumen produksi.
     * $tables[0] = header, sisanya detail. 'key' = docno | docref
     */
    private function deleteProductionDocProcess(string $menu, array $tables, string $label)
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

        /* IZIN HAPUS */
        $akses = $this->m_role->detail_user_akses(trim((string) $this->session->get('roleid')), $menu)->getRowArray();

        if (empty($akses) || trim((string) ($akses['a_delete'] ?? '')) !== 't') {
            return $this->response->setJSON(['success' => false, 'message' => 'Anda tidak memiliki hak hapus untuk menu ini.']);
        }

        /* TABEL ARSIP WAJIB ADA (fail-safe) */
        foreach ($tables as $t) {
            $cek = $this->db->query('SELECT to_regclass(?) AS t', [$t['arch']])->getRowArray();

            if (empty($cek['t'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tabel arsip ' . $t['arch'] . ' belum tersedia. Hubungi admin.',
                ]);
            }
        }

        $db = $this->db;
        $db->transBegin();

        try {
            $hdrTable = $tables[0]['table'];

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

            /* F untuk semua modul; C (CANCEL) hanya untuk WO (I.R.A.4) dan WOE (I.R.A.5) */
            $bolehHapus = ($status === 'F')
                || ($status === 'C' && ($menu === 'I.R.A.4' || $menu === 'I.R.A.5'));

            if (!$bolehHapus) {
                $ketStatus = ($menu === 'I.R.A.4' || $menu === 'I.R.A.5')
                    ? 'FINAL USER (F) atau CANCEL (C)'
                    : 'FINAL USER (F)';

                throw new \RuntimeException('Hanya dokumen berstatus ' . $ketStatus . ' yang dapat dihapus. Status saat ini: ' . ($status !== '' ? $status : '-') . '.');
            }

            /* GUARD PERIODE TUTUP */
            $logindate  = trim((string) $this->session->get('logindate'));
            $docdate    = trim((string) ($hdr['docdate'] ?? ''));
            $tsDoc      = $docdate !== '' ? strtotime($docdate) : false;
            $periode    = date('ym', $tsDoc !== false ? $tsDoc : (strtotime($logindate) ?: time()));
            $dtlPeriode = $this->m_production->q_cek_periode($periode)->getRowArray();

            if ($dtlPeriode && strtoupper(trim((string) $dtlPeriode['flagproses'])) === 'TUTUP') {
                throw new \RuntimeException('Periode ' . $periode . ' sudah TUTUP. Dokumen tidak dapat dihapus.');
            }

            /* DETAIL WAJIB ADA (dokumen tanpa tabel detail, mis. WOE, dilewati) */
            $totalDtl = 0;

            for ($i = 1; $i < count($tables); $i++) {
                $t = $tables[$i];
                $n = (int) ($db->query(
                    "SELECT COUNT(*) AS n FROM {$t['table']} WHERE BTRIM({$t['key']}) = BTRIM(?)",
                    [$docno]
                )->getRowArray()['n'] ?? 0);
                $totalDtl += $n;
            }

            if (count($tables) > 1 && $totalDtl === 0) {
                throw new \RuntimeException('Detail dokumen kosong, tidak ada yang bisa dihapus.');
            }

            /* VALIDASI DEPENDENSI */
            $this->productionDeleteGuard($menu, $docno, $hdr);

            $logSnapshot = $this->productionLogSnapshot($menu, $docno, array('event' => 'DELETE_DOCUMENT'));

            /* ARSIP + HARD DELETE (anak dulu, header terakhir) */
            for ($i = count($tables) - 1; $i >= 0; $i--) {
                $t = $tables[$i];
                $this->archiveProductionDoc($t['table'], $t['arch'], $t['key'], $docno, $nama);

                $hapusOk = $db->query("DELETE FROM {$t['table']} WHERE BTRIM({$t['key']}) = BTRIM(?)", [$docno]);

                if ($hapusOk === false) {
                    throw new \RuntimeException('Gagal menghapus ' . $t['table'] . ' : ' . $this->prod_errorDb());
                }
            }

            /* LOG — dilakukan SETELAH commit agar kegagalan log tidak membatalkan hapus.
               Snapshot header/detail sudah diambil sebelum arsip + hard delete. */
            $db->transCommit();

            $this->logProductionDelete($docno, $menu, $nama, $logSnapshot);

            return $this->response->setJSON([
                'success'      => true,
                'message'      => 'Dokumen ' . $label . ' ' . $docno . ' berhasil dihapus.',
                'docno'        => $docno,
                'total_detail' => $totalDtl,
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'deleteProductionDocProcess [' . $menu . '][' . $docno . '] : ' . $e->getMessage());

            return $this->response->setJSON(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Validasi dependensi sebelum dokumen produksi dihapus.
     */
    private function productionDeleteGuard(string $menu, string $docno, array $hdr): void
    {
        $db = $this->db;

        /* WO: tidak boleh dipakai WOE / MR / Penerimaan BP / BPNM */
        if ($menu === 'I.R.A.4') {
            $refs = [
                ['sc_trx.woe',                 'wono', 'WOE'],
                ['sc_trx.materialrelease_mst', 'wono', 'Material Release'],
                ['sc_trx.penerimaanbp_mst',    'wono', 'Penerimaan Barang Produksi'],
                ['sc_trx.bpnm_mst',            'wono', 'Biaya Produksi Non Material'],
            ];

            foreach ($refs as $r) {
                $n = (int) ($db->query(
                    "SELECT COUNT(*) AS n FROM {$r[0]} WHERE BTRIM({$r[1]}) = BTRIM(?)",
                    [$docno]
                )->getRowArray()['n'] ?? 0);

                if ($n > 0) {
                    throw new \RuntimeException(
                        'WO tidak dapat dihapus karena sudah dipakai pada ' . $r[2] . ' (' . $n . ' dokumen). Hapus dulu dokumen turunannya.'
                    );
                }
            }

            return;
        }

        /* WOE: tidak boleh dipakai MR / Penerimaan BP / BPNM */
        if ($menu === 'I.R.A.5') {
            $refs = [
                ['sc_trx.materialrelease_mst', 'woeno', 'Material Release'],
                ['sc_trx.penerimaanbp_mst',    'woeno', 'Penerimaan Barang Produksi'],
                ['sc_trx.bpnm_mst',            'woeno', 'Biaya Produksi Non Material'],
            ];

            foreach ($refs as $r) {
                $n = (int) ($db->query(
                    "SELECT COUNT(*) AS n FROM {$r[0]} WHERE BTRIM({$r[1]}) = BTRIM(?)",
                    [$docno]
                )->getRowArray()['n'] ?? 0);

                if ($n > 0) {
                    throw new \RuntimeException(
                        'WOE tidak dapat dihapus karena sudah dipakai pada ' . $r[2] . ' (' . $n . ' dokumen). Hapus dulu dokumen turunannya.'
                    );
                }
            }

            return;
        }

        /* Penerimaan BP: stok yang pernah ditambahkan harus masih cukup.
           Menghapus dokumen ini akan mengurangi stok di lokasi penerimaan. */
        if ($menu === 'I.R.A.9') {
            $loc = trim((string) ($hdr['idlocation'] ?? ''));

            if ($loc === '') {
                throw new \RuntimeException('Lokasi penerimaan dokumen tidak ditemukan.');
            }

            /* Hanya baris yang benar-benar menambah stok yang perlu dicek.
               Baris jasa/non-stock (mis. TEST PIECE dengan grouptype JASA)
               tidak memiliki baris di stkblc, sehingga tidak boleh ikut
               diwajibkan memiliki saldo stok. */
            $rows = $db->query(
                "SELECT BTRIM(CAST(idbarang AS TEXT)) AS idbarang, SUM(COALESCE(qty_in, 0)) AS qty
                   FROM sc_trx.stkblc
                  WHERE BTRIM(docno) = BTRIM(?)
                    AND COALESCE(qty_in, 0) > 0
                  GROUP BY 1",
                [$docno]
            )->getResultArray();

            foreach ($rows as $r) {
                /* Saldo dihitung dari ledger (qty_in - qty_out), karena kolom
                   stkblc.qty_sld tidak selalu berisi saldo berjalan. */
                $stok = (float) ($db->query(
                    "SELECT COALESCE(SUM(COALESCE(qty_in, 0) - COALESCE(qty_out, 0)), 0) AS q
                       FROM sc_trx.stkblc
                      WHERE BTRIM(CAST(idbarang AS TEXT))  = BTRIM(?)
                        AND BTRIM(CAST(idlocation AS TEXT)) = BTRIM(?)",
                    [$r['idbarang'], $loc]
                )->getRowArray()['q'] ?? 0);

                if ($stok + 0.0001 < (float) $r['qty']) {
                    throw new \RuntimeException(
                        'Tidak dapat dihapus: stok barang ' . $r['idbarang'] . ' di lokasi ' . $loc
                        . ' tidak cukup untuk direvert (stok saat ini ' . rtrim(rtrim(number_format($stok, 4, ',', '.'), '0'), ',')
                        . ', qty penerimaan ' . rtrim(rtrim(number_format((float) $r['qty'], 4, ',', '.'), '0'), ',') . ').'
                    );
                }
            }
        }
    }

    /**
     * Log hapus dokumen produksi ke sc_log.logtrans.
     *
     * Utamanya memakai library Logingdata (action 'DELETE' + snapshot JSON).
     * Bila library gagal, fallback insert langsung agar aktivitas hapus tetap
     * tercatat. Fallback sengaja memakai aksi 'DELETE' agar kompatibel dengan
     * skema sc_log.logtrans lama maupun baru.
     */
    private function logProductionDelete(string $docno, string $menu, string $nama, array $data = []): void
    {
        $payload = array_merge($data, array(
            'docno'  => $docno,
            'status' => 'DELETED',
            'event'  => 'DELETE_DOCUMENT',
        ));

        if ($this->productionLogWrite($docno, 'DELETE', $menu, $payload)) {
            return;
        }

        try {
            $ip = '';

            if (class_exists('\\App\\Libraries\\Fiky_encryption')) {
                $enc = new \App\Libraries\Fiky_encryption();
                $ip  = (string) $enc->getUserIP();
            }

            $this->db->query(
                "INSERT INTO sc_log.logtrans
                    (docno, uniqueid, modul, menu, action, inputby, inputdate, ip, username)
                 VALUES (?, NULL, ?, ?, ?, ?, CURRENT_TIMESTAMP, ?, ?)",
                [
                    substr($docno, 0, 30),
                    'I.R',
                    $menu,
                    'DELETE',
                    substr($nama, 0, 50),
                    $ip,
                    substr($nama, 0, 50),
                ]
            );
        } catch (\Throwable $e) {
            log_message('error', 'logProductionDelete [' . $docno . '] : ' . $e->getMessage());
        }
    }

    /**
     * Salin baris dokumen ke tabel arsip sc_his sebelum dihapus.
     * Hanya kolom yang ada di KEDUA tabel yang disalin (irisan), karena tabel
     * arsip bisa tertinggal saat kolom baru ditambahkan ke tabel sumber.
     */
    private function archiveProductionDoc(string $srcTable, string $archTable, string $keyCol, string $docno, string $nama): int
    {
        [$schema, $table] = array_pad(explode('.', $srcTable, 2), 2, '');

        $cols = [];

        $srcCols = $this->db->query(
            "SELECT column_name
               FROM information_schema.columns
              WHERE table_schema = ? AND table_name = ?
              ORDER BY ordinal_position",
            [$schema, $table]
        )->getResultArray();

        if (count($srcCols) === 0) {
            throw new \RuntimeException('Struktur tabel ' . $srcTable . ' tidak ditemukan.');
        }

        [$archSchema, $archTableOnly] = array_pad(explode('.', $archTable, 2), 2, '');

        $archCols = $this->db->query(
            "SELECT column_name
               FROM information_schema.columns
              WHERE table_schema = ? AND table_name = ?",
            [$archSchema, $archTableOnly]
        )->getResultArray();

        if (count($archCols) === 0) {
            throw new \RuntimeException('Struktur tabel arsip ' . $archTable . ' tidak ditemukan.');
        }

        $archNames = [];

        foreach ($archCols as $r) {
            $archNames[strtolower((string) $r['column_name'])] = true;
        }

        /* Hanya kolom yang ada di KEDUA tabel. Tabel arsip bisa tertinggal saat
           kolom baru ditambahkan ke tabel sumber (mis. harga pada
           sc_trx.materialrelease_dtl vs sc_his.materialrelease_del_dtl). */
        foreach ($srcCols as $r) {
            $namaKolom = (string) $r['column_name'];

            if (!isset($archNames[strtolower($namaKolom)])) {
                continue;
            }

            $cols[] = '"' . str_replace('"', '""', $namaKolom) . '"';
        }

        if (count($cols) === 0) {
            throw new \RuntimeException('Tidak ada kolom yang sama antara ' . $srcTable . ' dan ' . $archTable . '.');
        }

        $colList = implode(', ', $cols);

        $arsipOk = $this->db->query(
            "INSERT INTO {$archTable} ({$colList}, deletedby, deleteddate)
             SELECT {$colList}, ?, CURRENT_TIMESTAMP
               FROM {$srcTable}
              WHERE BTRIM({$keyCol}) = BTRIM(?)",
            [$nama, $docno]
        );

        if ($arsipOk === false) {
            /* Jangan panggil affectedRows() saat query gagal: pada driver ini
               resultID=false sehingga pg_affected_rows() melempar TypeError dan
               error asli PostgreSQL tertutup. */
            throw new \RuntimeException('Gagal mengarsipkan ' . $srcTable . ' : ' . $this->prod_errorDb());
        }

        return (int) $this->db->affectedRows();
    }

    /* =====================================================================
     * LOG AKTIVITAS PRODUKSI (library Logingdata)
     * Modul I.R, menu I.R.A.1 s/d I.R.A.10.
     * Kegagalan menulis log tidak boleh menggagalkan proses bisnis.
     * ===================================================================== */

    private function productionLogWrite($docno, $action, $menu, array $data = [])
    {
        $docno = trim((string) $docno);

        try {
            return $this->logingdata->write(
                $docno !== '' ? $docno : '-',
                $action,
                'I.R',
                $menu,
                $data
            );
        } catch (\Throwable $e) {
            log_message('error', 'productionLogWrite [' . $menu . '][' . $docno . '] : ' . $e->getMessage());

            return false;
        }
    }

    private function productionLogHeaderFields()
    {
        return array(
            'doctype', 'docdate', 'activedate', 'docref', 'cabang', 'pemohon',
            'woeno', 'wono', 'bomno', 'desc_bom', 'idbarang_jadi', 'nmbarang_jadi',
            'buildfor', 'buildunit', 'minimumqty', 'batchno', 'bagian', 'tabno',
            'idlocation', 'nmlocation', 'keterangan', 'description',
            'ttlmaterial', 'ttlcost', 'ttlwip', 'ttlprice',
            'ajustment', 'dari_bagian', 'penyesuaian_a', 'penyesuaian_b',
            'printby', 'printdate', 'status', 'inputby', 'inputdate',
            'updateby', 'updatedate',
        );
    }

    private function productionLogItemFields()
    {
        return array(
            'idurut', 'uniqueid', 'docno', 'docref', 'doctype', 'doctype_detail',
            'cabang', 'pemohon', 'docdate', 'idbarang', 'nmbarang',
            'idbarang_bom', 'nmbarang_bom', 'description', 'idbagian', 'nmbagian',
            'qty', 'unit', 'standartcost', 'actualcost', 'lastcost', 'newcost',
            'totalcost', 'nilai', 'harga', 'currcode', 'spec', 'issub',
            'status', 'inputby', 'inputdate', 'updateby', 'updatedate',
        );
    }

    /**
     * Snapshot header (baris tunggal) dari tabel draft/transaksi.
     */
    private function productionLogHeader($table, $docno, $key = 'docno')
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

        return empty($row) ? array() : $this->productionLogFilterHeaderRow($row);
    }

    private function productionLogFilterHeaderRow(array $row)
    {
        $out = array('docno' => trim((string) ($row['docno'] ?? '')));

        foreach ($this->productionLogHeaderFields() as $field) {
            if (array_key_exists($field, $row) && $row[$field] !== null && $row[$field] !== '') {
                $out[$field] = $row[$field];
            }
        }

        return $out;
    }

    /**
     * Snapshot detail. Untuk tabel WO/BOM anak, $key = docref.
     */
    private function productionLogItems($table, $docno, $key = 'docno')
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

        return $this->productionLogFilterItemRows($rows);
    }

    private function productionLogRowsByIds($table, $column, array $ids)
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

        return $this->productionLogFilterItemRows($rows);
    }

    private function productionLogFilterItemRows(array $rows)
    {
        $items = array();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $item = array();

            foreach ($this->productionLogItemFields() as $field) {
                if (array_key_exists($field, $row)) {
                    $item[$field] = $row[$field];
                }
            }

            $items[] = $item;
        }

        return $items;
    }

    private function productionLogExists($table, $docno)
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

    private function productionLogTables()
    {
        return array(
            'I.R.A.1' => array(
                'trx_h' => 'sc_mst.standart_cost_mst', 'trx_d' => 'sc_mst.standart_cost_dtl',
                'tmp_h' => 'sc_tmp.standart_cost_mst', 'tmp_d' => 'sc_tmp.standart_cost_dtl',
            ),
            'I.R.A.2' => array(
                'trx_h' => 'sc_mst.biaya_standart_mst', 'trx_d' => 'sc_mst.biaya_standart_dtl',
                'tmp_h' => 'sc_tmp.biaya_standart_mst', 'tmp_d' => 'sc_tmp.biaya_standart_dtl',
            ),
            'I.R.A.3' => array(
                'trx_h' => 'sc_trx.bom_mst', 'trx_d' => 'sc_trx.bom_dtl',
                'tmp_h' => 'sc_tmp.bom_mst', 'tmp_d' => 'sc_tmp.bom_dtl',
            ),
            'I.R.A.4' => array(
                'trx_h' => 'sc_trx.workingorder_mst', 'trx_d' => 'sc_trx.workingorder_bom_dtl',
                'tmp_h' => 'sc_tmp.workingorder_mst', 'tmp_d' => 'sc_tmp.workingorder_bom_dtl',
                'trx_key' => 'docref', 'tmp_key' => 'docref',
            ),
            'I.R.A.5' => array(
                'trx_h' => 'sc_trx.woe', 'trx_d' => '',
                'tmp_h' => 'sc_tmp.woe', 'tmp_d' => '',
            ),
            'I.R.A.8' => array(
                'trx_h' => 'sc_trx.materialrelease_mst', 'trx_d' => 'sc_trx.materialrelease_dtl',
                'tmp_h' => 'sc_tmp.materialrelease_mst', 'tmp_d' => 'sc_tmp.materialrelease_dtl',
            ),
            'I.R.A.9' => array(
                'trx_h' => 'sc_trx.penerimaanbp_mst', 'trx_d' => 'sc_trx.penerimaanbp_dtl',
                'tmp_h' => 'sc_tmp.penerimaanbp_mst', 'tmp_d' => 'sc_tmp.penerimaanbp_dtl',
            ),
            'I.R.A.10' => array(
                'trx_h' => 'sc_trx.bpnm_mst', 'trx_d' => 'sc_trx.bpnm_dtl',
                'tmp_h' => 'sc_tmp.bpnm_mst', 'tmp_d' => 'sc_tmp.bpnm_dtl',
            ),
        );
    }

    /**
     * Snapshot lengkap dokumen produksi (header + item + total).
     * Urutan sumber: draft dulu (perubahan edit), lalu transaksi.
     */
    private function productionLogSnapshot($menu, $docno, array $extra = [])
    {
        $docno = trim((string) $docno);
        $map   = $this->productionLogTables();

        if (!isset($map[$menu]) || $docno === '') {
            return array_merge(array('docno' => $docno), $extra);
        }

        $cfg = $map[$menu];

        $sources = array(
            array(
                'source' => 'TMP',
                'header' => $cfg['tmp_h'] ?? '',
                'detail' => $cfg['tmp_d'] ?? '',
                'key'    => $cfg['tmp_key'] ?? 'docno',
            ),
            array(
                'source' => 'TRX',
                'header' => $cfg['trx_h'] ?? '',
                'detail' => $cfg['trx_d'] ?? '',
                'key'    => $cfg['trx_key'] ?? 'docno',
            ),
        );

        foreach ($sources as $src) {
            if ($src['header'] === '') {
                continue;
            }

            $header = $this->productionLogHeader($src['header'], $docno);

            if (empty($header)) {
                continue;
            }

            $items = $src['detail'] !== ''
                ? $this->productionLogItems($src['detail'], $docno, $src['key'])
                : array();

            $totalQty   = 0.0;
            $totalNilai = 0.0;

            foreach ($items as $item) {
                $totalQty   += (float) ($item['qty'] ?? 0);
                $totalNilai += (float) ($item['totalcost'] ?? $item['nilai'] ?? 0);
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

