<?php

namespace App\Jobs;

use App\Jobs\Concerns\RemGlobalWa;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;
use DB;

class SendBirthdayReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use RemGlobalWa;

    public $tries = 10;
    public $details;
    public $timeout = 20; //0,33 minutes to time out for n clients

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(array $details)
    {
        $this->details = $details;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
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
                Log::warning('Fonnte API returned failed status on birthday reminder', [
                    'target' => $this->details['no_hp'] ?? null,
                    'reason' => $decoded['reason'] ?? ($decoded['detail'] ?? 'Unknown reason'),
                    'response' => $decoded,
                ]);
            }
        }

        curl_close($curl);
    }

    /**
     * Handle a job failure.
     *
     * @param Throwable $exception
     * @return void
     */
    public function failed(Throwable $exception)
    {
        // Handle the failure logic, log it for further review
        Log::error('SendBirthdayReminderJob failed for ' . $this->details['no_hp'] . ': ' . $exception->getMessage());
    }
}
