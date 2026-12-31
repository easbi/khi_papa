<?php

namespace App\Helpers;

use DateTime;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DateHelper
{
    /**
     * Ambil data libur satu bulan.
     *
     * Sumber utama tabel lokal `holidays` (dikelola admin di Pengaturan
     * Admin, termasuk cuti bersama yang tidak ada di API). API lama
     * dayoffapi hanya cadangan bila bulan itu belum ada isinya sama
     * sekali di tabel lokal — API itu tidak memuat cuti bersama
     * (mis. 24 Des 2026) dan pengambilan dari server bisa gagal,
     * sehingga tanggal libur sempat dianggap belum isi saat rekap.
     */
    protected static function getApiHolidays($bulan, $tahun)
    {
        if (Schema::hasTable('holidays')) {
            $lokal = DB::table('holidays')
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->pluck('tanggal')
                ->map(fn ($tanggal) => ['tanggal' => Carbon::parse($tanggal)->format('Y-m-d')])
                ->all();

            if (! empty($lokal)) {
                return $lokal;
            }
        }

        $formattedMonth = str_pad($bulan, 2, '0', STR_PAD_LEFT);
        $apiUrl = "https://dayoffapi.vercel.app/api?month={$formattedMonth}&year={$tahun}";

        $response = @file_get_contents($apiUrl);
        if (!$response) return [];

        $data = json_decode($response, true);
        return is_array($data) ? $data : [];
    }

    // Mengambil semua tanggal libur (Senin - Jumat) dalam 1 bulan penuh
    public static function getWeekdayHolidaysFullMonth($bulan, $tahun)
    {
        return array_map(
            fn($holiday) => (new DateTime($holiday['tanggal']))->format('Y-m-d'),
            array_filter(self::getApiHolidays($bulan, $tahun), function ($holiday) use ($bulan, $tahun) {
                if (!isset($holiday['tanggal'])) return false;
                $date = new DateTime($holiday['tanggal']);
                return $date->format('N') <= 5 && $date->format('Y-m') === sprintf('%04d-%02d', $tahun, $bulan);
            })
        );
    }

    // Menghitung jumlah hari libur Senin-Jumat dalam 1 bulan
    public static function countWeekdayHolidaysFullMonth($bulan, $tahun)
    {
        return count(self::getWeekdayHolidaysFullMonth($bulan, $tahun));
    }

    // Mengambil tanggal libur (Senin - Jumat) dari awal bulan hingga hari ini
    public static function getWeekdayHolidaysUntilToday($bulan, $tahun)
    {
        $today = Carbon::today();
        return array_map(
            fn($holiday) => (new DateTime($holiday['tanggal']))->format('Y-m-d'),
            array_filter(self::getApiHolidays($bulan, $tahun), function ($holiday) use ($today) {
                if (!isset($holiday['tanggal'])) return false;
                $date = new Carbon($holiday['tanggal']);
                return $date->isWeekday() && $date->lessThanOrEqualTo($today);
            })
        );
    }

    // Menghitung jumlah hari libur (Senin - Jumat) sampai hari ini
    public static function countWeekdayHolidaysUntilToday($bulan, $tahun)
    {
        return count(self::getWeekdayHolidaysUntilToday($bulan, $tahun));
    }

    // Mengambil semua hari kerja dari awal bulan hingga hari ini yang bukan hari libur
    public static function getWorkingDaysWithoutHolidaysUntilToday($bulan = null, $tahun = null)
    {
        $today = Carbon::today();
        $currentMonth = $today->month;
        $currentYear = $today->year;

        if ($bulan === null || $tahun === null) {
            $bulan = $currentMonth;
            $tahun = $currentYear;
        }

        $holidayDates = self::getWeekdayHolidaysUntilToday($bulan, $tahun);

        $startDate = Carbon::create($tahun, $bulan, 1);
        $endDate = ($tahun == $currentYear && $bulan == $currentMonth)
            ? $today
            : Carbon::create($tahun, $bulan, 1)->endOfMonth();

        $workingDays = [];
        $date = $startDate->copy();

        while ($date->lessThanOrEqualTo($endDate)) {
            if ($date->isWeekday() && !in_array($date->format('Y-m-d'), $holidayDates)) {
                $workingDays[] = $date->format('Y-m-d');
            }
            $date->addDay();
        }

        return $workingDays;
    }

    // Di DateHelper.php tambahkan method ini:
    public static function getWorkingDaysWithoutHolidaysFullMonth($bulan, $tahun)
    {
        $holidayDates = self::getWeekdayHolidaysFullMonth($bulan, $tahun);
        $workingDays = [];
        $date = Carbon::create($tahun, $bulan)->startOfMonth();
        $endOfMonth = Carbon::create($tahun, $bulan)->endOfMonth();

        while ($date->lessThanOrEqualTo($endOfMonth)) {
            if ($date->isWeekday() && !in_array($date->format('Y-m-d'), $holidayDates)) {
                $workingDays[] = $date->format('Y-m-d');
            }
            $date->addDay();
        }

        return $workingDays;
    }
}
