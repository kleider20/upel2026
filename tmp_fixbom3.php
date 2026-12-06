<?php

$dirs = ['app', 'database', 'tests'];
$fixed = 0;
$locked = [];
foreach ($dirs as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $f) {
        if ($f->isDir()) {
            continue;
        }
        $p = $f->getPathname();
        if (! preg_match('/\.php$/', $p)) {
            continue;
        }
        $s = @file_get_contents($p);
        if ($s === false) {
            $locked[] = $p;

            continue;
        }
        $s2 = preg_replace('/\A\xEF\xBB\xBF/', '', $s);
        if ($s2 !== $s) {
            $ok = @file_put_contents($p, $s2);
            if ($ok === false) {
                $locked[] = $p;
            } else {
                echo "fixed $p\n";
                $fixed++;
            }
        }
    }
}
echo "fixed=$fixed locked=".count($locked)."\n";
foreach ($locked as $l) {
    echo "LOCKED $l\n";
}
