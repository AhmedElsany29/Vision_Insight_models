let selected = { files: [], folders: [] }
// Overlay Functions (keep these)
function on() {
    document.getElementById('overlay').style.display = 'flex'
}
function off() {
    document.getElementById('overlay').style.display = 'none'
}
function on1() {
    document.getElementById('overlay1').style.display = 'flex'
}
function off1() {
    document.getElementById('overlay1').style.display = 'none'
}
function on2() {
    document.getElementById('overlay2').style.display = 'flex'
}
function off2() {
    document.getElementById('overlay2').style.display = 'none'
}
function on3() {
    document.getElementById('overlay3').style.display = 'flex'
}
function off3() {
    document.getElementById('overlay3').style.display = 'none'
}
document.addEventListener('DOMContentLoaded', () => {
    // Select DOM elements
    const dropArea = document.getElementById('drop-area')
    const fileInput = document.getElementById('fileInput')
    const fileList = document.getElementById('file-list')
    const urlInput = document.querySelector(
        'input[type="text"][placeholder="enter your URL"]'
    )
    const hiddenInputs = document.getElementById('hidden-inputs')

    function handleFiles(files) {
        fileList.innerHTML = '' // Clear the list
        hiddenInputs.innerHTML = '' // Clear previous hidden inputs
        ;[...files].forEach((file, index) => {
            // Display file list
            const listItem = document.createElement('li')
            listItem.textContent = `📄 ${file.name} (${(
                file.size / 1024
            ).toFixed(2)} KB)`
            fileList.appendChild(listItem)

            // Create a new file input dynamically
            const fileInput = document.createElement('input')
            fileInput.type = 'file'
            fileInput.name = `files[${index}]` // Assign name like files[0], files[1], etc.

            // Use DataTransfer API to set the file input's files property
            const dt = new DataTransfer()
            dt.items.add(file)
            fileInput.files = dt.files

            // Append hidden file input to the form
            hiddenInputs.appendChild(fileInput)
        })
    }

    // Check if all required elements are found
    if (!dropArea || !fileInput || !fileList || !urlInput) {
        console.error(
            'One or more DOM elements not found. Please check HTML IDs and classes.'
        )
        return
    }

    // Click to trigger file input
    dropArea.addEventListener('click', () => {
        console.log('Drop area clicked, triggering file input')
        fileInput.click()
    })

    // Prevent default drag behaviors
    ;['dragenter', 'dragover', 'dragleave', 'drop'].forEach((eventName) => {
        dropArea.addEventListener(eventName, (e) => {
            e.preventDefault()
            e.stopPropagation()
            console.log(`Drag event: ${eventName}`)
        })
    })

    // Highlight drop area on drag
    ;['dragenter', 'dragover'].forEach((eventName) => {
        dropArea.addEventListener(eventName, () => {
            dropArea.classList.add('highlight')
            console.log('Drop area highlighted')
        })
    })
    ;['dragleave', 'drop'].forEach((eventName) => {
        dropArea.addEventListener(eventName, () => {
            dropArea.classList.remove('highlight')
            console.log('Drop area highlight removed')
        })
    })

    // Handle dropped files
    dropArea.addEventListener('drop', (e) => {
        const files = e.dataTransfer.files
        console.log('Files dropped:', files)
        handleFiles(files)
    })

    // Handle selected files via file input
    fileInput.addEventListener('change', (e) => {
        const files = e.target.files
        console.log('Files selected via input:', files)
        handleFiles(files)
    })

    // ===== SELECTION SYSTEM =====
    const selectElement = document.getElementById('sel')
    const deleteSvg = document.querySelector('.dlete')
    const shareSvg = document.querySelector('.share')
    const closeSvg = document.querySelector('.close')
    const fileContainer = document.querySelector('.files')
    const checkboxes = document.querySelectorAll('.file-checkbox')

    let isSelectionMode = false
    let allSelected = false

    // Initialize selection UI
    hideSelectionUI()
    selectElement.textContent = 'select'

    // Toggle selection mode
    selectElement.addEventListener('click', function () {
        if (!isSelectionMode) {
            enterSelectionMode()
        } else {
            toggleSelectAll()
        }
    })

    // Close selection mode
    closeSvg.addEventListener('click', exitSelectionMode)

    // Individual selection handling
    checkboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', function () {
            updateSelectionStyle(this)
            if (!this.checked && allSelected) {
                allSelected = false
                selectElement.textContent = 'select all'
            }
        })
    })

    function enterSelectionMode() {
        isSelectionMode = true
        selected = { files: [], folders: [] }
        fileContainer.classList.add('selection-active')
        showSelectionUI()
        selectElement.textContent = 'select all'
    }

    function exitSelectionMode() {
        isSelectionMode = false
        allSelected = false
        selected = { files: [], folders: [] }
        fileContainer.classList.remove('selection-active')
        hideSelectionUI()
        deselectAllItems()
        selectElement.textContent = 'select'
    }

    function toggleSelectAll() {
        allSelected = !allSelected
        if (allSelected) {
            selectAllItems()
            selectElement.textContent = 'deselect all'
        } else {
            deselectAllItems()
            selectElement.textContent = 'select all'
        }
    }

    function selectAllItems() {
        checkboxes.forEach((checkbox) => {
            checkbox.checked = true
            updateSelectionStyle(checkbox)
        })
    }

    function deselectAllItems() {
        checkboxes.forEach((checkbox) => {
            checkbox.checked = false
            updateSelectionStyle(checkbox)
        })
    }

    function updateSelectionStyle(checkbox) {
        const folder = checkbox.closest('.folder-prev')
        const file = checkbox.closest('.image-prev')
        if (folder) {
            const id = folder.getAttribute('data-id')
            checkbox.checked
                ? selected.folders.push(id)
                : (selected.folders = selected.folders.filter((f) => f !== id))
        }
        if (file) {
            const id = file.getAttribute('data-id')
            checkbox.checked
                ? selected.files.push(id)
                : (selected.files = selected.files.filter((f) => f !== id))
        }
        ;(file || folder).classList.toggle('selected-item', checkbox.checked)
    }

    function showSelectionUI() {
        deleteSvg.style.display = 'inline-block'
        shareSvg.style.display = 'inline-block'
        closeSvg.style.display = 'inline-block'
    }

    function hideSelectionUI() {
        deleteSvg.style.display = 'none'
        shareSvg.style.display = 'none'
        closeSvg.style.display = 'none'
    }

    // ===== COLOR PICKER =====
    const pink = document.querySelector('.pink')
    const blue = document.querySelector('.blue')
    const pink_file = document.querySelector('.pink-f')
    const blue_file = document.querySelector('.blue-f')

    if (pink && blue && pink_file && blue_file) {
        blue.style.border = '2px solid rgb(0, 0, 0)'

        pink.onclick = function () {
            blue_file.style.display = 'none'
            pink_file.style.removeProperty('display')
            pink.style.border = '2px solid rgb(0, 0, 0)'
            blue.style.border = 'none'
        }

        blue.onclick = function () {
            pink_file.style.display = 'none'
            blue_file.style.removeProperty('display')
            blue.style.border = '2px solid rgb(0, 0, 0)'
            pink.style.border = 'none'
        }
    }
})

document.querySelectorAll('.folder-prev').forEach((ele) => {
    ele.addEventListener('dblclick', (e) => {
        const path = ele.getAttribute('data-url')
        const url = new URL(window.location.href)
        const newPath = path
        url.searchParams.set('path', encodeURI(newPath))
        url.searchParams.set('search', '')
        window.location.href = url.toString()
    })
})

document.getElementById('deleteMany').addEventListener('click', () => {
    fetch('/user/filemanager/delete-many', {
        method: 'DELETE',
        body: JSON.stringify({
            file_ids: selected.files,
            folder_ids: selected.folders,
        }),
        credentials: 'same-origin', // important to send session cookie
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.csrfToken,
            Accept: 'application/json',
        },
    })
        .then((response) => {
            console.log('Fetch response received:', response)
            console.log('Response status:', response.status)
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`)
            }
            return response.json()
        })
        .then(() => {
            window.location.reload()
        })
        .catch((error) => {
            console.error('Upload failed:', error)
        })
})

document.getElementById('share').addEventListener('click', () => {
    fetch('/public/importsharedfiles', {
        method: 'POST',
        body: JSON.stringify({
            file_ids: selected.files,
        }),
        credentials: 'same-origin', // important to send session cookie
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.csrfToken,
            Accept: 'application/json',
        },
    })
        .then((response) => {
            alert('message')
            console.log('Fetch response received:', response)
            console.log('Response status:', response.status)
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`)
            }
            return response.json()
        })
        .then(() => {
            window.location.reload()
        })
        .catch((error) => {
            console.error('Shared date failed:', error)
        })
})
