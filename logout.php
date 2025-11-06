<?php

//Logout function

session_start();
session_unset();
session_destroy();
header('Location: /hosting-panel/auth/login.php');
exit;
