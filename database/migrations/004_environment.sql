-- The system the student wants instructions for; an ID from courses/environments.json.
ALTER TABLE profiles ADD COLUMN environment_id TEXT;
