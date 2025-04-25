<?php

namespace App\Console\Commands;

use App\Helpers\TelegramHelper;
use App\Models\Site;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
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
        $sites = Site::where('active', true)->get();

        $bar = $this->output->createProgressBar(count($sites));

        $bar->start();

        foreach ($sites as $site) {
            if (isset($site->url) && is_string($site->url)) {

                /*
                try {
                    $response = Http::withOptions(['verify' => false])->timeout(5)->get($site->url);
                    if ($response->failed()) {
                        Http::post('https://mna100.bitrix24.ru/rest/18/r4wnb16z5yyh0bbf/im.message.add', [
                            "DIALOG_ID" => "chat1326",
                            "MESSAGE" => $site->name . "\nКод ответа: " . $response->status() . "\nСсылка: " . $site->url,
                            "SYSTEM" => "N",
                            "URL_PREVIEW" => "N"
                        ]);
                        if ($site->telegram_id) {
                            $telegram_message = "*Ошибка*";
                            $telegram_message .= "\nНазвание сайта: " . TelegramHelper::escapeMarkdownV2($site->name);
                            $telegram_message .= "\nПроверяемый URL: " . TelegramHelper::escapeMarkdownV2($site->url);
                            $telegram_message .= "\nКод ответа: " . TelegramHelper::escapeMarkdownV2($response->status());

                            TelegramHelper::sendMessage($site->telegram_id, $telegram_message);
                        }
                    }
                } catch (ConnectionException $exception) {
                    Http::post('https://mna100.bitrix24.ru/rest/18/r4wnb16z5yyh0bbf/im.message.add', [
                        "DIALOG_ID" => "chat1326",
                        "MESSAGE" => $site->name . "\nПревышено время ожидания ответа. \n" . $exception->getMessage(),
                        "SYSTEM" => "N",
                        "URL_PREVIEW" => "N"
                    ]);
                    if ($site->telegram_id) {
                        $telegram_message = "*Ошибка*";
                        $telegram_message .= "\nНазвание сайта: " . TelegramHelper::escapeMarkdownV2($site->name);
                        $telegram_message .= "\nПроверяемый URL: " . TelegramHelper::escapeMarkdownV2($site->url);
                        $telegram_message .= "\nПроблема: Превышено время ожидания. " . $exception->getMessage();

                        TelegramHelper::sendMessage($site->telegram_id, $telegram_message);
                    }
                }
                */


                $client = new Client();
                try {
                    $response = $client->request('GET', $site->url, [
                        'timeout' => 30
                    ]);
                    $site->fill([
                        'response_code' => $response->getStatusCode()
                    ])->save();
                    if ($response->getStatusCode() > 299) {
                        if ($site->telegram_id) {
                            $telegram_message = "*Ошибка!*";
                            $telegram_message .= "\n*Название сайта: *" . TelegramHelper::escapeMarkdownV2($site->name);
                            $telegram_message .= "\n*Проверяемый URL: *" . TelegramHelper::escapeMarkdownV2($site->url);
                            $telegram_message .= "\n*Код ответа: *" . TelegramHelper::escapeMarkdownV2($response->getStatusCode());

                            TelegramHelper::sendMessage($site->telegram_id, $telegram_message);
                        }
                    }
                } catch (TransferException $e) {
                    $site->fill([
                        'response_code' => $response->getStatusCode()
                    ])->save();

                    $error_message = explode('response', $e->getMessage())[0];

                    Http::post('https://mna100.bitrix24.ru/rest/18/r4wnb16z5yyh0bbf/im.message.add', [
                        "DIALOG_ID" => "chat1326",
                        "MESSAGE" => $site->name . "\nТекст ошибки: " . $error_message,
                        "SYSTEM" => "N",
                        "URL_PREVIEW" => "N"
                    ]);
                    if ($site->telegram_id) {
                        $telegram_message = "*Ошибка*";
                        $telegram_message .= "\nНазвание сайта: " . TelegramHelper::escapeMarkdownV2($site->name);
                        $telegram_message .= "\nПроверяемый URL: " . TelegramHelper::escapeMarkdownV2($site->url);
                        $telegram_message .= "\nТекст ошибки: " . TelegramHelper::escapeMarkdownV2($error_message);

                        TelegramHelper::sendMessage($site->telegram_id, $telegram_message);
                    }
                }

            }

            $bar->advance();
        }

        $bar->finish();
    }
}
