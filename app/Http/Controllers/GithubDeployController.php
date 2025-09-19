<?php

namespace App\Http\Controllers;

use App\Helpers\TelegramHelper;
use App\Models\Project;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

class GithubDeployController extends Controller
{
    /**
     * Process github request
     *
     * @param Request $request
     * @return mixed
     */
    public function process(Request $request): mixed
    {
        $gitea         = $request->has('compare_url') && str_contains($request->get('compare_url'), 'gitea');
        $author       = $request->json('head_commit')['author']['name'];
        $message      = $request->json('head_commit')['message'];
        $repository   = $request->json('repository')['name'];
        $ref_arr      = explode('/', $request->json('ref'));
        $branch       = end($ref_arr);
        $dev_mode     = strtolower(explode(' ', $message)[0]) == 'dev';
        $output       = [];

        $project = Project::where('repository', $repository)->first();

        if ($project) {
            $project_path = storage_path('app/projects/' . $repository);

            if (!is_dir($project_path)) {
                mkdir($project_path, 0777, true);
                mkdir(storage_path('app/public/projects/' . $repository), 0777, true);
                chdir($project_path);
                exec('git init');
                if ($gitea) {
                    exec('git config remote.origin.url git@gitea.home.2-bit.ru:Kadema/' . $repository . '.git');
                } else {
                    exec('git config remote.origin.url git@github.com:mna100/' . $repository . '.git');
                }
                exec('git config remote.origin.fetch +refs/heads/*:refs/remotes/origin/*');
                exec('git config branch.master.remote origin');
                exec('git config branch.master.merge refs/heads/' . $branch);
                exec('git config user.email isvsergeev@ya.ru');
                exec('git config user.name isvsergeev');
            } else {
                chdir($project_path);
            }

            exec('git checkout ' . $branch);
            //exec('git pull origin ' . $branch . ' --rebase');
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
                        Log::info('Отправка шаблона на домен ' . $project->develop_domain . '/wp-content/themes/' . $project->template . '/inc/theme_updater.php');
                        $this->sendTheme($theme_link, $project->develop_domain . '/wp-content/themes/' . $project->template . '/inc/theme_updater.php');
                    }
                }
            }

            $this->sendToTelegram($message, $author, $repository, $branch, $output, $project->develop_domain, $project->domains);
        }

        return null;
    }

    /**
     * Send theme to project domains
     *
     * @param string $theme
     * @param string $url
     * @return void
     */
    private function sendTheme(string $theme, string $url): void
    {
        try {
            $response = http::post($url, [
                'sender' => 'mna100',
                'theme'  => $theme
            ]);

            Log::debug('Ответ сервера после доставки темы', [
                'response' => $response->body()
            ]);

            if ($response->successful() && $response->body() === 'failed') {
                $message = "*Ошибка при попытке распаковать архив с темой*";
                $message .= "\nСсылка: {$url}";
                $message .= "\nТема: {$theme}";

                $this->sendErrorToTelegram($message);
            }
        } catch (Exception $e) {
            $message = "*Ошибка при попытке отправить архив с темой*";
            $message .= "\nСсылка: {$url}";
            $message .= "\nТема: {$theme}";
            $message .= "\nТекст ошибки: " . TelegramHelper::escapeMarkdownV2($e->getMessage());

            $this->sendErrorToTelegram($message);
        }
    }

    /**
     * Send message to bitrix
     *
     * @param $author
     * @param $message
     * @param $repository
     * @param $dev_link
     * @param $links
     * @param $branch
     * @param $output
     * @return void
     */
    private function sendToBitrix24($message = null, $author = null, $repository = null, $branch = null, $output = null, $dev_link = null, $links = null): void
    {
        $url = 'https://mna100.bitrix24.ru/rest/18/r4wnb16z5yyh0bbf/im.message.add';
        $text = null;

        if ($repository) {
            $text .= "Проект: [B]" . $repository . "[/B]";
        }
        if ($author) {
            $text .= "\nАвтор: [B]" . $author . "[/B]";
        }
        if ($message) {
            $text .= "\nКомментарий: " . $message;
        }
        if ($branch) {
            $text .= "\nВетка: " . $branch;
        }
        if ($output && gettype($output) == 'array') {
            $text .= "\nРезультат обработки: ";
            foreach ($output as $txt) {
                $text .= "\n " . $txt;
            }
        }
        if ($dev_link) {
            $text .= "\n[URL=" . $dev_link . "]Перейти на домен разработки[/URL]";
        }
        if ($links && gettype($links) == 'array') {
            foreach ($links as $link) {
                $text .= "\n[URL=" . $link['domain'] . "]Перейти на боевой домен " . $link['domain'] . "[/URL]";
            }
        }

        if ($text) {
            $response = http::post($url, [
                'DIALOG_ID' => 'chat356',
                'MESSAGE' => $text,
                'SYSTEM' => 'N',
                'URL_PREVIEW' => 'N'
            ]);
        }
    }

    private function sendToTelegram($message = null, $author = null, $repository = null, $branch = null, $output = null, $dev_link = null, $links = null): void
    {
        $text = null;

        if ($repository) {
            $text .= "*Проект*: `".TelegramHelper::escapeMarkdownV2($repository)."`";
        }
        if ($author) {
            $text .= "\n*Автор*: ".TelegramHelper::escapeMarkdownV2($author);
        }
        if ($message) {
            $text .= "\n*Комментарий*: ".TelegramHelper::escapeMarkdownV2($message);
        }
        if ($branch) {
            $text .= "\n*Ветка*: ".TelegramHelper::escapeMarkdownV2($branch);
        }
        if ($output && gettype($output) == 'array') {
            $text .= "\n*Результат обработки*: ";
            foreach ($output as $txt) {
                $text .= "\n ".TelegramHelper::escapeMarkdownV2($txt);
            }
        }
        if ($dev_link) {
            $text .= "\n[Перейти на домен разработки](" . TelegramHelper::escapeMarkdownV2($dev_link) . ")";
        }
        if ($links && gettype($links) == 'array') {
            foreach ($links as $link) {
                $text .= "\n[Перейти на боевой домен " . TelegramHelper::escapeMarkdownV2($link['domain']) . "](" . TelegramHelper::escapeMarkdownV2($link['domain']) . ")";
            }
        }

        if ($text) {
            $token = config('services.telegram.leadgets_monitoring_token');
            Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
                "chat_id"                   => -1002904531600,
                "text"                      => $text,
                "parse_mode"                => "MarkdownV2",
                "disable_web_page_preview"  => true,
                //"reply_to_message_id"       => 1620
            ]);
        }
    }

    private function sendErrorToTelegram(string $message): void
    {
        $token = config('services.telegram.leadgets_monitoring_token');
        Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
            "chat_id"                   => -1002904531600,
            "text"                      => $message,
            "parse_mode"                => "MarkdownV2",
            "disable_web_page_preview"  => true,
            //"reply_to_message_id"       => 1620
        ]);
    }

    /**
     * Create template archive
     *
     * @param string $source
     * @param string $destination
     * @return bool
     */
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
