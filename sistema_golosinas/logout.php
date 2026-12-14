<?php
require 'config/conexion.php';
$_SESSION = [];
session_destroy();
header('Location: login.php');
