<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

class AuthMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
            $response = new Response();
            return $response
                ->withHeader('Location', '/login')
                ->withStatus(302);
        }

        if (isset($_SESSION['user']['ultimo_acesso'])) {
            $timeout = 3600;
            if (time() - $_SESSION['user']['ultimo_acesso'] > $timeout) {
                unset($_SESSION['user']);
                $response = new Response();
                return $response
                    ->withHeader('Location', '/login?timeout=1')
                    ->withStatus(302);
            }
        }
        
        $_SESSION['user']['ultimo_acesso'] = time();

        return $handler->handle($request);
    }
}

