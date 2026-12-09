
-- Create the Tables
CREATE TABLE Level (
    LevelID INT AUTO_INCREMENT PRIMARY KEY,
    LevelName VARCHAR(30) NOT NULL UNIQUE
);

CREATE TABLE Course (
    CourseID INT AUTO_INCREMENT PRIMARY KEY,
    Title VARCHAR(100) NOT NULL,
    Description VARCHAR(255) NOT NULL,
    Image VARCHAR(100) NOT NULL,
    Alt VARCHAR(255) NOT NULL,
    Length INT NOT NULL,
    LevelID INT NOT NULL,
    FOREIGN KEY (LevelID) REFERENCES Level(LevelID)
);

CREATE TABLE Note (
    NoteID INT AUTO_INCREMENT PRIMARY KEY,
    Title VARCHAR(100) NOT NULL,
    CourseID INT NOT NULL,
    FOREIGN KEY (CourseID) REFERENCES Course(CourseID)
);

CREATE TABLE NotePoint (
    PointID INT AUTO_INCREMENT PRIMARY KEY,
    PointText VARCHAR(255) NOT NULL,
    NoteID INT NOT NULL,
    FOREIGN KEY (NoteID) REFERENCES Note(NoteID)
);

CREATE TABLE Resource (
    ResourceID INT AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(100) NOT NULL,
    Url VARCHAR(255) NOT NULL,
    CourseID INT NOT NULL,
    FOREIGN KEY (CourseID) REFERENCES Course(CourseID)
);

--  Insert Sample Data
INSERT INTO Level (LevelID, LevelName) VALUES
(1, 'Beginner'),
(2, 'Intermediate'),
(3, 'Advanced');

INSERT INTO Course (CourseID, Title, Description, Image, Alt, Length, LevelID) VALUES
(1, 'Full Stack Web Development', 'How the browser, PHP and MySQL work together to build a web application.', 'medias/fullstack.png', 'Diagram showing browser, PHP server, and MySQL database flow', 12, 1),
(2, 'Computer Networking', 'Layers, IP addressing, ports and how a request travels across a network.', 'medias/computer_networking.png', 'Diagram showing client request passing through router and DNS to a server', 10, 1),
(3, 'Cyber Security Architecture and Operations', 'Network segmentation, least privilege and reading logs to spot unusual activity.', 'medias/CSA.png', 'Diagram illustrating separated network zones and monitoring logs', 8, 2);

INSERT INTO Note (NoteID, Title, CourseID) VALUES
(1, 'Client, Server, and Database Flow', 1),
(2, 'Semantic HTML & CSS Layout Rules', 1),
(3, 'Layers, Addressing & Ports', 2),
(4, 'Architecture & Operations Basics', 3);

INSERT INTO NotePoint (PointID, PointText, NoteID) VALUES
(1, 'Frontend: HTML for structure, CSS for layout and responsiveness, JavaScript for browser behavior', 1),
(2, 'Backend: PHP scripts running on the server', 1),
(3, 'Database: MySQL tables and queries', 1),
(4, 'Landmarks: header, nav, main, aside, footer', 2),
(5, 'Flexbox: layout in one direction (row or column), such as the navbar', 2),
(6, 'CSS Grid: layout in two directions (rows and columns), such as the page layout or card grid', 2),
(7, 'Responsive widths: test at 375px (phone), 768px (tablet), and 1200px (desktop)', 2),
(8, 'OSI and TCP/IP models: how data moves from physical frames up to application protocols', 3),
(9, 'IPv4 and CIDR: network vs. host bits and subnet masks', 3),
(10, 'Core services: DNS (53), HTTP (80), HTTPS (443), SSH (22), ICMP for reachability checks', 3),
(11, 'Architecture: network segmentation, least privilege, and reducing exposed services', 4),
(12, 'Operations: reading system/network logs, tracking baseline traffic, and applying updates', 4),
(13, 'Web awareness: validating inputs and protecting sessions and credentials', 4);

INSERT INTO Resource (ResourceID, Name, Url, CourseID) VALUES
(1, 'W3Schools HTML & CSS', 'https://www.w3schools.com/', 1),
(2, 'PHP Documentation', 'https://www.php.net/docs.php', 1),
(3, 'MDN Web Docs', 'https://developer.mozilla.org/', 1),
(4, 'Traversy Media', 'https://www.youtube.com/@TraversyMedia', 1),
(5, 'NetworkChuck', 'https://www.youtube.com/@NetworkChuck', 2),
(6, 'John Hammond', 'https://www.youtube.com/@_JohnHammond', 3);

-- JOIN Queries
-- INNER JOIN
SELECT n.Title, c.Title AS CourseTitle
FROM Note n
INNER JOIN Course c ON n.CourseID = c.CourseID;

-- INNER JOIN across more tables
SELECT c.Title AS CourseTitle, l.LevelName, c.Length, n.Title AS NoteTitle, p.PointText
FROM Course c
INNER JOIN Level l ON c.LevelID = l.LevelID
INNER JOIN Note n ON c.CourseID = n.CourseID
INNER JOIN NotePoint p ON n.NoteID = p.NoteID;

-- LEFT JOIN
SELECT l.LevelName, c.Title
FROM Level l
LEFT JOIN Course c ON l.LevelID = c.LevelID;

-- INNER JOIN for comparison
SELECT l.LevelName, c.Title
FROM Level l
INNER JOIN Course c ON l.LevelID = c.LevelID;

-- 6. Create a View
CREATE VIEW course_notes AS
SELECT c.Title AS CourseTitle, n.Title AS NoteTitle
FROM Course c
INNER JOIN Note n ON c.CourseID = n.CourseID;

SELECT * FROM course_notes;

-- 7. Aggregation and GROUP BY
SELECT CourseID, COUNT(*) AS NoteCount
FROM Note
GROUP BY CourseID;

-- 8. Common Table Expression (CTE)
WITH NoteCounts AS (
    SELECT CourseID, COUNT(*) AS NoteCount
    FROM Note
    GROUP BY CourseID
)
SELECT c.Title, nc.NoteCount
FROM NoteCounts nc
INNER JOIN Course c ON nc.CourseID = c.CourseID;
