<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\SendMonthlyNotiftoLeaderJob;
use App\Helpers\DateHelper;
use App\Models\User;
use App\Models\Activity;
use Carbon\Carbon;
use DB;

class SendNotifLeaderMonthlyReport extends Command
{
    protected $signature = 'send-notif-leader-monthly-report';
    protected $description = 'Send monthly KHI activity report to supervisor';

    public function handle()
    {
        // Laporan dikirim tanggal 2 pukul 14:00. Bila tanggal 2 libur
        // atau akhir pekan, digeser ke hari kerja pertama sesudahnya
        // supaya laporan bulan itu tidak hilang. Command ini dijalankan
        // scheduler tiap hari, tetapi hanya mengirim tepat pada hari
        // kirim tersebut, jadi tidak dobel.
        $hariKirim = Carbon::today()->startOfMonth()->addDay();
        while (\App\Helpers\HariLibur::apakahLibur($hariKirim)) {
            $hariKirim->addDay();
        }
        if (! Carbon::today()->isSameDay($hariKirim)) {
            $this->info('Bukan hari kirim laporan bulanan pimpinan ('.$hariKirim->format('Y-m-d').').');
            return Command::SUCCESS;
        }
        $lastMonth = $hariKirim->copy()->subMonth();
        $monthName = $lastMonth->translatedFormat('F Y');
        $startDate = $lastMonth->startOfMonth()->format('Y-m-d');
        $endDate = $lastMonth->endOfMonth()->format('Y-m-d');
        $workingDays = $this->getWorkingDays($lastMonth);

        // Ambil nomor HP pimpinan dari tabel users id = 1 atau 2
        $supervisor = User::find(2);
        $supervisorPhone = $supervisor ? $supervisor->no_hp : env('SUPERVISOR_PHONE', '6285265513571');

        // Hitung statistik KHI
        $stats = $this->getKHIStats($startDate, $endDate, $workingDays);

        // Perbandingan rata-rata dengan bulan sebelumnya.
        $prevMonth = $lastMonth->copy()->subMonth();
        $prevStats = $this->getKHIStats(
            $prevMonth->copy()->startOfMonth()->format('Y-m-d'),
            $prevMonth->copy()->endOfMonth()->format('Y-m-d'),
            $this->getWorkingDays($prevMonth)
        );
        $selisih = round($stats['rata_rata'] - $prevStats['rata_rata'], 1);
        if ($selisih > 0) {
            $perbandingan = "Rata-rata keaktifan naik {$selisih} poin dari bulan sebelumnya ({$prevStats['rata_rata']}%).";
        } elseif ($selisih < 0) {
            $turun = abs($selisih);
            $perbandingan = "Rata-rata keaktifan turun {$turun} poin dari bulan sebelumnya ({$prevStats['rata_rata']}%).";
        } else {
            $perbandingan = "Rata-rata keaktifan sama dengan bulan sebelumnya ({$prevStats['rata_rata']}%).";
        }

        $message = "Assalamu'alaikum warahmatullahi wabarakatuh.\n"
            . "Selamat siang, Bapak Kepala.\n\n"
            . "Mohon izin menyampaikan laporan monitoring pengisian KHI periode *{$monthName}*.\n\n"
            . "Hari kerja: {$stats['actual_working_days']} hari\n"
            . "Total pegawai: {$stats['total_employees']} orang\n"
            . "Mengisi minimal 80%: {$stats['rajin']} orang\n"
            . "Di bawah 80%: {$stats['kurang']} orang\n"
            . "Rata-rata keaktifan: *{$stats['rata_rata']}%*\n"
            . "{$perbandingan}\n\n";

        if (!empty($stats['kurang_rajin'])) {
            $message .= "*Pegawai yang perlu pendampingan:*\n";
            foreach ($stats['kurang_rajin'] as $pegawai) {
                $message .= "• {$pegawai['nama']} — {$pegawai['persentase']}%\n";
            }
            $message .= "\n";
        } else {
            $message .= "Seluruh pegawai mencapai minimal 80% pengisian pada periode ini.\n\n";
        }

        $message .= "Monitoring lengkap: https://sipalink.id/khi/act/monitoring\n\n"
            . "Demikian kami sampaikan, terima kasih.\n"
            . "— Sistem KHI BPS Kota Padang Panjang";

        $details = [
            'message' => $message,
            'no_hp' => $supervisorPhone,
        ];

        dispatch(new SendMonthlyNotiftoLeaderJob($details))->onConnection('database');


        $this->info('Monthly KHI report queued successfully');
        return Command::SUCCESS;
    }

    private function getKHIStats($startDate, $endDate, $workingDays)
    {
        $bulan = Carbon::parse($startDate)->month;
        $tahun = Carbon::parse($startDate)->year;

        // Ambil semua pegawai kecuali id tertentu
        $employees = User::whereNotIn('id', [2, 12, 26, 28, 29, 30])->get();
        $totalEmployees = $employees->count();

        $rajin = 0;
        $kurang = 0;
        $kurangRajin = [];
        $totalPersentase = 0;

        // Pakai hari kerja yang sudah dihitung
        $actualWorkingDays = $workingDays;

        foreach ($employees as $employee) {
            // Hitung jumlah hari unik yang diisi pegawai
            $inputDays = DB::table('daily_activity')
                ->where('nip', $employee->nip)
                ->whereMonth('tgl', $bulan)
                ->whereYear('tgl', $tahun)
                ->distinct()
                ->count(DB::raw('DATE(tgl)'));

            $persentase = $actualWorkingDays > 0 ? round(($inputDays / $actualWorkingDays) * 100, 1) : 0;
            $totalPersentase += $persentase;

            if ($persentase >= 80) {
                $rajin++;
            } else {
                $kurang++;
                $kurangRajin[] = [
                    'nama' => $employee->fullname ?? $employee->name ?? $employee->nip,
                    'nip' => $employee->nip,
                    'persentase' => $persentase,
                    'hari_isi' => $inputDays,
                    'hari_kerja' => $actualWorkingDays
                ];
            }
        }

        // Urutkan yang kurang rajin berdasarkan persentase terendah
        usort($kurangRajin, function($a, $b) {
            return $a['persentase'] <=> $b['persentase'];
        });

        $rataRata = $totalEmployees > 0 ? round($totalPersentase / $totalEmployees, 1) : 0;

        return [
            'total_employees' => $totalEmployees,
            'rajin' => $rajin,
            'kurang' => $kurang,
            'kurang_rajin' => $kurangRajin,
            'rata_rata' => $rataRata,
            'actual_working_days' => $actualWorkingDays
        ];
    }


    private function getWorkingDays($month)
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $workingDays = 0;

        while ($start->lte($end)) {
            // Skip Sabtu/Minggu dan hari libur terdaftar di Pengaturan
            // Admin, supaya persentase tidak dihukum hari libur.
            if (! \App\Helpers\HariLibur::apakahLibur($start)) {
                $workingDays++;
            }
            $start->addDay();
        }

        return $workingDays;
    }
}
