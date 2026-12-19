<?php

use App\Models\SiteSetting;
use Illuminate\Http\UploadedFile;

if (! function_exists('store_setting')) {
    function store_setting(string $key, mixed $default = null): mixed
    {
        return SiteSetting::getValue($key, $default);
    }
}

if (! function_exists('format_inr')) {
    function format_inr(float|int|string $amount): string
    {
        $num = (float) $amount;
        if (abs($num - round($num)) < 0.001) {
            return number_format($num, 0, '.', '');
        }

        return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
    }
}

if (! function_exists('store_upload_public_file')) {
    function store_upload_public_file(UploadedFile $file, string $folder): string
    {
        $targetDir = public_path('uploads/'.trim($folder, '/'));
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = uniqid($folder.'_', true).'.'.$ext;
        $file->move($targetDir, $filename);

        return '/uploads/'.trim($folder, '/').'/'.$filename;
    }
}
