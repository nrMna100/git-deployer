<?php

    namespace App\Models;

    use Illuminate\Database\Eloquent\Model;
    use Orchid\Filters\Filterable;
    use Orchid\Screen\AsSource;

    class Project extends Model
    {
        use AsSource, Filterable;

        /**
         * The attributes that should be cast to native types.
         *
         * @var array
         */
        protected $casts = [
            'domains' => 'array',
            'email_verified_at' => 'datetime',
        ];

        /**
         * @var array
         */
        protected $fillable = [
            'repository',
            'template',
            'develop_domain',
            'domains',
            'cms',
            'git_store',
            'git_secret',
            'git_pull_url',
        ];

        /**
         * Name of columns to which http sorting can be applied
         *
         * @var array
         */
        protected $allowedSorts = [
            'repository',
            'template',
            'updated_at'
        ];
    }
