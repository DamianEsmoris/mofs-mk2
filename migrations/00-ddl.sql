CREATE TABLE account(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    description VARCHAR(255) UNIQUE,
    disabled_at DATE DEFAULT NULL
);

CREATE TABLE movement(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    source_account_id INTEGER,
    target_account_id INTEGER,
    value DECIMAL(10, 2),
    date DATE NOT NULL,
    strategy VARCHAR(32) NOT NULL,
    description VARCHAR(255),

    FOREIGN KEY (source_account_id) REFERENCES account (id),
    FOREIGN KEY (target_account_id) REFERENCES account (id)
);

CREATE TABLE template(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    source_account_id INTEGER,
    target_account_id INTEGER,
    value DECIMAL(10, 2),
    strategy VARCHAR(32) NOT NULL,
    description VARCHAR(255),
    nth_day_month INTEGER DEFAULT NULL,
    nth_business_day_month INTEGER DEFAULT NULL,
    from_date DATE DEFAULT CURRENT_DATE,
    until_date DATE DEFAULT NULL,

    FOREIGN KEY (source_account_id) REFERENCES account (id),
    FOREIGN KEY (target_account_id) REFERENCES account (id),

    CHECK (
        (nth_day_month IS NOT NULL AND nth_business_day_month IS NULL) OR
        (nth_business_day_month IS NOT NULL AND nth_day_month IS NULL)
    )
);

CREATE TABLE tag(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    description VARCHAR(255) UNIQUE,
    disabled_at DATE DEFAULT NULL
);

CREATE TABLE movement_tag(
    movement_id INTEGER,
    tag_id INTEGER,

    FOREIGN KEY (movement_id) REFERENCES movement (id),
    FOREIGN KEY (tag_id) REFERENCES tag (id)
);

CREATE TABLE template_tag (
    template_id INTEGER,
    tag_id INTEGER,

    FOREIGN KEY (template_id) REFERENCES template (id),
    FOREIGN KEY (tag_id) REFERENCES tag (id)
);

CREATE TABLE template_trigger_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    template_id INTEGER,
    execution_type varchar(32) DEFAULT 'automatic',
    execution_date DATE DEFAULT CURRENT_DATE,

    FOREIGN KEY (template_id) REFERENCES template (id),

    CHECK (execution_type IN ('manual', 'automatic'))
);
