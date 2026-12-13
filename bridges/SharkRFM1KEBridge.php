<?php declare(strict_types=1);

class SharkRFM1KEBridge extends BridgeAbstract
{
    const NAME        = 'SharkRF M1KE Changelog';
    const URI         = 'https://www.sharkrf.com/products/m1ke/changelog/beta/';
    const DESCRIPTION = 'Returns firmware changelog entries (stable and beta) for the SharkRF M1KE device.';
    const MAINTAINER  = 'WB3IHY';
    const PARAMETERS  = [
        '' => [
            'filter' => [
                'name'     => 'Release type',
                'type'     => 'list',
                'values'   => [
                    'All releases'   => 'all',
                    'Stable only'    => 'stable',
                    'Beta only'      => 'beta',
                ],
                'defaultValue' => 'all',
            ],
        ],
    ];
    const CACHE_TIMEOUT = 3600; // 1 hour

    public function collectData(): void
    {
        $filter = $this->getInput('filter') ?? 'all';

        $dom = getSimpleHTMLDOM(self::URI);

        // Each release is an <h2> tag, e.g. <h2>v57 (beta)</h2>
        // followed by a <ul> with bullet points.
        foreach ($dom->find('h2') as $h2) {
            $rawTitle = trim($h2->plaintext);

            // Skip the page-level headings that are not version entries.
            // Version headings match the pattern: v<number> (<type>)
            if (!preg_match('/^v(\d+)\s*\((stable|beta)\)$/i', $rawTitle, $matches)) {
                continue;
            }

            $version     = (int) $matches[1];
            $releaseType = strtolower($matches[2]); // 'stable' or 'beta'

            // Apply filter
            if ($filter !== 'all' && $releaseType !== $filter) {
                continue;
            }

            // Collect the <ul> that immediately follows the <h2>
            $contentHtml = '';
            $next = $h2->next_sibling();
            while ($next !== null && $next->tag !== 'h2') {
                if ($next->tag === 'ul') {
                    $contentHtml .= $next->outertext;
                }
                $next = $next->next_sibling();
            }

            $title = 'M1KE ' . $rawTitle;

            // Use the version number as a stable uid so the entry doesn't
            // re-appear as "new" every time the page is fetched.
            $uid = 'sharkrf-m1ke-v' . $version;

            $this->items[] = [
                'uri'     => self::URI . '#' . urlencode(strtolower(str_replace(' ', '-', $rawTitle))),
                'title'   => $title,
                'content' => $contentHtml ?: '<p>(No details listed)</p>',
                'uid'     => $uid,
                'categories' => [$releaseType],
            ];
        }

        // Present newest versions first (highest version number first).
        // The page already lists them in descending order, but let's be explicit.
        usort($this->items, function ($a, $b) {
            // Extract version numbers from uids: sharkrf-m1ke-v<N>
            $va = (int) preg_replace('/\D/', '', $a['uid']);
            $vb = (int) preg_replace('/\D/', '', $b['uid']);
            return $vb - $va;
        });
    }
}
