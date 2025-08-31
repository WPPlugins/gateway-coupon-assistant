document.addEventListener('DOMContentLoaded', function () {
    document.body.addEventListener('click', function(e) {
        if (e.target && e.target.classList.contains('gwcpa-copy-trigger')) {
            e.preventDefault();
            e.stopPropagation();

            const trigger = e.target;
            const couponCode = trigger.dataset.couponCode;
            const originalText = trigger.innerHTML;
            const copiedText = typeof gwcpa_clipboard_vars !== 'undefined' ? gwcpa_clipboard_vars.copied : 'Copied!';
            const errorText = typeof gwcpa_clipboard_vars !== 'undefined' ? gwcpa_clipboard_vars.error : 'Copy Error!';

            if (!navigator.clipboard) {
                const textArea = document.createElement('textarea');
                textArea.value = couponCode;
                textArea.style.position = 'fixed';
                textArea.style.top = '0';
                textArea.style.left = '0';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                try {
                    document.execCommand('copy');
                    trigger.innerHTML = copiedText;
                } catch (err) {
                    console.error('Fallback: Oops, unable to copy', err);
                    trigger.innerHTML = errorText;
                }
                document.body.removeChild(textArea);
            } else {
                navigator.clipboard.writeText(couponCode).then(() => {
                    trigger.innerHTML = copiedText;
                }, (err) => {
                    console.error('Async: Could not copy text: ', err);
                    trigger.innerHTML = errorText;
                });
            }

            setTimeout(() => {
                trigger.innerHTML = originalText;
            }, 2000);
        }
    });
});