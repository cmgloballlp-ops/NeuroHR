(function () {
    'use strict';
    var panel = document.getElementById('nhai-panel');
    if (!panel) return;
    var form = panel.querySelector('form');
    var input = panel.querySelector('textarea');
    var answer = panel.querySelector('.nhai-answer');
    var notice = panel.querySelector('.nhai-notice');
    notice.textContent = nhai.notice;
    // Support existing Hub versions that do not yet expose the search action.
    document.querySelectorAll('.nh-searchbox').forEach(function (box) {
        if (box.querySelector('.nhai-open')) return;
        var searchButton = box.querySelector('.nh-searchbox__btn');
        if (!searchButton) return;
        var askButton = document.createElement('button');
        askButton.type = 'button';
        askButton.className = 'nhai-open';
        askButton.textContent = 'Ask AI';
        searchButton.insertAdjacentElement('afterend', askButton);
    });
    document.addEventListener('click', function (event) {
        var button = event.target.closest('.nhai-open');
        if (button) {
            event.preventDefault();
            var box = button.closest('.nh-searchbox');
            var search = box && box.querySelector('input[name="q"]');
            if (search) input.value = search.value;
            if (!panel.open) panel.showModal();
            input.focus();
        }
        if (event.target.closest('.nhai-close')) panel.close();
    });
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        var submit = form.querySelector('button');
        submit.disabled = true;
        answer.textContent = 'Searching NeuroHR resources…';
        try {
            var data = new URLSearchParams({action: 'nhai_ask', nonce: nhai.nonce, question: input.value});
            var response = await fetch(nhai.url, {method: 'POST', credentials: 'same-origin', body: data});
            var result = await response.json();
            if (!result.success) {
                answer.textContent = result.data && result.data.message || 'Request failed.';
                if (result.data && result.data.upgrade_url) {
                    var upgrade = document.createElement('a');
                    upgrade.href = result.data.upgrade_url;
                    upgrade.textContent = ' View membership options';
                    answer.appendChild(upgrade);
                }
                return;
            }
            answer.textContent = result.data.answer;
            if (result.data.sources.length) {
                var list = document.createElement('ol');
                result.data.sources.forEach(function (source) {
                    var li = document.createElement('li');
                    var link = document.createElement('a');
                    link.href = source.url;
                    link.textContent = source.title;
                    li.appendChild(link);
                    list.appendChild(li);
                });
                answer.appendChild(list);
            }
            if (result.data.locked_count && result.data.upgrade_url) {
                var locked = document.createElement('p');
                var upgradeLink = document.createElement('a');
                upgradeLink.href = result.data.upgrade_url;
                upgradeLink.textContent = 'View membership options';
                locked.textContent = result.data.locked_count + ' related resources require a higher membership. ';
                locked.appendChild(upgradeLink);
                answer.appendChild(locked);
            }
            if (typeof result.data.remaining === 'number') {
                var remaining = document.createElement('p');
                remaining.textContent = 'Questions remaining today: ' + result.data.remaining;
                answer.appendChild(remaining);
            }
        } catch (error) {
            answer.textContent = error.message || 'Request failed.';
        } finally {
            submit.disabled = false;
        }
    });
}());
