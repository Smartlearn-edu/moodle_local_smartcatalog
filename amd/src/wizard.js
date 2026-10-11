define(['jquery', 'core/ajax', 'core/templates', 'core/config', 'core/str'], function ($, Ajax, Templates, Config, Str) {

    var state = {
        historyPath: [], // array of objects {id, name, html}
        initialHtml: ''
    };

    var categoryTreeCache = {};

    var strings = {
        wizard_start: 'All Categories',
        wizard_choose_stage: 'Choose your Stage',
        wizard_choose_next_step: 'Choose your next step in {$a}',
        wizard_courses_in: 'Courses in {$a}',
        wizard_available_courses: 'Available Courses for {$a}',
        wizard_no_courses: 'No courses found here.',
        loading_structure: 'Loading structure...',
        explore_category: 'Explore Category',
        no_subcategories_or_courses: 'No subcategories or courses found.',
        failed_to_load_structure: 'Failed to load structure',
        what_you_will_learn: 'What you\'ll learn',
        enrolled_students: 'Students',
        activities: 'Activities',
        view_course: 'View Course',
        courses_count: '{$a} Courses'
    };

    function loadStrings() {
        var stringKeys = [
            'wizard_start',
            'wizard_choose_stage',
            'wizard_choose_next_step',
            'wizard_courses_in',
            'wizard_available_courses',
            'wizard_no_courses',
            'loading_structure',
            'explore_category',
            'no_subcategories_or_courses',
            'failed_to_load_structure',
            'what_you_will_learn',
            'enrolled_students',
            'activities',
            'view_course',
            'courses_count'
        ];
        var requests = stringKeys.map(function (key) {
            return {key: key, component: 'local_smartcatalog'};
        });
        return Str.get_strings(requests).then(function (results) {
            stringKeys.forEach(function (key, idx) {
                strings[key] = results[idx];
            });
            return strings;
        });
    }

    function formatString(template, param) {
        if (!template) return '';
        return template.replace('{$a}', param);
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function getCurrentLang() {
        return $('html').attr('lang') || (Config && Config.language) || (typeof M !== 'undefined' && M.cfg && M.cfg.lang) || '';
    }

    function renderLoader() {
        var loaderHtml = '<div class="col-12 py-5 text-center sc-wizard-loader"><i class="fa fa-spinner fa-spin fa-3x text-primary"></i></div>';
        $('.sc-wizard-grid').html(loaderHtml);
    }

    function pushHistory(id, name, previousHtml) {
        state.historyPath.push({
            id: id,
            name: name,
            html: previousHtml
        });
        updateBreadcrumbs();
    }

    function popHistory() {
        if (state.historyPath.length === 0) return;
        var lastState = state.historyPath.pop();
        
        $('#sc-wizard-dynamic-content').hide().html(lastState.html).fadeIn(250);
        updateBreadcrumbs();
    }

    function jumpToHistory(targetIndex) {
        if (targetIndex < 0) {
            // Jump to root
            state.historyPath = [];
            if (state.initialHtml) {
                $('#sc-wizard-dynamic-content').hide().html(state.initialHtml).fadeIn(250);
            }
            updateBreadcrumbs();
            return;
        }

        if (targetIndex >= state.historyPath.length - 1) {
            // Already on this step
            return;
        }

        // The HTML showing contents of state.historyPath[targetIndex] is saved in state.historyPath[targetIndex + 1].html
        var targetHtml = state.historyPath[targetIndex + 1].html;
        state.historyPath = state.historyPath.slice(0, targetIndex + 1);

        $('#sc-wizard-dynamic-content').hide().html(targetHtml).fadeIn(250);
        updateBreadcrumbs();
    }

    function updateBreadcrumbs() {
        var $historyContainer = $('#sc-wizard-history');
        var $breadcrumbs = $('#sc-wizard-breadcrumbs');

        if (state.historyPath.length > 0) {
            $historyContainer.removeClass('d-none');

            var crumbsHtml = '<button type="button" class="btn sc-wizard-crumb-btn sc-wizard-crumb-root" data-action="root">' +
                             '<i class="fa fa-th-large me-1"></i> ' + escapeHtml(strings.wizard_start) + '</button>';

            for (var i = 0; i < state.historyPath.length; i++) {
                var item = state.historyPath[i];
                crumbsHtml += '<i class="fa fa-chevron-right sc-wizard-crumb-sep"></i>';

                if (i === state.historyPath.length - 1) {
                    crumbsHtml += '<button type="button" class="btn sc-wizard-crumb-btn active" data-action="current" aria-current="page">' +
                                  escapeHtml(item.name) + '</button>';
                } else {
                    crumbsHtml += '<button type="button" class="btn sc-wizard-crumb-btn" data-action="jump" data-index="' + i + '">' +
                                  escapeHtml(item.name) + '</button>';
                }
            }

            $breadcrumbs.html(crumbsHtml);
        } else {
            $historyContainer.addClass('d-none');
            $breadcrumbs.empty();
        }
    }

    function renderTreeNode(node, depth) {
        var html = '<ul class="sc-tree-list list-unstyled ps-' + (depth === 0 ? '0' : '3') + ' mb-0">';

        // 1. Render subcategories
        if (node.subcategories && node.subcategories.length > 0) {
            $.each(node.subcategories, function(i, subcat) {
                html += '<li class="sc-tree-node sc-tree-cat-node mb-2">';
                html += '<div class="sc-tree-item sc-tree-cat-item d-flex align-items-center justify-content-between">';
                html += '<div class="d-flex align-items-center text-truncate pe-2">';
                html += '<i class="fa fa-folder-open text-warning me-2 sc-tree-icon"></i>';
                html += '<span class="sc-tree-cat-name fw-semibold text-truncate" title="' + escapeHtml(subcat.name) + '">' + escapeHtml(subcat.name) + '</span>';
                html += '</div>';
                if (subcat.totalcourses > 0) {
                    html += '<span class="badge sc-tree-badge">' + subcat.totalcourses + '</span>';
                }
                html += '</div>';

                // Recurse into child categories & direct courses of this subcategory
                html += renderTreeNode(subcat, depth + 1);
                html += '</li>';
            });
        }

        // 2. Render direct courses of this node
        if (node.courses && node.courses.length > 0) {
            $.each(node.courses, function(j, course) {
                html += '<li class="sc-tree-node sc-tree-course-node mb-1">';
                html += '<a href="' + course.url + '" class="sc-tree-item sc-tree-course-link d-flex align-items-center text-decoration-none">';
                html += '<i class="fa fa-graduation-cap text-primary me-2 sc-tree-icon"></i>';
                html += '<span class="sc-tree-course-name text-truncate" title="' + escapeHtml(course.fullname) + '">' + escapeHtml(course.fullname) + '</span>';
                html += '</a>';
                html += '</li>';
            });
        }

        html += '</ul>';
        return html;
    }

    function renderCategoryTreeHtml(treeData) {
        if (!treeData || !treeData.tree || ((!treeData.tree.subcategories || !treeData.tree.subcategories.length) && (!treeData.tree.courses || !treeData.tree.courses.length))) {
            return '<div class="text-center py-4 text-muted sc-tree-empty">' +
                   '<i class="fa fa-folder-open-o fa-2x mb-2 d-block opacity-50"></i>' +
                   '<small>' + escapeHtml(strings.no_subcategories_or_courses) + '</small>' +
                   '</div>';
        }

        return '<div class="sc-category-tree">' + renderTreeNode(treeData.tree, 0) + '</div>';
    }

    function buildCategoryCardHtml(cat) {
        var mediaHtml = cat.imageurl
            ? '<div class="sc-wizard-img-wrap"><img src="' + cat.imageurl + '" alt="' + escapeHtml(cat.name) + '" class="sc-wizard-cat-img"></div>'
            : '<div class="sc-wizard-icon-wrap"><i class="fa fa-folder-open-o sc-wizard-cat-icon"></i></div>';

        var badgeText = (cat.coursecount !== undefined && cat.coursecount > 0) ? formatString(strings.courses_count, cat.coursecount) : '';

        return '<div class="col-xl-3 col-lg-4 col-md-6 mb-4">' +
            '<div class="sc-cat-card-wrapper position-relative h-100" data-id="' + cat.id + '" data-name="' + escapeHtml(cat.name) + '">' +
            '<button class="btn sc-wizard-btn sc-wizard-btn-category shadow-sm" data-id="' + cat.id + '" data-name="' + escapeHtml(cat.name) + '" type="button">' +
            mediaHtml +
            '<h5 class="mb-0 sc-wizard-cat-name">' + escapeHtml(cat.name) + '</h5>' +
            '</button>' +
            '<!-- Category Hover Tree Popover -->' +
            '<div class="sc-hover-popup sc-cat-hover-popup rounded-3 shadow-lg" role="tooltip" aria-hidden="true">' +
            '  <div class="sc-popup-header d-flex align-items-center justify-content-between mb-2">' +
            '    <h6 class="sc-popup-title fw-bold mb-0 text-start text-truncate pe-2">' +
            '      <i class="fa fa-sitemap me-2 text-primary"></i>' + escapeHtml(cat.name) +
            '    </h6>' +
            '    <span class="sc-cat-badge-count badge rounded-pill sc-popup-badge">' + badgeText + '</span>' +
            '  </div>' +
            '  <div class="sc-popup-tree-container text-start">' +
            '    <div class="sc-tree-loading text-center py-4 text-muted">' +
            '      <i class="fa fa-circle-o-notch fa-spin me-2"></i><span>' + escapeHtml(strings.loading_structure) + '</span>' +
            '    </div>' +
            '  </div>' +
            '  <div class="sc-popup-action text-center mt-3 pt-2 border-top">' +
            '    <button type="button" class="btn btn-primary w-100 rounded-pill sc-popup-btn sc-explore-cat-btn" data-id="' + cat.id + '" data-name="' + escapeHtml(cat.name) + '">' +
            '      ' + escapeHtml(strings.explore_category) + ' <i class="fa fa-arrow-right ms-1"></i>' +
            '    </button>' +
            '  </div>' +
            '</div>' +
            '</div></div>';
    }

    function buildCourseCardHtml(course) {
        var courseUrl = Config.wwwroot + '/enrol/index.php?id=' + course.id;
        if (course.courseurl) {
             courseUrl = course.courseurl;
        }

        var mediaHtml = (course.imageurl && !course.isfallback)
            ? '<div class="sc-wizard-img-wrap"><img src="' + course.imageurl + '" alt="' + escapeHtml(course.name) + '" class="sc-wizard-course-img"></div>'
            : '<div class="sc-wizard-icon-wrap"><i class="fa fa-book sc-wizard-course-icon"></i></div>';

        // Build skills / popupcontent HTML
        var skillsHtml = '';
        if (course.hasskills && course.skillitems && course.skillitems.length > 0) {
            skillsHtml += '<div class="sc-popup-skills text-start">' +
                '<h6 class="sc-popup-skills-title fw-bold mb-2">' +
                '<i class="fa fa-lightbulb-o me-1"></i> ' + escapeHtml(strings.what_you_will_learn) +
                '</h6>' +
                '<ul class="sc-popup-skills-list list-unstyled mb-0">';
            $.each(course.skillitems, function(k, skill) {
                skillsHtml += '<li class="sc-popup-skill-item">' +
                    '<i class="fa fa-check-circle"></i>' +
                    '<span>' + escapeHtml(skill.text) + '</span>' +
                    '</li>';
            });
            skillsHtml += '</ul></div>';
        } else if (course.popupcontent) {
            skillsHtml += '<div class="sc-popup-desc text-start">' +
                '<p class="text-muted mb-0 sc-popup-desc-text">' + course.popupcontent + '</p>' +
                '</div>';
        }

        var popupHtml = '<div class="sc-hover-popup rounded-3 shadow-lg" role="tooltip" aria-hidden="true">' +
            '<div class="sc-popup-header text-start">' +
            '<h6 class="sc-popup-title fw-bold mb-1">' + escapeHtml(course.name) + '</h6>' +
            (course.categoryname ? '<span class="sc-popup-badge badge">' + escapeHtml(course.categoryname) + '</span>' : '') +
            '</div>' +
            '<div class="sc-popup-meta text-start">' +
            (course.lastupdated ? '<div class="sc-popup-meta-item"><i class="fa fa-calendar-o"></i><span>' + escapeHtml(course.lastupdated) + '</span></div>' : '') +
            (course.enrolledcount ? '<div class="sc-popup-meta-item"><i class="fa fa-users"></i><span>' + course.enrolledcount + ' ' + escapeHtml(strings.enrolled_students) + '</span></div>' : '') +
            (course.activitycount ? '<div class="sc-popup-meta-item"><i class="fa fa-puzzle-piece"></i><span>' + course.activitycount + ' ' + escapeHtml(strings.activities) + '</span></div>' : '') +
            '</div>' +
            skillsHtml +
            '<div class="sc-popup-action text-center mt-3">' +
            '<a href="' + courseUrl + '" class="btn btn-primary w-100 rounded-pill sc-popup-btn">' +
            '<i class="fa fa-eye me-1"></i> ' + escapeHtml(strings.view_course) +
            '</a>' +
            '</div>' +
            '</div>';

        return '<div class="col-xl-4 col-lg-4 col-md-6 mb-4">' +
            '<div class="sc-course-card-wrapper position-relative h-100">' +
            '<a href="' + courseUrl + '" class="sc-wizard-course-card shadow">' +
            mediaHtml +
            '<h5 class="mb-0 text-wrap font-weight-bold sc-wizard-course-name">' + escapeHtml(course.name) + '</h5>' +
            '</a>' +
            popupHtml +
            '</div></div>';
    }

    function loadCategoryContents(categoryId, categoryName) {
        var currentHtml = $('#sc-wizard-dynamic-content').html();
        
        // Push state BEFORE rendering
        pushHistory(categoryId, categoryName, currentHtml);
        
        renderLoader();

        var reqSubcats = {
            methodname: 'local_smartcatalog_get_subcategories',
            args: {
                categoryid: categoryId,
                lang: getCurrentLang()
            }
        };

        var reqDirectCourses = {
            methodname: 'local_smartcatalog_get_items',
            args: {
                type: 'course',
                categoryid: categoryId,
                directonly: 1,
                search: '',
                teacherid: 0,
                sort: 'newest',
                hideenrolled: 0,
                customfields: '{}',
                extendedsearch: 0,
                lang: getCurrentLang()
            }
        };

        var requests = Ajax.call([reqSubcats, reqDirectCourses], true, true);

        $.when(requests[0], requests[1]).done(function (subcatRes, coursesRes) {
            var subcategories = (subcatRes && subcatRes.categories) ? subcatRes.categories : [];
            var directCourses = (coursesRes && coursesRes.items) ? coursesRes.items : [];

            if (subcategories.length > 0 && directCourses.length > 0) {
                // Category has BOTH subcategories and direct courses (e.g. web development)!
                var newHtml = '<h2 class="mb-4 font-weight-bold sc-wizard-title">' + escapeHtml(formatString(strings.wizard_choose_next_step, categoryName)) + '</h2>' +
                              '<div class="row justify-content-center sc-wizard-grid mb-4">';
                $.each(subcategories, function (i, cat) {
                    newHtml += buildCategoryCardHtml(cat);
                });
                newHtml += '</div>';

                newHtml += '<div class="sc-wizard-direct-courses pt-4 mt-3">' +
                           '<h3 class="mb-4 font-weight-bold sc-wizard-subtitle"><i class="fa fa-graduation-cap me-2 text-primary"></i>' + escapeHtml(formatString(strings.wizard_courses_in, categoryName)) + '</h3>' +
                           '<div class="row justify-content-center sc-wizard-grid">';
                $.each(directCourses, function (j, course) {
                    newHtml += buildCourseCardHtml(course);
                });
                newHtml += '</div></div>';

                $('#sc-wizard-dynamic-content').hide().html(newHtml).fadeIn(250);
            } else if (subcategories.length > 0) {
                // Only subcategories exist
                var newHtml = '<h2 class="mb-5 font-weight-bold sc-wizard-title">' + escapeHtml(formatString(strings.wizard_choose_next_step, categoryName)) + '</h2>' +
                              '<div class="row justify-content-center sc-wizard-grid">';
                $.each(subcategories, function (i, cat) {
                    newHtml += buildCategoryCardHtml(cat);
                });
                newHtml += '</div>';
                $('#sc-wizard-dynamic-content').hide().html(newHtml).fadeIn(250);
            } else if (directCourses.length > 0) {
                // Leaf Node: Only direct courses exist!
                var newHtml = '<h2 class="mb-5 font-weight-bold sc-wizard-title">' + escapeHtml(formatString(strings.wizard_available_courses, categoryName)) + '</h2>' +
                              '<div class="row justify-content-center sc-wizard-grid">';
                $.each(directCourses, function (j, course) {
                    newHtml += buildCourseCardHtml(course);
                });
                newHtml += '</div>';
                $('#sc-wizard-dynamic-content').hide().html(newHtml).fadeIn(250);
            } else {
                // Neither subcategories nor direct courses found
                var newHtml = '<h2 class="mb-5 font-weight-bold sc-wizard-title">' + escapeHtml(categoryName) + '</h2>' +
                              '<div class="col-12 text-center py-5 sc-wizard-empty text-muted">' +
                              '<i class="fa fa-frown-o fa-3x mb-3 d-block"></i><h5>' + escapeHtml(strings.wizard_no_courses) + '</h5></div>';
                $('#sc-wizard-dynamic-content').hide().html(newHtml).fadeIn(250);
            }
        }).fail(function (ex) {
            console.error(ex);
            popHistory();
        });
    }

    function loadCourses(categoryId, categoryName) {
        var request = {
            methodname: 'local_smartcatalog_get_items',
            args: {
                type: 'course',
                categoryid: categoryId,
                directonly: 1,
                search: '',
                teacherid: 0,
                sort: 'newest',
                hideenrolled: 0,
                customfields: '{}',
                extendedsearch: 0,
                lang: getCurrentLang()
            }
        };

        Ajax.call([request], true, true)[0].done(function (response) {
            var newHtml = '<h2 class="mb-5 font-weight-bold sc-wizard-title">' + escapeHtml(formatString(strings.wizard_available_courses, categoryName)) + '</h2>';
            
            if (response.items.length === 0) {
                newHtml += '<div class="col-12 text-center py-5 sc-wizard-empty text-muted"><i class="fa fa-frown-o fa-3x mb-3 d-block"></i><h5>' + escapeHtml(strings.wizard_no_courses) + '</h5></div>';
            } else {
                newHtml += '<div class="row justify-content-center sc-wizard-grid">';
                $.each(response.items, function (i, course) {
                    newHtml += buildCourseCardHtml(course);
                });
                newHtml += '</div>';
            }
            
            $('#sc-wizard-dynamic-content').hide().html(newHtml).fadeIn(250);
        }).fail(function (ex) {
            console.error(ex);
            popHistory();
        });
    }

    var init = function () {
        loadStrings();
        state.historyPath = [];
        state.initialHtml = $('#sc-wizard-dynamic-content').html();
        
        // Category selection click
        $(document).on('click', '.sc-wizard-btn-category', function () {
            var id = parseInt($(this).data('id'), 10);
            var name = $(this).data('name');
            loadCategoryContents(id, name);
        });

        // "Explore Category" button inside popup
        $(document).on('click', '.sc-explore-cat-btn', function (e) {
            e.stopPropagation();
            var id = parseInt($(this).data('id'), 10);
            var name = $(this).data('name');
            loadCategoryContents(id, name);
        });

        // Category tree hover and data loading
        $(document).on('mouseenter', '#sc-wizard-dynamic-content .sc-cat-card-wrapper', function () {
            var wrapper = $(this);
            var popup = wrapper.find('.sc-cat-hover-popup');
            if (popup.length === 0) return;

            popup.removeClass('sc-popup-flip sc-popup-left');
            var rect = popup[0].getBoundingClientRect();
            var windowWidth = $(window).width();
            if ((rect.right + 10) > windowWidth || (rect.left - 10) < 0) {
                popup.addClass('sc-popup-flip sc-popup-left');
            }

            var catId = parseInt(wrapper.data('id'), 10);
            if (!catId) return;

            if (categoryTreeCache[catId]) {
                var cached = categoryTreeCache[catId];
                wrapper.find('.sc-popup-tree-container').html(renderCategoryTreeHtml(cached));
                if (cached.totalcourses !== undefined) {
                    wrapper.find('.sc-cat-badge-count').text(formatString(strings.courses_count, cached.totalcourses));
                }
            } else {
                var req = {
                    methodname: 'local_smartcatalog_get_category_tree',
                    args: {
                        categoryid: catId,
                        lang: getCurrentLang()
                    }
                };
                Ajax.call([req], true, true)[0].done(function (res) {
                    var treeData = res;
                    if (res.treejson) {
                        try {
                            treeData.tree = JSON.parse(res.treejson);
                        } catch (e) {
                            console.error('Failed to parse treejson', e);
                        }
                    }
                    categoryTreeCache[catId] = treeData;
                    var currentWrapper = $('.sc-cat-card-wrapper[data-id="' + catId + '"]');
                    currentWrapper.find('.sc-popup-tree-container').html(renderCategoryTreeHtml(treeData));
                    if (treeData.totalcourses !== undefined) {
                        currentWrapper.find('.sc-cat-badge-count').text(formatString(strings.courses_count, treeData.totalcourses));
                    }
                }).fail(function (err) {
                    console.error('Error loading category tree', err);
                    wrapper.find('.sc-popup-tree-container').html(
                        '<div class="text-center py-3 text-muted"><small>' + escapeHtml(strings.failed_to_load_structure) + '</small></div>'
                    );
                });
            }
        });

        // Course card hover popup viewport boundary check
        $(document).on('mouseenter', '#sc-wizard-dynamic-content .sc-course-card-wrapper', function () {
            var wrapper = $(this);
            var popup = wrapper.find('.sc-hover-popup');
            if (popup.length === 0) return;

            popup.removeClass('sc-popup-flip sc-popup-left');
            var rect = popup[0].getBoundingClientRect();
            var windowWidth = $(window).width();
            if ((rect.right + 10) > windowWidth || (rect.left - 10) < 0) {
                popup.addClass('sc-popup-flip sc-popup-left');
            }
        });

        // Go Back button click
        $(document).on('click', '.sc-wizard-back', function () {
            popHistory();
        });

        // Breadcrumb button clicks
        $(document).on('click', '.sc-wizard-crumb-root', function () {
            jumpToHistory(-1);
        });

        $(document).on('click', '.sc-wizard-crumb-btn[data-action="jump"]', function () {
            var targetIndex = parseInt($(this).data('index'), 10);
            jumpToHistory(targetIndex);
        });
        
        // Smooth hover effect for course cards
        $(document).on('mouseenter', '#sc-wizard-dynamic-content .sc-wizard-course-card', function() {
            $(this).removeClass('shadow').addClass('shadow-lg');
        }).on('mouseleave', '#sc-wizard-dynamic-content .sc-wizard-course-card', function() {
            $(this).removeClass('shadow-lg').addClass('shadow');
        });
    };

    return {
        init: init
    };
});
