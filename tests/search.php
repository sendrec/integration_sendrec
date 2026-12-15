<?php

declare(strict_types=1);

use OCA\IntegrationSendrec\AppInfo\Application;
use OCA\IntegrationSendrec\Controller\ConfigController;
use OCA\IntegrationSendrec\Search\SendRecSearchProvider;

if (PHP_SAPI === 'cli-server') {
    echo json_encode([['title' => hash('sha256', $_SERVER['HTTP_AUTHORIZATION'])]]);
    return;
}

if (PHP_SAPI !== 'cli' || getenv('SENDREC_TEST') !== '1') {
    exit(1);
}
require '/var/www/html/lib/base.php';
set_exception_handler(static function (Throwable $e) {
    fwrite(STDERR, $e . "\n");
    exit(1);
});

$config = OC::$server->get(OCP\IConfig::class);
$url = 'http://127.0.0.1:8765';
$config->setAppValue(Application::APP_ID, 'instance_url', $url);
$config->setAppValue(Application::APP_ID, 'api_key', 'legacy');
$users = OC::$server->get(OCP\IUserManager::class);
$alice = $users->createUser('alice', bin2hex(random_bytes(16)));
$bob = $users->createUser('bob', bin2hex(random_bytes(16)));
$query = new OC\Search\SearchQuery(new OC\Search\FilterCollection());
$provider = OC::$server->get(SendRecSearchProvider::class);
$check = function ($user, array $expected) use ($provider, $query) {
    $result = json_decode(json_encode($provider->search($user, $query)), true);
    $actual = array_column($result['entries'], 'title');
    if ($actual !== $expected) {
        throw new RuntimeException($user->getUID() . ': unexpected results ' . json_encode($actual));
    }
};

$check($bob, []);
OC::$server->get(OCP\IUserSession::class)->setUser($alice);
$container = (new Application())->getContainer();
$controller = $container->get(ConfigController::class);
$key = 'sr_' . str_repeat('a', 64);
$expected = [hash('sha256', 'Bearer ' . $key)];
$controller->setPersonalConfig(apiKey: $key, instanceUrl: $url . '/stale');
$check($alice, []);
$controller->setPersonalConfig(apiKey: $key, instanceUrl: $url);
$container->get(OCA\IntegrationSendrec\Settings\Personal::class)->getForm();
$container->get(OCA\IntegrationSendrec\Settings\Admin::class)->getForm();
$check($alice, $expected);
$check($bob, []);
$controller->setPersonalConfig(searchEnabled: false);
$check($alice, []);
$controller->setPersonalConfig(searchEnabled: true);
$check($alice, $expected);
$controller->setAdminConfig($url . '/another');
$check($alice, []);
$controller->setAdminConfig($url);
$check($alice, $expected);
$controller->setPersonalConfig(apiKey: '');
$check($alice, []);
echo "Search isolation passed\n";
