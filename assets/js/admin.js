(function ($) {
    $(function () {
        if (typeof $.fn.wpColorPicker === 'function') {
            $('.amj-color-field').wpColorPicker();
        }
    });

    // Toggle accordion
    $(document).on('click', '.amj-agent-header', function (event) {
        // Don't toggle if clicking remove button
        if ($(event.target).hasClass('amj-remove-agent') || $(event.target).closest('.amj-remove-agent').length) {
            return;
        }
        
        const accordion = $(this).closest('.amj-agent-accordion');
        accordion.toggleClass('is-open');
    });

    // Handle status toggle
    $(document).on('change', '.amj-agent-status-checkbox', function () {
        const checkbox = $(this);
        const isChecked = checkbox.is(':checked');
        const statusLabel = checkbox.closest('.amj-status-toggle').find('.amj-status-label');
        const accordion = checkbox.closest('.amj-agent-accordion');
        const statusDot = accordion.find('.amj-agent-status-dot');
        
        if (isChecked) {
            statusLabel.text('Online (Available)').removeClass('offline').addClass('online');
            statusDot.removeClass('offline').addClass('online');
        } else {
            statusLabel.text('Offline (Hidden)').removeClass('online').addClass('offline');
            statusDot.removeClass('online').addClass('offline');
        }
    });

    // Update accordion title when name changes
    $(document).on('input', '.amj-agent-name-input', function () {
        const name = $(this).val();
        const accordion = $(this).closest('.amj-agent-accordion');
        const header = accordion.find('.amj-agent-header h4');
        const statusDot = header.find('.amj-agent-status-dot').prop('outerHTML');
        const userIcon = '<span class="dashicons dashicons-admin-users"></span>';
        const agentNumber = 'Agent ' + (accordion.data('index') + 1);
        
        if (name) {
            header.html(`${statusDot}${userIcon}${agentNumber} <span style="color: #666; font-weight: normal;">- ${name}</span>`);
        } else {
            header.html(`${statusDot}${userIcon}${agentNumber}`);
        }
    });

    $(document).on('click', '.amj-whatsapp-chat-upload', function (event) {
        event.preventDefault();
        event.stopPropagation();
        const button = $(this);
        const target = $('#' + button.data('target'));

        const frame = wp.media({
            title: 'Select or Upload Avatar',
            button: { text: 'Use this image' },
            multiple: false
        });

        frame.on('select', function () {
            const attachment = frame.state().get('selection').first().toJSON();
            target.val(attachment.url).trigger('change');
        });

        frame.open();
    });

    // Add new agent
    $(document).on('click', '#amj-add-agent', function (event) {
        event.preventDefault();
        
        const container = $('#amj-agents-container');
        const currentAgents = container.find('.amj-agent-accordion');
        const newIndex = currentAgents.length;
        
        const agentTemplate = `
            <div class="amj-agent-accordion is-open" data-index="${newIndex}">
                <div class="amj-agent-header">
                    <h4>
                        <span class="amj-agent-status-dot online"></span>
                        <span class="dashicons dashicons-admin-users"></span>
                        Agent ${newIndex + 1}
                    </h4>
                    <div class="amj-agent-toggle">
                        <button type="button" class="button amj-remove-agent" style="color: #b32d2e;">Remove</button>
                        <span class="amj-agent-toggle-icon dashicons dashicons-arrow-down-alt2"></span>
                    </div>
                </div>
                
                <div class="amj-agent-content">
                    <div class="amj-status-toggle">
                        <label>
                            <input type="checkbox" 
                                   name="amj_whatsapp_chat_options[agents][${newIndex}][status]" 
                                   value="online"
                                   class="amj-agent-status-checkbox"
                                   checked />
                            <span class="amj-status-label online">Online (Available)</span>
                        </label>
                    </div>
                    
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label>Agent Name</label></th>
                            <td>
                                <input type="text" name="amj_whatsapp_chat_options[agents][${newIndex}][name]" 
                                       value="" 
                                       placeholder="e.g. Brian" 
                                       class="regular-text amj-agent-name-input" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label>Agent Title</label></th>
                            <td>
                                <input type="text" name="amj_whatsapp_chat_options[agents][${newIndex}][title]" 
                                       value="" 
                                       placeholder="e.g. Sales Manager" 
                                       class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label>Agent Avatar URL</label></th>
                            <td>
                                <div class="amj-whatsapp-chat-media-field">
                                    <input type="text" name="amj_whatsapp_chat_options[agents][${newIndex}][avatar]" 
                                           id="agent_avatar_${newIndex}" 
                                           value="" 
                                           placeholder="Paste image URL or use Upload" 
                                           class="regular-text" />
                                    <button type="button" class="button amj-whatsapp-chat-upload" data-target="agent_avatar_${newIndex}">
                                        Upload
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label>Intro Message</label></th>
                            <td>
                                <textarea name="amj_whatsapp_chat_options[agents][${newIndex}][intro_message]" 
                                          rows="3" class="large-text" 
                                          placeholder="Hey! Describe your question..."></textarea>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label>WhatsApp Number</label></th>
                            <td>
                                <input type="text" name="amj_whatsapp_chat_options[agents][${newIndex}][whatsapp_number]" 
                                       value="" 
                                       placeholder="e.g. 15551234567" 
                                       class="regular-text" />
                                <p class="description">Enter number with country code (e.g., 1 for USA, 91 for India)</p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        `;
        
        container.append(agentTemplate);
        
        // Scroll to new agent
        const newAgent = container.find('.amj-agent-accordion').last();
        $('html, body').animate({
            scrollTop: newAgent.offset().top - 100
        }, 500);
    });

    // Remove agent
    $(document).on('click', '.amj-remove-agent', function (event) {
        event.preventDefault();
        event.stopPropagation();
        
        const accordion = $(this).closest('.amj-agent-accordion');
        const container = $('#amj-agents-container');
        
        // Don't allow removing the last agent
        if (container.find('.amj-agent-accordion').length > 1) {
            if (confirm('Are you sure you want to remove this agent?')) {
                accordion.remove();
                
                // Re-index remaining agents
                container.find('.amj-agent-accordion').each(function (index) {
                    $(this).attr('data-index', index);
                    
                    // Update header title
                    const header = $(this).find('.amj-agent-header h4');
                    const statusDot = header.find('.amj-agent-status-dot').prop('outerHTML');
                    const userIcon = '<span class="dashicons dashicons-admin-users"></span>';
                    const nameSpan = header.find('span[style]');
                    const nameText = nameSpan.length ? ' ' + nameSpan.prop('outerHTML') : '';
                    header.html(`${statusDot}${userIcon}Agent ${index + 1}${nameText}`);
                    
                    // Update field names
                    $(this).find('input, textarea').each(function () {
                        const name = $(this).attr('name');
                        if (name) {
                            const updatedName = name.replace(/\[agents\]\[\d+\]/, `[agents][${index}]`);
                            $(this).attr('name', updatedName);
                        }
                        
                        const id = $(this).attr('id');
                        if (id && id.startsWith('agent_avatar_')) {
                            $(this).attr('id', `agent_avatar_${index}`);
                        }
                    });
                    
                    // Update upload button target
                    $(this).find('.amj-whatsapp-chat-upload').attr('data-target', `agent_avatar_${index}`);
                    
                    // Show/hide remove buttons
                    const removeBtn = $(this).find('.amj-remove-agent');
                    if (container.find('.amj-agent-accordion').length === 1) {
                        removeBtn.hide();
                    } else {
                        removeBtn.show();
                    }
                });
            }
        } else {
            alert('You must have at least one agent.');
        }
    });
})(jQuery);
