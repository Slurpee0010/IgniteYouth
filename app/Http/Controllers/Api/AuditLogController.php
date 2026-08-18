<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('view-audit-logs'), 403);

        $query = AuditLog::query()
            ->with('user:id,name,email')
            ->when($request->filled('action'), fn ($builder) => $builder->where('action', $request->string('action')->toString()))
            ->when($request->filled('event'), fn ($builder) => $builder->where('event', $request->string('event')->toString()))
            ->when($request->filled('user_id'), fn ($builder) => $builder->where('user_id', $request->integer('user_id')))
            ->when($request->filled('search'), function ($builder) use ($request) {
                $search = $request->string('search')->toString();

                $builder->where(function ($nested) use ($search) {
                    $nested
                        ->where('description', 'like', "%{$search}%")
                        ->orWhere('auditable_type', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('event', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at');

        return AuditLogResource::collection(
            $query->paginate($request->integer('per_page', 20))->withQueryString(),
        );
    }
}
