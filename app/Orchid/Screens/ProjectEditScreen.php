<?php

    namespace App\Orchid\Screens;

    use App\Models\Project;
    use Orchid\Screen\Fields\Select;
    use Orchid\Support\Facades\Alert;
    use Illuminate\Http\RedirectResponse;
    use Illuminate\Http\Request;
    use Orchid\Screen\Action;
    use Orchid\Screen\Actions\Button;
    use Orchid\Screen\Fields\Input;
    use Orchid\Screen\Fields\Matrix;
    use Orchid\Screen\Screen;
    use Orchid\Support\Facades\Layout;

    class ProjectEditScreen extends Screen
    {
        /**
         * @var Project
         */
        public $project;

        /**
         * Fetch data to be displayed on the screen.
         *
         * @return array
         */
        public function query(Project $project): iterable
        {
            return [
                'project' => $project
            ];
        }

        /**
         * The name of the screen displayed in the header.
         *
         * @return string|null
         */
        public function name(): ?string
        {
            return $this->project->exists ? 'Редактировать проект' : 'Добавить новый проект';
        }

        /**
         * The screen's action buttons.
         *
         * @return Action[]
         */
        public function commandBar(): iterable
        {
            return [
                Button::make('Сохранить')
                    ->icon('save2')
                    ->method('createOrUpdate'),

                Button::make('Удалить')
                    ->icon('trash')
                    ->method('remove')
                    ->canSee($this->project->exists),
            ];
        }

        /**
         * The screen's layout elements.
         *
         * @return iterable
         */
        public function layout(): iterable
        {
            return [
                Layout::columns([
                    Layout::rows([
                        Input::make('project.repository')
                            ->title('Название репозитория'),
                        Input::make('project.template')
                            ->title('Название шаблона')
                            ->help('Название папки с темой'),
                        Input::make('project.develop_domain')
                            ->type('url')
                            ->title('Домен сайта разработки'),
                        Select::make('project.cms')
                            ->options([
                                'wordpress' => 'Wordpress',
                                'bitrix' => 'Bitrix',
                            ])
                            ->empty('Wordpress', 'wordpress')
                            ->title('CMS'),
                        Select::make('project.git_store')
                            ->options([
                                'github' => 'Github',
                                'gitlab' => 'Gitlab',
                            ])
                            ->empty('Github', 'github')
                            ->title('Хостинг кода проекта'),
                        Input::make('project.git_secret')
                            ->type('text')
                            ->title('Секретный ключ для запроса'),
                    ]),
                    Layout::rows([
                        Matrix::make('project.domains')
                            ->title('Домены работающих сайтов')
                            ->columns(['Домен' => 'domain'])
                            ->fields([
                                'domain' => Input::make('domain')->type('url')
                            ]),
                    ])
                ])
            ];
        }

        /**
         * @param Request $request
         *
         * @return RedirectResponse
         */
        public function createOrUpdate(Request $request)
        {
            $this->project->fill($request->get('project'))->save();

            Alert::info('Проект успешно добавлен');

            return redirect()->route('platform.project.list');
        }

        /**
         * @return RedirectResponse
         */
        public function remove()
        {
            $this->project->delete();

            Alert::info('Проект успешно удалён');

            return redirect()->route('platform.project.list');
        }
    }
