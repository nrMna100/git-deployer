<?php

namespace App\Console\Commands;

use App\Models\Site;
use GuzzleHttp\Exception\RequestException;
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
            }
            $response_status = isset($response) ? $response->status() : 'error';
            $site->fill(['response_code' => $response_status, 'response_status' => $message])->save();

            $bar->advance();
        }

        $bar->finish();
    }
}
