const list = document.getElementById('messages');
const statusLine = document.getElementById('sync-error');
let lastMessage = null;

async function refreshMessages() {
    let timeout;
    try {
        const controller = new AbortController();
        timeout = setTimeout(() => controller.abort(), 10000);
        const response = await fetch('history.php?peer=' + list.dataset.peer, { signal: controller.signal });
        if (response.redirected) {
            window.location.assign('auth.php');
            return;
        }
        if (!response.ok) throw new Error('History request failed');
        const messages = await response.json();
        statusLine.hidden = true;
        const newest = messages.length ? String(messages[messages.length - 1].id) : '';
        if (newest === lastMessage && messages.length === list.childElementCount) return;
        if (newest === '' && lastMessage === '') return;

        const scrollToEnd = lastMessage === null ||
            list.scrollHeight - list.scrollTop - list.clientHeight < 72;
        const previousScroll = list.scrollTop;
        const fragment = document.createDocumentFragment();
        for (const message of messages) {
            const bubble = document.createElement('article');
            const ownMessage = String(message.sender_id) === list.dataset.user;
            bubble.className = ownMessage ? 'bubble own' : 'bubble';
            bubble.setAttribute('aria-label', ownMessage ? 'Сіз' : 'Сұхбаттасушы');
            const body = document.createElement('div');
            body.textContent = message.body;
            const time = document.createElement('time');
            time.dateTime = message.created_at.replace(' ', 'T');
            time.textContent = message.created_at;
            bubble.append(body, time);
            fragment.append(bubble);
        }
        if (!messages.length) {
            const empty = document.createElement('p');
            empty.className = 'muted';
            empty.textContent = 'Әзірге хабарлама жоқ.';
            fragment.append(empty);
        }

        window.MathJax?.typesetClear?.([list]);
        list.replaceChildren(fragment);
        lastMessage = newest;
        list.scrollTop = scrollToEnd ? list.scrollHeight : previousScroll;
        if (window.MathJax?.typesetPromise) {
            await window.MathJax.typesetPromise([list]).catch(console.error);
            list.scrollTop = scrollToEnd ? list.scrollHeight : previousScroll;
        }
    } catch (error) {
        statusLine.textContent = 'Хаттар жүктелмеді. Қайта қосылу күтілуде…';
        statusLine.hidden = false;
    } finally {
        clearTimeout(timeout);
        setTimeout(refreshMessages, 3000);
    }
}

refreshMessages();
