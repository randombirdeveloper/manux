<?php

declare(strict_types=1);

namespace App\Seo\Feed;

final class RssFeedBuilder
{
    public function build(
        string $title,
        string $siteUrl,
        string $feedUrl,
        array $entries,
        ?string $description = null,
        ?string $language = null,
        ?string $lastBuildDate = null
    ): string {
        $buildDate = $lastBuildDate ?? date('r');
        $desc = $description ?? $title;
        $lang = $language ?? (function_exists('app_locale') ? app_locale() : 'tr');

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">';
        $xml[] = '  <channel>';
        $xml[] = '    <title>' . htmlspecialchars($title, ENT_XML1, 'UTF-8') . '</title>';
        $xml[] = '    <link>' . htmlspecialchars($siteUrl, ENT_XML1, 'UTF-8') . '</link>';
        $xml[] = '    <description>' . htmlspecialchars($desc, ENT_XML1, 'UTF-8') . '</description>';
        $xml[] = '    <language>' . htmlspecialchars($lang, ENT_XML1, 'UTF-8') . '</language>';
        $xml[] = '    <lastBuildDate>' . htmlspecialchars(date('r', strtotime($buildDate) ?: time()), ENT_XML1, 'UTF-8') . '</lastBuildDate>';
        $xml[] = '    <atom:link href="' . htmlspecialchars($feedUrl, ENT_XML1, 'UTF-8') . '" rel="self" type="application/rss+xml"/>';

        foreach ($entries as $entry) {
            $entryTitle = (string)($entry['title'] ?? '');
            $entryUrl = (string)($entry['url'] ?? '');
            $entryGuid = (string)($entry['id'] ?? $entryUrl);
            $entryDate = (string)($entry['updated_at'] ?? $entry['created_at'] ?? $buildDate);
            $entryAuthor = (string)($entry['author'] ?? 'Anonymous');
            $entryContent = (string)($entry['content'] ?? '');

            $pubDate = date('r', strtotime($entryDate) ?: time());

            $xml[] = '    <item>';
            $xml[] = '      <title>' . htmlspecialchars($entryTitle, ENT_XML1, 'UTF-8') . '</title>';
            $xml[] = '      <link>' . htmlspecialchars($entryUrl, ENT_XML1, 'UTF-8') . '</link>';
            $xml[] = '      <guid isPermaLink="true">' . htmlspecialchars($entryGuid, ENT_XML1, 'UTF-8') . '</guid>';
            $xml[] = '      <pubDate>' . htmlspecialchars($pubDate, ENT_XML1, 'UTF-8') . '</pubDate>';
            $xml[] = '      <author>' . htmlspecialchars($entryAuthor, ENT_XML1, 'UTF-8') . '</author>';
            $xml[] = '      <description><![CDATA[' . $entryContent . ']]></description>';
            $xml[] = '    </item>';
        }

        $xml[] = '  </channel>';
        $xml[] = '</rss>';

        return implode(PHP_EOL, $xml);
    }
}
