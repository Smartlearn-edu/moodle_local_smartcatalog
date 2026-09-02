define(['jquery', 'core/ajax', 'core/templates', 'core/config'], function ($, Ajax, Templates, Config) {

    var state = {
        historyPath: [] // array of objects {id, name, html}
    };

    function getCurrentLang() {
        return $('html').attr('lang') || (Config && Config.language) || (typeof M !== 'undefined' && M.cfg && M.cfg.lang) || '';
    }

    function renderLoader() {
        var loaderHtml = '<div class="col-12 py-5 text-center"><i class="fa fa-spinner fa-spin fa-3x text-primary"></i></div>';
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
        
        $('#sc-wizard-dynamic-content').hide().html(lastState.html).fadeIn(300);
        updateBreadcrumbs();
    }

    function updateBreadcrumbs() {
        if (state.historyPath.length > 0) {
            $('#sc-wizard-history').removeClass('d-none');
            var pathStr = state.historyPath.map(function(s) { return s.name; }).join(' &gt; ');
            $('#sc-wizard-breadcrumbs').html(pathStr);
        } else {
            $('#sc-wizard-history').addClass('d-none');
            $('#sc-wizard-breadcrumbs').empty();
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
                var newHtml = '<h2 class="mb-5 font-weight-bold sc-wizard-title" style="color: var(--primary);">Choose your next step in ' + categoryName + '</h2>' +
                              '<div class="row justify-content-center sc-wizard-grid">';
                
                $.each(response.categories, function (i, cat) {
                    newHtml += '<div class="col-md-3 mb-4">' +
                        '<button class="btn btn-outline-info btn-lg w-100 sc-wizard-btn sc-wizard-btn-category shadow-sm" data-id="' + cat.id + '" data-name="' + cat.name + '" style="padding: 2.5rem; border-radius: 1rem; border-width: 2px;">' +
                        '<i class="fa fa-folder-open-o fa-3x mb-3 d-block text-info"></i>' +
                        '<h5 class="mb-0">' + cat.name + '</h5>' +
                        '</button></div>';
                });
                newHtml += '</div>';
                $('#sc-wizard-dynamic-content').hide().html(newHtml).fadeIn(300);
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
            var newHtml = '<h2 class="mb-5 font-weight-bold text-success sc-wizard-title">Available Courses for ' + categoryName + '</h2>';
            
            if (response.items.length === 0) {
                newHtml += '<div class="col-12 text-center py-5 text-muted"><i class="fa fa-frown-o fa-3x mb-3"></i><h5>No courses found here.</h5></div>';
            } else {
                newHtml += '<div class="row justify-content-center sc-wizard-grid">';
                $.each(response.items, function (i, course) {
                    var courseUrl = Config.wwwroot + '/course/view.php?id=' + course.id;
                    if (course.courseurl) {
                         courseUrl = course.courseurl;
                    }
                    
                    // Simple text button with shadow for course
                    newHtml += '<div class="col-md-4 mb-4">' +
                        '<a href="' + courseUrl + '" class="btn btn-light btn-lg w-100 shadow d-flex align-items-center justify-content-center flex-column" style="padding: 2rem; border-radius: 1rem; border: 1px solid #e3e3e3; background: #fff; text-decoration: none; color: #333; height: 100%; transition: all 0.2s ease;">' +
                        '<i class="fa fa-book fa-3x mb-3 text-success"></i>' +
                        '<h5 class="mb-0 text-wrap font-weight-bold">' + course.name + '</h5>' +
                        '</a></div>';
                });
                newHtml += '</div>';
            }
            
            $('#sc-wizard-dynamic-content').hide().html(newHtml).fadeIn(300);
        }).fail(function (ex) {
            console.error(ex);
            popHistory();
        });
    }

    var init = function () {
        state.historyPath = [];
        
        $(document).on('click', '.sc-wizard-btn-category', function () {
            var id = parseInt($(this).data('id'), 10);
            var name = $(this).data('name');
            loadCategoryContents(id, name);
        });

        $(document).on('click', '.sc-wizard-back', function () {
            popHistory();
        });
        
        // Add a slight hover effect for the course buttons
        $(document).on('mouseenter', '#sc-wizard-dynamic-content a.btn-light', function() {
            $(this).removeClass('shadow').addClass('shadow-lg');
            $(this).css('transform', 'translateY(-2px)');
        }).on('mouseleave', '#sc-wizard-dynamic-content a.btn-light', function() {
            $(this).removeClass('shadow-lg').addClass('shadow');
            $(this).css('transform', 'translateY(0)');
        });
    };

    return {
        init: init
    };
});
