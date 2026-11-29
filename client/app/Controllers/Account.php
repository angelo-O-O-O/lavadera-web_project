<?php
namespace App\Controllers;

class Account extends BaseController
{
    private function requireCustomer()
    {
        if (session()->get('user_id') && session()->get('role') === 'customer') {
            return null;
        }

        if (session()->get('user_id') && session()->get('role') === 'admin') {
            return redirect()->to('http://localhost:8081/');
        }

        return redirect()->to(site_url('login'));
    }

    public function home()
    {
        if ($redirect = $this->requireCustomer()) {
            return $redirect;
        }

        $machines = db_connect()->table('washing_machines')
            ->select('machine_id, machine_name, machine_type, status, picture')
            ->orderBy('machine_id')
            ->get()
            ->getResultArray();

        return view('account_home', [
            'name' => session()->get('full_name'),
            'machines' => $machines,
        ]);
    }

    public function orders()
    {
        if ($redirect = $this->requireCustomer()) {
            return $redirect;
        }

        $orders = db_connect()->table('laundry_orders o')
            ->select('o.*,s.service_name,m.machine_name,m.machine_type')
            ->join('services s', 's.service_id=o.service_id')
            ->join('washing_machines m', 'm.machine_id=o.machine_id', 'left')
            ->where('o.user_id', session()->get('user_id'))
            ->orderBy('o.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('orders', ['orders' => $orders]);
    }
}



