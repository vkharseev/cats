<?php

namespace App\Domains\Cat\Controllers\Api;

use App\Domains\Cat\DTO\LoginResponseDTO;
use App\Domains\Cat\Requests\Api\LoginRequest;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Публичный API-вход: проверяет email/пароль и выдаёт Sanctum-токен.
 */
final class LoginController extends Controller
{
    public function __invoke(LoginRequest $request): LoginResponseDTO
    {
        $user = User::query()
            ->where('email', $request->string('email')->toString())
            ->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return LoginResponseDTO::failure();
        }

        return LoginResponseDTO::success(
            $user->createToken('api')->plainTextToken,
        );
    }
}
