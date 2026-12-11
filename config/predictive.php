<?php

return [
    'python' => env('PREDICTIVE_PYTHON', PHP_OS_FAMILY === 'Windows'
        ? base_path('_local/analitica/venv/Scripts/python.exe')
        : base_path('.venv/bin/python')),
];
