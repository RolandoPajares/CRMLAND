<?php

namespace App\View\Composers;

use Illuminate\Foundation\Inspiring;
use Illuminate\View\View;

final class AuthSplitComposer
{
    public function compose(View $view): void
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        $view->with([
            'quoteMessage' => trim($message),
            'quoteAuthor' => trim($author),
        ]);
    }
}
