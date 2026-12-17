-- Включаем внешние ключи
PRAGMA foreign_keys = ON;

-- Удаляем старые таблицы (в обратном порядке)
DROP TABLE IF EXISTS movie_tags;
DROP TABLE IF EXISTS movie_genres;
DROP TABLE IF EXISTS ratings;
DROP TABLE IF EXISTS tags_dict;
DROP TABLE IF EXISTS genres;
DROP TABLE IF EXISTS movies;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS occupations;

-- Справочник профессий
CREATE TABLE occupations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

-- Пользователи
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    gender TEXT NOT NULL CHECK(gender IN ('male', 'female')),
    register_date TEXT NOT NULL DEFAULT (DATE('now')),
    occupation_id INTEGER,
    FOREIGN KEY (occupation_id) REFERENCES occupations(id) ON DELETE SET NULL
);

-- Фильмы (без поля genres - это было нарушением 1НФ!)
CREATE TABLE movies (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    year INTEGER
);

-- Справочник жанров
CREATE TABLE genres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

-- Связь фильмов и жанров (Many-to-Many)
CREATE TABLE movie_genres (
    movie_id INTEGER NOT NULL,
    genre_id INTEGER NOT NULL,
    PRIMARY KEY (movie_id, genre_id),
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
);

-- Справочник тегов
CREATE TABLE tags_dict (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

-- Оценки
CREATE TABLE ratings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    movie_id INTEGER NOT NULL,
    rating REAL NOT NULL CHECK(rating >= 0 AND rating <= 5),
    timestamp INTEGER NOT NULL DEFAULT (strftime('%s', 'now')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE RESTRICT
);

-- Теги к фильмам
CREATE TABLE movie_tags (
    user_id INTEGER NOT NULL,
    movie_id INTEGER NOT NULL,
    tag_id INTEGER NOT NULL,
    timestamp INTEGER NOT NULL DEFAULT (strftime('%s', 'now')),
    PRIMARY KEY (user_id, movie_id, tag_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE RESTRICT,
    FOREIGN KEY (tag_id) REFERENCES tags_dict(id) ON DELETE CASCADE
);

-- Индексы
CREATE INDEX idx_users_name ON users(name);
CREATE INDEX idx_movies_title ON movies(title);
CREATE INDEX idx_movies_year ON movies(year);

-- ==========================================
-- НАЧАЛЬНЫЕ ДАННЫЕ (немного, для проверки структуры)
-- ==========================================

-- Профессии
INSERT INTO occupations (name) VALUES ('student'), ('technician'), ('writer'), ('engineer'), ('other');

-- Жанры
INSERT INTO genres (name) VALUES 
('Action'), ('Animation'), ('Children'), ('Comedy'), ('Fantasy'),
('Romance'), ('Drama'), ('Adventure'), ('War'), ('Musical');

-- Пользователи
INSERT INTO users (name, email, gender, register_date, occupation_id) VALUES
('Devonte Stamm', 'marianne@bartoletti.com', 'male', '2010-09-19', 2),
('Dianna Herzog', 'jarrell@gmail.com', 'female', '2013-11-19', 3);

-- Фильмы
INSERT INTO movies (id, title, year) VALUES
(1, 'Toy Story', 1995),
(2, 'The Matrix', 1999),
(3, 'Jumanji', 1995);

-- Связи фильмов и жанров
INSERT INTO movie_genres (movie_id, genre_id) VALUES
(1, (SELECT id FROM genres WHERE name='Animation')),
(1, (SELECT id FROM genres WHERE name='Comedy')),
(2, (SELECT id FROM genres WHERE name='Action')),
(3, (SELECT id FROM genres WHERE name='Adventure'));

-- Теги
INSERT INTO tags_dict (name) VALUES ('masterpiece'), ('mind-bending'), ('classic');

-- Оценки
INSERT INTO ratings (user_id, movie_id, rating, timestamp) VALUES
(1, 1, 4.5, 964982703),
(2, 2, 5.0, 964981247);