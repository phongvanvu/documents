<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GuideController extends Controller
{
    /**
     * Hiển thị trang Hướng dẫn sử dụng được biên dịch trực tiếp từ HUONG_DAN_SU_DUNG.md.
     */
    public function index(): View
    {
        $guidePath = base_path('HUONG_DAN_SU_DUNG.md');

        if (! File::exists($guidePath)) {
            return view('guide.index', [
                'guideHtml' => '<div class="alert alert-warning mb-0">Không tìm thấy tệp tài liệu <code>HUONG_DAN_SU_DUNG.md</code> trên máy chủ.</div>',
                'toc' => [],
                'updatedAt' => null,
            ]);
        }

        $markdown = File::get($guidePath);
        $updatedAt = Carbon::createFromTimestamp(File::lastModified($guidePath));

        $rawHtml = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        [$guideHtml, $toc] = $this->enhanceGuideHtml($rawHtml);

        return view('guide.index', compact('guideHtml', 'toc', 'updatedAt'));
    }

    /**
     * Gắn anchor ID tương thích GitHub vào thẻ tiêu đề, tạo mục lục nhanh và định dạng bảng Bootstrap.
     *
     * @return array{0: string, 1: array<int, array{id: string, title: string}>}
     */
    private function enhanceGuideHtml(string $html): array
    {
        $toc = [];
        $usedSlugs = [];

        $enhanced = preg_replace_callback(
            '/<(h[23])>(.*?)<\/\1>/is',
            function (array $matches) use (&$toc, &$usedSlugs): string {
                $tag = strtolower($matches[1]);
                $innerHtml = $matches[2];
                $plainText = trim(html_entity_decode(strip_tags($innerHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                $slug = $this->toGithubAnchorSlug($plainText);
                if ($slug === '') {
                    $slug = 'section';
                }

                if (isset($usedSlugs[$slug])) {
                    $usedSlugs[$slug]++;
                    $slug .= '-'.$usedSlugs[$slug];
                } else {
                    $usedSlugs[$slug] = 0;
                }

                if ($tag === 'h2' && mb_strtolower($plainText, 'UTF-8') !== 'mục lục') {
                    $toc[] = [
                        'id' => $slug,
                        'title' => $plainText,
                    ];
                }

                return "<{$tag} id=\"".e($slug)."\" class=\"guide-heading\">{$innerHtml}</{$tag}>";
            },
            $html
        ) ?? $html;

        $enhanced = preg_replace(
            '/<table>(.*?)<\/table>/is',
            '<div class="table-responsive my-3"><table class="table table-bordered table-hover align-middle small mb-0">$1</table></div>',
            $enhanced
        ) ?? $enhanced;

        return [$enhanced, $toc];
    }

    /**
     * Chuyển tiêu đề sang anchor slug giống chuẩn GitHub Flavored Markdown.
     */
    private function toGithubAnchorSlug(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $hyphenated = str_replace(' ', '-', $lower);

        return preg_replace('/[^\p{L}\p{N}\s_-]/u', '', $hyphenated) ?? '';
    }
}
