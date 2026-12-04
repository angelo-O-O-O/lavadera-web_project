<?php

require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'customer') {
    header('Location: pages/machines.php');
    exit;
}

$mode = 'signup';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    client_csrf_check();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $length = preg_match_all('/./us', $name);

    if (
        $name === ''
        || $length === false
        || $length > 150
        || !preg_match('/^[\p{L}\s]+$/u', $name)
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 190
        || ($phone !== '' && !preg_match('/^09\d{9}$/', $phone))
        || strlen($password) < 8
        || strlen($password) > 72
        || strpos($password, "\0") !== false
        || $password !== $confirm
        || !isset($_POST['terms'])
    ) {
        $error = 'Check your details, phone number, password confirmation, and terms agreement.';
    } else {
        try {
            $db = client_db();
            $s = $db->prepare('SELECT user_id FROM users WHERE email=? LIMIT 1');
            $s->bind_param('s', $email);
            $s->execute();
            $exists = $s->get_result()->fetch_assoc();
            $s->close();

            if ($exists) {
                $error = 'An account with that email address already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $s = $db->prepare('INSERT INTO users(full_name,email,phone,password_hash) VALUES(?,?,?,?)');
                $s->bind_param('ssss', $name, $email, $phone, $hash);
                $s->execute();
                $id = $db->insert_id;
                $s->close();

                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$id;
                $_SESSION['full_name'] = $name;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = 'customer';
                header('Location: pages/machines.php');
                exit;
            }
        } catch (Throwable $e) {
            error_log('Customer signup failed: ' . $e->getMessage());
            $error = 'We could not create your account right now. Please try again later.';
        }
    }
}

include __DIR__ . '/includes/auth_form.php';