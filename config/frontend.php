<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Frontend Rendering Mode
    |--------------------------------------------------------------------------
    |
    | 'custom' — BookOwl SSR frontend: the theme engine is disabled entirely
    |            (no theme boot, no context dispatch) and pages are rendered
    |            by App\Services\Frontend\CustomContentRenderer.
    | 'theme'  — legacy behavior: render through the active WP theme.
    |
    | Override at runtime with PW_FRONTEND_MODE=custom|theme.
    |
    */
    'mode' => getenv('PW_FRONTEND_MODE') ?: 'custom',
];
