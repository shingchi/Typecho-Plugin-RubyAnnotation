<?php

namespace TypechoPlugin\RubyAnnotation;

use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Utils\Markdown;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

/**
 * Ruby 注音语法支持插件
 *
 * @package RubyAnnotation
 * @author shingchi
 * @version 1.0.0
 * @link https://github.com/shingchi/Typecho-Plugin-RubyAnnotation
 */
class Plugin implements PluginInterface
{
    /**
     * 激活插件方法,如果激活失败,直接抛出异常
     */
    public static function activate(): void
    {
        \Typecho\Plugin::factory('\Widget\Base\Contents')->markdown = [__CLASS__, 'parse'];
    }

    /**
     * 禁用插件方法,如果禁用失败,直接抛出异常
     */
    public static function deactivate(): void
    {
    }

    /**
     * 获取插件配置面板
     *
     * @param Form $form 配置面板
     */
    public static function config(Form $form): void
    {
    }

    /**
     * 个人用户的配置面板
     *
     * @param Form $form
     */
    public static function personalConfig(Form $form): void
    {
    }

    /**
     * markdown 钩子回调：先做 Ruby 预处理，再调用默认 Markdown 解析器
     *
     * @access public
     * @param string $text 原始 Markdown 文本
     * @return string      解析后的 HTML
     */
    public static function parse(string $text): string
    {
        $text = self::preProcessRuby($text);
        return Markdown::convert($text);
    }

    /**
     * 预处理 Ruby 注音、拼音
     *
     * 在 Markdown 解析之前，将自定义的 Ruby 注音语法预处理为标准 HTML <ruby> 标签，
     * 随后再交由 Typecho 默认的 Markdown 解析器完成剩余内容的解析。
     *
     * 支持语法：
     *   [奇异(qí yì)]                   → <ruby>奇异<rt>qí yì</rt></ruby>
     *   [奇(qí)异(yì)]                  → <ruby>奇<rt>qí</rt>异<rt>yì</rt></ruby>
     *   [汉字(hàn zì)][link]            → <a href="…"><ruby>汉字<rt>hàn zì</rt></ruby></a>
     *   [奇(qí)异(yì)](/url "title")    → <a href="/url" title="title"><ruby>…</ruby></a>
     *
     * @access private
     * @param string $text 原始 Markdown 文本
     * @return string      处理后的 Markdown 文本
     */
    private static function preProcessRuby(string $text): string
    {
        // 1. 匹配内联链接和参考链接格式: [ruby内容](url "title") 或 [ruby内容][ref]
        $text = preg_replace_callback(
            '/\[([^\[\]]+)\]([\(|\[][^()]+[\)|\]])/u',
            static function(array $m) {
                if (!self::isRubyContent($m[1])) {
                    return $m[0];
                }
                // 解析 Ruby 内容
                $rubyHtml = self::buildRubyHtml($m[1]);
                // 保留 []()或[][] 格式, 让默认 Markdown 解析器处理链接
                return '[' . $rubyHtml . ']' . $m[2];
            },
            $text
        );

        // 2. 匹配独立 Ruby 格式: [ruby内容]
        $text = preg_replace_callback(
            '/\[([^\[\]]+)\]/u',
            static function (array $m) {
                if (!self::isRubyContent($m[1])) {
                    return $m[0];
                }
                return self::buildRubyHtml($m[1]);
            },
            $text
        );

        return $text;
    }

    /**
     * 判断方括号内的内容是否为 Ruby 注音语法
     *
     * 判断依据：内容中存在 "文字(注音)" 形式，即至少一个非括号字符后跟 (…)
     * 这可以与普通链接文本区分（普通链接文本不会包含嵌套圆括号）
     */
    private static function isRubyContent(string $content): bool
    {
        return (bool) preg_match('/[^\s(][^(]*\([^()]+\)/u', $content);
    }

    /**
     * 将 Ruby 内容字符串构建为完整的 HTML <ruby> 元素
     *
     * 算法：
     *   逐一匹配 "文本(注音)" 分组，将每组转化为 "文本<rt>注音</rt>"
     *   最后将所有分组包裹在一对 <ruby>…</ruby> 标签中
     *
     * 输入/输出示例：
     *   "奇异(qí yì)"   → <ruby>奇异<rt>qí yì</rt></ruby>
     *   "奇(qí)异(yì)"  → <ruby>奇<rt>qí</rt>异<rt>yì</rt></ruby>
     */
    private static function buildRubyHtml(string $content): string
    {
        $inner      = '';
        $byteOffset = 0;

        // 匹配所有 "文字(注音)" 分组，记录字节偏移量以处理尾部剩余内容
        preg_match_all(
            '/([^()]+)\(([^()]+)\)/u',
            $content,
            $matches,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE
        );

        foreach ($matches as $m) {
            $rb   = $m[1][0]; // 被注音的文字
            $rt   = $m[2][0]; // 注音（拼音/读音）

            $inner     .= htmlspecialchars($rb, ENT_QUOTES, 'UTF-8')
                . '<rt>' . htmlspecialchars($rt, ENT_QUOTES, 'UTF-8') . '</rt>';
            $byteOffset = $m[0][1] + strlen($m[0][0]);
        }

        // 追加未被匹配的尾部内容（如有）
        $tail = substr($content, $byteOffset);
        if ($tail !== false && $tail !== '') {
            $inner .= htmlspecialchars($tail, ENT_QUOTES, 'UTF-8');
        }

        return '<ruby>' . $inner . '</ruby>';
    }
}
