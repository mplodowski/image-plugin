<?php

use Renatio\Image\Classes\ImageOptimizer;
use Spatie\ImageOptimizer\Optimizers\Jpegoptim;

function optimizers(array $settings, ?int $quality = null): array
{
    imageSettings($settings);

    return (fn () => $this->chain($quality)->getOptimizers())->call(new ImageOptimizer);
}

function jpegoptimOptions(array $settings, ?int $quality = null): array
{
    return collect(optimizers($settings, $quality))->whereInstanceOf(Jpegoptim::class)->first()->options;
}

it('looks for the binaries in the configured directory or on the system PATH', function (?string $setting, string $path) {
    $paths = array_map(fn ($optimizer) => $optimizer->binaryPath, optimizers(['binary_path' => $setting]));

    expect($paths)->not->toBeEmpty()->each->toBe($path);
})->with([
    'not set' => [null, ''],
    'set' => ['/usr/local/bin', '/usr/local/bin/'],
]);

it('keeps the metadata when stripping is off', function () {
    expect(jpegoptimOptions(['strip_metadata' => true]))->toContain('--strip-all')
        ->and(jpegoptimOptions(['strip_metadata' => false]))->not->toContain('--strip-all');
});

it('prefers the requested quality over the setting', function () {
    expect(jpegoptimOptions(['optimizer_quality' => 70]))->toContain('-m70')
        ->and(jpegoptimOptions(['optimizer_quality' => 70], 95))->toContain('-m95');
});
