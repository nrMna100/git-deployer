<?php

    namespace App\Orchid\Screens;

    use App\Models\Site;
    use Illuminate\Http\RedirectResponse;
    use Illuminate\Http\Request;
    use Orchid\Screen\Action;
    use Orchid\Screen\Actions\Button;
    use Orchid\Screen\Actions\DropDown;
    use Orchid\Screen\Actions\ModalToggle;
    use Orchid\Screen\Components\Cells\Boolean;
    use Orchid\Screen\Components\Cells\DateTimeSplit;
    use Orchid\Screen\Fields\Input;
    use Orchid\Screen\Fields\Switcher;
    use Orchid\Screen\TD;
    use Orchid\Support\Facades\Alert;
    use Orchid\Support\Facades\Layout;
    use Orchid\Screen\Screen;
    use ReflectionException;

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
                    ->modal('createOrUpdateSite')
                    ->method('createOrUpdateSite')
                    ->icon('plus'),
            ];
        }

        /**
         * The screen's layout elements.
         *
         * @return iterable
         * @throws ReflectionException
         */
        public function layout(): iterable
        {
            return [
                Layout::modal('createOrUpdateSite', [
                    Layout::rows([
                        Switcher::make('site.active')
                            ->title('Активность сайта')
                            ->sendTrueOrFalse(),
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
                ])
                    ->async('asyncGetSite')
                    ->title('Добавление сайта'),
                Layout::table('sites', [
                    TD::make('active', 'Активность')
                        ->usingComponent(Boolean::class)
                        ->width(100),
                    TD::make('name', 'Название')
                        ->sort()
                        ->filter(Input::make())->render(function ($site) {
                            return ModalToggle::make($site->name)
                                ->modal('createOrUpdateSite')
                                ->method('createOrUpdateSite')
                                ->parameters([
                                    'id' => $site->id
                                ]);
                        }),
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
                                ModalToggle::make(__('Edit'))
                                    ->modal('createOrUpdateSite')
                                    ->method('createOrUpdateSite')
                                    ->parameters([
                                        'id' => $site->id
                                    ])
                                    ->icon('pencil'),
                                Button::make(__('Delete'))
                                    ->icon('trash')
                                    ->method('removeSite', [
                                        'id' => $site->id,
                                    ]),
                            ])),
                ])
            ];
        }

        public function asyncGetSite(Request $request) {
            return [
                'site' => Site::find($request->id)
            ];
        }

        /**
         * Create site
         *
         * @param Request $request
         * @return RedirectResponse
         */
        public function createOrUpdateSite(Request $request) {
            $site = Site::where('id', $request->id)->firstOrNew();
            $site->fill($request->site)->save();

            $message = 'Новый сайт успешно ';
            $message .= $request->id ? ' обновлён' : ' добавлен';
            Alert::success($message);

            return redirect()->route('platform.monitoring');
        }

        /**
         * Remove site
         *
         * @param Site $site
         * @param Request $request
         * @return RedirectResponse
         */
        public function removeSite(Site $site, Request $request) {
            $site->find($request->id)->delete();

            Alert::info('Cайт успешно удалён.');

            return redirect()->route('platform.monitoring');
        }
    }
