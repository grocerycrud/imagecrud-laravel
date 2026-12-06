<?php

return [
    // The default language. For all the languages see the Resources/languages folder of the package.
    'default_language' => 'english',

    // Where the package's CSS, JS and images are published, relative to the public folder
    // (php artisan vendor:publish --tag=imagecrud-assets).
    'assets_path' => 'assets/image_crud',

    // The largest file that can be uploaded, in kilobytes (0 for no limit besides PHP's own).
    'max_file_size' => 10240,

    // The largest image, in pixels (width x height), that is accepted. Larger images are refused
    // before they are decoded, so a small file cannot make the server use a lot of memory.
    'max_pixels' => 40000000,

    // Uploaded images are resized to fit in these dimensions.
    'max_width' => 1024,
    'max_height' => 768,

    // The size of the thumbnails.
    'thumbnail_width' => 90,
    'thumbnail_height' => 60,
];
