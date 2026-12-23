<?php

namespace Modules\Core\Services;

use Modules\Core\Repositories\SettingRepository;

/**
 * The client picks a few brand colours per mode. Readable text colours, hovers, tints and
 * sidebar shades are derived, so no choice can produce an unreadable button.
 */
class ThemeService
{
    public const COLORS = ['primary', 'secondary', 'accent', 'sidebar'];

    public function __construct(private readonly SettingRepository $settings) {}

    /** @return array{light: array<string,string>, dark: array<string,string>, radius: float, font_size: string} */
    public function get(): array
    {
        $saved = $this->settings->findBy('key', 'theme')?->getAttribute('value') ?? [];
        $defaults = config('core.theme');

        return [
            'light' => [...$defaults['light'], ...($saved['light'] ?? [])],
            'dark' => [...$defaults['dark'], ...($saved['dark'] ?? [])],
            'radius' => (float) ($saved['radius'] ?? $defaults['radius']),
            'font_size' => $saved['font_size'] ?? $defaults['font_size'],
        ];
    }

    /** @param array<string, mixed> $theme  already validated */
    public function save(array $theme): void
    {
        $this->settings->updateOrCreate(['key' => 'theme'], ['value' => $theme]);
    }

    public function reset(): void
    {
        $this->settings->deleteWhere(['key' => 'theme']);
    }

    /** CSS variables, printed into the first HTML response so colours never flash. */
    public function css(): string
    {
        $theme = $this->get();
        $size = config('core.theme.font_sizes')[$theme['font_size']] ?? '100%';

        return ':root{font-size:'.$size.';--radius:'.$theme['radius'].'rem;'.$this->variables($theme['light']).'}'
            .'.dark{'.$this->variables($theme['dark']).'}';
    }

    /** @param array<string,string> $colors */
    private function variables(array $colors): string
    {
        $css = '';
        foreach (self::COLORS as $name) {
            $value = $this->hex($colors[$name]);
            $css .= "--brand-$name:$value;--brand-$name-foreground:{$this->foreground($value)};";
        }

        return $css;
    }

    /** Guards the inline <style> even if bad data reached the table. */
    private function hex(string $value): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', $value) ? strtolower($value) : '#334155';
    }

    /** White or near-black, whichever has the higher WCAG contrast. */
    public function foreground(string $hex): string
    {
        [$r, $g, $b] = array_map(function (string $part) {
            $c = hexdec($part) / 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        return 1.05 / ($luminance + 0.05) >= ($luminance + 0.05) / 0.05 ? '#ffffff' : '#000000';
    }
}
