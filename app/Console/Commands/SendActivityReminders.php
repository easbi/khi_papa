<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

use App\Jobs\SendReminderActivityJob;
use App\Helpers\DateHelper;
use App\Models\User;
use App\Models\Activity;
use Carbon\Carbon;
use DB;


class SendActivityReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send-activity-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch jobs to send WA to clients';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Hari libur (Sabtu-Minggu / daftar di Pengaturan Admin):
        // notifikasi WA terjadwal tidak dikirim.
        if (\App\Helpers\HariLibur::apakahLibur()) {
            $this->info('Hari libur, notifikasi WA tidak dikirim.');
            return Command::SUCCESS;
        }
        $now = Carbon::now()->startOfMinute();

        $reminders = Activity::where('is_reminded', 1)
            ->where('reminder_at', $now)
            ->get();


        $terkirim = 0;
        foreach ($reminders as $activity) {
            $user = User::where('nip', $activity->nip)->first();
            if (!$user || !$user->no_hp)
                continue;

            // Pegawai mencatat Sakit/Cuti/Izin hari itu: reminder tidak dikirim.
            $tidakBekerja = Activity::where('nip', $activity->nip)
                ->whereDate('tgl', $activity->tgl)
                ->whereIn('wfo_wfh', \App\Helpers\Kehadiran::TIDAK_BEKERJA)
                ->exists();
            if ($tidakBekerja)
                continue;
            $plainKeterangan = strip_tags($activity->keterangan); // Hilangkan tag HTML
            $keterangan = $plainKeterangan ? Str::limit($plainKeterangan, 100, '...') : '-';

            $details = [
                'message' => "⏰ *Reminder Kegiatan Hari Ini (KHI)*\n"
                    . "📅 *Tanggal:* {$activity->tgl}\n"
                    . "📝 *Kegiatan:* {$activity->kegiatan}\n"
                    . "🗒️ *Keterangan:* {$keterangan}\n"
                    . "Jangan lupa untuk melengkapi dan menyelesaikan kegiatan hari ini ya, *{$user->fullname}*! 📲",
                'no_hp' => $user->no_hp,
            ];

            // Pacing anti-blokir WhatsApp: jeda 5 menit antar
            // pesan (pesan pertama langsung) lewat antrean
            // database, command tidak menggantung sleep.
            dispatch(new SendReminderActivityJob($details))
                ->onConnection('database')
                ->delay(now()->addMinutes($terkirim * 5));
            $terkirim++;
        }


        return Command::SUCCESS;
    }

}
