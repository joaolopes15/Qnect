-- ==========================================================
-- DATABASE CLEANUP
-- ==========================================================

DROP TABLE IF EXISTS 
    content_owner, 
    accepted_answer,
    profile_view,
    admin_create_moderator,
    admin_create_admin,
    admin_manage_reader,
    admin_manage_tag,
    reader_tag_follow,
    reader_question_follow,
    content_tag,
    new_badge_notification,
    new_vote_notification,
    new_answer_notification,
    notification,
    reader_badge,
    vote,
    comment,
    answer,
    question,
    content,
    tag,
    badge,
    administrator,
    moderator,
    reader,
    oauthapi
CASCADE;

DROP TYPE IF EXISTS VoteType CASCADE;
DROP TYPE IF EXISTS ActionType CASCADE;

-- ==========================================================
-- DOMAIN DEFINITIONS
-- ==========================================================

CREATE TYPE VoteType AS ENUM ('-1', '+1');
CREATE TYPE ActionType AS ENUM ('create', 'delete', 'block', 'unblock');

-- ==========================================================
-- TABLE DEFINITIONS
-- ==========================================================

-- R01: oauthapi
CREATE TABLE oauthapi (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    provider_name TEXT NOT NULL UNIQUE
);

-- R02: reader
CREATE TABLE reader (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    username TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    profile_picture TEXT,
    registration_date DATE NOT NULL CHECK (registration_date <= CURRENT_DATE),
    is_banned BOOLEAN NOT NULL DEFAULT FALSE,
    id_oauth BIGINT REFERENCES oauthapi(id)
);

-- R03: content
CREATE TABLE content (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    creation_date DATE NOT NULL CHECK (creation_date <= CURRENT_DATE),
    last_edited_date DATE NOT NULL CHECK (last_edited_date <= CURRENT_DATE AND last_edited_date >= creation_date),
    content_body TEXT NOT NULL,
    is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    id_author BIGINT NOT NULL REFERENCES reader(id),
    id_last_editor BIGINT NOT NULL REFERENCES reader(id)
);

-- R04: question
CREATE TABLE question (
    id BIGINT PRIMARY KEY REFERENCES content(id),
    title TEXT NOT NULL
);

-- R05: answer
CREATE TABLE answer (
    id BIGINT PRIMARY KEY REFERENCES content(id),
    id_question BIGINT NOT NULL REFERENCES question(id)
);

-- R06: comment
CREATE TABLE comment (
    id BIGINT PRIMARY KEY REFERENCES content(id),
    parent_comment_id BIGINT REFERENCES comment(id),
    parent_answer_id BIGINT REFERENCES answer(id),
    CHECK (
        (parent_comment_id IS NOT NULL AND parent_answer_id IS NULL) OR
        (parent_comment_id IS NULL AND parent_answer_id IS NOT NULL)
    )
);

-- R07: tag
CREATE TABLE tag (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name TEXT NOT NULL UNIQUE
);

-- R08: vote
CREATE TABLE vote (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    value VoteType NOT NULL,
    date DATE NOT NULL CHECK (date <= CURRENT_DATE),
    id_voter BIGINT NOT NULL REFERENCES reader(id),
    id_content BIGINT NOT NULL REFERENCES content(id)
);

-- R09: badge
CREATE TABLE badge (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name TEXT NOT NULL UNIQUE,
    description TEXT NOT NULL,
    icon TEXT NOT NULL
);

-- R10: reader_badge
CREATE TABLE reader_badge (
    id_reader BIGINT NOT NULL REFERENCES reader(id),
    id_badge BIGINT NOT NULL REFERENCES badge(id),
    PRIMARY KEY (id_reader, id_badge)
);

-- R11: notification
CREATE TABLE notification (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    date DATE NOT NULL CHECK (date <= CURRENT_DATE),
    is_read BOOLEAN NOT NULL,
    id_reader BIGINT NOT NULL REFERENCES reader(id)
);

-- R12: new_answer_notification
CREATE TABLE new_answer_notification (
    id BIGINT PRIMARY KEY REFERENCES notification(id),
    id_answer BIGINT NOT NULL REFERENCES answer(id)
);

-- R13: new_vote_notification
CREATE TABLE new_vote_notification (
    id BIGINT PRIMARY KEY REFERENCES notification(id),
    id_vote BIGINT NOT NULL REFERENCES vote(id)
);

-- R14: new_badge_notification
CREATE TABLE new_badge_notification (
    id BIGINT PRIMARY KEY REFERENCES notification(id),
    id_badge BIGINT NOT NULL REFERENCES badge(id)
);

-- R15: moderator
CREATE TABLE moderator (
    id_reader BIGINT PRIMARY KEY REFERENCES reader(id),
    moderator_since DATE NOT NULL CHECK (moderator_since <= CURRENT_DATE)
);

-- R16: administrator
CREATE TABLE administrator (
    id_reader BIGINT PRIMARY KEY REFERENCES reader(id),
    admin_since DATE NOT NULL CHECK (admin_since <= CURRENT_DATE)
);

-- R17: reader_question_follow
CREATE TABLE reader_question_follow (
    id_reader BIGINT NOT NULL REFERENCES reader(id),
    id_question BIGINT NOT NULL REFERENCES question(id),
    PRIMARY KEY (id_reader, id_question)
);

-- R18: reader_tag_follow
CREATE TABLE reader_tag_follow (
    id_reader BIGINT NOT NULL REFERENCES reader(id),
    id_tag BIGINT NOT NULL REFERENCES tag(id),
    PRIMARY KEY (id_reader, id_tag)
);

--
-- Insert value.
--

INSERT INTO users VALUES (
  DEFAULT,
  'John Doe',
  'admin@example.com',
  '$2y$10$HfzIhGCCaxqyaIdGgjARSuOKAcm1Uy82YfLuNaajn6JrjLWy9Sj/W'
); -- Password is 1234. Generated using Hash::make('1234')

INSERT INTO cards VALUES (DEFAULT, 'Things to do', 1);
INSERT INTO items VALUES (DEFAULT, 1, 'Buy milk');
INSERT INTO items VALUES (DEFAULT, 1, 'Walk the dog', true);

INSERT INTO cards VALUES (DEFAULT, 'Things not to do', 1);
INSERT INTO items VALUES (DEFAULT, 2, 'Break a leg');
INSERT INTO items VALUES (DEFAULT, 2, 'Crash the car');