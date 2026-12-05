<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Every login and logout.
 */
class Login_history_model extends MY_Model
{
    protected $table    = 'login_history';
    protected $fillable = array('user_id', 'user_name', 'role', 'ip_address', 'user_agent', 'logged_in_at', 'logged_out_at');

    /**
     * @return int ID of the new entry (kept in the session until logout)
     */
    public function record_login(array $user, $ip_address, $user_agent)
    {
        return $this->create(array(
            'user_id'      => $user['id'],
            'user_name'    => $user['name'],
            'role'         => $user['role'],
            'ip_address'   => (string) $ip_address,
            'user_agent'   => substr((string) $user_agent, 0, 255),
            'logged_in_at' => date('Y-m-d H:i:s'),
        ));
    }

    public function record_logout($id)
    {
        return $this->db
            ->where('id', $id)
            ->where('logged_out_at IS NULL', NULL, FALSE)
            ->update($this->table, array('logged_out_at' => date('Y-m-d H:i:s')));
    }

    /**
     * Logins between two dates (Y-m-d, inclusive), newest first; optionally one user.
     */
    public function between($from, $to, $user_id = NULL)
    {
        if ($user_id) {
            $this->db->where('user_id', $user_id);
        }
        return $this->db
            ->where('logged_in_at >=', $from . ' 00:00:00')
            ->where('logged_in_at <=', $to . ' 23:59:59')
            ->order_by('logged_in_at', 'DESC')
            ->get($this->table)
            ->result_array();
    }
}
