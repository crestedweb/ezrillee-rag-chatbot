<?php

namespace App\Helpers;

class RagHelper
{
    public static function chunkText($text, $chunkSize = 200)
    {
        $words = explode(' ', $text);
        $chunks = array_chunk($words, $chunkSize);
        return array_map(fn($c) => implode(' ', $c), $chunks);
    }

    public static function cosineSimilarity($vecA, $vecB)
    {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($vecA as $i => $a) {
            $b = $vecB[$i] ?? 0;
            $dot += $a * $b;
            $normA += $a * $a;
            $normB += $b * $b;
        }

        return $normA && $normB ? $dot / (sqrt($normA) * sqrt($normB)) : 0;
    }
}
