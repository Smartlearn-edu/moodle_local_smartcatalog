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
 * Main e-commerce catalog controller for local_smartcatalog.
 *
 * @module     local_smartcatalog/main
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery', 'core/ajax', 'core/templates', 'core/config', 'core/str', 'core/log'], function(
    $,
    Ajax,
    Templates,
    Config,
    Str,
    Log
) {

    var PER_PAGE = 12;
    var currentType = 'course';
    var isLoggedIn = false;
    var currentPage = 0;
    var loadedCount = 0;
    var totalCount = 0;
    var dataRequestSeq = 0;
    var subcatRequestSeq = 0;
    var sidebarCollapsedByUser = false;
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
        filters: 'Filters',
        show_filters: 'Show filters',
        showing_results: 'Showing {$a->shown} of {$a->total}',
        results_count: '{$a} results',
        load_more: 'Load more',
        loading_more: 'Loading...',
        clear_filters: 'Clear all filters',
        active_filters: 'Active filters',
        remove_filter: 'Remove filter: {$a}'
    };

    /**
     * Escape a string for safe HTML attribute or text insertion.
     *
     * @param {string} text
     * @return {string}
     */
    function escapeHtml(text) {
        if (text === null || text === undefined) {
            return '';
        }
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    /**
     * Load strings once and cache them.
     *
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
            'filters',
            'show_filters',
            'showing_results',
            'results_count',
            'load_more',
            'loading_more',
            'clear_filters',
            'active_filters',
            'remove_filter'
        ];
        var requests = stringKeys.map(function(key) {
            return {key: key, component: 'local_smartcatalog'};
        });
        return Str.get_strings(requests).then(function(results) {
            stringKeys.forEach(function(key, idx) {
                strings[key] = results[idx];
            });
            return strings;
        });
    }

    /**
     * Get the label for a subcategory row at a given depth.
     *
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
     * Get the "All in [Parent]" text.
     *
     * @param {string} parentName
     * @return {string}
     */
    function getAllInParentText(parentName) {
        var str = strings.all_in_category || 'All in {$a}';
        return str.replace('{$a}', parentName);
    }

    /**
     * Get the deepest selected category ID from all active buttons.
     *
     * @return {number}
     */
    function getDeepestCategoryId() {
        var deepest = 0;
        $('.sc-category-level:not(.sc-removing)').each(function() {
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
     *
     * @param {number} depth
     */
    function removeDeeper(depth) {
        $('#sc-cascading-subcategories .sc-category-level').each(function() {
            if (parseInt($(this).data('depth'), 10) > depth) {
                var $row = $(this);
                $row.addClass('sc-removing');
                $row.find('.sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
                $row.slideUp(200, function() {
                    $(this).remove();
                });
            }
        });
    }

    /**
     * Get the active language code.
     *
     * @return {string}
     */
    function getCurrentLang() {
        return $('html').attr('lang') || (Config && Config.language) ||
            (typeof M !== 'undefined' && M.cfg && M.cfg.lang) || '';
    }

    /**
     * Fetch subcategories for a parentId and render a new row of buttons.
     *
     * @param {number} parentId
     * @param {string} parentName
     * @param {number} depth
     * @return {Promise}
     */
    function loadSubcategories(parentId, parentName, depth) {
        if (!parentId || parentId === 0) {
            return $.Deferred().resolve().promise();
        }

        var reqSeq = ++subcatRequestSeq;
        var request = {
            methodname: 'local_smartcatalog_get_subcategories',
            args: {
                categoryid: parentId,
                lang: getCurrentLang()
            }
        };

        return Ajax.call([request], true, isLoggedIn)[0].then(function(response) {
            if (reqSeq !== subcatRequestSeq) {
                return null;
            }
            if (!response.categories || response.categories.length === 0) {
                removeDeeper(depth - 1);
                return null;
            }

            removeDeeper(depth - 1);

            var label = escapeHtml(getLabelForDepth(depth));
            var parentObj = response.parent || {id: parentId, name: parentName, coursecount: 0};
            var safeParentName = escapeHtml(parentObj.name);
            var allInLabel = escapeHtml(getAllInParentText(parentObj.name));

            var $level = $(
                '<div class="sc-category-level sc-subcategory-row sc-category-level-' + depth +
                '" data-depth="' + depth + '" style="display:none;"></div>'
            );
            var $inner = $('<div class="d-flex align-items-center flex-wrap gap-2"></div>');

            var $labelBadge = $(
                '<div class="sc-subcat-level-indicator me-1 mb-1 text-muted d-flex align-items-center">' +
                '<i class="fa fa-angle-right me-1 text-primary" aria-hidden="true"></i>' +
                '<span class="fw-bold" style="font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">' +
                label + ':</span></div>'
            );
            $inner.append($labelBadge);

            var $buttonsContainer = $('<div class="sc-cat-buttons-container d-flex align-items-center flex-wrap gap-2"></div>');

            var allBadgeHtml = (parentObj.coursecount !== undefined && parentObj.coursecount > 0)
                ? '<span class="sc-cat-badge">' + parseInt(parentObj.coursecount, 10) + '</span>'
                : '';
            var $allBtn = $(
                '<button type="button" class="btn sc-cat-btn sc-cat-btn-sub active" aria-pressed="true" ' +
                'data-id="' + parseInt(parentObj.id, 10) + '" data-depth="' + depth + '" ' +
                'data-name="' + safeParentName + '" data-is-all="1">' +
                '<span class="sc-cat-btn-name">' + allInLabel + '</span>' + allBadgeHtml + '</button>'
            );
            $buttonsContainer.append($allBtn);

            $.each(response.categories, function(i, cat) {
                var safeCatName = escapeHtml(cat.name);
                var catBadgeHtml = (cat.coursecount !== undefined && cat.coursecount > 0)
                    ? '<span class="sc-cat-badge">' + parseInt(cat.coursecount, 10) + '</span>'
                    : '';
                var $catBtn = $(
                    '<button type="button" class="btn sc-cat-btn sc-cat-btn-sub" aria-pressed="false" ' +
                    'data-id="' + parseInt(cat.id, 10) + '" data-depth="' + depth + '" ' +
                    'data-name="' + safeCatName + '">' +
                    '<span class="sc-cat-btn-name">' + safeCatName + '</span>' + catBadgeHtml + '</button>'
                );
                $buttonsContainer.append($catBtn);
            });

            $inner.append($buttonsContainer);
            $level.append($inner);

            $('#sc-cascading-subcategories').append($level);
            $level.slideDown(250);

            return $level;
        }).fail(function(ex) {
            Log.error('Error loading subcategories', ex);
        });
    }

    /**
     * Parse the 'q' parameter from the URL.
     *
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
                    var key = decodeURIComponent(parts[0]);
                    var value = decodeURIComponent(parts.slice(1).join(':'));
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
            $('.sc-category-level:not(.sc-removing)').each(function() {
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
            url.search = url.search.replace(/%3A/g, ':');
        } else {
            url.searchParams.delete('q');
        }

        window.history.replaceState({}, '', url);
    }

    /**
     * Recursively restore category buttons from URL params.
     *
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
                    $level.find('.sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
                    $btn.addClass('active').attr('aria-pressed', 'true');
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
     * Create the floating filter toggle button if not present.
     */
    function ensureFloatingFilterToggle() {
        if (!document.getElementById('sc-floating-filter-toggle')) {
            var toggleBtn = document.createElement('button');
            toggleBtn.id = 'sc-floating-filter-toggle';
            toggleBtn.type = 'button';
            toggleBtn.className = 'sc-floating-filter-toggle';
            toggleBtn.title = strings.show_filters;
            toggleBtn.setAttribute('aria-label', strings.show_filters);
            toggleBtn.innerHTML = '<i class="fa fa-filter" aria-hidden="true"></i>';
            document.body.appendChild(toggleBtn);
        }
    }

    /**
     * Apply UI visibility for the selected tab type.
     *
     * @param {string} type
     */
    function applyTabVisibility(type) {
        var $sidebarCol = $('#sc-filter-sidebar-col');
        var $resultsCol = $('#sc-results-col');

        $('#sc-course-filters').show();
        $('#sc-teacher-filters').hide();

        if (type === 'course') {
            $('.sc-filter-item-teacher').show();
            $('#sc-category-navigation').show();
            $('#sc-extended-search-wrap').show();
            $('#sc-hide-enrolled-wrap').show();

            if ($sidebarCol.length) {
                if (sidebarCollapsedByUser) {
                    $sidebarCol.addClass('d-none');
                    $resultsCol.removeClass('col-md-9').addClass('col-md-12');
                    ensureFloatingFilterToggle();
                } else {
                    $sidebarCol.removeClass('d-none');
                    $resultsCol.removeClass('col-md-12').addClass('col-md-9');
                    $('#sc-floating-filter-toggle').remove();
                }
            }
        } else if (type === 'program') {
            $('.sc-filter-item-teacher').hide();
            $('#sc-category-navigation').hide();
            $('#sc-extended-search-wrap').hide();
            $('#sc-hide-enrolled-wrap').show();
            $sidebarCol.addClass('d-none');
            $resultsCol.removeClass('col-md-9').addClass('col-md-12');
            $('#sc-floating-filter-toggle').remove();
        } else {
            $('.sc-filter-item-teacher').hide();
            $('#sc-category-navigation').hide();
            $('#sc-extended-search-wrap').hide();
            $('#sc-hide-enrolled-wrap').hide();
            $sidebarCol.addClass('d-none');
            $resultsCol.removeClass('col-md-9').addClass('col-md-12');
            $('#sc-floating-filter-toggle').remove();
        }
    }

    /**
     * Render skeleton card placeholders while loading page 0.
     */
    function renderSkeletons() {
        var html = '';
        for (var i = 0; i < 6; i++) {
            html += '<div class="col-md-6 col-lg-4 mb-4 sc-skeleton-col">' +
                '<div class="card h-100 sc-skeleton-card border-0 rounded-3 overflow-hidden">' +
                '<div class="sc-skeleton-box sc-skeleton-img"></div>' +
                '<div class="p-3">' +
                '<div class="sc-skeleton-box sc-skeleton-title mb-2"></div>' +
                '<div class="sc-skeleton-box sc-skeleton-title-sm mb-3"></div>' +
                '<div class="sc-skeleton-box sc-skeleton-text mb-2"></div>' +
                '<div class="sc-skeleton-box sc-skeleton-text mb-3"></div>' +
                '<div class="sc-skeleton-box sc-skeleton-btn"></div>' +
                '</div></div></div>';
        }
        $('#sc-results-container').html(html);
    }

    /**
     * Update the results count indicator.
     *
     * @param {number} shown
     * @param {number} total
     */
    function updateResultsCount(shown, total) {
        var text = '';
        if (total === 0) {
            text = (strings.results_count || '{$a} results').replace('{$a}', '0');
        } else if (shown < total) {
            text = (strings.showing_results || 'Showing {$a->shown} of {$a->total}')
                .replace('{$a->shown}', shown)
                .replace('{$a->total}', total);
        } else {
            text = (strings.results_count || '{$a} results').replace('{$a}', total);
        }
        $('#sc-results-count').text(text);
    }

    /**
     * Render active filter chips and Clear All button.
     */
    function renderActiveFilters() {
        var chips = [];
        var searchVal = $('#sc-search-input').length ? $('#sc-search-input').val().trim() : '';
        if (searchVal !== '') {
            chips.push({
                kind: 'search',
                label: searchVal
            });
        }

        if (currentType === 'course') {
            if ($('#sc-extended-search').is(':checked')) {
                chips.push({
                    kind: 'extendedsearch',
                    label: $('#sc-extended-search-wrap label').text().trim()
                });
            }
            if ($('#sc-teacher-select').length && parseInt($('#sc-teacher-select').val(), 10) > 0) {
                chips.push({
                    kind: 'teacher',
                    label: $('#sc-teacher-select option:selected').text().trim()
                });
            }

            var $featBtn = $('.sc-category-level-0 .sc-cat-btn[data-id="featured"]');
            if ($featBtn.hasClass('active')) {
                chips.push({
                    kind: 'category',
                    label: $featBtn.data('name') || 'Featured'
                });
            } else {
                var deepestId = getDeepestCategoryId();
                if (deepestId > 0) {
                    var $deepBtn = $('.sc-category-level:not(.sc-removing) .sc-cat-btn.active[data-id="' + deepestId + '"]').last();
                    if ($deepBtn.length) {
                        chips.push({
                            kind: 'category',
                            label: $deepBtn.data('name')
                        });
                    }
                }
            }

            $('.sc-cf-checkbox:checked').each(function() {
                var field = $(this).data('field');
                var val = $(this).val();
                var labelText = $('label[for="' + $(this).attr('id') + '"]').text().trim() || val;
                chips.push({
                    kind: 'cf',
                    field: field,
                    value: val,
                    label: labelText
                });
            });
        }

        if (currentType !== 'teacher' && $('#sc-hide-enrolled').length && $('#sc-hide-enrolled').is(':checked')) {
            chips.push({
                kind: 'hideenrolled',
                label: $('#sc-hide-enrolled-wrap label').text().trim()
            });
        }

        var $container = $('#sc-active-filters');
        if (chips.length === 0) {
            $container.addClass('d-none').empty();
            return;
        }

        var html = '';
        chips.forEach(function(chip) {
            var removeAria = (strings.remove_filter || 'Remove filter: {$a}').replace('{$a}', chip.label);
            html += '<button type="button" class="btn btn-sm sc-filter-chip" ' +
                'data-kind="' + escapeHtml(chip.kind) + '" ' +
                (chip.field ? 'data-field="' + escapeHtml(chip.field) + '" ' : '') +
                (chip.value !== undefined ? 'data-value="' + escapeHtml(chip.value) + '" ' : '') +
                'aria-label="' + escapeHtml(removeAria) + '">' +
                '<span>' + escapeHtml(chip.label) + '</span>' +
                '<i class="fa fa-times ms-1" aria-hidden="true"></i>' +
                '</button>';
        });
        html += '<button type="button" id="sc-clear-filters-btn" class="btn btn-sm btn-link sc-clear-filters-btn p-0 ms-1">' +
            escapeHtml(strings.clear_filters) + '</button>';

        $container.removeClass('d-none').html(html);
    }

    /**
     * Reset all active filters to default state and reload.
     */
    function resetAllFilters() {
        $('#sc-search-input').val('');
        $('#sc-extended-search').prop('checked', false);
        $('#sc-hide-enrolled').prop('checked', false);
        if ($('#sc-teacher-select').length) {
            $('#sc-teacher-select').val('0');
        }
        if ($('#sc-sort-select').length) {
            $('#sc-sort-select').val('newest');
        }
        $('.sc-cf-checkbox').prop('checked', false);

        subcatRequestSeq++;
        removeDeeper(0);
        var $allBtn = $('.sc-category-level-0 .sc-cat-btn[data-id="0"]');
        var $firstBtn = $('.sc-category-level-0 .sc-cat-btn').first();
        $('.sc-category-level-0 .sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
        if ($allBtn.length) {
            $allBtn.addClass('active').attr('aria-pressed', 'true');
        } else if ($firstBtn.length) {
            $firstBtn.addClass('active').attr('aria-pressed', 'true');
        }
        loadData(false);
    }

    /**
     * Load course/program/teacher data for the current filter state.
     *
     * @param {boolean} [append=false] Whether to append the next page.
     */
    function loadData(append) {
        append = Boolean(append);
        if (!append) {
            currentPage = 0;
            loadedCount = 0;
            updateUrlParams();
            renderActiveFilters();
            renderSkeletons();
            $('#sc-pagination-container').empty();
        }

        var reqSeq = ++dataRequestSeq;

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
                lang: getCurrentLang(),
                page: currentPage,
                perpage: PER_PAGE
            }
        };

        Ajax.call([request], true, isLoggedIn)[0].done(function(response) {
            if (reqSeq !== dataRequestSeq) {
                return;
            }

            var templateName = 'local_smartcatalog/course_card';
            if (currentType === 'program') {
                templateName = 'local_smartcatalog/program_card';
            } else if (currentType === 'teacher') {
                templateName = 'local_smartcatalog/teacher_card';
            }

            var items = (response && response.items) ? response.items : [];
            totalCount = (response && response.totalcount !== undefined) ? parseInt(response.totalcount, 10) : items.length;
            var hasMore = Boolean(response && response.hasmore);

            if (!append && items.length === 0) {
                updateResultsCount(0, 0);
                $('#sc-pagination-container').empty();
                $('#sc-results-container').html(
                    '<div class="col-12 text-center py-5">' +
                    '<div class="text-muted">' +
                    '<i class="fa fa-search fa-3x mb-3" aria-hidden="true"></i>' +
                    '<h5>' + escapeHtml(strings.no_results) + '</h5>' +
                    '<p>' + escapeHtml(strings.try_adjusting) + '</p>' +
                    '</div></div>'
                );
                return;
            }

            var templateData = {
                config: Config,
                items: items
            };

            Templates.render(templateName, templateData).done(function(html) {
                if (reqSeq !== dataRequestSeq) {
                    return;
                }
                if (append) {
                    $('#sc-results-container').append(html);
                } else {
                    $('#sc-results-container').html(html);
                }
                loadedCount += items.length;
                updateResultsCount(loadedCount, totalCount);

                if (hasMore) {
                    $('#sc-pagination-container').html(
                        '<button type="button" id="sc-load-more-btn" ' +
                        'class="btn btn-outline-primary rounded-pill px-4 sc-load-more-btn">' +
                        escapeHtml(strings.load_more) + '</button>'
                    );
                } else {
                    $('#sc-pagination-container').empty();
                }
            }).fail(function(ex) {
                Log.error('Error rendering catalog template', ex);
            });
        }).fail(function(ex) {
            if (reqSeq !== dataRequestSeq) {
                return;
            }
            Log.error('Error loading catalog data', ex);
            $('#sc-pagination-container').empty();
            $('#sc-results-container').html(
                '<div class="alert alert-danger w-100 text-center">' +
                '<i class="fa fa-exclamation-triangle" aria-hidden="true"></i> ' +
                escapeHtml(strings.error_loading_data) + '</div>'
            );
        });
    }

    /**
     * Initialize the catalog application.
     */
    var init = function() {
        isLoggedIn = Boolean($('#smartcatalog-app').data('loggedin'));

        loadStrings().then(function() {
            // Default to the first available tab if the Course tab is disabled in settings.
            if ($('.sc-tab-btn').length && !$('.sc-tab-btn[data-type="course"]').length) {
                var $firstTab = $('.sc-tab-btn').first();
                currentType = $firstTab.data('type');
                $('.sc-tab-btn').removeClass('btn-primary active')
                    .addClass('btn-outline-primary').attr('aria-selected', 'false');
                $firstTab.removeClass('btn-outline-primary text-muted')
                    .addClass('btn-primary active').attr('aria-selected', 'true');
                applyTabVisibility(currentType);
            }

            $('.sc-tab-btn').on('click', function() {
                $('.sc-tab-btn').removeClass('btn-primary active').addClass('btn-outline-primary').attr('aria-selected', 'false');
                $(this).removeClass('btn-outline-primary text-muted').addClass('btn-primary active').attr('aria-selected', 'true');

                currentType = $(this).data('type');
                applyTabVisibility(currentType);
                loadData(false);
            });

            $(document).on('click', '#sc-category-navigation .sc-cat-btn', function(e) {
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

                $level.find('.sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
                $btn.addClass('active').attr('aria-pressed', 'true');
                removeDeeper(depth);

                if (depth === 0) {
                    if (!isFeatured && catId > 0) {
                        loadSubcategories(catId, catName, 1);
                    } else {
                        subcatRequestSeq++;
                    }
                } else if (!isAll && catId > 0) {
                    loadSubcategories(catId, catName, depth + 1);
                } else {
                    subcatRequestSeq++;
                }

                if (currentType === 'course') {
                    loadData(false);
                }
            });

            var searchDebounce;
            $('#sc-search-input').on('input', function() {
                clearTimeout(searchDebounce);
                searchDebounce = setTimeout(function() {
                    loadData(false);
                }, 300);
            });

            $('#sc-teacher-select, #sc-sort-select, #sc-hide-enrolled, #sc-extended-search').on('change', function() {
                loadData(false);
            });

            $(document).on('change', '.sc-cf-checkbox', function() {
                loadData(false);
            });

            $(document).on('click', '#sc-load-more-btn', function() {
                var $btn = $(this);
                $btn.prop('disabled', true).text(strings.loading_more || 'Loading...');
                currentPage += 1;
                loadData(true);
            });

            $(document).on('click', '.sc-filter-chip', function() {
                var kind = $(this).data('kind');
                if (kind === 'search') {
                    $('#sc-search-input').val('');
                } else if (kind === 'extendedsearch') {
                    $('#sc-extended-search').prop('checked', false);
                } else if (kind === 'hideenrolled') {
                    $('#sc-hide-enrolled').prop('checked', false);
                } else if (kind === 'teacher') {
                    $('#sc-teacher-select').val('0');
                } else if (kind === 'cf') {
                    var field = $(this).data('field');
                    var val = String($(this).data('value'));
                    $('.sc-cf-checkbox').filter(function() {
                        return $(this).data('field') === field && String($(this).val()) === val;
                    }).prop('checked', false);
                } else if (kind === 'category') {
                    subcatRequestSeq++;
                    removeDeeper(0);
                    var $allBtn = $('.sc-category-level-0 .sc-cat-btn[data-id="0"]');
                    $('.sc-category-level-0 .sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
                    if ($allBtn.length) {
                        $allBtn.addClass('active').attr('aria-pressed', 'true');
                    }
                }
                loadData(false);
            });

            $(document).on('click', '#sc-clear-filters-btn', function() {
                resetAllFilters();
            });

            var params = parseUrlParams();
            var allowedTypes = ['course', 'program', 'teacher'];

            if (params.type && allowedTypes.indexOf(params.type) !== -1) {
                var $targetTab = $('.sc-tab-btn[data-type="' + params.type + '"]');
                if ($targetTab.length) {
                    currentType = params.type;
                    $('.sc-tab-btn').removeClass('btn-primary active')
                        .addClass('btn-outline-primary text-muted').attr('aria-selected', 'false');
                    $targetTab.removeClass('btn-outline-primary text-muted')
                        .addClass('btn-primary active').attr('aria-selected', 'true');
                    applyTabVisibility(currentType);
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
                if (key.indexOf('cf_') === 0) {
                    var fieldName = key.substring(3);
                    var values = Array.isArray(params[key]) ? params[key] : [params[key]];
                    $('.sc-cf-checkbox').filter(function() {
                        return $(this).data('field') === fieldName &&
                            values.indexOf(String($(this).val())) !== -1;
                    }).prop('checked', true);
                }
            });

            var initialDisplay = $('#smartcatalog-app').data('initial-display') || 'featured';
            var $featBtn = $('.sc-category-level-0 .sc-cat-btn[data-id="featured"]');
            var $allBtn = $('.sc-category-level-0 .sc-cat-btn[data-id="0"]');

            if (params.featured === '1') {
                if ($featBtn.length) {
                    $('.sc-category-level-0 .sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
                    $featBtn.addClass('active').attr('aria-pressed', 'true');
                }
            } else if (!params.category0) {
                if (initialDisplay === 'featured') {
                    if ($featBtn.length) {
                        $('.sc-category-level-0 .sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
                        $featBtn.addClass('active').attr('aria-pressed', 'true');
                    } else if ($allBtn.length) {
                        $('.sc-category-level-0 .sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
                        $allBtn.addClass('active').attr('aria-pressed', 'true');
                    }
                } else if ($allBtn.length) {
                    $('.sc-category-level-0 .sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
                    $allBtn.addClass('active').attr('aria-pressed', 'true');
                } else {
                    var $firstCat = $('.sc-category-level-0 .sc-cat-btn:not([data-id="featured"])').first();
                    if ($firstCat.length) {
                        $('.sc-category-level-0 .sc-cat-btn').removeClass('active').attr('aria-pressed', 'false');
                        $firstCat.addClass('active').attr('aria-pressed', 'true');
                        var firstId = parseInt($firstCat.data('id'), 10);
                        if (firstId > 0) {
                            loadSubcategories(firstId, $firstCat.data('name'), 1);
                        }
                    }
                }
            }

            restoreCategoryPath(params, 0).always(function() {
                loadData(false);
            });

            $(document).on('mouseenter', '.sc-course-card-wrapper', function() {
                var wrapper = $(this);
                var popup = wrapper.find('.sc-hover-popup');
                if (popup.length === 0) {
                    return;
                }

                popup.removeClass('sc-popup-flip sc-popup-left');
                var rect = popup[0].getBoundingClientRect();
                var windowWidth = $(window).width();
                if ((rect.right + 10) > windowWidth || (rect.left - 10) < 0) {
                    popup.addClass('sc-popup-flip sc-popup-left');
                }
            });

            // Filter sidebar toggle logic using capture to work reliably across Moodle 4.x/5.x themes.
            document.addEventListener('click', function(e) {
                var closeBtn = e.target.closest('#sc-close-filters-btn');
                var floatBtn = e.target.closest('#sc-floating-filter-toggle');
                var sidebarCol = document.getElementById('sc-filter-sidebar-col');
                var resultsCol = document.getElementById('sc-results-col');

                if (closeBtn) {
                    e.preventDefault();
                    e.stopPropagation();
                    sidebarCollapsedByUser = true;
                    if (sidebarCol) {
                        sidebarCol.classList.add('d-none');
                    }
                    if (resultsCol) {
                        resultsCol.classList.remove('col-md-9');
                        resultsCol.classList.add('col-md-12');
                    }
                    ensureFloatingFilterToggle();
                } else if (floatBtn) {
                    e.preventDefault();
                    e.stopPropagation();
                    sidebarCollapsedByUser = false;
                    if (sidebarCol) {
                        sidebarCol.classList.remove('d-none');
                    }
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
