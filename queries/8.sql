USE bananaq_bi;

SELECT
    (SELECT COUNT(*) FROM user_sessions) AS total_sessions,
    (SELECT COUNT(*) FROM scans) AS total_scans,
    (SELECT COUNT(*) FROM feedback) AS total_feedback;