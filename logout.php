<?php
require __DIR__ . '/_init.php';
session_unset();
session_destroy();
redirect('login.php');
