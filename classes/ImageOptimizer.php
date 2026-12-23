<?php

namespace Renatio\Image\Classes;

use Renatio\Image\Models\Settings;
use Spatie\ImageOptimizer\OptimizerChain;
use Spatie\ImageOptimizer\OptimizerChainFactory;
use Spatie\ImageOptimizer\Optimizers\Jpegoptim;

class ImageOptimizer
{
    public function optimize(string $path, ?int $quality = null): void
    {
        $this->chain($quality)->optimize($path);
    }

    protected function chain(?int $quality = null): OptimizerChain
    {
        $chain = OptimizerChainFactory::create(['quality' => $quality ?? (int) Settings::option('optimizer_quality')])
            ->setTimeout((int) Settings::option('optimization_timeout'));

        foreach ($chain->getOptimizers() as $optimizer) {
            $optimizer->setBinaryPath((string) Settings::option('binary_path'));

            if ($optimizer instanceof Jpegoptim && ! Settings::option('strip_metadata')) {
                $optimizer->setOptions(array_diff($optimizer->options, ['--strip-all']));
            }
        }

        return $chain;
    }
}
