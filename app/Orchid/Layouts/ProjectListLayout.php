<?php

    namespace App\Orchid\Layouts;

    use App\Models\Project;
    use Orchid\Screen\Actions\Link;
    use Orchid\Screen\Layouts\Table;
    use Orchid\Screen\TD;

    class ProjectListLayout extends Table
    {
        /**
         * Data source.
         *
         * The name of the key to fetch it from the query.
         * The results of which will be elements of the table.
         *
         * @var string
         */
        protected $target = 'projects';

        /**
         * Get the table cells to be displayed.
         *
         * @return TD[]
         */
        protected function columns(): iterable
        {
            return [
                TD::make('repository', 'Название репозитория')
                    ->render(function (Project $project) {
                        return Link::make($project->repository)
                            ->route('platform.project.edit', $project);
                    }),
                TD::make('template', 'Название шаблона'),
                TD::make('cms', 'CMS'),
                TD::make('develop_domain', 'Домен разработки'),
                TD::make('updated_at', 'Последнее изменение')
                    ->render(function (Project $project) {
                        return $project->updated_at;
                    }),
            ];
        }
    }
