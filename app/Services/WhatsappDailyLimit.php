<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class WhatsappDailyLimit
{
    public function reserve(string $normalizedPhone): bool
    {
        $phone = hash('sha256', $normalizedPhone);
        $today = now('Asia/Makassar')->toDateString();
        $limits = DB::table('whatsapp_daily_limits');

        // Reserve before the HTTP request, even if the gateway later times out.
        return $limits->insertOrIgnore(['phone_hash' => $phone, 'last_attempt' => $today])
            || $limits->where('phone_hash', $phone)->where('last_attempt', '<', $today)
                ->update(['last_attempt' => $today]);
    }
}
