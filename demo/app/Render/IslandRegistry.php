<?php

declare(strict_types=1);

namespace Bookowl\Demo\Render;

/**
 * IslandRegistry — tầng document-level của Partial Hybrid Rendering.
 * Đối chiếu specs/architecture.md §3.5 "Tầng 2".
 *
 * Nguyên tắc bắt buộc (specs §3.1):
 *  - Không inject inline script (CSP script-src 'self')
 *  - State truyền qua <script type="application/json">
 *  - Mỗi island có state riêng, không dùng biến JS global lẫn nhau
 */
final class IslandRegistry
{
    /** @var list<array{tag:string,id:string,tier:string,state:array,mode:string}> */
    private array $pending = [];

    /** @var array<string,string> */
    private array $scripts = [];

    /** @var list<string> */
    private array $styles = [];

    /** Đếm số island đã render, dùng cho stable id khi không truyền id tường minh */
    private int $counter = 0;

    /**
     * Bọc nội dung server-rendered vào thẻ custom element.
     *
     * @param string $innerHtml HTML đã render sẵn ở server (đây là điểm mấu chốt của SSR)
     * @param array  $state     state của island, chuyển cho client dưới dạng JSON
     * @param string $tier      ssr | enhance | island | live
     */
    public function wrap(
        string $innerHtml,
        array $state,
        string $tag = 'bow-island',
        string $tier = 'island',
        ?string $id = null,
    ): string {
        $id ??= 'i' . (++$this->counter);
        $tier = $this->normalizeTier($tier);

        if ($tier === 'ssr') {
            // Mức ssr: không bao bọc, không gắn state, không JS
            return $innerHtml;
        }

        $stateJson = self::encodeState($state);
        $this->pending[] = [
            'tag' => $tag,
            'id' => $id,
            'tier' => $tier,
            'state' => $state,
            'mode' => $stateJson,
        ];

        $attributes = sprintf(
            'data-bow-tier="%s" data-bow-state-src="#bow-state-%s"',
            htmlspecialchars($tier, ENT_QUOTES),
            htmlspecialchars($id, ENT_QUOTES)
        );

        return sprintf(
            "<%s id=\"%s\" %s data-bow-hydrate=\"1\">"
            . "<script type=\"application/json\" id=\"bow-state-%s\">%s</script>"
            . "%s"
            . "</%s>",
            $tag,
            htmlspecialchars($id, ENT_QUOTES),
            $attributes,
            htmlspecialchars($id, ENT_QUOTES),
            $stateJson,
            $innerHtml,
            $tag
        );
    }

    /**
     * Khu vực SSR với hành vi enhance (specs §3.2 mức `enhance`):
     * HTML đầy đủ + data-bow-action để client event delegation xử lý.
     * Không cần custom element, không cần state JSON lớn.
     */
    public function enhance(string $html, string $action, array $state = []): string
    {
        if ($state !== []) {
            $this->scripts['_enhance_' . $action] = '';
        }

        return sprintf(
            '<div data-bow-enhance="1" data-bow-action="%s" data-bow-payload="%s">%s</div>',
            htmlspecialchars($action, ENT_QUOTES),
            htmlspecialchars(self::encodeState($state), ENT_QUOTES),
            $html
        );
    }

    public function enqueueScript(string $path): void
    {
        $this->scripts[$path] = $path;
    }

    public function enqueueStyle(string $path): void
    {
        $this->styles[] = $path;
    }

    /** @return list<array{tag:string,id:string,tier:string,state:array,mode:string}> */
    public function pending(): array
    {
        return $this->pending;
    }

    /** @return list<string> */
    public function islandsOfTier(string ...$tiers): array
    {
        $wanted = array_flip($tiers);
        $result = [];

        foreach ($this->pending as $island) {
            if (isset($wanted[$island['tier']])) {
                $result[] = $island['tag'];
            }
        }

        return array_values(array_unique($result));
    }

    public function reset(): void
    {
        $this->pending = [];
        $this->scripts = [];
        $this->styles = [];
        $this->counter = 0;
    }

    /** Danh sách script cần load — luôn là file tĩnh, không inline */
    public function scriptTags(): string
    {
        $tags = [];

        foreach (array_keys($this->scripts) as $path) {
            if ($path === '') {
                continue;
            }

            $tags[] = sprintf('<script type="module" src="%s"></script>', htmlspecialchars($path, ENT_QUOTES));
        }

        return implode("\n", $tags);
    }

    public function styleTags(): string
    {
        $tags = [];

        foreach (array_unique($this->styles) as $path) {
            $tags[] = sprintf('<link rel="stylesheet" href="%s">', htmlspecialchars($path, ENT_QUOTES));
        }

        return implode("\n", $tags);
    }

    public function hasStyle(string $path): bool
    {
        return in_array($path, $this->styles, true);
    }

    public function normalizeTier(string $tier): string
    {
        return in_array($tier, ['ssr', 'enhance', 'island', 'live'], true) ? $tier : 'island';
    }

    /** JSON an toàn nhúng trong thẻ script: escape < để chặn thoát khỏi thẻ */
    public static function encodeState(array $state): string
    {
        $json = json_encode(
            $state,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
        );

        return $json === false ? '{}' : $json;
    }
}
