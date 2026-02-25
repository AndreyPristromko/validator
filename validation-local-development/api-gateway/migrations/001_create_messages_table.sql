CREATE TABLE IF NOT EXISTS messages (
    id SERIAL PRIMARY KEY,
    data JSONB NOT NULL,
    created_at TIMESTAMP NOT NULL,
    is_validated BOOLEAN NOT NULL DEFAULT FALSE,
    validated_at TIMESTAMP NULL,
    locked_at TIMESTAMP NULL,
    delivery_attempts INTEGER NOT NULL DEFAULT 0
); 