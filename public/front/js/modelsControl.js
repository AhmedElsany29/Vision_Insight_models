// Function to update the displayed value for a range input
function updateRangeValue(rangeInputId, rangeValueId) {
    const rangeInput = document.getElementById(rangeInputId)
    const rangeValue = document.getElementById(rangeValueId)
    rangeInput.addEventListener('input', function () {
        rangeValue.textContent = this.value
    })
}

// Update each range input's value display
updateRangeValue('rangeInput1', 'rangeValue1')
updateRangeValue('rangeInput2', 'rangeValue2')
updateRangeValue('rangeInput3', 'rangeValue3')
updateRangeValue('rangeInput4', 'rangeValue4')
updateRangeValue('rangeInput5', 'rangeValue5')
updateRangeValue('rangeInput6', 'rangeValue6')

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

function toggleAllButtons() {
    // جلب الأزرار التي لها فقط class1 أو newStyle
    const allButtons = document.querySelectorAll('.class1, .newStyle')

    // التأكد من أن هناك أزرار قابلة للتغيير
    if (allButtons.length === 0) return

    // تحديد حالة أول زر
    const isClass1 = allButtons[0].classList.contains('class1')

    // تبديل جميع الأزرار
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

// document.getElementById("actual-btn").addEventListener("change", function(){
//   if (this.files.length > 0) { // التأكد من أن هناك ملف مختار
//       document.getElementById("file-chosen").textContent = "📄 " + this.files[0].name;
//   } else {
//       document.getElementById("file-chosen").textContent = "لم يتم اختيار أي ملف";
//   }
// });
jQuery(function ($) {
    $('#files').shieldUpload()
})
