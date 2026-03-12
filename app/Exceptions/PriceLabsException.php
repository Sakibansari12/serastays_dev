<?php

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

class PriceLabsException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly array $body = []
    ) {
        parent::__construct($message, $status ?? 0);
    }

    public static function fromResponse(Response $response): self
    {
        $status = $response->status();
        $json = $response->json();
        $message = data_get($json, 'error')
            ?? data_get($json, 'message')
            ?? $response->body()
            ?? 'Unexpected PriceLabs API error.';

        return new self($message, $status, is_array($json) ? $json : []);
    }
}

