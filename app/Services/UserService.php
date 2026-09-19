<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function create(array $data, ?User $actor = null): User
    {
        $user = User::query()->create([
            'wilayah_id' => $data['wilayah_id'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'is_active' => $data['is_active'] ?? true,
        ]);

        $this->auditLogService->record(
            $actor,
            'user',
            'created',
            $user,
            [],
            $this->auditPayload($user),
            [],
            "Pengguna {$user->email} dibuat.",
        );

        return $user;
    }

    public function update(User $user, array $data, ?User $actor = null): User
    {
        $oldValues = $this->auditPayload($user);

        $user->fill([
            'wilayah_id' => $data['wilayah_id'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => $data['is_active'] ?? $user->is_active,
        ]);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
        $user->refresh();

        $this->auditLogService->record(
            $actor,
            'user',
            'updated',
            $user,
            $oldValues,
            $this->auditPayload($user),
            [],
            "Pengguna {$user->email} diperbarui.",
        );

        return $user;
    }

    public function deactivate(User $user, ?User $actor = null): User
    {
        $oldValues = $this->auditPayload($user);

        $user->forceFill(['is_active' => false])->save();
        $user->tokens()->delete();
        $user->refresh();

        $this->auditLogService->record(
            $actor,
            'user',
            'deactivated',
            $user,
            $oldValues,
            $this->auditPayload($user),
            [],
            "Pengguna {$user->email} dinonaktifkan.",
        );

        return $user;
    }

    private function auditPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->value ?? $user->getRawOriginal('role'),
            'is_active' => $user->is_active,
            'last_login_at' => optional($user->last_login_at)->toDateTimeString(),
        ];
    }
}
