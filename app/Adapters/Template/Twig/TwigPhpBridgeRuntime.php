<?php

declare(strict_types=1);

namespace App\Adapters\Template\Twig;

use App\Core\FileLoader;
use App\Core\Path;

final class TwigPhpBridgeRuntime
{
    public function substrVal(mixed $str, int $offset, ?int $length = null): string
    {
        return mb_substr((string)$str, $offset, $length);
    }
    public function strReplaceVal(mixed $search, mixed $replace, mixed $subject): string
    {
        $normalizedSearch = is_array($search) ? array_map(static fn (mixed $v): string => (string)$v, $search) : (string)$search;
        $normalizedReplace = is_array($replace) ? array_map(static fn (mixed $v): string => (string)$v, $replace) : (string)$replace;
        return (string)str_replace($normalizedSearch, $normalizedReplace, (string)$subject);
    }
    public function sprintfVal(string $format, mixed ...$args): string
    {
        return sprintf($format, ...$args);
    }
    public function explodeVal(string $separator, mixed $string, int $limit = PHP_INT_MAX): array
    {
        return $separator !== '' ? explode($separator, (string)$string, $limit) : [(string)$string];
    }
    public function implodeVal(?string $separator, mixed $array): string
    {
        return is_array($array) ? implode($separator ?? PHP_EOL, $array) : '';
    }
    public function countVal(mixed $value): int
    {
        return is_countable($value) ? count($value) : 0;
    }
    public function intvalVal(mixed $value): int
    {
        return (int)$value;
    }
    public function floatvalVal(mixed $value): float
    {
        return (float)$value;
    }
    public function strvalVal(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }
    public function boolvalVal(mixed $value): bool
    {
        return (bool)$value;
    }
    public function rawurlencodeVal(mixed $str): string
    {
        return rawurlencode((string)$str);
    }
    public function urlencodeVal(mixed $str): string
    {
        return urlencode((string)$str);
    }
    public function urldecodeVal(mixed $str): string
    {
        return urldecode((string)$str);
    }
    public function ucfirstVal(mixed $str): string
    {
        return ucfirst((string)$str);
    }
    public function strtolowerVal(mixed $str): string
    {
        return mb_strtolower((string)$str);
    }
    public function strtoupperVal(mixed $str): string
    {
        return mb_strtoupper((string)$str);
    }
    public function trimVal(mixed $str, string $chars = " \n\r\t\v\x00"): string
    {
        return trim((string)$str, $chars);
    }
    public function ltrimVal(mixed $str, string $chars = " \n\r\t\v\x00"): string
    {
        return ltrim((string)$str, $chars);
    }
    public function rtrimVal(mixed $str, string $chars = " \n\r\t\v\x00"): string
    {
        return rtrim((string)$str, $chars);
    }
    public function stripTagsVal(mixed $str): string
    {
        return strip_tags((string)$str);
    }
    public function htmlspecialcharsDecodeVal(mixed $str): string
    {
        return htmlspecialchars_decode((string)$str, ENT_QUOTES);
    }
    public function parseUrlVal(mixed $url, ?int $component = -1): mixed
    {
        return parse_url((string)$url, $component ?? PHP_URL_PATH);
    }
    public function numberFormatVal(mixed $num, int $decimals = 0, string $decPoint = '.', string $thousandsSep = ','): string
    {
        return number_format((float)$num, $decimals, $decPoint, $thousandsSep);
    }
    public function arrayKeyExistsVal(string|int $key, mixed $array): bool
    {
        return is_array($array) && array_key_exists($key, $array);
    }
    public function arraySliceVal(mixed $array, int $offset, ?int $length = null, bool $preserveKeys = false): array
    {
        return is_array($array) ? array_slice($array, $offset, $length, $preserveKeys) : [];
    }
    public function arrayKeysVal(mixed $array): array
    {
        return is_array($array) ? array_keys($array) : [];
    }
    public function arrayValuesVal(mixed $array): array
    {
        return is_array($array) ? array_values($array) : [];
    }
    public function arrayUniqueVal(mixed $array): array
    {
        return is_array($array) ? array_unique($array) : [];
    }
    public function arrayFilterVal(mixed $array): array
    {
        return is_array($array) ? array_filter($array) : [];
    }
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
    public function jsonEncodeVal(mixed $value): string
    {
        return (string)json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    public function roundVal(int|float|string $val, int $precision = 0): float
    {
        return round((float)$val, $precision);
    }
    public function absVal(int|float|string $val): float
    {
        return abs((float)$val);
    }
    public function strlenVal(mixed $str): int
    {
        return mb_strlen((string)$str);
    }
    public function nl2brVal(mixed $str): string
    {
        return nl2br((string)$str);
    }
    public function arrayFlipVal(mixed $arr): array
    {
        return is_array($arr) ? array_flip(array_filter($arr, fn ($v) => is_string($v) || is_int($v))) : [];
    }
    public function methodExistsVal(mixed $obj, string $method): bool
    {
        return (is_object($obj) || is_string($obj)) && method_exists($obj, $method);
    }
    public function propertyExistsVal(mixed $obj, string $prop): bool
    {
        return (is_object($obj) || is_string($obj)) && property_exists($obj, $prop);
    }
    public function arrayChunkVal(mixed $arr, int $length, bool $preserveKeys = false): array
    {
        return is_array($arr) && $length > 0 ? array_chunk($arr, $length, $preserveKeys) : [];
    }
    public function arrayColumnVal(mixed $arr, string|int|null $colKey, string|int|null $indexKey = null): array
    {
        return is_array($arr) ? array_column($arr, $colKey, $indexKey) : [];
    }
    public function arrayReverseVal(mixed $arr, bool $preserveKeys = false): array
    {
        return is_array($arr) ? array_reverse($arr, $preserveKeys) : [];
    }
    public function arraySearchVal(mixed $needle, mixed $haystack, bool $strict = false): int|string|false
    {
        return is_array($haystack) ? array_search($needle, $haystack, $strict) : false;
    }
    public function basenameVal(mixed $path, string $suffix = ''): string
    {
        return basename((string)$path, $suffix);
    }
    public function isNullVal(mixed $val): bool
    {
        return $val === null;
    }
    public function isBoolVal(mixed $val): bool
    {
        return is_bool($val);
    }
    public function isIntVal(mixed $val): bool
    {
        return is_int($val);
    }
    public function isScalarVal(mixed $val): bool
    {
        return is_scalar($val);
    }
    public function pregSplitVal(string $pattern, mixed $subject, int $limit = -1): array
    {
        return preg_split($pattern, (string)$subject, $limit) ?: [];
    }
    public function arrayDiffKeyVal(mixed $arr, mixed ...$rest): array
    {
        return is_array($arr) ? array_diff_key($arr, ...array_filter($rest, 'is_array')) : [];
    }
    public function strRepeatVal(mixed $str, int $times): string
    {
        return str_repeat((string)$str, max(0, $times));
    }
    public function uniqidVal(string $prefix = '', bool $moreEntropy = false): string
    {
        return uniqid($prefix, $moreEntropy);
    }
    public function dirnameVal(mixed $path, int $levels = 1): string
    {
        return dirname((string)$path, max(1, $levels));
    }
    public function ucwordsVal(mixed $str): string
    {
        return ucwords((string)$str);
    }
    public function randomBytesVal(int $length = 16): string
    {
        return random_bytes(max(1, $length));
    }
    public function bin2hexVal(mixed $str): string
    {
        return bin2hex((string)$str);
    }
    public function substrCountVal(mixed $haystack, mixed $needle): int
    {
        return (string)$needle !== '' ? substr_count((string)$haystack, (string)$needle) : 0;
    }
    public function isCallableVal(mixed $val): bool
    {
        return is_callable($val);
    }
    public function htmlEntityDecodeVal(mixed $str): string
    {
        return html_entity_decode((string)$str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    public function pathAppVal(string $sub = ''): string
    {
        return Path::app($sub);
    }
    public function pathPublicVal(string $sub = ''): string
    {
        return Path::public($sub);
    }
    public function pathThemesVal(string $sub = ''): string
    {
        return Path::themes($sub);
    }
    public function fileExistsVal(mixed $path): bool
    {
        return is_string($path) && $path !== '' && (file_exists($path) || file_exists(FileLoader::path($path)));
    }
    public function hashVal(string $algo, mixed $data): string
    {
        return hash($algo, (string)$data);
    }
}
