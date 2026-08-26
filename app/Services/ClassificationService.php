<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ClassificationService
{
    public function __construct(private readonly BrandService $brands) {}

    /**
     * NAICS heuristic table: keyword => [code, title]. Seeded with common codes.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const NAICS = [
        'software' => ['511210', 'Software Publishers'],
        'saas' => ['511210', 'Software Publishers'],
        'app' => ['511210', 'Software Publishers'],
        'cloud' => ['518210', 'Data Processing, Hosting, and Related Services'],
        'hosting' => ['518210', 'Data Processing, Hosting, and Related Services'],
        'payment' => ['522320', 'Financial Transactions Processing & Clearinghouse Activities'],
        'bank' => ['522110', 'Commercial Banking'],
        'insurance' => ['524210', 'Insurance Agencies and Brokerages'],
        'restaurant' => ['722511', 'Full-Service Restaurants'],
        'coffee' => ['722515', 'Snack and Nonalcoholic Beverage Bars'],
        'retail' => ['454110', 'Electronic Shopping and Mail-Order Houses'],
        'ecommerce' => ['454110', 'Electronic Shopping and Mail-Order Houses'],
        'marketing' => ['541810', 'Advertising Agencies'],
        'advertising' => ['541810', 'Advertising Agencies'],
        'consulting' => ['541611', 'Administrative Management & General Management Consulting'],
        'health' => ['621111', 'Offices of Physicians'],
        'clinic' => ['621111', 'Offices of Physicians'],
        'education' => ['611310', 'Colleges, Universities, and Professional Schools'],
        'logistics' => ['488510', 'Freight Transportation Arrangement'],
        'shipping' => ['488510', 'Freight Transportation Arrangement'],
        'realestate' => ['531210', 'Offices of Real Estate Agents and Brokers'],
    ];

    /**
     * SIC heuristic table: keyword => [code, title]. Seeded with common codes.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const SIC = [
        'software' => ['7372', 'Prepackaged Software'],
        'saas' => ['7372', 'Prepackaged Software'],
        'app' => ['7372', 'Prepackaged Software'],
        'cloud' => ['7374', 'Computer Processing and Data Preparation'],
        'hosting' => ['7374', 'Computer Processing and Data Preparation'],
        'payment' => ['6099', 'Functions Related to Depository Banking'],
        'bank' => ['6021', 'National Commercial Banks'],
        'insurance' => ['6411', 'Insurance Agents, Brokers and Service'],
        'restaurant' => ['5812', 'Eating Places'],
        'coffee' => ['5812', 'Eating Places'],
        'retail' => ['5961', 'Catalog and Mail-Order Houses'],
        'ecommerce' => ['5961', 'Catalog and Mail-Order Houses'],
        'marketing' => ['7311', 'Advertising Agencies'],
        'advertising' => ['7311', 'Advertising Agencies'],
        'consulting' => ['8742', 'Management Consulting Services'],
        'health' => ['8011', 'Offices and Clinics of Medical Doctors'],
        'clinic' => ['8011', 'Offices and Clinics of Medical Doctors'],
        'education' => ['8221', 'Colleges, Universities, and Professional Schools'],
        'logistics' => ['4731', 'Arrangement of Transportation of Freight'],
        'shipping' => ['4731', 'Arrangement of Transportation of Freight'],
        'realestate' => ['6531', 'Real Estate Agents and Managers'],
    ];

    /**
     * Classify a company by domain or name into a NAICS or SIC code.
     *
     * @return array{input: string, scheme: string, code: ?string, title: ?string, confidence: float, demo: bool}
     */
    public function classify(string $input, string $scheme = 'naics'): array
    {
        $scheme = $scheme === 'sic' ? 'sic' : 'naics';
        $text = $this->signalText($input);

        $key = config('services.anthropic.key');

        if ($key) {
            $ai = $this->classifyWithAi($text, $scheme, $key);
            if ($ai !== null) {
                return ['input' => $input, 'scheme' => $scheme, 'demo' => false, ...$ai];
            }
        }

        $match = $this->heuristic($text, $scheme);

        return [
            'input' => $input,
            'scheme' => $scheme,
            'code' => $match['code'],
            'title' => $match['title'],
            'confidence' => $match['confidence'],
            'demo' => true,
        ];
    }

    /**
     * Build a text signal from the input: if it looks like a domain, fetch the
     * brand name + description; otherwise use the raw company string.
     */
    private function signalText(string $input): string
    {
        $text = $input;

        if (Str::contains($input, '.') && ! Str::contains($input, ' ')) {
            try {
                $profile = $this->brands->profile($input);
                $text = trim(($profile['name'] ?? '').' '.($profile['description'] ?? '').' '.$profile['domain']);
            } catch (\Throwable) {
                $text = $input;
            }
        }

        return Str::lower($text);
    }

    /**
     * @return array{code: ?string, title: ?string, confidence: float}
     */
    private function heuristic(string $text, string $scheme): array
    {
        $table = $scheme === 'sic' ? self::SIC : self::NAICS;
        $normalized = (string) preg_replace('/[^a-z0-9 ]/', ' ', $text);

        foreach ($table as $keyword => $entry) {
            if (Str::contains($normalized, $keyword)) {
                return ['code' => $entry[0], 'title' => $entry[1], 'confidence' => 0.6];
            }
        }

        // Default fallback to a generic "all other professional services" code.
        return $scheme === 'sic'
            ? ['code' => '8748', 'title' => 'Business Consulting Services, NEC', 'confidence' => 0.2]
            : ['code' => '541990', 'title' => 'All Other Professional, Scientific & Technical Services', 'confidence' => 0.2];
    }

    /**
     * @return array{code: ?string, title: ?string, confidence: float}|null
     */
    private function classifyWithAi(string $text, string $scheme, string $key): ?array
    {
        $label = strtoupper($scheme);

        $response = Http::withHeaders([
            'x-api-key' => $key,
            'anthropic-version' => '2023-06-01',
        ])->timeout(30)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('services.anthropic.model', 'claude-haiku-4-5-20251001'),
            'max_tokens' => 256,
            'messages' => [[
                'role' => 'user',
                'content' => "Classify this company into a single {$label} code. ".
                    "Respond ONLY with strict JSON: {\"code\":\"...\",\"title\":\"...\",\"confidence\":0.0}.\n\n".
                    'Company: '.Str::limit($text, 2000),
            ]],
        ]);

        if (! $response->successful()) {
            return null;
        }

        $payload = json_decode((string) $response->json('content.0.text', ''), true);
        if (! is_array($payload) || ! isset($payload['code'])) {
            return null;
        }

        return [
            'code' => (string) $payload['code'],
            'title' => isset($payload['title']) ? (string) $payload['title'] : null,
            'confidence' => isset($payload['confidence']) ? (float) $payload['confidence'] : 0.5,
        ];
    }
}
