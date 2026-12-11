-- Existing databases only; new installations get these tables from schema.sql.
CREATE TABLE IF NOT EXISTS messagerie_conversation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    annonce_id INT NOT NULL,
    client_id INT NOT NULL,
    partenaire_id INT NOT NULL,
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_messagerie_annonce_client (annonce_id, client_id),
    FOREIGN KEY (annonce_id) REFERENCES annonce(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (partenaire_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    INDEX idx_messagerie_client (client_id, modifie_le),
    INDEX idx_messagerie_partenaire (partenaire_id, modifie_le)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messagerie_message (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender_id INT NOT NULL,
    contenu VARCHAR(2000) NOT NULL,
    date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    lu_le DATETIME NULL,
    FOREIGN KEY (conversation_id) REFERENCES messagerie_conversation(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    INDEX idx_messagerie_message_thread (conversation_id, id),
    INDEX idx_messagerie_message_unread (conversation_id, sender_id, lu_le)
) ENGINE=InnoDB;
