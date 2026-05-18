<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

session_unset();
session_destroy();

require_once '../../utils/response.php';
sendResponse(true, [], 'Logged out successfully');
?>
