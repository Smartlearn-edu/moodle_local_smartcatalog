define(['jquery', 'core/ajax', 'core/templates', 'core/config'], function ($, Ajax, Templates, Config) {

    var state = {
        historyPath: [], // array of objects {id, name, html}
        initialHtml: ''
    };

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
                             '<i class="fa fa-th-large me-1"></i> All Categories</button>';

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

    function loadCategoryContents(categoryId, categoryName) {
        var currentHtml = $('#sc-wizard-dynamic-content').html();
        
        // Push state BEFORE rendering
        pushHistory(categoryId, categoryName, currentHtml);
        
        renderLoader();

        var request = {
            methodname: 'local_smartcatalog_get_subcategories',
            args: {
                categoryid: categoryId,
                lang: getCurrentLang()
            }
        };

        Ajax.call([request], true, true)[0].done(function (response) {
            if (response.categories && response.categories.length > 0) {
                // Render Subcategories recursively
                var newHtml = '<h2 class="mb-5 font-weight-bold sc-wizard-title">Choose your next step in ' + escapeHtml(categoryName) + '</h2>' +
                              '<div class="row justify-content-center sc-wizard-grid">';
                
                $.each(response.categories, function (i, cat) {
                    var mediaHtml = cat.imageurl
                        ? '<div class="sc-wizard-img-wrap"><img src="' + cat.imageurl + '" alt="' + escapeHtml(cat.name) + '" class="sc-wizard-cat-img"></div>'
                        : '<div class="sc-wizard-icon-wrap"><i class="fa fa-folder-open-o sc-wizard-cat-icon"></i></div>';

                    newHtml += '<div class="col-xl-3 col-lg-4 col-md-6 mb-4">' +
                        '<button class="btn sc-wizard-btn sc-wizard-btn-category shadow-sm" data-id="' + cat.id + '" data-name="' + escapeHtml(cat.name) + '" type="button">' +
                        mediaHtml +
                        '<h5 class="mb-0 sc-wizard-cat-name">' + cat.name + '</h5>' +
                        '</button></div>';
                });
                newHtml += '</div>';
                $('#sc-wizard-dynamic-content').hide().html(newHtml).fadeIn(250);
            } else {
                // Leaf Node: No subcategories. Load courses!
                loadCourses(categoryId, categoryName);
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
            var newHtml = '<h2 class="mb-5 font-weight-bold sc-wizard-title">Available Courses for ' + escapeHtml(categoryName) + '</h2>';
            
            if (response.items.length === 0) {
                newHtml += '<div class="col-12 text-center py-5 sc-wizard-empty text-muted"><i class="fa fa-frown-o fa-3x mb-3 d-block"></i><h5>No courses found here.</h5></div>';
            } else {
                newHtml += '<div class="row justify-content-center sc-wizard-grid">';
                $.each(response.items, function (i, course) {
                    var courseUrl = Config.wwwroot + '/course/view.php?id=' + course.id;
                    if (course.courseurl) {
                         courseUrl = course.courseurl;
                    }
                    
                    var mediaHtml = (course.imageurl && !course.isfallback)
                        ? '<div class="sc-wizard-img-wrap"><img src="' + course.imageurl + '" alt="' + escapeHtml(course.name) + '" class="sc-wizard-course-img"></div>'
                        : '<div class="sc-wizard-icon-wrap"><i class="fa fa-book sc-wizard-course-icon"></i></div>';

                    newHtml += '<div class="col-xl-4 col-lg-4 col-md-6 mb-4">' +
                        '<a href="' + courseUrl + '" class="sc-wizard-course-card shadow">' +
                        mediaHtml +
                        '<h5 class="mb-0 text-wrap font-weight-bold sc-wizard-course-name">' + course.name + '</h5>' +
                        '</a></div>';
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
        state.historyPath = [];
        state.initialHtml = $('#sc-wizard-dynamic-content').html();
        
        // Category selection click
        $(document).on('click', '.sc-wizard-btn-category', function () {
            var id = parseInt($(this).data('id'), 10);
            var name = $(this).data('name');
            loadCategoryContents(id, name);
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
