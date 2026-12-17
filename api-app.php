<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = currentUser($pdo);
$isAdmin = ($user && $user['role'] === 'admin');
$pageTitle = 'Новости без перезагрузки';
$activePage = 'api-app';

require __DIR__ . '/includes/header.php';
?>

<h1>Новости без перезагрузки</h1>
<p>Загрузка, добавление и удаление записей через <code>fetch()</code> без перезагрузки страницы.</p>

<p id="api-status" class="notice" role="status" aria-live="polite">Нажмите «Загрузить записи».</p>

<p>
    <button type="button" id="load-btn">Загрузить записи</button>
</p>

<div id="api-list" class="grid"></div>

<h2>Добавить новость через API</h2>
<?php if (!$isAdmin): ?>
    <p class="meta">Добавлять и удалять записи может только администратор (гостю вернётся 401, пользователю — 403).</p>
<?php endif; ?>

<form class="form" id="api-form" method="post">
    <label>
        Заголовок (3–120 символов)
        <input name="title" required minlength="3" maxlength="120" />
    </label>
    <label>
        Текст новости (20–3000 символов)
        <textarea name="content" required minlength="20" maxlength="3000"></textarea>
    </label>
    <label>
        Кружок
        <select name="club" required>
            <?php foreach (ALLOWED_CLUBS as $clubOption): ?>
                <option value="<?= e($clubOption) ?>"><?= e($clubOption) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit" id="add-btn">Добавить через API</button>
</form>

<script>
const csrfToken = <?= json_encode(csrfToken()) ?>;
const isAdmin = <?= json_encode($isAdmin) ?>;

const statusEl = document.getElementById('api-status');
const listEl = document.getElementById('api-list');
const loadBtn = document.getElementById('load-btn');
const form = document.getElementById('api-form');

function setStatus(text) {
    statusEl.textContent = text;
}

function renderItems(items) {
    listEl.textContent = '';

    if (!items || items.length === 0) {
        const empty = document.createElement('p');
        empty.textContent = 'Список новостей пуст.';
        listEl.appendChild(empty);
        return;
    }

    items.forEach((item) => {
        const card = document.createElement('article');
        card.className = 'card';

        const tag = document.createElement('span');
        tag.className = 'tag';
        tag.textContent = 'Кружок: ' + item.club;

        const h2 = document.createElement('h2');
        h2.textContent = item.title;

        const desc = document.createElement('p');
        desc.textContent = item.content;

        card.appendChild(tag);
        card.appendChild(h2);
        card.appendChild(desc);

        if (isAdmin) {
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.textContent = 'Удалить';
            delBtn.addEventListener('click', () => deleteItem(item.id, item.title));
            card.appendChild(delBtn);
        }

        listEl.appendChild(card);
    });
}

async function loadItems() {
    setStatus('Загрузка записей...');
    try {
        const resp = await fetch('api-news.php');
        const json = await resp.json();
        if (!resp.ok || !json.ok) {
            setStatus('Ошибка загрузки: ' + (json.error || resp.status));
            return;
        }
        renderItems(json.items);
        setStatus('Загружено записей: ' + json.count);
    } catch (err) {
        setStatus('Сетевая ошибка при загрузке данных.');
    }
}

async function deleteItem(id, title) {
    if (!confirm('Удалить новость «' + title + '»?')) {
        return;
    }
    setStatus('Удаление записи #' + id + '...');
    try {
        const resp = await fetch('api-news.php?id=' + encodeURIComponent(id), {
            method: 'DELETE',
            headers: { 'X-CSRF-Token': csrfToken }
        });
        const json = await resp.json();
        if (!resp.ok || !json.ok) {
            setStatus('Ошибка удаления (' + resp.status + '): ' + (json.error || 'не удалось удалить'));
            return;
        }
        setStatus('Запись #' + id + ' удалена.');
        await loadItems();
    } catch (err) {
        setStatus('Сетевая ошибка при удалении.');
    }
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    setStatus('Отправка данных...');

    const payload = {
        action: 'create',
        title: form.elements.title.value,
        content: form.elements.content.value,
        club: form.elements.club.value
    };

    try {
        const resp = await fetch('api-news.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(payload)
        });
        const json = await resp.json();
        if (!resp.ok || !json.ok) {
            let msg = json.error || ('Ошибка ' + resp.status);
            if (json.errors) {
                msg += ' ' + Object.values(json.errors).join(' ');
            }
            setStatus('Ошибка (' + resp.status + '): ' + msg);
            return;
        }
        form.reset();
        setStatus('Новость успешно добавлена.');
        await loadItems();
    } catch (err) {
        setStatus('Сетевая ошибка при добавлении записи.');
    }
});

loadBtn.addEventListener('click', loadItems);
loadItems();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
