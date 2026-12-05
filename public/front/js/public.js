function on4() {
    document.getElementById('overlay4').style.display = 'flex'
}
function off4() {
    document.getElementById('overlay4').style.display = 'none'
}

const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    .getAttribute('content')

document.addEventListener('DOMContentLoaded', function () {
    // Initialize elements
    const selectAllButton = document.getElementById('sel')
    const checkboxes = document.querySelectorAll('.file-checkbox')
    const imagePrevs = document.querySelectorAll('.image-prev')

    // Set initial state
    selectAllButton.textContent = 'Select All'
    checkboxes.forEach((checkbox) => (checkbox.checked = false))
    imagePrevs.forEach((prev) => prev.classList.remove('selected'))

    // Select All button click handler
    selectAllButton.addEventListener('click', function () {
        const allCurrentlySelected = Array.from(checkboxes).every(
            (cb) => cb.checked
        )
        const shouldSelectAll = !allCurrentlySelected

        // Update all checkboxes and visual states
        checkboxes.forEach((checkbox) => {
            checkbox.checked = shouldSelectAll
            const imagePrev = checkbox.closest('.image-prev')
            if (shouldSelectAll) {
                imagePrev.classList.add('selected')
            } else {
                imagePrev.classList.remove('selected')
            }
        })

        // Update button text
        selectAllButton.textContent = shouldSelectAll
            ? 'Deselect All'
            : 'Select All'
    })

    // Individual image click handlers
    imagePrevs.forEach((imagePrev) => {
        imagePrev.addEventListener('click', function (e) {
            // Ignore clicks directly on the checkbox (handled separately)
            if (e.target.classList.contains('file-checkbox')) return

            const checkbox = this.querySelector('.file-checkbox')
            checkbox.checked = !checkbox.checked
            this.classList.toggle('selected', checkbox.checked)
            updateSelectAllButton()
        })
    })

    // Checkbox change handlers
    checkboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', function () {
            const imagePrev = this.closest('.image-prev')
            imagePrev.classList.toggle('selected', this.checked)
            updateSelectAllButton()
        })
    })

    // Helper function to update Select All button state
    function updateSelectAllButton() {
        const allSelected = Array.from(checkboxes).every((cb) => cb.checked)
        const anySelected = Array.from(checkboxes).some((cb) => cb.checked)

        if (allSelected) {
            selectAllButton.textContent = 'Deselect All'
        } else if (anySelected) {
            selectAllButton.textContent = 'Select All'
        } else {
            selectAllButton.textContent = 'Select All'
        }
    }

    document
        .getElementById('copy_to_filemanager')
        .addEventListener('click', () => {
            const fileIds = JSON.parse(
                event.currentTarget.getAttribute('data-file-ids')
            )
            console.log('File IDs:', fileIds)
            fetch('/public/copyToFilemanager', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ file_ids: fileIds }),
            })
                .then((response) => response.json())
                .then((data) => {
                    alert(`${data.message}`)
                    console.log('Success:', data)
                })
                .catch((error) => {
                    console.error('Error:', error)
                    // Add error handling, e.g., alert("An error occurred");
                })
        })

    document.getElementById('download').addEventListener('click', () => {
        const fileIds = JSON.parse(
            event.currentTarget.getAttribute('data-file-ids')
        )

        // Create a form dynamically
        const form = document.createElement('form')
        form.method = 'POST'
        form.action = '/public/downloadfiles'

        // Add CSRF token input
        const csrfInput = document.createElement('input')
        csrfInput.type = 'hidden'
        csrfInput.name = '_token'
        csrfInput.value = csrfToken
        form.appendChild(csrfInput)

        // Add file_ids input
        fileIds.forEach((id, i) => {
            const input = document.createElement('input')
            input.type = 'hidden'
            input.name = `file_ids[${i}]`
            input.value = id
            form.appendChild(input)
        })

        document.body.appendChild(form)
        form.submit()
        document.body.removeChild(form)
    })
})
