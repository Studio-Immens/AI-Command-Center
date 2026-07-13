(function ($) {
    'use strict';

    var AICC = {
        currentProviderType: '',

        init: function () {
            this.initChat();
            this.initProviderForm();
            this.initGenerator();
            this.initProviderList();
            this.initDashboard();
        },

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

        initProviderForm: function () {
            var $form = $('#aicc-provider-form');
            if (!$form.length) return;

            var $typeSelect = $form.find('.aicc-provider-type');
            var $endpointGroup = $form.find('.aicc-endpoint-group');
            var $modelsGroup = $form.find('.aicc-models-group');

            $typeSelect.on('change', function () {
                var val = $(this).val();
                $endpointGroup.toggleClass('aicc-hidden', val !== 'custom_openai');
                if (val) {
                    AICC.loadModels(val);
                }
            });

            $form.on('submit', function (e) {
                e.preventDefault();
                var data = $(this).serializeArray();
                data.push({ name: 'action', value: 'aicc_save_provider' });
                data.push({ name: 'nonce', value: aicc_ajax.nonce });

                $.post(aicc_ajax.ajax_url, data, function (res) {
                    if (res.success) {
                        $('#aicc-provider-form')[0].reset();
                        AICC.loadProviderList();
                        showNotice(res.data.message, 'success');
                    } else {
                        showNotice(res.data.message || 'Error saving provider.', 'error');
                    }
                });
            });
        },

        loadModels: function (type) {
            var $modelsGroup = $('.aicc-models-group');
            var $select = $modelsGroup.find('.aicc-default-model');
            $select.empty().append('<option value="">Loading...</option>');

            AICC.currentProviderType = type;

            var models = {
                gemini: [
                    'gemini-2.0-flash', 'gemini-2.0-flash-lite', 'gemini-2.5-pro',
                    'gemini-1.5-pro', 'gemini-1.5-flash'
                ],
                openai: [
                    'gpt-4o', 'gpt-4o-mini', 'gpt-4-turbo', 'gpt-3.5-turbo', 'o3-mini'
                ],
                claude: [
                    'claude-opus-4', 'claude-sonnet-4', 'claude-haiku-4',
                    'claude-3-5-sonnet', 'claude-3-5-haiku'
                ],
                perplexity: [
                    'sonar-small', 'sonar-medium', 'sonar-large', 'sonar-deep-research'
                ],
                openrouter: ['auto'],
                custom_openai: ['custom']
            };

            $select.empty();
            var list = models[type] || [];
            $.each(list, function (i, model) {
                $select.append('<option value="' + model + '">' + model + '</option>');
            });
        },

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

        initProviderList: function () {
            this.loadProviderList();
        },

        loadProviderList: function () {
            var $list = $('#aicc-provider-list');
            if (!$list.length) return;

            $.post(aicc_ajax.ajax_url, {
                action: 'aicc_get_providers',
                nonce: aicc_ajax.nonce
            }, function (res) {
                if (!res.success) return;
                $list.empty();

                if (res.data.length === 0) {
                    $list.append('<p>No providers configured. Add one below.</p>');
                    return;
                }

                $.each(res.data, function (i, provider) {
                    var $item = $('<div>').addClass('aicc-provider-item');
                    var statusClass = provider.enabled ? 'success' : 'warning';
                    var statusText = provider.enabled ? 'Active' : 'Inactive';

                    $item.append(
                        '<div class="provider-info">' +
                            '<strong>' + provider.label + '</strong>' +
                            '<span class="aicc-badge ' + statusClass + '">' + statusText + '</span>' +
                            '<span class="aicc-text-light">(' + provider.type_name + ')</span>' +
                        '</div>' +
                        '<div class="provider-actions">' +
                            '<button class="aicc-button aicc-test-connection" data-id="' + provider.id + '">Test</button>' +
                            '<button class="aicc-button aicc-button-danger aicc-delete-provider" data-id="' + provider.id + '">Delete</button>' +
                        '</div>'
                    );
                    $list.append($item);
                });

                $list.find('.aicc-test-connection').on('click', function () {
                    var id = $(this).data('id');
                    var $btn = $(this);
                    $btn.prop('disabled', true).text('Testing...');

                    $.post(aicc_ajax.ajax_url, {
                        action: 'aicc_test_connection',
                        nonce: aicc_ajax.nonce,
                        instance_id: id
                    }, function (res) {
                        $btn.prop('disabled', false).text('Test');
                        if (res.success) {
                            showNotice('Connection successful! ' + res.data.response, 'success');
                        } else {
                            showNotice('Connection failed: ' + res.data.message, 'error');
                        }
                    }).fail(function () {
                        $btn.prop('disabled', false).text('Test');
                        showNotice('Network error.', 'error');
                    });
                });

                $list.find('.aicc-delete-provider').on('click', function () {
                    if (!confirm('Delete this provider?')) return;
                    var id = $(this).data('id');
                    var $btn = $(this);

                    $.post(aicc_ajax.ajax_url, {
                        action: 'aicc_delete_provider',
                        nonce: aicc_ajax.nonce,
                        instance_id: id
                    }, function (res) {
                        if (res.success) {
                            showNotice(res.data.message, 'success');
                            AICC.loadProviderList();
                        } else {
                            showNotice(res.data.message || 'Error deleting.', 'error');
                        }
                    });
                });
            });
        },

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

    $(document).ready(function () {
        AICC.init();
    });

})(jQuery);
