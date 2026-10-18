define(['jquery', 'core/ajax', 'core/templates', 'core/config', 'core/str'], function ($, Ajax, Templates, Config, Str) {

    var currentType = 'course';
    var depthLabels = [];
    var strings = {
        subcategory: 'Subcategory',
        subsubcategory: 'Sub-subcategory',
        category: 'Category',
        all: 'All',
        all_in_category: 'All in {$a}',
        subcategories: 'Subcategories',
        no_results: 'No results found.',
        try_adjusting: 'Try adjusting your filters.',
        error_loading_data: 'Error loading data from server.',
        filters: 'Filters'
    };

    /**
     * Load strings once and cache them.
     * @return {Promise}
     */
    function loadStrings() {
        var stringKeys = [
            'subcategory',
            'subsubcategory',
            'category',
            'all',
            'all_in_category',
            'subcategories',
            'no_results',
            'try_adjusting',
            'error_loading_data',
            'filters'
        ];
        var requests = stringKeys.map(function (key) {
            return {key: key, component: 'local_smartcatalog'};
        });
        return Str.get_strings(requests).then(function (results) {
            stringKeys.forEach(function (key, idx) {
                strings[key] = results[idx];
            });
            depthLabels = [strings.subcategory, strings.subsubcategory, strings.all, strings.all_in_category, strings.subcategories];
            return strings;
        });
    }

    /**
     * Get the label for a subcategory row at a given depth.
     * @param {number} depth
     * @return {string}
     */
    function getLabelForDepth(depth) {
        if (depth === 1) {
            return strings.subcategory;
        } else if (depth >= 2) {
            return strings.subsubcategory;
        }
        return strings.category;
    }

    /**
     * Get the "All" text for the default option.
     * @return {string}
     */
    function getAllText() {
        return strings.all;
    }

    /**
     * Get the "All in [Parent]" text.
     * @param {string} parentName
     * @return {string}
     */
    function getAllInParentText(parentName) {
        var str = strings.all_in_category || 'All in {$a}';
        return str.replace('{$a}', parentName);
    }

    /**
     * Get the deepest selected category ID from all active buttons.
     * @return {number}
     */
    function getDeepestCategoryId() {
        var deepest = 0;
        $('.sc-category-level').each(function () {
            var $activeBtn = $(this).find('.sc-cat-btn.active');
            if ($activeBtn.length) {
                var rawId = $activeBtn.data('id');
                if (rawId !== 'featured') {
                    var val = parseInt(rawId, 10);
                    if (val > 0) {
                        deepest = val;
                    } else if ($activeBtn.data('depth') === 0 && val === 0) {
                        deepest = 0;
                    }
                }
            }
        });
        return deepest;
    }

    /**
     * Remove all subcategory button rows deeper than the given depth.
     * @param {number} depth
     */
    function removeDeeper(depth) {
        $('#sc-cascading-subcategories .sc-category-level').each(function () {
            if (parseInt($(this).data('depth'), 10) > depth) {
                $(this).slideUp(200, function () {
                    $(this).remove();
                });
            }
        });
    }

    /**
     * Get the active language code.
     * @return {string}
     */
    function getCurrentLang() {
        return $('html').attr('lang') || (Config && Config.language) || (typeof M !== 'undefined' && M.cfg && M.cfg.lang) || '';
    }

    /**
     * Fetch subcategories for a parentId and render a new row of buttons.
     * @param {number} parentId
     * @param {string} parentName
     * @param {number} depth
     * @return {Promise}
     */
    function loadSubcategories(parentId, parentName, depth) {
        if (!parentId || parentId === 0) {
            return $.Deferred().resolve().promise();
        }

        var request = {
            methodname: 'local_smartcatalog_get_subcategories',
            args: {
                categoryid: parentId,
                lang: getCurrentLang()
            }
        };

        return Ajax.call([request], true, true)[0].then(function (response) {
            if (!response.categories || response.categories.length === 0) {
                // No subcategories – remove deeper levels.
                removeDeeper(depth - 1);
                return;
            }

            // Remove any deeper levels beyond this depth.
            removeDeeper(depth - 1);

            var label = getLabelForDepth(depth);
            var parentObj = response.parent || {id: parentId, name: parentName, coursecount: 0};
            var allInLabel = getAllInParentText(parentObj.name);

            var $level = $('<div class="sc-category-level sc-subcategory-row sc-category-level-' + depth + '" data-depth="' + depth + '" style="display:none;"></div>');
            var $inner = $('<div class="d-flex align-items-center flex-wrap gap-2"></div>');

            var $labelBadge = $('<div class="sc-subcat-level-indicator me-1 mb-1 text-muted d-flex align-items-center">' +
                '<i class="fa fa-angle-right me-1 text-primary"></i>' +
                '<span class="fw-bold" style="font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">' + label + ':</span>' +
                '</div>');
            $inner.append($labelBadge);

            var $buttonsContainer = $('<div class="sc-cat-buttons-container d-flex align-items-center flex-wrap gap-2"></div>');

            // 1. "All in [Parent]" button
            var allBadgeHtml = (parentObj.coursecount !== undefined && parentObj.coursecount > 0) ?
                '<span class="sc-cat-badge">' + parentObj.coursecount + '</span>' : '';
            var $allBtn = $('<button type="button" class="btn sc-cat-btn sc-cat-btn-sub active" data-id="' + parentObj.id + '" data-depth="' + depth + '" data-name="' + parentObj.name + '" data-is-all="1">' +
                '<span class="sc-cat-btn-name">' + allInLabel + '</span>' + allBadgeHtml +
                '</button>');
            $buttonsContainer.append($allBtn);

            // 2. Child subcategory buttons
            $.each(response.categories, function (i, cat) {
                var catBadgeHtml = (cat.coursecount !== undefined && cat.coursecount > 0) ?
                    '<span class="sc-cat-badge">' + cat.coursecount + '</span>' : '';
                var $catBtn = $('<button type="button" class="btn sc-cat-btn sc-cat-btn-sub" data-id="' + cat.id + '" data-depth="' + depth + '" data-name="' + cat.name + '">' +
                    '<span class="sc-cat-btn-name">' + cat.name + '</span>' + catBadgeHtml +
                    '</button>');
                $buttonsContainer.append($catBtn);
            });

            $inner.append($buttonsContainer);
            $level.append($inner);

            $('#sc-cascading-subcategories').append($level);
            $level.slideDown(250);

            return $level;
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
        
        var isFeatured = $('.sc-category-level-0 .sc-cat-btn[data-id="featured"]').hasClass('active');
        if (isFeatured) {
            pairs.push('featured:1');
        } else {
            $('.sc-category-level').each(function() {
                var depth = $(this).data('depth');
                var $activeBtn = $(this).find('.sc-cat-btn.active');
                if ($activeBtn.length) {
                    var rawId = $activeBtn.data('id');
                    var isAll = $activeBtn.data('is-all') === 1 || $activeBtn.data('is-all') === '1';
                    if (rawId && rawId !== 'featured') {
                        var val = parseInt(rawId, 10);
                        if (val > 0 && !isAll) {
                            pairs.push('category' + depth + ':' + val);
                        }
                    }
                }
            });
        }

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
     * Recursively restore category buttons from URL params.
     * @param {Object} params
     * @param {number} depth
     * @return {Promise}
     */
    function restoreCategoryPath(params, depth) {
        var catId = params['category' + depth];
        if (catId) {
            catId = parseInt(catId, 10);
            var $level = $('.sc-category-level[data-depth="' + depth + '"]');
            if ($level.length) {
                var $btn = $level.find('.sc-cat-btn[data-id="' + catId + '"]:not([data-is-all="1"])');
                if ($btn.length) {
                    $level.find('.sc-cat-btn').removeClass('active');
                    $btn.addClass('active');
                    var catName = $btn.data('name');
                    return loadSubcategories(catId, catName, depth + 1).then(function() {
                        return restoreCategoryPath(params, depth + 1);
                    });
                }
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

        var isFeatured = $('.sc-category-level-0 .sc-cat-btn[data-id="featured"]').hasClass('active') ? 1 : 0;
        var categoryId = isFeatured ? 0 : getDeepestCategoryId();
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
                extendedsearch: extendedSearch,
                featured: isFeatured,
                lang: getCurrentLang()
            }
        };

        Ajax.call([request], true, true)[0].done(function (response) {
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
                    '<h5>' + strings.no_results + '</h5>' +
                    '<p>' + strings.try_adjusting + '</p>' +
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
            var errHtml = '<div class="alert alert-danger w-100 text-center">' +
                '<i class="fa fa-exclamation-triangle"></i> ' + strings.error_loading_data + '</div>';

            if (ex) {
                var msg = ex.message || ex.error || (typeof ex === 'string' ? ex : '');
                var dbg = ex.debuginfo || '';
                var trace = ex.backtrace || '';
                var resp = ex.responseText || '';

                errHtml += '<div class="alert alert-warning text-start mt-2 p-3" style="font-family: monospace; font-size: 13px;">' +
                    '<h6 class="fw-bold mb-2 text-danger"><i class="fa fa-bug"></i> Debug Details:</h6>' +
                    (msg ? '<div><strong>Error:</strong> ' + msg + '</div>' : '') +
                    (dbg ? '<div class="mt-2"><strong>Debug Info:</strong><pre class="bg-light p-2 border rounded mt-1 mb-1" style="white-space: pre-wrap;">' + dbg + '</pre></div>' : '') +
                    (trace ? '<div class="mt-2"><strong>Stack Trace:</strong><pre class="bg-light p-2 border rounded mt-1 mb-1" style="white-space: pre-wrap; font-size: 11px;">' + trace + '</pre></div>' : '') +
                    (resp ? '<div class="mt-2"><strong>Server Response:</strong><div class="bg-light p-2 border rounded mt-1" style="max-height: 200px; overflow-y: auto;">' + resp + '</div></div>' : '') +
                    '</div>';
            }
            $('#sc-results-container').html(errHtml);
        });
    }

    var init = function () {
        loadStrings().then(function () {

            // Tab switching.
            $('.sc-tab-btn').on('click', function () {
                $('.sc-tab-btn').removeClass('btn-primary active').addClass('btn-outline-primary');
                $(this).removeClass('btn-outline-primary text-muted').addClass('btn-primary active');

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

            // Category button click handler (delegated on #sc-category-navigation).
            $(document).on('click', '#sc-category-navigation .sc-cat-btn', function (e) {
                e.preventDefault();
                var $btn = $(this);
                var depth = parseInt($btn.data('depth'), 10);
                var rawId = $btn.data('id');
                var isFeatured = (rawId === 'featured');
                var catId = isFeatured ? 0 : parseInt(rawId, 10);
                var catName = $btn.data('name');
                var isAll = $btn.data('is-all') === 1 || $btn.data('is-all') === '1';

                var $level = $btn.closest('.sc-category-level');

                if ($btn.hasClass('active')) {
                    return;
                }

                // Set active button in current depth level.
                $level.find('.sc-cat-btn').removeClass('active');
                $btn.addClass('active');

                // Remove any deeper subcategory levels.
                removeDeeper(depth);

                if (depth === 0) {
                    if (!isFeatured && catId > 0) {
                        loadSubcategories(catId, catName, 1);
                    }
                } else {
                    if (!isAll && catId > 0) {
                        loadSubcategories(catId, catName, depth + 1);
                    }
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

            var initialDisplay = $('#smartcatalog-app').data('initial-display') || 'featured';
            
            if (params.featured === '1') {
                var $featBtn = $('.sc-category-level-0 .sc-cat-btn[data-id="featured"]');
                if ($featBtn.length) {
                    $('.sc-category-level-0 .sc-cat-btn').removeClass('active');
                    $featBtn.addClass('active');
                }
            } else if (params.category0) {
                // Category path will be restored by restoreCategoryPath
            } else {
                if (initialDisplay === 'featured') {
                    var $featBtn = $('.sc-category-level-0 .sc-cat-btn[data-id="featured"]');
                    if ($featBtn.length) {
                        $('.sc-category-level-0 .sc-cat-btn').removeClass('active');
                        $featBtn.addClass('active');
                    } else {
                        var $allBtn = $('.sc-category-level-0 .sc-cat-btn[data-id="0"]');
                        if ($allBtn.length) {
                            $('.sc-category-level-0 .sc-cat-btn').removeClass('active');
                            $allBtn.addClass('active');
                        }
                    }
                } else {
                    var $allBtn = $('.sc-category-level-0 .sc-cat-btn[data-id="0"]');
                    if ($allBtn.length) {
                        $('.sc-category-level-0 .sc-cat-btn').removeClass('active');
                        $allBtn.addClass('active');
                    } else {
                        var $firstCat = $('.sc-category-level-0 .sc-cat-btn:not([data-id="featured"])').first();
                        if ($firstCat.length) {
                            $('.sc-category-level-0 .sc-cat-btn').removeClass('active');
                            $firstCat.addClass('active');
                            var firstId = parseInt($firstCat.data('id'), 10);
                            if (firstId > 0) {
                                loadSubcategories(firstId, $firstCat.data('name'), 1);
                            }
                        }
                    }
                }
            }

            // Initial data load after restoring category path.
            restoreCategoryPath(params, 0).always(function() {
                loadData();
            });

            // Smart hover popup positioning based on real viewport boundaries.
            $(document).on('mouseenter', '.sc-course-card-wrapper', function () {
                var wrapper = $(this);
                var popup = wrapper.find('.sc-hover-popup');
                
                if (popup.length === 0) {
                    return;
                }
                
                // Reset any previous flip class so popup sits in its natural direction:
                // In LTR: natural direction is to the RIGHT.
                // In RTL: natural direction is to the LEFT.
                popup.removeClass('sc-popup-flip sc-popup-left');
                
                var rect = popup[0].getBoundingClientRect();
                var windowWidth = $(window).width();
                
                // If it overflows the right screen edge (common in LTR on rightmost cards)
                // OR overflows the left screen edge (common in RTL on leftmost cards):
                // We add the flip class so it flips to the opposite side.
                if ((rect.right + 10) > windowWidth || (rect.left - 10) < 0) {
                    popup.addClass('sc-popup-flip sc-popup-left');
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
                        toggleBtn.title = strings.filters;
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
