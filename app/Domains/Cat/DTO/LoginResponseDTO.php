<?php

namespace App\Domains\Cat\DTO;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;

/**
 * Ответ API авторизации: {status, data: {token}}.
 */
final readonly class LoginResponseDTO implements Responsable
{
    public function __construct(
        public bool $status,
        public string $token,
        public int $httpStatus = 200,
    ) {}

    public static function success(string $token): self
    {
        return new self(status: true, token: $token);
    }

    public static function failure(): self
    {
        return new self(status: false, token: '', httpStatus: 401);
    }

    public function toResponse($request): JsonResponse
    {
        return response()->json([
            'status' => $this->status,
            'data' => [
                'token' => $this->token,
            ],
        ], $this->httpStatus);
    }
}
