const toggleButton = document.getElementById('toggleButton')
const submitButton = document.getElementById('submitButton')

// Add event listener to the toggle button
toggleButton.addEventListener('click', () => {
    // Get all checkboxes with class 'checkbox'
    const checkboxes = document.querySelectorAll('.checkbox')

    // Determine the visibility state based on the first checkbox
    let isVisible = checkboxes[0].style.display === 'inline'

    // Toggle visibility of checkboxes
    checkboxes.forEach((checkbox) => {
        checkbox.style.display = isVisible ? 'none' : 'inline'
    })

    // Toggle visibility of the submit button
    submitButton.style.display = isVisible ? 'none' : 'inline' // Or 'block'
})

document.getElementById('sortAsc').addEventListener('click', function () {
    sortCards(true)
})

document.getElementById('sortDesc').addEventListener('click', function () {
    sortCards(false)
})

function sortCards(ascending) {
    let container = document.querySelector('.card-list')
    let cards = Array.from(container.getElementsByClassName('card-item'))

    cards.sort(function (a, b) {
        // Get the text from the <h5> tag inside each card-item
        let textA = a.querySelector('h5').textContent.trim().toLowerCase()
        let textB = b.querySelector('h5').textContent.trim().toLowerCase()

        // Compare the text to sort the cards
        if (ascending) {
            return textA.localeCompare(textB)
        } else {
            return textB.localeCompare(textA)
        }
    })

    // Append the sorted cards back to the container
    cards.forEach(function (card) {
        container.appendChild(card)
    })
}

const customSelect = document.querySelector('.custom-select')
const customOptions = document.querySelector('.custom-options')
const options = customOptions.querySelectorAll('div')

customSelect.addEventListener('click', function () {
    customOptions.classList.toggle('active')
})

options.forEach((option) => {
    option.addEventListener('click', function () {
        customSelect.textContent = this.textContent
        customOptions.classList.remove('active')
    })
})

document.addEventListener('click', function (e) {
    if (!customSelect.contains(e.target) && !customOptions.contains(e.target)) {
        customOptions.classList.remove('active')
    }
})
