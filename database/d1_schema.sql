-- Cloudflare D1 (SQLite) Schema & Seed Data for Clearance Management System
-- Converted from dms.sql preserving exact column order for PDO::fetchColumn(index) compatibility.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS system_facultydata (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  faculty_name TEXT NOT NULL,
  created_on TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS system_sessiondata (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  session_name TEXT NOT NULL,
  created_on TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS system_departmentdata (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  dept_name TEXT NOT NULL,
  created_on TEXT DEFAULT NULL,
  fid_id INTEGER NOT NULL,
  FOREIGN KEY (fid_id) REFERENCES system_facultydata(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS bursary_schoolfees (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  amount TEXT NOT NULL,
  did_id INTEGER DEFAULT NULL,
  sid_id INTEGER DEFAULT NULL,
  FOREIGN KEY (did_id) REFERENCES system_departmentdata(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (sid_id) REFERENCES system_sessiondata(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS account_studentprofile (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  fullname TEXT NOT NULL,
  matric TEXT NOT NULL,
  password TEXT NOT NULL,
  dept_name_id INTEGER DEFAULT NULL,
  session_id INTEGER DEFAULT NULL,
  FOREIGN KEY (dept_name_id) REFERENCES system_departmentdata(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (session_id) REFERENCES system_sessiondata(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS payment (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  feesId INTEGER NOT NULL,
  studentId INTEGER NOT NULL,
  amount TEXT NOT NULL,
  datePaid TEXT NOT NULL,
  FOREIGN KEY (feesId) REFERENCES bursary_schoolfees(id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (studentId) REFERENCES account_studentprofile(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS confirmed_payment (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  feesId INTEGER NOT NULL,
  studentId INTEGER NOT NULL,
  directory TEXT DEFAULT NULL,
  amount TEXT DEFAULT NULL,
  dateConfirmed TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  fullname TEXT NOT NULL,
  username TEXT NOT NULL,
  password TEXT NOT NULL,
  created_on TEXT DEFAULT NULL
);

CREATE INDEX IF NOT EXISTS idx_student_dept ON account_studentprofile(dept_name_id);
CREATE INDEX IF NOT EXISTS idx_student_session ON account_studentprofile(session_id);
CREATE INDEX IF NOT EXISTS idx_fees_dept ON bursary_schoolfees(did_id);
CREATE INDEX IF NOT EXISTS idx_fees_session ON bursary_schoolfees(sid_id);
CREATE INDEX IF NOT EXISTS idx_payment_fees ON payment(feesId);
CREATE INDEX IF NOT EXISTS idx_payment_student ON payment(studentId);
CREATE INDEX IF NOT EXISTS idx_dept_faculty ON system_departmentdata(fid_id);

-- Seed Data
INSERT OR IGNORE INTO system_facultydata (id, faculty_name, created_on) VALUES
(1, 'Law', '2019-06-14 00:00:00.000288'),
(2, 'Social Science', '2019-06-14 00:00:00.000288'),
(3, 'Humanities', '2019-06-05 13:54:44pm');

INSERT OR IGNORE INTO system_sessiondata (id, session_name, created_on) VALUES
(1, '2014/2015', '2019-06-05 14:03:02pm'),
(2, '2015/2016', '2019-06-05 14:03:02pm'),
(3, '2016/2017', '2019-06-05 14:13:31pm');

INSERT OR IGNORE INTO system_departmentdata (id, dept_name, created_on, fid_id) VALUES
(1, 'Law', NULL, 1),
(2, 'Psychology', '2019-06-05 14:03:02pm', 2),
(3, 'Sociology', '2019-06-05 14:52:19pm', 2),
(4, 'History', '2019-06-05 14:52:36pm', 3);

INSERT OR IGNORE INTO bursary_schoolfees (id, amount, did_id, sid_id) VALUES
(1, '200500', 1, 1),
(2, '670000', 1, 2),
(3, '22', 2, 2);

INSERT OR IGNORE INTO account_studentprofile (id, fullname, matric, password, dept_name_id, session_id) VALUES
(1, 'Ayinde Wasiu', '15N02/012', '5212ff879101c62047ba7646fd63aba5', 2, 1),
(2, 'Odewale Ayuba', '1234', '81dc9bdb52d04dc20036dbd8313ed055', 1, 2),
(3, 'Ojewole Ijiwere', '15N04/004', 'cf5f668e9b5aaa8c04929599a3de8517', 4, 2);

INSERT OR IGNORE INTO payment (id, feesId, studentId, amount, datePaid) VALUES
(1, 2, 2, '20000', '2019-08-12'),
(2, 2, 2, '400500', ''),
(3, 2, 2, '150000', '2019-06-05 14:07:43pm');

INSERT OR IGNORE INTO users (id, fullname, username, password, created_on) VALUES
(1, 'Adebola', 'debola', 'f57b5bfccccfd94ea60fc9303b54665f', '2019-06-05 15:52:52pm'),
(2, 'CampCodes', 'campcodes', 'ac09c14446487b84da336c98e97d45a8', '2021-04-28 13:03:27pm'),
(3, 'admin', 'admin', '0192023a7bbd73250516f069df18b500', '2021-07-13 18:43:40pm'),
(4, 'test', 'test', '098f6bcd4621d373cade4e832627b4f6', '2021-07-13 18:45:17pm'),
(5, 'sample', 'sample', '5e8ff9bf55ba3508199d22e984129be6', '2021-07-13 18:46:22pm');
