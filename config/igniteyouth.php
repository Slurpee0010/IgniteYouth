<?php

use App\Enums\UserRole;

return [
    'id_prefix' => env('BLESSCOMN_ID_PREFIX', 'BLC'),
    'permissions' => [
        'view-jemaat' => UserRole::values(),
        'manage-jemaat' => [UserRole::ADMIN_PUSAT->value, UserRole::ADMIN_WILAYAH->value],
        'view-ignite' => UserRole::values(),
        'manage-ignite' => [UserRole::ADMIN_PUSAT->value, UserRole::ADMIN_WILAYAH->value],
        'reconcile-jemaat' => [],
        'manage-postal' => [],
        'view-dashboard' => UserRole::values(),
        'view-blesscomns' => UserRole::values(),
        'manage-blesscomns' => [
            UserRole::ADMIN_PUSAT->value,
            UserRole::ADMIN_WILAYAH->value,
        ],
        'view-attendance' => UserRole::values(),
        'manage-attendance' => [
            UserRole::ADMIN_PUSAT->value,
            UserRole::ADMIN_WILAYAH->value,
            UserRole::OPERATOR_INPUT->value,
        ],
        'view-wilayahs' => UserRole::values(),
        'manage-wilayahs' => [],
        'view-books' => UserRole::values(),
        'manage-books' => [],
        'view-pembimbing' => UserRole::values(),
        'manage-pembimbing' => [
            UserRole::ADMIN_PUSAT->value,
            UserRole::ADMIN_WILAYAH->value,
        ],
        'view-anak-pa' => UserRole::values(),
        'manage-anak-pa' => [
            UserRole::ADMIN_PUSAT->value,
            UserRole::ADMIN_WILAYAH->value,
        ],
        'view-laporan-pa' => UserRole::values(),
        'manage-laporan-pa' => [
            UserRole::ADMIN_PUSAT->value,
            UserRole::ADMIN_WILAYAH->value,
            UserRole::OPERATOR_INPUT->value,
        ],
        'view-pemuridan-reports' => UserRole::values(),
        'view-splits' => UserRole::values(),
        'manage-splits' => [
            UserRole::ADMIN_PUSAT->value,
            UserRole::ADMIN_WILAYAH->value,
        ],
        'view-reports' => UserRole::values(),
        'manage-users' => [],
        'view-audit-logs' => [],
    ],
    'reporting' => [
        'less_active_min_days' => (int) env('BLESSCOMN_LESS_ACTIVE_MIN_DAYS', 30),
        'less_active_max_days' => (int) env('BLESSCOMN_LESS_ACTIVE_MAX_DAYS', 60),
        'inactive_days' => (int) env('BLESSCOMN_INACTIVE_DAYS', 60),
    ],
    'discipleship_reporting' => [
        'default_period_days' => (int) env('PEMURIDAN_DEFAULT_PERIOD_DAYS', 90),
        'new_range_days' => (int) env('PEMURIDAN_NEW_RANGE_DAYS', 365),
        'activity_window_days' => (int) env('PEMURIDAN_ACTIVITY_WINDOW_DAYS', 90),
        'active_min_reports' => (int) env('PEMURIDAN_ACTIVE_MIN_REPORTS', 4),
        'less_active_min_reports' => (int) env('PEMURIDAN_LESS_ACTIVE_MIN_REPORTS', 1),
        'less_active_max_reports' => (int) env('PEMURIDAN_LESS_ACTIVE_MAX_REPORTS', 3),
    ],
];
