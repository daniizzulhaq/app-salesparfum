<?php

namespace App\Actions\Attendances;

use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonInterface;

class RecordAttendanceAction
{
    /** Aman dipanggil berkali-kali: hari yang sudah tercatat tidak berubah. */
    public function handle(User $user, CarbonInterface $date): Attendance
    {
        return Attendance::query()->firstOrCreate(['user_id' => $user->id, 'date' => $date->toDateString()]);
    }
}
