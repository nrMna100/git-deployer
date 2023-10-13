<?php

    namespace App\Orchid\Screens;

    use App\Models\Project;
    use App\Orchid\Layouts\ProjectListLayout;
    use Orchid\Screen\Action;
    use Orchid\Screen\Actions\Link;
    use Orchid\Screen\Screen;

    class ProjectListScreen extends Screen
    {
        /**
         * Fetch data to be displayed on the screen.
         *
         * @return array
         */
        public function query(): iterable
        {
            return [
                'projects' => Project::defaultSort('repository')->paginate()
            ];
        }

        /**
         * The name of the screen displayed in the header.
         *
         * @return string|null
         */
        public function name(): ?string
        {
            return 'Список проектов';
        }

        /**
         * The screen's action buttons.
         *
         * @return Action[]
         */
        public function commandBar(): iterable
        {
            return [
                Link::make('Добавить проект')
                    ->icon('terminal-plus')
                    ->route('platform.project.edit')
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
                ProjectListLayout::class
            ];
        }
    }
