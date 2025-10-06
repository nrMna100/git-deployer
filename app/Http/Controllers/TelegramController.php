<?php

namespace App\Http\Controllers;

use App\Helpers\TelegramHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TelegramController extends Controller
{
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        $update = $request->all();

        if (isset($update['message']['text'])) {
            $message = $update['message'];
            $text = trim($message['text']);
            $chatId = $message['chat']['id'];
            $chatType = $message['chat']['type'];

            if (str_starts_with($text, '/getgroupinfo')) {
                // Проверяем, что сообщение пришло из группы/супергруппы
                if ($chatType === 'group' || $chatType === 'supergroup') {
                    $this->handleGroupInfo($chatId, $message);
                } else {
                    // Если команда отправлена не из группы
                    TelegramHelper::sendMessage($chatId, '❌ Эта команда работает только в группах!');
                }
            }
        }

        return response()->json([
            'status' => 'ok',
        ]);
    }

    private function handleGroupInfo($chatId, $message): void
    {
        $groupId = $chatId;
        $groupTitle = isset($message['chat']['title']) ? TelegramHelper::escapeMarkdownV2($message['chat']['title']) : 'Без названия';

        // Получаем ID топика (если есть)
        $topicId = $message['message_thread_id'] ?? null;

        // Формируем информацию о группе
        $responseText =  "📋 Информация о группе:\n";
        $responseText .= "🆔 ID группы: `" . $groupId . "`\n";
        $responseText .= "📛 Название: " . $groupTitle . "\n";
        $responseText .= "👥 Тип: " . $message['chat']['type'] . "\n";

        if ($topicId) {
            $responseText .= "💬 ID топика: `" . $topicId . "`\n";
        } else {
            $responseText .= "💬 Топик: основная беседа\n";
        }

        TelegramHelper::sendMessage($chatId, $responseText);
    }
}
