<?php


namespace App\Controllers\Pajak;

use App\Controllers\BaseController;

class Pajak extends BaseController
{
    
    public function laporan()
    {
        $data['title']="Laporan Pajak";
        $dtlbranch=$this->m_global->q_branch()->getRowArray();
        $branch=$dtlbranch['branch'] ?? '';
        /* Identitas perusahaan untuk kepala laporan (corporate style) */
        $data['branch'] = is_array($dtlbranch) ? $dtlbranch : array();
        $data['printed_by'] = trim((string) $this->session->get('nama'));
        /* CODE UNTUK VERSI*/
        $nama=trim($this->session->get('nama'));
        $kodemenu='I.J.A.1'; $versirelease='I.J.A.1/01'; $releasedate=date('2025-04-12 00:00:00');
        $versidb=$this->fiky_version->version($kodemenu,$versirelease,$releasedate,$nama);
        $x=$this->fiky_menu->menus($kodemenu,$versirelease,$releasedate);
        $data['x'] = $x['rows']; $data['y'] = $x['res']; $data['t'] = $x['xn'];
        $data['kodemenu']=$kodemenu; $data['version']=$versidb;
        /* END CODE UNTUK VERSI */

        $paramerror=" and userid='$nama' and modul='I.J.A.1'";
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
        // $dtl = $this->m_purchase->q_pp_master_temp($param);
        $logindate = trim($this->session->get('logindate'));

        // if ($dtl->getNumRows()>0) {
        //     $title = "WARNING !!!";
        //     $urlclear = base_url('purchase/trans/clearEntryPP');
        //     $urlnext = base_url('purchase/trans/addPP');
        //     $body = " Entry not finished found....!!!";
        //     $data['showUnfinish'] = $this->m_trxerror->unfinish($nama, $urlclear, $urlnext, $title, $body);
        // } else { $data['showUnfinish'] = '' ; }

        $kmenu = 'I.J.A.1';
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kmenu)->getRowArray();        
        //auto insert unit
        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);
        return $this->template->render('pajak/v_list_lappajak',$data);
    }


    
    function list_lappajak(){
        $list = $this->m_pajak->get_t_front_pajak_view();
        $data = array();

        foreach ($list as $lm) {
            $row = array();

            /* Dokumen & tanggal (format dd-mm-yyyy) */
            $row[] = esc(trim((string) $lm->docno));

            $docdate = trim((string) $lm->docdate);
            $row[] = ($docdate !== '') ? date('d-m-Y', strtotime($docdate)) : '';

            $jthtempo   = (int) $lm->jthtempo;
            $jatuhTempo = '';
            if ($docdate !== '') {
                $date = new \DateTime($docdate);
                $date->modify("+{$jthtempo} days");
                $jatuhTempo = $date->format('d-m-Y');
            }
            $row[] = $jatuhTempo;

            /* Pihak lawan transaksi (wajib pajak) */
            $row[] = esc(trim((string) $lm->kdperusahaan));
            $row[] = esc(trim((string) $lm->nmperusahaan));
            $row[] = esc(trim((string) $lm->npwp));
            $row[] = nl2br(esc(trim((string) $lm->alamat)));

            /* Barang / jasa */
            $row[] = esc(trim((string) $lm->idbarang));
            $row[] = esc(trim((string) $lm->nmbarang));
            $row[] = '<div class="ratakanan">' . number_format((float) $lm->qty, 2, ',', '.') . '</div>';
            $row[] = esc(trim((string) $lm->unit));

            /* Perpajakan */
            $row[] = esc(trim((string) $lm->idtax));
            $row[] = esc(trim((string) $lm->nmgrouptax));
            $row[] = '<div class="ratakanan">' . number_format((float) $lm->percentation, 2, ',', '.') . '</div>';

            /* Nilai (IDR) */
            $row[] = esc(trim((string) $lm->currcode));
            $row[] = '<div class="ratakanan">' . number_format((float) $lm->kurs, 2, ',', '.') . '</div>';
            $row[] = '<div class="ratakanan">' . number_format((float) $lm->harga, 2, ',', '.') . '</div>';
            $row[] = '<div class="ratakanan">' . number_format((float) $lm->nilaikonversi, 2, ',', '.') . '</div>';
            $row[] = '<div class="ratakanan">' . number_format((float) $lm->nilaipajak, 2, ',', '.') . '</div>';
            $row[] = '<div class="ratakanan">' . number_format((float) $lm->totalpajak, 2, ',', '.') . '</div>';

            /* Nomor faktur pajak (pembelian) */
            $nofaktur = trim((string) $lm->nofaktur);
            $row[] = ($nofaktur !== '') ? esc($nofaktur) : '<span class="text-muted">-</span>';

            $data[] = $row;
        }

        $output = array(
            "draw" => isset($_POST['draw']) ? (int) $_POST['draw'] : 1,
            "recordsTotal" => $this->m_pajak->t_front_pajak_view_count_all(),
            "recordsFiltered" => $this->m_pajak->t_front_pajak_view_count_filtered(),
            "data" => $data,
            "summary" => $this->m_pajak->get_pajak_summary(),
        );
        echo $this->fiky_encryption->jDatatable($output);
    }


}