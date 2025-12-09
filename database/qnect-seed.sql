--
-- Schema selection
--
-- This script can be executed directly in psql/pgAdmin, or from PHP/Laravel.
-- It reads the session setting `app.schema` to decide which schema to target.
--  * If `app.schema` is set (e.g. in Laravel with DB::statement('SET app.schema TO ?')),
--    that schema will be used.
--  * If not set, it falls back to the default schema name "thingy".
--

--
-- Schema (re)creation
-- The DO block is needed because identifiers (schema names) cannot be parameterized.
--
DO $do$
DECLARE
  s text := COALESCE(current_setting('app.schema', true), 'qnect');
BEGIN
  -- identifiers require dynamic SQL
  EXECUTE format('DROP SCHEMA IF EXISTS %I CASCADE', s);
  EXECUTE format('CREATE SCHEMA IF NOT EXISTS %I', s);

  -- set search_path for the rest of the script
  PERFORM set_config('search_path', format('%I, public', s), false);
END
$do$ LANGUAGE plpgsql;

-- ==========================================================
-- DATABASE CLEANUP
-- ==========================================================

DROP TABLE IF EXISTS content_owner,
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
oauthapi CASCADE;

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
    password TEXT,
    profile_picture TEXT,
    registration_date DATE NOT NULL CHECK (
        registration_date <= CURRENT_DATE
    ),
    is_banned BOOLEAN NOT NULL DEFAULT FALSE,
    id_oauth TEXT,
    remember_token TEXT
);

-- R03: content
CREATE TABLE content (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    creation_date DATE NOT NULL CHECK (creation_date <= CURRENT_DATE),
    last_edited_date DATE NOT NULL CHECK (
        last_edited_date <= CURRENT_DATE
        AND last_edited_date >= creation_date
    ),
    content_body TEXT NOT NULL,
    is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    id_author BIGINT NOT NULL REFERENCES reader (id),
    id_last_editor BIGINT NOT NULL REFERENCES reader (id)
);

-- R04: question
CREATE TABLE question (
    id BIGINT PRIMARY KEY REFERENCES content (id),
    title TEXT NOT NULL
);

-- R05: answer
CREATE TABLE answer (
    id BIGINT PRIMARY KEY REFERENCES content (id),
    id_question BIGINT NOT NULL REFERENCES question (id)
);

-- R06: comment
CREATE TABLE comment (
    id BIGINT PRIMARY KEY REFERENCES content (id),
    parent_comment_id BIGINT REFERENCES comment (id),
    parent_answer_id BIGINT REFERENCES answer (id),
    CHECK (
        (
            parent_comment_id IS NOT NULL
            AND parent_answer_id IS NULL
        )
        OR (
            parent_comment_id IS NULL
            AND parent_answer_id IS NOT NULL
        )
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
    id_voter BIGINT NOT NULL REFERENCES reader (id),
    id_content BIGINT NOT NULL REFERENCES content (id)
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
    id_reader BIGINT NOT NULL REFERENCES reader (id),
    id_badge BIGINT NOT NULL REFERENCES badge (id),
    PRIMARY KEY (id_reader, id_badge)
);

-- R11: notification
CREATE TABLE notification (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    date DATE NOT NULL CHECK (date <= CURRENT_DATE),
    is_read BOOLEAN NOT NULL,
    id_reader BIGINT NOT NULL REFERENCES reader (id)
);

-- R12: new_answer_notification
CREATE TABLE new_answer_notification (
    id BIGINT PRIMARY KEY REFERENCES notification (id),
    id_answer BIGINT NOT NULL REFERENCES answer (id)
);

-- R13: new_vote_notification
CREATE TABLE new_vote_notification (
    id BIGINT PRIMARY KEY REFERENCES notification (id),
    id_vote BIGINT NOT NULL REFERENCES vote (id)
);

-- R14: new_badge_notification
CREATE TABLE new_badge_notification (
    id BIGINT PRIMARY KEY REFERENCES notification (id),
    id_badge BIGINT NOT NULL REFERENCES badge (id)
);

-- R15: moderator
CREATE TABLE moderator (
    id_reader BIGINT PRIMARY KEY REFERENCES reader (id),
    moderator_since DATE NOT NULL CHECK (
        moderator_since <= CURRENT_DATE
    )
);

-- R16: administrator
CREATE TABLE administrator (
    id_reader BIGINT PRIMARY KEY REFERENCES reader (id),
    admin_since DATE NOT NULL CHECK (admin_since <= CURRENT_DATE)
);

-- R17: reader_question_follow
CREATE TABLE reader_question_follow (
    id_reader BIGINT NOT NULL REFERENCES reader (id),
    id_question BIGINT NOT NULL REFERENCES question (id),
    PRIMARY KEY (id_reader, id_question)
);

-- R18: reader_tag_follow
CREATE TABLE reader_tag_follow (
    id_reader BIGINT NOT NULL REFERENCES reader (id),
    id_tag BIGINT NOT NULL REFERENCES tag (id),
    PRIMARY KEY (id_reader, id_tag)
);

-- R19: content_tag
CREATE TABLE content_tag (
    id_content BIGINT NOT NULL REFERENCES content (id),
    id_tag BIGINT NOT NULL REFERENCES tag (id),
    PRIMARY KEY (id_content, id_tag)
);

-- R20: admin_manage_reader
CREATE TABLE admin_manage_reader (
    id_admin BIGINT NOT NULL REFERENCES administrator (id_reader),
    id_reader BIGINT NOT NULL REFERENCES reader (id),
    action_type ActionType NOT NULL,
    action_date DATE NOT NULL CHECK (action_date <= CURRENT_DATE),
    notes TEXT,
    PRIMARY KEY (
        id_admin,
        id_reader,
        action_date
    )
);

-- R21: admin_manage_tag
CREATE TABLE admin_manage_tag (
    id_admin BIGINT NOT NULL REFERENCES administrator (id_reader),
    id_tag BIGINT NOT NULL REFERENCES tag (id),
    action_type ActionType NOT NULL,
    action_date DATE NOT NULL CHECK (action_date <= CURRENT_DATE),
    PRIMARY KEY (id_admin, id_tag, action_date)
);

-- R22: accepted_answer
CREATE TABLE accepted_answer (
    question_id BIGINT PRIMARY KEY REFERENCES question (id),
    answer_id BIGINT UNIQUE REFERENCES answer (id)
);

-- R23: profile_view
CREATE TABLE profile_view (
    viewer_id BIGINT NOT NULL REFERENCES reader (id),
    viewed_id BIGINT NOT NULL REFERENCES reader (id),
    view_date DATE NOT NULL,
    PRIMARY KEY (
        viewer_id,
        viewed_id,
        view_date
    )
);

-- R24: admin_create_moderator
CREATE TABLE admin_create_moderator (
    id_admin BIGINT NOT NULL REFERENCES administrator (id_reader),
    id_moderator BIGINT NOT NULL REFERENCES moderator (id_reader),
    creation_date DATE NOT NULL CHECK (creation_date <= CURRENT_DATE),
    notes TEXT,
    PRIMARY KEY (id_admin, id_moderator)
);

-- R25: admin_create_admin
CREATE TABLE admin_create_admin (
    id_admin BIGINT NOT NULL REFERENCES administrator (id_reader),
    id_new_admin BIGINT NOT NULL REFERENCES administrator (id_reader),
    creation_date DATE NOT NULL CHECK (creation_date <= CURRENT_DATE),
    notes TEXT,
    PRIMARY KEY (id_admin, id_new_admin)
);

-- ==========================================================
-- INDEXES
-- ==========================================================

--IDX01
CREATE INDEX idx_answer_question ON answer (id_question);

--IDX02-A
CREATE INDEX idx_comment_parent_comment ON comment (parent_comment_id);

--IDX02-B
CREATE INDEX idx_comment_parent_answer ON comment (parent_answer_id);

--IDX03
CREATE INDEX idx_content_tag_tag ON content_tag (id_tag);

--IDX04
ALTER TABLE question
ADD COLUMN IF NOT EXISTS document_tsv tsvector;

CREATE OR REPLACE FUNCTION fn_update_question_tsv()
RETURNS trigger AS $$
DECLARE
    v_content_body TEXT;
BEGIN
    SELECT content_body INTO v_content_body
    FROM content
    WHERE id = NEW.id;

    NEW.document_tsv :=
        setweight(to_tsvector('english', COALESCE(NEW.title, '')), 'A') ||
        setweight(to_tsvector('english', COALESCE(v_content_body, '')), 'B');

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_update_question_tsv
BEFORE INSERT OR UPDATE ON question
FOR EACH ROW
EXECUTE FUNCTION fn_update_question_tsv();

CREATE OR REPLACE FUNCTION fn_refresh_question_tsv_from_content()
RETURNS trigger AS $$
BEGIN
    IF EXISTS (SELECT 1 FROM question WHERE id = NEW.id) THEN
        UPDATE question
        SET document_tsv =
            setweight(to_tsvector('english', title), 'A') ||
            setweight(to_tsvector('english', NEW.content_body), 'B')
        WHERE id = NEW.id;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_refresh_question_tsv_from_content ON content;

CREATE TRIGGER trg_refresh_question_tsv_from_content
AFTER UPDATE OF content_body ON content
FOR EACH ROW
EXECUTE FUNCTION fn_refresh_question_tsv_from_content();

CREATE INDEX IF NOT EXISTS idx_question_document_tsv ON question USING GIN (document_tsv);

-- ==========================================================
-- TRIGGERS
-- ==========================================================

-- TRIGGER02: Validate accepted answer
CREATE OR REPLACE FUNCTION fn_check_accepted_answer()
RETURNS TRIGGER AS
$$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM answer
        WHERE id = NEW.answer_id
          AND id_question = NEW.question_id
    ) THEN
        RAISE EXCEPTION
            'Accepted answer (ID: %) does not belong to question (ID: %)',
            NEW.answer_id, NEW.question_id;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_check_accepted_answer
BEFORE INSERT OR UPDATE ON accepted_answer
FOR EACH ROW
EXECUTE FUNCTION fn_check_accepted_answer();

-- TRIGGER03: Notify users on new answer
CREATE OR REPLACE FUNCTION fn_notify_new_answer()
RETURNS TRIGGER AS
$$
DECLARE
    v_question_author_id BIGINT;
    v_answer_author_id BIGINT;
    v_follower RECORD;
    v_notification_id BIGINT;
BEGIN
    SELECT c.id_author INTO v_question_author_id
    FROM question q
    JOIN content c ON q.id = c.id
    WHERE q.id = NEW.id_question;

    SELECT id_author INTO v_answer_author_id
    FROM content
    WHERE id = NEW.id;

    IF v_question_author_id IS NOT NULL AND v_question_author_id <> v_answer_author_id THEN
        INSERT INTO notification(date, is_read, id_reader)
        VALUES (CURRENT_DATE, FALSE, v_question_author_id)
        RETURNING id INTO v_notification_id;

        INSERT INTO new_answer_notification(id, id_answer)
        VALUES (v_notification_id, NEW.id);
    END IF;

    FOR v_follower IN
        SELECT id_reader FROM reader_question_follow
        WHERE id_question = NEW.id_question
          AND id_reader <> v_answer_author_id
    LOOP
        INSERT INTO notification(date, is_read, id_reader)
        VALUES (CURRENT_DATE, FALSE, v_follower.id_reader)
        RETURNING id INTO v_notification_id;

        INSERT INTO new_answer_notification(id, id_answer)
        VALUES (v_notification_id, NEW.id);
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
    v_content_author_id BIGINT;
    v_notification_id BIGINT;
BEGIN
    SELECT id_author INTO v_content_author_id
    FROM content
    WHERE id = NEW.id_content;

    IF v_content_author_id IS NOT NULL AND v_content_author_id <> NEW.id_voter THEN
        INSERT INTO notification (date, is_read, id_reader)
        VALUES (CURRENT_DATE, FALSE, v_content_author_id)
        RETURNING id INTO v_notification_id;

        INSERT INTO new_vote_notification (id, id_vote)
        VALUES (v_notification_id, NEW.id);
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
DECLARE
    v_notification_id BIGINT;
BEGIN
    INSERT INTO notification (date, is_read, id_reader)
    VALUES (CURRENT_DATE, FALSE, NEW.id_reader)
    RETURNING id INTO v_notification_id;
    INSERT INTO new_badge_notification (id, id_badge)
    VALUES (v_notification_id, NEW.id_badge);
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_notify_new_badge
AFTER INSERT ON reader_badge
FOR EACH ROW
EXECUTE FUNCTION fn_notify_new_badge();

-- TRIGGER07: Remove moderator/admin roles when reader is deleted or banned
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

-- TRIGGER08: Auto-update content.last_edited_date on content changes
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

-- TRIGGER09: Clean up follower references when questions or tags are deleted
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



BEGIN;

-- Readers (special + 500 users)
INSERT INTO
    reader (
        id,
        username,
        email,
        password,
        profile_picture,
        registration_date,
        is_banned,
        id_oauth
    ) OVERRIDING SYSTEM VALUE
VALUES (
        1,
        'deleted',
        'deleted@example.com',
        '',
        NULL,
        '0001-01-01',
        FALSE,
        NULL
    ),
    (
        2,
        'paul1',
        'paul1@example.com',
        '$2y$12$KMYfMJVw8868ru/RfuPgCOVydB3VE/Om0l7E9g.Evsx1puuecmLvm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        3,
        'tom2',
        'tom2@example.com',
        '$2y$12$foc6KJv6yHhMuFehMu3OXegayExVvoFRDbmjQnGhftXffxTiozc26',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        4,
        'tom3',
        'tom3@example.com',
        '$2y$12$JDjO1MI.FHvwxzGvJ17X1.dXZ9TG.edS7gHLY6Gv.Bpf.oKg5RmXC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        5,
        'sara4',
        'sara4@example.com',
        '$2y$12$mTQpPw5e.hP8/Z1ZqAkE4u1Dx21o114nOgRIeNZpkTVL/.SV7vXZy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        6,
        'tom5',
        'tom5@example.com',
        '$2y$12$PlzRd2bX5bm2AAynWuieJOzaKGs9CbZVI5z1BpmfMft2Z1b1LePBG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        7,
        'bob6',
        'bob6@example.com',
        '$2y$12$X0ZY4gWOopsEqGcZsAoi/u6Ru9N2VDg0v9WU6.ZK.I7rDmzvIE1zC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        8,
        'nina7',
        'nina7@example.com',
        '$2y$12$qsgoC3u.epaN88askK.Cguc.gD6JrMJiUWgD/VKgk0pAXHzUDn8fa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        9,
        'alice8',
        'alice8@example.com',
        '$2y$12$nQjvDZTuH8c63tj77v.qk.Php50BtRc2/762SGvOwrQE5DIkf3ABu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        10,
        'steve9',
        'steve9@example.com',
        '$2y$12$1OPRLI4tU/0YPni7Juykj.JWlHvWzaNIrS2riDYX2N0AxXonI233q',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        11,
        'john10',
        'john10@example.com',
        '$2y$12$.eNReKj9WqqetSI5P9xXieIZfrVS9jB.6bkU6X7XKjHRI6UKL1uoi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        12,
        'mike11',
        'mike11@example.com',
        '$2y$12$vaPD4jHBDKjrzetPPBNlBOdIuaGP1ETKC4jpwxFABPorj0L.lPXIu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        13,
        'nina12',
        'nina12@example.com',
        '$2y$12$noYxpDHPFQ7qo2/jtZGp/uAGX6ltDklQ51w.ItvgHJzmbbOqvFXqq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        14,
        'lucy13',
        'lucy13@example.com',
        '$2y$12$QJ0DBiUdSdYWaLgQede62.F.wcvtbSfdihR/ElMGPR7LwbNyBk0va',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        15,
        'mary14',
        'mary14@example.com',
        '$2y$12$irl6vo3.qpEXqtE2IjC1KusO193eyFogiKZF.4Sm4l.Su2xB4CaxO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        16,
        'mike15',
        'mike15@example.com',
        '$2y$12$S52c8u0gajLe/ykQQp/R7.4EBAnZAYYCUTlh330SBidqHHPPJg17W',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        17,
        'sara16',
        'sara16@example.com',
        '$2y$12$gRGhc9PXgGXXX/vvbWk6IOnU8y9vk6y.Hug3ptuJe1svJqKXiRDUa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        18,
        'tom17',
        'tom17@example.com',
        '$2y$12$Ycg7oj196fVJSCy55.D0/.fxU1toG7txUre/jaEe2zFaZ.lXFrDr2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        19,
        'linda18',
        'linda18@example.com',
        '$2y$12$c0yVuKA29W8PQvCpq8epZePAhTlwHJx0okXRYNiDaDM.bW7W4d6EW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        20,
        'linda19',
        'linda19@example.com',
        '$2y$12$DpE5u.oapmRRuwVLoydpvOGHYgJ.ICUdxFsIZC4HkIlYBOneX5R9y',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        21,
        'john20',
        'john20@example.com',
        '$2y$12$ez7lBfentHf67x9CjE80oOrPlba.WZhWGPAqQ9CijAcWKCy2KQL4i',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        22,
        'tom21',
        'tom21@example.com',
        '$2y$12$zQoDmN51z4Da1Tr1TJKUfO5Y7ABDTT1F27wzZcsfBCLfBNbb4MVQi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        23,
        'jane22',
        'jane22@example.com',
        '$2y$12$qYxbjeZG/xWIOrGTznzLq.NRp4uoVkV.cvfSpIfS1.XICenvKu4fO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        24,
        'mary23',
        'mary23@example.com',
        '$2y$12$G4zMNzDUqxMLJNml93Mc3OqrzBkkSKdcAZwXvGfe5q0SMDNtYke2i',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        25,
        'linda24',
        'linda24@example.com',
        '$2y$12$ifuUzU7sEtdVLfyBfEt2.uGk3UQtXE75q2ax2VW6v7GksmzlQlmc2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        26,
        'steve25',
        'steve25@example.com',
        '$2y$12$3v5QBRc1z09ZsuuLTqAR8u7D676nWYbTt29CTip44Un8vEo.T1xWu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        27,
        'lucy26',
        'lucy26@example.com',
        '$2y$12$NTiMmFr68Y/Oq.hetwZQPugAR40waiVxCWd3UthqHnix9d3rKWSHG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        28,
        'linda27',
        'linda27@example.com',
        '$2y$12$DM0nE8gBS8SlmexCI9Cwre/bZezEz2jhcboe0vBd5PAo3o.LYZYAi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        29,
        'paul28',
        'paul28@example.com',
        '$2y$12$xnswzNHKByo/05oZRAXuVOQm4VfQw3nVDH.NCYtVxrx2HhTRcWYEC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        30,
        'jane29',
        'jane29@example.com',
        '$2y$12$Y6drb4wU3tIFogyBK7mv2uZi1Yr/CBLkuCxeh4VZB.ICo0RMcT1HK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        31,
        'bob30',
        'bob30@example.com',
        '$2y$12$8Io4grSpWNDxM6qSepR2UuFRj26XGulbtt5h.lThCLZITY4sQo0pe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        32,
        'mike31',
        'mike31@example.com',
        '$2y$12$Hih5pm4Ud/48BqibxSBd6OOQj02OzvCxdvFRmIgtPblPMnpyNGjQK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        33,
        'nina32',
        'nina32@example.com',
        '$2y$12$.WVZzhtKduYqxBt6UB7m7.M.xOcTa.OD/lqhKy4gplQ5L0vYSwe2W',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        34,
        'linda33',
        'linda33@example.com',
        '$2y$12$T52NwcITh3Y3ZJA3RkYiEuQJwmjTbe9ckSNSqpxKyEQoXSZUpXVEi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        35,
        'nina34',
        'nina34@example.com',
        '$2y$12$2YE.N7qgPEzjYaP.rY.JWOEspxQaBcI/SnCUZZEPO07clq1slFRmu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        36,
        'alice35',
        'alice35@example.com',
        '$2y$12$AlqsIOVhedcy1ala3GNTsuTy4zaq.ScnlA2EodZnVRPrwWlZJB.gm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        37,
        'bob36',
        'bob36@example.com',
        '$2y$12$WOhJW2C6s4lbKkER9eVHHe5Koq01JX84NhwC2HcWdiH5biCJ.YIiS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        38,
        'jane37',
        'jane37@example.com',
        '$2y$12$jL.saO0T67qc6TlHl8Uxouo9hMHxka50rpCugiayZqbFBzB09TTQG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        39,
        'tom38',
        'tom38@example.com',
        '$2y$12$Y2a8zcg3hsstpjSxiyzWXO9WNk72dmaE.5gbHqIBX9PpvLhAT3zMi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        40,
        'john39',
        'john39@example.com',
        '$2y$12$yHApl30KxqVKPswx2nvoZeaL/GKmFrkXA6xQuzVJ7Hgjky0tqTVOu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        41,
        'david40',
        'david40@example.com',
        '$2y$12$ZaGLaIRecHHa5oPT2E2jsOR6uW8aoCeR/ttXfhWyDVTumy5ExqanG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        42,
        'mike41',
        'mike41@example.com',
        '$2y$12$hJxXo3YVBDCco4QR.zfssuuXZsIMxPv8FsoJ7rsGX6HpmNOjot/Zy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        43,
        'jane42',
        'jane42@example.com',
        '$2y$12$0esLjO4jYaH5FESZITNu2uz5qGhfdplGo3xfwtXNIInEQ8TkfAQIy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        44,
        'mike43',
        'mike43@example.com',
        '$2y$12$o9BuViDapbM5DJ6iTGtgveAtC5UC0CmCOpsnX69B3rUT2ow3GSn7S',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        45,
        'alice44',
        'alice44@example.com',
        '$2y$12$N1qHopWaodQy/ZA63R5ozeouJPCWylGRTntkA9l5yHfjR94EarCni',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        46,
        'lucy45',
        'lucy45@example.com',
        '$2y$12$T54rtj2KftXmwES5fSGk4.iFjHVPQR4LAT.qQOyV31Wsztb54Om/2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        47,
        'lucy46',
        'lucy46@example.com',
        '$2y$12$qUFz.TS1M6IT4IyttriVFe1BhuT4VlzKu4fZzZiApmptr7uCWPsu.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        48,
        'paul47',
        'paul47@example.com',
        '$2y$12$F9oQFUX.j84gq8jSRlmT5./..CyPYYE320NxUHEo4eb100PMlIORO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        49,
        'mary48',
        'mary48@example.com',
        '$2y$12$eVzS07O78r/knNV44E6FeuXx75NvQQrzqqvTqIp/oma3Nzzxn8TUG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        50,
        'paul49',
        'paul49@example.com',
        '$2y$12$QMbG2/04ExmQ60o6usVPFeTwkVsnAZIeM0qVSEUe9FiUqdVXNhwo2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        51,
        'alex50',
        'alex50@example.com',
        '$2y$12$R93NE6KgxiTeVQhjdvgd6e44Up7FsQe4/CW4qyJOi7G8bgMZ6SkGC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        52,
        'alice51',
        'alice51@example.com',
        '$2y$12$9ir2t6dIqO7ohjLyQoaz4uM4ba.uYmG8ed9BQ6.5GArrh0NBZC.FO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        53,
        'sara52',
        'sara52@example.com',
        '$2y$12$kEDSDX5yh18JjTAo4EJYU.MolOr0Nc6Mk7z3p3OBYSorV78qmaTDe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        54,
        'alice53',
        'alice53@example.com',
        '$2y$12$23yEaodF9ZK2CiDsNZQ7fe4C/izJwDBYHuKDkc6JkisavDhpoFtAW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        55,
        'alex54',
        'alex54@example.com',
        '$2y$12$Nfmx9RFGIxwYR.kPih3uG.41YLSRyI/pjuoyY65MN3N/ZHUQEZAUu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        56,
        'john55',
        'john55@example.com',
        '$2y$12$be/yZYuI6deVq1KmpHUdnu7/E8MchBcDY1glhZxGrzk.A7lQoGeri',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        57,
        'paul56',
        'paul56@example.com',
        '$2y$12$Uv8.981te/vatSQCVsWSu.aExOt0YYeCP/TzIngFKaC3WtJOd7MvG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        58,
        'john57',
        'john57@example.com',
        '$2y$12$6r.ltiQgOEjyjSOgImHGA.86ElagQstV.Q8E0KtIzsoBiI4JkGhWq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        59,
        'mary58',
        'mary58@example.com',
        '$2y$12$XTXJM3fzVJ3Gfi3fiufKNuyQZAltx6rWx5GoauHwNzN56XE/d1EU6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        60,
        'john59',
        'john59@example.com',
        '$2y$12$zeDS9KVGAZZXMRsFF85K2uWUwpzueC177kqxr9Bb/Fxm1VFnNTTkW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        61,
        'lucy60',
        'lucy60@example.com',
        '$2y$12$RhLlcXj.63wrQBXSQfkoE.lonyhpn.U4tN/1PJApXKL0TEQoIG3su',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        62,
        'nina61',
        'nina61@example.com',
        '$2y$12$UjnsYUcTyZoRjEQk8ZwdfeiuEDqTExUKBeMS9k7MrtFQYC5K574ZO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        63,
        'steve62',
        'steve62@example.com',
        '$2y$12$BhghRnHsWUXyILNjud0mHeNzQD8STC1gAFn8hNbs2/CwE4HHtKmG6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        64,
        'lucy63',
        'lucy63@example.com',
        '$2y$12$ax0ny//w/FdgXyrch0LnQe0r22/Ov.Hv.2OKO9ts3WryxJRJIeZga',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        65,
        'steve64',
        'steve64@example.com',
        '$2y$12$aPgXDws0.4n5vXUTLuHe.eMNZvk49XGB5tohLUuWcBEswUom4Jf0O',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        66,
        'alice65',
        'alice65@example.com',
        '$2y$12$M6gc4ZURIMVO99NgK1rFoOG0K7DHDBcJiGx4ZJVNHJjXLHCllVWaS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        67,
        'sara66',
        'sara66@example.com',
        '$2y$12$XqL2AtCYGhFnov7jdDzpxeK.wcYWPmoIayKLSIhbdPI16ayAl9usO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        68,
        'linda67',
        'linda67@example.com',
        '$2y$12$w9ZaaTDG6MQbmBQeKhNvjuaeK7yXCpS1LGlJ4OcHULeziOqFhW0GS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        69,
        'john68',
        'john68@example.com',
        '$2y$12$dQ6go9eKQ/27VLTELr8SfOu7iNBkywNSRE.BQ6FZSagYIGX6LxvQe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        70,
        'mary69',
        'mary69@example.com',
        '$2y$12$L44ETWOqNL0rTv34eQjr2.Pk0Al2ZM.s7zNDAkbolxT56MXXXp0UC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        71,
        'paul70',
        'paul70@example.com',
        '$2y$12$Woe2tYCDonitfjP3a/7J3ecYKmTN7ToB9oyw7MkDWMoPD69Dpdq2q',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        72,
        'linda71',
        'linda71@example.com',
        '$2y$12$DlN2cQ8PqGEHUm3oAsKmneFr6I2V61WUeL1AhHMkrDCySYwgm75OC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        73,
        'nina72',
        'nina72@example.com',
        '$2y$12$Cyq22z1pJCj4mOgijKeNYunU8eAzlQaUdrIMbwK.TEPf4Hq/p/3lG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        74,
        'lucy73',
        'lucy73@example.com',
        '$2y$12$E/WLe3rCyaY8qh2asDdfpe2NvCfem8nc57JeDskLy8xX02sctzWR6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        75,
        'alex74',
        'alex74@example.com',
        '$2y$12$eNsJj8DYzyT6I6aXul6QPujnfMBGUDByfBxjhWJ1RH7oLXQZ6gUSq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        76,
        'jane75',
        'jane75@example.com',
        '$2y$12$9oVQJOWRELliXP4ykBXVYuk3BQXCeZmj7B9a6bPPCc6zzpDd3v1SW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        77,
        'paul76',
        'paul76@example.com',
        '$2y$12$TsboRwS.fNMQtZATxr9Dse5GGGn6yOALm5SaWKhCKCDU/K7lanmOq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        78,
        'bob77',
        'bob77@example.com',
        '$2y$12$r99SDV9fN9QlEAXtCT8FV.8WOkIwLW1Ub6lIMqVyCAOiP37uVEPvm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        79,
        'john78',
        'john78@example.com',
        '$2y$12$WfNKBaYirkyYdgpkZTNRWeLW/fojoOQQze89BMAUe3t8cSWXApm2C',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        80,
        'alex79',
        'alex79@example.com',
        '$2y$12$0k8uGtjh.uwtK2yDfLtIzuldCaA1elFTL.wG9xBopawkakDRt0Gh2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        81,
        'steve80',
        'steve80@example.com',
        '$2y$12$Fk74huXAMy1rT1jsoLC4XeU73TKXzoUtx7Fv8r3.nzbAbA.enRvbG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        82,
        'mary81',
        'mary81@example.com',
        '$2y$12$rNGKXSHTge43gFJE0Q3G3uMQ9cSDFaZs/21wU/19KcF9Xg.i5QENu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        83,
        'mary82',
        'mary82@example.com',
        '$2y$12$V6h.eckHjMH5SLKQMxGnlOxI5GEiQsWW3nexC12kPjZ2xNiD/S87.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        84,
        'alex83',
        'alex83@example.com',
        '$2y$12$ob1fwEEEW/7dfbCY6oeRmu8754IL.bFK3FPpMC6UmiDxvBdXXtAoi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        85,
        'nina84',
        'nina84@example.com',
        '$2y$12$0Vxfv5pHOiYQbmQMaaG2buYKnjcAioXbEh/RkzZhPR49dY25KDQPe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        86,
        'tom85',
        'tom85@example.com',
        '$2y$12$YyoLOdozHu92gvFv22jKuedSMEytR4oIwmZHMz//g83JzyLvYQhyi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        87,
        'david86',
        'david86@example.com',
        '$2y$12$fsPd1b/Y9cg57wxrqmnueuh7COTHy88OzTsfTlKR9VSi36hqdDnxK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        88,
        'nina87',
        'nina87@example.com',
        '$2y$12$UkXE5PREkgnHO.R3lSp1gOaKtsFE6h4zsOgITfmw6bYbr/weEpkpm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        89,
        'linda88',
        'linda88@example.com',
        '$2y$12$GLMZt.kUErm03jVj9W6Vj.MaeMsZVp0cD3qGWZTL6XnhRfRsVNRZS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        90,
        'mary89',
        'mary89@example.com',
        '$2y$12$DRLbpHR8T8H7vEnz9NqV3uD.n8HZ2OarkdpfYCSg8S1P81s4qg9CW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        91,
        'paul90',
        'paul90@example.com',
        '$2y$12$j/CarTZgw9dT5G1e2HG2C.V4CQ9fIv3Ooyix/BVdxMVFQPjYFliA2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        92,
        'mike91',
        'mike91@example.com',
        '$2y$12$sZMBIJuT86I.RRLmJy7Wge5YNaL84/gAuoCDMPeNo0Qi7gw4sJA2y',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        93,
        'bob92',
        'bob92@example.com',
        '$2y$12$ie5GoI3l7Uv.LwU0KvVnIeVwk8pzlorga2mDZjaIB82fP/whCdeWO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        94,
        'paul93',
        'paul93@example.com',
        '$2y$12$BcV/Uy/3KhgR1hbLbTOtaeiX.jl8umhqzcYzJCFfszhfP7.FbD//6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        95,
        'mary94',
        'mary94@example.com',
        '$2y$12$s2Bf/4.4j0uapKaGq8Wxq.Rxc.lvFCiTLFUIqy9u0VUt.NWduHxzy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        96,
        'john95',
        'john95@example.com',
        '$2y$12$HtR1n10KXNirRxxmCNDhcuzOu0lU55JAXstOUt6I/kCyIJVkK.i5y',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        97,
        'tom96',
        'tom96@example.com',
        '$2y$12$6a3NBwzXehoKyaNNLtyUqeGsNtSBGWB7KREQPziIAZpGuavl10iLK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        98,
        'david97',
        'david97@example.com',
        '$2y$12$S5nRXHjvpcQnam3Y6frsMOVQ0uw.RLcva/qkECnIA/RVIEl.sUHBW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        99,
        'tom98',
        'tom98@example.com',
        '$2y$12$2XPzDHFDMxXt5Ns1Y.awRuThE7EEpbuyH3daO9rnkOYE4xczQaKQS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        100,
        'tom99',
        'tom99@example.com',
        '$2y$12$fK9AJ4jGtiLIhn.jSE3ZqODEk/BDsYjYKLQiixybSARU7wjbI6xay',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        101,
        'alex100',
        'alex100@example.com',
        '$2y$12$ru1Eytn1EQ6d0RgGgLJueuMj28zjq0X5IDX3IkiSWNgft98xv3x/K',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        102,
        'david101',
        'david101@example.com',
        '$2y$12$m3SDbMBCOCT7HFpKCphXI./XfHitbRvncnf7NOVNAj9rC.ni4h6VW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        103,
        'alex102',
        'alex102@example.com',
        '$2y$12$PzQazCui9XmD880Lh.qVauHt/4CdGUvixrAdDg3vgZU0JyB.QzQiq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        104,
        'david103',
        'david103@example.com',
        '$2y$12$d/npHainLh1.yJ6IUknPw.YTj3si5Y.OaNYE3/xpR/xcHG9FgKLMC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        105,
        'alex104',
        'alex104@example.com',
        '$2y$12$hFg0T78aNKg/IEFQNjwQ8O9YZ45TJtvW2w5O2QT9gWFP6CVgqkRAm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        106,
        'linda105',
        'linda105@example.com',
        '$2y$12$/644J3W.o3wB46EkZiwmA.2o9PDFWfaEGLxamCPlmJnKoOEWM0uBa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        107,
        'mike106',
        'mike106@example.com',
        '$2y$12$4B/A2KCg/GajPhqXDmUZwu3WeOijhiGIVUNp.lmEINPbgSQbcImvW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        108,
        'linda107',
        'linda107@example.com',
        '$2y$12$R7.pSwSly6CkeO01Q9h9Vu6R9iu4gIBD8aGwmfQO64pppqexZ/j.u',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        109,
        'alice108',
        'alice108@example.com',
        '$2y$12$tpdHnl4cv1jq99GVODM2neIGQrSA35KWANaW4H7HJuYRHngbn/Zmq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        110,
        'alice109',
        'alice109@example.com',
        '$2y$12$8X9xlltskQC4Yrt/xH1ZaOpoTZMWoLZZKc2Cz1f8iMzvdMOjR8QRe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        111,
        'tom110',
        'tom110@example.com',
        '$2y$12$qggJZs3WUahIm0n1AUQ2iuy9.gH/UJiU7XGBPDs8CsxmJrRDGjf5e',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        112,
        'bob111',
        'bob111@example.com',
        '$2y$12$ac004qQK3BkOT8um8jUqsuIQDWiycCOfxeTQcK5I8Tq..Dlbd.lUW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        113,
        'bob112',
        'bob112@example.com',
        '$2y$12$HrAMZaIxeDHlHyKgFKS2J.owIa1IDQxqzp53jYDBeYXsuhwxmXxGm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        114,
        'mary113',
        'mary113@example.com',
        '$2y$12$hdmisMrUJE7wzGqBVecf8O1LUk7vYPYHOVUXTqYFWL0k0OUrqY8Uy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        115,
        'nina114',
        'nina114@example.com',
        '$2y$12$wB8xoR4PGHfSgteeoKupKuyX.3w.6EyxOC8TPRloJjvVzIoe/N406',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        116,
        'alice115',
        'alice115@example.com',
        '$2y$12$Jw7jEFx4QbdZWhAHeTrl8eH5Oi8CvYDf8lGtfm/UmHgGi1jqqc36i',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        117,
        'mike116',
        'mike116@example.com',
        '$2y$12$rCRlfTDsR/tgQtjEB4AWi.M0/j2INNBsOzqJ9mz3a.KovqbKJOFIq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        118,
        'paul117',
        'paul117@example.com',
        '$2y$12$xA1vN0JILNZyPBdev8edWuT5.07WdQNNeFxBt6J7VtbTZNsSX7EYW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        119,
        'paul118',
        'paul118@example.com',
        '$2y$12$YfFiGiGEY7l8xMdu6bWWBu4BkNaUx.I22yU21ov.TAaHe9ObbA4J6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        120,
        'tom119',
        'tom119@example.com',
        '$2y$12$Lx0WokUXNzBAA2RZQXOIaOd.qkBhycaBXMuqjzgMgVI8FNgjGm2Ru',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        121,
        'john120',
        'john120@example.com',
        '$2y$12$eg4kpxh2G6TNv9whc1jdHOS4swP/g6yJ6rD/SZrwNtAP614pdwEom',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        122,
        'john121',
        'john121@example.com',
        '$2y$12$7Bbg7OUw5a0F7x4Y8vMACO0DTAtj4P6kMkNMkeGiFeulONH.zjS4W',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        123,
        'alice122',
        'alice122@example.com',
        '$2y$12$6UFtHo53IpEjnyCd39safufcoY8FtkVBc/NJCnTgcAyFyVkH/srti',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        124,
        'steve123',
        'steve123@example.com',
        '$2y$12$ooyQtdEq.UGPNXc9hrOfoO1JCg/Lh.CRW1GXrOsDgGcRBygk9aAyW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        125,
        'tom124',
        'tom124@example.com',
        '$2y$12$6k2YRT1bw5QOIkugRoaNAOKTbr4q.23vjIkqw43vZbCZM9J875UHG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        126,
        'linda125',
        'linda125@example.com',
        '$2y$12$sMQh7Iaidw9KNCek9WYtd.TTYYen8PmSPCkalwkHCJYSSPcUz7b3i',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        127,
        'sara126',
        'sara126@example.com',
        '$2y$12$WFWZ5EqnsZKvBJj9JAhheuQ.wF8an87kqiOEEsitaQjav/L4TqBX6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        128,
        'jane127',
        'jane127@example.com',
        '$2y$12$.dIf6RgolDgOjzjYMwIlU.MAAuWwNW8.XguQNNOGSAttd310yPt7S',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        129,
        'alice128',
        'alice128@example.com',
        '$2y$12$vYR5OFTQ9BfR9rmfWdZCt./ZzTkIeyVu2GEViuigSw.bKeEsjKn/O',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        130,
        'tom129',
        'tom129@example.com',
        '$2y$12$Z.xIBnlzoZOa/wD9u1rZGewErUjaxb6M9Diogei3RTy4t4jpau.s6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        131,
        'alice130',
        'alice130@example.com',
        '$2y$12$ga.JIKoO5cswhyWHwYO4s.lP7GSSjro9VKaRSsbvVWDTWbuMyQzTe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        132,
        'john131',
        'john131@example.com',
        '$2y$12$NaEmINUcZ6uRsigB1YPbtefKZpHP3p14cJHU1Gjb25uJ8ac14m.aC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        133,
        'paul132',
        'paul132@example.com',
        '$2y$12$DuHaQzgO86Dht8bh0CEa3OnveC05eeiXoFgTwpD9Q7xFFaJ1pqvUG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        134,
        'david133',
        'david133@example.com',
        '$2y$12$JMMDf8Ul8i4VyLL/He6vqOjCnvksoq4sjP9QTgPNtVdya97IuyW6G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        135,
        'nina134',
        'nina134@example.com',
        '$2y$12$cW3s7E.SzMnv7fSfVSex2.xLSBxv79deXBl7/.yTEiwzopGSVYi/S',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        136,
        'jane135',
        'jane135@example.com',
        '$2y$12$H8oHZDRueYnMMnskdBiSt.SbBQaDHPfuV1APaSMLW8lEQhniAEa1a',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        137,
        'paul136',
        'paul136@example.com',
        '$2y$12$M99TPDv5p11mKYRJJsFnq.zyhcUIi5yG5m6KX5X3JtjZeJP8bKWS6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        138,
        'alex137',
        'alex137@example.com',
        '$2y$12$jiNjiYIb38f1.nnOyPb6du5/L8RP86SiCCWWcUvhO7TFrp7rgZ3xO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        139,
        'mike138',
        'mike138@example.com',
        '$2y$12$nwdAQrr3LNUgAgYiNRBnyOxPocEamTW32KPNUiJ2D9iXTaI4jEI4.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        140,
        'mary139',
        'mary139@example.com',
        '$2y$12$XKwcuuwcNZKrIqrvlkkQyeUOHEv1fg.1vnniZGPlR5CtJetKrhv56',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        141,
        'john140',
        'john140@example.com',
        '$2y$12$jdCGxz6IrwaiYc7wZDPI2eyf.zHxG8Uqh/1WFu2dmeYW9deR5jy0u',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        142,
        'jane141',
        'jane141@example.com',
        '$2y$12$qTu2j1sxoZbGhWqwO26yce4ZC8ECJYHnsvZKIgNUQR26HHCgP89kW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        143,
        'tom142',
        'tom142@example.com',
        '$2y$12$N6X7P6eLx6h2STIiNA4qPuxvmiICVKXB..1WFH/coEh3LL6KW6jZ2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        144,
        'sara143',
        'sara143@example.com',
        '$2y$12$ukQ3UPIpiwp3TraTo/2NKeFWh70Is2qeHQOVjLTiBMxVk46X1Eg3G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        145,
        'steve144',
        'steve144@example.com',
        '$2y$12$Ih.6nwX/PDpsDzYUdmnLI.pfcA.JtBlDMoBn16SC63wbJ3laKMiDy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        146,
        'jane145',
        'jane145@example.com',
        '$2y$12$CL1OO3K8izrqpYaD8Q1FgeaWPSX5NOFRA9hunfmTK7AsMuivBIq0O',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        147,
        'mary146',
        'mary146@example.com',
        '$2y$12$eQzKmLOLiUJMcWA2uzab0e9xm8YHobvuSGAnL7VvCm40JTZCpY9S.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        148,
        'nina147',
        'nina147@example.com',
        '$2y$12$VjU2Rfam7Sq4OtgxwGtu4ObnWY6XKDylWEpXcE/NhZi9WatafKuWO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        149,
        'sara148',
        'sara148@example.com',
        '$2y$12$XkNiS.w3lhPYrc7ptq/9JOomBxSH2a9QgvFA8fklfUgpEz9e/18i2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        150,
        'bob149',
        'bob149@example.com',
        '$2y$12$TPuenoqUaTQGgcpT.NFLf./gwSZ4E5W9jmiv0TU89cD1rTVBBTRZ2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        151,
        'bob150',
        'bob150@example.com',
        '$2y$12$oJz6U8Z9Rja1YS6TPE0MkegPYOs0KZXvY5V7w3SLh4B3YF6wstmUG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        152,
        'tom151',
        'tom151@example.com',
        '$2y$12$NDPIhYYvcteSG9T7qOmYM.sw8QGEvA6V.ectCZp2C.NMG3SDzVlcy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        153,
        'mike152',
        'mike152@example.com',
        '$2y$12$ydtnoW3NBdB5TbjCsKG8bewQIJFbx8AltXMi8i3aag6RqBgRdo6oq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        154,
        'bob153',
        'bob153@example.com',
        '$2y$12$3Bl50R.du0dfqoxNdSWPQePwXkl5L/FUEYLuaNZzCGXKJVd.tDDgi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        155,
        'mary154',
        'mary154@example.com',
        '$2y$12$sVvec9P0pXCoX1yPQjvRMeNjcDyteRIhp/ag7TKao.vElelSakT12',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        156,
        'paul155',
        'paul155@example.com',
        '$2y$12$IsnAIAWKhFSmYucOqP2tOu8yQbUUbtvsL/P7iuHXktglkD.WlkEre',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        157,
        'david156',
        'david156@example.com',
        '$2y$12$KJTMFW2Vwy6/95a0Vv0fF.oiLYrpNIuOeKS9onq4N4FcNflDpDKFS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        158,
        'john157',
        'john157@example.com',
        '$2y$12$.rrbzCNRLMQT2iJIGs4SXOzWjq8wpRa0ygkUGqIjS/5gFehoNKnvq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        159,
        'alice158',
        'alice158@example.com',
        '$2y$12$WmApFPtpXsGkyk2TkSNQQuc5V0NrLUUvQnrllnlN0joMCVM3Bylju',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        160,
        'nina159',
        'nina159@example.com',
        '$2y$12$dEOCWqwusQjECBGIe2ZWz.Ejftl2NySwCGWLN3NKfhqKs4Tq3itbq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        161,
        'nina160',
        'nina160@example.com',
        '$2y$12$iWkcO0xRryFLtwmBttvpBOr13Gz4O7ZoUgV4YKPQFVXVPX0NnlbJ.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        162,
        'lucy161',
        'lucy161@example.com',
        '$2y$12$.rrh0GQmklFLi8VxCUB1wON71F6xuMwjFYLx9dcUcfFymMJO70PES',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        163,
        'alice162',
        'alice162@example.com',
        '$2y$12$rwG0TRsPiU2xwNuG0i.rouSJIgZpk8C0a/c7llfTobC.RRaB3ErHq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        164,
        'steve163',
        'steve163@example.com',
        '$2y$12$knVEfJeTkcyETjSiDMIZHezppokOpSrtFMkDjWv5RuNf6adwo2UNq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        165,
        'david164',
        'david164@example.com',
        '$2y$12$INsx3WSTNEkfm52P1TpCHOeIY2ySNeS46lgLkasqu.qHoz35xQVQO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        166,
        'alice165',
        'alice165@example.com',
        '$2y$12$zktGlGE670vPyNKajuWpfu6NDqmmUk/S9zQE6sTuuyrNdRAi5myuW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        167,
        'alex166',
        'alex166@example.com',
        '$2y$12$b/piwb8sWU80BNGT8vCHlO/fXlp1fv/xUzOnjJN0Dc3anibYSOfcq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        168,
        'mary167',
        'mary167@example.com',
        '$2y$12$dVx3XScxEffJ4YoT0UhQ2uJaVjcIVcY7KgyYqwnFEvaFiClBDkDoa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        169,
        'tom168',
        'tom168@example.com',
        '$2y$12$TTIa1Hv8Zi13kMQiL21zA.AfwMmpu.pQt.V32pYm6E4ErN.IkIaUu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        170,
        'jane169',
        'jane169@example.com',
        '$2y$12$u8Ux33GvcGs/Gkn8L4BMMeemwWahL1BDZW/JCNhj9Yx9lmXEvI3ni',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        171,
        'nina170',
        'nina170@example.com',
        '$2y$12$Wjy5tLWynykuDOgEj/6PheUs4ZFGTqgGinZgK32gMV68T4j0bTLDW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        172,
        'paul171',
        'paul171@example.com',
        '$2y$12$xvyEnvFTXvSlZoUoVBwi1OtmafOlt.dk51pimM0VW91pJfQuE4BMi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        173,
        'paul172',
        'paul172@example.com',
        '$2y$12$SsG1Aiwugp8FTRda0SrhqeDArEO7GbBuJn5O6j9NW8Ei3LDJ2ez36',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        174,
        'alex173',
        'alex173@example.com',
        '$2y$12$BRlcogojZ0G6ppUtv2rHseMj53CmvJ2A7/RKCzgdL4U0u7XL1fCkO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        175,
        'nina174',
        'nina174@example.com',
        '$2y$12$urSbp.I6MfXSHQ4Y3RI.UOSbui9NG.B5KPdUpR2Ro8YAyIpQLJa62',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        176,
        'mike175',
        'mike175@example.com',
        '$2y$12$ySzBcUoyWmxVMGIczh2mveQUlpPXif8qddDhIhgeaBhtTeyBVRsDy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        177,
        'nina176',
        'nina176@example.com',
        '$2y$12$/L/HQ.hwlov3eadPpFsjTeYNayAbW8P3IiLeg4LLFgZfj36Ou6Icm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        178,
        'john177',
        'john177@example.com',
        '$2y$12$Xbt7j1rK563mt.sL7gt1JeAlUtEkFLzY3UkCBdNPQrv6wfkQRSecO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        179,
        'alex178',
        'alex178@example.com',
        '$2y$12$vope6VC0zyEOCYUQ7uLBnOkMBhMQdDbDvfF5CVo.2n0TRuuJ/dJ8.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        180,
        'david179',
        'david179@example.com',
        '$2y$12$pRmzetOU23Q4coFfkV6r6.bPjmkAvK9u7.v.2eGR1cSlMRBN3Ws4e',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        181,
        'lucy180',
        'lucy180@example.com',
        '$2y$12$4CpYACmFWbkst44NEoJQ.uRdyw6GNE3IU3za7ipmc797r1aaaEK3K',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        182,
        'paul181',
        'paul181@example.com',
        '$2y$12$Rxzrw4VRBS91VJKU5fP2.eF/TtBFaeAr0SKeNnI3j/Ao0BeBUKvre',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        183,
        'nina182',
        'nina182@example.com',
        '$2y$12$Cbbk09A4tKA6G69nYMPx1.lBc6O/QwmB9TMQvdPmz/MOzqXq43nY.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        184,
        'jane183',
        'jane183@example.com',
        '$2y$12$Jl9/DKT6pnI5o8snQS65EOIjuh.E1ZZSjM2ENMuYQOapOJQ89nDDW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        185,
        'alice184',
        'alice184@example.com',
        '$2y$12$0K1r.uHQiSheafWKJVnRZeuQqRD5kX6UK0UuOn6Gi7.dtigX4rOAa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        186,
        'david185',
        'david185@example.com',
        '$2y$12$FrtL6z8HXNMIcLUuh/2oVOa2qEo1GkXClydEmusR6GzgdAX7.18WG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        187,
        'lucy186',
        'lucy186@example.com',
        '$2y$12$mTtUpp9VRJcFgu8NTRUkpuWN5D//7JsYJ502Z8ykl8gudal0XpeIq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        188,
        'alice187',
        'alice187@example.com',
        '$2y$12$xoOKd8xUrHxlflUlfxUH2u5aDCiYNVHv11.cB7N5DstdHIj91BPa6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        189,
        'nina188',
        'nina188@example.com',
        '$2y$12$ii8gW.EJCe6Gq7OCQ464y.kc3cD5APCvjF6YM366gr/sNaPil2nom',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        190,
        'jane189',
        'jane189@example.com',
        '$2y$12$r43TfD1KfnJO9bkHvlztUuY79N8mmeh0JuWvRa1d8L2Q5KxgAZTbq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        191,
        'tom190',
        'tom190@example.com',
        '$2y$12$jPgmvAuMzzAOp4Tya3LBB.s6ktk5yiOxfm.DI90iG4lBGHDxmX7zW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        192,
        'paul191',
        'paul191@example.com',
        '$2y$12$1xtl5O/ZiwS5wr5tzD6J1eL7R1JCH9FsCHLPytCJiBq.DVWTrm2Mi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        193,
        'david192',
        'david192@example.com',
        '$2y$12$wWtArSHc9IGsZx8iA.WnL.2IzH/ArCdwoC8xheI3yuyVeRLi5vXEW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        194,
        'linda193',
        'linda193@example.com',
        '$2y$12$xMmuUu/DA5U8zuYwb2idJuYC1roy1KfYbefOqjbksq/EqCeMijlYC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        195,
        'john194',
        'john194@example.com',
        '$2y$12$1TVr/Vmezw56jDL43VBWz.g0KQvsy2mVVXZXB2zFtusbEeQLqjmUe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        196,
        'paul195',
        'paul195@example.com',
        '$2y$12$B1akxASBlAXcuAgM3TK.8O5SiDL2AGf0QM9W1wQVXTw/9fut.1IKu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        197,
        'alice196',
        'alice196@example.com',
        '$2y$12$ID3P469sKLK0J25JHFQCYuVAk24hEbq/SaK9PK6p9ndQFtDpd1ln.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        198,
        'alex197',
        'alex197@example.com',
        '$2y$12$DHMyAIx3ganc6H.xRCeGAOTNPrAqUItqL3s558a1Vx0bO/hJFFe8S',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        199,
        'bob198',
        'bob198@example.com',
        '$2y$12$YiTF0s1vab428qE0P9itF.WINuqZ3vF4owat8OYAp1PUKCAebi0m2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        200,
        'lucy199',
        'lucy199@example.com',
        '$2y$12$gzA0NsNKx3XmSTu67ycP3ui5lq9T8fZE/kirwatz8evWmXFa1OWmS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        201,
        'sara200',
        'sara200@example.com',
        '$2y$12$2pXg/st44kBEvUd650CMouBtXxTc6jqai04FswsfJ5FLtov1OtwS2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        202,
        'sara201',
        'sara201@example.com',
        '$2y$12$02g3WMvs8CNnLmudTo3oIOGFqxg7kMc9Jhan6hxOhj4T3/ezqYR7.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        203,
        'jane202',
        'jane202@example.com',
        '$2y$12$BO5Yk9ni3zj/KZpne5.bXee9lyf0PrAxYgPudOeKFvV4u/9EBJGqm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        204,
        'nina203',
        'nina203@example.com',
        '$2y$12$vF64bH.i0hbcYWdWXB9jsOCcVH6P4ahWCEgm/lb0jxKN63ONicXk6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        205,
        'jane204',
        'jane204@example.com',
        '$2y$12$upaJmZidYNhZQD81od7.ZezT2Hp3us9eMffdD8UhRC0idEQVmhzKK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        206,
        'linda205',
        'linda205@example.com',
        '$2y$12$uWJiYVs3UXu7j0qtsQLfE.bXfSVsrpGbMc.6llt0CSi.LNwSuMaCa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        207,
        'tom206',
        'tom206@example.com',
        '$2y$12$3hDirafFqyzvlESnO42G3OpsCU1rfqatOTKTnG36GILjx4h9GWjBu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        208,
        'alex207',
        'alex207@example.com',
        '$2y$12$2yDn47x3MMYFvqt92mmUvOMdncCXMOJkiHZKFrA7KVcbTm8UoOMXu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        209,
        'nina208',
        'nina208@example.com',
        '$2y$12$F7Oz5bZcjOfx.5Jk.B859O2R917UQGHb2gsd4uV2jPZ6AQlxk6K4.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        210,
        'mary209',
        'mary209@example.com',
        '$2y$12$rWRn9LWhrXhUhKVjZVC9zO10w3bdUAuO2FrHHQwlJjN8wlTn.mxwW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        211,
        'sara210',
        'sara210@example.com',
        '$2y$12$.f492XnIQh8sYNOJVhPUSuAuupUygJTfswM7mORo/rbaBzDTVnvbe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        212,
        'jane211',
        'jane211@example.com',
        '$2y$12$ibZIMYuPVPgQ36hpfQErb.qCVHE.v.DhNHlTFfNcmrV/K0gRQUc3G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        213,
        'paul212',
        'paul212@example.com',
        '$2y$12$suJiJBPNz1ZzOCdKOehBAelStb2LN.eyWzqfRCRpynRZ13dhaFed6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        214,
        'lucy213',
        'lucy213@example.com',
        '$2y$12$h0AiHi00eRPNrkrGYd3J8.bwtNHA7FXqubJCVMS4QJHUS2I67ExTG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        215,
        'bob214',
        'bob214@example.com',
        '$2y$12$R5P82Syk6kGCV0xfn/0HUusobCpDf38oBmgFMqW1XbQuMfBKxA0um',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        216,
        'mary215',
        'mary215@example.com',
        '$2y$12$a0gHeiZ0CSxNTnTE0lmi/u6kxSsQ7pf3JQciyeW3OjOgwsldtpkf6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        217,
        'sara216',
        'sara216@example.com',
        '$2y$12$6E6lJ2EY1IfGaN2lTaPBLOcoVWuRlUB.v6FJhQV4.bmE9j7PVD.ca',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        218,
        'tom217',
        'tom217@example.com',
        '$2y$12$mQqLxA2bi8E3JSCrX5r8l.sKLWd87YFox8VYuBN2voP1VGiu.YSb6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        219,
        'linda218',
        'linda218@example.com',
        '$2y$12$RxrPM2Lrgbwb8x.cn6McbufZDLeU2I9HgSyFgN79xt2z..gbhyV2K',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        220,
        'lucy219',
        'lucy219@example.com',
        '$2y$12$J8pYVW4zTwQ5kn80rPEULu8dHOQZoT7KR7Zc2BkRzbWSPHrEpEc96',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        221,
        'linda220',
        'linda220@example.com',
        '$2y$12$KVlcP8j4i9WHzN1XXtwbBubHp2EAn8gEdqmJVuHvqVGVvdkMHnpei',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        222,
        'john221',
        'john221@example.com',
        '$2y$12$M5/6GDeI.BlLlyV5lttCzOze..SzhBg/lGGjF0DT14KTFhXLanJyS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        223,
        'paul222',
        'paul222@example.com',
        '$2y$12$KnoELE0SkptsfaggYoCdU.FMUHOhgDlALYg6P2m.RHRNfe/GKYJIK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        224,
        'john223',
        'john223@example.com',
        '$2y$12$FeFCbtlcTA9SZm54uLLjUepy91dsQAAaNECafUbn3lOcmUZijPDVG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        225,
        'mary224',
        'mary224@example.com',
        '$2y$12$1.R3CREtW3S3aw7GJMquUei5oMHuvFbWQSQCmegAAfRx2qOfM280S',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        226,
        'lucy225',
        'lucy225@example.com',
        '$2y$12$DTv5rex60KPtW1NTQvXTsOjHc.EfrNdzmbVcl9cGZBSdGYRYhXoW6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        227,
        'nina226',
        'nina226@example.com',
        '$2y$12$oPeHLHBmAU.cxxeoClqx/ut1YBkrMTp.d2gibB2arzcoWezNSNLcS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        228,
        'steve227',
        'steve227@example.com',
        '$2y$12$PE7fw9Xqer5hDwCMH34yOu0OEgiOqGCanUmL9VDRkTtMHlVCipK1a',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        229,
        'david228',
        'david228@example.com',
        '$2y$12$QB0uMQ0uHs9ljq5Af7dMduAnyL5e4rjjDx0nn9/ArFs/j0JWqqdz.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        230,
        'steve229',
        'steve229@example.com',
        '$2y$12$m8gcQIoBDD2TqexfScZ.VOXqNQmMKPKwn8WQfUBdGJbPvjuaSyWR2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        231,
        'alice230',
        'alice230@example.com',
        '$2y$12$QcA5mW/15b3tytepEAVvJebsrBVj3vPvmT.bwSO.Tldm9atWuafKC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        232,
        'mary231',
        'mary231@example.com',
        '$2y$12$ZB5YDhUaovxDBqdSZ3UjK.BtDYHAiASLhfn/kaJF9DGpQiTY.6li2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        233,
        'bob232',
        'bob232@example.com',
        '$2y$12$kORxwGN0/nlCtbnX6bRfz.OPYO3aMAYxNoZd9wDlwJ0y9ry76rp0G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        234,
        'sara233',
        'sara233@example.com',
        '$2y$12$4z47T1ahW1hTZL/1lvIdnefRiUIZJ2IIxUDgeyIaWgtzXfIClF5IG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        235,
        'david234',
        'david234@example.com',
        '$2y$12$WUED70BRpv5xTz5auyKReu8jL8k2WaXVbihS8GOXuBdnyWlWv7EI6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        236,
        'alex235',
        'alex235@example.com',
        '$2y$12$EnCggK05phcMtn/o.Rohv.i.FSwdg8ry2K9d05MuDEyQyUJhxXZDG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        237,
        'nina236',
        'nina236@example.com',
        '$2y$12$DLBa7B.j26ivetAlwtSI9ucqcHlpW1H2YU.MWM5lw1FTl4PPWwVxW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        238,
        'steve237',
        'steve237@example.com',
        '$2y$12$wCX/EXo3ZpMIVlINyZGn3uzaNWaJI.o8H3hKcM9RrF2VuURrXx/2S',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        239,
        'linda238',
        'linda238@example.com',
        '$2y$12$TD8EBGXrEYPos22EbSNnZOKYe1WsD3Gnl3qdw7plE3ZxtyKneLofy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        240,
        'john239',
        'john239@example.com',
        '$2y$12$zDjBdshoFaSNMqIEdsiL8e8pUzI7ABWxSggBFg6IgDGmvuOqFEj1W',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        241,
        'sara240',
        'sara240@example.com',
        '$2y$12$sDTOyozilvsjkPGI6UEXDuR4tPQExH2P6bp4KmxpLjb/gY2c7xZme',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        242,
        'nina241',
        'nina241@example.com',
        '$2y$12$RY31PzOljNiyVwfL.CLP3OIenbYAF2QvkhhANndU5eFHGVIzctJp.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        243,
        'bob242',
        'bob242@example.com',
        '$2y$12$zF/pAiHF6nHcXFAQiWqNF.lkIb6jCSHooplAsGPGSiD4APdgRV0pG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        244,
        'alice243',
        'alice243@example.com',
        '$2y$12$7HijC5dkFbwTgEF1apL74uA0mjiLPNyUZc.5zU8eCuc6tKB0RP6EK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        245,
        'linda244',
        'linda244@example.com',
        '$2y$12$CHNsyCf5zfsu1zG4eildnuPpVu7KIYlIIdWjquJTlY0toEibTr6Ha',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        246,
        'steve245',
        'steve245@example.com',
        '$2y$12$e1rbVY1M7aSl8mKIhJzvKOQL5EdH.mlLphjdPngMtdFlfVyCIHghK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        247,
        'mary246',
        'mary246@example.com',
        '$2y$12$WCHmLOAc2EYVpiy7ThVaY.VjJgmo8WH.dBCLSq6elz08hngIQ8Lf6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        248,
        'linda247',
        'linda247@example.com',
        '$2y$12$7VJegCoC8Wgw2xvxYXpG3ORHycaKVnsOqq5QF68PsBWv5v44q/e.O',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        249,
        'bob248',
        'bob248@example.com',
        '$2y$12$x4QyuYbhuLQXm7KCELpwieUDiyuiNngjyS0c4fD29rsPAgjEz4U6y',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        250,
        'sara249',
        'sara249@example.com',
        '$2y$12$pXUewoAFXMNHnPe8NbESs.Nhk4PNkrpqDGGoC2Uqrn8O/3zDEDRLm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        251,
        'steve250',
        'steve250@example.com',
        '$2y$12$LF4LzMIA8LpbdKIEyI.DR.zTdbu7RN4.qMDfZTeJp4FgNeqsKVB8a',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        252,
        'linda251',
        'linda251@example.com',
        '$2y$12$7FTmkih2/EzVSxZ9jijX4OiZd2wkov9Tvk8b0NfYvshGwJwEICL8a',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        253,
        'linda252',
        'linda252@example.com',
        '$2y$12$JKdr7dk5uIeW7tdKW5HZB.HuqSnuLisusx.k16bl8bueONCmHsqoC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        254,
        'alice253',
        'alice253@example.com',
        '$2y$12$mbAXjbgtFKUOlPtlkXkJT.RnxFj0mBD6p8MvzgBUKVXB2tlhzofTu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        255,
        'david254',
        'david254@example.com',
        '$2y$12$aDd44IRhUrGBSt6akh14ie8.pj9b3dGHIDtw2HB5C9ndm3JXlxpwi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        256,
        'bob255',
        'bob255@example.com',
        '$2y$12$Nlt9IIsk0rEGfVHkr7jHfu6x3ypsARdsZ.jfYeEUsQjjApwh/0W1u',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        257,
        'bob256',
        'bob256@example.com',
        '$2y$12$kc26TjgtLns3dLCZsZmqnOWKh6yyT6AEOJY2m1JzsSfcjlfqJlqEq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        258,
        'alice257',
        'alice257@example.com',
        '$2y$12$3r0hlMBcKxZl.gwMRZutuet1UfntxbXiBT037aezmodkOWUPGTydC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        259,
        'david258',
        'david258@example.com',
        '$2y$12$lyV9j3BIaalcGft.zjtES.NTJl88mdNZaeGWUDBraf2yNQmFsOaKG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        260,
        'nina259',
        'nina259@example.com',
        '$2y$12$F262C812Om7dubV5fbNugOaKsysPOE0T11/P8L0cshHVbKMocEh0.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        261,
        'sara260',
        'sara260@example.com',
        '$2y$12$pIUEy3AAZUX4WbI3xVohJuAfHGG6abc/hHvosptSfQQsiY49LIehm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        262,
        'tom261',
        'tom261@example.com',
        '$2y$12$ubxfwPUQX5.zwcnCEQtcU.zE2qjmdAV9QCrDRY3PgJ4embczbACgi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        263,
        'alice262',
        'alice262@example.com',
        '$2y$12$vXpDsk7deE7x9BG7srIcQO.6SRMaetRHHUoja3Xrm9E6X1jElAyh2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        264,
        'tom263',
        'tom263@example.com',
        '$2y$12$4BQV8qCbefxbCncQTPTqJOEOOgdagwP3/t7/VTP8u2fy.azdxf8nO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        265,
        'lucy264',
        'lucy264@example.com',
        '$2y$12$J1F1QykVgy8reAeRD4hnhOkfK.NHUaOb17Th1foSkXaG6s2Xyp4dy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        266,
        'alice265',
        'alice265@example.com',
        '$2y$12$0s0Q3jwwh164FXgIX8VJp.heMepSqBp/MS.Uo6ZPyq5J.n0E1B/u.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        267,
        'steve266',
        'steve266@example.com',
        '$2y$12$1HcWd.i11vZzQ8Sz4lLJueZ0C8T56n6BaBoCCmQ5hK3vxyUrXQqQ.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        268,
        'mike267',
        'mike267@example.com',
        '$2y$12$5nBvT62imYJRVVO1IgZT6u6ki7mnJI1f37Cv2qMx0dLTvJOv5.k2y',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        269,
        'nina268',
        'nina268@example.com',
        '$2y$12$QKFwUddC/nh8fjadC3.pw.Hy2wyACCwOT6MNUFyVfemAz/ECQ9n1m',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        270,
        'alex269',
        'alex269@example.com',
        '$2y$12$0VWQRt9kScPrgbzp0YrAZOwHDMtrKVGLgyXoTJiw0GoyL1PmAejqa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        271,
        'mike270',
        'mike270@example.com',
        '$2y$12$W237fpXkcsJ.xSQOlsGed.yPTyG2Ehfrce.GScaJnYJ9g1afxmP1C',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        272,
        'linda271',
        'linda271@example.com',
        '$2y$12$iypdM/RNK3soBnsn0HsIPuvFXv6uYvV6ol6Y.FzLqX.UdrarrTt0q',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        273,
        'alex272',
        'alex272@example.com',
        '$2y$12$Pb847nEcHxFz8FByxhU/JeFQ048rTDQnsXCtmsLNN6ep4mkRE/ZHK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        274,
        'steve273',
        'steve273@example.com',
        '$2y$12$G6X4jXUPID6O7t7GlBcdaecQqNtRczC.TYeZ7xkKcRd050O79eL4S',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        275,
        'steve274',
        'steve274@example.com',
        '$2y$12$.8uGbSdUq0C6IbqOwzvbduBCkOfsi0GhD/48aZ9nb1l/g79X/wcX6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        276,
        'tom275',
        'tom275@example.com',
        '$2y$12$5udmQlPtsyvFCIJ9J351QekohM9yE8JI4SryMFqZiIBGRUYhkxRVS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        277,
        'bob276',
        'bob276@example.com',
        '$2y$12$FcNpZeBySGZ1vNOFrTgLDuZRakQQw3DwkVMMSKmH3O5sr3kX8jTJK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        278,
        'jane277',
        'jane277@example.com',
        '$2y$12$uKoZxpwSsE3ZRqiG6WpfkOSFjB4H0FsKtvsiwqIoN/r9LA9rI1Id2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        279,
        'sara278',
        'sara278@example.com',
        '$2y$12$sHnJeIUQ.yeVOa58hDwQuesPqtUa2vXAY6Gaes3ypNmfavPRVhpf.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        280,
        'john279',
        'john279@example.com',
        '$2y$12$Qs3CXqxKGPgTRfhBOdbbWenVNtfWN0e8oNiLz6ymsoW4TU45Xqsf.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        281,
        'alex280',
        'alex280@example.com',
        '$2y$12$vluyyjTV6mgfZHqKzKQZ3Ot.PREewFuKugF2GZTxTpTWlNMmM6DEi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        282,
        'alice281',
        'alice281@example.com',
        '$2y$12$ghHTOy4bfd5bIoy6uf.joO8NKYaHeRcqOlMM8tNw/gOl3dN2X6QCG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        283,
        'paul282',
        'paul282@example.com',
        '$2y$12$BPN9qhMtE4JAnhhGamf9iOQ1vY5.kVYdFy7ixiFR/pyzsM6Ufe.v6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        284,
        'steve283',
        'steve283@example.com',
        '$2y$12$jYNR2CliWEYJMJJC31Upb./MH8XrL/U7PjrX23uQt/X7q/FwnaTVy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        285,
        'paul284',
        'paul284@example.com',
        '$2y$12$5I/UPjbIJ30BqxBKNSPhWu3rEv0t4mWUli.3W.8r3r6uL13NlTJ7C',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        286,
        'steve285',
        'steve285@example.com',
        '$2y$12$q2panFzofiSnfL.p/MHODeU1RW65ojRSq/D50kMt03jzbXka4ZkTu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        287,
        'steve286',
        'steve286@example.com',
        '$2y$12$1EqCKFdsTKkB0V7lA20XOuTXUbeR5qw.8kalCuxra2G1axkl8JSaa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        288,
        'mary287',
        'mary287@example.com',
        '$2y$12$EV4AgurE23592/eSBe24aebIysY9cWtPxZCUJjx9i7ERlDhy7XbLm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        289,
        'alice288',
        'alice288@example.com',
        '$2y$12$e/HC3Kf9uYdxfA/MxYom3eXtlHQ40v555FQbOZftRXJcy4D30P8v.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        290,
        'jane289',
        'jane289@example.com',
        '$2y$12$RE2XpphaL9x4NCkedmPLHeZ77ofD7e0WyZCa.KOxmEVlp4hFhRwYy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        291,
        'steve290',
        'steve290@example.com',
        '$2y$12$ThZ1s2WoaAZIPvNB22uAXOSlS.5csk4g/iLeoTnpDW0DlNj.eZgeG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        292,
        'nina291',
        'nina291@example.com',
        '$2y$12$By7.hu/Mqk6ggD/1LBRr5eT7GVFaWzBSj11BrDdl68HHnj1xOGLUC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        293,
        'paul292',
        'paul292@example.com',
        '$2y$12$vr.869OXH6xvQMjoCVeBFeCbG4.uQOD54BdE9r4OdHM8uvfiTdM2G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        294,
        'nina293',
        'nina293@example.com',
        '$2y$12$7QScYlbR570vwEKn66D54O/C5/DpqwgvKd3JrYhmRn/5vrb6H9ROK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        295,
        'steve294',
        'steve294@example.com',
        '$2y$12$z4aaM96eFiW/THSjc63xRujG.Y520fmu.F1y/vTVLgNBRsI/v1cGe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        296,
        'paul295',
        'paul295@example.com',
        '$2y$12$8vZJ7I3p.XYpEUds7ep1fuOlOPtQhePO62SM68yGpfHbphkgm.UvS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        297,
        'paul296',
        'paul296@example.com',
        '$2y$12$53c2Ga94RJDyrnkFBtxyp.CHPaTTJPV0aZqwFpOXzckvbnX2wsvie',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        298,
        'alex297',
        'alex297@example.com',
        '$2y$12$j/tajTiESUHvsznQQIOql.NCOZKtE9Ly4jmXls6fQ7A4S1vZhGOLO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        299,
        'paul298',
        'paul298@example.com',
        '$2y$12$kDJgTfO7LBAEXnd9SpVLhuNvzofXU8EwV3mh2ElmbuSvmqub/FhCG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        300,
        'john299',
        'john299@example.com',
        '$2y$12$2rlUNgTlnTrsVwdXUYEG.u51EyALdGw.1pDS1jcKOTHOwmseCLh4y',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        301,
        'nina300',
        'nina300@example.com',
        '$2y$12$TIYoEURH/fE1URM7OAFJBOHs1k36u9YxRSP0nlsz1nARcuskyia4G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        302,
        'david301',
        'david301@example.com',
        '$2y$12$MzrraJFC642fx1JSxHxsnumfh1TCG4TD4b7UtGBvnTl/6DwOFYVg.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        303,
        'alice302',
        'alice302@example.com',
        '$2y$12$3NdwhbeMxD8A.hB9RS8goO69x64vR8gIkCSHGhPmh9E2F8bafiWx2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        304,
        'bob303',
        'bob303@example.com',
        '$2y$12$0TIs40.xal71qslid9iQ2.ONd4q21fnw3BMYFMeXeHBNFcJ74E5D.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        305,
        'mike304',
        'mike304@example.com',
        '$2y$12$VzPwdJ5M8OVtwK45/eicGOJvipZhrkcBD.CFisGBYuwOdNiBDrqPu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        306,
        'lucy305',
        'lucy305@example.com',
        '$2y$12$TVydBpGwZKKVnvwwIoBOLeknmra/zoi158CIE2/DkVV6boZX97fOi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        307,
        'lucy306',
        'lucy306@example.com',
        '$2y$12$HPLop/v/UYF79ClVilWW5uGvShwUsKblthACffv5mCJYcBCrDDh6m',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        308,
        'bob307',
        'bob307@example.com',
        '$2y$12$kkm7tgmtNIZ8g78YxLCYp.wGdAnDMyW5Bi270cYomY/INs8Asytqu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        309,
        'mary308',
        'mary308@example.com',
        '$2y$12$nAOLgjxuM.zfFZpGz2Fkqu7JOf5EWMI31Qu6/VUfgE8mO6eY1CKke',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        310,
        'linda309',
        'linda309@example.com',
        '$2y$12$V.riNYIYX3f7jDUoD0jWZudSK9IZlIxH7rr7o4h0mGsXxwNOCLhw.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        311,
        'paul310',
        'paul310@example.com',
        '$2y$12$2T6l8RydcorthQNNNh2GFeGXMvXJ3PXSm7emQsXQ6bpGAN/qtIOGu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        312,
        'paul311',
        'paul311@example.com',
        '$2y$12$j2i/W1wCdiS1znu/srRIdOGYZMVz.9rmeShfqdYgPVCXmW3uddLIW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        313,
        'alice312',
        'alice312@example.com',
        '$2y$12$FkZs3K3DJDT1xgZQQW6oque.JHGVDlEZfDH0lTB32I.IOXKjSgaeW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        314,
        'alice313',
        'alice313@example.com',
        '$2y$12$pK1KHunmTY3.yKkt7wl6zOLcbESgVYroJJcgC4Crhhrl6r35jL4lG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        315,
        'alex314',
        'alex314@example.com',
        '$2y$12$Bv2o0n17oZtq4fi1IaUow.LXvWZtczC1OpRoxDqRNhnVuBO8/J.82',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        316,
        'steve315',
        'steve315@example.com',
        '$2y$12$QvRqMGnB712yPC4eEWBpMO6BKhZi1GUsb3wzfJLM5HT0iQznJWOHG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        317,
        'jane316',
        'jane316@example.com',
        '$2y$12$Vr4Fg8m7vl2IbiEtqvn4ROlF1ovxsuNwl5sL/bruTC2hEadEkC0B2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        318,
        'tom317',
        'tom317@example.com',
        '$2y$12$JNAybBsCJm/8cw.rxWz80.4Bz4Ioxjl6QsvyUBJcO9PsAtxRv4VNK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        319,
        'steve318',
        'steve318@example.com',
        '$2y$12$YSMKlyca0dTIc5W/Bilwq.RZDouxQA.Vv4ay79VmR.Rh8g48LyCry',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        320,
        'bob319',
        'bob319@example.com',
        '$2y$12$4MZ8t84dTFHSAQ5kdSSYF.kPE38gfhjWOD2h6liatu9nHWTg8vrD.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        321,
        'lucy320',
        'lucy320@example.com',
        '$2y$12$..7J6/4UXPEDNJ7g/rdZ4OZ1Xmit18WTwdQWkjt21lD6aX.HIhZ/S',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        322,
        'david321',
        'david321@example.com',
        '$2y$12$ck7WYuE1tOoU4Rgc3/j4e.ILcA8s8yw9LEk0aGjlWwQSx.fgEOXE6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        323,
        'sara322',
        'sara322@example.com',
        '$2y$12$egRCdSKZxPFNZApgKVGL8uhSxcQRtMdU5rqSwr0mMnqKZdW09.soa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        324,
        'nina323',
        'nina323@example.com',
        '$2y$12$U/hKZCqSKRX8i63J0JjhAeKm6RLMKn4D6Q4xiMV0Xy8lQbLPdHbNG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        325,
        'nina324',
        'nina324@example.com',
        '$2y$12$SrUaGh53Ua0MA1DnswE5IOA6hcnQilCe7sR.Li4HaxS7b7crbuIeG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        326,
        'bob325',
        'bob325@example.com',
        '$2y$12$U.gq7kc9Z.PSq5KiE/W6.OnM0Aiq/B4h6WZV/Qu35y5P.sqkON0N6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        327,
        'alice326',
        'alice326@example.com',
        '$2y$12$nVymJiwIqop.PePHpYtydecP6Mzl9DbkVqQUMDBSfGqLUvmYe49B.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        328,
        'jane327',
        'jane327@example.com',
        '$2y$12$a8QY/gvvtoCBwQFV1HBHiOKQYGvi0//JJLeIGVeMdQKEHRukCmxMS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        329,
        'alex328',
        'alex328@example.com',
        '$2y$12$E0VhtujhhkdAAY/7znRsk.vPfikJXHompMwq1AOAALIPXVftwj9gu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        330,
        'mike329',
        'mike329@example.com',
        '$2y$12$fqvDDcyXVt.dKfMExI0m.uN08MjacWlv2Kju831Ot5qgurIHY.vbS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        331,
        'jane330',
        'jane330@example.com',
        '$2y$12$eST5MEtA31PDe0PWAXypYOnoxlqp0nGCssnGnhO43/Q009h3O9STy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        332,
        'alice331',
        'alice331@example.com',
        '$2y$12$BeomMMC5qv5j7kCRvgO1E.1yyO0.A.5PXYjp8Tg7tLIDgpy76wDYm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        333,
        'tom332',
        'tom332@example.com',
        '$2y$12$IQKyXm4nJZ5Gz4klkkQJb.tUtTzFKOYUKlJnNw6gUJEGr233sr9Ke',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        334,
        'alice333',
        'alice333@example.com',
        '$2y$12$Mb.EAtXC0BC05VF/xBL5JeqCIYneAuQB1yjnJybOO.gKQejX3AB2S',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        335,
        'linda334',
        'linda334@example.com',
        '$2y$12$MqR84h2GmLokc/7RWeA8mOYExYIXOrthprz6WCMSrl9pUb.lgKh5a',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        336,
        'steve335',
        'steve335@example.com',
        '$2y$12$XNyHz5vfxRYqzJ2TBOOuIeoqWzyQDWW/mqZJnbu1iOvgODuzsP1ga',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        337,
        'paul336',
        'paul336@example.com',
        '$2y$12$aiCeqwwJr26hYjv9FjNuIuGaa2It2AAQBwzQf8uwFsKYFulsSA0q2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        338,
        'john337',
        'john337@example.com',
        '$2y$12$76hzUxpcma0e6sg9m0/gZuCNKayewQRqcj4fXonEFFZBxnE8YQStW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        339,
        'paul338',
        'paul338@example.com',
        '$2y$12$GrBV1qLUwh.a.8C3LrESHOGhB2j665PO45MrKkJCoK.GmKqAsLmUu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        340,
        'paul339',
        'paul339@example.com',
        '$2y$12$H650nxzQ0rgCWX2YhQRRrOUFugx7K/kJ5/DqNZX55bLjqrysf97VW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        341,
        'mike340',
        'mike340@example.com',
        '$2y$12$Ax0KsLSf8rEyKSU/WtbwaeB.Tm3uwcPlfH4JUrv48PVQM4o8PQgIi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        342,
        'jane341',
        'jane341@example.com',
        '$2y$12$OkhXZahTFR9yTGq6jKMzPeOumUfnfx5u7bzDK/5hyFcul7uZoWglG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        343,
        'paul342',
        'paul342@example.com',
        '$2y$12$Zku12Dk4f4Y/u99Bk6NDKe8h7qXmJhmG8TaTIXfzmMwG969D6RX8a',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        344,
        'lucy343',
        'lucy343@example.com',
        '$2y$12$xmL7vqDHIs8uvV0pxb3qleNNrdrL562NJ8/Qw8T8rDTQ7StAHV9Li',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        345,
        'alex344',
        'alex344@example.com',
        '$2y$12$EHRdA76MkEIHRKBAPuY9rOYQxUfQWeKosCMQ1GJKcDy5j3EA9Kq..',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        346,
        'tom345',
        'tom345@example.com',
        '$2y$12$Jxs1sVD99cKy.VG1rZahq.dtM6oQT0LolTWZjVPcqiWWX4QoUrPdu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        347,
        'tom346',
        'tom346@example.com',
        '$2y$12$d7SWCJEbOmSZ7UEVYxlOq.5E40TFz0uO/XqTkprdqlsY/fB1CIXb2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        348,
        'bob347',
        'bob347@example.com',
        '$2y$12$gFD2LIEsNDR1GwEIo77GzOOrWF7oNmmA48cUSPp3dyfIdhuUnjcWG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        349,
        'sara348',
        'sara348@example.com',
        '$2y$12$M4URtRhYlz.C7QXdMvBRgu.iCKctQ.Af4roi34n2VwCfhoXfnhO1a',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        350,
        'tom349',
        'tom349@example.com',
        '$2y$12$xXhz/ecAuwj2dUHsogqcY.JUtp3hX7MDbDAGUwO1dir2BYSmixzju',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        351,
        'alex350',
        'alex350@example.com',
        '$2y$12$pfpZ3kLYwezoAJAwdqcI4eLptgD8Fqbw9rmEURRIvL6dIAyaS.23G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        352,
        'jane351',
        'jane351@example.com',
        '$2y$12$qdtwJUOKmMNhC91Xxck7gOY6wBZ1ytOml/TqPX.vfS0h.vSYSwFzm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        353,
        'jane352',
        'jane352@example.com',
        '$2y$12$hCMfS/R0U.GqLhzRDJyKUe2RUFPmFlBhQfs1q9zVYe7d9BxNYqM12',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        354,
        'paul353',
        'paul353@example.com',
        '$2y$12$H0KQp19oJSwdSW7X24/Td.itFvIwa6lmkykXHDfJZMshcR34hBD/u',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        355,
        'bob354',
        'bob354@example.com',
        '$2y$12$wLA79G43qa8PqCqoSNICKep4Y2ikoDHRhB27S4QiWQ5dTwqYWHh6u',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        356,
        'alice355',
        'alice355@example.com',
        '$2y$12$omFUXEub4ghJ7sSJ2tRJi..Lukek.NDKBkjhq/HxlBm37KxCHIBKG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        357,
        'mary356',
        'mary356@example.com',
        '$2y$12$sgO5AQWt/uH6yz6lrwvLbO9QBsde.F5WTKEvOMzkq9td0f2HqJKZC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        358,
        'lucy357',
        'lucy357@example.com',
        '$2y$12$n0DmsQ0M4R6BcJQ.iWs2heBJPYuO/OqEyT7byHoPCL/L3MoRbNPL.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        359,
        'paul358',
        'paul358@example.com',
        '$2y$12$FZAQBSji95Z8NNRylR3bKeURtHPjJpWXfiHIDqDyXiZ52gq3bdroG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        360,
        'linda359',
        'linda359@example.com',
        '$2y$12$g7aCxkm80jXJRlvj.RVcGedzGHbFrFBQk5vWe9Uj1EyoZYFgZZVe2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        361,
        'linda360',
        'linda360@example.com',
        '$2y$12$m.Q7rF2yFqf8ByqUveGtceIqzONOIrw6TiWVf8n.1OKH8NzQobwH6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        362,
        'jane361',
        'jane361@example.com',
        '$2y$12$kuUH.XmNDaxxsdvMDqYS6espFom.KgPNm2cD3VPJgvoFkpTGrx4pm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        363,
        'mike362',
        'mike362@example.com',
        '$2y$12$Ab4ype/G5yKQnM0qGBwPuuKns3cSnc3b19/tOhp2KHWa84oCoYDVm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        364,
        'mary363',
        'mary363@example.com',
        '$2y$12$A1ZIHu3WPmUODLJthyDixu5bM0shsHd9h0fINEABO41BzSZtwVLEu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        365,
        'tom364',
        'tom364@example.com',
        '$2y$12$DpU.nuMi9g.53uLiFj7SbOZqNup3zDh8kb6dVB2lBsCj/WT1Pfcd6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        366,
        'lucy365',
        'lucy365@example.com',
        '$2y$12$nXiBCSrr3kERXhhJnrlsoOKY7vg.uw172a/vKMnz5goM06SJfX4l.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        367,
        'david366',
        'david366@example.com',
        '$2y$12$CfaK/zcDxdrsfKydeuW.YO3d0okzMIj4dEBGGgtuAu296cjnSGwLG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        368,
        'paul367',
        'paul367@example.com',
        '$2y$12$fGTQOv6LxLbWRQyuYKc/aOkETB4AwLbLWE5rN9FLhJfhPPre9YZAS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        369,
        'linda368',
        'linda368@example.com',
        '$2y$12$Yz7z68yK4gV.Ka2zMDSB7eyC7bUwBDdQQ2zpLS3YTqYDxX18Qpyx.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        370,
        'tom369',
        'tom369@example.com',
        '$2y$12$33TFC6cQ2DLshEHGTAcOxOSb7vLFKK9qkO6rnPILrnxHBg7cjee5y',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        371,
        'bob370',
        'bob370@example.com',
        '$2y$12$SLFHm.GkU7e2pe3F6U5ymOtvNQve7YMGx8hO6NSsBkii/x.cwigpO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        372,
        'mary371',
        'mary371@example.com',
        '$2y$12$3xiMsILq9puiMBe.IqSm0.MrFdq8t81IFLp6eLGncIMMPJ.3nOdM6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        373,
        'alex372',
        'alex372@example.com',
        '$2y$12$N7Pwvd8OirGBmy/c9fYlAud7hs1Leg4c2k1N2ullzlq8VNOqvJ7Ya',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        374,
        'paul373',
        'paul373@example.com',
        '$2y$12$vN1tddtREP.4yL0/G7CzIeN7JkDQ/Kjl/fxwwZkJTFYQk.64Kh5K6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        375,
        'john374',
        'john374@example.com',
        '$2y$12$U7fix548kbHpfxyCW/OD/O5iIY7DdZPjjz468QiopCBqUlJOnvJDq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        376,
        'nina375',
        'nina375@example.com',
        '$2y$12$BboR9rFqr/wntYdGtIQ1u.mGF8tE3g/cNqyJXx2NEOCPpcZwzV4He',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        377,
        'alice376',
        'alice376@example.com',
        '$2y$12$7zh5Fpl.4Kb4CQftZ5S4Q.j/RE/Ib4cOMKBTANdAtoMzTmVskhzHy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        378,
        'alice377',
        'alice377@example.com',
        '$2y$12$6KCMM3DIOIqb0aU/MFXMs.a4zwy97tSxeVmUNewf8gaZ15FA9hE3e',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        379,
        'nina378',
        'nina378@example.com',
        '$2y$12$hBEIilzI0uzmzKkuHQYsx.x5sOmdDfkfwkCM/l4w5iuiGR.CCi.XG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        380,
        'bob379',
        'bob379@example.com',
        '$2y$12$iq3UTgMGA.DKcaD.TDxUZ.08sFIn4nFGyEK7nV/9y3Tq0WCP34/xC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        381,
        'tom380',
        'tom380@example.com',
        '$2y$12$9.M8zbM58FT96xrNcq3Xv.0ZwHXGh464I7f8qofrK81MIVMoixh..',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        382,
        'sara381',
        'sara381@example.com',
        '$2y$12$gDDjRd5AHLfiB3sodQylx.f7Dk3/VbxY4e05Xp749DjhJOPvT0eIS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        383,
        'alex382',
        'alex382@example.com',
        '$2y$12$KjpWHOMlJyq3UaK/9MWmK.e9rXrnW9aQmtiVVH/tMV/.DRa/8vbTS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        384,
        'paul383',
        'paul383@example.com',
        '$2y$12$137m80uJ6BillpP7/rZTee2lw24n45cN24Xnx6UNeaeptG5yMG3kK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        385,
        'alice384',
        'alice384@example.com',
        '$2y$12$xgTnTtuRI7TDbQr8.j/n1updDBslHjJre7IPIwDydBxucVdERJLLu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        386,
        'mary385',
        'mary385@example.com',
        '$2y$12$PXGOOMm517r3NgLqW9TeA.q6Ch4.8rHxB/wM4td4JcZzezr7pngkS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        387,
        'david386',
        'david386@example.com',
        '$2y$12$HQIk2juD.qXpvSgArsUNle.N6uPfqUx/q1mSJc40mDNctoge4kYmu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        388,
        'jane387',
        'jane387@example.com',
        '$2y$12$nk4Ka/Y.WG0U9JKQbGm3qOTI8IdSxzCDnAtdnr7.sV3YaH.iVZSAK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        389,
        'david388',
        'david388@example.com',
        '$2y$12$BC0Z62nzVXBups0aoPsPveZpnLmjt8wbupRjab9q5ewGKadK2wqJe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        390,
        'linda389',
        'linda389@example.com',
        '$2y$12$0vVqGnwswFr4CTiqu3TH5O79lMyTScxSLqT2l8eaWS8o/c5lxMOEy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        391,
        'lucy390',
        'lucy390@example.com',
        '$2y$12$FLT2eWCUQrJju.YrrMpNrOicZrZFBIrcAiEo8MrmSwM4/hvB8V7Xa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        392,
        'mike391',
        'mike391@example.com',
        '$2y$12$OBEmgBEVWl/G8GHkSJowBufhGE0Hv3Un6sqraGEZDHtpR0zr6WLQC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        393,
        'linda392',
        'linda392@example.com',
        '$2y$12$PxL7Co6JPnorR4zU2.CMFeJRdMyUPjs0DI1RcA0vdEksLyrS0OWXq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        394,
        'sara393',
        'sara393@example.com',
        '$2y$12$biWP/WNLOdb9PdJo8o1HC.l4utk.vbj889Dnn4KdJzJVoGF7jAyjm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        395,
        'alex394',
        'alex394@example.com',
        '$2y$12$qY379r.GXHPJLVXdQ2ZvZ.qRxVAhuip8mXSj3Dz/D09HZ4xAG.06q',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        396,
        'nina395',
        'nina395@example.com',
        '$2y$12$QjHppnnS5OEU3KKuShDV1.HrDtlmqdhPK81S23n6uxzXSiUQSyB8m',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        397,
        'paul396',
        'paul396@example.com',
        '$2y$12$PwoSn83jLz8RPF7ERI./P.piMPQQG8oc0PTaz3HOdzqKeyd7xymQq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        398,
        'sara397',
        'sara397@example.com',
        '$2y$12$LX7vNjf3cxpwrCteL1gdfOQ3sf4UcDW7YH80pN/RU5Nj1o.Mq7..m',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        399,
        'tom398',
        'tom398@example.com',
        '$2y$12$Z.01P3rUV3TbBcJZnMa2qOcdFVj4CuC57CkBmHzyh8YyWZbt0qJGe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        400,
        'jane399',
        'jane399@example.com',
        '$2y$12$aBus4ltQ4VR6EmwbLnP95OQZGjIuvpjyrUTjZtHtSJqip5DIvSlKu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        401,
        'jane400',
        'jane400@example.com',
        '$2y$12$SPCoCYUn4urbDWvuR73.rOXnQ.QXPSimDNRy8j2zN2hmqlO5LqgL.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        402,
        'mary401',
        'mary401@example.com',
        '$2y$12$opLszquTM4saLczFUg56Y.v27w3znI5a0xXhjfEHxp7aJjTFxUseC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        403,
        'tom402',
        'tom402@example.com',
        '$2y$12$d/gfsUjTzuhf05Og7s7ybuesjCK6o2APPeAbhWVKh7C4a.LTuAvSC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        404,
        'john403',
        'john403@example.com',
        '$2y$12$.K4k/mMJzitPxT0U9g/IM.3mw/9PReEfmmJ2d8B3dL//7ZVqQxu7i',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        405,
        'lucy404',
        'lucy404@example.com',
        '$2y$12$eUudkaTJzda.iesYyMNV9Os3f8Uxwdxlt6nA.TzS57IRpsxvqjvEm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        406,
        'bob405',
        'bob405@example.com',
        '$2y$12$wid83GRUAJxfftw6EiIsYOPxl8YkPJAsDf8LBSBW5psXEoqQeVdP2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        407,
        'tom406',
        'tom406@example.com',
        '$2y$12$ZPdEn4vgZ.e3W/GFzuV07eX8I4D8IYDO7QFexrYZSJNt5D/UazGU2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        408,
        'alice407',
        'alice407@example.com',
        '$2y$12$BmzB5Tg2jSNkIEgc4AFuDe512Ob.u3QQ3EHXE3O7EibsIhs/ObyBq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        409,
        'tom408',
        'tom408@example.com',
        '$2y$12$276XmUajugyJcMpAJ35fg.SMZCVrtfdbSAirCA24nyArNVQ5gOgxS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        410,
        'david409',
        'david409@example.com',
        '$2y$12$5WLwj61eTvbyAthAbUsxCO7duEnFFcMVyRfnxOygmj.RlSRoM3XBO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        411,
        'mary410',
        'mary410@example.com',
        '$2y$12$evnUI2XL/NEBSb8bLAyM3.ZIQk1L2FiPDSo9NNJ3oA40GFK5fYloS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        412,
        'david411',
        'david411@example.com',
        '$2y$12$emwjOfLF0Pl6gseXpwBIKuVkS6.NNZKbXICkI7ZnD/sLMPs9pCOnS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        413,
        'sara412',
        'sara412@example.com',
        '$2y$12$B5nTS7DLsjxiQHNT3G75X.QZqg0oxb4KeJN8twWZO4xqJKw2rJEAC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        414,
        'steve413',
        'steve413@example.com',
        '$2y$12$N0/VtZM6b/DiOJOFGkSz9ek584pIOZN4dMaN/9qHjNbmRTir7ODeG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        415,
        'sara414',
        'sara414@example.com',
        '$2y$12$uY/FxtJkgLuipyIlhtS1GePcRP.KXaCmfQIJy/.vu5qYP8Vy4Duv6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        416,
        'mary415',
        'mary415@example.com',
        '$2y$12$00m1Y89mNVvFISfgPwz7kutQ1GnNPHKo3MkaQQbH/.S9vbJ5l6zh6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        417,
        'mary416',
        'mary416@example.com',
        '$2y$12$THFhgloNL.c8PJhMcGSVLu9Tfw3i6Rj2xgBsIY4HRBS/MYOhv16zC',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        418,
        'mike417',
        'mike417@example.com',
        '$2y$12$xZksW6.ijIeHB0ifvr8d/.5B0PZXN.xwEMMcP1Jdyxx.zDcDm0hgK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        419,
        'alex418',
        'alex418@example.com',
        '$2y$12$jq0vwFhPYw9xqyt6QgGhnOznyM1osUeirswJRA5kro58ogSATKLK.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        420,
        'bob419',
        'bob419@example.com',
        '$2y$12$WUEoWsp6No55HVpv8h/aJOy6pOl8eMELZZfpY18tkMU2iZoFTnNPS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        421,
        'alex420',
        'alex420@example.com',
        '$2y$12$eDjDBS.J6rVhbjPO6eoh5ee3RcjM1OIV1M/J/r.gLUMuNhG63U51G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        422,
        'jane421',
        'jane421@example.com',
        '$2y$12$FgGu2kF0XbuMWTFzkJtcyOBKzyG.K.mcgMlb44FwA0YdEtIPJQAAS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        423,
        'tom422',
        'tom422@example.com',
        '$2y$12$89pYyK6yEfkaz.PxvAKVZOeYFoSDm1X5OE/TK/.nTDvQIb84uzaq2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        424,
        'linda423',
        'linda423@example.com',
        '$2y$12$C/T4pmvv1NwizsCyRVqSTOGyIwF1MVvFD58vjvLimaFQT/HRz5qX2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        425,
        'john424',
        'john424@example.com',
        '$2y$12$7ykeuQ7rylxUTGkLE66nEuoxCCwZFwS5NirwU7ruZDr4Xfq9wAu0a',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        426,
        'lucy425',
        'lucy425@example.com',
        '$2y$12$lP/dLwiuL.BVCIovRCkhHOX7Kpv1/emXBIuncZiDuVX7ViLDCtgmm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        427,
        'mary426',
        'mary426@example.com',
        '$2y$12$pge07SrjbC/OI1g34Te29Ofbd2nH7cH1zspcN5P1sA9I1QLgWrwXy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        428,
        'lucy427',
        'lucy427@example.com',
        '$2y$12$7g1HhyAUgdJaJt810tZlEu6GYL8yUZqKzj1QlzIHoP6cdx4pXKMyW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        429,
        'mary428',
        'mary428@example.com',
        '$2y$12$.cco95U0q9X0AHZX29xtfOzBMmkcNeaO6EDPZYDjp94IjUuH6JuXy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        430,
        'nina429',
        'nina429@example.com',
        '$2y$12$NbzHJolTunYk1kpQhk4gXedvX5F6.hxsEJ62NEpRUTj1MBNu1yqCK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        431,
        'sara430',
        'sara430@example.com',
        '$2y$12$i3G/0iMguYms2wR9.dI4TezlgH4KVwM.WTtOYaa0J2XjQVT/nFdXq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        432,
        'sara431',
        'sara431@example.com',
        '$2y$12$GIaLkcnWArqniiO3X.PbrOaaGipzQ3RAoW9pVVoQBtIe.9NOs93ha',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        433,
        'linda432',
        'linda432@example.com',
        '$2y$12$LYhTjEAw.XDLr7d9pTidGesHIS3YG50s5sQd7msXXUFNcRxRW63W2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        434,
        'paul433',
        'paul433@example.com',
        '$2y$12$IocBt9d1QRXSrMza4Uz4PeHhW3VFWKtQJ2dgslzfp2Zr9SE8UPzha',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        435,
        'mike434',
        'mike434@example.com',
        '$2y$12$.eWD6QB7fjLbFnVbhnHCSu50LFF.sH.Xy3PM9izDwfdHbdbRrstv.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        436,
        'david435',
        'david435@example.com',
        '$2y$12$24tjMqedk5qVglax0AsyyeWbo1qCKRvlLuy3bF2RBIT7dbmTOJ4Qa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        437,
        'bob436',
        'bob436@example.com',
        '$2y$12$xv6Mi1puxLDFIWAb.laW2Ou4a2e2m62NHutWSGp6lpfTkQb5k2ssa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        438,
        'steve437',
        'steve437@example.com',
        '$2y$12$DqzLQqaBI9dWUViUxgghxO97USGTptbYVxmEVnPl9k0.skgRc84wi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        439,
        'steve438',
        'steve438@example.com',
        '$2y$12$f7kAeGuOC6PQkSXiDFdFKevBFjL.Q8Xc61gxDPZgl48YlZJu7nrZW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        440,
        'mike439',
        'mike439@example.com',
        '$2y$12$JUvEKMhGHdiq5Nx1WKRn4.Kz7K25ez1C7bvCrbACLgICpsbDKfcSu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        441,
        'david440',
        'david440@example.com',
        '$2y$12$MAmnAAvWYaEj97xiwbBkAuf7yp5ev2ENa57J2TljtPRTOv4rIE58a',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        442,
        'john441',
        'john441@example.com',
        '$2y$12$WhufkE/8PsrcLv6e4xO2Z.15IUMLwmevDab2umZH42QC8Bz2ZG4pG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        443,
        'paul442',
        'paul442@example.com',
        '$2y$12$5RqtdJVaqqEdEi7NdHyJj.HsCNoMhwTsklOJJizAi3SLRivdlnKba',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        444,
        'tom443',
        'tom443@example.com',
        '$2y$12$akT8WKnbc4FL4KcFLuWJFuoJzkANv/IE149ZDcJL8lh8hvjSxFyjy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        445,
        'mary444',
        'mary444@example.com',
        '$2y$12$sjrewfgjFeEAsvAC0eSvI.Y.5k20LXuJs5X.q/W99pfALvIjManiK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        446,
        'linda445',
        'linda445@example.com',
        '$2y$12$IARvBjNNCnndT0Fhj7E8SO6QN2lEwqj23MrjcM5Rvsw8VcpeIflCi',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        447,
        'mary446',
        'mary446@example.com',
        '$2y$12$M0OUgRrn8RZxBEaspq6MSe1ZPyGp9hnWqWIV8WUI29ZEl.6pIS6e2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        448,
        'steve447',
        'steve447@example.com',
        '$2y$12$8wt29n2PyWSvfUoIRDiBz.LDznYG5zAAzmSN0UJ.k1MpTv4u2FDJG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        449,
        'lucy448',
        'lucy448@example.com',
        '$2y$12$vTtjReDqziu73FkweYRZJ.YB7VR9QF..fEkuC/1zmZ3o9vt2pvPMy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        450,
        'tom449',
        'tom449@example.com',
        '$2y$12$1e1Bdqmt4eg.LXmMlsIPy.3LJzVeOqd9HGvQYEJXAkOGx8j2El5JK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        451,
        'linda450',
        'linda450@example.com',
        '$2y$12$wxHbJMYlcFQu/iC62nc4JuH8Yq3iJFYl.Ml9bNNZD5jGyXQwGVMFO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        452,
        'lucy451',
        'lucy451@example.com',
        '$2y$12$4FDvzJuQ73PTG9fnFfM7GeG8Nxmb8nCR7QVOHwi83aJU0jDIrZCq6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        453,
        'steve452',
        'steve452@example.com',
        '$2y$12$qHKbkHNmJ3d8hgJIANm5OOvYkwYqCOof1DUTURamhMn1ZsgTC7Evy',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        454,
        'david453',
        'david453@example.com',
        '$2y$12$sk/6FNf9r8xSsrkYppvhzO2UuxdGh7a61yhmu/vFq2468aDeO.poa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        455,
        'lucy454',
        'lucy454@example.com',
        '$2y$12$eZjffY9VMQwrByaztSfAh.ptsZOuvMhXN/uAL6AXK.Zktx.nwrd06',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        456,
        'linda455',
        'linda455@example.com',
        '$2y$12$ojLbGd8iRR89cdCqvfdrourLnHtqCuo36hMqWmJlNh/Di0ox6uw9O',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        457,
        'nina456',
        'nina456@example.com',
        '$2y$12$y.TVvwpNQBG6rJ9tu33P/u5vlPvB002angIXuF1Fw7slo2mb9LwSK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        458,
        'sara457',
        'sara457@example.com',
        '$2y$12$aXOFB9OtZfALlUDuznIWVeAV2Jok7XqojNJCTVMdarai/63IbIATe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        459,
        'alice458',
        'alice458@example.com',
        '$2y$12$/eC.xVMKVjGmNmzP98wMtuv6WKhUkeg0x3xT0KuIsXC0aFMApv2Qq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        460,
        'bob459',
        'bob459@example.com',
        '$2y$12$IfjJNTvRv1rOqoKsUwjeq.QtBM/1mJd0BD3FI1odLx5c7K8D98xfW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        461,
        'steve460',
        'steve460@example.com',
        '$2y$12$ndl9qXxhvV7ntIScmOYvNef4NgLQIrIRRXiQF0PdGHjvIw/CXoQZq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        462,
        'bob461',
        'bob461@example.com',
        '$2y$12$7dWslsC41MVgtRvWsoZAheYpqV/rb8vZICik3cYLlnqr7gjTQod5W',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        463,
        'alice462',
        'alice462@example.com',
        '$2y$12$QiwBZvUYMlPmXkALSX2HfOv.iD83MQf/17nwyE7pps7qFYHYNrnHe',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        464,
        'jane463',
        'jane463@example.com',
        '$2y$12$.sdFJaOjW/WlA1Lu12z2VOa0hYhlsZoz/344SEloNteZGlJbOHvfK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        465,
        'sara464',
        'sara464@example.com',
        '$2y$12$46VmO04L60fvdPCv9T8j3u2PVTlr5RaadG9hRSVteQa4DJKc5/NyG',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        466,
        'sara465',
        'sara465@example.com',
        '$2y$12$yWb1MhQ1Lgy0E9IUbTj/hehL1U.TLkZeEyK5cpSeAd9CBvmdEQOH.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        467,
        'jane466',
        'jane466@example.com',
        '$2y$12$7dZ71qQSJPoo1XRjiDLVB.ZAEU1dk12OXTbZWLck1v04HWykk6JnS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        468,
        'alice467',
        'alice467@example.com',
        '$2y$12$MMQy4NudsrRgPD1k6M/qSOFefOnuyD8IirOGThINU0GSBi3v9Xamu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        469,
        'mary468',
        'mary468@example.com',
        '$2y$12$1.p03wmAjijIYrEnZHeRq.6U8tffuaFx..LOukqmF7qsCE4X8Ktva',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        470,
        'tom469',
        'tom469@example.com',
        '$2y$12$6tl21Pkuc.24OYEoHL.iY.XH3F8fSnsPED8RE50eTCGMSZoGfOhWu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        471,
        'john470',
        'john470@example.com',
        '$2y$12$j4Bc9ZMjT.gXYpJw/QqscuK6ByvsQVRQAq4WeHQZtcX8oZB6MlF0O',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        472,
        'steve471',
        'steve471@example.com',
        '$2y$12$0W5KmIrxSpl4P7rNEuoLq.ERDun5xfbLE9Z01htVP3w6wX3ig0W4G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        473,
        'jane472',
        'jane472@example.com',
        '$2y$12$kJnax/VcosLpjZt5j2xkweMjW7lq0p984tFg.No65nBahw0dQxPPK',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        474,
        'mike473',
        'mike473@example.com',
        '$2y$12$oGX37RqxdgwBn8pSbJgdrOeN552inD5yDS1EvgQ6Torp4xHIdCy12',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        475,
        'bob474',
        'bob474@example.com',
        '$2y$12$mAKT6aGY6VudfWmSqfo0oeGBhnV.y65uXYtyETPDPBSebcVpFjQV2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        476,
        'bob475',
        'bob475@example.com',
        '$2y$12$aY9wrgRC1pj.2yzwTEIto.yAHlNGaEfC40c7P4q7VWtgJN4/7Dt2G',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        477,
        'david476',
        'david476@example.com',
        '$2y$12$GYpRtTfP.9MQ6QFlthYOq.L1rDWz4CeU4u3F8SPJbIGF7.x3NRYg.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        478,
        'alex477',
        'alex477@example.com',
        '$2y$12$UZKWBkgmZcjkdI0WS5FKzuDkhRF0xtENosfN2nNfKBHAOV7orQSsu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        479,
        'nina478',
        'nina478@example.com',
        '$2y$12$J5YcKVKpwhaxi7M/p8kyae9gTGrVDUvcmiAMW0.uIDUcwYKIS/Jha',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        480,
        'mike479',
        'mike479@example.com',
        '$2y$12$pFEAxp8vvq5vHBDAwQsTZ.0OW216WmQ8A5UzgIA2s33.BsYgCvvH6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        481,
        'david480',
        'david480@example.com',
        '$2y$12$63rI20DdA5/5S2O0KIcDu.QX2FcomSWwU2EcOYBIbWK5H21IdulMa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        482,
        'alice481',
        'alice481@example.com',
        '$2y$12$HfRWkKdLoNUV1EMxDstCfO3Gacg2nL7I/GEJQoB2ln2pg7KEao3Lm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        483,
        'david482',
        'david482@example.com',
        '$2y$12$JoR5hLF6t19D84sT7WYfbu2IsbADF7yuteTYC9uNyCVHnidfm99YS',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        484,
        'david483',
        'david483@example.com',
        '$2y$12$Xl6AmTK5x2A37K6jHo/jcOBIPphv5NQOD4s1SIS/rH1N2chUdsA4i',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        485,
        'bob484',
        'bob484@example.com',
        '$2y$12$03szvG8NY2Et7EsdBQDHU.CWlRPH7euL91lT2o3glhpU5b17l2Aka',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        486,
        'linda485',
        'linda485@example.com',
        '$2y$12$sVMU7KAfKWZ6Xc.dizdiLecG5jDP0GRzcOYXVciPHRcxHjjrLqMgW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        487,
        'alice486',
        'alice486@example.com',
        '$2y$12$edgMUWRzZ9dblvut3XPxhOavugRmficLFphlcJ.NkdhF3RyLQjyPq',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        488,
        'nina487',
        'nina487@example.com',
        '$2y$12$jcy.1LHxken6q219tlTAQuHMRyzVxEanXkSgbCep6mm1Xf9Ix.wQ6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        489,
        'mike488',
        'mike488@example.com',
        '$2y$12$FAStWksu1.Z717co7PcO.uarUqltCaMWkQ8ki5eNug6KSSFdpXSIu',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        490,
        'david489',
        'david489@example.com',
        '$2y$12$09AWxEBA7ztNFR9/BYPRyuigG2C4i1Fy099uTSboIkrlUexna2ku.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        491,
        'paul490',
        'paul490@example.com',
        '$2y$12$1UMFtN0tUdjqMZlOo46U1Ob9rqH6nqU2h6YRaLfoA83cpAAQTPGfO',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        492,
        'alex491',
        'alex491@example.com',
        '$2y$12$WHi6G2njhHZdhw4VfDYnNuuAuHFQEz3etPzphSO6PoxvFKNQn0hQa',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        493,
        'jane492',
        'jane492@example.com',
        '$2y$12$JyyRgX5oZgO/aEDju8Cre.Aiu5PuIIhElOMFeKeuo2bquA.CJ4/Q2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        494,
        'bob493',
        'bob493@example.com',
        '$2y$12$PHbZTKz4pMtQeKuQkhlbl.o.fDhwXoH2AR09xK9paa66mLp4qaHM6',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        495,
        'nina494',
        'nina494@example.com',
        '$2y$12$ir3ovTEd73Ge8y86b2QbsO3J/DKgc9TawwD9iSYJaAQmSjxsSz5ie',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        496,
        'steve495',
        'steve495@example.com',
        '$2y$12$SN4sSt5/qcvD9B/1sPzSe.2DS7.4FhQjyn8bR9nFUXMGk3oLl5Yp.',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        497,
        'mike496',
        'mike496@example.com',
        '$2y$12$KbNumjGXqE7HtQLF80bA9O8VnUgsuiuPQvgggA3y28r4Qw3eAIA8u',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        498,
        'jane497',
        'jane497@example.com',
        '$2y$12$ZdcaJbPIrNa1DNbT.nkalu4GQxf3BYVfeb8crFSHEcr3kElJHc9Lm',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        499,
        'john498',
        'john498@example.com',
        '$2y$12$/ygsT59pw7A15wCpyJzej.pVQ7HwvarCzcN/U/lAmts.WgPRWJSo2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        500,
        'sara499',
        'sara499@example.com',
        '$2y$12$Mp2ooYrUrAA7sDmhlMwiDuf7.8zgYtiiI4kdmkho3sZREDK/eOHV2',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    ),
    (
        501,
        'steve500',
        'steve500@example.com',
        '$2y$12$wjzF4KjzYsTWtU.o4j9CR.ukOAZY7w4srKWP2RTcMK8PfAxR8c7jW',
        NULL,
        CURRENT_DATE,
        FALSE,
        NULL
    );

-- Badges
INSERT INTO
    badge (name, description, icon)
VALUES (
        'Newcomer',
        'Welcome to Qnect.',
        'icon_0.png'
    ),
    (
        'Accepted',
        'Obtain the accepted answer to a question.',
        'icon_1.png'
    );

-- Content (questions + answers + comments)
INSERT INTO
    content (
        id,
        creation_date,
        last_edited_date,
        content_body,
        is_deleted,
        id_author,
        id_last_editor
    ) OVERRIDING SYSTEM VALUE
VALUES
    -- ==========================================================
    -- QUESTIONS (IDs 1-50)
    -- ==========================================================
    (
        1,
        '2025-01-15',
        '2025-01-15',
        'Asynchronous File Uploads: Non-blocking methods for large files? I am struggling with timeouts when users upload 1GB+ video files.',
        FALSE,
        189,
        189
    ),
    (
        2,
        '2025-06-20',
        '2025-06-20',
        'Troubleshooting PostgreSQL Sequences: Why does setval() fail after manual inserts? I keep getting duplicate key errors.',
        FALSE,
        478,
        478
    ),
    (
        3,
        '2025-01-23',
        '2025-01-23',
        'SQL JOIN vs. LEFT JOIN: When to use each for data retrieval? I am missing records when I use INNER JOIN.',
        FALSE,
        299,
        299
    ),
    (
        4,
        '2025-01-06',
        '2025-01-06',
        'Database Transactions: How do they enforce ACID properties and prevent conflicts? Need explanation on Isolation levels.',
        FALSE,
        13,
        13
    ),
    (
        5,
        '2025-04-30',
        '2025-04-30',
        'Caching in Laravel: Best practices for Redis caching and invalidation tags? How do I clear cache for a specific user?',
        FALSE,
        453,
        453
    ),
    (
        6,
        '2025-05-03',
        '2025-05-03',
        'Monolith vs. Microservices: Which architecture is better for a mid-sized e-commerce app? We are debating splitting our Laravel app.',
        FALSE,
        347,
        347
    ),
    (
        7,
        '2025-04-06',
        '2025-04-06',
        'N+1 Query Problem: How to diagnose and fix it using Eloquent eager loading? My API response time is increasing linearly with data.',
        FALSE,
        453,
        453
    ),
    (
        8,
        '2025-05-24',
        '2025-05-24',
        'Front-End Cache Invalidation: Why are my CSS changes not updating after deployment? I tried versioning query strings.',
        FALSE,
        181,
        181
    ),
    (
        9,
        '2025-02-07',
        '2025-02-07',
        'Laravel Service Providers: What is their primary role in the bootstrap process?',
        FALSE,
        68,
        68
    ),
    (
        10,
        '2025-10-26',
        '2025-10-26',
        'Password Security: Why are modern, slow hashing algorithms like Bcrypt preferred over MD5?',
        FALSE,
        419,
        419
    ),
    (
        11,
        '2025-10-07',
        '2025-10-07',
        'SQL EXISTS vs. IN: Which performs better on large tables and why?',
        FALSE,
        166,
        166
    ),
    (
        12,
        '2025-06-14',
        '2025-06-14',
        'Database Migrations: Should I always wrap schema changes in database transactions?',
        FALSE,
        425,
        425
    ),
    (
        13,
        '2025-09-04',
        '2025-09-04',
        'API Rate Limiting: How to implement robust throttling using Laravel middleware?',
        FALSE,
        498,
        498
    ),
    (
        14,
        '2025-01-09',
        '2025-01-09',
        'PHP Magic Methods: Differentiating between __construct() and __invoke()?',
        FALSE,
        488,
        488
    ),
    (
        15,
        '2025-09-28',
        '2025-09-28',
        'Stored Procedures: Are they still relevant or should I stick to ORM methods?',
        FALSE,
        390,
        390
    ),
    (
        16,
        '2025-01-16',
        '2025-01-16',
        'Primary Key Choice: UUIDs vs. Auto-Incrementing Integers performance tradeoffs?',
        FALSE,
        234,
        234
    ),
    (
        17,
        '2025-02-13',
        '2025-02-13',
        'Polymorphic Relationships: How should I structure my database and Eloquent models for them?',
        FALSE,
        292,
        292
    ),
    (
        18,
        '2025-10-22',
        '2025-10-22',
        'Session Expiry Debugging: Troubleshooting intermittent session loss in a distributed environment?',
        FALSE,
        494,
        494
    ),
    (
        19,
        '2025-08-23',
        '2025-08-23',
        'Database Seeding: Is it ever appropriate to run `db:seed` on a live production environment?',
        FALSE,
        6,
        6
    ),
    (
        20,
        '2024-12-19',
        '2024-12-19',
        'Eloquent Casts: What are the advantages of using model casts for type conversion?',
        FALSE,
        358,
        358
    ),
    (
        21,
        '2025-07-11',
        '2025-07-11',
        'Database Indexing: Best practices for indexing columns used frequently in ORDER BY clauses?',
        FALSE,
        326,
        326
    ),
    (
        22,
        '2025-10-09',
        '2025-10-09',
        'SQL Injection Risk: What are the security implications of using `DB::raw()`?',
        FALSE,
        413,
        413
    ),
    (
        23,
        '2024-12-28',
        '2024-12-28',
        'Soft Deletion: Implementing `deleted_at` using Eloquent traits and migrations?',
        FALSE,
        36,
        36
    ),
    (
        24,
        '2024-12-10',
        '2024-12-10',
        'Concurrency Control: Implementing optimistic vs. pessimistic locking in an application?',
        FALSE,
        379,
        379
    ),
    (
        25,
        '2025-03-13',
        '2025-03-13',
        'Optimizing Eloquent: Techniques for speeding up queries without resorting to raw SQL?',
        FALSE,
        430,
        430
    ),
    (
        26,
        '2025-11-05',
        '2025-11-05',
        'Scaling Database Reads: Effective strategies for utilizing read/write separation in Laravel?',
        FALSE,
        182,
        182
    ),
    (
        27,
        '2025-10-17',
        '2025-10-17',
        'Frontend Build Tools: Comparing Webpack vs. Vite for modern Laravel applications?',
        FALSE,
        122,
        122
    ),
    (
        28,
        '2025-04-20',
        '2025-04-20',
        'Security Headers: Which HTTP headers should I prioritize for web application security?',
        FALSE,
        364,
        364
    ),
    (
        29,
        '2025-11-16',
        '2025-11-16',
        'Dependency Injection: Explaining the benefits of Laravel''s Service Container?',
        FALSE,
        1,
        1
    ),
    (
        30,
        '2025-07-29',
        '2025-07-29',
        'Testing Controllers: Unit testing vs. Feature testing for API endpoints?',
        FALSE,
        129,
        129
    ),
    (
        31,
        '2025-02-21',
        '2025-02-21',
        'Database Normalization: When is denormalization acceptable for performance gains?',
        FALSE,
        28,
        28
    ),
    (
        32,
        '2025-03-24',
        '2025-03-24',
        'Frontend Security: Preventing XSS and CSRF attacks in Blade templates?',
        FALSE,
        478,
        478
    ),
    (
        33,
        '2025-09-30',
        '2025-09-30',
        'API Versioning: Which approach (URL, Header, Media Type) is best for long-term maintenance?',
        FALSE,
        345,
        345
    ),
    (
        34,
        '2025-08-31',
        '2025-08-31',
        'Queue Management: Handling failed jobs and retries in the Laravel queue system?',
        FALSE,
        290,
        290
    ),
    (
        35,
        '2025-11-08',
        '2025-11-08',
        'Schema Design: Using composite primary keys versus a single auto-increment ID?',
        FALSE,
        442,
        442
    ),
    (
        36,
        '2025-10-31',
        '2025-10-31',
        'Git Workflow: Comparing Git Flow vs. Trunk-Based Development for large teams?',
        FALSE,
        478,
        478
    ),
    (
        37,
        '2025-09-22',
        '2025-09-22',
        'Containerization: Getting started with Docker and Docker Compose for local development?',
        FALSE,
        478,
        478
    ),
    (
        38,
        '2025-09-28',
        '2025-09-28',
        'Timezone Handling: Best way to store and display dates/times across different user timezones?',
        FALSE,
        332,
        332
    ),
    (
        39,
        '2025-05-13',
        '2025-05-13',
        'Load Balancing: Strategies for maintaining session affinity across multiple web servers?',
        FALSE,
        302,
        302
    ),
    (
        40,
        '2024-12-01',
        '2024-12-01',
        'Refactoring Legacy Code: What are the first three steps when taking over an old PHP project?',
        FALSE,
        101,
        101
    ),
    (
        41,
        '2025-03-16',
        '2025-03-16',
        'Eloquent Events: How to use Model events (like `creating` or `updating`) for domain logic?',
        FALSE,
        323,
        323
    ),
    (
        42,
        '2025-01-14',
        '2025-01-14',
        'Input Validation: Using Form Requests vs. Validator facade in complex scenarios?',
        FALSE,
        438,
        438
    ),
    (
        43,
        '2025-06-12',
        '2025-06-12',
        'Testing Databases: Mocking vs. using in-memory SQLite for testing Eloquent models?',
        FALSE,
        406,
        406
    ),
    (
        44,
        '2025-09-27',
        '2025-09-27',
        'Database Views: When should I use views instead of complex Eloquent queries?',
        FALSE,
        466,
        466
    ),
    (
        45,
        '2025-07-11',
        '2025-07-11',
        'Code Smell: Identifying and refactoring the God Object pattern in PHP?',
        FALSE,
        174,
        174
    ),
    (
        46,
        '2025-06-20',
        '2025-06-20',
        'Authorization Layers: Policy vs. Gate usage in Laravel for resource access?',
        FALSE,
        209,
        209
    ),
    (
        47,
        '2025-04-23',
        '2025-04-23',
        'Logging Best Practices: Structuring logs for easy debugging and monitoring (Monolog)?',
        FALSE,
        369,
        369
    ),
    (
        48,
        '2025-04-06',
        '2025-04-06',
        'Performance Bottlenecks: Tools for profiling PHP and database execution time?',
        FALSE,
        4,
        4
    ),
    (
        49,
        '2025-09-26',
        '2025-09-26',
        'Frontend State: Comparing Vuex/Pinia vs. local component state management?',
        FALSE,
        174,
        174
    ),
    (
        50,
        '2025-06-10',
        '2025-06-10',
        'NoSQL Databases: When should I choose MongoDB or Redis over PostgreSQL?',
        FALSE,
        378,
        378
    ),

-- ==========================================================
-- ANSWERS (IDs 51-211) (161 Items)
-- ==========================================================
-- Q1 (Async Uploads): 5 Answers
(
    51,
    '2025-09-26',
    '2025-09-26',
    'You should look into chunked uploading. Libraries like Dropzone.js support splitting files.',
    FALSE,
    79,
    79
),
(
    52,
    '2025-05-06',
    '2025-05-06',
    'On the backend, use Laravel queues to process the file *after* upload. Do not process in the controller.',
    FALSE,
    240,
    240
),
(
    53,
    '2025-08-11',
    '2025-08-11',
    'Make sure your PHP.ini settings for `upload_max_filesize` and `post_max_size` are sufficient.',
    FALSE,
    176,
    176
),
(
    54,
    '2025-03-09',
    '2025-03-09',
    'I recommend using signed URLs to upload directly to S3, bypassing your server entirely.',
    FALSE,
    198,
    198
),
(
    55,
    '2025-07-01',
    '2025-07-01',
    'Consider using the Tus protocol. It handles resumable uploads natively.',
    FALSE,
    292,
    292
),

-- Q2 (Postgres Sequences): 4 Answers
(
    56,
    '2025-04-20',
    '2025-04-20',
    'You need to run `SELECT setval(..., (SELECT MAX(id) FROM table));` to sync the sequence.',
    FALSE,
    494,
    494
),
(
    57,
    '2025-09-17',
    '2025-09-17',
    'This happens because manual inserts do not trigger the auto-increment counter update.',
    FALSE,
    369,
    369
),
(
    58,
    '2025-04-06',
    '2025-04-06',
    'Check if you are using `GENERATED ALWAYS` or `GENERATED BY DEFAULT`.',
    FALSE,
    4,
    4
),
(
    59,
    '2025-11-16',
    '2025-11-16',
    'Just restart the sequence with `RESTART IDENTITY` if the table is empty.',
    FALSE,
    1,
    1
),

-- Q3 (JOINs): 4 Answers
(
    60,
    '2025-07-29',
    '2025-07-29',
    'Use INNER JOIN when you strictly need matching records in both tables.',
    FALSE,
    129,
    129
),
(
    61,
    '2025-02-21',
    '2025-02-21',
    'LEFT JOIN is safer for data auditing to see what is missing.',
    FALSE,
    28,
    28
),
(
    62,
    '2025-03-24',
    '2025-03-24',
    'Performance is usually similar, but INNER JOIN filters earlier, which can be faster.',
    FALSE,
    478,
    478
),
(
    63,
    '2025-09-30',
    '2025-09-30',
    'If you are using Eloquent, `has()` usually does an EXISTS or INNER JOIN.',
    FALSE,
    345,
    345
),

-- Q4 (Transactions): 4 Answers
(
    64,
    '2025-08-31',
    '2025-08-31',
    'Atomicity means all or nothing. If one part fails, the whole transaction rolls back.',
    FALSE,
    290,
    290
),
(
    65,
    '2025-11-08',
    '2025-11-08',
    'Isolation levels determine if you can see uncommitted data from other transactions.',
    FALSE,
    442,
    442
),
(
    66,
    '2025-10-31',
    '2025-10-31',
    'Postgres `READ COMMITTED` is the default and prevents dirty reads.',
    FALSE,
    478,
    478
),
(
    67,
    '2025-09-22',
    '2025-09-22',
    'Serializable is the strictest level but causes more serialization failures.',
    FALSE,
    478,
    478
),

-- Q5 (Caching): 4 Answers
(
    68,
    '2025-09-28',
    '2025-09-28',
    'Use Cache Tags! They allow you to flush groups of keys (like `user:1`) instantly.',
    FALSE,
    332,
    332
),
(
    69,
    '2025-05-13',
    '2025-05-13',
    'Redis supports atomic operations which are great for counters and locks.',
    FALSE,
    302,
    302
),
(
    70,
    '2024-12-01',
    '2024-12-01',
    'Don''t cache the entire Eloquent model; convert it to array first to save space.',
    FALSE,
    101,
    101
),
(
    71,
    '2025-03-16',
    '2025-03-16',
    'Use `remember()` pattern to automatically handle hit/miss logic.',
    FALSE,
    323,
    323
),

-- Q6 (Monolith): 4 Answers
(
    72,
    '2025-01-14',
    '2025-01-14',
    'Stick to the monolith. Splitting too early adds massive devops overhead.',
    FALSE,
    438,
    438
),
(
    73,
    '2025-06-12',
    '2025-06-12',
    'Start with a "Modular Monolith". Separate code by domains but keep one deployment.',
    FALSE,
    406,
    406
),
(
    74,
    '2025-09-27',
    '2025-09-27',
    'Microservices only make sense if you have independent teams scaling independently.',
    FALSE,
    466,
    466
),
(
    75,
    '2025-07-11',
    '2025-07-11',
    'Distributed transactions are a nightmare; keep it simple.',
    FALSE,
    174,
    174
),

-- Q7 (N+1): 4 Answers
(
    76,
    '2025-06-20',
    '2025-06-20',
    'Install Laravel Debugbar. It shows N+1 queries in red immediately.',
    FALSE,
    209,
    209
),
(
    77,
    '2025-04-23',
    '2025-04-23',
    'Use `Model::with(''relation'')` to eager load the data.',
    FALSE,
    369,
    369
),
(
    78,
    '2025-04-06',
    '2025-04-06',
    'You can enable `Model::preventLazyLoading(!app()->isProduction())` to throw exceptions in dev.',
    FALSE,
    4,
    4
),
(
    79,
    '2025-09-26',
    '2025-09-26',
    'For nested relations, you can use dot notation: `with(''posts.comments'')`.',
    FALSE,
    174,
    174
),

-- Q8 (Front Cache): 4 Answers
(
    80,
    '2025-06-10',
    '2025-06-10',
    'Use file hashing (versioning) in your build tool (Vite/Mix).',
    FALSE,
    378,
    378
),
(
    81,
    '2025-09-26',
    '2025-09-26',
    'Make sure your Nginx/Apache config sets correct `Cache-Control` headers.',
    FALSE,
    79,
    79
),
(
    82,
    '2025-05-06',
    '2025-05-06',
    'If using Cloudflare, you might need to purge the cache via API on deploy.',
    FALSE,
    240,
    240
),
(
    83,
    '2025-08-11',
    '2025-08-11',
    'Vite handles this automatically by generating hashed filenames in the manifest.',
    FALSE,
    176,
    176
),

-- Q9 (Providers): 4 Answers
(
    84,
    '2025-03-09',
    '2025-03-09',
    'They are the place to bind interfaces to implementations in the container.',
    FALSE,
    198,
    198
),
(
    85,
    '2025-07-01',
    '2025-07-01',
    'The `register` method is for binding, `boot` is for using already bound services.',
    FALSE,
    292,
    292
),
(
    86,
    '2025-04-20',
    '2025-04-20',
    'You can use them to register event listeners, routes, and middleware.',
    FALSE,
    494,
    494
),
(
    87,
    '2025-09-17',
    '2025-09-17',
    'Deferred providers can improve performance by only loading when needed.',
    FALSE,
    369,
    369
),

-- Q10 (Password): 4 Answers
(
    88,
    '2025-04-06',
    '2025-04-06',
    'Speed is the enemy. Fast hashes allow brute-force attacks to try billions of keys per second.',
    FALSE,
    4,
    4
),
(
    89,
    '2025-11-16',
    '2025-11-16',
    'Bcrypt adds a "work factor" (salt and iterations) to make it intentionally slow.',
    FALSE,
    1,
    1
),
(
    90,
    '2025-07-29',
    '2025-07-29',
    'Argon2 is the new standard, optimizing for memory hardness to resist GPU cracking.',
    FALSE,
    129,
    129
),
(
    91,
    '2025-02-21',
    '2025-02-21',
    'Never roll your own crypto. Stick to standard libraries.',
    FALSE,
    28,
    28
),

-- Q11 (EXISTS): 4 Answers
(
    92,
    '2025-03-24',
    '2025-03-24',
    'EXISTS generally performs better because it can stop scanning once it finds a match.',
    FALSE,
    478,
    478
),
(
    93,
    '2025-09-30',
    '2025-09-30',
    'IN can be faster for small, static lists of IDs.',
    FALSE,
    345,
    345
),
(
    94,
    '2025-08-31',
    '2025-08-31',
    'Be careful with NULL values in `NOT IN` clauses; they can break the logic.',
    FALSE,
    290,
    290
),
(
    95,
    '2025-11-08',
    '2025-11-08',
    'For large subqueries, EXISTS is almost always the winner.',
    FALSE,
    442,
    442
),

-- Q12 (Migrations): 4 Answers
(
    96,
    '2025-10-31',
    '2025-10-31',
    'Yes, always. PostgreSQL supports DDL transactions, so you can rollback a table creation.',
    FALSE,
    478,
    478
),
(
    97,
    '2025-09-22',
    '2025-09-22',
    'MySQL/MariaDB cannot rollback DDL (implicit commit), so it matters less there.',
    FALSE,
    478,
    478
),
(
    98,
    '2025-09-28',
    '2025-09-28',
    'It prevents your DB from getting into a "half-migrated" broken state.',
    FALSE,
    332,
    332
),
(
    99,
    '2025-05-13',
    '2025-05-13',
    'Laravel wraps migrations in transactions by default for Postgres.',
    FALSE,
    302,
    302
),

-- Q13 (Rate Limit): 4 Answers
(
    100,
    '2024-12-01',
    '2024-12-01',
    'Use the `ThrottleRequests` middleware. It uses cache to track hits.',
    FALSE,
    101,
    101
),
(
    101,
    '2025-03-16',
    '2025-03-16',
    'You can define custom limiters in `RouteServiceProvider` based on user role.',
    FALSE,
    323,
    323
),
(
    102,
    '2025-01-14',
    '2025-01-14',
    'Return a 429 status code with a `Retry-After` header.',
    FALSE,
    438,
    438
),
(
    103,
    '2025-06-12',
    '2025-06-12',
    'Redis is the best driver for this to avoid locking the DB.',
    FALSE,
    406,
    406
),

-- Q14 (Magic Methods): 4 Answers
(
    104,
    '2025-09-27',
    '2025-09-27',
    '__construct is for object initialization.',
    FALSE,
    466,
    466
),
(
    105,
    '2025-07-11',
    '2025-07-11',
    '__invoke makes the object callable like a function.',
    FALSE,
    174,
    174
),
(
    106,
    '2025-06-20',
    '2025-06-20',
    'Single Action Controllers in Laravel use __invoke heavily.',
    FALSE,
    209,
    209
),
(
    107,
    '2025-04-23',
    '2025-04-23',
    'Be careful not to overuse magic methods; they can make code hard to trace.',
    FALSE,
    369,
    369
),

-- Q15 (Stored Procedures): 4 Answers
(
    108,
    '2025-04-06',
    '2025-04-06',
    'Stick to ORM (Eloquent) for maintainability and version control.',
    FALSE,
    4,
    4
),
(
    109,
    '2025-09-26',
    '2025-09-26',
    'Stored procedures are good for complex math or massive batch updates.',
    FALSE,
    174,
    174
),
(
    110,
    '2025-06-10',
    '2025-06-10',
    'Debugging stored procedures is a nightmare compared to PHP.',
    FALSE,
    378,
    378
),
(
    111,
    '2025-09-26',
    '2025-09-26',
    'They create vendor lock-in. Moving from T-SQL to PL/pgSQL is hard.',
    FALSE,
    79,
    79
),

-- Q16 (Primary Keys): 4 Answers
(
    112,
    '2025-05-06',
    '2025-05-06',
    'Integers are faster for joins and use less space.',
    FALSE,
    240,
    240
),
(
    113,
    '2025-08-11',
    '2025-08-11',
    'UUIDs allow you to generate IDs on the client side before saving.',
    FALSE,
    176,
    176
),
(
    114,
    '2025-03-09',
    '2025-03-09',
    'UUIDs prevent enumeration attacks (guessing the next user ID).',
    FALSE,
    198,
    198
),
(
    115,
    '2025-07-01',
    '2025-07-01',
    'Use ULID or TSID if you want the benefits of UUIDs but with sorting capability.',
    FALSE,
    292,
    292
),

-- Q17 (Polymorphic): 3 Answers
(
    116,
    '2025-04-20',
    '2025-04-20',
    'You need `imageable_id` and `imageable_type` columns.',
    FALSE,
    494,
    494
),
(
    117,
    '2025-09-17',
    '2025-09-17',
    'They are flexible but referential integrity (Foreign Keys) is impossible in SQL.',
    FALSE,
    369,
    369
),
(
    118,
    '2025-04-06',
    '2025-04-06',
    'Use a mapping table if you want strict foreign keys.',
    FALSE,
    4,
    4
),

-- Q18 (Sessions): 3 Answers
(
    119,
    '2025-11-16',
    '2025-11-16',
    'Check if `session.domain` is set correctly for your subdomains.',
    FALSE,
    1,
    1
),
(
    120,
    '2025-07-29',
    '2025-07-29',
    'Make sure `session.secure` isn''t true if you are testing on HTTP.',
    FALSE,
    129,
    129
),
(
    121,
    '2025-02-21',
    '2025-02-21',
    'Sticky sessions at the load balancer level might be missing.',
    FALSE,
    28,
    28
),

-- Q19 (Seeding): 3 Answers
(
    122,
    '2025-03-24',
    '2025-03-24',
    'Only use seeders for static lookup tables (states, roles), never for dummy data.',
    FALSE,
    478,
    478
),
(
    123,
    '2025-09-30',
    '2025-09-30',
    'I use a specific `ProductionSeeder` class for safe inits.',
    FALSE,
    345,
    345
),
(
    124,
    '2025-08-31',
    '2025-08-31',
    'Never run `db:seed` without class filtering in prod, you might duplicate data.',
    FALSE,
    290,
    290
),

-- Q20 (Casts): 3 Answers
(
    125,
    '2025-11-08',
    '2025-11-08',
    'They keep your controller clean by handling formatting in the model.',
    FALSE,
    442,
    442
),
(
    126,
    '2025-10-31',
    '2025-10-31',
    'Use `AsEnumCollection` for casting JSON arrays to Enums.',
    FALSE,
    478,
    478
),
(
    127,
    '2025-09-22',
    '2025-09-22',
    'Attribute Accessors/Mutators are the old way, Casts are the new object-oriented way.',
    FALSE,
    478,
    478
),

-- Q21 (Index): 3 Answers
(
    128,
    '2025-09-28',
    '2025-09-28',
    'Index the exact column combination used in the ORDER BY.',
    FALSE,
    332,
    332
),
(
    129,
    '2025-05-13',
    '2025-05-13',
    'Include the WHERE clause columns first in a composite index.',
    FALSE,
    302,
    302
),
(
    130,
    '2024-12-01',
    '2024-12-01',
    'Direction (ASC/DESC) matters in the index definition for multi-column sorts.',
    FALSE,
    101,
    101
),

-- Q22 (SQLi): 3 Answers
(
    131,
    '2025-03-16',
    '2025-03-16',
    'Always use parameter binding `?` or named bindings `:id`.',
    FALSE,
    323,
    323
),
(
    132,
    '2025-01-14',
    '2025-01-14',
    'DB::raw does not escape data. You are responsible for it.',
    FALSE,
    438,
    438
),
(
    133,
    '2025-06-12',
    '2025-06-12',
    'Use `whereRaw` with bindings array: `whereRaw("id = ?", [$id])`.',
    FALSE,
    406,
    406
),

-- Q23 (Soft Delete): 3 Answers
(
    134,
    '2025-09-27',
    '2025-09-27',
    'Don''t forget to add the column in migration: `$table->softDeletes()`.',
    FALSE,
    466,
    466
),
(
    135,
    '2025-07-11',
    '2025-07-11',
    'Remember that unique indexes conflict with soft deletes unless handled.',
    FALSE,
    174,
    174
),
(
    136,
    '2025-06-20',
    '2025-06-20',
    'Use `withTrashed()` to query them back.',
    FALSE,
    209,
    209
),

-- Q24 (Concurrency): 3 Answers
(
    137,
    '2025-04-23',
    '2025-04-23',
    'Optimistic locking uses a version number and fails if it changed.',
    FALSE,
    369,
    369
),
(
    138,
    '2025-04-06',
    '2025-04-06',
    'Pessimistic locking uses `SELECT FOR UPDATE` to block others.',
    FALSE,
    4,
    4
),
(
    139,
    '2025-09-26',
    '2025-09-26',
    'Optimistic is better for web apps (stateless), Pessimistic for heavy background jobs.',
    FALSE,
    174,
    174
),

-- Q25 (Optimization): 3 Answers
(
    140,
    '2025-06-10',
    '2025-06-10',
    'Use `select()` to retrieve only the columns you need.',
    FALSE,
    378,
    378
),
(
    141,
    '2025-09-26',
    '2025-09-26',
    'Use `chunk()` or `cursor()` for processing large datasets.',
    FALSE,
    79,
    79
),
(
    142,
    '2025-05-06',
    '2025-05-06',
    'Avoid `count()` in loops. Calculate aggregates in the DB.',
    FALSE,
    240,
    240
),

-- Q26 (Scaling): 3 Answers
(
    143,
    '2025-08-11',
    '2025-08-11',
    'Laravel config allows defining `read` and `write` hosts.',
    FALSE,
    176,
    176
),
(
    144,
    '2025-03-09',
    '2025-03-09',
    'Watch out for "Replication Lag" where data isn''t on the read server yet.',
    FALSE,
    198,
    198
),
(
    145,
    '2025-07-01',
    '2025-07-01',
    'Use `sticky` option in database config to read-your-own-writes.',
    FALSE,
    292,
    292
),

-- Q27 (Vite): 3 Answers
(
    146,
    '2025-04-20',
    '2025-04-20',
    'Vite is significantly faster in dev (HMR).',
    FALSE,
    494,
    494
),
(
    147,
    '2025-09-17',
    '2025-09-17',
    'Webpack is more stable for legacy complex builds.',
    FALSE,
    369,
    369
),
(
    148,
    '2025-04-06',
    '2025-04-06',
    'Vite uses native ES modules.',
    FALSE,
    4,
    4
),

-- Q28 (Headers): 3 Answers
(
    149,
    '2025-11-16',
    '2025-11-16',
    'CSP (Content Security Policy) is the most powerful one.',
    FALSE,
    1,
    1
),
(
    150,
    '2025-07-29',
    '2025-07-29',
    'HSTS enforces HTTPS connections.',
    FALSE,
    129,
    129
),
(
    151,
    '2025-02-21',
    '2025-02-21',
    'X-Frame-Options prevents clickjacking.',
    FALSE,
    28,
    28
),

-- Q29 (DI): 3 Answers
(
    152,
    '2025-03-24',
    '2025-03-24',
    'It decouples your classes from their dependencies.',
    FALSE,
    478,
    478
),
(
    153,
    '2025-09-30',
    '2025-09-30',
    'It makes unit testing easier by allowing mocking.',
    FALSE,
    345,
    345
),
(
    154,
    '2025-08-31',
    '2025-08-31',
    'Binding interfaces to concrete classes is the main power.',
    FALSE,
    290,
    290
),

-- Q30 (Tests): 3 Answers
(
    155,
    '2025-11-08',
    '2025-11-08',
    'Unit tests are fast and check logic in isolation.',
    FALSE,
    442,
    442
),
(
    156,
    '2025-10-31',
    '2025-10-31',
    'Feature tests check the entire request lifecycle (HTTP to DB).',
    FALSE,
    478,
    478
),
(
    157,
    '2025-09-22',
    '2025-09-22',
    'Use Feature tests for controllers and API endpoints.',
    FALSE,
    478,
    478
),

-- Q31 (Normalization): 3 Answers
(
    158,
    '2025-09-28',
    '2025-09-28',
    'Denormalize when you need read performance for aggregates.',
    FALSE,
    332,
    332
),
(
    159,
    '2025-05-13',
    '2025-05-13',
    'Avoid joins by storing count/sum columns on the parent.',
    FALSE,
    302,
    302
),
(
    160,
    '2024-12-01',
    '2024-12-01',
    'Only do it after you have proven a bottleneck exists.',
    FALSE,
    101,
    101
),

-- Q32 (Frontend Sec): 3 Answers
(
    161,
    '2025-03-16',
    '2025-03-16',
    'Always sanitize data using `{{ }}` syntax in Blade.',
    FALSE,
    323,
    323
),
(
    162,
    '2025-01-14',
    '2025-01-14',
    'Use `@csrf` directive in every form.',
    FALSE,
    438,
    438
),
(
    163,
    '2025-06-12',
    '2025-06-12',
    'Don''t use the `!! !!` unescaped syntax for user content.',
    FALSE,
    406,
    406
),

-- Q33 (Versioning): 3 Answers
(
    164,
    '2025-09-27',
    '2025-09-27',
    'Header versioning keeps URLs clean.',
    FALSE,
    466,
    466
),
(
    165,
    '2025-07-11',
    '2025-07-11',
    'URL versioning (v1/users) is easiest for developers to explore.',
    FALSE,
    174,
    174
),
(
    166,
    '2025-06-20',
    '2025-06-20',
    'Media Type versioning is the most RESTful but complex.',
    FALSE,
    209,
    209
),

-- Q34 (Queue): 3 Answers
(
    167,
    '2025-04-23',
    '2025-04-23',
    'Set `tries` and `timeout` on the Job class.',
    FALSE,
    369,
    369
),
(
    168,
    '2025-04-06',
    '2025-04-06',
    'Use a Dead Letter Queue (failed_jobs table) to inspect issues.',
    FALSE,
    4,
    4
),
(
    169,
    '2025-09-26',
    '2025-09-26',
    'Horizon is great for monitoring Redis queues.',
    FALSE,
    174,
    174
),

-- Q35 (Composite): 3 Answers
(
    170,
    '2025-06-10',
    '2025-06-10',
    'Composite keys are great for pivot tables.',
    FALSE,
    378,
    378
),
(
    171,
    '2025-09-26',
    '2025-09-26',
    'Eloquent support for composite keys requires extra traits.',
    FALSE,
    79,
    79
),
(
    172,
    '2025-05-06',
    '2025-05-06',
    'It saves space but complicates relationships.',
    FALSE,
    240,
    240
),

-- Q36 (Git): 3 Answers
(
    173,
    '2025-08-11',
    '2025-08-11',
    'Trunk-based is better for CI/CD and fast iteration.',
    FALSE,
    176,
    176
),
(
    174,
    '2025-03-09',
    '2025-03-09',
    'Git Flow is safer for traditional release versions.',
    FALSE,
    198,
    198
),
(
    175,
    '2025-07-01',
    '2025-07-01',
    'Feature branches should be short-lived.',
    FALSE,
    292,
    292
),

-- Q37 (Docker): 3 Answers
(
    176,
    '2025-04-20',
    '2025-04-20',
    'Use Laravel Sail for an easy Docker setup.',
    FALSE,
    494,
    494
),
(
    177,
    '2025-09-17',
    '2025-09-17',
    'Docker Compose ensures everyone has the same PHP version.',
    FALSE,
    369,
    369
),
(
    178,
    '2025-04-06',
    '2025-04-06',
    'Bind mounts allow you to edit code locally while running inside the container.',
    FALSE,
    4,
    4
),

-- Q38 (Timezones): 3 Answers
(
    179,
    '2025-11-16',
    '2025-11-16',
    'Store everything in UTC in the database.',
    FALSE,
    1,
    1
),
(
    180,
    '2025-07-29',
    '2025-07-29',
    'Convert to user timezone only at the presentation layer (View/API resource).',
    FALSE,
    129,
    129
),
(
    181,
    '2025-02-21',
    '2025-02-21',
    'Laravel handles this conversion automatically if configured.',
    FALSE,
    28,
    28
),

-- Q39 (Load Balancing): 3 Answers
(
    182,
    '2025-03-24',
    '2025-03-24',
    'Use a centralized session store like Redis.',
    FALSE,
    478,
    478
),
(
    183,
    '2025-09-30',
    '2025-09-30',
    'Avoid file-based sessions on multiple servers.',
    FALSE,
    345,
    345
),
(
    184,
    '2025-08-31',
    '2025-08-31',
    'Sticky sessions on the load balancer are a fallback.',
    FALSE,
    290,
    290
),

-- Q40 (Legacy): 3 Answers
(
    185,
    '2025-11-08',
    '2025-11-08',
    '1. Set up tests. 2. Linting. 3. Static Analysis.',
    FALSE,
    442,
    442
),
(
    186,
    '2025-10-31',
    '2025-10-31',
    'Don''t rewrite from scratch. Refactor incrementally.',
    FALSE,
    478,
    478
),
(
    187,
    '2025-09-22',
    '2025-09-22',
    'Add a `docker-compose.yml` to standardize the environment.',
    FALSE,
    478,
    478
),

-- Q41 (Events): 3 Answers
(
    188,
    '2025-09-28',
    '2025-09-28',
    'Use Observers to group model events.',
    FALSE,
    332,
    332
),
(
    189,
    '2025-05-13',
    '2025-05-13',
    'Events are great for sending emails or logging, keeping models clean.',
    FALSE,
    302,
    302
),
(
    190,
    '2024-12-01',
    '2024-12-01',
    'Be careful of infinite loops if an event updates the model again.',
    FALSE,
    101,
    101
),

-- Q42 (Validation): 3 Answers
(
    191,
    '2025-03-16',
    '2025-03-16',
    'Form Requests are best for controllers.',
    FALSE,
    323,
    323
),
(
    192,
    '2025-01-14',
    '2025-01-14',
    'Validator facade is good for inline checks inside services.',
    FALSE,
    438,
    438
),
(
    193,
    '2025-06-12',
    '2025-06-12',
    'Custom rule classes make complex validation reusable.',
    FALSE,
    406,
    406
),

-- Q43 (Test DB): 3 Answers
(
    194,
    '2025-09-27',
    '2025-09-27',
    'In-memory SQLite is fast but lacks features like FK constraints sometimes.',
    FALSE,
    466,
    466
),
(
    195,
    '2025-07-11',
    '2025-07-11',
    'Dockerized MySQL for tests is slower but guarantees compatibility.',
    FALSE,
    174,
    174
),
(
    196,
    '2025-06-20',
    '2025-06-20',
    'Use the `RefreshDatabase` trait to reset state.',
    FALSE,
    209,
    209
),

-- Q44 (Views): 3 Answers
(
    197,
    '2025-04-23',
    '2025-04-23',
    'Use Views for complex reporting queries.',
    FALSE,
    369,
    369
),
(
    198,
    '2025-04-06',
    '2025-04-06',
    'Views read-only nature makes them safe for analytics.',
    FALSE,
    4,
    4
),
(
    199,
    '2025-09-26',
    '2025-09-26',
    'You can create an Eloquent model for a View just like a Table.',
    FALSE,
    174,
    174
),

-- Q45 (God Object): 3 Answers
(
    200,
    '2025-06-10',
    '2025-06-10',
    'Identify classes with too many responsibilities (SRP violation).',
    FALSE,
    378,
    378
),
(
    201,
    '2025-09-26',
    '2025-09-26',
    'Extract services and logic into dedicated classes.',
    FALSE,
    79,
    79
),
(
    202,
    '2025-05-06',
    '2025-05-06',
    'Use Traits to break up code, but be careful not to hide complexity.',
    FALSE,
    240,
    240
),

-- Q46 (Auth): 3 Answers
(
    203,
    '2025-08-11',
    '2025-08-11',
    'Policies are for Model resource logic.',
    FALSE,
    176,
    176
),
(
    204,
    '2025-03-09',
    '2025-03-09',
    'Gates are for generic actions.',
    FALSE,
    198,
    198
),
(
    205,
    '2025-07-01',
    '2025-07-01',
    'Register them in the `AuthServiceProvider`.',
    FALSE,
    292,
    292
),

-- Q47 (Logging): 3 Answers
(
    206,
    '2025-04-20',
    '2025-04-20',
    'Log in JSON format for easy parsing.',
    FALSE,
    494,
    494
),
(
    207,
    '2025-09-17',
    '2025-09-17',
    'Use correlation IDs to trace requests.',
    FALSE,
    369,
    369
),
(
    208,
    '2025-04-06',
    '2025-04-06',
    'Don''t log sensitive info (PII/Passwords)!',
    FALSE,
    4,
    4
),

-- Q48 (Profiling): 3 Answers
(
    209,
    '2025-11-16',
    '2025-11-16',
    'Blackfire.io is amazing for profiling.',
    FALSE,
    1,
    1
),
(
    210,
    '2025-07-29',
    '2025-07-29',
    'Xdebug with KCacheGrind.',
    FALSE,
    129,
    129
),
(
    211,
    '2025-02-21',
    '2025-02-21',
    'Laravel Telescope is good for local request inspection.',
    FALSE,
    28,
    28
),

-- ==========================================================
-- COMMENTS (IDs 212-311) (100 Items)
-- ==========================================================
-- General comments distributed across the questions/answers
(
    212,
    '2025-09-26',
    '2025-09-26',
    'This saved my day!',
    FALSE,
    466,
    466
),
(
    213,
    '2025-05-06',
    '2025-05-06',
    'I disagree, this approach is risky.',
    FALSE,
    174,
    174
),
(
    214,
    '2025-08-11',
    '2025-08-11',
    'Can you explain why?',
    FALSE,
    209,
    209
),
(
    215,
    '2025-03-09',
    '2025-03-09',
    'Thanks for the clear explanation.',
    FALSE,
    369,
    369
),
(
    216,
    '2025-07-01',
    '2025-07-01',
    'Does this work in Laravel 10?',
    FALSE,
    4,
    4
),
(
    217,
    '2025-04-20',
    '2025-04-20',
    'Yes, it works perfectly.',
    FALSE,
    174,
    174
),
(
    218,
    '2025-09-17',
    '2025-09-17',
    'Great tip.',
    FALSE,
    378,
    378
),
(
    219,
    '2025-04-06',
    '2025-04-06',
    'I usually use a package for this.',
    FALSE,
    79,
    79
),
(
    220,
    '2025-11-16',
    '2025-11-16',
    'Which package?',
    FALSE,
    240,
    240
),
(
    221,
    '2025-07-29',
    '2025-07-29',
    'Check Spatie packages.',
    FALSE,
    176,
    176
),
(
    222,
    '2025-02-21',
    '2025-02-21',
    'Performance is key here.',
    FALSE,
    198,
    198
),
(
    223,
    '2025-03-24',
    '2025-03-24',
    'I had issues with memory limits.',
    FALSE,
    292,
    292
),
(
    224,
    '2025-09-30',
    '2025-09-30',
    'Increase memory_limit in php.ini.',
    FALSE,
    494,
    494
),
(
    225,
    '2025-08-31',
    '2025-08-31',
    'Don''t do that on shared hosting.',
    FALSE,
    369,
    369
),
(
    226,
    '2025-11-08',
    '2025-11-08',
    'Docker is the solution.',
    FALSE,
    4,
    4
),
(
    227,
    '2025-10-31',
    '2025-10-31',
    'What about production?',
    FALSE,
    1,
    1
),
(
    228,
    '2025-09-22',
    '2025-09-22',
    'Use Kubernetes.',
    FALSE,
    129,
    129
),
(
    229,
    '2025-09-28',
    '2025-09-28',
    'Overkill for small apps.',
    FALSE,
    28,
    28
),
(
    230,
    '2025-05-13',
    '2025-05-13',
    'Agreed.',
    FALSE,
    478,
    478
),
(
    231,
    '2024-12-01',
    '2024-12-01',
    'Security first.',
    FALSE,
    345,
    345
),
(
    232,
    '2025-03-16',
    '2025-03-16',
    'Sanitize inputs!',
    FALSE,
    290,
    290
),
(
    233,
    '2025-01-14',
    '2025-01-14',
    'Prepare statements!',
    FALSE,
    442,
    442
),
(
    234,
    '2025-06-12',
    '2025-06-12',
    'SQL injection is still #1.',
    FALSE,
    478,
    478
),
(
    235,
    '2025-09-27',
    '2025-09-27',
    'Validate everything.',
    FALSE,
    478,
    478
),
(
    236,
    '2025-07-11',
    '2025-07-11',
    'Never trust users.',
    FALSE,
    332,
    332
),
(
    237,
    '2025-06-20',
    '2025-06-20',
    'Good advice.',
    FALSE,
    302,
    302
),
(
    238,
    '2025-04-23',
    '2025-04-23',
    'Testing is boring but needed.',
    FALSE,
    101,
    101
),
(
    239,
    '2025-04-06',
    '2025-04-06',
    'It saves time in the long run.',
    FALSE,
    323,
    323
),
(
    240,
    '2025-09-26',
    '2025-09-26',
    'TDD is life.',
    FALSE,
    438,
    438
),
(
    241,
    '2025-06-10',
    '2025-06-10',
    'I struggle with mocking.',
    FALSE,
    406,
    406
),
(
    242,
    '2025-09-26',
    '2025-09-26',
    'Mockery is powerful.',
    FALSE,
    466,
    466
),
(
    243,
    '2025-05-06',
    '2025-05-06',
    'Read the docs.',
    FALSE,
    174,
    174
),
(
    244,
    '2025-08-11',
    '2025-08-11',
    'RTFM.',
    FALSE,
    209,
    209
),
(
    245,
    '2025-03-09',
    '2025-03-09',
    'Be nice.',
    FALSE,
    369,
    369
),
(
    246,
    '2025-07-01',
    '2025-07-01',
    'StackOverflow has this answer.',
    FALSE,
    4,
    4
),
(
    247,
    '2025-04-20',
    '2025-04-20',
    'Link?',
    FALSE,
    174,
    174
),
(
    248,
    '2025-09-17',
    '2025-09-17',
    'Google it.',
    FALSE,
    378,
    378
),
(
    249,
    '2025-04-06',
    '2025-04-06',
    'Not helpful.',
    FALSE,
    79,
    79
),
(
    250,
    '2025-11-16',
    '2025-11-16',
    'Refactoring is hard.',
    FALSE,
    240,
    240
),
(
    251,
    '2025-07-29',
    '2025-07-29',
    'One step at a time.',
    FALSE,
    176,
    176
),
(
    252,
    '2025-02-21',
    '2025-02-21',
    'Legacy code is scary.',
    FALSE,
    198,
    198
),
(
    253,
    '2025-03-24',
    '2025-03-24',
    'Write tests first.',
    FALSE,
    292,
    292
),
(
    254,
    '2025-09-30',
    '2025-09-30',
    'Cover your bases.',
    FALSE,
    494,
    494
),
(
    255,
    '2025-08-31',
    '2025-08-31',
    'CI/CD helps.',
    FALSE,
    369,
    369
),
(
    256,
    '2025-11-08',
    '2025-11-08',
    'Deploy on Fridays!',
    FALSE,
    4,
    4
),
(
    257,
    '2025-10-31',
    '2025-10-31',
    'No! Never deploy on Fridays.',
    FALSE,
    1,
    1
),
(
    258,
    '2025-09-22',
    '2025-09-22',
    'Why not?',
    FALSE,
    129,
    129
),
(
    259,
    '2025-09-28',
    '2025-09-28',
    'Because weekend support.',
    FALSE,
    28,
    28
),
(
    260,
    '2025-05-13',
    '2025-05-13',
    'Ah, makes sense.',
    FALSE,
    478,
    478
),
(
    261,
    '2024-12-01',
    '2024-12-01',
    'I deploy whenever.',
    FALSE,
    345,
    345
),
(
    262,
    '2025-03-16',
    '2025-03-16',
    'Brave soul.',
    FALSE,
    290,
    290
),
(
    263,
    '2025-01-14',
    '2025-01-14',
    'Or foolish.',
    FALSE,
    442,
    442
),
(
    264,
    '2025-06-12',
    '2025-06-12',
    'Depends on test coverage.',
    FALSE,
    478,
    478
),
(
    265,
    '2025-09-27',
    '2025-09-27',
    '100% coverage or nothing.',
    FALSE,
    478,
    478
),
(
    266,
    '2025-07-11',
    '2025-07-11',
    'Coverage is a vanity metric.',
    FALSE,
    332,
    332
),
(
    267,
    '2025-06-20',
    '2025-06-20',
    'True, test critical paths.',
    FALSE,
    302,
    302
),
(
    268,
    '2025-04-23',
    '2025-04-23',
    'Happy path.',
    FALSE,
    101,
    101
),
(
    269,
    '2025-04-06',
    '2025-04-06',
    'Edge cases.',
    FALSE,
    323,
    323
),
(
    270,
    '2025-09-26',
    '2025-09-26',
    'Exceptions.',
    FALSE,
    438,
    438
),
(
    271,
    '2025-06-10',
    '2025-06-10',
    'Logs help debugging.',
    FALSE,
    406,
    406
),
(
    272,
    '2025-09-26',
    '2025-09-26',
    'Don''t log too much.',
    FALSE,
    466,
    466
),
(
    273,
    '2025-05-06',
    '2025-05-06',
    'Disk space issues.',
    FALSE,
    174,
    174
),
(
    274,
    '2025-08-11',
    '2025-08-11',
    'Rotate logs.',
    FALSE,
    209,
    209
),
(
    275,
    '2025-03-09',
    '2025-03-09',
    'Logrotate config.',
    FALSE,
    369,
    369
),
(
    276,
    '2025-07-01',
    '2025-07-01',
    'Sentry is good.',
    FALSE,
    4,
    4
),
(
    277,
    '2025-04-20',
    '2025-04-20',
    'Bugsnag too.',
    FALSE,
    174,
    174
),
(
    278,
    '2025-09-17',
    '2025-09-17',
    'Datadog for metrics.',
    FALSE,
    378,
    378
),
(
    279,
    '2025-04-06',
    '2025-04-06',
    'Expensive though.',
    FALSE,
    79,
    79
),
(
    280,
    '2025-11-16',
    '2025-11-16',
    'Worth it.',
    FALSE,
    240,
    240
),
(
    281,
    '2025-07-29',
    '2025-07-29',
    'Self-hosted solutions?',
    FALSE,
    176,
    176
),
(
    282,
    '2025-02-21',
    '2025-02-21',
    'ELK stack.',
    FALSE,
    198,
    198
),
(
    283,
    '2025-03-24',
    '2025-03-24',
    'Complex setup.',
    FALSE,
    292,
    292
),
(
    284,
    '2025-09-30',
    '2025-09-30',
    'Use Docker for ELK.',
    FALSE,
    494,
    494
),
(
    285,
    '2025-08-31',
    '2025-08-31',
    'Graylog is easier.',
    FALSE,
    369,
    369
),
(
    286,
    '2025-11-08',
    '2025-11-08',
    'Prometheus + Grafana.',
    FALSE,
    4,
    4
),
(
    287,
    '2025-10-31',
    '2025-10-31',
    'Standard for K8s.',
    FALSE,
    1,
    1
),
(
    288,
    '2025-09-22',
    '2025-09-22',
    'Visualizations are nice.',
    FALSE,
    129,
    129
),
(
    289,
    '2025-09-28',
    '2025-09-28',
    'Dashboards.',
    FALSE,
    28,
    28
),
(
    290,
    '2025-05-13',
    '2025-05-13',
    'Alerting is key.',
    FALSE,
    478,
    478
),
(
    291,
    '2024-12-01',
    '2024-12-01',
    'Wake up at 3am.',
    FALSE,
    345,
    345
),
(
    292,
    '2025-03-16',
    '2025-03-16',
    'PagerDuty.',
    FALSE,
    290,
    290
),
(
    293,
    '2025-01-14',
    '2025-01-14',
    'Opsgenie.',
    FALSE,
    442,
    442
),
(
    294,
    '2025-06-12',
    '2025-06-12',
    'Burnout is real.',
    FALSE,
    478,
    478
),
(
    295,
    '2025-09-27',
    '2025-09-27',
    'Take breaks.',
    FALSE,
    478,
    478
),
(
    296,
    '2025-07-11',
    '2025-07-11',
    'Drink water.',
    FALSE,
    332,
    332
),
(
    297,
    '2025-06-20',
    '2025-06-20',
    'Touch grass.',
    FALSE,
    302,
    302
),
(
    298,
    '2025-04-23',
    '2025-04-23',
    'Coding is fun.',
    FALSE,
    101,
    101
),
(
    299,
    '2025-04-06',
    '2025-04-06',
    'Sometimes.',
    FALSE,
    323,
    323
),
(
    300,
    '2025-09-26',
    '2025-09-26',
    'Most of the time.',
    FALSE,
    438,
    438
),
(
    301,
    '2025-06-10',
    '2025-06-10',
    'When it works.',
    FALSE,
    406,
    406
),
(
    302,
    '2025-09-26',
    '2025-09-26',
    'Which is rare.',
    FALSE,
    466,
    466
),
(
    303,
    '2025-05-06',
    '2025-05-06',
    'Debugging is pain.',
    FALSE,
    174,
    174
),
(
    304,
    '2025-08-11',
    '2025-08-11',
    'But satisfying.',
    FALSE,
    209,
    209
),
(
    305,
    '2025-03-09',
    '2025-03-09',
    'Rubber ducking helps.',
    FALSE,
    369,
    369
),
(
    306,
    '2025-07-01',
    '2025-07-01',
    'Talk to the duck.',
    FALSE,
    4,
    4
),
(
    307,
    '2025-04-20',
    '2025-04-20',
    'Quack.',
    FALSE,
    174,
    174
),
(
    308,
    '2025-09-17',
    '2025-09-17',
    'Lol.',
    FALSE,
    378,
    378
),
(
    309,
    '2025-04-06',
    '2025-04-06',
    'Code complete.',
    FALSE,
    79,
    79
),
(
    310,
    '2025-11-16',
    '2025-11-16',
    'Ship it.',
    FALSE,
    240,
    240
),
(
    311,
    '2025-07-29',
    '2025-07-29',
    'Done.',
    FALSE,
    176,
    176
);

-- Questions
INSERT INTO
    question (id, title) OVERRIDING SYSTEM VALUE
VALUES (
        1,
        'Asynchronous File Uploads: Non-blocking methods for large files?'
    ),
    (
        2,
        'Troubleshooting PostgreSQL Sequences: Why does setval() fail after manual inserts?'
    ),
    (
        3,
        'SQL JOIN vs. LEFT JOIN: When to use each for data retrieval?'
    ),
    (
        4,
        'Database Transactions: How do they enforce ACID properties and prevent conflicts?'
    ),
    (
        5,
        'Caching in Laravel: Best practices for Redis caching and invalidation tags?'
    ),
    (
        6,
        'Monolith vs. Microservices: Which architecture is better for a mid-sized e-commerce app?'
    ),
    (
        7,
        'N+1 Query Problem: How to diagnose and fix it using Eloquent eager loading?'
    ),
    (
        8,
        'Front-End Cache Invalidation: Why are my CSS changes not updating after deployment?'
    ),
    (
        9,
        'Laravel Service Providers: What is their primary role in the framework''s bootstrap process?'
    ),
    (
        10,
        'Password Security: Why are modern, slow hashing algorithms like Bcrypt preferred over MD5?'
    ),
    (
        11,
        'SQL EXISTS vs. IN: Which performs better on large tables and why?'
    ),
    (
        12,
        'Database Migrations: Should I always wrap schema changes in database transactions?'
    ),
    (
        13,
        'API Rate Limiting: How to implement robust throttling using Laravel middleware?'
    ),
    (
        14,
        'PHP Magic Methods: Differentiating between __construct() and __invoke()?'
    ),
    (
        15,
        'Stored Procedures: Are they still relevant or should I stick to ORM methods?'
    ),
    (
        16,
        'Primary Key Choice: UUIDs vs. Auto-Incrementing Integers performance tradeoffs?'
    ),
    (
        17,
        'Polymorphic Relationships: How should I structure my database and Eloquent models for them?'
    ),
    (
        18,
        'Session Expiry Debugging: Troubleshooting intermittent session loss in a distributed environment?'
    ),
    (
        19,
        'Database Seeding: Is it ever appropriate to run `db:seed` on a live production environment?'
    ),
    (
        20,
        'Eloquent Casts: What are the advantages of using model casts for type conversion?'
    ),
    (
        21,
        'Database Indexing: Best practices for indexing columns used frequently in ORDER BY clauses?'
    ),
    (
        22,
        'SQL Injection Risk: What are the security implications of using `DB::raw()`?'
    ),
    (
        23,
        'Soft Deletion: Implementing `deleted_at` using Eloquent traits and migrations?'
    ),
    (
        24,
        'Concurrency Control: Implementing optimistic vs. pessimistic locking in an application?'
    ),
    (
        25,
        'Optimizing Eloquent: Techniques for speeding up queries without resorting to raw SQL?'
    ),
    (
        26,
        'Scaling Database Reads: Effective strategies for utilizing read/write separation in Laravel?'
    ),
    (
        27,
        'Frontend Build Tools: Comparing Webpack vs. Vite for modern Laravel applications?'
    ),
    (
        28,
        'Security Headers: Which HTTP headers should I prioritize for web application security?'
    ),
    (
        29,
        'Dependency Injection: Explaining the benefits of Laravel''s Service Container?'
    ),
    (
        30,
        'Testing Controllers: Unit testing vs. Feature testing for API endpoints?'
    ),
    (
        31,
        'Database Normalization: When is denormalization acceptable for performance gains?'
    ),
    (
        32,
        'Frontend Security: Preventing XSS and CSRF attacks in Blade templates?'
    ),
    (
        33,
        'API Versioning: Which approach (URL, Header, Media Type) is best for long-term maintenance?'
    ),
    (
        34,
        'Queue Management: Handling failed jobs and retries in the Laravel queue system?'
    ),
    (
        35,
        'Schema Design: Using composite primary keys versus a single auto-increment ID?'
    ),
    (
        36,
        'Git Workflow: Comparing Git Flow vs. Trunk-Based Development for large teams?'
    ),
    (
        37,
        'Containerization: Getting started with Docker and Docker Compose for local development?'
    ),
    (
        38,
        'Timezone Handling: Best way to store and display dates/times across different user timezones?'
    ),
    (
        39,
        'Load Balancing: Strategies for maintaining session affinity across multiple web servers?'
    ),
    (
        40,
        'Refactoring Legacy Code: What are the first three steps when taking over an old PHP project?'
    ),
    (
        41,
        'Eloquent Events: How to use Model events (like `creating` or `updating`) for domain logic?'
    ),
    (
        42,
        'Input Validation: Using Form Requests vs. Validator facade in complex scenarios?'
    ),
    (
        43,
        'Testing Databases: Mocking vs. using in-memory SQLite for testing Eloquent models?'
    ),
    (
        44,
        'Database Views: When should I use views instead of complex Eloquent queries?'
    ),
    (
        45,
        'Code Smell: Identifying and refactoring the God Object pattern in PHP?'
    ),
    (
        46,
        'Authorization Layers: Policy vs. Gate usage in Laravel for resource access?'
    ),
    (
        47,
        'Logging Best Practices: Structuring logs for easy debugging and monitoring (Monolog)?'
    ),
    (
        48,
        'Performance Bottlenecks: Tools for profiling PHP and database execution time?'
    ),
    (
        49,
        'Frontend State: Comparing Vuex/Pinia vs. local component state management?'
    ),
    (
        50,
        'NoSQL Databases: When should I choose MongoDB or Redis over PostgreSQL?'
    );

-- Answers
INSERT INTO
    answer (id, id_question) OVERRIDING SYSTEM VALUE
VALUES (51, 1),
    (52, 1),
    (53, 1),
    (54, 1),
    (55, 1),
    (56, 2),
    (57, 2),
    (58, 2),
    (59, 3),
    (60, 3),
    (61, 3),
    (62, 3),
    (63, 3),
    (64, 4),
    (65, 4),
    (66, 5),
    (67, 5),
    (68, 6),
    (69, 6),
    (70, 6),
    (71, 7),
    (72, 7),
    (73, 7),
    (74, 7),
    (75, 8),
    (76, 8),
    (77, 8),
    (78, 8),
    (79, 8),
    (80, 9),
    (81, 9),
    (82, 9),
    (83, 9),
    (84, 9),
    (85, 10),
    (86, 10),
    (87, 10),
    (88, 10),
    (89, 11),
    (90, 11),
    (91, 11),
    (92, 12),
    (93, 12),
    (94, 12),
    (95, 13),
    (96, 13),
    (97, 13),
    (98, 14),
    (99, 14),
    (100, 14),
    (101, 14),
    (102, 14),
    (103, 15),
    (104, 15),
    (105, 15),
    (106, 15),
    (107, 15),
    (108, 16),
    (109, 16),
    (110, 16),
    (111, 16),
    (112, 16),
    (113, 17),
    (114, 18),
    (115, 19),
    (116, 19),
    (117, 19),
    (118, 19),
    (119, 20),
    (120, 20),
    (121, 20),
    (122, 20),
    (123, 21),
    (124, 22),
    (125, 22),
    (126, 22),
    (127, 22),
    (128, 23),
    (129, 24),
    (130, 24),
    (131, 24),
    (132, 24),
    (133, 24),
    (134, 25),
    (135, 25),
    (136, 25),
    (137, 25),
    (138, 25),
    (139, 26),
    (140, 26),
    (141, 26),
    (142, 27),
    (143, 27),
    (144, 27),
    (145, 27),
    (146, 27),
    (147, 28),
    (148, 28),
    (149, 28),
    (150, 28),
    (151, 28),
    (152, 29),
    (153, 29),
    (154, 29),
    (155, 29),
    (156, 30),
    (157, 30),
    (158, 31),
    (159, 31),
    (160, 32),
    (161, 32),
    (162, 32),
    (163, 32),
    (164, 33),
    (165, 33),
    (166, 34),
    (167, 34),
    (168, 35),
    (169, 35),
    (170, 36),
    (171, 36),
    (172, 36),
    (173, 36),
    (174, 36),
    (175, 37),
    (176, 37),
    (177, 37),
    (178, 38),
    (179, 38),
    (180, 38),
    (181, 38),
    (182, 38),
    (183, 39),
    (184, 40),
    (185, 40),
    (186, 40),
    (187, 41),
    (188, 42),
    (189, 42),
    (190, 42),
    (191, 43),
    (192, 43),
    (193, 43),
    (194, 43),
    (195, 44),
    (196, 44),
    (197, 44),
    (198, 44),
    (199, 44),
    (200, 45),
    (201, 45),
    (202, 46),
    (203, 46),
    (204, 46),
    (205, 47),
    (206, 48),
    (207, 49),
    (208, 50),
    (209, 50),
    (210, 50),
    (211, 50);

-- Comments
INSERT INTO
    comment (
        id,
        parent_comment_id,
        parent_answer_id
    ) OVERRIDING SYSTEM VALUE
VALUES (212, NULL, 74),
    (213, NULL, 165),
    (214, NULL, 133),
    (215, NULL, 130),
    (216, NULL, 134),
    (217, NULL, 167),
    (218, NULL, 69),
    (219, NULL, 134),
    (220, NULL, 73),
    (221, NULL, 136),
    (222, NULL, 105),
    (223, NULL, 101),
    (224, NULL, 129),
    (225, NULL, 197),
    (226, NULL, 76),
    (227, NULL, 85),
    (228, NULL, 177),
    (229, NULL, 168),
    (230, NULL, 90),
    (231, NULL, 195),
    (232, NULL, 180),
    (233, NULL, 176),
    (234, NULL, 153),
    (235, NULL, 145),
    (236, NULL, 76),
    (237, NULL, 187),
    (238, NULL, 106),
    (239, NULL, 85),
    (240, NULL, 162),
    (241, NULL, 187),
    (242, NULL, 70),
    (243, NULL, 166),
    (244, NULL, 100),
    (245, NULL, 134),
    (246, NULL, 160),
    (247, NULL, 71),
    (248, NULL, 145),
    (249, NULL, 120),
    (250, NULL, 131),
    (251, NULL, 156),
    (252, NULL, 193),
    (253, NULL, 160),
    (254, NULL, 115),
    (255, NULL, 178),
    (256, NULL, 131),
    (257, NULL, 103),
    (258, NULL, 148),
    (259, NULL, 143),
    (260, NULL, 190),
    (261, NULL, 207),
    (262, NULL, 171),
    (263, NULL, 148),
    (264, NULL, 128),
    (265, NULL, 91),
    (266, NULL, 53),
    (267, NULL, 125),
    (268, NULL, 204),
    (269, NULL, 92),
    (270, NULL, 174),
    (271, NULL, 117),
    (272, NULL, 60),
    (273, NULL, 174),
    (274, NULL, 208),
    (275, NULL, 175),
    (276, NULL, 187),
    (277, NULL, 78),
    (278, NULL, 122),
    (279, NULL, 181),
    (280, NULL, 154),
    (281, NULL, 204),
    (282, NULL, 125),
    (283, NULL, 60),
    (284, NULL, 151),
    (285, NULL, 176),
    (286, NULL, 210),
    (287, NULL, 208),
    (288, NULL, 185),
    (289, NULL, 191),
    (290, NULL, 112),
    (291, NULL, 106),
    (292, NULL, 172),
    (293, NULL, 209),
    (294, NULL, 66),
    (295, NULL, 128),
    (296, NULL, 210),
    (297, NULL, 183),
    (298, NULL, 140),
    (299, NULL, 203),
    (300, NULL, 194),
    (301, NULL, 52),
    (302, NULL, 107),
    (303, NULL, 75),
    (304, NULL, 173),
    (305, NULL, 191),
    (306, NULL, 167),
    (307, NULL, 182),
    (308, NULL, 165),
    (309, NULL, 111),
    (310, NULL, 56),
    (311, NULL, 202);

-- Tags
INSERT INTO
    tag (id, name) OVERRIDING SYSTEM VALUE
VALUES (1, 'php'),
    (2, 'javascript'),
    (3, 'sql'),
    (4, 'html'),
    (5, 'css'),
    (6, 'laravel'),
    (7, 'devops'),
    (8, 'python'),
    (9, 'java'),
    (10, 'csharp');

-- content_tag (map question content ids to tags)
INSERT INTO
    content_tag (id_content, id_tag)
VALUES (1, 4),
    (1, 5),
    (1, 10),
    (2, 9),
    (3, 2),
    (3, 8),
    (3, 10),
    (4, 9),
    (4, 7),
    (5, 10),
    (5, 9),
    (6, 3),
    (6, 2),
    (7, 2),
    (7, 1),
    (7, 4),
    (8, 10),
    (8, 3),
    (8, 4),
    (9, 4),
    (9, 3),
    (10, 3),
    (11, 4),
    (12, 10),
    (13, 1),
    (13, 4),
    (14, 5),
    (15, 10),
    (16, 1),
    (17, 6),
    (17, 5),
    (18, 2),
    (19, 4),
    (19, 8),
    (20, 1),
    (21, 5),
    (21, 10),
    (22, 1),
    (22, 9),
    (23, 2),
    (24, 6),
    (25, 3),
    (26, 9),
    (27, 6),
    (27, 5),
    (27, 1),
    (28, 4),
    (28, 5),
    (28, 9),
    (29, 8),
    (29, 2),
    (29, 5),
    (30, 5),
    (31, 3),
    (32, 4),
    (33, 8),
    (33, 6),
    (33, 10),
    (34, 9),
    (35, 4),
    (35, 6),
    (36, 4),
    (36, 7),
    (36, 10),
    (37, 10),
    (38, 7),
    (39, 3),
    (39, 4),
    (39, 5),
    (40, 3),
    (41, 10),
    (42, 7),
    (42, 9),
    (42, 2),
    (43, 5),
    (44, 10),
    (45, 2),
    (45, 8),
    (45, 10),
    (46, 10),
    (46, 1),
    (47, 2),
    (47, 8),
    (48, 8),
    (49, 6),
    (49, 10),
    (50, 5);

-- Votes
INSERT INTO
    vote (
        value,
        date,
        id_voter,
        id_content
    )
VALUES ('+1', '2025-05-05', 394, 1),
    ('-1', '2025-06-19', 336, 2),
    ('-1', '2025-08-15', 33, 3),
    ('-1', '2025-04-16', 365, 4),
    ('+1', '2025-07-13', 300, 4),
    ('-1', '2025-08-08', 100, 4),
    ('+1', '2024-12-02', 463, 4),
    ('-1', '2025-08-16', 11, 4),
    ('+1', '2025-10-28', 84, 4),
    ('-1', '2025-02-16', 130, 4),
    ('-1', '2025-06-04', 351, 4),
    ('-1', '2025-04-04', 231, 4),
    ('+1', '2025-04-02', 95, 5),
    ('+1', '2025-11-03', 89, 5),
    ('-1', '2025-05-18', 85, 5),
    ('+1', '2025-08-19', 283, 5),
    ('-1', '2024-11-22', 330, 5),
    ('+1', '2025-08-07', 92, 5),
    ('+1', '2025-03-28', 148, 5),
    ('+1', '2025-08-05', 334, 6),
    ('-1', '2025-06-12', 298, 6),
    ('-1', '2025-07-13', 171, 6),
    ('+1', '2025-07-15', 136, 7),
    ('-1', '2025-04-17', 99, 7),
    ('-1', '2025-07-05', 288, 8),
    ('+1', '2025-11-09', 66, 9),
    ('+1', '2025-01-21', 89, 9),
    ('+1', '2025-06-25', 497, 9),
    ('-1', '2024-12-15', 454, 9),
    ('-1', '2024-12-10', 152, 9),
    ('-1', '2025-08-30', 13, 10),
    ('-1', '2025-11-05', 250, 10),
    ('-1', '2025-01-21', 205, 11),
    ('-1', '2025-01-30', 435, 12),
    ('-1', '2025-06-18', 416, 12),
    ('-1', '2025-10-12', 440, 12),
    ('+1', '2025-05-14', 220, 12),
    ('+1', '2025-08-30', 380, 12),
    ('+1', '2025-08-15', 11, 12),
    ('+1', '2025-02-26', 449, 12),
    ('+1', '2025-03-29', 478, 12),
    ('+1', '2025-01-03', 200, 14),
    ('-1', '2025-10-01', 427, 14),
    ('+1', '2025-10-23', 313, 14),
    ('+1', '2025-02-24', 201, 14),
    ('-1', '2025-09-11', 376, 15),
    ('+1', '2025-07-13', 234, 15),
    ('+1', '2024-12-06', 263, 15),
    ('-1', '2025-09-21', 122, 15),
    ('-1', '2025-04-24', 302, 17),
    ('-1', '2025-01-06', 487, 17),
    ('-1', '2025-08-02', 136, 17),
    ('-1', '2025-10-14', 477, 17),
    ('+1', '2024-12-24', 223, 17),
    ('+1', '2025-08-12', 379, 17),
    ('+1', '2025-09-20', 201, 17),
    ('+1', '2025-05-30', 145, 18),
    ('-1', '2025-04-15', 371, 18),
    ('-1', '2025-08-19', 317, 18),
    ('+1', '2025-04-11', 499, 18),
    ('-1', '2025-03-30', 108, 21),
    ('-1', '2025-03-05', 317, 21),
    ('-1', '2025-01-23', 206, 21),
    ('-1', '2025-06-24', 104, 21),
    ('+1', '2025-08-20', 197, 21),
    ('-1', '2025-08-15', 487, 22),
    ('-1', '2025-10-28', 237, 23),
    ('+1', '2025-06-17', 66, 24),
    ('-1', '2025-08-24', 263, 24),
    ('+1', '2024-12-30', 68, 24),
    ('+1', '2025-03-19', 241, 24),
    ('+1', '2025-06-06', 225, 24),
    ('-1', '2025-03-17', 83, 25),
    ('+1', '2025-10-03', 442, 25),
    ('-1', '2025-03-26', 96, 25),
    ('+1', '2025-08-23', 147, 26),
    ('-1', '2025-05-01', 411, 27),
    ('+1', '2024-12-24', 204, 27),
    ('+1', '2025-06-27', 230, 27),
    ('-1', '2024-11-26', 264, 27),
    ('-1', '2025-01-12', 481, 27),
    ('+1', '2025-02-06', 412, 27),
    ('-1', '2025-04-30', 492, 27),
    ('+1', '2025-05-31', 295, 28),
    ('-1', '2025-03-10', 201, 28),
    ('-1', '2025-05-06', 246, 28),
    ('-1', '2025-04-30', 420, 28),
    ('-1', '2025-01-22', 182, 29),
    ('-1', '2025-06-27', 260, 29),
    ('+1', '2025-06-17', 312, 29),
    ('-1', '2025-07-15', 22, 29),
    ('+1', '2025-06-07', 335, 29),
    ('+1', '2025-01-18', 362, 29),
    ('+1', '2025-10-27', 188, 29),
    ('-1', '2025-10-11', 125, 29),
    ('+1', '2025-01-13', 38, 30),
    ('-1', '2025-02-28', 226, 31),
    ('+1', '2024-11-24', 102, 31),
    ('+1', '2024-12-16', 161, 32),
    ('+1', '2025-10-02', 438, 32),
    ('-1', '2025-06-16', 121, 32),
    ('-1', '2025-02-10', 306, 32),
    ('+1', '2024-12-04', 56, 32),
    ('-1', '2025-09-20', 60, 32),
    ('+1', '2025-08-13', 155, 32),
    ('+1', '2024-12-26', 220, 32),
    ('-1', '2025-07-01', 118, 32),
    ('-1', '2025-07-05', 141, 32),
    ('+1', '2025-05-15', 495, 33),
    ('+1', '2025-05-02', 371, 33),
    ('-1', '2025-02-16', 280, 33),
    ('+1', '2025-09-11', 408, 33),
    ('+1', '2025-09-18', 442, 33),
    ('-1', '2024-12-01', 22, 33),
    ('+1', '2025-10-04', 287, 34),
    ('-1', '2025-11-03', 195, 34),
    ('+1', '2025-08-01', 321, 34),
    ('+1', '2025-10-16', 268, 34),
    ('-1', '2025-06-01', 388, 34),
    ('-1', '2025-09-13', 326, 34),
    ('-1', '2025-09-06', 142, 34),
    ('+1', '2025-10-06', 66, 34),
    ('-1', '2025-09-06', 215, 35),
    ('-1', '2025-01-29', 495, 35),
    ('-1', '2025-02-12', 446, 35),
    ('+1', '2025-09-03', 228, 35),
    ('+1', '2025-03-10', 434, 35),
    ('+1', '2025-06-23', 188, 35),
    ('-1', '2024-12-26', 88, 35),
    ('-1', '2025-01-04', 114, 36),
    ('-1', '2024-12-06', 23, 36),
    ('-1', '2025-09-23', 111, 36),
    ('-1', '2025-08-30', 225, 36),
    ('-1', '2025-04-10', 439, 37),
    ('-1', '2025-04-25', 27, 38),
    ('+1', '2025-01-13', 40, 38),
    ('+1', '2025-10-15', 498, 38),
    ('-1', '2025-10-22', 193, 38),
    ('+1', '2025-09-20', 493, 38),
    ('+1', '2025-08-23', 455, 39),
    ('-1', '2025-03-24', 68, 39),
    ('+1', '2024-11-26', 109, 39),
    ('-1', '2025-03-29', 371, 39),
    ('+1', '2025-11-01', 335, 39),
    ('-1', '2025-06-30', 76, 39),
    ('+1', '2025-04-13', 28, 39),
    ('+1', '2024-12-15', 4, 39),
    ('+1', '2025-08-30', 65, 39),
    ('+1', '2025-07-08', 293, 39),
    ('-1', '2025-03-24', 328, 40),
    ('-1', '2024-12-25', 151, 40),
    ('-1', '2024-12-19', 359, 40),
    ('+1', '2025-08-09', 415, 40),
    ('+1', '2025-07-11', 323, 41),
    ('+1', '2024-12-09', 412, 41),
    ('-1', '2025-05-17', 252, 41),
    ('-1', '2025-05-27', 224, 41),
    ('+1', '2025-05-08', 306, 41),
    ('+1', '2025-05-06', 16, 41),
    ('+1', '2025-08-23', 365, 41),
    ('+1', '2025-06-03', 231, 42),
    ('-1', '2025-01-15', 302, 43),
    ('-1', '2025-01-04', 41, 43),
    ('-1', '2025-05-30', 63, 43),
    ('+1', '2025-03-19', 319, 43),
    ('+1', '2024-12-13', 95, 43),
    ('-1', '2025-05-12', 166, 43),
    ('-1', '2025-09-13', 76, 43),
    ('-1', '2025-05-29', 86, 44),
    ('+1', '2025-06-28', 145, 44),
    ('+1', '2025-07-01', 480, 44),
    ('-1', '2024-11-16', 487, 44),
    ('-1', '2025-08-27', 76, 44),
    ('-1', '2025-03-01', 152, 44),
    ('+1', '2025-04-01', 268, 45),
    ('+1', '2025-08-26', 179, 47),
    ('-1', '2024-12-08', 279, 47),
    ('+1', '2025-04-12', 315, 47),
    ('+1', '2025-05-23', 18, 47),
    ('+1', '2025-01-29', 50, 47),
    ('+1', '2025-07-07', 106, 47),
    ('-1', '2025-07-07', 335, 47),
    ('+1', '2025-05-09', 133, 47),
    ('-1', '2025-10-21', 457, 48),
    ('+1', '2025-07-14', 237, 48),
    ('+1', '2024-11-19', 452, 48),
    ('+1', '2025-10-02', 254, 48),
    ('+1', '2025-05-31', 416, 49),
    ('-1', '2025-03-21', 478, 49),
    ('-1', '2025-09-21', 98, 49),
    ('-1', '2025-09-15', 41, 49),
    ('-1', '2025-02-10', 400, 49),
    ('-1', '2025-02-22', 113, 50),
    ('+1', '2025-04-29', 419, 50),
    ('-1', '2025-01-19', 202, 50),
    ('-1', '2024-11-25', 27, 50),
    ('-1', '2025-08-12', 109, 50),
    ('-1', '2025-03-06', 282, 51),
    ('+1', '2025-02-02', 448, 51),
    ('-1', '2025-10-09', 228, 51),
    ('+1', '2025-07-28', 376, 51),
    ('+1', '2025-10-19', 216, 51),
    ('-1', '2024-12-08', 112, 51),
    ('+1', '2025-01-29', 101, 53),
    ('+1', '2025-10-02', 476, 53),
    ('-1', '2025-07-20', 174, 53),
    ('-1', '2024-11-29', 20, 53),
    ('+1', '2025-07-14', 2, 53),
    ('-1', '2024-11-23', 300, 54),
    ('-1', '2025-07-20', 423, 54),
    ('+1', '2025-06-11', 283, 54),
    ('+1', '2025-07-11', 244, 54),
    ('-1', '2025-05-16', 237, 54),
    ('+1', '2025-03-06', 254, 54),
    ('+1', '2025-10-25', 261, 54),
    ('-1', '2024-12-13', 239, 55),
    ('-1', '2025-07-21', 412, 55),
    ('+1', '2025-06-22', 400, 55),
    ('+1', '2025-05-13', 158, 55),
    ('-1', '2025-07-01', 314, 55),
    ('+1', '2025-09-01', 154, 55),
    ('-1', '2025-06-11', 180, 56),
    ('-1', '2025-05-05', 46, 56),
    ('-1', '2025-10-03', 475, 56),
    ('+1', '2024-12-09', 16, 56),
    ('+1', '2025-05-20', 56, 56),
    ('-1', '2024-11-27', 490, 56),
    ('-1', '2024-12-27', 466, 56),
    ('+1', '2025-09-05', 262, 57),
    ('-1', '2025-10-14', 261, 57),
    ('+1', '2025-03-29', 70, 57),
    ('-1', '2025-06-27', 428, 57),
    ('-1', '2025-07-31', 334, 57),
    ('-1', '2025-10-14', 404, 57),
    ('-1', '2025-01-24', 141, 57),
    ('-1', '2025-01-31', 291, 57),
    ('-1', '2025-04-09', 248, 58),
    ('-1', '2025-09-20', 412, 58),
    ('+1', '2025-05-02', 489, 59),
    ('+1', '2025-08-14', 480, 60),
    ('-1', '2025-04-18', 94, 60),
    ('+1', '2025-03-15', 342, 60),
    ('-1', '2025-09-03', 325, 60),
    ('-1', '2025-01-23', 445, 60),
    ('+1', '2024-12-04', 339, 60),
    ('+1', '2025-03-22', 471, 60),
    ('-1', '2025-07-01', 14, 60),
    ('+1', '2025-02-22', 139, 61),
    ('+1', '2025-09-14', 147, 61),
    ('+1', '2025-06-13', 361, 61),
    ('-1', '2025-01-29', 293, 61),
    ('+1', '2025-05-30', 196, 62),
    ('+1', '2024-12-20', 492, 62),
    ('+1', '2025-11-02', 293, 62),
    ('-1', '2025-04-07', 234, 62),
    ('+1', '2025-09-02', 247, 63),
    ('+1', '2025-06-02', 76, 63),
    ('+1', '2025-08-25', 238, 63),
    ('+1', '2025-08-30', 70, 63),
    ('+1', '2025-10-08', 26, 63),
    ('+1', '2025-05-09', 139, 64),
    ('+1', '2025-10-27', 216, 64),
    ('-1', '2025-01-26', 413, 64),
    ('-1', '2025-03-21', 236, 65),
    ('-1', '2025-06-07', 396, 66),
    ('-1', '2025-03-27', 50, 66),
    ('+1', '2025-08-23', 486, 66),
    ('-1', '2025-07-06', 189, 66),
    ('-1', '2025-03-19', 359, 66),
    ('+1', '2024-11-23', 126, 66),
    ('+1', '2025-06-09', 410, 66),
    ('-1', '2025-08-30', 61, 66),
    ('-1', '2025-06-06', 270, 68),
    ('+1', '2025-11-07', 402, 68),
    ('-1', '2025-03-13', 292, 68),
    ('-1', '2025-03-07', 106, 69),
    ('+1', '2024-12-24', 175, 69),
    ('+1', '2025-03-18', 231, 69),
    ('-1', '2025-08-10', 34, 69),
    ('-1', '2025-07-03', 300, 69),
    ('-1', '2024-11-28', 107, 69),
    ('-1', '2025-05-31', 308, 70),
    ('-1', '2025-09-30', 337, 70),
    ('-1', '2025-03-23', 255, 70),
    ('+1', '2025-09-10', 31, 70),
    ('-1', '2025-09-14', 458, 70),
    ('+1', '2025-04-20', 336, 70),
    ('-1', '2025-11-16', 394, 71),
    ('-1', '2025-08-23', 337, 71),
    ('-1', '2025-10-22', 135, 71),
    ('+1', '2025-05-13', 346, 71),
    ('-1', '2025-01-08', 204, 71),
    ('+1', '2025-07-16', 335, 71),
    ('+1', '2025-07-23', 262, 71),
    ('-1', '2025-01-14', 485, 71),
    ('-1', '2025-10-23', 109, 71),
    ('+1', '2024-12-01', 91, 71),
    ('+1', '2025-04-09', 14, 72),
    ('+1', '2025-03-14', 342, 72),
    ('+1', '2025-02-09', 414, 72),
    ('-1', '2025-06-28', 186, 72),
    ('-1', '2025-04-22', 416, 73),
    ('-1', '2025-04-25', 469, 74),
    ('-1', '2025-06-05', 189, 75),
    ('+1', '2025-09-13', 151, 75),
    ('-1', '2025-08-09', 90, 75),
    ('-1', '2025-06-05', 251, 75),
    ('-1', '2025-01-14', 126, 75),
    ('-1', '2025-04-27', 383, 76),
    ('-1', '2025-09-10', 421, 76),
    ('+1', '2024-11-21', 250, 76),
    ('+1', '2024-11-28', 315, 76),
    ('-1', '2025-07-02', 292, 76),
    ('+1', '2025-07-30', 318, 76),
    ('-1', '2025-04-15', 198, 77),
    ('+1', '2025-04-11', 462, 77),
    ('-1', '2024-12-21', 102, 77),
    ('+1', '2025-03-19', 352, 77),
    ('+1', '2025-10-23', 192, 77),
    ('+1', '2025-06-04', 152, 78),
    ('+1', '2025-05-03', 100, 78),
    ('+1', '2025-06-12', 192, 78),
    ('-1', '2025-09-14', 439, 78),
    ('+1', '2025-02-25', 172, 81),
    ('-1', '2025-10-03', 486, 82),
    ('+1', '2024-12-03', 427, 82),
    ('-1', '2025-06-17', 46, 82),
    ('-1', '2025-07-05', 390, 82),
    ('-1', '2025-01-22', 224, 82),
    ('-1', '2025-02-26', 500, 82),
    ('-1', '2025-04-10', 20, 82),
    ('+1', '2025-08-14', 317, 82),
    ('-1', '2025-02-13', 170, 82),
    ('+1', '2025-01-09', 464, 83),
    ('-1', '2025-01-27', 331, 84),
    ('-1', '2025-05-04', 92, 84),
    ('-1', '2025-08-15', 142, 84),
    ('-1', '2025-04-30', 226, 84),
    ('+1', '2025-05-17', 256, 84),
    ('+1', '2025-05-14', 417, 84),
    ('-1', '2025-10-22', 102, 86),
    ('+1', '2025-05-06', 1, 86),
    ('-1', '2025-09-24', 321, 86),
    ('+1', '2025-07-09', 231, 86),
    ('+1', '2025-08-28', 166, 86),
    ('+1', '2025-10-07', 218, 86),
    ('-1', '2025-02-06', 339, 87),
    ('+1', '2025-03-30', 378, 87),
    ('+1', '2025-10-29', 15, 87),
    ('-1', '2025-11-11', 205, 87),
    ('-1', '2025-05-21', 128, 87),
    ('+1', '2025-11-16', 50, 87),
    ('-1', '2025-11-09', 260, 87),
    ('-1', '2025-06-29', 213, 87),
    ('+1', '2025-05-08', 447, 88),
    ('+1', '2025-09-10', 213, 88),
    ('+1', '2025-06-11', 177, 88),
    ('+1', '2025-03-26', 325, 88),
    ('+1', '2025-10-09', 178, 89),
    ('+1', '2025-10-08', 429, 89),
    ('+1', '2025-07-07', 42, 89),
    ('-1', '2025-08-17', 465, 89),
    ('+1', '2025-10-22', 328, 89),
    ('-1', '2025-03-24', 362, 89),
    ('+1', '2025-07-08', 194, 89),
    ('-1', '2024-12-04', 23, 89),
    ('-1', '2025-01-14', 98, 90),
    ('+1', '2025-05-22', 189, 90),
    ('-1', '2025-09-26', 409, 91),
    ('+1', '2025-10-10', 424, 91),
    ('-1', '2025-05-11', 172, 91),
    ('-1', '2025-09-25', 422, 91),
    ('-1', '2025-11-16', 26, 91),
    ('+1', '2025-09-12', 399, 91),
    ('-1', '2024-12-14', 374, 91),
    ('+1', '2025-05-10', 467, 91),
    ('-1', '2025-01-10', 163, 91),
    ('-1', '2025-04-13', 51, 91),
    ('+1', '2025-10-13', 158, 92),
    ('-1', '2025-01-30', 488, 92),
    ('+1', '2025-11-08', 479, 93),
    ('+1', '2025-08-26', 426, 93),
    ('-1', '2025-02-27', 159, 93),
    ('+1', '2024-12-17', 71, 93),
    ('-1', '2025-08-22', 279, 93),
    ('+1', '2025-08-11', 464, 93),
    ('-1', '2025-07-23', 164, 94),
    ('+1', '2025-05-28', 92, 94),
    ('+1', '2025-10-30', 495, 94),
    ('+1', '2025-04-18', 386, 94),
    ('-1', '2025-07-04', 431, 94),
    ('-1', '2025-05-11', 471, 96),
    ('+1', '2024-12-02', 214, 96),
    ('+1', '2024-11-21', 402, 96),
    ('-1', '2025-02-06', 365, 96),
    ('-1', '2025-04-10', 110, 96),
    ('-1', '2025-02-14', 136, 96),
    ('-1', '2024-12-16', 153, 96),
    ('-1', '2025-07-10', 381, 96),
    ('-1', '2024-12-29', 498, 97),
    ('+1', '2025-04-18', 223, 97),
    ('+1', '2025-03-25', 233, 97),
    ('+1', '2024-11-28', 304, 98),
    ('-1', '2025-01-13', 169, 98),
    ('+1', '2025-05-01', 3, 98),
    ('+1', '2025-01-09', 321, 98),
    ('-1', '2024-12-21', 260, 98),
    ('-1', '2025-04-08', 111, 98),
    ('-1', '2025-02-14', 292, 98),
    ('-1', '2025-10-16', 498, 98),
    ('+1', '2025-09-26', 229, 98),
    ('+1', '2025-05-17', 260, 99),
    ('+1', '2025-02-25', 359, 99),
    ('+1', '2025-08-09', 6, 99),
    ('+1', '2025-06-24', 201, 99),
    ('-1', '2024-12-21', 27, 99),
    ('+1', '2025-09-13', 140, 99),
    ('+1', '2025-10-26', 237, 99),
    ('+1', '2025-01-21', 346, 99),
    ('+1', '2025-08-29', 419, 99),
    ('-1', '2025-07-19', 239, 99),
    ('+1', '2025-04-19', 376, 100),
    ('-1', '2025-03-22', 105, 100),
    ('+1', '2025-04-10', 148, 100),
    ('+1', '2025-06-03', 484, 101),
    ('+1', '2025-04-15', 282, 101),
    ('-1', '2025-04-02', 418, 102),
    ('-1', '2025-05-15', 74, 102),
    ('-1', '2025-02-16', 338, 102),
    ('-1', '2025-10-24', 94, 102),
    ('-1', '2025-09-26', 436, 102),
    ('+1', '2025-08-22', 413, 102),
    ('-1', '2025-05-01', 173, 102),
    ('+1', '2025-03-23', 403, 102),
    ('-1', '2025-01-24', 136, 104),
    ('-1', '2025-05-19', 171, 104),
    ('-1', '2025-05-17', 108, 104),
    ('+1', '2025-01-11', 100, 105),
    ('+1', '2025-01-03', 319, 105),
    ('+1', '2024-11-23', 4, 105),
    ('-1', '2025-11-05', 241, 105),
    ('+1', '2025-11-01', 78, 105),
    ('+1', '2025-08-21', 41, 105),
    ('-1', '2025-01-16', 419, 105),
    ('-1', '2025-06-29', 501, 105),
    ('+1', '2025-08-24', 236, 105),
    ('-1', '2025-02-01', 52, 106),
    ('+1', '2025-06-07', 197, 106),
    ('-1', '2025-03-03', 385, 106),
    ('+1', '2025-09-30', 178, 106),
    ('+1', '2024-12-06', 228, 107),
    ('-1', '2025-07-22', 57, 107),
    ('-1', '2024-12-06', 447, 107),
    ('+1', '2025-05-04', 500, 107),
    ('-1', '2025-04-26', 26, 107),
    ('-1', '2025-01-29', 429, 107),
    ('+1', '2025-03-01', 459, 107),
    ('-1', '2025-05-23', 18, 108),
    ('+1', '2025-01-12', 311, 108),
    ('-1', '2025-09-02', 295, 108),
    ('+1', '2025-04-28', 181, 109),
    ('-1', '2025-05-27', 232, 109),
    ('-1', '2025-09-17', 298, 109),
    ('-1', '2025-09-25', 404, 109),
    ('+1', '2025-07-21', 494, 109),
    ('-1', '2025-03-16', 303, 109),
    ('-1', '2025-07-13', 97, 109),
    ('+1', '2025-06-26', 50, 109),
    ('-1', '2025-03-30', 257, 110),
    ('+1', '2024-12-23', 221, 110),
    ('+1', '2025-03-13', 362, 111),
    ('+1', '2025-01-21', 305, 111),
    ('+1', '2025-04-13', 280, 111),
    ('+1', '2025-05-12', 492, 111),
    ('+1', '2025-06-11', 370, 111),
    ('-1', '2025-07-17', 101, 111),
    ('+1', '2025-04-13', 112, 111),
    ('+1', '2025-02-12', 278, 111),
    ('+1', '2025-06-16', 371, 111),
    ('+1', '2025-04-13', 169, 112),
    ('+1', '2025-09-21', 200, 112),
    ('-1', '2024-11-30', 126, 112),
    ('+1', '2025-10-05', 235, 112),
    ('-1', '2025-11-11', 408, 113),
    ('-1', '2025-04-30', 239, 113),
    ('+1', '2025-05-04', 403, 113),
    ('-1', '2025-07-21', 95, 113),
    ('+1', '2025-08-20', 353, 113),
    ('+1', '2025-03-03', 69, 113),
    ('+1', '2025-07-02', 170, 113),
    ('+1', '2025-09-17', 497, 113),
    ('-1', '2024-12-09', 473, 113),
    ('-1', '2024-12-02', 344, 114),
    ('+1', '2025-04-16', 445, 114),
    ('-1', '2025-02-16', 169, 114),
    ('+1', '2025-06-02', 262, 114),
    ('-1', '2025-05-28', 249, 114),
    ('-1', '2025-11-12', 270, 114),
    ('+1', '2025-06-13', 85, 116),
    ('-1', '2025-07-26', 287, 116),
    ('-1', '2025-05-16', 398, 116),
    ('-1', '2025-02-04', 231, 116),
    ('+1', '2025-08-17', 35, 116),
    ('-1', '2024-12-07', 479, 116),
    ('-1', '2025-06-10', 198, 116),
    ('+1', '2025-08-13', 377, 117),
    ('-1', '2025-09-10', 203, 117),
    ('-1', '2025-08-13', 498, 117),
    ('-1', '2025-06-21', 183, 117),
    ('+1', '2024-12-27', 25, 117),
    ('+1', '2025-06-23', 129, 117),
    ('-1', '2025-02-23', 372, 117),
    ('+1', '2025-02-20', 184, 118),
    ('-1', '2025-08-25', 467, 118),
    ('-1', '2025-06-20', 66, 118),
    ('+1', '2024-12-12', 8, 119),
    ('-1', '2025-03-19', 133, 119),
    ('-1', '2025-07-25', 447, 119),
    ('+1', '2025-10-15', 476, 120),
    ('-1', '2025-02-05', 134, 120),
    ('-1', '2025-01-01', 12, 120),
    ('-1', '2024-11-29', 429, 120),
    ('-1', '2025-05-25', 446, 120),
    ('+1', '2025-04-07', 470, 120),
    ('+1', '2025-04-27', 452, 120),
    ('+1', '2025-02-26', 464, 120),
    ('-1', '2025-01-26', 284, 120),
    ('-1', '2025-10-17', 441, 120),
    ('+1', '2025-09-16', 358, 121),
    ('-1', '2025-04-19', 31, 121),
    ('+1', '2025-10-06', 255, 121),
    ('+1', '2025-11-08', 347, 121),
    ('-1', '2025-02-09', 342, 121),
    ('-1', '2025-11-08', 273, 121),
    ('+1', '2025-11-07', 241, 121),
    ('-1', '2025-06-21', 471, 121),
    ('+1', '2025-10-30', 85, 121),
    ('+1', '2025-07-23', 418, 123),
    ('+1', '2025-09-24', 452, 123),
    ('+1', '2025-09-26', 39, 123),
    ('+1', '2025-04-21', 160, 123),
    ('+1', '2025-11-07', 436, 123),
    ('-1', '2025-01-22', 322, 124),
    ('-1', '2025-08-18', 462, 124),
    ('+1', '2025-04-30', 72, 124),
    ('+1', '2025-11-15', 328, 124),
    ('+1', '2025-01-08', 148, 124),
    ('+1', '2025-05-07', 455, 124),
    ('+1', '2025-04-01', 406, 125),
    ('+1', '2025-02-27', 449, 125),
    ('-1', '2025-11-02', 429, 125),
    ('+1', '2025-09-16', 241, 125),
    ('+1', '2025-04-24', 53, 125),
    ('-1', '2024-12-17', 79, 125),
    ('+1', '2025-08-03', 14, 126),
    ('+1', '2025-08-13', 71, 126),
    ('+1', '2025-05-17', 323, 126),
    ('-1', '2025-01-17', 293, 126),
    ('-1', '2024-11-21', 45, 126),
    ('+1', '2025-05-25', 278, 126),
    ('-1', '2025-05-15', 190, 127),
    ('+1', '2025-08-09', 413, 127),
    ('-1', '2025-11-07', 430, 127),
    ('-1', '2025-05-07', 22, 128),
    ('-1', '2025-02-03', 298, 128),
    ('-1', '2025-05-31', 171, 128),
    ('+1', '2025-11-15', 488, 128),
    ('-1', '2025-01-13', 100, 128),
    ('+1', '2025-02-23', 490, 129),
    ('-1', '2025-08-22', 417, 129),
    ('+1', '2025-01-01', 465, 129),
    ('-1', '2025-11-11', 90, 129),
    ('+1', '2025-08-06', 214, 129),
    ('-1', '2025-03-25', 98, 130),
    ('+1', '2025-05-04', 170, 133),
    ('+1', '2025-09-11', 16, 133),
    ('+1', '2025-10-28', 88, 133),
    ('+1', '2025-02-12', 431, 133),
    ('-1', '2024-11-26', 230, 133),
    ('+1', '2025-10-26', 262, 134),
    ('+1', '2025-04-04', 384, 134),
    ('-1', '2025-10-09', 328, 134),
    ('-1', '2024-12-19', 359, 134),
    ('-1', '2025-03-05', 292, 134),
    ('+1', '2025-04-02', 202, 134),
    ('+1', '2025-10-14', 421, 134),
    ('-1', '2025-08-18', 78, 134),
    ('+1', '2024-12-17', 181, 135),
    ('+1', '2025-06-01', 414, 136),
    ('-1', '2025-07-01', 228, 136),
    ('+1', '2025-02-03', 375, 136),
    ('+1', '2025-05-30', 408, 136),
    ('-1', '2025-07-22', 487, 137),
    ('+1', '2025-04-25', 281, 137),
    ('+1', '2025-02-22', 193, 137),
    ('+1', '2025-01-13', 310, 137),
    ('+1', '2025-02-10', 395, 137),
    ('+1', '2025-07-30', 328, 137),
    ('-1', '2025-09-09', 134, 137),
    ('+1', '2024-12-01', 316, 137),
    ('-1', '2025-04-13', 181, 137),
    ('-1', '2025-08-21', 331, 137),
    ('-1', '2024-12-19', 491, 138),
    ('-1', '2025-04-13', 453, 138),
    ('-1', '2025-03-12', 182, 138),
    ('+1', '2025-08-02', 458, 138),
    ('-1', '2025-06-25', 190, 139),
    ('+1', '2025-05-08', 254, 139),
    ('+1', '2025-07-27', 144, 139),
    ('-1', '2025-02-21', 43, 139),
    ('-1', '2025-02-26', 460, 139),
    ('-1', '2025-05-18', 107, 140),
    ('+1', '2025-11-12', 86, 140),
    ('+1', '2024-12-05', 10, 140),
    ('-1', '2025-05-23', 381, 140),
    ('-1', '2025-11-01', 365, 140),
    ('+1', '2025-03-02', 105, 140),
    ('+1', '2025-09-14', 5, 140),
    ('-1', '2025-04-26', 138, 140),
    ('-1', '2025-01-29', 457, 140),
    ('+1', '2025-09-03', 213, 140),
    ('+1', '2025-10-13', 392, 142),
    ('+1', '2025-07-17', 332, 142),
    ('-1', '2025-01-14', 357, 142),
    ('-1', '2025-05-17', 140, 142),
    ('+1', '2025-05-22', 83, 143),
    ('+1', '2025-05-30', 315, 143),
    ('+1', '2025-09-08', 387, 143),
    ('-1', '2025-07-25', 185, 143),
    ('-1', '2024-11-21', 56, 143),
    ('+1', '2024-12-02', 256, 144),
    ('+1', '2025-05-26', 244, 144),
    ('-1', '2025-08-06', 388, 144),
    ('+1', '2025-06-03', 38, 145),
    ('+1', '2024-12-10', 433, 145),
    ('+1', '2025-04-16', 294, 145),
    ('+1', '2025-01-11', 469, 145),
    ('+1', '2025-04-13', 438, 145),
    ('+1', '2025-11-04', 228, 145),
    ('-1', '2025-02-24', 171, 145),
    ('+1', '2025-01-09', 337, 146),
    ('+1', '2024-12-11', 332, 146),
    ('+1', '2025-10-07', 339, 146),
    ('+1', '2025-06-22', 424, 146),
    ('-1', '2025-03-29', 82, 146),
    ('-1', '2025-08-26', 189, 146),
    ('-1', '2025-07-17', 31, 146),
    ('-1', '2025-02-03', 267, 146),
    ('+1', '2025-04-30', 476, 146),
    ('-1', '2025-04-29', 390, 146),
    ('+1', '2025-10-28', 6, 147),
    ('+1', '2025-03-05', 21, 147),
    ('-1', '2025-07-14', 145, 147),
    ('+1', '2025-06-17', 474, 147),
    ('-1', '2025-11-07', 41, 147),
    ('+1', '2025-08-25', 403, 148),
    ('+1', '2025-01-03', 391, 149),
    ('+1', '2025-04-25', 265, 149),
    ('-1', '2025-08-25', 476, 151),
    ('-1', '2025-01-18', 475, 151),
    ('-1', '2024-12-16', 358, 151),
    ('-1', '2025-10-30', 372, 152),
    ('+1', '2025-11-15', 422, 152),
    ('-1', '2025-07-18', 91, 152),
    ('+1', '2025-02-14', 97, 152),
    ('+1', '2024-11-28', 106, 152),
    ('+1', '2025-01-13', 437, 152),
    ('-1', '2024-12-11', 228, 153),
    ('+1', '2025-05-06', 346, 153),
    ('+1', '2025-08-03', 103, 153),
    ('-1', '2025-01-03', 399, 153),
    ('+1', '2025-07-24', 411, 154),
    ('+1', '2024-11-27', 325, 154),
    ('-1', '2025-10-22', 246, 154),
    ('-1', '2024-12-01', 259, 154),
    ('+1', '2025-10-27', 374, 154),
    ('+1', '2025-05-07', 480, 154),
    ('+1', '2025-05-09', 285, 154),
    ('+1', '2024-12-27', 334, 154),
    ('-1', '2025-07-01', 469, 154),
    ('-1', '2025-10-10', 349, 155),
    ('-1', '2024-12-29', 222, 155),
    ('-1', '2025-09-03', 474, 155),
    ('+1', '2025-09-21', 367, 155),
    ('+1', '2025-10-30', 310, 155),
    ('-1', '2025-05-02', 463, 155),
    ('-1', '2025-07-25', 198, 155),
    ('+1', '2025-04-24', 256, 155),
    ('-1', '2025-01-28', 500, 155),
    ('+1', '2025-06-07', 160, 156),
    ('+1', '2025-09-15', 12, 156),
    ('-1', '2025-11-02', 146, 156),
    ('+1', '2025-02-14', 359, 158),
    ('+1', '2025-04-09', 218, 158),
    ('+1', '2025-07-25', 475, 159),
    ('-1', '2025-05-05', 67, 159),
    ('+1', '2025-05-08', 189, 159),
    ('+1', '2024-12-25', 143, 159),
    ('-1', '2025-02-23', 231, 159),
    ('+1', '2025-02-03', 469, 159),
    ('-1', '2025-01-20', 225, 159),
    ('+1', '2025-06-05', 341, 160),
    ('+1', '2025-10-27', 306, 160),
    ('-1', '2024-12-18', 168, 160),
    ('+1', '2025-09-11', 137, 160),
    ('-1', '2025-05-20', 67, 160),
    ('-1', '2024-12-28', 243, 160),
    ('-1', '2025-11-01', 170, 160),
    ('-1', '2024-12-24', 166, 160),
    ('+1', '2025-09-20', 80, 160),
    ('+1', '2025-07-02', 130, 161),
    ('+1', '2025-06-19', 157, 161),
    ('-1', '2025-04-04', 429, 161),
    ('-1', '2025-04-27', 401, 161),
    ('+1', '2025-09-11', 483, 161),
    ('+1', '2025-04-08', 395, 162),
    ('-1', '2025-03-01', 248, 162),
    ('+1', '2025-01-12', 165, 162),
    ('+1', '2024-12-15', 344, 162),
    ('-1', '2025-04-27', 113, 162),
    ('+1', '2025-02-17', 91, 162),
    ('+1', '2025-08-12', 193, 162),
    ('-1', '2025-01-16', 140, 162),
    ('+1', '2024-12-16', 405, 163),
    ('+1', '2025-01-15', 79, 163),
    ('-1', '2024-12-28', 180, 163),
    ('+1', '2024-12-16', 256, 163),
    ('+1', '2025-05-20', 11, 163),
    ('-1', '2025-03-10', 55, 163),
    ('-1', '2025-05-30', 385, 163),
    ('-1', '2025-10-07', 262, 164),
    ('-1', '2025-08-03', 385, 164),
    ('+1', '2024-11-27', 322, 164),
    ('+1', '2025-03-21', 259, 164),
    ('-1', '2025-11-16', 248, 164),
    ('-1', '2025-11-04', 54, 164),
    ('+1', '2024-12-07', 253, 164),
    ('-1', '2025-10-04', 453, 164),
    ('-1', '2025-10-25', 155, 164),
    ('-1', '2025-08-13', 99, 164),
    ('+1', '2025-03-22', 282, 165),
    ('-1', '2025-03-31', 352, 166),
    ('-1', '2024-12-04', 359, 166),
    ('+1', '2025-10-06', 150, 166),
    ('-1', '2024-12-18', 57, 166),
    ('-1', '2025-01-26', 371, 166),
    ('-1', '2025-01-20', 63, 166),
    ('+1', '2025-04-22', 454, 166),
    ('+1', '2025-02-24', 261, 167),
    ('-1', '2025-07-06', 391, 167),
    ('-1', '2025-02-26', 208, 167),
    ('-1', '2025-04-02', 201, 167),
    ('-1', '2024-12-24', 141, 167),
    ('-1', '2025-05-15', 246, 168),
    ('-1', '2025-09-04', 334, 168),
    ('-1', '2025-02-20', 458, 168),
    ('+1', '2025-07-09', 302, 168),
    ('+1', '2025-03-22', 315, 168),
    ('+1', '2024-12-14', 131, 168),
    ('-1', '2025-05-16', 65, 168),
    ('-1', '2025-04-22', 464, 168),
    ('-1', '2025-07-29', 16, 168),
    ('+1', '2025-01-10', 55, 169),
    ('+1', '2024-11-24', 13, 169),
    ('+1', '2025-06-20', 92, 169),
    ('-1', '2025-09-01', 54, 169),
    ('+1', '2025-01-02', 269, 169),
    ('+1', '2025-09-05', 188, 169),
    ('-1', '2025-10-11', 162, 169),
    ('+1', '2025-11-15', 168, 170),
    ('+1', '2025-06-09', 184, 170),
    ('+1', '2025-05-18', 352, 170),
    ('-1', '2025-07-16', 305, 170),
    ('-1', '2025-07-02', 354, 170),
    ('+1', '2025-01-11', 330, 171),
    ('-1', '2025-11-13', 151, 171),
    ('+1', '2025-07-09', 50, 171),
    ('-1', '2025-10-29', 361, 172),
    ('-1', '2024-12-14', 259, 172),
    ('+1', '2025-10-11', 398, 172),
    ('+1', '2025-08-14', 467, 172),
    ('-1', '2025-10-25', 97, 172),
    ('-1', '2025-03-13', 351, 173),
    ('+1', '2025-06-25', 162, 173),
    ('-1', '2024-12-05', 315, 173),
    ('+1', '2025-03-25', 19, 173),
    ('+1', '2025-11-12', 125, 173),
    ('+1', '2025-06-15', 180, 173),
    ('-1', '2025-03-07', 439, 173),
    ('-1', '2025-04-14', 431, 175),
    ('+1', '2025-08-19', 472, 175),
    ('-1', '2025-08-09', 281, 175),
    ('+1', '2025-10-26', 301, 175),
    ('-1', '2025-03-24', 307, 175),
    ('-1', '2025-06-16', 9, 175),
    ('-1', '2025-09-30', 416, 175),
    ('+1', '2025-01-29', 494, 175),
    ('-1', '2024-12-27', 185, 176),
    ('-1', '2025-05-13', 306, 176),
    ('+1', '2025-06-21', 363, 177),
    ('-1', '2025-04-01', 215, 177),
    ('-1', '2025-10-31', 304, 177),
    ('+1', '2025-08-27', 465, 177),
    ('-1', '2025-04-30', 299, 177),
    ('+1', '2025-07-14', 446, 178),
    ('+1', '2025-06-25', 55, 179),
    ('-1', '2025-02-23', 87, 179),
    ('+1', '2025-05-27', 322, 179),
    ('-1', '2025-01-18', 277, 179),
    ('-1', '2025-05-09', 14, 179),
    ('+1', '2025-10-20', 65, 179),
    ('+1', '2025-06-25', 489, 180),
    ('-1', '2025-03-24', 354, 180),
    ('+1', '2025-10-03', 196, 180),
    ('-1', '2025-08-05', 439, 181),
    ('-1', '2025-05-27', 101, 181),
    ('+1', '2025-07-04', 158, 181),
    ('-1', '2025-08-14', 86, 181),
    ('+1', '2025-03-23', 25, 182),
    ('-1', '2025-06-08', 356, 182),
    ('-1', '2025-11-06', 100, 182),
    ('+1', '2025-03-26', 456, 183),
    ('+1', '2025-05-05', 202, 183),
    ('+1', '2024-11-24', 479, 183),
    ('-1', '2025-01-19', 60, 184),
    ('-1', '2025-02-25', 404, 184),
    ('-1', '2025-05-16', 144, 184),
    ('-1', '2025-02-09', 445, 185),
    ('+1', '2025-10-09', 341, 185),
    ('-1', '2025-09-30', 296, 185),
    ('+1', '2025-09-20', 78, 185),
    ('+1', '2025-06-26', 70, 185),
    ('+1', '2024-11-18', 129, 185),
    ('-1', '2025-03-01', 283, 185),
    ('-1', '2025-03-28', 254, 185),
    ('+1', '2025-10-18', 74, 185),
    ('-1', '2025-07-04', 237, 185),
    ('-1', '2025-10-03', 58, 187),
    ('+1', '2025-05-16', 456, 187),
    ('-1', '2025-02-09', 244, 187),
    ('-1', '2025-01-24', 8, 187),
    ('+1', '2025-06-10', 441, 187),
    ('-1', '2025-04-07', 98, 187),
    ('+1', '2025-09-20', 490, 187),
    ('-1', '2025-08-18', 384, 187),
    ('+1', '2025-03-30', 500, 188),
    ('-1', '2025-07-04', 400, 188),
    ('+1', '2025-10-27', 303, 189),
    ('+1', '2025-04-12', 216, 189),
    ('+1', '2025-06-17', 87, 190),
    ('+1', '2025-01-04', 463, 190),
    ('-1', '2025-03-05', 164, 190),
    ('-1', '2025-10-13', 38, 190),
    ('+1', '2025-08-10', 336, 191),
    ('+1', '2024-11-22', 305, 191),
    ('+1', '2025-01-07', 439, 191),
    ('-1', '2025-09-22', 350, 191),
    ('+1', '2025-06-26', 76, 192),
    ('-1', '2025-05-03', 272, 192),
    ('+1', '2025-10-26', 241, 192),
    ('+1', '2025-07-06', 60, 192),
    ('-1', '2025-05-14', 278, 192),
    ('+1', '2025-08-27', 273, 193),
    ('+1', '2025-09-20', 131, 193),
    ('+1', '2025-06-17', 375, 193),
    ('+1', '2025-03-13', 448, 193),
    ('+1', '2025-09-04', 222, 193),
    ('-1', '2025-11-09', 274, 194),
    ('-1', '2025-08-21', 94, 194),
    ('-1', '2024-12-31', 485, 194),
    ('+1', '2025-01-14', 39, 194),
    ('+1', '2025-04-19', 213, 194),
    ('+1', '2025-04-04', 175, 194),
    ('-1', '2025-10-13', 235, 194),
    ('+1', '2025-07-31', 459, 195),
    ('+1', '2025-10-12', 429, 195),
    ('-1', '2025-05-07', 482, 197),
    ('+1', '2025-04-20', 52, 197),
    ('-1', '2025-06-12', 435, 197),
    ('-1', '2025-03-30', 282, 197),
    ('-1', '2025-03-26', 249, 198),
    ('-1', '2025-09-01', 300, 198),
    ('+1', '2024-11-22', 72, 198),
    ('+1', '2025-04-22', 227, 198),
    ('+1', '2025-05-05', 464, 198),
    ('-1', '2025-07-01', 149, 198),
    ('+1', '2025-10-01', 87, 198),
    ('-1', '2025-08-31', 281, 199),
    ('+1', '2025-08-20', 249, 199),
    ('+1', '2025-06-14', 286, 199),
    ('+1', '2025-08-31', 314, 200),
    ('-1', '2025-05-25', 267, 200),
    ('-1', '2025-09-10', 196, 200),
    ('+1', '2025-09-11', 466, 200),
    ('-1', '2025-09-16', 113, 200),
    ('-1', '2024-12-11', 247, 201),
    ('-1', '2025-02-14', 433, 201),
    ('-1', '2025-04-20', 288, 202),
    ('-1', '2025-09-02', 456, 202),
    ('-1', '2025-01-11', 149, 202),
    ('+1', '2025-11-16', 305, 202),
    ('-1', '2025-03-16', 71, 202),
    ('-1', '2025-02-03', 223, 202),
    ('+1', '2025-05-01', 49, 202),
    ('+1', '2025-05-01', 191, 202),
    ('+1', '2025-07-30', 372, 203),
    ('+1', '2025-07-18', 94, 203),
    ('+1', '2025-06-09', 420, 203),
    ('+1', '2025-09-03', 19, 203),
    ('+1', '2025-10-05', 86, 204),
    ('+1', '2024-11-26', 283, 204),
    ('+1', '2025-04-04', 305, 204),
    ('-1', '2025-01-26', 406, 204),
    ('-1', '2025-03-29', 191, 204),
    ('+1', '2025-01-27', 101, 204),
    ('-1', '2025-05-02', 417, 204),
    ('-1', '2025-08-03', 168, 204),
    ('-1', '2025-03-30', 493, 204),
    ('-1', '2025-11-09', 302, 205),
    ('-1', '2025-01-29', 312, 205),
    ('+1', '2025-02-26', 456, 205),
    ('-1', '2025-06-30', 118, 205),
    ('+1', '2025-07-24', 19, 205),
    ('+1', '2025-10-22', 18, 205),
    ('+1', '2025-10-25', 82, 205),
    ('+1', '2025-05-03', 417, 205),
    ('-1', '2025-11-10', 455, 205),
    ('+1', '2025-11-14', 289, 205),
    ('+1', '2025-01-21', 385, 206),
    ('+1', '2025-05-07', 40, 206),
    ('-1', '2025-02-12', 399, 206),
    ('+1', '2025-09-16', 219, 206),
    ('+1', '2024-12-30', 299, 206),
    ('-1', '2025-05-22', 205, 206),
    ('+1', '2025-09-19', 277, 206),
    ('+1', '2025-08-15', 123, 207),
    ('-1', '2024-12-17', 397, 207),
    ('+1', '2025-07-02', 233, 207),
    ('-1', '2025-06-04', 412, 207),
    ('-1', '2025-08-07', 486, 207),
    ('+1', '2025-11-08', 243, 207),
    ('+1', '2025-02-09', 209, 207),
    ('-1', '2025-08-03', 109, 207),
    ('+1', '2025-03-27', 354, 207),
    ('+1', '2025-08-08', 241, 207),
    ('+1', '2024-11-18', 443, 208),
    ('-1', '2025-06-01', 304, 209),
    ('-1', '2025-08-27', 303, 209),
    ('+1', '2025-02-15', 362, 209),
    ('-1', '2025-10-20', 402, 209),
    ('+1', '2025-04-11', 277, 209),
    ('+1', '2025-02-09', 29, 209),
    ('+1', '2025-01-23', 437, 210),
    ('+1', '2025-02-03', 301, 210),
    ('+1', '2025-03-17', 498, 210),
    ('-1', '2025-11-14', 109, 210),
    ('-1', '2025-02-10', 336, 210),
    ('-1', '2024-12-11', 51, 211),
    ('-1', '2025-05-29', 328, 211),
    ('-1', '2025-01-13', 323, 211),
    ('-1', '2025-05-03', 264, 211),
    ('+1', '2025-02-09', 182, 212),
    ('-1', '2025-01-26', 130, 212),
    ('-1', '2025-06-08', 154, 212),
    ('+1', '2024-12-12', 248, 212),
    ('+1', '2025-07-03', 23, 212),
    ('+1', '2025-08-06', 458, 212),
    ('+1', '2025-11-16', 490, 212),
    ('-1', '2025-07-12', 491, 213),
    ('+1', '2025-09-23', 300, 213),
    ('+1', '2025-10-02', 316, 214),
    ('+1', '2025-03-25', 239, 214),
    ('+1', '2024-12-06', 290, 214),
    ('+1', '2025-03-15', 400, 214),
    ('+1', '2025-02-03', 498, 214),
    ('+1', '2025-04-26', 8, 215),
    ('+1', '2025-04-04', 476, 215),
    ('-1', '2024-11-26', 443, 215),
    ('-1', '2025-02-25', 455, 215),
    ('-1', '2025-07-08', 48, 215),
    ('-1', '2025-03-14', 480, 215),
    ('+1', '2025-09-18', 71, 215),
    ('-1', '2025-06-02', 314, 215),
    ('+1', '2025-06-02', 379, 216),
    ('+1', '2025-09-22', 490, 216),
    ('-1', '2025-06-10', 341, 216),
    ('-1', '2025-11-12', 97, 216),
    ('+1', '2025-09-09', 183, 217),
    ('-1', '2025-08-15', 247, 217),
    ('-1', '2025-09-14', 386, 217),
    ('+1', '2025-09-02', 485, 217),
    ('+1', '2025-07-23', 11, 217),
    ('+1', '2025-11-06', 299, 217),
    ('-1', '2025-04-20', 408, 217),
    ('+1', '2025-03-16', 58, 217),
    ('+1', '2025-05-26', 157, 218),
    ('+1', '2025-01-29', 446, 218),
    ('+1', '2025-03-15', 421, 218),
    ('-1', '2025-08-02', 287, 219),
    ('-1', '2025-01-19', 337, 219),
    ('-1', '2024-11-28', 81, 219),
    ('+1', '2025-01-08', 215, 219),
    ('-1', '2025-04-27', 74, 219),
    ('+1', '2025-03-31', 266, 219),
    ('-1', '2025-07-21', 418, 219),
    ('+1', '2025-05-16', 212, 220),
    ('-1', '2025-04-29', 74, 220),
    ('-1', '2025-11-16', 175, 221),
    ('+1', '2025-03-23', 292, 222),
    ('-1', '2025-03-25', 229, 222),
    ('-1', '2025-02-18', 84, 222),
    ('+1', '2025-02-27', 418, 222),
    ('-1', '2025-11-12', 319, 222),
    ('+1', '2025-09-30', 10, 222),
    ('-1', '2025-04-20', 326, 222),
    ('-1', '2025-08-09', 338, 222),
    ('-1', '2025-08-12', 401, 223),
    ('-1', '2025-11-11', 10, 223),
    ('-1', '2025-06-15', 261, 223),
    ('-1', '2025-02-22', 427, 224),
    ('+1', '2025-05-14', 443, 224),
    ('-1', '2025-06-14', 312, 225),
    ('-1', '2025-01-15', 415, 225),
    ('+1', '2025-03-19', 273, 225),
    ('+1', '2025-01-12', 462, 225),
    ('+1', '2025-10-15', 97, 225),
    ('+1', '2024-12-27', 169, 225),
    ('-1', '2025-06-25', 467, 225),
    ('+1', '2024-12-09', 404, 225),
    ('-1', '2025-07-17', 277, 225),
    ('+1', '2025-03-29', 399, 226),
    ('-1', '2025-01-20', 331, 226),
    ('-1', '2025-03-26', 58, 226),
    ('-1', '2025-09-12', 157, 226),
    ('+1', '2025-05-07', 272, 226),
    ('-1', '2025-07-10', 18, 226),
    ('-1', '2025-01-21', 127, 227),
    ('+1', '2025-09-12', 427, 227),
    ('-1', '2025-07-10', 336, 228),
    ('+1', '2024-12-05', 115, 228),
    ('-1', '2025-02-24', 91, 228),
    ('-1', '2024-12-09', 24, 228),
    ('-1', '2025-09-17', 445, 228),
    ('+1', '2025-06-15', 292, 228),
    ('+1', '2025-02-02', 316, 228),
    ('-1', '2025-05-18', 357, 229),
    ('-1', '2024-12-25', 100, 229),
    ('-1', '2025-03-20', 228, 229),
    ('-1', '2025-02-27', 276, 229),
    ('-1', '2025-01-21', 489, 229),
    ('+1', '2025-05-24', 43, 229),
    ('-1', '2024-12-22', 239, 229),
    ('+1', '2024-11-27', 292, 230),
    ('-1', '2025-03-25', 412, 230),
    ('-1', '2025-02-10', 54, 230),
    ('-1', '2024-11-22', 71, 231),
    ('-1', '2025-05-28', 302, 231),
    ('-1', '2025-02-20', 417, 231),
    ('+1', '2025-07-28', 484, 231),
    ('+1', '2025-01-28', 162, 231),
    ('-1', '2025-09-08', 397, 231),
    ('-1', '2025-05-31', 9, 231),
    ('+1', '2024-12-11', 431, 231),
    ('+1', '2024-12-02', 365, 232),
    ('+1', '2025-02-16', 434, 232),
    ('-1', '2025-08-04', 484, 232),
    ('-1', '2025-09-15', 270, 232),
    ('+1', '2025-07-09', 180, 232),
    ('-1', '2025-01-11', 23, 232),
    ('-1', '2025-01-03', 301, 232),
    ('-1', '2025-09-11', 256, 233),
    ('+1', '2025-05-09', 274, 233),
    ('+1', '2025-04-05', 93, 234),
    ('-1', '2025-06-13', 313, 234),
    ('+1', '2025-02-14', 11, 234),
    ('+1', '2025-06-28', 294, 234),
    ('+1', '2025-05-30', 80, 234),
    ('-1', '2025-08-22', 248, 234),
    ('+1', '2025-02-13', 170, 234),
    ('-1', '2025-03-21', 196, 234),
    ('-1', '2025-11-16', 9, 234),
    ('-1', '2024-11-22', 388, 234),
    ('-1', '2025-09-27', 489, 235),
    ('+1', '2025-11-01', 336, 235),
    ('-1', '2025-02-22', 326, 236),
    ('-1', '2025-10-09', 268, 236),
    ('+1', '2025-04-03', 388, 236),
    ('-1', '2025-08-20', 144, 236),
    ('-1', '2025-07-11', 235, 236),
    ('-1', '2025-09-08', 446, 236),
    ('+1', '2025-10-29', 350, 236),
    ('-1', '2024-12-21', 312, 236),
    ('-1', '2025-02-10', 164, 237),
    ('+1', '2025-03-22', 464, 238),
    ('+1', '2024-11-22', 107, 238),
    ('-1', '2024-12-01', 293, 238),
    ('-1', '2025-04-12', 229, 238),
    ('+1', '2024-11-29', 273, 238),
    ('-1', '2025-08-30', 226, 238),
    ('-1', '2025-01-27', 172, 239),
    ('+1', '2025-03-10', 168, 239),
    ('-1', '2025-07-07', 217, 239),
    ('+1', '2025-03-19', 412, 239),
    ('+1', '2025-07-13', 184, 240),
    ('+1', '2025-02-09', 389, 240),
    ('-1', '2025-03-21', 317, 240),
    ('+1', '2024-11-25', 466, 240),
    ('-1', '2025-10-22', 78, 240),
    ('-1', '2025-09-20', 47, 241),
    ('-1', '2025-05-28', 135, 241),
    ('-1', '2025-08-25', 399, 242),
    ('+1', '2025-08-08', 438, 242),
    ('+1', '2025-05-01', 380, 243),
    ('-1', '2025-04-26', 347, 243),
    ('+1', '2025-05-13', 71, 243),
    ('-1', '2025-09-08', 400, 243),
    ('-1', '2025-02-22', 215, 243),
    ('-1', '2025-07-04', 270, 243),
    ('-1', '2025-07-14', 160, 244),
    ('+1', '2025-09-10', 369, 244),
    ('-1', '2025-05-08', 374, 244),
    ('+1', '2025-03-26', 340, 244),
    ('-1', '2025-02-15', 108, 244),
    ('+1', '2025-09-18', 462, 246),
    ('+1', '2025-05-03', 242, 246),
    ('-1', '2025-06-27', 419, 246),
    ('+1', '2024-12-19', 29, 248),
    ('-1', '2025-10-25', 160, 248),
    ('-1', '2025-10-15', 374, 248),
    ('-1', '2025-10-24', 83, 248),
    ('-1', '2025-03-11', 233, 249),
    ('-1', '2025-09-12', 128, 250),
    ('-1', '2024-11-29', 335, 250),
    ('+1', '2025-03-18', 197, 250),
    ('-1', '2025-04-21', 497, 250),
    ('+1', '2025-10-16', 226, 250),
    ('+1', '2025-03-28', 457, 250),
    ('+1', '2025-10-27', 359, 250),
    ('+1', '2024-12-10', 229, 251),
    ('-1', '2025-02-09', 149, 251),
    ('-1', '2025-08-26', 127, 251),
    ('-1', '2024-11-22', 67, 251),
    ('+1', '2024-11-29', 279, 251),
    ('-1', '2025-05-20', 140, 251),
    ('-1', '2025-08-03', 485, 252),
    ('-1', '2025-05-11', 449, 253),
    ('-1', '2024-11-21', 134, 253),
    ('-1', '2024-12-21', 186, 253),
    ('+1', '2025-05-19', 442, 253),
    ('-1', '2024-11-16', 373, 253),
    ('-1', '2024-12-11', 486, 253),
    ('-1', '2025-07-06', 394, 253),
    ('-1', '2025-02-04', 125, 253),
    ('-1', '2025-09-11', 52, 255),
    ('+1', '2025-02-03', 331, 255),
    ('+1', '2025-08-17', 327, 255),
    ('+1', '2025-10-07', 271, 255),
    ('-1', '2025-06-24', 10, 255),
    ('+1', '2025-06-15', 195, 255),
    ('-1', '2025-07-02', 181, 255),
    ('-1', '2025-07-28', 338, 255),
    ('+1', '2025-06-28', 66, 256),
    ('-1', '2025-11-01', 50, 256),
    ('+1', '2025-05-07', 413, 256),
    ('+1', '2025-03-15', 96, 256),
    ('+1', '2025-07-21', 200, 258),
    ('-1', '2025-06-14', 27, 258),
    ('+1', '2025-08-01', 479, 258),
    ('+1', '2024-12-07', 440, 258),
    ('-1', '2025-09-03', 233, 258),
    ('+1', '2025-09-22', 38, 258),
    ('-1', '2025-07-17', 292, 258),
    ('+1', '2025-10-25', 335, 258),
    ('-1', '2025-07-01', 250, 259),
    ('-1', '2025-04-26', 276, 259),
    ('-1', '2025-03-01', 293, 259),
    ('+1', '2025-05-01', 480, 259),
    ('-1', '2025-01-29', 393, 259),
    ('-1', '2025-02-14', 12, 259),
    ('+1', '2025-07-08', 1, 259),
    ('-1', '2025-02-01', 66, 259),
    ('-1', '2025-05-16', 358, 259),
    ('+1', '2025-08-11', 328, 260),
    ('-1', '2025-09-29', 206, 260),
    ('+1', '2025-09-09', 354, 260),
    ('+1', '2025-06-20', 154, 260),
    ('-1', '2025-08-20', 258, 260),
    ('-1', '2025-04-10', 153, 260),
    ('+1', '2025-05-31', 217, 260),
    ('-1', '2024-12-22', 102, 260),
    ('+1', '2025-04-06', 214, 260),
    ('+1', '2025-01-16', 16, 261),
    ('-1', '2025-05-13', 444, 261),
    ('-1', '2025-10-26', 437, 261),
    ('+1', '2025-03-01', 493, 261),
    ('+1', '2025-05-24', 465, 261),
    ('-1', '2025-09-19', 276, 262),
    ('+1', '2025-01-12', 279, 262),
    ('+1', '2024-12-01', 211, 263),
    ('+1', '2025-10-21', 92, 263),
    ('+1', '2025-10-30', 199, 263),
    ('+1', '2024-12-09', 382, 264),
    ('-1', '2025-06-28', 83, 264),
    ('+1', '2025-03-16', 7, 264),
    ('+1', '2025-04-23', 351, 264),
    ('+1', '2025-11-03', 297, 265),
    ('+1', '2025-11-11', 228, 265),
    ('+1', '2025-05-04', 174, 265),
    ('-1', '2025-06-02', 365, 265),
    ('-1', '2025-11-02', 162, 266),
    ('-1', '2025-06-03', 295, 266),
    ('-1', '2025-05-20', 1, 266),
    ('-1', '2025-07-11', 82, 266),
    ('+1', '2025-07-17', 90, 267),
    ('-1', '2025-06-16', 250, 269),
    ('-1', '2025-03-13', 321, 270),
    ('-1', '2024-12-21', 454, 270),
    ('+1', '2025-07-22', 236, 270),
    ('+1', '2025-08-21', 350, 271),
    ('-1', '2025-05-07', 157, 271),
    ('-1', '2025-07-14', 261, 271),
    ('+1', '2025-04-07', 120, 271),
    ('+1', '2025-03-03', 302, 271),
    ('-1', '2025-10-05', 221, 271),
    ('+1', '2025-05-22', 59, 271),
    ('+1', '2025-05-08', 371, 271),
    ('+1', '2025-08-05', 494, 271),
    ('-1', '2025-04-15', 414, 271),
    ('-1', '2025-10-28', 374, 272),
    ('-1', '2025-08-01', 66, 272),
    ('-1', '2025-02-22', 414, 273),
    ('+1', '2025-02-12', 324, 273),
    ('+1', '2025-06-22', 227, 274),
    ('-1', '2024-12-17', 436, 274),
    ('-1', '2025-08-10', 242, 274),
    ('+1', '2025-10-05', 37, 274),
    ('+1', '2025-05-12', 178, 275),
    ('+1', '2025-06-02', 448, 275),
    ('-1', '2025-08-29', 60, 275),
    ('+1', '2025-02-11', 61, 275),
    ('-1', '2025-10-26', 471, 275),
    ('+1', '2025-07-27', 120, 275),
    ('+1', '2024-12-17', 38, 275),
    ('+1', '2025-07-01', 326, 276),
    ('+1', '2025-08-05', 431, 276),
    ('+1', '2025-01-08', 69, 276),
    ('-1', '2025-11-13', 48, 277),
    ('-1', '2025-03-19', 57, 277),
    ('+1', '2025-05-07', 382, 277),
    ('-1', '2025-05-30', 323, 278),
    ('+1', '2025-05-04', 234, 278),
    ('+1', '2025-10-16', 159, 278),
    ('-1', '2025-01-13', 15, 279),
    ('-1', '2025-09-28', 41, 279),
    ('+1', '2025-10-24', 150, 279),
    ('+1', '2025-07-04', 288, 279),
    ('-1', '2025-10-04', 470, 279),
    ('-1', '2025-02-28', 365, 279),
    ('-1', '2025-01-01', 450, 279),
    ('+1', '2025-06-14', 176, 279),
    ('-1', '2024-12-21', 335, 280),
    ('+1', '2025-10-12', 188, 280),
    ('+1', '2025-04-09', 38, 280),
    ('-1', '2025-10-30', 157, 280),
    ('+1', '2025-01-25', 259, 280),
    ('+1', '2025-10-20', 241, 280),
    ('-1', '2025-03-23', 398, 280),
    ('-1', '2024-11-18', 67, 281),
    ('+1', '2025-03-18', 204, 281),
    ('+1', '2024-12-12', 207, 281),
    ('-1', '2025-05-19', 279, 281),
    ('-1', '2025-08-18', 448, 281),
    ('+1', '2025-10-02', 313, 281),
    ('-1', '2024-12-28', 377, 281),
    ('+1', '2025-02-03', 500, 281),
    ('+1', '2025-01-11', 492, 282),
    ('+1', '2024-12-14', 145, 282),
    ('-1', '2025-10-03', 232, 282),
    ('-1', '2025-03-25', 293, 282),
    ('+1', '2025-05-04', 441, 282),
    ('+1', '2025-04-07', 422, 283),
    ('+1', '2025-07-23', 98, 283),
    ('-1', '2025-08-04', 26, 285),
    ('+1', '2025-02-03', 231, 285),
    ('+1', '2024-12-07', 119, 285),
    ('-1', '2025-08-06', 284, 285),
    ('-1', '2025-09-24', 82, 285),
    ('+1', '2025-01-07', 434, 287),
    ('+1', '2025-04-07', 334, 287),
    ('+1', '2025-06-30', 87, 288),
    ('-1', '2025-08-08', 269, 288),
    ('-1', '2025-09-09', 306, 288),
    ('-1', '2024-11-22', 259, 288),
    ('-1', '2025-10-26', 468, 288),
    ('-1', '2025-08-10', 442, 288),
    ('-1', '2025-05-23', 453, 288),
    ('+1', '2025-06-21', 359, 289),
    ('+1', '2025-07-13', 422, 289),
    ('-1', '2025-05-04', 362, 289),
    ('+1', '2025-11-16', 317, 289),
    ('+1', '2025-05-28', 334, 289),
    ('-1', '2025-02-05', 259, 290),
    ('+1', '2025-05-30', 288, 290),
    ('-1', '2025-08-07', 47, 290),
    ('-1', '2025-01-05', 500, 290),
    ('-1', '2025-08-23', 447, 290),
    ('+1', '2025-01-08', 256, 290),
    ('+1', '2025-04-27', 402, 290),
    ('+1', '2025-01-05', 128, 290),
    ('-1', '2025-08-27', 260, 292),
    ('+1', '2025-07-02', 214, 292),
    ('+1', '2025-07-03', 131, 292),
    ('-1', '2025-01-24', 398, 292),
    ('-1', '2025-09-28', 169, 292),
    ('+1', '2025-10-25', 252, 292),
    ('-1', '2025-03-30', 325, 292),
    ('+1', '2025-07-18', 107, 292),
    ('-1', '2025-11-04', 275, 292),
    ('+1', '2025-05-02', 242, 292),
    ('+1', '2025-11-11', 209, 293),
    ('-1', '2025-01-01', 69, 293),
    ('+1', '2025-07-07', 431, 293),
    ('+1', '2025-07-29', 401, 293),
    ('-1', '2024-11-29', 439, 293),
    ('+1', '2025-06-03', 25, 293),
    ('-1', '2025-02-20', 475, 293),
    ('-1', '2025-07-30', 152, 293),
    ('+1', '2025-03-18', 468, 293),
    ('-1', '2024-12-08', 461, 294),
    ('+1', '2024-11-20', 20, 294),
    ('+1', '2025-02-24', 279, 294),
    ('+1', '2025-01-05', 483, 294),
    ('-1', '2024-12-05', 196, 295),
    ('-1', '2025-07-08', 383, 295),
    ('+1', '2025-06-19', 492, 295),
    ('-1', '2024-12-21', 301, 295),
    ('-1', '2025-02-24', 411, 296),
    ('+1', '2025-07-06', 322, 296),
    ('+1', '2025-06-22', 468, 296),
    ('+1', '2025-07-06', 500, 297),
    ('+1', '2025-07-30', 390, 297),
    ('-1', '2025-07-14', 412, 297),
    ('-1', '2025-07-14', 357, 297),
    ('-1', '2025-10-31', 457, 297),
    ('+1', '2024-11-27', 52, 297),
    ('+1', '2025-05-27', 497, 297),
    ('-1', '2025-07-19', 418, 297),
    ('+1', '2025-05-20', 214, 297),
    ('+1', '2025-06-03', 441, 297),
    ('+1', '2025-08-24', 353, 298),
    ('+1', '2025-05-01', 306, 298),
    ('-1', '2025-10-05', 294, 298),
    ('+1', '2025-06-23', 203, 298),
    ('-1', '2025-04-27', 25, 298),
    ('-1', '2025-08-18', 91, 298),
    ('+1', '2025-01-25', 181, 298),
    ('-1', '2025-10-10', 223, 298),
    ('-1', '2025-02-04', 458, 299),
    ('+1', '2025-02-11', 373, 299),
    ('+1', '2024-12-30', 411, 299),
    ('+1', '2025-06-16', 164, 299),
    ('+1', '2025-01-17', 362, 299),
    ('-1', '2025-03-22', 30, 299),
    ('+1', '2025-04-12', 97, 299),
    ('-1', '2025-06-30', 496, 299),
    ('+1', '2024-12-31', 149, 299),
    ('-1', '2025-07-12', 382, 299),
    ('+1', '2024-12-10', 416, 300),
    ('-1', '2025-06-04', 483, 300),
    ('-1', '2025-10-20', 377, 300),
    ('-1', '2025-05-13', 145, 300),
    ('+1', '2025-04-02', 132, 302),
    ('-1', '2025-09-08', 147, 302),
    ('+1', '2025-08-04', 67, 302),
    ('+1', '2025-02-26', 283, 302),
    ('-1', '2025-09-23', 187, 303),
    ('+1', '2025-05-16', 266, 303),
    ('-1', '2025-01-01', 130, 303),
    ('+1', '2025-05-12', 235, 303),
    ('+1', '2025-09-24', 131, 303),
    ('-1', '2025-05-09', 394, 303),
    ('-1', '2025-09-07', 485, 303),
    ('+1', '2025-05-04', 211, 303),
    ('-1', '2025-08-11', 302, 304),
    ('-1', '2025-10-25', 233, 304),
    ('+1', '2025-03-29', 393, 304),
    ('-1', '2025-01-03', 340, 304),
    ('-1', '2025-07-15', 219, 304),
    ('+1', '2024-11-29', 416, 304),
    ('-1', '2025-08-05', 280, 305),
    ('+1', '2025-06-23', 341, 305),
    ('+1', '2024-11-27', 157, 305),
    ('-1', '2025-06-09', 236, 305),
    ('+1', '2025-08-07', 309, 305),
    ('-1', '2025-01-26', 158, 305),
    ('+1', '2025-02-07', 215, 305),
    ('-1', '2025-08-22', 463, 306),
    ('+1', '2024-12-20', 430, 306),
    ('-1', '2025-10-11', 464, 306),
    ('+1', '2024-12-27', 42, 306),
    ('-1', '2025-02-13', 170, 306),
    ('-1', '2025-03-17', 53, 306),
    ('+1', '2024-12-10', 275, 306),
    ('-1', '2025-03-21', 133, 306),
    ('-1', '2025-06-17', 116, 307),
    ('+1', '2025-05-16', 31, 307),
    ('-1', '2025-08-21', 214, 307),
    ('-1', '2025-10-05', 151, 307),
    ('+1', '2025-07-22', 286, 307),
    ('-1', '2025-05-10', 407, 307),
    ('-1', '2025-05-18', 332, 308),
    ('-1', '2025-07-15', 182, 308),
    ('+1', '2025-08-06', 254, 308),
    ('-1', '2025-06-09', 53, 308),
    ('+1', '2025-05-24', 370, 308),
    ('+1', '2025-02-18', 471, 308),
    ('-1', '2025-04-17', 67, 309),
    ('+1', '2025-01-15', 53, 309),
    ('+1', '2025-04-07', 245, 309),
    ('+1', '2025-05-10', 360, 309),
    ('+1', '2025-07-23', 286, 309),
    ('+1', '2025-01-04', 96, 311),
    ('+1', '2025-09-30', 409, 311),
    ('+1', '2024-11-24', 345, 311),
    ('+1', '2025-01-15', 79, 311);

-- Reader badges (awards)
INSERT INTO
    reader_badge (id_reader, id_badge)
VALUES (1, 2),
    (2, 1),
    (6, 2),
    (16, 1),
    (20, 1),
    (30, 1),
    (33, 2),
    (34, 1),
    (34, 2),
    (37, 1),
    (40, 1),
    (40, 2),
    (42, 1),
    (42, 2),
    (43, 1),
    (45, 2),
    (51, 1),
    (51, 2),
    (56, 2),
    (59, 1),
    (63, 2),
    (71, 2),
    (77, 1),
    (79, 1),
    (83, 1),
    (86, 1),
    (88, 2),
    (90, 1),
    (91, 2),
    (93, 1),
    (95, 1),
    (98, 1),
    (99, 1),
    (104, 2),
    (107, 2),
    (108, 1),
    (110, 1),
    (114, 1),
    (116, 2),
    (117, 1),
    (119, 1),
    (123, 1),
    (124, 1),
    (126, 1),
    (128, 1),
    (137, 1),
    (139, 2),
    (140, 1),
    (141, 1),
    (145, 1),
    (146, 1),
    (153, 2),
    (157, 1),
    (160, 1),
    (175, 1),
    (178, 1),
    (178, 2),
    (187, 1),
    (189, 2),
    (196, 2),
    (203, 2),
    (214, 1),
    (215, 2),
    (217, 1),
    (221, 1),
    (222, 2),
    (224, 1),
    (226, 1),
    (228, 2),
    (232, 1),
    (232, 2),
    (234, 1),
    (235, 1),
    (236, 2),
    (237, 2),
    (239, 1),
    (241, 1),
    (243, 1),
    (245, 1),
    (263, 2),
    (265, 1),
    (269, 1),
    (273, 1),
    (275, 2),
    (282, 1),
    (282, 2),
    (286, 2),
    (292, 2),
    (298, 1),
    (299, 2),
    (302, 2),
    (304, 2),
    (305, 2),
    (306, 1),
    (307, 2),
    (311, 1),
    (315, 1),
    (322, 1),
    (325, 1),
    (328, 1),
    (334, 1),
    (346, 2),
    (350, 2),
    (357, 2),
    (362, 2),
    (366, 1),
    (370, 1),
    (371, 1),
    (374, 1),
    (377, 1),
    (379, 2),
    (386, 1),
    (391, 1),
    (391, 2),
    (392, 1),
    (397, 2),
    (400, 1),
    (404, 1),
    (408, 1),
    (409, 2),
    (418, 2),
    (421, 1),
    (427, 1),
    (432, 1),
    (432, 2),
    (434, 1),
    (437, 1),
    (439, 1),
    (442, 2),
    (448, 2),
    (455, 2),
    (468, 1),
    (479, 1),
    (480, 1),
    (481, 2),
    (482, 1),
    (482, 2),
    (483, 1),
    (488, 1),
    (498, 1),
    (501, 1);

-- Reader follows question
INSERT INTO
    reader_question_follow (id_reader, id_question)
VALUES (263, 1),
    (93, 1),
    (235, 1),
    (496, 2),
    (182, 2),
    (238, 2),
    (370, 2),
    (325, 2),
    (161, 2),
    (204, 3),
    (144, 3),
    (331, 5),
    (336, 5),
    (183, 5),
    (166, 5),
    (380, 5),
    (131, 5),
    (325, 5),
    (121, 5),
    (338, 6),
    (453, 6),
    (369, 6),
    (119, 6),
    (239, 6),
    (59, 6),
    (356, 6),
    (237, 6),
    (475, 7),
    (468, 7),
    (123, 7),
    (148, 7),
    (497, 8),
    (103, 8),
    (235, 8),
    (39, 8),
    (141, 8),
    (53, 8),
    (232, 8),
    (471, 8),
    (149, 9),
    (30, 9),
    (95, 9),
    (329, 9),
    (435, 9),
    (177, 9),
    (21, 9),
    (9, 9),
    (121, 9),
    (399, 9),
    (275, 10),
    (216, 10),
    (87, 10),
    (406, 10),
    (143, 10),
    (293, 10),
    (379, 10),
    (19, 10),
    (169, 10),
    (77, 11),
    (187, 11),
    (31, 11),
    (108, 11),
    (148, 11),
    (3, 11),
    (200, 11),
    (457, 11),
    (127, 11),
    (468, 12),
    (6, 12),
    (82, 12),
    (161, 13),
    (496, 14),
    (25, 14),
    (115, 15),
    (361, 16),
    (305, 16),
    (261, 16),
    (115, 16),
    (233, 16),
    (364, 16),
    (47, 16),
    (452, 17),
    (309, 17),
    (273, 18),
    (366, 18),
    (42, 18),
    (170, 18),
    (65, 20),
    (415, 20),
    (218, 20),
    (443, 20),
    (378, 20),
    (48, 20),
    (356, 20),
    (373, 20),
    (1, 21),
    (121, 21),
    (226, 21),
    (263, 21),
    (139, 21),
    (309, 21),
    (52, 22),
    (355, 22),
    (104, 22),
    (309, 22),
    (195, 22),
    (468, 22),
    (440, 22),
    (237, 22),
    (349, 22),
    (320, 23),
    (23, 24),
    (412, 24),
    (359, 24),
    (48, 25),
    (428, 25),
    (9, 25),
    (235, 25),
    (362, 25),
    (273, 25),
    (233, 25),
    (58, 25),
    (147, 26),
    (183, 26),
    (21, 26),
    (384, 26),
    (489, 26),
    (421, 26),
    (350, 26),
    (265, 26),
    (198, 27),
    (2, 27),
    (367, 27),
    (442, 27),
    (427, 27),
    (441, 27),
    (102, 27),
    (31, 27),
    (484, 27),
    (257, 28),
    (82, 28),
    (350, 28),
    (220, 28),
    (402, 28),
    (295, 28),
    (184, 28),
    (210, 28),
    (427, 29),
    (304, 30),
    (139, 31),
    (288, 32),
    (208, 32),
    (404, 32),
    (149, 32),
    (18, 32),
    (433, 32),
    (370, 32),
    (126, 32),
    (235, 32),
    (368, 32),
    (436, 33),
    (275, 33),
    (361, 33),
    (258, 33),
    (278, 33),
    (493, 33),
    (439, 33),
    (154, 34),
    (44, 34),
    (394, 34),
    (80, 34),
    (296, 34),
    (323, 34),
    (354, 34),
    (228, 34),
    (367, 34),
    (450, 35),
    (218, 35),
    (195, 35),
    (190, 35),
    (115, 35),
    (299, 36),
    (58, 36),
    (81, 37),
    (149, 38),
    (296, 38),
    (101, 38),
    (164, 38),
    (208, 38),
    (471, 39),
    (462, 39),
    (404, 39),
    (165, 39),
    (402, 39),
    (121, 39),
    (161, 40),
    (247, 40),
    (73, 40),
    (380, 40),
    (443, 41),
    (274, 41),
    (416, 41),
    (163, 41),
    (46, 41),
    (244, 41),
    (365, 41),
    (498, 41),
    (161, 41),
    (337, 43),
    (307, 43),
    (423, 43),
    (137, 43),
    (202, 43),
    (175, 43),
    (472, 43),
    (292, 44),
    (485, 44),
    (476, 44),
    (70, 44),
    (63, 44),
    (459, 44),
    (441, 44),
    (360, 44),
    (464, 44),
    (77, 45),
    (271, 45),
    (38, 45),
    (365, 45),
    (180, 45),
    (298, 46),
    (140, 48),
    (470, 48),
    (99, 48),
    (142, 48),
    (50, 48),
    (126, 48),
    (485, 50),
    (319, 50),
    (447, 50),
    (99, 50),
    (91, 50);

-- Reader follows tags
INSERT INTO
    reader_tag_follow (id_reader, id_tag)
VALUES (1, 10),
    (2, 5),
    (3, 7),
    (3, 5),
    (4, 6),
    (4, 1),
    (4, 7),
    (5, 10),
    (6, 3),
    (6, 10),
    (10, 8),
    (10, 2),
    (11, 9),
    (12, 2),
    (13, 4),
    (13, 10),
    (15, 3),
    (16, 7),
    (16, 2),
    (16, 1),
    (17, 2),
    (18, 3),
    (18, 2),
    (19, 4),
    (19, 7),
    (21, 3),
    (21, 4),
    (22, 5),
    (22, 3),
    (23, 2),
    (25, 9),
    (27, 2),
    (30, 5),
    (31, 2),
    (31, 3),
    (32, 8),
    (33, 2),
    (33, 5),
    (33, 9),
    (34, 9),
    (35, 8),
    (35, 6),
    (35, 3),
    (36, 9),
    (36, 10),
    (36, 1),
    (37, 2),
    (38, 7),
    (38, 5),
    (39, 3),
    (39, 5),
    (39, 8),
    (40, 3),
    (41, 10),
    (41, 6),
    (41, 8),
    (43, 9),
    (44, 2),
    (44, 1),
    (44, 6),
    (45, 5),
    (45, 4),
    (46, 8),
    (46, 6),
    (47, 6),
    (47, 2),
    (49, 1),
    (49, 3),
    (49, 10),
    (50, 3),
    (50, 8),
    (51, 10),
    (52, 1),
    (53, 10),
    (53, 8),
    (53, 1),
    (54, 5),
    (55, 6),
    (58, 3),
    (59, 8),
    (59, 1),
    (60, 9),
    (60, 4),
    (61, 5),
    (61, 10),
    (61, 3),
    (62, 3),
    (62, 7),
    (63, 6),
    (64, 2),
    (64, 5),
    (64, 9),
    (65, 10),
    (65, 3),
    (65, 1),
    (66, 8),
    (67, 7),
    (67, 1),
    (70, 10),
    (70, 7),
    (71, 10),
    (71, 1),
    (73, 6),
    (75, 6),
    (76, 6),
    (79, 10),
    (79, 3),
    (80, 6),
    (82, 8),
    (82, 7),
    (83, 10),
    (83, 8),
    (85, 5),
    (85, 1),
    (86, 10),
    (87, 8),
    (89, 1),
    (89, 9),
    (92, 5),
    (92, 7),
    (93, 10),
    (94, 5),
    (94, 10),
    (95, 9),
    (96, 10),
    (96, 3),
    (96, 8),
    (97, 4),
    (98, 4),
    (99, 9),
    (99, 8),
    (100, 10),
    (100, 3),
    (101, 3),
    (101, 4),
    (102, 3),
    (103, 10),
    (103, 2),
    (103, 6),
    (104, 4),
    (105, 9),
    (105, 5),
    (105, 8),
    (106, 2),
    (106, 3),
    (106, 5),
    (107, 5),
    (107, 1),
    (107, 3),
    (108, 10),
    (110, 6),
    (110, 8),
    (111, 6),
    (112, 5),
    (115, 1),
    (119, 3),
    (119, 4),
    (120, 10),
    (121, 9),
    (123, 7),
    (123, 9),
    (124, 9),
    (125, 6),
    (126, 5),
    (128, 10),
    (128, 5),
    (129, 2),
    (129, 10),
    (129, 9),
    (130, 10),
    (131, 7),
    (132, 5),
    (132, 8),
    (134, 6),
    (135, 4),
    (135, 2),
    (136, 7),
    (138, 4),
    (138, 7),
    (140, 8),
    (140, 10),
    (141, 7),
    (141, 3),
    (141, 10),
    (142, 6),
    (142, 9),
    (143, 3),
    (143, 8),
    (144, 2),
    (144, 6),
    (145, 4),
    (145, 5),
    (145, 9),
    (146, 4),
    (146, 1),
    (147, 3),
    (148, 10),
    (148, 8),
    (148, 2),
    (149, 4),
    (149, 6),
    (150, 9),
    (151, 5),
    (151, 9),
    (151, 7),
    (152, 5),
    (154, 8),
    (154, 2),
    (154, 6),
    (155, 3),
    (156, 10),
    (156, 8),
    (157, 6),
    (158, 2),
    (158, 4),
    (158, 5),
    (160, 7),
    (160, 3),
    (161, 10),
    (161, 2),
    (161, 3),
    (162, 8),
    (163, 8),
    (165, 9),
    (165, 4),
    (165, 2),
    (166, 9),
    (166, 2),
    (167, 2),
    (167, 10),
    (169, 8),
    (173, 6),
    (173, 8),
    (174, 4),
    (174, 8),
    (175, 8),
    (176, 4),
    (177, 2),
    (179, 4),
    (179, 3),
    (181, 7),
    (181, 6),
    (182, 6),
    (182, 4),
    (185, 2),
    (185, 8),
    (186, 10),
    (186, 2),
    (186, 6),
    (189, 2),
    (189, 5),
    (191, 2),
    (191, 6),
    (194, 4),
    (194, 8),
    (194, 7),
    (195, 2),
    (195, 7),
    (196, 10),
    (196, 2),
    (196, 1),
    (197, 10),
    (197, 7),
    (197, 8),
    (198, 6),
    (198, 1),
    (200, 10),
    (200, 2),
    (201, 4),
    (201, 6),
    (202, 3),
    (202, 4),
    (203, 5),
    (203, 4),
    (203, 7),
    (204, 4),
    (204, 1),
    (204, 10),
    (205, 4),
    (205, 10),
    (206, 1),
    (206, 4),
    (206, 9),
    (207, 3),
    (207, 5),
    (208, 4),
    (208, 3),
    (209, 8),
    (210, 5),
    (210, 8),
    (211, 1),
    (212, 9),
    (212, 10),
    (212, 4),
    (214, 8),
    (214, 3),
    (217, 1),
    (217, 8),
    (218, 2),
    (219, 10),
    (219, 2),
    (220, 7),
    (221, 8),
    (221, 4),
    (221, 2),
    (222, 3),
    (222, 2),
    (223, 5),
    (223, 1),
    (224, 1),
    (226, 9),
    (226, 10),
    (227, 1),
    (227, 9),
    (228, 10),
    (228, 6),
    (229, 10),
    (229, 3),
    (230, 6),
    (230, 5),
    (231, 1),
    (231, 3),
    (231, 4),
    (232, 6),
    (232, 1),
    (232, 4),
    (233, 6),
    (233, 1),
    (233, 8),
    (234, 5),
    (235, 7),
    (236, 5),
    (236, 1),
    (237, 3),
    (239, 5),
    (239, 4),
    (239, 6),
    (240, 5),
    (240, 7),
    (240, 1),
    (243, 9),
    (244, 2),
    (245, 9),
    (246, 2),
    (246, 6),
    (248, 5),
    (248, 4),
    (250, 7),
    (252, 5),
    (252, 7),
    (253, 10),
    (255, 2),
    (255, 10),
    (256, 4),
    (256, 10),
    (256, 2),
    (257, 5),
    (258, 2),
    (258, 10),
    (258, 9),
    (259, 1),
    (260, 4),
    (261, 8),
    (261, 6),
    (262, 2),
    (262, 9),
    (262, 5),
    (263, 7),
    (263, 5),
    (264, 6),
    (265, 6),
    (265, 2),
    (266, 10),
    (268, 2),
    (271, 1),
    (271, 7),
    (272, 4),
    (272, 1),
    (273, 7),
    (273, 8),
    (273, 10),
    (274, 4),
    (274, 1),
    (275, 2),
    (277, 6),
    (277, 3),
    (278, 7),
    (278, 2),
    (279, 2),
    (279, 3),
    (280, 9),
    (281, 7),
    (282, 8),
    (282, 1),
    (282, 5),
    (283, 4),
    (284, 3),
    (285, 5),
    (285, 4),
    (285, 9),
    (289, 1),
    (290, 4),
    (290, 9),
    (291, 1),
    (291, 10),
    (292, 4),
    (292, 7),
    (294, 10),
    (294, 8),
    (294, 6),
    (295, 5),
    (295, 7),
    (295, 3),
    (296, 1),
    (297, 1),
    (297, 4),
    (297, 2),
    (298, 6),
    (298, 3),
    (298, 9),
    (299, 2),
    (299, 10),
    (299, 3),
    (301, 2),
    (302, 5),
    (302, 3),
    (302, 10),
    (304, 9),
    (304, 10),
    (305, 7),
    (305, 10),
    (306, 1),
    (306, 7),
    (309, 5),
    (310, 7),
    (311, 6),
    (311, 9),
    (312, 6),
    (313, 1),
    (314, 4),
    (315, 3),
    (315, 2),
    (316, 10),
    (316, 5),
    (316, 6),
    (317, 4),
    (317, 8),
    (318, 1),
    (318, 7),
    (318, 5),
    (320, 6),
    (320, 9),
    (320, 2),
    (321, 4),
    (322, 5),
    (323, 3),
    (323, 4),
    (325, 1),
    (326, 6),
    (326, 5),
    (327, 5),
    (330, 10),
    (330, 7),
    (330, 4),
    (331, 4),
    (331, 2),
    (331, 6),
    (332, 3),
    (333, 10),
    (333, 1),
    (335, 6),
    (335, 9),
    (336, 5),
    (336, 3),
    (337, 10),
    (337, 6),
    (337, 4),
    (338, 7),
    (338, 8),
    (339, 5),
    (339, 7),
    (341, 8),
    (341, 2),
    (345, 10),
    (346, 8),
    (348, 4),
    (348, 2),
    (348, 10),
    (349, 9),
    (349, 6),
    (350, 5),
    (351, 3),
    (351, 10),
    (351, 1),
    (352, 1),
    (352, 6),
    (353, 7),
    (354, 7),
    (354, 8),
    (354, 1),
    (356, 3),
    (357, 3),
    (358, 10),
    (358, 3),
    (359, 7),
    (359, 8),
    (360, 8),
    (360, 4),
    (360, 2),
    (361, 3),
    (362, 6),
    (363, 10),
    (363, 6),
    (364, 8),
    (364, 4),
    (365, 3),
    (366, 1),
    (367, 10),
    (368, 9),
    (368, 6),
    (368, 2),
    (369, 9),
    (370, 10),
    (370, 3),
    (371, 9),
    (371, 10),
    (372, 7),
    (372, 3),
    (372, 8),
    (373, 8),
    (373, 7),
    (373, 10),
    (374, 10),
    (374, 5),
    (375, 10),
    (375, 2),
    (375, 3),
    (376, 2),
    (376, 1),
    (377, 5),
    (377, 7),
    (378, 10),
    (378, 4),
    (378, 7),
    (379, 5),
    (379, 7),
    (379, 9),
    (382, 1),
    (382, 6),
    (383, 3),
    (384, 1),
    (385, 10),
    (385, 6),
    (386, 10),
    (386, 5),
    (387, 8),
    (387, 3),
    (387, 10),
    (389, 8),
    (390, 9),
    (390, 2),
    (390, 3),
    (391, 3),
    (391, 10),
    (392, 9),
    (392, 10),
    (393, 7),
    (394, 7),
    (394, 1),
    (395, 7),
    (396, 1),
    (397, 1),
    (397, 5),
    (398, 3),
    (398, 8),
    (400, 4),
    (401, 2),
    (406, 8),
    (406, 10),
    (407, 8),
    (408, 3),
    (411, 1),
    (411, 4),
    (412, 8),
    (412, 6),
    (413, 7),
    (413, 9),
    (413, 4),
    (414, 6),
    (414, 1),
    (415, 10),
    (417, 10),
    (419, 9),
    (420, 5),
    (420, 9),
    (422, 5),
    (423, 1),
    (425, 6),
    (426, 10),
    (426, 1),
    (427, 6),
    (427, 7),
    (427, 10),
    (428, 10),
    (428, 1),
    (429, 3),
    (429, 7),
    (430, 6),
    (430, 3),
    (430, 8),
    (432, 4),
    (432, 10),
    (433, 3),
    (433, 4),
    (435, 8),
    (435, 5),
    (436, 5),
    (437, 7),
    (437, 5),
    (437, 9),
    (439, 2),
    (440, 2),
    (442, 6),
    (442, 5),
    (444, 1),
    (445, 8),
    (445, 5),
    (446, 7),
    (447, 2),
    (447, 7),
    (448, 7),
    (448, 3),
    (448, 1),
    (449, 3),
    (451, 2),
    (451, 10),
    (451, 9),
    (453, 2),
    (454, 7),
    (455, 2),
    (456, 7),
    (456, 2),
    (459, 6),
    (459, 9),
    (460, 5),
    (461, 1),
    (461, 9),
    (465, 7),
    (466, 7),
    (466, 8),
    (467, 7),
    (468, 3),
    (468, 7),
    (468, 6),
    (469, 2),
    (472, 7),
    (474, 9),
    (475, 6),
    (476, 5),
    (478, 2),
    (479, 4),
    (479, 6),
    (480, 10),
    (482, 10),
    (484, 6),
    (485, 9),
    (485, 7),
    (486, 7),
    (486, 9),
    (486, 3),
    (487, 1),
    (487, 8),
    (488, 1),
    (488, 4),
    (489, 5),
    (489, 2),
    (492, 3),
    (492, 8),
    (492, 7),
    (494, 10),
    (494, 7),
    (495, 4),
    (495, 1),
    (497, 10),
    (497, 4),
    (497, 5),
    (498, 5),
    (498, 1),
    (499, 4);

INSERT INTO
    administrator (id_reader, admin_since)
VALUES (
        (
            SELECT id
            FROM reader
            WHERE
                username = 'paul1'
        ),
        CURRENT_DATE
    );

-- SUMMARY: readers=501, questions=50, answers=161, comments=100, content=311, tags=10, votes=1425, reader_badges=141, question_follows=241

ALTER SEQUENCE reader_id_seq RESTART WITH 502;

ALTER SEQUENCE content_id_seq RESTART WITH 312;

COMMIT;