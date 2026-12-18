<?php

namespace TypechoPlugin\MarkdownEnhancer;

use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Typecho\Widget\Helper\Form\Element\Radio;
use Utils\Helper;
use Utils\HyperDown;
use Utils\Markdown;
use Widget\Base\Contents;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

/**
 * Markdown 增强插件
 *
 * @package MarkdownEnhancer
 * @author shingchi
 * @version 1.0.0
 */
class Plugin implements PluginInterface
{
    /**
     * 激活插件
     */
    public static function activate(): void
    {
        Contents::pluginHandle()->markdown = [__CLASS__, 'parse'];
    }

    public static function deactivate(): void
    {
    }

    public static function config(Form $form): void
    {
        $ruby = new Radio(
            'enableRuby',
            [
                '1' => _t('启用'),
                '0' => _t('禁用'),
            ],
            '1',
            _t('ruby 注音'),
            _t('解析 <code>[汉字(注音)]</code> 形式的 ruby 注音标记')
        );
        $form->addInput($ruby);

        $poem = new Radio(
            'enablePoem',
            [
                '1' => _t('启用'),
                '0' => _t('禁用'),
            ],
            '1',
            _t('诗歌块排版'),
            _t('解析下面的诗歌块标记，并在 HTML 标签中启用 <code>.poem</code> 类名<br><code>:::poem<br>...<br>:::</code>')
        );
        $form->addInput($poem);
    }

    public static function personalConfig(Form $form): void
    {
    }

    /**
     * 解析 Markdown，同时支持 Ruby 注音和诗歌块。
     *
     * @param string $text Markdown 原文
     * @return string 解析后的 HTML
     */
    public static function parse(string $text): string
    {
        $options = Helper::options()->plugin('MarkdownEnhancer');
        $enableRuby = (bool) $options->enableRuby;
        $enablePoem = (bool) $options->enablePoem;

        // 两项功能都关闭时，完整交回 Typecho 原生 Markdown 转换器。
        if (!$enableRuby && !$enablePoem) {
            return Markdown::convert($text);
        }

        // 仅在诗歌功能启用时保护自定义诗歌块。
        if ($enablePoem) {
            $text = self::preProcessPoem($text);
        }

        $parser = new HyperDown();

        // 保留 Typecho 原有的代码语言 class 处理。
        $parser->hook('afterParseCode', static function ($html) {
            return preg_replace(
                '/<code class="([_a-z0-9-]+)">/i',
                '<code class="lang-\\1">',
                $html
            );
        });

        // 仅在 Ruby 功能启用时注册行内预处理 Hook。
        if ($enableRuby) {
            $parser->hook(
                'beforeParseInline',
                static function (string $text): string {
                    return self::preProcessRuby($text);
                }
            );
        }

        $parser->enableHtml(true);

        // 保留 Typecho 原生 Markdown::convert() 的 more 标记处理。
        $html = str_replace(
            '<p><!--more--></p>',
            '<!--more-->',
            $parser->makeHtml($text)
        );

        // 仅在诗歌功能启用时
        if ($enablePoem) {
            $html = self::postProcessPoem($html);
        }

        return $html;
    }

    /**
     * 预处理 Ruby。
     *
     * 跳过行内代码和反斜杠转义内容。
     */
    private static function preProcessRuby(string $text): string
    {
        $result = '';
        $length = strlen($text);
        $plain = '';
        $i = 0;

        while ($i < $length) {
            // 反斜杠转义：保留当前字符及其后一个字符。
            if ($text[$i] === '\\') {
                $plain .= $text[$i];

                if ($i + 1 < $length) {
                    $plain .= $text[$i + 1];
                    $i += 2;
                } else {
                    $i++;
                }

                continue;
            }

            // 行内代码：跳过成对反引号之间的内容。
            if ($text[$i] === '`') {
                $tickLength = strspn($text, '`', $i);
                $ticks = str_repeat('`', $tickLength);
                $end = strpos($text, $ticks, $i + $tickLength);

                if ($end !== false) {
                    $result .= self::processRubyBrackets($plain);
                    $plain = '';

                    $result .= substr(
                        $text,
                        $i,
                        $end + $tickLength - $i
                    );

                    $i = $end + $tickLength;
                    continue;
                }
            }

            $plain .= $text[$i];
            $i++;
        }

        $result .= self::processRubyBrackets($plain);

        return $result;
    }

    /**
     * 递归处理方括号中的 Ruby。
     *
     * 如果 Ruby 方括号后面紧跟行内链接或引用式链接，
     * 则保留外层方括号，让 HyperDown 继续解析链接。
     */
    private static function processRubyBrackets(string $text): string
    {
        $result = preg_replace_callback(
            '~(?<!\\\\)\[((?:[^\[\]]++|(?R))*)\]~u',
            static function (array $m) use ($text): string {
                $content = self::processRubyBrackets($m[1][0]);

                if (!self::isRubyContent($content)) {
                    return '[' . $content . ']';
                }

                $rubyHtml = self::buildRubyHtml($content);

                $offset = $m[0][1] + strlen($m[0][0]);
                $tail = substr($text, $offset);

                // 行内链接：[Ruby](URL)
                // 引用式链接：[Ruby][reference]
                $isInlineLink = preg_match('/^\s*\(/u', $tail) === 1;

                $isReferenceLink = preg_match(
                    '/^\s*\[([^\[\]]*)\]/u',
                    $tail,
                    $reference
                ) === 1 && !self::isRubyContent($reference[1]);

                return ($isInlineLink || $isReferenceLink)
                    ? '[' . $rubyHtml . ']'
                    : $rubyHtml;
            },
            $text,
            -1,
            $count,
            PREG_OFFSET_CAPTURE
        );

        return $result ?? $text;
    }

    /**
     * 判断内容是否包含 Ruby 注音语法。
     */
    private static function isRubyContent(string $content): bool
    {
        return (bool) preg_match(
            '/[^\s(][^(]*\([^()]+\)/u',
            $content
        );
    }

    /**
     * 构建 Ruby HTML。
     *
     * 保留注音片段之间以及前后的普通文本。
     */
    private static function buildRubyHtml(string $content): string
    {
        $inner = '';
        $byteOffset = 0;

        preg_match_all(
            '/([^()]+)\(([^()]+)\)/u',
            $content,
            $matches,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE
        );

        foreach ($matches as $m) {
            $matchOffset = $m[0][1];

            if ($matchOffset > $byteOffset) {
                $inner .= htmlspecialchars(
                    substr($content, $byteOffset, $matchOffset - $byteOffset),
                    ENT_QUOTES,
                    'UTF-8'
                );
            }

            $rb = $m[1][0];
            $rt = $m[2][0];

            $inner .= htmlspecialchars($rb, ENT_QUOTES, 'UTF-8')
                . '<rt>'
                . htmlspecialchars($rt, ENT_QUOTES, 'UTF-8')
                . '</rt>';

            $byteOffset = $matchOffset + strlen($m[0][0]);
        }

        $tail = substr($content, $byteOffset);

        if ($tail !== '') {
            $inner .= htmlspecialchars($tail, ENT_QUOTES, 'UTF-8');
        }

        return '<ruby>' . $inner . '</ruby>';
    }

    /**
     * Markdown 解析前：保护 :::poem 块。
     *
     * 此阶段只处理 Markdown 原文，不执行 Markdown 解析。
     */
    private static function preProcessPoem(string $text): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $text);

        if ($lines === false) {
            return $text;
        }

        $result = [];
        $active = null;
        $fenceChar = null;
        $fenceLength = 0;

        foreach ($lines as $line) {
            // 代码围栏中的 :::poem 不作为标记处理。
            if ($fenceChar === null) {
                if (preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $fence)) {
                    $fenceChar = $fence[1][0];
                    $fenceLength = strlen($fence[1]);
                    $result[] = $line;
                    continue;
                }
            } else {
                $result[] = $line;

                $pattern = '/^ {0,3}' . preg_quote($fenceChar, '/') .
                    '{' . $fenceLength . ',}[ \t]*$/';

                if (preg_match($pattern, $line)) {
                    $fenceChar = null;
                    $fenceLength = 0;
                }

                continue;
            }

            if ($active !== null) {
                if ($active['type'] === 'normal') {
                    if (preg_match('/^ {0,3}:::[ \t]*$/', $line)) {
                        $result[] = self::marker(
                            $active['type'],
                            $active['id'],
                            'end'
                        );
                        $active = null;
                        continue;
                    }
                } elseif (
                    preg_match('/^((?: {0,3}>[ \t]?)+):::[ \t]*$/', $line, $matches)
                ) {
                    $result[] = $matches[1] . self::marker(
                        $active['type'],
                        $active['id'],
                        'end'
                    );
                    $active = null;
                    continue;
                }

                $result[] = $line;
                continue;
            }

            // 引用块开始标记，支持 > 和 > > 等引用层级。
            if (
                preg_match(
                    '/^((?: {0,3}>[ \t]?)+):::poem[ \t]*$/',
                    $line,
                    $matches
                )
            ) {
                $active = [
                    'type' => 'quote',
                    'id' => self::createToken(),
                ];

                $result[] = $matches[1] . self::marker(
                    $active['type'],
                    $active['id'],
                    'start'
                );
                continue;
            }

            // 普通块开始标记。
            if (preg_match('/^ {0,3}:::poem[ \t]*$/', $line)) {
                $active = [
                    'type' => 'normal',
                    'id' => self::createToken(),
                ];

                $result[] = self::marker(
                    $active['type'],
                    $active['id'],
                    'start'
                );
                continue;
            }

            $result[] = $line;
        }

        // 未闭合的标记不做任何处理，避免输出半成品占位符。
        if ($active !== null) {
            return $text;
        }

        return implode("\n", $result);
    }

    /**
     * Markdown 解析后：将保护标记恢复为 HTML 结构。
     */
    private static function postProcessPoem(string $html): string
    {
        $pattern = '/<!--markdownblock:(normal|quote):([a-f0-9]+):(start|end)-->/';

        if (!preg_match_all($pattern, $html, $matches, PREG_SET_ORDER)) {
            return $html;
        }

        $blocks = [];

        foreach ($matches as $match) {
            $type = $match[1];
            $id = $match[2];
            $edge = $match[3];

            if (!isset($blocks[$id])) {
                $blocks[$id] = [
                    'type' => $type,
                    'start' => null,
                    'end' => null,
                ];
            }

            $blocks[$id][$edge] = self::marker($type, $id, $edge);
        }

        foreach ($blocks as $block) {
            if ($block['start'] === null || $block['end'] === null) {
                continue;
            }

            if ($block['type'] === 'normal') {
                $html = self::restoreNormalBlock(
                    $html,
                    $block['start'],
                    $block['end']
                );
            } else {
                $html = self::restoreQuoteBlock(
                    $html,
                    $block['start'],
                    $block['end']
                );
            }
        }

        return $html;
    }

    private static function createToken(): string
    {
        return bin2hex(random_bytes(12));
    }

    private static function marker(string $type, string $id, string $edge): string
    {
        return '<!--markdownblock:' . $type . ':' . $id . ':' . $edge . '-->';
    }

    /**
     * 找到标记在 HTML 中的范围。
     * HyperDown 可能将独立 HTML 注释包在 p 标签中。
     */
    private static function findMarkerSpan(string $html, string $marker): ?array
    {
        $quoted = preg_quote($marker, '~');

        if (preg_match(
            '~<p>\s*' . $quoted . '\s*</p>~i',
            $html,
            $matches,
            PREG_OFFSET_CAPTURE
        )) {
            return [
                'offset' => $matches[0][1],
                'length' => strlen($matches[0][0]),
            ];
        }

        $position = strpos($html, $marker);

        if ($position === false) {
            return null;
        }

        return [
            'offset' => $position,
            'length' => strlen($marker),
        ];
    }

    /**
     * 普通块：将标记之间的 HTML 包装为 div.poem。
     */
    private static function restoreNormalBlock(
        string $html,
        string $start,
        string $end
    ): string {
        $startSpan = self::findMarkerSpan($html, $start);
        $endSpan = self::findMarkerSpan($html, $end);

        if (
            $startSpan === null
            || $endSpan === null
            || $startSpan['offset'] >= $endSpan['offset']
        ) {
            return $html;
        }

        $before = substr($html, 0, $startSpan['offset']);
        $contentStart = $startSpan['offset'] + $startSpan['length'];
        $contentLength = $endSpan['offset'] - $contentStart;
        $content = substr($html, $contentStart, $contentLength);
        $after = substr(
            $html,
            $endSpan['offset'] + $endSpan['length']
        );

        return $before
            . '<div class="poem">'
            . $content
            . '</div>'
            . $after;
    }

    /**
     * 引用块：给包含开始标记的最内层 blockquote 添加 class。
     */
    private static function restoreQuoteBlock(
        string $html,
        string $start,
        string $end
    ): string {
        $startSpan = self::findMarkerSpan($html, $start);
        $endSpan = self::findMarkerSpan($html, $end);

        if (
            $startSpan === null
            || $endSpan === null
            || $startSpan['offset'] >= $endSpan['offset']
        ) {
            return $html;
        }

        $range = self::findContainingBlockquote(
            $html,
            $startSpan['offset']
        );

        if ($range === null) {
            return $html;
        }

        $openingTag = substr(
            $html,
            $range['start'],
            $range['openingLength']
        );

        $html = substr_replace(
            $html,
            self::addClass($openingTag, 'poem'),
            $range['start'],
            $range['openingLength']
        );

        // 从后往前移除标记，避免前一个删除操作改变后一个位置。
        $html = self::removeMarker($html, $end);
        $html = self::removeMarker($html, $start);

        return $html;
    }

    private static function removeMarker(string $html, string $marker): string
    {
        $span = self::findMarkerSpan($html, $marker);

        if ($span === null) {
            return $html;
        }

        return substr_replace(
            $html,
            '',
            $span['offset'],
            $span['length']
        );
    }

    /**
     * 通过 HTML 标签栈定位包含指定位置的最内层 blockquote。
     */
    private static function findContainingBlockquote(
        string $html,
        int $position
    ): ?array {
        preg_match_all(
            '~</?blockquote\b[^>]*>~i',
            $html,
            $matches,
            PREG_OFFSET_CAPTURE
        );

        $stack = [];
        $ranges = [];

        foreach ($matches[0] as $match) {
            $tag = $match[0];
            $offset = $match[1];

            if (stripos($tag, '</blockquote') === 0) {
                if (!empty($stack)) {
                    $opening = array_pop($stack);

                    $ranges[] = [
                        'start' => $opening['offset'],
                        'openingLength' => $opening['length'],
                        'end' => $offset + strlen($tag),
                    ];
                }
            } else {
                $stack[] = [
                    'offset' => $offset,
                    'length' => strlen($tag),
                ];
            }
        }

        $containing = null;

        foreach ($ranges as $range) {
            if (
                $range['start'] < $position
                && $range['end'] > $position
                && (
                    $containing === null
                    || $range['start'] > $containing['start']
                )
            ) {
                $containing = $range;
            }
        }

        return $containing;
    }

    /**
     * 给 blockquote 开始标签添加 class，保留原有 class。
     */
    private static function addClass(string $tag, string $class): string
    {
        if (preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/i', $tag, $matches)) {
            $classes = preg_split('/\s+/', trim($matches[2]));

            if (!in_array($class, $classes, true)) {
                $classes[] = $class;
            }

            $replacement = 'class="' . implode(' ', $classes) . '"';

            return preg_replace(
                '/\bclass\s*=\s*(["\'])(.*?)\1/i',
                $replacement,
                $tag,
                1
            );
        }

        return preg_replace(
            '/<blockquote\b/i',
            '<blockquote class="' . $class . '"',
            $tag,
            1
        );
    }
}
