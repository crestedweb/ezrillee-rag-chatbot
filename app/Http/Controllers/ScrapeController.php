<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Browsershot\Browsershot;

class ScrapeController extends Controller
{
    public function scrapePage(Request $request)
    {
        $url = $request->input('url');

        if (!$url) {
            return response()->json(['error' => 'URL is required']);
        }

        try {
            // Render page (with JS executed)
            $html = Browsershot::url($url)
                        ->bodyHtml();
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to fetch URL: ' . $e->getMessage()]);
        }

        // Extract <title>
        preg_match("/<title>(.*?)<\/title>/is", $html, $title);
        $pageTitle = $title[1] ?? 'No title found';

        // Extract multiple tags
        $tags = ['p', 'div', 'span', 'a', 'h1', 'h2', 'h3', 'h4', 'li'];
        $chunks = [];

        foreach ($tags as $tag) {
            preg_match_all("/<$tag.*?>(.*?)<\/$tag>/is", $html, $matches);
            foreach ($matches[1] as $text) {
                $clean = strip_tags($text);
                $clean = trim($clean);
                if ($clean && strlen($clean) > 10) {
                    $chunks[] = ['text' => $clean];
                }
            }
        }

        // Save to local JSON
        $fileName = storage_path('app/pages.json');
        $allPages = file_exists($fileName) ? json_decode(file_get_contents($fileName), true) : [];
        $allPages[] = [
            'url' => $url,
            'title' => $pageTitle,
            'chunks' => $chunks
        ];
        file_put_contents($fileName, json_encode($allPages, JSON_PRETTY_PRINT));

        return response()->json([
            'message' => 'Page scraped successfully!',
            'data' => [
                'url' => $url,
                'title' => $pageTitle,
                'chunk_count' => count($chunks)
            ]
        ]);
    }
}
