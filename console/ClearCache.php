<?php

namespace Renatio\Image\Console;

use Illuminate\Console\Command;
use Renatio\Image\Classes\ImageCache;

class ClearCache extends Command
{
    protected $signature = 'image:clear';

    public function __construct()
    {
        parent::__construct();

        $this->description = (string) trans('renatio.image::lang.console.clear_cache_description');
    }

    public function handle(ImageCache $cache): int
    {
        $this->info(trans('renatio.image::lang.console.clear_cache_result', ['count' => $cache->clear()]));

        return self::SUCCESS;
    }
}
