
CREATE DATABASE IF NOT EXISTS bananaq_bi;

USE bananaq_bi;

-- 1. USER SESSIONS
CREATE TABLE IF NOT EXISTS user_sessions (
    session_id CHAR(36) PRIMARY KEY,
    owner_id CHAR(36) NULL,
    started_at DATETIME(6) NOT NULL,
    last_active_at DATETIME(6) NOT NULL,
    ended_at DATETIME(6) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    CONSTRAINT user_sessions_time_order
        CHECK (
            last_active_at >= started_at
            AND (ended_at IS NULL OR ended_at >= started_at)
        )
) ENGINE=InnoDB;


-- 2. SCANS
CREATE TABLE IF NOT EXISTS scans (
    scan_id CHAR(36) PRIMARY KEY,
    owner_id CHAR(36) NULL,
    session_id CHAR(36) NOT NULL,
    image_path TEXT NULL,
    predicted_disease TEXT NULL,
    confidence_score FLOAT NULL,
    is_banana_leaf BOOLEAN NOT NULL,
    scanned_at DATETIME(6) NOT NULL,

    CONSTRAINT scans_session_fk
        FOREIGN KEY (session_id)
        REFERENCES user_sessions(session_id)
        ON DELETE CASCADE,

    CONSTRAINT scans_confidence_range
        CHECK (
            confidence_score IS NULL
            OR confidence_score BETWEEN 0 AND 1
        ),

    CONSTRAINT scans_prediction_consistency
        CHECK (
            (
                is_banana_leaf = TRUE
                AND predicted_disease IS NOT NULL
                AND confidence_score IS NOT NULL
            )
            OR
            (
                is_banana_leaf = FALSE
                AND predicted_disease IS NULL
                AND confidence_score IS NULL
            )
        )
) ENGINE=InnoDB;


-- 3. FEEDBACK
CREATE TABLE IF NOT EXISTS feedback (
    feedback_id CHAR(36) PRIMARY KEY,
    owner_id CHAR(36) NULL,
    scan_id CHAR(36) NOT NULL UNIQUE,
    accuracy_rating VARCHAR(30) NOT NULL,
    comments VARCHAR(2000) NOT NULL DEFAULT '',
    submitted_at DATETIME(6) NOT NULL,

    CONSTRAINT feedback_scan_fk
        FOREIGN KEY (scan_id)
        REFERENCES scans(scan_id)
        ON DELETE CASCADE,

    CONSTRAINT feedback_rating_allowed
        CHECK (
            accuracy_rating IN (
                'Very Accurate',
                'Accurate',
                'Not Sure',
                'Inaccurate',
                'Very Inaccurate'
            )
        )
) ENGINE=InnoDB;


-- 4. INDEXES
CREATE INDEX user_sessions_owner_id_idx
    ON user_sessions(owner_id);

CREATE INDEX scans_owner_id_idx
    ON scans(owner_id);

CREATE INDEX scans_session_id_idx
    ON scans(session_id);

CREATE INDEX scans_scanned_at_idx
    ON scans(scanned_at);

CREATE INDEX feedback_owner_id_idx
    ON feedback(owner_id);

CREATE INDEX feedback_submitted_at_idx
    ON feedback(submitted_at);


-- 5. VERIFY TABLES
SHOW TABLES;
