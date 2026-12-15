<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Throwable;

class GuestSupportChatController extends Controller
{
    // Ambil percakapan berdasarkan session pengunjung
    private function guestConversation(Request $request)
    {
        return DB::table('guest_support_conversations')
            ->where('id', $request->session()->get('guest_chat_id'))
            ->first();
    }

    // Ambil pesan
    private function readMessages(string $id)
    {
        return DB::table('guest_support_messages')
            ->where('conversation_id', $id)
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values()
            ->map(fn($message) => [
                'id' => $message->id,
                'sender_type' => $message->sender_type,
                'sender_name' => $message->sender_name,
                'message' => $message->message,
                'time' => Carbon::parse($message->created_at)
                    ->timezone('Asia/Jakarta')
                    ->format('H:i'),
            ]);
    }

    // Halaman chat pengunjung
    public function state(Request $request)
    {
        $conversation = $this->guestConversation($request);

        return response()->json([
            'conversation' => $conversation?->id,
            'messages' => $conversation
                ? $this->readMessages($conversation->id)
                : [],
        ]);
    }

    // Mulai percakapan sebelum login
    public function start(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'message' => 'required|string|max:2000',
        ]);

        abort_if(
            $this->guestConversation($request),
            409,
            'Percakapan sudah tersedia.'
        );

        $id = (string) Str::uuid();

        DB::transaction(function () use ($validated, $id) {
            DB::table('guest_support_conversations')->insert([
                'id' => $id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('guest_support_messages')->insert([
                'conversation_id' => $id,
                'sender_type' => 'guest',
                'sender_name' => $validated['name'],
                'message' => $validated['message'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $request->session()->put('guest_chat_id', $id);

        $this->notify($id);

        return response()->json([
            'conversation' => $id,
        ], 201);
    }

    // Pengunjung mengirim pesan lanjutan
    public function guestSend(Request $request)
    {
        $conversation = $this->guestConversation($request);

        abort_unless($conversation, 404);

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $this->saveMessage(
            $conversation->id,
            'guest',
            $conversation->name,
            $validated['message']
        );

        return response()->json(['success' => true]);
    }

    // Inbox WRM dan AA
    public function inbox()
    {
        return response()->json(
            DB::table('guest_support_conversations')
                ->orderByDesc('updated_at')
                ->get(['id', 'name', 'email'])
        );
    }

    public function adminMessages(string $conversation)
    {
        abort_unless(
            DB::table('guest_support_conversations')
                ->where('id', $conversation)
                ->exists(),
            404
        );

        return response()->json(
            $this->readMessages($conversation)
        );
    }

    // Balasan WRM dan AA
    public function adminSend(
        Request $request,
        string $conversation
    ) {
        abort_unless(
            DB::table('guest_support_conversations')
                ->where('id', $conversation)
                ->exists(),
            404
        );

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $this->saveMessage(
            $conversation,
            'admin',
            $request->user()->name,
            $validated['message'],
            $request->user()->id
        );

        return response()->json(['success' => true]);
    }

    // Simpan pesan
    private function saveMessage(
        string $id,
        string $type,
        string $name,
        string $message,
        ?int $adminId = null
    ): void {
        DB::transaction(function () use ($id, $type, $name, $message, $adminId) {
            DB::table('guest_support_messages')->insert([
                'conversation_id' => $id,
                'sender_type' => $type,
                'sender_name' => $name,
                'admin_id' => $adminId,
                'message' => $message,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('guest_support_conversations')
                ->where('id', $id)
                ->update(['updated_at' => now()]);
        });

        $this->notify($id);
    }

    // Kirim sinyal WebSocket tanpa isi pesan
    private function notify(string $id): void
    {
        try {
            Broadcast::connection('pusher')
                ->getPusher()
                ->trigger(
                    [
                        'private-guest-support.admin',
                        'private-guest-support.' . $id,
                    ],
                    'message-created',
                    ['refresh' => true]
                );
        } catch (Throwable $error) {
            report($error);
        }
    }

    // Authorization channel pengunjung
    public function authGuest(Request $request)
    {
        $conversation = $this->guestConversation($request);

        abort_unless($conversation, 403);

        return $this->signChannel(
            $request,
            'private-guest-support.' . $conversation->id
        );
    }

    // Authorization channel WRM dan AA
    public function authAdmin(Request $request)
    {
        return $this->signChannel(
            $request,
            'private-guest-support.admin'
        );
    }

    private function signChannel(
        Request $request,
        string $allowedChannel
    ) {
        $validated = $request->validate([
            'channel_name' => 'required|string|max:200',
            'socket_id' => [
                'required',
                'regex:/^\d+\.\d+$/',
            ],
        ]);

        abort_unless(
            $validated['channel_name'] === $allowedChannel,
            403
        );

        $authorization = Broadcast::connection('pusher')
            ->getPusher()
            ->authorizeChannel(
                $allowedChannel,
                $validated['socket_id']
            );

        return response($authorization, 200)
            ->header('Content-Type', 'application/json');
    }
}