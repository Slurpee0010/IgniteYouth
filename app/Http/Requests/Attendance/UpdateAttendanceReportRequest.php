<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendanceReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-attendance');
    }

    public function rules(): array
    {
        $attendance = $this->route('attendance');
        $attendanceId = is_object($attendance) ? $attendance->id : $attendance;

        return [
            'blesscomn_id' => [
                'required',
                'integer',
                Rule::exists('blesscomns', 'id')->whereNull('deleted_at'),
            ],
            'tanggal_blesscomn' => [
                'required',
                'date',
                Rule::unique('attendance_reports')
                    ->ignore($attendanceId)
                    ->where(fn ($query) => $query
                        ->where('blesscomn_id', $this->input('blesscomn_id'))
                        ->where('tanggal_blesscomn', $this->input('tanggal_blesscomn'))),
            ],
            'jumlah_kehadiran_pria' => ['required', 'integer', 'min:0'],
            'jumlah_kehadiran_wanita' => ['required', 'integer', 'min:0'],
            'jumlah_orangbaru_pria' => ['required', 'integer', 'min:0'],
            'jumlah_orangbaru_wanita' => ['required', 'integer', 'min:0'],
            'total_priadanwanita' => ['nullable', 'integer', 'min:0'],
            'total_orangbaru_priadanwanita' => ['nullable', 'integer', 'min:0'],
            'grandtotal' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
