USE bananaq_bi;

CREATE TABLE IF NOT EXISTS sync_history (
    sync_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    started_at DATETIME(6) NOT NULL,
    completed_at DATETIME(6) NULL,
    sessions_processed INT NOT NULL DEFAULT 0,
    scans_processed INT NOT NULL DEFAULT 0,
    feedback_processed INT NOT NULL DEFAULT 0,
    sync_status VARCHAR(30) NOT NULL,
    error_message TEXT NULL
);