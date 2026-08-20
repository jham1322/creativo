<?php

namespace App\Support;

use Illuminate\Support\Str;

class CommunityMarkdown
{
    public static function render(?string $markdown): string
    {
        $html = Str::markdown((string) $markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);

        return str_replace(
            '<a href=',
            '<a rel="nofollow ugc noopener" href=',
            $html
        );
    }
}
