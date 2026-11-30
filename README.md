## Ruby 注音语法插件

启用插件后，可以在 Markdown 内容中使用方括号和圆括号编写 Ruby 注音。

### 基本语法

**1. 整体注音**

为一组汉字添加注音：

```markdown
[奇异(qí yì)]
```

**2. 逐字注音**

为每个汉字分别添加注音：

```markdown
[奇(qí)异(yì)]
```

**3. 连续注音**

支持在同一组方括号内为多个字词添加注音：

```markdown
[奇(qí)异(yì)妙(miào)]
```

**4. 注音与普通文本混排**

```markdown
[奇(qí)和异(yì)]
```

**5. 多组注音连续使用**

```markdown
[奇(qí)][异(yì)][妙(miào)]
```

### Markdown 链接

Ruby 注音语法支持与 Markdown 链接结合使用。

**行内链接：**

```markdown
[奇(qí)异(yì)](https://example.com)
```

**整体注音链接：**

```markdown
[奇异(qí yì)](https://example.com)
```

**引用式链接：**

```markdown
[汉字(hàn zì)][link1]

[link1]: https://example.com
```

**嵌套方括号：**

```markdown
[内圣外[奇(qí)异(yì)]](https://example.com)
```

### 注意事项

- 注音内容使用圆括号 `()`，Ruby 语法使用方括号 `[]` 包裹。
- 普通 Markdown 链接仍使用标准 Markdown 语法。
- 代码块和行内代码中的内容不会被转换为 Ruby 注音。
- 使用反斜杠转义的方括号不会被识别为 Ruby 语法。
- 不符合 Ruby 注音语法的内容会保留原样。
