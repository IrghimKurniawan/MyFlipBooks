<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class DashboardNotificationService
{
    public function isStaffOrAdminRole(?string $role): bool
    {
        return in_array(strtolower(trim((string) $role)), ['wrm', 'aa', 'admin', 'superadmin'], true);
    }

    public function recordNewRegistration(User $newUser): void
    {
        if (!Schema::hasTable('dashboard_notifications')) {
            return;
        }

        $roleLower = strtolower(trim((string) ($newUser->role ?? 'murid')));
        if ($this->isStaffOrAdminRole($roleLower)) {
            return;
        }

        $roleLabel = $roleLower === 'pengajar' ? 'Pengajar' : 'Murid';
        $targetUrl = Route::has('wrm.users.index') ? route('wrm.users.index', [], false) : null;
        $dedupeKey = 'reg_user_' . $newUser->id;

        $this->upsertNotification([
            'recipient_id' => null,
            'recipient_role' => 'staff_group',
            'type' => 'new_registration',
            'title' => "Akun {$roleLabel} Baru Terdaftar",
            'body' => "{$newUser->name} ({$newUser->email}) baru saja mendaftar sebagai {$roleLabel}.",
            'target_url' => $targetUrl,
            'dedupe_key' => $dedupeKey,
            'created_at' => $newUser->created_at ?? now(),
        ]);
    }

    public function recordChatMessage(int $senderId, ?int $recipientId, string $messageText, ?Carbon $sentAt = null): void
    {
        if (!Schema::hasTable('dashboard_notifications') || !Schema::hasTable('users')) {
            return;
        }

        $sender = User::query()->find($senderId);
        if (!$sender) {
            return;
        }

        $senderRole = strtolower(trim((string) ($sender->role ?? '')));
        $excerpt = mb_strimwidth(trim($messageText), 0, 110, '...');
        $sentTime = $sentAt ?? now();
        $tsPart = $sentTime->format('YmdHis');

        // 1. Jika pengirim adalah Pengajar atau Murid -> kirim notif ke Admin / Staff (WRM & AA)
        if (in_array($senderRole, ['pengajar', 'murid'], true)) {
            $roleLabel = $senderRole === 'pengajar' ? 'Pengajar' : 'Murid';
            $this->upsertNotification([
                'recipient_id' => null,
                'recipient_role' => 'staff_group',
                'type' => 'chat_from_user',
                'title' => "Chat Baru dari {$roleLabel}: {$sender->name}",
                'body' => $excerpt !== '' ? $excerpt : 'Mengirim pesan baru.',
                'target_url' => null,
                'dedupe_key' => "chat_in_{$senderId}_" . ($recipientId ?? 0) . "_{$tsPart}_" . md5($excerpt),
                'created_at' => $sentTime,
            ]);
            return;
        }

        // 2. Jika pengirim adalah Admin / Staff (WRM / AA) -> kirim notif ke Pengajar / Murid penerima
        if ($this->isStaffOrAdminRole($senderRole) && $recipientId) {
            $targetUser = User::query()->find($recipientId);
            $targetRole = strtolower(trim((string) ($targetUser->role ?? '')));

            if (in_array($targetRole, ['pengajar', 'murid'], true)) {
                $staffLabel = strtoupper($senderRole) === 'WRM' ? 'Admin (WRM)' : 'Staff (AA)';
                $this->upsertNotification([
                    'recipient_id' => (int) $recipientId,
                    'recipient_role' => $targetRole,
                    'type' => 'chat_reply_from_staff',
                    'title' => "Balasan Chat dari {$staffLabel}: {$sender->name}",
                    'body' => $excerpt !== '' ? $excerpt : 'Membalas pesan bantuan Anda.',
                    'target_url' => null,
                    'dedupe_key' => "chat_reply_{$senderId}_{$recipientId}_{$tsPart}_" . md5($excerpt),
                    'created_at' => $sentTime,
                ]);
            }
        }
    }

    public function syncRecentEventsForUser(User $user): void
    {
        if (!Schema::hasTable('dashboard_notifications') || !Schema::hasTable('users')) {
            return;
        }

        $roleLower = strtolower(trim((string) ($user->role ?? '')));

        if ($this->isStaffOrAdminRole($roleLower)) {
            // Sinkronkan pendaftaran akun baru (7 hari terakhir)
            if (Schema::hasColumn('users', 'created_at')) {
                $recentUsers = User::query()
                    ->whereIn(DB::raw('LOWER(role)'), ['pengajar', 'murid'])
                    ->where('created_at', '>=', now()->subDays(7))
                    ->orderByDesc('id')
                    ->limit(15)
                    ->get();

                foreach ($recentUsers as $u) {
                    $this->recordNewRegistration($u);
                }
            }

            // Sinkronkan chat masuk dari pengajar/murid jika ada tabel chat
            $this->syncIncomingChatsToStaff();
        } elseif (in_array($roleLower, ['pengajar', 'murid'], true)) {
            // Sinkronkan balasan chat dari admin/staff untuk user ini jika ada tabel chat
            $this->syncStaffRepliesToUser((int) $user->id, $roleLower);
        }
    }

    public function getNotificationsForUser(User $user, int $limit = 12): Collection
    {
        if (!Schema::hasTable('dashboard_notifications')) {
            return collect();
        }

        $this->syncRecentEventsForUser($user);

        $roleLower = strtolower(trim((string) ($user->role ?? '')));

        $query = DB::table('dashboard_notifications');

        if ($this->isStaffOrAdminRole($roleLower)) {
            $query->where(function ($q) use ($user, $roleLower) {
                $q->where('recipient_role', 'staff_group')
                    ->orWhere('recipient_role', $roleLower)
                    ->orWhere('recipient_id', $user->id);
            })->whereIn('type', ['new_registration', 'chat_from_user']);
        } else {
            $query->where('type', 'chat_reply_from_staff')
                ->where(function ($q) use ($user) {
                    $q->where('recipient_id', $user->id)
                        ->orWhereNull('recipient_id');
                });
        }

        return $query
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                return (object) [
                    'id' => (int) $row->id,
                    'type' => (string) $row->type,
                    'title' => (string) $row->title,
                    'body' => (string) $row->body,
                    'target_url' => $row->target_url,
                    'is_unread' => empty($row->read_at),
                    'created_at' => !empty($row->created_at) ? Carbon::parse($row->created_at) : now(),
                ];
            });
    }

    public function markAsRead(User $user, int $notificationId): bool
    {
        if (!Schema::hasTable('dashboard_notifications')) {
            return false;
        }

        return DB::table('dashboard_notifications')
            ->where('id', $notificationId)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]) > 0;
    }

    public function markAllAsRead(User $user): int
    {
        if (!Schema::hasTable('dashboard_notifications')) {
            return 0;
        }

        $roleLower = strtolower(trim((string) ($user->role ?? '')));
        $query = DB::table('dashboard_notifications')->whereNull('read_at');

        if ($this->isStaffOrAdminRole($roleLower)) {
            $query->whereIn('type', ['new_registration', 'chat_from_user']);
        } else {
            $query->where('type', 'chat_reply_from_staff')
                ->where(function ($q) use ($user) {
                    $q->where('recipient_id', $user->id)
                        ->orWhereNull('recipient_id');
                });
        }

        return $query->update([
            'read_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function upsertNotification(array $payload): void
    {
        $dedupeKey = $payload['dedupe_key'] ?? null;
        if ($dedupeKey) {
            $exists = DB::table('dashboard_notifications')
                ->where('dedupe_key', $dedupeKey)
                ->exists();
            if ($exists) {
                return;
            }
        }

        $createdAt = $payload['created_at'] ?? now();
        $ts = $createdAt instanceof Carbon ? $createdAt : Carbon::parse($createdAt);

        DB::table('dashboard_notifications')->insert([
            'recipient_id' => $payload['recipient_id'] ?? null,
            'recipient_role' => $payload['recipient_role'] ?? null,
            'type' => $payload['type'],
            'title' => $payload['title'],
            'body' => $payload['body'],
            'target_url' => $payload['target_url'] ?? null,
            'dedupe_key' => $dedupeKey,
            'read_at' => null,
            'created_at' => $ts,
            'updated_at' => $ts,
        ]);
    }

    private function syncIncomingChatsToStaff(): void
    {
        $chatTable = collect(['chat_messages', 'messages', 'support_messages'])
            ->first(fn ($t) => Schema::hasTable($t));
        if (!$chatTable) {
            return;
        }

        $senderCol = Schema::hasColumn($chatTable, 'sender_id')
            ? 'sender_id'
            : (Schema::hasColumn($chatTable, 'user_id') ? 'user_id' : null);

        $bodyCol = Schema::hasColumn($chatTable, 'message')
            ? 'message'
            : (Schema::hasColumn($chatTable, 'body')
                ? 'body'
                : (Schema::hasColumn($chatTable, 'content') ? 'content' : null));

        if (!$senderCol || !$bodyCol) {
            return;
        }

        $recipientCol = Schema::hasColumn($chatTable, 'recipient_id')
            ? 'recipient_id'
            : (Schema::hasColumn($chatTable, 'receiver_id') ? 'receiver_id' : null);

        $rows = DB::table($chatTable . ' as m')
            ->join('users as s', 's.id', '=', "m.{$senderCol}")
            ->whereIn(DB::raw('LOWER(s.role)'), ['pengajar', 'murid'])
            ->orderByDesc('m.id')
            ->limit(15)
            ->select([
                'm.id',
                "m.{$senderCol} as sender_id",
                $recipientCol ? DB::raw("m.{$recipientCol} as recipient_id") : DB::raw('NULL as recipient_id'),
                DB::raw("m.{$bodyCol} as msg_text"),
                'm.created_at',
            ])
            ->get();

        foreach ($rows as $r) {
            $sentAt = !empty($r->created_at) ? Carbon::parse($r->created_at) : now();
            $this->recordChatMessage(
                (int) $r->sender_id,
                $r->recipient_id ? (int) $r->recipient_id : null,
                (string) ($r->msg_text ?? ''),
                $sentAt
            );
        }
    }

    private function syncStaffRepliesToUser(int $targetUserId, string $targetRole): void
    {
        $chatTable = collect(['chat_messages', 'messages', 'support_messages'])
            ->first(fn ($t) => Schema::hasTable($t));
        if (!$chatTable) {
            return;
        }

        $senderCol = Schema::hasColumn($chatTable, 'se nder_id')
            ? 'sender_id'
            : (Schema::hasColumn($chatTable, 'user_id') ? 'user_id' : null);

        $recipientCol = Schema::hasColumn($chatTable, 'recipient_id')
            ? 'recipient_id'
            : (Schema::hasColumn($chatTable, 'receiver_id') ? 'receiver_id' : null);

        $bodyCol = Schema::hasColumn($chatTable, 'message')
            ? 'message'
            : (Schema::hasColumn($chatTable, 'body')
                ? 'body'
                : (Schema::hasColumn($chatTable, 'content') ? 'content' : null));

        if (!$senderCol || !$recipientCol || !$bodyCol) {
            return;
        }

        $rows = DB::table($chatTable . ' as m')
            ->join('users as s', 's.id', '=', "m.{$senderCol}")
            ->whereIn(DB::raw('LOWER(s.role)'), ['wrm', 'aa', 'admin'])
            ->where("m.{$recipientCol}", $targetUserId)
            ->orderByDesc('m.id')
            ->limit(15)
            ->select([
                'm.id',
                "m.{$senderCol} as sender_id",
                "m.{$recipientCol} as recipient_id",
                DB::raw("m.{$bodyCol} as msg_text"),
                'm.created_at',
            ])
            ->get();

        foreach ($rows as $r) {
            $sentAt = !empty($r->created_at) ? Carbon::parse($r->created_at) : now();
            $this->recordChatMessage(
                (int) $r->sender_id,
                (int) $r->recipient_id,
                (string) ($r->msg_text ?? ''),
                $sentAt
            );
        }
    }
}
