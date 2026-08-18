<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function login(array $credentials): array
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi yang diberikan tidak sesuai.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Akun Anda sedang tidak aktif. Silakan hubungi administrator.'],
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $token = $user->createToken('igniteyouth-web')->plainTextToken;

        $this->auditLogService->record(
            $user,
            'auth',
            'login',
            $user,
            [],
            ['last_login_at' => $user->last_login_at?->toDateTimeString()],
            [],
            'Pengguna masuk ke sistem.',
        );

        return [
            'token' => $token,
            'user' => $user->fresh(),
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();

        $this->auditLogService->record(
            $user,
            'auth',
            'logout',
            $user,
            [],
            [],
            [],
            'Pengguna keluar dari sistem.',
        );
    }
}
