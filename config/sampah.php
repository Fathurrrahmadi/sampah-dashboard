<?php

return [
    // Link CSV dari Google Sheet (File > Share > Publish to web > sheet "Log" > CSV)
    'sheet_csv_url' => env('SHEET_CSV_URL'),
    // Kapasitas pembakaran Tel-urator (kg/hari), dari proposal
    'tel_min_kg' => 2000,
    'tel_max_kg' => 3000,
];
