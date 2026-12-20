CREATE TABLE admins (
 id BIGSERIAL PRIMARY KEY, email VARCHAR(255) UNIQUE NOT NULL,
 password_hash TEXT NOT NULL, created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE TABLE categories (id BIGSERIAL PRIMARY KEY, name VARCHAR(120) UNIQUE NOT NULL, active BOOLEAN NOT NULL DEFAULT true);
CREATE TABLE brands (id BIGSERIAL PRIMARY KEY, name VARCHAR(120) UNIQUE NOT NULL, logo_url TEXT, active BOOLEAN NOT NULL DEFAULT true);
CREATE TABLE products (
 id BIGSERIAL PRIMARY KEY, name VARCHAR(255) NOT NULL, slug VARCHAR(255) UNIQUE NOT NULL,
 description TEXT NOT NULL DEFAULT '', price NUMERIC(12,2) NOT NULL CHECK(price >= 0),
 category_id BIGINT REFERENCES categories(id), brand_id BIGINT REFERENCES brands(id),
 image_url TEXT, active BOOLEAN NOT NULL DEFAULT true,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE TABLE product_images (
 id BIGSERIAL PRIMARY KEY, product_id BIGINT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
 image_url TEXT NOT NULL, alt_text VARCHAR(255), sort_order INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE inventory (
 product_id BIGINT PRIMARY KEY REFERENCES products(id) ON DELETE CASCADE,
 stock INTEGER NOT NULL DEFAULT 0 CHECK(stock >= 0), updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE TABLE customers (
 id BIGSERIAL PRIMARY KEY, name VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL,
 phone VARCHAR(60), created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE TABLE meetup_locations (
 id BIGSERIAL PRIMARY KEY, name VARCHAR(180) NOT NULL, address TEXT NOT NULL,
 instructions TEXT, active BOOLEAN NOT NULL DEFAULT true
);
CREATE TABLE payment_methods (
 id BIGSERIAL PRIMARY KEY, code VARCHAR(40) UNIQUE NOT NULL,
 display_name VARCHAR(100) NOT NULL, qr_image_url TEXT,
 instructions TEXT, active BOOLEAN NOT NULL DEFAULT true
);
CREATE TABLE store_settings (
 setting_key VARCHAR(120) PRIMARY KEY, setting_value TEXT
);
CREATE TABLE monthly_order_counters (
 month_key CHAR(6) PRIMARY KEY, last_number INTEGER NOT NULL CHECK(last_number >= 0)
);
CREATE TABLE orders (
 id BIGSERIAL PRIMARY KEY, order_number VARCHAR(32) UNIQUE NOT NULL,
 customer_id BIGINT NOT NULL REFERENCES customers(id),
 fulfillment_type VARCHAR(20) NOT NULL CHECK(fulfillment_type IN ('pickup','meetup')),
 meetup_location_id BIGINT REFERENCES meetup_locations(id),
 payment_method_code VARCHAR(40) NOT NULL,
 status VARCHAR(30) NOT NULL DEFAULT 'new_order',
 subtotal NUMERIC(12,2) NOT NULL CHECK(subtotal >= 0),
 total NUMERIC(12,2) NOT NULL CHECK(total >= 0),
 cancellation_reason TEXT, cancelled_at TIMESTAMPTZ,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
 CHECK ((fulfillment_type = 'pickup' AND meetup_location_id IS NULL) OR fulfillment_type = 'meetup')
);
CREATE TABLE order_items (
 id BIGSERIAL PRIMARY KEY, order_id BIGINT NOT NULL REFERENCES orders(id),
 product_id BIGINT REFERENCES products(id), product_name VARCHAR(255) NOT NULL,
 unit_price NUMERIC(12,2) NOT NULL, quantity INTEGER NOT NULL CHECK(quantity > 0),
 line_total NUMERIC(12,2) NOT NULL
);
CREATE TABLE payments (
 id BIGSERIAL PRIMARY KEY, order_id BIGINT NOT NULL REFERENCES orders(id),
 method_code VARCHAR(40) NOT NULL, amount NUMERIC(12,2) NOT NULL,
 transaction_reference VARCHAR(180), proof_url TEXT,
 status VARCHAR(30) NOT NULL DEFAULT 'awaiting_payment',
 created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX orders_created_at_idx ON orders(created_at DESC);
CREATE INDEX products_active_idx ON products(active);
INSERT INTO payment_methods(code,display_name,instructions) VALUES
 ('pickup','Payment upon Pickup','Pay when collecting your order.'),
 ('gcash','GCash','Scan the store QR code and submit your payment reference.'),
 ('paymaya','PayMaya','Scan the store QR code and submit your payment reference.'),
 ('gotyme','GoTyme','Scan the store QR code and submit your payment reference.')
ON CONFLICT(code) DO NOTHING;
