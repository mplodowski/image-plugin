<?php

namespace Renatio\Image\Classes;

use Illuminate\Support\Str;
use October\Rain\Database\Attach\File;

class SourceFile
{
    public function __construct(protected string|File|null $file)
    {
    }

    public function exists(): bool
    {
        return $this->file instanceof File ? $this->file->exists : $this->path() !== null;
    }

    public function isProtected(): bool
    {
        return $this->file instanceof File && ! $this->file->isPublic();
    }

    public function path(): ?string
    {
        if ($this->file instanceof File) {
            return $this->file->getLocalPath();
        }

        if ((string) $this->file === '') {
            return null;
        }

        foreach ([base_path($this->file), $this->pathFromUrl()] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return $this->isAbsoluteFile() ? $this->file : null;
    }

    public function url(): ?string
    {
        return $this->file instanceof File ? $this->file->getPath() : $this->file;
    }

    public function name(): string
    {
        return pathinfo($this->originalName(), PATHINFO_FILENAME);
    }

    public function extension(): string
    {
        return pathinfo($this->originalName(), PATHINFO_EXTENSION);
    }

    /**
     * Changes with the content of the file, but not with the directory the project is deployed to.
     */
    public function fingerprint(): string
    {
        if ($this->file instanceof File) {
            return $this->file->disk_name . '|' . $this->file->updated_at;
        }

        $path = $this->path();

        return Str::after($path, base_path()) . '|' . filemtime($path);
    }

    protected function originalName(): string
    {
        return $this->file instanceof File ? $this->file->file_name : $this->path();
    }

    protected function pathFromUrl(): string
    {
        $path = (string) parse_url($this->file, PHP_URL_PATH);
        $subdirectory = request()->getBasePath() . '/';

        if ($subdirectory !== '/' && str_starts_with($path, $subdirectory)) {
            $path = Str::after($path, $subdirectory);
        }

        return base_path(rawurldecode($path));
    }

    protected function isAbsoluteFile(): bool
    {
        return preg_match('#^(/|[a-z]:)#i', $this->file) && @is_file($this->file);
    }
}
