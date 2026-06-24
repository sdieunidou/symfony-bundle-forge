<?php

/*
 * symfony-bundle-forge — bundle audit / scorer
 *
 * Runs the canonical rubric's verification commands against a target bundle
 * directory and produces a MUST/SHOULD/MAY compliance score.
 *
 * Usage:
 *   php audit.php /path/to/bundle [--json] [--rubric=PATH] [--only=MUST,SHOULD] [--quiet]
 *
 * Exit code: 0 if every MUST rule passes, 1 otherwise (use as a CI gate).
 */

declare(strict_types=1);

error_reporting(E_ALL);

$argvCopy = $argv;
array_shift($argvCopy);

$target = null;
$json = false;
$quiet = false;
$only = null;
$rubricPath = __DIR__ . '/../skills/symfony-bundle-rubric/rubric.json';

foreach ($argvCopy as $arg) {
    if ($arg === '--json') {
        $json = true;
    } elseif ($arg === '--quiet') {
        $quiet = true;
    } elseif (str_starts_with($arg, '--rubric=')) {
        $rubricPath = substr($arg, 9);
    } elseif (str_starts_with($arg, '--only=')) {
        $only = array_map('trim', explode(',', strtoupper(substr($arg, 7))));
    } elseif (!str_starts_with($arg, '--')) {
        $target = $arg;
    }
}

if ($target === null) {
    fwrite(STDERR, "Usage: php audit.php /path/to/bundle [--json] [--rubric=PATH] [--only=MUST,SHOULD] [--quiet]\n");
    exit(2);
}

$target = realpath($target) ?: $target;
if (!is_dir($target)) {
    fwrite(STDERR, "ERROR: target directory not found: {$target}\n");
    exit(2);
}
if (!is_file($rubricPath)) {
    fwrite(STDERR, "ERROR: rubric not found: {$rubricPath}\n");
    exit(2);
}

$rubric = json_decode((string) file_get_contents($rubricPath), true);
if (!is_array($rubric) || !isset($rubric['rules'])) {
    fwrite(STDERR, "ERROR: invalid rubric JSON at {$rubricPath}\n");
    exit(2);
}

/**
 * Run a verification snippet in the target directory; return true on exit 0.
 */
function runCheck(string $cmd, string $cwd): array
{
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    // `timeout` guards pathological greps; bash for the && / || / pipefail idioms.
    $wrapped = 'timeout 25 bash -c ' . escapeshellarg($cmd);
    $proc = proc_open($wrapped, $descriptors, $pipes, $cwd, null);
    if (!is_resource($proc)) {
        return [false, 'could not spawn shell'];
    }
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);

    return [$code === 0, trim((string) ($err ?: $out))];
}

$results = [];
$tally = [
    'MUST' => ['pass' => 0, 'fail' => 0],
    'SHOULD' => ['pass' => 0, 'fail' => 0],
    'MAY' => ['pass' => 0, 'fail' => 0],
];
$byDimension = [];

foreach ($rubric['rules'] as $rule) {
    $level = strtoupper($rule['level'] ?? 'MAY');
    if ($only !== null && !in_array($level, $only, true)) {
        continue;
    }
    $verification = $rule['verification'] ?? 'true';
    [$pass, $detail] = runCheck($verification, $target);

    $tally[$level][$pass ? 'pass' : 'fail']++;
    $dim = $rule['dimension'] ?? 'other';
    $byDimension[$dim] ??= ['pass' => 0, 'fail' => 0];
    $byDimension[$dim][$pass ? 'pass' : 'fail']++;

    $results[] = [
        'id' => $rule['id'] ?? '?',
        'dimension' => $dim,
        'level' => $level,
        'rule' => $rule['rule'] ?? '',
        'pass' => $pass,
        'detail' => $detail,
    ];
}

$mustTotal = $tally['MUST']['pass'] + $tally['MUST']['fail'];
$shouldTotal = $tally['SHOULD']['pass'] + $tally['SHOULD']['fail'];
$mayTotal = $tally['MAY']['pass'] + $tally['MAY']['fail'];

// Weighted score: MUST counts 3, SHOULD 2, MAY 1.
$earned = $tally['MUST']['pass'] * 3 + $tally['SHOULD']['pass'] * 2 + $tally['MAY']['pass'];
$possible = $mustTotal * 3 + $shouldTotal * 2 + $mayTotal;
$score = $possible > 0 ? round($earned / $possible * 100, 1) : 0.0;
$mustOk = $tally['MUST']['fail'] === 0;

if ($json) {
    echo json_encode([
        'target' => $target,
        'score' => $score,
        'must_compliant' => $mustOk,
        'tally' => $tally,
        'by_dimension' => $byDimension,
        'results' => $results,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
    exit($mustOk ? 0 : 1);
}

$RED = "\033[31m";
$GREEN = "\033[32m";
$YELLOW = "\033[33m";
$BLUE = "\033[34m";
$BOLD = "\033[1m";
$DIM = "\033[2m";
$OFF = "\033[0m";

echo "\n{$BOLD}symfony-bundle-forge — audit{$OFF}\n";
echo "target: {$target}\n";
echo str_repeat('─', 72) . "\n";

if (!$quiet) {
    $currentDim = null;
    foreach ($results as $r) {
        if ($r['dimension'] !== $currentDim) {
            $currentDim = $r['dimension'];
            echo "\n{$BLUE}{$BOLD}" . strtoupper(str_replace('-', ' ', $currentDim)) . "{$OFF}\n";
        }
        $mark = $r['pass'] ? "{$GREEN}✔{$OFF}" : ($r['level'] === 'MUST' ? "{$RED}✘{$OFF}" : "{$YELLOW}○{$OFF}");
        $lvl = $r['level'] === 'MUST' ? "{$BOLD}MUST {$OFF}" : ($r['level'] === 'SHOULD' ? 'SHOULD' : '  MAY ');
        printf("  %s %s %-42s", $mark, $lvl, $r['id']);
        if (!$r['pass']) {
            echo " {$DIM}" . substr(str_replace("\n", ' ', $r['rule']), 0, 70) . "{$OFF}";
        }
        echo "\n";
    }
}

echo "\n" . str_repeat('─', 72) . "\n";
echo "{$BOLD}Résumé{$OFF}\n";
printf("  MUST   : %s%d/%d%s\n", $mustOk ? $GREEN : $RED, $tally['MUST']['pass'], $mustTotal, $OFF);
printf("  SHOULD : %s%d/%d%s\n", $YELLOW, $tally['SHOULD']['pass'], $shouldTotal, $OFF);
printf("  MAY    : %d/%d\n", $tally['MAY']['pass'], $mayTotal);
printf("  %sScore pondéré : %.1f%%%s\n", $BOLD, $score, $OFF);
echo "  Verdict : " . ($mustOk
    ? "{$GREEN}{$BOLD}État de l'art — tous les MUST passent{$OFF}"
    : "{$RED}{$BOLD}" . $tally['MUST']['fail'] . " MUST en échec — pas encore conforme{$OFF}") . "\n\n";

exit($mustOk ? 0 : 1);
