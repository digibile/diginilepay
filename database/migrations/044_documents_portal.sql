-- مدارک: منبع بارگذاری (کارمند/پرتال مشتری) و مدارک الزامی قابل‌تنظیم در سیاست اعتباری
ALTER TABLE customer_documents ADD COLUMN source VARCHAR(10) NOT NULL DEFAULT 'staff';
ALTER TABLE credit_policies ADD COLUMN required_docs VARCHAR(120) NOT NULL DEFAULT 'national_card';
