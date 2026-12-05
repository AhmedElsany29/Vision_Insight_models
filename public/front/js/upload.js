var droppedFiles = false
var fileName = ''
var $dropzone = $('.dropzone')
var $button = $('.upload-btn')
var uploading = false
var $syncing = $('.syncing')
var $done = $('.done')
var $bar = $('.bar')
var timeOut

$dropzone
    .on(
        'drag dragstart dragend dragover dragenter dragleave drop',
        function (e) {
            e.preventDefault()
            e.stopPropagation()
        }
    )
    .on('dragover dragenter', function () {
        $dropzone.addClass('is-dragover')
    })
    .on('dragleave dragend drop', function () {
        $dropzone.removeClass('is-dragover')
    })
    .on('drop', function (e) {
        droppedFiles = e.originalEvent.dataTransfer.files
        fileName = droppedFiles[0]['name']
        $('.filename').html(fileName)
        $('.dropzone .upload').hide()
    })

$button.bind('click', function () {
    startUpload()
})

$('input:file').change(function () {
    fileName = $(this)[0].files[0].name
    $('.filename').html(fileName)
    $('.dropzone .upload').hide()
})

function startUpload() {
    if (!uploading && fileName != '') {
        uploading = true
        $button.html('Uploading...')
        $dropzone.fadeOut()
        $syncing.addClass('active')
        $done.addClass('active')
        $bar.addClass('active')
        timeoutID = window.setTimeout(showDone, 3200)
    }
}

function showDone() {
    $button.html('Done')
}
const form = document.getElementById('form')
form.addEventListener('onsubmit', function () {
    const predict = fetch('http://localhost:5000/predict', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            // Add other headers if needed, e.g., 'Authorization': 'Bearer <token>'
        },
        body: JSON.stringify(data), // Convert data to JSON string
    })
        .then((response) => response.json())
        .then((data) => {
            console.log('Success:', data)
            return data
        })
        .catch((error) => {
            console.error('Error:', error)
        })
    console.log(predict)
})
