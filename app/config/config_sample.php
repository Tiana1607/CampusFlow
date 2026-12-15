<?php

$ds = $ds ?? DIRECTORY_SEPARATOR;

date_default_timezone_set('UTC');

define('BASE_URL', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'));

// URL publique utilisée dans les e-mails (sans slash final)
define('APP_URL', 'http://localhost:8000');

// Envoi des e-mails — Mailpit en local
$mailHost = getenv('MAIL_HOST');
if (!is_string($mailHost) || $mailHost === '') {
    $mailHost = getenv('docker') === 'true' ? 'mailpit' : '127.0.0.1';
}
define('MAIL_HOST', $mailHost);
define('MAIL_PORT', 1025);
define('MAIL_USERNAME', '');        // vide avec Mailpit
define('MAIL_PASSWORD', '');
define('MAIL_ENCRYPTION', '');      // '', 'tls' ou 'ssl'
define('MAIL_FROM', 'no-reply@campusflow.test');
define('MAIL_FROM_NAME', 'CampusFlow');

// Jetons de vérification e-mail
define('EMAIL_TOKEN_TTL_MINUTES', 1440);       // 24 h
define('EMAIL_RESEND_COOLDOWN_SECONDS', 30);   // 30 s entre deux renvois
define('EMAIL_RESEND_MAX_PER_HOUR', 5);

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
		'file_path' => __DIR__ . $ds . '..' . $ds . 'database' . $ds . 'database.sqlite',
	],
	'mail' => [
		'host' => '127.0.0.1',
		'port' => 1025,
		'from' => 'no-reply@campusflow.test',
		'from_name' => 'CampusFlow',
		'username' => '',
		'password' => '',
		'encryption' => '',
	],
];

unset($ds);

return $config;
