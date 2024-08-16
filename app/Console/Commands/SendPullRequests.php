<?php

namespace App\Console\Commands;

use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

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
            ->where('git_store', 'gitlab')
            ->get();

        foreach ($projects as $project) {
            $response = null;

            if ($project->develop_domain && $project->git_pull_url) {
                $response = http::withoutVerifying()->get($project->develop_domain, [
                    'secret_key' => $project->git_secret
                ]);
                if ($response->json('status')) {
                    $this->send_message_to_bitrix24(
                        $project->develop_domain,
                        $response->json('status'),
                        $response->json('message')
                    );
                }
            }
            if ($project->domains) {
                foreach ($project->domains as $domain) {
                    if (isset($domain['domain']) && $domain['domain']) {
                        $response = http::withoutVerifying()->get($domain['domain'], [
                            'secret_key' => $project->git_secret
                        ]);
                        if ($response->json('status')) {
                            $this->send_message_to_bitrix24(
                                $project->develop_domain,
                                $response->json('status'),
                                $response->json('message')
                            );
                        }
                    }
                }
            }
        }
    }

    /**
     * @param string $domain
     * @param string $status
     * @param string|array|null $text
     * @return void
     */
    private function send_message_to_bitrix24(string $domain, string $status, string|array $text = null):void {
        $message = "Домен: {$domain}.";
        $message .= "\nСтатус деплоя: {$status}.";
        if ($text) {
            if (is_array($text)) $text = implode("\n", $text);
            $message .= "\nТекст: \n{$text}";
        }

        Http::post('https://mna100.bitrix24.ru/rest/18/r4wnb16z5yyh0bbf/im.message.add', [
            "DIALOG_ID"   => "chat356",
            "MESSAGE"     => $message,
            "SYSTEM"      => "N",
            "URL_PREVIEW" => "N"
        ]);
    }
}
