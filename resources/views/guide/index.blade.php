@extends('layouts.app')

@section('title', 'Hướng dẫn sử dụng - ' . get_setting('site_title'))

@push('styles')
<style>
    .guide-toc-card {
        position: sticky;
        top: 76px;
        max-height: calc(100vh - 96px);
        overflow-y: auto;
    }
    .guide-toc-link {
        display: block;
        padding: 0.45rem 0.65rem;
        border-radius: 0.45rem;
        color: #495057;
        text-decoration: none;
        font-size: 0.85rem;
        line-height: 1.35;
        transition: all 0.15s ease;
        border-left: 3px solid transparent;
    }
    .guide-toc-link:hover,
    .guide-toc-link.active {
        background-color: #fff5f5;
        color: #dc3545;
        border-left-color: #dc3545;
        font-weight: 600;
    }
    .guide-body h1 {
        font-size: 1.55rem;
        font-weight: 700;
        color: #dc3545;
        margin-bottom: 0.75rem;
    }
    .guide-body h2 {
        font-size: 1.25rem;
        font-weight: 700;
        color: #212529;
        margin-top: 2rem;
        margin-bottom: 0.85rem;
        padding-bottom: 0.45rem;
        border-bottom: 2px solid #f1f3f5;
        scroll-margin-top: 84px;
    }
    .guide-body h3 {
        font-size: 1.05rem;
        font-weight: 700;
        color: #343a40;
        margin-top: 1.35rem;
        margin-bottom: 0.6rem;
        scroll-margin-top: 84px;
    }
    .guide-body p,
    .guide-body li {
        color: #343a40;
        line-height: 1.65;
        font-size: 0.94rem;
    }
    .guide-body ul,
    .guide-body ol {
        padding-left: 1.35rem;
        margin-bottom: 0.9rem;
    }
    .guide-body blockquote {
        background-color: #fff8f8;
        border-left: 4px solid #dc3545;
        padding: 0.75rem 1rem;
        border-radius: 0.35rem;
        margin: 1rem 0;
    }
    .guide-body blockquote p:last-child {
        margin-bottom: 0;
    }
    .guide-body code {
        background-color: #f1f3f5;
        color: #c92a2a;
        padding: 0.12rem 0.38rem;
        border-radius: 0.25rem;
        font-size: 0.85em;
    }
    .guide-body table thead th {
        background-color: #f8f9fa;
        color: #212529;
        font-weight: 700;
    }
    .guide-body hr {
        border-color: #dee2e6;
        margin: 1.5rem 0;
    }
    mark.guide-highlight {
        background-color: #fff3bf;
        color: #212529;
        padding: 0 2px;
        border-radius: 2px;
    }
    @media print {
        #sidebar,
        header.navbar,
        footer,
        .d-print-none {
            display: none !important;
        }
        #content {
            margin-left: 0 !important;
            width: 100% !important;
        }
        main.container-fluid {
            padding: 0 !important;
        }
        .card {
            box-shadow: none !important;
            border: 0 !important;
        }
        .guide-body h2 {
            break-after: avoid;
        }
    }
</style>
@endpush

@section('content')
<div class="card border-0 shadow-sm rounded-4 mb-4 d-print-none">
    <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fas fa-book-open text-danger me-2"></i>Hướng dẫn sử dụng phần mềm
            </h4>
            <p class="text-muted small mb-0">
                Tài liệu hướng dẫn tra cứu, quản lý văn bản, bảo mật văn bản Mật và vận hành OCR chạy ngầm
                @if($updatedAt)
                    <span class="ms-2 badge bg-light text-secondary border">Cập nhật: {{ $updatedAt->format('d/m/Y H:i') }}</span>
                @endif
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width: 260px;">
                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="guideSearchInput" class="form-control" placeholder="Tìm nhanh trong hướng dẫn...">
                <button type="button" id="guideSearchClear" class="btn btn-outline-secondary d-none" title="Xóa tìm kiếm">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-3" onclick="window.print()">
                <i class="fas fa-print me-1"></i>In hướng dẫn
            </button>
        </div>
    </div>
</div>

<div id="guideSearchStatus" class="alert alert-info py-2 px-3 small d-none d-print-none mb-3"></div>

<div class="row g-4 align-items-start">
    @if(! empty($toc))
        <div class="col-lg-3 d-none d-lg-block d-print-none">
            <div class="card border-0 shadow-sm rounded-4 guide-toc-card">
                <div class="card-header bg-white border-bottom py-3 px-3">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-list-ul text-danger me-2"></i>Mục lục nhanh
                    </h6>
                </div>
                <div class="card-body p-2">
                    <nav id="guideTocNav" class="d-flex flex-column gap-1">
                        @foreach($toc as $item)
                            <a href="#{{ $item['id'] }}" class="guide-toc-link">{{ $item['title'] }}</a>
                        @endforeach
                    </nav>
                </div>
            </div>
        </div>
    @endif

    <div class="{{ ! empty($toc) ? 'col-lg-9' : 'col-12' }}">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5 guide-body" id="guideContent">
                {!! $guideHtml !!}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const tocLinks = Array.from(document.querySelectorAll('#guideTocNav .guide-toc-link'));
        const contentEl = document.getElementById('guideContent');
        const searchInput = document.getElementById('guideSearchInput');
        const clearBtn = document.getElementById('guideSearchClear');
        const statusEl = document.getElementById('guideSearchStatus');

        if (!contentEl) {
            return;
        }

        const originalHtml = contentEl.innerHTML;

        function setActiveToc(id) {
            tocLinks.forEach(function (link) {
                const targetId = decodeURIComponent(link.getAttribute('href').slice(1));
                link.classList.toggle('active', targetId === id);
            });
        }

        if (tocLinks.length > 0 && 'IntersectionObserver' in window) {
            const headings = tocLinks
                .map(function (link) {
                    const id = decodeURIComponent(link.getAttribute('href').slice(1));
                    return document.getElementById(id);
                })
                .filter(Boolean);

            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        setActiveToc(entry.target.id);
                    }
                });
            }, { rootMargin: '-90px 0px -70% 0px' });

            headings.forEach(function (h) { observer.observe(h); });
        }

        function escapeRegExp(str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        function highlightMatches(keyword) {
            contentEl.innerHTML = originalHtml;

            if (!keyword) {
                statusEl.classList.add('d-none');
                clearBtn.classList.add('d-none');
                return;
            }

            clearBtn.classList.remove('d-none');

            const regex = new RegExp('(' + escapeRegExp(keyword) + ')', 'gi');
            const walker = document.createTreeWalker(contentEl, NodeFilter.SHOW_TEXT, null);
            const textNodes = [];
            let node;

            while ((node = walker.nextNode())) {
                if (node.parentNode && ['SCRIPT', 'STYLE', 'MARK'].includes(node.parentNode.nodeName)) {
                    continue;
                }
                if (regex.test(node.nodeValue)) {
                    textNodes.push(node);
                }
                regex.lastIndex = 0;
            }

            let matchCount = 0;
            let firstMark = null;

            textNodes.forEach(function (textNode) {
                const fragment = document.createDocumentFragment();
                const parts = textNode.nodeValue.split(regex);
                parts.forEach(function (part, idx) {
                    if (idx % 2 === 1) {
                        const mark = document.createElement('mark');
                        mark.className = 'guide-highlight';
                        mark.textContent = part;
                        fragment.appendChild(mark);
                        matchCount++;
                        if (!firstMark) {
                            firstMark = mark;
                        }
                    } else if (part !== '') {
                        fragment.appendChild(document.createTextNode(part));
                    }
                });
                textNode.parentNode.replaceChild(fragment, textNode);
            });

            statusEl.classList.remove('d-none');
            if (matchCount > 0) {
                statusEl.className = 'alert alert-info py-2 px-3 small d-print-none mb-3';
                statusEl.textContent = 'Tìm thấy ' + matchCount + ' vị trí khớp với từ khóa "' + keyword + '".';
                if (firstMark) {
                    firstMark.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } else {
                statusEl.className = 'alert alert-warning py-2 px-3 small d-print-none mb-3';
                statusEl.textContent = 'Không tìm thấy nội dung nào khớp với từ khóa "' + keyword + '".';
            }
        }

        if (searchInput) {
            let timer = null;
            searchInput.addEventListener('input', function () {
                clearTimeout(timer);
                const val = this.value.trim();
                timer = setTimeout(function () {
                    highlightMatches(val);
                }, 200);
            });
        }

        if (clearBtn && searchInput) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                highlightMatches('');
                searchInput.focus();
            });
        }
    })();
</script>
@endpush
