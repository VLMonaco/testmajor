-- Migration: Add test_steps table
-- Date: 2025-09-08
-- Description: Creates test_steps table to store step-by-step test instructions

CREATE TABLE test_steps (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    test_case_id INTEGER NOT NULL,
    step_number INTEGER NOT NULL,
    description TEXT NOT NULL,
    expected_result TEXT,
    actual_result TEXT,
    step_status TEXT CHECK(step_status IN ('not_executed', 'passed', 'failed', 'blocked', 'skipped')) DEFAULT 'not_executed',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (test_case_id) REFERENCES test_cases(id) ON DELETE CASCADE,
    UNIQUE(test_case_id, step_number)
);

-- Index for better performance
CREATE INDEX idx_test_steps_test_case_id ON test_steps(test_case_id);
CREATE INDEX idx_test_steps_step_number ON test_steps(test_case_id, step_number);