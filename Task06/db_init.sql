PRAGMA foreign_keys = ON;

-- Удаляем таблицы в обратном порядке зависимостей
DROP TABLE IF EXISTS work_records;
DROP TABLE IF EXISTS appointment_services;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS schedules;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS employees;

-- 1. Сотрудники (Кадровый учет)
CREATE TABLE employees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    position TEXT NOT NULL,
    hire_date TEXT NOT NULL DEFAULT (DATE('now')),
    dismissal_date TEXT,
    -- Ограничение: процент от 0 до 100
    salary_percentage REAL NOT NULL CHECK(salary_percentage >= 0 AND salary_percentage <= 100),
    status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'fired')),
    phone TEXT,
    email TEXT
);

-- 2. Справочник услуг
CREATE TABLE services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    duration_minutes INTEGER NOT NULL CHECK(duration_minutes > 0),
    price REAL NOT NULL CHECK(price >= 0)
);

-- 3. Индивидуальный график работы
CREATE TABLE schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    employee_id INTEGER NOT NULL,
    day_of_week INTEGER NOT NULL CHECK(day_of_week BETWEEN 1 AND 7),
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT, -- ИСПРАВЛЕНО: было CASCADE
    UNIQUE (employee_id, day_of_week) -- ИСПРАВЛЕНО: запрет дублей на один день
);

-- 4. Предварительная запись
CREATE TABLE appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    employee_id INTEGER NOT NULL,
    client_name TEXT NOT NULL,
    client_phone TEXT,
    appointment_date TEXT NOT NULL,
    appointment_time TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'scheduled' CHECK(status IN ('scheduled', 'completed', 'cancelled')),
    total_price REAL NOT NULL DEFAULT 0 CHECK(total_price >= 0),
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT,
    UNIQUE (employee_id, appointment_date, appointment_time) -- ИСПРАВЛЕНО: контроль занятости!
);

-- 5. Связь Запись-Услуги (Many-to-Many)
CREATE TABLE appointment_services (
    appointment_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    PRIMARY KEY (appointment_id, service_id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

-- 6. Фактически выполненные работы
CREATE TABLE work_records (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    appointment_id INTEGER NOT NULL,
    employee_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    work_date TEXT NOT NULL,
    work_time TEXT NOT NULL,
    revenue REAL NOT NULL CHECK(revenue >= 0),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE RESTRICT,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

-- Индексы для ускорения поиска
CREATE INDEX idx_employees_status ON employees(status);
CREATE INDEX idx_appointments_employee_date ON appointments(employee_id, appointment_date);

INSERT INTO employees (name, position, hire_date, dismissal_date, salary_percentage, status, phone, email) VALUES
('Иванов Иван Иванович', 'Мастер', '2025-01-15', NULL, 25.5, 'active', '+7-900-123-45-67', 'ivanov@sto.ru'),
('Петров Петр Петрович', 'Мастер', '2025-03-20', NULL, 30.0, 'active', '+7-900-234-56-78', 'petrov@sto.ru'),
('Сидоров Сидор Сидорович', 'Мастер', '2024-11-10', '2025-10-15', 28.0, 'fired', '+7-900-345-67-89', 'sidorov@sto.ru');

INSERT INTO services (name, duration_minutes, price) VALUES
('Замена масла', 30, 1500.00),
('Замена тормозных колодок', 60, 3500.00),
('Диагностика двигателя', 45, 2500.00);

INSERT INTO schedules (employee_id, day_of_week, start_time, end_time) VALUES
(1, 1, '09:00', '18:00'), (1, 2, '09:00', '18:00'),
(2, 2, '10:00', '19:00'), (2, 3, '10:00', '19:00');

-- Запись клиента (Мастер 1 занят 25.11 в 10:00)
INSERT INTO appointments (employee_id, client_name, client_phone, appointment_date, appointment_time, status, total_price) VALUES
(1, 'Волков Алексей', '+7-911-111-11-11', '2025-11-25', '10:00', 'completed', 4000.00);

-- Попытка записать того же мастера на то же время (Выдаст ошибку UNIQUE constraint failed - это правильно!)
-- INSERT INTO appointments (employee_id, client_name, appointment_date, appointment_time, status, total_price) VALUES
-- (1, 'Орлов Дмитрий', '2025-11-25', '10:00', 'scheduled', 5500.00);

INSERT INTO appointment_services (appointment_id, service_id) VALUES
(1, 2), (1, 3); -- На одну запись две услуги

INSERT INTO work_records (appointment_id, employee_id, service_id, work_date, work_time, revenue) VALUES
(1, 1, 2, '2025-11-25', '10:00', 3500.00),
(1, 1, 3, '2025-11-25', '11:00', 2500.00);