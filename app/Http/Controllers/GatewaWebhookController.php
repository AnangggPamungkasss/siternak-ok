<?php

namespace App\Http\Controllers;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class GatewaWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.whatsapp.webhook_token');
        $token = $request->query('token');
        if (! $secret || ! is_string($token) || ! hash_equals($secret, $token)) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $payload = $request->json()->all();
        $event = $payload['event'] ?? null;
        $data = $payload['data'] ?? $payload['payload'] ?? null;
        if (! is_string($event) || ! is_array($data)) {
            return response()->json(['status' => 'invalid'], 422);
        }

        $incoming = in_array($event, ['messages.upsert', 'message'], true);
        if (! $incoming && ! in_array($event, ['message.sent', 'message.failed', 'message.ack'], true)) {
            return response()->json(['status' => 'ignored']);
        }

        $validator = Validator::make([
            'device_id' => $payload['device_id'] ?? null,
            'message_id' => $data['id'] ?? $data['message_id'] ?? null,
            'remote_jid' => $data['remoteJid'] ?? $data['from'] ?? null,
            'client_msg_id' => $data['clientMsgId'] ?? null,
            'push_name' => $data['pushName'] ?? $data['from_name'] ?? null,
            'body' => $data['message']['conversation'] ?? $data['message']['extendedTextMessage']['text'] ?? $data['body'] ?? $data['text'] ?? null,
            'status' => $data['status'] ?? null,
            'ack' => $data['ack'] ?? null,
            'error' => $data['error'] ?? null,
        ], [
            'device_id' => 'required|string|max:255',
            'message_id' => 'required|string|max:255',
            'remote_jid' => 'required|string|max:255',
            'client_msg_id' => 'nullable|string|max:255',
            'push_name' => 'nullable|string|max:255',
            'body' => 'nullable|string',
            'status' => 'nullable|string|max:255',
            'ack' => ($event === 'message.ack' ? 'required' : 'nullable').'|integer|between:1,4',
            'error' => 'nullable|string|max:10000',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $row = $validator->validated();
        if ($incoming && (filter_var($data['fromMe'] ?? $data['is_from_me'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || $row['remote_jid'] === 'status@broadcast')) {
            return response()->json(['status' => 'ignored']);
        }

        // Each ACK level represents a separate delivery milestone.
        $key = [$row['device_id'], $incoming ? 'message' : $event, $row['remote_jid'], $row['message_id'], (int) $row['ack']];
        try {
            DB::table('gatewa_events')->insert($row + [
                'event' => $event,
                'event_key' => hash('sha256', json_encode($key, JSON_THROW_ON_ERROR)),
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['status' => 'duplicate']);
        }

        return response()->json(['status' => 'received']);
    }
}
