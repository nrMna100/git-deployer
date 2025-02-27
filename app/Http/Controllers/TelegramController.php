<?php

namespace App\Http\Controllers;

use App\Helpers\TelegramHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TelegramController extends Controller
{
    public function index(Request $request)
    {
        $tg_helper = new TelegramHelper();

        return response()->json([
            'status' => 'Ok',
        ]);
    }

    private function escapeMarkdownV2(string $string = ''): string
    {
        return str_replace(
            [
                '_',
                '*',
                '[',
                ']',
                '(',
                ')',
                '~',
                '`',
                '>',
                '#',
                '+',
                '-',
                '=',
                '|',
                '{',
                '}',
                '.',
                '!'
            ],
            [
                '\_',
                '\*',
                '\[',
                '\]',
                '\(',
                '\)',
                '\~',
                '\`',
                '\>',
                '\#',
                '\+',
                '\-',
                '\=',
                '\|',
                '\{',
                '\}',
                '\.',
                '\!'
            ],
            $string
        );
    }

    private function sendMessage(string $telegram_chat_id, string $message = ''): array
    {
        $token = '8038164649:AAGtebMGMcr8qLHiVLMoFt6GH7rFIfwr7Zo';
        $response = Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
            "chat_id"                   => $telegram_chat_id,
            "text"                      => $message,
            "parse_mode"                => "MarkdownV2",
            "disable_web_page_preview"  => true
        ]);

        return $response->json();
    }
}
