<?php
require_once 'includes/functions.php';
require_login();

$favOnly     = false;
$formAction  = 'catalog.php';
$pageHeading = 'Каталог';
$active      = 'catalog';
include 'includes/catalog_view.php';
?>