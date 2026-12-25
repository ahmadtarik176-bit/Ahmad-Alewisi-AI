<?php

namespace App\Support;

class ChatResponseText
{
    public static function withoutIntroAttribution(string $text): string
    {
        return preg_replace(
            '/\A\s*(?:\*\*)?Developed by Eng\. Ahmad Tarik Alewisi(?:\*\*)?[.!]?(?=\s|$)\s*/u',
            '',
            $text
        ) ?? $text;
    }
}
