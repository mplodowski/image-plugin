<?php

namespace Renatio\Image\Classes;

use GdImage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use October\Rain\Database\Attach\File;
use Renatio\Image\Jobs\OptimizeImageJob;
use Renatio\Image\Models\Settings;
use RuntimeException;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Constraint;
use Spatie\Image\Enums\CropPosition;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\Unit;
use Spatie\Image\Image;
use Throwable;

class ImageManipulation
{
    protected const MAX_DIMENSION = 10000;

    public function __construct(
        protected ImageCache $cache = new ImageCache,
        protected ImageOptimizer $optimizer = new ImageOptimizer,
    ) {
    }

    public function brightness(string|File|null $image, int $brightness): ?string
    {
        $this->validateRange($brightness, -100, 100, 'brightness');

        return $this->handle($image, 'brightness', [$brightness]);
    }

    public function contrast(string|File|null $image, float $level): ?string
    {
        $this->validateRange($level, -100, 100, 'contrast');

        return $this->handle($image, 'contrast', [$level]);
    }

    public function gamma(string|File|null $image, float $gamma): ?string
    {
        $this->validateRange($gamma, 0.1, 9.99, 'gamma');

        return $this->handle($image, 'gamma', [$gamma]);
    }

    public function colorize(string|File|null $image, int $red, int $green, int $blue): ?string
    {
        $this->validateRange($red, -100, 100, 'red');
        $this->validateRange($green, -100, 100, 'green');
        $this->validateRange($blue, -100, 100, 'blue');

        return $this->handle($image, 'colorize', [$red, $green, $blue]);
    }

    public function blur(string|File|null $image, int $blur): ?string
    {
        $this->validateRange($blur, 0, 100, 'blur');

        return $this->handle($image, 'blur', [$blur]);
    }

    public function pixelate(string|File|null $image, int $pixelate = 50): ?string
    {
        $this->validateRange($pixelate, 1, 1000, 'pixelate');

        return $this->handle($image, 'pixelate', [$pixelate]);
    }

    public function greyscale(string|File|null $image): ?string
    {
        return $this->handle($image, 'greyscale');
    }

    public function sepia(string|File|null $image): ?string
    {
        return $this->handle($image, 'sepia');
    }

    public function sharpen(string|File|null $image, float $amount): ?string
    {
        $this->validateRange($amount, 0, 100, 'sharpen');

        return $this->handle($image, 'sharpen', [$amount]);
    }

    public function fit(string|File|null $image, int $width, ?int $height = null, string $mode = 'contain'): ?string
    {
        $this->validateDimensions($width, $height);

        $fit = Fit::tryFrom($mode) ?? $this->rejectValue('fit mode', $mode);

        if ($height === null) {
            return $this->handle($image, 'width', [$width, $this->widthConstraints($fit)]);
        }

        return $this->handle($image, 'fit', [$fit, $width, $height]);
    }

    public function crop(string|File|null $image, int $width, int $height, string $position = 'center'): ?string
    {
        $this->validateDimensions($width, $height);

        $cropPosition = CropPosition::tryFrom(Str::camel($position)) ?? $this->rejectValue('crop position', $position);

        return $this->handle($image, 'crop', [$width, $height, $cropPosition]);
    }

    public function canvas(
        string|File|null $image,
        int $width,
        int $height,
        string $position = 'center',
        string $color = '#ffffff',
    ): ?string {
        $this->validateDimensions($width, $height);

        $alignPosition = AlignPosition::tryFrom($position) ?? $this->rejectValue('canvas position', $position);

        return $this->handle($image, 'resizeCanvas', [$width, $height, $alignPosition, false, $color]);
    }

    public function background(string|File|null $image, string $color): ?string
    {
        return $this->handle($image, 'background', [$color]);
    }

    /**
     * @param  array{size?: int, color?: string, x?: int, y?: int, angle?: int, width?: int, font?: string}  $options
     */
    public function text(string|File|null $image, string $text, array $options = []): ?string
    {
        $size = (int) ($options['size'] ?? 48);

        $this->validateRange($size, 1, 1000, 'text size');

        $font = new SourceFile(
            $options['font'] ?? (Settings::option('text_font') ?: config('renatio.image::manipulations.text_font')),
        );

        $arguments = [
            'text' => $text,
            'fontSize' => $size,
            'color' => (string) ($options['color'] ?? 'ffffff'),
            'x' => (int) ($options['x'] ?? 20),
            'y' => (int) ($options['y'] ?? $size + 20),
            'angle' => (int) ($options['angle'] ?? 0),
            'width' => (int) ($options['width'] ?? 0),
            'fontPath' => $font,
        ];

        return $this->handle($image, 'text', $arguments);
    }

    public function watermark(
        string|File|null $image,
        string|File|null $watermarkImage = null,
        array $options = [],
    ): ?string {
        $arguments = $this->watermarkArguments($options);

        if ($arguments['alpha'] === 0) {
            return (new SourceFile($image))->url();
        }

        $watermark = new SourceFile($watermarkImage ?? Settings::option('watermark'));

        return $this->handle($image, 'watermark', [...$arguments, 'watermarkImage' => $watermark]);
    }

    public function webp(string|File|null $image): ?string
    {
        return $this->handle($image, 'format', ['webp']);
    }

    public function optimize(string|File|null $image): ?string
    {
        return $this->handle($image, 'optimize');
    }

    public function quality(string|File|null $image, int $quality): ?string
    {
        $this->validateRange($quality, 0, 100, 'quality');

        return $this->handle($image, 'quality', [$quality]);
    }

    public function base64(
        string|File|null $image,
        string $imageFormat = 'jpeg',
        bool $prefixWithFormat = true,
    ): ?string {
        return $this->read($image, fn (string $path) => $this->load($path)->base64($imageFormat, $prefixWithFormat));
    }

    public function getWidth(string|File|null $image): ?int
    {
        return $this->read($image, fn (string $path) => $this->load($path)->getWidth());
    }

    public function getHeight(string|File|null $image): ?int
    {
        return $this->read($image, fn (string $path) => $this->load($path)->getHeight());
    }

    public function getFileSize(string|File|null $image): ?int
    {
        return $this->read($image, fn (string $path) => filesize($path));
    }

    /**
     * @param  array<int|string, mixed>  $arguments  arguments of the Spatie\Image\Image method named by $manipulation
     */
    protected function handle(
        string|File|null $image,
        string $manipulation,
        array $arguments = [],
    ): ?string {
        $source = new SourceFile($image);

        try {
            if (! $source->exists() || $source->isProtected()) {
                return $source->url();
            }

            $extension = $manipulation === 'format' ? $arguments[0] : $source->extension();
            $cacheKey = $this->replaceFiles($arguments, fn (SourceFile $file) => $file->fingerprint());
            $fileName = $this->cache->fileName($source, $manipulation, $cacheKey, $extension);

            if (! $this->cache->has($fileName)) {
                $this->generate($source, $fileName, $manipulation, $arguments);
            }

            return $this->cache->url($fileName);
        } catch (Throwable $e) {
            $this->logFailure($manipulation, $source, $e->getMessage());

            return $source->url();
        }
    }

    protected function generate(SourceFile $source, string $fileName, string $manipulation, array $arguments): void
    {
        $optimizes = $manipulation === 'optimize' || Settings::option('optimize_after_manipulation');
        $queues = Settings::option('queue_optimization');
        $quality = $manipulation === 'quality' ? $arguments[0] : null;

        $this->cache->store($fileName, function (string $path) use ($source, $manipulation, $arguments, $optimizes, $queues, $quality) {
            $image = $this->load($source->path());

            $this->apply($image, $manipulation, $this->replaceFiles($arguments, fn (SourceFile $file) => $file->path()));

            $image->save($path);

            if ($optimizes && ! $queues) {
                $this->optimizer->optimize($path, $quality);
            }
        });

        if ($optimizes && $queues) {
            OptimizeImageJob::dispatch($this->cache->path($fileName), $quality);
        }
    }

    protected function apply(Image $image, string $manipulation, array $arguments): void
    {
        $this->prepareGdImage($image, blend: $manipulation === 'text');

        match ($manipulation) {
            'optimize' => null,
            'text' => $image->text(...$this->wrapText($image, $arguments)),
            default => $image->$manipulation(...$arguments),
        };
    }

    /**
     * GD cannot draw a color missing from the palette of an indexed image, and without blending it cuts transparent
     * outlines around the letters.
     */
    protected function prepareGdImage(Image $image, bool $blend): void
    {
        if ($image->image() instanceof GdImage) {
            imagepalettetotruecolor($image->image());
            imagealphablending($image->image(), $blend);
        }
    }

    /**
     * Image::text() would start the wrapped text with a space or an empty line.
     */
    protected function wrapText(Image $image, array $arguments): array
    {
        if ($arguments['width'] > 0) {
            $arguments['text'] = ltrim($image->wrapText(
                $arguments['text'],
                $arguments['fontSize'],
                $arguments['fontPath'],
                $arguments['angle'],
                $arguments['width'],
            ));
        }

        return [...$arguments, 'width' => 0];
    }

    /**
     * @param  callable(SourceFile): ?string  $replace
     */
    protected function replaceFiles(array $arguments, callable $replace): array
    {
        return array_map(function (mixed $argument) use ($replace) {
            if (! $argument instanceof SourceFile) {
                return $argument;
            }

            if (! $argument->exists()) {
                throw new RuntimeException("File not found: {$argument->url()}");
            }

            return $replace($argument);
        }, $arguments);
    }

    protected function load(string $path): Image
    {
        return Image::load($path);
    }

    protected function read(string|File|null $image, callable $read): mixed
    {
        $source = new SourceFile($image);

        try {
            return $source->exists() ? $read($source->path()) : null;
        } catch (Throwable $e) {
            $this->logFailure('read', $source, $e->getMessage());

            return null;
        }
    }

    protected function watermarkArguments(array $options): array
    {
        $option = fn (string $key) => $options[$key] ?? Settings::option("watermark_$key");
        $sizeUnit = Unit::tryFrom((string) $option('size_unit')) ?? Unit::Pixel;
        $fit = Fit::tryFrom((string) $option('fit')) ?? Fit::Contain;

        return [
            'position' => AlignPosition::tryFrom((string) $option('position')) ?? AlignPosition::BottomRight,
            'paddingX' => (int) $option('padding_x'),
            'paddingY' => (int) $option('padding_y'),
            'paddingUnit' => Unit::tryFrom((string) $option('padding_unit')) ?? Unit::Pixel,
            'width' => (int) $option('width'),
            'widthUnit' => $sizeUnit,
            'height' => (int) $option('height'),
            'heightUnit' => $sizeUnit,
            'fit' => $fit === Fit::FillMax ? Fit::Contain : $fit,
            'alpha' => (int) $option('alpha'),
        ];
    }

    /**
     * @return array<int, Constraint>
     */
    protected function widthConstraints(Fit $fit): array
    {
        return in_array($fit, [Fit::Max, Fit::Fill], true)
            ? [Constraint::PreserveAspectRatio, Constraint::DoNotUpsize]
            : [Constraint::PreserveAspectRatio];
    }

    protected function validateDimensions(int $width, ?int $height): void
    {
        $this->validateRange($width, 1, self::MAX_DIMENSION, 'width');
        $this->validateRange($height ?? 1, 1, self::MAX_DIMENSION, 'height');
    }

    protected function validateRange(int|float $value, int|float $min, int|float $max, string $parameter): void
    {
        if ($value < $min || $value > $max) {
            throw new InvalidArgumentException(
                "The $parameter value must be between $min and $max. Given: $value",
            );
        }
    }

    protected function rejectValue(string $parameter, string $value): never
    {
        throw new InvalidArgumentException("The $parameter is not supported. Given: $value");
    }

    protected function logFailure(string $manipulation, SourceFile $file, string $error): void
    {
        Log::error('Image manipulation failed', [
            'manipulation' => $manipulation,
            'path' => $file->url(),
            'error' => $error,
        ]);
    }
}
