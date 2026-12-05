<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Owner and employee accounts.
 */
class User_model extends MY_Model
{
    protected $table         = 'users';
    protected $fillable      = array('name', 'username', 'phone', 'role', 'is_active', 'created_at');
    protected $default_order = "role = 'owner' DESC, name ASC";

    public function create_account(array $attributes, $password)
    {
        $values = $this->only_fillable($attributes);
        $values['created_at'] = date('Y-m-d H:i:s');
        $values['password']   = password_hash($password, PASSWORD_DEFAULT);

        $this->db->insert($this->table, $values);
        return (int) $this->db->insert_id();
    }

    public function set_password($id, $password)
    {
        return $this->db->where('id', $id)->update($this->table, array(
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ));
    }

    public function count_active_owners()
    {
        return $this->db->where(array('role' => Auth::ROLE_OWNER, 'is_active' => 1))->count_all_results($this->table);
    }
}
