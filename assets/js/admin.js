(function ($) {
    $(function () {
        if (typeof $.fn.wpColorPicker === 'function') {
            $('.amj-color-field').wpColorPicker();
        }
    });

    $(document).on('click', '.amj-whatsapp-chat-upload', function (event) {
        event.preventDefault();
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
})(jQuery);
