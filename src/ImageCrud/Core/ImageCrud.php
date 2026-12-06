<?php

namespace ImageCrud\Core;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ImageCrud\Library\ImageMoo;

/**
 * Image CRUD for Laravel
 *
 * A Laravel library that creates an instant photo gallery CRUD automatically with just few lines of code.
 *
 * Copyright (C) 2011 through 2026  John Skoumbourdis.
 *
 * LICENSE
 *
 * Image CRUD for Laravel is released with the MIT license (license-mit.txt).
 * Please see the corresponding license file for details of these licenses.
 * You are free to use, modify and distribute this software, but all copyright information must remain.
 *
 * @package     ImageCrud
 * @copyright   Copyright (c) 2011 through 2026, John Skoumbourdis
 * @license     https://github.com/scoumbourdis/image-crud/blob/master/license-image-crud.txt
 * @version     1.0.0
 * @author      John Skoumbourdis <scoumbourdisj@gmail.com>
 */
class ImageCrud
{
    /** Image types that can be uploaded, mapped to the extension they are saved with. */
    protected const ALLOWED_IMAGE_TYPES = [
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
    ];

    protected ?string $table_name = null;
    protected ?string $priority_field = null;
    protected string $url_field = 'url';
    protected ?string $title_field = null;
    protected ?string $relation_field = null;
    protected string $subject = 'Record';
    protected string $image_path = '';
    protected string $primary_key = 'id';
    protected string $thumbnail_prefix = 'thumb__';
    protected ?string $base_uri = null;

    /** @var array<string, string> */
    protected array $css_files = [];

    /** @var array<string, string> */
    protected array $js_files = [];

    /* Unsetters */
    protected bool $unset_delete = false;
    protected bool $unset_upload = false;

    protected ?string $language = null;

    /** @var array<string, string> */
    protected array $lang_strings = [];

    protected Request $request;

    public function __construct(?Request $request = null)
    {
        $this->request = $request ?? request();
    }

    public function set_table(string $table_name): static
    {
        $this->table_name = $table_name;

        return $this;
    }

    public function set_relation_field(string $field_name): static
    {
        $this->relation_field = $field_name;

        return $this;
    }

    public function set_ordering_field(string $field_name): static
    {
        $this->priority_field = $field_name;

        return $this;
    }

    public function set_primary_key_field(string $field_name): static
    {
        $this->primary_key = $field_name;

        return $this;
    }

    public function set_subject(string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function set_url_field(string $url_field): static
    {
        $this->url_field = $url_field;

        return $this;
    }

    public function set_title_field(string $title_field): static
    {
        $this->title_field = $title_field;

        return $this;
    }

    /**
     * The folder, relative to the public path, where images are stored (e.g. "assets/uploads").
     */
    public function set_image_path(string $image_path): static
    {
        $this->image_path = trim($image_path, '/');

        return $this;
    }

    public function set_thumbnail_prefix(string $prefix): static
    {
        $this->thumbnail_prefix = $prefix;

        return $this;
    }

    /**
     * The URI of the page that shows the gallery (e.g. "admin/gallery").
     *
     * All the gallery operations (upload, delete, ordering...) are URIs below it.
     * When not set, it is taken from the static part of the current route's URI
     * (for "admin/gallery/{any?}" it is "admin/gallery"), or else from the first
     * two segments of the current URL.
     */
    public function set_base_url(string $uri): static
    {
        $this->base_uri = trim($uri, '/');

        return $this;
    }

    /**
     * Unsets the delete operation from the gallery
     */
    public function unset_delete(): static
    {
        $this->unset_delete = true;

        return $this;
    }

    /**
     * Unsets the upload functionality from the gallery
     */
    public function unset_upload(): static
    {
        $this->unset_upload = true;

        return $this;
    }

    public function set_css(string $css_file): static
    {
        $this->css_files[sha1($css_file)] = asset($css_file);

        return $this;
    }

    public function set_js(string $js_file): static
    {
        $this->js_files[sha1($js_file)] = asset($js_file);

        return $this;
    }

    /**
     * @return array<string, string>
     */
    public function get_css_files(): array
    {
        return $this->css_files;
    }

    /**
     * @return array<string, string>
     */
    public function get_js_files(): array
    {
        return $this->js_files;
    }

    /**
     * Simply set the language
     *
     * @example english
     */
    public function set_language(string $language): static
    {
        $this->language = $language;

        return $this;
    }

    /**
     * Just an alias to get_lang_string method
     */
    public function l(string $handle): string
    {
        return $this->get_lang_string($handle);
    }

    /**
     * Get the language string of the inserted string handle
     */
    public function get_lang_string(string $handle): string
    {
        return $this->lang_strings[$handle] ?? $handle;
    }

    /**
     * Load the language strings array from the language file
     */
    protected function _load_language(): void
    {
        $language = strtolower($this->language ?? (string) config('imagecrud.default_language', 'english'));

        // Only plain language names are accepted, so the name can never point outside the languages folder.
        if (! preg_match('/^[a-z][a-z\-]*$/', $language) || ! is_file($this->languages_path().$language.'.php')) {
            $language = 'english';
        }

        $this->language = $language;

        $lang = [];
        include $this->languages_path().$language.'.php';

        foreach ($lang as $handle => $lang_string) {
            if (! isset($this->lang_strings[$handle])) {
                $this->lang_strings[$handle] = $lang_string;
            }
        }
    }

    protected function languages_path(): string
    {
        return dirname(__DIR__, 3).'/Resources/languages/';
    }

    /**
     * @return array{output: string, js_files: array<string, string>, css_files: array<string, string>}
     */
    protected function get_layout(string $output): array
    {
        return [
            'output' => $output,
            'js_files' => $this->get_js_files(),
            'css_files' => $this->get_css_files(),
        ];
    }

    protected function _load_assets(): void
    {
        $assets = trim((string) config('imagecrud.assets_path', 'assets/image_crud'), '/');

        $this->set_css($assets.'/css/fineuploader.css');
        $this->set_css($assets.'/css/photogallery.css');
        $this->set_css($assets.'/css/colorbox.css');

        $this->set_js($assets.'/js/jquery-1.8.2.min.js');
        $this->set_js($assets.'/js/jquery-ui-1.9.0.custom.min.js');
        $this->set_js($assets.'/js/fineuploader-3.2.min.js');
        $this->set_js($assets.'/js/jquery.colorbox-min.js');
    }

    /**
     * The absolute folder where the images are stored, with a trailing slash.
     */
    protected function image_dir(): string
    {
        return rtrim(public_path($this->image_path), '/').'/';
    }

    /**
     * Only the file name of a stored value is ever used, so a value such as
     * "../../.env" in the database can never reach a file outside the image folder.
     */
    protected function safe_file_name(?string $value): string
    {
        return basename(str_replace('\\', '/', (string) $value));
    }

    protected function image_url(string $file_name): string
    {
        return asset($this->image_path.'/'.rawurlencode($file_name));
    }

    protected function _upload_file(): JsonResponse
    {
        $file = $this->request->file('qqfile');

        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return $this->upload_error('The file could not be uploaded.');
        }

        $max_kb = (int) config('imagecrud.max_file_size', 10240);
        if ($max_kb > 0 && $file->getSize() > $max_kb * 1024) {
            return $this->upload_error('The file is too large.');
        }

        // The type comes from the file's content, never from its name or the browser.
        $info = @getimagesize($file->getRealPath());
        if ($info === false || ! isset(static::ALLOWED_IMAGE_TYPES[$info[2]])) {
            return $this->upload_error('Only GIF, JPEG and PNG images are allowed.');
        }

        $max_pixels = (int) config('imagecrud.max_pixels', 40000000);
        if ($info[0] < 1 || $info[1] < 1 || ($max_pixels > 0 && $info[0] * $info[1] > $max_pixels)) {
            return $this->upload_error('The image dimensions are not allowed.');
        }

        $file_name = $this->new_file_name($file->getClientOriginalName(), static::ALLOWED_IMAGE_TYPES[$info[2]]);
        $path = $this->image_dir().$file_name;

        $file->move($this->image_dir(), $file_name);

        // Re-encode every upload: it limits the size and drops anything that is not image data
        // (EXIF metadata such as GPS position, or payloads appended to the file).
        $image = new ImageMoo();
        $image->load($path)
            ->resize((int) config('imagecrud.max_width', 1024), (int) config('imagecrud.max_height', 768))
            ->save($path, true);

        if ($image->errors || ! is_file($path)) {
            @unlink($path);

            return $this->upload_error('The image could not be processed.');
        }

        return new JsonResponse(['success' => true, 'file_name' => $file_name]);
    }

    protected function upload_error(string $message): JsonResponse
    {
        return new JsonResponse(['success' => false, 'error' => $message]);
    }

    protected function new_file_name(string $original_name, string $extension): string
    {
        $base = Str::slug(pathinfo($original_name, PATHINFO_FILENAME));
        $base = Str::limit($base !== '' ? $base : 'image', 80, '');

        do {
            $file_name = Str::lower(Str::random(6)).'-'.$base.'.'.$extension;
        } while (file_exists($this->image_dir().$file_name));

        return $file_name;
    }

    /**
     * A query on the table, limited to the current relation value when there is one.
     */
    protected function scoped_query(?string $relation_value)
    {
        $query = DB::table($this->table_name);

        if (! empty($this->relation_field) && $relation_value !== null) {
            $query->where($this->relation_field, '=', $relation_value);
        }

        return $query;
    }

    protected function _changing_priority(?string $relation_value): Response
    {
        if (empty($this->priority_field)) {
            abort(404);
        }

        $ids = $this->request->input('photos', []);
        if (! is_array($ids)) {
            abort(422);
        }

        DB::transaction(function () use ($ids, $relation_value) {
            $counter = 1;
            foreach ($ids as $photo_id) {
                if (! is_scalar($photo_id)) {
                    continue;
                }

                $this->scoped_query($relation_value)
                    ->where($this->primary_key, '=', (string) $photo_id)
                    ->update([$this->priority_field => $counter]);

                $counter++;
            }
        });

        return new Response('', 204);
    }

    protected function _insert_title(?string $relation_value): Response
    {
        if (empty($this->title_field)) {
            abort(404);
        }

        $primary_key = $this->request->input('primary_key');
        $value = $this->request->input('value', '');

        if (! is_scalar($primary_key) || ! is_scalar($value)) {
            abort(422);
        }

        $this->scoped_query($relation_value)
            ->where($this->primary_key, '=', (string) $primary_key)
            ->update([$this->title_field => (string) $value]);

        return new Response('', 204);
    }

    protected function _insert_table(string $file_name, ?string $relation_value = null): void
    {
        $insert = [$this->url_field => $file_name];

        // A new photo has no title yet. Give it an empty one: title columns are often NOT NULL
        // without a default, which MySQL in strict mode (Laravel's default) refuses to leave out.
        if (! empty($this->title_field)) {
            $insert[$this->title_field] = '';
        }

        if (! empty($this->relation_field) && $relation_value !== null) {
            $insert[$this->relation_field] = $relation_value;
        }

        DB::table($this->table_name)->insert($insert);
    }

    protected function _delete_file(string $id, ?string $relation_value): JsonResponse
    {
        $row = $this->scoped_query($relation_value)
            ->where($this->primary_key, '=', $id)
            ->first();

        if ($row === null) {
            abort(404);
        }

        $this->remove_files($this->safe_file_name($row->{$this->url_field}));

        $this->scoped_query($relation_value)
            ->where($this->primary_key, '=', $id)
            ->delete();

        return new JsonResponse(['success' => true]);
    }

    /**
     * Deletes an image and its thumbnail from the image folder.
     */
    protected function remove_files(string $file_name): void
    {
        if ($file_name === '') {
            return;
        }

        foreach ([$file_name, $this->thumbnail_prefix.$file_name] as $name) {
            if (is_file($this->image_dir().$name)) {
                unlink($this->image_dir().$name);
            }
        }
    }

    /**
     * @return array<int, object>
     */
    protected function _get_photos(?string $relation_value = null): array
    {
        $query = $this->scoped_query($relation_value);

        if (! empty($this->priority_field)) {
            $query->orderBy($this->priority_field);
        }

        $results = $query->get()->all();

        foreach ($results as $row) {
            $file_name = $this->safe_file_name($row->{$this->url_field});
            $thumbnail_name = $this->thumbnail_prefix.$file_name;

            if (! is_file($this->image_dir().$thumbnail_name) && is_file($this->image_dir().$file_name)) {
                $this->_create_thumbnail($file_name, $thumbnail_name);
            }

            $row->image_url = $this->image_url($file_name);
            $row->thumbnail_url = $this->image_url($thumbnail_name);
            $row->delete_url = $this->operation_url($relation_value, 'delete_file/'.rawurlencode((string) $row->{$this->primary_key}));
        }

        return $results;
    }

    protected function _create_thumbnail(string $file_name, string $thumbnail_name): void
    {
        $image = new ImageMoo();
        $image->load($this->image_dir().$file_name)
            ->resize_crop((int) config('imagecrud.thumbnail_width', 90), (int) config('imagecrud.thumbnail_height', 60))
            ->save($this->image_dir().$thumbnail_name, true);
    }

    /**
     * @return array<int, string>
     */
    protected function base_segments(): array
    {
        if ($this->base_uri !== null) {
            return array_values(array_filter(explode('/', $this->base_uri), 'strlen'));
        }

        $route = $this->request->route();
        if ($route instanceof Route) {
            $static = explode('{', $route->uri(), 2)[0];
            $segments = array_values(array_filter(explode('/', $static), 'strlen'));
            if ($segments !== []) {
                return $segments;
            }
        }

        return array_slice($this->request->segments(), 0, 2);
    }

    protected function operation_url(?string $relation_value, string $operation = ''): string
    {
        $parts = $this->base_segments();

        if ($relation_value !== null) {
            $parts[] = $relation_value;
        }

        if ($operation !== '') {
            $parts[] = $operation;
        }

        return url(implode('/', $parts));
    }

    protected function is_id(mixed $value): bool
    {
        return is_string($value) && $value !== '' && ctype_digit($value);
    }

    /**
     * Reads the requested operation from the URL, below the base URI:
     *
     *  (empty)                    the gallery
     *  ajax_list                  the photos list only
     *  upload_file                upload a photo (POST)
     *  delete_file/{id}           delete a photo (POST)
     *  ordering                   save the order of the photos (POST)
     *  insert_title               save the title of a photo (POST)
     *
     * With a relation field the same operations sit below the relation value: {relation}/upload_file...
     * The URL used by version 0.6 to upload with a relation (upload_file/{relation}) still works.
     */
    protected function getState(): ?object
    {
        $segments = array_slice($this->request->segments(), count($this->base_segments()));

        $relation_value = null;
        if (! empty($this->relation_field)) {
            if (isset($segments[0]) && $this->is_id($segments[0])) {
                $relation_value = array_shift($segments);
            } elseif (($segments[0] ?? null) === 'upload_file' && $this->is_id($segments[1] ?? null)) {
                $relation_value = $segments[1];
                $segments = ['upload_file'];
            } else {
                // Without its relation value the gallery has nothing to show.
                return null;
            }
        }

        $operation = $segments[0] ?? '';

        return match (true) {
            $operation === '' || $operation === 'ajax_list' => (object) [
                'name' => 'list',
                'ajax' => $operation === 'ajax_list',
                'relation_value' => $relation_value,
            ],
            $operation === 'upload_file' && count($segments) === 1 => (object) [
                'name' => 'upload_file',
                'relation_value' => $relation_value,
            ],
            $operation === 'delete_file' && count($segments) === 2 && $this->is_id($segments[1]) => (object) [
                'name' => 'delete_file',
                'id' => $segments[1],
                'relation_value' => $relation_value,
            ],
            ($operation === 'ordering' || $operation === 'insert_title') && count($segments) === 1 => (object) [
                'name' => $operation,
                'relation_value' => $relation_value,
            ],
            default => null,
        };
    }

    /**
     * Renders the gallery.
     *
     * For the gallery page it returns an array with the "output" HTML and the "js_files" and
     * "css_files" the page needs. For any other operation (AJAX list, upload, delete, ordering,
     * title) it throws an HttpResponseException that carries the response, which Laravel sends.
     *
     * @return array{output: string, js_files: array<string, string>, css_files: array<string, string>}|null
     */
    public function render(): ?array
    {
        if (empty($this->table_name)) {
            throw new \LogicException('ImageCrud: set the table with set_table() before render().');
        }

        $this->_load_language();

        $state = $this->getState();

        if ($state === null) {
            abort(404);
        }

        if ($state->name !== 'list' && ! $this->request->isMethod('post')) {
            $this->respond(new Response('', 405, ['Allow' => 'POST']));
        }

        switch ($state->name) {
            case 'list':
                $data = $this->list_view_data($state->relation_value);

                if ($state->ajax) {
                    $this->respond(new Response(view('imagecrud::photos', $data)->render()));
                }

                $this->_load_assets();

                return $this->get_layout(view('imagecrud::list', $data)->render());

            case 'upload_file':
                if ($this->unset_upload) {
                    abort(403, 'This user is not allowed to do this operation');
                }

                $response = $this->_upload_file();

                if ($response->getData()->success) {
                    $file_name = $response->getData()->file_name;
                    $this->_create_thumbnail($file_name, $this->thumbnail_prefix.$file_name);

                    try {
                        $this->_insert_table($file_name, $state->relation_value);
                        $response = new JsonResponse(['success' => true]);
                    } catch (\Throwable $e) {
                        // Without its row the image would stay on disk, never shown and never deleted.
                        $this->remove_files($file_name);
                        report($e);
                        $response = $this->upload_error('The image could not be saved.');
                    }
                }

                $this->respond($response);

            case 'delete_file':
                if ($this->unset_delete) {
                    abort(403, 'This user is not allowed to do this operation');
                }

                $this->respond($this->_delete_file($state->id, $state->relation_value));

            case 'ordering':
                $this->respond($this->_changing_priority($state->relation_value));

            case 'insert_title':
                $this->respond($this->_insert_title($state->relation_value));
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function list_view_data(?string $relation_value): array
    {
        return [
            'upload_url' => $this->operation_url($relation_value, 'upload_file'),
            'insert_title_url' => $this->operation_url($relation_value, 'insert_title'),
            'ajax_list_url' => $this->operation_url($relation_value, 'ajax_list'),
            'ordering_url' => $this->operation_url($relation_value, 'ordering'),
            'photos' => $this->_get_photos($relation_value),
            'primary_key' => $this->primary_key,
            'title_field' => $this->title_field,
            'unset_delete' => $this->unset_delete,
            'unset_upload' => $this->unset_upload,
            'has_priority_field' => $this->priority_field !== null,
            'csrf_token' => $this->csrf_token(),
            'lang' => $this->lang_strings,
        ];
    }

    protected function csrf_token(): ?string
    {
        return $this->request->hasSession() ? $this->request->session()->token() : null;
    }

    /**
     * @throws HttpResponseException
     */
    protected function respond(\Symfony\Component\HttpFoundation\Response $response): never
    {
        throw new HttpResponseException($response);
    }
}
