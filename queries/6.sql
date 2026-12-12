
SELECT
    table_name,
    column_name,
    data_type,
    is_nullable,
    column_default
FROM information_schema.columns
WHERE table_schema = 'bananaq_bi'
AND table_name IN (
    'user_sessions',
    'scans',
    'feedback'
)
ORDER BY table_name, ordinal_position;
