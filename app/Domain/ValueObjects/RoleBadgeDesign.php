<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use JsonSerializable;

final class RoleBadgeDesign implements JsonSerializable
{
    public function __construct(
        public string $text = '',
        public string $bgColor = '#6366f1',
        public string $bgMode = 'solid',
        public string $bgColorStart = '#4f46e5',
        public string $bgColorEnd = '#6366f1',
        public int $gradientAngle = 135,
        public string $textColor = '#ffffff',
        public string $borderColor = '#818cf8',
        public int $borderWidth = 1,
        public string $borderStyle = 'solid',
        public int $borderRadius = 9999,
        public int $paddingX = 16,
        public int $paddingY = 6,
        public int $fontSize = 12,
        public int $letterSpacing = 1,
        public string $icon = '',
        public int $iconPosX = 0,
        public int $iconPosY = 0,
        public string $watermarkText = '',
        public float $watermarkOpacity = 0.2,
        public string $effect = 'none',
        public string $css = 'bg-brand-600 text-white border-brand-600',
        public string $mode = 'designer',
        public string $rawHtml = ''
    ) {
        $this->rawHtml = self::sanitizeCustomMarkup($this->rawHtml);
    }

    public function isCustomHtmlMode(): bool
    {
        return $this->mode === 'html' && trim($this->rawHtml) !== '';
    }

    public function getRenderedHtml(string $roleName = ''): string
    {
        if ($this->isCustomHtmlMode()) {
            return str_replace(
                ['{role_name}', '{name}', '{ROLE_NAME}'],
                htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8'),
                $this->rawHtml
            );
        }

        return '';
    }

    public function getComputedBackground(): string
    {
        if ($this->bgMode === 'linear') {
            return "linear-gradient({$this->gradientAngle}deg, {$this->bgColorStart} 0%, {$this->bgColorEnd} 100%)";
        }

        if ($this->bgMode === 'radial') {
            return "radial-gradient(circle at center, {$this->bgColorStart} 0%, {$this->bgColorEnd} 100%)";
        }

        return $this->bgColor;
    }

    public function toCssInlineStyle(): string
    {
        $styles = [];
        $bg = $this->getComputedBackground();

        if ($bg !== '') {
            $styles[] = str_contains($bg, 'gradient')
                ? "background: {$bg}"
                : "background-color: {$bg}";
        }

        if ($this->textColor !== '') {
            $styles[] = "color: {$this->textColor}";
        }

        if ($this->paddingX >= 0 && $this->paddingY >= 0) {
            $styles[] = "padding: {$this->paddingY}px {$this->paddingX}px";
        }

        if ($this->fontSize > 0) {
            $styles[] = "font-size: {$this->fontSize}px";
        }

        if ($this->letterSpacing >= 0) {
            $styles[] = "letter-spacing: {$this->letterSpacing}px";
        }

        if ($this->borderWidth > 0 && $this->borderColor !== '') {
            $styleType = in_array($this->borderStyle, ['solid', 'dashed', 'double'], true) ? $this->borderStyle : 'solid';
            $styles[] = "border: {$this->borderWidth}px {$styleType} {$this->borderColor}";
        } else {
            $styles[] = "border: none";
        }

        if ($this->borderRadius >= 0) {
            $styles[] = "border-radius: {$this->borderRadius}px";
        }

        $styles[] = "position: relative";
        $styles[] = "overflow: hidden";

        if ($this->effect === 'glow' || $this->borderStyle === 'glow') {
            $styles[] = "box-shadow: 0 0 12px {$this->borderColor}";
        } elseif ($this->effect === 'neon') {
            $styles[] = "box-shadow: 0 0 8px {$this->bgColorStart}, 0 0 16px {$this->borderColor}";
        }

        return implode('; ', $styles) . ';';
    }

    public function getIconClass(): string
    {
        if ($this->icon === '') {
            return '';
        }
        return str_contains($this->icon, ' ') ? $this->icon : 'fa-solid ' . $this->icon;
    }

    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'bg_color' => $this->bgColor,
            'bg_mode' => $this->bgMode,
            'bg_color_start' => $this->bgColorStart,
            'bg_color_end' => $this->bgColorEnd,
            'gradient_angle' => $this->gradientAngle,
            'text_color' => $this->textColor,
            'border_color' => $this->borderColor,
            'border_width' => $this->borderWidth,
            'border_style' => $this->borderStyle,
            'border_radius' => $this->borderRadius,
            'padding_x' => $this->paddingX,
            'padding_y' => $this->paddingY,
            'font_size' => $this->fontSize,
            'letter_spacing' => $this->letterSpacing,
            'icon' => $this->icon,
            'icon_class' => $this->getIconClass(),
            'icon_pos_x' => $this->iconPosX,
            'icon_pos_y' => $this->iconPosY,
            'watermark_text' => $this->watermarkText,
            'watermark_opacity' => $this->watermarkOpacity,
            'effect' => $this->effect,
            'css' => $this->css,
            'mode' => $this->mode,
            'raw_html' => $this->rawHtml,
            'inline_style' => $this->toCssInlineStyle(),
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function toJson(): string
    {
        return (string)json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    public static function fromJson(string|array $data): self
    {
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            $data = is_array($decoded) ? $decoded : [];
        }

        $bgColor = (string)($data['bg_color'] ?? '#6366f1');
        $bgMode = (string)($data['bg_mode'] ?? (str_contains($bgColor, 'gradient') ? 'linear' : 'solid'));

        return new self(
            text: (string)($data['text'] ?? ''),
            bgColor: $bgColor,
            bgMode: $bgMode,
            bgColorStart: (string)($data['bg_color_start'] ?? '#4f46e5'),
            bgColorEnd: (string)($data['bg_color_end'] ?? '#6366f1'),
            gradientAngle: (int)($data['gradient_angle'] ?? 135),
            textColor: (string)($data['text_color'] ?? '#ffffff'),
            borderColor: (string)($data['border_color'] ?? '#818cf8'),
            borderWidth: (int)($data['border_width'] ?? 1),
            borderStyle: (string)($data['border_style'] ?? 'solid'),
            borderRadius: (int)($data['border_radius'] ?? 9999),
            paddingX: (int)($data['padding_x'] ?? 16),
            paddingY: (int)($data['padding_y'] ?? 6),
            fontSize: (int)($data['font_size'] ?? 12),
            letterSpacing: (int)($data['letter_spacing'] ?? 1),
            icon: (string)($data['icon'] ?? ''),
            iconPosX: (int)($data['icon_pos_x'] ?? 0),
            iconPosY: (int)($data['icon_pos_y'] ?? 0),
            watermarkText: (string)($data['watermark_text'] ?? ''),
            watermarkOpacity: (float)($data['watermark_opacity'] ?? 0.2),
            effect: (string)($data['effect'] ?? 'none'),
            css: (string)($data['css'] ?? 'bg-brand-600 text-white border-brand-600'),
            mode: (string)($data['mode'] ?? 'designer'),
            rawHtml: (string)($data['raw_html'] ?? '')
        );
    }

    private static function sanitizeCustomMarkup(string $markup): string
    {
        $allowedMarkup = strip_tags($markup, '<span><i><strong><em><b><small>');

        return (string)preg_replace_callback(
            '/<(span|i|strong|em|b|small)\\b([^>]*)>/i',
            static function (array $matches): string {
                $tagName = strtolower($matches[1]);
                $classValue = self::extractAllowedClasses($matches[2]);

                return $classValue === ''
                    ? '<' . $tagName . '>'
                    : '<' . $tagName . ' class="' . $classValue . '">';
            },
            $allowedMarkup
        );
    }

    private static function extractAllowedClasses(string $attributes): string
    {
        if (preg_match('/\\bclass\\s*=\\s*(["\'])(.*?)\\1/is', $attributes, $matches) !== 1) {
            return '';
        }

        $classes = preg_split('/\\s+/', trim($matches[2])) ?: [];
        $allowedClasses = array_filter(
            $classes,
            static fn(string $className): bool => preg_match('~^[a-zA-Z0-9_:/\\[\\].%-]+$~', $className) === 1
        );

        return implode(' ', $allowedClasses);
    }
}
