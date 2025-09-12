$(document).ready(function() {
    /**
     * Show/hide API key form
     */
    $('#index-set-api-key').on('click', function() {
        $('#form-api-key').show();
        $(this).hide();
        $('#index-set-api-key-text').hide();
        $('#index-api-key').trigger('focus');
    });

    /**
     * AJAX: Clear the processing queue
     */
    $('#clear-queue-button').on("click", function(event) {
        event.preventDefault();
        const button = $(this);
        const url = button.data('url');

        if (!confirm('Are you sure you want to clear the queue?')) {
            return false;
        }

        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            beforeSend: function() {
                button.html('<i class="fas fa-spinner fa-spin"></i> Erasing...').prop('disabled', true);
            },
            success: function(json) {
                if (json['success']) {
                    showToast(json['success'], 'success');
                    $('#td-queue-count').text('0');
                } else if (json['error']) {
                    showToast(json['error'], 'error');
                }
            },
            error: function(xhr, ajaxOptions, thrownError) {
                showToast('AJAX Error: ' + thrownError, 'error');
            },
            complete: function() {
                button.html('Clear queue').prop('disabled', false);
            }
        });
    });

    /**
     * AJAX: Toggle watch status for a sitemap
     */
    $('.index-ninja-table').on("click", '.button-toggle-watch-status', function(e) {
        e.preventDefault();
        const button = $(this);
        const url = button.data('url');

        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: {
                id: button.data('id'),
                watched: button.data('watched')
            },
            beforeSend: function() {
                button.addClass('loading');
            },
            success: function(json) {
                if (json['success']) {
                    showToast(json['success'], 'success');
                    button.toggleClass('watched');
                    // Update data attribute for next click
                    button.data('watched', !button.data('watched'));
                } else if (json['error']) {
                    showToast(json['error'], 'error');
                }
            },
            error: function(xhr, ajaxOptions, thrownError) {
                showToast('AJAX Error: ' + thrownError, 'error');
            },
            complete: function() {
                button.removeClass('loading');
            }
        });
    });

    /**
     * AJAX: Delete a link source
     */
    $('.index-ninja-table').on('click', '.button-remove-source', function(event) {
        event.preventDefault();
        const button = $(this);
        const url = button.data('url');
        const sourceId = button.data('id');

        if (!confirm('Are you sure you want to delete this source?')) {
            return false;
        }

        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: {
                id: sourceId
            },
            beforeSend: function() {
                button.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);
            },
            success: function(json) {
                if (json['success']) {
                    showToast(json['success'], 'success');
                    $('#source-tr-' + sourceId).fadeOut(500, function() {
                        $(this).remove();
                        if ($('#sources-table tbody tr').length === 0) {
                            $('#sources-table').hide();
                            $('#no-sources-found').show();
                        }
                    });
                } else if (json['error']) {
                    showToast(json['error'], 'error');
                }
            },
            error: function(xhr, ajaxOptions, thrownError) {
                showToast('AJAX Error: ' + thrownError, 'error');
            },
            complete: function() {
                // The button will be removed, no need to reset its state
            }
        });
    });

    // --- Add Pages Form Logic ---

    const addPagesForm = $('#add-pages-form');
    if (addPagesForm.length) {
        const engines = $('input[name="engine[]"]');
        const sourceSelect = $('#add-pages-form-source');
        const sitemapSection = $('#sitemap-section');
        const listSection = $('#list-section');
        const fileSection = $('#file-section');

        // Show/hide sections based on source selection
        sourceSelect.on('change', function() {
            $('.form-section').hide();
            const selectedValue = $(this).val();
            if (selectedValue) {
                $('#' + selectedValue + '-section').show();
            }
        });

        // Update file input label with filename
        $('#add-pages-form-file-input').on('change', function() {
            const label = $('label[for="add-pages-form-file-input"]');
            if (this.files.length > 0) {
                label.text(this.files[0].name);
            } else {
                label.text('Select file');
            }
        });

        // Form validation on submit
        addPagesForm.on('submit', function(e) {
            let isValid = true;

            // Validate engines
            if (engines.filter(':checked').length === 0) {
                $('#add-pages-form-engine-error').text('*Please select at least one search engine').show();
                $('.engines-wrapper .error-wrapper').addClass('error');
                isValid = false;
            } else {
                $('#add-pages-form-engine-error').hide();
                $('.engines-wrapper .error-wrapper').removeClass('error');
            }

            // Validate source input
            const source = sourceSelect.val();
            if (source === 'sitemap' && !$('#add-pages-form-sitemap-link').val()) {
                showSectionError(sitemapSection, 'Sitemap URL is required');
                isValid = false;
            } else if (source === 'list' && !$('#add-pages-form-list-links').val()) {
                showSectionError(listSection, 'List of URLs is required');
                isValid = false;
            } else if (source === 'file' && !$('#add-pages-form-file-input').val()) {
                showSectionError(fileSection, 'A file is required');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            } else {
                // Disable submit buttons on successful validation
                $(this).find('button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');
            }
        });

        function showSectionError(section, message) {
            section.find('input, textarea').addClass('is-invalid');
            section.find('.error-text').text(message).show();
        }
    }

    /**
     * Universal function to show toast messages.
     * @param {string} message - The message to display.
     * @param {string} type - 'success' or 'error'.
     */
    function showToast(message, type = 'success') {
        if (typeof Toastify !== 'function') {
            console.error('Toastify is not defined. Make sure the library is loaded.');
            alert(message); // Fallback to alert
            return;
        }

        const background = (type === 'error')
            ? "linear-gradient(to right, #dc3545, #b02a37)"
            : "linear-gradient(to right, #198754, #146c43)";

        Toastify({
            text: message,
            duration: 5000,
            close: true,
            gravity: "top", // `top` or `bottom`
            position: "right", // `left`, `center` or `right`
            stopOnFocus: true, // Prevents dismissing of toast on hover
            style: {
                background: background,
            },
        }).showToast();
    }
});