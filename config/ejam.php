<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin emails
    |--------------------------------------------------------------------------
    |
    | Comma-separated addresses that can review venues. Comparison is
    | case-insensitive. Leave empty and the admin pages stay closed.
    |
    */

    'admin_emails' => array_values(array_filter(array_map(
        static fn (string $email): string => strtolower(trim($email)),
        explode(',', (string) env('ADMIN_EMAILS', '')),
    ))),

];
