<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    /**
     * Get the authenticated user's support conversation thread.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Mark admin replies as read when user opens support chat
        SupportMessage::where('user_id', $user->id)
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = SupportMessage::where('user_id', $user->id)
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $messages,
        ]);
    }

    /**
     * Send a new support message from the authenticated user to the Admin Dashboard.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'message' => 'required|string|min:1|max:2000',
        ]);

        $msg = SupportMessage::create([
            'user_id' => $user->id,
            'sender_role' => 'user',
            'message' => trim($validated['message']),
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال رسالتك إلى فريق الدعم بنجاح.',
            'data' => $msg,
        ], 201);
    }
}
