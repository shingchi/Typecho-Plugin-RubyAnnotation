## Ruby 注音语法

启用插件后，可以在 Markdown 内容中使用方括号和圆括号编写 Ruby 注音。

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

显示效果：奇异（上方显示 qí yì 注音）

**2. 逐字注音**

Markdown：

```markdown
[奇(qí)异(yì)]
```

解析结果：

```html
<ruby>奇<rt>qí</rt>异<rt>yì</rt></ruby>
```

显示效果：奇（qí）异（yì）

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

Ruby 注音语法支持与 Markdown 链接结合使用。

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

解析结果：

```html
<a href="https://example.com">果真<ruby>奇<rt>qí</rt>异<rt>yì</rt></ruby></a>
```

### 注意事项

- 注音内容使用圆括号 `()`，Ruby 语法使用方括号 `[]` 包裹。
- 普通 Markdown 链接仍使用标准 Markdown 语法。
- 代码块和行内代码中的内容不会被转换为 Ruby 注音。
- 使用反斜杠转义的方括号不会被识别为 Ruby 语法。
- 不符合 Ruby 注音语法的内容会保留原样。
