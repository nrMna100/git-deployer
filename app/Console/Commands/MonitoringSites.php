<?php

namespace App\Console\Commands;

use App\Helpers\TelegramHelper;
use App\Models\Site;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\TransferException;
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
     * @throws GuzzleException
     */
    public function handle(): void
    {
        $sites = Site::all();

        $bar = $this->output->createProgressBar(count($sites));

        $bar->start();

        foreach ($sites as $site) {
            $client = new Client();
            try {
                $response = $client->request('GET', 'https://mebelfaraon-msk.ru', [
                    'timeout' => 5
                ]);

                $site->fill([
                    'response_code' => $response->getStatusCode()
                ])->save();
                if ($site->telegram_id) {
                    $telegram_message = "*Ошибка!*";
                    $telegram_message .= "\n*Название сайта: *" . TelegramHelper::escapeMarkdownV2($site->name);
                    $telegram_message .= "\n*Проверяемый URL: *" . TelegramHelper::escapeMarkdownV2($site->url);
                    $telegram_message .= "\n*Код ответа: *" . TelegramHelper::escapeMarkdownV2($response->getStatusCode());

                    TelegramHelper::sendMessage($site->telegram_id, $telegram_message);
                }
            } catch (TransferException $e) {

                Http::post('https://mna100.bitrix24.ru/rest/18/r4wnb16z5yyh0bbf/im.message.add', [
                    "DIALOG_ID"   => "chat1326",
                    "MESSAGE"     => $site->name . "\nТекст ошибки: ".$e->getMessage(),
                    "SYSTEM"      => "N",
                    "URL_PREVIEW" => "N"
                ]);
                if ($site->telegram_id) {
                    $telegram_message = "*Ошибка!*";
                    $telegram_message .= "\n*Название сайта: *" . TelegramHelper::escapeMarkdownV2($site->name);
                    $telegram_message .= "\n*Проверяемый URL: *" . TelegramHelper::escapeMarkdownV2($site->url);
                    $telegram_message .= "\n*Текст ошибки:* " . TelegramHelper::escapeMarkdownV2($e->getMessage());

                    TelegramHelper::sendMessage($site->telegram_id, $telegram_message);
                }
            }

            $bar->advance();
        }

        $bar->finish();
    }

    public function sendMessageToBitrix(string $site_name, string $message):void
    {

    }
}
