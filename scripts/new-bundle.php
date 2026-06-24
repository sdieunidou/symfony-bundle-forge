<?php

/*
 * symfony-bundle-forge — bundle generator
 *
 * Materialises the golden skeleton into a new, ready-to-push Symfony bundle by
 * replacing placeholder tokens and renaming tokenised paths.
 *
 * Usage:
 *   php new-bundle.php --vendor=Acme --name=Greeting --target=/path/to/output \
 *       [--package=acme/greeting-bundle] [--author="Jane Doe"] [--email=jane@example.com] \
 *       [--description="..."] [--year=2026] [--force]
 */

declare(strict_types=1);

error_reporting(E_ALL);

/**
 * @return array<string, string>
 */
function parseArgs(array $argv): array
{
    $args = [];
    foreach (array_slice($argv, 1) as $arg) {
        if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $arg, $m)) {
            $args[$m[1]] = $m[2] ?? '1';
        }
    }

    return $args;
}

function pascal(string $value): string
{
    $parts = preg_split('/[^a-zA-Z0-9]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

    return implode('', array_map(ucfirst(...), $parts));
}

function snake(string $value): string
{
    $value = preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '_', $value) ?? $value;

    return strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $value) ?? $value);
}

function kebab(string $value): string
{
    return str_replace('_', '-', snake($value));
}

$args = parseArgs($argv);

foreach (['vendor', 'name', 'target'] as $required) {
    if (empty($args[$required])) {
        fwrite(STDERR, "ERROR: --{$required} is required.\n");
        fwrite(STDERR, "Usage: php new-bundle.php --vendor=Acme --name=Greeting --target=/path/to/output [...]\n");
        exit(2);
    }
}

$vendor = pascal($args['vendor']);
$name = pascal($args['name']);
$vendorLower = strtolower(snake($args['vendor']));
$nameKebab = kebab($args['name']);
$alias = snake($vendor).'_'.snake($name);
$configClass = pascal($alias).'Config';
$namespace = $vendor.'\\'.$name.'Bundle';
$bundleClass = $vendor.$name.'Bundle';
$package = $args['package'] ?? ($vendorLower.'/'.$nameKebab.'-bundle');
$author = $args['author'] ?? 'Your Name';
$email = $args['email'] ?? 'you@example.com';
$description = $args['description'] ?? "A Symfony bundle providing {$name} features.";
$year = $args['year'] ?? date('Y');
$date = $args['date'] ?? date('Y-m-d');
$title = $vendor.' '.$name.' Bundle';

$skeleton = realpath(__DIR__.'/../skeleton');
if ($skeleton === false) {
    fwrite(STDERR, "ERROR: skeleton directory not found.\n");
    exit(2);
}

$target = rtrim($args['target'], '/');
if (is_dir($target) && !empty(glob($target.'/*')) && !isset($args['force'])) {
    fwrite(STDERR, "ERROR: target '{$target}' is not empty. Use --force to overwrite.\n");
    exit(2);
}

// Ordered so that longer/extended tokens are replaced before their prefixes.
$replacements = [
    '__BUNDLE_TITLE__' => $title,
    '__BUNDLE_CLASS__' => $bundleClass,
    '__CONFIG_CLASS__' => $configClass,
    '__NS_JSON__' => str_replace('\\', '\\\\', $namespace),
    '__NS__' => $namespace,
    '__NAME_KEBAB__' => $nameKebab,
    '__NAME__' => $name,
    '__VENDOR_LOWER__' => $vendorLower,
    '__VENDOR__' => $vendor,
    '__PACKAGE__' => $package,
    '__ALIAS__' => $alias,
    '__AUTHOR_NAME__' => $author,
    '__AUTHOR_EMAIL__' => $email,
    '__DESCRIPTION__' => $description,
    '__YEAR__' => (string) $year,
    '__DATE__' => (string) $date,
];

$search = array_keys($replacements);
$replace = array_values($replacements);

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($skeleton, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST,
);

$count = 0;
foreach ($iterator as $item) {
    /** @var SplFileInfo $item */
    $relative = substr($item->getPathname(), strlen($skeleton) + 1);
    $relative = str_replace($search, $replace, $relative);
    $dest = $target.'/'.$relative;

    if ($item->isDir()) {
        if (!is_dir($dest) && !mkdir($dest, 0777, true) && !is_dir($dest)) {
            fwrite(STDERR, "ERROR: could not create directory {$dest}\n");
            exit(1);
        }
        continue;
    }

    $contents = (string) file_get_contents($item->getPathname());
    $contents = str_replace($search, $replace, $contents);

    $destDir = \dirname($dest);
    if (!is_dir($destDir)) {
        mkdir($destDir, 0777, true);
    }
    file_put_contents($dest, $contents);
    ++$count;
}

echo "✔ Generated {$package}\n";
echo "  → {$target}\n";
echo "  namespace : {$namespace}\n";
echo "  bundle    : {$bundleClass}\n";
echo "  alias     : {$alias}\n";
echo "  files     : {$count}\n";
echo "\nNext:\n";
echo "  cd {$target} && composer install && composer test && composer phpstan && composer cs\n";
