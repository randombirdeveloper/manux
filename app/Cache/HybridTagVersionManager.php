<?php

declare(strict_types=1);

namespace App\Cache;

use Psr\SimpleCache\CacheInterface;

final class HybridTagVersionManager
{
    public const string TAG_WRAPPER_SENTINEL = '__HYBRID_TAG_WRAPPER__';
    public const string TAG_VERSION_PREFIX = '_hybrid_tv:';
    public const string NULL_SENTINEL = '__HYBRID_CACHE_NULL__';

    public function getTagVersion(string $tag, CacheInterface $persistentL2, array &$tagVersions): int
    {
        if (isset($tagVersions[$tag])) {
            return $tagVersions[$tag];
        }

        $stored = null;
        try {
            $stored = $persistentL2->get(self::TAG_VERSION_PREFIX . $tag, null);
        } catch (\Throwable) {
            $stored = null;
        }

        $version = is_int($stored) && $stored > 0 ? $stored : 1;
        $tagVersions[$tag] = $version;
        return $version;
    }

    public function getTagVersions(array $tags, CacheInterface $persistentL2, array &$tagVersions): array
    {
        $versions = [];
        foreach ($tags as $tag) {
            $tagStr = (string)$tag;
            $versions[$tagStr] = $this->getTagVersion($tagStr, $persistentL2, $tagVersions);
        }
        return $versions;
    }

    public function areTagVersionsValid(array $recordedTagVersions, CacheInterface $persistentL2, array &$tagVersions): bool
    {
        foreach ($recordedTagVersions as $tag => $recordedVersion) {
            if ($this->getTagVersion((string)$tag, $persistentL2, $tagVersions) > (int)$recordedVersion) {
                return false;
            }
        }
        return true;
    }

    public function flushTags(
        array $tags,
        CacheInterface $persistentL2,
        array &$memoryL1,
        array &$l1KeyTags,
        array &$tagVersions,
        bool $supportsFlushTags
    ): bool {
        if (empty($tags)) {
            return true;
        }

        $tagLookup = array_fill_keys($tags, true);
        foreach ($l1KeyTags as $key => $keyTags) {
            foreach ($keyTags as $t) {
                if (isset($tagLookup[$t])) {
                    unset($memoryL1[$key], $l1KeyTags[$key]);
                    break;
                }
            }
        }

        foreach ($tags as $tag) {
            $tagStr = (string)$tag;
            $newVer = $this->getTagVersion($tagStr, $persistentL2, $tagVersions) + 1;
            $tagVersions[$tagStr] = $newVer;
            try {
                $persistentL2->set(self::TAG_VERSION_PREFIX . $tagStr, $newVer, 0);
            } catch (\Throwable) {
                $tagVersions[$tagStr] = $newVer;
            }
        }

        if ($supportsFlushTags && method_exists($persistentL2, 'flushTags')) {
            return $persistentL2->flushTags($tags);
        }

        return true;
    }

    public function wrapValue(mixed $value, array $activeTags, CacheInterface $persistentL2, array &$tagVersions): mixed
    {
        if (empty($activeTags)) {
            return $value;
        }

        return [
            '__type' => self::TAG_WRAPPER_SENTINEL,
            'value' => $value,
            'tags' => $activeTags,
            'tag_versions' => $this->getTagVersions($activeTags, $persistentL2, $tagVersions),
        ];
    }

    public function unpackCachedValue(
        string $key,
        mixed $raw,
        CacheInterface $persistentL2,
        array &$tagVersions,
        callable $deleteCallback
    ): mixed {
        if (is_array($raw) && ($raw['__type'] ?? null) === self::TAG_WRAPPER_SENTINEL) {
            $recordedVersions = (array)($raw['tag_versions'] ?? []);
            if (!$this->areTagVersionsValid($recordedVersions, $persistentL2, $tagVersions)) {
                $deleteCallback($key);
                return null;
            }
            return $raw['value'] === self::NULL_SENTINEL ? null : $raw['value'];
        }

        return $raw === self::NULL_SENTINEL ? null : $raw;
    }
}
