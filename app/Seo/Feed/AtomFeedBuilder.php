<?php

declare(strict_types=1);

namespace App\Seo\Feed;

final class AtomFeedBuilder
{
    public function build(
        string $feedId,
        string $title,
        string $siteUrl,
        string $feedUrl,
        array $entries,
        ?string $subtitle = null,
        ?string $updatedAt = null
    ): string {
        $feedUpdated = $updatedAt ?? date('c');

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<feed xmlns="http://www.w3.org/2005/Atom">';
        $xml[] = '  <id>' . htmlspecialchars($feedId, ENT_XML1, 'UTF-8') . '</id>';
        $xml[] = '  <title>' . htmlspecialchars($title, ENT_XML1, 'UTF-8') . '</title>';
        if ($subtitle !== null && $subtitle !== '') {
            $xml[] = '  <subtitle>' . htmlspecialchars($subtitle, ENT_XML1, 'UTF-8') . '</subtitle>';
        }
        $xml[] = '  <updated>' . htmlspecialchars($feedUpdated, ENT_XML1, 'UTF-8') . '</updated>';
        $xml[] = '  <link rel="alternate" type="text/html" href="' . htmlspecialchars($siteUrl, ENT_XML1, 'UTF-8') . '"/>';
        $xml[] = '  <link rel="self" type="application/atom+xml" href="' . htmlspecialchars($feedUrl, ENT_XML1, 'UTF-8') . '"/>';

        foreach ($entries as $entry) {
            $entryId = (string)($entry['id'] ?? '');
            $entryTitle = (string)($entry['title'] ?? '');
            $entryUrl = (string)($entry['url'] ?? '');
            $entryUpdated = (string)($entry['updated_at'] ?? $entry['created_at'] ?? $feedUpdated);
            $entryAuthor = (string)($entry['author'] ?? 'Anonymous');
            $entryContent = (string)($entry['content'] ?? '');

            $xml[] = '  <entry>';
            $xml[] = '    <id>' . htmlspecialchars($entryId, ENT_XML1, 'UTF-8') . '</id>';
            $xml[] = '    <title>' . htmlspecialchars($entryTitle, ENT_XML1, 'UTF-8') . '</title>';
            $xml[] = '    <updated>' . htmlspecialchars(date('c', strtotime($entryUpdated) ?: time()), ENT_XML1, 'UTF-8') . '</updated>';
            $xml[] = '    <link rel="alternate" type="text/html" href="' . htmlspecialchars($entryUrl, ENT_XML1, 'UTF-8') . '"/>';
            $xml[] = '    <author>';
            $xml[] = '      <name>' . htmlspecialchars($entryAuthor, ENT_XML1, 'UTF-8') . '</name>';
            $xml[] = '    </author>';
            $xml[] = '    <content type="html"><![CDATA[' . $entryContent . ']]></content>';
            $xml[] = '  </entry>';
        }

        $xml[] = '</feed>';

        return implode(PHP_EOL, $xml);
    }
}
