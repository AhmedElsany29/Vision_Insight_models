// Function to update the displayed value for a range input
function updateRangeValue(rangeInputId, rangeValueId) {
    const rangeInput = document.getElementById(rangeInputId)
    const rangeValue = document.getElementById(rangeValueId)
    if (rangeInput && rangeValue) {
        rangeInput.addEventListener('input', function () {
            rangeValue.textContent = this.value
        })
    }
}

// Update each range input's value display
updateRangeValue('rangeInput1', 'rangeValue1')
updateRangeValue('rangeInput2', 'rangeValue2')
updateRangeValue('rangeInput3', 'rangeValue3')
updateRangeValue('rangeInput4', 'rangeValue4')
updateRangeValue('rangeInput5', 'rangeValue5')
updateRangeValue('rangeInput6', 'rangeValue6')

// Toggle button class and text
function toggleClassAndText(element) {
    if (element.classList.contains('class1')) {
        element.classList.remove('class1')
        element.classList.add('newStyle')
        element.textContent = 'OFF'
    } else {
        element.classList.remove('newStyle')
        element.classList.add('class1')
        element.textContent = 'ON'
    }
}

// Toggle all buttons with class1 or newStyle
function toggleAllButtons() {
    const allButtons = document.querySelectorAll('.class1, .newStyle')
    if (allButtons.length === 0) return

    const isClass1 = allButtons[0].classList.contains('class1')
    allButtons.forEach((button) => {
        if (isClass1) {
            button.classList.remove('class1')
            button.classList.add('newStyle')
            button.textContent = 'OFF'
        } else {
            button.classList.remove('newStyle')
            button.classList.add('class1')
            button.textContent = 'ON'
        }
    })
}

// Remove the commented-out duplicate listener to avoid confusion
// If you need it, integrate it properly below

// jQuery ShieldUpload (fix the ID if needed)
jQuery(function ($) {
    if (document.getElementById('files')) {
        $('#files').shieldUpload()
    } else {
        console.warn('Element with ID "files" not found for shieldUpload.')
    }
})

// File upload and loader logic
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('uploadForm')
    const fileInput = document.getElementById('actual-btn')
    const fileChosen = document.getElementById('file-chosen')
    const loader = document.getElementById('loader')

    // Log elements to verify they exist
    console.log('Form:', form)
    console.log('File Input:', fileInput)
    console.log('File Chosen:', fileChosen)
    console.log('Loader:', loader)

    if (!form || !fileInput || !fileChosen || !loader) {
        console.error(
            'One or more elements not found in the DOM. Check your HTML IDs.'
        )
        return
    }

    // Handle file selection and simulate upload
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length > 0) {
            fileChosen.textContent = fileInput.files[0].name
            console.log('File selected, showing loader...')
            loader.style.display = 'flex'

            // Simulate upload with a 3-second delay
            setTimeout(() => {
                console.log('Simulated upload complete, hiding loader...')
                loader.style.display = 'none'
                // Uncomment below to reset file input after upload
                // fileInput.value = '';
                // fileChosen.textContent = 'No file chosen';
            }, 3000)
        } else {
            fileChosen.textContent = 'No file chosen'
        }
    })

    // Handle form submission
    form.addEventListener('submit', (e) => {
        e.preventDefault()
        console.log('Form submitted:', {
            modelName: document.getElementById('m-name')?.value || '',
            portNumber: document.getElementById('port-number')?.value || '',
            description: document.getElementById('m-description')?.value || '',
            file: fileInput.files[0]?.name || 'No file',
        })
        form.reset()
        fileChosen.textContent = 'No file chosen'
    })
})
