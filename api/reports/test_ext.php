<?php
header('Content-Type: application/json');
$results = [
    'zip' => extension_loaded('zip'),
    'gd' => extension_loaded('gd'),
    'xml' => extension_loaded('xml'),
    'simplexml' => extension_loaded('simplexml'),
    'mbstring' => extension_loaded('mbstring'),
    'php_version' => PHP_VERSION
];
echo json_encode($results);
