<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class QueryService
{
    public function __construct(private readonly ScrapeService $scraper) {}

    /**
     * Scrape a page and answer a natural-language question about it.
     *
     * @return array{url: string, question: string, answer: array<string, mixed>}
     */
    public function answer(string $url, string $question): array
    {
        $page = $this->scraper->scrape($url, 'markdown');

        return [
            'url' => $page['url'],
            'question' => $question,
            'answer' => $this->resolveAnswer($question, $page['content']),
        ];
    }

    /**
     * Use Anthropic when a key is configured; otherwise return a clearly
     * labelled extractive stub so the endpoint stays usable in demo mode.
     *
     * @return array<string, mixed>
     */
    private function resolveAnswer(string $question, string $content): array
    {
        $key = config('services.anthropic.key');

        if (! $key) {
            return [
                'text' => $this->extractiveAnswer($question, $content),
                'model' => 'trawl-demo-extractive',
                'demo' => true,
                'note' => 'Set ANTHROPIC_API_KEY to enable real LLM-backed answers.',
            ];
        }

        $response = Http::withHeaders([
            'x-api-key' => $key,
            'anthropic-version' => '2023-06-01',
        ])->timeout(30)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('services.anthropic.model', 'claude-haiku-4-5-20251001'),
            'max_tokens' => 512,
            'messages' => [[
                'role' => 'user',
                'content' => "Answer the question using only the page content below.\n\n".
                    "Question: {$question}\n\nPage content:\n".Str::limit($content, 12000),
            ]],
        ]);

        return [
            'text' => $response->json('content.0.text', 'No answer returned.'),
            'model' => $response->json('model', config('services.anthropic.model')),
            'demo' => false,
        ];
    }

    /**
     * Naive extractive fallback: return the sentences that best overlap with
     * the question's keywords.
     */
    private function extractiveAnswer(string $question, string $content): string
    {
        $keywords = collect(Str::of(Str::lower($question))->matchAll('/[a-z]{4,}/'))
            ->reject(fn (string $w) => in_array($w, ['what', 'when', 'where', 'which', 'whose', 'does', 'this', 'that', 'with', 'about', 'their', 'they'], true))
            ->all();

        $sentences = preg_split('/(?<=[.!?])\s+/', strip_tags($content)) ?: [];

        $scored = collect($sentences)
            ->map(fn (string $s) => ['sentence' => trim($s), 'score' => $this->overlap($s, $keywords)])
            ->filter(fn (array $row) => $row['score'] > 0 && Str::length($row['sentence']) > 20)
            ->sortByDesc('score')
            ->take(3)
            ->pluck('sentence');

        return $scored->isNotEmpty()
            ? $scored->implode(' ')
            : 'No relevant passage found on the page for that question.';
    }

    /**
     * @param  list<string>  $keywords
     */
    private function overlap(string $sentence, array $keywords): int
    {
        $lower = Str::lower($sentence);
        $score = 0;
        foreach ($keywords as $keyword) {
            if (Str::contains($lower, $keyword)) {
                $score++;
            }
        }

        return $score;
    }
}
