<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Russian language strings for local_smartcatalog.
 *
 * @package     local_smartcatalog
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Каталог курсов';
$string['smartcatalog:view'] = 'Просмотр каталога курсов';
$string['filter_by'] = 'Фильтровать по';
$string['search'] = 'Поиск';
$string['type_teacher'] = 'Преподаватель';
$string['type_course'] = 'Курс';
$string['subject'] = 'Предмет';
$string['category'] = 'Категория';
$string['categories'] = 'Категории';
$string['no_of_students'] = 'Количество студентов';
$string['level'] = 'Уровень';
$string['has_certificate'] = 'С сертификатом';
$string['subcategory'] = 'Подкатегория';
$string['subcategories'] = 'Подкатегории';
$string['subsubcategory'] = 'Вложенная подкатегория';
$string['all'] = 'Все';
$string['all_categories'] = 'Все категории';
$string['all_in_category'] = 'Все в категории {$a}';
$string['enrolled_students'] = 'Студенты';
$string['activities'] = 'Элементы курса';
$string['view_course'] = 'Перейти к курсу';
$string['last_updated'] = 'Последнее обновление';
$string['what_you_will_learn'] = 'Чему вы научитесь';
$string['filter_customfields'] = 'Фильтры настраиваемых полей';
$string['filter_customfields_desc'] = 'Выберите настраиваемые поля курса для использования в качестве фильтров боковой панели. Доступны только поля типа «Выпадающий список» или «Флажок».';
$string['settings_filters_heading'] = 'Видимость фильтров каталога';
$string['show_filter_teacher'] = 'Отображать фильтр преподавателей';
$string['show_filter_teacher_desc'] = 'Включение или отключение фильтра преподавателей в каталоге.';
$string['show_filter_program'] = 'Отображать фильтр программ';
$string['show_filter_program_desc'] = 'Включение или отключение фильтра программ в каталоге.';
$string['show_filter_course'] = 'Отображать фильтр курсов';
$string['show_filter_course_desc'] = 'Включение или отключение фильтра курсов в каталоге.';
$string['extended_search'] = 'Режим расширенного поиска';
$string['extended_search_desc'] = 'Если включено, поиск также выполняется по описаниям и тегам курсов.';
$string['layout_mode'] = 'Режим отображения каталога';
$string['layout_mode_desc'] = 'Выберите макет каталога. Режим пошагового мастера предлагает удобный интерфейс с подсказками, подходящий для школьников.';
$string['mode_ecommerce'] = 'Витрина интернет-магазина (фильтры и поиск)';
$string['mode_wizard'] = 'Пошаговый мастер (школьный стиль)';
$string['featured'] = 'Рекомендуемые';
$string['featured_courses'] = 'Рекомендуемые курсы';
$string['featured_courses_desc'] = 'Выберите курсы, которые будут выделены как рекомендуемые в каталоге.';
$string['initial_display'] = 'Начальный вид каталога';
$string['initial_display_desc'] = 'Выберите, какие курсы отображаются при первом входе пользователя в каталог.';
$string['initial_display_featured'] = 'Рекомендуемые курсы';
$string['initial_display_all'] = 'Все курсы';
$string['show_button_featured'] = 'Отображать кнопку «Рекомендуемые»';
$string['show_button_featured_desc'] = 'Отображать кнопку-переключатель «Рекомендуемые» в панели навигации каталога.';
$string['show_button_all'] = 'Отображать кнопку «Все курсы»';
$string['show_button_all_desc'] = 'Отображать кнопку-переключатель «Все» в панели навигации каталога.';
$string['type_program'] = 'Программы';
$string['search_placeholder'] = 'Найти курс...';
$string['hide_enrolled'] = 'Скрыть курсы, на которые записан';
$string['sort_by'] = 'Сортировать по';
$string['sort_newest'] = 'Сначала новые';
$string['sort_popular'] = 'По популярности';
$string['sort_az'] = 'По названию (А-Я)';
$string['sort_za'] = 'По названию (Я-А)';
$string['all_teachers'] = 'Все преподаватели';
$string['showing_all_teachers'] = 'Отображаются все преподаватели.';
$string['filters'] = 'Фильтры';
$string['view_profile'] = 'Просмотр профиля';
$string['view_program'] = 'Просмотр программы';
$string['enrolled'] = 'Записан';
$string['completed'] = 'Завершен';
$string['courses_included'] = 'Курсов в программе';
$string['no_results'] = 'Ничего не найдено.';
$string['try_adjusting'] = 'Попробуйте изменить параметры фильтрации.';
$string['category_images_heading'] = 'Изображения категорий и подкатегорий';
$string['category_images'] = 'Сопоставление изображений категорий';
$string['category_images_desc'] = 'Необязательное сопоставление URL-адресов изображений категорий и подкатегорий в режиме мастера (по одному на строку: category_id=image_url, например 7=https://example.com/web.png).';
$string['wizard_goback'] = 'Назад';
$string['wizard_start'] = 'Все категории';
$string['wizard_choose_stage'] = 'Выберите этап';
$string['wizard_choose_next_step'] = 'Выберите следующий шаг в {$a}';
$string['wizard_available_courses'] = 'Доступные курсы для {$a}';
$string['wizard_no_courses'] = 'Курсы здесь не найдены.';
$string['category_structure'] = 'Структура категории';
$string['explore_category'] = 'Открыть категорию';
$string['loading_structure'] = 'Загрузка структуры...';
$string['no_subcategories_or_courses'] = 'Подкатегории или курсы не найдены.';
$string['wizard_courses_in'] = 'Курсы в {$a}';
$string['failed_to_load_structure'] = 'Не удалось загрузить структуру';
$string['courses_count'] = 'Курсов: {$a}';
$string['error_loading_data'] = 'Ошибка загрузки данных с сервера.';
$string['no_customfields_available'] = 'Нет доступных настраиваемых полей';
$string['no_courses_available'] = 'Нет доступных курсов';
$string['toggle_filters'] = 'Переключить фильтры';
$string['show_filters'] = 'Показать фильтры';
$string['wizard_breadcrumb_aria'] = 'Навигация по категориям';
$string['enrolled_student_one'] = '1 слушатель';
$string['enrolled_students_count'] = '{$a} слушателей';
$string['activity_one'] = '1 элемент курса';
$string['activities_count'] = '{$a} элементов курса';
$string['showing_results'] = 'Показано {$a->shown} из {$a->total}';
$string['results_count'] = 'Результатов: {$a}';
$string['load_more'] = 'Загрузить ещё';
$string['loading_more'] = 'Загрузка...';
$string['clear_filters'] = 'Сбросить все фильтры';
$string['active_filters'] = 'Активные фильтры';
$string['remove_filter'] = 'Удалить фильтр: {$a}';
$string['image_fit'] = 'Подгонка изображений курсов и категорий';
$string['image_fit_desc'] = 'Выберите способ отображения изображений курсов и категорий в квадратных карточках каталога: Обрезка (заполнить рамку) или Масштабирование (показать изображение целиком без обрезки).';
$string['image_fit_crop'] = 'Обрезка (заполнить рамку)';
$string['image_fit_resize'] = 'Масштабирование (целиком)';
$string['enrolment_options'] = 'Способы записи';
$string['privacy:metadata'] = 'Плагин Smart Catalog не хранит никаких персональных данных пользователей.';
