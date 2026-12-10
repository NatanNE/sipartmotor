<?php
require __DIR__ . '/inc/bootstrap.php';
redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
