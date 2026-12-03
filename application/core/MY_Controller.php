<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base Application Controller & Role-Specific Base Controllers
 */
class MY_Controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    protected function jsonResponse($payload, $status_code = 200)
    {
        $this->output
            ->set_status_header((int) $status_code)
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));
    }

    protected function requirePost($redirect_url = null, $as_json = false)
    {
        if (strtoupper($this->input->method()) === 'POST') {
            return true;
        }
        if ($as_json) {
            $this->jsonResponse(array('status' => false, 'msg' => 'Method not allowed'), 405);
            return false;
        }
        if ($redirect_url !== null) {
            redirect($redirect_url);
            return false;
        }
        show_error('Method Not Allowed', 405);
        return false;
    }
}

class Admin_Controller extends MY_Controller
{
    protected $rbac_exempt_methods = array();
    protected $rbac_controllers = null;
    protected $require_super_admin = false;
    protected $skip_rbac = false;
    protected $allow_impersonation_return = false;

    public function __construct()
    {
        parent::__construct();
        $method = $this->router->fetch_method();

        if ($this->allow_impersonation_return && $method === 'kembali') {
            if (!$this->session->userdata('is_impersonating') || !$this->session->userdata('original_admin')) {
                redirect('login/admin');
                exit;
            }
            return;
        }

        if (!$this->session->userdata('nama_login')) {
            redirect('login/admin');
            exit;
        }

        if ($this->skip_rbac || in_array($method, $this->rbac_exempt_methods, true)) {
            return;
        }

        $id_user = $this->session->userdata('id');
        $id_role = (int) $this->session->userdata('id_role');

        if ($this->require_super_admin && $id_role !== 1) {
            redirect(site_url('denied'));
            exit;
        }

        $targets = $this->rbac_controllers !== null
            ? (array) $this->rbac_controllers
            : array($this->router->fetch_class());

        $authorized = false;
        foreach ($targets as $target) {
            if (rbac_cek($target, $id_user)) {
                $authorized = true;
                break;
            }
        }

        if (!$authorized) {
            redirect(site_url('denied'));
            exit;
        }
    }
}

class SuperAdmin_Controller extends Admin_Controller
{
    protected $require_super_admin = true;
}

class Dosen_Controller extends MY_Controller
{
    protected $kode_dosen;
    protected $allow_admin_access = false;

    public function __construct()
    {
        parent::__construct();
        $has_dosen = (bool) $this->session->userdata('alamat_email');
        $has_admin = $this->allow_admin_access && (bool) $this->session->userdata('nama_login');

        if (!$has_dosen && !$has_admin) {
            redirect('login/dosen');
            exit;
        }
        $this->kode_dosen = $this->session->userdata('kode_dosen');
    }
}

class Kaprodi_Controller extends Dosen_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!isKaprodi($this->kode_dosen)) {
            redirect('denied');
            exit;
        }
    }
}

class Dekan_Controller extends Dosen_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!isDekan($this->kode_dosen)) {
            redirect('denied');
            exit;
        }
    }
}

class Mahasiswa_Controller extends MY_Controller
{
    protected $nim;

    public function __construct()
    {
        parent::__construct();
        if ($this->session->userdata('status') !== 'login_mahasiswa') {
            redirect('mahasiswa/Login_mahasiswa');
            exit;
        }
        $this->nim = $this->session->userdata('nim');
    }
}
