<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use Monolog\Formatter\LineFormatter;
use Monolog\LogRecord;

class UnicodeLineFormatter extends LineFormatter
{
    public function __construct()
    {
        parent::__construct(
            "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n",
            "Y-m-d H:i:s",
            true,
            true
        );
    }

    public function format(LogRecord $record): string
    {
        $output = parent::format($record);
        
        if ($output === null) {
            return '';
        }
        
        // First pass: Handle all \uXXXX Unicode escape sequences
        $output = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function ($matches) {
            return mb_convert_encoding(pack('H*', $matches[1]), 'UTF-8', 'UCS-2BE');
        }, $output);
        
        // Second pass: Handle JSON strings and their content
        $output = preg_replace_callback('/"((?:[^"\\\\]|\\\\.)*)"/s', function($matches) {
            $content = $matches[1] ?? '';
            
            // Step 1: Convert any remaining Unicode escape sequences
            $content = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function ($m) {
                return mb_convert_encoding(pack('H*', $m[1]), 'UTF-8', 'UCS-2BE');
            }, $content);
            
            // Step 2: Remove backslashes before Cyrillic characters
            $content = preg_replace('/\\\\([а-яА-ЯёЁ])/u', '$1', $content);
            
            // Step 3: Handle standard JSON escape sequences
            $content = strtr($content, [
                '\\"' => '"',   // Escaped quotes
                '\\\\' => '\\', // Escaped backslashes
                '\\/' => '/',   // Escaped forward slashes
                '\\b' => "\b",  // Backspace
                '\\f' => "\f",  // Form feed
                '\\n' => "\n",  // New line
                '\\r' => "\r",  // Carriage return
                '\\t' => "\t"   // Tab
            ]);
            
            return '"' . $content . '"';
        }, $output);
        
        return $output ?? '';
    }
} 