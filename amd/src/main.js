define(['jquery', 'core/ajax', 'core/templates', 'core/config', 'core/str'], function ($, Ajax, Templates, Config, Str) {

    var currentType = 'course';
    var depthLabels = [];

    /**
     * Load the depth label strings once and cache them.
     * @return {Promise}
     */
    function loadStrings() {
        return Str.get_strings([
            {key: 'subcategory', component: 'local_smartcatalog'},
            {key: 'subsubcategory', component: 'local_smartcatalog'},
            {key: 'all', component: 'local_smartcatalog'}
        ]).then(function (strings) {
            depthLabels = strings;
            return;
        });
    }

    /**
     * Get the label for a dropdown at a given depth.
     * @param {number} depth
     * @return {string}
     */
    function getLabelForDepth(depth) {
        if (depth === 1) {
            return depthLabels[0] || 'Subcategory';
        } else if (depth >= 2) {
            return depthLabels[1] || 'Sub-subcategory';
        }
        return 'Category';
    }

    /**
     * Get the "All" text for the default option.
     * @return {string}
     */
    function getAllText() {
        return depthLabels[2] || 'All';
    }

    /**
     * Get the deepest selected category ID from all cascading dropdowns.
     * @return {number}
     */
    function getDeepestCategoryId() {
        var selects = $('#sc-cascading-filters .sc-category-dropdown');
        var deepest = 0;
        selects.each(function () {
            var val = parseInt($(this).val(), 10);
            if (val > 0) {
                deepest = val;
            }
        });
        return deepest;
    }

    /**
     * Remove all subcategory dropdowns deeper than the given depth.
     * @param {number} depth
     */
    function removeDeeper(depth) {
        $('#sc-cascading-filters .sc-filter-group').each(function () {
            if (parseInt($(this).data('depth'), 10) > depth) {
                $(this).fadeOut(200, function () {
                    $(this).remove();
                });
            }
        });
    }

    /**
     * Fetch subcategories for a parentId and append a new dropdown.
     * @param {number} parentId
     * @param {number} depth
     * @return {Promise}
     */
    function loadSubcategories(parentId, depth) {
        if (!parentId || parentId === 0) {
            return $.Deferred().resolve().promise();
        }

        var request = {
            methodname: 'local_smartcatalog_get_subcategories',
            args: {categoryid: parentId}
        };

        return Ajax.call([request], true, false)[0].then(function (response) {
            if (!response.categories || response.categories.length === 0) {
                // No subcategories – nothing to add.
                return;
            }

            var label = getLabelForDepth(depth);
            var allText = getAllText();

            var $group = $('<div class="sc-filter-group mr-3 mb-2" data-depth="' + depth + '" style="display:none;"></div>');
            var $label = $('<label class="sc-filter-label font-weight-bold mb-1 d-block"></label>').text(label);
            var $select = $('<select class="form-control custom-select sc-category-dropdown" data-depth="' + depth + '"></select>');

            $select.append($('<option></option>').val(0).text(allText));

            $.each(response.categories, function (i, cat) {
                $select.append($('<option></option>').val(cat.id).text(cat.name));
            });

            $group.append($label).append($select);

            // Add a subtle arrow indicator between filter groups.
            var $arrow = $('<div class="sc-filter-arrow mr-3 mb-2" data-depth="' + depth + '" style="display:none;">' +
                '<i class="fa fa-chevron-right text-muted"></i></div>');

            $('#sc-cascading-filters').append($arrow).append($group);

            // Animate in.
            $arrow.fadeIn(250);
            $group.fadeIn(250);

            // Bind change on this new select.
            $select.on('change', function () {
                var newDepth = parseInt($(this).data('depth'), 10);
                var selectedId = parseInt($(this).val(), 10);

                // Remove deeper levels.
                removeDeeper(newDepth);
                // Also remove deeper arrows.
                $('#sc-cascading-filters .sc-filter-arrow').each(function () {
                    if (parseInt($(this).data('depth'), 10) > newDepth) {
                        $(this).remove();
                    }
                });

                // Load subcategories if a category is selected.
                if (selectedId > 0) {
                    loadSubcategories(selectedId, newDepth + 1);
                }

                // Reload results.
                loadData();
            });

            return $select;
        }).fail(function (ex) {
            console.error('Error loading subcategories', ex);
        });
    }

    /**
     * Parse the 'q' parameter from the URL.
     * @return {Object}
     */
    function parseUrlParams() {
        var params = {};
        var searchParams = new URLSearchParams(window.location.search);
        var q = searchParams.get('q');
        if (q) {
            var pairs = q.split(' ');
            pairs.forEach(function(pair) {
                var parts = pair.split(':');
                if (parts.length >= 2) {
                    var key = parts[0];
                    var value = parts.slice(1).join(':');
                    key = decodeURIComponent(key);
                    value = decodeURIComponent(value);
                    if (params[key]) {
                        if (!Array.isArray(params[key])) {
                            params[key] = [params[key]];
                        }
                        params[key].push(value);
                    } else {
                        params[key] = value;
                    }
                }
            });
        }
        return params;
    }

    /**
     * Build the 'q' parameter and update the URL.
     */
    function updateUrlParams() {
        var pairs = [];
        
        if (currentType !== 'course') {
            pairs.push('type:' + encodeURIComponent(currentType));
        }
        
        var searchVal = $('#sc-search-input').length ? $('#sc-search-input').val().trim() : '';
        if (searchVal !== '') {
            pairs.push('search:' + encodeURIComponent(searchVal));
        }
        
        var extendedSearch = $('#sc-extended-search').is(':checked');
        if (extendedSearch) {
            pairs.push('extendedsearch:1');
        }
        
        var teacherId = $('#sc-teacher-select').length ? parseInt($('#sc-teacher-select').val(), 10) : 0;
        if (teacherId > 0) {
            pairs.push('teacher:' + teacherId);
        }
        
        var sortVal = $('#sc-sort-select').length ? $('#sc-sort-select').val() : 'newest';
        if (sortVal !== 'newest') {
            pairs.push('sort:' + encodeURIComponent(sortVal));
        }
        
        var hideEnrolled = $('#sc-hide-enrolled').length && $('#sc-hide-enrolled').is(':checked');
        if (hideEnrolled) {
            pairs.push('hideenrolled:1');
        }
        
        $('.sc-cf-checkbox:checked').each(function() {
            var fieldName = $(this).data('field');
            var val = $(this).val();
            pairs.push('cf_' + encodeURIComponent(fieldName) + ':' + encodeURIComponent(val));
        });
        
        $('#sc-cascading-filters .sc-category-dropdown').each(function() {
            var depth = $(this).data('depth');
            var val = parseInt($(this).val(), 10);
            if (val > 0) {
                pairs.push('category' + depth + ':' + val);
            }
        });

        var q = pairs.join(' ');
        
        var url = new URL(window.location);
        if (q) {
            url.searchParams.set('q', q);
            // Replace encoded colon (%3A) back to literal colon for cleaner URLs
            url.search = url.search.replace(/%3A/g, ':');
        } else {
            url.searchParams.delete('q');
        }
        
        window.history.replaceState({}, '', url);
    }

    /**
     * Recursively restore category dropdowns from URL params.
     * @param {Object} params
     * @param {number} depth
     * @return {Promise}
     */
    function restoreCategoryPath(params, depth) {
        var catId = params['category' + depth];
        if (catId) {
            var $select = $('#sc-cascading-filters .sc-category-dropdown[data-depth="' + depth + '"]');
            if ($select.length) {
                $select.val(catId);
                return loadSubcategories(catId, depth + 1).then(function() {
                    return restoreCategoryPath(params, depth + 1);
                });
            }
        }
        return $.Deferred().resolve().promise();
    }

    /**
     * Load course/teacher data for the current filter state.
     */
    function loadData() {
        updateUrlParams();

        $('#sc-results-container').html(
            '<div class="sc-loading text-center w-100 py-5">' +
            '<i class="fa fa-spinner fa-spin fa-3x text-primary"></i></div>'
        );

        var categoryId = getDeepestCategoryId();
        var searchVal = $('#sc-search-input').length ? $('#sc-search-input').val().trim() : '';
        var extendedSearch = $('#sc-extended-search').is(':checked') ? 1 : 0;
        var teacherId = $('#sc-teacher-select').length ? parseInt($('#sc-teacher-select').val(), 10) : 0;
        var sortVal = $('#sc-sort-select').length ? $('#sc-sort-select').val() : 'newest';
        var hideEnrolled = $('#sc-hide-enrolled').length && $('#sc-hide-enrolled').is(':checked') ? 1 : 0;

        var customFields = {};
        $('.sc-cf-checkbox:checked').each(function() {
            var fieldName = $(this).data('field');
            var val = $(this).val();
            if (!customFields[fieldName]) {
                customFields[fieldName] = [];
            }
            customFields[fieldName].push(val);
        });

        var request = {
            methodname: 'local_smartcatalog_get_items',
            args: {
                type: currentType,
                categoryid: categoryId,
                search: searchVal,
                teacherid: teacherId,
                sort: sortVal,
                hideenrolled: hideEnrolled,
                customfields: JSON.stringify(customFields),
                extendedsearch: extendedSearch
            }
        };

        Ajax.call([request], true, false)[0].done(function (response) {
            var templateName = 'local_smartcatalog/course_card';
            if (currentType === 'program') {
                templateName = 'local_smartcatalog/program_card';
            } else if (currentType === 'teacher') {
                templateName = 'local_smartcatalog/teacher_card';
            }

            if (response.items.length === 0) {
                $('#sc-results-container').html(
                    '<div class="col-12 text-center py-5">' +
                    '<div class="text-muted">' +
                    '<i class="fa fa-search fa-3x mb-3"></i>' +
                    '<h5>No results found.</h5>' +
                    '<p>Try adjusting your filters.</p>' +
                    '</div></div>'
                );
                return;
            }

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
            $('#sc-results-container').html(
                '<div class="alert alert-danger w-100 text-center">' +
                '<i class="fa fa-exclamation-triangle"></i> Error loading data from server.</div>'
            );
        });
    }

    var init = function () {
        loadStrings().then(function () {

            // Tab switching.
            $('.sc-tab-btn').on('click', function () {
                $('.sc-tab-btn').removeClass('btn-primary').addClass('btn-outline-primary active text-muted');
                $(this).removeClass('btn-outline-primary active text-muted').addClass('btn-primary');

                currentType = $(this).data('type');

                if (currentType === 'course') {
                    $('#sc-course-filters').fadeIn();
                    $('#sc-teacher-filters').hide();
                    $('.sc-custom-filters').closest('.col-md-3').fadeIn();
                } else if (currentType === 'program') {
                    $('#sc-course-filters').fadeIn(); // Keep search and sort
                    $('#sc-teacher-filters').hide();
                    $('.sc-custom-filters').closest('.col-md-3').hide(); // Hide side filters
                } else {
                    $('#sc-course-filters').hide();
                    $('#sc-teacher-filters').fadeIn();
                    $('.sc-custom-filters').closest('.col-md-3').hide();
                }

                loadData();
            });

            // Main category (depth 0) change handler.
            $('#sc-category-select').on('change', function () {
                var selectedId = parseInt($(this).val(), 10);

                // Remove all sub-levels.
                removeDeeper(0);
                $('#sc-cascading-filters .sc-filter-arrow').each(function () {
                    if (parseInt($(this).data('depth'), 10) > 0) {
                        $(this).remove();
                    }
                });

                // If a real category is selected, load its subcategories.
                if (selectedId > 0) {
                    loadSubcategories(selectedId, 1);
                }

                if (currentType === 'course') {
                    loadData();
                }
            });

            var searchDebounce;
            $('#sc-search-input').on('keyup', function () {
                clearTimeout(searchDebounce);
                searchDebounce = setTimeout(function () {
                    loadData();
                }, 400);
            });

            $('#sc-teacher-select, #sc-sort-select, #sc-hide-enrolled, #sc-extended-search').on('change', function () {
                loadData();
            });

            $(document).on('change', '.sc-cf-checkbox', function () {
                loadData();
            });

            // Parse URL parameters and set initial state
            var params = parseUrlParams();

            if (params.type) {
                currentType = params.type;
                $('.sc-tab-btn').removeClass('btn-primary').addClass('btn-outline-primary active text-muted');
                $('.sc-tab-btn[data-type="' + currentType + '"]').removeClass('btn-outline-primary active text-muted').addClass('btn-primary');
                
                if (currentType === 'course') {
                    $('#sc-course-filters').fadeIn();
                    $('#sc-teacher-filters').hide();
                    $('.sc-custom-filters').closest('.col-md-3').fadeIn();
                } else if (currentType === 'program') {
                    $('#sc-course-filters').fadeIn();
                    $('#sc-teacher-filters').hide();
                    $('.sc-custom-filters').closest('.col-md-3').hide();
                } else {
                    $('#sc-course-filters').hide();
                    $('#sc-teacher-filters').fadeIn();
                    $('.sc-custom-filters').closest('.col-md-3').hide();
                }
            }

            if (params.search) {
                $('#sc-search-input').val(params.search);
            }
            if (params.extendedsearch === '1') {
                $('#sc-extended-search').prop('checked', true);
            }
            if (params.teacher) {
                $('#sc-teacher-select').val(params.teacher);
            }
            if (params.sort) {
                $('#sc-sort-select').val(params.sort);
            }
            if (params.hideenrolled === '1') {
                $('#sc-hide-enrolled').prop('checked', true);
            }
            
            Object.keys(params).forEach(function(key) {
                if (key.startsWith('cf_')) {
                    var fieldName = key.substring(3);
                    var values = Array.isArray(params[key]) ? params[key] : [params[key]];
                    values.forEach(function(val) {
                        $('#cf_' + fieldName + '_' + val).prop('checked', true);
                    });
                }
            });

            // Initial data load after restoring category path.
            restoreCategoryPath(params, 0).always(function() {
                loadData();
            });

            // Smart hover popup positioning.
            $(document).on('mouseenter', '.sc-course-card-wrapper', function () {
                var wrapper = $(this);
                var popup = wrapper.find('.sc-hover-popup');
                
                if (popup.length === 0) {
                    return;
                }
                
                // Clear any previous left modifier to measure default right placement.
                popup.removeClass('sc-popup-left');
                
                // Calculate position.
                var rect = wrapper[0].getBoundingClientRect();
                var wrapperWidth = wrapper.outerWidth();
                var popupWidth = popup.outerWidth() || 320; // Fallback to 320px if not fully rendered yet.
                var windowWidth = $(window).width();
                
                // If there's not enough space on the right (105% + popup width + 15px padding).
                if ((rect.left + wrapperWidth + popupWidth + 15) > windowWidth) {
                    popup.addClass('sc-popup-left');
                }
            });

            // Filter Sidebar Toggle Logic (Vanilla JS with capture to bypass Moodle 5.2 event blocking)
            document.addEventListener('click', function(e) {
                var closeBtn = e.target.closest('#sc-close-filters-btn');
                var floatBtn = e.target.closest('#sc-floating-filter-toggle');
                
                if (closeBtn) {
                    e.preventDefault();
                    e.stopPropagation();
                    var sidebarCol = document.getElementById('sc-filter-sidebar-col');
                    var resultsCol = document.getElementById('sc-results-col');
                    
                    if (sidebarCol) sidebarCol.classList.add('d-none');
                    if (resultsCol) {
                        resultsCol.classList.remove('col-md-9');
                        resultsCol.classList.add('col-md-12');
                    }
                    
                    if (!document.getElementById('sc-floating-filter-toggle')) {
                        var toggleBtn = document.createElement('button');
                        toggleBtn.id = 'sc-floating-filter-toggle';
                        toggleBtn.className = 'sc-floating-filter-toggle';
                        toggleBtn.title = 'Show Filters';
                        toggleBtn.innerHTML = '<i class="fa fa-filter"></i>';
                        document.body.appendChild(toggleBtn);
                    }
                } else if (floatBtn) {
                    e.preventDefault();
                    e.stopPropagation();
                    var sidebarCol = document.getElementById('sc-filter-sidebar-col');
                    var resultsCol = document.getElementById('sc-results-col');
                    
                    if (sidebarCol) sidebarCol.classList.remove('d-none');
                    if (resultsCol) {
                        resultsCol.classList.remove('col-md-12');
                        resultsCol.classList.add('col-md-9');
                    }
                    floatBtn.remove();
                }
            }, true);
        });
    };

    return {
        init: init
    };
});
