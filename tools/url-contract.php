#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * URL contract checker.
 *
 * Reads tests/fixtures/url-contract.php and verifies that every legacy URL
 * still has (a) its entry script, (b) a readable query parameter, (c) a route
 * value registered in the route table, and (d) an existing handler/endpoint.
 *
 * The same function is used by tests/UrlContractTest.php so the contract is
 * enforced on every test run, including while pages are converted to
 * controllers (the tool reads routes/web.php when it exists).
 */

if (!defined('MIKHMON_URL_CONTRACT_TOOL')) {
    define('MIKHMON_URL_CONTRACT_TOOL', true);
}

/**
 * Read a file for the contract checker, returning an empty string when the
 * file cannot be read.
 */
/**
 * Resolve a contract path that may now live under public/ (Phase 6).
 */
function mikhmon_url_contract_path(string $root, string $relative): string
{
    $relative = ltrim($relative, '/');
    $candidates = [
        $root . '/' . $relative,
        $root . '/public/' . $relative,
    ];
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    return $candidates[0];
}

function mikhmon_url_contract_read(string $path): string
{
    if (!is_file($path)) {
        return '';
    }
    $contents = @file_get_contents($path);
    return is_string($contents) ? $contents : '';
}

/**
 * Validate the URL contract and return human-readable errors.
 *
 * @return array<int,string>
 */
function mikhmon_url_contract_errors(string $root): array
{
    $root = rtrim($root, '/');
    $contractFile = $root . '/tests/fixtures/url-contract.php';
    if (!is_file($contractFile)) {
        return ['fixture not found: tests/fixtures/url-contract.php'];
    }
    $contract = require $contractFile;
    if (!is_array($contract)) {
        return ['fixture did not return an array'];
    }

    $errors = [];
    $entryScripts = isset($contract['entry_scripts']) && is_array($contract['entry_scripts'])
        ? $contract['entry_scripts']
        : [];
    $routeTables = isset($contract['route_tables']) && is_array($contract['route_tables'])
        ? $contract['route_tables']
        : [];
    $pages = isset($contract['pages']) && is_array($contract['pages']) ? $contract['pages'] : [];
    $endpoints = isset($contract['endpoints']) && is_array($contract['endpoints']) ? $contract['endpoints'] : [];

    if ($pages === []) {
        $errors[] = 'contract has no pages';
    }
    if ($endpoints === []) {
        $errors[] = 'contract has no endpoints';
    }

    $entryText = [];
    foreach ($entryScripts as $name => $relative) {
        $absolute = mikhmon_url_contract_path($root, (string)$relative);
        if (!is_file($absolute)) {
            $errors[] = sprintf('entry script [%s] is missing: %s', (string)$name, (string)$relative);
            continue;
        }
        $entryText[(string)$name] = mikhmon_url_contract_read($absolute);
    }

    $routeText = [];
    foreach ($routeTables as $name => $candidates) {
        $routeText[(string)$name] = [];
        foreach ((array)$candidates as $candidate) {
            $text = mikhmon_url_contract_read(mikhmon_url_contract_path($root, (string)$candidate));
            if ($text !== '') {
                $routeText[(string)$name][] = ['file' => (string)$candidate, 'text' => $text];
            }
        }
        if ($routeText[(string)$name] === []) {
            $errors[] = sprintf('no route table found for [%s]', (string)$name);
        }
    }

    foreach ($pages as $index => $page) {
        if (!is_array($page)) {
            $errors[] = sprintf('page #%d is not an array', (int)$index);
            continue;
        }
        $script = (string)($page['script'] ?? '');
        $param = (string)($page['param'] ?? '');
        $value = $page['value'] ?? null;
        $handler = (string)($page['handler'] ?? '');
        $label = sprintf('%s?%s=%s', $script, $param, $value === null ? '<any>' : (string)$value);

        if (!isset($entryText[$script])) {
            $errors[] = sprintf('%s: unknown entry script "%s"', $label, $script);
            continue;
        }
        if ($param === '') {
            $errors[] = sprintf('%s: empty param', $label);
            continue;
        }
        $needleSingle = "\$_GET['" . $param . "']";
        $needleDouble = '$_GET["' . $param . '"]';
        if (strpos($entryText[$script], $needleSingle) === false
            && strpos($entryText[$script], $needleDouble) === false
        ) {
            $errors[] = sprintf('%s: entry script does not read $_GET[%s]', $label, $param);
        }
        if ($handler === '' || !is_file(mikhmon_url_contract_path($root, $handler))) {
            if (empty($page['knownBroken'])) {
                $errors[] = sprintf('%s: handler is missing: %s', $label, $handler);
            }
        }
        if ($value !== null) {
            $pattern = '/["\']' . preg_quote((string)$value, '/') . '["\']/';
            $matched = false;
            foreach ($routeText[$script] ?? [] as $table) {
                if (preg_match($pattern, $table['text']) === 1) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                $errors[] = sprintf('%s: route value not registered in route table', $label);
            }
        }
    }

    foreach ($endpoints as $endpoint) {
        if (!is_file(mikhmon_url_contract_path($root, (string)$endpoint))) {
            $errors[] = sprintf('endpoint is missing: %s', (string)$endpoint);
        }
    }

    return $errors;
}

/**
 * CLI entry point.
 *
 * @param array<int,string> $argv
 */
function mikhmon_url_contract_main(array $argv): int
{
    $root = dirname(__DIR__);
    $contract = is_file($root . '/tests/fixtures/url-contract.php')
        ? require $root . '/tests/fixtures/url-contract.php'
        : [];
    $pages = isset($contract['pages']) && is_array($contract['pages']) ? count($contract['pages']) : 0;
    $endpoints = isset($contract['endpoints']) && is_array($contract['endpoints']) ? count($contract['endpoints']) : 0;

    $errors = mikhmon_url_contract_errors($root);
    if ($errors === []) {
        printf(
            "URL contract: OK (%d page URLs, %d endpoints verified).\n",
            $pages,
            $endpoints,
        );
        return 0;
    }

    echo "URL contract: FAILED\n";
    foreach ($errors as $error) {
        echo '  - ' . $error . "\n";
    }
    return 1;
}

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    exit(mikhmon_url_contract_main($_SERVER['argv'] ?? []));
}
