(() => {
    'use strict';
    const root = document.querySelector('[data-social-campaign]');
    if (!root) return;
    const base = root.dataset.endpoint;
    const csrf = document.querySelector('input[name="csrf_token"]')?.value || '';
    const status = root.querySelector('[data-social-status]');
    const grid = root.querySelector('[data-social-grid]');
    const openButton = root.querySelector('[data-social-open]');
    const openButtonWrap = root.querySelector('[data-social-open-wrap]');
    const channels = new Map();
    const uuid = () => {
        if (typeof crypto.randomUUID === 'function') return crypto.randomUUID();
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        const value = [...bytes].map(byte => byte.toString(16).padStart(2, '0')).join('');
        return `${value.slice(0, 8)}-${value.slice(8, 12)}-${value.slice(12, 16)}-${value.slice(16, 20)}-${value.slice(20)}`;
    };
    let data = null;
    let loading = null;
    let eventQueue = Promise.resolve();

    async function post(operation, body) {
        body.set('csrf_token', csrf);
        const response = await fetch(`${base}/${operation}`, {method: 'POST', body, credentials: 'same-origin'});
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Die Aktion konnte nicht gespeichert werden.');
        return result;
    }

    function event(action, state = null) {
        const draft = state?.drafts.get(state.templates[state.index]?.id);
        const payload = new FormData();
        Object.entries({action, event_id: uuid(), draft_id: draft?.id || uuid(), channel: state?.channel || '', template_id: state?.templates[state.index]?.id || '', image_kind: draft?.image?.kind || 'none', image_id: draft?.image?.id || ''}).forEach(([key, value]) => payload.set(key, value));
        const request = eventQueue.then(() => post('ereignis', payload));
        eventQueue = request.catch(() => { status.textContent = 'Eine Nutzungsaktion konnte nicht gespeichert werden. Deine Beitragsauswahl bleibt verfügbar.'; });
        return request;
    }
    const record = (action, state) => { void event(action, state).catch(() => {}); };

    function sessionRead(key) {
        try { return JSON.parse(sessionStorage.getItem(key) || '{}'); } catch { return {}; }
    }
    function saveSession(state) {
        try { sessionStorage.setItem(state.key, JSON.stringify({selected: state.templates[state.index]?.id, seen: [...state.seen]})); } catch {}
    }
    function choose(state) {
        const current = state.templates[state.index]?.id;
        let candidates = state.templates.map((item, index) => ({...item, index})).filter(item => !state.seen.has(item.id) && !data.recent.includes(item.id));
        if (!candidates.length) candidates = state.templates.map((item, index) => ({...item, index})).filter(item => !state.seen.has(item.id));
        if (!candidates.length) candidates = state.templates.map((item, index) => ({...item, index})).filter(item => item.id !== current);
        return candidates.length ? candidates[Math.floor(Math.random() * candidates.length)].index : 0;
    }
    function draftFor(state) {
        const template = state.templates[state.index];
        if (!state.drafts.has(template.id)) state.drafts.set(template.id, {id: uuid(), text: template.body, image: data.photos[0] ? {...data.photos[0], kind: 'gallery'} : null, file: null, imageVersion: 0});
        return state.drafts.get(template.id);
    }
    function imageUrl(image, format) { return `${base}/bild/${image.kind}/${image.id}.${format}`; }
    function feedback(state, text) { state.el.querySelector('[data-social-feedback]').textContent = text; }
    function resizeTextarea(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = `${textarea.scrollHeight}px`;
    }
    function scrollChannelIntoView(el) {
        const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        setTimeout(() => {
            el.scrollIntoView({behavior: reducedMotion ? 'auto' : 'smooth', block: 'start'});
        }, 100);
    }
    function validText(state) {
        const text = draftFor(state).text.trim();
        if (!text || /\[[A-Z_]+\]/.test(text)) {
            feedback(state, 'Bitte vervollständige den Beitrag und entferne offene Platzhalter vor der Übernahme.');
            return null;
        }
        return text;
    }

    async function prepareImage(state, draft) {
        const image = draft.image;
        if (!image || draft.file) return;
        const version = ++draft.imageVersion;
        try {
            const response = await fetch(imageUrl(image, 'png'), {credentials: 'same-origin'});
            if (!response.ok || !response.headers.get('Content-Type')?.startsWith('image/png')) throw new Error('image');
            const blob = await response.blob();
            if (draft.imageVersion !== version) return;
            draft.file = new File([blob], 'mein-stand.png', {type: 'image/png'});
        } catch {
            if (draft.imageVersion === version) feedback(state, 'Das Bild ist nicht mehr verfügbar. Bitte wähle es erneut aus oder lade ein neues Bild hoch.');
        }
        if (draft === draftFor(state)) state.el.querySelector('[data-social-download]').disabled = !draft.file;
    }

    function render(state, changed = false) {
        if (!state.templates.length) {
            state.el.querySelector('[data-social-empty]').hidden = false;
            state.el.querySelector('[data-social-editor]').hidden = true;
            return;
        }
        const draft = draftFor(state);
        const template = state.templates[state.index];
        state.seen.add(template.id);
        saveSession(state);
        const textarea = state.el.querySelector('[data-social-text]');
        textarea.value = draft.text;
        resizeTextarea(textarea);
        state.el.querySelector('[data-social-counter]').textContent = `Beitrag ${state.index + 1} von ${state.templates.length}`;
        const image = state.el.querySelector('[data-social-image]');
        image.hidden = !draft.image;
        if (draft.image) image.src = imageUrl(draft.image, 'webp');
        else image.removeAttribute('src');
        state.el.querySelector('[data-social-no-image]').hidden = !!draft.image;
        state.el.querySelector('[data-social-gallery]').value = draft.image?.kind === 'gallery' ? String(draft.image.id) : '';
        state.el.querySelector('[data-social-download]').disabled = !draft.file;
        feedback(state, '');
        if (changed) record('template_changed', state);
        record('preview_viewed', state);
        void prepareImage(state, draft);
    }

    function started(state) {
        record('share_started', state);
    }
    function externalShare(state, url, text = null) {
        const shareText = text || validText(state);
        if (!shareText) return;
        window.open(url, '_blank', 'noopener,noreferrer');
        started(state);
        feedback(state, 'Teilen gestartet. Ob du den Beitrag veröffentlichst, entscheidest du selbst in der Ziel-App.');
    }
    function sharePayload(state) {
        const text = validText(state);
        if (!text) return null;
        const draft = draftFor(state);
        if (draft.image && !draft.file) {
            feedback(state, 'Bitte warte kurz, bis das Bild vorbereitet ist, oder wähle es erneut aus.');
            return null;
        }
        const payload = {text, url: data.url};
        if (draft.file && navigator.canShare?.({files: [draft.file]})) payload.files = [draft.file];
        return payload;
    }

    function nativeShare(state, target = '') {
        const payload = sharePayload(state);
        if (!payload) return;
        if (!navigator.share) {
            feedback(state, 'Dieses Gerät unterstützt das gemeinsame Teilen nicht. Kopiere Text und Bild und füge beides in der gewünschten App ein.');
            return;
        }
        try {
            const result = navigator.share(payload);
            started(state);
            Promise.resolve(result).then(() => {
                const targetHint = target ? ` Wähle im Teilen-Menü ${target}.` : '';
                feedback(state, payload.files ? `Bild, Text und Standlink wurden an das Teilen-Menü übergeben.${targetHint}` : `Text und Standlink wurden an das Teilen-Menü übergeben.${targetHint} Das Bild konnte von diesem Gerät nicht gemeinsam übergeben werden.`);
            }).catch(error => {
                feedback(state, error.name === 'AbortError' ? 'Teilen abgebrochen.' : 'Teilen ist hier nicht möglich. Kopiere Text und Bild bitte einzeln.');
            });
        } catch { feedback(state, 'Teilen ist hier nicht möglich. Kopiere Text und Bild bitte einzeln.'); }
    }

    function bind(el) {
        const channel = el.dataset.channel;
        const state = {el, channel, templates: data.templates[channel], index: -1, seen: new Set(), drafts: new Map(), key: `social:${data.stand_id}:${channel}:${csrf.slice(0, 12)}`};
        const previous = sessionRead(state.key);
        state.seen = new Set(Array.isArray(previous.seen) ? previous.seen : []);
        state.index = state.templates.findIndex(item => item.id === previous.selected);
        if (state.index < 0) state.index = choose(state);
        channels.set(channel, state);
        const select = el.querySelector('[data-social-gallery]');
        data.photos.forEach((photo, index) => {
            const option = document.createElement('option');
            option.value = String(photo.id);
            option.textContent = index === 0 ? 'Hauptbild' : `Standbild ${index + 1}`;
            select.append(option);
        });
        el.addEventListener('toggle', () => {
            if (!el.open) return;
            root.querySelectorAll('[data-channel]').forEach(other => {
                if (other !== el && other.open) other.open = false;
            });
            if (state.templates.length) { record('category_selected', state); render(state); }
            scrollChannelIntoView(el);
        });
        el.querySelector('[data-social-text]').addEventListener('input', event => { draftFor(state).text = event.target.value; resizeTextarea(event.target); });
        for (const [selector, step] of [['prev', -1], ['next', 1]]) el.querySelector(`[data-social-${selector}]`).addEventListener('click', () => {
            state.index = (state.index + step + state.templates.length) % state.templates.length;
            render(state, true);
        });
        el.querySelector('[data-social-random]').addEventListener('click', () => { state.index = choose(state); render(state, true); });
        select.addEventListener('change', () => {
            const draft = draftFor(state);
            const photo = data.photos.find(item => String(item.id) === select.value);
            draft.image = photo ? {...photo, kind: 'gallery'} : null;
            draft.file = null;
            ++draft.imageVersion;
            render(state);
        });
        el.querySelector('[data-social-upload]').addEventListener('submit', async event => {
            event.preventDefault();
            const form = event.currentTarget;
            const button = form.querySelector('button');
            const draft = draftFor(state);
            button.disabled = true;
            try {
                draft.image = await post('upload', new FormData(form));
                draft.file = null;
                ++draft.imageVersion;
                form.reset();
                if (draft === draftFor(state)) render(state);
                feedback(state, 'Das neue Bild gehört nur zu diesem Beitrag.');
            } catch (error) { feedback(state, error.message); }
            finally { button.disabled = false; }
        });
        el.querySelector('[data-social-copy]').addEventListener('click', async () => {
            const text = validText(state);
            if (!text) return;
            const copiedState = {...state};
            try {
                if (navigator.clipboard?.writeText) await navigator.clipboard.writeText(text);
                else {
                    const textarea = el.querySelector('[data-social-text]');
                    textarea.focus(); textarea.select();
                    if (!document.execCommand('copy')) throw new Error('copy');
                }
                record('text_copied', copiedState);
                feedback(state, 'Text kopiert. Du kannst ihn jetzt in deinen Beitrag einfügen.');
            } catch { feedback(state, 'Automatisches Kopieren ist hier nicht verfügbar. Markiere den Text und kopiere ihn über das Menü deines Geräts.'); }
        });
        el.querySelector('[data-social-download]').addEventListener('click', async () => {
            const draft = draftFor(state);
            if (!draft.file) return;
            if (!navigator.clipboard?.write || typeof ClipboardItem === 'undefined') {
                feedback(state, 'Dein Browser kann Bilder nicht direkt in die Zwischenablage kopieren. Nutze stattdessen die Teilen-Aktion, damit das Bild gemeinsam mit dem Text übergeben wird.');
                return;
            }
            try {
                await navigator.clipboard.write([new ClipboardItem({'image/png': draft.file})]);
                record('image_downloaded', state);
                feedback(state, 'Bild in die Zwischenablage kopiert. Du kannst es jetzt in einer anderen App einfügen.');
            } catch { feedback(state, 'Das Bild konnte nicht in die Zwischenablage kopiert werden. Nutze stattdessen die Teilen-Aktion.'); }
        });
        el.querySelector('[data-social-share]')?.addEventListener('click', () => nativeShare(state));
        el.querySelector('[data-social-facebook]')?.addEventListener('click', () => {
            const text = validText(state);
            if (text) externalShare(state, `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(data.url)}&quote=${encodeURIComponent(text)}`, text);
        });
        el.querySelector('[data-social-whatsapp]')?.addEventListener('click', () => {
            const text = validText(state);
            if (!text) return;
            const message = text.includes(data.url) ? text : `${text}\n\n${data.url}`;
            externalShare(state, `https://wa.me/?text=${encodeURIComponent(message)}`, text);
            feedback(state, 'Der WhatsApp-Sendedialog wurde direkt geöffnet. Wähle dort den gewünschten Kontakt oder Chat. Ein Bild musst du über „Bild in Zwischenablage“ separat einfügen.');
        });
        el.querySelector('[data-social-instagram]')?.addEventListener('click', () => {
            externalShare(state, 'https://www.instagram.com/', validText(state));
            feedback(state, 'Instagram wurde geöffnet. Füge dort den kopierten Text und das Bild in einen neuen Beitrag ein.');
        });
        if (!state.templates.length) render(state);
    }

    async function open() {
        if (data) { grid.hidden = false; return; }
        if (loading) return loading;
        openButton.disabled = true;
        status.textContent = 'Deine Beiträge werden vorbereitet …';
        loading = (async () => {
            try {
                const response = await fetch(`${base}/daten`, {credentials: 'same-origin'});
                const result = await response.json();
                if (!response.ok) throw new Error(result.error || 'Die Beiträge konnten nicht geladen werden.');
                data = result;
                root.querySelectorAll('[data-channel]').forEach(bind);
                grid.hidden = false;
                openButton.hidden = true;
                openButtonWrap.hidden = true;
                status.textContent = 'Wähle eine Kategorie. Du kannst jeden Text vor der Übernahme bearbeiten.';
                record('generator_opened');
            } catch (error) { status.textContent = error.message; openButton.disabled = false; }
            finally { loading = null; }
        })();
        return loading;
    }
    openButton.addEventListener('click', open);
    document.querySelector('[data-social-discover]')?.addEventListener('click', open);
    document.querySelector('[data-social-dismiss]')?.addEventListener('click', async event => {
        const button = event.currentTarget;
        button.disabled = true;
        try { await post('hinweis', new FormData()); document.querySelector('[data-social-notice]').remove(); }
        catch { button.disabled = false; status.textContent = 'Der Hinweis konnte nicht dauerhaft geschlossen werden. Bitte versuche es erneut.'; }
    });
    root.querySelector('[data-social-stand]')?.addEventListener('change', event => { window.location.assign(event.target.value); });
    if (window.location.hash === '#stand-bekannter-machen') void open();
})();
