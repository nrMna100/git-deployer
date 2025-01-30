<?php

    namespace App\Models;

    use Illuminate\Database\Eloquent\Model;
    use Orchid\Filters\Types\Where;
    use Orchid\Screen\AsSource;
    use Orchid\Filters\Filterable;

    class Site extends Model
    {
        use AsSource, Filterable;

        /**
         * @var array
         */
        protected $fillable = [
            'name',
            'url',
            'telegram_id',
            'response_code',
            'response_status',
            'active'
        ];

        protected $casts = [
            'active' => 'boolean'
        ];

        /**
         * Name of columns to which http sorting can be applied
         *
         * @var array
         */
        protected $allowedSorts = [
            'name',
            'url',
            'response_code',
            'response_status'
        ];

        /**
         * Name of columns to which http filter can be applied
         *
         * @var array
         */
        protected $allowedFilters = [
            'name' => Where::class,
            'url' => Where::class,
            'telegram_id' => Where::class,
            'response_code' => Where::class,
            'response_status' => Where::class,
        ];
    }
