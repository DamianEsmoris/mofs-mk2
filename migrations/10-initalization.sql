INSERT INTO account (description) VALUES
    ('income'),
    ('expense'),
    ('checking'),
    ('emergency fund'),
    ('savings');

INSERT INTO template(
    source_account_id,
    target_account_id,
    value,
    strategy,
    description,
    nth_business_day_month
) values (
    (select id from account where description = 'income'),
    (select id from account where description = 'checking'),
    0,
    'proation',
    'salary',
    5
);
