<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class Globalmodule extends BaseController
{

    function index() {
        echo json_encode([
            'syahadat' => 'أَشْهَدُ أَنْ لَا إِلَٰهَ إِلَّا اللَّهُ وَأَشْهَدُ أَنَّ مُحَمَّدًا رَسُولُ اللَّهِ',
            'tauhid' => 'لَا إِلَٰهَ إِلَّا اللَّهُ',
            'sholawat' => 'اللَّهُمَّ صَلِّ عَلَىٰ مُحَمَّدٍ وَعَلَىٰ آلِ مُحَمَّدٍ',
            'dzikir' => 'سُبْحَانَ اللَّهِ وَبِحَمْدِهِ، أَسْتَغْفِرُ اللَّهَ الْعَظِيمَ'
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    function option_trxtype(){

        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (uraian like '%$search%' $paramglobal ) or ( kdtrx like '%$search%' $paramglobal ) order by uraian asc";
        $getResult = $this->m_global->q_trxtype($param)->getResult();
        $count = $this->m_global->q_trxtype($paramglobal)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function option_trxtype_by_id(){

        $id = trim($this->request->getGet('var'));
        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = " and kdtrx='$id' and jenistrx='I.D.A.1_TYPE'";
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (uraian like '%$search%' $paramglobal ) or ( kdtrx like '%$search%' $paramglobal ) order by kdtrx asc";
        $getResult = $this->m_global->q_trxtype($param)->getResult();
        $count = $this->m_global->q_trxtype($paramglobal)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }
    function option_trxtype_ktg_by_id(){

        $id = trim($this->request->getGet('var'));
        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = " and kdtrx='$id' and jenistrx='I.D.A.1_KTG'";
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (uraian like '%$search%' $paramglobal ) or ( kdtrx like '%$search%' $paramglobal ) order by kdtrx asc";
        $getResult = $this->m_global->q_trxtype($param)->getResult();
        $count = $this->m_global->q_trxtype($paramglobal)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function option_mcustomer(){

        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (custcode like '%$search%' $paramglobal ) or ( custname like '%$search%' $paramglobal ) order by custname asc";
        $getResult = $this->m_global->q_customer($param)->getResult();
        $count = $this->m_global->q_customer($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                'param' => $param,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function option_mcustomer_by_id(){
        $id = trim($this->request->getGet('var'));
        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = " and custcode='$id'";
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (custcode like '%$search%' $paramglobal ) or ( custname like '%$search%' $paramglobal ) order by custname asc";
        $getResult = $this->m_global->q_customer($param)->getResult();
        $count = $this->m_global->q_customer($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                'param' => $param,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function option_idbu(){

        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (kdcabang like '%$search%' $paramglobal ) or ( desc_cabang like '%$search%' $paramglobal ) order by desc_cabang asc";
        $getResult = $this->m_global->q_kantorwilayah($param)->getResult();
        $count = $this->m_global->q_kantorwilayah($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                'param' => $param,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }


    function list_branchjob(){

        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idbranch='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idbranch='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (idbranch like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmbranch like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by idbranch asc";
        //$param="";
        $getResult = $this->m_global->q_branchjob($param)->getResult();
        $count = $this->m_global->q_branchjob($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function option_idbu_by_id(){

        $id = trim($this->request->getGet('var'));
        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = " and kdcabang='$id' ";
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (kdcabang like '%$search%' $paramglobal ) or ( desc_cabang like '%$search%' $paramglobal ) order by desc_cabang asc";
        $getResult = $this->m_global->q_kantorwilayah($param)->getResult();
        $count = $this->m_global->q_kantorwilayah($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                'param' => $param,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }

    /* LIST KARYAWAN */
    function list_karyawan(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and nik='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and nik='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $page = intval($page);
        $limit = $perpage * $page;

        $param="  and ( coalesce(resign,'')!='YES' and nmlengkap like '%$search%' $paramglobal1 $paramglobal2 ) or ( coalesce(statuskepegawaian,'')!='KO' and nik like '%$search%'  $paramglobal1 $paramglobal2 ) order by nmlengkap asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_lv_m_karyawan($param)->getResult();
        $count = $this->m_global->q_lv_m_karyawan($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_karyawan_by_id(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getGet('var'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_param_global_');
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and ( nik like '%$search%' $paramglobal ) order by nmlengkap asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_lv_m_karyawan($param)->getResult();
        $count = $this->m_global->q_lv_m_karyawan($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'param' => $param,
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }

    /* END LIST KARYAWAN */


    /* LIST DEPARTEMENT GLOBAL MODULE*/
    function list_departmen(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kddept='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kddept='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (kddept like '%$search%' $paramglobal1 $paramglobal2 ) or (nmdept like '%$search%' $paramglobal1 $paramglobal2 ) order by nmdept asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_departmen($param)->getResult();
        $count = $this->m_global->q_departmen($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_departmen_nm(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and nmdept='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and nmdept='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (kddept like '%$search%' $paramglobal1 $paramglobal2 ) or (nmdept like '%$search%' $paramglobal1 $paramglobal2 ) order by nmdept asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_departmen($param)->getResult();
        $count = $this->m_global->q_departmen($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }



    function list_lvljabatan_nm(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = $pg;
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and nmlvljabatan='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and nmlvljabatan='$varPost'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (kdlvl like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmlvljabatan like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmlvljabatan asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_lvljabatan($param)->getResult();
        $count = $this->m_global->q_lvljabatan($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }


    function list_subdepartmen(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(kddept,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdsubdept='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdsubdept='$varPost'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (kdsubdept like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmsubdept like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmsubdept asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_subdepartmen($param)->getResult();
        $count = $this->m_global->q_subdepartmen($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'getResultparam' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_subdepartmen_by_id(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getGet('var'));
        $page = intval($page);
        $limit = $perpage * $page;

        //if (!empty($pg) or $pg!=='') {
        $paramglobal = " and trim(coalesce(kdsubdept,'')) ='$pg'";
//        } else {
//            $paramglobal = "";
//        }

        $param=" and (kdsubdept like '%$search%' $paramglobal ) or (nmsubdept like '%$search%' $paramglobal ) order by nmsubdept asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_subdepartmen($param)->getResult();
        $count = $this->m_global->q_subdepartmen($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_jabatan(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;
        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(kdsubdept,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdjabatan='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdjabatan='$varPost'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (kdjabatan like '%$search%' $paramglobal $paramglobal1 $paramglobal2  ) or (nmjabatan like '%$search%' $paramglobal $paramglobal1 $paramglobal2  ) order by nmjabatan asc";
        $getResult = $this->m_global->q_jabatan($param)->getResult();
        $count = $this->m_global->q_jabatan($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                //'paramglobal' => $paramglobal,
                //'parameter' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_jabatan_by_id(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getGet('var'));
        $page = intval($page);
        $limit = $perpage * $page;
        //if (!empty($pg) or $pg!=='') {
        $paramglobal = " and trim(coalesce(kdjabatan,'')) ='$pg'";
//        } else {
//            $paramglobal = "";
//        }

        $param=" and (kdjabatan like '%$search%' $paramglobal ) or (nmjabatan like '%$search%' $paramglobal ) order by nmjabatan asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_jabatan($param)->getResult();
        $count = $this->m_global->q_jabatan($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_lvljabatan(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = $pg;
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdlvl='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdlvl='$varPost'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (kdlvl like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmlvljabatan like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmlvljabatan asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_lvljabatan($param)->getResult();
        $count = $this->m_global->q_lvljabatan($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_lvljabatan_by_id(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getGet('var'));
        $page = intval($page);
        $limit = $perpage * $page;
        $paramglobal= " and kdlvl='$pg'";
        $param=" and (kdlvl like '%$search%' $paramglobal ) or (nmlvljabatan like '%$search%' $paramglobal ) order by nmlvljabatan asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_lvljabatan($param)->getResult();
        $count = $this->m_global->q_lvljabatan($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }
    /* END LIST DEPARTEMENT GLOBAL MODULE*/


    function list_regu(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getGet('var'));
        if (!empty($pg)) {
            $paramglobal = " and kdregu='$pg'";
        } else {
            $paramglobal = "";
        }

        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (kdregu like '%$search%' $paramglobal ) or (nmregu like '%$search%' $paramglobal ) order by nmregu asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_regu($param)->getResult();
        $count = $this->m_global->q_regu($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }


    function golongan_darah()
    {
        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and goldarah='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and goldarah='$varPost'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (nmgoldarah like '%$search%' $paramglobal $paramglobal1 $paramglobal2) or ( goldarah like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmgoldarah asc";
        $getResult = $this->m_global->q_golongandarah($param)->getResult();
        $count = $this->m_global->q_golongandarah($paramglobal)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function jenis_kelamin()
    {
        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idkelamin='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idkelamin='$varPost'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (nmkelamin like '%$search%' $paramglobal $paramglobal1 $paramglobal2) or ( idkelamin like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmkelamin asc";
        $getResult = $this->m_global->q_kelamin($param)->getResult();
        $count = $this->m_global->q_kelamin($paramglobal)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function agama()
    {
        $nama = $this->session->get('nik');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdagama='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdagama='$varPost'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (nmagama like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or ( kdagama like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmagama asc";
        $getResult = $this->m_global->q_agama($param)->getResult();
        $count = $this->m_global->q_agama($paramglobal)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'search' => $search,
                //'perpage' => $perpage,
                'items' => $getResult,
                //'limit' => $limit,
                'incomplete_getResults' => false,
                //'group' => $getResult,
                'paramglobal' => $paramglobal,
            ),
            JSON_PRETTY_PRINT
        );
    }

    //// division divisi
    ///
    function list_division(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and iddivision='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and iddivision='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (iddivision like '%$search%' $paramglobal $paramglobal1 $paramglobal2) or (nmdivision like '%$search%' $paramglobal  $paramglobal1 $paramglobal2) order by nmdivision asc";
        //$param="";
        $getResult = $this->m_global->q_division($param)->getResult();
        $count = $this->m_global->q_division($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }
    // cost center

    function list_costcenter(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idcostcenter='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idcostcenter='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (idcostcenter like '%$search%' $paramglobal $paramglobal1 $paramglobal2) or (nmcostcenter like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmcostcenter asc";
        //$param="";
        $getResult = $this->m_global->q_costcenter($param)->getResult();
        $count = $this->m_global->q_costcenter($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }
    /// list golongan
    function list_golongan(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idgroupgol='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idgroupgol='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (idgroupgol like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmgroupgol like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmgroupgol asc";
        //$param="";
        $getResult = $this->m_global->q_groupgol($param)->getResult();
        $count = $this->m_global->q_groupgol($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }

    /// list warehouse/plant
    function list_plant(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and loccode='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and loccode='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (loccode like '%$search%' $paramglobal $paramglobal1 $paramglobal2) or (locaname like '%$search%'  $paramglobal $paramglobal1 $paramglobal2 ) order by locaname asc";
        //$param="";
        $getResult = $this->m_global->q_mgudang($param)->getResult();
        $count = $this->m_global->q_mgudang($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }

    /// list kepegawaian
    function list_kepegawaian(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdkepegawaian='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdkepegawaian='$varGet'";
        } else {
            $paramglobal2= "";
        }
        $param=" and (kdkepegawaian like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmkepegawaian like '%$search%' $paramglobal $paramglobal1 $paramglobal2  ) order by nmkepegawaian asc";
        //$param="";
        $getResult = $this->m_global->q_statuspegawai($param)->getResult();
        $count = $this->m_global->q_statuspegawai($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'parameter' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }

    /// list kepegawaian
    function list_ptkp(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kodeptkp='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kodeptkp='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (kodeptkp like '%$search%' $paramglobal $paramglobal1 $paramglobal2) order by kodeptkp asc";
        //$param="";
        $getResult = $this->m_global->q_ptkp($param)->getResult();
        $count = $this->m_global->q_ptkp($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }


    /// list kepegawaian
    function list_pendidikan(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdpendidikan='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdpendidikan='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (kdpendidikan like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmpendidikan like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmpendidikan asc";
        //$param="";
        $getResult = $this->m_global->q_pendidikan($param)->getResult();
        $count = $this->m_global->q_pendidikan($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }

    /// list bank
    function list_bank(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdbank='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdbank='$varGet'";
        } else {
            $paramglobal2= "";
        }
        $param=" and (kdbank like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmbank like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmbank asc";
        //$param="";
        $getResult = $this->m_global->q_bank($param)->getResult();
        $count = $this->m_global->q_bank($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }


    /* WAREHOUSE START */
    function list_mlocation(){
        $branch = $this->session->get('branch');
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idlocation='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idlocation='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $page = intval($page);
        $limit = $perpage * $page;

        // Hierarki gudang -> branch: filter sc_mst.mlocation.idbranchjob
        $branchJob   = trim((string) $this->request->getPost('_branchjob_'));
        $paramBranch = '';
        if ($branchJob !== '') {
            $branchJobEsc = str_replace("'", "''", $branchJob);
            $paramBranch  = " and trim(coalesce(idbranchjob,'')) = trim('$branchJobEsc') ";
        }

        $param=" and (idlocation like '%$search%' $paramglobal1 $paramglobal2 $paramBranch ) or (nmlocation like '%$search%' $paramglobal1 $paramglobal2 $paramBranch ) order by nmlocation asc";
        $getResult = $this->m_global->q_mlocation($param)->getResult();
        $count = $this->m_global->q_mlocation($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }


    function list_marea(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');

        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(idlocation,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and trim(coalesce(idarea,''))='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and trim(coalesce(idarea,''))='$varPost'";
        } else {
            $paramglobal2= "";
        }


        $param=" and (idarea like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmarea like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmarea asc";
        $getResult = $this->m_global->q_marea($param)->getResult();
        $count = $this->m_global->q_marea($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'getResultparam' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }


    function list_mgroup(){
        $branch = $this->session->get('branch');
        $search = strtoupper(trim($this->request->getPost('_search_')));
        $perpage = $this->request->getPost('_perpage_');
        $px = trim($this->request->getPost('_parameterx_'));
        $perpage = intval($perpage);
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idgroup='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idgroup='$varGet'";
        } else {
            $paramglobal2= "";
        }
        if (!empty($px)) {
            $parameterx = " and grouptype='$px'";
        } else {
            $parameterx = "";
        }

        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (idgroup like '%$search%' $paramglobal1 $paramglobal2 $parameterx ) or (nmgroup like '%$search%' $paramglobal1 $paramglobal2 $parameterx) order by nmgroup asc";
        $getResult = $this->m_global->q_mgroup($param)->getResult();
        $count = $this->m_global->q_mgroup($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'param' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }
    function list_msubgroup(){
        $branch = $this->session->get('branch');
        $search = strtoupper(trim($this->request->getPost('_search_')));
        $perpage = $this->request->getPost('_perpage_');
        $px = trim($this->request->getPost('_parameterx_'));
        $perpage = intval($perpage);
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('_var_'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idsubgroup='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idgroup='$varPost'";
        } else {
            $paramglobal2= "";
        }
        if (!empty($px)) {
            $parameterx = " and grouptype='$px'";
        } else {
            $parameterx = "";
        }

        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (idsubgroup like '%$search%' $paramglobal1 $paramglobal2 $parameterx ) or (nmsubgroup like '%$search%' $paramglobal1 $paramglobal2 $parameterx) order by nmsubgroup asc";
        $getResult = $this->m_global->q_msubgroup($param)->getResult();
        $count = $this->m_global->q_msubgroup($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'param' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_unit(){
        $branch = $this->session->get('branch');
        $search = strtoupper(trim($this->request->getPost('_search_')));
        $perpage = $this->request->getPost('_perpage_');
        $px = trim($this->request->getPost('_parameterx_'));
        $perpage = intval($perpage);
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idunit='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idunit='$varGet'";
        } else {
            $paramglobal2= "";
        }
        if (!empty($px)) {
            $parameterx = " and ctype='$px'";
        } else {
            $parameterx = "";
        }

        $parameterx = " and ctype='UNIT'";
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (idunit like '%$search%' $paramglobal1 $paramglobal2 $parameterx ) order by idunit asc";
        $getResult = $this->m_global->q_unit($param)->getResult();
        $count = $this->m_global->q_unit($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'param' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_subunit(){
        $branch = $this->session->get('branch');
        $search = strtoupper(trim($this->request->getPost('_search_')));
        $perpage = $this->request->getPost('_perpage_');
        $px = trim($this->request->getPost('_parameterx_'));
        $perpage = intval($perpage);
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idunit='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and parentunit='$varGet'";
        } else {
            $paramglobal2= "";
        }
        if (!empty($px)) {
            $parameterx = " and parentunit='$px'";
        } else {
            $parameterx = "";
        }

        $parameterx = " and ctype='SUBUNIT'";
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (idunit like '%$search%' $paramglobal1 $paramglobal2 $parameterx ) order by idunit asc";
        $getResult = $this->m_global->q_unit($param)->getResult();
        $count = $this->m_global->q_unit($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'param' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_item(){
        $branch = trim($this->session->get('branch'));
        $loccode = trim($this->session->get('loccode'));
        $search = strtoupper(trim($this->request->getPost('_search_')));
        $perpage = $this->request->getPost('_perpage_');
        $px = trim($this->request->getPost('_parameterx_'));
        $perpage = intval($perpage);
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));

        /* OPTIMASI: bila _pagesize_ dikirim (select2/typeahead), hasil dibatasi
           dengan LIMIT/OFFSET supaya tidak menarik seluruh master barang. */
        $pagesize = intval($this->request->getPost('_pagesize_'));

        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idbarang='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idbarang='$varPost'";
        } else {
            $paramglobal2= "";
        }

        $parameterx = " and coalesce(chold,'NO')!='YES'";
        $page = intval($page);
        if ($page < 1) { $page = 1; }
        $limit = $perpage * $page;

        // Sanitasi search agar karakter ' / % / _ tidak memicu SQL error
        $search = str_replace(["'", "\\", "%", "_"], ["", "", "\\%", "\\_"], $search);

        $param=" and ( (idbarang like '%$search%' $paramglobal1 $paramglobal2 $parameterx ) or (nmbarang like '%$search%' $paramglobal1 $paramglobal2 $parameterx ) ) order by nmbarang asc";

        header('Content-Type: application/json');

        if ($pagesize > 0) {
            /* MODE PAGINATED (dipakai select2) — hemat bandwidth & waktu render. */
            $offset = ($page - 1) * $pagesize;
            // ambil 1 baris ekstra untuk mendeteksi apakah masih ada halaman berikutnya
            $getResult = $this->m_balance->q_item_param($param, $pagesize + 1, $offset)->getResult();
            $more = count($getResult) > $pagesize;
            if ($more) {
                $getResult = array_slice($getResult, 0, $pagesize);
            }

            echo json_encode(
                array(
                    'total_count' => count($getResult),
                    'items' => $getResult,
                    'more' => $more,
                    'incomplete_getResults' => false,
                    'param' => $param,
                ),
                JSON_PRETTY_PRINT
            );
            return;
        }

        /* MODE LEGACY (tanpa limit) — dipakai modul lain yang butuh seluruh data. */
        $getResult = $this->m_balance->q_item_param($param)->getResult();
        $count = count($getResult); // hindari query count kedua yang identik

        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'param' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }

    function list_item_std_cost(){
        $branch = trim($this->session->get('branch'));
        $loccode = trim($this->session->get('loccode'));
        $search = strtoupper(trim($this->request->getPost('_search_')));
        $perpage = $this->request->getPost('_perpage_');
        $px = trim($this->request->getPost('_parameterx_'));
        $docdate = trim((string) $this->request->getPost('docdate'));
        $docdate = ($docdate === '') ? date('Y-m-d') : date('Y-m-d', strtotime($docdate));

        $perpage = intval($perpage);
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));

        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1 = " and a.idbarang='$varGet'"; // tambahkan a.
        } else {
            $paramglobal1 = "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2 = " and a.idbarang='$varPost'"; // tambahkan a.
        } else {
            $paramglobal2 = "";
        }
        if (!empty($px) or $px!=='') {
            $paramglobal3 = " and a.idgroup='$px'"; // tambahkan a.
        } else {
            $paramglobal3 = "";
        }

        $parameterx = " and coalesce(a.chold,'NO')!='YES'"; // tambahkan a.
        $page = intval($page);
        $limit = $perpage * $page;

        // Sanitasi search agar karakter ' / % / _ tidak memicu SQL error
        $search = str_replace(["'", "\\", "%", "_"], ["", "", "\\%", "\\_"], $search);

        // Build parameter untuk query dengan alias a.
        $param = " and ( (a.idbarang like '%$search%' $paramglobal1 $paramglobal2 $parameterx $paramglobal3)
                or (a.nmbarang like '%$search%' $paramglobal1 $paramglobal2 $parameterx $paramglobal3) )
                order by a.nmbarang asc";

        // Panggil model dengan parameter docdate
        $getResult = $this->m_balance->q_item_std_cost_param($param, $docdate)->getResult();
        $count = $this->m_balance->q_item_std_cost_param($param, $docdate)->getNumRows();

        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'param' => $param,
                'docdate' => $docdate
            ),
            JSON_PRETTY_PRINT
        );
    }

    public function list_item_bom()
    {
        // Baca parameter POST (untuk Select2)
        $search  = strtoupper(trim($this->request->getPost('_search_')));
        $docdate = trim($this->request->getVar('docdate'));
        $wono    = trim($this->request->getVar('wono'));
        // $var     = trim($this->request->getVar('var'));

        // Baca parameter GET (untuk else)
        $varGet  = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));

        // Siapkan parameter tambahan untuk ID spesifik
        $paramId = "";
        if (!empty($varGet) && $varGet !== '') {
            $paramId = " AND a.idbarang = '{$varGet}'";
        } elseif (!empty($varPost) && $varPost !== '') {
            $paramId = " AND a.idbarang = '{$varPost}'";
        }

        // Default docdate
        if (empty($docdate)) {
            $docdate = date('Y-m-d');
        }

        // Sanitasi search agar karakter ' / % / _ tidak memicu SQL error
        $search = str_replace(["'", "\\", "%", "_"], ["", "", "\\%", "\\_"], $search);

        // Build WHERE clause
        $param = "";
        if (!empty($search)) {
            $param = " AND (a.idbarang ILIKE '%{$search}%' OR a.nmbarang ILIKE '%{$search}%')";
        }

        // Tambahkan filter ID jika ada (dari GET atau POST)
        $param .= $paramId;

        // Eksekusi query
        $result = $this->m_balance
            ->q_item_bom_param($param, $docdate, $wono)
            ->getResult();

        $count = count($result);

        return $this->response->setJSON([
            'total_count' => $count,
            'items'       => $result,
            'param'       => $param,     // Optional: untuk debug
            'docdate'     => $docdate,   // Optional: untuk debug
            'wono'        => $wono       // Optional: untuk debug
        ]);
    }

    /**
     * Lookup BOM Item khusus Penerimaan Barang Produksi (BP):
     * mengambil BARANG JADI dari sc_trx.workingorder_bom_mst.
     * Endpoint list_item_bom() tetap memakai komponen (workingorder_bom_dtl).
     */
    public function list_item_barangjadi()
    {
        // Baca parameter POST (untuk Select2)
        $search  = strtoupper(trim($this->request->getPost('_search_')));
        $docdate = trim($this->request->getVar('docdate'));
        $wono    = trim($this->request->getVar('wono'));

        // Baca parameter GET (untuk else)
        $varGet  = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));

        // Siapkan parameter tambahan untuk ID spesifik
        $paramId = "";
        if (!empty($varGet) && $varGet !== '') {
            $paramId = " AND a.idbarang = '{$varGet}'";
        } elseif (!empty($varPost) && $varPost !== '') {
            $paramId = " AND a.idbarang = '{$varPost}'";
        }

        // Default docdate
        if (empty($docdate)) {
            $docdate = date('Y-m-d');
        }

        // Sanitasi search agar karakter ' / % / _ tidak memicu SQL error
        $search = str_replace(["'", "\\", "%", "_"], ["", "", "\\%", "\\_"], $search);

        // Build WHERE clause
        $param = "";
        if (!empty($search)) {
            $param = " AND (a.idbarang ILIKE '%{$search}%' OR a.nmbarang ILIKE '%{$search}%')";
        }

        // Tambahkan filter ID jika ada (dari GET atau POST)
        $param .= $paramId;

        // Eksekusi query (barang jadi dari workingorder_bom_mst)
        $result = $this->m_balance
            ->q_item_barangjadi_param($param, $docdate, $wono)
            ->getResult();

        $count = count($result);

        return $this->response->setJSON([
            'total_count' => $count,
            'items'       => $result,
            'param'       => $param,
            'docdate'     => $docdate,
            'wono'        => $wono
        ]);
    }

    function list_supplier(){
        $branch = trim($this->session->get('branch'));
        $loccode = trim($this->session->get('loccode'));
        $search = strtoupper(trim($this->request->getPost('_search_')));
        $perpage = $this->request->getPost('_perpage_');
        $px = trim($this->request->getPost('_parameterx_'));
        $perpage = intval($perpage);
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and nmsupplier='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and nmsupplier='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (nmsupplier like '%$search%' $paramglobal1 $paramglobal2 ) ";
        $getResult = $this->m_global->q_supplier($param)->getResult();
        $count = $this->m_global->q_supplier($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'param' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }


    function list_outstanding_po(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');

        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(idlocation,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and trim(coalesce(idarea,''))='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and trim(coalesce(idarea,''))='$varPost'";
        } else {
            $paramglobal2= "";
        }


        $param=" and (docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) ";
        $getResult = $this->m_global->q_po_outstanding($param)->getResult();
        $count = $this->m_global->q_po_outstanding($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'getResultparam' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }
    /* WAREHOUSE END */
    /* BATCH PER ITEM & PERGUDANG */
    function list_batch_item(){
        $branch = trim($this->session->get('branch'));
        $loccode_sessions = trim($this->session->get('loccode'));
        $loccodePost = trim($this->request->getPost('loccode'));
        $loccodeGet = trim($this->request->getGet('loccode'));

        $search = strtoupper(trim($this->request->getPost('_search_')));
        $perpage = $this->request->getPost('_perpage_');
        $px = trim($this->request->getPost('_parameterx_'));
        $perpage = intval($perpage);
        $page = $this->request->getPost('_page_');
        $varGet = trim($this->request->getGet('_var_'));
        $varPost = trim($this->request->getPost('_var_'));


//        if (!empty($loccodeGet) or $loccodeGet!=='') {
//            $pidlocationGet= " and coalesce(idlocation,'')='$loccodeGet'";
//        } else {
//            $pidlocationGet= "";
//        }
//        if (!empty($loccodePost) or $loccodePost!=='') {
//            $pidlocationPost= " and coalesce(idlocation,'')='$loccodePost'";
//        } else {
//            $pidlocationPost= "";
//        }

        $px = trim($this->request->getPost('_parameterx_') ?? '');

// Jika ID barang kosong, jangan tampilkan pilihan batch
        if ($px === '') {
            header('Content-Type: application/json');
            echo json_encode([
                'total_count' => 0,
                'items' => [],
                'incomplete_getResults' => false,
                'param' => 'ID BARANG KOSONG'
            ], JSON_PRETTY_PRINT);
            return;
        }

        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and batch='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and trim(batch)='$varPost'";
        } else {
            $paramglobal2= " ";
            //$paramglobal2= " and trim(batch)='$varPost'";
        }

        if (!empty($px) or $px!=='') {
            $paramitem= " and idbarang='$px'";
        } else {
            $paramitem= "";
        }

        //$parameterx = " $pidlocationGet $pidlocationPost ";
        $page = intval($page);
        $limit = $perpage * $page;

        $param=" and (batch like '%$search%' $paramitem $paramglobal1 $paramglobal2  ) ";
        $getResult = $this->m_balance->q_stkgdw_batch_selecting($param)->getResult();
        $count = $this->m_balance->q_stkgdw_batch_selecting($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
                'param' => $param,
            ),
            JSON_PRETTY_PRINT
        );
    }
    /* ==========================================================
     * LIST NO. CAPEX (SELECT2) - sc_im.capex
     * value    : docno (trim)
     * tampilan : docno || desc_jns
     * ========================================================== */
    public function list_capex()
    {
        try {
            $search  = strtoupper(trim($this->request->getPost('_search_') ?? ''));
            $perpage = (int) ($this->request->getPost('_perpage_') ?? 30);
            $page    = (int) ($this->request->getPost('_page_') ?? 1);

            if ($perpage <= 0) $perpage = 30;
            if ($page <= 0) $page = 1;

            $offset = ($page - 1) * $perpage;

            $where  = "";
            $params = [];

            if ($search !== '') {
                $where    = " AND (upper(trim(docno)) LIKE ? OR upper(coalesce(desc_jns, '')) LIKE ?) ";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
            }

            $sqlCount  = "SELECT count(*) AS total FROM sc_im.capex WHERE 1 = 1 {$where}";
            $countRow  = $this->db->query($sqlCount, $params)->getRowArray();

            $sqlData = "SELECT trim(docno) AS docno, coalesce(desc_jns, '') AS desc_jns
                          FROM sc_im.capex
                         WHERE 1 = 1 {$where}
                         ORDER BY trim(docno) DESC
                         LIMIT ? OFFSET ?";

            $paramsData   = $params;
            $paramsData[] = $perpage;
            $paramsData[] = $offset;

            $rows = $this->db->query($sqlData, $paramsData)->getResultArray();

            $items = [];
            foreach ($rows as $row) {
                $docno = trim($row['docno']);
                $desc  = trim($row['desc_jns']);

                $items[] = [
                    'id'       => $docno,
                    'text'     => ($desc !== '') ? $docno . ' || ' . $desc : $docno,
                    'docno'    => $docno,
                    'desc_jns' => $desc,
                ];
            }

            return $this->response->setJSON([
                'total_count'           => (int) ($countRow['total'] ?? 0),
                'items'                 => $items,
                'incomplete_getResults' => false,
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'total_count'           => 0,
                'items'                 => [],
                'incomplete_getResults' => false,
                'message'               => $e->getMessage(),
            ], 500);
        }
    }

    /* BATCH PER ITEM & PERGUDANG */
    /* INSERT NEW BATCH */
    function add_newbatch(){

        $idbarang =  strtoupper(trim($this->request->getPost('idbarang')));
        $batch =  strtoupper(trim($this->request->getPost('batch')));
        //$idlocation =  strtoupper(trim($this->request->getPost('loccode')));
        $parameter = " and idbarang='$idbarang' and batch='$batch'";
        $cekstkgdw = $this->m_balance->q_stkgdw_batch_selecting($parameter)->getNumRows();
        if (!empty($idbarang) and !empty($batch) and $cekstkgdw<=0) {
            $builder = $this->db->table('sc_mst.batch');
            $info = array(
                'idbarang' => $idbarang,
                'batch' => $batch,
            );
            $builder->insert($info);

            header('Content-Type: application/json');
            echo json_encode(
                array(
                    'idbarang' => $idbarang,
                    'batch' => $batch,
                    'messages' => $batch.' Berhasil Ditambahkan',
                    'status' => true,
                ),
                JSON_PRETTY_PRINT
            );
        } else {
            header('Content-Type: application/json');
            echo json_encode(
                array(
                    'idbarang' => $idbarang,
                    'batch' => $batch,
                    'messages' => 'Batch sudah ada/Pilih Batch',
                    'status' => false,
                ),
                JSON_PRETTY_PRINT
            );
        }

    }
    /* INSERT NEW BATCH */



    function list_market(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(idmarket,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idmarket='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idmarket='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (idmarket like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmmarket) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmmarket asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_market($param)->getResult();
        $count = $this->m_global->q_market($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }



    function list_gradecust(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(kdgradecust,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdgradecust='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdgradecust='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (kdgradecust like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmgradecust) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmgradecust asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_gradecust($param)->getResult();
        $count = $this->m_global->q_gradecust($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }



    function list_salesman(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(kdsalesman,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdsalesman='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdsalesman='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (kdsalesman like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmsalesman) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmsalesman asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_salesman($param)->getResult();
        $count = $this->m_global->q_salesman($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }



    function list_kolektor(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(kdkolektor,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdkolektor='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdkolektor='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (kdkolektor like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmkolektor) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmkolektor asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_kolektor($param)->getResult();
        $count = $this->m_global->q_kolektor($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }



    function list_coa(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $paramglobal_bantuan = trim($this->request->getPost('_parameterx_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(idcoa,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idcoa='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idcoa='$varGet'";
        } else {
            $paramglobal2= "";
        }

        if (!empty($paramglobal_bantuan) or $paramglobal_bantuan!=='') {
            $paramglobal_b= " $paramglobal_bantuan";
        } else {
            $paramglobal_b= "";
        }


        $param=" and (idcoa like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobal_b ) or (upper(nmcoa) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobal_b ) order by level asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_coa($param)->getResult();
        $count = $this->m_global->q_coa($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }



    function list_currency(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        // Ambil docdate dari parameter (bisa dari GET atau POST)
        $docdate = trim($this->request->getGet('docdate'));
        if (empty($docdate)) {
            $docdate = trim($this->request->getPost('docdate'));
        }

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(currcode,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and currcode='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and currcode='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (currcode like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(currname) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by currcode asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_currency($param, $docdate)->getResult();
        $count = $this->m_global->q_currency($param, $docdate)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }



    function list_tax(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(idtax,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idtax='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idtax='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (idtax like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmtax) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by idtax asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_tax($param)->getResult();
        $count = $this->m_global->q_tax($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }




    function list_customer(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(kdcustomer,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdcustomer='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdcustomer='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $paramtype = strtoupper(trim((string) $this->request->getPost('_paramtype_')));
        $paramtypeFilter = '';
        if (in_array($paramtype, array('CUSTOMER', 'CUSTDEST', 'TRADER', 'ENDUSER'), true)) {
            $paramtypeFilter = " and upper(trim(coalesce(customertype, 'CUSTOMER'))) = '$paramtype'";
        }

        $param=" and ((kdcustomer like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmcustomer) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 )) $paramtypeFilter order by kdcustomer asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_customer_new($param)->getResult();
        $count = $this->m_global->q_customer_new($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }




    function list_golonganbarang(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(idgolonganbarang,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idgolonganbarang='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idgolonganbarang='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (idgolonganbarang like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmgolonganbarang) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by idgolonganbarang asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_golonganbarang($param)->getResult();
        $count = $this->m_global->q_golonganbarang($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }




    function list_jenisproduk(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(idjenisproduk,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idjenisproduk='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idjenisproduk='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (idjenisproduk like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmjenisproduk) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by idjenisproduk asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_jenisproduk($param)->getResult();
        $count = $this->m_global->q_jenisproduk($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }





    function list_kelompokbarang(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(idkelompokbarang,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idkelompokbarang='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idkelompokbarang='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (idkelompokbarang like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmkelompokbarang) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by idkelompokbarang asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_kelompokbarang($param)->getResult();
        $count = $this->m_global->q_kelompokbarang($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }






    function list_principal(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(idprincipal,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and idprincipal='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and idprincipal='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and (idprincipal like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmprincipal) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by idprincipal asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_principal($param)->getResult();
        $count = $this->m_global->q_principal($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }





    function list_supplier_new(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(kdsupplier,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and kdsupplier='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and kdsupplier='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((kdsupplier like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(nmsupplier) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 )) order by kdsupplier asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_supplier_new($param)->getResult();
        $count = $this->m_global->q_supplier_new($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }


    function list_cust_and_supplier()
    {
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');

        $param_c = "";

        $search = strtoupper(trim($this->request->getPost('_search_')));

        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);

        $page = $this->request->getPost('_page_');
        $page = intval($page);

        $pg = trim($this->request->getPost('_paramglobal_'));

        $limit = $perpage * $page;

        if (!empty($pg)) {
            $paramglobal = " and trim(coalesce(kode,'')) = '$pg' ";
        } else {
            $paramglobal = "";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));

        if (!empty($varGet)) {
            $paramglobal1 = " and trim(kode) = '$varGet' ";
        } else {
            $paramglobal1 = "";
        }

        if (!empty($varPost)) {
            $paramglobal2 = " and trim(kode) = '$varPost' ";
        } else {
            $paramglobal2 = "";
        }

        $param = "
            and (
                upper(kode) like '%$search%'
                or upper(nama) like '%$search%'
            )
            $paramglobal
            $paramglobal1
            $paramglobal2
            order by kode asc
        ";

        $getResult = $this->m_global->q_cust_and_supplier($param)->getResult();
        $count = $this->m_global->q_cust_and_supplier($param)->getNumRows();

        header('Content-Type: application/json');

        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }





    function list_pp(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg)) {
            $paramglobal = " and substring(trim(pp.docno) from '.*/([A-Z]{2})') = '$pg'";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and pp.docno='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and pp.docno='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((pp.docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(keterangan) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 )) order by pp.docno asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_pp($param)->getResult();
        $count = $this->m_global->q_pp($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }




    function list_po(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $pg2 = trim($this->request->getPost('_paramglobalsup_'));
        $page = intval($page);
        $limit = $perpage * $page;

        // if (!empty($pg) or $pg!=='') {
        //     $paramglobal = " and trim(coalesce(docno,'')) ='$pg'";
        // } else {
        //     $paramglobal = "";
        // }
        if (!empty($pg)) {
            $paramglobal = " and substring(trim(po.docno) from '.*/([A-Z]{2})') = '$pg'";
        }

        if (!empty($pg2)) {
            $paramglobalsup = " and trim(po.kdsupplier) = '$pg2'";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and po.docno='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and po.docno='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((po.docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobalsup ) or (upper(keterangan) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobalsup)) order by po.docno asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_po($param)->getResult();
        $count = $this->m_global->q_po($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }





    function list_lpb(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $pg2 = trim($this->request->getPost('_paramglobalsup_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and substring(trim(lpb.docno) from '.*/([A-Z]{2})') = '$pg'";
        } else {
            $paramglobal = "";
        }

        if (!empty($pg2)) {
            $paramglobalsup = " and trim(lpb.kdsupplier) = '$pg2'";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and docno='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and docno='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((lpb.docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2  $paramglobalsup ) or (upper(keterangan) like '%$search%' $paramglobal $paramglobal1 $paramglobal2  $paramglobalsup )) order by lpb.docno asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_lpb($param)->getResult();
        $count = $this->m_global->q_lpb($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }





    function list_so(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $pg2 = trim($this->request->getPost('_paramglobalcust_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and substring(trim(so.docno) from '.*/([A-Z]{2})') = '$pg'";
        } else {
            $paramglobal = "";
        }

        if (!empty($pg2)) {
            $paramglobalcust = " and trim(so.kdcustomer) = '$pg2'";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and so.docno='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and so.docno='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((so.docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobalcust) or (upper(keterangan) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobalcust)) order by so.docno asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_so($param)->getResult();
        $count = $this->m_global->q_so($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }

    function list_do(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $pg2 = trim($this->request->getPost('_paramglobalcust_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(d.docno,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        if (!empty($pg2)) {
            $paramglobalcust = " and trim(d.kdcustomer) = '$pg2'";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and d.docno='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and d.docno='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((d.docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobalcust) or (upper(keterangan) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobalcust)) order by d.docno asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_do($param)->getResult();
        $count = $this->m_global->q_do($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }


    function list_sj(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        $pg2 = trim($this->request->getPost('_paramglobalcust_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(sj.docno,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        if (!empty($pg2)) {
            $paramglobalcust = " and trim(sj.kdcustomer) = '$pg2'";
        }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and sj.docno='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and sj.docno='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((sj.docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobalcust) or (upper(keterangan) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 $paramglobalcust)) order by sj.docno asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_sj($param)->getResult();
        $count = $this->m_global->q_sj($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }

    function list_bom(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        // $pg2 = trim($this->request->getPost('_paramglobalcust_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(bom.docno,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        // if (!empty($pg2)) {
        //     $paramglobalcust = " and trim(bom.kdcustomer) = '$pg2'";
        // }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and bom.docno='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and bom.docno='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((bom.docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(keterangan) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 )) order by bom.docno asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_bom($param)->getResult();
        $count = $this->m_global->q_bom($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }

    function list_woe(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        // $pg2 = trim($this->request->getPost('_paramglobalcust_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(woe.docno,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        // if (!empty($pg2)) {
        //     $paramglobalcust = " and trim(woe.kdcustomer) = '$pg2'";
        // }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and woe.docno='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and woe.docno='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((woe.docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(keterangan) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 )) order by woe.docno asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_woe($param)->getResult();
        $count = $this->m_global->q_woe($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }


    function list_wo(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $pg = trim($this->request->getPost('_paramglobal_'));
        // $pg2 = trim($this->request->getPost('_paramglobalcust_'));
        $page = intval($page);
        $limit = $perpage * $page;

        if (!empty($pg) or $pg!=='') {
            $paramglobal = " and trim(coalesce(wo.docno,'')) ='$pg'";
        } else {
            $paramglobal = "";
        }

        // if (!empty($pg2)) {
        //     $paramglobalcust = " and trim(wo.kdcustomer) = '$pg2'";
        // }

        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and wo.docno='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and wo.docno='$varGet'";
        } else {
            $paramglobal2= "";
        }

        $param=" and ((wo.docno like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (upper(keterangan) like '%$search%' $paramglobal $paramglobal1 $paramglobal2 )) order by wo.docno asc";
        //$param="";
        // $getResult = $this->m_skperingatan->q_mst_karyawan()->getResult();
        $getResult = $this->m_global->q_wo($param)->getResult();
        $count = $this->m_global->q_wo($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );

    }

    public function list_workingorder_bom()
    {
        $search   = strtoupper(trim($this->request->getPost('_search_')));
        $perpage  = intval($this->request->getPost('_perpage_'));
        $page     = intval($this->request->getPost('_page_'));
        $docref   = trim($this->request->getPost('docref'));

        $param = "";

        if ($docref != '') {
            $param .= " AND trim(bom.docref) = '$docref' ";
        }

        if ($search != '') {
            $param .= " AND (
                    upper(bom.docno) LIKE '%$search%'
                OR upper(bom.desc_bom) LIKE '%$search%'
            )";
        }

        $param .= " ORDER BY bom.docno ASC";

        $getResult = $this->m_global->q_workingorder_bom($param)->getResult();
        $count     = $this->m_global->q_workingorder_bom($param)->getNumRows();

        return $this->response->setJSON([
            'total_count'=>$count,
            'items'=>$getResult,
            'incomplete_getResults'=>false
        ]);
    }


    public function list_workingorder_item()
    {
        $search  = strtoupper(trim($this->request->getPost('_search_')));
        $perpage = intval($this->request->getPost('_perpage_'));
        $page    = intval($this->request->getPost('_page_'));
        $docref  = trim($this->request->getPost('docref'));
        $docnobom  = trim($this->request->getPost('docnobom'));

        $param = "";

        if ($docref != '') {
            $param .= " AND trim(docref) = '$docref' ";
        }

        if ($docnobom != '') {
            $param .= " AND trim(docno) = '$docnobom' ";
        }

        if ($search != '') {
            $param .= "
                AND (
                    upper(idbarang) LIKE '%$search%'
                    OR upper(nmbarang) LIKE '%$search%'
                )
            ";
        }

        $param .= " ORDER BY nmbarang ASC";

        $getResult = $this->m_global->q_workingorder_item($param)->getResult();
        $count     = $this->m_global->q_workingorder_item($param)->getNumRows();

        return $this->response->setJSON([
            'total_count'=>$count,
            'items'=>$getResult,
            'incomplete_getResults'=>false
        ]);
    }


    public function get_tax_percent()
    {
        $db = db_connect();
        $idtax = $this->request->getPost('idtax');

        $tax = $db->table('sc_mst.tax_dtl')
            ->select('percentation')
            ->where('idtax', $idtax)
            ->get()
            ->getResultArray();

        $percent = 0;

        foreach ($tax as $t) {
            $percent += $t['percentation'];
        }

        return $this->response->setJSON([
            'percent' => $percent
        ]);
    }


    public function updatePrintStatus()
    {
        $request = service('request');
        $data = $request->getJSON();
        $nama = trim($this->session->get('nama'));
        $docno = $data->docno;
        $module = $data->module;
        $menu = $data->menu;
        $table = $data->table;

        $db = \Config\Database::connect();

        // optional: whitelist table

        $OYE = $db->table($table)
            ->set('status', 'P')
            ->set('printby', $nama)
            ->set('printdate', date('Y-m-d H:i:s'))
            ->set('printcount', 'COALESCE(printcount, 0) + 1', false)
            ->where('docno', $docno)
            ->update();

        if (!$OYE) {
            return $this->response->setJSON(['status' => 'invalid table']);
        }
        $this->m_global->insertlogtrans(
            $docno,
            'P',               // action: PRINT (1 huruf)
            $module,           // kode module dari menuprg: I.P, I.S, dll
            $menu              // kode menu dari menuprg: I.P.A.1, I.P.A.3, dll
        );
        return $this->response->setJSON(['status' => 'ok']);
    }

    function list_bank_sales(){
        $branch = $this->session->get('branch');
        $idbu = $this->session->get('idbu');
        $param_c="";
        //$count = $this->m_instock->q_kdgroup_param($param_c)->getNumRows();
        $search = strtoupper($this->request->getPost('_search_'));
        $perpage = $this->request->getPost('_perpage_');
        $perpage = intval($perpage);
        //$perpage = $perpage < 1 ? $count : $perpage;
        $page = $this->request->getPost('_page_');
        $paramglobal = $this->request->getPost('_paramglobal_');
        $page = intval($page);
        $limit = $perpage * $page;
        $varGet = trim($this->request->getGet('var'));
        $varPost = trim($this->request->getPost('var'));
        if (!empty($varGet) or $varGet!=='') {
            $paramglobal1= " and id='$varGet'";
        } else {
            $paramglobal1= "";
        }
        if (!empty($varPost) or $varPost!=='') {
            $paramglobal2= " and id='$varGet'";
        } else {
            $paramglobal2= "";
        }
        $param=" and (id::text like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) or (nmbank like '%$search%' $paramglobal $paramglobal1 $paramglobal2 ) order by nmbank asc";
        //$param="";
        $getResult = $this->m_global->q_banks($param)->getResult();
        $count = $this->m_global->q_banks($param)->getNumRows();
        header('Content-Type: application/json');
        echo json_encode(
            array(
                'total_count' => $count,
                'items' => $getResult,
                'incomplete_getResults' => false,
            ),
            JSON_PRETTY_PRINT
        );
    }


    /* AVERAGE STOCK / PERSEDIAAN  */
    function list_avg_stock()
    {
        $loccodePost = trim($this->request->getPost('loccode'));
        $loccodeGet  = trim($this->request->getGet('loccode'));
        $loccode     = $loccodePost !== '' ? $loccodePost : $loccodeGet;

        $px      = trim($this->request->getPost('_parameterx_'));
        $varPost = trim($this->request->getPost('_var_'));
        $varGet  = trim($this->request->getGet('_var_'));
        $batch   = $varPost !== '' ? $varPost : $varGet;

        $search  = strtoupper(trim($this->request->getPost('_search_')));

        $param = " and 1=1 ";

        if ($loccode !== '') {
            $param .= " and coalesce(idlocation,'') = " . $this->db->escape($loccode);
        }
        if ($px !== '') {
            $param .= " and idbarang = " . $this->db->escape($px);
        }
        if ($batch !== '') {
            $param .= " and trim(batch) = " . $this->db->escape($batch);
        } else {
            $param .= " and trim(batch) = '' ";
        }
        if ($search !== '') {
            $param .= " and batch like " . $this->db->escape('%' . $search . '%');
        }

        $getResult = $this->m_balance->q_stkblc_avgcost_selecting($param)->getResult();
        $count     = count($getResult);

        return $this->response->setJSON([
            'total_count' => $count,
            'items'       => $getResult,
            'param'       => $param,
        ]);
    }


    public function list_unit_item()
    {
        // =========================================
        // REQUEST
        // =========================================

        $search = strtoupper(
            trim($this->request->getPost('_search_'))
        );

        $idbarang = trim($this->request->getVar('idbarang'));
        $idunit   = trim($this->request->getVar('idunit'));


        // =========================================
        // VALIDASI
        // =========================================

        if (empty($idbarang)) {
            return $this->response
                ->setContentType('application/json')
                ->setJSON([
                    'total_count' => 0,
                    'items' => [],
                    'message' => 'ID Barang tidak boleh kosong'
                ]);
        }


        // =========================================
        // PARAMETER ID BARANG
        // =========================================

        $param = "
        AND TRIM(idbarang) = " . $this->db->escape($idbarang) . "
    ";


        // =========================================
        // PARAMETER ID UNIT
        // =========================================

        if (!empty($idunit)) {
            $param .= "
            AND TRIM(idunit) = " . $this->db->escape($idunit) . "
        ";
        }


        // =========================================
        // SEARCH SELECT2
        // =========================================

        if (!empty($search)) {
            $param .= "
            AND UPPER(TRIM(idunit))
            LIKE '%" . $this->db->escapeLikeString($search) . "%'
        ";
        }


        // =========================================
        // ORDER
        // =========================================

        $param .= "
        ORDER BY TRIM(cdefault) DESC, TRIM(idunit) ASC
    ";


        // =========================================
        // GET DATA
        // =========================================

        $getResult = $this->m_global
            ->m_barang_unit($param)
            ->getResult();


        // =========================================
        // ENRICH: unit_default dari mbarang
        // =========================================

        foreach ($getResult as &$row) {

            $mbarang = $this->db->table('sc_mst.mbarang')
                ->select('unit')                 // 🔥 FIX: kolom `unit`, bukan `idunit`
                ->where('idbarang', $row->idbarang)
                ->get()
                ->getRowArray();

            $row->unit_default = $mbarang['unit'] ?? $row->idunit;
        }
        unset($row);


        // =========================================
        // COUNT
        // =========================================

        $count = count($getResult);


        // =========================================
        // RESPONSE
        // =========================================

        return $this->response
            ->setContentType('application/json')
            ->setJSON([
                'total_count' => $count,
                'items'       => $getResult,
                'incomplete_getResults' => false,
            ]);
    }

    public function get_exchange_rate()
    {
        $idcurr  = $this->request->getGet('idcurr');
        $docdate = $this->request->getGet('docdate');

        if (empty($idcurr) || empty($docdate)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'ID Currency dan Document Date wajib diisi'
            ]);
        }

        $row = $this->db
            ->table('sc_mst.exchangerate')
            ->select('
            id,
            exchangedate,
            nilai,
            idcurr
        ')
            ->where('idcurr', $idcurr)
            ->where('exchangedate <=', $docdate)
            ->orderBy('exchangedate', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Exchange rate tidak ditemukan'
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'data'   => $row
        ]);
    }

    /**
     * Ambil stock on-hand per batch untuk gudang tertentu
     *
     * @param string $idlocation  idlocation_from (gudang asal)
     * @param string $idbranch    idbranch (opsional, jika multi-branch)
     * @param string $search      keyword search untuk item/batch
     * @param int    $limit
     * @param int    $offset
     * @return array
     */
    public function q_stock_onhand_by_location($idlocation, $idbranch = '', $search = '', $limit = 30, $offset = 0)
    {
        $builder = $this->db->table('sc_trx.stkblc');

        // Kolom yang dipilih (sesuaikan dengan kebutuhan JS select2)
        $builder->select("
        idbarang,
        idunit AS unit,
        batch,
        lotno,
        idbranch,
        warehouse AS idlocation,
        SUM(qty_in)  - SUM(qty_out) AS sisaonhand,
        MAX(docdate) AS last_movement
    ");

        // Filter gudang
        $builder->where('warehouse', $idlocation);

        // Filter cabang (jika ada)
        if (!empty($idbranch)) {
            $builder->where('idbranch', $idbranch);
        }

        // Grouping dimensi stock
        $builder->groupBy('idbarang, idunit, batch, lotno, idbranch, warehouse');

        // Hanya yang masih ada stok > 0
        $builder->having('SUM(qty_in) - SUM(qty_out) >', 0);

        // Search (opsional)
        if (!empty($search)) {
            $builder->groupStart()
                ->like('idbarang', $search)
                ->orLike('batch',   $search)
                ->orLike('lotno',   $search)
                ->groupEnd();
        }

        // Order & limit
        $builder->orderBy('idbarang', 'ASC')
            ->orderBy('batch',    'ASC')
            ->limit($limit, $offset);

        return $builder->get()->getResultArray();
    }

    /**
     * Count total untuk pagination
     */
    public function q_stock_onhand_by_location_count($idlocation, $idbranch = '', $search = '')
    {
        $sql = "
        SELECT COUNT(*) AS total FROM (
            SELECT idbarang, idunit, batch, lotno
            FROM sc_trx.stkblc
            WHERE warehouse = ?
              " . (!empty($idbranch) ? "AND idbranch = ?" : "") . "
              " . (!empty($search)   ? "AND (idbarang ILIKE ? OR batch ILIKE ? OR lotno ILIKE ?)" : "") . "
            GROUP BY idbarang, idunit, batch, lotno
            HAVING SUM(qty_in) - SUM(qty_out) > 0
        ) x
    ";

        $params = [$idlocation];
        if (!empty($idbranch)) $params[] = $idbranch;
        if (!empty($search)) {
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $row = $this->db->query($sql, $params)->getRowArray();
        return (int) ($row['total'] ?? 0);
    }


    /* LIST STOCK BY LOCATION */
    public function list_stock_by_location()
    {
        try {
            $idlocation   = trim($this->request->getPost('loccode')      ?? '');
            $search       = strtoupper(trim($this->request->getPost('_search_') ?? ''));
            $perpage      = (int) ($this->request->getPost('_perpage_')  ?? 30);
            $page         = (int) ($this->request->getPost('_page_')     ?? 1);

            /* ✅ parameter baru: include barang walau stok 0 */
            $include_zero = (int) ($this->request->getPost('include_zero') ?? 0);

            /* ✅ filter by idbarang (dipakai mode edit & load batch per barang) */
            $idbarang     = trim($this->request->getPost('_parameterx_')  ?? '');
            if ($idbarang === '') {
                $idbarang = trim($this->request->getPost('idbarang') ?? '');
            }

            if ($perpage <= 0) $perpage = 30;
            if ($page    <= 0) $page    = 1;
            $offset = ($page - 1) * $perpage;

            if (empty($idlocation)) {
                return $this->response->setJSON([
                    'total_count' => 0,
                    'items'       => [],
                    'message'     => 'Gudang asal belum dipilih',
                ]);
            }

            /* -----------------------------------------------------
               Mode 1: EDIT — ambil langsung dari master barang
                       (walau stok 0)
               ----------------------------------------------------- */
            if ($include_zero === 1 && !empty($idbarang)) {

                $items = $this->m_balance->q_stock_by_location_with_zero(
                    $idlocation, $idbarang, $search, $perpage, $offset
                );

                $total = $this->m_balance->q_stock_by_location_with_zero_count(
                    $idlocation, $idbarang, $search
                );

            }
            /* -----------------------------------------------------
               Mode 2: NORMAL — hanya barang yang punya stok
               ----------------------------------------------------- */
            else {

                $items = $this->m_balance->q_stock_onhand_by_location(
                    $idlocation, '', $search, $perpage, $offset, $idbarang
                );

                $total = $this->m_balance->q_stock_onhand_by_location_count(
                    $idlocation, '', $search, $idbarang
                );
            }

            $result = [];
            foreach ($items as $row) {

                // Ambil nmbarang
                $barang = $this->db->table('sc_mst.mbarang')
                    ->select('nmbarang')
                    ->where('idbarang', trim($row['idbarang']))
                    ->get()
                    ->getRowArray();

                $result[] = [
                    'id'         => trim($row['id']),         // Select2 key
                    'idbarang'   => trim($row['idbarang']),
                    'nmbarang'   => $barang['nmbarang'] ?? '',
                    'batch'      => trim($row['batch']      ?? ''),
                    'lotno'      => trim($row['lotno']      ?? ''),
                    'unit'       => trim($row['unit']       ?? ''),
                    'idlocation' => trim($row['idlocation'] ?? ''),
                    /* sisaonhand = saldo akhir ledger (sama dengan saldo akhir
                       laporan Analisa Mutasi Stock). qty_reserved/qty_available
                       hanya informasi reservasi draft TMP. */
                    'on_hand'       => (float) ($row['on_hand']       ?? $row['sisaonhand'] ?? 0),
                    'sisaonhand'    => (float) ($row['sisaonhand']    ?? 0),
                    'qty_reserved'  => (float) ($row['qty_reserved']  ?? 0),
                    'qty_available' => (float) ($row['qty_available'] ?? $row['sisaonhand'] ?? 0),
                ];
            }

            return $this->response->setJSON([
                'total_count' => $total,
                'items'       => $result,
            ]);

        } catch (\Throwable $e) {
            log_message('error', '[list_stock_by_location] ' . $e->getMessage());
            return $this->response->setJSON([
                'total_count' => 0,
                'items'       => [],
                'error'       => $e->getMessage(),
            ]);
        }
    }

    /* ============================================================
       SALDO AKHIR MUTASI STOCK PER BARANG / BATCH
       ------------------------------------------------------------
       Sumber: query laporan mutasi stock (sc_trx.stkblc), lihat
       M_Balance::stockAkhirMutasiSql().
         mode = item  -> saldo akhir per barang (dropdown barang)
         mode = batch -> saldo akhir per batch untuk 1 barang
                         (informasi Qty Stock di grid Transfer Lokasi)
       ============================================================ */
    public function stock_akhir_mutasi()
    {
        try {
            $loccode  = trim((string) ($this->request->getPost('loccode') ?? ''));
            $mode     = strtolower(trim((string) ($this->request->getPost('mode') ?? 'item')));
            $search   = strtoupper(trim((string) ($this->request->getPost('_search_') ?? '')));
            $idbarang = trim((string) ($this->request->getPost('idbarang') ?? ''));

            if ($idbarang === '') {
                $idbarang = trim((string) ($this->request->getPost('_parameterx_') ?? ''));
            }

            $perpage = (int) ($this->request->getPost('_perpage_') ?? 30);
            $page    = (int) ($this->request->getPost('_page_') ?? 1);

            if ($perpage <= 0) { $perpage = 30; }
            if ($page    <= 0) { $page    = 1; }

            $offset = ($page - 1) * $perpage;

            if ($loccode === '') {
                return $this->response->setJSON([
                    'total_count' => 0,
                    'items'       => [],
                    'message'     => 'Gudang asal belum dipilih',
                ]);
            }

            if ($mode === 'batch') {
                if ($idbarang === '') {
                    return $this->response->setJSON([
                        'total_count' => 0,
                        'items'       => [],
                        'message'     => 'Barang belum dipilih',
                    ]);
                }

                $rows  = $this->m_balance->stock_akhir_mutasi_batch(
                    $loccode, $idbarang, $perpage, $offset
                );
                $total = $this->m_balance->stock_akhir_mutasi_count(
                    $loccode, $idbarang, '', 'batch'
                );
            } else {
                $rows  = $this->m_balance->stock_akhir_mutasi_item(
                    $loccode, $search, $perpage, $offset
                );
                $total = $this->m_balance->stock_akhir_mutasi_count(
                    $loccode, '', $search, 'item'
                );
            }

            $items = [];
            foreach ($rows as $row) {
                $idb = trim((string) ($row['idbarang'] ?? ''));
                $btc = trim((string) ($row['batch'] ?? ''));
                $qty = (float) ($row['on_hand'] ?? 0);

                $items[] = [
                    'id'            => $idb . '|' . $btc . '|' . '||' . $loccode,
                    'idbarang'      => $idb,
                    'nmbarang'      => (string) ($row['nmbarang'] ?? ''),
                    'batch'         => $btc,
                    'lotno'         => '',
                    'unit'          => trim((string) ($row['unit'] ?? '')),
                    'idlocation'    => $loccode,
                    'on_hand'       => $qty,
                    'sisaonhand'    => $qty,
                    'qty_reserved'  => 0,
                    'qty_available' => $qty,
                ];
            }

            return $this->response->setJSON([
                'total_count' => $total,
                'items'       => $items,
            ]);

        } catch (\Throwable $e) {
            log_message('error', '[stock_akhir_mutasi] ' . $e->getMessage());
            return $this->response->setJSON([
                'total_count' => 0,
                'items'       => [],
                'error'       => $e->getMessage(),
            ]);
        }
    }


    /**
     * Total stok (saldo) dari sc_trx.stkblc untuk idbarang + gudang (idlocation) + batch.
     * Dipakai modal Material Release. Sumber stkblc dipakai agar presisi 4 desimal
     * (sc_mst.stkgdw.onhand bertipe numeric(18,2) sehingga qty < 0,005 terbaca 0,00).
     */
    public function stock_stkgdw_item()
    {
        try {
            $idbarang = trim($this->request->getPost('idbarang') ?? '');
            $loccode  = trim($this->request->getPost('loccode')  ?? '');
            $batch    = trim($this->request->getPost('batch')    ?? '');
            $docdate  = trim($this->request->getPost('docdate')  ?? '');
            $docno    = trim($this->request->getPost('docno')    ?? '');

            if (strtoupper($batch) === 'NULL') {
                $batch = '';
            }

            $total = 0;
            if ($idbarang !== '' && $loccode !== '') {
                // Sumber saldo: sc_trx.stkblc (presisi 4 desimal).
                // sc_mst.stkgdw.onhand bertipe numeric(18,2) sehingga qty < 0,005
                // terbaca 0,00 dan membuat validasi stok Material Release salah.
                //
                // Draft edit (reopen): pergerakan dokumen itu sendiri TIDAK ikut
                // dihitung. Saldo 13.000 - MR 8.000 harus tetap 13.000 saat
                // dokumen dibuka kembali, supaya qty yang sama masih bisa disimpan.
                $asOf         = $this->normalizeStockDate($docdate);
                $excludeDocno = '';

                if ($docno !== '') {
                    $hdr = $this->db->table('sc_tmp.materialrelease_mst')
                        ->select('docno, docnotmp')
                        ->where('docno', $docno)
                        ->get()
                        ->getRowArray();

                    $excludeDocno = trim((string) ($hdr['docnotmp'] ?? ''));

                    if ($excludeDocno === '') {
                        $excludeDocno = trim((string) ($hdr['docno'] ?? $docno));
                    }
                }

                // Bind NULL tidak dipakai: driver ini meng-interpolate nilai
                // sehingga NULL menjadi '' dan cast tanggal akan gagal.
                $whereDate = '';
                $whereDoc  = '';
                $params    = [$idbarang, $loccode, $batch];

                if ($asOf !== null) {
                    $whereDate = ' AND docdate <= ?';
                    $params[]  = $asOf;
                }

                if ($excludeDocno !== '') {
                    $whereDoc = " AND BTRIM(COALESCE(docno, '')) <> ?";
                    $params[] = $excludeDocno;
                }

                $row = $this->db->query("
                    SELECT (COALESCE(SUM(qty_in), 0) - COALESCE(SUM(qty_out), 0)) AS saldo
                    FROM sc_trx.stkblc
                    WHERE TRIM(idbarang)   = BTRIM(?)
                      AND TRIM(idlocation) = BTRIM(?)
                      AND COALESCE(NULLIF(TRIM(batch), ''), '') = BTRIM(?)
                      AND COALESCE(grouptype, 'STOCK') = 'STOCK'
                      {$whereDate}
                      {$whereDoc}
                ", $params)->getRowArray();

                $total = (float) ($row['saldo'] ?? 0);
            }

            return $this->response->setJSON(['total' => $total]);
        } catch (\Throwable $e) {
            log_message('error', '[stock_stkgdw_item] ' . $e->getMessage());
            return $this->response->setJSON(['total' => 0, 'error' => $e->getMessage()]);
        }
    }

    /** Normalisasi tanggal form (DD-MM-YYYY / Y-m-d) menjadi Y-m-d. */
    private function normalizeStockDate($value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        foreach (['d-m-Y', 'Y-m-d'] as $format) {
            $dt = \DateTime::createFromFormat('!' . $format, $value);

            if ($dt instanceof \DateTime && $dt->format($format) === $value) {
                return $dt->format('Y-m-d');
            }
        }

        return null;
    }
}

