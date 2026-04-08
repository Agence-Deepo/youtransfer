const fileInput = document.getElementById('fileInput');
const uploadBtn = document.getElementById('uploadBtn');
const selectBtn = document.getElementById('selectBtn');
const dropzone = document.getElementById('dropzone');
const clearBtn = document.getElementById('clearBtn');

const fileCard = document.getElementById('fileCard');
const fileName = document.getElementById('fileName');
const fileMeta = document.getElementById('fileMeta');
const progressBar = document.getElementById('progressBar');
const progressPercent = document.getElementById('progressPercent');
const statusText = document.getElementById('statusText');

const linkBlock = document.getElementById('linkBlock');
const linkOutput = document.getElementById('linkOutput');
const linkPlaceholder = document.getElementById('linkPlaceholder');
const expireInfo = document.getElementById('expireInfo');
const copyBtn = document.getElementById('copyBtn');

let currentXhr = null;

function humanFileSize(bytes) {
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let value = bytes;
    let i = 0;
    while (value >= 1024 && i < units.length - 1) {
        value /= 1024;
        i += 1;
    }
    const decimals = i === 0 ? 0 : 2;
    return `${value.toFixed(decimals)} ${units[i]}`;
}

function showStatus(text, cssClass = '') {
    statusText.textContent = text;
    statusText.className = `status ${cssClass}`.trim();
}

function resetUi() {
    if (currentXhr) {
        currentXhr.abort();
        currentXhr = null;
    }
    fileInput.value = '';
    progressBar.style.width = '0%';
    progressPercent.textContent = '0%';
    showStatus('En attente d’un fichier...');
    fileCard.classList.add('hidden');
    linkBlock.classList.add('hidden');
    linkPlaceholder.classList.remove('hidden');
    linkOutput.value = '';
    expireInfo.textContent = '';
}

function startUpload(file) {
    if (!file) {
        return;
    }

    fileCard.classList.remove('hidden');
    fileName.textContent = file.name;
    fileMeta.textContent = `${humanFileSize(file.size)} • prêt à envoyer`;
    progressBar.style.width = '0%';
    progressPercent.textContent = '0%';
    showStatus('Upload en cours...');

    const formData = new FormData();
    formData.append('file', file);

    const xhr = new XMLHttpRequest();
    currentXhr = xhr;
    xhr.open('POST', 'upload.php', true);

    xhr.upload.onprogress = (event) => {
        if (!event.lengthComputable) {
            return;
        }
        const percent = Math.round((event.loaded / event.total) * 100);
        progressBar.style.width = `${percent}%`;
        progressPercent.textContent = `${percent}%`;
        showStatus(`Upload en cours... ${percent}% terminé`);
    };

    xhr.onerror = () => {
        showStatus('Erreur réseau pendant l’upload.', 'status-error');
        currentXhr = null;
    };

    xhr.onload = () => {
        currentXhr = null;
        if (xhr.status < 200 || xhr.status >= 300) {
            showStatus('Échec de l’upload. Vérifiez le serveur.', 'status-error');
            return;
        }

        let payload;
        try {
            payload = JSON.parse(xhr.responseText);
        } catch (e) {
            showStatus('Réponse serveur invalide.', 'status-error');
            return;
        }

        if (!payload.success) {
            showStatus(payload.message || 'Upload refusé.', 'status-error');
            return;
        }

        progressBar.style.width = '100%';
        progressPercent.textContent = '100%';
        showStatus(payload.message || 'Votre fichier est prêt !', 'status-ok');
        fileMeta.textContent = `${humanFileSize(file.size)} • upload terminé`;

        linkOutput.value = payload.download_link || '';
        expireInfo.textContent = `Lien valide ${payload.expires_in_days || 7} jours`;
        linkPlaceholder.classList.add('hidden');
        linkBlock.classList.remove('hidden');
    };

    xhr.send(formData);
}

function onFilePick() {
    if (fileInput.files && fileInput.files[0]) {
        startUpload(fileInput.files[0]);
    }
}

uploadBtn.addEventListener('click', () => fileInput.click());
selectBtn.addEventListener('click', () => fileInput.click());
dropzone.addEventListener('click', () => fileInput.click());
fileInput.addEventListener('change', onFilePick);

dropzone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropzone.classList.add('active');
});

dropzone.addEventListener('dragleave', () => {
    dropzone.classList.remove('active');
});

dropzone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropzone.classList.remove('active');
    if (e.dataTransfer.files && e.dataTransfer.files[0]) {
        startUpload(e.dataTransfer.files[0]);
    }
});

copyBtn.addEventListener('click', async () => {
    const value = linkOutput.value.trim();
    if (!value) {
        return;
    }

    try {
        await navigator.clipboard.writeText(value);
        copyBtn.textContent = 'Copié';
        setTimeout(() => {
            copyBtn.textContent = 'Copier';
        }, 1200);
    } catch (e) {
        linkOutput.select();
        document.execCommand('copy');
        copyBtn.textContent = 'Copié';
        setTimeout(() => {
            copyBtn.textContent = 'Copier';
        }, 1200);
    }
});

clearBtn.addEventListener('click', resetUi);
