/**
 * When a Google Form is submitted (spreadsheet), also send a detailed enquiry email.
 * Also injects the current page URL into the Google Form "Url" field when configured.
 */
(function () {
    function currentPageUrl() {
        try {
            return window.location.href || '';
        } catch (e) {
            return '';
        }
    }

    function ensurePageUrlField(form) {
        var entry = (form.getAttribute('data-page-url-entry') || '').trim();
        if (!entry) return null;

        var input = form.querySelector('input[data-enquiry-field="page_url"]');
        if (!input) {
            input = form.querySelector('input[name="' + entry.replace(/"/g, '\\"') + '"]');
        }
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = entry;
            input.setAttribute('data-enquiry-field', 'page_url');
            form.appendChild(input);
        } else {
            input.name = entry;
            input.type = 'hidden';
            input.setAttribute('data-enquiry-field', 'page_url');
        }
        input.value = currentPageUrl();
        return input;
    }

    function collectEnquiry(form) {
        var data = { subject: 'New Enquiry from Website' };
        form.querySelectorAll('[data-enquiry-field]').forEach(function (el) {
            var key = el.getAttribute('data-enquiry-field');
            if (!key) return;
            data[key] = (el.value || '').trim();
        });
        data.page_url = currentPageUrl();
        if (data.service) {
            data.subject = 'Website Enquiry: ' + data.service;
        }
        return data;
    }

    function prependServiceToMessage(form) {
        // Service now has its own Google Form field. Keep message clean.
        return;
    }

    function sendEnquiryEmail(form, data) {
        if (!data.name || !data.email) return;

        var url = form.getAttribute('data-enquiry-email-url') || '/assets/inc/sendemail.php';
        var body = new URLSearchParams(data);

        fetch(url, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
            },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () {
                return { success: false, message: 'Invalid server response (' + response.status + ')' };
            }).then(function (data) {
                if (!response.ok || !data.success) {
                    console.error('Enquiry email failed:', data.message || response.status);
                }
            });
        }).catch(function (err) {
            console.error('Enquiry email request failed:', err);
        });
    }

    function bindForm(form) {
        if (!form || form.getAttribute('data-google-form') !== '1') return;
        if (form.dataset.enquiryEmailBound === '1') return;
        form.dataset.enquiryEmailBound = '1';

        ensurePageUrlField(form);

        form.addEventListener('submit', function () {
            ensurePageUrlField(form);

            // Until Google Form has a dedicated Url question/entry ID,
            // append the page URL into the message so it still appears in the sheet.
            var pageUrl = currentPageUrl();
            var msgEl = form.querySelector('[data-enquiry-field="message"]');
            if (msgEl && pageUrl) {
                var current = (msgEl.value || '').trim();
                if (current.indexOf('Page URL:') === -1) {
                    msgEl.value = current
                        ? (current + '\n\nPage URL: ' + pageUrl)
                        : ('Page URL: ' + pageUrl);
                }
            }

            var enquiry = collectEnquiry(form);
            sendEnquiryEmail(form, enquiry);
            prependServiceToMessage(form);
        });
    }

    function init() {
        document.querySelectorAll('form[data-google-form="1"]').forEach(bindForm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
