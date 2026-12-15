(function($) {
    'use strict';

    var isSuperUser = (typeof owc_oat_ajax !== 'undefined' && owc_oat_ajax.isSuperUser === '1');

    function i18n(key, fallback) {
        return (typeof owc_oat_ajax !== 'undefined' && owc_oat_ajax.i18n && owc_oat_ajax.i18n[key]) || fallback;
    }

    /**
     * Initialize a single rule_picker field.
     *
     * Uses class-based selectors to match the HTML rendered by fields.php:
     *   .oat-rule-search      → autocomplete text input
     *   .oat-rule-selected    → container for selected-rule tags
     *   input[type="hidden"]  → stores JSON array of rule IDs (and free-text entries for super users)
     *
     * A rule may be picked more than once (several merits under one rule, each its own line). Each linked rule has a
     * short "which one" box; the boxes are kept in a second hidden input named after the first plus "_details", a JSON
     * array in the same order as the rules ("" where none). A rule picked more than once needs every box filled.
     */
    function initPicker($wrap) {
        var $search   = $wrap.find('.oat-rule-search');
        var $selected = $wrap.find('.oat-rule-selected');
        var $hidden   = $wrap.find('input[type="hidden"]').not('.oat-rule-details').first();
        var $details  = $wrap.find('input.oat-rule-details');
        var lineDetails = String($wrap.attr('data-line-details') || '') === '1';
        var selectedRules = [];

        if (lineDetails && !$details.length && $hidden.attr('name')) {
            $details = $('<input type="hidden" class="oat-rule-details" />').attr('name', $hidden.attr('name') + '_details').val('[]');
            $hidden.after($details);
        }

        // Load any pre-selected rule IDs from hidden input.
        var initial = [];
        var initialDetails = [];
        try { initial = JSON.parse($hidden.val() || '[]'); } catch (e) { initial = []; }
        try { initialDetails = JSON.parse($details.val() || '[]'); } catch (e) { initialDetails = []; }
        if (!$.isArray(initial)) { initial = []; }
        if (!$.isArray(initialDetails)) { initialDetails = []; }
        if (initial.length > 0) {
            initial.forEach(function(item, idx) {
                if (item && typeof item === 'object' && item.text) {
                    // Free-text rule entry.
                    selectedRules.push({ id: null, label: item.text, freeText: true, detail: '' });
                } else {
                    selectedRules.push({ id: parseInt(item, 10), label: i18n('rulePrefix', 'Rule #') + item, freeText: false, detail: typeof initialDetails[idx] === 'string' ? initialDetails[idx] : '' });
                }
            });
            renderSelectedRules();
        }

        // Update placeholder for super users.
        if (isSuperUser) {
            $search.attr('placeholder', i18n('searchRules', 'Search rules or type free text, then press Enter...'));
        }

        $search.autocomplete({
            source: function(request, response) {
                $.getJSON(owc_oat_ajax.url, {
                    action: 'owc_oat_search_rules',
                    nonce: owc_oat_ajax.nonce,
                    term: request.term
                }, function(data) {
                    // Super users get a "Use as free text" option at the end.
                    if (isSuperUser && request.term.length >= 2) {
                        data.push({
                            id: null,
                            label: i18n('addPrefix', 'Add: ') + request.term,
                            value: request.term,
                            freeText: true
                        });
                    }
                    response(data);
                });
            },
            minLength: 2,
            select: function(event, ui) {
                event.preventDefault();
                addRule(ui.item);
                $(this).val('');
            }
        });

        // Super users: Enter key adds free-text if no autocomplete selection.
        if (isSuperUser) {
            $search.on('keydown', function(e) {
                if (e.keyCode === 13) { // Enter
                    var val = $.trim($(this).val());
                    // Only add free text if autocomplete menu is not active.
                    if (val.length >= 2 && !$search.autocomplete('widget').is(':visible')) {
                        e.preventDefault();
                        addRule({ id: null, label: val, freeText: true });
                        $(this).val('');
                    }
                }
            });
        }

        function addRule(rule) {
            var label = rule.freeText ? (rule.value || rule.label) : rule.label;
            var again = false;
            for (var i = 0; i < selectedRules.length; i++) {
                // The same free text twice would be two identical lines.
                if (rule.freeText && selectedRules[i].freeText && selectedRules[i].label === label) {
                    return;
                }
                if (!rule.freeText && rule.id && selectedRules[i].id === rule.id) {
                    // Only the R&U rules take a rule twice (each line says which one); elsewhere a rule is held once.
                    if (!lineDetails) { return; }
                    again = true;
                }
            }
            selectedRules.push({
                id: rule.freeText ? null : (rule.id || null),
                label: label,
                freeText: !!rule.freeText,
                detail: ''
            });
            renderSelectedRules();
            if (again) {
                $selected.find('.oat-rule-detail').last().trigger('focus');
            }
        }

        function removeRule(index) {
            selectedRules.splice(index, 1);
            renderSelectedRules();
        }

        // How many times each linked rule is picked.
        function counts() {
            var c = {};
            selectedRules.forEach(function(r) {
                if (!r.freeText && r.id) { c[r.id] = (c[r.id] || 0) + 1; }
            });
            return c;
        }

        // A rule picked more than once needs every one of its boxes filled, so the lines can be told apart.
        function markNeeded() {
            var c = counts();
            $selected.find('.oat-rule-tag').each(function() {
                var idx  = parseInt($(this).attr('data-idx'), 10);
                var rule = selectedRules[idx];
                var $box = $(this).find('.oat-rule-detail');
                if (!rule || !$box.length) { return; }
                var needed = c[rule.id] > 1;
                $box.prop('required', needed)
                    .attr('placeholder', needed ? i18n('ruleDetailNeeded', 'Picked more than once: say which one') : i18n('ruleDetail', 'Which one? (optional)'));
                $(this).toggleClass('oat-rule-repeat', needed);
            });
        }

        // Writes both hidden values: numeric IDs for linked rules, {text: "..."} for free text; then the boxes, same order.
        function writeHidden() {
            var values = selectedRules.map(function(r) {
                return r.freeText ? { text: r.label } : r.id;
            });
            var details = selectedRules.map(function(r) {
                return r.freeText ? '' : $.trim(r.detail || '');
            });
            $hidden.val(JSON.stringify(values)).trigger('change');
            if ($details.length) { $details.val(JSON.stringify(details)); }
        }

        function renderSelectedRules() {
            $selected.empty();

            selectedRules.forEach(function(rule, idx) {
                var $tag = $('<span class="oat-rule-tag"></span>')
                    .attr('data-idx', idx)
                    .text(rule.label + ' ');

                if (rule.freeText) {
                    $tag.addClass('oat-rule-freetext');
                } else if (lineDetails) {
                    var $box = $('<input type="text" class="oat-rule-detail" maxlength="150" />')
                        .val(rule.detail || '')
                        .on('input', function() {
                            selectedRules[idx].detail = $(this).val();
                            writeHidden();
                        })
                        .on('keydown', function(e) {
                            // Enter in the box must not submit the form.
                            if (e.keyCode === 13) { e.preventDefault(); }
                        });
                    $tag.append($box).append(' ');
                }

                var $remove = $('<span class="oat-remove-rule">&times;</span>')
                    .on('click', function() { removeRule(idx); });

                $tag.append($remove);
                $selected.append($tag);
            });

            markNeeded();
            writeHidden();
            $(document).trigger('oat-rules-changed');
        }

        $wrap.data('rulePicker', {
            getSelected: function() { return selectedRules; },
            addRule: addRule,
            removeRule: removeRule
        });
    }

    // Initialize on page load.
    $(function() {
        $('.oat-rule-picker-wrap').each(function() {
            initPicker($(this));
        });
    });

    // A block added to the form (R&U: another character) brings its own rule picker.
    $(document).on('oat-block-added', function(e, $block) {
        $block.find('.oat-rule-picker-wrap').each(function() {
            if (!$(this).data('rulePicker')) {
                initPicker($(this));
            }
        });
    });

    // Initialize pickers loaded via AJAX (dynamic domain forms).
    $(document).on('oat-fields-loaded', function() {
        $('.oat-rule-picker-wrap').each(function() {
            if (!$(this).data('rulePicker')) {
                initPicker($(this));
            }
        });
    });

})(jQuery);
