'use strict';

(() => {
    const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const userId = Number(document.querySelector('meta[name="app-user-id"]')?.content ?? 0);
    const role = document.querySelector('meta[name="app-role"]')?.content ?? '';
    const conversationList = document.getElementById('conversation-list');
    const threadTitle = document.getElementById('thread-title');
    const threadContext = document.getElementById('thread-context');
    const threadMessages = document.getElementById('thread-messages');
    const messageForm = document.getElementById('message-form');
    const messageInput = document.getElementById('message-content');
    const notice = document.getElementById('messages-notice');
    const query = new URLSearchParams(location.search);
    let activeConversationId = null;
    let pendingStart = null;
    const reservationStatuses = {
        en_attente: 'En attente',
        confirmee: 'Confirmée',
        en_cours: 'En cours',
        terminee: 'Terminée',
        refusee: 'Refusée',
        annulee: 'Annulée',
        expiree: 'Délai de réservation terminé',
    };

    async function request(method, path, body) {
        const headers = { Accept: 'application/json' };
        const options = { method, headers, credentials: 'same-origin', cache: 'no-store' };
        if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrfToken;
            options.body = JSON.stringify(body);
        }
        const response = await fetch(`${appBase}${path}`, options);
        if (response.status === 401) {
            location.replace(`${appBase}/connexion`);
            throw new Error('Votre session a expiré.');
        }
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'La requête a échoué.');
        }
        return result;
    }

    function showNotice(text, isError = false) {
        notice.textContent = text;
        notice.classList.toggle('is-error', isError);
        notice.hidden = !text;
    }

    function showEmpty(container, text) {
        const empty = document.createElement('p');
        empty.className = 'messages-empty';
        empty.textContent = text;
        container.replaceChildren(empty);
    }

    function focusComposer() {
        const messagesSection = document.getElementById('messages');
        if (!messagesSection || !messagesSection.hidden) {
            messageInput.focus();
        }
    }

    function formatDate(value) {
        return value.split('-').reverse().join('/');
    }

    function contextText(subject) {
        const reservations = (subject.reservations ?? []).map((reservation) =>
            `Réservation du ${formatDate(reservation.date_debut)} au ${formatDate(reservation.date_fin)}`
            + ` · ${reservationStatuses[reservation.statut] ?? reservation.statut}`);
        return [`À propos de « ${subject.objet} » · Conversation avec ${subject.correspondant}`, ...reservations]
            .join('\n');
    }

    function showContext(subject) {
        threadContext.textContent = contextText(subject);
        if (role !== 'partenaire' || !subject.client_id) {
            return;
        }
        const link = document.createElement('a');
        link.href = `${appBase}/fiche-client?id=${encodeURIComponent(subject.client_id)}`;
        link.textContent = 'Voir la fiche client';
        threadContext.append('\n', link);
    }

    function renderConversations(conversations) {
        if (conversations.length === 0) {
            showEmpty(conversationList, 'Aucune conversation pour le moment.');
            return;
        }
        conversationList.replaceChildren(...conversations.map((conversation) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'conversation-item';
            button.classList.toggle('is-current', Number(conversation.id) === activeConversationId);
            button.setAttribute('aria-pressed', Number(conversation.id) === activeConversationId ? 'true' : 'false');
            const item = document.createElement('strong');
            item.textContent = conversation.objet;
            const partner = document.createElement('span');
            partner.textContent = conversation.correspondant;
            const lastMessage = document.createElement('span');
            lastMessage.textContent = conversation.dernier_message || 'Conversation démarrée';
            const unread = Number(conversation.non_lus);
            if (unread > 0) {
                lastMessage.className = 'conversation-unread';
            }
            const sentAt = document.createElement('time');
            sentAt.textContent = conversation.dernier_envoi || '';
            button.append(item, partner, lastMessage, sentAt);
            button.addEventListener('click', () => selectConversation(Number(conversation.id)));
            return button;
        }));
    }

    function renderThread(thread) {
        activeConversationId = Number(thread.id);
        pendingStart = null;
        threadTitle.textContent = thread.objet;
        showContext(thread);
        if (thread.messages.length === 0) {
            showEmpty(threadMessages, 'Écrivez le premier message de cette conversation.');
        } else {
            threadMessages.replaceChildren(...thread.messages.map((message) => {
                const bubble = document.createElement('article');
                bubble.className = 'message-bubble';
                bubble.classList.toggle('is-own', Number(message.sender_id) === userId);
                const content = document.createElement('div');
                content.textContent = message.contenu;
                const time = document.createElement('time');
                time.textContent = message.date_envoi;
                bubble.append(content, time);
                return bubble;
            }));
            threadMessages.scrollTop = threadMessages.scrollHeight;
        }
        messageForm.hidden = false;
        focusComposer();
    }

    async function refreshConversations() {
        const result = await request('GET', '/api/messages');
        renderConversations(result.data);
    }

    async function selectConversation(conversationId) {
        showNotice('');
        try {
            const result = await request('GET', `/api/messages/${conversationId}`);
            renderThread(result.data);
            await refreshConversations();
        } catch (error) {
            showNotice(error.message, true);
        }
    }

    function prepareNewConversation(subject, payload) {
        activeConversationId = null;
        pendingStart = payload;
        threadTitle.textContent = `Contacter ${subject.correspondant}`;
        showContext(subject);
        showEmpty(threadMessages, 'Écrivez le premier message de cette conversation.');
        messageForm.hidden = false;
        focusComposer();
    }

    messageForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const content = messageInput.value.trim();
        if (!content) {
            showNotice('Saisissez un message avant de l’envoyer.', true);
            return;
        }
        const button = messageForm.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            if (!activeConversationId && !pendingStart) {
                throw new Error('Démarrez une discussion depuis une annonce ou une réservation.');
            }
            const result = activeConversationId
                ? await request('POST', `/api/messages/${activeConversationId}`, { message: content })
                : await request('POST', '/api/messages', {
                    ...pendingStart,
                    message: content,
                });
            messageInput.value = '';
            showNotice(result.message, !result.data.email_notification_sent);
            await refreshConversations();
            await selectConversation(Number(result.data.conversation_id));
            showNotice(result.message, !result.data.email_notification_sent);
        } catch (error) {
            showNotice(error.message, true);
        } finally {
            button.disabled = false;
        }
    });

    async function openStart(subject, payload) {
        if (subject.conversation_id) {
            await selectConversation(Number(subject.conversation_id));
        } else {
            prepareNewConversation(subject, payload);
        }
    }

    async function initialize() {
        const listResult = await request('GET', '/api/messages');
        renderConversations(listResult.data);

        const conversationId = Number(query.get('conversation_id'));
        if (Number.isSafeInteger(conversationId) && conversationId > 0) {
            await selectConversation(conversationId);
            return;
        }

        const reservationId = Number(query.get('reservation_id'));
        if (Number.isSafeInteger(reservationId) && reservationId > 0) {
            const startResult = await request('GET', `/api/messages/reservation/${reservationId}`);
            await openStart(startResult.data, { reservation_id: reservationId });
            return;
        }

        const announcementId = Number(query.get('annonce_id'));
        if (Number.isSafeInteger(announcementId) && announcementId > 0 && role === 'client') {
            const startResult = await request('GET', `/api/messages/start/${announcementId}`);
            await openStart(
                { ...startResult.data, correspondant: startResult.data.partenaire },
                { annonce_id: announcementId }
            );
            return;
        }

        if (listResult.data.length > 0) {
            await selectConversation(Number(listResult.data[0].id));
        }
    }

    initialize().catch((error) => showNotice(error.message, true));
})();
