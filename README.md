# Laravel DataTables Html Plugin

[![Laravel 12.x](https://img.shields.io/badge/Laravel-12.x-orange.svg)](http://laravel.com)
[![Latest Stable Version](https://img.shields.io/packagist/v/yajra/laravel-datatables-html.svg)](https://packagist.org/packages/yajra/laravel-datatables-html)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/yajra/laravel-datatables-html/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/yajra/laravel-datatables-html/?branch=master)
[![Total Downloads](https://img.shields.io/packagist/dt/yajra/laravel-datatables-html.svg)](https://packagist.org/packages/yajra/laravel-datatables-html)
[![License](https://img.shields.io/github/license/mashape/apistatus.svg)](https://packagist.org/packages/yajra/laravel-datatables-html)

[![Continuous Integration](https://github.com/yajra/laravel-datatables-html/actions/workflows/continuous-integration.yml/badge.svg)](https://github.com/yajra/laravel-datatables-html/actions/workflows/continuous-integration.yml)
[![Static Analysis](https://github.com/yajra/laravel-datatables-html/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/yajra/laravel-datatables-html/actions/workflows/static-analysis.yml)
[![PHP Linting](https://github.com/yajra/laravel-datatables-html/actions/workflows/pint.yml/badge.svg)](https://github.com/yajra/laravel-datatables-html/actions/workflows/pint.yml)

This package is a plugin of [Laravel DataTables](https://github.com/yajra/laravel-datatables) for generating dataTables script using PHP.

## Requirements

- [Laravel 12.x](https://github.com/laravel/framework)
- [Laravel DataTables](https://github.com/yajra/laravel-datatables)

## Documentations

- [Laravel DataTables Documentation](http://yajrabox.com/docs/laravel-datatables)

## Laravel Version Compatibility

| Laravel       | Package |
|:--------------|:--------|
| 8.x and below | 4.x     |
| 9.x           | 9.x     |
| 10.x          | 10.x    |
| 11.x          | 11.x    |
| 12.x          | 12.x    |
| 13.x          | 13.x    |

## Quick Installation

`composer require yajra/laravel-datatables-html:^13`

#### Setup scripts with ViteJS

Set the default javascript type to `module` by setting `Builder::useVite()` in the `AppServiceProvider`.

```php
namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Yajra\DataTables\Html\Builder;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Builder::useVite();
    }
}
```

#### Publish Assets (Optional)

`$ php artisan vendor:publish --tag=datatables-html`

And that's it! Start building out some awesome DataTables!

## Server-side column callbacks

Define how to edit, filter, and order a column alongside its HTML options.

```php
use App\Models\User;
use Yajra\DataTables\Html\Column;

$column = Column::make('name', 'users.last_name')
    ->editColumn(fn (User $user) => $user->first_name.' '.$user->last_name)
    ->filterColumn(fn ($query, $keyword) => $query->where('users.last_name', 'like', $keyword.'%'))
    ->orderColumn(fn ($query, $direction) => $query->orderBy('users.last_name', $direction)
        ->orderBy('users.first_name', $direction));
```

The edit callback writes to the response `data` key (`name`). Filtering and ordering use the query `name` (`users.last_name`) on Eloquent and query builder tables. For a name like `users.last_name AS surname`, filtering uses `users.last_name` and ordering uses `surname`.

You can shorten calls with closures to `edit()`, `filter()`, and `order()`. Registered macros take precedence over these shortcuts. Strings and other attribute values keep their usual Fluent behavior. Use the full method names for string callables. Server-side callbacks stay out of the generated JavaScript.

The builder remembers explicit column selections even when every column is removed or denied. This prevents the Buttons service from restoring default columns in their place.

The [Buttons service](https://github.com/yajra/laravel-datatables-buttons#server-side-column-callbacks) registers these callbacks automatically when you use a compatible version. To build a response without the service, apply the callbacks before generating JSON.

```php
use Yajra\DataTables\Facades\DataTables;
use Yajra\DataTables\Html\Builder;

$builder = app(Builder::class)->columns([$column]);
$dataTable = DataTables::eloquent(User::query());
$builder->applyColumnCallbacks($dataTable);

return $dataTable->toJson();
```

## Contributing

Please see [CONTRIBUTING](https://github.com/yajra/laravel-datatables-html/blob/master/.github/CONTRIBUTING.md) for details.

## Security

If you discover any security related issues, please email [aqangeles@gmail.com](mailto:aqangeles@gmail.com) instead of using the issue tracker.

## Credits

- [Arjay Angeles](https://github.com/yajra)
- [All Contributors](https://github.com/yajra/laravel-datatables-html/graphs/contributors)

## License

The MIT License (MIT). Please see [License File](https://github.com/yajra/laravel-datatables-html/blob/master/LICENSE.md) for more information.
