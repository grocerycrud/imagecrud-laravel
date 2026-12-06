Image CRUD for Laravel
======================

[![Total Downloads](https://poser.pugx.org/grocerycrud/imagecrud-laravel/downloads.png)](https://packagist.org/packages/grocerycrud/imagecrud-laravel)

Image CRUD turns a database table into a complete photo gallery manager (upload, thumbnails, ordering, titles and delete) with just a few lines of code. It follows the same idea as [Grocery CRUD](https://www.grocerycrud.com/).

## Features

- Upload several photos at the same time, with drag and drop
- Thumbnails are created and cropped automatically
- Large images are resized automatically (1024 x 768 by default)
- Reorder the photos by dragging them
- Edit a title for each photo
- Delete photos
- File names with special characters are renamed safely
- Galleries that belong to a record (a relation id taken from the URL)
- Multilingual (English, Greek, Brazilian Portuguese, Romanian, Russian, Turkish, Ukrainian)

## Requirements

- PHP 8.2 or newer, with the GD extension
- Laravel 12 or 13

## Installation

```bash
composer require grocerycrud/imagecrud-laravel
```

Publish the JavaScript and CSS files to `public/assets/image_crud`:

```bash
php artisan vendor:publish --tag=imagecrud-assets
```

Optionally publish the configuration (`config/imagecrud.php`), to change the language, the upload limits or the image sizes:

```bash
php artisan vendor:publish --tag=imagecrud-config
```

Create the folder where the photos are stored, for example `public/assets/uploads`, and make it writable by the web server.

## Usage

A table for the photos, for example:

```php
Schema::create('photos', function (Blueprint $table) {
    $table->id();
    $table->string('url');                     // the file name
    $table->text('title')->nullable();         // optional: editable titles
    $table->integer('priority')->nullable();   // optional: ordering
});
```

A route that accepts the gallery URL and everything below it (uploads, delete, ordering...):

```php
use App\Http\Controllers\GalleryController;

Route::match(['get', 'post'], 'gallery/{any?}', [GalleryController::class, 'index'])
    ->where('any', '.*')
    ->middleware('auth');
```

The controller:

```php
use ImageCrud\Core\ImageCrud;

class GalleryController extends Controller
{
    public function index()
    {
        $output = (new ImageCrud())
            ->set_table('photos')
            ->set_primary_key_field('id')
            ->set_url_field('url')
            ->set_title_field('title')
            ->set_ordering_field('priority')
            ->set_image_path('assets/uploads')
            ->render();

        return view('gallery', $output);
    }
}
```

`render()` returns `output` (the gallery HTML), `js_files` and `css_files`. For the AJAX operations it sends the response itself. A minimal `gallery.blade.php`:

```blade
<html>
<head>
    @foreach ($css_files as $file)
        <link rel="stylesheet" href="{{ $file }}">
    @endforeach
    @foreach ($js_files as $file)
        <script src="{{ $file }}"></script>
    @endforeach
</head>
<body>
    {!! $output !!}
</body>
</html>
```

### Options

| Method | Description |
| --- | --- |
| `set_table($table)` | The table of the photos (required). |
| `set_image_path($path)` | The folder of the photos, relative to `public/`. |
| `set_url_field($field)` | The column with the file name. Default `url`. |
| `set_primary_key_field($field)` | The primary key. Default `id`. |
| `set_title_field($field)` | Shows an editable title for each photo. |
| `set_ordering_field($field)` | Lets the user reorder the photos. |
| `set_relation_field($field)` | One gallery per related record: the id is taken from the URL, e.g. `gallery/22`. |
| `set_thumbnail_prefix($prefix)` | Prefix of the thumbnail files. Default `thumb__`. |
| `set_language($language)` | e.g. `greek`. Default from `config/imagecrud.php`. |
| `set_base_url($uri)` | The gallery URI, when it cannot be read from the route (e.g. a route with parameters before the gallery). |
| `unset_upload()` | Removes uploading. |
| `unset_delete()` | Removes deleting. |

## Security

- Put the gallery route behind your own authentication and authorization (for example `auth` middleware or a policy). With a relation field, check that the user may manage the related record: Image CRUD only makes sure that every change stays inside that record's gallery.
- Keep the route in the `web` middleware group: every change is a POST request protected by Laravel's CSRF token.
- Uploads are checked by their content (GIF, JPEG or PNG only), limited in file size and in pixels, renamed, and re-encoded, which also removes metadata such as GPS location.

## Upgrading from 0.x (Laravel 4)

- Register the routes with `Route::match(['get', 'post'], 'your-uri/{any?}', ...)->where('any', '.*')`.
- Publish the assets again with `php artisan vendor:publish --tag=imagecrud-assets`.
- Delete, ordering and title changes are now POST requests with a CSRF token.

## License

Image CRUD is released under the MIT license ([license-mit.txt](license-mit.txt)); the GPL v3 text is also included ([license-gpl3.txt](license-gpl3.txt)). Uploads use [Fine Uploader](https://fineuploader.com/).

More information: https://www.grocerycrud.com/v1.x/image-crud
