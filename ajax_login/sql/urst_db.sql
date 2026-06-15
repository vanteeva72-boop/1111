-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Время создания: Май 17 2026 г., 06:27
-- Версия сервера: 10.4.32-MariaDB
-- Версия PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `urst_db`
--

-- --------------------------------------------------------

--
-- Структура таблицы `admin_comments`
--

CREATE TABLE `admin_comments` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `old_status` enum('pending','approved','rejected','adjustment') DEFAULT NULL,
  `new_status` enum('pending','approved','rejected','adjustment') NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `admin_comments`
--

INSERT INTO `admin_comments` (`id`, `application_id`, `admin_id`, `old_status`, `new_status`, `comment`, `created_at`) VALUES
(7, 9, 2, 'pending', 'approved', '', '2026-05-17 07:18:11'),
(8, 9, 2, 'approved', 'rejected', '', '2026-05-17 07:18:30'),
(9, 9, 2, 'rejected', 'adjustment', 'уауыаыаыаыауыаыу', '2026-05-17 07:18:45'),
(10, 10, 2, 'pending', 'adjustment', 'аукаукаукау', '2026-05-17 07:24:33');

-- --------------------------------------------------------

--
-- Структура таблицы `admin_visits`
--

CREATE TABLE `admin_visits` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `section` varchar(50) NOT NULL COMMENT 'news, projects, tenders, users, applications, messages',
  `last_visit` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `admin_visits`
--

INSERT INTO `admin_visits` (`id`, `user_id`, `section`, `last_visit`) VALUES
(1, 2, 'applications', '2026-05-17 07:24:14'),
(2, 2, 'users', '2026-05-17 07:19:24'),
(3, 2, 'tenders', '2026-05-17 07:19:21'),
(4, 2, 'projects', '2026-05-17 07:19:19'),
(5, 2, 'news', '2026-05-17 07:19:16');

-- --------------------------------------------------------

--
-- Структура таблицы `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `tender_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `inn` varchar(12) NOT NULL,
  `contact_person` varchar(255) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `message` text DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `status` enum('pending','approved','rejected','adjustment') DEFAULT 'pending',
  `created_at` datetime NOT NULL,
  `admin_comment` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `applications`
--

INSERT INTO `applications` (`id`, `tender_id`, `user_id`, `company_name`, `inn`, `contact_person`, `phone`, `message`, `file_path`, `status`, `created_at`, `admin_comment`) VALUES
(9, 1, 2, 'ООО ТОП', '4444444444', 'Вавилова Алевтина Игоревна', '79153443612', '', NULL, 'adjustment', '2026-05-17 07:14:31', 'уауыаыаыаыауыаыу'),
(10, 3, 9, 'ООО ТОП', '1111111111', 'Дмитриева Александ', '79156666666', '', 'uploads/applications/application_9_3_1778991765.pdf', 'adjustment', '2026-05-17 07:22:45', 'аукаукаукау');

-- --------------------------------------------------------

--
-- Структура таблицы `application_comments`
--

CREATE TABLE `application_comments` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `application_comments`
--

INSERT INTO `application_comments` (`id`, `application_id`, `user_id`, `comment`, `file_path`, `is_admin`, `created_at`) VALUES
(13, 10, 9, 'щ89щ89', NULL, 0, '2026-05-17 07:23:32');

-- --------------------------------------------------------

--
-- Структура таблицы `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` varchar(50) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `download_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `subcategory` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `documents`
--

INSERT INTO `documents` (`id`, `title`, `category`, `file_name`, `file_path`, `file_size`, `sort_order`, `download_count`, `created_at`, `subcategory`) VALUES
(1, 'Регламент ИД', 'Подрядным организациям', 'reglament_id.pdf', 'uploads/documents/reglament_id.pdf', '1.2 МБ', 1, 0, '2026-05-01 16:13:50', NULL),
(2, 'Соглашение КОТПБиООС', 'Прайс-лист на услуги техники с экипажем и оборудования', 'soglashenie.pdf', 'uploads/documents/soglashenie.pdf', '0.9 МБ', 2, 0, '2026-05-01 16:13:50', NULL),
(3, 'Стандарт ЭК', 'Охрана труда', 'standart_ek.pdf', 'uploads/documents/standart_ek.pdf', '0.7 МБ', 3, 0, '2026-05-01 16:13:50', NULL),
(4, 'Положение о закупках', 'Подрядным организациям', 'polozhenie_zakupki.pdf', 'uploads/documents/polozhenie_zakupki.pdf', '1.4 МБ', 4, 0, '2026-05-01 16:13:50', NULL),
(7, 'Политика обработки ПД', 'Положение об обработке и защите персональных данных работников', 'pd_policy.pdf', 'uploads/documents/pd_policy.pdf', '0.6 МБ', 1, 0, '2026-05-01 16:13:50', NULL),
(8, 'Инструкция по охране труда', 'Охрана труда', 'safety_inst.pdf', 'uploads/documents/safety_inst.pdf', '1.1 МБ', 1, 0, '2026-05-01 16:13:50', NULL),
(9, 'Регламент ИД', 'Подрядным организациям', 'reglament_id.pdf', 'uploads/documents/reglament_id.pdf', '1.2 МБ', 1, 0, '2026-05-01 16:25:09', NULL),
(10, 'Соглашение КОТПБиООС', 'Подрядным организациям', 'soglashenie.pdf', 'uploads/documents/soglashenie.pdf', '0.9 МБ', 2, 0, '2026-05-01 16:25:09', NULL),
(11, 'Стандарт ЭК', 'Подрядным организациям', 'standart_ek.pdf', 'uploads/documents/standart_ek.pdf', '0.7 МБ', 3, 0, '2026-05-01 16:25:09', NULL),
(12, 'Положение о закупках', 'Подрядным организациям', 'polozhenie_zakupki.pdf', 'uploads/documents/polozhenie_zakupki.pdf', '1.4 МБ', 4, 0, '2026-05-01 16:25:09', NULL),
(13, 'Прайс-лист 2026', 'Прайс-лист на услуги техники с экипажем и оборудования', 'pricelist.pdf', 'uploads/documents/pricelist.pdf', '2.1 МБ', 1, 0, '2026-05-01 16:25:09', NULL),
(14, 'Сертификат ИСО 9001', 'Сертификаты соответствия ИСМ', 'cert_iso.pdf', 'uploads/documents/cert_iso.pdf', '0.8 МБ', 1, 0, '2026-05-01 16:25:09', NULL),
(15, 'Сертификат ИСО 14001', 'Сертификаты соответствия ИСМ', 'cert_iso_14001.pdf', 'uploads/documents/cert_iso_14001.pdf', '0.9 МБ', 2, 0, '2026-05-01 16:25:09', NULL),
(16, 'Политика обработки персональных данных', 'Положение об обработке и защите персональных данных работников', 'pd_policy.pdf', 'uploads/documents/pd_policy.pdf', '0.6 МБ', 1, 0, '2026-05-01 16:25:09', NULL),
(17, 'СОУТ 2024', 'Охрана труда', 'sout_2024.pdf', 'uploads/documents/sout_2024.pdf', '1.5 МБ', 1, 0, '2026-05-01 16:25:09', 'СОУТ - Специальная Оценка Условий Труда'),
(18, 'Карта СОУТ', 'Охрана труда', 'sout_card.pdf', 'uploads/documents/sout_card.pdf', '0.8 МБ', 2, 0, '2026-05-01 16:25:09', 'СОУТ - Специальная Оценка Условий Труда'),
(19, 'Политика в области качества', 'Охрана труда', 'quality_policy.pdf', 'uploads/documents/quality_policy.pdf', '0.5 МБ', 1, 0, '2026-05-01 16:25:09', 'Политики АО \"Мосинжпроект\" применяемые в АО \"УРСТ\"'),
(20, 'Политика в области охраны труда', 'Охрана труда', 'safety_policy.pdf', 'uploads/documents/safety_policy.pdf', '0.6 МБ', 2, 0, '2026-05-01 16:25:09', 'Политики АО \"Мосинжпроект\" применяемые в АО \"УРСТ\"'),
(21, 'Экологическая политика', 'Охрана труда', 'eco_policy.pdf', 'uploads/documents/eco_policy.pdf', '0.7 МБ', 1, 0, '2026-05-01 16:25:09', 'Охрана окружающей среды / Экологические аспекты'),
(22, 'Программа экологического контроля', 'Охрана труда', 'eco_program.pdf', 'uploads/documents/eco_program.pdf', '1.2 МБ', 2, 0, '2026-05-01 16:25:09', 'Охрана окружающей среды / Экологические аспекты');

-- --------------------------------------------------------

--
-- Структура таблицы `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `fio` varchar(200) NOT NULL,
  `company` varchar(200) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `admin_reply` text DEFAULT NULL,
  `admin_reply_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Дамп данных таблицы `messages`
--

INSERT INTO `messages` (`id`, `user_id`, `fio`, `company`, `email`, `phone`, `subject`, `message`, `is_read`, `created_at`, `admin_reply`, `admin_reply_date`) VALUES
(34, NULL, 'Волков Александр', '', 'a-vvavilova@yandex.ru', '79153443612', 'Партнёрство', 'фывчфывфывфвыфвфыв', 0, '2026-05-17 06:51:02', NULL, NULL),
(35, NULL, 'Волков Александр', '', 'a-vvavilova@yandex.ru', '79153443612', 'Партнёрство', 'фывчфывфывфвыфвфыв', 0, '2026-05-17 06:51:21', NULL, NULL),
(36, NULL, 'Попов Сергей', '', 'pops@urst.ru', '79999999999', 'Строительный проект', 'fdvdvdvdfvdvdf', 0, '2026-05-17 06:52:35', NULL, NULL),
(37, NULL, 'Васильев Даниил', '', 'vas@urst.ru', '79999999999', 'Строительный проект', 'ffffffffffffgvvdfvd', 0, '2026-05-17 06:58:04', NULL, NULL),
(38, NULL, 'Васильев Даниил', '', 'vas@urst.ru', '79999999999', 'Строительный проект', 'ffffffffffffgvvdfvd', 0, '2026-05-17 07:00:42', NULL, NULL),
(39, NULL, 'Вавилова Алевтина Игоревна', '', 'a-vvavilova@yandex.ru', '79153443612', 'Строительный проект', '1111111111111111111111', 0, '2026-05-17 07:02:28', NULL, NULL),
(40, NULL, 'Вавилова Алевтина Игоревна', '', 'a-vvavilova@yandex.ru', '79153443612', 'Строительный проект', '1111111111111111111111', 0, '2026-05-17 07:04:21', NULL, NULL),
(41, NULL, 'ывфыфвфывыф ыфвфыв', '', 'a@yandex.ru', '79153443612', 'Строительный проект', 'ыыыыыыыыыыыыыыыыыыыы', 0, '2026-05-17 07:05:33', NULL, NULL),
(42, NULL, 'Вавилова Алевтина Игоревна', '', 'a-vvavilova@yandex.ru', '79153443612', 'Строительный проект', '1111111111111111111111', 0, '2026-05-17 07:09:45', NULL, NULL),
(43, NULL, 'Вавилова Алевтина Игоревна', '', 'a-vvavilova@yandex.ru', '79153443612', 'Строительный проект', '11111111111111', 0, '2026-05-17 07:12:49', NULL, NULL),
(44, NULL, 'Вавилова Алевтина Игоревна', '', 'a-vvavilova@yandex.ru', '79153443612', 'Строительный проект', '11111111111111', 0, '2026-05-17 07:13:22', NULL, NULL),
(45, 2, 'Вавилова Алевтина Игоревна', 'ООО ТОП', 'vavilova@urst.ru', '79153443612', 'Строительный проект', 'цвйцваааукакуаук', 1, '2026-05-17 07:15:15', NULL, NULL),
(46, 2, 'Вавилова Алевтина Игоревна', 'ООО ТОП', 'vavilova@urst.ru', '79153443612', 'Строительный проект', 'цвйцваааукакуаук', 0, '2026-05-17 07:15:22', NULL, NULL),
(47, 2, 'Вавилова Алевтина Игоревна', 'ООО ТОП', 'vavilova@urst.ru', '79153443612', 'Строительный проект', 'цвйцваааукакуаук', 1, '2026-05-17 07:15:23', 'вфцвфцвфцвфццу', '2026-05-17 07:21:25'),
(48, 9, 'Дмитриева Александ', '', 'dmit@urst.ru', '79156666666', 'Строительный проект', 'пмапвапвапвапв', 1, '2026-05-17 07:23:47', 'аукакаукаукаукаукаука', '2026-05-17 07:24:46');

-- --------------------------------------------------------

--
-- Структура таблицы `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` enum('company','projects','tenders','events') DEFAULT 'company',
  `short_text` text DEFAULT NULL,
  `full_text` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_published` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `news`
--

INSERT INTO `news` (`id`, `title`, `category`, `short_text`, `full_text`, `image`, `is_published`, `created_at`) VALUES
(1, 'АО УРСТ получило премию \"Лучшая строительная компания года\"', 'company', 'Компания признана лучшей в номинации \"Инфраструктурное строительство\" по версии отраслевого портала. Награждение состоялось на ежегодном форуме в Москве.', 'Акционерное Общество «Управление Развития Строительных Технологий» стало лауреатом премии \"Лучшая строительная компания года\" в номинации \"Инфраструктурное строительство\". Экспертный совет отметил высокое качество работ при строительстве тоннелей и дорожных развязок. Компания реализовала более 50 крупных проектов за последние 5 лет, включая строительство участков Московского метрополитена.', NULL, 1, '2026-04-29 18:32:06'),
(2, 'Начало строительства нового участка дороги в Подмосковье', 'projects', 'Стартовали работы по возведению 12-километрового участка трассы. Проект будет завершён в конце 2026 года.', 'Компания АО «УРСТ» приступила к строительству нового участка автомобильной дороги протяжённостью 12 километров в Московской области. Проект включает возведение двух мостов и трёх транспортных развязок. Завершение работ запланировано на декабрь 2026 года. Общая стоимость контракта составляет 4.5 млрд рублей.', NULL, 1, '2026-04-24 18:32:27'),
(3, 'АО УРСТ расширяет штат инженеров-проектировщиков', 'company', 'В связи с ростом числа проектов компания открывает набор на 15 новых позиций. Требуются опытные специалисты.', 'В связи с увеличением портфеля заказов и запуском новых проектов в 2026 году, АО «УРСТ» объявляет набор инженеров-проектировщиков, геодезистов и сметчиков. Всего открыто 15 новых вакансий. Компания предлагает конкурентную заработную плату, ДМС и возможности для профессионального роста.', NULL, 1, '2026-04-17 18:32:27'),
(4, 'Победа в тендере на строительство дороги М-12', 'tenders', 'Компания выиграла конкурс на строительство 25-километрового участка трассы М-12. Сумма контракта составила 8.7 млрд рублей.', 'АО «УРСТ» одержало победу в открытом тендере на строительство участка федеральной трассы М-12. Работы будут вестись в течение 18 месяцев. Контракт включает строительство дорожного полотна, трёх мостов и двух развязок.', NULL, 1, '2026-04-29 18:42:15'),
(15, 'аываываываываы', 'projects', '', 'ываыавыаываываываываы', NULL, 1, '2026-05-17 07:17:21');

-- --------------------------------------------------------

--
-- Структура таблицы `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read') DEFAULT 'unread',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `application_id`, `title`, `message`, `status`, `created_at`) VALUES
(7, 2, 9, '✅ Заявка одобрена', 'Ваша заявка на тендер «Строительство тоннельного участка метро» одобрена администратором.', 'unread', '2026-05-17 07:18:11'),
(8, 2, 9, '❌ Заявка отклонена', 'Ваша заявка на тендер «Строительство тоннельного участка метро» отклонена.', 'unread', '2026-05-17 07:18:30'),
(9, 2, 9, '✏️ Требуется корректировка', 'Ваша заявка на тендер «Строительство тоннельного участка метро» требует корректировки. Комментарий: уауыаыаыаыауыаыу', 'unread', '2026-05-17 07:18:45'),
(10, 9, 10, '✏️ Требуется корректировка', 'Ваша заявка на тендер «Строительство автомобильной дороги II категории» требует корректировки. Комментарий: аукаукаукау', 'unread', '2026-05-17 07:24:33');

-- --------------------------------------------------------

--
-- Структура таблицы `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` enum('pgs','metro','road','infrastructure') NOT NULL,
  `category_name` varchar(50) NOT NULL,
  `image` varchar(255) NOT NULL,
  `year` varchar(20) NOT NULL,
  `size` varchar(100) NOT NULL,
  `status` enum('completed','in_progress') DEFAULT 'completed',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Дамп данных таблицы `projects`
--

INSERT INTO `projects` (`id`, `title`, `category`, `category_name`, `image`, `year`, `size`, `status`, `description`, `is_active`, `created_at`, `sort_order`) VALUES
(1, 'Парк «Зарядье»', 'pgs', 'ПГС', 'assets/images/project-zaryadye.jpg', '2018', '83 850 м²', 'completed', 'Ландшафтный парк в историческом центре Москвы', 1, '2026-04-30 00:53:34', 1),
(2, 'Дворец гимнастики Ирины Винер-Усмановой', 'pgs', 'ПГС', 'assets/images/project-gymnastics.jpg', '2019', '25 730 м²', 'completed', 'Современный спортивный комплекс для художественной гимнастики', 1, '2026-04-30 00:53:34', 2),
(3, 'Участок метро «Южная – Коммунарка»', 'metro', 'Метро и тоннели', 'assets/images/project-metro.jpg', '2019', '6.4 км', 'completed', 'Новый участок Сокольнической линии метро', 1, '2026-04-30 00:53:34', 3),
(4, 'Московский скоростной диаметр (МСД)', 'road', 'Дорожное строительство', 'assets/images/project-msd.jpg', '2026', '13.5 км', 'in_progress', 'Скоростная магистраль через всю Москву', 1, '2026-04-30 00:53:34', 4),
(5, 'Транспортная система Мнёвниковской поймы', 'road', 'Дорожное строительство', 'assets/images/project-mnevniki.jpg', '2026', '11.7 км', 'in_progress', 'Развитие транспортной инфраструктуры района', 1, '2026-04-30 00:53:34', 5),
(6, 'Инженерная инфраструктура АДЦ «Коммунарка»', 'infrastructure', 'Инженерная инфраструктура', 'assets/images/project-kommunarka.jpg', '2023', '18 км', 'completed', 'Сети водоснабжения, канализации и энергоснабжения', 1, '2026-04-30 00:53:34', 6);

-- --------------------------------------------------------

--
-- Структура таблицы `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `site_name` varchar(255) DEFAULT 'АО УРСТ',
  `phone` varchar(50) DEFAULT '+7 (495) 940-07-03',
  `email` varchar(100) DEFAULT 'info@ao-urst.ru',
  `work_hours` varchar(255) DEFAULT 'Пн–Пт, 9:00–18:00',
  `address` text DEFAULT NULL,
  `company_description` text DEFAULT NULL,
  `copyright` varchar(255) DEFAULT '© 2026 АО «УРСТ». Все права защищены.',
  `logo_path` varchar(500) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `settings`
--

INSERT INTO `settings` (`id`, `site_name`, `phone`, `email`, `work_hours`, `address`, `company_description`, `copyright`, `logo_path`, `updated_at`) VALUES
(1, 'АО УРСТ', '+7 (495) 940-07-03', 'info@ao-urst.ru', 'Пн–Пт, 9:00–18:00', 'г. Москва, ул. Климашкина 22 с 2', 'Полный цикл строительства от проектирования до сдачи объекта.', '© 2026 АО «УРСТ». Все права защищены.', 'uploads/settings/logo_1778709958_3476.png', '2026-05-14 01:05:58');

-- --------------------------------------------------------

--
-- Структура таблицы `tenders`
--

CREATE TABLE `tenders` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `status` enum('active','completed') DEFAULT 'active',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `documents_url` varchar(500) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `tenders`
--

INSERT INTO `tenders` (`id`, `title`, `description`, `type`, `status`, `start_date`, `end_date`, `amount`, `created_at`, `documents_url`, `file_path`) VALUES
(1, 'Строительство тоннельного участка метро', 'Строительство тоннельного участка метро', 'Открытый конкурс', 'active', '2026-05-15', NULL, 4500000000000.00, '2026-04-30 13:50:20', NULL, 'uploads/tenders/Строительство тоннельного участка метро.pdf'),
(2, 'Реконструкция инженерных сетей', 'Реконструкция инженерных сетей', 'Запрос котировок', 'active', '2026-05-28', NULL, 45000000.00, '2026-04-30 13:50:20', NULL, 'uploads/tenders/Реконструкция инженерных сетей.pdf'),
(3, 'Строительство автомобильной дороги II категории', 'Строительство автомобильной дороги II категории', 'Открытый конкурс', 'active', '2026-06-05', NULL, 780000000.00, '2026-04-30 13:50:20', NULL, 'uploads/tenders/Строительство автомобильной дороги II категории.pdf'),
(4, 'Строительство жилого комплекса \"Зелёный квартал\"', 'Строительство жилого комплекса', 'Открытый конкурс', 'completed', '2026-03-10', NULL, 2100000000.00, '2026-04-30 13:50:20', NULL, 'uploads/tenders/Строительство жилого комплекса.pdf'),
(5, 'Поставка строительной техники', 'Поставка строительной техники', 'Запрос предложений', 'completed', '2026-02-15', NULL, 120000000.00, '2026-04-30 13:50:20', NULL, 'uploads/tenders/Поставка строительной техники.pdf'),
(6, 'Капитальный ремонт административного здания', 'Капитальный ремонт', 'Электронный аукцион', 'completed', '2026-01-20', NULL, 85000000.00, '2026-04-30 13:50:20', NULL, NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `tender_files`
--

CREATE TABLE `tender_files` (
  `id` int(11) NOT NULL,
  `tender_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `company` varchar(200) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin','manager') DEFAULT 'user',
  `created_at` datetime DEFAULT current_timestamp(),
  `company_name` varchar(255) DEFAULT NULL,
  `inn` varchar(20) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `consent_personal_data` tinyint(4) DEFAULT 1 COMMENT 'Согласие на обработку ПД (1 - да, 0 - нет)',
  `consent_date` datetime DEFAULT NULL COMMENT 'Дата согласия',
  `consent_revoked_date` datetime DEFAULT NULL COMMENT 'Дата отзыва согласия',
  `is_blocked` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `phone`, `company`, `password`, `role`, `created_at`, `company_name`, `inn`, `contact_person`, `consent_personal_data`, `consent_date`, `consent_revoked_date`, `is_blocked`) VALUES
(2, 'Вавилова Алевтина Игоревна', 'vavilova@urst.ru', '+7 (915) 344-36-12', 'АО УРСТ', '$2y$10$Tyc/JT96faXtH8Sv.e7t2ul53nqPsjy51W2sRnkbY.61zHybuwjt6', 'admin', '2026-04-30 15:05:16', 'ООО ТОП', '4444444444', 'Вавилова Алевтина Игоревна', 1, '2026-05-17 07:16:49', NULL, 0),
(6, 'Екатер Белова', 'belova@urst.ru', '79966666666', NULL, '$2y$10$qLcd8a795Bg9RT4LNVxkh.UgNFWXcVw8pjpVaQQ27KaG6zimMLtxy', 'manager', '2026-05-10 20:34:10', '', NULL, NULL, 1, '2026-05-10 20:34:10', NULL, 0),
(9, 'Дмитриева Александ', 'dmit@urst.ru', '79156666666', NULL, '$2y$10$P1q/or5Wzh0T.k7kEKij1eQ5Irvy2plfGW7zLyjEkIr9IRH2hNcmu', 'user', '2026-05-17 01:43:21', '', NULL, NULL, 1, '2026-05-17 01:43:21', NULL, 0),
(11, 'Попов Дима', 'dima@urst.ru', '70000000000', '', '$2y$10$3s.iBPo3hy09YZmN1cRhG./Y1e1ltWge3pTmP8zrqTwQ./7bSX7wu', 'user', '2026-05-17 07:02:02', NULL, NULL, NULL, 1, '2026-05-17 07:02:02', NULL, 0);

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `admin_comments`
--
ALTER TABLE `admin_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Индексы таблицы `admin_visits`
--
ALTER TABLE `admin_visits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_section` (`user_id`,`section`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `application_comments`
--
ALTER TABLE `application_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `application_id` (`application_id`);

--
-- Индексы таблицы `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `tenders`
--
ALTER TABLE `tenders`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `tender_files`
--
ALTER TABLE `tender_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tender_id` (`tender_id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `admin_comments`
--
ALTER TABLE `admin_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT для таблицы `admin_visits`
--
ALTER TABLE `admin_visits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT для таблицы `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT для таблицы `application_comments`
--
ALTER TABLE `application_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT для таблицы `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT для таблицы `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT для таблицы `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT для таблицы `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT для таблицы `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблицы `tenders`
--
ALTER TABLE `tenders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `tender_files`
--
ALTER TABLE `tender_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `admin_comments`
--
ALTER TABLE `admin_comments`
  ADD CONSTRAINT `admin_comments_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `admin_comments_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `admin_visits`
--
ALTER TABLE `admin_visits`
  ADD CONSTRAINT `admin_visits_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `application_comments`
--
ALTER TABLE `application_comments`
  ADD CONSTRAINT `application_comments_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `tender_files`
--
ALTER TABLE `tender_files`
  ADD CONSTRAINT `tender_files_ibfk_1` FOREIGN KEY (`tender_id`) REFERENCES `tenders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
