<?php
spl_autoload_register(function (string $class): void {
    $base = __DIR__ . '/app/';
    $map = [
        'controllers\\' => 'controllers/',
        'models\\'      => 'models/',
        'middleware\\'  => 'middleware/',
        'helpers\\'     => 'helpers/',
    ];
    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $base . $dir . substr($class, strlen($prefix)) . '.php';
            if (file_exists($file)) require $file;
            return;
        }
    }
    // Core classes (Router, Controller, Model…)
    $file = $base . $class . '.php';
    if (file_exists($file)) require $file;
});
