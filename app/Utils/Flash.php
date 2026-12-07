<?php

namespace App\Utils;

class Flash
{
    private const KEY = 'flash';

    public function success(string $message): void
    {
        $this->add('success', $message);
    }
    public function error(string $message): void
    {
        $this->add('error', $message);
    }

    public function add(string $type, string $message): void
    {
        $_SESSION[self::KEY][] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public function consume(): array
    {
        $messages = $_SESSION[self::KEY] ?? [];
        unset($_SESSION[self::KEY]);
        return is_array($messages) ? array_values($messages) : [];
    }
}
