(function ($) {
    'use strict';

    // BOM fixed at source (6 PHP files cleaned). Keep safety wrapper just in case.
    var _origAjax = $.ajax;
    $.ajax = function () {
        var args = Array.prototype.slice.call(arguments);
        var opts = typeof args[0] === 'object' ? args[0] : (args[1] || {});
        var origSuccess = opts.success;
        if (origSuccess) {
            opts.success = function (data, textStatus, jqXHR) {
                if (typeof data === 'string') {
                    while (data.length > 0 && data.charCodeAt(0) === 0xFEFF) {
                        data = data.substring(1);
                    }
                    try { data = JSON.parse(data); } catch (e) {}
                }
                origSuccess.call(this, data, textStatus, jqXHR);
            };
            if (typeof args[0] === 'object') args[0] = opts;
            else if (args[1]) args[1] = opts;
        }
        return _origAjax.apply(this, args);
    };

    var AICC = {
        currentProviderType: '',
        editingId: '',
        providers: [],
        providerTypes: [],
        defaultInstanceId: '',

        init: function () {
            var self = this;

            if (typeof window.aiccProviderData !== 'undefined') {
                self.providerTypes = window.aiccProviderData.provider_types || [];
                self.providers = window.aiccProviderData.instances || [];
                self.defaultInstanceId = window.aiccProviderData.default_instance || '';
            }

            self.initChat();
            self.initProviderApp();
            self.initGenerator();
            self.initDashboard();
        },

        /* ============================================================
           CHAT
           ============================================================ */
        initChat: function () {
            var $container = $('#aicc-chat-container');
            if (!$container.length) return;

            var $messages = $container.find('.aicc-chat-messages');
            var $input = $container.find('.aicc-chat-textarea');
            var $send = $container.find('.aicc-chat-send');
            var $clear = $container.find('.aicc-chat-clear');
            var $instanceSelect = $container.find('.aicc-chat-instance');
            var $modelSelect = $container.find('.aicc-chat-model');
            var history = [];

            function addMessage(role, content) {
                var $msg = $('<div>').addClass('aicc-chat-message ' + role).text(content);
                $messages.append($msg);
                $messages.scrollTop($messages[0].scrollHeight);
                history.push({ role: role, content: content });
            }

            function addSystemMessage(text) {
                var $msg = $('<div>').addClass('aicc-chat-message system').text(text);
                $messages.append($msg);
                $messages.scrollTop($messages[0].scrollHeight);
            }

            function showTyping() {
                var $typing = $('<div>').addClass('aicc-chat-message assistant aicc-typing-indicator').attr('id', 'aicc-typing');
                $typing.append('<span></span><span></span><span></span>');
                $messages.append($typing);
                $messages.scrollTop($messages[0].scrollHeight);
            }

            function hideTyping() {
                $('#aicc-typing').remove();
            }

            function sendMessage() {
                var message = $input.val().trim();
                if (!message) return;

                $input.val('');
                addMessage('user', message);
                showTyping();

                var instanceId = $instanceSelect.val() || '';
                var model = $modelSelect.val() || '';

                $.ajax({
                    url: aicc_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'aicc_chat',
                        nonce: aicc_ajax.nonce,
                        message: message,
                        history: JSON.stringify(history),
                        instance_id: instanceId,
                        model: model,
                        stream: false
                    },
                    success: function (res) {
                        hideTyping();
                        if (res.success) {
                            addMessage('assistant', res.data.response);
                        } else {
                            addSystemMessage(res.data.message || 'Error communicating with AI.');
                        }
                    },
                    error: function () {
                        hideTyping();
                        addSystemMessage('Network error. Please try again.');
                    }
                });
            }

            $send.on('click', sendMessage);
            $input.on('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });

            $clear.on('click', function () {
                $messages.empty();
                history = [];
                addSystemMessage('Conversation cleared.');
            });

            $instanceSelect.on('change', function () {
                var val = $(this).val();
                $modelSelect.empty().append('<option value="">Default model</option>');
                if (val) {
                    var instances = $(this).data('instances') || {};
                    var instance = instances[val];
                    if (instance && instance.models) {
                        $.each(instance.models, function (key, label) {
                            $modelSelect.append('<option value="' + key + '">' + label + '</option>');
                        });
                    }
                }
            });

            addSystemMessage('How can I help you today?');
        },

        /* ============================================================
           PROVIDER APP (Cards + Slide-out + Drag & Drop)
           ============================================================ */
        initProviderApp: function () {
            var $list = $('#aicc-provider-list');
            if (!$list.length) return;

            this.renderProviderCards();
            this.bindSlideOutEvents();
            this.bindCardEvents();
            this.bindDeleteModal();
        },

        renderProviderCards: function () {
            var $list = $('#aicc-provider-list');
            $list.empty();

            if (this.providers.length === 0) {
                $list.append(
                    '<div class="aicc-empty-state">' +
                        '<span class="dashicons dashicons-cloud"></span>' +
                        '<p>' + aiccNoProviders + '</p>' +
                        '<button type="button" class="aicc-button aicc-button-primary aicc-add-provider-btn">' +
                            '<span class="dashicons dashicons-plus-alt2"></span> ' + aiccAddFirst + '</button>' +
                    '</div>'
                );
                var selfRender = this;
        $list.find('.aicc-add-provider-btn').on('click', function () {
            selfRender.openSlideOut();
        });
                return;
            }

            var self = this;
            var $cards = $('<div>').addClass('aicc-cards-container').attr('id', 'aicc-cards-container');

            $.each(this.providers, function (i, p) {
                var capBadges = '';
                if (p.capabilities) {
                    if (p.capabilities.streaming) capBadges += '<span class="aicc-cap-badge" title="Streaming">⚡</span>';
                    if (p.capabilities.json_mode) capBadges += '<span class="aicc-cap-badge" title="JSON Mode">📋</span>';
                    if (p.capabilities.custom_endpoint) capBadges += '<span class="aicc-cap-badge" title="Custom Endpoint">🔌</span>';
                }

                var defaultStar = p.is_default
                    ? '<span class="aicc-default-star active" data-id="' + p.id + '" title="Default provider">★</span>'
                    : '<span class="aicc-default-star" data-id="' + p.id + '" title="Set as default">☆</span>';

                var enabledToggle =
                    '<label class="aicc-toggle">' +
                        '<input type="checkbox" class="aicc-toggle-input" data-id="' + p.id + '" ' + (p.enabled ? 'checked' : '') + '>' +
                        '<span class="aicc-toggle-slider"></span>' +
                    '</label>';

                var $card = $('<div>').addClass('aicc-provider-card' + (p.enabled ? '' : ' aicc-disabled'));
                $card.attr('data-id', p.id);

                var modelInfo = p.default_model ? '<span class="aicc-model-name">' + p.default_model + '</span>' : '<span class="aicc-model-name aicc-text-light">No model set</span>';

                $card.append(
                    '<div class="aicc-card-drag-handle" title="Drag to reorder">⠿</div>' +
                    '<div class="aicc-card-body">' +
                        '<div class="aicc-card-top">' +
                            '<div class="aicc-card-label-area">' +
                                defaultStar +
                                '<span class="aicc-card-label">' + $('<span>').text(p.label).html() + '</span>' +
                                '<span class="aicc-card-type">' + $('<span>').text(p.type_name).html() + '</span>' +
                            '</div>' +
                            '<div class="aicc-card-toggle">' + enabledToggle + '</div>' +
                        '</div>' +
                        '<div class="aicc-card-meta">' +
                            '<div class="aicc-card-model">' +
                                '<span class="aicc-meta-label">Model:</span> ' + modelInfo +
                            '</div>' +
                            '<div class="aicc-card-capabilities">' + capBadges + '</div>' +
                        '</div>' +
                        '<div class="aicc-card-actions">' +
                            '<button type="button" class="aicc-button aicc-card-edit" data-id="' + p.id + '">' +
                                '<span class="dashicons dashicons-edit"></span> Edit</button>' +
                            '<button type="button" class="aicc-button aicc-card-test" data-id="' + p.id + '">' +
                                '<span class="dashicons dashicons-plug-checked"></span> Test</button>' +
                            '<button type="button" class="aicc-button aicc-button-danger aicc-card-delete" data-id="' + p.id + '">' +
                                '<span class="dashicons dashicons-trash"></span> Delete</button>' +
                        '</div>' +
                        '<div class="aicc-card-test-result" id="aicc-test-result-' + p.id + '"></div>' +
                    '</div>'
                );

                $cards.append($card);
            });

            $list.append($cards);
            this.initDragDrop();
            this.bindCardEvents();
        },

        initDragDrop: function () {
            var $container = $('#aicc-cards-container');
            if (!$container.length) return;

            $container.sortable({
                handle: '.aicc-card-drag-handle',
                axis: 'y',
                placeholder: 'aicc-provider-card aicc-card-placeholder',
                forcePlaceholderSize: true,
                tolerance: 'pointer',
                cursor: 'grabbing',
                containment: $container,
                update: function () {
                    AICC.saveOrder();
                }
            });
        },

        saveOrder: function () {
            var $cards = $('#aicc-cards-container').children('.aicc-provider-card');
            var order = [];
            $cards.each(function () {
                order.push($(this).data('id'));
            });

            $.ajax({
                url: aicc_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'aicc_save_provider_order',
                    nonce: aicc_ajax.nonce,
                    order: order
                },
                success: function (res) {
                    if (res.success) {
                        AICC.reorderProviderList(order);
                    }
                }
            });
        },

        reorderProviderList: function (order) {
            var reordered = [];
            $.each(order, function (i, id) {
                $.each(AICC.providers, function (j, p) {
                    if (p.id === id) reordered.push(p);
                });
            });
            $.each(AICC.providers, function (j, p) {
                if ($.inArray(p.id, order) === -1) reordered.push(p);
            });
            AICC.providers = reordered;
        },

        bindCardEvents: function () {
            var self = this;

            // Edit
            $(document).on('click', '.aicc-card-edit', function () {
                var id = $(this).data('id');
                self.openSlideOut(id);
            });

            // Test
            $(document).on('click', '.aicc-card-test', function () {
                var id = $(this).data('id');
                var $result = $('#aicc-test-result-' + id);
                var $btn = $(this);
                $btn.prop('disabled', true);
                $result.removeClass('success error').html('<span class="aicc-spinner"></span> Testing...');

            $.ajax({
                url: aicc_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'aicc_test_connection',
                    nonce: aicc_ajax.nonce,
                    instance_id: id
                },
                success: function (res) {
                    $btn.prop('disabled', false);
                    if (res.success) {
                        $result.addClass('success').html('✅ ' + res.data.message);
                    } else {
                        $result.addClass('error').html('❌ ' + (res.data.message || 'Connection failed'));
                    }
                },
                error: function () {
                    $btn.prop('disabled', false);
                    $result.addClass('error').html('❌ Network error');
                }
            });
            });

            // Delete
            $(document).on('click', '.aicc-card-delete', function () {
                var id = $(this).data('id');
                self.pendingDeleteId = id;
                $('#aicc-delete-modal').removeClass('aicc-hidden');
            });

            // Toggle enabled (persistent save via quick AJAX)
            $(document).on('change', '.aicc-toggle-input', function () {
                var id = $(this).data('id');
                var enabled = $(this).is(':checked');
                var $card = $(this).closest('.aicc-provider-card');
                $card.toggleClass('aicc-disabled', !enabled);

                var provider = AICC.getProviderById(id);
                if (provider) {
                    provider.enabled = enabled;
                }

                if (id) {
                    $.ajax({
                        url: aicc_ajax.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'aicc_toggle_provider',
                            nonce: aicc_ajax.nonce,
                            instance_id: id,
                            enabled: enabled ? '1' : '0'
                        }
                    });
                }
            });

            // Default star
            $(document).on('click', '.aicc-default-star', function () {
                var id = $(this).data('id');
                $('.aicc-default-star').removeClass('active').text('☆');
                $(this).addClass('active').text('★');

                $.ajax({
                    url: aicc_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'aicc_save_provider',
                        nonce: aicc_ajax.nonce,
                        instance_id: id,
                        type: '',
                        label: '',
                        api_key: '********',
                        endpoint: '',
                        default_model: '',
                        enabled: true,
                        _set_default: '1'
                    },
                    success: function () {
                        AICC.defaultInstanceId = id;
                        showNotice('Default provider updated.', 'success');
                    }
                });
            });
        },

        getProviderById: function (id) {
            for (var i = 0; i < this.providers.length; i++) {
                if (this.providers[i].id === id) return this.providers[i];
            }
            return null;
        },

        /* ============================================================
           SLIDE-OUT PANEL (Add / Edit form)
           ============================================================ */
        bindSlideOutEvents: function () {
            var self = this;

            $('#aicc-add-provider-btn').on('click', function () {
                self.openSlideOut();
            });

            $(document).on('click', '#aicc-slideout-overlay', function () {
                self.closeSlideOut();
            });

            $(document).on('click', '#aicc-slideout-close, #aicc-slideout-cancel', function () {
                self.closeSlideOut();
            });

            // Provider type change → load models + show endpoint if custom
            $(document).on('change', '#aicc-provider-type', function () {
                var type = $(this).val();
                var $endpointGroup = $('.aicc-endpoint-group');
                var $modelSelect = $('#aicc-default-model');

                $modelSelect.empty().append('<option value="">' + aiccLoading + '</option>');

                if (type) {
                    var $option = $(this).find('option:selected');
                    var caps = $option.data('capabilities');
                    if (caps && caps.custom_endpoint) {
                        $endpointGroup.removeClass('aicc-hidden');
                    } else {
                        $endpointGroup.addClass('aicc-hidden');
                    }
                    self.loadModels(type);
                } else {
                    $modelSelect.empty().append('<option value="">' + aiccSelectType + '</option>');
                    $endpointGroup.addClass('aicc-hidden');
                }
            });

            // Toggle password visibility
            $(document).on('click', '#aicc-toggle-pw', function () {
                var $input = $('#aicc-provider-key');
                var type = $input.attr('type') === 'password' ? 'text' : 'password';
                $input.attr('type', type);
                $(this).find('.dashicons').toggleClass('dashicons-visibility dashicons-hidden');
            });

            // Test connection from form
            $(document).on('click', '#aicc-test-connection-btn', function () {
                self.testConnectionFromForm();
            });

            // Refresh models
            $(document).on('click', '#aicc-refresh-models', function () {
                var type = $('#aicc-provider-type').val();
                if (type) {
                    $('#aicc-default-model').empty().append('<option value="">' + aiccLoading + '</option>');
                    self.loadModels(type, true);
                }
            });

            // Save button click
            $(document).on('click', '#aicc-provider-form button[type="submit"]', function (e) {
                e.preventDefault();
                self.saveProvider();
            });

            // Enter key in form fields triggers save
            $(document).on('keydown', '#aicc-provider-form input, #aicc-provider-form select', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    self.saveProvider();
                }
            });
        },

        openSlideOut: function (editId) {
            this.editingId = editId || '';
            var $slideout = $('#aicc-slideout');
            var $form = $('#aicc-provider-form');
            var $title = $('#aicc-slideout-title');

            $form[0].reset();
            $('#aicc-connection-test-result').addClass('aicc-hidden').removeClass('success error').empty();
            $('.aicc-endpoint-group').addClass('aicc-hidden');
            $('#aicc-default-model').empty().append('<option value="">' + aiccSelectType + '</option>');
            $('#aicc-instance-id').val('');
            $('.aicc-field-error').text('').hide();

            if (editId) {
                $title.text(aiccEditProvider);
                var provider = this.getProviderById(editId);
                if (provider) {
                    $('#aicc-provider-label').val(provider.label);
                    $('#aicc-provider-type').val(provider.type).trigger('change');
                    $('#aicc-provider-key').val('********');
                    $('#aicc-provider-enabled').prop('checked', provider.enabled);
                    $('#aicc-instance-id').val(editId);

                    // Load provider data for model and endpoint
                    var self = this;
                    $.ajax({
                        url: aicc_ajax.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'aicc_get_provider_data',
                            nonce: aicc_ajax.nonce,
                            instance_id: editId
                        },
                        success: function (res) {
                            if (res.success) {
                                if (res.data.endpoint) {
                                    $('#aicc-provider-endpoint').val(res.data.endpoint);
                                }
                                if (res.data.default_model) {
                                    // Wait for models to load then select
                                    self.loadModels(provider.type, false, res.data.default_model);
                                }
                            }
                        }
                    });
                }
            } else {
                $title.text(aiccAddProviderTitle);
            }

            $slideout.removeClass('aicc-hidden');
            setTimeout(function () {
                $slideout.addClass('aicc-open');
            }, 10);

            $('#aicc-provider-label').trigger('focus');
        },

        closeSlideOut: function () {
            var $slideout = $('#aicc-slideout');
            $slideout.removeClass('aicc-open');
            setTimeout(function () {
                $slideout.addClass('aicc-hidden');
            }, 300);
        },

        loadModels: function (type, forceRefresh, selectModel) {
            var self = this;
            var $select = $('#aicc-default-model');

            $.ajax({
                url: aicc_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'aicc_get_models',
                    nonce: aicc_ajax.nonce,
                    type: type,
                    refresh: forceRefresh ? '1' : '0'
                },
                success: function (res) {
                    $select.empty();
                    if (res.success && res.data.models) {
                        $select.append('<option value="">' + aiccSelectModel + '</option>');
                        $.each(res.data.models, function (i, m) {
                            var info = m.name;
                            if (m.context) {
                                info += ' (Context: ' + AICC.formatContext(m.context);
                                if (m.speed) info += ' | Speed: ' + m.speed;
                                if (m.quality) info += ' | Quality: ' + m.quality;
                                info += ')';
                            }
                            var $opt = $('<option>').val(m.id).text(info);
                            if (selectModel && m.id === selectModel) {
                                $opt.prop('selected', true);
                            }
                            $select.append($opt);
                        });
                    } else {
                        $select.append('<option value="">' + aiccNoModels + '</option>');
                    }
                },
                error: function () {
                    $select.empty().append('<option value="">' + aiccLoadError + '</option>');
                }
            });
        },

        formatContext: function (ctx) {
            if (ctx >= 1000000) return (ctx / 1000000).toFixed(0) + 'M';
            if (ctx >= 1000) return (ctx / 1000).toFixed(0) + 'K';
            return ctx.toString();
        },

        testConnectionFromForm: function () {
            var type = $('#aicc-provider-type').val();
            var apiKey = $('#aicc-provider-key').val();
            var endpoint = $('#aicc-provider-endpoint').val();
            var $result = $('#aicc-connection-test-result');
            var $btn = $('#aicc-test-connection-btn');

            if (!type || !apiKey) {
                $result.removeClass('aicc-hidden success error').addClass('error').html('❌ ' + aiccFillRequired).show();
                return;
            }

            $btn.prop('disabled', true);
            $result.removeClass('aicc-hidden success error').html('<span class="aicc-spinner"></span> ' + aiccTesting).show();

            $.ajax({
                url: aicc_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'aicc_test_provider_connection',
                    nonce: aicc_ajax.nonce,
                    type: type,
                    api_key: apiKey,
                    endpoint: endpoint
                },
                success: function (res) {
                    $btn.prop('disabled', false);
                    if (res.success) {
                        $result.addClass('success').html('✅ ' + res.data.message);
                    } else {
                        $result.addClass('error').html('❌ ' + (res.data.message || aiccTestFailed));
                    }
                },
                error: function () {
                    $btn.prop('disabled', false);
                    $result.addClass('error').html('❌ ' + aiccNetworkError);
                }
            });
        },

        saveProvider: function () {
            var self = this;
            var $form = $('#aicc-provider-form');
            var $btn = $form.find('button[type="submit"]');
            var $result = $('#aicc-connection-test-result');

            // Client-side validation
            var valid = true;
            $('.aicc-field-error').text('').hide();

            var label = $('#aicc-provider-label').val().trim();
            if (!label) {
                $('#aicc-label-error').text(aiccRequiredField).show();
                valid = false;
            }

            var type = $('#aicc-provider-type').val();
            if (!type) {
                valid = false;
                showNotice(aiccSelectTypeRequired, 'error');
            }

            var apiKey = $('#aicc-provider-key').val();
            // Allow masked '********' when editing (existing key kept on server)
            if (!apiKey && !self.editingId) {
                $('#aicc-key-error').text(aiccRequiredField).show();
                valid = false;
            }
            if (!apiKey && self.editingId) {
                // User cleared the field while editing - also error
                $('#aicc-key-error').text(aiccRequiredField).show();
                valid = false;
            }

            if (!valid) return;

            $btn.prop('disabled', true).text(aiccSaving);
            $result.removeClass('aicc-hidden success error').html('<span class="aicc-spinner"></span> ' + aiccSaving).show();

            var data = {
                action: 'aicc_save_provider',
                nonce: aicc_ajax.nonce,
                instance_id: $('#aicc-instance-id').val(),
                type: type,
                label: label,
                api_key: apiKey,
                endpoint: $('#aicc-provider-endpoint').val(),
                default_model: $('#aicc-default-model').val(),
                enabled: $('#aicc-provider-enabled').is(':checked') ? '1' : '0'
            };

            $.ajax({
                url: aicc_ajax.ajax_url,
                type: 'POST',
                data: data,
                success: function (res) {
                    $btn.prop('disabled', false).text(aiccSaveButton);
                    if (res.success) {
                        showNotice(res.data.message, 'success');
                        self.closeSlideOut();
                        self.loadProviderList();
                    } else {
                        $result.addClass('error').html('❌ ' + (res.data.message || aiccSaveError)).show();
                    }
                },
                error: function () {
                    $btn.prop('disabled', false).text(aiccSaveButton);
                    $result.addClass('error').html('❌ ' + aiccNetworkError).show();
                }
            });
        },

        loadProviderList: function () {
            $.ajax({
                url: aicc_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'aicc_get_providers',
                    nonce: aicc_ajax.nonce
                },
                success: function (res) {
                    if (!res.success) return;
                    var instances = res.data;

                    // Enrich with capabilities and is_default from existing data
                    var self = AICC;
                    var enriched = [];
                    $.each(instances, function (i, p) {
                        var existing = self.getProviderById(p.id);
                        p.capabilities = existing ? existing.capabilities : {};
                        p.is_default = (p.id === self.defaultInstanceId);
                        enriched.push(p);
                    });
                    self.providers = enriched;
                    self.renderProviderCards();
                }
            });
        },

        /* ============================================================
           DELETE MODAL
           ============================================================ */
        bindDeleteModal: function () {
            var self = this;

            $('#aicc-modal-cancel, #aicc-modal-overlay').on('click', function () {
                $('#aicc-delete-modal').addClass('aicc-hidden');
                self.pendingDeleteId = '';
            });

            $('#aicc-modal-confirm').on('click', function () {
                var id = self.pendingDeleteId;
                if (!id) return;

                $.ajax({
                    url: aicc_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'aicc_delete_provider',
                        nonce: aicc_ajax.nonce,
                        instance_id: id
                    },
                    success: function (res) {
                        $('#aicc-delete-modal').addClass('aicc-hidden');
                        if (res.success) {
                            showNotice(res.data.message, 'success');
                            self.loadProviderList();
                        } else {
                            showNotice(res.data.message || 'Error deleting.', 'error');
                        }
                    }
                });
            });
        },

        /* ============================================================
           GENERATOR
           ============================================================ */
        initGenerator: function () {
            var $form = $('#aicc-generator-form');
            if (!$form.length) return;

            var $modeRadios = $form.find('input[name="mode"]');
            var $singleFields = $form.find('.aicc-single-fields');
            var $bulkFields = $form.find('.aicc-bulk-fields');
            var $countField = $form.find('input[name="count"]');
            var $topicField = $form.find('input[name="topic"]');

            $modeRadios.on('change', function () {
                var val = $(this).val();
                $singleFields.toggleClass('aicc-hidden', val !== 'single');
                $bulkFields.toggleClass('aicc-hidden', val !== 'bulk');
            });

            $form.on('submit', function (e) {
                e.preventDefault();
                var mode = $form.find('input[name="mode"]:checked').val();
                var action = mode === 'single' ? 'aicc_generate_single_post' : 'aicc_generate_articles';

                var data = $(this).serializeArray();
                data.push({ name: 'action', value: action });
                data.push({ name: 'nonce', value: aicc_ajax.nonce });

                var $btn = $(this).find('button[type="submit"]');
                var $results = $('#aicc-generator-results');
                $btn.prop('disabled', true).text('Generating...');
                $results.empty().append('<div id="aicc-loading"><span class="aicc-spinner"></span> Generating content...</div>');

                $.post(aicc_ajax.ajax_url, data, function (res) {
                    $btn.prop('disabled', false).text('Generate');
                    $results.empty();

                    if (res.success) {
                        var items = res.data;
                        if (!Array.isArray(items)) items = [items];

                        if (items.length === 0) {
                            $results.append('<p>No articles generated.</p>');
                            return;
                        }

                        $.each(items, function (i, item) {
                            var $div = $('<div>').addClass('aicc-result-item');
                            if (item.success) {
                                $div.addClass('success');
                                $div.append(
                                    '<span><strong>' + item.title + '</strong> — Created!</span>' +
                                    '<a href="' + item.edit_url + '" class="aicc-button" target="_blank">Edit</a>'
                                );
                            } else {
                                $div.addClass('error');
                                $div.append('<span>Error: ' + (item.error || 'Unknown error') + '</span>');
                            }
                            $results.append($div);
                        });
                    } else {
                        $results.append('<div class="aicc-result-item error"><span>Error: ' + (res.data.message || 'Generation failed') + '</span></div>');
                    }
                }).fail(function () {
                    $btn.prop('disabled', false).text('Generate');
                    $results.empty().append('<div class="aicc-result-item error"><span>Network error.</span></div>');
                });
            });
        },

        /* ============================================================
           DASHBOARD
           ============================================================ */
        initDashboard: function () {
            var $stats = $('#aicc-dashboard-stats');
            if (!$stats.length) return;

            $.post(aicc_ajax.ajax_url, {
                action: 'aicc_get_usage_stats',
                nonce: aicc_ajax.nonce
            }, function (res) {
                if (!res.success) return;
                var u = res.data;
                $stats.find('.aicc-total-calls').text(u.total_calls || 0);
                $stats.find('.aicc-total-tokens').text((u.total_prompt_tokens || 0) + (u.total_response_tokens || 0));

                var $providers = $stats.find('.aicc-provider-breakdown');
                $providers.empty();
                $.each(u.by_provider || {}, function (provider, data) {
                    $providers.append(
                        '<div class="aicc-flex"><strong>' + provider + ':</strong> ' +
                        data.calls + ' calls, ' + data.tokens + ' tokens</div>'
                    );
                });
            });
        }
    };

    function showNotice(message, type) {
        var $notice = $('<div>').addClass('notice notice-' + type + ' is-dismissible')
            .append('<p>' + message + '</p>')
            .append('<button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss</span></button>');
        $('.aicc-wrap').before($notice);
        $notice.find('.notice-dismiss').on('click', function () { $notice.remove(); });
        setTimeout(function () { $notice.fadeOut(function () { $(this).remove(); }); }, 5000);
    }

    /* ============================================================
       Localized strings
       ============================================================ */
    var aiccAddProviderTitle = 'Add New Provider';
    var aiccEditProvider = 'Edit Provider';
    var aiccLoading = 'Loading...';
    var aiccSelectType = 'Select a provider type first...';
    var aiccSelectModel = 'Select a model...';
    var aiccNoModels = 'No models available';
    var aiccLoadError = 'Error loading models';
    var aiccSelectTypeRequired = 'Please select a provider type.';
    var aiccRequiredField = 'This field is required.';
    var aiccFillRequired = 'Please fill in provider type and API key first.';
    var aiccTesting = 'Testing connection...';
    var aiccTestFailed = 'Connection test failed.';
    var aiccNetworkError = 'Network error.';
    var aiccSaving = 'Saving...';
    var aiccSaveButton = 'Save Provider';
    var aiccSaveError = 'Error saving provider.';
    var aiccNoProviders = 'No providers configured yet. Add your first AI provider to get started.';
    var aiccAddFirst = 'Add Your First Provider';

    if (typeof wp.i18n !== 'undefined') {
        aiccAddProviderTitle = wp.i18n.__('Add New Provider', 'ai-command-center');
        aiccEditProvider = wp.i18n.__('Edit Provider', 'ai-command-center');
        aiccLoading = wp.i18n.__('Loading...', 'ai-command-center');
        aiccSelectType = wp.i18n.__('Select a provider type first...', 'ai-command-center');
        aiccSelectModel = wp.i18n.__('Select a model...', 'ai-command-center');
        aiccNoModels = wp.i18n.__('No models available', 'ai-command-center');
        aiccSelectTypeRequired = wp.i18n.__('Please select a provider type.', 'ai-command-center');
        aiccRequiredField = wp.i18n.__('This field is required.', 'ai-command-center');
        aiccFillRequired = wp.i18n.__('Please fill in provider type and API key first.', 'ai-command-center');
        aiccTesting = wp.i18n.__('Testing connection...', 'ai-command-center');
        aiccTestFailed = wp.i18n.__('Connection test failed.', 'ai-command-center');
        aiccNetworkError = wp.i18n.__('Network error.', 'ai-command-center');
        aiccSaving = wp.i18n.__('Saving...', 'ai-command-center');
        aiccSaveButton = wp.i18n.__('Save Provider', 'ai-command-center');
        aiccSaveError = wp.i18n.__('Error saving provider.', 'ai-command-center');
        aiccNoProviders = wp.i18n.__('No providers configured yet. Add your first AI provider to get started.', 'ai-command-center');
        aiccAddFirst = wp.i18n.__('Add Your First Provider', 'ai-command-center');
        aiccNoModels = wp.i18n.__('No models available', 'ai-command-center');
        aiccLoadError = wp.i18n.__('Error loading models', 'ai-command-center');
    }

    $(document).ready(function () {
        AICC.init();
    });

})(jQuery);