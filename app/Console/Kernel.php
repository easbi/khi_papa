<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        \App\Console\Commands\SendActivityReminders::class,
        \App\Console\Commands\SendNotifLeaderMonthlyReport::class,
        \App\Console\Commands\DispatchMessages::class,
        \App\Console\Commands\SendBirthdayReminders::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Kirim reminder ulang tahun setiap hari pukul 00:20
        $schedule->command('app:send-birthday-reminders --no-interaction')
            ->dailyAt('00:20')
            ->appendOutputTo(storage_path('logs/send-birthday-reminders.log'));

        // Laporan bulanan pimpinan: tanggal 2 pukul 14:00, digeser ke
        // hari kerja berikutnya bila tanggal 2 libur/akhir pekan.
        // Command-nya sendiri yang memutuskan hari kirimnya, jadi
        // scheduler menjalankannya tiap hari pukul 14:00.
        $schedule->command('send-notif-leader-monthly-report --no-interaction')
            ->dailyAt('14:00')
            ->appendOutputTo(storage_path('logs/send-notif-leader-monthly-report.log'));

        // Pengingat belum isi tiap hari kerja pukul 13:00. Pesan
        // diantrekan dengan jeda 5 menit antar pegawai (pesan
        // pertama langsung), jadi 26 pegawai selesai sekitar
        // 15:05, jauh sebelum jam pulang.
        $schedule->command('app:dispatch-messages --no-interaction')
            ->weekdays()
            ->dailyAt('13:00')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/dispatch-messages.log'));

        // Worker antrean database: memproses job WA ber-delay
        // jeda 5 menit antar pesan. Koneksi disebut eksplisit
        // (database) supaya tetap bekerja walau .env masih sync.
        // Berhenti sendiri bila antrean kosong; job yang belum
        // waktunya tetap menunggu di tabel jobs.
        $schedule->command('queue:work database --stop-when-empty --tries=3 --no-interaction')
            ->everyMinute()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/queue-work.log'));

        // Kirim activity reminder setiap 10 menit
        $schedule->command('send-activity-reminders --no-interaction')
            ->everyTenMinutes()
            ->appendOutputTo(storage_path('logs/send-activity-reminders.log'));
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
