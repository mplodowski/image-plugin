<?php

namespace Renatio\Image\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Renatio\Image\Classes\ImageOptimizer;

class OptimizeImageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public ?int $quality = null;

    public function __construct(public string $imagePath, ?int $quality = null)
    {
        $this->quality = $quality;
    }

    public function handle(ImageOptimizer $optimizer): void
    {
        if (! file_exists($this->imagePath)) {
            Log::warning('Queued optimization skipped: file missing', ['path' => $this->imagePath]);

            return;
        }

        $optimizer->optimize($this->imagePath, $this->quality);
    }
}
