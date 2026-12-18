<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Pusher\Pusher;

class SupportChatController extends Controller
{
    //
    public function isAdmin(User $user): bool
    {
        return in_array(
            $user->role,
            ['wrm', 'aa'],
            true
        );
    }

    public function pusher(): Pusher
    {
        return new Pusher(
            config('support-chat.key'),
            config('support-chat.secret'),
            config('support-chat.app_id'),
            [
                'cluster' => config('support-chat.cluster'),
                'useTLS' => true,
                'timeout' => 3,
            ]
        );
    }
    public function authorizeOwner(
        Request $request,
        int $owner
    ): User {
        $user = $request->user();
        abort_unless(
            $this->isAdmin($user)
            || (
                in_array(
                    $user->role,
                    ['pengajar', 'role'],
                    true
                )
                && (int) $user->id === $owner
            ),
            403,
            'Kamu Tidak Memiliki akses di percakapan Ini'
        );
        return User::query()
            ->where('role', ['pengajar', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed'])
            ->findOrFail($owner);
    }
    public function inbox(Request $request)
    {
        abort_unless(
            $this->isAdmin($request->user()),
            403
        );
        $conversations = DB::table('support_messages as m')
            ->join(
                'users as u',
                'u.id',
                '=',
                'm.owner_id'
            )
            ->whereIn('u.role', ['pengajar', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed'])

            ->whereNull('u.deleted_at')

            ->select(
                'u.id',
                'u.name',
                'u.role'
            )

            ->selectRaw('MAX(m.id) as last_id')

            ->groupBy(
                'u.id',
                'u.name',
                'u.role'
            )

            ->orderByDesc('last_id')

            ->get();

        return response()->json($conversations)
            ->header('Cache-Control', 'private, no-store');
    }
    public function messages
    (
        Request $request,
        int $owner
    ) {
        $this->authorizeOwner($request, $owner);
        $messages = DB::table('support_messages as m')

            ->leftJoin(
                'users as u',
                'u.id',
                '=',
                'm.sender_id'
            )

            ->where('m.owner_id', $owner)

            ->select(
                'm.id',
                'm.sender_id',
                'm.message',
                'm.created_at',
                'u.name as sender_name'
            )

            ->orderByDesc('m.id')

            ->limit(100)

            ->get()

            ->reverse()

            ->values()

            ->map(function ($message) use ($request) {

                return [
                    'id' => $message->id,

                    'message' => $message->message,

                    'sender_name' =>
                        $message->sender_name ?? 'Pengguna',

                    'mine' =>
                        (int) $message->sender_id
                        === (int) $request->user()->id,

                    'time' => Carbon::parse(
                        $message->created_at
                    )->timezone('Asia/Jakarta')
                        ->format('d/m H:i'),
                ];

            });

        return response()->json($messages)
            ->header('Cache-Control', 'private, no-store');
    }
    public function store(
        Request $request,
        int $owner
    ) {

        $this->authorizeOwner($request, $owner);

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $messageId = DB::table('support_messages')
            ->insertGetId([

                'owner_id' => $owner,

                'sender_id' => $request->user()->id,

                'message' => trim($validated['message']),

                'created_at' => now(),

                'updated_at' => now(),

            ]);

        // Pesan sudah tersimpan.
        // Kirim sinyal realtime ke admin dan pemilik chat.

        try {

            $this->pusher()->trigger(

                [
                    'private-support-admin',
                    'private-support-user-' . $owner,
                ],

                'support.changed',

                [
                    'updated' => true,
                ]

            );

        } catch (\Throwable $error) {

            // Pesan tetap tersimpan apabila Pusher bermasalah.

            report($error);

        }

        return response()->json([

            'success' => true,

            'id' => $messageId,

        ], 201);
    }

    // ============================
    // PRIVATE CHANNEL AUTHORIZATION
    // ============================

    public function authorizeChannel(Request $request)
    {
        $validated = $request->validate([

            'socket_id' => [
                'required',
                'string',
                'max:100',
                'regex:/^\d+\.\d+$/',
            ],

            'channel_name' => 'required|string|max:200',

        ]);

        $user = $request->user();

        $allowedChannel = $this->isAdmin($user)

            ? 'private-support-admin'

            : 'private-support-user-' . $user->id;

        abort_unless(

            in_array(
                $user->role,
                ['wrm', 'aa', 'pengajar', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed'],
                true
            )

            && $validated['channel_name'] === $allowedChannel,

            403

        );

        return response(

            $this->pusher()->authorizeChannel(
                $validated['channel_name'],
                $validated['socket_id']
            ),

            200,

            ['Content-Type' => 'application/json']

        );
    }
}

