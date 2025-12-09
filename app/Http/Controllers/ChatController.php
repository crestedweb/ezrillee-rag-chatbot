<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ChatController extends Controller
{
    public function askQuestion(Request $request)
    {
        $question = $request->input('question');
        $fileName = storage_path('app/pages.json');

        if (!file_exists($fileName)) {
            return response()->json([['text' => 'No pages scraped yet. Please scrape some pages first.', 'url' => '']]);
        }

        $pages = json_decode(file_get_contents($fileName), true);

        // Combine all chunks of all pages into one string
        $context = '';
        foreach ($pages as $page) {
            if (!empty($page['chunks'])) {
                foreach ($page['chunks'] as $chunk) {
                    $context .= $chunk['text'] . "\n";
                }
            } else {
                foreach ($page['content'] as $para) {
                    $context .= $para . "\n";
                }
            }
        }

        // Limit context length to avoid token overflow
        $context = mb_substr($context, 0, 4000);

        // Replace personal mentions with neutral terms
        $context = str_ireplace(['ezrillee', 'Ezrillee'], 'our', $context);

        // Prepare conversational system prompt with follow-up logic
        $systemPrompt = "You are a friendly, helpful, and conversational assistant.
Answer the user's question based only on the content below. 
If the content is insufficient to answer fully, politely say that you don't know but try to give helpful guidance or ask the user for clarification.
Refer to any names or brands in a neutral way (e.g., 'our' instead of personal names).
Make the conversation engaging and human-like.

Content:
$context
";

        // Handle previous conversation using session
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $question],
        ];

        if (session()->has('chat_history')) {
            $chatHistory = session('chat_history');
            $messages = array_merge($chatHistory, $messages);
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . env('OPENAI_API_KEY'),
                'Content-Type' => 'application/json',
            ])->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-3.5-turbo',
                'messages' => $messages,
                'temperature' => 0.7,
            ]);

            $answer = $response->json()['choices'][0]['message']['content'] ?? 'No answer found.';
        } catch (\Exception $e) {
            $answer = "Error: " . $e->getMessage();
        }

        // Save conversation in session for context
        session()->push('chat_history', ['role' => 'user', 'content' => $question]);
        session()->push('chat_history', ['role' => 'assistant', 'content' => $answer]);

        return response()->json([
            ['text' => $answer, 'url' => '']
        ]);
    }

    // Optional: clear chat
    public function clearChat(Request $request)
    {
        session()->forget('chat_history');
        return response()->json(['status' => 'cleared']);
    }
}
