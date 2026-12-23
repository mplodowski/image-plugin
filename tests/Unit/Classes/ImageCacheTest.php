<?php

use Illuminate\Support\Facades\Validator;
use Renatio\Image\Classes\ImageCache;
use Renatio\Image\Classes\ImageManipulation;
use Renatio\Image\Models\Settings;

it('writes to the project whatever the current directory is', function () {
    $image = createImage('photo.jpg');
    $directory = getcwd();
    chdir(sandbox('source'));

    try {
        $url = (new ImageManipulation)->greyscale($image);
    } finally {
        chdir($directory);
    }

    expect(cachedPath($url))->toBeFile();
});

it('leaves nothing behind when writing fails', function () {
    $write = function (string $path) {
        file_put_contents($path, 'half of an image');

        throw new RuntimeException;
    };

    expect(fn () => (new ImageCache)->store('photo.jpg', $write))->toThrow(RuntimeException::class)
        ->and(cachedImages())->toBeEmpty();
});

it('clears only the images it created', function () {
    (new ImageManipulation)->greyscale(createImage('photo.jpg'));
    file_put_contents(sandbox('cache/uploaded.jpg'), 'uploaded');

    expect((new ImageCache)->clear())->toBe(1)
        ->and(cachedImages())->toBe(['uploaded.jpg']);
});

it('rejects a cache directory outside the project', function (string $directory, bool $accepted) {
    $rules = array_intersect_key((new Settings)->rules, ['directory' => null]);

    expect(Validator::make(['directory' => $directory], $rules)->passes())->toBe($accepted);
})->with([
    'project root' => ['/', false],
    'current directory' => ['./', false],
    'parent directory' => ['storage/../../other', false],
    'default' => ['storage/app/uploads/public/manipulations/', true],
]);
