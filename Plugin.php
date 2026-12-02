<?php

namespace TypechoPlugin\RubyAnnotation;

use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Utils\HyperDown;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

/**
 * Ruby 注音语法支持插件
 *
 * @package RubyAnnotation
 * @author shingchi
 * @version 2.0.0
 * @link https://github.com/shingchi/Typecho-Plugin-RubyAnnotation
 */
class Plugin implements PluginInterface
{
    public static function activate(): void
    {
        \Typecho\Plugin::factory('\Widget\Base\Contents')->markdown = [
            __CLASS__,
            'parse'
        ];
    }

    public static function deactivate(): void
    {
    }

    public static function config(Form $form): void
    {
    }

    public static function personalConfig(Form $form): void
    {
    }

    /**
     * 解析 Markdown 内容并支持 Ruby 注音语法。
     *
     * 在 Markdown 解析过程中处理 Ruby 注音，
     * 同时保留 Typecho 原有的 Markdown 解析行为。
     *
     * @param string $text Markdown 原文
     * @return string 解析后的 HTML
     */
    public static function parse(string $text): string
    {
        $parser = new HyperDown();

        // 保留 Typecho 原有的代码语言 class 处理
        $parser->hook('afterParseCode', static function ($html) {
            return preg_replace(
                '/<code class="([_a-z0-9-]+)">/i',
                '<code class="lang-\\1">',
                $html
            );
        });

        // 在行内 Markdown 解析之前处理 Ruby
        $parser->hook(
            'beforeParseInline',
            static function (string $text): string {
                return self::preProcessRuby($text);
            }
        );

        $parser->enableHtml(true);

        return str_replace(
            '<p><!--more--></p>',
            '<!--more-->',
            $parser->makeHtml($text)
        );
    }

    /**
     * 预处理 Ruby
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
            // 反斜杠转义：保留当前字符及其后一个字符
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

            // 行内代码：跳过成对反引号之间的内容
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
     * 递归处理方括号中的 Ruby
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

                $isLink = $isInlineLink || $isReferenceLink;

                return $isLink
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
     * 判断内容是否包含 Ruby 注音语法
     */
    private static function isRubyContent(string $content): bool
    {
        return (bool) preg_match(
            '/[^\s(][^(]*\([^()]+\)/u',
            $content
        );
    }

    /**
     * 构建 Ruby HTML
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
            $rb = $m[1][0];
            $rt = $m[2][0];

            $inner .= htmlspecialchars($rb, ENT_QUOTES, 'UTF-8')
                . '<rt>'
                . htmlspecialchars($rt, ENT_QUOTES, 'UTF-8')
                . '</rt>';

            $byteOffset = $m[0][1] + strlen($m[0][0]);
        }

        $tail = substr($content, $byteOffset);

        if ($tail !== false && $tail !== '') {
            $inner .= htmlspecialchars($tail, ENT_QUOTES, 'UTF-8');
        }

        return '<ruby>' . $inner . '</ruby>';
    }
}
