<?php

namespace App\Http\Controllers;

use App\Ai\Agents\CallAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiCallController extends Controller
{
    /**
     * Show the AI voice call page.
     */
    public function index()
    {
        $assistant = new CallAssistant();

        $participant = auth()->user() ?: new class (session()->getId()) {
            public function __construct(public string $id) {}
        };

        $assistant->continueLastConversation($participant);

        $messages = collect($assistant->messages())
            ->map(fn ($message) => [
                'role' => is_object($message->role) ? $message->role->value : $message->role,
                'content' => $message->content,
            ])
            ->values();

        return view('ai-call', [
            'messages' => $messages,
        ]);
    }

    /**
     * Respond to a user message via the AI agent.
     */
    public function respond(Request $request)
    {
        $request->validate([
            'message' => ['required', 'string'],
        ]);

        try {
            $assistant = new CallAssistant();

            // Persist the conversation in the database (so previous messages are stored).
            // We use the authenticated user when available, otherwise we fallback to the session id.
            $participant = Auth::user()
             ?: new class (session()->getId()) {
                public function __construct(public string $id) {}
            };

            $assistant->continueLastConversation($participant);

            $response = $assistant->prompt($request->input('message'));

            return response()->json(['reply' => $response->text]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'reply' => 'Sorry, something went wrong on our end. Please try again.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
