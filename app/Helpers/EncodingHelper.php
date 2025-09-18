<?php

namespace App\Helpers;

class EncodingHelper
{
    public static function convert($fields, $from_encoding = 'SJIS', $to_encoding = 'UTF-8')
    {
        $result = [];
        foreach ($fields as $field) {
            $result[] = mb_convert_encoding($field, $from_encoding, $to_encoding);
        }

        return $result;
    }

    /**
     * @param $target_file
     * @param string $encoding
     * @return false|resource
     */
    public static function getFilePointerUtf8($target_file, $encoding = 'UTF-8')
    {
        // Check if file exists first
        if (!file_exists($target_file)) {
            throw new \Exception("File not found: {$target_file}");
        }

        if (!is_readable($target_file)) {
            throw new \Exception("File is not readable: {$target_file}");
        }

        $currentLocale = setlocale(LC_ALL, '0'); // Backup current locale.

        setlocale(LC_ALL, 'ja_JP.UTF-8');

        // Read the file content
        $content = file_get_contents($target_file);
        
        if ($content === false) {
            setlocale(LC_ALL, $currentLocale); // Restore locale before throwing
            throw new \Exception("Failed to read file contents: {$target_file}");
        }

        // Convert file content to UTF-8
        if ($encoding != 'UTF-8' && $encoding != 'UTF8') {
            $content = mb_convert_encoding($content, 'UTF-8', $encoding);
        } else {
            $content = mb_convert_encoding($content, 'UTF-8');
        }

        // Remove zero-width non-breaking space
        // Important: first param look like nothing in quote, but there is a ZWNBSP character there, this character can be see in PhpStorm
        // DO NOT remove this line
        $content = str_replace('﻿', '', $content);

        // Save the file as UTF-8 in a temp location.
        $fp = tmpfile();
        if ($fp === false) {
            setlocale(LC_ALL, $currentLocale); // Restore locale before throwing
            throw new \Exception("Failed to create temporary file");
        }
        
        fwrite($fp, $content);
        rewind($fp);

        setlocale(LC_ALL, $currentLocale); // Restore the backed-up locale.

        return $fp;
    }

    public static function getEncoding($data)
    {
        if (is_array($data) && count($data)) {
            $data = $data[0];
        }
        $encoding = 'SJIS-win';
        if (is_string($data)) {
            $encoding = mb_detect_encoding($data, mb_detect_order(), true);
            $encoding = ! $encoding ? 'SJIS-win' : $encoding;
        }

        return $encoding;
    }
}
