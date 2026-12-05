document.addEventListener('DOMContentLoaded', function () {
    const checkboxes = document.querySelectorAll("input[type='checkbox']")

    checkboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', function () {
            const modelId = this.getAttribute('data-model-id')
            const isChecked = this.checked ? 1 : 0

            if (!modelId) {
                console.error('Model ID not found!')
                return
            }

            fetch(`/model/modelstatus/${modelId}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector(
                        'meta[name="csrf-token"]'
                    ).content,
                },
                body: JSON.stringify({ active: isChecked }),
            })
                .then((response) => response.json())
                .then((data) => {
                    console.log(`Model ${modelId} status updated:`, data)
                })
                .catch((error) => {
                    console.error(`Error updating model ${modelId}:`, error)
                })
        })
    })

    // Handle delete button click
    document.querySelectorAll('.delete-m').forEach((button) => {
        button.addEventListener('click', function () {
            let modelId = this.getAttribute('data-model-id')

            if (confirm('Are you sure you want to delete this model?')) {
                fetch(`/model/deletemodel/${modelId}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content,
                    },
                })
                    .then((response) => {
                        if (!response.ok) {
                            throw new Error('Error deleting model.')
                        }
                        return response.json()
                    })
                    .then((data) => {
                        alert('Model deleted successfully!')
                        location.reload()
                    })
                    .catch((error) => {
                        alert(error.message)
                    })
            }
        })
    })

    // Handle form submission for upload
    document
        .getElementById('uploadForm')
        .addEventListener('submit', function (event) {
            event.preventDefault() // Prevent default form submission

            let formData = new FormData(this)
            let loader = document.getElementById('loader')
            loader.style.display = 'block'

            fetch(this.getAttribute('action'), {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector(
                        'meta[name="csrf-token"]'
                    ).content,
                },
            })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error('Error uploading model.')
                    }
                    return response.json()
                })
                .then(() => {
                    loader.style.display = 'none' // Hide loader on success
                    alert('Model uploaded successfully!')
                    location.reload()
                })
                .catch((error) => {
                    loader.style.display = 'none' // Hide loader on failure
                    alert(error.message)
                })
        })
})
