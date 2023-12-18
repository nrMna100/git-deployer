<?php

namespace App\Console\Commands;

use App\Helpers\TelegramHelper;
use App\Models\Site;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class MonitoringSites extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:monitoring-sites';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Проверка доступности сайтов';

    /**
     * Execute the console command.
     *
     */
    public function handle()
    {
        $sites = Site::all();

        $bar = $this->output->createProgressBar(count($sites));

        $bar->start();

        foreach ($sites as $site) {
            $message = null;

            try {
                $response = Http::timeout(5)->get($site->url);

                if ($response->status() > 200) {
                    $message = "Код ответа: " . $response->status();
                }
            } catch (RequestException $e) {
                $message = $e->getMessage();
            }

            if ($message) {
                Http::post('https://mna100.bitrix24.ru/rest/18/r4wnb16z5yyh0bbf/im.message.add', [
                    "DIALOG_ID"   => "chat1326",
                    "MESSAGE"     => $site->name . "\nТекст ошибки: ".$message,
                    "SYSTEM"      => "N",
                    "URL_PREVIEW" => "N"
                ]);

                if ($site->telegram_id) {
                    $telegram_message = "*Ошибка!*";
                    $telegram_message .= "\n*Название сайта: *" . TelegramHelper::escapeMarkdownV2($site->name);
                    $telegram_message .= "\n*Проверяемый ULR: *" . TelegramHelper::escapeMarkdownV2($site->url);
                    $telegram_message .= "\n*Текст ошибки:* " . TelegramHelper::escapeMarkdownV2($message);

                    TelegramHelper::sendMessage($site->telegram_id, $telegram_message);
                }
            }
            $response_status = isset($response) ? $response->status() : 'error';
            $site->fill(['response_code' => $response_status, 'response_status' => $message])->save();

            $bar->advance();
        }

        $bar->finish();
    }
}
