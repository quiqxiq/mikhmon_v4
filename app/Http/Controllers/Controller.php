<?php

declare(strict_types=1);

namespace App\Http\Controllers;

/**
 * Base controller: renders Blade views and returns the HTML string.
 *
 * The legacy entry scripts still output the shell, so controllers return
 * strings instead of emitting a full response object for now.
 */
abstract class Controller
{
    /**
     * @param array<string,mixed> $data
     */
    protected function render(string $view, array $data = []): string
    {
        return view($view, $data)->render();
    }
}
