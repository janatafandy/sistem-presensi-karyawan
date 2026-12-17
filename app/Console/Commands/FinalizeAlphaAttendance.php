<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use Illuminate\Console\Command;

class FinalizeAlphaAttendance extends Command
{
    protected $signature = 'attendance:finalize-alpha';
    protected $description = 'Menandai presensi pending yang belum tercatat pada hari itu sebagai Alpha.';

    public function handle(): int
    {
        $now = now('Asia/Jakarta');

        if ($now->lt($now->copy()->setTime(17, 0, 0))) {
            $this->info('Finalisasi Alpha dilakukan pukul 17.00 atau setelahnya.');

            return self::SUCCESS;
        }

        $updated = Attendance::where('status', 'pending')
            ->whereDate('date', $now->toDateString())
            ->update(['status' => 'alpha']);

        $this->info("{$updated} data presensi berubah menjadi Alpha.");

        return self::SUCCESS;
    }
}
