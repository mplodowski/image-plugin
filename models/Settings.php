<?php

namespace Renatio\Image\Models;

use October\Rain\Database\Model;
use October\Rain\Database\Traits\Validation;

class Settings extends Model
{
    use Validation;

    public $implement = ['System.Behaviors.SettingsModel'];

    public $settingsCode = 'renatio_image_settings';

    public $settingsFields = 'fields.yaml';

    public $rules = [
        'directory' => ['required', 'string', 'regex:/[^.\/]/', 'not_regex:/\.\./'],
        'text_font' => ['nullable', 'string'],
        'optimize_after_manipulation' => ['boolean'],
        'queue_optimization' => ['boolean'],
        'optimization_timeout' => ['required', 'integer', 'min:1'],
        'strip_metadata' => ['boolean'],
        'optimizer_quality' => ['required', 'integer', 'between:0,100'],
        'binary_path' => ['nullable', 'string'],
        'watermark' => ['nullable', 'string'],
        'watermark_position' => ['required', 'in:top-left,top,top-right,left,center,right,bottom-left,bottom,bottom-right'],
        'watermark_alpha' => ['required', 'integer', 'between:0,100'],
        'watermark_padding_x' => ['required', 'integer'],
        'watermark_padding_y' => ['required', 'integer'],
        'watermark_padding_unit' => ['required', 'in:pixel,percent'],
        'watermark_width' => ['required', 'integer', 'min:0'],
        'watermark_height' => ['required', 'integer', 'min:0'],
        'watermark_size_unit' => ['required', 'in:pixel,percent'],
        'watermark_fit' => ['required', 'in:contain,max,fill,stretch,crop'],
    ];

    public function initSettingsData(): void
    {
        foreach (config('renatio.image::manipulations', []) as $key => $value) {
            $this->{$key} = $value;
        }
    }

    public static function option(string $key): mixed
    {
        return static::get($key, config("renatio.image::manipulations.$key"));
    }
}
