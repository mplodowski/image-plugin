<?php

use Illuminate\Support\Facades\Bus;
use Renatio\Image\Classes\ImageCache;
use Renatio\Image\Classes\ImageManipulation;
use Renatio\Image\Classes\ImageOptimizer;
use Renatio\Image\Jobs\OptimizeImageJob;
use Spatie\Image\Image;
use System\Models\File;

function recordingOptimizer(): ImageOptimizer
{
    return new class extends ImageOptimizer
    {
        public array $qualities = [];

        public function optimize(string $path, ?int $quality = null): void
        {
            $this->qualities[] = $quality;
        }
    };
}

function gdManipulation(ImageOptimizer $optimizer = new ImageOptimizer): ImageManipulation
{
    return new class(optimizer: $optimizer) extends ImageManipulation
    {
        protected function load(string $path): Image
        {
            return Image::useImageDriver('gd')->loadFile($path);
        }
    };
}

function createAnimation(string $name): string
{
    $path = sandbox("source/$name");
    $animation = new Imagick;

    foreach (['red', 'green', 'blue'] as $color) {
        $frame = new Imagick;
        $frame->newImage(200, 100, $color);
        $frame->setImageFormat('gif');
        $animation->addImage($frame);
    }

    file_put_contents($path, $animation->getImagesBlob());

    return $path;
}

function firstTextColumn(string $url, int $top, int $bottom): ?int
{
    $image = imagecreatefrompng(cachedPath($url));

    foreach (range(0, imagesx($image) - 1) as $x) {
        foreach (range($top, $bottom) as $y) {
            if ((imagecolorat($image, $x, $y) & 0xFF) > 200) {
                return $x;
            }
        }
    }

    return null;
}

function pixelHash(string $url): string
{
    ob_start();
    imagegd(imagecreatefrompng(cachedPath($url)));

    return md5(ob_get_clean());
}

function textBox(string $url): array
{
    $image = imagecreatefrompng(cachedPath($url));
    $columns = $rows = [];

    foreach (range(0, imagesx($image) - 1) as $x) {
        foreach (range(0, imagesy($image) - 1) as $y) {
            if ((imagecolorat($image, $x, $y) & 0xFF) > 128) {
                $columns[] = $x;
                $rows[] = $y;
            }
        }
    }

    return [min($columns), max($columns), min($rows), max($rows)];
}

describe('filters', function () {
    it('writes a readable image of the expected size', function (string $method, array $arguments, array $size) {
        $url = (new ImageManipulation)->$method(createImage('photo.jpg'), ...$arguments);

        [$width, $height] = getimagesize(cachedPath($url));

        expect($url)->toContain('/cache/photo-')
            ->and([$width, $height])->toBe($size);
    })->with([
        'brightness' => ['brightness', [30], [200, 100]],
        'contrast' => ['contrast', [30], [200, 100]],
        'gamma' => ['gamma', [1.5], [200, 100]],
        'colorize' => ['colorize', [30, -20, 0], [200, 100]],
        'blur' => ['blur', [10], [200, 100]],
        'pixelate' => ['pixelate', [20], [200, 100]],
        'greyscale' => ['greyscale', [], [200, 100]],
        'sepia' => ['sepia', [], [200, 100]],
        'sharpen' => ['sharpen', [20], [200, 100]],
        'fit by width' => ['fit', [100], [100, 50]],
        'fit enlarging by width' => ['fit', [400], [400, 200]],
        'fit never enlarging by width' => ['fit', [400, null, 'max'], [200, 100]],
        'fit stretch by width' => ['fit', [100, null, 'stretch'], [100, 50]],
        'fit fill-max by width' => ['fit', [400, null, 'fill-max'], [400, 200]],
        'fit fill-max' => ['fit', [400, 400, 'fill-max'], [400, 400]],
        'fit crop' => ['fit', [60, 60, 'crop'], [60, 60]],
        'crop' => ['crop', [50, 40, 'top-left'], [50, 40]],
        'canvas' => ['canvas', [300, 300, 'center', '#000000'], [300, 300]],
        'background' => ['background', ['#ffffff'], [200, 100]],
        'text' => ['text', ['Zażółć', ['size' => 20]], [200, 100]],
        'webp' => ['webp', [], [200, 100]],
        'quality' => ['quality', [50], [200, 100]],
        'optimize' => ['optimize', [], [200, 100]],
    ]);

    it('fills transparent areas with the background color', function () {
        $image = imagecreatetruecolor(10, 10);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagepng($image, sandbox('source/logo.png'));

        $url = (new ImageManipulation)->background(sandbox('source/logo.png'), '#ff0000');
        $result = imagecreatefrompng(cachedPath($url));

        expect(imagecolorsforindex($result, imagecolorat($result, 5, 5)))
            ->toBe(['red' => 255, 'green' => 0, 'blue' => 0, 'alpha' => 0]);
    });

    it('draws the text on the image', function () {
        $image = createImage('photo.jpg', 200, 100, [0, 0, 0]);

        $url = (new ImageManipulation)->text($image, 'WWWW', ['size' => 60, 'x' => 0, 'y' => 80]);
        $result = imagecreatefromjpeg(cachedPath($url));
        $colors = array_map(fn (int $x) => imagecolorat($result, $x, 60) & 0xFF, range(0, 199));

        expect(max($colors))->toBeGreaterThan(200);
    });

    it('starts wrapped text at the same place as unwrapped text', function (ImageManipulation $manipulation) {
        $image = createImage('photo.png', 300, 200, [0, 0, 0]);
        $options = ['size' => 30, 'x' => 20, 'y' => 40];

        $plain = $manipulation->text($image, 'HH', $options);
        $wrapped = $manipulation->text($image, 'HH HH HH HH', [...$options, 'width' => 150]);
        $longWord = $manipulation->text($image, 'HHHHHHHH HH', [...$options, 'width' => 50]);

        expect(firstTextColumn($wrapped, 20, 35))->toBe(firstTextColumn($plain, 20, 35))
            ->and(firstTextColumn($longWord, 20, 35))->toBe(firstTextColumn($plain, 20, 35));
    })->with([
        'Imagick' => fn () => new ImageManipulation,
        'GD' => fn () => gdManipulation(),
    ]);

    it('scales a very wide image by width', function (string $fit) {
        $url = (new ImageManipulation)->fit(createImage('line.png', 2000, 1), 100, null, $fit);

        expect(array_slice(getimagesize(cachedPath($url)), 0, 2))->toBe([100, 1]);
    })->with(['contain', 'max', 'crop']);

    it('keeps the proportions when the calculated height exceeds the limit', function () {
        $url = (new ImageManipulation)->fit(createImage('banner.png', 10, 300), 1000);

        expect(array_slice(getimagesize(cachedPath($url)), 0, 2))->toBe([333, 9990]);
    });

    it('saves one frame of an animation in a format without animations', function () {
        $image = createAnimation('animation.jpg');

        $url = (new ImageManipulation)->greyscale($image);

        expect(cachedPath($url))->toBeFile()
            ->and(cachedImages())->toHaveCount(1);
    })->skip(! extension_loaded('imagick'), 'GD does not support animations.');

    it('keeps the palette of an image that GD only saves again', function (string $method, array $arguments) {
        $palette = imagecreate(40, 40);
        imagecolortransparent($palette, imagecolorallocate($palette, 4, 2, 4));
        imagefilledrectangle($palette, 10, 10, 30, 30, imagecolorallocate($palette, 200, 80, 40));
        imagegif($palette, sandbox('source/logo.gif'));
        imagepng($palette, sandbox('source/logo.png'));

        $manipulation = gdManipulation(recordingOptimizer());
        $gif = $manipulation->$method(sandbox('source/logo.gif'), ...$arguments);
        $png = $manipulation->$method(sandbox('source/logo.png'), ...$arguments);
        $result = imagecreatefromgif(cachedPath($gif));

        expect(imagecolorsforindex($result, imagecolorat($result, 0, 0))['alpha'])->toBe(127)
            ->and(imageistruecolor(imagecreatefrompng(cachedPath($png))))->toBeFalse();
    })->with([
        'optimize' => ['optimize', []],
        'quality' => ['quality', [80]],
    ]);

    it('wraps only the words that do not fit', function (ImageManipulation $manipulation) {
        $image = createImage('photo.png', 300, 300, [0, 0, 0]);
        $options = ['size' => 20, 'x' => 0, 'y' => 40];

        $wrapped = $manipulation->text($image, 'HHHHHHHHHHHH HH HH HHHHHH', [...$options, 'width' => 100]);
        $expected = $manipulation->text($image, "HHHHHHHHHHHH\nHH HH\nHHHHHH", $options);

        expect(pixelHash($wrapped))->toBe(pixelHash($expected));
    })->with([
        'Imagick' => fn () => new ImageManipulation,
        'GD' => fn () => gdManipulation(),
    ]);

    it('draws text on every frame of an animation', function () {
        $image = createAnimation('animation.gif');

        $result = new Imagick(cachedPath((new ImageManipulation)->text($image, 'HH')));
        $colors = [];

        foreach ($result->coalesceImages() as $frame) {
            $colors[] = $frame->getImageColors();
        }

        expect($colors)->toHaveCount(3)->each->toBeGreaterThan(1);
    })->skip(! extension_loaded('imagick'), 'GD does not support animations.');

    it('draws the same text with GD and Imagick', function (array $options) {
        $image = createImage('photo.png', 300, 300, [0, 0, 0]);
        $options += ['size' => 40, 'x' => 100, 'y' => 120];

        $gd = textBox(gdManipulation()->text($image, 'HH HH', $options));
        (new ImageCache)->clear();
        $imagick = textBox((new ImageManipulation)->text($image, 'HH HH', $options));

        foreach ($gd as $side => $position) {
            expect($position)->toEqualWithDelta($imagick[$side], 3);
        }
    })->with([
        'horizontal' => [[]],
        'rotated' => [['angle' => 45]],
        'rotated and wrapped' => [['angle' => 45, 'width' => 80]],
    ])->skip(! extension_loaded('imagick'), 'Compares both drivers.');

    it('keeps an opaque image opaque when GD draws text on it', function () {
        $url = gdManipulation()->text(createImage('photo.png'), 'WAVE', ['size' => 40, 'x' => 5, 'y' => 60]);
        $result = imagecreatefrompng(cachedPath($url));
        $alpha = fn (int $x, int $y) => (imagecolorat($result, $x, $y) >> 24) & 0x7F;

        foreach (range(0, 199) as $x) {
            foreach (range(20, 65) as $y) {
                if ($alpha($x, $y) !== 0) {
                    $this->fail("Transparent pixel at $x, $y");
                }
            }
        }

        expect(firstTextColumn($url, 20, 65))->not->toBeNull();
    });

    it('keeps the original name without stacking hashes when filters are chained', function () {
        $manipulation = new ImageManipulation;

        $url = $manipulation->webp($manipulation->sepia(createImage('Zdjęcie Główne.jpg')));

        expect($url)->toMatch('#/zdjecie-glowne-[0-9a-f]{32}\.webp$#');
    });

    it('rejects values out of range', function (string $method, array $arguments) {
        expect(fn () => (new ImageManipulation)->$method('photo.jpg', ...$arguments))
            ->toThrow(InvalidArgumentException::class);
    })->with([
        'brightness' => ['brightness', [101]],
        'gamma' => ['gamma', [0.05]],
        'colorize' => ['colorize', [0, -101, 0]],
        'fit width' => ['fit', [0]],
        'fit mode' => ['fit', [100, 100, 'unknown']],
        'crop position' => ['crop', [10, 10, 'unknown']],
        'canvas size' => ['canvas', [10, 100000]],
    ]);
});

describe('source', function () {
    it('accepts a URL with encoded characters', function () {
        $url = 'https://example.com/' . str_replace(' ', '%20', createImage('Hero Image.jpg'));

        expect((new ImageManipulation)->greyscale($url))->toContain('/cache/hero-image-');
    });

    it('accepts a URL of a site installed in a subdirectory', function () {
        app()->instance('request', Request::create('https://example.com/sub/page', server: [
            'SCRIPT_NAME' => '/sub/index.php',
            'SCRIPT_FILENAME' => base_path('index.php'),
        ]));

        expect((new ImageManipulation)->getWidth('https://example.com/sub/' . createImage('photo.jpg')))->toBe(200);
    });

    it('uses the original name of an attachment', function () {
        $file = (new File)->fromData(file_get_contents(base_path(createImage('photo.jpg'))), 'Summer Sale.jpg');
        $file->save();

        $url = (new ImageManipulation)->greyscale($file);
        $file->delete();

        expect($url)->toContain('/cache/summer-sale-');
    });

    it('does not publish a protected attachment', function () {
        $file = new File(['is_public' => false]);
        $file->fromData(file_get_contents(base_path(createImage('photo.jpg'))), 'secret.jpg')->save();

        $url = (new ImageManipulation)->greyscale($file);
        $path = $file->getPath();
        $file->delete();

        expect($url)->toBe($path)
            ->and(cachedImages())->toBeEmpty();
    });

    it('returns the source unchanged when it cannot be processed', function (?string $source) {
        expect((new ImageManipulation)->greyscale($source))->toBe($source)
            ->and((new ImageManipulation)->getWidth($source))->toBeNull()
            ->and((new ImageManipulation)->base64($source))->toBeNull()
            ->and(cachedImages())->toBeEmpty();
    })->with([
        'null' => [null],
        'missing' => ['/missing/photo.jpg'],
        'directory' => ['/storage'],
        'not an image' => ['composer.json'],
    ]);
});

describe('watermark', function () {
    it('accepts a project path, a URL and an absolute path', function () {
        $image = createImage('photo.jpg');
        $watermark = createImage('logo.png', 20, 10);

        foreach ([$watermark, "https://example.com/$watermark", base_path($watermark)] as $path) {
            expect((new ImageManipulation)->watermark($image, $path))->toContain('/cache/photo-');
        }
    });

    it('generates a new image when the watermark file changes', function () {
        $image = createImage('photo.jpg');
        $watermark = createImage('logo.png', 20, 10);

        $before = (new ImageManipulation)->watermark($image, $watermark);
        touch(base_path($watermark), time() + 60);
        clearstatcache();

        expect((new ImageManipulation)->watermark($image, $watermark))->not->toBe($before);
    });

    it('returns the image unchanged when the watermark is invisible or missing', function () {
        $image = createImage('photo.jpg');

        expect((new ImageManipulation)->watermark($image, createImage('logo.png'), ['alpha' => 0]))->toBe($image)
            ->and((new ImageManipulation)->watermark($image, 'missing.png'))->toBe($image);
    });

    it('returns the image unchanged when the watermark attachment is unreadable', function () {
        $watermark = Mockery::mock(File::class)->makePartial();
        $watermark->exists = true;
        $watermark->disk_name = 'logo.png';
        $watermark->shouldReceive('getLocalPath')->andThrow(new RuntimeException('Disk unavailable'));
        $image = createImage('photo.jpg');

        expect((new ImageManipulation)->watermark($image, $watermark))->toBe($image);
    });

    it('supports the fill-max fit saved by version 1.1.0', function () {
        imageSettings(['watermark_fit' => 'fill-max', 'watermark_width' => 20, 'watermark_height' => 20]);

        $url = (new ImageManipulation)->watermark(createImage('photo.jpg'), createImage('logo.png', 40, 20));

        expect($url)->toContain('/cache/photo-');
    });
});

describe('optimization', function () {
    it('keeps the image when the optimizer fails', function () {
        imageSettings(['optimize_after_manipulation' => true, 'queue_optimization' => false]);

        $optimizer = new class extends ImageOptimizer
        {
            public function optimize(string $path, ?int $quality = null): void
            {
                throw new RuntimeException('Timeout');
            }
        };

        $url = (new ImageManipulation(optimizer: $optimizer))->greyscale(createImage('photo.jpg'));

        expect($url)->toContain('/cache/')
            ->and(cachedPath($url))->toBeFile();
    });

    it('optimizes with the quality requested by the quality filter', function () {
        imageSettings(['optimize_after_manipulation' => true]);
        $optimizer = recordingOptimizer();
        $manipulation = new ImageManipulation(optimizer: $optimizer);
        $image = createImage('photo.jpg');

        $manipulation->quality($image, 95);
        $manipulation->greyscale($image);

        expect($optimizer->qualities)->toBe([95, null]);
    });

    it('runs only the optimize filter when automatic optimization is off', function () {
        $optimizer = recordingOptimizer();
        $manipulation = new ImageManipulation(optimizer: $optimizer);
        $image = createImage('photo.jpg');

        $manipulation->greyscale($image);
        $manipulation->optimize($image);

        expect($optimizer->qualities)->toHaveCount(1);
    });

    it('queues the finished file under its absolute path', function () {
        Bus::fake();
        imageSettings(['optimize_after_manipulation' => true, 'queue_optimization' => true]);

        $url = (new ImageManipulation)->quality(createImage('photo.jpg'), 95);

        Bus::assertDispatched(
            OptimizeImageJob::class,
            fn ($job) => $job->imagePath === cachedPath($url) && is_file($job->imagePath) && $job->quality === 95,
        );
    });
});
