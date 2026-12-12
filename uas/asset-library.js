(() => {
    const form = document.getElementById('asset-form');
    const titleInput = document.getElementById('asset-title');
    const fileInput = document.getElementById('asset-file');
    const list = document.getElementById('asset-list');
    const status = document.getElementById('asset-status');
    const databaseName = 'uasArchiveAssets';
    const storeName = 'assets';
    const maxFileSize = 10 * 1024 * 1024;
    let database;
    let objectUrls = [];

    function showStatus(message, isError) {
        status.textContent = message;
        status.classList.toggle('error', Boolean(isError));
        status.hidden = !message;
    }

    function openDatabase() {
        return new Promise((resolve, reject) => {
            if (!('indexedDB' in window)) {
                reject(new Error('Browser ini tidak mendukung penyimpanan lokal IndexedDB.'));
                return;
            }

            const request = indexedDB.open(databaseName, 1);
            request.onupgradeneeded = () => {
                const store = request.result.createObjectStore(storeName, {
                    keyPath: 'id',
                    autoIncrement: true
                });
                store.createIndex('createdAt', 'createdAt');
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error || new Error('Database lokal gagal dibuka.'));
        });
    }

    function runTransaction(mode, action) {
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(storeName, mode);
            let result;
            transaction.oncomplete = () => resolve(result);
            transaction.onerror = () => reject(transaction.error || new Error('Transaksi database gagal.'));
            transaction.onabort = () => reject(transaction.error || new Error('Transaksi database dibatalkan.'));
            action(transaction.objectStore(storeName), value => {
                result = value;
            });
        });
    }

    function getAllAssets() {
        return runTransaction('readonly', (store, setResult) => {
            const request = store.getAll();
            request.onsuccess = () => setResult(request.result);
        });
    }

    function addAsset(asset) {
        return runTransaction('readwrite', store => store.add(asset));
    }

    function removeAsset(id) {
        return runTransaction('readwrite', store => store.delete(id));
    }

    function makeElement(tag, className, text) {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    }

    function renderAssets(assets) {
        objectUrls.forEach(url => URL.revokeObjectURL(url));
        objectUrls = [];
        list.replaceChildren();

        if (assets.length === 0) {
            list.append(makeElement('p', 'empty-state', 'Belum ada file. Unggah gambar, audio, atau video untuk memulai.'));
            return;
        }

        assets.sort((a, b) => b.createdAt - a.createdAt).forEach(asset => {
            const card = makeElement('article', 'asset-card');
            const preview = makeElement('div', 'asset-preview');
            const url = URL.createObjectURL(asset.file);
            objectUrls.push(url);

            if (asset.file.type.startsWith('image/')) {
                const image = makeElement('img');
                image.src = url;
                image.alt = asset.title;
                preview.append(image);
            } else if (asset.file.type.startsWith('audio/')) {
                const audio = makeElement('audio');
                audio.controls = true;
                audio.src = url;
                audio.setAttribute('aria-label', `Putar ${asset.title}`);
                preview.append(audio);
            } else if (asset.file.type.startsWith('video/')) {
                const video = makeElement('video');
                video.controls = true;
                video.src = url;
                video.setAttribute('aria-label', `Putar ${asset.title}`);
                preview.append(video);
            } else {
                preview.append(makeElement('span', '', 'FILE'));
            }

            const details = makeElement('div', 'asset-details');
            details.append(makeElement('h3', '', asset.title));
            details.append(makeElement('p', 'asset-meta', `${asset.file.name} · ${(asset.file.size / 1024).toFixed(1)} KB`));

            const actions = makeElement('div', 'asset-actions');
            const openLink = makeElement('a', 'button button-light', 'Buka file');
            openLink.href = url;
            openLink.target = '_blank';
            openLink.rel = 'noopener';
            const downloadLink = makeElement('a', 'button', 'Unduh');
            downloadLink.href = url;
            downloadLink.download = asset.file.name;
            const deleteButton = makeElement('button', 'button button-danger', 'Hapus');
            deleteButton.type = 'button';
            deleteButton.addEventListener('click', async () => {
                if (!window.confirm(`Hapus "${asset.title}" dari browser ini?`)) return;
                try {
                    await removeAsset(asset.id);
                    await refresh();
                    showStatus('File dihapus dari penyimpanan browser ini.', false);
                } catch (error) {
                    showStatus(error.message, true);
                }
            });

            actions.append(openLink, downloadLink, deleteButton);
            details.append(actions);
            card.append(preview, details);
            list.append(card);
        });
    }

    async function refresh() {
        renderAssets(await getAllAssets());
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const file = fileInput.files[0];
        const title = titleInput.value.trim();

        if (!title || !file) {
            showStatus('Isi judul dan pilih file terlebih dahulu.', true);
            return;
        }
        if (file.size > maxFileSize) {
            showStatus('Ukuran file maksimal 10 MB.', true);
            return;
        }

        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        try {
            await addAsset({ title, file, createdAt: Date.now() });
            form.reset();
            await refresh();
            showStatus('File tersimpan di browser ini. File tidak diunggah ke server.', false);
        } catch (error) {
            showStatus(`File gagal disimpan: ${error.message}`, true);
        } finally {
            submitButton.disabled = false;
        }
    });

    openDatabase()
        .then(async openedDatabase => {
            database = openedDatabase;
            await refresh();
        })
        .catch(error => {
            showStatus(error.message, true);
            form.querySelector('button[type="submit"]').disabled = true;
        });
})();
