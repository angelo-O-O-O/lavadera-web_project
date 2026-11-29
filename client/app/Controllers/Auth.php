<?php
namespace App\Controllers;

class Auth extends BaseController
{
    public function login()
    {
        helper(['form', 'url']);
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            $email = trim((string) $this->request->getPost('email'));
            $password = (string) $this->request->getPost('password');
            $user = db_connect()->table('users')->where('email', $email)->get()->getRowArray();

            if ($user && (int) $user['is_active'] === 1 && password_verify($password, (string) $user['password_hash'])) {
                $role = (string) $user['role'];

                if (!in_array($role, ['admin', 'customer'], true)) {
                    $error = 'This account role does not have portal access.';
                } else {
                    session()->regenerate(true);
                    session()->set([
                        'user_id' => (int) $user['user_id'],
                        'full_name' => $user['full_name'],
                        'email' => $user['email'],
                        'role' => $role,
                    ]);

                    return redirect()->to($role === 'admin'
                        ? 'http://localhost:8081/'
                        : site_url('account'));
                }
            } else {
                $error = 'The email address or password is incorrect.';
            }
        }

        return view('auth', ['mode' => 'login', 'error' => $error]);
    }

    public function signup()
    {
        helper(['form', 'url']);
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            $name = trim((string) $this->request->getPost('full_name'));
            $email = trim((string) $this->request->getPost('email'));
            $phone = trim((string) $this->request->getPost('phone'));
            $password = (string) $this->request->getPost('password');
            $rules = [
                'full_name' => 'required|max_length[150]',
                'email' => 'required|valid_email|max_length[190]',
                'password' => 'required|min_length[8]|max_length[72]',
            ];

            if (
                !$this->validate($rules)
                || ($phone !== '' && !preg_match('/^09\d{9}$/', $phone))
                || $password !== (string) $this->request->getPost('confirm_password')
                || !$this->request->getPost('terms')
            ) {
                $error = 'Check your details, phone number, password confirmation, and terms agreement.';
            } elseif (db_connect()->table('users')->where('email', $email)->countAllResults() > 0) {
                $error = 'An account with that email address already exists.';
            } else {
                $db = db_connect();
                $db->table('users')->insert([
                    'full_name' => $name,
                    'email' => $email,
                    'phone' => $phone ?: null,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);

                session()->set([
                    'user_id' => (int) $db->insertID(),
                    'full_name' => $name,
                    'email' => $email,
                    'role' => 'customer',
                ]);

                return redirect()->to(site_url('account'));
            }
        }

        return view('auth', ['mode' => 'signup', 'error' => $error]);
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to(site_url('/'));
    }
}
