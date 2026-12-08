<?php

namespace App\Support;

/** Writes single KEY="value" lines into the project's .env file. */
class EnvFile
{
    public static function set(string $key, string $value): void
    {
        $path = base_path('.env');
        $text = is_file($path) ? file_get_contents($path) : '';
        $line = $key.'="'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        if (preg_match($pattern, $text)) {
            $text = preg_replace_callback($pattern, fn () => $line, $text, 1);
        } else {
            $text = rtrim($text, "\r\n")."\n".$line."\n";
        }
        file_put_contents($path, $text);
    }
}
