<?php
/**
 * Copies the engine from the Moodle plugin, where it is developed, and adapts the names.
 *
 *     php tools/sync.php ../moodle-tool_siteporter           copies
 *     php tools/sync.php ../moodle-tool_siteporter --check   only says whether the two are the same
 *
 * @package SitePorter
 */

if (PHP_SAPI !== 'cli' || !isset($argv[1]) || !is_dir("$argv[1]/classes/engine")) {
    exit("Usage: php tools/sync.php <folder of moodle-tool_siteporter> [--check]\n");
}
$from = rtrim($argv[1], '/\\');
$to = dirname(__DIR__);
$check = in_array('--check', $argv, true);

$engine = [
    'tool_siteporter\\engine' => 'SitePorter\\Engine', '@package    tool_siteporter' => '@package    SitePorter',
    "'phpseclib3\\\\'" => "'SitePorter\\\\phpseclib3\\\\'", "'ParagonIE\\\\ConstantTime\\\\'" => "'SitePorter\\\\ConstantTime\\\\'",
    'use phpseclib3\\' => 'use SitePorter\\phpseclib3\\', ' \\phpseclib3\\' => ' \\SitePorter\\phpseclib3\\',
];
$tests = $engine + [
    "defined('MOODLE_INTERNAL') || die();\n\nrequire_once(__DIR__ . '/../fixtures/test_platform.php');\n\n" => '', '\\advanced_testcase' => 'TestCase',
    '\\basic_testcase' => '\\PHPUnit\\Framework\\TestCase',
];
$libraries = [
    'phpseclib3\\' => 'SitePorter\\phpseclib3\\', 'namespace phpseclib3;' => 'namespace SitePorter\\phpseclib3;',
    'ParagonIE\\ConstantTime' => 'SitePorter\\ConstantTime',
];
$wanted = [];
foreach (['classes/engine' => $engine, 'assets' => [], 'tests/engine' => $tests, 'lib' => $libraries] as $d => $names) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$from/$d", FilesystemIterator::SKIP_DOTS)) as $f) {
        $x = file_get_contents($f->getPathname());
        $n = "$d/" . str_replace('\\', '/', substr($f->getPathname(), strlen("$from/$d/")));
        $wanted[$n] = preg_match('/\.(php|tpl)$/', $n) ? strtr($x, $names) : $x;
    }
}
foreach (['en', 'it'] as $l) {
    defined('MOODLE_INTERNAL') || define('MOODLE_INTERNAL', 1);
    $string = [];
    require "$from/lang/$l/tool_siteporter.php";
    $string = array_filter($string, function ($k) {
        return strpos($k, 'privacy:') !== 0 && strpos($k, 'siteporter:') !== 0;
    }, ARRAY_FILTER_USE_KEY);
    $wanted["languages/$l.php"] = "<?php\n/**\n * Texts of Site Porter. Written by tools/sync.php.\n *\n * @package SitePorter\n */\n\nreturn " . var_export($string, true) . ";\n";
}
$bad = [];
foreach ($wanted as $n => $x) {
    if (!is_file("$to/$n") || file_get_contents("$to/$n") !== $x) {
        $bad[] = $n;
        if (!$check) {
            is_dir(dirname("$to/$n")) || mkdir(dirname("$to/$n"), 0777, true);
            file_put_contents("$to/$n", $x);
        }
    }
}
foreach (['classes/engine', 'assets', 'tests/engine', 'lib', 'languages'] as $d) {
    foreach (is_dir("$to/$d") ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$to/$d", FilesystemIterator::SKIP_DOTS)) : [] as $f) {
        $n = "$d/" . str_replace('\\', '/', substr($f->getPathname(), strlen("$to/$d/")));
        if (!isset($wanted[$n])) {
            $bad[] = "$n (only here)";
            $check || unlink($f->getPathname());
        }
    }
}
echo $bad ? ($check ? "Different:\n" : "Updated:\n") . implode("\n", array_slice($bad, 0, 40)) . "\n" : "The same.\n";
exit($check && $bad ? 1 : 0);
