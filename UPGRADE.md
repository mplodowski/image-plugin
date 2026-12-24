# Upgrade guide

Versions not listed here need no action. Back up the database before upgrading.

## Upgrading to 1.2.0

- Run `php artisan image:clear` once after upgrading. Cached file names changed, so every image is generated again.
- `image:clear` now removes only the images created by the plugin and leaves other files in the directory.
- The `quality` filter now overrides the *Optimizer quality* setting, so images piped through it can be larger.
- The `optimize` filter now follows the settings (quality, metadata, timeout, binary path).
- Paths in the settings are relative to the project base. An absolute watermark path still works, but breaks when the
  project moves to another directory.
- The *Fill Max* watermark fit is gone, because it never worked with Imagick. A saved one works as *Contain*.
- PHP code calling `ImageManipulation::clearCache()` or `runOptimizer()` should use `ImageCache::clear()` and
  `ImageOptimizer::optimize()`.

## Upgrading to 1.1.0

### Clear the manipulation cache

The cache key of manipulated images changed, so every image is generated again under a new file name on its next
render. Remove the files left by 1.0.1 once after upgrading:

```bash
php artisan image:clear
```

### Settings

Defaults now live in `config/manipulations.php` and can be changed in the backend under Settings > System > Image
(permission `renatio.image.access_settings`). Values saved in the backend take precedence over the config file.

### Optimizer binaries

The optimizers (jpegoptim, optipng, pngquant, cwebp, ...) are looked up on the system PATH, as in 1.0.1. Set
`IMAGE_OPTIMIZER_PATH` in `.env`, or the binary path in the settings, only when the PHP process cannot find them,
e.g. `/opt/homebrew/bin` on Apple Silicon.

To keep the first render fast, enable "Queue optimization": the image is returned unoptimized and a queue worker
optimizes it afterwards.
