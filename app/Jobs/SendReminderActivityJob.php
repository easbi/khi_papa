<?php

namespace App\Jobs;

use App\Jobs\Concerns\RemGlobalWa;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SendReminderActivityJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use RemGlobalWa;

    public $details;
    public $timeout = 20;
    public $tries = 10;
    public $backoff = [10, 30, 60]; // dalam detik

    /**
     * Create a new job instance.
     */
    public function __construct($details)
    {
        $this->details = $details;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (! $this->klaimSlotWa()) {
            return;
        }

        $token = env('API_WA_TOKEN');
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://api.fonnte.com/send',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => array(
                'target' => (string) ($this->details['no_hp'] ?? ''),
                'message' => (string) ($this->details['message'] ?? ''),
                'countryCode' => '62',
            ),
            CURLOPT_HTTPHEADER => array(
                'Authorization: ' . $token,
            ),
        ));

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            Log::error('Curl error: ' . curl_error($curl));
        } else {
            Log::info('Response from API: ' . $response);

            $decoded = is_string($response) ? json_decode($response, true) : null;
            if (is_array($decoded) && (($decoded['status'] ?? false) === false)) {
                Log::warning('Fonnte API returned failed status', [
                    'target' => $this->details['no_hp'] ?? null,
                    'reason' => $decoded['reason'] ?? ($decoded['detail'] ?? 'Unknown reason'),
                    'response' => $decoded,
                ]);
            }
        }

        curl_close($curl);
    }
}
