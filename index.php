<?php
require_once 'includes/functions.php';
redirect(is_logged() ? 'catalog.php' : 'login.php');
