<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use DOMDocument;
use DOMElement;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Sendportal\Base\Models\Campaign;

final class CampaignThumbnailController extends Controller
{
    public function show(Request $request, int $campaign): Response
    {
        $workspace = (int) $request->user()->currentWorkspaceId();
        $record = Campaign::query()->where('workspace_id', $workspace)->findOrFail($campaign);
        $html = (string) ($record->content ?? '');
        if ($record->template_id) {
            $template = DB::table('sendportal_templates')->where('id', $record->template_id)
                ->where('workspace_id', $workspace)->value('content');
            $html = $template === null ? $html
                : str_replace(['{{content}}', '{{ content }}'], $html, (string) $template);
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.mb_substr($html, 0, 1_048_576), LIBXML_NONET | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        foreach (['script', 'style', 'noscript'] as $tag) {
            while (($node = $document->getElementsByTagName($tag)->item(0)) !== null) {
                $node->parentNode?->removeChild($node);
            }
        }
        $body = $document->getElementsByTagName('body')->item(0);
        $plain = trim((string) preg_replace('/\s+/u', ' ', $body?->textContent ?? ''));
        $plain = (string) preg_replace('/\bYou can unsubscribe from these emails\.?\s*$/iu', '', $plain);
        $subject = trim((string) ($record->subject ?: $record->name));
        $titleLines = $this->lines($subject, 32, 2);
        $excerptLines = $this->lines($plain, 54, 2);
        $accent = $this->accent($html);
        $imageData = $this->firstImage($document, $workspace);

        $svg = view('workbench.campaign-thumbnail', compact('titleLines', 'excerptLines', 'accent', 'imageData'))->render();

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src data:",
            'Vary' => 'Cookie',
        ]);
    }

    private function lines(string $text, int $width, int $limit): array
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        $lines = [];
        while ($text !== '' && count($lines) < $limit) {
            if (mb_strwidth($text) <= $width) {
                $lines[] = $text;
                break;
            }
            $cut = mb_strimwidth($text, 0, $width, '');
            $space = mb_strrpos($cut, ' ');
            $length = $space === false || $space < (int) ($width / 2) ? mb_strlen($cut) : $space;
            $lines[] = mb_substr($text, 0, $length);
            $text = trim(mb_substr($text, $length));
        }

        return $lines;
    }

    private function accent(string $html): string
    {
        preg_match_all('/(?:background-color|color)\s*:\s*(#[0-9a-f]{3}(?:[0-9a-f]{3})?)/i', $html, $matches);
        foreach ($matches[1] ?? [] as $color) {
            $hex = strtolower($color);
            if (strlen($hex) === 4) {
                $hex = '#'.$hex[1].$hex[1].$hex[2].$hex[2].$hex[3].$hex[3];
            }
            $r = hexdec(substr($hex, 1, 2));
            $g = hexdec(substr($hex, 3, 2));
            $b = hexdec(substr($hex, 5, 2));
            if (max($r, $g, $b) - min($r, $g, $b) > 35 && ($r + $g + $b) > 100 && ($r + $g + $b) < 650) {
                return $hex;
            }
        }

        return '#64748b';
    }

    private function firstImage(DOMDocument $document, int $workspace): ?string
    {
        foreach ($document->getElementsByTagName('img') as $image) {
            if (! $image instanceof DOMElement) {
                continue;
            }
            $path = (string) parse_url($image->getAttribute('src'), PHP_URL_PATH);
            if (! preg_match('#^/editor/assets/([0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12})$#i', $path, $match)) {
                continue;
            }
            $asset = DB::table('campaign_editor_assets')->where('id', $match[1])
                ->where('workspace_id', $workspace)->first();
            if (! $asset || ! in_array($asset->mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)
                || $asset->bytes > 5_242_880
                || ! str_starts_with($asset->path, 'editor-assets/'.$workspace.'/')
                || ! Storage::disk('local')->exists($asset->path)) {
                continue;
            }
            $file = Storage::disk('local')->path($asset->path);
            $size = @getimagesize($file);
            if (! $size || $size[0] < 1 || $size[1] < 1 || $size[0] > 4096 || $size[1] > 4096
                || $size[0] * $size[1] > 8_000_000 || $size['mime'] !== $asset->mime) {
                continue;
            }
            $bytes = file_get_contents($file, false, null, 0, 5_242_881);
            if ($bytes === false || strlen($bytes) > 5_242_880) {
                continue;
            }
            $original = @imagecreatefromstring($bytes);
            if ($original === false) {
                continue;
            }
            $thumb = imagecreatetruecolor(280, 80);
            imagefill($thumb, 0, 0, imagecolorallocate($thumb, 248, 250, 252));
            $scale = max(280 / $size[0], 80 / $size[1]);
            $width = (int) ceil($size[0] * $scale);
            $height = (int) ceil($size[1] * $scale);
            imagecopyresampled($thumb, $original, (int) ((280 - $width) / 2), (int) ((80 - $height) / 2), 0, 0,
                $width, $height, $size[0], $size[1]);
            ob_start();
            imagejpeg($thumb, null, 72);
            $jpeg = (string) ob_get_clean();
            imagedestroy($thumb);
            imagedestroy($original);

            return 'data:image/jpeg;base64,'.base64_encode($jpeg);
        }

        return null;
    }
}
