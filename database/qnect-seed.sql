-- ==========================================================
-- DATABASE CLEANUP
-- ==========================================================

DROP TABLE IF EXISTS 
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
    content_owner,
    reader,
    oauthapi
CASCADE;

DROP TYPE IF EXISTS VoteType CASCADE;
DROP TYPE IF EXISTS ActionType CASCADE;

-- ==========================================================
-- DOMAIN DEFINITIONS
-- ==========================================================

-- ENUM for vote values
CREATE TYPE VoteType AS ENUM ('-1', '+1');

-- ENUM for admin action types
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
    title TEXT NOT NULL,
    vote_count INT NOT NULL DEFAULT 0,
    id_accepted_answer BIGINT
);

-- R05: answer
CREATE TABLE answer (
    id BIGINT PRIMARY KEY REFERENCES content(id),
    vote_count INT NOT NULL DEFAULT 0,
    id_question BIGINT NOT NULL REFERENCES question(id)
);

ALTER TABLE question
ADD CONSTRAINT fk_question_accepted_answer
FOREIGN KEY (id_accepted_answer) REFERENCES answer(id);

-- ===================================================================
-- NOTE: Circular foreign key between question and answer
-- The question table references the accepted answer, and each answer 
-- references its parent question. To avoid creation errors, we:
-- 1) Create question without the id_accepted_answer FK
-- 2) Create answer table fully
-- 3) Alter question to add id_accepted_answer FK afterwards
-- This preserves the relational schema logic while satisfying PostgreSQL
-- ===================================================================

-- R06: comment
CREATE TABLE comment (
    id BIGINT PRIMARY KEY REFERENCES content(id),
    id_parent_content BIGINT NOT NULL REFERENCES content(id)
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

-- R15: content_owner
CREATE TABLE content_owner (
    id_reader BIGINT PRIMARY KEY REFERENCES reader(id),
    owned_content_count INT NOT NULL CHECK (owned_content_count > 0),
    score INT NOT NULL DEFAULT 0
);

-- R16: moderator
CREATE TABLE moderator (
    id_reader BIGINT PRIMARY KEY REFERENCES reader(id),
    moderator_since DATE NOT NULL CHECK (moderator_since <= CURRENT_DATE)
);

-- R17: administrator
CREATE TABLE administrator (
    id_reader BIGINT PRIMARY KEY REFERENCES reader(id),
    admin_since DATE NOT NULL CHECK (admin_since <= CURRENT_DATE)
);

-- R18: reader_question_follow
CREATE TABLE reader_question_follow (
    id_reader BIGINT NOT NULL REFERENCES reader(id),
    id_question BIGINT NOT NULL REFERENCES question(id),
    PRIMARY KEY (id_reader, id_question)
);

-- R19: reader_tag_follow
CREATE TABLE reader_tag_follow (
    id_reader BIGINT NOT NULL REFERENCES reader(id),
    id_tag BIGINT NOT NULL REFERENCES tag(id),
    PRIMARY KEY (id_reader, id_tag)
);

-- R20: content_tag
CREATE TABLE content_tag (
    id_content BIGINT NOT NULL REFERENCES content(id),
    id_tag BIGINT NOT NULL REFERENCES tag(id),
    PRIMARY KEY (id_content, id_tag)
);

-- R21: admin_manage_reader
CREATE TABLE admin_manage_reader (
    id_admin BIGINT NOT NULL REFERENCES administrator(id_reader),
    id_reader BIGINT NOT NULL REFERENCES reader(id),
    action_type ActionType NOT NULL,
    action_date DATE NOT NULL CHECK (action_date <= CURRENT_DATE),
    notes TEXT,
    PRIMARY KEY (id_admin, id_reader, action_date)
);

-- R22: admin_manage_tag
CREATE TABLE admin_manage_tag (
    id_admin BIGINT NOT NULL REFERENCES administrator(id_reader),
    id_tag BIGINT NOT NULL REFERENCES tag(id),
    action_type ActionType NOT NULL,
    action_date DATE NOT NULL CHECK (action_date <= CURRENT_DATE),
    PRIMARY KEY (id_admin, id_tag, action_date)
);

-- ==========================================================
-- POPULATION
-- ==========================================================

INSERT INTO reader (username, email, password, registration_date, is_banned, id_oauth)
VALUES
('[deleted]', 'deleted@example.com', '', '0001-01-01', false, NULL),
('bob', 'bob@example.com', 'password', CURRENT_DATE, false, NULL),
('carol', 'carol@example.com', 'password', CURRENT_DATE, false, NULL),
('dave', 'dave@example.com', 'password', CURRENT_DATE, false, NULL),
('eve', 'eve@example.com', 'password', CURRENT_DATE, false, NULL),
('frank', 'frank@example.com', 'password', CURRENT_DATE, false, NULL),
('grace', 'grace@example.com', 'password', CURRENT_DATE, false, NULL),
('heidi', 'heidi@example.com', 'password', CURRENT_DATE, false, NULL),
('ivan', 'ivan@example.com', 'password', CURRENT_DATE, false, NULL),
('judy', 'judy@example.com', 'password', CURRENT_DATE, false, NULL);

INSERT INTO content (creation_date, last_edited_date, content_body, is_deleted, id_author, id_last_editor)
VALUES
(CURRENT_DATE, CURRENT_DATE, 'How do I install Laravel?', false, 1, 1),
(CURRENT_DATE, CURRENT_DATE, 'What is the difference between GET and POST?', false, 2, 2),
(CURRENT_DATE, CURRENT_DATE, 'Best practices for database seeding?', false, 3, 3),
(CURRENT_DATE, CURRENT_DATE, 'How to handle authentication in Laravel?', false, 4, 4),
(CURRENT_DATE, CURRENT_DATE, 'What is Eloquent ORM?', false, 5, 5),
(CURRENT_DATE, CURRENT_DATE, 'How to paginate results in Laravel?', false, 6, 6),
(CURRENT_DATE, CURRENT_DATE, 'How to use Blade templates effectively?', false, 7, 7),
(CURRENT_DATE, CURRENT_DATE, 'How to run migrations safely?', false, 8, 8),
(CURRENT_DATE, CURRENT_DATE, 'How to create relationships in Laravel?', false, 9, 9),
(CURRENT_DATE, CURRENT_DATE, 'Tips for testing Laravel applications?', false, 10, 10);

INSERT INTO question (id, title, vote_count, id_accepted_answer)
VALUES
(1, 'Installing Laravel', -1, NULL),
(2, 'GET vs POST', 0, NULL),
(3, 'Database Seeding Best Practices', 0, NULL),
(4, 'Authentication in Laravel', 0, NULL),
(5, 'Understanding Eloquent ORM', 0, NULL),
(6, 'Pagination in Laravel', 0, NULL),
(7, 'Blade Template Tips', 0, NULL),
(8, 'Safe Migrations', 1, NULL),
(9, 'Creating Relationships', 2, NULL),
(10, 'Laravel Testing Tips', 3, NULL);