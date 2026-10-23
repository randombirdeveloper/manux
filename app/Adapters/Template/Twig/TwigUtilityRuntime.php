<?php

declare(strict_types=1);

namespace App\Adapters\Template\Twig;

use App\Core\Config;
use App\View\TemplateEngine;
use App\View\Theme\StyleLoader;

final class TwigUtilityRuntime
{
    public function styleLoader(): StyleLoader
    {
        return StyleLoader::getInstance();
    }

    public function enqueueStyle(string $handle): string
    {
        StyleLoader::getInstance()->enqueue($handle);
        return '';
    }

    public function enqueueScript(string $handle): string
    {
        StyleLoader::getInstance()->enqueue($handle);
        return '';
    }

    public function loadDefaultStyles(?string $scope = null): string
    {
        StyleLoader::getInstance()->loadDefaults($scope);
        return '';
    }

    public function renderStyles(): string
    {
        return StyleLoader::getInstance()->renderStyles();
    }

    public function renderScripts(bool $footer = true): string
    {
        return StyleLoader::getInstance()->renderScripts($footer);
    }

    public function renderNavigationManifest(): string
    {
        return StyleLoader::getInstance()->renderNavigationManifest();
    }

    public function sanitize(mixed $value, string $context = 'text'): string
    {
        return function_exists('sanitize') ? sanitize($value, $context) : htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function jsonDecode(mixed $json, bool $assoc = true): mixed
    {
        if (!is_string($json) || trim($json) === '') {
            return $assoc ? [] : null;
        }
        return json_decode($json, $assoc);
    }

    public function md5Hash(mixed $value): string
    {
        return md5((string)$value);
    }

    public function ceilVal(int|float|string $value): int
    {
        return (int)ceil((float)$value);
    }

    public function floorVal(int|float|string $value): int
    {
        return (int)floor((float)$value);
    }

    public function strtotimeVal(mixed $datetime): int
    {
        if (is_numeric($datetime)) {
            return (int)$datetime;
        }
        if (!is_string($datetime) || trim($datetime) === '') {
            return 0;
        }
        $ts = strtotime($datetime);
        return $ts === false ? 0 : $ts;
    }

    public function timeVal(): int { return time(); }
    public function dateVal(string $format = 'Y-m-d H:i:s', ?int $timestamp = null): string { return date($format, $timestamp ?? time()); }
    public function httpBuildQuery(array $data): string { return http_build_query($data); }
    public function strStartsWith(mixed $haystack, mixed $needle): bool { return str_starts_with((string)$haystack, (string)$needle); }
    public function strEndsWith(mixed $haystack, mixed $needle): bool { return str_ends_with((string)$haystack, (string)$needle); }
    public function strContains(mixed $haystack, mixed $needle): bool { return str_contains((string)$haystack, (string)$needle); }
    public function inArrayVal(mixed $needle, mixed $haystack, bool $strict = false): bool { return is_array($haystack) && in_array($needle, $haystack, $strict); }
    public function isArrayVal(mixed $value): bool { return is_array($value); }
    public function isStringVal(mixed $value): bool { return is_string($value); }
    public function isNumericVal(mixed $value): bool { return is_numeric($value); }
    public function isObjectVal(mixed $value): bool { return is_object($value); }
    public function pregMatch(string $pattern, mixed $subject): bool { return preg_match($pattern, (string)$subject) === 1; }
    public function pregReplace(string $pattern, string $replacement, mixed $subject): string { return (string)preg_replace($pattern, $replacement, (string)$subject); }
    public function configGet(?string $key = null, mixed $default = null): mixed { return function_exists('config') ? config($key, $default) : Config::get((string)$key, $default); }
    public function sharedGet(?string $key = null, mixed $default = null): mixed { return TemplateEngine::getShared($key, $default); }
    public function sessionGet(string $key, mixed $default = null): mixed { return $_SESSION[$key] ?? $default; }
    public function requestGet(string $key, mixed $default = null): mixed { return $_GET[$key] ?? $default; }
    public function cookieGet(string $key, mixed $default = null): mixed { return $_COOKIE[$key] ?? $default; }
    public function serverGet(string $key, mixed $default = null): mixed
    {
        $allowed = ['REQUEST_URI', 'REQUEST_METHOD', 'HTTP_HOST', 'HTTP_REFERER', 'HTTP_HX_REQUEST', 'HTTP_HX_BOOSTED', 'HTTP_HX_TARGET', 'HTTPS', 'QUERY_STRING'];
        if (!in_array(strtoupper($key), $allowed, true)) {
            return $default;
        }
        return $_SERVER[$key] ?? $default;
    }
    public function substrVal(mixed $str, int $offset, ?int $length = null): string { return mb_substr((string)$str, $offset, $length); }
    public function strReplaceVal(mixed $search, mixed $replace, mixed $subject): string
    {
        $normalizedSearch = is_array($search) ? array_map(static fn (mixed $v): string => (string)$v, $search) : (string)$search;
        $normalizedReplace = is_array($replace) ? array_map(static fn (mixed $v): string => (string)$v, $replace) : (string)$replace;
        return (string)str_replace($normalizedSearch, $normalizedReplace, (string)$subject);
    }
    public function sprintfVal(string $format, mixed ...$args): string { return sprintf($format, ...$args); }
    public function explodeVal(string $separator, mixed $string, int $limit = PHP_INT_MAX): array { return $separator !== '' ? explode($separator, (string)$string, $limit) : [(string)$string]; }
    public function implodeVal(?string $separator, mixed $array): string { return is_array($array) ? implode($separator ?? PHP_EOL, $array) : ''; }
    public function countVal(mixed $value): int { return is_countable($value) ? count($value) : 0; }
    public function intvalVal(mixed $value): int { return (int)$value; }
    public function floatvalVal(mixed $value): float { return (float)$value; }
    public function strvalVal(mixed $value): string { return is_scalar($value) ? (string)$value : ''; }
    public function boolvalVal(mixed $value): bool { return (bool)$value; }
    public function rawurlencodeVal(mixed $str): string { return rawurlencode((string)$str); }
    public function urlencodeVal(mixed $str): string { return urlencode((string)$str); }
    public function urldecodeVal(mixed $str): string { return urldecode((string)$str); }
    public function ucfirstVal(mixed $str): string { return ucfirst((string)$str); }
    public function strtolowerVal(mixed $str): string { return mb_strtolower((string)$str); }
    public function strtoupperVal(mixed $str): string { return mb_strtoupper((string)$str); }
    public function trimVal(mixed $str, string $chars = " \n\r\t\v\x00"): string { return trim((string)$str, $chars); }
    public function ltrimVal(mixed $str, string $chars = " \n\r\t\v\x00"): string { return ltrim((string)$str, $chars); }
    public function rtrimVal(mixed $str, string $chars = " \n\r\t\v\x00"): string { return rtrim((string)$str, $chars); }
    public function stripTagsVal(mixed $str): string { return strip_tags((string)$str); }
    public function htmlspecialcharsDecodeVal(mixed $str): string { return htmlspecialchars_decode((string)$str, ENT_QUOTES); }
    public function parseUrlVal(mixed $url, ?int $component = -1): mixed { return parse_url((string)$url, $component ?? PHP_URL_PATH); }
    public function numberFormatVal(mixed $num, int $decimals = 0, string $decPoint = '.', string $thousandsSep = ','): string { return number_format((float)$num, $decimals, $decPoint, $thousandsSep); }
    public function arrayKeyExistsVal(string|int $key, mixed $array): bool { return is_array($array) && array_key_exists($key, $array); }
    public function arraySliceVal(mixed $array, int $offset, ?int $length = null, bool $preserveKeys = false): array { return is_array($array) ? array_slice($array, $offset, $length, $preserveKeys) : []; }
    public function arrayKeysVal(mixed $array): array { return is_array($array) ? array_keys($array) : []; }
    public function arrayValuesVal(mixed $array): array { return is_array($array) ? array_values($array) : []; }
    public function arrayUniqueVal(mixed $array): array { return is_array($array) ? array_unique($array) : []; }
    public function arrayFilterVal(mixed $array): array { return is_array($array) ? array_filter($array) : []; }
    public function arrayMergeVal(mixed ...$arrays): array
    {
        $valid = array_filter($arrays, 'is_array');
        return $valid !== [] ? array_merge(...$valid) : [];
    }

    public function arraySetVal(mixed $array, string|int $key, mixed $value): array
    {
        $target = is_array($array) ? $array : [];
        $target[$key] = $value;
        return $target;
    }

    public function objectSetVal(mixed $object, string $key, mixed $value): mixed
    {
        if (is_object($object)) {
            $object->{$key} = $value;
        }
        return $object;
    }

    public function jsonEncodeVal(mixed $value): string { return (string)json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
    public function roundVal(int|float|string $val, int $precision = 0): float { return round((float)$val, $precision); }
    public function absVal(int|float|string $val): int|float { return abs((float)$val); }
    public function strlenVal(mixed $str): int { return mb_strlen((string)$str); }
    public function nl2brVal(mixed $str): string { return nl2br((string)$str); }
    public function arrayFlipVal(mixed $arr): array { return is_array($arr) ? array_flip(array_filter($arr, fn ($v) => is_string($v) || is_int($v))) : []; }
    public function methodExistsVal(mixed $obj, string $method): bool { return (is_object($obj) || is_string($obj)) && method_exists($obj, $method); }
    public function propertyExistsVal(mixed $obj, string $prop): bool { return (is_object($obj) || is_string($obj)) && property_exists($obj, $prop); }
    public function arrayChunkVal(mixed $arr, int $length, bool $preserveKeys = false): array { return is_array($arr) && $length > 0 ? array_chunk($arr, $length, $preserveKeys) : []; }
    public function arrayColumnVal(mixed $arr, string|int|null $colKey, string|int|null $indexKey = null): array { return is_array($arr) ? array_column($arr, $colKey, $indexKey) : []; }
    public function arrayReverseVal(mixed $arr, bool $preserveKeys = false): array { return is_array($arr) ? array_reverse($arr, $preserveKeys) : []; }
    public function arraySearchVal(mixed $needle, mixed $haystack, bool $strict = false): int|string|false { return is_array($haystack) ? array_search($needle, $haystack, $strict) : false; }
    public function basenameVal(mixed $path, string $suffix = ''): string { return basename((string)$path, $suffix); }
    public function isNullVal(mixed $val): bool { return $val === null; }
    public function isBoolVal(mixed $val): bool { return is_bool($val); }
    public function isIntVal(mixed $val): bool { return is_int($val); }
    public function isScalarVal(mixed $val): bool { return is_scalar($val); }
    public function pregSplitVal(string $pattern, mixed $subject, int $limit = -1): array { return preg_split($pattern, (string)$subject, $limit) ?: []; }
    public function arrayDiffKeyVal(mixed $arr, mixed ...$rest): array { return is_array($arr) ? array_diff_key($arr, ...array_filter($rest, 'is_array')) : []; }
    public function strRepeatVal(mixed $str, int $times): string { return str_repeat((string)$str, max(0, $times)); }
    public function uniqidVal(string $prefix = '', bool $moreEntropy = false): string { return uniqid($prefix, $moreEntropy); }
    public function dirnameVal(mixed $path, int $levels = 1): string { return dirname((string)$path, max(1, $levels)); }
    public function ucwordsVal(mixed $str): string { return ucwords((string)$str); }
    public function randomBytesVal(int $length = 16): string { return random_bytes(max(1, $length)); }
    public function bin2hexVal(mixed $str): string { return bin2hex((string)$str); }
    public function substrCountVal(mixed $haystack, mixed $needle): int { return (string)$needle !== '' ? substr_count((string)$haystack, (string)$needle) : 0; }
    public function isCallableVal(mixed $val): bool { return is_callable($val); }
    public function htmlEntityDecodeVal(mixed $str): string { return html_entity_decode((string)$str, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
    public function pathAppVal(string $sub = ''): string { return \App\Core\Path::app($sub); }
    public function pathPublicVal(string $sub = ''): string { return \App\Core\Path::public($sub); }
    public function pathThemesVal(string $sub = ''): string { return \App\Core\Path::themes($sub); }
    public function fileExistsVal(mixed $path): bool { return is_string($path) && $path !== '' && (file_exists($path) || file_exists(\App\Core\FileLoader::path($path))); }
    public function hashVal(string $algo, mixed $data): string { return hash($algo, (string)$data); }
}
