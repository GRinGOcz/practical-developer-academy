CREATE TABLE profiles (
    id INTEGER PRIMARY KEY,
    display_name TEXT NOT NULL,
    created_at TEXT NOT NULL
);

CREATE TABLE courses (
    id TEXT PRIMARY KEY,
    title TEXT NOT NULL,
    version INTEGER NOT NULL,
    language TEXT NOT NULL,
    manifest_hash TEXT NOT NULL
);

CREATE TABLE lesson_groups (
    course_id TEXT NOT NULL REFERENCES courses (id),
    id TEXT NOT NULL,
    stage TEXT NOT NULL,
    title TEXT NOT NULL,
    display_order INTEGER NOT NULL,
    PRIMARY KEY (course_id, id)
);

CREATE TABLE lessons (
    course_id TEXT NOT NULL,
    id TEXT NOT NULL,
    group_id TEXT NOT NULL,
    number TEXT NOT NULL,
    display_order INTEGER NOT NULL,
    title TEXT NOT NULL,
    summary TEXT NOT NULL,
    status TEXT NOT NULL CHECK (status IN ('planned', 'ready', 'archived')),
    content_version INTEGER,
    test_suite_version INTEGER,
    PRIMARY KEY (course_id, id),
    FOREIGN KEY (course_id, group_id) REFERENCES lesson_groups (course_id, id)
);

CREATE INDEX lessons_by_group ON lessons (course_id, group_id, display_order);

CREATE TABLE lesson_dependencies (
    course_id TEXT NOT NULL,
    lesson_id TEXT NOT NULL,
    prerequisite_id TEXT NOT NULL,
    PRIMARY KEY (course_id, lesson_id, prerequisite_id),
    FOREIGN KEY (course_id, lesson_id) REFERENCES lessons (course_id, id),
    FOREIGN KEY (course_id, prerequisite_id) REFERENCES lessons (course_id, id)
);

CREATE TABLE lesson_progress (
    profile_id INTEGER NOT NULL REFERENCES profiles (id),
    course_id TEXT NOT NULL,
    lesson_id TEXT NOT NULL,
    state TEXT NOT NULL CHECK (state IN ('not_started', 'in_progress', 'completed', 'skipped')),
    reading_done_at TEXT,
    reading_version INTEGER,
    started_at TEXT,
    completed_at TEXT,
    skipped_at TEXT,
    last_opened_at TEXT,
    completed_content_version INTEGER,
    completed_test_suite_version INTEGER,
    PRIMARY KEY (profile_id, course_id, lesson_id),
    FOREIGN KEY (course_id, lesson_id) REFERENCES lessons (course_id, id)
);
