<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Backward-compatible facade delegating to User_model.
 */
class Pengguna_model extends CI_Model
{
    private function userModel()
    {
        if (!isset($this->user_model)) {
            $this->load->model('User_model', 'user_model');
        }
        return $this->user_model;
    }

    public function get()
    {
        return $this->userModel()->getAll();
    }

    public function countAll()
    {
        return $this->userModel()->countAll();
    }

    public function add($data = [])
    {
        return $this->userModel()->insert($data);
    }

    public function edit($kode)
    {
        return $this->userModel()->findById($kode);
    }

    public function del($kode)
    {
        return $this->userModel()->delete($kode);
    }

    public function get_pagination($limit, $offset)
    {
        return $this->userModel()->getPaginated($limit, $offset);
    }

    public function getPagination($limit, $offset)
    {
        return $this->get_pagination($limit, $offset);
    }

    public function update($kode, $data = [])
    {
        return $this->userModel()->update($kode, $data);
    }

    public function update_password($id_pengguna, $data)
    {
        return $this->userModel()->update($id_pengguna, $data);
    }

    public function getAllRoles()
    {
        return $this->userModel()->getAllRoles();
    }
}
