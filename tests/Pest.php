<?php

use Illuminate\Support\Facades\File;
use Renatio\Image\Tests\TestCase;
use System\Behaviors\SettingsModel;

const SANDBOX = 'storage/temp/renatio-image-tests';

uses(TestCase::class)
    ->beforeEach(function () {
        $this->setUpOctoberPlugin();

        File::deleteDirectory(sandbox());
        File::makeDirectory(sandbox('source'), 0755, true);

        imageSettings(['directory' => Str::after(sandbox('cache'), base_path() . '/'), 'optimize_after_manipulation' => false]);
    })
    ->afterEach(function () {
        File::deleteDirectory(sandbox());

        $this->tearDownOctoberPlugin();
    })
    ->in(__DIR__);

function sandbox(string $path = ''): string
{
    return base_path(rtrim(SANDBOX . '-' . getmypid() . '/' . $path, '/'));
}

function imageSettings(array $settings): void
{
    foreach ($settings as $key => $value) {
        config()->set("renatio.image::manipulations.$key", $value);
    }

    SettingsModel::clearInternalCache();
}

function createImage(string $name, int $width = 200, int $height = 100, array $color = [200, 80, 40]): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, ...$color));

    str_ends_with(strtolower($name), 'png') ? imagepng($image, sandbox("source/$name")) : imagejpeg($image, sandbox("source/$name"), 95);

    return Str::after(sandbox("source/$name"), base_path() . '/');
}

function cachedPath(string $url): string
{
    return base_path(rawurldecode(parse_url($url, PHP_URL_PATH)));
}

function cachedImages(): array
{
    return array_map('basename', glob(sandbox('cache/*')));
}
