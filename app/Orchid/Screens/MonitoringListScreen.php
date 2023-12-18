<?php

    namespace App\Orchid\Screens;

    use App\Models\Site;
    use Illuminate\Http\RedirectResponse;
    use Illuminate\Http\Request;
    use Orchid\Screen\Action;
    use Orchid\Screen\Actions\Button;
    use Orchid\Screen\Actions\DropDown;
    use Orchid\Screen\Actions\ModalToggle;
    use Orchid\Screen\Components\Cells\DateTimeSplit;
    use Orchid\Screen\Fields\Input;
    use Orchid\Screen\TD;
    use Orchid\Support\Facades\Alert;
    use Orchid\Support\Facades\Layout;
    use Orchid\Screen\Screen;

    class MonitoringListScreen extends Screen
    {
        /**
         * Fetch data to be displayed on the screen.
         *
         * @return array
         */
        public function query(Site $site): iterable
        {
            $sites = $site->filters()->defaultSort('name')->paginate(20);

            return [
                'sites' => $sites
            ];
        }

        /**
         * The name of the screen displayed in the header.
         *
         * @return string|null
         */
        public function name(): ?string
        {
            return 'Список сайтов';
        }

        /**
         * The screen's action buttons.
         *
         * @return Action[]
         */
        public function commandBar(): iterable
        {
            return [
                ModalToggle::make('Добавить сайт')
                    ->modal('addSiteModal')
                    ->method('createSite')
                    ->icon('plus'),
            ];
        }

        /**
         * The screen's layout elements.
         *
         * @return iterable
         * @throws \ReflectionException
         */
        public function layout(): iterable
        {
            return [
                Layout::modal('addSiteModal', [
                    Layout::rows([
                        Input::make('site.name')
                            ->title('Название')
                            ->type('text')
                            ->required(),
                        Input::make('site.url')
                            ->title('Ссылка')
                            ->type('url')
                            ->required(),
                        Input::make('site.telegram_id')
                            ->title('ID телеграм канала')
                            ->type('text'),
                    ]),
                ])->title('Добавление сайта'),
                Layout::table('sites', [
                    TD::make('name', 'Название')
                        ->sort()
                        ->filter(Input::make()),
                    TD::make('url', 'Ссылка')
                        ->sort()
                        ->filter(Input::make()),
                    TD::make('telegram_id', 'ID телеграм канала')
                        ->sort()
                        ->filter(Input::make()),
                    TD::make('response_code', 'Код ответа')
                        ->sort()
                        ->filter(Input::make()),
                    TD::make('updated_at', 'Дата проверки')
                        ->usingComponent(
                            DateTimeSplit::class,
                            upperFormat: 'Y-m-d',
                            lowerFormat: 'H:i:s',
                            timeZone: 'Europe/Moscow'
                        ),
                    TD::make(__('Actions'))
                        ->align(TD::ALIGN_CENTER)
                        ->width('100px')
                        ->render(fn (Site $site) => DropDown::make()
                            ->icon('bi.three-dots-vertical')
                            ->list([
                                Button::make(__('Delete'))
                                    ->icon('trash')
                                    ->method('removeSite', [
                                        'id' => $site->id,
                                    ]),
                            ])),
                ])
            ];
        }

        /**
         * Create site
         *
         * @param Site $site
         * @param Request $request
         * @return RedirectResponse
         */
        public function createSite(Site $site, Request $request) {
            $site->fill($request->get('site'))->save();

            Alert::info('Новый сайт успешно добавлен.');

            return redirect()->route('platform.monitoring');
        }

        /**
         * Remove site
         *
         * @param Site $site
         * @return RedirectResponse
         */
        public function removeSite(Site $site, Request $request) {
            $site->find($request->id)->delete();

            Alert::info('Cайт успешно удалён.');

            return redirect()->route('platform.monitoring');
        }
    }
