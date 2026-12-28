<?php

declare(strict_types=1);

namespace DH\Adf\Importer;

use Dom\Element;

/**
 * Inline style of an element.
 *
 * @internal
 */
final readonly class Style
{
    /** The named colors in use in the rich text editors. */
    private const array COLORS = [
        'aqua' => '#00ffff', 'black' => '#000000', 'blue' => '#0000ff', 'brown' => '#a52a2a', 'cyan' => '#00ffff',
        'darkblue' => '#00008b', 'darkgray' => '#a9a9a9', 'darkgreen' => '#006400', 'darkred' => '#8b0000', 'fuchsia' => '#ff00ff',
        'gold' => '#ffd700', 'gray' => '#808080', 'green' => '#008000', 'grey' => '#808080', 'lightblue' => '#add8e6',
        'lightgray' => '#d3d3d3', 'lightgreen' => '#90ee90', 'lightyellow' => '#ffffe0', 'lime' => '#00ff00', 'magenta' => '#ff00ff',
        'maroon' => '#800000', 'navy' => '#000080', 'olive' => '#808000', 'orange' => '#ffa500', 'pink' => '#ffc0cb',
        'purple' => '#800080', 'red' => '#ff0000', 'silver' => '#c0c0c0', 'teal' => '#008080', 'violet' => '#ee82ee',
        'white' => '#ffffff', 'yellow' => '#ffff00',
    ];

    /**
     * @param array<string, string> $properties
     */
    private function __construct(private array $properties) {}

    public static function of(Element $element): self
    {
        $properties = [];

        foreach (explode(';', $element->getAttribute('style') ?? '') as $declaration) {
            [$name, $value] = explode(':', $declaration, 2) + ['', ''];
            $properties[mb_strtolower(mb_trim($name))] = mb_strtolower(mb_trim((string) preg_replace('/!\s*important\s*$/i', '', $value)));
        }

        return new self($properties);
    }

    public function get(string $property): string
    {
        return $this->properties[$property] ?? '';
    }

    /**
     * Returns the number of a value in a given unit, such as 50 for `50%`.
     */
    public function getNumber(string $property, string $unit): ?float
    {
        return 1 === preg_match('/^(\d{1,6}(?:\.\d{1,6})?)'.preg_quote($unit, '/').'$/D', $this->get($property), $matches) ? (float) $matches[1] : null;
    }

    public function getColor(string $property): ?string
    {
        return self::toHexadecimal($this->get($property));
    }

    public function getBackground(): ?string
    {
        return $this->getColor('background-color') ?? $this->getColor('background');
    }

    /**
     * Turns a CSS color into the only form ADF allows, `#rrggbb`, or returns null when it is unknown or transparent.
     */
    public static function toHexadecimal(string $color): ?string
    {
        $color = mb_strtolower(mb_trim($color));

        if (isset(self::COLORS[$color])) {
            return self::COLORS[$color];
        }

        if (1 === preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/D', $color, $matches)) {
            $digits = mb_strlen($matches[1]) < 6 ? (string) preg_replace('/./', '$0$0', $matches[1]) : $matches[1];

            return '00' === mb_substr($digits, 6) ? null : '#'.mb_substr($digits, 0, 6);
        }

        $number = '(\d{1,3}(?:\.\d+)?)';

        if (1 !== preg_match('/^(rgb|hsl)a?\(\s*'.$number.'(?:deg)?[\s,]+'.$number.'%?[\s,]+'.$number.'%?\s*(?:[,\/]\s*([\d.]+)%?\s*)?\)$/D', $color, $matches)) {
            return null;
        }

        [, $space, $first, $second, $third] = $matches;

        if (isset($matches[5]) && 0.0 === (float) $matches[5]) {
            return null;
        }

        $values = 'rgb' === $space ? [(float) $first, (float) $second, (float) $third] : self::fromHsl((float) $first, (float) $second / 100, (float) $third / 100);

        return vsprintf('#%02x%02x%02x', array_map(static fn (float $value): int => (int) max(0, min(255, round($value))), $values));
    }

    /**
     * @return array{float, float, float}
     */
    private static function fromHsl(float $hue, float $saturation, float $lightness): array
    {
        $amplitude = $saturation * min($lightness, 1 - $lightness);
        $channel = static function (int $offset) use ($hue, $lightness, $amplitude): float {
            $k = fmod($offset + $hue / 30, 12);

            return 255 * ($lightness - $amplitude * max(-1, min($k - 3, 9 - $k, 1)));
        };

        return [$channel(0), $channel(8), $channel(4)];
    }
}
