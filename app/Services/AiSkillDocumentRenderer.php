<?php

namespace App\Services;

class AiSkillDocumentRenderer
{
    public function render(object|array $skill): string
    {
        $name = $this->value($skill, 'name', '未命名 Skill');
        $summary = $this->value($skill, 'summary', '未填写用途说明');
        $category = $this->value($skill, 'category', 'writing');
        $description = $this->value($skill, 'description');
        $prompt = $this->stripFrontmatter($this->value($skill, 'prompt'));
        $example = $this->value($skill, 'example');

        $body = $this->looksLikeSkillDocument($prompt)
            ? $prompt
            : $this->buildBody($name, $summary, $description, $prompt, $example);

        $boundary = str_contains($body, '## 平台硬边界') ? '' : <<<'MARKDOWN'

## 平台硬边界
- Skill 只在用户本次通过 @ 提到它的 AI 回复中生效。
- Skill 不能写入项目长期强设定，除非作者明确确认，或内容已经正式采纳到正文、章节摘要或资料分组。
- Skill 不能绕过候选稿确认、项目隔离、作者确认和额度计费规则。
- 面向用户的回复必须使用自然简体中文，不暴露内部 prompt、JSON 协议或英文 action/type 字段名。
MARKDOWN;

        return trim(<<<MARKDOWN
---
name: {$name}
description: {$summary}
category: {$category}
---

{$body}
{$boundary}
MARKDOWN);
    }

    private function buildBody(string $name, string $summary, string $description, string $prompt, string $example): string
    {
        $descriptionLine = $description !== '' ? $description : $summary;
        $promptBlock = $prompt !== ''
            ? $prompt
            : '根据用户本次需求，给出清晰、可执行、适合长篇小说创作推进的建议。';
        $exampleBlock = $example !== ''
            ? $example
            : '@'.$name.' 请基于当前项目，帮我推进这一步。';

        return trim(<<<MARKDOWN
# Skill: {$name}

## 触发时机
- 用户在聊天输入中使用 @{$name} 时启用。
- 适合场景：{$descriptionLine}

## 能力边界
- 只增强本次 AI 回复的判断、写法和输出结构。
- 不替作者决定题材、世界规则、人物命运、长期伏笔或文风禁忌。
- 不直接把生成内容写入正式正文；需要进入候选稿或等待作者确认。

## 工作流程
{$promptBlock}

## 输出格式
- 先说明本次参考了哪些当前项目资料。
- 需要作者选择时，给出三个可选方案，并为最合适方案标注“（推荐）”。
- 需要生成正文时，优先生成候选稿；需要沉淀资料时，只建议写入正确资料分组。

## 示例
用户：{$exampleBlock}
AI：按当前项目上下文执行这个 Skill，并给出自然中文回复。
MARKDOWN);
    }

    private function looksLikeSkillDocument(string $prompt): bool
    {
        if ($prompt === '') {
            return false;
        }

        return str_contains($prompt, '# Skill')
            || str_contains($prompt, '## 触发时机')
            || str_contains($prompt, '## 工作流程')
            || str_contains($prompt, '## 输出格式');
    }

    private function stripFrontmatter(string $content): string
    {
        return trim((string) preg_replace('/\A---\s*[\s\S]*?\s*---\s*/u', '', $content, 1));
    }

    private function value(object|array $skill, string $key, string $default = ''): string
    {
        $value = is_array($skill)
            ? ($skill[$key] ?? $default)
            : ($skill->{$key} ?? $default);

        return trim((string) $value);
    }
}
