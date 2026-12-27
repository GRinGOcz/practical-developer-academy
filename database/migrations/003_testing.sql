CREATE TABLE test_runs (
    id TEXT PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES profiles (id),
    course_id TEXT NOT NULL,
    lesson_id TEXT NOT NULL,
    workspace_path TEXT NOT NULL,
    content_version INTEGER NOT NULL,
    suite_version INTEGER NOT NULL,
    runner_profile TEXT NOT NULL,
    status TEXT NOT NULL CHECK (status IN
        ('queued', 'running', 'passed', 'failed', 'error', 'timeout', 'cancelled')),
    cancel_requested INTEGER NOT NULL DEFAULT 0,
    lease_token TEXT,
    lease_expires_at INTEGER,
    source_hash TEXT,
    queued_at INTEGER NOT NULL,
    started_at INTEGER,
    finished_at INTEGER,
    required_total INTEGER,
    required_passed INTEGER,
    summary TEXT,
    FOREIGN KEY (course_id, lesson_id) REFERENCES lessons (course_id, id)
);

-- At most one unfinished check per lesson, enforced by the database itself.
CREATE UNIQUE INDEX test_runs_one_active ON test_runs (profile_id, course_id, lesson_id)
    WHERE status IN ('queued', 'running');
CREATE INDEX test_runs_by_lesson ON test_runs (profile_id, course_id, lesson_id, queued_at);
CREATE INDEX test_runs_queue ON test_runs (status, queued_at);

CREATE TABLE test_results (
    run_id TEXT NOT NULL REFERENCES test_runs (id),
    case_id TEXT NOT NULL,
    position INTEGER NOT NULL,
    label TEXT NOT NULL,
    required INTEGER NOT NULL,
    status TEXT NOT NULL CHECK (status IN ('pass', 'fail', 'error', 'skip')),
    duration_ms INTEGER NOT NULL,
    expected_text TEXT NOT NULL,
    actual_text TEXT NOT NULL,
    feedback TEXT NOT NULL,
    PRIMARY KEY (run_id, case_id)
);

CREATE TABLE runner_state (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    last_seen_at INTEGER NOT NULL
);
