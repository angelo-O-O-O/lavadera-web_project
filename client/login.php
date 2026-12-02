<?php
require_once __DIR__.'/includes/auth.php';
if(!empty($_SESSION['user_id'])&&($_SESSION['role']??'')==='customer'){header('Location: pages/machines.php');exit;}
$mode='login';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    client_csrf_check();$email=trim((string)($_POST['email']??''));$password=(string)($_POST['password']??'');
    try{$s=client_db()->prepare('SELECT user_id,full_name,email,password_hash,role,is_active FROM users WHERE email=? LIMIT 1');$s->bind_param('s',$email);$s->execute();$user=$s->get_result()->fetch_assoc();$s->close();
        if($user&&(int)$user['is_active']===1&&password_verify($password,(string)$user['password_hash'])&&$user['role']==='customer'){
            session_regenerate_id(true);$_SESSION['user_id']=(int)$user['user_id'];$_SESSION['full_name']=$user['full_name'];$_SESSION['email']=$user['email'];$_SESSION['role']='customer';header('Location: pages/machines.php');exit;
        }$error='The email address or password is incorrect.';
    }catch(Throwable $e){error_log('Customer sign-in failed: '.$e->getMessage());$error='We could not sign you in right now. Please try again later.';}
}
include __DIR__.'/includes/auth_form.php';
