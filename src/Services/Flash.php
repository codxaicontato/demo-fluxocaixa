<?php

declare(strict_types=1);

namespace App\Services;

class Flash
{
    public function addMessage(string $key, string $message): void
    {
        if (!isset($_SESSION['flash'])) {
            $_SESSION['flash'] = [];
        }
        $_SESSION['flash'][$key][] = $message;
    }
    
    public function getMessages(string $key): array
    {
        $messages = $_SESSION['flash'][$key] ?? [];
        unset($_SESSION['flash'][$key]);
        return $messages;
    }
    
    public function hasMessages(string $key): bool
    {
        return !empty($_SESSION['flash'][$key]);
    }
}

