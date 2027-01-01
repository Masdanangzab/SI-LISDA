<?php
// Read-only preflight; never reads .env or connects to a database.
function preflight(array $extensions, int $version, bool $composer): array {
    $required = ['ctype','curl','dom','fileinfo','filter','hash','mbstring','openssl','pcre','pdo','pdo_mysql','pdo_sqlite','session','tokenizer','xml','xmlwriter','zip','gd','simplexml','xmlreader','zlib'];
    $missing = array_values(array_diff($required, array_map('strtolower', $extensions)));
    return ['php_compatible'=>$version>=80300 && $version<80600,'missing_extensions'=>$missing,'composer_available'=>$composer];
}
function ready(array $result): bool {return $result['php_compatible'] && !$result['missing_extensions'] && $result['composer_available'];}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $output=[]; $status=1;
    exec('composer --version 2>/dev/null', $output, $status);
    $result=preflight(get_loaded_extensions(),PHP_VERSION_ID,$status===0);
    echo json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
    exit(ready($result)?0:1);
}
