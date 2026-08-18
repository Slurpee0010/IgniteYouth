<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('manage-users'), 403);

        $query = User::query()
            ->when($request->filled('search'), function ($builder) use ($request) {
                $search = $request->string('search')->toString();

                $builder->where(function ($nested) use ($search) {
                    $nested
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('role'), fn ($builder) => $builder->where('role', $request->string('role')->toString()))
            ->when($request->has('is_active'), fn ($builder) => $builder->where('is_active', $request->boolean('is_active')))
            ->orderBy('name');

        return UserResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function store(StoreUserRequest $request): UserResource
    {
        return new UserResource(
            $this->userService->create($request->validated(), $request->user()),
        );
    }

    public function show(Request $request, User $user): UserResource
    {
        abort_unless($request->user()?->can('manage-users'), 403);

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        return new UserResource(
            $this->userService->update($user, $request->validated(), $request->user()),
        );
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()?->can('manage-users'), 403);

        if ($request->user()?->is($user)) {
            throw ValidationException::withMessages([
                'user' => ['Anda tidak dapat menonaktifkan akun Anda sendiri.'],
            ]);
        }

        $this->userService->deactivate($user, $request->user());

        return response()->json(status: 204);
    }
}
