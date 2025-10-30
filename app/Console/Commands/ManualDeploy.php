<?php

namespace App\Console\Commands;

use App\Models\Project;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

class ManualDeploy extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:manual-deploy {branch} {gitea} {repository}';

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
        $branch = $this->argument('branch') ?? 'main';
        $gitea = $this->argument('repository') ?? false;
        $repository = $this->argument('repository');

        if ($repository) {
            $project = Project::where('repository', $repository)->first();
            if ($project) {
                $project_path = storage_path('app/projects/' . $repository);

                if (!is_dir($project_path)) {
                    mkdir($project_path, 0777, true);
                    mkdir(storage_path('app/public/projects/' . $repository), 0777, true);
                    chdir($project_path);
                    exec('git init');
                    if ($gitea) {
                        exec('git config remote.origin.url git@gitea.leadgets.ru:kadema/' . $repository . '.git');
                    } else {
                        exec('git config remote.origin.url git@github.com:mna100/' . $repository . '.git');
                    }
                    exec('git config remote.origin.fetch +refs/heads/*:refs/remotes/origin/*');
                    exec('git config branch.master.remote origin');
                    exec('git config branch.master.merge refs/heads/' . $branch);
                    exec('git config user.email isvsergeev@ya.ru');
                    exec('git config user.name isvsergeev');
                    exec('git config pull.rebase true');
                } else {
                    chdir($project_path);
                }

                exec('git checkout ' . $branch);
                exec('git reset --hard origin/' . $branch);
                exec('git pull --rebase', $output);

                $theme_dir = $project_path . '/wp-content/themes/' . $project->template;

                if (is_dir($theme_dir)) {
                    chdir($theme_dir);

                    $theme_zip = storage_path('app/public/projects/' . $repository . '/theme.zip');
                    if (file_exists($theme_zip)) {
                        unlink($theme_zip);
                    }

                    $theme_zip = $this->zipTheme($theme_dir, $theme_zip);

                    if ($theme_zip) {
                        $theme_link = 'https://dev.leadgets.ru/storage/projects/' . $repository . '/theme.zip';

                        if (in_array($branch, ['main', 'master'])) {
                            if ($project->domains) {
                                foreach ($project->domains as $domain) {
                                    $this->sendTheme($theme_link, $domain['domain'] . '/wp-content/themes/' . $project->template . '/inc/theme_updater.php');
                                }
                            }
                        }
                        if ($project->develop_domain) {
                            $this->sendTheme($theme_link, $project->develop_domain . '/wp-content/themes/' . $project->template . '/inc/theme_updater.php');
                        }
                    }
                }
            }
        }
    }

    private function sendTheme(string $theme, string $url): void
    {
        try {
            $response = http::post($url, [
                'sender' => 'mna100',
                'theme'  => $theme
            ]);

            var_dump($response->body());
        } catch (Exception $e) {
            var_dump($e->getMessage());
        }
    }

    private function zipTheme(string $source, string $destination): bool
    {
        if (!extension_loaded('zip') || !file_exists($source)) {
            return false;
        }

        $zip = new ZipArchive();
        if (!$zip->open($destination, ZIPARCHIVE::CREATE)) return false;

        $source = str_replace('\\', DIRECTORY_SEPARATOR, realpath($source));
        $source = str_replace('/', DIRECTORY_SEPARATOR, $source);

        if (is_dir($source) === true) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($source),
                RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($files as $file) {
                $file = str_replace('\\', DIRECTORY_SEPARATOR, $file);
                $file = str_replace('/', DIRECTORY_SEPARATOR, $file);

                if ($file == '.' || $file == '..' || empty($file) || $file == DIRECTORY_SEPARATOR) continue;
                if (in_array(substr($file, strrpos($file, DIRECTORY_SEPARATOR) + 1), array('.', '..', 'node'))) continue;

                $file = realpath($file);
                $file = str_replace('\\', DIRECTORY_SEPARATOR, $file);
                $file = str_replace('/', DIRECTORY_SEPARATOR, $file);

                if (is_dir($file) === true) {
                    $d = str_replace($source . DIRECTORY_SEPARATOR, '', $file);

                    if (empty($d)) continue;

                    $zip->addEmptyDir($d);
                } elseif (is_file($file) === true) {
                    $zip->addFromString(
                        str_replace(
                            $source . DIRECTORY_SEPARATOR,
                            '',
                            $file
                        ),
                        file_get_contents($file)
                    );
                }
            }
        } elseif (is_file($source) === true) {
            $zip->addFromString(basename($source), file_get_contents($source));
        }

        return $zip->close();
    }
}
