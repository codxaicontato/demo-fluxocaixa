<?php

declare(strict_types=1);

use DI\Container;
use Psr\Container\ContainerInterface;
use Slim\Views\Twig;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use App\Services\Flash;
use App\Services\GoogleOAuthService;

return function (Container $container) {
    $settings = require __DIR__ . '/settings.php';
    
    $container->set('settings', fn() => $settings);

    $container->set(PDO::class, function (ContainerInterface $c) {
        $settings = $c->get('settings');
        $pdo = new PDO('sqlite:' . $settings['database']['path']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    });

    $container->set('db', fn(ContainerInterface $c) => $c->get(PDO::class));

    $container->set(Twig::class, function (ContainerInterface $c) {
        $settings = $c->get('settings');
        $twig = Twig::create($settings['twig']['templates'], [
            'cache' => $settings['twig']['cache'],
            'debug' => $settings['twig']['debug'],
            'auto_reload' => $settings['twig']['auto_reload'],
        ]);
        
        $twig->getEnvironment()->addGlobal('app_name', $settings['app']['name']);
        $twig->getEnvironment()->addGlobal('app_version', $settings['app']['version']);
        
        return $twig;
    });

    $container->set('view', fn(ContainerInterface $c) => $c->get(Twig::class));

    $container->set(Logger::class, function (ContainerInterface $c) {
        $settings = $c->get('settings');
        $logDir = dirname($settings['logger']['path']);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $logger = new Logger($settings['logger']['name']);
        $logger->pushHandler(new StreamHandler($settings['logger']['path']));
        return $logger;
    });

    $container->set('logger', fn(ContainerInterface $c) => $c->get(Logger::class));

    $container->set(Flash::class, fn() => new Flash());
    $container->set('flash', fn(ContainerInterface $c) => $c->get(Flash::class));

    $container->set(GoogleOAuthService::class, fn(ContainerInterface $c) => new GoogleOAuthService($c->get(PDO::class)));
};
