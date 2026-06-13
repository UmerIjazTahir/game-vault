<?php
session_start();
session_destroy();
header('Location: /gamevault/login.php');
exit();
