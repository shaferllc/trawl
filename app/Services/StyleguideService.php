<?php

namespace App\Services;

class StyleguideService
{
    public function __construct(private readonly BrandService $brands) {}

    /**
     * Compose a brand style guide: logos, colours, theme colour and fonts —
     * the visual identity slice of the full brand profile.
     *
     * @return array{domain: string, logos: list<array{type: string, url: string}>, colors: list<string>, theme_color: ?string, fonts: list<string>}
     */
    public function styleguide(string $input): array
    {
        $profile = $this->brands->profile($input);

        return [
            'domain' => $profile['domain'],
            'logos' => $profile['logos'],
            'colors' => $profile['colors'],
            'theme_color' => $profile['theme_color'],
            'fonts' => $profile['fonts'],
        ];
    }
}
