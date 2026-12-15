<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

class DailyReminder implements ShouldBeUnique
{
    use Dispatchable;

    public $details;
    public $timeout = 20;
    public $connection = 'sync'; // langsung dieksekusi, tidak masuk tabel jobs

    public function __construct(array $details)
    {
        $this->details = $details;
    }

    public function uniqueId(): string
    {
        return (string) ($this->details['no_hp'] ?? '');
    }

    public function handle(): void
    {
        $noHp     = $this->details['no_hp'] ?? '-';
        $fullname = $this->details['fullname'] ?? '-';
        $message  = $this->details['message'] ?? '';

        Log::info("📨 DailyReminder START untuk {$noHp} - {$fullname}");

        $token = env('API_WA_TOKEN');

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => 'https://api.fonnte.com/send',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => [
                'target'      => (string) $noHp,
                'message'     => (string) $message,
                'countryCode' => '62',
            ],
            CURLOPT_HTTPHEADER     => [
                'Authorization: ' . $token,
            ],
        ]);

        $response = curl_exec($curl);
        $error    = curl_error($curl);
        curl_close($curl);

        if ($error) {
            Log::error("❌ DailyReminder ERROR untuk {$noHp}: {$error}");
        } else {
            Log::info("✅ DailyReminder SELESAI untuk {$noHp} - Response: {$response}");

            $decoded = is_string($response) ? json_decode($response, true) : null;
            if (is_array($decoded) && (($decoded['status'] ?? false) === false)) {
                Log::warning("⚠️ DailyReminder FONNTE STATUS FALSE untuk {$noHp}", [
                    'reason'   => $decoded['reason'] ?? ($decoded['detail'] ?? 'Unknown reason'),
                    'response' => $decoded,
                ]);
            }
        }
    }
}
