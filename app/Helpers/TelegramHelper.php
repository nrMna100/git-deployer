<?php

	namespace App\Helpers;

	use Illuminate\Support\Facades\Http;

    class TelegramHelper
	{
        /**
         * Validate deprecated symbols for Telegram
         *
         * @see https://core.telegram.org/bots/api#markdownv2-style
         *
         * @param string $string
         *
         * @return string
         */
        public static function escapeMarkdownV2(string $string = ''): string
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

        /**
         * Send telegram message
         *
         * @param string $token
         * @param string $chat_id
         * @param string $message
         * @return array
         */
        public static function sendMessage(string $telegram_chat_id, string $message = ''): array
        {
            $token = config('services.telegram.leadgets_monitoring_token');
            $response = Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
                "chat_id"                   => $telegram_chat_id,
                "text"                      => $message,
                "parse_mode"                => "MarkdownV2",
                "disable_web_page_preview"  => true
            ]);

            return $response->json();
        }
	}
