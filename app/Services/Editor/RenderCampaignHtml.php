<?php

declare(strict_types=1);

namespace App\Services\Editor;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RenderCampaignHtml
{
    public function render(string $html, int $workspaceId): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//*') as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if (in_array(strtolower($node->tagName), ['script', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'meta', 'link', 'base'], true)) {
                $node->parentNode?->removeChild($node);
                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $value = trim($attribute->value);
                if (str_starts_with($name, 'on') || $name === 'srcdoc') {
                    $node->removeAttributeNode($attribute);
                } elseif ($name === 'style' && preg_match('/expression\s*\(|url\s*\(\s*[\'\"]?\s*(?:javascript|data):/i', $value)) {
                    $node->removeAttributeNode($attribute);
                } elseif (in_array($name, ['href', 'src'], true)) {
                    $this->validateUrl($value, $name, $workspaceId);
                }
            }
        }

        $body = $document->getElementsByTagName('body')->item(0);
        $content = '';
        if ($body) {
            foreach ($body->childNodes as $child) {
                $content .= $document->saveHTML($child);
            }
        }
        $styles = '';
        foreach ($document->getElementsByTagName('style') as $style) {
            $css = $style->textContent;
            if (preg_match('/expression\s*\(|@import|url\s*\(\s*[\'\"]?\s*(?:javascript|data):/i', $css)) {
                throw ValidationException::withMessages(['html' => 'The design includes unsafe CSS.']);
            }
            $styles .= '<style>'.$css.'</style>';
        }

        if (trim(strip_tags($content)) === '' && ! str_contains($content, '<img')) {
            throw ValidationException::withMessages(['html' => 'Add content to the campaign first.']);
        }

        $footer = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #dddddd;margin-top:24px;padding-top:16px"><tr><td style="font-family:Arial,sans-serif;font-size:12px;color:#666666">You can <a href="{{unsubscribe_url}}">unsubscribe</a> from these emails.</td></tr></table>';

        return $styles.$content.$footer;
    }

    private function validateUrl(string $value, string $attribute, int $workspaceId): void
    {
        if ($attribute === 'href' && preg_match('/^\{\{\s*unsubscribe_url\s*\}\}$/i', $value)) {
            return;
        }
        if (preg_match('/^https:\/\//i', $value)) {
            $path = (string) parse_url($value, PHP_URL_PATH);
            if (preg_match('#^/editor/assets/([0-9a-f-]{36})$#i', $path, $match)) {
                $this->assertOwnAsset($match[1], $workspaceId);
            }
            return;
        }
        if ($attribute === 'href' && preg_match('/^mailto:[^\s]+$/i', $value)) {
            return;
        }
        if (preg_match('#^/editor/assets/([0-9a-f-]{36})$#i', $value, $match)) {
            $this->assertOwnAsset($match[1], $workspaceId);
            return;
        }
        throw ValidationException::withMessages(['html' => 'The design contains an unsupported link or image URL.']);
    }

    private function assertOwnAsset(string $uuid, int $workspaceId): void
    {
        if (! DB::table('campaign_editor_assets')->where('id', $uuid)->where('workspace_id', $workspaceId)->exists()) {
            throw ValidationException::withMessages(['html' => 'The design references an image from another workspace or a missing image.']);
        }
    }
}
