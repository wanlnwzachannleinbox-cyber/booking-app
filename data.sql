USE booking_lesson;
INSERT INTO customers (id, name) VALUES
(1,'กานต์'),(2,'มิน'),(3,'นนท์'),(4,'ฟ้า'),(5,'พิม');
INSERT INTO dining_tables (id, table_number, seats) VALUES
(1,1,2),(2,2,4),(3,3,4),(4,4,6),(5,5,2);
INSERT INTO menus (id, name, price) VALUES
(1,'ข้าวผัด',60),(2,'ข้าวกะเพรา',55),(3,'ต้มยำกุ้ง',120),(4,'ชาไทย',35),(5,'น้ำเปล่า',15);
INSERT INTO bookings (id, customer_id, table_id, booking_date, booking_time, status) VALUES
(1,1,1,'2026-12-23','10:00:00','ยืนยัน'),
(2,2,2,'2026-12-23','11:00:00','ยกเลิก'),
(3,3,3,'2026-12-24','12:00:00','รอยืนยัน'),
(4,4,4,'2026-12-24','13:00:00','ยืนยัน'),
(5,5,5,'2026-12-25','14:00:00','ยืนยัน');
INSERT INTO booking_items (booking_id, menu_id, quantity) VALUES
(1,1,2),(2,2,1),(3,3,1),(4,4,2),(5,5,1);
