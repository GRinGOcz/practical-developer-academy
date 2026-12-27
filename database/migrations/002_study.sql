ALTER TABLE lessons ADD COLUMN content_path TEXT;

CREATE TABLE quiz_attempts (
    id INTEGER PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES profiles (id),
    course_id TEXT NOT NULL,
    lesson_id TEXT NOT NULL,
    quiz_version INTEGER NOT NULL,
    score INTEGER NOT NULL,
    max_score INTEGER NOT NULL,
    passed INTEGER NOT NULL,
    answers_json TEXT NOT NULL,
    created_at TEXT NOT NULL,
    FOREIGN KEY (course_id, lesson_id) REFERENCES lessons (course_id, id)
);

CREATE INDEX quiz_attempts_by_lesson ON quiz_attempts (profile_id, course_id, lesson_id, id);

CREATE TABLE checklist_progress (
    profile_id INTEGER NOT NULL REFERENCES profiles (id),
    course_id TEXT NOT NULL,
    lesson_id TEXT NOT NULL,
    item_id TEXT NOT NULL,
    checked_at TEXT NOT NULL,
    content_version INTEGER NOT NULL,
    PRIMARY KEY (profile_id, course_id, lesson_id, item_id),
    FOREIGN KEY (course_id, lesson_id) REFERENCES lessons (course_id, id)
);

CREATE TABLE hint_progress (
    profile_id INTEGER NOT NULL REFERENCES profiles (id),
    course_id TEXT NOT NULL,
    lesson_id TEXT NOT NULL,
    hint_id TEXT NOT NULL,
    revealed_at TEXT NOT NULL,
    PRIMARY KEY (profile_id, course_id, lesson_id, hint_id),
    FOREIGN KEY (course_id, lesson_id) REFERENCES lessons (course_id, id)
);

CREATE TABLE workspaces (
    profile_id INTEGER NOT NULL REFERENCES profiles (id),
    course_id TEXT NOT NULL,
    lesson_id TEXT NOT NULL,
    relative_path TEXT NOT NULL,
    starter_version INTEGER NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    PRIMARY KEY (profile_id, course_id, lesson_id),
    FOREIGN KEY (course_id, lesson_id) REFERENCES lessons (course_id, id)
);
