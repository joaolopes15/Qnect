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
-- INDEXES
-- ==========================================================

--IDX01
CREATE INDEX idx_answer_question ON answer(id_question);

--IDX02
CREATE INDEX idx_comment_parent ON comment(id_parent_content);

--IDX03
CREATE INDEX idx_content_tag_tag ON content_tag(id_tag);

--IDX04
ALTER TABLE question
	ADD COLUMN IF NOT EXISTS document_tsv tsvector;

CREATE OR REPLACE FUNCTION fn_update_question_tsv()
RETURNS trigger AS $$
DECLARE
	v_content_body TEXT;
BEGIN
	SELECT content_body INTO v_content_body
	FROM content WHERE id = NEW.id;

	NEW.document_tsv :=
		setweight(to_tsvector('english', COALESCE(NEW.title, '')), 'A') ||
		setweight(to_tsvector('english', COALESCE(v_content_body, '')), 'B');

	RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE INDEX IF NOT EXISTS idx_question_document_tsv ON question USING GIN(document_tsv);

-- ==========================================================
-- TRIGGERS
-- ==========================================================

-- TRIGGER01: Update vote counts and author score
CREATE OR REPLACE FUNCTION fn_update_votes_and_score()
RETURNS TRIGGER AS
$$
DECLARE 
    v_content_id INT;
    v_author_id INT;
    v_value_change INT;
BEGIN
    IF (TG_OP = 'INSERT') THEN 
        v_content_id := NEW.id_content;
        v_value_change := NEW.value;
    ELSIF (TG_OP = 'DELETE') THEN
        v_content_id := OLD.id_content;
        v_value_change := -OLD.value;
    ELSIF (TG_OP = 'UPDATE') THEN
        v_content_id := NEW.id_content;
        v_value_change := NEW.value - OLD.value;
    END IF;

    SELECT id_author INTO v_author_id FROM content WHERE id = v_content_id;

    INSERT INTO content_owner (id_reader, owned_content_count, score)
    VALUES (v_author_id, 0, v_value_change)
    ON CONFLICT (id_reader)
    DO UPDATE SET score = content_owner.score + v_value_change;

    IF EXISTS (SELECT 1 FROM question WHERE id = v_content_id) THEN
        UPDATE question SET vote_count = vote_count + v_value_change WHERE id = v_content_id;
    ELSIF EXISTS (SELECT 1 FROM answer WHERE id = v_content_id) THEN
        UPDATE answer SET vote_count = vote_count + v_value_change WHERE id = v_content_id;
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_update_votes_and_score
AFTER INSERT OR UPDATE OR DELETE ON vote
FOR EACH ROW
EXECUTE FUNCTION fn_update_votes_and_score();

-- TRIGGER02: Validate accepted answer
CREATE OR REPLACE FUNCTION fn_check_accepted_answer() 
RETURNS TRIGGER AS 
$$
BEGIN
    IF NEW.id_accepted_answer IS NOT NULL
       AND (OLD.id_accepted_answer IS NULL OR OLD.id_accepted_answer <> NEW.id_accepted_answer) THEN
        IF NOT EXISTS (
            SELECT 1 FROM answer
            WHERE id = NEW.id_accepted_answer
              AND id_question = NEW.id
        ) THEN
            RAISE EXCEPTION
                'Accepted answer (ID: %) does not belong to this question (ID: %)',
                NEW.id_accepted_answer, NEW.id;
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_check_accepted_answer
BEFORE UPDATE ON question
FOR EACH ROW
EXECUTE FUNCTION fn_check_accepted_answer();

-- TRIGGER03: Notify users on new answer
CREATE OR REPLACE FUNCTION fn_notify_new_answer()
RETURNS TRIGGER AS
$$
DECLARE
    v_question_author_id INT;
    v_answer_author_id INT;
    v_follower RECORD;
BEGIN
    SELECT id_author INTO v_question_author_id FROM content WHERE id = NEW.id_question;
    SELECT id_author INTO v_answer_author_id FROM content WHERE id = NEW.id;

    IF v_question_author_id IS NOT NULL AND v_question_author_id <> v_answer_author_id THEN
        INSERT INTO notification (date, is_read, id_reader)
        VALUES (CURRENT_DATE, FALSE, v_question_author_id);
        INSERT INTO new_answer_notification (id, id_answer)
        VALUES (currval('notification_id_seq'), NEW.id);
    END IF;

    FOR v_follower IN
        SELECT id_reader FROM reader_question_follow
        WHERE id_question = NEW.id_question AND id_reader <> v_answer_author_id
    LOOP
        INSERT INTO notification (date, is_read, id_reader)
        VALUES (CURRENT_DATE, FALSE, v_follower.id_reader);
        INSERT INTO new_answer_notification (id, id_answer)
        VALUES (currval('notification_id_seq'), NEW.id);
    END LOOP;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE TRIGGER trg_notify_new_answer
AFTER INSERT ON answer
FOR EACH ROW
EXECUTE FUNCTION fn_notify_new_answer();

-- TRIGGER04: Notify content author on new vote
CREATE OR REPLACE FUNCTION fn_notify_new_vote()
RETURNS TRIGGER AS
$$
DECLARE
    v_content_author_id INT;
BEGIN
    SELECT id_author INTO v_content_author_id FROM content WHERE id = NEW.id_content;
    IF v_content_author_id <> NEW.id_voter THEN
        INSERT INTO notification (date, is_read, id_reader)
        VALUES (CURRENT_DATE, FALSE, v_content_author_id);
        INSERT INTO new_vote_notification (id, id_vote)
        VALUES (currval('notification_id_seq'), NEW.id);
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_notify_new_vote
AFTER INSERT ON vote
FOR EACH ROW
EXECUTE FUNCTION fn_notify_new_vote();

-- TRIGGER05: Notify reader on new badge
CREATE OR REPLACE FUNCTION fn_notify_new_badge()
RETURNS TRIGGER AS
$$
BEGIN
    INSERT INTO notification (date, is_read, id_reader)
    VALUES (CURRENT_DATE, FALSE, NEW.id_reader);
    INSERT INTO new_badge_notification (id, id_badge)
    VALUES (currval('notification_id_seq'), NEW.id_badge);
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_notify_new_badge
AFTER INSERT ON reader_badge
FOR EACH ROW
EXECUTE FUNCTION fn_notify_new_badge();

-- ==========================================================
-- TRIGGER06: Maintain content_owner.owned_content_count automatically
-- ==========================================================
CREATE OR REPLACE FUNCTION fn_update_owned_content_count()
RETURNS TRIGGER AS
$$
BEGIN
    IF (TG_OP = 'INSERT') THEN
        INSERT INTO content_owner (id_reader, owned_content_count, score)
        VALUES (NEW.id_author, 1, 0)
        ON CONFLICT (id_reader)
        DO UPDATE SET owned_content_count = content_owner.owned_content_count + 1;
    ELSIF (TG_OP = 'DELETE') THEN
        UPDATE content_owner
        SET owned_content_count = owned_content_count - 1
        WHERE id_reader = OLD.id_author;
        DELETE FROM content_owner WHERE owned_content_count <= 0;
    END IF;
    RETURN COALESCE(NEW, OLD);
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_update_owned_content_count
AFTER INSERT OR DELETE ON content
FOR EACH ROW
EXECUTE FUNCTION fn_update_owned_content_count();

-- ==========================================================
-- TRIGGER07: Remove moderator/admin roles when reader is deleted or banned
-- ==========================================================
CREATE OR REPLACE FUNCTION fn_cleanup_roles_on_reader_change()
RETURNS TRIGGER AS
$$
BEGIN
    IF TG_OP = 'DELETE' 
       OR (TG_OP = 'UPDATE' AND NEW.is_banned = TRUE AND OLD.is_banned = FALSE) THEN
        DELETE FROM moderator WHERE id_reader = OLD.id;
        DELETE FROM administrator WHERE id_reader = OLD.id;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_cleanup_roles_on_reader_change
AFTER UPDATE OR DELETE ON reader
FOR EACH ROW
EXECUTE FUNCTION fn_cleanup_roles_on_reader_change();

-- ==========================================================
-- TRIGGER08: Auto-update content.last_edited_date on content changes
-- ==========================================================
CREATE OR REPLACE FUNCTION fn_auto_update_last_edited_date()
RETURNS TRIGGER AS
$$
BEGIN
    IF NEW.content_body IS DISTINCT FROM OLD.content_body THEN
        NEW.last_edited_date := CURRENT_DATE;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_auto_update_last_edited_date
BEFORE UPDATE ON content
FOR EACH ROW
EXECUTE FUNCTION fn_auto_update_last_edited_date();

-- ==========================================================
-- TRIGGER09: Clean up follower references when questions or tags are deleted
-- ==========================================================
CREATE OR REPLACE FUNCTION fn_cleanup_follows()
RETURNS TRIGGER AS
$$
BEGIN
    IF TG_TABLE_NAME = 'question' THEN
        DELETE FROM reader_question_follow WHERE id_question = OLD.id;
    ELSIF TG_TABLE_NAME = 'tag' THEN
        DELETE FROM reader_tag_follow WHERE id_tag = OLD.id;
    END IF;
    RETURN OLD;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_cleanup_question_follows
AFTER DELETE ON question
FOR EACH ROW
EXECUTE FUNCTION fn_cleanup_follows();

CREATE TRIGGER trg_cleanup_tag_follows
AFTER DELETE ON tag
FOR EACH ROW
EXECUTE FUNCTION fn_cleanup_follows();

-- ==========================================================
-- TRIGGER10: Clean up follower references when questions or tags are deleted
-- ==========================================================
CREATE OR REPLACE FUNCTION fn_adjust_score_on_content_delete()
RETURNS TRIGGER AS
$$
DECLARE
    v_score_change INT := 0;
BEGIN
    SELECT COALESCE(vote_count, 0) INTO v_score_change FROM question WHERE id = OLD.id;
    IF v_score_change IS NULL THEN
        SELECT COALESCE(vote_count, 0) INTO v_score_change FROM answer WHERE id = OLD.id;
    END IF;
    IF v_score_change <> 0 THEN
        UPDATE content_owner
        SET score = score - v_score_change
        WHERE id_reader = OLD.id_author;
    END IF;
    RETURN OLD;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_adjust_score_on_content_delete
AFTER DELETE ON content
FOR EACH ROW
EXECUTE FUNCTION fn_adjust_score_on_content_delete();