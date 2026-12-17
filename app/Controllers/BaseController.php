<?php

namespace App\Controllers;
use App\Libraries\Fiky_encryption;
use App\Libraries\Fiky_excel;
use App\Libraries\Fiky_pdf;
use App\Libraries\Fiky_qrcode;
use App\Libraries\Fiky_report;
use App\Libraries\Fiky_version;
use App\Libraries\Important_class;
use App\Libraries\Template;
use App\Libraries\Fiky_menu;
use App\Libraries\Logingdata;

use App\Models\Assmgmt\M_assets_management;
use App\Models\Capital\M_capital_administration;
use App\Models\Capital\M_capital_budget;
use App\Models\Capital\M_capital_masters;
use App\Models\Contacts\M_Supplier;
use App\Models\Dashboard\M_Dashboard;
use App\Models\Dashboard\M_DashboardUser;
use App\Models\Form\M_Form;

use App\Models\Globals\M_Gobals;
use App\Models\Globals\M_Trxerror;

use App\Models\Import\M_Winacc;
use App\Models\Intern\M_Mobile;
use App\Models\Master\M_Item;
use App\Models\Master\M_Location;
use App\Models\Master\M_Menu;
use App\Models\Master\M_Role;
use App\Models\Master\M_User;
use App\Models\Master\M_Suppliers;
use App\Models\Master\M_Customer;
use App\Models\Master\M_Currency;
use App\Models\Master\M_Coa;
use App\Models\Master\M_Job;
use App\Models\Master\M_GolonganBarang;
use App\Models\Master\M_JenisProduk;
use App\Models\Master\M_KelompokBrg;
use App\Models\Master\M_Principal;
use App\Models\Master\M_Tax;
use App\Models\Persediaan\M_Persediaan;
use App\Models\Production\M_Production;
use App\Models\Purchase\M_Purchase;
use App\Models\Purchase\M_Purchaseorder;
use App\Models\Tools\M_Tools;
use App\Models\Arap\M_Arap;
use App\Models\Pajak\M_Pajak;
use App\Models\Finance\M_Finance;
use App\Models\Report\M_Report;
use App\Models\Sales\M_Sales;
use App\Models\Sales\M_Presales;
use App\Models\Sales\M_Postsales;
use App\Models\Stock\M_Balance;
use App\Models\Stock\M_Bbk;
use App\Models\Stock\M_Bbm;
use App\Models\Stock\M_StockReport;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Mimes;
use Psr\Log\LoggerInterface;


/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
/* PHP 8.2+ : banyak property model/library dibuat dinamis lewat BaseController
   (mis. $this->m_global). Atribut ini mencegah deprecation "Creation of dynamic
   property" (fatal pada PHP 9) tanpa mengubah struktur kode yang ada. */
#[\AllowDynamicProperties]
class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    public $request;
    public $session;
    public $myconfig;
    protected $template;


    /** Model **/
    public $m_global;
    public $m_dashboard;
    public $m_user;

    /** Log aktivitas global (library Logingdata) **/
    public $logingdata;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var array
     */
    protected $helpers = ['captcha'];

    /**
     * Constructor.
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.

        // E.g.: $this->session = \Config\Services::session();
        $this->session = \Config\Services::session();
        $this->request = \Config\Services::request();
        $this->uri = \Config\Services::uri();
        $this->image = \Config\Services::image();
        $this->email = \Config\Services::email();



        /* Helper DB */
        $this->db = \Config\Database::connect('default');
        /* Libraries */
        $this->template = new Template();
        $this->fiky_encryption = new Fiky_encryption();
        $this->fiky_report = new Fiky_report();
        $this->fiky_menu = new Fiky_menu();
        $this->fiky_version = new Fiky_version();
        $this->fiky_excel = new Fiky_excel();
        $this->fiky_qrcode = new Fiky_qrcode();
        $this->fiky_pdf = new Fiky_pdf();
        $this->important_class = new Important_class();
        $this->logingdata = new Logingdata();
        $this->mimes = new Mimes();

        /*  Load Model */
        $this->m_global = new M_Gobals();
        $this->m_dashboard = new M_Dashboard();
        $this->m_dashboarduser = new M_DashboardUser();
        $this->m_user = new M_User();
        $this->m_menu = new M_Menu();
        $this->m_trxerror = new M_Trxerror();
        $this->m_role = new M_Role();
        $this->m_location = new M_Location();
        $this->m_supplier = new M_Supplier();
        $this->m_suppliers = new M_Suppliers();
        $this->m_item = new M_Item();
        $this->m_balance = new M_Balance();
        $this->m_bbm = new M_Bbm();
        $this->m_bbk = new M_Bbk();
        $this->m_stockreport = new M_StockReport();
        $this->m_Purchaseorder = new M_Purchaseorder();
        $this->m_mobile = new M_Mobile();
        $this->m_assets_management = new M_assets_management();
        $this->m_capital_masters = new M_capital_masters();
        $this->m_capital_administration = new M_capital_administration();
        $this->m_capital_budget = new M_capital_budget();
        $this->m_winacc = new M_Winacc();
        $this->m_form = new M_Form();
        $this->m_customer = new M_Customer();
        $this->m_currency = new M_Currency();
        $this->m_coa = new M_Coa();
        $this->m_job = new M_Job();
        $this->m_golbar = new M_GolonganBarang();
        $this->m_jnsprdk = new M_JenisProduk();
        $this->m_kelompokbrg = new M_KelompokBrg();
        $this->m_principal = new M_Principal();
        $this->m_tax = new M_Tax();
        $this->m_purchase = new M_Purchase();
        $this->m_sales = new M_Sales();
        $this->m_presales = new M_Presales();
        $this->m_postsales = new M_Postsales();
        $this->m_persediaan = new M_Persediaan();
        $this->m_tools = new M_Tools();
        $this->m_arap = new M_Arap();
        $this->m_pajak = new M_Pajak();
        $this->m_finance = new M_Finance();
        $this->m_production = new M_Production();
        $this->m_report = new M_Report();


    }
}
