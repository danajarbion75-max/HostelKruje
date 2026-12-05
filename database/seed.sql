INSERT INTO rooms (id,type,name,description,capacity,nightly_rate,amenities) VALUES
(1,'female','Female Dormitory','A light-filled shared room for women, with individual bunks and personal lockers.',6,NULL,'Personal lockers, air conditioning'),
(2,'male','Male Dormitory','A comfortable shared room for men, with individual bunks and space to settle in.',6,NULL,'Personal lockers, air conditioning'),
(3,'private','Private Room 1','A quiet room of your own after a day in the mountains.',2,NULL,'Air conditioning'),
(4,'private','Private Room 2','A quiet room of your own after a day in the mountains.',2,NULL,'Air conditioning'),
(5,'private','Private Room 3','A quiet room of your own after a day in the mountains.',2,NULL,'Air conditioning');

INSERT INTO room_images (room_id,path,alt) VALUES
(1,'img/optimized/female-dorm.webp','Bunk beds in the female dormitory'),
(2,'img/optimized/male-dorm.webp','Bunk beds and lockers in the male dormitory'),
(3,'img/optimized/private-1.webp','Double bed and bedside table in a private room'),
(4,'img/optimized/private-2.webp','Double bed in a private room'),
(5,'img/optimized/private-3.webp','Private room with a double bed and television');

INSERT INTO amenities (icon,name,sort_order) VALUES
('wifi','Free Wi-Fi',10),('snow','Air Conditioning',20),('lock','Personal Lockers',30),
('shower','Female Bathroom',40),('shower','Male Bathroom',50),('sofa','Common Area',60),
('cup','Bar Area',70),('kitchen','Shared Kitchen',80),('laundry','Washing Machine / Laundry',90);
