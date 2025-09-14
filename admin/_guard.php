<?php
// admin/_guard.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../public/_base.php';
session_start();

function admin_pdo(){ return pdo(); }

function require_admin(){
  if(empty($_SESSION['admin_id'])){ header("Location: {$GLOBALS['BASE']}/admin/login.php"); exit; }
}

function current_admin(){
  if(empty($_SESSION['admin_id'])) return null;
  static $me;
  if(!$me){
    $st = admin_pdo()->prepare("SELECT * FROM admins WHERE id=? AND is_active=1");
    $st->execute([$_SESSION['admin_id']]);
    $me = $st->fetch();
  }
  return $me;
}
