<?php
require_once __DIR__.'/../public/_base.php';
session_start(); session_unset(); session_destroy();
header("Location: {$BASE}/admin/login.php"); exit;
