<?php

namespace App\Http\Middleware;

use App\Models\AnakPa;
use App\Models\Blesscomn;
use App\Models\Jemaat;
use App\Models\Pembimbing;
use App\Models\PendingRegistration;
use Closure;
use Illuminate\Http\Request;

class RegionalAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403, 'Akun tidak aktif.');
        if ($request->is('api/me', 'api/logout')) {
            return $next($request);
        }
        if (! $user->isSuperAdmin()) {
            abort_unless($user->wilayah_id, 403, 'Wilayah akun belum ditetapkan. Hubungi superadmin.');
            if (! $request->isMethod('GET') && $request->filled('wilayah_id')) {
                abort_unless((int) $request->input('wilayah_id') === (int) $user->wilayah_id, 403);
            }
        }
        // SQL exists validators do not apply Eloquent's regional scope.
        if (! $request->isMethod('GET')) {
            foreach ([
                'jemaat_id' => Jemaat::class, 'mentor_id' => Jemaat::class,
                'blesscomn_id' => Blesscomn::class, 'blesscomn_asal_id' => Blesscomn::class, 'parent_blesscomn_id' => Blesscomn::class,
                'pembimbing_id' => Pembimbing::class, 'parent_pembimbing_id' => Pembimbing::class,
                'anak_pa_id' => AnakPa::class, 'anak_pa_ids' => AnakPa::class, 'pending_registration_id' => PendingRegistration::class,
            ] as $key => $model) {
                foreach ((array) $request->input($key, []) as $id) {
                    if ($id !== null && $id !== '' && is_numeric($id)) {
                        abort_unless(($model === Jemaat::class && $request->is('api/ignite/sessions/*/attendance') ? $model::withTrashed() : $model::query())->whereKey($id)->exists(), 404);
                    }
                }
            }
        }

        return $next($request);
    }
}
