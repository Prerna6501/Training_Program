<?php
/**
 * PSR-4 Autoloader for Insurance namespace
 */

spl_autoload_register(function ($class) {
    // Project-specific namespace prefix
    $prefix = 'Insurance\\';

    // Base directory for the namespace prefix
    // Since files are in src/Insurance/ and namespace is Insurance\
    $base_dir = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Insurance') . DIRECTORY_SEPARATOR;

    // Check if the class uses the namespace prefix
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return false;
    }

    // Get the relative class name
    $relative_class = substr($class, $len);

    // Replace namespace separators with directory separators in the relative class name
    // Append .php
    $file = $base_dir . str_replace('\\', DIRECTORY_SEPARATOR, $relative_class) . '.php';

    // If the file exists, require it
    if (file_exists($file)) {
        require $file;
        return true;
    }

    return false;
}, true, true);

