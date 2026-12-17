<?php

return [
    'python_command' => env(
        'FACE_PYTHON_COMMAND',
        PHP_OS_FAMILY === 'Windows'
            ? base_path('.venv-face/Scripts/python.exe')
            : base_path('.venv-face/bin/python')
    ),
    'model_directory' => storage_path('app/face-models'),
];
