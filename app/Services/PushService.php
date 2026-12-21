<?php

namespace App\Services;

use App\Models\PushLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushService
{
    /**
     * Deliver a notification to the user's devices.
     *
     * The default driver writes to push_log so the whole feature is testable on
     * a local machine with no Firebase account. With FCM_SERVER_KEY set and
     * FELOOSY_PUSH_DRIVER=fcm the same call goes to Firebase Cloud Messaging.
     */
    public function send(User $user, string $title, string $body, array $data = []): PushLog
    {
        $driver = (string) config('feloosy.push_driver', 'log');
        $status = 'sent';
        $error = null;

        if ($driver === 'fcm') {
            $key = (string) config('feloosy.fcm_server_key');
            $tokens = $user->pushDevices()->pluck('token')->all();

            if ($key === '' || $tokens === []) {
                $status = 'skipped';
                $error = $key === '' ? 'FCM server key is not configured.' : 'No registered devices.';
            } else {
                try {
                    $response = Http::withHeaders(['Authorization' => 'key='.$key])
                        ->timeout(10)
                        ->post((string) config('feloosy.fcm_endpoint'), [
                            'registration_ids' => $tokens,
                            'notification' => ['title' => $title, 'body' => $body],
                            'data' => $data,
                        ]);

                    if (! $response->successful()) {
                        $status = 'failed';
                        $error = 'FCM responded with '.$response->status();
                    }
                } catch (\Throwable $e) {
                    $status = 'failed';
                    $error = $e->getMessage();
                    Log::warning('FCM push failed', ['error' => $error]);
                }
            }
        }

        return PushLog::create([
            'user_id' => $user->id,
            'driver' => $driver,
            'title' => mb_substr($title, 0, 160),
            'body' => $body,
            'data' => $data,
            'status' => $status,
            'error' => $error,
            'sent_at' => now(),
        ]);
    }
}
