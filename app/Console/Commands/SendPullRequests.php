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
            if ($project->develop_domain) {
                http::asForm()->post($project->git_pull_url, [
                    'secret_key' => $project->git_secret
                ]);
            }
            if ($project->domains) {
                foreach ($project->domains as $domain) {
                    http::asForm()->post($domain['domain'], [
                        'secret_key' => $project->git_secret
                    ]);
                }
            }
        }
    }
}
