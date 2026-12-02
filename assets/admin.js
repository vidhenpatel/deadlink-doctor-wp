document.addEventListener('click', function (e) {
    if (!e.target.classList.contains('dld-heal-btn')) {
        return;
    }

    const btn = e.target;
    btn.disabled = true;
    btn.textContent = 'Healing...';

    const data = new URLSearchParams({
        action: 'dld_heal_links',
        post_id: btn.dataset.post,
        nonce: dldData.nonce
    });

    fetch(dldData.ajaxUrl, { method: 'POST', body: data })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                btn.textContent = 'Healed (' + res.data.healed + ')';
                setTimeout(() => location.reload(), 800);
            } else {
                btn.textContent = res.data || 'Failed';
                btn.disabled = false;
            }
        })
        .catch(() => {
            btn.textContent = 'Network Error';
            btn.disabled = false;
        });
});