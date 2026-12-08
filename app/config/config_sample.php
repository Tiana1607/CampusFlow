<?php

$ds = $ds ?? DIRECTORY_SEPARATOR;

date_default_timezone_set('UTC');

error_reporting(E_ALL);

if (function_exists('mb_internal_encoding') === true) {
	mb_internal_encoding('UTF-8');
}

if (function_exists('setlocale') === true) {
	setlocale(LC_ALL, 'en_US.UTF-8');
}

if (empty($app) === true) {
	$app = Flight::app();
}

$app->path(__DIR__ . $ds . '..' . $ds . '..');

$app->set('flight.base_url', '/',);           
$app->set('flight.case_sensitive', false);    
$app->set('flight.log_errors', true);         
$app->set('flight.handle_errors', false);     
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'views'); 
$app->set('flight.views.extension', '.php');  
$app->set('flight.content_length', false);    

$nonce = bin2hex(random_bytes(16));
$app->set('csp_nonce', $nonce);

$config = [
	
	'database' => [
		
		
		
		
		

		
		
	],

	
	
	
	
	
	

	
];

unset($ds);

return $config;
