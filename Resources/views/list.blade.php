{{-- Image CRUD gallery. Everything printed here is escaped: {{ }} for HTML and @json for JavaScript. --}}
<script>
var imageCrud = {
    csrfToken: @json($csrf_token),
    ajaxListUrl: @json($ajax_list_url),
    uploadUrl: @json($upload_url),
    orderingUrl: @json($ordering_url),
    insertTitleUrl: @json($insert_title_url),
    unsetUpload: @json((bool) $unset_upload),
    lang: @json($lang)
};

imageCrud.headers = function () {
    return imageCrud.csrfToken ? {'X-CSRF-TOKEN': imageCrud.csrfToken} : {};
};

imageCrud.showMessage = function (message) {
    $('.file-upload-messages-container:first').show();
    $('.file-upload-message').text(message);
};

imageCrud.hideMessage = function () {
    $('.file-upload-messages-container').hide();
    $('.file-upload-message').text('');
};

function loadColorbox()
{
    $('.color-box').colorbox({
        rel: 'color-box',
        // ColorBox inserts the title as HTML: give it the text escaped.
        title: function () {
            return $('<div/>').text($(this).attr('title') || '').html();
        }
    });
}

function initPhotoGallery()
{
    loadColorbox();

    $('.photos-crud').sortable({
        handle: '.move-box',
        opacity: 0.6,
        cursor: 'move',
        revert: true,
        update: function () {
            $.ajax({
                url: imageCrud.orderingUrl,
                type: 'post',
                headers: imageCrud.headers(),
                data: $(this).sortable('serialize')
            });
        }
    });
}

function loadPhotoGallery()
{
    $.ajax({
        url: imageCrud.ajaxListUrl,
        cache: false,
        dataType: 'html',
        beforeSend: function () {
            imageCrud.showMessage(imageCrud.lang.loading);
        },
        complete: imageCrud.hideMessage,
        success: function (data) {
            $('#ajax-list').html(data);
            initPhotoGallery();
        }
    });
}

function createUploader()
{
    new qq.FineUploader({
        element: document.getElementById('fine-uploader'),
        request: {
            endpoint: imageCrud.uploadUrl,
            inputName: 'qqfile',
            forceMultipart: true,
            customHeaders: imageCrud.headers()
        },
        validation: {
            allowedExtensions: ['jpeg', 'jpg', 'png', 'gif']
        },
        text: {
            uploadButton: imageCrud.lang.upload_button
        },
        callbacks: {
            onComplete: function () {
                loadPhotoGallery();
            }
        },
        debug: false
    });
}

function saveTitle(data_id, data_title)
{
    $.ajax({
        url: imageCrud.insertTitleUrl,
        type: 'post',
        headers: imageCrud.headers(),
        data: {primary_key: data_id, value: data_title},
        beforeSend: function () {
            imageCrud.showMessage(imageCrud.lang.saving_title);
        },
        complete: imageCrud.hideMessage
    });
}

$(function () {
    if (!imageCrud.unsetUpload) {
        createUploader();
    }

    initPhotoGallery();

    var list = $('#ajax-list');

    list.on('click', '.delete-anchor', function () {
        if (confirm(imageCrud.lang.alert_delete)) {
            $.ajax({
                url: $(this).attr('data-url'),
                type: 'post',
                headers: imageCrud.headers(),
                beforeSend: function () {
                    imageCrud.showMessage(imageCrud.lang.deleting);
                },
                complete: imageCrud.hideMessage,
                success: loadPhotoGallery
            });
        }
        return false;
    });

    list.on('mousedown', '.color-box img', function () {
        return false;
    });

    list.on('keyup', '.ic-title-field', function (e) {
        if (e.keyCode == 13) {
            saveTitle($(this).attr('data-id'), $(this).val());
        }
    });

    list.on('click', '.ic-title-field', function () {
        $(this).css({resize: 'both', overflow: 'auto'}).animate({height: 80}, 600);
    });

    list.on('focusout', '.ic-title-field', function () {
        $(this).css({resize: 'none', overflow: 'hidden'}).animate({height: 20}, 600);
        saveTitle($(this).attr('data-id'), $(this).val());
    });
});
</script>
@if (! $unset_upload)
<div id="fine-uploader"></div>
@endif
<div class="file-upload-messages-container hidden">
    <div class="message-loading"></div>
    <div class="file-upload-message"></div>
    <div class="clear"></div>
</div>
<div class="clear"></div>
<div id="ajax-list">
    @include('imagecrud::photos')
</div>
