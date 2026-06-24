/**
 * 学友帮 - 全局JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── Flash消息自动消失 ──
    const flashMessages = document.getElementById('flashMessages');
    if (flashMessages) {
        setTimeout(function () {
            const alerts = flashMessages.querySelectorAll('.alert');
            alerts.forEach(function (alert) {
                const bsAlert = new bootstrap.Alert(alert);
                setTimeout(function () { bsAlert.close(); }, 3000);
            });
        }, 2000);
    }

    // ── 全局AJAX设置 ──
    // 为所有AJAX请求添加CSRF Token
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
                      || document.querySelector('input[name="_token"]')?.value;

    if (csrfToken) {
        // 拦截fetch请求
        const originalFetch = window.fetch;
        window.fetch = function (url, options = {}) {
            options.headers = options.headers || {};
            if (!(options.headers instanceof Headers)) {
                options.headers = new Headers(options.headers);
            }
            if (!options.headers.has('X-CSRF-TOKEN') && csrfToken) {
                options.headers.set('X-CSRF-TOKEN', csrfToken);
            }
            if (!options.headers.has('X-Requested-With')) {
                options.headers.set('X-Requested-With', 'XMLHttpRequest');
            }
            return originalFetch.call(window, url, options);
        };
    }

    // ── 图片上传预览 ──
    const uploadZones = document.querySelectorAll('.upload-zone');
    uploadZones.forEach(function (zone) {
        const input = zone.querySelector('input[type="file"]');
        const preview = zone.closest('.upload-container')?.querySelector('.upload-preview');

        if (!input || !preview) return;

        // 点击上传区域
        zone.addEventListener('click', function () {
            input.click();
        });

        // 拖拽上传
        zone.addEventListener('dragover', function (e) {
            e.preventDefault();
            zone.classList.add('drag-over');
        });
        zone.addEventListener('dragleave', function () {
            zone.classList.remove('drag-over');
        });
        zone.addEventListener('drop', function (e) {
            e.preventDefault();
            zone.classList.remove('drag-over');
            handleFiles(e.dataTransfer.files, input, preview);
        });

        // 文件选择
        input.addEventListener('change', function () {
            handleFiles(input.files, input, preview);
        });
    });

    function handleFiles(files, input, preview) {
        const maxFiles = parseInt(input.dataset.maxFiles || 5);
        const maxSize = parseInt(input.dataset.maxSize || 5) * 1024 * 1024;

        Array.from(files).forEach(function (file) {
            if (preview.children.length >= maxFiles) {
                alert('最多上传' + maxFiles + '张图片');
                return;
            }
            if (file.size > maxSize) {
                alert('图片大小不能超过' + (maxSize / 1024 / 1024) + 'MB');
                return;
            }
            if (!file.type.startsWith('image/')) {
                alert('仅支持图片文件');
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                const item = document.createElement('div');
                item.className = 'upload-preview-item';
                item.innerHTML = `
                    <img src="${e.target.result}" alt="预览">
                    <button type="button" class="remove-btn" onclick="this.parentElement.remove()">×</button>
                `;
                preview.appendChild(item);
            };
            reader.readAsDataURL(file);
        });
    }

    // ── 确认弹窗 ──
    const confirmForms = document.querySelectorAll('[data-confirm]');
    confirmForms.forEach(function (el) {
        el.addEventListener('click', function (e) {
            const message = el.dataset.confirm || '确定要执行此操作吗？';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // ── 倒计时 ──
    const countdowns = document.querySelectorAll('[data-countdown]');
    countdowns.forEach(function (el) {
        const deadline = new Date(el.dataset.countdown).getTime();

        function updateCountdown() {
            const now = new Date().getTime();
            const distance = deadline - now;

            if (distance < 0) {
                el.innerHTML = '<span class="text-danger">已超时</span>';
                return;
            }

            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));

            let text = '';
            if (days > 0) text += days + '天 ';
            if (hours > 0) text += hours + '小时 ';
            text += minutes + '分钟';

            // 紧急标记
            if (distance < 3600000) { // 小于1小时
                el.classList.add('countdown-urgent');
            }

            el.textContent = text;
        }

        updateCountdown();
        setInterval(updateCountdown, 60000); // 每分钟更新
    });

    // ── 星级评分交互 ──
    const starRatingInputs = document.querySelectorAll('.star-rating input');
    starRatingInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            const rating = this.value;
            const display = this.closest('.star-rating').dataset.display;
            if (display) {
                document.getElementById(display).textContent = rating + ' / 5';
            }
        });
    });

    // ── Bootstrap Tooltip 初始化 ──
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

});
