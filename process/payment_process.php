<?php
require_once __DIR__ . '/../includes/functions.php';
json_response(['error' => 'Payment confirmation is handled during checkout; external payment processing is not configured.'], 501);
