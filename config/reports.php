<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Report Export Storage
    |--------------------------------------------------------------------------
    |
    | Generated report PDFs are written to this filesystem disk under
    | "reports/{school_id}" and are only served through an authorized
    | download route. Exports older than the retention window are pruned.
    |
    */

    'disk' => env('REPORTS_DISK', env('FILESYSTEM_DISK', 'local')),

    'retention_days' => (int) env('REPORTS_RETENTION_DAYS', 30),

];
