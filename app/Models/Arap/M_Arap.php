<?php

namespace App\Models\Arap;

use CodeIgniter\Model;

class M_Arap extends Model
{
    //PP

    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_ndk_view = "sc_trx.ndk";
    var $t_ndk_view_column = array('docno','docref','description');
    var $t_ndk_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_ndk()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_ndk_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_ndk_view_column as $mrp)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_ndk_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_ndk_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_ndk_view_order))
        {
            $order = $this->t_ndk_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_ndk_view(){
        $builder = $this->_get_query_t_ndk();
        ////$this->_get_query_t_ndk();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_ndk_view_count_filtered()
    {
        $builder = $this->_get_query_t_ndk();
        ////$this->_get_query_t_ndk();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_ndk_view_count_all()
    {
        $builder = $this->_get_query_t_ndk();
        return $builder->countAllResults();
    }
    public function get_t_ndk_view_by_id($id)
    {
        $builder = $this->_get_query_t_ndk();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_ndk_dtl_view = "sc_trx.ndk_dtl";
    var $t_ndk_dtl_view_column = array('idurut','idbarang','nmbarang','unit','qty','description');
    var $t_ndk_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_ndk_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_ndk_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_ndk_dtl_view_column as $mrp)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_ndk_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_ndk_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_ndk_dtl_view_order))
        {
            $order = $this->t_ndk_dtl_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_ndk_dtl_view($docnoParam){
        $builder = $this->_get_query_t_ndk_dtl($docnoParam);
        ////$this->_get_query_t_ndk_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }

    


    function t_ndk_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_ndk_dtl($docnoParam);
        ////$this->_get_query_t_ndk_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_ndk_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_ndk_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_ndk_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_ndk_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function get_suppliers()
    {
        $builder = $this->db->table('sc_mst.msupplier'); // Tentukan tabel
        $builder->select('idsupplier, nmsupplier'); // Tentukan kolom yang diambil
        $query = $builder->get(); // Ambil data
        return $query->getResult(); // Kembalikan hasilnya
    }

    public function q_ndk_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.ndk where docno is not null $param");
    }

    public function q_ndk_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.ndk_dtl where docno is not null $param order by idurut desc");
    }


    public function q_ndk_master($param)
    {
        return $this->db->query("select * from sc_trx.ndk where docno is not null $param");
    }

    public function q_ndk_dtl($param)
    {
        return $this->db->query("select * from sc_trx.ndk_dtl where docno is not null $param order by idurut desc");
    }


    
    public function q_konfigurasi_umum($param)
    {
        return $this->db->query("select * from sc_mst.konfigurasi_umum where id is not null $param");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_ndk_dtl_temp_view = "sc_tmp.ndk_dtl";
    var $t_ndk_dtl_temp_view_column = array('idurut','idbarang','nmbarang','unit','qty','description');
    var $t_ndk_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_ndk_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_ndk_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_ndk_dtl_temp_view_column as $mrp)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_ndk_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_ndk_dtl_temp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_ndk_dtl_temp_view_order))
        {
            $order = $this->t_ndk_dtl_temp_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_ndk_dtl_temp_view($docno){
        $builder = $this->_get_query_t_ndk_dtl_temp($docno);
        ////$this->_get_query_t_ndk_dtl_temp($docno);
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_ndk_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_ndk_dtl_temp($docno);
        ////$this->_get_query_t_ndk_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_ndk_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_ndk_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_ndk_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_ndk_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_ndk_view = "sc_trx.ndk";
    var $t_front_ndk_view = "(select a.*,
        c.alamat as alamatsplr,
        c.nama as nmsplr,
        d.namakotakab AS nmkota,
        b.nmbranch as nmbranch,
        m.nmsalesman as nmsalesman,
        c.tipe
    from sc_trx.ndk a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join (
        select
            trim(kdsupplier) as kode,
            trim(nmsupplier) as nama,
            trim(alamat) as alamat,
            trim(idkota) as idkota,
            'SUPPLIER' as tipe
        from sc_mst.mstsupplier

        union all

        select
            trim(kdcustomer) as kode,
            trim(nmcustomer) as nama,
            trim(alamat_kantor) as alamat,
            trim(kota_kantor) as idkota,
            'CUSTOMER' as tipe
        from sc_mst.customer

    ) c
        on trim(a.kdsupplier) = trim(c.kode)
    left outer join sc_mst.salesman m on a.kdsalesman=m.kdsalesman
    left outer join sc_mst.kotakab d on c.idkota=d.kodekotakab) as x";
    var $t_front_ndk_view_column = array('docno','docdate','currcode','keterangan');
    var $t_front_ndk_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_ndk()
    {
        $this->session = \Config\Services::session();
        $this->request = \Config\Services::request();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_ndk_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian 
        //     FROM sc_mst.trxtype 
        //     WHERE jenistrx = 'I.P.A.2' 
        //     ORDER BY kdtrx, uraian DESC) AS trx", 
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')", 
        //     "left"
        // );
        $builder->select("x.*");
        
        $tglrange = $this->request->getPost('tglrange');
        if (!empty($tglrange)) {
            $dates = explode(' - ', $tglrange);
            if (count($dates) == 2) {
                $start = \DateTime::createFromFormat('d-m-Y', trim($dates[0]))->format('Y-m-d');
                $end   = \DateTime::createFromFormat('d-m-Y', trim($dates[1]))->format('Y-m-d');
                $builder->where("docdate BETWEEN '{$start}' AND '{$end}'");
            }
        }

        
        // $builder->where('inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_ndk_view_column as $mrpgroup)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_ndk_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_front_ndk_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_ndk_view_order))
        {
            $order = $this->t_front_ndk_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_ndk_view(){
        $builder = $this->_get_query_front_ndk();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_ndk_view_count_filtered()
    {
        $builder = $this->_get_query_front_ndk();
        ////$this->_get_query_t_ndk();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_ndk_view_count_all()
    {
        $builder = $this->_get_query_front_ndk();
        return $builder->countAllResults();
    }
    public function get_t_front_ndk_view_by_id($id)
    {
        $builder = $this->_get_query_front_ndk();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* =====================================================================
     * LAPORAN NOTA DEBIT / KREDIT (REGISTER NDK)
     * ---------------------------------------------------------------------
     * Sumber data ERP:
     *  - sc_trx.ndk          : dokumen NDK (header)
     *  - sc_trx.jurnal_hd    : jurnal POSTED bertipe NDKAPD / NDKAPK /
     *                          NDKARD / NDKARK
     *  - sc_mst.coa          : nama perkiraan utama & perkiraan lawan
     *  - sc_mst.branchjob    : nama cabang / job
     *
     * Sisi akuntansi (mengikuti sc_mst.journal_type_coa):
     *  - dk = D (NDKAPD/NDKARD) : ACCOUNT = DEBET, COUNTER_ACCOUNT = KREDIT
     *  - dk = K (NDKAPK/NDKARK) : ACCOUNT = KREDIT, COUNTER_ACCOUNT = DEBET
     * ===================================================================== */
    private function _lapndk_register_query(array $filter = [])
    {
        $binds = [];
        $where = [];

        $tglAwal  = trim((string) ($filter['tgl_awal'] ?? ''));
        $tglAkhir = trim((string) ($filter['tgl_akhir'] ?? ''));

        $where[] = "a.docdate BETWEEN ? AND ?";
        $binds[] = $tglAwal;
        $binds[] = $tglAkhir;

        if (!empty($filter['cabang'])) {
            $where[] = "TRIM(a.cabang) = ?";
            $binds[] = trim((string) $filter['cabang']);
        }

        if (!empty($filter['partner'])) {
            $where[] = "TRIM(a.kdsupplier) = ?";
            $binds[] = trim((string) $filter['partner']);
        }

        $dk = strtoupper(trim((string) ($filter['dk'] ?? '')));
        if (in_array($dk, ['D', 'K'], true)) {
            $where[] = "UPPER(TRIM(a.dk)) = ?";
            $binds[] = $dk;
        }

        $status = strtoupper(trim((string) ($filter['status'] ?? '')));
        if ($status !== '' && $status !== 'ALL') {
            $where[] = "UPPER(TRIM(a.status)) = ?";
            $binds[] = $status;
        }

        $keyword = trim((string) ($filter['keyword'] ?? ''));
        if ($keyword !== '') {
            $kw = '%' . strtoupper($keyword) . '%';
            $where[] = "(UPPER(TRIM(a.docno)) LIKE ?
                        OR UPPER(TRIM(a.kdsupplier)) LIKE ?
                        OR UPPER(TRIM(a.nmsupplier)) LIKE ?
                        OR UPPER(TRIM(a.keterangan)) LIKE ?
                        OR UPPER(TRIM(COALESCE(j.docno, ''))) LIKE ?)";
            array_push($binds, $kw, $kw, $kw, $kw, $kw);
        }

        $sql = "
            WITH ndk_reg AS (
                SELECT
                    TRIM(a.docno)                                          AS docno,
                    a.docdate                                              AS docdate,
                    TRIM(a.cabang)                                         AS cabang,
                    COALESCE(NULLIF(TRIM(b.nmbranch), ''), TRIM(a.cabang)) AS nmcabang,
                    TRIM(a.kdsupplier)                                     AS kdsupplier,
                    TRIM(a.nmsupplier)                                     AS nmsupplier,
                    UPPER(TRIM(a.dk))                                      AS dk,
                    CASE UPPER(TRIM(a.dk))
                        WHEN 'D' THEN 'DEBIT'
                        WHEN 'K' THEN 'KREDIT'
                        ELSE UPPER(TRIM(a.dk)) END                         AS tipe,
                    COALESCE(
                        NULLIF(ja.debit_accounts, ''),
                        CASE WHEN UPPER(TRIM(a.dk)) = 'D'
                             THEN TRIM(a.perkiraanarap) || CASE WHEN COALESCE(TRIM(ca.nmcoa), '') <> '' THEN ' - ' || TRIM(ca.nmcoa) ELSE '' END
                             WHEN UPPER(TRIM(a.dk)) = 'K'
                             THEN TRIM(a.perkiraanlawan) || CASE WHEN COALESCE(TRIM(cl.nmcoa), '') <> '' THEN ' - ' || TRIM(cl.nmcoa) ELSE '' END
                             ELSE '' END
                    )                                                      AS debit_accounts,
                    COALESCE(
                        NULLIF(ja.credit_accounts, ''),
                        CASE WHEN UPPER(TRIM(a.dk)) = 'K'
                             THEN TRIM(a.perkiraanarap) || CASE WHEN COALESCE(TRIM(ca.nmcoa), '') <> '' THEN ' - ' || TRIM(ca.nmcoa) ELSE '' END
                             WHEN UPPER(TRIM(a.dk)) = 'D'
                             THEN TRIM(a.perkiraanlawan) || CASE WHEN COALESCE(TRIM(cl.nmcoa), '') <> '' THEN ' - ' || TRIM(cl.nmcoa) ELSE '' END
                             ELSE '' END
                    )                                                      AS credit_accounts,
                    COALESCE(a.total, 0)                                   AS total,
                    COALESCE(a.dpp, 0)                                     AS dpp,
                    COALESCE(a.jumlahpajak, 0)                             AS jumlahpajak,
                    TRIM(a.currcode)                                       AS currcode,
                    COALESCE(a.kurs, 1)                                    AS kurs,
                    TRIM(a.keterangan)                                     AS keterangan,
                    UPPER(TRIM(a.status))                                  AS status,
                    TRIM(j.docno)                                          AS jurnal_docno,
                    TRIM(j.journal_type)                                   AS journal_type
                FROM sc_trx.ndk a
                LEFT JOIN sc_mst.branchjob b
                    ON TRIM(b.idbranch) = TRIM(a.cabang)
                LEFT JOIN sc_mst.coa ca
                    ON TRIM(ca.idcoa) = TRIM(a.perkiraanarap)
                LEFT JOIN sc_mst.coa cl
                    ON TRIM(cl.idcoa) = TRIM(a.perkiraanlawan)
                LEFT JOIN LATERAL (
                    SELECT jh.id AS jurnal_id, jh.docno, jh.journal_type
                    FROM sc_trx.jurnal_hd jh
                    WHERE (TRIM(jh.docno) = TRIM(a.docno)
                           OR TRIM(jh.ref_docno) = TRIM(a.docno))
                      AND TRIM(jh.journal_type) LIKE 'NDK%'
                      AND UPPER(TRIM(jh.status)) = 'POSTED'
                    ORDER BY jh.id DESC
                    LIMIT 1
                ) j ON TRUE
                LEFT JOIN LATERAL (
                    SELECT
                        string_agg(
                            CASE WHEN COALESCE(jd.debet, 0) <> 0
                                 THEN TRIM(jd.idcoa) || CASE WHEN COALESCE(TRIM(c.nmcoa), '') <> '' THEN ' - ' || TRIM(c.nmcoa) ELSE '' END
                            END,
                            '; ' ORDER BY jd.seq, jd.id
                        ) AS debit_accounts,
                        string_agg(
                            CASE WHEN COALESCE(jd.kredit, 0) <> 0
                                 THEN TRIM(jd.idcoa) || CASE WHEN COALESCE(TRIM(c.nmcoa), '') <> '' THEN ' - ' || TRIM(c.nmcoa) ELSE '' END
                            END,
                            '; ' ORDER BY jd.seq, jd.id
                        ) AS credit_accounts
                    FROM sc_trx.jurnal_dt jd
                    LEFT JOIN sc_mst.coa c
                        ON TRIM(c.idcoa) = TRIM(jd.idcoa)
                    WHERE jd.jurnal_id = j.jurnal_id
                      AND UPPER(TRIM(jd.status)) = 'POSTED'
                ) ja ON TRUE
                WHERE " . implode("\n                  AND ", $where) . "
            )
            SELECT
                docno,
                docdate,
                cabang,
                nmcabang,
                kdsupplier,
                nmsupplier,
                dk,
                tipe,
                debit_accounts,
                credit_accounts,
                total,
                dpp,
                jumlahpajak,
                currcode,
                kurs,
                keterangan,
                status,
                jurnal_docno,
                journal_type,
                CASE WHEN dk = 'D' THEN total ELSE 0 END AS debit,
                CASE WHEN dk = 'K' THEN total ELSE 0 END AS kredit
            FROM ndk_reg
        ";

        return [$sql, $binds];
    }

    public function q_lapndk_register(array $filter = [], $limit = null, $offset = 0)
    {
        [$sql, $binds] = $this->_lapndk_register_query($filter);

        $sql .= " ORDER BY docdate ASC, docno ASC";

        if ($limit !== null && (int) $limit > 0) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . max(0, (int) $offset);
        }

        return $this->db->query($sql, $binds);
    }

    public function q_lapndk_register_count(array $filter = [])
    {
        [$sql, $binds] = $this->_lapndk_register_query($filter);

        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM (" . $sql . ") x",
            $binds
        )->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    public function q_lapndk_register_summary_currency(array $filter = [])
    {
        [$sql, $binds] = $this->_lapndk_register_query($filter);

        return $this->db->query(
            "SELECT
                COALESCE(NULLIF(TRIM(currcode), ''), 'IDR') AS currcode,
                COUNT(*)                                    AS total_nota,
                COALESCE(SUM(debit), 0)                     AS total_debit,
                COALESCE(SUM(kredit), 0)                    AS total_kredit,
                COALESCE(SUM(dpp), 0)                       AS total_dpp,
                COALESCE(SUM(jumlahpajak), 0)               AS total_pajak
             FROM (" . $sql . ") x
             GROUP BY COALESCE(NULLIF(TRIM(currcode), ''), 'IDR')
             ORDER BY 1",
            $binds
        )->getResultArray();
    }

    function q_laporan_jurnal_transaksi_ndk($params = '')
    {
        return $this->db->query("
                        WITH data_jurnal AS (
                            SELECT
                                jd.id,
                                jd.jurnal_id,
                                TRIM(jd.idcoa) AS idcoa,
                                TRIM(coa.nmcoa) AS nmcoa,
                                jd.debet,
                                jd.kredit,
                                TRIM(jd.ref_docno) AS ref_docno,
                                TRIM(jd.ref_doctype) AS ref_doctype,
                                TRIM(jh.docno) AS docno,
                                TRIM(jh.doctype) AS doctype,
                                jh.trxdate,
                                TRIM(ndk.kdsupplier) AS kdsupplier,
                                TRIM(ndk.nmsupplier) AS nmsupplier,
                                TRIM(jd.status) AS status
                            FROM sc_trx.jurnal_dt jd
                        
                            INNER JOIN sc_trx.jurnal_hd jh
                                ON jh.id = jd.jurnal_id
                        
                            LEFT JOIN sc_mst.coa coa
                                ON TRIM(coa.idcoa) = TRIM(jd.idcoa)
                        
                            LEFT JOIN sc_trx.ndk ndk
                                ON TRIM(ndk.docno) = TRIM(jd.ref_docno)
                                AND TRIM(jd.ref_doctype) = 'NDK'
                        
                            WHERE 1=1
                                AND TRIM(jd.status) = 'POSTED'
                        
                                $params
                        )
                        
                        SELECT
                            id,
                            jurnal_id,
                            idcoa,
                            nmcoa,
                            debet,
                            kredit,
                            ref_docno,
                            ref_doctype,
                            docno,
                            doctype,
                            trxdate,
                            kdsupplier,
                            nmsupplier,
                            status,
                            0 AS urutan,

                            /* 0 = baris DEBET, 1 = baris KREDIT (debet selalu di atas) */
                            CASE WHEN COALESCE(debet, 0) <> 0 THEN 0 ELSE 1 END AS prioritas_baris
                        FROM data_jurnal
                        
                        UNION ALL
                        
                        SELECT
                            NULL::BIGINT AS id,
                            NULL::BIGINT AS jurnal_id,
                            NULL::VARCHAR AS idcoa,
                            'TOTAL'::VARCHAR AS nmcoa,
                            COALESCE(SUM(debet), 0) AS debet,
                            COALESCE(SUM(kredit), 0) AS kredit,
                            NULL::VARCHAR AS ref_docno,
                            NULL::VARCHAR AS ref_doctype,
                            NULL::VARCHAR AS docno,
                            NULL::VARCHAR AS doctype,
                            NULL::DATE AS trxdate,
                            NULL::VARCHAR AS kdsupplier,
                            NULL::VARCHAR AS nmsupplier,
                            'POSTED'::VARCHAR AS status,
                            1 AS urutan,
                            2 AS prioritas_baris
                        FROM data_jurnal
                        
                        ORDER BY
                            urutan,
                            prioritas_baris,
                            trxdate DESC NULLS LAST,
                            jurnal_id,
                            id
                        ");
    }



    /**
     * Query dasar daftar Tanda Terima Supplier
     */
    private function builderTterima(array $filter = [])
    {
        $builder = $this->db->table('sc_trx.tterima_hd h');

        $builder->select("
        h.idurut,
        h.docno,
        h.docdate,
        h.status,
        h.kdsupplier,
        h.nmsupplier,
        h.kotasupplier,
        h.noinvoice,
        h.tglinvoice,
        h.nosj,
        h.tglsj,
        h.noaju,
        h.nobl,
        h.noawb,
        h.noinvoicebea,
        h.tglinvoicebea,
        h.nobkrev,
        h.nofakturpajak,
        h.senddate,
        h.currcode,
        h.idtax,
        h.kurs,
        h.jthtempo,
        h.tgljthtempo,
        h.isinclusive,
        h.dpp,
        h.jumlahpajak,
        h.total,
        h.beaimport,
        h.ppnimport,
        h.pphimport,
        h.biayaangkut,
        h.biayaasuransi,
        h.biayalain,
        h.totalestimasi,
        h.cekinvoice,
        h.ceksj,
        h.cekpenerimaan,
        h.cekfakturpajak,
        h.cekbeaimport,
        h.cekdokumen,
        h.keterangan,
        h.balance,
        h.coabank,
        h.nmcoabank,
        h.inputby,
        h.inputdate,
        h.updateby,
        h.updatedate
    ", false);

        // =========================
        // FILTER STATUS
        // =========================
        if (
            !empty($filter['status']) &&
            strtoupper(trim($filter['status'])) !== 'ALL'
        ) {
            $builder->where(
                'TRIM(h.status)',
                trim($filter['status'])
            );
        }

        // =========================
        // FILTER SUPPLIER
        // =========================
        if (!empty($filter['kdsupplier'])) {
            $builder->like(
                'h.kdsupplier',
                trim($filter['kdsupplier'])
            );
        }

        // =========================
        // FILTER INVOICE
        // =========================
        if (!empty($filter['noinvoice'])) {
            $builder->like(
                'h.noinvoice',
                trim($filter['noinvoice'])
            );
        }

        // =========================
        // GLOBAL SEARCH DATATABLE
        // =========================
        if (!empty($filter['search'])) {

            $search = trim($filter['search']);

            $builder->groupStart()
                ->like('h.docno', $search)
                ->orLike('h.kdsupplier', $search)
                ->orLike('h.nmsupplier', $search)
                ->orLike('h.noinvoice', $search)
                ->orLike('h.nosj', $search)
                ->orLike('h.noaju', $search)
                ->orLike('h.nobl', $search)
                ->orLike('h.noawb', $search)
                ->orLike('h.nobkrev', $search)
                ->orLike('h.nofakturpajak', $search)
                ->orLike('h.keterangan', $search)
                ->groupEnd();
        }

        // =========================
        // FILTER TANGGAL
        // =========================
        if (
            !empty($filter['tglawal']) &&
            !empty($filter['tglakhir'])
        ) {

            $builder->where(
                "TO_DATE(TRIM(h.docdate), 'DD-MM-YYYY') >= TO_DATE(" .
                $this->db->escape($filter['tglawal']) .
                ", 'DD-MM-YYYY')",
                null,
                false
            );

            $builder->where(
                "TO_DATE(TRIM(h.docdate), 'DD-MM-YYYY') <= TO_DATE(" .
                $this->db->escape($filter['tglakhir']) .
                ", 'DD-MM-YYYY')",
                null,
                false
            );
        }

        return $builder;
    }

    /**
     * Total seluruh data
     */
    public function countTterimaAll(): int
    {
        return $this->db->table('sc_trx.tterima_hd')
            ->countAllResults();
    }

    /**
     * Total data setelah filter
     */
    public function countTterimaFiltered(array $filter = []): int
    {
        return $this->builderTterima($filter)->countAllResults();
    }

    /**
     * Data transaksi untuk DataTables
     */
    public function getTterimaList(
        array $filter = [],
        int $start = 0,
        int $length = 10,
        string $orderColumn = 'docdate',
        string $orderDir = 'DESC'
    ): array {
        $allowedColumns = [
            'docno'       => 'h.docno',
            'docdate'     => 'h.docdate',
            'status'      => 'h.status',
            'kdsupplier'  => 'h.kdsupplier',
            'nmsupplier'  => 'h.nmsupplier',
            'noinvoice'   => 'h.noinvoice',
            'tglinvoice'  => 'h.tglinvoice',
            'nosj'        => 'h.nosj',
            'tglsj'       => 'h.tglsj',
            'currcode'    => 'h.currcode',
            'kurs'        => 'h.kurs',
            'dpp'         => 'h.dpp',
            'jumlahpajak' => 'h.jumlahpajak',
            'total'       => 'h.total',
            'balance'     => 'h.balance',
            'keterangan'  => 'h.keterangan',
        ];

        $orderBy = $allowedColumns[$orderColumn] ?? 'h.docdate';
        $orderDir = strtoupper($orderDir) === 'ASC' ? 'ASC' : 'DESC';

        return $this->builderTterima($filter)
            ->orderBy($orderBy, $orderDir)
            ->limit($length, $start)
            ->get()
            ->getResultArray();
    }

    /**
     * Simpan header dan detail Tanda Terima ke tabel temporary.
     *
     * Header: sc_tmp.tterima_hd
     * Detail: sc_tmp.tterima_dt
     */
    public function saveTterimaDraft(array $header, array $details): array
    {
        $db = $this->db;
        $db->transBegin();

        try {
            $docno = trim($header['docno'] ?? '');

            if ($docno === '') {
                throw new \RuntimeException(
                    'Nomor dokumen belum tersedia.'
                );
            }

            $existing = $db->table('sc_tmp.tterima_hd')
                ->where('docno', $docno)
                ->get()
                ->getRowArray();

            $headerData = [
                'docno'         => $docno,
                'docdate'       => $header['docdate'] ?? null,
                'cabang'        => $header['cabang'] ?? '',
                'kdsupplier'    => $header['kdsupplier'] ?? '',
                'nmsupplier'    => $header['nmsupplier'] ?? '',
                'alamatsupplier'=> $header['alamatsupplier'] ?? '',
                'kotasupplier'  => $header['kotasupplier'] ?? '',
                'noinvoice'     => $header['noinvoice'] ?? '',
                'tglinvoice'    => $header['tglinvoice'] ?? null,
                'nosj'          => $header['nosj'] ?? '',
                'tglsj'         => $header['tglsj'] ?? null,
                'currcode'      => $header['currcode'] ?? '',
                'kurs'          => $this->toNumber($header['kurs'] ?? 1),
                'dpp'           => $this->toNumber($header['dpp'] ?? 0),
                'jumlahpajak'   => $this->toNumber($header['jumlahpajak'] ?? 0),
                'total'         => $this->toNumber($header['total'] ?? 0),
                'balance'       => $this->toNumber($header['balance'] ?? 0),
                'keterangan'    => $header['keterangan'] ?? '',
            ];

            if ($existing) {
                if (trim($existing['status']) !== 'I') {
                    throw new \RuntimeException(
                        'Dokumen bukan berstatus draft dan tidak dapat diubah.'
                    );
                }

                $db->table('sc_tmp.tterima_hd')
                    ->where('docno', $docno)
                    ->update($headerData);
            } else {
                $headerData['status'] = 'I';
                $db->table('sc_tmp.tterima_hd')->insert($headerData);
            }

            // Replace detail temporary untuk dokumen ini
            $db->table('sc_tmp.tterima_dt')
                ->where('docno', $docno)
                ->delete();

            foreach ($details as $item) {
                $db->table('sc_tmp.tterima_dt')->insert([
                    'docno'            => $docno,
                    'nobukti'          => $item['nobukti'] ?? '',
                    'docref'           => $item['docref'] ?? '',
                    'noperkiraan'      => $item['noperkiraan'] ?? '',
                    'namaperkiraan'    => $item['namaperkiraan'] ?? '',
                    'keterangan'       => $item['keterangan'] ?? '',
                    'dk'               => $item['dk'] ?? '',
                    'costprofitcenter' => $item['costprofitcenter'] ?? '',
                    'nilai'            => $this->toNumber($item['nilai'] ?? 0),
                    'status'           => 'I',
                ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan transaksi database.');
            }

            $db->transCommit();

            return [
                'status' => true,
                'docno'  => $docno,
                'message'=> 'Draft berhasil disimpan.',
            ];
        } catch (\Throwable $e) {
            $db->transRollback();

            return [
                'status'  => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Konversi angka format Indonesia.
     */
    private function toNumber($value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        $value = trim((string) $value);
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);

        return is_numeric($value) ? (float) $value : 0;
    }

    public function getTterimaTempDetail(string $docno): array
    {
        return $this->db->table('sc_tmp.tterima_dt')
            ->where('docno', trim($docno))
            ->orderBy('idurut', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function deleteTterimaTempDetail(string $docno, int $idurut): bool
    {
        return $this->db->table('sc_tmp.tterima_dt')
            ->where('docno', trim($docno))
            ->where('idurut', $idurut)
            ->delete();
    }

    public function q_tterima_master_temp($param)
    {
        $builder = $this->db->table('sc_tmp.tterima_hd');

        $builder->select('*');

        if (!empty($param['docno'])) {
            $builder->where('docno', $param['docno']);
        }

        if (!empty($param['docnotmp'])) {
            $builder->where('docnotmp', $param['docnotmp']);
        }

        return $builder->get();
    }

    public function saveTterimaHeader(
        array $data,
              $idurut = null,
              $docno = null
    )
    {
        $db = $this->db;

        $builder = $db->table('sc_tmp.tterima_hd');


        // =====================================================
        // UPDATE
        // =====================================================
        if (!empty($idurut)) {

            $builder
                ->where(
                    'idurut',
                    (int) $idurut
                )
                ->where(
                    'docno',
                    $docno
                )
                ->update($data);

            return [
                'idurut' => $idurut,
                'docno'  => $docno,
                'mode'   => 'UPDATE'
            ];
        }


        // =====================================================
        // INSERT
        // =====================================================
        $builder->insert($data);

        $newId =
            $db->insertID();

        return [
            'idurut' => $newId,
            'docno'  => $data['docno'],
            'mode'   => 'INSERT'
        ];
    }


    // =========================================================
    // GET HEADER TANDA TERIMA
    // =========================================================
    public function getTterimaHeader(
        $idurut,
        $docno
    )
    {
        return $this->db
            ->table('sc_tmp.tterima_hd')
            ->where('idurut', $idurut)
            ->where('docno', $docno)
            ->get()
            ->getRowArray();
    }

    /* TRX */

    /* UNTUK LIST DEPAN TANDA TERIMA */
    /* TRX TANDA TERIMA */

    var $t_tterima_hd = "sc_trx.tterima_hd";

    var $t_tterima_hd_column = array(
        'docno',
        'docdate',
        'status',
        'kdsupplier',
        'nmsupplier',
        'noinvoice',
        'tglinvoice',
        'nosj',
        'tglsj',
        'currcode',
        'kurs',
        'dpp',
        'jumlahpajak',
        'total',
        'balance',
        'keterangan'
    );

    var $t_tterima_hd_order = array("docdate" => 'desc'); // default order


    private function _get_query_t_tterima_hd()
    {
        $this->session = \Config\Services::session();

        $loccode = trim($this->session->get('loccode'));
        $nama    = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_tterima_hd);

        $i = 0;

        /*
         * SEARCH DATATABLE
         */
        foreach ($this->t_tterima_hd_column as $mrp)
        {
            if ($_POST['search']['value'])
            {
                if ($i === 0)
                {
                    $builder->groupStart();

                    $builder->like(
                        "upper(cast(" . strtoupper($mrp) . " as varchar))",
                        strtoupper($_POST['search']['value'])
                    );
                }
                else
                {
                    $builder->orLike(
                        "upper(cast(" . strtoupper($mrp) . " as varchar))",
                        strtoupper($_POST['search']['value'])
                    );
                }

                if (count($this->t_tterima_hd_column) - 1 == $i)
                {
                    $builder->groupEnd();
                }
            }

            $i++;
        }


        /*
         * ORDER DATATABLE
         */
        if (isset($_POST['order']))
        {
            /*
             * Column 0 = No
             * Column 1 = Action
             *
             * Data tabel dimulai dari column 2.
             */
            if ($_POST['order']['0']['column'] != 0 &&
                $_POST['order']['0']['column'] != 1)
            {
                $column = $_POST['order']['0']['column'] - 2;

                if (isset($this->t_tterima_hd_column[$column]))
                {
                    $builder->orderBy(
                        $this->t_tterima_hd_column[$column],
                        $_POST['order']['0']['dir']
                    );
                }
            }
        }
        else if (isset($this->t_tterima_hd_order))
        {
            $order = $this->t_tterima_hd_order;

            foreach ($order as $key => $mrp)
            {
                $builder->orderBy($key, $mrp);
            }
        }

        return $builder;
    }


    function get_t_tterima_hd()
    {
        $builder = $this->_get_query_t_tterima_hd();

        if ($_POST['length'] != -1)
        {
            $builder->limit(
                $_POST['length'],
                $_POST['start']
            );
        }

        $query = $builder->get();

        return $query->getResult();
    }


    function t_tterima_hd_count_filtered()
    {
        $builder = $this->_get_query_t_tterima_hd();

        $query = $builder->get();

        return $query->getNumRows();
    }


    public function t_tterima_hd_count_all()
    {
        $builder = $this->_get_query_t_tterima_hd();

        return $builder->countAllResults();
    }


    public function get_t_tterima_hd_by_id($id)
    {
        $builder = $this->_get_query_t_tterima_hd();

        $builder->where('docno', $id);

        $query = $builder->get();

        return $query->getRow();
    }


    public function q_tterima_master($param = '')
    {
        $sql = "
        SELECT
            *
        FROM sc_trx.tterima_hd
        WHERE 1=1
        $param
    ";

        return $this->db->query($sql);
    }

    /* =====================================================================
       DAFTAR HUTANG (AP OUTSTANDING) - menu I.L.A.3
       Sumber data: sc_trx.v_ap_outstanding (READ ONLY).
       Sinkronisasi sc_trx.ap_hd dari GRNREC dipanggil saat halaman dibuka
       (sc_trx.sp_ap_sync_lpb, idempotent).
       ===================================================================== */

    /**
     * Whitelist kolom yang bisa difilter dari header tabel (ala Excel).
     * expr dipakai baik untuk WHERE IN maupun DISTINCT.
     */
    private function _ap_outstanding_col_filter_map()
    {
        return array(
            'source_docno'   => array('expr' => "COALESCE(TRIM(source_docno), '')"),
            'docdate'        => array('expr' => "COALESCE(TO_CHAR(docdate, 'DD-MM-YYYY'), '')"),
            'kdsupplier'     => array('expr' => "COALESCE(TRIM(kdsupplier), '')"),
            'nsupplier'      => array('expr' => "COALESCE(TRIM(nsupplier), '')"),
            'currcode'       => array('expr' => "COALESCE(TRIM(currcode), '')"),
            'payment_status' => array('expr' => "COALESCE(TRIM(payment_status), '')"),
        );
    }

    /**
     * Kolom filter header yang diizinkan (dipakai controller).
     */
    public function ap_outstanding_col_filter_columns()
    {
        return $this->_ap_outstanding_col_filter_map();
    }

    /**
     * Susun klausa WHERE + bind untuk Daftar Hutang.
     *
     * @param array  $filter tgl_awal, tgl_akhir, supplier, status, col_filters
     * @param string $search keyword pencarian datatable
     * @return array [string $where, array $binds]
     */
    private function _ap_outstanding_where(array $filter = array(), $search = '')
    {
        $where = " WHERE 1=1 ";
        $binds = array();

        $tglAwal = trim((string) ($filter['tgl_awal'] ?? ''));
        if ($tglAwal !== '') {
            $where .= " AND docdate >= ? ";
            $binds[] = $tglAwal;
        }

        $tglAkhir = trim((string) ($filter['tgl_akhir'] ?? ''));
        if ($tglAkhir !== '') {
            $where .= " AND docdate <= ? ";
            $binds[] = $tglAkhir;
        }

        $supplier = trim((string) ($filter['supplier'] ?? ''));
        if ($supplier !== '') {
            $like = '%' . strtoupper($supplier) . '%';
            $where .= " AND (UPPER(TRIM(kdsupplier)) LIKE ? OR UPPER(COALESCE(nsupplier, '')) LIKE ?) ";
            $binds[] = $like;
            $binds[] = $like;
        }

        $status = strtoupper(trim((string) ($filter['status'] ?? 'ALL')));
        $statusIsExplicit = in_array($status, array('OPEN', 'PARTIAL', 'OVERDUE', 'PAID', 'VOID'), true);
        if ($statusIsExplicit) {
            $where .= " AND UPPER(payment_status) = ? ";
            $binds[] = $status;
        }

        $colFilters = is_array($filter['col_filters'] ?? null) ? $filter['col_filters'] : array();
        $colMap     = $this->_ap_outstanding_col_filter_map();

        /*
         * Default: hutang yang sudah lunas (PAID) disembunyikan supaya daftar
         * hanya memuat hutang yang masih berjalan.
         * PAID tetap bisa ditampilkan bila diminta secara eksplisit melalui:
         *   - filter Status = PAID / filter kolom Status,
         *   - opsi "Tampilkan yang sudah lunas" (filter['hide_paid'] = false).
         */
        if (!empty($filter['hide_paid']) && !$statusIsExplicit && !isset($colFilters['payment_status'])) {
            $where .= " AND UPPER(COALESCE(payment_status, '')) <> 'PAID' ";
        }

        foreach ($colFilters as $col => $values) {
            if (!isset($colMap[$col]) || !is_array($values)) {
                continue;
            }

            $clean = array();
            foreach ($values as $value) {
                if (is_scalar($value)) {
                    $clean[] = (string) $value;
                }
            }
            $clean = array_values(array_unique($clean));

            if (empty($clean)) {
                continue;
            }

            $placeholders = implode(',', array_fill(0, count($clean), '?'));
            $where .= " AND {$colMap[$col]['expr']} IN ($placeholders) ";
            foreach ($clean as $value) {
                $binds[] = $value;
            }
        }

        $search = trim((string) $search);
        if ($search !== '') {
            $like = '%' . strtoupper($search) . '%';
            $where .= " AND (UPPER(TRIM(source_docno)) LIKE ?
                        OR UPPER(TRIM(kdsupplier)) LIKE ?
                        OR UPPER(COALESCE(nsupplier, '')) LIKE ?
                        OR UPPER(COALESCE(currcode, '')) LIKE ?
                        OR UPPER(COALESCE(payment_status, '')) LIKE ?) ";
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }

        return array($where, $binds);
    }

    /**
     * Order aman (whitelist) untuk Daftar Hutang.
     */
    private function _ap_outstanding_order($orderBy, $orderDir)
    {
        $allowed = array(
            'source_docno'   => 'source_docno',
            'docdate'        => 'docdate',
            'duedate'        => 'duedate',
            'kdsupplier'     => 'kdsupplier',
            'nsupplier'      => 'nsupplier',
            'currcode'       => 'currcode',
            'nilai_hutang'   => 'nilai_hutang',
            'total_bayar'    => 'total_bayar',
            'outstanding'    => 'outstanding',
            'aging_days'     => 'aging_days',
            'payment_status' => 'payment_status',
            'tgl_bayar_last' => 'tgl_bayar_last',
        );

        $orderBy  = $allowed[trim((string) $orderBy)] ?? 'docdate';
        $orderDir = strtoupper(trim((string) $orderDir)) === 'DESC' ? 'DESC' : 'ASC';

        return $orderBy . ' ' . $orderDir . ', source_docno ASC';
    }

    /**
     * Tanggal pembayaran efektif satu baris penggunaan BKK.
     * sc_trx.pengeluarankb.docdate bertipe karakter 'DD-MM-YYYY',
     * sehingga dikonversi manual dengan fallback inputdate.
     */
    private function _ap_payment_date_expr($kbAlias = 'kb', $uAlias = 'u')
    {
        return "COALESCE(
                    CASE WHEN TRIM(COALESCE($kbAlias.docdate, ''))
                              ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                         THEN TO_DATE(TRIM($kbAlias.docdate), 'DD-MM-YYYY')
                    END,
                    $uAlias.inputdate::date,
                    CURRENT_DATE
                )";
    }

    /**
     * Syarat baris penggunaan BKK yang masih berlaku (bukan batal).
     */
    private function _ap_usage_valid_sql($alias = 'u')
    {
        return "COALESCE(TRIM($alias.nobukti), '') <> ''
                AND UPPER(TRIM(COALESCE($alias.status, 'P')))
                    NOT IN ('C', 'CANCEL', 'CANCELLED')";
    }

    /**
     * Query dasar Daftar Hutang + pelunasan dari Bukti Kas/Bank Keluar
     * (sc_trx.jurnal_hd_penggunaan, ditulis modul Pengeluaran Kas/Bank).
     *
     * Relasi: jurnal_hd_penggunaan.nobukti = ap_hd.source_docno (no LPB/GRNREC).
     *
     * Status & sisa dihitung ulang dari pelunasan riil, sehingga begitu BKK
     * di-final, status hutang pada Daftar Hutang langsung berubah
     * (OPEN/PARTIAL/OVERDUE/PAID). Bila belum ada baris penggunaan, nilai
     * alokasi dari view (ap_allocation) tetap dipakai sebagai fallback.
     */
    private function _ap_outstanding_base_sql()
    {
        $payDate = $this->_ap_payment_date_expr('kb', 'u');
        $valid   = $this->_ap_usage_valid_sql('u');

        return "
            SELECT
                v.ap_uniqueid,
                v.source_doctype,
                v.source_docno,
                v.kdsupplier,
                v.nsupplier,
                v.docdate,
                v.duedate,
                v.currcode,
                v.kurs,
                v.nilai_hutang,
                COALESCE(v.total_bayar, 0) AS bayar_alokasi,
                COALESCE(pb.total_bayar_jurnal, v.total_bayar, 0) AS total_bayar,
                GREATEST(
                    v.nilai_hutang - COALESCE(pb.total_bayar_jurnal, v.total_bayar, 0),
                    0
                ) AS outstanding,
                v.aging_days,
                COALESCE(pb.jml_bukti_bayar, 0) AS jml_bukti_bayar,
                TRIM(COALESCE(pb.daftar_bukti, '')) AS daftar_bukti_bayar,
                TRIM(COALESCE(pl.bukti_last, '')) AS bukti_bayar_last,
                pl.tgl_bayar_last,
                TRIM(COALESCE(pl.prkkas_last, '')) AS prkkas_bayar,
                TRIM(COALESCE(cb.nmcoa, '')) AS nm_prkkas_bayar,
                CASE
                    WHEN UPPER(COALESCE(v.payment_status, '')) = 'VOID' THEN 'VOID'
                    WHEN v.nilai_hutang - COALESCE(pb.total_bayar_jurnal, v.total_bayar, 0) <= 0.005 THEN 'PAID'
                    WHEN CURRENT_DATE > v.duedate THEN 'OVERDUE'
                    WHEN COALESCE(pb.total_bayar_jurnal, v.total_bayar, 0) > 0 THEN 'PARTIAL'
                    ELSE 'OPEN'
                END AS payment_status
            FROM sc_trx.v_ap_outstanding v
            LEFT JOIN (
                SELECT
                    TRIM(u.nobukti) AS source_docno,
                    SUM(CASE WHEN UPPER(TRIM(u.dk)) = 'K'
                             THEN -COALESCE(u.nilai, 0)
                             ELSE COALESCE(u.nilai, 0) END) AS total_bayar_jurnal,
                    COUNT(DISTINCT TRIM(u.docno)) AS jml_bukti_bayar,
                    STRING_AGG(DISTINCT TRIM(u.docno), ', ' ORDER BY TRIM(u.docno)) AS daftar_bukti
                FROM sc_trx.jurnal_hd_penggunaan u
                WHERE $valid
                GROUP BY TRIM(u.nobukti)
            ) pb ON pb.source_docno = TRIM(v.source_docno)
            LEFT JOIN (
                SELECT DISTINCT ON (TRIM(u.nobukti))
                    TRIM(u.nobukti) AS source_docno,
                    TRIM(u.docno) AS bukti_last,
                    $payDate AS tgl_bayar_last,
                    TRIM(COALESCE(kb.prkkas, '')) AS prkkas_last
                FROM sc_trx.jurnal_hd_penggunaan u
                LEFT JOIN sc_trx.pengeluarankb kb
                    ON TRIM(kb.docno) = TRIM(u.docno)
                WHERE $valid
                ORDER BY TRIM(u.nobukti), $payDate DESC, TRIM(u.docno) DESC
            ) pl ON pl.source_docno = TRIM(v.source_docno)
            LEFT JOIN sc_mst.coa cb
                ON TRIM(cb.idcoa) = TRIM(pl.prkkas_last)";
    }

    public function q_ap_outstanding(array $filter = array(), $search = '', $orderBy = 'docdate', $orderDir = 'ASC', $limit = null, $offset = 0)
    {
        list($where, $binds) = $this->_ap_outstanding_where($filter, $search);

        $sql = "
            SELECT t.*
            FROM (" . $this->_ap_outstanding_base_sql() . ") t
            $where
            ORDER BY " . $this->_ap_outstanding_order($orderBy, $orderDir);

        if ($limit !== null && (int) $limit > 0) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . max(0, (int) $offset);
        }

        return $this->db->query($sql, $binds);
    }

    public function q_ap_outstanding_count(array $filter = array(), $search = '')
    {
        list($where, $binds) = $this->_ap_outstanding_where($filter, $search);

        $row = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM (" . $this->_ap_outstanding_base_sql() . ") t
             $where",
            $binds
        )->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Total keseluruhan (mengikuti filter + pencarian) untuk footer grid.
     */
    public function q_ap_outstanding_summary_total(array $filter = array(), $search = '')
    {
        list($where, $binds) = $this->_ap_outstanding_where($filter, $search);

        $row = $this->db->query(
            "SELECT COUNT(*)                          AS total_dokumen,
                    COALESCE(SUM(nilai_hutang), 0)    AS total_hutang,
                    COALESCE(SUM(total_bayar), 0)     AS total_bayar,
                    COALESCE(SUM(outstanding), 0)     AS total_outstanding
             FROM (" . $this->_ap_outstanding_base_sql() . ") t
             $where",
            $binds
        )->getRowArray();

        return array(
            'total_dokumen'     => (int) ($row['total_dokumen'] ?? 0),
            'total_hutang'      => (float) ($row['total_hutang'] ?? 0),
            'total_bayar'       => (float) ($row['total_bayar'] ?? 0),
            'total_outstanding' => (float) ($row['total_outstanding'] ?? 0),
        );
    }

    /**
     * Nilai DISTINCT satu kolom untuk filter header (maks 500 nilai).
     */
    public function q_ap_outstanding_distinct(array $filter = array(), $column = '')
    {
        $map    = $this->_ap_outstanding_col_filter_map();
        $column = trim((string) $column);

        if (!isset($map[$column])) {
            return array('options' => array(), 'truncated' => false);
        }

        list($where, $binds) = $this->_ap_outstanding_where($filter, '');

        $expr = $map[$column]['expr'];
        $rows = $this->db->query(
            "SELECT DISTINCT $expr AS val
             FROM (" . $this->_ap_outstanding_base_sql() . ") t
             $where
             ORDER BY val
             LIMIT 501",
            $binds
        )->getResultArray();

        $options = array();
        foreach ($rows as $row) {
            $options[] = (string) ($row['val'] ?? '');
        }

        $truncated = count($options) > 500;
        if ($truncated) {
            $options = array_slice($options, 0, 500);
        }

        return array('options' => $options, 'truncated' => $truncated);
    }

    /* ---------------------------------------------------------------------
       SINKRONISASI + DETAIL JURNAL (menu I.L.A.3)
       --------------------------------------------------------------------- */

    /**
     * Tarik data LPB/GRNREC ke sc_trx.ap_hd.
     *
     * Prosedur sc_trx.sp_ap_sync_lpb() bersifat idempotent:
     * INSERT ... ON CONFLICT (source_doctype, source_docno) DO UPDATE
     * + pg_advisory_xact_lock, sehingga pemanggilan berulang TIDAK membuat
     * baris hutang ganda.
     */
    public function call_ap_sync_lpb()
    {
        $this->db->query('CALL sc_trx.sp_ap_sync_lpb()');

        return true;
    }

    /**
     * Header hutang satu dokumen sumber (Daftar Hutang + pelunasan BKK).
     */
    public function q_ap_outstanding_by_doc($docno)
    {
        return $this->db->query(
            "SELECT t.*
             FROM (" . $this->_ap_outstanding_base_sql() . ") t
             WHERE TRIM(t.source_docno) = ?
             LIMIT 1",
            array(trim((string) $docno))
        )->getRowArray();
    }

    /**
     * Daftar Bukti Kas/Bank Keluar (BKK/BKT) yang melunasi satu dokumen AP.
     * Sumber: sc_trx.jurnal_hd_penggunaan (nobukti = no LPB) + header BKK.
     */
    public function q_ap_payment_list($docno)
    {
        $payDate = $this->_ap_payment_date_expr('kb', 'u');

        return $this->db->query(
            "SELECT
                x.bukti,
                x.tgl_bayar,
                x.prkkas,
                x.nm_prkkas,
                x.keterangan,
                x.status,
                SUM(x.nilai) AS nilai_bayar,
                COUNT(*)     AS jml_baris
             FROM (
                SELECT
                    TRIM(u.docno) AS bukti,
                    $payDate AS tgl_bayar,
                    TRIM(COALESCE(kb.prkkas, ''))     AS prkkas,
                    TRIM(COALESCE(cb.nmcoa, ''))      AS nm_prkkas,
                    TRIM(COALESCE(kb.keterangan, '')) AS keterangan,
                    TRIM(COALESCE(kb.status, ''))     AS status,
                    CASE WHEN UPPER(TRIM(u.dk)) = 'K'
                         THEN -COALESCE(u.nilai, 0)
                         ELSE COALESCE(u.nilai, 0) END AS nilai
                FROM sc_trx.jurnal_hd_penggunaan u
                LEFT JOIN sc_trx.pengeluarankb kb
                    ON TRIM(kb.docno) = TRIM(u.docno)
                LEFT JOIN sc_mst.coa cb
                    ON TRIM(cb.idcoa) = TRIM(kb.prkkas)
                WHERE TRIM(u.nobukti) = ?
                  AND UPPER(TRIM(COALESCE(u.status, 'P'))) NOT IN ('C', 'CANCEL', 'CANCELLED')
             ) x
             GROUP BY x.bukti, x.tgl_bayar, x.prkkas, x.nm_prkkas, x.keterangan, x.status
             ORDER BY x.tgl_bayar, x.bukti",
            array(trim((string) $docno))
        )->getResultArray();
    }

    /**
     * Rincian COA per baris penggunaan BKK untuk satu dokumen AP.
     */
    public function q_ap_payment_lines($docno)
    {
        return $this->db->query(
            "SELECT
                TRIM(u.docno)                        AS bukti,
                TRIM(u.noperkiraan)                  AS idcoa,
                TRIM(COALESCE(u.namaperkiraan, ''))  AS nmcoa,
                TRIM(u.dk)                           AS dk,
                COALESCE(u.nilai, 0)                 AS nilai,
                TRIM(COALESCE(u.keterangan, ''))     AS keterangan
             FROM sc_trx.jurnal_hd_penggunaan u
             WHERE TRIM(u.nobukti) = ?
               AND UPPER(TRIM(COALESCE(u.status, 'P'))) NOT IN ('C', 'CANCEL', 'CANCELLED')
             ORDER BY TRIM(u.docno), TRIM(u.noperkiraan)",
            array(trim((string) $docno))
        )->getResultArray();
    }

    /**
     * Jurnal pembayaran (sc_trx.jurnal_hd + jurnal_dt, status POSTED)
     * milik Bukti Kas/Bank Keluar yang melunasi satu dokumen AP.
     */
    public function q_ap_payment_journal($docno)
    {
        return $this->db->query(
            "SELECT
                TRIM(jh.docno)                        AS bukti,
                jh.trxdate,
                TRIM(COALESCE(jh.journal_type, ''))   AS journal_type,
                TRIM(COALESCE(jd.account_role, ''))   AS account_role,
                TRIM(jd.idcoa)                        AS idcoa,
                TRIM(COALESCE(c.nmcoa, ''))           AS nmcoa,
                COALESCE(jd.debet, 0)                 AS debet,
                COALESCE(jd.kredit, 0)                AS kredit,
                TRIM(COALESCE(jd.keterangan, ''))     AS keterangan
             FROM sc_trx.jurnal_dt jd
             INNER JOIN sc_trx.jurnal_hd jh
                 ON jh.id = jd.jurnal_id
             LEFT JOIN sc_mst.coa c
                 ON TRIM(c.idcoa) = TRIM(jd.idcoa)
             WHERE UPPER(TRIM(jh.status)) = 'POSTED'
               AND UPPER(TRIM(COALESCE(jd.status, 'POSTED'))) = 'POSTED'
               AND TRIM(jh.docno) IN (
                   SELECT DISTINCT TRIM(u.docno)
                   FROM sc_trx.jurnal_hd_penggunaan u
                   WHERE TRIM(u.nobukti) = ?
                     AND UPPER(TRIM(COALESCE(u.status, 'P'))) NOT IN ('C', 'CANCEL', 'CANCELLED')
               )
             ORDER BY jh.trxdate, TRIM(jh.docno), jd.id",
            array(trim((string) $docno))
        )->getResultArray();
    }

    /**
     * Baris jurnal GRNREC (sc_trx.transaction_dt) untuk satu dokumen LPB.
     */
    public function q_lpb_journal($docno)
    {
        return $this->db->query(
            "SELECT line_no, TRIM(idcoa) AS idcoa, TRIM(idbarang) AS idbarang,
                    TRIM(namabarang) AS namabarang, qty, harga, nilai,
                    TRIM(currcode) AS currcode, kurs, debet, kredit,
                    TRIM(keterangan) AS keterangan, TRIM(accounting_effect) AS accounting_effect
             FROM sc_trx.transaction_dt
             WHERE journal_type = 'GRNREC'
               AND TRIM(docno) = ?
             ORDER BY line_no",
            array(trim((string) $docno))
        )->getResultArray();
    }

    /* =====================================================================
       DAFTAR PIUTANG (AR OUTSTANDING) - menu I.L.A.4
       Sumber data: sc_trx.ar_hd + sc_trx.ar_allocation (READ ONLY).
       Piutang dari invoice penjualan ditarik otomatis saat halaman dibuka
       (sc_trx.fn_ar_sync_penjualan, idempotent); saldo awal piutang
       diinput melalui menu Import Data (source_doctype OPENING_AR).
       ===================================================================== */

    /**
     * Tarik piutang invoice penjualan ke sc_trx.ar_hd.
     *
     * Fungsi sc_trx.fn_ar_sync_penjualan() bersifat idempotent:
     * INSERT ... ON CONFLICT (source_doctype, source_docno) DO UPDATE
     * + pg_advisory_xact_lock, sehingga pemanggilan berulang TIDAK membuat
     * baris piutang ganda.
     *
     * Sumber invoice: sc_trx.penjualan dengan doctype SALES dan status
     * FINAL USER (F), PRINTED (P), atau APPROVED (A). Invoice CANCEL (C)
     * men-void piutang yang belum memiliki alokasi penerimaan aktif.
     *
     * @param string|null $docno nomor invoice tertentu (NULL = semua invoice)
     * @return array jumlah_sync, jumlah_void
     */
    public function call_ar_sync_penjualan($docno = null)
    {
        $docno = trim((string) $docno);
        $docno = $docno === '' ? null : $docno;

        $row = $this->db->query(
            'SELECT jumlah_sync, jumlah_void FROM sc_trx.fn_ar_sync_penjualan(?)',
            array($docno)
        )->getRowArray();

        return array(
            'jumlah_sync' => (int) ($row['jumlah_sync'] ?? 0),
            'jumlah_void' => (int) ($row['jumlah_void'] ?? 0),
        );
    }

    /**
     * Jumlah invoice penjualan final/printed/approved yang BELUM terbentuk
     * menjadi piutang (sc_trx.ar_hd).
     *
     * Dipakai halaman Daftar Piutang untuk mendeteksi database yang belum
     * menerapkan assets/sql/daftar_piutang_patch01.sql (patch status 'A').
     */
    public function count_ar_sync_pending()
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total
               FROM sc_trx.penjualan p
               LEFT JOIN sc_trx.ar_hd a
                 ON a.source_doctype = 'PENJUALAN'
                AND BTRIM(a.source_docno) = BTRIM(p.docno)
              WHERE UPPER(BTRIM(COALESCE(p.doctype, 'SALES'))) = 'SALES'
                AND UPPER(BTRIM(COALESCE(p.status, ''))) IN ('F', 'P', 'A')
                AND a.ar_uniqueid IS NULL"
        )->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Whitelist kolom yang bisa difilter dari header tabel (ala Excel).
     * expr dipakai baik untuk WHERE IN maupun DISTINCT.
     */
    private function _ar_outstanding_col_filter_map()
    {
        return array(
            'source_docno'   => array('expr' => "COALESCE(TRIM(source_docno), '')"),
            'docdate'        => array('expr' => "COALESCE(TO_CHAR(docdate, 'DD-MM-YYYY'), '')"),
            'kdcustomer'     => array('expr' => "COALESCE(TRIM(kdcustomer), '')"),
            'ncustomer'      => array('expr' => "COALESCE(TRIM(ncustomer), '')"),
            'currcode'       => array('expr' => "COALESCE(TRIM(currcode), '')"),
            'payment_status' => array('expr' => "COALESCE(TRIM(payment_status), '')"),
        );
    }

    /**
     * Kolom filter header yang diizinkan (dipakai controller).
     */
    public function ar_outstanding_col_filter_columns()
    {
        return $this->_ar_outstanding_col_filter_map();
    }

    /**
     * Susun klausa WHERE + bind untuk Daftar Piutang.
     *
     * @param array  $filter tgl_awal, tgl_akhir, customer, status, hide_paid, col_filters
     * @param string $search keyword pencarian datatable
     * @return array [string $where, array $binds]
     */
    private function _ar_outstanding_where(array $filter = array(), $search = '')
    {
        $where = " WHERE 1=1 ";
        $binds = array();

        $tglAwal = trim((string) ($filter['tgl_awal'] ?? ''));
        if ($tglAwal !== '') {
            $where .= " AND docdate >= ? ";
            $binds[] = $tglAwal;
        }

        $tglAkhir = trim((string) ($filter['tgl_akhir'] ?? ''));
        if ($tglAkhir !== '') {
            $where .= " AND docdate <= ? ";
            $binds[] = $tglAkhir;
        }

        $customer = trim((string) ($filter['customer'] ?? ''));
        if ($customer !== '') {
            $like = '%' . strtoupper($customer) . '%';
            $where .= " AND (UPPER(TRIM(kdcustomer)) LIKE ? OR UPPER(COALESCE(ncustomer, '')) LIKE ?) ";
            $binds[] = $like;
            $binds[] = $like;
        }

        $status = strtoupper(trim((string) ($filter['status'] ?? 'ALL')));
        $statusIsExplicit = in_array($status, array('OPEN', 'PARTIAL', 'OVERDUE', 'PAID', 'VOID'), true);
        if ($statusIsExplicit) {
            $where .= " AND UPPER(payment_status) = ? ";
            $binds[] = $status;
        }

        $colFilters = is_array($filter['col_filters'] ?? null) ? $filter['col_filters'] : array();
        $colMap     = $this->_ar_outstanding_col_filter_map();

        /*
         * Default: piutang lunas (PAID) dan piutang void (VOID) disembunyikan
         * supaya daftar hanya memuat piutang yang masih berjalan. Keduanya
         * tetap bisa ditampilkan melalui filter Status / filter kolom Status,
         * atau opsi "Tampilkan yang sudah lunas / VOID".
         */
        if (!empty($filter['hide_paid']) && !$statusIsExplicit && !isset($colFilters['payment_status'])) {
            $where .= " AND UPPER(COALESCE(payment_status, '')) NOT IN ('PAID', 'VOID') ";
        }

        foreach ($colFilters as $col => $values) {
            if (!isset($colMap[$col]) || !is_array($values)) {
                continue;
            }

            $clean = array();
            foreach ($values as $value) {
                if (is_scalar($value)) {
                    $clean[] = (string) $value;
                }
            }
            $clean = array_values(array_unique($clean));

            if (empty($clean)) {
                continue;
            }

            $placeholders = implode(',', array_fill(0, count($clean), '?'));
            $where .= " AND {$colMap[$col]['expr']} IN ($placeholders) ";
            foreach ($clean as $value) {
                $binds[] = $value;
            }
        }

        $search = trim((string) $search);
        if ($search !== '') {
            $like = '%' . strtoupper($search) . '%';
            $where .= " AND (UPPER(TRIM(source_docno)) LIKE ?
                        OR UPPER(TRIM(kdcustomer)) LIKE ?
                        OR UPPER(COALESCE(ncustomer, '')) LIKE ?
                        OR UPPER(COALESCE(currcode, '')) LIKE ?
                        OR UPPER(COALESCE(payment_status, '')) LIKE ?) ";
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }

        return array($where, $binds);
    }

    /**
     * Order aman (whitelist) untuk Daftar Piutang.
     */
    private function _ar_outstanding_order($orderBy, $orderDir)
    {
        $allowed = array(
            'source_docno'   => 'source_docno',
            'docdate'        => 'docdate',
            'duedate'        => 'duedate',
            'kdcustomer'     => 'kdcustomer',
            'ncustomer'      => 'ncustomer',
            'currcode'       => 'currcode',
            'nilai_piutang'  => 'nilai_piutang',
            'total_bayar'    => 'total_bayar',
            'outstanding'    => 'outstanding',
            'aging_days'     => 'aging_days',
            'payment_status' => 'payment_status',
            'tgl_bayar_last' => 'tgl_bayar_last',
        );

        $orderBy  = $allowed[trim((string) $orderBy)] ?? 'docdate';
        $orderDir = strtoupper(trim((string) $orderDir)) === 'DESC' ? 'DESC' : 'ASC';

        return $orderBy . ' ' . $orderDir . ', source_docno ASC';
    }

    /**
     * Query dasar Daftar Piutang.
     *
     * Subledger: sc_trx.ar_hd (satu baris = satu invoice/saldo awal).
     * Pelunasan: sc_trx.ar_allocation (status A) yang menunjuk dokumen
     * penerimaan kas/bank (sc_trx.penerimaankb) sebagai bukti bayar.
     * Status & sisa piutang dihitung ulang dari alokasi riil sehingga
     * langsung berubah saat alokasi penerimaan dibuat/dibatalkan.
     */
    private function _ar_outstanding_base_sql()
    {
        return "
            SELECT
                h.ar_uniqueid,
                h.source_doctype,
                h.source_docno,
                h.cabang,
                h.kdcustomer,
                h.ncustomer,
                h.docdate,
                h.duedate,
                h.currcode,
                h.kurs,
                h.nilai_piutang,
                COALESCE(al.total_bayar, 0) AS total_bayar,
                GREATEST(h.nilai_piutang - COALESCE(al.total_bayar, 0), 0) AS outstanding,
                GREATEST(CURRENT_DATE - h.duedate, 0) AS aging_days,
                COALESCE(al.jml_bukti_bayar, 0) AS jml_bukti_bayar,
                TRIM(COALESCE(al.daftar_bukti, '')) AS daftar_bukti_bayar,
                TRIM(COALESCE(pl.bukti_last, '')) AS bukti_bayar_last,
                pl.tgl_bayar_last,
                TRIM(COALESCE(pl.prkkas_last, '')) AS prkkas_bayar,
                TRIM(COALESCE(pl.nm_prkkas_last, '')) AS nm_prkkas_bayar,
                CASE
                    WHEN UPPER(TRIM(COALESCE(h.status, 'A'))) = 'V' THEN 'VOID'
                    WHEN h.nilai_piutang - COALESCE(al.total_bayar, 0) <= 0.005 THEN 'PAID'
                    WHEN CURRENT_DATE > h.duedate THEN 'OVERDUE'
                    WHEN COALESCE(al.total_bayar, 0) > 0 THEN 'PARTIAL'
                    ELSE 'OPEN'
                END AS payment_status
            FROM sc_trx.ar_hd h
            LEFT JOIN (
                SELECT
                    a.ar_uniqueid,
                    SUM(COALESCE(a.nilai_alokasi, 0)) AS total_bayar,
                    COUNT(DISTINCT TRIM(a.receipt_docno)) AS jml_bukti_bayar,
                    STRING_AGG(DISTINCT TRIM(a.receipt_docno), ', '
                               ORDER BY TRIM(a.receipt_docno)) AS daftar_bukti
                FROM sc_trx.ar_allocation a
                WHERE UPPER(TRIM(COALESCE(a.status, 'A'))) = 'A'
                GROUP BY a.ar_uniqueid
            ) al ON al.ar_uniqueid = h.ar_uniqueid
            LEFT JOIN (
                SELECT DISTINCT ON (a.ar_uniqueid)
                    a.ar_uniqueid,
                    TRIM(a.receipt_docno) AS bukti_last,
                    a.payment_date AS tgl_bayar_last,
                    TRIM(COALESCE(kb.prkkas, '')) AS prkkas_last,
                    TRIM(COALESCE(NULLIF(kb.nmprkkas, ''), cb.nmcoa, '')) AS nm_prkkas_last
                FROM sc_trx.ar_allocation a
                LEFT JOIN sc_trx.penerimaankb kb
                    ON TRIM(kb.docno) = TRIM(a.receipt_docno)
                LEFT JOIN sc_mst.coa cb
                    ON TRIM(cb.idcoa) = TRIM(kb.prkkas)
                WHERE UPPER(TRIM(COALESCE(a.status, 'A'))) = 'A'
                ORDER BY a.ar_uniqueid, a.payment_date DESC, TRIM(a.receipt_docno) DESC
            ) pl ON pl.ar_uniqueid = h.ar_uniqueid";
    }

    public function q_ar_outstanding(array $filter = array(), $search = '', $orderBy = 'docdate', $orderDir = 'ASC', $limit = null, $offset = 0)
    {
        list($where, $binds) = $this->_ar_outstanding_where($filter, $search);

        $sql = "
            SELECT t.*
            FROM (" . $this->_ar_outstanding_base_sql() . ") t
            $where
            ORDER BY " . $this->_ar_outstanding_order($orderBy, $orderDir);

        if ($limit !== null && (int) $limit > 0) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . max(0, (int) $offset);
        }

        return $this->db->query($sql, $binds);
    }

    public function q_ar_outstanding_count(array $filter = array(), $search = '')
    {
        list($where, $binds) = $this->_ar_outstanding_where($filter, $search);

        $row = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM (" . $this->_ar_outstanding_base_sql() . ") t
             $where",
            $binds
        )->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Total keseluruhan (mengikuti filter + pencarian) untuk footer grid.
     */
    public function q_ar_outstanding_summary_total(array $filter = array(), $search = '')
    {
        list($where, $binds) = $this->_ar_outstanding_where($filter, $search);

        $row = $this->db->query(
            "SELECT COUNT(*)                          AS total_dokumen,
                    COALESCE(SUM(nilai_piutang), 0)   AS total_piutang,
                    COALESCE(SUM(total_bayar), 0)     AS total_bayar,
                    COALESCE(SUM(outstanding), 0)     AS total_outstanding
             FROM (" . $this->_ar_outstanding_base_sql() . ") t
             $where",
            $binds
        )->getRowArray();

        return array(
            'total_dokumen'     => (int) ($row['total_dokumen'] ?? 0),
            'total_piutang'     => (float) ($row['total_piutang'] ?? 0),
            'total_bayar'       => (float) ($row['total_bayar'] ?? 0),
            'total_outstanding' => (float) ($row['total_outstanding'] ?? 0),
        );
    }

    /**
     * Nilai DISTINCT satu kolom untuk filter header (maks 500 nilai).
     */
    public function q_ar_outstanding_distinct(array $filter = array(), $column = '')
    {
        $map    = $this->_ar_outstanding_col_filter_map();
        $column = trim((string) $column);

        if (!isset($map[$column])) {
            return array('options' => array(), 'truncated' => false);
        }

        list($where, $binds) = $this->_ar_outstanding_where($filter, '');

        $expr = $map[$column]['expr'];
        $rows = $this->db->query(
            "SELECT DISTINCT $expr AS val
             FROM (" . $this->_ar_outstanding_base_sql() . ") t
             $where
             ORDER BY val
             LIMIT 501",
            $binds
        )->getResultArray();

        $options = array();
        foreach ($rows as $row) {
            $options[] = (string) ($row['val'] ?? '');
        }

        $truncated = count($options) > 500;
        if ($truncated) {
            $options = array_slice($options, 0, 500);
        }

        return array('options' => $options, 'truncated' => $truncated);
    }

    /* ---------------------------------------------------------------------
       DETAIL PIUTANG (menu I.L.A.4)
       --------------------------------------------------------------------- */

    /**
     * Header piutang satu dokumen sumber (Daftar Piutang + pelunasan).
     */
    public function q_ar_outstanding_by_doc($docno)
    {
        return $this->db->query(
            "SELECT t.*
             FROM (" . $this->_ar_outstanding_base_sql() . ") t
             WHERE TRIM(t.source_docno) = ?
             LIMIT 1",
            array(trim((string) $docno))
        )->getRowArray();
    }

    /**
     * Daftar bukti penerimaan kas/bank (sc_trx.penerimaankb) yang
     * mengalokasikan pelunasan ke satu dokumen piutang.
     */
    public function q_ar_payment_list($docno)
    {
        return $this->db->query(
            "SELECT
                x.bukti,
                x.tgl_bayar,
                x.prkkas,
                x.nm_prkkas,
                x.keterangan,
                x.status,
                SUM(x.nilai) AS nilai_bayar,
                COUNT(*)     AS jml_baris
             FROM (
                SELECT
                    TRIM(a.receipt_docno) AS bukti,
                    a.payment_date AS tgl_bayar,
                    TRIM(COALESCE(kb.prkkas, '')) AS prkkas,
                    TRIM(COALESCE(NULLIF(kb.nmprkkas, ''), cb.nmcoa, '')) AS nm_prkkas,
                    TRIM(COALESCE(kb.keterangan, '')) AS keterangan,
                    TRIM(COALESCE(kb.status, '')) AS status,
                    COALESCE(a.nilai_alokasi, 0) AS nilai
                FROM sc_trx.ar_allocation a
                INNER JOIN sc_trx.ar_hd h
                    ON h.ar_uniqueid = a.ar_uniqueid
                LEFT JOIN sc_trx.penerimaankb kb
                    ON TRIM(kb.docno) = TRIM(a.receipt_docno)
                LEFT JOIN sc_mst.coa cb
                    ON TRIM(cb.idcoa) = TRIM(kb.prkkas)
                WHERE TRIM(h.source_docno) = ?
                  AND UPPER(TRIM(COALESCE(a.status, 'A'))) = 'A'
             ) x
             GROUP BY x.bukti, x.tgl_bayar, x.prkkas, x.nm_prkkas, x.keterangan, x.status
             ORDER BY x.tgl_bayar, x.bukti",
            array(trim((string) $docno))
        )->getResultArray();
    }

    /**
     * Rincian COA per baris penerimaan kas/bank yang melunasi satu piutang.
     */
    public function q_ar_payment_lines($docno)
    {
        return $this->db->query(
            "SELECT
                TRIM(d.docno)                        AS bukti,
                TRIM(d.idcoa)                        AS idcoa,
                TRIM(COALESCE(d.nmcoa, ''))          AS nmcoa,
                TRIM(d.dk)                           AS dk,
                COALESCE(d.nilaiakhir, d.nilai, 0)   AS nilai,
                TRIM(COALESCE(d.remarks, ''))        AS keterangan
             FROM sc_trx.penerimaankb_dtl d
             WHERE TRIM(d.docno) IN (
                 SELECT DISTINCT TRIM(a.receipt_docno)
                 FROM sc_trx.ar_allocation a
                 INNER JOIN sc_trx.ar_hd h
                     ON h.ar_uniqueid = a.ar_uniqueid
                 WHERE TRIM(h.source_docno) = ?
                   AND UPPER(TRIM(COALESCE(a.status, 'A'))) = 'A'
             )
             ORDER BY TRIM(d.docno), TRIM(d.idcoa)",
            array(trim((string) $docno))
        )->getResultArray();
    }

    /**
     * Jurnal pembayaran (sc_trx.jurnal_hd + jurnal_dt, status POSTED)
     * milik penerimaan kas/bank yang melunasi satu piutang.
     */
    public function q_ar_payment_journal($docno)
    {
        return $this->db->query(
            "SELECT
                TRIM(jh.docno)                        AS bukti,
                jh.trxdate,
                TRIM(COALESCE(jh.journal_type, ''))   AS journal_type,
                TRIM(COALESCE(jd.account_role, ''))   AS account_role,
                TRIM(jd.idcoa)                        AS idcoa,
                TRIM(COALESCE(c.nmcoa, ''))           AS nmcoa,
                COALESCE(jd.debet, 0)                 AS debet,
                COALESCE(jd.kredit, 0)                AS kredit,
                TRIM(COALESCE(jd.keterangan, ''))     AS keterangan
             FROM sc_trx.jurnal_dt jd
             INNER JOIN sc_trx.jurnal_hd jh
                 ON jh.id = jd.jurnal_id
             LEFT JOIN sc_mst.coa c
                 ON TRIM(c.idcoa) = TRIM(jd.idcoa)
             WHERE UPPER(TRIM(jh.status)) = 'POSTED'
               AND UPPER(TRIM(COALESCE(jd.status, 'POSTED'))) = 'POSTED'
               AND TRIM(jh.docno) IN (
                   SELECT DISTINCT TRIM(a.receipt_docno)
                   FROM sc_trx.ar_allocation a
                   INNER JOIN sc_trx.ar_hd h
                       ON h.ar_uniqueid = a.ar_uniqueid
                   WHERE TRIM(h.source_docno) = ?
                     AND UPPER(TRIM(COALESCE(a.status, 'A'))) = 'A'
               )
             ORDER BY jh.trxdate, TRIM(jh.docno), jd.id",
            array(trim((string) $docno))
        )->getResultArray();
    }

    /**
     * Baris jurnal piutang (sc_trx.transaction_dt) untuk satu dokumen AR.
     *
     * Untuk invoice penjualan baris jurnal dijumpai pada docno invoice atau
     * pada ref_docno invoice (mis. jurnal pajak/HPP). Untuk saldo awal piutang
     * (OPENING_AR) nomor jurnal berada pada docno dan referensi lama pada
     * ref_docno.
     */
    public function q_ar_journal($docno)
    {
        return $this->db->query(
            "SELECT line_no, TRIM(journal_type) AS journal_type, TRIM(doctype) AS doctype,
                    TRIM(docno) AS docno, TRIM(ref_docno) AS ref_docno,
                    TRIM(idcoa) AS idcoa, TRIM(idbarang) AS idbarang,
                    TRIM(namabarang) AS namabarang, qty, harga, nilai,
                    TRIM(currcode) AS currcode, kurs, debet, kredit,
                    TRIM(keterangan) AS keterangan, TRIM(accounting_effect) AS accounting_effect
             FROM sc_trx.transaction_dt
             WHERE BTRIM(docno) = ? OR BTRIM(ref_docno) = ?
             ORDER BY
                 CASE WHEN BTRIM(docno) = ? THEN 0 ELSE 1 END,
                 docdate, TRIM(journal_type), line_no",
            array(trim((string) $docno), trim((string) $docno), trim((string) $docno))
        )->getResultArray();
    }
}