<?php

declare(strict_types=1);

use Kenny1911\PasswordExchange\Http\Controller\ControllerHelper;
use Kenny1911\PasswordExchange\Http\Controller\MainController;
use Kenny1911\PasswordExchange\Http\Kernel;
use Kenny1911\PasswordExchange\Http\Router\Router;
use Kenny1911\PasswordExchange\Psr\Log\StreamLogger;
use Kenny1911\PasswordExchange\Psr\SimpleCache\FileCache;
use Kenny1911\PasswordExchange\Secret\SecretStorage;
use Kenny1911\PasswordExchange\Templater\PhpTemplater;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;

error_reporting(E_ALL);
ini_set('display_errors', 'On');

require dirname(__DIR__) . '/vendor/autoload.php';

$factory = new Psr17Factory();
$request = (new ServerRequestCreator($factory, $factory, $factory, $factory))->fromGlobals();

$secretsStorage = new SecretStorage(
    cache: new FileCache(dirname(__DIR__) . '/var/secrets'),
);

$templater = new PhpTemplater();

$controller = new MainController(
    helper: new ControllerHelper($templater),
    secretStorage: $secretsStorage,
);

$router = new Router();
$router->get('/', $controller->home(...));
$router->get('/secret/{id}', $controller->showSecret(...));
$router->post('/api/secrets', $controller->createSecret(...));
$router->get('/api/secret/{id}', $controller->getSecret(...));
$router->post('/api/secret/{id}/delete', $controller->deleteSecret(...));

$kernel = new Kernel(
    $router,
    new StreamLogger(__DIR__ . '/../var/app.log'),
);

$response = $kernel->handle($request);

http_response_code($response->getStatusCode());

foreach ($response->getHeaders() as $name => $values) {
    foreach ($values as $value) {
        header($name . ': ' . $value, false);
    }
}

$body = $response->getBody();

if ($body->isSeekable()) {
    $body->rewind();
}

echo $body->getContents();
