<?php

namespace App\Console\Commands;

use App\Helpers\TelegramHelper;
use App\Models\Project;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class SendPullRequests extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-pull-requests';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $projects = Project::where('cms', 'bitrix')
            ->get();

        foreach ($projects as $project) {
            $response = null;

            if ($project->develop_domain) {
                try {
                    $response = Http::timeout(10)->get($project->develop_domain, [
                        'secret_key' => $project->git_secret
                    ]);
                    $this->handleResponse($response, $project->develop_domain);

                } catch (ConnectionException $e) {
                    $message = "Ошибка отправки запроса на деплой на домен " . TelegramHelper::escapeMarkdownV2($project->develop_domain);
                    $message .= "\nПревышен таймаут подключения";
                    $message .= "\nТекст ошибки: "  . TelegramHelper::escapeMarkdownV2($e->getMessage());

                    $this->sendErrorToTelegram($message);
                } catch (Exception $e) {
                    $message = "Ошибка отправки запроса на деплой на домен " . TelegramHelper::escapeMarkdownV2($project->develop_domain);
                    $message .= "\nОшибка подключения";
                    $message .= "\nТекст ошибки: " . TelegramHelper::escapeMarkdownV2($e->getMessage());

                    $this->sendErrorToTelegram($message);
                }
            }
            if ($project->domains) {
                foreach ($project->domains as $domain) {
                    if (isset($domain['domain']) && $domain['domain']) {
                        try {
                            $response = Http::timeout(10)->withoutVerifying()->get($domain['domain'], [
                                'secret_key' => $project->git_secret
                            ]);

                            $this->handleResponse($response, $domain['domain']);
                        } catch (ConnectionException $e) {
                            $message = "Ошибка отправки запроса на деплой на домен  " . TelegramHelper::escapeMarkdownV2($project->develop_domain);
                            $message .= "\nПревышен таймаут подключения";
                            $message .= "\nТекст ошибки: " . TelegramHelper::escapeMarkdownV2($e->getMessage());

                            $this->sendErrorToTelegram($message);
                        } catch (Exception $e) {
                            $message = "Ошибка отправки запроса на деплой на домен " . TelegramHelper::escapeMarkdownV2($project->develop_domain);
                            $message .= "\nОшибка подключения";
                            $message .= "\nТекст ошибки: " . TelegramHelper::escapeMarkdownV2($e->getMessage());

                            $this->sendErrorToTelegram($message);
                        }
                    }
                }
            }
        }
    }

    /**
     * Обработка ответа от сервера
     */
    private function handleResponse($response, $domain): void
    {
        $statusCode = $response->status();
        $message = null;

        // Обработка ошибок
        if ($statusCode >= 400 && $statusCode < 600) {
            $message = "Ошибка отправки запроса на деплой на домен " . TelegramHelper::escapeMarkdownV2($domain);
            $message .= "\nКод ответа: " . TelegramHelper::escapeMarkdownV2($statusCode);
        }

        if ($message) {
            $this->sendErrorToTelegram($message);
        }
    }

    private function sendErrorToTelegram(string $message): void
    {
        $token = config('services.telegram.token');
        Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
            "chat_id"                   => -1002904531600,
            "text"                      => $message,
            "parse_mode"                => "MarkdownV2",
            "disable_web_page_preview"  => true
        ]);
    }
}
