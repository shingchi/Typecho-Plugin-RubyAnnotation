# MarkdownEnhancer

Typecho Markdown 增强插件，为 Typecho 原生 Markdown 提供 ruby 注音和诗歌块排版支持。

## 功能特性

- **ruby 注音**：使用简洁的 Markdown 扩展语法，为汉字添加拼音或其他注音。
- **诗歌块排版**：使用独立标记包裹诗歌内容，生成专用的 HTML 容器。
- **引用块支持**：支持在 Markdown 引用块中使用诗歌标记。
- **独立功能开关**：可以分别启用或禁用 ruby 注音和诗歌块排版。
- **兼容原生 Markdown**：基于 Typecho 原生 HyperDown 解析器扩展，不改变原有 Markdown 语法。

## 安装

1. 下载插件，将 `MarkdownEnhancer` 文件夹上传至 Typecho 的 `usr/plugins/` 目录。
2. 登录 Typecho 管理后台，进入「控制台 → 插件」。
3. 找到 MarkdownEnhancer，点击启用。
4. 根据需要配置 ruby 注音和诗歌块排版功能。

## 插件配置

插件提供两个独立的功能开关：

| 配置项 | 默认状态 | 说明 |
| --- | --- | --- |
| ruby 注音 | 启用 | 是否解析 ruby 注音语法 |
| 诗歌块排版 | 启用 | 是否解析诗歌块标记 |

两个功能可以独立启用或禁用。

当两个功能都禁用时，插件直接使用 Typecho 原生 Markdown 转换器，不执行额外的增强处理。

---

## ruby 注音语法

启用 ruby 注音后，可以在 Markdown 内容中使用方括号和圆括号编写 ruby 注音。

### 基本语法

**1. 整体注音**

Markdown：

```markdown
[奇异(qí yì)]
```

解析结果：

```html
<ruby>奇异<rt>qí yì</rt></ruby>
```

显示效果：奇异（上方显示 qí yì 注音）。

**2. 逐字注音**

Markdown：

```markdown
[奇(qí)异(yì)]
```

解析结果：

```html
<ruby>奇<rt>qí</rt>异<rt>yì</rt></ruby>
```

显示效果：奇（qí）异（yì）。

**3. 连续注音**

Markdown：

```markdown
[奇(qí)异(yì)妙(miào)]
```

解析结果：

```html
<ruby>奇<rt>qí</rt>异<rt>yì</rt>妙<rt>miào</rt></ruby>
```

**4. 注音与普通文本混排**

Markdown：

```markdown
[奇(qí)和异(yì)]
```

解析结果：

```html
<ruby>奇<rt>qí</rt>和异<rt>yì</rt></ruby>
```

**5. 多组注音连续使用**

Markdown：

```markdown
[奇(qí)][异(yì)][妙(miào)]
```

解析结果：

```html
<ruby>奇<rt>qí</rt></ruby><ruby>异<rt>yì</rt></ruby><ruby>妙<rt>miào</rt></ruby>
```

### Markdown 链接

ruby 注音语法支持与 Markdown 链接结合使用。

**1. 行内链接**

Markdown：

```markdown
[奇(qí)异(yì)](https://example.com)
```

解析结果：

```html
<a href="https://example.com"><ruby>奇<rt>qí</rt>异<rt>yì</rt></ruby></a>
```

**2. 整体注音链接**

Markdown：

```markdown
[奇异(qí yì)](https://example.com)
```

解析结果：

```html
<a href="https://example.com"><ruby>奇异<rt>qí yì</rt></ruby></a>
```

**3. 引用式链接**

Markdown：

```markdown
[汉字(hàn zì)][link1]

[link1]: https://example.com
```

解析结果：

```html
<a href="https://example.com"><ruby>汉字<rt>hàn zì</rt></ruby></a>
```

**4. 嵌套方括号**

Markdown：

```markdown
[果真[奇(qí)异(yì)]](https://example.com)
```

预期解析结果：

```html
<a href="https://example.com">果真<ruby>奇<rt>qí</rt>异<rt>yì</rt></ruby></a>
```

### 注意事项

- 注音内容使用圆括号 `()`，ruby 语法使用方括号 `[]` 包裹。
- 普通 Markdown 链接仍使用标准 Markdown 语法。
- 代码块和行内代码中的内容不会被转换为 ruby 注音。
- 使用反斜杠转义的方括号不会被识别为 ruby 语法。
- 不符合 ruby 注音语法的内容会保留原样。

---

## 诗歌块语法

启用诗歌块排版后，可以使用 `:::poem` 和 `:::` 标记包裹诗歌内容。

### 基本语法

Markdown：

```markdown
:::poem
春眠不觉晓，
处处闻啼鸟。
夜来风雨声，
花落知多少。
:::
```

解析结果：

```html
<div class="poem">
    <p>春眠不觉晓，<br />
    处处闻啼鸟。<br />
    夜来风雨声，<br />
    花落知多少。</p>
</div>
```

诗歌内容会被包裹在 `div.poem` 容器中，方便主题单独设置排版样式。

### 引用块中的诗歌

诗歌标记也可以放在 Markdown 引用块中。

Markdown：

```markdown
> :::poem
> 春眠不觉晓，
> 处处闻啼鸟。
> 夜来风雨声，
> 花落知多少。
> :::
```

解析结果会为对应的引用容器添加 `poem` class：

```html
<blockquote class="poem">
    <p>春眠不觉晓，<br />
    处处闻啼鸟。<br />
    夜来风雨声，<br />
    花落知多少。</p>
</blockquote>
```

### 注意事项

- `:::poem` 表示诗歌块开始，`:::` 表示诗歌块结束。
- 开始和结束标记应独占一行。
- 支持普通内容块和 Markdown 引用块。
- 代码围栏中的诗歌标记不会被识别。
- 未闭合的诗歌标记不会被转换。
- 诗歌块内部仍由 Typecho 原生 Markdown 解析器处理。

---

## 样式说明

插件只负责生成 HTML 结构，不包含强制性的主题样式。

主题可以根据需要添加 CSS。

例如：

```css
/* 诗歌块 */
.poem p {
    margin-top: 1em;
    margin-bottom: 1em;
    text-indent: unset;
}
```

样式可以根据主题的字体、字号、行距和整体排版风格进行调整。

## 兼容性

- Typecho：1.3.x
- Markdown 解析器：Typecho 原生 HyperDown
- PHP：建议使用 Typecho 1.3.x 所支持的 PHP 版本。

## 版本记录

### 1.0.0

- 合并 ruby 和诗歌块排版的核心功能。
