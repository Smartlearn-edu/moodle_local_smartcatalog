define(['jquery', 'core/ajax', 'core/templates', 'core/config'], function ($, Ajax, Templates, Config) {
    var init = function () {
        var currentType = 'course';

        $('.sc-tab-btn').on('click', function () {
            $('.sc-tab-btn').removeClass('btn-primary').addClass('btn-outline-primary active text-muted');
            $(this).removeClass('btn-outline-primary active text-muted').addClass('btn-primary');

            currentType = $(this).data('type');

            if (currentType === 'course') {
                $('#sc-course-filters').fadeIn();
                $('#sc-teacher-filters').hide();
            } else {
                $('#sc-course-filters').hide();
                $('#sc-teacher-filters').fadeIn();
            }

            loadData();
        });

        $('#sc-category-select').on('change', function () {
            if (currentType === 'course') {
                loadData();
            }
        });

        function loadData() {
            $('#sc-results-container').html('<div class="sc-loading text-center w-100 py-5"><i class="fa fa-spinner fa-spin fa-3x text-primary"></i></div>');

            var categoryId = $('#sc-category-select').val() || 0;

            var request = {
                methodname: 'local_smartcatalog_get_items',
                args: {
                    type: currentType,
                    categoryid: categoryId
                }
            };

            Ajax.call([request])[0].done(function (response) {
                var templateName = currentType === 'course' ? 'local_smartcatalog/course_card' : 'local_smartcatalog/teacher_card';

                if (response.items.length === 0) {
                    $('#sc-results-container').html('<div class="col-12 text-center py-5"><div class="text-muted"><i class="fa fa-search fa-3x mb-3"></i><h5>No results found.</h5><p>Try adjusting your filters.</p></div></div>');
                    return;
                }

                // Add Moodle config so it can be used in templates
                var templateData = {
                    config: Config,
                    items: response.items
                };

                Templates.render(templateName, templateData).done(function (html) {
                    $('#sc-results-container').hide().html(html).fadeIn(300);
                }).fail(function (ex) {
                    console.error(ex);
                });
            }).fail(function (ex) {
                console.error(ex);
                $('#sc-results-container').html('<div class="alert alert-danger w-100 text-center"><i class="fa fa-exclamation-triangle"></i> Error loading data from server.</div>');
            });
        }

        // Load initial data
        loadData();
    };

    return {
        init: init
    };
});
