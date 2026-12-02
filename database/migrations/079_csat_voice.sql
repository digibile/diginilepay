-- نظرسنجی رضایت برای تماس تلفنی: voice_call_id (۰ = نظرسنجی تیکت) و یکتایی روی (شرکت، تیکت، تماس)
ALTER TABLE csat_surveys ADD COLUMN voice_call_id BIGINT UNSIGNED NOT NULL DEFAULT 0;
DROP INDEX ux_csat_ticket ON csat_surveys;
CREATE UNIQUE INDEX ux_csat_target ON csat_surveys (company_id, ticket_id, voice_call_id);
