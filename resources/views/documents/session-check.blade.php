<div id="sessionWarning" class="alert alert-warning" role="alert" hidden>
    <span></span>
    <a href="{{ route('login') }}" target="_blank" rel="noopener" class="alert-link">Đăng nhập ở tab mới</a>
</div>

@push('scripts')
<script>
(() => {
    const warning = document.getElementById('sessionWarning');
    const form = warning.closest('form');
    const save = form.querySelector('button[type="submit"]');

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (save.disabled) return;

        save.disabled = true;
        warning.hidden = true;
        try {
            const response = await fetch(@js(route('documents.session', auth()->id(), false)), {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: AbortSignal.timeout(15000),
            });
            if (response.status === 401 || response.status === 403) {
                warning.querySelector('span').textContent = response.status === 401
                    ? 'Phiên đã hết hạn. Đăng nhập lại bằng tài khoản ban đầu rồi quay lại đây bấm Lưu.'
                    : 'Tài khoản đã thay đổi. Hãy đăng xuất ở tab khác rồi đăng nhập lại bằng tài khoản ban đầu.';
                warning.querySelector('a').hidden = false;
            } else {
                if (!response.ok) throw new Error();
                const { token } = await response.json();
                if (typeof token !== 'string' || !token) throw new Error();
                form.elements.namedItem('_token').value = token;
                if (form.reportValidity()) form.submit();
                return;
            }
        } catch {
            warning.querySelector('span').textContent = 'Chưa thể kiểm tra phiên. Hãy giữ nguyên trang và thử lưu lại.';
            warning.querySelector('a').hidden = true;
        } finally {
            save.disabled = false;
        }
        warning.hidden = false;
    });
})();
</script>
@endpush
