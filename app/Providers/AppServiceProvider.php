<?php

namespace App\Providers;

use App;
use App\Models\Sale;
use App\Models\Language;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        Schema::defaultStringLength(191);
        $this->app->bind(\App\ViewModels\ISmsModel::class, \App\ViewModels\SmsModel::class);

        try {
            $schemaState = Cache::remember('app.schema.translations_available', 3600, function () {
                return [
                    'translations' => Schema::hasTable('translations'),
                    'language_default' => Schema::hasTable('languages') && Schema::hasColumn('languages', 'is_default'),
                ];
            });
        } catch (\Throwable $e) {
            $schemaState = ['translations' => false, 'language_default' => false];
        }

        if ($schemaState['translations']) {
            if ($schemaState['language_default'])
                $language = Language::getDefaultLanguage();

            if (isset($language)) {
                $translations = DB::table('translations')
                    ->where('locale', $language->language)
                    ->get()
                    ->mapWithKeys(function ($item) {
                        return [$item->group . '.' . $item->key => $item->value];
                    })
                    ->toArray();
                    
                if (!empty($translations)) {
                    app('translator')->addLines($translations, $language->language);
                }
            }
        }

        View::composer('*', function ($view) {
            $role = Auth::user() ? Role::find(Auth::user()->role_id) : null;
            
            if ($role && ($role->hasPermissionTo('online-sales-index') || $role->hasPermissionTo('delivery'))) {
                $newOrdersCount = Sale::where('sale_type', 'website')->where('sale_status', 0)
                    ->whereHas('tracking', function ($q) {
                        $q->where('current_status', 'pending');
                    })->count();
                $view->with('newOrdersCount', $newOrdersCount);
            } else {
                $view->with('newOrdersCount', 0);
            }
        });
    }
}
