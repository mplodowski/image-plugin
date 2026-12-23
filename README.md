# Image plugin

Twig filters for [October CMS](https://octobercms.com) that manipulate images on the fly, cache the result and optimize
it. Built on [Spatie Image](https://github.com/spatie/image).

## Features

* Effects: `blur`, `pixelate`, `greyscale`, `sepia`, `sharpen`
* Colors: `brightness`, `contrast`, `gamma`, `colorize`
* Size: `fit`, `crop`, `canvas`
* Text, watermark and background color
* WebP conversion, quality and optimization with jpegoptim, pngquant, optipng, gifsicle and cwebp
* Image width, height and file size, and Base64 encoding
* Works with theme assets, media library images and file attachments
* Cached files keep the original image name in the URL
* Backend settings for the cache directory, optimization, text font and watermark

## Why is this a paid plugin?

Something that is free has little or no perceived value. Users do not commit to free products and only use them until
something else looks nice and is free comes along. When I invest my time in the development of a new plugin I commit to
supporting and maintaining it. I ask my customers to do the same. I do not make money from this plugin by
advertisements, upgrades or additional services like hosting or setup.

Did you know that 30% of your purchase or donation goes to help fund the October Project?

My plugins take many hours to develop (40-120+) and even more hours to document and maintain. My paid plugins have to
pay for both this time, and the time I am spending on free plugins and less successful paid plugins. This means that it
will take even a successful plugin years to become profitable. Please consider buying an extended license if you want me
to continue to maintain these plugins for the very small fee I ask in return or hire me for adding functionality that
you feel is missing but valuable.

## Like this plugin?

If you like this plugin, give this plugin a Like or Make donation with [PayPal](https://www.paypal.me/mplodowski).

## My other plugins

Please check my other [plugins](https://octobercms.com/author/Renatio).

## Support

Please use [GitHub Issues Page](https://github.com/mplodowski/image-plugin/issues) to report any issues
with plugin.

> Reviews should not be used for getting support, if you need support please use the Plugin support link.

Icon made by [Freepik](https://www.flaticon.com/authors/freepik)
from [www.flaticon.com](https://www.flaticon.com/).

# Documentation

## Requirements

* October CMS 4.0 or higher
* PHP 8.2 or higher
* Imagick or GD extension (Imagick is used when both are installed)

## Installation

- `php artisan plugin:install Renatio.Image`, or
- `composer require renatio/image-plugin` followed by `php artisan october:migrate`.

## Upgrading

Read the [upgrade guide](UPGRADE.md) before updating; versions not listed there need no action.

## Usage

Pipe an image through a filter, or through several:

```twig
<img src="{{ 'assets/images/hero.jpg'|theme|greyscale }}" alt="">

<img src="{{ 'photos/hero.jpg'|media|fit(1200)|sharpen(15)|webp }}" alt="">
```

A filter accepts:

- a URL of the site, such as the result of the `theme` and `media` filters,
- a path relative to the project base, such as `themes/demo/assets/images/hero.jpg`,
- a file attachment, such as `post.featured_image`.

Pass the attachment itself rather than `post.featured_image.path`: its original file name is then used in the URL.

```twig
<img src="{{ post.featured_image|fit(800, 600, 'crop')|webp }}" alt="{{ post.title }}">
```

When an image does not exist or cannot be processed, the filter returns it unchanged and the reason is written to the
October event log. A parameter out of range throws an exception, so the mistake is visible in the template.
Protected attachments are returned unchanged, because the cached copy would be public.

## Filters

| Filter | Parameters |
| --- | --- |
| `brightness(level)` | -100 to 100 |
| `contrast(level)` | -100 to 100 |
| `gamma(value)` | 0.1 to 9.99, 1 leaves the image unchanged |
| `colorize(red, green, blue)` | -100 to 100 each |
| `blur(amount)` | 0 to 100 |
| `pixelate(size)` | 1 to 1000, 50 by default |
| `greyscale`, `grayscale` | |
| `sepia` | |
| `sharpen(amount)` | 0 to 100 |
| `fit(width, height, mode)` | see [Fit](#fit) |
| `crop(width, height, position)` | see [Crop](#crop) |
| `canvas(width, height, position, color)` | see [Canvas and background](#canvas-and-background) |
| `background(color)` | see [Canvas and background](#canvas-and-background) |
| `text(text, options)` | see [Text](#text) |
| `watermark(image, options)` | see [Watermark](#watermark) |
| `webp` | |
| `quality(level)` | 0 to 100 |
| `optimize` | see [Optimization](#optimization) |
| `base64(format, prefix)` | see [Base64](#base64) |
| `get_width`, `get_height` | pixels, or null when the file is not an image |
| `get_file_size` | bytes, or null when the file does not exist |

Colors are written as `#ff0000`, `ff0000`, `rgb(255, 0, 0)` or `rgba(255, 0, 0, 0.5)`.

### Fit

Scales the image. Without a height every mode keeps the proportions, and only `max` and `fill` do not enlarge.

```twig
{{ image|fit(800) }}
{{ image|fit(800, 600, 'crop') }}
```

| Mode | Result |
| --- | --- |
| `contain` | Fits within the size, enlarging a smaller image (default) |
| `max` | Fits within the size, never enlarges |
| `fill` | Like `max`, with white margins up to the exact size |
| `fill-max` | Like `contain`, with white margins up to the exact size |
| `stretch` | Exact size, ignores the proportions |
| `crop` | Exact size, cuts off what does not fit |

October's own `resize` filter returns an address that is processed on the first visit. To pipe it into the filters of
this plugin, add the `force` option: `image|resize(800, null, {force: true})|greyscale`.

### Crop

Cuts out a part of the image without scaling it.

```twig
{{ image|crop(400, 300, 'top-left') }}
```

Positions: `top-left`, `top`, `top-right`, `left`, `center` (default), `right`, `bottom-left`, `bottom`, `bottom-right`.

### Canvas and background

`canvas` changes the size of the canvas without scaling the image, for example for social media images. The position is
one of those listed for `crop`; the defaults are `center` and `#ffffff`.

```twig
{{ image|fit(1200, 630, 'max')|canvas(1200, 630, 'center', '#003366') }}
```

`background` fills transparent areas with a color:

```twig
{{ 'assets/images/logo.png'|theme|background('#ffffff')|webp }}
```

### Text

```twig
{{ image|text('Sale -50%', {size: 64, color: 'ffffff', x: 40, y: 100}) }}
```

| Option | Default | |
| --- | --- | --- |
| `size` | 48 | Font size |
| `color` | `ffffff` | |
| `x` | 20 | Left edge of the text |
| `y` | `size` + 20 | Baseline of the first line, not its top |
| `width` | 0 | Wraps the text to this width; 0 does not wrap |
| `angle` | 0 | Degrees: clockwise with Imagick, counter-clockwise with GD |
| `font` | from the settings | TTF or OTF file |

The size is in pixels with Imagick and in points with GD, where the text is about a third larger. The plugin ships
[Inter](https://rsms.me/inter/) Bold, licensed under the [SIL Open Font License](assets/fonts/inter/OFL.txt).

### Watermark

```twig
{{ image|watermark('assets/images/logo.png'|theme) }}

{{ image|watermark(null, {position: 'top-left', alpha: 60, width: 20, size_unit: 'percent'}) }}
```

Without an image the default watermark from the settings is used; set it first, the plugin does not ship one. Options
left out are also taken from the settings:

| Option | Default | |
| --- | --- | --- |
| `position` | `bottom-right` | One of the positions listed for `crop` |
| `padding_x`, `padding_y` | 10 | Distance from the edges |
| `padding_unit` | `pixel` | `pixel` or `percent` |
| `width`, `height` | 0 | 0 keeps the native size |
| `size_unit` | `pixel` | `pixel` or `percent` |
| `fit` | `contain` | `contain`, `max`, `fill`, `stretch` or `crop`, when both width and height are set |
| `alpha` | 100 | Opacity from 0 to 100 |

### WebP

```twig
<picture>
    <source srcset="{{ image|webp }}" type="image/webp">
    <img src="{{ image }}" alt="">
</picture>
```

### Base64

Returns a data URI for embedding a small image in the page. The default format is `jpeg`, which has no transparency, so
pass `png` or `webp` for images that need it. The second parameter set to `false` leaves out the `data:` prefix.

```twig
<img src="{{ 'assets/images/icon.png'|theme|base64('png') }}" alt="">
```

### Dimensions

```twig
<img src="{{ image }}" width="{{ image|get_width }}" height="{{ image|get_height }}" alt="" loading="lazy">

{{ (image|get_file_size / 1024)|number_format(1) }} KB
```

## Cache

Processed images are saved in `storage/app/uploads/public/manipulations` as `{original-name}-{hash}.{extension}`. An
image is generated again when the source file, the watermark file or a parameter changes. Each filter in a chain saves
its own file.

Old files are not removed automatically. Clear the cache with:

```bash
php artisan image:clear
```

Clear it also after changing the optimization settings, which apply only to newly generated images.

## Settings

Go to *Settings > System > Image* (permission *Manage image plugin settings*). Saved settings take precedence over
`config/manipulations.php`; to change the defaults instead, copy that file to `config/renatio/image/manipulations.php`.

## Optimization

By default every generated image is optimized with the programs installed on the server; missing ones are skipped.
Turn off *Optimize after manipulation* to optimize only the images piped through `optimize`.

```bash
# Ubuntu, Debian
sudo apt-get install jpegoptim optipng pngquant gifsicle webp

# macOS
brew install jpegoptim optipng pngquant gifsicle webp
```

- The programs are looked up on the system PATH. If PHP does not see them, set `IMAGE_OPTIMIZER_PATH` in `.env`, e.g.
  `/opt/homebrew/bin` on Apple Silicon.
- The *Optimizer quality* setting (80 by default) caps the quality of every image, except in the `quality` filter, which
  uses its own value. Use `quality` as the last filter in a chain, because the next one optimizes the image again.
- With *Queue optimization* the page gets the unoptimized image at once and a queue worker optimizes it later.

## Usage in PHP

Every filter is a method of `ImageManipulation`:

```php
use Renatio\Image\Classes\ImageManipulation;

$manipulation = new ImageManipulation;

$url = $manipulation->webp($manipulation->fit($post->featured_image, 800));
$width = $manipulation->getWidth('themes/demo/assets/images/hero.jpg');
```

## Troubleshooting

- **The image is returned unchanged**: check *Settings > Logs > Event Log* for "Image manipulation failed".
- **Memory errors on large images**: scale the image down first with `fit`, or raise `memory_limit` in `php.ini`.
- **`webp` does nothing**: check that Imagick or GD supports it with `php -r "print_r(gd_info());"` or
  `php -r "print_r(Imagick::queryFormats('WEBP'));"`.

## Changelog

See the version history on the [plugin page](https://octobercms.com/plugin/renatio-image).

## License

This is a proprietary commercial plugin. License is granted per October CMS installation.
