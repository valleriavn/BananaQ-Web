SELECT
    user,
    host,
    plugin,
    account_locked
FROM mysql.user
WHERE user = 'bananaq_bi_app';