<?php

namespace App\Http\Controllers;

use App\Services\BrewSpotChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function __construct(
        private readonly BrewSpotChatbotService $chatbot
    ) {}

    /**
     * Handle an incoming chatbot message from an authenticated Owner or Driver.
     */
    public function message(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1500'],
            'model' => ['nullable', 'string', 'max:120'],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:2000'],
        ]);

        $result = $this->chatbot->chat(
            user: $request->user(),
            message: $validated['message'],
            history: $validated['history'] ?? [],
            requestedModel: $validated['model'] ?? null,
        );

        if (! ($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Terjadi kesalahan saat memproses pesan.',
            ], $result['status'] ?? 502);
        }

        return response()->json([
            'success' => true,
            'reply' => $result['reply'],
            'model' => $result['model'],
            'model_label' => $result['model_label'],
        ]);
    }
}

