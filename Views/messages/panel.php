<div class="messages-layout">
    <aside class="messages-inbox" aria-label="Liste des conversations">
        <h2>Conversations</h2>
        <div id="conversation-list" class="conversation-list" aria-live="polite">
            <p class="messages-empty">Chargement des conversations…</p>
        </div>
    </aside>
    <section class="messages-thread" aria-label="Conversation sélectionnée">
        <header class="messages-thread-header">
            <h2 id="thread-title">Choisissez une conversation</h2>
            <p id="thread-context" class="messages-context"></p>
        </header>
        <p id="messages-notice" class="messages-notice" role="status" aria-live="polite" hidden></p>
        <div id="thread-messages" class="messages-items" aria-live="polite">
            <?php if ($user['role'] === 'client'): ?>
                <p class="messages-empty">
                    Pour démarrer une discussion, ouvrez le catalogue, choisissez une annonce, puis cliquez sur « Contacter le partenaire ».
                    <a href="<?= $baseUrl ?>/annonces">Voir les annonces</a>
                </p>
            <?php else: ?>
                <p class="messages-empty">Les discussions apparaîtront ici lorsqu’un client vous contactera depuis une annonce.</p>
            <?php endif; ?>
        </div>
        <form id="message-form" class="message-form" hidden>
            <label for="message-content">Votre message</label>
            <textarea id="message-content" name="message" rows="3" maxlength="2000" required></textarea>
            <button class="button primary" type="submit">Envoyer</button>
        </form>
    </section>
</div>
