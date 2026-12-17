<?php

namespace App\Notifications;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LeaveApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(private Attendance $leave) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        $startDate = Carbon::parse($this->leave->leave_start_date)->translatedFormat('d F Y');
        $endDate = Carbon::parse($this->leave->leave_end_date)->translatedFormat('d F Y');
        if ($this->leave->status === 'cuti') {
            return [
                'title' => 'Cuti Anda Disetujui',
                'message' => 'Pengajuan cuti Anda dari '.$startDate.' sampai '.$endDate.' telah disetujui.',
                'url' => route('leave.index'),
            ];
        }

        $requestType = ucfirst($this->leave->status);
        $dateText = $startDate === $endDate ? $startDate : $startDate.' sampai '.$endDate;

        return [
            'title' => $requestType.' Anda Disetujui',
            'message' => 'Pengajuan '.$requestType.' Anda untuk '.$dateText.' telah disetujui.',
            'url' => route('leave.index'),
        ];
    }
}
