<?php
require_once 'includes/functions.php';
require_login();

$favOnly     = true;
$formAction  = 'favorites.php';
$pageHeading = 'Избранное';
$active      = 'favorites';
include 'includes/catalog_view.php';
?>