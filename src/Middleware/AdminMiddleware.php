<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

class AdminMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!isset($_SESSION['user']) || $_SESSION['user']['perfil_id'] !== 1) {
            $response = new Response();
            return $response
                ->withHeader('Location', '/dashboard?error=acesso_negado')
                ->withStatus(302);
        }

        return $handler->handle($request);
    }
}

