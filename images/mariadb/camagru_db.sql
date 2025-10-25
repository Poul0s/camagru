USE ${MARIADB_DATABASE};
CREATE TABLE IF NOT EXISTS users (
  id INTEGER UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(${USERNAME_MAX_SIZE}) NOT NULL UNIQUE KEY,
  email VARCHAR(${EMAIL_MAX_SIZE}) NOT NULL UNIQUE KEY,
  email_confirmed BOOLEAN NOT NULL DEFAULT 0,
  password TEXT(512) NOT NULL,
  2fa_token TEXT(32) DEFAULT NULL,
  admin BOOLEAN NOT NULL DEFAULT 0,
  remove_at DATETIME DEFAULT NULL,
  allow_comment_email BOOLEAN NOT NULL DEFAULT 1,
  allow_message_email BOOLEAN NOT NULL DEFAULT 1,
  allow_post_email BOOLEAN NOT NULL DEFAULT 1,
  allow_newfollower_email BOOLEAN NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(128) PRIMARY KEY,
  userId INTEGER UNSIGNED DEFAULT NULL,
  data TEXT NOT NULL DEFAULT '',
  last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dirty BOOLEAN NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
    CONSTRAINT `fk_session_user`
    FOREIGN KEY (userId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS 2fa_recup_code (
  userId INTEGER UNSIGNED NOT NULL,
  code TEXT(${TOTP_RECUP_CODE_SIZE}) NOT NULL,
    CONSTRAINT `fk_recup_code_user`
    FOREIGN KEY (userId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

# states: 0 = follow, 1 = block
CREATE TABLE IF NOT EXISTS relationship (
  id INTEGER UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  userId INTEGER UNSIGNED NOT NULL,
  targetId INTEGER UNSIGNED NOT NULL,
  state TINYINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT `fk_relationship_user`
    FOREIGN KEY (userId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT `fk_relationship_target_user`
    FOREIGN KEY (targetId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS post (
  id INTEGER UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  authorId INTEGER UNSIGNED NOT NULL,
  imagePath VARCHAR(64) NOT NULL UNIQUE KEY,
  disabled BOOLEAN NOT NULL DEFAULT 0,
  description VARCHAR(${COMMENT_MAX_SIZE}) NOT NULL,
  createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_post_author_id`
    FOREIGN KEY (authorId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS post_view (
  userId INTEGER UNSIGNED NOT NULL,
  postId INTEGER UNSIGNED NOT NULL,
    CONSTRAINT `fk_post_view_user`
    FOREIGN KEY (userId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT `fk_post_view_post_id`
    FOREIGN KEY (postId) REFERENCES post (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS post_like (
  userId INTEGER UNSIGNED NOT NULL,
  postId INTEGER UNSIGNED NOT NULL,
    CONSTRAINT `fk_post_like_user`
    FOREIGN KEY (userId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT `fk_post_like_post_id`
    FOREIGN KEY (postId) REFERENCES post (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS post_comment (
  id INTEGER UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  authorId INTEGER UNSIGNED NOT NULL,
  postId INTEGER UNSIGNED NOT NULL,
  content VARCHAR(${COMMENT_MAX_SIZE}) NOT NULL,
    CONSTRAINT `fk_post_comment_user`
    FOREIGN KEY (authorId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT `fk_post_comment_post`
    FOREIGN KEY (postId) REFERENCES post (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS post_comment_like (
  userId INTEGER UNSIGNED NOT NULL,
  commentId INTEGER UNSIGNED NOT NULL,
    CONSTRAINT `fk_post_comment_like_user`
    FOREIGN KEY (userId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT `fk_post_comment_like_comment`
    FOREIGN KEY (commentId) REFERENCES post_comment (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS conversation (
  id INTEGER UNSIGNED PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE IF NOT EXISTS conversation_member (
  convId INTEGER UNSIGNED NOT NULL,
  userId INTEGER UNSIGNED NOT NULL,
  lastMsgRead INTEGER UNSIGNED DEFAULT NULL,
    CONSTRAINT `fk_conversation_member_convid`
    FOREIGN KEY (convId) REFERENCES conversation (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE, 
    CONSTRAINT `fk_conversation_member_userid`
    FOREIGN KEY (userId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    UNIQUE KEY `conv_members_uniq_id` (`convId`,`userId`)

);

CREATE TABLE IF NOT EXISTS conversation_message (
  id INTEGER UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  convId INTEGER UNSIGNED NOT NULL,
  authorId INTEGER UNSIGNED NOT NULL,
  content TEXT NOT NULL,
    CONSTRAINT `fk_conversation_msg_convid`
    FOREIGN KEY (convId) REFERENCES conversation (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE, 
    CONSTRAINT `fk_conversation_msg_userid`
    FOREIGN KEY (authorId) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

DELIMITER $$
CREATE OR REPLACE FUNCTION levenshtein (s1 VARCHAR(255), s2 VARCHAR(255))
  RETURNS INT
  DETERMINISTIC
  BEGIN
    DECLARE s1_len, s2_len, i, j, dist, dist_temp, cost INT;
    DECLARE dist_inter1, dist_inter2 VARBINARY(256);

    IF (s1 = s2) THEN
      RETURN 0;
    ELSE
      SET s1_len = CHAR_LENGTH(s1), s2_len = CHAR_LENGTH(s2);
      IF s1_len = 0 THEN
        RETURN s2_len;
      ELSEIF s2_len = 0 THEN
        RETURN s1_len;
      ELSE
        SET dist_inter2 = 0x00, j = 1, i = 1, dist = 0;
        
        WHILE j <= s2_len DO
          SET dist_inter2 = CONCAT(dist_inter2, UNHEX(HEX(j))), j = j + 1;
        END WHILE;
          
        WHILE i <= s1_len DO
          SET dist = i, dist_inter1 = UNHEX(HEX(i)), j = 1;
          WHILE j <= s2_len DO
            SET dist = dist + 1, cost = (SUBSTRING(s1, i, 1) != SUBSTRING(s2, j, 1));
            SET dist_temp = CONV(HEX(SUBSTRING(dist_inter2, j, 1)), 16, 10) + cost;
            IF dist > dist_temp THEN
              SET dist = dist_temp;
            END IF;
            SET dist_temp = CONV(HEX(SUBSTRING(dist_inter2, j + 1, 1)), 16, 10) + 1;
            IF dist > dist_temp THEN
              SET dist = dist_temp;
            END IF;
            SET dist_inter1 = CONCAT(dist_inter1, UNHEX(HEX(dist))), j = j + 1;
          END WHILE;

          SET dist_inter2 = dist_inter1, i = i + 1;
        END WHILE;
        RETURN dist;
      END IF;
    END IF;
  END$$
DELIMITER ;

DELIMITER $$
CREATE OR REPLACE PROCEDURE DeleteAccount(IN USRID INT)
BEGIN
    START TRANSACTION;
    UPDATE users SET remove_at = DATE_ADD(NOW(), INTERVAL 30 DAY), 2fa_token = NULL WHERE id = USRID;
    DELETE FROM sessions WHERE userId = USRID;
    DELETE FROM 2fa_recup_code WHERE userId = USRID;
    UPDATE post SET disabled = 1 WHERE authorId = USRID;
    COMMIT;
END $$
DELIMITER ;
