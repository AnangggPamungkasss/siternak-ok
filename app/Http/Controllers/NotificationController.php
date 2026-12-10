<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use App\Models\Cow;
use App\Models\PregnancyRecord;
use App\Models\Regency;
use App\Models\User;
use App\Services\PregnancyStageNotificationOutbox;
use Carbon\Carbon;

/**
 * NotificationController
 * Menyediakan:
 * 1. Halaman khusus Menu "Konfirmasi 3 Tahap Kebuntingan" (/confirmations) — terpisah dari Dashboard agar rapi.
 * 2. Endpoint JSON polling notifikasi peramban ponsel & desktop (/notifications/poll).
 */
class NotificationController extends Controller
{
    /**
    * Halaman Khusus: Notifikasi & Konfirmasi 3 Tahap Kebuntingan (Auto-Lanjut 7 Hari)
     * Dapat diakses oleh Admin Provinsi, Admin Kabupaten/Kota (otomatis terfilter per kabupaten),
     * dan Inseminator (sapi tanggung jawabnya).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $isPureOperator = $user && $user->isOperator() && !$user->isAdmin();
        $isAdminKabupaten = $user && $user->isAdminKabupaten();

        // Jalankan auto-advance setelah masa respons tujuh hari
        $autoQuery = PregnancyRecord::whereNotIn('status', ['Melahirkan (Selesai)', 'Gagal/Keguguran']);
        if ($isPureOperator) {
            $autoQuery->where('operator_id', $user->id);
        } elseif ($isAdminKabupaten) {
            $autoQuery->whereHas('cow', fn($q) => $q->where('regency_id', $user->regency_id));
        }
        if ($user) {
            $outbox = app(PregnancyStageNotificationOutbox::class);
            $dueNotificationQuery = PregnancyRecord::with('cow')->dueForReminder();
            if ($isPureOperator) {
                $dueNotificationQuery->where('operator_id', $user->id);
            } elseif ($isAdminKabupaten) {
                $dueNotificationQuery->whereHas('cow', fn($q) => $q->where('regency_id', $user->regency_id));
            }
            foreach ($dueNotificationQuery->get() as $dueRecord) {
                $outbox->queueBrowser($dueRecord);
            }

            foreach ($autoQuery->get() as $rec) {
                $rec->checkAndAutoAdvance();
            }
        }

        $search      = $request->query('search');
        $stage       = $request->query('stage'); // '1', '2', '3'
        $regencyId   = $request->query('regency_id');
        $officerName = $request->query('officer_name');

        if ($isAdminKabupaten) {
            $regencyId = $user->regency_id;
        }

        $baseQuery = PregnancyRecord::with([
            'cow.farmer',
            'cow.regency',
            'cow.district',
            'cow.village',
        ])
            ->whereHas('cow')
            ->dueForReminder();

        if ($isPureOperator) {
            $baseQuery->where('operator_id', $user->id);
        } elseif ($isAdminKabupaten) {
            $baseQuery->whereHas('cow', fn($q) => $q->where('regency_id', $user->regency_id));
        } elseif ($regencyId) {
            $baseQuery->whereHas('cow', fn($q) => $q->where('regency_id', $regencyId));
        }

        if ($officerName && !$isPureOperator) {
            $baseQuery->where('officer_name', $officerName);
        }

        if ($search) {
            $baseQuery->whereHas('cow', function ($q) use ($search) {
                $q->where('cow_nik', 'LIKE', "%{$search}%")
                    ->orWhere('name', 'LIKE', "%{$search}%")
                    ->orWhereHas('farmer', function ($fq) use ($search) {
                        $fq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('nik', 'LIKE', "%{$search}%");
                    });
            });
        }

        // Hitung jumlah per tahap (sebelum filter tab stage)
        $allDue = (clone $baseQuery)->get();
        $totalAll = $allDue->count();
        $countStage1 = $allDue->filter(fn($rec) => $rec->reminder_stage_info['stage'] === 1)->count();
        $countStage2 = $allDue->filter(fn($rec) => $rec->reminder_stage_info['stage'] === 2)->count();
        $countStage3 = $allDue->filter(fn($rec) => $rec->reminder_stage_info['stage'] === 3)->count();

        // Filter tab stage
        $listQuery = clone $baseQuery;
        if ($stage === '1') {
            $listQuery->whereIn('status', ['Pasca IB', 'Estimasi 30 Hari']);
        } elseif ($stage === '2') {
            $listQuery->where('status', 'Bunting (PKB 90 Hari)');
        } elseif ($stage === '3') {
            $listQuery->whereIn('status', ['Siap Melahirkan (245 Hari)', 'Fase Melahirkan']);
        }

        $confirmationReminders = $listQuery
            ->orderBy('estimated_birth_date')
            ->paginate(12)
            ->withQueryString();

        $regencies = $isAdminKabupaten
            ? Regency::where('id', $user->regency_id)->get()
            : Regency::orderBy('name')->get();

        $officerQuery = DB::table('pregnancy_records')
            ->whereNotNull('officer_name')
            ->where('officer_name', '!=', '');
        if ($isAdminKabupaten) {
            $officerQuery->whereExists(function ($q) use ($user) {
                $q->select(DB::raw(1))
                    ->from('cows')
                    ->whereColumn('cows.id', 'pregnancy_records.cow_id')
                    ->where('cows.regency_id', $user->regency_id);
            });
        }
        $officers = $officerQuery->distinct()->orderBy('officer_name')->pluck('officer_name');
        $breeds = Cow::BREEDS;

        return view('confirmations.index', compact(
            'confirmationReminders',
            'totalAll',
            'countStage1',
            'countStage2',
            'countStage3',
            'regencies',
            'officers',
            'breeds',
            'search',
            'stage',
            'regencyId',
            'officerName'
        ));
    }

    public function poll(Request $request)
    {
        if (!Auth::check() || Auth::user()->isGuest()) {
            return response()->json([
                'authenticated' => false,
                'expired' => true,
            ]);
        }

        $user = Auth::user();
        $isPureOperator = $user->isOperator() && !$user->isAdmin();
        $isAdminKabupaten = $user->isAdminKabupaten();
        $newRecordId = $isPureOperator
            ? (int) session()->pull('operator_new_ib_record_id', 0)
            : 0;

        $now = now();
        $loginAtTimestamp = session('operator_login_at')
            ?? ($user->last_login_at ? $user->last_login_at->timestamp : $now->timestamp);
        $expiresAtTimestamp = session('operator_expires_at')
            ?? ($user->login_expires_at ? $user->login_expires_at->timestamp : ($loginAtTimestamp + (User::OPERATOR_SESSION_HOURS * 3600)));

        $remainingSeconds = $user->isOperator()
            ? max(0, min(User::OPERATOR_SESSION_HOURS * 3600, (int) ($expiresAtTimestamp - $now->timestamp)))
            : null;

        // Ambil daftar sapi yang masuk jendela notifikasi 3 tahap (Hari 90, 180, 270)
        $reminderQuery = PregnancyRecord::with([
            'cow.farmer',
            'cow.regency',
            'cow.district',
            'cow.village',
        ])
            ->whereHas('cow')
            ->dueForReminder();

        if ($isPureOperator) {
            $reminderQuery->where('operator_id', $user->id);
        }

        if ($isAdminKabupaten) {
            $reminderQuery->whereHas('cow', function ($q) use ($user) {
                $q->where('regency_id', $user->regency_id);
            });
        }

        $records = $reminderQuery->orderBy('estimated_birth_date')->get();

        // Sertakan rekam IB yang baru dibuat agar notifikasi langsung tampil,
        // termasuk jika tanggal IB mundur dan statusnya sudah maju otomatis.
        if ($newRecordId > 0 && !$records->contains('id', $newRecordId)) {
            $newRecord = PregnancyRecord::with([
                'cow.farmer',
                'cow.regency',
                'cow.district',
                'cow.village',
            ])
                ->where('operator_id', $user->id)
                ->find($newRecordId);

            if ($newRecord && $newRecord->cow) {
                $records->prepend($newRecord);
            }
        }

        $reminders = $records->map(function ($rec) use ($newRecordId, $user) {
            $cow = $rec->cow;
            $stageInfo = $rec->reminder_stage_info;
            $today = Carbon::today();
            $isDue = match ($stageInfo['stage']) {
                1 => $rec->day90_date && $rec->day90_date->lessThanOrEqualTo($today),
                2 => $rec->day180_date && $rec->day180_date->lessThanOrEqualTo($today),
                3 => $rec->status === 'Fase Melahirkan'
                    || ($rec->day270_date && $rec->day270_date->lessThanOrEqualTo($today))
                    || ($rec->estimated_birth_date && $rec->estimated_birth_date->lessThanOrEqualTo($today)),
                default => false,
            };

            $notificationEventId = null;
            if ($isDue && $rec->operator_id) {
                app(PregnancyStageNotificationOutbox::class)->queueBrowser($rec);

                if ((int) $rec->operator_id === (int) $user->id) {
                    $notificationEventId = DB::table('pregnancy_notification_deliveries')
                        ->where('pregnancy_record_id', $rec->id)
                        ->where('recipient_id', $user->id)
                        ->where('stage', $stageInfo['stage'])
                        ->where('channel', 'browser')
                        ->where('status', 'queued')
                        ->value('id');
                }
            }
            $villageName = $cow->village->name ?? '-';
            $districtName = $cow->district->name ?? '-';

            return [
                'id' => $rec->id,
                'cow_id' => $cow->id,
                'cow_nik' => $cow->cow_nik,
                'cow_name' => $cow->name ?? ('Sapi ' . $cow->cow_nik),
                'ib_ke' => $rec->ib_ke ?? 1,
                'breed' => $cow->breed ?? '-',
                'farmer_name' => $cow->farmer->name ?? '-',
                'location' => "{$villageName}, Kec. {$districtName}",
                'status' => $rec->status,
                'is_new' => $newRecordId > 0 && (int) $rec->id === $newRecordId,
                'stage' => $stageInfo['stage'],
                'is_due' => $isDue,
                'notification_event_id' => $notificationEventId,
                'milestone_label' => $stageInfo['label'],
                'target_date' => $stageInfo['target_date'] ? Carbon::parse($stageInfo['target_date'])->format('d M Y') : '-',
                'hpl_date' => $rec->estimated_birth_date ? $rec->estimated_birth_date->format('d M Y') : '-',
                'action_url' => route('confirmations.index'),
                'detail_url' => route('cows.show', $cow->id),
            ];
        })->values();

        $justLoggedIn = (bool) session()->pull('just_logged_in_notify', false);
        $pendingStageNotifications = DB::table('pregnancy_notification_deliveries')
            ->where('recipient_id', $user->id)
            ->where('channel', 'browser')
            ->where('status', 'queued')
            ->orderBy('queued_at')
            ->get(['id', 'pregnancy_record_id', 'stage', 'payload'])
            ->map(function ($delivery) {
                return [
                    'id' => $delivery->id,
                    'pregnancy_record_id' => $delivery->pregnancy_record_id,
                    'stage' => (int) $delivery->stage,
                    'payload' => json_decode($delivery->payload, true) ?: [],
                ];
            })
            ->values();

        return response()->json([
            'authenticated' => true,
            'just_logged_in' => $justLoggedIn,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->getRoleNames()->first(),
                'role_badge' => $user->getRoleBadgeText(),
            ],
            'session' => [
                'is_operator' => $user->isOperator(),
                'max_hours' => User::OPERATOR_SESSION_HOURS,
                'login_at_timestamp' => $loginAtTimestamp,
                'expires_at_timestamp' => $expiresAtTimestamp,
                'login_at_formatted' => Carbon::createFromTimestamp($loginAtTimestamp)->format('H:i'),
                'expires_at_formatted' => Carbon::createFromTimestamp($expiresAtTimestamp)->format('H:i'),
                'remaining_seconds' => $remainingSeconds,
            ],
            'reminders_count' => $reminders->count(),
            'reminders' => $reminders,
            'pending_stage_notifications' => $pendingStageNotifications,
        ]);
    }

    public function acknowledgeStageNotification(Request $request, int $deliveryId)
    {
        $user = Auth::user();
        $updated = DB::table('pregnancy_notification_deliveries')
            ->where('id', $deliveryId)
            ->where('recipient_id', $user->id)
            ->where('channel', 'browser')
            ->where('status', 'queued')
            ->update([
                'status' => 'delivered',
                'delivered_at' => now(),
                'attempts' => DB::raw('attempts + 1'),
                'updated_at' => now(),
            ]);

        return response()->json(['acknowledged' => $updated > 0], $updated > 0 ? 200 : 204);
    }

    public function syncCron(Request $request)
    {
        if (!Auth::check() || !Auth::user()->canOperate()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        Artisan::call('ternak:operator-session-cron');
        $cronOutput = trim(Artisan::output());

        $pollResponse = $this->poll($request)->getData(true);
        $pollResponse['cron_message'] = $cronOutput;

        return response()->json($pollResponse);
    }
}
