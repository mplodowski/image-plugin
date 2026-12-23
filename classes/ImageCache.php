<?php

namespace Renatio\Image\Classes;

use FilesystemIterator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Renatio\Image\Models\Settings;

class ImageCache
{
    protected const HASH = '[0-9a-f]{32}';

    public function path(string $fileName = ''): string
    {
        return base_path($this->directory() . '/' . $fileName);
    }

    public function url(string $fileName): string
    {
        return asset($this->directory() . '/' . $fileName);
    }

    public function has(string $fileName): bool
    {
        return is_file($this->path($fileName));
    }

    public function fileName(SourceFile $source, string $manipulation, array $key, string $extension): string
    {
        $hash = md5(serialize([$source->fingerprint(), $manipulation, $key]));
        $name = rtrim(Str::substr(Str::slug($this->originalName($source)), 0, 100), '-');

        return ltrim("$name-$hash.$extension", '-');
    }

    /**
     * Writes to a temporary file first, so that a concurrent request never gets a half-written image.
     *
     * @param  callable(string): void  $write
     */
    public function store(string $fileName, callable $write): void
    {
        File::makeDirectory($this->path(), 0755, true, true);

        $temporaryPath = $this->path(md5(uniqid('', true)) . '.' . pathinfo($fileName, PATHINFO_EXTENSION));

        try {
            $write($temporaryPath);

            rename($temporaryPath, $this->path($fileName));
        } finally {
            File::delete($temporaryPath);
        }
    }

    public function clear(): int
    {
        if (! is_dir($this->path())) {
            return 0;
        }

        $removed = 0;

        foreach (new FilesystemIterator($this->path()) as $file) {
            if ($this->isCachedImage($file->getFilename()) && $file->isFile() && unlink($file->getPathname())) {
                $removed++;
            }
        }

        return $removed;
    }

    protected function directory(): string
    {
        return trim(preg_replace('#^(\./)+#', '', (string) Settings::option('directory')), '/');
    }

    protected function originalName(SourceFile $source): string
    {
        $name = $source->name();
        $withoutHash = preg_replace('/(^|-)' . self::HASH . '$/', '', $name);

        if ($withoutHash === $name || realpath(dirname($source->path())) !== realpath($this->path())) {
            return $name;
        }

        return $withoutHash;
    }

    protected function isCachedImage(string $fileName): bool
    {
        return preg_match('/(^|-)' . self::HASH . '\.\w+$/', $fileName) === 1;
    }
}
