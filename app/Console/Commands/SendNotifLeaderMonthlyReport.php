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

        dispatch(new SendMonthlyNotiftoLeaderJob($details));

        // Awal Januari: laporan tahunan tahun lalu sebagai pesan
        // terpisah di hari kirim yang sama, sesudah laporan bulanan
        // Desember, supaya jelas dan tidak dobel.
        if ($hariKirim->month === 1) {
            $tahunLalu = $hariKirim->copy()->subYear();
            dispatch(new SendMonthlyNotiftoLeaderJob([
                'message' => $this->pesanTahunan($tahunLalu->year),
                'no_hp' => $supervisorPhone,
            ]));
            $this->info('Annual KHI report queued successfully');
        }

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
        $semua = [];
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
            $semua[] = [
                'nama' => $employee->fullname ?? $employee->name ?? $employee->nip,
                'persentase' => $persentase,
            ];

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

        usort($semua, function($a, $b) {
            return $b['persentase'] <=> $a['persentase'];
        });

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
            'semua' => $semua,
            'rata_rata' => $rataRata,
            'actual_working_days' => $actualWorkingDays
        ];
    }


    private function getWorkingDaysRange($start, $end)
    {
        $cursor = Carbon::parse($start);
        $akhir = Carbon::parse($end);
        $workingDays = 0;
        while ($cursor->lte($akhir)) {
            if (! \App\Helpers\HariLibur::apakahLibur($cursor)) {
                $workingDays++;
            }
            $cursor->addDay();
        }
        return $workingDays;
    }

    private function getKHIStatsRange($startDate, $endDate, $workingDays)
    {
        $employees = User::whereNotIn('id', [2, 12, 26, 28, 29, 30])->get();
        $totalEmployees = $employees->count();
        $rajin = 0; $kurang = 0; $kurangRajin = []; $semua = []; $totalPersentase = 0;
        foreach ($employees as $employee) {
            $inputDays = DB::table('daily_activity')
                ->where('nip', $employee->nip)
                ->whereBetween('tgl', [$startDate, $endDate])
                ->distinct()
                ->count(DB::raw('DATE(tgl)'));
            $persentase = $workingDays > 0 ? round(($inputDays / $workingDays) * 100, 1) : 0;
            $totalPersentase += $persentase;
            $nama = $employee->fullname ?? $employee->name ?? $employee->nip;
            $semua[] = ['nama' => $nama, 'persentase' => $persentase];
            if ($persentase >= 80) { $rajin++; } else {
                $kurang++;
                $kurangRajin[] = ['nama' => $nama, 'persentase' => $persentase];
            }
        }
        usort($semua, function($a, $b) { return $b['persentase'] <=> $a['persentase']; });
        usort($kurangRajin, function($a, $b) { return $a['persentase'] <=> $b['persentase']; });
        return [
            'total_employees' => $totalEmployees,
            'rajin' => $rajin,
            'kurang' => $kurang,
            'kurang_rajin' => $kurangRajin,
            'semua' => $semua,
            'rata_rata' => $totalEmployees > 0 ? round($totalPersentase / $totalEmployees, 1) : 0,
            'actual_working_days' => $workingDays,
        ];
    }

    private function pesanTahunan($tahun)
    {
        $start = "{$tahun}-01-01";
        $end = "{$tahun}-12-31";
        $stats = $this->getKHIStatsRange($start, $end, $this->getWorkingDaysRange($start, $end));

        $tren = [];
        for ($q = 1; $q <= 4; $q++) {
            $awal = Carbon::create($tahun, ($q - 1) * 3 + 1, 1);
            $akhir = $awal->copy()->addMonths(2)->endOfMonth();
            $qStats = $this->getKHIStatsRange(
                $awal->format('Y-m-d'),
                $akhir->format('Y-m-d'),
                $this->getWorkingDaysRange($awal->format('Y-m-d'), $akhir->format('Y-m-d'))
            );
            $tren[] = "Triwulan {$q}: {$qStats['rata_rata']}%";
        }

        $teratas = array_slice($stats['semua'], 0, 3);
        $namaTeratas = collect($teratas)
            ->map(function($p) { return "{$p['nama']} ({$p['persentase']}%)"; })
            ->implode(', ');

        $message = "Assalamu'alaikum warahmatullahi wabarakatuh.\n"
            . "Selamat siang, Bapak Kepala.\n\n"
            . "Mohon izin menyampaikan laporan tahunan monitoring pengisian KHI periode *{$tahun}*.\n\n"
            . "Total hari kerja: {$stats['actual_working_days']} hari\n"
            . "Total pegawai: {$stats['total_employees']} orang\n"
            . "Mengisi minimal 80%: {$stats['rajin']} orang\n"
            . "Di bawah 80%: {$stats['kurang']} orang\n"
            . "Rata-rata keaktifan setahun: *{$stats['rata_rata']}%*\n\n"
            . "*Tren rata-rata per triwulan:*\n"
            . implode("\n", $tren) . "\n\n"
            . "*Pegawai paling rajin:* {$namaTeratas}\n\n";

        if (!empty($stats['kurang_rajin'])) {
            $message .= "*Pegawai yang perlu pendampingan:*\n";
            foreach ($stats['kurang_rajin'] as $pegawai) {
                $message .= "• {$pegawai['nama']} — {$pegawai['persentase']}%\n";
            }
            $message .= "\n";
        } else {
            $message .= "Seluruh pegawai mencapai minimal 80% pengisian sepanjang tahun ini.\n\n";
        }

        $message .= "Monitoring lengkap: https://sipalink.id/khi/act/monitoring\n\n"
            . "Demikian kami sampaikan, terima kasih.\n"
            . "— Sistem KHI BPS Kota Padang Panjang";

        return $message;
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
