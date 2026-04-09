-- Demo data for Lorphic SEO Dashboard
USE lorphic_seo;

-- Demo clients
INSERT INTO clients (name, website, contact_email) VALUES
('Acme Corporation', 'acmecorp.com', 'contact@acmecorp.com'),
('TechStart Inc', 'techstart.io', 'hello@techstart.io'),
('Green Living Co', 'greenlivingco.com', 'info@greenlivingco.com');

-- All users have password: password
INSERT INTO users (client_id, name, email, password, role) VALUES
(NULL, 'Admin User', 'admin@lorphic.com', '$2y$12$8.mPHI6HeeUT7uwZVaQgxefdRYsmldnvtxhvwsLTPVs894rRjhywS', 'admin');

INSERT INTO users (client_id, name, email, password, role) VALUES
(1, 'John Acme', 'john@acmecorp.com', '$2y$12$8.mPHI6HeeUT7uwZVaQgxefdRYsmldnvtxhvwsLTPVs894rRjhywS', 'client'),
(2, 'Sarah Tech', 'sarah@techstart.io', '$2y$12$8.mPHI6HeeUT7uwZVaQgxefdRYsmldnvtxhvwsLTPVs894rRjhywS', 'client'),
(3, 'Mike Green', 'mike@greenlivingco.com', '$2y$12$8.mPHI6HeeUT7uwZVaQgxefdRYsmldnvtxhvwsLTPVs894rRjhywS', 'client');

-- Keywords for Acme Corp
INSERT INTO keywords (client_id, keyword, target_url) VALUES
(1, 'acme products online', 'https://acmecorp.com/products'),
(1, 'best industrial tools', 'https://acmecorp.com/tools'),
(1, 'buy acme equipment', 'https://acmecorp.com/shop'),
(1, 'industrial solutions company', 'https://acmecorp.com'),
(1, 'acme customer service', 'https://acmecorp.com/support');

-- Keywords for TechStart
INSERT INTO keywords (client_id, keyword, target_url) VALUES
(2, 'saas startup solutions', 'https://techstart.io'),
(2, 'tech startup tools', 'https://techstart.io/tools'),
(2, 'startup software platform', 'https://techstart.io/platform');

-- Rankings data for Acme (last 30 days)
INSERT INTO rankings (keyword_id, position, previous_position, change_value, date) VALUES
(1, 4.0, 7.0, 3.0, DATE_SUB(CURDATE(), INTERVAL 30 DAY)),
(1, 3.5, 4.0, 0.5, DATE_SUB(CURDATE(), INTERVAL 20 DAY)),
(1, 3.0, 3.5, 0.5, DATE_SUB(CURDATE(), INTERVAL 10 DAY)),
(1, 2.0, 3.0, 1.0, CURDATE()),

(2, 12.0, 15.0, 3.0, DATE_SUB(CURDATE(), INTERVAL 30 DAY)),
(2, 9.0, 12.0, 3.0, DATE_SUB(CURDATE(), INTERVAL 20 DAY)),
(2, 7.0, 9.0, 2.0, DATE_SUB(CURDATE(), INTERVAL 10 DAY)),
(2, 5.0, 7.0, 2.0, CURDATE()),

(3, 18.0, 22.0, 4.0, DATE_SUB(CURDATE(), INTERVAL 30 DAY)),
(3, 14.0, 18.0, 4.0, DATE_SUB(CURDATE(), INTERVAL 20 DAY)),
(3, 11.0, 14.0, 3.0, DATE_SUB(CURDATE(), INTERVAL 10 DAY)),
(3, 8.0, 11.0, 3.0, CURDATE()),

(4, 6.0, 8.0, 2.0, DATE_SUB(CURDATE(), INTERVAL 30 DAY)),
(4, 5.0, 6.0, 1.0, DATE_SUB(CURDATE(), INTERVAL 20 DAY)),
(4, 4.0, 5.0, 1.0, DATE_SUB(CURDATE(), INTERVAL 10 DAY)),
(4, 3.0, 4.0, 1.0, CURDATE()),

(5, 25.0, 30.0, 5.0, DATE_SUB(CURDATE(), INTERVAL 30 DAY)),
(5, 20.0, 25.0, 5.0, DATE_SUB(CURDATE(), INTERVAL 20 DAY)),
(5, 15.0, 20.0, 5.0, DATE_SUB(CURDATE(), INTERVAL 10 DAY)),
(5, 10.0, 15.0, 5.0, CURDATE());

-- GSC Data for Acme (last 30 days)
INSERT INTO gsc_data (client_id, date, clicks, impressions, ctr, avg_position, query, page) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 29 DAY), 120, 2500, 4.80, 8.2, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 28 DAY), 135, 2700, 5.00, 7.9, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 27 DAY), 118, 2400, 4.92, 8.1, 'industrial tools', '/tools'),
(1, DATE_SUB(CURDATE(), INTERVAL 26 DAY), 142, 2800, 5.07, 7.5, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 156, 2900, 5.38, 7.2, 'buy acme', '/shop'),
(1, DATE_SUB(CURDATE(), INTERVAL 24 DAY), 168, 3100, 5.42, 6.8, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 23 DAY), 145, 2750, 5.27, 7.0, 'industrial tools', '/tools'),
(1, DATE_SUB(CURDATE(), INTERVAL 22 DAY), 172, 3200, 5.38, 6.5, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 21 DAY), 189, 3400, 5.56, 6.2, 'buy acme equipment', '/shop'),
(1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 201, 3600, 5.58, 5.9, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 19 DAY), 195, 3500, 5.57, 6.0, 'industrial solutions', '/'),
(1, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 214, 3750, 5.71, 5.7, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 17 DAY), 228, 3900, 5.85, 5.5, 'buy acme', '/shop'),
(1, DATE_SUB(CURDATE(), INTERVAL 16 DAY), 219, 3800, 5.76, 5.6, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 235, 4000, 5.88, 5.3, 'acme equipment', '/shop'),
(1, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 248, 4200, 5.90, 5.1, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 241, 4100, 5.88, 5.2, 'industrial tools', '/tools'),
(1, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 260, 4350, 5.98, 4.9, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 275, 4500, 6.11, 4.7, 'buy acme equipment', '/shop'),
(1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 289, 4700, 6.15, 4.5, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 301, 4900, 6.14, 4.3, 'industrial solutions', '/'),
(1, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 315, 5100, 6.18, 4.1, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 328, 5250, 6.25, 3.9, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 342, 5400, 6.33, 3.7, 'buy acme', '/shop'),
(1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 356, 5600, 6.36, 3.5, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 371, 5800, 6.40, 3.3, 'acme equipment', '/shop'),
(1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 385, 6000, 6.42, 3.2, 'acme products', '/products'),
(1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 399, 6200, 6.44, 3.0, 'industrial tools', '/tools'),
(1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 412, 6400, 6.44, 2.9, 'acme products', '/products'),
(1, CURDATE(), 425, 6500, 6.54, 2.8, 'acme products', '/products');

-- Activities for Acme
INSERT INTO activities (client_id, type, title, description, created_by, created_at) VALUES
(1, 'backlink', 'High-DA Backlink Acquired', 'Secured a DA 72 backlink from IndustryToday.com pointing to the products page.', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'technical', 'Core Web Vitals Improved', 'Fixed LCP issues on homepage. LCP score improved from 4.2s to 1.8s. Fixed CLS layout shift issues.', 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 'content', 'Blog Content Published', 'Published 3 new SEO-optimized blog posts targeting long-tail keywords in the industrial tools niche.', 1, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(1, 'backlink', 'Press Release Distributed', 'Distributed press release across 15 media outlets. 8 backlinks confirmed so far.', 1, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(1, 'technical', 'Schema Markup Added', 'Added structured data markup (Product, Organization, BreadcrumbList) to key landing pages.', 1, DATE_SUB(NOW(), INTERVAL 14 DAY)),
(1, 'content', 'Meta Tags Optimized', 'Rewrote title tags and meta descriptions for 22 product pages targeting priority keywords.', 1, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(1, 'backlink', 'Guest Post Published', 'Guest post live on TechIndustry.net with 2 do-follow links back to target pages.', 1, DATE_SUB(NOW(), INTERVAL 21 DAY)),
(1, 'technical', 'Site Speed Audit', 'Completed full site speed audit. Compressed images saving 2.3MB total. Enabled caching headers.', 1, DATE_SUB(NOW(), INTERVAL 25 DAY)),
(1, 'technical', 'Broken Links Fixed', 'Found and fixed 14 broken internal links found via Screaming Frog crawl.', 1, DATE_SUB(NOW(), INTERVAL 28 DAY));
